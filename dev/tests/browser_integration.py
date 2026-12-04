"""Exercise the browser bootstrap against a checkout or an unpacked rehearsal package."""

import argparse
from contextlib import contextmanager
import hashlib
from html.parser import HTMLParser
from http.cookiejar import CookieJar
from io import BytesIO
import json
import os
from pathlib import Path
import re
import secrets
import subprocess
import tempfile
import time
import urllib.error
import urllib.request
import zipfile


class Form(HTMLParser):
    def __init__(self, body):
        super().__init__()
        self.language = self.csrf = self.source = None
        self.body = body
        self.multipart = False
        self.inputs = set()
        self.feed(body)

    def handle_starttag(self, tag, attrs):
        fields = dict(attrs)
        if tag == "html":
            self.language = fields.get("lang")
        if tag == "form" and fields.get("method", "").lower() == "post":
            self.multipart |= fields.get("enctype") == "multipart/form-data"
        if tag in ("input", "select"):
            self.inputs.add(fields.get("name"))
            if fields.get("name") == "csrf":
                self.csrf = fields.get("value")
            if fields.get("name") == "source":
                self.source = fields.get("value")


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None


def multipart(fields, archive):
    boundary = secrets.token_hex(20)
    parts = []
    for name, value in fields.items():
        parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{name}"\r\n\r\n{value}\r\n'.encode())
    if archive is not None:
        parts.extend([
            f'--{boundary}\r\nContent-Disposition: form-data; name="archive"; filename="original.zip"\r\n'.encode(),
            b'Content-Type: application/zip\r\n\r\n', archive, b'\r\n',
        ])
    parts.append(f'--{boundary}--\r\n'.encode())
    return b''.join(parts), {"Content-Type": f"multipart/form-data; boundary={boundary}"}


@contextmanager
def serve(root, key_file, document_root=None, existing=None, settings=()):
    # Let PHP reserve an ephemeral loopback port. Keep uploads, sessions and logs private.
    runtime = root / ("installer-runtime" if document_root else "runtime")
    runtime.mkdir(mode=0o700)
    log = runtime / "server.log"
    env = dict(os.environ, FOURCMS_SETUP_ALLOW_HTTP="1", FOURCMS_SETUP_KEY_FILE=str(key_file))
    env.pop("PHP_CLI_SERVER_WORKERS", None)
    env.pop("FOURCMS_EXISTING_SITE", None)
    if existing:
        env["FOURCMS_EXISTING_SITE"] = str(existing)
    command = [
        "php", "-d", "error_reporting=-1", "-d", "display_errors=0", "-d", "log_errors=1",
        "-d", "error_log=/dev/stderr", "-d", "upload_max_filesize=2M", "-d", "post_max_size=4M",
        "-d", f"session.save_path={runtime}", "-d", f"upload_tmp_dir={runtime}",
        *(part for setting in settings for part in ("-d", setting)),
        "-S", "127.0.0.1:0", "-t", str(document_root or root / "dev/browser"),
    ]
    with log.open("wb") as output, subprocess.Popen(command, cwd=root, env=env, stdout=output, stderr=output) as php:
        try:
            for _ in range(100):
                match = re.search(r"Development Server \((http://127\.0\.0\.1:\d+)\) started", log.read_text())
                if match:
                    break
                if php.poll() is not None:
                    raise RuntimeError("PHP exited before serving the browser fixture.")
                time.sleep(.05)
            else:
                raise RuntimeError("Timed out starting the loopback PHP fixture.")
            yield match[1] + ("/install.php" if document_root else "/index.php")
        finally:
            php.terminate()
    errors = re.findall(r"PHP (Fatal error|Warning|Notice|Deprecated|Parse error)", log.read_text())
    assert not errors, f"Unexpected PHP diagnostics: {errors}"


def stage(suite, root):
    # Only link integration inputs. All generated files belong to the disposable fixture.
    dev = suite / "dev"
    files = [dev / "baseline.json", *dev.glob("*.php")]
    for folder in ("browser", "patches"):
        files.extend(path for path in (dev / folder).rglob("*") if path.is_file())
    for source in files:
        target = root / source.relative_to(suite)
        target.parent.mkdir(parents=True, exist_ok=True)
        target.hardlink_to(source)


