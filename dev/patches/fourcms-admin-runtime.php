<?php

declare(strict_types=1);

if (!defined('IN_CP') || !isset($site_sess, $user_info) || $user_info['user_level'] != ADMIN) {
    http_response_code(404);
    exit;
}

$labels = match (fourcmsAdminLabels()[0]) {
    'de' => [
        'title' => 'PHP-Umgebung', 'runtime' => 'Laufzeit', 'version' => 'PHP-Version', 'interface' => 'Server-Schnittstelle',
        'memory' => 'Speicherlimit', 'uploads' => 'Uploadgrenzen', 'enabled' => 'Datei-Uploads',
        'per_file' => 'Größe pro Datei', 'per_request' => 'Größe der gesamten Anfrage', 'file_count' => 'Dateien pro Anfrage',
        'available' => 'Verfügbar', 'unavailable' => 'Nicht verfügbar', 'enabled_value' => 'Aktiviert', 'disabled_value' => 'Deaktiviert',
        'features' => 'PHP-Funktionen', 'database' => 'Datenbanktreiber', 'password' => 'Passwort-Hashing',
        'thumbnails' => 'Bildverarbeitung', 'metadata' => 'Bildmetadaten', 'archive' => 'ZIP-Archive',
        'full' => 'Vollständiger PHP-Bericht', 'open' => 'Bericht in neuem Tab öffnen',
        'report_hint' => 'Der vollständige Bericht enthält auch Server-, Umgebungs- und Sitzungsdaten.',
        'report_unavailable' => 'Der Server stellt den vollständigen PHP-Bericht nicht bereit.',
        'invalid' => 'Öffne den Bericht über die Schaltfläche auf dieser Seite.',
        'session' => 'Die Sitzung konnte nicht bestätigt werden. Lade die Seite neu und versuche es erneut.',
    ],
    'es' => [
        'title' => 'Entorno PHP', 'runtime' => 'Ejecución', 'version' => 'Versión de PHP', 'interface' => 'Interfaz del servidor',
        'memory' => 'Límite de memoria', 'uploads' => 'Límites de subida', 'enabled' => 'Subidas de archivos',
        'per_file' => 'Tamaño por archivo', 'per_request' => 'Tamaño de toda la solicitud', 'file_count' => 'Archivos por solicitud',
        'available' => 'Disponible', 'unavailable' => 'No disponible', 'enabled_value' => 'Activadas', 'disabled_value' => 'Desactivadas',
        'features' => 'Funciones de PHP', 'database' => 'Controlador de base de datos', 'password' => 'Hash de contraseñas',
        'thumbnails' => 'Procesamiento de imágenes', 'metadata' => 'Metadatos de imagen', 'archive' => 'Archivos ZIP',
        'full' => 'Informe completo de PHP', 'open' => 'Abrir informe en otra pestaña',
        'report_hint' => 'El informe completo incluye datos del servidor, del entorno y de la sesión.',
        'report_unavailable' => 'El servidor no ofrece el informe completo de PHP.',
        'invalid' => 'Abre el informe con el botón de esta página.',
        'session' => 'No se pudo verificar la sesión. Recarga la página y vuelve a intentarlo.',
    ],
    default => [
        'title' => 'PHP environment', 'runtime' => 'Runtime', 'version' => 'PHP version', 'interface' => 'Server interface',
        'memory' => 'Memory limit', 'uploads' => 'Upload limits', 'enabled' => 'File uploads',
        'per_file' => 'Size per file', 'per_request' => 'Total request size', 'file_count' => 'Files per request',
        'available' => 'Available', 'unavailable' => 'Unavailable', 'enabled_value' => 'Enabled', 'disabled_value' => 'Disabled',
        'features' => 'PHP capabilities', 'database' => 'Database driver', 'password' => 'Password hashing',
        'thumbnails' => 'Image processing', 'metadata' => 'Image metadata', 'archive' => 'ZIP archives',
        'full' => 'Full PHP report', 'open' => 'Open report in a new tab',
        'report_hint' => 'The full report includes server, environment and session details.',
        'report_unavailable' => 'The server does not provide the full PHP report.',
        'invalid' => 'Open the report using the button on this page.',
        'session' => 'The session could not be verified. Reload the page and try again.',
    ],
};

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$reportAvailable = function_exists('phpinfo');
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? '';
$error = null;
if ($requestMethod === 'POST') {
    if (!is_string($_POST[$csrf_protection_name] ?? null)) {
        http_response_code(403);
        $error = $labels['session'];
    } else {
        csrf_check();
        if (($_POST['report'] ?? '') !== 'full') {
            http_response_code(400);
            $error = $labels['invalid'];
        } elseif (!$reportAvailable) {
            http_response_code(503);
            $error = $labels['report_unavailable'];
        } else {
            phpinfo();
            return;
        }
    }
} elseif (!in_array($requestMethod, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    $error = $labels['invalid'];
}

$measurements = [
    'runtime' => [
        'version' => PHP_VERSION,
        'interface' => PHP_SAPI,
        'memory' => ini_get('memory_limit'),
    ],
    'uploads' => [
        'enabled' => $labels[filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOLEAN) ? 'enabled_value' : 'disabled_value'],
        'per_file' => ini_get('upload_max_filesize'),
        'per_request' => ini_get('post_max_size'),
        'file_count' => ini_get('max_file_uploads'),
    ],
];
$features = [
    'database' => ['MySQLi', extension_loaded('mysqli')],
    'password' => ['Argon2id', defined('PASSWORD_ARGON2ID')],
    'thumbnails' => ['GD', extension_loaded('gd')],
    'metadata' => ['EXIF', function_exists('exif_read_data')],
    'archive' => ['ZipArchive', class_exists('ZipArchive', false)],
];
$escape = 'fourcmsAdminEscape';
show_admin_header('', ['title' => $labels['title']]);
?>
<?php if ($error !== null): ?>
    <p class="alert alert-danger" role="alert"><?= $escape($error) ?></p>
