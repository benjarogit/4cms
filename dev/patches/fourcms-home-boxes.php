<?php

function fourcmsHomeBoxTable(): string
{
    global $table_prefix;
    return ($table_prefix ?? '4images_') . 'fourcms_home_boxes';
}

function fourcmsHomeBoxQuery(string $sql, array $params = []): mysqli_result|bool
{
    global $site_db;
    $result = $site_db->connection->execute_query($sql, $params);
    if ($result === false) {
        throw new RuntimeException('Home box query failed.');
    }
    return $result;
}

function fourcmsHomeBoxSchema(): void
{
    global $config;
    static $ready = false;
    if ($ready || (($config['fourcms_home_boxes'] ?? '') === '1')) {
        $ready = true;
        return;
    }
    fourcmsHomeBoxQuery('CREATE TABLE IF NOT EXISTS ' . fourcmsHomeBoxTable() . ' ('
        . 'box_id INT UNSIGNED NOT NULL AUTO_INCREMENT,'
        . 'box_name VARCHAR(190) NOT NULL,'
        . 'box_controller VARCHAR(40) NOT NULL DEFAULT \'selected\','
        . 'box_position TINYINT UNSIGNED NOT NULL DEFAULT 2,'
        . 'box_order INT UNSIGNED NOT NULL DEFAULT 10,'
        . 'box_disabled TINYINT(1) NOT NULL DEFAULT 0,'
        . 'box_categories TEXT NOT NULL,'
        . 'box_limit SMALLINT UNSIGNED NOT NULL DEFAULT 8,'
        . 'PRIMARY KEY (box_id)) DEFAULT CHARSET=utf8mb4');
    $legacy = fourcmsHomeBoxQuery('SELECT setting_name, setting_value FROM ' . SETTINGS_TABLE
        . " WHERE setting_name IN ('home_box_title','home_box_categories','home_box_order')");
    $values = [];
    while ($row = $legacy->fetch_row()) {
        $values[$row[0]] = (string) $row[1];
    }
    $boxCount = (int) (fourcmsHomeBoxQuery('SELECT COUNT(*) FROM ' . fourcmsHomeBoxTable())->fetch_row()[0] ?? 0);
    if ($boxCount === 0 && ($values['home_box_categories'] ?? '') !== '') {
        $position = max(1, min(5, (int) ($values['home_box_order'] ?? 0)));
        $name = trim((string) ($values['home_box_title'] ?? ''));
        if ($name === '') {
            $name = match ($config['language_dir'] ?? '') {
                'deutsch' => 'Bilder aus ausgewählten Kategorien',
                'spanish' => 'Imágenes de categorías seleccionadas',
                default => 'Images from selected categories',
            };
        }
        fourcmsHomeBoxQuery('INSERT INTO ' . fourcmsHomeBoxTable()
            . ' (box_name, box_controller, box_position, box_order, box_disabled, box_categories, box_limit)'
            . ' VALUES (?, ?, ?, 10, ?, ?, 8)', [$name, 'selected', $position, 0,
                $values['home_box_categories']]);
    } elseif ($boxCount === 0) {
        $types = fourcmsHomeBoxTypeLabels((string) ($config['language_dir'] ?? ''));
        foreach ([['popular', 2, 10, 0], ['latest', 3, 10, 0], ['categories', 4, 10, 0],
            ['slider', 1, 10, 1], ['random', 2, 20, 1], ['account', 5, 10, 1]] as [$type, $position, $order, $disabled]) {
            fourcmsHomeBoxQuery('INSERT INTO ' . fourcmsHomeBoxTable()
                . ' (box_name, box_controller, box_position, box_order, box_disabled, box_categories, box_limit)'
                . ' VALUES (?, ?, ?, ?, ?, \'\', 8)', [$types[$type], $type, $position, $order, $disabled]);
        }
    }
    fourcmsHomeBoxQuery('INSERT INTO ' . SETTINGS_TABLE . " (setting_name, setting_value) VALUES ('fourcms_home_boxes','1')"
        . ' ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    fourcmsHomeBoxClearCache();
    $ready = true;
}

function fourcmsHomeBoxClearCache(): void
{
    $directory = defined('CACHE_PATH') ? CACHE_PATH : ROOT_PATH . 'cache/';
    foreach (glob(rtrim($directory, '/') . '/*') ?: [] as $file) {
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

function fourcmsHomeBoxes(bool $enabledOnly = true): array
{
    fourcmsHomeBoxSchema();
    $sql = 'SELECT * FROM ' . fourcmsHomeBoxTable() . ($enabledOnly ? ' WHERE box_disabled = 0' : '')
        . ' ORDER BY box_position, box_order, box_id';
    return fourcmsHomeBoxQuery($sql)->fetch_all(MYSQLI_ASSOC);
}

function fourcmsHomeBoxCategories(string $value): array
{
    $ids = [];
    foreach (explode(',', $value) as $id) {
        if (preg_match('/\A[1-9][0-9]{0,9}\z/', trim($id)) === 1) {
            $ids[] = (int) $id;
        }
    }
    return array_values(array_unique($ids));
}

function fourcmsHomeBoxCategoryChoices(): array
{
    $result = fourcmsHomeBoxQuery('SELECT cat_id, cat_name, cat_parent_id FROM ' . CATEGORIES_TABLE
        . ' ORDER BY cat_order, cat_name');
    $rows = [];
    while ($row = $result->fetch_row()) {
        $rows[(int) $row[0]] = [(string) $row[1], (int) $row[2]];
    }
    $choices = [];
    $walk = static function (int $parent, int $depth) use (&$walk, &$choices, $rows): void {
        if ($depth > 8) {
            return;
        }
        foreach ($rows as $id => $row) {
            if ($row[1] === $parent) {
                $choices[$id] = ($depth === 0 ? '' : str_repeat('› ', $depth)) . $row[0];
                $walk($id, $depth + 1);
            }
        }
    };
    $walk(0, 0);
    return $choices;
}

function fourcmsHomeBoxTitle(array $box, string $language): string
{
    $title = trim((string) ($box['box_name'] ?? ''));
    if ($title !== '') {
        return $title;
    }
    return match ($language) {
        'deutsch' => 'Bilder aus ausgewählten Kategorien',
        'spanish' => 'Imágenes de categorías seleccionadas',
        default => 'Images from selected categories',
    };
}

function fourcmsHomeBoxTypeLabels(string $language): array
{
    return match ($language) {
        'deutsch' => ['slider' => 'Slider (neueste Bilder)', 'latest' => 'Neue Bilder',
            'popular' => 'Top-Bilder', 'random' => 'Zufälliges Bild', 'categories' => 'Kategorien',
            'account' => 'Konto (Anmeldung oder Benutzermenü)',
            'selected' => 'Bilder aus ausgewählten Kategorien'],
        'spanish' => ['slider' => 'Carrusel (imágenes nuevas)', 'latest' => 'Imágenes nuevas',
            'popular' => 'Más vistas', 'random' => 'Imagen aleatoria', 'categories' => 'Categorías',
            'account' => 'Cuenta (acceso o menú de usuario)',
            'selected' => 'Imágenes de categorías seleccionadas'],
        default => ['slider' => 'Slider (newest images)', 'latest' => 'New images',
            'popular' => 'Top images', 'random' => 'Random image', 'categories' => 'Categories',
            'account' => 'Account (sign-in or user menu)',
            'selected' => 'Images from selected categories'],
    };
}

function fourcmsHomeBoxTypeShortLabels(string $language): array
{
    return match ($language) {
        'deutsch' => ['slider' => 'Slider', 'latest' => 'Neue Bilder', 'popular' => 'Top-Bilder',
            'random' => 'Zufall', 'categories' => 'Kategorien', 'account' => 'Konto', 'selected' => 'Auswahl'],
        'spanish' => ['slider' => 'Carrusel', 'latest' => 'Nuevas', 'popular' => 'Más vistas',
            'random' => 'Aleatoria', 'categories' => 'Categorías', 'account' => 'Cuenta', 'selected' => 'Selección'],
        default => ['slider' => 'Slider', 'latest' => 'New images', 'popular' => 'Top images',
            'random' => 'Random', 'categories' => 'Categories', 'account' => 'Account', 'selected' => 'Selection'],
    };
}

function fourcmsHomeBoxImages(array $ids, int $limit, string $order = 'newest'): string
{
    global $site_db;
    if (!isset($site_db) || !is_object($site_db)) {
        return '';
    }
    $where = 'i.image_active = 1'
        . ' AND i.cat_id NOT IN (' . get_auth_cat_sql('auth_viewcat', 'NOTIN') . ')'
        . ' AND i.cat_id NOT IN (' . get_auth_cat_sql('auth_viewimage', 'NOTIN') . ')';
    if ($ids !== []) {
        $where .= ' AND i.cat_id IN (' . implode(',', $ids) . ')';
    }
    $orderBy = match ($order) {
        'random' => 'RAND()',
        'hits' => 'i.image_hits DESC, i.image_name ASC, i.image_id ASC',
        default => 'i.image_date DESC, i.image_id DESC',
    };
    $sql = 'SELECT i.*, c.cat_name, c.cat_parent_id, u.user_name FROM ' . IMAGES_TABLE . ' i'
        . ' INNER JOIN ' . CATEGORIES_TABLE . ' c ON c.cat_id = i.cat_id'
        . ' LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = i.user_id'
        . ' WHERE ' . $where . ' ORDER BY ' . $orderBy . ' LIMIT ' . $limit;
    try {
        $result = $site_db->query($sql);
    } catch (Throwable) {
        return '';
    }
    $items = '';
    while ($image = $site_db->fetch_array($result)) {
        show_image($image, '', 1, 0, '&amp;from_home=box', 'box');
        $items .= '<li>' . $GLOBALS['site_template']->parse_template('thumbnail_bit') . '</li>';
    }
    return $items;
}

function fourcmsHomeBoxHtml(array $box, array $lang, array $config): string
{
    global $site_sess, $user_info, $table_prefix;
    $e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $language = (string) ($config['language_dir'] ?? '');
    $type = (string) ($box['box_controller'] ?? 'selected');
    $ids = fourcmsHomeBoxCategories((string) ($box['box_categories'] ?? ''));
    $limit = max(1, min(24, (int) ($box['box_limit'] ?? 8)));
    $items = '';
    $className = '';
    $link = '';
    $linkLabel = '';
    if ($type === 'selected' && $ids === []) {
        return '';
    }
    if (in_array($type, ['selected', 'latest', 'slider', 'random', 'popular'], true)) {
        $items = fourcmsHomeBoxImages($ids, $type === 'random' ? 1 : $limit, $type === 'random' ? 'random' : ($type === 'popular' ? 'hits' : 'newest'));
        if ($items === '') {
            return '';
        }
        if ($type === 'slider') {
            $className = ' fourcms-gallery-slider';
        }
    } elseif ($type === 'categories') {
        $items = (string) ($GLOBALS['site_template']->val_cache['categories'] ?? '');
        if ($items === '') {
            return '';
        }
    } elseif ($type === 'account') {
        $member = isset($user_info['user_level']) && (int) $user_info['user_level'] > USER_AWAITING;
        $links = [];
        if ($member) {
            $name = $e((string) ($user_info['user_name'] ?? ''));
            $links[] = '<a href="' . $e((string) $site_sess->url(ROOT_PATH . 'member.php?action=showprofile&' . URL_USER_ID . '=' . (int) $user_info['user_id'])) . '">' . $name . '</a>';
            $links[] = '<a href="' . $e((string) $site_sess->url(ROOT_PATH . 'lightbox.php')) . '">' . $e((string) ($lang['lightbox'] ?? 'Lightbox')) . '</a>';
            if ((int) $user_info['user_level'] === ADMIN) {
                $links[] = '<a href="' . $e((string) $site_sess->url(ROOT_PATH . 'admin/index.php')) . '">' . $e((string) ($lang['admin'] ?? 'Administration')) . '</a>';
            }
            $links[] = '<a href="' . $e((string) $site_sess->url(ROOT_PATH . 'logout.php')) . '">' . $e((string) ($lang['logout'] ?? 'Log out')) . '</a>';
        } else {
            $links[] = '<a href="' . $e((string) $site_sess->url(ROOT_PATH . 'login.php')) . '">' . $e((string) ($lang['login'] ?? 'Log in')) . '</a>';
            $links[] = '<a href="' . $e((string) $site_sess->url(ROOT_PATH . 'register.php')) . '">' . $e((string) ($lang['register'] ?? 'Register')) . '</a>';
        }
        $items = '<ul class="fourcms-box-links" role="list"><li>' . implode('</li><li>', $links) . '</li></ul>';
    } else {
        return '';
    }
    $anchor = 'fourcms-gallery-box-' . (int) $box['box_id'];
    $heading = $e(fourcmsHomeBoxTitle($box, $language));
    return '<section class="fourcms-gallery-section' . $className . '" aria-labelledby="' . $anchor . '">'
        . '<div class="fourcms-gallery-section-heading"><h2 id="' . $anchor . '" tabindex="-1">' . $heading . '</h2>'
        . ($link !== '' ? '<a href="' . $e($link) . '"><span class="fourcms-shelf-label">' . $linkLabel . '</span> <span aria-hidden="true">→</span></a>' : '')
        . '</div>' . (str_starts_with($items, '<ul') ? $items : '<ul class="fourcms-gallery-grid" role="list">' . $items . '</ul>')
        . '</section>';
}
