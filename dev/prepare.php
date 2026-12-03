<?php

declare(strict_types=1);

function removeStagingDirectory(string $path): void
{
    foreach (new FilesystemIterator($path) as $entry) {
        if ($entry->isDir() && !$entry->isLink()) {
            removeStagingDirectory($entry->getPathname());
        } else {
            unlink($entry->getPathname());
        }
    }

    rmdir($path);
}

function readVerifiedArchive(string $archivePath): string
{
    $baseline = json_decode(file_get_contents(__DIR__ . '/baseline.json'), true, flags: JSON_THROW_ON_ERROR);
    if (!is_file($archivePath) || !is_readable($archivePath)) {
        throw new RuntimeException('Provide the path to a readable local 4images 1.11 ZIP.');
    }

    $archive = file_get_contents($archivePath, length: $baseline['archiveBytes'] + 1);
    if ($archive === false || strlen($archive) !== $baseline['archiveBytes']
        || hash('sha256', $archive) !== $baseline['archiveSha256']) {
        throw new RuntimeException('The ZIP does not match the supported 4images 1.11 archive.');
    }
    return $archive;
}

function downloadPinnedGithubArchive(string $commit): string
{
    if (preg_match('/\A[0-9a-f]{40}\z/', $commit) !== 1) {
        throw new RuntimeException('The pinned GitHub commit is invalid.');
    }
    if (!extension_loaded('curl')) {
        throw new RuntimeException('Enable the PHP cURL extension for GitHub downloads, or use the original local ZIP.');
    }
    $remote = curl_init('https://codeload.github.com/4images/4images/zip/' . $commit);
    if ($remote === false) {
        throw new RuntimeException('Could not open the GitHub download client.');
    }
    $limit = 2 * 1024 * 1024;
    $contents = '';
    $configured = curl_setopt_array($remote, [
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT => '4cms-integrator',
        CURLOPT_HTTPHEADER => ['Accept: application/zip'],
        CURLOPT_WRITEFUNCTION => static function (CurlHandle $client, string $chunk) use (&$contents, $limit): int {
            $size = strlen($chunk);
            if (strlen($contents) + $size > $limit) {
                return 0;
            }
            $contents .= $chunk;
            return $size;
        },
    ]);
    if (!$configured || curl_exec($remote) === false
        || curl_getinfo($remote, CURLINFO_RESPONSE_CODE) !== 200 || $contents === '') {
        throw new RuntimeException('Could not fetch the pinned 4images archive from GitHub. Use the original local ZIP if GitHub is unavailable.');
    }
    return $contents;
}

function validateArchiveEntries(ZipArchive $zip, string $prefix, bool $checkContent): void
{
    $baseline = json_decode(file_get_contents(__DIR__ . '/baseline.json'), true, flags: JSON_THROW_ON_ERROR);
    if ($checkContent && $zip->numFiles !== $baseline['archiveEntries']) {
        throw new RuntimeException('The GitHub ZIP does not have the expected entry count.');
    }
    $files = 0;
    $bytes = 0;
    $seen = $inventory = [];
    for ($index = 0; $index < $zip->numFiles; $index++) {
        $entry = $zip->statIndex($index);
        if ($entry === false || !str_starts_with($entry['name'], $prefix)
            || preg_match('~[[:cntrl:]\\\\:]~', $entry['name'])) {
            throw new RuntimeException('Unexpected path in the verified ZIP.');
        }
        $directory = str_ends_with($entry['name'], '/');
        $path = $directory ? substr($entry['name'], 0, -1) : $entry['name'];
        if (isset($seen[$path]) || array_intersect(['', '.', '..'], explode('/', $path)) !== []) {
            throw new RuntimeException('Ambiguous path in the verified ZIP.');
        }
        $seen[$path] = [$entry['name'], $directory, $index, $entry['size']];
        if (!$zip->getExternalAttributesIndex($index, $system, $attributes)
            || ($checkContent && $system !== ZipArchive::OPSYS_UNIX
                && ($system !== ZipArchive::OPSYS_DOS || $attributes !== ($directory ? 0x10 : 0)))
            || ($system === ZipArchive::OPSYS_UNIX
                && (($attributes >> 16) & 0170000) !== ($directory ? 0040000 : 0100000))) {
            throw new RuntimeException('Unsupported entry type in the verified ZIP.');
        }
        if ($entry['size'] < 0 || ($checkContent && $directory && $entry['size'] !== 0)) {
            throw new RuntimeException('Unexpected entry size in the verified ZIP.');
        }
        if (!$directory) {
            $files++;
            $bytes += $entry['size'];
            if ($files > $baseline['fileCount'] || $bytes > $baseline['extractedBytes']) {
                throw new RuntimeException('Unexpected contents in the verified ZIP.');
            }
        }
    }

    if ($files !== $baseline['fileCount'] || $bytes !== $baseline['extractedBytes']) {
        throw new RuntimeException('Unexpected contents in the verified ZIP.');
    }
    if ($checkContent) {
        foreach ($seen as [$name, $directory, $index, $size]) {
            $digest = '';
            if (!$directory) {
                $stream = $zip->getStreamIndex($index);
                if ($stream === false) {
                    throw new RuntimeException('Could not verify an entry in the GitHub ZIP.');
                }
                try {
                    $hash = hash_init('sha256');
                    $read = hash_update_stream($hash, $stream, $size + 1);
                    if ($read !== $size) {
                        throw new RuntimeException('A GitHub ZIP entry differs from its declared size.');
                    }
                    $digest = hash_final($hash);
                } finally {
                    fclose($stream);
                }
            }
            $inventory[substr($name, strlen($prefix))] = $digest;
        }
        ksort($inventory, SORT_STRING);
        $hash = hash_init('sha256');
        foreach ($inventory as $path => $digest) {
            hash_update($hash, $path . "\0" . $digest . "\n");
        }
        if (hash_final($hash) !== $baseline['inventorySha256']) {
            throw new RuntimeException('The GitHub ZIP file inventory does not match the verified 4images 1.11 original.');
        }
    }
}

