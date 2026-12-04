<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsUsersDirectoryCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'advanced' => 'Datumsfilter und Sortierung',
            'date_hint' => 'JJJJ-MM-TT oder JJJJ-MM-TT HH:MM (Sekunden optional)',
            'direction' => 'Sortierrichtung',
            'review' => 'Prüfe die markierten Felder.',
            'clear' => 'Filter zurücksetzen',
            'returned_account_missing' => 'Dieses Konto steht auf dieser Ergebnisseite nicht mehr.',
            'select' => 'Benutzerkonto auswählen',
            'select_all' => 'Alle auf dieser Seite auswählen',
            'remove' => 'Ausgewählte Konten löschen',
            'range' => 'Benutzerkonten %d–%d von %d',
            'page' => 'Seite %d von %d',
            'pagination' => 'Seiten des Benutzerverzeichnisses',
            'previous' => 'Vorherige Seite',
        ],
        'spanish' => [
            'advanced' => 'Filtros de fecha y orden',
            'date_hint' => 'AAAA-MM-DD o AAAA-MM-DD HH:MM (segundos opcionales)',
            'direction' => 'Dirección de ordenación',
            'review' => 'Revisa los campos marcados.',
            'clear' => 'Restablecer filtros',
            'returned_account_missing' => 'Esta cuenta ya no aparece en esta página de resultados.',
            'select' => 'Seleccionar cuenta de usuario',
            'select_all' => 'Seleccionar todas en esta página',
            'remove' => 'Eliminar cuentas seleccionadas',
            'range' => 'Cuentas de usuario %d–%d de %d',
            'page' => 'Página %d de %d',
            'pagination' => 'Páginas del directorio de usuarios',
            'previous' => 'Página anterior',
        ],
        default => [
            'advanced' => 'Date filters and sorting',
            'date_hint' => 'YYYY-MM-DD or YYYY-MM-DD HH:MM (seconds optional)',
            'direction' => 'Sort direction',
            'review' => 'Review the marked fields.',
            'clear' => 'Clear filters',
            'returned_account_missing' => 'This account is no longer on this results page.',
            'select' => 'Select user account',
            'select_all' => 'Select all on this page',
            'remove' => 'Delete selected accounts',
            'range' => 'User accounts %d–%d of %d',
            'page' => 'Page %d of %d',
            'pagination' => 'User directory pages',
            'previous' => 'Previous page',
        ],
    };
}

function fourcmsUsersDirectoryField(
    string $field,
    string $label,
    string $value,
    array $errors,
    ?array $options = null,
    ?string $hintId = null,
): void {
    $escape = 'fourcmsAdminEscape';
    $id = 'user-directory-' . $field;
    $error = $errors[$field] ?? null;
    $invalid = $error !== null ? ' is-invalid' : '';
    $described = array_filter([$hintId, $error !== null ? $id . '-error' : null]);
    $attributes = $described === [] ? '' : ' aria-describedby="' . implode(' ', $described) . '"';
    $attributes .= $error !== null ? ' aria-invalid="true"' : '';
    ?>
    <label class="form-label" for="<?= $id ?>"><?= $escape($label) ?></label>
    <?php if ($options !== null): ?>
        <select class="form-select<?= $invalid ?>" id="<?= $id ?>" name="<?= $field ?>"<?= $attributes ?>>
            <?php foreach ($options as $key => $title): ?>
                <option value="<?= $escape((string) $key) ?>"<?= (string) $key === $value ? ' selected' : '' ?>><?= $escape($title) ?></option>
            <?php endforeach; ?>
        </select>
    <?php else: ?>
        <input class="form-control<?= $invalid ?>" id="<?= $id ?>" name="<?= $field ?>" value="<?= $escape($value) ?>"<?= $attributes ?>
            <?= $field === 'limitnumber' ? 'type="number" min="1" max="100" required' : 'type="text"' ?>>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <p class="invalid-feedback d-block mb-0" id="<?= $id ?>-error"><?= $escape($error) ?></p>
    <?php endif; ?>
    <?php
}

