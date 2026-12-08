<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-category-policy.php';

function fourcmsCategoryPermissions(): array
{
    return [
        'auth_viewcat' => AUTH_ALL, 'auth_viewimage' => AUTH_ALL, 'auth_download' => AUTH_USER,
        'auth_upload' => AUTH_USER, 'auth_directupload' => AUTH_ADMIN, 'auth_vote' => AUTH_ALL,
        'auth_sendpostcard' => AUTH_ALL, 'auth_readcomment' => AUTH_ALL, 'auth_postcomment' => AUTH_USER,
    ];
}

function fourcmsCategoryCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'invalid' => 'Prüfe die markierten Angaben.',
            'position' => 'Wähle eine Position innerhalb der gewählten Oberkategorie.',
            'permission' => 'Wähle eine gültige Berechtigung.',
            'hits' => 'Gib eine gültige nichtnegative Zahl ein.',
            'missing' => 'Diese Kategorie ist nicht mehr verfügbar.',
            'method' => 'Diese Änderung muss über das Formular gesendet werden.',
            'csrf' => 'Die Sitzung konnte nicht bestätigt werden. Öffne das Formular erneut.',
            'busy' => 'Die Kategorieverwaltung ist gerade belegt. Versuche es erneut.',
            'failed' => 'Die Änderung konnte nicht gespeichert werden. Die bisherigen Werte wurden wiederhergestellt.',
            'uncertain' => 'Die Änderung konnte nicht vollständig geprüft werden. Prüfe Datenbank und Medien vor einem neuen Versuch.',
            'created' => 'Kategorie angelegt.', 'updated' => 'Kategorie gespeichert.',
            'ordered' => 'Reihenfolge gespeichert.', 'moved' => 'Kategorie verschoben.', 'unchanged' => 'Die Position blieb unverändert.',
            'invalid_move' => 'Wähle eine gültige Oberkategorie und Position.',
            'deleted' => 'Kategorie und zugehörige Inhalte gelöscht.',
            'cleanup' => 'Die Datensätze wurden gelöscht. Prüfe die für die Löschung bereitgestellten Medienordner.',
            'pending' => 'Entscheide zuerst über ausstehende Uploads in dieser Kategorie und ihren Unterkategorien.',
            'order_changed' => 'Die Baumstruktur oder eine Sichtbarkeitsregel hat sich geändert. Prüfe das Ziel erneut.',
            'stale' => 'Die Inhalte haben sich seit der Bestätigung geändert. Prüfe den Löschumfang erneut.',
            'storage' => 'Die Medienordner sind nicht verfügbar oder können nicht sicher geändert werden.',
            'untracked' => 'Die Medienordner enthalten nicht zugeordnete Dateien oder lassen sich nicht sicher prüfen.',
        ],
        'es' => [
            'invalid' => 'Revisa los campos marcados.', 'position' => 'Elige una posición dentro de la categoría superior.',
            'permission' => 'Elige un permiso válido.', 'hits' => 'Introduce un número no negativo.',
            'missing' => 'Esta categoría ya no está disponible.', 'method' => 'Envía este cambio desde el formulario.',
            'csrf' => 'No se pudo verificar la sesión. Abre otra vez el formulario.',
            'busy' => 'La administración de categorías está ocupada. Inténtalo de nuevo.',
            'failed' => 'No se pudo guardar el cambio. Se restauraron los valores anteriores.',
            'uncertain' => 'No se pudo verificar el cambio. Comprueba la base de datos y los archivos antes de reintentar.',
            'created' => 'Categoría creada.', 'updated' => 'Categoría guardada.',
            'ordered' => 'Orden guardado.', 'moved' => 'Categoría movida.', 'unchanged' => 'La posición no ha cambiado.',
            'invalid_move' => 'Elige una categoría superior y una posición válidas.',
            'deleted' => 'Categoría y contenido asociado eliminados.',
            'cleanup' => 'Se eliminaron los registros. Comprueba las carpetas de archivos preparadas para su eliminación.',
            'pending' => 'Revisa primero las subidas pendientes de esta categoría y sus subcategorías.',
            'order_changed' => 'Ha cambiado la estructura o una regla de visibilidad. Comprueba de nuevo el destino.',
            'stale' => 'El contenido ha cambiado. Revisa de nuevo qué se va a eliminar.',
            'storage' => 'Las carpetas de archivos no están disponibles o no se pueden cambiar de forma segura.',
            'untracked' => 'Las carpetas contienen archivos sin asociar o no se pueden verificar de forma segura.',
        ],
        default => [
            'invalid' => 'Review the marked fields.', 'position' => 'Choose a position within the selected parent category.',
            'permission' => 'Choose a valid permission.', 'hits' => 'Enter a valid non-negative count.',
            'missing' => 'This category is no longer available.', 'method' => 'Submit this change from the form.',
            'csrf' => 'The session could not be verified. Open the form again.',
            'busy' => 'Category administration is busy. Please try again.',
            'failed' => 'Could not save this change. The previous values were restored.',
            'uncertain' => 'The change could not be fully verified. Check the database and media before retrying.',
            'created' => 'Category created.', 'updated' => 'Category saved.',
            'ordered' => 'Order saved.', 'moved' => 'Category moved.', 'unchanged' => 'The position stayed the same.',
            'invalid_move' => 'Choose a valid parent category and position.',
            'deleted' => 'Category and associated content deleted.',
            'cleanup' => 'The records were deleted. Check the media directories staged for deletion.',
            'pending' => 'Review pending uploads in this category and its subcategories before deleting it.',
            'order_changed' => 'The hierarchy or a visibility rule changed. Review the destination again.',
            'stale' => 'The contents changed after confirmation. Review what will be deleted and confirm again.',
            'storage' => 'The media directories are unavailable or could not be changed safely.',
            'untracked' => 'The media directories contain unregistered files or could not be checked safely.',
        ],
    };
}

