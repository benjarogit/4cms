<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsAccountViewCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'count' => 'Anzahl der Konten',
            'prepare' => 'Konten vorbereiten',
            'add' => 'Konten anlegen',
            'edit' => 'Konto bearbeiten',
            'select_role' => 'Rolle auswählen',
            'privacy' => 'Sichtbarkeit und Kontakt',
            'extra' => 'Zusatzfelder',
            'dates' => 'Registrierung und letzte Aktivität',
            'date_hint' => 'Leere Felder behalten den aktuellen Wert. Gib bei der Zeitumstellung eine eindeutige Uhrzeit ein.',
            'password_hint' => 'Lass das Feld frei, um das aktuelle Passwort beizubehalten.',
            'password_retry' => 'Gib die Passwörter vor dem erneuten Speichern wieder ein.',
            'notify' => 'Bei Freischaltung eine E-Mail senden',
            'review' => 'Prüfe die markierten Felder.',
            'cancel' => 'Abbrechen',
            'back' => 'Zum Benutzerverzeichnis',
            'again' => 'Weitere Konten anlegen',
        ],
        'spanish' => [
            'count' => 'Número de cuentas',
            'prepare' => 'Preparar cuentas',
            'add' => 'Crear cuentas',
            'edit' => 'Editar cuenta',
            'select_role' => 'Elegir un rol',
            'privacy' => 'Visibilidad y contacto',
            'extra' => 'Campos adicionales',
            'dates' => 'Registro y última actividad',
            'date_hint' => 'Los campos vacíos conservan su valor actual. Durante el cambio de hora, indica una hora inequívoca.',
            'password_hint' => 'Deja el campo en blanco para conservar la contraseña actual.',
            'password_retry' => 'Vuelve a introducir las contraseñas antes de guardar.',
            'notify' => 'Enviar un correo al activar la cuenta',
            'review' => 'Revisa los campos marcados.',
            'cancel' => 'Cancelar',
            'back' => 'Volver al directorio de usuarios',
            'again' => 'Crear más cuentas',
        ],
        default => [
            'count' => 'Number of accounts',
            'prepare' => 'Prepare accounts',
            'add' => 'Create accounts',
            'edit' => 'Edit account',
            'select_role' => 'Choose a role',
            'privacy' => 'Visibility and contact',
            'extra' => 'Additional fields',
            'dates' => 'Registration and last activity',
            'date_hint' => 'Blank fields keep their current values. Enter an unambiguous time during clock changes.',
            'password_hint' => 'Leave blank to keep the current password.',
            'password_retry' => 'Enter the passwords again before saving.',
            'notify' => 'Send an email when activating the account',
            'review' => 'Review the marked fields.',
            'cancel' => 'Cancel',
            'back' => 'Return to the user directory',
            'again' => 'Create more accounts',
        ],
    };
}

