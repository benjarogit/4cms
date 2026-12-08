#!/usr/bin/env python3
"""Exercise the documented Nginx and lighttpd route rules in disposable containers."""

import http.client
import json
import os
from pathlib import Path
import re
import secrets
import subprocess
import tempfile
import time
from urllib.parse import parse_qs, urlencode, urlsplit


ROOT = Path(__file__).resolve().parents[2]
DOC = ROOT / "docs" / "URL-REWRITES.md"
PHP_IMAGE = os.environ.get("FOURCMS_REWRITE_PHP_IMAGE", "fourcms-dev-web:latest")
PHP_FPM_IMAGE = os.environ.get("FOURCMS_REWRITE_FPM_IMAGE", "php:8.5-fpm-bookworm")
BASE_IMAGE = "debian:bookworm-slim"


def command(args, *, check=True):
    result = subprocess.run(args, cwd=ROOT, text=True, capture_output=True)
    if check and result.returncode:
        raise RuntimeError(f"{args[0]} failed ({result.returncode}): {result.stderr[-2000:]}")
    return result


def block_after(document, heading, language):
    section = document.split(heading, 1)[1]
    match = re.search(r"```" + re.escape(language) + r"\s*\n(.*?)```", section, re.DOTALL)
    if match is None:
        raise RuntimeError(f"Could not find the documented {language} block after {heading!r}.")
    return match.group(1).strip()


def routes():
    return [
        ("/", "GET", None, "/index.php", {}),
        ("/?l=deutsch", "GET", None, "/index.php", {"l": ["deutsch"]}),
        ("/categories/", "GET", None, "/index.php", {}),
        ("/search/?search_keywords=blue+hour&page=2", "GET", None, "/search.php",
         {"search_keywords": ["blue hour"], "page": ["2"]}),
        ("/top/rating/?cat_id=12&page=3", "GET", None, "/top.php",
         {"rank": ["rating"], "cat_id": ["12"], "page": ["3"]}),
        ("/album/12-river-trails/?l=deutsch", "GET", None, "/categories.php",
         {"cat_id": ["12"], "fourcms_slug": ["river-trails"], "l": ["deutsch"]}),
        ("/media/45-sunrise/", "GET", None, "/details.php",
         {"image_id": ["45"], "fourcms_slug": ["sunrise"]}),
        ("/user/8-alex/", "GET", None, "/member.php",
         {"action": ["showprofile"], "user_id": ["8"], "fourcms_slug": ["alex"]}),
        ("/postcards/45-sunrise/", "GET", None, "/postcards.php",
         {"image_id": ["45"], "fourcms_slug": ["sunrise"]}),
        ("/account/upload/", "GET", None, "/member.php", {"action": ["uploadform"]}),
        ("/download/45/", "GET", None, "/download.php", {"image_id": ["45"]}),
        ("/thumbnail/45/", "GET", None, "/thumbnail.php", {"image_id": ["45"]}),
        ("/privacy-policy/", "GET", None, "/pages.php", {"slug": ["privacy-policy"]}),
        ("/details.php?image_id=45&l=deutsch", "GET", None, "/details.php",
         {"image_id": ["45"], "l": ["deutsch"]}),
        ("/language/", "POST", urlencode({"language": "deutsch"}), "/language.php",
         {"language": ["deutsch"]}),
    ]


def make_test_root(directory):
    root = Path(directory) / "web"
    root.mkdir()
    endpoint = (
        "<?php\n"
        "header('Content-Type: application/json; charset=utf-8');\n"
        "echo json_encode([\n"
        "  'uri' => $_SERVER['REQUEST_URI'] ?? '',\n"
        "  'script' => $_SERVER['SCRIPT_NAME'] ?? '',\n"
        "  'query' => $_SERVER['QUERY_STRING'] ?? '',\n"
        "  'method' => $_SERVER['REQUEST_METHOD'] ?? '',\n"
        "  'body' => file_get_contents('php://input'),\n"
        "]);\n"
    )
    (root / "router.php").write_text(
        "<?php\n"
        "header('Content-Type: application/json; charset=utf-8');\n"
        "echo json_encode([\n"
        "  'uri' => $_SERVER['REQUEST_URI'] ?? '',\n"
        "  'script' => $_SERVER['SCRIPT_NAME'] ?? '',\n"
        "  'query' => $_SERVER['QUERY_STRING'] ?? '',\n"
        "  'method' => $_SERVER['REQUEST_METHOD'] ?? '',\n"
        "  'body' => file_get_contents('php://input'),\n"
        "]);\n"
    )
    for script in (
        "index.php", "search.php", "top.php", "categories.php", "details.php", "member.php",
        "postcards.php", "download.php", "thumbnail.php", "pages.php", "language.php",
    ):
        (root / script).write_text(endpoint)
    return root


