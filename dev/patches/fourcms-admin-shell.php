<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsAdminEscape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fourcmsAdminLabels(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => ['de', 'Verwaltung', 'Übersicht', 'Menü', 'Dunkles Design', 'Plugins', 'Zum Inhalt', 'Galerie'],
        'spanish' => ['es', 'Administración', 'Resumen', 'Menú', 'Modo oscuro', 'Complementos', 'Ir al contenido', 'Galería'],
        default => ['en', 'Administration', 'Overview', 'Menu', 'Dark mode', 'Plugins', 'Skip to content', 'Gallery'],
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
    global $lang;
    $groups = [
        [$lang['nav_categories_main'], [
            [$lang['nav_categories_edit'], 'categories.php?action=modifycats'],
            [$lang['nav_categories_add'], 'categories.php?action=addcat'],
        ]],
        [$lang['nav_images_main'], [
            [$lang['nav_images_edit'], 'images.php?action=modifyimages'],
            [$lang['nav_images_add'], 'images.php?action=addimages'],
            [$lang['nav_images_validate'], 'validateimages.php?action=validateimages'],
            [$lang['nav_images_check'], 'checkimages.php?action=checkimages'],
            [$lang['nav_images_thumbnailer'], 'thumbnailer.php?action=checkthumbnails'],
            [$lang['nav_images_resizer'], 'resizer.php?action=selectoptions'],
        ]],
        [$lang['nav_comments_main'], [
            [$lang['nav_comments_edit'], 'comments.php?action=modifycomments'],
        ]],
        [$lang['nav_users_main'], [
            [$lang['nav_users_edit'], 'users.php?action=modifyusers'],
            [$lang['nav_usergroups'], 'usergroups.php?action=modifygroups'],
        ]],
        [$lang['nav_general_main'], [
            [$lang['nav_general_settings'], 'settings.php?action=modifysettings'],
            [$lang['nav_general_templates'], 'templates.php?action=modifytemplates'],
            [$lang['nav_general_backup'], 'backup.php?action=modifybackups'],
            [$lang['nav_general_stats'], 'stats.php?action=resetstats'],
            ['PHP', 'phpinfo.php'],
        ]],
    ];

    if (!defined('USER_INTEGRATION')) {
        $groups[3][1][] = [$lang['nav_users_add'], 'users.php?action=addusers'];
        $groups[3][1][] = [$lang['nav_users_email'], 'email.php?action=emailusers'];
    }
    $plugins = fourcmsAdminPlugins();
    if ($plugins !== []) {
        $groups[] = [fourcmsAdminLabels()[5], $plugins];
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
        'images.php' => ['editimage', 'removeimage'],
        'comments.php' => ['editcomment', 'removecomment'],
        'users.php' => ['edituser'],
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
    if (!in_array($action, $routes[$path], true)) {
        return $action === '' ? $path : 'home.php';
    }

    $safe = ['action' => $action];
    foreach (['cat_id', 'image_id', 'comment_id', 'user_id', 'activation'] as $name) {
        if (is_string($query[$name] ?? null) && preg_match('/\A[0-9]{1,10}\z/', $query[$name])) {
            $safe[$name] = $query[$name];
        }
    }
    return $path . ($action === '' ? '' : '?' . http_build_query($safe, '', '&', PHP_QUERY_RFC3986));
}

function fourcmsAdminScript(): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $file = basename($script);
    return basename(dirname($script)) === 'plugins' ? 'plugins/' . $file : $file;
}

