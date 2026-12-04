"""Add the bundled sample catalogue to the dedicated local 4cms development gallery."""

import argparse
import fcntl
import hashlib
import http.cookiejar
import json
import re
import subprocess
import tempfile
import urllib.request
from pathlib import Path

from baseline_smoke import FormValue, LocalRedirect, ROOT, query, request, require


DEMO = ROOT / "dev/demo-gallery"
LOCAL = ROOT / ".local"
MARKER = "4cms-Entwicklungsdemo · "


def sql_text(text):
    return f"CONVERT(0x{text.encode().hex()} USING utf8mb4)"


def catalogue_id(name, description, position, parent, visibility):
    name_sql, description_sql = sql_text(name), sql_text(MARKER + description)
    result = query(f"""
        SET @demo_lock = SHA2(CONCAT(DATABASE(), ':4cms-review:', '4images_images_temp'), 256);
        SET @demo_access = GET_LOCK(@demo_lock, 2);
        LOCK TABLES 4images_categories WRITE;
        SELECT COUNT(*) INTO @demo_existing FROM 4images_categories
            WHERE cat_name = {name_sql} AND cat_parent_id = {parent};
        INSERT INTO 4images_categories
            (cat_name,cat_description,cat_order,cat_parent_id,auth_viewcat,auth_viewimage,
             auth_download,auth_upload,auth_directupload,auth_postcomment)
            SELECT {name_sql},{description_sql},{position},{parent},{visibility},{visibility},2,2,9,2
              FROM DUAL WHERE @demo_access = 1 AND DATABASE() = 'fourcms' AND @demo_existing = 0;
        SELECT cat_id FROM 4images_categories
            WHERE @demo_access = 1 AND cat_name = {name_sql} AND BINARY cat_description = BINARY {description_sql}
              AND cat_parent_id = {parent} AND auth_viewcat = {visibility} AND auth_viewimage = {visibility};
        UNLOCK TABLES;
        DO RELEASE_LOCK(@demo_lock);
    """)
    require(result.isdecimal() and int(result) > 0, f"Could not reserve demo category: {name}")
    return result


def stage_media(category, files, filenames, predecessor):
    for source_dir, target_dir in (("media", "media"), ("thumbnails", "thumbnails")):
        parent = LOCAL / "site/data" / target_dir
        require(parent.is_dir() and not parent.is_symlink() and parent.resolve() == parent,
                f"Unexpected local media directory: {parent}")
        folder = parent / category
        folder.mkdir(exist_ok=True)
        require(not folder.is_symlink() and folder.is_dir(), f"Unexpected demo media directory: {folder}")
        for filename in filenames:
            asset = source_dir + "/" + filename
            content = files[asset]
            target = folder / filename
            with tempfile.TemporaryDirectory(prefix=".demo-", dir=folder) as staging:
                temporary = Path(staging) / filename
                temporary.write_bytes(content)
                temporary.chmod(0o644)
                try:
                    target.hardlink_to(temporary)
                except FileExistsError:
                    require(target.is_file() and not target.is_symlink(), f"Unexpected demo media target: {target}")
                    current = target.read_bytes()
                    if current != content:
                        require(hashlib.sha256(current).hexdigest() == predecessor.get(asset),
                                f"Demo media already exists with different contents: {target}")
                        temporary.replace(target)


def register_category(client, category, images):
    route = "/admin/checkimages.php"
    registered = {}
    for filename in images:
        result = query(f"SELECT image_active FROM 4images_images WHERE cat_id={category} "
                       f"AND image_media_file={sql_text(filename)} AND image_thumb_file={sql_text(filename)}")
        if result:
            require(result == "1", f"Inactive or duplicate demo image in category {category}: {filename}")
            registered[filename] = result
    pending = {filename: title for filename, title in images.items() if filename not in registered}
    if not pending:
        return
    page = request(client, route + f"?action=checkimages&cat_id={category}")
    form = {name: FormValue(name, page).value for name in ("__csrf", "import_ticket")}
    require(all(form.values()), f"The ACP did not provide an import ticket for category {category}.")
    selected = []
    for filename, title in pending.items():
        rows = re.findall(r'id="image-import-name-(\d+)">' + re.escape(filename) + r'</h3>', page)
        require(len(rows) == 1 and f'id="image-import-select-{rows[0]}"' in page,
                f"The ACP did not offer one matching demo image: {filename}")
        index = rows[0]
        selected.append(index)
        form[f"title[{index}]"] = title
    request(client, route + "?action=importfiles", list(form.items()) + [("selected[]", index) for index in selected])
    for filename in pending:
        require(query(f"SELECT COUNT(*) FROM 4images_images WHERE cat_id={category} AND image_active=1 "
                      f"AND image_media_file={sql_text(filename)} AND image_thumb_file={sql_text(filename)}") == "1",
                f"The ACP did not register the demo image: {filename}")


