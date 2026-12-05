<?php

declare(strict_types=1);

function localPatchManifests(): array
{
    $manifests = glob(__DIR__ . '/patches/*.json');
    if (!$manifests) {
        throw new RuntimeException('No local patch manifests were found.');
    }

    $files = [];
    foreach ($manifests as $path) {
        $files[$path] = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }
    return $files;
}

function planLocalPatches(string $site, ?array $manifests = null): array
{
    $changes = [];
    foreach ($manifests ?? localPatchManifests() as $path => $manifest) {
        $relative = $manifest['path'];
        $target = $site . '/' . $relative;
        if (array_key_exists($target, $changes)) {
            throw new RuntimeException('Multiple changes target the same file: ' . $relative);
        }
        if (realpath(dirname($target)) !== dirname($target) || is_link($target)) {
            throw new RuntimeException('Unsafe local patch target: ' . $relative);
        }
        if (isset($manifest['source'])) {
            $source = $manifest['source'];
            if (basename($source) !== $source || !is_file(__DIR__ . '/patches/' . $source)) {
                throw new RuntimeException('Missing asset for local patch: ' . $relative);
            }
            $contents = file_get_contents(__DIR__ . '/patches/' . $source);
            if ($contents === false || hash('sha256', $contents) !== $manifest['after']) {
                throw new RuntimeException('Local asset failed its integrity check: ' . $relative);
            }
            if (!file_exists($target) && (!isset($manifest['replaceInputs']) || ($manifest['createIfMissing'] ?? false) === true)) {
                $changes[$target] = ['contents' => $contents, 'create' => true];
                continue;
            }
        }
        if (!is_file($target)) {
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
        // An existing tree can start at a verified intermediate revision.
        if (($manifest['postStage']['input'] ?? null) === $digest) {
            $updated = applyLocalPatchEdits($original, $manifest['postStage']['edits'], '', $relative);
            if (hash('sha256', $updated) !== $manifest['after']) {
                throw new RuntimeException('Patch output failed its integrity check: ' . $relative);
            }
            $changes[$target] = ['contents' => $updated, 'create' => false];
            continue;
        }
        // A complete, checksummed asset can replace an explicitly known pre-image.
        if (isset($manifest['source']) && in_array($digest, $manifest['replaceInputs'] ?? [], true)) {
            $changes[$target] = ['contents' => $contents, 'create' => false];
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
        $updated = applyLocalPatchEdits($original, $edits, rtrim($replacement, "\n"), $relative);
        if (isset($manifest['finalStage'])) {
            $stage = $manifest['finalStage'];
            if (hash('sha256', $updated) !== $stage['input']) {
                throw new RuntimeException('Local patch intermediate state failed its integrity check: ' . $relative);
            }
            $updated = applyLocalPatchEdits($updated, $stage['edits'], '', $relative);
        }
        if (isset($manifest['postStage'])) {
            $stage = $manifest['postStage'];
            if (hash('sha256', $updated) !== $stage['input']) {
                throw new RuntimeException('Local patch intermediate state failed its integrity check: ' . $relative);
            }
            $updated = applyLocalPatchEdits($updated, $stage['edits'], '', $relative);
        }
        if (hash('sha256', $updated) !== $manifest['after']) {
            throw new RuntimeException('Patch output failed its integrity check: ' . $relative);
        }
        $changes[$target] = ['contents' => $updated, 'create' => false];
    }

    return $changes;
}

function applyLocalPatchEdits(string $contents, array $edits, string $replacement, string $relative): string
{
    // Apply edits from the end of the input so earlier byte offsets stay stable.
    $limit = strlen($contents);
    foreach ($edits as $edit) {
        $offset = $edit['offset'];
        $length = $edit['length'];
        if ($offset < 0 || $length < 0 || $offset + $length > $limit) {
            throw new RuntimeException('Invalid patch range: ' . $relative);
        }
        $contents = substr_replace($contents, $edit['text'] ?? $replacement, $offset, $length);
        $limit = $offset;
    }
    return $contents;
}

function applyLocalPatch(string $target, string $updated, bool $create): void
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
        $mode = $create ? 0644 : fileperms($target);
        if ($mode === false || file_put_contents($staged, $updated) !== strlen($updated)
            || !chmod($staged, $mode & 0777)) {
            throw new RuntimeException('Could not stage patch: ' . basename($target));
        }
        // An installation action never overwrites an unexpected preexisting asset.
        if (!($create ? link($staged, $target) : rename($staged, $target))) {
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

        foreach (planLocalPatches($site) as $target => $change) {
            $relative = substr($target, strlen($site) + 1);
            if ($change === null) {
                fwrite(STDOUT, "Already patched: $relative\n");
                continue;
            }
            if ($apply) {
                applyLocalPatch($target, $change['contents'], $change['create']);
                fwrite(STDOUT, "Applied patch: $relative\n");
            } else {
                fwrite(STDOUT, "Ready to patch: $relative\n");
            }
        }
    } finally {
        fclose($lock);
    }
}

if (PHP_SAPI !== 'cli' && !defined('FOURCMS_BROWSER_INTEGRATION')) {
    http_response_code(404);
    exit;
}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    return;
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