function fourcmsUsersDirectoryDate(int $timestamp): void
{
    global $config;
    if ($timestamp <= 0) {
        echo '—';
        return;
    }
    ?>
    <time datetime="<?= fourcmsAdminEscape(date('c', $timestamp)) ?>">
        <?= fourcmsAdminEscape(format_date($config['date_format'] . ' ' . $config['time_format'], $timestamp)) ?>
    </time>
    <?php
}

function fourcmsUsersDirectoryRow(array $row, array $roles, array $copy, bool $editable, bool $profile, string $originQuery,
    bool $isReturnTarget): void
{
    global $lang;
    $escape = 'fourcmsAdminEscape';
    $id = (int) $row['user_id'];
    $name = (string) $row['user_name'] !== '' ? (string) $row['user_name'] : 'ID ' . $id;
    $email = (string) $row['user_email'];
    $level = $row['user_level'] === null ? GUEST : (int) $row['user_level'];
    $role = $level === GUEST ? null : ($roles[$level] ?? 'ID ' . $level);
    $userId = '&user_id=' . $id . $originQuery;
    ?>
    <li class="list-group-item d-grid gap-2"<?= $isReturnTarget
        ? ' id="user-directory-return" tabindex="-1" aria-labelledby="user-directory-name-' . $id . '"' : '' ?>>
        <div class="d-flex align-items-baseline gap-2 flex-wrap">
            <h3 class="h4 mb-0 text-break" id="user-directory-name-<?= $id ?>">
                <?php if ($profile): ?>
                    <a href="<?= fourcmsUsersHref(ROOT_PATH . 'member.php?action=showprofile&' . URL_USER_ID . '=' . $id) ?>"><?= $escape($name) ?></a>
                <?php else: ?>
                    <?= $escape($name) ?>
                <?php endif; ?>
            </h3>
            <?php if ($role !== null): ?><span class="badge bg-secondary-lt text-body"><?= $escape($role) ?></span><?php endif; ?>
        </div>
        <dl class="d-flex flex-wrap gap-3 mb-0 text-break">
            <div><dt><?= $escape($lang['field_email']) ?></dt><dd class="mb-0"><?= $email !== '' ? $escape($email) : '—' ?></dd></div>
            <div><dt><?= $escape($lang['field_joindate']) ?></dt><dd class="mb-0"><?php fourcmsUsersDirectoryDate((int) $row['user_joindate']); ?></dd></div>
            <div><dt><?= $escape($lang['field_lastaction']) ?></dt><dd class="mb-0"><?php fourcmsUsersDirectoryDate((int) $row['user_lastaction']); ?></dd></div>
        </dl>
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="deleteusers[]" value="<?= $id ?>" id="user-directory-select-<?= $id ?>"
                    aria-labelledby="user-directory-label-<?= $id ?> user-directory-name-<?= $id ?>" data-fourcms-select-row>
                <label class="form-check-label" id="user-directory-label-<?= $id ?>" for="user-directory-select-<?= $id ?>"><?= $escape($copy['select']) ?></label>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($editable): ?>
                    <a class="btn" href="<?= fourcmsUsersHref('users.php?action=edituser' . $userId) ?>"
                        aria-label="<?= $escape($lang['edit'] . ' · ' . $name) ?>"><?= $escape($lang['edit']) ?></a>
                <?php endif; ?>
                <a class="btn btn-ghost-secondary" href="<?= fourcmsUsersHref('usergroups.php?action=editpermissions' . $userId) ?>"
                    aria-label="<?= $escape($lang['permissions'] . ' · ' . $name) ?>"><?= $escape($lang['permissions']) ?></a>
                <a class="btn btn-ghost-secondary" href="<?= fourcmsUsersHref('usergroups.php?action=edituser' . $userId) ?>"
                    aria-label="<?= $escape($lang['nav_usergroups'] . ' · ' . $name) ?>"><?= $escape($lang['nav_usergroups']) ?></a>
                <a class="btn btn-ghost-danger" href="<?= fourcmsUsersHref('users.php?action=removeuser' . $userId) ?>"
                    aria-label="<?= $escape($lang['delete'] . ' · ' . $name) ?>"><?= $escape($lang['delete']) ?></a>
            </div>
        </div>
    </li>
    <?php
}

