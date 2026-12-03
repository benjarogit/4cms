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

function verifyIntegratedTarget(string $target, string $receipt, array $expected, string $directory = 'site'): void
{
    if (is_link($target) || !is_dir($target)) {
        throw new RuntimeException('The integration target is missing or is not a regular directory.');
    }
    if (!is_readable($target)) {
        throw new RuntimeException('The existing integration directory could not be listed. Its files were preserved.');
    }
    $entries = scandir($target);
    $path = $target . '/integration.json';
    if ($entries === false || array_diff($entries, ['.', '..', $directory, 'integration.json']) !== []
        || is_link($path) || !is_file($path) || !is_readable($path)
        || file_get_contents($path, length: strlen($receipt) + 1) !== $receipt
        || integrationTree($target . '/' . $directory) !== $expected) {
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

function pathWithinDirectory(string $path, string $directory): bool
{
    if ($path === $directory || str_starts_with($path, rtrim($directory, '/') . '/')) {
        return true;
    }
    if (!is_dir($directory) || ($identity = stat($directory)) === false) {
        return false;
    }
    // Detect aliases of the directory that occur among the visible ancestors.
    for (; $path !== '/'; $path = dirname($path)) {
        if (is_dir($path) && ($ancestor = stat($path)) !== false
            && $ancestor['dev'] === $identity['dev'] && $ancestor['ino'] === $identity['ino']) {
            return true;
        }
    }
    return false;
}

function existingSitePreflight(string $site, array $original, array $expected, array $manifests, string $archiveDigest): array
{
    $managed = array_column($manifests, null, 'path');
    $config = existingSiteEntry($site, 'config.php');
    $conflicts = !in_array($config, ['file', 'absent'], true);
    $files = $counts = $verifiedDigests = [];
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
        } elseif ($entry === 'file') {
            $verifiedDigests[$relative] = $digest;
        }
    }
    ksort($counts, SORT_STRING);
    $report = [
        'format' => 1,
        'operation' => 'existing-site-file-preflight',
        'original' => ['product' => '4images', 'version' => '1.11', 'sha256' => $archiveDigest],
        'expectedTreeSha256' => hash('sha256', integrationJson($expected)),
        'config' => $config,
        'notInspected' => ['configuration contents', 'database', 'untracked paths', ...$mediaDirectories],
        'conflicts' => $conflicts,
        'counts' => $counts,
        'files' => $files,
    ];
    return [$report, $verifiedDigests];
}

function writeUpdateFile(string $path, string $contents): void
{
    $stream = fopen($path, 'xb');
    if ($stream === false) {
        throw new RuntimeException('Could not create an update artifact file.');
    }
    try {
        if (!chmod($path, 0600) || fwrite($stream, $contents) !== strlen($contents)
            || !fflush($stream) || !fsync($stream)) {
            throw new RuntimeException('Could not save an update artifact file.');
        }
    } finally {
        fclose($stream);
    }
}

function syncUpdateDirectory(string $path): void
{
    $directory = fopen($path, 'r');
    if ($directory === false) {
        throw new RuntimeException('Could not open an update directory for synchronization.');
    }
    try {
        if (!fsync($directory)) {
            throw new RuntimeException('Could not synchronize an update directory.');
        }
    } finally {
        fclose($directory);
    }
}

function syncUpdatePublication(string $root): void
{
    syncUpdateDirectory($root);
    syncUpdateDirectory(dirname($root));
    syncUpdateDirectory(dirname($root, 2));
}

function publishUpdateArtifact(
    string $root,
    string $target,
    string $receipt,
    array $files,
    array $inventory,
    string $directory,
): void {
    $stage = $root . '/.fourcms-stage-' . bin2hex(random_bytes(12));
    if (!mkdir($stage, 0700)) {
        throw new RuntimeException('Could not create the private update staging directory.');
    }
    try {
        if (!mkdir($stage . '/' . $directory, 0700)) {
            throw new RuntimeException('Could not create the update artifact directory.');
        }
        foreach ($files as $relative => $contents) {
            $file = $stage . '/' . $directory . '/' . $relative;
            if (!is_dir(dirname($file)) && !mkdir(dirname($file), 0700, true)) {
                throw new RuntimeException('Could not create an update artifact subdirectory.');
            }
            writeUpdateFile($file, $contents);
        }
        writeUpdateFile($stage . '/integration.json', $receipt);
        verifyIntegratedTarget($stage, $receipt, $inventory, $directory);
        // Sync directory entries from the leaves to the publication directory.
        foreach (array_reverse($inventory, true) as $relative => $digest) {
            if ($digest === null) {
                syncUpdateDirectory($stage . '/' . $directory . '/' . $relative);
            }
        }
        syncUpdateDirectory($stage . '/' . $directory);
        syncUpdateDirectory($stage);
        clearstatcache(true, $target);
        if (file_exists($target) || is_link($target) || !rename($stage, $target)) {
            throw new RuntimeException('Could not publish the update artifact at the requested destination.');
        }
        $stage = null;
        syncUpdatePublication($root);
    } finally {
        if ($stage !== null) {
            removeStagingDirectory($stage);
        }
    }
}

