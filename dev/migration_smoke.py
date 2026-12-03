"""Verify migration 001 and database restores in a disposable MariaDB instance."""

import argparse
from contextlib import ExitStack
import hashlib
import os
from pathlib import Path
import secrets
import subprocess
import tempfile
import zipfile

from installer_smoke import ROOT, container, execute, stage, wait_for
from baseline_smoke import require


def smoke(archive, php_image):
    images = execute(["docker", "compose", "--file", str(ROOT / "compose.yaml"), "config", "--images"])
    db_image, = (image for image in images.splitlines() if image.startswith("mariadb:"))
    password = secrets.token_hex(24)
    with ExitStack() as stack:
        workspace = Path(stack.enter_context(tempfile.TemporaryDirectory(prefix="fourcms-migration-")))
        site = stage(workspace, archive)
        with zipfile.ZipFile(archive) as source:
            original = source.read("4images/data/database/default/mysqli_default.sql").decode()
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
            "MariaDB",
        )

        def database_tool(tool, argv, data=None):
            return execute(
                ["docker", "exec", "-i", database, "sh", "-ec",
                 'exec "$0" -uroot --password="$MARIADB_ROOT_PASSWORD" "$@"', tool, *argv],
                data,
            )

        def sql(statement, schema=None):
            args = ["--skip-column-names", "--default-character-set=utf8mb4"]
            if schema:
                args.append(schema)
            return database_tool("mariadb", args, statement).strip()

        def backup(schema):
            return database_tool(
                "mariadb-dump",
                ["--lock-all-tables", "--hex-blob", "--skip-comments", "--skip-dump-date", schema],
            )

        sql("""
            CREATE DATABASE original;
            CREATE DATABASE restored_snapshot;
            CREATE DATABASE candidate CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci;
            CREATE DATABASE restored_candidate CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci;
            CREATE DATABASE conflicting_snapshot;
            CREATE DATABASE blocked_candidate;
            CREATE DATABASE conflicting_email_snapshot;
            CREATE DATABASE drifted_snapshot;
            CREATE DATABASE drift_candidate;
        """)
        sql(original.replace("4images_", "gallery_"), "original")
        sql((ROOT / "dev/tests/migration-fixture.sql").read_text(), "original")
        legacy = backup("original")
        digest = hashlib.sha256(legacy.encode()).hexdigest()
        sql(legacy, "restored_snapshot")
        require(hashlib.sha256(backup("restored_snapshot").encode()).hexdigest() == digest,
                "The full legacy snapshot did not restore to the same SQL dump.")
        sql(legacy, "conflicting_snapshot")
        sql("INSERT INTO gallery_users (user_id, user_name) VALUES (10, 'Maße'), (11, 'Masse');",
            "conflicting_snapshot")
        sql(legacy, "conflicting_email_snapshot")
        sql("INSERT INTO gallery_users (user_id, user_name, user_email) VALUES "
            "(10, 'Synthetic A', 'maße@example.invalid'), (11, 'Synthetic B', 'masse@example.invalid');",
            "conflicting_email_snapshot")
        sql(legacy, "drifted_snapshot")
        sql("ALTER TABLE gallery_users ADD COLUMN extra_field INT DEFAULT 0;", "drifted_snapshot")

        sql(f"""
            CREATE USER 'migration'@'%' IDENTIFIED BY '{password}';
            GRANT SELECT ON restored_snapshot.* TO 'migration'@'%';
            GRANT SELECT ON conflicting_snapshot.* TO 'migration'@'%';
            GRANT SELECT ON conflicting_email_snapshot.* TO 'migration'@'%';
            GRANT SELECT ON drifted_snapshot.* TO 'migration'@'%';
            GRANT SELECT, INSERT, CREATE, ALTER ON candidate.* TO 'migration'@'%';
            GRANT SELECT, INSERT, CREATE, ALTER ON blocked_candidate.* TO 'migration'@'%';
            GRANT SELECT, INSERT, CREATE, ALTER ON drift_candidate.* TO 'migration'@'%';
        """)
        mounts = {
            ROOT / "dev/migrations/001-utf8mb4.php": "/fourcms/001-utf8mb4.php",
            ROOT / "dev/patches/mysqli-fresh-schema.json": "/patches/mysqli-fresh-schema.json",
            site / "data/database/default/mysqli_default.sql": "/fourcms/fresh.sql",
        }
        args = ["docker", "run", "--pull=never", "--rm", "-i", "--network", f"container:{database}",
                "--env", "FOURCMS_MIGRATION_PASSWORD", "--env", "FOURCMS_MIGRATION_CASE",
                "--entrypoint", "php"]
        for path, target in mounts.items():
            args.extend(["--mount", f"type=bind,source={path},target={target},readonly"])
        args.extend([php_image, "-d", "error_reporting=-1"])
        for mode in ("locked", "case-mismatch", "collision", "email-collision", "drift", "copy", "occupied"):
            result = execute(args, (ROOT / "dev/tests/migration.php").read_text(),
                             env=os.environ | {"FOURCMS_MIGRATION_PASSWORD": password, "FOURCMS_MIGRATION_CASE": mode})
            require("passed." in result or "migrated and verified" in result, "The migration fixture exited early.")
            print(result.strip())
        require(backup("restored_snapshot") == legacy, "Migration changed the restored source snapshot.")
        require(backup("original") == legacy, "Migration changed the original fixture.")
        require(sql("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA='candidate' "
                    "AND TABLE_NAME='gallery_images';") == "1200", "Deleted IDs changed the next gallery ID.")
        require(sql("SELECT COUNT(*) FROM gallery_groupmatch WHERE user_id = 0;", "candidate") == "2",
                "Explicit ID 0 or a duplicate row was lost.")

        migrated = backup("candidate")
        sql(migrated, "restored_candidate")
        require(backup("restored_candidate") == migrated,
                "The full migrated snapshot did not restore to the same SQL dump.")
        print("Original and migrated SQL backups restored byte-for-byte, including session rows and next IDs.")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("archive", type=lambda path: Path(path).resolve(strict=True))
    parser.add_argument("--php-image", default="fourcms-dev-web:latest")
    args = parser.parse_args()
    smoke(args.archive, args.php_image)
