<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsDashboardLabels(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'Ranglisten', 'Seite', 'Nicht verfügbar', 'Administrator', 'Unsichtbar',
            'Keine aktuellen Sitzungen.', 'Bilder zur Freischaltung', 'Online %d · Registriert %d · Gäste %d',
            'Die Warteschlange ist leer.', 'Prüfe die ausstehenden Uploads, bevor sie in der Galerie erscheinen.', 'Speicher',
            'Höchstwert', 'Benutzer', 'Noch keine Bewertungen.', 'Außerhalb der Skala',
        ],
        'es' => [
            'Clasificaciones', 'Página', 'No disponible', 'Administrador', 'Invisible',
            'No hay sesiones recientes.', 'Imágenes pendientes', 'En línea %d · Registrados %d · Invitados %d',
            'La cola está vacía.', 'Revisa las subidas pendientes antes de que aparezcan en la galería.', 'Almacenamiento',
            'Máximo', 'Usuarios', 'Todavía no hay valoraciones.', 'Fuera de la escala',
        ],
        default => [
            'Rankings', 'Page', 'Unavailable', 'Administrator', 'Invisible',
            'No recent sessions.', 'Pending image uploads', 'Online %d · Registered %d · Guests %d',
            'The review queue is empty.', 'Review pending uploads before they appear in the gallery.', 'Storage',
            'Highest', 'Users', 'No ratings yet.', 'Outside the rating scale',
        ],
    };
}

function fourcmsDashboardHref(string $route, bool $public = false): string
{
    global $site_sess;

    return fourcmsAdminEscape($site_sess->url(($public ? ROOT_PATH : '') . $route, '&'));
}

function fourcmsDashboardLocation(string $stored): ?array
{
    // Session metadata is descriptive. Restore only public routes and numeric resource IDs.
    $parts = parse_url($stored);
    if (!is_array($parts) || array_diff(array_keys($parts), ['path', 'query']) !== []) {
        return null;
    }
    $path = $parts['path'] ?? '';
    $field = match ($path) {
        'categories.php' => URL_CAT_ID,
        'details.php', 'download.php', 'postcards.php' => URL_IMAGE_ID,
        'member.php' => URL_USER_ID,
        'index.php', 'lightbox.php', 'login.php', 'register.php', 'rss.php', 'search.php', 'top.php' => '',
        default => null,
    };
    if ($field === null) {
        return null;
    }
    parse_str($parts['query'] ?? '', $parameters);
    $id = $parameters[$field] ?? null;
    $query = $field !== '' && is_string($id) && preg_match('/\A[0-9]{1,10}\z/', $id)
        ? http_build_query([$field => $id]) : '';
    $label = $path . ($query === '' ? '' : '?' . $query);
    $route = match ($path) {
        'download.php' => $query === '' ? null : 'details.php?' . $query,
        'member.php' => $query === '' ? null : 'member.php?action=showprofile&' . $query,
        default => $label,
    };
    return [$label, $route];
}

function fourcmsDashboardDirectoryBytes(string $path): ?int
{
    $path = rtrim($path, '/\\');
    if (!is_dir($path) || is_link($path)) {
        return null;
    }
    try {
        $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
        $bytes = 0;
        foreach ($entries as $entry) {
            if (!$entry->isLink() && $entry->isFile()) {
                $bytes += $entry->getSize();
            }
        }
        return $bytes;
    } catch (RuntimeException) {
        // An unreadable or disappearing entry makes a partial size misleading.
        return null;
    }
}

function fourcmsDashboardNumber(float $value, int $decimals = 0): string
{
    return fourcmsAdminLabels()[0] === 'de'
        ? number_format($value, $decimals, ',', '.')
        : number_format($value, $decimals, '.', ',');
}

function fourcmsDashboardThumb(string $thumb, int $catId, int $size = 44): string
{
    $thumb = trim($thumb);
    if ($thumb === '') {
        return '';
    }
    // THUMB_PATH is relative to the ACP directory; the site tree sits one level above it.
    $base = rtrim(preg_replace('~^(?:\./|\.\./)+~', '', THUMB_PATH), '/');
    if (!is_file(dirname(__DIR__) . '/' . $base . '/' . $catId . '/' . $thumb)) {
        return '';
    }
    return '<img src="' . fourcmsAdminEscape(ROOT_PATH . $base . '/' . $catId . '/' . rawurlencode($thumb))
        . '" alt="" width="' . $size . '" height="' . $size . '" loading="lazy" decoding="async">';
}

function fourcmsDashboardInitial(string $name): string
{
    // mbstring is optional for 4images, so take one UTF-8 grapheme with PCRE instead.
    $initial = preg_match('/^\X/u', $name, $match) === 1 ? $match[0] : '';
    return strtoupper($initial !== '' ? $initial : '?');
}

function fourcmsDashboardAgo(int $stamp): string
{
    $labels = fourcmsDashboardExtraLabels();
    $minutes = max(0, (int) floor((time() - $stamp) / 60));
    if ($minutes < 1) {
        return $labels['just_now'];
    }
    if ($minutes < 60) {
        return sprintf($labels['min_ago'], $minutes);
    }
    return sprintf($labels['hour_ago'], (int) floor($minutes / 60));
}

