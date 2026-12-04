<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsPostcardEscape(string $text): string
{
    // The legacy printer resolves template placeholders again after rendering.
    return strtr(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), ['{' => '&#123;', '}' => '&#125;']);
}

function fourcmsPostcardLabels(): array
{
    global $config;
    $keys = ['received', 'unavailable', 'draft_expired', 'invalid_color', 'invalid_font', 'low_contrast',
        'mail_failed', 'sender_notice', 'back', 'review', 'save_failed', 'verification', 'edit'];
    $labels = match ($config['language_dir']) {
        'deutsch' => ['E-Card lesen', 'Diese E-Card oder das zugehörige Bild ist nicht verfügbar.',
            'Die Vorschau ist abgelaufen. Öffne eine neue Vorschau.', 'Wähle eine gültige Farbe.', 'Wähle eine der angebotenen Schriften.',
            'Text und Hintergrund sind zu ähnlich. Wähle einen stärkeren Kontrast.',
            'Der Mailversand konnte nicht bestätigt werden. Frage beim Empfänger nach, bevor du dieselbe Karte erneut sendest.',
            'Der Empfänger sieht deine E-Mail-Adresse in der Nachricht und kann dir antworten.', 'Zurück zum Bild',
            'Prüfe die markierten Felder.', 'Die E-Card konnte nicht für den Versand bestätigt werden. Versuche es in dieser Vorschau erneut.',
            'Prüfe den Bestätigungscode und gib ihn erneut ein.', 'E-Card bearbeiten'],
        'spanish' => ['Leer la postal', 'La postal o la imagen asociada no está disponible.',
            'La vista previa ha caducado. Abre otra vista previa.', 'Elige un color válido.', 'Elige una de las fuentes disponibles.',
            'El texto y el fondo son demasiado parecidos. Elige un contraste mayor.',
            'No se pudo confirmar el envío. Consulta con el destinatario antes de volver a enviar la misma postal.',
            'El destinatario verá tu dirección de correo en el mensaje y podrá responderte.', 'Volver a la imagen',
            'Revisa los campos marcados.', 'No se pudo confirmar que la postal estuviera lista para enviarse. Vuelve a intentarlo en esta vista previa.',
            'Revisa el código de verificación y vuelve a introducirlo.', 'Modificar postal'],
        default => ['Read eCard', 'This eCard or its image is unavailable.',
            'The preview has expired. Open a new preview.', 'Choose a valid colour.', 'Choose one of the available fonts.',
            'Text and background are too similar. Choose a stronger contrast.',
            'Mail delivery could not be confirmed. Check with the recipient before sending the same card again.',
            'The recipient will see your email address in the message and can reply to you.', 'Back to image',
            'Check the marked fields.', 'The eCard could not be confirmed as ready to send. Try again from this preview.',
            'Check the verification code and enter it again.', 'Edit eCard'],
    };
    return array_combine($keys, $labels);
}

function fourcmsPostcardFonts(): array
{
    return [
        'arial' => ['Arial', 'Arial, sans-serif'],
        'verdana' => ['Verdana', 'Verdana, sans-serif'],
        'times new roman' => ['Times New Roman', 'Times New Roman, serif'],
        'helvetica' => ['Helvetica', 'Helvetica, sans-serif'],
        'sans-serif' => ['Sans-serif', 'sans-serif'],
    ];
}

function fourcmsPostcardColor(string $input): ?string
{
    $hex = strtolower(ltrim(trim($input), '#'));
    if (preg_match('/\A[0-9a-f]{3}\z/', $hex)) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    return preg_match('/\A[0-9a-f]{6}\z/', $hex) ? '#' . $hex : null;
}

function fourcmsPostcardContrast(string $left, string $right): float
{
    $luminance = static function (string $color): float {
        $channels = array_map(static function (string $hex): float {
            $channel = hexdec($hex) / 255;
            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($color, 1), 2));
        return $channels[0] * 0.2126 + $channels[1] * 0.7152 + $channels[2] * 0.0722;
    };

    $light = $luminance($left);
    $dark = $luminance($right);
    return (max($light, $dark) + 0.05) / (min($light, $dark) + 0.05);
}

