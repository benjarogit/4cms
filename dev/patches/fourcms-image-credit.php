<?php

if (!defined('ROOT_PATH') || !defined('IMAGES_TABLE')) {
    http_response_code(404);
    exit;
}

function fourcmsImageCreditCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'heading' => 'Bildnachweis', 'credit' => 'Namensnennung', 'byline' => 'Urheber', 'source' => 'Quelle',
            'copyright_notice' => 'Copyright', 'proposal' => 'IPTC-Vorschlag für den Bildnachweis',
            'confirm' => 'Bildnachweis veröffentlichen', 'remove' => 'Bildnachweis ausblenden', 'review' => 'IPTC-Vorschlag prüfen',
            'confirmed' => 'Bildnachweis bestätigt.', 'changed' => 'Der Vorschlag konnte nicht bestätigt werden. Prüfe das aktuelle Bild.',
        ],
        'spanish' => [
            'heading' => 'Créditos de la imagen', 'credit' => 'Crédito', 'byline' => 'Autor', 'source' => 'Fuente',
            'copyright_notice' => 'Derechos de autor', 'proposal' => 'Créditos sugeridos por IPTC',
            'confirm' => 'Publicar los créditos', 'remove' => 'Ocultar los créditos', 'review' => 'Revisar la sugerencia IPTC',
            'confirmed' => 'Créditos confirmados.', 'changed' => 'No se pudo confirmar la sugerencia. Revisa la imagen actual.',
        ],
        default => [
            'heading' => 'Image credit', 'credit' => 'Credit', 'byline' => 'Creator', 'source' => 'Source',
            'copyright_notice' => 'Copyright', 'proposal' => 'Suggested image credit from IPTC',
            'confirm' => 'Publish image credit', 'remove' => 'Hide image credit', 'review' => 'Review IPTC suggestion',
            'confirmed' => 'Image credit confirmed.', 'changed' => 'The suggestion could not be confirmed. Review the current image.',
        ],
    };
}

function fourcmsImageCreditRead(string $directory, string $name): array
{
    if (!preg_match('/\A[^\/\\\\\x00-\x1f]+\.jpe?g\z/i', $name)) {
        return [];
    }
    $path = rtrim($directory, '/') . '/' . $name;
    if (is_link($directory) || is_link($path) || !is_file($path) || !is_readable($path)) {
        return [];
    }
    $size = @getimagesize($path, $metadata);
    if (($size[2] ?? null) !== IMAGETYPE_JPEG || !isset($metadata['APP13'])) {
        return [];
    }
    $parsed = get_iptc_info($metadata['APP13']);
    $credit = [];
    foreach (['byline', 'credit', 'source', 'copyright_notice'] as $field) {
        $value = $parsed[$field] ?? '';
        if (!preg_match('//u', $value)) {
            continue;
        }
        $value = trim(preg_replace('/[\p{Cc}\p{Cf}\s]+/u', ' ', $value));
        if (preg_match('/\A.{1,255}\z/u', $value)) {
            $credit[$field] = $value;
        }
    }
    return $credit;
}

function fourcmsImageCreditDigest(array $credit): string
{
    return hash('sha256', json_encode($credit, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
}

function fourcmsImageCreditText(array $credit): string
{
    $parts = [];
    $copy = fourcmsImageCreditCopy();
    foreach ($credit as $field => $value) {
        $parts[] = $copy[$field] . ': ' . $value;
    }
    return implode(' · ', $parts);
}

function fourcmsImageCreditPublic(int $id, int $category, string $filename): string
{
    global $site_db;
    if (!preg_match('/\.jpe?g\z/i', $filename) || !isset($site_db->get_table_fields(IMAGES_TABLE)['fourcms_credit'])) {
        return '';
    }
    $result = $site_db->connection->execute_query(
        'SELECT fourcms_credit FROM ' . IMAGES_TABLE . ' WHERE image_id = ? AND cat_id = ? AND image_media_file = ?',
        [$id, $category, $filename],
    );
    $approved = $result instanceof mysqli_result ? $result->fetch_column() : null;
    if (!is_string($approved)) {
        return '';
    }
    $credit = fourcmsImageCreditRead(MEDIA_PATH . '/' . $category, $filename);
    return $credit !== [] && hash_equals($approved, fourcmsImageCreditDigest($credit))
        ? strtr(htmlspecialchars(fourcmsImageCreditText($credit), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            ['{' => '&#123;', '}' => '&#125;']) : '';
}
