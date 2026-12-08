<?php

if (!defined('IN_CP') || !isset($site_sess, $user_info) || $user_info['user_level'] != ADMIN) {
    http_response_code(404);
    exit;
}

function fourcmsSystemCheckCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'title' => 'Systemprüfung',
            'description' => 'Lesende Prüfung von Laufzeit, Datenbank, Verzeichnissen, Cache, HTTPS und Dateistand. Es werden keine Einstellungen oder Dateien verändert.',
            'summary' => 'Gesamtstatus', 'checked' => 'Zuletzt geprüft', 'counts' => '%d bereit · %d Hinweise · %d Warnungen · %d kritisch',
            'ready' => 'Bereit', 'warn' => 'Aufmerksamkeit', 'fail' => 'Kritisch', 'info' => 'Hinweis',
            'php' => 'PHP-Laufzeit', 'php_hint' => 'Version, Speicher, Uploadgrenzen und Ausführungszeit.',
            'extensions' => 'PHP-Erweiterungen', 'extensions_hint' => 'Benötigte und empfohlene Erweiterungen für Galerie, Pages und Medien.',
            'database' => 'Datenbank', 'database_hint' => 'Verbindung, Server, Zeichensatz, Engine und erwartete Tabellen.',
            'directories' => 'Verzeichnisse', 'directories_hint' => 'Schreibzugriff für Medien, Vorschauen und temporäre Dateien.',
            'cache' => 'Cache', 'cache_hint' => 'Anwendungs-Cache und OPcache. Es wird nichts geleert.',
            'web' => 'Web und HTTPS', 'web_hint' => 'Anfrageschema, Basisadresse und Sitzungscookies.',
            'files' => 'Dateistand', 'files_hint' => 'Wichtige Dateien, Konfigurationsrechte und installierte Revision.',
            'php_report' => 'PHP-Bericht öffnen', 'php_report_hint' => 'Der vollständige Bericht bleibt eine separate, geschützte Aktion.',
            'yes' => 'Ja', 'no' => 'Nein', 'available' => 'Verfügbar', 'unlimited' => 'Unbegrenzt', 'unknown' => 'Unbekannt', 'missing' => 'Fehlt',
            'writable' => 'Beschreibbar', 'readonly' => 'Nicht beschreibbar', 'exists' => 'Vorhanden',
            'not_tested' => 'Nicht geprüft', 'local' => 'Lokale Entwicklung', 'production' => 'Produktion',
            'no_group' => 'Keine Einträge.', 'open_php' => 'PHP-Bericht', 'method' => 'Diese Seite ist nur lesend.',
            'memory_ok' => 'Mindestens 128 MB empfohlen.', 'memory_low' => 'Unter 128 MB können Uploads und Bildverarbeitung scheitern.',
            'memory_critical' => 'Unter 64 MB ist der Betrieb nicht verlässlich möglich.',
            'php_supported' => 'Unterstützte Laufzeit.', 'php_untested' => 'Diese PHP-Version ist noch nicht geprüft.',
            'php_old' => '4cms benötigt mindestens PHP 8.4.',
            'ext_required' => 'Erforderlich', 'ext_recommended' => 'Empfohlen', 'ext_optional' => 'Optional',
            'db_connected' => 'Verbindung steht.', 'db_failed' => 'Die Datenbankverbindung ist fehlgeschlagen.',
            'db_charset' => 'Datenbank-Zeichensatz', 'db_collation' => 'Datenbank-Collation', 'db_server' => 'Server',
            'db_engine' => 'Tabellen-Engine', 'db_tables' => 'Erwartete Tabellen', 'db_missing' => 'Fehlende Tabellen',
            'db_size' => 'Datenbankgröße', 'db_prefix' => 'Tabellenpräfix',
            'dir_missing' => 'Verzeichnis fehlt.', 'dir_writable' => 'Schreibzugriff vorhanden.', 'dir_readonly' => 'Kein Schreibzugriff.',
            'cache_files' => 'Cache-Dateien', 'opcache' => 'OPcache', 'opcache_on' => 'Aktiv', 'opcache_off' => 'Inaktiv',
            'https_on' => 'HTTPS aktiv', 'https_off' => 'Kein HTTPS erkannt', 'https_local' => 'Lokale Entwicklung ohne HTTPS.',
            'https_warn' => 'Für Anmeldung und Verwaltung sollte HTTPS aktiv sein.',
            'base_url' => 'Basisadresse', 'cookie_secure' => 'Sicheres Sitzungscookie', 'cookie_http' => 'HTTP-only-Sitzungscookie',
            'cookie_same' => 'SameSite', 'display_errors' => 'Fehleranzeige', 'expose_php' => 'PHP-Signatur',
            'on' => 'An', 'off' => 'Aus', 'config' => 'Konfigurationsdatei', 'config_writable' => 'Konfiguration ist beschreibbar.',
            'config_readonly' => 'Konfiguration ist nicht beschreibbar.', 'revision' => '4images-Version',
            'core_files' => 'Kerndateien', 'core_missing' => 'Fehlende Kerndateien', 'schema' => 'Installationsschema',
            'schema_ok' => 'Schema vorhanden.', 'schema_missing' => 'Schema fehlt.', 'templates_writable' => 'Template-Verzeichnis ist beschreibbar.',
            'includes_writable' => 'Include-Verzeichnis ist beschreibbar.', 'admin_writable' => 'Admin-Verzeichnis ist beschreibbar.',
            'security_note' => 'Schreibzugriff auf Programmdateien ist unnötig und erhöht das Risiko.',
            'ok' => 'Bereit', 'attention' => 'Aufmerksamkeit', 'critical' => 'Kritisch',
        ],
        'es' => [
            'title' => 'Comprobación del sistema',
            'description' => 'Comprobación de solo lectura de ejecución, base de datos, directorios, caché, HTTPS y estado de archivos. No se modifican ajustes ni archivos.',
            'summary' => 'Estado general', 'checked' => 'Última comprobación', 'counts' => '%d correctos · %d avisos · %d advertencias · %d críticos',
            'ready' => 'Correcto', 'warn' => 'Atención', 'fail' => 'Crítico', 'info' => 'Aviso',
            'php' => 'Ejecución de PHP', 'php_hint' => 'Versión, memoria, límites de subida y tiempo de ejecución.',
            'extensions' => 'Extensiones PHP', 'extensions_hint' => 'Extensiones necesarias y recomendadas para galería, Pages y medios.',
            'database' => 'Base de datos', 'database_hint' => 'Conexión, servidor, juego de caracteres, motor y tablas esperadas.',
            'directories' => 'Directorios', 'directories_hint' => 'Acceso de escritura para medios, vistas previas y archivos temporales.',
            'cache' => 'Caché', 'cache_hint' => 'Caché de la aplicación y OPcache. No se vacía nada.',
            'web' => 'Web y HTTPS', 'web_hint' => 'Esquema de la petición, dirección base y cookies de sesión.',
            'files' => 'Estado de archivos', 'files_hint' => 'Archivos importantes, permisos de configuración y revisión instalada.',
            'php_report' => 'Abrir informe PHP', 'php_report_hint' => 'El informe completo sigue siendo una acción separada y protegida.',
            'yes' => 'Sí', 'no' => 'No', 'available' => 'Disponible', 'unlimited' => 'Ilimitado', 'unknown' => 'Desconocido', 'missing' => 'Falta',
            'writable' => 'Escribible', 'readonly' => 'No escribible', 'exists' => 'Presente',
            'not_tested' => 'No comprobado', 'local' => 'Desarrollo local', 'production' => 'Producción',
            'no_group' => 'Sin entradas.', 'open_php' => 'Informe PHP', 'method' => 'Esta página es de solo lectura.',
            'memory_ok' => 'Se recomiendan al menos 128 MB.', 'memory_low' => 'Por debajo de 128 MB pueden fallar subidas y procesamiento de imágenes.',
            'memory_critical' => 'Por debajo de 64 MB el funcionamiento no es fiable.',
            'php_supported' => 'Entorno compatible.', 'php_untested' => 'Esta versión de PHP aún no se ha comprobado.',
            'php_old' => '4cms requiere PHP 8.4 o superior.',
            'ext_required' => 'Necesaria', 'ext_recommended' => 'Recomendada', 'ext_optional' => 'Opcional',
            'db_connected' => 'Conexión establecida.', 'db_failed' => 'La conexión a la base de datos ha fallado.',
            'db_charset' => 'Juego de caracteres', 'db_collation' => 'Colación', 'db_server' => 'Servidor',
            'db_engine' => 'Motor de tablas', 'db_tables' => 'Tablas esperadas', 'db_missing' => 'Tablas ausentes',
            'db_size' => 'Tamaño de la base de datos', 'db_prefix' => 'Prefijo de tablas',
            'dir_missing' => 'Falta el directorio.', 'dir_writable' => 'Escritura disponible.', 'dir_readonly' => 'Sin escritura.',
            'cache_files' => 'Archivos de caché', 'opcache' => 'OPcache', 'opcache_on' => 'Activo', 'opcache_off' => 'Inactivo',
            'https_on' => 'HTTPS activo', 'https_off' => 'No se detecta HTTPS', 'https_local' => 'Desarrollo local sin HTTPS.',
            'https_warn' => 'El inicio de sesión y la administración deberían usar HTTPS.',
            'base_url' => 'Dirección base', 'cookie_secure' => 'Cookie de sesión segura', 'cookie_http' => 'Cookie HTTP-only',
            'cookie_same' => 'SameSite', 'display_errors' => 'Mostrar errores', 'expose_php' => 'Firma de PHP',
            'on' => 'Activado', 'off' => 'Desactivado', 'config' => 'Archivo de configuración', 'config_writable' => 'La configuración es escribible.',
            'config_readonly' => 'La configuración no es escribible.', 'revision' => 'Versión de 4images',
            'core_files' => 'Archivos principales', 'core_missing' => 'Archivos principales ausentes', 'schema' => 'Esquema de instalación',
            'schema_ok' => 'Esquema presente.', 'schema_missing' => 'Falta el esquema.', 'templates_writable' => 'El directorio de plantillas es escribible.',
            'includes_writable' => 'El directorio de includes es escribible.', 'admin_writable' => 'El directorio admin es escribible.',
            'security_note' => 'La escritura en archivos de programa es innecesaria y aumenta el riesgo.',
            'ok' => 'Correcto', 'attention' => 'Atención', 'critical' => 'Crítico',
        ],
        default => [
            'title' => 'System check',
            'description' => 'Read-only check of runtime, database, directories, cache, HTTPS and file state. No settings or files are changed.',
            'summary' => 'Overall status', 'checked' => 'Last checked', 'counts' => '%d ready · %d notices · %d warnings · %d critical',
            'ready' => 'Ready', 'warn' => 'Attention', 'fail' => 'Critical', 'info' => 'Notice',
            'php' => 'PHP runtime', 'php_hint' => 'Version, memory, upload limits and execution time.',
            'extensions' => 'PHP extensions', 'extensions_hint' => 'Required and recommended extensions for gallery, Pages and media.',
            'database' => 'Database', 'database_hint' => 'Connection, server, character set, engine and expected tables.',
            'directories' => 'Directories', 'directories_hint' => 'Write access for media, previews and temporary files.',
            'cache' => 'Cache', 'cache_hint' => 'Application cache and OPcache. Nothing is cleared.',
            'web' => 'Web and HTTPS', 'web_hint' => 'Request scheme, base address and session cookies.',
            'files' => 'File state', 'files_hint' => 'Important files, configuration permissions and installed revision.',
            'php_report' => 'Open PHP report', 'php_report_hint' => 'The full report remains a separate, protected action.',
            'yes' => 'Yes', 'no' => 'No', 'available' => 'Available', 'unlimited' => 'Unlimited', 'unknown' => 'Unknown', 'missing' => 'Missing',
            'writable' => 'Writable', 'readonly' => 'Not writable', 'exists' => 'Present',
            'not_tested' => 'Not tested', 'local' => 'Local development', 'production' => 'Production',
            'no_group' => 'No entries.', 'open_php' => 'PHP report', 'method' => 'This page is read-only.',
            'memory_ok' => 'At least 128 MB recommended.', 'memory_low' => 'Below 128 MB uploads and image processing can fail.',
            'memory_critical' => 'Below 64 MB reliable operation is not possible.',
            'php_supported' => 'Supported runtime.', 'php_untested' => 'This PHP version is not tested yet.',
            'php_old' => '4cms requires PHP 8.4 or newer.',
            'ext_required' => 'Required', 'ext_recommended' => 'Recommended', 'ext_optional' => 'Optional',
            'db_connected' => 'Connection is up.', 'db_failed' => 'The database connection failed.',
            'db_charset' => 'Database character set', 'db_collation' => 'Database collation', 'db_server' => 'Server',
            'db_engine' => 'Table engine', 'db_tables' => 'Expected tables', 'db_missing' => 'Missing tables',
            'db_size' => 'Database size', 'db_prefix' => 'Table prefix',
            'dir_missing' => 'Directory is missing.', 'dir_writable' => 'Write access is available.', 'dir_readonly' => 'No write access.',
            'cache_files' => 'Cache files', 'opcache' => 'OPcache', 'opcache_on' => 'Active', 'opcache_off' => 'Inactive',
            'https_on' => 'HTTPS active', 'https_off' => 'No HTTPS detected', 'https_local' => 'Local development without HTTPS.',
            'https_warn' => 'Sign-in and administration should use HTTPS.',
            'base_url' => 'Base address', 'cookie_secure' => 'Secure session cookie', 'cookie_http' => 'HTTP-only session cookie',
            'cookie_same' => 'SameSite', 'display_errors' => 'Display errors', 'expose_php' => 'PHP signature',
            'on' => 'On', 'off' => 'Off', 'config' => 'Configuration file', 'config_writable' => 'Configuration is writable.',
            'config_readonly' => 'Configuration is not writable.', 'revision' => '4images version',
            'core_files' => 'Core files', 'core_missing' => 'Missing core files', 'schema' => 'Installation schema',
            'schema_ok' => 'Schema is present.', 'schema_missing' => 'Schema is missing.', 'templates_writable' => 'Template directory is writable.',
            'includes_writable' => 'Include directory is writable.', 'admin_writable' => 'Admin directory is writable.',
            'security_note' => 'Write access to program files is unnecessary and increases risk.',
            'ok' => 'Ready', 'attention' => 'Attention', 'critical' => 'Critical',
        ],
    };
}

