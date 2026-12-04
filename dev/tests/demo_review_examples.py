"""Check the optional moderation examples with temporary tables and disposable files."""

import argparse
from pathlib import Path
import urllib.request
import sys
import tempfile

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from demo_gallery import MARKER, demo_categories, local_admin_client, request, sql_text
from baseline_smoke import BASE, LocalRedirect
from demo_review import ART, ALBUM, album_condition, DRAFT, UPLOAD, assets, inventory_sql, query, require, stage, verify_local_stack


def check_rows():
    description = next(item["description"] for item in demo_categories() if item["name"] == ALBUM)
    schema = f"""
        CREATE TEMPORARY TABLE sample_categories LIKE 4images_categories;
        CREATE TEMPORARY TABLE sample_images LIKE 4images_images;
        CREATE TEMPORARY TABLE sample_images_temp LIKE 4images_images_temp;
        INSERT INTO sample_categories (cat_id,cat_name,cat_description,auth_viewcat,auth_viewimage)
            VALUES (81,{sql_text(ALBUM)},{sql_text(MARKER + description)},9,9);
    """
    preview = inventory_sql(81).replace("4images_", "sample_")
    apply = inventory_sql(81, install=True).replace("4images_", "sample_")
    counts = "SELECT (SELECT COUNT(*) FROM sample_images),(SELECT COUNT(*) FROM sample_images_temp);"
    cases = [
        ("preview", preview, ["empty", "0\t0"]),
        ("repeat", apply + apply, ["present", "present", "1\t1"]),
        ("visibility changed", "UPDATE sample_categories SET auth_viewcat=0;" + apply, ["unavailable", "0\t0"]),
        ("inactive edited", apply + "UPDATE sample_images SET image_active=1;" + apply,
         ["present", "changed", "1\t1"]),
        ("pending edited", apply + "UPDATE sample_images_temp SET image_name='Edited';" + apply,
         ["present", "changed", "1\t1"]),
        ("rejected", apply + "DELETE FROM sample_images_temp;" + apply, ["present", "changed", "1\t0"]),
        ("moved", apply + "UPDATE sample_images SET cat_id=99;" + apply, ["present", "changed", "1\t1"]),
        ("approved", apply + f"""DELETE FROM sample_images_temp;
            INSERT INTO sample_images (cat_id,image_media_file,image_description,image_keywords)
            VALUES (81,'{UPLOAD[0]}','','');""" + apply, ["present", "changed", "2\t0"]),
        ("filename collision", f"""INSERT INTO sample_images_temp
            (cat_id,image_thumb_file,image_description,image_keywords) VALUES (99,'{DRAFT[0]}','','');""" + apply,
         ["changed", "0\t1"]),
    ]
    for name, statements, expected in cases:
        require(query(schema + statements + counts).splitlines() == expected, f"Unexpected state after {name}")
        print(name, "passed")

    # Catch the rethrown error outside the production block so the same
    # connection can inspect its temporary MyISAM tables and try again.
    failure = apply.replace("BEGIN NOT ATOMIC", """BEGIN NOT ATOMIC
            DECLARE CONTINUE HANDLER FOR SQLEXCEPTION SET @caught=1;
            BEGIN""").replace("END//", "END; END//")
    statements = schema + """
        INSERT INTO sample_images (image_id,cat_id,image_name,image_description,image_keywords)
            VALUES (70,81,'Keep','','');
        ALTER TABLE sample_images_temp ADD CONSTRAINT refuse_upload CHECK (cat_id<>81);
    """ + failure + """
        SELECT @caught,COUNT(*) FROM sample_images WHERE image_id=70 AND image_name='Keep';
        ALTER TABLE sample_images_temp DROP CONSTRAINT refuse_upload;
    """ + counts + apply + counts
    require(query(statements).splitlines() == ["empty", "1\t1", "1\t0", "present", "2\t1"],
            "Failed upload did not preserve existing rows, undo the new draft and permit retry.")
    print("Second insert failure, compensation and retry passed")


def rejected(work):
    try:
        work()
    except SystemExit:
        return
    raise AssertionError("Unexpectedly accepted changed media")


def check_files():
    with tempfile.TemporaryDirectory() as folder:
        root = Path(folder).resolve()
        for directory in ("media/81", "thumbnails/81", "tmp_media", "tmp_thumbnails"):
            (root / directory).mkdir(parents=True)
        files = assets(root, 81)
        require(len(files) == 4, "Expected two images and two thumbnails")
        stage(files, False, False)
        require(not any(path.exists() for path in files), "Preview wrote files")
        last = root / "tmp_thumbnails" / UPLOAD[0]
        last.write_bytes(b"custom")
        rejected(lambda: stage(files, False, True))
        require(last.read_bytes() == b"custom" and sum(path.exists() for path in files) == 1, "Conflict changed files")
        last.unlink()
        last.symlink_to(root / "missing")
        rejected(lambda: stage(files, False, True))
        last.unlink()
        stage(files, False, True)
        before = [path.stat().st_ino for path in files]
        stage(files, True, True)
        require(before == [path.stat().st_ino for path in files], "Repeat replaced media")
        last.unlink()
        rejected(lambda: stage(files, True, True))
        require(not last.exists(), "Recreated removed media")
        print("Preview, collisions, links, repeat and missing media passed")


def check_installed():
    category = query("SELECT cat_id FROM 4images_categories WHERE " + album_condition())
    require(category.isdecimal(), "Expected one installed review album.")
    client = local_admin_client()
    tree = request(client, "/admin/categories.php?action=modifycats")
    require(f'data-category-id="{category}" data-category-states="inactive pending restricted"' in tree,
            "The demo category is missing from the moderation filters.")
    images = request(client, "/admin/images.php?action=findimages&cat_id=" + category)
    queue = request(client, "/admin/validateimages.php?action=validateimages&cat_id=" + category)
    for (filename, title), page, directory in (
        (DRAFT, images, "thumbnails/" + category), (UPLOAD, queue, "tmp_thumbnails"),
    ):
        path = "/data/" + directory + "/" + filename
        require(title in page and path in page, "Missing ACP title or preview.")
        with client.open(BASE + path, timeout=10) as response:
            require(response.read() == (ART / "thumbnails" / filename).read_bytes(), "Unexpected ACP preview.")
    guest = urllib.request.build_opener(urllib.request.ProxyHandler({}), LocalRedirect())
    for route in ("/", "/search.php?search_new_images=1&show_result=1", "/top.php"):
        page = request(guest, route)
        require("data/thumbnails/" in page, "Expected a populated guest listing.")
        require(all(value not in page for value in (ALBUM, *DRAFT, *UPLOAD)), "Demo appeared in a guest listing.")
    print("Installed ACP category, image list, review queue, both JPEG previews and guest listings passed")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--installed", action="store_true", help="Also check the populated local gallery over HTTP.")
    args = parser.parse_args()
    verify_local_stack()
    check_rows()
    check_files()
    if args.installed:
        check_installed()
