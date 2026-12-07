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
            'intro' => 'Tags bündeln Bilder über Kategorien hinweg. Umbenennen aktualisiert alle Zuordnungen.',
            'synonym_add' => 'Synonym hinzufügen',
            'synonym_name' => 'Synonymname',
            'synonyms' => 'Synonyme',
            'synonym_review' => 'Verknüpfung prüfen',
            'synonym_confirm' => 'Synonym bestätigen',
            'synonym_merge' => 'Zusammenführung bestätigen',
            'main_tag' => 'Haupttag',
            'synonym_saved' => '„%s“ verweist jetzt auf „%s“.',
            'synonym_help' => 'Bestehende Zuordnungen gehen auf den Haupttag über. Doppelte Zuordnungen werden zusammengeführt.',
            'add' => 'Tag hinzufügen', 'created' => '„%s“ wurde hinzugefügt.', 'actions' => 'Aktionen',
            'any_usage' => 'Alle Tags', 'used' => 'Mit Bildern', 'unused' => 'Ohne Bilder', 'usage_filter' => 'Bildzuordnung',
            'invalid_create' => 'Gib einen Namen mit höchstens 255 Zeichen ein. Kommas und Steuerzeichen sind unzulässig.',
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
            'intro' => 'Las etiquetas agrupan imágenes entre categorías. Al renombrar se actualizan todas las asignaciones.',
            'synonym_add' => 'Añadir sinónimo',
            'synonym_name' => 'Nombre del sinónimo',
            'synonyms' => 'Sinónimos',
            'synonym_review' => 'Revisar vinculación',
            'synonym_confirm' => 'Confirmar sinónimo',
            'synonym_merge' => 'Confirmar fusión',
            'main_tag' => 'Etiqueta principal',
            'synonym_saved' => '«%s» ahora apunta a «%s».',
            'synonym_help' => 'Las asignaciones existentes pasan a la etiqueta principal y se combinan las duplicadas.',
            'add' => 'Añadir etiqueta', 'created' => 'Se ha añadido «%s».', 'actions' => 'Acciones',
            'any_usage' => 'Todas las etiquetas', 'used' => 'Con imágenes', 'unused' => 'Sin imágenes', 'usage_filter' => 'Asignación de imágenes',
            'invalid_create' => 'Introduce hasta 255 caracteres, sin comas ni caracteres de control.',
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
            'intro' => 'Tags group images across categories. Renaming updates every assignment.',
            'synonym_add' => 'Add synonym',
            'synonym_name' => 'Synonym name',
            'synonyms' => 'Synonyms',
            'synonym_review' => 'Review link',
            'synonym_confirm' => 'Confirm synonym',
            'synonym_merge' => 'Confirm merge',
            'main_tag' => 'Main tag',
            'synonym_saved' => '“%s” now points to “%s”.',
            'synonym_help' => 'Existing assignments move to the main tag. Duplicate assignments are combined.',
            'add' => 'Add tag', 'created' => 'Added “%s”.', 'actions' => 'Actions',
            'any_usage' => 'All tags', 'used' => 'With images', 'unused' => 'Without images', 'usage_filter' => 'Image assignment',
            'invalid_create' => 'Enter up to 255 characters, without commas or control characters.',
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