function fourcmsSystemCheckBytes(string $value): ?int
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    if ($value === '-1') {
        return -1;
    }
    if (preg_match('/\A(-?[0-9]+)\s*([KMGTP]?)\z/i', $value, $match) !== 1) {
        return null;
    }
    $factors = ['' => 1, 'K' => 1024, 'M' => 1048576, 'G' => 1073741824, 'T' => 1099511627776, 'P' => 1125899906842624];
    return (int) $match[1] * ($factors[strtoupper($match[2])] ?? 1);
}

function fourcmsSystemCheckFormat(int $bytes): string
{
    if ($bytes < 0) {
        return '∞';
    }
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $value = (float) $bytes;
    $index = 0;
    while ($value >= 1024 && $index < count($units) - 1) {
        $value /= 1024;
        $index++;
    }
    return ($index === 0 ? (string) (int) $value : number_format($value, $value >= 10 ? 0 : 1, '.', ' ')) . ' ' . $units[$index];
}

function fourcmsSystemCheckRow(string $label, string $value, string $state, string $help = ''): array
{
    return ['label' => $label, 'value' => $value, 'state' => $state, 'help' => $help];
}

function fourcmsSystemCheckWorst(array $rows): string
{
    // Informational rows describe the environment; they do not lower a ready group.
    $worst = 'ok';
    foreach ($rows as $row) {
        if ($row['state'] === 'fail') {
            return 'fail';
        }
        if ($row['state'] === 'warn') {
            $worst = 'warn';
        }
    }
    return $worst;
}

