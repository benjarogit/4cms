"""Exercise the legacy installer over HTTP in private, disposable containers."""

import argparse
import fcntl
import re
import hashlib
import json
import os
from contextlib import ExitStack
from pathlib import Path
import secrets
import shutil
import subprocess
import tempfile
import time
from urllib.parse import urlencode, urlsplit

from baseline_smoke import FormValue, ROOT, require


def execute(args, data=None, env=None):
    return subprocess.run(args, input=data, env=env, text=True, capture_output=True, check=True).stdout


def container(stack, *args, env=None):
    container_id = execute(["docker", "run", "--pull=never", "--rm", "-d", *args], env=env).strip()
    stack.callback(execute, ["docker", "stop", "--time", "2", container_id])
    return container_id


def wait_for(check, description):
    for _ in range(30):
        if check():
            return
        time.sleep(1)
    raise RuntimeError(f"Fixture did not become ready: {description}")


def stage(workspace, archive):
    dev = workspace / "dev"
    dev.mkdir()
    for name in ("prepare.php", "patch.php", "baseline.json"):
        shutil.copyfile(ROOT / "dev" / name, dev / name)
    shutil.copytree(ROOT / "dev/patches", dev / "patches")
    execute(["php", str(dev / "prepare.php"), str(archive)])
    execute(["php", str(dev / "patch.php"), "--apply"])
    return workspace / ".local/site"


