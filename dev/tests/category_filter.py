"""Exercise the actual ACP category view in Chromium without a database or login."""

from html import escape
from pathlib import Path
import subprocess
import tempfile


PATCHES = Path(__file__).resolve().parents[1] / "patches"
VIEW = r"""<?php
const IN_CP = true, AUTH_ALL = 0, AUTH_USER = 2, AUTH_ACL = 3, AUTH_ADMIN = 9;
const URL_CAT_ID = 'cat_id';
const ROOT_PATH = './';
require 'fourcms-category-policy.php';
require 'fourcms-admin-categories-view.php';
$config = ['language_dir' => 'deutsch'];
$keys = explode(' ', 'all userlevel_registered private userlevel_admin nav_categories_add nav_categories_edit nav_images_add no_categories image images auth_viewcat add_subcategory delete sub_categories save_changes');
$lang = array_combine($keys, $keys);
function fourcmsAdminEscape($text) { return htmlspecialchars($text); }
function fourcmsAdminLabels() { return ['de', 'Deutsch']; }
function fourcmsCategoryHref($url) { return fourcmsAdminEscape($url); }
function fourcmsCategoryOutlineRoute($id) { return "categories.php?action=modifycats&opencat=$id#category-$id"; }
function fourcmsCategoryEditRevision($row) { return hash('sha256', serialize($row)); }
function fourcmsCategoryId($value) { return null; }
function fourcmsCategoryToken() {}
function fourcmsCategoryHeader() {}
function fourcmsCategoryCopy() { return ['invalid_move' => 'Wähle ein gültiges Ziel']; }
function fourcmsCategoryInventory(array &$rows) { return 0; }
function show_admin_footer() {}
$_GET['closeall'] = '1';
$rows = $children = [];
foreach ([[1, 0, 'Stadt'], [2, 1, 'Wege'], [3, 2, 'Passstraßen'], [4, 1, '#Sommer'],
          [10, 0, 'Bögen'], [11, 999, 'Verwaist'], [12, 10, 'Wege'], [13, 10, 'Bild / Text']] as [$id, $parent, $name]) {
    $rows[$id] = ['cat_name' => $name, 'cat_parent_id' => $parent, 'auth_viewcat' => 0];
    $children[$parent][] = $id;
}
"""
LIST = VIEW + r"""
$rows[3]['num_images'] = 2;
$rows[3]['inactive_images'] = 1;
$rows[3]['pending_images'] = 1;
$rows[11]['pending_images'] = 2;
$rows[12]['auth_viewcat'] = AUTH_USER;
fourcmsCategoryList($rows, $children, null, 4);
"""
EDITOR = VIEW + r"""
function fourcmsCategoryPermissions() {
    return array_fill_keys(explode(' ', 'auth_viewcat auth_viewimage auth_download auth_upload auth_directupload auth_vote auth_sendpostcard auth_readcomment auth_postcomment auth_extra'), AUTH_USER);
}
foreach (fourcmsCategoryPermissions() as $key => $value) $lang[$key] = $key;
function fourcmsCategoryBranch($children, $id) { return [2, 3]; }
foreach (explode(' ', 'main_category at_beginning at_end after field_category_name field_hits field_description field_parent cat_order permissions save_changes') as $key) {
    $lang[$key] = $key;
}
$parent = 1;
foreach ([14 => 'Nord', 15 => 'Tal', 16 => 'Fluss', 17 => 'Ufer', 18 => 'Wege'] as $id => $name) {
    $rows[$id] = ['cat_name' => $name, 'cat_parent_id' => $parent, 'auth_viewcat' => AUTH_ALL];
    $children[$parent][] = $id;
    $parent = $id;
}
for ($id = 20; $id < 65; $id++) {
    $rows[$id] = ['cat_name' => str_repeat('Lang', 30), 'cat_parent_id' => 0, 'auth_viewcat' => AUTH_ALL];
    $children[0][] = $id;
}
$rows[2]['auth_download'] = 7;
$rows[2]['cat_hits'] = 0;
$rows[1]['auth_viewcat'] = AUTH_USER;
fourcmsCategoryForm($rows, $children, [
    'auth_download' => 7, 'auth_viewcat' => AUTH_ADMIN, 'auth_vote' => AUTH_ALL,
    'cat_id' => 2, 'cat_name' => 'Wege', 'cat_description' => '', 'cat_hits' => 0,
    'cat_parent_id' => 1, 'cat_position' => 'keep',
], true, ['cat_parent_id' => 'Bitte prüfen']);
"""

