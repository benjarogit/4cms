"""Regression checks for the local prepare and patch commands."""

import hashlib
import json
import os
import shutil
import subprocess
import sys
import tempfile
import zipfile
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path


DEV = Path(__file__).resolve().parents[1]


def digest(contents):
    return hashlib.sha256(contents).hexdigest()


def run(scripts, name, *args, status=0, env=None):
    result = subprocess.run(
        ["php", str(scripts / name), *map(str, args)],
        capture_output=True,
        text=True,
        env=env,
    )
    if result.returncode != status:
        raise RuntimeError(f"{name} exited with {result.returncode}: {result.stderr}{result.stdout}")
    return result.stdout + result.stderr


def check_github_archive(archive, scripts, workspace):
    baseline = json.loads((scripts / "baseline.json").read_text())
    prefix = "4images-" + baseline["gitCommit"] + "/"
    candidate = workspace / "github.zip"
    stage = workspace / "verify-github"
    stage.mkdir(mode=0o700)
    php = """
require $argv[1];
try {
    extractVerifiedArchive(file_get_contents($argv[2]), $argv[3], $argv[4]);
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage());
    exit(1);
}
"""

    def build(variant=None):
        with zipfile.ZipFile(archive) as source, zipfile.ZipFile(candidate, "w", zipfile.ZIP_DEFLATED) as output:
            for entry in source.infolist():
                relative = entry.filename.split("/", 1)[1]
                contents = source.read(entry)
                name = "../index.php" if variant == "path" and relative == "index.php" else relative
                metadata = zipfile.ZipInfo(prefix + name)
                metadata.create_system = 3
                metadata.external_attr = (0o40755 if entry.is_dir() else 0o100644) << 16
                if variant == "symlink" and relative == "index.php":
                    metadata.external_attr = 0o120777 << 16
                if variant == "contents" and relative == "index.php":
                    contents = bytes([contents[0] ^ 1]) + contents[1:]
                output.writestr(metadata, contents, compress_type=zipfile.ZIP_DEFLATED)

    def extract():
        return subprocess.run(
            ["php", "-r", php, str(scripts / "prepare.php"), str(candidate), str(stage), baseline["gitCommit"]],
            capture_output=True, text=True,
        )

    build()
    result = extract()
    assert result.returncode == 0, result.stderr
    with zipfile.ZipFile(archive) as source:
        assert digest((stage / "4images/index.php").read_bytes()) == digest(source.read("4images/index.php"))
    assert not (stage / prefix).exists()
    shutil.rmtree(stage / "4images")
    for variant, error in (("path", "Ambiguous path"), ("symlink", "Unsupported entry type"),
                           ("contents", "file inventory does not match")):
        build(variant)
        result = extract()
        assert result.returncode == 1 and error in result.stderr, result.stderr
        assert not (stage / "4images").exists() and not (stage / prefix).exists()


