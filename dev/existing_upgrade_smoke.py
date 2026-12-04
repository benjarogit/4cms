"""Rehearse file updates, rollback and clean recovery from stock 1.11 or a prior suite."""

import argparse
from contextlib import ExitStack
import hashlib
import json
import os
from pathlib import Path
import secrets
import shutil
import subprocess
import tempfile
from urllib.parse import urlencode
import zipfile

from baseline_smoke import FormValue, require
from installer_smoke import ROOT, add_package_arguments, container, execute, stage, stage_tools, verified_package, wait_for
from media_snapshot import backup as backup_media, restore as restore_media
from migration_smoke import pixel
from package import package_files, zip_bytes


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
        if modern:
            template = site / "templates/default_960px/details.html"
            layout, viewer = 'class="fourcms-detail-layout"', 'class="fourcms-detail-viewer"'
            source = template.read_text()
            require((page.index(layout) < page.index(viewer)) == (source.index(layout) < source.index(viewer)),
                    "The rendered detail layout differs from the installed template.")
            css = "templates/default_960px/fourcms-gallery.css"
            require(subprocess.check_output([*curl, f"{base}/{css}"]) == (site / css).read_bytes(),
                    "The served stylesheet differs from the installed suite.")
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
                raise RuntimeError("The ACP sign-in request failed.") from None
            target = "/admin/home.php" if modern else "/admin/index.php"
            page = execute(["docker", "exec", web, *session, base + target])
            expected = 'class="fourcms-acp-sidebar"' if modern else "<frameset"
            require(expected in page, "The existing administrator could not sign in to the expected ACP.")


def start_database(stack, db_image):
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

    return database


def inventory(site):
    # Compare every path, including empty directories and files outside the patch plan.
    result = {}
    for path in sorted(site.rglob("*")):
        require(not path.is_symlink() and (path.is_dir() or path.is_file()), "Unexpected fixture file type.")
        result[path.relative_to(site).as_posix()] = {
            "mode": path.stat().st_mode & 0o777,
            "sha256": hashlib.sha256(path.read_bytes()).hexdigest() if path.is_file() else None,
        }
    return result


def restore_clean_site(workspace, archive, backup, previous_digest, incoming):
    # This fixture has exactly one local extension and one deliberately removed installer.
    # Rebuild distributed code from its verified inputs, never from the rolled-back site.
    if previous_digest:
        package = (backup / "previous.zip").read_bytes()
        require(hashlib.sha256(package).hexdigest() == previous_digest, "Previous suite package changed.")
        site = stage(workspace, archive, package)
    else:
        site = stage(workspace, archive, incoming, pristine=True)
    (site / "install.php").unlink()
    expected = json.loads((backup / "inventory.json").read_text())
    for name in ("config.php", "templates/local-workflow-note.txt"):
        shutil.copyfile(backup / name, site / name)
        (site / name).chmod(expected[name]["mode"])
    restored = workspace / "verified-media"
    manifest = restore_media(backup / "gallery-media.zip", backup / "gallery.sql", restored)
    for name in sorted(manifest["directories"]):
        (site / name).mkdir(exist_ok=True)
        (site / name).chmod(expected[name]["mode"])
    for name in manifest["files"]:
        (restored / name).replace(site / name)
        (site / name).chmod(expected[name]["mode"])
    require(inventory(site) == expected, "Clean restore differs in paths, contents or permission bits.")
    return site


