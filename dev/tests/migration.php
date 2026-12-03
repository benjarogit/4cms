<?php

declare(strict_types=1);

require '/fourcms/001-utf8mb4.php';

use function Fourcms\Migration001\stage;
use function Fourcms\Migration001\tables;

$db = new mysqli('127.0.0.1', 'migration', getenv('FOURCMS_MIGRATION_PASSWORD'));
$mode = getenv('FOURCMS_MIGRATION_CASE');
$expectation = match ($mode) {
    'locked' => 'The migration target is already locked.',
    'case-mismatch' => 'Use the exact names of both existing fixture databases.',
    'email-collision' => 'Collation conflict in users.user_email.',
    'collision' => 'Collation conflict in users.user_name.',
    'occupied' => 'The migration target must be an empty dedicated database.',
    'drift' => 'Column or index mismatch in gallery_users.',
    'copy' => null,
};
$source = match ($mode) {
    'case-mismatch' => 'RESTORED_SNAPSHOT',
    'email-collision' => 'conflicting_email_snapshot',
    'collision' => 'conflicting_snapshot',
    'drift' => 'drifted_snapshot',
    default => 'restored_snapshot',
};
$target = match ($mode) {
    'collision', 'email-collision' => 'blocked_candidate',
    'drift' => 'drift_candidate',
    default => 'candidate',
};
if ($mode === 'locked') {
    $holder = new mysqli('127.0.0.1', 'migration', getenv('FOURCMS_MIGRATION_PASSWORD'));
    $lock = hash('sha256', '4cms:migration:' . $target);
    if ((int) $holder->execute_query('SELECT GET_LOCK(?, 0)', [$lock])->fetch_row()[0] !== 1) {
        throw new RuntimeException('Could not establish the concurrent fixture lock.');
    }
}
try {
    $counts = stage($db, $source, $target, 'gallery_', '/fourcms/fresh.sql');
} catch (RuntimeException $error) {
    if ($expectation === null || !str_starts_with($error->getMessage(), $expectation)) {
        throw $error;
    }
    if (in_array($mode, ['locked', 'case-mismatch', 'collision', 'email-collision'], true) && tables($db, $target) !== []) {
        throw new RuntimeException('A rejected collation conflict changed the target.');
    }
    if ($mode === 'drift' && (int) $db->query('SELECT COUNT(*) FROM drift_candidate.gallery_users')->fetch_row()[0] !== 0) {
        throw new RuntimeException('An incompatible source was copied.');
    }
    echo "$mode preflight passed.\n";
    exit;
}
if ($expectation !== null || count($counts) !== 15 || min($counts) < 1) {
    throw new RuntimeException('The migration did not produce the expected fixture counts.');
}
printf("PHP %s: migrated and verified %d rows across %d tables.\n", PHP_VERSION, array_sum($counts), count($counts));
