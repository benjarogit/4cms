"""Regression cases for the offline media snapshot format."""

import hashlib
from pathlib import Path
import tempfile
import warnings
import zipfile

from media_snapshot import MANIFEST, MEDIA_ROOTS, backup, restore


def expect_error(run, fragment):
    try:
        run()
    except (OSError, ValueError) as error:
        if fragment not in str(error):
            raise
    else:
        raise AssertionError(f"Expected failure: {fragment}")


def check(workspace):
    site = workspace / "site"
    for folder in MEDIA_ROOTS:
        (site / "data" / folder).mkdir(parents=True)
    (site / "data/media/12/big").mkdir(parents=True)
    (site / "data/thumbnails/empty").mkdir()
    fixture = {
        "data/media/12/Ansicht Köln.png": b"original",
        "data/media/12/big/Ansicht Köln.png": b"full resolution",
        "data/thumbnails/index.html": b"",
        "data/tmp_media/pending.jpg": b"waiting",
        "data/tmp_thumbnails/pending.jpg": b"thumbnail",
    }
    for name, body in fixture.items():
        (site / name).write_bytes(body)

    dump, archive = workspace / "database.sql", workspace / "media.zip"
    dump.write_bytes(b"-- synthetic database backup\n")
    output = workspace / "result"
    saved = backup(site, dump, archive)
    restored = restore(archive, dump, output)
    assert saved == restored and set(restored["files"]) == fixture.keys()
    assert archive.stat().st_mode & 0o777 == 0o600
    assert output.stat().st_mode & 0o777 == 0o700
    assert (output / "data/thumbnails/empty").is_dir()
    for name, body in fixture.items():
        assert (site / name).read_bytes() == (output / name).read_bytes() == body
        assert (output / name).stat().st_mode & 0o777 == 0o600
        assert restored["files"][name]["sha256"] == hashlib.sha256(body).hexdigest()
    expect_error(lambda: restore(archive, dump, output), "already exists")
    expect_error(lambda: backup(site, dump, archive), "already exists")
    shared = workspace / "shared"
    shared.mkdir()
    shared.chmod(0o777)
    expect_error(lambda: restore(archive, dump, shared / "result"), "controlled by the current user")
    assert not (shared / "result").exists()

    other = workspace / "other.sql"
    other.write_bytes(b"-- another snapshot\n")
    suspect = workspace / "suspect"
    expect_error(lambda: restore(archive, other, suspect), "different SQL dump")
    assert not suspect.exists()
    with zipfile.ZipFile(archive) as source:
        contents = {entry.filename: source.read(entry) for entry in source.infolist()}
    name = "data/tmp_media/pending.jpg"
    modified = workspace / "modified.zip"
    with zipfile.ZipFile(modified, "w") as bundle:
        for path, data in contents.items():
            bundle.writestr(path, b"changed" if path == name else data)
    expect_error(lambda: restore(modified, dump, suspect), "SHA-256")
    assert not suspect.exists()

    missing = workspace / "missing.zip"
    with zipfile.ZipFile(missing, "w") as bundle:
        bundle.writestr(MANIFEST, contents[MANIFEST])
    expect_error(lambda: restore(missing, dump, suspect), "contents differ")
    assert not suspect.exists()

    duplicate = workspace / "duplicate.zip"
    with zipfile.ZipFile(duplicate, "w") as bundle, warnings.catch_warnings():
        warnings.filterwarnings("ignore", message="Duplicate name:", category=UserWarning)
        for path, data in contents.items():
            bundle.writestr(path, data)
        bundle.writestr(name, fixture[name])
    expect_error(lambda: restore(duplicate, dump, suspect), "manifest entry")
    assert not suspect.exists()

    (site / "data/media/link.png").symlink_to(dump)
    failed = workspace / "unsafe.zip"
    expect_error(lambda: backup(site, dump, failed), "symbolic link")
    assert not failed.exists()
    assert dump.read_bytes() == b"-- synthetic database backup\n"


if __name__ == "__main__":
    with tempfile.TemporaryDirectory(prefix="fourcms-media-test-") as directory:
        check(Path(directory))
    print("Media snapshot checks passed: SQL pairing, file hashes, private modes, conflict and cleanup.")
