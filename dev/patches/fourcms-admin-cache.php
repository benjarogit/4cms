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
        if (!preg_match('/\A(?:page\.(?:index|categories|top|rss)|data\.(?:auth_and_info|dropdown_selfjump|dropdown_form))(?:\.policy2)?\.-?[0-9]+(?:\..+)?\z/', $name)) {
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
    ],
};

header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'] ?? '';
$route = 'admin/plugins/clear_cache.php';
$error = $result = null;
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
            $site_sess->set_session_var('fourcms_cache_notice', [$removed, $failed]);
            header('Location: ' . $site_sess->url(ROOT_PATH . $route, '&'), true, 303);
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
    $result = $site_sess->get_session_var('fourcms_cache_notice');
    $site_sess->drop_session_var('fourcms_cache_notice');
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
        <?php if ($error !== null): ?>
            <p class="alert alert-danger" role="alert"><?= $escape($error) ?></p>
        <?php endif; ?>
        <?php if (is_array($result)): ?>
            <div class="alert <?= $result[1] > 0 ? 'alert-warning' : 'alert-success' ?>" role="status">
                <?= $escape(sprintf($copy['result'], $result[0])) ?>
                <?php if ($result[1] > 0): ?>
                    <?= $escape(sprintf($copy['partial'], $result[1])) ?>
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
                <form class="card-footer d-flex justify-content-end" method="post" action="<?= $escape($site_sess->url(ROOT_PATH . $route, '&')) ?>">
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
