<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';
require_once ROOT_PATH . 'includes/fourcms-comment-storage.php';
require_once ROOT_PATH . 'includes/fourcms-image-deletion.php';
require_once ROOT_PATH . 'includes/fourcms-gallery-upload.php';

function fourcmsContributorCopy(): array
{
    global $config;
    $keys = ['stale', 'invalid', 'busy', 'restored', 'attention', 'index', 'media', 'image_consequence', 'comment_consequence'];
    $labels = match ($config['language_dir']) {
        'deutsch' => ['Der Beitrag wurde seit dem Öffnen geändert. Prüfe den aktuellen Stand.',
            'Prüfe die markierten Felder.', 'Die Galerie wird gerade aktualisiert. Versuche es erneut.',
            'Die Änderung konnte nicht gespeichert werden. Der vorherige Stand ist erhalten.',
            'Die Änderung konnte nicht vollständig geprüft werden. Prüfe den Beitrag vor einem erneuten Versuch.',
            'Die Bilddaten wurden gespeichert. Der Suchindex konnte nicht vollständig aktualisiert werden.',
            'Das Bild wurde entfernt. Die zugehörigen Dateien konnten nicht vollständig bereinigt werden.',
            'Das Bild, seine Kommentare, E-Cards und Suchtreffer werden entfernt. Von anderen Bildern verwendete Dateien bleiben erhalten.',
            'Der Kommentar wird dauerhaft entfernt. Die Kommentarzähler werden neu berechnet.'],
        'spanish' => ['El contenido cambió desde que abriste la página. Revisa la versión actual.',
            'Revisa los campos marcados.', 'La galería se está actualizando. Inténtalo de nuevo.',
            'No se pudo guardar el cambio. Se conserva la versión anterior.',
            'No se pudo verificar todo el cambio. Revisa el contenido antes de volver a intentarlo.',
            'Se guardaron los datos de la imagen. No se pudo actualizar todo el índice de búsqueda.',
            'Se eliminó la imagen. No se pudieron limpiar todos sus archivos.',
            'Se eliminarán la imagen, sus comentarios, postales y resultados de búsqueda. Los archivos compartidos se conservarán.',
            'El comentario se eliminará permanentemente. Se volverán a calcular los contadores.'],
        default => ['The item changed after you opened the page. Review the current version.',
            'Review the marked fields.', 'The gallery is being updated. Try again.',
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

function fourcmsContributorErrorMessages(array $errors): array
{
    global $config;
    $keys = ['unsupported', 'required', 'short', 'choice', 'size'];
    $labels = match ($config['language_dir']) {
        'deutsch' => ['Gib einen gültigen Wert ohne Steuerzeichen ein.', 'Fülle dieses Feld aus.',
            'Gib höchstens 255 Zeichen in einer Zeile ein.', 'Wähle eine der verfügbaren Optionen.',
            'Kürze die Eingabe, damit sie gespeichert werden kann.'],
        'spanish' => ['Introduce un valor válido sin caracteres de control.', 'Completa este campo.',
            'Introduce hasta 255 caracteres en una sola línea.', 'Elige una de las opciones disponibles.',
            'Acorta el contenido para poder guardarlo.'],
        default => ['Enter a valid value without control characters.', 'Fill in this field.',
            'Enter up to 255 characters on one line.', 'Choose one of the available options.',
            'Shorten this entry so it can be saved.'],
    };
    $messages = array_combine($keys, $labels);
    return array_map(static fn(string $error): string => $messages[$error], $errors);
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

function fourcmsContributorImageReturn(array $image, array $input): string
{
    $category = (int)$image['cat_id'];
    $albumVisible = fourcmsGalleryTrailAlbums($category) !== [];
    $origin = fourcmsGalleryReturnOrigin($input);
    $mediaVisible = $origin['albumOrigin'] !== null ? fourcmsGalleryCanBrowseAlbum($category)
        : ($albumVisible && check_permission('auth_viewimage', $category));
    if ((int)$image['image_active'] === 1 && $mediaVisible) {
        return 'details.php?' . URL_IMAGE_ID . '=' . (int)$image['image_id'] . $origin['query'];
    }

    if ($origin['homeShelf'] !== null) {
        return fourcmsGalleryHomeShelfPath($origin['homeShelf']);
    }
    if ($origin['spotlightOrigin'] !== null) {
        return fourcmsGallerySpotlightPath($origin['spotlightOrigin']);
    }

    $ranking = $origin['ranking'];
    if ($ranking !== null) {
        return fourcmsGalleryRankingReturnPath($ranking, $origin['rankingOriginImage']);
    }
    if ($origin['lightboxPage'] > 0) {
        return 'lightbox.php?from_lightbox_size=' . $origin['lightboxOriginSize']
            . ($origin['lightboxPage'] > 1 ? '&' . URL_PAGE . '=' . $origin['lightboxPage'] : '');
    }
    if ($origin['searchPage'] > 0) {
        return 'search.php?show_result=1'
            . fourcmsPublicSearchListQuery($origin['searchOriginSize'], $input['from_search_ref'])
            . ($origin['searchPage'] > 1 ? '&' . URL_PAGE . '=' . $origin['searchPage'] : '')
            . fourcmsPublicSearchCardTarget($origin['searchOriginImage']);
    }
    if ($origin['albumOrigin'] !== null) {
        return fourcmsGalleryAlbumCardPath($origin['albumOrigin'], $origin['page'], $origin['albumOriginSize']);
    }
    if ($albumVisible) {
        return fourcmsGalleryAlbumPagePath($category, $origin['page']) . $origin['albumQuery'];
    }

    return 'index.php';
}

function fourcmsContributorDiscussionReturn(string $destination, array $image, ?int $commentId): string
{
    if ($commentId === null || !str_starts_with($destination, 'details.php?')
        || (int)($image['image_allow_comments'] ?? 0) !== 1 || !check_permission('auth_readcomment', (int)$image['cat_id'])) {
        return $destination;
    }

    return $destination . ($commentId > 0 ? '#comment' . $commentId : '#comments');
}

function fourcmsContributorReturnLabel(string $destination): string
{
    global $config, $lang, $site_sess;

    $fragment = explode('#', $destination, 2)[1] ?? '';
    if ($fragment === 'fourcms-spotlight-return') {
        return fourcmsGallerySpotlightReturnLabel($config['language_dir']);
    }
    foreach (['latest', 'popular'] as $shelf) {
        if ($destination === fourcmsGalleryHomeShelfPath($shelf)) {
            return fourcmsGalleryHomeShelfLabel($shelf, $config['language_dir']);
        }
    }
    if (str_starts_with($fragment, 'comment')) {
        return match ($config['language_dir']) {
            'deutsch' => $fragment === 'comments' ? 'Zurück zur Diskussion' : 'Zurück zum Kommentar',
            'spanish' => $fragment === 'comments' ? 'Volver a la conversación' : 'Volver al comentario',
            default => $fragment === 'comments' ? 'Back to discussion' : 'Back to comment',
        };
    }

    return match (explode('?', $destination, 2)[0]) {
        'details.php' => match ($config['language_dir']) {
            'deutsch' => 'Zurück zum Bild',
            'spanish' => 'Volver a la imagen',
            default => 'Back to image',
        },
        'categories.php' => fourcmsGalleryAlbumReturnLabel($config['language_dir']),
        'top.php' => match ($config['language_dir']) {
            'deutsch' => 'Zurück zu den Top-Bildern',
            'spanish' => 'Volver a la clasificación',
            default => 'Back to rankings',
        },
        'lightbox.php' => fourcmsLightboxReturnLabel($config['language_dir']),
        'search.php' => fourcmsPublicSearchReturnLabel($config['language_dir'], fourcmsPublicSearchIsNew(
            (array)json_decode((string)$site_sess->get_session_var('fourcms_search_form'), true),
        )),
        default => $lang['back_to_gallery'],
    };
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
        $state[] = fourcmsImageDeletionFiles($image);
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
    $errors = [];
    foreach ($values as $field => $default) {
        $input = $post[$field] ?? null;
        if (!is_string($input) || !preg_match('//u', $input) || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $input)) {
            $errors[$field] = 'unsupported';
            continue;
        }
        $value = trim(str_replace(["\r\n", "\r"], "\n", $input));
        $values[$field] = $value;
        $short = in_array($field, ['image_name', 'comment_headline'], true);
        $required = $short || $field === 'comment_text' || !empty($extra[$field][2]);
        $choice = $field === 'image_allow_comments' || ($extra[$field][1] ?? '') === 'radio';
        $error = match (true) {
            $required && $value === '' => 'required',
            $short && (preg_match('/\n|\t/', $value) || preg_match_all('/./us', $value) > 255) => 'short',
            $choice && !in_array($value, ['0', '1'], true) => 'choice',
            default => null,
        };
        if ($error !== null) {
            $errors[$field] = $error;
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
            $errors[$field] = 'size';
        }
    }
    return [$values, $fields, $errors];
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
            $result = $isComment ? fourcmsCommentsDelete([$item['comment']], !empty($user_table_fields['user_comments'])) : fourcmsImageDeletionApply(fourcmsImageDeletionPlan([$item['image']]), true);
            return [$result === 'partial' ? 'attention' : $result, $item];
        }

        $row = $isComment ? $item['comment'] : $item['image'];
        [$values, $fields, $errors] = fourcmsContributorInput($post, $row, $isComment, $extra);
        if ($errors !== []) {
            return ['invalid', $item, $values, $errors];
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
