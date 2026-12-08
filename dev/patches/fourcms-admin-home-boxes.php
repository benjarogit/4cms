<?php

define('IN_CP', 1);
define('ROOT_PATH', './../');
require ROOT_PATH . 'admin/admin_global.php';
require ROOT_PATH . 'includes/fourcms-home-boxes.php';

fourcmsHomeBoxSchema();
$escape = 'fourcmsAdminEscape';
$copy = match ($config['language_dir'] ?? '') {
    'deutsch' => [
        'title' => 'Startseiten-Boxen', 'intro' => 'Inhaltsbausteine für die Startseite. Position und Reihenfolge bestimmen den Platz zwischen den Bereichen; deaktivierte oder leere Boxen werden ausgeblendet.',
        'add' => 'Box hinzufügen', 'seed' => 'Standardboxen anlegen', 'edit' => 'Box bearbeiten', 'name' => 'Name', 'controller' => 'Inhalt',
        'name_en' => 'Name (Englisch)', 'name_de' => 'Name (Deutsch)', 'name_required' => 'Gib mindestens einen Namen an.',
        'controller_categories' => 'Bilder aus ausgewählten Kategorien', 'position' => 'Position', 'order' => 'Reihenfolge',
        'limit' => 'Bilder', 'categories' => 'Kategorien', 'disabled' => 'Box ist deaktiviert', 'save' => 'Speichern',
        'cancel' => 'Abbrechen', 'delete' => 'Löschen', 'delete_confirm' => 'Box löschen?', 'delete_hint' => 'Die Box wird entfernt; Bilder und Kategorien bleiben erhalten.',
        'empty' => 'Noch keine Boxen angelegt.', 'empty_hint' => 'Lege eine Box an oder ergänze die Standardboxen.', 'saved' => 'Box gespeichert.', 'deleted' => 'Box gelöscht.', 'toggled' => 'Status geändert.',
        'invalid' => 'Prüfe die markierten Felder.', 'missing' => 'Die Box wurde nicht gefunden.',
        'positions' => ['1 · ganz oben', '2 · bei den Top-Bildern', '3 · bei den neuen Bildern', '4 · bei den Kategorien', '5 · ganz unten'],
        'status' => 'Status', 'enabled' => 'Aktiv', 'disabled_state' => 'Inaktiv', 'actions' => 'Aktionen',
        'no_categories' => 'Keine Kategorien ausgewählt; die Box wird ausgeblendet.',
    ],
    'spanish' => [
        'title' => 'Cajas de la portada', 'intro' => 'Bloques de contenido para la portada. La posición y el orden determinan su lugar; las cajas desactivadas o vacías se ocultan.',
        'add' => 'Añadir caja', 'seed' => 'Crear cajas estándar', 'edit' => 'Editar caja', 'name' => 'Nombre', 'controller' => 'Contenido',
        'name_en' => 'Nombre (inglés)', 'name_de' => 'Nombre (alemán)', 'name_required' => 'Introduce al menos un nombre.',
        'controller_categories' => 'Imágenes de categorías seleccionadas', 'position' => 'Posición', 'order' => 'Orden',
        'limit' => 'Imágenes', 'categories' => 'Categorías', 'disabled' => 'La caja está desactivada', 'save' => 'Guardar',
        'cancel' => 'Cancelar', 'delete' => 'Eliminar', 'delete_confirm' => '¿Eliminar la caja?', 'delete_hint' => 'La caja se elimina; las imágenes y categorías se conservan.',
        'empty' => 'Todavía no hay cajas.', 'empty_hint' => 'Crea una caja o añade las cajas estándar.', 'saved' => 'Caja guardada.', 'deleted' => 'Caja eliminada.', 'toggled' => 'Estado cambiado.',
        'invalid' => 'Revisa los campos marcados.', 'missing' => 'No se encontró la caja.',
        'positions' => ['1 · arriba del todo', '2 · junto a las más vistas', '3 · junto a las nuevas', '4 · junto a las categorías', '5 · abajo del todo'],
        'status' => 'Estado', 'enabled' => 'Activa', 'disabled_state' => 'Inactiva', 'actions' => 'Acciones',
        'no_categories' => 'No hay categorías seleccionadas; la caja queda oculta.',
    ],
    default => [
        'title' => 'Home page boxes', 'intro' => 'Content blocks for the home page. Position and order decide their place; disabled or empty boxes are hidden.',
        'add' => 'Add box', 'seed' => 'Create standard boxes', 'edit' => 'Edit box', 'name' => 'Name', 'controller' => 'Content',
        'name_en' => 'Name (English)', 'name_de' => 'Name (German)', 'name_required' => 'Enter at least one name.',
        'controller_categories' => 'Images from selected categories', 'position' => 'Position', 'order' => 'Order',
        'limit' => 'Images', 'categories' => 'Categories', 'disabled' => 'Box is disabled', 'save' => 'Save',
        'cancel' => 'Cancel', 'delete' => 'Delete', 'delete_confirm' => 'Delete box?', 'delete_hint' => 'The box is removed; images and categories stay.',
        'empty' => 'No boxes yet.', 'empty_hint' => 'Add a box or create the standard set.', 'saved' => 'Box saved.', 'deleted' => 'Box deleted.', 'toggled' => 'Status changed.',
        'invalid' => 'Review the marked fields.', 'missing' => 'The box was not found.',
        'positions' => ['1 · at the top', '2 · with the top images', '3 · with the new images', '4 · with the categories', '5 · at the bottom'],
        'status' => 'Status', 'enabled' => 'Active', 'disabled_state' => 'Inactive', 'actions' => 'Actions',
        'no_categories' => 'No categories selected; the box stays hidden.',
    ],
};
$choices = fourcmsHomeBoxCategoryChoices();
$types = fourcmsHomeBoxTypeLabels((string) ($config['language_dir'] ?? ''));
$shortTypes = fourcmsHomeBoxTypeShortLabels((string) ($config['language_dir'] ?? ''));

