<?php

define('IN_CP', 1);
define('ROOT_PATH', './../');
require ROOT_PATH . 'admin/admin_global.php';
require ROOT_PATH . 'includes/fourcms-home-boxes.php';

fourcmsHomeBoxSchema();
$escape = 'fourcmsAdminEscape';
$copy = match ($config['language_dir'] ?? '') {
    'deutsch' => [
        'title' => 'Startseiten-Boxen', 'intro' => 'Boxen mit Bildern aus ausgewählten Kategorien. Position und Reihenfolge bestimmen den Platz zwischen den Startseitenabschnitten.',
        'add' => 'Box hinzufügen', 'seed' => 'Standardboxen anlegen', 'edit' => 'Box bearbeiten', 'name' => 'Name', 'controller' => 'Inhalt',
        'controller_categories' => 'Bilder aus ausgewählten Kategorien', 'position' => 'Position', 'order' => 'Reihenfolge',
        'limit' => 'Bilder', 'categories' => 'Kategorien', 'disabled' => 'Box ist deaktiviert', 'save' => 'Speichern',
        'cancel' => 'Abbrechen', 'delete' => 'Löschen', 'delete_confirm' => 'Box löschen?', 'delete_hint' => 'Die Box wird entfernt; Bilder und Kategorien bleiben erhalten.',
        'empty' => 'Noch keine Boxen angelegt.', 'saved' => 'Box gespeichert.', 'deleted' => 'Box gelöscht.', 'toggled' => 'Status geändert.',
        'invalid' => 'Prüfe die markierten Felder.', 'missing' => 'Die Box wurde nicht gefunden.',
        'positions' => ['1 · ganz oben', '2 · bei den Top-Bildern', '3 · bei den neuen Bildern', '4 · bei den Kategorien', '5 · ganz unten'],
        'status' => 'Status', 'enabled' => 'Aktiv', 'disabled_state' => 'Inaktiv', 'actions' => 'Aktionen',
        'no_categories' => 'Keine Kategorien ausgewählt; die Box wird ausgeblendet.',
    ],
    'spanish' => [
        'title' => 'Cajas de la portada', 'intro' => 'Cajas con imágenes de categorías seleccionadas. La posición y el orden determinan su lugar entre las secciones.',
        'add' => 'Añadir caja', 'seed' => 'Crear cajas estándar', 'edit' => 'Editar caja', 'name' => 'Nombre', 'controller' => 'Contenido',
        'controller_categories' => 'Imágenes de categorías seleccionadas', 'position' => 'Posición', 'order' => 'Orden',
        'limit' => 'Imágenes', 'categories' => 'Categorías', 'disabled' => 'La caja está desactivada', 'save' => 'Guardar',
        'cancel' => 'Cancelar', 'delete' => 'Eliminar', 'delete_confirm' => '¿Eliminar la caja?', 'delete_hint' => 'La caja se elimina; las imágenes y categorías se conservan.',
        'empty' => 'Todavía no hay cajas.', 'saved' => 'Caja guardada.', 'deleted' => 'Caja eliminada.', 'toggled' => 'Estado cambiado.',
        'invalid' => 'Revisa los campos marcados.', 'missing' => 'No se encontró la caja.',
        'positions' => ['1 · arriba del todo', '2 · junto a las más vistas', '3 · junto a las nuevas', '4 · junto a las categorías', '5 · abajo del todo'],
        'status' => 'Estado', 'enabled' => 'Activa', 'disabled_state' => 'Inactiva', 'actions' => 'Acciones',
        'no_categories' => 'No hay categorías seleccionadas; la caja queda oculta.',
    ],
    default => [
        'title' => 'Home page boxes', 'intro' => 'Boxes with images from selected categories. Position and order decide their place between the home page sections.',
        'add' => 'Add box', 'seed' => 'Create standard boxes', 'edit' => 'Edit box', 'name' => 'Name', 'controller' => 'Content',
        'controller_categories' => 'Images from selected categories', 'position' => 'Position', 'order' => 'Order',
        'limit' => 'Images', 'categories' => 'Categories', 'disabled' => 'Box is disabled', 'save' => 'Save',
        'cancel' => 'Cancel', 'delete' => 'Delete', 'delete_confirm' => 'Delete box?', 'delete_hint' => 'The box is removed; images and categories stay.',
        'empty' => 'No boxes yet.', 'saved' => 'Box saved.', 'deleted' => 'Box deleted.', 'toggled' => 'Status changed.',
        'invalid' => 'Review the marked fields.', 'missing' => 'The box was not found.',
        'positions' => ['1 · at the top', '2 · with the top images', '3 · with the new images', '4 · with the categories', '5 · at the bottom'],
        'status' => 'Status', 'enabled' => 'Active', 'disabled_state' => 'Inactive', 'actions' => 'Actions',
        'no_categories' => 'No categories selected; the box stays hidden.',
    ],
};
$choices = fourcmsHomeBoxCategoryChoices();
$types = fourcmsHomeBoxTypeLabels((string) ($config['language_dir'] ?? ''));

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
            <label class="form-label" for="box-name"><?= $e($copy['name']) ?>
                <input class="form-control" id="box-name" name="box_name" required maxlength="190" value="<?= $e(fourcmsHomeBoxInput($box, 'box_name')) ?>">
            </label>
            <label class="form-label" for="box-controller"><?= $e($copy['controller']) ?>
                <select class="form-select" id="box-controller" name="box_controller">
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
                <label class="form-label col-sm-3" for="box-limit"><?= $e($copy['limit']) ?>
                    <input class="form-control" id="box-limit" name="box_limit" type="number" min="1" max="24" value="<?= (int) ($box['box_limit'] ?? 8) ?>">
                </label>
            </div>
            <label class="form-label" for="box-categories"><?= $e($copy['categories']) ?>
                <select class="form-select" id="box-categories" name="box_categories[]" multiple size="8">
                    <?php foreach ($choices as $id => $label): ?>
                        <option value="<?= $id ?>" <?= in_array((int) $id, $selected, true) ? 'selected' : '' ?>><?= $e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <p class="form-hint"><?= $e($copy['no_categories']) ?></p>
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
            'box_name' => trim(fourcmsHomeBoxInput($_POST, 'box_name')),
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
        $nameLength = function_exists('mb_strlen') ? mb_strlen($values['box_name'])
            : (int) preg_match_all('/./us', $values['box_name']);
        $valid = $values['box_name'] !== '' && $nameLength <= 190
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
                fourcmsHomeBoxQuery('UPDATE ' . fourcmsHomeBoxTable() . ' SET box_name=?, box_controller=?, box_position=?,'
                    . ' box_order=?, box_disabled=?, box_categories=?, box_limit=? WHERE box_id=?',
                    [$values['box_name'], $values['box_controller'], $values['box_position'], $values['box_order'],
                        $values['box_disabled'], $csv, $values['box_limit'], $id]);
            } else {
                fourcmsHomeBoxQuery('INSERT INTO ' . fourcmsHomeBoxTable()
                    . ' (box_name, box_controller, box_position, box_order, box_disabled, box_categories, box_limit)'
                    . ' VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$values['box_name'], $values['box_controller'], $values['box_position'], $values['box_order'],
                        $values['box_disabled'], $csv, $values['box_limit']]);
            }
            header('Location: ' . $site_sess->url(ROOT_PATH . 'admin/homeboxes.php?done=saved'), true, 303);
            exit;
        }
        $action = $id > 0 ? 'edit' : 'add';
    } elseif ($postAction === 'seed_standard') {
        foreach ([['slider', 1, 10], ['latest', 3, 10], ['random', 2, 10], ['categories', 4, 10], ['account', 5, 10]] as [$type, $position, $order]) {
            $existing = fourcmsHomeBoxQuery('SELECT COUNT(*) FROM ' . fourcmsHomeBoxTable() . ' WHERE box_controller=?', [$type]);
            if ((int) ($existing->fetch_row()[0] ?? 0) === 0) {
                fourcmsHomeBoxQuery('INSERT INTO ' . fourcmsHomeBoxTable()
                    . ' (box_name, box_controller, box_position, box_order, box_disabled, box_categories, box_limit)'
                    . ' VALUES (?, ?, ?, ?, 1, \'\', 8)',
                    [$types[$type], $type, $position, $order]);
            }
        }
        header('Location: ' . $site_sess->url(ROOT_PATH . 'admin/homeboxes.php?done=saved'), true, 303);
        exit;
    } elseif ($postAction === 'delete' && $id > 0) {
        fourcmsHomeBoxQuery('DELETE FROM ' . fourcmsHomeBoxTable() . ' WHERE box_id=?', [$id]);
        header('Location: ' . $site_sess->url(ROOT_PATH . 'admin/homeboxes.php?done=deleted'), true, 303);
        exit;
    } elseif ($postAction === 'toggle' && $id > 0) {
        fourcmsHomeBoxQuery('UPDATE ' . fourcmsHomeBoxTable() . ' SET box_disabled = 1 - box_disabled WHERE box_id=?', [$id]);
        header('Location: ' . $site_sess->url(ROOT_PATH . 'admin/homeboxes.php?done=toggled'), true, 303);
        exit;
    }
}

