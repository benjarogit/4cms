<?php

declare(strict_types=1);

define('ROOT_PATH', './');
define('GUEST', -1);
define('USER_AWAITING', 1);
define('USER', 2);
define('URL_IMAGE_ID', 'image_id');
define('URL_CAT_ID', 'cat_id');
define('URL_USER_ID', 'user_id');
$config = ['seo_urls_enabled' => '1'];
$script_url = 'https://gallery.example.test/collection';
$cat_cache = [12 => ['cat_name' => 'Fluss & Täler']];
$user_info = ['user_id' => 8, 'user_level' => USER, 'user_name' => 'Élodie'];
$GLOBALS['fourcms_seo_media_names'] = [42 => 'Frühstück & Kaffee'];
require dirname(__DIR__) . '/patches/fourcms-pages.php';
require dirname(__DIR__) . '/patches/fourcms-seo.php';
require dirname(__DIR__) . '/patches/fourcms-language.php';

function routeCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$album = fourcmsSeoNormalizeLink('./categories.php?cat_id=12&page=3&l=deutsch#results');
routeCheck($album === 'https://gallery.example.test/collection/album/12-fluss-taeler/?page=3#results',
    'Album route, readable slug, query or fragment did not round-trip.');
$media = fourcmsSeoNormalizeLink('./details.php?image_id=42&mode=search&from_search_page=2');
routeCheck($media === 'https://gallery.example.test/collection/media/42-fruehstueck-kaffee/?mode=search&from_search_page=2',
    'Media record route did not retain its context query.');
$member = fourcmsSeoNormalizeLink('./member.php?action=showprofile&user_id=8');
routeCheck($member === 'https://gallery.example.test/collection/user/8-elodie/',
    'Member route did not use the stable ID and readable slug.');
$search = fourcmsSeoNormalizeLink('./search.php?search_keywords=blue+hour&search_tag=id-12&page=2');
routeCheck($search === 'https://gallery.example.test/collection/search/?search_keywords=blue%20hour&search_tag=id-12&page=2',
    'Search route dropped its criteria or pagination.');
$ranking = fourcmsSeoNormalizeLink('./top.php?rank=rating&cat_id=12&page=2');
routeCheck($ranking === 'https://gallery.example.test/collection/top/rating/?cat_id=12&page=2',
    'Ranking route did not retain its album and page scope.');
$account = fourcmsSeoNormalizeLink('./member.php?action=editprofile');
routeCheck($account === 'https://gallery.example.test/collection/account/',
    'Account action did not resolve to its named route.');
$external = 'https://example.test/details.php?image_id=42';
routeCheck(fourcmsSeoNormalizeLink($external) === $external, 'External URL was rewritten.');

routeCheck(fourcmsLanguageFromHeader('fr-CA, de-DE;q=0.9, en;q=0.8') === 'deutsch',
    'Browser language detection did not choose the first supported language.');
routeCheck(fourcmsLanguageFromHeader('en-US,en;q=0.9') === 'english',
    'English browser preference was not recognized.');
routeCheck(fourcmsLanguageFromHeader('es-ES, fr;q=0.8') === 'english',
    'Unsupported browser languages did not fall back to English.');
routeCheck(fourcmsLanguageSafeReturn('//evil.example/path') === 'index.php',
    'Protocol-relative return destination was accepted.');
routeCheck(fourcmsLanguageSafeReturn('https://evil.example/path') === 'index.php',
    'Absolute external return destination was accepted.');
routeCheck(fourcmsLanguageReturnWithoutOverride('/album/12-fluss-taeler/?page=3&l=english#results')
    === '/album/12-fluss-taeler/?page=3#results', 'Language selection retained a stale legacy l override.');

$config['seo_urls_enabled'] = '0';
routeCheck(fourcmsSeoNormalizeLink('./search.php?search_keywords=blue') === './search.php?search_keywords=blue',
    'Disabling SEO URLs did not preserve the legacy link.');

echo "Public route mapping, language detection, preference-return validation and legacy fallback checks passed.\n";
