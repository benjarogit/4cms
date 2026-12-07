#!/usr/bin/env python3
"""ACP plugin discovery: titles, safe names, symlinks and signed-in access.

Runs against the existing development instance. Creates temporary plugin
files below the generated site, checks the menu, then removes them again.
"""
import http.cookiejar
import os
import pathlib
import re
import sys
import urllib.parse
import urllib.request

base = os.environ.get("FOURCMS_BASE", "http://4cms.localhost:8411")
site = pathlib.Path(os.environ.get("FOURCMS_SITE", ".local/site")).resolve()
plugins = site / "admin" / "plugins"
credentials = dict(
    line.split(": ", 1)
    for line in pathlib.Path(".local/baseline-admin.txt").read_text().strip().splitlines()
)

built_in = {"clear_cache.php", "files_check.php", "migrate_keywords.php", "rebuild_searchindex.php"}
fixtures = {
    "zz-plugin-test.php": "<?php // PLUGIN_TITLE: Harness Plugin\n",
    "no-header.php": "<?php // no title header\n",
    "bad name!.php": "<?php // PLUGIN_TITLE: Unsafe Name\n",
}


def opener():
    jar = http.cookiejar.CookieJar()
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))


def get(opener_, path):
    with opener_.open(base + path, timeout=20) as response:
        return response.status, response.read().decode("utf-8", "replace")


def post(opener_, path, fields):
    data = urllib.parse.urlencode(fields).encode()
    with opener_.open(base + path, data=data, timeout=20) as response:
        return response.status, response.read().decode("utf-8", "replace")


def require(condition, message):
    if not condition:
        raise AssertionError(message)


def menu_links(markup):
    return set(re.findall(r'plugins/([A-Za-z0-9_-]+\.php)', markup))


def main():
    require(plugins.is_dir(), f"missing plugin directory {plugins}")
    # Remove leftovers from an interrupted earlier run.
    for name in fixtures:
        (plugins / name).unlink(missing_ok=True)
    (plugins / "linked.php").unlink(missing_ok=True)
    try:
        session = opener()
        status, page = get(session, "/admin/index.php")
        action = re.search(r'<form[^>]*action="([^"]*)"', page).group(1)
        token = re.search(r'name="__csrf" value="([^"]*)"', page).group(1)
        target = urllib.parse.urljoin(base + "/admin/", action)
        require(target.startswith(base), "the login form pointed outside the instance")
        status, home = post(session, target[len(base):], {
            "loginusername": credentials["User"], "loginpassword": credentials["Password"],
            "action": "login", "redirect": "home.php", "__csrf": token,
        })
        require("loginpassword" not in home and "plugins/clear_cache.php" in home,
                "the ACP session did not reach the menu")

        links = menu_links(home)
        require(built_in <= links, f"missing built-in plugins: {sorted(built_in - links)}")
        for name in sorted(built_in):
            status, page = get(session, "/admin/plugins/" + name)
            require(status == 200 and "loginpassword" not in page,
                    f"plugin {name} was not reachable with the session")

        guest = opener()
        status, page = get(guest, "/admin/plugins/clear_cache.php")
        require("loginpassword" in page, "a plugin page was reachable without a session")

        status, home = get(session, "/admin/home.php")
        require("fourcms-admin-maintenance.php" in home,
                "the maintenance entry is missing from the ACP menu")
        for lang, label in (("deutsch", "Wartung"), ("english", "Maintenance"), ("spanish", "Mantenimiento")):
            suffix = "" if lang == "english" else "?l=" + lang
            status, page = get(session, "/admin/home.php" + suffix)
            require(status == 200 and "fourcms-admin-maintenance.php" in page and label in page,
                    f"the maintenance entry is missing in {lang}")
        status, page = get(session, "/admin/fourcms-admin-maintenance.php")
        require(status == 200 and "loginpassword" not in page
                and ("Run now" in page or "Jetzt ausführen" in page),
                "the maintenance page was not reachable from its menu entry")

        for name, content in fixtures.items():
            (plugins / name).write_text(content)
        os.symlink(plugins / "clear_cache.php", plugins / "linked.php")
        status, page = get(session, "/admin/home.php")
        links = menu_links(page)
        require("zz-plugin-test.php" in links, "a titled plugin was not listed")
        require("Harness Plugin" in page, "the plugin title was not shown")
        require("no-header.php" in links, "a plugin without a title header was not listed")
        require("bad name!.php" not in links, "an unsafe plugin name was listed")
        require("linked.php" not in links, "a symbolic link was listed")
    finally:
        for name in fixtures:
            (plugins / name).unlink(missing_ok=True)
        (plugins / "linked.php").unlink(missing_ok=True)
    status, page = get(session, "/admin/home.php")
    require(menu_links(page) == built_in, "the plugin list did not return to the built-in entries")
    print("ACP plugin discovery and the maintenance menu entry passed")


if __name__ == "__main__":
    try:
        main()
    except AssertionError as error:
        print(str(error), file=sys.stderr)
        sys.exit(1)