function fourcmsSystemCheckPhpGroup(array $copy): array
{
    $rows = [];
    $version = PHP_VERSION;
    $supported = version_compare($version, '8.4', '>=');
    $tested = version_compare($version, '8.4', '>=') && version_compare($version, '8.7', '<');
    $rows[] = fourcmsSystemCheckRow(
        'PHP',
        $version,
        $supported ? ($tested ? 'ok' : 'warn') : 'fail',
        $supported ? ($tested ? $copy['php_supported'] : $copy['php_untested']) : $copy['php_old']
    );
    $rows[] = fourcmsSystemCheckRow('SAPI', PHP_SAPI, 'info');
    $rows[] = fourcmsSystemCheckRow(
        $copy['db_server'],
        php_uname('s') . ' · ' . php_uname('m'),
        PHP_INT_SIZE >= 8 ? 'ok' : 'warn'
    );
    $memory = fourcmsSystemCheckBytes((string) ini_get('memory_limit'));
    if ($memory === null) {
        $rows[] = fourcmsSystemCheckRow('memory_limit', (string) ini_get('memory_limit'), 'warn', $copy['unknown']);
    } elseif ($memory === -1) {
        $rows[] = fourcmsSystemCheckRow('memory_limit', $copy['unlimited'], 'ok', $copy['memory_ok']);
    } else {
        $state = $memory >= 134217728 ? 'ok' : ($memory >= 67108864 ? 'warn' : 'fail');
        $rows[] = fourcmsSystemCheckRow(
            'memory_limit',
            fourcmsSystemCheckFormat($memory),
            $state,
            $state === 'ok' ? $copy['memory_ok'] : ($state === 'warn' ? $copy['memory_low'] : $copy['memory_critical'])
        );
    }
    $uploads = filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOLEAN);
    $rows[] = fourcmsSystemCheckRow('file_uploads', $uploads ? $copy['on'] : $copy['off'], $uploads ? 'ok' : 'fail');
    $perFile = fourcmsSystemCheckBytes((string) ini_get('upload_max_filesize'));
    $perRequest = fourcmsSystemCheckBytes((string) ini_get('post_max_size'));
    $rows[] = fourcmsSystemCheckRow(
        'upload_max_filesize',
        $perFile === null ? (string) ini_get('upload_max_filesize') : fourcmsSystemCheckFormat($perFile),
        $perFile !== null && $perFile >= 2097152 ? 'ok' : 'warn'
    );
    $rows[] = fourcmsSystemCheckRow(
        'post_max_size',
        $perRequest === null ? (string) ini_get('post_max_size') : fourcmsSystemCheckFormat($perRequest),
        $perRequest === null || ($perFile !== null && $perRequest < $perFile) ? 'warn' : 'ok'
    );
    $maxFiles = (int) ini_get('max_file_uploads');
    $rows[] = fourcmsSystemCheckRow('max_file_uploads', (string) $maxFiles, $maxFiles >= 10 ? 'ok' : 'warn');
    $execution = (int) ini_get('max_execution_time');
    $rows[] = fourcmsSystemCheckRow(
        'max_execution_time',
        $execution === 0 ? $copy['unlimited'] : $execution . ' s',
        $execution === 0 || $execution >= 30 ? 'ok' : 'warn'
    );
    return ['id' => 'php', 'title' => $copy['php'], 'hint' => $copy['php_hint'], 'rows' => $rows];
}

