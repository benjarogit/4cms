<?php
// Home page ranks, section ordering and box fallbacks without a database.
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
class FakeSession { public function url($path, $glue = '&') { return '/' . ltrim($path, '/'); } }
function check($cond, $msg) { if (!$cond) { fwrite(STDERR, $msg . "\n"); exit(1); } }

function fourcmsGalleryHomeRanks(array $config): array
{
    $rank = static function (string $key, int $default) use ($config): int {
        $value = $config[$key] ?? '';
        return is_numeric($value) ? max(0, min(5, (int) $value)) : $default;
    };
    return [
        'popular' => $rank('home_popular_order', 2),
        'latest' => $rank('home_latest_order', 3),
        'categories' => $rank('home_categories_order', 4),
        'box' => $rank('home_box_order', 0),
    ];
}

function fourcmsGalleryHomeBox(array $config, array $lang): array
{
    $ids = [];
    foreach (explode(',', (string) ($config['home_box_categories'] ?? '')) as $id) {
        if (preg_match('/\A[1-9][0-9]{0,9}\z/', trim($id)) === 1) {
            $ids[] = (int) $id;
        }
    }
    $title = trim((string) ($config['home_box_title'] ?? ''));
    if ($title === '') {
        $title = match ($config['language_dir'] ?? '') {
            'deutsch' => 'Bilder aus ausgewählten Kategorien',
            'spanish' => 'Imágenes de categorías seleccionadas',
            default => 'Images from selected categories',
        };
    }
    if ($ids === [] || !isset($GLOBALS['site_db'])) {
        return ['', $title];
    }
    return ['', $title];
}

function fourcmsGalleryHomeSections($site_template, array $config, array $lang, string $newImages, array $labels, $site_sess): void
{
    $ranks = fourcmsGalleryHomeRanks($config);
    $popular = (string) ($site_template->val_cache['fourcms_gallery_popular_images'] ?? '');
    $categories = (string) ($site_template->val_cache['categories'] ?? '');
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    [$boxHtml, $boxTitle] = fourcmsGalleryHomeBox($config, $lang);
    $blocks = [
        'popular' => [$ranks['popular'], $popular === '' ? '' : '<section id="popular">popular</section>'],
        'latest' => [$ranks['latest'], '<section id="latest">latest</section>'],
        'categories' => [$ranks['categories'], $categories === '' ? '' : '<section id="categories">categories</section>'],
        'box' => [$ranks['box'], $boxHtml],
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
        'fourcms_home_show_box' => $ranks['box'] > 0 && $boxHtml !== '',
        'fourcms_home_box_label' => htmlspecialchars($boxTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
    ]);
    $site_template->register_vars('fourcms_home_show_spotlight', (string) ($config['home_spotlight'] ?? '1') !== '0');
}

$lang = ['top_images' => 'Top', 'new_images' => 'New', 'categories' => 'Categories'];
$labels = ['Explore', 'To ranking', 'All new'];
$session = new FakeSession();

$ranks = fourcmsGalleryHomeRanks([]);
check($ranks === ['popular' => 2, 'latest' => 3, 'categories' => 4, 'box' => 0], 'default ranks');
$ranks = fourcmsGalleryHomeRanks(['home_popular_order' => '99', 'home_latest_order' => '-1', 'home_categories_order' => '5', 'home_box_order' => '1']);
check($ranks === ['popular' => 5, 'latest' => 0, 'categories' => 5, 'box' => 1], 'clamped ranks with box');

$t = new FakeTemplate();
$t->val_cache['fourcms_gallery_popular_images'] = '<ul>pop</ul>';
$t->val_cache['categories'] = '<div>cats</div>';
fourcmsGalleryHomeSections($t, [], $lang, '<ul>new</ul>', $labels, $session);
check(strpos($t->registered['fourcms_home_sections'], 'id="popular"') < strpos($t->registered['fourcms_home_sections'], 'id="latest"'), 'default order');
check($t->registered['fourcms_home_show_box'] === false, 'box hidden by default');
check($t->registered['fourcms_home_show_spotlight'] === true, 'slider on by default');

$t = new FakeTemplate();
$t->val_cache['fourcms_gallery_popular_images'] = '<ul>pop</ul>';
$t->val_cache['categories'] = '<div>cats</div>';
fourcmsGalleryHomeSections($t, ['home_spotlight' => '0', 'home_popular_order' => '5', 'home_latest_order' => '1', 'home_categories_order' => '0', 'home_box_order' => '2', 'home_box_categories' => '12,13'], $lang, '<ul>new</ul>', $labels, $session);
check(strpos($t->registered['fourcms_home_sections'], 'id="latest"') < strpos($t->registered['fourcms_home_sections'], 'id="popular"'), 'custom order');
check(strpos($t->registered['fourcms_home_sections'], 'id="categories"') === false, 'hidden categories');
check($t->registered['fourcms_home_show_spotlight'] === false, 'slider hidden');
check($t->registered['fourcms_home_show_box'] === false, 'box without database or images stays hidden');
check($t->registered['fourcms_home_box_label'] === 'Images from selected categories', 'default box title');

$t = new FakeTemplate();
$t->val_cache['fourcms_gallery_popular_images'] = '<ul>pop</ul>';
fourcmsGalleryHomeSections($t, ['home_popular_order' => '', 'home_latest_order' => '', 'home_categories_order' => '', 'home_box_order' => ''], $lang, '<ul>new</ul>', $labels, $session);
check(strpos($t->registered['fourcms_home_sections'], 'id="popular"') < strpos($t->registered['fourcms_home_sections'], 'id="latest"'), 'empty values use defaults');
echo "home sections ordering passed\n";
