<?php

define('GET_CACHES', 1);
define('ROOT_PATH', './');
define('MAIN_SCRIPT', __FILE__);
include ROOT_PATH . 'global.php';
require ROOT_PATH . 'includes/sessions.php';
$user_access = get_permission();

require_once ROOT_PATH . 'includes/fourcms-pages.php';
$copy = fourcmsPageLanguageCopy($config['language_dir']);
$slug = $_GET['slug'] ?? null;
$domAvailable = extension_loaded('dom');
$page = $domAvailable && is_string($slug) ? fourcmsPageFetch($slug) : null;
$status = $domAvailable ? ($page === null ? 404 : 200) : 503;
http_response_code($status);

$title = $page !== null ? fourcmsPageTitle($page, $config['language_dir']) : $copy['not_found'];
$content = '';
if (!$domAvailable) {
    $content = '<p>' . htmlspecialchars($copy['unavailable'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
} elseif ($page !== null) {
    try {
        $content = fourcmsPageContent($page, $config['language_dir']);
    } catch (Throwable) {
        http_response_code(503);
        $title = $copy['not_found'];
        $content = '<p>' . htmlspecialchars($copy['not_found'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
    }
}

$escapedTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$site_template->register_vars([
    'prepend_head_title' => $escapedTitle . ' · ',
    'clickstream' => '<a href="' . htmlspecialchars($site_sess->url(ROOT_PATH . 'index.php', '&'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        . '">' . htmlspecialchars($copy['home'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</a>'
        . $config['category_separator'] . $escapedTitle,
]);
include ROOT_PATH . 'includes/page_header.php';

$pageMarkup = '';
if ($config['template_dir'] === 'default_960px') {
    $pageMarkup .= '<article class="fourcms-editorial-page">';
    $pageMarkup .= '<header class="fourcms-editorial-page-header"><h1>' . $escapedTitle . '</h1></header>';
    if ($content !== '') {
        $pageMarkup .= '<div class="fourcms-editorial-page-content">' . $content . '</div>';
    }
    $pageMarkup .= '</article>';
} else {
    $pageMarkup .= '<h1>' . $escapedTitle . '</h1>';
    if ($content !== '') {
        $pageMarkup .= '<div class="fourcms-editorial-page-content">' . $content . '</div>';
    }
}

$site_template->print_template(
    $site_template->start . 'header' . $site_template->end . $pageMarkup
        . $site_template->start . 'footer' . $site_template->end
);
include ROOT_PATH . 'includes/page_footer.php';
