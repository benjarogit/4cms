"""Regression checks for the local prepare and patch commands."""

import hashlib
import json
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


def run(scripts, name, *args, status=0):
    result = subprocess.run(
        ["php", str(scripts / name), *map(str, args)],
        capture_output=True,
        text=True,
    )
    if result.returncode != status:
        raise RuntimeError(f"{name} exited with {result.returncode}: {result.stderr}{result.stdout}")
    return result.stdout + result.stderr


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
    print("Archive, integration, staging, conflict, dry-run, patch and retry checks passed.")
