"""Exercise the actual ACP category view in Chromium without a database or login."""

from html import escape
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
          [10, 0, 'Bögen'], [11, 999, 'Verwaist'], [12, 10, 'Wege'], [13, 10, 'Bild / Text']] as [$id, $parent, $name]) {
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
check(!document.querySelector('.fourcms-category-locate').checkVisibility(), 'Locate shown without a match');
branches[0].open = true;
search('PASSSTRASSEN', 'Stadt|Wege|Passstraßen');
check(document.querySelector('#category-path-hint').hidden, 'Example competes with results');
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
check(document.querySelector('#category-path-hint').checkVisibility(), 'Missing path example on empty search');
check(!document.querySelector('.fourcms-category-unlinked').checkVisibility(), 'Stale orphan heading');
check(document.querySelector('.fourcms-category-results').textContent.includes('Keine'), 'Missing empty state');
reset.click();
check(document.activeElement === input && !input.value, 'Clear did not restore focus');
check(branches[0].open && !branches[1].open, 'Original expansion lost');
search('#3', 'Stadt|Wege|Passstraßen');
input.dispatchEvent(new KeyboardEvent('keydown', {key:'Escape', bubbles:true}));
check(!input.value && branches[0].open && !branches[1].open, 'Escape did not restore tree');
branches[0].open = false;
branches[2].open = true;
search('wege', 'Stadt|Wege|Bögen|Wege');
search('BOG / weg', 'Bögen|Wege');
search('Bild / Text', 'Bögen|Bild / Text');
search('Stadt/Pass', '');
search('stadt / Wege / passstrassen', 'Stadt|Wege|Passstraßen');
const locate = document.querySelector('.fourcms-category-match .fourcms-category-locate');
check(locate.checkVisibility() && locate.getAttribute('aria-label').includes('#3'), 'Missing distinct locate action');
check(!document.querySelector('.fourcms-category-locate').checkVisibility(), 'Ancestor offered as a match');
check(document.documentElement.scrollWidth <= innerWidth, 'Filtered tree overflows');
menu.open = true;
locate.click();
check(!menu.open && !input.value && !locate.checkVisibility(), 'Locate retained menu or search');
check(document.activeElement.textContent === 'Passstraßen' && document.activeElement.checkVisibility(), 'Lost target focus');
check(branches.every(branch => branch.open), 'Target path or unrelated expansion lost');
branches[1].open = false;
search('#2', 'Stadt|Wege');
document.querySelector('.fourcms-category-match .fourcms-category-locate').click();
check(branches[1].open && document.activeElement.textContent === 'Wege', 'Selected branch did not expose children');
menu.open = true;
check(menu.querySelector('form').checkVisibility() && menu.querySelector('.fourcms-category-delete-link').checkVisibility(),
      'Full actions did not return after clearing');
check(innerWidth === Number(frameElement.width), 'Unexpected test viewport');
parent.document.body.dataset.result = 'passed';
"""


def main():
    view = subprocess.check_output(["php"], cwd=PATCHES, input=VIEW, text=True)
    css = "\n".join((PATCHES / name).read_text() for name in (
        "fourcms-tabler.min.css", "fourcms-admin.css", "fourcms-admin-categories.css",
    ))
    script = (PATCHES / "fourcms-admin-categories.js").read_text()
    with tempfile.TemporaryDirectory(prefix="fourcms-category-filter-") as folder:
        page = Path(folder) / "index.html"
        # Chromium clamps narrow top-level windows. A frame gives the ACP an exact viewport.
        for width, theme in ((320, "light"), (1100, "dark")):
            document = (f'<!doctype html><html data-bs-theme="{theme}"><meta charset="utf-8"><style>{css}</style>'
                        f'<body class="fourcms-acp"><main class="fourcms-acp-main">{view}</main>'
                        f'<script>{script}</script><script>{CHECKS}</script></body></html>')
            page.write_text(f'<!doctype html><meta charset="utf-8"><body><iframe width="{width}" height="840" '
                            f'srcdoc="{escape(document)}"></iframe></body>')
            result = subprocess.run([
                "chromium", "--headless", "--disable-background-networking", "--enable-logging=stderr",
                "--user-data-dir=" + folder + "/profile", "--dump-dom", page.as_uri(),
            ], capture_output=True, text=True, timeout=30, check=True)
            if '<body data-result="passed">' not in result.stdout:
                raise RuntimeError(result.stderr)
            print(f"ACP category filter passed at {width}px in {theme} mode.")
    print("Category paths, duplicate names, literal slashes, IDs, orphans, focus and branch restoration passed.")


if __name__ == "__main__":
    main()
