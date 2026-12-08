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
            'title' => 'Sprachen', 'description' => 'Verfügbare Galeriesprachen. Englisch ist die Standardsprache; Mitglieder und Gäste können Deutsch auswählen.',
            'language' => 'Sprache', 'code' => 'Code', 'status' => 'Verfügbarkeit', 'default' => 'Standard',
            'available' => 'Verfügbar', 'english' => 'Englisch', 'german' => 'Deutsch',
            'note' => 'Nur Englisch und Deutsch werden unterstützt. Vorhandene spanische Quelldateien bleiben erhalten, sind aber nicht verfügbar.',
        ],
        default => [
            'title' => 'Languages', 'description' => 'Available gallery languages. English is the default; members and guests can choose German.',
            'language' => 'Language', 'code' => 'Code', 'status' => 'Availability', 'default' => 'Default',
            'available' => 'Available', 'english' => 'English', 'german' => 'German',
            'note' => 'Only English and German are supported. Existing Spanish source files are retained but unavailable.',
        ],
    };
}

function fourcmsLanguageCatalogPage(): never
{
    global $config, $site_sess;

    $copy = fourcmsLanguageCatalogCopy();
    $fourcmsPage = ['title' => $copy['title']];
    show_admin_header('', $fourcmsPage);
    $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $default = fourcmsLanguageCode($config['language_dir_default'] ?? null) ?? 'english';
    ?>
    <section class="fourcms-admin-page">
        <div class="fourcms-admin-page-lead"><p class="text-secondary"><?= $escape($copy['description']) ?></p></div>
        <div class="alert alert-info" role="note"><?= $escape($copy['note']) ?></div>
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
