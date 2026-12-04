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

function updateArtifactRoot(string $site, bool $create): string
{
    $local = dirname(__DIR__) . '/.local';
    $root = $local . '/updates';
    if (pathWithinDirectory($local, $site) || pathWithinDirectory($site, $root)) {
        throw new RuntimeException('The update staging area must be separate from the existing site.');
    }
    integrationDirectory($local, $create);
    return integrationDirectory($root, $create);
}

function updateSourceIdentity(string $site): string
{
    $identity = stat($site);
    if ($identity === false) {
        throw new RuntimeException('Could not identify the existing site.');
    }
    return hash('sha256', integrationJson([$site, $identity['dev'], $identity['ino']]));
}

function existingStageReceipt(string $site, array $report, string $snapshot, array $changes): string
{
    return integrationJson([
        'format' => 1,
        'operation' => 'existing-site-file-staging',
        'original' => $report['original'],
        'expectedTreeSha256' => $report['expectedTreeSha256'],
        'sourceIdentitySha256' => updateSourceIdentity($site),
        'sourceSnapshotSha256' => $snapshot,
        'notInspected' => $report['notInspected'],
        'changes' => (object) $changes,
    ]);
}

function existingCheckpointReceipt(string $stagingReceipt, array $entries): string
{
    return integrationJson([
        'format' => 1,
        'operation' => 'existing-site-file-checkpoint',
        'stagingReceiptSha256' => hash('sha256', $stagingReceipt),
        'files' => (object) $entries,
    ]);
}

function existingFileChange(string $state, ?string $before, string $after): ?array
{
    return match ($state) {
        'original', 'recognized-preimage', 'suite-file-absent' => [
            'operation' => $before === null ? 'add' : 'replace',
            'before' => $before,
            'after' => $after,
        ],
        'current', 'installer-removed', 'optional-file-absent' => null,
        default => throw new RuntimeException('Could not establish an existing-site file operation.'),
    };
}

function addUpdateInventoryFile(array &$inventory, string $path, string $digest): void
{
    $inventory[$path] = $digest;
    for ($directory = dirname($path); $directory !== '.'; $directory = dirname($directory)) {
        $inventory[$directory] = null;
    }
}

