<?php

if (!defined('FOURCMS_DOWNLOAD_ROUTE') || !isset($problem)) {
    http_response_code(404);
    exit;
}

$action = '';
$main_template = 'fourcms_account';
http_response_code($problem->status);
header('Cache-Control: private, no-store');
require ROOT_PATH . 'includes/page_header.php';

[$title, $media, $saved, $home, $messages] = match ($config['language_dir']) {
    'deutsch' => ['Download nicht verfügbar', 'Zum Medium', 'Zum Leuchtkasten', 'Zur Galerie', [
        'missing' => 'Die Datei konnte nicht geöffnet werden.',
        'hidden' => 'Dieses Medium ist nicht verfügbar.',
        'denied' => 'Für dieses Medium ist der Download für dich gesperrt.',
        'entry' => 'Öffne das Medium in der Galerie und starte den Download dort.',
        'lightboxentry' => 'Öffne den Leuchtkasten und starte den Download dort erneut.',
        'collection' => 'Für diese Auswahl sind zurzeit keine Dateien zum Download verfügbar.',
        'archive' => 'Das ZIP-Archiv konnte nicht erstellt werden.',
    ]],
    'spanish' => ['Descarga no disponible', 'Volver al archivo', 'Volver a la caja de luz', 'Volver a la galería', [
        'missing' => 'No se pudo abrir el archivo.',
        'hidden' => 'Este archivo no está disponible.',
        'denied' => 'No tienes permiso para descargar este archivo.',
        'entry' => 'Abre el archivo en la galería e inicia allí la descarga.',
        'lightboxentry' => 'Abre la caja de luz y vuelve a iniciar la descarga.',
        'collection' => 'No hay archivos disponibles para descargar en esta selección.',
        'archive' => 'No se pudo crear el archivo ZIP.',
    ]],
    default => ['Download unavailable', 'Back to media', 'Back to Lightbox', 'Back to gallery', [
        'missing' => 'The file could not be opened.',
        'hidden' => 'This item is unavailable.',
        'denied' => 'You do not have permission to download this item.',
        'entry' => 'Open the media page and start the download there.',
        'lightboxentry' => 'Open your Lightbox and start the download there again.',
        'collection' => 'There are currently no downloadable files in this selection.',
        'archive' => 'The ZIP archive could not be created.',
    ]],
};

$target = ROOT_PATH . 'index.php';
$label = $home;
if ($problem->visibleId > 0) {
    $target = ROOT_PATH . 'details.php?' . URL_IMAGE_ID . '=' . $problem->visibleId . fourcmsGalleryReturnOrigin($_GET)['query'];
    $label = $media;
} elseif ($problem->lightbox) {
    $target = ROOT_PATH . 'lightbox.php';
    $label = $saved;
    $page = filter_var($_GET[URL_PAGE] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $size = fourcmsGalleryPageSize($_GET['from_lightbox_size'] ?? null);
    $query = array_filter([URL_PAGE => $page, 'from_lightbox_size' => $size], static fn ($value) => $value > 0);
    $target .= $query === [] ? '' : '?' . http_build_query($query);
}

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$site_template->register_vars([
    'fourcms_gallery_account_title' => $escape($title),
    'prepend_head_title' => $escape($title) . ' · ',
    'msg' => '',
    'content' => '<p>' . $escape($messages[$problem->reason]) . '</p><div class="fourcms-account-actions">'
        . '<a class="fourcms-account-button fourcms-account-primary" href="' . $escape($site_sess->url($target, '&')) . '">'
        . $escape($label) . '</a></div>',
]);
$site_template->print_template($site_template->parse_template('fourcms_account'));
require ROOT_PATH . 'includes/page_footer.php';
exit;