function fourcmsDashboardOnlineRows(): array
{
    global $site_db, $user_table_fields, $lang;

    $recent = time() - 300;
    $members = [];
    $guests = [];
    $id = get_user_table_field('u.', 'user_id');
    $level = get_user_table_field('u.', 'user_level');
    $name = get_user_table_field('u.', 'user_name');
    $activity = get_user_table_field('u.', 'user_lastaction');
    $location = get_user_table_field('u.', 'user_location');
    $invisible = empty($user_table_fields['user_invisible']) ? '0' : get_user_table_field('u.', 'user_invisible');

    $result = $site_db->query("SELECT s.session_user_id AS id, s.session_ip AS ip, $name AS name,
            $level AS level, $activity AS last_activity, $location AS location, $invisible AS invisible
        FROM " . SESSIONS_TABLE . " s JOIN " . USERS_TABLE . " u ON $id = s.session_user_id
        WHERE s.session_user_id <> " . GUEST . " AND $activity > $recent
        ORDER BY s.session_lastaction DESC, s.session_id ASC");
    while ($row = $site_db->fetch_array($result, 1)) {
        $members[$row['id']] ??= $row;
    }
    $site_db->free_result($result);

    $result = $site_db->query("SELECT session_ip AS ip, session_lastaction AS last_activity, session_location AS location
        FROM " . SESSIONS_TABLE . " WHERE session_user_id = " . GUEST . " AND session_lastaction >= $recent
        ORDER BY session_lastaction DESC, session_id ASC");
    while ($row = $site_db->fetch_array($result, 1)) {
        $guests[$row['ip']] ??= $row + ['id' => GUEST, 'name' => $lang['userlevel_guest'], 'level' => GUEST, 'invisible' => 0];
    }
    $site_db->free_result($result);

    return [$members, $guests];
}

function fourcmsDashboardRankings(): array
{
    global $site_db, $lang;

    $categoryTotals = $site_db->query_firstrow('SELECT SUM(cat_hits) AS cat_hits FROM ' . CATEGORIES_TABLE);
    $imageTotals = $site_db->query_firstrow(
        'SELECT SUM(image_hits) AS image_hits, SUM(image_votes) AS image_votes,
            SUM(image_downloads) AS image_downloads FROM ' . IMAGES_TABLE
    );
    $definitions = [
        ['top_cat_hits', CATEGORIES_TABLE, 'cat_id', 'cat_name', 'cat_hits', 'categories.php', URL_CAT_ID, $categoryTotals],
        ['top_image_hits', IMAGES_TABLE, 'image_id', 'image_name', 'image_hits', 'details.php', URL_IMAGE_ID, $imageTotals],
        ['top_image_rating', IMAGES_TABLE, 'image_id', 'image_name', 'image_rating', 'details.php', URL_IMAGE_ID, []],
        ['top_image_votes', IMAGES_TABLE, 'image_id', 'image_name', 'image_votes', 'details.php', URL_IMAGE_ID, $imageTotals],
        ['top_image_downloads', IMAGES_TABLE, 'image_id', 'image_name', 'image_downloads', 'details.php', URL_IMAGE_ID, $imageTotals],
    ];

    $rankings = [];
    foreach ($definitions as [$title, $table, $id, $name, $value, $route, $parameter, $totals]) {
        $rows = [];
        $isRating = $value === 'image_rating';
        $fields = $isRating ? ', image_votes AS votes' : '';
        $filter = $isRating ? 'WHERE image_votes > 0' : '';
        $result = $site_db->query("SELECT $id AS id, $name AS name, $value AS score $fields FROM $table $filter
            ORDER BY $value DESC, $id ASC LIMIT 5");
        while ($row = $site_db->fetch_array($result, 1)) {
            $row['route'] = $route . '?' . http_build_query([$parameter => (int) $row['id']]);
            $rows[] = $row;
        }
        $site_db->free_result($result);
        $rankings[] = [$lang[$title], $totals === [] ? null : ($totals[$value] ?? 0), $rows, $isRating];
    }
    return $rankings;
}

function fourcmsDashboardTableCount(string $table): int
{
    global $site_db;
    try {
        $row = $site_db->query_firstrow('SELECT COUNT(*) AS quantity FROM ' . $table);
        return is_array($row) ? (int) ($row['quantity'] ?? 0) : 0;
    } catch (Throwable) {
        return 0;
    }
}

function fourcmsDashboardSeries(string $table, string $column, int $days = 14): array
{
    global $site_db;
    $start = strtotime('today') - ($days - 1) * 86400;
    $values = array_fill(0, $days, 0);
    try {
        $result = $site_db->query('SELECT ' . $column . ' AS stamp FROM ' . $table
            . ' WHERE ' . $column . ' >= ' . $start . ' ORDER BY ' . $column . ' ASC');
        while ($row = $site_db->fetch_array($result, 1)) {
            $index = (int) floor(((int) $row['stamp'] - $start) / 86400);
            if ($index >= 0 && $index < $days) {
                $values[$index]++;
            }
        }
        $site_db->free_result($result);
    } catch (Throwable) {
        return $values;
    }
    return $values;
}

function fourcmsDashboardTrend(string $table, string $column): array
{
    global $site_db;
    $now = time();
    try {
        $current = (int) ($site_db->query_firstrow('SELECT COUNT(*) AS quantity FROM ' . $table
            . ' WHERE ' . $column . ' >= ' . ($now - 30 * 86400))['quantity'] ?? 0);
        $previous = (int) ($site_db->query_firstrow('SELECT COUNT(*) AS quantity FROM ' . $table
            . ' WHERE ' . $column . ' >= ' . ($now - 60 * 86400)
            . ' AND ' . $column . ' < ' . ($now - 30 * 86400))['quantity'] ?? 0);
    } catch (Throwable) {
        return [0, 0, null];
    }
    $delta = $previous === 0 ? ($current === 0 ? 0 : null) : (int) round(($current - $previous) / $previous * 100);
    return [$current, $previous, $delta];
}

function fourcmsDashboardSparkline(array $values): string
{
    $max = max(1, ...$values);
    $count = count($values);
    $step = $count > 1 ? 100 / ($count - 1) : 100;
    $points = [];
    foreach ($values as $index => $value) {
        $points[] = round($index * $step, 2) . ',' . round(26 - ($value / $max) * 22, 2);
    }
    return '<svg class="fourcms-dash-spark" viewBox="0 0 100 28" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
        . '<polyline points="' . implode(' ', $points) . '"/></svg>';
}

function fourcmsDashboardChart(array $uploads, array $comments): string
{
    $max = max(1, max($uploads), max($comments));
    $count = count($uploads);
    $width = 720;
    $height = 230;
    $left = 34;
    $bottom = 32;
    $plotWidth = $width - $left - 12;
    $plotHeight = $height - $bottom - 14;
    $slot = $plotWidth / max(1, $count);
    $bars = '';
    $labels = '';
    for ($index = 0; $index < $count; $index++) {
        $barHeight = ($uploads[$index] / $max) * $plotHeight;
        $x = $left + $index * $slot + $slot * 0.22;
        $y = 14 + $plotHeight - $barHeight;
        $bars .= '<rect x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($slot * 0.56, 1)
            . '" height="' . round($barHeight, 1) . '" rx="3" class="fourcms-dash-bar"><title>'
            . date('d.m.', strtotime('today') - ($count - 1 - $index) * 86400) . ': ' . $uploads[$index]
            . '</title></rect>';
        // Anchor the labels on the last day so today's date is always shown and the
        // narrowest layout cannot collide two neighbouring labels.
        if (($count - 1 - $index) % 3 === 0) {
            $labels .= '<text x="' . round($x + $slot * 0.28, 1) . '" y="' . ($height - 8)
                . '" text-anchor="middle" class="fourcms-dash-axis">'
                . date('d.m.', strtotime('today') - ($count - 1 - $index) * 86400) . '</text>';
        }
    }
    $points = [];
    for ($index = 0; $index < $count; $index++) {
        $x = $left + $index * $slot + $slot / 2;
        $y = 14 + $plotHeight - ($comments[$index] / $max) * $plotHeight;
        $points[] = round($x, 1) . ',' . round($y, 1);
    }
    $grid = '';
    for ($line = 0; $line <= 3; $line++) {
        $y = 14 + $plotHeight * $line / 3;
        $grid .= '<line x1="' . $left . '" y1="' . round($y, 1) . '" x2="' . ($width - 12) . '" y2="' . round($y, 1)
            . '" class="fourcms-dash-grid"/><text x="' . ($left - 8) . '" y="' . round($y + 4, 1)
            . '" text-anchor="end" class="fourcms-dash-axis">' . round($max * (3 - $line) / 3) . '</text>';
    }
    $chartLabel = fourcmsDashboardExtraLabels();
    return '<div class="fourcms-dash-chart-scroll"><svg class="fourcms-dash-chart" viewBox="0 0 ' . $width . ' ' . $height
        . '" role="img" aria-label="'
        . fourcmsAdminEscape($chartLabel['chart_label'] . '. ' . $chartLabel['chart_desc']) . '">'
        . '<g aria-hidden="true">' . $grid . $bars . '<polyline points="' . implode(' ', $points) . '" class="fourcms-dash-line"/>'
        . $labels . '</g></svg></div>';
}

function fourcmsDashboardExtraLabels(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'latest_media' => 'Neueste Medien', 'latest_members' => 'Neueste Mitglieder',
            'latest_comments' => 'Neueste Kommentare', 'system' => 'Systemzustand',
            'quick_actions' => 'Schnellaktionen', 'no_entries' => 'Noch keine Einträge.', 'comments' => 'Kommentare',
            'media' => 'Medien', 'thumbs' => 'Vorschauen', 'last30' => '30 T', 'stats_hint' => 'Die aktivsten Bereiche der Galerie.', 'all_rankings' => 'Alle Ranglisten', 'chart_title' => 'Verlauf der letzten 14 Tage', 'chart_label' => 'Uploads und Kommentare der letzten 14 Tage',
            'chart_desc' => 'Balken zeigen neue Medien, die Linie zeigt neue Kommentare.', 'uploads' => 'Uploads',
            'comments_series' => 'Kommentare', 'trend' => 'gegenüber den 30 Tagen davor', 'no_trend' => 'kein Vergleich',
            'attention' => 'Aufmerksamkeit', 'all_clear' => 'Alles im grünen Bereich.', 'storage_used' => 'Belegt', 'pending' => 'Freigaben',
            'open_gallery' => 'Galerie öffnen',
            'php' => 'PHP', 'database_version' => 'Datenbank', 'server' => 'Webserver',
            'memory' => 'Speicherlimit', 'upload' => 'Upload', 'post' => 'POST',
            'cache' => 'Cache', 'add_image' => 'Medium hinzufügen', 'add_category' => 'Kategorie hinzufügen',
            'review' => 'Freigaben prüfen', 'maintenance' => 'Wartung', 'pages' => 'Seiten',
            'boxes' => 'Boxen', 'tags' => 'Tags', 'settings' => 'Einstellungen', 'backup' => 'Sicherung',
            'quick_access' => 'Schnellzugriff', 'more_stats' => 'Weitere Kennzahlen', 'in_last30' => '%d in den letzten 30 Tagen', 'just_now' => 'gerade eben', 'min_ago' => 'vor %d Min.',
            'hour_ago' => 'vor %d Std.', 'last14' => '14 Tage', 'pending_badge' => 'Offen', 'not_writable' => 'Nicht beschreibbar', 'registered' => 'Registriert', 'guests' => 'Gäste',
        ],
        'es' => [
            'latest_media' => 'Medios recientes', 'latest_members' => 'Miembros recientes',
            'latest_comments' => 'Comentarios recientes', 'system' => 'Estado del sistema',
            'quick_actions' => 'Acciones rápidas', 'no_entries' => 'Todavía no hay entradas.', 'comments' => 'Comentarios',
            'media' => 'Medios', 'thumbs' => 'Vistas previas', 'last30' => '30 d', 'stats_hint' => 'Las áreas más activas de la galería.', 'all_rankings' => 'Todas las clasificaciones', 'chart_title' => 'Evolución de los últimos 14 días', 'chart_label' => 'Subidas y comentarios de los últimos 14 días',
            'chart_desc' => 'Las barras muestran medios nuevos; la línea, comentarios nuevos.', 'uploads' => 'Subidas',
            'comments_series' => 'Comentarios', 'trend' => 'frente a los 30 días anteriores', 'no_trend' => 'sin comparación',
            'attention' => 'Atención', 'all_clear' => 'Todo correcto.', 'storage_used' => 'Ocupado', 'pending' => 'Aprobaciones',
            'open_gallery' => 'Abrir galería',
            'php' => 'PHP', 'database_version' => 'Base de datos', 'server' => 'Servidor web',
            'memory' => 'Límite de memoria', 'upload' => 'Subida', 'post' => 'POST',
            'cache' => 'Caché', 'add_image' => 'Añadir medio', 'add_category' => 'Añadir categoría',
            'review' => 'Revisar aprobaciones', 'maintenance' => 'Mantenimiento', 'pages' => 'Páginas',
            'boxes' => 'Cajas', 'tags' => 'Etiquetas', 'settings' => 'Ajustes', 'backup' => 'Copia',
            'quick_access' => 'Acceso rápido', 'more_stats' => 'Más métricas', 'in_last30' => '%d en los últimos 30 días', 'just_now' => 'ahora mismo', 'min_ago' => 'hace %d min',
            'hour_ago' => 'hace %d h', 'last14' => '14 días', 'pending_badge' => 'Pendiente', 'not_writable' => 'No escribible', 'registered' => 'Registrados', 'guests' => 'Invitados',
        ],
        default => [
            'latest_media' => 'Latest media', 'latest_members' => 'Latest members',
            'latest_comments' => 'Latest comments', 'system' => 'System status',
            'quick_actions' => 'Quick actions', 'no_entries' => 'No entries yet.', 'comments' => 'Comments',
            'media' => 'Media', 'thumbs' => 'Previews', 'last30' => '30 d', 'stats_hint' => 'The most active areas of the gallery.', 'all_rankings' => 'All rankings', 'chart_title' => 'Last 14 days', 'chart_label' => 'Uploads and comments over the last 14 days',
            'chart_desc' => 'Bars show new media; the line shows new comments.', 'uploads' => 'Uploads',
            'comments_series' => 'Comments', 'trend' => 'against the previous 30 days', 'no_trend' => 'no comparison',
            'attention' => 'Needs attention', 'all_clear' => 'All clear.', 'storage_used' => 'Used', 'pending' => 'Approvals',
            'open_gallery' => 'Open gallery',
            'php' => 'PHP', 'database_version' => 'Database', 'server' => 'Web server',
            'memory' => 'Memory limit', 'upload' => 'Upload', 'post' => 'POST',
            'cache' => 'Cache', 'add_image' => 'Add media', 'add_category' => 'Add category',
            'review' => 'Review approvals', 'maintenance' => 'Maintenance', 'pages' => 'Pages',
            'boxes' => 'Boxes', 'tags' => 'Tags', 'settings' => 'Settings', 'backup' => 'Backup',
            'quick_access' => 'Quick access', 'more_stats' => 'More metrics', 'in_last30' => '%d in the last 30 days', 'just_now' => 'just now', 'min_ago' => '%d min ago',
            'hour_ago' => '%d h ago', 'last14' => '14 days', 'pending_badge' => 'Pending', 'not_writable' => 'Not writable', 'registered' => 'Registered', 'guests' => 'Guests',
        ],
    };
}

function fourcmsDashboardRender(): void
{
    global $site_db, $cat_cache, $lang, $config, $user_profile_link, $table_prefix;

    [$rankingsLabel, $pageLabel, $unavailable, $administrator, $invisible, $noSessions, $pendingLabel, $onlineFormat,
        $emptyQueue, $reviewQueue, $storageLabel, $highestLabel, $usersLabel, $noRatings, $outsideScale] = fourcmsDashboardLabels();
    $escape = 'fourcmsAdminEscape';
    $images = array_sum(array_column($cat_cache, 'num_images'));
    $pending = (int) $site_db->query_firstrow('SELECT COUNT(*) AS quantity FROM ' . IMAGES_TEMP_TABLE)['quantity'];
    $userId = get_user_table_field('', 'user_id');
    $users = (int) $site_db->query_firstrow('SELECT COUNT(*) AS quantity FROM ' . USERS_TABLE . " WHERE $userId <> " . GUEST)['quantity'];
    $size = static fn (?int $bytes): string => match ($bytes) {
        null => $unavailable,
        0 => '0 B',
        default => html_entity_decode(format_file_size($bytes), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    };
    require_once ROOT_PATH . 'includes/db_utils.php';
    $databaseSize = get_database_size();
    // MEDIA_PATH and THUMB_PATH are relative to the ACP directory, not to ROOT_PATH.
    $mediaDir = realpath(MEDIA_PATH);
    $thumbDir = realpath(THUMB_PATH);
    $cacheDir = realpath(defined('CACHE_PATH') ? CACHE_PATH : __DIR__ . '/../cache');
    $mediaBytes = $mediaDir === false ? null : fourcmsDashboardDirectoryBytes($mediaDir);
    $thumbnailBytes = $thumbDir === false ? null : fourcmsDashboardDirectoryBytes($thumbDir);
    $cacheBytes = $cacheDir === false ? null : fourcmsDashboardDirectoryBytes($cacheDir);
    $mediaSize = $size($mediaBytes);
    $thumbnailSize = $size($thumbnailBytes);
    $databaseTotal = $size($databaseSize['total'] ?: null);
    $extra = fourcmsDashboardExtraLabels();
    $comments = fourcmsDashboardTableCount(COMMENTS_TABLE);
    $tags = fourcmsDashboardTableCount($table_prefix . 'fourcms_tags');
    $pages = fourcmsDashboardTableCount($table_prefix . 'pages');
    $latestMedia = $latestMembers = $latestComments = [];
    $result = $site_db->query('SELECT image_id, image_name, image_date, cat_id, image_active, image_thumb_file FROM ' . IMAGES_TABLE
        . ' ORDER BY image_date DESC, image_id DESC LIMIT 5');
    while ($row = $site_db->fetch_array($result, 1)) {
        $latestMedia[] = $row;
    }
    $site_db->free_result($result);
    $result = $site_db->query('SELECT ' . get_user_table_field('', 'user_id') . ' AS user_id, '
        . get_user_table_field('', 'user_name') . ' AS user_name, '
        . get_user_table_field('', 'user_joindate') . ' AS joined FROM ' . USERS_TABLE
        . ' WHERE ' . get_user_table_field('', 'user_id') . ' <> ' . GUEST
        . ' ORDER BY ' . get_user_table_field('', 'user_joindate') . ' DESC LIMIT 5');
    while ($row = $site_db->fetch_array($result, 1)) {
        $latestMembers[] = $row;
    }
    $site_db->free_result($result);
    $result = $site_db->query('SELECT c.comment_id, c.image_id, c.user_name, c.comment_headline, c.comment_date,
            i.image_thumb_file, i.cat_id, i.image_name
        FROM ' . COMMENTS_TABLE . ' c LEFT JOIN ' . IMAGES_TABLE . ' i ON i.image_id = c.image_id
        ORDER BY c.comment_date DESC, c.comment_id DESC LIMIT 5');
    while ($row = $site_db->fetch_array($result, 1)) {
        $latestComments[] = $row;
    }
    $site_db->free_result($result);
    $databaseVersion = (string) ($site_db->query_firstrow('SELECT VERSION() AS version')['version'] ?? '');
    $uploadSeries = fourcmsDashboardSeries(IMAGES_TABLE, 'image_date');
    $commentSeries = fourcmsDashboardSeries(COMMENTS_TABLE, 'comment_date');
    $userSeries = fourcmsDashboardSeries(USERS_TABLE, 'user_joindate');
    [$images30, $imagesPrev, $imagesDelta] = fourcmsDashboardTrend(IMAGES_TABLE, 'image_date');
    [$comments30, $commentsPrev, $commentsDelta] = fourcmsDashboardTrend(COMMENTS_TABLE, 'comment_date');
    [$users30, $usersPrev, $usersDelta] = fourcmsDashboardTrend(USERS_TABLE, 'user_joindate');
    $storageTotal = max(1, (int) $mediaBytes + (int) $thumbnailBytes + (int) $databaseSize['total'] + (int) $cacheBytes);
    $healthIssues = [];
    if ($mediaDir === false || !is_writable($mediaDir)) {
        $healthIssues[] = $extra['media'];
    }
    if ($thumbDir === false || !is_writable($thumbDir)) {
        $healthIssues[] = $extra['thumbs'];
    }
    if ($cacheDir === false || !is_writable($cacheDir)) {
        $healthIssues[] = $extra['cache'];
    }
    $healthOk = $healthIssues === [];
    // Keep meaningful comparisons together. Lists without positive scores
    // remain available below them, without filling the page with empty bars.
    // The ACP shell loads this stylesheet without a version query. Emit the
    // versioned link here so an updated dashboard layout is not masked by a
    // previously cached copy of the stylesheet.
    echo '<link rel="stylesheet" href="'
        . fourcmsAdminEscape(ROOT_PATH . 'admin/fourcms-admin-dashboard.css?v=1e51389ff3a6') . '">';
    $comparisons = $otherRankings = [];
    foreach (fourcmsDashboardRankings() as $ranking) {
        if ((float) ($ranking[2][0]['score'] ?? 0) > 0) {
            $comparisons[] = $ranking;
        } else {
            $otherRankings[] = $ranking;
        }
    }
    ?>
<div class="fourcms-dashboard">
    <header class="fourcms-dash-hero">
        <p class="fourcms-dash-lead">Kennzahlen, aktuelle Vorgänge und Systemzustand auf einen Blick.</p>
        <div class="fourcms-dash-hero-actions">
            <a class="btn" href="<?= fourcmsDashboardHref('index.php', true) ?>"><?= $escape($extra['open_gallery']) ?></a>
            <a class="btn btn-primary" href="<?= fourcmsDashboardHref('images.php?action=addimages') ?>"><?= $escape($extra['add_image']) ?></a>
        </div>
    </header>
    <?php
    $quickActions = [
        ['categories.php?action=addcat', $extra['add_category'], '<path d="M3 7h7l2 2h9v10H3z"/>'],
        ['validateimages.php?action=validateimages', $extra['review'], '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
        ['images.php?action=tags', $extra['tags'], '<path d="M20 13 13 20 4 11V4h7z"/><circle cx="8.5" cy="8.5" r="1"/>'],
        ['pages.php', $extra['pages'], '<path d="M6 3h8l4 4v14H6zM14 3v5h5M9 12h6M9 16h6"/>'],
        ['homeboxes.php', $extra['boxes'], '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="8" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/><rect x="13" y="13" width="8" height="8" rx="1.5"/>'],
        ['fourcms-admin-maintenance.php', $extra['maintenance'], '<path d="M14.7 6.3a4 4 0 0 0 5 5L21 21H3l9.7-9.7z"/>'],
        ['settings.php', $extra['settings'], '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9 7 7M17 17l2.1 2.1M19.1 4.9 17 7M7 17l-2.1 2.1"/>'],
        ['backup.php?action=modifybackups', $extra['backup'], '<path d="M12 3v12M7 10l5 5 5-5M4 19h16"/>'],
    ];
    ?>
    <nav class="fourcms-dash-quick" aria-label="<?= $escape($extra['quick_access']) ?>">
        <?php foreach ($quickActions as [$route, $label, $icon]): ?>
            <a href="<?= fourcmsDashboardHref($route) ?>">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg>
                <?= $escape($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <section class="fourcms-dash-kpis" aria-label="<?= $escape($lang['headline_stats']) ?>">
        <?php
        $kpis = [
            [$lang['images'], $images, 'images.php?action=modifyimages', $imagesDelta, $uploadSeries,
                '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8" cy="9" r="1.4"/><path d="m4 18 5-5 3 3 4-5 5 6"/>', $images30],
            [$extra['pending'], $pending, 'validateimages.php?action=validateimages', null, null,
                '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>', null],
            [$extra['comments'], $comments, 'comments.php?action=modifycomments', $commentsDelta, $commentSeries,
                '<path d="M21 5v11H10l-5 4v-4H3V5z"/><path d="M7 9h10M7 12h7"/>', $comments30],
            [$usersLabel, $users, 'users.php?action=modifyusers', $usersDelta, $userSeries,
                '<circle cx="9" cy="8" r="3"/><path d="M3 20v-1a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v1M16 5a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5v1"/>', $users30],
            [$lang['categories'], count($cat_cache), 'categories.php?action=modifycats', null, null,
                '<path d="M3 7h7l2 2h9v10H3z"/>', null],
            [$extra['tags'], $tags, 'images.php?action=tags', null, null,
                '<path d="M20 13 13 20 4 11V4h7z"/><circle cx="8.5" cy="8.5" r="1"/>', null],
            [$extra['pages'], $pages, 'pages.php', null, null,
                '<path d="M6 3h8l4 4v14H6zM14 3v5h5M9 12h6M9 16h6"/>', null],
        ];
        $primaryKpis = array_slice($kpis, 0, 4);
        $secondaryKpis = array_slice($kpis, 4);
        foreach ($primaryKpis as [$label, $value, $route, $delta, $series, $icon, $current30]):
            $trendClass = $delta === null ? 'is-neutral' : ($delta > 0 ? 'is-up' : ($delta < 0 ? 'is-down' : 'is-neutral'));
            $trendText = $delta === null ? ($current30 > 0 ? $current30 . ' · ' . $extra['last30'] : $extra['no_trend']) : (($delta > 0 ? '+' : '') . $delta . ' %');
            // The compact chip is visual shorthand; give assistive technology the full sentence once.
            $trendHidden = $delta === null ? ($current30 > 0 ? sprintf($extra['in_last30'], $current30) : '') : $extra['trend'];
        ?>
            <a class="fourcms-dash-kpi" href="<?= fourcmsDashboardHref($route) ?>">
                <span class="fourcms-dash-kpi-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= $icon ?></svg></span>
                <span class="fourcms-dash-kpi-copy">
                    <span class="fourcms-dash-kpi-label"><?= $escape($label) ?></span>
                    <span class="fourcms-dash-kpi-value"><?= $value ?></span>
                </span>
                <span class="fourcms-dash-trend <?= $trendClass ?>"<?= $delta === null && $current30 > 0 ? ' aria-hidden="true"' : '' ?>><?= $escape($trendText) ?></span>
                <?php if ($trendHidden !== ''): ?><span class="visually-hidden"><?= $escape($trendHidden) ?></span><?php endif; ?>
                <?php if ($series !== null): ?><?= fourcmsDashboardSparkline($series) ?><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </section>
    <section class="fourcms-dash-kpis fourcms-dash-kpis-secondary" aria-label="<?= $escape($extra['more_stats']) ?>">
        <?php foreach ($secondaryKpis as [$label, $value, $route, $delta, $series, $icon]): ?>
            <a class="fourcms-dash-kpi is-compact" href="<?= fourcmsDashboardHref($route) ?>">
                <span class="fourcms-dash-kpi-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= $icon ?></svg></span>
                <span class="fourcms-dash-kpi-copy">
                    <span class="fourcms-dash-kpi-label"><?= $escape($label) ?></span>
                    <span class="fourcms-dash-kpi-value"><?= $value ?></span>
                </span>
            </a>
        <?php endforeach; ?>
    </section>
    <div class="fourcms-dash-main">
        <section class="fourcms-dash-card fourcms-dash-chart-card" aria-labelledby="dashboard-chart-title">
            <div class="fourcms-dash-card-head">
                <div>
                    <h2 id="dashboard-chart-title"><?= $escape($extra['chart_title']) ?></h2>
                    <p><?= $escape($extra['chart_desc']) ?></p>
                </div>
                <div class="fourcms-dash-legend">
                    <span><i class="is-bar" aria-hidden="true"></i><?= $escape($extra['uploads']) ?></span>
                    <span><i class="is-line" aria-hidden="true"></i><?= $escape($extra['comments_series']) ?></span>
                </div>
            </div>
            <?= fourcmsDashboardChart($uploadSeries, $commentSeries) ?>
            <div class="fourcms-dash-chart-foot">
                <span><strong><?= (int) array_sum($uploadSeries) ?></strong> <?= $escape($extra['uploads']) ?></span>
                <span><strong><?= (int) array_sum($commentSeries) ?></strong> <?= $escape($extra['comments_series']) ?></span>
                <span class="fourcms-dash-chart-window"><?= $escape($extra['last14']) ?></span>
            </div>
        </section>
        <aside class="fourcms-dash-card fourcms-dash-health" aria-labelledby="dashboard-health-title">
            <div class="fourcms-dash-card-head">
                <h2 id="dashboard-health-title"><?= $escape($extra['system']) ?></h2>
                <span class="fourcms-dash-status <?= $healthOk ? 'is-ok' : 'is-warn' ?>"><?= $escape($healthOk ? 'OK' : $extra['attention']) ?></span>
            </div>
            <?php if ($healthIssues !== []): ?>
                <p class="fourcms-dash-health-note"><?= $escape($extra['not_writable']) ?>: <?= $escape(implode(', ', $healthIssues)) ?></p>
            <?php endif; ?>
            <div class="fourcms-dash-storage">
                <div class="fourcms-dash-storage-bar" aria-hidden="true">
                    <span class="is-media" style="width:<?= round((int) $mediaBytes / $storageTotal * 100, 1) ?>%"></span>
                    <span class="is-thumbs" style="width:<?= round((int) $thumbnailBytes / $storageTotal * 100, 1) ?>%"></span>
                    <span class="is-db" style="width:<?= round((int) $databaseSize['total'] / $storageTotal * 100, 1) ?>%"></span>
                    <span class="is-cache" style="width:<?= round((int) $cacheBytes / $storageTotal * 100, 1) ?>%"></span>
                </div>
                <dl>
                    <div><dt><i class="is-media" aria-hidden="true"></i><?= $escape($extra['media']) ?></dt><dd><?= $escape($mediaSize) ?></dd></div>
                    <div><dt><i class="is-thumbs" aria-hidden="true"></i><?= $escape($extra['thumbs']) ?></dt><dd><?= $escape($thumbnailSize) ?></dd></div>
                    <div><dt><i class="is-db" aria-hidden="true"></i><?= $escape($lang['database']) ?></dt><dd><?= $escape($databaseTotal) ?></dd></div>
                    <div><dt><i class="is-cache" aria-hidden="true"></i><?= $escape($extra['cache']) ?></dt><dd><?= $escape($size($cacheBytes)) ?></dd></div>
                </dl>
            </div>
            <dl class="fourcms-dash-system-list">
                <div><dt><?= $escape($extra['php']) ?></dt><dd><?= $escape(PHP_VERSION) ?></dd></div>
                <div><dt><?= $escape($extra['database_version']) ?></dt><dd><?= $escape($databaseVersion) ?></dd></div>
                <div><dt><?= $escape($extra['memory']) ?></dt><dd><?= $escape((string) ini_get('memory_limit')) ?></dd></div>
                <div><dt><?= $escape($extra['upload']) ?></dt><dd><?= $escape((string) ini_get('upload_max_filesize')) ?></dd></div>
            </dl>
        </aside>
    </div>
    <div class="fourcms-dash-activity">
        <section class="fourcms-dash-card fourcms-dash-media" aria-labelledby="dashboard-latest-media">
            <div class="fourcms-dash-card-head"><h2 id="dashboard-latest-media"><?= $escape($extra['latest_media']) ?></h2>
                <a class="fourcms-dash-link" href="<?= fourcmsDashboardHref('images.php?action=modifyimages') ?>"><?= $escape($lang['images']) ?> <span aria-hidden="true">→</span></a></div>
            <div class="fourcms-dash-card-body">
                <?php if ($latestMedia === []): ?>
                    <p class="fourcms-dashboard-muted mb-0"><?= $escape($extra['no_entries']) ?></p>
                <?php else: ?>
                    <ul class="fourcms-dash-list fourcms-dash-media-list">
                        <?php foreach ($latestMedia as $item): ?>
                            <?php $thumb = fourcmsDashboardThumb((string) ($item['image_thumb_file'] ?? ''), (int) $item['cat_id']); ?>
                            <li>
                                <span class="fourcms-dash-thumb" aria-hidden="true">
                                    <?= $thumb !== '' ? $thumb : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8" cy="9" r="1.4"/><path d="m4 18 5-5 3 3 4-5 5 6"/></svg>' ?>
                                </span>
                                <span class="fourcms-dash-item-copy">
                                    <a href="<?= fourcmsDashboardHref('images.php?action=editimage&image_id=' . (int) $item['image_id']) ?>"><?= format_text($item['image_name'], 2) ?></a>
                                    <small><?= $escape($cat_cache[(int) $item['cat_id']]['cat_name'] ?? $lang['categories']) ?>
                                        · <time datetime="<?= gmdate('c', (int) $item['image_date']) ?>"><?= $escape(format_date($config['date_format'], $item['image_date'])) ?></time></small>
                                </span>
                                <?php if (!(int) $item['image_active']): ?><span class="fourcms-dash-row-badge"><?= $escape($extra['pending_badge']) ?></span><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
        <section class="fourcms-dash-card" aria-labelledby="dashboard-latest-members">
            <div class="fourcms-dash-card-body">
                <h2 id="dashboard-latest-members"><?= $escape($extra['latest_members']) ?></h2>
                <?php if ($latestMembers === []): ?>
                    <p class="fourcms-dashboard-muted mb-0"><?= $escape($extra['no_entries']) ?></p>
                <?php else: ?>
                    <ul class="fourcms-dash-list">
                        <?php foreach ($latestMembers as $member): ?>
                            <li>
                                <span class="fourcms-dash-avatar" aria-hidden="true"><?= $escape(fourcmsDashboardInitial((string) $member['user_name'])) ?></span>
                                <span class="fourcms-dash-item-copy">
                                    <a href="<?= fourcmsDashboardHref('users.php?action=edituser&user_id=' . (int) $member['user_id']) ?>"><?= format_text($member['user_name'], 2) ?></a>
                                    <small><time datetime="<?= gmdate('c', (int) $member['joined']) ?>"><?= $escape(format_date($config['date_format'], $member['joined'])) ?></time></small>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <a class="fourcms-dash-link" href="<?= fourcmsDashboardHref('users.php?action=modifyusers') ?>"><?= $escape($usersLabel) ?> <span aria-hidden="true">→</span></a>
            </div>
        </section>
        <section class="fourcms-dash-card" aria-labelledby="dashboard-latest-comments">
            <div class="fourcms-dash-card-body">
                <h2 id="dashboard-latest-comments"><?= $escape($extra['latest_comments']) ?></h2>
                <?php if ($latestComments === []): ?>
                    <p class="fourcms-dashboard-muted mb-0"><?= $escape($extra['no_entries']) ?></p>
                <?php else: ?>
                    <ul class="fourcms-dash-list">
                        <?php foreach ($latestComments as $comment): ?>
                            <?php $thumb = fourcmsDashboardThumb((string) ($comment['image_thumb_file'] ?? ''), (int) ($comment['cat_id'] ?? 0)); ?>
                            <li>
                                <span class="fourcms-dash-thumb" aria-hidden="true">
                                    <?= $thumb !== '' ? $thumb : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 5v11H10l-5 4v-4H3V5z"/><path d="M7 9h10M7 12h7"/></svg>' ?>
                                </span>
                                <span class="fourcms-dash-item-copy">
                                    <a href="<?= fourcmsDashboardHref('comments.php?action=modifycomments') ?>"><?= format_text($comment['comment_headline'] !== '' ? $comment['comment_headline'] : $lang['comments'], 2) ?></a>
                                    <small><?= format_text($comment['user_name'], 2) ?> · <time datetime="<?= gmdate('c', (int) $comment['comment_date']) ?>"><?= $escape(format_date($config['date_format'], $comment['comment_date'])) ?></time></small>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <a class="fourcms-dash-link" href="<?= fourcmsDashboardHref('comments.php?action=modifycomments') ?>"><?= $escape($extra['comments']) ?> <span aria-hidden="true">→</span></a>
            </div>
        </section>
    </div>
    <?php if (!defined('USER_INTEGRATION')): ?>
        <?php
        [$members, $guests] = fourcmsDashboardOnlineRows();
        $online = sprintf($onlineFormat, count($members) + count($guests), count($members), count($guests));
        ?>
        <section class="fourcms-dash-card fourcms-dash-online" aria-labelledby="dashboard-online">
            <div class="fourcms-dash-card-head">
                <div>
                    <h2 id="dashboard-online"><?= $escape($lang['headline_whosonline']) ?>
                        <span class="fourcms-dash-count" aria-hidden="true"><?= count($members) + count($guests) ?></span></h2>
                    <p><?= $escape($online) ?></p>
                </div>
            </div>
            <div class="fourcms-dash-card-body">
                <?php if ($members === [] && $guests === []): ?>
                    <p class="fourcms-dashboard-muted mb-0"><?= $escape($noSessions) ?></p>
                <?php else: ?>
                    <ul class="fourcms-dash-people">
                        <?php foreach ($members as $session): ?>
                            <li>
                                <span class="fourcms-dash-avatar" aria-hidden="true"><?= $escape(fourcmsDashboardInitial((string) $session['name'])) ?></span>
                                <span class="fourcms-dash-item-copy">
                                    <?php if (empty($user_profile_link)): ?>
                                        <a href="<?= fourcmsDashboardHref('member.php?' . http_build_query([
                                            'action' => 'showprofile', URL_USER_ID => (int) $session['id'],
                                        ]), true) ?>"><?= format_text($session['name'], 2) ?></a>
                                    <?php else: ?>
                                        <span class="fourcms-dash-person"><?= format_text($session['name'], 2) ?></span>
                                    <?php endif; ?>
                                    <small><time datetime="<?= gmdate('c', (int) $session['last_activity']) ?>"><?= $escape(fourcmsDashboardAgo((int) $session['last_activity'])) ?></time></small>
                                </span>
                                <?php if ($session['level'] == ADMIN): ?><span class="fourcms-dash-chip"><?= $escape($administrator) ?></span><?php endif; ?>
                                <?php if ($session['invisible']): ?><span class="fourcms-dash-chip is-muted"><?= $escape($invisible) ?></span><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                        <?php if ($guests !== []): ?>
                            <?php $guestLatest = max(array_map('intval', array_column($guests, 'last_activity'))); ?>
                            <li class="is-guest">
                                <span class="fourcms-dash-avatar" aria-hidden="true">?</span>
                                <span class="fourcms-dash-item-copy">
                                    <span class="fourcms-dash-person"><?= $escape($extra['guests']) ?> · <?= count($guests) ?></span>
                                    <small><time datetime="<?= gmdate('c', $guestLatest) ?>"><?= $escape(fourcmsDashboardAgo($guestLatest)) ?></time></small>
                                </span>
                            </li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
    <?php
    $byTitle = [];
    foreach (array_merge($comparisons, $otherRankings) as $ranking) {
        $byTitle[$ranking[0]] = $ranking;
    }
    $statCards = [
        [$lang['top_image_hits'], $byTitle[$lang['top_image_hits']] ?? null, false],
        [$lang['top_cat_hits'], $byTitle[$lang['top_cat_hits']] ?? null, false],
        [$lang['top_image_rating'], $byTitle[$lang['top_image_rating']] ?? null, true],
    ];
    ?>
    <section class="fourcms-dash-stats" aria-labelledby="dashboard-statistics">
        <div class="fourcms-dash-card-head fourcms-dash-stats-head">
            <div><h2 id="dashboard-statistics"><?= $escape($rankingsLabel) ?></h2>
                <p><?= $escape($extra['stats_hint']) ?></p></div>
            <a class="fourcms-dash-link" href="<?= fourcmsDashboardHref('top.php', true) ?>"><?= $escape($extra['all_rankings']) ?> <span aria-hidden="true">→</span></a>
        </div>
        <div class="fourcms-dash-stats-grid">
        <?php foreach ($statCards as $statIndex => [$title, $ranking, $isRating]): ?>
            <section class="fourcms-dash-card fourcms-dash-stat-card" aria-labelledby="stat-<?= $statIndex ?>">
                <div class="fourcms-dash-card-body">
                    <h3 id="stat-<?= $statIndex ?>"><?= $escape($title) ?></h3>
                    <?php if ($ranking === null || $ranking[2] === []): ?>
                        <p class="fourcms-dashboard-muted mb-0"><?= $escape($isRating ? $noRatings : $lang['no_search_results']) ?></p>
                    <?php else: ?>
                        <?php $best = max(0.0, (float) $ranking[2][0]['score']); ?>
                        <ol class="fourcms-dash-rank-list">
                        <?php foreach ($ranking[2] as $index => $row): ?>
                            <?php
                            $score = (float) $row['score'];
                            $max = $isRating ? MAX_RATING : max(1.0, $best);
                            $width = max(0, min(100, $max > 0 ? $score / $max * 100 : 0));
                            ?>
                            <li>
                                <span class="fourcms-dash-rank"><?= $index + 1 ?></span>
                                <span class="fourcms-dash-rank-copy">
                                    <a href="<?= fourcmsDashboardHref($row['route'], true) ?>"><?= format_text($row['name'], 2) ?></a>
                                    <span class="fourcms-dash-rank-meta">
                                        <?php if ($isRating): ?>
                                            <?= $escape(fourcmsDashboardNumber($score, 2)) ?> / <?= MAX_RATING ?>
                                            <span>· <?= $escape($lang['field_votes']) ?> <?= (int) $row['votes'] ?></span>
                                            <?php if ($score > MAX_RATING): ?><span class="fourcms-dash-rank-flag"><?= $escape($outsideScale) ?></span><?php endif; ?>
                                        <?php else: ?>
                                            <?= $escape(fourcmsDashboardNumber($score)) ?>
                                        <?php endif; ?>
                                    </span>
                                    <span class="fourcms-dash-rank-bar" aria-hidden="true"><i style="width:<?= round($width, 1) ?>%"></i></span>
                                </span>
                            </li>
                        <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
        </div>
    </section>
</div>
<?php
}
