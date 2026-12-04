<?php

declare(strict_types=1);

if (!defined('FOURCMS_SETUP_ENTRY')) {
    http_response_code(404);
    exit;
}

// Only disable a source when PHP cannot accept the pinned archive. Multipart
// framing varies by client, so a narrow margin is a warning, not a hard limit.
function archiveUploadCheck(): array
{
    $baseline = json_decode(file_get_contents(__DIR__ . '/baseline.json'), true, flags: JSON_THROW_ON_ERROR);
    $bytes = $baseline['archiveBytes'];
    $parse = static fn(string $name): ?int => function_exists('ini_parse_quantity')
        ? ini_parse_quantity(ini_get($name)) : null;
    $upload = $parse('upload_max_filesize');
    $post = $parse('post_max_size');
    $issue = match (true) {
        !filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOLEAN), (int) ini_get('max_file_uploads') < 1 => 'off',
        $upload > 0 && $upload < $bytes => 'file',
        $post > 0 && $post <= $bytes => 'post',
        default => null,
    };
    return ['bytes' => $bytes, 'issue' => $issue, 'warning' => $issue ?? match (true) {
        $upload === null || $post === null => 'unknown',
        $post > $bytes && $post - $bytes < 4096 => 'tight',
        default => null,
    }];
}

function archiveUploadAdvice(array $check, string $lang, string $route, Closure $t): void
{
    $size = number_format($check['bytes'], 0, '', $lang === 'de' ? '.' : ',');
    ?>
    <p class="mb-0"><?= $t("The original ZIP is $size bytes. The request also includes form fields.",
        "Das Original-ZIP ist $size Byte groß. Die Anfrage enthält zusätzlich die Formularfelder.") ?></p>
    <?php if ($check['warning'] !== null): ?>
    <div class="alert alert-warning d-block text-break text-body" role="status">
        <strong><?= match ($check['warning']) {
            'off' => $t('PHP file uploads are disabled.', 'PHP-Dateiuploads sind deaktiviert.'),
            'file' => $t('The ZIP exceeds upload_max_filesize.', 'Das ZIP überschreitet upload_max_filesize.'),
            'post' => $t('The ZIP and form exceed post_max_size.', 'ZIP und Formular überschreiten post_max_size.'),
            'unknown' => $t('PHP upload limits could not be checked.', 'Die PHP-Uploadgrenzen konnten nicht geprüft werden.'),
            default => $t('The form may exceed post_max_size.', 'Das Formular könnte post_max_size überschreiten.'),
        } ?></strong>
        <p class="mt-2"><?= $t('For uploads, allow at least 2M per file and 4M per request. Web server limits can be lower.',
            'Für Uploads empfehlen wir mindestens 2M je Datei und 4M je Anfrage. Der Webserver kann niedrigere Grenzen setzen.') ?></p>
        <a class="alert-link text-body text-decoration-underline" href="?lang=<?= $lang ?>&amp;route=<?= $route ?>&amp;source=server"><?= $t('Use the ZIP on the server', 'ZIP auf dem Server verwenden') ?></a>
    </div>
    <?php endif;
}

