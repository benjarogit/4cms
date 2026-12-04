<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-gallery-contributor.php';
header('Cache-Control: no-store');

$copy = fourcmsContributorCopy();
$main_template = 'fourcms_account';
$receipt = $action === 'contributorreceipt';
$isComment = str_ends_with($action, 'comment');
$delete = str_starts_with($action, 'remove') || str_starts_with($action, 'delete');
$writing = str_starts_with($action, 'update') || str_starts_with($action, 'delete');
$resource = $isComment ? 'comment' : 'image';
$operation = $resource . ($delete ? '_delete' : '_edit');
$title = $lang[$operation];

if ($receipt) {
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        http_response_code(405);
        exit;
    }
    $key = $HTTP_GET_VARS['receipt'] ?? null;
    if (!is_string($key) || !preg_match('/\A[a-f0-9]{24}\z/', $key)
        || !isset($_SESSION['fourcms_contributor_receipts'][$key])) {
        redirect('index.php');
    }
    [$title, $msg, $back, $returnImage, $origin, $commentReturn] = array_pad(
        $_SESSION['fourcms_contributor_receipts'][$key], 6, null,
    );
    if ($method === 'GET') {
        unset($_SESSION['fourcms_contributor_receipts'][$key]);
    }
}

$site_template->register_vars([
    'fourcms_gallery_account_title' => fourcmsContributorEscape($title),
    'prepend_head_title' => format_text($title, 2) . ' - ',
]);
include ROOT_PATH . 'includes/page_header.php';

$site_template->register_vars('clickstream',
    '<a href="' . fourcmsContributorEscape($site_sess->url(ROOT_PATH . 'index.php', '&')) . '">'
    . fourcmsContributorEscape($lang['home']) . '</a>');

