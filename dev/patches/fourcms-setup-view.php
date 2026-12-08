<?php

if (!defined('FOURCMS_SETUP_ENTRY')) {
    http_response_code(404);
    exit;
}

function fourcmsSetupViewCopy(string $lang): array
{
    if ($lang === 'deutsch') {
        return [
            'brand' => '4images-Einrichtung',
            'language' => 'Sprache',
            'appearance' => 'Darstellung', 'system' => 'System', 'light' => 'Hell', 'dark' => 'Dunkel',
            'skip' => 'Zum Inhalt', 'progress' => 'Fortschritt der Einrichtung',
            'steps' => ['unlock' => 'Freigabe', 'form' => 'Einstellungen', 'review' => 'Prüfung', 'complete' => 'Abschluss'],
            'manual_config' => 'Nach der Prüfung lädt dein Browser die config.php einmalig herunter. Lege sie im Galerieverzeichnis ab, bevor du die Galerie öffnest. Die Datei enthält vertrauliche Daten. Bewahre sie geschützt auf.',
            'manual_install' => 'Einrichten und config.php herunterladen',
            'title' => [
                'unlock' => 'Eine neue Galerie einrichten',
                'requirements' => 'Voraussetzungen prüfen',
                'form' => 'Galerie konfigurieren',
                'review' => 'Einrichtung prüfen',
                'complete' => 'Die Galerie ist eingerichtet',
                'blocked' => 'Einrichtung angehalten',
            ],
            'intro' => [
                'unlock' => 'Gib den Einrichtungsschlüssel aus der Serverkonfiguration ein, um die Installation zu öffnen.',
                'requirements' => 'Behebe die als erforderlich markierten Punkte und führe die Prüfung erneut aus.',
                'form' => 'Gib den Datenbankzugang und die Einstellungen für die Galerie und das erste Administratorkonto ein.',
                'review' => 'Prüfe die Einstellungen und lege das Administratorpasswort fest.',
                'complete' => 'Du kannst die Galerie öffnen oder dich mit dem neuen Administratorkonto anmelden.',
                'blocked' => 'Prüfe die Meldung unten, bevor du mit der Einrichtung fortfährst.',
            ],
            'checks' => [
                'php' => 'PHP ab 8.4', 'mysqli' => 'MySQLi-Erweiterung', 'argon' => 'Argon2id für Passwörter',
                'session' => 'PHP-Sitzung', 'schema' => 'Installationsschema', 'config' => 'Konfiguration speichern',
            ],
            'readiness' => 'Systemprüfung', 'ready' => 'Bereit', 'required' => 'Erforderlich', 'advisory' => 'Optional',
            'media_title' => 'Medien und Server',
            'uploads' => 'PHP-Dateiuploads',
            'enabled' => 'Aktiv',
            'disabled' => 'Deaktiviert',
            'formats' => 'GD zum Lesen und Schreiben',
            'pages_dom' => 'Sichere Pages-Inhalte (PHP ext-dom)',
            'pages_dom_ready' => 'Verfügbar',
            'pages_dom_missing' => 'Pages bleiben deaktiviert, bis ext-dom installiert ist.',
            'unsupported' => 'Nicht verfügbar',
            'directories' => 'Medienordner',
            'writable' => 'Beschreibbar',
            'readonly' => 'Kein Schreibzugriff',
            'missing' => 'Fehlt oder unzugänglich',
            'linked' => 'Verknüpfung prüfen',
            'limits' => 'PHP-Grenzen',
            'free' => 'Frei am Galerieverzeichnis',
            'unknown_value' => 'Unbekannt',
            'media_hint' => 'Diese Angaben blockieren die Einrichtung nicht. Für Uploads und Freigaben braucht PHP Schreibzugriff auf die jeweiligen Medienordner. Prüfe bei Bedarf deren Rechte.',
            'limits_hint' => 'Die Prüfung schreibt keine Testdateien. Quoten, separat eingebundene Ordner und Webserver können andere Grenzen haben. Die Galerie legt erlaubte Dateitypen separat fest.',
            'setup_key' => 'Einrichtungsschlüssel', 'unlock' => 'Einrichtung öffnen', 'refresh' => 'Erneut prüfen',
            'database' => 'Datenbank', 'gallery' => 'Galerie', 'administrator' => 'Administratorkonto',
            'database_hint' => 'Die Einrichtung wurde mit MariaDB 10.11 über MySQLi geprüft.',
            'labels' => [
                'db_host' => 'Datenbankserver', 'db_port' => 'Port', 'db_name' => 'Datenbankname',
                'db_user' => 'Datenbankbenutzer', 'db_password' => 'Datenbankpasswort', 'table_prefix' => 'Tabellenpräfix',
                'site_name' => 'Galeriename', 'site_url' => 'Galerieadresse', 'timezone' => 'Zeitzone',
                'admin_user' => 'Administratorname', 'admin_email' => 'Administrator-E-Mail',
                'admin_password' => 'Administratorpasswort', 'admin_password2' => 'Administratorpasswort wiederholen',
            ],
            'prefix_help' => 'Verwende ein freies Präfix aus Buchstaben, Ziffern und Unterstrichen.',
            'url_help' => 'Vollständige öffentliche Adresse der Galerie einschließlich des Installationsordners.',
            'license' => 'Ich habe die 4images-Lizenzbedingungen gelesen und akzeptiere sie.',
            'license_link' => '4images-Lizenzbedingungen lesen (neuer Tab)',
            'license_missing' => 'Die Lizenzdatei fehlt oder ist nicht lesbar.',
            'preview' => 'Einstellungen prüfen',
            'credentials' => 'Zugangsdaten bestätigen',
            'repeat_db' => 'Gib das Datenbankpasswort erneut ein.',
            'admin_password_hint' => 'Verwende mindestens 12 Zeichen.',
            'edit' => 'Einstellungen bearbeiten', 'install' => 'Galerie installieren',
            'open_gallery' => 'Galerie öffnen', 'open_admin' => 'Verwaltung öffnen',
            'issues_title' => 'Einrichtung prüfen',
            'issues' => [
                'key' => 'Der Einrichtungsschlüssel ist ungültig oder fehlt.',
                'method' => 'Öffne diesen Schritt über das Einrichtungsformular.',
                'session' => 'Die Sitzung ist abgelaufen oder konnte nicht gespeichert werden. Öffne die Einrichtung erneut.',
                'requirements' => 'Eine oder mehrere technische Voraussetzungen fehlen.',
                'fields' => 'Prüfe die eingegebenen Einstellungen.',
                'db_host' => 'Gib einen gültigen Datenbankserver ein.',
                'db_port' => 'Der Datenbankport muss zwischen 1 und 65535 liegen.',
                'db_name' => 'Gib einen gültigen Datenbanknamen ein.',
                'db_user' => 'Gib einen gültigen Datenbankbenutzer ein.',
                'db_password' => 'Prüfe das Datenbankpasswort.',
                'table_prefix' => 'Das Tabellenpräfix darf nur Buchstaben, Ziffern und Unterstriche enthalten.',
                'site_name' => 'Gib einen gültigen Galerienamen ein.',
                'site_url' => 'Gib die vollständige Galerieadresse mit HTTP oder HTTPS ein.',
                'timezone' => 'Gib eine gültige Zeitzone ein.',
                'admin_user' => 'Gib einen gültigen Administratornamen ein.',
                'admin_email' => 'Gib eine gültige Administrator-E-Mail-Adresse ein.',
                'admin_password' => 'Prüfe das Administratorpasswort und die Wiederholung.',
                'prefix' => 'Das Tabellenpräfix ist in dieser Datenbank bereits belegt.',
                'database' => 'Die Datenbank konnte nicht geprüft oder eingerichtet werden.',
                'review' => 'Die Prüfung ist abgelaufen. Prüfe die Einstellungen erneut.',
                'partial' => 'Die Installation wurde teilweise ausgeführt. Prüfe Datenbank und Konfiguration, bevor du einen weiteren Versuch startest.',
                'config' => 'Die Konfigurationsdatei konnte nicht sicher erstellt oder aktualisiert werden.',
                'license' => 'Lies und akzeptiere die 4images-Lizenzbedingungen.',
                'connection' => 'Die Verbindung zur Datenbank ist fehlgeschlagen. Prüfe die Zugangsdaten.',
                'busy' => 'Für diese Galerie läuft bereits eine Einrichtung.',
                'inactive' => 'Die Browser-Einrichtung ist für diese Galerie deaktiviert oder bereits abgeschlossen.',
                'insecure' => 'Öffne die Einrichtung über HTTPS oder lokal auf dem Server.',
                'verification' => 'Die fertige Installation konnte nicht vollständig geprüft werden.',
                'unknown' => 'Dieser Schritt konnte nicht abgeschlossen werden.',
            ],
        ];
    }

    return [
        'brand' => '4images setup',
        'language' => 'Language',
        'appearance' => 'Appearance', 'system' => 'System', 'light' => 'Light', 'dark' => 'Dark',
        'skip' => 'Skip to content', 'progress' => 'Setup progress',
        'steps' => ['unlock' => 'Access', 'form' => 'Settings', 'review' => 'Review', 'complete' => 'Finish'],
        'manual_config' => 'After verification, your browser will download config.php once. Place it in the gallery directory before opening the gallery. The file contains credentials. Keep it private.',
        'manual_install' => 'Install and download config.php',
        'title' => [
            'unlock' => 'Set up a new gallery',
            'requirements' => 'Check requirements',
            'form' => 'Configure your gallery',
            'review' => 'Review your setup',
            'complete' => 'Your gallery is ready',
            'blocked' => 'Setup stopped',
        ],
        'intro' => [
            'unlock' => 'Enter the setup key from your server configuration to open the installer.',
            'requirements' => 'Resolve the required checks and run them again.',
            'form' => 'Enter the database details and the settings for your gallery and its first administrator.',
            'review' => 'Check your settings and set the administrator password.',
            'complete' => 'Open the gallery or sign in with the new administrator account.',
            'blocked' => 'Review the message below before continuing setup.',
        ],
        'checks' => [
            'php' => 'PHP 8.4 or newer', 'mysqli' => 'MySQLi extension', 'argon' => 'Argon2id password support',
            'session' => 'PHP session', 'schema' => 'Install schema', 'config' => 'Write configuration',
        ],
        'readiness' => 'System checks', 'ready' => 'Ready', 'required' => 'Required', 'advisory' => 'Optional',
        'media_title' => 'Media and server',
        'uploads' => 'PHP file uploads',
        'enabled' => 'Enabled',
        'disabled' => 'Disabled',
            'formats' => 'GD read and write support',
            'pages_dom' => 'Safe Pages content (PHP ext-dom)',
            'pages_dom_ready' => 'Available',
            'pages_dom_missing' => 'Pages remain disabled until ext-dom is installed.',
        'unsupported' => 'Unavailable',
        'directories' => 'Media directories',
        'writable' => 'Writable',
        'readonly' => 'No write access',
        'missing' => 'Missing or inaccessible',
        'linked' => 'Check symbolic link',
        'limits' => 'PHP limits',
        'free' => 'Free at gallery root',
        'unknown_value' => 'Unknown',
        'media_hint' => 'These checks do not block setup. Uploads and reviews need PHP write access to the relevant media directories. Check their permissions if needed.',
        'limits_hint' => 'No test files are written. Quotas, separate mounts and web server limits may differ. The gallery controls allowed file types separately.',
        'setup_key' => 'Setup key', 'unlock' => 'Open setup', 'refresh' => 'Check again',
        'database' => 'Database', 'gallery' => 'Gallery', 'administrator' => 'Administrator',
        'database_hint' => 'Setup has been tested with MariaDB 10.11 through MySQLi.',
        'labels' => [
            'db_host' => 'Database host', 'db_port' => 'Port', 'db_name' => 'Database name',
            'db_user' => 'Database user', 'db_password' => 'Database password', 'table_prefix' => 'Table prefix',
            'site_name' => 'Gallery name', 'site_url' => 'Gallery URL', 'timezone' => 'Time zone',
            'admin_user' => 'Administrator name', 'admin_email' => 'Administrator email',
            'admin_password' => 'Administrator password', 'admin_password2' => 'Repeat administrator password',
        ],
        'prefix_help' => 'Choose an unused prefix containing letters, digits and underscores.',
        'url_help' => 'Full public address of your gallery, including its installation directory.',
        'license' => 'I have read and accept the 4images licence terms.',
        'license_link' => 'Read the 4images licence (new tab)',
        'license_missing' => 'The licence file is missing or unreadable.',
        'preview' => 'Review settings',
        'credentials' => 'Confirm credentials',
        'repeat_db' => 'Enter the database password again.',
        'admin_password_hint' => 'Use at least 12 characters.',
        'edit' => 'Edit settings', 'install' => 'Install gallery',
        'open_gallery' => 'Open gallery', 'open_admin' => 'Open administration',
        'issues_title' => 'Check your setup',
        'issues' => [
            'key' => 'The setup key is invalid or missing.',
            'method' => 'Open this step from the setup form.',
            'session' => 'The session expired or could not be saved. Open setup again.',
            'requirements' => 'One or more technical requirements are missing.',
            'fields' => 'Check the settings you entered.',
            'db_host' => 'Enter a valid database host.',
            'db_port' => 'The database port must be between 1 and 65535.',
            'db_name' => 'Enter a valid database name.',
            'db_user' => 'Enter a valid database user.',
            'db_password' => 'Check the database password.',
            'table_prefix' => 'The table prefix can contain letters, digits and underscores only.',
            'site_name' => 'Enter a valid gallery name.',
            'site_url' => 'Enter the full gallery address, including HTTP or HTTPS.',
            'timezone' => 'Enter a valid time zone.',
            'admin_user' => 'Enter a valid administrator name.',
            'admin_email' => 'Enter a valid administrator email address.',
            'admin_password' => 'Check the administrator password and its confirmation.',
            'prefix' => 'The table prefix is already in use in this database.',
            'database' => 'The database could not be checked or set up.',
            'review' => 'The review expired. Check your settings again.',
            'partial' => 'Setup completed only part of the installation. Check the database and configuration before attempting setup again.',
            'config' => 'The configuration file could not be created or updated safely.',
            'license' => 'Read and accept the 4images licence terms.',
            'connection' => 'The database connection failed. Check your credentials.',
            'busy' => 'Setup is already in progress for this gallery.',
            'inactive' => 'Browser setup is disabled or has already completed for this gallery.',
            'insecure' => 'Open setup over HTTPS or from the local server.',
            'verification' => 'The completed installation could not be fully verified.',
            'unknown' => 'This step could not be completed.',
        ],
    ];
}

function fourcmsSetupViewEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fourcmsSetupViewFormContext(string $lang, array $data, string $action): void
{
    $escape = 'fourcmsSetupViewEscape';
    ?>
    <input type="hidden" name="action" value="<?= $escape($action) ?>">
    <input type="hidden" name="install_lang" value="<?= $escape($lang) ?>">
    <input type="hidden" name="csrf" value="<?= $escape((string) ($data['csrf'] ?? '')) ?>">
    <?php
}

function fourcmsSetupViewField(
    string $field,
    string $label,
    array $values,
    array $issues,
    string $type = 'text',
    bool $required = true,
    string $hint = '',
    ?string $issueKey = null,
): void {
    $escape = 'fourcmsSetupViewEscape';
    $name = $escape($field);
    $id = 'setup-' . $name;
    $error = $issues[$issueKey ?? $field] ?? null;
    $attributes = $required ? ' required' : '';
    $attributes .= $error !== null ? ' aria-invalid="true"' : '';
    $described = array_filter([$hint !== '' ? $id . '-hint' : null, $error !== null ? $id . '-error' : null]);
    $attributes .= $described === [] ? '' : ' aria-describedby="' . implode(' ', $described) . '"';
    $attributes .= match ($field) {
        'db_port' => ' min="1" max="65535"',
        'timezone' => ' list="setup-timezones"',
        'admin_password', 'admin_password2' => ' autocomplete="new-password"',
        default => '',
    };
    ?>
    <div class="fourcms-setup-field">
        <label class="form-label" for="<?= $id ?>"><?= $escape($label) ?></label>
        <input class="form-control<?= $error !== null ? ' is-invalid' : '' ?>" id="<?= $id ?>" name="<?= $name ?>"
            type="<?= $escape($type) ?>"<?= $type === 'password' ? '' : ' value="' . $escape((string) ($values[$field] ?? '')) . '"' ?><?= $attributes ?>>
        <?php if ($hint !== ''): ?><p class="form-hint mb-0" id="<?= $id ?>-hint"><?= $escape($hint) ?></p><?php endif; ?>
        <?php if ($error !== null): ?><p class="invalid-feedback d-block mb-0" id="<?= $id ?>-error"><?= $escape($error) ?></p><?php endif; ?>
    </div>
    <?php
}

