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

function existingSiteEntry(string $site, string $relative): string
{
    $parts = explode('/', $relative);
    $file = array_pop($parts);
    foreach ($parts as $directory) {
        $site .= '/' . $directory;
        if (is_link($site) || (file_exists($site) && !is_dir($site))) {
            return 'unsafe';
        }
        if (!is_dir($site)) {
            return is_readable(dirname($site)) && is_executable(dirname($site)) ? 'absent' : 'unavailable';
        }
    }
    $path = $site . '/' . $file;
    if (is_link($path)) {
        return 'unsafe';
    }
    if (!file_exists($path)) {
        return is_readable(dirname($path)) && is_executable(dirname($path)) ? 'absent' : 'unavailable';
    }
    return is_file($path) && is_readable($path) ? 'file' : 'unsafe';
}

function existingSitePath(string $path): string
{
    $cwd = getcwd();
    if ($cwd === false && !str_starts_with($path, '/')) {
        throw new RuntimeException('Use an absolute site directory when the working directory is unavailable.');
    }
    $absolute = str_starts_with($path, '/') ? $path : $cwd . '/' . $path;
    $input = '/' . implode('/', array_diff(explode('/', $absolute), ['', '.']));
    if ($input === '/' || realpath($input) !== $input || !is_dir($input)) {
        throw new RuntimeException('Provide the existing site directory without symbolic links or parent directory segments.');
    }
    return $input;
}

function inspectExistingSite(string $site, array $original, array $expected, array $manifests, string $archiveDigest): bool
{
    $managed = array_column($manifests, null, 'path');
    $config = existingSiteEntry($site, 'config.php');
    $conflicts = !in_array($config, ['file', 'absent'], true);
    $files = $counts = [];
    $mediaDirectories = ['data/media', 'data/thumbnails', 'data/tmp_media', 'data/tmp_thumbnails'];
    foreach ($expected as $relative => $targetDigest) {
        if ($targetDigest === null || in_array(dirname($relative), $mediaDirectories, true)) {
            continue;
        }
        $stockDigest = $original[$relative] ?? null;
        $patch = $managed[$relative] ?? null;
        $entry = existingSiteEntry($site, $relative);
        $state = $entry;
        if ($entry === 'file') {
            $digest = hash_file('sha256', $site . '/' . $relative);
            $state = match (true) {
                $digest === false => 'unavailable',
                $patch !== null && $digest === $targetDigest => 'current',
                $digest === $stockDigest => 'original',
                isset($patch['inputs'][$digest]), in_array($digest, $patch['replaceInputs'] ?? [], true) => 'recognized-preimage',
                default => 'modified',
            };
        } elseif ($entry === 'absent') {
            // The upstream post-install instructions permit removing these artifacts.
            $installer = $relative === 'install.php' || fnmatch('update_*_to_*.php', $relative, FNM_PATHNAME);
            $optional = str_starts_with($relative, 'docs/') || str_starts_with($relative, 'data/database/default/');
            $state = match (true) {
                $config === 'file' && $installer => 'installer-removed',
                $config === 'file' && $optional => 'optional-file-absent',
                $patch !== null && $stockDigest === null => 'suite-file-absent',
                default => 'missing',
            };
        }
        $files[$relative] = $state;
        $counts[$state] = ($counts[$state] ?? 0) + 1;
        if (in_array($state, ['missing', 'modified', 'unsafe', 'unavailable'], true)) {
            $conflicts = true;
        }
    }
    ksort($counts, SORT_STRING);
    fwrite(STDOUT, integrationJson([
        'format' => 1,
        'operation' => 'existing-site-file-preflight',
        'original' => ['product' => '4images', 'version' => '1.11', 'sha256' => $archiveDigest],
        'expectedTreeSha256' => hash('sha256', integrationJson($expected)),
        'config' => $config,
        'notInspected' => ['configuration contents', 'database', 'untracked paths', ...$mediaDirectories],
        'conflicts' => $conflicts,
        'counts' => $counts,
        'files' => $files,
    ]));
    return !$conflicts;
}

function integrate(string $archivePath, string $mode, ?string $name): bool
{
    $archive = readVerifiedArchive($archivePath);
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('Enable the PHP zip extension for staging.');
    }
    $existing = $mode === '--inspect-existing' ? existingSitePath($name) : null;
    $target = $stage = $lock = null;
    try {
        $parent = realpath(sys_get_temp_dir());
        if (in_array($mode, ['--apply', '--verify'], true)) {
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
        if ($existing !== null && ($parent === $existing || str_starts_with($parent, $existing . '/'))) {
            throw new RuntimeException('Use a temporary directory outside the inspected site.');
        }
        $stagingPath = $parent . '/.fourcms-integrate-' . bin2hex(random_bytes(12));
        if (!mkdir($stagingPath, 0700)) {
            throw new RuntimeException('Could not create the private integration staging directory.');
        }
        $stage = $stagingPath;

        extractVerifiedArchive($archive, $stage);
        $site = $stage . '/4images';
        $original = $expected = integrationTree($site);
        $manifests = localPatchManifests();
        $plan = planLocalPatches($site, $manifests);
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
        $archiveDigest = hash('sha256', $archive);
        if ($existing !== null) {
            return inspectExistingSite($existing, $original, $expected, $manifests, $archiveDigest);
        }
        $receipt = integrationJson([
            'format' => 1,
            'distribution' => '4cms',
            'original' => ['product' => '4images', 'version' => '1.11', 'sha256' => $archiveDigest],
            'patches' => $patches,
            'tree' => $expected,
        ]);
        if ($mode === '--plan') {
            fwrite(STDOUT, $receipt);
            return true;
        }

        clearstatcache(true, $target);
        if ($mode === '--verify' || file_exists($target) || is_link($target)) {
            verifyIntegratedTarget($target, $receipt, $expected);
            fwrite(STDOUT, "Verified existing integration: $target/site\n");
            return true;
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
        return true;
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
    || ($argc === 4 && $mode === '--inspect-existing' && $name !== '')
    || ($argc === 4 && $namedMode && preg_match('/\A[a-z0-9][a-z0-9_-]{0,62}\z/', $name)))) {
    fwrite(STDERR, "Usage: php dev/integrate.php ORIGINAL.zip (--plan | --apply NAME | --verify NAME | --inspect-existing SITE_DIRECTORY)\n");
    exit(2);
}

try {
    exit(integrate($argv[1], $mode, $name) ? 0 : 1);
} catch (RuntimeException | JsonException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
