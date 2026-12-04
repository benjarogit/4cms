<?php

if (!defined('ROOT_PATH') || !isset($fourcms_gallery_rss)) {
    http_response_code(404);
    exit;
}

function fourcmsRssXml(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8');
}

function fourcmsRssText(string $value, bool $shorten = true): string
{
    $value = trim(html_entity_decode(strip_tags($value), ENT_HTML5 | ENT_QUOTES, 'UTF-8'));
    if ($shorten && preg_match('/\A(.{250})./us', $value, $match)) {
        return rtrim($match[1]) . '…';
    }
    return $value;
}

function fourcmsRssPreview(string $filename, int $category, string $site): array
{
    if ($category < 1 || !preg_match('/\A[^.\/\\\\\x00-\x1f\x7f][^\/\\\\\x00-\x1f\x7f]*\z/u', $filename)
        || preg_match('/\.(?:php[0-9]*|phtml|phar|pht|cgi|fcgi|pl|py|shtml|ssi|asp|aspx|jsp)\./i', $filename)) {
        return [];
    }
    $type = match (strtolower(pathinfo($filename, PATHINFO_EXTENSION))) {
        'jpg', 'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'png' => 'image/png',
        'webp' => 'image/webp',
        default => null,
    };
    if ($type === null) {
        return [];
    }
    $directory = rtrim(THUMB_PATH, '/') . '/' . $category;
    $path = $directory . '/' . $filename;
    if (is_link(THUMB_PATH) || is_link($directory) || is_link($path) || !is_file($path) || !is_readable($path)) {
        return [];
    }
    $bytes = @filesize($path);
    if (!$bytes || (@getimagesize($path)['mime'] ?? null) !== $type) {
        return [];
    }
    return ['url' => rtrim($site, '/') . '/' . trim(THUMB_DIR, '/') . '/' . $category . '/' . rawurlencode($filename),
        'length' => $bytes, 'type' => $type];
}

function fourcmsRssRender(string $title, string $link, string $description, array $image, array $items): string
{
    $xml = 'fourcmsRssXml';
    $element = static fn (string $tag, string $value): string => "<$tag>" . fourcmsRssXml($value) . "</$tag>\n";
    // RSS readers can treat description text as HTML. Escape both representations.
    $summary = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $output = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
        . "<rss version=\"2.0\" xmlns:dc=\"http://purl.org/dc/elements/1.1/\">\n<channel>\n"
        . $element('title', $title) . $element('link', $link) . $element('description', $summary($description))
        . $element('pubDate', gmdate(DATE_RSS));
    if ($image !== []) {
        $output .= "<image>\n" . $element('url', $image['url']) . $element('title', $image['title'])
            . $element('link', $image['link']) . "</image>\n";
    }
    foreach ($items as $item) {
        $output .= "<item>\n" . $element('title', $item['title']) . $element('link', $item['link'])
            . $element('pubDate', gmdate(DATE_RSS, (int) $item['pubDate']))
            . $element('description', $summary($item['desc']));
        if (isset($item['category'])) {
            $output .= '<category domain="' . $xml($item['category']['domain']) . '">' . $xml($item['category']['name']) . "</category>\n";
        }
        if (filter_var($item['author']['email'] ?? '', FILTER_VALIDATE_EMAIL) !== false) {
            $output .= $element('author', $item['author']['email'] . ' (' . $item['author']['name'] . ')');
        } elseif (!empty($item['author']['name'])) {
            $output .= $element('dc:creator', $item['author']['name']);
        }
        if (!empty($item['enclosure'])) {
            $media = $item['enclosure'];
            $output .= '<enclosure url="' . $xml($media['url']) . '" length="' . $media['length']
                . '" type="' . $xml($media['type']) . "\" />\n";
        }
        $output .= '<guid isPermaLink="false">' . $xml($item['link']) . "</guid>\n</item>\n";
    }
    return $output . "</channel>\n</rss>\n";
}