function fourcmsSetupViewMedia(array $media, array $copy): void
{
    $escape = 'fourcmsSetupViewEscape';
    ?>
    <details class="mt-3 text-break" id="setup-media"<?= !$media['uploads'] || in_array(false, $media['formats'], true) || array_diff($media['directories'], ['writable']) ? ' open' : '' ?>>
        <summary class="fw-bold py-2"><?= $escape($copy['media_title']) ?></summary>
        <p class="fourcms-setup-muted"><?= $escape($copy['media_hint']) ?></p>
        <dl class="fourcms-setup-checks">
            <div>
                <dt><?= $escape($copy['uploads']) ?></dt>
                <dd class="fourcms-setup-check-state fourcms-setup-check-<?= $media['uploads'] ? 'ready' : 'advisory' ?>">
                    <?= $escape($copy[$media['uploads'] ? 'enabled' : 'disabled']) ?>
                </dd>
            </div>
            <div>
                <dt><?= $escape($copy['pages_dom']) ?></dt>
                <dd class="fourcms-setup-check-state fourcms-setup-check-<?= $media['pages_dom'] ? 'ready' : 'advisory' ?>">
                    <?= $escape($media['pages_dom'] ? $copy['pages_dom_ready'] : $copy['pages_dom_missing']) ?>
                </dd>
            </div>
        </dl>
        <h3 class="h4 mt-3 mb-0"><?= $escape($copy['formats']) ?></h3>
        <dl class="fourcms-setup-checks">
            <?php foreach ($media['formats'] as $format => $supported): ?>
            <div>
                <dt><?= $escape($format) ?></dt>
                <dd class="fourcms-setup-check-state fourcms-setup-check-<?= $supported ? 'ready' : 'advisory' ?>">
                    <?= $escape($copy[$supported ? 'ready' : 'unsupported']) ?>
                </dd>
            </div>
            <?php endforeach; ?>
        </dl>
        <h3 class="h4 mt-3 mb-0"><?= $escape($copy['directories']) ?></h3>
        <dl class="fourcms-setup-checks">
            <?php foreach ($media['directories'] as $directory => $state): ?>
            <div>
                <dt><code>data/<?= $escape($directory) ?></code></dt>
                <dd class="fourcms-setup-check-state fourcms-setup-check-<?= $state === 'writable' ? 'ready' : 'advisory' ?>"><?= $escape($copy[$state]) ?></dd>
            </div>
            <?php endforeach; ?>
        </dl>
        <h3 class="h4 mt-3 mb-0"><?= $escape($copy['limits']) ?></h3>
        <dl class="fourcms-setup-checks">
            <?php foreach ($media['limits'] as $name => $value): ?>
            <div><dt><?= $escape($name) ?></dt><dd class="mb-0"><?= $escape($value === false || $value === '' ? $copy['unknown_value'] : $value) ?></dd></div>
            <?php endforeach; ?>
            <div><dt><?= $escape($copy['free']) ?></dt><dd class="mb-0"><?= $escape($media['freeMiB'] === null ? $copy['unknown_value'] : $media['freeMiB'] . ' MiB') ?></dd></div>
        </dl>
        <p class="fourcms-setup-muted mt-3 mb-0"><?= $escape($copy['limits_hint']) ?></p>
    </details>
    <?php
}

