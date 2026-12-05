<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-image-storage.php';

function fourcmsIndexStorageTransactional(array $tables): bool
{
    $params = implode(', ', array_fill(0, count($tables), '?'));
    $engines = fourcmsContentQuery('SELECT ENGINE FROM information_schema.TABLES'
        . " WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($params)", $tables)->fetch_all(MYSQLI_NUM);
    return count($engines) === count($tables)
        && array_filter($engines, static fn (array $engine): bool => $engine[0] !== 'InnoDB') === [];
}

// Call inside a transaction, or with the two index tables locked for writing.
function fourcmsIndexStorageReplace(array $row, bool $transactional): void
{
    $id = (int) $row['image_id'];
    $matches = $transactional ? [] : fourcmsCategoryRowsFor(WORDMATCH_TABLE, 'image_id', [$id]);
    $wordIds = array_unique(array_column($matches, 'word_id'));
    $words = $transactional ? [] : fourcmsCategoryRowsFor(WORDLIST_TABLE, 'word_id', $wordIds);
    $wordUpper = $transactional ? 0 : (int) fourcmsContentQuery('SELECT MAX(word_id) FROM ' . WORDLIST_TABLE)->fetch_row()[0];
    if (!fourcmsImageEditIndex($id, $row, managedWrite: true)) {
        if (!$transactional) {
            fourcmsContentQuery('DELETE FROM ' . WORDMATCH_TABLE . ' WHERE image_id = ?', [$id]);
            fourcmsContentQuery('DELETE FROM ' . WORDLIST_TABLE
                . ' WHERE word_id > ? AND word_id NOT IN (SELECT word_id FROM ' . WORDMATCH_TABLE . ')', [$wordUpper]);
            if (!fourcmsCategoryRestoreRows([
                [WORDMATCH_TABLE, 'image_id', [$id], $matches],
                [WORDLIST_TABLE, 'word_id', $wordIds, $words],
            ])) {
                throw new RuntimeException('An image index could not be restored.');
            }
        }
        throw new RuntimeException('An image could not be indexed.');
    }
}