def check_existing_sites(scripts, archive, stock, integrated, manifests):
    def inspect(site, status=0):
        return json.loads(run(scripts, "integrate.php", archive, "--inspect-existing", site, status=status))

    def preview(site, status=0):
        return json.loads(run(scripts, "integrate.php", archive, "--plan-existing", site, status=status))

    original = inspect(stock)
    unconfigured = preview(stock, status=1)
    assert unconfigured["blockers"] == {"config.php": "absent"}
    assert unconfigured["counts"]["blocked"] == 1
    assert unconfigured["expectedTreeSha256"] == original["expectedTreeSha256"]
    assert original["config"] == "absent" and not original["conflicts"]
    assert original["files"]["install.php"] == "original"
    assert original["files"]["includes/fourcms-gallery-context.php"] == "suite-file-absent"
    assert set(original["counts"]) == {"original", "suite-file-absent"}

    site = integrated / "site"
    result = run(scripts, "integrate.php", archive, "--inspect-existing", site, status=1,
                 env={**os.environ, "TMPDIR": str(site)})
    assert "temporary directory outside the inspected site" in result
    config = site / "config.php"
    config.write_text("<?php throw new RuntimeException('DO NOT LOAD CONFIG');")
    media = site / "data/media/local-user-file"
    media.write_text("PRIVATE DEMO CONTENT")
    current_plan = preview(site)
    assert current_plan["operation"] == "existing-site-file-plan"
    assert current_plan["counts"] == {"blocked": 0, "add": 0, "replace": 0}
    assert current_plan["changes"] == current_plan["blockers"] == {}
    assert "database" in current_plan["notInspected"]
    assert not any(value in json.dumps(current_plan) for value in ("PRIVATE DEMO CONTENT", "DO NOT LOAD CONFIG"))
    assert not (integrated.parent.parent / "updates").exists()
    assert "Staged existing-site changes" in run(
        scripts, "integrate.php", archive, "--stage-existing", site, "current-version")
    staged = integrated.parent.parent / "updates/current-version"
    assert json.loads((staged / "integration.json").read_text())["changes"] == {}
    assert not list((staged / "payload").iterdir())
    assert "Verified existing-site staging" in run(
        scripts, "integrate.php", archive, "--verify-existing", site, "current-version")
    retired = [site / "install.php", *site.glob("update_*_to_*.php")]
    optional = [site / "docs/Installation.english.txt", site / "data/database/default/mysqli_default.sql"]
    removed = {path: path.read_bytes() for path in retired + optional}
    for path in removed:
        path.unlink()
    try:
        configured = inspect(site)
        assert configured["config"] == "file" and not configured["conflicts"]
        assert all(configured["files"][str(path.relative_to(site))] == "installer-removed"
                   for path in retired)
        assert all(configured["files"][str(path.relative_to(site))] == "optional-file-absent"
                   for path in optional)
        assert configured["counts"]["current"] == len(manifests) - 2
        assert configured["expectedTreeSha256"] == original["expectedTreeSha256"]
        assert "data/media" in configured["notInspected"]
        assert not any(name.startswith("data/media/") for name in configured["files"])
        assert "PRIVATE DEMO CONTENT" not in json.dumps(configured)
        assert config.read_text().endswith("DO NOT LOAD CONFIG');")
        assert media.read_text() == "PRIVATE DEMO CONTENT"
        assert not any(path.exists() for path in removed)
    finally:
        for path, contents in removed.items():
            path.write_bytes(contents)
        config.unlink()
        media.unlink()

    manifest_path = scripts / "patches/fourcms-gallery-header.html.json"
    manifest_contents = manifest_path.read_bytes()
    manifest = json.loads(manifest_contents)
    target = site / manifest["path"]
    current = target.read_bytes()
    previous = b"recognized previous suite component"
    manifest.setdefault("replaceInputs", []).append(digest(previous))
    manifest_path.write_text(json.dumps(manifest))
    context = site / "includes/fourcms-gallery-context.php"
    context_contents = context.read_bytes()
    readme = site / "README.md"
    readme_contents = readme.read_bytes()
    includes = site / "includes"
    moved = site / "includes-saved"
    try:
        target.write_bytes(previous)
        assert inspect(site)["files"][manifest["path"]] == "recognized-preimage"
        config.write_text("<?php throw new RuntimeException('DO NOT LOAD CONFIG');")
        try:
            assert "Staged existing-site changes" in run(
                scripts, "integrate.php", archive, "--stage-existing", site, "previous-version")
            staged = integrated.parent.parent / "updates/previous-version"
            changes = json.loads((staged / "integration.json").read_text())["changes"]
            assert preview(site)["changes"] == changes
            assert changes == {manifest["path"]: {
                "operation": "replace", "before": digest(previous), "after": digest(current),
            }}
            assert (staged / "payload" / manifest["path"]).read_bytes() == current
            assert target.read_bytes() == previous
        finally:
            config.unlink()
        target.write_bytes(b"locally modified managed file")
        readme.unlink()
        context.unlink()
        config.symlink_to(readme)
        blocked = preview(site, status=1)
        assert blocked["blockers"] == {"config.php": "unsafe", manifest["path"]: "modified", "README.md": "missing"}
        assert blocked["counts"] == {"blocked": 3, "add": 1, "replace": 0}
        assert list(blocked["changes"]) == ["includes/fourcms-gallery-context.php"]
        assert "locally modified managed file" not in json.dumps(blocked)
        unknown = inspect(site, status=1)
        assert unknown["conflicts"] and unknown["config"] == "unsafe"
        assert unknown["files"][manifest["path"]] == "modified"
        assert unknown["files"]["README.md"] == "missing"
        assert unknown["files"]["includes/fourcms-gallery-context.php"] == "suite-file-absent"
        assert target.read_bytes() == b"locally modified managed file"
        includes.rename(moved)
        try:
            missing_parent = preview(site, status=1)
            assert missing_parent["blockers"]["includes/fourcms-gallery-context.php"] == "invalid-parent"
            assert "includes/fourcms-gallery-context.php" not in missing_parent["changes"]
            includes.symlink_to(moved, target_is_directory=True)
            assert inspect(site, status=1)["files"]["includes/fourcms-gallery-context.php"] == "unsafe"
        finally:
            includes.unlink()
            moved.rename(includes)
    finally:
        manifest_path.write_bytes(manifest_contents)
        target.write_bytes(current)
        context.write_bytes(context_contents)
        readme.write_bytes(readme_contents)
        if config.is_symlink():
            config.unlink()

    alias = integrated / "site-alias"
    alias.symlink_to(site, target_is_directory=True)
    try:
        result = run(scripts, "integrate.php", archive, "--inspect-existing", str(alias) + "/.", status=1)
        assert "without symbolic links" in result
    finally:
        alias.unlink()