def nginx_configuration(document, root):
    locations = block_after(document, "## Nginx", "nginx")
    return (
        "server {\n"
        "    listen 80;\n"
        "    server_name _;\n"
        "    root /usr/share/nginx/html;\n"
        "    index index.php;\n"
        + locations + "\n"
        "    location ~ \\.php$ {\n"
        "        proxy_pass http://phpstub:8080;\n"
        "        proxy_set_header Host $host;\n"
        "    }\n"
        "}\n"
    )


def lighttpd_configuration(document):
    rewrites = block_after(document, "## lighttpd", "lighttpd")
    return (
        'server.modules = ("mod_rewrite", "mod_fastcgi")\n'
        'server.document-root = "/var/www/html"\n'
        'server.bind = "0.0.0.0"\n'
        "server.port = 80\n"
        'server.pid-file = "/tmp/lighttpd.pid"\n'
        'server.errorlog = "/dev/stderr"\n'
        'debug.log-request-handling = "enable"\n'
        '$HTTP["url"] =~ "^/" {\n'
        + rewrites + "\n"
        "}\n"
        'fastcgi.server = ( ".php" => ( ( "host" => "phpfastcgi", "port" => 9000 ) ) )\n'
    )


def build_lighttpd_image(directory, tag):
    context = Path(directory) / "lighttpd-build"
    context.mkdir()
    (context / "Dockerfile").write_text(
        "FROM " + BASE_IMAGE + "\n"
        "RUN apt-get update && apt-get install -y --no-install-recommends lighttpd "
        "ca-certificates && rm -rf /var/lib/apt/lists/*\n"
    )
    command(["docker", "build", "--tag", tag, str(context)])


def wait_for_port(container, port):
    for _ in range(40):
        mapped = command(["docker", "port", container, f"{port}/tcp"], check=False)
        if mapped.returncode == 0 and mapped.stdout.strip():
            return int(mapped.stdout.strip().rsplit(":", 1)[1])
        time.sleep(0.25)
    raise RuntimeError(f"Container did not publish port {port}.")


def request(port, route, method, body, *, host=None):
    path = route
    headers = {}
    if body is not None:
        headers["Content-Type"] = "application/x-www-form-urlencoded"
    if host is not None:
        headers["Host"] = host
    last_error = None
    for attempt in range(10):
        connection = http.client.HTTPConnection("127.0.0.1", port, timeout=5)
        try:
            connection.request(method, path, body=body, headers=headers)
            response = connection.getresponse()
            raw = response.read()
            if response.status != 200:
                raise RuntimeError(f"{method} {route} returned HTTP {response.status}: {raw[:500]!r}")
            return json.loads(raw.decode("utf-8"))
        except OSError as error:
            last_error = error
            time.sleep(0.3 + attempt * 0.2)
        finally:
            connection.close()
    raise RuntimeError(f"{method} {route} failed at the server socket: {last_error}")


def verify_server(server_name, port, *, use_script_name=False, host=None):
    for route, method, body, expected_path, expected_query in routes():
        result = request(port, route, method, body, host=host)
        parsed = urlsplit(result["uri"])
        actual_path = result["script"] if use_script_name else parsed.path
        actual_query = parse_qs(result["query"] if use_script_name else parsed.query, keep_blank_values=True)
        expected_uri_query = {} if method == "POST" else expected_query
        if actual_path != expected_path or actual_query != expected_uri_query:
            raise RuntimeError(
                f"{server_name} mismatch for {method} {route}: "
                f"got {actual_path!r} {actual_query!r}, expected {expected_path!r} {expected_uri_query!r}"
            )
        if result["method"] != method:
            raise RuntimeError(f"{server_name} changed the request method for {route}.")
        if method == "POST" and parse_qs(result["body"], keep_blank_values=True) != expected_query:
            raise RuntimeError(f"{server_name} did not preserve the POST body for {route}.")
    print(f"{server_name}: {len(routes())} clean/legacy route, query and POST checks passed.")


def start_container(name, args):
    result = command(["docker", "run", "--rm", "--detach", "--name", name, *args])
    return result.stdout.strip()


def stop_container(container):
    if container:
        command(["docker", "stop", "--time", "2", container], check=False)


