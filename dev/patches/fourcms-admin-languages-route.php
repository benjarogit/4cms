<?php

define('IN_CP', 1);
define('ROOT_PATH', './../');
require('admin_global.php');

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsLanguageCatalogCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'title' => 'Sprachen', 'description' => 'Verfügbare Galeriesprachen. Englisch ist der Standard; Mitglieder und Gäste können Deutsch auswählen.',
            'language' => 'Sprache', 'code' => 'Code', 'status' => 'Verfügbarkeit', 'default' => 'Standard',
            'available' => 'Verfügbar', 'english' => 'Englisch', 'german' => 'Deutsch',
            'default_label' => 'Standardsprache für neue Besucher', 'save' => 'Standardsprache speichern',
            'saved' => 'Die Standardsprache wurde gespeichert.', 'invalid' => 'Wähle Englisch oder Deutsch als Standardsprache.',
            'note' => 'Nur Englisch und Deutsch werden unterstützt. Vorhandene spanische Quelldateien bleiben erhalten, sind aber nicht verfügbar.',
        ],
        default => [
            'title' => 'Languages', 'description' => 'Available gallery languages. English is the default; members and guests can choose German.',
            'language' => 'Language', 'code' => 'Code', 'status' => 'Availability', 'default' => 'Default',
            'available' => 'Available', 'english' => 'English', 'german' => 'German',
            'default_label' => 'Default language for new visitors', 'save' => 'Save default language',
            'saved' => 'The default language was saved.', 'invalid' => 'Choose English or German as the default language.',
            'note' => 'Only English and German are supported. Existing Spanish source files are retained but unavailable.',
        ],
    };
}

function fourcmsLanguageCatalogPage(): never
{
    global $config, $site_sess;

    $copy = fourcmsLanguageCatalogCopy();
    $error = '';
    $notice = '';

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['language_action'] ?? '') !== 'default') {
        http_response_code(405);
        $error = $copy['invalid'];
    } elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $requested = is_string($_POST['default_language'] ?? null) ? trim($_POST['default_language']) : '';
        $language = fourcmsLanguageCode($requested);
        if ($language === null) {
            http_response_code(422);
            $error = $copy['invalid'];
        } else {
            $column = '`' . str_replace('`', '``', SETTINGS_TABLE) . '`';
            $site_db = $GLOBALS['site_db'];
            $site_db->connection->execute_query(
                "UPDATE $column SET setting_value = ? WHERE setting_name = 'language_dir'",
                [$language]
            );
            $config['language_dir'] = $language;
            $config['language_dir_default'] = $language;
            if (function_exists('clear_cache')) {
                clear_cache();
            }
            redirect('languages.php?saved=1');
        }
    }

    $default = fourcmsLanguageCode($config['language_dir_default'] ?? null) ?? 'english';
    if (($_GET['saved'] ?? '') === '1') {
        $notice = $copy['saved'];
    }
    $fourcmsPage = ['title' => $copy['title']];
    show_admin_header('', $fourcmsPage);
    $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    ?>
    <section class="fourcms-admin-page">
        <div class="fourcms-admin-page-lead"><p class="text-secondary"><?= $escape($copy['description']) ?></p></div>
        <div class="alert alert-info" role="note"><?= $escape($copy['note']) ?></div>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= $escape($error) ?></div>
        <?php elseif ($notice !== ''): ?>
            <div class="alert alert-success" role="status"><?= $escape($notice) ?></div>
        <?php endif; ?>
        <section class="card mb-4" aria-labelledby="fourcms-language-default-title">
            <div class="card-header"><h2 class="card-title" id="fourcms-language-default-title"><?= $escape($copy['default_label']) ?></h2></div>
            <div class="card-body">
                <form method="post" action="<?= $escape($site_sess->url('languages.php', '&')) ?>">
                    <input type="hidden" name="language_action" value="default">
                    <fieldset class="mb-3">
                        <legend class="form-label"><?= $escape($copy['default_label']) ?></legend>
                        <?php foreach ([
                            ['english', $copy['english'], 'en'],
                            ['deutsch', $copy['german'], 'de'],
                        ] as [$directory, $name, $code]): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" id="fourcms-language-default-<?= $code ?>"
                                    name="default_language" value="<?= $directory ?>"
                                    <?= $directory === $default ? 'checked' : '' ?>>
                                <label class="form-check-label" for="fourcms-language-default-<?= $code ?>">
                                    <span lang="<?= $code ?>"><?= $escape($name) ?></span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </fieldset>
                    <button class="btn btn-primary" type="submit"><?= $escape($copy['save']) ?></button>
                </form>
            </div>
        </section>
        <section class="card" aria-labelledby="fourcms-language-catalog-title">
            <div class="card-header"><h2 class="card-title" id="fourcms-language-catalog-title"><?= $escape($copy['title']) ?></h2></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th><?= $escape($copy['language']) ?></th><th><?= $escape($copy['code']) ?></th>
                        <th><?= $escape($copy['status']) ?></th><th><?= $escape($copy['default']) ?></th></tr></thead>
                    <tbody>
                    <?php foreach ([
                        ['english', 'en', $copy['english']],
                        ['deutsch', 'de', $copy['german']],
                    ] as [$directory, $code, $name]): ?>
                        <tr>
                            <td><span lang="<?= $code ?>"><?= $escape($name) ?></span></td>
                            <td><code><?= $code ?></code></td>
                            <td><?= $escape($copy['available']) ?></td>
                            <td><?= $directory === $default ? '✓' : '' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </section>
    <?php
    show_admin_footer();
}

fourcmsLanguageCatalogPage();
