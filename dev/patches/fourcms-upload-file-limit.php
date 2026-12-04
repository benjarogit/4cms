<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsUploadFileLimitError(mixed $file): ?string
{
    global $config;
    if (!is_array($file) || ($file['error'] ?? null) !== UPLOAD_ERR_INI_SIZE) {
        return null;
    }

    $bytes = ini_parse_quantity((string) ini_get('upload_max_filesize'));
    $limit = $bytes . ' B';
    foreach ([1073741824 => 'GiB', 1048576 => 'MiB', 1024 => 'KiB'] as $scale => $unit) {
        if ($bytes > 0 && $bytes % $scale === 0) {
            $limit = intdiv($bytes, $scale) . ' ' . $unit;
            break;
        }
    }

    return match ($config['language_dir']) {
        'deutsch' => 'Diese Datei überschreitet das Serverlimit von ' . $limit . ' pro Datei. Wähle eine kleinere Datei.',
        'spanish' => 'Este archivo supera el límite del servidor de ' . $limit . ' por archivo. Selecciona uno más pequeño.',
        default => 'This file exceeds the server limit of ' . $limit . ' per file. Choose a smaller file.',
    };
}
