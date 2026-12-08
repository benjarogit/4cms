<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/fourcms-admin-settings.php';
require_once ROOT_PATH . 'includes/fourcms-product.php';

function fourcmsAdminEscape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fourcmsAdminActiveFilters(array $links): void
{
    global $site_sess;
    if ($links === []) {
        return;
    }
    [$label, $remove] = match (fourcmsAdminLabels()[0]) {
        'de' => ['Aktive Filter', '%s entfernen'],
        'es' => ['Filtros activos', 'Quitar %s'],
        default => ['Active filters', 'Remove %s'],
    };
    $escape = 'fourcmsAdminEscape';
    ?>
    <ul class="fourcms-admin-active-filters" role="list" aria-label="<?= $escape($label) ?>">
        <?php foreach ($links as [$caption, $route]): ?>
            <li><a href="<?= $escape($site_sess->url($route, '&')) ?>"
                aria-label="<?= $escape(sprintf($remove, $caption)) ?>" title="<?= $escape($caption) ?>">
                <span><?= $escape($caption) ?></span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" aria-hidden="true" focusable="false"><path d="m7 7 10 10M17 7 7 17"/></svg>
            </a></li>
        <?php endforeach; ?>
    </ul>
    <?php
}

function fourcmsAdminMediaPending(): void
{
    $message = match (fourcmsAdminLabels()[0]) {
        'de' => 'Anfrage gesendet. Bei einem Abbruch öffne das Werkzeug erneut und prüfe das Ergebnis vor einem neuen Versuch.',
        'es' => 'Solicitud enviada. Si se interrumpe, vuelve a abrir la herramienta y comprueba el resultado antes de reintentar.',
        default => 'Request submitted. If interrupted, reopen the tool and check the result before retrying.',
    };
    echo '<span class="text-secondary" role="status" data-fourcms-media-pending="' . fourcmsAdminEscape($message) . '"></span>';
}

function fourcmsAdminKeywordAssets(): string
{
    global $site_sess;

    $base = fourcmsAdminEscape(ROOT_PATH . 'templates/fourcms-keywords');
    $shared = fourcmsAdminEscape(ROOT_PATH . 'templates/fourcms-snackbar');
    $suggestionRoute = fourcmsAdminEscape($site_sess->url(ROOT_PATH . 'admin/images.php', '&'));
    return '<meta name="fourcms-tag-suggestions" content="' . $suggestionRoute . '">'
        . '<link rel="stylesheet" href="' . $base . '.css?v=9d5a9ff7d951"><script defer src="' . $base . '.js?v=8c5b0a628d31"></script>'
        . '<link rel="stylesheet" href="' . $shared . '.css?v=17cb1b5100ed"><script defer src="' . $shared . '.js?v=075fe8f707aa"></script>';
}

function fourcmsAdminLabels(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => ['de', 'Verwaltung', 'Übersicht', 'Menü', 'Darstellung', 'Plugins', 'Zum Inhalt', 'Galerie', 'System', 'Hell', 'Dunkel', 'Systemwerkzeuge', 'Mediathek', 'Moderation', 'Wartung', 'Boxen',
            'Inhalte', 'Anpassung', 'Pages', 'Sprachen'],
        'spanish' => ['es', 'Administración', 'Resumen', 'Menú', 'Apariencia', 'Complementos', 'Ir al contenido', 'Galería', 'Sistema', 'Claro', 'Oscuro', 'Herramientas del sistema', 'Biblioteca', 'Moderación', 'Mantenimiento', 'Cajas',
            'Contenido', 'Personalización', 'Pages', 'Idiomas'],
        default => ['en', 'Administration', 'Overview', 'Menu', 'Appearance', 'Plugins', 'Skip to content', 'Gallery', 'System', 'Light', 'Dark', 'System tools', 'Library', 'Moderation', 'Maintenance', 'Boxes',
            'Content', 'Customization', 'Pages', 'Languages'],
    };
}

