<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsGroupsViewCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'groups' => 'Benutzergruppen',
            'directory' => 'Benutzerverzeichnis',
            'group' => 'Gruppe',
            'create' => 'Gruppe anlegen',
            'empty' => 'Es wurden noch keine Gruppen angelegt.',
            'memberships' => 'Mitgliedschaften',
            'membership' => 'Mitgliedschaft',
            'edit' => 'Gruppe umbenennen',
            'remove' => 'Gruppe dauerhaft löschen',
            'impact' => 'Beim Löschen der Gruppe werden ihre Mitgliedschaften und Kategoriefreigaben entfernt.',
            'grant_count' => 'Kategoriefreigaben',
            'cancel' => 'Abbrechen',
            'choose_group' => 'Gruppe auswählen',
            'choose_category' => 'Kategorie auswählen',
            'open' => 'Anzeigen',
            'selected_group' => 'Ausgewählte Gruppe',
            'selected_category' => 'Ausgewählte Kategorie',
            'member' => 'Mitglied',
            'nonmember' => 'Kein Mitglied',
            'start' => 'Beginn',
            'end' => 'Ende',
            'immediate' => 'Sofort',
            'unlimited' => 'Unbefristet',
            'dates' => 'JJJJ-MM-TT HH:MM (Sekunden optional). Ein leerer Beginn gilt ab sofort, ein leeres Ende ist unbefristet.',
            'schedule' => 'Vorhandene Zeiträume',
            'schedule_warning' => 'Für diese Mitgliedschaft sind mehrere Zeiträume hinterlegt. Beim Speichern werden alle durch den angegebenen Zeitraum ersetzt oder beim Austritt entfernt.',
            'replace_schedule' => 'Alle vorhandenen Zeiträume ersetzen oder entfernen',
            'permission_hint' => 'Die Einstellungen der Kategorie legen fest, welche Rechte über Gruppen gesteuert werden. Mit einem Häkchen erteilst du das jeweilige Recht für diese Kategorie. Entferne das Häkchen, um die Freigabe zurückzunehmen.',
            'personal' => 'Beim ersten Speichern einer Freigabe wird ein persönlicher Berechtigungseintrag für dieses Konto angelegt.',
            'no_categories' => 'Es sind keine Kategorien vorhanden.',
            'no_grants' => 'Diese Kategorie hat keine Rechte, die über Gruppen gesteuert werden.',
            'ambiguous' => 'Für diese Auswahl existieren widersprüchliche Einträge. Speichern ist erst möglich, wenn sie bereinigt sind.',
        ],
        'spanish' => [
            'groups' => 'Grupos de usuarios',
            'directory' => 'Directorio de usuarios',
            'group' => 'Grupo',
            'create' => 'Crear grupo',
            'empty' => 'Todavía no hay grupos.',
            'memberships' => 'Membresías',
            'membership' => 'Membresía',
            'edit' => 'Cambiar el nombre del grupo',
            'remove' => 'Eliminar el grupo definitivamente',
            'impact' => 'Al eliminar el grupo se eliminan sus membresías y los permisos concedidos para categorías.',
            'grant_count' => 'Permisos concedidos para categorías',
            'cancel' => 'Cancelar',
            'choose_group' => 'Elegir un grupo',
            'choose_category' => 'Elegir una categoría',
            'open' => 'Mostrar',
            'selected_group' => 'Grupo seleccionado',
            'selected_category' => 'Categoría seleccionada',
            'member' => 'Miembro',
            'nonmember' => 'No es miembro',
            'start' => 'Inicio',
            'end' => 'Fin',
            'immediate' => 'Inmediato',
            'unlimited' => 'Sin caducidad',
            'dates' => 'AAAA-MM-DD HH:MM (segundos opcionales). Un inicio vacío aplica la membresía de inmediato y un fin vacío la deja sin caducidad.',
            'schedule' => 'Periodos actuales',
            'schedule_warning' => 'Esta membresía tiene varios periodos. Al guardar, el periodo indicado sustituirá a todos los anteriores. Si retiras la membresía, se eliminarán todos los periodos.',
            'replace_schedule' => 'Reemplazar o eliminar todos los periodos actuales',
            'permission_hint' => 'La configuración de la categoría determina qué permisos se gestionan por grupos. Marca cada permiso que quieras conceder para esta categoría. Desmárcalo para retirarlo.',
            'personal' => 'Al guardar un permiso por primera vez se crea una entrada de permisos personal para esta cuenta.',
            'no_categories' => 'No hay categorías.',
            'no_grants' => 'Esta categoría no tiene permisos gestionados por grupos.',
            'ambiguous' => 'Hay entradas contradictorias para esta selección. Resuelve la discrepancia antes de guardar.',
        ],
        default => [
            'groups' => 'User groups',
            'directory' => 'User directory',
            'group' => 'Group',
            'create' => 'Create group',
            'empty' => 'There are no groups yet.',
            'memberships' => 'Memberships',
            'membership' => 'Membership',
            'edit' => 'Rename group',
            'remove' => 'Permanently delete group',
            'impact' => 'Deleting the group removes its memberships and category grants.',
            'grant_count' => 'Category grants',
            'cancel' => 'Cancel',
            'choose_group' => 'Choose a group',
            'choose_category' => 'Choose a category',
            'open' => 'Show',
            'selected_group' => 'Selected group',
            'selected_category' => 'Selected category',
            'member' => 'Member',
            'nonmember' => 'Not a member',
            'start' => 'Start',
            'end' => 'End',
            'immediate' => 'Immediate',
            'unlimited' => 'No expiry',
            'dates' => 'YYYY-MM-DD HH:MM (seconds optional). Leave start blank for immediate membership and end blank for membership without expiry.',
            'schedule' => 'Existing membership periods',
            'schedule_warning' => 'This membership has multiple periods. Saving replaces all of them with the period below. Removing membership clears every period.',
            'replace_schedule' => 'Replace or remove all existing periods',
            'permission_hint' => 'The category settings determine which permissions can be managed through groups. Select a permission to grant it for this category. Clear its checkbox to remove the grant.',
            'personal' => 'Saving a grant for the first time creates a personal permission entry for this account.',
            'no_categories' => 'There are no categories.',
            'no_grants' => 'This category has no permissions managed through groups.',
            'ambiguous' => 'There are conflicting entries for this selection. Resolve the discrepancy before saving.',
        ],
    };
}