function existingFileConflict(string $state): bool
{
    return in_array($state, ['missing', 'modified', 'unsafe', 'unavailable'], true);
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
        if (existingFileConflict($state)) {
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
    $inventory = $originalFiles = $entries = $legacyAdditions = [];
    foreach ($changes as $relative => $change) {
        $entry = existingSiteEntry($site, $relative);
        if ($change['operation'] === 'add' && $entry === 'absent') {
            $parent = stat(dirname($site . '/' . $relative));
            if ($parent === false) {
                throw new RuntimeException('Could not identify the owner of the addition directory: ' . $relative);
            }
            $legacyAdditions[$relative] = ['before' => null, 'after' => $change['after']];
            $entries[$relative] = $legacyAdditions[$relative] + ['mode' => 0644, 'uid' => $parent['uid'], 'gid' => $parent['gid']];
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
        addUpdateInventoryFile($inventory, $relative, $change['before']);
    }
    ksort($inventory, SORT_STRING);
    $receipt = existingCheckpointReceipt($stagingReceipt, $entries);
    $checkpoint = $target . '.checkpoint';
    clearstatcache(true, $checkpoint);
    if (!$create || file_exists($checkpoint) || is_link($checkpoint)) {
        // Checkpoints created for read-only inspection originally omitted addition metadata.
        if ($legacyAdditions !== [] && is_dir($checkpoint) && !is_link($checkpoint)) {
            $legacy = existingCheckpointReceipt($stagingReceipt, array_replace($entries, $legacyAdditions));
            if (readUpdateReceipt($checkpoint) === $legacy) {
                $receipt = $legacy;
            }
        }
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

// Preview and staging must classify exactly the same paths. Keep the preview
// outside the preflight report because that report is part of existing receipts.
function existingUpdatePlan(
    string $site,
    array $report,
    array $verifiedDigests,
    array $patchPaths,
    array $expected,
): array {
    $blockers = array_filter($report['files'], 'existingFileConflict');
    if ($report['config'] !== 'file') {
        $blockers['config.php'] = $report['config'];
    }
    $changes = [];
    foreach ($patchPaths as $relative) {
        if (isset($blockers[$relative])) {
            continue;
        }
        $change = existingFileChange($report['files'][$relative] ?? '', $verifiedDigests[$relative] ?? null, $expected[$relative]);
        if ($change === null) {
            continue;
        }
        $directory = dirname($relative);
        $parent = $directory === '.' ? $site : $site . '/' . $directory;
        if (realpath($parent) !== $parent || !is_dir($parent)) {
            $blockers[$relative] = 'invalid-parent';
            continue;
        }
        $changes[$relative] = $change;
    }
    ksort($blockers, SORT_STRING);
    ksort($changes, SORT_STRING);
    return [$blockers, $changes];
}

function existingUpdateSummary(array $report, array $blockers, array $changes): array
{
    $counts = array_count_values(array_column($changes, 'operation'));
    return [
        'format' => 1,
        'operation' => 'existing-site-file-plan',
        'original' => $report['original'],
        'expectedTreeSha256' => $report['expectedTreeSha256'],
        'config' => $report['config'],
        'notInspected' => $report['notInspected'],
        'counts' => ['blocked' => count($blockers), 'add' => $counts['add'] ?? 0, 'replace' => $counts['replace'] ?? 0],
        'blockers' => (object) $blockers,
        'changes' => (object) $changes,
    ];
}

function printExistingUpdatePlan(array $summary): void
{
    $json = integrationJson($summary);
    if (fwrite(STDOUT, $json) !== strlen($json) || !fflush(STDOUT)) {
        throw new RuntimeException('Could not write the complete update preview.');
    }
}

function stageExistingSite(
    string $site,
    string $name,
    string $mode,
    array $report,
    array $verifiedDigests,
    array $plan,
    string $archiveSite,
    array $changes,
): void {
    $payload = $inventory = [];
    foreach ($changes as $relative => $change) {
        $path = $archiveSite . '/' . $relative;
        $patch = $plan[$path];
        // Even when the verified archive already contains the target bytes, a
        // recognized earlier suite component can still need that target.
        $contents = $patch['contents'] ?? file_get_contents($path);
        if ($contents === false || hash('sha256', $contents) !== $change['after']) {
            throw new RuntimeException('Could not read the verified target bytes: ' . $relative);
        }
        $payload[$relative] = $contents;
        addUpdateInventoryFile($inventory, $relative, $change['after']);
    }
    ksort($inventory, SORT_STRING);
    $receipt = existingStageReceipt($site, $report, hash('sha256', integrationJson([$report, $verifiedDigests])), $changes);

    $create = $mode === '--stage-existing';
    $checkpoint = $mode === '--checkpoint-existing';
    $root = updateArtifactRoot($site, $create);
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

function readUpdateReceipt(string $artifact): string
{
    integrationDirectory($artifact, false);
    if (existingSiteEntry($artifact, 'integration.json') !== 'file') {
        throw new RuntimeException('An update artifact receipt is missing or unsafe.');
    }
    $receipt = file_get_contents($artifact . '/integration.json', length: 1048577);
    if ($receipt === false || strlen($receipt) > 1048576) {
        throw new RuntimeException('Could not read the bounded update artifact receipt.');
    }
    return $receipt;
}

function recoveryFileState(string $site, string $path, array $checkpoint, ?string $digest): string
{
    $parent = dirname($site . '/' . $path);
    if (realpath($parent) !== $parent || !is_dir($parent)) {
        return 'unexpected';
    }
    if ($checkpoint['before'] === null && existingSiteEntry($site, $path) === 'absent') {
        return 'before';
    }
    if ($digest === null || ($digest !== $checkpoint['before'] && $digest !== $checkpoint['after'])) {
        return 'unexpected';
    }
    if (isset($checkpoint['mode'])) {
        $metadata = stat($site . '/' . $path);
        if ($metadata === false || ($metadata['mode'] & 07777) !== $checkpoint['mode']
            || $metadata['uid'] !== $checkpoint['uid'] || $metadata['gid'] !== $checkpoint['gid']) {
            return 'metadata-conflict';
        }
    }
    return $digest === $checkpoint['before'] ? 'before' : 'after';
}

function verifyUpdateRecovery(
    string $site,
    string $target,
    array $report,
    array $verifiedDigests,
    array $original,
    array $expected,
    array $manifests,
): array {
    $checkpoint = $target . '.checkpoint';
    $stageReceipt = readUpdateReceipt($target);
    $backupReceipt = readUpdateReceipt($checkpoint);
    $stage = json_decode($stageReceipt, true, flags: JSON_THROW_ON_ERROR);
    $backup = json_decode($backupReceipt, true, flags: JSON_THROW_ON_ERROR);
    if (($stage['format'] ?? null) !== 1 || ($stage['operation'] ?? null) !== 'existing-site-file-staging'
        || ($stage['original'] ?? null) !== $report['original']
        || ($stage['expectedTreeSha256'] ?? null) !== $report['expectedTreeSha256']
        || ($stage['sourceIdentitySha256'] ?? null) !== updateSourceIdentity($site)
        || !is_string($stage['sourceSnapshotSha256'] ?? null)
        || preg_match('/\A[0-9a-f]{64}\z/', $stage['sourceSnapshotSha256']) !== 1) {
        throw new RuntimeException('The staged receipt does not match the source, archive or expected suite.');
    }
    if (($backup['format'] ?? null) !== 1 || ($backup['operation'] ?? null) !== 'existing-site-file-checkpoint'
        || ($backup['stagingReceiptSha256'] ?? null) !== hash('sha256', $stageReceipt)
        || !is_array($stage['changes'] ?? null) || !is_array($backup['files'] ?? null)
        || array_keys($stage['changes']) !== array_keys($backup['files'])) {
        throw new RuntimeException('The checkpoint receipt does not match the staged update.');
    }

    $managed = array_column($manifests, null, 'path');
    $payloadTree = $backupTree = $states = $normalizedChanges = $normalizedBackup = [];
    $baseline = $report;
    $beforeDigests = $verifiedDigests;
    foreach ($stage['changes'] as $path => $change) {
        $manifest = $managed[$path] ?? null;
        $entry = $backup['files'][$path];
        $stock = $original[$path] ?? null;
        $before = $change['before'] ?? null;
        $after = $change['after'] ?? null;
        $hasMetadata = isset($entry['mode']) || isset($entry['uid']) || isset($entry['gid']);
        $validMetadata = is_int($entry['mode'] ?? null) && $entry['mode'] >= 0 && $entry['mode'] <= 07777
            && is_int($entry['uid'] ?? null) && $entry['uid'] >= 0
            && is_int($entry['gid'] ?? null) && $entry['gid'] >= 0;
        $recognized = is_string($before) && ($before === $stock
            || isset($manifest['inputs'][$before]) || in_array($before, $manifest['replaceInputs'] ?? [], true));
        if ($manifest === null || !isset($report['files'][$path]) || !is_string($after)
            || $after !== $expected[$path] || $before === $after
            || !is_array($change) || !array_key_exists('before', $change)
            || !is_array($entry) || !array_key_exists('before', $entry)
            || $before !== $entry['before'] || $after !== ($entry['after'] ?? null)
            || !(($before === null && $stock === null && ($change['operation'] ?? null) === 'add'
                    && (!$hasMetadata || ($validMetadata && $entry['mode'] === 0644)))
                || ($recognized && ($change['operation'] ?? null) === 'replace' && $validMetadata))) {
            throw new RuntimeException('An update artifact lists a file change outside the verified patch plan.');
        }
        $normalizedChanges[$path] = ['operation' => $change['operation'], 'before' => $before, 'after' => $after];
        $normalizedBackup[$path] = ['before' => $before, 'after' => $after];
        if ($validMetadata) {
            $normalizedBackup[$path] += ['mode' => $entry['mode'], 'uid' => $entry['uid'], 'gid' => $entry['gid']];
        }
        addUpdateInventoryFile($payloadTree, $path, $after);
        if ($before === null) {
            $baseline['files'][$path] = 'suite-file-absent';
            unset($beforeDigests[$path]);
        } else {
            addUpdateInventoryFile($backupTree, $path, $before);
            $baseline['files'][$path] = $before === $stock ? 'original' : 'recognized-preimage';
            $beforeDigests[$path] = $before;
        }
        $states[$path] = recoveryFileState($site, $path, $entry, $verifiedDigests[$path] ?? null);
    }
    ksort($payloadTree, SORT_STRING);
    ksort($backupTree, SORT_STRING);
    ksort($normalizedChanges, SORT_STRING);
    ksort($normalizedBackup, SORT_STRING);
    $snapshot = $stage['sourceSnapshotSha256'];
    if ($stageReceipt !== existingStageReceipt($site, $report, $snapshot, $normalizedChanges)
        || $backupReceipt !== existingCheckpointReceipt($stageReceipt, $normalizedBackup)) {
        throw new RuntimeException('An update artifact receipt differs from the canonical format.');
    }
    verifyIntegratedTarget($target, $stageReceipt, $payloadTree, 'payload');
    verifyIntegratedTarget($checkpoint, $backupReceipt, $backupTree, 'originals');

    $baseline['counts'] = array_count_values($baseline['files']);
    ksort($baseline['counts'], SORT_STRING);
    ksort($beforeDigests, SORT_STRING);
    $baseline['conflicts'] = false; // A staging receipt requires a conflict-free source.
    $matches = hash('sha256', integrationJson([$baseline, $beforeDigests])) === $snapshot;
    if ($matches) {
        $complete = [];
        foreach ($managed as $path => $manifest) {
            $change = existingFileChange($baseline['files'][$path] ?? '', $beforeDigests[$path] ?? null, $expected[$path]);
            if ($change !== null) {
                $complete[$path] = $change;
            }
        }
        ksort($complete, SORT_STRING);
        if ($complete !== $normalizedChanges) {
            throw new RuntimeException('The staged file changes do not cover the verified starting state.');
        }
    }
    $counts = array_count_values($states);
    ksort($counts, SORT_STRING);
    $conflicts = !$matches || isset($counts['unexpected']) || isset($counts['metadata-conflict']);
    return [[
        'format' => 1,
        'operation' => 'existing-site-recovery-inspection',
        'stagingReceiptSha256' => hash('sha256', $stageReceipt),
        'checkpointReceiptSha256' => hash('sha256', $backupReceipt),
        'otherInspectedFilesMatch' => $matches,
        'conflicts' => $conflicts,
        'notInspected' => $report['notInspected'],
        'counts' => (object) $counts,
        'files' => (object) $states,
    ], $normalizedBackup];
}

function publishManagedUpdateFile(string $root, string $target, string $contents, array $metadata, bool $add): void
{
    $temporary = tempnam($root, '.fourcms-live-');
    if ($temporary === false || dirname($temporary) !== $root) {
        if ($temporary !== false) {
            unlink($temporary);
        }
        throw new RuntimeException('Could not create a private temporary file for the update.');
    }
    try {
        $stream = fopen($temporary, 'r+b');
        if ($stream === false) {
            throw new RuntimeException('Could not open the private update file.');
        }
        try {
            $current = fstat($stream);
            if ($current === false || fwrite($stream, $contents) !== strlen($contents)
                || ($current['uid'] !== $metadata['uid'] && !chown($temporary, $metadata['uid']))
                || ($current['gid'] !== $metadata['gid'] && !chgrp($temporary, $metadata['gid']))
                || !chmod($temporary, $metadata['mode']) || !fflush($stream) || !fsync($stream)) {
                throw new RuntimeException('Could not synchronize the managed file or preserve its metadata: ' . basename($target));
            }
            $saved = fstat($stream);
            if ($saved === false || ($saved['mode'] & 07777) !== $metadata['mode']
                || $saved['uid'] !== $metadata['uid'] || $saved['gid'] !== $metadata['gid']) {
                throw new RuntimeException('The staged file metadata does not match the requested state: ' . basename($target));
            }
        } finally {
            fclose($stream);
        }
        if (!($add ? link($temporary, $target) : rename($temporary, $target))) {
            throw new RuntimeException('Could not publish the managed file on the same filesystem: ' . basename($target));
        }
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
    syncUpdateDirectory(dirname($target));
    syncUpdateDirectory($root);
}

function verifyUpdateMounts(string $root, array $parents): void
{
    if ($parents === []) {
        return;
    }
    $probe = tempnam($root, '.fourcms-mount-');
    if ($probe === false || dirname($probe) !== $root) {
        if ($probe !== false) {
            unlink($probe);
        }
        throw new RuntimeException('Could not create an empty mount test file.');
    }
    try {
        // A hard link proves both paths share a mount. PHP rename may otherwise
        // copy on EXDEV even when both directories have the same device ID.
        foreach (array_keys($parents) as $parent) {
            $link = $parent . '/' . basename($probe);
            if (!link($probe, $link)) {
                throw new RuntimeException('The private staging directory and target must share the same writable mount.');
            }
            if (!unlink($link)) {
                throw new RuntimeException('Could not remove the empty target mount test file.');
            }
        }
    } finally {
        unlink($probe);
    }
}

function changeManagedFiles(string $site, string $root, string $artifact, array $states, array $entries, bool $activate): int
{
    $required = $activate ? 'before' : 'after';
    $rootStat = stat($root);
    if ($rootStat === false) {
        throw new RuntimeException('Could not identify the private update filesystem.');
    }
    $parents = $writingParents = [];
    foreach ($states as $path => $state) {
        if (!isset($entries[$path]['mode'])) {
            throw new RuntimeException('Use a new staging name and checkpoint with addition metadata before changing files.');
        }
        $parent = dirname($site . '/' . $path);
        $parents[$parent] = true;
        if ($state === $required) {
            $metadata = stat($parent);
            if ($metadata === false || $metadata['dev'] !== $rootStat['dev'] || !is_writable($parent)) {
                throw new RuntimeException('A target directory is not writable on the private update filesystem: ' . dirname($path));
            }
            if ($activate && $entries[$path]['before'] === null
                && ($metadata['uid'] !== $entries[$path]['uid'] || $metadata['gid'] !== $entries[$path]['gid'])) {
                throw new RuntimeException('The owner or group of an addition directory changed since the checkpoint: ' . dirname($path));
            }
            $writingParents[$parent] = true;
        }
    }
    verifyUpdateMounts($root, $writingParents);
    $changed = 0;
    foreach ($states as $path => $state) {
        if ($state !== $required) {
            continue;
        }
        $entry = $entries[$path];
        $destination = $site . '/' . $path;
        $additional = $entry['before'] === null;
        $desired = $entry[$activate ? 'after' : 'before'];
        $contents = null;
        if ($desired !== null) {
            $source = $activate ? $artifact . '/payload/' : $artifact . '.checkpoint/originals/';
            $contents = file_get_contents($source . $path);
            if ($contents === false || hash('sha256', $contents) !== $desired) {
                throw new RuntimeException('A verified input changed before the operation: ' . $path);
            }
        }
        clearstatcache(true);
        $digest = existingSiteEntry($site, $path) === 'file' ? hash_file('sha256', $destination) : false;
        if (recoveryFileState($site, $path, $entry, $digest === false ? null : $digest) !== $required) {
            throw new RuntimeException('The managed file changed before the operation: ' . $path);
        }
        if ($contents === null) {
            if (!unlink($destination)) {
                throw new RuntimeException('Could not remove the verified update addition: ' . $path);
            }
            syncUpdateDirectory(dirname($destination));
        } else {
            publishManagedUpdateFile($root, $destination, $contents, $entry, $additional);
        }
        $changed++;
    }
    // A repeat may find a file published by a run interrupted before its directory sync.
    foreach (array_keys($parents) as $parent) {
        syncUpdateDirectory($parent);
    }
    syncUpdateDirectory($root);
    return $changed;
}

function processUpdateRecovery(
    string $site,
    string $name,
    string $mode,
    array $original,
    array $expected,
    array $manifests,
    string $archiveDigest,
): bool {
    $root = updateArtifactRoot($site, false);
    $target = $root . '/' . $name;
    $inspect = $mode === '--inspect-recovery';
    $lock = fopen($root, 'r');
    try {
        if ($lock === false || !flock($lock, $inspect ? LOCK_SH : LOCK_EX)) {
            throw new RuntimeException('Could not lock the update staging directory.');
        }
        [$report, $digests] = existingSitePreflight($site, $original, $expected, $manifests, $archiveDigest);
        [$result, $entries] = verifyUpdateRecovery($site, $target, $report, $digests, $original, $expected, $manifests);
        if ($inspect || $result['conflicts']) {
            fwrite(STDOUT, integrationJson($result));
            return !$result['conflicts'];
        }
        $activate = $mode === '--activate-existing';
        try {
            $changed = changeManagedFiles($site, $root, $target, (array) $result['files'], $entries, $activate);
            clearstatcache(true);
            [$report, $digests] = existingSitePreflight($site, $original, $expected, $manifests, $archiveDigest);
            [$final] = verifyUpdateRecovery($site, $target, $report, $digests, $original, $expected, $manifests);
            if ($final['conflicts'] || array_diff((array) $final['files'], [$activate ? 'after' : 'before']) !== []) {
                throw new RuntimeException('The resulting managed file state did not verify.');
            }
        } catch (RuntimeException $exception) {
            throw new RuntimeException($exception->getMessage()
                . ' Use --inspect-recovery to check the resulting file state before retrying.', previous: $exception);
        }
        $final['operation'] = $activate ? 'existing-site-file-activation' : 'existing-site-file-rollback';
        $final['changed'] = $changed;
        fwrite(STDOUT, integrationJson($final));
        return true;
    } finally {
        if (is_resource($lock)) {
            fclose($lock);
        }
    }
}

final class IntegrationSourceFailure extends RuntimeException {}
final class IntegrationTargetExists extends RuntimeException {}

function integrate(string $archivePath, string $mode, ?string $name, ?string $sitePath, bool $newOnly = false): bool|array
{
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('Enable the PHP zip extension for staging.');
    }
    $github = $archivePath === '--from-github';
    $baseline = json_decode(file_get_contents(__DIR__ . '/baseline.json'), true, flags: JSON_THROW_ON_ERROR);
    $githubCommit = $github ? $baseline['gitCommit'] : null;
    try {
        $archive = $github ? downloadPinnedGithubArchive($githubCommit) : readVerifiedArchive($archivePath);
    } catch (RuntimeException $error) {
        throw new IntegrationSourceFailure($error->getMessage(), 0, $error);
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
            clearstatcache(true, $target);
            if ($newOnly && (file_exists($target) || is_link($target))) {
                throw new IntegrationTargetExists('The integration destination already exists.');
            }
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

        extractVerifiedArchive($archive, $stage, $githubCommit);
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
            if (in_array($mode, ['--inspect-recovery', '--activate-existing', '--rollback-existing'], true)) {
                return processUpdateRecovery($existing, $name, $mode, $original, $expected, $manifests, $archiveDigest);
            }
            [$report, $verifiedDigests] = existingSitePreflight($existing, $original, $expected, $manifests, $archiveDigest);
            if ($mode === '--inspect-existing') {
                fwrite(STDOUT, integrationJson($report));
                return !$report['conflicts'];
            }
            [$blockers, $changes] = existingUpdatePlan($existing, $report, $verifiedDigests, array_keys($patches), $expected);
            if ($mode === '--plan-existing') {
                return existingUpdateSummary($report, $blockers, $changes);
            }
            if ($report['conflicts'] || $blockers) {
                throw new RuntimeException('An update artifact requires a readable regular configuration file and a conflict-free existing-site preflight. See --plan-existing for blocked paths.');
            }
            stageExistingSite($existing, $name, $mode, $report, $verifiedDigests, $plan, $site, $changes);
            return true;
        }
        $receipt = integrationJson([
            'format' => 1,
            'distribution' => '4cms',
            'original' => $github
                ? ['product' => '4images', 'version' => '1.11', 'githubCommit' => $githubCommit,
                    'inventorySha256' => $baseline['inventorySha256']]
                : ['product' => '4images', 'version' => '1.11', 'sha256' => $archiveDigest],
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
        // All integration writers hold the same lock in this private, owner-managed parent.
        clearstatcache(true, $target);
        if (file_exists($target) || is_link($target) || !rename($stage, $target)) {
            throw new RuntimeException('Could not publish the integration at the requested destination.');
        }
        $stage = null;
        if (!$newOnly) {
            fwrite(STDOUT, "Integrated 4images and 4cms: $target/site\n");
        }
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

if (defined('FOURCMS_BROWSER_INTEGRATION')) {
    return;
}

$mode = $argv[2] ?? '';
$namedExistingMode = in_array($mode, [
    '--stage-existing', '--verify-existing', '--checkpoint-existing', '--verify-checkpoint', '--inspect-recovery',
    '--activate-existing', '--rollback-existing',
], true);
$previewMode = in_array($mode, ['--inspect-existing', '--plan-existing'], true);
$sitePath = $previewMode || $namedExistingMode ? ($argv[3] ?? null) : null;
$name = $namedExistingMode ? ($argv[4] ?? '') : ($argv[3] ?? '');
$namedMode = in_array($mode, ['--apply', '--verify'], true);
$validName = preg_match('/\A[a-z0-9][a-z0-9_-]{0,62}\z/', $name) === 1;
if ((($argv[1] ?? null) === '--from-github' && $sitePath !== null)
    || !(($argc === 3 && $mode === '--plan')
    || ($argc === 4 && $previewMode && $sitePath !== '')
    || ($argc === 4 && $namedMode && $validName)
    || ($argc === 5 && $namedExistingMode && $sitePath !== '' && $validName))) {
    fwrite(STDERR, "Usage: php dev/integrate.php ORIGINAL.zip|--from-github (--plan | --apply NAME | --verify NAME | --inspect-existing SITE_DIRECTORY | --plan-existing SITE_DIRECTORY | --stage-existing SITE_DIRECTORY NAME | --verify-existing SITE_DIRECTORY NAME | --checkpoint-existing SITE_DIRECTORY NAME | --verify-checkpoint SITE_DIRECTORY NAME | --inspect-recovery SITE_DIRECTORY NAME | --activate-existing SITE_DIRECTORY NAME | --rollback-existing SITE_DIRECTORY NAME)\n");
    exit(2);
}

try {
    $result = integrate($argv[1], $mode, $name, $sitePath);
    if (is_array($result)) {
        printExistingUpdatePlan($result);
        exit($result['counts']['blocked'] ? 1 : 0);
    }
    exit($result ? 0 : 1);
} catch (RuntimeException | JsonException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
