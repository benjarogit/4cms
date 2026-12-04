"""Add two optional moderation examples to the dedicated local development gallery."""

import argparse
import fcntl
import hashlib
import json
from pathlib import Path
import tempfile

from demo_gallery import DEMO, LOCAL, MARKER, demo_categories, query, require, sql_text, verify_local_stack


ART = DEMO / "review"
ALBUM = "Interne Auswahl"
DRAFT = ("fourcms-dusk.jpg", "Abend am Bergsee")
UPLOAD = ("fourcms-courts.jpg", "Schatten im Innenhof")
DESCRIPTION = MARKER + "Beispiel für die Bildverwaltung."


def album_condition():
    item = next(row for row in demo_categories() if row["name"] == ALBUM)
    return f"""BINARY cat_name=BINARY {sql_text(ALBUM)}
        AND BINARY cat_description=BINARY {sql_text(MARKER + item['description'])}
        AND auth_viewcat=9 AND auth_viewimage=9"""


def inventory_sql(category, install=False):
    """Check both names across both tables, including uploads already approved or moved."""
    names = ",".join(sql_text(name) for name, _ in (DRAFT, UPLOAD))
    reserved = f"(image_media_file IN ({names}) OR image_thumb_file IN ({names}))"
    checks = []
    inserts = []
    for table, (filename, title), inactive in (
        ("4images_images", DRAFT, True), ("4images_images_temp", UPLOAD, False),
    ):
        fields = {
            "cat_id": str(category), "user_id": "-1", "image_name": sql_text(title),
            "image_description": sql_text(DESCRIPTION), "image_keywords": "''",
            "image_media_file": sql_text(filename), "image_thumb_file": sql_text(filename),
            "image_download_url": "''",
        }
        if inactive:
            fields["image_active"] = "0"
        exact = " AND ".join(f"BINARY {key}=BINARY {value}" for key, value in fields.items())
        prefix = "draft" if inactive else "upload"
        checks.append(f"SELECT COUNT(*),COUNT(CASE WHEN {exact} THEN 1 END) "
                      f"INTO @{prefix}_used,@{prefix}_exact FROM {table} WHERE {reserved};")
        inserts.append(f"INSERT INTO {table} ({','.join(fields)},image_date) "
                       f"SELECT {','.join(fields.values())},UNIX_TIMESTAMP();")
    inspect = "\n".join(checks) + """
        SET @state=CASE
            WHEN COALESCE(@held,0)<>1 OR @album<>1 OR DATABASE()<>'fourcms' THEN 'unavailable'
            WHEN @draft_used=0 AND @upload_used=0 THEN 'empty'
            WHEN @draft_used=1 AND @draft_exact=1
             AND @upload_used=1 AND @upload_exact=1 THEN 'present'
            ELSE 'changed' END;
    """
    # The local MariaDB stack uses MyISAM. On a failed second insert, undo
    # only the draft created by this statement while both tables remain locked.
    apply = f"""
        DELIMITER //
        BEGIN NOT ATOMIC
            DECLARE created_id BIGINT UNSIGNED DEFAULT 0;
            DECLARE EXIT HANDLER FOR SQLEXCEPTION
            BEGIN
                IF created_id > 0 THEN
                    DELETE FROM 4images_images WHERE image_id=created_id;
                END IF;
                RESIGNAL;
            END;
            IF @state='empty' THEN
                {inserts[0]}
                SET created_id=LAST_INSERT_ID();
                {inserts[1]}
            END IF;
        END//
        DELIMITER ;
        {inspect}
    """ if install else ""
    return f"""
        SET @lock_name=SHA2(CONCAT(DATABASE(), ':4cms-review:', '4images_images_temp'),256);
        SET @held=GET_LOCK(@lock_name,2);
        LOCK TABLES 4images_categories READ, 4images_images WRITE, 4images_images_temp WRITE;
        SELECT COUNT(*) INTO @album FROM 4images_categories WHERE cat_id={category} AND {album_condition()};
        {inspect}
        {apply}
        SELECT @state;
        UNLOCK TABLES;
        DO RELEASE_LOCK(@lock_name);
    """


def assets(root, category):
    checksums = json.loads((ART / "checksums.json").read_text())
    result = {}
    for filename, pending in ((DRAFT[0], False), (UPLOAD[0], True)):
        for folder in ("media", "thumbnails"):
            key = folder + "/" + filename
            source = ART / key
            require(source.resolve() == source and source.is_file(), f"Unexpected source: {key}")
            content = source.read_bytes()
            require(hashlib.sha256(content).hexdigest() == checksums.get(key), f"Artwork mismatch: {key}")
            directory = root / ("tmp_" + folder) if pending else root / folder / str(category)
            require(directory.resolve() == directory and directory.is_dir(), f"Unexpected directory: {directory}")
            result[directory / filename] = content
    return result


def stage(files, existing, apply):
    missing = []
    for path, content in files.items():
        require(not path.is_symlink(), f"Unexpected link: {path}")
        if path.exists():
            require(path.is_file() and path.read_bytes() == content, f"Preserving different file: {path}")
        else:
            require(not existing, f"Existing example has missing media: {path}")
            missing.append(path)
    if apply:
        for path in missing:
            with tempfile.TemporaryDirectory(prefix=".review-demo-", dir=path.parent) as folder:
                source = Path(folder) / path.name
                source.write_bytes(files[path])
                source.chmod(0o644)
                path.hardlink_to(source)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--apply", action="store_true", help="Create the pair after checking the local gallery.")
    args = parser.parse_args()
    verify_local_stack()
    with (LOCAL / "demo-gallery.lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        album = query("SELECT cat_id FROM 4images_categories WHERE " + album_condition())
        require(album.isdecimal() and int(album) > 0, "Expected one administrator-only demo album. Load the catalogue first.")
        category = int(album)
        state = query(inventory_sql(category))
        require(state in {"empty", "present"}, f"Review examples unavailable or changed ({state}). Preserving existing data.")
        files = assets(LOCAL / "site/data", category)
        stage(files, state == "present", args.apply)
        if state == "empty" and args.apply:
            require(query(inventory_sql(category, install=True)) == "present",
                    "Could not verify both examples. Inspect the category and staged files before retrying.")
            state = "created"
        print(f"{ALBUM} (#{category}): {state}")
        if state == "empty":
            print("Use --apply to add one inactive image and one pending upload.")
        else:
            print(f"/admin/images.php?action=findimages&cat_id={category}")
            print(f"/admin/validateimages.php?action=validateimages&cat_id={category}")


if __name__ == "__main__":
    main()
