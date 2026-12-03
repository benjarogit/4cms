<?php

declare(strict_types=1);

if (!defined('FOURCMS_SETUP_ENTRY')) {
    http_response_code(404);
    exit;
}

function archivePage(string $lang, string $state, int $status): never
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
    $source = $_POST['source'] ?? $_GET['source'] ?? 'upload';
    if (!is_string($source) || !isset($sources[$source])) {
        $source = 'upload';
    }
    $message = match ($state) {
        'requirements' => $t('Check PHP 8.4 or newer, ZIP support, sessions and the private setup key. See the integration guide.',
            'Prüfe PHP ab 8.4, ZIP-Unterstützung, Sitzungen und den privaten Einrichtungsschlüssel. Details stehen in der Integrationsanleitung.'),
        'occupied' => $t('The destination already exists. Its contents were preserved and have not been verified. Check the private integration record and configuration status.',
            'Das Ziel ist bereits belegt. Die Dateien blieben unverändert und wurden nicht geprüft. Prüfe das private Integrationsprotokoll und den Einrichtungsstand.'),
        'access' => $t('Check the setup key and submit the current form again.', 'Prüfe den Einrichtungsschlüssel und sende das aktuelle Formular erneut ab.'),
        'confirm' => $t('Confirm the destination and backup notice.', 'Bestätige das Ziel und den Sicherungshinweis.'),
        'size' => $t('The request exceeds the upload limit. Use the server option or adjust the PHP limits.', 'Die Anfrage überschreitet das Uploadlimit. Nutze die Serveroption oder passe die PHP-Grenzen an.'),
        'invalid' => $t('Supply the unchanged original 4images 1.11 ZIP. Check the selected source and file access.', 'Das unveränderte Originalarchiv von 4images 1.11 wird benötigt. Prüfe Quelle und Dateizugriff.'),
        'download' => $t('The GitHub download failed. Try the original ZIP instead.', 'Der GitHub-Download ist fehlgeschlagen. Verwende das Original-ZIP.'),
        'failed' => $t('Preparation could not be confirmed. Check the PHP log, private directory permissions, disk space and destination before retrying.', 'Die Vorbereitung konnte nicht bestätigt werden. Prüfe PHP-Protokoll, Rechte im privaten Verzeichnis, Speicherplatz und Ziel vor einem neuen Versuch.'),
        default => '',
    };
    $title = match ($state) {
        'ready' => $t('Gallery files verified', 'Galeriedateien geprüft'),
        'occupied' => $t('Destination in use', 'Ziel bereits belegt'),
        default => $t('Prepare a new gallery', 'Neue Galerie vorbereiten'),
    };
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
            <?php if ($state !== 'ready'): ?>
            <nav class="fourcms-setup-languages" aria-label="<?= $t('Language', 'Sprache') ?>">
                <?php foreach (['en' => 'English', 'de' => 'Deutsch'] as $code => $label): ?>
                <a lang="<?= $code ?>" href="?lang=<?= $code ?>&amp;source=<?= $source ?>"<?= $lang === $code ? ' aria-current="true"' : '' ?>><?= $label ?></a>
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
    <div class="fourcms-setup-intro">
        <h1><?= $title ?></h1>
        <?php if ($state === 'ready'): ?>
        <p><?= $t('The files are ready. Database and administrator setup still need to run.', 'Die Dateien sind vorbereitet. Datenbank und Administratorkonto müssen noch eingerichtet werden.') ?></p>
        <?php elseif ($state !== 'occupied'): ?>
        <p><?= $t('4cms combines the original 4images 1.11 files with the community upgrade in one gallery. You can start with the ZIP without installing 4images first.', '4cms verbindet die Originaldateien von 4images 1.11 und das Community-Upgrade in einer Galerie. Du kannst direkt mit dem ZIP beginnen.') ?></p>
        <?php endif; ?>
    </div>
    <?php if ($message !== ''): ?><p role="alert" class="alert alert-warning"><?= $message ?></p><?php endif; ?>
    <?php if ($state === 'ready'): ?>
    <section class="card fourcms-setup-panel fourcms-setup-layout"><div class="card-body text-break">
        <h2><?= $t('Continue on the server', 'Auf dem Server fortfahren') ?></h2>
        <ol class="mb-0">
            <li><?= $t('Check the private record', 'Prüfe das private Protokoll') ?> <code>.local/integrations/browser/integration.json</code>.</li>
            <li><?= $t('For a verified fresh gallery, switch the document root to', 'Stelle bei einer geprüften neuen Galerie das Webverzeichnis um auf') ?> <code><?= $destination ?></code>.</li>
            <li><?= $t('Keep the same private FOURCMS_SETUP_KEY_FILE for the new root, then open', 'Behalte dieselbe private FOURCMS_SETUP_KEY_FILE für das neue Ziel bei und öffne anschließend') ?> <code>install.php</code>.</li>
        </ol>
    </div></section>
    <?php elseif (!in_array($state, ['requirements', 'occupied'], true)): ?>
    <form method="post" enctype="multipart/form-data" action="?lang=<?= $lang ?>&amp;source=<?= $source ?>" class="row g-4">
        <input type="hidden" name="csrf" value="<?= fourcmsSetupViewEscape($_SESSION['archive_csrf']) ?>">
        <input type="hidden" name="source" value="<?= $source ?>">
        <div class="col-lg-7">
            <section class="card fourcms-setup-panel"><div class="card-body fourcms-setup-stack">
                <h2 class="mb-0"><?= $t('Original archive', 'Originalarchiv') ?></h2>
                <nav class="nav nav-tabs" aria-label="<?= $t('Archive source', 'Archivquelle') ?>">
                    <?php foreach ($sources as $id => $label): ?>
                    <a class="nav-link<?= $id === $source ? ' active' : '' ?>" href="?lang=<?= $lang ?>&amp;source=<?= $id ?>"<?= $id === $source ? ' aria-current="page"' : '' ?>><?= $label ?></a>
                    <?php endforeach; ?>
                </nav>
                <?php if ($source === 'upload'): ?>
                <div>
                    <label class="form-label" for="archive"><?= $t('Original ZIP from your computer', 'Original-ZIP von deinem Computer') ?></label>
                    <input class="form-control" type="file" name="archive" id="archive" accept=".zip,application/zip" required>
                </div>
                <?php elseif ($source === 'server'): ?>
                <p class="text-break"><?= $t('Place the original ZIP in the private package directory at', 'Lege das Original-ZIP im privaten Paketverzeichnis ab unter') ?> <code>.local/4images1.11.zip</code>.</p>
                <?php else: ?>
                <p><?= $t('Download the pinned 1.11 revision from the official 4images GitHub repository. This contacts GitHub when you submit.', 'Die festgelegte Version 1.11 wird aus dem offiziellen GitHub-Repository von 4images geladen. Beim Absenden verbindet sich der Server mit GitHub.') ?></p>
                <?php if (!extension_loaded('curl')): ?><p role="alert"><?= $t('Enable PHP cURL or choose a ZIP source.', 'Aktiviere PHP cURL oder wähle eine ZIP-Quelle.') ?></p><?php endif; ?>
                <?php endif; ?>
                <p class="mb-0"><?= $t('4cms checks the original and the finished files before making the directory available. The database stays untouched.', '4cms prüft das Original und die fertigen Dateien, bevor das Verzeichnis bereitsteht. Die Datenbank bleibt unverändert.') ?></p>
            </div></section>
        </div>
        <div class="col-lg-5">
            <section class="card fourcms-setup-panel"><div class="card-body fourcms-setup-stack">
                <h2 class="mb-0"><?= $t('Private destination', 'Privates Ziel') ?></h2>
                <code class="text-break"><?= $destination ?></code>
                <div>
                    <label class="form-label" for="key"><?= $t('Setup key', 'Einrichtungsschlüssel') ?></label>
                    <input class="form-control" id="key" name="key" type="password" autocomplete="off" maxlength="64" required>
                </div>
                <label class="form-check">
                    <input class="form-check-input" type="checkbox" name="confirm" value="1" required>
                    <span class="form-check-label"><?= $t('I have checked the new destination. I will back up existing files, media and the database before switching sites.', 'Ich habe das neue Ziel geprüft. Vor einem Wechsel sichere ich vorhandene Dateien, Medien und die Datenbank.') ?></span>
                </label>
                <button class="btn btn-primary text-wrap" type="submit"<?= $source === 'github' && !extension_loaded('curl') ? ' disabled' : '' ?>><?= $t('Verify and prepare files', 'Dateien prüfen und vorbereiten') ?></button>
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