def main():
    document = DOC.read_text()
    run_id = secrets.token_hex(4)
    lighttpd_tag = f"fourcms-lighttpd-rewrite-test:{run_id}"
    containers = []
    image_built = False
    database = command([
        "docker", "compose", "--file", str(ROOT / "compose.yaml"), "ps", "-q", "database"
    ]).stdout.strip()
    if not database:
        raise RuntimeError("The existing 4cms development database container is not running.")
    database_info = json.loads(command(["docker", "inspect", database]).stdout)[0]
    container_labels = database_info["Config"].get("Labels") or {}
    if Path(container_labels.get("com.docker.compose.project.working_dir", "")).resolve() != ROOT:
        raise RuntimeError("Refusing to use a Docker network not owned by this 4cms checkout.")
    network, = database_info["NetworkSettings"]["Networks"].keys()
    network_labels = json.loads(command(["docker", "network", "inspect", network]).stdout)[0]["Labels"] or {}
    if network_labels.get("com.docker.compose.project") != container_labels.get("com.docker.compose.project"):
        raise RuntimeError("The 4cms database container is not on its own Compose project network.")

    with tempfile.TemporaryDirectory(prefix="fourcms-rewrite-", dir="/tmp/opencode") as temporary:
        temporary_path = Path(temporary)
        root = make_test_root(temporary_path)
        (root / ".htaccess").write_text((ROOT / "dev" / "patches" / "fourcms-url-rewrites-apache.txt").read_text())
        apache_config = temporary_path / "apache-rewrite.conf"
        apache_text = (ROOT / "dev" / "apache.conf").read_text()
        if "AllowOverride None" not in apache_text:
            raise RuntimeError("The project Apache fixture config changed unexpectedly.")
        apache_config.write_text(apache_text.replace("AllowOverride None", "AllowOverride All"))
        nginx_config = temporary_path / "nginx.conf"
        nginx_config.write_text(nginx_configuration(document, root))
        lighttpd_config = temporary_path / "lighttpd.conf"
        lighttpd_config.write_text(lighttpd_configuration(document))
        try:
            apache = start_container(
                f"fourcms-rewrite-apache-{run_id}",
                [
                    "--network", network, "--publish", "127.0.0.1::80",
                    "--mount", f"type=bind,source={root},target=/var/www/html,readonly",
                    "--mount",
                    f"type=bind,source={apache_config},target=/etc/apache2/conf-enabled/fourcms-dev.conf,readonly",
                    PHP_IMAGE,
                ],
            )
            containers.append(apache)
            command(["docker", "exec", apache, "a2enmod", "rewrite"])
            command(["docker", "exec", apache, "apache2ctl", "-k", "graceful"])
            verify_server(
                "Apache", wait_for_port(apache, 80), use_script_name=True, host="4cms.localhost:8411"
            )

            php = start_container(
                f"fourcms-rewrite-php-{run_id}",
                [
                    "--network", network, "--network-alias", "phpstub",
                    "--mount", f"type=bind,source={root},target=/var/www/html,readonly",
                    "--entrypoint", "php", PHP_IMAGE, "-S", "0.0.0.0:8080", "-t",
                    "/var/www/html", "/var/www/html/router.php",
                ],
            )
            containers.append(php)
            nginx = start_container(
                f"fourcms-rewrite-nginx-{run_id}",
                [
                    "--network", network, "--publish", "127.0.0.1::80",
                    "--mount", f"type=bind,source={nginx_config},target=/etc/nginx/conf.d/default.conf,readonly",
                    "--mount", f"type=bind,source={root},target=/usr/share/nginx/html,readonly",
                    "nginx:stable-alpine",
                ],
            )
            containers.append(nginx)
            verify_server("Nginx", wait_for_port(nginx, 80))

            build_lighttpd_image(temporary_path, lighttpd_tag)
            image_built = True
            php_fpm = start_container(
                f"fourcms-rewrite-fpm-{run_id}",
                [
                    "--network", network, "--network-alias", "phpfastcgi",
                    "--mount", f"type=bind,source={root},target=/var/www/html,readonly",
                    PHP_FPM_IMAGE,
                ],
            )
            containers.append(php_fpm)
            command([
                "docker", "run", "--rm", "--network", network,
                "--mount", f"type=bind,source={lighttpd_config},target=/etc/lighttpd/lighttpd.conf,readonly",
                "--mount", f"type=bind,source={root},target=/var/www/html,readonly",
                lighttpd_tag, "lighttpd", "-tt", "-f", "/etc/lighttpd/lighttpd.conf",
            ])
            lighttpd = start_container(
                f"fourcms-rewrite-lighttpd-{run_id}",
                [
                    "--network", network, "--publish", "127.0.0.1::80",
                    "--mount", f"type=bind,source={lighttpd_config},target=/etc/lighttpd/lighttpd.conf,readonly",
                    "--mount", f"type=bind,source={root},target=/var/www/html,readonly",
                    lighttpd_tag, "lighttpd", "-D", "-f", "/etc/lighttpd/lighttpd.conf",
                ],
            )
            containers.append(lighttpd)
            verify_server("lighttpd", wait_for_port(lighttpd, 80), use_script_name=True)
        except Exception:
            print("Generated lighttpd configuration:\n" + lighttpd_config.read_text())
            for container in containers:
                logs = command(["docker", "logs", container], check=False)
                print((logs.stdout + logs.stderr)[-3000:])
            raise
        finally:
            for container in reversed(containers):
                stop_container(container)
            if image_built:
                command(["docker", "image", "rm", lighttpd_tag], check=False)


if __name__ == "__main__":
    main()
