<?php

declare(strict_types=1);

require_once __DIR__ . '/prepare.php';
require_once __DIR__ . '/patch.php';

function integrationDirectory(string $path, bool $create): string
{
    clearstatcache(true, $path);
    if ($create && !file_exists($path) && !is_link($path)) {
        // Another integration may create this directory concurrently.
        @mkdir($path, 0700);
    }
    $mode = realpath($path) === $path && is_dir($path) ? fileperms($path) : false;
    if ($mode === false || ($mode & 0077) !== 0) {
        throw new RuntimeException('The local integration directory must be private and use regular directories.');
    }
    return $path;
}

function integrationTree(string $site): array
{
    if (!is_dir($site) || is_link($site)) {
        throw new RuntimeException('The integration site must be a regular directory.');
    }
    $entries = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($site, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST,
    );
    foreach ($iterator as $entry) {
        $path = $entry->getPathname();
        if ($entry->isLink() || (!$entry->isDir() && !$entry->isFile())) {
            throw new RuntimeException('Unexpected filesystem entry in the integration site.');
        }
        $digest = $entry->isDir() ? null : hash_file('sha256', $path);
        if ($digest === false) {
            throw new RuntimeException('Could not verify an integrated file.');
        }
        $entries[substr($path, strlen($site) + 1)] = $digest;
    }
    ksort($entries, SORT_STRING);
    return $entries;
}

function integrationJson(array $value): string
{
    return json_encode($value, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
}

function verifyIntegratedTarget(string $target, string $receipt, array $expected): void
{
    if (is_link($target) || !is_dir($target)) {
        throw new RuntimeException('The integration target is missing or is not a regular directory.');
    }
    if (!is_readable($target)) {
        throw new RuntimeException('The existing integration directory could not be listed. Its files were preserved.');
    }
    $entries = scandir($target);
    $path = $target . '/integration.json';
    if ($entries === false || array_diff($entries, ['.', '..', 'site', 'integration.json']) !== []
        || is_link($path) || !is_file($path) || !is_readable($path)
        || file_get_contents($path, length: strlen($receipt) + 1) !== $receipt
        || integrationTree($target . '/site') !== $expected) {
        throw new RuntimeException('The existing integration differs from the verified result. Its files were preserved.');
    }
}

function integrate(string $archivePath, string $mode, ?string $name): void
{
    $archive = readVerifiedArchive($archivePath);
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('Enable the PHP zip extension for staging.');
    }
    $target = $stage = $lock = null;
    try {
        $parent = realpath(sys_get_temp_dir());
        if ($mode !== '--plan') {
            $create = $mode === '--apply';
            $local = integrationDirectory(dirname(__DIR__) . '/.local', $create);
            $root = integrationDirectory($local . '/integrations', $create);
            $lock = fopen($root, 'r');
            if ($lock === false || !flock($lock, $create ? LOCK_EX : LOCK_SH)) {
                throw new RuntimeException('Could not lock the integration directory.');
            }
            $target = $root . '/' . $name;
            if ($create) {
                $parent = $root;
            }
        }
        if ($parent === false) {
            throw new RuntimeException('Could not locate a temporary directory.');
        }
        $stagingPath = $parent . '/.fourcms-integrate-' . bin2hex(random_bytes(12));
        if (!mkdir($stagingPath, 0700)) {
            throw new RuntimeException('Could not create the private integration staging directory.');
        }
        $stage = $stagingPath;

        extractVerifiedArchive($archive, $stage);
        $site = $stage . '/4images';
        $expected = integrationTree($site);
        $plan = planLocalPatches($site);
        $patches = [];
        foreach ($plan as $path => $change) {
            $relative = substr($path, strlen($site) + 1);
            if ($change !== null) {
                $expected[$relative] = hash('sha256', $change['contents']);
            }
            $patches[$relative] = [
                'operation' => $change === null ? 'keep' : ($change['create'] ? 'add' : 'replace'),
                'sha256' => $expected[$relative],
            ];
        }
        ksort($expected, SORT_STRING);
        ksort($patches, SORT_STRING);
        $receipt = integrationJson([
            'format' => 1,
            'distribution' => '4cms',
            'original' => ['product' => '4images', 'version' => '1.11', 'sha256' => hash('sha256', $archive)],
            'patches' => $patches,
            'tree' => $expected,
        ]);
        if ($mode === '--plan') {
            fwrite(STDOUT, $receipt);
            return;
        }

        clearstatcache(true, $target);
        if ($mode === '--verify' || file_exists($target) || is_link($target)) {
            verifyIntegratedTarget($target, $receipt, $expected);
            fwrite(STDOUT, "Verified existing integration: $target/site\n");
            return;
        }

        foreach ($plan as $path => $change) {
            if ($change !== null) {
                applyLocalPatch($path, $change['contents'], $change['create']);
            }
        }
        if (!rename($site, $stage . '/site')
            || file_put_contents($stage . '/integration.json', $receipt) !== strlen($receipt)) {
            throw new RuntimeException('Could not complete the staged integration.');
        }
        verifyIntegratedTarget($stage, $receipt, $expected);
        // All CLI writers hold the same lock in this private, owner-managed parent.
        clearstatcache(true, $target);
        if (file_exists($target) || is_link($target) || !rename($stage, $target)) {
            throw new RuntimeException('Could not publish the integration at the requested destination.');
        }
        $stage = null;
        fwrite(STDOUT, "Integrated 4images and 4cms: $target/site\n");
    } finally {
        if ($stage !== null) {
            removeStagingDirectory($stage);
        }
        if (is_resource($lock)) {
            fclose($lock);
        }
    }
}

$mode = $argv[2] ?? '';
$name = $argv[3] ?? null;
$namedMode = in_array($mode, ['--apply', '--verify'], true);
if (!(($argc === 3 && $mode === '--plan')
    || ($argc === 4 && $namedMode && preg_match('/\A[a-z0-9][a-z0-9_-]{0,62}\z/', $name)))) {
    fwrite(STDERR, "Usage: php dev/integrate.php ORIGINAL.zip (--plan | --apply NAME | --verify NAME)\n");
    exit(2);
}

try {
    integrate($argv[1], $mode, $name);
} catch (RuntimeException | JsonException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
