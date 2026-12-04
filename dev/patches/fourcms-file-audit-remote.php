<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsFileAuditPublicIp(string $ip): bool
{
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
        return false;
    }
    $bytes = inet_pton($ip);
    if (strlen($bytes) === 4) {
        return ord($bytes[0]) < 224;
    }
    // Exclude mapped, translation, multicast and 6to4 addresses.
    return (ord($bytes[0]) & 0xe0) === 0x20 && substr($bytes, 0, 2) !== "\x20\x02";
}

function fourcmsFileAuditRemote(string $value): string
{
    static $resolved = [];
    if (!function_exists('curl_init') || !defined('CURLOPT_PROTOCOLS_STR')) {
        return 'unchecked';
    }
    $url = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (preg_match('~[\x00-\x20\x7f\\\\]~', $url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return 'unchecked';
    }
    $parts = parse_url($url);
    $scheme = strtolower($parts['scheme'] ?? '');
    $port = $scheme === 'https' ? 443 : 80;
    if (!in_array($scheme, ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])
        || ($parts['port'] ?? $port) !== $port) {
        return 'unchecked';
    }
    $host = strtolower($parts['host'] ?? '');
    $literal = trim($host, '[]');
    $resolve = [];
    if (filter_var($literal, FILTER_VALIDATE_IP) !== false) {
        if (!fourcmsFileAuditPublicIp($literal)) {
            return 'unchecked';
        }
    } else {
        if (!preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,62}\z/', $host)) {
            return 'unchecked';
        }
        if (!array_key_exists($host, $resolved)) {
            $resolved[$host] = null;
            foreach (@dns_get_record($host . '.', DNS_A | DNS_AAAA) ?: [] as $answer) {
                $ip = $answer['ip'] ?? $answer['ipv6'] ?? '';
                if (fourcmsFileAuditPublicIp($ip)) {
                    $resolved[$host] = $ip;
                    break;
                }
            }
        }
        $ip = $resolved[$host];
        if ($ip === null) {
            return 'unchecked';
        }
        $address = str_contains($ip, ':') ? '[' . $ip . ']' : $ip;
        $resolve[] = $host . ':' . $port . ':' . $address;
    }

    $handle = curl_init($scheme . '://' . $host . ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : ''));
    if ($handle === false || !curl_setopt_array($handle, [
        CURLOPT_PROTOCOLS_STR => 'http,https',
        CURLOPT_RESOLVE => $resolve,
        CURLOPT_PROXY => '',
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_NOBODY => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT_MS => 1000,
        CURLOPT_TIMEOUT_MS => 2000,
    ]) || curl_exec($handle) === false) {
        return 'unreachable';
    }
    $code = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    if ($code >= 200 && $code < 300) {
        return 'available';
    }
    return in_array($code, [404, 410], true) ? 'missing' : 'unreachable';
}

function fourcmsFileAuditState(string $file, int $category, bool $thumbnail, bool $remote): string
{
    if ($file === '') {
        return $thumbnail ? 'unassigned' : 'missing';
    }
    if (str_contains($file, '://')) {
        return $remote ? fourcmsFileAuditRemote($file) : 'unchecked';
    }
    $root = $thumbnail ? THUMB_PATH : MEDIA_PATH;
    if (!preg_match('~\A[^./\\\\\x00-\x1f\x7f][^/\\\\\x00-\x1f\x7f]*\z~u', $file)) {
        return 'unchecked';
    }
    $base = rtrim($root, '/');
    $directory = $base . '/' . $category;
    if ($category <= 0 || !is_dir($base) || !is_readable($base) || !is_executable($base) || is_link($base) || is_link($directory)
        || is_link($directory . '/' . $file)
        || (file_exists($directory) && (!is_dir($directory) || !is_readable($directory) || !is_executable($directory)))) {
        return 'unchecked';
    }
    $stored = fourcmsImagesStoredFile($root, $category, $file);
    return $stored === null ? 'missing' : (is_readable($stored) ? 'available' : 'unreachable');
}

function fourcmsFileAuditIdentity(array $row): string
{
    return hash('sha256', serialize([(int) $row['cat_id'], $row['image_media_file'], $row['image_thumb_file']]));
}

function fourcmsFileAuditCurrent(array $row, array $finding): array
{
    [$media, $thumb, $identity] = $finding;
    if (!hash_equals($identity, fourcmsFileAuditIdentity($row))) {
        return ['media_state' => 'changed', 'thumb_state' => $thumb === null ? null : 'changed', 'reviewable' => false];
    }
    $reviewable = false;
    foreach ([false => 'image_media_file', true => 'image_thumb_file'] as $thumbnail => $field) {
        $status = $thumbnail ? $thumb : $media;
        if ($status === 'missing' && $row[$field] !== '' && !str_contains($row[$field], '://')) {
            $current = fourcmsFileAuditState($row[$field], (int) $row['cat_id'], (bool) $thumbnail, false);
            $reviewable = $reviewable || $current === 'missing';
            if ($thumbnail) {
                $thumb = $current === 'missing' ? $thumb : 'changed';
            } else {
                $media = $current === 'missing' ? $media : 'changed';
            }
        }
    }
    return ['media_state' => $media, 'thumb_state' => $thumb, 'reviewable' => $reviewable];
}
