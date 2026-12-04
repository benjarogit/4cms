<?php

if (!defined('FOURCMS_SIGNOUT_ROUTE')) {
    http_response_code(404);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? '';
$origin = $_GET['from'] ?? '';
$back = $origin === 'acp' ? 'admin/index.php' : 'index.php';
$language = empty($l) ? '' : '?l=' . rawurlencode($l);
$destination = ROOT_PATH . $back . $language;
$signedIn = (int) $user_info['user_level'] >= USER;
header('Cache-Control: private, no-store');

if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD, POST');
    exit;
}

if ($method === 'POST' && $signedIn) {
    if (($_POST['logout'] ?? null) !== '1' || !is_string($_POST[$csrf_protection_name] ?? null)) {
        http_response_code(403);
        exit;
    }
    csrf_check();
    $site_sess->logout($user_info['user_id']);
    setcookie('adminon', '0', 0, '/');
}
if ($method === 'POST' || !$signedIn) {
    header('Location: ' . $destination, true, $method === 'POST' ? 303 : 302);
    exit;
}
if ($method === 'HEAD') {
    exit;
}

$action = '';
$user_access = get_permission();
require ROOT_PATH . 'includes/page_header.php';
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$modern = $config['template_dir'] === 'default_960px';
$title = $escape($lang['logout']);
[$explanation, $cancel] = match ($config['language_dir']) {
    'deutsch' => ['Du meldest dich in diesem Browser von der Galerie und vom ACP ab.', 'Angemeldet bleiben'],
    'spanish' => ['Cerrarás la sesión de la galería y de la administración en este navegador.', 'Mantener la sesión'],
    default => ['This signs you out of the gallery and the administration panel in this browser.', 'Stay signed in'],
};
$route = ROOT_PATH . 'logout.php' . ($origin === 'acp' ? '?from=acp' : '');
$content = '<p>' . $escape($explanation) . '</p>'
    . '<form method="post" action="' . $escape($site_sess->url($route, '&')) . '">'
    . ((!$csrf_protection_enable || !$csrf_protection_frontend) ? csrf_form_input() : '')
    . '<div class="fourcms-account-actions">'
    . '<button class="fourcms-account-button fourcms-account-primary" name="logout" value="1" type="submit">' . $title . '</button>'
    . ' <a class="fourcms-account-button" href="' . $escape($site_sess->url(ROOT_PATH . $back, '&')) . '">'
    . $escape($cancel) . '</a></div></form>';

if ($modern) {
    $site_template->register_vars([
        'fourcms_gallery_account_title' => $title,
        'prepend_head_title' => $title . ' · ',
        'msg' => '',
        'content' => $content,
    ]);
    $site_template->print_template($site_template->parse_template('fourcms_account'));
} else {
    $site_template->register_vars(['error_msg' => '<h1>' . $title . '</h1>' . $content, 'lang_error' => $title]);
    $site_template->print_template($site_template->parse_template('error'));
}
require ROOT_PATH . 'includes/page_footer.php';
