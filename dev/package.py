"""Build and verify a local 4cms distribution rehearsal from a committed tree."""

import argparse
import hashlib
import io
import json
import os
import posixpath
import re
import subprocess
import tempfile
import zipfile
from pathlib import Path
from urllib.parse import unquote, urlsplit


ROOT = Path(__file__).resolve().parents[1]
ALLOWLIST = "dev/distribution-files.json"
MANIFEST = "distribution.json"
CHECKSUMS = "SHA256SUMS"
FIXED_TIME = (1980, 1, 1, 0, 0, 0)
ROLES = {
    "documentation", "integration", "migration", "patch-manifest", "patch-fragment",
    "suite-component", "third-party-bundle-or-notice",
}
PATCH_ROOT = "dev/patches/"
BROWSER_FILES = {"dev/browser/index.php", "dev/browser-view.php"}
MIGRATION_FILES = {"dev/migrations/002-tags.php", "dev/migrations/003-image-credit.php", "dev/migrations/004-pages-meta.php"}
REQUIRED = {
    "dev/baseline.json", "dev/integrate.php", "dev/patch.php", "dev/prepare.php",
    "dev/patches/fourcms-gallery-LICENSE.txt", "dev/patches/fourcms-tabler-LICENSE.txt",
    "docs/INSTALLATION.md", "docs/INSTALLATION.de.md", "docs/INTEGRATION.md", "docs/INTEGRATION.de.md",
}
PACKAGE_DOCS = {"docs/PACKAGE.md", "docs/PACKAGE.de.md", "CHANGELOG.md", "CHANGELOG.de.md"}
PROJECT_LINKS = {
    "CHANGELOG.md": {
        "README.md", "docs/ARCHITECTURE.md", "docs/DISTRIBUTION.md", "docs/PROJECT-STATUS.md",
        "docs/SURFACES.md", "dev/demo-gallery/README.md",
    },
    "CHANGELOG.de.md": {
        "README.de.md", "docs/ARCHITECTURE.de.md", "docs/DISTRIBUTION.de.md", "docs/PROJECT-STATUS.de.md",
        "docs/SURFACES.de.md", "dev/demo-gallery/README.md",
    },
}


def git(*arguments, data=None):
    # A caller such as a Git hook can supply the context of a different repository.
    env = {key: value for key, value in os.environ.items() if not key.startswith("GIT_")}
    env["GIT_CEILING_DIRECTORIES"] = str(ROOT.parent)
    process = subprocess.run(
        ["git", "--no-replace-objects", *arguments], cwd=ROOT, env=env, input=data, capture_output=True,
    )
    if process.returncode:
        raise ValueError(f"Git operation failed: {arguments[0]}")
    return process.stdout


def sha256(data):
    return hashlib.sha256(data).hexdigest()


def json_bytes(value):
    return (json.dumps(value, ensure_ascii=False, indent=2, sort_keys=True) + "\n").encode()


def allowed_path(path):
    if re.fullmatch(r"(?:README|CHANGELOG|docs/[A-Z][A-Z-]*)(?:\.de)?\.md", path):
        return True
    if path in REQUIRED or path in BROWSER_FILES or path in MIGRATION_FILES:
        return True
    return re.fullmatch(
        r"dev/patches/[A-Za-z0-9][A-Za-z0-9_.-]*\.(?:json|php|js|css|html|txt|svg|ico|png|webmanifest)",
        path,
    ) is not None


def read_blobs(ids):
    raw = io.BytesIO(git("cat-file", "--batch", data=("".join(oid + "\n" for oid in ids)).encode()))
    blobs = {}
    for expected in ids:
        header = raw.readline().decode("ascii").strip().split()
        if len(header) != 3 or header[:2] != [expected, "blob"] or not header[2].isdecimal():
            raise ValueError("Unexpected Git blob header.")
        size = int(header[2])
        content = raw.read(size)
        if len(content) != size or raw.read(1) != b"\n":
            raise ValueError("Incomplete Git blob.")
        blobs[expected] = content
    if raw.read(1):
        raise ValueError("Unexpected Git data after the selected files.")
    return blobs


