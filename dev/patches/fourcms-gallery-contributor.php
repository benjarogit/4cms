<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';
require_once ROOT_PATH . 'includes/fourcms-comment-storage.php';
require_once ROOT_PATH . 'includes/fourcms-image-storage.php';
require_once ROOT_PATH . 'includes/fourcms-gallery-upload.php';

function fourcmsContributorCopy(): array
{
    global $config;
    $keys = ['stale', 'invalid', 'busy', 'restored', 'attention', 'index', 'media', 'image_consequence', 'comment_consequence'];
    $labels = match ($config['language_dir']) {
        'deutsch' => ['Der Beitrag wurde seit dem Öffnen geändert. Prüfe den aktuellen Stand.',
            'Prüfe die Pflichtfelder und die Länge der Eingaben.', 'Die Galerie wird gerade aktualisiert. Versuche es erneut.',
            'Die Änderung konnte nicht gespeichert werden. Der vorherige Stand ist erhalten.',
            'Die Änderung konnte nicht vollständig geprüft werden. Prüfe den Beitrag vor einem erneuten Versuch.',
            'Die Bilddaten wurden gespeichert. Der Suchindex konnte nicht vollständig aktualisiert werden.',
            'Das Bild wurde entfernt. Die zugehörigen Dateien konnten nicht vollständig bereinigt werden.',
            'Das Bild, seine Kommentare, E-Cards und Suchtreffer werden entfernt. Von anderen Bildern verwendete Dateien bleiben erhalten.',
            'Der Kommentar wird dauerhaft entfernt. Die Kommentarzähler werden neu berechnet.'],
        'spanish' => ['El contenido cambió desde que abriste la página. Revisa la versión actual.',
            'Comprueba los campos obligatorios y su longitud.', 'La galería se está actualizando. Inténtalo de nuevo.',
            'No se pudo guardar el cambio. Se conserva la versión anterior.',
            'No se pudo verificar todo el cambio. Revisa el contenido antes de volver a intentarlo.',
            'Se guardaron los datos de la imagen. No se pudo actualizar todo el índice de búsqueda.',
            'Se eliminó la imagen. No se pudieron limpiar todos sus archivos.',
            'Se eliminarán la imagen, sus comentarios, postales y resultados de búsqueda. Los archivos compartidos se conservarán.',
            'El comentario se eliminará permanentemente. Se volverán a calcular los contadores.'],
        default => ['The item changed after you opened the page. Review the current version.',
            'Check the required fields and their length.', 'The gallery is being updated. Try again.',
            'The change could not be saved. The previous version was preserved.',
            'The change could not be fully verified. Check the item before trying again.',
            'The image details were saved. The search index could not be completely updated.',
            'The image was removed. Its files could not be completely cleaned up.',
            'The image, its comments, eCards and search entries will be removed. Files used by other images are kept.',
            'The comment will be permanently removed. Comment counts will be recalculated.'],
    };
    return array_combine($keys, $labels) + ['cancel' => match ($config['language_dir']) {
        'deutsch' => 'Abbrechen',
        'spanish' => 'Cancelar',
        default => 'Cancel',
    }];
}

function fourcmsContributorEscape(string $text): string
{
    return strtr(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), ['{' => '&#123;', '}' => '&#125;']);
}

function fourcmsContributorId(mixed $value): ?int
{
    return is_string($value) && preg_match('/\A[0-9]{1,10}\z/', $value)
        && (int)$value > 0 && (int)$value <= 4294967295 ? (int)$value : null;
}

function fourcmsContributorTarget(int $id, bool $isComment): ?array
{
    $comment = $isComment ? (fourcmsCommentsRows([$id])[0] ?? null) : null;
    if ($isComment && $comment === null) {
        return null;
    }
    $image = fourcmsContentQuery('SELECT * FROM ' . IMAGES_TABLE . ' WHERE image_id=?',
        [$isComment ? (int)$comment['image_id'] : $id])->fetch_assoc();
    return $image === null ? null : ['image' => $image, 'comment' => $comment];
}