function fourcmsSystemCheckExtensionGroup(array $copy): array
{
    $required = [
        'mysqli' => [$copy['ext_required'], 'fail'],
        'gd' => [$copy['ext_required'], 'fail'],
        'dom' => [$copy['ext_recommended'], 'warn'],
        'exif' => [$copy['ext_recommended'], 'warn'],
        'fileinfo' => [$copy['ext_recommended'], 'warn'],
        'zip' => [$copy['ext_recommended'], 'warn'],
        'mbstring' => [$copy['ext_optional'], 'info'],
        'intl' => [$copy['ext_optional'], 'info'],
        'curl' => [$copy['ext_optional'], 'info'],
        'openssl' => [$copy['ext_recommended'], 'warn'],
    ];
    $rows = [];
    foreach ($required as $extension => [$kind, $missingState]) {
        $loaded = extension_loaded($extension);
        $rows[] = fourcmsSystemCheckRow(
            $extension,
            $loaded ? $copy['available'] ?? $copy['exists'] : $copy['missing'],
            $loaded ? 'ok' : $missingState,
            $kind
        );
    }
    if (extension_loaded('gd')) {
        $info = function_exists('gd_info') ? gd_info() : [];
        foreach (['JPEG' => 'JPEG Support', 'PNG' => 'PNG Support', 'GIF' => 'GIF Read Support', 'WebP' => 'WebP Support'] as $label => $key) {
            $available = !empty($info[$key]);
            $rows[] = fourcmsSystemCheckRow('GD ' . $label, $available ? $copy['yes'] : $copy['no'], $available ? 'ok' : 'warn');
        }
    }
    $rows[] = fourcmsSystemCheckRow('Argon2id', defined('PASSWORD_ARGON2ID') ? $copy['yes'] : $copy['no'],
        defined('PASSWORD_ARGON2ID') ? 'ok' : 'warn');
    $rows[] = fourcmsSystemCheckRow('ZipArchive', class_exists('ZipArchive', false) ? $copy['yes'] : $copy['no'],
        class_exists('ZipArchive', false) ? 'ok' : 'warn');
    return ['id' => 'extensions', 'title' => $copy['extensions'], 'hint' => $copy['extensions_hint'], 'rows' => $rows];
}

