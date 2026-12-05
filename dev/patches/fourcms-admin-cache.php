<?php

if (!defined('IN_CP') || !isset($site_sess, $user_info) || $user_info['user_level'] != ADMIN) {
    http_response_code(404);
    exit;
}

function fourcmsAdminCacheFiles(string $directory): Generator
{
    $directory = rtrim($directory, DIRECTORY_SEPARATOR === '\\' ? '/\\' : '/');
    $resolved = $directory !== '' && !is_link($directory) ? realpath($directory) : false;
    if ($resolved === false || $resolved === DIRECTORY_SEPARATOR || !is_readable($resolved)) {
        throw new RuntimeException('Cache directory unavailable.');
    }

    foreach (new FilesystemIterator($resolved) as $entry) {
        $name = $entry->getFilename();
        if (!preg_match('/\Athumb-webp\.[0-9]{1,3}\z/', $name)
            && !preg_match('/\A(?:page\.(?:index|categories|top|rss)|data\.(?:auth_and_info|dropdown_selfjump|dropdown_form))(?:\.policy2)?\.-?[0-9]+(?:\..+)?\z/', $name)) {
            continue;
        }
        $path = $entry->getPathname();
        clearstatcache(true, $path);
        $stat = @lstat($path);
        if ($stat !== false && ($stat['mode'] & 0170000) === 0100000) {
            yield $path;
        }
    }
}

$copy = match (fourcmsAdminLabels()[0]) {
    'de' => [
        'title' => 'Cache leeren', 'scope' => 'Galerie-Cache', 'files' => 'Erkannte Cachedateien',
        'enabled' => 'Aktiviert', 'disabled' => 'Deaktiviert', 'state' => 'Zwischenspeicherung',
        'hint' => '4images kann Seiten, Feeds und Kategoriedaten zwischenspeichern. Nach dem Leeren werden bei aktivem Cache benötigte Kopien neu aufgebaut.',
        'empty' => 'Es sind keine Galerie-Cachedateien vorhanden.',
        'result' => 'Entfernte Cachedateien: %d.', 'partial' => 'Dateien konnten nicht entfernt werden: %d.',
        'unavailable' => 'Das Cache-Verzeichnis ist nicht verfügbar. Prüfe den eingestellten Speicherort und die Leserechte.',
        'invalid' => 'Starte die Aktion über die Schaltfläche auf dieser Seite.',
        'session' => 'Die Sitzung konnte nicht bestätigt werden. Lade die Seite neu und versuche es erneut.',
        'receipt_unavailable' => 'Die Bestätigung ist nicht mehr verfügbar. Unten siehst du den aktuellen Cache-Stand.',
    ],
    'es' => [
        'title' => 'Vaciar caché', 'scope' => 'Caché de la galería', 'files' => 'Archivos de caché detectados',
        'enabled' => 'Activada', 'disabled' => 'Desactivada', 'state' => 'Almacenamiento en caché',
        'hint' => '4images puede almacenar páginas, feeds y datos de categorías en caché. Si la caché está activa, los archivos necesarios se regeneran después de vaciarla.',
        'empty' => 'No hay archivos de caché de la galería.',
        'result' => 'Archivos de caché eliminados: %d.', 'partial' => 'No se pudieron eliminar estos archivos: %d.',
        'unavailable' => 'El directorio de caché no está disponible. Comprueba la ubicación y los permisos de lectura.',
        'invalid' => 'Inicia la acción con el botón de esta página.',
        'session' => 'No se pudo verificar la sesión. Recarga la página y vuelve a intentarlo.',
        'receipt_unavailable' => 'La confirmación ya no está disponible. Debajo se muestra el estado actual de la caché.',
    ],
    default => [
        'title' => 'Clear cache', 'scope' => 'Gallery cache', 'files' => 'Recognized cache files',
        'enabled' => 'Enabled', 'disabled' => 'Disabled', 'state' => 'Caching',
        'hint' => '4images can cache pages, feeds and category data. When caching is enabled, needed files are rebuilt after clearing.',
        'empty' => 'There are no gallery cache files.',
        'result' => 'Cache files removed: %d.', 'partial' => 'Cache files that could not be removed: %d.',
        'unavailable' => 'The cache directory is unavailable. Check the configured location and read permissions.',
        'invalid' => 'Start the action using the button on this page.',
        'session' => 'The session could not be verified. Reload the page and try again.',
        'receipt_unavailable' => 'The confirmation is no longer available. The current cache status is shown below.',
    ],
};