def run_fixture(archive, php_image, read_only, recovery):
    images = execute(["docker", "compose", "--file", str(ROOT / "compose.yaml"), "config", "--images"])
    db_image, = (image for image in images.splitlines() if image.startswith("mariadb:"))
    db_password = " " + secrets.token_hex(24) + " $&\"'"
    admin_password = secrets.token_hex(24)

    with ExitStack() as stack:
        workspace = Path(stack.enter_context(tempfile.TemporaryDirectory(prefix="fourcms-installer-")))
        site = stage(workspace, archive)
        if not read_only:
            # Apache can create the config in this disposable directory only.
            site.chmod(0o733)
        database = container(
            stack, "--network", "none", "--tmpfs", "/var/lib/mysql",
            "--env", "MARIADB_ROOT_PASSWORD", "--env", "MARIADB_PASSWORD", "--env", "MARIADB_USER=fourcms",
            "--env", "MARIADB_DATABASE=fresh_setup", db_image,
            "--character-set-server=utf8mb3", "--collation-server=utf8mb3_general_ci",
            env=os.environ | {"MARIADB_PASSWORD": db_password, "MARIADB_ROOT_PASSWORD": secrets.token_hex(24)},
        )
        wait_for(
            lambda: subprocess.run(
                ["docker", "exec", database, "healthcheck.sh", "--connect", "--innodb_initialized"],
                stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
            ).returncode == 0,
            "MariaDB",
        )

        def query(sql):
            return execute(
                ["docker", "exec", "-i", database, "sh", "-ec",
                 'exec mariadb --skip-column-names -u "$MARIADB_USER" --password="$MARIADB_PASSWORD" "$MARIADB_DATABASE"'],
                sql,
            ).strip()

        mount = f"type=bind,source={site},target=/var/www/html"
        if read_only:
            mount += ",readonly"
        extra = []
        if recovery:
            settings = workspace / "recovery.php"
            recovery_key = secrets.token_hex(32)
            settings.write_text(
                "<?php\n"
                "define('FOURCMS_RECOVERY_URL', 'https://4cms.localhost:8411');\n"
                f"define('FOURCMS_RECOVERY_KEY', '{recovery_key}');\n"
                "define('FOURCMS_RECOVERY_STATE', '/run/fourcms-recovery');\n"
            )
            settings.chmod(0o644)
            mailer = workspace / "mail.sh"
            mailer.write_text(
                "#!/bin/sh\n"
                "set -eu\n"
                "file=$(mktemp /run/fourcms-recovery/mail-XXXXXXXX)\n"
                "cat > \"$file\"\n"
            )
            override = workspace / "recovery.ini"
            override.write_text(
                'auto_prepend_file = "/tmp/fourcms-recovery-settings.php"\n'
                'sendmail_path = "/bin/sh /tmp/fourcms-recovery-mail.sh"\n'
            )
            extra = ["--tmpfs", "/run/fourcms-recovery:uid=33,gid=33,mode=0700"]
            for source, target in (
                (settings, "/tmp/fourcms-recovery-settings.php"),
                (mailer, "/tmp/fourcms-recovery-mail.sh"),
                (override, "/usr/local/etc/php/conf.d/zz-fourcms-recovery.ini"),
            ):
                extra.extend(["--mount", f"type=bind,source={source},target={target},readonly"])
        web = container(
            stack, "--network", f"container:{database}", "--tmpfs", "/var/www/html/cache:mode=1777",
            "--mount", mount, *extra, php_image,
        )

        def request(route, form=None, jar="/tmp/setup-test.cookies", *, header="cache-control"):
            args = ["docker", "exec", "-i", web, "curl", "--silent", "--show-error", "--max-time", "10",
                    "--noproxy", "*", "--connect-to", "4cms.localhost:8411:127.0.0.1:80",
                    "--cookie", jar, "--cookie-jar", jar,
                    "--write-out", "\n%{http_code}\t%header{" + header + "}", "http://4cms.localhost:8411" + route]
            if form is not None:
                args.extend(["--data", "@-"])
            body, metadata = execute(args, None if form is None else urlencode(form)).rsplit("\n", 1)
            status, value = metadata.split("\t", 1)
            return int(status), body, value

        def web_ready():
            try:
                return request("/install.php")[0] == 200
            except subprocess.CalledProcessError:
                return False

        wait_for(web_ready, "Apache")
        require(request("/")[0] == 302, "Fresh gallery did not redirect to setup.")
        query("CREATE TABLE Locked_settings (content VARCHAR(40)); INSERT INTO Locked_settings VALUES ('retained');")
        form = {
            "action": "startinstall", "install_lang": "english", "db_servertype": "mysqli",
            "db_host": "127.0.0.1", "db_name": "fresh_setup", "db_user": "fourcms",
            "db_password": db_password, "table_prefix": "locked_", "timezone_select": "1",
            "admin_email": "fixture@example.invalid", "admin_user": "fixtureadmin",
            "admin_password": admin_password, "admin_password2": admin_password,
        }
        status, body, _ = request("/install.php", form)
        require(status == 409 and "table prefix is already in use" in body, "Setup accepted an occupied prefix.")
        require(query("SHOW TABLES") == "Locked_settings" and query("SELECT content FROM Locked_settings") == "retained",
                "Rejected installation changed the fixture.")
        require(request("/install.php", form | {"table_prefix": "invalid-prefix"})[0] == 400,
                "Setup did not stop on an invalid prefix.")

        form["table_prefix"] = "fixture_"
        with (site / "install.php").open("rb") as lock:
            fcntl.flock(lock, fcntl.LOCK_EX)
            require(request("/install.php", form)[0] == 503, "Setup ignored an active site lock.")
        require(query("SHOW TABLES") == "Locked_settings", "The locked installation changed the fixture.")

        config_path = site / "config.php"
        with config_path.open("x", encoding="utf-8") as file:
            file.write("<?php\n")
        require(request("/install.php", form)[0] == 409, "Setup accepted an existing inactive configuration.")
        require(config_path.read_text() == "<?php\n" and query("SHOW TABLES") == "Locked_settings",
                "Rejected installation changed the existing configuration or database.")
        config_path.unlink()

        status, body, cache_control = request("/install.php", form)
        require(status == 200 and "Install success!" in body, "Fresh HTTP installation failed.")
        require(cache_control == "no-store", "Setup responses must not be cached.")
        config = FormValue("config_file", body).value
        if read_only:
            require(config and 'define("4IMAGES_ACTIVE", 1);' in config, "Missing activation configuration.")
            exported_password = db_password.replace("'", "\\'")
            require(f"$db_password = '{exported_password}';" in config, "Unexpected activation configuration.")
            require(request("/install.php", form)[0] == 409, "Setup accepted the installed prefix before activation.")
            download_status, downloaded, download_cache = request("/install.php", {
                "action": "downloadconfig", "config_file": config,
            })
            require(download_status == 200 and downloaded == config and download_cache == "no-store",
                    "The configuration download changed or exposed the caching policy.")
            with config_path.open("x", encoding="utf-8") as file:
                file.write(downloaded)
            config_path.chmod(0o644)
        else:
            require(config is None and db_password not in body, "Writable setup returned its configuration in the response.")
            require(config_path.is_file() and config_path.stat().st_mode & 0o777 == 0o600,
                    "Setup did not publish the private configuration.")
            require(not list(site.glob(".fourcms-config-*")), "Setup left staged configuration files.")

        count = query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() "
                      "AND LEFT(TABLE_NAME, 8) = 'fixture_' AND TABLE_COLLATION = 'utf8mb4_unicode_520_ci';")
        require(count == "15", "The installed schema did not have 15 Unicode tables.")
        require(query("SELECT user_name FROM fixture_users WHERE user_id = 1;") == "fixtureadmin",
                "The HTTP installer did not initialize the administrator.")
        require(request("/install.php", form)[0] == 302, "An active site accepted another setup request.")
        require(request("/")[0] == 200, "The installed gallery did not respond.")
        def acp_login(credential, jar):
            status, body, _ = request("/admin/index.php", jar=jar)
            token = FormValue("__csrf", body).value
            require(status == 200 and token, "The ACP did not expose a login form.")
            status, body, _ = request("/admin/index.php", {
                "loginusername": "fixtureadmin", "loginpassword": credential, "__csrf": token,
            }, jar=jar)
            if status != 302:
                return False
            status, body, _ = request("/admin/home.php", jar=jar)
            return status == 200 and 'class="fourcms-acp-sidebar"' in body and "<frameset" not in body.lower()

        password_query = "SELECT user_password FROM fixture_users WHERE user_id = 1;"
        require(query(password_query).startswith("$argon2id$"), "Setup did not store an Argon2id password.")
        require(acp_login(admin_password, "/tmp/setup-test.cookies"), "Fresh ACP login failed.")
        status, users, _ = request("/admin/users.php?action=modifyusers")
        require(status == 200 and 'id="acp-content"' in users and 'class="fourcms-acp-sidebar"' in users,
                "The user route did not use the administration shell.")
        status, css, _ = request("/admin/fourcms-tabler.min.css")
        require(status == 200 and "Tabler v1.7.5" in css, "The local Tabler stylesheet was unavailable.")
        status, _, location = request(
            "/admin/index.php?goto=users.php%3Faction%3Dedituser%26amp%3Buser_id%3D1", header="location",
        )
        require(status == 302 and location == "http://4cms.localhost:8411/admin/users.php?action=edituser&user_id=1",
                "A legacy ACP deep link did not preserve the user ID.")
        edit_route = "/admin/users.php?action=edituser&user_id=1"
        deep_link_jar = "/tmp/acp-deep-link.cookies"
        status, signin, _ = request(edit_route, jar=deep_link_jar)
        destination = FormValue("redirect", signin).value
        token = FormValue("__csrf", signin).value
        require(status == 200 and token and destination == edit_route.removeprefix("/admin/"),
                "The sign-in form lost an unauthenticated direct entry.")
        signin_form = {"loginusername": "fixtureadmin", "redirect": destination, "__csrf": token}
        status, retry, _ = request("/admin/index.php", signin_form | {"loginpassword": "wrong"}, jar=deep_link_jar)
        require(status == 200 and FormValue("redirect", retry).value == destination,
                "The sign-in form lost the address after rejected credentials.")
        signin_form["__csrf"] = FormValue("__csrf", retry).value
        status, _, location = request("/admin/index.php", signin_form | {"loginpassword": admin_password},
                                      jar=deep_link_jar, header="location")
        require(status == 302 and location == "http://4cms.localhost:8411" + edit_route,
                "Successful sign-in did not return to the requested edit page.")
        status, edit_page, _ = request(edit_route, jar=deep_link_jar)
        require(status == 200 and 'aria-current="location">Edit users</a>' in edit_page
                and '<h1 class="fourcms-acp-title">Edit users</h1>' in edit_page,
                "The user edit page lost its active section and heading.")
        for field in ("goto", "redirect"):
            route = "/admin/index.php?" + field + "%5B%5D=users.php"
            status, _, location = request(route, header="location")
            require(status == 302 and location == "http://4cms.localhost:8411/admin/home.php",
                    "Malformed ACP destination did not fall back to the overview.")
            status, signin, _ = request(route, jar="/tmp/acp-malformed-route.cookies")
            require(status == 200 and FormValue("redirect", signin).value == "home.php",
                    "Malformed ACP destination interfered with sign-in.")

        settings_route = "/admin/settings.php?action=modifysettings"
        for language, locale in (("deutsch", "de"), ("english", "en")):
            status, settings_page, _ = request(settings_route)
            token = FormValue("__csrf", settings_page).value
            require(status == 200 and token, "The settings form did not expose a CSRF token.")
            status, _, location = request("/admin/settings.php", {
                "action": "updatesettings", "__csrf": token, "setting_item[language_dir]": language,
            }, header="location")
            require(status == 302 and location == "http://4cms.localhost:8411" + settings_route,
                    "Saving settings did not redirect to the shared page.")
            status, localized, _ = request(settings_route)
            require(status == 200 and f'<html lang="{locale}"' in localized and 'class="alert alert-success"' in localized,
                    "The language or save notice did not appear after the redirect.")
            require('class="alert alert-success"' not in request(settings_route)[1],
                    "The settings save notice remained after being read.")
        print("Frame-free ACP, local Tabler CSS, deep link and settings language changes passed.")

        legacy_password = "Frühling" + chr(39) + chr(92) + chr(34) + "2026"
        escaped = "".join(chr(92) + char if char in (chr(39), chr(92), chr(34)) else char
                          for char in legacy_password)
        for label, salt in (("md5", ""), ("salted-md5", "Fixture01")):
            legacy = hashlib.md5((salt + escaped).encode()).hexdigest()
            if salt:
                legacy = salt + ":" + legacy
            query(f"UPDATE fixture_users SET user_password = '{legacy}' WHERE user_id = 1;")
            require(not acp_login("wrong fixture password", f"/tmp/{label}-wrong.cookies")
                    and query(password_query) == legacy, "Failed authentication changed the legacy credential.")
            require(acp_login(legacy_password, f"/tmp/{label}-success.cookies"), "Legacy ACP login failed.")
            upgraded = query(password_query)
            require(upgraded.startswith("$argon2id$"), "Legacy hash did not upgrade after login.")
            require(acp_login(legacy_password, f"/tmp/{label}-rehash.cookies")
                    and query(password_query) == upgraded, "The upgraded password did not remain valid.")

        query(f"UPDATE fixture_users SET user_password = '{legacy}' WHERE user_id = 1;")
        remember_jar = "/tmp/password-remember.cookies"
        require(request("/login.php", {
            "user_name": "fixtureadmin", "user_password": legacy_password, "auto_login": "1",
        }, jar=remember_jar)[0] == 302, "Gallery sign-in did not complete.")
        upgraded = query(password_query)
        require(upgraded.startswith("$argon2id$"), "Gallery sign-in did not migrate the legacy hash.")
        cookie_lines = execute(["docker", "exec", web, "cat", remember_jar]).splitlines()
        cookies = [line.split("\t") for line in cookie_lines]
        remember = [entry for entry in cookies if entry[-2:-1] == ["4images_userpass"]]
        require(len(remember) == 1 and remember[0][-1] == hashlib.md5(upgraded.encode()).hexdigest(),
                "The remember-me cookie did not use the committed hash.")

        status, body, _ = request("/member.php?action=editprofile", jar=remember_jar)
        token = FormValue("__csrf", body).value
        require(status == 200 and token, "The authenticated password form was unavailable.")
        changed_password = legacy_password + "-neu"
        status, _, _ = request("/member.php", {
            "action": "updatepassword", "__csrf": token,
            "current_user_password": legacy_password,
            "user_password": changed_password, "user_password2": changed_password,
        }, jar=remember_jar)
        changed = query(password_query)
        require(status == 200 and changed.startswith("$argon2id$") and changed != upgraded,
                "The profile did not save the changed password.")
        require(not acp_login(legacy_password, "/tmp/profile-old.cookies")
                and acp_login(changed_password, "/tmp/profile-new.cookies"),
                "Profile password change did not replace the authenticator.")

        if recovery:
            def mails():
                return execute(["docker", "exec", web, "find", "/run/fourcms-recovery",
                                "-maxdepth", "1", "-name", "mail-*"]).splitlines()

            jar = "/tmp/recovery-test.cookies"
            route = "/member.php"
            status, body, _ = request(route + "?action=lostpassword", jar=jar)
            csrf = FormValue("__csrf", body).value
            require(status == 200 and csrf, "Recovery request form was missing.")
            form = {"action": "sendpassword", "user_email": "fixture@example.invalid"}
            require(request(route, form, jar=jar)[0] == 403 and not mails(), "A request without CSRF sent mail.")
            form["__csrf"] = csrf
            status, body, cache = request(route, form | {"user_email": "other@example.invalid"}, jar=jar)
            generic = "If the address belongs to an active account, you will receive a link."
            require(status == 200 and generic in body and cache == "no-store" and not mails(),
                    "Unknown address did not get the generic response.")
            query("INSERT INTO fixture_users (user_id, user_name, user_email, user_level) "
                  "VALUES (99, 'Ambiguous fixture', 'fixture@example.invalid', 2);")
            require(request(route, form, jar=jar)[0] == 200 and not mails() and query(password_query) == changed,
                    "An ambiguous mailbox was accepted for recovery.")
            query("UPDATE fixture_users SET user_email = 'distinct@example.invalid' WHERE user_id = 99;")
            form["user_email"] = "FIXTURE@example.invalid"
            status, body, cache = request(route, form, jar=jar)
            require(status == 200 and generic in body and cache == "no-store" and len(mails()) == 1
                    and query(password_query) == changed, "Request did not preserve the current password.")
            message = execute(["docker", "exec", web, "cat", mails()[0]])
            link = re.search(r"https://4cms[.]localhost:8411/member[.]php[?]action=passwordreset&token=\S+", message)
            require(link and "To: fixture@example.invalid" in message and changed_password not in message,
                    "Mail did not contain the configured link and stored recipient.")
            require(request(route, form, jar=jar)[0] == 200 and len(mails()) == 1,
                    "The account cooldown did not suppress a repeat mail.")

            target = urlsplit(link.group())
            recovery_route = target.path + "?" + target.query
            query("UPDATE fixture_users SET user_email = 'updated@example.invalid' WHERE user_id = 1;")
            changed_mail = request(recovery_route, jar=jar)
            require(FormValue("token", changed_mail[1]).value is None and query(password_query) == changed,
                    "The link stayed valid while the stored mailbox differed.")
            query("UPDATE fixture_users SET user_email = 'fixture@example.invalid' WHERE user_id = 1;")
            status, body, cache = request(recovery_route, jar=jar)
            token = FormValue("token", body).value
            recovery_csrf = FormValue("recovery_csrf", body).value
            require(status == 200 and cache == "no-store" and token and recovery_csrf
                    and query(password_query) == changed, "Opening the link changed the current password.")
            expired = execute(
                ["docker", "exec", "-i", web, "php", "-r",
                 """
                 [$key, $hash] = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
                 $payload = "1." . (time() - 1) . "." . str_repeat("a", 32);
                 echo $payload . "." . hash_hmac("sha256",
                     serialize(["4cms-password-recovery-v1", $payload, "fixture@example.invalid", $hash]),
                     hex2bin($key));
                 """],
                json.dumps([recovery_key, changed]),
            )
            stale = request(route + "?action=passwordreset&token=" + expired, jar=jar)
            require(stale[0] == 200 and FormValue("token", stale[1]).value is None
                    and query(password_query) == changed, "An authentic expired token reached confirmation.")
            for language in ("deutsch", "english", "spanish"):
                for template in (site / "lang" / language / "email").glob("register_activation*.html"):
                    require(b"{user_password}" not in template.read_bytes(), "A registration mail still includes a password.")
            new_password = changed_password + "-mit-link"
            confirmation = {
                "action": "passwordreset", "token": token,
                "user_password": new_password, "user_password2": new_password,
            }
            require(request(route, confirmation, jar=jar)[0] == 403 and query(password_query) == changed,
                    "A confirmation without session CSRF changed the password.")
            confirmation["recovery_csrf"] = recovery_csrf
            require(request(route, confirmation, jar="/tmp/recovery-other-session.cookies")[0] == 403
                    and query(password_query) == changed, "A second session accepted the first session's CSRF token.")
            status, body, _ = request(route, confirmation, jar=jar)
            recovered = query(password_query)
            require(status == 200 and "Your password has been changed" in body
                    and recovered.startswith("$argon2id$") and recovered != changed and len(mails()) == 2,
                    "Confirmed recovery did not set and notify the new password.")
            status, previous_session, _ = request("/admin/index.php", jar="/tmp/profile-new.cookies")
            require(status == 200 and 'name="loginusername"' in previous_session,
                    "The old authenticated PHP session survived password recovery.")
            require(request(route, confirmation, jar=jar)[0] == 200 and query(password_query) == recovered,
                    "A used link changed the authenticator.")
            require(not acp_login(changed_password, "/tmp/recovery-old.cookies")
                    and acp_login(new_password, "/tmp/recovery-new.cookies"),
                    "Recovery did not replace the authentication credential.")
            print("Recovery request, confirmation, cooldown, notification and session invalidation passed.")

        logs = subprocess.run(["docker", "logs", web], stdout=subprocess.PIPE,
                              stderr=subprocess.STDOUT, text=True, check=True).stdout
        diagnostics = ("PHP Fatal error", "PHP Warning", "PHP Notice", "PHP Deprecated")
        observed = sorted(kind for kind in diagnostics if kind in logs)
        require(not observed, "Unexpected PHP diagnostics: " + ", ".join(observed))
        version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"])
        mode = "read-only" if read_only else "writable"
        print(f"PHP {version}: prefix and lock checks, HTTP setup ({mode}), ACP login, legacy upgrades and profile password change passed.")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("archive", type=lambda path: Path(path).resolve(strict=True))
    parser.add_argument("--php-image", default="fourcms-dev-web:latest")
    parser.add_argument("--read-only", action="store_true")
    parser.add_argument("--recovery", action="store_true")
    args = parser.parse_args()
    run_fixture(args.archive, args.php_image, args.read_only, args.recovery)