def check_existing_staging(scripts, archive, site):
    root = scripts.parent / ".local/updates"
    name = "configured-original"
    target = root / name
    checkpoint = root / (name + ".checkpoint")

    def stage(status=0):
        return run(scripts, "integrate.php", archive, "--stage-existing", site, name, status=status)

    def verify(path=site, status=0):
        return run(scripts, "integrate.php", archive, "--verify-existing", path, name, status=status)

    def create_checkpoint(status=0):
        return run(scripts, "integrate.php", archive, "--checkpoint-existing", site, name, status=status)

    def verify_checkpoint(status=0):
        return run(scripts, "integrate.php", archive, "--verify-checkpoint", site, name, status=status)

    def inspect_recovery(status=0):
        return json.loads(run(scripts, "integrate.php", archive, "--inspect-recovery", site, name, status=status))

    def run_update(mode, status=0):
        return json.loads(run(scripts, "integrate.php", archive, mode, site, name, status=status))

    assert "configuration file" in stage(status=1)
    assert not target.exists()
    config = site / "config.php"
    custom = site / "templates/local-custom.html"
    media = site / "data/media/local-user-file"
    setup = site / "install.php"
    schema = site / "data/database/default/mysqli_default.sql"
    removed = {path: path.read_bytes() for path in (setup, schema)}
    for path in removed:
        path.unlink()
    config.write_text("<?php throw new RuntimeException('DO NOT LOAD CONFIG');")
    custom.write_text("custom template")
    media.write_text("untracked media")
    executable = site / "admin/admin_functions.php"
    original_mode = executable.stat().st_mode & 0o7777
    executable.chmod(0o750)
    before = {path: digest(path.read_bytes()) for path in site.rglob("*") if path.is_file()}
    before_modes = {path: path.stat().st_mode & 0o7777 for path in before}
    try:
        preview = json.loads(run(scripts, "integrate.php", archive, "--plan-existing", site))
        assert not target.exists() and not checkpoint.exists()
        assert preview["blockers"] == {}
        assert "target is missing" in create_checkpoint(status=1)
        assert not checkpoint.exists()
        with ThreadPoolExecutor(max_workers=2) as pool:
            results = list(pool.map(lambda _: stage(), range(2)))
        assert sum("Staged existing-site changes" in output for output in results) == 1
        assert sum("Verified existing-site staging" in output for output in results) == 1
        assert "Verified existing-site staging" in verify()
        assert target.stat().st_mode & 0o077 == 0
        receipt = json.loads((target / "integration.json").read_text())
        payload = target / "payload"
        changes = receipt["changes"]
        assert preview["changes"] == changes
        for operation in ("replace", "add"):
            assert preview["counts"][operation] == sum(c["operation"] == operation for c in changes.values())
        assert set(changes) == {str(path.relative_to(payload)) for path in payload.rglob("*") if path.is_file()}
        assert {"replace", "add"} == {row["operation"] for row in changes.values()}
        assert all(digest((payload / path).read_bytes()) == row["after"] for path, row in changes.items())
        assert all(changes[str(path.relative_to(site))]["before"] == data
                   for path, data in before.items() if str(path.relative_to(site)) in changes)
        assert not {"config.php", "install.php", "data/database/default/mysqli_default.sql",
                    "data/media/local-user-file", "templates/local-custom.html"} & changes.keys()
        assert {path: digest(path.read_bytes()) for path in site.rglob("*") if path.is_file()} == before
        assert not any(path.exists() for path in removed)

        payload_file = next(path for path in payload.rglob("*") if path.is_file())
        contents = payload_file.read_bytes()
        payload_file.write_bytes(b"tampered")
        assert "files were preserved" in verify(status=1)
        assert "files were preserved" in stage(status=1)
        assert "files were preserved" in create_checkpoint(status=1)
        assert not checkpoint.exists()
        assert payload_file.read_bytes() == b"tampered"
        payload_file.write_bytes(contents)

        with ThreadPoolExecutor(max_workers=2) as pool:
            results = list(pool.map(lambda _: create_checkpoint(), range(2)))
        assert sum("Created existing-site file checkpoint" in output for output in results) == 1
        assert sum("Verified existing-site file checkpoint" in output for output in results) == 1
        assert "Verified existing-site file checkpoint" in verify_checkpoint()
        assert checkpoint.stat().st_mode & 0o077 == 0
        saved = checkpoint / "originals"
        assert (checkpoint / "integration.json").stat().st_mode & 0o077 == 0
        recovery = json.loads((checkpoint / "integration.json").read_text())
        assert recovery["stagingReceiptSha256"] == digest((target / "integration.json").read_bytes())
        assert set(recovery["files"]) == set(changes)
        initial_recovery = inspect_recovery()
        assert initial_recovery["counts"] == {"before": len(changes)}
        assert initial_recovery["otherInspectedFilesMatch"] and not initial_recovery["conflicts"]
        assert {str(path.relative_to(saved)) for path in saved.rglob("*") if path.is_file()} == {
            path for path, row in changes.items() if row["operation"] == "replace"
        }
        for path, entry in recovery["files"].items():
            assert entry["after"] == changes[path]["after"]
            if changes[path]["operation"] == "add":
                parent = (site / path).parent.stat()
                assert entry == {"before": None, "after": changes[path]["after"],
                                 "mode": 0o644, "uid": parent.st_uid, "gid": parent.st_gid}
                continue
            metadata = (site / path).stat()
            assert entry["mode"] == before_modes[site / path]
            assert (entry["uid"], entry["gid"]) == (metadata.st_uid, metadata.st_gid)
            assert (saved / path).stat().st_mode & 0o077 == 0
            assert digest((saved / path).read_bytes()) == entry["before"] == before[site / path]

        changed = next(path for path, row in changes.items() if row["operation"] == "replace")
        source = site / changed
        added = next(path for path, row in changes.items() if row["operation"] == "add")
        staging_receipt = target / "integration.json"
        checkpoint_receipt = checkpoint / "integration.json"
        stage_bytes = staging_receipt.read_bytes()
        backup_bytes = checkpoint_receipt.read_bytes()
        omitted_payload = payload / added
        omitted_bytes = omitted_payload.read_bytes()
        try:
            changed_parent = json.loads(backup_bytes)
            changed_parent["files"][added]["uid"] += 1
            checkpoint_receipt.write_text(json.dumps(changed_parent, indent=4) + "\n")
            assert "addition directory changed since the checkpoint" in run(
                scripts, "integrate.php", archive, "--activate-existing", site, name, status=1)
            assert {path: digest(path.read_bytes()) for path in site.rglob("*") if path.is_file()} == before

            legacy = json.loads(backup_bytes)
            for entry in legacy["files"].values():
                if entry["before"] is None:
                    for field in ("mode", "uid", "gid"):
                        entry.pop(field)
            checkpoint_receipt.write_text(json.dumps(legacy, indent=4) + "\n")
            assert "Verified existing-site file checkpoint" in verify_checkpoint()
            assert inspect_recovery()["counts"] == initial_recovery["counts"]
            assert "checkpoint with addition metadata" in run(
                scripts, "integrate.php", archive, "--activate-existing", site, name, status=1)

            checkpoint_receipt.write_bytes(backup_bytes.replace(b'"format": 1,', b'"format": 1,\n    "format": 1,', 1))
            assert "canonical format" in run(
                scripts, "integrate.php", archive, "--inspect-recovery", site, name, status=1)

            # Even a pair of well-formed receipts with matching hashes must cover the entire staged plan.
            reduced_stage = json.loads(stage_bytes)
            reduced_backup = json.loads(backup_bytes)
            reduced_stage["changes"].pop(added)
            reduced_backup["files"].pop(added)
            staging_receipt.write_text(json.dumps(reduced_stage, indent=4) + "\n")
            reduced_backup["stagingReceiptSha256"] = digest(staging_receipt.read_bytes())
            checkpoint_receipt.write_text(json.dumps(reduced_backup, indent=4) + "\n")
            omitted_payload.unlink()
            parent = omitted_payload.parent
            while parent != payload and not any(parent.iterdir()):
                parent.rmdir()
                parent = parent.parent
            assert "do not cover the verified starting state" in run(
                scripts, "integrate.php", archive, "--inspect-recovery", site, name, status=1)
        finally:
            staging_receipt.write_bytes(stage_bytes)
            checkpoint_receipt.write_bytes(backup_bytes)
            omitted_payload.parent.mkdir(parents=True, exist_ok=True)
            omitted_payload.write_bytes(omitted_bytes)

        source.chmod(before_modes[source] ^ 0o100)
        assert "files were preserved" in verify_checkpoint(status=1)
        wrong_mode = inspect_recovery(status=1)
        assert wrong_mode["files"][changed] == "metadata-conflict"
        assert wrong_mode["otherInspectedFilesMatch"] and wrong_mode["conflicts"]
        assert run_update("--activate-existing", status=1) == wrong_mode
        source.chmod(before_modes[source])
        backup = saved / changed
        original = source.read_bytes()
        backup.write_bytes(b"tampered checkpoint")
        assert "files were preserved" in verify_checkpoint(status=1)
        assert "files were preserved" in create_checkpoint(status=1)
        assert "files were preserved" in run(
            scripts, "integrate.php", archive, "--inspect-recovery", site, name, status=1)
        assert backup.read_bytes() == b"tampered checkpoint"
        backup.write_bytes(original)
        try:
            source.write_bytes(b"custom edit")
            edited = inspect_recovery(status=1)
            assert edited["files"][changed] == "unexpected"
            assert edited["otherInspectedFilesMatch"] and edited["conflicts"]
            assert run_update("--rollback-existing", status=1) == edited
            assert source.read_bytes() == b"custom edit"
            assert "conflict-free existing-site preflight" in verify(status=1)
            assert "conflict-free existing-site preflight" in run(
                scripts, "integrate.php", archive, "--stage-existing", site, "conflict", status=1)
            assert not (root / "conflict").exists()
            source.write_bytes((payload / changed).read_bytes())
            assert "files were preserved" in verify(status=1)
            shutil.copyfile(payload / added, site / added)
            (site / added).chmod(0o644)
            partial = inspect_recovery()
            assert partial["counts"] == {"after": 2, "before": len(changes) - 2}
            assert partial["files"][changed] == partial["files"][added] == "after"
            assert not partial["conflicts"] and partial["otherInspectedFilesMatch"]
            (site / added).chmod(0o744)
            assert run_update("--rollback-existing", status=1)["files"][added] == "metadata-conflict"
            assert (site / added).read_bytes() == (payload / added).read_bytes()
            (site / added).chmod(0o644)

            other = site / "README.md"
            other_bytes = other.read_bytes()
            other.write_bytes(b"modified outside the managed update")
            try:
                drift = inspect_recovery(status=1)
                assert not drift["otherInspectedFilesMatch"] and drift["conflicts"]
                assert drift["counts"] == partial["counts"]
                assert run_update("--activate-existing", status=1) == drift
            finally:
                other.write_bytes(other_bytes)
            assert run_update("--rollback-existing")["changed"] == 2
            assert inspect_recovery() == initial_recovery
        finally:
            source.write_bytes(original)
            (site / added).unlink(missing_ok=True)

        moved = site.with_name("relocated")
        site.rename(moved)
        try:
            assert "files were preserved" in verify(moved, status=1)
            assert "does not match the source" in run(
                scripts, "integrate.php", archive, "--inspect-recovery", moved, name, status=1)
        finally:
            moved.rename(site)
        assert "Verified existing-site staging" in verify()
        assert not list(root.glob(".fourcms-stage-*"))

        # Resume a mixed update, then exercise the actual rollback and retry paths.
        try:
            for path in (changed, added):
                shutil.copyfile(payload / path, site / path)
            (site / added).chmod(0o644)
            with ThreadPoolExecutor(max_workers=2) as pool:
                activation = list(pool.map(lambda _: run_update("--activate-existing"), range(2)))
            assert sorted(result["changed"] for result in activation) == [0, len(changes) - 2]
            assert all(result["operation"] == "existing-site-file-activation" and not result["conflicts"]
                       for result in activation)
            final = json.loads(run(scripts, "integrate.php", archive, "--inspect-existing", site))
            assert not final["conflicts"]
            assert all(final["files"][path] == "current" for path in changes)
            assert executable.stat().st_mode & 0o7777 == 0o750
            assert inspect_recovery()["counts"] == {"after": len(changes)}
            assert all(digest(path.read_bytes()) == before[path] for path in (config, custom, media))
            assert not any(path.exists() for path in removed)
            assert "files were preserved" in verify_checkpoint(status=1)
            rollback = run_update("--rollback-existing")
            assert rollback["operation"] == "existing-site-file-rollback"
            assert rollback["changed"] == len(changes) and rollback["counts"] == {"before": len(changes)}
            assert run_update("--rollback-existing")["changed"] == 0
            assert {path: digest(path.read_bytes()) for path in site.rglob("*") if path.is_file()} == before
            assert {path: path.stat().st_mode & 0o7777 for path in before} == before_modes
            assert "Verified existing-site file checkpoint" in verify_checkpoint()
            assert inspect_recovery() == initial_recovery
        finally:
            # Keep the fixture usable after a failed assertion so cleanup does not hide the failure.
            for path, entry in recovery["files"].items():
                if entry["before"] is not None:
                    shutil.copyfile(saved / path, site / path)
                    (site / path).chmod(entry["mode"])
                else:
                    (site / path).unlink(missing_ok=True)
        assert {path: digest(path.read_bytes()) for path in site.rglob("*") if path.is_file()} == before
        assert "Verified existing-site file checkpoint" in verify_checkpoint()
        assert inspect_recovery() == initial_recovery
    finally:
        executable.chmod(original_mode)
        for path, contents in removed.items():
            path.write_bytes(contents)
        for path in (config, custom, media):
            path.unlink()


