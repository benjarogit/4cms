<?php

declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsLanguageCode(mixed $value): ?string
{
    $language = match ($value) {
        'english' => 'english',
        'deutsch' => 'deutsch',
        default => null,
    };
    if ($language === null) {
        return null;
    }
    return is_file(ROOT_PATH . 'lang/' . $language . '/main.php')
        && is_file(ROOT_PATH . 'lang/' . $language . '/admin.php') ? $language : null;
}

function fourcmsLanguageFromHeader(string $header): string
{
    $preferred = [];
    foreach (explode(',', $header) as $entry) {
        [$tag, $quality] = array_pad(explode(';', trim($entry), 2), 2, '');
        $tag = strtolower(trim($tag));
        $q = 1.0;
        if ($quality !== '' && preg_match('/\bq=([01](?:\.\d{0,3})?)/i', $quality, $match)) {
            $q = (float) $match[1];
        }
        if ($q > 0) {
            $preferred[] = [$tag, $q];
        }
    }
    usort($preferred, static fn(array $left, array $right): int => $right[1] <=> $left[1]);
    foreach ($preferred as [$tag]) {
        if (preg_match('/\Ade(?:-|$)/', $tag)) {
            return 'deutsch';
        }
        if (preg_match('/\Aen(?:-|$)/', $tag)) {
            return 'english';
        }
    }

    return 'english';
}

function fourcmsLanguageCookiePath(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
    $directory = dirname($script);
    return $directory === '.' || $directory === '/' ? '/' : rtrim($directory, '/') . '/';
}

function fourcmsLanguageSetCookie(string $language): void
{
    $secure = in_array(strtolower((string) ($_SERVER['HTTPS'] ?? '')), ['on', '1'], true)
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    setcookie('fourcms_language', $language, [
        'expires' => time() + 31536000,
        'path' => fourcmsLanguageCookiePath(),
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE['fourcms_language'] = $language;
}

function fourcmsLanguageApply(string $language): void
{
    global $config, $lang;

    $language = fourcmsLanguageCode($language) ?? 'english';
    $config['language_dir'] = $language;
    include ROOT_PATH . 'lang/' . $language . '/main.php';
}

function fourcmsLanguageBootstrap(): void
{
    global $config, $HTTP_GET_VARS, $HTTP_POST_VARS, $l;

    $default = fourcmsLanguageCode($config['language_dir'] ?? null) ?? 'english';
    $config['language_dir_default'] = $default;

    $requested = $HTTP_GET_VARS['l'] ?? $HTTP_POST_VARS['l'] ?? null;
    $explicit = fourcmsLanguageCode(is_string($requested) ? trim($requested) : null);
    $l = $explicit;
    $GLOBALS['fourcms_language_explicit'] = $explicit !== null;

    if ($explicit !== null) {
        fourcmsLanguageApply($explicit);
        return;
    }

    $cookie = fourcmsLanguageCode($_COOKIE['fourcms_language'] ?? null);
    if ($cookie !== null) {
        fourcmsLanguageApply($cookie);
        return;
    }

    $detected = fourcmsLanguageFromHeader((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
    fourcmsLanguageSetCookie($detected);
    fourcmsLanguageApply($detected);
}

function fourcmsLanguageApplyMemberPreference(array $identity): void
{
    if (!empty($GLOBALS['fourcms_language_explicit'])
        || (int) ($identity['user_level'] ?? GUEST) <= USER_AWAITING) {
        return;
    }
    $language = fourcmsLanguageCode($identity['user_language'] ?? null);
    if ($language !== null) {
        fourcmsLanguageApply($language);
    }
}

function fourcmsLanguageSafeReturn(mixed $input): string
{
    if (!is_string($input) || strlen($input) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $input)) {
        return 'index.php';
    }
    $parts = parse_url($input);
    if (!is_array($parts) || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])
        || str_starts_with($input, '//')) {
        return 'index.php';
    }
    $path = (string) ($parts['path'] ?? '');
    foreach (explode('/', $path) as $segment) {
        if ($segment === '.' || $segment === '..') {
            return 'index.php';
        }
    }
    return $input === '' ? 'index.php' : $input;
}

function fourcmsLanguageReturnWithoutOverride(string $input): string
{
    $safe = fourcmsLanguageSafeReturn($input);
    $parts = parse_url($safe);
    if (!is_array($parts)) {
        return 'index.php';
    }
    $query = [];
    parse_str((string) ($parts['query'] ?? ''), $query);
    unset($query['l']);
    $path = (string) ($parts['path'] ?? 'index.php');
    $result = $path . ($query === [] ? '' : '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    if (isset($parts['fragment'])) {
        $result .= '#' . $parts['fragment'];
    }
    return $result;
}

function fourcmsLanguageSelector(string $scope = 'footer'): string
{
    global $config, $site_sess;

    $language = fourcmsLanguageCode($config['language_dir'] ?? null) ?? 'english';
    $labels = $language === 'deutsch'
        ? ['Sprache', 'Englisch', 'Deutsch', 'Sprache auswählen']
        : ['Language', 'English', 'German', 'Choose language'];
    $current = $language === 'deutsch' ? $labels[2] : $labels[1];
    $return = fourcmsLanguageReturnWithoutOverride((string) ($_SERVER['REQUEST_URI'] ?? 'index.php'));
    $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $output = '<details class="fourcms-language-selector fourcms-language-selector-' . $escape($scope) . '">'
        . '<summary aria-label="' . $escape($labels[3]) . '">' . $escape($labels[0]) . ': ' . $escape($current) . '</summary>'
        . '<div class="fourcms-language-options">';
    foreach (['english' => $labels[1], 'deutsch' => $labels[2]] as $code => $name) {
        if ($code === $language) {
            $output .= '<span lang="' . ($code === 'deutsch' ? 'de' : 'en') . '" aria-current="true">' . $escape($name) . '</span>';
            continue;
        }
        $output .= '<form method="post" action="' . $escape($site_sess->url(ROOT_PATH . 'language.php', '&')) . '">'
            . '<input type="hidden" name="language" value="' . $code . '">'
            . '<input type="hidden" name="return" value="' . $escape($return) . '">'
            . '<button type="submit" lang="' . ($code === 'deutsch' ? 'de' : 'en') . '">' . $escape($name) . '</button>'
            . '</form>';
    }

    return $output . '</div></details>';
}

function fourcmsLanguageHandleRequest(): never
{
    global $site_db, $site_sess, $user_info, $user_table_fields, $csrf_protection_enable, $csrf_protection_frontend;

    header('Cache-Control: no-store');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit;
    }
    if ($csrf_protection_enable && $csrf_protection_frontend) {
        csrf_check();
    }
    $language = fourcmsLanguageCode($_POST['language'] ?? null);
    if ($language === null) {
        http_response_code(422);
        exit;
    }

    if ((int) ($user_info['user_level'] ?? GUEST) > USER_AWAITING) {
        $userId = (int) ($user_info[$user_table_fields['user_id']] ?? 0);
        if ($userId < 1) {
            http_response_code(403);
            exit;
        }
        $column = '`' . str_replace('`', '``', USERS_TABLE) . '`';
        $site_db->connection->execute_query("UPDATE $column SET user_language = ? WHERE user_id = ?", [$language, $userId]);
    } else {
        fourcmsLanguageSetCookie($language);
    }

    redirect(fourcmsLanguageReturnWithoutOverride(is_string($_POST['return'] ?? null) ? $_POST['return'] : 'index.php'));
}