def exercise(suite, root, original, source):
    stage(suite, root)
    key = secrets.token_hex(32)
    key_file = root / "setup-key"
    local = root / ".local"
    integrations = local / "integrations"
    target = integrations / "browser"
    site = target / "site"
    data = original.read_bytes()
    baseline = json.loads((root / "dev/baseline.json").read_text())
    assert hashlib.sha256(data).hexdigest() == baseline["archiveSha256"], "Supply the verified 4images 1.11 ZIP."
    client = urllib.request.build_opener(
        urllib.request.ProxyHandler({}), NoRedirect(), urllib.request.HTTPCookieProcessor(CookieJar())
    )
    restored = root / "4images" if source == "server" else site
    with serve(root, key_file, existing=restored) as url:
        def request(expected, fields=None, archive=None, language="en", selected=source, route="fresh"):
            body, headers = multipart(fields, archive) if fields is not None else (None, {})
            req = urllib.request.Request(f"{url}?lang={language}&route={route}&source={selected}", body, headers)
            try:
                response = client.open(req, timeout=60)
            except urllib.error.HTTPError as error:
                response = error
            with response:
                html = response.read().decode("utf-8")
                assert response.status == expected, f"{source} {req.get_method()}: expected {expected}, got {response.status}"
                for submitted in {key, (fields or {}).get("key", key)}:
                    assert submitted not in html and submitted not in str(response.headers), "The setup key was reflected."
                assert "no-store" in response.headers.get("Cache-Control", "")
                if expected == 409:
                    assert "install.php" not in html
                return Form(html)

        with client.open(url) as response:
            welcome = Form(response.read().decode())
            assert not welcome.multipart and "route=fresh" in welcome.body and "route=existing" in welcome.body
        assert "4cms einrichten" in request(200, language="de", route="choose").body
        request(503)
        key_file.write_text(key + "\n")
        key_file.chmod(0o600)
        # Check the GitHub option without contacting the remote service.
        assert request(200, selected="github").source == "github"
        for language in ("de", "en"):
            form = request(200, language=language)
            assert form.language == language and form.csrf, f"Missing {language} bootstrap form or CSRF field."
            assert form.multipart and form.source == source and {"key", "confirm"} <= form.inputs
            assert ("archive" in form.inputs) == (source == "upload")
        fields = dict(csrf=form.csrf, key=key, source=source, confirm="1", route="fresh")
        upload = data if source == "upload" else None
        if source == "upload":
            request(403, fields | {"csrf": "invalid"}, upload)
            request(403, fields | {"key": secrets.token_hex(32)}, upload)
            request(422, fields | {"confirm": ""}, upload)
            request(422, fields | {"source": "unsupported"})
            request(422, fields)
            request(413, fields, bytes(2 * 1024 * 1024 + 1))
            request(422, fields, data[:-1] + bytes([data[-1] ^ 1]))
            # Remove only a fixture hard link to trigger a failure *after* extraction.
            asset = Path("dev/patches/fourcms-gallery.css")
            (root / asset).unlink()
            request(503, fields, upload)
            (root / asset).hardlink_to(suite / asset)
        elif source == "server":
            local.mkdir(mode=0o700, exist_ok=True)
            request(422, fields)
            (local / "4images1.11.zip").write_bytes(data)

        assert "Nothing ran" in request(400, fields | {"route": "existing"}, upload).body
        assert not target.exists(), "A rejected request published an integration."
        assert not list(integrations.glob(".fourcms-integrate-*")), "An unsuccessful submission left staging files."
        language = "de" if source == "server" else "en"
        assert request(201, fields, upload, language).language == language
        assert (site / "install.php").is_file() and not (site / "config.php").exists()
        receipt = (target / "integration.json").read_bytes()
        origin = json.loads(receipt)["original"]
        if source == "github":
            assert origin["githubCommit"] == baseline["gitCommit"]
        else:
            assert origin["sha256"] == baseline["archiveSha256"]
        verify_source = "--from-github" if source == "github" else str(original)
        subprocess.run(["php", str(root / "dev/integrate.php"), verify_source, "--verify", "browser"],
                       cwd=root, check=True, stdout=subprocess.DEVNULL)
        with serve(root, key_file, site) as installer:
            with client.open(installer, timeout=30) as response:
                form = Form(response.read().decode())
            assert form.csrf and "setup_key" in form.inputs
            available = subprocess.run(["php", "-r", 'exit(extension_loaded("mysqli") ? 0 : 1);'], cwd=root)
            if available.returncode == 0:
                body, headers = multipart(dict(csrf=form.csrf, setup_key=key, action="unlock", install_lang="english"), None)
                with client.open(urllib.request.Request(installer, body, headers), timeout=30) as response:
                    assert "db_host" in Form(response.read().decode()).inputs
                print("Installer unlocked after document root switch.")
            else:
                print("Installer entry checked. Database form skipped because mysqli is unavailable.")
        # The browser entry must stay closed after handoff, including when the site has changed.
        marker = site / "config.php"
        marker.write_text("fixture only")
        assert "key" not in request(409).inputs
        request(409, fields, upload)
        assert marker.read_text() == "fixture only" and (target / "integration.json").read_bytes() == receipt
        assert set(integrations.iterdir()) == {target}
        if source != "github":
            if source == "server":
                with zipfile.ZipFile(BytesIO(data)) as original_zip:
                    original_zip.extractall(root)
                (restored / "install.php").unlink()
                (restored / "config.php").write_text("<?php throw new RuntimeException('Never load this');")
            check_preview(request, root, restored, original, fields, upload)
        if source == "server":
            assert (local / "4images1.11.zip").read_bytes() == data
    print(f"{source}: validation, retry, verified CLI parity and occupied destination passed.")