def check_patches(files, tree):
    manifests = {name for name in tree if name.startswith(PATCH_ROOT) and name.endswith(".json")}
    selected = {name for name in files if name.startswith(PATCH_ROOT)}
    if not manifests or not manifests <= selected:
        raise ValueError("The package omits patch manifests used by the integration command.")
    closure = set(manifests)
    targets = set()
    for name in sorted(manifests):
        spec = json.loads(files[name])
        target = spec["path"]
        if target in targets:
            raise ValueError(f"Duplicate patch target: {target}")
        targets.add(target)
        source = spec.get("source")
        if source is not None:
            if not isinstance(source, str) or re.fullmatch(r"[A-Za-z0-9][A-Za-z0-9._-]*", source) is None:
                raise ValueError(f"Invalid source in patch manifest: {name}")
            asset = PATCH_ROOT + source
            if asset not in files or sha256(files[asset]) != spec.get("after"):
                raise ValueError(f"Missing or changed patch asset: {asset}")
            closure.add(asset)
        fragment = name.removesuffix(".json") + ".php.txt"
        if fragment in tree:
            closure.add(fragment)
    if closure != selected:
        raise ValueError("Patch files do not match the manifest dependency closure.")


def check_documentation(files, tree):
    for name in sorted(files):
        if not name.endswith(".md"):
            continue
        for target in re.findall(r"\]\(([^\s)]+)\)", files[name].decode("utf-8")):
            url = urlsplit(target)
            if url.scheme or url.netloc or not url.path:
                continue
            path = posixpath.normpath(posixpath.join(posixpath.dirname(name), unquote(url.path)))
            # Private evidence stays outside the distribution; project records link it explicitly.
            if path.startswith("../.local/evidence/") or path.startswith(".local/evidence/"):
                continue
            if path not in files and not (path in PROJECT_LINKS.get(name, ()) and path in tree):
                raise ValueError(f"Documentation link outside the local package: {name} -> {target}")


def package_files(ref):
    top_level = Path(os.fsdecode(git("rev-parse", "--show-toplevel").removesuffix(b"\n"))).resolve()
    if top_level != ROOT:
        raise ValueError("The source Git worktree does not match the suite directory.")
    revision = git("rev-parse", "--verify", "--end-of-options", ref + "^{commit}").decode("ascii").strip()
    policy = json.loads(git("show", revision + ":" + ALLOWLIST))
    roles = policy["files"]
    policy_format = policy["format"]
    if policy_format not in {1, 2, 3} or not REQUIRED <= roles.keys():
        raise ValueError("The package file policy is incomplete or unsupported.")
    if policy_format >= 2 and (
        not PACKAGE_DOCS <= roles.keys() or {"README.md", "README.de.md"} & roles.keys()
    ):
        raise ValueError("The package file policy is incomplete or unsupported.")
    for name, role in roles.items():
        if not allowed_path(name) or role not in ROLES:
            raise ValueError(f"Invalid entry in the local package policy: {name}")
    if len({name.lower() for name in roles}) != len(roles):
        raise ValueError("Case-insensitive name collision in the package policy.")

    tree = {}
    for item in git("ls-tree", "-r", "-z", "--full-tree", revision).split(b"\0"):
        if item:
            details, name = item.split(b"\t", 1)
            tree[os.fsdecode(name)] = details.decode("ascii").split()
    if BROWSER_FILES.intersection(tree) and not BROWSER_FILES <= roles.keys():
        raise ValueError("The browser integration files must be packaged together.")
    ids = {}
    for name in sorted(roles):
        mode, kind, oid = tree.get(name, ("", "", ""))
        if mode not in {"100644", "100755"} or kind != "blob":
            raise ValueError(f"Package input is absent or not a regular Git file: {name}")
        ids[name] = oid
    blobs = read_blobs(dict.fromkeys(ids.values()))
    files = {name: blobs[oid] for name, oid in ids.items()}
    check_patches(files, tree)
    if policy_format >= 2:
        check_documentation(files, tree)
    baseline = json.loads(files["dev/baseline.json"])
    manifest = {
        "format": 1,
        "product": "4cms",
        "kind": "local-distribution-rehearsal",
        "publication": "pending-rights-review",
        "suite_commit": revision,
        "original": {
            "product": baseline["product"],
            "version": baseline["version"],
            "sha256": baseline["archiveSha256"],
            "bytes": baseline["archiveBytes"],
        },
        "files": {name: {"role": roles[name], "bytes": len(data), "sha256": sha256(data),
                         "git_blob": ids[name], "rights": "pending-review"}
                  for name, data in files.items()},
    }
    # Preserve the exact archive layout of earlier committed policies.
    if policy_format >= 3:
        manifest["checksums"] = CHECKSUMS
    return files, manifest


