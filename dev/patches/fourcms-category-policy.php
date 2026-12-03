<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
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