function fourcmsHomeBoxInput(array $source, string $key, string $default = ''): string
{
    $value = $source[$key] ?? $default;
    return is_string($value) ? $value : $default;
}

function fourcmsHomeBoxForm(array $box, array $choices, array $copy, array $types): void
{
    $e = 'fourcmsAdminEscape';
    $type = (string) ($box['box_controller'] ?? 'selected');
    $selected = fourcmsHomeBoxCategories((string) ($box['box_categories'] ?? ''));
    $disabled = (int) ($box['box_disabled'] ?? 0) === 1;
    ?>
    <form class="card" method="post" action="homeboxes.php">
        <div class="card-body d-grid gap-3">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="box_id" value="<?= (int) ($box['box_id'] ?? 0) ?>">
            <?= csrf_form_input() ?>
            <div class="row g-3">
                <label class="form-label col-md-6" for="box-name-en"><?= $e($copy['name_en']) ?>
                    <input class="form-control" id="box-name-en" name="box_name_en" maxlength="190"
                        value="<?= $e(fourcmsHomeBoxInput($box, 'box_name_en', fourcmsHomeBoxInput($box, 'box_name'))) ?>">
                </label>
                <label class="form-label col-md-6" for="box-name-de"><?= $e($copy['name_de']) ?>
                    <input class="form-control" id="box-name-de" name="box_name_de" maxlength="190"
                        value="<?= $e(fourcmsHomeBoxInput($box, 'box_name_de', fourcmsHomeBoxInput($box, 'box_name'))) ?>">
                </label>
            </div>
            <p class="form-hint"><?= $e($copy['name_required']) ?></p>
            <label class="form-label" for="box-controller"><?= $e($copy['controller']) ?>
                <select class="form-select" id="box-controller" name="box_controller" data-box-controller>
                    <?php foreach ($types as $value => $label): ?>
                        <option value="<?= $e($value) ?>" <?= $type === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="row g-3">
                <label class="form-label col-sm-6" for="box-position"><?= $e($copy['position']) ?>
                    <select class="form-select" id="box-position" name="box_position">
                        <?php foreach ($copy['positions'] as $index => $label): ?>
                            <option value="<?= $index + 1 ?>" <?= (int) ($box['box_position'] ?? 2) === $index + 1 ? 'selected' : '' ?>><?= $e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="form-label col-sm-3" for="box-order"><?= $e($copy['order']) ?>
                    <input class="form-control" id="box-order" name="box_order" type="number" min="0" max="9999" value="<?= (int) ($box['box_order'] ?? 10) ?>">
                </label>
                <label class="form-label col-sm-3 box-image-option" for="box-limit"><?= $e($copy['limit']) ?>
                    <input class="form-control" id="box-limit" name="box_limit" type="number" min="1" max="24" value="<?= (int) ($box['box_limit'] ?? 8) ?>">
                </label>
            </div>
            <label class="form-label box-image-option" for="box-categories"><?= $e($copy['categories']) ?>
                <select class="form-select" id="box-categories" name="box_categories[]" multiple size="8">
                    <?php foreach ($choices as $id => $label): ?>
                        <option value="<?= $id ?>" <?= in_array((int) $id, $selected, true) ? 'selected' : '' ?>><?= $e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <p class="form-hint box-image-option"><?= $e($copy['no_categories']) ?></p>
            <label class="form-check">
                <input class="form-check-input" type="checkbox" name="box_disabled" value="1" <?= $disabled ? 'checked' : '' ?>>
                <span class="form-check-label"><?= $e($copy['disabled']) ?></span>
            </label>
        </div>
        <div class="card-footer d-flex gap-2">
            <button class="btn btn-primary" type="submit"><?= $e($copy['save']) ?></button>
            <a class="btn" href="homeboxes.php"><?= $e($copy['cancel']) ?></a>
        </div>
    </form>
    <?php
}