CHECKS = r"""
const input = document.querySelector('#category-filter');
const totals = [...document.querySelectorAll('.fourcms-category-totals dd')];
if (totals.map(node => node.textContent.trim().split(' · ')[0]).join(',') !== '8,2,4,2'
    || !totals[2].querySelector('a[href*="validateimages.php"]')) {
    throw new Error('Overview counted nested entries twice or lost the review link');
}
const reset = document.querySelector('.fourcms-category-filter button');
const branches = [...document.querySelectorAll('.fourcms-category-branch')];
function check(ok, reason) {
    if (!ok) throw new Error(reason);
}
const row3 = document.querySelector('#category-3 > .fourcms-category-row');
check(row3.querySelector('.fourcms-category-info .fourcms-category-access-line')
        && row3.querySelector('.fourcms-category-side .fourcms-category-media-cell')
        && row3.querySelector('.fourcms-category-side > .fourcms-category-menu'),
    'Category access, media states and actions lost their separate row regions');
const rowParts = [row3.querySelector('.fourcms-category-info'), row3.querySelector('.fourcms-category-side')]
    .map(node => node.getBoundingClientRect());
check(rowParts[0].right <= rowParts[1].left + 1
        || rowParts[0].bottom <= rowParts[1].top + 1,
    'Category information overlaps the media and action rail');
function search(value, expected) {
    input.value = value;
    input.dispatchEvent(new Event('input', {bubbles:true}));
    const visible = [...document.querySelectorAll('.fourcms-category-name')]
        .filter(link => link.checkVisibility({contentVisibilityAuto:true}))
        .map(link => link.textContent);
    check(visible.join('|') === expected, value + ' returned ' + visible.join('|'));
}
const toggle = branches[0].parentElement.querySelector('.fourcms-branch-toggle');
const expand = document.querySelector('[data-category-expand="open"]');
const collapse = document.querySelector('[data-category-expand="close"]');
const treeMessage = document.querySelector('.fourcms-category-results');
expand.click();
check(branches.every(branch => branch.open) && treeMessage.textContent === 'Alle Zweige sind aufgeklappt.',
    'Expand all did not update and announce the tree');
collapse.click();
check(branches.every(branch => !branch.open) && treeMessage.textContent === 'Alle Zweige sind zugeklappt.',
    'Collapse all did not update and announce the tree');
check(toggle.getAttribute('aria-controls') === branches[0].id, 'Disclosure has no associated branch');
const dialog = document.querySelector('.fourcms-sort-dialog');
const access = dialog.querySelector('[data-move-access]');
const accessBefore = access.querySelector('[data-move-view-before]');
const accessAfter = access.querySelector('[data-move-view-after]');
const childAccess = access.querySelector('[data-move-access-children]');
const cancelMove = dialog.querySelector('[data-cancel-move]');
const parentToggle = dialog.querySelector('#sort-parent-toggle');
const parentQuery = dialog.querySelector('#sort-parent-query');
const moveChoices = dialog.querySelector('.fourcms-parent-results');
const grip = document.querySelector('[data-category-id="10"] .fourcms-sort-handle');
const first = document.querySelector('[data-category-id="1"]');
const transfer = new DataTransfer();
function drag(element, type, clientY = 0) {
    return element.dispatchEvent(new DragEvent(type, {
        bubbles:true, cancelable:true, dataTransfer:transfer, clientY
    }));
}
check(Boolean(grip && input) && grip.checkVisibility() && input.checkVisibility(),
      `Visible tree lacks search or ordering handles (search=${Boolean(input)}, grip=${Boolean(grip)})`);
const gripRow = grip.closest('.fourcms-category-row');
check(!gripRow.draggable && grip.draggable
    && grip.getAttribute('aria-label').startsWith('Ziehen oder Ziel wählen'),
    'Drag affordance and instruction do not identify the same control');
check(!drag(gripRow, 'dragstart') && !gripRow.closest('li').hasAttribute('data-dragging'),
    'Dragging the row instead of its handle started a move');
check(!drag(gripRow.querySelector('.fourcms-category-name'), 'dragstart')
    && !gripRow.closest('li').hasAttribute('data-dragging'),
    'Dragging the category name started a move');
grip.click();
check(dialog.open && dialog.querySelector('[type=submit]').disabled, 'Unchanged order should not submit');
check(access.hidden, 'Same-parent ordering should not need a visibility preview');
check(document.activeElement === parentToggle, 'The placement dialogue did not focus the destination');
cancelMove.click();
drag(grip, 'dragstart');
check(grip.closest('li').hasAttribute('data-dragging'), 'No pickup feedback');
const target = first.querySelector('.fourcms-category-row');
check(!drag(target, 'dragover') && first.dataset.insert === 'before', 'Wrong branch marker');
drag(target, 'drop');
const order = new FormData(dialog.querySelector('form'));
check(dialog.open && order.get('position') === '1' && order.get('cat_id') === '10' &&
    order.get('order_revision') === first.parentElement.dataset.orderRevision, 'Wrong proposed order');
cancelMove.click();
check(!dialog.open && !first.dataset.insert && !grip.closest('li').hasAttribute('data-dragging')
    && first === first.parentElement.firstElementChild, 'Cancel changed tree');
const rowMenu = grip.closest('.fourcms-category-row').querySelector('.fourcms-category-menu');
const rowSummary = rowMenu.querySelector('summary');
const rowBox = rowMenu.parentElement.getBoundingClientRect();
check(getComputedStyle(rowSummary).opacity === '1', 'Actions are hidden on an idle row');
rowMenu.open = true;
check(rowMenu.parentElement.getBoundingClientRect().height === rowBox.height
    && rowMenu.querySelector('.fourcms-category-menu-add-child').checkVisibility(), 'Menu resized the row or hid subcategory creation');
rowMenu.querySelector('[data-move-category]').click();
check(dialog.open && !rowMenu.open, 'Actions menu did not open manual placement');
dialog.close();
check(document.activeElement === rowMenu.querySelector('summary'), 'Cancelling placement lost the menu trigger focus');
const nested = document.querySelector('[data-category-id="2"] > .fourcms-category-row');
const middle = nested.getBoundingClientRect().top + nested.getBoundingClientRect().height / 2;
drag(grip, 'dragstart');
check(!drag(nested, 'dragover', middle) && nested.parentElement.dataset.insert === 'inside', 'Missing nesting marker');
drag(nested, 'drop', middle);
const placement = new FormData(dialog.querySelector('form'));
check(dialog.open && placement.get('destination_parent') === '2'
    && placement.get('target_revision') === nested.parentElement.dataset.targetRevision
    && placement.get('source_view_rule') === '0'
    && !dialog.querySelector('[type=submit]').disabled, 'Wrong nested destination');
const preview = dialog.querySelector('[data-move-preview]');
const name = item => item.querySelector('.fourcms-category-name').textContent;
check(preview.textContent.includes(name(nested.parentElement)) && preview.textContent.endsWith(name(grip.closest('li'))),
    'Wrong path preview');
parentToggle.textContent += ' / ' + 'LongUnbrokenAlbumName'.repeat(20);
check(dialog.scrollWidth <= dialog.clientWidth, 'Long path widened the placement dialog');
parentToggle.click();
check(dialog.open && document.activeElement === parentQuery, 'Destination search closed the dialog or lost focus');
function findMove(value) {
    parentQuery.value = value;
    parentQuery.dispatchEvent(new Event('input'));
    return [...moveChoices.children].map(choice => choice.dataset.id).join(',');
}
check(findMove('wege') === '2', 'The name search offered the moving branch or missed a valid match');
check(findMove('stadt / wege / passstrassen') === '3', 'The full path search missed a nested destination');
check(findMove('#3') === '3', 'The destination search by ID found the wrong category');
moveChoices.firstElementChild.click();
const revisedPlacement = new FormData(dialog.querySelector('form'));
check(revisedPlacement.get('destination_parent') === '3'
    && revisedPlacement.get('target_revision') === document.querySelector('[data-category-id="3"]').dataset.targetRevision
    && revisedPlacement.get('position') === '1' && document.activeElement === parentToggle,
    'Choosing a destination did not update the form and focus');
parentToggle.click();
check(findMove('#0') === '0', 'The destination search lost the top-level option');
moveChoices.firstElementChild.click();
check(preview.textContent === dialog.dataset.root + ' / ' + name(grip.closest('li')), 'Wrong top-level preview');
cancelMove.click();
const parentGrip = first.querySelector(':scope > .fourcms-category-row .fourcms-sort-handle');
drag(parentGrip, 'dragstart');
check(drag(nested, 'dragover', middle), 'Accepted own descendant as a drop target');
drag(parentGrip, 'dragend');
parentGrip.click();
check(!dialog.querySelector('#sort-parent option[value="2"]'), 'Offered own descendant as a destination');
parentToggle.click();
check(findMove('wege') === '12', 'The picker retained choices from the previous source');
moveChoices.firstElementChild.click();
check(!access.hidden && accessBefore.textContent === 'Öffentlich'
    && accessAfter.textContent === 'Nur angemeldet' && !childAccess.hidden,
    'The move did not show inherited restrictions for the category and its branch');
parentToggle.click();
check(findMove('#2') === '', 'The picker offered the source category’s own descendant');
const escapeSearch = new KeyboardEvent('keydown', {key:'Escape', bubbles:true, cancelable:true});
check(!parentQuery.dispatchEvent(escapeSearch) && dialog.open && document.activeElement === parentToggle,
    'Escape did not close the picker and keep the move dialog open');
cancelMove.click();
const initialCount = toggle.title.match(/\((\d+)\)$/)?.[1] ?? '';
check(toggle.getAttribute('aria-label').includes('Stadt'), 'Branch lacks its category name');
check(branches[0].querySelector('summary').hidden, 'Duplicate branch controls');
toggle.scrollIntoView({block:'center'});
const box = toggle.getBoundingClientRect();
check(box.width >= 44 && box.height >= 44 &&
    toggle.contains(document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2)),
    'Branch target is too small or covered');
toggle.click();
check(toggle.getAttribute('aria-expanded') === String(branches[0].open), 'Branch state diverged');
toggle.click();
const scope = document.querySelector('#category-scope');
function choose(value) {
    scope.value = value;
    scope.dispatchEvent(new Event('change', {bubbles:true}));
}
check(scope.options[1].textContent.endsWith('(6)'), 'Pending-only category counted as empty');
choose('pending');
check(!grip.checkVisibility(), 'Filtered list offers reordering');
search('', 'Stadt|Wege|Passstraßen|Verwaist');
check(document.querySelectorAll('.fourcms-category-match').length === 2, 'Wrong pending count');
search('stadt / wege / pass', 'Stadt|Wege|Passstraßen');
choose('restricted');
search('pass', '');
search('', 'Bögen|Wege|Verwaist');
choose('inactive');
search('', 'Stadt|Wege|Passstraßen');
check(document.documentElement.scrollWidth <= innerWidth, 'Inventory overflows');
document.querySelector('.fourcms-category-match .fourcms-category-locate').click();
check(!scope.value && document.activeElement.textContent === 'Passstraßen', 'Locate retained scope');
branches.forEach(branch => { branch.open = false; });
choose('without');
check(document.querySelectorAll('.fourcms-category-match').length === 6, 'Empty filter counted uploads');
reset.click();
check(!scope.value && branches.every(branch => !branch.open), 'Reset lost collapsed branches');
check(!document.querySelector('.fourcms-category-locate').checkVisibility(), 'Locate shown without a match');
branches[0].open = true;
search('PASSSTRASSEN', 'Stadt|Wege|Passstraßen');
check(toggle.textContent === '' && toggle.title.endsWith('(1)'), 'Branch includes filtered children');
check(document.querySelector('#category-path-hint').hidden, 'Example competes with results');
check(document.querySelectorAll('.fourcms-category-match').length === 1, 'Ancestor counted as match');
const menu = document.querySelector('.fourcms-category-match details');
menu.open = true;
check(menu.querySelector('[data-move-category]').checkVisibility()
    && !menu.querySelector('input[name="move"]'), 'Move dialog missing or direct order action remains');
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
check(toggle.title.endsWith('(' + initialCount + ')'), 'Reset lost the full child count');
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
check(menu.querySelector('[data-move-category]').checkVisibility()
    && !menu.querySelector('input[name="move"]')
    && menu.querySelector('.fourcms-category-delete-link').checkVisibility(),
    'Move dialog or other row actions did not return after clearing');
check(innerWidth === Number(frameElement.width), 'Unexpected test viewport');
parent.document.body.dataset.result = 'passed';
"""