function fourcmsContributorAllowed(array $item, bool $isComment, bool $delete): bool
{
    global $config, $user_info;
    $resource = $isComment ? 'comments' : 'image';
    if ((int)$user_info['user_level'] <= USER_AWAITING || (int)$user_info['user_id'] <= 0) {
        return false;
    }
    if ($user_info['user_level'] != ADMIN && (
        (int)$user_info['user_id'] !== (int)$item['image']['user_id']
        || $config['user_' . ($delete ? 'delete_' : 'edit_') . $resource] != 1
    )) {
        return false;
    }
    $category = (int)$item['image']['cat_id'];
    $fields = $isComment ? ['auth_viewcat', 'auth_viewimage', 'auth_readcomment'] : ['auth_viewcat', 'auth_viewimage'];
    $allowed = fourcmsCategoryCurrentPermissions($category, $fields);
    return $allowed !== null && !in_array(false, $allowed, true);
}

function fourcmsContributorImageFields(array $extra): array
{
    return ['image_name', 'image_description', 'image_keywords', 'image_allow_comments', ...array_keys($extra)];
}

function fourcmsContributorFiles(array $image): array
{
    $files = [];
    foreach (['image_media_file' => MEDIA_PATH, 'image_thumb_file' => THUMB_PATH] as $column => $root) {
        $name = $image[$column];
        if ($name === '' || is_remote($name) || is_local_file($name)) {
            continue;
        }
        // Older names can have aliases encoded as URL escapes or HTML entities.
        // Leave those files for manual cleanup if we cannot establish their identity.
        if (!fourcmsReviewLocalName($name) || strpbrk($name, "&<>\"'?#%") !== false) {
            $files[$column] = null;
            continue;
        }
        $root = rtrim($root, '/');
        $directory = $root . '/' . (int)$image['cat_id'];
        $stat = is_link($root) ? null : fourcmsReviewStat($directory, $name);
        if ($stat !== null) {
            $files[$column] = [$directory, $name, $stat];
        } elseif (is_link($root) || is_link($directory) || is_link($directory . '/' . $name)
            || file_exists($directory . '/' . $name)) {
            $files[$column] = null;
        }
    }
    return $files;
}

function fourcmsContributorRevision(array $item, bool $isComment, bool $delete, array $extra): string
{
    $image = $item['image'];
    $fields = ['image_id', 'cat_id', 'user_id', 'image_active', 'image_media_file',
        'image_thumb_file', 'image_download_url', ...fourcmsContributorImageFields($extra)];
    $state = [array_intersect_key($image, array_flip($fields)), $item['comment']];
    if ($delete && !$isComment) {
        $ids = [(int)$image['image_id']];
        foreach ([COMMENTS_TABLE, POSTCARDS_TABLE] as $table) {
            $state[] = fourcmsCategoryCanonicalRows(fourcmsCategoryRowsFor($table, 'image_id', $ids));
        }
        $state[] = fourcmsContributorFiles($image);
    }
    if (!isset($_SESSION['fourcms_contributor_key'])) {
        $_SESSION['fourcms_contributor_key'] = bin2hex(random_bytes(32));
    }
    return hash_hmac('sha256', serialize([$isComment, $delete, $state]), $_SESSION['fourcms_contributor_key']);
}

