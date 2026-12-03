<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsUsersHref(string $route): string
{
    global $site_sess;
    return fourcmsAdminEscape($site_sess->url($route, '&'));
}

function fourcmsUsersListRoute(array $filters, int $page): string
{
    $query = ['action' => 'findusers', 'page' => $page];
    if (isset($filters['user_search'])) {
        $query['user_search'] = $filters['user_search'];
    }
    return 'users.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

function fourcmsUsersToken(): void
{
    global $csrf_protection_enable, $csrf_protection_backend;
    if (!$csrf_protection_enable || !$csrf_protection_backend) {
        echo csrf_form_input();
    }
}

function fourcmsUsersRoles(): array
{
    global $lang, $config;
    $all = match ($config['language_dir'] ?? '') {
        'deutsch' => 'Alle Rollen',
        'spanish' => 'Todos los roles',
        default => 'All roles',
    };
    return [GUEST => $all, ADMIN => $lang['userlevel_admin'], USER => $lang['userlevel_registered'],
        USER_AWAITING => $lang['userlevel_registered_awaiting']];
}

function fourcmsUsersQuery(string $sql, array $parameters): mysqli_result
{
    global $site_db;
    $result = $site_db->connection->execute_query($sql, $parameters);
    if (!$result instanceof mysqli_result) {
        throw new RuntimeException('User directory query failed.');
    }
    return $result;
}

function fourcmsUsersDate(string $value): ?int
{
    $format = match (strlen($value)) {
        10 => 'Y-m-d',
        16 => 'Y-m-d H:i',
        default => 'Y-m-d H:i:s',
    };
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('UTC'));
    if (!$date || $date->format($format) !== $value) {
        return null;
    }
    $timestamp = fourcmsUsersQuery('SELECT UNIX_TIMESTAMP(?)', [$date->format('Y-m-d H:i:s')])->fetch_row()[0];
    return $timestamp === null || (int) $timestamp > 4294967295 ? null : (int) $timestamp;
}

function fourcmsUsersSearches(): array
{
    global $site_sess;
    $searches = $site_sess->get_session_var('fourcms_user_search');
    $now = time();
    return is_array($searches) ? array_filter($searches, static fn (array $entry): bool => $entry['expires'] >= $now) : [];
}

