<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsTagsAdminCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'add' => 'Tag hinzufügen', 'created' => '„%s“ wurde hinzugefügt.', 'actions' => 'Aktionen',
            'any_usage' => 'Alle Tags', 'used' => 'Mit Bildern', 'unused' => 'Ohne Bilder', 'usage_filter' => 'Bildzuordnung',
            'invalid_create' => 'Gib einen Namen mit höchstens 255 Zeichen ein. Kommas und Steuerzeichen sind unzulässig.',
            'create_help' => 'Du kannst den Tag anschließend Bildern zuweisen.', 'cancel' => 'Abbrechen',
            'query' => 'Tag suchen',
            'name' => 'Name', 'usage' => 'Bilder', 'asc' => 'Aufsteigend', 'desc' => 'Absteigend',
            'reset' => 'Zurücksetzen', 'empty' => 'Es sind noch keine Tags vorhanden.',
            'nomatch' => 'Für diese Suche wurden keine Tags gefunden.', 'total' => 'Tags (%d)',
            'images' => 'Bilder mit dem Tag „%s“ anzeigen (%d)', 'rename' => 'Umbenennen',
            'edit' => 'Tag „%s“ umbenennen', 'new' => 'Neuer Name', 'preview' => 'Änderung prüfen',
            'review' => 'Umbenennung prüfen', 'old' => 'Bisheriger Name', 'published' => 'Bilder in der Mediathek',
            'pending' => 'Bilder in der Freigabe', 'confirm' => 'Umbenennung bestätigen',
            'back' => 'Zur Tag-Übersicht', 'saved' => '„%s“ wurde in „%s“ umbenannt.',
            'invalid' => 'Wähle einen anderen Namen ohne Komma oder Zeilenumbruch.', 'filters' => 'Die Such- oder Sortierangaben sind ungültig.',
            'missing' => 'Dieses Tag ist nicht mehr vorhanden.', 'conflict' => 'Dieser Tag-Name ist bereits vergeben.',
            'stale' => 'Die Tag-Daten haben sich geändert. Prüfe die Änderung erneut.',
            'busy' => 'Medien werden gerade bearbeitet. Prüfe die Umbenennung erneut, sobald der Vorgang fertig ist.',
            'failure' => 'Die Tag-Verwaltung ist derzeit nicht verfügbar.', 'method' => 'Diese Anfrage wird nicht unterstützt.',
            'edit_again' => 'Namen bearbeiten', 'page' => 'Seite %d von %d', 'prev' => 'Zurück', 'next' => 'Weiter',
        ],
        'spanish' => [
            'add' => 'Añadir etiqueta', 'created' => 'Se ha añadido «%s».', 'actions' => 'Acciones',
            'any_usage' => 'Todas las etiquetas', 'used' => 'Con imágenes', 'unused' => 'Sin imágenes', 'usage_filter' => 'Asignación de imágenes',
            'invalid_create' => 'Introduce hasta 255 caracteres, sin comas ni caracteres de control.',
            'create_help' => 'Después podrás asignar la etiqueta a las imágenes.', 'cancel' => 'Cancelar',
            'query' => 'Buscar etiqueta',
            'name' => 'Nombre', 'usage' => 'Imágenes', 'asc' => 'Ascendente', 'desc' => 'Descendente',
            'reset' => 'Restablecer', 'empty' => 'Todavía no hay etiquetas.',
            'nomatch' => 'No se encontraron etiquetas para esta búsqueda.', 'total' => 'Etiquetas (%d)',
            'images' => 'Ver imágenes con la etiqueta «%s» (%d)', 'rename' => 'Renombrar',
            'edit' => 'Renombrar la etiqueta «%s»', 'new' => 'Nombre nuevo', 'preview' => 'Revisar cambio',
            'review' => 'Revisar el cambio de nombre', 'old' => 'Nombre actual', 'published' => 'Imágenes en la biblioteca',
            'pending' => 'Imágenes pendientes de aprobación', 'confirm' => 'Confirmar cambio de nombre',
            'back' => 'Volver a las etiquetas', 'saved' => 'Se ha cambiado «%s» por «%s».',
            'invalid' => 'Elige un nombre distinto sin comas ni saltos de línea.', 'filters' => 'Los parámetros de búsqueda u ordenación no son válidos.',
            'missing' => 'Esta etiqueta ya no existe.', 'conflict' => 'Este nombre de etiqueta ya está en uso.',
            'stale' => 'Los datos de la etiqueta han cambiado. Revisa el cambio de nuevo.',
            'busy' => 'Hay cambios de medios en curso. Revisa el cambio de nombre de nuevo cuando terminen.',
            'failure' => 'La administración de etiquetas no está disponible.', 'method' => 'No se admite esta solicitud.',
            'edit_again' => 'Editar nombre', 'page' => 'Página %d de %d', 'prev' => 'Anterior', 'next' => 'Siguiente',
        ],
        default => [
            'add' => 'Add tag', 'created' => 'Added “%s”.', 'actions' => 'Actions',
            'any_usage' => 'All tags', 'used' => 'With images', 'unused' => 'Without images', 'usage_filter' => 'Image assignment',
            'invalid_create' => 'Enter up to 255 characters, without commas or control characters.',
            'create_help' => 'You can assign this tag to images after saving.', 'cancel' => 'Cancel',
            'query' => 'Search tags',
            'name' => 'Name', 'usage' => 'Images', 'asc' => 'Ascending', 'desc' => 'Descending',
            'reset' => 'Reset', 'empty' => 'There are no tags yet.', 'nomatch' => 'No tags match this search.',
            'total' => 'Tags (%d)', 'images' => 'View images tagged “%s” (%d)', 'rename' => 'Rename',
            'edit' => 'Rename tag “%s”', 'new' => 'New name', 'preview' => 'Review change',
            'review' => 'Review rename', 'old' => 'Current name', 'published' => 'Images in the library',
            'pending' => 'Images awaiting approval', 'confirm' => 'Confirm rename',
            'back' => 'Back to tags', 'saved' => 'Renamed “%s” to “%s”.',
            'invalid' => 'Choose a different name without commas or line breaks.', 'filters' => 'The search or sort parameters are invalid.',
            'missing' => 'This tag no longer exists.', 'conflict' => 'This tag name is already in use.',
            'stale' => 'The tag data has changed. Review the change again.',
            'busy' => 'Media changes are in progress. Review the rename again once they finish.',
            'failure' => 'Tag management is currently unavailable.', 'method' => 'This request is not supported.',
            'edit_again' => 'Edit name', 'page' => 'Page %d of %d', 'prev' => 'Previous', 'next' => 'Next',
        ],
    };
}

