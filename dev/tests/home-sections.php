<?php
// Home page section ordering and visibility without a database.
define('ROOT_PATH', '/');
class FakeTemplate {
    public array $val_cache = [];
    public array $registered = [];
    public function register_vars($name, $value = null) {
        if (is_array($name)) { $this->registered = array_merge($this->registered, $name); $this->val_cache = array_merge($this->val_cache, $name); }
        else { $this->registered[$name] = $value; $this->val_cache[$name] = $value; }
    }
    public function un_register_vars($list) { foreach (explode(',', $list) as $v) unset($this->val_cache[trim($v)]); }
}
class FakeSession { public function url($path, $glue = "&") { return "/" . ltrim($path, "/"); } }
function check($cond, $msg) { if (!$cond) { fwrite(STDERR, $msg . "\n"); exit(1); } }

function fourcmsGalleryHomeSections($site_template, array $config, array $lang, string $newImages, array $labels, $site_sess): void
{
    $order = static function (string $key, int $default) use ($config): int {
        $value = $config[$key] ?? '';
        return is_numeric($value) ? max(0, min(4, (int) $value)) : $default;
    };
    $ranks = [
        'popular' => $order('home_popular_order', 2),
        'latest' => $order('home_latest_order', 3),
        'categories' => $order('home_categories_order', 4),
    ];
    $popular = (string) ($site_template->val_cache['fourcms_gallery_popular_images'] ?? '');
    $categories = (string) ($site_template->val_cache['categories'] ?? '');
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $topUrl = $escape((string) $site_sess->url(ROOT_PATH . 'top.php'));
    $latestUrl = $escape((string) $site_sess->url(ROOT_PATH . 'search.php?search_new_images=1'));
    $popularLink = $escape((string) ($labels[1] ?? ''));
    $latestLink = $escape((string) ($labels[2] ?? ''));
    $blocks = [
        'popular' => [$ranks['popular'], $popular === '' ? '' :
            '<section class="fourcms-gallery-section" aria-labelledby="fourcms-gallery-popular">'
            . '<div class="fourcms-gallery-section-heading"><h2 id="fourcms-gallery-popular" tabindex="-1">'
            . $escape((string) ($lang['top_images'] ?? '')) . '</h2><a href="' . $topUrl . '" title="' . $popularLink
            . '"><span class="fourcms-shelf-label">' . $popularLink . '</span> <span aria-hidden="true">→</span></a></div>'
            . $popular . '</section>'],
        'latest' => [$ranks['latest'],
            '<section class="fourcms-gallery-section" aria-labelledby="fourcms-gallery-latest">'
            . '<div class="fourcms-gallery-section-heading"><h2 id="fourcms-gallery-latest" tabindex="-1">'
            . $escape((string) ($lang['new_images'] ?? '')) . '</h2><a href="' . $latestUrl . '" title="' . $latestLink
            . '"><span class="fourcms-shelf-label">' . $latestLink . '</span> <span aria-hidden="true">→</span></a></div>'
            . $newImages . '</section>'],
        'categories' => [$ranks['categories'], $categories === '' ? '' :
            '<section class="fourcms-gallery-section" aria-labelledby="fourcms-gallery-categories">'
            . '<h2 id="fourcms-gallery-categories">' . $escape((string) ($lang['categories'] ?? '')) . '</h2>'
            . $categories . '</section>'],
    ];
    $keys = array_keys($blocks);
    $base = array_flip($keys);
    usort($keys, static fn(string $a, string $b): int => ($blocks[$a][0] <=> $blocks[$b][0]) ?: ($base[$a] <=> $base[$b]));
    $html = '';
    foreach ($keys as $key) {
        if ($blocks[$key][0] > 0) {
            $html .= $blocks[$key][1];
        }
    }
    $site_template->register_vars([
        'fourcms_home_sections' => $html,
        'fourcms_home_show_popular' => $ranks['popular'] > 0 && $popular !== '',
        'fourcms_home_show_latest' => $ranks['latest'] > 0,
        'fourcms_home_show_categories' => $ranks['categories'] > 0 && $categories !== '',
    ]);
    $site_template->register_vars('fourcms_home_show_spotlight', (string) ($config['home_spotlight'] ?? '1') !== '0');
}

$lang = ['top_images' => 'Top', 'new_images' => 'New', 'categories' => 'Categories'];
$labels = ['Explore', 'To ranking', 'All new'];
$session = new FakeSession();
function run(array $config, FakeTemplate $t, $session, $lang, $labels) {
    $t->val_cache['fourcms_gallery_popular_images'] = '<ul id="pop"></ul>';
    $t->val_cache['categories'] = '<div id="cats"></div>';
    fourcmsGalleryHomeSections($t, $config, $lang, '<ul id="new"></ul>', $labels, $session);
    return $t;
}
$t = run([], new FakeTemplate(), $session, $lang, $labels);
check(strpos($t->registered['fourcms_home_sections'], 'fourcms-gallery-popular') < strpos($t->registered['fourcms_home_sections'], 'fourcms-gallery-latest'), 'default order');
check(strpos($t->registered['fourcms_home_sections'], 'fourcms-gallery-latest') < strpos($t->registered['fourcms_home_sections'], 'fourcms-gallery-categories'), 'default categories last');
check($t->registered['fourcms_home_show_spotlight'] === true && $t->registered['fourcms_home_show_popular'] === true, 'default flags');
$t = run(['home_spotlight' => '0', 'home_popular_order' => '3', 'home_latest_order' => '1', 'home_categories_order' => '0'], new FakeTemplate(), $session, $lang, $labels);
check(strpos($t->registered['fourcms_home_sections'], 'fourcms-gallery-latest') < strpos($t->registered['fourcms_home_sections'], 'fourcms-gallery-popular'), 'custom order');
check(strpos($t->registered['fourcms_home_sections'], 'fourcms-gallery-categories') === false, 'hidden categories');
check($t->registered['fourcms_home_show_spotlight'] === false && $t->registered['fourcms_home_show_categories'] === false, 'custom flags');
$t = run(['home_spotlight' => '', 'home_popular_order' => '', 'home_latest_order' => '', 'home_categories_order' => ''], new FakeTemplate(), $session, $lang, $labels);
check(strpos($t->registered['fourcms_home_sections'], 'fourcms-gallery-popular') < strpos($t->registered['fourcms_home_sections'], 'fourcms-gallery-latest'), 'empty values fall back to defaults');
check($t->registered['fourcms_home_show_spotlight'] === true, 'empty spotlight shows the slider');
$t = run(['home_popular_order' => '99', 'home_latest_order' => '-1', 'home_categories_order' => '2'], new FakeTemplate(), $session, $lang, $labels);
check(strpos($t->registered['fourcms_home_sections'], 'fourcms-gallery-categories') < strpos($t->registered['fourcms_home_sections'], 'fourcms-gallery-popular'), 'clamped order');
check(strpos($t->registered['fourcms_home_sections'], 'fourcms-gallery-latest') === false, 'clamped hidden latest');
echo "home sections ordering passed\n";