function fourcmsAccountField(
    string $name,
    string $label,
    string $value,
    array $errors,
    string $type = 'text',
    ?array $options = null,
    bool $required = false,
    string $hint = '',
    ?string $hintId = null,
): void {
    $escape = 'fourcmsAdminEscape';
    $nameAttribute = $escape($name);
    $id = 'acp-account-' . $nameAttribute;
    $error = $errors[$name] ?? null;
    if ($type === 'datetime-local') {
        [$type, $value] = fourcmsAdminEditorTimeInput($value, $error !== null);
    }
    $invalid = $error === null ? '' : ' is-invalid';
    $described = array_filter([$hint !== '' ? $id . '-hint' : $hintId, $error !== null ? $id . '-error' : null]);
    $attributes = $described === [] ? '' : ' aria-describedby="' . implode(' ', $described) . '"';
    $attributes .= $error !== null ? ' aria-invalid="true"' : '';
    $requiredAttribute = $required ? ' required' : '';
    ?>
    <?php if ($type === 'radio'): ?>
        <fieldset<?= $attributes ?>>
            <legend class="form-label"><?= $escape($label) ?></legend>
            <div class="d-flex flex-wrap gap-3">
                <?php foreach ($options as $key => $title): ?>
                    <?php $choiceId = $id . '-' . $escape((string) $key); ?>
                    <div class="form-check mb-0">
                        <input class="form-check-input<?= $invalid ?>" type="radio" name="<?= $nameAttribute ?>" id="<?= $choiceId ?>" value="<?= $escape((string) $key) ?>"
                            <?= (string) $key === $value ? ' checked' : '' ?><?= $requiredAttribute ?>>
                        <label class="form-check-label" for="<?= $choiceId ?>"><?= $escape($title) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
        </fieldset>
    <?php else: ?>
        <label class="form-label" for="<?= $id ?>"><?= $escape($label) ?></label>
        <?php if ($options !== null): ?>
            <select class="form-select<?= $invalid ?>" id="<?= $id ?>" name="<?= $nameAttribute ?>"<?= $attributes ?><?= $requiredAttribute ?>>
                <?php foreach ($options as $key => $title): ?>
                    <option value="<?= $escape((string) $key) ?>"<?= (string) $key === $value ? ' selected' : '' ?>><?= $escape($title) ?></option>
                <?php endforeach; ?>
            </select>
        <?php elseif ($type === 'textarea'): ?>
            <textarea class="form-control<?= $invalid ?>" id="<?= $id ?>" name="<?= $nameAttribute ?>" rows="3"<?= $attributes ?><?= $requiredAttribute ?>><?= $escape($value) ?></textarea>
        <?php elseif ($type === 'password'): ?>
            <input class="form-control<?= $invalid ?>" type="password" id="<?= $id ?>" name="<?= $nameAttribute ?>" autocomplete="new-password"<?= $attributes ?><?= $requiredAttribute ?>>
        <?php else: ?>
            <input class="form-control<?= $invalid ?>" type="<?= $escape($type) ?>" id="<?= $id ?>" name="<?= $nameAttribute ?>"
                value="<?= $escape($value) ?>"<?= $attributes ?><?= $requiredAttribute ?><?= $type === 'datetime-local' ? ' step="1"' : '' ?>>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($hint !== ''): ?><p class="form-hint mb-0" id="<?= $id ?>-hint"><?= $escape($hint) ?></p><?php endif; ?>
    <?php if ($error !== null): ?><p class="invalid-feedback d-block mb-0 text-break" id="<?= $id ?>-error"><?= $escape($error) ?></p><?php endif; ?>
    <?php
}