function fourcmsTagsOverviewState(array $input): array
{
    $query = $input['tag_query'] ?? '';
    $sort = $input['tag_sort'] ?? 'name';
    $direction = $input['tag_direction'] ?? 'asc';
    $usage = $input['tag_usage'] ?? '';
    $exact = ($input['tag_exact'] ?? '') === '1' ? '1' : '';
    $page = filter_var($input['tag_page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    if (!is_string($query) || !preg_match('/\A[^\p{Cc}]{0,255}\z/u', $query)
        || !in_array($usage, ['', 'used', 'unused'], true)
        || !in_array($sort, ['name', 'usage'], true) || !in_array($direction, ['asc', 'desc'], true) || $page === false) {
        throw new DomainException('filters');
    }
    return ['tag_query' => trim($query), 'tag_sort' => $sort, 'tag_direction' => $direction, 'tag_page' => $page, 'tag_exact' => $exact, 'tag_usage' => $usage];
}

function fourcmsTagsOverviewRoute(array $state = []): string
{
    $parameters = array_diff_assoc(fourcmsTagsOverviewState($state), fourcmsTagsOverviewState([]));
    return 'images.php?' . http_build_query(['action' => 'tags'] + $parameters, '', '&', PHP_QUERY_RFC3986);
}

function fourcmsTagsAdminHidden(array $fields): void
{
    foreach ($fields as $key => $value) {
        echo '<input type="hidden" name="' . fourcmsAdminEscape($key) . '" value="' . fourcmsAdminEscape((string) $value) . '">';
    }
}

function fourcmsTagsAdminListView(array $state, array $list, array $copy): void
{
    global $lang, $l, $site_sess;
    $e = 'fourcmsAdminEscape';
    $page = $state['tag_page'] = (int) $list['page'];
    $pages = max(1, (int) ceil($list['total'] / 50));
    ?>
    <section class="card" aria-labelledby="tag-list-title">
        <div class="card-header fourcms-tag-toolbar">
            <h2 class="card-title" id="tag-list-title"><?= $e(sprintf($copy['total'], $list['total'])) ?></h2>
            <a class="btn btn-primary" href="<?= fourcmsImagesHref(fourcmsTagsOverviewRoute($state) . '&tag_add=1') ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                <?= $e($copy['add']) ?>
            </a>
        </div>
        <form class="fourcms-tag-search" method="get" action="<?= fourcmsImagesHref('images.php') ?>">
            <?php
            fourcmsTagsAdminHidden(['action' => 'tags', 'tag_sort' => $state['tag_sort'], 'tag_direction' => $state['tag_direction']]);
            if ($site_sess->mode === 'get') {
                fourcmsTagsAdminHidden([SESSION_NAME => $site_sess->session_id]);
            }
            if (is_string($l) && $l !== '') {
                fourcmsTagsAdminHidden(['l' => $l]);
            }
            ?>
            <label class="visually-hidden" for="tag-query"><?= $e($copy['query']) ?></label>
            <input id="tag-query" class="form-control" type="search" name="tag_query" maxlength="255"
                value="<?= $e($state['tag_query']) ?>" placeholder="<?= $e($copy['query']) ?>">
            <label class="visually-hidden" for="tag-usage"><?= $e($copy['usage_filter']) ?></label>
            <select id="tag-usage" class="form-select" name="tag_usage">
                <?php foreach (['' => 'any_usage', 'used' => 'used', 'unused' => 'unused'] as $value => $key): ?>
                    <option value="<?= $value ?>"<?= $state['tag_usage'] === $value ? ' selected' : '' ?>><?= $e($copy[$key]) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn"><?= $e($lang['search']) ?></button>
            <?php if ($state['tag_query'] !== '' || $state['tag_usage'] !== ''): ?>
                <a class="btn btn-ghost-secondary" href="<?= fourcmsImagesHref(fourcmsTagsOverviewRoute(['tag_query' => '', 'tag_page' => 1, 'tag_exact' => '', 'tag_usage' => ''] + $state)) ?>"><?= $e($copy['reset']) ?></a>
            <?php endif; ?>
        </form>
        <?php if (!$list['rows']): ?>
            <p class="card-body mb-0"><?= $e($copy[$state['tag_query'] === '' && $state['tag_usage'] === '' ? 'empty' : 'nomatch']) ?></p>
        <?php else: ?>
            <table class="table table-vcenter card-table fourcms-tag-table">
                <thead><tr>
                    <?php foreach (['name', 'usage'] as $column):
                        $active = $state['tag_sort'] === $column;
                        $ascending = $state['tag_direction'] === 'asc';
                        $direction = $active && $ascending ? 'desc' : 'asc';
                        $sort = ['tag_sort' => $column, 'tag_direction' => $direction, 'tag_page' => 1] + $state;
                        ?>
                        <th scope="col"<?= $active ? ' aria-sort="' . ($ascending ? 'ascending' : 'descending') . '"' : '' ?>>
                            <a href="<?= fourcmsImagesHref(fourcmsTagsOverviewRoute($sort)) ?>">
                                <?= $e($copy[$column]) ?><?php if ($active): ?> <span aria-hidden="true"><?= $ascending ? '↑' : '↓' ?></span><?php endif; ?>
                            </a>
                        </th>
                    <?php endforeach; ?>
                    <th scope="col"><span class="visually-hidden"><?= $e($copy['actions']) ?></span></th>
                </tr></thead>
                <tbody>
                    <?php foreach ($list['rows'] as $row):
                        $name = $row['name'];
                        $usage = (int) $row['usage'];
                        $id = (int) $row['id'];
                        $images = 'images.php?' . http_build_query(['action' => 'findimages', 'exact_tag_id' => $id] + $state, '', '&', PHP_QUERY_RFC3986);
                        $edit = fourcmsTagsOverviewRoute($state) . '&tag_id=' . $id;
                        ?>
                        <tr id="tag-<?= $id ?>">
                            <th scope="row"><?= $e($name) ?></th>
                            <td>
                                <?php if ($usage > 0): ?>
                                    <a class="fourcms-tag-count" href="<?= fourcmsImagesHref($images) ?>" aria-label="<?= $e(sprintf($copy['images'], $name, $usage)) ?>"><?= $usage ?></a>
                                <?php else: ?><span class="fourcms-tag-count text-secondary">0</span><?php endif; ?>
                            </td>
                            <td class="fourcms-tag-action">
                                <a class="btn btn-icon btn-ghost-secondary" href="<?= fourcmsImagesHref($edit) ?>" aria-label="<?= $e(sprintf($copy['edit'], $name)) ?>" title="<?= $e($copy['rename']) ?>">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 16 11-11a2.1 2.1 0 0 1 4 4L8 20H4zM13 7l4 4"/></svg>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
    <?php if ($pages > 1): ?>
        <nav class="fourcms-images-pagination" aria-label="<?= $e(sprintf($copy['page'], $page, $pages)) ?>">
            <?php if ($page > 1): ?><a class="btn" rel="prev" href="<?= fourcmsImagesHref(fourcmsTagsOverviewRoute(['tag_page' => $page - 1] + $state)) ?>"><?= $e($copy['prev']) ?></a><?php endif; ?>
            <span><?= $e(sprintf($copy['page'], $page, $pages)) ?></span>
            <?php if ($page < $pages): ?><a class="btn" rel="next" href="<?= fourcmsImagesHref(fourcmsTagsOverviewRoute(['tag_page' => $page + 1] + $state)) ?>"><?= $e($copy['next']) ?></a><?php endif; ?>
        </nav>
    <?php endif;
}

function fourcmsTagsAdminRenameView(array $state, int $id, string $current, string $name, ?array $preview, array $copy, ?string $error = null): void
{
    $e = 'fourcmsAdminEscape';
    $back = fourcmsTagsOverviewRoute($state);
    ?>
    <form class="card" method="post" action="<?= fourcmsImagesHref('images.php') ?>">
        <?php fourcmsImagesToken();
        fourcmsTagsAdminHidden($state + ['action' => 'tags', 'tag_id' => $id, 'tag_step' => $preview ? 'confirm' : 'preview']); ?>
        <div class="card-header"><h2 class="card-title"><?= $e($preview ? $copy['review'] : sprintf($copy['edit'], $current)) ?></h2></div>
        <div class="card-body">
            <?php if ($preview): ?>
                <?php fourcmsTagsAdminHidden(['tag_name' => $preview['new'], 'tag_revision' => $preview['revision']]); ?>
                <dl class="fourcms-images-fields mb-0">
                    <?php foreach (['old', 'new', 'published', 'pending'] as $key): ?>
                        <div><dt><?= $e($copy[$key]) ?></dt><dd><?= $e((string) $preview[$key]) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            <?php else: ?>
                <label class="form-label" for="tag-name"><?= $e($copy['new']) ?></label>
                <input class="form-control" id="tag-name" name="tag_name" value="<?= $e($name) ?>" required<?= in_array($error, ['invalid', 'conflict'], true) ? ' aria-invalid="true" aria-describedby="tag-error"' : '' ?>>
            <?php endif; ?>
        </div>
        <div class="card-footer fourcms-images-actions">
            <a class="btn" href="<?= fourcmsImagesHref($back) ?>"><?= $e($copy['back']) ?></a>
            <?php if ($preview): ?><a class="btn" href="<?= fourcmsImagesHref($back . '&tag_id=' . $id) ?>"><?= $e($copy['edit_again']) ?></a><?php endif; ?>
            <button type="submit" class="btn btn-primary"><?= $e($copy[$preview ? 'confirm' : 'preview']) ?></button>
        </div>
    </form>
    <?php
}

function fourcmsTagsAdminAddView(array $state, string $name, array $copy, ?string $error): void
{
    $e = 'fourcmsAdminEscape';
    ?>
    <form class="card fourcms-tag-form" method="post" action="<?= fourcmsImagesHref('images.php') ?>">
        <?php fourcmsImagesToken();
        fourcmsTagsAdminHidden($state + ['action' => 'tags', 'tag_step' => 'create']); ?>
        <div class="card-body">
            <label class="form-label" for="tag-name"><?= $e($copy['name']) ?></label>
            <input class="form-control" id="tag-name" name="tag_name" value="<?= $e($name) ?>" maxlength="255"
                autocomplete="off" required aria-describedby="tag-create-help<?= $error ? ' tag-error' : '' ?>"<?= $error ? ' aria-invalid="true"' : '' ?>>
            <p class="form-hint" id="tag-create-help"><?= $e($copy['create_help']) ?></p>
        </div>
        <div class="card-footer fourcms-images-actions">
            <a class="btn" href="<?= fourcmsImagesHref(fourcmsTagsOverviewRoute($state)) ?>"><?= $e($copy['cancel']) ?></a>
            <button type="submit" class="btn btn-primary"><?= $e($copy['add']) ?></button>
        </div>
    </form>
    <?php
}

function fourcmsTagsAdminRedirect(array $state, array $result, string $receiptKey): never
{
    global $site_sess, $user_info;
    $receipts = (array) $site_sess->get_session_var('fourcms_tag_renames');
    $receipts[$receiptKey] = ['account' => (int) $user_info['user_id']] + $result;
    $site_sess->set_session_var('fourcms_tag_renames', array_slice($receipts, -12, null, true));
    $location = fourcmsTagsOverviewRoute($state) . '&tag_receipt=' . $receiptKey;
    header('Location: ' . $site_sess->url($location, '&'), true, 303);
    exit;
}

function fourcmsTagsAdminPage(array $input): never
{
    global $lang, $site_sess, $user_info;
    $copy = fourcmsTagsAdminCopy();
    $state = fourcmsTagsOverviewState([]);
    $id = null;
    $current = $preview = $receipt = $list = $error = null;
    $name = '';
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    $adding = ($method === 'GET' && ($input['tag_add'] ?? null) === '1')
        || ($method === 'POST' && ($input['tag_step'] ?? null) === 'create');
    try {
        $state = fourcmsTagsOverviewState($input);
        if (!in_array($method, ['GET', 'POST'], true) || ($method === 'GET' && isset($input['tag_step']))) {
            throw new DomainException('method');
        }
        if ($method === 'POST') {
            csrf_check();
        }
        if ($adding) {
            fourcmsTagRequireAdmin();
            if ($method === 'POST') {
                $name = is_string($input['tag_name'] ?? null) ? $input['tag_name'] : '';
                $receiptKey = bin2hex(random_bytes(16));
                try {
                    $result = fourcmsTagsAdminCreate($name);
                } catch (DomainException $exception) {
                    if ($exception->getMessage() === 'invalid') {
                        throw new DomainException('invalid_create', 0, $exception);
                    }
                    throw $exception;
                }
                fourcmsTagsAdminRedirect(['tag_query' => $result['new'], 'tag_exact' => '1'], $result, $receiptKey);
            }
        } elseif (isset($input['tag_id']) || $method === 'POST') {
            $id = filter_var($input['tag_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                throw new DomainException('missing');
            }
            $current = fourcmsTagsAdminName($id);
            $name = $current;
            if ($method === 'POST') {
                $name = $input['tag_name'] ?? null;
                if (!is_string($name)) {
                    $name = '';
                    throw new DomainException('invalid');
                }
                $step = $input['tag_step'] ?? null;
                if ($step === 'preview') {
                    $preview = fourcmsTagsAdminRenamePreview($id, $name);
                } elseif ($step === 'confirm') {
                    $revision = $input['tag_revision'] ?? null;
                    if (!is_string($revision) || $revision === '') {
                        throw new DomainException('stale');
                    }
                    $receiptKey = bin2hex(random_bytes(16));
                    $result = fourcmsTagsAdminRename($id, $name, $revision);
                    fourcmsTagsAdminRedirect($state, $result, $receiptKey);
                } else {
                    throw new DomainException('method');
                }
            }
        } else {
            if (is_string($input['tag_receipt'] ?? null) && preg_match('/\A[a-f0-9]{32}\z/', $input['tag_receipt'])) {
                $receipts = (array) $site_sess->get_session_var('fourcms_tag_renames');
                $stored = $receipts[$input['tag_receipt']] ?? null;
                if (is_array($stored) && $stored['account'] === (int) $user_info['user_id']) {
                    $receipt = $stored;
                    unset($receipts[$input['tag_receipt']]);
                    $site_sess->set_session_var('fourcms_tag_renames', $receipts);
                }
            }
            $list = fourcmsTagsAdminList(
                $state['tag_query'], $state['tag_sort'], $state['tag_direction'], $state['tag_page'],
                $state['tag_exact'] === '1', $state['tag_usage'],
            );
        }
    } catch (DomainException $exception) {
        $code = $exception->getMessage();
        $error = in_array($code, ['method', 'filters', 'invalid', 'invalid_create', 'missing', 'conflict', 'stale', 'busy'], true) ? $code : 'failure';
        if ($error === 'method') {
            header('Allow: GET, POST');
        }
        http_response_code(match ($error) {
            'method' => 405, 'missing' => 404, 'conflict', 'stale', 'busy' => 409, 'failure' => 503, default => 422,
        });
    } catch (RuntimeException | Random\RandomException) {
        $error = 'failure';
        http_response_code(503);
    }
    header('Cache-Control: private, no-store');
    $page = $adding
        ? ['title' => $copy['add'], 'sectionView' => 'tag-add', 'parentLabel' => $lang['field_keywords'], 'parentRoute' => fourcmsTagsOverviewRoute($state)]
        : ['title' => $lang['field_keywords']];
    show_admin_header('<link rel="stylesheet" href="' . fourcmsAdminEscape(ROOT_PATH . 'admin/fourcms-admin-images.css?v=6a56efec8bdf') . '">', $page);
    ?>
    <div class="fourcms-images fourcms-tags">
        <?php if ($receipt):
            $message = isset($receipt['old'])
                ? sprintf($copy['saved'], $receipt['old'], $receipt['new'])
                : sprintf($copy['created'], $receipt['new']);
            ?>
            <p role="status" class="alert alert-success"><?= fourcmsAdminEscape($message) ?></p>
        <?php endif; ?>
        <?php if ($error): ?><p id="tag-error" role="alert" class="alert alert-danger"><?= fourcmsAdminEscape($copy[$error]) ?></p><?php endif; ?>
        <?php
        if ($list !== null) {
            fourcmsTagsAdminListView($state, $list, $copy);
        } elseif ($adding && in_array($error, [null, 'invalid_create', 'conflict'], true)) {
            fourcmsTagsAdminAddView($state, $name, $copy, $error);
        } elseif ($current !== null && in_array($error, [null, 'invalid', 'conflict', 'stale', 'busy'], true)) {
            fourcmsTagsAdminRenameView($state, $id, $current, $name, $preview, $copy, $error);
        } else {
            echo '<p><a class="btn" href="' . fourcmsImagesHref(fourcmsTagsOverviewRoute($state)) . '">' . fourcmsAdminEscape($copy['back']) . '</a></p>';
        }
        ?>
    </div>
    <?php
    show_admin_footer();
    exit;
}