function archivePage(string $lang, string $route, string $state, int $status, ?array $summary = null): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    $de = $lang === 'de';
    $t = static fn(string $en, string $ger): string => fourcmsSetupViewEscape($de ? $ger : $en);
    $sources = [
        'upload' => $t('Upload ZIP', 'ZIP hochladen'),
        'server' => $t('On the server', 'Auf dem Server'),
        'github' => 'GitHub',
    ];
    $existing = $route === 'existing';
    if ($existing) {
        unset($sources['github']);
    }
    $source = $_POST['source'] ?? $_GET['source'] ?? 'upload';
    if (!is_string($source) || !isset($sources[$source])) {
        $source = 'upload';
    }
    $message = match ($state) {
        'choose' => $status === 400
            ? $t('The form no longer matches this route. Nothing ran. Choose an installation type again.',
                'Das Formular passt nicht mehr zu diesem Weg. Es wurde nichts ausgeführt. Wähle die Installationsart erneut.')
            : '',
        'requirements' => $t('Check PHP 8.4 or newer, ZIP support, sessions and the private setup key. See the integration guide.',
            'Prüfe PHP ab 8.4, ZIP-Unterstützung, Sitzungen und den privaten Einrichtungsschlüssel. Details stehen in der Integrationsanleitung.'),
        'occupied' => $t('The destination already exists. Its contents were preserved and have not been verified. Check the private integration record and configuration status.',
            'Das Ziel ist bereits belegt. Die Dateien blieben unverändert und wurden nicht geprüft. Prüfe das private Integrationsprotokoll und den Einrichtungsstand.'),
        'access' => $t('Check the setup key and submit the current form again.', 'Prüfe den Einrichtungsschlüssel und sende das aktuelle Formular erneut ab.'),
        'confirm' => $existing
            ? $t('Confirm that you are checking a backup copy.', 'Bestätige, dass du eine wiederhergestellte Kopie prüfst.')
            : $t('Confirm the destination and backup notice.', 'Bestätige das Ziel und den Sicherungshinweis.'),
        'size' => $t('The request exceeds the upload limit. Use the server option or adjust the PHP limits.', 'Die Anfrage überschreitet das Uploadlimit. Nutze die Serveroption oder passe die PHP-Grenzen an.'),
        'invalid' => $t('Supply the unchanged original 4images 1.11 ZIP. Check the selected source and file access.', 'Das unveränderte Originalarchiv von 4images 1.11 wird benötigt. Prüfe Quelle und Dateizugriff.'),
        'download' => $t('The GitHub download failed. Try the original ZIP instead.', 'Der GitHub-Download ist fehlgeschlagen. Verwende das Original-ZIP.'),
        'failed' => $existing
            ? $t('The comparison failed. Check the configured restore directory, read permissions, temporary space and PHP log.',
                'Der Vergleich ist fehlgeschlagen. Prüfe das konfigurierte Verzeichnis, Leserechte, temporären Speicherplatz und PHP-Protokoll.')
            : $t('Preparation could not be confirmed. Check the PHP log, private directory permissions, disk space and destination before retrying.', 'Die Vorbereitung konnte nicht bestätigt werden. Prüfe PHP-Protokoll, Rechte im privaten Verzeichnis, Speicherplatz und Ziel vor einem neuen Versuch.'),
        default => '',
    };
    $title = match ($state) {
        'choose' => $t('Set up 4cms', '4cms einrichten'),
        'preview' => $t('File comparison', 'Dateivergleich'),
        'ready' => $t('Gallery files verified', 'Galeriedateien geprüft'),
        'occupied' => $t('Destination in use', 'Ziel bereits belegt'),
        default => $existing ? $t('Check an installed gallery', 'Bestehende Galerie prüfen') : $t('Prepare a new gallery', 'Neue Galerie vorbereiten'),
    };
    $query = 'route=' . $route . ($route === 'choose' ? '' : '&amp;source=' . $source);
    $destination = '.local/integrations/browser/site';
    ?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ?> · 4cms</title>
    <script src="?asset=theme"></script>
    <link rel="stylesheet" href="?asset=tabler">
    <link rel="stylesheet" href="?asset=setup">
</head>
<body class="fourcms-setup">
<header class="fourcms-setup-header">
    <div class="fourcms-setup-header-inner">
        <div class="fourcms-setup-brand"><strong>4cms</strong><span>4images 1.11 · Community Upgrade</span></div>
        <div class="fourcms-setup-controls">
            <?php if (!in_array($state, ['ready', 'preview'], true)): ?>
            <nav class="fourcms-setup-languages" aria-label="<?= $t('Language', 'Sprache') ?>">
                <?php foreach (['en' => 'English', 'de' => 'Deutsch'] as $code => $label): ?>
                <a lang="<?= $code ?>" href="?lang=<?= $code ?>&amp;<?= $query ?>"<?= $lang === $code ? ' aria-current="true"' : '' ?>><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
            <?php endif; ?>
            <label data-acp-theme-control hidden>
                <span class="visually-hidden"><?= $t('Appearance', 'Darstellung') ?></span>
                <select class="form-select" data-acp-theme>
                    <option value="system">System</option>
                    <option value="light"><?= $t('Light', 'Hell') ?></option>
                    <option value="dark"><?= $t('Dark', 'Dunkel') ?></option>
                </select>
            </label>
        </div>
    </div>
