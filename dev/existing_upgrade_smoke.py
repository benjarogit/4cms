"""Rehearse a 4images 1.11 upgrade and recovery without a schema migration."""

import argparse
from contextlib import ExitStack
import hashlib
import json
import os
from pathlib import Path
import secrets
import subprocess
import tempfile
from urllib.parse import urlencode
import zipfile

from baseline_smoke import FormValue, require
from installer_smoke import ROOT, container, execute, stage, wait_for
from media_snapshot import backup as backup_media, restore as restore_media
from migration_smoke import pixel


def gallery_config(schema, db_password):
    return (
        "<?php\n"
        "date_default_timezone_set('UTC');\n"
        "$db_servertype = 'mysqli';\n$db_host = '127.0.0.1';\n"
        f"$db_name = '{schema}';\n$db_user = 'upgrade_gallery';\n$db_password = '{db_password}';\n"
        "$table_prefix = 'gallery_';\ndefine('4IMAGES_ACTIVE', 1);\n"
    ).encode()


def seed_media(site):
    files = {
        "data/media/9/koeln.png": pixel((22, 92, 176)),
        "data/thumbnails/9/koeln-thumb.png": pixel((4, 50, 81)),
        "data/media/9/big/koeln.png": pixel((0, 132, 130)),
        "data/tmp_media/pending.png": pixel((76, 80, 122)),
        "data/tmp_thumbnails/pending-thumb.png": pixel((41, 12, 72)),
    }
    for name, body in files.items():
        path = site / name
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_bytes(body)
    (site / "data/media/12").mkdir()
    return files


def gallery_probe(database, site, php_image, media, password, modern):
    with ExitStack() as website:
        web = container(
            website, "--network", f"container:{database}", "--tmpfs", "/var/www/html/cache:mode=1777",
            "--mount", f"type=bind,source={site},target=/var/www/html,readonly", php_image,
        )
        curl = ["docker", "exec", web, "curl", "--silent", "--show-error", "--fail", "--max-time", "5",
                "--noproxy", "*", "--connect-to", "4cms.localhost:8411:127.0.0.1:80"]
        base = "http://4cms.localhost:8411"
        wait_for(
            lambda: subprocess.run([*curl, base + "/"], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL).returncode == 0,
            "existing gallery",
        )
        page = execute([*curl, base + "/details.php?image_id=15"])
        require("Größe" in page and "Motive in Köln" in page and "koeln.png" in page,
                "The installed catalogue did not yield the expected image and text.")
        require(("fourcms-gallery-detail" in page) == modern,
                "The image detail page did not use the expected original or updated template.")
        published = ("data/media/9/koeln.png", "data/thumbnails/9/koeln-thumb.png")
        for path in published:
            response = subprocess.check_output([*curl, f"{base}/{path}"])
            require(response == media[path], "An HTTP media response differs from the original catalogue file.")

        for attempt in range(2 if modern else 1):
            jar = f"/tmp/upgrade-acp-{attempt}.cookies"
            session = [*curl[3:], "-b", jar, "-c", jar]
            form = execute(["docker", "exec", web, *session, base + "/admin/index.php"])
            require('name="loginusername"' in form, "An unauthenticated request did not show the ACP login form.")
            csrf = FormValue("__csrf", form).value
            require(csrf, "The ACP login has no CSRF token.")
            values = {"action": "login", "loginusername": "Beispieladmin", "loginpassword": password, "__csrf": csrf}
            try:
                execute(["docker", "exec", "-i", web, *session, "--data-binary", "@-", base + "/admin/index.php"],
                        urlencode(values))
            except subprocess.CalledProcessError:
                print(execute(["docker", "logs", web]))
                raise RuntimeError("The ACP sign-in request failed.") from None
            target = "/admin/home.php" if modern else "/admin/index.php"
            page = execute(["docker", "exec", web, *session, base + target])
            expected = 'class="fourcms-acp-sidebar"' if modern else "<frameset"
            require(expected in page, "The existing administrator could not sign in to the expected ACP.")


