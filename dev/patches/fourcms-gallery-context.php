<?php

if (!defined('ROOT_PATH') || !isset($site_template)) {
    http_response_code(404);
    exit;
}

$galleryLabels = match ($config['language_dir'] ?? '') {
    'deutsch' => ['de', 'Zum Inhalt', 'Menü', 'Darstellung', 'System', 'Hell', 'Dunkel'],
    'spanish' => ['es', 'Saltar al contenido', 'Menú', 'Apariencia', 'Sistema', 'Claro', 'Oscuro'],
    default => ['en', 'Skip to content', 'Menu', 'Appearance', 'System', 'Light', 'Dark'],
};
$site_template->register_vars(array_combine([
    'fourcms_gallery_language', 'fourcms_gallery_skip', 'fourcms_gallery_menu', 'fourcms_gallery_appearance',
    'fourcms_gallery_system', 'fourcms_gallery_light', 'fourcms_gallery_dark',
], $galleryLabels));
unset($galleryLabels);