function fourcmsAccountViewRow(
    bool $create,
    int $number,
    array $row,
    array $roles,
    array $extra,
    array $errors,
    array $copy,
    bool $offerActivation,
    bool $notify,
): void {
    global $lang;
    $escape = 'fourcmsAdminEscape';
    $suffix = $create ? '_' . $number : '';
    $yesNo = [1 => $lang['yes'], 0 => $lang['no']];
    $profileKeys = ['user_homepage', 'user_icq', 'user_showemail', 'user_allowemails', 'user_invisible'];
    $profileOpen = array_intersect_key($errors, array_fill_keys(array_map(static fn ($key) => $key . $suffix, $profileKeys), true)) !== [];
    $datesOpen = isset($errors['user_joindate']) || isset($errors['user_lastaction']);
    $render = static function (
        string $field,
        string $label,
        string $type = 'text',
        ?array $options = null,
        bool $required = false,
        string $hint = '',
        ?string $hintId = null,
    ) use ($row, $suffix, $errors): void {
        fourcmsAccountField($field . $suffix, $label, $type === 'password' ? '' : ($row[$field] ?? ''), $errors, $type, $options, $required, $hint, $hintId);
    };
    ?>
    <section class="card" aria-labelledby="account-row-<?= $number ?>">
        <div class="card-header">
            <h2 class="card-title" id="account-row-<?= $number ?>"><?= $escape($create ? $lang['user'] . ' ' . $number : $copy['edit']) ?></h2>
        </div>
        <div class="card-body d-grid gap-4">
            <div class="row g-3">
                <div class="col-md-6"><?php $render('user_name', $lang['field_username'], required: true); ?></div>
                <div class="col-md-6"><?php $render('user_email', $lang['field_email'], 'email', required: true); ?></div>
                <div class="col-md-6"><?php $render('user_level', $lang['field_userlevel'], options: $roles, required: true); ?></div>
                <div class="col-md-6"><?php $render('user_password', $lang['field_password'], 'password', required: $create, hint: $create ? '' : $copy['password_hint']); ?></div>
                <?php if (!$create && $offerActivation): ?>
                    <div class="col-12">
                        <div class="form-check mb-0">
                            <input class="form-check-input<?= isset($errors['activation']) ? ' is-invalid' : '' ?>" type="checkbox" name="activation" id="acp-account-activation"
                                value="1"<?= $notify ? ' checked' : '' ?><?= isset($errors['activation']) ? ' aria-invalid="true" aria-describedby="acp-account-activation-error"' : '' ?>>
                            <label class="form-check-label" for="acp-account-activation"><?= $escape($copy['notify']) ?></label>
                        </div>
                        <?php if (isset($errors['activation'])): ?>
                            <p class="invalid-feedback d-block mb-0 text-break" id="acp-account-activation-error"><?= $escape($errors['activation']) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            <details class="border-top pt-3"<?= $profileOpen ? ' open' : '' ?>>
                <summary class="fw-semibold"><?= $escape($copy['privacy']) ?></summary>
                <div class="row g-3 mt-1">
                    <div class="col-md-6"><?php $render('user_homepage', $lang['field_homepage']); ?></div>
                    <div class="col-md-6"><?php $render('user_icq', $lang['field_icq']); ?></div>
                    <div class="col-sm-6 col-xl-4"><?php $render('user_showemail', $lang['field_showemail'], 'radio', $yesNo); ?></div>
                    <div class="col-sm-6 col-xl-4"><?php $render('user_allowemails', $lang['field_allowemails'], 'radio', $yesNo); ?></div>
                    <div class="col-sm-6 col-xl-4"><?php $render('user_invisible', $lang['field_invisible'], 'radio', $yesNo); ?></div>
                </div>
            </details>
            <?php if (!$create): ?>
                <details class="border-top pt-3"<?= $datesOpen ? ' open' : '' ?>>
                    <summary class="fw-semibold"><?= $escape($copy['dates']) ?></summary>
                    <p class="form-hint mt-2" id="acp-account-date-hint"><?= $escape($copy['date_hint']) ?></p>
                    <div class="row g-3">
                        <div class="col-md-6"><?php $render('user_joindate', $lang['field_joindate'], 'datetime-local', hintId: 'acp-account-date-hint'); ?></div>
                        <div class="col-md-6"><?php $render('user_lastaction', $lang['field_lastaction'], 'datetime-local', hintId: 'acp-account-date-hint'); ?></div>
                    </div>
                </details>
            <?php endif; ?>
            <?php if ($extra !== []): ?>
                <fieldset class="border-top pt-3">
                    <legend class="h4"><?= $escape($copy['extra']) ?></legend>
                    <div class="row g-3">
                        <?php foreach ($extra as $field => $definition): ?>
                            <div class="<?= $definition['type'] === 'textarea' ? 'col-12' : 'col-md-6' ?>">
                                <?php
                                $render(
                                    $field,
                                    strip_tags($definition['label']),
                                    $definition['type'],
                                    $definition['type'] === 'radio' ? $yesNo : null,
                                    $definition['required'],
                                );
                                ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endif; ?>
        </div>
    </section>
    <?php
}