function fourcmsPostcardDefaults(): array
{
    global $user_info;
    return [
        'sender_name' => (string)($user_info['user_name'] ?? ''),
        'sender_email' => (string)($user_info['user_email'] ?? ''),
        'recipient_name' => '', 'recipient_email' => '', 'headline' => '', 'message' => '',
        'bg_color' => '#fcfbf7', 'border_color' => '#24594e', 'font_color' => '#25302c', 'font_face' => 'arial',
    ];
}

function fourcmsPostcardValidate(array $input): array
{
    global $lang;
    $labels = fourcmsPostcardLabels();
    $values = fourcmsPostcardDefaults();
    $errors = [];
    foreach (['sender_name', 'sender_email', 'recipient_name', 'recipient_email', 'headline', 'message'] as $name) {
        $value = $input[$name] ?? '';
        if (!is_string($value) || !preg_match('//u', $value)) {
            $errors[$name] = $lang['lostfield_error'];
            continue;
        }
        $value = trim(str_replace(["\r\n", "\r"], "\n", $value));
        $values[$name] = $value;
        $controls = $name === 'message' ? '/[\x00-\x08\x0b-\x1f\x7f]/' : '/[\x00-\x1f\x7f]/';
        if ($value === '' || preg_match($controls, $value)
            || ($name === 'message' ? strlen($value) > 65535 : preg_match_all('/./us', $value) > 255)) {
            $errors[$name] = $lang['lostfield_error'];
        } elseif (str_ends_with($name, '_email') && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $errors[$name] = $lang['invalid_email_format'];
        }
    }
    foreach (['bg_color', 'border_color', 'font_color'] as $name) {
        $value = $input[$name] ?? $values[$name];
        $color = is_string($value) ? fourcmsPostcardColor($value) : null;
        if ($color === null) {
            $errors[$name] = $labels['invalid_color'];
        } else {
            $values[$name] = $color;
        }
    }
    $font = $input['font_face'] ?? $values['font_face'];
    if (!is_string($font) || !isset(fourcmsPostcardFonts()[strtolower(trim($font))])) {
        $errors['font_face'] = $labels['invalid_font'];
    } else {
        $values['font_face'] = strtolower(trim($font));
    }

    if (!isset($errors['bg_color']) && !isset($errors['font_color'])
        && fourcmsPostcardContrast($values['bg_color'], $values['font_color']) < 4.5) {
        $errors['bg_color'] = $errors['font_color'] = $labels['low_contrast'];
    }
    return [$values, $errors];
}

function fourcmsPostcardFeedback(array $errors, string $reviewLabel): string
{
    global $lang, $site_template;
    $fields = [
        'sender_name' => $lang['sender'] . ' · ' . $lang['name'],
        'sender_email' => $lang['sender'] . ' · ' . $lang['email'],
        'recipient_name' => $lang['recipient'] . ' · ' . $lang['name'],
        'recipient_email' => $lang['recipient'] . ' · ' . $lang['email'],
        'headline' => $lang['headline'], 'message' => $lang['message'],
        'bg_color' => $lang['bg_color'], 'border_color' => $lang['border_color'],
        'font_color' => $lang['font_color'], 'font_face' => $lang['font_face'], 'captcha' => $lang['captcha'],
    ];
    $links = '';
    foreach ($fields as $field => $label) {
        $id = $field === 'captcha' ? 'captcha_input' : 'fourcms-postcard-' . $field;
        $description = match ($field) {
            'sender_email' => ['fourcms-postcard-sender-notice'],
            'captcha' => ['fourcms-postcard-captcha-help'],
            default => [],
        };
        $error = $errors[$field] ?? null;
        $inline = '';
        if ($error !== null) {
            $description[] = $id . '-error';
            $inline = '<span class="fourcms-account-field-error" id="' . $id . '-error">'
                . fourcmsPostcardEscape($error) . '</span>';
            $links .= '<li><a href="#' . $id . '">' . fourcmsPostcardEscape(rtrim($label, ' :')) . '</a></li>';
        }
        $site_template->register_vars([
            'postcard_' . $field . '_attrs' => ($description ? ' aria-describedby="' . implode(' ', $description) . '"' : '')
                . ($error !== null ? ' aria-invalid="true"' : ''),
            'postcard_' . $field . '_error' => $inline,
        ]);
    }
    return $links === '' ? '' : '<div class="fourcms-gallery-message fourcms-postcard-feedback" role="alert" id="fourcms-postcard-step" tabindex="-1">'
        . '<p>' . fourcmsPostcardEscape($reviewLabel) . '</p><ul>' . $links . '</ul></div>';
}