</header>
<main class="fourcms-setup-main">
    <?php if ($route !== 'choose' && $state !== 'ready'): ?>
        <a class="btn mb-3" href="?lang=<?= $lang ?>">← <?= $t('Choose installation type', 'Installationsart wählen') ?></a>
    <?php endif; ?>
    <div class="fourcms-setup-intro">
        <h1><?= $title ?></h1>
        <?php if ($state === 'ready'): ?>
        <p><?= $t('The files are ready. Database and administrator setup still need to run.', 'Die Dateien sind vorbereitet. Datenbank und Administratorkonto müssen noch eingerichtet werden.') ?></p>
        <?php elseif ($route === 'choose'): ?>
        <p><?= $t('4cms is an unofficial community upgrade for 4images 1.11. Both routes use the separately obtained original. Choose the route that matches your gallery.',
            '4cms ist ein inoffizielles Community-Upgrade für 4images 1.11. Beide Wege benötigen das separat bezogene Original. Wähle den passenden Einstieg für deine Galerie.') ?></p>
        <?php elseif ($summary !== null): ?>
        <p><?= $t('The comparison is complete. No gallery files were changed.', 'Der Vergleich ist abgeschlossen. Die Galeriedateien blieben unverändert.') ?></p>
        <?php elseif ($existing): ?>
        <p><?= $t('Compare the managed files of a restored gallery with the original and 4cms. This preview leaves the gallery unchanged. Keep your configuration and skip fresh setup.',
            'Vergleiche die verwalteten Dateien einer wiederhergestellten Galerie mit dem Original und 4cms. Die Vorschau lässt die Galerie unverändert. Behalte deine Konfiguration und überspringe die Neuinstallation.') ?></p>
        <?php elseif ($state !== 'occupied'): ?>
        <p><?= $t('4cms combines the original 4images 1.11 files with the community upgrade in one gallery. You can start with the ZIP without installing 4images first.', '4cms verbindet die Originaldateien von 4images 1.11 und das Community-Upgrade in einer Galerie. Du kannst direkt mit dem ZIP beginnen.') ?></p>
        <?php endif; ?>
    </div>
    <?php if ($message !== ''): ?><p role="alert" class="alert alert-warning text-body text-break"><?= $message ?></p><?php endif; ?>
    <?php if ($state === 'choose'): ?>
    <div class="row g-3">
        <div class="col-md-6">
            <section class="card h-100 fourcms-setup-panel"><div class="card-body d-flex flex-column align-items-start">
                <h2><?= $t('New gallery', 'Neue Galerie') ?></h2>
                <p><?= $t('Start with an empty database. Supply the original ZIP or fetch the pinned version from GitHub. Prepare one gallery, then set up its database and administrator.',
                    'Beginne mit einer leeren Datenbank. Stelle das Original-ZIP bereit oder lade die festgelegte Version von GitHub. Bereite eine Galerie vor und richte danach Datenbank und Administratorkonto ein.') ?></p>
                <a class="btn btn-primary mt-auto text-wrap" href="?lang=<?= $lang ?>&amp;route=fresh"><?= $t('Choose original source', 'Originalquelle wählen') ?></a>
            </div></section>
        </div>
        <div class="col-md-6">
            <section class="card h-100 fourcms-setup-panel"><div class="card-body d-flex flex-column align-items-start">
                <h2><?= $t('Installed 4images or 4cms', '4images oder 4cms bereits installiert') ?></h2>
                <p><?= $t('Back up the database, configuration, files and media. Restore them in isolation. Check which files would change and which customizations need attention. Activation stays on the command line.',
                    'Sichere Datenbank, Konfiguration, Dateien und Medien. Stelle sie isoliert wieder her. Prüfe, welche Dateien sich ändern würden und welche Anpassungen du klären musst. Die Aktivierung erfolgt über die Kommandozeile.') ?></p>
                <a class="btn mt-auto text-wrap" href="?lang=<?= $lang ?>&amp;route=existing"><?= $t('Review an existing gallery', 'Bestehende Galerie prüfen') ?></a>
            </div></section>
        </div>
    </div>
    <p class="mt-4 text-break"><?= $t('Check the original licence and the package notices before deployment.', 'Prüfe vor dem Einsatz die Originallizenz und die Hinweise im Paket.') ?>
        <code>docs/THIRD-PARTY-LICENSES<?= $de ? '.de' : '' ?>.md</code></p>
    <?php elseif ($state === 'configure'): ?>
    <section class="card fourcms-setup-panel fourcms-setup-layout"><div class="card-body text-break">
        <h2><?= $t('Connect a restored copy', 'Wiederhergestellte Kopie auswählen') ?></h2>
        <ol>
            <li><?= $t('Back up the database, configuration, files and media. Test the restore in isolation and stop writes.',
                'Sichere Datenbank, Konfiguration, Dateien und Medien. Teste die Wiederherstellung isoliert und stoppe Schreibzugriffe.') ?></li>
            <li><?= $t('Set the PHP process variable below to the absolute path of the restored gallery. Give PHP read access only. Keep temporary files, sessions and logs elsewhere.',
                'Setze die folgende PHP-Umgebungsvariable auf den absoluten Pfad der Kopie. Gib PHP dort nur Leserechte. Lege temporäre Dateien, Sitzungen und Protokolle außerhalb der Kopie ab.') ?> <code>FOURCMS_EXISTING_SITE</code></li>
            <li><?= $t('Configure the private setup key, reload this page and provide the original ZIP.',
                'Richte den privaten Einrichtungsschlüssel ein, lade diese Seite neu und stelle das Original-ZIP bereit.') ?></li>
        </ol>
        <p class="mb-0"><?= $t('Alternatively, run the comparison from the command line. See', 'Alternativ kannst du den Vergleich auf der Kommandozeile durchführen. Siehe') ?>
            <code>docs/UPDATING<?= $de ? '.de' : '' ?>.md</code>.</p>
    </div></section>
    <?php elseif ($summary !== null): ?>
        <?php archivePreview($summary, $lang, $t); ?>
    <?php elseif ($state === 'ready'): ?>
    <section class="card fourcms-setup-panel fourcms-setup-layout"><div class="card-body text-break">
        <h2><?= $t('Continue on the server', 'Auf dem Server fortfahren') ?></h2>
        <ol class="mb-0">
            <li><?= $t('Check the private record', 'Prüfe das private Protokoll') ?> <code>.local/integrations/browser/integration.json</code>.</li>
            <li><?= $t('For a verified fresh gallery, switch the document root to', 'Stelle bei einer geprüften neuen Galerie das Webverzeichnis um auf') ?> <code><?= $destination ?></code>.</li>
            <li><?= $t('Keep the same private FOURCMS_SETUP_KEY_FILE for the new root, then open', 'Behalte dieselbe private FOURCMS_SETUP_KEY_FILE für das neue Ziel bei und öffne anschließend') ?> <code>install.php</code>.</li>
        </ol>
    </div></section>
    <?php elseif (!in_array($state, ['requirements', 'occupied'], true)): ?>
    <?php
    $upload = $source === 'upload' ? archiveUploadCheck() : null;
    $unavailable = ($upload['issue'] ?? null) !== null || ($source === 'github' && !extension_loaded('curl'));
    ?>
    <form method="post" enctype="multipart/form-data" action="?lang=<?= $lang ?>&amp;<?= $query ?>" class="row g-4">
        <input type="hidden" name="route" value="<?= $route ?>">
        <input type="hidden" name="csrf" value="<?= fourcmsSetupViewEscape($_SESSION['archive_csrf']) ?>">
        <input type="hidden" name="source" value="<?= $source ?>">
        <div class="col-lg-7">
            <section class="card fourcms-setup-panel"><div class="card-body fourcms-setup-stack">
                <h2 class="mb-0"><?= $t('Original archive', 'Originalarchiv') ?></h2>
                <nav class="nav nav-tabs" aria-label="<?= $t('Archive source', 'Archivquelle') ?>">
                    <?php foreach ($sources as $id => $label): ?>
                    <a class="nav-link<?= $id === $source ? ' active' : '' ?>" href="?lang=<?= $lang ?>&amp;route=<?= $route ?>&amp;source=<?= $id ?>"<?= $id === $source ? ' aria-current="page"' : '' ?>><?= $label ?></a>
                    <?php endforeach; ?>
                </nav>
                <?php if ($source === 'upload'): ?>
                <?php archiveUploadAdvice($upload, $lang, $route, $t); ?>
                <?php if (!$unavailable): ?>
                <div>
                    <label class="form-label" for="archive"><?= $t('Original ZIP from your computer', 'Original-ZIP von deinem Computer') ?></label>
                    <input class="form-control" type="file" name="archive" id="archive" accept=".zip,application/zip" required>
                </div>
                <?php endif; ?>
                <?php elseif ($source === 'server'): ?>
                <p class="text-break"><?= $t('Place the original ZIP in the private package directory at', 'Lege das Original-ZIP im privaten Paketverzeichnis ab unter') ?> <code>.local/4images1.11.zip</code>.</p>
                <?php else: ?>
                <p><?= $t('Download the pinned 1.11 revision from the official 4images GitHub repository. This contacts GitHub when you submit.', 'Die festgelegte Version 1.11 wird aus dem offiziellen GitHub-Repository von 4images geladen. Beim Absenden verbindet sich der Server mit GitHub.') ?></p>
                <?php if (!extension_loaded('curl')): ?><p role="alert"><?= $t('Enable PHP cURL or choose a ZIP source.', 'Aktiviere PHP cURL oder wähle eine ZIP-Quelle.') ?></p><?php endif; ?>
                <?php endif; ?>
                <p class="mb-0"><?= $existing ? $t('Use the unchanged 4images 1.11 ZIP. The comparison uses temporary space outside the gallery.', 'Verwende das unveränderte ZIP von 4images 1.11. Der Vergleich benötigt temporären Speicher außerhalb der Galerie.') : $t('4cms checks the original and the finished files before making the directory available. The database stays untouched.', '4cms prüft das Original und die fertigen Dateien, bevor das Verzeichnis bereitsteht. Die Datenbank bleibt unverändert.') ?></p>
            </div></section>
        </div>
        <div class="col-lg-5">
            <section class="card fourcms-setup-panel"><div class="card-body fourcms-setup-stack">
                <?php if ($existing): ?>
                <h2 class="mb-0"><?= $t('Read-only preview', 'Vorschau ohne Änderungen') ?></h2>
                <p class="text-break"><?= $t('The server selects the restored copy through', 'Der Server legt die wiederhergestellte Kopie fest über') ?> <code>FOURCMS_EXISTING_SITE</code>.</p>
                <?php else: ?>
                <h2 class="mb-0"><?= $t('Private destination', 'Privates Ziel') ?></h2>
                <code class="text-break"><?= $destination ?></code>
                <?php endif; ?>
                <?php if (!$unavailable): ?>
                <div>
                    <label class="form-label" for="key"><?= $t('Setup key', 'Einrichtungsschlüssel') ?></label>
                    <input class="form-control" id="key" name="key" type="password" autocomplete="off" maxlength="64" required>
                </div>
                <label class="form-check">
                    <input class="form-check-input" type="checkbox" name="confirm" value="1" required>
                    <span class="form-check-label"><?= $existing ? $t('I have backed up the database, files and media and am checking an isolated restore.', 'Ich habe Datenbank, Dateien und Medien gesichert und prüfe eine isolierte Wiederherstellung.') : $t('I have checked the new destination. I will back up existing files, media and the database before switching sites.', 'Ich habe das neue Ziel geprüft. Vor einem Wechsel sichere ich vorhandene Dateien, Medien und die Datenbank.') ?></span>
                </label>
                <button class="btn btn-primary text-wrap" type="submit"><?= $existing ? $t('Compare files', 'Dateien vergleichen') : $t('Verify and prepare files', 'Dateien prüfen und vorbereiten') ?></button>
                <?php else: ?>
                <p class="mb-0"><?= $t('Choose another original source or adjust PHP and reload this page.', 'Wähle eine andere Originalquelle oder passe PHP an und lade diese Seite neu.') ?></p>
                <?php endif; ?>
            </div></section>
        </div>
    </form>
    <?php endif; ?>