PLACEMENT = r"""
function check(ok, reason) {
    if (!ok) throw new Error(reason);
}
const form = document.querySelector('form');
const permissions = [...form.querySelectorAll('.fourcms-category-permissions select')];
check(permissions.length === 10 && new Set(permissions.map(field => field.name)).size === 10,
    'A permission was lost or duplicated');
check(permissions.every(field => field.closest('fieldset').querySelector('legend').textContent
    && field.labels.length), 'Permission grouping lost labels or values');
const submitted = new FormData(form);
check(submitted.get('auth_download') === '7' && submitted.get('auth_viewcat') === '9'
    && submitted.get('auth_vote') === '0' && submitted.get('auth_upload') === '2',
    'Editing must retain mixed permissions including the stored custom value');
const preview = form.querySelector('[data-visibility-preview]');
const access = form.elements.auth_viewcat;
const limit = preview.querySelector('[data-visibility-limited]');
const badge = preview.querySelector('.fourcms-category-visibility');
const savedVisibility = preview.querySelector('[data-saved-visibility]');
const parentEditor = preview.querySelector('[data-visibility-parent]');
check(badge.textContent === 'Zugriff prüfen', 'An invalid parent produced a definite preview');
form.elements.cat_parent_id.dispatchEvent(new Event('change'));
check(badge.textContent === 'Nur Administration' && limit.hidden, 'The stricter local setting determines visibility');
check(savedVisibility.checkVisibility() && savedVisibility.textContent.includes('Nur angemeldet'),
    'The saved visibility was not available alongside the changed draft');
const adminTone = getComputedStyle(access).borderInlineStartColor;
access.value = '0';
access.dispatchEvent(new Event('change'));
check(badge.textContent === 'Nur angemeldet' && !limit.hidden, 'The parent restriction was lost');
check(savedVisibility.hidden, 'Identical saved and draft visibility should be shown once');
check(adminTone !== getComputedStyle(access).borderInlineStartColor, 'Permission colors were not updated');
check(parentEditor.getAttribute('href').endsWith('cat_id=1') && !parentEditor.hidden && parentEditor.target === '_blank',
    'The preview does not link to the limiting parent');
check(form.elements.auth_extra.closest('fieldset').querySelector('legend').textContent === 'Weitere Rechte',
    'Unmapped permission has no fallback group');
check(form.elements.cat_hits.value === '0', 'Editable counter was lost');
const select = form.elements.cat_parent_id;
const toggle = document.querySelector('#category-parent-toggle');
const input = document.querySelector('#category-parent-query');
const results = document.querySelector('.fourcms-parent-results');
const more = results.nextElementSibling;
const position = form.elements.cat_position;
const posted = () => new FormData(form).get('cat_parent_id');
function search(value) {
    input.value = value;
    input.dispatchEvent(new Event('input'));
}
function key(value) {
    return input.dispatchEvent(new KeyboardEvent('keydown', {key:value, bubbles:true, cancelable:true}));
}
check(!select.checkVisibility() && toggle.checkVisibility(), 'Duplicate or missing control');
check(toggle.labels.length && toggle.getAttribute('aria-describedby') === 'category-cat_parent_id-error', 'Label or error lost');
toggle.click();
check(results.children.length === 30 && more.checkVisibility(), 'Missing paging');
more.click();
check(document.activeElement === results.children[30] && !more.checkVisibility(), 'Page focus');
check(document.documentElement.scrollWidth <= innerWidth, 'Long name overflow');
for (const id of [2, 3, 11]) check(!results.querySelector('[data-id="' + id + '"]'), 'Invalid target');
results.scrollTop = 500;
search('Lang');
check(results.scrollTop === 0, 'Stale scroll offset');
search('absent');
check(!results.children.length && form.querySelector('[role=status]').textContent.includes('Keine'), 'Empty state');
check(!key('Enter') && posted() === '1', 'Implicit save');
search('Bild / Text');
check(results.firstChild.dataset.id === '13', 'Literal slash');
check(!key('Escape') && document.activeElement === toggle && posted() === '1', 'Cancel changed placement');
toggle.click();
search('wege');
check(results.children.length === 2 && results.textContent.includes('Stadt › Nord › Tal › Fluss › Ufer › Wege · #18'),
      'Duplicate or deeply nested destination lost');
search('bogen / weg');
check(results.children.length === 1 && results.textContent === 'Bögen › Wege · #12', 'Path mismatch');
check(!key('Enter') && document.activeElement === results.firstChild && posted() === '1', 'Preview changed parent');
results.firstChild.click();
check(posted() === '12' && position.value === 'last' && document.activeElement === toggle, 'Wrong destination');
position.value = 'first';
for (const [id, expected] of [['0','last'], ['1','keep'], ['12','first']]) {
    toggle.click();
    search('#' + id);
    check(results.children.length === 1, 'Inexact ID');
    results.firstChild.click();
    check(posted() === id && position.value === expected, 'Sibling position lost');
    check(badge.textContent === (id === '1' ? 'Nur angemeldet' : 'Öffentlich')
        && limit.hidden === (id !== '1'), 'The preview retained an old parent restriction');
    check(parentEditor.hidden === (id !== '1'), 'The preview retained an old editor link');
}
toggle.click();
select.value = '10';
position.value = 'first';
window.dispatchEvent(new Event('pageshow'));
setTimeout(() => {
    check(toggle.textContent === 'Bögen · #10' && position.value === 'first', 'Stale restored selection');
    check(!position.querySelector('[data-category-parent="10"]').disabled, 'Restored siblings disabled');
    check(results.querySelector('[aria-current]').dataset.id === '10', 'Stale current marker');
    parent.document.body.dataset.result = 'passed';
}, 0);
"""