function prepareFileCheckpoint(string $site, string $root, string $target, string $stagingReceipt, array $changes, bool $create): void
{
    $inventory = $originalFiles = $entries = [];
    foreach ($changes as $relative => $change) {
        $entry = existingSiteEntry($site, $relative);
        if ($change['operation'] === 'add' && $entry === 'absent') {
            $entries[$relative] = ['before' => null, 'after' => $change['after']];
            continue;
        }
        if ($change['operation'] !== 'replace' || $entry !== 'file') {
            throw new RuntimeException('The existing patch input changed before the checkpoint: ' . $relative);
        }
        $source = fopen($site . '/' . $relative, 'rb');
        if ($source === false) {
            throw new RuntimeException('Could not open a file to back up: ' . $relative);
        }
        try {
            $metadata = fstat($source);
            $contents = $metadata !== false && ($metadata['mode'] & 0170000) === 0100000
                ? stream_get_contents($source) : false;
        } finally {
            fclose($source);
        }
        if ($contents === false || hash('sha256', $contents) !== $change['before']) {
            throw new RuntimeException('The existing patch input changed before the checkpoint: ' . $relative);
        }
        $entries[$relative] = [
            'before' => $change['before'],
            'after' => $change['after'],
            'mode' => $metadata['mode'] & 07777,
            'uid' => $metadata['uid'],
            'gid' => $metadata['gid'],
        ];
        $originalFiles[$relative] = $contents;
        $inventory[$relative] = $change['before'];
        for ($directory = dirname($relative); $directory !== '.'; $directory = dirname($directory)) {
            $inventory[$directory] = null;
        }
    }
    ksort($inventory, SORT_STRING);
    $receipt = integrationJson([
        'format' => 1,
        'operation' => 'existing-site-file-checkpoint',
        'stagingReceiptSha256' => hash('sha256', $stagingReceipt),
        'files' => (object) $entries,
    ]);
    $checkpoint = $target . '.checkpoint';
    clearstatcache(true, $checkpoint);
    if (!$create || file_exists($checkpoint) || is_link($checkpoint)) {
        verifyIntegratedTarget($checkpoint, $receipt, $inventory, 'originals');
        if ($create) {
            syncUpdatePublication($root);
        }
        fwrite(STDOUT, "Verified existing-site file checkpoint: $checkpoint\n");
        return;
    }
    publishUpdateArtifact($root, $checkpoint, $receipt, $originalFiles, $inventory, 'originals');
    fwrite(STDOUT, "Created existing-site file checkpoint: $checkpoint\n");
}