function fourcmsAdminPlugins(): array
{
    $links = [];
    foreach (glob(__DIR__ . '/plugins/*.php') ?: [] as $file) {
        $name = basename($file);
        if (!is_link($file) && preg_match('/\A[A-Za-z0-9_-]+\.php\z/', $name)) {
            $lines = file($file);
            $title = is_array($lines) && preg_match('/PLUGIN_TITLE:(.+)/', $lines[0] ?? '', $match)
                ? trim($match[1]) : $name;
            $links[] = [$title, 'plugins/' . $name];
        }
    }
    return $links;
}

function fourcmsAdminGroups(): array
{
    global $lang, $setting_group;
    $settings = [];
    foreach (fourcmsSettingsNavigation() as $key => $label) {
        $settings[] = [$label, fourcmsSettingsUrl($key === 'general' ? null : $key), $key,
            $setting_group[count($settings) + 1] ?? $label];
    }
    $users = [
        [$lang['nav_users_edit'], 'users.php?action=modifyusers'],
        [$lang['nav_usergroups'], 'usergroups.php?action=modifygroups'],
    ];
    if (!defined('USER_INTEGRATION')) {
        $users[] = [$lang['nav_users_add'], 'users.php?action=addusers'];
        $users[] = [$lang['nav_users_email'], 'email.php?action=emailusers'];
    }

    $labels = fourcmsAdminLabels();
    $groups = [
        [$labels[12], [
            [$lang['nav_categories_edit'], 'categories.php?action=modifycats'],
            [$lang['nav_categories_add'], 'categories.php?action=addcat'],
            [$lang['nav_images_edit'], 'images.php?action=modifyimages'],
            [$lang['nav_images_add'], 'images.php?action=addimages'],
            [$lang['nav_images_check'], 'checkimages.php?action=checkimages'],
            [$lang['nav_images_thumbnailer'], 'thumbnailer.php?action=checkthumbnails'],
            [$lang['nav_images_resizer'], 'resizer.php?action=selectoptions'],
        ], 'images', [0 => $lang['nav_categories_main'], 2 => $lang['nav_images_main']]],
        [$lang['field_keywords'], [[$lang['field_keywords'], 'images.php?action=tags']], 'tags'],
        [$labels[13], [
            [$lang['nav_images_validate'], 'validateimages.php?action=validateimages'],
            [$lang['nav_comments_edit'], 'comments.php?action=modifycomments'],
        ], 'comments'],
        [$labels[16], [[$labels[18], 'pages.php']], 'pages'],
        [$labels[17], [[$labels[19], 'languages.php']], 'languages'],
        [$lang['nav_users_main'], $users, 'users'],
        [$lang['nav_general_settings'], [...$settings, [$labels[15], 'homeboxes.php']], 'settings'],
        [$labels[11], [
            [$labels[14], 'fourcms-admin-maintenance.php'],
            [$lang['nav_general_templates'], 'templates.php?action=modifytemplates'],
            [$lang['nav_general_backup'], 'backup.php?action=modifybackups'],
            [$lang['nav_general_stats'], 'stats.php?action=resetstats'],
            ['PHP', 'phpinfo.php'],
        ], 'system'],
    ];

    $plugins = fourcmsAdminPlugins();
    if ($plugins !== []) {
        $groups[] = [$labels[5], $plugins, 'plugins'];
    }
    return $groups;
}

