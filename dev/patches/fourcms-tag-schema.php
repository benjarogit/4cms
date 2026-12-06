<?php

declare(strict_types=1);

namespace Fourcms\TagSchema;

use mysqli;
use RuntimeException;
use Throwable;

const STATE_KEY = 'fourcms_tag_schema_002';
const LINK_TABLES = ['images' => 'fourcms_image_tags', 'images_temp' => 'fourcms_pending_image_tags'];

function table(string $prefix, string $suffix): string
{
    if (!preg_match('/\A[A-Za-z0-9_]{1,53}\z/', $prefix) || !preg_match('/\A[a-z0-9_]{1,26}\z/', $suffix)) {
        throw new RuntimeException('Invalid tag schema identifier.');
    }
    // A long legacy prefix still identifies its own independent set of suite tables.
    return strlen($prefix . $suffix) <= 64 ? $prefix . $suffix : 'fc' . substr(hash('sha256', $prefix), 0, 34) . '_' . $suffix;
}

function definitions(string $prefix): array
{
    $tags = table($prefix, 'fourcms_tags');
    $definitions = [$tags => 'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
        name_hash BINARY(32) NOT NULL, main_tag_id BIGINT UNSIGNED DEFAULT NULL,
        PRIMARY KEY (id), UNIQUE KEY name_hash (name_hash), KEY main_tag_id (main_tag_id)'];
    foreach (LINK_TABLES as $source => $suffix) {
        $media = table($prefix, $source);
        $mediaConstraint = table($prefix, 'fc002_' . $source . '_media');
        $tagConstraint = table($prefix, 'fc002_' . $source . '_tag');
        $definitions[table($prefix, $suffix)] = "image_id INT UNSIGNED NOT NULL, tag_id BIGINT UNSIGNED NOT NULL,
            position INT UNSIGNED NOT NULL, PRIMARY KEY (image_id,tag_id), UNIQUE KEY image_position (image_id,position),
            KEY tag_image (tag_id,image_id), CONSTRAINT `$mediaConstraint` FOREIGN KEY (image_id) REFERENCES `$media` (image_id) ON UPDATE CASCADE ON DELETE CASCADE,
            CONSTRAINT `$tagConstraint` FOREIGN KEY (tag_id) REFERENCES `$tags` (id) ON DELETE CASCADE";
    }
    return $definitions;
}

function triggers(string $prefix): array
{
    $tags = table($prefix, 'fourcms_tags');
    $definitions = [];
    foreach (LINK_TABLES as $source => $suffix) {
        $media = table($prefix, $source);
        $links = table($prefix, $suffix);
        $sync = "SET remaining = REPLACE(REPLACE(NEW.image_keywords, CHAR(13), ','), CHAR(10), ',');
            WHILE OCTET_LENGTH(remaining) > 0 DO
                SET comma_at = LOCATE(',', remaining);
                SET label = REGEXP_REPLACE(IF(comma_at = 0, remaining, LEFT(remaining, comma_at - 1)), '^[[:space:]]+|[[:space:]]+$', '');
                SET remaining = IF(comma_at = 0, '', SUBSTRING(remaining, comma_at + 1));
                IF OCTET_LENGTH(label) > 0 THEN
                    SET digest = UNHEX(SHA2(BINARY label, 256));
                    INSERT INTO `$tags` (name, name_hash) VALUES (label, digest) ON DUPLICATE KEY UPDATE id=id;
                    SELECT id, name INTO tag_key, stored_label FROM `$tags` WHERE name_hash = digest FOR UPDATE;
                    IF BINARY stored_label <> BINARY label THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '4cms tag identity conflict';
                    END IF;
                    IF NOT EXISTS (SELECT 1 FROM `$links` WHERE image_id = NEW.image_id AND tag_id = tag_key) THEN
                        INSERT INTO `$links` (image_id, tag_id, position) VALUES (NEW.image_id, tag_key, ordinal);
                        SET ordinal = ordinal + 1;
                    END IF;
                END IF;
            END WHILE;";
        $declarations = 'DECLARE remaining TEXT CHARACTER SET utf8mb4;
            DECLARE label TEXT CHARACTER SET utf8mb4;
            DECLARE stored_label TEXT CHARACTER SET utf8mb4;
            DECLARE digest BINARY(32);
            DECLARE comma_at, ordinal INT DEFAULT 0;
            DECLARE tag_key BIGINT UNSIGNED;';
        foreach (['INSERT' => 'ai', 'UPDATE' => 'au'] as $event => $short) {
            $name = table($prefix, 'fc002_' . $source . '_' . $short);
            $body = $event === 'INSERT' ? $sync : "IF NOT (BINARY OLD.image_keywords <=> BINARY NEW.image_keywords)
                OR COALESCE(@fourcms_backfill_tags_002, 0) = 1 THEN
                DELETE FROM `$links` WHERE image_id = NEW.image_id;
                $sync
            END IF;";
            $definitions[$name] = [$media, $event, "BEGIN\n$declarations\n$body\nEND"];
        }
    }
    return $definitions;
}

function sourceEngines(mysqli $db, string $prefix): array
{
    $engines = [];
    foreach (['settings','images','images_temp','wordlist','wordmatch'] as $suffix) {
        $name = table($prefix, $suffix);
        $row = $db->execute_query('SELECT ENGINE, TABLE_COLLATION FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE() AND BINARY TABLE_NAME = BINARY ?', [$name])->fetch_row();
        if ($row && $row[1] === 'utf8mb3_general_ci') {
            throw new RuntimeException("Migration 002 requires the verified utf8mb4 schema. Review migration 001 on a restored copy first ($name).");
        }
        if (!$row || $row[1] !== 'utf8mb4_unicode_520_ci' || !in_array($row[0], ['InnoDB', 'MyISAM'], true)) {
            throw new RuntimeException("Unsupported 4cms source table: $name");
        }
        $engines[$suffix] = $row[0];
    }
    return $engines;
}

/** Validate each association key before trusting an interrupted or completed migration. */
function hasSynonyms(mysqli $db, string $tags): bool
{
    return (bool) $db->execute_query("SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND BINARY TABLE_NAME = BINARY ? AND COLUMN_NAME = 'main_tag_id'",
        [$tags])->fetch_column();
}

function verifyStorage(mysqli $db, string $prefix): void
{
    $tags = table($prefix, 'fourcms_tags');
    foreach ([$tags => null, table($prefix, LINK_TABLES['images']) => 'images',
            table($prefix, LINK_TABLES['images_temp']) => 'images_temp'] as $name => $source) {
        $columns = $db->execute_query("SELECT COLUMN_NAME, COLUMN_TYPE, COLLATION_NAME, IS_NULLABLE, EXTRA
            FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND BINARY TABLE_NAME = BINARY ?
            ORDER BY ORDINAL_POSITION", [$name])->fetch_all(MYSQLI_NUM);
        foreach ($columns as &$column) {
            $column[1] = preg_replace('/(bigint|int)\([0-9]+\)/', '$1', $column[1]);
        }
        unset($column);
        $expected = $source === null ? [
            ['id','bigint unsigned',null,'NO','auto_increment'], ['name','text','utf8mb4_bin','NO',''],
            ['name_hash','binary(32)',null,'NO',''],
        ] : [
            ['image_id','int unsigned',null,'NO',''], ['tag_id','bigint unsigned',null,'NO',''],
            ['position','int unsigned',null,'NO',''],
        ];
        $keys = $db->execute_query('SELECT INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX), MAX(NON_UNIQUE)
            FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND BINARY TABLE_NAME=BINARY ?
            GROUP BY INDEX_NAME ORDER BY BINARY INDEX_NAME', [$name])->fetch_all(MYSQLI_NUM);
        $expectedKeys = $source === null ? [['PRIMARY','id',0], ['name_hash','name_hash',0]] :
            [['PRIMARY','image_id,tag_id',0], ['image_position','image_id,position',0], ['tag_image','tag_id,image_id',1]];
        if ($source === null && hasSynonyms($db, $tags)) {
            $expected[] = ['main_tag_id','bigint unsigned',null,'YES',''];
            array_splice($expectedKeys, 1, 0, [['main_tag_id','main_tag_id',1]]);
        }
        $refs = $db->execute_query('SELECT k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.UPDATE_RULE,r.DELETE_RULE
            FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r
            ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME
            WHERE k.TABLE_SCHEMA=DATABASE() AND BINARY k.TABLE_NAME=BINARY ? ORDER BY k.COLUMN_NAME', [$name])->fetch_all(MYSQLI_NUM);
        $expectedRefs = $source === null ? [] : [['image_id', table($prefix, $source),'image_id','CASCADE','CASCADE'],
            ['tag_id',$tags,'id','RESTRICT','CASCADE']];
        if ($columns !== $expected || $keys !== $expectedKeys || $refs !== $expectedRefs) {
            throw new RuntimeException("Unexpected migrated tag definition: $name");
        }
    }
}

function triggerMetadata(mysqli $db, string $name): ?array
{
    return $db->execute_query('SELECT EVENT_OBJECT_TABLE, EVENT_MANIPULATION, ACTION_STATEMENT, ACTION_TIMING
        FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND BINARY TRIGGER_NAME = BINARY ?', [$name])->fetch_row();
}

/** Restore names are unique in the database while the retired tables still exist. */
function installedTrigger(mysqli $db, string $canonical, int $slot, array $expected, bool $ready): bool
{
    [$media, $event, $body] = $expected;
    $canonicalMetadata = triggerMetadata($db, $canonical);
    $active = $canonicalMetadata === [...$expected, 'AFTER'];
    // A previous canonical trigger can remain attached to its retired table
    // while the recovery backup is written or the administrator retries cleanup.
    if ($canonicalMetadata !== null && !$active && (!$ready
        || !preg_match('/\Afourcms_previous_[a-f0-9]{24}_[0-9]+\z/', $canonicalMetadata[0])
        || array_slice($canonicalMetadata, 1) !== [$event, $body, 'AFTER'])) {
        throw new RuntimeException("Conflicting tag trigger: $canonical");
    }
    if ($ready) {
        $rows = $db->execute_query('SELECT TRIGGER_NAME, EVENT_MANIPULATION, ACTION_STATEMENT, ACTION_TIMING
            FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND BINARY EVENT_OBJECT_TABLE=BINARY ?',
            [$media])->fetch_all(MYSQLI_NUM);
        foreach ($rows as [$alias, $actualEvent, $actualBody, $timing]) {
            if (!preg_match('/\Afc002r_[a-f0-9]{24}_' . $slot . '\z/', $alias)) {
                continue;
            }
            if ($active || [$actualEvent, $actualBody, $timing] !== [$event, $body, 'AFTER']) {
                throw new RuntimeException("Conflicting tag trigger: $alias");
            }
            $active = true;
        }
    }
    return $active;
}

function install(mysqli $db, string $prefix, bool $checkOnly = false): void
{
    $db->set_charset('utf8mb4');
    $settings = table($prefix, 'settings');
    $lock = hash('sha256', '4cms:tags:002:' . $db->query('SELECT DATABASE()')->fetch_column() . ':' . $prefix);
    if ((int) $db->execute_query('SELECT GET_LOCK(?, 0)', [$lock])->fetch_column() !== 1) {
        throw new RuntimeException('Another tag migration is running.');
    }
    try {
        $engines = sourceEngines($db, $prefix);
        $state = $db->execute_query("SELECT setting_value FROM `$settings` WHERE setting_name=?", [STATE_KEY])->fetch_column();
        $tables = definitions($prefix);
        $triggers = triggers($prefix);
        foreach (array_keys(LINK_TABLES) as $source) {
            $name = table($prefix, $source);
            $columns = $db->execute_query("SELECT COLUMN_NAME,COLUMN_TYPE,CHARACTER_SET_NAME
                FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND BINARY TABLE_NAME=BINARY ?
                AND COLUMN_NAME IN ('image_id','image_keywords') ORDER BY COLUMN_NAME", [$name])->fetch_all(MYSQLI_NUM);
            if (count($columns) !== 2 || !preg_match('/\Aint(?:\([0-9]+\))? unsigned\z/', $columns[0][1])
                || $columns[1] !== ['image_keywords','text','utf8mb4']) {
                throw new RuntimeException("Unsupported image columns: $name");
            }
            // Backfill issues no-op UPDATEs. Unknown trigger side effects must be reviewed before running it.
            $found = $db->execute_query('SELECT TRIGGER_NAME FROM information_schema.TRIGGERS
                WHERE TRIGGER_SCHEMA=DATABASE() AND BINARY EVENT_OBJECT_TABLE=BINARY ?', [$name])->fetch_all(MYSQLI_NUM);
            foreach ($found as [$trigger]) {
                if (!isset($triggers[$trigger]) && $state !== 'ready') {
                    throw new RuntimeException("Review existing image triggers before migrating: $name");
                }
            }
        }
        $existing = [];
        foreach ($tables as $name => $definition) {
            $row = $db->execute_query('SELECT ENGINE, TABLE_COMMENT FROM information_schema.TABLES
                WHERE TABLE_SCHEMA=DATABASE() AND BINARY TABLE_NAME=BINARY ?', [$name])->fetch_row();
            if ($row && ($state === false || $row !== ['InnoDB','4cms tag schema 002'])) {
                throw new RuntimeException("Conflicting tag table: $name");
            }
            $existing[$name] = (bool) $row;
        }
        $active = [];
        foreach (array_keys($triggers) as $slot => $name) {
            $active[$name] = installedTrigger($db, $name, $slot, $triggers[$name], $state === 'ready');
            if ($active[$name] && $state === false) {
                throw new RuntimeException("Conflicting tag trigger: $name");
            }
        }
        if ($state === false) {
            $state = 'init';
            if (!$checkOnly) {
                if ($engines['settings'] === 'MyISAM') {
                    // A restart between the engine change and journal insertion is safe.
                    $db->query("ALTER TABLE `$settings` ENGINE=InnoDB");
                    $engines['settings'] = 'InnoDB';
                }
                $db->execute_query("INSERT INTO `$settings` (setting_name,setting_value) VALUES (?,?)", [STATE_KEY,$state]);
            }
        }
        if ($state !== 'init' && $state !== 'ready' && !preg_match('/\A(images|images_temp):(-1|[0-9]{1,10})\z/', $state)) {
            throw new RuntimeException('Unknown tag migration state.');
        }
        foreach ($engines as $suffix => $engine) {
            if ($engine !== 'InnoDB') {
                if ($state !== 'init') {
                    throw new RuntimeException('The tag storage engine changed after migration.');
                }
                $name = table($prefix, $suffix);
                if (!$checkOnly) {
                    $db->query("ALTER TABLE `$name` ENGINE=InnoDB");
                }
            }
        }
        foreach ($tables as $name => $definition) {
            if (!$existing[$name]) {
                if ($state !== 'init') {
                    throw new RuntimeException("Missing migrated tag table: $name");
                }
                if (!$checkOnly) {
                    $db->query("CREATE TABLE `$name` ($definition) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                        COLLATE=utf8mb4_unicode_520_ci COMMENT='4cms tag schema 002'");
                }
            }
        }
        if (!$checkOnly || !in_array(false, $existing, true)) {
            verifyStorage($db, $prefix);
        }
        $catalogue = table($prefix, 'fourcms_tags');
        if (!$checkOnly && !hasSynonyms($db, $catalogue)) {
            $db->query("ALTER TABLE `$catalogue` ADD COLUMN main_tag_id BIGINT UNSIGNED DEFAULT NULL,
                ADD KEY main_tag_id (main_tag_id)");
            verifyStorage($db, $prefix);
        }
        foreach ($triggers as $name => [$media, $event, $body]) {
            if (!$active[$name]) {
                if ($state !== 'init') {
                    throw new RuntimeException("Missing migrated tag trigger: $name");
                }
                if (!$checkOnly) {
                    $db->query("CREATE TRIGGER `$name` AFTER $event ON `$media` FOR EACH ROW $body");
                }
            }
        }
        if (!$checkOnly && $state !== 'ready') {
            backfill($db, $prefix, $settings, $state);
        }
    } finally {
        $db->execute_query('DO RELEASE_LOCK(?)', [$lock]);
    }
}

function backfill(mysqli $db, string $prefix, string $settings, string $state): void
{
    [$source,$cursor] = $state === 'init' ? ['images',-1] : explode(':', $state);
    $previousFlag = $db->query('SELECT @fourcms_backfill_tags_002')->fetch_column();
    $db->query('SET @fourcms_backfill_tags_002 = 1');
    try {
        while ($state !== 'ready') {
            $media = table($prefix, $source);
            $db->begin_transaction();
            try {
                $rows = $db->execute_query("SELECT image_id FROM `$media` WHERE image_id > ? ORDER BY image_id LIMIT 100 FOR UPDATE",
                    [(int)$cursor])->fetch_all(MYSQLI_NUM);
                if ($rows) {
                    $last = (int) end($rows)[0];
                    $db->execute_query("UPDATE `$media` SET image_keywords=image_keywords WHERE image_id > ? AND image_id <= ?",
                        [(int)$cursor,$last]);
                    $cursor = $last;
                    $state = "$source:$cursor";
                } elseif ($source === 'images') {
                    $source = 'images_temp';
                    $cursor = -1;
                    $state = "$source:$cursor";
                } else {
                    $state = 'ready';
                }
                $db->execute_query("UPDATE `$settings` SET setting_value=? WHERE setting_name=?", [$state,STATE_KEY]);
                $db->commit();
            } catch (Throwable $error) {
                $db->rollback();
                throw $error;
            }
        }
    } finally {
        $db->execute_query('SET @fourcms_backfill_tags_002 = ?', [$previousFlag]);
    }
}
