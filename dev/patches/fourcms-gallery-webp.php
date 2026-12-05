<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-image-storage.php';

const FOURCMS_WEBP_MAX_SOURCE = 2 * 1024 * 1024;
const FOURCMS_WEBP_MAX_OUTPUT = 256 * 1024;
const FOURCMS_WEBP_CACHE_SLOTS = 128;

function fourcmsWebpSupported(): bool
{
    static $supported = null;
    return $supported ??= function_exists('imagewebp') && (gd_info()['WebP Support'] ?? false);
}

function fourcmsWebpSource(int $category, string $name): ?array
{
    $type = match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
        'jpg', 'jpeg' => IMAGETYPE_JPEG,
        'png' => IMAGETYPE_PNG,
        default => null,
    };
    $root = rtrim(THUMB_PATH, '/');
    if ($type === null || $category < 1 || is_link($root)) {
        return null;
    }

    $directory = $root . '/' . $category;
    $identity = fourcmsReviewStat($directory, $name);
    if ($identity === null || $identity['size'] < 1 || $identity['size'] > FOURCMS_WEBP_MAX_SOURCE) {
        return null;
    }
    return [$directory . '/' . $name, $type];
}

function fourcmsWebpPicture(string $image, int $id, int $category, string $name, array|false $size): string
{
    global $site_sess;
    if (!fourcmsWebpSupported() || $size === false || $size[0] * $size[1] > 4_000_000) {
        return $image;
    }
    $source = fourcmsWebpSource($category, $name);
    if ($source === null || $size[2] !== $source[1]) {
        return $image;
    }

    // The cookie-less 4images session is added using the normal URL helper.
    $url = $site_sess->url(ROOT_PATH . 'thumbnail.php?' . URL_IMAGE_ID . '=' . $id, '&');
    return '<picture><source type="image/webp" srcset="'
        . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">' . $image . '</picture>';
}

function fourcmsWebpEncode(string $source, int $type): ?string
{
    // Preserve animated PNG thumbnails and the orientation of tagged JPEGs.
    if (($type === IMAGETYPE_PNG && (str_contains($source, 'acTL') || str_contains($source, 'iCCP')))
        || ($type === IMAGETYPE_JPEG && (str_contains($source, "Exif\0\0") || str_contains($source, "ICC_PROFILE\0")))) {
        return null;
    }
    $image = @imagecreatefromstring($source);
    if ($image === false) {
        return null;
    }
    if (!imageistruecolor($image) && !imagepalettetotruecolor($image)) {
        return null;
    }
    imagealphablending($image, false);
    imagesavealpha($image, true);
    ob_start();
    try {
        $success = @imagewebp($image, null, 82);
        $bytes = ob_get_contents();
    } finally {
        ob_end_clean();
    }

    return $success && is_string($bytes) && strlen($bytes) < strlen($source)
        && strlen($bytes) <= FOURCMS_WEBP_MAX_OUTPUT && substr($bytes, 8, 4) === 'WEBP'
        ? $bytes : null;
}

function fourcmsWebpCached(string $source, int $type, int $id, string $directory): ?string
{
    if (!is_dir($directory) || is_link($directory)) {
        return null;
    }
    $key = hash('sha256', "fourcms-webp-v1\0" . $source) . "\n";
    $slot = $directory . '/thumb-webp.' . ($id % FOURCMS_WEBP_CACHE_SLOTS);
    $cached = is_link($slot) ? false : @file_get_contents($slot, false, null, 0, FOURCMS_WEBP_MAX_OUTPUT + strlen($key));
    if (is_string($cached) && str_starts_with($cached, $key)) {
        return strlen($cached) === strlen($key) ? null : substr($cached, strlen($key));
    }

    // The cache is optional. Serializing misses avoids parallel work on a burst of uncached requests.
    $lockPath = $directory . '/.fourcms-webp-lock';
    $lock = is_link($lockPath) ? false : @fopen($lockPath, 'c');
    if ($lock === false) {
        return null;
    }
    try {
        if (!flock($lock, LOCK_EX)) {
            return null;
        }
        $cached = is_link($slot) ? false : @file_get_contents($slot, false, null, 0, FOURCMS_WEBP_MAX_OUTPUT + strlen($key));
        if (is_string($cached) && str_starts_with($cached, $key)) {
            return strlen($cached) === strlen($key) ? null : substr($cached, strlen($key));
        }
        $temporary = @tempnam($directory, '.fourcms-webp-');
        if ($temporary === false || dirname($temporary) !== realpath($directory)) {
            if ($temporary !== false) {
                @unlink($temporary);
            }
            return null;
        }
        try {
            $bytes = fourcmsWebpEncode($source, $type);
            $payload = $key . ($bytes ?? '');
            if (@file_put_contents($temporary, $payload) === strlen($payload)) {
                @rename($temporary, $slot);
            }
            return $bytes;
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    } finally {
        fclose($lock);
    }
}
