<?php

declare(strict_types=1);

define('ROOT_PATH', '/fixture/');
require dirname(__DIR__) . '/patches/fourcms-pages.php';

function pagesCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

if (!extension_loaded('dom')) {
    throw new RuntimeException('The Pages security test requires ext-dom.');
}

$safe = fourcmsPageSanitizeHtml(
    '<h2 onclick="run()">Überschrift</h2><p class="x" style="color:red">Grüße <b>bold</b> <i>italic</i>'
    . '<a href="https://example.test/a?x=1&amp;y=2" target="_blank" rel="noreferrer">link</a>'
    . '<a href="javascript:alert(1)">unsafe link</a></p><script>alert(2)</script>'
    . '<iframe src="https://example.test"></iframe><img src=x onerror=alert(3)>'
);
pagesCheck(str_contains($safe, '<h2>Überschrift</h2>'), 'UTF-8 heading text was not retained.');
pagesCheck(str_contains($safe, '<strong>bold</strong>') && str_contains($safe, '<em>italic</em>'),
    'Allowed text formatting did not normalize.');
pagesCheck(str_contains($safe, '<a href="https://example.test/a?x=1&amp;y=2">link</a>'),
    'A safe link was not retained with only its href.');
pagesCheck(!preg_match('/onclick|style=|target=|rel=|javascript:|<script|<iframe|<img/i', $safe),
    'Unsafe elements, attributes or URL schemes survived sanitization.');
pagesCheck(fourcmsPageSanitizeHtml($safe) === $safe, 'Sanitized output is not stable on a second pass.');
pagesCheck(!fourcmsPageBodyHasText('<p><br></p>') && !fourcmsPageBodyHasText('<p>&nbsp;&#8203;</p>'),
    'Visually empty editor output was treated as meaningful text.');
pagesCheck(fourcmsPageBodyHasText('<p>Visible</p>'), 'Visible text was rejected.');
pagesCheck(fourcmsPageSlugValid('privacy-policy') && fourcmsPageSlugValid('terms2'),
    'Valid Page slugs were rejected.');
pagesCheck(!fourcmsPageSlugValid('Search') && !fourcmsPageSlugValid('search')
    && !fourcmsPageSlugValid('a--b') && !fourcmsPageSlugValid('a/b'),
    'Invalid or reserved Page slug was accepted.');

$draft = fourcmsPageValidateInput([
    'slug' => 'draft-page', 'title_en' => '', 'content_en' => '',
    'title_de' => '', 'content_de' => '', 'active' => '0',
]);
pagesCheck($draft['active'] === 0 && $draft['content_en'] === '',
    'An incomplete inactive draft could not be saved.');

try {
    fourcmsPageValidateInput([
        'slug' => 'draft-page', 'title_en' => 'Privacy', 'content_en' => '<p>Visible</p>',
        'title_de' => 'Datenschutz', 'content_de' => '<p><br></p>', 'active' => '1',
    ]);
    throw new RuntimeException('An active page with empty German content was accepted.');
} catch (InvalidArgumentException $exception) {
    pagesCheck($exception->getMessage() === 'content_de', 'The wrong localized editor was reported for empty content.');
}

echo "Pages DOM sanitization, URL policy, empty-content validation and draft activation checks passed.\n";
