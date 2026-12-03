"""Save and restore an offline 4images media snapshot paired with an SQL dump."""

import argparse
import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import re
import shutil
import stat
import tempfile
import zipfile


MEDIA_ROOTS = ("media", "thumbnails", "tmp_media", "tmp_thumbnails")
FORMAT = "4cms-media/1"
MANIFEST = "manifest.json"
MANIFEST_LIMIT = 64 * 1024**2
CHUNK_SIZE = 1024**2
DIR_FLAGS = os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW


def transfer(source, output=None, expected_size=None):
    digest = hashlib.sha256()
    size = 0
    while block := source.read(CHUNK_SIZE):
        size += len(block)
        if expected_size is not None and size > expected_size:
            raise ValueError("File exceeds its expected size.")
        digest.update(block)
        if output is not None:
            output.write(block)
    if expected_size is not None and size != expected_size:
        raise ValueError("File size does not match the snapshot.")
    return {"size": size, "sha256": digest.hexdigest()}


def checked_regular_file(directory, name):
    flags = os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK
    fd = os.open(name, flags, dir_fd=directory)
    if not stat.S_ISREG(os.fstat(fd).st_mode):
        os.close(fd)
        raise ValueError("A regular file is required.")
    return os.fdopen(fd, "rb")


def sql_digest(sql_dump):
    with checked_regular_file(None, sql_dump) as dump:
        return transfer(dump)["sha256"]


def media_path(name):
    parts = name.split("/")
    if (
        len(parts) < 2 or parts[0] != "data" or parts[1] not in MEDIA_ROOTS
        or any(part in ("", ".", "..") or "\\" in part or any(ord(char) < 32 for char in part) for part in parts)
    ):
        raise ValueError("Invalid media snapshot path.")
    return PurePosixPath(*parts)


def capture(directory, relative, bundle, directories, files):
    directories.append(relative)
    for name in sorted(os.listdir(directory)):
        path = f"{relative}/{name}"
        media_path(path)
        mode = os.stat(name, dir_fd=directory, follow_symlinks=False).st_mode
        if stat.S_ISDIR(mode):
            child = os.open(name, DIR_FLAGS, dir_fd=directory)
            try:
                capture(child, path, bundle, directories, files)
            finally:
                os.close(child)
        elif stat.S_ISREG(mode):
            with checked_regular_file(directory, name) as source:
                before = os.fstat(source.fileno())
                with bundle.open(path, "w", force_zip64=True) as output:
                    files[path] = transfer(source, output, before.st_size)
                after = os.fstat(source.fileno())
                if (before.st_mtime_ns, before.st_ctime_ns) != (after.st_mtime_ns, after.st_ctime_ns):
                    raise ValueError("A media file changed while being saved. Stop writes and retry.")
        else:
            raise ValueError("The media tree contains a symbolic link or special file.")


def backup(site, sql_dump, archive):
    site = site.resolve(strict=True)
    if archive.resolve().is_relative_to(site):
        raise ValueError("Save media snapshots outside the application tree.")
    if archive.exists() or archive.is_symlink():
        raise FileExistsError("Media snapshot archive already exists.")
    digest = sql_digest(sql_dump)
    directories, files = [], {}
    fd = os.open(site, DIR_FLAGS)
    try:
        data = os.open("data", DIR_FLAGS, dir_fd=fd)
    finally:
        os.close(fd)

    try:
        with tempfile.NamedTemporaryFile(dir=archive.parent, prefix=".fourcms-media-") as staged:
            with zipfile.ZipFile(staged, "w", zipfile.ZIP_DEFLATED, compresslevel=3) as bundle:
                for folder in MEDIA_ROOTS:
                    fd = os.open(folder, DIR_FLAGS, dir_fd=data)
                    try:
                        capture(fd, f"data/{folder}", bundle, directories, files)
                    finally:
                        os.close(fd)
                manifest = {
                    "format": FORMAT,
                    "database_sha256": digest,
                    "directories": directories,
                    "files": files,
                }
                encoded = json.dumps(manifest, ensure_ascii=False, sort_keys=True).encode()
                if len(encoded) > MANIFEST_LIMIT:
                    raise ValueError("Media manifest exceeds its limit.")
                bundle.writestr(MANIFEST, encoded)
            if sql_digest(sql_dump) != digest:
                raise ValueError("The SQL dump changed while the media snapshot was saved.")
            staged.flush()
            os.fsync(staged.fileno())
            os.link(staged.name, archive)
    finally:
        os.close(data)
    return manifest


