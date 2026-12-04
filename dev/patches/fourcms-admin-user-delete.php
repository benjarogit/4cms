<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'admin/fourcms-admin-user-delete-plan.php';
require_once ROOT_PATH . 'admin/fourcms-admin-user-delete-writer.php';

function fourcmsUserDeleteMessage(string $code): string
{
    $translations = match (fourcmsAdminLabels()[0]) {
        'de' => [
            'invalid' => 'Wähle bis zu 100 gültige Konten aus und bestätige beide Optionen.',
            'self' => 'Dein eigenes Administratorkonto kann hier nicht gelöscht werden.',
            'author' => 'Dein Administratorkonto oder deine Anmeldung hat sich geändert. Melde dich erneut an.',
            'invalidated' => 'Die Bestätigung ist abgelaufen oder wurde bereits verwendet. Öffne sie erneut.',
            'missing' => 'Mindestens ein gewähltes Konto ist nicht mehr verfügbar.',
            'changed' => 'Konten oder ihre zugehörigen Daten haben sich geändert. Prüfe den aktuellen Stand.',
            'busy' => 'Konten oder Galeriedaten werden gerade geändert. Versuche es erneut.',
            'restored' => 'Die Löschung wurde rückgängig gemacht. Die Datensätze wurden wiederhergestellt und geprüft.',
            'uncertain' => 'Das Ergebnis ist unklar. Prüfe Konten, Gruppen und Galeriedaten vor einem erneuten Versuch.',
            'deleted' => 'Die ausgewählten Konten wurden gelöscht.',
            'external' => 'Die lokalen Galeriedaten der ausgewählten Konten wurden bearbeitet. Die externen Konten bleiben bestehen.',
            'media' => 'Einige Dateien brauchen eine manuelle Prüfung.',
            'method' => 'Sende die Löschung über das Bestätigungsformular.',
        ],
        'es' => [
            'invalid' => 'Selecciona hasta 100 cuentas válidas y confirma las dos opciones.',
            'self' => 'No puedes eliminar aquí tu propia cuenta de administrador.',
            'author' => 'Tu cuenta de administrador o tu sesión ha cambiado. Vuelve a iniciar sesión.',
            'invalidated' => 'La confirmación ha caducado o ya se ha utilizado. Ábrela de nuevo.',
            'missing' => 'Al menos una cuenta seleccionada ya no está disponible.',
            'changed' => 'Las cuentas o sus datos asociados han cambiado. Revisa el estado actual.',
            'busy' => 'Las cuentas o los datos de la galería se están actualizando. Inténtalo de nuevo.',
            'restored' => 'Se revirtió la eliminación. Se restauraron y verificaron los registros.',
            'uncertain' => 'No se pudo verificar el resultado. Revisa las cuentas, los grupos y la galería antes de volver a intentarlo.',
            'deleted' => 'Se eliminaron las cuentas seleccionadas.',
            'external' => 'Se procesaron los datos locales de la galería. Las cuentas externas permanecen en su sitio.',
            'media' => 'Algunos archivos necesitan revisión manual.',
            'method' => 'Envía la eliminación a través del formulario de confirmación.',
        ],
        default => [
            'invalid' => 'Select up to 100 valid accounts and confirm both options.',
            'self' => 'You cannot delete your own administrator account here.',
            'author' => 'Your administrator account or session changed. Sign in again.',
            'invalidated' => 'The confirmation expired or was already used. Open it again.',
            'missing' => 'At least one selected account is no longer available.',
            'changed' => 'Accounts or their related data have changed. Review the current state.',
            'busy' => 'Accounts or gallery data are being updated. Try again.',
            'restored' => 'Deletion was rolled back. The records were restored and verified.',
            'uncertain' => 'The outcome could not be verified. Check the accounts, groups and gallery data before retrying.',
            'deleted' => 'The selected accounts were deleted.',
            'external' => 'Local gallery data was processed. The external accounts remain in place.',
            'media' => 'Some files require manual review.',
            'method' => 'Submit the deletion using the confirmation form.',
        ],
    };
    return $translations[$code];
}