function fourcmsSetupViewChecks(array $checks, array $copy, ?array $media): void
{
    $escape = 'fourcmsSetupViewEscape';
    ?>
    <section class="card fourcms-setup-panel fourcms-setup-readiness" aria-labelledby="setup-checks">
        <div class="card-body">
            <h2 class="h3" id="setup-checks"><?= $escape($copy['readiness']) ?></h2>
            <dl class="fourcms-setup-checks">
                <?php foreach ($copy['checks'] as $code => $label): ?>
                    <?php if (!array_key_exists($code, $checks)) { continue; } ?>
                    <?php $state = $checks[$code] ? 'ready' : 'required'; ?>
                    <div>
                        <dt><?= $escape($label) ?></dt>
                        <dd class="fourcms-setup-check-state fourcms-setup-check-<?= $state ?>"><?= $escape($copy[$state]) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
            <?php if ($media !== null): ?>
                <?php fourcmsSetupViewMedia($media, $copy); ?>
            <?php endif; ?>
        </div>
    </section>
    <?php
}

function fourcmsSetupViewConfig(string $lang, array $data, array $copy, array $issues): void
{
    $escape = 'fourcmsSetupViewEscape';
    $values = $data['values'] ?? [];
    $label = $copy['labels'];
    $licence = 'docs/Licence.' . $lang . '.txt';
    $hasLicence = is_file(__DIR__ . '/' . $licence) && is_readable(__DIR__ . '/' . $licence);
    ?>
    <form method="post" action="install.php" class="fourcms-setup-stack" autocomplete="off">
        <?php fourcmsSetupViewFormContext($lang, $data, 'preview'); ?>
        <fieldset class="card fourcms-setup-panel">
            <legend class="h3"><?= $escape($copy['database']) ?></legend>
            <p class="fourcms-setup-muted mb-3"><?= $escape($copy['database_hint']) ?></p>
            <div class="fourcms-setup-fields">
                <?php
                fourcmsSetupViewField('db_host', $label['db_host'], $values, $issues);
                fourcmsSetupViewField('db_port', $label['db_port'], $values, $issues, 'number');
                fourcmsSetupViewField('db_name', $label['db_name'], $values, $issues);
                fourcmsSetupViewField('db_user', $label['db_user'], $values, $issues);
                fourcmsSetupViewField('db_password', $label['db_password'], [], $issues, 'password', false);
                fourcmsSetupViewField('table_prefix', $label['table_prefix'], $values, $issues, hint: $copy['prefix_help']);
                ?>
            </div>
        </fieldset>
        <fieldset class="card fourcms-setup-panel">
            <legend class="h3"><?= $escape($copy['gallery']) ?></legend>
            <div class="fourcms-setup-fields">
                <?php
                fourcmsSetupViewField('site_name', $label['site_name'], $values, $issues);
                fourcmsSetupViewField('site_url', $label['site_url'], $values, $issues, 'url', hint: $copy['url_help']);
                fourcmsSetupViewField('timezone', $label['timezone'], $values, $issues);
                ?>
                <datalist id="setup-timezones">
                    <?php foreach (DateTimeZone::listIdentifiers() as $timezone): ?><option value="<?= $escape($timezone) ?>"></option><?php endforeach; ?>
                </datalist>
            </div>
        </fieldset>
        <fieldset class="card fourcms-setup-panel">
            <legend class="h3"><?= $escape($copy['administrator']) ?></legend>
            <div class="fourcms-setup-fields">
                <?php
                fourcmsSetupViewField('admin_user', $label['admin_user'], $values, $issues);
                fourcmsSetupViewField('admin_email', $label['admin_email'], $values, $issues, 'email');
                ?>
            </div>
        </fieldset>
        <div class="card card-body fourcms-setup-panel">
            <?php if ($hasLicence): ?>
                <p class="mb-2"><a href="<?= $escape($licence) ?>" target="_blank" rel="noopener"><?= $escape($copy['license_link']) ?></a></p>
            <?php else: ?>
                <p class="alert alert-danger mb-2" role="alert"><?= $escape($copy['license_missing']) ?></p>
            <?php endif; ?>
            <div class="form-check mb-0">
                <input class="form-check-input<?= isset($issues['license']) ? ' is-invalid' : '' ?>" type="checkbox" name="license" value="1" id="setup-license" required
                    <?= $hasLicence ? '' : 'disabled' ?><?= isset($issues['license']) ? ' aria-invalid="true" aria-describedby="setup-license-error"' : '' ?>>
                <label class="form-check-label" for="setup-license"><?= $escape($copy['license']) ?></label>
            </div>
            <?php if (isset($issues['license'])): ?><p class="invalid-feedback d-block mb-0" id="setup-license-error"><?= $escape($issues['license']) ?></p><?php endif; ?>
        </div>
        <div class="fourcms-setup-actions">
            <button type="submit" class="btn btn-primary"<?= $hasLicence ? '' : ' disabled' ?>><?= $escape($copy['preview']) ?></button>
        </div>
    </form>
    <?php
}

