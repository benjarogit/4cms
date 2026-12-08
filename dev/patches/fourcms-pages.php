<?php

declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsPagesTable(): string
{
    global $table_prefix;
    return '`' . str_replace('`', '``', $table_prefix . 'pages') . '`';
}

function fourcmsPageLanguageCopy(string $language): array
{
    return $language === 'deutsch'
        ? [
            'not_found' => 'Diese Seite ist nicht verfügbar.',
            'unavailable' => 'Die Seitenfunktion benötigt die PHP-Erweiterung ext-dom. Bitte wende dich an die Administration.',
            'home' => 'Startseite',
        ]
        : [
            'not_found' => 'This page is not available.',
            'unavailable' => 'Pages requires the PHP ext-dom extension. Please contact the site administrator.',
            'home' => 'Home',
        ];
}

function fourcmsPageSlugValid(string $slug): bool
{
    if (strlen($slug) < 1 || strlen($slug) > 100
        || preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug) !== 1) {
        return false;
    }

    static $reserved = [
        'account', 'album', 'admin', 'api', 'captcha', 'categories', 'config', 'data', 'details',
        'contact', 'download', 'includes', 'index', 'install', 'lang', 'language', 'lightbox', 'login', 'logout',
        'media', 'member', 'members', 'pages', 'postcards', 'register', 'rss', 'search', 'templates',
        'top', 'thumbnail', 'user',
    ];
    if (in_array($slug, $reserved, true)) {
        return false;
    }
    $root = realpath(ROOT_PATH);
    if ($root === false) {
        return true;
    }
    $candidate = $root . DIRECTORY_SEPARATOR . $slug;
    return !file_exists($candidate) && !is_link($candidate);
}

function fourcmsPageBodyHasText(string $html): bool
{
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/[\s\x{00a0}\x{200b}-\x{200f}\x{feff}]+/u', '', $text);
    return is_string($text) && $text !== '';
}

function fourcmsPageSafeHref(string $href): ?string
{
    $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($href === '' || strlen($href) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $href)) {
        return null;
    }
    if (str_starts_with($href, '//')) {
        return null;
    }
    if (preg_match('/\A([a-z][a-z0-9+.-]*):/i', $href, $match)) {
        return in_array(strtolower($match[1]), ['http', 'https', 'mailto'], true) ? $href : null;
    }
    return $href;
}