function fourcmsAdminRoute(string $link, bool $allowIndex = true): string
{
    $link = html_entity_decode(stripslashes($link), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $parts = parse_url($link);
    if (!is_array($parts) || array_diff(array_keys($parts), ['path', 'query']) !== []) {
        return 'home.php';
    }
    $path = preg_replace('~\A(?:\./)?\.\./admin/|\A\./~', '', $parts['path'] ?? '');
    parse_str($parts['query'] ?? '', $query);
    if ($path === 'index.php' && $allowIndex) {
        $destination = $query['goto'] ?? $query['redirect'] ?? '';
        return is_string($destination) ? fourcmsAdminRoute($destination, false) : 'home.php';
    }

    $routes = [
        'home.php' => ['home'],
        'progress.php' => [''],
        'pages.php' => [''],
        'languages.php' => [''],
        'images.php' => ['editimage', 'removeimage'],
        'resizer.php' => ['selectoriginals'],
        'comments.php' => ['editcomment', 'removecomment'],
        'users.php' => ['edituser'],
        'usergroups.php' => ['editgroup', 'removegroup', 'edituser', 'editpermissions'],
    ];
    foreach (fourcmsAdminGroups() as [, $links]) {
        foreach ($links as [, $url]) {
            $entry = parse_url($url);
            parse_str($entry['query'] ?? '', $parameters);
            $routes[$entry['path']][] = $parameters['action'] ?? '';
        }
    }
    $action = $query['action'] ?? '';
    if (!isset($routes[$path]) || !is_string($action)) {
        return 'home.php';
    }
    if ($path === 'settings.php' && $action === '') {
        $action = 'modifysettings';
    }
    if (!in_array($action, $routes[$path], true)) {
        return $action === '' ? $path : 'home.php';
    }

    $safe = ['action' => $action];
    foreach (['cat_id', 'image_id', 'comment_id', 'user_id', 'activation', 'group_id'] as $name) {
        if (is_string($query[$name] ?? null) && preg_match('/\A[0-9]{1,10}\z/', $query[$name])) {
            $safe[$name] = $query[$name];
        }
    }
    if ($path === 'settings.php' && is_string($query['section'] ?? null) && isset(fourcmsSettingsNavigation()[$query['section']])) {
        $safe['section'] = $query['section'];
    }
    return $path . ($action === '' ? '' : '?' . http_build_query($safe, '', '&', PHP_QUERY_RFC3986));
}

function fourcmsAdminScript(): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $file = basename($script);
    return basename(dirname($script)) === 'plugins' ? 'plugins/' . $file : $file;
}