$method = $_SERVER['REQUEST_METHOD'] ?? '';
$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';
$id = (int) ($_GET['box_id'] ?? $_POST['box_id'] ?? 0);
$done = is_string($_GET['done'] ?? null) ? $_GET['done'] : '';
$message = match ($done) {
    'saved' => $copy['saved'], 'deleted' => $copy['deleted'], 'toggled' => $copy['toggled'], default => '',
};
$error = '';
$rows = fourcmsHomeBoxes(false);

if ($method === 'POST') {
    if (csrf_check() === false) {
        http_response_code(403);
        exit;
    }
    $postAction = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if ($postAction === 'save') {
        $values = [
            'box_name_en' => trim(fourcmsHomeBoxInput($_POST, 'box_name_en')),
            'box_name_de' => trim(fourcmsHomeBoxInput($_POST, 'box_name_de')),
            'box_controller' => fourcmsHomeBoxInput($_POST, 'box_controller'),
            'box_position' => (int) fourcmsHomeBoxInput($_POST, 'box_position', '2'),
            'box_order' => (int) fourcmsHomeBoxInput($_POST, 'box_order', '10'),
            'box_limit' => (int) fourcmsHomeBoxInput($_POST, 'box_limit', '8'),
            'box_disabled' => isset($_POST['box_disabled']) ? 1 : 0,
        ];
        $categoryIds = [];
        foreach ((array) ($_POST['box_categories'] ?? []) as $value) {
            if (is_string($value) && preg_match('/\A[1-9][0-9]{0,9}\z/', $value) === 1) {
                $categoryIds[] = (int) $value;
            }
        }
        $values['box_name'] = $values['box_name_en'] !== '' ? $values['box_name_en'] : $values['box_name_de'];
        $nameLength = static function (string $value): int {
            return function_exists('mb_strlen') ? mb_strlen($value) : (int) preg_match_all('/./us', $value);
        };
        $valid = ($values['box_name_en'] !== '' || $values['box_name_de'] !== '')
            && $nameLength($values['box_name_en']) <= 190 && $nameLength($values['box_name_de']) <= 190
            && array_key_exists($values['box_controller'], $types)
            && $values['box_position'] >= 1 && $values['box_position'] <= 5
            && $values['box_order'] >= 0 && $values['box_order'] <= 9999
            && $values['box_limit'] >= 1 && $values['box_limit'] <= 24
            && array_diff($categoryIds, array_map('intval', array_keys($choices))) === [];
        if (!$valid) {
            $error = $copy['invalid'];
            $box = $values + ['box_id' => $id, 'box_categories' => implode(',', $categoryIds)];
        } else {
            $csv = implode(',', array_values(array_unique($categoryIds)));
            if ($id > 0) {
                fourcmsHomeBoxQuery('UPDATE ' . fourcmsHomeBoxTable() . ' SET box_name=?, box_name_en=?, box_name_de=?,'
                    . ' box_controller=?, box_position=?, box_order=?, box_disabled=?, box_categories=?, box_limit=? WHERE box_id=?',
                    [$values['box_name'], $values['box_name_en'], $values['box_name_de'], $values['box_controller'],
                        $values['box_position'], $values['box_order'], $values['box_disabled'], $csv,
                        $values['box_limit'], $id]);
            } else {
                fourcmsHomeBoxQuery('INSERT INTO ' . fourcmsHomeBoxTable()
                    . ' (box_name, box_name_en, box_name_de, box_controller, box_position, box_order, box_disabled, box_categories, box_limit)'
                    . ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$values['box_name'], $values['box_name_en'], $values['box_name_de'], $values['box_controller'],
                        $values['box_position'], $values['box_order'], $values['box_disabled'], $csv,
                        $values['box_limit']]);
            }
            fourcmsHomeBoxClearCache();
            header('Location: ' . $site_sess->url(ROOT_PATH . 'admin/homeboxes.php?done=saved'), true, 303);
            exit;
        }
        $action = $id > 0 ? 'edit' : 'add';
    } elseif ($postAction === 'seed_standard') {
        $seedEn = fourcmsHomeBoxTypeLabels('english');
        $seedDe = fourcmsHomeBoxTypeLabels('deutsch');
        foreach ([['slider', 1, 10], ['popular', 2, 10], ['latest', 3, 10], ['random', 2, 20], ['categories', 4, 10], ['account', 5, 10]] as [$type, $position, $order]) {
            $existing = fourcmsHomeBoxQuery('SELECT COUNT(*) FROM ' . fourcmsHomeBoxTable() . ' WHERE box_controller=?', [$type]);
            if ((int) ($existing->fetch_row()[0] ?? 0) === 0) {
                fourcmsHomeBoxQuery('INSERT INTO ' . fourcmsHomeBoxTable()
                    . ' (box_name, box_name_en, box_name_de, box_controller, box_position, box_order, box_disabled, box_categories, box_limit)'
                    . ' VALUES (?, ?, ?, ?, ?, ?, 1, \'\', 8)',
                    [$types[$type], $seedEn[$type], $seedDe[$type], $type, $position, $order]);
            }
        }
        fourcmsHomeBoxClearCache();
        header('Location: ' . $site_sess->url(ROOT_PATH . 'admin/homeboxes.php?done=saved'), true, 303);
        exit;
    } elseif ($postAction === 'delete' && $id > 0) {
        fourcmsHomeBoxQuery('DELETE FROM ' . fourcmsHomeBoxTable() . ' WHERE box_id=?', [$id]);
        fourcmsHomeBoxClearCache();
        header('Location: ' . $site_sess->url(ROOT_PATH . 'admin/homeboxes.php?done=deleted'), true, 303);
        exit;
    } elseif ($postAction === 'toggle' && $id > 0) {
        fourcmsHomeBoxQuery('UPDATE ' . fourcmsHomeBoxTable() . ' SET box_disabled = 1 - box_disabled WHERE box_id=?', [$id]);
        fourcmsHomeBoxClearCache();
        header('Location: ' . $site_sess->url(ROOT_PATH . 'admin/homeboxes.php?done=toggled'), true, 303);
        exit;
    }
}