function fourcmsCategoryHref(string $route): string
{
    global $site_sess;
    return fourcmsAdminEscape($site_sess->url($route, '&'));
}

function fourcmsCategoryOutlineRoute(int $id = 0): string
{
    $route = 'categories.php?action=modifycats';
    return $id > 0 ? $route . '&opencat=' . $id . '#category-' . $id : $route;
}

function fourcmsCategoryHeader(?string $title = null, array $parents = [], int $returnId = 0): void
{
    global $lang;
    $page = $title === null ? [
        'title' => $lang['nav_categories_main'],
    ] : [
        'title' => $title,
        'parents' => [[$lang['nav_categories_edit'], fourcmsCategoryOutlineRoute($returnId)], ...$parents],
    ];
    show_admin_header('<link rel="stylesheet" href="' . ROOT_PATH . 'admin/fourcms-admin-categories.css?v=7f80a041e718">'
        . '<link rel="stylesheet" href="' . ROOT_PATH . 'admin/fourcms-admin-snackbar.css?v=a6af5c0c097f">'
        . '<script defer src="' . ROOT_PATH . 'admin/fourcms-admin-categories.js?v=8841b3f00c59"></script>', $page);
}

function fourcmsCategoryToken(): void
{
    global $csrf_protection_enable, $csrf_protection_backend;
    if (!$csrf_protection_enable || !$csrf_protection_backend) {
        echo csrf_form_input();
    }
}

function fourcmsCategoryFail(string $key, int $status): never
{
    global $lang;
    http_response_code($status);
    fourcmsCategoryHeader();
    echo '<div class="fourcms-categories"><p class="alert alert-danger" role="alert">',
        fourcmsAdminEscape(fourcmsCategoryCopy()[$key]), '</p><a class="btn btn-outline-secondary" href="',
        fourcmsCategoryHref('categories.php?action=modifycats'), '">',
        fourcmsAdminEscape($lang['back_overview']), '</a></div>';
    show_admin_footer();
    exit;
}

function fourcmsCategoryQuery(string $sql, array $parameters = []): mysqli_result|true
{
    global $site_db;
    $result = $site_db->connection->execute_query($sql, $parameters);
    if ($result === false) {
        throw new RuntimeException('Category query failed.');
    }
    return $result;
}

function fourcmsCategoryState(): array
{
    $rows = $children = [];
    $result = fourcmsCategoryQuery('SELECT * FROM ' . CATEGORIES_TABLE . ' ORDER BY cat_order, cat_name, cat_id');
    while ($row = $result->fetch_assoc()) {
        $id = (int) $row['cat_id'];
        $rows[$id] = $row;
        $children[(int) $row['cat_parent_id']][] = $id;
    }
    return [$rows, $children];
}

function fourcmsCategoryEditRevision(array $row, int $visibility): string
{
    $snapshot = array_intersect_key($row, [
        'cat_id' => 1,
        'cat_parent_id' => 1,
        'cat_order' => 1,
        'cat_name' => 1,
        'cat_description' => 1,
    ] + fourcmsCategoryPermissions());
    return hash('sha256', serialize([$snapshot, $visibility]));
}

