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
        ],
        'es' => [
            'Clasificaciones', 'Página', 'No disponible', 'Administrador', 'Invisible',
            'No hay sesiones recientes.', 'Imágenes pendientes', 'En línea %d · Registrados %d · Invitados %d',
            'La cola está vacía.', 'Revisa las subidas pendientes antes de que aparezcan en la galería.', 'Almacenamiento',
        ],
        default => [
            'Rankings', 'Page', 'Unavailable', 'Administrator', 'Invisible',
            'No recent sessions.', 'Pending image uploads', 'Online %d · Registered %d · Guests %d',
            'The review queue is empty.', 'Review pending uploads before they appear in the gallery.', 'Storage',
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
        $result = $site_db->query("SELECT $id AS id, $name AS name, $value AS score FROM $table
            ORDER BY $value DESC, $id ASC LIMIT 5");
        while ($row = $site_db->fetch_array($result, 1)) {
            $row['route'] = $route . '?' . http_build_query([$parameter => (int) $row['id']]);
            $rows[] = $row;
        }
        $site_db->free_result($result);
        $rankings[] = [$lang[$title], $totals === [] ? null : ($totals[$value] ?? 0), $rows];
    }
    return $rankings;
}

function fourcmsDashboardRender(): void
{
    global $site_db, $cat_cache, $lang, $config, $user_profile_link;

    [$rankingsLabel, $pageLabel, $unavailable, $administrator, $invisible, $noSessions, $pendingLabel, $onlineFormat,
        $emptyQueue, $reviewQueue, $storageLabel] = fourcmsDashboardLabels();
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
    $mediaSize = $size(fourcmsDashboardDirectoryBytes(MEDIA_PATH));
    $thumbnailSize = $size(fourcmsDashboardDirectoryBytes(THUMB_PATH));
    $databaseTotal = $size($databaseSize['total'] ?: null);
    $rankings = fourcmsDashboardRankings();
    ?>
<div class="fourcms-dashboard">
    <div class="fourcms-dashboard-start">
        <section class="card fourcms-dashboard-review" aria-labelledby="dashboard-review"<?= $pending > 0 ? ' data-has-pending' : '' ?>>
            <div class="card-body">
                <h2 id="dashboard-review"><?= $escape($pendingLabel) ?> <span class="badge"><?= $pending ?></span></h2>
                <p><?= $escape($pending === 0 ? $emptyQueue : $reviewQueue) ?></p>
                <a class="btn" href="<?= fourcmsDashboardHref('validateimages.php?action=validateimages') ?>"><?= $escape($lang['nav_images_validate']) ?> <span aria-hidden="true">&rarr;</span></a>
            </div>
        </section>
        <section class="card fourcms-dashboard-inventory" aria-labelledby="dashboard-stats">
            <h2 id="dashboard-stats"><?= $escape($lang['headline_stats']) ?></h2>
            <dl class="fourcms-dashboard-counts">
                <?php foreach ([[$lang['categories'], count($cat_cache)], [$lang['images'], $images], [$lang['users'], $users]] as [$label, $count]): ?>
                    <div><dt><?= $escape($label) ?></dt><dd><?= $count ?></dd></div>
                <?php endforeach; ?>
            </dl>
            <h3><?= $escape($storageLabel) ?></h3>
            <dl class="fourcms-dashboard-storage">
                <div><dt><?= $escape($lang['media_directory']) ?></dt><dd><?= $escape($mediaSize) ?></dd></div>
                <div><dt><?= $escape($lang['thumb_directory']) ?></dt><dd><?= $escape($thumbnailSize) ?></dd></div>
                <div>
                    <dt><?= $escape($lang['database']) ?></dt>
                    <dd>
                        <?= $escape($databaseTotal) ?>
                        <?php if (!empty($databaseSize['4images'])): ?>
                            <small>4images · <?= $escape($size($databaseSize['4images'])) ?></small>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
        </section>
    </div>
    <?php if (!defined('USER_INTEGRATION')): ?>
        <?php
        [$members, $guests] = fourcmsDashboardOnlineRows();
        $online = sprintf($onlineFormat, count($members) + count($guests), count($members), count($guests));
        ?>
        <section class="card fourcms-dashboard-activity" aria-labelledby="dashboard-online">
            <div class="card-body">
                <h2 id="dashboard-online"><?= $escape($lang['headline_whosonline']) ?></h2>
                <p class="fourcms-dashboard-muted"><?= $escape($online) ?></p>
                <?php if ($members === [] && $guests === []): ?>
                    <p class="mb-0"><?= $escape($noSessions) ?></p>
                <?php else: ?>
                    <ul class="fourcms-dashboard-sessions">
                        <?php foreach (array_merge($members, $guests) as $session): ?>
                            <?php [$locationLabel, $route] = fourcmsDashboardLocation($session['location']) ?? [$unavailable, null]; ?>
                            <li>
                                <dl>
                                    <div>
                                        <dt><?= $escape($lang['field_username']) ?></dt>
                                        <dd>
                                            <?php if ($session['id'] != GUEST && empty($user_profile_link)): ?>
                                                <a href="<?= fourcmsDashboardHref('member.php?' . http_build_query([
                                                    'action' => 'showprofile', URL_USER_ID => (int) $session['id'],
                                                ]), true) ?>"><?= format_text($session['name'], 2) ?></a>
                                            <?php else: ?>
                                                <?= format_text($session['name'], 2) ?>
                                            <?php endif; ?>
                                            <?php if ($session['level'] == ADMIN): ?><small><?= $escape($administrator) ?></small><?php endif; ?>
                                            <?php if ($session['invisible']): ?><small><?= $escape($invisible) ?></small><?php endif; ?>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt><?= $escape($lang['field_lastaction']) ?></dt>
                                        <dd><time datetime="<?= gmdate('c', (int) $session['last_activity']) ?>"><?= $escape(format_date($config['date_format'] . ' ' . $config['time_format'], $session['last_activity'])) ?></time></dd>
                                    </div>
                                    <div>
                                        <dt><?= $escape($pageLabel) ?></dt>
                                        <dd>
                                            <?php if ($session['location'] === 'Control Panel'): ?>
                                                <?= $escape(fourcmsAdminLabels()[1]) ?>
                                            <?php elseif ($route !== null): ?>
                                                <a href="<?= fourcmsDashboardHref($route, true) ?>"><?= $escape($locationLabel) ?></a>
                                            <?php else: ?>
                                                <?= $escape($locationLabel) ?>
                                            <?php endif; ?>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt><?= $escape($lang['field_ip']) ?></dt>
                                        <dd>
                                            <?php if ($session['id'] != GUEST && filter_var($session['ip'], FILTER_VALIDATE_IP)): ?>
                                                <a href="https://apps.db.ripe.net/db-web-ui/query?searchtext=<?= rawurlencode($session['ip']) ?>" rel="noopener noreferrer" target="_blank"><?= $escape($session['ip']) ?></a>
                                            <?php else: ?>
                                                <?= $escape($session['ip']) ?>
                                            <?php endif; ?>
                                        </dd>
                                    </div>
                                </dl>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
    <section class="card fourcms-dashboard-reports" aria-labelledby="dashboard-rankings">
        <h2 id="dashboard-rankings"><?= $escape($rankingsLabel) ?></h2>
        <div class="fourcms-dashboard-rankings">
            <?php foreach ($rankings as [$title, $total, $rows]): ?>
                <div class="fourcms-dashboard-ranking">
                    <h3><?= $escape($title) ?></h3>
                    <?php if ($total !== null): ?><p class="fourcms-dashboard-muted"><?= $escape($lang['homestats_total'] . ' ' . $total) ?></p><?php endif; ?>
                    <?php if ($rows === []): ?>
                        <p class="fourcms-dashboard-muted mb-0"><?= $escape($lang['no_search_results']) ?></p>
                    <?php else: ?>
                        <?php $best = (float) $rows[0]['score']; ?>
                        <ol class="fourcms-dashboard-ranked">
                            <?php foreach ($rows as $row): ?>
                                <li>
                                    <div>
                                        <a href="<?= fourcmsDashboardHref($row['route'], true) ?>"><?= format_text($row['name'], 2) ?></a>
                                        <data value="<?= $escape((string) $row['score']) ?>"><?= $escape((string) $row['score']) ?></data>
                                    </div>
                                    <meter aria-hidden="true" min="0" max="<?= $best > 0 ? $best : 1 ?>" value="<?= max(0.0, (float) $row['score']) ?>"></meter>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<?php
}