function fourcmsContributorValues(array $row, bool $isComment, array $extra): array
{
    $fields = $isComment ? ['comment_headline', 'comment_text'] : fourcmsContributorImageFields($extra);
    $values = [];
    foreach ($fields as $field) {
        $value = (string)($row[$field] ?? '');
        $values[$field] = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return $values;
}

function fourcmsContributorInput(array $post, array $row, bool $isComment, array $extra): array
{
    $values = fourcmsContributorValues($row, $isComment, $extra);
    $original = $values;
    $fields = [];
    $bad = false;
    foreach ($values as $field => $default) {
        $input = $post[$field] ?? null;
        if (!is_string($input) || !preg_match('//u', $input) || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $input)) {
            $bad = true;
            continue;
        }
        $value = trim(str_replace(["\r\n", "\r"], "\n", $input));
        $values[$field] = $value;
        $short = in_array($field, ['image_name', 'comment_headline'], true);
        $required = $short || $field === 'comment_text' || !empty($extra[$field][2]);
        $choice = $field === 'image_allow_comments' || ($extra[$field][1] ?? '') === 'radio';
        if (($required && $value === '') || ($short && (preg_match('/\n|\t/', $value) || preg_match_all('/./us', $value) > 255))
            || ($choice && !in_array($value, ['0', '1'], true))) {
            $bad = true;
            continue;
        }
        if ($value === $original[$field]) {
            $stored = $row[$field];
        } elseif ($field === 'image_description') {
            $stored = strtr(htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), ['[' => '&#91;', ']' => '&#93;']);
        } elseif ($field === 'comment_text' || isset($extra[$field])) {
            $stored = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        } elseif ($field === 'image_keywords') {
            $terms = array_map('trim', preg_split('/[,\n]/', $value));
            $stored = implode(',', array_unique(array_filter($terms, static fn(string $term): bool => $term !== '')));
        } else {
            $stored = $value;
        }
        $fields[$field] = $choice ? (int)$stored : $stored;
        if (strlen((string)$stored) > 65535) {
            $bad = true;
        }
    }
    return [$values, $fields, $bad];
}

function fourcmsContributorUpdateImage(int $id, array $image, array $fields): string
{
    $columns = implode(', ', array_map(static fn(string $field): string => "`$field`=?", array_keys($fields)));
    $sql = 'UPDATE ' . IMAGES_TABLE . " SET $columns WHERE image_id=?";
    $original = array_intersect_key($image, $fields);
    $matches = static function (array $expected) use ($id): bool {
        $row = fourcmsContentQuery('SELECT * FROM ' . IMAGES_TABLE . ' WHERE image_id=?', [$id])->fetch_assoc();
        return $row !== null && array_map('strval', array_intersect_key($row, $expected)) === array_map('strval', $expected);
    };

    try {
        fourcmsContentQuery($sql, [...array_values($fields), $id]);
        $ordered = array_replace($original, $fields);
        if ($matches($ordered)) {
            return fourcmsImageEditIndex($id, array_replace($image, $fields)) ? 'saved' : 'index';
        }
    } catch (RuntimeException) {
        // MyISAM can retain a partial write.
    }
    try {
        if (!$matches($original)) {
            $old = array_replace($fields, $original);
            fourcmsContentQuery($sql, [...array_values($old), $id]);
        }
        return $matches($original) ? 'restored' : 'attention';
    } catch (RuntimeException) {
        return 'attention';
    }
}

function fourcmsContributorDeleteImage(array $image): string
{
    global $user_table_fields;
    $id = (int)$image['image_id'];
    $files = fourcmsContributorFiles($image);
    $comments = fourcmsCategoryRowsFor(COMMENTS_TABLE, 'image_id', [$id]);
    $counters = array_values(array_filter(fourcmsCommentsCounters($comments, !empty($user_table_fields['user_comments'])),
        static fn(array $counter): bool => $counter[3] === 'user_id'));
    $matches = fourcmsCategoryRowsFor(WORDMATCH_TABLE, 'image_id', [$id]);
    $words = array_fill_keys(array_column($matches, 'word_id'), true);
    foreach (fourcmsCategoryRowsFor(WORDMATCH_TABLE, 'word_id', array_keys($words)) as $match) {
        if ((int)$match['image_id'] !== $id) {
            unset($words[$match['word_id']]);
        }
    }
    $unused = array_keys($words);
    $operations = [
        [IMAGES_TABLE, 'image_id', [$id], [$image]],
        [COMMENTS_TABLE, 'image_id', [$id], $comments],
        [POSTCARDS_TABLE, 'image_id', [$id], fourcmsCategoryRowsFor(POSTCARDS_TABLE, 'image_id', [$id])],
        [WORDMATCH_TABLE, 'image_id', [$id], $matches],
        [WORDLIST_TABLE, 'word_id', $unused, fourcmsCategoryRowsFor(WORDLIST_TABLE, 'word_id', $unused)],
    ];
    $attempted = [];
    try {
        foreach ($operations as [$table, $key, $ids, $rows]) {
            if (!$rows) {
                continue;
            }
            $attempted[] = [$table, $key, $ids, $rows];
            foreach (array_chunk($ids, 200) as $chunk) {
                $markers = implode(', ', array_fill(0, count($chunk), '?'));
                fourcmsContentQuery("DELETE FROM $table WHERE $key IN ($markers)", $chunk);
            }
            if (fourcmsCategoryRowsFor($table, $key, $ids) !== []) {
                throw new RuntimeException('Image removal could not be verified.');
            }
        }
        foreach ($counters as $counter) {
            $remaining = fourcmsContentQuery('SELECT COUNT(*) FROM ' . COMMENTS_TABLE . ' WHERE user_id=?', [$counter[4]]);
            fourcmsCommentsSetCounter($counter, (int)$remaining->fetch_row()[0]);
        }
    } catch (RuntimeException) {
        $rowsRestored = fourcmsCategoryRestoreRows($attempted);
        $countersRestored = fourcmsCommentsRestore([], $counters);
        return $rowsRestored && $countersRestored ? 'restored' : 'attention';
    }
    $verified = array_filter($files);
    $clean = fourcmsImageEditClean($verified, (int)$image['cat_id']);
    return $clean && count($verified) === count($files) ? 'deleted' : 'media';
}