if ($receipt) {
    $backLabel = $lang['continue'] ?? $lang['back_to_gallery'];
    if ($returnImage !== null) {
        if (isset($returnImage['image_id'])) {
            $returnImage['image_active'] = 0;
            try {
                $returnImage = fourcmsContributorTarget((int)$returnImage['image_id'], false)['image'] ?? $returnImage;
            } catch (RuntimeException) {
                // The saved result remains available if the image cannot be loaded again.
            }
        }
        $back = fourcmsContributorImageReturn($returnImage, $origin ?? []);
        if ($commentReturn !== null && $commentReturn > 0) {
            try {
                $comment = fourcmsCommentsRows([$commentReturn])[0] ?? null;
                if ((int)($comment['image_id'] ?? 0) !== (int)$returnImage['image_id']) {
                    $commentReturn = 0;
                }
            } catch (RuntimeException) {
                $commentReturn = 0;
            }
        }
        $back = fourcmsContributorDiscussionReturn($back, $returnImage, $commentReturn);
        $backLabel = fourcmsContributorReturnLabel($back);
    }
    $content = '<div class="fourcms-account-actions"><a class="fourcms-account-button" href="'
        . fourcmsContributorEscape($site_sess->url(ROOT_PATH . $back, '&')) . '">'
        . fourcmsContributorEscape($backLabel) . '</a></div>';
} else {
    $idName = $isComment ? URL_COMMENT_ID : URL_IMAGE_ID;
    $id = fourcmsContributorId($writing ? ($fourcmsContributorPost[$idName] ?? null) : ($HTTP_GET_VARS[$idName] ?? null));
    $extra = $isComment ? [] : fourcmsGalleryUploadFields($additional_image_fields, false);
    if ($id === null) {
        http_response_code(404);
        show_error_page($lang['no_permission']);
    }

    $status = '';
    $values = null;
    $errors = [];
    $item = null;
    if ($writing) {
        [$status, $item, $values, $errors] = fourcmsContributorWrite($id, $isComment, $delete, $fourcmsContributorPost, $extra)
            + [1 => null, 2 => null, 3 => []];
        if ($status === 'missing') {
            http_response_code(404);
            show_error_page($lang['no_permission']);
        }
        if ($status === 'attention') {
            http_response_code(500);
            show_error_page($copy[$status]);
        }
    }

    try {
        $item ??= fourcmsContributorTarget($id, $isComment);
        if ($item === null || (!$writing || in_array($status, ['busy', 'stale'], true))
            && !fourcmsContributorAllowed($item, $isComment, $delete)) {
            http_response_code(404);
            show_error_page($lang['no_permission']);
        }
        $image = $item['image'];
        $imageRemoved = !$isComment && in_array($status, ['deleted', 'media'], true);
        $originQuery = fourcmsGalleryReturnOrigin($_GET)['query'];
        parse_str(ltrim($originQuery, '&'), $origin);
        $returnImage = array_intersect_key($image, array_flip(['image_id', 'cat_id', 'image_active', 'image_allow_comments']));
        if ($imageRemoved) {
            $returnImage['image_active'] = 0;
            unset($returnImage['image_id']);
        }
        $commentReturn = $isComment ? ($status === 'deleted' ? 0 : $id) : null;
        $back = fourcmsContributorDiscussionReturn(fourcmsContributorImageReturn($returnImage, $origin), $returnImage, $commentReturn);

        if (in_array($status, ['saved', 'deleted', 'index', 'media'], true)) {
            $key = bin2hex(random_bytes(12));
            $receipts = $_SESSION['fourcms_contributor_receipts'] ?? [];
            $receipts[$key] = [$title, $copy[$status] ?? $lang[$operation . '_success'], $back, $returnImage, $origin, $commentReturn];
            $_SESSION['fourcms_contributor_receipts'] = array_slice($receipts, -10, null, true);
            http_response_code(303);
            redirect('member.php?action=contributorreceipt&receipt=' . $key);
        }

        $revision = fourcmsContributorRevision($item, $isComment, $delete, $extra);
    } catch (RuntimeException) {
        http_response_code(500);
        show_error_page($copy['attention']);
    }

    $msg = $copy[$status] ?? '';
    if ($status !== '') {
        http_response_code(match ($status) {
            'invalid' => 422,
            'restored' => 500,
            default => 409,
        });
    }

    $target = html_entity_decode($image['image_name'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $excerpt = '';
    if ($delete && $isComment) {
        $target = html_entity_decode($item['comment']['comment_headline'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        preg_match('/\A.{0,240}/us', html_entity_decode($item['comment']['comment_text'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $preview);
        $excerpt = $preview[0] ?? '';
    }
    $category = $isComment ? '' : ($cat_cache[(int)$image['cat_id']]['cat_name'] ?? '');
    $previewUrl = !$isComment && (int)$image['image_active'] === 1 && function_exists('fourcmsGalleryLocalPreview')
        ? fourcmsGalleryLocalPreview($image) : '';
    $site_template->register_vars([
        'fourcms_gallery_contributor_action_url' => fourcmsContributorEscape($site_sess->url(
            ROOT_PATH . 'member.php' . ($originQuery === '' ? '' : '?' . substr($originQuery, 1)), '&',
        )),
        'fourcms_gallery_contributor_back_url' => fourcmsContributorEscape($site_sess->url(ROOT_PATH . $back, '&')),
        'fourcms_gallery_contributor_id_name' => $idName,
        'fourcms_gallery_contributor_id' => $id,
        'fourcms_gallery_contributor_action' => ($delete ? 'delete' : 'update') . $resource,
        'fourcms_gallery_contributor_title' => fourcmsContributorEscape($title),
        'fourcms_gallery_contributor_revision' => $revision,
        'fourcms_gallery_contributor_target' => fourcmsContributorEscape($target),
        'fourcms_gallery_contributor_excerpt' => fourcmsContributorEscape($excerpt),
        'fourcms_gallery_contributor_preview' => $previewUrl,
        'fourcms_gallery_contributor_album' => fourcmsContributorEscape($category),
        'fourcms_gallery_contributor_image_id' => $isComment ? '' : $id,
        'fourcms_gallery_contributor_cancel' => $copy['cancel'],
        'fourcms_gallery_contributor_consequence' => $copy[$resource . '_consequence'],
        'fourcms_gallery_contributor_confirm_label' => $title,
    ]);

    $template = 'fourcms_contributor_delete';
    if (!$delete) {
        $values ??= fourcmsContributorValues($isComment ? $item['comment'] : $image, $isComment, $extra);
        $site_template->register_vars(array_map('fourcmsContributorEscape', $values));
        $messages = fourcmsContributorErrorMessages($errors);
        $fieldHelp = [
            'image_keywords' => 'fourcms-contributor-keywords-help',
            'image_allow_comments' => 'fourcms-contributor-comments-help',
        ];
        foreach (array_keys(array_diff_key($values, $extra)) as $field) {
            [$attributes, $message] = fourcmsGalleryFieldFeedback(
                'fourcms-contributor-' . $field, $messages[$field] ?? '', $fieldHelp[$field] ?? '',
            );
            $site_template->register_vars([
                'fourcms_contributor_attributes_' . $field => $attributes,
                'fourcms_contributor_error_' . $field => $message,
            ]);
        }
        $site_template->register_vars('lang_submit', $lang['save']);
        foreach (['reset', 'headline', 'comment', 'image_name', 'description', 'keywords'] as $label) {
            $site_template->register_vars('lang_' . $label, $lang[$label]);
        }
        if ($isComment) {
            $bbcode = '';
            if ($config['bb_comments'] == 1) {
                foreach (['bbcode', 'tag_prompt', 'link_text_prompt', 'link_url_prompt', 'link_email_prompt', 'list_type_prompt', 'list_item_prompt'] as $label) {
                    $site_template->register_vars('lang_' . $label, $lang[$label]);
                }
                $bbcode = $site_template->parse_template('bbcode');
            }
            $site_template->register_vars('bbcode', $bbcode);
            $template = 'fourcms_contributor_editcomment';
        } else {
            $markup = fourcmsGalleryUploadExtraMarkup($extra, array_map('addslashes', array_intersect_key($values, $extra)), $messages);
            $site_template->register_vars([
                'image_allow_comments_checked' => $values['image_allow_comments'] === '1' ? 'checked' : '',
                'fourcms_gallery_contributor_comments' => rtrim($lang['comments'], ': '),
                'fourcms_gallery_contributor_allow_comments' => rtrim($lang['allow_comments'], ': '),
                'fourcms_gallery_contributor_comments_hint' => match ($config['language_dir']) {
                    'deutsch' => 'Ohne Häkchen blendet die Galerie die Diskussion nach dem Speichern aus.',
                    'spanish' => 'Al guardar con la casilla desmarcada, la galería oculta la conversación.',
                    default => 'Saving with this checkbox cleared hides the discussion in the gallery.',
                },
                'fourcms_gallery_contributor_keywords_hint' => fourcmsGalleryUploadLabels()['keywords_hint'],
                'fourcms_gallery_contributor_extra_fields' => strtr($markup, ['{' => '&#123;', '}' => '&#125;']),
            ]);
            $template = 'fourcms_contributor_editimage';
        }
    }
    $content = $site_template->parse_template($template);
}

$site_template->register_vars(['msg' => fourcmsContributorEscape($msg), 'content' => $content]);
$site_template->print_template($site_template->parse_template($main_template));
include ROOT_PATH . 'includes/page_footer.php';
exit;
