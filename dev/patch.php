<?php

declare(strict_types=1);

function planLocalPatches(string $site): array
{
    $changes = [];
    $manifests = glob(__DIR__ . '/patches/*.json');
    if (!$manifests) {
        throw new RuntimeException('No local patch manifests were found.');
    }

    foreach ($manifests as $path) {
        $manifest = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $relative = $manifest['path'];
        $target = $site . '/' . $relative;
        if (array_key_exists($target, $changes)) {
            throw new RuntimeException('Multiple changes target the same file: ' . $relative);
        }
        if (realpath(dirname($target)) !== dirname($target) || is_link($target) || !is_file($target)) {
            throw new RuntimeException('Missing or non-regular local patch target: ' . $relative);
        }

        $original = file_get_contents($target);
        if ($original === false) {
            throw new RuntimeException('Could not read the local patch target: ' . $relative);
        }
        $digest = hash('sha256', $original);
        if ($digest === $manifest['after']) {
            $changes[$target] = null;
            continue;
        }
        $edits = $manifest['inputs'][$digest] ?? null;
        if ($edits === null) {
            throw new RuntimeException('Unexpected local patch input. File preserved: ' . $relative);
        }

        $fragment = substr($path, 0, -5) . '.php.txt';
        $replacement = is_file($fragment) ? file_get_contents($fragment) : '';
        if ($replacement === false) {
            throw new RuntimeException('Could not read the local patch fragment: ' . $relative);
        }
        // Edits are ordered from the end of the source so earlier byte offsets remain stable.
        $updated = $original;
        $limit = strlen($original);
        foreach ($edits as $edit) {
            $offset = $edit['offset'];
            $length = $edit['length'];
            if ($offset < 0 || $length < 0 || $offset + $length > $limit) {
                throw new RuntimeException('Invalid patch range: ' . $relative);
            }
            $updated = substr_replace($updated, $edit['text'] ?? rtrim($replacement, "\n"), $offset, $length);
            $limit = $offset;
        }
        if (hash('sha256', $updated) !== $manifest['after']) {
            throw new RuntimeException('Patch output failed its integrity check: ' . $relative);
        }
        $changes[$target] = $updated;
    }

    return $changes;
}

function applyLocalPatch(string $target, string $updated): void
{
    $directory = dirname($target);
    // The verified original ZIP contains the exact pre-image for this change.
    $staged = tempnam($directory, '.fourcms-patch-');
    if ($staged === false || dirname($staged) !== $directory) {
        if ($staged !== false) {
            unlink($staged);
        }
        throw new RuntimeException('Could not stage the patch next to its target.');
    }
    try {
        $mode = fileperms($target);
        if ($mode === false || file_put_contents($staged, $updated) !== strlen($updated)
            || !chmod($staged, $mode & 0777) || !rename($staged, $target)) {
            throw new RuntimeException('Could not activate patch: ' . basename($target));
        }
    } finally {
        if (file_exists($staged)) {
            unlink($staged);
        }
    }
}

function patchLocalBaseline(bool $apply): void
{
    $local = dirname(__DIR__) . '/.local';
    $site = $local . '/site';
    if (is_link($local) || !is_dir($local)) {
        throw new RuntimeException('Prepare the local baseline first.');
    }

    $lockPath = $local . '/prepare.lock';
    if (!is_file($lockPath) || is_link($lockPath)) {
        throw new RuntimeException('Prepare the local baseline first.');
    }
    $lock = fopen($lockPath, 'r+');
    if ($lock === false || !flock($lock, $apply ? LOCK_EX : LOCK_SH)) {
        throw new RuntimeException('Could not lock the local baseline.');
    }
    try {
        if (is_link($site) || !is_dir($site)) {
            throw new RuntimeException('Prepare the local baseline first.');
        }

        foreach (planLocalPatches($site) as $target => $updated) {
            $relative = substr($target, strlen($site) + 1);
            if ($updated === null) {
                fwrite(STDOUT, "Already patched: $relative\n");
                continue;
            }
            if ($apply) {
                applyLocalPatch($target, $updated);
                fwrite(STDOUT, "Applied patch: $relative\n");
            } else {
                fwrite(STDOUT, "Ready to patch: $relative\n");
            }
        }
    } finally {
        fclose($lock);
    }
}

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if ($argc !== 1 && ($argc !== 2 || $argv[1] !== '--apply')) {
    fwrite(STDERR, "Usage: php dev/patch.php [--apply]\n");
    exit(2);
}

try {
    patchLocalBaseline($argc === 2);
} catch (RuntimeException | JsonException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
