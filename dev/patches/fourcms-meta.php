<?php

declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

/**
 * Site-wide metadata used by the gallery shell. Pages may override the title,
 * description and social image; every other route inherits these values.
 */
function fourcmsMetaCopy(): array
{
    global $config;

    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'description' => 'Bildergalerie %s',
            'image_alt' => '%s – Vorschau',
        ],
        default => [
            'description' => 'Photo gallery %s',
            'image_alt' => '%s preview',
        ],
    };
}

function fourcmsMetaText(string $value, int $limit = 320): string
{
    $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $value = preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]+/u', ' ', $value);
    $value = is_string($value) ? preg_replace('/\s+/u', ' ', $value) : '';
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    if (preg_match('/\A.{0,' . $limit . '}/us', $value, $match) === 1) {
        $value = $match[0];
    }
    return trim($value);
}

function fourcmsMetaAbsolute(string $value): string
{
    global $script_url;

    $value = trim($value);
    if ($value === '' || str_contains($value, '..') || preg_match('/[\x00-\x20\x7f\\\\]/', $value)) {
        return '';
    }
    if (preg_match('~\Ahttps?://[^/\s]+~i', $value)) {
        return $value;
    }
    if (str_starts_with($value, '//')) {
        return '';
    }
    return rtrim((string) $script_url, '/') . '/' . ltrim($value, '/');
}

function fourcmsMetaCanonical(): string
{
    global $self_url, $script_url;

    $request = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $parts = parse_url($request);
    if (!is_array($parts) || ($parts['path'] ?? '') === '') {
        $request = (string) $self_url;
        $parts = parse_url($request);
    }
    if (!is_array($parts)) {
        return rtrim((string) $script_url, '/') . '/';
    }
    $path = (string) ($parts['path'] ?? '/');
    $query = [];
    parse_str((string) ($parts['query'] ?? ''), $query);
    unset($query['sessionid'], $query['l']);
    $queryString = $query === [] ? '' : '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);

    if (function_exists('fourcmsSeoEnabled') && fourcmsSeoEnabled()
        && str_ends_with($path, '.php') && function_exists('fourcmsSeoNormalizeLink')) {
        $url = fourcmsSeoNormalizeLink(ltrim($path . $queryString, './'));
        if (preg_match('~\Ahttps?://~i', $url)) {
            return $url;
        }
        return rtrim((string) $script_url, '/') . '/' . ltrim($url, '/');
    }

    $base = parse_url((string) $script_url);
    if (!is_array($base) || !isset($base['scheme'], $base['host'])) {
        return $path . $queryString;
    }
    $origin = $base['scheme'] . '://' . $base['host'];
    if (isset($base['port'])) {
        $origin .= ':' . $base['port'];
    }
    return $origin . $path . $queryString;
}

function fourcmsGalleryMetaValues(): array
{
    global $config;

    $copy = fourcmsMetaCopy();
    $site = fourcmsMetaText((string) ($config['site_name'] ?? ''), 120);
    $description = fourcmsMetaText((string) ($config['site_description'] ?? ''));
    if ($description === '') {
        $description = fourcmsMetaText(sprintf($copy['description'], $site), 300);
    }
    $image = fourcmsMetaAbsolute((string) ($config['social_image'] ?? ''));
    if ($image === '') {
        $image = fourcmsMetaAbsolute('templates/fourcms-og-default.png');
    }
    $language = ($config['language_dir'] ?? '') === 'deutsch' ? 'de_DE' : 'en_US';

    return [
        'fourcms_meta_title' => '',
        'fourcms_meta_description' => htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        'fourcms_meta_image' => htmlspecialchars($image, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        'fourcms_meta_image_alt' => htmlspecialchars(sprintf($copy['image_alt'], $site), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        'fourcms_meta_type' => 'website',
        'fourcms_meta_locale' => $language,
        'fourcms_canonical' => htmlspecialchars(fourcmsMetaCanonical(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
    ];
}

function fourcmsGalleryMetaRegister($template): void
{
    $template->register_vars(fourcmsGalleryMetaValues());
}
