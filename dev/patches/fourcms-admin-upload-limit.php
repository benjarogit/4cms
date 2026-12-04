<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsAdminRejectOversizedImagePost(): void
{
    $action = $_GET['action'] ?? null;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !in_array($action, ['saveimages', 'updateimage'], true)
        || $_POST !== [] || $_FILES !== []) {
        return;
    }

    $limit = ini_parse_quantity((string) ini_get('post_max_size'));
    if ($limit > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) {
        fourcmsAdminImageUploadLimitPage($action);
    }
}

function fourcmsAdminImageUploadLimitValue(string $key, int $max): ?int
{
    $value = $_GET[$key] ?? null;
    return is_string($value) && preg_match('/\A[1-9][0-9]{0,9}\z/', $value) && (int) $value <= $max
        ? (int) $value : null;
}

function fourcmsAdminImageUploadLimitPage(string $action): never
{
    $language = $_GET['l'] ?? $_GET['upload_lang'] ?? '';
    [$locale, $title, $hint, $batchHint, $retry, $edit, $list] = match ($language) {
        'deutsch' => ['de', 'Upload zu groß', 'Die Gesamtgröße überschreitet das Serverlimit. Wähle kleinere Dateien und gib deine Änderungen erneut ein.',
            'Du kannst den Stapel auch aufteilen.', 'Zur Stapelanlage', 'Zur Bildbearbeitung', 'Zur Bildliste'],
        'spanish' => ['es', 'Carga demasiado grande', 'El tamaño total supera el límite del servidor. Selecciona archivos más pequeños y vuelve a introducir tus cambios.',
            'También puedes dividir el lote.', 'Volver al lote', 'Volver a la edición', 'Volver a las imágenes'],
        default => ['en', 'Upload too large', 'The total size exceeds the server limit. Choose smaller files and enter your changes again.',
            'You can also split the batch.', 'Back to the batch', 'Back to editing', 'Back to the image list'],
    };

    $query = ['action' => 'modifyimages'];
    $label = $list;
    if ($action === 'saveimages') {
        $hint .= ' ' . $batchHint;
        $query = ['action' => 'addimages', 'num_newimages' => fourcmsAdminImageUploadLimitValue('retry_count', 10),
            'cat_id' => fourcmsAdminImageUploadLimitValue('retry_category', 4294967295)];
        $context = $_GET['batch_context'] ?? null;
        if (is_string($context) && preg_match('/\A[a-f0-9]{32}\z/', $context)) {
            $query = ['action' => 'addimages', 'batch_receipt' => $context];
        }
        $label = $retry;
    } else {
        $id = fourcmsAdminImageUploadLimitValue('retry_image', 4294967295);
        $source = $_GET['source'] ?? null;
        if ($id !== null) {
            $query = ['action' => 'editimage', 'image_id' => $id,
                'source' => is_string($source) && preg_match('/\A[a-f0-9]{32}\z/', $source) ? $source : null];
            $label = $edit;
        }
    }
    if (in_array($language, ['deutsch', 'english', 'spanish'], true)) {
        $query['l'] = $language;
    }
    $url = htmlspecialchars('images.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986), ENT_QUOTES, 'UTF-8');

    // The discarded body cannot be authenticated. This response ends before
    // the ACP bootstrap and only links to ordinary authenticated GET routes.
    http_response_code(413);
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=UTF-8');
    header('Referrer-Policy: no-referrer');
    ?>
<!doctype html>
<html lang="<?= $locale ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?> · 4images</title>
    <script src="fourcms-admin.js"></script>
    <link rel="stylesheet" href="fourcms-tabler.min.css">
    <link rel="stylesheet" href="fourcms-admin.css">
</head>
<body class="fourcms-acp">
    <main class="page page-center fourcms-acp-main">
        <div class="container-tight py-4">
            <section class="card" aria-labelledby="upload-limit-title">
                <div class="card-body">
                    <h1 class="h2" id="upload-limit-title"><?= $title ?></h1>
                    <p><?= $hint ?></p>
                    <a class="btn btn-primary" href="<?= $url ?>"><?= $label ?></a>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
    <?php
    exit;
}