function fourcmsCategoryEditConflict(array $input, array $rows, int $id, array $errors): bool
{
    $levels = fourcmsCategoryViewLevels($rows);
    if (($input['category_edit_revision'] ?? null) !== fourcmsCategoryEditRevision($rows[$id], $levels[$id])) {
        return true;
    }

    $parent = fourcmsCategoryId($input['cat_parent_id'] ?? null, true);
    $postedViews = $input['category_parent_views'] ?? null;
    $parentViews = is_string($postedViews) ? json_decode($postedViews, true) : null;
    $expected = is_array($parentViews) && $parent !== null ? ($parentViews[$parent] ?? null) : null;
    if ($expected === null && isset($errors['cat_parent_id'])) {
        return false;
    }
    return $expected !== ($parent === 0 ? AUTH_ALL : ($levels[$parent] ?? null)) || !is_int($expected);
}

// Match the two destination lists exactly. Do not include descendants or
// use public gallery counters, which omit inactive and unreviewed images.
function fourcmsCategoryInventory(array &$rows): int
{
    $awaiting = 0;
    // Read both sides of a review transfer in the same statement.
    $inventory = fourcmsCategoryQuery(
        'SELECT cat_id, COUNT(*) AS total, SUM(CASE WHEN image_active = 1 THEN 0 ELSE 1 END) AS inactive, 0 AS queued'
        . ' FROM ' . IMAGES_TABLE . ' GROUP BY cat_id'
        . ' UNION ALL SELECT cat_id, COUNT(*), 0, 1 FROM ' . IMAGES_TEMP_TABLE . ' GROUP BY cat_id'
    );
    while ($counts = $inventory->fetch_assoc()) {
        $id = (int) $counts['cat_id'];
        $queued = (int) $counts['queued'] === 1;
        if ($queued) {
            // The global review queue also includes unassigned uploads.
            $awaiting += (int) $counts['total'];
        }
        if (!isset($rows[$id])) {
            continue;
        }
        if ($queued) {
            $rows[$id]['pending_images'] = (int) $counts['total'];
        } else {
            $rows[$id]['num_images'] = (int) $counts['total'];
            $rows[$id]['inactive_images'] = (int) $counts['inactive'];
        }
    }
    return $awaiting;
}

function fourcmsCategoryBranch(array $children, int $id): array
{
    $queue = [$id];
    $seen = [];
    for ($index = 0; isset($queue[$index]); $index++) {
        $next = $queue[$index];
        if (!isset($seen[$next])) {
            $seen[$next] = true;
            foreach ($children[$next] ?? [] as $child) {
                $queue[] = $child;
            }
        }
    }
    return array_keys($seen);
}

function fourcmsCategoryId(mixed $value, bool $zero = false): ?int
{
    if (!is_string($value) || !preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/', $value)
        || (float) $value > 4294967295 || (!$zero && $value === '0')) {
        return null;
    }
    return (int) $value;
}

function fourcmsCategoryDefaults(array $rows, int $parent): array
{
    $permissions = fourcmsCategoryPermissions();
    if (isset($rows[$parent])) {
        $permissions = array_replace($permissions, array_intersect_key($rows[$parent], $permissions));
    }
    return [
        'cat_id' => 0, 'cat_name' => '', 'cat_description' => '',
        'cat_parent_id' => $parent, 'cat_hits' => 0, 'cat_position' => 'last',
    ] + $permissions;
}