</main>
</body>
</html>
    <?php
    exit;
}

function archivePreview(array $summary, string $lang, Closure $t): void
{
    $counts = $summary['counts'];
    $blocked = $counts['blocked'] > 0;
    $changes = $counts['add'] + $counts['replace'];
    $groups = [
        'blocked' => $t('Needs review', 'Zu klären'),
        'replace' => $t('Replace', 'Ersetzen'),
        'add' => $t('Add', 'Hinzufügen'),
    ];
    $reasons = [
        'modified' => $t('Local changes. Preserve and compare your version.', 'Lokal geändert. Eigene Version sichern und vergleichen.'),
        'missing' => $t('Missing file', 'Datei fehlt'),
        'absent' => $t('Configuration missing', 'Konfiguration fehlt'),
        'unsafe' => $t('Check file type, links and permissions', 'Dateityp, Verknüpfungen und Rechte prüfen'),
        'unavailable' => $t('File could not be read', 'Datei nicht lesbar'),
        'invalid-parent' => $t('Check the parent directory', 'Übergeordnetes Verzeichnis prüfen'),
    ];
    $paths = ['blocked' => (array) $summary['blockers'], 'replace' => [], 'add' => []];
    foreach ($summary['changes'] as $path => $change) {
        $paths[$change['operation']][$path] = null;
    }
    ?>
    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <section class="card fourcms-setup-panel">
                <div class="card-body fourcms-setup-stack text-break">
                    <h2 class="mb-0"><?= $blocked
                        ? $t('Resolve conflicts before proceeding', 'Vor dem Fortfahren Konflikte klären')
                        : ($changes ? $t('Proposed file changes', 'Vorgeschlagene Dateiänderungen')
                            : $t('No managed files need changing', 'Keine verwalteten Dateien zu ändern')) ?></h2>
                    <p class="mb-0"><?= $t('The comparison excludes database contents, media, configuration values and untracked files.',
                        'Datenbankinhalte, Medien, Konfigurationswerte und zusätzliche Dateien sind vom Vergleich ausgenommen.') ?></p>
                    <?php foreach ($groups as $id => $label): ?>
                        <?php if (!$counts[$id]): ?>
                            <div class="py-2"><?= $label ?> <span class="badge bg-secondary-lt ms-1">0</span></div>
                        <?php else: ?>
                            <details data-operation="<?= $id ?>"<?= $id === 'blocked' ? ' open' : '' ?>>
                                <summary class="py-2 fw-bold cursor-pointer"><?= $label ?>
                                    <span class="badge ms-1 <?= $id === 'blocked' ? 'bg-orange-lt' : 'bg-blue-lt' ?>"><?= $counts[$id] ?></span>
                                </summary>
                                <ul class="list-unstyled mb-0">
                                    <?php foreach ($paths[$id] as $path => $reason): ?>
                                        <li class="py-1"><code class="text-reset text-wrap text-break"><?= implode('/<wbr>', array_map('fourcmsSetupViewEscape', explode('/', $path))) ?></code>
                                            <?php if ($reason !== null): ?> · <?= $reasons[$reason] ?? $t('Review this path', 'Pfad prüfen') ?><?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </details>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
        <div class="col-lg-4">
            <section class="card fourcms-setup-panel">
                <div class="card-body fourcms-setup-stack text-break">
                    <h2 class="mb-0"><?= $t('Next steps', 'Nächste Schritte') ?></h2>
                    <?php if ($blocked): ?>
                        <p class="mb-0"><?= $t('Counts are provisional. Keep local changes, resolve each issue on the copy and repeat the comparison.',
                            'Die Zahlen sind vorläufig. Sichere eigene Änderungen, kläre jeden Eintrag an der Kopie und wiederhole den Vergleich.') ?></p>
                    <?php elseif ($changes): ?>
                        <p class="mb-0"><?= $t('Before activation, review the plan on the command line, create a checkpoint and rehearse rollback on the copy.',
                            'Prüfe vor der Aktivierung den Plan auf der Kommandozeile, erstelle einen Sicherungspunkt und erprobe die Rücknahme an der Kopie.') ?></p>
                    <?php else: ?>
                        <p class="mb-0"><?= $t('Keep the current files. Check your configuration, media and customizations separately.',
                            'Behalte den aktuellen Dateistand. Prüfe Konfiguration, Medien und eigene Anpassungen separat.') ?></p>
                    <?php endif; ?>
                    <p class="mb-0"><?= $t('Follow the package guide', 'Folge der Anleitung im Paket') ?>
                        <code>docs/UPDATING<?= $lang === 'de' ? '.de' : '' ?>.md</code>.</p>
                    <a class="btn text-wrap" href="?lang=<?= $lang ?>&amp;route=existing"><?= $t('Start another comparison', 'Neuer Vergleich') ?></a>
                </div>
            </section>
        </div>
    </div>
    <?php
}