function fourcmsUsersList(array $post, array $query): never
{
    global $csrf_protection_enable, $csrf_protection_backend, $config;
    global $site_sess, $lang, $user_table_fields, $url_show_profile;
    $submitted = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    if ($submitted && (!$csrf_protection_enable || !$csrf_protection_backend)) {
        csrf_check();
    }
    $searches = fourcmsUsersSearches();
    $ticket = $query['user_search'] ?? null;
    $saved = is_string($ticket) ? ($searches[$ticket]['filters'] ?? null) : null;
    $values = $submitted ? $post : ($saved ?? []);
    $pagination = $submitted ? $post + $query : $query;
    if ($submitted && isset($query['direction'])) {
        $values['direction'] = $query['direction'];
    }
    $defaults = ['user_name' => '', 'user_email' => '', 'user_level' => (string) GUEST,
        'dateafter' => '', 'datebefore' => '', 'lastactionafter' => '', 'lastactionbefore' => '',
        'orderby' => 'user_name', 'direction' => 'ASC', 'limitnumber' => '50'];
    $filters = $defaults;
    $errors = [];
    $invalid = strip_tags($lang['lostfield_error']);
    $expired = !$submitted && $ticket !== null && $saved === null;
    if ($expired) {
        $errors['general'] = match ($config['language_dir'] ?? '') {
            'deutsch' => 'Diese Suche ist abgelaufen. Starte eine neue Suche.',
            'spanish' => 'Esta búsqueda ha caducado. Inicia una nueva búsqueda.',
            default => 'This search has expired. Start a new search.',
        };
    }
    foreach ($defaults as $key => $default) {
        $value = $values[$key] ?? $default;
        if (!is_string($value) || strlen($value) > 1024 || preg_match('/\A[^\x00-\x1f\x7f]*\z/u', $value) !== 1) {
            $errors[$key] = $invalid;
        } else {
            $filters[$key] = trim($value);
        }
    }
    $keys = ['user_id', 'user_name', 'user_email', 'user_joindate', 'user_lastaction', 'user_level'];
    $columns = [];
    foreach ($keys as $key) {
        $field = $user_table_fields[$key] ?? '';
        $columns[$key] = $field === '' ? null : '`' . str_replace('`', '``', $field) . '`';
    }
    $sortKeys = ['user_name', 'user_email', 'user_joindate', 'user_lastaction'];
    if (!in_array($filters['orderby'], $sortKeys, true)) {
        foreach ($sortKeys as $key) {
            if ($filters['orderby'] === ($user_table_fields[$key] ?? '')) {
                $filters['orderby'] = $key;
                break;
            }
        }
        if (!in_array($filters['orderby'], $sortKeys, true)) {
            $filters['orderby'] = $defaults['orderby'];
        }
    }
    $filters['direction'] = $filters['direction'] === 'DESC' ? 'DESC' : 'ASC';
    if ($filters['limitnumber'] === '') {
        $filters['limitnumber'] = $defaults['limitnumber'];
    }
    if (preg_match('/\A(?:[1-9][0-9]?|100)\z/', $filters['limitnumber']) !== 1) {
        $errors['limitnumber'] = $invalid;
    }
    $role = $filters['user_level'];
    if (!array_key_exists($role, fourcmsUsersRoles())) {
        $errors['user_level'] = $invalid;
    }
    if ($columns['user_id'] === null) {
        $errors['general'] = strip_tags($lang['general_error']);
    }

    $rows = [];
    $total = 0;
    $page = 1;
    try {
        if ($errors === []) {
            $where = [$columns['user_id'] . ' <> ?'];
            $parameters = [GUEST];
            if ($role !== (string) GUEST) {
                $where[] = ($columns['user_level'] ?? 'NULL') . ' = ?';
                $parameters[] = (int) $role;
            }
            foreach (['user_name', 'user_email'] as $key) {
                if ($filters[$key] !== '') {
                    $where[] = 'INSTR(LOWER(' . ($columns[$key] ?? 'NULL') . '), LOWER(?)) > 0';
                    $parameters[] = $filters[$key];
                }
            }
            foreach (['dateafter' => ['user_joindate', '>'], 'datebefore' => ['user_joindate', '<'],
                'lastactionafter' => ['user_lastaction', '>'], 'lastactionbefore' => ['user_lastaction', '<']] as $key => [$field, $operator]) {
                if ($filters[$key] === '') {
                    continue;
                }
                $timestamp = fourcmsUsersDate($filters[$key]);
                if ($timestamp === null) {
                    $errors[$key] = $invalid;
                    continue;
                }
                $where[] = ($columns[$field] ?? 'NULL') . ' ' . $operator . ' ?';
                $parameters[] = $timestamp;
            }
        }
        if ($errors === []) {
            $from = ' FROM ' . USERS_TABLE . ' WHERE ' . implode(' AND ', $where);
            $total = (int) fourcmsUsersQuery('SELECT COUNT(*)' . $from, $parameters)->fetch_row()[0];
            $limit = (int) $filters['limitnumber'];
            $location = static fn ($value): int => is_string($value) && preg_match('/\A[1-9][0-9]{0,8}\z/', $value)
                ? (int) $value : 0;
            $requested = $location($pagination['page'] ?? null)
                ?: intdiv(max(0, $location($pagination['limitstart'] ?? null) - 1), $limit) + 1;
            $page = min($requested, intdiv(max(0, $total - 1), $limit) + 1);
            if ($submitted) {
                $ticket = bin2hex(random_bytes(16));
                $searches[$ticket] = ['expires' => time() + 1800, 'filters' => $filters];
                $site_sess->set_session_var('fourcms_user_search', array_slice($searches, -8, null, true));
                header('Cache-Control: no-store');
                header('Location: ' . $site_sess->url(fourcmsUsersListRoute(['user_search' => $ticket], $page), '&'), true, 303);
                exit;
            }
            if ($saved !== null) {
                $filters['user_search'] = $ticket;
            }
            $projection = [];
            foreach ($columns as $key => $field) {
                $projection[] = ($field ?? 'NULL') . ' AS ' . $key;
            }
            $sort = $columns[$filters['orderby']] ?? $columns['user_id'];
            $rows = fourcmsUsersQuery('SELECT ' . implode(', ', $projection) . $from
                . ' ORDER BY ' . $sort . ' ' . $filters['direction'] . ', ' . $columns['user_id'] . ' ASC LIMIT ? OFFSET ?',
                [...$parameters, $limit, ($page - 1) * $limit])->fetch_all(MYSQLI_ASSOC);
            $site_sess->set_session_var('back_url', fourcmsUsersListRoute($filters, $page));
        }
    } catch (RuntimeException) {
        $errors['general'] = strip_tags($lang['general_error']);
    }
    if ($errors !== []) {
        http_response_code($expired ? 410 : (isset($errors['general']) ? 503 : 422));
    }
    show_admin_header();
    fourcmsUsersView($filters, $errors, $rows, $total, $page,
        !defined('USER_INTEGRATION') || USER_INTEGRATION === 'none', empty($url_show_profile));
    show_admin_footer();
    exit;
}

function fourcmsUsersDeleteInput(string $action, array $post, array $query): void
{
    global $HTTP_POST_VARS, $HTTP_GET_VARS, $lang, $csrf_protection_enable, $csrf_protection_backend;
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if ($action === 'deleteuser' && $method !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit;
    }
    if ($method === 'POST' && (!$csrf_protection_enable || !$csrf_protection_backend)) {
        csrf_check();
    }
    $single = $query['user_id'] ?? $post['user_id'] ?? null;
    $selected = $action === 'removeuser' && $single !== null ? [$single] : ($post['deleteusers'] ?? null);
    $ids = [];
    if (is_array($selected)) {
        foreach ($selected as $value) {
            if (!is_string($value) || preg_match('/\A[1-9][0-9]{0,9}\z/', $value) !== 1 || (int) $value > 4294967295) {
                $ids = [];
                break;
            }
            $ids[(int) $value] = (int) $value;
        }
    }
    $invalidOptions = $action === 'deleteuser' && (!in_array($post['delimages'] ?? null, ['0', '1'], true)
        || !in_array($post['delcomments'] ?? null, ['0', '1'], true));
    if ($ids === [] || $invalidOptions) {
        http_response_code(422);
        show_admin_header();
        echo '<p class="alert alert-danger" role="alert">',
            fourcmsAdminEscape($lang[$invalidOptions ? 'lostfield_error' : 'no_search_results']), '</p>',
            '<a class="btn btn-outline-secondary" href="', fourcmsUsersHref('users.php?action=modifyusers'), '">',
            fourcmsAdminEscape($lang['back_overview']), '</a>';
        show_admin_footer();
        exit;
    }
    unset($HTTP_GET_VARS['user_id'], $HTTP_POST_VARS['user_id']);
    $HTTP_POST_VARS['deleteusers'] = array_values($ids);
}
