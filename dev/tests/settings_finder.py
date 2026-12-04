"""Render real ACP settings controls with synthetic labels and exercise them in Chromium."""

from pathlib import Path
import subprocess
import tempfile


PATCHES = Path(__file__).resolve().parents[1] / "patches"
VIEW = r"""<?php
const IN_CP = true;
require 'fourcms-admin-settings.php';
require 'fourcms-admin-settings-view.php';
function fourcmsAdminLabels() { return ['de']; }
function fourcmsAdminEscape($text) { return htmlspecialchars($text); }
$lang = ['yes' => 'Ja', 'no' => 'Nein'];
$setting = [
    'site_name' => 'Galeriename', 'site_email' => 'E-Mail-Adresse',
    'use_smtp' => 'SMTP verwenden', 'smtp_host' => 'SMTP-Server<br>Nur ein Hinweis',
    'smtp_username' => 'SMTP-Benutzername', 'smtp_password' => 'SMTP-Passwort', 'max_thumb_width' => 'Größte Breite',
    'image_sort' => 'Sortierung', 'cat_sort' => 'Sortierung', 'language_dir' => 'Sprache',
];
$stored = ['site_name' => 'Beispielwert', 'smtp_password' => 'nicht-ausgeben', 'use_smtp' => '1'];
$options = ['language_dir' => ['de' => 'Deutsch', 'en' => 'English']];
$sections = fourcmsSettingsSections();
$copy = fourcmsSettingsCopy();
echo '<main class="fourcms-settings">';
fourcmsSettingsFinder($sections, 'general', $copy, fourcmsAdminEscape(...));
echo '<form class="fourcms-settings-form"><div class="fourcms-settings-group">';
foreach ($sections['general'] as $fields) {
    foreach ($fields as $key => $type) {
        fourcmsSettingsField($key, $type, [$stored, [], $options, [], $copy]);
    }
}
echo '</div><button type="submit">Speichern</button></form></main>';
"""

CHECKS = r"""
const form = document.querySelector('form');
const input = document.querySelector('#settings-query');
const finder = document.querySelector('.fourcms-settings-finder');
const list = document.querySelector('#settings-matches');
const notice = finder.querySelector('.fourcms-settings-unsaved');
const site = document.querySelector('#settings-site_name');
const language = document.querySelector('#settings-language_dir');
const event = type => new Event(type, {bubbles:true, cancelable:true});
const warned = () => !window.dispatchEvent(event('beforeunload'));
function check(ok, why) { if (!ok) throw new Error(why); }
function search(query, count) {
    input.value = query;
    input.dispatchEvent(event('input'));
    const matches = [...list.querySelectorAll('li:not([hidden]) a')];
    check(matches.length === count && list.hidden === !count, 'Unexpected results for ' + query);
    return matches;
}
function key(node, key) {
    node.dispatchEvent(new KeyboardEvent('keydown', {key, bubbles:true, cancelable:true}));
}
check(input.labels.length && !input.form && !warned(), 'Search must be separate from saving');
search('Beispielwert', 0);
search('Nur ein Hinweis', 0);
check(finder.textContent.includes('Keine passende'), 'Missing empty state');
check(search('grosste uploads', 1)[0].hash === '#settings-max_thumb_width', 'Accent or section matching');
check(search('Sortierung', 2)[1].textContent.includes('Bilder'), 'Missing section context');
check(search('max_thumb_width', 1)[0].getAttribute('href') ===
    'settings.php?action=modifysettings&section=uploads#settings-max_thumb_width', 'Cross-section URL');
const smtp = search('Versand SMTP-Server', 1)[0];
check(smtp.getAttribute('href') === '#settings-smtp_host', 'Same-section links must preserve edits');
const main = document.querySelector('.fourcms-acp-main');
check(input.clientWidth > 130 && main.scrollWidth <= main.clientWidth && document.documentElement.scrollWidth <= innerWidth, 'Narrow search overflow');
key(input, 'Enter');
check(document.activeElement === smtp, 'Enter must focus the first result');
key(smtp, 'Escape');
check(list.hidden && document.activeElement === input && !input.value, 'Escape must reset search');
language.selectedIndex = 1;
language.dispatchEvent(event('change'));
check(warned() && !notice.hidden, 'Missing select change warning');
language.selectedIndex = 0;
language.dispatchEvent(event('change'));
check(!warned() && notice.hidden, 'Warning after reverting');
const clear = form.querySelector('[name=clear_smtp_password]');
clear.click();
check(warned(), 'Missing checkbox warning');
clear.click();
check(!warned(), 'Stale checkbox warning');
window.dispatchEvent(event('pageshow'));
site.value = 'Geändert';
input.value = 'SMTP verwenden';
setTimeout(() => {
    check(warned() && !list.hidden, 'History values were ignored');
    const choice = list.querySelector('li:not([hidden]) a');
    window.addEventListener('hashchange', () => {
        check(document.activeElement.matches('input[type=radio]:checked'), 'Jump must focus selected radio');
        check(list.hidden && site.value === 'Geändert', 'Jump lost edits or left stale results');
        form.addEventListener('submit', e => e.preventDefault());
        form.dispatchEvent(event('submit'));
        check(!warned(), 'Saving prompted about leaving');
        parent.postMessage('passed', '*');
    }, {once:true});
    choice.click();
}, 0);
"""


def render():
    view = subprocess.check_output(["php"], cwd=PATCHES, input=VIEW, text=True)
    assert "nicht-ausgeben" not in view
    css = "\n".join((PATCHES / name).read_text() for name in (
        "fourcms-tabler.min.css", "fourcms-admin.css", "fourcms-admin-settings.css",
    ))
    script = (PATCHES / "fourcms-admin-settings.js").read_text()
    return view, css, script


def main():
    view, css, script = render()
    with tempfile.TemporaryDirectory(prefix="fourcms-settings-") as folder:
        page = Path(folder) / "index.html"
        # An iframe keeps the narrow layout independent of Chromium's minimum window width.
        for width, theme in ((320, "dark"), (1100, "light")):
            document = (f'<!doctype html><html data-bs-theme="{theme}"><meta charset="utf-8"><style>{css}</style>'
                        f'<body class="fourcms-acp"><header class="fourcms-acp-top"></header><aside></aside>'
                        f'<div class="fourcms-acp-main">{view}</div><script>{script}</script><script>{CHECKS}</script></body></html>')
            # A real document URL keeps fragment navigation inside the child frame.
            (page.parent / "settings.html").write_text(document)
            page.write_text('<!doctype html><body><script>addEventListener("message", e => {'
                            'if (e.source === frames[0] && e.data === "passed") document.body.dataset.result = "passed";'
                            '});</script>' f'<iframe width="{width}" height="840" src="settings.html"></iframe>')
            result = subprocess.run([
                "chromium", "--headless", "--disable-background-networking", "--enable-logging=stderr",
                "--user-data-dir=" + folder + "/profile", "--virtual-time-budget=1000",
                "--dump-dom", page.as_uri(),
            ], capture_output=True, text=True, timeout=30, check=True)
            if '<body data-result="passed">' not in result.stdout:
                raise RuntimeError(result.stderr)
            print(f"Settings search, focus, history and unsaved changes passed at {width}px in {theme} mode.")


if __name__ == "__main__":
    main()
