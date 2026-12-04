<?php

if (!defined('IN_CP') || (int) ($user_info['user_level'] ?? GUEST) !== ADMIN) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'admin/fourcms-admin-users.php';

const FOURCMS_MAIL_LIMIT = 50;

function fourcmsMailAddress(string $address): bool
{
    return filter_var($address, FILTER_VALIDATE_EMAIL) !== false && !preg_match('/[<>,;:"()\s]/', $address);
}

function fourcmsMailRecipients(string $search, ?array $ids = null): array
{
    if ($ids === []) {
        return [];
    }
    $select = static fn (string $field): string => get_user_table_field('', $field);
    $id = $select('user_id');
    $name = $select('user_name');
    $email = $select('user_email');
    $level = $select('user_level');
    $optIn = $select('user_allowemails');
    $sql = "SELECT $id AS id, $name AS name, $email AS address FROM " . USERS_TABLE . " WHERE $optIn = 1 AND $level >= ?";
    $parameters = [USER];
    if ($ids !== null) {
        $sql .= " AND $id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')';
        array_push($parameters, ...$ids);
    } elseif ($search !== '') {
        $sql .= " AND (LOCATE(?, $name) > 0 OR LOCATE(?, $email) > 0)";
        array_push($parameters, $search, $search);
    }
    $result = fourcmsUsersQuery($sql . " ORDER BY $name, $id LIMIT " . FOURCMS_MAIL_LIMIT, $parameters);
    $recipients = [];
    foreach ($result as $recipient) {
        if (fourcmsMailAddress($recipient['address'])) {
            $recipients[(int) $recipient['id']] = ['name' => $recipient['name'], 'address' => $recipient['address']];
        }
    }
    if ($ids !== null) {
        ksort($recipients);
    }
    return $recipients;
}

function fourcmsMailText(mixed $value, int $limit): string
{
    if (!is_string($value)) {
        throw new InvalidArgumentException('input');
    }
    // The shared bootstrap adds slashes to request values for legacy forms.
    $value = stripslashes($value);
    if (strlen($value) > $limit || !preg_match('//u', $value) || str_contains($value, "\0")) {
        throw new InvalidArgumentException('input');
    }
    return trim(str_replace(["\r\n", "\r"], "\n", $value));
}

function fourcmsMailIds(mixed $value): array
{
    if (!is_array($value) || count($value) > FOURCMS_MAIL_LIMIT) {
        throw new InvalidArgumentException('limit');
    }
    $ids = [];
    foreach ($value as $item) {
        if (!is_string($item) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $item) || (int) $item > 4294967295) {
            throw new InvalidArgumentException('recipients');
        }
        $ids[] = (int) $item;
    }
    return array_values(array_unique($ids));
}

function fourcmsMailConfig(array $config): string
{
    return hash('sha256', serialize(array_intersect_key($config, array_flip([
        'site_name', 'site_email', 'language_dir', 'use_smtp', 'smtp_host', 'smtp_username', 'smtp_password',
    ]))));
}

function fourcmsMailBody(array $config, string $message): string
{
    $template = ROOT_PATH . 'lang/' . $config['language_dir'] . '/email/admin_email.html';
    if (!is_readable($template)) {
        $template = ROOT_PATH . 'lang/english/email/admin_email.html';
    }
    $body = @file_get_contents($template);
    if ($body === false) {
        throw new RuntimeException('Email template is unavailable.');
    }
    $body = strtr($body, [
        '{site_name}' => $config['site_name'], '{site_email}' => $config['site_email'], '{message}' => $message,
    ]);
    return str_replace(["\r\n", "\r"], "\n", $body);
}

function fourcmsMailClaim(string $id, int $owner): array
{
    global $site_sess;
    $key = 'fourcms_admin_mail_receipts';
    $receipts = $site_sess->get_session_var($key);
    $receipts = is_array($receipts) ? $receipts : [];
    $intent = ['owner' => $owner, 'result' => 'unknown', 'expires' => time() + 1800];
    $receipts[$id] = $intent;
    $site_sess->drop_session_var('fourcms_admin_mail_draft');
    $site_sess->set_session_var($key, array_slice($receipts, -6, null, true));

    // Verify the stored claim before any transport can accept the message.
    set_error_handler(static function (int $severity, string $message): bool {
        if (str_starts_with($message, 'session_write_close():') || str_starts_with($message, 'session_start():')) {
            throw new RuntimeException('Could not write or reopen the email confirmation.');
        }
        return false;
    }, E_WARNING);
    try {
        if (!session_write_close() || !session_start() || $site_sess->load_session_info() === false) {
            throw new RuntimeException('Could not confirm the stored email claim.');
        }
    } finally {
        restore_error_handler();
    }
    $receipts = $site_sess->get_session_var($key);
    if (($receipts[$id] ?? null) !== $intent) {
        throw new RuntimeException('The stored email claim changed.');
    }
    return $receipts;
}

function fourcmsMailDeliver(array $draft): bool
{
    require_once ROOT_PATH . 'includes/email.php';
    require_once ROOT_PATH . 'includes/fourcms-gallery-mail.php';
    $mail = new Email();
    $mail->word_wrap = 0;
    $mail->set_to($draft['from']);
    $subject = $draft['subject'];
    if (function_exists('mb_encode_mimeheader') && preg_match('/[^\x20-\x7e]/', $subject)) {
        $subject = mb_encode_mimeheader($subject, 'UTF-8', 'B', $mail->crlf, 9);
    }
    $mail->set_subject($subject);
    $mail->set_simple_body($draft['body']);
    $addresses = array_unique(array_column($draft['recipients'], 'address'));
    $mail->bcc = array_values(array_diff($addresses, [$draft['from']]));
    return fourcmsGallerySendMail($mail, 'ACP bulk');
}