function fourcmsAccountView(
    bool $create,
    array $rows,
    array $extra,
    array $errors,
    array $notice,
    int $id = 0,
    bool $offerActivation = false,
    bool $notify = false,
    string $revision = '',
    string $seenLastAction = '',
    array $origin = [],
): void {
    global $lang, $site_sess, $l;
    $escape = 'fourcmsAdminEscape';
    $copy = fourcmsAccountViewCopy();
    $count = count($rows);
    $roles = ['' => $copy['select_role']] + array_diff_key(fourcmsUsersRoles(), [GUEST => true]);
    $directoryRoute = fourcmsUsersDirectoryReturn($origin, $id > 0 ? $id : null);
    $directory = fourcmsUsersHref(!$create && $id === 0 ? $directoryRoute . '#user-directory-result' : $directoryRoute);
    ?>
    <div class="d-grid gap-3">
        <?php if ($notice !== []): ?>
            <?php $style = match ($notice['type']) { 'success' => 'success', 'warning' => 'warning', default => 'danger' }; ?>
            <div class="alert alert-<?= $style ?> mb-0 text-break" role="<?= $style === 'danger' ? 'alert' : 'status' ?>"
                 <?= !$create && $errors === [] ? 'id="user-account-response" tabindex="-1"' : '' ?>>
                <p class="mb-0"><?= $escape($notice['text']) ?></p>
                <?php if (!$create && $style === 'success'): ?>
                    <a class="alert-link d-inline-block mt-2" href="<?= $directory ?>"><?= $escape($copy['back']) ?></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($errors !== []): ?>
            <div class="alert alert-danger mb-0 text-break" role="alert"<?= !$create ? ' id="user-account-response" tabindex="-1"' : '' ?>>
                <p class="fw-semibold mb-1"><?= $escape($copy['review']) ?></p>
                <ul class="mb-0">
                    <?php foreach (array_unique($errors) as $error): ?><li><?= $escape($error) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($rows === []): ?>
            <div class="d-flex gap-2 flex-wrap">
                <a class="btn" href="<?= $directory ?>"><?= $escape($copy['back']) ?></a>
                <?php if ($create): ?><a class="btn btn-primary" href="<?= fourcmsUsersHref('users.php?action=addusers') ?>"><?= $escape($copy['again']) ?></a><?php endif; ?>
            </div>
        <?php else: ?>
            <?php if ($create): ?>
                <form class="card" method="get" action="<?= fourcmsUsersHref('users.php') ?>">
                    <input type="hidden" name="action" value="addusers">
                    <?php if ($site_sess->mode === 'get'): ?>
                        <input type="hidden" name="<?= $escape(SESSION_NAME) ?>" value="<?= $escape($site_sess->session_id) ?>">
                    <?php endif; ?>
                    <?php if (is_string($l) && $l !== ''): ?>
                        <input type="hidden" name="l" value="<?= $escape($l) ?>">
                    <?php endif; ?>
                    <div class="card-body d-flex flex-wrap gap-3 align-items-end">
                        <div>
                            <label class="form-label" for="acp-account-count"><?= $escape($copy['count']) ?></label>
                            <select class="form-select" name="num_newusers" id="acp-account-count">
                                <?php for ($number = 1; $number <= 10; $number++): ?>
                                    <option value="<?= $number ?>"<?= $number === $count ? ' selected' : '' ?>><?= $number ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <button class="btn" type="submit"><?= $escape($copy['prepare']) ?></button>
                    </div>
                </form>
                <?php if ($errors !== [] || $notice !== []): ?>
                    <p class="alert alert-info mb-0" role="status"><?= $escape($copy['password_retry']) ?></p>
                <?php endif; ?>
            <?php endif; ?>

            <form class="d-grid gap-3" method="post" action="<?= fourcmsUsersHref($create ? 'users.php' : 'users.php#user-account-response') ?>" autocomplete="off">
                <?php fourcmsUsersToken(); ?>
                <input type="hidden" name="action" value="<?= $create ? 'saveusers' : 'updateuser' ?>">
                <?php if ($create): ?>
                    <input type="hidden" name="num_newusers" value="<?= $count ?>">
                <?php else: ?>
                    <?php fourcmsUsersDirectoryOriginFields($origin); ?>
                    <input type="hidden" name="user_id" value="<?= $id ?>">
                    <input type="hidden" name="edit_revision" value="<?= $escape($revision) ?>">
                    <input type="hidden" name="seen_lastaction" value="<?= $escape($seenLastAction) ?>">
                <?php endif; ?>
                <?php foreach ($rows as $offset => $row): ?>
                    <?php fourcmsAccountViewRow($create, $offset + 1, $row, $roles, $extra, $errors, $copy, $offerActivation, $notify); ?>
                <?php endforeach; ?>
                <div class="d-flex gap-2 flex-wrap justify-content-end">
                    <a class="btn" href="<?= $directory ?>"><?= $escape($notice === [] ? $copy['cancel'] : $copy['back']) ?></a>
                    <button class="btn btn-primary" type="submit"><?= $escape($create ? $copy['add'] : $lang['save_changes']) ?></button>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <?php
}