function fourcmsSystemCheckDatabaseGroup(array $copy): array
{
    global $site_db, $table_prefix;
    $rows = [];
    try {
        $db = $site_db->connection;
        $server = $db->server_info;
        $isMaria = stripos($server, 'mariadb') !== false;
        $rows[] = fourcmsSystemCheckRow($copy['db_server'], $server, 'ok', $isMaria ? 'MariaDB' : 'MySQL');
        $charset = $db->query('SELECT @@character_set_database, @@collation_database')->fetch_row();
        $character = (string) ($charset[0] ?? '');
        $collation = (string) ($charset[1] ?? '');
        $rows[] = fourcmsSystemCheckRow($copy['db_charset'], $character, $character === 'utf8mb4' ? 'ok' : 'warn');
        $rows[] = fourcmsSystemCheckRow($copy['db_collation'], $collation,
            str_starts_with($collation, 'utf8mb4_') ? 'ok' : 'warn');
        $engine = $db->query("SELECT SUPPORT FROM information_schema.ENGINES WHERE ENGINE = 'InnoDB'")->fetch_row();
        $rows[] = fourcmsSystemCheckRow('InnoDB', (string) ($engine[0] ?? $copy['unknown']),
            in_array(strtoupper((string) ($engine[0] ?? '')), ['YES', 'DEFAULT'], true) ? 'ok' : 'fail');
        $prefix = (string) ($table_prefix ?? '');
        $rows[] = fourcmsSystemCheckRow($copy['db_prefix'], $prefix === '' ? '—' : $prefix, 'info');
        $base = ['categories', 'comments', 'groupaccess', 'groupmatch', 'groups', 'images', 'images_temp',
            'lightboxes', 'pages', 'postcards', 'sessions', 'sessionvars', 'settings', 'users', 'wordlist', 'wordmatch'];
        $suite = ['fourcms_tags', 'fourcms_image_tags', 'fourcms_pending_image_tags', 'fourcms_tag_words',
            'fourcms_home_boxes', 'fourcms_jobs'];
        $result = $db->query('SHOW TABLES');
        $tables = [];
        while ($row = $result->fetch_row()) {
            $name = (string) ($row[0] ?? '');
            if ($prefix !== '' && str_starts_with($name, $prefix)) {
                $tables[] = substr($name, strlen($prefix));
            }
        }
        $missing = array_values(array_diff(array_merge($base, $suite), $tables));
        $rows[] = fourcmsSystemCheckRow($copy['db_tables'], (string) count($base) . ' + ' . count($suite), 'info');
        $rows[] = fourcmsSystemCheckRow($copy['db_missing'], $missing === [] ? $copy['no'] : implode(', ', $missing),
            $missing === [] ? 'ok' : (array_diff($missing, $suite) === [] ? 'warn' : 'fail'));
        $engineRows = $db->query('SELECT ENGINE, COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
            . ' AND TABLE_NAME LIKE ' . "'" . $db->real_escape_string($prefix) . "%' GROUP BY ENGINE");
        $engines = [];
        while ($row = $engineRows->fetch_row()) {
            $engines[] = ((string) ($row[0] ?? '?')) . ': ' . (string) ($row[1] ?? '0');
        }
        $rows[] = fourcmsSystemCheckRow($copy['db_engine'], $engines === [] ? $copy['unknown'] : implode(' · ', $engines),
            $engines !== [] && !preg_grep('/^MyISAM:/i', $engines) ? 'ok' : 'warn');
        $size = $db->query('SELECT COALESCE(SUM(DATA_LENGTH + INDEX_LENGTH), 0) FROM information_schema.TABLES'
            . ' WHERE TABLE_SCHEMA = DATABASE()')->fetch_row();
        $rows[] = fourcmsSystemCheckRow($copy['db_size'], fourcmsSystemCheckFormat((int) ($size[0] ?? 0)), 'info');
    } catch (Throwable $error) {
        $rows[] = fourcmsSystemCheckRow($copy['database'], $copy['db_failed'], 'fail', $error->getMessage());
    }
    return ['id' => 'database', 'title' => $copy['database'], 'hint' => $copy['database_hint'], 'rows' => $rows];
}

