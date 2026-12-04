<?php

if (!defined('ROOT_PATH') || !isset($fourcmsPostcardInput)) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-gallery-postcards.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

$cardId = $HTTP_GET_VARS[URL_POSTCARD_ID] ?? '';
$cardId = is_string($cardId) ? $cardId : '';
if ($action === '') {
    $action = $cardId !== '' ? 'showcard' : 'createcard';
}
if ($action === 'sendcard' && ($fourcmsPostcardInput['modifycard'] ?? '') === '1') {
    $action = 'modifycard';
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (in_array($action, ['previewcard', 'sendcard', 'modifycard'], true) && $method !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
if ($action === 'receipt' && !in_array($method, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

$labels = fourcmsPostcardLabels();
$main_template = 'fourcms_account';
include ROOT_PATH . 'includes/page_header.php';
$site_template->register_vars([
    'fourcms_gallery_account_title' => $action === 'showcard' ? $labels['received'] : $lang['send_postcard'],
    'clickstream' => '<a href="' . fourcmsPostcardEscape($site_sess->url(ROOT_PATH . 'index.php', '&')) . '">'
        . fourcmsPostcardEscape($lang['home']) . '</a>',
    'lang_back' => $labels['back'],
    'lang_edit_postcard' => $labels['edit'],
    'postcard_sender_notice' => $labels['sender_notice'],
]);
foreach (['sender', 'recipient', 'name', 'email', 'headline', 'message', 'bg_color', 'border_color', 'font_color',
    'font_face', 'preview_postcard', 'captcha', 'send_postcard'] as $label) {
    $site_template->register_vars('lang_' . $label, $lang[$label]);
}

$db = $site_db->connection;
$content = $msg = '';
$errors = [];
if ($action === 'showcard') {
    $row = null;
    if (preg_match('/\A[a-f0-9]{32}\z/i', $cardId)) {
        $table = POSTCARDS_TABLE;
        $images = IMAGES_TABLE;
        $result = $db->execute_query("SELECT i.image_id,i.cat_id,i.image_name,i.image_media_file,i.image_thumb_file,
                p.postcard_sender_name AS sender_name,p.postcard_recipient_name AS recipient_name,
                p.postcard_headline AS headline,p.postcard_message AS message,p.postcard_bg_color AS bg_color,
                p.postcard_border_color AS border_color,p.postcard_font_color AS font_color,p.postcard_font_face AS font_face
            FROM $table p JOIN $images i ON i.image_id=p.image_id
            WHERE p.postcard_id=? AND p.postcard_date>=? AND i.image_active=1",
            [$cardId, time() - POSTCARD_EXPIRY * 86400]);
        $row = $result instanceof mysqli_result ? $result->fetch_assoc() : null;
    }
    if ($row && fourcmsPostcardCanView($row, false)) {
        $back = fourcmsPostcardEscape($site_sess->url(ROOT_PATH . 'details.php?' . URL_IMAGE_ID . '=' . (int)$row['image_id'], '&'));
        $site_template->register_vars([
            'postcard_image' => fourcmsPostcardImageMarkup($row),
            'postcard_image_name' => '<a href="' . $back . '">' . fourcmsPostcardEscape($row['image_name']) . '</a>',
        ]);
        $content = fourcmsPostcardCard($row);
    } else {
        http_response_code(404);
        $msg = $labels['unavailable'];
    }
} elseif ($action === 'receipt') {
    $reference = $HTTP_GET_VARS['receipt'] ?? null;
    $imageId = null;
    $origin = [];
    if ($reference === null) {
        $imageId = $_SESSION['fourcms_postcard_receipt'] ?? null;
        if ($method === 'GET') {
            unset($_SESSION['fourcms_postcard_receipt']);
        }
    } elseif (is_string($reference) && preg_match('/\A[a-f0-9]{32}\z/', $reference)) {
        $receipt = $_SESSION['fourcms_postcard_receipts'][$reference] ?? null;
        if ($method === 'GET') {
            unset($_SESSION['fourcms_postcard_receipts'][$reference]);
        }
        $imageId = $receipt && $receipt['expires'] >= time() ? $receipt['image'] : null;
        $origin = $receipt['origin'] ?? [];
    }
    if (!is_int($imageId)) {
        redirect('index.php');
    }
    $msg = '<p>' . fourcmsPostcardEscape($lang['send_postcard_success']) . '</p>';
    $image = fourcmsPostcardImage($db, $imageId);
    if ($image && fourcmsPostcardCanView($image, false)) {
        $detailPath = ROOT_PATH . 'details.php?' . URL_IMAGE_ID . '=' . $imageId . fourcmsGalleryReturnOrigin($origin)['query'];
        $msg .= '<a href="'
            . fourcmsPostcardEscape($site_sess->url($detailPath, '&')) . '">'
            . fourcmsPostcardEscape($labels['back']) . '</a>';
    } else {
        $msg .= '<a href="' . fourcmsPostcardEscape($site_sess->url(ROOT_PATH . 'index.php', '&')) . '">'
            . fourcmsPostcardEscape($lang['back_to_gallery']) . '</a>';
    }
} elseif (in_array($action, ['createcard', 'previewcard', 'sendcard', 'modifycard'], true)) {
    $imageId = (int)$image_id;
    $image = fourcmsPostcardImage($db, $imageId);
    if (!$image || !fourcmsPostcardCanView($image, true)) {
        http_response_code(404);
        $msg = $labels['unavailable'];
    } else {
        $originQuery = fourcmsGalleryReturnOrigin($_GET)['query'];
        $values = fourcmsPostcardDefaults();
        $draftNonce = '';
        $offerForm = true;
        if ($action === 'previewcard') {
            [$values, $errors] = fourcmsPostcardValidate($fourcmsPostcardInput);
            if ($errors) {
                http_response_code(422);
            } else {
                $draftNonce = bin2hex(random_bytes(16));
                $drafts = array_slice($_SESSION['fourcms_postcard_drafts'] ?? [], -4, null, true);
                parse_str(ltrim($originQuery, '&'), $origin);
                $drafts[$draftNonce] = ['image' => $imageId, 'expires' => time() + 1800,
                    'values' => $values, 'card' => bin2hex(random_bytes(16)), 'origin' => $origin];
                $_SESSION['fourcms_postcard_drafts'] = $drafts;
            }
        } elseif ($action === 'sendcard' || $action === 'modifycard') {
            $nonce = $fourcmsPostcardInput['postcard_draft'] ?? '';
            $draft = is_string($nonce) && preg_match('/\A[a-f0-9]{32}\z/', $nonce)
                ? ($_SESSION['fourcms_postcard_drafts'][$nonce] ?? null) : null;
            if (!$draft || $draft['expires'] < time() || $draft['image'] !== $imageId) {
                http_response_code(409);
                $msg = $labels['draft_expired'];
            } else {
                $values = $draft['values'];
                $originQuery = fourcmsGalleryReturnOrigin($draft['origin'] ?? [])['query'];
                if ($action === 'modifycard') {
                    unset($_SESSION['fourcms_postcard_drafts'][$nonce]);
                } else {
                    $draftNonce = $nonce;
                    $captcha = $fourcmsPostcardInput['captcha'] ?? '';
                    if ($captcha_enable_postcards && (!is_string($captcha) || !captcha_validate(trim($captcha)))) {
                        http_response_code(422);
                        $errors['captcha'] = $labels['verification'];
                    } elseif (($date = fourcmsPostcardStore($draft, $image)) === null) {
                        http_response_code(409);
                        $msg = $labels['save_failed'];
                    } elseif ($date === false) {
                        http_response_code(404);
                        unset($_SESSION['fourcms_postcard_drafts'][$nonce]);
                        $draftNonce = '';
                        $offerForm = false;
                        $msg = $labels['unavailable'];
                    } elseif (!fourcmsPostcardMail($draft, $date)) {
                        http_response_code(502);
                        $msg = $labels['mail_failed'];
                    } else {
                        unset($_SESSION['fourcms_postcard_drafts'][$nonce]);
                        $receipts = array_slice($_SESSION['fourcms_postcard_receipts'] ?? [], -11, null, true);
                        $receipts[$nonce] = ['image' => $imageId, 'expires' => time() + 1800, 'origin' => $draft['origin'] ?? []];
                        $_SESSION['fourcms_postcard_receipts'] = $receipts;
                        http_response_code(303);
                        redirect('postcards.php?action=receipt&receipt=' . $nonce . '#fourcms-postcard-step');
                    }
                }
            }
        }

        $detailQuery = '?' . URL_IMAGE_ID . '=' . $imageId . $originQuery;
        $back = fourcmsPostcardEscape($site_sess->url(ROOT_PATH . 'details.php' . $detailQuery, '&'));
        $site_template->register_vars([
            'image_id' => $imageId,
            'postcard_image' => fourcmsPostcardImageMarkup($image),
            'postcard_image_name' => '<a href="' . $back . '">' . fourcmsPostcardEscape($image['image_name']) . '</a>',
            'postcard_action_url' => fourcmsPostcardEscape($site_sess->url(ROOT_PATH . 'postcards.php' . $detailQuery, '&')),
            'postcard_back_url' => $back,
            'postcard_compose_label' => fourcmsPostcardEscape($action === 'modifycard' ? $labels['edit'] : $lang['send_postcard']),
            'postcard_step_target' => $msg === '' && $errors === [],
        ]);
        $feedback = fourcmsPostcardFeedback($errors, $labels['review']);

        if ($draftNonce !== '') {
            $site_template->register_vars([
                'postcard_card' => fourcmsPostcardCard($values),
                'postcard_draft' => $draftNonce,
                'captcha_postcards' => (bool)$captcha_enable_postcards,
            ]);
            $content = $feedback . $site_template->parse_template('fourcms_postcard_preview');
        } elseif ($offerForm) {
            $site_template->register_vars(array_map('fourcmsPostcardEscape', $values));
            $options = '';
            foreach (fourcmsPostcardFonts() as $key => [$name]) {
                $options .= '<option value="' . fourcmsPostcardEscape($key) . '"'
                    . ($values['font_face'] === $key ? ' selected' : '') . '>' . fourcmsPostcardEscape($name) . '</option>';
            }
            $site_template->register_vars('postcard_font_options', $options);
            $content = $feedback . $site_template->parse_template('fourcms_postcard_compose');
        }
    }
} else {
    http_response_code(404);
    $msg = $labels['unavailable'];
}

if ($msg !== '') {
    $receipt = $action === 'receipt';
    $content = '<div class="fourcms-gallery-message fourcms-postcard-feedback" role="' . ($receipt ? 'status' : 'alert')
        . '" id="fourcms-postcard-step" tabindex="-1">' . ($receipt ? $msg : fourcmsPostcardEscape($msg)) . '</div>' . $content;
}
$site_template->register_vars(['msg' => '', 'content' => $content]);
$site_template->print_template($site_template->parse_template($main_template));
include ROOT_PATH . 'includes/page_footer.php';