show_admin_header('<link rel="stylesheet" href="' . fourcmsAdminEscape(ROOT_PATH . 'admin/fourcms-admin-images.css') . '">',
    ['title' => $copy['title']]);
?>
<div class="fourcms-images">
    <p class="fourcms-acp-lead"><?= $escape($copy['intro']) ?></p>
    <?php if ($message !== ''): ?><p role="status" class="alert alert-success" data-box-receipt><?= $escape($message) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p role="alert" class="alert alert-danger"><?= $escape($error) ?></p><?php endif; ?>
    <?php if ($action === 'add' || $action === 'edit'): ?>
        <?php
        if (!isset($box)) {
            $box = $action === 'add'
                ? ['box_position' => 2, 'box_order' => 10, 'box_limit' => 8, 'box_disabled' => 0, 'box_categories' => '']
                : [];
        }
        if ($action === 'edit' && $id > 0 && $box === []) {
            foreach ($rows as $row) {
                if ((int) $row['box_id'] === $id) {
                    $box = $row;
                }
            }
        }
        if ($box === []) {
            echo '<p role="alert" class="alert alert-danger">' . $escape($copy['missing']) . '</p>';
        } else {
            echo '<h2 class="h3">' . $escape($action === 'edit' ? $copy['edit'] : $copy['add']) . '</h2>';
            fourcmsHomeBoxForm($box, $choices, $copy, $types);
        }
        ?>
    <?php elseif ($action === 'delete' && $id > 0):
        $target = null;
        foreach ($rows as $row) {
            if ((int) $row['box_id'] === $id) {
                $target = $row;
            }
        }
        if ($target === null): ?>
            <p role="alert" class="alert alert-danger"><?= $escape($copy['missing']) ?></p>
        <?php else: ?>
            <h2 class="h3"><?= $escape($copy['delete_confirm']) ?></h2>
            <p><?= $escape($copy['delete_hint']) ?></p>
            <p><strong><?= $escape(fourcmsHomeBoxDisplayName($target, (string) ($config['language_dir'] ?? ''))) ?></strong></p>
            <form method="post" action="homeboxes.php" class="d-flex gap-2">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="box_id" value="<?= (int) $target['box_id'] ?>">
                <?= csrf_form_input() ?>
                <button class="btn btn-danger" type="submit"><?= $escape($copy['delete']) ?></button>
                <a class="btn" href="homeboxes.php"><?= $escape($copy['cancel']) ?></a>
            </form>
        <?php endif; ?>
    <?php else: ?>
        <section class="fourcms-acp-panel" aria-labelledby="box-list-title">
            <div class="fourcms-acp-panel-header">
                <h2 class="fourcms-acp-panel-title" id="box-list-title"><?= count($rows) ?> <?= $escape($copy['title']) ?></h2>
                <div class="fourcms-acp-toolbar-actions">
                    <a class="btn btn-primary" href="homeboxes.php?action=add"><?= $escape($copy['add']) ?></a>
                    <form method="post" action="homeboxes.php">
                        <input type="hidden" name="action" value="seed_standard">
                        <?= csrf_form_input() ?>
                        <button class="btn btn-outline-secondary" type="submit"><?= $escape($copy['seed']) ?></button>
                    </form>
                </div>
            </div>
            <?php if ($rows === []): ?>
                <div class="fourcms-acp-empty">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v14H4zM4 9h16M9 9v10"/></svg>
                    <p class="fourcms-acp-empty-title"><?= $escape($copy['empty']) ?></p>
                    <p><?= $escape($copy['empty_hint']) ?></p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table fourcms-acp-table" data-responsive>
                        <thead><tr>
                            <th scope="col"><?= $escape($copy['name']) ?></th>
                            <th scope="col"><?= $escape($copy['controller']) ?></th>
                            <th scope="col"><?= $escape($copy['position']) ?> / <?= $escape($copy['order']) ?></th>
                            <th scope="col" class="fourcms-acp-cell-state"><?= $escape($copy['status']) ?></th>
                            <th scope="col" class="fourcms-acp-cell-actions"><?= $escape($copy['actions']) ?></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td class="fourcms-acp-cell-primary" data-label="<?= $escape($copy['name']) ?>">
                                    <strong><?= $escape(fourcmsHomeBoxDisplayName($row, (string) ($config['language_dir'] ?? ''))) ?></strong>
                                    <?php $secondaryName = trim((string) ($row[($config['language_dir'] ?? '') === 'deutsch' ? 'box_name_en' : 'box_name_de'] ?? '')); ?>
                                    <?php if ($secondaryName !== '' && $secondaryName !== fourcmsHomeBoxDisplayName($row, (string) ($config['language_dir'] ?? ''))): ?>
                                        <span class="d-block text-secondary small"><?= $escape($secondaryName) ?></span>
                                    <?php endif; ?>
                                    <span class="fourcms-acp-cell-id">#<?= (int) $row['box_id'] ?></span>
                                </td>
                                <td data-label="<?= $escape($copy['controller']) ?>">
                                    <span class="badge bg-blue-lt" title="<?= $escape($types[$row['box_controller']] ?? $copy['controller_categories']) ?>"><?= $escape($shortTypes[$row['box_controller']] ?? $copy['controller_categories']) ?></span>
                                </td>
                                <td data-label="<?= $escape($copy['position']) ?> / <?= $escape($copy['order']) ?>">
                                    <span class="d-block text-nowrap"><?= (int) $row['box_position'] ?> · <?= $escape(explode(' · ', $copy['positions'][max(0, min(4, (int) $row['box_position'] - 1))])[1] ?? '') ?></span>
                                    <span class="text-secondary small"><?= $escape($copy['order']) ?> <?= (int) $row['box_order'] ?></span>
                                </td>
                                <td class="fourcms-acp-cell-state" data-label="<?= $escape($copy['status']) ?>">
                                    <form method="post" action="homeboxes.php" class="fourcms-acp-state">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="box_id" value="<?= (int) $row['box_id'] ?>">
                                        <?= csrf_form_input() ?>
                                        <input class="form-check-input m-0" type="checkbox" role="switch" id="box-state-<?= (int) $row['box_id'] ?>"
                                            <?= (int) $row['box_disabled'] === 1 ? '' : 'checked' ?>
                                            aria-label="<?= $escape(fourcmsHomeBoxDisplayName($row, (string) ($config['language_dir'] ?? '')) . ' · ' . ((int) $row['box_disabled'] === 1 ? $copy['disabled_state'] : $copy['enabled'])) ?>"
                                            onchange="this.form.submit()">
                                        <label class="form-check-label text-nowrap" for="box-state-<?= (int) $row['box_id'] ?>"><?= $escape((int) $row['box_disabled'] === 1 ? $copy['disabled_state'] : $copy['enabled']) ?></label>
                                        <noscript><button class="btn btn-sm" type="submit"><?= $escape($copy['save']) ?></button></noscript>
                                    </form>
                                </td>
                                <td class="fourcms-acp-cell-actions" data-label="<?= $escape($copy['actions']) ?>">
                                    <a class="fourcms-acp-icon-action" title="<?= $escape($copy['edit']) ?>" aria-label="<?= $escape($copy['edit']) ?>"
                                       href="homeboxes.php?action=edit&amp;box_id=<?= (int) $row['box_id'] ?>">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 16 11-11a2.1 2.1 0 0 1 4 4L8 20H4zM13 7l4 4"/></svg>
                                    </a>
                                    <a class="fourcms-acp-icon-action is-danger" title="<?= $escape($copy['delete']) ?>" aria-label="<?= $escape($copy['delete']) ?>"
                                       href="homeboxes.php?action=delete&amp;box_id=<?= (int) $row['box_id'] ?>">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V5h6v2m-8 0 1 13h8l1-13M10 11v6m4-6v6"/></svg>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
<script>
document.addEventListener("DOMContentLoaded", () => {
    const receipt = document.querySelector("[data-box-receipt]");
    if (receipt && typeof window.fourcmsSnackbar === "function") {
        const message = receipt.textContent.trim();
        receipt.hidden = true;
        window.fourcmsSnackbar(message, "success");
    }
    const select = document.querySelector("[data-box-controller]");
    if (!select) return;
    const toggle = () => {
        const imageType = ["selected", "slider", "latest", "random", "popular"].includes(select.value);
        document.querySelectorAll(".box-image-option").forEach(node => { node.style.display = imageType ? "" : "none"; });
    };
    select.addEventListener("change", toggle);
    toggle();
});
</script>
<?php
show_admin_footer();
