<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsBuildLabel(string $language): string
{
    return match ($language) {
        'deutsch' => 'Entwicklungsversion',
        'spanish' => 'Versión de desarrollo',
        default => 'Development build',
    };
}

function fourcmsCopyrightNotice(): string
{
    return 'Copyright © 2026 Sunny C.';
}