function fourcmsTagsAdminListView(array $state, array $list, array $copy, ?int $editing): void
{
    global $lang, $l, $site_sess;
    $e = 'fourcmsAdminEscape';
    $page = $state['tag_page'] = (int) $list['page'];
    $pages = max(1, (int) ceil($list['total'] / 50));
    ?>
    <section class="fourcms-acp-panel" aria-labelledby="tag-list-title">
        <div class="fourcms-acp-panel-header"><h2 class="fourcms-acp-panel-title" id="tag-list-title"><?= $e(sprintf($copy['total'], $list['total'])) ?></h2></div>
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
            <div class="fourcms-acp-empty">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13 13 20 4 11V4h7z"/><circle cx="8.5" cy="8.5" r="1"/></svg>
                <p class="fourcms-acp-empty-title"><?= $e($copy[$state['tag_query'] === '' && $state['tag_usage'] === '' ? 'empty' : 'nomatch']) ?></p>
            </div>
        <?php else: ?>
            <table class="table fourcms-acp-table fourcms-tag-table" data-responsive>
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
                        $edit = fourcmsTagsOverviewRoute($state) . '&tag_id=' . $id . '#tag-editor';
                        ?>
                        <tr id="tag-<?= $id ?>" tabindex="-1"<?= $editing === $id ? ' class="fourcms-tag-editing"' : '' ?>>
                            <th scope="row" class="fourcms-acp-cell-primary" data-label="<?= $e($copy['name']) ?>"><?= $e($name) ?></th>
                            <td data-label="<?= $e($copy['usage']) ?>">
                                <?php if ($usage > 0): ?>
                                    <a class="fourcms-tag-count" href="<?= fourcmsImagesHref($images) ?>" aria-label="<?= $e(sprintf($copy['images'], $name, $usage)) ?>"><?= $usage ?></a>
                                <?php else: ?><span class="fourcms-tag-count text-secondary">0</span><?php endif; ?>
                            </td>
                            <td class="fourcms-tag-action fourcms-acp-cell-actions" data-label="<?= $e($copy['actions']) ?>">
                                <a class="fourcms-acp-icon-action" href="<?= fourcmsImagesHref($edit) ?>" aria-label="<?= $e(sprintf($copy['edit'], $name)) ?>" title="<?= $e($copy['rename']) ?>"<?= $editing === $id ? ' aria-current="true"' : '' ?>>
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

function fourcmsTagsAdminEditor(array $state, string $name, array $copy, ?string $error, ?int $id, ?string $current, ?array $preview, bool $synonym): void
{
    $e = 'fourcmsAdminEscape';
    $creating = $current === null;
    $back = fourcmsTagsOverviewRoute($state);
    $step = $creating ? 'create' : ($preview ? 'confirm' : 'preview');
    $fields = $state + ['action' => 'tags', 'tag_step' => $step];
    if (!$creating) {
        $fields['tag_id'] = $id;
        if ($synonym) {
            $fields['tag_synonym'] = '1';
        }
    }
    $fieldError = in_array($error, ['invalid', 'invalid_create', 'conflict'], true);
    $title = match (true) {
        $creating => $copy['add'],
        $synonym => ($preview ? $copy['synonym_review'] : $copy['synonym_add']) . ' · ' . $current,
        default => $preview ? $copy['review'] : sprintf($copy['edit'], $current),
    };
    $existingSynonyms = $id === null ? [] : fourcmsTagSynonyms($id);
    $usedSynonym = $synonym && $preview !== null && $preview['published'] + $preview['pending'] > 0;
    ?>
    <form class="card fourcms-tag-editor" id="tag-editor" tabindex="-1" aria-labelledby="tag-editor-title"
        method="post" action="<?= fourcmsImagesHref('images.php') ?>">
        <?php fourcmsImagesToken();
        fourcmsTagsAdminHidden($fields); ?>
        <div class="card-body">
            <?php if ($fieldError): ?>
                <p id="tag-error" role="alert" class="alert alert-danger"><?= $e($copy[$error]) ?></p>
            <?php endif; ?>
            <h2 class="card-title" id="tag-editor-title" tabindex="-1"><?= $e($title) ?></h2>
            <?php if ($existingSynonyms !== []): ?>
                <p><?= $e($copy['synonyms']) ?> · <?= $e(implode(', ', $existingSynonyms)) ?></p>
            <?php endif; ?>
            <?php if ($preview): ?>
                <?php if ($usedSynonym): ?>
                    <p><?= $e($copy['synonym_help']) ?></p>
                <?php endif; ?>
                <?php fourcmsTagsAdminHidden(['tag_name' => $preview['new'], 'tag_revision' => $preview['revision']]); ?>
                <dl class="fourcms-images-fields">
                    <?php foreach (['old', 'new', 'published', 'pending'] as $key): ?>
                        <div><dt><?= $e($copy[$synonym && $key === 'old' ? 'main_tag' : ($synonym && $key === 'new' ? 'synonym_name' : $key)]) ?></dt><dd><?= $e((string) $preview[$key]) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            <?php endif; ?>
            <div class="fourcms-tag-editor-controls">
                <?php if (!$preview): ?>
                    <div class="fourcms-tag-field">
                        <label class="form-label" for="tag-name"><?= $e($copy[$creating ? 'name' : ($synonym ? 'synonym_name' : 'new')]) ?></label>
                        <input class="form-control" id="tag-name" name="tag_name" value="<?= $e($name) ?>"
                            autocomplete="off" required<?= $creating ? ' maxlength="255"' : '' ?><?= $fieldError ? ' aria-invalid="true" aria-describedby="tag-error"' : '' ?>>
                    </div>
                <?php endif; ?>
                <?php if (!$creating): ?>
                    <?php if (!$synonym && !$preview && fourcmsTagSynonymsAvailable()): ?>
                        <a class="btn btn-ghost-secondary" href="<?= fourcmsImagesHref($back . '&tag_id=' . $id . '&tag_synonym=1#tag-editor') ?>"><?= $e($copy['synonym_add']) ?></a>
                    <?php endif; ?>
                    <a class="btn btn-ghost-secondary" href="<?= fourcmsImagesHref($back . '#tag-' . $id) ?>"><?= $e($copy['back']) ?></a>
                <?php endif; ?>
                <?php if ($preview): ?>
                    <button class="btn" type="submit" name="tag_revise" value="1"><?= $e($copy['edit_again']) ?></button>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary"><?= $e($copy[match ($step) {
                    'create' => 'add', 'preview' => $synonym ? 'synonym_review' : 'preview',
                    'confirm' => $synonym ? ($usedSynonym ? 'synonym_merge' : 'synonym_confirm') : 'confirm',
                }]) ?></button>
            </div>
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