function fourcmsPageSanitizeHtml(string $html): string
{
    if (!extension_loaded('dom') || strlen($html) > 1048576) {
        throw new RuntimeException('Pages editor content is unavailable.');
    }

    $previous = libxml_use_internal_errors(true);
    try {
        $document = new DOMDocument('1.0', 'UTF-8');
        $loaded = $document->loadHTML(
            '<!doctype html><html><head><meta charset="utf-8"></head><body><div id="fourcms-page-root">'
                . $html . '</div></body></html>',
            LIBXML_NONET | LIBXML_HTML_NODEFDTD
        );
        if (!$loaded) {
            throw new InvalidArgumentException('Page content could not be parsed.');
        }
        $root = $document->getElementById('fourcms-page-root');
        if (!$root instanceof DOMElement) {
            throw new InvalidArgumentException('Page content could not be parsed.');
        }

        return fourcmsPageSerializeChildren($root);
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
}

function fourcmsPageSerializeChildren(DOMNode $parent): string
{
    $output = '';
    foreach ($parent->childNodes as $child) {
        if ($child instanceof DOMText || $child instanceof DOMCdataSection) {
            $output .= htmlspecialchars($child->nodeValue ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            continue;
        }
        if (!$child instanceof DOMElement) {
            continue;
        }

        $name = strtolower($child->tagName);
        if (in_array($name, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'form'], true)) {
            continue;
        }
        $allowed = [
            'p' => 'p', 'br' => 'br', 'b' => 'strong', 'strong' => 'strong',
            'i' => 'em', 'em' => 'em', 'u' => 'u', 's' => 's', 'strike' => 's',
            'h2' => 'h2', 'h3' => 'h3', 'ul' => 'ul', 'ol' => 'ol', 'li' => 'li',
            'blockquote' => 'blockquote', 'a' => 'a',
        ];
        $content = fourcmsPageSerializeChildren($child);
        if (!isset($allowed[$name])) {
            $output .= $content;
            continue;
        }
        $tag = $allowed[$name];
        if ($tag === 'br') {
            $output .= '<br>';
            continue;
        }
        $attributes = '';
        if ($tag === 'a' && $child->hasAttribute('href')) {
            $href = fourcmsPageSafeHref($child->getAttribute('href'));
            if ($href !== null) {
                $attributes = ' href="' . htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
            }
        }
        $output .= '<' . $tag . $attributes . '>' . $content . '</' . $tag . '>';
    }

    return $output;
}

function fourcmsPageFetch(string $slug): ?array
{
    global $site_db;
    if (!fourcmsPageSlugValid($slug)) {
        return null;
    }
    $result = $site_db->connection->execute_query(
        'SELECT page_id, page_slug, page_title_en, page_content_en, page_title_de, page_content_de, page_active, page_updated_at,'
            . ' page_meta_title_en, page_meta_description_en, page_meta_title_de, page_meta_description_de, page_social_image'
            . ' FROM ' . fourcmsPagesTable() . ' WHERE page_slug = ? AND page_active = 1 LIMIT 1',
        [$slug]
    );
    $page = $result->fetch_assoc();
    if (!is_array($page) || !extension_loaded('dom')) {
        return null;
    }
    try {
        foreach (['en', 'de'] as $locale) {
            $title = trim((string) ($page['page_title_' . $locale] ?? ''));
            $body = fourcmsPageSanitizeHtml((string) ($page['page_content_' . $locale] ?? ''));
            if ($title === '' || !fourcmsPageBodyHasText($body)) {
                return null;
            }
        }
    } catch (Throwable) {
        return null;
    }
    return $page;
}

function fourcmsPageTitle(array $page, string $language): string
{
    $field = $language === 'deutsch' ? 'page_title_de' : 'page_title_en';
    return (string) ($page[$field] ?? '');
}

function fourcmsPageContent(array $page, string $language): string
{
    $field = $language === 'deutsch' ? 'page_content_de' : 'page_content_en';
    return fourcmsPageSanitizeHtml((string) ($page[$field] ?? ''));
}

/** @return array{slug:string,title_en:string,content_en:string,title_de:string,content_de:string,active:int,meta_title_en:string,meta_description_en:string,meta_title_de:string,meta_description_de:string,social_image:string} */
function fourcmsPageValidateInput(array $input): array
{
    $values = [];
    foreach (['slug', 'title_en', 'content_en', 'title_de', 'content_de',
        'meta_title_en', 'meta_description_en', 'meta_title_de', 'meta_description_de', 'social_image'] as $name) {
        $value = $input[$name] ?? '';
        if (!is_string($value) || strlen($value) > ($name === 'content_en' || $name === 'content_de' ? 1048576 : 2048)
            || preg_match('/\A[^\x00-\x08\x0b\x0c\x0e-\x1f\x7f]*\z/u', $value) !== 1) {
            throw new InvalidArgumentException('invalid');
        }
        $values[$name] = trim($value);
    }
    foreach (['meta_title_en', 'meta_title_de', 'meta_description_en', 'meta_description_de'] as $name) {
        $normalized = preg_replace('/\s+/u', ' ', $values[$name]);
        $values[$name] = is_string($normalized) ? $normalized : '';
    }
    if (!fourcmsPageSlugValid($values['slug'])) {
        throw new InvalidArgumentException('slug');
    }
    $active = $input['active'] ?? '0';
    if (!is_string($active) || !in_array($active, ['0', '1'], true)) {
        throw new InvalidArgumentException('active');
    }
    $values['active'] = (int) $active;
    $values['content_en'] = fourcmsPageSanitizeHtml($values['content_en']);
    $values['content_de'] = fourcmsPageSanitizeHtml($values['content_de']);
    foreach (['title_en', 'title_de', 'meta_title_en', 'meta_title_de'] as $name) {
        if (preg_match('/\A.{0,255}\z/us', $values[$name]) !== 1) {
            throw new InvalidArgumentException($name);
        }
    }
    foreach (['meta_description_en', 'meta_description_de'] as $name) {
        if (preg_match('/\A.{0,320}\z/us', $values[$name]) !== 1) {
            throw new InvalidArgumentException($name);
        }
    }
    if ($values['social_image'] !== ''
        && (preg_match('#\A(?:https?://[^\s<>]+|/?[A-Za-z0-9._~!$&()*+,;=@%/-]+)\z#i', $values['social_image']) !== 1
            || str_starts_with($values['social_image'], '//') || str_contains($values['social_image'], '..'))) {
        throw new InvalidArgumentException('social_image');
    }
    if ($values['active'] === 1) {
        foreach (['title_en', 'title_de'] as $name) {
            if ($values[$name] === '') {
                throw new InvalidArgumentException($name);
            }
        }
        foreach (['content_en', 'content_de'] as $name) {
            if (!fourcmsPageBodyHasText($values[$name])) {
                throw new InvalidArgumentException($name);
            }
        }
    }
    return $values;
}

function fourcmsPageSave(array $values, ?int $pageId, ?int $expectedUpdatedAt): int
{
    global $site_db;
    $table = fourcmsPagesTable();
    $now = max(time(), ($expectedUpdatedAt ?? 0) + 1);
    if ($pageId === null) {
        $site_db->connection->execute_query(
            'INSERT INTO ' . $table
                . ' (page_slug, page_title_en, page_content_en, page_title_de, page_content_de, page_active,'
                . ' page_meta_title_en, page_meta_description_en, page_meta_title_de, page_meta_description_de,'
                . ' page_social_image, page_created_at, page_updated_at)'
                . ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$values['slug'], $values['title_en'], $values['content_en'], $values['title_de'], $values['content_de'],
                $values['active'], $values['meta_title_en'], $values['meta_description_en'], $values['meta_title_de'],
                $values['meta_description_de'], $values['social_image'], $now, $now]
        );
        return (int) $site_db->connection->insert_id;
    }
    if ($expectedUpdatedAt === null) {
        throw new RuntimeException('stale');
    }
    $site_db->connection->execute_query(
        'UPDATE ' . $table
            . ' SET page_slug = ?, page_title_en = ?, page_content_en = ?, page_title_de = ?, page_content_de = ?,'
            . ' page_active = ?, page_meta_title_en = ?, page_meta_description_en = ?, page_meta_title_de = ?,'
            . ' page_meta_description_de = ?, page_social_image = ?, page_updated_at = ?'
            . ' WHERE page_id = ? AND page_updated_at = ?',
        [$values['slug'], $values['title_en'], $values['content_en'], $values['title_de'], $values['content_de'],
            $values['active'], $values['meta_title_en'], $values['meta_description_en'], $values['meta_title_de'],
            $values['meta_description_de'], $values['social_image'], $now, $pageId, $expectedUpdatedAt]
    );
    if ($site_db->connection->affected_rows !== 1) {
        throw new RuntimeException('stale');
    }
    return $pageId;
}

