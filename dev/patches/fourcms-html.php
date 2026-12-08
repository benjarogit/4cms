<?php

declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

/**
 * Shared allow-list for formatted text that administrators enter in the ACP.
 *
 * The source order is irrelevant; the value is the canonical element that is
 * written back, so pasted <b>/<i>/<strike> markup degrades to the suite's
 * <strong>/<em>/<s> without changing its meaning.
 */
function fourcmsHtmlAllowedTags(): array
{
    return [
        'p' => 'p', 'br' => 'br', 'b' => 'strong', 'strong' => 'strong',
        'i' => 'em', 'em' => 'em', 'u' => 'u', 's' => 's', 'strike' => 's',
        'h2' => 'h2', 'h3' => 'h3', 'h4' => 'h4',
        'ul' => 'ul', 'ol' => 'ol', 'li' => 'li',
        'blockquote' => 'blockquote', 'code' => 'code', 'a' => 'a',
    ];
}

function fourcmsHtmlSafeHref(string $href): ?string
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

/**
 * Returns trusted markup for storage or output. Unknown elements are unwrapped
 * and their text is kept; active content and embeds are dropped entirely.
 *
 * @throws RuntimeException when ext-dom is missing
 * @throws InvalidArgumentException when the fragment cannot be parsed
 */
function fourcmsHtmlSanitize(string $html): string
{
    if (!extension_loaded('dom')) {
        throw new RuntimeException('Formatted content is unavailable.');
    }
    if (strlen($html) > 1048576) {
        throw new InvalidArgumentException('Formatted content is too long.');
    }

    $previous = libxml_use_internal_errors(true);
    try {
        $document = new DOMDocument('1.0', 'UTF-8');
        $loaded = $document->loadHTML(
            '<!doctype html><html><head><meta charset="utf-8"></head><body><div id="fourcms-html-root">'
                . $html . '</div></body></html>',
            LIBXML_NONET | LIBXML_HTML_NODEFDTD
        );
        if (!$loaded) {
            throw new InvalidArgumentException('Formatted content could not be parsed.');
        }
        $root = $document->getElementById('fourcms-html-root');
        if (!$root instanceof DOMElement) {
            throw new InvalidArgumentException('Formatted content could not be parsed.');
        }

        return fourcmsHtmlSerialize($root);
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
}

function fourcmsHtmlSerialize(DOMNode $parent): string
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
        $allowed = fourcmsHtmlAllowedTags();
        $content = fourcmsHtmlSerialize($child);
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
        if ($tag === 'a') {
            $href = $child->hasAttribute('href') ? fourcmsHtmlSafeHref($child->getAttribute('href')) : null;
            if ($href === null) {
                // An anchor without a permitted target carries no meaning.
                $output .= $content;
                continue;
            }
            $attributes = ' href="' . htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
        }
        $output .= '<' . $tag . $attributes . '>' . $content . '</' . $tag . '>';
    }

    return $output;
}

/** Plain-text fallback for feeds, meta descriptions and legacy themes. */
function fourcmsHtmlToText(string $html): string
{
    $text = preg_replace('~<(?:br|/p|/li|/h[2-4]|/blockquote)>~i', "\n", $html) ?? $html;
    $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
    return trim($text);
}