function fourcmsTagsAdminReceipt(mixed $key): ?array
{
    global $site_sess, $user_info;
    if (!is_string($key) || !preg_match('/\A[a-f0-9]{32}\z/', $key)) {
        return null;
    }
    $receipts = (array) $site_sess->get_session_var('fourcms_tag_renames');
    $receipt = $receipts[$key] ?? null;
    if (!is_array($receipt) || $receipt['account'] !== (int) $user_info['user_id']) {
        return null;
    }
    unset($receipts[$key]);
    $site_sess->set_session_var('fourcms_tag_renames', $receipts);
    return $receipt;
}

function fourcmsTagsAdminSubmit(string $step, array $state, ?int $id, string $name, mixed $revision, bool $synonym): ?array
{
    global $site_sess;
    if ($step === 'preview' && $id !== null) {
        $preview = fourcmsTagsAdminRenamePreview($id, $name, $synonym);
        if ($synonym) {
            $ticket = bin2hex(random_bytes(16));
            $reviews = (array) $site_sess->get_session_var('fourcms_synonym_reviews');
            $reviews[$ticket] = ['revision' => $preview['revision'], 'expires' => time() + 900];
            $site_sess->set_session_var('fourcms_synonym_reviews', array_slice($reviews, -12, null, true));
            $preview['revision'] = $ticket;
        }
        return $preview;
    }
    if ($step === 'create') {
        $receiptKey = bin2hex(random_bytes(16));
        $name = fourcmsTagsAdminCreate($name);
        fourcmsTagsAdminRedirect(['tag_query' => $name, 'tag_exact' => '1'], ['new' => $name], $receiptKey);
    }
    if ($step !== 'confirm' || $id === null) {
        throw new DomainException('method');
    }
    if (!is_string($revision) || $revision === '') {
        throw new DomainException('stale');
    }
    if ($synonym) {
        $reviews = (array) $site_sess->get_session_var('fourcms_synonym_reviews');
        $review = $reviews[$revision] ?? null;
        if ($review === null || $review['expires'] < time()) {
            throw new DomainException('stale');
        }
        unset($reviews[$revision]);
        $site_sess->set_session_var('fourcms_synonym_reviews', $reviews);
        $revision = $review['revision'];
    }
    $receiptKey = bin2hex(random_bytes(16));
    $result = fourcmsTagsAdminRename($id, $name, $revision, $synonym);
    if ($synonym) {
        $tagQuery = preg_match('/\A[^\p{Cc}]{1,255}\z/u', $result['old']) ? ['tag_query' => $result['old'], 'tag_exact' => '1'] : [];
        fourcmsTagsAdminRedirect($tagQuery, $result + ['synonym' => true], $receiptKey);
    }
    if ($state['tag_exact'] === '1' && $state['tag_query'] === $result['old']) {
        $searchable = preg_match('/\A[^\p{Cc}]{1,255}\z/u', $result['new']);
        $state['tag_query'] = $searchable ? $result['new'] : '';
        $state['tag_exact'] = $searchable ? '1' : '';
    }
    fourcmsTagsAdminRedirect($state, $result, $receiptKey);
}