header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'] ?? '';
$route = 'admin/plugins/clear_cache.php';
$error = $result = null;
$receiptMissing = false;
$account = (int) $user_info['user_id'];
if ($method === 'POST') {
    if (!is_string($_POST[$csrf_protection_name] ?? null)) {
        http_response_code(403);
        $error = $copy['session'];
    } elseif (($_POST['action'] ?? '') !== 'clearcache') {
        http_response_code(400);
        $error = $copy['invalid'];
    } else {
        // Keep the destructive action protected even if global rewriting is disabled.
        if (!$csrf_protection_enable || !$csrf_protection_backend) {
            csrf_check();
        }
        try {
            $receiptKey = bin2hex(random_bytes(16));
            $removed = $failed = 0;
            foreach (fourcmsAdminCacheFiles($cache_path) as $file) {
                if (@unlink($file)) {
                    $removed++;
                } else {
                    clearstatcache(true, $file);
                    if (@lstat($file) !== false) {
                        $failed++;
                    }
                }
            }
            $receipts = (array) $site_sess->get_session_var('fourcms_cache_receipts');
            $receipts[$receiptKey] = ['account' => $account, 'removed' => $removed, 'failed' => $failed];
            $site_sess->set_session_var('fourcms_cache_receipts', array_slice($receipts, -12, null, true));
            header('Location: ' . $site_sess->url(ROOT_PATH . $route . '?receipt=' . $receiptKey . '#gallery-cache-feedback', '&'), true, 303);
            exit;
        } catch (RuntimeException) {
            http_response_code(503);
            $error = $copy['unavailable'];
        }
    }
} elseif (!in_array($method, ['GET', 'HEAD'], true) || ($_GET['action'] ?? '') === 'clearcache') {
    header('Allow: ' . (($_GET['action'] ?? '') === 'clearcache' ? 'POST' : 'GET, HEAD, POST'));
    http_response_code(405);
    $error = $copy['invalid'];
} elseif ($method === 'GET') {
    $receiptKey = $_GET['receipt'] ?? null;
    if (is_string($receiptKey) && preg_match('/\A[a-f0-9]{32}\z/', $receiptKey)) {
        $receipts = (array) $site_sess->get_session_var('fourcms_cache_receipts');
        $receipt = $receipts[$receiptKey] ?? null;
        if (($receipt['account'] ?? null) === $account) {
            $result = $receipt;
            unset($receipts[$receiptKey]);
            $site_sess->set_session_var('fourcms_cache_receipts', $receipts);
        } else {
            $receiptMissing = true;
        }
    }
}

try {
    $count = iterator_count(fourcmsAdminCacheFiles($cache_path));
} catch (RuntimeException) {
    $count = null;
    if ($error === null) {
        http_response_code(503);
        $error = $copy['unavailable'];
    }
}

$escape = 'fourcmsAdminEscape';
show_admin_header('', ['title' => $copy['title']]);
?>
<div class="row">
    <div class="col-12 col-xl-8">
        <?php if ($error !== null || $result !== null || $receiptMissing): ?>
            <div id="gallery-cache-feedback" tabindex="-1">
                <?php if ($error !== null): ?>
                    <p class="alert alert-danger" role="alert"><?= $escape($error) ?></p>
                <?php endif; ?>
                <?php if ($result !== null): ?>
                    <div class="alert <?= $result['failed'] > 0 ? 'alert-warning' : 'alert-success' ?>" role="status">
                        <?= $escape(sprintf($copy['result'], $result['removed'])) ?>
                        <?php if ($result['failed'] > 0): ?>
                            <?= $escape(sprintf($copy['partial'], $result['failed'])) ?>
                        <?php endif; ?>
                    </div>
                <?php elseif ($receiptMissing): ?>
                    <p class="alert alert-info" role="status"><?= $escape($copy['receipt_unavailable']) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <section class="card" aria-labelledby="gallery-cache-heading">
            <div class="card-header">
                <h2 class="card-title" id="gallery-cache-heading"><?= $escape($copy['scope']) ?></h2>
            </div>
            <div class="card-body">
                <p><?= $escape($copy['hint']) ?></p>
                <dl class="d-grid gap-2 mb-0">
                    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2">
                        <dt class="text-secondary"><?= $escape($copy['state']) ?></dt>
                        <dd class="mb-0"><span class="badge <?= $cache_enable ? 'bg-green-lt' : 'bg-secondary-lt' ?>">
                            <?= $escape($copy[$cache_enable ? 'enabled' : 'disabled']) ?>
                        </span></dd>
                    </div>
                    <?php if ($count !== null): ?>
                        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2">
                            <dt class="text-secondary"><?= $escape($copy['files']) ?></dt>
                            <dd class="mb-0 fw-semibold" data-cache-count><?= $count ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>
            </div>
            <?php if ($count === 0): ?>
                <div class="card-footer text-secondary"><?= $escape($copy['empty']) ?></div>
            <?php elseif ($count !== null): ?>
                <form class="card-footer d-flex justify-content-end" method="post" action="<?= $escape($site_sess->url(ROOT_PATH . $route . '#gallery-cache-feedback', '&')) ?>">
                    <?php if (!$csrf_protection_enable || !$csrf_protection_backend): ?>
                        <?= csrf_form_input() ?>
                    <?php endif; ?>
                    <input type="hidden" name="action" value="clearcache">
                    <button type="submit" class="btn btn-primary"><?= $escape($copy['title']) ?></button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php
show_admin_footer();