function fourcmsContributorWrite(int $id, bool $isComment, bool $delete, array $post, array $extra): array
{
    global $user_table_fields;
    if (($lock = fourcmsCategoryWriteLock()) === null) {
        return ['busy'];
    }
    $dbLocked = false;
    try {
        $before = fourcmsContributorTarget($id, $isComment);
        if ($before === null || !fourcmsContributorAllowed($before, $isComment, $delete)) {
            return ['missing'];
        }
        $tables = $isComment ? [IMAGES_TABLE, COMMENTS_TABLE] : [IMAGES_TABLE, WORDMATCH_TABLE, WORDLIST_TABLE];
        if ($delete) {
            $tables = array_unique([...$tables, USERS_TABLE, ...($isComment ? [] : [COMMENTS_TABLE, POSTCARDS_TABLE, IMAGES_TEMP_TABLE])]);
        }
        fourcmsContentQuery('LOCK TABLES ' . implode(' WRITE, ', $tables) . ' WRITE');
        $dbLocked = true;
        $item = fourcmsContributorTarget($id, $isComment);
        if ($item === null || (int)$item['image']['cat_id'] !== (int)$before['image']['cat_id']
            || (int)$item['image']['image_id'] !== (int)$before['image']['image_id']
            || (int)$item['image']['user_id'] !== (int)$before['image']['user_id']) {
            return ['missing'];
        }
        $revision = $post['revision'] ?? null;
        if (!is_string($revision) || !hash_equals(fourcmsContributorRevision($item, $isComment, $delete, $extra), $revision)) {
            return ['stale'];
        }

        if ($delete) {
            $result = $isComment ? fourcmsCommentsDelete([$item['comment']], !empty($user_table_fields['user_comments'])) : fourcmsContributorDeleteImage($item['image']);
            return [$result === 'partial' ? 'attention' : $result, $item];
        }

        $row = $isComment ? $item['comment'] : $item['image'];
        [$values, $fields, $bad] = fourcmsContributorInput($post, $row, $isComment, $extra);
        if ($bad) {
            return ['invalid', $item, $values];
        }
        if (!$isComment) {
            return [fourcmsContributorUpdateImage($id, $row, $fields), $item, $values];
        }
        $status = fourcmsCommentsSave($row, array_replace($row, $fields));
        return [match ($status) { 'updated' => 'saved', 'edit_restored' => 'restored', default => 'attention' },
            $item, $values];
    } catch (RuntimeException) {
        return ['attention'];
    } finally {
        if ($dbLocked) {
            try {
                fourcmsContentQuery('UNLOCK TABLES');
            } catch (RuntimeException) {
                error_log('4cms contributor table unlock could not be confirmed.');
            }
        }
        fourcmsUploadCategoryRelease($lock);
    }
}
