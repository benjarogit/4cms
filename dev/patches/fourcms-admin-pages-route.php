<?php

define('IN_CP', 1);
define('ROOT_PATH', './../');
require('admin_global.php');

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-pages.php';

function fourcmsPagesAdminCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'title' => 'Pages', 'description' => 'Öffentliche Seiten mit englischem und deutschem Inhalt verwalten.',
            'add' => 'Seite hinzufügen', 'save' => 'Seite speichern', 'slug' => 'URL-Slug',
            'slug_help' => 'Kleinbuchstaben, Zahlen und Bindestriche. Systempfade sind reserviert.',
            'title_en' => 'Englischer Titel', 'title_de' => 'Deutscher Titel',
            'content_en' => 'Englischer Inhalt', 'content_de' => 'Deutscher Inhalt',
            'title_invalid' => 'Gib für beide Sprachen einen Titel mit höchstens 255 Zeichen ein.',
            'content_invalid' => 'Vor der Aktivierung muss dieser Inhalt sichtbaren Text enthalten.',
            'active' => 'Aktiv und öffentlich', 'status' => 'Status', 'updated' => 'Zuletzt geändert',
            'active_yes' => 'Aktiv', 'active_no' => 'Entwurf', 'edit' => 'Bearbeiten',
            'empty' => 'Noch keine Seiten. Lege eine Seite mit beiden Sprachfassungen an.',
            'saved' => 'Die Seite wurde gespeichert.', 'invalid' => 'Prüfe die markierten Angaben.',
            'deleted' => 'Die Seite wurde gelöscht.', 'activated' => 'Die Seite ist jetzt öffentlich.',
            'deactivated' => 'Die Seite ist jetzt ein Entwurf.', 'delete' => 'Löschen',
            'delete_title' => 'Seite löschen', 'delete_confirm' => 'Diese Seite endgültig löschen?',
            'delete_hint' => 'Der Inhalt und beide Sprachfassungen werden entfernt. Diese Aktion kann nicht rückgängig gemacht werden.',
            'activate' => 'Aktivieren', 'deactivate' => 'Deaktivieren', 'cancel' => 'Abbrechen',
            'action_failed' => 'Die Aktion konnte nicht ausgeführt werden. Lade die aktuelle Fassung neu.',
            'slug_invalid' => 'Der Slug ist ungültig oder für eine Systemroute reserviert.',
            'title_invalid' => 'Gib für beide Sprachen einen Titel mit höchstens 255 Zeichen ein.',
            'content_invalid' => 'Vor der Aktivierung müssen beide Sprachfassungen sichtbaren Text enthalten.',
            'duplicate' => 'Dieser Slug wird bereits verwendet. Wähle einen anderen.',
            'stale' => 'Diese Seite wurde inzwischen geändert. Lade die aktuelle Fassung und prüfe deinen Entwurf erneut.',
            'unavailable' => 'Pages benötigen PHP ext-dom zur sicheren Inhaltsprüfung. Installiere die Erweiterung, um Seiten zu bearbeiten.',
            'method' => 'Öffne das Formular, um Änderungen zu speichern.',
            'editor_hint' => 'Vor dem Aktivieren müssen Titel und Inhalt in beiden Sprachen vorhanden sein.',
            'open' => 'Öffentliche Seite ansehen',
            'meta_heading' => 'Suche und Teilen',
            'meta_hint' => 'Optional. Bleibt ein Feld leer, verwendet die Seite ihren Titel und die Seitenbeschreibung der Galerie.',
            'meta_title_en' => 'Suchttitel (Englisch)', 'meta_title_de' => 'Suchttitel (Deutsch)',
            'meta_description_en' => 'Suchbeschreibung (Englisch)', 'meta_description_de' => 'Suchbeschreibung (Deutsch)',
            'social_image' => 'Vorschaubild beim Teilen',
            'social_image_help' => 'Absolute Webadresse oder Pfad ab der Galerie-Wurzel. Empfohlen: 1200 × 630 Pixel.',
            'meta_invalid' => 'Prüfe Titel, Beschreibung und Vorschaubild. Titel dürfen höchstens 255, Beschreibungen höchstens 320 Zeichen enthalten.',
        ],
        default => [
            'title' => 'Pages', 'description' => 'Manage public pages with English and German content.',
            'add' => 'Add page', 'save' => 'Save page', 'slug' => 'URL slug',
            'slug_help' => 'Lowercase letters, numbers and hyphens. System paths are reserved.',
            'title_en' => 'English title', 'title_de' => 'German title',
            'content_en' => 'English content', 'content_de' => 'German content',
            'title_invalid' => 'Enter a title in both languages, up to 255 characters each.',
            'content_invalid' => 'This language version must contain visible text before activation.',
            'active' => 'Active and public', 'status' => 'Status', 'updated' => 'Last changed',
            'active_yes' => 'Active', 'active_no' => 'Draft', 'edit' => 'Edit',
            'empty' => 'No pages yet. Add a page with both language versions.',
            'saved' => 'The page was saved.', 'invalid' => 'Review the marked fields.',
            'deleted' => 'The page was deleted.', 'activated' => 'The page is now public.',
            'deactivated' => 'The page is now a draft.', 'delete' => 'Delete',
            'delete_title' => 'Delete page', 'delete_confirm' => 'Delete this page permanently?',
            'delete_hint' => 'The content and both language versions will be removed. This cannot be undone.',
            'activate' => 'Activate', 'deactivate' => 'Deactivate', 'cancel' => 'Cancel',
            'action_failed' => 'The action could not be completed. Reload the current version and try again.',
            'slug_invalid' => 'The slug is invalid or reserved for a system route.',
            'title_invalid' => 'Enter a title in both languages, up to 255 characters each.',
            'content_invalid' => 'Both language versions must contain visible text before activation.',
            'duplicate' => 'That slug is already in use. Choose another.',
            'stale' => 'This page changed in the meantime. Reload the current version and review your draft.',
            'unavailable' => 'Pages requires PHP ext-dom for safe content validation. Install the extension to edit pages.',
            'method' => 'Open the form to save changes.',
            'editor_hint' => 'Before activation, provide a title and content in both languages.',
            'open' => 'View public page',
            'meta_heading' => 'Search and sharing',
            'meta_hint' => 'Optional. Empty fields fall back to the page title and the gallery description.',
            'meta_title_en' => 'Search title (English)', 'meta_title_de' => 'Search title (German)',
            'meta_description_en' => 'Search description (English)', 'meta_description_de' => 'Search description (German)',
            'social_image' => 'Sharing image',
            'social_image_help' => 'Absolute web address or path from the gallery root. 1200 × 630 pixels recommended.',
            'meta_invalid' => 'Review the title, description and sharing image. Titles may contain up to 255 characters and descriptions up to 320.',
        ],
    };
}

function fourcmsPagesAdminEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fourcmsPagesAdminFieldValue(array $input, array $page, string $key): string
{
    $pageKeys = [
        'slug' => 'page_slug',
        'title_en' => 'page_title_en',
        'content_en' => 'page_content_en',
        'title_de' => 'page_title_de',
        'content_de' => 'page_content_de',
        'active' => 'page_active',
        'meta_title_en' => 'page_meta_title_en',
        'meta_description_en' => 'page_meta_description_en',
        'meta_title_de' => 'page_meta_title_de',
        'meta_description_de' => 'page_meta_description_de',
        'social_image' => 'page_social_image',
    ];
    $value = $input[$key] ?? $page[$pageKeys[$key] ?? $key] ?? '';
    return is_string($value) ? $value : '';
}

function fourcmsPagesAdminUnslashInput(array $input): array
{
    foreach (['id', 'updated_at', 'slug', 'title_en', 'content_en', 'title_de', 'content_de', 'active',
        'meta_title_en', 'meta_title_de', 'meta_description_en', 'meta_description_de', 'social_image'] as $name) {
        if (isset($input[$name]) && is_string($input[$name])) {
            $input[$name] = stripslashes($input[$name]);
        }
    }
    return $input;
}

function fourcmsPagesAdmin(): never
{
    global $config, $site_sess, $HTTP_POST_VARS;

    $copy = fourcmsPagesAdminCopy();
    $idValue = $_GET['id'] ?? null;
    $id = is_string($idValue) && preg_match('/\A[1-9][0-9]{0,9}\z/', $idValue) ? (int) $idValue : 0;
    $page = $id > 0 ? fourcmsPageById($id) : null;
    $draft = [];
    $error = '';
    $fieldError = '';
    $notice = '';
    $savePath = 'pages.php' . ($id > 0 ? '?id=' . $id : '');

    $action = is_string($HTTP_POST_VARS['page_action'] ?? null) ? $HTTP_POST_VARS['page_action'] : '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!in_array($action, ['save', 'toggle', 'delete'], true)) {
            http_response_code(405);
            header('Allow: GET, POST');
            $error = $copy['method'];
        } elseif ($action !== 'delete' && !extension_loaded('dom')) {
            http_response_code(503);
            $error = $copy['unavailable'];
        } else {
            $draft = fourcmsPagesAdminUnslashInput($_POST);
            $postedId = $draft['id'] ?? '';
            $postedId = is_string($postedId) && preg_match('/\A[1-9][0-9]{0,9}\z/', $postedId) ? (int) $postedId : null;
            if ($postedId !== null && $page === null) {
                $page = fourcmsPageById($postedId);
            }
            $expected = $draft['updated_at'] ?? '';
            $expected = is_string($expected) && preg_match('/\A[0-9]{1,10}\z/', $expected) ? (int) $expected : null;
            try {
                if ($postedId !== null && ($page === null || (int) $page['page_id'] !== $postedId)) {
                    throw new RuntimeException('stale');
                }
                if ($action === 'delete') {
                    if ($postedId === null || !fourcmsPageDelete($postedId, $expected)) {
                        throw new RuntimeException('stale');
                    }
                    redirect('pages.php?deleted=1#fourcms-pages-list-title');
                }
                if ($action === 'toggle') {
                    if ($postedId === null || $page === null) {
                        throw new RuntimeException('stale');
                    }
                    $target = (int) $page['page_active'] === 1 ? 0 : 1;
                    if ($target === 1) {
                        fourcmsPageValidateInput([
                            'slug' => (string) $page['page_slug'],
                            'title_en' => (string) $page['page_title_en'],
                            'content_en' => (string) $page['page_content_en'],
                            'title_de' => (string) $page['page_title_de'],
                            'content_de' => (string) $page['page_content_de'],
                            'active' => '1',
                            'meta_title_en' => (string) ($page['page_meta_title_en'] ?? ''),
                            'meta_description_en' => (string) ($page['page_meta_description_en'] ?? ''),
                            'meta_title_de' => (string) ($page['page_meta_title_de'] ?? ''),
                            'meta_description_de' => (string) ($page['page_meta_description_de'] ?? ''),
                            'social_image' => (string) ($page['page_social_image'] ?? ''),
                        ]);
                    }
                    if (!fourcmsPageSetActive($postedId, $target, $expected)) {
                        throw new RuntimeException('stale');
                    }
                    redirect('pages.php?status=' . $target . '#fourcms-pages-list-title');
                }
                $values = fourcmsPageValidateInput($draft);
                $savedId = fourcmsPageSave($values, $postedId, $expected);
                redirect('pages.php?id=' . $savedId . '&saved=1');
            } catch (InvalidArgumentException $exception) {
                http_response_code(422);
                $error = match ($exception->getMessage()) {
                    'slug' => $copy['slug_invalid'],
                    'title_en', 'title_de' => $copy['title_invalid'],
                    'content_en', 'content_de' => $copy['content_invalid'],
                    'meta_title_en', 'meta_title_de', 'meta_description_en', 'meta_description_de', 'social_image' => $copy['meta_invalid'],
                    default => $copy['invalid'],
                };
                $fieldError = $exception->getMessage();
                $id = $postedId ?? 0;
                $page = $id > 0 ? fourcmsPageById($id) : null;
                $savePath = 'pages.php' . ($id > 0 ? '?id=' . $id : '');
            } catch (RuntimeException $exception) {
                if ($exception->getMessage() === 'stale') {
                    http_response_code(409);
                    $error = $copy['stale'];
                } else {
                    http_response_code(422);
                    $error = $copy['invalid'];
                }
            } catch (mysqli_sql_exception $exception) {
                if ($exception->getCode() === 1062) {
                    http_response_code(422);
                    $error = $copy['duplicate'];
                } else {
                    http_response_code(500);
                    $error = $copy['invalid'];
                }
            }
        }
    }
    if ($error === '' && ($HTTP_GET_VARS['saved'] ?? '') === '1') {
        $notice = $copy['saved'];
    } elseif ($error === '' && ($HTTP_GET_VARS['deleted'] ?? '') === '1') {
        $notice = $copy['deleted'];
    } elseif ($error === '' && ($HTTP_GET_VARS['status'] ?? '') === '1') {
        $notice = $copy['activated'];
    } elseif ($error === '' && ($HTTP_GET_VARS['status'] ?? '') === '0') {
        $notice = $copy['deactivated'];
    }

    $deleteValue = $_GET['delete'] ?? null;
    $deleteId = is_string($deleteValue) && preg_match('/\A[1-9][0-9]{0,9}\z/', $deleteValue) ? (int) $deleteValue : 0;
    $deletePage = $deleteId > 0 ? fourcmsPageById($deleteId) : null;
    if ($draft === [] && $id > 0 && $page === null) {
        http_response_code(404);
    }

    $fourcmsPage = ['title' => $copy['title']];
    show_admin_header('', $fourcmsPage);
    $escape = 'fourcmsPagesAdminEscape';
    ?>
    <section class="fourcms-admin-page">
        <div class="fourcms-admin-page-lead">
            <p class="text-secondary"><?= $escape($copy['description']) ?></p>
        </div>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= $escape($error) ?></div>
        <?php elseif ($notice !== ''): ?>
            <div class="alert alert-success" role="status"><?= $escape($notice) ?></div>
        <?php endif; ?>
        <?php if (!extension_loaded('dom')): ?>
            <div class="alert alert-warning" role="alert"><?= $escape($copy['unavailable']) ?></div>
        <?php else: ?>
            <section class="card mb-4" aria-labelledby="fourcms-page-editor-title">
                <div class="card-header">
                    <h2 class="card-title" id="fourcms-page-editor-title"><?= $escape($id > 0 ? $copy['edit'] : $copy['add']) ?></h2>
                </div>
                <div class="card-body">
                    <p class="text-secondary"><?= $escape($copy['editor_hint']) ?></p>
                    <form method="post" action="<?= $escape($site_sess->url($savePath, '&')) ?>">
                        <input type="hidden" name="page_action" value="save">
                        <input type="hidden" name="id" value="<?= $id > 0 ? $id : '' ?>">
                        <input type="hidden" name="updated_at" value="<?= $escape((string) ($page['page_updated_at'] ?? '')) ?>">
                        <div class="mb-3">
                            <label class="form-label" for="fourcms-page-slug"><?= $escape($copy['slug']) ?></label>
                            <input class="form-control<?= $fieldError === 'slug' ? ' is-invalid' : '' ?>" id="fourcms-page-slug" name="slug" required maxlength="100"
                                pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                                value="<?= $escape(fourcmsPagesAdminFieldValue($draft, $page ?? [], 'slug')) ?>"
                                <?= $fieldError === 'slug' ? 'aria-invalid="true" aria-describedby="fourcms-page-slug-error"' : '' ?>>
                            <div class="form-hint"><?= $escape($copy['slug_help']) ?></div>
                            <?php if ($fieldError === 'slug'): ?><p class="invalid-feedback d-block" id="fourcms-page-slug-error"><?= $escape($error) ?></p><?php endif; ?>
                        </div>
                        <div class="row">
                            <div class="col-lg-6 mb-3">
                                <label class="form-label" id="fourcms-page-title-en-label" for="fourcms-page-title-en"><?= $escape($copy['title_en']) ?></label>
                                <input class="form-control<?= $fieldError === 'title_en' ? ' is-invalid' : '' ?>" id="fourcms-page-title-en" name="title_en" maxlength="255"
                                    value="<?= $escape(fourcmsPagesAdminFieldValue($draft, $page ?? [], 'title_en')) ?>"
                                    <?= $fieldError === 'title_en' ? 'aria-invalid="true" aria-describedby="fourcms-page-title-en-error"' : '' ?>>
                                <?php if ($fieldError === 'title_en'): ?><p class="invalid-feedback d-block" id="fourcms-page-title-en-error"><?= $escape($error) ?></p><?php endif; ?>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <label class="form-label" id="fourcms-page-title-de-label" for="fourcms-page-title-de"><?= $escape($copy['title_de']) ?></label>
                                <input class="form-control<?= $fieldError === 'title_de' ? ' is-invalid' : '' ?>" id="fourcms-page-title-de" name="title_de" maxlength="255"
                                    value="<?= $escape(fourcmsPagesAdminFieldValue($draft, $page ?? [], 'title_de')) ?>"
                                    <?= $fieldError === 'title_de' ? 'aria-invalid="true" aria-describedby="fourcms-page-title-de-error"' : '' ?>>
                                <?php if ($fieldError === 'title_de'): ?><p class="invalid-feedback d-block" id="fourcms-page-title-de-error"><?= $escape($error) ?></p><?php endif; ?>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" id="fourcms-page-content-en-label" for="fourcms-page-content-en"><?= $escape($copy['content_en']) ?></label>
                            <textarea class="form-control<?= $fieldError === 'content_en' ? ' is-invalid' : '' ?>" id="fourcms-page-content-en" name="content_en" rows="12"
                                <?= $fieldError === 'content_en' ? 'aria-invalid="true" aria-describedby="fourcms-page-content-en-error"' : '' ?>><?= $escape(fourcmsPagesAdminFieldValue($draft, $page ?? [], 'content_en')) ?></textarea>
                            <?php if ($fieldError === 'content_en'): ?><p class="invalid-feedback d-block" id="fourcms-page-content-en-error"><?= $escape($error) ?></p><?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" id="fourcms-page-content-de-label" for="fourcms-page-content-de"><?= $escape($copy['content_de']) ?></label>
                            <textarea class="form-control<?= $fieldError === 'content_de' ? ' is-invalid' : '' ?>" id="fourcms-page-content-de" name="content_de" rows="12"
                                <?= $fieldError === 'content_de' ? 'aria-invalid="true" aria-describedby="fourcms-page-content-de-error"' : '' ?>><?= $escape(fourcmsPagesAdminFieldValue($draft, $page ?? [], 'content_de')) ?></textarea>
                            <?php if ($fieldError === 'content_de'): ?><p class="invalid-feedback d-block" id="fourcms-page-content-de-error"><?= $escape($error) ?></p><?php endif; ?>
                        </div>
                        <details class="fourcms-page-meta mb-3"<?= in_array($fieldError, ['meta_title_en', 'meta_title_de', 'meta_description_en', 'meta_description_de', 'social_image'], true) ? ' open' : '' ?>>
                            <summary class="fw-semibold"><?= $escape($copy['meta_heading']) ?></summary>
                            <div class="border rounded p-3 mt-2">
                                <p class="text-secondary"><?= $escape($copy['meta_hint']) ?></p>
                                <div class="row">
                                    <div class="col-lg-6 mb-3">
                                        <label class="form-label" for="fourcms-page-meta-title-en"><?= $escape($copy['meta_title_en']) ?></label>
                                        <input class="form-control<?= $fieldError === 'meta_title_en' ? ' is-invalid' : '' ?>" id="fourcms-page-meta-title-en" name="meta_title_en" maxlength="255"
                                            value="<?= $escape(fourcmsPagesAdminFieldValue($draft, $page ?? [], 'meta_title_en')) ?>"
                                            <?= $fieldError === 'meta_title_en' ? 'aria-invalid="true" aria-describedby="fourcms-page-meta-title-en-error"' : '' ?>>
                                        <?php if ($fieldError === 'meta_title_en'): ?><p class="invalid-feedback d-block" id="fourcms-page-meta-title-en-error"><?= $escape($error) ?></p><?php endif; ?>
                                    </div>
                                    <div class="col-lg-6 mb-3">
                                        <label class="form-label" for="fourcms-page-meta-title-de"><?= $escape($copy['meta_title_de']) ?></label>
                                        <input class="form-control<?= $fieldError === 'meta_title_de' ? ' is-invalid' : '' ?>" id="fourcms-page-meta-title-de" name="meta_title_de" maxlength="255"
                                            value="<?= $escape(fourcmsPagesAdminFieldValue($draft, $page ?? [], 'meta_title_de')) ?>"
                                            <?= $fieldError === 'meta_title_de' ? 'aria-invalid="true" aria-describedby="fourcms-page-meta-title-de-error"' : '' ?>>
                                        <?php if ($fieldError === 'meta_title_de'): ?><p class="invalid-feedback d-block" id="fourcms-page-meta-title-de-error"><?= $escape($error) ?></p><?php endif; ?>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-lg-6 mb-3">
                                        <label class="form-label" for="fourcms-page-meta-description-en"><?= $escape($copy['meta_description_en']) ?></label>
                                        <textarea class="form-control<?= $fieldError === 'meta_description_en' ? ' is-invalid' : '' ?>" id="fourcms-page-meta-description-en" name="meta_description_en" rows="3" maxlength="320"
                                            <?= $fieldError === 'meta_description_en' ? 'aria-invalid="true" aria-describedby="fourcms-page-meta-description-en-error"' : '' ?>><?= $escape(fourcmsPagesAdminFieldValue($draft, $page ?? [], 'meta_description_en')) ?></textarea>
                                        <?php if ($fieldError === 'meta_description_en'): ?><p class="invalid-feedback d-block" id="fourcms-page-meta-description-en-error"><?= $escape($error) ?></p><?php endif; ?>
                                    </div>
                                    <div class="col-lg-6 mb-3">
                                        <label class="form-label" for="fourcms-page-meta-description-de"><?= $escape($copy['meta_description_de']) ?></label>
                                        <textarea class="form-control<?= $fieldError === 'meta_description_de' ? ' is-invalid' : '' ?>" id="fourcms-page-meta-description-de" name="meta_description_de" rows="3" maxlength="320"
                                            <?= $fieldError === 'meta_description_de' ? 'aria-invalid="true" aria-describedby="fourcms-page-meta-description-de-error"' : '' ?>><?= $escape(fourcmsPagesAdminFieldValue($draft, $page ?? [], 'meta_description_de')) ?></textarea>
                                        <?php if ($fieldError === 'meta_description_de'): ?><p class="invalid-feedback d-block" id="fourcms-page-meta-description-de-error"><?= $escape($error) ?></p><?php endif; ?>
                                    </div>
                                </div>
                                <div class="mb-0">
                                    <label class="form-label" for="fourcms-page-social-image"><?= $escape($copy['social_image']) ?></label>
                                    <input class="form-control<?= $fieldError === 'social_image' ? ' is-invalid' : '' ?>" id="fourcms-page-social-image" name="social_image" maxlength="2048"
                                        value="<?= $escape(fourcmsPagesAdminFieldValue($draft, $page ?? [], 'social_image')) ?>"
                                        <?= $fieldError === 'social_image' ? 'aria-invalid="true" aria-describedby="fourcms-page-social-image-help fourcms-page-social-image-error"' : 'aria-describedby="fourcms-page-social-image-help"' ?>>
                                    <div class="form-hint" id="fourcms-page-social-image-help"><?= $escape($copy['social_image_help']) ?></div>
                                    <?php if ($fieldError === 'social_image'): ?><p class="invalid-feedback d-block" id="fourcms-page-social-image-error"><?= $escape($error) ?></p><?php endif; ?>
                                </div>
                            </div>
                        </details>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="fourcms-page-active" name="active" value="1"
                                <?= (fourcmsPagesAdminFieldValue($draft, $page ?? [], 'active') === '1'
                                    || ($draft === [] && (int) ($page['page_active'] ?? 0) === 1)) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="fourcms-page-active"><?= $escape($copy['active']) ?></label>
                        </div>
                        <button class="btn btn-primary" type="submit"><?= $escape($copy['save']) ?></button>
                    </form>
                </div>
            </section>
            <link rel="stylesheet" href="<?= $escape(ROOT_PATH . 'templates/fourcms-jodit.css') ?>">
            <script defer src="<?= $escape(ROOT_PATH . 'templates/fourcms-jodit.js') ?>"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    if (!window.Jodit) return;
                    var language = <?= json_encode($config['language_dir'] === 'deutsch' ? 'de' : 'en', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    var buttons = ['bold', 'italic', 'underline', 'strikethrough', '|', 'paragraph', 'ul', 'ol', 'link', '|', 'undo', 'redo'];
                    document.querySelectorAll('.fourcms-admin-page textarea[name="content_en"], .fourcms-admin-page textarea[name="content_de"]').forEach(function (textarea) {
                        var editor = Jodit.make(textarea, {
                            language: language,
                            theme: document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'default',
                            toolbarButtonSize: 'small',
                            buttons: buttons,
                            buttonsMD: buttons,
                            buttonsSM: buttons,
                            buttonsXS: buttons,
                            statusbar: false,
                            showCharsCounter: false,
                            showWordsCounter: false,
                            showXPathInStatusbar: false,
                            disablePlugins: [
                                'about', 'ai-assistant', 'color', 'copy-format', 'file', 'filebrowser',
                                'font', 'fullsize', 'iframe', 'image', 'image-caption', 'image-processor',
                                'image-properties', 'media', 'poweredByJodit', 'preview', 'print', 'search',
                                'source', 'speech-recognize', 'spellcheck', 'symbols', 'table', 'table-keyboard-navigation',
                                'video', 'video-properties',
                            ],
                            controls: {
                                paragraph: {
                                    list: { p: 'Paragraph', h2: 'Heading 2', h3: 'Heading 3' }
                                }
                            },
                        });
                        textarea.__jodit = editor;
                        if (editor.editor) {
                            editor.editor.setAttribute('role', 'textbox');
                            editor.editor.setAttribute('aria-multiline', 'true');
                            editor.editor.setAttribute('aria-labelledby', textarea.id + '-label');
                            editor.editor.setAttribute('tabindex', '0');
                            if (textarea.hasAttribute('aria-invalid')) {
                                editor.editor.setAttribute('aria-invalid', 'true');
                                editor.editor.setAttribute('aria-describedby', textarea.getAttribute('aria-describedby'));
                            }
                        }
                    });
                    document.querySelector('.fourcms-admin-page form')?.addEventListener('submit', function (event) {
                        var empty = Array.from(this.querySelectorAll('textarea[name^="content_"]')).some(function (textarea) {
                            var editor = textarea.__jodit;
                            var value = editor ? editor.value : textarea.value;
                            var text = value.replace(/<[^>]*>/g, '').replace(/&nbsp;|&#160;/gi, ' ').trim();
                            return document.getElementById('fourcms-page-active').checked && text === '';
                        });
                        if (empty) {
                            event.preventDefault();
                            var alert = document.createElement('p');
                            alert.className = 'alert alert-danger';
                            alert.setAttribute('role', 'alert');
                            alert.tabIndex = -1;
                            alert.textContent = <?= json_encode($copy['content_invalid'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                            this.prepend(alert);
                            alert.focus();
                        }
                    });
                });
            </script>
        <?php endif; ?>
        <?php if ($deletePage !== null): ?>
            <section class="card mb-4 border-danger" aria-labelledby="fourcms-page-delete-title">
                <div class="card-header"><h2 class="card-title" id="fourcms-page-delete-title"><?= $escape($copy['delete_title']) ?></h2></div>
                <div class="card-body">
                    <p><?= $escape($copy['delete_confirm']) ?></p>
                    <p><strong><?= $escape((string) $deletePage['page_title_en']) ?></strong><br>
                        <span class="text-secondary"><?= $escape((string) $deletePage['page_title_de']) ?></span></p>
                    <p class="text-secondary"><?= $escape($copy['delete_hint']) ?></p>
                    <form method="post" action="<?= $escape($site_sess->url('pages.php', '&')) ?>" class="d-flex flex-wrap gap-2">
                        <input type="hidden" name="page_action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $deletePage['page_id'] ?>">
                        <input type="hidden" name="updated_at" value="<?= (int) $deletePage['page_updated_at'] ?>">
                        <button class="btn btn-danger" type="submit"><?= $escape($copy['delete']) ?></button>
                        <a class="btn" href="<?= $escape($site_sess->url('pages.php', '&')) ?>"><?= $escape($copy['cancel']) ?></a>
                    </form>
                </div>
            </section>
        <?php endif; ?>
        <section class="card" aria-labelledby="fourcms-pages-list-title">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-title" id="fourcms-pages-list-title"><?= $escape($copy['title']) ?></h2>
                <a class="btn btn-primary" href="<?= $escape($site_sess->url('pages.php', '&')) ?>"><?= $escape($copy['add']) ?></a>
            </div>
            <?php $pages = fourcmsPagesList(); ?>
            <?php if ($pages === []): ?>
                <div class="card-body"><p class="text-secondary mb-0"><?= $escape($copy['empty']) ?></p></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead><tr><th><?= $escape($copy['title_en']) ?></th><th><?= $escape($copy['slug']) ?></th>
                            <th><?= $escape($copy['status']) ?></th><th><?= $escape($copy['updated']) ?></th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($pages as $item): ?>
                            <tr>
                                <td><?= $escape((string) $item['page_title_en']) ?><br><span class="text-secondary"><?= $escape((string) $item['page_title_de']) ?></span></td>
                                <td><code>/<?= $escape((string) $item['page_slug']) ?>/</code></td>
                                <td>
                                    <span class="badge <?= (int) $item['page_active'] === 1 ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= $escape((int) $item['page_active'] === 1 ? $copy['active_yes'] : $copy['active_no']) ?>
                                    </span>
                                    <form method="post" action="<?= $escape($site_sess->url('pages.php', '&')) ?>" class="d-inline">
                                        <input type="hidden" name="page_action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $item['page_id'] ?>">
                                        <input type="hidden" name="updated_at" value="<?= (int) $item['page_updated_at'] ?>">
                                        <button class="btn btn-sm" type="submit">
                                            <?= $escape((int) $item['page_active'] === 1 ? $copy['deactivate'] : $copy['activate']) ?>
                                        </button>
                                    </form>
                                </td>
                                <td><?= $escape(date('Y-m-d H:i', (int) $item['page_updated_at'])) ?></td>
                                <td class="text-end">
                                    <a class="btn btn-sm" href="<?= $escape($site_sess->url('pages.php?id=' . (int) $item['page_id'], '&')) ?>"><?= $escape($copy['edit']) ?></a>
                                    <?php if ((int) $item['page_active'] === 1): ?>
                                        <a class="btn btn-sm" href="<?= $escape($site_sess->url(
                                            fourcmsSeoEnabled()
                                                ? fourcmsSeoBuild((string) $item['page_slug'])
                                                : ROOT_PATH . 'pages.php?slug=' . rawurlencode((string) $item['page_slug']),
                                            '&'
                                        )) ?>"><?= $escape($copy['open']) ?></a>
                                    <?php endif; ?>
                                    <a class="btn btn-sm text-danger" href="<?= $escape($site_sess->url('pages.php?delete=' . (int) $item['page_id'], '&')) ?>"><?= $escape($copy['delete']) ?></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </section>
    <?php
    show_admin_footer();
}

fourcmsPagesAdmin();
