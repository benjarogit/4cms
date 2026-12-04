"""Exercise the rendered template comparison with the shipped ACP styles and script."""

from html import escape
from pathlib import Path
import subprocess
import tempfile

PATCHES = Path(__file__).resolve().parents[1] / "patches"
VIEW = r"""<?php
const IN_CP = true, ROOT_PATH = '../';
require 'fourcms-admin-templates-view.php';
function fourcmsAdminLabels() { return ['de']; }
function fourcmsAdminEscape($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function show_admin_header($extra) {}
function show_admin_footer() {}
function csrf_form_input() { return ''; }
$csrf_protection_enable = $csrf_protection_backend = false;
$site_sess = new class {
    function url($url, $separator) { return $url; }
};
$prefix = "\n" . str_repeat("<p>Über den Pass &amp; zurück</p>\n", 98);
$suffix = str_repeat("\n<footer>Ende</footer>", 40) . "\n";
fourcmsTemplatesView([
    'folders' => ['Galerie'], 'active' => 'Galerie', 'folder' => 'Galerie', 'files' => ['media/bild.html'],
    'q' => 'bild', 'file' => 'media/bild.html', 'source' => $prefix . 'Vorher' . $suffix,
    'draft' => $prefix . 'Nachher' . $suffix, 'writable' => true, 'revision' => 'fixture',
    'proof' => 'fixture', 'message' => '',
]);
"""

CHECKS = r"""
function check(ok, reason) {
    if (!ok) throw new Error(reason);
}
const button = document.querySelector('[data-template-difference]');
const saved = document.getElementById('templates-saved');
const draft = document.getElementById('templates-content');
check(innerWidth === Number(frameElement.width), 'Incorrect test width');
check(document.documentElement.scrollWidth <= innerWidth, 'Comparison overflows');
check(button.dataset.templateDifference === '100', 'Wrong first changed line');
check(saved.readOnly && draft.readOnly && draft.value.startsWith('\n<p>Über den Pass &amp; zurück</p>\n'),
      'Literal source or first newline lost');
const before = new FormData(draft.form).get('content');
check(before === draft.value && draft.form.querySelector('[value="edittemplate"]').formNoValidate,
      'Cannot return to editing without confirmation');
if (frameElement.dataset.enhanced === 'yes') {
    check(button.checkVisibility(), 'Jump unavailable');
    button.click();
    check(document.activeElement === draft, 'Keyboard focus lost');
    for (const [area, expected] of [[saved, 'Vorher'], [draft, 'Nachher']]) {
        check(area.value.slice(area.selectionStart, area.selectionEnd) === expected, 'Incorrect line selection');
        const y = 99 * parseFloat(getComputedStyle(area).lineHeight) - area.scrollTop;
        check(y >= 0 && y < area.clientHeight, 'Selected line outside pane');
    }
    check(new FormData(draft.form).get('content') === before, 'Jump altered submitted source');
} else {
    check(!button.checkVisibility() && draft.form.querySelector('[value="savetemplate"]').checkVisibility(),
          'Script-free comparison lost its save action or exposed an inert control');
}
parent.document.body.dataset.result = 'passed';
"""


def main():
    view = subprocess.check_output(["php"], cwd=PATCHES, input=VIEW, text=True)
    css = "\n".join((PATCHES / name).read_text() for name in ("fourcms-tabler.min.css", "fourcms-admin.css"))
    script = (PATCHES / "fourcms-admin-templates.js").read_text()
    with tempfile.TemporaryDirectory(prefix="fourcms-template-review-") as folder:
        page = Path(folder) / "index.html"
        for width, theme in ((320, "light"), (1440, "dark")):
            for enhanced in ("no", "yes"):
                document = (f'<!doctype html><html data-bs-theme="{theme}"><meta charset="utf-8"><style>{css}</style>'
                            f'<body class="fourcms-acp"><main class="fourcms-acp-main">{view}</main>'
                            f'<script>{script if enhanced == "yes" else ""}</script><script>{CHECKS}</script></body></html>')
                page.write_text(f'<!doctype html><meta charset="utf-8"><body><iframe width="{width}" height="850" '
                                f'data-enhanced="{enhanced}" srcdoc="{escape(document)}"></iframe></body>')
                result = subprocess.run([
                    "chromium", "--headless", "--disable-background-networking", "--enable-logging=stderr",
                    "--user-data-dir=" + folder + "/profile", "--dump-dom", page.as_uri(),
                ], capture_output=True, text=True, timeout=30, check=True)
                if '<body data-result="passed">' not in result.stdout:
                    raise RuntimeError(result.stderr)
                print(f"Template review passed at {width}px, {theme}, enhanced={enhanced}.")


if __name__ == "__main__":
    main()