header('Cache-Control: private, no-store');
$url = $site_sess->url(ROOT_PATH . 'admin/email.php', '&');
$owner = (int) $user_info['user_id'];
$method = $_SERVER['REQUEST_METHOD'] ?? '';
$action = $method === 'POST' ? ($_POST['action'] ?? '') : ($_GET['action'] ?? 'emailusers');
$empty = ['subject' => '', 'message' => '', 'search' => '', 'ids' => []];
$values = $empty;
$saved = $site_sess->get_session_var('fourcms_admin_mail_draft');
$review = null;
$receipt = null;
$error = null;
$matches = $selected = [];

try {
    if (!in_array($method, ['GET', 'HEAD', 'POST'], true) || ($method !== 'POST' && in_array($action, ['previewemail', 'sendemails', 'editdraft'], true))) {
        http_response_code(405);
        header('Allow: ' . ($method === 'GET' || $method === 'HEAD' ? 'POST' : 'GET, HEAD, POST'));
        $error = 'request';
    } elseif ($method === 'POST') {
        if (!is_string($_POST[$csrf_protection_name] ?? null)) {
            http_response_code(403);
            exit;
        }
        if (!$csrf_protection_enable || !$csrf_protection_backend) {
            csrf_check();
        }
        if (in_array($action, ['sendemails', 'editdraft'], true)) {
            if (($saved['owner'] ?? null) !== $owner || ($saved['ticket'] ?? null) !== ($_POST['ticket'] ?? null) || $saved['expires'] < time()) {
                http_response_code(409);
                $error = 'expired';
            } else {
                $values = array_intersect_key($saved, $empty);
                if ($action === 'sendemails') {
                    if ($saved['recipients'] !== fourcmsMailRecipients('', $values['ids'])
                        || $saved['configuration'] !== fourcmsMailConfig($config)
                        || $saved['body'] !== fourcmsMailBody($config, $saved['message'])) {
                        http_response_code(409);
                        $error = 'changed';
                    } else {
                        $id = bin2hex(random_bytes(16));
                        $receipts = fourcmsMailClaim($id, $owner);
                        $receipts[$id]['result'] = fourcmsMailDeliver($saved) ? 'sent' : 'unknown';
                        $site_sess->set_session_var('fourcms_admin_mail_receipts', $receipts);
                        header('Location: ' . $site_sess->url(ROOT_PATH . 'admin/email.php?receipt=' . $id, '&'), true, 303);
                        exit;
                    }
                }
                $site_sess->drop_session_var('fourcms_admin_mail_draft');
            }
        } elseif (in_array($action, ['emailusers', 'previewemail'], true)) {
            $values['subject'] = fourcmsMailText($_POST['subject'] ?? '', 240);
            $values['message'] = fourcmsMailText($_POST['message'] ?? '', 16000);
            $values['search'] = fourcmsMailText($_POST['query'] ?? '', 240);
            $values['ids'] = fourcmsMailIds($_POST['recipients'] ?? []);
            if ($action === 'previewemail') {
                if ($values['subject'] === '' || $values['message'] === '' || preg_match('/[\x00-\x1f\x7f]/', $values['subject'])) {
                    throw new InvalidArgumentException('input');
                }
                $recipients = fourcmsMailRecipients('', $values['ids']);
                if ($recipients === [] || count($recipients) !== count($values['ids'])) {
                    throw new InvalidArgumentException('recipients');
                }
                if (!fourcmsMailAddress($config['site_email'])) {
                    throw new InvalidArgumentException('sender');
                }
                $body = fourcmsMailBody($config, $values['message']);
                if (preg_match('/[^\n]{901}/', $body)) {
                    throw new InvalidArgumentException('line');
                }
                $review = $values + ['owner' => $owner, 'ticket' => bin2hex(random_bytes(16)), 'expires' => time() + 900,
                    'recipients' => $recipients, 'from' => $config['site_email'], 'configuration' => fourcmsMailConfig($config),
                    'body' => $body];
                $site_sess->set_session_var('fourcms_admin_mail_draft', $review);
            }
        } else {
            http_response_code(400);
            $error = 'request';
        }
    } else {
        $receipts = $site_sess->get_session_var('fourcms_admin_mail_receipts');
        $id = $_GET['receipt'] ?? '';
        $savedReceipt = is_string($id) ? ($receipts[$id] ?? []) : [];
        if (($savedReceipt['owner'] ?? null) === $owner && $savedReceipt['expires'] >= time()) {
            $receipt = $savedReceipt['result'];
        }
    }
} catch (InvalidArgumentException $exception) {
    http_response_code(422);
    $error = $exception->getMessage();
} catch (RuntimeException) {
    http_response_code(503);
    $error = 'unavailable';
}

if ($review === null && $receipt === null) {
    try {
        $matches = fourcmsMailRecipients($values['search']);
        $selected = fourcmsMailRecipients('', $values['ids']);
    } catch (RuntimeException) {
        http_response_code(503);
        $error = 'unavailable';
    }
}

require ROOT_PATH . 'admin/fourcms-admin-mail-view.php';
