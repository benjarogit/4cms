"""Preview or import optional audio and video examples in the local 4cms demo."""

import argparse
import fcntl
import hashlib
import json
import re
import tempfile
from pathlib import Path

from baseline_smoke import BASE
from demo_gallery import (
    DEMO, LOCAL, MARKER, FormValue, catalogue_id, demo_categories, local_admin_client,
    query, request, require, sql_text, verify_local_stack,
)
from demo_review import stage


ART = DEMO / "playback"
PARENT = "Form und Farbe"
ALBUM = "Klang und Bewegung"
DESCRIPTION = "Eine Tonfolge und zwei stumme Animationen in Quer- und Hochformat."
PREFIX = "fourcms-playback-"
TITLES = {
    "tone.wav": "Dreiklang in Farbe",
    "wide.mov": "Sonnenbahn am See",
    "tall.mov": "Kreisbahnen im Hochformat",
}
DIGESTS = {
    "tone.wav": "89c0e7f33fae4edf9971a1497e34730e607a50848e46cd302ebe03c108deea67",
    "tone.jpg": "1f65c13bd0a176fc70eb1430ee861592cfc78d4010ea4bd420099f1965a5d9f1",
    "wide.mov": "e397b4ad3bb0814f1c4713fed1d22269b0ba3092ce97ba5ad7859533c6175935",
    "wide.jpg": "5b372d606079568bde4159e2f1041893665d5ee4e3971b62dda93a2189efa59b",
    "tall.mov": "5cc7993ca93d02a536317104046c05d1004d99c17621b57e80e52ba5991b5074",
    "tall.jpg": "07f7ff33b940121cf2f6d8ee87c437b0bf57026841ec773f90492f26938ada53",
}
RECEIPT = LOCAL / "demo-playback.json"


def thumbnail(name):
    return name.split(".")[0] + ".jpg"


def sources():
    result = {}
    for name, digest in DIGESTS.items():
        path = ART / name
        require(path.resolve() == path and path.is_file(), f"Unexpected demo source: {name}")
        content = path.read_bytes()
        require(hashlib.sha256(content).hexdigest() == digest, f"Changed demo source: {name}")
        result[name] = content
    return result


def inventory_sql():
    parent_description = next(item["description"] for item in demo_categories() if item["name"] == PARENT)
    names = ",".join(sql_text(PREFIX + name) for name in DIGESTS)
    reserved = f"(image_media_file IN ({names}) OR image_thumb_file IN ({names}))"
    return f"""
        SELECT 'settings', COUNT(*) FROM 4images_settings WHERE DATABASE()='fourcms' AND
            ((setting_name='template_dir' AND setting_value='default_960px')
            OR (setting_name='allowed_mediatypes' AND FIND_IN_SET('wav',setting_value)
                AND FIND_IN_SET('mov',setting_value) AND FIND_IN_SET('jpg',setting_value)));
        SELECT 'parent',cat_id FROM 4images_categories
            WHERE BINARY cat_name=BINARY {sql_text(PARENT)} AND cat_parent_id=0
            AND BINARY cat_description=BINARY {sql_text(MARKER + parent_description)}
            AND auth_viewcat=0 AND auth_viewimage=0;
        SELECT 'album',cat_id,cat_parent_id,
            (BINARY cat_name=BINARY {sql_text(ALBUM)}
             AND BINARY cat_description=BINARY {sql_text(MARKER + DESCRIPTION)}
             AND auth_viewcat=0 AND auth_viewimage=0 AND auth_download=2)
            FROM 4images_categories
            WHERE cat_name={sql_text(ALBUM)} OR cat_description={sql_text(MARKER + DESCRIPTION)};
        SELECT 'pending',COUNT(*) FROM 4images_images_temp WHERE {reserved};
        SELECT 'item',image_id,cat_id,HEX(image_media_file),HEX(image_thumb_file),HEX(image_name),
            (image_active=1 AND image_description='' AND image_keywords='' AND image_download_url=''),
            EXISTS(SELECT 1 FROM 4images_wordmatch JOIN 4images_wordlist USING(word_id)
                WHERE 4images_wordmatch.image_id=4images_images.image_id AND name_match=1
                AND word_text=LOWER(SUBSTRING_INDEX(image_name,' ',1)))
            FROM 4images_images WHERE {reserved};
    """