function extractVerifiedArchive(string $archive, string $stage, ?string $githubCommit = null): void
{
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('Enable the PHP zip extension for staging.');
    }

    // Work on the exact bytes read from the local ZIP or the pinned download.
    $snapshot = $stage . '/original.zip';
    if (file_put_contents($snapshot, $archive) !== strlen($archive)) {
        throw new RuntimeException('Could not stage the verified ZIP.');
    }
    $zip = new ZipArchive();
    if ($zip->open($snapshot, ZipArchive::CHECKCONS | ZipArchive::RDONLY) !== true) {
        throw new RuntimeException('Could not open the staged ZIP.');
    }
    $directory = $githubCommit === null ? '4images' : '4images-' . $githubCommit;
    try {
        validateArchiveEntries($zip, $directory . '/', $githubCommit !== null);
        if (!$zip->extractTo($stage)) {
            throw new RuntimeException('Could not extract the staged ZIP.');
        }
    } finally {
        $zip->close();
    }
    if (!unlink($snapshot)) {
        throw new RuntimeException('Could not remove the archive snapshot.');
    }
    if ($githubCommit !== null && !rename($stage . '/' . $directory, $stage . '/4images')) {
        throw new RuntimeException('Could not normalize the verified GitHub archive directory.');
    }
}

function prepare(string $archivePath, bool $verifyOnly): void
{
    $archive = readVerifiedArchive($archivePath);
    if ($verifyOnly) {
        fwrite(STDOUT, "Verified 4images 1.11 ZIP.\n");
        return;
    }
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('Enable the PHP zip extension for staging.');
    }
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('Enable the PHP zip extension for staging.');
    }

    $local = dirname(__DIR__) . '/.local';
    if (is_link($local) || (!is_dir($local) && !mkdir($local, 0700) && !is_dir($local))) {
        throw new RuntimeException('Could not open a private .local directory.');
    }

    $lockPath = $local . '/prepare.lock';
    if (is_link($lockPath) || (file_exists($lockPath) && !is_file($lockPath))) {
        throw new RuntimeException('The preparation lock must be a regular file.');
    }
    $lock = fopen($lockPath, 'c');
    if ($lock === false || !flock($lock, LOCK_EX)) {
        throw new RuntimeException('Could not acquire the preparation lock.');
    }

    try {
        $site = $local . '/site';
        if (file_exists($site) || is_link($site)) {
            throw new RuntimeException('The local site already exists. Its files were preserved.');
        }

        $stage = $local . '/prepare-' . bin2hex(random_bytes(12));
        if (!mkdir($stage, 0700)) {
            throw new RuntimeException('Could not create the staging directory.');
        }
        try {
            extractVerifiedArchive($archive, $stage);

            $env = $local . '/compose.env';
            if (is_link($env) || (file_exists($env) && !is_file($env))) {
                throw new RuntimeException('The local Compose environment path is not a regular file.');
            }
            if (!file_exists($env)) {
                $credentials = "MARIADB_DATABASE=fourcms\nMARIADB_USER=fourcms\n"
                    . 'MARIADB_PASSWORD=' . bin2hex(random_bytes(24)) . "\n"
                    . 'MARIADB_ROOT_PASSWORD=' . bin2hex(random_bytes(24)) . "\n";
                $stagedEnv = $stage . '/compose.env';
                if (file_put_contents($stagedEnv, $credentials) !== strlen($credentials)
                    || !chmod($stagedEnv, 0600) || !rename($stagedEnv, $env)) {
                    throw new RuntimeException('Could not write the private Compose environment file.');
                }
            } else {
                $credentials = file_get_contents($env, length: 256);
                $mode = fileperms($env);
                $pattern = '/\AMARIADB_DATABASE=fourcms\nMARIADB_USER=fourcms\n'
                    . 'MARIADB_PASSWORD=[a-f0-9]{48}\nMARIADB_ROOT_PASSWORD=[a-f0-9]{48}\n\z/';
                if ($credentials === false || $mode === false || ($mode & 0077) !== 0
                    || !preg_match($pattern, $credentials)) {
                    throw new RuntimeException('The existing Compose credentials do not match the private local format.');
                }
            }
            if (!rename($stage . '/4images', $site)) {
                throw new RuntimeException('Could not activate the local baseline.');
            }
        } finally {
            removeStagingDirectory($stage);
        }
    } finally {
        fclose($lock);
    }

    fwrite(STDOUT, "Prepared the local 4images baseline and Compose credentials.\n");
}

if (PHP_SAPI !== 'cli' && !defined('FOURCMS_BROWSER_INTEGRATION')) {
    http_response_code(404);
    exit;
}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    return;
}

if ($argc < 2 || $argc > 3 || ($argc === 3 && $argv[2] !== '--verify')) {
    fwrite(STDERR, "Usage: php dev/prepare.php ORIGINAL.zip [--verify]\n");
    exit(2);
}

try {
    prepare($argv[1], $argc === 3);
} catch (RuntimeException | JsonException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
