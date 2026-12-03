"""Exercise the actual ACP category view in Chromium without a database or login."""

from pathlib import Path
import subprocess
import tempfile


PATCHES = Path(__file__).resolve().parents[1] / "patches"
VIEW = r"""<?php
const IN_CP = true, AUTH_ALL = 0, AUTH_USER = 2, AUTH_ACL = 3, AUTH_ADMIN = 9;
require 'fourcms-admin-categories-view.php';
$config = ['language_dir' => 'deutsch'];
$keys = explode(' ', 'all userlevel_registered private userlevel_admin nav_categories_add images auth_viewcat add_subcategory delete sub_categories');
$lang = array_combine($keys, $keys);
function fourcmsAdminEscape($text) { return htmlspecialchars($text); }
function fourcmsCategoryHref($url) { return fourcmsAdminEscape($url); }
function fourcmsCategoryId($value) { return null; }
function fourcmsCategoryToken() {}
function fourcmsCategoryHeader() {}
function show_admin_footer() {}
$_GET['closeall'] = '1';
$rows = $children = [];
foreach ([[1, 0, 'Stadt'], [2, 1, 'Wege'], [3, 2, 'Passstraßen'], [4, 1, '#Sommer'],
          [10, 0, 'Bögen'], [11, 999, 'Verwaist']] as [$id, $parent, $name]) {
    $rows[$id] = ['cat_name' => $name, 'cat_parent_id' => $parent, 'auth_viewcat' => 0];
    $children[$parent][] = $id;
}
fourcmsCategoryList($rows, $children, null);
"""

CHECKS = r"""
const input = document.querySelector('#category-filter');
const reset = document.querySelector('.fourcms-category-filter button');
const branches = [...document.querySelectorAll('.fourcms-category-branch')];
function check(ok, reason) {
    if (!ok) throw new Error(reason);
}
function search(value, expected) {
    input.value = value;
    input.dispatchEvent(new Event('input', {bubbles:true}));
    const visible = [...document.querySelectorAll('.fourcms-category-name')]
        .filter(link => link.checkVisibility({contentVisibilityAuto:true}))
        .map(link => link.textContent);
    check(visible.join('|') === expected, value + ' returned ' + visible.join('|'));
}
branches[0].open = true;
search('PASSSTRASSEN', 'Stadt|Wege|Passstraßen');
check(document.querySelectorAll('.fourcms-category-match').length === 1, 'Ancestor counted as match');
const menu = document.querySelector('.fourcms-category-match details');
menu.open = true;
check(!menu.querySelector('form').checkVisibility(), 'Move shown without siblings');
check(!menu.querySelector('.fourcms-category-delete-link').checkVisibility(), 'Delete shown on filtered tree');
search('#1', 'Stadt');
search('#Sommer', 'Stadt|#Sommer');
search('bogen', 'Bögen');
search('verwaist', 'Verwaist');
check(document.querySelector('.fourcms-category-unlinked').checkVisibility(), 'Missing orphan heading');
search('absent', '');
check(!document.querySelector('.fourcms-category-unlinked').checkVisibility(), 'Stale orphan heading');
check(document.querySelector('.fourcms-category-results').textContent.includes('Keine'), 'Missing empty state');
reset.click();
check(document.activeElement === input && !input.value, 'Clear did not restore focus');
check(branches[0].open && !branches[1].open, 'Original expansion lost');
search('#3', 'Stadt|Wege|Passstraßen');
input.dispatchEvent(new KeyboardEvent('keydown', {key:'Escape', bubbles:true}));
check(!input.value && branches[0].open && !branches[1].open, 'Escape did not restore tree');
branches[1].open = true;
menu.open = true;
check(menu.querySelector('form').checkVisibility() && menu.querySelector('.fourcms-category-delete-link').checkVisibility(),
      'Full actions did not return after clearing');
document.body.dataset.result = 'passed';
"""


def main():
    view = subprocess.check_output(["php"], cwd=PATCHES, input=VIEW, text=True)
    css = (PATCHES / "fourcms-admin-categories.css").read_text()
    script = (PATCHES / "fourcms-admin-categories.js").read_text()
    with tempfile.TemporaryDirectory(prefix="fourcms-category-filter-") as folder:
        page = Path(folder) / "index.html"
        page.write_text(f'<!doctype html><meta charset="utf-8"><style>{css}</style><body>{view}'
                        f'<script>{script}</script><script>{CHECKS}</script>')
        result = subprocess.run([
            "chromium", "--headless", "--disable-background-networking", "--enable-logging=stderr",
            "--user-data-dir=" + folder + "/profile", "--dump-dom", page.as_uri(),
        ], capture_output=True, text=True, timeout=30, check=True)
        if '<body data-result="passed">' not in result.stdout:
            raise RuntimeError(result.stderr)
    print("Category filter paths, ID and text matching, orphan results and restoration passed.")


if __name__ == "__main__":
    main()