def check(archive, workspace):
    scripts = workspace / "dev"
    scripts.mkdir()
    for entry in ("prepare.php", "patch.php", "integrate.php", "baseline.json"):
        shutil.copyfile(DEV / entry, scripts / entry)
    shutil.copytree(DEV / "patches", scripts / "patches")

    local = workspace / ".local"
    invalid = workspace / "invalid.zip"
    changed = bytearray(archive.read_bytes())
    changed[8] ^= 1
    invalid.write_bytes(changed)
    assert "does not match" in run(scripts, "integrate.php", invalid, "--apply", "invalid", status=1)
    assert not local.exists()
    assert "Usage:" in run(scripts, "integrate.php", archive, "--apply", "../outside", status=2)
    assert "Usage:" in run(scripts, "integrate.php", "--from-github", "--inspect-existing", local, status=2)
    assert "Usage:" in run(scripts, "integrate.php", "--from-github", "--plan-existing", local, status=2)
    assert "Usage:" in run(scripts, "integrate.php", archive, "--plan-existing", local, "extra", status=2)
    check_github_archive(archive, scripts, workspace)
    plan = json.loads(run(scripts, "integrate.php", archive, "--plan"))
    assert plan["original"]["sha256"] == digest(archive.read_bytes())
    assert not local.exists()
    assert "readable" in run(scripts, "prepare.php", workspace / "missing.zip", status=1)
    assert "does not match" in run(scripts, "prepare.php", invalid, status=1)
    assert "Verified" in run(scripts, "prepare.php", archive, "--verify")
    assert not local.exists()
    assert "Prepared" in run(scripts, "prepare.php", archive)

    site = local / "site"
    env = local / "compose.env"
    assert env.stat().st_mode & 0o077 == 0
    with zipfile.ZipFile(archive) as source:
        expected = {
            entry.filename.removeprefix("4images/"): digest(source.read(entry))
            for entry in source.infolist() if not entry.is_dir()
        }
    actual = {
        str(path.relative_to(site)): digest(path.read_bytes())
        for path in site.rglob("*") if path.is_file()
    }
    assert actual == expected and len(actual) == 517
    assert "already exists" in run(scripts, "prepare.php", archive, status=1)

    manifests = [json.loads(path.read_text()) for path in sorted((DEV / "patches").glob("*.json"))]
    original_env = env.read_bytes()
    assert set(plan["patches"]) == {spec["path"] for spec in manifests}
    for spec in manifests:
        assert plan["tree"][spec["path"]] == spec["after"] == plan["patches"][spec["path"]]["sha256"]

    def integrate():
        return run(scripts, "integrate.php", archive, "--apply", "clean-example")

    with ThreadPoolExecutor(max_workers=2) as pool:
        results = list(pool.map(lambda _: integrate(), range(2)))
    assert sum(line.startswith("Integrated 4images and 4cms:") for line in results) == 1
    assert sum(line.startswith("Verified existing integration:") for line in results) == 1

    integrations = local / "integrations"
    integrated = integrations / "clean-example"
    assert set(path.name for path in integrations.iterdir()) == {"clean-example"}
    assert set(path.name for path in integrated.iterdir()) == {"site", "integration.json"}
    assert json.loads((integrated / "integration.json").read_text()) == plan
    assert env.read_bytes() == original_env
    assert {str(path.relative_to(site)): digest(path.read_bytes())
            for path in site.rglob("*") if path.is_file()} == expected
    assert all(plan["tree"][str(path.relative_to(integrated / "site"))]
               == (digest(path.read_bytes()) if path.is_file() else None)
               for path in (integrated / "site").rglob("*"))
    assert not (integrated / "site/config.php").exists()
    assert not (integrated / "site/integration.json").exists()
    check_existing_sites(scripts, archive, site, integrated, manifests)
    check_existing_staging(scripts, archive, site)
    assert "Verified existing integration" in run(scripts, "integrate.php", archive, "--verify", "clean-example")
    (integrated / "site/install.php").write_bytes(b"local edit")
    assert "files were preserved" in run(scripts, "integrate.php", archive, "--verify", "clean-example", status=1)
    assert "files were preserved" in run(scripts, "integrate.php", archive, "--apply", "clean-example", status=1)
    assert (integrated / "site/install.php").read_bytes() == b"local edit"

    empty = integrations / "empty-target"
    empty.mkdir()
    linked = integrations / "link-target"
    linked.symlink_to(workspace / "nonexistent-integration")
    assert "preserved" in run(scripts, "integrate.php", archive, "--apply", empty.name, status=1)
    assert "not a regular directory" in run(scripts, "integrate.php", archive, "--apply", linked.name, status=1)
    assert list(empty.iterdir()) == [] and linked.is_symlink()
    assert not list(integrations.glob(".fourcms-integrate-*"))

    asset = next(spec["source"] for spec in manifests if "source" in spec)
    asset_path = scripts / "patches" / asset
    contents = asset_path.read_bytes()
    asset_path.write_bytes(contents + b"\n")
    try:
        assert "failed its integrity check" in run(scripts, "integrate.php", archive, "--apply", "broken-input", status=1)
        assert not (integrations / "broken-input").exists()
        assert not list(integrations.glob(".fourcms-integrate-*"))
    finally:
        asset_path.write_bytes(contents)

    def read_target(name):
        target = site / name
        return target.read_bytes() if target.exists() else None

    sources = {spec["path"]: read_target(spec["path"]) for spec in manifests}
    assert run(scripts, "patch.php").count("Ready to patch") == len(manifests)
    assert all(read_target(name) == content for name, content in sources.items())

    last = manifests[-1]["path"]
    modified = (sources[last] or b"") + b"\n"
    (site / last).write_bytes(modified)
    assert "Unexpected local patch input" in run(scripts, "patch.php", "--apply", status=1)
    assert (site / last).read_bytes() == modified
    assert all(read_target(name) == content for name, content in sources.items() if name != last)
    if sources[last] is None:
        (site / last).unlink()
    else:
        (site / last).write_bytes(sources[last])

    additions = [name for name, content in sources.items() if content is None]
    if additions:
        new_file = site / additions[0]
        new_file.write_text("custom file")
        assert "Unexpected local patch input" in run(scripts, "patch.php", "--apply", status=1)
        assert new_file.read_text() == "custom file"
        new_file.unlink()

    replacements = [spec["path"] for spec in manifests if "replaceInputs" in spec and not spec.get("createIfMissing")]
    if replacements:
        target = site / replacements[0]
        target.unlink()
        assert "Missing or non-regular local patch target" in run(scripts, "patch.php", "--apply", status=1)
        assert not target.exists()
        target.write_bytes(sources[replacements[0]])

    assert run(scripts, "patch.php", "--apply").count("Applied patch") == len(manifests)
    assert all(digest((site / spec["path"]).read_bytes()) == spec["after"] for spec in manifests)
    assert run(scripts, "patch.php", "--apply").count("Already patched") == len(manifests)

    optional_replacement = next((spec for spec in manifests if spec.get("createIfMissing")), None)
    if optional_replacement:
        target = site / optional_replacement["path"]
        target.write_bytes(b"custom file")
        assert "Unexpected local patch input" in run(scripts, "patch.php", "--apply", status=1)
        assert target.read_bytes() == b"custom file"
        target.unlink()
        assert run(scripts, "patch.php", "--apply").count("Applied patch") == 1
        assert digest(target.read_bytes()) == optional_replacement["after"]

    first = manifests[0]["path"]
    if sources[first] is None:
        (site / first).unlink()
    else:
        (site / first).write_bytes(sources[first])
    result = run(scripts, "patch.php", "--apply")
    assert result.count("Applied patch") == 1
    assert result.count("Already patched") == len(manifests) - 1
    assert all(digest((site / spec["path"]).read_bytes()) == spec["after"] for spec in manifests)

    site.rename(workspace / "previous-site")
    env.write_text("STALE=yes\n")
    assert "private local format" in run(scripts, "prepare.php", archive, status=1)
    assert not site.exists()
    assert not list(local.glob("prepare-*"))


if __name__ == "__main__":
    if len(sys.argv) != 2 or not __debug__:
        raise SystemExit("Usage: python3 dev/tests/integration.py ORIGINAL.zip")
    with tempfile.TemporaryDirectory(prefix="fourcms-integration-") as directory:
        check(Path(sys.argv[1]).resolve(strict=True), Path(directory))
    print("Archive, fresh integration, staging, checkpoint, inspection, activation and rollback checks passed.")
