"""Verify a local rehearsal ZIP and integrate it independently with the original archive."""

import argparse
import io
import json
import subprocess
import sys
import tarfile
import tempfile
import zipfile
from pathlib import Path
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import package as pack


def integrate(site, original, *arguments):
    return subprocess.check_output(
        ["php", str(site / "dev/integrate.php"), str(original), *arguments], cwd=site,
    )


def check_extracted_files(root, expected):
    """Verify the exact list independently, including the metadata and standard CLI syntax."""
    lines = (root / pack.CHECKSUMS).read_text(encoding="ascii").splitlines()
    assert len(lines) == len(expected)
    for name, line in zip(sorted(expected), lines, strict=True):
        digest, path = line.split("  ", 1)
        assert path == name and digest == pack.sha256((root / name).read_bytes())

    def verify():
        return subprocess.run(["sha256sum", "--check", "--strict", pack.CHECKSUMS],
                              cwd=root, capture_output=True).returncode

    assert verify() == 0
    for name in (pack.MANIFEST, "dev/integrate.php"):
        path = root / name
        content = path.read_bytes()
        try:
            path.write_bytes(content + b" ")
            assert verify() == 1
            path.unlink()
            assert verify() == 1
        finally:
            path.write_bytes(content)
    assert verify() == 0


def inventory(site):
    return {
        path.relative_to(site).as_posix(): (pack.sha256(path.read_bytes()), path.stat().st_mode)
        for path in site.rglob("*") if path.is_file()
    }


def check_installed_route(package, original, original_digest, integrated, workspace):
    # The packaged fresh integration has already verified the exact original ZIP.
    source = original.read_bytes()
    assert pack.sha256(source) == original_digest
    with zipfile.ZipFile(io.BytesIO(source)) as archive:
        archive.extractall(workspace)
    site = workspace / "4images"
    (site / "install.php").unlink()
    preserved = {
        "config.php": b"<?php throw new RuntimeException('File updates must not execute gallery configuration');",
        "templates/local-note.txt": b"Local template notes",
        "data/media/local-example.txt": b"Local media fixture",
    }
    for name, data in preserved.items():
        (site / name).write_bytes(data)
    before = inventory(site)

    def preview():
        return json.loads(integrate(package, original, "--plan-existing", site))

    def update(mode):
        return integrate(package, original, mode, site, "packaged-update")

    plan = preview()
    counts = plan["counts"]
    assert not counts["blocked"] and counts["add"] > 0 and counts["replace"] > 0
    changed = counts["add"] + counts["replace"]
    for mode in ("--stage-existing", "--verify-existing", "--checkpoint-existing", "--verify-checkpoint"):
        update(mode)
    staged = package / ".local/updates/packaged-update"
    assert json.loads((staged / "integration.json").read_bytes())["changes"] == plan["changes"]
    assert set(inventory(staged / "payload")) == set(plan["changes"])
    assert inventory(site) == before
    assert json.loads(update("--activate-existing"))["changed"] == changed
    assert json.loads(update("--inspect-recovery"))["counts"] == {"after": changed}
    assert preview()["counts"] == {"blocked": 0, "add": 0, "replace": 0}
    # Compare the entire active file set independently of the updater's plan.
    # Fresh setup has no local files and still includes the removed installer.
    expected = {name: digest for name, (digest, _) in inventory(integrated).items()}
    del expected["install.php"]
    expected.update({name: pack.sha256(data) for name, data in preserved.items()})
    actual = {name: digest for name, (digest, _) in inventory(site).items()}
    assert actual == expected, sorted(name for name in actual.keys() | expected.keys()
                                      if actual.get(name) != expected.get(name))
    assert json.loads(update("--rollback-existing"))["changed"] == changed
    assert json.loads(update("--inspect-recovery"))["counts"] == {"before": changed}
    assert inventory(site) == before
    assert preview() == plan
    print(f"Packaged existing-site rehearsal passed for {counts['add']} additions and "
          f"{counts['replace']} replacements, including file rollback.")


