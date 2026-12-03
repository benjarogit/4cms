<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsCategoryRowsFor(string $table, string $key, array $ids): array
{
    $rows = [];
    foreach (array_chunk($ids, 200) as $chunk) {
        $params = implode(', ', array_fill(0, count($chunk), '?'));
        $result = fourcmsCategoryQuery("SELECT * FROM $table WHERE $key IN ($params)", $chunk);
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function fourcmsCategoryCanonicalRows(array $rows): array
{
    $values = array_map(static fn ($row) => hash('sha256', serialize($row), true), $rows);
    sort($values, SORT_STRING);
    return $values;
}

function fourcmsCategoryFileDigests(string $directory, array $allowed): array
{
    $files = [];
    foreach (new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS) as $entry) {
        $name = $entry->getFilename();
        if (!isset($allowed[$name]) || $entry->isLink() || !$entry->isFile()) {
            throw new RuntimeException('Unexpected file in category media.');
        }
        $hash = @hash_file('sha256', $entry->getPathname());
        if ($hash === false) {
            throw new RuntimeException('Category media could not be read.');
        }
        $files[$name] = $hash;
    }
    ksort($files, SORT_STRING);
    return $files;
}

function fourcmsCategoryMediaManifest(array $branch, array $images): ?array
{
    $manifest = [];
    try {
        foreach (['image_media_file' => MEDIA_PATH, 'image_thumb_file' => THUMB_PATH] as $column => $base) {
            $available = [];
            foreach ($images as $image) {
                $available[$image['cat_id']][$image[$column]] = true;
            }
            $root = rtrim($base, '/');
            if (is_link($root) || !is_dir($root)) {
                return null;
            }
            foreach ($branch as $id) {
                $directory = $root . '/' . $id;
                if (is_link($directory) || (file_exists($directory) && !is_dir($directory))) {
                    return null;
                }
                if (is_dir($directory)) {
                    $manifest[$directory] = fourcmsCategoryFileDigests($directory, $available[$id] ?? []);
                }
            }
        }
    } catch (RuntimeException) {
        return null;
    }
    ksort($manifest, SORT_STRING);
    return $manifest;
}

function fourcmsCategoryDeletePlan(array $children, int $id): array
{
    $branch = fourcmsCategoryBranch($children, $id);
    $images = fourcmsCategoryRowsFor(IMAGES_TABLE, 'cat_id', $branch);
    $imageIds = array_column($images, 'image_id');
    $pending = fourcmsCategoryRowsFor(IMAGES_TEMP_TABLE, 'cat_id', $branch);
    $matches = fourcmsCategoryRowsFor(WORDMATCH_TABLE, 'image_id', $imageIds);
    $words = array_fill_keys(array_column($matches, 'word_id'), true);
    $affectedImages = array_fill_keys($imageIds, true);
    foreach (fourcmsCategoryRowsFor(WORDMATCH_TABLE, 'word_id', array_keys($words)) as $match) {
        if (!isset($affectedImages[$match['image_id']])) {
            unset($words[$match['word_id']]);
        }
    }
    $unusedWords = array_keys($words);
    $operations = [
        [COMMENTS_TABLE, 'image_id', $imageIds, fourcmsCategoryRowsFor(COMMENTS_TABLE, 'image_id', $imageIds)],
        [POSTCARDS_TABLE, 'image_id', $imageIds, fourcmsCategoryRowsFor(POSTCARDS_TABLE, 'image_id', $imageIds)],
        [WORDMATCH_TABLE, 'image_id', $imageIds, $matches],
        [WORDLIST_TABLE, 'word_id', $unusedWords, fourcmsCategoryRowsFor(WORDLIST_TABLE, 'word_id', $unusedWords)],
        [IMAGES_TABLE, 'cat_id', $branch, $images],
        [GROUP_ACCESS_TABLE, 'cat_id', $branch, fourcmsCategoryRowsFor(GROUP_ACCESS_TABLE, 'cat_id', $branch)],
        [CATEGORIES_TABLE, 'cat_id', $branch, fourcmsCategoryRowsFor(CATEGORIES_TABLE, 'cat_id', $branch)],
    ];
    return [$branch, count($images), $pending, $operations, fourcmsCategoryMediaManifest($branch, $images)];
}

function fourcmsCategoryDeleteRevision(array $plan): string
{
    global $site_sess;
    $key = $site_sess->get_session_var('fourcms_category_delete_key');
    if (!is_string($key) || strlen($key) !== 64) {
        $key = bin2hex(random_bytes(32));
        $site_sess->set_session_var('fourcms_category_delete_key', $key);
    }
    [, , $pending, $operations, $manifest] = $plan;
    $contents = [fourcmsCategoryCanonicalRows($pending), $manifest];
    foreach ($operations as [$table, , , $rows]) {
        $contents[$table] = fourcmsCategoryCanonicalRows($rows);
    }
    return hash_hmac('sha256', serialize($contents), $key);
}

function fourcmsCategoryStageDirectories(array $branch, array &$stages, array &$moved): void
{
    foreach (array_unique([MEDIA_PATH, THUMB_PATH]) as $base) {
        $root = rtrim($base, '/');
        if (is_link($root) || !is_dir($root)) {
            throw new RuntimeException('Invalid category media root.');
        }
        $stage = null;
        foreach ($branch as $id) {
            $source = $root . '/' . $id;
            if (is_link($source) || (file_exists($source) && !is_dir($source))) {
                throw new RuntimeException('Invalid category media folder.');
            }
            if (!is_dir($source)) {
                continue;
            }
            if ($stage === null) {
                $stage = $root . '/.fourcms-category-' . $branch[0] . '-' . bin2hex(random_bytes(8));
                if (!@mkdir($stage, 0700)) {
                    throw new RuntimeException('Could not stage category media.');
                }
                $stages[] = $stage;
                $access = "Require all denied\n";
                if (@file_put_contents($stage . '/.htaccess', $access, LOCK_EX) !== strlen($access)) {
                    throw new RuntimeException('Could not protect staged category media.');
                }
            }
            $destination = $stage . '/' . $id;
            if (!@rename($source, $destination)) {
                throw new RuntimeException('Could not stage category media.');
            }
            $moved[] = [$source, $destination];
        }
    }
}

function fourcmsCategoryRestoreDirectories(array $stages, array $moved): bool
{
    $restored = true;
    foreach (array_reverse($moved) as [$source, $destination]) {
        if (file_exists($source) || is_link($source) || !@rename($destination, $source)) {
            $restored = false;
        }
    }
    if ($restored) {
        foreach ($stages as $path) {
            $marker = $path . '/.htaccess';
            if ((is_file($marker) && !@unlink($marker)) || !@rmdir($path)) {
                $restored = false;
            }
        }
    }
    return $restored;
}

function fourcmsCategoryRemoveStage(string $stage): bool
{
    if (is_link($stage)) {
        return false;
    }
    try {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($stage, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        $marker = $stage . '/.htaccess';
        foreach ($files as $item) {
            $path = $item->getPathname();
            if ($path === $marker) {
                continue;
            }
            $deleted = ($item->isLink() || !$item->isDir()) ? @unlink($path) : @rmdir($path);
            if (!$deleted) {
                return false;
            }
        }
        if (!@unlink($marker)) {
            return false;
        }
        if (@rmdir($stage)) {
            return true;
        }
        @file_put_contents($marker, "Require all denied\n", LOCK_EX);
        return false;
    } catch (RuntimeException) {
        return false;
    }
}

function fourcmsCategoryRestoreRows(array $operations): bool
{
    $restored = true;
    foreach (array_reverse($operations) as [$table, $key, $ids, $expected]) {
        try {
            $current = fourcmsCategoryRowsFor($table, $key, $ids);
            if (fourcmsCategoryCanonicalRows($current) === fourcmsCategoryCanonicalRows($expected)) {
                continue;
            }
            $present = array_count_values(fourcmsCategoryCanonicalRows($current));
            foreach ($expected as $row) {
                $signature = hash('sha256', serialize($row), true);
                if (!empty($present[$signature])) {
                    $present[$signature]--;
                    continue;
                }
                $columns = implode(', ', array_map(
                    static fn ($column) => chr(96) . str_replace(chr(96), chr(96) . chr(96), $column) . chr(96),
                    array_keys($row),
                ));
                $parameters = implode(', ', array_fill(0, count($row), '?'));
                fourcmsCategoryQuery("INSERT INTO $table ($columns) VALUES ($parameters)", array_values($row));
            }
            if (fourcmsCategoryCanonicalRows(fourcmsCategoryRowsFor($table, $key, $ids)) !== fourcmsCategoryCanonicalRows($expected)) {
                $restored = false;
            }
        } catch (RuntimeException) {
            $restored = false;
        }
    }
    return $restored;
}

function fourcmsCategoryDelete(array $children, int $id, mixed $revision): string
{
    $plan = fourcmsCategoryDeletePlan($children, $id);
    [$branch, , $pending, $operations, $manifest] = $plan;
    if ($pending !== []) {
        return 'pending';
    }
    if ($manifest === null) {
        return 'untracked';
    }
    if (!is_string($revision) || !hash_equals(fourcmsCategoryDeleteRevision($plan), $revision)) {
        return 'stale';
    }
    $stages = $moved = [];
    try {
        fourcmsCategoryStageDirectories($branch, $stages, $moved);
        if (count($moved) !== count($manifest)) {
            throw new RuntimeException('The category directories changed during staging.');
        }
        foreach ($moved as [$source, $destination]) {
            if (!isset($manifest[$source])
                || fourcmsCategoryFileDigests($destination, $manifest[$source]) !== $manifest[$source]) {
                throw new RuntimeException('The category files changed during staging.');
            }
        }
    } catch (RuntimeException) {
        return fourcmsCategoryRestoreDirectories($stages, $moved) ? 'storage' : 'uncertain';
    }

    $attempted = [];
    try {
        foreach ($operations as [$table, $key, $ids, $snapshot]) {
            if ($snapshot === []) {
                continue;
            }
            $attempted[] = [$table, $key, $ids, $snapshot];
            foreach (array_chunk($ids, 200) as $chunk) {
                $params = implode(', ', array_fill(0, count($chunk), '?'));
                fourcmsCategoryQuery("DELETE FROM $table WHERE $key IN ($params)", $chunk);
            }
            if (fourcmsCategoryRowsFor($table, $key, $ids) !== []) {
                throw new RuntimeException('Category deletion could not be verified.');
            }
        }
    } catch (RuntimeException) {
        // MyISAM can retain completed deletes after a later operation fails.
        $restored = fourcmsCategoryRestoreRows($attempted);
        return $restored && fourcmsCategoryRestoreDirectories($stages, $moved) ? 'failed' : 'uncertain';
    }

    $clean = true;
    foreach ($stages as $stage) {
        $clean = fourcmsCategoryRemoveStage($stage) && $clean;
    }
    return $clean ? 'deleted' : 'cleanup';
}