function fourcmsPostcardCanView(array $image, bool $send): bool
{
    $category = (int)$image['cat_id'];
    return check_permission('auth_viewcat', $category) && check_permission('auth_viewimage', $category)
        && (!$send || check_permission('auth_sendpostcard', $category));
}

function fourcmsPostcardImage(mysqli $db, int $imageId): ?array
{
    $result = $db->execute_query('SELECT image_id,cat_id,image_name,image_media_file,image_thumb_file FROM '
        . IMAGES_TABLE . ' WHERE image_id=? AND image_active=1', [$imageId]);
    return $result instanceof mysqli_result ? $result->fetch_assoc() : null;
}

function fourcmsPostcardImageMarkup(array $image): string
{
    $category = (int)$image['cat_id'];
    $formats = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG,
        'gif' => IMAGETYPE_GIF, 'webp' => IMAGETYPE_WEBP];
    foreach ([[THUMB_PATH, $image['image_thumb_file']], [MEDIA_PATH, $image['image_media_file']]] as [$root, $name]) {
        if (!preg_match('~\A[^./\\\\\x00-\x1f\x7f][^/\\\\\x00-\x1f\x7f]*\z~u', $name)) {
            continue;
        }
        $type = $formats[strtolower(pathinfo($name, PATHINFO_EXTENSION))] ?? null;
        $directory = "$root/$category";
        $file = "$directory/$name";
        if ($type === null || is_link($root) || is_link($directory) || is_link($file) || !is_readable($file) || !is_file($file)) {
            continue;
        }
        $info = @getimagesize($file);
        if (($info[2] ?? null) === $type) {
            $url = fourcmsPostcardEscape("$directory/" . rawurlencode($name));
            return '<img src="' . $url . '" alt="" width="' . (int)$info[0] . '" height="' . (int)$info[1] . '">';
        }
    }
    return '';
}

function fourcmsPostcardCard(array $values): string
{
    global $site_template;
    $defaults = fourcmsPostcardDefaults();
    $bg = fourcmsPostcardColor($values['bg_color']) ?? $defaults['bg_color'];
    $border = fourcmsPostcardColor($values['border_color']) ?? $defaults['border_color'];
    $ink = fourcmsPostcardColor($values['font_color']) ?? $defaults['font_color'];
    if (fourcmsPostcardContrast($bg, $ink) < 4.5) {
        $ink = fourcmsPostcardContrast($bg, '#000000') >= 4.5 ? '#000000' : '#ffffff';
    }
    $font = fourcmsPostcardFonts()[strtolower($values['font_face'])][1] ?? fourcmsPostcardFonts()['arial'][1];
    $site_template->register_vars([
        'postcard_style' => fourcmsPostcardEscape("--postcard-background:$bg;--postcard-border:$border;--postcard-ink:$ink;--postcard-font:$font"),
        'sender_name' => fourcmsPostcardEscape($values['sender_name']),
        'recipient_name' => fourcmsPostcardEscape($values['recipient_name']),
        'headline' => fourcmsPostcardEscape($values['headline']),
        'message' => nl2br(fourcmsPostcardEscape($values['message']), false),
    ]);
    return $site_template->parse_template('fourcms_postcard_card');
}