function fourcmsAdminIcon(string $name): void
{
    $paths = match ($name) {
        'overview' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M11 9v11"/>',
        'images' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8" cy="9" r="1.25"/><path d="m4 17 5-4 3 2 4-5 5 5"/>',
        'tags' => '<path d="M20 13 13 20 4 11V4h7z"/><circle cx="8.5" cy="8.5" r="1"/>',
        'comments' => '<path d="M21 5v11H10l-5 4v-4H3V5zM7 9h10M7 12h7"/>',
        'pages' => '<path d="M6 3h8l4 4v14H6zM14 3v5h5M9 12h6M9 16h6"/>',
        'languages' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/>',
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-1a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v1M16 5a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5v1"/>',
        'settings' => '<path d="M4 6h6m4 0h6M4 12h10m4 0h2M4 18h3m4 0h9M10 4v4m4 2v4m-7 2v4"/>',
        'system' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m7 9 3 3-3 3m6 0h4"/>',
        'plugins' => '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/><path d="M17 4v6m-3-3h6"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    };
    echo '<svg class="fourcms-acp-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">', $paths, '</svg>';
}

/** @param array{title: string, parents?: list<array{string, string}>, parentLabel?: string, parentRoute?: string}|null $page */
function fourcmsAdminOpen(?array $page = null): void
{
    global $action, $lang, $site_sess, $user_info, $fourcmsSettingsPost, $csrf_protection_enable, $csrf_protection_backend;

    [$locale, $admin, $overview, $menu, $appearance, , $skip, $galleryLabel, $system, $light, $dark] = fourcmsAdminLabels();
    $breadcrumb = match ($locale) {
        'de' => 'Navigationspfad',
        'es' => 'Ruta de navegación',
        default => 'Breadcrumb',
    };
    $escape = 'fourcmsAdminEscape';
    $signedIn = ($user_info['user_level'] ?? null) == ADMIN && !defined('FOURCMS_ACP_SIGNIN');
    $current = fourcmsAdminScript();
    $groups = $signedIn ? fourcmsAdminGroups() : [];
    $settingsKey = null;
    if ($current === 'settings.php') {
        $input = ($action ?? '') === 'updatesettings' ? ($fourcmsSettingsPost['settings_section'] ?? null) : ($_GET['section'] ?? null);
        $settingsKey = is_string($input) && isset(fourcmsSettingsNavigation()[$input]) ? $input : 'general';
    }
    $currentGroup = '';
    $currentSection = '';
    $currentLabel = $overview;
    $currentRoute = '';
    $exactRoute = false;
    foreach ($groups as [$group, $links, $section]) {
        foreach ($links as $link) {
            [$label, $url] = $link;
            if (parse_url($url, PHP_URL_PATH) === $current) {
                if ($section === 'settings' && $link[2] !== $settingsKey) {
                    continue;
                }
                parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $parameters);
                $exactRoute = $section === 'settings' || ($parameters['action'] ?? '') === ($action ?? '');
                if ($currentRoute !== '' && !$exactRoute) {
                    continue;
                }
                $currentGroup = $group;
                $currentSection = $section;
                $currentLabel = $link[3] ?? $label;
                $currentRoute = $url;
                if ($exactRoute) {
                    break 2;
                }
            }
        }
    }
    $home = $escape($site_sess->url(ROOT_PATH . 'admin/home.php', '&'));
    $gallery = $escape($site_sess->url(ROOT_PATH . 'index.php', '&'));
    $title = $page['title'] ?? $currentLabel;
    $parents = $page['parents'] ?? (isset($page['parentLabel'], $page['parentRoute'])
        ? [[$page['parentLabel'], $page['parentRoute']]] : []);
    ?>
<a class="fourcms-acp-skip" href="#acp-content"><?= $escape($skip) ?></a>
<div class="fourcms-acp<?= $signedIn ? '' : ' fourcms-acp-guest' ?>">
    <header class="fourcms-acp-top">
        <a class="fourcms-acp-brand" href="<?= $signedIn ? $home : $gallery ?>">
            <svg class="fourcms-acp-brand-mark" width="34" height="34" viewBox="0 0 36 36" aria-hidden="true" focusable="false">
                <rect x="1" y="1" width="34" height="34" rx="8" fill="currentColor" opacity=".12"/>
                <path d="M9 14V9h5M22 9h5v5M27 22v5h-5M14 27H9v-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <rect x="13" y="13" width="10" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="2"/>
                <circle cx="18" cy="18" r="2.4" fill="currentColor"/>
            </svg>
            <span><strong>4cms</strong><small><?= $escape($admin) ?></small></span>
        </a>
        <div class="fourcms-acp-tools">
            <a class="btn btn-ghost-secondary" href="<?= $gallery ?>"><?= $escape($galleryLabel) ?></a>
            <label class="fourcms-acp-theme" data-acp-theme-control hidden>
                <span class="fourcms-acp-theme-label"><?= $escape($appearance) ?></span>
                <select class="form-select" data-acp-theme>
                    <option value="system"><?= $escape($system) ?></option>
                    <option value="light"><?= $escape($light) ?></option>
                    <option value="dark"><?= $escape($dark) ?></option>
                </select>
            </label>
            <?php if ($signedIn): ?>
                <form method="post" action="<?= $escape($site_sess->url(ROOT_PATH . 'admin/index.php', '&')) ?>">
                    <?php if (!$csrf_protection_enable || !$csrf_protection_backend) { echo csrf_form_input(); } ?>
                    <button class="btn btn-ghost-secondary" type="submit" name="logout" value="1"><?= $escape($lang['logout'] ?? 'Sign out') ?></button>
                </form>
            <?php endif; ?>
        </div>
    </header>
    <?php if ($signedIn): ?>
        <details class="fourcms-acp-sidebar" open>
            <summary class="fourcms-acp-menu">
                <?php fourcmsAdminIcon('menu'); ?>
                <span><?= $escape($menu) ?></span>
                <span class="fourcms-acp-menu-context"><?= $escape($currentGroup !== '' ? $currentGroup : $overview) ?></span>
            </summary>
            <nav aria-label="<?= $escape($admin) ?>">
                <a class="fourcms-acp-link fourcms-acp-overview" href="<?= $home ?>"<?= $current === 'home.php' ? ' aria-current="page"' : '' ?>>
                    <?php fourcmsAdminIcon('overview'); ?>
                    <span><?= $escape($overview) ?></span>
                </a>
                <?php foreach ($groups as $entry): ?>
                    <?php
                    [$group, $links, $section] = $entry;
                    $subheadings = $entry[3] ?? [];
                    $activeSection = $section === $currentSection;
                    ?>
                    <?php if ($section === 'tags'): ?>
                        <a class="fourcms-acp-link fourcms-acp-overview" href="<?= $escape($site_sess->url(ROOT_PATH . 'admin/' . $links[0][1], '&')) ?>"<?= $activeSection ? ' aria-current="page"' : '' ?>>
                            <?php fourcmsAdminIcon('tags'); ?>
                            <span><?= $escape($group) ?></span>
                        </a>
                        <?php continue; ?>
                    <?php endif; ?>
                    <details name="fourcms-acp-navigation" class="fourcms-acp-group<?= $activeSection ? ' fourcms-acp-group-active' : '' ?>"<?= $activeSection ? ' open' : '' ?>>
                        <summary<?= $activeSection ? ' aria-current="true"' : '' ?>>
                            <?php fourcmsAdminIcon($section); ?>
                            <span><?= $escape($group) ?></span>
                        </summary>
                        <div class="fourcms-acp-group-links">
                            <?php foreach ($links as $index => [$label, $path]): ?>
                                <?php if (isset($subheadings[$index])): ?>
                                    <p class="fourcms-acp-subheading"><?= $escape($subheadings[$index]) ?></p>
                                <?php endif; ?>
                                <a class="fourcms-acp-link" href="<?= $escape($site_sess->url(ROOT_PATH . 'admin/' . $path, '&')) ?>"<?= $path === $currentRoute ? ($exactRoute ? ' aria-current="page"' : ' aria-current="location"') : '' ?>><?= $escape($label) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
            </nav>
        </details>
    <?php endif; ?>
    <main id="acp-content" class="fourcms-acp-main" tabindex="-1">
        <?php if ($signedIn): ?>
            <header class="fourcms-acp-pagehead">
                <?php if ($currentGroup !== ''): ?>
                    <nav class="fourcms-acp-trail" aria-label="<?= $escape($breadcrumb) ?>">
                        <ol role="list">
                            <li><a href="<?= $home ?>"><?= $escape($overview) ?></a></li>
                            <?php if ($currentSection !== 'tags' && ($page !== null || $currentGroup !== $title)): ?>
                                <li><span><?= $escape($currentGroup) ?></span></li>
                            <?php endif; ?>
                            <?php foreach ($parents as [$label, $route]): ?>
                                <li><a href="<?= $escape($site_sess->url(ROOT_PATH . 'admin/' . $route, '&')) ?>"><?= $escape($label) ?></a></li>
                            <?php endforeach; ?>
                            <li><span aria-current="page"><?= $escape($title) ?></span></li>
                        </ol>
                    </nav>
                <?php endif; ?>
                <h1 class="fourcms-acp-title"><?= $escape($title) ?></h1>
            </header>
        <?php endif; ?>
<?php
}

function fourcmsAdminClose(): void
{
    global $config;
    ?>
    </main>
    <footer class="fourcms-acp-footer">
        <div>
            <span><strong>4cms</strong> · <?= fourcmsAdminEscape(fourcmsBuildLabel($config['language_dir'] ?? '')) ?></span>
            <div><?= fourcmsAdminEscape(fourcmsCopyrightNotice()) ?></div>
        </div>
        <span>4cms · 4images <?= fourcmsAdminEscape(SCRIPT_VERSION) ?></span>
    </footer>
</div>
<?php
}