function fourcmsTagsAdminPage(array $input): never
{
    global $lang;
    $copy = fourcmsTagsAdminCopy();
    $state = fourcmsTagsOverviewState([]);
    $id = $current = $preview = $receipt = $list = $error = null;
    $name = '';
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    $step = $input['tag_step'] ?? null;
    $synonym = ($input['tag_synonym'] ?? null) === '1' && $step !== 'create';

    try {
        $state = fourcmsTagsOverviewState($input);
        if (!in_array($method, ['GET', 'POST'], true) || ($method === 'GET' && isset($input['tag_step']))) {
            throw new DomainException('method');
        }
        if ($method === 'POST') {
            csrf_check();
            if (!is_string($step) || !in_array($step, ['create', 'preview', 'confirm'], true)) {
                throw new DomainException('method');
            }
        }
        if ($step !== 'create' && (isset($input['tag_id']) || $method === 'POST')) {
            $id = fourcmsTagId($input['tag_id'] ?? null) ?? throw new DomainException('missing');
            $current = fourcmsTagsAdminName($id);
            $name = $synonym ? '' : $current;
        }
        if ($method === 'POST') {
            $name = is_string($input['tag_name'] ?? null) ? $input['tag_name'] : '';
            $revising = $step === 'confirm' && ($input['tag_revise'] ?? null) === '1';
            if (!$revising) {
                $preview = fourcmsTagsAdminSubmit($step, $state, $id, $name, $input['tag_revision'] ?? null, $synonym);
            }
        } elseif ($current === null) {
            $receipt = fourcmsTagsAdminReceipt($input['tag_receipt'] ?? null);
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

    if ($error !== 'failure') {
        try {
            $list = fourcmsTagsAdminList(
                $state['tag_query'], $state['tag_sort'], $state['tag_direction'], $state['tag_page'],
                $state['tag_exact'] === '1', $state['tag_usage'],
            );
            $state['tag_page'] = (int) $list['page'];
        } catch (RuntimeException) {
            $error = 'failure';
            http_response_code(503);
        }
    }
    header('Cache-Control: private, no-store');
    show_admin_header('<link rel="stylesheet" href="' . fourcmsAdminEscape(ROOT_PATH . 'admin/fourcms-admin-images.css?v=8be4dd7282ca') . '">',
        ['title' => $lang['field_keywords']]);
    $e = 'fourcmsAdminEscape';
    ?>
    <div class="fourcms-images fourcms-tags">
        <p class="fourcms-acp-lead"><?= $e($copy['intro']) ?></p>
        <?php if ($receipt):
            $message = match (true) {
                isset($receipt['synonym']) => sprintf($copy['synonym_saved'], $receipt['new'], $receipt['old']),
                isset($receipt['old']) => sprintf($copy['saved'], $receipt['old'], $receipt['new']),
                default => sprintf($copy['created'], $receipt['new']),
            };
            ?>
            <p role="status" class="alert alert-success"><?= $e($message) ?></p>
        <?php endif; ?>
        <?php if ($error && !in_array($error, ['invalid', 'invalid_create', 'conflict'], true)): ?>
            <p role="alert" class="alert alert-danger"><?= $e($copy[$error]) ?></p>
        <?php endif; ?>
        <?php if ($list !== null): ?>
            <?php if ($current !== null || in_array($error, [null, 'invalid_create', 'conflict'], true)): ?>
                <?php fourcmsTagsAdminEditor($state, $name, $copy, $error, $id, $current, $preview, $synonym); ?>
            <?php endif; ?>
            <?php fourcmsTagsAdminListView($state, $list, $copy, $current === null ? null : $id); ?>
        <?php endif; ?>
    </div>
    <?php
    show_admin_footer();
    exit;
}
