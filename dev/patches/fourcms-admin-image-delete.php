<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-image-deletion.php';
require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';

function fourcmsImageDeleteCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'select' => 'Wähle bis zu 100 Bilder zum Löschen aus.',
            'missing' => 'Mindestens ein ausgewähltes Bild ist nicht mehr verfügbar. Wähle die Bilder erneut aus.',
            'stale' => 'Die Auswahl hat sich seit der Prüfung geändert. Prüfe den aktuellen Stand.',
            'expired' => 'Die Bestätigung ist abgelaufen oder wurde bereits verwendet. Öffne sie erneut.',
            'busy' => 'Der Bildbestand wird gerade geändert. Versuche es erneut.',
            'restored' => 'Die Löschung wurde rückgängig gemacht. Die Datensätze und Dateien sind erhalten.',
            'uncertain' => 'Die Löschung konnte nicht vollständig geprüft werden. Prüfe Bildliste und Dateispeicher.',
            'deleted' => 'Die ausgewählten Bilder wurden gelöscht.',
            'media' => 'Einige Dateien brauchen eine manuelle Prüfung.',
            'lightbox' => 'Einige Lightbox-Listen konnten nicht vollständig bereinigt werden.',
        ],
        'es' => [
            'select' => 'Selecciona hasta 100 imágenes para eliminar.',
            'missing' => 'Al menos una imagen ya no está disponible. Vuelve a seleccionar las imágenes.',
            'stale' => 'La selección cambió desde la revisión. Comprueba el estado actual.',
            'expired' => 'La confirmación caducó o ya se utilizó. Ábrela de nuevo.',
            'busy' => 'El catálogo de imágenes se está actualizando. Inténtalo de nuevo.',
            'restored' => 'Se revirtió la eliminación. Se conservaron los registros y los archivos.',
            'uncertain' => 'No se pudo verificar toda la eliminación. Revisa la lista y los archivos.',
            'deleted' => 'Se eliminaron las imágenes seleccionadas.',
            'media' => 'Algunos archivos necesitan revisión manual.',
            'lightbox' => 'No se pudieron limpiar por completo algunas listas de Lightbox.',
        ],
        default => [
            'select' => 'Select up to 100 images to delete.',
            'missing' => 'At least one selected image is unavailable. Select the images again.',
            'stale' => 'The selection changed after you reviewed it. Check the current details.',
            'expired' => 'The confirmation expired or was already used. Open it again.',
            'busy' => 'The image catalogue is being updated. Try again.',
            'restored' => 'Deletion was rolled back. The records and files were preserved.',
            'uncertain' => 'Deletion could not be fully verified. Check the image list and storage.',
            'deleted' => 'The selected images were deleted.',
            'media' => 'Some files require manual review.',
            'lightbox' => 'Some Lightbox lists could not be fully cleaned up.',
        ],
    };
}

function fourcmsImageDeleteIds(mixed $input): array
{
    if (!is_array($input) || !array_is_list($input) || $input === [] || count($input) > 100) {
        return [];
    }
    $ids = [];
    foreach ($input as $id) {
        if (!is_string($id) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $id) || (int) $id > 4294967295) {
            return [];
        }
        $ids[(int) $id] = (int) $id;
    }
    sort($ids, SORT_NUMERIC);
    return $ids;
}

function fourcmsImageDeleteVersion(array $plan): string
{
    $volatile = array_flip(['image_hits', 'image_downloads', 'image_votes', 'image_rating', 'image_comments']);
    $images = array_map(static fn (array $image): array => array_diff_key($image, $volatile), $plan['images']);
    $media = $plan['media'];
    ksort($media, SORT_NUMERIC);
    return hash('sha256', serialize([
        fourcmsCategoryCanonicalRows($images), fourcmsCategoryCanonicalRows($plan['comments']),
        fourcmsCategoryCanonicalRows($plan['cards']), $media,
    ]));
}

