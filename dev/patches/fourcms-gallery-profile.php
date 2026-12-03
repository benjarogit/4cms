<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsProfileEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fourcmsProfileWebsite(string $stored): string
{
    $url = html_entity_decode($stored, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($url === '' || str_contains($url, '\\') || preg_match('/[\x00-\x20\x7f]/', $url)) {
        return '';
    }
    if (!preg_match('~\Ahttps?://~i', $url)
        && preg_match('~\A(?:[\p{L}\d][\p{L}\d.-]*|\[[\da-f:]+\])(?::\d+)?(?:[/#?]|\z)~iu', $url)) {
        $url = 'http://' . $url;
    }

    $parts = parse_url($url);
    if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
        || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        return '';
    }
    return fourcmsProfileEscape($url);
}

function fourcmsProfilePublishedEmail(array $profile): string
{
    return (int)($profile['user_level'] ?? GUEST) > USER_AWAITING
        && (int)($profile['user_showemail'] ?? 1) === 1
        && filter_var($profile['user_email'] ?? '', FILTER_VALIDATE_EMAIL)
        ? (string)$profile['user_email'] : '';
}

function fourcmsProfileMessageRecipient(array $profile, array $viewer): string
{
    return (int)($viewer['user_level'] ?? GUEST) > USER_AWAITING
        ? fourcmsProfilePublishedEmail($profile) : '';
}

function fourcmsProfileContactUrl(int $userId): string
{
    global $site_sess, $url_mailform;
    if (!empty($url_mailform)) {
        $url = html_entity_decode(str_replace('{user_id}', (string)$userId, $url_mailform), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('~\Ahttps?://~i', $url)) {
            return fourcmsProfileWebsite($url);
        }
        $parts = parse_url($url);
        if (is_array($parts) && !isset($parts['scheme'])
            && !isset($parts['host']) && !str_starts_with($url, '//') && !str_contains($url, '\\')
            && !preg_match('/[\x00-\x20\x7f]/', $url)) {
            return fourcmsProfileEscape($site_sess->url($url, '&'));
        }
    }
    return $site_sess->url(ROOT_PATH . 'member.php?action=mailform&amp;' . URL_USER_ID . '=' . $userId);
}

function fourcmsSaveGalleryProfile(array $previous, array $fields, array $extra): bool
{
    global $site_db;
    $table = USERS_TABLE;
    $id = get_user_table_field('', 'user_id');
    $email = get_user_table_field('', 'user_email');
    $level = get_user_table_field('', 'user_level');
    $key = get_user_table_field('', 'user_activationkey');
    $values = [];
    foreach ($fields as $name => $value) {
        $values[get_user_table_field('', $name)] = $value;
    }
    $values += $extra;
    $target = "WHERE $id = ? AND BINARY $email = ? AND $level = ? AND BINARY $key = ?";
    $identity = [(int)$previous['user_id'], $previous['user_email'], (int)$previous['user_level'], $previous['user_activationkey']];
    $assignments = implode(', ', array_map(static fn(string $column): string => "$column = ?", array_keys($values)));
    $connection = $site_db->connection;
    if (!$connection->execute_query("UPDATE $table SET $assignments $target", [...array_values($values), ...$identity])) {
        return false;
    }
    if ($connection->affected_rows === 1) {
        return true;
    }

    // MySQL reports no changed rows when the saved form already matches the database.
    $columns = implode(', ', array_keys($values));
    $result = $connection->execute_query("SELECT $columns FROM $table $target", $identity);
    $stored = $result instanceof mysqli_result ? $result->fetch_assoc() : null;
    return $stored !== null && array_map('strval', $stored) === array_map('strval', $values);
}

function fourcmsProfileMessageHeadersValid(string $address, string $sender, string $subject): bool
{
    return filter_var($address, FILTER_VALIDATE_EMAIL) !== false && !preg_match('/[\x00-\x1f\x7f]/', $sender . $subject);
}

function fourcmsProfileSendMail(Email $mail): bool
{
    $mail->no_error = 1;
    set_error_handler(static function (int $severity, string $message): bool {
        if (!str_starts_with($message, 'mail(): ')) {
            return false;
        }
        throw new RuntimeException('The local mail transport rejected the message.');
    }, E_WARNING);
    try {
        if ($mail->send_email()) {
            return true;
        }
    } catch (Throwable) {
        // Report transport errors without logging the message or address.
    } finally {
        restore_error_handler();
    }
    error_log('4cms profile mail delivery failed.');
    return false;
}