function fourcmsSystemCheckDirectoryRow(string $label, string $path, array $copy, bool $required): array
{
    $real = realpath($path);
    if ($real === false || !is_dir($real)) {
        return fourcmsSystemCheckRow($label, $copy['missing'], $required ? 'fail' : 'warn', $copy['dir_missing']);
    }
    $writable = is_writable($real);
    return fourcmsSystemCheckRow(
        $label,
        $writable ? $copy['writable'] : $copy['readonly'],
        $writable ? 'ok' : ($required ? 'warn' : 'warn'),
        $writable ? $copy['dir_writable'] : $copy['dir_readonly']
    );
}

function fourcmsSystemCheckDirectoriesGroup(array $copy): array
{
    $rows = [];
    $rows[] = fourcmsSystemCheckDirectoryRow('MEDIA_PATH', MEDIA_PATH, $copy, true);
    $rows[] = fourcmsSystemCheckDirectoryRow('THUMB_PATH', THUMB_PATH, $copy, true);
    $rows[] = fourcmsSystemCheckDirectoryRow('data/tmp_media', ROOT_PATH . 'data/tmp_media', $copy, false);
    $rows[] = fourcmsSystemCheckDirectoryRow('data/tmp_thumbnails', ROOT_PATH . 'data/tmp_thumbnails', $copy, false);
    return ['id' => 'directories', 'title' => $copy['directories'], 'hint' => $copy['directories_hint'], 'rows' => $rows];
}

function fourcmsSystemCheckCacheGroup(array $copy): array
{
    $cache = defined('CACHE_PATH') ? CACHE_PATH : ROOT_PATH . 'cache/';
    $rows = [fourcmsSystemCheckDirectoryRow('cache', $cache, $copy, false)];
    $real = realpath($cache);
    $count = 0;
    if ($real !== false && is_dir($real)) {
        try {
            $iterator = new FilesystemIterator($real, FilesystemIterator::SKIP_DOTS);
            foreach ($iterator as $entry) {
                if ($entry->isFile() && !$entry->isLink()) {
                    $count++;
                }
            }
        } catch (Throwable) {
            $count = 0;
        }
    }
    $rows[] = fourcmsSystemCheckRow($copy['cache_files'], (string) $count, 'info');
    $opcache = function_exists('opcache_get_status');
    $enabled = (bool) ini_get('opcache.enable');
    $rows[] = fourcmsSystemCheckRow($copy['opcache'], $opcache ? ($enabled ? $copy['opcache_on'] : $copy['opcache_off']) : $copy['not_tested'],
        $opcache && $enabled ? 'ok' : 'info');
    return ['id' => 'cache', 'title' => $copy['cache'], 'hint' => $copy['cache_hint'], 'rows' => $rows];
}