def smoke(archive, php_image):
    images = execute(["docker", "compose", "--file", str(ROOT / "compose.yaml"), "config", "--images"])
    db_image, = (image for image in images.splitlines() if image.startswith("mariadb:"))
    password = secrets.token_hex(24)
    db_password = secrets.token_hex(24)
    legacy_hash = hashlib.md5(password.encode()).hexdigest()

    with ExitStack() as stack:
        workspace = Path(stack.enter_context(tempfile.TemporaryDirectory(prefix="fourcms-existing-upgrade-")))
        site = stage(workspace, archive, pristine=True)
        (site / "install.php").unlink()
        config = site / "config.php"
        config.write_bytes(gallery_config("installed_gallery", db_password))
        custom = site / "templates/local-workflow-note.txt"
        custom.write_text("Local file outside the 4cms patch inventory.\n")
        media = seed_media(site)

        def update(mode):
            output = execute(["php", str(workspace / "dev/integrate.php"), str(archive),
                              mode, str(site), "existing-gallery-run1"])
            return output

        database = container(
            stack, "--network", "none", "--tmpfs", "/var/lib/mysql", "--env", "MARIADB_ROOT_PASSWORD",
            db_image, "--character-set-server=utf8mb3", "--collation-server=utf8mb3_general_ci",
            env=os.environ | {"MARIADB_ROOT_PASSWORD": secrets.token_hex(24)},
        )
        wait_for(
            lambda: subprocess.run(
                ["docker", "exec", database, "healthcheck.sh", "--connect", "--innodb_initialized"],
                stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
            ).returncode == 0,
            "MariaDB for the installed gallery",
        )

        def database_tool(tool, argv, data=None):
            return execute(
                ["docker", "exec", "-i", database, "sh", "-ec",
                 'exec "$0" -uroot --password="$MARIADB_ROOT_PASSWORD" "$@"', tool, *argv],
                data,
            )

        def sql(statement, schema=None):
            args = ["--skip-column-names", "--default-character-set=utf8mb4"]
            return database_tool("mariadb", [*args, schema] if schema else args, statement).strip()

        def dump(schema, *, ddl_only=False):
            args = ["--lock-all-tables", "--hex-blob", "--skip-comments", "--skip-dump-date"]
            if ddl_only:
                args.append("--no-data")
            return database_tool("mariadb-dump", [*args, schema])

        installed, recovered = "installed_gallery", "recovered_gallery"
        sql(f"""
            CREATE DATABASE {installed};
            CREATE DATABASE {recovered};
            CREATE USER 'upgrade_gallery'@'%' IDENTIFIED BY '{db_password}';
            GRANT SELECT, INSERT, UPDATE, DELETE ON {installed}.* TO 'upgrade_gallery'@'%';
            GRANT SELECT, INSERT, UPDATE, DELETE ON {recovered}.* TO 'upgrade_gallery'@'%';
        """)
        with zipfile.ZipFile(archive) as source:
            schema = source.read("4images/data/database/default/mysqli_default.sql").decode()
        sql(schema.replace("4images_", "gallery_"), installed)
        sql((ROOT / "dev/tests/migration-fixture.sql").read_text(), installed)
        sql(f"UPDATE gallery_users SET user_password='{legacy_hash}' WHERE user_id=1; "
            "UPDATE gallery_images SET image_hits=100 WHERE image_id=15;", installed)
        password_row = "SELECT user_password FROM gallery_users WHERE user_id=1;"
        gallery_probe(database, site, php_image, media, password, modern=False)
        require(sql(password_row, installed) == legacy_hash,
                "The original gallery unexpectedly changed the original administrator credential.")

        backup_dir = workspace / "backup"
        backup_dir.mkdir(mode=0o700)
        original_sql = dump(installed)
        original_ddl = dump(installed, ddl_only=True)
        original_config = config.read_bytes()
        sql_path = backup_dir / "gallery.sql"
        sql_path.write_text(original_sql)
        config_backup = backup_dir / "config.php"
        config_backup.write_bytes(original_config)
        media_archive = backup_dir / "gallery-media.zip"
        media_manifest = backup_media(site, sql_path, media_archive)
        restored_files = workspace / "restored-files"
        require(restore_media(media_archive, sql_path, restored_files) == media_manifest,
                "The original media backup failed its restore test.")
        sql(original_sql, recovered)
        require(dump(recovered) == original_sql, "The original SQL backup failed its restore test.")
        update("--stage-existing")
        update("--checkpoint-existing")

        activated = json.loads(update("--activate-existing"))
        require(activated["changed"] > 0 and activated["counts"] == {"after": activated["changed"]}
                and config.read_bytes() == original_config and dump(installed) == original_sql,
                "Managed file activation changed the existing database or configuration.")
        gallery_probe(database, site, php_image, media, password, modern=True)
        require(dump(installed, ddl_only=True) == original_ddl
                and sql(password_row, installed).startswith("$argon2id$")
                and sql("SELECT COUNT(*) FROM gallery_images_temp WHERE image_id=36;", installed) == "1"
                and sql("SELECT comment_text FROM gallery_comments WHERE comment_id=18;", installed) == "Schöne Grüße",
                "The existing catalogue, schema or administrator credential did not behave as expected.")
        require(dump(recovered) == original_sql, "Requests to the upgraded gallery reached the recovery database.")

        rolled_back = json.loads(update("--rollback-existing"))
        require(rolled_back["changed"] == activated["changed"]
                and rolled_back["counts"] == {"before": activated["changed"]}
                and config.read_bytes() == original_config
                and not (site / "install.php").exists(),
                "Managed file rollback did not restore the expected original file state.")
        require(sql(password_row, installed).startswith("$argon2id$"),
                "The file-only rollback changed the installed database.")
        # Use the verified pre-upgrade SQL restore for the stock PHP files, including its legacy credentials.
        recovered_config = config_backup.read_bytes().replace(b"'installed_gallery'", b"'recovered_gallery'", 1)
        require(recovered_config == gallery_config(recovered, db_password),
                "The saved configuration differs from the original outside the recovery database name.")
        config.write_bytes(recovered_config)
        for name, body in media.items():
            require((site / name).read_bytes() == body, f"The managed upgrade changed local media: {name}")
        # Exercise recovery from the paired backup separately from file activation.
        (site / "data/thumbnails/9/koeln-thumb.png").unlink()
        (site / "data/tmp_media/pending.png").write_bytes(b"fixture damage")
        (site / "data/media/12").rmdir()
        for directory in sorted(media_manifest["directories"]):
            (site / directory).mkdir(exist_ok=True, mode=0o755)
        for name, metadata in media_manifest["files"].items():
            path = site / name
            path.write_bytes((restored_files / name).read_bytes())
            path.chmod(0o644)
            require(hashlib.sha256(path.read_bytes()).hexdigest() == metadata["sha256"],
                    f"The recovered gallery media differs from its manifest: {name}")
        require((site / "data/media/12").is_dir() and custom.read_text() == "Local file outside the 4cms patch inventory.\n",
                "The managed upgrade changed files or directories outside its plan.")
        gallery_probe(database, site, php_image, media, password, modern=False)
        result = json.loads(update("--inspect-recovery"))
        require(not result["conflicts"] and result["counts"] == {"before": activated["changed"]},
                "The recovered file tree does not match the pre-upgrade plan.")
        print("Existing 4images 1.11 upgraded on the same SQL schema and media. Original gallery and ACP verified after paired recovery.")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("archive", type=lambda path: Path(path).resolve(strict=True))
    parser.add_argument("--php-image", default="fourcms-dev-web:latest")
    args = parser.parse_args()
    smoke(args.archive, args.php_image)