function fourcmsUserDeleteIds(mixed $selected): array
{
    if (!is_array($selected) || !array_is_list($selected) || $selected === [] || count($selected) > 100) {
        return [];
    }
    $ids = [];
    foreach ($selected as $value) {
        if (!is_string($value) || preg_match('/\A[1-9][0-9]{0,9}\z/', $value) !== 1 || (int) $value > 2147483647) {
            return [];
        }
        $ids[(int) $value] = (int) $value;
    }
    sort($ids, SORT_NUMERIC);
    return $ids;
}

function fourcmsUserDeletePage(string $back, ?string $notice = null, int $status = 200, string $kind = 'success',
    ?array $plan = null, ?string $ticket = null, array $selection = []): never
{
    [$rows, $counts] = $plan === null ? [[], []] : fourcmsUserDeleteSummary($plan);
    http_response_code($status);
    show_admin_header();
    fourcmsUserDeleteView($rows, $counts, $back, $ticket, $notice, $kind, $plan['external'] ?? false, $selection);
    show_admin_footer();
    exit;
}

function fourcmsUserDeleteActor(int $id): bool
{
    global $site_sess;
    $fields = fourcmsUserDeleteStorageFields();
    $row = fourcmsUserDeleteRows([$id], USERS_TABLE, $fields['user_id'])[0] ?? null;
    $fingerprint = $site_sess->get_session_var('fourcms_password_fingerprint');
    return $row !== null && (int) $row[$fields['user_level']] === ADMIN && is_string($fingerprint) && $fingerprint !== ''
        && hash_equals($fingerprint, hash('sha256', (string) $row[$fields['user_password']]));
}