function fourcmsSystemCheckWebGroup(array $copy): array
{
    global $script_url;
    $host = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
    $local = $host === '' || in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.localhost');
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $rows = [];
    $rows[] = fourcmsSystemCheckRow('HTTPS', $https ? $copy['https_on'] : $copy['https_off'],
        $https ? 'ok' : ($local ? 'info' : 'warn'), $https ? '' : ($local ? $copy['https_local'] : $copy['https_warn']));
    $rows[] = fourcmsSystemCheckRow($copy['base_url'], (string) $script_url, 'info');
    $secure = filter_var(ini_get('session.cookie_secure'), FILTER_VALIDATE_BOOLEAN);
    $httpOnly = filter_var(ini_get('session.cookie_httponly'), FILTER_VALIDATE_BOOLEAN);
    $sameSite = (string) ini_get('session.cookie_samesite');
    $rows[] = fourcmsSystemCheckRow($copy['cookie_secure'], $secure ? $copy['on'] : $copy['off'],
        $secure ? 'ok' : ($https ? 'warn' : 'info'));
    $rows[] = fourcmsSystemCheckRow($copy['cookie_http'], $httpOnly ? $copy['on'] : $copy['off'], $httpOnly ? 'ok' : 'warn');
    $rows[] = fourcmsSystemCheckRow($copy['cookie_same'], $sameSite === '' ? '—' : $sameSite, 'info');
    $display = filter_var(ini_get('display_errors'), FILTER_VALIDATE_BOOLEAN);
    $rows[] = fourcmsSystemCheckRow($copy['display_errors'], $display ? $copy['on'] : $copy['off'], $display ? 'warn' : 'ok');
    $expose = filter_var(ini_get('expose_php'), FILTER_VALIDATE_BOOLEAN);
    $rows[] = fourcmsSystemCheckRow($copy['expose_php'], $expose ? $copy['on'] : $copy['off'], $expose ? 'warn' : 'ok');
    return ['id' => 'web', 'title' => $copy['web'], 'hint' => $copy['web_hint'], 'rows' => $rows];
}

function fourcmsSystemCheckFilesGroup(array $copy): array
{
    $rows = [];
    $config = ROOT_PATH . 'config.php';
    $configReal = realpath($config);
    $configWritable = $configReal !== false && is_writable($configReal);
    $rows[] = fourcmsSystemCheckRow($copy['config'], $configReal === false ? $copy['missing'] : $copy['exists'],
        $configReal === false ? 'fail' : 'ok', $configReal === false ? '' : $copy['config_readonly']);
    if ($configReal !== false) {
        $rows[] = fourcmsSystemCheckRow('config.php', $copy['writable'] . ': ' . ($configWritable ? $copy['yes'] : $copy['no']),
            $configWritable ? 'warn' : 'ok', $configWritable ? $copy['config_writable'] : $copy['config_readonly']);
    }
    $required = [
        'global.php', 'includes/constants.php', 'includes/db_mysqli.php', 'includes/functions.php',
        'templates/default_960px/header.html', 'templates/fourcms-mark.svg', 'templates/fourcms-favicon.svg',
        'admin/fourcms-admin.css', 'data/database/default/mysqli_default.sql',
    ];
    $missing = [];
    foreach ($required as $file) {
        if (!is_file(ROOT_PATH . $file)) {
            $missing[] = $file;
        }
    }
    $rows[] = fourcmsSystemCheckRow($copy['core_files'], $missing === [] ? $copy['yes'] : implode(', ', $missing),
        $missing === [] ? 'ok' : 'fail', $missing === [] ? '' : $copy['core_missing']);
    $schema = ROOT_PATH . 'data/database/default/mysqli_default.sql';
    $rows[] = fourcmsSystemCheckRow($copy['schema'], is_file($schema) ? $copy['exists'] : $copy['missing'],
        is_file($schema) ? 'ok' : 'warn', is_file($schema) ? $copy['schema_ok'] : $copy['schema_missing']);
    foreach (['templates' => 'templates_writable', 'includes' => 'includes_writable', 'admin' => 'admin_writable'] as $directory => $label) {
        $real = realpath(ROOT_PATH . $directory);
        $writable = $real !== false && is_writable($real);
        $rows[] = fourcmsSystemCheckRow($directory, $writable ? $copy['writable'] : $copy['readonly'],
            $writable ? 'warn' : 'ok', $writable ? $copy[$label] . ' ' . $copy['security_note'] : '');
    }
    $rows[] = fourcmsSystemCheckRow($copy['revision'], defined('SCRIPT_VERSION') ? SCRIPT_VERSION : $copy['unknown'], 'info');
    return ['id' => 'files', 'title' => $copy['files'], 'hint' => $copy['files_hint'], 'rows' => $rows];
}

function fourcmsSystemCheckStateLabel(string $state, array $copy): string
{
    return match ($state) {
        'ok' => $copy['ready'],
        'warn' => $copy['warn'],
        'fail' => $copy['fail'],
        default => $copy['info'],
    };
}