<?php endif; ?>
<div class="row g-3">
    <?php foreach ($measurements as $section => $rows): ?>
        <section class="col-12 col-lg-6" aria-labelledby="runtime-<?= $section ?>">
            <div class="card h-100">
                <div class="card-header">
                    <h2 class="card-title" id="runtime-<?= $section ?>"><?= $escape($labels[$section]) ?></h2>
                </div>
                <dl class="card-body d-grid gap-2 mb-0">
                    <?php foreach ($rows as $name => $value): ?>
                        <div class="d-flex flex-wrap justify-content-between align-items-baseline column-gap-3 row-gap-1">
                            <dt class="text-secondary"><?= $escape($labels[$name]) ?></dt>
                            <dd class="text-break fw-semibold mb-0" data-runtime-value="<?= $name ?>">
                                <?= $escape($value === false || $value === '' ? $labels['unavailable'] : $value) ?>
                            </dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </div>
        </section>
    <?php endforeach; ?>
    <section class="col-12" aria-labelledby="runtime-features">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title" id="runtime-features"><?= $escape($labels['features']) ?></h2>
            </div>
            <ul class="list-group list-group-flush">
                <?php foreach ($features as $name => [$feature, $available]): ?>
                    <li class="list-group-item d-flex flex-wrap align-items-center gap-2">
                        <span class="flex-grow-1"><?= $escape($labels[$name]) ?> <span class="text-secondary">(<?= $feature ?>)</span></span>
                        <span class="badge <?= $available ? 'bg-green-lt' : 'bg-secondary-lt' ?>">
                            <span class="text-body"><?= $escape($labels[$available ? 'available' : 'unavailable']) ?></span>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
    <div class="col-12">
        <details class="card">
            <summary class="card-body fw-semibold"><?= $escape($labels['full']) ?></summary>
            <div class="card-body border-top">
                <?php if ($reportAvailable): ?>
                    <p class="text-secondary mb-3"><?= $escape($labels['report_hint']) ?></p>
                    <form action="<?= $escape($site_sess->url('phpinfo.php', '&')) ?>" method="post" target="_blank" rel="noopener">
                        <?php if (!$csrf_protection_enable || !$csrf_protection_backend) { echo csrf_form_input(); } ?>
                        <button class="btn btn-outline-primary" name="report" value="full"><?= $escape($labels['open']) ?></button>
                    </form>
                <?php else: ?>
                    <p class="text-secondary mb-0"><?= $escape($labels['report_unavailable']) ?></p>
                <?php endif; ?>
            </div>
        </details>
    </div>
</div>
<?php show_admin_footer(); ?>