def describe_image(client, category, filename, title, description):
    eligible = (f"cat_id={category} AND image_active=1 AND BINARY image_name=BINARY {sql_text(title)} "
                f"AND image_media_file={sql_text(filename)} AND image_thumb_file={sql_text(filename)}")
    exact = f"BINARY image_description=BINARY {sql_text(description)}"
    indexed = ("EXISTS (SELECT 1 FROM 4images_wordmatch "
               "WHERE 4images_wordmatch.image_id=4images_images.image_id AND desc_match=1)")
    pending = (f"SELECT image_id FROM 4images_images WHERE {eligible} AND (image_description='' OR "
               f"({exact} AND NOT {indexed}))")
    image = query(pending)
    if not image:
        return
    require(image.isdecimal(), f"Duplicate demo image eligible for description: {filename}")
    route = "/admin/images.php"
    edit = request(client, route + f"?action=editimage&image_id={image}")
    form = {name: FormValue(name, edit).value for name in ("__csrf", "revision")}
    require(all(form.values()), f"The ACP did not provide an edit revision for {filename}.")
    if query(pending) != image:
        return
    request(client, route + "?action=updateimage",
            form | {"image_id": image, "image_description": description})
    require(query(f"SELECT image_id FROM 4images_images WHERE image_id={image} "
                  f"AND {eligible} AND {exact} AND {indexed}") == image,
            f"The ACP did not save and index the demo description: {filename}")


def demo_discussion_sql(category):
    # Seed only an untouched demo discussion. Never attribute sample posts to a real account.
    samples = [
        ("Mira (Demo)", "Wie gewebt", "Die dunklen Streifen wirken wie Fäden, die abwechselnd über und unter dem Orange liegen."),
        ("Jonas (Demo)", "Ein anderes Bild im Kleinformat",
         "In der Vorschau sehe ich zuerst ein Schachbrett. Erst in der großen Ansicht fällt mir auf, "
         "wie sich die Farben an den Kreuzungen verändern.\n\nBesonders gut gefällt mir der schmale helle Rand."),
    ]
    rows = " UNION ALL ".join(
        f"SELECT {sql_text(name)} AS author, {sql_text(title)} AS subject, {sql_text(body)} AS body, {index} AS position"
        for index, (name, title, body) in enumerate(samples)
    )
    # Keep the MyISAM counter in sync under the same lock. A retry can finish the
    # counter update after an interruption only when both exact samples are present.
    return f"""
        LOCK TABLES 4images_images WRITE, 4images_comments WRITE, 4images_categories READ;
        SELECT MIN(image_id), COUNT(*), MIN(image_comments) INTO @image, @matches, @counter
          FROM 4images_images JOIN 4images_categories USING (cat_id)
          WHERE DATABASE()='fourcms' AND cat_id={int(category)} AND cat_name='Form und Farbe'
            AND cat_description LIKE CONCAT({sql_text(MARKER)}, '%')
            AND image_media_file='weave.jpg' AND image_active=1 AND image_allow_comments=1;
        SELECT COUNT(*) INTO @existing FROM 4images_comments WHERE image_id=@image;
        INSERT INTO 4images_comments (image_id,user_id,user_name,comment_headline,comment_text,comment_date)
          SELECT @image,-1,author,subject,body,UNIX_TIMESTAMP()-60+position*60 FROM ({rows}) samples
          WHERE @matches=1 AND @existing=0 AND @counter=0;
        SELECT COUNT(*), COUNT(DISTINCT samples.position) INTO @total, @ours
          FROM 4images_comments LEFT JOIN ({rows}) samples
            ON user_id=-1 AND BINARY user_name=BINARY author AND BINARY comment_headline=BINARY subject
              AND BINARY comment_text=BINARY body
          WHERE image_id=@image;
        UPDATE 4images_images SET image_comments=@total WHERE image_id=@image AND @matches=1
          AND @counter=0 AND @total=2 AND @ours=2;
        SELECT IF(@matches=1 AND @total=2 AND @ours=2 AND image_comments=2,image_id,0)
          FROM 4images_images WHERE image_id=@image;
        UNLOCK TABLES;
    """


def add_demo_discussion(category):
    result = query(demo_discussion_sql(category))
    require(result.isdecimal() and int(result) > 0,
            "Demo discussion unavailable or already customized. Check the image, comments and counter.")
    print(f"Demo discussion: /details.php?image_id={result}#comments")


