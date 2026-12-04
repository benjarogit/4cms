<?php

declare(strict_types=1);

const IN_CP = true;
require dirname(__DIR__) . '/patches/fourcms-admin-templates.php';

function checkTemplate(bool $ok, string $reason): void
{
    if (!$ok) {
        throw new RuntimeException($reason);
    }
}

foreach (["\n", "\r\n", "\r"] as $eol) {
    foreach (['', "\xEF\xBB\xBF"] as $bom) {
        $text = "\n  Küste &amp; Wege\n\\gallery\\path  \n\n";
        $encoded = $bom . str_replace("\n", $eol, $text);
        $decoded = fourcmsTemplatesDecode($encoded);
        checkTemplate($decoded === ['bom' => $bom, 'eol' => $eol, 'source' => $text], 'Source fidelity');
    }
}
foreach (["\xFF", "a\0b", "a\r\nb\nc", "a\rb\nc", str_repeat('a', FOURCMS_TEMPLATE_LIMIT + 1)] as $invalid) {
    checkTemplate(fourcmsTemplatesDecode($invalid) === null, 'Unsupported source accepted');
}
$large = str_repeat("a\n", intdiv(FOURCMS_TEMPLATE_LIMIT, 2));
checkTemplate(fourcmsTemplatesDecode($large)['source'] === $large, 'Exact disk limit');
checkTemplate(fourcmsTemplatesDraft(str_replace("\n", "\r\n", $large)) === $large, 'Browser newline expansion');
checkTemplate(fourcmsTemplatesDraft($large . 'extra') === $large . 'extra', 'Correctable oversized draft lost');
checkTemplate(fourcmsTemplatesDraft(str_repeat('a', 2 * FOURCMS_TEMPLATE_LIMIT + 1)) === null, 'Transport limit');
echo 'Template text and browser transport checks passed on PHP ', PHP_VERSION, PHP_EOL;
