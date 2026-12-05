<?php

if (!defined('FOURCMS_DOWNLOAD_ROUTE')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/zip.php';
require_once ROOT_PATH . 'includes/fourcms-gallery-lightbox.php';

final class FourcmsDownloadProblem extends RuntimeException
{
    public function __construct(
        public readonly string $reason,
        public readonly int $status,
        public readonly int $visibleId = 0,
        public readonly bool $lightbox = false,
    ) {
        parent::__construct($reason);
    }
}

final class FourcmsDownloadArchive extends Zipfile
{
    protected bool $utf8Names = true;

    public function __construct(private readonly int $visibleId = 0, private readonly bool $lightbox = false)
    {
        $this->tmpfp = @tmpfile();
        if (!$this->tmpfp) {
            throw new FourcmsDownloadProblem('archive', 503, $visibleId, $lightbox);
        }
    }

    public function add_file($data, $name): void
    {
        $before = ftell($this->tmpfp);
        if ($before === false || $before > 2147483648 || count($this->ctrl_dirs) >= 65534) {
            throw new FourcmsDownloadProblem('archive', 503, $this->visibleId, $this->lightbox);
        }
        $this->checkedWrite(fn () => parent::add_file($data, $name));
        $entry = $this->ctrl_dirs[array_key_last($this->ctrl_dirs)];
        // Local header, filename, compressed bytes and the legacy data descriptor.
        if (ftell($this->tmpfp) !== $before + 30 + strlen($name) + $entry['zlen'] + 12) {
            throw new FourcmsDownloadProblem('archive', 503, $this->visibleId, $this->lightbox);
        }
    }

    public function deliver(string $filename, array $ids): never
    {
        $bytes = $this->checkedWrite(fn () => $this->prepare());
        // Verify the completed archive before sending headers or counting entries.
        if (ftell($this->tmpfp) !== $bytes || !rewind($this->tmpfp)) {
            throw new FourcmsDownloadProblem('archive', 503, $this->visibleId, $this->lightbox);
        }
        fourcmsDownloadStream($this->tmpfp, $filename, 'application/zip', $ids, $bytes);
    }

    private function checkedWrite(callable $operation): mixed
    {
        set_error_handler(function (int $severity, string $message): bool {
            if (preg_match('/\A(?:fwrite|ftell|gzcompress)\(\): /', $message)) {
                throw new FourcmsDownloadProblem('archive', 503, $this->visibleId, $this->lightbox);
            }
            return false;
        }, E_WARNING);
        try {
            return $operation();
        } finally {
            restore_error_handler();
        }
    }
}

function fourcmsDownloadRecord(array $ids): void
{
    global $site_db, $user_info;
    if ($ids !== [] && $user_info['user_level'] != ADMIN && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $site_db->connection->execute_query('UPDATE ' . IMAGES_TABLE
            . " SET image_downloads = image_downloads + 1 WHERE image_id IN ($placeholders)", $ids);
    }
}

function fourcmsDownloadOpen(string $path)
{
    $path = fix_file_path($path);
    return is_file($path) && is_readable($path) ? @fopen($path, 'rb') : false;
}

function fourcmsDownloadStoredPath(string $file, int $category): string
{
    return is_local_file($file) ? $file : MEDIA_PATH . '/' . $category . '/' . $file;
}

function fourcmsDownloadHeaders(string $filename, string $type): void
{
    $fallback = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    $fallback = trim($fallback, '.');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: ' . $type);
    header('Content-Disposition: attachment; filename="' . ($fallback !== '' ? $fallback : 'download')
        . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
}

function fourcmsDownloadStream($file, string $filename, string $type, array $ids, ?int $bytes = null): never
{
    fourcmsDownloadRecord($ids);
    session_write_close();
    fourcmsDownloadHeaders($filename, $type);
    if ($bytes !== null && !ini_get('zlib.output_compression') && !ini_get('output_handler')) {
        header('Content-Length: ' . $bytes);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
        fpassthru($file);
    }
    fclose($file);
    exit;
}

function fourcmsDownloadZipEntry(string $filename, int $id, array &$used): string
{
    $name = trim(basename(str_replace('\\', '/', $filename)), '.');
    if ($name === '') {
        $name = (string) $id;
    }
    $name = preg_replace('/[\x00-\x1f\x7f]/', '_', $name);
    if (!preg_match('//u', $name)) {
        $name = preg_replace('/[^\x20-\x7e]/', '_', $name);
    }
    $base = $name;
    for ($suffix = 1; isset($used[strtolower($name)]); $suffix++) {
        $name = $id . '-' . $suffix . '-' . $base;
    }
    $used[strtolower($name)] = true;
    return $name;
}

function fourcmsDownloadZipData($file): string|false
{
    $stat = fstat($file);
    $limit = fourcmsDownloadZipLimit();
    if ($stat === false || $stat['size'] > $limit) {
        return false;
    }
    $data = stream_get_contents($file, $limit + 1);
    return $data !== false && strlen($data) === $stat['size'] ? $data : false;
}

function fourcmsDownloadLightbox(): never
{
    global $user_info;
    $ids = fourcmsLightboxIds((string) ($user_info['lightbox_image_ids'] ?? ''));
    if ($ids === []) {
        throw new FourcmsDownloadProblem('collection', 404, lightbox: true);
    }
    if (!function_exists('gzcompress') || !function_exists('crc32')) {
        throw new FourcmsDownloadProblem('archive', 503, lightbox: true);
    }
    if (!check_download_token(implode(' ', $ids))) {
        throw new FourcmsDownloadProblem('lightboxentry', 403, lightbox: true);
    }
    $entries = fourcmsLightboxArchiveEntries($ids);
    if ($entries === null) {
        throw new FourcmsDownloadProblem('archive', 503, lightbox: true);
    }
    $archive = new FourcmsDownloadArchive(lightbox: true);
    $added = [];
    $names = [];
    foreach ($entries as $entry) {
        @set_time_limit(120);
        if ($entry['remote']) {
            $limit = fourcmsDownloadZipLimit();
            $data = @file_get_contents($entry['path'], false, null, 0, $limit + 1);
            if ($data === false) {
                continue;
            }
            if (strlen($data) > $limit) {
                throw new FourcmsDownloadProblem('archive', 503, lightbox: true);
            }
        } else {
            $stream = fourcmsDownloadOpen($entry['path']);
            if ($stream === false) {
                continue;
            }
            try {
                $data = fourcmsDownloadZipData($stream);
                if ($data === false) {
                    throw new FourcmsDownloadProblem('archive', 503, lightbox: true);
                }
            } finally {
                fclose($stream);
            }
        }
        $id = $entry['id'];
        $archive->add_file($data, fourcmsDownloadZipEntry($entry['name'], $id, $names));
        unset($data);
        $added[] = $id;
    }
    if ($added === []) {
        throw new FourcmsDownloadProblem('collection', 404, lightbox: true);
    }
    $archive->deliver(time() . '.zip', $added);
}