def smoke(archive, php_image, previous_revision=None, incoming=None):
    images = execute(["docker", "compose", "--file", str(ROOT / "compose.yaml"), "config", "--images"])
    db_image, = (image for image in images.splitlines() if image.startswith("mariadb:"))
    password = secrets.token_hex(24)
    db_password = secrets.token_hex(24)
    legacy_hash = hashlib.md5(password.encode()).hexdigest()

    with ExitStack() as stack:
        workspace = Path(stack.enter_context(tempfile.TemporaryDirectory(prefix="fourcms-existing-upgrade-")))
        # Closing this scope removes the old gallery, update artifacts and test server together.
        original_environment = stack.enter_context(ExitStack())
        source = Path(original_environment.enter_context(tempfile.TemporaryDirectory(dir=workspace, prefix="source-")))
        backup_dir = workspace / "backup"
        backup_dir.mkdir(mode=0o700)
        previous_digest = None
        modern_source = previous_revision is not None
        if modern_source:
            files, manifest = package_files(previous_revision)
            package = zip_bytes(files, manifest)
            previous_digest = hashlib.sha256(package).hexdigest()
            (backup_dir / "previous.zip").write_bytes(package)
            print("Previous suite revision", manifest["suite_commit"])
            stage_tools(source, incoming)
            site = stage(source / "previous", archive, package)
        else:
            site = stage(source, archive, incoming, pristine=True)
        (site / "install.php").unlink()
        config = site / "config.php"
        config.write_bytes(gallery_config("installed_gallery", db_password))
        custom = site / "templates/local-workflow-note.txt"
        custom.write_text("Local file outside the 4cms patch inventory.\n")
        media = seed_media(site)

        def update(mode):
            args = ["php", str(source / "dev/integrate.php"), str(archive), mode, str(site)]
            if mode != "--plan-existing":
                args.append("existing-gallery-run1")
            return execute(args)

        database = start_database(original_environment, db_image)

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
        with zipfile.ZipFile(archive) as vendor:
            schema = vendor.read("4images/data/database/default/mysqli_default.sql").decode()
        sql(schema.replace("4images_", "gallery_"), installed)
        sql((ROOT / "dev/tests/migration-fixture.sql").read_text(), installed)
        sql(f"UPDATE gallery_users SET user_password='{legacy_hash}' WHERE user_id=1; "
            "UPDATE gallery_images SET image_hits=100 WHERE image_id=15;", installed)
        password_row = "SELECT user_password FROM gallery_users WHERE user_id=1;"
        gallery_probe(database, site, php_image, media, password, modern=modern_source)
        starting_hash = sql(password_row, installed)
        require(starting_hash.startswith("$argon2id$") if modern_source else starting_hash == legacy_hash,
                "Unexpected initial account format.")
        custom.chmod(0o640)
        (backup_dir / "templates").mkdir()
        shutil.copyfile(custom, backup_dir / "templates/local-workflow-note.txt")
        (backup_dir / "inventory.json").write_text(json.dumps(inventory(site)))
        original_sql = dump(installed)
        original_ddl = dump(installed, ddl_only=True)
        original_config = config.read_bytes()
        sql_path = backup_dir / "gallery.sql"
        sql_path.write_text(original_sql)
        config_backup = backup_dir / "config.php"
        config_backup.write_bytes(original_config)
        media_archive = backup_dir / "gallery-media.zip"
        media_manifest = backup_media(site, sql_path, media_archive)
        restored_files = source / "restored-files"
        require(restore_media(media_archive, sql_path, restored_files) == media_manifest,
                "The original media backup failed its restore test.")
        sql(sql_path.read_text(), recovered)
        require(dump(recovered) == original_sql, "The original SQL backup failed its restore test.")
        preview = json.loads(update("--plan-existing"))
        require(not preview["blockers"] and preview["changes"], "Expected a nonempty update without conflicts.")
        update("--stage-existing")
        update("--verify-existing")
        receipt = source / ".local/updates/existing-gallery-run1/integration.json"
        require(json.loads(receipt.read_text())["changes"] == preview["changes"], "Staging differs from preview.")
        update("--checkpoint-existing")
        update("--verify-checkpoint")

        activated = json.loads(update("--activate-existing"))
        require(activated["changed"] > 0 and activated["counts"] == {"after": activated["changed"]}
                and config.read_bytes() == original_config and dump(installed) == original_sql,
                "Managed file activation changed the existing database or configuration.")
        require(not json.loads(update("--plan-existing"))["changes"], "Activated gallery still needs file changes.")
        gallery_probe(database, site, php_image, media, password, modern=True)
        require(dump(installed, ddl_only=True) == original_ddl
                and sql(password_row, installed).startswith("$argon2id$")
                and sql("SELECT COUNT(*) FROM gallery_images_temp WHERE image_id=36;", installed) == "1"
                and sql("SELECT comment_text FROM gallery_comments WHERE comment_id=18;", installed) == "Schöne Grüße",
                "The existing catalogue, schema or administrator credential did not behave as expected.")
        require(dump(recovered) == original_sql, "Requests to the upgraded gallery reached the recovery database.")

        rolled_back = json.loads(update("--rollback-existing"))
        require(inventory(site) == json.loads((backup_dir / "inventory.json").read_text()),
                "Rollback changed a path, file or permission outside the expected starting state.")
        require(rolled_back["changed"] == activated["changed"]
                and rolled_back["counts"] == {"before": activated["changed"]}
                and config.read_bytes() == original_config
                and not (site / "install.php").exists(),
                "Managed file rollback did not restore the expected original file state.")
        require(sql(password_row, installed).startswith("$argon2id$"),
                "The file-only rollback changed the installed database.")
        # File rollback alone cannot restore changed database rows.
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
        gallery_probe(database, site, php_image, media, password, modern=modern_source)
        result = json.loads(update("--inspect-recovery"))
        require(not result["conflicts"] and result["counts"] == {"before": activated["changed"]},
                "The recovered file tree does not match the pre-upgrade plan.")
        # Retire the first isolated server and the disposable gallery before rebuilding.
        original_environment.close()
        require(not source.exists(), "The original fixture is still present.")
        clean = workspace / "clean"
        clean.mkdir()
        site = restore_clean_site(clean, archive, backup_dir, previous_digest, incoming)
        current_tools = workspace / "current-tools"
        current_tools.mkdir()
        cli = stage_tools(current_tools, incoming) / "integrate.php"
        restored_plan = execute(["php", str(cli), str(archive), "--plan-existing", str(site)])
        require(json.loads(restored_plan) == preview, "Restored site has a different update plan.")
        database = start_database(stack, db_image)
        sql(f"""
            CREATE DATABASE {installed};
            CREATE USER 'upgrade_gallery'@'%' IDENTIFIED BY '{db_password}';
            GRANT SELECT, INSERT, UPDATE, DELETE ON {installed}.* TO 'upgrade_gallery'@'%';
        """)
        sql(sql_path.read_text(), installed)
        require(dump(installed) == original_sql and sql(password_row, installed) == starting_hash,
                "New server differs from the pre-update SQL backup.")
        gallery_probe(database, site, php_image, media, password, modern=modern_source)
        print(f"Verified {activated['changed']} file changes, rollback and clean recovery on a new database server.")
        print("All fixture paths, file contents, modes, SQL, public media and ACP sign-in passed.")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("archive", type=lambda path: Path(path).resolve(strict=True))
    parser.add_argument("--php-image", default="fourcms-dev-web:latest")
    parser.add_argument("--previous-revision", help="Trusted earlier 4cms commit to rehearse instead of stock 1.11")
    add_package_arguments(parser)
    args = parser.parse_args()
    smoke(args.archive, args.php_image, args.previous_revision, verified_package(parser, args))
