<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsThumbnailRun(array $arguments, string $input, string $output, string $tracked, int $maxBytes): bool
{
    if (!function_exists('proc_open') || !is_executable($arguments[0])) {
        return false;
    }
    $discard = DIRECTORY_SEPARATOR === '/' ? '/dev/null' : 'NUL';
    $descriptors = [0 => ['file', $input, 'r'], 1 => ['file', $output, 'w'], 2 => ['file', $discard, 'w']];
    $process = @proc_open($arguments, $descriptors, $pipes);
    if (!is_resource($process)) {
        return false;
    }
    $deadline = hrtime(true) + 15_000_000_000;
    do {
        $status = proc_get_status($process);
        clearstatcache(true, $tracked);
        $size = @filesize($tracked);
        if (!$status['running']) {
            $closed = proc_close($process);
            $exit = $status['exitcode'] >= 0 ? $status['exitcode'] : $closed;
            return $exit === 0 && $size !== false && $size > 0 && $size <= $maxBytes;
        }
        if (hrtime(true) >= $deadline || ($size !== false && $size > $maxBytes)) {
            proc_terminate($process, 9);
            proc_close($process);
            return false;
        }
        usleep(20000);
    } while (true);
}

function fourcmsThumbnailConvert(string $input, string $output, array $info, array $target, array $options): bool
{
    global $convert_options;
    $width = (int) $target['width'];
    $height = (int) $target['height'];
    $format = (int) $info[2];
    if ($convert_options['convert_tool'] === 'gd') {
        $suffix = match ($format) {
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_JPEG => 'jpeg',
            IMAGETYPE_PNG => 'png',
        };
        $read = 'imagecreatefrom' . $suffix;
        $write = 'image' . $suffix;
        if (!function_exists($read) || !function_exists($write) || ($source = @$read($input)) === false) {
            return false;
        }
        $trueColor = $convert_options['convert_gd2'];
        $destination = $trueColor ? @imagecreatetruecolor($width, $height) : @imagecreate($width, $height);
        if ($destination === false) {
            return false;
        }
        if ($trueColor && $format === IMAGETYPE_PNG) {
            imagealphablending($destination, false);
            imagesavealpha($destination, true);
        }
        $scale = $trueColor ? 'imagecopyresampled' : 'imagecopyresized';
        if (!@$scale($destination, $source, 0, 0, 0, 0, $width, $height, $info[0], $info[1])) {
            return false;
        }
        return match ($format) {
            IMAGETYPE_GIF => @$write($destination, $output),
            IMAGETYPE_JPEG => @$write($destination, $output, $options['quality']),
            IMAGETYPE_PNG => @$write($destination, $output, 9),
        };
    }
    $quality = (string) $options['quality'];
    $discard = DIRECTORY_SEPARATOR === '/' ? '/dev/null' : 'NUL';
    if ($convert_options['convert_tool'] === 'im') {
        $animated = ($options['frames'] ?? 1) > 1;
        $inputOptions = $animated ? [$input, '-coalesce'] : [$input . '[0]'];
        $outputOptions = $animated ? ['-layers', 'Optimize'] : ['-strip'];
        return fourcmsThumbnailRun([$convert_options['convert_path'], '-limit', 'memory', '256MiB',
            '-limit', 'map', '256MiB', '-limit', 'disk', '256MiB', '-limit', 'time', '15', '-limit', 'thread', '1',
            '-define', 'registry:temporary-path=' . dirname($output), ...$inputOptions,
            '-resize', $width . 'x' . $height . '!', ...$outputOptions, '-quality', $quality, $output],
            $discard, $discard, $output, 64 * 1024 * 1024);
    }

    $bin = static fn (string $name): string => $convert_options['convert_path'] . '/' . check_executable($name);
    $reader = match ($format) {
        IMAGETYPE_GIF => [$bin('giftopnm'), '-image=1'],
        IMAGETYPE_PNG => [$bin('pngtopnm')],
        IMAGETYPE_JPEG => [$bin('jpegtopnm')],
    };
    $pnm = dirname($output) . '/original.pnm';
    $scaled = dirname($output) . '/scaled.pnm';
    if (!fourcmsThumbnailRun($reader, $input, $pnm, $pnm, 256 * 1024 * 1024)
        || !fourcmsThumbnailRun([$bin('pnmscale'), '-xsize', (string) $width, '-ysize', (string) $height],
            $pnm, $scaled, $scaled, 64 * 1024 * 1024)) {
        return false;
    }

    if ($format === IMAGETYPE_GIF) {
        $palette = dirname($output) . '/palette.pnm';
        return fourcmsThumbnailRun([$bin('ppmquant'), '256'], $scaled, $palette, $palette, 64 * 1024 * 1024)
            && fourcmsThumbnailRun([$bin('ppmtogif')], $palette, $output, $output, 64 * 1024 * 1024);
    }
    $writer = $format === IMAGETYPE_PNG ? [$bin('pnmtopng')]
        : [is_executable($bin('pnmtojpeg')) ? $bin('pnmtojpeg') : $bin('ppmtojpeg'), '--quality=' . $quality];
    return fourcmsThumbnailRun($writer, $scaled, $output, $output, 64 * 1024 * 1024);
}