def zip_bytes(files, manifest):
    entries = files | {MANIFEST: json_bytes(manifest)}
    if "checksums" in manifest:
        if manifest["checksums"] != CHECKSUMS or CHECKSUMS in entries:
            raise ValueError("Invalid package checksum list.")
        # Include the manifest itself. The independently recorded ZIP digest
        # covers the list and avoids a circular checksum dependency.
        entries[CHECKSUMS] = "".join(
            f"{sha256(data)}  {name}\n" for name, data in sorted(entries.items())
        ).encode("ascii")
    result = io.BytesIO()
    with zipfile.ZipFile(result, "w", compression=zipfile.ZIP_STORED) as archive:
        for name, data in sorted(entries.items()):
            info = zipfile.ZipInfo(name, date_time=FIXED_TIME)
            info.create_system = 3
            info.external_attr = 0o100644 << 16
            archive.writestr(info, data)
    return result.getvalue()


def package_directory(create):
    local = ROOT / ".local"
    folder = local / "packages"
    for path in (local, folder):
        if create:
            path.mkdir(mode=0o700, exist_ok=True)
        if path.resolve() != path or not path.is_dir() or path.stat().st_mode & 0o077:
            raise ValueError("The local package directories must be private, regular directories.")
    return folder


def verify_package(path, expected):
    if path.is_symlink() or not path.is_file() or path.stat().st_size != len(expected) or path.read_bytes() != expected:
        raise ValueError("The package differs from the selected commit. Its files were preserved.")


def publish_package(path, content):
    with tempfile.NamedTemporaryFile(dir=path.parent, prefix=".fourcms-package-") as staged:
        staged.write(content)
        staged.flush()
        try:
            path.hardlink_to(staged.name)
        except FileExistsError:
            verify_package(path, content)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("command", choices=("inventory", "build", "verify"))
    parser.add_argument("name", nargs="?")
    parser.add_argument("--revision", default="HEAD")
    args = parser.parse_args()
    if args.command == "inventory":
        if args.name is not None:
            parser.error("inventory does not take a package name")
    elif not args.name or not re.fullmatch(r"[a-z0-9][a-z0-9_-]{0,62}", args.name):
        parser.error("give a package name of 1–63 lower-case letters, digits, underscores or hyphens")
    try:
        files, manifest = package_files(args.revision)
        if args.command == "inventory":
            print(json_bytes(manifest).decode(), end="")
            return
        expected = zip_bytes(files, manifest)
        path = package_directory(args.command == "build") / (args.name + ".zip")
        if args.command == "build":
            publish_package(path, expected)
        verify_package(path, expected)
        print(f"Verified local distribution rehearsal: {path}")
        print(f"Commit {manifest['suite_commit']} · SHA-256 {sha256(expected)}")
    except (OSError, ValueError, KeyError, TypeError) as error:
        raise SystemExit(str(error))


if __name__ == "__main__":
    main()