function fourcmsCategoryDescription(string $text): string
{
    if ($text === '' || !str_contains($text, '<')) {
        return $text;
    }

    if (!class_exists(DOMDocument::class)) {
        return htmlspecialchars(strip_tags($text), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    $document = new DOMDocument('1.0', 'UTF-8');
    // Keep formatted copy, ignoring document declarations and all executable markup.
    $source = '<!doctype html><meta charset="UTF-8"><body>' . $text;
    if (!$document->loadHTML($source, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
        return htmlspecialchars(strip_tags($text), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    $body = $document->getElementsByTagName('body')->item(0);
    $serialize = static function (DOMNode $parent) use (&$serialize): string {
        $output = '';
        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMText) {
                $output .= htmlspecialchars($node->nodeValue, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
            } elseif ($node instanceof DOMElement) {
                $tag = strtolower($node->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template'], true)) {
                    continue;
                }
                $contents = $serialize($node);
                if ($tag === 'br') {
                    $output .= '<br>';
                } elseif (in_array($tag, ['p', 'div', 'span', 'strong', 'b', 'bold', 'i', 'em', 'u', 'h1', 'h2', 'h3', 'h4', 'h5',
                    'h6', 'ul', 'ol', 'li', 'a', 'blockquote', 'code'], true)) {
                    $href = trim($node->getAttribute('href'));
                    $url = parse_url($href);
                    $safe = $href !== '' && !preg_match('/[\\\\\x00-\x20\x7f]/', $href) && is_array($url)
                        && (isset($url['scheme'])
                            ? in_array(strtolower($url['scheme']), ['http', 'https', 'mailto'], true)
                            : !isset($url['host']) && !str_starts_with($href, '//'));
                    $attribute = $tag === 'a' && $safe ? ' href="' . fourcmsAdminEscape($href) . '"' : '';
                    $output .= '<' . $tag . $attribute . '>' . $contents . '</' . $tag . '>';
                } else {
                    $output .= $contents;
                }
            }
        }
        return $output;
    };
    return $body instanceof DOMNode ? $serialize($body) : '';
}

function fourcmsCategoryValues(array $input, array $rows, array $children, int $id): array
{
    global $lang;
    $copy = fourcmsCategoryCopy();
    $existing = $rows[$id] ?? null;
    $parent = fourcmsCategoryId($input['cat_parent_id'] ?? null, true);
    $fallback = $existing ?? fourcmsCategoryDefaults($rows, $parent ?? 0);
    $values = ['cat_id' => $id] + $fallback;
    $errors = [];

    $name = $input['cat_name'] ?? null;
    $trimmedName = is_string($name) ? trim($name) : '';
    if (!preg_match('/\A[^\x00-\x1f\x7f]{1,255}\z/u', $trimmedName)) {
        $errors['cat_name'] = $lang['lostfield_error'];
    }
    if (is_string($name)) {
        $values['cat_name'] = $trimmedName;
    }
    $description = $input['cat_description'] ?? null;
    if (is_string($description) && preg_match('//u', $description)) {
        $values['cat_description'] = $description === ($existing['cat_description'] ?? null)
            ? $description : fourcmsCategoryDescription(trim($description));
    } else {
        $errors['cat_description'] = $copy['invalid'];
    }

    if ($parent === null || ($parent !== 0 && !isset($rows[$parent]))
        || ($id !== 0 && in_array($parent, fourcmsCategoryBranch($children, $id), true))) {
        $errors['cat_parent_id'] = $lang['parent_cat_error'];
    } else {
        $values['cat_parent_id'] = $parent;
    }
    $parentId = (int) $values['cat_parent_id'];
    $siblings = array_values(array_diff($children[$parentId] ?? [], [$id]));
    $position = $input['cat_position'] ?? null;
    if ($position === null && isset($input['cat_order'])) {
        $legacy = fourcmsCategoryId($input['cat_order'], true);
        $position = match ($legacy) {
            0 => 'last', 5 => 'first', default => null,
        };
        if ($position === null && $legacy !== null) {
            foreach ($siblings as $sibling) {
                if ((int) $rows[$sibling]['cat_order'] + 5 === $legacy) {
                    $position = 'after:' . $sibling;
                    break;
                }
            }
        }
    }
    if ($position === null && !array_key_exists('cat_order', $input)) {
        $position = $existing === null ? 'last' : 'keep';
    }
    $after = is_string($position) && str_starts_with($position, 'after:')
        ? fourcmsCategoryId(substr($position, 6)) : null;
    if ($position === 'keep' && $existing !== null && (int) $existing['cat_parent_id'] !== $parentId) {
        $position = 'last';
    }
    if (!in_array($position, $existing === null ? ['first', 'last'] : ['keep', 'first', 'last'], true)
        && !in_array($after, $siblings, true)) {
        $errors['cat_position'] = $copy['position'];
        $position = $existing === null ? 'last' : 'keep';
    }
    $values['cat_position'] = $position;

    if ($existing !== null) {
        $hits = fourcmsCategoryId($input['cat_hits'] ?? null, true);
        if ($hits === null) {
            $errors['cat_hits'] = $copy['hits'];
        } else {
            $values['cat_hits'] = $hits;
        }
    }
    foreach (array_keys(fourcmsCategoryPermissions()) as $key) {
        $submitted = $input[$key] ?? null;
        if (!in_array($submitted, array_map('strval', [AUTH_ALL, AUTH_USER, AUTH_ACL, AUTH_ADMIN]), true)) {
            if (!($existing !== null && $submitted === (string) $existing[$key])) {
                $errors[$key] = $copy['permission'];
            }
        } else {
            $values[$key] = (int) $submitted;
        }
    }
    return [$values, $errors, $siblings];
}

function fourcmsCategoryOrders(array $ids): array
{
    $positions = [];
    foreach (array_values($ids) as $index => $id) {
        $positions[$id] = ($index + 1) * 10;
    }
    return $positions;
}

function fourcmsCategorySetOrders(array $positions): void
{
    foreach (array_chunk($positions, 100, true) as $chunk) {
        $cases = $params = [];
        foreach ($chunk as $id => $rank) {
            $cases[] = 'WHEN ? THEN ?';
            array_push($params, $id, $rank);
        }
        $ids = array_keys($chunk);
        $where = implode(', ', array_fill(0, count($ids), '?'));
        fourcmsCategoryQuery(
            'UPDATE ' . CATEGORIES_TABLE . ' SET cat_order = CASE cat_id ' . implode(' ', $cases)
            . " END WHERE cat_id IN ($where)", [...$params, ...$ids],
        );
        $result = fourcmsCategoryQuery('SELECT cat_id, cat_order FROM ' . CATEGORIES_TABLE . " WHERE cat_id IN ($where)", $ids);
        $verified = 0;
        while ($row = $result->fetch_assoc()) {
            if ($chunk[(int) $row['cat_id']] !== (int) $row['cat_order']) {
                throw new RuntimeException('Category rank could not be verified.');
            }
            $verified++;
        }
        if ($verified !== count($ids)) {
            throw new RuntimeException('Category rank could not be verified.');
        }
    }
}

function fourcmsCategoryRestoreOrders(array $before): void
{
    [$current] = fourcmsCategoryState();
    $ranks = [];
    foreach ($before as $id => $row) {
        if (!isset($current[$id])) {
            throw new RuntimeException('An original category could not be verified.');
        }
        if ((int) $current[$id]['cat_order'] !== (int) $row['cat_order']) {
            $ranks[$id] = (int) $row['cat_order'];
        }
    }
    fourcmsCategorySetOrders($ranks);
}

function fourcmsCategoryUpdateRow(int $id, array $values): void
{
    $columns = implode(', ', array_map(static fn ($column) => "\x60$column\x60 = ?", array_keys($values)));
    fourcmsCategoryQuery('UPDATE ' . CATEGORIES_TABLE . " SET $columns WHERE cat_id = ?", [...array_values($values), $id]);
    $saved = fourcmsCategoryQuery('SELECT * FROM ' . CATEGORIES_TABLE . ' WHERE cat_id = ?', [$id])->fetch_assoc();
    foreach ($values as $key => $value) {
        if ($saved === null || (string) $saved[$key] !== (string) $value) {
            throw new RuntimeException('Category changes could not be verified.');
        }
    }
}

function fourcmsCategoryCreateDirectories(int $id, array &$created): void
{
    foreach ([MEDIA_PATH, THUMB_PATH] as $base) {
        $root = rtrim($base, '/');
        $path = $root . '/' . $id;
        if (is_link($root) || !is_dir($root) || file_exists($path) || is_link($path) || !@mkdir($path, 0755)) {
            throw new RuntimeException('Category directory could not be created.');
        }
        $created[] = $path;
    }
}

function fourcmsCategorySave(array $rows, array $values, array $siblings, int $id): array
{
    global $site_db;
    $persist = array_intersect_key($values, [
        'cat_name' => 1, 'cat_description' => 1, 'cat_parent_id' => 1, 'cat_hits' => 1,
    ] + fourcmsCategoryPermissions());
    $rankPosition = $values['cat_position'];
    $created = [];
    $inserted = null;
    $creating = $id === 0;
    $insertStarted = false;
    try {
        if ($id === 0) {
            $persist['cat_order'] = 0;
            $insertStarted = true;
            $columns = implode(', ', array_keys($persist));
            $params = implode(', ', array_fill(0, count($persist), '?'));
            fourcmsCategoryQuery('INSERT INTO ' . CATEGORIES_TABLE . " ($columns) VALUES ($params)", array_values($persist));
            $inserted = $id = (int) $site_db->connection->insert_id;
            if ($id < 1) {
                return ['uncertain'];
            }
            $saved = fourcmsCategoryQuery('SELECT * FROM ' . CATEGORIES_TABLE . ' WHERE cat_id = ?', [$id])->fetch_assoc();
            foreach ($persist as $key => $value) {
                if ($saved === null || (string) $saved[$key] !== (string) $value) {
                    throw new RuntimeException('New category could not be verified.');
                }
            }
            fourcmsCategoryCreateDirectories($id, $created);
        } else {
            fourcmsCategoryUpdateRow($id, $persist);
        }
        if ($rankPosition !== 'keep') {
            $index = match ($rankPosition) {
                'first' => 0,
                'last' => count($siblings),
                default => array_search((int) substr($rankPosition, 6), $siblings, true) + 1,
            };
            array_splice($siblings, $index, 0, [$id]);
            fourcmsCategorySetOrders(fourcmsCategoryOrders($siblings));
        }
        return $creating ? ['created', $id] : ['updated'];
    } catch (RuntimeException) {
        if ($creating && $insertStarted && $inserted === null) {
            // With MyISAM an error after an INSERT may still have created a row.
            return ['uncertain'];
        }
        try {
            if ($inserted !== null) {
                fourcmsCategoryQuery('DELETE FROM ' . CATEGORIES_TABLE . ' WHERE cat_id = ?', [$inserted]);
                if ($site_db->connection->affected_rows !== 1) {
                    return ['uncertain'];
                }
            } elseif ($id > 0) {
                $old = array_intersect_key($rows[$id], $persist);
                fourcmsCategoryUpdateRow($id, $old);
            }
            fourcmsCategoryRestoreOrders($rows);
            foreach ($created as $directory) {
                if (!@rmdir($directory)) {
                    return ['uncertain'];
                }
            }
            return [$creating && $inserted !== null && count($created) < 2 ? 'storage' : 'failed'];
        } catch (RuntimeException) {
            return ['uncertain'];
        }
    }
}

function fourcmsCategoryMove(array $rows, array $children, int $id, string $direction, array $input): string
{
    $parent = (int) $rows[$id]['cat_parent_id'];
    $destination = $parent;
    $siblings = $children[$parent];
    $index = array_search($id, $siblings, true);
    if ($index === false) {
        return 'invalid';
    }
    if ($direction === 'position') {
        // Check the source and destination against the locked tree before writing.
        if (($input['order_revision'] ?? null) !== fourcmsCategoryOrderRevision($parent, $siblings)) {
            return 'order_changed';
        }
        if (array_key_exists('destination_parent', $input)) {
            $destination = fourcmsCategoryId($input['destination_parent'], true);
            if ($destination === null) {
                return 'invalid_move';
            }
            $sourceRevision = fourcmsCategoryTargetRevision($rows, $children, $parent);
            if ($sourceRevision === null || ($input['source_parent_revision'] ?? null) !== $sourceRevision) {
                return 'order_changed';
            }
        }
        if ($destination !== $parent) {
            $revision = fourcmsCategoryTargetRevision($rows, $children, $destination);
            if ($revision === null || in_array($destination, fourcmsCategoryBranch($children, $id), true)) {
                return 'invalid_move';
            }
            if (($input['target_revision'] ?? null) !== $revision
                || ($input['source_view_rule'] ?? null) !== (string) (int) $rows[$id]['auth_viewcat']) {
                return 'order_changed';
            }
        }
        $position = fourcmsCategoryId($input['position'] ?? null);
        $max = $destination === $parent ? count($siblings) : count($children[$destination] ?? []) + 1;
        if ($position === null || $position > $max) {
            return 'invalid';
        }
        $target = $position - 1;
    } else {
        $target = $index + ($direction === 'up' ? -1 : 1);
    }
    $reparent = $destination !== $parent;
    if (!$reparent && ($target === $index || !isset($siblings[$target]))) {
        return 'unchanged';
    }
    array_splice($siblings, $index, 1);
    $destinationSiblings = $reparent ? ($children[$destination] ?? []) : $siblings;
    array_splice($destinationSiblings, $target, 0, [$id]);
    try {
        if ($reparent) {
            fourcmsCategoryUpdateRow($id, ['cat_parent_id' => $destination]);
        }
        fourcmsCategorySetOrders(fourcmsCategoryOrders($destinationSiblings));
        return $reparent ? 'moved' : 'ordered';
    } catch (RuntimeException) {
        try {
            if ($reparent) {
                fourcmsCategoryUpdateRow($id, ['cat_parent_id' => $parent]);
            }
            fourcmsCategoryRestoreOrders($rows);
            return 'failed';
        } catch (RuntimeException) {
            return 'uncertain';
        }
    }
}

function fourcmsCategoryLocked(array $tables, callable $work): array
{
    global $db_name;
    // Share the media-review lock to serialize approval and category removal.
    $name = hash('sha256', $db_name . ':4cms-review:' . IMAGES_TEMP_TABLE);
    $acquired = false;
    $locked = false;
    try {
        $acquired = (int) fourcmsCategoryQuery('SELECT GET_LOCK(?, 2)', [$name])->fetch_row()[0] === 1;
        if (!$acquired) {
            return ['busy'];
        }
        fourcmsCategoryQuery('LOCK TABLES ' . implode(' WRITE, ', $tables) . ' WRITE');
        $locked = true;
        return $work();
    } finally {
        if ($locked) {
            fourcmsCategoryQuery('UNLOCK TABLES');
        }
        if ($acquired) {
            fourcmsCategoryQuery('SELECT RELEASE_LOCK(?)', [$name]);
        }
    }
}

function fourcmsCategoryRedirect(string $code, ?int $record = null): never
{
    global $site_sess;
    $success = in_array($code, ['created', 'updated', 'ordered', 'moved', 'deleted'], true);
    $style = $success ? 'success' : ($code === 'unchanged' ? 'info' : 'warning');
    $key = bin2hex(random_bytes(16));
    $receipts = (array) $site_sess->get_session_var('fourcms_category_receipts');
    $receipts[$key] = [
        'style' => $style,
        'code' => $code,
        'record' => $record,
        'created' => $code === 'created',
    ];
    $site_sess->set_session_var('fourcms_category_receipts', array_slice($receipts, -12, null, true));
    header('Cache-Control: no-store');
    $route = fourcmsCategoryOutlineRoute() . '&receipt=' . $key;
    redirect(in_array($code, ['ordered', 'moved'], true)
        ? $route . '&opencat=' . $record . '#category-' . $record : $route . '#category-result');
}

function fourcmsCategoryReceipt(mixed $key, string $method): ?array
{
    global $site_sess;

    if (!is_string($key) || !preg_match('/\A[a-f0-9]{32}\z/', $key) || !in_array($method, ['GET', 'HEAD'], true)) {
        return null;
    }
    header('Cache-Control: no-store');
    $receipts = (array) $site_sess->get_session_var('fourcms_category_receipts');
    $receipt = $receipts[$key] ?? null;
    if ($receipt === null) {
        return null;
    }
    if ($method === 'GET') {
        unset($receipts[$key]);
        $site_sess->set_session_var('fourcms_category_receipts', $receipts);
    }
    $receipt['message'] = fourcmsCategoryCopy()[$receipt['code']];
    return $receipt;
}

function fourcmsCategoryDispatch(string $action, array $rawPost): never
{
    global $csrf_protection_name, $site_db, $site_sess;
    if (!$site_db->connection instanceof mysqli) {
        fourcmsCategoryFail('busy', 503);
    }
    $write = in_array($action, ['savecat', 'updatecat', 'ordercat', 'deletecat'], true);
    if ($write && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        fourcmsCategoryFail('method', 405);
    }
    if ($write && (!is_string($rawPost[$csrf_protection_name] ?? null) || csrf_check() === false)) {
        fourcmsCategoryFail('csrf', 403);
    }
    $id = fourcmsCategoryId(($write ? $rawPost : $_GET)['cat_id'] ?? null);
    if (in_array($action, ['editcat', 'updatecat', 'ordercat', 'removecat', 'deletecat'], true) && $id === null) {
        fourcmsCategoryFail('missing', 404);
    }

    if ($write) {
        $tables = [CATEGORIES_TABLE];
        if ($action === 'deletecat') {
            array_push($tables, IMAGES_TABLE, IMAGES_TEMP_TABLE, GROUP_ACCESS_TABLE, COMMENTS_TABLE,
                POSTCARDS_TABLE, WORDMATCH_TABLE, WORDLIST_TABLE);
        }
        try {
            $result = fourcmsCategoryLocked($tables, static function () use ($action, $rawPost, $id): array {
                [$rows, $children] = fourcmsCategoryState();
                if ($action !== 'savecat' && !isset($rows[$id])) {
                    return ['missing'];
                }
                if ($action === 'ordercat') {
                    $direction = $rawPost['move'] ?? null;
                    return [in_array($direction, ['up', 'down', 'position'], true)
                        ? fourcmsCategoryMove($rows, $children, $id, $direction, $rawPost) : 'invalid'];
                }
                if ($action === 'deletecat') {
                    return [fourcmsCategoryDelete($children, $id, $rawPost['category_revision'] ?? null)];
                }
                $editing = $action === 'updatecat';
                [$values, $errors, $siblings] = fourcmsCategoryValues($rawPost, $rows, $children, $editing ? $id : 0);
                $originalHits = $editing ? fourcmsCategoryId($rawPost['category_hits_at_open'] ?? null, true) : null;
                $lostPlacement = array_intersect_key($rawPost, $errors, ['cat_parent_id' => true, 'cat_position' => true]);
                if ($editing && ($originalHits === null || fourcmsCategoryEditConflict($rawPost, $rows, $id, $errors))) {
                    if (($rawPost['cat_position'] ?? null) === 'keep' && $values['cat_position'] !== 'keep') {
                        $lostPlacement['cat_position'] = 'keep';
                    }
                    return ['conflict', $rows, $children, $values, true, $errors, $originalHits, true, $lostPlacement];
                }
                if ($errors !== []) {
                    if ($editing && isset($errors['cat_hits'])) {
                        $originalHits = (int) $rows[$id]['cat_hits'];
                    }
                    return ['form', $rows, $children, $values, $editing, $errors, $originalHits, false, $lostPlacement];
                }
                if ($editing && $values['cat_hits'] === $originalHits) {
                    // Gallery visits can advance the counter while the editor is open.
                    unset($values['cat_hits']);
                }
                return fourcmsCategorySave($rows, $values, $siblings, $editing ? $id : 0);
            });
        } catch (RuntimeException) {
            fourcmsCategoryFail('uncertain', 503);
        }
        $code = array_shift($result);
        if ($code === 'form' || $code === 'conflict') {
            http_response_code($code === 'conflict' ? 409 : 422);
            fourcmsCategoryForm(...$result);
        }
        $status = match ($code) {
            'busy' => 503, 'missing' => 404, 'invalid', 'invalid_move' => 422,
            'pending', 'storage', 'stale', 'order_changed', 'untracked' => 409, 'uncertain', 'failed' => 500,
            default => null,
        };
        if ($status !== null) {
            if ($action === 'ordercat' && ($rawPost['move'] ?? null) === 'position'
                && in_array($code, ['invalid', 'invalid_move', 'order_changed', 'busy', 'failed'], true)) {
                try {
                    [$rows, $children] = fourcmsCategoryState();
                    $awaiting = fourcmsCategoryInventory($rows);
                } catch (RuntimeException) {
                    fourcmsCategoryFail($code, $status);
                }
                if (isset($rows[$id])) {
                    http_response_code($status);
                    header('Cache-Control: no-store');
                    fourcmsCategoryList($rows, $children, null, $awaiting, [
                        'record' => $id,
                        'parent' => fourcmsCategoryId($rawPost['destination_parent'] ?? null, true),
                        'position' => fourcmsCategoryId($rawPost['position'] ?? null),
                        'message' => fourcmsCategoryCopy()[$code],
                    ]);
                }
            }
            fourcmsCategoryFail($code, $status);
        }
        $record = match ($code) {
            'created' => $result[0],
            'updated', 'ordered', 'moved', 'unchanged' => $id,
            default => null,
        };
        fourcmsCategoryRedirect($code, $record);
    }

    try {
        [$rows, $children] = fourcmsCategoryState();
        $awaiting = $action === '' || $action === 'modifycats' ? fourcmsCategoryInventory($rows) : 0;
        if ($action === 'removecat' && isset($rows[$id])) {
            $plan = fourcmsCategoryDeletePlan($children, $id);
            $problem = $plan[4] === null ? fourcmsCategoryCopy()['untracked'] : null;
            fourcmsCategoryConfirm(
                $rows, $id, count($plan[0]) - 1, $plan[1], count($plan[2]), fourcmsCategoryDeleteRevision($plan), $problem,
            );
        }
    } catch (RuntimeException) {
        fourcmsCategoryFail('busy', 503);
    }
    if ($action === 'addcat') {
        $parent = fourcmsCategoryId($_GET['cat_parent_id'] ?? '0', true);
        if ($parent === null || ($parent !== 0 && !isset($rows[$parent]))) {
            fourcmsCategoryFail('missing', 404);
        }
        fourcmsCategoryForm($rows, $children, fourcmsCategoryDefaults($rows, $parent), false);
    }
    if ($action === 'editcat' && isset($rows[$id])) {
        fourcmsCategoryForm($rows, $children, $rows[$id] + ['cat_position' => 'keep'], true);
    }
    if ($action !== '' && $action !== 'modifycats') {
        fourcmsCategoryFail('missing', 404);
    }
    $receipt = null;
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if ($action === 'modifycats' && array_key_exists('receipt', $_GET) && in_array($method, ['GET', 'HEAD'], true)) {
        $receipt = fourcmsCategoryReceipt($_GET['receipt'], $method);
        if ($receipt === null) {
            $target = fourcmsCategoryId($_GET['opencat'] ?? null);
            header('Cache-Control: no-store');
            redirect($target !== null && isset($rows[$target])
                ? fourcmsCategoryOutlineRoute($target) : fourcmsCategoryOutlineRoute() . '#acp-content');
        }
    }
    fourcmsCategoryList($rows, $children, $receipt, $awaiting);
}