def run(original, revision):
    files, manifest = pack.package_files(revision)
    digest = manifest["suite_commit"]
    policy = json.loads(pack.git("show", digest + ":" + pack.ALLOWLIST))
    has_checksums = policy["format"] >= 3
    assert manifest.get("checksums") == (pack.CHECKSUMS if has_checksums else None)
    first = pack.zip_bytes(files, manifest)
    second_files, second_manifest = pack.package_files(digest)
    assert first == pack.zip_bytes(second_files, second_manifest)
    if "docs/PACKAGE.md" in files:
        assert pack.PACKAGE_DOCS <= files.keys()
        assert not {"README.md", "README.de.md"} & files.keys()
        # A local link must resolve either to a payload file or to a documented checkout-only target.
        files_with_bad_link = {"docs/PACKAGE.md": b"[Missing](NOT-PACKAGED.md)\n"}
        try:
            pack.check_documentation(files_with_bad_link, files_with_bad_link)
        except ValueError as error:
            assert "docs/PACKAGE.md -> NOT-PACKAGED.md" in str(error)
        else:
            raise AssertionError("A missing package documentation target was accepted.")
    selected_manifest = next(name for name in files if name.startswith(pack.PATCH_ROOT) and name.endswith(".json"))
    incomplete = {name: data for name, data in files.items() if name != selected_manifest}
    try:
        pack.check_patches(incomplete, files)
    except ValueError as error:
        assert "omits patch manifests" in str(error)
    else:
        raise AssertionError("The package closed successfully with an omitted patch manifest.")

    with tempfile.TemporaryDirectory(prefix="fourcms-distribution-") as directory:
        path = Path(directory)
        foreign = path / "foreign"
        pack.git("init", "--quiet", str(foreign))
        foreign_git = foreign / ".git"
        with patch.dict("os.environ", {"GIT_DIR": str(foreign_git), "GIT_WORK_TREE": str(foreign),
                                      "GIT_OBJECT_DIRECTORY": str(foreign_git / "objects")}):
            foreign_files, foreign_manifest = pack.package_files(revision)
        assert pack.zip_bytes(foreign_files, foreign_manifest) == first

        candidate = path / "rehearsal.zip"
        candidate.write_bytes(first)
        pack.verify_package(candidate, first)
        try:
            pack.publish_package(candidate, b"unexpected conflicting build")
        except ValueError:
            pass
        else:
            raise AssertionError("A conflicting package was accepted.")
        assert candidate.read_bytes() == first

        recovered = path / "from-package"
        with zipfile.ZipFile(candidate) as archive:
            names = archive.namelist()
            expected = set(files) | {pack.MANIFEST}
            assert names == sorted(expected | ({pack.CHECKSUMS} if has_checksums else set()))
            received = json.loads(archive.read(pack.MANIFEST))
            assert received == manifest and received["publication"] == "pending-rights-review"
            for name in received["files"]:
                entry = archive.getinfo(name)
                content = archive.read(entry)
                row = received["files"][name]
                assert entry.date_time == pack.FIXED_TIME and entry.compress_type == zipfile.ZIP_STORED
                assert len(content) == row["bytes"] and pack.sha256(content) == row["sha256"]
                assert row["rights"] == "pending-review"
            archive.extractall(recovered)
        if has_checksums:
            check_extracted_files(recovered, expected)

        reference = path / "from-commit"
        reference.mkdir()
        tracked = pack.git("archive", "--format=tar", digest, "--",
                           "dev/prepare.php", "dev/patch.php", "dev/integrate.php", "dev/baseline.json", "dev/patches")
        with tarfile.open(fileobj=io.BytesIO(tracked), mode="r:") as archive:
            archive.extractall(reference, filter="data")

        plan = integrate(reference, original, "--plan")
        assert integrate(recovered, original, "--plan") == plan
        assert not (recovered / ".local").exists()
        assert integrate(recovered, original, "--apply", "standalone").startswith(b"Integrated 4images and 4cms:")
        assert integrate(recovered, original, "--verify", "standalone").startswith(b"Verified existing integration:")
        output = recovered / ".local/integrations/standalone"
        assert (output / "integration.json").read_bytes() == plan
        assert not (output / "site/config.php").exists()
        for source in sorted((output / "site").glob("fourcms-setup*.php")):
            subprocess.run(["php", "-l", str(source)], check=True, capture_output=True)
        if "docs/UPDATING.md" in files:
            assert "docs/UPDATING.de.md" in files
            site = output / "site"
            (site / "config.php").write_text("<?php throw new RuntimeException('Preview must not load configuration');")
            preview = json.loads(integrate(recovered, original, "--plan-existing", site))
            assert preview["counts"] == {"blocked": 0, "add": 0, "replace": 0}
            assert not (recovered / ".local/updates").exists()
            if Path("/dev/full").is_char_device():
                with open("/dev/full", "wb") as full:
                    failed = subprocess.run(
                        ["php", str(recovered / "dev/integrate.php"), str(original), "--plan-existing", str(site)],
                        stdout=full, stderr=subprocess.PIPE, cwd=recovered,
                    )
                assert failed.returncode == 1 and b"complete update preview" in failed.stderr
            check_installed_route(recovered, original, manifest["original"]["sha256"], output / "site", path / "installed")
    print(f"Verified {len(files)} payload files, byte-identical ZIPs and standalone integration from {digest}.")
    print(f"Rehearsal ZIP SHA-256 {pack.sha256(first)}")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("archive", type=lambda path: Path(path).resolve(strict=True))
    parser.add_argument("--revision", default="HEAD")
    args = parser.parse_args()
    if not __debug__:
        parser.error("run without optimization so regression assertions remain enabled")
    run(args.archive, args.revision)