def demo_files(categories):
    checksums = json.loads((DEMO / "checksums.json").read_text())
    files = {}
    for item in categories:
        for filename in item["images"]:
            require(re.fullmatch(r"[a-z0-9-]+\.jpg", filename), f"Invalid demo filename: {filename}")
            for directory in ("media", "thumbnails"):
                name = directory + "/" + filename
                source = DEMO / name
                require(source.is_file() and source.resolve() == source, f"Unexpected demo source: {name}")
                content = source.read_bytes()
                require(hashlib.sha256(content).hexdigest() == checksums.get(name), f"Unexpected demo bytes: {name}")
                files[name] = content
    require(files.keys() == checksums.keys(), "The demo catalogue and checksums differ.")
    return files


def demo_categories():
    categories = json.loads((DEMO / "catalog.json").read_text())
    names = set()
    for row in categories:
        name, parent = row["name"], row.get("parent")
        require(name not in names and (parent is None or parent in names),
                f"Demo categories need unique names and must follow their parent: {name}")
        require(row.get("visibility", "public") in {"public", "administrators"},
                f"Unexpected visibility for demo category: {name}")
        require(row.get("image_descriptions", {}).keys() <= row["images"].keys(),
                f"Demo description refers to an unknown image: {name}")
        names.add(name)
    return categories


def verify_local_stack():
    containers = subprocess.check_output([
        "docker", "compose", "--project-name", "fourcms-dev", "--file", str(ROOT / "compose.yaml"),
        "ps", "-q", "web", "database",
    ], text=True).split()
    require(len(containers) == 2, "Start the dedicated 4cms development stack before loading demo data.")
    web_mount = {"Source": str(LOCAL / "site"), "Destination": "/var/www/html"}
    services = set()
    details = subprocess.check_output([
        "docker", "inspect", "--format", "{{json .Config.Labels}}\t{{json .Mounts}}", *containers,
    ], text=True)
    for row in details.splitlines():
        labels, mounts = map(json.loads, row.split("\t", 1))
        service = labels.get("com.docker.compose.service")
        require(labels.get("com.docker.compose.project") == "fourcms-dev"
                and labels.get("com.docker.compose.project.config_files") == str(ROOT / "compose.yaml"),
                "Unexpected 4cms demo Compose project.")
        if service == "web":
            require(any(all(mount.get(key) == value for key, value in web_mount.items())
                        for mount in mounts), "The web service does not use this checkout's local gallery.")
        services.add(service)
    require(services == {"web", "database"}, "Unexpected services in the 4cms demo stack.")


def local_admin_client():
    secret = LOCAL / "baseline-admin.txt"
    require(secret.is_file() and not secret.is_symlink() and secret.stat().st_mode & 0o077 == 0,
            "The private local baseline administrator file is required.")
    credentials = dict(line.split(": ", 1) for line in secret.read_text().splitlines())
    client = urllib.request.build_opener(urllib.request.ProxyHandler({}), LocalRedirect(),
                                        urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    login = request(client, "/admin/index.php")
    token = FormValue("__csrf", login).value
    require(token, "The local administrator login did not provide a CSRF token.")
    signed_in = request(client, "/admin/index.php", {
        "loginusername": credentials["User"], "loginpassword": credentials["Password"], "__csrf": token,
    })
    require('class="fourcms-acp-sidebar"' in signed_in, "The local administrator could not sign in.")
    return client


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--discussion", action="store_true", help="Add two guest posts to the empty weave.jpg discussion.")
    args = parser.parse_args()
    categories = demo_categories()
    files = demo_files(categories)
    predecessor = json.loads((DEMO / "predecessor-checksums.json").read_text())
    verify_local_stack()
    require(query("SELECT IF(DATABASE()='fourcms',COUNT(*),0) FROM 4images_settings "
                  "WHERE setting_name='template_dir' AND setting_value='default_960px'") == "1",
            "The dedicated local development gallery with the default_960px template is required.")
    client = local_admin_client()

    with (LOCAL / "demo-gallery.lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        ids = {None: 0}
        for position, item in enumerate(categories, 1):
            parent = ids[item.get("parent")]
            visibility = 9 if item.get("visibility") == "administrators" else 0
            category = catalogue_id(item["name"], item["description"], position * 10, parent, visibility)
            ids[item["name"]] = int(category)
            stage_media(category, files, item["images"], predecessor)
            register_category(client, category, item["images"])
            for filename, description in item.get("image_descriptions", {}).items():
                describe_image(client, category, filename, item["images"][filename], description)
            print(f"{category}\t{item['name']}\t{len(item['images'])}")
        if args.discussion:
            add_demo_discussion(ids["Form und Farbe"])


if __name__ == "__main__":
    main()