def check_preview(request, root, site, original, fields, upload):
    def inventory():
        return {p.relative_to(site): (p.stat().st_mode, p.stat().st_mtime_ns,
                                      hashlib.sha256(p.read_bytes()).digest() if p.is_file() else None)
                for p in site.rglob("*")}

    form = request(200, route="existing")
    assert form.csrf and "route=existing" in form.body and "source=github" not in form.body
    fields = fields | {"route": "existing", "csrf": form.csrf}
    request(403, fields | {"key": "incorrect"}, upload, route="existing")
    request(403, fields | {"csrf": "invalid"}, upload, route="existing")
    request(422, fields | {"confirm": ""}, upload, route="existing")
    request(422, fields | {"source": "github"}, route="existing")

    def compare(language):
        before = inventory()
        cli = subprocess.run(["php", str(root / "dev/integrate.php"), str(original), "--plan-existing", str(site)],
                             cwd=root, capture_output=True, text=True)
        plan = json.loads(cli.stdout)
        assert cli.returncode == int(bool(plan["blockers"]))
        result = request(200, fields, upload, language=language, route="existing")
        assert not result.multipart and str(site) not in result.body and "Never load this" not in result.body
        assert "route=fresh" not in result.body and "FOURCMS_SETUP_KEY_FILE" not in result.body
        for operation in ("blocked", "add", "replace"):
            expected = set(plan["blockers"]) if operation == "blocked" else {
                name for name, change in plan["changes"].items() if change["operation"] == operation
            }
            group = re.search(r'<details data-operation="' + operation + r'"[^>]*>(.*?)</details>', result.body, re.S)
            assert bool(group) == bool(expected)
            if group:
                assert f'>{len(expected)}</span>' in group[1].split("</summary>", 1)[0]
                assert set(re.findall(r'<code [^>]*>([^<]+)</code>', group[1].replace("<wbr>", ""))) == expected
        assert inventory() == before and not (root / ".local/updates").exists()
        return result.body

    initial = compare("en")
    if upload is None:
        assert "Proposed file changes" in initial
    else:
        assert "No managed files need changing" in initial
    (site / "templates/default_960px/details.html").write_text("Local customization")
    assert "Lokal geändert" in compare("de")
    (site / "config.php").unlink()
    assert "Configuration missing" in compare("en")
    print("Read-only browser preview matched the CLI, including conflicts and missing configuration.")