show_admin_header('<link rel="stylesheet" href="' . fourcmsAdminEscape(ROOT_PATH . 'admin/fourcms-admin-images.css') . '">',
    ['title' => $copy['title']]);
?>
<div class="fourcms-images">
    <h1 class="fourcms-acp-title"><?= $escape($copy['title']) ?></h1>
    <p class="text-secondary"><?= $escape($copy['intro']) ?></p>
    <?php if ($message !== ''): ?><p role="status" class="alert alert-success"><?= $escape($message) ?></p><?php endif; ?>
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
            <p><strong><?= $escape($target['box_name']) ?></strong></p>
            <form method="post" action="homeboxes.php" class="d-flex gap-2">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="box_id" value="<?= (int) $target['box_id'] ?>">
                <?= csrf_form_input() ?>
                <button class="btn btn-danger" type="submit"><?= $escape($copy['delete']) ?></button>
                <a class="btn" href="homeboxes.php"><?= $escape($copy['cancel']) ?></a>
            </form>
        <?php endif; ?>
    <?php else: ?>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-primary" href="homeboxes.php?action=add"><?= $escape($copy['add']) ?></a>
            <form method="post" action="homeboxes.php" class="d-inline">
                <input type="hidden" name="action" value="seed_standard">
                <?= csrf_form_input() ?>
                <button class="btn" type="submit"><?= $escape($copy['seed']) ?></button>
            </form>
        </div>
        <?php if ($rows === []): ?>
            <p class="card card-body"><?= $escape($copy['empty']) ?></p>
        <?php else: ?>
            <table class="table table-striped align-middle">
                <thead><tr>
                    <th scope="col">ID</th><th scope="col"><?= $escape($copy['name']) ?></th>
                    <th scope="col"><?= $escape($copy['controller']) ?></th><th scope="col"><?= $escape($copy['position']) ?></th>
                    <th scope="col"><?= $escape($copy['order']) ?></th><th scope="col"><?= $escape($copy['status']) ?></th>
                    <th scope="col"><?= $escape($copy['actions']) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= (int) $row['box_id'] ?></td>
                        <td><?= $escape($row['box_name']) ?></td>
                        <td><?= $escape($types[$row['box_controller']] ?? $copy['controller_categories']) ?></td>
                        <td><?= $escape($copy['positions'][max(0, min(4, (int) $row['box_position'] - 1))]) ?></td>
                        <td><?= (int) $row['box_order'] ?></td>
                        <td><?= $escape((int) $row['box_disabled'] === 1 ? $copy['disabled_state'] : $copy['enabled']) ?></td>
                        <td class="d-flex gap-1">
                            <a class="btn btn-sm" href="homeboxes.php?action=edit&amp;box_id=<?= (int) $row['box_id'] ?>"><?= $escape($copy['edit']) ?></a>
                            <form method="post" action="homeboxes.php" class="d-inline">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="box_id" value="<?= (int) $row['box_id'] ?>">
                                <?= csrf_form_input() ?>
                                <button class="btn btn-sm" type="submit"><?= $escape((int) $row['box_disabled'] === 1 ? $copy['enabled'] : $copy['disabled_state']) ?></button>
                            </form>
                            <a class="btn btn-sm" href="homeboxes.php?action=delete&amp;box_id=<?= (int) $row['box_id'] ?>"><?= $escape($copy['delete']) ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php
show_admin_footer();
