<?php

if (!defined('IN_CP') || (int) ($user_info['user_level'] ?? GUEST) !== ADMIN) {
    if (!defined('IN_CP')) {
        http_response_code(404);
    }
    return;
}

header('Cache-Control: private, no-store');
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

[$locale] = fourcmsAdminLabels();
[$title, $message, $library] = match ($locale) {
    'de' => ['Medienverarbeitung', 'Das Ergebnis erscheint auf der Seite, auf der du den Auftrag gestartet hast.', 'Zur Mediathek'],
    'es' => ['Procesamiento de archivos', 'El resultado aparece en la página donde iniciaste la operación.', 'Ir a la biblioteca'],
    default => ['Media processing', 'The result appears on the page where you started the operation.', 'Open the media library'],
};
$escape = 'fourcmsAdminEscape';
?>
<!doctype html>
<html lang="<?= $escape($locale) ?>" dir="<?= $escape($lang['direction'] ?? 'ltr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($title) ?></title>
    <script src="fourcms-admin.js"></script>
    <link rel="stylesheet" href="fourcms-tabler.min.css">
    <link rel="stylesheet" href="fourcms-admin.css">
</head>
<body>
    <main class="p-3 overflow-auto vh-100">
        <h1 class="h2"><?= $escape($title) ?></h1>
        <p class="text-secondary"><?= $escape($message) ?></p>
        <a class="btn" href="<?= $escape($site_sess->url('images.php?action=modifyimages', '&')) ?>"><?= $escape($library) ?></a>
    </main>
</body>
</html>