function fourcmsRasterGifFrames(string $path): ?int
{
    $file = @fopen($path, 'rb');
    if ($file === false) {
        return null;
    }
    try {
        $header = fread($file, 13);
        if (!is_string($header) || strlen($header) !== 13 || !in_array(substr($header, 0, 6), ['GIF87a', 'GIF89a'], true)) {
            return null;
        }
        $palette = static fn (int $flags): int => ($flags & 0x80) !== 0 ? 3 * (2 << ($flags & 7)) : 0;
        fseek($file, $palette(ord($header[10])), SEEK_CUR);
        $frames = 0;
        while (($block = fread($file, 1)) !== '') {
            if ($block === ';') {
                return $frames > 0 ? $frames : null;
            }
            if ($block === ',') {
                $descriptor = fread($file, 9);
                if (!is_string($descriptor) || strlen($descriptor) !== 9 || ++$frames > 50) {
                    return null;
                }
                fseek($file, $palette(ord($descriptor[8])) + 1, SEEK_CUR);
            } elseif ($block === '!') {
                if (fread($file, 1) === '') {
                    return null;
                }
            } else {
                return null;
            }
            do {
                $length = fread($file, 1);
                if (!is_string($length) || $length === '') {
                    return null;
                }
                $size = ord($length);
                fseek($file, $size, SEEK_CUR);
            } while ($size !== 0);
        }
        return null;
    } finally {
        fclose($file);
    }
}

function fourcmsRasterCopyExact(string $source, string $destination, array $proof): bool
{
    $reader = @fopen($source, 'rb');
    $writer = @fopen($destination, 'xb');
    $written = false;
    try {
        if ($reader !== false && $writer !== false) {
            $written = stream_copy_to_stream($reader, $writer, $proof['size'] + 1);
        }
    } finally {
        if ($reader !== false) {
            fclose($reader);
        }
        if ($writer !== false) {
            fclose($writer);
        }
    }
    return $written === $proof['size'] && @hash_file('sha256', $destination) === $proof['sha256'];
}

function fourcmsRasterWithOutput(string $source, array $proof, array $options, callable $publish): string
{
    global $convert_options;
    require_once ROOT_PATH . 'includes/image_utils.php';
    $convert_options = init_convert_options();
    $temp = realpath(sys_get_temp_dir());
    $webRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? ROOT_PATH);
    if ($convert_options['convert_error'] || $temp === false || $webRoot === false || $temp === $webRoot
        || str_starts_with($temp, $webRoot . '/')) {
        return 'failed';
    }
    $stage = $temp . '/fourcms-raster-' . bin2hex(random_bytes(12));
    if (!@mkdir($stage, 0700)) {
        return 'failed';
    }
    $extension = get_file_extension($source);
    $input = "$stage/source.$extension";
    $output = "$stage/preview.$extension";
    try {
        if (!fourcmsRasterCopyExact($source, $input, $proof)) {
            return 'changed';
        }
        $info = @getimagesize($input);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            return 'failed';
        }
        $target = get_width_height($options['dimension'], $info[0], $info[1], $options['resize_type'], $options['height'] ?? false);
        $frames = $options['frames'] ?? 1;
        if ($frames > 1 && $convert_options['convert_tool'] !== 'im') {
            return 'changed';
        }
        $sourcePixels = $info[0] * $info[1] * $frames;
        $outputPixels = $target['width'] * $target['height'] * $frames;
        $memory = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($sourcePixels > 64000000 || $outputPixels < 1 || $outputPixels > 16000000
            || ($memory > 0 && ($sourcePixels + $outputPixels) * 8 > $memory - memory_get_usage(true))) {
            return 'failed';
        }

        if (!fourcmsThumbnailConvert($input, $output, $info, $target, $options)
            || fourcmsLocalMediaIdentity($stage, basename($output), true, classic: true, maxBytes: 64 * 1024 * 1024) === null) {
            return 'failed';
        }
        $actual = @getimagesize($output);
        if ($actual === false || $actual[0] !== (int) $target['width'] || $actual[1] !== (int) $target['height']
            || ($frames > 1 && fourcmsRasterGifFrames($output) !== $frames)) {
            return 'failed';
        }
        return $publish($output);
    } catch (RuntimeException | ValueError) {
        return 'failed';
    } finally {
        foreach (new FilesystemIterator($stage, FilesystemIterator::SKIP_DOTS) as $entry) {
            if ($entry->isFile() || $entry->isLink()) {
                @unlink($entry->getPathname());
            }
        }
        @rmdir($stage);
    }
}
