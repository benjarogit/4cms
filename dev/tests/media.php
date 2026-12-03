<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli' || getcwd() !== '/var/www/html') {
    throw new RuntimeException('Run this regression in the 4cms development web container.');
}

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

define('ROOT_PATH', './');
define('CHMOD_FILES', 0600);
require 'includes/image_utils.php';

function checkImage(string $path, int $type): void
{
    $dimensions = getimagesize($path);
    if ($dimensions === false || array_slice($dimensions, 0, 3) !== [20, 10, $type]) {
        throw new RuntimeException('Unexpected dimensions or format for ' . basename($path));
    }
}

$convert_options = ['convert_tool' => 'gd', 'convert_gd2' => true];
$folder = sys_get_temp_dir() . '/fourcms-media-' . bin2hex(random_bytes(12));
if (!mkdir($folder, 0700)) {
    throw new RuntimeException('Could not create the private media test directory.');
}

try {
    foreach ([IMAGETYPE_GIF => 'gif', IMAGETYPE_JPEG => 'jpeg', IMAGETYPE_PNG => 'png'] as $type => $format) {
        $source = $folder . '/source.' . $format;
        $thumbnail = $folder . '/thumbnail.' . $format;
        $image = imagecreatetruecolor(40, 20);
        imagefilledrectangle($image, 0, 0, 39, 19, imagecolorallocate($image, 98, 134, 43));
        $encode = 'image' . $format;
        if (!$encode($image, $source)) {
            throw new RuntimeException('Could not create the synthetic image.');
        }
        if (!create_thumbnail($source, $thumbnail, 80, 20, 1)) {
            throw new RuntimeException('Thumbnail generation failed for ' . $format);
        }
        checkImage($thumbnail, $type);
        if (!resize_image($source, 80, 20) || file_exists($source . '.bak')) {
            throw new RuntimeException('Resizing failed for ' . $format);
        }
        checkImage($source, $type);
        fwrite(STDOUT, "PHP " . PHP_VERSION . " $format: thumbnail and resize produced 20 x 10 images in the original format.\n");
    }
} finally {
    foreach (new FilesystemIterator($folder) as $entry) {
        unlink($entry->getPathname());
    }
    rmdir($folder);
}