FALLBACK = r"""
const select = document.querySelector('#category-cat_parent_id');
if (select.checkVisibility() && select.value === '1' && select.labels.length &&
    document.querySelector('.fourcms-category-permission-caption').textContent === 'Gespeicherte Sichtbarkeit' &&
    document.querySelector('[data-visibility-preview] .fourcms-category-visibility').textContent === 'Nur angemeldet' &&
    document.querySelector('[data-visibility-parent]').getAttribute('href').endsWith('cat_id=1') &&
    !document.querySelector('#category-parent-toggle').checkVisibility()) {
    parent.document.body.dataset.result = 'passed';
}
"""

INVALID_NEW_CATEGORY = EDITOR.rsplit("\nfourcmsCategoryForm", 1)[0] + r"""
fourcmsCategoryForm($rows, $children, [
    'cat_id' => 0, 'cat_name' => 'Neue Kategorie', 'cat_description' => '',
    'cat_parent_id' => 0, 'cat_position' => 'last', 'auth_viewcat' => AUTH_ALL,
], false, ['auth_viewcat' => 'Bitte prüfen']);
"""


def exercise(name, source, checks, enhance=True):
    view = subprocess.check_output(["php"], cwd=PATCHES, input=source, text=True)
    css = "\n".join((PATCHES / name).read_text() for name in (
        "fourcms-tabler.min.css", "fourcms-admin.css", "fourcms-admin-categories.css", "fourcms-admin-snackbar.css",
    ))
    script = (PATCHES / "fourcms-admin-categories.js").read_text() if enhance else ""
    with tempfile.TemporaryDirectory(prefix="fourcms-category-filter-") as folder:
        page = Path(folder) / "index.html"
        # Chromium clamps narrow top-level windows. A frame gives the ACP an exact viewport.
        for width, theme in ((320, "light"), (1100, "dark")):
            document = (f'<!doctype html><html data-bs-theme="{theme}"><meta charset="utf-8"><style>{css}</style>'
                        f'<body class="fourcms-acp"><main class="fourcms-acp-main">{view}</main>'
                        '<script>addEventListener("error",e=>parent.document.body.dataset.error=e.error?.stack||e.message)</script>'
                        f'<script>{script}</script><script>{checks}</script></body></html>')
            page.write_text(f'<!doctype html><meta charset="utf-8"><body><iframe width="{width}" height="840" '
                            f'srcdoc="{escape(document)}"></iframe></body>')
            result = subprocess.run([
                "chromium", "--headless", "--disable-background-networking", "--enable-logging=stderr",
                "--user-data-dir=" + folder + "/profile", "--virtual-time-budget=500", "--dump-dom", page.as_uri(),
            ], capture_output=True, text=True, timeout=30, check=True)
            if '<body data-result="passed">' not in result.stdout:
                raise RuntimeError(result.stderr + "\n" + result.stdout[-3000:])
            print(f"ACP category {name} passed at {width}px in {theme} mode.")