function fourcmsSetupViewReview(string $lang, array $data, array $copy, array $issues): void
{
    $escape = 'fourcmsSetupViewEscape';
    $values = $data['values'] ?? [];
    $manual = ($values['automatic_config'] ?? $data['automatic_config'] ?? true) === false;
    $sections = [
        'database' => ['db_host', 'db_port', 'db_name', 'db_user', 'table_prefix'],
        'gallery' => ['site_name', 'site_url', 'timezone'],
        'administrator' => ['admin_user', 'admin_email'],
    ];
    ?>
    <div class="fourcms-setup-stack">
        <div class="card card-body fourcms-setup-panel fourcms-setup-review">
            <?php foreach ($sections as $section => $fields): ?>
                <section>
                    <h2 class="h4"><?= $escape($copy[$section]) ?></h2>
                    <dl>
                        <?php foreach ($fields as $field): ?>
                            <div>
                                <dt><?= $escape($copy['labels'][$field]) ?></dt>
                                <dd><?= $escape((string) ($values[$field] ?? '')) ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </section>
            <?php endforeach; ?>
        </div>
        <form method="post" action="install.php" id="setup-install-form" autocomplete="off">
            <?php fourcmsSetupViewFormContext($lang, $data, 'install'); ?>
            <input type="hidden" name="setup_review" value="<?= $escape((string) ($data['review'] ?? '')) ?>">
            <fieldset class="card fourcms-setup-panel">
                <legend class="h3"><?= $escape($copy['credentials']) ?></legend>
                <div class="fourcms-setup-fields">
                    <?php
                    fourcmsSetupViewField('db_password', $copy['labels']['db_password'], [], $issues, 'password', false, $copy['repeat_db']);
                    fourcmsSetupViewField('admin_password', $copy['labels']['admin_password'], [], $issues, 'password', hint: $copy['admin_password_hint']);
                    fourcmsSetupViewField('admin_password2', $copy['labels']['admin_password2'], [], $issues, 'password', issueKey: 'admin_password');
                    ?>
                </div>
            </fieldset>
        </form>
        <?php if ($manual): ?>
            <p class="alert alert-info mb-0"><?= $escape($copy['manual_config']) ?></p>
        <?php endif; ?>
        <div class="fourcms-setup-actions">
            <form method="post" action="install.php">
                <?php fourcmsSetupViewFormContext($lang, $data, 'edit'); ?>
                <button class="btn" type="submit"><?= $escape($copy['edit']) ?></button>
            </form>
            <button class="btn btn-primary" type="submit" form="setup-install-form"><?= $escape($copy[$manual ? 'manual_install' : 'install']) ?></button>
        </div>
    </div>
    <?php
}

