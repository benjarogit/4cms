<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-comment-storage.php';
require_once ROOT_PATH . 'includes/fourcms-image-storage.php';

function fourcmsImageDeletionFiles(array $image): array
{
    $files = [];
    foreach (['image_media_file' => MEDIA_PATH, 'image_thumb_file' => THUMB_PATH] as $column => $root) {
        $name = $image[$column];
        if ($name === '' || is_remote($name) || is_local_file($name)) {
            continue;
        }
        // Older names can have aliases encoded as URL escapes or HTML entities.
        // Leave those files for manual cleanup if we cannot establish their identity.
        if (!fourcmsReviewLocalName($name) || strpbrk($name, "&<>\"'?#%") !== false) {
            $files[$column] = null;
            continue;
        }
        $root = rtrim($root, '/');
        $directory = $root . '/' . (int)$image['cat_id'];
        $stat = is_link($root) ? null : fourcmsReviewStat($directory, $name);
        if ($stat !== null) {
            $files[$column] = [$directory, $name, $stat];
        } elseif (is_link($root) || is_link($directory) || is_link($directory . '/' . $name)
            || file_exists($directory . '/' . $name)) {
            $files[$column] = null;
        }
    }
    return $files;
}

function fourcmsImageDeletionPlan(array $images, bool $includeMedia = true): array
{
    $ids = array_column($images, 'image_id');
    $comments = fourcmsCategoryRowsFor(COMMENTS_TABLE, 'image_id', $ids);
    $cards = fourcmsCategoryRowsFor(POSTCARDS_TABLE, 'image_id', $ids);
    $matches = fourcmsCategoryRowsFor(WORDMATCH_TABLE, 'image_id', $ids);
    $words = array_fill_keys(array_column($matches, 'word_id'), true);
    $selected = array_fill_keys($ids, true);
    foreach (fourcmsCategoryRowsFor(WORDMATCH_TABLE, 'word_id', array_keys($words)) as $match) {
        if (!isset($selected[$match['image_id']])) {
            unset($words[$match['word_id']]);
        }
    }
    $unused = array_keys($words);
    $operations = [
        [IMAGES_TABLE, 'image_id', $ids, $images],
        [COMMENTS_TABLE, 'image_id', $ids, $comments],
        [POSTCARDS_TABLE, 'image_id', $ids, $cards],
        [WORDMATCH_TABLE, 'image_id', $ids, $matches],
        [WORDLIST_TABLE, 'word_id', $unused, fourcmsCategoryRowsFor(WORDLIST_TABLE, 'word_id', $unused)],
    ];
    $media = [];
    if ($includeMedia) {
        foreach ($images as $image) {
            $media[$image['image_id']] = fourcmsImageDeletionFiles($image);
        }
    }
    return ['operations' => $operations, 'media' => $media, 'images' => $images, 'comments' => $comments, 'cards' => $cards];
}

function fourcmsImageDeletionApply(array $plan, bool $removeFiles): string
{
    global $user_table_fields;
    $counters = array_values(array_filter(fourcmsCommentsCounters($plan['comments'], !empty($user_table_fields['user_comments'])),
        static fn (array $counter): bool => $counter[3] === 'user_id'));
    $attempted = [];
    try {
        foreach ($plan['operations'] as [$table, $key, $ids, $rows]) {
            if ($rows === []) {
                continue;
            }
            $attempted[] = [$table, $key, $ids, $rows];
            foreach (array_chunk($ids, 200) as $chunk) {
                $markers = implode(', ', array_fill(0, count($chunk), '?'));
                fourcmsContentQuery("DELETE FROM $table WHERE $key IN ($markers)", $chunk);
            }
            if (fourcmsCategoryRowsFor($table, $key, $ids) !== []) {
                throw new RuntimeException('Image removal could not be verified.');
            }
        }
        foreach ($counters as $counter) {
            $remaining = fourcmsContentQuery('SELECT COUNT(*) FROM ' . COMMENTS_TABLE . ' WHERE user_id=?', [$counter[4]]);
            fourcmsCommentsSetCounter($counter, (int) $remaining->fetch_row()[0]);
        }
    } catch (RuntimeException) {
        $rowsRestored = fourcmsCategoryRestoreRows($attempted);
        $countersRestored = fourcmsCommentsRestore([], $counters);
        return $rowsRestored && $countersRestored ? 'restored' : 'attention';
    }

    $clean = true;
    if ($removeFiles) {
        foreach ($plan['images'] as $image) {
            $files = $plan['media'][$image['image_id']];
            $verified = array_filter($files);
            $removed = fourcmsImageEditClean($verified, (int) $image['cat_id']);
            $clean = $removed && count($verified) === count($files) && $clean;
        }
    }
    return $clean ? 'deleted' : 'media';
}