if __name__ == "__main__":
    exercise("filter", LIST, CHECKS)
    inherited = LIST.replace(
        "$rows[12]['auth_viewcat'] = AUTH_USER;",
        "$rows[10]['auth_viewcat'] = AUTH_USER;\n$rows[12]['auth_viewcat'] = AUTH_ALL;",
    )
    exercise("inherited visibility", inherited, r"""
        const row = document.querySelector('#category-12');
        const visibility = row.querySelector('.fourcms-category-access-line .fourcms-category-visibility');
        if (row.dataset.viewRule === '0' && row.dataset.viewLevel === '2'
            && visibility.textContent.includes('geerbt')) {
            parent.document.body.dataset.result = 'passed';
        }
    """)
    no_categories = VIEW + "\nfourcmsCategoryList([], [], null, 2);"
    exercise("empty inventory", no_categories, r"""
        const panel = document.querySelector('.fourcms-category-empty');
        if (panel.querySelector('a[href*="addcat"]').checkVisibility()
            && panel.querySelector('a[href*="validateimages.php"]').textContent.includes('2')
            && !document.querySelector('.fourcms-category-totals')) {
            parent.document.body.dataset.result = 'passed';
        }
    """, enhance=False)
    saved = LIST.replace("$_GET['closeall'] = '1';", "").replace(
        "fourcmsCategoryList($rows, $children, null, 4);",
        "fourcmsCategoryList($rows, $children, ['style'=>'success','message'=>'Saved','record'=>4,'created'=>false], 4);",
    )
    exercise("saved position", saved, r"""
        const notice = document.querySelector('#category-result');
        const row = document.querySelector('#category-4');
        const search = document.querySelector('#category-filter');
        const locate = document.querySelector('.fourcms-category-receipt a[href$="#category-4"]');
        // This srcdoc has no save redirect. Simulate arrival at its fragment target.
        notice.focus();
        const focused = document.activeElement === notice;
        search.value = 'Bögen';
        search.dispatchEvent(new Event('input'));
        const filtered = row.hidden;
        locate.click();
        if (focused && notice.textContent.includes('Stadt › #Sommer')
            && filtered && !row.hidden && row.checkVisibility() && search.value === ''
            && document.activeElement === row) {
            parent.document.body.dataset.result = 'passed';
        }
    """)
    moved = LIST.replace(
        "fourcmsCategoryList($rows, $children, null, 4);",
        "fourcmsCategoryList($rows, $children, ['style'=>'success','message'=>'Verschoben','record'=>3,'code'=>'moved'], 4);",
    )
    moved_check = r"""
        const row = document.querySelector('#category-3');
        const receipt = document.querySelector('.fourcms-category-inline-receipt');
        const notice = receipt?.querySelector('#category-result[role=status]');
        if (row.checkVisibility() && row.firstElementChild.nextElementSibling === receipt
            && document.getElementById(row.getAttribute('aria-labelledby'))?.textContent === 'Passstraßen'
            && row.getAttribute('aria-describedby') === notice?.id
            && notice.textContent.includes('Stadt › Wege › Passstraßen')
            && receipt.querySelector('a[href$="categories.php?cat_id=3"]')
            && document.documentElement.scrollWidth <= innerWidth
            && !document.querySelector('.fourcms-category-receipt')) {
            parent.document.body.dataset.result = 'passed';
        }
    """
    exercise("move receipt at destination", moved, moved_check)
    exercise("native move receipt at destination", moved, moved_check, enhance=False)
    exercise("copy gallery link", LIST, r"""
        const row = document.querySelector('#category-1');
        const menu = row.querySelector('.fourcms-category-menu');
        menu.open = true;
        const button = menu.querySelector('[data-copy-category-gallery]');
        const gallery = menu.querySelector('[data-category-gallery-link]');
        const status = document.querySelector('[data-gallery-copied]');
        const fallback = menu.querySelector('[data-copy-category-fallback]');
        const field = fallback.querySelector('input');
        gallery.setAttribute('href', 'https://example.test/4cms/categories.php?cat_id=1&sid=private&l=deutsch');
        let copied;
        let rejected = false;
        Object.defineProperty(navigator, 'clipboard', {
            value: {async writeText(link) {
                if (rejected) throw new DOMException('Denied', 'NotAllowedError');
                copied = link;
            }},
        });
        const expected = 'https://example.test/4cms/categories.php?cat_id=1&l=deutsch';
        (async () => {
            button.focus();
            button.click();
            if (button.getAttribute('aria-disabled') !== 'true' || document.activeElement !== button) return;
            await Promise.resolve();
            if (copied !== expected || !button.checkVisibility() || document.activeElement !== button
                || button.hasAttribute('aria-disabled') || !menu.open
                || status.textContent !== 'Galerielink kopiert.' || !fallback.hidden) return;
            rejected = true;
            button.click();
            await Promise.resolve();
            if (!status.textContent && !fallback.hidden && field.value === expected && document.activeElement === field) {
                parent.document.body.dataset.result = 'passed';
            }
        })();
    """)
    exercise("native gallery link", LIST, r"""
        const menu = document.querySelector('#category-1 .fourcms-category-menu');
        menu.open = true;
        if (menu.querySelector('[data-category-gallery-link]').checkVisibility()
            && !menu.querySelector('[data-copy-category-gallery]').checkVisibility()) {
            parent.document.body.dataset.result = 'passed';
        }
    """, enhance=False)
    reordered = moved.replace("'code'=>'moved'", "'code'=>'ordered'").replace("Verschoben", "Reihenfolge gespeichert")
    exercise("order receipt at destination", reordered, moved_check.replace(
        "&& !document.querySelector('.fourcms-category-receipt')",
        "&& receipt.querySelector('[data-category-result-position]')?.textContent.includes('1 von 1')"
        " && !document.querySelector('.fourcms-category-receipt')",
    ))
    retry = LIST.replace(
        "fourcmsCategoryList($rows, $children, null, 4);",
        "fourcmsCategoryList($rows, $children, null, 4, ['record'=>3,'parent'=>10,'position'=>2,'message'=>'Bitte erneut prüfen']);",
    )
    exercise("move retry", retry, r"""
        const dialog = document.querySelector('.fourcms-sort-dialog');
        const error = dialog.querySelector('[data-move-error]');
        const draft = new FormData(dialog.querySelector('form'));
        if (dialog.open && document.activeElement === error && error.innerText.trim() === 'Bitte erneut prüfen'
            && draft.get('cat_id') === '3' && draft.get('destination_parent') === '10' && draft.get('position') === '2') {
            parent.document.body.dataset.result = 'passed';
        }
    """)
    exercise("move retry when destination is gone", retry.replace("'parent'=>10", "'parent'=>99"), r"""
        const dialog = document.querySelector('.fourcms-sort-dialog');
        const draft = new FormData(dialog.querySelector('form'));
        if (dialog.open && dialog.querySelector('[data-move-error]').innerText.includes('Wähle ein gültiges Ziel')
            && draft.get('destination_parent') === '2' && draft.get('position') === '1'
            && dialog.querySelector('[type=submit]').disabled) {
            parent.document.body.dataset.result = 'passed';
        }
    """)
    exercise("native inventory", LIST, r"""
        const branch = document.querySelector('.fourcms-category-branch');
        const summary = branch.querySelector('summary');
        const open = branch.open;
        summary.click();
        const help = document.querySelector('.fourcms-category-help');
        help.querySelector('summary').click();
        if (summary.checkVisibility() && branch.open !== open
            && help.open && document.querySelector('#category-counts-hint').checkVisibility()
            && !document.querySelector('.fourcms-category-filter').checkVisibility()
            && document.querySelector('.fourcms-category-count[href*="findimages"]')
            && document.querySelector('.fourcms-category-pending[href*="validateimages"]')) {
            parent.document.body.dataset.result = 'passed';
        }
    """, enhance=False)
    exercise("placement", EDITOR, PLACEMENT)
    exercise("native placement", EDITOR, FALLBACK, enhance=False)
    exercise("native invalid visibility", INVALID_NEW_CATEGORY, r"""
        const preview = document.querySelector('[data-visibility-preview]');
        if (document.querySelector('#category-auth_viewcat').value === '' &&
            preview.querySelector('.fourcms-category-visibility').textContent === 'Zugriff prüfen' &&
            preview.querySelector('[data-visibility-parent]').hidden) {
            parent.document.body.dataset.result = 'passed';
        }
    """, enhance=False)