def validate(bundle, dump_hash):
    entries = bundle.infolist()
    members = {entry.filename: entry for entry in entries}
    if (
        len(entries) != len(members) or any(entry.orig_filename != entry.filename for entry in entries)
        or MANIFEST not in members or members[MANIFEST].file_size > MANIFEST_LIMIT
    ):
        raise ValueError("Invalid media snapshot manifest entry.")
    manifest = json.loads(bundle.read(MANIFEST))
    if not isinstance(manifest, dict) or manifest.get("format") != FORMAT:
        raise ValueError("Unsupported media snapshot format.")
    if manifest.get("database_sha256") != dump_hash:
        raise ValueError("The media snapshot belongs to a different SQL dump.")
    dirs, files = manifest.get("directories"), manifest.get("files")
    if not isinstance(dirs, list) or not all(isinstance(name, str) for name in dirs) or not isinstance(files, dict):
        raise ValueError("Invalid media paths in the manifest.")
    root_paths = {f"data/{folder}" for folder in MEDIA_ROOTS}
    folders = set(dirs)
    if len(dirs) != len(folders) or not root_paths <= folders or folders & files.keys():
        raise ValueError("Invalid directory inventory.")
    if members.keys() != files.keys() | {MANIFEST}:
        raise ValueError("Archive contents differ from the media manifest.")
    for name in folders | files.keys():
        path = media_path(name)
        if name not in root_paths and path.parent.as_posix() not in folders:
            raise ValueError("A media path is missing its parent directory.")

    for name, metadata in files.items():
        member = members[name]
        file_type = stat.S_IFMT(member.external_attr >> 16)
        if (
            file_type not in (0, stat.S_IFREG)
            or not isinstance(metadata, dict)
            or type(metadata.get("size")) is not int
            or metadata["size"] != member.file_size
            or not isinstance(metadata.get("sha256"), str)
            or not re.fullmatch(r"[a-f0-9]{64}", metadata["sha256"])
        ):
            raise ValueError("Invalid media file metadata.")
    return manifest


def restore(archive, sql_dump, output):
    parent = output.parent.resolve(strict=True)
    metadata = parent.stat()
    if metadata.st_uid != os.geteuid() or metadata.st_mode & 0o022:
        raise ValueError("Restore requires a parent directory controlled by the current user.")
    output = parent / output.name
    if output.exists() or output.is_symlink():
        raise FileExistsError("Restore output already exists.")
    dump_hash = sql_digest(sql_dump)
    with zipfile.ZipFile(archive) as bundle:
        manifest = validate(bundle, dump_hash)
        files = manifest["files"]
        if sum(item["size"] for item in files.values()) > shutil.disk_usage(output.parent).free:
            raise ValueError("The destination has insufficient space for the media snapshot.")
        output.mkdir(mode=0o700)
        try:
            (output / "data").mkdir(mode=0o700)
            for name in sorted(manifest["directories"]):
                (output / name).mkdir(mode=0o700)
            for name, expected in files.items():
                with bundle.open(name) as source, (output / name).open("xb") as target:
                    os.fchmod(target.fileno(), 0o600)
                    if transfer(source, target, expected["size"]) != expected:
                        raise ValueError("A restored media file failed its SHA-256 check.")
            if sql_digest(sql_dump) != dump_hash:
                raise ValueError("The SQL dump changed while the media snapshot was restored.")
        except BaseException:
            shutil.rmtree(output)
            raise
    return manifest


if __name__ == "__main__":
    cli = argparse.ArgumentParser(description=__doc__)
    commands = cli.add_subparsers(dest="action", required=True)
    save = commands.add_parser("backup")
    save.add_argument("site", type=Path)
    save.add_argument("sql_dump", type=Path)
    save.add_argument("archive", type=Path)
    recover = commands.add_parser("restore")
    recover.add_argument("archive", type=Path)
    recover.add_argument("sql_dump", type=Path)
    recover.add_argument("output", type=Path, help="new private staging directory outside all web roots")
    args = cli.parse_args()
    try:
        if args.action == "backup":
            result = backup(args.site, args.sql_dump, args.archive)
        else:
            result = restore(args.archive, args.sql_dump, args.output)
        print(f"{len(result['files'])} media files verified against the SQL dump.")
    except (OSError, ValueError, zipfile.BadZipFile, RuntimeError) as error:
        cli.exit(1, f"{error}\n")