function fourcmsPageSetActive(int $pageId, int $active, ?int $expectedUpdatedAt): bool
{
    global $site_db;
    if ($expectedUpdatedAt === null || !in_array($active, [0, 1], true)) {
        return false;
    }
    $now = max(time(), $expectedUpdatedAt + 1);
    $site_db->connection->execute_query(
        'UPDATE ' . fourcmsPagesTable()
            . ' SET page_active = ?, page_updated_at = ? WHERE page_id = ? AND page_updated_at = ?',
        [$active, $now, $pageId, $expectedUpdatedAt]
    );
    return $site_db->connection->affected_rows === 1;
}

function fourcmsPageDelete(int $pageId, ?int $expectedUpdatedAt): bool
{
    global $site_db;
    if ($expectedUpdatedAt === null) {
        return false;
    }
    $site_db->connection->execute_query(
        'DELETE FROM ' . fourcmsPagesTable() . ' WHERE page_id = ? AND page_updated_at = ?',
        [$pageId, $expectedUpdatedAt]
    );
    return $site_db->connection->affected_rows === 1;
}

function fourcmsPagesList(): array
{
    global $site_db;
    $result = $site_db->connection->query(
        'SELECT page_id, page_slug, page_title_en, page_title_de, page_active, page_updated_at'
            . ' FROM ' . fourcmsPagesTable() . ' ORDER BY page_slug, page_id'
    );
    return $result->fetch_all(MYSQLI_ASSOC);
}

function fourcmsPageById(int $id): ?array
{
    global $site_db;
    $result = $site_db->connection->execute_query(
        'SELECT page_id, page_slug, page_title_en, page_content_en, page_title_de, page_content_de, page_active, page_updated_at,'
            . ' page_meta_title_en, page_meta_description_en, page_meta_title_de, page_meta_description_de, page_social_image'
            . ' FROM ' . fourcmsPagesTable() . ' WHERE page_id = ? LIMIT 1',
        [$id]
    );
    $page = $result->fetch_assoc();
    return is_array($page) ? $page : null;
}