function fourcmsPostcardStore(array $draft, array $image): int|false|null
{
    global $site_db;
    require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';
    $lock = fourcmsCategoryWriteLock();
    if ($lock === null) {
        return null;
    }
    try {
        $category = (int)$image['cat_id'];
        $id = (int)$image['image_id'];
        $allowed = fourcmsCategoryCurrentPermissions($category, ['auth_viewimage', 'auth_sendpostcard']);
        if (!$allowed || !$allowed['auth_viewcat'] || !$allowed['auth_viewimage'] || !$allowed['auth_sendpostcard']) {
            return false;
        }

        $db = $site_db->connection;
        $table = POSTCARDS_TABLE;
        $images = IMAGES_TABLE;
        $cutoff = time() - POSTCARD_EXPIRY * 86400;
        $existing = $db->execute_query("SELECT p.postcard_date FROM $table p JOIN $images i ON i.image_id=p.image_id
            WHERE p.postcard_id=? AND p.image_id=? AND i.cat_id=? AND i.image_active=1 AND p.postcard_date>=?",
            [$draft['card'], $id, $category, $cutoff]);
        if ($existing === false) {
            return null;
        }
        if ($row = $existing->fetch_row()) {
            return (int)$row[0];
        }

        $data = $draft['values'];
        $date = time();
        $result = $db->execute_query("INSERT INTO $table (postcard_id,image_id,postcard_date,postcard_bg_color,postcard_border_color,
                postcard_font_color,postcard_font_face,postcard_sender_name,postcard_sender_email,postcard_recipient_name,
                postcard_recipient_email,postcard_headline,postcard_message)
            SELECT ?, image_id, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ? FROM $images
            WHERE image_id=? AND cat_id=? AND image_active=1",
            [$draft['card'], $date, $data['bg_color'], $data['border_color'], $data['font_color'], $data['font_face'],
                $data['sender_name'], $data['sender_email'], $data['recipient_name'], $data['recipient_email'],
                $data['headline'], $data['message'], $id, $category]);
        if (!$result) {
            return null;
        }
        if ($db->affected_rows !== 1) {
            return false;
        }
        fourcmsPostcardRemoveExpired();
        return $date;
    } catch (mysqli_sql_exception) {
        return null;
    } finally {
        fourcmsUploadCategoryRelease($lock);
    }
}

function fourcmsPostcardMail(array $draft, int $date): bool
{
    global $config, $lang, $script_url, $l;
    require_once ROOT_PATH . 'includes/email.php';
    require_once ROOT_PATH . 'includes/fourcms-gallery-mail.php';
    $sender = $config['site_email'];
    if (!filter_var($sender, FILTER_VALIDATE_EMAIL)) {
        error_log('4cms postcard mail needs a valid gallery sender address.');
        return false;
    }
    $data = $draft['values'];
    $url = $script_url . '/postcards.php?' . URL_POSTCARD_ID . '=' . $draft['card']
        . (!empty($l) ? '&l=' . rawurlencode($l) : '');
    $mail = new Email();
    $mail->set_from($sender);
    $mail->from .= 'Reply-To: ' . $data['sender_email'] . $mail->crlf;
    $mail->set_to($data['recipient_email']);
    $mail->set_subject('=?UTF-8?B?' . base64_encode($lang['send_postcard_emailsubject']) . '?=');
    $mail->no_error = 1;
    $body = @file_get_contents(ROOT_PATH . 'lang/' . $config['language_dir'] . '/email/postcard_message.html');
    if ($body === false || $body === '') {
        error_log('4cms postcard mail template is unavailable.');
        return false;
    }
    $mail->word_wrap = 0;
    $mail->set_simple_body(strtr($body, [
        '{sender_name}' => $data['sender_name'], '{sender_email}' => $data['sender_email'],
        '{recipient_name}' => $data['recipient_name'], '{postcard_url}' => $url,
        '{postcard_send_date}' => format_date($config['date_format'] . ' ' . $config['time_format'], $date),
        '{site_name}' => $config['site_name'],
    ]));
    return fourcmsGallerySendMail($mail, 'postcard');
}

function fourcmsPostcardRemoveExpired(): void
{
    global $site_db;
    try {
        if ($site_db->connection->execute_query('DELETE FROM ' . POSTCARDS_TABLE . ' WHERE postcard_date<?',
            [time() - POSTCARD_EXPIRY * 86400])) {
            return;
        }
    } catch (mysqli_sql_exception) {
        // A cleanup error does not invalidate the current card.
    }
    error_log('4cms postcard expiry cleanup failed.');
}