def check_media_report(suite, workspace):
    with tempfile.TemporaryDirectory(prefix=".media-check-", dir=workspace) as directory:
        root = Path(directory)
        for name in ("fourcms-setup.php", "fourcms-setup-view.php", "fourcms-setup-storage.php"):
            (root / name).hardlink_to(suite / "dev/patches" / name)
        media = root / "data/media"
        media.mkdir(parents=True)
        thumbs = root / "data/thumbnails"
        thumbs.mkdir()
        thumbs.chmod(0o600)
        (root / "data/tmp_media").symlink_to(media, target_is_directory=True)
        script = """
            define('FOURCMS_SETUP_ENTRY', true);
            define('FOURCMS_SETUP_ROOT', getcwd());
            require 'fourcms-setup.php';
            echo json_encode(fourcmsSetupMediaReport(), JSON_THROW_ON_ERROR);
        """
        try:
            report = json.loads(subprocess.check_output([
                "php", "-d", "file_uploads=0", "-d", "disable_functions=disk_free_space,imagepng",
                "-r", script,
            ], cwd=root))
            assert report["directories"]["media"] == "writable"
            if os.name == "posix" and not os.access(thumbs, os.X_OK):
                assert report["directories"]["thumbnails"] == "readonly"
            assert report["directories"]["tmp_media"] == "linked"
            assert report["directories"]["tmp_thumbnails"] == "missing"
            assert report["uploads"] is False and report["freeMiB"] is None
            assert report["formats"]["PNG"] is False
            assert not list(media.iterdir())
        finally:
            thumbs.chmod(0o700)


def check_upload_limits(suite, workspace):
    size = json.loads((suite / "dev/baseline.json").read_text())["archiveBytes"]
    for setting, enabled, warning in (
        ("disable_functions=ini_parse_quantity", True, True),
        ("file_uploads=0", False, True), ("max_file_uploads=0", False, True),
        ("upload_max_filesize=1M", False, True), (f"post_max_size={size}", False, True),
        (f"post_max_size={size + 1024}", True, True), ("post_max_size=0", True, False),
        (f"upload_max_filesize={size}", True, False),
    ):
        with tempfile.TemporaryDirectory(prefix=".limits-", dir=workspace) as directory:
            root = Path(directory)
            stage(suite, root)
            key = root / "key"
            key.write_text(secrets.token_hex(32))
            key.chmod(0o600)
            with serve(root, key, existing=root / "restored", settings=[setting]) as url:
                for route in ("fresh", "existing"):
                    for lang in ("de", "en"):
                        query = f"?lang={lang}&route={route}&source="
                        with urllib.request.urlopen(url + query + "upload") as response:
                            body = response.read().decode()
                        assert ('type="file"' in body) == enabled, setting
                        assert ('name="key"' in body) == enabled, setting
                        link = 'href="' + query.replace("&", "&amp;") + 'server"'
                        advice = re.search(r'<div [^>]*role="status"[^>]*>(.*?)</div>', body, re.S)
                        assert bool(advice and link in advice[1]) == warning, setting
                        with urllib.request.urlopen(url + query + "server") as response:
                            assert 'name="key"' in response.read().decode(), setting


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("archive", type=Path)
    parser.add_argument("--suite", type=Path, default=Path(__file__).resolve().parents[2])
    parser.add_argument("--github", action="store_true", help="Also exercise the pinned public GitHub download twice.")
    args = parser.parse_args()
    if not __debug__:
        parser.error("Run without Python optimization so all checks are active.")
    suite = args.suite.resolve(strict=True)
    original = args.archive.resolve(strict=True)
    workspace = suite / ".local"
    if not workspace.is_dir():
        workspace = suite.parent if suite.parent.stat().st_dev == suite.stat().st_dev else suite
    with tempfile.TemporaryDirectory(prefix=".browser-test-", dir=workspace) as directory:
        root = Path(directory)
        stage(suite, root)
        with serve(root, root / "unused") as url:
            with urllib.request.urlopen(url + "?route=existing&lang=de") as response:
                guide = Form(response.read().decode())
                assert not guide.multipart and "FOURCMS_EXISTING_SITE" in guide.body
                assert "docs/UPDATING.de.md" in guide.body and not (root / ".local").exists()
    check_media_report(suite, workspace)
    check_upload_limits(suite, workspace)
    sources = ["upload", "server"]
    if args.github:
        sources.append("github")
    for source in sources:
        # Stay on the suite filesystem for hard links. Clean one run before staging the next.
        with tempfile.TemporaryDirectory(prefix=".browser-test-", dir=workspace) as directory:
            exercise(suite, Path(directory), original, source)


if __name__ == "__main__":
    main()
