"""Check the optional local playback examples and their public search entries."""

import argparse
import http.cookiejar
import json
from pathlib import Path
import sys
import tempfile
import urllib.request

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from baseline_smoke import BASE, FormValue, LocalRedirect, query, request, require
from demo_gallery import MARKER, demo_categories, sql_text, verify_local_stack
from demo_playback import (
    ALBUM, DESCRIPTION, PARENT, PREFIX, TITLES, check_receipt, inventory, inventory_sql,
    prepare, sources, thumbnail,
)


def rejected(check):
    try:
        check()
    except SystemExit:
        return
    raise AssertionError("Expected preservation of modified data.")


def check_database():
    description = next(row["description"] for row in demo_categories() if row["name"] == PARENT)
    tables = ("settings", "categories", "images", "images_temp", "wordlist", "wordmatch")
    schema = "".join(f"CREATE TEMPORARY TABLE sample_{name} LIKE 4images_{name};" for name in tables)
    schema += f"""
        INSERT INTO sample_settings (setting_name,setting_value)
            VALUES ('template_dir','default_960px'),('allowed_mediatypes','jpg,wav,mov');
        INSERT INTO sample_categories (cat_id,cat_name,cat_description)
            VALUES (71,{sql_text(PARENT)},{sql_text(MARKER + description)});
    """
    album = f"""INSERT INTO sample_categories (cat_id,cat_parent_id,cat_name,cat_description,auth_download)
        VALUES (72,71,{sql_text(ALBUM)},{sql_text(MARKER + DESCRIPTION)},2);"""
    entries = ""
    expected = {}
    for index, (name, title) in enumerate(TITLES.items(), 1):
        expected[name] = index
        entries += f"""
            INSERT INTO sample_images
                (image_id,cat_id,image_name,image_description,image_keywords,image_media_file,image_thumb_file)
                VALUES ({index},72,{sql_text(title)},'','','{PREFIX + name}','{PREFIX + thumbnail(name)}');
            INSERT INTO sample_wordlist VALUES ('{title.split()[0].lower()}',{index});
            INSERT INTO sample_wordmatch (image_id,word_id,name_match) VALUES ({index},{index},1);
        """
    inspect = inventory_sql().replace("4images_", "sample_")

    def state(sql):
        return inventory(query(schema + sql + inspect))

    require(state("") == (71, None, {}), "Fresh preview failed.")
    require(state(album + entries) == (71, 72, expected), "Installed inventory failed.")
    for change in (
        "UPDATE sample_categories SET auth_viewcat=9 WHERE cat_id=71;",
        "UPDATE sample_categories SET cat_name='Edited' WHERE cat_id=72;",
        "UPDATE sample_categories SET cat_parent_id=0 WHERE cat_id=72;",
        "UPDATE sample_images SET image_name='Edited' WHERE image_id=1;",
        "UPDATE sample_images SET image_active=0 WHERE image_id=1;",
        "UPDATE sample_images SET cat_id=73 WHERE image_id=1;",
        "DELETE FROM sample_wordmatch WHERE image_id=1;",
        "UPDATE sample_settings SET setting_value='jpg' WHERE setting_name='allowed_mediatypes';",
        f"""INSERT INTO sample_images_temp (image_description,image_keywords,image_media_file)
            VALUES ('','','{PREFIX}tone.wav');""",
    ):
        rejected(lambda: state(album + entries + change))
    print("Album identity, public access, edits, moves, pending names, formats and index checks passed.")


def check_files():
    files = sources()
    installed = dict(zip(TITLES, (1, 2, 3)))
    with tempfile.TemporaryDirectory() as directory:
        root = Path(directory).resolve()
        for name in ("media", "thumbnails"):
            (root / name).mkdir()
        prepare(root, 72, {}, files, False)
        require(not (root / "media/72").exists(), "Preview created an album directory.")
        last = root / "thumbnails/72" / (PREFIX + "tall.jpg")
        last.parent.mkdir()
        last.write_bytes(b"edited")
        rejected(lambda: prepare(root, 72, {}, files, True))
        require(last.read_bytes() == b"edited" and not (root / "media/72").exists(), "Conflict wrote files.")
        last.unlink()
        last.symlink_to(root / "missing")
        rejected(lambda: prepare(root, 72, {}, files, True))
        last.unlink()
        prepare(root, 72, {}, files, True)
        before = {path: path.stat().st_ino for path in root.glob("*/*/*")}
        prepare(root, 72, installed, files, True)
        require(len(before) == 6 and all(p.stat().st_ino == ino for p, ino in before.items()), "Repeat replaced files.")
        last.unlink()
        rejected(lambda: prepare(root, 72, installed, files, True))
        require(not last.exists(), "Deleted thumbnail recreated.")
        record = root / "receipt.json"
        record.write_text(json.dumps({"album": 72, "items": installed}))
        check_receipt(record, 72, installed)
        rejected(lambda: check_receipt(record, None, {}))
        rejected(lambda: check_receipt(record, 72, dict(list(installed.items())[:2])))
    print("Preview, no-clobber writes, links, repeated import and deleted examples passed.")


def check_installed():
    parent, album, installed = inventory(query(inventory_sql()))
    require(parent and album and installed.keys() == TITLES.keys(), "Install all three examples first.")
    client = urllib.request.build_opener(urllib.request.ProxyHandler({}), LocalRedirect(),
                                         urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    files = sources()
    category = request(client, f"/categories.php?cat_id={album}")
    for name, image in installed.items():
        title = TITLES[name]
        require(title in category and f"image_id={image}" in category, "Missing public album entry.")
        for directory, source in (("media", name), ("thumbnails", thumbnail(name))):
            with client.open(f"{BASE}/data/{directory}/{album}/{PREFIX}{source}", timeout=10) as response:
                require(response.read() == files[source], f"Unexpected demo bytes for {source}.")
        token = FormValue("__csrf", request(client, "/search.php")).value
        require(token, "Missing gallery search token.")
        results = request(client, "/search.php", {
            "search_keywords": title.split()[0], "search_terms": "any", "search_fields": "all",
            "show_result": "1", "__csrf": token,
        })
        require(title in results and f"image_id={image}" in results, f"Missing search result for {title}.")
    print("Three public album entries, six media files and three title searches passed.")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--installed", action="store_true", help="Check the local public album and title searches.")
    args = parser.parse_args()
    verify_local_stack()
    check_database()
    check_files()
    if args.installed:
        check_installed()
