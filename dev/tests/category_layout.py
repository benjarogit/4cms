"""Check sparse and populated category pages against the shipped gallery CSS."""

from html import escape
from pathlib import Path
import re
import subprocess
import tempfile

PATCHES = Path(__file__).resolve().parents[1] / "patches"


def card(new):
    template = (PATCHES / "fourcms-gallery-thumbnail.html").read_text()
    if not new:
        template = re.sub(r"{if image_is_new}.*?{endif image_is_new}", "", template)
    values = {
        "thumbnail": '<a href="#image"><img width="560" height="374" alt="Art" '
                     'src="data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22/%3E"></a>',
        "image_name": "ÜberlangeBildbezeichnung" * 4,
        "user_name_link": '<a href="#artist">Artist</a>',
        "lang_new": "New",
        "lightbox_button": '<button>Save</button>',
    }
    return "<li>" + re.sub(r"{([^{}]+)}", lambda m: values.get(m[1], ""), template) + "</li>"


CHECK = """
const rect = el => el.getBoundingClientRect();
const frame = document.querySelector('.fourcms-gallery-image-frame');
const caption = document.querySelector('.fourcms-gallery-image-caption');
const grid = document.querySelector('ul');
const count = grid.children.length;
const wide = innerWidth >= 672;
const stacked = rect(caption).top >= rect(frame).bottom - 1;
const fits = document.documentElement.scrollWidth <= innerWidth;
const size = rect(frame).width / rect(grid).width;
const balanced = count !== 4 || innerWidth !== 768 ||
    rect(grid.children[1]).top === rect(grid.children[0]).top &&
    rect(grid.children[2]).top > rect(grid.children[0]).top;
const layout = count === 1 ? stacked !== wide && size > .48 :
    stacked && (innerWidth < 1200 || (count <= 4 ? size > .21 : size < .21));
const button = caption.querySelector('button');
const usable = rect(button).bottom <= rect(caption).bottom + 1 &&
    rect(button).right <= rect(caption).right + 1;
parent.document.querySelector('output').append(fits && layout && balanced && usable ? 'PASS ' :
    JSON.stringify({width:innerWidth,count,fits,layout,balanced,usable,size,stacked}));
"""


def main():
    css = (PATCHES / "fourcms-gallery.css").read_text()
    frames = []
    for width in (320, 768, 1440):
        for count in (1, 2, 3, 4, 9):
            for new in (False, True):
                html = (f'<!doctype html><meta charset="utf-8"><style>{css}</style>'
                        '<body class="fourcms-gallery"><main class="fourcms-gallery-category-page">'
                        '<section class="fourcms-category-images"><ul class="fourcms-gallery-grid">'
                        + card(new) * count + '</ul></section></main><script>' + CHECK + '</script>')
                frames.append(f'<iframe width="{width}" height="900" srcdoc="{escape(html)}"></iframe>')
    with tempfile.TemporaryDirectory(prefix="fourcms-albums-") as folder:
        page = Path(folder) / "index.html"
        page.write_text('<!doctype html><body><output></output>' + ''.join(frames))
        result = subprocess.run([
            "chromium", "--headless", "--disable-background-networking",
            "--user-data-dir=" + folder + "/profile", "--dump-dom", page.as_uri(),
        ], capture_output=True, text=True, timeout=60, check=True)
        report = result.stdout.split("<output>", 1)[1].split("</output>", 1)[0]
        if report.count("PASS ") != len(frames):
            raise RuntimeError(report[-2000:])
        print(f"Passed {len(frames)} category layouts at 320, 768 and 1440 pixels.")


if __name__ == "__main__":
    main()