function fourcmsUsersView(array $filters, array $errors, array $rows, int $total, int $page, bool $editable, bool $profile,
    ?int $returnAccount): void
{
    global $lang;
    $escape = 'fourcmsAdminEscape';
    $copy = fourcmsUsersDirectoryCopy();
    $roles = fourcmsUsersRoles();
    $origin = ['directory_page' => (string) $page] + array_intersect_key($filters, ['user_search' => true]);
    $originQuery = '&' . http_build_query($origin, '', '&', PHP_QUERY_RFC3986);
    $sort = [
        'user_name' => $lang['field_username'],
        'user_email' => $lang['field_email'],
        'user_joindate' => $lang['field_joindate'],
        'user_lastaction' => $lang['field_lastaction'],
    ];
    $dateFilters = [
        'dateafter' => $lang['field_joindate_after'],
        'datebefore' => $lang['field_joindate_before'],
        'lastactionafter' => $lang['field_lastaction_after'],
        'lastactionbefore' => $lang['field_lastaction_before'],
    ];
    $advancedDefaults = array_fill_keys(array_keys($dateFilters), '') + ['orderby' => 'user_name', 'direction' => 'ASC', 'limitnumber' => '50'];
    $advancedOpen = array_intersect_key($errors, $advancedDefaults) !== [] || array_diff_assoc($advancedDefaults, $filters) !== [];
    $limit = max(1, (int) $filters['limitnumber']);
    $lastPage = max(1, (int) ceil($total / $limit));
    $start = ($page - 1) * $limit + 1;
    $returnFound = $returnAccount !== null && in_array($returnAccount, array_map('intval', array_column($rows, 'user_id')), true);
    ?>
    <div class="d-grid gap-3">
        <?php if ($errors !== []): ?>
            <div class="alert alert-danger mb-0 text-break" role="alert"
                 id="<?= $returnAccount === null ? 'user-directory-result' : 'user-directory-return' ?>" tabindex="-1">
                <?php if (array_diff_key($errors, ['general' => true]) !== []): ?>
                    <p class="fw-semibold mb-1"><?= $escape($copy['review']) ?></p>
                <?php endif; ?>
                <ul class="mb-0">
                    <?php foreach (array_unique($errors) as $error): ?><li><?= $escape($error) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form class="card" method="post" action="<?= fourcmsUsersHref('users.php?action=findusers#user-directory-result') ?>" aria-labelledby="user-directory-search">
            <?php fourcmsUsersToken(); ?>
            <div class="card-header">
                <h2 class="card-title" id="user-directory-search"><?= $escape($lang['search']) ?></h2>
            </div>
            <div class="card-body d-grid gap-3">
                <div class="row g-3">
                    <div class="col-md-4"><?php fourcmsUsersDirectoryField('user_name', $lang['field_username_contains'], $filters['user_name'], $errors); ?></div>
                    <div class="col-md-4"><?php fourcmsUsersDirectoryField('user_email', $lang['field_email_contains'], $filters['user_email'], $errors); ?></div>
                    <div class="col-md-4"><?php fourcmsUsersDirectoryField('user_level', $lang['field_userlevel'], $filters['user_level'], $errors, $roles); ?></div>
                </div>
                <details class="border-top pt-3"<?= $advancedOpen ? ' open' : '' ?>>
                    <summary class="fw-semibold"><?= $escape($copy['advanced']) ?></summary>
                    <p class="form-hint mt-3 mb-2" id="user-directory-date-hint"><?= $escape($copy['date_hint']) ?></p>
                    <div class="row g-3">
                        <?php foreach ($dateFilters as $field => $label): ?>
                            <div class="col-sm-6">
                                <?php fourcmsUsersDirectoryField($field, $label, $filters[$field], $errors, hintId: 'user-directory-date-hint'); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="row g-3 mt-2">
                        <div class="col-sm-4"><?php fourcmsUsersDirectoryField('orderby', $lang['order_by'], $filters['orderby'], $errors, $sort); ?></div>
                        <div class="col-sm-4"><?php fourcmsUsersDirectoryField('direction', $copy['direction'], $filters['direction'], $errors, ['ASC' => $lang['asc'], 'DESC' => $lang['desc']]); ?></div>
                        <div class="col-sm-4"><?php fourcmsUsersDirectoryField('limitnumber', $lang['results_per_page'], $filters['limitnumber'], $errors); ?></div>
                    </div>
                </details>
            </div>
            <div class="card-footer d-flex gap-2 flex-wrap">
                <button class="btn btn-primary" type="submit"><?= $escape($lang['search']) ?></button>
                <a class="btn" href="<?= fourcmsUsersHref('users.php?action=modifyusers#user-directory-result') ?>"><?= $escape($copy['clear']) ?></a>
            </div>
        </form>

        <?php if ($errors === [] && $returnAccount !== null && !$returnFound): ?>
            <p class="alert alert-info mb-0" id="user-directory-return" tabindex="-1"><?= $escape($copy['returned_account_missing']) ?></p>
        <?php endif; ?>
        <?php if ($rows === [] && $errors === []): ?>
            <p class="card card-body mb-0" id="user-directory-result" tabindex="-1"><?= $escape($lang['no_search_results']) ?></p>
        <?php elseif ($rows !== []): ?>
            <form class="card" method="post" action="<?= fourcmsUsersHref('users.php?action=removeuser') ?>" aria-labelledby="user-directory-result" data-fourcms-bulk>
                <?php fourcmsUsersToken(); ?>
                <?php fourcmsUsersDirectoryOriginFields($origin); ?>
                <div class="card-header d-flex flex-wrap gap-2 justify-content-between">
                    <h2 class="card-title" id="user-directory-result" tabindex="-1"><?= $escape(sprintf($copy['range'], $start, $start + count($rows) - 1, $total)) ?></h2>
                    <label class="form-check mb-0" hidden>
                        <input class="form-check-input" type="checkbox" data-fourcms-select-all>
                        <span class="form-check-label"><?= $escape($copy['select_all']) ?></span>
                    </label>
                    <button class="btn btn-outline-danger" type="submit"><?= $escape($copy['remove']) ?></button>
                </div>
                <ul class="list-group list-group-flush" role="list">
                    <?php foreach ($rows as $row): ?>
                        <?php fourcmsUsersDirectoryRow($row, $roles, $copy, $editable, $profile, $originQuery, (int) $row['user_id'] === $returnAccount); ?>
                    <?php endforeach; ?>
                </ul>
            </form>
            <script defer src="<?= $escape(ROOT_PATH . 'admin/fourcms-admin-comments.js') ?>"></script>
        <?php endif; ?>
        <?php if ($errors === [] && $lastPage > 1): ?>
            <nav class="d-flex flex-wrap gap-2 align-items-center" aria-label="<?= $escape($copy['pagination']) ?>">
                <?php if ($page > 1): ?>
                    <a class="btn" rel="prev" href="<?= fourcmsUsersHref(fourcmsUsersListRoute($filters, $page - 1) . '#user-directory-result') ?>"><?= $escape($copy['previous']) ?></a>
                <?php endif; ?>
                <span class="px-2" aria-current="page"><?= $escape(sprintf($copy['page'], $page, $lastPage)) ?></span>
                <?php if ($page < $lastPage): ?>
                    <a class="btn" rel="next" href="<?= fourcmsUsersHref(fourcmsUsersListRoute($filters, $page + 1) . '#user-directory-result') ?>"><?= $escape($lang['search_next_page']) ?></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
    <?php
}