function fourcmsImageDeleteLightboxes(array $ids): bool
{
    // Match whole numeric tokens, including zero-padded IDs in old lists.
    $pattern = '(^|[[:space:]])0*(' . implode('|', $ids) . ')([[:space:]]|$)';
    $table = LIGHTBOXES_TABLE;
    try {
        $matching = fourcmsContentQuery("SELECT lightbox_id FROM $table WHERE lightbox_image_ids REGEXP ?",
            [$pattern])->fetch_all(MYSQLI_NUM);
        $keys = array_values(array_unique(array_column($matching, 0)));
        if ($keys === []) {
            return true;
        }

        $expected = fourcmsCategoryRowsFor($table, 'lightbox_id', $keys);
        $selected = array_fill_keys($ids, true);
        $seen = [];
        foreach ($expected as &$row) {
            $before = $row['lightbox_image_ids'];
            $parts = preg_split('/[[:space:]]+/', trim((string) $before), flags: PREG_SPLIT_NO_EMPTY);
            $remaining = array_filter($parts,
                static fn (string $id): bool => !ctype_digit($id) || !isset($selected[(int) $id]));
            if (count($parts) === count($remaining)) {
                continue;
            }

            $row['lightbox_image_ids'] = implode(' ', $remaining);
            $identity = [$row['lightbox_id'], $row['user_id'], $row['lightbox_lastaction'], $before];
            $hash = serialize($identity);
            if (!isset($seen[$hash])) {
                fourcmsContentQuery("UPDATE $table SET lightbox_image_ids = ? WHERE BINARY lightbox_id = BINARY ?
                    AND user_id = ? AND lightbox_lastaction = ? AND BINARY lightbox_image_ids = BINARY ?",
                    [$row['lightbox_image_ids'], ...$identity]);
                $seen[$hash] = true;
            }
        }
        unset($row);
        return fourcmsCategoryCanonicalRows(fourcmsCategoryRowsFor($table, 'lightbox_id', $keys))
            === fourcmsCategoryCanonicalRows($expected);
    } catch (RuntimeException) {
        return false;
    }
}

function fourcmsImageDeleteRows(array $plan): array
{
    $commentCounts = array_count_values(array_column($plan['comments'], 'image_id'));
    $cardCounts = array_count_values(array_column($plan['cards'], 'image_id'));
    return array_map(static fn (array $row): array => $row + [
        'delete_comments' => $commentCounts[$row['image_id']] ?? 0,
        'delete_ecards' => $cardCounts[$row['image_id']] ?? 0,
    ], $plan['images']);
}