function fourcmsGroupsPicker(string $action, array $subject, string $field, string $label, string $placeholder, array $options, int $selection, string $submit, array $origin = []): void
{
    global $site_sess, $l;
    $escape = 'fourcmsAdminEscape';
    ?>
    <form class="card" method="get" action="<?= fourcmsUsersHref('usergroups.php') ?>">
        <input type="hidden" name="action" value="<?= $escape($action) ?>">
        <?php if ($site_sess->mode === 'get'): ?>
            <input type="hidden" name="<?= $escape(SESSION_NAME) ?>" value="<?= $escape($site_sess->session_id) ?>">
        <?php endif; ?>
        <?php if (is_string($l) && $l !== ''): ?>
            <input type="hidden" name="l" value="<?= $escape($l) ?>">
        <?php endif; ?>
        <?php fourcmsUsersDirectoryOriginFields($origin); ?>
        <?php foreach ($subject as $name => $id): ?>
            <input type="hidden" name="<?= $escape($name) ?>" value="<?= (int) $id ?>">
        <?php endforeach; ?>
        <div class="card-body d-flex flex-wrap gap-3 align-items-end">
            <div class="flex-fill mw-100">
                <label class="form-label" for="acp-groups-picker"><?= $escape($label) ?></label>
                <select class="form-select" name="<?= $escape($field) ?>" id="acp-groups-picker" required>
                    <option value=""><?= $escape($placeholder) ?></option>
                    <?php foreach ($options as $id => $name): ?>
                        <option value="<?= (int) $id ?>"<?= (int) $id === $selection ? ' selected' : '' ?>><?= $escape($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn"><?= $escape($submit) ?></button>
        </div>
    </form>
    <?php
}

function fourcmsGroupsListView(array $data, array $copy): void
{
    global $lang;
    $escape = 'fourcmsAdminEscape';
    ?>
    <form class="card" method="post" action="<?= fourcmsUsersHref('usergroups.php?action=addgroup') ?>" aria-labelledby="acp-groups-create">
        <?php fourcmsUsersToken(); ?>
        <div class="card-header">
            <h2 class="card-title" id="acp-groups-create"><?= $escape($copy['create']) ?></h2>
        </div>
        <div class="card-body d-flex flex-wrap gap-3 align-items-end">
            <div class="flex-fill mw-100">
                <label class="form-label" for="acp-groups-name"><?= $escape($lang['field_usergroup_name']) ?></label>
                <input class="form-control" type="text" name="group_name" id="acp-groups-name" value="<?= $escape($data['name']) ?>" required>
            </div>
            <button class="btn btn-primary" type="submit"><?= $escape($copy['create']) ?></button>
        </div>
    </form>
    <section class="card" aria-labelledby="acp-groups-list">
        <div class="card-header">
            <h2 class="card-title" id="acp-groups-list"><?= $escape($copy['groups']) ?></h2>
        </div>
        <?php if ($data['groups'] === []): ?>
            <p class="card-body mb-0"><?= $escape($copy['empty']) ?></p>
        <?php else: ?>
            <ul class="list-group list-group-flush" role="list">
                <?php foreach ($data['groups'] as $group): ?>
                    <?php $groupId = '&group_id=' . (int) $group['group_id']; ?>
                    <li class="list-group-item d-grid gap-2">
                        <h3 class="h4 text-break mb-0"><?= $escape($group['group_name']) ?></h3>
                        <dl class="d-flex flex-wrap gap-2 mb-0">
                            <dt><?= $escape($copy['memberships']) ?></dt><dd class="mb-0"><?= (int) $group['member_count'] ?></dd>
                        </dl>
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn" href="<?= fourcmsUsersHref('usergroups.php?action=editgroup' . $groupId) ?>"
                                aria-label="<?= $escape($copy['edit'] . ' · ' . $group['group_name']) ?>"><?= $escape($lang['edit']) ?></a>
                            <a class="btn" href="<?= fourcmsUsersHref('usergroups.php?action=editpermissions' . $groupId) ?>"
                                aria-label="<?= $escape($lang['permissions'] . ' · ' . $group['group_name']) ?>"><?= $escape($lang['permissions']) ?></a>
                            <a class="btn btn-outline-danger" href="<?= fourcmsUsersHref('usergroups.php?action=removegroup' . $groupId) ?>"
                                aria-label="<?= $escape($copy['remove'] . ' · ' . $group['group_name']) ?>"><?= $escape($lang['delete']) ?></a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <?php
}

function fourcmsGroupsChangeView(bool $remove, array $data, array $copy): void
{
    global $lang;
    $escape = 'fourcmsAdminEscape';
    $group = $data['group'];
    ?>
    <form class="card" method="post" action="<?= fourcmsUsersHref('usergroups.php?action=' . ($remove ? 'deletegroup' : 'updategroup')) ?>" aria-labelledby="acp-groups-change">
        <?php fourcmsUsersToken(); ?>
        <input type="hidden" name="group_id" value="<?= (int) $group['group_id'] ?>">
        <input type="hidden" name="revision" value="<?= $escape($data['revision']) ?>">
        <div class="card-header">
            <h2 class="card-title" id="acp-groups-change"><?= $escape($copy[$remove ? 'remove' : 'edit']) ?></h2>
        </div>
        <div class="card-body">
            <?php if ($remove): ?>
                <h3 class="h4 text-break"><?= $escape($group['group_name']) ?></h3>
                <p class="alert alert-warning"><?= $escape($copy['impact']) ?></p>
                <dl class="d-flex flex-wrap gap-3 mb-0">
                    <?php if (isset($data['members'])): ?><div><dt><?= $escape($copy['memberships']) ?></dt><dd class="mb-0"><?= (int) $data['members'] ?></dd></div><?php endif; ?>
                    <?php if (isset($data['grants'])): ?><div><dt><?= $escape($copy['grant_count']) ?></dt><dd class="mb-0"><?= (int) $data['grants'] ?></dd></div><?php endif; ?>
                </dl>
            <?php else: ?>
                <label class="form-label" for="acp-groups-name"><?= $escape($lang['field_usergroup_name']) ?></label>
                <input class="form-control" type="text" name="group_name" id="acp-groups-name" value="<?= $escape($data['name'] ?? $group['group_name']) ?>" required>
            <?php endif; ?>
        </div>
        <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
            <a class="btn" href="<?= fourcmsUsersHref('usergroups.php?action=modifygroups') ?>"><?= $escape($copy['cancel']) ?></a>
            <button class="btn <?= $remove ? 'btn-danger' : 'btn-primary' ?>" type="submit"><?= $escape($remove ? $copy['remove'] : $lang['save_changes']) ?></button>
        </div>
    </form>
    <?php
}

function fourcmsGroupsMembershipView(array $data, array $copy, array $origin): void
{
    global $lang;
    $escape = 'fourcmsAdminEscape';
    $userId = (int) $data['user']['user_id'];
    $groupId = (int) $data['group_id'];
    $severalPeriods = !empty($data['ambiguous']);
    ?>
    <h2 class="h3 mb-0 text-break"><?= $escape($copy['membership'] . ' · ' . $data['user']['user_name']) ?></h2>
    <?php if ($data['groups'] === []): ?>
        <p class="card card-body mb-0"><?= $escape($copy['empty']) ?></p>
    <?php else: ?>
        <?php fourcmsGroupsPicker('edituser', ['user_id' => $userId], 'group_id', $copy['group'], $copy['choose_group'], $data['groups'], $groupId, $copy['open'], $origin); ?>
        <?php if (isset($data['groups'][$groupId])): ?>
            <form class="card" method="post" action="<?= fourcmsUsersHref('usergroups.php?action=updateuser') ?>" aria-labelledby="acp-groups-member">
                <?php fourcmsUsersToken(); ?>
                <?php fourcmsUsersDirectoryOriginFields($origin); ?>
                <input type="hidden" name="user_id" value="<?= $userId ?>">
                <input type="hidden" name="group_id" value="<?= $groupId ?>">
                <input type="hidden" name="revision" value="<?= $escape($data['revision']) ?>">
                <div class="card-header">
                    <h3 class="card-title text-break" id="acp-groups-member"><?= $escape($copy['selected_group'] . ' · ' . $data['groups'][$groupId]) ?></h3>
                </div>
                <div class="card-body d-grid gap-3">
                    <?php if ($severalPeriods): ?>
                        <div>
                            <p class="alert alert-warning mb-2" id="acp-groups-schedule-warning"><?= $escape($copy['schedule_warning']) ?></p>
                            <?php if (!empty($data['schedule'])): ?>
                                <h4 class="h5"><?= $escape($copy['schedule']) ?></h4>
                                <ul class="mb-0">
                                    <?php foreach ($data['schedule'] as $period): ?>
                                        <li><?= $escape($copy['start'] . ' ' . ($period['start'] !== '' ? $period['start'] : $copy['immediate'])) ?>
                                            · <?= $escape($copy['end'] . ' ' . ($period['end'] !== '' ? $period['end'] : $copy['unlimited'])) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <fieldset>
                        <legend class="form-label"><?= $escape($copy['membership']) ?></legend>
                        <div class="d-flex gap-3 flex-wrap">
                            <?php foreach ([1 => 'member', 0 => 'nonmember'] as $value => $label): ?>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="radio" name="member" value="<?= $value ?>" id="acp-groups-member-<?= $value ?>"
                                        <?= (bool) $value === $data['member'] ? 'checked' : '' ?> required>
                                    <label class="form-check-label" for="acp-groups-member-<?= $value ?>"><?= $escape($copy[$label]) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <div class="row g-3">
                        <?php foreach (['start', 'end'] as $field): ?>
                            <div class="col-sm-6">
                                <label class="form-label" for="acp-groups-<?= $field ?>"><?= $escape($copy[$field]) ?></label>
                                <input class="form-control" type="text" id="acp-groups-<?= $field ?>" name="<?= $field ?>" value="<?= $escape($data[$field]) ?>" aria-describedby="acp-groups-dates">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="form-hint mb-0" id="acp-groups-dates"><?= $escape($copy['dates']) ?></p>
                    <?php if ($severalPeriods): ?>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="replace_schedule" value="1" id="acp-groups-replace-schedule"
                                aria-describedby="acp-groups-schedule-warning" required>
                            <label class="form-check-label" for="acp-groups-replace-schedule"><?= $escape($copy['replace_schedule']) ?></label>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <button class="btn btn-primary" type="submit"><?= $escape($lang['save_changes']) ?></button>
                </div>
            </form>
        <?php endif; ?>
    <?php endif; ?>
    <?php
}

function fourcmsGroupsPermissionsView(array $data, array $copy, array $origin): void
{
    global $lang;
    $escape = 'fourcmsAdminEscape';
    $personal = $data['user'] !== null;
    $subject = $personal ? ['user_id' => $data['user']['user_id']] : ['group_id' => $data['group']['group_id']];
    $name = $personal ? $data['user']['user_name'] : $data['group']['group_name'];
    $category = (int) $data['cat_id'];
    ?>
    <div>
        <h2 class="h3 mb-0 text-break"><?= $escape($lang['permissions'] . ' · ' . $name) ?></h2>
        <?php if ($personal && $data['group'] === null): ?>
            <p class="text-secondary mt-2 mb-0"><?= $escape($copy['personal']) ?></p>
        <?php endif; ?>
    </div>
    <?php if ($data['categories'] === []): ?>
        <p class="card card-body mb-0"><?= $escape($copy['no_categories']) ?></p>
    <?php else: ?>
        <?php fourcmsGroupsPicker('editpermissions', $subject, 'cat_id', $lang['field_category'], $copy['choose_category'], $data['categories'], $category, $copy['open'], $origin); ?>
        <?php if (isset($data['categories'][$category])): ?>
            <?php if (!empty($data['ambiguous'])): ?>
                <p class="alert alert-warning mb-0" role="alert"><?= $escape($copy['ambiguous']) ?></p>
            <?php elseif ($data['fields'] === []): ?>
                <p class="card card-body mb-0"><?= $escape($copy['no_grants']) ?></p>
            <?php else: ?>
                <form class="card" method="post" action="<?= fourcmsUsersHref('usergroups.php?action=updatepermissions') ?>" aria-labelledby="acp-groups-permissions">
                    <?php fourcmsUsersToken(); ?>
                    <?php fourcmsUsersDirectoryOriginFields($origin); ?>
                    <?php foreach ($subject as $field => $id): ?>
                        <input type="hidden" name="<?= $escape($field) ?>" value="<?= (int) $id ?>">
                    <?php endforeach; ?>
                    <input type="hidden" name="cat_id" value="<?= $category ?>">
                    <input type="hidden" name="revision" value="<?= $escape($data['revision']) ?>">
                    <div class="card-header">
                        <h3 class="card-title text-break" id="acp-groups-permissions"><?= $escape($copy['selected_category'] . ' · ' . $data['categories'][$category]) ?></h3>
                    </div>
                    <div class="card-body">
                        <p class="mb-3"><?= $escape($copy['permission_hint']) ?></p>
                        <div class="row g-3">
                            <?php foreach ($data['fields'] as $field => $grant): ?>
                                <?php $fieldName = $escape($field); ?>
                                <div class="col-sm-6 col-lg-4">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="grants[<?= $fieldName ?>]" value="1"
                                            id="acp-groups-<?= $fieldName ?>"<?= $grant ? ' checked' : '' ?>>
                                        <label class="form-check-label" for="acp-groups-<?= $fieldName ?>"><?= $escape($lang[$field]) ?></label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-primary" type="submit"><?= $escape($lang['save_changes']) ?></button>
                    </div>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
    <?php
}

function fourcmsGroupsView(string $screen, array $data, array $notice = [], array $origin = []): void
{
    $escape = 'fourcmsAdminEscape';
    $copy = fourcmsGroupsViewCopy();
    ?>
    <div class="d-grid gap-3">
        <?php if ($notice !== []): ?>
            <?php $type = match ($notice['type']) { 'success' => 'success', 'warning' => 'warning', default => 'danger' }; ?>
            <p class="alert alert-<?= $type ?> mb-0 text-break" role="<?= $type === 'danger' ? 'alert' : 'status' ?>"><?= $escape($notice['text']) ?></p>
        <?php endif; ?>
        <?php
        match ($screen) {
            'list' => fourcmsGroupsListView($data, $copy),
            'edit', 'remove' => fourcmsGroupsChangeView($screen === 'remove', $data, $copy),
            'members' => fourcmsGroupsMembershipView($data, $copy, $origin),
            'permissions' => fourcmsGroupsPermissionsView($data, $copy, $origin),
            default => null,
        };
        ?>
        <?php if (in_array($screen, ['members', 'permissions', 'error'], true)): ?>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn" href="<?= fourcmsUsersHref('usergroups.php?action=modifygroups') ?>"><?= $escape($copy['groups']) ?></a>
                <a class="btn" href="<?= fourcmsUsersHref(fourcmsUsersDirectoryReturn($origin)) ?>"><?= $escape($copy['directory']) ?></a>
            </div>
        <?php endif; ?>
    </div>
    <?php
}