def inventory(rows):
    records = {}
    for line in rows.splitlines():
        kind, *fields = line.split("\t")
        records.setdefault(kind, []).append(fields)
    require(records.get("settings") == [["2"]], "Expected the local default gallery with WAV, MOV and JPEG enabled.")
    require(len(records.get("parent", [])) == 1, "Load the public demo catalogue first.")
    parent = int(records["parent"][0][0])
    albums = records.get("album", [])
    require(len(albums) <= 1 and all(row[1:] == [str(parent), "1"] for row in albums),
            "The playback album has changed or its name is in use.")
    album = int(albums[0][0]) if albums else None
    require(records.get("pending") == [["0"]], "A pending upload uses a reserved filename.")
    installed = {}
    for image, category, media, preview, title, active, indexed in records.get("item", []):
        name, thumb, label = (bytes.fromhex(value).decode("utf-8", "replace") for value in (media, preview, title))
        key = name.removeprefix(PREFIX)
        require(int(category) == album and key in TITLES and key not in installed
                and name == PREFIX + key and thumb == PREFIX + thumbnail(key)
                and label == TITLES[key] and active == "1", "Preserving a changed or conflicting playback entry.")
        require(indexed == "1", "Missing title in the search index. Review the index in the ACP before retrying.")
        installed[key] = int(image)
    return parent, album, installed


def check_receipt(path, album, installed):
    require(not path.is_symlink(), "Unexpected playback receipt link.")
    if path.exists():
        require(path.is_file() and json.loads(path.read_text()) == {"album": album, "items": installed}
                and installed.keys() == TITLES.keys(), "Previously imported examples changed. Preserving the gallery.")


def prepare(root, album, installed, files, apply):
    missing = {}
    for directory in ("media", "thumbnails"):
        base = root / directory
        require(base.resolve() == base and base.is_dir(), f"Unexpected gallery directory: {base}")
        if album is None:
            require(not any(base.glob("*/" + PREFIX + "*")), "Reserved playback files already exist. Review the gallery.")
            continue
        folder = base / str(album)
        require(folder.resolve() == folder and (not folder.exists() or folder.is_dir()),
                f"Unexpected album directory: {folder}")
        for name in TITLES:
            source = name if directory == "media" else thumbnail(name)
            path = folder / (PREFIX + source)
            stage({path: files[source]}, name in installed, False)
            if not path.exists():
                missing[path] = files[source]
    if apply:
        for path in missing:
            path.parent.mkdir(exist_ok=True)
        stage(missing, False, True)


def register(client, album, pending):
    # Use the same server import, thumbnail discovery and search indexing as the ACP.
    route = "/admin/checkimages.php"
    page = request(client, route + f"?action=checkimages&cat_id={album}")
    form = {name: FormValue(name, page).value for name in ("__csrf", "import_ticket")}
    require(all(form.values()), "Missing ACP import form.")
    selected = []
    for name in pending:
        rows = re.findall(r'id="image-import-name-(\d+)">' + re.escape(PREFIX + name) + r'</h3>', page)
        require(len(rows) == 1 and f'id="image-import-select-{rows[0]}"' in page,
                f"The ACP did not offer the expected file: {name}")
        selected.append(("selected[]", rows[0]))
        form[f"title[{rows[0]}]"] = TITLES[name]
    request(client, route + "?action=importfiles", list(form.items()) + selected)


def run(apply):
    files = sources()
    parent, album, installed = inventory(query(inventory_sql()))
    check_receipt(RECEIPT, album, installed)
    root = LOCAL / "site/data"
    prepare(root, album, installed, files, False)
    pending = [name for name in TITLES if name not in installed]
    print(f"{PARENT} / {ALBUM}: {len(installed)} present, {len(pending)} to import.")
    if pending and apply:
        client = local_admin_client()
        if album is None:
            album = int(catalogue_id(ALBUM, DESCRIPTION, 10, parent, 0))
        require(inventory(query(inventory_sql())) == (parent, album, installed),
                "Gallery changed before staging. Run the preview again.")
        prepare(root, album, installed, files, True)
        register(client, album, pending)
        parent_after, album_after, installed = inventory(query(inventory_sql()))
        require((parent_after, album_after) == (parent, album) and installed.keys() == TITLES.keys(),
                "Import incomplete. Review the ACP and run the preview again.")
        prepare(root, album, installed, files, False)
    if apply and not RECEIPT.exists():
        # Keep the original IDs so deleting or moving an imported example is respected.
        with tempfile.TemporaryDirectory(dir=LOCAL) as folder:
            record = Path(folder) / "receipt.json"
            record.write_text(json.dumps({"album": album, "items": installed}) + "\n")
            RECEIPT.hardlink_to(record)
    if album:
        print(f"{BASE}/categories.php?cat_id={album}")
    for name, title in TITLES.items():
        print(title, f"{BASE}/details.php?image_id={installed[name]}" if name in installed else "(planned)")
    if pending and not apply:
        print("Use --apply to import the planned examples.")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--apply", action="store_true", help="Add the missing examples after checking the gallery.")
    args = parser.parse_args()
    verify_local_stack()
    with (LOCAL / "demo-gallery.lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        run(args.apply)


if __name__ == "__main__":
    main()