function fourcmsSetupView(string $lang, string $step, array $data = [], array $issues = []): never
{
    $lang = $lang === 'deutsch' ? 'deutsch' : 'english';
    $copy = fourcmsSetupViewCopy($lang);
    $escape = 'fourcmsSetupViewEscape';
    $step = isset($copy['title'][$step]) ? $step : 'blocked';
    $checks = $data['checks'] ?? [];
    $messages = [];
    foreach ($issues as $code) {
        $messages[$code] = $copy['issues'][$code] ?? $copy['issues']['unknown'];
    }
    if ($step === 'blocked' && $messages === []) {
        $messages[] = $copy['issues']['unknown'];
    }
    $showReadiness = $checks !== [] && !in_array($step, ['requirements', 'complete'], true);
    $langHref = 'install.php?install_lang=' . $lang;
    ?>
    <!doctype html>
    <html lang="<?= $lang === 'deutsch' ? 'de' : 'en' ?>">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= $escape($copy['title'][$step] . ' · ' . $copy['brand']) ?></title>
        <script src="admin/fourcms-admin.js"></script>
        <link rel="stylesheet" href="admin/fourcms-tabler.min.css">
        <link rel="stylesheet" href="admin/fourcms-setup.css">
    </head>
    <body class="fourcms-setup">
        <a class="fourcms-setup-skip" href="#setup-content"><?= $escape($copy['skip']) ?></a>
        <header class="fourcms-setup-header">
            <div class="fourcms-setup-header-inner">
                <div class="fourcms-setup-brand"><strong>4cms</strong><span><?= $escape($copy['brand']) ?></span></div>
                <div class="fourcms-setup-controls">
                    <nav class="fourcms-setup-languages" aria-label="<?= $escape($copy['language']) ?>">
                        <a href="install.php?install_lang=english" lang="en" hreflang="en"<?= $lang === 'english' ? ' aria-current="true"' : '' ?>>English</a>
                        <a href="install.php?install_lang=deutsch" lang="de" hreflang="de"<?= $lang === 'deutsch' ? ' aria-current="true"' : '' ?>>Deutsch</a>
                    </nav>
                    <label class="fourcms-setup-theme" data-acp-theme-control hidden>
                        <span class="visually-hidden"><?= $escape($copy['appearance']) ?></span>
                        <select class="form-select" data-acp-theme>
                            <?php foreach (['system', 'light', 'dark'] as $theme): ?><option value="<?= $theme ?>"><?= $escape($copy[$theme]) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </div>
        </header>
        <main class="fourcms-setup-main" id="setup-content" tabindex="-1">
            <?php if (isset($copy['steps'][$step])): ?>
                <ol class="fourcms-setup-progress" aria-label="<?= $escape($copy['progress']) ?>" role="list">
                    <?php foreach ($copy['steps'] as $key => $title): ?>
                        <li<?= $key === $step ? ' aria-current="step"' : '' ?>><?= $escape($title) ?></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
            <div class="fourcms-setup-intro">
                <h1><?= $escape($copy['title'][$step]) ?></h1>
                <p><?= $escape($copy['intro'][$step]) ?></p>
            </div>
            <div class="fourcms-setup-layout<?= $showReadiness ? ' fourcms-setup-with-readiness' : '' ?>">
                <div class="fourcms-setup-stack fourcms-setup-primary">
                    <?php if ($messages !== []): ?>
                        <div class="alert alert-danger mb-0" role="alert">
                            <h2 class="h4"><?= $escape($copy['issues_title']) ?></h2>
                            <ul class="mb-0"><?php foreach (array_unique($messages) as $message): ?><li><?= $escape($message) ?></li><?php endforeach; ?></ul>
                        </div>
                    <?php endif; ?>
                    <?php if ($step === 'unlock'): ?>
                        <form class="card card-body fourcms-setup-panel fourcms-setup-stack" action="install.php" method="post" autocomplete="off">
                            <?php fourcmsSetupViewFormContext($lang, $data, 'unlock'); ?>
                            <?php fourcmsSetupViewField('setup_key', $copy['setup_key'], [], $messages, 'password', issueKey: 'key'); ?>
                            <div class="fourcms-setup-actions"><button class="btn btn-primary" type="submit"><?= $escape($copy['unlock']) ?></button></div>
                        </form>
                    <?php elseif ($step === 'requirements'): ?>
                        <?php if ($checks !== []) { fourcmsSetupViewChecks($checks, $copy, $data['media_report'] ?? null); } ?>
                        <div class="fourcms-setup-actions"><a class="btn btn-primary" href="<?= $escape($langHref) ?>"><?= $escape($copy['refresh']) ?></a></div>
                    <?php elseif ($step === 'form'): ?>
                        <?php fourcmsSetupViewConfig($lang, $data, $copy, $messages); ?>
                    <?php elseif ($step === 'review'): ?>
                        <?php fourcmsSetupViewReview($lang, $data, $copy, $messages); ?>
                    <?php elseif ($step === 'complete'): ?>
                        <?php if (!empty($data['values']['site_name'])): ?><p class="fourcms-setup-site-name mb-0"><?= $escape($data['values']['site_name']) ?></p><?php endif; ?>
                        <div class="fourcms-setup-actions">
                            <a class="btn btn-primary" href="admin/"><?= $escape($copy['open_admin']) ?></a>
                            <a class="btn" href="index.php"><?= $escape($copy['open_gallery']) ?></a>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if ($showReadiness) { fourcmsSetupViewChecks($checks, $copy, $step === 'unlock' ? null : ($data['media_report'] ?? null)); } ?>
            </div>
        </main>
    </body>
    </html>
    <?php
    exit;
}
