<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

/**
 * Renders the stored category description for the 4cms gallery theme.
 *
 * Descriptions are stored as sanitized formatting (see fourcmsHtmlSanitize());
 * older plain-text values keep their line breaks.
 */
function fourcmsCategoryDescriptionHtml(string $description): string
{
    $description = trim($description);
    if ($description === '') {
        return '';
    }
    if (!str_contains($description, '<')) {
        return nl2br(htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }
    require_once __DIR__ . '/fourcms-html.php';
    try {
        return fourcmsHtmlSanitize($description);
    } catch (Throwable) {
        return nl2br(htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }
}

/** Plain-text variant for feeds and legacy templates. */
function fourcmsCategoryDescriptionText(string $description): string
{
    require_once __DIR__ . '/fourcms-html.php';
    return fourcmsHtmlToText($description);
}

function fourcmsCategoryViewLevels(array $categories): array
{
    $levels = [];
    foreach (array_keys($categories) as $id) {
        $trail = [];
        for ($next = $id; $next !== 0 && !isset($levels[$next]); $next = (int) $categories[$next]['cat_parent_id']) {
            if (!isset($categories[$next]) || isset($trail[$next])) {
                break;
            }
            $trail[$next] = (int) $categories[$next]['auth_viewcat'];
        }
        $parent = $levels[$next] ?? ($next === 0 ? AUTH_ALL : AUTH_ADMIN);
        foreach (array_reverse($trail, true) as $key => $level) {
            $parent = $levels[$key] = max($parent, $level);
        }
    }
    return $levels;
}