function fourcmsAdminOpen(): void
{
    global $action, $lang, $site_sess, $user_info;

    [, $admin, $overview, $menu, $appearance, , $skip, $galleryLabel] = fourcmsAdminLabels();
    $escape = 'fourcmsAdminEscape';
    $signedIn = ($user_info['user_level'] ?? null) == ADMIN && !defined('FOURCMS_ACP_SIGNIN');
    $current = fourcmsAdminScript();
    $groups = $signedIn ? fourcmsAdminGroups() : [];
    $currentGroup = '';
    $currentLabel = $overview;
    $currentRoute = '';
    $exactRoute = false;
    foreach ($groups as [$group, $links]) {
        foreach ($links as [$label, $url]) {
            if (parse_url($url, PHP_URL_PATH) === $current) {
                parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $parameters);
                $exactRoute = ($parameters['action'] ?? '') === ($action ?? '');
                if ($currentRoute !== '' && !$exactRoute) {
                    continue;
                }
                $currentGroup = $group;
                $currentLabel = $label;
                $currentRoute = $url;
                if ($exactRoute) {
                    break 2;
                }
            }
        }
        if ($currentGroup !== '') {
            break;
        }
    }
    $home = $escape($site_sess->url(ROOT_PATH . 'admin/home.php', '&'));
    $gallery = $escape($site_sess->url(ROOT_PATH . 'index.php', '&'));
    ?>
<a class="fourcms-acp-skip" href="#acp-content"><?= $escape($skip) ?></a>
<div class="fourcms-acp<?= $signedIn ? '' : ' fourcms-acp-guest' ?>">
    <header class="fourcms-acp-top">
        <a class="fourcms-acp-brand" href="<?= $signedIn ? $home : $gallery ?>">
            <span class="fourcms-acp-mark" aria-hidden="true">4</span>
            <span><strong>4images</strong><small><?= $escape($admin) ?></small></span>
        </a>
        <div class="fourcms-acp-tools">
            <a class="btn btn-ghost-secondary" href="<?= $gallery ?>"><?= $escape($galleryLabel) ?></a>
            <button type="button" class="btn btn-ghost-secondary" data-acp-theme aria-pressed="false" hidden><?= $escape($appearance) ?></button>
            <?php if ($signedIn): ?>
                <form method="post" action="<?= $escape($site_sess->url(ROOT_PATH . 'admin/index.php', '&')) ?>">
                    <button class="btn btn-ghost-secondary" type="submit" name="logout" value="1"><?= $escape($lang['logout'] ?? 'Sign out') ?></button>
                </form>
            <?php endif; ?>
        </div>
    </header>
    <?php if ($signedIn): ?>
        <details class="fourcms-acp-sidebar" open>
            <summary><?= $escape($menu) ?></summary>
            <nav aria-label="<?= $escape($admin) ?>">
                <a class="fourcms-acp-link" href="<?= $home ?>"<?= $current === 'home.php' ? ' aria-current="page"' : '' ?>><?= $escape($overview) ?></a>
                <?php foreach ($groups as [$group, $links]): ?>
                    <div class="fourcms-acp-group">
                        <p><?= $escape($group) ?></p>
                        <?php foreach ($links as [$label, $path]): ?>
                            <a class="fourcms-acp-link" href="<?= $escape($site_sess->url(ROOT_PATH . 'admin/' . $path, '&')) ?>"<?= $path === $currentRoute ? ($exactRoute ? ' aria-current="page"' : ' aria-current="location"') : '' ?>><?= $escape($label) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </nav>
        </details>
    <?php endif; ?>
    <main id="acp-content" class="fourcms-acp-main" tabindex="-1">
        <?php if ($signedIn): ?>
            <?php if ($currentGroup !== ''): ?>
                <ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= $home ?>"><?= $escape($overview) ?></a></li><li class="breadcrumb-item active" aria-current="page"><?= $escape($currentGroup) ?></li></ol>
            <?php endif; ?>
            <h1 class="fourcms-acp-title"><?= $escape($currentLabel) ?></h1>
        <?php endif; ?>
<?php
}

function fourcmsAdminClose(): void
{
    echo '</main><footer class="fourcms-acp-footer">4images ', fourcmsAdminEscape(SCRIPT_VERSION), '</footer></div>';
}
