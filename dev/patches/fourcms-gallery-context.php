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

function fourcmsGalleryDetailLabels(string $language): array
{
    $keys = ['information', 'navigation', 'score', 'refresh', 'captcha_help', 'save', 'remove', 'postcard', 'download', 'zip'];
    $labels = match ($language) {
        'deutsch' => ['Bilddetails', 'Bildnavigation', 'Punkte', 'Neues Prüfzeichen', 'Gib die Zeichen aus dem Bild ein.', 'Zur Lightbox hinzufügen', 'Aus der Lightbox entfernen', 'E-Card senden', 'Herunterladen', 'ZIP herunterladen'],
        'spanish' => ['Detalles de la imagen', 'Navegación de imágenes', 'Puntuación', 'Renovar la imagen de verificación', 'Escribe los caracteres de la imagen.', 'Añadir a la caja de luz', 'Quitar de la caja de luz', 'Enviar una postal', 'Descargar', 'Descargar ZIP'],
        default => ['Image details', 'Image navigation', 'Score', 'Refresh verification image', 'Enter the characters shown in the image.', 'Add to lightbox', 'Remove from lightbox', 'Send an eCard', 'Download', 'Download ZIP'],
    };
    return array_combine($keys, $labels);
}

function fourcmsGalleryDetailAction(string $url, string $label, bool $newWindow = false): string
{
    $href = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    $text = htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $target = $newWindow ? ' target="_blank" rel="noopener"' : '';
    return '<a class="fourcms-gallery-detail-action" href="' . $href . '"' . $target . '>' . $text . '</a>';
}

foreach (fourcmsGalleryDetailLabels($config['language_dir'] ?? '') as $galleryKey => $galleryLabel) {
    $site_template->register_vars('fourcms_gallery_detail_' . $galleryKey, $galleryLabel);
}
unset($galleryKey, $galleryLabel);
