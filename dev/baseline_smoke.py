"""Install a synthetic original baseline in a freshly prepared 4cms dev stack."""

import fcntl
import http.cookiejar
import os
import re
import secrets
import subprocess
import urllib.parse
import urllib.request
from html.parser import HTMLParser
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
BASE = "http://4cms.localhost:8411"


def query(statement):
    return subprocess.check_output(
        [
            "docker", "compose", "--project-name", "fourcms-dev", "--file", str(ROOT / "compose.yaml"),
            "exec", "-T", "database", "sh", "-ec",
            'mariadb --skip-column-names -u "$MARIADB_USER" --password="$MARIADB_PASSWORD" "$MARIADB_DATABASE" -e "$1"',
            "query", statement,
        ],
        cwd=ROOT,
        text=True,
    ).strip()


def require(condition, message):
    if not condition:
        raise SystemExit(message)


class LocalRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        require(newurl.startswith(BASE + "/"), "The baseline redirected outside the local project.")
        return super().redirect_request(req, fp, code, msg, headers, newurl)


class FormValue(HTMLParser):
    def __init__(self, field, html):
        super().__init__()
        self.field = field
        self.value = None
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        fields = dict(attrs)
        if tag == "input" and fields.get("name") == self.field:
            self.value = fields.get("value")


def request(client, route, form=None):
    data = urllib.parse.urlencode(form).encode() if form is not None else None
    with client.open(BASE + route, data, timeout=10) as response:
        require(response.status == 200 and response.url.startswith(BASE + "/"), f"Unexpected response for {route}.")
        return response.read().decode("utf-8", errors="replace")


def main():
    target = ROOT / ".local/site/config.php"
    require(not target.exists() and not target.is_symlink(), "The local site is already configured.")
    require(query("SHOW TABLES") == "", "The project database must be empty.")
    require(query("SELECT @@character_set_database") == "utf8mb3", "The baseline database requires utf8mb3.")
    values = dict(line.split("=", 1) for line in (ROOT / ".local/compose.env").read_text().splitlines())
    password = values["MARIADB_PASSWORD"]
    require(re.fullmatch("[0-9a-f]{48}", password), "Unexpected project database credential format.")

    admin_password = secrets.token_hex(24)
    client = urllib.request.build_opener(
        urllib.request.ProxyHandler({}),
        LocalRedirect(),
        urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()),
    )
    require("startinstall" in request(client, "/"), "The installer form was not reachable through the gallery.")
    form = {
        "action": "startinstall", "install_lang": "english", "db_servertype": "mysqli",
        "db_host": "database", "db_name": "fourcms", "db_user": "fourcms",
        "db_password": password, "table_prefix": "4images_", "timezone_select": "Europe/Berlin",
        "admin_user": "baselineqa", "admin_email": "baselineqa@example.invalid",
        "admin_password": admin_password, "admin_password2": admin_password,
    }
    secret_path = ROOT / ".local/baseline-admin.txt"
    descriptor = os.open(secret_path, os.O_CREAT | os.O_EXCL | os.O_WRONLY, 0o600)
    with os.fdopen(descriptor, "w") as stream:
        stream.write(f"User: baselineqa\nPassword: {admin_password}\n")
    result = request(client, "/install.php", form)
    require("Install success!" in result, "The original installer did not complete successfully.")
    config = FormValue("config_file", result).value
    require(config and 'define("4IMAGES_ACTIVE", 1);' in config, "Missing activation configuration.")
    require(f'$db_password = "{password}";' in config, "Unexpected activation configuration.")
    require(len(query("SHOW TABLES").splitlines()) == 15, "The installation did not create its 15 tables.")
    require(query("SELECT COUNT(*) FROM 4images_users WHERE user_name='baselineqa'") == "1", "Missing synthetic administrator.")
    # Apache reads the bind mount from a dedicated local directory that is private to the host user.
    with target.open("x", encoding="utf-8") as stream:
        stream.write(config)
    target.chmod(0o644)
    print("Original setup passed on a new fourcms database with 15 tables and a synthetic administrator.")

    for route in ("/", "/search.php", "/admin/index.php"):
        html = request(client, route).lower()
        require("4images" in html and "bad sql query" not in html, f"Unexpected baseline markup at {route}.")
        print(f"{route}: HTTP 200 and 4images markup")
    token = FormValue("__csrf", request(client, "/admin/index.php")).value
    require(token, "Missing CSRF input in the original ACP login form.")
    acp = request(client, "/admin/index.php", {
        "loginusername": "baselineqa", "loginpassword": admin_password, "__csrf": token,
    })
    require("<frameset" in acp.lower(), "Original ACP login did not reach the authenticated frameset.")
    print("Original ACP login reached the authenticated frameset. Credentials are in .local/baseline-admin.txt.")


if __name__ == "__main__":
    with (ROOT / ".local/prepare.lock").open("r+") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX)
        main()