function fourcmsUserDeleteDispatch(string $action, array $post, array $query): never
{
    global $site_sess, $user_info, $csrf_protection_enable, $csrf_protection_backend;
    $writer = $action === 'deleteuser';
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    $origin = fourcmsUsersDirectoryOrigin($post + $query);
    $back = fourcmsUsersDirectoryReturn($origin);
    if ($writer && $method !== 'POST') {
        header('Allow: POST');
        fourcmsUserDeletePage($back, fourcmsUserDeleteMessage('method'), 405, 'danger');
    }
    if ($method === 'POST' && (!$csrf_protection_enable || !$csrf_protection_backend)) {
        csrf_check();
    }
    $actor = (int) $user_info['user_id'];
    $external = defined('USER_INTEGRATION') && strtolower((string) USER_INTEGRATION) !== 'none';
    $state = $site_sess->get_session_var('fourcms_user_delete');
    $state = is_array($state) ? array_filter($state, static fn (array $entry): bool => $entry['expires'] >= time()) : [];
    if (!$writer && isset($query['delete_receipt'])) {
        $receiptId = $query['delete_receipt'];
        $receipt = is_string($receiptId) ? ($state[$receiptId] ?? []) : [];
        if (isset($receipt['notice']) && $receipt['actor'] === $actor) {
            unset($state[$receiptId]);
            $site_sess->set_session_var('fourcms_user_delete', $state);
            fourcmsUserDeletePage($receipt['back'], $receipt['notice'], kind: $receipt['kind']);
        }
        fourcmsUserDeletePage($back, fourcmsUserDeleteMessage('invalidated'), 409, 'warning');
    }
    $revision = $post['revision'] ?? null;
    $confirmed = $writer && is_string($revision) ? ($state[$revision] ?? []) : [];
    if (($confirmed['actor'] ?? null) === $actor && isset($confirmed['version'])) {
        $origin = $confirmed['origin'] ?? [];
        $back = $confirmed['back'];
    }
    $input = $method === 'POST' ? $post : $query;
    $ids = fourcmsUserDeleteIds(!$writer && isset($input['user_id']) ? [$input['user_id']] : ($input['deleteusers'] ?? null));
    $selection = array_intersect_key($post, ['delimages' => true, 'delcomments' => true]);
    if ($ids === [] || ($writer && (!in_array($selection['delimages'] ?? null, ['0', '1'], true)
        || !in_array($selection['delcomments'] ?? null, ['0', '1'], true)))) {
        fourcmsUserDeletePage($back, fourcmsUserDeleteMessage('invalid'), 422, 'danger');
    }
    if (in_array($actor, $ids, true)) {
        fourcmsUserDeletePage($back, fourcmsUserDeleteMessage('self'), 403, 'danger');
    }
    if ($writer && (!isset($confirmed['version']) || $confirmed['actor'] !== $actor || $confirmed['ids'] !== $ids)) {
        fourcmsUserDeletePage($back, fourcmsUserDeleteMessage('invalidated'), 409, 'warning');
    }
    $lock = null;
    $locked = false;
    $plan = null;
    $result = '';
    try {
        if ($writer) {
            $lock = fourcmsCategoryWriteLock();
            if ($lock === null) {
                fourcmsUserDeletePage($back, fourcmsUserDeleteMessage('busy'), 503, 'warning');
            }
            $tables = array_unique([USERS_TABLE, GROUPS_TABLE, GROUP_MATCH_TABLE, GROUP_ACCESS_TABLE, LIGHTBOXES_TABLE,
                SESSIONS_TABLE, SESSIONVARS_TABLE, IMAGES_TABLE, IMAGES_TEMP_TABLE, COMMENTS_TABLE, POSTCARDS_TABLE, WORDMATCH_TABLE, WORDLIST_TABLE]);
            fourcmsContentQuery('LOCK TABLES ' . implode(' WRITE, ', $tables) . ' WRITE');
            $locked = true;
            if (!fourcmsUserDeleteActor($actor)) {
                $result = 'author';
            }
        }
        if ($result === '') {
            $plan = fourcmsUserDeletePlan($ids, $external);
            if ($plan === null) {
                $result = 'missing';
            }
        }
        if ($writer) {
            unset($state[$revision]);
            $site_sess->set_session_var('fourcms_user_delete', $state);
            if ($result === '' && !hash_equals($confirmed['version'], fourcmsUserDeleteVersion($plan))) {
                $result = 'changed';
            }
            if ($result === '') {
                $result = fourcmsUserDeleteApply($ids, $plan, $selection['delimages'] === '1', $selection['delcomments'] === '1');
            }
        }
    } catch (RuntimeException) {
        $result = 'uncertain';
    } finally {
        if ($locked) {
            try {
                fourcmsContentQuery('UNLOCK TABLES');
            } catch (RuntimeException) {
                $result = 'uncertain';
            }
        }
        if ($lock !== null) {
            fourcmsUploadCategoryRelease($lock);
        }
    }
    if (in_array($result, ['deleted', 'media'], true)) {
        $notice = fourcmsUserDeleteMessage($external ? 'external' : 'deleted');
        $media = $result === 'media';
        $receipt = bin2hex(random_bytes(24));
        $state[$receipt] = ['actor' => $actor, 'expires' => time() + 1800, 'back' => $back,
            'notice' => $media ? $notice . ' ' . fourcmsUserDeleteMessage('media') : $notice, 'kind' => $media ? 'warning' : 'success'];
        $site_sess->set_session_var('fourcms_user_delete', array_slice($state, -6, null, true));
        header('Cache-Control: no-store');
        $route = 'users.php?' . http_build_query(['action' => 'removeuser', 'delete_receipt' => $receipt] + $origin, '', '&', PHP_QUERY_RFC3986);
        header('Location: ' . $site_sess->url($route, '&'), true, 303);
        exit;
    }
    $status = match ($result) {
        '' => 200,
        'author' => 403,
        'missing' => $writer ? 409 : 404,
        'restored' => 500,
        'changed' => 409,
        default => 503,
    };
    $notice = $result === '' ? null : fourcmsUserDeleteMessage($result);
    if ($plan !== null && in_array($result, ['', 'changed', 'restored'], true)) {
        $ticket = bin2hex(random_bytes(24));
        $state[$ticket] = ['expires' => time() + 1800, 'actor' => $actor, 'ids' => $ids, 'back' => $back, 'origin' => $origin,
            'version' => fourcmsUserDeleteVersion($plan)];
        $site_sess->set_session_var('fourcms_user_delete', array_slice($state, -6, null, true));
        fourcmsUserDeletePage($back, $notice, $status, $result === '' ? 'success' : 'warning', $plan, $ticket, $selection);
    }
    fourcmsUserDeletePage($back, $notice, $status, 'danger');
}