function stageExistingSite(
    string $site,
    string $name,
    string $mode,
    array $report,
    array $verifiedDigests,
    array $plan,
    string $archiveSite,
): void {
    if ($report['conflicts'] || $report['config'] !== 'file') {
        throw new RuntimeException('An update artifact requires a readable regular configuration file and a conflict-free existing-site preflight.');
    }

    $changes = $payload = $inventory = [];
    foreach ($plan as $path => $patch) {
        $relative = substr($path, strlen($archiveSite) + 1);
        $state = $report['files'][$relative] ?? null;
        if (in_array($state, ['current', 'installer-removed', 'optional-file-absent'], true)) {
            continue;
        }
        if (!in_array($state, ['original', 'recognized-preimage', 'suite-file-absent'], true)) {
            throw new RuntimeException('Could not establish an existing-site operation for: ' . $relative);
        }
        $directory = dirname($relative);
        $parent = $directory === '.' ? $site : $site . '/' . $directory;
        if (realpath($parent) !== $parent || !is_dir($parent)) {
            throw new RuntimeException('The target directory is missing or unsafe: ' . $directory);
        }
        $before = $verifiedDigests[$relative] ?? null;
        // Even when the verified archive already contains the target bytes, a
        // recognized earlier suite component can still need that target.
        $contents = $patch['contents'] ?? file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Could not read the verified target bytes: ' . $relative);
        }
        $after = hash('sha256', $contents);
        $changes[$relative] = ['operation' => $before === null ? 'add' : 'replace', 'before' => $before, 'after' => $after];
        $payload[$relative] = $contents;
        $inventory[$relative] = $after;
        for (; $directory !== '.'; $directory = dirname($directory)) {
            $inventory[$directory] = null;
        }
    }
    ksort($changes, SORT_STRING);
    ksort($inventory, SORT_STRING);
    $identity = stat($site);
    if ($identity === false) {
        throw new RuntimeException('Could not identify the existing site.');
    }
    $receipt = integrationJson([
        'format' => 1,
        'operation' => 'existing-site-file-staging',
        'original' => $report['original'],
        'expectedTreeSha256' => $report['expectedTreeSha256'],
        'sourceIdentitySha256' => hash('sha256', integrationJson([$site, $identity['dev'], $identity['ino']])),
        'sourceSnapshotSha256' => hash('sha256', integrationJson([$report, $verifiedDigests])),
        'notInspected' => $report['notInspected'],
        'changes' => (object) $changes,
    ]);

    $local = dirname(__DIR__) . '/.local';
    $root = $local . '/updates';
    if (pathWithinDirectory($local, $site) || pathWithinDirectory($site, $root)) {
        throw new RuntimeException('The update staging area must be separate from the existing site.');
    }
    $create = $mode === '--stage-existing';
    $checkpoint = $mode === '--checkpoint-existing';
    integrationDirectory($local, $create);
    integrationDirectory($root, $create);
    $lock = fopen($root, 'r');
    try {
        if ($lock === false || !flock($lock, $create || $checkpoint ? LOCK_EX : LOCK_SH)) {
            throw new RuntimeException('Could not lock the update staging directory.');
        }
        $target = $root . '/' . $name;
        clearstatcache(true, $target);
        if (!$create || file_exists($target) || is_link($target)) {
            verifyIntegratedTarget($target, $receipt, $inventory, 'payload');
            if ($checkpoint || $mode === '--verify-checkpoint') {
                prepareFileCheckpoint($site, $root, $target, $receipt, $changes, $checkpoint);
            } else {
                if ($create) {
                    syncUpdatePublication($root);
                }
                fwrite(STDOUT, "Verified existing-site staging: $target\n");
            }
            return;
        }
        publishUpdateArtifact($root, $target, $receipt, $payload, $inventory, 'payload');
        fwrite(STDOUT, "Staged existing-site changes: $target\n");
    } finally {
        if (is_resource($lock)) {
            fclose($lock);
        }
    }
}

function integrate(string $archivePath, string $mode, ?string $name, ?string $sitePath): bool
{
    $archive = readVerifiedArchive($archivePath);
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('Enable the PHP zip extension for staging.');
    }
    $existing = $sitePath === null ? null : existingSitePath($sitePath);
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
        if ($existing !== null && pathWithinDirectory($parent, $existing)) {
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
            [$report, $verifiedDigests] = existingSitePreflight($existing, $original, $expected, $manifests, $archiveDigest);
            if ($mode === '--inspect-existing') {
                fwrite(STDOUT, integrationJson($report));
                return !$report['conflicts'];
            }
            stageExistingSite($existing, $name, $mode, $report, $verifiedDigests, $plan, $site);
            return true;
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
$namedExistingMode = in_array($mode, ['--stage-existing', '--verify-existing', '--checkpoint-existing', '--verify-checkpoint'], true);
$sitePath = $mode === '--inspect-existing' || $namedExistingMode ? ($argv[3] ?? null) : null;
$name = $namedExistingMode ? ($argv[4] ?? '') : ($argv[3] ?? '');
$namedMode = in_array($mode, ['--apply', '--verify'], true);
$validName = preg_match('/\A[a-z0-9][a-z0-9_-]{0,62}\z/', $name) === 1;
if (!(($argc === 3 && $mode === '--plan')
    || ($argc === 4 && $mode === '--inspect-existing' && $sitePath !== '')
    || ($argc === 4 && $namedMode && $validName)
    || ($argc === 5 && $namedExistingMode && $sitePath !== '' && $validName))) {
    fwrite(STDERR, "Usage: php dev/integrate.php ORIGINAL.zip (--plan | --apply NAME | --verify NAME | --inspect-existing SITE_DIRECTORY | --stage-existing SITE_DIRECTORY NAME | --verify-existing SITE_DIRECTORY NAME | --checkpoint-existing SITE_DIRECTORY NAME | --verify-checkpoint SITE_DIRECTORY NAME)\n");
    exit(2);
}

try {
    exit(integrate($argv[1], $mode, $name, $sitePath) ? 0 : 1);
} catch (RuntimeException | JsonException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