function fourcmsSystemCheckStateClass(string $state): string
{
    return match ($state) {
        'ok' => 'bg-green-lt',
        'warn' => 'bg-yellow-lt',
        'fail' => 'bg-red-lt',
        default => 'bg-secondary-lt',
    };
}

function fourcmsSystemCheckPage(): never
{
    global $site_sess;

    $copy = fourcmsSystemCheckCopy();
    $escape = 'fourcmsAdminEscape';
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        http_response_code(405);
        exit;
    }
    $groups = [
        fourcmsSystemCheckPhpGroup($copy),
        fourcmsSystemCheckExtensionGroup($copy),
        fourcmsSystemCheckDatabaseGroup($copy),
        fourcmsSystemCheckDirectoriesGroup($copy),
        fourcmsSystemCheckCacheGroup($copy),
        fourcmsSystemCheckWebGroup($copy),
        fourcmsSystemCheckFilesGroup($copy),
    ];
    $counts = ['ok' => 0, 'warn' => 0, 'fail' => 0, 'info' => 0];
    foreach ($groups as $group) {
        foreach ($group['rows'] as $row) {
            $counts[$row['state']] = ($counts[$row['state']] ?? 0) + 1;
        }
    }
    $overall = $counts['fail'] > 0 ? 'fail' : ($counts['warn'] > 0 ? 'warn' : 'ok');
    $phpReport = $site_sess->url('phpinfo.php', '&');
    show_admin_header('', ['title' => $copy['title']]);
    ?>
    <section class="fourcms-admin-page fourcms-system-check" data-system-check-state="<?= $escape($overall) ?>">
        <div class="fourcms-admin-page-lead d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <p class="text-secondary mb-1"><?= $escape($copy['description']) ?></p>
            </div>
            <a class="btn btn-outline-secondary" href="<?= $escape($phpReport) ?>"><?= $escape($copy['php_report']) ?></a>
        </div>
        <div class="row g-3 mb-4">
            <div class="col-12 col-lg-5">
                <div class="card h-100">
                    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div>
                            <div class="text-secondary small"><?= $escape($copy['summary']) ?></div>
                            <div class="h2 mb-0"><?= $escape(fourcmsSystemCheckStateLabel($overall, $copy)) ?></div>
                        </div>
                        <span class="badge <?= fourcmsSystemCheckStateClass($overall) ?> fs-4" data-system-check-overall>
                            <span class="text-body"><?= $escape(fourcmsSystemCheckStateLabel($overall, $copy)) ?></span>
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-7">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="mb-2"><?= $escape(sprintf($copy['counts'], $counts['ok'], $counts['info'], $counts['warn'], $counts['fail'])) ?></p>
                        <div class="text-secondary small"><?= $escape($copy['checked']) ?>: <?= $escape(date('d.m.Y H:i:s')) ?></div>
                        <div class="text-secondary small mt-1"><?= $escape($copy['php_report_hint']) ?></div>
                    </div>
                </div>
            </div>
        </div>
        <?php foreach ($groups as $group):
            $state = fourcmsSystemCheckWorst($group['rows']);
            ?>
            <section class="card mb-3" aria-labelledby="system-check-<?= $escape($group['id']) ?>" data-system-check-group="<?= $escape($group['id']) ?>" data-system-check-state="<?= $escape($state) ?>">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 class="card-title mb-0" id="system-check-<?= $escape($group['id']) ?>"><?= $escape($group['title']) ?></h2>
                        <div class="text-secondary small"><?= $escape($group['hint']) ?></div>
                    </div>
                    <span class="badge <?= fourcmsSystemCheckStateClass($state) ?>">
                        <span class="text-body"><?= $escape(fourcmsSystemCheckStateLabel($state, $copy)) ?></span>
                    </span>
                </div>
                <?php if ($group['rows'] === []): ?>
                    <div class="card-body text-secondary"><?= $escape($copy['no_group']) ?></div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($group['rows'] as $row): ?>
                            <li class="list-group-item">
                                <div class="d-flex flex-wrap align-items-start gap-2">
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold"><?= $escape($row['label']) ?></div>
                                        <?php if ($row['help'] !== ''): ?>
                                            <div class="text-secondary small"><?= $escape($row['help']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end" data-system-check-row="<?= $escape($group['id'] . ':' . $row['label']) ?>" data-state="<?= $escape($row['state']) ?>">
                                        <div class="text-break"><?= $escape($row['value']) ?></div>
                                        <span class="badge <?= fourcmsSystemCheckStateClass($row['state']) ?>">
                                            <span class="text-body"><?= $escape(fourcmsSystemCheckStateLabel($row['state'], $copy)) ?></span>
                                        </span>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </section>
    <?php
    show_admin_footer();
}