function fourcmsImageDeleteDispatch(bool $writing, array $input): never
{
    global $site_sess, $user_info;
    header('Cache-Control: no-store');
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if ($writing || $method === 'POST') {
        fourcmsReviewRequirePost();
    }
    $copy = fourcmsImageDeleteCopy();
    $state = $site_sess->get_session_var('fourcms_image_delete');
    $state = is_array($state) ? $state : [];
    $owner = (int) $user_info['user_id'];
    $source = fourcmsImagesSource($_GET['source'] ?? null);
    $back = fourcmsImagesBack($source);
    $receipt = $input['delete_receipt'] ?? null;
    if (!$writing && $receipt !== null) {
        if (in_array($method, ['GET', 'HEAD'], true) && is_string($receipt) && isset($state[$receipt]['notice'])
            && $state[$receipt]['owner'] === $owner && $state[$receipt]['expires'] >= time()) {
            $result = $state[$receipt];
            if ($method === 'GET') {
                unset($state[$receipt]);
                $site_sess->set_session_var('fourcms_image_delete', $state);
            }
            fourcmsImageDeleteRender([], [], $result['back'], notice: $result['notice'], isWarning: $result['warning'] ?? false);
        }
        $target = $back . (str_contains($back, '#') ? '' : '#image-search-results');
        header('Location: ' . $site_sess->url($target, '&'), true, 302);
        exit;
    }

    $ticket = $input['revision'] ?? null;
    $confirmation = is_string($ticket) ? ($state[$ticket] ?? []) : [];
    $removeFiles = true;
    $auditFindings = null;
    if ($writing) {
        if (!isset($confirmation['version']) || $confirmation['owner'] !== $owner || $confirmation['expires'] < time()) {
            http_response_code(409);
            fourcmsImageDeleteRender([], [], $back, notice: $copy['expired'], isError: true);
        }
        $mode = $input['delfromserver'] ?? null;
        $ids = fourcmsImageDeleteIds($input['deleteimages'] ?? null);
        $back = $confirmation['back'];
        $source = $confirmation['source'] ?? null;
        if (!in_array($mode, ['0', '1'], true) || $confirmation['ids'] !== $ids) {
            http_response_code(400);
            fourcmsImageDeleteRender([], [], $back, notice: $copy['select'], isError: true);
        }
        $removeFiles = $mode === '1';
        $auditFindings = $confirmation['audit_findings'] ?? null;
    } else {
        $ids = fourcmsImageDeleteIds(isset($input['image_id']) ? [$input['image_id']] : ($input['deleteimages'] ?? null));
        if ($ids === []) {
            http_response_code(422);
            fourcmsImageDeleteRender([], [], $back, notice: $copy['select'], isError: true);
        }
        if (isset($_GET['audit'])) {
            $audit = $site_sess->get_session_var('fourcms_file_audit_removal');
            $findings = $audit['findings'] ?? [];
            if ($findings === [] || ($audit['ticket'] ?? null) !== ($_GET['audit'] ?? null)
                || $audit['source'] !== $source || $audit['owner'] !== $owner || $audit['expires'] < time()
                || count($ids) !== count($findings) || array_diff($ids, array_keys($findings)) !== []) {
                http_response_code(409);
                fourcmsImageDeleteRender([], [], $back, notice: $copy['expired'], isError: true);
            }
            $auditFindings = $findings;
            if (count($ids) === 1) {
                $back = fourcmsImagesBack($source, $ids[0]);
            }
        }
    }

    $notice = null;
    $newReceipt = null;
    $plan = null;
    $categories = [];
    $lock = null;
    $locked = false;
    try {
        [$categories] = fourcmsImagesCategories();
        if ($writing) {
            $lock = fourcmsCategoryWriteLock();
            if ($lock === null) {
                http_response_code(503);
                fourcmsImageDeleteRender([], [], $back, notice: $copy['busy'], isError: true);
            }
            $tables = array_unique([IMAGES_TABLE, IMAGES_TEMP_TABLE, COMMENTS_TABLE, POSTCARDS_TABLE,
                USERS_TABLE, WORDMATCH_TABLE, WORDLIST_TABLE, LIGHTBOXES_TABLE]);
            fourcmsContentQuery('LOCK TABLES ' . implode(' WRITE, ', $tables) . ' WRITE');
            $locked = true;
        }

        $images = fourcmsCategoryRowsFor(IMAGES_TABLE, 'image_id', $ids);
        if ($auditFindings !== null) {
            require_once ROOT_PATH . 'includes/fourcms-file-audit-remote.php';
            $images = array_filter($images, static fn (array $row): bool =>
                fourcmsFileAuditCurrent($row, $auditFindings[(int) $row['image_id']])['reviewable']);
        }
        if (count($images) !== count($ids)) {
            http_response_code($writing || $auditFindings !== null ? 409 : 404);
            $notice = $copy[$auditFindings !== null ? 'stale' : 'missing'];
        } else {
            usort($images, static fn (array $a, array $b): int => (int) $a['image_id'] <=> (int) $b['image_id']);
            $plan = fourcmsImageDeletionPlan($images);
            if ($writing) {
                unset($state[$ticket]);
                $site_sess->set_session_var('fourcms_image_delete', $state);
                if (!hash_equals($confirmation['version'], fourcmsImageDeleteVersion($plan))) {
                    http_response_code(409);
                    $notice = $copy['stale'];
                } else {
                    $status = fourcmsImageDeletionApply($plan, $removeFiles);
                    if (in_array($status, ['deleted', 'media'], true)) {
                        $message = $copy['deleted'];
                        if ($status === 'media') {
                            $message .= ' ' . $copy['media'];
                        }
                        $lightboxesClean = fourcmsImageDeleteLightboxes($ids);
                        if (!$lightboxesClean) {
                            $message .= ' ' . $copy['lightbox'];
                        }
                        $newReceipt = bin2hex(random_bytes(24));
                        $state[$newReceipt] = ['owner' => $owner, 'expires' => time() + 1800, 'back' => $back,
                            'notice' => $message, 'warning' => $status === 'media' || !$lightboxesClean];
                        $site_sess->set_session_var('fourcms_image_delete', array_slice($state, -6, null, true));
                    } else {
                        http_response_code(500);
                        $notice = $copy[$status === 'restored' ? 'restored' : 'uncertain'];
                        if ($status !== 'restored') {
                            $plan = null;
                        }
                    }
                }
            }
        }
    } catch (RuntimeException) {
        $plan = null;
        http_response_code(503);
        $notice = $copy['uncertain'];
    } finally {
        if ($locked) {
            try {
                fourcmsContentQuery('UNLOCK TABLES');
            } catch (RuntimeException) {
                error_log('4cms image deletion could not confirm table unlock.');
            }
        }
        if ($lock !== null) {
            fourcmsUploadCategoryRelease($lock);
        }
    }

    if ($newReceipt !== null) {
        $receiptRoute = fourcmsImagesActionRoute('removeimage', $source) . '&delete_receipt=' . $newReceipt . '#image-delete-response';
        header('Location: ' . $site_sess->url($receiptRoute, '&'), true, 303);
        exit;
    }
    if ($plan === null) {
        fourcmsImageDeleteRender([], [], $back, notice: $notice, isError: true);
    }
    $ticket = bin2hex(random_bytes(24));
    $state[$ticket] = ['owner' => $owner, 'expires' => time() + 1800, 'back' => $back, 'source' => $source,
        'ids' => $ids, 'version' => fourcmsImageDeleteVersion($plan), 'audit_findings' => $auditFindings];
    $site_sess->set_session_var('fourcms_image_delete', array_slice($state, -6, null, true));
    fourcmsImageDeleteRender(fourcmsImageDeleteRows($plan), $categories, $back, $ticket, $notice, $notice !== null,
        $removeFiles, source: $source);
}
