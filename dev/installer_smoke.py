"""Exercise the legacy installer over HTTP in private, disposable containers."""

import argparse
import base64
import fcntl
import gzip
import html
from io import BytesIO
import re
import hashlib
import json
import os
from contextlib import ExitStack, contextmanager
from datetime import datetime
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
import secrets
import shutil
import struct
import subprocess
import sys
import tempfile
import time
import zipfile
import zlib
from urllib.parse import parse_qs, parse_qsl, urlencode, urljoin, urlsplit
from xml.etree import ElementTree
from zoneinfo import ZoneInfo

from baseline_smoke import FormValue, ROOT, require


def execute(args, data=None, env=None):
    return subprocess.run(args, input=data, env=env, text=True, capture_output=True, check=True).stdout


def stop_fixture(container_id):
    execute(["docker", "stop", "--time", "2", container_id])
    # Docker may acknowledge stop while --rm still holds the image and mounts.
    # Wait only for this fixture. A daemon error must not count as removal.
    deadline = time.monotonic() + 30
    while execute(["docker", "ps", "-aq", "--filter", f"id={container_id}"]).strip():
        if time.monotonic() >= deadline:
            raise RuntimeError(f"Docker did not remove fixture {container_id} after stopping it")
        time.sleep(0.2)


def container(stack, *args, env=None):
    container_id = execute(["docker", "run", "--pull=never", "--rm", "-d", *args], env=env).strip()
    stack.callback(stop_fixture, container_id)
    return container_id


def wait_for(check, description):
    for _ in range(30):
        if check():
            return
        time.sleep(1)
    raise RuntimeError(f"Fixture did not become ready: {description}")


def stage_tools(workspace, package_bytes=None):
    dev = workspace / "dev"
    if package_bytes is None:
        dev.mkdir()
        for name in ("prepare.php", "patch.php", "integrate.php", "baseline.json"):
            shutil.copyfile(ROOT / "dev" / name, dev / name)
        shutil.copytree(ROOT / "dev/patches", dev / "patches")
    else:
        # A supplied ZIP has already been compared byte-for-byte to the pinned build.
        with zipfile.ZipFile(BytesIO(package_bytes)) as candidate:
            candidate.extractall(workspace)
    return dev


def stage(workspace, archive, package_bytes=None, *, pristine=False):
    dev = stage_tools(workspace, package_bytes)
    if pristine:
        execute(["php", str(dev / "prepare.php"), str(archive)])
        return workspace / ".local/site"
    execute(["php", str(dev / "integrate.php"), str(archive), "--apply", "http-fixture"])
    return workspace / ".local/integrations/http-fixture/site"


def fixture_engines(query, *tables):
    engines = dict(line.split("\t") for line in query(
        "SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() "
        "AND TABLE_NAME IN (" + ",".join(f"'{table}'" for table in tables) + ");"
    ).splitlines())
    require(len(engines) == len(tables) and set(engines.values()) <= {"InnoDB", "MyISAM"},
            "The fixture did not use the expected storage engines.")
    return engines


def set_fixture_engines(query, engines):
    current = fixture_engines(query, *engines)
    for table, engine in engines.items():
        if current[table] != engine:
            query(f"ALTER TABLE {table} ENGINE={engine};")


@contextmanager
def legacy_keyword_images(query):
    word_engines = fixture_engines(query, "fixture_wordlist", "fixture_wordmatch")
    # The migrated library has incoming tag foreign keys. Keep it intact while a
    # disposable copy of just the two affected images exercises legacy recovery.
    query("RENAME TABLE fixture_images TO keyword_prior_images;")
    try:
        query("CREATE TABLE fixture_images LIKE keyword_prior_images;"
              "INSERT INTO fixture_images SELECT * FROM keyword_prior_images WHERE image_id IN (34004,34005);")
        set_fixture_engines(query, {"fixture_images": "MyISAM", **dict.fromkeys(word_engines, "MyISAM")})
        query("CREATE TABLE keyword_prior_matches LIKE fixture_wordmatch;"
              "INSERT INTO keyword_prior_matches SELECT * FROM fixture_wordmatch WHERE image_id IN (34004,34005);")
        try:
            yield
        finally:
            query("DELETE FROM fixture_wordmatch WHERE image_id IN (34004,34005);"
                  "INSERT INTO fixture_wordmatch SELECT * FROM keyword_prior_matches;"
                  "DROP TABLE keyword_prior_matches;")
    finally:
        query("DROP TABLE IF EXISTS fixture_images; RENAME TABLE keyword_prior_images TO fixture_images;")
        set_fixture_engines(query, word_engines)


def check_tag_integration(request, query):
    admin = "/admin/images.php"
    visitor = "/tmp/tag-catalogue-guest.cookies"
    names = ("Azureglow", "Azureglow extended", "Azurescreen", "Azureprivate", "Azureinactive", "Azurepending")
    renamed = "Azureveil & Mist"
    selection = "action=tags&tag_query=Azure&tag_sort=usage&tag_direction=desc"

    def public_ids(markup):
        grid = re.search(r'<ul class="fourcms-gallery-grid"[^>]*>.*?</ul>', markup, re.S)
        return set(re.findall(r'details\.php\?image_id=(\d+)', grid[0])) if grid else set()

    def library_ids(markup):
        return set(re.findall(r'images\.php\?action=editimage&amp;image_id=(\d+)', markup))

    def form_fields(markup, *names):
        form = next((form for form in re.findall(r'<form\b[^>]*method="post"[^>]*>.*?</form>', markup, re.S)
                     if 'name="tag_step"' in form), None)
        require(form, "The tag editor did not expose a rename form.")
        fields = {name: FormValue(name, form).value for name in names}
        require(all(value is not None for value in fields.values()), "A rename form field was missing.")
        return fields

    def suggestions(path, prefix, *, jar="/tmp/setup-test.cookies", excluded=()):
        values = {"action": "tagsuggestions", "q": prefix, "exclude[]": excluded}
        status, body, cache = request(path + "?" + urlencode(values, doseq=True), jar=jar)
        require(status == 200 and cache == "private, no-store", "The tag suggestion route did not return private JSON.")
        return json.loads(body)

    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description,auth_viewcat,auth_viewimage) VALUES "
          "(52601,'Tag public','',0,0),(52602,'Tag private category','',9,0),(52603,'Tag private media','',0,9);"
          "INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active) VALUES "
          "(52601,52601,'First tag fixture','','Flare,Azureglow,Azureglow,Water',1),"
          "(52602,52601,'Longer tag fixture','','Azureglow extended',1),"
          "(52603,52602,'Category denied tag fixture','','Azureglow,Azureprivate',1),"
          "(52604,52603,'Image denied tag fixture','','Azureglow,Azurescreen',1),"
          "(52605,52601,'Inactive tag fixture','','Azureglow,Azureinactive',0);"
          "INSERT INTO fixture_images_temp (image_id,cat_id,image_name,image_description,image_keywords) VALUES "
          "(52601,52601,'Pending tag fixture','','Azureglow,Azurepending');"
          "INSERT INTO fixture_wordlist (word_id,word_text) VALUES (52673,'azureglow');"
          "INSERT INTO fixture_wordmatch (image_id,word_id,keys_match) VALUES (52601,52673,1);")
    try:
        tag = query("SELECT id FROM fixture_fourcms_tags WHERE name_hash=UNHEX(SHA2('Azureglow',256));")
        require(tag.isdigit() and query(f"SELECT COUNT(*) FROM fixture_fourcms_image_tags WHERE tag_id={tag}; "
                                    f"SELECT COUNT(*) FROM fixture_fourcms_pending_image_tags WHERE tag_id={tag};") == "4\n1",
                "Tag associations did not count each item once or included pending media in the library count.")
        status, tags, _ = request(admin + "?" + selection)
        require(status == 200 and 'Tags (6)' in tags
                and f'exact_tag_id={tag}' in tags and 'View images tagged “Azureglow” (4)' in tags
                and f'tag_id={tag}' in tags and all(name in tags for name in names),
                "The ACP overview lost its tags, counts or contextual links.")
        status, used, _ = request(admin + "?" + selection + "&tag_usage=used")
        status_unused, unused, _ = request(admin + "?" + selection + "&tag_usage=unused")
        require(status == 200 and status_unused == 200 and "Tags (5)" in used and "Tags (1)" in unused
                and "Azurepending" in unused and "Azurepending" not in used,
                "The usage control counted pending uploads as library images or lost its filter state.")
        exact = re.search(r'href="([^"]*exact_tag_id=' + tag + r'\b[^"]*)"', tags)
        require(exact, "The exact library link was not present.")
        exact_route = urlsplit(urljoin(admin, html.unescape(exact[1])))
        status, filtered, _ = request(exact_route.path + "?" + exact_route.query)
        require(status == 200 and library_ids(filtered) == {"52601", "52603", "52604", "52605"}
                and 'Pending tag fixture' not in filtered,
                "The ACP exact filter included the longer tag, omitted library records or showed the pending image.")
        status, _, _ = request(admin + "?action=findimages&exact_tag_id=not-a-tag")
        require(status == 422, "An invalid ACP tag filter silently broadened results.")

        stable = "/search.php?search_tag=id-" + tag
        status, detail, _ = request("/details.php?image_id=52601", jar=visitor)
        require(status == 200 and re.search(r'search_tag=id-' + tag + r'[^"\s]*">Azureglow</a>', detail)
                and detail.count(">Azureglow</a>") == 1,
                "The published card did not use a stable, deduplicated tag link.")
        status, public, _ = request(stable, jar=visitor)
        require(status == 200 and public_ids(public) == {"52601"},
                "The public exact search exposed a restricted or inactive item, or matched a substring.")
        require(suggestions("/search.php", "A", jar=visitor) == []
                and suggestions("/search.php", "aZ", jar=visitor) == ["Azureglow", "Azureglow extended"]
                and suggestions("/search.php", "az", jar=visitor, excluded=("Azureglow",)) == ["Azureglow extended"],
                "Public suggestions lost case-insensitive prefixes, exclusions or permission boundaries.")
        require(suggestions(admin, "Azurep") == ["Azurepending", "Azureprivate"]
                and suggestions(admin, "aZu") == list(names[:2]) + ["Azureinactive", "Azurepending", "Azureprivate"],
                "ACP suggestions omitted known tags or did not enforce the five-result limit.")
        status, body, _ = request(admin + "?action=tagsuggestions&q=Azureprivate", jar=visitor)
        require(status in (200, 302, 401, 403) and 'Azureprivate' not in body,
                "The ACP suggestions exposed a restricted tag before sign-in.")

        rename_route = admin + "?" + selection + "&tag_id=" + tag
        status, edit, _ = request(rename_route)
        require(status == 200 and 'Rename tag “Azureglow”' in edit and 'id="tag-list-title"' in edit,
                "The tag editor did not open within the existing catalogue.")
        form = form_fields(edit, "__csrf", "tag_id", "tag_step", "tag_query", "tag_sort", "tag_direction")
        fields = form | {"action": "tags", "tag_name": renamed}
        require(form["tag_step"] == "preview" and request(rename_route + "&tag_step=confirm")[0] == 405,
                "The tag editor accepted a write step via GET.")
        require(request(admin, fields | {"tag_name": "Azureglow extended"})[0] == 409,
                "A rename to an existing tag did not reject the collision.")
        require(request(admin, fields | {"__csrf": "invalid"})[0] == 403,
                "An unprotected tag rename preview was accepted.")
        def preview_rename():
            status, preview, _ = request(admin, fields)
            confirm = form_fields(preview, "__csrf", "tag_id", "tag_step", "tag_name", "tag_revision",
                                  "tag_query", "tag_sort", "tag_direction") | {"action": "tags"}
            require(status == 200 and confirm["tag_step"] == "confirm" and html.escape(renamed) in preview
                    and re.search(r'Images in the library</dt><dd>4</dd>', preview)
                    and re.search(r'Images awaiting approval</dt><dd>1</dd>', preview)
                    and query(f"SELECT name FROM fixture_fourcms_tags WHERE id={tag};") == "Azureglow",
                    "The preview wrote data or omitted its stable revision and separate counts.")
            return confirm

        draft = preview_rename()
        status, revised, _ = request(admin, draft | {"tag_revise": "1"})
        require(status == 200 and FormValue("tag_name", revised).value == renamed
                and form_fields(revised, "tag_step")["tag_step"] == "preview"
                and query(f"SELECT name FROM fixture_fourcms_tags WHERE id={tag};") == "Azureglow",
                "Revising the rename preview lost the draft or modified the record.")
        status, missing, _ = request(admin + "?" + selection + "&tag_id=2147483647")
        require(status == 404 and 'id="tag-list-title"' in missing and 'id="tag-editor"' not in missing,
                "The stale tag edit unexpectedly opened the create editor.")

        stale = preview_rename()
        query("UPDATE fixture_images_temp SET image_keywords='Azurepending' WHERE image_id=52601;")
        try:
            require(request(admin, stale)[0] == 409
                    and query(f"SELECT name FROM fixture_fourcms_tags WHERE id={tag}; "
                              "SELECT image_keywords FROM fixture_images WHERE image_id=52601; "
                              "SELECT image_keywords FROM fixture_images_temp WHERE image_id=52601;")
                    == "Azureglow\nFlare,Azureglow,Azureglow,Water\nAzurepending",
                    "A stale rename confirmation overwrote a newer pending tag assignment.")
        finally:
            query("UPDATE fixture_images_temp SET image_keywords='Azureglow,Azurepending' WHERE image_id=52601;")
        confirm = preview_rename()

        query("CREATE TRIGGER reject_tag_fixture BEFORE UPDATE ON fixture_images_temp FOR EACH ROW "
              "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='tag fixture rollback';")
        try:
            require(request(admin, confirm)[0] == 503
                    and query(f"SELECT name FROM fixture_fourcms_tags WHERE id={tag}; "
                              "SELECT image_keywords FROM fixture_images WHERE image_id=52601; "
                              "SELECT image_keywords FROM fixture_images_temp WHERE image_id=52601; "
                              "SELECT w.word_text FROM fixture_wordmatch m JOIN fixture_wordlist w USING(word_id) "
                              "WHERE m.image_id=52601 AND m.keys_match=1;")
                    == "Azureglow\nFlare,Azureglow,Azureglow,Water\nAzureglow,Azurepending\nazureglow",
                    "A failure in pending media left a partial library or keyword-index rename.")
        finally:
            query("DROP TRIGGER reject_tag_fixture;")

        status, _, location = request(admin, confirm, header="location")
        require(status == 303 and 'tag_receipt=' in location and 'tag_sort=usage' in location,
                "The confirmed rename did not retain the overview and redirect to its receipt.")
        receipt = urlsplit(urljoin(admin, location))
        receipt_route = receipt.path + "?" + receipt.query
        require('Renamed “Azureglow” to “Azureveil &amp; Mist”.' in request(receipt_route)[1]
                and 'Renamed “Azureglow”' not in request(receipt_route)[1]
                and request(admin, confirm)[0] in (409, 422),
                "A rename completion was missing, repeated or left the old confirmation usable.")
        require(query(f"SELECT name FROM fixture_fourcms_tags WHERE id={tag}; "
                      "SELECT image_keywords FROM fixture_images WHERE image_id=52601; "
                      "SELECT image_keywords FROM fixture_images_temp WHERE image_id=52601;")
                == "Azureveil & Mist\nFlare,Azureveil & Mist,Azureveil & Mist,Water\nAzureveil & Mist,Azurepending",
                "The rename changed its stable ID, lost tags or skipped the pending assignment.")
        for route in ("/search.php?show_result=1", stable):
            status, renamed_public, _ = request(route, jar=visitor)
            require(status == 200 and public_ids(renamed_public) == {"52601"}
                    and 'Azureveil &amp; Mist' in renamed_public,
                    "A stored search or stable tag URL lost the renamed tag and its original permissions.")
        keywords_only = "/search.php?" + urlencode({"show_result": 1, "search_keywords": "Azureveil*",
                                                    "search_fields": "image_keywords"})
        status, index_results, _ = request(keywords_only, jar=visitor)
        indexed = query("SELECT LOWER(w.word_text) FROM fixture_wordmatch m JOIN fixture_wordlist w USING(word_id) "
                        "WHERE m.image_id=52601 AND m.keys_match=1 AND LOWER(w.word_text) LIKE 'azure%';")
        require(status == 200 and public_ids(index_results) == {"52601"} and indexed == "azureveil & mist",
                "The tag rename did not rebuild the keyword-only search for the new spelling.")
        require(suggestions("/search.php", "Azurev", jar=visitor) == [renamed]
                and suggestions("/search.php", "Azureglow", jar=visitor) == ["Azureglow extended"],
                "Suggestions did not reflect the committed rename.")

        status, form, _ = request(admin + "?" + selection)
        require(status == 200 and 'id="tag-editor"' in form and 'id="tag-list-title"' in form
                and 'aria-current="page"' in form and 'tag_add=1' not in form,
                "The tag creation form and catalogue must share the same ACP destination.")
        create = form_fields(form, "__csrf", "tag_step", "tag_query") | {"action": "tags"}
        require(create["tag_step"] == "create" and create["tag_query"] == "Azure",
                "The tag creation form lost its action or return filter.")
        invalid_status, invalid_page, _ = request(admin, create | {"tag_name": "Azure,invalid"})
        duplicate_status, duplicate_page, _ = request(admin, create | {"tag_name": renamed})
        require(invalid_status == 422 and duplicate_status == 409
                and all('id="tag-list-title"' in response and 'aria-describedby="tag-error"' in response
                        for response in (invalid_page, duplicate_page))
                and request(admin, create | {"tag_name": "Azure planned", "__csrf": "invalid"})[0] == 403,
                "Invalid or duplicate creation lost the list or field feedback, or accepted missing CSRF.")
        new_tag = "Azure planned & ready"
        partial_matches = [f"Azure {index:02} {new_tag}" for index in range(50)]
        query("INSERT INTO fixture_fourcms_tags (name,name_hash) VALUES " + ",".join(
            f"('{name}',UNHEX(SHA2('{name}',256)))" for name in partial_matches
        ) + ";")
        status, _, location = request(admin, create | {"tag_name": "  " + new_tag + "  "}, header="location")
        require(status == 303 and 'tag_receipt=' in location, "The created tag did not redirect to the list.")
        receipt = urlsplit(urljoin(admin, location))
        receipt_route = receipt.path + "?" + receipt.query
        status, created_page, _ = request(receipt_route)
        created_id = query("SELECT id FROM fixture_fourcms_tags "
                           "WHERE name_hash=UNHEX(SHA2('Azure planned & ready',256));")
        require(status == 200 and created_id.isdigit() and f'id="tag-{created_id}"' in created_page
                and 'Tags (1)' in created_page and partial_matches[0] not in created_page
                and 'Added “Azure planned &amp; ready”.' in created_page
                and 'Added “Azure planned &amp; ready”.' not in request(receipt_route)[1]
                and suggestions(admin, "Azure planned")[:1] == [new_tag]
                and suggestions("/search.php", "Azure planned", jar=visitor) == [],
                "The zero-use tag, receipt or suggestion visibility did not match the created record.")
        status, edit_created, _ = request(receipt_route + "&tag_id=" + created_id)
        exact_fields = form_fields(edit_created, "__csrf", "tag_id", "tag_step", "tag_exact", "tag_query")
        status, exact_preview, _ = request(admin, exact_fields | {"action": "tags", "tag_name": "Azure planned revised"})
        require(status == 200, "The exact catalogue selection could not preview a rename.")
        exact_confirm = form_fields(exact_preview, "__csrf", "tag_id", "tag_step", "tag_name", "tag_revision",
                                    "tag_exact", "tag_query")
        status, _, revised_location = request(admin, exact_confirm | {"action": "tags"}, header="location")
        revised_receipt = urlsplit(urljoin(admin, revised_location))
        revised_status, revised_page, _ = request(revised_receipt.path + "?" + revised_receipt.query)
        require(status == 303 and revised_status == 200 and f'id="tag-{created_id}"' in revised_page
                and 'Tags (1)' in revised_page and 'Azure planned revised' in revised_page,
                "The exact catalogue selection was lost after renaming its tag.")
        # Existing tags, including published and pending assignments, require a separate preview ticket.
        source = query("SELECT id FROM fixture_fourcms_tags WHERE name='Azureglow extended';")
        query("UPDATE fixture_images_temp SET image_keywords='Azureglow extended,Azurepending' WHERE image_id=52601;")
        # The alias sits between other keywords, so the duplicate must not leave an empty
        # entry while "Links" and "Rechts" keep their order around the canonical name.
        query("UPDATE fixture_images SET image_keywords='Links,Azureglow extended,Azureveil & Mist,Rechts' "
              "WHERE image_id=52602;")
        merge_route = admin + "?" + selection + f"&tag_id={tag}&tag_synonym=1"
        status, editor, _ = request(merge_route)
        merge = form_fields(editor, "__csrf", "tag_id", "tag_step", "tag_synonym") | {
            "action": "tags", "tag_name": "Azureglow extended",
        }
        require(status == 200 and 'Add synonym · Azureveil &amp; Mist' in editor and
                request(admin, merge | {"tag_step": "confirm", "tag_revision": "unissued"})[0] == 409,
                "The synonym editor did not require a separate preview.")

        def preview_synonym(fields, published, pending):
            status, body, _ = request(admin, fields)
            require(status == 200 and f'Images in the library</dt><dd>{published}</dd>' in body
                    and f'Images awaiting approval</dt><dd>{pending}</dd>' in body,
                    "The synonym preview did not show the correct separate assignment counts.")
            return fields | form_fields(body, "__csrf", "tag_step", "tag_revision")

        stale = preview_synonym(merge, 1, 1)
        require(not query(f"SELECT main_tag_id FROM fixture_fourcms_tags WHERE id={source};").isdigit(),
                "The preview itself changed the synonym relationship.")
        query("UPDATE fixture_images_temp SET image_keywords='Azurepending' WHERE image_id=52601;")
        require(request(admin, stale)[0] == 409, "A stale synonym merge overrode a newer pending edit.")
        query("UPDATE fixture_images_temp SET image_keywords='Azureglow extended,Azurepending' WHERE image_id=52601;")
        def confirm_synonym(fields):
            # A just-finished write may still hold the review lock; the editor asks the
            # administrator to review again, so the fixture follows that documented path.
            for _ in range(3):
                status, body, _ = request(admin, fields)
                if status != 409 or 'Medien werden gerade bearbeitet' not in body:
                    return status, body
                fields = preview_synonym(merge, 1, 1)
            return status, body

        confirmed = preview_synonym(merge, 1, 1)
        merge_status, _ = confirm_synonym(confirmed)
        merged = query(f"SELECT main_tag_id FROM fixture_fourcms_tags WHERE id={source}; "
                       "SELECT image_keywords FROM fixture_images_temp WHERE image_id=52601; "
                       "SELECT image_keywords FROM fixture_images WHERE image_id=52602;")
        require(merge_status == 303 and request(admin, confirmed)[0] == 409
                and merged == f"{tag}\n{renamed},Azurepending\nLinks,{renamed},Rechts",
                "The confirmed merge failed, skipped pending media, kept an empty keyword entry "
                f"or reordered the remaining assignments, or allowed replay: {merged!r}")
        indexed = query("SELECT LOWER(w.word_text) FROM fixture_wordmatch m JOIN fixture_wordlist w USING(word_id) "
                        "WHERE m.image_id=52602 AND m.keys_match=1 AND LOWER(w.word_text) LIKE 'azure%';")
        require(indexed == renamed.lower(),
                f"The merge did not rebuild the keyword-only search for the published image: {indexed!r}")
        fresh_alias = merge | {"tag_name": "Evening haze"}
        require(request(admin, preview_synonym(fresh_alias, 0, 0))[0] == 303,
                "Adding an unused synonym failed.")
        require(suggestions(admin, "Evening")[:1] == [renamed]
                and suggestions("/search.php", "Evening", jar=visitor)[:1] == [renamed],
                "Suggestions failed to return the main name for a synonym.")
        for route in (f"/search.php?search_tag=id-{source}",
                      "/search.php?search_tag=" + b"Evening haze".hex(),
                      "/search.php?show_result=1&search_keywords=evening+haze"):
            status, results, _ = request(route, jar=visitor)
            require(status == 200 and public_ids(results) == {"52601", "52602"}
                    and "Azureveil &amp; Mist" in results,
                    "Synonym lookup missed the canonical results or exposed inaccessible media.")
        status, detail, _ = request("/details.php?image_id=52602", jar=visitor)
        require(status == 200 and f'search_tag=id-{tag}' in detail and '>Azureglow extended</a>' not in detail,
                "The merged image did not link to the main tag.")
        query("UPDATE fixture_images SET image_keywords='Evening haze,Azureveil & Mist' WHERE image_id=52602;")
        status, detail, _ = request("/details.php?image_id=52602", jar=visitor)
        require(status == 200 and detail.count(">Azureveil &amp; Mist</a>") == 1
                and ">Evening haze</a>" not in detail,
                "A later literal alias assignment displayed duplicates or exposed the alias as a tag.")
        query("UPDATE fixture_images SET image_keywords='Evening haze' WHERE image_id=52602;")
        status, preview, _ = request(admin, fields | {"tag_name": "Azure evening revised"})
        require(status == 200 and 'Images in the library</dt><dd>5</dd>' in preview,
                "A main-tag rename preview missed alias-only media.")
        # A word inside a longer tag name must be reachable, but not from inside a word.
        inner = "Lichtbogen am Hafenbecken QA"
        query("INSERT INTO fixture_fourcms_tags (name,name_hash) VALUES "
              f"('{inner}',UNHEX(SHA2('{inner}',256)));")
        require(suggestions(admin, "Hafenbecken") == [inner]
                and suggestions(admin, "Lichtbogen") == [inner]
                and suggestions(admin, "becken") == [],
                "Word suggestions missed an inner word, broke the prefix order or matched inside a word.")
        # Above the candidate limit: 41 name prefixes plus one inner-word match.
        numbers = " UNION ".join(f"SELECT {n} n" for n in range(1, 42))
        query("INSERT INTO fixture_fourcms_tags (name,name_hash) SELECT CONCAT('Grenzfall ', LPAD(n,2,'0'), ' QA'),"
              " UNHEX(SHA2(CONCAT('Grenzfall ', LPAD(n,2,'0'), ' QA'),256)) FROM (" + numbers + ") nums;"
              "INSERT INTO fixture_fourcms_tags (name,name_hash) VALUES "
              "('Struktur mit Grenzfallwort QA',UNHEX(SHA2('Struktur mit Grenzfallwort QA',256)));")
        require("Struktur mit Grenzfallwort QA" in suggestions(admin, "Grenzfall"),
                "41 name prefixes crowded out the inner-word suggestion above the candidate limit.")
        query("DELETE FROM fixture_fourcms_tags WHERE name LIKE 'Grenzfall % QA'"
              " OR name='Struktur mit Grenzfallwort QA';")
        # More hidden candidates than the group limit: visibility must apply
        # before the limit, otherwise the visible prefix match is never reached.
        for number in range(1, 206):
            hidden = f"Verdeckt {number:03d} QA"
            query(f"INSERT INTO fixture_fourcms_tags (name,name_hash) VALUES "
                  f"('{hidden}',UNHEX(SHA2('{hidden}',256)));")
        query("INSERT INTO fixture_fourcms_tags (name,name_hash) VALUES "
              "('Verdeckt Aaa Sichtbar QA',UNHEX(SHA2('Verdeckt Aaa Sichtbar QA',256)));"
              "INSERT INTO fixture_fourcms_image_tags (image_id,tag_id,position) "
              "SELECT 52603, id, id FROM fixture_fourcms_tags WHERE name LIKE 'Verdeckt 0% QA';"
              "INSERT INTO fixture_fourcms_image_tags (image_id,tag_id,position) "
              "SELECT 52601, id, id FROM fixture_fourcms_tags WHERE name='Verdeckt Aaa Sichtbar QA';")
        require("Verdeckt Aaa Sichtbar QA" in suggestions("/search.php", "Verdeckt", jar=visitor),
                "Hidden candidates crowded out a visible prefix match before the limit.")
        query("DELETE FROM fixture_fourcms_image_tags WHERE tag_id IN (SELECT id FROM fixture_fourcms_tags"
              " WHERE name LIKE 'Verdeckt % QA');"
              "DELETE FROM fixture_fourcms_tags WHERE name LIKE 'Verdeckt % QA';")
        query(f"DELETE FROM fixture_fourcms_tags WHERE name='{inner}';")
    finally:
        query("DELETE FROM fixture_wordmatch WHERE image_id BETWEEN 52601 AND 52605;"
              "DELETE FROM fixture_wordlist WHERE word_id=52673;"
              "DELETE FROM fixture_images_temp WHERE image_id=52601;"
              "DELETE FROM fixture_images WHERE image_id BETWEEN 52601 AND 52605;"
              "DELETE FROM fixture_categories WHERE cat_id BETWEEN 52601 AND 52603;"
              "DELETE FROM fixture_fourcms_tags WHERE name LIKE 'Azure%' OR name IN ('Flare','Water','Evening haze');")
    print("Tag catalogue, creation, exact filters, hidden suggestions, rename rollback, stable IDs and keyword search passed.")





def check_home_box(request, query, password):
    admin = "/tmp/home-box-acp.cookies"
    guest = "/tmp/home-box-guest.cookies"
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description,auth_viewcat,auth_viewimage) VALUES "
          "(52701,'Box public one','',0,0),(52702,'Box public two','',0,0),"
          "(52703,'Box restricted','',9,0);"
          "INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active) VALUES "
          "(52701,52701,'Box visible one','','',1),"
          "(52702,52701,'Box inactive','','',0),"
          "(52703,52702,'Box visible two','','',1),"
          "(52704,52703,'Box denied category','','',1);")
    created = []
    try:
        query("DELETE FROM fixture_fourcms_home_boxes;")
        status, page, _ = request("/admin/index.php", jar=admin)
        token = FormValue("__csrf", page).value
        require(status == 200 and token, "The box fixture met no ACP login form.")
        require(request("/admin/index.php", {"loginusername": "fixtureadmin", "loginpassword": password,
                                             "__csrf": token}, jar=admin)[0] == 302,
                "The box fixture could not sign in to the ACP.")

        def save_box(name, position, order, categories, disabled=False):
            status, form, _ = request("/admin/homeboxes.php?action=add", jar=admin)
            csrf = FormValue("__csrf", form).value
            require(status == 200 and csrf, "The box form did not open.")
            fields = {"__csrf": csrf, "action": "save", "box_id": "0", "box_name_en": name,
                      "box_name_de": name + " DE",
                      "box_controller": "selected", "box_position": str(position),
                      "box_order": str(order), "box_limit": "8"}
            if categories:
                fields["box_categories[]"] = categories
            if disabled:
                fields["box_disabled"] = "1"
            status, body, _ = request("/admin/homeboxes.php", fields, jar=admin)
            if status not in (302, 303):
                marker = body.find("alert-danger")
                detail = body[max(0, marker - 100):marker + 200].replace("\n", " ") if marker >= 0 else body[:200]
                raise AssertionError(f"Saving the box {name} failed: {status} {detail}")
            box_id = query(f"SELECT box_id FROM fixture_fourcms_home_boxes WHERE box_name='{name}';")
            require(box_id.isdigit(), f"The box {name} was not stored.")
            created.append(int(box_id))
            return int(box_id)

        def act(action, box_id):
            status, page, _ = request("/admin/homeboxes.php", jar=admin)
            csrf = FormValue("__csrf", page).value
            status, _, _ = request("/admin/homeboxes.php",
                                   {"__csrf": csrf, "action": action, "box_id": str(box_id)}, jar=admin)
            require(status in (302, 303), f"The box action {action} failed.")

        def home():
            status, page, _ = request("/index.php?l=english", jar=guest)
            require(status == 200, "The gallery home page did not respond.")
            return page

        first = save_box("Box fixture", 1, 5, ["52701", "52702"])
        second = save_box("Second fixture", 1, 20, ["52701"])
        page = home()
        german_page = request("/index.php?l=deutsch", jar=guest)[1]
        require("Box fixture" in page and "Box fixture DE" in german_page,
                "The box name was not localized on the English/German home pages.")
        box_a = page.find(f'aria-labelledby="fourcms-gallery-box-{first}"')
        box_b = page.find(f'aria-labelledby="fourcms-gallery-box-{second}"')
        require(0 <= box_a < box_b and "Box fixture" in page and "Second fixture" in page
                and f'href="#fourcms-gallery-box-{first}"' in page and f'href="#fourcms-gallery-box-{second}"' in page,
                "The two boxes are missing, misordered or without jump targets.")
        segment = page[box_a:box_b]
        require("image_id=52701" in segment and "image_id=52703" in segment,
                "The first box did not show its visible images.")
        require("image_id=52702" not in segment and "image_id=52704" not in segment,
                "The first box showed an inactive image or one from a denied category.")

        act("toggle", second)
        page = home()
        require(f'aria-labelledby="fourcms-gallery-box-{second}"' not in page,
                "A disabled box was still rendered.")
        act("toggle", second)

        empty = save_box("Empty fixture", 1, 30, [])
        require(f'aria-labelledby="fourcms-gallery-box-{empty}"' not in home()
                and f'href="#fourcms-gallery-box-{empty}"' not in home(),
                "An empty box kept its section or jump target.")

        for box_id in [first, second, empty]:
            act("delete", box_id)
        require("fourcms-gallery-box-" not in home(), "Deleting the boxes left a rendered section.")
    finally:
        query("DELETE FROM fixture_fourcms_home_boxes;"
              "DELETE FROM fixture_settings WHERE setting_name LIKE 'fourcms_home_boxes'"
              " OR setting_name LIKE 'home_box%';"
              "DELETE FROM fixture_images WHERE image_id IN (52701,52702,52703,52704);"
              "DELETE FROM fixture_categories WHERE cat_id IN (52701,52702,52703);")
    print("Home box manager: create, order, visibility, empty removal and delete passed.")


def check_contact_form(request, query, web, password):
    jar = "/tmp/contact-form.cookies"
    guest = "/tmp/contact-guest.cookies"
    admin = "/tmp/contact-admin.cookies"
    recipient = 52902
    query("INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level,user_showemail,"
          "user_allowemails) SELECT 52901,'Contact Sender','contact-sender@example.invalid',user_password,2,1,1 "
          "FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level,user_showemail,"
          "user_allowemails) SELECT 52902,'Contact Recipient','contact-recipient@example.invalid',user_password,2,1,1 "
          "FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level,user_showemail,"
          "user_allowemails) SELECT 52903,'Contact Locked','contact-locked@example.invalid',user_password,1,1,1 "
          "FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level,user_showemail,"
          "user_allowemails) SELECT 52904,'Contact Admin','contact-admin@example.invalid',user_password,9,1,1 "
          "FROM fixture_users WHERE user_id=1;")
    try:
        def sign_in(jar_path, name):
            token = FormValue("__csrf", request("/login.php?l=english", jar=jar_path)[1]).value
            return request("/login.php?l=english",
                {"user_name": name, "user_password": password, "__csrf": token, "auto_login": "0",
                 "url": "index.php"}, jar=jar_path)

        def mails():
            return execute(["docker", "exec", "-u", "www-data", web, "sh", "-ec",
                            'for mail in /run/fourcms-recovery/mail-*; do '
                            'if [ -f "$mail" ] && grep -qi "^To: contact-recipient@example[.]invalid" "$mail"; '
                            'then printf "%s\n" "$mail"; fi; done']).splitlines()

        def form(jar_path):
            status, profile, _ = request(f"/member.php?action=showprofile&user_id={recipient}&l=english", jar=jar_path)
            link = re.search(r'href="([^"]*action=mailform[^"]*)"', profile)
            require(status == 200 and link, "The profile did not offer the contact entry.")
            route = re.sub(r'^\./', '/', html.unescape(link.group(1)))
            status, page, _ = request(route, jar=jar_path)
            csrf = FormValue("__csrf", page).value
            require(status == 200 and csrf and 'name="subject"' in page and 'name="message"' in page,
                    "The contact form was not reachable through the profile entry.")
            return csrf

        def send(csrf, user_id, subject, message, jar_path=jar):
            return request("/member.php?action=emailuser&l=english",
                {"action": "emailuser", "user_id": str(user_id), "subject": subject,
                 "message": message, "__csrf": csrf}, jar=jar_path)

        status, page, _ = request(f"/member.php?action=mailform&user_id={recipient}&l=english", jar=guest)
        require(status == 200 and "You are not logged in" in page and 'name="subject"' not in page,
                "A guest reached the contact form.")

        status, _, _ = sign_in(guest, "Contact Locked")
        require(status == 200, "The locked member account was not refused at sign-in.")
        status, page, _ = request(f"/member.php?action=mailform&user_id={recipient}&l=english", jar=guest)
        require(status == 200 and 'name="subject"' not in page,
                "The locked member account reached the contact form after sign-in.")

        status, _, _ = sign_in(jar, "Contact Sender")
        require(status in (302, 303), "The contact fixture could not sign in as the sender.")
        csrf = form(jar)
        require(len(mails()) == 0, "The contact fixture started with stale mail.")

        status, page, _ = send(csrf, recipient, "", "")
        require(status == 200 and "Please fill out all fields!" in page and len(mails()) == 0,
                "The empty contact form did not report the exact field notice or sent mail.")

        status, page, _ = send(csrf, recipient, "Fixture\r\nBcc: leak@example.invalid", "Header attempt.")
        require(status == 200 and "An error has occurred" in page and len(mails()) == 0,
                "A contact mail with injected headers was not rejected.")

        status, page, _ = send(csrf, recipient, "Contact fixture",
                               "Synthetic contact message for the isolated harness.")
        require(status == 200 and "The email has been sent" in page and "Contact Recipient" in page,
                "A valid contact mail did not report success or lost the profile return.")
        captured = mails()
        require(len(captured) == 1, "The contact form did not deliver exactly one mail.")
        body = execute(["docker", "exec", web, "cat", captured[-1]])
        require("Synthetic contact message for the isolated harness." in body
                and "contact-recipient@example.invalid" in body,
                "The captured contact mail missed its recipient or body.")

        status, page, _ = send(csrf, 999999, "Contact fixture", "Unknown recipient.")
        require(status == 200 and "No user found!" in page and len(mails()) == 1,
                "An unknown recipient was not rejected with the exact notice or received mail.")

        query(f"UPDATE fixture_users SET user_showemail=0 WHERE user_id={recipient};")
        status, page, _ = send(csrf, recipient, "Contact fixture blocked", "Must not be delivered.")
        require(status == 200 and "No user found!" in page and len(mails()) == 1,
                "A locked recipient was not rejected with the exact notice or received mail.")

        query(f"UPDATE fixture_users SET user_showemail=1 WHERE user_id={recipient};")
        status, _, _ = sign_in(admin, "Contact Admin")
        require(status in (302, 303), "The contact fixture could not sign in as the admin.")
        status, page, _ = send(form(admin), recipient, "Contact fixture admin", "Admin sender message.",
                               jar_path=admin)
        require(status == 200 and "The email has been sent" in page and len(mails()) == 2,
                "An admin sender was not allowed to send exactly one contact mail.")
    finally:
        execute(["docker", "exec", "-u", "www-data", web, "sh", "-ec",
                 'for mail in /run/fourcms-recovery/mail-*; do '
                 'grep -qi "^To: contact-recipient@example[.]invalid" "$mail" && rm -f "$mail"; done; true'])
        query("DELETE FROM fixture_users WHERE user_id IN (52901,52902,52903,52904);")
    print("Contact form: guest and locked account blocked, empty fields rejected, header injection refused, "
          "member and admin delivery with one captured mail each, unknown and locked recipient rejected, "
          "profile return kept.")

def check_sessions(request, web):
    jar = "/tmp/setup-test.cookies"
    legacy = "/tmp/setup-old.cookies"
    status, page, _ = request("/admin/home.php", jar=jar)
    require(status == 200 and 'class="fourcms-acp-sidebar"' in page, "The ACP session was not signed in.")
    execute(["docker", "exec", web, "cp", jar, legacy])
    status, page, _ = request("/logout.php?l=english", jar=jar)
    token = FormValue("__csrf", page).value
    require(status == 200 and "signs you out" in page.lower(), "The logout confirmation page was missing.")
    status, _, location = request("/logout.php?l=english", {"logout": "1", "__csrf": token}, jar=jar, header="location")
    require(status == 303 and "index.php" in location, "The logout did not redirect to the gallery.")
    status, page, _ = request("/admin/home.php", jar=jar)
    require(status == 200 and 'class="fourcms-acp-sidebar"' not in page,
            "The signed-out session still reached the ACP.")
    status, page, _ = request("/admin/home.php", jar=legacy)
    require(status == 200 and 'class="fourcms-acp-sidebar"' not in page,
            "Replaying the pre-logout cookie still reached the ACP.")
    status, page, _ = request("/admin/home.php")
    require(status == 200 and 'class="fourcms-acp-sidebar"' not in page, "The ACP was reachable without a session.")
    print("Session, logout redirect, signed-out access and cookie replay passed.")

def check_maintenance(request, query, database, web):
    jar = "/tmp/setup-test.cookies"
    status, page, _ = request("/admin/fourcms-admin-maintenance.php?l=english", jar=jar)
    require(status == 200 and "Maintenance" in page and "Refresh comment counters" in page
            and "Clear cache" in page and "Rebuild search index" in page
            and "Refresh displays" in page and "Run all due jobs" in page
            and "fourcms_cron_token" not in page,
            "The maintenance page did not list its jobs or exposed the raw settings key.")
    token = query("SELECT setting_value FROM fixture_settings WHERE setting_name='fourcms_cron_token';")
    require(len(token) == 48, "The maintenance page did not store a cron token.")
    require(request("/cron.php?token=" + "0" * 48)[0] == 403,
            "The cron entry accepted a wrong token.")
    query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,"
          "image_media_file,image_active,image_allow_comments,image_comments) "
          "VALUES (52801,52601,'Maintenance fixture','','Maintenance fixture tag','fixture.jpg',1,1,99);"
          "INSERT INTO fixture_comments (image_id,user_id,user_name,comment_headline,comment_text,comment_date) "
          "VALUES (52801,-1,'Feed guest','One','Text',1700000000),(52801,-1,'Feed guest','Two','Text',1700000000);")
    status, body, _ = request("/cron.php?token=" + token)
    require(status == 200 and "comments: ok" in body and "cache: ok" in body
            and "searchindex: ok" in body,
            "The due jobs did not run through the token entry.")
    require(query("SELECT state IS NULL FROM fixture_fourcms_jobs WHERE name='searchindex';") == "1"
            and int(query("SELECT COUNT(*) FROM fixture_wordmatch WHERE image_id = 52801;")) > 0,
            "The search index job did not rebuild the keyword index or left a cursor behind.")
    require(query("SELECT image_comments FROM fixture_images WHERE image_id=52801;") == "2",
            "The comment counter job did not correct the stored count.")
    require(query("SELECT last_status FROM fixture_fourcms_jobs WHERE name='comments';") == "ok"
            and query("SELECT last_duration FROM fixture_fourcms_jobs WHERE name='comments';").isdigit()
            and '"changed":' in query("SELECT last_message FROM fixture_fourcms_jobs WHERE name='comments';"),
            "The job result was not recorded.")
    execute(["docker", "exec", "-u", "www-data", web, "sh", "-ec",
             "echo probe > /var/www/html/cache/maintenance-fixture.html"])
    query("UPDATE fixture_fourcms_jobs SET next_run=NULL WHERE name='cache';")
    status, body, _ = request("/cron.php?token=" + token)
    require(status == 200 and "cache: ok" in body
            and execute(["docker", "exec", web, "sh", "-ec",
                         "test -e /var/www/html/cache/maintenance-fixture.html && echo present || echo gone"]).strip() == "gone",
            "The cache job did not remove a cache file.")
    query("UPDATE fixture_fourcms_jobs SET enabled=0, next_run=NULL WHERE name='comments';")
    status, body, _ = request("/cron.php?token=" + token)
    require(status == 200 and body.strip() == "", "A disabled job still ran.")
    query("UPDATE fixture_fourcms_jobs SET enabled=1, next_run=NULL WHERE name='comments';")
    holder = subprocess.Popen(
        ["docker", "exec", "-i", database, "sh", "-ec",
         'exec mariadb --skip-column-names -u "$MARIADB_USER" --password="$MARIADB_PASSWORD" "$MARIADB_DATABASE"'],
        stdin=subprocess.PIPE, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    holder.stdin.write(b"SELECT GET_LOCK('4cms:jobs',0); SELECT SLEEP(6);\n")
    holder.stdin.flush()
    try:
        for _ in range(10):
            if query("SELECT IS_USED_LOCK('4cms:jobs') IS NOT NULL;") == "1":
                break
            time.sleep(1)
        else:
            detail = holder.communicate(timeout=20)
            raise AssertionError(f"The fixture could not hold the job lock: {holder.returncode} {detail}")
        status, body, _ = request("/cron.php?token=" + token)
        require(status == 200 and "comments: busy" in body, "The job lock did not reject a second run.")
    finally:
        try:
            holder.stdin.close()
        except OSError:
            pass
        holder.wait(timeout=20)
    status, body, _ = request("/cron.php?token=" + token)
    require(status == 200 and "comments: ok" in body, "The job did not resume after the lock was released.")
    query("UPDATE fixture_fourcms_jobs SET next_run=NULL WHERE name='comments';")
    status, page, _ = request("/admin/fourcms-admin-maintenance.php?l=english", jar=jar)
    token_field = FormValue("__csrf", page).value
    status, _, location = request("/admin/fourcms-admin-maintenance.php?l=english",
        {"job_action": "run_due", "__csrf": token_field}, jar=jar, header="location")
    require(status == 303 and "done=run_due" in location
            and query("SELECT next_run > UNIX_TIMESTAMP() FROM fixture_fourcms_jobs WHERE name='comments';") == "1",
            "The run-all action did not execute the due job.")
    status, page, _ = request("/admin/fourcms-admin-maintenance.php?done=run&l=english", jar=jar)
    require(status == 200 and "Job finished." in page, "The ACP page did not confirm a finished job.")
    query("DELETE FROM fixture_comments WHERE image_id=52801;"
          "DELETE FROM fixture_images WHERE image_id=52801;")
    print("Maintenance token, due jobs, counter fix, cache clear, disable, result and lock passed.")

def check_public_rankings(request, query):
    jar = "/tmp/gallery-rankings.cookies"

    def rankings(path):
        status, page, _ = request("/top.php" + path, jar=jar)
        require(status == 200 and page.count('class="fourcms-gallery-header"') == 1
                and page.count('name="search_keywords"') == 1 and 'class="fourcms-ranking-metrics"' in page,
                "Rankings lost the shared gallery header, metric links or single search.")
        return page

    def cards(page):
        return re.findall(r'<li class="fourcms-ranking-card">.*?</li>', page, re.DOTALL)

    def detail_path(card):
        link = re.search(r'class="fourcms-ranking-detail" href="([^"]+)"', card)
        require(link, "A ranking result lost its detail URL.")
        return "/details.php?" + urlsplit(html.unescape(link[1])).query

    def ranking_origin(path, source):
        url = urlsplit(path)
        fields = dict(parse_qsl(url.query))
        fields["from_rank_image"] = str(source)
        return url.path + "?" + urlencode(fields)

    def neighbor_paths(page):
        return {direction: "/details.php?" + urlsplit(html.unescape(href)).query
                for direction, href in re.findall(r'<a class="fourcms-detail-(previous|next)" href="([^"]+)"', page)}

    page = rankings("")
    rows = cards(page)
    require('<h2 id="fourcms-ranking-results" tabindex="-1" aria-describedby="fourcms-ranking-result-context">Views</h2>' in page
            and '<p id="fourcms-ranking-result-context">All albums <span aria-hidden="true">·</span> 2 entries</p>' in page
            and 'aria-describedby="fourcms-ranking-album-hint"' in page
            and 'An album ranking includes only media directly in that album.' in page
            and '<option value="1818">Coastal studies › Empty inlet › Outer bay</option>' in page
            and re.search(r'<form class="fourcms-gallery-browse-form" action="[^"]*top\.php[^"]*#fourcms-ranking-results"', page)
            and re.search(r'href="[^"]*top\.php\?rank=rating[^"]*#fourcms-ranking-results"', page),
            "The ranking should report its displayed count and send metric and category changes to the result heading.")
    require(len(rows) == 2 and "Tidal flats" in rows[0] and "Harbour &amp; light" in rows[1]
            and 'thumbnails/1811/harbour.png' in rows[0] and 'categories.php?cat_id=1811' in rows[0]
            and 'details.php?image_id=1813' in rows[0] and 'Restricted fixture image' not in page
            and 'private.png' not in page and 'Hidden inlet' not in page and 'Behind closed inlet' not in page,
            "Global rankings lost ordering, thumbnails, links or visibility filtering.")
    for category in (1812, 1814, 1815, 1817, 999999):
        empty = rankings(f"?cat_id={category}")
        scope = re.search(r'<p class="fourcms-ranking-scope">.*?</p>', empty, re.S)
        reset = re.search(r'href="([^"]+)"', scope[0]) if scope else None
        reset_params = parse_qs(urlsplit(html.unescape(reset[1])).query) if reset else {}
        require(not cards(empty) and "No images are available for this selection." in empty
                and 'aria-describedby="fourcms-ranking-result-context fourcms-ranking-empty"' in empty
                and f'value="{category}" selected' in empty
                and reset_params.get("rank") == ["hits"] and "cat_id" not in reset_params
                and urlsplit(html.unescape(reset[1])).fragment == "fourcms-ranking-results"
                and 'Hidden inlet' not in empty
                and 'Behind closed inlet' not in empty and 'Restricted fixture image' not in empty,
                "An empty or unavailable ranking scope widened to all images or disclosed a hidden category.")

    query("UPDATE fixture_images SET cat_id=1818 WHERE image_id=1813;")
    try:
        parent = rankings("?rank=hits&cat_id=1811")
        child = rankings("?rank=hits&cat_id=1818")
        child_path = 'Coastal studies › Empty inlet › Outer bay'
        require(len(cards(parent)) == 1 and 'Harbour &amp; light' in cards(parent)[0]
                and len(cards(child)) == 1 and 'Tidal flats' in cards(child)[0]
                and f'<option value="1818" selected>{child_path}</option>' in child
                and f'<p id="fourcms-ranking-result-context">{child_path} <span aria-hidden="true">·</span> 1 entry</p>' in child,
                "The full path did not identify an exact-album ranking independently of its parent.")
        mixed = cards(rankings("?rank=hits"))
        parent_line = '<small class="fourcms-card-album-parents"> Coastal studies › Empty inlet</small>'
        require(len(mixed) == 2 and 'Tidal flats' in mixed[0] and parent_line in mixed[0]
                and 'Harbour &amp; light' in mixed[1] and 'fourcms-card-album-parents' not in mixed[1],
                "A ranked card lost its visible ancestor context or carried it to a root album.")
        query("UPDATE fixture_categories SET cat_name='0' WHERE cat_id=1811;"
              "UPDATE fixture_images SET cat_id=1814 WHERE image_id=1813;")
        status, numeric_search, _ = request("/search.php?show_result=1&cat_id=1814", jar=jar)
        numeric_line = '<small class="fourcms-card-album-parents"> 0</small>'
        require(status == 200 and numeric_line in numeric_search and numeric_line in rankings("?cat_id=1814"),
                "A parent album named zero was treated as absent from a media card.")
    finally:
        query("UPDATE fixture_categories SET cat_name='Coastal studies' WHERE cat_id=1811;"
              "UPDATE fixture_images SET cat_id=1811 WHERE image_id=1813;")

    # Keep synthetic scores separate from the gallery fixtures used by the remaining workflows.
    records = []
    for i in range(12):
        records.append(f"({1910+i},1814,1,'Rank fixture','','',{int(i != 11)},'rank.png','',1700000000,"
                       f"{i},{5 if i == 1 else 1},{20 if i == 2 else 1},{30 if i == 3 else 0})")
    query("INSERT INTO fixture_images (image_id,cat_id,user_id,image_name,image_description,image_keywords,"
          "image_active,image_media_file,image_thumb_file,image_date,image_hits,image_rating,image_votes,image_downloads)"
          " VALUES " + ",".join(records) + ";")
    try:
        for metric, first in (("hits", 1920), ("rating", 1911), ("votes", 1912), ("downloads", 1913)):
            page = rankings(f"?rank={metric}&cat_id=1814&l=spanish")
            rows = cards(page)
            scope = re.search(r'<p class="fourcms-ranking-scope">.*?</p>', page, re.S)
            require(scope and f'top.php?rank={metric}' in scope[0] and 'cat_id=' not in scope[0]
                    and 'Todos los álbumes' in scope[0], "Clearing a ranking album lost the chosen metric.")
            require(len(rows) == 10 and f'image_id={first}' in rows[0] and 'image_id=1921' not in page
                    and 'member.php?action=showprofile&amp;user_id=1' in rows[0]
                    and 'fixtureadmin' in rows[0] and 'Empty inlet' in rows[0] and 'Tidal flats' not in page
                    and f'name="rank" value="{metric}"' in page and 'name="l" value="spanish"' in page
                    and re.search(rf'rank={metric}&amp;cat_id=1814[^"]*l=spanish#fourcms-ranking-results" aria-current="page"', page)
                    and '<p id="fourcms-ranking-result-context">Coastal studies › Empty inlet <span aria-hidden="true">·</span> 10 resultados</p>' in page,
                    f"The {metric} ranking lost scope, locale, attribution, order, active status or its ten-item limit.")
            if metric in ("rating", "votes"):
                require('image_id=1910' in rows[1] and '<dt>Votos</dt>' in rows[0] and '<dt>Puntuación</dt>' in rows[0],
                        "Rating and vote rankings lost tie order or their complementary metric.")
            else:
                require('<dt>Puntuación</dt><dd>1.00 / 5</dd>' in rows[0]
                        and all(card.count('<dt>Puntuación</dt>') == 1 for card in rows),
                        f"The {metric} ranking lost the comparable rating alongside its primary metric.")
            paths = [detail_path(row) for row in rows]
            status, detail, _ = request(paths[0], jar=jar)
            back = re.search(r'class="fourcms-detail-ranking-return" href="([^"]+)"', detail)
            require(status == 200 and back and 'Volver a la clasificación' in detail,
                    "The detail page lost its localized ranking return link.")
            destination = urlsplit(html.unescape(back[1]))
            params = parse_qs(destination.query)
            require(destination.path.endswith('/top.php') and params.get('rank') == [metric]
                    and params.get('cat_id') == ['1814'] and params.get('l') == ['spanish']
                    and params.get('return_image') == [str(first)] and destination.fragment == 'fourcms-ranking-return',
                    "The ranking return link lost its metric, album, locale or card.")
            returned = rankings("?" + destination.query)
            require(returned.count('id="fourcms-ranking-return"') == 1
                    and f'id="fourcms-ranking-return"' in cards(returned)[0],
                    "The ranking return did not target the card with the original ID.")
            require(neighbor_paths(detail) == {"next": ranking_origin(paths[1], first)},
                    f"The first ranked detail did not open the next {metric} result.")
            status, neighbor, _ = request(ranking_origin(paths[1], first), jar=jar)
            require(status == 200 and neighbor_paths(neighbor) == {"previous": paths[0], "next": ranking_origin(paths[2], first)}
                    and re.search(r'class="fourcms-detail-ranking-return" href="' + re.escape(back[1]) + '"', neighbor),
                    f"Navigation did not follow both {metric} neighbors or keep the ranking return.")
            last_image = parse_qs(urlsplit(paths[-1]).query)["image_id"][0]
            status, last_detail, _ = request(paths[-1], jar=jar)
            require(status == 200 and neighbor_paths(last_detail) == {"previous": ranking_origin(paths[-2], last_image)},
                    f"The last {metric} result continued beyond the ranking window.")
        original_downloads = int(query("SELECT image_downloads FROM fixture_images WHERE image_id=1811;"))
        query("UPDATE fixture_images SET image_downloads=25 WHERE image_id=1811;")
        try:
            global_paths = [detail_path(row) for row in cards(rankings("?rank=downloads"))]
            require("image_id=1913&" in global_paths[0] and "image_id=1811&" in global_paths[1],
                    "The global ranking fixture did not put neighbors in different albums.")
            status, global_start, _ = request(global_paths[0], jar=jar)
            require(status == 200 and neighbor_paths(global_start) == {"next": ranking_origin(global_paths[1], 1913)},
                    "Global ranking navigation stopped at the album boundary.")
        finally:
            query(f"UPDATE fixture_images SET image_downloads={original_downloads} WHERE image_id=1811;")
        query("UPDATE fixture_images SET image_rating=8,image_hits=20 WHERE image_id=1911;"
              "UPDATE fixture_images SET image_rating=-1,image_hits=21 WHERE image_id=1912;"
              "UPDATE fixture_images SET image_rating=4,image_votes=0,image_hits=22 WHERE image_id=1910;")
        comparable = cards(rankings("?rank=rating&cat_id=1814&l=spanish"))
        require(len(comparable) == 8 and '<dd>1.00 / 5</dd>' in comparable[0]
                and all(not any(f"image_id={image_id}" in card for image_id in (1910, 1911, 1912))
                        for card in comparable),
                "The rating ranking included a score outside the scale or without votes.")
        missing = rankings("?rank=rating&cat_id=1814&l=spanish&return_image=1911")
        require(missing.count('id="fourcms-ranking-return"') == 1
                and 'aria-describedby="fourcms-ranking-return-message"' in missing
                and 'Esta imagen ya no está en esta clasificación.' in missing,
                "The ranking return did not explain a previously ranked item dropping out.")
        invalid_return = rankings("?rank=rating&cat_id=1814&return_image%5B%5D=1911")
        require('id="fourcms-ranking-return"' not in invalid_return,
                "The ranking return accepted an array as an image ID.")
        vote_rows = cards(rankings("?rank=votes&cat_id=1814&l=spanish"))
        require('image_id=1912' in vote_rows[0] and 'Valoración no disponible' in vote_rows[0]
                and '<dd>20</dd>' in vote_rows[0],
                "The votes ranking lost a real vote count or rendered an out-of-scale average.")
        for metric in ("hits", "downloads"):
            query_rows = cards(rankings(f"?rank={metric}&cat_id=1814&l=spanish"))
            unchecked = {int(link[1]): card for card in query_rows
                         if (link := re.search(r'image_id=(191[012])(?:[&"])', card))}
            require(set(unchecked) == {1910, 1911, 1912}
                    and any('<dt>Puntuación</dt>' in card for card in query_rows)
                    and all('<dt>Puntuación</dt>' not in card for card in unchecked.values()),
                    f"The {metric} ranking displayed an unrated or incompatible average.")
        unavailable = rankings("?rank=rating&cat_id=1811&l=spanish")
        require(cards(unavailable), "The album's known comparable ratings were no longer ranked.")
        query("UPDATE fixture_images SET image_rating=8 WHERE cat_id=1814 AND image_votes > 0;")
        unavailable = rankings("?rank=rating&cat_id=1814&l=spanish")
        require(not cards(unavailable) and 'No hay valoraciones comparables para esta selección.' in unavailable,
                "A visible ranking scope without comparable scores did not explain its empty state.")
        for invalid in ("from_rank=unknown", "from_rank=hits&from_rank_category%5B%5D=1814",
                        "from_rank=hits&from_rank_category=2147483647"):
            status, detail, _ = request("/details.php?image_id=1910&" + invalid, jar=jar)
            require(status == 200 and 'class="fourcms-detail-ranking-return"' not in detail,
                    "The detail page showed a ranking return link for invalid context.")
        status, global_detail, _ = request("/details.php?image_id=1910&from_rank=rating", jar=jar)
        global_return = re.search(r'class="fourcms-detail-ranking-return" href="([^"]+)"', global_detail)
        require(status == 200 and global_return and "rank=rating" in global_return[1] and "cat_id=" not in global_return[1],
                "The global ranking return incorrectly selected an album.")
        require(not neighbor_paths(global_detail),
                "A media item outside the comparable ranking acquired unrelated neighbors.")
        query("UPDATE fixture_categories SET auth_viewimage=9 WHERE cat_id=1814;")
        require(not cards(rankings("?rank=downloads&cat_id=1814&l=spanish"))
                and 'Rank fixture' not in rankings(""),
                "Rankings reused stale image permissions after access changed.")
        restricted = rankings("?rank=downloads&return_image=1911")
        require(restricted.count('id="fourcms-ranking-return"') == 1
                and 'This image is no longer in these rankings.' in restricted and 'Rank fixture' not in restricted,
                "A ranked-image return disclosed an entry after its viewing permission changed.")
        status, other_detail, _ = request("/details.php?image_id=1811&from_rank=hits&from_rank_category=1814", jar=jar)
        require(status == 200 and 'class="fourcms-detail-ranking-return"' not in other_detail,
                "The detail page offered a return to a ranking the reader could no longer browse.")
        query("UPDATE fixture_categories SET cat_parent_id=999999,auth_viewimage=0 WHERE cat_id=1814;")
        status, detached, _ = request("/details.php?image_id=1811&from_rank=hits&from_rank_category=1814", jar=jar)
        require(status == 200 and 'class="fourcms-detail-ranking-return"' not in detached,
                "The detail page offered a ranking return to an album outside the rooted hierarchy.")
    finally:
        query("DELETE FROM fixture_images WHERE image_id BETWEEN 1910 AND 1921 AND cat_id=1814;"
              " UPDATE fixture_categories SET cat_parent_id=1811,auth_viewimage=0 WHERE cat_id=1814;")


def gallery_trail(page):
    trail = re.search(r'<nav class="fourcms-gallery-trail" aria-label="[^"]+">\s*<ol role="list">(.*?)</ol>\s*</nav>', page, re.S)
    require(trail, "The page did not provide a named, ordered breadcrumb.")
    current = re.search(r'<li><span aria-current="page">([^<]+)</span></li>\s*$', trail[1])
    require(current and trail[1].count('aria-current="page"') == 1, "The breadcrumb did not mark its final item as current.")
    links = [(html.unescape(label), html.unescape(href))
             for href, label in re.findall(r'<li><a href="([^"]+)">([^<]+)</a></li>', trail[1])]
    require(links and urlsplit(links[0][1]).path.endswith('/index.php'), "The breadcrumb did not start at the gallery home.")
    return links, html.unescape(current[1])


def check_public_breadcrumbs(request, query):
    jar = "/tmp/public-gallery-breadcrumbs.cookies"
    separator = query("SELECT HEX(setting_value) FROM fixture_settings WHERE setting_name='category_separator';")
    query("UPDATE fixture_settings SET setting_value=' [fixture-separator] ' WHERE setting_name='category_separator';")
    try:
        require('fourcms-gallery-trail' not in request("/", jar=jar)[1], "The home page rendered a redundant breadcrumb.")
        cases = [
            ("/details.php?image_id=1811&page=2", ["Coastal studies"], "Harbour & light", "Breadcrumb"),
            ("/details.php?image_id=1811&from_rank=hits&from_rank_category=1818", ["Coastal studies"], "Harbour & light", "Breadcrumb"),
            ("/details.php?image_id=1811&from_rank=hits&from_rank_category=1811", ["Coastal studies", "Top images"], "Harbour & light", "Breadcrumb"),
            ("/top.php?rank=hits&cat_id=1818", ["Coastal studies", "Empty inlet", "Outer bay"], "Top images", "Breadcrumb"),
            ("/top.php?rank=hits&cat_id=1817", [], "Top images", "Breadcrumb"),
            ("/search.php", [], "Search", "Breadcrumb"),
            ("/lightbox.php", [], "Lightbox", "Breadcrumb"),
            ("/member.php?action=lostpassword", [], "Forgot password", "Breadcrumb"),
            ("/member.php?action=mailform&user_id=999999", [], "Error", "Breadcrumb"),
            ("/categories.php?cat_id=1818&l=deutsch", ["Coastal studies", "Empty inlet"], "Outer bay", "Navigationspfad"),
        ]
        for route, expected, title, label in cases:
            if label == "Breadcrumb":
                route += ("&" if "?" in route else "?") + "l=english"
            status, body, _ = request(route, jar=jar)
            require(status == 200 and '[fixture-separator]' not in body
                    and f'class="fourcms-gallery-trail" aria-label="{label}"' in body,
                    f"The breadcrumb for {route} used the stored separator or lost its language.")
            links, current = gallery_trail(body)
            require([name for name, _ in links[1:]] == expected and current == title,
                    f"The breadcrumb for {route} did not reflect the visible hierarchy and current page.")
            if "page=2" in route:
                require(parse_qs(urlsplit(links[-1][1]).query).get("page") == ["2"],
                        "The album breadcrumb lost the originating page.")
        leaf = request("/categories.php?cat_id=1818&l=english", jar=jar)[1]
        album_links = dict(gallery_trail(leaf)[0])
        target_id = "fourcms-subalbum-return"
        for parent, parent_id, child, child_id in [
            ("Coastal studies", "1811", "Empty inlet", "1814"),
            ("Empty inlet", "1814", "Outer bay", "1818"),
        ]:
            target = urlsplit(album_links[parent])
            params = parse_qs(target.query)
            require(params.get("cat_id") == [parent_id] and params.get("return_album") == [child_id]
                    and target.fragment == target_id, f"The return link did not target {child} in {parent}.")
            status, body, _ = request(urljoin("/", target.path) + "?" + target.query, jar=jar)
            marker = f'id="{target_id}" tabindex="-1" aria-label="{child}"'
            require(status == 200 and body.count(f'id="{target_id}"') == 1 and marker in body,
                    f"The return marker was missing or duplicated for {child}.")
        for invalid_child in ["1815", "1818", "999999"]:
            status, body, _ = request(f"/categories.php?cat_id=1811&return_album={invalid_child}", jar=jar)
            require(status == 200 and f'id="{target_id}" tabindex="-1"' in body
                    and "This subalbum is no longer available here." in body and "Hidden inlet" not in body,
                    "An inaccessible or unrelated album lacked generic return feedback.")
        for suffix in ["", "&return_album%5B%5D=1814"]:
            body = request("/categories.php?cat_id=1811" + suffix, jar=jar)[1]
            require(f'id="{target_id}"' not in body, "A normal album visit unexpectedly used the return marker.")
    finally:
        query("UPDATE fixture_settings SET setting_value=UNHEX('" + separator + "') WHERE setting_name='category_separator';")


def public_rating_destination(request, route, fields, jar):
    status, response, location = request(route, {"action": "rateimage", **fields}, jar=jar, header="location")
    require(status == 303 and not response.strip(), f"The rating did not return a clean redirect (HTTP {status}).")
    target = urlsplit(urljoin(route, location))
    require(target.path == "/details.php" and target.fragment == "fourcms-gallery-rating"
            and re.fullmatch(r"[a-f0-9]{24}", parse_qs(target.query).get("rating_receipt", [""])[0]),
            "The rating response lost its detail and feedback target.")
    return target.path + "?" + target.query


def post_public_rating(request, route, fields, jar):
    destination = public_rating_destination(request, route, fields, jar)
    status, body, _ = request(destination, jar=jar)
    require(status == 200 and '<section class="fourcms-detail-rating" id="fourcms-gallery-rating"' in body,
            "The receipt did not render inside the rating section.")
    return destination, body


def preview_rating(page, image_id):
    cards = re.findall(r'<article class="fourcms-gallery-image-card">.*?</article>', page, re.S)
    for card in cards:
        if re.search(rf'details\.php\?image_id={image_id}(?:[&"])', card):
            return re.search(r'class="fourcms-gallery-preview-rating">.*?</span>\s*'
                             r'<span class="sr-only">[^<]+</span>(-?\d+(?:\.\d+)?)', card, re.S)
    raise AssertionError(f"Expected a thumbnail card for fixture image {image_id}.")


def resize_public_search(request, route, markup, jar, size, locale):
    form = re.search(r'<form [^>]*name="perpagebox"[^>]*>.*?</form>', markup, re.S)
    require(form, "The search did not provide its size form.")
    token = FormValue("__csrf", form[0]).value
    reference = FormValue("from_search_ref", form[0]).value
    require(token and reference, "The search size form did not identify its result set.")
    status, _, location = request(route, {
        "setperpage": str(size), "show_result": "1", "from_search_ref": reference, "__csrf": token,
    }, jar=jar, header="location")
    updated = urlsplit(location)
    require(status == 303 and updated.path == "/search.php" and updated.fragment == "fourcms-search-options"
            and parse_qs(updated.query) == {
                "show_result": ["1"], "from_search_size": [str(size)], "from_search_ref": [reference], "l": [locale],
            }, "Applying a page size did not open the corresponding search address.")
    status, page, _ = request(updated.path + "?" + updated.query, jar=jar)
    require(status == 200 and 'id="fourcms-search-options" tabindex="-1"' in page,
            "The resized search did not present its focusable controls.")
    return page


def check_public_search(request, query):
    jar = "/tmp/public-gallery-search.cookies"
    suggestions = "/search.php?action=imagesuggestions"
    status, body, headers = request(suggestions + "&q=Harbour&l=spanish", jar=jar)
    matches = json.loads(body)
    require(status == 200 and "no-store" in headers.lower()
            and len(matches) == 1 and matches[0]["title"] == "Harbour & light"
            and matches[0]["album"] == "Coastal studies" and "image_id=1811" in matches[0]["url"]
            and matches[0]["preview"].endswith("/1811/harbour.png"),
            "The public image prefix lookup lost its safe title, category, detail link or thumbnail.")
    for prefix in ("Restricted fixture", "Ha%", "H", "Not a fixture title"):
        status, body, _ = request(suggestions + "&" + urlencode({"q": prefix}), jar=jar)
        require(status == 200 and json.loads(body) == [], "The image lookup exposed a restricted or nonliteral match.")
    query("UPDATE fixture_images SET image_active=0 WHERE image_id=1811;")
    try:
        status, body, _ = request(suggestions + "&q=Harbour", jar=jar)
        require(status == 200 and json.loads(body) == [], "The image lookup exposed an inactive record.")
    finally:
        query("UPDATE fixture_images SET image_active=1 WHERE image_id=1811;")
    original_cells = query("SELECT setting_value FROM fixture_settings WHERE setting_name='image_cells';")
    query("UPDATE fixture_settings SET setting_value='1' WHERE setting_name='image_cells';"
          " INSERT INTO fixture_wordlist (word_id, word_text) VALUES (1811,'coastalquery'),(1813,'shorequery');"
          " INSERT INTO fixture_wordmatch (image_id,word_id,name_match,keys_match) VALUES"
          " (1811,1811,1,0),(1812,1811,1,0),(1813,1811,0,1),(1811,1813,1,0);")
    try:
        route = "/search.php?l=spanish"
        status, form, _ = request(route, jar=jar)
        search_form = re.search(r'<form class="fourcms-search-form"[^>]*>.*?</form>', form, re.DOTALL)
        require(status == 200 and search_form
                and all(f'name="{field}"' in search_form[0] for field in
                        ("search_keywords", "search_user", "search_new_images", "search_terms", "cat_id", "search_fields"))
                and 'for="fourcms-search-keywords"' in search_form[0]
                and 'for="fourcms-search-album">Álbum' in search_form[0]
                and 'aria-describedby="fourcms-search-album-hint"' in search_form[0]
                and '<option value="0">Todos los álbumes</option>' in search_form[0]
                and '<option value="1818">Coastal studies › Empty inlet › Outer bay</option>' in search_form[0]
                and 'Hidden inlet' not in search_form[0] and 'Behind closed inlet' not in search_form[0]
                and 'name="show_result" value="1"' in search_form[0]
                and re.search(r'action="[^"]*search[.]php[^"]*#fourcms-search-options"', search_form[0])
                and re.search(r'<form [^>]+action="[^"]*search[.]php[^"]*#fourcms-search-options" '
                              r'class="fourcms-gallery-search"', form)
                and re.search(r'href="[^"]*search[.]php[^"]*#fourcms-search-keywords"', form),
                "The gallery search form did not preserve its existing controls and labels.")
        token = FormValue("__csrf", search_form[0]).value
        require(token, "The gallery search form did not have a CSRF token.")

        recovery_jar = "/tmp/public-gallery-search-recovery.cookies"
        status, empty, _ = request("/search.php?show_result=1", jar=recovery_jar)
        require(status == 200 and 'data-search-outcome="empty"' in empty and "Choose search criteria" in empty
                and '<details class="fourcms-search-refine" open>' in empty
                and empty.count('<form class="fourcms-search-form"') == 1 and 'name="setperpage"' not in empty,
                "The empty search did not explain how to choose filters.")
        status, blocked, _ = request("/search.php?show_result=1&cat_id=1815", jar=recovery_jar)
        require(status == 200 and 'data-search-outcome="category"' in blocked and "Album unavailable" in blocked
                and "Hidden inlet" not in blocked and 'fourcms-gallery-grid' not in blocked,
                "An unavailable album leaked its name or showed unrelated results.")
        status, nested, _ = request("/search.php?show_result=1&cat_id=1818", jar=recovery_jar)
        path = 'Coastal studies › Empty inlet › Outer bay'
        require(status == 200 and 'data-search-outcome="no-matches"' in nested
                and f'<option value="1818" selected>{path}</option>' in nested
                and f'<span>Album: {path}</span>' in nested,
                "The empty nested album search lost its selected path.")
        status, reopened, _ = request("/search.php?show_result=1", jar=recovery_jar)
        require(status == 200 and 'data-search-outcome="no-matches"' in reopened
                and f'<option value="1818" selected>{path}</option>' in reopened,
                "Returning to the search lost the selected nested album.")
        status, unmatched, _ = request("/search.php?search_keywords=fixture-nonmatching-term", jar=recovery_jar)
        require(status == 200 and 'data-search-outcome="no-matches"' in unmatched
                and '<details class="fourcms-search-refine" open>' in unmatched
                and '“fixture-nonmatching-term”' in unmatched and 'value="fixture-nonmatching-term"' in unmatched
                and 'aria-describedby="fourcms-search-outcome-title fourcms-search-outcome-help"' in unmatched
                and 'id="fourcms-search-outcome-help"' in unmatched
                and 'fourcms-search-random' not in unmatched and 'class="fourcms-search-reset"' in unmatched,
                "A search without matches lost its criteria or suggested unrelated content.")

        status, results, _ = request(route, {
            "search_keywords": "coastalquery", "search_terms": "any", "search_fields": "all",
            "show_result": "1", "__csrf": token,
        }, jar=jar)
        require(status == 200 and '<h1 id="fourcms-search-heading">Resultados de búsqueda</h1>' in results
                and 'class="fourcms-gallery-grid"' in results and "Harbour &amp; light" in results
                and "Tidal flats" in results and "Restricted fixture image" not in results
                and '<details class="fourcms-search-refine">' in results
                and '<span class="fourcms-search-criteria">“coastalquery”</span>' in results
                and 'name="search_keywords" value="coastalquery"' in results,
                "Keyword results did not preserve the visible catalogue, permissions or inline filters.")
        login_entry = re.search(r'class="fourcms-nav-login" href="([^"]+)"', results)
        require(login_entry, "The search results did not show a gallery login link.")
        login_query = parse_qs(urlsplit(html.unescape(login_entry[1])).query)
        login_return = urlsplit(login_query.get("url", [""])[0])
        return_params = parse_qs(login_return.query)
        require(login_return.path == "search.php" and return_params.get("show_result") == ["1"]
                and re.fullmatch(r"[a-f0-9]{24}", return_params.get("from_search_ref", [""])[0])
                and "coastalquery" not in login_return.query,
                "The login link lost the POST-based search or embedded the private query text.")
        rated = preview_rating(results, 1811)
        require(rated and float(rated[1]) == 5,
                "The search did not show the current rating on the correct thumbnail.")
        require(results.index('name="perpagebox"') < results.index('class="fourcms-gallery-grid"')
                < results.index('class="fourcms-gallery-account-disclosure"'),
                "Search controls must precede the grid and secondary account tools must follow it.")
        sizes = re.search(r'<form [^>]*name="perpagebox"[^>]*>.*?</form>', results, re.DOTALL)
        size_token = FormValue("__csrf", sizes[0]).value if sizes else None
        require(size_token, "The search page-size form did not have a CSRF token.")
        first = resize_public_search(request, route, results, jar, 1, "spanish")
        require('aria-current="page">1' in first and 'amp;l=spanish&amp;page=2#fourcms-search-options" rel="next"' in first
                and 'aria-describedby="fourcms-search-page-summary"' in first and 'id="fourcms-search-page-summary"' in first,
                "Search pagination did not preserve the session criteria or language.")
        status, second, _ = request(route + "&show_result=1&page=2", jar=jar)
        tiles = re.search(r'<ul class="fourcms-gallery-grid"[^>]*>(.*?)</ul>', second, re.DOTALL)
        require(status == 200 and 'aria-current="page">2' in second and tiles
                and "Tidal flats" in tiles[1] and "Harbour" not in tiles[1],
                "The second search page did not return the correct result.")
        detail_link = re.search(r'class="fourcms-gallery-image-frame">\s*<a href="([^"]*details\.php\?image_id=1813[^"]*)"', tiles[1])
        require(detail_link, "The thumbnail did not link back to its search result context.")
        detail_url = urlsplit(html.unescape(detail_link[1]))
        detail_params = parse_qs(detail_url.query)
        reference = detail_params.get("from_search_ref")
        require(detail_params.get("from_search_page") == ["2"] and detail_params.get("from_search_size") == ["1"]
                and detail_params.get("mode") == ["search"] and reference
                and detail_params.get("from_search_image") == ["1813"],
                "The detail link did not identify its result page and size.")
        page_two = route + "&show_result=1&from_search_size=1&from_search_ref=" + reference[0] + "&page=2"
        alternate_page = resize_public_search(request, page_two, second, jar, 2, "spanish")
        require('name="setperpage"' in alternate_page and 'value="2" selected="selected"' in alternate_page,
                "The second tab did not switch the session page size.")
        status, image, _ = request("/details.php?" + detail_url.query, jar=jar)
        results_return = re.search(r'class="fourcms-detail-search-return" href="([^"]+)"', image)
        previous = re.search(r'class="fourcms-detail-previous" href="([^"]+)"', image)
        vote_form = re.search(r'<form class="fourcms-gallery-vote"[^>]*action="([^"]+)"[^>]*>.*?</form>', image, re.S)
        require(status == 200 and 'class="fourcms-detail-previous"' in image and "Harbour &amp; light" in image
                and "Restricted fixture image" not in image and "Volver a los resultados de búsqueda" in image
                and results_return and vote_form and 'from_search_page=2' in vote_form[1]
                and previous and 'from_search_page=2' in previous[1] and 'from_search_size=1' in previous[1]
                and 'from_search_image=1813' in previous[1],
                "Image-detail navigation did not follow the authorized search results.")
        return_url = urlsplit(html.unescape(results_return[1]))
        trail_links, trail_current = gallery_trail(image)
        require(trail_current == "Tidal flats" and trail_links[-1] == ("Resultados de búsqueda", html.unescape(results_return[1])),
                "The detail breadcrumb did not preserve the localized search result return.")
        return_params = parse_qs(return_url.query)
        require(return_params.get("page") == ["2"] and return_params.get("l") == ["spanish"]
                and return_params.get("from_search_ref") == reference and return_params.get("from_search_size") == ["1"]
                and return_params.get("return_image") == ["1813"] and return_url.fragment == "fourcms-search-return",
                "The return link followed the last tab's page size instead of the original result page.")
        status, returned, _ = request("/search.php?" + return_url.query, jar=jar)
        previous_page = re.search(r'href="([^"]+)" rel="prev"', returned)
        require(status == 200 and 'aria-current="page">2' in returned and '“coastalquery”' in returned
                and 'value="1" selected="selected"' in returned and previous_page
                and 'from_search_ref=' in previous_page[1] and 'from_search_size=1' in previous_page[1]
                and returned.count('id="fourcms-search-return"') == 1
                and '<li id="fourcms-search-return" tabindex="-1" aria-label="Tidal flats">' in returned,
                "Returning from the detail page lost the result page or accepted keywords.")
        origin_neighbor = urlsplit(html.unescape(previous[1]))
        status, adjacent, _ = request("/details.php?" + origin_neighbor.query, jar=jar)
        neighbor_return = re.search(r'class="fourcms-detail-search-return" href="([^"]+)"', adjacent)
        require(status == 200 and neighbor_return and neighbor_return[1] == results_return[1],
                "Browsing to a neighbor changed the card that opened the details.")
        literal_title = 'Tidal "flats" & {header} {footer} {name}'
        query("UPDATE fixture_images SET image_name=UNHEX('" + literal_title.encode().hex() + "') WHERE image_id=1813;")
        try:
            status, literal, _ = request("/search.php?" + return_url.query, jar=jar)
            label = re.search(r'<li id="fourcms-search-return" tabindex="-1" aria-label="([^"]+)"', literal)
            require(status == 200 and label and html.unescape(label[1]) == literal_title,
                    "The search card's accessible name lost quotes or literal template braces.")
        finally:
            query("UPDATE fixture_images SET image_name='Tidal flats' WHERE image_id=1813;")
        query("UPDATE fixture_images SET image_active=0 WHERE image_id=1813;")
        try:
            missing_status, missing_detail, cache = request('/details.php?' + detail_url.query, jar=jar, header='cache-control')
            missing_link = re.search(r'class="fourcms-account-button fourcms-account-primary" href="([^"]+)"', missing_detail)
            require(missing_status == 404 and 'no-store' in cache and missing_link and missing_link[1] == results_return[1]
                    and '<h1 id="fourcms-detail-title" tabindex="-1">Archivo no disponible</h1>' in missing_detail
                    and 'Tidal flats' not in missing_detail,
                    "An unavailable search image lost its original result return or exposed its title.")
            download_status, missing_download, _ = request('/download.php?' + detail_url.query, jar=jar)
            require(download_status == 404 and 'Descarga no disponible' in missing_download
                    and f'href="{results_return[1]}">Volver a los resultados de búsqueda</a>' in missing_download
                    and 'Tidal flats' not in missing_download,
                    "An unavailable download from search lost its result return or exposed its title.")
            status, unavailable, _ = request("/search.php?" + return_url.query, jar=jar)
            require(status == 200 and unavailable.count('id="fourcms-search-return"') == 1
                    and '<header class="fourcms-search-intro" id="fourcms-search-return"' in unavailable
                    and 'aria-describedby="fourcms-search-return-message"' in unavailable
                    and 'El medio que abriste ya no está en esta página de resultados.' in unavailable
                    and 'Tidal flats' not in unavailable,
                    "An unpublished result did not leave a localized, focusable explanation.")
        finally:
            query("UPDATE fixture_images SET image_active=1 WHERE image_id=1813;")
        status, invalid_return, _ = request(page_two + "&return_image%5B%5D=1813", jar=jar)
        require(status == 200 and 'id="fourcms-search-return-message"' not in invalid_return
                and '<li id="fourcms-search-return"' not in invalid_return,
                "Invalid return input changed the search results or selected a card.")
        vote_url = urlsplit(html.unescape(vote_form[1]))
        _, voted = post_public_rating(request, "/details.php?" + vote_url.query, {
            "id": "1813", "rating": "4", "__csrf": FormValue("__csrf", vote_form[0]).value,
        }, jar)
        require('Volver a los resultados de búsqueda' in voted and 'Has dado 4 de 5 puntos.' in voted
                and query("SELECT image_votes FROM fixture_images WHERE image_id=1813;") == "2",
                "Submitting a vote did not preserve the search origin.")
        rejected_status, _, _ = request(route, {
            "search_keywords": "shouldnotpersist", "show_result": "1", "__csrf": "invalid",
        }, jar=jar)
        require(rejected_status < 500, "The search did not handle a rejected POST.")

        status, edited, _ = request(route + "&edit_search=1", jar=jar)
        require(status == 200 and 'value="coastalquery"' in edited and '<option value="all" selected>' in edited
                and "shouldnotpersist" not in edited,
                "Editing the search did not restore the accepted inputs after a rejected POST.")
        _, combined, _ = request(route, {
            "search_keywords": "coastalquery", "search_user": "fixtureadmin", "cat_id": "1811",
            "show_result": "1", "__csrf": token,
        }, jar=jar)
        require('class="fourcms-gallery-grid"' in combined and 'class="fourcms-search-pagination"' not in combined,
                "A combined category, keyword and user search did not narrow the result set.")
        status, expired_detail, _ = request("/details.php?" + detail_url.query, jar=jar)
        require(status == 200 and 'class="fourcms-detail-search-return"' not in expired_detail,
                "An older detail link claimed to belong to a replacement search.")
        status, expired_missing, _ = request('/details.php?' + detail_url.query.replace('image_id=1813', 'image_id=4294967295'), jar=jar)
        require(status == 404 and 'search_expired=1&amp;l=spanish#fourcms-search-options' in expired_missing
                and 'Volver a la búsqueda' in expired_missing,
                "A missing image from an expired search linked to another search's results.")
        status, _, location = request("/search.php?" + return_url.query, jar=jar, header="location")
        expired = urlsplit(location)
        require(status == 302 and parse_qs(expired.query).get("search_expired") == ["1"],
                "An older search return link silently opened the replacement search.")
        status, fresh_search, _ = request("/search.php?" + expired.query, jar=jar)
        require(status == 200 and 'La búsqueda anterior ya no está activa.' in fresh_search
                and 'aria-describedby="fourcms-search-message"' in fresh_search
                and 'class="fourcms-gallery-grid"' not in fresh_search,
                "The empty search form did not explain why the old results were unavailable.")
        old_page = urlsplit(html.unescape(previous_page[1]))
        require(request("/search.php?" + old_page.query, jar=jar)[0] == 302,
                "An older pagination link silently opened the replacement search.")
        status, _, location = request(page_two, {
            "setperpage": "3", "show_result": "1", "from_search_ref": reference[0], "__csrf": size_token,
        }, jar=jar, header="location")
        require(status == 302 and parse_qs(urlsplit(location).query).get("search_expired") == ["1"],
                "Applying a size to an older result set silently changed the replacement search.")
        resized = resize_public_search(request, route, combined, jar, 1, "spanish")
        require('class="fourcms-gallery-grid"' in resized and 'class="fourcms-search-pagination"' not in resized,
                "Changing the page size discarded the keyword or user filter.")
        for filters, outcome in (
            ({"search_keywords": "coastalquery", "search_user": "unknownfixtureuser"}, "no-matches"),
            ({"search_keywords": "unknownfixtureword", "search_user": "fixtureadmin"}, "no-matches"),
            ({"search_keywords": "coastalquery", "cat_id": "1815"}, "category"),
            ({"search_keywords": ""}, "empty"),
        ):
            status, empty, _ = request(route, filters | {"show_result": "1", "__csrf": token}, jar=jar)
            require(status == 200 and f'data-search-outcome="{outcome}"' in empty
                    and 'class="fourcms-gallery-grid"' not in empty,
                    f"A search without matching results dropped a filter or reused stale results. {filters}")
        status, scoped, _ = request(route, {
            "search_keywords": "coastalquery shorequery", "search_terms": "all", "search_fields": "image_name",
            "cat_id": "1811", "show_result": "1", "__csrf": token,
        }, jar=jar)
        require(status == 200 and 'class="fourcms-gallery-grid"' in scoped and "Harbour &amp; light" in scoped
                and '“coastalquery shorequery” · Solo nombres de imágenes · Todas las palabras' in scoped
                and '<span>Álbum: Coastal studies</span>' in scoped
                and re.search(r'class="fourcms-search-reset" href="[^"]*search[.]php[?][^"]*l=spanish[^"]*">Nueva búsqueda', scoped)
                and 'class="fourcms-search-pagination"' not in scoped,
                "Search field and AND filters did not narrow the result set.")
        _, edited, _ = request(route + "&edit_search=1", jar=jar)
        edited_form = re.search(r'<form class="fourcms-search-form"[^>]*>.*?</form>', edited, re.S)
        require(edited_form and 'name="search_terms" value="all" checked' in edited_form[0]
                and '<option value="image_name" selected>' in edited_form[0]
                and '<option value="1811" selected>Coastal studies</option>' in edited_form[0],
                "Editing the query lost its term, field, or category selection.")
        _, clean, _ = request(route, jar=jar)
        require('name="search_keywords" value=""' in clean and '<option value="all" selected>' in clean
                and 'class="fourcms-search-reset"' not in clean, "New search did not restore the blank form.")
        _, previous, _ = request(route + "&show_result=1", jar=jar)
        require('value="coastalquery shorequery"' in previous, "Opening a blank form erased the previous results.")
        for terms, expected, excluded in (
            ("any", "Tidal flats", "Harbour &amp; light"),
            ("all", "Harbour &amp; light", "Tidal flats"),
        ):
            status, modified, _ = request(route, {
                "search_keywords": "coastalquery NOT shorequery", "search_terms": terms,
                "show_result": "1", "__csrf": token,
            }, jar=jar)
            matches = re.search(r'<ul class="fourcms-gallery-grid"[^>]*>.*?</ul>', modified, re.S)
            require(status == 200 and matches and expected in matches[0] and excluded not in matches[0],
                    "The described interaction between NOT and term mode did not match the results.")
        status, category, _ = request(route, {"cat_id": "1811", "search_keywords": "", "show_result": "1", "__csrf": token},
                                      jar=jar)
        require(status == 200 and 'class="fourcms-gallery-grid"' in category and "Harbour &amp; light" in category,
                "The gallery category-only search did not return image results.")
        query("UPDATE fixture_images SET cat_id=1818 WHERE image_id=1813;")
        try:
            category_first = resize_public_search(request, route, category, jar, 1, "spanish")
            next_page = re.search(r'href="([^"]+)" rel="next"', category_first)
            require(next_page, "The parent scope lost its second result.")
            status, descendant, _ = request("/" + html.unescape(next_page[1]).removeprefix("./"), jar=jar)
            require(status == 200 and re.search(r'class="fourcms-gallery-image-frame">\s*<a href="[^"]*details\.php\?image_id=1813', descendant)
                    and '<option value="1811" selected>Coastal studies</option>' in descendant,
                    "The parent scope did not include its descendant or retain the selection during pagination.")
        finally:
            query("UPDATE fixture_images SET cat_id=1811 WHERE image_id=1813;")
        query("UPDATE fixture_categories SET auth_viewimage=9 WHERE cat_id=1811;")
        status, revoked, _ = request(route + "&show_result=1", jar=jar)
        require(status == 200 and 'class="fourcms-gallery-grid"' not in revoked,
                "Saved search results continued to include images after image visibility was revoked.")
        query("UPDATE fixture_categories SET auth_viewimage=0 WHERE cat_id=1811;")
        status, recent, _ = request(route + "&search_new_images=1", jar=jar)
        require(status == 200 and '<h1 id="fourcms-search-heading">Nuevas imágenes</h1>' in recent,
                "The new-images destination lost its localized catalogue heading.")
        query("UPDATE fixture_images SET image_date=UNIX_TIMESTAMP() WHERE image_id=1811;")
        try:
            status, recent, _ = request(route + "&show_result=1", jar=jar)
            new_link = re.search(r'href="([^"]*details\.php\?image_id=1811[^"]*from_search_ref=[^"]*)"', recent)
            require(status == 200 and new_link, "New images did not link to the detail with its origin.")
            path = urlsplit(html.unescape(new_link[1]))
            status, new_detail, _ = request("/details.php?" + path.query, jar=jar)
            new_return = re.search(r'class="fourcms-detail-search-return" href="([^"]+)"', new_detail)
            require(status == 200 and new_return and 'Volver a las imágenes nuevas' in new_detail,
                    "The detail lost its distinct New Images return link.")
            comment = re.search(r'<form class="fourcms-gallery-comment-form"[^>]*action="([^"]+)"[^>]*>.*?</form>',
                                new_detail, re.DOTALL)
            require(comment and 'from_search_ref=' in comment[1] and 'mode=search' in comment[1],
                    "The comment form did not preserve the New Images context.")
            comment_url = urlsplit(html.unescape(comment[1]))
            status, error, _ = request("/details.php?" + comment_url.query, {
                "action": "postcomment", "id": "1811", "user_name": "Guest check",
                "comment_headline": "New Images draft", "comment_text": "The return must stay available.",
                "captcha": "", "__csrf": FormValue("__csrf", comment[0]).value,
            }, jar=jar)
            require(status == 200 and "New Images draft" in error and 'Volver a las imágenes nuevas' in error,
                    "A rejected comment dropped its draft or New Images return.")
        finally:
            query("UPDATE fixture_images SET image_date=1700000010 WHERE image_id=1811;")
    finally:
        query("DELETE FROM fixture_wordmatch WHERE word_id IN (1811,1813);"
              " DELETE FROM fixture_wordlist WHERE word_id IN (1811,1813);"
              f" UPDATE fixture_settings SET setting_value='{int(original_cells)}' WHERE setting_name='image_cells';")


def check_public_search_filter_removal(request, tagged_images):
    route = "/search.php?l=deutsch"
    jar = "/tmp/public-gallery-filter-removal.cookies"

    def path(url):
        parsed = urlsplit(url)
        return "/" + parsed.path.removeprefix("./").lstrip("/") + ("?" + parsed.query if parsed.query else "")

    def form(page, key):
        node = re.search(r'<form class="fourcms-search-filter-actions"[^>]*>.*?</form>', page, re.S)
        require(node and f'name="remove_search_filter" value="{key}"' in node[0],
                f"The active {key} has no independent removal action.")
        return {"remove_search_filter": key, **{
            field: FormValue(field, node[0]).value
            for field in ("__csrf", "from_search_ref", "filter_page_size")
        }}

    def remove(page, key, *, fragment="fourcms-search-options"):
        post = form(page, key)
        status, _, location = request(route, post, jar=jar, header="location")
        params = parse_qs(urlsplit(location).query)
        require(status == 303 and "page" not in params
                and re.fullmatch(r"[a-f0-9]{24}", params.get("from_search_ref", [""])[0])
                and params.get("from_search_ref") != [post["from_search_ref"]]
                and urlsplit(location).fragment == fragment,
                "The filter action lost page one, the new reference or the expected focus target.")
        status, result, _ = request(path(location), jar=jar)
        require(status == 200, "The filtered result did not load.")
        return result

    ki = "KI".encode().hex()
    nested_route = route + "&show_result=1&cat_id=1818&search_tag=" + ki
    status, empty, _ = request(nested_route + "&search_keywords=fixture-nonmatching-term&search_fields=image_name"
                                             "&search_terms=all&search_user=fixtureadmin", jar=jar)
    require(status == 200 and 'data-search-outcome="no-matches"' in empty and not tagged_images(empty),
            "The combined filters need the empty result state.")
    album_post = form(empty, "album")
    require(request(route + "&remove_search_filter=album", jar=jar)[0] == 405
            and request(route, {key: value for key, value in album_post.items() if key != "__csrf"}, jar=jar)[0] == 403,
            "The filter action accepted a read request or a POST without a CSRF token.")
    retained = remove(empty, "album")
    require('name="remove_search_filter" value="album"' not in retained
            and 'name="remove_search_filter" value="tag"' in retained
            and 'value="fixture-nonmatching-term"' in retained and 'value="fixtureadmin"' in retained
            and '<option value="image_name" selected>' in retained
            and 'name="search_terms" value="all" checked' in retained,
            "Removing the album changed other saved criteria.")
    status, _, stale = request(route, album_post, jar=jar, header="location")
    require(status == 303 and "search_expired=1" in stale,
            "An old filter action could change the current search.")

    status, combined, _ = request(route + "&show_result=1&cat_id=1811&search_tag=" + ki, jar=jar)
    require(status == 200, "The combined album and tag could not be opened.")
    first = resize_public_search(request, route, combined, jar, 1, "deutsch")
    next_page = re.search(r'href="([^"]+)" rel="next"', first)
    require(next_page, "The combined filter did not generate page two.")
    status, second, _ = request(path(html.unescape(next_page[1])), jar=jar)
    require(status == 200 and tagged_images(second) != tagged_images(first), "Page two contains the first media.")
    without_tag = remove(second, "tag")
    require(tagged_images(without_tag) == tagged_images(first)
            and form(without_tag, "album")["filter_page_size"] == "1"
            and FormValue("search_form_size", without_tag).value == "1"
            and 'name="remove_search_filter" value="tag"' not in without_tag,
            "Removing the tag changed the album, page size or page-one result.")

    draft = remove(without_tag, "album", fragment="fourcms-search-keywords")
    require(not tagged_images(draft) and 'class="fourcms-search-form"' in draft
            and 'class="fourcms-search-filter-actions"' not in draft
            and FormValue("search_form_size", draft).value == "1",
            "The last filter should lead to the search form with its page size.")


def check_public_tag_search(request, query):
    jar = "/tmp/public-gallery-tags.cookies"
    original_cells = int(query("SELECT setting_value FROM fixture_settings WHERE setting_name='image_cells';"))
    original = {
        int(row[0]): row[1] for line in query(
            "SELECT image_id, COALESCE(NULLIF(HEX(image_keywords), ''), '-') FROM fixture_images "
            "WHERE image_id IN (1811,1812,1813);"
        ).splitlines() if (row := line.split("\t"))
    }
    require(len(original) == 3, "The tag search requires three fixture images.")
    long_tag = "Ein mehrteiliger Tag jenseits der Höchstlänge des bisherigen Suchindexes"
    tags = {
        1811: f"{long_tag}, KI, Licht und Schatten, Größe, A+B (100%), Form {{Linie}}, Tidal flats, KI, ",
        1812: "KI,Licht und Schatten,Größe,A+B (100%),Tidal flats",
        1813: "KI,Licht,Schatten,Groesse,Kino",
    }

    def tagged_images(page):
        grid = re.search(r'<ul class="fourcms-gallery-grid"[^>]*>(.*?)</ul>', page, re.S)
        return {int(i) for i in re.findall(r'details\.php\?image_id=(\d+)', grid[1])} if grid else set()

    try:
        query("UPDATE fixture_settings SET setting_value='1' WHERE setting_name='image_cells';")
        for image_id, value in tags.items():
            query(f"UPDATE fixture_images SET image_keywords=UNHEX('{value.encode().hex()}') WHERE image_id={image_id};")
        status, detail, _ = request("/details.php?image_id=1811&l=deutsch", jar=jar)
        link = re.search(r'<a href="([^"]*search_tag=[^"]+)">KI</a>', detail)
        group = re.search(r'<div class="fourcms-detail-tag-group">.*?</div>', detail, re.S)
        downloads = re.search(r'<dt>Downloads:?</dt>', detail)
        lists = re.findall(r'<ul class="fourcms-detail-tag-list"[^>]*>(.*?)</ul>', group[0], re.S) if group else []
        require(status == 200 and link and 'Form &#123;Linie&#125;</a>' in detail,
                "The detail page lost a short or brace-containing tag.")
        require(len(lists) == 2 and lists[0].count("<li>") == 3 and lists[1].count("<li>") == 4
                and 'class="fourcms-detail-tag-more"><summary>' in group[0] and '+4 weitere Tags' in group[0]
                and group[0].count('>KI</a>') == 1 and long_tag in lists[1] and long_tag not in lists[0]
                and downloads and downloads.start() < group.start(),
                "The detail did not keep its tag summary compact after the standard media facts.")
        status, results, _ = request("/" + html.unescape(link[1]).removeprefix("./"), jar=jar)
        require(status == 200 and tagged_images(results) == {1811, 1813} and 'Tag: KI' in results,
                "The tag link lost exact matches or included a restricted image.")
        size = re.search(r'<form [^>]*name="perpagebox"[^>]*>.*?</form>', results, re.S)
        require(size, "The tag results did not offer normal pagination controls.")
        first = resize_public_search(request, "/search.php?l=deutsch", results, jar, 1, "deutsch")
        next_page = re.search(r'href="([^"]+)" rel="next"', first)
        require(next_page, "The tag results could not be paginated.")
        status, second, _ = request("/" + html.unescape(next_page[1]).removeprefix("./"), jar=jar)
        image_link = re.search(r'href="([^"]*details\.php[^"]*from_search_page=2[^"]+)"', second)
        require(status == 200 and image_link and len(tagged_images(first)) == len(tagged_images(second)) == 1
                and (tagged_images(first) | tagged_images(second)) == {1811, 1813},
                "Paging a tag list lost or added a result.")
        status, another, _ = request("/" + html.unescape(image_link[1]).removeprefix("./"), jar=jar)
        back = re.search(r'class="fourcms-detail-search-return" href="([^"]+)"', another)
        require(status == 200 and back, "A detail from the tag results lost its return link.")
        status, returned, _ = request("/" + html.unescape(back[1]).removeprefix("./"), jar=jar)
        require(status == 200 and 'Tag: KI' in returned and tagged_images(returned) == tagged_images(second),
                "The detail return lost the selected tag or page.")
        check_public_search_filter_removal(request, tagged_images)

        for value in ("Licht und Schatten", "Größe", "A+B (100%)", "Form {Linie}", long_tag, "Tidal flats"):
            status, matches, _ = request("/search.php?search_tag=" + value.encode().hex(), jar=jar)
            require(status == 200 and tagged_images(matches) == {1811} and f'Tag: {value}' in html.unescape(matches),
                    f"Tag search produced a non-exact or inaccessible match for {value}.")
        form = re.search(r'<form class="fourcms-search-form"[^>]*>.*?</form>', matches, re.S)
        require(form and FormValue("search_tag", form[0]).value == "Tidal flats".encode().hex()
                and re.search(r'<input type="checkbox" name="search_tag"[^>]+ checked>', form[0]),
                "The refinement form did not expose the selected tag as an active checkbox.")
        status, refined, _ = request("/search.php", {
            "search_tag": FormValue("search_tag", form[0]).value, "cat_id": "1811", "show_result": "1",
            "__csrf": FormValue("__csrf", form[0]).value,
        }, jar=jar)
        require(status == 200 and tagged_images(refined) == {1811} and 'Tag: Tidal flats' in refined
                and 'rel="next"' not in refined, "Refining the search cleared the selected tag.")
        status, broadened, _ = request("/search.php", {
            "cat_id": "1811", "show_result": "1", "search_keywords": "",
            "__csrf": FormValue("__csrf", refined).value,
        }, jar=jar)
        require(status == 200 and 'name="search_tag"' not in broadened
                and 'Coastal studies' in broadened,
                "Clearing the checkbox did not remove only the tag constraint.")
        broadened_ids = tagged_images(broadened)
        next_page = re.search(r'href="([^"]+)" rel="next"', broadened)
        if next_page:
            status, more, _ = request("/" + html.unescape(next_page[1]).removeprefix("./"), jar=jar)
            require(status == 200 and 'name="search_tag"' not in more
                    and 'Coastal studies' in more,
                    "Paging the broadened results changed their criteria.")
            broadened_ids |= tagged_images(more)
        require(broadened_ids == {1811, 1813}, "Clearing the tag did not reveal the other image in the album.")
        status, invalid, _ = request("/search.php?show_result=1&search_tag%5B%5D=bad", jar=jar)
        require(status == 200 and not tagged_images(invalid),
                "A malformed tag request returned unrelated results.")
    finally:
        query(f"UPDATE fixture_settings SET setting_value='{original_cells}' WHERE setting_name='image_cells';")
        for image_id, value in original.items():
            contents = "" if value == "-" else value
            query(f"UPDATE fixture_images SET image_keywords=UNHEX('{contents}') WHERE image_id={image_id};")


def check_signout(request, query, password):
    main = "/tmp/gallery-signout-main.cookies"
    other = "/tmp/gallery-signout-other.cookies"
    route = "/logout.php?l=deutsch"
    acp = "/admin/index.php"

    def sign_in(jar, remember=False):
        token = FormValue("__csrf", request("/login.php", jar=jar)[1]).value
        fields = {"user_name": "fixtureadmin", "user_password": password, "__csrf": token,
                  "auto_login": "1" if remember else "0"}
        require(request("/login.php", fields, jar=jar)[0] in (302, 303), "The sign-out fixture could not sign in.")

    def signed_in(jar):
        status, page, _ = request("/", jar=jar)
        require(status == 200 and 'id="fourcms-gallery-content"' in page, "The sign-out fixture could not open the gallery.")
        return bool(re.search(r'<a href="[^"]*logout\.php(?:\?[^"]*)?">', page)) and "fourcms-nav-login" not in page

    def online_ids():
        return set(query("SELECT session_id FROM fixture_sessions WHERE session_user_id=1;").splitlines())

    before = online_ids()
    sign_in(main, remember=True)
    with_main = online_ids()
    sign_in(other)
    with_other = online_ids()
    main_session = with_main - before
    require(len(main_session) == 1 and len(with_other - with_main) == 1,
            "The fixture did not establish two separate online sessions.")
    headers = request(route, jar=main, head=True)
    status, page, cache = request(route, jar=main)
    token = FormValue("__csrf", page).value
    require(headers[0] == 200 and status == 200 and "no-store" in cache and token and "Angemeldet bleiben" in page
            and signed_in(main) and signed_in(other), "A read request failed to expose a protected form or changed the session.")
    require(request(route, {"logout": "1"}, jar=main)[0] == 403
            and request(route, {"logout": "1", "__csrf[]": token}, jar=main)[0] == 403,
            "The gallery sign-out accepted a missing or malformed form token.")
    status, _, location = request(acp + "?logout=1", jar=main, header="location")
    target = urlsplit(urljoin(acp, location))
    require(status == 302 and target.path == "/logout.php" and "from=acp" in target.query and signed_in(main),
            "An old ACP link ended the session or skipped the confirmation.")
    foreign = FormValue("__csrf", request(route, jar=other)[1]).value
    require(request(route, {"logout": "1", "__csrf": foreign}, jar=main)[0] == 403
            and signed_in(main), "The gallery accepted a token from a different session.")
    status, _, location = request(route, {"logout": "1", "__csrf": token,
                                        "url": "https://example.invalid/unrelated"}, jar=main, header="location")
    target = urlsplit(urljoin(route, location))
    require(status == 303 and not target.netloc and target.path == "/index.php" and target.query == "l=deutsch"
            and online_ids() == with_other - main_session and not signed_in(main) and signed_in(other),
            "The gallery sign-out lost its local return or changed the wrong session.")
    sign_in(main)
    status, overview, _ = request("/admin/home.php", jar=main)
    token = FormValue("__csrf", overview).value
    require(status == 200 and token and 'name="logout"' in overview,
            "The ACP did not expose a protected sign-out button.")
    require(request(acp, {"logout": "1"}, jar=main)[0] == 403 and signed_in(main),
            "The ACP accepted a sign-out without a valid form token.")
    status, _, location = request(acp, {"logout": "1", "__csrf": token}, jar=main, header="location")
    target = urlsplit(urljoin(acp, location))
    require(status == 303 and not target.netloc and target.path == acp and online_ids() == with_other - main_session
            and not signed_in(main) and signed_in(other),
            "The ACP sign-out failed to return to the ACP sign-in page.")


def check_public_account(request, password):
    jar = "/tmp/public-gallery-account.cookies"
    status, ranking, _ = request("/top.php?rank=rating&cat_id=0&l=deutsch", jar=jar)
    entry = re.search(r'class="fourcms-nav-login" href="([^"]+)"', ranking)
    require(status == 200 and entry, "The ranking page did not expose a gallery sign-in link.")
    sign_in_link = urlsplit(urljoin("/", html.unescape(entry[1])))
    sign_in_query = parse_qs(sign_in_link.query)
    require(sign_in_link.path == "/login.php"
            and sign_in_query.get("url") == ["top.php?rank=rating&cat_id=0"]
            and sign_in_query.get("l") == ["deutsch"],
            "The gallery header lost the ranking scope or locale on the way to sign-in.")

    for candidate, expected in (
        ("https://example.invalid/details.php?image_id=1", "index.php"),
        ("./details.php?image_id=1", "index.php"),
        ("admin/index.php", "index.php"),
        ("details.php?image_id=1&action=postcomment&mode=search&from_search_page=2",
         "details.php?image_id=1&mode=search&from_search_page=2"),
        ("details.php?image_id=1&from_spotlight=1", "details.php?image_id=1&from_spotlight=1"),
        ("categories.php?cat_id=41901&return_album=41902#unused",
         "categories.php?cat_id=41901&return_album=41902#fourcms-subalbum-return"),
        ("categories.php?cat_id=41901&return_album[]=41902#unused", "categories.php?cat_id=41901"),
        ("categories.php?cat_id=0&return_album=41902#unused", "categories.php?cat_id=0"),
        ("categories.php?cat_id=41901&return_image=41903#unused",
         "categories.php?cat_id=41901&return_image=41903#fourcms-album-return"),
        ("categories.php?cat_id=41901&return_image=41903&return_album=41902",
         "categories.php?cat_id=41901&return_image=41903&return_album=41902#fourcms-subalbum-return"),
        ("top.php?rank=hits&return_image=4294967296", "top.php?rank=hits"),
        ("index.php?feature[]=41903", "index.php"),
        ("search.php?show_result=1&search_keywords=fixture-private-words&from_search_ref=abcdefghijklmnopqrstuvwx",
         "search.php?show_result=1&from_search_ref=abcdefghijklmnopqrstuvwx"),
    ):
        status, page, _ = request("/login.php?" + urlencode({"url": candidate}), jar=jar)
        require(status == 200 and FormValue("url", page).value == expected,
                "The gallery sign-in retained a foreign or non-navigation destination, or lost its browse context.")
    status, malformed, _ = request("/login.php?url%5B%5D=details.php", jar=jar)
    require(status == 200 and FormValue("url", malformed).value == "index.php",
            "The gallery sign-in rejected an invalid destination without a usable fallback.")

    status, sign_in, _ = request("/login.php?url=search.php%3Fshow_result%3D1", jar=jar)
    token = FormValue("__csrf", sign_in).value
    destination = FormValue("url", sign_in).value
    require(status == 200 and token and destination == "search.php?show_result=1" and '<h1>Log In</h1>' in sign_in
            and 'autocomplete="username"' in sign_in and 'autocomplete="current-password"' in sign_in
            and "action=lostpassword" in sign_in and "register.php" in sign_in,
            "The public sign-in page did not expose its labeled form or account links.")
    status, _, _ = request("/login.php", {"user_name": "fixtureadmin", "user_password": password}, jar=jar)
    require(status == 403, "The public login accepted a POST without a valid form token.")
    status, error, _ = request("/login.php", {
        "user_name": "fixtureadmin", "user_password": "fixture-invalid-password", "__csrf": token, "url": destination,
    }, jar=jar)
    require(status == 200 and "You have specified an invalid username or password." in error
            and 'value="fixtureadmin"' in error and "fixture-invalid-password" not in error,
            "The sign-in error did not retain only the username.")
    fresh_token = FormValue("__csrf", error).value
    retained_destination = FormValue("url", error).value
    require(retained_destination == destination, "A rejected sign-in lost the intended gallery page.")
    status, _, location = request("/login.php", {
        "user_name": "fixtureadmin", "user_password": password, "__csrf": fresh_token, "url": retained_destination,
    }, jar=jar, header="location")
    require(status in (302, 303) and "search.php?show_result=1" in location,
            "A valid public login did not return to the requested gallery route.")

    jar = "/tmp/public-gallery-registration.cookies"
    status, agreement, _ = request("/register.php", jar=jar)
    token = FormValue("__csrf", agreement).value
    require(status == 200 and token and 'class="fourcms-gallery-account-page"' in agreement
            and 'name="action" value="register"' in agreement and 'name="user_password"' not in agreement,
            "The registration agreement did not lead to the account form.")
    status, form, _ = request("/register.php", {"action": "register", "__csrf": token}, jar=jar)
    token = FormValue("__csrf", form).value
    require(status == 200 and token and 'autocomplete="new-password"' in form
            and 'type="email"' in form and 'data-gallery-captcha-refresh' in form,
            "The registration form did not preserve the account and verification controls.")
    status, rejected, _ = request("/register.php", {
        "action": "register", "user_name": "Registration draft", "user_email": "draft@example.invalid",
        "user_password": "fixture-registration-password", "captcha": "", "__csrf": token,
    }, jar=jar)
    require(status == 200 and "Please enter the verification code." in rejected
            and 'value="Registration draft"' in rejected and 'value="draft@example.invalid"' in rejected
            and "fixture-registration-password" not in rejected,
            "A registration error did not retain the non-password form values.")


def check_public_album_sign_in(request, password, query):
    jar = "/tmp/public-gallery-album-sign-in.cookies"
    album_url = "/categories.php?cat_id=41901&return_album=41902"
    album_target = album_url + "#fourcms-subalbum-return"
    query("INSERT INTO fixture_categories (cat_id,cat_parent_id,cat_name,cat_description,auth_viewcat) VALUES "
          "(41901,0,'Sign-in parent album','',0),(41902,41901,'Sign-in child album','',9);")
    try:
        status, album, _ = request(album_url, jar=jar)
        link = re.search(r'class="fourcms-nav-login" href="([^"]+)"', album)
        require(status == 200 and link and "Sign-in child album" not in album
                and "This subalbum is no longer available here." in album,
                "The guest saw an inaccessible branch or could not open sign-in.")
        entry = urlsplit(urljoin("/", html.unescape(link[1])))
        require(entry.path == "/login.php" and parse_qs(entry.query).get("url") == [album_target[1:]],
                "The album header lost the branch on the way to sign-in.")
        _, sign_in, _ = request(entry.path + "?" + entry.query, jar=jar)
        require(FormValue("url", sign_in).value == album_target[1:],
                "The sign-in form lost the branch.")
        status, _, location = request("/login.php", {
            "user_name": "fixtureadmin", "user_password": password,
            "__csrf": FormValue("__csrf", sign_in).value, "url": FormValue("url", sign_in).value,
        }, jar=jar, header="location")
        target = urlsplit(location)
        require(status in (302, 303) and target.path == "/categories.php" and target.fragment == "fourcms-subalbum-return"
                and parse_qs(target.query).get("return_album") == ["41902"],
                "Successful sign-in lost the trusted branch fragment.")
        _, returned, _ = request(target.path + "?" + target.query, jar=jar)
        require('id="fourcms-subalbum-return" tabindex="-1" aria-label="Sign-in child album"' in returned,
                "The return branch did not reflect the signed-in user's access.")
    finally:
        query("DELETE FROM fixture_categories WHERE cat_id IN (41901,41902);")


def check_public_media_sign_in(request, password):
    jar = "/tmp/public-gallery-media-sign-in.cookies"
    guest_jar = "/tmp/public-gallery-media-return-guest.cookies"
    lightbox = "/lightbox.php?page=1&from_lightbox_size=9&return_image=41903"
    status, page, _ = request(lightbox + "&l=deutsch", jar=jar)
    inline_target = FormValue("url", page).value
    form = re.search(r'<form class="fourcms-account-form" method="post" action="([^"]+)"', page)
    require(status == 200 and form and inline_target == lightbox[1:] + "#fourcms-lightbox-return",
            "The inline Lightbox sign-in lost the previous browse position.")
    action = urlsplit(urljoin("/", html.unescape(form[1])))
    require(action.path == "/login.php", "The inline Lightbox form does not submit to sign-in.")
    status, _, location = request(action.path + ("?" + action.query if action.query else ""), {
        "user_name": "fixtureadmin", "user_password": password,
        "__csrf": FormValue("__csrf", page).value, "url": inline_target,
    }, jar=jar, header="location")
    target = urlsplit(location)
    require(status in (302, 303) and target.path == "/lightbox.php" and target.fragment == "fourcms-lightbox-return",
            "The inline Lightbox sign-in did not restore its focus target.")
    status, returned, _ = request(target.path + "?" + target.query, jar=jar)
    require(status == 200 and returned.count('id="fourcms-lightbox-return"') == 1,
            "The authenticated Lightbox did not render its return point.")

    for source, field, target_id in [
        ("/index.php?feature=41903", "feature", "fourcms-spotlight-return"),
        ("/top.php?rank=hits&cat_id=0&return_image=41903", "return_image", "fourcms-ranking-return"),
        ("/search.php?show_result=1&return_image=41903", "return_image", "fourcms-search-return"),
        (lightbox, "return_image", "fourcms-lightbox-return"),
    ]:
        status, page, _ = request(source, jar=guest_jar)
        link = re.search(r'class="fourcms-nav-login" href="([^"]+)"', page)
        require(status == 200 and link, f"The gallery did not expose a sign-in link on {source}.")
        entry = urlsplit(urljoin("/", html.unescape(link[1])))
        destination = parse_qs(entry.query).get("url", [""])[0]
        scope = urlsplit(destination)
        expected = urlsplit(source)
        require(scope.path == expected.path[1:] and scope.fragment == target_id
                and parse_qs(scope.query).get(field) == ["41903"] and FormValue("url", page).value == destination,
                f"The inline and header sign-in destinations disagreed on {source}.")
        status, _, location = request(entry.path + "?" + entry.query, jar=jar, header="location")
        target = urlsplit(location)
        require(status in (302, 303) and target.path == expected.path and target.fragment == target_id,
                f"The authenticated sign-in redirect lost the fixed focus target on {source}.")
        if target.path != "/search.php":
            status, returned, _ = request(target.path + "?" + target.query, jar=jar)
            require(status == 200 and returned.count(f'id="{target_id}"') == 1,
                    f"The resumed view did not render its return point on {source}.")


def check_profile_media_search(request, query):
    jar = "/tmp/public-gallery-profile-media.cookies"
    profile = "/member.php?action=showprofile&user_id=41501"
    query("INSERT INTO fixture_users (user_id,user_name,user_email,user_level) VALUES "
          "(41501,'Wild_Card','author-scope@example.invalid',2),"
          "(41502,'WildXCard','author-other@example.invalid',2);"
          "INSERT INTO fixture_categories (cat_id,cat_name,cat_description,auth_viewcat,auth_viewimage) VALUES "
          "(41501,'Author results','',0,0),(41502,'Restricted author results','',9,9);"
          "INSERT INTO fixture_images (image_id,cat_id,user_id,image_name,image_description,image_keywords,image_active) VALUES "
          "(41501,41501,41501,'Exact author preview','','',1),"
          "(41502,41501,41502,'Similar name preview','','',1),"
          "(41503,41502,41501,'Restricted author preview','','',1),"
          "(41504,41501,41501,'Inactive author preview','','',0),"
          "(41505,41599,41501,'Orphaned author preview','','',1);")
    try:
        status, page, _ = request(profile, jar=jar)
        source = re.search(r'href="([^"]*search[.]php[?][^"]*profile_author=41501[^"]*)"', page)
        require(status == 200 and source, "The public profile did not link to its exact author search.")
        target = urlsplit(urljoin(profile, html.unescape(source[1])))
        route = target.path + "?" + target.query
        status, results, _ = request(route, jar=jar)
        names = ["Exact author preview", "Similar name preview", "Restricted author preview",
                 "Inactive author preview", "Orphaned author preview"]
        require(status == 200 and '<h1 id="fourcms-search-heading">Media by Wild_Card</h1>' in results and "Back to profile" in results,
                "The author heading or profile link was missing.")
        require([name for name in names if name in results] == names[:1]
                and '1 total · Page 1 of 1 · Showing 1' in results,
                "The author list and count did not show only the visible catalogued item.")
        search_form = re.search(r'<form class="fourcms-search-form"[^>]*>.*?</form>', results, re.DOTALL)
        require(search_form and FormValue("profile_author", search_form[0]).value == "41501"
                and 'name="search_user"' not in search_form[0], "The refinement form did not preserve the author scope.")
        detail = re.search(r'href="([^"]*details[.]php[?]image_id=41501[^"]*from_search_ref=[^"]*)"', results)
        require(detail, "An author result lost its detail return context.")
        destination = urlsplit(urljoin(route, html.unescape(detail[1])))
        _, item, _ = request(destination.path + "?" + destination.query, jar=jar)
        origin = re.search(r'class="fourcms-detail-search-return" href="([^"]+)"', item)
        require(origin, "The author result detail had no return link.")
        target = urlsplit(urljoin(destination.path, html.unescape(origin[1])))
        require("Media by Wild_Card" in request(target.path + "?" + target.query, jar=jar)[1],
                "Returning from the detail lost its exact author scope.")
        query("UPDATE fixture_users SET user_name='Renamed author' WHERE user_id=41501;")
        status, results, _ = request(route, jar=jar)
        require(status == 200 and '<h1 id="fourcms-search-heading">Media by Renamed author</h1>' in results and "Exact author preview" in results,
                "Renaming a user broke their existing author link.")
        token = FormValue("__csrf", results).value
        status, refined, _ = request("/search.php", {"__csrf": token, "show_result": "1",
            "profile_author": "41501", "search_user": "WildXCard", "search_keywords": "unmatchedkeyword"}, jar=jar)
        require(status == 200 and 'data-search-outcome="no-matches"' in refined
                and 'class="fourcms-search-refine" open' in refined
                and FormValue("profile_author", refined).value == "41501" and "Similar name preview" not in refined,
                "Refining a profile search replaced the selected author.")
        reset = re.search(r'class="fourcms-search-reset" href="([^"]+)">Reset profile filters</a>', refined)
        require(reset and "Search the entire gallery" in refined, "The author search did not distinguish the two reset paths.")
        target = urlsplit(urljoin(route, html.unescape(reset[1])))
        status, cleared, _ = request(target.path + "?" + target.query, jar=jar)
        require(status == 200 and "Media by Renamed author" in cleared and "Exact author preview" in cleared
                and 'data-search-outcome=' not in cleared and 'Reset profile filters' not in cleared,
                "Resetting filters did not restore the author catalogue.")
        status, general, _ = request("/search.php", jar=jar)
        require(status == 200 and FormValue("profile_author", general).value is None
                and 'name="search_user"' in general, "Starting a general search retained a hidden author.")

        status, invalid, _ = request("/search.php?show_result=1&profile_author%5B%5D=41501", jar=jar)
        require(status == 200 and "This profile is unavailable." in invalid and "Exact author preview" not in invalid,
                "A malformed profile scope widened the search.")
        _, normal, _ = request("/search.php?search_user=Wild*Card", jar=jar)
        require("Similar name preview" in normal and FormValue("profile_author", normal).value is None,
                "The general username search lost its wildcard behavior.")
        _, results, _ = request(route, jar=jar)
        target = re.search(r'href="([^"]*details[.]php[?]image_id=41501[^"]*from_search_ref=[^"]*)"', results)
        require(target, "The author catalogue no longer linked to its media.")
        query("DELETE FROM fixture_users WHERE user_id=41501;")
        destination = urlsplit(urljoin(route, html.unescape(target[1])))
        _, orphan, _ = request(destination.path + "?" + destination.query, jar=jar)
        _, unavailable, _ = request(route, jar=jar)
        require("This profile is unavailable." in unavailable and "Exact author preview" not in unavailable
                and 'data-search-outcome="profile"' in unavailable
                and "Search the entire gallery" in unavailable and 'class="fourcms-search-refine"' not in unavailable
                and 'class="fourcms-detail-search-return"' not in orphan,
                "A deleted profile remained active in the search or its detail navigation.")
        query("UPDATE fixture_images SET image_active=0 WHERE image_id=41502;")
        status, empty_author, _ = request("/search.php?show_result=1&profile_author=41502", jar=jar)
        require(status == 200 and 'data-search-outcome="profile-empty"' in empty_author
                and "Search the entire gallery" in empty_author and 'class="fourcms-search-refine"' not in empty_author,
                "A profile with no visible media offered filters that could not return a result.")
    finally:
        query("DELETE FROM fixture_images WHERE image_id BETWEEN 41501 AND 41505;"
              "DELETE FROM fixture_categories WHERE cat_id IN (41501,41502);"
              "DELETE FROM fixture_users WHERE user_id IN (41501,41502);")


def check_public_profile(request, query, password, mail_count, reject_mail):
    profile_id = query("SELECT user_id FROM fixture_users WHERE user_name='New gallery fixture';")
    jar = "/tmp/public-gallery-profile.cookies"
    guest = "/tmp/public-gallery-profile-guest.cookies"
    member = "/member.php"
    profile = member + "?action=showprofile&user_id=" + profile_id
    edit = member + "?action=editprofile"
    contact = member + "?action=mailform&user_id=1"
    status, login, _ = request("/login.php", jar=jar)
    require(status == 200 and FormValue("__csrf", login).value, "The profile fixture could not open sign-in.")
    status, _, _ = request("/login.php", {
        "user_name": "New gallery fixture", "user_password": password, "__csrf": FormValue("__csrf", login).value,
    }, jar=jar)
    require(status == 302, "The profile fixture account could not sign in.")
    status, settings, cache = request(edit, jar=jar)
    csrf = FormValue("__csrf", settings).value
    require(status == 200 and csrf and cache == "no-store" and 'class="fourcms-profile-settings"' in settings
            and 'name="current_user_password"' in settings and 'autocomplete="new-password"' in settings
            and 'value="new-gallery@example.invalid"' in settings, "The two profile forms did not render.")
    require(request(member + "?action=updateprofile", jar=jar)[0] == 405,
            "The profile writer did not reject GET.")
    fields = {
        "action": "updateprofile", "user_email": "new-gallery@example.invalid",
        "user_email2": "new-gallery@example.invalid", "user_showemail": "0", "user_allowemails": "1",
        "user_invisible": "1", "user_homepage": "https://example.invalid/gallery?q=blue&size=large", "user_icq": "123456",
    }
    require(request(member, fields, jar=jar)[0] == 403, "The profile writer did not reject missing CSRF.")
    fields["__csrf"] = csrf
    status, draft, _ = request(member, fields | {"user_email2": "different@example.invalid"}, jar=jar)
    require(status == 200 and "The email addresses you entered do not correspond!" in draft
            and "different@example.invalid" in draft, "A rejected profile change lost the draft.")
    status, saved, _ = request(member, fields, jar=jar)
    require(status == 200 and "Your profile has been updated!" in saved, "A valid profile change did not save.")
    require("Your profile has been updated!" in request(member, fields, jar=jar)[1],
            "An unchanged profile submission did not succeed.")
    query("DELIMITER //\n"
          "CREATE TRIGGER reject_profile_write BEFORE UPDATE ON fixture_users FOR EACH ROW BEGIN\n"
          "IF NEW.user_icq = '777777' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'fixture'; END IF;\n"
          "END//\nDELIMITER ;")
    try:
        status, rejected, _ = request(member, fields | {"user_icq": "777777"}, jar=jar)
        require(status == 200 and 'value="777777"' in rejected and "Your profile has been updated!" not in rejected
                and query(f"SELECT user_icq FROM fixture_users WHERE user_id={profile_id};") == "123456",
                "A database failure reported success or lost the profile draft.")
    finally:
        query("DROP TRIGGER reject_profile_write;")
    status, public, _ = request(profile, jar=guest)
    require(status == 200 and 'class="fourcms-public-profile"' in public and "New gallery fixture" in public
            and f"show_result=1&amp;profile_author={profile_id}" in public and "example.invalid/gallery?q=blue&amp;size=large" in public
            and "123456" in public and "status.icq.com" not in public and "Last Activity:" not in public
            and "new-gallery@example.invalid" not in public and "new-gallery [@]" not in public,
            "The public profile did not follow its published fields and visibility.")
    require("Last Activity:" in request(profile, jar=jar)[1], "The owner could not see their own last activity.")

    before_mail = mail_count()
    query("UPDATE fixture_users SET user_showemail=1 WHERE user_id=1;")
    status, contact_form, _ = request(contact, jar=jar)
    require(status == 200 and 'name="subject"' in contact_form and "recipient can see your email" in contact_form,
            "The permitted contact form did not open.")
    message = {"action": "emailuser", "user_id": "1", "subject": "Gallery fixture message",
               "message": "A message from the temporary gallery.", "__csrf": FormValue("__csrf", contact_form).value}
    require('name="subject"' not in request(contact, jar=guest)[1], "A guest received a contact form.")
    query("UPDATE fixture_users SET user_showemail=0 WHERE user_id=1;")
    require("The email has been sent" not in request(member, message, jar=jar)[1] and mail_count() == before_mail,
            "A hidden recipient received mail.")
    query("UPDATE fixture_users SET user_showemail=1 WHERE user_id=1;")
    reject_mail(True)
    try:
        status, rejected, _ = request(member, message, jar=jar)
        require(status == 200 and "The email has been sent" not in rejected
                and "Gallery fixture message" in rejected and mail_count() == before_mail,
                "A failed contact attempt did not retain the draft.")
        address_change = fields | {"user_email": "profile-change@example.invalid", "user_email2": "profile-change@example.invalid"}
        status, rejected, _ = request(member, address_change, jar=jar)
        require(status == 200 and "profile-change@example.invalid" in rejected
                and query(f"SELECT user_level,user_email FROM fixture_users WHERE user_id={profile_id};")
                == "2\tnew-gallery@example.invalid", "A failed activation mail changed the account.")
    finally:
        reject_mail(False)
    original_site_email = query("SELECT setting_value FROM fixture_settings WHERE setting_name='site_email';")
    require(original_site_email == "fixture@example.invalid", "Unexpected test activation recipient.")
    query("UPDATE fixture_settings SET setting_value=CASE setting_name WHEN 'account_activation' THEN '2' ELSE '' END "
          "WHERE setting_name IN ('account_activation','site_email');")
    try:
        status, rejected, _ = request(member, address_change, jar=jar)
        require(status == 200 and "Your profile has been updated!" not in rejected and mail_count() == before_mail
                and query(f"SELECT user_level,user_email FROM fixture_users WHERE user_id={profile_id};")
                == "2\tnew-gallery@example.invalid", "A missing administrator recipient bypassed approval.")
    finally:
        query("UPDATE fixture_settings SET setting_value=CASE setting_name "
              "WHEN 'account_activation' THEN '1' ELSE 'fixture@example.invalid' END "
              "WHERE setting_name IN ('account_activation','site_email');")
    status, sent, _ = request(member, message, jar=jar)
    require(status == 200 and "The email has been sent" in sent and mail_count() == before_mail + 1,
            "A permitted contact message was not delivered to the fixture.")
    status, _, location = request(member, address_change, jar=jar, header="location")
    require(status == 302 and "action=profileupdated" in location and mail_count() == before_mail + 2,
            "Changing the email did not require a new activation.")
    level, address, key = query(f"SELECT user_level,user_email,user_activationkey FROM fixture_users WHERE user_id={profile_id};").split("\t")
    require(level == "1" and address == "profile-change@example.invalid" and key,
            "The new address and pending state were not saved together.")
    return_route = urlsplit(location)
    status, notice, _ = request(return_route.path + "?" + return_route.query, jar=jar)
    require(status == 200 and "please reactivate your account" in notice and 'name="user_email2"' not in notice,
            "The post-logout activation response did not explain the change safely.")
    status, _, _ = request("/register.php?" + urlencode({"action": "activate", "activationkey": key}), jar=guest)
    require(status == 200 and query(f"SELECT user_level FROM fixture_users WHERE user_id={profile_id};") == "2",
            "The account could not be reactivated after changing email.")
    print("Public profile, private fields, protected contact, failed mail and email reactivation passed.")


OVERSIZED_FILE = "/tmp/fourcms-oversized-file.png"
FILE_LIMIT_MESSAGE = "This file exceeds the server limit of 2 MiB per file."


def check_public_upload(request, query, site, password, read_only):
    jar = "/tmp/public-gallery-upload.cookies"
    route = "/member.php"
    form_route = route + "?action=uploadform"
    send_route = route + "?action=uploadimage"
    query("INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level) "
          "SELECT 1839,'uploadfixture','upload@example.invalid',user_password,2 FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level) "
          "SELECT 1840,'otheruploadfixture','other-upload@example.invalid',user_password,2 FROM fixture_users WHERE user_id=1;")
    media_root = site / "data/media/1834"
    thumb_root = site / "data/thumbnails/1834"
    pending = site / "data/tmp_media/upload-original.png"
    original = site / "data/media/upload-fixture.png"
    invalid = site / "data/media/upload-invalid.bin"
    png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGNQCYr6csSUQTUj6cfbEwAlpAZaViqlXgAAAABJRU5ErkJggg==")

    def write_upload(form, uploads=None):
        if "captcha" in form:
            require(request("/captcha.php", jar=jar, binary=True)[0] == 200,
                    "The deterministic upload CAPTCHA could not be refreshed.")
        return request(send_route, form, jar=jar, uploads=uploads, header="location")

    def submit_upload(form, uploads=None, before_receipt=None):
        status, body, location = write_upload(form, uploads)
        message = re.search(r'<div class="fourcms-gallery-message" role="status">(.*?)</div>', body, re.DOTALL)
        detail = re.sub(r"<[^>]*>", " ", message[1]).strip() if message else ""
        require(status == 303 and "action=uploadreceipt" in location,
                f"The upload for {form['image_name']} did not redirect to its receipt (HTTP {status}). {detail}")
        receipt = urlsplit(location)
        receipt_route = receipt.path + "?" + receipt.query
        require(receipt.fragment == "fourcms-upload-result", "The receipt redirect lacks the result focus target.")
        head, _, cache = request(receipt_route, jar=jar, head=True)
        require(head == 200 and cache == "no-store", "The private upload HEAD response was unavailable or cacheable.")
        method_status, _, allowed = request(
            receipt_route, {"action": "uploadreceipt", "__csrf": form["__csrf"]}, jar=jar, header="allow")
        require(method_status == 405 and allowed == "GET, HEAD",
                f"The upload receipt did not reject a valid-token POST with an Allow header (HTTP {method_status}).")
        status, unrelated, _ = request(receipt_route, jar="/tmp/unrelated-upload-receipt.cookies")
        require(form["image_name"] not in unrelated and 'id="fourcms-upload-result"' not in unrelated,
                "The upload confirmation was disclosed to another session.")
        if before_receipt is not None:
            before_receipt()
        status, body, _ = request(receipt_route, jar=jar)
        require(request(receipt_route, jar=jar)[0] == 302, "Refreshing the receipt did not return to the upload form.")
        return status, body

    try:
        status, login, _ = request("/login.php", jar=jar)
        require(status == 200 and FormValue("__csrf", login).value, "The upload account did not receive a login form.")
        status, _, _ = request("/login.php", {
            "user_name": "uploadfixture", "user_password": password, "__csrf": FormValue("__csrf", login).value,
        }, jar=jar)
        require(status == 302, "The upload fixture account could not sign in.")
        query("INSERT INTO fixture_categories (cat_id,cat_parent_id,cat_name,cat_description,auth_viewcat,auth_viewimage,auth_upload,auth_directupload) "
              "VALUES (1831,0,'View only','',0,0,9,9),(1832,1831,'Review uploads','',0,0,2,9),"
              "(1833,0,'Hidden upload target','',9,0,2,9),(1834,0,'Direct uploads','',0,0,2,2);")
        status, page, cache = request(form_route, jar=jar)
        csrf = FormValue("__csrf", page).value
        selector = re.search(r'<select id="fourcms-upload-category"[^>]*>.*?</select>', page, re.DOTALL)
        require(status == 200 and csrf and cache == "no-store" and selector
                and 'value="1832"' in selector[0] and 'value="1834"' in selector[0]
                and 'value="1831"' not in selector[0] and 'value="1833"' not in selector[0]
                and 'enctype="multipart/form-data"' in page and 'name="remote_thumb_file"' in page
                and 'data-fourcms-keywords="fourcms-upload-keywords-help"' in page
                and 'role="status" data-fourcms-upload-status="Submitting the image.' in page
                and 'templates/fourcms-upload-status.js' in page
                and 'templates/fourcms-keywords.js' in page,
                "The upload form did not restrict its picker to authorized destinations.")
        status, hidden, _ = request(form_route + "&cat_id=1833", jar=jar)
        require(status == 403 and "Hidden upload target" not in hidden, "A hidden upload destination was disclosed.")
        status, fixed, _ = request(form_route + "&cat_id=1832", jar=jar)
        require(status == 200 and FormValue("cat_id", fixed).value == "1832", "The category's upload link lost its destination.")
        generic_links, generic_title = gallery_trail(page)
        fixed_links, fixed_title = gallery_trail(fixed)
        require(len(generic_links) == 1 and generic_title == fixed_title
                and [name for name, _ in fixed_links[1:]] == ["View only", "Review uploads"],
                "The fixed upload breadcrumb lost its album hierarchy or included it in the generic picker.")
        require(request(send_route, jar=jar)[0] == 405, "The upload writer accepted a GET request.")
        fields = {"action": "uploadimage", "cat_id": "1832", "fourcms_upload_change_category": "1",
                  "image_name": "Fixture queued image", "image_description": "Fixture text & detail",
                  "image_keywords": "blue hour,light", "remote_media_file": "https://fixture.invalid/queued.png", "remote_thumb_file": ""}
        require(request(send_route, fields, jar=jar)[0] == 403, "The upload writer accepted a missing CSRF token.")
        fields["__csrf"] = csrf
        status, draft, _ = request(send_route, fields | {
            "remote_media_file": "https://fixture.invalid/not-an-image.zzz",
            "remote_thumb_file": "https://fixture.invalid/not-a-thumbnail.zzz",
            "image_name": "", "image_description": "{header} & detail {footer}",
        }, jar=jar)
        require(status == 200 and "Check the media or thumbnail address" in draft
                and "&#123;header&#125; &amp; detail &#123;footer&#125;" in draft
                and 'value="1832" selected' in draft and 'id="fourcms-upload-feedback" tabindex="-1"' in draft,
                "A rejected upload lost its text, category or focus target.")
        for field in ("media-url", "thumb-url", "name"):
            field_id = "fourcms-upload-" + field
            require(f'href="#{field_id}"' in draft and f'id="{field_id}-error"' in draft
                    and re.search(rf'id="{field_id}"[^>]+aria-invalid="true"[^>]+aria-describedby="[^"]*{field_id}-error', draft),
                    f"The upload validation did not associate its summary and inline error with {field_id}.")
        status, limited, _ = request(send_route, fields, jar=jar, uploads={"thumb_file": OVERSIZED_FILE})
        require(status == 200 and re.search(r'name="thumb_file"[^>]*fourcms-upload-thumb-error[^>]*aria-invalid="true"', limited)
                and f'id="fourcms-upload-thumb-error">{FILE_LIMIT_MESSAGE}' in limited and 'href="#fourcms-upload-thumb-file"' in limited
                and 'id="fourcms-upload-media-error"' not in limited and "Fixture text &amp; detail" in limited
                and query("SELECT COUNT(*) FROM fixture_images_temp WHERE cat_id=1832;") == "0",
                "The gallery did not report the thumbnail's PHP limit or retain its form without creating a queue record.")
        if 'id="captcha_input"' in page:
            require(read_only,
                    "The upload CAPTCHA was unavailable in the deterministic fixture.")
            fields["captcha"] = "bbbbbb"
        status, queued = submit_upload(fields)
        require(status == 200 and "Submitted for review" in queued and "View image" not in queued
                and "https://fixture.invalid/queued.png" not in queued
                and 'id="fourcms-upload-result" tabindex="-1"' in queued
                and "<dt>Category:</dt><dd>View only › Review uploads</dd>" in queued
                and "If approved, it follows the category" in queued
                and query("SELECT image_media_file FROM fixture_images_temp WHERE cat_id=1832;") == fields["remote_media_file"]
                and query("SELECT image_keywords FROM fixture_images_temp WHERE cat_id=1832;") == "blue hour,light",
                "The moderated upload did not produce the private queue receipt.")
        pending_id = query("SELECT image_id FROM fixture_images_temp WHERE cat_id=1832;")
        require(pending_id and query("SELECT COUNT(*) FROM fixture_images WHERE cat_id=1832;") == "0",
                "The submission was available in the gallery before review.")
        review = "/admin/validateimages.php?cat_id=1832"
        status, review_form, _ = request(review)
        require(status == 200 and f'name="image_list[{pending_id}]"' in review_form,
                "The gallery submission was missing from its ACP queue.")
        status, _, location = request(review, {"action": "saveimages",
            "__csrf": FormValue("__csrf", review_form).value, f"image_list[{pending_id}]": "1"}, header="location")
        destination = urlsplit(location)
        require(status == 302 and destination.path == "/admin/validateimages.php",
                "Approval did not return to the ACP queue.")
        result_route = destination.path + "?" + destination.query
        status, decision, _ = request(result_route)
        published_id = query("SELECT image_id FROM fixture_images WHERE cat_id=1832 AND user_id=1839;")
        link = re.search(r'<a class="alert-link" href="([^"]+)"', decision)
        require(status == 200 and published_id and published_id != pending_id and link and "Image approved." in decision
                and urljoin(result_route, html.unescape(link[1])) == "/details.php?image_id=" + published_id
                and query("SELECT COUNT(*) FROM fixture_images_temp WHERE cat_id=1832;") == "0",
                "The ACP approval did not link the actual published record.")
        status, visible, _ = request("/details.php?image_id=" + published_id, jar=jar)
        require(status == 200 and "Fixture queued image" in visible and "uploadfixture" in visible
                and 'class="alert-link"' not in request(result_route)[1],
                "The approved upload was unavailable to its author or its notice repeated.")
        try:
            status, unavailable = submit_upload(fields | {"image_name": "Fixture queued with changed album access"},
                before_receipt=lambda: query("UPDATE fixture_categories SET auth_viewcat=9 WHERE cat_id=1832;"))
            require(status == 200 and "Submitted for review" in unavailable
                    and "Review uploads" not in unavailable and "View image" not in unavailable,
                    "The queue receipt disclosed the album after access was removed.")
        finally:
            query("UPDATE fixture_categories SET auth_viewcat=0 WHERE cat_id=1832;")
        if read_only:
            return

        media_root.mkdir(mode=0o777)
        media_root.chmod(0o777)
        thumb_root.mkdir(mode=0o777)
        thumb_root.chmod(0o777)
        for directory in (site / "data/media/1832", site / "data/thumbnails/1832"):
            directory.mkdir(mode=0o777, exist_ok=True)
            directory.chmod(0o777)
        stage = media_root / ".fourcms-category-upload-fixture"
        stage.mkdir()
        (stage / "preview.png").write_bytes(png)
        require(request("/data/media/1834/.fourcms-category-upload-fixture/preview.png")[0] == 403,
                "Apache exposed a direct-upload staging directory.")
        shutil.rmtree(stage)
        original.write_bytes(png)
        invalid.write_bytes(base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLttAAAAABJRU5ErkJggg=="))
        pending.write_bytes(b"existing queued media")
        media_upload = {"media_file": "/var/www/html/data/media/upload-fixture.png;filename=upload-original.png;type=image/png"}
        invalid_thumb = {"thumb_file": "/var/www/html/data/media/upload-invalid.bin;filename=broken.png;type=image/png"}
        direct = fields | {"cat_id": "1834", "image_name": "Fixture direct image", "remote_media_file": "",
                           "image_description": "Literal <em>caption</em> and [b]words[/b]",
                           "image_keywords": "directtestingterm,Direct testing phrase"}
        status, rejected, _ = write_upload(direct, media_upload | invalid_thumb)
        require(status == 200 and "Choose local files again" in rejected
                and 'href="#fourcms-upload-thumb-file"' in rejected and 'id="fourcms-upload-thumb-error"' in rejected
                and pending.read_bytes() == b"existing queued media" and not list(media_root.iterdir()),
                "An invalid thumbnail did not preserve the unrelated queued file or remove the direct file.")
        query("CREATE TRIGGER reject_public_upload BEFORE INSERT ON fixture_images FOR EACH ROW "
              "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'fixture';")
        try:
            status, failed, _ = write_upload(direct, media_upload)
            require(status == 200 and 'name="image_name" value="Fixture direct image"' in failed
                    and not list(media_root.iterdir()) and not list(thumb_root.iterdir()),
                    "An INSERT rejection left files behind or lost the upload draft.")
        finally:
            query("DROP TRIGGER reject_public_upload;")
        existing = media_root / "upload-original.png"
        existing.write_bytes(b"existing published media")
        old_upload_mode = query("SELECT setting_value FROM fixture_settings WHERE setting_name='upload_mode';")
        query("UPDATE fixture_settings SET setting_value='1' WHERE setting_name='upload_mode';")
        try:
            status, published = submit_upload(direct, media_upload)
        finally:
            query(f"UPDATE fixture_settings SET setting_value='{int(old_upload_mode)}' WHERE setting_name='upload_mode';")
        stored = query("SELECT image_id,image_media_file,image_thumb_file FROM fixture_images WHERE cat_id=1834;")
        require(status == 200 and "Image published" in published and stored and existing.read_bytes() == b"existing published media",
                "The direct upload did not publish or overwrote an unrelated file.")
        image_id, filename, thumbnail = stored.split("\t")
        require(f"details.php?image_id={image_id}" in published and (media_root / filename).read_bytes() == png
                and thumbnail and (thumb_root / thumbnail).is_file()
                and query("SELECT COUNT(*) FROM fixture_wordmatch JOIN fixture_wordlist USING (word_id) "
                          f"WHERE image_id={int(image_id)} AND keys_match=1 "
                          "AND word_text IN ('directtestingterm','direct testing phrase');") == "2",
                "The published upload did not retain the stored media, thumbnail and index.")
        status, detail, _ = request("/details.php?image_id=" + image_id, jar=jar)
        require(status == 200 and "Literal &lt;em&gt;caption&lt;/em&gt;" in detail and "&#91;b&#93;words" in detail,
                "The uploaded description was interpreted as markup.")
        # A local JPEG may contain arbitrary text. Only the exact preview approved by this uploader is public.
        credit_file = site / "data/media/upload-credit-fixture.jpg"
        try:
            jpeg = (Path(__file__).parent / "demo-gallery/playback/wide.jpg").read_bytes()
            value = b"Fixture creator {header} & Co"
            dataset = b"\x1c\x02\x50" + len(value).to_bytes(2, "big") + value
            credit_jpeg = jpeg[:2] + b"\xff\xed" + (len(dataset) + 2).to_bytes(2, "big") + dataset + jpeg[2:]
            credit_file.write_bytes(credit_jpeg)
            upload = {"media_file": "/var/www/html/data/media/upload-credit-fixture.jpg;filename=upload-credit.jpg;type=image/jpeg"}
            for cat_id, table, title in ((1834, "fixture_images", "Credit direct"), (1832, "fixture_images_temp", "Credit pending")):
                status, _, location = write_upload(direct | {"cat_id": str(cat_id), "image_name": title}, upload)
                require(status == 303, "The JPEG upload did not return a confirmation receipt.")
                destination = urlsplit(location)
                receipt_route = destination.path + "?" + destination.query
                status, proposal, _ = request(receipt_route, jar=jar)
                require(status == 200 and "Fixture creator &#123;header&#125; &amp; Co" in proposal
                        and 'aria-labelledby="fourcms-upload-credit"' in proposal,
                        "The private receipt did not show the escaped IPTC proposal.")
                image_id = query(f"SELECT image_id FROM {table} WHERE image_name='{title}';")
                require(query(f"SELECT fourcms_credit IS NULL FROM {table} WHERE image_id={int(image_id)};") == "1",
                        "The upload saved an unapproved credit.")
                if cat_id == 1834:
                    require("Fixture creator" not in request(f"/details.php?image_id={image_id}", jar="/tmp/no-credit.cookies")[1],
                            "The gallery exposed an unapproved credit.")
                require(request(receipt_route, {"action": "uploadreceipt"}, jar=jar)[0] == 403,
                        "The upload receipt accepted confirmation without a CSRF token.")
                status, _, location = request(receipt_route, {
                    "action": "uploadreceipt", "__csrf": FormValue("__csrf", proposal).value,
                }, jar=jar, header="location")
                require(status == 303 and request(receipt_route, jar=jar)[0] == 302,
                        "Credit confirmation did not consume the private receipt.")
                destination = urlsplit(location)
                require("Image credit confirmed." in request(destination.path + "?" + destination.query, jar=jar)[1],
                        "The result did not acknowledge credit confirmation.")
                if cat_id == 1832:
                    review = f"/admin/validateimages.php?cat_id={cat_id}"
                    _, form_body, _ = request(review)
                    status, _, _ = request(review, {"action": "saveimages",
                        "__csrf": FormValue("__csrf", form_body).value, f"image_list[{image_id}]": "1"}, header="location")
                    require(status == 302, "Moderation did not approve the credited image.")
                    image_id = query(f"SELECT image_id FROM fixture_images WHERE image_name='{title}';")
                status, visible, _ = request(f"/details.php?image_id={image_id}", jar="/tmp/no-credit.cookies")
                filename = query(f"SELECT image_media_file FROM fixture_images WHERE image_id={int(image_id)};")
                require(status == 200 and "Fixture creator &#123;header&#125; &amp; Co" in visible
                        and (site / f"data/media/{cat_id}" / filename).read_bytes() == credit_jpeg,
                        "The gallery did not display the approved credit or changed the original bytes.")
            print("IPTC confirmation passed for direct upload and pending upload after moderation.")
        finally:
            credit_file.unlink(missing_ok=True)

        suppressed = direct | {"image_name": "Fixture changed before receipt", "remote_media_file": "https://fixture.invalid/hidden.png"}

        status, unavailable = submit_upload(suppressed,
            before_receipt=lambda: query("UPDATE fixture_images SET image_active=0 "
                                         "WHERE image_name='Fixture changed before receipt';"))
        require(status == 200 and "Image saved" in unavailable and "Image published" not in unavailable
                and "Direct uploads" in unavailable and "View image" not in unavailable,
                "The receipt offered a published link after the upload was deactivated.")
        name = "Fixture pending before account switch"
        status, _, location = write_upload(fields | {"image_name": name})
        require(status == 303 and "action=uploadreceipt" in location, "No receipt to check across a sign-in change.")
        receipt = urlsplit(location)
        address = receipt.path + "?" + receipt.query
        token = FormValue("__csrf", request("/logout.php", jar=jar)[1]).value
        require(request("/logout.php", {"logout": "1", "__csrf": token}, jar=jar)[0] == 303,
                "The uploader could not sign out before reusing the cookie jar.")
        token = FormValue("__csrf", request("/login.php", jar=jar)[1]).value
        require(request("/login.php", {"user_name": "otheruploadfixture", "user_password": password,
                                      "__csrf": token}, jar=jar)[0] == 302,
                "The other upload account could not sign in with the same cookie jar.")
        head, _, _ = request(address, jar=jar, head=True)
        status, foreign, _ = request(address, jar=jar)
        require(head == status == 302 and name not in foreign and 'id="fourcms-upload-result"' not in foreign,
                "A new account in the same browser could identify or open an earlier account's receipt.")
        print("Public local upload preserved colliding media, compensated errors and published indexed media.")
    finally:
        query("DELETE w FROM fixture_wordmatch w JOIN fixture_images i USING (image_id) WHERE i.cat_id IN (1832,1834);"
              " DELETE FROM fixture_images WHERE cat_id IN (1832,1834); DELETE FROM fixture_images_temp WHERE cat_id=1832;"
              " DELETE FROM fixture_categories WHERE cat_id BETWEEN 1831 AND 1834;"
              " DELETE FROM fixture_users WHERE user_id IN (1839,1840);")
        if not read_only:
            for path in (pending, original, invalid):
                path.unlink(missing_ok=True)
            for path in (media_root, thumb_root, site / "data/media/1832", site / "data/thumbnails/1832"):
                if path.exists():
                    shutil.rmtree(path)


def check_public_contributor(request, query, site, password, read_only):
    route = "/member.php"
    owner = "/tmp/public-gallery-contributor.cookies"
    visitor = "/tmp/public-gallery-comment-author.cookies"
    query("INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level,user_comments) "
          "SELECT 1841,'contributorowner','owner@example.invalid',user_password,2,0 FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level,user_comments) "
          "SELECT 1842,'contributorvisitor','visitor@example.invalid',user_password,2,2 FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_categories (cat_id,cat_name,cat_description) VALUES (1841,'Member gallery','');"
          "INSERT INTO fixture_images (image_id,cat_id,user_id,image_name,image_description,image_keywords,"
          "image_allow_comments,image_active,image_comments,image_media_file,image_thumb_file) "
          "VALUES (1841,1841,1841,'Member photo','Old description','',1,1,2,'shared.png','unique.png'),"
          "(1842,1841,1842,'Shared photo','','',1,1,0,'shared.png','');"
          "INSERT INTO fixture_comments (comment_id,image_id,user_id,user_name,comment_headline,comment_text) "
          "VALUES (1841,1841,1842,'contributorvisitor','Member feedback','Old feedback'),"
          "(1842,1841,1842,'contributorvisitor','Second comment','Additional feedback');"
          "INSERT INTO fixture_postcards (postcard_id,image_id,postcard_message) VALUES (REPEAT('a',32),1841,'Member card');")
    shared = site / "data/media/1841/shared.png"
    unique = site / "data/thumbnails/1841/unique.png"
    if not read_only:
        png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGNQCYr6csSUQTUj6cfbEwAlpAZaViqlXgAAAABJRU5ErkJggg==")
        for path in (shared, unique):
            path.parent.mkdir()
            path.parent.chmod(0o777)
            path.write_bytes(png)

    def get_form(action, field, jar=owner, path=None):
        status, body, cache = request(path or f"{route}?action={action}&{field}=1841", jar=jar)
        values = {name: FormValue(name, body).value for name in (field, "revision", "__csrf")}
        require(status == 200 and cache == "no-store" and all(values.values()),
                f"Contributor action {action} returned HTTP {status} without a complete form.")
        if action in ("editimage", "removeimage"):
            require('Member gallery · ID 1841' in body and ('class="fourcms-contributor-preview"' in body) == (not read_only)
                    and (read_only or 'src="./data/thumbnails/1841/unique.png"' in body)
                    and not re.search(r'<img[^>]+src="[^"]*shared[.]png"', body),
                    "The image action lost its identity or substituted the original for a local preview.")
        elif action == "removecomment":
            require('class="fourcms-contributor-preview"' not in body and 'class="fourcms-contributor-excerpt"' in body,
                    "Comment removal must describe the comment itself.")
        return values

    def receipt(data, message, *, submit=route, expected=None, before_open=None):
        status, body, location = request(submit, data, jar=owner, header="location")
        feedback = re.search(r'<div class="fourcms-gallery-message" role="status">(.*?)</div>', body, re.DOTALL)
        require(status == 303 and "action=contributorreceipt" in location,
                f"Contributor {data['action']} returned HTTP {status} instead of its receipt. "
                f"{feedback[1] if feedback else ''}")
        target = urlsplit(location)
        receipt_route = target.path + "?" + target.query
        if before_open is not None:
            before_open()
        if expected is not None:
            require(request(receipt_route, jar=owner, head=True)[0] == 200,
                    "A header-only check could not read the contributor receipt metadata.")
        status, body, _ = request(receipt_route, jar=owner)
        require(status == 200 and message in body and request(receipt_route, jar=owner)[0] == 302,
                f"The contributor receipt for {data['action']} did not show the result once.")
        if expected is not None:
            if expected.endswith("#comments"):
                label = "Back to discussion"
            elif "#comment" in expected:
                label = "Back to comment"
            elif expected == "/index.php#fourcms-gallery-latest" or expected.startswith("/search.php?"):
                label = "Back to new images"
            elif expected.endswith("#fourcms-spotlight-return"):
                label = "Back to featured media"
            elif expected.startswith("/top.php?"):
                label = "Back to rankings"
            elif expected.startswith("/lightbox.php?"):
                label = "Back to lightbox"
            elif expected == "/index.php":
                label = "Back to Gallery"
            else:
                label = "Back to image" if expected.startswith("/details.php") else "Back to album"
            back = re.search(r'class="fourcms-account-button" href="([^"]+)">([^<]+)</a>', body)
            require(back and html.unescape(back[1]) == "." + expected and back[2] == label,
                    f"The contributor receipt for {data['action']} led to the wrong destination.")

    def action_path(body, action, field="image_id"):
        link = re.search(rf'href="([^"]*member\.php\?action={action}&amp;{field}=1841[^"]*)"', body)
        require(link, f"The owner's detail did not provide {action}.")
        return html.unescape(link[1]).removeprefix(".")

    try:
        for name, jar in (("contributorowner", owner), ("contributorvisitor", visitor)):
            status, body, _ = request("/login.php", jar=jar)
            require(status == 200 and request("/login.php", {
                "user_name": name, "user_password": password, "__csrf": FormValue("__csrf", body).value,
            }, jar=jar)[0] == 302, f"{name} could not sign in.")

        for action, field in (("editimage", "image_id"), ("removeimage", "image_id"),
                              ("editcomment", "comment_id"), ("removecomment", "comment_id")):
            require(request(f"{route}?action={action}&{field}=1841", jar=visitor)[0] == 404,
                    f"The other member reached {action} for the owner's image.")
        detail_origin = "&from_rank=downloads&from_rank_category=1841&from_rank_image=1841"
        ranked_detail = "/details.php?image_id=1841" + detail_origin
        status, ranked, _ = request(ranked_detail, jar=owner)
        edit = action_path(ranked, "editimage")
        require(status == 200 and edit.endswith(detail_origin),
                "The owner edit link lost the ranking's album filter.")
        edit_submit = route + "?" + detail_origin[1:]
        status, editor, _ = request(edit, jar=owner)
        require(status == 200 and 'data-fourcms-keywords="fourcms-contributor-keywords-help"' in editor
                and 'templates/fourcms-keywords.js' in editor
                and 'type="hidden" name="image_allow_comments" value="0"' in editor
                and re.search(r'type="checkbox" name="image_allow_comments" value="1" checked\b', editor),
                "The own-image editor did not provide the shared keyword composer or its textarea.")
        require('href="' + html.escape("." + ranked_detail) + '"' in editor
                and 'action="' + html.escape("." + edit_submit) + '"' in editor,
                "The image editor lost its ranked detail or form destination.")
        query("UPDATE fixture_images SET image_date=UNIX_TIMESTAMP() WHERE image_id=1841;")
        status, recent, _ = request("/search.php?search_new_images=1", jar=owner)
        search_card = re.search(r'href="([^"]*details\.php\?image_id=1841[^"]*from_search_ref=[^"]*)"', recent)
        require(status == 200 and search_card, "The owner's image did not appear under New Images.")
        search_detail = html.unescape(search_card[1]).removeprefix(".")
        status, from_search, _ = request(search_detail, jar=owner)
        search_edit = action_path(from_search, "editimage")
        status, editor, _ = request(search_edit, jar=owner)
        require(status == 200 and 'href="' + html.escape("." + search_detail) + '"' in editor,
                "The editor did not return to the image's search detail.")
        request("/search.php?search_new_images=1", jar=owner)
        status, expired, _ = request(search_edit, jar=owner)
        require(status == 200 and 'href="./details.php?image_id=1841"' in expired
                and 'from_search_ref=' not in expired,
                "An old image editor linked back to a replaced search.")

        status, _, _ = request(ranked_detail, {"action": "addtolightbox", "id": "1841",
                                               "__csrf": FormValue("__csrf", ranked).value}, jar=owner)
        require(status == 302, "The owner's image could not be saved to the Lightbox.")
        status, saved, _ = request("/lightbox.php?from_lightbox_size=1", jar=owner)
        saved_card = re.search(r'href="([^"]*details\.php\?image_id=1841[^"]*from_lightbox_page=[^"]*)"', saved)
        require(status == 200 and saved_card, "The owner's image was missing from the first Lightbox page.")
        saved_detail = html.unescape(saved_card[1]).removeprefix(".")
        status, from_saved, _ = request(saved_detail, jar=owner)
        status, editor, _ = request(action_path(from_saved, "editimage"), jar=owner)
        require(status == 200 and 'href="' + html.escape("." + saved_detail) + '"' in editor,
                "The editor did not return to the image's Lightbox detail.")
        query("UPDATE fixture_images SET image_active=0 WHERE image_id=1841;")
        try:
            status, inactive, _ = request(edit, jar=owner)
            require(status == 200 and 'Member gallery · ID 1841' in inactive
                    and 'class="fourcms-contributor-preview"' not in inactive,
                    "An inactive image exposed a preview or lost its identification.")
        finally:
            query("UPDATE fixture_images SET image_active=1 WHERE image_id=1841;")
        query("UPDATE fixture_categories SET auth_viewimage=9 WHERE cat_id=1841;")
        try:
            status, revoked, _ = request(edit, jar=owner)
            require(status == 404 and 'class="fourcms-contributor-preview"' not in revoked
                    and 'class="fourcms-contributor-reference"' not in revoked,
                    "Revoking album access left the contributor preview or record identity available.")
        finally:
            query("UPDATE fixture_categories SET auth_viewimage=0 WHERE cat_id=1841;")
        image = get_form("editimage", "image_id") | {
            "action": "updateimage", "image_name": "Member's north {header}", "image_description": "<em>New field</em>",
            "image_keywords": "membertestingterm, Blue hour, membertestingterm", "image_allow_comments": ["0", "1"],
        }
        require(request(route + "?action=deleteimage&image_id=1841", jar=owner)[0] == 405,
                "Deleting a public image accepted GET.")
        require(request(route, {key: value for key, value in image.items() if key != "__csrf"}, jar=owner)[0] == 403,
                "The contributor form accepted a missing CSRF token.")
        query("UPDATE fixture_images SET image_description='Someone updated this' WHERE image_id=1841;")
        require(request(route, image, jar=owner)[0] == 409
                and query("SELECT image_description FROM fixture_images WHERE image_id=1841;") == "Someone updated this",
                "Saving an older contributor form overwrote an intervening change.")
        image |= get_form("editimage", "image_id")
        status, body, _ = request(edit_submit, image | {"image_name": "", "image_description": "Keep this draft",
                                                  "image_allow_comments": "0"}, jar=owner)
        require(status == 422 and "Keep this draft" in body
                and 'href="' + html.escape("." + ranked_detail) + '"' in body
                and 'aria-invalid="true" aria-describedby="fourcms-contributor-image_name-error"' in body
                and 'id="fourcms-contributor-image_name-error">Fill in this field.' in body
                and body.count('aria-invalid="true"') == 1
                and 'action="' + html.escape("." + edit_submit) + '"' in body
                and 'type="checkbox" name="image_allow_comments" value="1"' in body
                and not re.search(r'type="checkbox" name="image_allow_comments" value="1" checked\b', body)
                and query("SELECT image_allow_comments FROM fixture_images WHERE image_id=1841;") == "1",
                "The invalid contributor form lost its draft comment choice or saved it prematurely.")
        query("UPDATE fixture_settings SET setting_value='0' WHERE setting_name='user_edit_image';")
        require(request(route, image, jar=owner)[0] == 404, "Disabling edits did not revoke the existing image form.")
        get_form("removeimage", "image_id")
        query("UPDATE fixture_settings SET setting_value='1' WHERE setting_name='user_edit_image';")
        receipt(image, "Image edited", submit=edit_submit, expected=ranked_detail)
        stored = query("SELECT CONCAT(image_name,'|',image_description,'|',image_keywords) FROM fixture_images WHERE image_id=1841;")
        indexed = query("SELECT COUNT(*) FROM fixture_wordmatch JOIN fixture_wordlist USING (word_id) "
                        "WHERE image_id=1841 AND keys_match=1 AND word_text IN ('membertestingterm','blue hour');")
        require(stored == "Member's north {header}|&lt;em&gt;New field&lt;/em&gt;|membertestingterm,Blue hour" and indexed == "2",
                f"The contributor image update lost literal text or its index: {stored!r}, index count {indexed}.")
        query("UPDATE fixture_images SET image_active=0 WHERE image_id=1841;")
        status, inactive, _ = request(edit, jar=owner)
        inactive_form = {name: FormValue(name, inactive).value for name in ("image_id", "revision", "__csrf")}
        require(status == 200 and all(inactive_form.values()), "The inactive image's edit form could not be submitted.")
        receipt(image | inactive_form, "Image edited", submit=edit_submit, expected=ranked_detail,
                before_open=lambda: query("UPDATE fixture_images SET image_active=1 WHERE image_id=1841;"))

        discussion = "/details.php?image_id=1841"
        discussion_feed = "/rss.php?action=comments&image_id=1841"
        require('class="fourcms-detail-comments"' in request(discussion, jar=visitor)[1],
                "Submitting a checked comments box did not keep the discussion visible.")
        status, feed, _ = request(discussion_feed, jar=visitor)
        require(status == 200 and ElementTree.fromstring(feed).find(".//item") is not None,
                "The visible discussion did not have an accessible comment feed.")
        image |= get_form("editimage", "image_id")
        receipt(image | {"image_allow_comments": "0"}, "Image edited")
        status, hidden, _ = request(discussion, jar=visitor)
        require(status == 200 and 'class="fourcms-detail-comments"' not in hidden
                and query("SELECT image_allow_comments,image_comments FROM fixture_images WHERE image_id=1841;") == "0\t2",
                "Clearing the checkbox exposed the discussion or changed its stored comments.")
        status, feed, _ = request(discussion_feed, jar=visitor)
        require(status == 200 and ElementTree.fromstring(feed).find(".//item") is None,
                "The comment feed stayed available after the image owner hid the discussion.")
        image |= get_form("editimage", "image_id")
        receipt(image, "Image edited")
        require('class="fourcms-detail-comments"' in request(discussion, jar=visitor)[1],
                "Re-enabling comments did not restore the discussion.")

        status, ranked, _ = request(ranked_detail, jar=owner)
        edit_comment = action_path(ranked, "editcomment", "comment_id")
        status, editor, _ = request(edit_comment, jar=owner)
        require(status == 200 and edit_comment.endswith(detail_origin)
                and 'href="' + html.escape("." + ranked_detail + "#comment1841") + '"' in editor,
                "The comment editor did not return to its comment from the ranking.")
        comment = get_form("editcomment", "comment_id", path=edit_comment) | {
            "action": "updatecomment", "comment_headline": "Updated by the image owner", "comment_text": "[b]Updated[/b] <em>literal</em>",
        }
        status, invalid_comment, _ = request(edit_submit, comment | {"comment_headline": ""}, jar=owner)
        require(status == 422 and 'href="' + html.escape("." + ranked_detail + "#comment1841") + '"' in invalid_comment
                and 'aria-invalid="true" aria-describedby="fourcms-contributor-comment_headline-error"' in invalid_comment
                and 'id="fourcms-contributor-comment_headline-error">Fill in this field.' in invalid_comment
                and invalid_comment.count('aria-invalid="true"') == 1 and "[b]Updated[/b]" in invalid_comment,
                "An invalid comment form lost its field feedback, draft or return to its comment.")
        status, corrections, _ = request(edit_submit, comment | {
            "comment_headline": "Word " * 60, "comment_text": "<" * 17000,
        }, jar=owner)
        require(status == 422 and 'id="fourcms-contributor-comment_headline-error">Enter up to 255 characters' in corrections
                and 'id="fourcms-contributor-comment_text-error">Shorten this entry' in corrections
                and corrections.count('aria-invalid="true"') == 2,
                "The comment editor did not distinguish its title and storage limits.")
        receipt(comment, "Comment edited", submit=edit_submit, expected=ranked_detail + "#comment1841")
        require(query("SELECT CONCAT(user_id,'|',comment_text) FROM fixture_comments WHERE comment_id=1841;")
                == "1842|[b]Updated[/b] &lt;em&gt;literal&lt;/em&gt;",
                "Moderating a comment changed attribution or failed to preserve literal text and BBCode.")
        try:
            comment |= get_form("editcomment", "comment_id", path=edit_comment)
            receipt(comment | {"comment_headline": "Reviewed discussion"}, "Comment edited",
                    submit=edit_submit, expected=ranked_detail,
                    before_open=lambda: query("UPDATE fixture_images SET image_allow_comments=0 WHERE image_id=1841;"))
        finally:
            query("UPDATE fixture_images SET image_allow_comments=1 WHERE image_id=1841;")
        query("INSERT INTO fixture_comments (comment_id,image_id,user_id,user_name,comment_headline,comment_text) "
              "VALUES (1843,1841,1842,'contributorvisitor','Temporary comment','Temporary text');"
              "UPDATE fixture_images SET image_comments=3 WHERE image_id=1841;"
              "UPDATE fixture_users SET user_comments=3 WHERE user_id=1842;")
        concurrent_edit = route + "?action=editcomment&comment_id=1843" + detail_origin
        concurrent_comment = get_form("editcomment", "comment_id", path=concurrent_edit)

        def remove_before_receipt():
            remove_other = get_form("removecomment", "comment_id", path=route + "?action=removecomment&comment_id=1843")
            status, _, _ = request(route, remove_other | {"action": "deletecomment"}, jar=owner)
            require(status == 303, "The concurrent moderation tab could not remove the temporary comment.")

        receipt(comment | concurrent_comment, "Comment edited", submit=edit_submit,
                expected=ranked_detail + "#comments", before_open=remove_before_receipt)
        status, from_saved, _ = request(saved_detail, jar=owner)
        remove_comment_path = action_path(from_saved, "removecomment", "comment_id")
        status, confirmation, _ = request(remove_comment_path, jar=owner)
        cancel = re.search(r'href="([^"]*details\.php\?image_id=1841[^"]*)">Cancel</a>', confirmation)
        require(status == 200 and cancel and urlsplit(html.unescape(cancel[1])).fragment == "comment1841"
                and parse_qs(urlsplit(html.unescape(cancel[1])).query) == parse_qs(urlsplit(saved_detail).query),
                "Cancelling comment removal lost the saved-media discussion.")
        comment_submit = route + "?" + urlsplit(remove_comment_path).query.split("&", 2)[2]
        remove_comment = get_form("removecomment", "comment_id", path=remove_comment_path) | {"action": "deletecomment"}
        query("UPDATE fixture_settings SET setting_value='0' WHERE setting_name='user_delete_comments';")
        require(request(comment_submit, remove_comment, jar=owner)[0] == 404,
                "Disabling comment deletion did not revoke an existing confirmation.")
        get_form("editcomment", "comment_id")
        query("UPDATE fixture_settings SET setting_value='1' WHERE setting_name='user_delete_comments';")
        receipt(remove_comment, "Comment deleted", submit=comment_submit, expected=saved_detail + "#comments")
        status, discussion_after, _ = request(saved_detail, jar=owner)
        require(status == 200 and 'id="comments"' in discussion_after and 'id="comment1841"' not in discussion_after
                and 'id="comment1842"' in discussion_after,
                "The discussion did not show the remaining comment after removal.")
        require(query("SELECT image_comments FROM fixture_images WHERE image_id=1841;") == "1"
                and query("SELECT user_comments FROM fixture_users WHERE user_id=1842;") == "1",
                "Public comment deletion did not recalculate both counters.")

        image |= get_form("editimage", "image_id")
        receipt(image | {"image_name": "Western harbour"}, "Image edited")
        home_edit = route + "?from_home=latest"
        image |= get_form("editimage", "image_id", path=home_edit + "&action=editimage&image_id=1841")
        try:
            receipt(image | {"image_name": "Western harbour"}, "Image edited", submit=home_edit,
                    expected="/index.php#fourcms-gallery-latest",
                    before_open=lambda: query("UPDATE fixture_images SET image_active=0 WHERE image_id=1841;"))
        finally:
            query("UPDATE fixture_images SET image_active=1 WHERE image_id=1841;")
        featured_edit = route + "?from_spotlight=1841"
        image |= get_form("editimage", "image_id", path=featured_edit + "&action=editimage&image_id=1841")
        try:
            receipt(image | {"image_name": "Western harbour"}, "Image edited", submit=featured_edit,
                    expected="/index.php?feature=1841#fourcms-spotlight-return",
                    before_open=lambda: query("UPDATE fixture_images SET image_active=0 WHERE image_id=1841;"))
            status, unavailable, _ = request("/index.php?feature=1841", jar=owner)
            require(status == 200 and 'id="fourcms-feature-unavailable"' in unavailable
                    and 'Western harbour' not in unavailable,
                    "The editing receipt returned to a spotlight that still showed unpublished media.")
        finally:
            query("UPDATE fixture_images SET image_active=1 WHERE image_id=1841;")
        status, recent, _ = request("/search.php?search_new_images=1", jar=owner)
        new_image_card = re.search(r'href="([^"]*details\.php\?image_id=1841[^"]*from_search_ref=[^"]*)"', recent)
        require(status == 200 and new_image_card, "The edited image was not found in New Images.")
        search_detail = html.unescape(new_image_card[1]).removeprefix(".")
        status, from_search, _ = request(search_detail, jar=owner)
        search_edit = action_path(from_search, "editimage")
        origin_query = parse_qs(urlsplit(search_detail).query)
        search_submit = route + "?" + urlencode({
            name: value[0] for name, value in parse_qs(urlsplit(search_edit).query).items()
            if name not in ("action", "image_id")
        })
        origin_page = int(origin_query["from_search_page"][0])
        search_return = "/search.php?show_result=1&" + urlencode({
            "from_search_size": origin_query["from_search_size"][0],
            "from_search_ref": origin_query["from_search_ref"][0],
        }) + (f"&page={origin_page}" if origin_page > 1 else "") + "&return_image=1841#fourcms-search-return"
        image |= get_form("editimage", "image_id", path=search_edit)
        try:
            receipt(image | {"image_name": "Western harbour"}, "Image edited", submit=search_submit,
                    expected=search_return,
                    before_open=lambda: query("UPDATE fixture_images SET image_active=0 WHERE image_id=1841;"))
            status, missing, _ = request(search_return.split("#")[0], jar=owner)
            require(status == 200 and 'id="fourcms-search-return-message"' in missing
                    and 'Western harbour' not in missing,
                    "The edit receipt exposed an unpublished search result or lost its feedback.")
        finally:
            query("UPDATE fixture_images SET image_active=1 WHERE image_id=1841;")
        album_path = "/categories.php?cat_id=1841&page=2&from_album_size=1"
        status, album, _ = request(album_path, jar=owner)
        album_card = re.search(r'href="([^"]*details\.php\?image_id=1841[^"]*from_album_size=1[^"]*)"', album)
        require(status == 200 and album_card, "Page two of the fixture album did not link to the owned image.")
        album_detail = html.unescape(album_card[1]).removeprefix(".")
        status, from_album, _ = request(album_detail, jar=owner)
        remove = action_path(from_album, "removeimage")
        album_origin = "page=2&from_album_size=1&from_album_category=1841&from_album_image=1841"
        remove_submit = route + "?" + album_origin
        require(status == 200 and remove.endswith("&" + album_origin),
                "The owner removal link lost the album page, size or originating card.")
        status, confirmation, _ = request(remove, jar=owner)
        cancel = re.search(r'href="([^"]*details\.php\?image_id=1841[^"]*)">Cancel</a>', confirmation)
        require(status == 200 and cancel
                and parse_qs(urlsplit(html.unescape(cancel[1])).query) == parse_qs(urlsplit(album_detail).query),
                "Cancelling image removal would lose the album context.")
        remove_image = get_form("removeimage", "image_id", path=remove) | {"action": "deleteimage"}
        query("CREATE TRIGGER reject_contributor_delete BEFORE DELETE ON fixture_postcards FOR EACH ROW "
              "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'contributor fixture';")
        try:
            status, body, _ = request(route, remove_image, jar=owner)
            require(status == 500 and "previous version was preserved" in body
                    and query("SELECT COUNT(*) FROM fixture_images WHERE image_id=1841 AND image_comments=1;") == "1"
                    and query("SELECT COUNT(*) FROM fixture_comments WHERE comment_id=1842;") == "1"
                    and (read_only or (shared.exists() and unique.exists())),
                    "A failed dependency deletion did not restore the affected image and comment.")
        finally:
            query("DROP TRIGGER reject_contributor_delete;")
        album_return = album_path + "&return_image=1841#fourcms-album-return"
        receipt(remove_image, "Image deleted", submit=remove_submit, expected=album_return)
        status, visible_album, _ = request(album_return.split("#")[0], jar=owner)
        require(status == 200 and "Shared photo" in visible_album
                and 'class="fourcms-gallery-category-page"' in visible_album
                and 'id="fourcms-album-return" tabindex="-1">This image is no longer on this album page.' in visible_album
                and 'details.php?image_id=1841' not in visible_album,
                "The album did not show an available page after the last item on page two was deleted.")
        for table in ("images", "comments", "postcards", "wordmatch"):
            require(query(f"SELECT COUNT(*) FROM fixture_{table} WHERE image_id=1841;") == "0",
                    f"The deleted contributor image retained rows in {table}.")
        require(query("SELECT user_comments FROM fixture_users WHERE user_id=1842;") == "0"
                and query("SELECT COUNT(*) FROM fixture_wordlist WHERE word_text='membertestingterm';") == "0"
                and (read_only or (shared.exists() and not unique.exists())),
                "Image deletion lost a shared file, retained a unique file, or left stale counters or words.")
        ranked_return = "/top.php?rank=downloads&cat_id=1841&return_image=1843#fourcms-ranking-return"
        ranked_submit = route + "?from_rank=downloads&from_rank_category=1841&from_rank_image=1843"
        for revoke in (False, True):
            query("INSERT INTO fixture_images (image_id,cat_id,user_id,image_name,image_description,image_keywords,"
                  "image_active,image_media_file) "
                  "VALUES (1843,1841,1841,'Ranked removal fixture','','',1,'shared.png');")
            _, confirmation, _ = request(ranked_submit + "&action=removeimage&image_id=1843", jar=owner)
            deletion = {name: FormValue(name, confirmation).value for name in ("image_id", "revision", "__csrf")}
            require(all(deletion.values()), "A ranked card did not lead to an owner removal form.")
            receipt(deletion | {"action": "deleteimage"}, "Image deleted", submit=ranked_submit,
                    expected="/index.php" if revoke else ranked_return,
                    before_open=(lambda: query("UPDATE fixture_categories SET auth_viewcat=9 WHERE cat_id=1841;"))
                    if revoke else None)
            if not revoke:
                _, remaining, _ = request(ranked_return.split("#")[0], jar=owner)
                require('id="fourcms-ranking-return-message"' in remaining and "Shared photo" in remaining
                        and 'image_id=1843' not in remaining,
                        "The removal receipt did not return to a truthful missing-card notice in the filtered ranking.")
        query("UPDATE fixture_categories SET auth_viewcat=0 WHERE cat_id=1841;"
              "INSERT INTO fixture_images (image_id,cat_id,user_id,image_name,image_description,image_keywords,"
              "image_active,image_media_file) "
              "VALUES (1843,1841,1841,'Saved removal fixture','','',1,'shared.png');"
              "UPDATE fixture_lightboxes SET lightbox_image_ids='1843' WHERE user_id=1841;")
        saved_submit = route + "?mode=lightbox&from_lightbox_page=1&from_lightbox_size=1&from_lightbox_image=1843"
        _, confirmation, _ = request(saved_submit + "&action=removeimage&image_id=1843", jar=owner)
        deletion = {name: FormValue(name, confirmation).value for name in ("image_id", "revision", "__csrf")}
        require(all(deletion.values()), "A saved card did not lead to an owner removal form.")
        saved_return = "/lightbox.php?from_lightbox_size=1&return_image=1843#fourcms-lightbox-return"
        receipt(deletion | {"action": "deleteimage"}, "Image deleted", submit=saved_submit, expected=saved_return)
        _, saved_after_removal, _ = request(saved_return.split("#")[0], jar=owner)
        require('id="fourcms-lightbox-return" tabindex="-1">This image is no longer on this page' in saved_after_removal
                and 'image_id=1843' not in saved_after_removal,
                "The deletion receipt did not return to a truthful missing-card notice in the Lightbox.")
    finally:
        query("DELETE FROM fixture_lightboxes WHERE user_id=1841;"
              "DELETE FROM fixture_wordmatch WHERE image_id=1841;"
              "DELETE FROM fixture_postcards WHERE image_id=1841;"
              "DELETE FROM fixture_comments WHERE image_id=1841;"
              "DELETE FROM fixture_images WHERE image_id IN (1841,1842,1843);"
              "DELETE FROM fixture_categories WHERE cat_id=1841;"
              "DELETE FROM fixture_users WHERE user_id IN (1841,1842);"
              "UPDATE fixture_settings SET setting_value='1' WHERE setting_name IN ('user_edit_image','user_delete_comments');")
        if not read_only:
            for path in (shared, unique):
                path.unlink(missing_ok=True)
                path.parent.rmdir()


def check_smtp_acceptance(web):
    execute(["docker", "exec", "-d", web, "php", "-r", """
        $server = stream_socket_server('tcp://127.0.0.1:25');
        if (!$server) exit(1);
        touch('/tmp/fourcms-smtp-fixture-ready');
        $client = stream_socket_accept($server, 8);
        if (!$client) exit(1);
        stream_set_timeout($client, 8);
        fwrite($client, "220 fixture\r\n");
        while (($line = fgets($client)) !== false) {
            if (rtrim($line) === 'DATA') {
                fwrite($client, "354 send content\r\n");
                while (($message = fgets($client)) !== false) {
                    if (rtrim($message) === '.') {
                        fwrite($client, "250 accepted\r\n");
                        fclose($client);
                        exit;
                    }
                }
                exit(1);
            }
            fwrite($client, "250 ok\r\n");
        }
        """])
    wait_for(lambda: subprocess.run(
        ["docker", "exec", web, "test", "-f", "/tmp/fourcms-smtp-fixture-ready"],
        stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, check=False,
    ).returncode == 0, "isolated SMTP fixture")
    accepted = execute(["docker", "exec", "-u", "www-data", web, "php", "-r", """
        define('ROOT_PATH', '/var/www/html/');
        $config = ['site_email' => 'site@example.invalid', 'use_smtp' => 1, 'smtp_host' => '127.0.0.1'];
        $lang = ['charset' => 'UTF-8'];
        require ROOT_PATH . 'includes/email.php';
        require ROOT_PATH . 'includes/fourcms-gallery-mail.php';
        $mail = new Email();
        $mail->set_from($config['site_email']);
        $mail->set_to('recipient@example.invalid');
        $mail->set_subject('SMTP acceptance fixture');
        $mail->set_simple_body('Synthetic message');
        echo fourcmsGallerySendMail($mail, 'fixture') ? 'accepted' : 'failed';
        """])
    require(accepted == "accepted", "A missing SMTP QUIT reply invalidated an accepted message.")


def check_public_postcard(request, query, web, site):
    jar = "/tmp/public-gallery-postcard.cookies"
    viewer = "/tmp/public-gallery-postcard-viewer.cookies"
    route = "/postcards.php?image_id=1838"
    thumbnail = site / "data/thumbnails/1838"
    thumbnail.mkdir()
    (thumbnail / "postcard.png").write_bytes(base64.b64decode(
        "iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGNQCYr6csSUQTUj6cfbEwAlpAZaViqlXgAAAABJRU5ErkJggg=="
    ))
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description,auth_viewcat,auth_viewimage,auth_sendpostcard) "
          "VALUES (1838,'Card collection','',0,0,0); INSERT INTO fixture_images "
          "(image_id,cat_id,user_id,image_name,image_description,image_keywords,image_thumb_file,image_active) "
          "VALUES (1838,1838,1,'Card image','','','postcard.png',1),"
          "(1839,1838,1,'Second card image','','','postcard.png',1);")
    mail_root = "/run/fourcms-recovery"

    def find_mail():
        return execute(["docker", "exec", web, "find", mail_root, "-maxdepth", "1", "-name", "mail-*"]).splitlines()

    def destination(body, script, image_id, *, attribute="href"):
        link = re.search(rf'{attribute}="([^"]*{script}\.php\?image_id={image_id}(?:&[^"#]*)?(?:#[^"]*)?)"', body)
        require(link, f"The E-Card flow did not render a {script} destination for image {image_id}.")
        params = parse_qsl(urlsplit(html.unescape(link[1])).query)
        return f"/{script}.php?" + urlencode([(key, value) for key, value in params if key != "sessionid"])

    before_mail = set(find_mail())
    try:
        status, ranking, _ = request("/top.php?rank=downloads&cat_id=1838", jar=jar)
        require(status == 200, "The fixture ranking did not open.")
        ranked_detail = destination(ranking, "details", 1838)
        status, detail, _ = request(ranked_detail, jar=jar)
        ranked_route = destination(detail, "postcards", 1838)
        expected_ranking_context = {
            "image_id": ["1838"],
            "from_rank": ["downloads"],
            "from_rank_category": ["1838"],
            "from_rank_image": ["1838"],
        }
        require(status == 200 and parse_qs(urlsplit(ranked_detail).query) == expected_ranking_context
                and parse_qs(urlsplit(ranked_route).query) == expected_ranking_context,
                "The ranking link or E-Card action lost the category, metric or originating image.")

        album_detail = "/details.php?image_id=1839&page=2&from_album_size=1"
        status, detail, _ = request(album_detail, jar=jar)
        require(status == 200 and destination(detail, "postcards", 1839)
                == "/postcards.php?image_id=1839&page=2&from_album_size=1",
                "The detail did not keep its album page in the E-Card action.")

        query("UPDATE fixture_images SET image_date=UNIX_TIMESTAMP() WHERE image_id IN (1838,1839);")
        request("/search.php?search_new_images=1", jar=jar)
        status, results, _ = request("/search.php?show_result=1", jar=jar)
        require(status == 200, "The New Images results did not open.")
        search_detail = destination(results, "details", 1838)
        status, detail, _ = request(search_detail, jar=jar)
        search_route = destination(detail, "postcards", 1838)
        status, search_compose, _ = request(search_route, jar=jar)
        params = parse_qs(urlsplit(search_detail).query)
        require(status == 200 and params.get("from_search_ref") and params.get("mode") == ["search"]
                and destination(search_compose, "details", 1838) == search_detail,
                "The E-Card compose screen lost its active search.")

        status, compose, cache = request(route, jar=jar)
        csrf = FormValue("__csrf", compose).value
        require(status == 200 and csrf and cache == "no-store" and 'class="fourcms-account-form fourcms-postcard-compose"' in compose
                and 'src="./data/thumbnails/1838/postcard.png"' in compose,
                "The E-Card compose form did not open.")
        require(request(route + "&action=sendcard", jar=jar)[0] == 405, "The E-Card sender accepted GET.")
        fields = {"action": "previewcard", "image_id": "1838", "bg_color": "#ffffff", "border_color": "#24594e",
                  "font_color": "#202020", "font_face": "verdana", "sender_name": "Bëa $1 \\ Nord",
                  "sender_email": "sender@example.invalid", "recipient_name": "Anne",
                  "recipient_email": "postcard-review@example.invalid", "headline": "Grüße aus der Galerie",
                  "message": "A literal <em>word</em>, [b]text[/b] and {header}.\nA path \\ \"north\".", "__csrf": csrf}
        status, search_preview, _ = request(search_route, fields, jar=jar)
        require(status == 200 and destination(search_preview, "details", 1838) == search_detail,
                "The E-Card preview lost its active search.")
        request("/search.php?search_new_images=1", jar=jar)
        status, expired_search, _ = request(search_route, jar=jar)
        require(status == 200 and destination(expired_search, "details", 1838) == "/details.php?image_id=1838",
                "An old E-Card return picked up an unrelated search.")

        route = ranked_route
        status, invalid, _ = request(route, fields | {"recipient_email": "wrong", "headline": ""}, jar=jar)
        require(status == 422 and invalid.count('id="fourcms-postcard-step"') == 1
                and 'role="alert" id="fourcms-postcard-step" tabindex="-1"' in invalid
                and 'href="#fourcms-postcard-recipient_email"' in invalid
                and 'href="#fourcms-postcard-headline"' in invalid
                and 'aria-describedby="fourcms-postcard-recipient_email-error" aria-invalid="true"' in invalid
                and FormValue("recipient_email", invalid).value == "wrong",
                "The E-Card form did not identify both invalid fields and preserve the address.")
        require(destination(invalid, "details", 1838) == ranked_detail,
                "The invalid E-Card form lost its ranking context.")
        status, contrast, _ = request(route, fields | {"font_color": "#ffffff"}, jar=jar)
        require(status == 422 and all(f'href="#fourcms-postcard-{field}"' in contrast
                    for field in ("bg_color", "font_color")) and 'href="#fourcms-postcard-border_color"' not in contrast,
                "The E-Card form did not identify the two colors that caused low contrast.")
        status, preview, _ = request(route, fields, jar=jar)
        draft = FormValue("postcard_draft", preview).value
        token = FormValue("__csrf", preview).value
        require(status == 200 and draft and token and '<h2 id="fourcms-postcard-step" tabindex="-1">' in preview
                and '<em>word</em>' not in preview and '&lt;em&gt;word&lt;/em&gt;' in preview
                and "&#123;header&#125;" in preview
                and 'postcard-review@example.invalid' not in preview and "Grüße aus der Galerie" in preview
                and re.search(r'href="[^"]*details\.php\?image_id=1838[^"]*">Back to image</a>', preview)
                and destination(preview, "details", 1838) == ranked_detail,
                "The preview lost the draft or showed markup or addresses.")
        send = {"action": "sendcard", "image_id": "1838", "postcard_draft": draft, "__csrf": token}
        require(request(route, {key: value for key, value in send.items() if key != "__csrf"}, jar=jar)[0] == 403,
                "The E-Card sender accepted missing CSRF.")
        status, edited, _ = request("/postcards.php?image_id=1838&page=5&from_album_size=1",
                                    send | {"modifycard": "1"}, jar=jar)
        require(status == 200 and fields["recipient_email"] in edited and fields["sender_name"] in edited
                and destination(edited, "postcards", 1838, attribute="action") == ranked_route,
                "Editing the E-Card preview lost its literal sender values.")
        require(request(route, send, jar=jar)[0] == 409, "The edit left its previous draft usable for sending.")
        status, preview, _ = request(route, fields, jar=jar)
        send["postcard_draft"] = FormValue("postcard_draft", preview).value
        send["__csrf"] = FormValue("__csrf", preview).value
        require(status == 200 and send["postcard_draft"], "The edited card could not be previewed again.")
        status, invalid_captcha, _ = request(route, send, jar=jar)
        require(status == 422 and 'href="#captcha_input"' in invalid_captcha
                and 'aria-describedby="fourcms-postcard-captcha-help captcha_input-error" aria-invalid="true"' in invalid_captcha
                and invalid_captcha.count('id="fourcms-postcard-step"') == 1
                and query("SELECT COUNT(*) FROM fixture_postcards WHERE image_id=1838;") == "0",
                "The E-Card sender accepted missing CAPTCHA or lost the target for correction.")
        require(request("/captcha.php", jar=jar, binary=True)[0] == 200, "The E-Card CAPTCHA image failed.")
        send["captcha"] = "bbbbbb"
        lock = hashlib.sha256(b"fresh_setup:4cms-review:fixture_images_temp").hexdigest()
        with ThreadPoolExecutor(max_workers=1) as pool:
            held = pool.submit(query, f"SELECT GET_LOCK('{lock}', 0); DO SLEEP(4);")
            wait_for(lambda: query(f"SELECT IS_USED_LOCK('{lock}') IS NOT NULL") == "1", "the E-Card write lock")
            status, busy, _ = request(route, send, jar=jar)
            require(status == 409 and "Try again from this preview" in busy and "&lt;a href=javascript:" not in busy
                    and FormValue("postcard_draft", busy).value == send["postcard_draft"]
                    and query("SELECT COUNT(*) FROM fixture_postcards WHERE image_id=1838;") == "0",
                    "The E-Card write lock lost the preview, displayed markup or stored a card.")
            held.result()
        require(request("/captcha.php", jar=jar, binary=True)[0] == 200, "The CAPTCHA could not be reloaded after a busy write.")
        template = site / "lang/english/email/postcard_message.html"
        hidden_template = template.with_suffix(".missing-fixture")
        template.rename(hidden_template)
        try:
            status, failed, _ = request(route, send, jar=jar)
            initial = query("SELECT postcard_id FROM fixture_postcards WHERE image_id=1838;")
            require(status == 502 and "Mail delivery could not be confirmed" in failed
                    and FormValue("postcard_draft", failed).value == send["postcard_draft"] and len(initial) == 32,
                    "A missing E-Card mail template did not keep a retryable draft.")
        finally:
            hidden_template.rename(template)
        require(request("/captcha.php", jar=jar, binary=True)[0] == 200, "The retry CAPTCHA could not be loaded.")
        marker = mail_root + "/fail-mail"
        execute(["docker", "exec", web, "touch", marker])
        try:
            status, failed, _ = request(route, send, jar=jar)
            require(status == 502 and "Mail delivery could not be confirmed" in failed
                    and FormValue("postcard_draft", failed).value == send["postcard_draft"]
                    and query("SELECT postcard_id FROM fixture_postcards WHERE image_id=1838;") == initial
                    and set(find_mail()) == before_mail,
                    "The E-Card reported success after failed mail or lost its saved draft.")
        finally:
            execute(["docker", "exec", web, "rm", "-f", marker])
        require(request("/captcha.php", jar=jar, binary=True)[0] == 200, "The retry CAPTCHA could not be loaded.")
        status, _, location = request(route, send, jar=jar, header="location")
        require(status == 303 and "action=receipt" in location and urlsplit(location).fragment == "fourcms-postcard-step"
                and query("SELECT postcard_id FROM fixture_postcards WHERE image_id=1838;") == initial,
                "A successful retry did not reuse the original E-Card.")
        received = set(find_mail()) - before_mail
        require(len(received) == 1, "The retry did not hand off one E-Card email.")
        delivered = received.pop()
        message = execute(["docker", "exec", web, "cat", delivered])
        require("To: postcard-review@example.invalid" in message and "Reply-To: sender@example.invalid" in message
                and "postcards.php?postcard_id=" + initial in message and "sessionid=" not in message
                and fields["sender_name"] in message and "A literal" not in message and "from_rank" not in message,
                "The E-Card email did not contain the intended link and reply address.")
        require(request(route, send, jar=jar)[0] == 409, "The E-Card draft could be sent twice.")
        require(set(find_mail()) == before_mail | {delivered}, "Replaying an E-Card draft sent another email.")
        execute(["docker", "exec", web, "rm", "-f", delivered])
        target = urlsplit(location)
        first_receipt = target.path + "?" + target.query
        second_route = "/postcards.php?image_id=1839&page=2&from_album_size=1"
        status, second_preview, _ = request(second_route, fields | {"image_id": "1839"}, jar=jar)
        require(status == 200 and FormValue("postcard_draft", second_preview).value
                and destination(second_preview, "details", 1839) == album_detail,
                "The second E-Card draft did not open.")
        require(request("/captcha.php", jar=jar, binary=True)[0] == 200, "The second E-Card CAPTCHA failed.")
        before_second_send = set(find_mail())
        status, _, location = request(second_route, send | {"image_id": "1839",
            "postcard_draft": FormValue("postcard_draft", second_preview).value,
            "__csrf": FormValue("__csrf", second_preview).value}, jar=jar, header="location")
        target = urlsplit(location)
        second_receipt = target.path + "?" + target.query
        require(status == 303 and second_receipt != first_receipt
                and request(first_receipt, jar=viewer)[0] == 302,
                "Receipt destinations were shared across drafts or sessions.")
        require(request(first_receipt, jar=jar, head=True)[0] == 200,
                "The E-Card receipt did not accept a header-only request.")
        status, receipt, _ = request(first_receipt, jar=jar)
        require(status == 200 and "Your eCard has been sent" in receipt and destination(receipt, "details", 1838) == ranked_detail
                and 'role="status" id="fourcms-postcard-step" tabindex="-1"' in receipt
                and "details.php?image_id=1839" not in receipt and request(first_receipt, jar=jar)[0] == 302,
                "The first E-Card receipt had the wrong image or could be reused.")
        query("UPDATE fixture_images SET image_active=0 WHERE image_id=1839;")
        status, receipt, _ = request(second_receipt, jar=jar)
        require(status == 200 and "Your eCard has been sent" in receipt and "details.php?image_id=1839" not in receipt
                and "details.php?image_id=1838" not in receipt,
                "The second receipt was lost or offered a return to the inactive image.")
        second_card_id = query("SELECT postcard_id FROM fixture_postcards WHERE image_id=1839;")
        second_messages = set(find_mail()) - before_second_send
        require(len(second_messages) == 1 and len(second_card_id) == 32, "The second card did not produce one email.")
        delivered = second_messages.pop()
        message = execute(["docker", "exec", web, "cat", delivered])
        require("To: postcard-review@example.invalid" in message and "postcards.php?postcard_id=" + second_card_id in message,
                "The second email did not identify its recipient and card.")
        execute(["docker", "exec", web, "rm", "-f", delivered])
        card_route = "/postcards.php?postcard_id=" + initial
        status, card, referrer = request(card_route, jar=viewer, header="referrer-policy")
        require(status == 200 and referrer == "no-referrer" and "Card image" in card
                and "A literal &lt;em&gt;word&lt;/em&gt;" in card and "&#123;header&#125;" in card
                and "postcard-review@example.invalid" not in card
                and "sender@example.invalid" not in card and destination(card, "details", 1838) == "/details.php?image_id=1838",
                "The recipient view exposed private fields or the sender's browsing context.")
        query("UPDATE fixture_categories SET auth_viewimage=9 WHERE cat_id=1838;")
        status, blocked, _ = request(card_route, jar=viewer)
        require(status == 404 and "Card image" not in blocked and "Grüße aus der Galerie" not in blocked,
                "An E-Card token bypassed revoked image visibility.")
        query("UPDATE fixture_categories SET auth_viewimage=0,auth_sendpostcard=9 WHERE cat_id=1838;")
        require(request(route, jar=viewer)[0] == 404 and request(card_route, jar=viewer)[0] == 200,
                "The E-Card route did not distinguish sending from reading.")
        status, denied_detail, _ = request(ranked_detail, jar=viewer)
        require(status == 200 and 'postcards.php?image_id=1838' not in denied_detail,
                "The detail still offered an E-Card action after sending permission was withdrawn.")
        query("UPDATE fixture_images SET image_active=0 WHERE image_id=1838;")
        require(request(card_route, jar=viewer)[0] == 404, "An inactive image stayed available through its E-Card.")
        query("UPDATE fixture_images SET image_active=1 WHERE image_id=1838;"
              " UPDATE fixture_postcards SET postcard_date=1 WHERE image_id=1838;")
        require(request(card_route, jar=viewer)[0] == 404
                and query("SELECT COUNT(*) FROM fixture_postcards WHERE image_id=1838;") == "1",
                "An expired E-Card was readable or the read mutated storage.")
        legacy_id = "0123456789abcdef0123456789abcdef"
        query("UPDATE fixture_images SET image_thumb_file='https://fixture.invalid/postcard.png' WHERE image_id=1838;")
        query("INSERT INTO fixture_postcards "
              "(postcard_id,image_id,postcard_date,postcard_bg_color,postcard_font_color,postcard_font_face,postcard_message) "
              f"VALUES ('{legacy_id}',1838,UNIX_TIMESTAMP(),'ffffff','202020','arial','Stored legacy card');")
        status, legacy, _ = request("/postcards.php?postcard_id=" + legacy_id, jar=viewer)
        require(status == 200 and "Stored legacy card" in legacy and "--postcard-background:#ffffff" in legacy
                and "https://fixture.invalid/postcard.png" not in legacy and "details.php?image_id=1838" in legacy,
                "The E-Card view did not recognize a previously stored card.")
        check_smtp_acceptance(web)
    finally:
        query("DELETE FROM fixture_postcards WHERE image_id IN (1838,1839);"
              " DELETE FROM fixture_images WHERE image_id IN (1838,1839); DELETE FROM fixture_categories WHERE cat_id=1838;")
        shutil.rmtree(thumbnail)
    print("Public E-Card compose, edit, CAPTCHA, mail retry, access and expiry passed.")


def check_public_lightbox(request, query, site, password):
    jar = "/tmp/public-gallery-lightbox.cookies"
    query("INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level) "
          "SELECT 1816,'lightboxfixture','lightbox@example.invalid',user_password,2 FROM fixture_users WHERE user_id=1;")
    try:
        status, guest, _ = request("/lightbox.php", jar=jar)
        require(status == 200 and 'class="fourcms-gallery-lightbox-page"' in guest
                and 'class="fourcms-account-panel fourcms-lightbox-login"' in guest
                and 'fourcms-lightbox-mark' not in guest and 'fourcms-lightbox-toolbar' not in guest
                and guest.count('name="user_name"') == 1 and 'fourcms-lightbox-sidebar' not in guest
                and "In order to use the lightbox" in guest, "The Lightbox did not explain how guests can sign in.")
        status, guest_return, _ = request("/lightbox.php?from_lightbox_size=1&return_image=1811", jar=jar)
        require(status == 200 and 'class="fourcms-lightbox-empty"' in guest_return
                and 'id="fourcms-lightbox-options" tabindex="-1"' in guest_return
                and 'id="fourcms-lightbox-return"' not in guest_return,
                "A guest received a private collection return state.")
        status, guest_detail, _ = request("/details.php?image_id=1811&mode=lightbox&from_lightbox_page=2&from_lightbox_size=1", jar=jar)
        require(status == 200 and 'fourcms-detail-lightbox-return' not in guest_detail,
                "A guest detail URL offered a return into a signed-in Lightbox.")
        status, guest_rank, _ = request("/top.php?rank=downloads&cat_id=1811", jar=jar)
        require(status == 200 and 'class="fourcms-ranking-card"' in guest_rank
                and 'class="fourcms-gallery-lightbox-action"' not in guest_rank,
                "The ranking offered a member-only Lightbox action to a guest.")
        token = FormValue("__csrf", guest).value
        require(token, "The Lightbox sign-in form did not have a CSRF token.")
        status, _, _ = request("/login.php", {
            "user_name": "lightboxfixture", "user_password": password, "__csrf": token,
        }, jar=jar)
        require(status in (302, 303), "The ordinary Lightbox test account could not sign in.")
        status, empty, _ = request("/lightbox.php", jar=jar)
        require(status == 200 and 'fourcms-lightbox-mark' in empty and 'fourcms-lightbox-browse"' in empty
                and 'Your lightbox is empty.' in empty
                and 'name="perpagebox"' not in empty and 'fourcms-lightbox-toolbar' not in empty and 'fourcms-lightbox-clear' not in empty
                and 'download.php?action=lightbox' not in empty, "Empty saved items offered unavailable actions.")
        status, denied, _ = request("/member.php?action=uploadform&cat_id=1812", jar=jar)
        require(status == 403 and '<title>Error · ' in denied and '<h1>Error</h1>' in denied
                and denied.count('class="fourcms-gallery-header"') == 1
                and 'class="fourcms-gallery-account-disclosure"' in denied
                and 'id="fourcms-error-login"' not in denied and 'name="user_password"' not in denied,
                "A denied upload lost the signed-in account tools or displayed a second sign-in form.")
        stored = "SELECT lightbox_image_ids FROM fixture_lightboxes WHERE user_id=1816;"
        image_route = "/details.php?image_id=1811"
        status, detail, _ = request(image_route, jar=jar)
        form = re.search(r'<form class="fourcms-gallery-lightbox-action"[^>]*>.*?</form>', detail, re.DOTALL)
        token = FormValue("__csrf", form[0]).value if form else None
        require(status == 200 and token and 'name="action" value="addtolightbox"' in form[0]
                and 'aria-label="Add to lightbox · Harbour &amp; light"' in form[0],
                "The detail page did not provide a protected form to save the image.")
        status, album_actions, _ = request("/categories.php?cat_id=1811", jar=jar)
        require(status == 200 and 'aria-label="Add to lightbox · Harbour &amp; light"' in album_actions,
                "The album's Lightbox action did not name its media item.")
        album_path = "/categories.php?cat_id=1811&from_album_size=6"
        require('id="fourcms-lightbox-feedback"' not in request(album_path, jar=jar)[1],
                "An ordinary album visit showed an empty receipt.")
        for action, message, marker, saved_ids in (
            ("addtolightbox", "Added to your lightbox.", "Remove from lightbox", "1811"),
            ("removefromlightbox", "Removed from your lightbox.", "Add to lightbox", ""),
        ):
            status, _, location = request(album_path, {"action": action, "id": "1811", "__csrf": token},
                                          jar=jar, header="location")
            receipt = urlsplit(location)
            require(status in (302, 303) and receipt.path == '/categories.php'
                    and parse_qs(receipt.query).get('from_album_size') == ['6']
                    and receipt.fragment == 'fourcms-lightbox-feedback' and query(stored) == saved_ids,
                    "An album Lightbox action lost the album's page size or stored the wrong result.")
            route = receipt.path + '?' + receipt.query
            status, feedback, _ = request(route, jar=jar)
            gallery = feedback.split('class="fourcms-category-image-heading"', 1)[-1]
            require(status == 200 and '<strong>Harbour &amp; light</strong>' in gallery and message in gallery
                    and gallery.count('id="fourcms-lightbox-feedback"') == 1
                    and 'href="#fourcms-album-return">Go to image in album</a>' in gallery
                    and 'id="fourcms-album-return" tabindex="-1" aria-label="Harbour &amp; light"' in gallery
                    and f'aria-label="{marker} · Harbour &amp; light"' in gallery
                    and 'id="fourcms-lightbox-feedback"' not in request(route, jar=jar)[1],
                    "The album did not show a one-time receipt and link back to its matching card.")
        query("UPDATE fixture_images SET image_name='0' WHERE image_id=1811;")
        try:
            _, _, location = request(album_path, {"action": "addtolightbox", "id": "1811", "__csrf": token},
                                     jar=jar, header="location")
            receipt = urlsplit(location)
            feedback = request(receipt.path + '?' + receipt.query, jar=jar)[1]
            require('<strong>0</strong>' in feedback and 'href="#fourcms-album-return"' in feedback,
                    "A numeric album title lost the receipt and jump link.")
            _, _, location = request(album_path, {"action": "removefromlightbox", "id": "1811", "__csrf": token},
                                     jar=jar, header="location")
            query("UPDATE fixture_images SET image_active=0 WHERE image_id=1811;")
            receipt = urlsplit(location)
            feedback = request(receipt.path + '?' + receipt.query, jar=jar)[1]
            require('Removed from your lightbox.' in feedback and 'href="#fourcms-album-return"' not in feedback
                    and '<strong>0</strong>' not in feedback,
                    "An album receipt linked to or named an image that was unpublished before the return.")
        finally:
            query("UPDATE fixture_images SET image_name='Harbour & light', image_active=1 WHERE image_id=1811;")
        request(image_route + "&action=addtolightbox&id=1811", jar=jar)
        require(query(stored) == "", "Opening a Lightbox action by GET changed the saved list.")
        request(image_route, {"action": "addtolightbox", "id": "1811", "__csrf": "invalid"}, jar=jar)
        require(query(stored) == "", "A rejected POST changed the saved list.")
        query("DELIMITER //\n"
              "CREATE TRIGGER reject_fixture_lightbox BEFORE UPDATE ON fixture_lightboxes FOR EACH ROW "
              "BEGIN IF NOT (NEW.lightbox_image_ids <=> OLD.lightbox_image_ids) THEN "
              "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='private fixture lightbox failure'; END IF; END//\n"
              "DELIMITER ;")
        try:
            status, body, location = request(image_route, {"action": "addtolightbox", "id": "1811", "__csrf": token},
                                             jar=jar, header="location")
            failure = urlsplit(location)
            require(status == 302 and not body.strip() and query(stored) == ""
                    and failure.fragment == "fourcms-lightbox-feedback",
                    "A failed Lightbox write changed the list, emitted diagnostics or lost the feedback target.")
            status, body, _ = request(failure.path + "?" + failure.query, jar=jar)
            require(status == 200 and 'The lightbox change could not be saved.' in body
                    and 'private fixture lightbox failure' not in body,
                    "A failed Lightbox write did not produce only the public feedback.")
        finally:
            query("DROP TRIGGER reject_fixture_lightbox;")
        status, _, location = request(image_route, {"action": "addtolightbox", "id": "1812", "__csrf": token},
                                      jar=jar, header="location")
        denied = urlsplit(location)
        require(status == 302 and query(stored) == "" and denied.fragment == "fourcms-lightbox-feedback",
                "The Lightbox accepted an image without visibility or lost the feedback target.")
        denied_path = denied.path + "?" + denied.query
        ranking_path = "/top.php?rank=downloads&cat_id=1811"
        def ranking_button(body):
            return re.search(r'<form class="fourcms-gallery-lightbox-action"[^>]*action="([^"]+)"[^>]*>'
                             r'(?:(?!</form>).)*?name="id" value="1811"(?:(?!</form>).)*?</form>', body, re.S)

        status, ranking, _ = request(ranking_path, jar=jar)
        button = ranking_button(ranking)
        require(status == 200 and button and 'aria-label="Add to lightbox · Harbour &amp; light"' in button[0],
                "The ranked image did not offer an identified Lightbox action.")
        query_args = parse_qs(urlsplit(html.unescape(button[1])).query)
        require(query_args.get("rank") == ["downloads"] and query_args.get("cat_id") == ["1811"],
                "The ranking action did not identify its metric and album.")
        fields = {"id": "1811", "__csrf": FormValue("__csrf", button[0]).value, "action": "addtolightbox"}
        status, _, location = request(ranking_path, fields, jar=jar, header="location")
        destination = urlsplit(location)
        ranking_return = parse_qs(destination.query)
        receipt = ranking_return.pop("lightbox_receipt", [""])[0]
        require(status == 302 and destination.path == "/top.php"
                and destination.fragment == "fourcms-lightbox-feedback" and re.fullmatch(r"[a-f0-9]{24}", receipt)
                and ranking_return == {"rank": ["downloads"], "cat_id": ["1811"]}
                and query(stored) == "1811", "Saving returned to the wrong ranking or lost the saved item.")
        rank_feedback = destination.path + "?" + destination.query
        wrong_scope = rank_feedback.replace("rank=downloads", "rank=rating")
        status, unrelated, _ = request(wrong_scope, jar=jar)
        require(status == 200 and 'id="fourcms-lightbox-feedback"' not in unrelated,
                "The notice appeared on a different ranking.")
        require(request(rank_feedback, jar=jar, head=True)[0] == 200,
                "A HEAD request to the returned ranking failed.")
        status, failed, _ = request(denied_path, jar=jar)
        require(status == 200 and 'The lightbox change could not be saved.' in failed
                and 'Open lightbox' not in failed and 'Restricted fixture image' not in failed,
                "A pending failure received another tab's success or disclosed the unavailable item.")
        status, ranking, _ = request(rank_feedback, jar=jar)
        button = ranking_button(ranking)
        require(status == 200 and button and 'name="action" value="removefromlightbox"' in button[0]
                and 'Added to your lightbox.' in ranking and '>Open lightbox</a>' in ranking
                and 'id="fourcms-lightbox-feedback"' not in request(rank_feedback, jar=jar)[1],
                "The ranked image did not show that it was saved.")
        status, album_actions, _ = request("/categories.php?cat_id=1811", jar=jar)
        require(status == 200 and 'aria-label="Remove from lightbox · Harbour &amp; light"' in album_actions,
                "The album did not identify the removal action for the saved media item.")
        query("UPDATE fixture_categories SET auth_viewcat=9 WHERE cat_id=1811;")
        try:
            status, _, location = request(ranking_path, fields | {"action": "removefromlightbox", "cat_id": "0"},
                                          jar=jar, header="location")
            require(status == 302 and parse_qs(urlsplit(location).query) == {"rank": ["downloads"]}
                    and query(stored) == "1811", "Changing category access or the form scope changed the saved selection.")
        finally:
            query("UPDATE fixture_categories SET auth_viewcat=0 WHERE cat_id=1811;")
        status, _, location = request(ranking_path, fields | {"action": "removefromlightbox"}, jar=jar, header="location")
        removed = urlsplit(location)
        removed_query = parse_qs(removed.query)
        removed_query.pop("lightbox_receipt", None)
        require(status == 302 and removed_query == query_args and query(stored) == ""
                and 'Removed from your lightbox.' in request(removed.path + "?" + removed.query, jar=jar)[1],
                "Removing an item from the rank lost its metric or album.")
        ranked_route = image_route + "&from_rank=downloads&from_rank_category=1811"
        status, ranked, _ = request(ranked_route, jar=jar)
        form = re.search(r'<form class="fourcms-gallery-lightbox-action"[^>]*action="([^"]+)"[^>]*>.*?</form>', ranked, re.S)
        require(status == 200 and form and "from_rank=downloads" in form[1] and "from_rank_category=1811" in form[1],
                "Saving from a ranked detail did not carry its ranking selection.")
        form_url = urlsplit(html.unescape(form[1]))
        for _ in range(2):
            status, _, location = request("/details.php?" + form_url.query, {
                "action": "addtolightbox", "id": "1811", "__csrf": FormValue("__csrf", form[0]).value,
            }, jar=jar, header="location")
            return_query = urlsplit(location).query
            return_params = parse_qs(return_query)
            require(status in (302, 303) and query(stored) == "1811"
                    and return_params.get("from_rank") == ["downloads"] and return_params.get("from_rank_category") == ["1811"],
                    "Saving or retrying a Lightbox action lost its ranking or saved multiple copies.")
            status, ranked, _ = request("/details.php?" + return_query, jar=jar)
            require(status == 200 and 'Added to your lightbox.' in ranked
                    and 'class="fourcms-detail-ranking-return" href="./top.php?rank=downloads&amp;cat_id=1811"' in ranked,
                    "The saved item lost its return link to the original ranking.")
        query("UPDATE fixture_lightboxes SET lightbox_image_ids='1811\t 1812  1811 x' WHERE user_id=1816;")
        status, page, _ = request("/lightbox.php", jar=jar)
        require(status == 200 and 'class="fourcms-gallery-grid"' in page and "Harbour &amp; light" in page
                and "Restricted fixture image" not in page and 'name="action" value="removefromlightbox"' in page
                and page.count('name="perpagebox"') == 1 and 'fourcms-lightbox-empty' not in page
                and 'Download 1 image as ZIP' in page
                and page.index('download.php?action=lightbox') < page.index('fourcms-lightbox-toolbar')
                < page.index('name="perpagebox"') < page.index('class="fourcms-gallery-grid"')
                < page.index('class="fourcms-gallery-account-disclosure"'), "The Lightbox did not filter saved images or show available actions.")
        rated = preview_rating(page, 1811)
        require(rated and float(rated[1]) == 5, "The Lightbox lost the saved item's rating.")
        status, archive, disposition = request("/download.php?action=lightbox", jar=jar,
                                               header="content-disposition", binary=True)
        require(status == 200 and ".zip" in disposition and zipfile.is_zipfile(BytesIO(archive)),
                "The ordinary account could not download its authorized saved images.")
        with zipfile.ZipFile(BytesIO(archive)) as bundle:
            require(bundle.namelist() == ["harbour.png"], "The Lightbox ZIP contained unexpected entries.")
        media_directory = site / "data/media/1811"
        unicode_file = media_directory / "Küste.png"
        unicode_file.write_bytes((media_directory / "harbour.png").read_bytes())
        query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active,"
              "image_media_file,image_thumb_file,image_date) VALUES "
              "(1825,1811,'Named archive entry','','',1,'./data/media/1811/Küste.png','',1700000051),"
              "(1826,1811,'Duplicate archive entry','','',1,'Küste.png','',1700000052),"
              "(1827,99999,'Detached archive entry','','',1,'./data/media/1811/harbour.png','',1700000053),"
              "(1828,0,'Unassigned archive entry','','',1,'./data/media/1811/harbour.png','',1700000054),"
              "(1829,1811,'Missing archive entry','','',1,'missing-archive-file.png','',1700000055);"
              "UPDATE fixture_lightboxes SET lightbox_image_ids='1811 1825 1826 1827 1828 1829' WHERE user_id=1816;")
        try:
            request("/details.php?image_id=1826", jar=jar)
            status, inline_bytes, attachment = request("/download.php?image_id=1826", jar=jar,
                                                       binary=True, header="content-disposition")
            require(status == 200 and inline_bytes == unicode_file.read_bytes() and "K%C3%BCste.png" in attachment,
                    "The individual download lost the filename or file bytes.")
            status, collection, _ = request("/lightbox.php", jar=jar)
            require(status == 200 and "Download 3 images as ZIP" in collection and "Missing archive entry" in collection,
                    "The ZIP count included a missing file or the collection lost its saved record.")
            status, archive, _ = request("/download.php?action=lightbox", jar=jar, binary=True)
            require(status == 200 and zipfile.is_zipfile(BytesIO(archive)), "The expanded Lightbox ZIP was invalid.")
            with zipfile.ZipFile(BytesIO(archive)) as bundle:
                entries = bundle.namelist()
                require(len(entries) == 3 and "Küste.png" in entries
                        and any(name in entries for name in ("1825-1-Küste.png", "1826-1-Küste.png"))
                        and "harbour.png" in entries and bundle.testzip() is None,
                        "Lightbox ZIPs lost Unicode or duplicate names, or included an unavailable category.")
        finally:
            query("DELETE FROM fixture_images WHERE image_id IN (1825,1826,1827,1828,1829);"
                  "UPDATE fixture_lightboxes SET lightbox_image_ids='1811' WHERE user_id=1816;")
            unicode_file.unlink(missing_ok=True)
        query("UPDATE fixture_categories SET auth_download=9 WHERE cat_id=1811;")
        status, visible, _ = request("/lightbox.php", jar=jar)
        require(status == 200 and "Harbour &amp; light" in visible and 'download.php?action=lightbox' not in visible,
                "The Lightbox offered an archive after download permission was revoked.")
        status, unavailable, _ = request("/download.php?action=lightbox&page=2&from_lightbox_size=6", jar=jar)
        require(status in (403, 404) and "Download unavailable" in unavailable
                and 'lightbox.php?page=2&amp;from_lightbox_size=6#fourcms-lightbox-options' in unavailable,
                "The ZIP endpoint ignored revoked download permission or dropped the Lightbox return.")
        query("UPDATE fixture_categories SET auth_download=0 WHERE cat_id=1811;")
        query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active,"
              "image_media_file,image_thumb_file,image_date) VALUES "
              "(1819,1811,'Lower dock','','',1,'harbour.png','harbour.png',1700000012);"
              "UPDATE fixture_lightboxes SET lightbox_image_ids='1811 1812 1813 1819' WHERE user_id=1816;")
        query("UPDATE fixture_lightboxes SET lightbox_image_ids='1812' WHERE user_id=1816;")
        album_path = "/categories.php?cat_id=1811&from_album_size=1&page=2"
        request("/lightbox.php", {"setperpage": "2", "__csrf": token}, jar=jar)
        status, album, _ = request(album_path, jar=jar)
        card = re.findall(r'<article class="fourcms-gallery-image-card">.*?</article>', album, re.S)
        require(status == 200 and len(card) == 1 and 'aria-current="page">2' in album
                and re.search(r'href="[^"]*cat_id=1811[^"]*from_album_size=1[^"]*page=3', album),
                "The album ignored its page size or lost it on its pagination links.")
        invalid = request("/categories.php?cat_id=1811&from_album_size=99999999", jar=jar)[1]
        require(invalid.count('<article class="fourcms-gallery-image-card">') == 2,
                "The album used an excessive page size instead of the saved preference.")
        beyond = album_path.replace("page=2", "page=99")
        status, reset_page, _ = request(beyond, jar=jar)
        first_card = re.search(r'<article class="fourcms-gallery-image-card">.*?</article>', reset_page, re.S)
        require(status == 200 and first_card and 'aria-current="page">1' in reset_page
                and "page=99" not in first_card[0] and "from_album_size=1" in first_card[0],
                "The album exposed the requested out-of-range page in links from its first page.")
        status, _, location = request(beyond, {"action": "addtolightbox", "id": "0", "__csrf": token},
                                      jar=jar, header="location")
        normalized = parse_qs(urlsplit(location).query)
        require(status in (302, 303) and normalized.get("from_album_size") == ["1"]
                and normalized.get("page", ["1"]) == ["1"] and query(stored) == "1812",
                "The Lightbox redirect reused an out-of-range album page or changed saved items.")
        status, _, location = request("/categories.php?cat_id=1815&from_album_size=1&page=2", {
            "action": "addtolightbox", "id": "0", "__csrf": token,
        }, jar=jar, header="location")
        require(status in (302, 303) and urlsplit(location).path == "/index.php" and query(stored) == "1812",
                "The Lightbox returned album pagination for a category denied to the member.")
        anchor = re.search(r'class="fourcms-gallery-image-frame">\s*<a href="([^"]+)"', card[0])
        require(anchor, "The album did not link its item to the detail page.")
        detail_path = urlsplit(html.unescape(anchor[1]))
        detail_params = parse_qs(detail_path.query)
        album_image = detail_params["image_id"][0]
        require(detail_params.get("from_album_size") == ["1"] and detail_params.get("page") == ["2"]
                and detail_params.get("from_album_category") == ["1811"] and detail_params.get("from_album_image") == [album_image],
                "The album thumbnail lost its page size, origin page or card.")
        add = re.search(r'<form class="fourcms-gallery-lightbox-action"[^>]*action="([^"]+)"[^>]*>.*?</form>', card[0], re.S)
        require(add and 'from_album_size=1' in add[1], "Saving from an album card lost its page size.")
        album_action = urlsplit(html.unescape(add[1]))
        status, _, location = request("/categories.php?" + album_action.query, {
            "action": "addtolightbox", "id": album_image, "__csrf": FormValue("__csrf", add[0]).value,
        }, jar=jar, header="location")
        params = parse_qs(urlsplit(location).query)
        require(status in (302, 303) and params.get("cat_id") == ["1811"]
                and params.get("from_album_size") == ["1"] and params.get("page") == ["2"]
                and album_image in query(stored).split(),
                "Saving from the album returned to a different catalogue state.")
        status, album_detail, _ = request("/details.php?" + detail_path.query, jar=jar)
        trail, _ = gallery_trail(album_detail)
        back_params = parse_qs(urlsplit(trail[-1][1]).query)
        adjacent = re.search(r'class="fourcms-detail-(?:previous|next)" href="([^"]+)"', album_detail)
        vote = re.search(r'<form class="fourcms-gallery-vote"[^>]*action="([^"]+)"', album_detail)
        remove = re.search(r'<form class="fourcms-gallery-lightbox-action"[^>]*action="([^"]+)"[^>]*>.*?</form>', album_detail, re.S)
        require(status == 200 and back_params.get("from_album_size") == ["1"] and back_params.get("page") == ["2"]
                and adjacent and 'from_album_size=1' in adjacent[1] and 'page=2' in adjacent[1]
                and vote and 'from_album_size=1' in vote[1] and 'page=2' in vote[1]
                and remove and 'from_album_size=1' in remove[1],
                "The detail page lost the original album size in its navigation or actions.")
        back = re.search(r'class="fourcms-detail-album-return" href="([^"]+)"', album_detail)
        require(back, "The detail page did not offer an explicit return to the originating album card.")
        neighbor = urlsplit(html.unescape(adjacent[1]))
        neighbor_id = int(parse_qs(neighbor.query)['image_id'][0])
        neighbor_name = query(f"SELECT HEX(image_name) FROM fixture_images WHERE image_id={neighbor_id};")
        query(f"UPDATE fixture_images SET image_name='0' WHERE image_id={neighbor_id};")
        try:
            named = request('/details.php?' + detail_path.query, jar=jar)[1]
            require(re.search(r'<nav class="fourcms-detail-adjacent"[^>]*>.*?<strong>0</strong>', named, re.S),
                    "A visible neighbor with the title zero lost its preview link.")
            query(f"UPDATE fixture_images SET image_active=0 WHERE image_id={neighbor_id};")
            status, unavailable, _ = request('/details.php?' + neighbor.query, jar=jar)
            require(status == 404 and f'href="{back[1]}">Back to album</a>' in unavailable
                    and '<h1 id="fourcms-detail-title" tabindex="-1">Media unavailable</h1>' in unavailable,
                    "A neighbor unpublished before opening lost its originating album return.")
        finally:
            query(f"UPDATE fixture_images SET image_active=1, image_name=UNHEX('{neighbor_name}') WHERE image_id={neighbor_id};")
        target = urlsplit(html.unescape(back[1]))
        album_return = target.path.removeprefix(".") + "?" + target.query
        expected = {"cat_id": ["1811"], "page": ["2"], "from_album_size": ["1"], "return_image": [album_image]}
        require(parse_qs(target.query) == expected and target.fragment == "fourcms-album-return",
                "The return link lost its original album, page, size or card.")
        status, card_return, _ = request(album_return, jar=jar)
        require(status == 200 and card_return.count('id="fourcms-album-return"') == 1
                and re.search(r'<li id="fourcms-album-return" tabindex="-1" aria-label="[^"]+">', card_return)
                and 'This image is no longer on this album page.' not in card_return,
                "The available album card did not receive the return focus target.")
        _, normal_album, _ = request(album_path, jar=jar)
        require('id="fourcms-album-return"' not in normal_album,
                "A focused album response contaminated the ordinary album page.")
        _, moved_through_neighbor, _ = request(html.unescape(adjacent[1]).removeprefix("."), jar=jar)
        require(f'class="fourcms-detail-album-return" href="{back[1]}"' in moved_through_neighbor,
                "Opening an adjacent image changed the return destination.")
        try:
            query(f"UPDATE fixture_images SET cat_id=1814 WHERE image_id={int(album_image)};")
            status, new_detail, _ = request("/details.php?" + detail_path.query, jar=jar)
            require(status == 200 and f'class="fourcms-detail-album-return" href="{back[1]}"' in new_detail,
                    "Moving a visible image to another album changed its original browse return.")
            _, unavailable_card, _ = request(album_return, jar=jar)
            require(unavailable_card.count('id="fourcms-album-return"') == 1
                    and 'id="fourcms-album-return" tabindex="-1">This image is no longer on this album page.' in unavailable_card,
                    "The original album gave no focused explanation for a moved card.")
        finally:
            query(f"UPDATE fixture_images SET cat_id=1811 WHERE image_id={int(album_image)};")
        try:
            query("UPDATE fixture_categories SET auth_viewimage=9 WHERE cat_id=1811;")
            _, restricted_return, _ = request(album_return, jar=jar)
            require('This image is no longer on this album page.' in restricted_return
                    and 'class="fourcms-gallery-image-card"' not in restricted_return,
                    "The album card return let a cached response expose images after access was removed.")
        finally:
            query("UPDATE fixture_categories SET auth_viewimage=0 WHERE cat_id=1811;")
        action_url = urlsplit(html.unescape(remove[1]))
        status, _, location = request("/details.php?" + action_url.query, {
            "action": "removefromlightbox", "id": album_image, "__csrf": FormValue("__csrf", remove[0]).value,
        }, jar=jar, header="location")
        restored = parse_qs(urlsplit(location).query)
        require(status in (302, 303) and restored.get("image_id") == [album_image]
                and restored.get("from_album_size") == ["1"] and restored.get("page") == ["2"]
                and restored.get("from_album_category") == ["1811"] and restored.get("from_album_image") == [album_image]
                and query(stored) == "1812", "Removing from the detail changed its album context or another saved item.")
        initial_search = request("/search.php?show_result=1&cat_id=1811", jar=jar)[1]
        size_form = re.search(r'<form [^>]*name="perpagebox"[^>]*>.*?</form>', initial_search, re.S)
        reference = FormValue("from_search_ref", size_form[0]).value if size_form else None
        require(reference, "The search size control did not identify its result set.")
        search_path = f"/search.php?show_result=1&from_search_size=1&from_search_ref={reference}&page=2"
        status, search_page, _ = request(search_path, jar=jar)
        cards = re.findall(r'<article class="fourcms-gallery-image-card">.*?</article>', search_page, re.S)
        require(status == 200 and len(cards) == 1 and 'aria-current="page">2' in search_page,
                "The saved-image fixture could not open the second search page.")
        card_action = re.search(r'<form class="fourcms-gallery-lightbox-action"[^>]*action="([^"]+)"[^>]*>.*?</form>',
                                cards[0], re.S)
        require(card_action, "The search result did not offer the Lightbox action.")
        item = FormValue("id", card_action[0]).value
        action_url = urlsplit(html.unescape(card_action[1]))
        action_params = parse_qs(action_url.query)
        require(action_params.get("from_search_ref") == [reference] and action_params.get("from_search_size") == ["1"]
                and action_params.get("page") == ["2"], "The search action did not include its result context.")
        fields = {"action": "addtolightbox", "id": item, "__csrf": FormValue("__csrf", card_action[0]).value}
        status, _, location = request("/search.php?" + action_url.query, fields, jar=jar, header="location")
        destination = urlsplit(location)
        result = parse_qs(destination.query)
        require(status in (302, 303) and destination.path == "/search.php" and result.get("page") == ["2"]
                and result.get("from_search_ref") == [reference] and result.get("from_search_size") == ["1"]
                and item in query(stored).split(), "Saving an item returned to a different search or lost its saved state.")
        status, returned, _ = request(destination.path + "?" + destination.query, jar=jar)
        require(status == 200 and 'aria-current="page">2' in returned and 'name="action" value="removefromlightbox"' in returned
                and 'Added to your lightbox.' in returned and '>Open lightbox</a>' in returned,
                "The same result was not visibly saved on return.")
        request("/search.php?show_result=1&search_new_images=1", jar=jar)
        status, _, location = request("/search.php?" + action_url.query, fields | {"action": "removefromlightbox"},
                                      jar=jar, header="location")
        require(status == 302 and parse_qs(urlsplit(location).query).get("search_expired") == ["1"]
                and item in query(stored).split(), "A stale search form changed the saved selection.")
        status, _, location = request("/search.php?show_result=1", fields | {"action": "removefromlightbox"},
                                      jar=jar, header="location")
        require(status == 302 and parse_qs(urlsplit(location).query).get("search_expired") == ["1"]
                and item in query(stored).split(), "A search action without a result context changed the saved selection.")
        query("UPDATE fixture_lightboxes SET lightbox_image_ids='1811 1812 1813 1819' WHERE user_id=1816;")
        query("UPDATE fixture_images SET cat_id=1818 WHERE image_id=1813;")
        try:
            status, nested_saved, _ = request("/lightbox.php?from_lightbox_size=1&page=3", jar=jar)
            saved_card = re.search(r'<article class="fourcms-gallery-image-card">.*?</article>', nested_saved, re.S)
            require(status == 200 and saved_card and 'Tidal flats' in saved_card[0]
                    and '<small class="fourcms-card-album-parents"> Coastal studies › Empty inlet</small>' in saved_card[0],
                    "The saved card did not use the media's current album context.")
        finally:
            query("UPDATE fixture_images SET cat_id=1811 WHERE image_id=1813;")
        status, third_page, _ = request("/lightbox.php?from_lightbox_size=1&page=3", jar=jar)
        result = re.search(r'class="fourcms-gallery-image-frame">\s*<a href="([^"]*details\.php\?image_id=1813[^"]*)"', third_page)
        require(status == 200 and result and 'aria-current="page">3' in third_page
                and 'page=2#fourcms-lightbox-options" rel="prev"' in third_page
                and 'aria-describedby="fourcms-lightbox-page-summary"' in third_page
                and 'id="fourcms-lightbox-page-summary"' in third_page,
                "The saved catalogue did not link its third page to the item.")
        detail_url = urlsplit(html.unescape(result[1]))
        detail_params = parse_qs(detail_url.query)
        require(detail_params.get("mode") == ["lightbox"] and detail_params.get("from_lightbox_page") == ["3"]
                and detail_params.get("from_lightbox_size") == ["1"] and detail_params.get("from_lightbox_image") == ["1813"],
                "The Lightbox link lost its page, size or originating card.")
        resize_path = "/lightbox.php?from_lightbox_size=1&page=3&l=deutsch"
        status, _, location = request(resize_path, {"setperpage": "2", "__csrf": token},
                                      jar=jar, header="location")
        resized = urlsplit(location)
        require(status == 303 and resized.path == "/lightbox.php"
                and parse_qs(resized.query) == {"from_lightbox_size": ["2"], "page": ["2"], "l": ["deutsch"]}
                and resized.fragment == "fourcms-lightbox-options",
                "Changing the Lightbox page size did not redirect to the new size and last valid page.")
        canonical_path = resized.path + "?" + resized.query
        status, resized_page, _ = request(canonical_path, jar=jar)
        resized_form = re.search(r'<form class="fourcms-gallery-lightbox-action"[^>]*action="([^"]+)"[^>]*>.*?</form>',
                                 resized_page, re.S)
        require(status == 200 and 'id="fourcms-lightbox-options" tabindex="-1"' in resized_page
                and 'aria-current="page">2' in resized_page and 'value="2" selected="selected"' in resized_page
                and resized_form and FormValue("id", resized_form[0]).value == "1813",
                "Opening the resized page lost its controls or clamped result.")
        remove_path = urlsplit(html.unescape(resized_form[1]))
        resized_inputs = {"action": "removefromlightbox", "id": "1813",
                          "__csrf": FormValue("__csrf", resized_form[0]).value}
        status, _, location = request("/lightbox.php?" + remove_path.query, resized_inputs, jar=jar, header="location")
        removal = urlsplit(location)
        normalized = parse_qs(removal.query)
        require(status == 303 and normalized.get("from_lightbox_size") == ["2"] and "page" not in normalized
                and normalized.get("l") == ["deutsch"] and removal.fragment == "fourcms-lightbox-feedback"
                and query(stored) == "1811 1812 1819",
                "Removing the last item on the second page did not return to the last available page with the same size.")
        removal_path = removal.path + "?" + removal.query
        require(request(removal_path, jar=jar, head=True)[0] == 200,
                "A header-only Lightbox receipt request failed.")
        status, removal_page, _ = request(removal_path, jar=jar)
        receipt_position = removal_page.index('id="fourcms-lightbox-feedback"') if 'id="fourcms-lightbox-feedback"' in removal_page else -1
        require(status == 200 and removal_page.count('id="fourcms-lightbox-feedback"') == 1
                and removal_page.index('id="fourcms-lightbox-options"') < receipt_position
                < removal_page.index('class="fourcms-lightbox-images"')
                and 'tabindex="-1" role="status">Aus der Merkliste entfernt.' in removal_page
                and 'id="fourcms-lightbox-feedback"' not in request(removal_path, jar=jar)[1],
                "The collection receipt did not appear once, between its toolbar and remaining items.")
        query("UPDATE fixture_lightboxes SET lightbox_image_ids='1811 1812 1813 1819' WHERE user_id=1816;")
        status, from_lightbox, _ = request("/details.php?" + detail_url.query, jar=jar)
        back = re.search(r'class="fourcms-detail-lightbox-return" href="([^"]+)"', from_lightbox)
        previous = re.search(r'class="fourcms-detail-previous" href="([^"]+)"', from_lightbox)
        vote = re.search(r'<form class="fourcms-gallery-vote"[^>]*action="([^"]+)"[^>]*>.*?</form>', from_lightbox, re.S)
        require(status == 200 and back and previous and vote and "Back to lightbox" in from_lightbox
                and 'from_lightbox_size=1' in back[1] and 'page=3' in back[1]
                and 'from_lightbox_page=3' in previous[1] and 'from_lightbox_size=1' in previous[1]
                and 'mode=lightbox' in vote[1] and 'from_lightbox_page=3' in vote[1],
                "The detail did not preserve the Lightbox origin for navigation or voting.")
        original = urlsplit(html.unescape(back[1]))
        back_params = parse_qs(original.query)
        require(original.fragment == "fourcms-lightbox-return" and back_params.get("return_image") == ["1813"],
                "The detail did not provide a native link to the original Lightbox card.")
        status, with_card, _ = request("/lightbox.php?" + original.query, jar=jar)
        require(status == 200 and with_card.count('id="fourcms-lightbox-return"') == 1
                and 'id="fourcms-lightbox-return" tabindex="-1" aria-label="Tidal flats"' in with_card,
                "The original Lightbox card did not receive focus.")
        status, another_collection, _ = request("/lightbox.php?" + original.query)
        require(status == 200 and 'id="fourcms-lightbox-return" tabindex="-1">This image is no longer on this page' in another_collection
                and 'aria-label="Tidal flats"' not in another_collection,
                "A card return exposed the original account's collection in another session.")
        status, adjacent_detail, _ = request(html.unescape(previous[1]).removeprefix("."), jar=jar)
        require(status == 200 and f'class="fourcms-detail-lightbox-return" href="{back[1]}"' in adjacent_detail,
                "Opening the previous saved image changed the return destination.")
        trail_links, trail_current = gallery_trail(from_lightbox)
        require(trail_current == "Tidal flats" and trail_links[-1] == ("Lightbox", html.unescape(back[1])),
                "The detail breadcrumb did not preserve the original Lightbox page.")
        postcard = re.search(r'href="([^"]*postcards\.php\?image_id=1813[^"]*)"', from_lightbox)
        require(postcard, "A permitted Lightbox detail did not provide an E-Card action.")
        postcard_url = urlsplit(html.unescape(postcard[1]))
        status, compose, _ = request("/postcards.php?" + postcard_url.query, jar=jar)
        postcard_return = re.search(r'href="([^"]*details\.php\?image_id=1813[^"]*)">Back to image</a>', compose)
        require(status == 200 and postcard_return and parse_qs(urlsplit(html.unescape(postcard_return[1])).query) == detail_params,
                "The E-Card form did not return to the same Lightbox detail.")
        vote_url = urlsplit(html.unescape(vote[1]))
        _, voted = post_public_rating(request, "/details.php?" + vote_url.query, {
            "id": "1813", "rating": "4", "__csrf": FormValue("__csrf", vote[0]).value,
        }, jar)
        require("Back to lightbox" in voted and 'from_lightbox_size=1' in voted,
                "Voting from a Lightbox detail lost the return path.")
        remove = re.search(r'<form class="fourcms-gallery-lightbox-action"[^>]*action="([^"]+)"[^>]*>.*?</form>', voted, re.S)
        require(remove and 'from_lightbox_page=3' in remove[1], "The Remove form did not carry its origin.")
        remove_url = urlsplit(html.unescape(remove[1]))
        status, _, location = request("/details.php?" + remove_url.query, {
            "action": "removefromlightbox", "id": "1813", "mode": "lightbox", "__csrf": FormValue("__csrf", remove[0]).value,
        }, jar=jar, header="location")
        destination = urlsplit(location)
        require(status in (302, 303) and 'from_lightbox_page=3' in destination.query and 'from_lightbox_image=1813' in destination.query and query(stored) == "1811 1812 1819",
                "Removing an item from its detail lost the return context or changed another saved item.")
        status, removed_detail, _ = request("/details.php?" + destination.query, jar=jar)
        result = re.search(r'class="fourcms-detail-lightbox-return" href="([^"]+)"', removed_detail)
        require(status == 200 and result and 'fourcms-detail-adjacent' not in removed_detail,
                "A removed item lost its Lightbox return or still offered adjacent items.")
        back_url = urlsplit(html.unescape(result[1]))
        query("UPDATE fixture_images SET image_active=0 WHERE image_id=1813;")
        try:
            status, unavailable, _ = request('/details.php?' + destination.query, jar=jar)
            require(status == 404 and f'href="{result[1]}">Back to lightbox</a>' in unavailable
                    and 'Tidal flats' not in unavailable,
                    "An unavailable saved image lost its collection return or exposed its title.")
        finally:
            query("UPDATE fixture_images SET image_active=1 WHERE image_id=1813;")
        status, clamped, _ = request("/lightbox.php?" + back_url.query, jar=jar)
        saved_cards = re.search(r'<ul class="fourcms-gallery-grid"[^>]*>.*?</ul>', clamped, re.S)
        require(status == 200 and 'aria-current="page">2' in clamped and saved_cards
                and "Lower dock" in saved_cards[0] and "Tidal flats" not in saved_cards[0]
                and clamped.count('id="fourcms-lightbox-return"') == 1
                and 'id="fourcms-lightbox-return" tabindex="-1">This image is no longer on this page' in clamped,
                "Returning after a removal did not use the last valid Lightbox page.")
        query("UPDATE fixture_lightboxes SET lightbox_image_ids='1811' WHERE user_id=1816;")
        last_detail = "/details.php?image_id=1811&mode=lightbox&from_lightbox_page=1&from_lightbox_size=1&from_lightbox_image=1811"
        status, last, _ = request(last_detail, jar=jar)
        last_remove = re.search(r'<form class="fourcms-gallery-lightbox-action"[^>]*>.*?</form>', last, re.S)
        require(status == 200 and last_remove, "The last saved media detail did not provide its Remove form.")
        status, _, location = request(last_detail, {
            "action": "removefromlightbox", "id": "1811", "mode": "lightbox", "__csrf": FormValue("__csrf", last_remove[0]).value,
        }, jar=jar, header="location")
        require(status in (302, 303) and query(stored) == "", "The last saved item was not removed.")
        status, after_last, _ = request("/details.php?" + urlsplit(location).query, jar=jar)
        require(status == 200 and 'fourcms-detail-lightbox-return' in after_last
                and 'fourcms-detail-adjacent' not in after_last, "An empty Lightbox claimed media neighbours from the album.")
        empty_back = re.search(r'class="fourcms-detail-lightbox-return" href="([^"]+)"', after_last)
        target = urlsplit(html.unescape(empty_back[1]))
        status, empty_return, _ = request("/lightbox.php?" + target.query, jar=jar)
        require(status == 200 and target.fragment == "fourcms-lightbox-return"
                and 'id="fourcms-lightbox-return" tabindex="-1">This image is no longer on this page' in empty_return
                and "Your lightbox is empty." in empty_return,
                "The last removal did not provide a focus destination in the empty collection.")
        query("UPDATE fixture_lightboxes SET lightbox_image_ids='1811 1812' WHERE user_id=1816;")
        status, _, _ = request("/lightbox.php", {
            "action": "removefromlightbox", "id": "1811", "__csrf": token,
        }, jar=jar)
        require(status in (302, 303) and query(stored) == "1812",
                "Removing a saved image changed a different saved entry.")
        status, hidden, _ = request("/lightbox.php?from_lightbox_size=1&page=4", jar=jar)
        clear_form = re.search(r'<form[^>]*>[^<]*(?:<input[^>]*>\s*)+<p>[^<]*</p>.*?</form>', hidden, re.DOTALL)
        token = FormValue("__csrf", clear_form[0]).value if clear_form else None
        require(status == 200 and token and 'name="action" value="clearlightbox"' in clear_form[0]
                and 'Your saved items are not visible here' in hidden and 'Your lightbox is empty.' not in hidden
                and 'Clear lightbox' in hidden and 'including any that are currently hidden' in hidden
                and 'The original files will be kept.' in hidden and 'name="perpagebox"' not in hidden
                and 'Restricted fixture image' not in hidden
                and 'class="fourcms-gallery-grid"' not in hidden and 'download.php?action=lightbox' not in hidden,
                "A Lightbox with only hidden entries did not offer just the permitted clear action.")
        clear_action = re.search(r'action="([^"]+)"', clear_form[0])
        clear_url = urlsplit(html.unescape(clear_action[1]))
        require(parse_qs(clear_url.query) == {"from_lightbox_size": ["1"]},
                "The clear form lost its explicit page size or reused a page outside the visible collection.")
        status, _, location = request("/lightbox.php?" + clear_url.query, {"action": "clearlightbox", "__csrf": token},
                                      jar=jar, header="location")
        emptied = urlsplit(location)
        _, cleared_page, _ = request(emptied.path + "?" + emptied.query, jar=jar)
        require(status == 303 and query(stored) == "" and parse_qs(emptied.query).get("from_lightbox_size") == ["1"]
                and 'tabindex="-1" role="status">Your lightbox was cleared.' in cleared_page
                and 'Your lightbox is empty.' in cleared_page and 'fourcms-lightbox-browse"' in cleared_page,
                "Clearing the Lightbox did not confirm removal of the remaining entries.")
        status, _, location = request("/lightbox.php?from_lightbox_size=1&page=99", {
            "action": "removefromlightbox", "id": "0", "__csrf": token,
        }, jar=jar, header="location")
        rejected = urlsplit(location)
        _, rejected_page, _ = request(rejected.path + "?" + rejected.query, jar=jar)
        require(status == 303 and query(stored) == "" and "page" not in parse_qs(rejected.query)
                and 'tabindex="-1" role="alert">The lightbox change could not be saved.' in rejected_page,
                "An unsuccessful collection action did not display its error in the collection.")
    finally:
        query("DELETE FROM fixture_images WHERE image_id=1819;"
              " DELETE FROM fixture_sessions WHERE session_user_id=1816;"
              " DELETE FROM fixture_lightboxes WHERE user_id=1816;"
              " DELETE FROM fixture_users WHERE user_id=1816;")


def check_upload_limit_notices(web):
    # Exercise Apache itself. PHP 8.6's development server rejects the request
    # before the gallery runs. Generate the body inside the disposable fixture.
    limit = int(execute(["docker", "exec", web, "php", "-r", "echo ini_parse_quantity(ini_get('post_max_size'));"]))
    require(0 < limit <= 16 * 1024 * 1024, "Unexpected fixture POST limit.")
    multipart_prefix = '--fourcms-fixture\r\nContent-Disposition: form-data; name="file"; filename="fixture.png"\r\n\r\n'
    multipart_suffix = '\r\n--fourcms-fixture--\r\n'
    script = r"""
        { printf '%s' "$3"; head -c "$1" /dev/zero; printf '%s' "$4"; } |
        curl --silent --show-error --max-time 15 --noproxy '*' \
            --connect-to 4cms.localhost:8411:127.0.0.1:80 --header 'Expect:' \
            --header 'Content-Type: multipart/form-data; boundary=fourcms-fixture' \
            --cookie fourcms_gallery_palette=dark --data-binary @- \
            --write-out '\n%{http_code} %header{cache-control}' \
            "http://4cms.localhost:8411$2"
    """

    def upload(route):
        payload = limit + 1 - len(multipart_prefix) - len(multipart_suffix)
        response = execute(["docker", "exec", web, "sh", "-ec", script, "upload",
                            str(payload), route, multipart_prefix, multipart_suffix])
        return response.rsplit("\n", 1)

    body, status = upload("/member.php?action=uploadimage&l=deutsch")
    require(status == "413 no-store" and '<html lang="de" data-gallery-theme="dark">' in body
            and 'class="fourcms-recovery-main"' in body and "<script" not in body
            and 'Wähle kleinere Dateien' in body and 'Zurück zum Upload' in body,
            f"Apache upload notice failed with {status!r}.")

    body, status = upload("/admin/images.php?action=saveimages&retry_count=3&retry_category=81&upload_lang=deutsch")
    require(status == "413 no-store" and '<html lang="de">' in body and 'Upload zu groß' in body
            and 'images.php?action=addimages&amp;num_newimages=3&amp;cat_id=81&amp;l=deutsch' in body
            and 'class="fourcms-acp-sidebar"' not in body and '<form' not in body,
            "Apache did not return a neutral batch retry page with the original context.")
    context = "4" * 32
    body, status = upload("/admin/images.php?action=saveimages&retry_count=3&batch_context=" + context)
    require(status == "413 no-store" and 'images.php?action=addimages&amp;batch_receipt=' + context in body,
            "An oversized retry linked to a different batch.")
    body, status = upload("/admin/images.php?action=updateimage&retry_image=18&source[]=ignored&upload_lang=spanish")
    require(status == "413 no-store" and '<html lang="es">' in body and 'Volver a la edición' in body
            and 'images.php?action=editimage&amp;image_id=18&amp;l=spanish' in body and 'ignored' not in body,
            "Apache did not preserve the image on retry or omit an invalid filter token.")
    body, status = upload("/admin/images.php?action=deleteimage")
    require(status.startswith("403 ") and 'CSRF check failed' in body,
            "An oversized request for another action bypassed the ordinary request checks.")
    print("Apache returned scoped 413 notices for gallery uploads and ACP batch and edit requests.")
    return limit


def check_gallery_media_labels(request, query, site):
    jar = "/tmp/gallery-media-labels.cookies"
    category = "41511"
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description,auth_viewcat,auth_viewimage) VALUES "
          "(41511,'Media label fixture','',0,0),(41512,'Hidden label fixture','',9,9);")
    fixtures = [
        ("picture.png", "Still label fixture", "", "Image details"),
        ("song.wav", "Audio label fixture", "Audio", "Audio details"),
        ("movie.mov", "Video label fixture", "Video", "Video details"),
        ("guide.pdf", "PDF label fixture", "PDF", "File details"),
        ("bundle.zip", "ZIP label fixture", "ZIP", "File details"),
        ("untyped", "Unknown label fixture", "", "View details"),
    ]
    media = site / "data/media" / category
    thumbnails = site / "data/thumbnails" / category
    media.mkdir()
    thumbnails.mkdir()
    (media / "picture.png").write_bytes(base64.b64decode(
        "iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGNQCYr6csSUQTUj6cfbEwAlpAZaViqlXgAAAABJRU5ErkJggg=="
    ))
    preview = thumbnails / "picture.png"
    shutil.copyfile(media / "picture.png", preview)
    types = ("image", "audio", "video", "file", "archive", "other")
    try:
        for index, (filename, name, badge, action) in enumerate(fixtures, 41511):
            thumb = "picture.png" if filename == "picture.png" else ""
            query(f"INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active,"
                  f"image_media_file,image_thumb_file,image_hits,image_date) VALUES "
                  f"({index},{category},'{name}','','',1,'{filename}','{thumb}',10,UNIX_TIMESTAMP());")
            status, home, _ = request("/", jar=jar)
            stage = home.split('class="fourcms-feature-stage"', 1)[-1].split('<template id="fourcms-feature-options">', 1)[0]
            link = re.search(r'class="fourcms-feature-view" href="([^"]+)">([^<]+)<span aria-hidden="true">→</span></a>', stage)
            require(status == 200 and link and f'details.php?image_id={index}' in link[1] and link[2] == action,
                    f"The single {filename} spotlight did not render its direct media action.")
            require((f'class="fourcms-gallery-media-kind">{badge}</span>' in stage if badge
                     else 'class="fourcms-gallery-media-kind"' not in stage),
                    f"The single {filename} spotlight mislabeled its media type.")
            if filename == "picture.png":
                require('/thumbnails/41511/picture.png' in stage and 'class="fourcms-media-placeholder"' not in stage,
                        "A stored thumbnail was replaced by the placeholder.")
                preview.unlink()
                _, missing_thumb, _ = request("/", jar=jar)
                require('data-media-type="image"' in missing_thumb
                        and 'class="sr-only">Still label fixture</span>' in missing_thumb,
                        "A removed still thumbnail did not get a named placeholder link.")
                shutil.copyfile(media / "picture.png", preview)
            else:
                media_type = types[index - 41511]
                require(f'class="fourcms-media-placeholder" data-media-type="{media_type}"' in stage
                        and f'class="sr-only">{name}</span>' in stage and '/icons/' not in stage,
                        f"The single {filename} retained a legacy icon or lost its link name.")
            if filename in ("picture.png", "song.wav"):
                status, detail, _ = request(f"/details.php?image_id={index}", jar=jar)
                require(status == 200 and ("Preview unavailable" in detail) == (filename == "song.wav")
                        and 'class="fourcms-detail-adjacent"' not in detail,
                        "The spotlight detail did not distinguish an available original from a missing file.")
            query(f"UPDATE fixture_images SET image_active=0 WHERE image_id={index};")
        query("UPDATE fixture_images SET image_active=1 WHERE cat_id=41511;"
              "INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active,"
              "image_media_file,image_hits,image_date) VALUES "
              "(41519,41512,'Restricted media marker','','',1,'private.zip',99,UNIX_TIMESTAMP());")
        expected_neighbors = dict(enumerate(types, 41511))
        seen_neighbors = set()
        for index in expected_neighbors:
            status, details, _ = request(f"/details.php?image_id={index}&l=deutsch", jar=jar)
            neighbors = re.search(r'<nav class="fourcms-detail-adjacent"[^>]*>(.*?)</nav>', details, re.S)
            require(status == 200 and neighbors, "The mixed album lost its adjacent media links.")
            for neighbor_id, direction, link in re.findall(
                r'<a [^>]+href="[^"]*details\.php\?image_id=(\d+)[^"]*" rel="(prev|next)">(.*?)</a>',
                neighbors[1], re.S,
            ):
                neighbor_id = int(neighbor_id)
                require(neighbor_id in expected_neighbors and neighbor_id != index
                        and ('Vorheriges Medium' if direction == 'prev' else 'Nächstes Medium') in link,
                        "A neighboring link lost the permitted item or its direction label.")
                media_type = expected_neighbors[neighbor_id]
                visual = ('/thumbnails/41511/picture.png' if media_type == 'image'
                          else f'class="fourcms-media-placeholder" data-media-type="{media_type}"')
                require(visual in link and '/data/media/' not in link,
                        f"The {media_type} link lost its preview or referenced the original file.")
                seen_neighbors.add(neighbor_id)
        require(seen_neighbors == set(expected_neighbors), "The neighbor preview test skipped a public media type.")
        query("UPDATE fixture_images SET image_hits=98 WHERE image_id=41512;")
        status, ranked, _ = request("/details.php?image_id=41512&from_rank=hits", jar=jar)
        neighbors = re.search(r'<nav class="fourcms-detail-adjacent"[^>]*>(.*?)</nav>', ranked, re.S)
        require(status == 200 and neighbors and 'rel="next"' in neighbors[1] and 'rel="prev"' not in neighbors[1]
                and 'image_id=41519' not in neighbors[1] and 'Restricted media marker' not in neighbors[1],
                "The global ranking treated a higher-ranked inaccessible item as a neighbor.")
        for origin, target in (
            ('from_rank=hits&from_rank_image=41512', 'top.php?rank=hits&amp;return_image=41512#fourcms-ranking-return'),
            ('from_rank=hits&from_home=popular', 'index.php#fourcms-gallery-popular'),
            ('from_home=latest', 'index.php#fourcms-gallery-latest'),
            ('from_spotlight=41512', 'index.php?feature=41512#fourcms-spotlight-return'),
        ):
            status, unavailable, _ = request('/details.php?image_id=41519&' + origin, jar=jar)
            require(status == 404 and f'href="./{target}"' in unavailable and 'Restricted media marker' not in unavailable,
                    'An unavailable item lost its ranking or home return, or exposed its title.')
        status, home, _ = request("/?l=deutsch", jar=jar)
        options = home.split('<template id="fourcms-feature-options">', 1)[-1].split("</template>", 1)[0]
        require(status == 200 and all(label in options for label in ('Bilddetails', 'Audiodetails', 'Videodetails', 'Dateidetails'))
                and "Restricted media marker" not in home, "The mixed spotlight lost its typed actions or permission scope.")
        for path, wrapper in ((f"/categories.php?cat_id={category}", "fourcms-gallery-image-card"),
                              (f"/top.php?cat_id={category}", "fourcms-ranking-card")):
            status, listing, _ = request(path, jar=jar)
            cards = re.findall(r'<(?:article|li) class="' + wrapper + r'">.*?</(?:article|li)>', listing, re.S)
            require(status == 200 and len(cards) >= len(fixtures) and "Restricted media marker" not in listing,
                    f"The media list did not show the expected public results at {path}.")
            for (filename, name, badge, _), media_type in zip(fixtures, types, strict=True):
                selected = next((card for card in cards if name in card), "")
                require(selected and (f'class="fourcms-gallery-media-kind">{badge}</span>' in selected if badge
                        else 'class="fourcms-gallery-media-kind"' not in selected), f"Incorrect media badge for {name} at {path}.")
                require((f'data-media-type="{media_type}"' in selected if filename != "picture.png"
                         else '/thumbnails/41511/picture.png' in selected),
                        f"The catalogue replaced the wrong preview for {name}.")
    finally:
        preview.unlink(missing_ok=True)
        thumbnails.rmdir()
        (media / "picture.png").unlink()
        media.rmdir()
        query("DELETE FROM fixture_images WHERE cat_id IN (41511,41512);"
              "DELETE FROM fixture_categories WHERE cat_id IN (41511,41512);")


def create_embedded_metadata_fixture(web, directory):
    plain = subprocess.check_output(["docker", "exec", web, "php", "-r",
                                     "imagejpeg(imagecreatetruecolor(32,18));"])
    editorial = subprocess.check_output([
        "docker", "exec", web, "php", "-r",
        '$p=tempnam(sys_get_temp_dir(),"meta"); imagejpeg(imagecreatetruecolor(32,18),$p); '
        '$caption="Synthetic caption " . str_repeat("Fjord",12); $credit="Synthetic editorial credit"; '
        '$tags="\\x1c\\x02".chr(120).pack("n",strlen($caption)).$caption; '
        '$tags.="\\x1c\\x02".chr(110).pack("n",strlen($credit)).$credit; '
        'echo iptcembed($tags,$p); unlink($p);',
    ])
    # TIFF IFD0 contains Make and the EXIF subdirectory pointer. The EXIF
    # subdirectory contains DateTimeOriginal. The strings follow both directories.
    make = b"4cms Fixture Camera\x00"
    date = b"2026:03:12 14:15:00\x00"
    exif_offset = 8 + 2 + 2 * 12 + 4
    data_offset = exif_offset + 2 + 12 + 4
    tiff = b"II" + struct.pack("<HIH", 42, 8, 2)
    tiff += struct.pack("<HHII", 271, 2, len(make), data_offset)
    tiff += struct.pack("<HHII", 34665, 4, 1, exif_offset) + struct.pack("<I", 0)
    tiff += struct.pack("<HHHII", 1, 36867, 2, len(date), data_offset + len(make))
    tiff += struct.pack("<I", 0) + make + date
    exif = b"Exif\x00\x00" + tiff
    segment = b"\xff\xe1" + struct.pack(">H", len(exif) + 2) + exif
    (directory / "metadata.jpg").write_bytes(editorial[:2] + segment + editorial[2:])
    (directory / "plain.jpg").write_bytes(plain)


def check_gallery_embedded_metadata(request, query, site, web):
    directory = site / "data/media/41513"
    directory.mkdir()
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description,auth_viewcat,auth_viewimage) VALUES "
          "(41513,'Embedded metadata fixture','',0,0);"
          "INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active,"
          "image_media_file,image_thumb_file) VALUES "
          "(41531,41513,'Embedded JPEG','','',1,'metadata.jpg',''),"
          "(41532,41513,'Plain JPEG','','',1,'plain.jpg','');")
    try:
        create_embedded_metadata_fixture(web, directory)
        jar = "/tmp/public-gallery-metadata.cookies"
        for language, capture in [
            ("english", "Capture data"), ("deutsch", "Aufnahmedaten"), ("spanish", "Datos de captura"),
        ]:
            status, body, _ = request(f"/details.php?image_id=41531&l={language}", jar=jar)
            require(status == 200 and '<summary id="fourcms-detail-exif"><span>' + capture in body
                    and "Synthetic editorial credit" not in body and "Synthetic caption" not in body,
                    f"Unconfirmed IPTC was displayed or EXIF was missing in {language}.")
            fields = re.search(r'<dl aria-labelledby="fourcms-detail-exif">(.*?)</dl>', body, re.S)
            require(fields and re.search(r'<dt>[^<]+</dt>\s*<dd>4cms Fixture Camera</dd>', fields[1]),
                    f"Rendered EXIF lost the field label or value in {language}.")
        status, plain, _ = request("/details.php?image_id=41532", jar=jar)
        require(status == 200 and 'class="fourcms-detail-metadata"' not in plain,
                "The plain JPEG showed an empty metadata disclosure.")
        query("UPDATE fixture_categories SET auth_viewimage=9 WHERE cat_id=41513;")
        status, restricted, _ = request("/details.php?image_id=41531", jar="/tmp/restricted-metadata.cookies")
        require(status == 404 and "4cms Fixture Camera" not in restricted and "Synthetic editorial credit" not in restricted,
                "The restricted image returned embedded metadata to a guest.")
    finally:
        query("DELETE FROM fixture_images WHERE cat_id=41513; DELETE FROM fixture_categories WHERE cat_id=41513;")
        shutil.rmtree(directory)
    print("Embedded EXIF, hidden unconfirmed IPTC, three languages and guest visibility passed.")


def check_media_players(request, query, site):
    # Use a separate album so playback never relies on a download grant.
    samples = Path(__file__).parent / 'demo-gallery/playback'
    directory = site / 'data/media/1871'
    previews = site / 'data/thumbnails/1871'
    directory.mkdir()
    previews.mkdir()
    query("INSERT INTO fixture_categories (cat_id,cat_parent_id,cat_name,cat_description,auth_viewcat,auth_viewimage,auth_download) "
          "VALUES (1871,0,'Playback','',0,0,9);")
    try:
        for index, (filename, tag, language, message) in enumerate((
            ('tone.wav', 'audio', 'deutsch', 'Diese Datei kann hier nicht abgespielt werden'),
            ('wide.mov', 'video', 'english', 'This file cannot be played here'),
            ('tall.mov', 'video', 'spanish', 'No se puede reproducir este archivo'),
            ('tone.mp3', 'audio', 'english', 'This file cannot be played here'),
        )):
            image_id = 1871 + index
            shutil.copyfile(samples / filename, directory / filename)
            preview = Path(filename).stem + ' cover.jpg'
            if index < 2:
                shutil.copyfile(samples / Path(filename).with_suffix('.jpg'), previews / preview)
            query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active,"
                  "image_media_file,image_thumb_file,image_date) VALUES "
                  f"({image_id},1871,'Sea & sky','','',1,'{filename}','{preview}',1700000000);")
            status, page, _ = request(f'/details.php?image_id={image_id}&l={language}', jar='/tmp/playback.cookies')
            player = re.search(fr'<{tag} [^>]+>', page)
            cover = './data/thumbnails/1871/' + preview.replace(' ', '%20')
            if tag == 'audio':
                require(f'<img src="{cover}" alt="">' in page, 'Missing audio artwork.')
            elif index == 1:
                require(player and f'poster="{cover}"' in player[0], 'Missing encoded video poster.')
            else:
                require(player and 'poster=' not in player[0], 'Missing preview must omit the poster.')
            require(status == 200 and player and ' controls ' in player[0] and 'preload="none"' in player[0]
                    and 'controlslist="nodownload"' in player[0] and 'autoplay' not in player[0] and 'loop' not in player[0]
                    and f'src="./data/media/1871/{filename}"' in player[0]
                    and 'aria-label="Sea &amp; sky"' in player[0] and message in page
                    and '<embed ' not in page and 'href="./download.php' not in page,
                    f'Unexpected playback markup, translation or download action for {filename}.')
        (previews / 'tone cover.jpg').unlink()
        query("UPDATE fixture_categories SET auth_download=0 WHERE cat_id=1871;")
        status, allowed, _ = request('/details.php?image_id=1871', jar='/tmp/playback-allowed.cookies')
        require(status == 200 and 'href="./download.php?image_id=1871' in allowed and '<audio ' in allowed
                and '/wav.gif' in allowed and 'tone%20cover.jpg' not in allowed,
                'An allowed gallery download was lost beside the player.')
        query("UPDATE fixture_categories SET auth_viewimage=9 WHERE cat_id=1871;")
        denied_route = '/details.php?image_id=1871'
        denied_jar = '/tmp/playback-denied.cookies'
        status, denied, cache = request(denied_route, jar=denied_jar)
        head_status, _, head_cache = request(denied_route, jar=denied_jar, head=True)
        require(status == head_status == 404 and cache == head_cache == 'private, no-store'
                and 'Media unavailable' in denied and 'Back to gallery' in denied
                and denied.rstrip().endswith('</html>')
                and '<audio ' not in denied and '/1871/tone.wav' not in denied,
                'Restricted media appeared in the viewer or lost its generic return.')
    finally:
        query("DELETE FROM fixture_images WHERE cat_id=1871; DELETE FROM fixture_categories WHERE cat_id=1871;")
        for filename in ('tone.wav', 'wide.mov', 'tall.mov', 'tone.mp3'):
            (directory / filename).unlink(missing_ok=True)
        for filename in ('tone cover.jpg', 'wide cover.jpg'):
            (previews / filename).unlink(missing_ok=True)
        previews.rmdir()
        directory.rmdir()
    print('Native WAV and MP3, landscape/portrait video, three languages and restricted actions passed.')


def check_media_file_views(request, query, site):
    directory = site / "data/media/1892"
    previews = site / "data/thumbnails/1892"
    directory.mkdir()
    previews.mkdir()
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description,auth_viewcat,auth_viewimage,auth_download) "
          "VALUES (1892,'File collection','',0,0,9);")
    previous_types = query("SELECT HEX(setting_value) FROM fixture_settings WHERE setting_name='allowed_mediatypes';")
    query("UPDATE fixture_settings SET setting_value=CONCAT(setting_value,',ppt,bin,jpeg') WHERE setting_name='allowed_mediatypes';")
    archive = BytesIO()
    with zipfile.ZipFile(archive, "w") as bundle:
        bundle.writestr(zipfile.ZipInfo("Readme.txt"), "A synthetic 4cms file fixture.\n")
    (directory / "sample.zip").write_bytes(archive.getvalue())
    # Minimal one-page PDF with a correct cross-reference table.
    pdf = bytearray(b"%PDF-1.4\n")
    offsets = []
    for index, obj in enumerate((b"<< /Type /Catalog /Pages 2 0 R >>",
                                b"<< /Type /Pages /Count 1 /Kids [3 0 R] >>",
                                b"<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] >>"), 1):
        offsets.append(len(pdf))
        pdf.extend(f"{index} 0 obj\n".encode() + obj + b"\nendobj\n")
    xref = len(pdf)
    pdf.extend(b"xref\n0 4\n0000000000 65535 f \n")
    for offset in offsets:
        pdf.extend(f"{offset:010d} 00000 n \n".encode())
    pdf.extend(f"trailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n{xref}\n%%EOF\n".encode())
    (directory / "sample.pdf").write_bytes(pdf)
    sample_jpeg = Path(__file__).parent / "demo-gallery/playback/wide.jpg"
    shutil.copyfile(sample_jpeg, previews / "File cover.jpg")
    shutil.copyfile(sample_jpeg, directory / "sample.jpeg")
    (directory / "sample.bin").write_bytes(b"Placeholder for a download-only fixture.\n")
    cases = (
        ("sample.pdf", "PDF", "deutsch", "Dokument", "File cover.jpg"),
        ("sample.zip", "ZIP", "english", "Archive", ""),
        ("sample.ppt", "PPT", "spanish", "Documento", ""),
        ("sample.mid", "MID", "english", "Legacy media format", ""),
        ("sample.ra", "RA", "english", "Legacy media format", ""),
        ("sample.rm", "RM", "english", "Legacy media format", ""),
        ("sample.swf", "SWF", "english", "Legacy media format", ""),
        ("missing.pdf", "PDF", "english", "Preview unavailable", ""),
        ("sample.bin", "BIN", "english", "Preview unavailable", ""),
    )
    try:
        for index, (filename, extension, language, title, thumbnail) in enumerate(cases, 1892):
            if extension in ("PPT", "MID", "RA", "RM", "SWF"):
                (directory / filename).write_bytes(b"Placeholder for a download-only fixture.\n")
            query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active,"
                  "image_media_file,image_thumb_file) VALUES "
                  f"({index},1892,'File & preview','','',1,'{filename}','{thumbnail}');")
            status, body, _ = request(f"/details.php?image_id={index}&l={language}", jar="/tmp/file-view.cookies")
            require(status == 200 and '<div class="fourcms-file-stage">' in body and f"<h2>{title}</h2>" in body
                    and '<embed ' not in body and '<object ' not in body and '<iframe ' not in body
                    and f"/1892/{filename}" not in body and 'href="./download.php' not in body
                    and 'class="fourcms-detail-download-options"' not in body,
                    f"The {extension or 'missing'} file view loaded the original or lost its presentation.")
            require(f'<span class="fourcms-file-format">{extension}</span>' in body, "The file format was lost.")
            if filename == "missing.pdf":
                require("The media file could not be loaded." in body and "This file is unavailable for download." in body,
                        "A missing file was shown as an available attachment.")
            if filename == "sample.bin":
                require("No preview is configured for this format." in body
                        and "This file is unavailable for download." in body,
                        "An available file without a renderer did not explain both states.")
            if thumbnail:
                require('src="./data/thumbnails/1892/File%20cover.jpg"' in body, "The local file preview was missing.")
        query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description) VALUES (1891,'No renderer album','');"
              " UPDATE fixture_images SET cat_id=1891 WHERE image_id=1900;")
        (site / "data/media/1891").mkdir()
        shutil.copyfile(directory / "sample.bin", site / "data/media/1891/sample.bin")
        try:
            status, album, _ = request("/categories.php?cat_id=1891", jar="/tmp/file-view.cookies")
            require(status == 200 and 'details.php?image_id=1900' in album
                    and 'class="fourcms-media-placeholder"' in album and "Template Error" not in album,
                    "A file without a renderer interrupted the album or its preview.")
        finally:
            query("UPDATE fixture_images SET cat_id=1892 WHERE image_id=1900;"
                  " DELETE FROM fixture_categories WHERE cat_id=1891;")
            shutil.rmtree(site / "data/media/1891")
        query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active,"
              "image_media_file,image_thumb_file) VALUES (1901,1892,'JPEG sample','','',1,'sample.jpeg','');")
        status, jpeg, _ = request("/details.php?image_id=1901", jar="/tmp/file-view.cookies")
        require(status == 200 and 'src="./data/media/1892/sample.jpeg"' in jpeg and 'fourcms-file-stage' not in jpeg,
                "The JPEG alias did not use the installed still-image renderer.")
        custom = site / "templates/default_960px/media/bin.html"
        try:
            custom.write_text('<p class="fixture-custom-preview">Fixture template</p>')
            status, configured, _ = request("/details.php?image_id=1900", jar="/tmp/file-view.cookies")
            require(status == 200 and "Fixture template" in configured and "No preview is configured" not in configured,
                    "The fallback overrode an installed media template.")
        finally:
            custom.unlink(missing_ok=True)
        query("UPDATE fixture_categories SET auth_download=0 WHERE cat_id=1892;")
        status, body, _ = request("/details.php?image_id=1893&l=english", jar="/tmp/file-download.cookies")
        require(status == 200 and "You can download this file." in body
                and body.count('href="./download.php?image_id=1893') == 1
                and 'fourcms-detail-download-options' not in body
                and 'download.php?action=zip' not in body,
                "The archive did not offer just the direct download.")
        status, file_only, _ = request("/details.php?image_id=1900&l=deutsch", jar="/tmp/file-download.cookies")
        require(status == 200 and "Für dieses Format ist keine Vorschau eingerichtet." in file_only
                and 'href="./download.php?image_id=1900' in file_only,
                "An authorized download disappeared because the original had no preview renderer.")
        status, original, _ = request("/download.php?image_id=1900", jar="/tmp/file-download.cookies", binary=True)
        require(status == 200 and original == (directory / "sample.bin").read_bytes(),
                "The downloadable file without a renderer did not deliver the original bytes.")
        status, content, disposition = request("/download.php?image_id=1893", jar="/tmp/file-download.cookies",
                                               binary=True, header="content-disposition")
        require(status == 200 and content == archive.getvalue() and "sample.zip" in disposition,
                "The archive download did not deliver the fixture file.")
        downloads = "SELECT image_downloads FROM fixture_images WHERE image_id=1893;"
        before = query(downloads)
        status, headers, _ = request("/download.php?image_id=1893", jar="/tmp/file-download.cookies", head=True)
        require(status == 200 and "Content-Disposition: attachment" in headers and query(downloads) == before,
                "The downloaded file could not be inspected with HEAD without incrementing its counter.")
        (directory / "sample.zip").unlink()
        try:
            status, failed, cache = request("/download.php?image_id=1893&l=deutsch&from_rank=downloads&from_rank_category=1892",
                                            jar="/tmp/file-download.cookies")
            require(status == 404 and "Download nicht verfügbar" in failed and "no-store" in cache
                    and 'details.php?image_id=1893&amp;from_rank=downloads&amp;from_rank_category=1892&amp;l=deutsch#fourcms-detail-title' in failed
                    and query(downloads) == before, "A removed file lost its contextual return or incremented downloads.")
        finally:
            (directory / "sample.zip").write_bytes(archive.getvalue())
        query("UPDATE fixture_images SET image_active=0 WHERE image_id=1893;")
        try:
            for operation in ("", "action=zip&"):
                status, hidden, _ = request('/download.php?' + operation + 'image_id=1893&l=deutsch'
                    '&page=2&from_album_size=1&from_album_category=1892&from_album_image=1892', jar="/tmp/file-download.cookies")
                require(status == 404 and 'Download nicht verfügbar' in hidden
                        and 'categories.php?cat_id=1892&amp;page=2&amp;from_album_size=1&amp;return_image=1892&amp;l=deutsch#fourcms-album-return' in hidden
                        and 'sample.zip' not in hidden and query(downloads) == before,
                        "An unpublished download exposed the file or lost its album return.")
        finally:
            query("UPDATE fixture_images SET image_active=1 WHERE image_id=1893;")
        status, unavailable, _ = request("/download.php?image_id=1893", jar="/tmp/uncached-download.cookies")
        require(status == 403 and "Open the media page" in unavailable and query(downloads) == before,
                "A direct request without a token could not recover via the media page.")
        retired = "/download.php?action=zip&image_id=1892"
        downloads = "SELECT image_downloads FROM fixture_images WHERE image_id=1892;"
        before = query(downloads)
        status, notice, _ = request(retired, jar="/tmp/file-download.cookies")
        require(status == 410 and "ZIP downloads for individual files have been removed." in notice
                and 'details.php?image_id=1892#fourcms-detail-title' in notice
                and query(downloads) == before,
                "The retired single-file ZIP did not lead back to the original or changed the download counter.")
        status, _, _ = request(retired, jar="/tmp/file-download.cookies", head=True)
        require(status == 410 and query(downloads) == before,
                "HEAD still exposed or counted a retired single-file archive.")
        status, missing, _ = request("/details.php?image_id=1899&l=english", jar="/tmp/file-download.cookies")
        require(status == 200 and "Preview unavailable" in missing and 'href="./download.php' not in missing,
                "A missing file without an alternative still offered a download.")
        query("UPDATE fixture_images SET image_download_url='./data/media/1892/sample.zip' WHERE image_id=1899;")
        status, alternate, _ = request("/details.php?image_id=1899&l=english", jar="/tmp/file-download.cookies")
        require(status == 200 and "Preview unavailable" in alternate and "You can download this file." in alternate
                and 'href="./download.php?image_id=1899' in alternate,
                "The missing preview suppressed the configured alternate download.")
        status, content, _ = request("/download.php?image_id=1899", jar="/tmp/file-download.cookies", binary=True)
        require(status == 200 and content == archive.getvalue(), "The configured alternate file was not delivered.")
        query("UPDATE fixture_settings SET setting_value=TRIM(BOTH ',' FROM "
              "REPLACE(CONCAT(',',setting_value,','),',zip,',',')) WHERE setting_name='allowed_mediatypes';")
        status, blocked_preview, _ = request("/details.php?image_id=1893&l=english", jar="/tmp/file-download.cookies")
        require(status == 200 and "Preview is disabled for this format." in blocked_preview
                and 'href="./download.php?image_id=1893' in blocked_preview,
                "Changing the preview format policy suppressed an existing file's download.")
        status, content, _ = request("/download.php?image_id=1893", jar="/tmp/file-download.cookies", binary=True)
        require(status == 200 and content == archive.getvalue(), "The existing archive was lost after a preview policy change.")
        query(f"UPDATE fixture_settings SET setting_value=CONCAT(UNHEX('{previous_types}'),',ppt') "
              "WHERE setting_name='allowed_mediatypes';")
        query("UPDATE fixture_categories SET auth_download=9 WHERE cat_id=1892;")
        status, content, _ = request("/download.php?image_id=1893", jar="/tmp/file-download.cookies", binary=True)
        require(status == 403 and b"do not have permission" in content and content != archive.getvalue(),
                "Revoking downloads did not protect delivery.")
        query("UPDATE fixture_settings SET setting_value='default' WHERE setting_name='template_dir';")
        try:
            status, classic, _ = request("/details.php?image_id=1893&l=english", jar="/tmp/file-classic.cookies")
            require(status == 200 and 'fourcms-file-stage' not in classic and "/zip.gif" in classic,
                    "The classic template lost its original archive display.")
        finally:
            query("UPDATE fixture_settings SET setting_value='default_960px' WHERE setting_name='template_dir';")
        query("UPDATE fixture_categories SET auth_viewimage=9 WHERE cat_id=1892;")
        status, body, _ = request("/details.php?image_id=1892", jar="/tmp/file-view.cookies")
        require(status == 404 and 'fourcms-file-stage' not in body, "A denied attachment showed its file view.")
    finally:
        query("DELETE FROM fixture_images WHERE cat_id=1892; DELETE FROM fixture_categories WHERE cat_id=1892;"
              f"UPDATE fixture_settings SET setting_value=UNHEX('{previous_types}') WHERE setting_name='allowed_mediatypes';")
        shutil.rmtree(directory)
        shutil.rmtree(previews)
    print("File previews, missing media, plug-in-free display and authorized archive delivery passed.")


def check_public_gallery(request, query, site, cache_enabled, admin_password):
    status, empty_rankings, _ = request("/top.php", jar="/tmp/empty-rankings.cookies")
    require(status == 200 and "No images are available for this selection." in empty_rankings
            and 'class="fourcms-ranking-grid"' not in empty_rankings,
            "The empty ranking page did not explain why no cards appear.")
    status, empty, _ = request("/", jar="/tmp/modern-gallery.cookies")
    theme = re.search(r'<select[^>]*data-gallery-theme[^>]*>(.*?)</select>', empty, re.DOTALL)
    require(status == 200 and re.search(r'<main[^>]*id="fourcms-gallery-content"', empty)
            and theme and re.findall(r'<option value="([^"]+)"', theme[1]) == ["system", "light", "dark"]
            and 'fourcms-gallery.css' in empty and 'fourcms-tabler.min.css' not in empty
            and 'href="http://www.4homepages.de"' in empty and 'Powered by <b>4images</b>' in empty,
            "The gallery frame did not use local scoped assets, preserve credit or render the three preferences.")
    require("No categories found." in empty and 'class="fourcms-gallery-grid"' not in empty
            and 'class="fourcms-gallery-spotlight"' not in empty
            and '<h2 id="fourcms-gallery-popular"' not in empty
            and re.search(r'<nav class="fourcms-gallery-discovery"[^>]*id="fourcms-gallery-popular" tabindex="-1"', empty)
            and 'name="search_keywords"' in empty and 'search_new_images=1' in empty,
            "The empty start page lost its search, category or latest-image navigation.")
    header = re.search(r'<header class="fourcms-gallery-header">.*?</header>', empty, re.DOTALL)
    require("<title> · " not in empty and "<title>Error · " not in empty,
            "A normal gallery title inherited the error prefix.")
    require(header and 'class="fourcms-nav-login"' in header[0] and 'class="fourcms-nav-register"' in header[0]
            and 'class="fourcms-gallery-header-search"' in header[0]
            and 'name="search_keywords"' in header[0] and 'Advanced search' in header[0]
            and empty.count('id="fourcms-gallery-search"') == 1
            and 'class="fourcms-gallery-search"' not in empty[header.end():],
            "The public quick search was missing from the header or duplicated in the page body.")
    require('class="fourcms-gallery-category-nav"' not in header[0] and 'fourcms-footer-directory' not in empty
            and 'name="jumpbox"' not in empty, "The empty gallery offered category navigation without any destinations.")
    style_status, style, _ = request("/templates/default_960px/fourcms-gallery.css")
    stylesheet = site / "templates/default_960px/fourcms-gallery.css"
    style_version = hashlib.sha256(stylesheet.read_bytes()).hexdigest()[:12]
    require(style_status == 200 and "tailwindcss v4.1.12" in style and ".fourcms-gallery" in style,
            "The compiled local Flowbite and Tailwind stylesheet did not load.")
    require(f'fourcms-gallery.css?v={style_version}"' in empty,
            "The gallery header did not link its installed stylesheet version.")

    query("INSERT INTO fixture_categories (cat_id,cat_parent_id,cat_name,cat_description,auth_viewcat,auth_viewimage,auth_upload,"
          "auth_download,auth_vote,auth_sendpostcard,auth_readcomment,auth_postcomment) VALUES "
          "(1811,0,'Coastal studies','Fixture collection',0,0,2,0,0,0,0,0),"
          "(1812,0,'Restricted studies','',0,9,9,9,9,9,9,9),"
          "(1814,1811,'Empty inlet','An empty visible subcategory',0,0,2,0,0,0,0,0),"
          "(1815,1811,'Hidden inlet','An invisible subcategory',9,9,9,9,9,9,9,9),"
          "(1817,1815,'Behind closed inlet','Public setting beneath a restricted ancestor',0,0,2,0,0,0,0,0),"
          "(1818,1814,'Outer bay','A third level in the public route',0,0,2,0,0,0,0,0);")
    query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active,"
          "image_media_file,image_thumb_file,image_date) VALUES "
          "(1812,1812,'Restricted fixture image','','',1,'private.png','private.png',UNIX_TIMESTAMP());"
          "UPDATE fixture_images SET image_hits=100 WHERE image_id=1812;")
    status, restricted, _ = request("/", jar="/tmp/modern-gallery.cookies")
    require(status == 200 and "Restricted studies" in restricted and "Restricted fixture image" not in restricted
            and 'id="fourcms-gallery-random"' not in restricted and '<h2 id="fourcms-gallery-popular"' not in restricted,
            "The gallery exposed a restricted image when it was the only spotlight and ranking candidate.")
    restricted_card = next(card for card in re.findall(r'<article class="fourcms-gallery-category">.*?</article>', restricted, re.S)
                           if '>Restricted studies<' in card)
    require('>Restricted media</span>' in restricted_card and 'class="fourcms-gallery-new"' not in restricted_card,
            "The public category card disclosed the number or recency of restricted media.")
    require('<div class="fourcms-gallery-stats"><b>0</b> images in <b>4</b> categories.</div>' in restricted,
            "The public home total included media a visitor could not view.")
    category_header = restricted.split('<header', 1)[1].split('</header>', 1)[0]
    require('class="fourcms-album-filter" hidden' in category_header and 'Find categories' in category_header
            and 'Outer bay' in category_header and 'Hidden inlet' not in category_header
            and 'Behind closed inlet' not in category_header,
            "Category filtering needs the visible tree only and must stay hidden without scripts.")
    home_jump = re.search(r'<form [^>]*name="jumpbox"[^>]*>.*?</form>', restricted, re.DOTALL)
    require(home_jump and '<select name="cat_id" class="categoryselect" required>' in home_jump[0]
            and '<option value="">Select category</option>' in home_jump[0]
            and '<option value="1818">Coastal studies › Empty inlet › Outer bay</option>' in home_jump[0]
            and all(name not in home_jump[0] for name in ('Hidden inlet', 'Behind closed inlet')),
            "The native category choice lost the visible hierarchy, its empty state or permission scope.")
    query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active,"
          "image_media_file,image_thumb_file,image_date,image_allow_comments,image_comments) VALUES "
          "(1811,1811,'Harbour & light','Synthetic gallery fixture','coastal',1,'harbour.png','harbour.png',1700000010,1,1),"
          "(1813,1811,'Tidal flats','Adjacent image','',1,'harbour.png','harbour.png',1700000005,0,0);"
          "UPDATE fixture_images SET image_hits=10 WHERE image_id=1813;"
          "INSERT INTO fixture_comments (comment_id,image_id,user_id,user_name,comment_headline,comment_text,comment_date) "
          "VALUES (1811,1811,-1,'Gallery guest','Harbour notes','Synthetic comment',1700000030);")
    png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLttAAAAABJRU5ErkJggg==")
    for base in ("media", "thumbnails"):
        path = site / "data" / base / "1811"
        path.mkdir()
        (path / "harbour.png").write_bytes(png)
    status, home, _ = request("/", jar="/tmp/modern-gallery.cookies")
    require(home.count('class="fourcms-category-cover"') == 1
            and 'class="fourcms-category-cover" src="./data/thumbnails/1811/harbour.png"' in home,
            "Only the visible album with a usable thumbnail should have a cover.")
    latest = re.search(r'<section[^>]*aria-labelledby="fourcms-gallery-latest">.*?</section>', home, re.S)
    require(status == 200 and latest and "Currently there are no new images." in latest[0]
            and 'class="fourcms-gallery-grid"' not in latest[0]
            and 'id="fourcms-gallery-popular"' in home and 'id="fourcms-gallery-random"' in home,
            "Older images must remain discoverable without appearing in the home shelf for new images.")
    spotlight_jar = "/tmp/home-spotlight.cookies"
    status, featured, _ = request("/index.php?feature=1811&l=deutsch", jar=spotlight_jar)
    first_slide = featured.split('<div class="fourcms-feature-stage">', 1)[-1].split('<template', 1)[0]
    feature_links = re.findall(r'href="([^"]*details\.php\?image_id=1811[^"]*from_spotlight=1811[^"]*)"', first_slide)
    require(status == 200 and 'data-feature-return' in featured and len(feature_links) == 3
            and 'Harbour &amp; light' in first_slide,
            "The selected spotlight must render the requested image and give its three links the same origin.")
    status, detail, _ = request(urljoin("/", html.unescape(feature_links[0])), jar=spotlight_jar)
    return_link = re.search(r'class="fourcms-detail-search-return" href="([^"]*#fourcms-spotlight-return)"', detail)
    adjacent = re.search(r'class="fourcms-detail-(?:next|previous)" href="([^"]*image_id=1813[^"]*)"', detail)
    require(status == 200 and return_link and 'feature=1811' in return_link[1] and 'l=deutsch' in return_link[1]
            and adjacent and 'from_spotlight=1811' in adjacent[1] and adjacent[1].endswith('#fourcms-detail-title'),
            "Spotlight details must retain the selected image through the album's neighbor link.")
    status, neighbor, _ = request(urljoin("/", html.unescape(adjacent[1])), jar=spotlight_jar)
    require(status == 200 and 'feature=1811' in neighbor and '#fourcms-spotlight-return' in neighbor,
            "An album neighbor replaced the spotlight return selection.")
    status, unavailable, _ = request("/index.php?feature=1812", jar=spotlight_jar)
    require(status == 200 and 'id="fourcms-feature-unavailable"' in unavailable
            and 'Restricted fixture image' not in unavailable,
            "A spotlight return exposed an active image without view permission.")
    status, invalid_feature, _ = request("/index.php?feature%5B%5D=1811", jar=spotlight_jar)
    require(status == 200 and 'data-feature-return' not in invalid_feature,
            "An array parameter was accepted as a spotlight selection.")
    settings_status, settings, _ = request("/admin/settings.php?action=modifysettings&section=categories")
    require(settings_status == 200 and "Subcategories per preview" in settings
            and "Use 0 to hide those links" in settings and 'id="settings-num_subcats"' in settings,
            "The ACP did not explain how the category link limit works.")
    limit = int(query("SELECT setting_value FROM fixture_settings WHERE setting_name='num_subcats';"))
    query("INSERT INTO fixture_categories (cat_id,cat_parent_id,cat_name,cat_description,auth_viewcat,auth_viewimage) "
          "VALUES (1899,1811,'Second fixture inlet','',0,0);"
          "UPDATE fixture_settings SET setting_value=1 WHERE setting_name='num_subcats';")
    try:
        status, limited, _ = request("/", jar="/tmp/modern-gallery.cookies")
        coast = next(card for card in re.findall(r'<article class="fourcms-gallery-category">.*?</article>', limited, re.S)
                     if '>Coastal studies<' in card)
        require(status == 200 and 'class="fourcms-gallery-category-sub" role="list"' in coast
                and re.search(r'cat_id=1811[^"]*#fourcms-category-children" aria-label="1 more subcategory · Coastal studies">1 more subcategory</a>', coast)
                and 'Hidden inlet' not in coast and 'Behind closed inlet' not in coast,
                "The category preview did not count the remaining visible children or link to their section.")
        status, complete, _ = request("/categories.php?cat_id=1811", jar="/tmp/modern-gallery.cookies")
        children = re.search(r'<section[^>]*aria-labelledby="fourcms-category-children">.*?</section>', complete, re.S)
        require(status == 200 and children and "Empty inlet" in children[0] and "Second fixture inlet" in children[0]
                and "Hidden inlet" not in children[0],
                "The category page failed to list all visible children independently of the preview limit.")
        query("UPDATE fixture_settings SET setting_value=0 WHERE setting_name='num_subcats';")
        status, no_preview, _ = request("/", jar="/tmp/modern-gallery.cookies")
        require(status == 200 and 'class="fourcms-gallery-category-sub"' not in no_preview,
                "A zero preview limit still rendered direct child links.")
    finally:
        query(f"UPDATE fixture_settings SET setting_value={limit} WHERE setting_name='num_subcats';"
              "DELETE FROM fixture_categories WHERE cat_id=1899;")
    # Exercise a three-level branch with a real local thumbnail and then revoke its visibility.
    nested = site / "data/thumbnails/1818"
    nested.mkdir()
    preview = nested / "nested.png"
    preview.hardlink_to(site / "data/thumbnails/1811/harbour.png")
    try:
        query("UPDATE fixture_images SET image_thumb_file='missing.png' WHERE image_id=1813;")
        status, fallback, _ = request("/", jar="/tmp/modern-gallery.cookies")
        require(status == 200 and 'class="fourcms-category-cover" src="./data/thumbnails/1811/harbour.png"' in fallback,
                "A missing newer thumbnail suppressed an available older album cover.")
        status, detail, _ = request("/details.php?image_id=1811", jar="/tmp/modern-gallery.cookies")
        neighbor = re.search(r'<nav class="fourcms-detail-adjacent"[^>]*>.*?</nav>', detail, re.DOTALL)
        require(status == 200 and neighbor and 'Tidal flats' in neighbor[0] and '<img' not in neighbor[0]
                and 'details.php?image_id=1813' in neighbor[0],
                "A missing adjacent thumbnail must leave a working text link without a broken preview.")
        query("UPDATE fixture_images SET cat_id=1818,image_thumb_file='nested.png',image_date=UNIX_TIMESTAMP() WHERE image_id=1813;")
        for route in ("/", "/categories.php?cat_id=1811"):
            status, branch, _ = request(route, jar="/tmp/modern-gallery.cookies")
            require(status == 200 and 'class="fourcms-category-cover" src="./data/thumbnails/1818/nested.png"' in branch,
                    "An accessible nested thumbnail did not reach its parent album.")
            nested_card = next(card for card in re.findall(r'<article class="fourcms-gallery-category">.*?</article>', branch, re.S)
                               if ('>Coastal studies<' if route == "/" else '>Empty inlet<') in card)
            require(('>2 media items</span>' if route == "/" else '>1 media item</span>') in nested_card
                    and 'class="fourcms-gallery-new"' in nested_card,
                    "The visible nested item did not contribute to the branch number and new badge.")
        query("UPDATE fixture_categories SET auth_viewimage=9 WHERE cat_id=1818;")
        status, branch, _ = request("/", jar="/tmp/modern-gallery.cookies")
        require(status == 200 and "nested.png" not in branch
                and 'class="fourcms-category-cover" src="./data/thumbnails/1811/harbour.png"' in branch,
                "The parent album retained a restricted cover after image visibility changed.")
        coast = next(card for card in re.findall(r'<article class="fourcms-gallery-category">.*?</article>', branch, re.S)
                     if '>Coastal studies<' in card)
        require('>1 media item</span>' in coast and 'class="fourcms-gallery-new"' not in coast,
                "The parent album still disclosed the count or recency of a restricted descendant.")
    finally:
        query("UPDATE fixture_images SET cat_id=1811,image_thumb_file='harbour.png',image_date=1700000005 WHERE image_id=1813;"
              " UPDATE fixture_categories SET auth_viewimage=0 WHERE cat_id=1818;")
        preview.unlink()
        nested.rmdir()
    try:
        query("UPDATE fixture_images SET image_date=UNIX_TIMESTAMP()-1 WHERE image_id=1811;")
        status, mixed, _ = request("/", jar="/tmp/home-recency.cookies")
        mixed_latest = re.search(r'<section[^>]*aria-labelledby="fourcms-gallery-latest">.*?</section>', mixed, re.S)
        link = re.search(r'href="([^"]*search_new_images=1[^"]*)"', mixed_latest[0]) if mixed_latest else None
        require(status == 200 and link and "Harbour &amp; light" in mixed_latest[0] and "Tidal flats" not in mixed_latest[0]
                and "Restricted fixture image" not in mixed_latest[0],
                "Only recent visible images should appear in the home shelf for new images.")
        require(not preview_rating(mixed_latest[0], 1811), "The home thumbnail printed a rating before the first vote.")
        outcome, full_list, _ = request(urljoin("/", html.unescape(link[1])), jar="/tmp/home-recency.cookies")
        matches = re.search(r'<div class="fourcms-search-matches">\s*<ul[^>]*>.*?</ul>', full_list, re.S)
        require(outcome == 200 and matches and "Harbour &amp; light" in matches[0] and "Tidal flats" not in matches[0]
                and "Restricted fixture image" not in matches[0],
                "The full list must use the same recency and visibility rules as the home shelf.")
        query("UPDATE fixture_images SET image_date=UNIX_TIMESTAMP()-10 WHERE image_id IN (1811,1813);")
        status, tied_home, _ = request("/", jar="/tmp/home-recency.cookies")
        tied_latest = re.search(r'<section[^>]*aria-labelledby="fourcms-gallery-latest">.*?</section>', tied_home, re.S)
        require(status == 200 and tied_latest and tied_latest[0].index("Tidal flats") < tied_latest[0].index("Harbour &amp; light"),
                "The newest shelf should break ties by descending image ID.")
        direct = re.search(r'href="([^"]*details\.php\?image_id=1813[^"]*from_home=latest[^"]*)"', tied_latest[0])
        require(direct, "The latest media shelf did not identify its direct links.")
        status, opened, _ = request(urljoin("/", html.unescape(direct[1])), jar="/tmp/home-recency.cookies")
        require(status == 200 and re.search(r'class="fourcms-detail-search-return" href="[^"]*index\.php[^"]*#fourcms-gallery-latest"', opened)
                and re.search(r'class="fourcms-detail-next" href="[^"]*image_id=1811[^"]*from_home=latest', opened)
                and 'class="fourcms-detail-previous"' not in opened,
                "The direct link must use the latest shelf order and return to the same shelf.")
        status, tied_list, _ = request("/search.php?search_new_images=1", jar="/tmp/home-recency.cookies")
        tied_matches = re.search(r'<div class="fourcms-search-matches">\s*<ul[^>]*>.*?</ul>', tied_list, re.S)
        require(status == 200 and tied_matches and tied_matches[0].index("Tidal flats") < tied_matches[0].index("Harbour &amp; light"),
                "The full new-images list must break ties in the same order as the home shelf.")
        first_link = re.search(r'href="([^"]*details\.php\?image_id=1813[^"]*from_search_ref=[^"]*)"', tied_matches[0])
        require(first_link, "The first recent image lost its list context.")
        detail_status, first_detail, _ = request(urljoin("/", html.unescape(first_link[1])), jar="/tmp/home-recency.cookies")
        require(detail_status == 200
                and re.search(r'class="fourcms-detail-next" href="[^"]*details\.php\?image_id=1811[^"]*"', first_detail)
                and 'class="fourcms-detail-previous"' not in first_detail
                and 'class="fourcms-detail-search-return"' in first_detail,
                "The detail must follow the order of the new-images list and retain its return link.")
        notices = []
        for shelf, action, message in (
            ("latest", "addtolightbox", "Added to your lightbox."),
            ("popular", "removefromlightbox", "Removed from your lightbox."),
        ):
            status, signed_home, _ = request("/")
            area = re.search(rf'<section[^>]*aria-labelledby="fourcms-gallery-{shelf}">.*?</section>', signed_home, re.S)
            form = re.search(r'<form class="fourcms-gallery-lightbox-action"[^>]*action="([^"]*)"[^>]*>'
                             r'(?:(?!</form>).)*?name="id" value="1813"(?:(?!</form>).)*?</form>', area[0], re.S) if area else None
            require(status == 200 and form and FormValue("action", form[0]).value == action
                    and FormValue("lightbox_shelf", form[0]).value == shelf,
                    "The home card did not offer the correct action with its shelf identifier.")
            status, _, location = request(urljoin("/", html.unescape(form[1])), {
                "id": "1813", "action": action, "lightbox_shelf": shelf, "__csrf": FormValue("__csrf", form[0]).value,
            }, header="location")
            returned = urlsplit(location)
            args = parse_qs(returned.query)
            require(status == 302 and returned.path == "/index.php" and returned.fragment == "fourcms-lightbox-feedback"
                    and args.get("lightbox_shelf") == [shelf] and re.fullmatch(r"[a-f0-9]{24}", args.get("lightbox_receipt", [""])[0]),
                    "The home action redirected away from its shelf.")
            notices.append((shelf, message, returned.path + "?" + returned.query))
        for shelf, message, returned in reversed(notices):
            other_shelf = "latest" if shelf == "popular" else "popular"
            different = returned.replace(f"lightbox_shelf={shelf}", f"lightbox_shelf={other_shelf}")
            require('id="fourcms-lightbox-feedback"' not in request(different)[1],
                    "A receipt should not appear in a different shelf.")
            status, receipt_home, _ = request(returned)
            require(status == 200 and receipt_home.count('id="fourcms-lightbox-feedback"') == 1
                    and re.search(rf'id="fourcms-lightbox-feedback" tabindex="-1">\s*<span role="status">{re.escape(message)}</span>'
                                  rf'.*?</div>\s*<section[^>]*aria-labelledby="fourcms-gallery-{shelf}"', receipt_home, re.S)
                    and 'id="fourcms-lightbox-feedback"' not in request(returned)[1],
                    "The correct home receipt should appear once, just before the originating shelf.")
    finally:
        query("UPDATE fixture_images SET image_date=CASE image_id WHEN 1811 THEN 1700000010 ELSE 1700000005 END "
              "WHERE image_id IN (1811,1813);")
    spotlight = re.search(r'<section class="fourcms-gallery-random"[^>]*>.*?</section>', home, re.DOTALL)
    discovery = re.search(r'<nav class="fourcms-gallery-discovery"[^>]*>.*?</nav>', home, re.DOTALL)
    popular = re.search(r'<section[^>]*aria-labelledby="fourcms-gallery-popular">.*?</section>', home, re.DOTALL)
    ranked = re.search(r'href="([^"]*details\.php\?image_id=1813[^"]*from_home=popular[^"]*)"', popular[0]) if popular else None
    require(ranked and 'from_rank=hits' in ranked[1], "The popular shelf did not carry its ranking context.")
    rank_status, rank_opened, _ = request(urljoin("/", html.unescape(ranked[1])), jar="/tmp/home-popular.cookies")
    require(rank_status == 200 and re.search(r'class="fourcms-detail-ranking-return" href="[^"]*index\.php[^"]*#fourcms-gallery-popular"', rank_opened)
            and 'from_rank=hits&amp;from_home=popular' in rank_opened,
            "The popular shelf detail lost its fixed home return or action context.")
    for shelf, route in (
        ("latest", "/details.php?image_id=1811&from_home=latest"),
        ("popular", "/details.php?image_id=1813&from_rank=hits&from_home=popular"),
    ):
        _, editable, _ = request(route)
        token = FormValue("__csrf", editable).value
        image_id = parse_qs(urlsplit(route).query)["image_id"][0]
        require(token, "The shelf detail did not provide a CSRF token.")
        for action in ("addtolightbox", "removefromlightbox"):
            result, _, destination = request(route,
                {"action": action, "id": image_id, "__csrf": token}, header="location")
            returned = urlsplit(destination)
            require(result in (302, 303) and returned.path == "/details.php"
                    and parse_qs(returned.query).get("from_home") == [shelf],
                    "A Lightbox action lost the originating home shelf in its redirect.")
    latest = re.search(r'<section[^>]*aria-labelledby="fourcms-gallery-latest">.*?</section>', home, re.DOTALL)
    require(status == 200 and 'class="fourcms-gallery-category-grid"' in home
            and 'class="fourcms-gallery-grid"' in home and "Coastal studies" in home
            and "Harbour &amp; light" in home and "Restricted fixture image" not in home
            and spotlight and 'class="fourcms-gallery-spotlight-media"' in spotlight[0]
            and '<template id="fourcms-feature-options">' in spotlight[0]
            and 'class="fourcms-feature-controls" hidden' in spotlight[0]
            and 'data-step="-1"' in spotlight[0] and 'data-step="1"' in spotlight[0]
            and 'image_id=1812' not in spotlight[0]
            and re.search(r'href="[^"]*details\.php\?image_id=181[13]', spotlight[0])
            and discovery and 'href="#fourcms-gallery-categories"' in discovery[0]
            and popular and "Tidal flats" in popular[0] and "Harbour &amp; light" not in popular[0]
            and "Restricted fixture image" not in popular[0] and "top.php" in popular[0]
            and latest and 'search_new_images=1' in latest[0]
            and spotlight.end() < discovery.start() < popular.start()
            < home.index('id="fourcms-gallery-latest"') < home.index('id="fourcms-gallery-categories"')
            < home.index('id="fourcms-gallery-account"')
            and "thumbnails/1811/harbour.png" in home and "details.php?image_id=1811" in home,
            "The public spotlight, image grid, category grid or account area did not preserve the expected content and order.")
    excerpts = re.findall(r'<p class="fourcms-gallery-spotlight-excerpt">(.*?)</p>', spotlight[0])
    require(set(excerpts) == {"Synthetic gallery fixture", "Adjacent image"}
            and 'fourcms-gallery-spotlight-excerpt' not in home[spotlight.end():],
            "Each home slide needs its own description in the spotlight.")
    try:
        query("UPDATE fixture_images SET image_description=CONCAT('<style>.ignored { color: red }</style>', "
              "'[b]Coastal[/b]', CHAR(10), "
              "'wind & {header}. ', REPEAT('tide ', 70)) WHERE image_id=1811;"
              "UPDATE fixture_images SET image_description='' WHERE image_id=1813;"
              "UPDATE fixture_images SET image_description='Restricted excerpt fixture' WHERE image_id=1812;")
        status, excerpt_home, _ = request("/", jar="/tmp/modern-gallery.cookies")
        excerpts = set(re.findall(r'<p class="fourcms-gallery-spotlight-excerpt">(.*?)</p>', excerpt_home))
        require(status == 200 and len(excerpts) == 1
                and re.fullmatch(r'Coastal wind &amp; &#123;header&#125;\. (?:tide ){21,25}tide…', next(iter(excerpts)))
                and 'Restricted excerpt fixture' not in excerpt_home,
                "The spotlight excerpt must remain optional, brief, plain text and limited to visible media.")
    finally:
        query("UPDATE fixture_images SET image_description=CASE image_id WHEN 1811 THEN 'Synthetic gallery fixture' "
              "WHEN 1813 THEN 'Adjacent image' ELSE '' END WHERE image_id IN (1811,1812,1813);")
    original_credit = re.compile(r'<p id="copyright"[^>]*>\s*Powered by <b>4images</b> 1\.11\b.*?'
                                 r'Copyright &copy; 2002-\d{4} <a href="http://www\.4homepages\.de"[^>]*>4homepages\.de</a>', re.S)
    for path in ("/categories.php?cat_id=1811", "/details.php?image_id=1811", "/search.php", "/top.php"):
        status, page, _ = request(path, jar="/tmp/modern-gallery.cookies")
        require(status == 200 and re.search(r'<main[^>]*id="fourcms-gallery-content"', page) and 'id="copyright"' in page,
                f"The shared gallery frame did not render on {path}.")
        footer = page.partition('<footer class="fourcms-gallery-footer">')[2]
        require('fourcms-footer-directory' in footer and 'Coastal studies' in footer and 'Restricted studies' in footer
                and 'Hidden inlet' not in footer and 'Behind closed inlet' not in footer,
                f"The footer lost visible roots or included a hidden branch on {path}.")
        require(page.count('id="fourcms-gallery-start"') == 1 and 'href="#fourcms-gallery-start"' in footer
                and 'Unofficial community extension for 4images' in footer
                and original_credit.search(footer)
                and '<p><strong>4cms</strong> · Development build</p>' in footer
                and '<p>Copyright © 2026 Sunny C.</p>' in footer
                and all(target in footer for target in ('index.php', 'search_new_images=1', 'top.php', 'Advanced search')),
                f"The gallery footer lost navigation or attribution on {path}.")
    category_route = "/categories.php?cat_id=1811"
    category_jar = "/tmp/gallery-pagination.cookies"
    status, category, _ = request(category_route, jar=category_jar)
    require(status == 200 and '<div class="fourcms-gallery-category-page">' in category
            and '<h1>Coastal studies</h1>' in category and "Fixture collection" in category
            and 'class="fourcms-gallery-grid"' in category and 'class="fourcms-gallery-category-grid"' in category
            and re.search(r'class="fourcms-category-ranking" href="[^"]*top[.]php[?]cat_id=1811(?:&amp;[^"]*)?"', category)
            and "Empty inlet" in category and "Hidden inlet" not in category
            and 'class="fourcms-category-upload"' not in category and '/rss.php?action=images&amp;cat_id=1811' in category,
            "The category page lost its description, image grid, subcategories or upload permissions.")
    category_body = category.split('<div class="fourcms-gallery-category-page">', 1)[1]
    shortcuts = re.search(r'<nav class="fourcms-category-sections"[^>]*>.*?</nav>', category_body, re.DOTALL)
    require(shortcuts and 'aria-label="In this album"' in shortcuts[0]
            and re.findall(r'href="(#[^"]+)"', shortcuts[0]) == ["#fourcms-category-children", "#fourcms-category-options"]
            and re.findall(r'class="fourcms-category-section-count">(\d+)</span>', shortcuts[0]) == ["1", "2"]
            and '<h2 id="fourcms-category-children" tabindex="-1">' in category_body,
            "The album shortcuts do not reflect the visible direct subalbums or own media.")
    account_panel = re.search(r'<details class="fourcms-category-account">.*?</details>', category_body, re.DOTALL)
    require(category_body.index('id="fourcms-category-children"') < category_body.index('id="fourcms-category-images"')
            < category_body.index('name="perpagebox"') < category_body.index('class="fourcms-gallery-grid"')
            < category_body.index('class="fourcms-category-tools"')
            and category.count('name="search_keywords"') == 1
            and 'name="search_keywords"' not in category_body
            and account_panel and 'name="user_name"' in account_panel[0] and 'name="user_password"' in account_panel[0]
            and 'name="jumpbox"' in category_body,
            "The category lost the album-first order, image controls or supplementary navigation.")
    page_menu = re.search(r'<ul class="fourcms-gallery-category-tree">.*?</ul>\s*</div>', category, re.DOTALL)
    require(page_menu and all(label in page_menu[0] for label in ('Coastal studies', 'Empty inlet', 'Outer bay'))
            and all(label not in page_menu[0] for label in ('Hidden inlet', 'Behind closed inlet'))
            and re.search(r'cat_id=1811[^"]*" aria-current="page"', page_menu[0]),
            "The header category tree lost its active page, nesting or inherited visibility.")
    directory = category.partition('class="fourcms-footer-directory"')[2].partition('</nav>')[0]
    require('Empty inlet' in directory and 'Outer bay' not in directory
            and directory.count('aria-current="page"') == 1,
            "The footer lost its direct children or current root.")
    _, nested_page, _ = request("/categories.php?cat_id=1818&l=spanish", jar=category_jar)
    nested_menu = re.search(r'<ul class="fourcms-gallery-category-tree">.*?</ul>\s*</div>', nested_page, re.DOTALL)
    require(nested_menu and nested_menu[0].count('class="fourcms-gallery-category-branch" open') == 2
            and re.search(r'cat_id=1818[^"]*l=spanish[^"]*" aria-current="page">Outer bay', nested_menu[0])
            and 'Abrir álbum' in nested_menu[0],
            "The header category tree did not expand the active path or preserve its language.")
    nested_footer = nested_page.partition('class="fourcms-footer-directory"')[2].partition('</nav>')[0]
    require(re.search(r'cat_id=1814[^"]*l=spanish[^"]*">Empty inlet', nested_footer)
            and 'Outer bay' not in nested_footer, "The leaf footer lost the localized parent link.")
    status, admin_category, _ = request(category_route)
    require("Hidden inlet" in admin_category.partition('class="fourcms-footer-directory"')[2].partition('</nav>')[0],
            "The administrator lost access to the restricted child in the footer.")
    require(status == 200 and 'class="fourcms-category-upload"' in admin_category
            and 'member.php?action=uploadform&amp;cat_id=1811' in admin_category,
            "The category page lost its authorized upload action.")
    admin_menu = re.search(r'<ul class="fourcms-gallery-category-tree">.*?</ul>\s*</div>', admin_category, re.DOTALL)
    require(admin_menu and 'Behind closed inlet' in admin_menu[0],
            "The administrator did not see the restricted branch in the header category tree.")
    status, empty_category, _ = request("/categories.php?cat_id=1814", jar=category_jar)
    require(status == 200 and "This album contains subalbums. Open one to browse its contents." in empty_category
            and 'class="fourcms-category-sections"' not in empty_category and 'name="perpagebox"' not in empty_category
            and "Outer bay" in empty_category,
            "An album that contains only subalbums was not presented as a collection.")
    status, empty_leaf, _ = request("/categories.php?cat_id=1818", jar=category_jar)
    require(status == 200 and "There are no images in this category." in empty_leaf
            and 'class="fourcms-category-sections"' not in empty_leaf and 'id="fourcms-category-children"' not in empty_leaf,
            "The empty leaf did not preserve its distinct empty state.")
    status, blocked_category, _ = request("/categories.php?cat_id=1812", jar=category_jar)
    require(status == 200 and "You do not have permission to view images in this category." in blocked_category
            and "Restricted fixture image" not in blocked_category and 'class="fourcms-gallery-grid"' not in blocked_category
            and 'class="fourcms-category-sections"' not in blocked_category
            and 'class="fourcms-category-paging-stats"' not in blocked_category
            and 'name="perpagebox"' not in blocked_category and 'id="fourcms-category-random"' not in blocked_category,
            "The category page exposed images or pagination without image visibility.")

    # A direct grant can open an album below an ancestor that is absent from the navigation tree.
    member = "/tmp/album-section-direct-grant.cookies"
    query("INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level) "
          "SELECT 1853,'directalbumfixture','album@example.invalid',user_password,2 FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_groups (group_id,group_name,group_type) VALUES (17011,'Direct album fixture',1);"
          "INSERT INTO fixture_groupmatch (group_id,user_id) VALUES (17011,1853);"
          "INSERT INTO fixture_categories (cat_id,cat_parent_id,cat_name,cat_description,auth_viewcat,auth_viewimage) VALUES "
          "(1851,0,'Unlisted ancestor','',3,0),(1852,1851,'Directly granted album','',3,0),"
          "(1853,1852,'Directly granted subalbum','',3,0);"
          "INSERT INTO fixture_groupaccess (group_id,cat_id,auth_viewcat) VALUES (17011,1852,1),(17011,1853,1);"
          "INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active) "
          "VALUES (1853,1852,'Direct album fixture media','','',1);")
    try:
        _, login, _ = request("/login.php", jar=member)
        require(request("/login.php", {
            "user_name": "directalbumfixture", "user_password": admin_password,
            "__csrf": FormValue("__csrf", login).value,
        }, jar=member)[0] == 302, "The directly granted album fixture could not sign in.")
        status, allowed, _ = request("/categories.php?cat_id=1852", jar=member)
        navigation = re.search(r'<nav class="fourcms-category-sections"[^>]*>.*?</nav>', allowed, re.S)
        require(status == 200 and navigation
                and re.findall(r'class="fourcms-category-section-count">(\d+)</span>', navigation[0]) == ["1", "1"]
                and "Directly granted subalbum" in allowed and "Unlisted ancestor" not in allowed,
                "The direct album grant lost its visible subalbum count or exposed its unlisted ancestor.")
        direct_card = re.search(r'href="([^"]*details[.]php[?]image_id=1853[^"]*from_album_category=1852[^"]*)"', allowed)
        require(direct_card, "The directly granted album did not link its card with the leaf's identity.")
        card_path = urlsplit(html.unescape(direct_card[1]))
        status, direct_detail, _ = request("/details.php?" + card_path.query, jar=member)
        direct_back = re.search(r'class="fourcms-detail-album-return" href="([^"]+)"', direct_detail)
        require(status == 200 and direct_back and "Unlisted ancestor" not in direct_detail,
                "A directly granted album lost its card return or disclosed its restricted ancestor.")
        destination = urlsplit(html.unescape(direct_back[1]))
        status, direct_return, _ = request("/categories.php?" + destination.query, jar=member)
        require(status == 200 and destination.fragment == "fourcms-album-return"
                and 'id="fourcms-album-return" tabindex="-1" aria-label="Direct album fixture media"' in direct_return
                and "Unlisted ancestor" not in direct_return,
                "The direct grant did not focus the original card without disclosing its ancestor.")
        require(request("/categories.php?cat_id=1851", jar=member)[0] == 302,
                "A child grant also opened its restricted ancestor.")
        scope_url = "/search.php?show_result=1&cat_id=1852"
        for path in (scope_url, "/search.php?show_result=1"):
            status, scoped_search, _ = request(path, jar=member)
            form = re.search(r'<form class="fourcms-search-form"[^>]*>.*?</form>', scoped_search, re.S)
            require(status == 200 and form
                    and '<option value="1852" selected>Directly granted album</option>' in form[0]
                    and '<span>Album: Directly granted album</span>' in scoped_search
                    and 'Direct album fixture media' in scoped_search and 'Unlisted ancestor' not in scoped_search
                    and 'fourcms-card-album-parents' not in scoped_search,
                    "A direct gallery search grant lost its selected scope or showed a hidden ancestor.")
        status, denied_search, _ = request(scope_url, jar="/tmp/no-direct-album-grant.cookies")
        require(status == 200 and 'data-search-outcome="category"' in denied_search
                and 'Directly granted album' not in denied_search and 'Direct album fixture media' not in denied_search,
                "The direct search scope became visible without a grant.")
    finally:
        query("DELETE FROM fixture_images WHERE image_id=1853;"
              "DELETE FROM fixture_groupaccess WHERE group_id=17011; DELETE FROM fixture_groupmatch WHERE group_id=17011;"
              "DELETE FROM fixture_groups WHERE group_id=17011; DELETE FROM fixture_categories WHERE cat_id IN (1851,1852,1853);"
              "DELETE FROM fixture_users WHERE user_id=1853;")

    # Two existing roots plus six or seven temporary roots exercise the disclosure boundary.
    for index in range(7):
        query("INSERT INTO fixture_categories (cat_id,cat_parent_id,cat_order,cat_name,cat_description,auth_viewcat,auth_viewimage) "
              f"VALUES ({1820 + index},0,{100 + index},'Z album {index}','',0,0);")
        if index == 5:
            _, eight, _ = request("/?l=english", jar=category_jar)
            roots = eight.partition('class="fourcms-footer-directory"')[2].partition('</nav>')[0]
            require(roots.count('<li>') == 8 and '<details' not in roots, "Eight roots should fit without disclosure.")
    _, ninth, _ = request("/categories.php?cat_id=1826&l=english", jar=category_jar)
    roots = ninth.partition('class="fourcms-footer-directory"')[2].partition('</nav>')[0]
    require('<details open><summary>More categories (1)</summary>' in roots
            and 'aria-current="page">Z album 6' in roots, "The ninth active root must remain visible.")
    query("DELETE FROM fixture_categories WHERE cat_id BETWEEN 1820 AND 1826;")

    original_cells = query("SELECT setting_value FROM fixture_settings WHERE setting_name='image_cells';")
    query("UPDATE fixture_settings SET setting_value='1' WHERE setting_name='image_cells';")
    _, choices, _ = request(category_route + "&l=spanish", jar=category_jar)
    jump = re.search(r'<form [^>]*name="jumpbox"[^>]*>.*?</form>', choices, re.DOTALL)
    page_size = re.search(r'<form [^>]*name="perpagebox"[^>]*>.*?</form>', choices, re.DOTALL)
    require(jump and page_size and 'name="l" value="spanish"' in jump[0] and '<label>' in jump[0]
            and '<option value="1811" selected>Coastal studies</option>' in jump[0]
            and '<label>' in page_size[0] and '<option value="1"' in page_size[0],
            "The category navigation forms lost their labels, locale or page-size choice.")
    token = FormValue("__csrf", page_size[0]).value
    require(token, "The category page-size form did not have a CSRF token.")
    status, _, location = request(category_route + "&l=spanish", {
        "cat_id": "1811", "setperpage": "1", "__csrf": token,
    }, jar=category_jar, header="location")
    resized = urlsplit(location)
    require(status == 303 and resized.path == "/categories.php"
            and parse_qs(resized.query) == {"cat_id": ["1811"], "from_album_size": ["1"], "l": ["spanish"]}
            and resized.fragment == "fourcms-category-options",
            "Applying a page size did not open the corresponding album address.")
    status, first, _ = request(resized.path + "?" + resized.query, jar=category_jar)
    require(status == 200 and 'aria-current="page">1' in first and 'amp;l=spanish&amp;page=2#fourcms-category-options" rel="next"' in first
            and 'aria-describedby="fourcms-category-page-summary"' in first and 'id="fourcms-category-page-summary"' in first,
            "The category page did not preserve the page size or language in the next-page link.")
    status, second, _ = request(category_route + "&l=spanish&page=2", jar=category_jar)
    tiles = re.search(r'<ul class="fourcms-gallery-grid"[^>]*>(.*?)</ul>', second, re.DOTALL)
    require(status == 200 and 'aria-current="page">2' in second and 'rel="prev"' in second
            and "2 en total · Página 2 de 2 · Mostradas 2" in second
            and tiles and "Tidal flats" in tiles[1] and "Harbour" not in tiles[1],
            "The second category page did not return the correct image and current-page state.")
    for invalid_size in ("-1", "999999999"):
        status, retained, _ = request(category_route + "&page=2", {
            "cat_id": "1811", "setperpage": invalid_size, "__csrf": token,
        }, jar=category_jar)
        require(status == 200 and 'aria-current="page">2' in retained
                and re.search(r'<option value="1" selected=', retained),
                "An unsupported page size changed the existing gallery pagination.")
    status, _, location = request(category_route + "&from_album_size=1&page=2&l=spanish", {
        "cat_id": "1811", "setperpage": "2", "__csrf": token,
    }, jar=category_jar, header="location")
    resized = urlsplit(location)
    require(status == 303 and parse_qs(resized.query) == {
        "cat_id": ["1811"], "from_album_size": ["2"], "l": ["spanish"],
    }, "Increasing the page size retained a page that no longer exists.")
    status, resized_album, _ = request(resized.path + "?" + resized.query, jar=category_jar)
    resized_links = re.findall(r'class="fourcms-gallery-image-frame">\s*<a href="([^"]+)"', resized_album)
    require(status == 200 and 'id="fourcms-category-options" tabindex="-1"' in resized_album
            and len(resized_links) == 2 and all("from_album_size=2" in link for link in resized_links),
            "The resized album did not propagate its controls or new page size to the media.")
    target = urlsplit(html.unescape(resized_links[-1]))
    status, resized_detail, _ = request("/details.php?" + target.query, jar=category_jar)
    trail, _ = gallery_trail(resized_detail)
    require(status == 200 and parse_qs(urlsplit(trail[-1][1]).query) == parse_qs(resized.query)
            and urlsplit(trail[-1][1]).fragment == "fourcms-category-options",
            "The resized album's media detail lost the album's return address.")
    query(f"UPDATE fixture_settings SET setting_value='{int(original_cells)}' WHERE setting_name='image_cells';")

    settings_path = "/admin/settings.php?action=modifysettings&section=images"
    original_size = {key: query(f"SELECT setting_value FROM fixture_settings WHERE setting_name='{key}';")
                     for key in ("image_cells", "default_image_rows", "custom_row_steps")}

    def save_page_size(values, expected=302):
        status, settings_page, _ = request(settings_path + "&l=english")
        require(status == 200 and "<h2>Media per gallery page</h2>" in settings_page
                and 'id="settings-custom_row_steps-hint"' in settings_page,
                "The ACP did not group or explain the gallery's page-size settings.")
        status, body, _ = request("/admin/settings.php?action=updatesettings", {
            "action": "updatesettings", "settings_section": "images",
            "settings_revision": FormValue("settings_revision", settings_page).value,
            "__csrf": FormValue("__csrf", settings_page).value,
        } | {f"setting_item[{key}]": value for key, value in values.items()})
        require(status == expected, f"The page-size form returned HTTP {status}, expected {expected}.")
        return body

    def sizes(page):
        form = re.search(r'<form [^>]*name="perpagebox"[^>]*>.*?</form>', page, re.S)
        return [] if not form else re.findall(r'<option value="(\d+)"( selected="selected")?>', form[0])

    gallery_jar = "/tmp/acp-gallery-page-size.cookies"
    try:
        save_page_size({"image_cells": "3", "default_image_rows": "5", "custom_row_steps": "2"})
        status, with_default, _ = request(category_route, jar=gallery_jar)
        _, preview, _ = request(settings_path + "&l=english")
        require(status == 200 and sizes(with_default) == [("3", ""), ("6", ""), ("15", ' selected="selected"')],
                "The gallery did not offer or select the configured default beyond the custom increments.")
        require("<dd data-page-size-default>15</dd>" in preview and "<dd data-page-size-choices>3, 6, 15</dd>" in preview,
                "The saved ACP preview disagreed with the gallery options.")
        invalid_preview = save_page_size({"image_cells": "0", "default_image_rows": "6"}, 422)
        require("data-page-size-values hidden" in invalid_preview and
                "data-page-size-invalid>Enter valid values to see the preview." in invalid_preview and
                'id="settings-image_cells-error"' in invalid_preview and
                query("SELECT setting_value FROM fixture_settings WHERE setting_name='default_image_rows';") == "5",
                "An invalid page-size draft showed a calculated result or saved another field.")
        status, one_at_a_time, _ = request(category_route + "&from_album_size=1&page=2", jar=gallery_jar)
        require(status == 200 and sizes(one_at_a_time) == [
            ("1", ' selected="selected"'), ("3", ""), ("6", ""), ("15", ""),
        ] and 'aria-current="page">2' in one_at_a_time,
                "The size control disagreed with the active value from the album URL.")
        home_url = "/index.php?l=deutsch"
        home_jar = "/tmp/acp-gallery-home-size.cookies"
        status, initial_home, _ = request(home_url, jar=home_jar)
        home_form = re.search(r'<form [^>]*name="perpagebox"[^>]*>.*?</form>', initial_home, re.S)
        require(status == 200 and home_form and '#fourcms-home-page-size' in home_form[0]
                and "Medien pro Seite in Listen" in home_form[0] and "Für Listen übernehmen" in home_form[0],
                "The home size control did not explain its scope or return to its own form.")
        size_token = FormValue("__csrf", home_form[0]).value
        status, accepted_home, _ = request(home_url, {"setperpage": "1", "__csrf": size_token}, jar=home_jar)
        require(status == 200 and 'role="status">Seitengröße für Listen übernommen: 1.' in accepted_home
                and sizes(accepted_home)[0] == ("1", ' selected="selected"')
                and initial_home.count('class="fourcms-gallery-image-card"')
                == accepted_home.count('class="fourcms-gallery-image-card"'),
                "Applying a list size on the home page changed the shelves or missed its scoped notice.")
        status, rejected_home, _ = request(home_url, {"setperpage": "3junk", "__csrf": size_token}, jar=home_jar)
        require(status == 200 and 'role="alert">Diese Seitengröße konnte nicht übernommen werden.' in rejected_home
                and sizes(rejected_home)[0] == ("1", ' selected="selected"'),
                "The home size form accepted a malformed value or lost the current preference.")
        rejected_without_token, _, _ = request(home_url, {"setperpage": "6"}, jar=home_jar)
        require(rejected_without_token == 403,
                "The gallery did not reject a page-size POST without a valid form token.")
        status, album_after_home, _ = request(category_route, jar=home_jar)
        require(status == 200 and sizes(album_after_home)[0] == ("1", ' selected="selected"')
                and 'aria-current="page">1' in album_after_home and 'rel="next"' in album_after_home
                and "Seitengröße für Listen übernommen" not in album_after_home,
                "The album failed to use the preference saved on the home page or repeated the home notice.")
        require("Seitengröße für Listen übernommen" not in request(home_url, jar=home_jar)[1],
                "An ordinary home GET repeated the feedback from the earlier form submission.")
        save_page_size({"custom_row_steps": "0"})
        _, hidden_preview, _ = request(settings_path + "&l=english")
        status, no_choices, _ = request(category_route + "&from_album_size=1&page=2", jar=gallery_jar)
        require(status == 200 and 'name="perpagebox"' not in no_choices and 'aria-current="page">2' in no_choices,
                "Disabling additional sizes left a blank form or broke an existing album link.")
        require("<dd data-page-size-default>15</dd>" in hidden_preview and
                "<dd data-page-size-choices>Page-size selector hidden</dd>" in hidden_preview,
                "The ACP did not distinguish a hidden selector from the configured default.")
    finally:
        save_page_size(original_size)

    feed_route = "/rss.php?action=images&cat_id=1811"
    original_email_visibility = query("SELECT user_showemail FROM fixture_users WHERE user_id=1;")
    query("UPDATE fixture_users SET user_showemail=0 WHERE user_id=1;"
          " UPDATE fixture_images SET user_id=1 WHERE image_id=1811;")
    status, feed, cache_control = request(feed_route, jar=category_jar)
    require(status == 200 and ElementTree.fromstring(feed).find(".//item") is not None
            and "Harbour" in feed and "no-store" in cache_control
            and "fixture@example.invalid" not in feed,
            "The visible category feed did not render its visible images with private cache handling.")
    for query_string in ("", "&cat_id=0"):
        status, gallery_feed, _ = request("/rss.php?action=images" + query_string, jar=category_jar)
        require(status == 200 and ElementTree.fromstring(gallery_feed).find("./channel/item") is not None,
                "The unscoped image feed stopped returning gallery items.")
    for bad_category in ("cat_id=", "cat_id=removed", "cat_id=1811old", "cat_id%5B%5D=1811",
                         "cat_id=-1811", "cat_id=4294967296", "cat_id=999999",
                         "cat_id=0%01", "cat_id=18%0111"):
        status, scoped_feed, _ = request("/rss.php?action=images&" + bad_category, jar=category_jar)
        require(status == 200 and ElementTree.fromstring(scoped_feed).find("./channel/item") is None,
                f"The image feed returned items for the invalid album scope {bad_category}.")
    status, original_feed, feed_type = request(feed_route + "&items=1", jar=category_jar, header="content-type")
    original_item = ElementTree.fromstring(original_feed).find("./channel/item")
    require(status == 200 and feed_type.lower() == "application/rss+xml; charset=utf-8"
            and original_item.findtext("title") == "Harbour & light"
            and original_item.findtext("{http://purl.org/dc/elements/1.1/}creator") == "fixtureadmin"
            and original_item.find("author") is None
            and original_item.findtext("guid") == original_item.findtext("link"),
            "The feed changed its reader-facing identifier or exposed a hidden author email.")
    thumbnail = site / "data/thumbnails/1811/Über & tide.png"
    thumbnail.write_bytes(png)
    query("UPDATE fixture_images SET image_name='Café &nbsp; Küste',image_description='Küste &amp; Meer',"
          " image_thumb_file='Über & tide.png' WHERE image_id=1811;")
    try:
        _, updated_feed, _ = request(feed_route + "&items=1", jar=category_jar)
        document = ElementTree.fromstring(updated_feed)
        items = document.findall("./channel/item")
        require(updated_feed.startswith('<?xml version="1.0" encoding="UTF-8"?>')
                and len(items) == 1 and items[0].findtext("title") == "Café \xa0 Küste"
                and html.unescape(items[0].findtext("description")) == "Küste & Meer"
                and items[0].find("enclosure").attrib == {
                    "url": "http://4cms.localhost:8411/data/thumbnails/1811/%C3%9Cber%20%26%20tide.png",
                    "length": str(len(png)), "type": "image/png"},
                "The feed split Unicode, misencoded entities or sent incorrect preview metadata.")
        thumbnail.unlink()
        document = ElementTree.fromstring(request(feed_route + "&items=1", jar=category_jar)[1])
        require(document.find("./channel/item/enclosure") is None,
                "A missing thumbnail produced a broken enclosure.")
    finally:
        thumbnail.unlink(missing_ok=True)
        query("UPDATE fixture_images SET image_name='Harbour & light',image_description='Synthetic gallery fixture',"
              " image_thumb_file='harbour.png' WHERE image_id=1811;")
    query(f"UPDATE fixture_users SET user_showemail={int(original_email_visibility)} WHERE user_id=1;")
    status, blocked_feed, _ = request("/rss.php?action=images&cat_id=1812", jar=category_jar)
    require(status == 200 and ElementTree.fromstring(blocked_feed).find(".//item") is None
            and "Restricted fixture image" not in blocked_feed,
            "The category RSS feed exposed a view-restricted image.")
    status, comments_feed, _ = request("/rss.php?action=comments&image_id=1811", jar=category_jar)
    require(status == 200 and ElementTree.fromstring(comments_feed).findtext(".//item/title") == "Harbour notes",
            "The available image comments feed lost its comments.")
    comment_item = ElementTree.fromstring(comments_feed).find("./channel/item")
    require(comment_item.findtext("link").endswith("/details.php?image_id=1811#comment1811")
            and comment_item.findtext("{http://purl.org/dc/elements/1.1/}creator") == "Gallery guest",
            "The comments feed lost the comment link or the visible guest name.")
    localized = ElementTree.fromstring(request("/rss.php?action=comments&image_id=1811&l=deutsch", jar=category_jar)[1])
    localized_item = localized.find("./channel/item")
    link = urlsplit(localized_item.findtext("link"))
    category_link = urlsplit(localized_item.find("category").get("domain"))
    require(link.query == "image_id=1811&l=deutsch" and link.fragment == "comment1811"
            and localized_item.findtext("guid") == localized_item.findtext("link")
            and category_link.query == "cat_id=1811&l=deutsch" and localized_item.findtext("category") == "Coastal studies"
            and localized.findtext("./channel/image/title") == localized.findtext("./channel/title"),
            "The localized feed lost the direct comment link, category or channel image title.")
    for bad_image in ("image_id=999999", "image_id=1811old", "image_id%5B%5D=1811", "image_id=18%0111"):
        status, missing_feed, _ = request("/rss.php?action=comments&" + bad_image, jar=category_jar)
        require(status == 200 and ElementTree.fromstring(missing_feed).find("./channel/item") is None,
                f"The comment feed returned entries for the invalid image scope {bad_image}.")
    query("UPDATE fixture_categories SET auth_readcomment=9 WHERE cat_id=1811;")
    status, blocked_comments, _ = request("/rss.php?action=comments&image_id=1811", jar=category_jar)
    require(status == 200 and ElementTree.fromstring(blocked_comments).find(".//item") is None
            and "Harbour notes" not in blocked_comments,
            "The comments feed exposed comments after access was revoked.")
    query("UPDATE fixture_categories SET auth_readcomment=0 WHERE cat_id=1811;")
    detail_route = "/details.php?image_id=1811"
    jar = "/tmp/modern-gallery.cookies"
    status, detail, _ = request(detail_route, jar=jar)
    require(status == 200 and '<article class="fourcms-gallery-detail">' in detail
            and '<h1 id="fourcms-detail-title" tabindex="-1">Harbour &amp; light</h1>' in detail
            and "media/1811/harbour.png" in detail
            and "Synthetic gallery fixture" in detail and "Harbour notes" in detail and 'id="comment1811"' in detail
            and "Tidal flats" in detail and 'href="./download.php?image_id=1811' in detail
            and 'href="./download.php?action=zip' not in detail
            and 'href="./postcards.php?image_id=1811' in detail and 'Add to lightbox' not in detail,
            "The public image detail lost content, adjacent navigation, comments or authorized media actions.")
    detail_body = detail.split('<article class="fourcms-gallery-detail">', 1)[1]
    account_panel = re.search(r'<details class="fourcms-gallery-account-disclosure">.*?</details>', detail_body, re.DOTALL)
    adjacent = re.search(r'<nav class="fourcms-detail-adjacent"[^>]*>.*?</nav>', detail_body, re.DOTALL)
    require(detail_body.index('class="fourcms-detail-layout"') < detail_body.index('href="#comments"')
            < detail_body.index('class="fourcms-detail-viewer"') < detail_body.index('class="fourcms-detail-media"')
            < detail_body.index('class="fourcms-detail-actions"') < detail_body.index('class="fourcms-detail-adjacent"')
            < detail_body.index('class="fourcms-detail-information"') < detail_body.index('class="fourcms-detail-description"')
            < detail_body.index('class="fourcms-detail-facts"') < detail_body.index('id="comments" tabindex="-1"')
            < detail_body.index('class="fourcms-detail-tools"')
            and adjacent and re.search(r'href="[^"]*details\.php\?image_id=1813[^"]*" rel="(?:prev|next)"', adjacent[0])
            and 'src="./data/thumbnails/1811/harbour.png"' in adjacent[0] and 'alt=""' in adjacent[0]
            and detail.count('name="search_keywords"') == 1 and 'name="search_keywords"' not in detail_body
            and account_panel and 'name="user_name"' in account_panel[0] and 'name="user_password"' in account_panel[0],
            "The image detail lost viewer order, shared search or account access.")
    status, owner_detail, _ = request(detail_route)
    require(status == 200 and "Add to lightbox" in owner_detail and 'name="action" value="addtolightbox"' in owner_detail
            and re.search(r'<div class="fourcms-detail-admin">\s*<a[^>]+>Edit</a><a[^>]+>Delete</a>', owner_detail)
            and 'class="fourcms-detail-comment-count">1</span>' in owner_detail,
            "The authenticated detail page lost Lightbox or moderation links.")

    def discussion(page):
        match = re.search(r'<section class="fourcms-detail-comments"[^>]*>.*?</section>', page, re.DOTALL)
        return match[0] if match else ""

    guest = discussion(detail)
    require('href="#comment1811"' in guest and '<time datetime="' in guest and 'Gallery guest' in guest
            and 'href="#fourcms-write-comment" data-comment-open>Write a comment</a>' in guest and 'id="fourcms-write-comment"' in guest
            and 'class="fourcms-discussion-return" href="#fourcms-detail-title"' in guest
            and 'editcomment' not in guest and 'fourcms-comment-ip' not in guest
            and 'fourcms-comment-author' not in guest and '{fourcms_' not in guest,
            "The guest discussion lost navigation or displayed privileged controls.")
    require('editcomment' in discussion(owner_detail) and 'removecomment' in discussion(owner_detail),
            "The administrator lost comment moderation links.")
    homepage = query("SELECT HEX(user_homepage) FROM fixture_users WHERE user_id=1;")
    try:
        query("UPDATE fixture_images SET image_allow_comments=1 WHERE image_id=1813;"
              "UPDATE fixture_categories SET auth_postcomment=9 WHERE cat_id=1811;"
              "UPDATE fixture_users SET user_showemail=0,user_homepage='https://example.invalid/gallery' WHERE user_id=1;"
              "INSERT INTO fixture_comments (comment_id,image_id,user_id,user_name,comment_headline,comment_text,comment_date) "
              "VALUES (1814,1811,1,'Member','Earlier note','Member body',1700000020);")
        empty = discussion(request("/details.php?image_id=1813", jar=jar)[1])
        require('fourcms-discussion-empty' in empty and '<span>0</span>' in empty and '<table' not in empty
                and '<article' not in empty and 'fourcms-write-comment' not in empty,
                "The empty discussion exposed redundant headings or a disabled form.")
        mixed = discussion(request(detail_route, jar=jar)[1])
        member, separator, visitor = mixed.partition('id="comment1811"')
        require(separator and '<span>2</span>' in member and 'fourcms-comment-author' in member
                and 'action=showprofile' in member and 'action=mailform' not in member
                and 'href="https://example.invalid/gallery"' in member and 'example.invalid/gallery' not in visitor
                and 'action=showprofile' not in visitor and 'fourcms-write-comment' not in mixed,
                "The discussion mixed member and guest controls, count or posting permissions.")
        query("UPDATE fixture_users SET user_showemail=1 WHERE user_id=1;")
        mixed = discussion(request(detail_route, jar=jar)[1])
        require('action=mailform' in mixed and 'action=mailform' not in mixed.split('id="comment1811"')[1],
                "The member contact action was missing or carried over to a guest.")
        query("UPDATE fixture_categories SET auth_readcomment=9,auth_postcomment=0 WHERE cat_id=1811;")
        status, restricted = request(detail_route, jar=jar)[:2]
        require(status == 200 and 'Harbour &amp; light</h1>' in restricted and not discussion(restricted)
                and 'class="fourcms-discussion-return"' not in restricted
                and 'href="#comments"' not in restricted
                and 'Harbour notes' not in restricted, "Restricted discussion or missing image page.")
        open_comment = re.search(r'<form class="fourcms-gallery-comment-form"[^>]*>.*?</form>', detail, re.S)
        require(open_comment and FormValue("__csrf", open_comment[0]).value, "The original comment form was unavailable.")
        status, denied, _ = request(detail_route, {
            "action": "postcomment", "id": "1811", "user_name": "Guest check",
            "comment_headline": "Discussion permission changed", "comment_text": "The original form was open.",
            "__csrf": FormValue("__csrf", open_comment[0]).value,
        }, jar=jar)
        require(status == 200 and "Comment deactivated!" in denied and not discussion(denied)
                and query("SELECT COUNT(*) FROM fixture_comments WHERE image_id=1811;") == "2",
                "The original comment form continued into submission after its read permission was revoked.")
    finally:
        query("DELETE FROM fixture_comments WHERE comment_id=1814;"
              "UPDATE fixture_images SET image_allow_comments=0 WHERE image_id=1813;"
              "UPDATE fixture_categories SET auth_postcomment=0,auth_readcomment=0 WHERE cat_id=1811;"
              f"UPDATE fixture_users SET user_showemail={int(original_email_visibility)},user_homepage=UNHEX('{homepage}') WHERE user_id=1;")

    for locale, language, title in (("deutsch", "de", "Bilddetails"), ("spanish", "es", "Detalles de la imagen")):
        status, localized, _ = request(detail_route + "&l=" + locale, jar=jar)
        require(status == 200 and f'<html lang="{language}"' in localized and f'>{title}</h2>' in localized,
                f"The detail interface did not render in {locale}.")
    voting = re.search(r'<form class="fourcms-gallery-vote"[^>]*>.*?</form>', detail, re.DOTALL)
    comment = re.search(r'<form class="fourcms-gallery-comment-form"[^>]*>.*?</form>', detail, re.DOTALL)
    require(voting and comment and '<legend class="sr-only">Your rating</legend>' in voting[0]
            and re.findall(r'type="radio" name="rating" value="([1-5])" required', voting[0]) == list("12345")
            and re.search(r'class="fourcms-detail-title">(?:(?!class="fourcms-detail-viewer").)*'
                          r'class="fourcms-detail-average"(?:(?!class="fourcms-detail-viewer").)*'
                          r'id="fourcms-gallery-rating"', detail, re.DOTALL)
            and 'for="fourcms-gallery-comment-text"' in comment[0] and 'name="guest_comment_check"' in comment[0],
            "The detail page did not render its labeled vote and CAPTCHA-enabled comment forms.")
    token = FormValue("__csrf", voting[0]).value
    require(token, "The detail rating form did not have a CSRF token.")
    payload = {"id": "1811", "rating": "5", "__csrf": token}
    status, _, _ = request(detail_route, payload | {"action": "rateimage", "__csrf": "invalid"}, jar=jar)
    require(status == 403 and query("SELECT image_votes FROM fixture_images WHERE image_id=1811;") == "0",
            "A rejected rating request changed the stored vote.")
    for bad in ({"rating": "3x"}, {"id": "1813"}, {"id": "1813", "image_id": "1813"}):
        rejected_route, rejected_vote = post_public_rating(request, detail_route, payload | bad, jar)
        require('Choose a rating on the displayed scale.' in rejected_vote and 'class="fourcms-gallery-vote"' in rejected_vote
                and parse_qs(urlsplit(rejected_route).query).get("image_id") == ["1811"]
                and query("SELECT SUM(image_votes) FROM fixture_images WHERE image_id IN (1811,1813);") == "0",
                "A malformed or mismatched rating changed either item or left no way to retry.")
    query("DELIMITER //\n"
          "CREATE TRIGGER reject_fixture_vote BEFORE UPDATE ON fixture_images FOR EACH ROW "
          "BEGIN IF NEW.image_votes <> OLD.image_votes THEN "
          "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='gallery rating fixture only'; END IF; END//\n"
          "DELIMITER ;")
    try:
        _, refused = post_public_rating(request, detail_route, payload, jar)
        require('Your rating could not be saved. Try again.' in refused and 'gallery rating fixture only' not in refused
                and 'class="fourcms-gallery-vote"' in refused
                and query("SELECT image_votes FROM fixture_images WHERE image_id=1811;") == "0",
                "A failed storage attempt exposed diagnostics, updated the vote or prevented retry.")
    finally:
        query("DROP TRIGGER reject_fixture_vote;")
    ranking_vote = detail_route + "&from_rank=rating&from_rank_category=1811"
    receipt = public_rating_destination(request, ranking_vote, payload, jar)
    _, wrong_item, _ = request(receipt.replace("image_id=1811", "image_id=1813"), jar=jar)
    require('You gave this item 5 out of 5.' not in wrong_item, "A rating confirmation appeared on another item.")
    require(request(receipt, jar=jar, head=True)[0] == 200, "The receipt rejected a HEAD request.")
    status, voted, _ = request(receipt, jar=jar)
    require(status == 200 and '<section class="fourcms-detail-rating" id="fourcms-gallery-rating"' in voted,
            "The rating was not confirmed in its section.")
    require("You gave this item 5 out of 5." in voted and "Back to rankings" in voted
            and "from_rank_category=1811" in receipt
            and query("SELECT image_votes FROM fixture_images WHERE image_id=1811;") == "1",
            "The detail rating did not preserve the displayed score, receipt or ranking origin.")
    _, duplicate = post_public_rating(request, detail_route, payload, jar)
    require('You have already rated this item.' in duplicate
            and query("SELECT image_votes FROM fixture_images WHERE image_id=1811;") == "1",
            "Submitting the same vote again changed the stored total.")
    _, reopened, _ = request(receipt, jar=jar)
    require('You gave this item 5 out of 5.' not in reopened and 'You have already rated this item.' in reopened,
            "The one-time receipt reappeared after being read.")
    _, scored, _ = request(detail_route, jar=jar)
    require(re.search(r'<strong>5(?:[.,]00)? / 5</strong> · Votes 1', scored)
            and 'No ratings yet' not in scored and 'class="fourcms-gallery-vote"' not in scored
            and 'You have already rated this item.' in scored, "The first vote did not replace the empty rating summary.")
    for route in ("/", "/categories.php?cat_id=1811"):
        status, catalogue, _ = request(route, jar=jar)
        rated = preview_rating(catalogue, 1811)
        require(status == 200 and rated and float(rated[1]) == 5 and not preview_rating(catalogue, 1813),
                "The gallery did not distinguish rated and unrated thumbnails.")
        if route == "/":
            slides = re.findall(r'<div class="fourcms-gallery-spotlight">.*?</div>\s*</div>\s*</div>', catalogue, re.S)
            rated_slides = [slide for slide in slides if re.search(r'details\.php\?image_id=1811(?:[&"])', slide)]
            require(rated_slides and all(
                re.search(r'fourcms-gallery-spotlight-media.*fourcms-gallery-spotlight-badges.*'
                          r'fourcms-gallery-preview-rating.*Rating </span>5(?:\.00)?', slide, re.S)
                and slide.count('fourcms-gallery-preview-rating') == 1 for slide in rated_slides),
                "The featured preview did not display the documented rating once on the image.")
    query("UPDATE fixture_images SET image_rating=8 WHERE image_id=1811;")
    try:
        for route in ("/", "/categories.php?cat_id=1811"):
            status, catalogue, _ = request(route, jar=jar)
            require(status == 200 and not preview_rating(catalogue, 1811),
                    "The gallery showed an out-of-range rating on a thumbnail.")
            if route == "/":
                slides = [slide for slide in catalogue.split('<div class="fourcms-gallery-spotlight">')[1:]
                          if re.search(r'details\.php\?image_id=1811(?:[&"])', slide.split("</template>", 1)[0].split("</section>", 1)[0])]
                require(slides and all("fourcms-gallery-preview-rating" not in slide.split("</template>", 1)[0].split("</section>", 1)[0]
                                       for slide in slides),
                        "A featured preview lost the image or showed an out-of-range rating.")
        status, legacy_detail, _ = request(detail_route, jar=jar)
        require(status == 200 and 'Rating unavailable · Votes 1' in legacy_detail
                and '8.00 / 5' not in legacy_detail and 'No ratings yet' not in legacy_detail,
                "The detail page presented an incompatible score or treated it as unrated.")
    finally:
        query("UPDATE fixture_images SET image_rating=5 WHERE image_id=1811;")
    _, ranked_detail, _ = request(detail_route + "&from_rank=rating", jar=jar)
    ranked_form = re.search(r'<form class="fourcms-gallery-comment-form"[^>]*action="([^"]*)"[^>]*>.*?</form>',
                            ranked_detail, re.DOTALL)
    require(ranked_form, "A detail opened from rankings lost its comment form.")
    ranked_action = urlsplit(html.unescape(ranked_form[1]))
    require(parse_qs(ranked_action.query).get("from_rank") == ["rating"] and ranked_action.fragment == "fourcms-write-comment",
            "The comment action lost the global ranking or its form return target.")
    token = FormValue("__csrf", ranked_form[0]).value
    require(token, "The detail comment form did not have a CSRF token.")
    comment_status, rejected, _ = request("/details.php?" + ranked_action.query, {
        "action": "postcomment", "id": "1811", "user_name": "Guest check",
        "comment_headline": "Draft detail comment {image_id}", "comment_text": "The filter should retain this draft.",
        "captcha": "", "__csrf": token,
    }, jar=jar)
    rejected_form = re.search(r'<form class="fourcms-gallery-comment-form"[^>]*>.*?</form>', rejected, re.S)
    require(comment_status == 200 and rejected_form
            and 'href="#fourcms-guest-comment-answer">The verification question expired.</a>' in rejected_form[0]
            and 'aria-invalid="true" aria-describedby="fourcms-guest-comment-answer-error"' in rejected_form[0]
            and 'id="fourcms-guest-comment-answer-error">The verification question expired.' in rejected_form[0]
            and 'value="Draft detail comment &#123;image_id&#125;"' in rejected_form[0]
            and re.search(r'class="fourcms-detail-ranking-return" href="[^"]*top\.php\?rank=rating', rejected)
            and query("SELECT COUNT(*) FROM fixture_comments WHERE image_id=1811;") == "1",
            "The detail comment form lost the draft or ranking after failed CAPTCHA validation.")
    comment_status, rejected, _ = request("/details.php?" + ranked_action.query, {
        "action": "postcomment", "id": "1811", "user_name": "Guest check",
        "comment_headline": " ", "comment_text[]": "invalid value", "captcha": "", "__csrf": token,
    }, jar=jar)
    require(comment_status == 200 and all(
        f'href="#{field}"' in rejected and f'aria-describedby="{field}-error"' in rejected
        and f'id="{field}-error"' in rejected
        for field in ("fourcms-gallery-comment-headline", "fourcms-gallery-comment-text")
    ) and 'value="Guest check"' in rejected and query("SELECT COUNT(*) FROM fixture_comments WHERE image_id=1811;") == "1",
        "The comment form failed to link both invalid fields or stored a malformed submission.")
    restricted_status, _, _ = request("/details.php?image_id=1812", jar=jar)
    require(restricted_status == 404, "The detail page allowed access to a restricted image.")
    query("UPDATE fixture_categories SET auth_vote=9 WHERE cat_id=1811;")
    _, unvotable, _ = request("/details.php?image_id=1813", jar=jar)
    token = FormValue("__csrf", unvotable).value
    require(token and 'class="fourcms-gallery-vote"' not in unvotable
            and 'href="#fourcms-gallery-rating"' not in unvotable and 'No ratings yet' in unvotable,
            "The gallery showed a rating form without vote permission.")
    _, denied = post_public_rating(request, "/details.php?image_id=1813", {
        "id": "1813", "rating": "5", "__csrf": token,
    }, jar)
    require("You do not currently have permission to rate this item." in denied
            and query("SELECT image_votes FROM fixture_images WHERE image_id=1813;") == "0",
            "The public rating action modified an image without vote permission.")
    query("UPDATE fixture_categories SET auth_vote=0 WHERE cat_id=1811;")
    _, allowed_again, _ = request("/details.php?image_id=1813", jar=jar)
    token = FormValue("__csrf", allowed_again).value
    require(token and 'class="fourcms-gallery-vote"' in allowed_again, "The restored vote permission did not reach the UI.")
    _, accepted = post_public_rating(request, "/details.php?image_id=1813", {
        "id": "1813", "rating": "3", "__csrf": token,
    }, jar)
    require("You gave this item 3 out of 5." in accepted
            and query("SELECT image_votes = 1 AND image_rating = 3 FROM fixture_images WHERE image_id=1813;") == "1",
            "The rejected vote was remembered or the restored vote did not persist.")
    if cache_enabled:
        query("UPDATE fixture_categories SET auth_viewcat=9, auth_viewimage=9 WHERE cat_id=1811;")
        status, revoked, _ = request("/", jar="/tmp/modern-gallery.cookies")
        require(status == 200 and all(label not in revoked for label in ('Coastal studies', 'Harbour &amp; light', 'Outer bay')),
                "The gallery displayed stale categories or media after permissions changed with caching enabled.")
        status, revoked_feature, _ = request("/index.php?feature=1811&l=deutsch", jar=spotlight_jar)
        require(status == 200 and 'id="fourcms-feature-unavailable"' in revoked_feature
                and 'id="fourcms-spotlight-return" tabindex="-1"' in revoked_feature
                and 'Harbour &amp; light' not in revoked_feature,
                "The saved spotlight route rendered stale media after permission revocation.")
        status, revoked_feed, _ = request(feed_route, jar=category_jar)
        require(status == 200 and ElementTree.fromstring(revoked_feed).find(".//item") is None
                and "Coastal studies" not in revoked_feed,
                "The gallery RSS feed reused content after category access was revoked.")
        query("UPDATE fixture_categories SET auth_viewcat=0, auth_viewimage=0 WHERE cat_id=1811;")
    status, spanish, _ = request("/?l=spanish", jar="/tmp/modern-gallery-language.cookies")
    require(status == 200 and '<html lang="es"' in spanish
            and re.search(r'class="fourcms-gallery-brand [^"]*" href="[^"]*index\.php\?[^"]*l=spanish', spanish),
            "The gallery did not expose or preserve the selected language on its home link.")
    for locale, build in (("deutsch", "Entwicklungsversion"), ("spanish", "Versión de desarrollo")):
        status, localized, _ = request("/?l=" + locale, jar="/tmp/footer-gallery.cookies")
        status_admin, signin, _ = request("/admin/index.php?l=" + locale, jar="/tmp/footer-admin.cookies")
        signin_footer = re.search(r'<footer class="fourcms-acp-footer">(.*?)</footer>', signin, re.S)
        require(status == status_admin == 200 and f'<p><strong>4cms</strong> · {build}</p>' in localized
                and signin_footer and f'<span><strong>4cms</strong> · {build}</span>' in signin_footer[1]
                and '<span>4images 1.11</span>' in signin_footer[1]
                and 'Copyright © 2026 Sunny C.' in signin_footer[1],
                f"The {locale} development marker or underlying product version did not render.")
    status_admin, admin_home, _ = request("/admin/home.php")
    admin_footer = re.search(r'<footer class="fourcms-acp-footer">(.*?)</footer>', admin_home, re.S)
    require(status_admin == 200 and admin_footer and '<strong>4cms</strong> · Development build' in admin_footer[1]
            and 'Copyright © 2026 Sunny C.' in admin_footer[1] and '<span>4images 1.11</span>' in admin_footer[1],
            "The signed-in ACP did not distinguish the suite credit from the underlying product.")
    for route, expected in (("uploadform&cat_id=1811", 403), ("editprofile", 200)):
        status, error, _ = request("/member.php?action=" + route + "&l=deutsch", jar="/tmp/gallery-error.cookies")
        require(status == expected and '<title>Fehler · ' in error and '<h1>Fehler</h1>' in error and 'erforderlichen Rechte' in error
                and error.count('class="fourcms-gallery-header"') == 1 and error.count('name="search_keywords"') == 1
                and 'header_logo.gif' not in error and 'width="960"' not in error
                and 'Galerie ansehen</a>' in error and 'name="jumpbox"' in error and 'name="perpagebox"' in error
                and error.count('name="user_name"') == 1 and 'id="copyright"' in error,
                f"The shared error page lost context, navigation or the original status for {route}.")
    query("UPDATE fixture_images SET image_hits=IF(image_id=1813,10,1) WHERE image_id IN (1811,1813);")
    check_public_rankings(request, query)
    check_public_search(request, query)
    check_public_tag_search(request, query)
    check_public_lightbox(request, query, site, admin_password)
    check_media_players(request, query, site)
    check_media_file_views(request, query, site)
    check_public_breadcrumbs(request, query)
    query("UPDATE fixture_settings SET setting_value='default' WHERE setting_name='template_dir';")
    status, alternate, _ = request("/", jar="/tmp/gallery-alternate-theme.cookies")
    require(status == 200 and 'fourcms-gallery.css' not in alternate and original_credit.search(alternate)
            and 'fourcms-footer-suite' not in alternate and 'Copyright © 2026 Sunny C.' not in alternate,
            "The alternate installed template did not keep its own assets.")
    status, alternate_top, _ = request("/top.php", jar="/tmp/gallery-alternate-theme.cookies")
    require(status == 200 and 'class="fourcms-ranking-grid"' not in alternate_top
            and 'fourcms-gallery.css' not in alternate_top and 'id="copyright"' in alternate_top,
            "The classic ranking template unexpectedly used the suite rendering path.")
    query("UPDATE fixture_settings SET setting_value='default_960px' WHERE setting_name='template_dir';"
          " DELETE FROM fixture_comments WHERE comment_id=1811;"
          " DELETE FROM fixture_images WHERE image_id IN (1811,1812,1813);"
          " DELETE FROM fixture_categories WHERE cat_id IN (1811,1812,1814,1815,1817,1818);")
    for base in ("media", "thumbnails"):
        path = site / "data" / base / "1811"
        (path / "harbour.png").unlink()
        path.rmdir()
    print("Public gallery: themes, categories, pagination, RSS, search, rankings, details, votes, comments, Lightbox and breadcrumbs passed.")


def acp_trail(page):
    trail = re.search(r'<nav class="fourcms-acp-trail" aria-label="[^"]+">(.*?)</nav>', page, re.S)
    require(trail, "The ACP did not render its named navigation trail.")
    current = re.findall(r'<span aria-current="page">([^<]+)</span>', trail[1])
    require(len(current) == 1, "The ACP trail did not mark exactly one current page.")
    links = [(html.unescape(label), html.unescape(href))
             for href, label in re.findall(r'<li><a href="([^"]+)">([^<]+)</a></li>', trail[1])]
    require(links and urlsplit(links[0][1]).path.endswith('/admin/home.php'),
            "The ACP trail did not start at the overview.")
    return links, html.unescape(current[0])


def check_dashboard(request, query, site):
    def kpi(html, route):
        match = re.search(r'<a class="fourcms-dash-kpi[^"]*" href="[^"]*' + re.escape(route) + r'[^"]*">(.*?)</a>',
                          html, re.DOTALL)
        value = re.search(r'fourcms-dash-kpi-value">(\d+)<', match[1]) if match else None
        return int(value[1]) if value else None

    status, empty, _ = request("/admin/home.php")
    require(status == 200 and 'fourcms-dash-kpis' in empty and 'fourcms-dash-chart' in empty
            and 'fourcms-dash-quick' in empty and 'id="dashboard-online"' in empty,
            "The ACP dashboard did not render its KPI, chart, quick-access or presence blocks.")
    require("No ratings yet." in empty, "The empty ACP dashboard did not explain the missing ratings.")
    require(all(f'href="{target}"' in empty or f'href="../admin/{target}"' in empty for target in (
        'categories.php?action=addcat', 'validateimages.php?action=validateimages', 'images.php?action=tags',
        'pages.php', 'homeboxes.php', 'fourcms-admin-maintenance.php', 'settings.php',
        'backup.php?action=modifybackups',
    )), "Dashboard quick access lost an administration destination.")
    theme = re.search(r'<select[^>]*data-acp-theme[^>]*>(.*?)</select>', empty, re.DOTALL)
    initializer = re.search(r'<script src="[^"]*admin/fourcms-admin\.js"></script>', empty)
    stylesheet = re.search(r'<link rel="stylesheet" href="[^"]*admin/fourcms-tabler\.min\.css">', empty)
    require(theme and re.findall(r'<option value="([^"]+)"', theme[1]) == ["system", "light", "dark"]
            and initializer and stylesheet and initializer.start() < stylesheet.start(),
            "The ACP did not provide three theme choices with an early theme initializer.")
    navigation = re.search(r'<nav aria-label="Administration">(.*?)</nav>', empty, re.DOTALL)
    targets = {
        "home.php", "categories.php?action=modifycats", "images.php?action=modifyimages",
        "images.php?action=addimages", "validateimages.php?action=validateimages", "checkimages.php?action=checkimages",
        "thumbnailer.php?action=checkthumbnails", "resizer.php?action=selectoptions", "comments.php?action=modifycomments",
        "users.php?action=modifyusers", "users.php?action=addusers", "usergroups.php?action=modifygroups",
        "email.php?action=emailusers", "settings.php?action=modifysettings", "templates.php?action=modifytemplates",
        "backup.php?action=modifybackups", "stats.php?action=resetstats", "system-check.php", "phpinfo.php",
    }
    require(navigation and all(f'../admin/{target}"' in navigation[1] for target in targets)
            and len(re.findall(r'<details\b[^>]*\bclass="fourcms-acp-group', navigation[1])) >= 5,
            "Grouped navigation lost a standard administration action.")
    require(len(re.findall(r'<nav aria-label="Administration">', empty)) == 1
            and "<span>Library</span>" in navigation[1]
            and "<span>Moderation</span>" in navigation[1]
            and not re.search(r'<details\b[^>]*\bclass="fourcms-acp-group[^"]*"[^>]*\bopen\b', navigation[1]),
            "The ACP needs one task navigation with unobstructed content on entry.")
    status, category, _ = request("/admin/categories.php?action=modifycats")
    category_nav = re.search(r'<nav aria-label="Administration">(.*?)</nav>', category, re.DOTALL)
    require(status == 200 and category_nav
            and '<details name="fourcms-acp-navigation" class="fourcms-acp-group fourcms-acp-group-active" open>' in category_nav[1]
            and category_nav[1].count('aria-current="page"') == 1
            and 'categories.php?action=modifycats" aria-current="page"' in category_nav[1]
            and '<p class="fourcms-acp-subheading">Categories</p>' in category_nav[1]
            and '<p class="fourcms-acp-subheading">Images</p>' in category_nav[1],
            "The category deep link did not open a single active branch or retain the library subdivisions.")
    require(request("/admin/fourcms-admin-dashboard.php")[0] == 404,
            "The dashboard module was served outside the shared administration entry.")
    status, signin, _ = request("/admin/home.php", jar="/tmp/dashboard-guest.cookies")
    require(status == 200 and 'name="loginusername"' in signin and 'fourcms-dash-kpis' not in signin,
            "The dashboard exposed statistics before sign-in.")

    media = site / "data/media"
    (media / "dashboard-fixture.bin").write_bytes(b"x" * 2048)
    expected_size = sum(entry.stat().st_size for entry in media.rglob("*") if entry.is_file()) / 1024
    (media / "dashboard-cycle").symlink_to(".", target_is_directory=True)
    query("""
        SET NAMES utf8mb4;
        INSERT INTO fixture_categories (cat_id, cat_name, cat_description, cat_hits) VALUES (9, 'Fixture & albums', '', 24);
        INSERT INTO fixture_images (image_id, cat_id, image_name, image_description, image_keywords,
            image_active, image_votes, image_rating) VALUES (907, 9, 'Unrated fixture', '', '', 0, 0, 5);
    """)
    status, unrated, _ = request("/admin/home.php")
    require(status == 200 and "No ratings yet." in unrated and "Highest 5" not in unrated,
            "The dashboard treated a stored score without votes as a rating.")
    query("""
        SET NAMES utf8mb4;
        INSERT INTO fixture_images (image_id, cat_id, image_name, image_description, image_keywords,
            image_active, image_hits, image_votes, image_rating, image_downloads) VALUES
            (901, 9, 'Motiv-1 <B> & Grüße', '', '', 1, 60, 6, 0.90, 16),
            (902, 9, 'Motiv-2', '', '', 0, 50, 5, 0.25, 15),
            (903, 9, 'Motiv-3', '', '', 1, 40, 4, 0.90, 14),
            (904, 9, 'Motiv-4', '', '', 1, 30, 3, 0.40, 13),
            (905, 9, 'Motiv-5', '', '', 1, 20, 2, 0.60, 12),
            (906, 9, 'Motiv-6', '', '', 1, 10, 1, 0.10, 11);
        INSERT INTO fixture_images_temp (cat_id, image_name, image_description, image_keywords)
            VALUES (9, 'Pending fixture', '', '');
        INSERT INTO fixture_users (user_id, user_name, user_email, user_invisible, user_lastaction, user_location)
            VALUES (98, 'Hidden fixture', 'hidden@example.invalid', 1, UNIX_TIMESTAMP()-10,
                    'details.php?image_id=901&extra=hidden-value');
        INSERT INTO fixture_sessions (session_id, session_user_id, session_lastaction, session_location, session_ip) VALUES
            ('dashboard-hidden-current', 98, UNIX_TIMESTAMP()-10, 'details.php', '192.0.2.14'),
            ('dashboard-hidden-old', 98, UNIX_TIMESTAMP()-20, 'index.php', '192.0.2.13'),
            ('dashboard-guest-current', -1, UNIX_TIMESTAMP()-10, 'top.php', '192.0.2.10'),
            ('dashboard-guest-old', -1, UNIX_TIMESTAMP()-20, 'index.php', '192.0.2.10'),
            ('dashboard-guest-other', -1, UNIX_TIMESTAMP()-10, 'https://fixture.invalid/untrusted', '192.0.2.11'),
            ('dashboard-guest-expired', -1, UNIX_TIMESTAMP()-301, 'rss.php', '192.0.2.12'),
            ('dashboard-guest-download', -1, UNIX_TIMESTAMP()-10, 'download.php?image_id=902', '192.0.2.15'),
            ('dashboard-guest-profile', -1, UNIX_TIMESTAMP()-10, 'member.php?user_id=98', '192.0.2.16');
    """)
    status, dashboard, _ = request("/admin/home.php")
    require(status == 200 and 'fourcms-admin-dashboard.css' in dashboard, "The dashboard view did not load.")
    require(kpi(dashboard, 'images.php?action=modifyimages') == 5
            and kpi(dashboard, 'categories.php?action=modifycats') == 1
            and kpi(dashboard, 'users.php?action=modifyusers') == 2,
            "The dashboard KPI cards did not count categories, active images and users correctly.")
    require(kpi(dashboard, 'validateimages.php?action=validateimages') == 1
            and '../admin/validateimages.php?action=validateimages' in dashboard,
            "The dashboard did not count pending uploads separately or provide the review link.")
    require(f"{expected_size:.1f}\u00a0KB" in dashboard, "The media size followed the directory symlink.")
    rankings = re.findall(r'<ol class="fourcms-dash-rank-list">(.*?)</ol>', dashboard, re.DOTALL)
    require(len(rankings) == 3 and len(re.findall(r"<li>", rankings[0])) == 5
            and len(re.findall(r"<li>", rankings[2])) == 5 and rankings[1].strip(),
            "The dashboard did not show the three main rankings with their entries.")
    require(re.findall(r'details\.php\?image_id=(\d+)', rankings[0]) == ["901", "902", "903", "904", "905"],
            "The hit ranking lost its order or excluded an inactive image from the totals.")
    require("Motiv-1 &lt;B&gt; &amp; Grüße" in rankings[0] and "details.php?image_id=901" in rankings[0],
            "Ranked names were not escaped or lost their gallery links.")
    require(re.findall(r'details\.php\?image_id=(\d+)', rankings[2]) == ["901", "903", "905", "904", "902"]
            and "Votes 6" in rankings[2] and "0.90 / 5" in rankings[2],
            "The rating ranking lost the shared scale, vote count or descending score order with stable ties.")
    require('categories.php?cat_id=9' in rankings[1], "The category ranking lost its public link.")
    query("UPDATE fixture_images SET image_votes=1,image_rating=8 WHERE image_id=907;")
    status, legacy_score, _ = request("/admin/home.php")
    outlier = re.search(r'<li>\s*<span class="fourcms-dash-rank">.*?details\.php\?image_id=907.*?</li>',
                        legacy_score, re.DOTALL)
    require(status == 200 and outlier and 'Outside the rating scale' in outlier[0] and '8.00 / 5' in outlier[0],
            "The dashboard presented an out-of-range stored score as a valid rating.")
    query("DELETE FROM fixture_images WHERE image_id=907;")
    online = dashboard.split('id="dashboard-online"', 1)[1].split("</section>", 1)[0]
    require(online.count("Hidden fixture") == 1 and "Invisible" in online and "Administrator" in online,
            "Online presence lost user roles or showed a duplicate registered session.")
    require(re.search(r'Guests · [1-9]\d*', online) and "192.0.2." not in online
            and "fixture.invalid" not in online,
            "Online presence did not aggregate guests, hide addresses or reject untrusted locations.")
    print("ACP dashboard KPIs, trends, rankings, online presence and media size passed.")


def check_admin_cache(request, web, query, password):
    route = "/admin/plugins/clear_cache.php"
    directory = "/var/www/html/cache"

    def cache_command(command):
        return execute(["docker", "exec", web, "sh", "-ec", 'cd "$1"; ' + command, "cache", directory]).strip()

    initial = request(route)
    baseline = re.search(r'data-cache-count>([0-9]+)</dd>', initial[1])
    require(initial[0] == 200 and baseline, "The fixture cache was unavailable before seeding it.")
    expected = int(baseline[1]) + 2
    directory_mode = cache_command("stat -c %a .")
    cache_command("touch page.rss.policy2.123456.images.0.0.10 data.auth_and_info.123456 .fixture-hidden; "
                  "printf fixture > fixture-note.txt; mkdir data.dropdown_selfjump.123456; "
                  "ln -s fixture-note.txt page.index.policy2.123456")

    def clear(token):
        status, _, location = request(route, {"action": "clearcache", "__csrf": token}, header="location")
        target = urlsplit(urljoin(route, location))
        key = parse_qs(target.query).get("receipt", [""])[0]
        require(status == 303 and target.path == route and target.fragment == "gallery-cache-feedback"
                and re.fullmatch(r"[a-f0-9]{32}", key),
                "The cache action did not return to its own confirmation.")
        return route + "?" + target.query

    try:
        query("INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level) "
              "SELECT 25100,'cachefixtureadmin','cache-admin@example.invalid',user_password,9 "
              "FROM fixture_users WHERE user_id=1;")
        other_admin = "/tmp/cache-other-admin.cookies"
        status, login, _ = request("/admin/index.php", jar=other_admin)
        other_token = FormValue("__csrf", login).value
        require(status == 200 and other_token and request("/admin/index.php", {
            "loginusername": "cachefixtureadmin", "loginpassword": password, "__csrf": other_token,
        }, jar=other_admin)[0] == 302, "The second cache test administrator could not sign in.")

        status, page, cache = request(route)
        token = FormValue("__csrf", page).value
        count = re.search(r'data-cache-count>([0-9]+)</dd>', page)
        require(status == 200 and "no-store" in cache and token and count and int(count[1]) == expected
                and 'id="gallery-cache-heading"' in page and directory not in page,
                f"The cache overview did not identify the {expected} managed files (HTTP {status}, "
                f"count {count[1] if count else 'missing'}, form token {bool(token)}).")
        require(request(route + "?action=clearcache")[0] == 405
                and request(route, {"action": "clearcache"})[0] == 403
                and request("/admin/fourcms-admin-cache.php")[0] == 404
                and 'id="gallery-cache-heading"' not in request(route, jar="/tmp/cache-guest.cookies")[1]
                and "verified" == cache_command("test -f page.rss.policy2.123456.images.0.0.10; "
                                               "test -f data.auth_and_info.123456; echo verified"),
                "An unauthorised or read-only request accessed the clear action.")

        cache_command("chmod 0555 .")
        first = clear(token)
        status, current, _ = request(route)
        other_status, other_receipt, _ = request(first, jar=other_admin)
        require(status == 200 and f'data-cache-count>{expected}</dd>' in current
                and 'id="gallery-cache-feedback"' not in current
                and request(first, head=True)[0] == 200
                and "Cache files removed:" not in request(first, jar="/tmp/cache-guest.cookies")[1]
                and other_status == 200 and "The confirmation is no longer available." in other_receipt
                and "Cache files removed:" not in other_receipt,
                "A regular load, HEAD or another account interfered with a cache confirmation.")
        cache_command("chmod 0777 .")
        second = clear(FormValue("__csrf", current).value)
        require(second != first, "Two cache operations shared one confirmation address.")
        partial = request(first)[1]
        require("Cache files removed: 0." in partial and f"Cache files that could not be removed: {expected}." in partial
                and 'id="gallery-cache-feedback" tabindex="-1"' in partial and 'data-cache-count>0</dd>' in partial,
                "The first confirmation lost its failures or misrepresented the currently empty cache.")
        receipt = request(second)[1]
        require(f"Cache files removed: {expected}." in receipt and 'data-cache-count>0</dd>' in receipt
                and "There are no gallery cache files." in receipt and "Cache files removed:" not in request(route)[1]
                and "verified" == cache_command("test ! -e page.rss.policy2.123456.images.0.0.10; "
                                               "test ! -e data.auth_and_info.123456; test -f .fixture-hidden; "
                                               "test -L page.index.policy2.123456; test -d data.dropdown_selfjump.123456; "
                                               'test "$(cat fixture-note.txt)" = fixture; echo verified'),
                "The clear action claimed the wrong outcome or touched an unmanaged entry.")
        replay = request(first)[1]
        require('id="gallery-cache-feedback" tabindex="-1"' in replay
                and "The confirmation is no longer available." in replay and "Cache files removed:" not in replay,
                "A repeated request showed the old confirmation or lost its focus target.")
        cache_command("chmod 0000 .")
        status, missing, _ = request(route)
        require(status == 503 and "The cache directory is unavailable." in missing and 'data-cache-count' not in missing,
                "An unreadable cache directory appeared to be empty and available.")
    finally:
        query("DELETE FROM fixture_sessions WHERE session_user_id=25100;"
              " DELETE FROM fixture_users WHERE user_id=25100;")
        cache_command(f"chmod {int(directory_mode)} .; "
                      "rm -f -- page.rss.policy2.123456.images.0.0.10 data.auth_and_info.123456 "
                      ".fixture-hidden fixture-note.txt page.index.policy2.123456; rmdir data.dropdown_selfjump.123456")
    print("ACP cache inventory, protected POST, partial and exact clearance passed.")


def check_admin_search_index(request, query, password):
    route = "/admin/plugins/rebuild_searchindex.php"
    engines = fixture_engines(query, "fixture_wordmatch", "fixture_wordlist")
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description,cat_parent_id,auth_viewcat,auth_viewimage) "
          "VALUES (17100,'Index fixture','',0,0,0),(17101,'Index subalbum','',17100,0,0),(17102,'Unselected','',0,0,0); "
          "INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active) "
          "VALUES (17101,17100,'Pineglade fixture','','',1),(19101,17101,'Creekglade fixture','','',1),"
          "(21101,17102,'Outsideglade fixture','','',1);")
    set_fixture_engines(query, dict.fromkeys(engines, "InnoDB"))
    start = {"action": "buildsearchindex", "cat_id": "17100", "batchstart": "17100", "batchsize": "1", "subcat": "1"}

    def page(jar="/tmp/setup-test.cookies", path=route):
        status, body, cache = request(path, jar=jar)
        require(status == 200 and "no-store" in cache and 'data-search-index-count="words"' in body
                and 'id="index-category"' in body, "The search index overview did not render.")
        return body, FormValue("__csrf", body).value

    def post(form, token, expected=303, jar="/tmp/setup-test.cookies", *, follow=True):
        status, body, location = request(route, form | {"__csrf": token}, jar=jar, header="location")
        require(status == expected, f"Unexpected search index response {status}, expected {expected}.")
        if expected == 303:
            target = urlsplit(urljoin(route, location))
            require(target.path == route, "The index action lost its status page.")
            path = target.path + ("?" + target.query if target.query else "")
            return page(jar, path) if follow else path
        return body

    def match(word):
        return query("SELECT m.image_id FROM fixture_wordmatch m JOIN fixture_wordlist w USING(word_id) "
                     f"WHERE w.word_text='{word}' AND m.image_id BETWEEN 17101 AND 21101;")

    _, token = page()
    require(request(route + "?action=emptyindex")[0] == 405 and request(route + "?action=buildsearchindex")[0] == 405
            and request(route, start)[0] == 403 and request("/admin/fourcms-admin-search-index.php")[0] == 404,
            "The index accepted a direct, read-only or unprotected request.")
    post(start | {"batchsize": "101"}, token, 422)
    post({"action": "emptyindex"}, token, 422)
    first, token = post(start | {"autoredirect": "1"}, token)
    require("Last image ID: 17101." in first and 'data-auto-continue' in first and match("pineglade") == "17101"
            and 'data-index-batch' in first and 'data-index-progress-text=' in first
            and 'data-index-completion' not in first and match("creekglade") == "",
            "The first batch did not respect its size, selection or progress-only state.")
    cursor = FormValue("cursor", first).value
    step = {"action": "buildsearchindex", "cursor": cursor}
    paused, token = post(step | {"pause_auto": "1"}, token)
    require("Last image ID: 17101." in paused and 'data-auto-continue' not in paused and match("creekglade") == "",
            "Pausing auto-advance wrote a batch or left auto-advance active.")
    require("Automatic updates paused." in paused and 'data-index-progress-text=' not in paused,
            "The paused job did not render its saved status without automatic progress.")
    post(step | {"cursor": "stale"}, token, 422)
    receipt = post(step, token, follow=False)
    key = parse_qs(urlsplit(receipt).query).get("index_receipt", [""])[0]
    wrong_key = ("1" if key.startswith("0") else "0") + key[1:]
    wrong_receipt = route + "?" + urlencode({"index_receipt": wrong_key})
    require(re.fullmatch(r"[a-f0-9]{32}", key) and 'data-index-completion' not in page()[0]
            and 'data-index-completion' not in page(path=wrong_receipt)[0]
            and request(receipt, head=True)[0] == 200,
            "The completion must survive an unrelated, mismatched or HEAD request.")
    done, token = page(path=receipt)
    require("Images processed: 2." in done and match("creekglade") == "19101" and match("outsideglade") == "",
            "A sparse batch cursor or category traversal lost the next image.")
    require('data-index-completion="Search index updated · Images processed: 2."' in done
            and 'class="fourcms-acp-snackbar" role="status"' in done,
            "The final batch did not provide the one-time accessible completion.")
    for path in (receipt, route):
        reloaded, _ = page(path=path)
        require("Update complete. Images processed: 2." in reloaded and 'data-index-completion' not in reloaded,
                "The completed card was lost or the snackbar was repeated.")

    gallery_jar = "/tmp/search-index-gallery.cookies"
    _, form, _ = request("/search.php?l=english", jar=gallery_jar)
    status, results, _ = request("/search.php", {"search_keywords": "creekglade", "show_result": "1",
                                                "__csrf": FormValue("__csrf", form).value}, jar=gallery_jar)
    require(status == 200 and "Creekglade fixture" in results and "Outsideglade fixture" not in results,
            "The public gallery search could not use the rebuilt index.")

    query("UPDATE fixture_images SET image_name='Riverglade newfixtureword' WHERE image_id=17101; "
          "INSERT INTO fixture_wordlist (word_id, word_text) VALUES (700001, 'riverglade');\n"
          "DELIMITER //\n"
          "CREATE TRIGGER reject_index_match BEFORE INSERT ON fixture_wordmatch FOR EACH ROW "
          "BEGIN IF NEW.word_id>700001 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='index fixture'; END IF; END//\n"
          "DELIMITER ;\n")
    failed = post(start, token, 503)
    require("This batch was interrupted." in failed and match("pineglade") == "17101",
            "An interrupted transactional batch did not restore its previous search terms.")
    try:
        set_fixture_engines(query, dict.fromkeys(engines, "MyISAM"))
        try:
            # A match insertion failure must be visible. The same batch remains available for a retry.
            failed = post(start, token, 503)
            require("This batch was interrupted." in failed and FormValue("cursor", failed).value
                    and match("pineglade") == "17101"
                    and query("SELECT COUNT(*) FROM fixture_wordlist WHERE word_text='newfixtureword';") == "0",
                    "A failed legacy-engine batch did not restore its previous matches or lost its retry.")
        finally:
            query("DROP TRIGGER reject_index_match;")
        retry, token = page()
        repaired, token = post({"action": "buildsearchindex", "cursor": FormValue("cursor", retry).value}, token)
        require("Last image ID: 17101." in repaired and match("riverglade") == "17101" and match("pineglade") == "",
                "The legacy-engine retry did not replace stale matches.")
    finally:
        set_fixture_engines(query, engines)
    old_cursor = FormValue("cursor", repaired).value

    other = "/tmp/search-index-admin.cookies"
    _, login, _ = request("/admin/index.php", jar=other)
    require(request("/admin/index.php", {"loginusername": "fixtureadmin", "loginpassword": password,
                                        "__csrf": FormValue("__csrf", login).value}, jar=other)[0] == 302,
            "The second administrator session could not sign in.")
    _, other_token = page(other)
    counts = "SELECT COUNT(*) FROM fixture_wordmatch; SELECT COUNT(*) FROM fixture_wordlist;"
    set_fixture_engines(query, dict.fromkeys(engines, "InnoDB"))
    try:
        before_clear = query(counts)
        require(all(int(count) > 0 for count in before_clear.splitlines()),
                "The index fixture did not seed both tables before the failure checks.")
        query("CREATE TRIGGER reject_clear_word BEFORE DELETE ON fixture_wordlist FOR EACH ROW "
              "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='index fixture';")
        try:
            clear = {"action": "emptyindex", "confirm": "1"}
            failed_clear = post(clear, other_token, 503, other)
            require("The clear failed." in failed_clear and "Search index cleared." not in failed_clear
                    and query(counts) == before_clear,
                    "An interrupted InnoDB clear did not preserve both index tables.")
            set_fixture_engines(query, dict.fromkeys(engines, "MyISAM"))
            _, other_token = page(other)
            failed_clear = post(clear, other_token, 503, other)
            require("The clear failed." in failed_clear and "Search index cleared." not in failed_clear
                    and query(counts) == "0\n" + before_clear.splitlines()[1],
                    "A partial MyISAM clear did not report the actual outcome.")
        finally:
            query("DROP TRIGGER reject_clear_word;")
    finally:
        set_fixture_engines(query, engines)
    _, other_token = page(other)
    cleared, _ = post({"action": "emptyindex", "confirm": "1"}, other_token, jar=other)
    require("Search index cleared." in cleared and query("SELECT COUNT(*) FROM fixture_wordmatch;") == "0"
            and query("SELECT COUNT(*) FROM fixture_wordlist;") == "0",
            "The confirmed clear left search data behind.")
    post({"action": "buildsearchindex", "cursor": old_cursor}, token, 422)
    require(query("SELECT COUNT(*) FROM fixture_wordmatch;") == "0",
            "A cursor from before a clear continued in a different administrator session.")
    print("ACP search index guards, sparse and nested batches, pause, gallery search, legacy retry and cross-session clear passed.")


def check_admin_file_audit(request, query, site):
    route = "/admin/plugins/files_check.php"
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description,cat_parent_id) VALUES "
          "(35000,'Audit root','',0),(35001,'Audit child','',35000),(35002,'Outside scope','',0); "
          "INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_media_file,image_thumb_file) VALUES "
          "(35001,35000,'File <A &>','','','existing.png','missing.png'),"
          "(37001,35001,'Recovered original','','','restored.png',''),"
          "(39001,35001,'Private link','','','http://127.0.0.1/file.png',''),"
          "(41001,35002,'Outside audit','','','outside.png','');")
    media = Path(site) / "data/media"
    thumbs = Path(site) / "data/thumbnails/35000"
    thumbs.mkdir(mode=0o755)
    for path in (media / "35000", media / "35001"):
        path.mkdir(mode=0o755)
    (media / "35000/existing.png").write_bytes(b"synthetic file audit")
    status, body, cache = request(route)
    token = FormValue("__csrf", body).value
    require(status == 200 and "no-store" in cache and token and "Audit child" in body
            and request(route + "?action=checkimages")[0] == 405
            and request(route, {"action": "checkimages"})[0] == 403,
            "The audit form, scope or request protection is missing.")
    scan = {"action": "checkimages", "__csrf": token, "cat": "35000", "subcat": "1", "thumbs": "1",
            "imchksize": "2", "autoredirect": "1"}
    status, _, first_location = request(route, scan, header="location")
    first_report = urlsplit(urljoin(route, first_location))
    require(status == 303 and first_report.path == route and first_report.fragment == "audit-results"
            and re.fullmatch(r"[a-f0-9]{32}", parse_qs(first_report.query).get("report", [""])[0]),
            "The file check did not focus its specific batch.")
    _, body, _ = request(route)
    cursor = FormValue("cursor", body).value
    require(cursor and "data-auto-continue" in body and "Images checked: 2." in body
            and "File &lt;A &amp;&gt;" in body and "Outside audit" not in body
            and 'data-file-state="available"' in body and 'data-file-state="missing"' in body,
            "The first batch did not display scoped, escaped results and distinct file states.")
    batch_return = first_report.path + "?" + first_report.query + "&return_image=37001"
    status, active_return, _ = request(batch_return)
    require(status == 200 and '<li class="list-group-item" id="audit-return" tabindex="-1">' in active_return,
            "The in-progress report did not locate the affected result.")
    query("DELETE FROM fixture_images WHERE image_id=37001;")
    try:
        status, unavailable, _ = request(batch_return)
        require(status == 200 and "The image is no longer available on this report page." in unavailable
                and "Recovered original · #37001" not in unavailable,
                "The in-progress report focused a finding whose record had already been removed.")
    finally:
        query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_media_file,image_thumb_file) "
              "VALUES (37001,35001,'Recovered original','','','restored.png','');")
    continuation = {"action": "checkimages", "__csrf": token, "cursor": cursor}
    require(request(route, continuation | {"pause_auto": "1"})[0] == 303
            and "data-auto-continue" not in request(route)[1] and request(route, continuation)[0] == 303
            and request(route, continuation)[0] == 409, "Pausing or replay protection failed.")
    report_route = route + "?action=final&page=1"
    _, body, _ = request(report_route)
    report = FormValue("report", body).value
    require(report and "Images checked: 3." in body and "Private link" in body
            and "Not checked" in body and "No thumbnail assigned" in body and "Outside audit" not in body,
            "The report did not preserve the checked count, subcategory or optional file states.")
    editor = re.search(r'href="([^"]*images\.php\?action=editimage&amp;image_id=35001[^"]*)"', body)
    require(editor, "The report did not offer to edit the reported image.")
    editor_target = urlsplit(urljoin(report_route, html.unescape(editor[1])))
    status, editor_page, _ = request(editor_target.path + "?" + editor_target.query)
    editor_back = re.search(r'href="([^"]+)">Back to the file check</a>', editor_page)
    require(status == 200 and editor_back, "The editor did not name the originating file check.")
    back = urlsplit(urljoin(editor_target.path, html.unescape(editor_back[1])))
    back_path = back.path + "?" + back.query
    status, returned, _ = request(back_path)
    require(status == 200 and back.path == route and back.fragment == "audit-return"
            and parse_qs(back.query).get("report") == [report]
            and parse_qs(back.query).get("page") == ["1"]
            and re.search(r'<li[^>]*id="audit-return"[^>]*>[^<]*\s*<label.*?File &lt;A &amp;&gt; · #35001', returned, re.S),
            "The image editor return did not focus the original result on its report page.")
    selection = {"action": "removeimage", "__csrf": token, "report": report}
    (media / "35001/restored.png").write_bytes(b"recovered after scan")
    require(request(report_route, selection | {"images[]": "37001"})[0] == 409
            and request(report_route, selection | {"images[]": "39001"})[0] == 409
            and request(report_route, selection | {"images[]": "41001"})[0] == 422
            and request(report_route, selection | {"report": "expired", "images[]": "35001"})[0] == 422,
            "The audit accepted a repaired, remote, foreign or expired selection.")
    status, _, location = request(report_route, selection | {"images[]": "35001"}, header="location")
    target = urlsplit(urljoin(report_route, location))
    confirmation = target.path + "?" + target.query
    require(status == 303 and target.path == "/admin/images.php" and "action=removeimage" in target.query
            and "35001" in target.query and "source=" in target.query and "audit=" in target.query,
            "Removing a flagged record did not open the existing image confirmation.")
    restored_thumb = thumbs / "missing.png"
    restored_thumb.write_bytes(b"recovered before confirmation")
    require(request(confirmation)[0] == 409, "A repair before confirmation did not invalidate the selection.")
    restored_thumb.unlink()
    status, body, _ = request(confirmation)
    revision = FormValue("revision", body).value
    cancel = re.search(r'href="([^"]+)">Cancel</a>', body)
    require(status == 200 and revision and cancel
            and urlsplit(urljoin(target.path, html.unescape(cancel[1]))).query == back.query
            and urlsplit(html.unescape(cancel[1])).fragment == "audit-return",
            "The deletion confirmation did not protect its revision or return to its original finding.")
    restored_thumb.write_bytes(b"recovered after confirmation")
    require(request("/admin/images.php?action=deleteimage", {"__csrf": token, "revision": revision,
                    "delfromserver": "0", "deleteimages[]": "35001"})[0] == 409,
            "A repair after confirmation did not invalidate deletion.")
    restored_thumb.unlink()
    require(request(route, scan | {"remote": "1", "imchksize": "100", "start": "39001"})[0] == 303
            and "Images checked: 1." in request(report_route)[1] and "Not checked" in request(report_route)[1]
            and query("SELECT COUNT(*) FROM fixture_images WHERE image_id IN (35001,37001,39001,41001);") == "4",
            "Remote opt-in failed to block a private address or the check changed image records.")
    status, replaced, _ = request(back_path)
    require(status == 409 and 'id="audit-return" tabindex="-1"' in replaced
            and "This file check report is no longer available." in replaced
            and "Open the current file check" in replaced and "Private link" not in replaced,
            "An old editor return silently opened a different report.")
    records = ",".join(f"({image_id},35002,'Overflow sample','','','missing.png','')"
                       for image_id in range(42001, 42502))
    query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_media_file,image_thumb_file) "
          f"VALUES {records};")
    require(request(route, scan | {"cat": "35002", "start": "42001", "imchksize": "100"})[0] == 303,
            "The audit could not open a large batch.")
    for _ in range(5):
        cursor = FormValue("cursor", request(route)[1]).value
        require(cursor and request(route, continuation | {"cursor": cursor})[0] == 303,
                "The audit did not finish paging through a large result.")
    _, body, _ = request(report_route)
    require("Images with findings: 501." in body and "first 500 findings" in body and "image #42501" in body
            and len(re.findall(r'name="images\[\]"', body)) == 25,
            "The report did not disclose its limit or bound each displayed page.")
    next_page = re.search(r'rel="next" href="([^"]+)"', body)
    require(next_page, "The findings did not expose a second page.")
    page_two = urlsplit(urljoin(report_route, html.unescape(next_page[1])))
    page_two_route = page_two.path + "?" + page_two.query
    _, page_two_body, _ = request(page_two_route)
    editor = re.search(r'href="([^"]*images\.php\?action=editimage&amp;image_id=42026[^"]*)"', page_two_body)
    page_two_report = FormValue("report", page_two_body).value
    require(editor and page_two_report, "The second findings page lost its editor or protected selection.")
    status, _, location = request(page_two_route, {
        "action": "removeimage", "__csrf": token, "report": page_two_report, "images[]": "42026",
    }, header="location")
    confirmation_url = urlsplit(urljoin(page_two.path, location))
    require(status == 303 and confirmation_url.path == "/admin/images.php",
            "The second report page did not open a deletion confirmation.")
    status, confirm_page, _ = request(confirmation_url.path + "?" + confirmation_url.query)
    revision = FormValue("revision", confirm_page).value
    require(status == 200 and revision, "The second report page did not get a confirmation revision.")
    status, _, location = request("/admin/images.php?action=deleteimage", {
        "__csrf": token, "revision": revision, "delfromserver": "0", "deleteimages[]": "42026",
    }, header="location")
    receipt_url = urlsplit(urljoin("/admin/images.php", location))
    require(status == 303 and parse_qs(receipt_url.query).get("delete_receipt"),
            "Deleting a synthetic finding did not create its result receipt.")
    status, deleted_page, _ = request(receipt_url.path + "?" + receipt_url.query)
    receipt_back = re.search(r'href="([^"]+)">Back to the file check</a>', deleted_page)
    require(status == 200 and receipt_back, "The deletion receipt lost the direct return to the file check.")
    return_url = urlsplit(urljoin(receipt_url.path, html.unescape(receipt_back[1])))
    editor_url = urlsplit(urljoin(page_two.path, html.unescape(editor[1])))
    status, missing_editor, _ = request(editor_url.path + "?" + editor_url.query)
    require(status == 404 and html.escape(return_url.query) in missing_editor,
            "The unavailable editor did not retain the missing finding's report and page.")
    status, missing_row, _ = request(return_url.path + "?" + return_url.query)
    require(status == 200 and page_two.fragment == "audit-results"
            and return_url.fragment == "audit-return" and parse_qs(return_url.query).get("page") == ["2"]
            and parse_qs(return_url.query).get("report") == [page_two_report]
            and parse_qs(return_url.query).get("return_image") == ["42026"]
            and 'id="audit-return" tabindex="-1"' in missing_row
            and "The image is no longer available on this report page." in missing_row
            and "Overflow sample · #42027" in missing_row,
            "The return to a missing finding did not explain its absence on the original page.")
    query("DELETE FROM fixture_images WHERE image_id IN (35001,37001,39001,41001); "
          "DELETE FROM fixture_images WHERE image_id BETWEEN 42001 AND 42501; "
          "DELETE FROM fixture_categories WHERE cat_id BETWEEN 35000 AND 35002;")
    (media / "35000/existing.png").unlink()
    (media / "35001/restored.png").unlink()
    (media / "35000").rmdir()
    (media / "35001").rmdir()
    thumbs.rmdir()


def check_admin_keyword_migration(request, query):
    route = "/admin/plugins/migrate_keywords.php"
    engines = fixture_engines(query, "fixture_images", "fixture_wordmatch", "fixture_wordlist")
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description,auth_viewcat,auth_viewimage) "
          "VALUES (34000,'Keyword fixture','',0,0); "
          "INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active) "
          "VALUES (34001,34000,'Migration sample','','fjord''s north fjord''s',1),"
          "(34002,34000,'Modern phrase','','Blue hour,Harbour lights',1),"
          "(34003,34000,'Unselected phrase','','Golden hour',1),"
          "(34004,34000,'Stale sample','','silver coast',1),"
          "(34005,34000,'Failure sample','','river coast',1);")
    set_fixture_engines(query, dict.fromkeys(engines, "InnoDB"))

    def page():
        status, body, cache = request(route)
        nonce = FormValue("preview", body).value
        token = FormValue("__csrf", body).value
        require(status == 200 and "no-store" in cache and nonce and token,
                "The keyword migration preview did not open with a protected form.")
        return body, {"action": "migratekeywords", "preview": nonce, "__csrf": token, "confirm": "1"}

    def keywords(image_id):
        return query(f"SELECT image_keywords FROM fixture_images WHERE image_id={image_id};")

    def apply(fields, ids, expected):
        status, body, location = request(route, fields | {"images[]": [str(image_id) for image_id in ids]}, header="location")
        require(status == expected, f"The keyword migration returned HTTP {status}, expected {expected}.")
        return location if expected == 303 else body

    body, fields = page()
    require("fjord&#039;s north fjord&#039;s" in body and "fjord&#039;s,north" in body and "Modern phrase" not in body
            and "Unselected phrase" in body and not re.search(r'name="images\[\]"[^>]*checked', body),
            "The preview did not show literal values or preselected an ambiguous keyword list.")
    status, headers, _ = request(route, head=True)
    require(status == 200 and re.search(r"^Cache-Control:.*\bno-store\b", headers, re.I | re.M),
            "The populated preview did not handle HEAD.")
    require(request(route + "?action=migratekeywords")[0] == 405
            and request(route, {"action": "migratekeywords"})[0] == 403
            and request("/admin/fourcms-admin-keyword-migration.php")[0] == 404,
            "A direct or unprotected request reached the keyword conversion.")
    apply(fields | {"confirm": "0"}, [34001], 422)
    apply(fields, [34002], 422)
    query("UPDATE fixture_images SET image_keywords='silver harbour' WHERE image_id=34004;")
    apply(fields, [34001, 34004], 409)
    require(keywords(34001) == "fjord's north fjord's", "A stale selection partially converted another entry.")
    _, fields = page()
    location = apply(fields, [34001], 303)
    target = urlsplit(urljoin(route, location))
    require(target.path == route and "Entries converted and reindexed: 1." in request(target.path + "?" + target.query)[1]
            and keywords(34001) == "fjord's,north" and keywords(34002) == "Blue hour,Harbour lights"
            and keywords(34003) == "Golden hour", "The conversion changed the wrong entries or lost its receipt.")
    apply(fields, [34001], 409)
    require(query("SELECT m.image_id FROM fixture_wordmatch m JOIN fixture_wordlist w USING(word_id) "
                  "WHERE m.image_id=34001 AND w.word_text='north' AND m.keys_match=1;") == "34001",
            "The index did not contain the converted keyword.")
    gallery = "/tmp/migrated-keywords.cookies"
    _, form, _ = request("/search.php", jar=gallery)
    status, results, _ = request("/search.php", {"search_keywords": "north", "show_result": "1",
                                                "__csrf": FormValue("__csrf", form).value}, jar=gallery)
    require(status == 200 and "Migration sample" in results, "The converted keyword did not find the image in the gallery.")

    query("INSERT INTO fixture_wordlist (word_id, word_text) VALUES (830001, 'river coast'); "
          "INSERT INTO fixture_wordmatch (image_id, word_id, keys_match) VALUES (34005,830001,1);\n"
          "DELIMITER //\n"
          "CREATE TRIGGER reject_keyword_match BEFORE INSERT ON fixture_wordmatch FOR EACH ROW "
          "BEGIN IF NEW.image_id=34005 AND NEW.word_id<>830001 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='keyword fixture'; END IF; END//\n"
          "DELIMITER ;\n")
    try:
        _, fields = page()
        failed = apply(fields, [34004, 34005], 503)
        require("Confirmed updates: 0." in failed and keywords(34004) == "silver harbour" and keywords(34005) == "river coast",
                "A failed InnoDB conversion did not roll back the selection.")
        with legacy_keyword_images(query):
            try:
                _, fields = page()
                failed = apply(fields, [34004, 34005], 503)
                require("Confirmed updates: 1." in failed and keywords(34004) == "silver,harbour"
                        and keywords(34005) == "river coast"
                        and query("SELECT word_id FROM fixture_wordmatch WHERE image_id=34005;") == "830001",
                        "A failed MyISAM conversion lost its previous term or misstated the partial result.")
            finally:
                query("DROP TRIGGER reject_keyword_match;")
            query("CREATE TRIGGER rewrite_keywords BEFORE UPDATE ON fixture_images FOR EACH ROW "
                  "SET NEW.image_keywords = IF(NEW.image_id=34005, 'fixture rewrite', NEW.image_keywords);")
            _, fields = page()
            uncertain = apply(fields, [34005], 503)
            require("The previous tags for image #34005 could not be verified." in uncertain
                    and keywords(34005) == "fixture rewrite",
                    "The conversion hid an unverified legacy-engine recovery.")
    finally:
        query("DROP TRIGGER IF EXISTS reject_keyword_match;")
        set_fixture_engines(query, engines)
    print("ACP keyword migration preview, scope, stale selection, index updates and engine-specific recovery passed.")


def check_admin_mail(request, query, web):
    route = "/admin/email.php"
    ids = ("36001", "36002", "36003", "36004")
    mail_root = "/run/fourcms-recovery"
    original_smtp = query("SELECT setting_value FROM fixture_settings WHERE setting_name='use_smtp';")
    query("UPDATE fixture_settings SET setting_value='0' WHERE setting_name='use_smtp';"
          "INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level,user_allowemails) VALUES "
          "(36001,'Mail coast <One>','coast@example.technology','',2,1),"
          "(36002,'Mail harbour''s','harbour@example.invalid','',2,1),"
          "(36003,'Mail paused','paused@example.invalid','',2,0),"
          "(36004,'Mail pending','pending@example.invalid','',1,1);")

    def captured():
        return set(execute(["docker", "exec", web, "find", mail_root, "-maxdepth", "1", "-name", "mail-*"]).splitlines())

    before = captured()
    try:
        status, page, cache = request(route)
        csrf = FormValue("__csrf", page).value
        form = {"__csrf": csrf, "subject": "Mail fixture's note", "message": "First line\nSecond line costs $1 <&> \\ {message}", "query": "Mail "}
        require(status == 200 and csrf and "no-store" in cache and "Mail coast &lt;One&gt;" in page
                and "Mail pending" not in page and "Mail paused" not in page
                and not re.search(r'name="recipients\[\]"[^>]*\bchecked\b', page),
                "The compose form exposed ineligible accounts or preselected addresses.")
        require(request(route + "?action=sendemails")[0] == 405
                and request(route, {"action": "previewemail"})[0] == 403
                and request(route, {"action": "previewemail", "__csrf[]": csrf})[0] == 403,
                "An unprotected request accessed the ACP mail workflow.")
        diagnostics = subprocess.run(["docker", "logs", web], stdout=subprocess.PIPE,
                                     stderr=subprocess.STDOUT, text=True, check=True).stdout
        require("Array to string conversion" not in diagnostics, "A malformed form token emitted a PHP warning.")
        status, filtered, _ = request(route, form | {"action": "emailusers", "query": "harbour's", "recipients[]": ids[0]})
        require(status == 200 and "Also selected" in filtered and "Mail harbour&#039;s" in filtered
                and FormValue("subject", filtered).value == "Mail fixture's note"
                and re.search(r'name="recipients\[\]" value="36001"\s+checked', filtered),
                "Filtering dropped the draft or selection.")
        for invalid in [ids[2], ids[3], "not-a-user"]:
            require(request(route, form | {"action": "previewemail", "recipients[]": invalid})[0] == 422,
                    "The review accepted an ineligible account identifier.")
        require(request(route, form | {"action": "previewemail", "recipients[]": ids[0],
                                       "message": "a" * 901})[0] == 422,
                "The review accepted a message line over the mail transport limit.")

        def preview():
            status, body, _ = request(route, form | {"action": "previewemail", "recipients[]": list(ids[:2])})
            ticket = FormValue("ticket", body).value
            require(status == 200 and ticket and "Review the message before sending" in body
                    and "Second line costs $1 &lt;&amp;&gt; \\ {message}" in body
                    and "coast@example.technology" in body and "harbour@example.invalid" in body,
                    "The review omitted the final message or recipient list.")
            return {"__csrf": csrf, "action": "sendemails", "ticket": ticket}

        confirmation = preview()
        require(captured() == before and request(route, confirmation | {"ticket": "unknown"})[0] == 409,
                "Preview or an unknown confirmation sent mail.")
        query("UPDATE fixture_users SET user_allowemails=0 WHERE user_id=36001;")
        status, changed, _ = request(route, confirmation)
        require(status == 409 and "mail settings have changed" in changed and "Mail fixture" in changed and captured() == before,
                "A revoked choice sent mail or discarded the draft.")
        query("UPDATE fixture_users SET user_allowemails=1 WHERE user_id=36001;")
        confirmation = preview()
        status, _, location = request(route, confirmation | {"subject": "Unreviewed change"}, header="location")
        receipt = urlsplit(urljoin(route, location))
        require(status == 303 and receipt.path == route and "receipt=" in receipt.query
                and "mail transport accepted" in request(route + "?" + receipt.query)[1],
                "The mail handoff did not produce an accepted receipt.")
        delivered = captured() - before
        require(len(delivered) == 1 and request(route, confirmation)[0] == 409 and captured() - before == delivered,
                "The confirmation was able to send a second time.")
        message = execute(["docker", "exec", web, "cat", next(iter(delivered))])
        require("Subject: Mail fixture's note" in message and "Second line costs $1 <&> \\ {message}" in message
                and re.search(r"^Bcc: .*coast@example\.technology", message, re.M | re.I)
                and "harbour@example.invalid" in message and "Unreviewed change" not in message
                and "paused@example.invalid" not in message and "pending@example.invalid" not in message,
                "The isolated mail sink received unreviewed content or incorrect recipients.")
        confirmation = preview()
        execute(["docker", "exec", web, "touch", mail_root + "/fail-mail"])
        try:
            status, _, location = request(route, confirmation, header="location")
            receipt = urlsplit(urljoin(route, location))
            require(status == 303 and "transport is unconfirmed" in request(route + "?" + receipt.query)[1]
                    and request(route, confirmation)[0] == 409 and captured() - before == delivered,
                    "An unconfirmed transport outcome could be replayed or looked like a success.")
        finally:
            execute(["docker", "exec", web, "rm", "-f", mail_root + "/fail-mail"])
    finally:
        query(f"DELETE FROM fixture_users WHERE user_id BETWEEN 36001 AND 36004;"
              f"UPDATE fixture_settings SET setting_value='{int(original_smtp)}' WHERE setting_name='use_smtp';")


def check_admin_backup(request, query, web):
    route = "/admin/backup.php"
    storage = "/var/www/fourcms-database-backups"
    fixture = "41003"
    query("INSERT INTO fixture_groups (group_id,group_name,group_type) VALUES (41003,'Archive group',1);")
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description) "
          "VALUES (41003,'Archive '' & <entry>','First line\\nSecond line');")

    def link(action, name):
        return route + "?" + urlencode({"action": action, "file": name})

    def redirect(path, fields):
        status, response, location = request(path, fields, header="location")
        target = urlsplit(urljoin(path, location))
        alert = re.search(r'<p class="alert alert-warning" role="alert">([^<]+)</p>', response)
        require(status == 303 and target.path == route and "receipt=" in target.query,
                f"Backup action {fields['action']} returned HTTP {status} without a receipt. "
                + (alert[1] if alert else ""))
        return request(target.path + "?" + target.query)[1]

    status, page, cache = request(route)
    token = FormValue("__csrf", page).value
    require(status == 200 and token and "no-store" in cache and "Database backups" in page and "fixture_categories" in page,
            "The integrated backup screen did not show an authenticated gallery table selection.")
    require(request(route, {"action": "makebackup", "db_tables[]": "fixture_categories"})[0] == 403
            and request(route, {"__csrf": token, "action": "makebackup", "db_tables[]": "mysql.user"})[0] == 422
            and request(route + "?action=restorebackup")[0] == 405,
            "An unprotected or out-of-scope backup request reached a write.")
    create = {"__csrf": token, "action": "makebackup", "db_tables[]": "fixture_categories"}
    body = redirect(route, create)
    entries = re.findall(r'backup-\d{8}-\d{6}-[a-f0-9]{12}\.sql', body)
    require(entries and "The database backup was created." in body, "The backup receipt did not name the new file.")
    plain = entries[0]
    packed = re.search(r'backup-\d{8}-\d{6}-[a-f0-9]{12}\.sql\.gz', redirect(route, create | {"gzip": "1", "db_tables[]": ["fixture_categories", "fixture_groups"]}))[0]
    require(request("/data/database/" + plain)[0] == 403, "The web server exposed a stored backup directly.")
    status, data, header = request(link("downloadbackup", packed), header="content-disposition", binary=True)
    require(status == 200 and packed in header and b"CREATE TABLE `fixture_categories`" in gzip.decompress(data),
            "The file download lost its name or Gzip data.")
    status, page, _ = request(link("showbackup", packed))
    require(status == 200 and "Archive \\&#039; &amp; &lt;entry&gt;" in page,
            "An escaped SQL excerpt did not safely preserve the stored values.")
    execute(["docker", "exec", web, "ln", "-s", plain, storage + "/fixture-link.sql"])
    require(request(link("showbackup", "fixture-link.sql"))[0] == 404,
            "A symbolic link was accepted as a backup.")

    def review(action, file):
        status, page, _ = request(link(action, file))
        ticket = FormValue("ticket", page).value
        require(status == 200 and ticket and file in page, "The protected action did not identify its file.")
        return {"__csrf": token, "ticket": ticket, "file": file}

    current = f"SELECT cat_name FROM fixture_categories WHERE cat_id={fixture};"
    status, original, _ = request(link("downloadbackup", plain), binary=True)
    require(status == 200 and b"# 4cms end sha256 " in original, "A plaintext export lacked its completion checksum.")
    execute(["docker", "exec", "-u", "33", web, "cp", storage + "/" + plain, storage + "/truncated.sql"])
    truncate_at = original.index(b"# 4cms end sha256 ")
    execute(["docker", "exec", web, "truncate", "-s", str(truncate_at), storage + "/truncated.sql"])
    require(request(link("showbackup", "truncated.sql"))[0] == 200
            and request(link("reviewrestore", "truncated.sql"))[0] == 422
            and query(current) == "Archive ' & <entry>",
            "An incomplete export reached the restore confirmation.")
    execute(["docker", "exec", "-u", "33", web, "cp", storage + "/" + plain, storage + "/tampered.sql"])
    changed_at = original.index(b"Archive")
    execute(["docker", "exec", "-i", web, "dd", "of=" + storage + "/tampered.sql",
             "bs=1", "seek=" + str(changed_at), "conv=notrunc", "status=none"], "X")
    require(request(link("reviewrestore", "tampered.sql"))[0] == 422
            and query(current) == "Archive ' & <entry>",
            "A payload checksum mismatch reached the restore confirmation.")
    restore = review("reviewrestore", packed) | {"action": "restorebackup"}
    require(request(route, restore)[0] == 422 and query(current) == "Archive ' & <entry>",
            "Restore without confirmed maintenance changed gallery data.")
    stale = review("reviewdelete", plain) | {"action": "deletebackup"}
    execute(["docker", "exec", "-i", web, "tee", "-a", storage + "/" + plain], "\n# updated fixture\n")
    require(request(route, stale)[0] == 409 and request(link("downloadbackup", plain))[0] == 200,
            "A stale deletion confirmation removed a different revision.")

    restore = review("reviewrestore", packed) | {"action": "restorebackup", "maintenance": "1"}
    query("CREATE TRIGGER fourcms_backup_fixture BEFORE INSERT ON fixture_categories "
          "FOR EACH ROW SET NEW.cat_name = NEW.cat_name;")
    status, rejected, _ = request(route, restore)
    require(status == 422 and "These tables use triggers" in rejected
            and query(current) == "Archive ' & <entry>",
            "Restore with a dependent trigger modified the active table.")
    query("DROP TRIGGER fourcms_backup_fixture;")

    query(f"UPDATE fixture_categories SET cat_name='Before fixture recovery' WHERE cat_id={fixture};"
          f"UPDATE fixture_groups SET group_name='Before group restore' WHERE group_id={fixture};")
    restore = review("reviewrestore", packed) | {"action": "restorebackup", "maintenance": "1"}
    body = redirect(route, restore)
    previous = re.search(r'before-restore-\d{8}-\d{6}-[a-f0-9]{24}\.sql', body)
    require("The selected tables were restored." in body and query(current) == "Archive ' & <entry>" and previous
            and query(f"SELECT group_name FROM fixture_groups WHERE group_id={fixture};") == "Archive group",
            "The staged restore failed or did not publish the prior data.")
    status, gallery, _ = request("/categories.php?cat_id=" + fixture, jar="/tmp/setup-backup-visitor.cookies")
    require(status == 200 and "Archive ' & <entry>" in html.unescape(gallery)
            and "Before fixture recovery" not in gallery,
            "The public category did not reflect the restored title.")
    _, recovered, _ = request(link("downloadbackup", previous[0]), binary=True)
    require(b"Before fixture recovery" in recovered and request(route, restore)[0] == 409
            and query("SHOW TABLES LIKE 'fourcms_previous_%';") == ""
            and query("SHOW TABLES LIKE 'fourcms_restore_%';") == ""
            and ".fourcms-restore-" not in execute(["docker", "exec", web, "ls", "-A", storage]),
            "The prior state was lost, a confirmation was reusable, or temporary tables remained.")

    delete = review("reviewdelete", plain) | {"action": "deletebackup"}
    require("The backup file was deleted." in redirect(route, delete)
            and request(link("downloadbackup", plain))[0] == 404 and request(link("downloadbackup", packed), binary=True)[0] == 200,
            "Deletion did not affect exactly the confirmed file.")
    selected = re.findall(r'name="db_tables\[\]" value="([^"]+)" checked', request(route)[1])
    tag_tables = {"fixture_fourcms_tags", "fixture_fourcms_image_tags", "fixture_fourcms_pending_image_tags"}
    tag_schema = query("SHOW TABLES LIKE 'fixture_fourcms_tags';") == "fixture_fourcms_tags"
    require(len(selected) == (18 if tag_schema else 15) and (not tag_schema or tag_tables.issubset(selected)),
            "The default backup did not include every gallery table.")
    image_id = 41003
    tag_snapshot = ""
    if tag_schema:
        query(f"INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_active) "
              f"VALUES ({image_id},{fixture},'Tag restore fixture','','tagsnapshot',1); "
              f"INSERT INTO fixture_images_temp (image_id,cat_id,image_name,image_description,image_keywords) "
              f"VALUES ({image_id},{fixture},'Pending tag restore fixture','','tagsnapshot,pendingtagsnapshot');")
        tag_snapshot = (
            "SELECT id,name FROM fixture_fourcms_tags WHERE name IN ('tagsnapshot','pendingtagsnapshot') ORDER BY id; "
            f"SELECT tag_id,position FROM fixture_fourcms_image_tags WHERE image_id={image_id} ORDER BY position; "
            f"SELECT tag_id,position FROM fixture_fourcms_pending_image_tags WHERE image_id={image_id} ORDER BY position;"
        )
        query("INSERT INTO fixture_fourcms_tags (name,name_hash,main_tag_id) "
              "SELECT 'alias snapshot',UNHEX(SHA2('alias snapshot',256)),id FROM fixture_fourcms_tags WHERE name='tagsnapshot';")
        expected_tags = query(tag_snapshot)
        require(len(expected_tags.splitlines()) == 5,
                "The full restore fixture did not seed published and pending tag relationships.")
    complete = re.search(r'backup-\d{8}-\d{6}-[a-f0-9]{12}\.sql', redirect(
        route, create | {"db_tables[]": selected}
    ))
    require(complete is not None, "A database-wide archive was not published.")
    if tag_schema:
        _, current_archive, _ = request(link("downloadbackup", complete[0]), binary=True)
        query("UPDATE fixture_fourcms_tags SET main_tag_id=NULL WHERE name='alias snapshot';")
        query(f"UPDATE fixture_images SET image_keywords='later' WHERE image_id={image_id}; "
              f"UPDATE fixture_images_temp SET image_keywords='pendinglater' WHERE image_id={image_id};")
    query(f"UPDATE fixture_categories SET cat_name='After full archive' WHERE cat_id={fixture};")
    restore = review("reviewrestore", complete[0]) | {"action": "restorebackup", "maintenance": "1"}
    require("The selected tables were restored." in redirect(route, restore) and query(current) == "Archive ' & <entry>",
            "The complete database restore did not retain the fixture or the administrator session.")
    if tag_schema:
        keywords = (f"SELECT image_keywords FROM fixture_images WHERE image_id={image_id}; "
                    f"SELECT image_keywords FROM fixture_images_temp WHERE image_id={image_id};")
        require(query(keywords) == "tagsnapshot\ntagsnapshot,pendingtagsnapshot" and query(tag_snapshot) == expected_tags
                and query("SELECT COUNT(*) FROM fixture_fourcms_tags WHERE name IN ('later','pendinglater');") == "0",
                "The database-wide archive did not restore both text fields and stable tag IDs/positions.")
        query(f"UPDATE fixture_images SET image_keywords='afterrestore' WHERE image_id={image_id};")
        require(query(f"SELECT tag.name FROM fixture_fourcms_image_tags mapping "
                      f"JOIN fixture_fourcms_tags tag ON tag.id=mapping.tag_id WHERE mapping.image_id={image_id};")
                == "afterrestore",
                "Writes on the restored published table no longer maintain the tag mappings.")
        require(query("SELECT main.name FROM fixture_fourcms_tags a JOIN fixture_fourcms_tags main ON main.id=a.main_tag_id "
                      "WHERE a.name='alias snapshot';") == "tagsnapshot",
                "The full backup did not restore the synonym relationship.")

        legacy = current_archive[:current_archive.index(b"# 4cms end sha256 ")]
        legacy, converted = re.subn(
            rb"(INSERT INTO `fixture_fourcms_tags` `?[^\n]*?),`main_tag_id`\) VALUES \((.*),(?:NULL|'[0-9]+')\);",
            rb"\1) VALUES (\2);", legacy,
        )
        require(converted > 0, "The legacy fixture did not remove the synonym column from archive rows.")
        legacy = re.sub(rb"^  `main_tag_id`[^\n]*\n", b"", legacy, flags=re.M)
        legacy = re.sub(rb",\n  KEY `main_tag_id`[^\n]*", b"", legacy)
        legacy += b"# 4cms end sha256 " + hashlib.sha256(legacy).hexdigest().encode() + b"\n"
        execute(["docker", "exec", "-i", "-u", "33", web, "sh", "-c",
                 "umask 077; cat > /var/www/fourcms-database-backups/legacy-tags.sql"], legacy.decode())
        restore_legacy = review("reviewrestore", "legacy-tags.sql") | {"action": "restorebackup", "maintenance": "1"}
        require("The selected tables were restored." in redirect(route, restore_legacy)
                and query(tag_snapshot) == expected_tags
                and query("SELECT COUNT(*) FROM fixture_fourcms_tags WHERE main_tag_id IS NOT NULL;") == "0",
                "A pre-synonym backup failed to restore with the nullable column default.")
        query(f"DELETE FROM fixture_images WHERE image_id={image_id}; "
              f"DELETE FROM fixture_images_temp WHERE image_id={image_id}; "
              "DELETE FROM fixture_fourcms_tags WHERE name IN ('tagsnapshot','pendingtagsnapshot','afterrestore','alias snapshot');")

    query(f"DELETE FROM fixture_categories WHERE cat_id={fixture};"
          f"DELETE FROM fixture_groups WHERE group_id={fixture};")
    print("ACP backup export, integrity and dependencies, supported restore scopes, public category and protected deletion passed.")


def check_system_check(request, query, password):
    route = "/admin/system-check.php"
    status, summary, cache = request(route)
    require(status == 200 and 'data-system-check-state' in summary and '>System check</h1>' in summary,
            "The read-only system check did not open inside the ACP.")
    groups = set(re.findall(r'data-system-check-group="([^"]+)"', summary))
    require(groups == {'php', 'extensions', 'database', 'directories', 'cache', 'web', 'files'},
            "The system check lost a required group: " + repr(groups))
    require('data-system-check-overall' in summary and 'data-system-check-row="php:PHP"' in summary
            and 'data-system-check-row="database:Server"' in summary
            and 'data-system-check-row="files:config.php"' in summary,
            "The system check omitted the overall state or a representative row.")
    require('PHP report' in summary and 'No settings or files are changed' in summary,
            "The system check did not explain its read-only scope or PHP report link.")
    require(re.search(r'\bno-store\b', cache, re.I),
            "The system check did not prohibit caching.")
    active = re.search(r'href="([^"]*system-check\.php[^"]*)" aria-current="page"', summary)
    require(active and urlsplit(html.unescape(active[1])).path.endswith("/admin/system-check.php"),
            "The system check did not mark its active navigation entry.")
    before = query("SELECT COUNT(*) FROM fixture_settings;")
    status, blocked_write, _ = request(route, {"probe": "1"})
    require(status in (403, 405) and 'data-system-check-state' not in blocked_write
            and query("SELECT COUNT(*) FROM fixture_settings;") == before,
            "The system check accepted a write method, rendered diagnostics for it or changed settings.")
    guest = "/tmp/system-check-guest.cookies"
    status, blocked, _ = request(route, jar=guest)
    require(status in (200, 302, 403, 404) and 'data-system-check-state' not in blocked,
            "A guest received system diagnostics.")
    member = "/tmp/system-check-member.cookies"
    query("INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level) "
          "SELECT 1869,'system-member','system-member@example.invalid',user_password,2 FROM fixture_users WHERE user_id=1;")
    try:
        status, login, _ = request("/login.php", jar=member)
        require(status == 200 and request("/login.php", {
            "user_name": "system-member", "user_password": password,
            "__csrf": FormValue("__csrf", login).value,
        }, jar=member)[0] == 302, "The system-check fixture member could not sign in.")
        status, blocked, _ = request(route, jar=member)
        require(status in (200, 302, 403, 404) and 'data-system-check-state' not in blocked,
                "A member without ACP access received system diagnostics.")
    finally:
        query("DELETE FROM fixture_users WHERE user_id=1869;")
    print("ACP system check groups, read-only method, cache policy, navigation and guest/member isolation passed.")


def check_admin_runtime(request, query, web, password):
    route = "/admin/phpinfo.php"
    version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"])
    status, summary, _ = request(route)
    require(status == 200 and ">PHP environment</h1>" in summary, "The PHP overview did not open inside the ACP.")
    active = re.search(r'href="([^"]*phpinfo\.php[^"]*)" aria-current="page"', summary)
    require(active and urlsplit(html.unescape(active[1])).path.endswith("/admin/phpinfo.php"),
            "The PHP overview did not mark the active page in the ACP navigation.")
    require(re.search(r'data-runtime-value="version">\s*' + re.escape(version) + r'\s*</dd>', summary)
            and 'data-runtime-value="per_request"' in summary and 'id="runtime-features"' in summary,
            "The PHP overview omitted the active version, upload limit or capabilities.")
    require("PHP Variables" not in summary and "Loaded Configuration File" not in summary,
            "The normal ACP overview exposed the full diagnostics.")
    status, headers, _ = request(route, head=True)
    require(status == 200 and re.search(r"^Cache-Control:.*\bno-store\b", headers, re.I | re.M),
            "The ACP runtime overview did not prohibit caching.")
    token = FormValue("__csrf", summary).value
    require(token and 'method="post" target="_blank" rel="noopener"' in summary,
            "The full PHP report did not have an explicit protected action.")
    status, query_only, _ = request(route + "?report=full")
    require(status == 200 and 'id="runtime-features"' in query_only and "PHP Variables" not in query_only,
            "A query parameter displayed the full PHP report.")
    status, blocked, _ = request(route, {"report": "full"})
    require(status == 403 and "PHP Variables" not in blocked,
            "The runtime report accepted a POST without a CSRF token.")
    status, unknown, _ = request(route, {"report": "other", "__csrf": token})
    require(status == 400 and "PHP Variables" not in unknown,
            "An unknown runtime request displayed the full report.")
    status, full, cache = request(route, {"report": "full", "__csrf": token})
    require(status == 200 and "no-store" in cache and "PHP Version " + version in full
            and "PHP Variables" in full and 'id="runtime-features"' not in full,
            "The protected action did not return the existing full PHP report.")
    require(request("/admin/fourcms-admin-runtime.php")[0] == 404,
            "The runtime module did not require the administrator bootstrap.")
    guest = "/tmp/runtime-guest.cookies"
    status, blocked, _ = request(route, jar=guest)
    require(status in (200, 302, 403) and "PHP Variables" not in blocked and 'id="runtime-features"' not in blocked,
            "A guest received runtime diagnostics.")
    member = "/tmp/runtime-member.cookies"
    query("INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level) "
          "SELECT 1868,'runtime-member','runtime-member@example.invalid',user_password,2 FROM fixture_users WHERE user_id=1;")
    try:
        status, login, _ = request("/login.php", jar=member)
        require(status == 200 and request("/login.php", {
            "user_name": "runtime-member", "user_password": password, "__csrf": FormValue("__csrf", login).value,
        }, jar=member)[0] == 302, "The runtime fixture member could not sign in.")
        status, blocked, _ = request(route + "?report=full", jar=member)
        require(status in (200, 302, 403) and "PHP Variables" not in blocked and 'id="runtime-features"' not in blocked,
                "A member without ACP access received runtime diagnostics.")
        status, profile, _ = request("/member.php?action=editprofile", jar=member)
        member_token = FormValue("__csrf", profile).value
        require(status == 200 and member_token, "The fixture member could not obtain a session CSRF token.")
        status, blocked, _ = request(route, {"report": "full", "__csrf": member_token}, jar=member)
        require(status == 200 and 'name="loginusername"' in blocked
                and "PHP Variables" not in blocked and 'id="runtime-features"' not in blocked,
                "The full-report POST did not return the ACP login screen after accepting the member's CSRF token.")
    finally:
        query("DELETE FROM fixture_users WHERE user_id=1868;")
    check_system_check(request, query, password)
    print("ACP PHP overview, protected full report, no-store response and guest/member isolation passed.")


def check_admin_templates(request, site, web, read_only):
    route = "/admin/templates.php"
    start = route + "?action=modifytemplates"
    status, guest, _ = request(start, jar="/tmp/templates-guest.cookies")
    require(status == 200 and 'name="loginusername"' in guest and 'name="template_folder"' not in guest,
            "The template catalogue was available before administrator sign-in.")
    status, catalogue, _ = request(start)
    require(status == 200 and "default_960px" in catalogue and "fourcms-gallery.css" in catalogue,
            "The template catalogue did not start in the configured gallery theme.")
    token = FormValue("__csrf", request("/admin/stats.php?action=resetstats")[1]).value
    require(token, "No request token for the template fixture.")

    def source_fields(body):
        # HTML parsers discard the first LF immediately inside a textarea.
        return [html.unescape(text.removeprefix("\n"))
                for text in re.findall(r'<textarea\b[^>]*>(.*?)</textarea>', body, re.DOTALL)]

    def post(action, fields, expected=200):
        status, body, location = request(route, {"action": action, "__csrf": token} | fields, header="location", uploads={})
        require(status in expected if isinstance(expected, tuple) else status == expected,
                f"Template {action} returned {status}, expected {expected}.")
        return body, location

    # All write and ownership changes stay in one disposable, otherwise unused theme.
    with tempfile.TemporaryDirectory(prefix="fixture-templates-", dir=site / "templates") as folder:
        theme = Path(folder)
        theme.chmod(0o755)
        remote = "/var/www/html/templates/" + theme.name
        root_file = theme / "fixture-root.html"
        root_file.write_bytes(b"Root fixture\n")
        root_file.chmod(0o644)
        browse = start + "&" + urlencode({"template_folder": theme.name})
        status, page, _ = request(browse)
        require(status == 200 and root_file.name in page, "A theme without a media directory did not load.")
        media = theme / "media"
        media.mkdir()
        media.chmod(0o755)
        target = media / "fixture-detail.html"
        original = '\n  <section title="Küste">A &amp; B</section>\n\\gallery\\path  \n'
        draft = '\n\t<article title="Größe">A &amp; B</article>\n\\gallery\\new  \n\n'

        def encoded(text):
            return text.replace("\n", "\r\n").encode("utf-8-sig")

        target.write_bytes(encoded(original))
        target.chmod(0o644)
        for name, data in (("binary.html", b"a\x00b"), ("encoding.html", b"\xff"),
                           ("mixed.html", b"a\r\nb\nc")):
            (theme / name).write_bytes(data)
            (theme / name).chmod(0o644)
        selection = {"template_folder": theme.name, "template_file_name": "media/" + target.name, "q": "detail"}

        def load(**overrides):
            return request(route + "?" + urlencode({"action": "loadtemplate"} | selection | overrides))

        def snapshot():
            return {str(path.relative_to(theme)): (path.read_bytes(), path.stat().st_mode & 0o777)
                    for path in theme.rglob("*") if path.is_file()}

        try:
            if not read_only:
                execute(["docker", "exec", web, "chown", "-R", "33:33", remote])
            before = snapshot()
            status, filtered, _ = request(browse + "&q=detail")
            require(status == 200 and target.name in filtered and root_file.name not in filtered,
                    "Filename filtering did not isolate a media template.")
            status, empty, _ = request(browse + "&q=absent-fixture-name")
            require(status == 200 and target.name not in empty and root_file.name not in empty,
                    "A filter without matches still listed template files.")
            require(load(template_folder="absent-theme")[0] == 404 and load(template_file_name="absent.html")[0] == 404,
                    "Missing template selection silently fell back to a different file.")
            for name in ("binary.html", "encoding.html", "mixed.html"):
                require(load(template_file_name=name)[0] == 422, f"Unsupported template was editable: {name}")
            status, editor, _ = load()
            require(status == 200 and original in source_fields(editor) and '<section title="Küste">' not in editor,
                    "The template source lost leading whitespace, literal markup or character encoding.")
            legacy, _ = post("loadtemplate", selection)
            require(original in source_fields(legacy), "The original POST selection no longer opens a media template.")
            revision = FormValue("revision", editor).value
            values = selection | {"revision": revision or "", "content": draft.replace("\n", "\r\n")}
            require(request(route + "?action=savetemplate")[0] == 405
                    and request(route, values | {"action": "previewtemplate"})[0] == 403,
                    "Template writes accepted GET or a preview without a request token.")
            if read_only:
                require('value="previewtemplate"' not in editor, "Read-only templates offered a write action.")
                post("previewtemplate", values, 403)
                require(snapshot() == before, "The read-only template check changed files.")
                print("ACP template catalogue, source, filtering and read-only handling passed.")
                return

            require(revision and 'enctype="multipart/form-data"' in editor and FormValue("__csrf", editor).value, "The editable template omitted its revision or token.")
            post("previewtemplate", values | {"content": " \n\t "}, 422)
            unchanged, _ = post("previewtemplate", values | {"content": original})
            require('name="confirm"' not in unchanged, "An unchanged template offered a write.")
            review, _ = post("previewtemplate", values)
            proof = FormValue("proof", review).value
            require(proof and "First difference on line 2" in review
                    and 'data-template-difference="2"' in review and 'admin/fourcms-admin-templates.js' in review
                    and source_fields(review) == [original, draft] and 'name="confirm"' in review
                    and '<article title="Größe">' not in review,
                    "The template review lost the literal draft or confirmation.")
            reviewed = values | {"proof": proof}
            edit, _ = post("edittemplate", reviewed)
            require(draft in source_fields(edit), "Returning from review lost the template draft.")
            review, _ = post("previewtemplate", values)
            reviewed["proof"] = FormValue("proof", review).value
            post("savetemplate", reviewed, 422)
            confirmed = reviewed | {"confirm": "1"}
            post("savetemplate", confirmed | {"content": "Different proposal"}, 409)
            require(snapshot() == before, "Review or rejected template requests modified files.")

            # A removed set must preserve the draft and link back to a usable catalogue.
            missing, _ = post("previewtemplate", values | {"template_folder": "removed-set"}, 404)
            require(draft in source_fields(missing) and 'template_folder=&amp;' not in missing
                    and 'href="templates.php?action=modifytemplates&amp;q=detail' in missing,
                    "A removed template set lost the draft or offered an unusable return link.")

            # Change the fixture between review and confirmation, as a second editor might.
            review, _ = post("previewtemplate", values)
            confirmed["proof"] = FormValue("proof", review).value
            execute(["docker", "exec", "-i", "--user", "33:33", web, "tee", remote + "/media/" + target.name],
                    "\ufeff\r\nConcurrent change\r\n")
            concurrent = snapshot()
            stale, _ = post("savetemplate", confirmed, 409)
            require(draft in source_fields(stale) and snapshot() == concurrent,
                    "A stale template save lost the draft or replaced the concurrent edit.")
            values["revision"] = FormValue("revision", load()[1]).value
            review, _ = post("previewtemplate", values)
            confirmed.update(revision=values["revision"], proof=FormValue("proof", review).value)
            _, location = post("savetemplate", confirmed, (302, 303))
            redirect = urlsplit(location)
            params = parse_qs(redirect.query)
            require(redirect.path == route and params.get("action") == ["loadtemplate"]
                    and all(params.get(key) == [selection[key]] for key in ("template_folder", "template_file_name")),
                    "Saving a template did not return to the same file.")
            before[selection["template_file_name"]] = (encoded(draft), 0o644)
            require(snapshot() == before and (target.stat().st_uid, target.stat().st_gid) == (33, 33)
                    and draft in source_fields(load()[1]),
                    "Saving changed other files, left temporary files or lost bytes, mode or line endings.")
        finally:
            if not read_only:
                execute(["docker", "exec", web, "chown", "-hR", f"{os.getuid()}:{os.getgid()}", remote])
    print("ACP template review, conflict retention, confirmed save and exact file round trip passed.")


def check_admin_stats(request, query):
    route = "/admin/stats.php"
    start = route + "?action=resetstats"
    status, guest, _ = request(start, jar="/tmp/stats-guest.cookies")
    require(status == 200 and 'name="loginusername"' in guest and 'name="cat_hits"' not in guest,
            "Statistics were available before administrator sign-in.")

    def snapshot():
        return query("SELECT cat_id,cat_hits FROM fixture_categories ORDER BY cat_id; "
                     "SELECT image_id,cat_id,image_active,image_hits,image_downloads,image_rating,image_votes "
                     "FROM fixture_images ORDER BY image_id;")

    def post(action, values, expected=200):
        status, body, location = request(route, {"action": action, "__csrf": token} | values, header="location")
        require(status in expected if isinstance(expected, tuple) else status == expected,
                f"Statistics {action} returned {status}, expected {expected}.")
        if status in (302, 303):
            require(location == "http://4cms.localhost:8411" + start, "Statistics redirected outside the overview.")
        return body

    def preview(values):
        prior = snapshot()
        body = post("previewstats", values)
        nonce = FormValue("nonce", body).value
        counts = ["2", "3"] if values["cat_id"] == "0" else ["1", "2"]
        require(re.findall(r'<dd\b[^>]*>\s*(\d+)\s*</dd>', body)[:2] == counts,
                "Statistics review omitted inactive images or counted the wrong category scope.")
        require(nonce and FormValue("__csrf", body).value and 'name="confirm"' in body
                and snapshot() == prior, "Statistics preview wrote data or omitted the confirmation controls.")
        return {"nonce": nonce, "confirm": "1"}

    # The dashboard fixtures are reused later. Swap in empty tables in this disposable
    # database so even the all-gallery and storage engine checks leave their rows intact.
    # Incoming tag foreign keys continue pointing to the saved InnoDB image table.
    query("RENAME TABLE fixture_categories TO stats_prior_categories, fixture_images TO stats_prior_images;")
    try:
        query("""
            CREATE TABLE fixture_categories LIKE stats_prior_categories;
            CREATE TABLE fixture_images LIKE stats_prior_images;
            INSERT INTO fixture_categories (cat_id,cat_parent_id,cat_name,cat_description,cat_hits) VALUES
                (31,0,'Stats & parent','',14),(32,31,'Stats child','',15);
            INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,
                image_active,image_hits,image_downloads,image_rating,image_votes) VALUES
                (41,31,'First','','',1,16,4,3.00,3),(42,31,'Inactive','','',0,17,5,1.00,1),
                (43,32,'Nested','','',1,18,6,4.00,2);
        """)
        status, form, _ = request(start)
        token = FormValue("__csrf", form).value
        require(status == 200 and token and "Stats &amp; parent" in form and "Stats child" in form
                and all(f'name="{key}"' in form for key in
                        ("cat_id", "cat_hits", "image_hits", "image_downloads", "image_rating", "image_votes")),
                "The statistics form omitted a category, counter or request token.")
        values = {"cat_id": "31", "cat_hits": "0", "image_hits": "7", "image_downloads": "",
                  "image_rating": "2,75", "image_votes": "8"}
        original = snapshot()
        require(request(route + "?action=updatestats")[0] == 405
                and request(route, values | {"action": "previewstats"})[0] == 403,
                "Statistics accepted GET for writes or preview without CSRF.")
        post("previewstats", {"cat_id": "31"}, 422)
        for invalid in ({"image_votes": "4294967296"}, {"image_hits": "-1"},
                        {"image_rating": "5.01"}, {"image_rating": "2.755"}, {"cat_id": ""}):
            post("previewstats", values | invalid, 422)
        post("updatestats", values | {"confirm": "1"}, 409)
        review = preview(values)
        edit = post("editstats", {"nonce": review["nonce"]})
        require(FormValue("cat_hits", edit).value == "0" and FormValue("image_hits", edit).value == "7"
                and FormValue("image_rating", edit).value in ("2,75", "2.75"),
                "Editing the statistics review lost the proposed values.")
        unconfirmed = post("updatestats", {"nonce": preview(values)["nonce"]}, 422)
        require('id="stats-confirm-error"' in unconfirmed, "The backup confirmation error was not linked.")
        require(request(route, preview(values) | {"action": "updatestats"})[0] == 403
                and snapshot() == original, "Unconfirmed or unprotected statistics requests changed counters.")

        unchanged = post("previewstats", {"cat_id": "32", "image_hits": "18"})
        require("No changes are needed" in unchanged and 'name="confirm"' not in unchanged
                and 'value="updatestats"' not in unchanged, "An unchanged preview offered a write.")
        moved = preview(values)
        query("UPDATE fixture_images SET cat_id=32 WHERE image_id=42;")
        post("updatestats", moved, 409)
        query("UPDATE fixture_images SET cat_id=31 WHERE image_id=42;")
        require(snapshot() == original, "A changed category membership was not respected.")
        stale = preview(values)
        query("UPDATE fixture_images SET image_hits=19 WHERE image_id=42;")
        concurrent = snapshot()
        post("updatestats", stale, 409)
        require(snapshot() == concurrent, "Stale statistics confirmation overwrote a newer counter.")
        review = preview(values)
        post("updatestats", review, (302, 303))
        require("Statistics updated." in request(start)[1], "Missing statistics completion notice.")
        changed = snapshot()
        require(changed.splitlines() == ["31\t0", "32\t15", "41\t31\t1\t7\t4\t2.75\t8",
                                        "42\t31\t0\t7\t5\t2.75\t8", "43\t32\t1\t18\t6\t4.00\t2"],
                "Exact statistics scope lost inactive images, changed a blank field or included descendants.")
        # Recreate the exact reviewed state. A stale-data check alone must not pass this replay test.
        query("UPDATE fixture_categories SET cat_hits=14 WHERE cat_id=31; "
              "UPDATE fixture_images SET image_hits=16,image_rating=3,image_votes=3 WHERE image_id=41; "
              "UPDATE fixture_images SET image_hits=19,image_rating=1,image_votes=1 WHERE image_id=42;")
        require(snapshot() == concurrent, "Could not reconstruct the reviewed statistics state.")
        post("updatestats", review, 409)
        require(snapshot() == concurrent, "Replayed statistics confirmation changed counters.")

        for engine, image_engine in (("InnoDB", "InnoDB"), ("MyISAM", "MyISAM"), ("InnoDB", "MyISAM")):
            query(f"ALTER TABLE fixture_categories ENGINE={engine}; ALTER TABLE fixture_images ENGINE={image_engine};")
            prior = snapshot()
            review = preview({"cat_id": "0", "cat_hits": "36", "image_hits": "37"})
            query("DELIMITER //\nCREATE TRIGGER reject_stats BEFORE UPDATE ON fixture_images FOR EACH ROW BEGIN\n"
                  " IF OLD.image_id=42 AND NEW.image_hits=37 THEN SIGNAL SQLSTATE '45000' "
                  "SET MESSAGE_TEXT='stats fixture'; END IF;\nEND//\nDELIMITER ;")
            failure = post("updatestats", review, 503)
            require("The change could not be completed." in failure,
                    f"{engine}/{image_engine} did not verify recovery after the induced failure.")
            require(snapshot() == prior, f"{engine}/{image_engine} retained a partial statistics write.")
            query("DROP TRIGGER reject_stats;")
            count = "4294967295" if engine == "InnoDB" else "0"
            review = preview({"cat_id": "0", "cat_hits": count, "image_downloads": count})
            post("updatestats", review, (302, 303))
            require(query(f"SELECT COUNT(*) FROM fixture_categories WHERE cat_hits={count}; "
                          f"SELECT COUNT(*) FROM fixture_images WHERE image_downloads={count};") == "2\n3",
                    f"{engine} failed to update statistics across the entire gallery.")

        # A nontransactional rollback can itself fail. The administrator must
        # see the uncertain outcome, and later recoverable rows must still be restored.
        query("ALTER TABLE fixture_categories ENGINE=MyISAM; "
              "UPDATE fixture_images SET image_hits=41+image_id;")
        review = preview({"cat_id": "0", "cat_hits": "55", "image_hits": "56"})
        query("DELIMITER //\nCREATE TRIGGER interrupt_stats BEFORE UPDATE ON fixture_images FOR EACH ROW BEGIN\n"
              " IF (OLD.image_id=43 AND NEW.image_hits=56) OR (OLD.image_id=41 AND OLD.image_hits=56) "
              "THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture recovery failure'; END IF;\nEND//\nDELIMITER ;")
        uncertain = post("updatestats", review, 503)
        require("The result could not be verified." in uncertain
                and query("SELECT image_hits FROM fixture_images ORDER BY image_id;") == "56\n83\n84",
                "An incomplete MyISAM recovery was hidden or stopped recovery of later rows.")
        query("DROP TRIGGER interrupt_stats;")
    finally:
        query("DROP TABLE IF EXISTS fixture_categories,fixture_images; "
              "RENAME TABLE stats_prior_categories TO fixture_categories, stats_prior_images TO fixture_images;")
    print("ACP statistics preview, exact and global scopes, stale confirmation, InnoDB and MyISAM recovery passed.")


def check_rss_subscription(request, query):
    query("""
        INSERT INTO fixture_categories (cat_id,cat_name,cat_description,auth_viewcat,auth_viewimage,
            auth_readcomment,auth_postcomment) VALUES (42711,'RSS fixture','',0,0,0,0);
        INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,
            image_media_file,image_active,image_allow_comments)
            VALUES (42712,42711,'RSS media fixture','','','fixture.jpg',1,1);
        INSERT INTO fixture_comments (image_id,user_id,user_name,comment_headline,comment_text,comment_date)
            VALUES (42712,-1,'Feed guest','RSS comment fixture','Synthetic comment',1700000000);
    """)
    cases = (
        ("/index.php?l=deutsch", "/rss.php?action=images&l=deutsch",
         "Neue Bilder abonnieren", "Feed-Adresse kopieren", "RSS media fixture"),
        ("/categories.php?cat_id=42711&l=english", "/rss.php?action=images&cat_id=42711",
         "Subscribe to new images in this album", "Copy feed address", "RSS media fixture"),
        ("/details.php?image_id=42712&l=spanish", "/rss.php?action=comments&image_id=42712&l=spanish",
         "Suscribirse a los comentarios de esta imagen", "Copiar dirección del feed", "RSS comment fixture"),
    )
    for route, feed, label, copy_label, entry in cases:
        status, page, _ = request(route, jar="/tmp/rss-subscription-guest.cookies")
        group = re.search(r'data-gallery-feed>.*?</button>', page, re.S)
        require(status == 200 and group and f'>{label}</a>' in group[0]
                and f'data-gallery-feed-copy hidden>{copy_label}</button>' in group[0]
                and 'role="status" aria-atomic="true" data-gallery-feed-copied=' in page,
                f"The caption or progressively enhanced copy action is missing on {route}.")
        linked = re.search(r'<a href="([^"]*)"[^>]*type="application/rss\+xml"', group[0])
        advertised = re.search(r'<link rel="alternate" type="application/rss\+xml"[^>]*href="([^"]*)"', page)
        expected = "http://4cms.localhost:8411" + feed
        require(linked and advertised and html.unescape(linked[1]) == html.unescape(advertised[1]) == expected,
                f"RSS URLs changed or no longer match on {route}.")
        status, xml, content_type = request(feed, jar="/tmp/rss-subscription-guest.cookies", header="content-type")
        require(status == 200 and content_type.lower().startswith("application/rss+xml")
                and entry in [item.findtext("title") for item in ElementTree.fromstring(xml).findall("./channel/item")],
                f"Legacy RSS address missed its expected entry for {route}.")
    status, page, _ = request("/search.php?l=english", jar="/tmp/rss-subscription-guest.cookies")
    require(status == 200 and "data-gallery-feed-copy" not in page,
            "The footer offered to copy a feed on a page without RSS.")
    # Polling must not look like new content, and readers need the channel identity.
    query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,"
          "image_media_file,image_active,image_allow_comments) "
          "VALUES (42713,42711,'RSS empty fixture','','','fixture.jpg',1,1);")
    expected_languages = {"deutsch": "de", "english": "en", "spanish": "es"}
    site_language = query("SELECT setting_value FROM fixture_settings WHERE setting_name='language_dir';")
    require(site_language in expected_languages, "The fixture has no supported default language.")
    feeds = []
    for case in cases:
        feed = case[1]
        language = expected_languages[feed.split("l=")[1]] if "l=" in feed else expected_languages[site_language]
        feeds.append((feed, language))
    feeds.append(("/rss.php", expected_languages[site_language]))
    feeds.append(("/rss.php?action=comments&image_id=42713&l=deutsch", "de"))
    channel_ns = "{http://www.w3.org/2005/Atom}link"
    for feed, language in feeds:
        status, first, _ = request(feed, jar="/tmp/rss-subscription-guest.cookies")
        second = request(feed, jar="/tmp/rss-subscription-guest.cookies")[1]
        channel = ElementTree.fromstring(first).find("channel")
        self_link = channel.find(channel_ns)
        pub = channel.findtext("pubDate")
        require(status == 200 and first == second,
                f"Repeated polling changed the feed document for {feed}.")
        require(channel.findtext("language") == language,
                f"The channel language is missing or wrong for {feed}.")
        require(self_link is not None and self_link.get("rel") == "self"
                and self_link.get("type") == "application/rss+xml"
                and self_link.get("href") == "http://4cms.localhost:8411" + feed,
                f"The channel self link is missing or wrong for {feed}.")
        if feed == "/rss.php?action=comments&image_id=42713&l=deutsch":
            require(channel.findall("item") == [] and pub is None,
                    "The empty comment feed still published a build timestamp.")
        else:
            require(pub is not None and pub == channel.find("item/pubDate").text,
                    f"The channel date is not the newest entry date for {feed}.")
    print("Stable channel date, language, self link and repeated polling passed.")
    print("Localized RSS captions, legacy URLs, auto-discovery and feed contents passed.")


def check_comment_composer(request, query, admin_password, web):
    query("""
        UPDATE fixture_settings SET setting_value='1' WHERE setting_name='bb_comments';
        INSERT INTO fixture_categories (cat_id,cat_name,cat_description,auth_viewcat,auth_viewimage,
            auth_readcomment,auth_postcomment) VALUES (42611,'Preview fixture','',0,0,0,0);
        INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,
            image_media_file,image_active,image_allow_comments)
            VALUES (42612,42611,'Composer fixture','','','fixture.jpg',1,1),
                   (42613,42611,'Guest challenge fixture','','','fixture.jpg',1,1);
    """)
    route = "/details.php?image_id=42612&from_rank=rating"
    jar = "/tmp/gallery-comment-composer.cookies"
    status, page, _ = request(route, jar=jar)
    group = '<details class="fourcms-detail-comment-form" id="fourcms-write-comment"'
    form = re.search(r'<form class="fourcms-gallery-comment-form"[^>]*>.*?</form>', page, re.S)
    require(status == 200 and group + '>' in page and form and "data-comment-toolbar hidden" in form[0]
            and 'name="preview_comment" value="1" formnovalidate' in form[0] and 'from_rank=rating' in form[0],
            "The composer did not start collapsed or lost its formatting, preview or return route.")
    draft = 'Grüße [b]Nord[/b], [i]Licht[/i] und [url=https://example.invalid/]Wasser[/url].'
    values = {"action": "postcomment", "id": "42612", "preview_comment": "1",
              "user_name": "Composer fixture", "comment_headline": "Studio {image_id}",
              "comment_text": draft, "__csrf": FormValue("__csrf", form[0]).value}
    require(request(route, values | {"__csrf": "invalid"}, jar=jar)[0] == 403,
            "The preview action did not require the existing comment token.")
    status, page, _ = request(route, values, jar=jar)
    preview = re.search(r'<div class="fourcms-comment-body fourcms-comment-preview-text">(.*?)</div>', page, re.S)
    formatted = '<b>Nord</b>, <i>Licht</i> und <a href="https://example.invalid/" target="_blank" rel="nofollow">Wasser</a>.'
    preview_formatted = formatted.replace('rel="nofollow"', 'rel="noopener noreferrer nofollow"')
    retained = re.search(r'<textarea[^>]+name="comment_text"[^>]*>(.*?)</textarea>', page, re.S)
    require(status == 200 and group + ' open>' in page and preview and preview_formatted in preview[1]
            and 'srcdoc=' not in page and retained and html.unescape(retained[1]) == draft
            and 'value="Studio &#123;image_id&#125;"' in page,
            "Preview rendering, inline markup, inherited formatting or draft retention failed.")
    literal_draft = "  &copy; und &#169; {image_id}  "
    status, page, _ = request(route, values | {"comment_text": literal_draft}, jar=jar)
    retained = re.search(r'<textarea[^>]+name="comment_text"[^>]*>(.*?)</textarea>', page, re.S)
    require(status == 200 and retained and html.unescape(retained[1]) == literal_draft,
            "The preview normalized whitespace or decoded literal entities in the editable draft.")
    status, page, _ = request(route, values | {"comment_text[]": "invalid", "comment_text": ""}, jar=jar)
    require(status == 200 and group + ' open>' in page and 'id="fourcms-gallery-comment-text-error"' in page
            and 'id="fourcms-comment-preview"' not in page, "The empty preview lost its field error or displayed a preview.")
    query("UPDATE fixture_categories SET auth_postcomment=9 WHERE cat_id=42611;")
    status, page, _ = request(route, values, jar=jar)
    require(status == 200 and "Comment deactivated!" in page and group not in page and 'id="fourcms-comment-preview"' not in page,
            "The preview ignored a change to the posting permission.")
    query("UPDATE fixture_categories SET auth_postcomment=0 WHERE cat_id=42611;")
    query("UPDATE fixture_settings SET setting_value='0' WHERE setting_name='bb_comments';")
    status, page, _ = request(route, values, jar=jar)
    preview = re.search(r'<div class="fourcms-comment-body fourcms-comment-preview-text">(.*?)</div>', page, re.S)
    require(status == 200 and "data-comment-toolbar" not in page and preview and "[b]Nord[/b]" in preview[1],
            "Preview or toolbar ignored the gallery BBCode setting.")
    query("UPDATE fixture_settings SET setting_value='1' WHERE setting_name='html_comments';")
    media_draft = '<strong class="draft-marker">Preview formatting</strong><img src="https://example.invalid/photo.png">'
    status, page, _ = request(route, values | {"comment_text": media_draft}, jar=jar)
    preview = re.search(r'<div class="fourcms-comment-body fourcms-comment-preview-text">(.*?)</div>', page, re.S)
    require(status == 200 and preview and preview[1] == '<strong>Preview formatting</strong>',
            "The inline preview did not keep basic formatting while dropping media and draft attributes.")
    status, page, _ = request(route, values | {
        "comment_text": '<p><img src="https://example.invalid/photo.png"></p>',
    }, jar=jar)
    require(status == 200 and 'fourcms-comment-preview-text">The draft has no text to preview.</div>' in page,
            "An image-only draft produced an empty preview.")
    query("UPDATE fixture_settings SET setting_value='0' WHERE setting_name='html_comments';")
    query("UPDATE fixture_settings SET setting_value='1' WHERE setting_name='bb_comments';")
    require(query("SELECT COUNT(*) FROM fixture_comments WHERE image_id=42612;") == "0",
            "Preview requests inserted a comment.")
    jar = "/tmp/gallery-comment-composer-author.cookies"
    status, login, _ = request("/login.php", jar=jar)
    require(status == 200 and FormValue("__csrf", login).value, "Gallery sign-in was unavailable.")
    require(request("/login.php", {
        "user_name": "fixtureadmin", "user_password": admin_password, "__csrf": FormValue("__csrf", login).value,
    }, jar=jar)[0] == 302, "Gallery sign-in failed.")
    status, composer, _ = request(route, jar=jar)
    form = re.search(r'<form class="fourcms-gallery-comment-form"[^>]*>.*?</form>', composer, re.S)
    require(status == 200 and form and 'name="guest_comment_check"' not in form[0]
            and 'data-gallery-captcha-refresh' in form[0],
            "The guest-only change altered the signed-in composer.")
    posted = {key: value for key, value in values.items() if key != "preview_comment"}
    posted.update(user_name="fixtureadmin", __csrf=FormValue("__csrf", form[0]).value)
    status, posted_page, _ = request(route, posted, jar=jar)
    messages = re.findall(r'role="alert">(.*?)</div>', posted_page, re.S)
    diagnostics = re.findall(r'(?:Warning|Fatal error|Notice)</b>:[^<]*', posted_page)
    require(status == 302, f"The published comment returned {status}. {messages!r} {diagnostics!r}")
    require(query("SELECT HEX(comment_text) FROM fixture_comments WHERE image_id=42612;")
            == draft.encode().hex().upper(), "Publishing stored a different draft.")
    status, page, _ = request(route, jar=jar)
    require(status == 200 and formatted in page and 'id="fourcms-comment-preview"' not in page and group + '>' in page,
            "The published comment differs from its preview or left the composer open.")
    print("Comment disclosure, inline preview, retained draft, permissions, and published rendering passed.")

    route = "/details.php?image_id=42613"
    jar = "/tmp/gallery-guest-comment-check.cookies"

    def challenge(page):
        prompt = re.search(r'<label for="fourcms-guest-comment-answer">What is (\d+) plus (\d+)\?</label>', page)
        nonce = FormValue("guest_comment_check", page).value
        require(prompt and re.fullmatch(r"[a-f0-9]{32}", nonce or "") and 'id="captcha_image"' not in page,
                "The guest composer did not show a readable, session-bound question.")
        return nonce, str(int(prompt[1]) + int(prompt[2]))

    status, page, _ = request(route, jar=jar)
    nonce, answer = challenge(page)
    guest = {"action": "postcomment", "id": "42613", "user_name": "Guest challenge fixture",
             "comment_headline": "Guest draft", "comment_text": "  A guest &copy; draft.  ",
             "__csrf": FormValue("__csrf", page).value, "guest_comment_check": nonce}
    status, preview_page, _ = request(route, guest | {"preview_comment": "1"}, jar=jar)
    require(status == 200 and 'id="fourcms-comment-preview"' in preview_page and challenge(preview_page)[0] == nonce,
            "Preview required an answer or consumed the question.")

    # Advance only the disposable fixture challenge's deadline. No application test switch or delay.
    cookies = execute(["docker", "exec", web, "cat", jar]).splitlines()
    session_ids = [line.split("\t")[-1] for line in cookies if "\tsessionid\t" in line]
    require(len(session_ids) == 1 and re.fullmatch(r"[a-zA-Z0-9,-]+", session_ids[0]),
            "The disposable guest session was unavailable.")
    execute(["docker", "exec", "-u", "www-data", web, "php", "-r",
             'session_id($argv[1]); session_start();'
             'foreach ($_SESSION as &$namespace) {'
             'if (is_array($namespace) && isset($namespace["fourcms_guest_comment_checks"][42613])) {'
             '$namespace["fourcms_guest_comment_checks"][42613]["expires"] = time() - 1;'
             'session_write_close(); exit; }} exit(1);', session_ids[0]])
    status, expired, _ = request(route, guest | {"guest_comment_answer": answer}, jar=jar)
    renewed, answer = challenge(expired)
    retained = re.search(r'<textarea[^>]+name="comment_text"[^>]*>(.*?)</textarea>', expired, re.S)
    require(status == 200 and renewed != nonce and 'The verification question expired.' in expired and retained
            and html.unescape(retained[1]) == guest["comment_text"]
            and 'href="#fourcms-guest-comment-answer"' in expired,
            "Expiry did not offer a fresh question with the exact draft and an accessible error.")
    status, incorrect, _ = request(route, guest | {
        "guest_comment_check": renewed, "guest_comment_answer": "0",
    }, jar=jar)
    retry, correct = challenge(incorrect)
    require(status == 200 and retry != renewed and 'The answer was incorrect.' in incorrect
            and query("SELECT COUNT(*) FROM fixture_comments WHERE image_id=42613;") == "0",
            "A wrong answer did not renew the question or unexpectedly saved a comment.")
    status, replay, _ = request(route, guest | {
        "guest_comment_check": renewed, "guest_comment_answer": answer,
    }, jar=jar)
    require(status == 200 and 'The verification question expired.' in replay and challenge(replay)[0] == retry,
            "Replay of the old question was accepted or invalidated the active question.")
    status, _, receipt = request(route, guest | {
        "guest_comment_check": retry, "guest_comment_answer": correct,
    }, jar=jar, header="location")
    require(status == 302 and "posted_comment=" in receipt and
            query("SELECT comment_text FROM fixture_comments WHERE image_id=42613;") == guest["comment_text"].strip(),
            "A correct retry did not publish the guest draft.")
    print("Guest text question, unchecked preview, expiry, retry and replay checks passed.")



def check_image_approval_context(request, query, site):
    demo_jpeg = (Path(__file__).parent / "demo-gallery/playback/wide.jpg").read_bytes()
    creator = b"Isolated photo team"
    iptc = b"\x1c\x02\x50" + len(creator).to_bytes(2, "big") + creator
    credited_jpeg = demo_jpeg[:2] + b"\xff\xed" + (len(iptc) + 2).to_bytes(2, "big") + iptc + demo_jpeg[2:]
    pending = site / "data/tmp_media"
    (pending / "visibility-fixture.jpg").write_bytes(credited_jpeg)
    (pending / "no-credit-fixture.jpg").write_bytes(demo_jpeg)
    approved = hashlib.sha256(b'{"byline":"Isolated photo team"}').hexdigest()
    query("""
        INSERT INTO fixture_categories (cat_id,cat_name,cat_description,cat_parent_id,auth_viewcat,auth_viewimage)
        VALUES (42511,'Public destination','',0,0,0),(42512,'Restricted parent','',0,9,0),
               (42513,'Nested destination','',42512,0,0),(42514,'Members destination','',0,0,2),
               (42515,'Group destination','',0,3,2);
    """)
    cases = (
        (42521, 42511, "visibility-fixture.jpg", None, "Public", "Suggestion available"),
        (42522, 42513, "visibility-fixture.jpg", approved, "Administrators only", "Confirmed"),
        (42523, 42514, "visibility-fixture.jpg", "a" * 64, "Registered users", "File details changed"),
        (42524, 42515, "no-credit-fixture.jpg", None, "Users with matching group permissions", "No readable credit"),
        (42525, 42511, "https://fixture.invalid/photo.jpg", None, "Public", "File reference · cannot check"),
        (42526, 42516, "missing-credit-fixture.jpg", None, "Visibility could not be determined", "Source file unavailable"),
    )
    for image_id, cat_id, name, proof, *_ in cases:
        digest_sql = "NULL" if proof is None else "'" + proof + "'"
        query("INSERT INTO fixture_images_temp (image_id,cat_id,image_name,image_description,image_keywords,"
              f"image_media_file,fourcms_credit) VALUES ({image_id},{cat_id},'Approval {image_id}','','','{name}',{digest_sql});")
    before = query("SELECT image_id,cat_id,fourcms_credit FROM fixture_images_temp ORDER BY image_id;")
    status, page, _ = request("/admin/validateimages.php?limitnumber=100")
    require(status == 200 and creator.decode() not in page, "The review queue exposed embedded credit values.")
    for image_id, _, _, _, audience, credit in cases:
        info_id = f"queue-image-{image_id}-approval"
        description = re.search(rf'<dl class="fourcms-queue-approval" id="{info_id}">(.*?)</dl>', page, re.S)
        require(description and f"<dd>{audience}</dd>" in description[1] and f"<dd>{credit}</dd>" in description[1]
                and re.search(rf'name="image_list\[{image_id}\]"[^>]+aria-describedby="{info_id}(?:[^"]*)"', page),
                f"Incorrect approval context or accessible description for image {image_id}.")
    require(query("SELECT image_id,cat_id,fourcms_credit FROM fixture_images_temp ORDER BY image_id;") == before
            and (pending / "visibility-fixture.jpg").read_bytes() == credited_jpeg,
            "The review queue changed its pending rows or source.")
    print("Queue audience, inherited album rights, image rights, and read-only IPTC statuses passed.")


def check_image_review(request, query, site, read_only):
    queue = "/admin/validateimages.php"
    pending_media = site / "data/tmp_media"
    pending_thumbs = site / "data/tmp_thumbnails"
    gallery = site / "data/media/9"
    thumbnails = site / "data/thumbnails/9"
    for path in (pending_media, pending_thumbs, gallery, thumbnails):
        path.mkdir(exist_ok=True)
        path.chmod(0o777)
    png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLttAAAAABJRU5ErkJggg==")
    for name in ("approve.png", "reject.png", "shared.png", "collision.png", "compensate.png"):
        (pending_media / name).write_bytes(png)
    (pending_thumbs / "approve_thumb.png").write_bytes(png)
    (gallery / "collision.png").write_bytes(b"existing file")

    query("""
        INSERT INTO fixture_images_temp (image_id, cat_id, image_name, image_description, image_keywords,
            user_id, image_date, image_media_file, image_thumb_file) VALUES
            (711, 9, 'Queue alpha', 'Description', 'reviewfixture', 1, 1000000000, 'approve.png', 'approve_thumb.png'),
            (712, 9, 'Queue beta', '', '', 1, 1000000001, 'reject.png', ''),
            (713, 9, 'Queue gamma', '', '', 1, 1000000002, 'shared.png', ''),
            (714, 9, 'Queue missing', '', '', 1, 1000000003, 'missing.png', ''),
            (715, 9, 'Queue remote', '', '', 1, 1000000004, 'https://fixture.invalid/photo.png', ''),
            (716, 9, 'Queue shared', '', '', 1, 1000000005, 'shared.png', ''),
            (717, 9, 'Queue collision', '', '', 1, 1000000006, 'collision.png', ''),
            (718, 9, 'Queue compensate', '', '', 1, 1000000007, 'compensate.png', ''),
            (719, 9, 'Queue inactive', '', '', 1, 1000000008, 'https://fixture.invalid/inactive.png', '');
    """)

    status, page, _ = request(queue + "?cat_id=9&orderby=i.image_name&direction=DESC&limitnumber=2")
    require(status == 200 and 'class="fourcms-image-queue"' in page and 'rel="next"' in page
            and "Queue shared" in page and "Queue remote" in page and "Queue alpha" not in page,
            "The review queue ignored its category, sort or page size.")
    require('name="image_list[715]"' in page and 'href="https://fixture.invalid/photo.png"' in page
            and 'src="https://fixture.invalid/photo.png"' not in page,
            "The review queue did not require a separate action to open a remote image.")
    status, page, _ = request(queue + "?cat_id=9&orderby=i.image_name&direction=DESC&limitnumber=2&page=2")
    require(status == 200 and 'rel="prev"' in page and "Queue missing" in page and "Queue shared" not in page,
            "The review queue did not advance to the next page.")
    queue_filter = re.search(r'<ul class="fourcms-admin-active-filters"[^>]*>\s*<li><a href="([^"]+)"', page)
    require(queue_filter and 'id="image-review-results" tabindex="-1"' in page
            and 'action="validateimages.php#image-review-results"' in page
            and re.search(r'rel="prev"[^>]+href="[^"]*page=1#image-review-results"', page),
            "The queue filter and pagination did not share the result focus target.")
    clear_queue = urlsplit(urljoin(queue, html.unescape(queue_filter[1])))
    require(parse_qs(clear_queue.query) == {
                'action': ['validateimages'], 'cat_id': ['0'], 'orderby': ['i.image_name'],
                'direction': ['DESC'], 'limitnumber': ['2'], 'page': ['1'],
            } and clear_queue.fragment == 'image-review-results'
            and 'class="fourcms-admin-active-filters"' not in request(clear_queue.path + '?' + clear_queue.query)[1],
            "Clearing the queue category changed sort or size, or retained the category filter.")
    status, empty, _ = request(queue + "?cat_id=1234")
    require(status == 200 and empty.count("No pending images match this selection.") == 1
            and 'id="image-review-results" tabindex="-1"' in empty
            and '· #1234' in empty and 'class="fourcms-admin-active-filters"' in empty,
            "The review queue did not show a filtered empty state.")
    query("UPDATE fixture_images_temp SET cat_id=1234,image_thumb_file='missing.png' WHERE image_id=714;")
    try:
        _, blocked, _ = request(queue + "?cat_id=1234")
        require('aria-describedby="queue-image-714-approval queue-image-714-issues"' in blocked
                and 'The album is missing.' in blocked and 'The media file is missing' in blocked
                and 'The preview file is missing' in blocked
                and '<option value="1" disabled>Approve</option>' in blocked
                and '<option value="0">Reject and remove files</option>' in blocked
                and 'action=editimage&amp;image_id=714' in blocked,
                "The blocked row did not explain every blocker or retain the repair and rejection actions.")
    finally:
        query("UPDATE fixture_images_temp SET cat_id=9,image_thumb_file='' WHERE image_id=714;")
    _, eligible, _ = request(queue + "?cat_id=9&orderby=i.image_date&direction=DESC&limitnumber=1")
    require('<option value="1">Approve</option>' in eligible and '-issues"' not in eligible,
            "A row with complete staged media lost its approval action.")
    require(request(queue + "?action=saveimages")[0] == 405 and request(queue, {"action": "saveimages"})[0] == 403,
            "The review queue accepted a write without POST and a CSRF token.")

    def submit_review(decisions, filters=None):
        csrf = FormValue("__csrf", request(queue)[1]).value
        require(csrf, "The review form did not contain a session token.")
        data = {"action": "saveimages", "__csrf": csrf} | (filters or {}) | {
            f"image_list[{image}]": decision for image, decision in decisions.items()
        }
        status, _, location = request(queue, data, header="location")
        require(status == 302 and location.startswith("http://4cms.localhost:8411" + queue + "?"),
                f"The review operation did not return to its queue (HTTP {status}, location {location!r}).")
        result = urlsplit(location)
        require(re.fullmatch(r"[a-f0-9]{32}", parse_qs(result.query).get("receipt", [""])[0]),
                "The review result did not have its own receipt.")
        require(result.fragment == "image-review-response", "The queue redirect lost the review result anchor.")
        return result.path + "?" + result.query

    def apply(decisions):
        return request(submit_review(decisions))[1]

    kept = submit_review({713: "2"}, {"cat_id": "9", "limitnumber": "1", "page": "2"})
    stale = submit_review({999: "1"})
    wrong_queue = kept.replace("cat_id=9", "cat_id=1234")
    require(kept != stale and parse_qs(urlsplit(kept).query)["page"] == ["2"]
            and 'class="fourcms-queue-results"' not in request(queue)[1]
            and 'class="fourcms-queue-results"' not in request(wrong_queue)[1]
            and "is no longer available" in request(stale)[1]
            and "No decisions applied." in request(kept)[1]
            and 'class="fourcms-queue-results"' not in request(stale)[1]
            and 'class="fourcms-queue-results"' not in request(kept)[1],
            "The two review results were delivered to the wrong page or repeated.")
    missing = apply({714: "1"})
    require("image remains pending" in missing and 'class="alert-link"' not in missing,
            "A missing original was not reported or received a publication link.")
    require("Image approved." in apply({715: "1"}) and
            query("SELECT image_media_file FROM fixture_images WHERE image_name = 'Queue remote';")
            == "https://fixture.invalid/photo.png", "A remote reference was not preserved.")
    query("CREATE TRIGGER review_inactive_fixture BEFORE INSERT ON fixture_images FOR EACH ROW "
          "SET NEW.image_active=IF(NEW.image_name='Queue inactive',0,NEW.image_active);")
    try:
        inactive = apply({719: "1"})
        require("Image approved." in inactive and 'class="alert-link"' not in inactive
                and query("SELECT image_active FROM fixture_images WHERE image_name='Queue inactive';") == "0",
                "An inactive publication received a gallery link.")
    finally:
        query("DROP TRIGGER review_inactive_fixture;")

    expected_filters = {"cat_id": ["9"], "orderby": ["i.image_name"], "direction": ["DESC"],
                        "limitnumber": ["2"], "page": ["4"]}
    filtered_queue = queue + "?" + urlencode({key: value[0] for key, value in expected_filters.items()})

    def editor_route(markup, attribute, action, image_id=None):
        for value in re.findall(r'\b' + attribute + r'="([^"]+)"', markup):
            target = urlsplit(urljoin(queue, html.unescape(value)))
            parameters = parse_qs(target.query)
            if target.path == queue and parameters.get("action") == [action] and (
                    image_id is None or parameters.get("image_id") == [image_id]):
                require(all(parameters.get(key) == value for key, value in expected_filters.items()),
                        "The pending editor lost the source queue filters.")
                return target.path + "?" + target.query
        raise AssertionError(f"Missing pending editor route {action}.")

    editor = editor_route(request(filtered_queue)[1], "href", "editimage", image_id="711")
    status, image_form, _ = request(editor)
    require(status == 200 and 'class="fourcms-queue-edit-form"' in image_form
            and 'data-fourcms-keywords="queue-editor-image_keywords-hint"' in image_form
            and "approve_thumb.png" in image_form and 'name="old_file_name"' not in image_form,
            "The image editor did not display the pending file without client-owned path fields.")
    editor_panel = image_form.partition('<div class="fourcms-image-queue fourcms-queue-editor">')[2]
    back = editor_route(editor_panel, "href", "validateimages")
    require(parse_qs(urlsplit(back).query).get("return_image") == ["711"]
            and '#image-review-return"' in editor_panel,
            "The editor return link did not identify its queue entry.")
    status, original_row, _ = request(back)
    require(status == 200 and original_row.count('id="image-review-return"') == 1
            and 'id="image-review-return" tabindex="-1" aria-labelledby="queue-image-711"' in original_row,
            "The filtered queue did not focus the original pending image.")
    editor_update = editor_route(image_form, "action", "updateimage")
    require(request(queue + "?action=editimage&image_id=999")[0] == 404, "The editor did not handle a stale ID.")
    require(request(queue + "?action=updateimage&image_id=711")[0] == 405, "The editor accepted a write over GET.")
    edit = {
        "action": "updateimage", "image_id": "711", "image_name": "Queue alpha", "image_description": "Edited description",
        "image_keywords": "reviewfixture", "cat_id": "9", "user_id": "1", "image_date": "2001-09-09 01:46:40",
        "remote_file": "", "remote_thumb_file": "", "image_download_url": "https://fixture.invalid/download",
    }

    def submit_edit(extra=None, uploads=None):
        csrf = FormValue("__csrf", request(editor)[1]).value
        require(csrf, "The editing form did not contain a session token.")
        return request(editor_update, edit | {"__csrf": csrf} | (extra or {}), uploads=uploads, header="location")

    status, field_errors, _ = submit_edit({
        "image_name": "", "cat_id": "9999999", "user_id": "invalid",
        "image_date": "2024-02-31 13:15:00", "remote_file": "https://fixture.invalid/media.unsupported",
        "remote_thumb_file": "https://fixture.invalid/preview.unsupported",
        "image_download_url": "invalid download", "image_description": "Keep all pending edits & details",
    })
    require(status == 422 and 'id="queue-editor-feedback" tabindex="-1"' in field_errors
            and '#queue-editor-feedback"' in field_errors
            and "Keep all pending edits &amp; details" in field_errors
            and query("SELECT image_name, cat_id FROM fixture_images_temp WHERE image_id=711;") == "Queue alpha\t9",
            "The pending editor did not retain the draft without changing the saved record.")
    for field in ("image_name", "cat_id", "user_id", "date", "remote_file", "remote_thumb_file", "image_download_url"):
        target = "queue-editor-" + field
        require(f'href="#{target}"' in field_errors and f'id="{target}-error"' in field_errors
                and re.search(rf'id="{target}"[^>]+aria-invalid="true"[^>]+aria-describedby="[^"]*{target}-error', field_errors),
                f"The pending editor did not connect feedback to {target}.")

    unknown_account = "13457209"
    status, owner_feedback, _ = submit_edit({"user_id": unknown_account})
    require(status == 422 and 'href="#queue-editor-user_id"' in owner_feedback
            and re.search(r'name="user_id" required\s+aria-invalid="true"', owner_feedback)
            and query("SELECT user_id FROM fixture_images_temp WHERE image_id=711;") == "1",
            "The pending editor allowed a new missing owner or did not require a replacement selection.")
    require(submit_edit({"user_id": ""})[0] == 422, "An empty account correction lost the recoverable form.")
    query(f"UPDATE fixture_images_temp SET user_id={unknown_account} WHERE image_id=711;")
    try:
        orphan = request(editor)[1]
        require(f'value="{unknown_account}" selected>Account unavailable' in orphan
                and submit_edit({"user_id": unknown_account, "image_description": "Keep the former owner"})[0] == 302
                and query("SELECT user_id FROM fixture_images_temp WHERE image_id=711;") == unknown_account,
                "The pending editor could not preserve the saved unavailable owner.")
    finally:
        query("UPDATE fixture_images_temp SET user_id=1 WHERE image_id=711;")

    repeated_hour = "2024-10-27 02:30:00"
    query("UPDATE fixture_images_temp SET image_date=1729989000 WHERE image_id=711;")
    native_editor = request(editor)[1]
    require('type="datetime-local" id="queue-editor-date"' in native_editor
            and FormValue("image_date", native_editor).value == repeated_hour.replace(" ", "T")
            and submit_edit({"image_date": "2024-10-27T02:30"})[0] == 302
            and query("SELECT image_date FROM fixture_images_temp WHERE image_id=711;") == "1729989000",
            "Editing pending metadata changed the original instant during the repeated local hour.")
    for invalid_date in ("2024-02-31 13:15:00", "2024-03-31 02:30:00", "2120-01-01 01:00:00"):
        status, response, _ = submit_edit({"image_date": invalid_date, "image_description": "Keep the review draft"})
        require(status == 422 and 'aria-invalid="true"' in response and 'id="queue-editor-date-error"' in response
                and FormValue("image_date", response).value == invalid_date and "Keep the review draft" in response
                and query("SELECT image_date FROM fixture_images_temp WHERE image_id=711;") == "1729989000",
                "The pending editor did not flag an invalid date, retain the draft or preserve the stored instant.")
        editor_route(response, "action", "updateimage")
    require(submit_edit({"image_date": "2024-02-29T13:15"})[0] == 302
            and FormValue("image_date", request(editor)[1]).value == "2024-02-29T13:15:00"
            and query("SELECT image_date FROM fixture_images_temp WHERE image_id=711;") == "1709208900",
            "The pending editor did not save a valid leap-day timestamp in the configured time zone.")

    edited_name = "Queue alpha 'one' \"two\" \\three"
    edited_description = "Description 'four' \"five\" \\six"
    expected_hex = "\t".join(value.encode().hex().upper() for value in (edited_name, edited_description))
    for _ in range(2):
        status, _, location = submit_edit({"image_name": edited_name, "image_description": edited_description})
        require(status == 302, f"The pending editor rejected supported punctuation with HTTP {status}.")
        require(query("SELECT HEX(image_name), HEX(image_description) FROM fixture_images_temp WHERE image_id=711;")
                == expected_hex,
                "The pending editor corrupted quotes or backslashes on save or retry.")
        returned = urlsplit(location)
        parameters = parse_qs(returned.query)
        require(returned.path == queue and all(parameters.get(key) == value for key, value in expected_filters.items())
                and parameters.get("receipt") and returned.fragment == "image-review-response",
                "Saving pending metadata lost the filters or result receipt.")
        receipt_url = returned.path + "?" + returned.query
        require(request(receipt_url, head=True)[0] == 200, "The review receipt could not be checked with HEAD.")
        result = request(receipt_url)[1]
        notice = re.search(r'<ul class="fourcms-queue-results"[^>]*>.*?</ul>', result, re.DOTALL)
        require(notice and edited_name in html.unescape(notice[0]), "The save receipt used the previous title.")
        require('<section id="image-review-response" tabindex="-1" aria-labelledby="image-review-response-title">' in result,
                "The save receipt was missing its focusable, named region.")
        require('return_image=711#image-review-return' in notice[0] and 'Return to the entry' in notice[0],
                "The receipt did not link back to its visible pending entry.")
    other_category = "1863"
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description) "
          "VALUES (1863,'Pending review destination','');")
    status, _, location = submit_edit({"cat_id": other_category})
    destination = urlsplit(location)
    require(status == 302, f"Changing a pending item's category returned HTTP {status}.")
    require(parse_qs(destination.query).get("cat_id") == ["9"], "The category change lost the original queue filter.")
    require(query("SELECT cat_id FROM fixture_images_temp WHERE image_id=711;") == other_category,
            "The original queue filter overrode the edited category.")
    moved = request(destination.path + "?" + destination.query)[1]
    require("Image saved." in moved and "Return to the entry" not in moved,
            "The receipt offered a link to an entry outside the original queue.")
    fallback = request(back)[1]
    require(fallback.count('id="image-review-return"') == 1
            and 'This image is no longer on this page of the queue.' in fallback and 'queue-image-711' not in fallback,
            "A stale editor return did not explain the missing row in its original queue.")
    require(submit_edit({"old_file_name": "reject.png"})[0] == 302
            and query("SELECT cat_id, image_description, image_media_file, image_thumb_file FROM fixture_images_temp "
                      "WHERE image_id=711;") == "9\tEdited description\tapprove.png\tapprove_thumb.png"
            and (pending_media / "reject.png").is_file(), "An edit changed a client-supplied path or lost its fields.")
    query("DELETE FROM fixture_categories WHERE cat_id=1863;")
    status, file_feedback, _ = submit_edit(uploads={"thumb_file": "/var/www/html/data/media/dashboard-fixture.bin;filename=invalid.png"})
    require(status == 422 and (pending_media / "approve.png").is_file() and (pending_thumbs / "approve_thumb.png").is_file()
            and 'href="#queue-editor-thumb_file"' in file_feedback and 'id="queue-editor-thumb_file-error"' in file_feedback
            and "Select local replacement files again" in file_feedback,
            "A rejected replacement thumbnail changed a file or was missing its field-specific feedback.")

    if read_only:
        require("image remains pending" in apply({711: "1"}) and (pending_media / "approve.png").is_file()
                and query("SELECT COUNT(*) FROM fixture_images_temp WHERE image_id = 711;") == "1",
                "Read-only publication did not preserve its pending row and source file.")
        print("Read-only ACP publication failure retained the pending image and original.")
        return

    query("CREATE TRIGGER review_editor_fixture BEFORE UPDATE ON fixture_images_temp FOR EACH ROW "
          "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='review fixture';")
    replacement = {"thumb_file": "/var/www/html/data/tmp_media/approve.png;filename=replacement.png"}
    require(submit_edit(uploads=replacement)[0] == 422 and not (pending_thumbs / "replacement.png").exists()
            and (pending_thumbs / "approve_thumb.png").is_file() and (pending_media / "approve.png").is_file(),
            "A failed edit did not discard its isolated new file or retain its sources.")
    query("DROP TRIGGER review_editor_fixture;")
    require(submit_edit(uploads=replacement)[0] == 302 and (pending_thumbs / "replacement.png").read_bytes() == png
            and not (pending_thumbs / "approve_thumb.png").exists() and (pending_media / "approve.png").is_file(),
            "Replacing a thumbnail changed the original or kept an obsolete thumbnail.")
    print("ACP pending-image editor passed protected metadata changes, rejected thumbnails and compensated upload failure.")

    response = apply({711: "1", 712: "0", 716: "0"})
    require("Image approved." in response and response.count("Image rejected.") == 2
            and response.count('class="alert-link"') == 1,
            "Mixed review decisions did not report their separate outcomes.")
    require((gallery / "approve.png").read_bytes() == png and (thumbnails / "approve.png").read_bytes() == png
            and not (pending_media / "approve.png").exists() and not (pending_thumbs / "replacement.png").exists()
            and not (pending_media / "reject.png").exists() and (pending_media / "shared.png").is_file(),
            "The review changed the wrong source or destination files.")
    require(query("SELECT image_active, user_id, cat_id, image_date > 1000000000 FROM fixture_images "
                  "WHERE image_name = 'Queue alpha';") == "1\t1\t9\t1"
            and query("SELECT COUNT(*) FROM fixture_images_temp WHERE image_id IN (711, 712, 716);") == "0",
            "An approval lost its metadata or a decided row remained pending.")
    require(query("SELECT COUNT(*) FROM fixture_wordmatch m JOIN fixture_wordlist w USING(word_id) "
                  "JOIN fixture_images i USING(image_id) WHERE w.word_text='reviewfixture' AND i.image_name='Queue alpha';") == "1",
            "The approved image did not enter the search index.")
    require("is no longer available" in apply({711: "1"}) and
            query("SELECT COUNT(*) FROM fixture_images WHERE image_name = 'Queue alpha';") == "1",
            "Retrying an approval published a second copy.")

    for mode in ("1", "3"):
        query(f"UPDATE fixture_settings SET setting_value={mode} WHERE setting_name='upload_mode';")
        require("image remains pending" in apply({717: "1"})
                and (gallery / "collision.png").read_bytes() == b"existing file",
                "A colliding published file was overwritten.")
    query("UPDATE fixture_settings SET setting_value=2 WHERE setting_name='upload_mode';")
    require("Image approved." in apply({717: "1"}) and (gallery / "collision_2.png").read_bytes() == png
            and (gallery / "collision.png").read_bytes() == b"existing file", "Suffix mode lost an existing file.")

    query("CREATE TRIGGER review_fixture BEFORE INSERT ON fixture_images FOR EACH ROW "
          "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='review fixture';")
    require("image remains pending" in apply({718: "1"}) and (pending_media / "compensate.png").is_file()
            and not (gallery / "compensate.png").exists(), "A failed insert lost its source or left its staged copy.")
    query("DROP TRIGGER review_fixture; CREATE TRIGGER review_fixture BEFORE DELETE ON fixture_images_temp "
          "FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='review fixture';")
    require("image remains pending" in apply({718: "1"}) and (pending_media / "compensate.png").is_file()
            and not (gallery / "compensate.png").exists()
            and query("SELECT COUNT(*) FROM fixture_images WHERE image_name = 'Queue compensate';") == "0",
            "A failed queue deletion did not compensate a confirmed publication.")
    query("DROP TRIGGER review_fixture;")
    query("DELIMITER //\n"
          "CREATE TRIGGER review_stopped_fixture BEFORE DELETE ON fixture_images_temp FOR EACH ROW "
          "BEGIN IF OLD.image_id=718 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='review fixture'; END IF; END//\n"
          "DELIMITER ;\n")
    try:
        stopped = apply({714: "0", 718: "0", 713: "0", 999: "1"})
        require("Image rejected." in stopped and "could not be fully confirmed" in stopped
                and stopped.count("Not processed because an earlier decision") == 2
                and re.search(r'<strong>#713</strong>\s+Not processed', stopped)
                and re.search(r'<strong>#999</strong>\s+Not processed', stopped)
                and query("SELECT COUNT(*) FROM fixture_images_temp WHERE image_id IN (713,718);") == "2"
                and query("SELECT COUNT(*) FROM fixture_images_temp WHERE image_id=714;") == "0"
                and (pending_media / "shared.png").is_file() and (pending_media / "compensate.png").is_file(),
                "A stopped batch did not account for each attempted or skipped decision or changed a skipped row.")
    finally:
        query("DROP TRIGGER review_stopped_fixture;")
    query("CREATE TRIGGER review_index_fixture BEFORE INSERT ON fixture_wordmatch FOR EACH ROW "
          "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='review fixture';")
    warning = apply({718: "1"})
    require("search index needs checking" in warning and 'class="alert-link"' in warning
            and (gallery / "compensate.png").is_file()
            and query("SELECT COUNT(*) FROM fixture_images WHERE image_name='Queue compensate';") == "1",
            "An index failure was hidden or rolled back a confirmed publication.")
    query("DROP TRIGGER review_index_fixture;")
    print("ACP image review passed filters, guarded decisions, approval/rejection, retries, collision handling and SQL failure cases.")


def check_acp_date_ranges(request, query):
    zone = ZoneInfo("Europe/Berlin")
    start = int(datetime(2024, 10, 27, tzinfo=zone).timestamp())
    end = int(datetime(2024, 10, 28, tzinfo=zone).timestamp())
    repeated_first = int(datetime(2024, 10, 27, 2, 30, tzinfo=zone, fold=0).timestamp())
    repeated_second = int(datetime(2024, 10, 27, 2, 30, tzinfo=zone, fold=1).timestamp())
    points = [start - 1, start, repeated_first, repeated_second, end - 1, end]
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description) "
          "VALUES (52701,'Date range fixture','');")
    try:
        for index, timestamp in enumerate(points, 1):
            identifier = 52700 + index
            name = f"Date range fixture {index}"
            query(f"INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_date) "
                  f"VALUES ({identifier},52701,'{name}','','',{timestamp});"
                  f"INSERT INTO fixture_comments (comment_id,image_id,user_id,user_name,comment_headline,comment_text,comment_date) "
                  f"VALUES ({identifier},{identifier},1,'fixtureadmin','{name}','Date range fixture',{timestamp});")

        for area, action, field, prefix, row_pattern in (
            ("images", "findimages", "image_name", "images-filter-", r'action=editimage&amp;image_id=(5270[1-6])'),
            ("comments", "findcomments", "comment_headline", "comments-", r'action=editcomment&amp;comment_id=(5270[1-6])'),
        ):
            route = f"/admin/{area}.php?" + urlencode({"action": action, field: "Date range fixture"})
            def dates(**filters):
                return request(route + "&" + urlencode(filters))

            status, day, _ = dates(dateafter="2024-10-27", datebefore="2024-10-27")
            require(status == 200 and set(re.findall(row_pattern, day)) == {"52702", "52703", "52704", "52705"}
                    and day.count('type="date"') == 2 and 'Europe/Berlin' in day,
                    f"The {area} calendar range did not include both occurrences of the repeated hour and both day boundaries.")
            status, until, _ = dates(datebefore="2024-10-27")
            require(status == 200 and set(re.findall(row_pattern, until)) == {"52701", "52702", "52703", "52704", "52705"},
                    f"The {area} upper-only range excluded part of the selected date.")
            status, since, _ = dates(dateafter="2024-10-27")
            require(status == 200 and set(re.findall(row_pattern, since)) == {"52702", "52703", "52704", "52705", "52706"},
                    f"The {area} lower-only range omitted midnight.")
            precise_start, precise_end = ("2024-10-27 00:00:00", "2024-10-28 00:00:00")
            if area == "comments":
                precise_start, precise_end = query(
                    f"SELECT FROM_UNIXTIME({start}),FROM_UNIXTIME({end});"
                ).split("\t")
            status, timed, _ = dates(dateafter=precise_start, datebefore=precise_end.replace(" ", "T"))
            require(status == 200 and set(re.findall(row_pattern, timed)) == {"52703", "52704", "52705"}
                    and timed.count('type="datetime-local"') == 2,
                    f"The {area} exact-time links lost their exclusive comparison or precision.")
            status, adjacent, _ = dates(dateafter="2024-10-27 12:00:00", datebefore="2024-10-27 12:00:01")
            require(status == 200 and not re.search(row_pattern, adjacent),
                    f"The {area} filter rejected a valid empty interval between adjacent seconds.")
            status, reversed_range, _ = dates(dateafter="2024-10-28", datebefore="2024-10-27")
            require(status == 422 and f'id="{prefix}datebefore-error"' in reversed_range
                    and FormValue("datebefore", reversed_range).value == "2024-10-27",
                    f"The {area} filter accepted reversed bounds or lost the entered date.")
            status, impossible, _ = dates(dateafter="2024-02-31")
            require(status == 422 and f'id="{prefix}dateafter-error"' in impossible
                    and FormValue("dateafter", impossible).value == "2024-02-31",
                    f"The {area} filter accepted a malformed day or lost the date when showing its error.")
            if area == "images":
                require(dates(dateafter="2024-03-31T02:30:00")[0] == 422,
                        "The image filter accepted a time skipped by the spring clock change.")
            else:
                require("database time zone" in timed,
                        "The precise legacy comment filter did not explain its original time zone.")
        # Some database versions cannot represent every stored unsigned timestamp as a local datetime.
        query("UPDATE fixture_comments SET comment_date=2208988800 WHERE comment_id=52701;")
        status, comment_editor, _ = request("/admin/comments.php?action=editcomment&comment_id=52701")
        require(status == 200 and 'type="datetime-local" id="comments-comment_date"' in comment_editor,
                "The comment editor did not provide the native timestamp control.")
        initial = FormValue("comment_date", comment_editor).value
        posted = initial[:-3] if initial.endswith(":00") else initial
        require(request("/admin/comments.php?action=updatecomment", {
            "__csrf": FormValue("__csrf", comment_editor).value, "comment_id": "52701",
            "revision": FormValue("revision", comment_editor).value, "user_name": "fixtureadmin",
            "comment_headline": "Date range fixture 1", "comment_text": "Edited text only", "comment_ip": "",
            "comment_date": posted,
        })[0] == 302 and query("SELECT comment_date FROM fixture_comments WHERE comment_id=52701;") == "2208988800"
            and FormValue("comment_date", request("/admin/comments.php?action=editcomment&comment_id=52701")[1]).value == initial,
            "An unchanged or unavailable comment editor time replaced the stored timestamp.")

        activity_points = [repeated_first, start - 1, end, start, end - 1, repeated_second]
        for index, (registered, activity) in enumerate(zip(points, activity_points), 1):
            query("INSERT INTO fixture_users (user_id,user_name,user_email,user_level,user_joindate,user_lastaction) "
                  f"VALUES ({52700 + index},'Date range account {index}',"
                  f"'date-range-{index}@example.invalid',2,{registered},{activity});")

        search = "/admin/users.php?action=findusers"
        token = FormValue("__csrf", request("/admin/users.php?action=modifyusers")[1]).value
        require(token, "The user date range was not reachable through the authenticated search form.")

        def user_dates(**filters):
            status, body, location = request(search, filters | {"user_name": "Date range account", "__csrf": token},
                                             header="location")
            if status != 303:
                return status, body, ""
            target = urlsplit(urljoin(search, location))
            require(target.path == "/admin/users.php" and "user_search=" in target.query
                    and "Date+range" not in target.query and "2024-" not in target.query,
                    "The date filter did not retain the opaque user search ticket.")
            destination = target.path + "?" + target.query
            status, page, _ = request(destination)
            return status, page, destination

        def user_ids(page):
            return set(re.findall(r'action=edituser&amp;user_id=(5270[1-6])', page))

        day = "2024-10-27"
        status, registered, _ = user_dates(dateafter=day, datebefore=day)
        require(status == 200 and user_ids(registered) == {"52702", "52703", "52704", "52705"}
                and registered.count('type="date"') == 4 and "Europe/Berlin" in registered,
                "The registration day did not include both occurrences of the repeated hour.")
        status, active, _ = user_dates(lastactionafter=day, lastactionbefore=day)
        require(status == 200 and user_ids(active) == {"52701", "52704", "52705", "52706"},
                "The last activity filter used the wrong column or missed part of the selected day.")
        status, combined, destination = user_dates(datebefore=day, lastactionafter=day, limitnumber="1")
        require(status == 200 and user_ids(combined) == {"52701"}
                and FormValue("datebefore", combined).value == day and FormValue("lastactionafter", combined).value == day,
                "The independent one-sided date filters did not survive the redirect.")
        require(user_ids(request(destination.replace("&page=1&", "&page=4&"))[1]) == {"52705"},
                "User date filters or page size were lost on pagination.")
        legacy_from, legacy_until = query(f"SELECT FROM_UNIXTIME({start}),FROM_UNIXTIME({end});").split("\t")
        status, precise, _ = user_dates(lastactionafter=legacy_from[:-3], lastactionbefore=legacy_until)
        require(status == 200 and user_ids(precise) == {"52701", "52705", "52706"}
                and precise.count('type="datetime-local"') == 2 and "database time zone" in precise,
                "The user directory did not preserve precise legacy time bounds in the database time zone.")
        status, invalid, _ = user_dates(dateafter="2024-02-31", lastactionafter="2024-10-28", lastactionbefore=day)
        require(status == 422 and 'id="user-directory-user_joindate-dateafter-error"' in invalid
                and 'id="user-directory-user_lastaction-lastactionbefore-error"' in invalid
                and FormValue("dateafter", invalid).value == "2024-02-31"
                and FormValue("lastactionbefore", invalid).value == day,
                "Invalid registration and activity ranges were not attached to their own fields.")
    finally:
        query("DELETE FROM fixture_comments WHERE comment_id BETWEEN 52701 AND 52706;"
              "DELETE FROM fixture_images WHERE image_id BETWEEN 52701 AND 52706;"
              "DELETE FROM fixture_categories WHERE cat_id=52701;"
              "DELETE FROM fixture_users WHERE user_id BETWEEN 52701 AND 52706;")
    print("ACP date ranges: images, comments and users, calendar endpoints, precise links, invalid input and daylight saving passed.")


def check_published_images(request, query, site):
    route = "/admin/images.php"
    status, guest, _ = request(route, jar="/tmp/published-images-guest.cookies")
    require(status == 200 and 'name="loginusername"' in guest, "Guest reached ACP published images.")
    require(request("/admin/fourcms-admin-images.php")[0] == 404
            and request("/admin/fourcms-admin-images-view.php")[0] == 404,
            "An image list module was directly accessible.")

    title = "North's \\ Panorama"
    title_sql = title.encode().hex()
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description) VALUES (1991,'North & coast','');"
          " INSERT INTO fixture_categories (cat_id,cat_name,cat_description,cat_parent_id) VALUES (1992,'Albums','',1991);"
          " INSERT INTO fixture_images (image_id,cat_id,user_id,image_name,image_description,image_keywords,image_active,"
          "image_media_file,image_thumb_file,image_date,image_downloads,image_rating,image_votes,image_hits) VALUES "
          f"(1911,1992,1,UNHEX('{title_sql}'),'Water & sky','range',1,'image.png','preview.png',1700000010,21,3.5,6,40),"
          f"(1912,1992,1,CONCAT(UNHEX('{title_sql}'),' second'),'Water & sky','range',0,"
          "'https://gallery.example.invalid/remote.png','https://gallery.example.invalid/thumb.png',1700000009,22,4.2,7,41),"
          "(1913,1992,-1,'Broken fixture','Missing media','range',1,'missing.png','invalid.png',1700000008,2,2.1,0,7),"
          "(1914,1992,-1,'Orphaned preview','Test','range',1,'missing.png','linked.png',1700000007,3,8.2,2,9);")
    thumb = site / "data/thumbnails/1992"
    media = site / "data/media/1992"
    thumb.mkdir()
    media.mkdir()
    png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLttAAAAABJRU5ErkJggg==")
    (thumb / "preview.png").write_bytes(png)
    (media / "image.png").write_bytes(png)
    (thumb / "invalid.png").write_text("Fixture without an image header")
    (thumb / "linked.png").symlink_to("preview.png")
    status, listing, _ = request(route + "?action=findimages&cat_id=1992")
    stylesheet = site / "admin/fourcms-admin-images.css"
    style_version = hashlib.sha256(stylesheet.read_bytes()).hexdigest()[:12]
    require(status == 200 and 'class="fourcms-images"' in listing and 'North &amp; coast / Albums' in listing
            and f'fourcms-admin-images.css?v={style_version}"' in listing
            and 'preview.png" alt=' in listing and listing.count('class="fourcms-images-preview"') == 1
            and 'File missing' in listing and 'File available' in listing and 'File reference' in listing
            and not re.search(r'<img[^>]*gallery[.]example[.]invalid', listing),
            "Image listing did not expose hierarchy, safe previews and clear local/reference states.")
    cards = {}
    for card in re.findall(r'<li class="card fourcms-images-result[^"]*">.*?</li>', listing, re.S):
        image_id = re.search(r'name="deleteimages\[\]" value="(\d+)"', card)
        if image_id:
            cards[image_id[1]] = card
    require({"1911", "1912", "1913", "1914"} <= cards.keys(), "The expected image cards are missing from the list.")
    samples = {
        1911: "range, 0, Licht und Schatten, range, ",
        1912: "range",
        1913: " , \t, \u00a0, \r\n",
        1914: "",
    }
    try:
        for image_id, value in samples.items():
            query(f"UPDATE fixture_images SET image_keywords=UNHEX('{value.encode().hex()}') WHERE image_id={image_id};")
        for selected, expected in (("", {1911: (3, "3 tags"), 1912: (1, "1 tag"),
                                         1913: (0, "No tags"), 1914: (0, "No tags")}),
                                   ("with", {1911: (3, "3 tags"), 1912: (1, "1 tag")}),
                                   ("without", {1913: (0, "No tags"), 1914: (0, "No tags")})):
            tag_route = route + "?action=findimages&cat_id=1992&tag_status=" + selected
            status, results, _ = request(tag_route)
            actual = {
                int(card[0]): (int(card[1]), card[2])
                for card in re.findall(
                    r'name="deleteimages\[\]" value="(\d+)"(?:(?!</li>).)*?'
                    r'class="badge fourcms-images-tag-count" data-count="(\d+)">([^<]+)</span>',
                    results, re.S,
                )
            }
            require(status == 200 and actual == expected and f'value="{selected}" selected' in results,
                    "The image list did not agree with tag presence and unique counts.")
        status, first_tag_page, _ = request(route + "?action=findimages&cat_id=1992&tag_status=with&limitnumber=1")
        require(status == 200 and re.search(r'rel="next" href="[^"]*tag_status=with[^"]*page=2', first_tag_page),
                "The next image page lost the tag filter.")
        status, invalid_tags, _ = request(route + "?action=findimages&tag_status%5B%5D=with")
        require(status == 422 and re.search(r'<select[^>]*name="tag_status"[^>]*aria-invalid="true"', invalid_tags),
                "An invalid tag filter did not report its field error.")
    finally:
        query("UPDATE fixture_images SET image_keywords='range' WHERE image_id IN (1911,1912,1913,1914);")
    require('href="../details.php?image_id=1911' in cards["1911"] and '>Published</span>' in cards["1911"]
            and 'details.php?' not in cards["1912"] and '>Hidden</span>' in cards["1912"]
            and 'action=editimage&amp;image_id=1912' in cards["1912"],
            "Published and hidden media did not expose their corresponding gallery and edit actions.")
    query("UPDATE fixture_images SET cat_id=0 WHERE image_id=1914;")
    try:
        _, orphan, _ = request(route + "?action=findimages&image_id=1914")
        _, orphan_editor, _ = request(route + "?action=editimage&image_id=1914")
        require(all("Gallery page unavailable" in page and "details.php?image_id=1914" not in page
                    for page in [orphan, orphan_editor]),
                "A published record with no category offered a broken gallery action.")
    finally:
        query("UPDATE fixture_images SET cat_id=1992 WHERE image_id=1914;")
    require(re.search(r'<data value="3\.50?">3\.50? / 5</data>', cards["1911"]) and 'Votes 6</small>' in cards["1911"],
            "The image list did not show the correct rating and vote count.")
    require('Not yet rated' in cards["1913"] and '<data ' not in cards["1913"]
            and re.search(r'<data value="8\.20?">8\.20?</data>', cards["1914"])
            and 'Outside the rating scale' in cards["1914"] and 'Votes 2</small>' in cards["1914"],
            "The image list did not distinguish unrated records and older out-of-scale scores.")
    require('action=editimage&amp;image_id=1911' in listing and 'action=removeimage&amp;image_id=1911' in listing,
            "The image list did not retain the edit and remove actions.")
    require('data-fourcms-select-all' in listing and 'fourcms-admin-comments.js' in listing,
            "Image bulk selection did not load the shared controls.")
    require(listing.count('id="image-search-results"') == 1
            and re.search(r'<form class="card card-body fourcms-images-search"[^>]+action="[^"]*#image-search-results"', listing)
            and re.search(r'id="image-search-results" tabindex="-1">Images 1–4 of 4</h2>\s*<ul class="fourcms-admin-active-filters"', listing),
            "The image filter did not target the heading immediately above the results.")

    require('name="images_layout" value="grid"' in listing and 'data-fourcms-selected="Selected"' in listing
            and '<details class="fourcms-images-files">' in listing
            and 'class="btn btn-icon btn-outline-danger" title="Delete"' in listing
            and '<details class="fourcms-images-advanced">' in listing
            and '<details class="fourcms-images-order">' in listing and 'No preview' in listing,
            "Image layout, selection feedback or file disclosure missing.")
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description) VALUES (1990,'Region','');"
          "UPDATE fixture_categories SET cat_parent_id=1990 WHERE cat_id=1991;")
    try:
        branch = route + "?action=findimages&cat_id=1990"
        require('image_id=1911' not in request(branch)[1], "Exact category search included descendants.")
        status, nested, _ = request(branch + "&include_children=1&limitnumber=1")
        require(status == 200 and 'action=editimage&amp;image_id=1911' in nested
                and 'Region / North &amp; coast / Albums</a>' in nested
                and 'name="include_children" value="1" checked' in nested
                and re.search(r'rel="next" href="[^"]*include_children=1[^"]*page=2[^"]*#image-search-results"', nested),
                "The category branch search lost the grandchild, path or page scope.")
        require('action=editimage&amp;image_id=1912' in request(branch + "&include_children=1&limitnumber=1&page=2")[1],
                "The second branch page lost the expected image.")
        require('image_id=1911' not in request(branch + "&include_children=1&image_name=Broken")[1],
                "Branch search ignored its other filters.")
        chip_route = branch + '&include_children=1&tag_status=with&image_keywords=range&limitnumber=1&direction=ASC&page=2'
        status, filtered, _ = request(chip_route)
        active = re.search(r'<ul class="fourcms-admin-active-filters"[^>]*>(.*?)</ul>', filtered, re.S)
        require(status == 200 and '<details class="fourcms-images-advanced">' in filtered and active,
                "Applied advanced filters obscured the results or disappeared from the summary.")
        links = {html.unescape(label): urlsplit(urljoin(route, html.unescape(href))) for href, label in
                 re.findall(r'<a href="([^"]+)"\s+aria-label="([^"]+)"', active[1])}
        tag_remove = links['Remove With tags']
        params = parse_qs(tag_remove.query)
        require('tag_status' not in params and params.get('cat_id') == ['1990']
                and params.get('include_children') == ['1'] and params.get('image_keywords') == ['range']
                and params.get('page') == ['1'] and params.get('limitnumber') == ['1'] and params.get('direction') == ['ASC']
                and tag_remove.fragment == 'image-search-results',
                "Removing a tag filter changed another filter, the ordering, the page size or the destination.")
        category_remove = next(link for label, link in links.items() if label.endswith(' · Region'))
        params = parse_qs(category_remove.query)
        require('cat_id' not in params and 'include_children' not in params and params.get('tag_status') == ['with'],
                "Removing the category left a hidden subcategory restriction or removed an unrelated filter.")
        status, widened, _ = request(category_remove.path + '?' + category_remove.query)
        require(status == 200 and 'name="include_children" value="1" checked' not in widened
                and 'aria-label="Remove With tags"' in widened,
                "The individual removal link did not open the remaining filters.")
    finally:
        query("UPDATE fixture_categories SET cat_parent_id=0 WHERE cat_id=1991;"
              "DELETE FROM fixture_categories WHERE cat_id=1990;")

    status, limited, _ = request(route + "?action=findimages&limitnumber=1&direction=ASC")
    require(status == 200 and '<details class="fourcms-images-advanced">' in limited
            and '<details class="fourcms-images-order">' in limited and ' · 1</span></summary>' in limited,
            "Changing page size or order expanded unrelated filters or lost the applied summary.")
    status, invalid, _ = request(route + "?action=findimages&image_id=invalid")
    require(status == 422 and '<details class="fourcms-images-advanced" open>' in invalid
            and 'aria-invalid="true"' in invalid and 'id="image-search-results" tabindex="-1">Review the marked fields.</p>' in invalid,
            "An invalid image ID was hidden inside closed filters or the response target was missing.")
    status, invalid_category, _ = request(route + "?action=findimages&cat_id=99998&image_keywords=range")
    require(status == 422 and '<details class="fourcms-images-advanced" open>' in invalid_category
            and FormValue("image_keywords", invalid_category).value == "range",
            "An invalid category hid the user's already entered advanced criteria.")
    status, empty, _ = request(route + "?action=findimages&image_name=NoMatchingImageFixture")
    require(status == 200 and empty.count('id="image-search-results"') == 1
            and 'id="image-search-results" tabindex="-1"' in empty.partition('class="card card-body fourcms-images-empty"')[2]
            and 'class="fourcms-admin-active-filters"' in empty and 'NoMatchingImageFixture' in empty,
            "An empty image search did not expose a focusable result heading.")

    query_values = {"action": "findimages", "cat_id": "001992", "image_name": title, "image_description": "Water & sky",
                    "image_keywords": "range", "dateafter": "2023-11-13", "datebefore": "2023-11-15",
                    "downloadsupper": "20", "downloadslower": "23", "ratingupper": "3.4", "ratinglower": "4.3",
                    "votesupper": "5", "voteslower": "8", "hitsupper": "39", "hitslower": "42", "limitnumber": "1"}
    search = route + "?" + urlencode(query_values)
    status, first, _ = request(search)
    status_next, second, _ = request(search + "&page=2")
    require(status == status_next == 200 and 'editimage&amp;image_id=1911' in first
            and 'editimage&amp;image_id=1912' in second and 'editimage&amp;image_id=1911' not in second,
            "Image filters and literal punctuation were not preserved through pagination.")
    status, sorted_list, _ = request(search + "&orderby=i.image_rating&direction=DESC")
    require(status == 200 and 'editimage&amp;image_id=1912' in sorted_list
            and 'editimage&amp;image_id=1911' not in sorted_list,
            "The selected image sort did not supersede newest-first ordering.")
    token = FormValue("__csrf", listing).value
    protocol = {"action": "findimages", "image_id": "001912", "image_media_file": "remote.png", "image_thumb_file": "thumb.png",
                "orderby": "i.image_rating", "direction": "ASC", "limitstart": "1", "limitnumber": "1", "__csrf": token}
    require(token and 'editimage&amp;image_id=1912' in request(route, protocol)[1],
            "Legacy POST search did not preserve image ID and filename filters.")
    require(request(route + "?action=findimages&dateafter=2024-02-31")[0] == 422
            and request(route + "?action=findimages&ratinglower=invalid")[0] == 422,
            "Invalid date/rating filters were not rejected.")
    status, confirm, _ = request(route + "?action=removeimage", {"deleteimages[]": ["1911", "1912"], "__csrf": token})
    require(status == 200 and 'value="1911"' in confirm and 'value="1912"' in confirm,
            "Image list did not connect bulk selection to the existing confirmation form.")
    status, _, location = request(route + "?action=deleteimage", {"goback": "No", "__csrf": token}, header="location")
    destination = urlsplit(location)
    require(status == 302 and destination.path == route and "action=findimages" in destination.query
            and "image_id=1912" in destination.query and "orderby=i.image_rating" in destination.query,
            "Cancelling image removal did not return to the last search.")
    print("ACP published images: authorized list, safe thumbnail states, complete search controls, pagination and legacy actions passed.")


def check_webp_upload_previews(request, query, site, password, web):
    def png_chunk(name, data):
        return struct.pack(">I", len(data)) + name + data + struct.pack(">I", zlib.crc32(name + data))

    width, height = 180, 120
    pixels = b"".join(b"\0" + bytes((x * 3 + y * 5 + channel * 67) % 256
                                   for x in range(width) for channel in range(3)) for y in range(height))
    png = (b"\x89PNG\r\n\x1a\n"
           + png_chunk(b"IHDR", struct.pack(">IIBBBBB", width, height, 8, 2, 0, 0, 0))
           + png_chunk(b"IDAT", zlib.compress(pixels)) + png_chunk(b"IEND", b""))
    source = site / "data/media/webp-fixture.png"
    source.write_bytes(png)
    source.chmod(0o644)
    origin = "/var/www/html/data/media/" + source.name
    member = "/tmp/webp-member.cookies"
    guest = "/tmp/webp-guest.cookies"
    # The disposable fixture tests uploads, separate from the CAPTCHA coverage.
    execute(["docker", "exec", "-u", "www-data", web, "php", "-r",
             '$p="/var/www/html/config.php"; $s=file_get_contents($p); '
             'if (!is_string($s) || !str_ends_with($s, "?>")) {exit(1);} '
             'if (file_put_contents($p, substr($s, 0, -2).'
             "'$captcha_enable_upload = 0;'"
             '."\n?>") === false) {exit(1);}'])
    query("UPDATE fixture_settings SET setting_value='1' WHERE setting_name IN "
          "('auto_thumbnail','gz_compress');"
          "UPDATE fixture_settings SET setting_value='80' WHERE setting_name='auto_thumbnail_dimension';"
          "INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level) "
          "SELECT 1921,'webp-member','webp-fixture@example.invalid',user_password,2 FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_categories (cat_id,cat_name,cat_description,auth_viewcat,auth_viewimage,auth_upload,auth_directupload) "
          "VALUES (1921,'WebP fixture preview','',0,0,2,2),(1922,'WebP fixture review','',0,0,2,9);")
    for category in (1921, 1922):
        for root in ("media", "thumbnails"):
            directory = site / f"data/{root}/{category}"
            directory.mkdir()
            directory.chmod(0o777)
    execute(["docker", "exec", web, "chmod", "0777", "/var/www/html/data/tmp_media",
             "/var/www/html/data/tmp_thumbnails"])
    require(request("/member.php?action=uploadform&cat_id=1921", jar=guest)[0] == 403,
            "The gallery upload form admitted the guest.")
    _, login, _ = request("/login.php", jar=member)
    require(request("/login.php", {"user_name": "webp-member", "user_password": password,
                                  "__csrf": FormValue("__csrf", login).value}, jar=member)[0] == 302,
            "The gallery fixture member did not sign in.")
    wait_for(lambda: 'id="captcha_input"' not in request(
        "/member.php?action=uploadform&cat_id=1921", jar=member)[1], "the isolated upload settings")

    def gallery_upload(category, name):
        status, form, _ = request(f"/member.php?action=uploadform&cat_id={category}", jar=member)
        require(status == 200 and FormValue("cat_id", form).value == str(category), "Gallery upload form is unavailable.")
        return request("/member.php?action=uploadimage", {
            "action": "uploadimage", "__csrf": FormValue("__csrf", form).value, "cat_id": str(category),
            "image_name": name, "fourcms_upload_change_category": "1",
            "remote_media_file": "", "remote_thumb_file": "",
        }, jar=member, uploads={"media_file": origin}, header="location")

    status, body, receipt = gallery_upload(1921, "WebP fixture gallery")
    errors = re.findall(r'<(?:section|div|p) [^>]*id="fourcms-upload-(?:feedback|[^"]+-error)"[^>]*>(.*?)</(?:section|div|p)>',
                        body, re.DOTALL)
    errors = [" ".join(re.sub(r"<[^>]*>", " ", error).split()) for error in errors]
    require(status == 303 and "uploadreceipt" in receipt,
            f"The member upload did not publish (HTTP {status}): {errors}.")
    status, _, receipt = gallery_upload(1922, "WebP fixture queued")
    require(status == 303 and "uploadreceipt" in receipt, f"The moderated upload returned HTTP {status}.")
    require(query("SELECT COUNT(*) FROM fixture_images_temp WHERE cat_id=1922 AND image_thumb_file<>'';") == "1",
            "The moderated upload did not generate a pending thumbnail.")
    require(query("SELECT COUNT(*) FROM fixture_images WHERE cat_id=1922;") == "0",
            "The moderated upload was published early.")

    status, form, _ = request("/admin/images.php?action=addimages&num_newimages=1&cat_id=1921")
    require(status == 200, "The ACP creation form is unavailable.")
    fields = {key: FormValue(key, form).value for key in ("__csrf", "batch_ticket", "num_newimages", "batch_context")}
    fields = {key: value for key, value in fields.items() if value is not None}
    status, _, receipt = request("/admin/images.php?action=saveimages",
                                 fields | {"image_name_1": "WebP fixture admin", "cat_id_1": "1921", "image_active_1": "1"},
                                 uploads={"file_1": origin}, header="location")
    require(status == 303 and "batch_receipt" in receipt, "The ACP batch upload did not publish.")

    rows = query("SELECT image_id,image_media_file,image_thumb_file FROM fixture_images WHERE cat_id=1921 ORDER BY image_id;")
    files = [line.split("\t") for line in rows.splitlines()]
    require(len(files) == 2, "Expected one published image from each upload entry point.")
    fallbacks = []
    for image_id, original, fallback in files:
        require((site / "data/media/1921" / original).read_bytes() == png,
                "The uploaded original was changed.")
        data = (site / "data/thumbnails/1921" / fallback).read_bytes()
        fallbacks.append(data)
        route = f"/thumbnail.php?image_id={image_id}"
        status, contents, content_type = request(route, jar=guest, binary=True, header="content-type", accept="image/webp")
        require(status == 200 and content_type == "image/webp" and contents[8:12] == b"WEBP"
                and len(contents) < len(data), "The permitted card did not receive a smaller WebP.")
        require(request(route, jar=guest, binary=True, header="content-type", accept="image/webp") == (status, contents, content_type),
                "A repeat request changed the WebP result.")
        require(request(route, jar=guest, binary=True, header="content-type", accept="image/jpeg") == (200, data, "image/png"),
                "A client without WebP did not receive the exact fallback.")
        require(request(route, jar=guest, binary=True, head=True, header="content-length", accept="image/webp")
                [2] == str(len(contents)), "HEAD did not describe the selected WebP representation.")
        require(request(route, {}, jar=guest, header="allow")[-1] == "GET, HEAD", "The preview route accepted POST.")
    require(fallbacks[0] == fallbacks[1] and struct.unpack_from(">II", fallbacks[0], 16) == (80, 53),
            "Gallery and ACP did not use the same fallback with gallery dimensions.")
    status, album, _ = request("/categories.php?cat_id=1921", jar=guest)
    require(status == 200 and album.count('<source type="image/webp"') == 2, "The album lacked both generated preview options.")

    target = "/thumbnail.php?image_id=" + files[0][0]
    for column in ("auth_viewcat", "auth_viewimage"):
        query(f"UPDATE fixture_categories SET {column}=9 WHERE cat_id=1921;")
        require(request(target, jar=guest, accept="image/webp")[0] == 404
                and request(target, jar=member, accept="image/webp")[0] == 404
                and request(target, binary=True, accept="image/webp")[0] == 200,
                f"A cached derivative bypassed {column} or denied the administrator.")
        query(f"UPDATE fixture_categories SET {column}=0 WHERE cat_id=1921;")
    query("UPDATE fixture_images SET image_active=0 WHERE image_id=" + files[0][0] + ";")
    require(request(target, jar=guest, accept="image/webp")[0] == 404
            and request(target, accept="image/webp")[0] == 404, "An inactive image retained a WebP response.")
    require(request("/cache/thumb-webp." + str(int(files[0][0]) % 128), jar=guest)[0] == 403,
            "The private WebP cache is directly accessible.")
    version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
    print(f"PHP {version}: WebP, fallback, ACP and gallery uploads, moderation and permissions passed.")


def check_published_image_create(request, query, site, read_only, database=None):
    route = "/admin/images.php"
    form_route = route + "?action=addimages&num_newimages=2"
    save_route = route + "?action=saveimages"
    category = "1851"
    name = "Batch north & coast"
    second = "Batch evening"
    rows = "FROM fixture_images WHERE cat_id=1851"
    tag_schema = query("SHOW TABLES LIKE 'fixture_fourcms_tags';") == "fixture_fourcms_tags"

    def tag_assignments():
        return query("SELECT i.image_name,t.name,m.position FROM fixture_images i "
                     "JOIN fixture_fourcms_image_tags m USING(image_id) JOIN fixture_fourcms_tags t ON t.id=m.tag_id "
                     "WHERE i.cat_id=1851 ORDER BY i.image_name,m.position;")

    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description) VALUES (1851,'Batch category','');")
    media = site / "data/media/1851"
    thumbs = site / "data/thumbnails/1851"
    png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGNQCYr6csSUQTUj6cfbEwAlpAZaViqlXgAAAABJRU5ErkJggg==")
    source = site / "data/media/batch-image.png"
    preview = site / "data/thumbnails/batch-preview.png"
    second_source = site / "data/media/batch-second.png"
    second_preview = site / "data/thumbnails/batch-second-thumb.png"
    uploads = retry_uploads = None
    if not read_only:
        for directory in (media, thumbs):
            directory.mkdir()
            directory.chmod(0o777)
        for path in (source, preview, second_source, second_preview):
            path.write_bytes(png)
        (media / source.name).write_bytes(b"existing file")
        uploads = {"file_1": f"/var/www/html/data/media/{source.name}",
                   "thumb_file_1": f"/var/www/html/data/thumbnails/{preview.name}",
                   "file_2": f"/var/www/html/data/media/{second_source.name}",
                   "thumb_file_2": f"/var/www/html/data/thumbnails/{second_preview.name}"}
        retry_uploads = {"file_1": uploads["file_2"], "thumb_file_1": uploads["thumb_file_2"]}

    def fields(page):
        values = {key: FormValue(key, page).value for key in ("__csrf", "batch_ticket", "num_newimages")}
        context = FormValue("batch_context", page).value
        if context is not None:
            values["batch_context"] = context
        return values

    def follow(location):
        target = urlsplit(urljoin(save_route, location))
        require(target.path == route and "batch_receipt=" in target.query,
                f"The batch redirected outside the ACP creation receipt. {location}")
        return target.path + "?" + target.query

    def with_busy_writer(form, form_uploads):
        key = hashlib.sha256(b"fresh_setup:4cms-review:fixture_images_temp").hexdigest()
        with subprocess.Popen(["docker", "exec", "-i", database, "sh", "-ec",
                               'exec mariadb --unbuffered --skip-column-names -u "$MARIADB_USER" '
                               '--password="$MARIADB_PASSWORD" "$MARIADB_DATABASE"'],
                              stdin=subprocess.PIPE, stdout=subprocess.PIPE, text=True) as locker:
            try:
                locker.stdin.write(f"SELECT GET_LOCK('{key}', 0);\n")
                locker.stdin.flush()
                require(locker.stdout.readline().strip() == "1", "The batch fixture could not hold the writer lock.")
                return request(save_route, form, uploads=form_uploads)
            finally:
                locker.stdin.close()

    def check_receipt_editor(page, position, title, receipt):
        link = re.search(r'<a [^>]*href="([^"]*)"[^>]*aria-label="Edit · Image ' + str(position) + r'"', page)
        require(link is not None, f"The edit link did not identify batch image {position}.")
        target = urlsplit(urljoin(route, html.unescape(link[1])))
        params = parse_qs(target.query)
        require(target.path == route and params.get("action") == ["editimage"],
                f"The edit link for batch image {position} did not point to the ACP editor.")
        status, editor, _ = request(target.path + "?" + target.query)
        require(status == 200 and FormValue("image_name", editor).value == title,
                f"The link for batch image {position} did not open the corresponding saved image.")
        back = re.search(r'<a [^>]*href="([^"]*)"[^>]*>Back to batch</a>', editor)
        expected_anchor = "image-create-entry-1" if FormValue("batch_ticket", page).value else "image-create-results"
        require(back and follow(html.unescape(back[1])) == receipt
                and urlsplit(html.unescape(back[1])).fragment == expected_anchor,
                "The saved image editor did not return to the same batch and visible section.")
        edit_action = re.search(r'<form class="fourcms-image-edit-form"[^>]+action="([^"]+)"', editor)
        require(edit_action is not None, "The batch image editor had no save action.")
        status, _, receipt_location = request(urljoin(route, html.unescape(edit_action[1])), {
            "image_id": params["image_id"][0], "image_name": title,
            "revision": FormValue("revision", editor).value, "__csrf": FormValue("__csrf", editor).value,
        }, header="location")
        saved = urlsplit(urljoin(route, receipt_location))
        require(status == 302 and saved.fragment == "image-edit-response",
                "Saving from the batch did not redirect to the focused receipt.")
        _, saved_editor, _ = request(saved.path + "?" + saved.query)
        receipt_html = saved_editor.partition('id="image-edit-response"')[2].partition('</div>')[0]
        back = re.search(r'<a [^>]*href="([^"]*)"[^>]*>Back to batch</a>', receipt_html)
        require(back and follow(html.unescape(back[1])) == receipt
                and urlsplit(html.unescape(back[1])).fragment == expected_anchor,
                "The focused save receipt lost the batch and its pending or completed section.")
        _, returned, _ = request(receipt)
        return returned

    try:
        require(request(save_route)[0] == 405, "Direct creation accepted GET.")
        require(request(route + "?action=addimages&batch_receipt[]=1")[0] == 410,
                "An invalid receipt did not show an expired batch.")
        require(request(route + "?action=addimages&num_newimages=11")[0] == 400,
                "The direct creation form exceeded the supported batch size.")
        status, scoped, _ = request(form_route + "&cat_id=" + category)
        require(status == 200 and 'name="cat_id" value="1851"' in scoped
                and scoped.count('<option value="1851" selected') == 2
                and re.search(r'action="[^"]*action=saveimages&amp;retry_count=2&amp;retry_category=1851', scoped),
                "The category shortcut did not preselect the destination for each image.")
        require(request(form_route + "&cat_id[]=1851")[0] == 404
                and request(form_route + "&cat_id=999999")[0] == 404,
                "The upload entry point accepted an invalid or unavailable category.")
        status, form, cache = request(form_route)
        initial = fields(form)
        require(status == 200 and "no-store" in cache and all(initial.values())
                and initial["num_newimages"] == "2" and 'name="file_2"' in form
                and 'name="remote_thumb_file_2"' in form and '<table' not in form
                and 'data-fourcms-upload-status="Submitting images.' in form
                and 'templates/fourcms-upload-status.js' in form
                and form.count('data-fourcms-keywords="image-edit-image_keywords_') == 2
                and len(re.findall(r'type="checkbox" id="image-edit-image_(?:active|allow_comments)_[12]"', form)) == 4,
                "The ACP did not render two modern and protected image forms.")
        posted = fields(scoped) | {
            "image_name_1": name, "image_name_2": second, "cat_id_1": category, "cat_id_2": category,
            "remote_file_1": "https://example.invalid/test.png" if read_only else "",
            "remote_thumb_file_1": "https://example.invalid/test-thumb.png" if read_only else "",
            "remote_file_2": "https://example.invalid/another.png" if read_only else "", "user_id_2": "-1",
            "image_active_2": "0", "image_allow_comments_2": "0",
            "image_keywords_1": "batchtestingword", "image_keywords_2": "batchretryword",
        }
        missing_csrf = {key: value for key, value in posted.items() if key != "__csrf"}
        require(request(save_route, missing_csrf, uploads=uploads)[0] == 403,
                "Direct creation accepted a POST without its CSRF token.")
        status, limited, _ = request(save_route, posted, uploads={"file_2": OVERSIZED_FILE})
        require(status == 422 and f'id="image-edit-file_2-error">{FILE_LIMIT_MESSAGE}' in limited
                and 'data-entry-error' in limited and query("SELECT COUNT(*) " + rows) == "0",
                "Batch creation did not identify the image field that exceeded the PHP file limit.")
        posted |= fields(limited)
        incomplete = posted | {"image_name_2": ""}
        del incomplete["cat_id_1"]
        status, invalid, _ = request(save_route, incomplete, uploads=uploads)
        require(status == 422 and name.replace("&", "&amp;") in invalid and 'aria-invalid="true"' in invalid
                and 'name="cat_id" value="1851"' in invalid
                and re.search(r'<select[^>]*name="cat_id_1"[^>]*aria-invalid="true"', invalid)
                and query("SELECT COUNT(*) " + rows) == "0",
                "Batch validation did not retain the draft or ran writes before validation.")
        posted |= fields(invalid)
        if database is not None:
            status, busy, _ = with_busy_writer(posted, uploads)
            require(status == 503 and fields(busy)["batch_ticket"] == posted["batch_ticket"]
                    and name.replace("&", "&amp;") in busy and query("SELECT COUNT(*) " + rows) == "0",
                    "A busy writer discarded the batch or made changes before acquiring its lock.")
        query("DELIMITER //\n"
              "CREATE TRIGGER reject_batch_image AFTER INSERT ON fixture_images FOR EACH ROW "
              "BEGIN IF NEW.image_name = 'Batch evening' THEN "
              "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'batch fixture'; END IF; END//\n"
              "DELIMITER ;\n")
        try:
            status, _, location = request(save_route, posted, uploads=uploads, header="location")
            require(status == 303, f"The partly rejected batch returned HTTP {status} instead of a receipt.")
            require(urlsplit(location).fragment == "image-create-entry-1",
                    "The partial receipt did not lead to the first pending image.")
        finally:
            query("DROP TRIGGER reject_batch_image;")
        receipt = follow(location)
        status, body, _ = request(receipt)
        retry = fields(body)
        expected_sections = {
            "successful result": "Image added",
            "retry message": "The image was not created",
            "successful position": "<strong>Image 1</strong>",
            "pending position": 'id="create-image-row-1">Image 2</h2>',
            "category context": 'name="cat_id" value="1851"',
        }
        missing = [label for label, marker in expected_sections.items() if marker not in body]
        pending_title = FormValue("image_name_1", body).value
        persisted = query("SELECT COUNT(*) " + rows)
        require(status == 200 and not missing and retry['num_newimages'] == '1' and pending_title == second
                and 'name="image_name_2"' not in body and persisted == "1",
                "The receipt did not separate the successful row from the safely rejected row. "
                f"HTTP {status}, missing {missing}, remaining {retry['num_newimages']}, "
                f"draft {pending_title!r}, persisted {persisted}.")
        require(body.index('id="image-create-entry-1"') < body.index('id="image-create-results"')
                and 'target="_blank" rel="noopener" aria-describedby="image-create-editor-hint"' in body
                and html.escape(name) in body,
                "The receipt did not put pending work before named, secondary result actions.")
        returned = check_receipt_editor(body, 1, name, receipt)
        require(fields(returned)["batch_ticket"] == retry["batch_ticket"]
                and FormValue("batch_context", returned).value == retry["batch_context"]
                and FormValue("image_name_1", returned).value == second
                and request(save_route, posted, uploads=uploads)[0] == 409,
                "Reading the receipt lost draft inputs or allowed an old submission to be reused.")
        require(query("SELECT COUNT(*) FROM fixture_wordmatch JOIN fixture_wordlist USING (word_id) "
                      "JOIN fixture_images USING (image_id) WHERE cat_id=1851 AND word_text='batchtestingword';") == "1",
                "A verified image was not indexed from its stored metadata.")
        if tag_schema:
            require(tag_assignments() == f"{name}\tbatchtestingword\t0"
                    and query("SELECT COUNT(*) FROM fixture_fourcms_tags WHERE name='batchretryword';") == "0",
                    "The failed row left a tag or the successful row lost its assignment.")
        if not read_only:
            require((media / source.name).read_bytes() == b"existing file"
                    and (media / "batch-image_2.png").read_bytes() == png
                    and (thumbs / "batch-image_2.png").read_bytes() == png
                    and not (media / second_source.name).exists() and not (thumbs / second_source.name).exists(),
                    "The local batch altered the original, mismatched paired filenames, or left files for a rejected row.")
        retry |= fields(returned) | {key[:-1] + "1": value for key, value in posted.items() if key.endswith("_2")}
        if database is not None:
            edited = second + " during lock contention"
            status, busy, _ = with_busy_writer(retry | {"image_name_1": edited}, retry_uploads)
            _, reopened, _ = request(receipt)
            require(status == 503 and fields(busy)["batch_ticket"] == retry["batch_ticket"]
                    and FormValue("image_name_1", reopened).value == edited
                    and query("SELECT COUNT(*) " + rows) == "1",
                    "Lock contention lost the current draft or wrote a second image.")
            retry |= fields(reopened)
        status, invalid, _ = request(save_route, retry | {"image_name_1": ""}, uploads=retry_uploads)
        require(status == 422 and 'id="create-image-row-1">Image 2</h2>' in invalid,
                "Validation renumbered the remaining image.")
        current = fields(invalid)
        _, reopened, _ = request(receipt)
        require(fields(reopened)["batch_ticket"] == current["batch_ticket"]
                and FormValue("batch_context", reopened).value == current["batch_context"]
                and FormValue("image_name_1", reopened).value == "",
                "Reopening the batch lost the latest validated form.")
        require(request(save_route, retry, uploads=retry_uploads)[0] == 409,
                "The form token from before validation could still write.")
        retry |= fields(reopened)
        status, _, location = request(save_route, retry, uploads=retry_uploads, header="location")
        require(status == 303 and follow(location) == receipt and urlsplit(location).fragment == "image-create-results",
                "The remaining row could not finish the same batch.")
        _, body, _ = request(receipt)
        require("Image added" in body and '<strong>Image 2</strong>' in body and 'name="batch_ticket"' not in body and 'name="cat_id" value="1851"' in body
                and query("SELECT CONCAT(user_id, ':', image_active, ':', image_allow_comments) "
                          + rows + " AND image_name='Batch evening';") == "-1:0:0",
                "Retry did not preserve the owner and visibility choices.")
        if tag_schema:
            require(tag_assignments().splitlines() == [f"{second}\tbatchretryword\t0", f"{name}\tbatchtestingword\t0"],
                    "Retry did not assign the tag to the original pending image position.")
        require('<strong>Image 1</strong>' in body and html.escape(name) in body and html.escape(second) in body
                and request(save_route, retry, uploads=retry_uploads)[0] == 409,
                "The complete receipt lost the prior result or accepted a replay.")
        check_receipt_editor(body, 2, second, receipt)
    finally:
        query("DELETE m FROM fixture_wordmatch m JOIN fixture_images i USING (image_id) WHERE i.cat_id=1851;"
              "DELETE FROM fixture_wordlist WHERE word_text IN ('batchtestingword','batchretryword');"
              "DELETE FROM fixture_images WHERE cat_id=1851;"
              "DELETE FROM fixture_categories WHERE cat_id=1851;")
        if tag_schema:
            query("DELETE FROM fixture_fourcms_tags WHERE name IN ('batchtestingword','batchretryword');")
        if not read_only:
            for path in (source, preview, second_source, second_preview, media / source.name,
                         media / "batch-image_2.png", thumbs / "batch-image_2.png", media / second_source.name,
                         thumbs / second_source.name):
                path.unlink(missing_ok=True)
            media.rmdir()
            thumbs.rmdir()


def check_published_image_delete(request, query, site, read_only):
    route = "/admin/images.php"
    prepare = route + "?action=removeimage"
    remove = route + "?action=deleteimage"
    results = route + "?action=findimages&image_name=Removal%20fixture"
    media = site / "data/media/1857"
    thumbs = site / "data/thumbnails/1857"
    png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGNQCYr6csSUQTUj6cfbEwAlpAZaViqlXgAAAABJRU5ErkJggg==")
    for directory in (media, thumbs):
        directory.mkdir()
        directory.chmod(0o777)
    for path in (media / "shared.png", media / "linked.png", media / "remain.png", thumbs / "unique.png"):
        path.write_bytes(png)
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description) VALUES (1857,'Removal category','');"
          "INSERT INTO fixture_users (user_id,user_name,user_email,user_comments,user_level) "
          "VALUES (1857,'removalfixture','removal@example.invalid',2,2);"
          "INSERT INTO fixture_images (image_id,cat_id,user_id,image_name,image_description,image_keywords,"
          "image_active,image_comments,image_media_file,image_thumb_file) "
          "VALUES (1857,1857,1,'Removal fixture & first','','',1,1,'shared.png','unique.png'),"
          "(1858,1857,1,'Removal fixture second','','',1,1,'linked.png','https://fixture.invalid/external.png'),"
          "(1859,1857,1,'Retained fixture','','',1,0,'shared.png',''),"
          "(1860,1857,1,'Removal fixture preserve','','',1,0,'remain.png','');"
          "INSERT INTO fixture_images_temp (image_id,cat_id,image_name,image_description,image_keywords,image_media_file) "
          "VALUES (1857,1857,'Pending linked reference','','','data/media/1857/linked.png');"
          "INSERT INTO fixture_comments (comment_id,image_id,user_id,user_name,comment_headline,comment_text) "
          "VALUES (1857,1857,1857,'removalfixture','First comment','Fixture'),"
          "(1858,1858,1857,'removalfixture','Second comment','Fixture');"
          "INSERT INTO fixture_postcards (postcard_id,image_id,postcard_message) "
          "VALUES (REPEAT('b',32),1857,'First card'),(REPEAT('c',32),1858,'Second card');"
          "INSERT INTO fixture_wordlist (word_text) VALUES ('removableword'),('sharedfixtureword');"
          "INSERT INTO fixture_wordmatch (image_id,word_id,name_match) "
          "SELECT 1857,word_id,1 FROM fixture_wordlist WHERE word_text='removableword' "
          "UNION ALL SELECT 1858,word_id,1 FROM fixture_wordlist WHERE word_text='sharedfixtureword' "
          "UNION ALL SELECT 1859,word_id,1 FROM fixture_wordlist WHERE word_text='sharedfixtureword';"
          "INSERT INTO fixture_lightboxes (lightbox_id,user_id,lightbox_lastaction,lightbox_image_ids) "
          "VALUES ('removal-lightbox',1857,1700000000,'01857 1859 1858'),"
          "('removal-lightbox',1857,1700000000,'01857 1859 1858'),"
          "('removal-lightbox',1857,1700000000,'1860 01857'),"
          "('removal-unrelated',1857,1700000000,'91857 1859');")

    def tokens(page, ids=("1857", "1858"), mode="1"):
        return {key: FormValue(key, page).value for key in ("__csrf", "revision")} | {
            "deleteimages[]": ids, "delfromserver": mode,
        }

    def follow(location):
        target = urlsplit(urljoin(remove, location))
        require(target.path == route and "delete_receipt" in target.query and target.fragment == "image-delete-response",
                "The deletion did not direct the administrator to its receipt.")
        return target.path + "?" + target.query

    try:
        require(request(remove + "&image_id=1857")[0] == 405, "Direct removal accepted GET.")
        status, page, _ = request(results)
        token = FormValue("__csrf", page).value
        require(status == 200 and token and "Removal fixture &amp; first" in page,
                "The selected images were not reachable through the existing search.")
        action = re.search(r'<form class="fourcms-images-results"[^>]+action="([^"]+)"', page)
        require(action and "source=" in action[1], "The batch form did not identify its source list.")
        single_link = re.search(r'href="([^"]*action=removeimage&amp;image_id=1857&amp;source=[a-f0-9]{32})"', page)
        require(single_link, "The single-image action did not identify its source list.")
        _, single_confirmation, _ = request(urljoin(route, html.unescape(single_link[1])))
        require('return_image=1857#image-search-return">Cancel</a>' in single_confirmation,
                "Canceling a single-image confirmation did not link back to its exact row.")
        filtered_prepare = urljoin(route, html.unescape(action[1]))
        status, one_selected, _ = request(filtered_prepare, {"__csrf": token, "deleteimages[]": ["1857"]})
        require(status == 200 and 'return_image=1857#image-search-return">Cancel</a>' in one_selected,
                "A one-image selection from the bulk action did not return to its row.")
        require("Removal fixture preserve" in request(route + "?action=findimages&image_name=preserve")[1],
                "The second image search was unavailable.")
        status, confirmation, _ = request(filtered_prepare, {"__csrf": token, "deleteimages[]": ["1857", "1858"]})
        data = tokens(confirmation)
        totals = confirmation.partition('id="image-delete-totals"')[2].partition('</dl>')[0]
        require(status == 200 and data["revision"] and data["__csrf"]
                and "Removal fixture &amp; first" in confirmation and "Removal fixture second" in confirmation
                and "data/thumbnails/1857/unique.png" in confirmation and "external.png" not in confirmation
                and 'image_name=Removal%20fixture' in confirmation
                and 'name="delfromserver"' in confirmation and "Keep all files" in confirmation
                and re.findall(r'<dt>([^<]+)</dt><dd class="mb-0">(\d+)</dd>', totals) == [
                    ("Selected images", "2"), ("Comments", "2"), ("E-cards", "2"),
                ] and '#image-search-results">Cancel</a>' in confirmation,
                "The batch did not produce an exact, local-preview-only confirmation with both file choices.")
        trail, current = acp_trail(confirmation)
        filters = parse_qs(urlsplit(trail[-1][1]).query)
        require(current == "Delete images" and filters.get("action") == ["findimages"]
                and filters.get("image_name") == ["Removal fixture"],
                "The deletion breadcrumb did not return to the same filtered image list.")
        require(request(remove, {key: value for key, value in data.items() if key != "__csrf"})[0] == 403,
                "Published-image deletion accepted missing CSRF.")
        require(request(remove, data | {"deleteimages[]": ["1857", "1859"]})[0] == 400,
                "A confirmation accepted a different set of image IDs.")
        query("UPDATE fixture_comments SET comment_headline='Changed first comment' WHERE comment_id=1857;")
        status, stale, _ = request(remove, data | {"delete_receipt[]": "unrelated-fixture"})
        require(status == 409 and "selection changed" in stale
                and 'id="image-delete-response" tabindex="-1" role="alert"' in stale
                and query("SELECT COUNT(*) FROM fixture_images WHERE image_id IN (1857,1858);") == "2",
                "The administrator could delete after the confirmed dependencies changed.")
        data = tokens(stale)
        (thumbs / "unique.png").write_bytes(png + b"refreshed")
        status, stale_media, _ = request(remove, data)
        require(status == 409 and "selection changed" in stale_media
                and (thumbs / "unique.png").read_bytes() == png + b"refreshed",
                "A later file replacement did not invalidate the confirmation.")
        data = tokens(stale_media)
        query("CREATE TRIGGER reject_batch_image_delete BEFORE DELETE ON fixture_postcards FOR EACH ROW "
              "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'image deletion fixture';")
        try:
            status, failed, _ = request(remove, data)
            require(status == 500 and "Deletion was rolled back" in failed
                    and query("SELECT COUNT(*) FROM fixture_images WHERE image_id IN (1857,1858);") == "2"
                    and query("SELECT COUNT(*) FROM fixture_comments WHERE image_id IN (1857,1858);") == "2"
                    and query("SELECT COUNT(*) FROM fixture_postcards WHERE image_id IN (1857,1858);") == "2"
                    and (thumbs / "unique.png").exists() and (media / "shared.png").exists(),
                    "A failed dependency deletion did not preserve the full batch and its media.")
        finally:
            query("DROP TRIGGER reject_batch_image_delete;")
        data = tokens(failed)
        status, _, location = request(remove, data, header="location")
        require(status == 303, "The confirmed deletion did not redirect to its result.")
        target = follow(location)
        require(request(target, head=True)[0] == 200, "HEAD could not check the deletion receipt.")
        status, receipt, _ = request(target)
        receipt_trail, _ = acp_trail(receipt)
        repeat_status, _, repeat_location = request(target, header="location")
        repeated_filters = parse_qs(urlsplit(repeat_location).query)
        require(status == 200 and "The selected images were deleted" in receipt
                and parse_qs(urlsplit(receipt_trail[-1][1]).query).get("image_name") == ["Removal fixture"]
                and ("Some files require manual review" in receipt) == read_only
                and 'id="image-delete-response" tabindex="-1" role="status"' in receipt
                and ('class="alert alert-warning mb-0 text-break" id="image-delete-response"' in receipt) == read_only
                and repeat_status == 302 and urlsplit(repeat_location).fragment == "image-search-results"
                and repeated_filters.get("image_name") == ["Removal fixture"]
                and request(remove, data)[0] == 409,
                "The deletion receipt did not reflect the filesystem outcome or was reusable.")
        for table in ("images", "comments", "postcards", "wordmatch"):
            require(query(f"SELECT COUNT(*) FROM fixture_{table} WHERE image_id IN (1857,1858);") == "0",
                    f"The deleted images retained rows in {table}.")
        require(query("SELECT user_comments FROM fixture_users WHERE user_id=1857;") == "0"
                and query("SELECT COUNT(*) FROM fixture_wordlist WHERE word_text='removableword';") == "0"
                and query("SELECT COUNT(*) FROM fixture_wordlist WHERE word_text='sharedfixtureword';") == "1"
                and query("SELECT lightbox_image_ids FROM fixture_lightboxes WHERE lightbox_id='removal-lightbox' "
                          "ORDER BY lightbox_image_ids;") == "1859\n1859\n1860"
                and query("SELECT lightbox_image_ids FROM fixture_lightboxes WHERE lightbox_id='removal-unrelated';")
                == "91857 1859",
                "The operation left stale author counts, search words or Lightbox entries.")
        require((media / "shared.png").read_bytes() == png and (media / "linked.png").read_bytes() == png
                and (thumbs / "unique.png").exists() == read_only,
                "The operation changed shared media or misreported cleanup of its dedicated thumbnail.")

        status, keep, _ = request(prepare + "&image_id=1860")
        require(status == 200 and "Removal fixture preserve" in keep, "Single-image confirmation was unavailable.")
        status, _, location = request(remove, tokens(keep, ids=("1860",), mode="0"), header="location")
        require(status == 303 and "The selected images were deleted" in request(follow(location))[1]
                and (media / "remain.png").exists()
                and query("SELECT COUNT(*) FROM fixture_images WHERE image_id=1860;") == "0",
                "The keep-files option did not preserve the file after deleting its record.")
    finally:
        query("DELETE FROM fixture_wordmatch WHERE image_id BETWEEN 1857 AND 1860;"
              "DELETE FROM fixture_wordlist WHERE word_text IN ('removableword','sharedfixtureword');"
              "DELETE FROM fixture_lightboxes WHERE user_id=1857;"
              "DELETE FROM fixture_postcards WHERE image_id IN (1857,1858);"
              "DELETE FROM fixture_comments WHERE comment_id IN (1857,1858);"
              "DELETE FROM fixture_images_temp WHERE image_id=1857;"
              "DELETE FROM fixture_images WHERE image_id BETWEEN 1857 AND 1860;"
              "DELETE FROM fixture_categories WHERE cat_id=1857;"
              "DELETE FROM fixture_users WHERE user_id=1857;")
        for path in (media / "shared.png", media / "linked.png", media / "remain.png", thumbs / "unique.png"):
            path.unlink(missing_ok=True)
        media.rmdir()
        thumbs.rmdir()


def check_media_progress_window(request):
    route = "/admin/progress.php"
    status, guest, _ = request(route, jar="/tmp/acp-progress-guest.cookies")
    require(status == 200 and FormValue("redirect", guest).value == "progress.php"
            and "The result appears" not in guest, "The progress route skipped the ACP sign-in.")
    status, body, cache = request(route)
    require(status == 200 and 'no-store' in cache and 'The result appears on the page' in body
            and 'images.php?action=modifyimages' in body and 'cpstyle.css' not in body,
            "The compatible progress window did not explain where to find real results.")
    token = FormValue("__csrf", request("/admin/home.php")[1]).value
    status, _, allow = request(route, {"__csrf": token}, header="allow")
    require(status == 405 and allow == "GET, HEAD", "The progress route accepted a write.")
    require(request("/admin/fourcms-admin-progress.php")[0] == 404,
            "The progress renderer responded without the ACP entry.")


def check_published_image_import(request, query, site, read_only=False):
    route = "/admin/checkimages.php"
    scan = route + "?action=checkimages&cat_id=1871&subcats=1"
    save = route + "?action=importfiles"
    parent = site / "data/media/1871"
    child = site / "data/media/1872"
    thumbnails = site / "data/thumbnails/1871"
    generated_thumbnails = site / "data/thumbnails/1872"
    for path in (parent, child, thumbnails, generated_thumbnails):
        path.mkdir()
    generated_thumbnails.chmod(0o777)
    original = parent / "parent-ready.png"
    other = child / "child-ready.png"
    matching = thumbnails / "parent-ready.png"
    opted_out = child / "child-opt-out.png"
    png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGNQCYr6csSUQTUj6cfbEwAlpAZaViqlXgAAAABJRU5ErkJggg==")
    linked = parent / "shared alias.png"
    for path in (other, matching, linked, opted_out, parent / "registered.png"):
        path.write_bytes(png)
    original.write_bytes(png + b"first")
    (parent / "invalid.png").write_bytes(b"not an image")
    (parent / "alias.png").symlink_to(original.name)
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_parent_id,cat_description) "
          "VALUES (1871,'Import parent',0,''),(1872,'Import child',1871,'');"
          "INSERT INTO fixture_images (cat_id,image_name,image_description,image_keywords,image_media_file,image_download_url) "
          "VALUES (1871,'Existing import fixture','','','registered.png','data/media/1871/shared&#32;alias.png');")

    def index(body, name):
        match = re.search(r'name="title\[(\d+)\]"[^>]*\svalue="' + re.escape(name) + '"', body)
        require(match is not None, f"The preview did not offer the expected file {name}.")
        return match[1]

    def form(body, titles):
        data = {field: FormValue(field, body).value for field in ("__csrf", "import_ticket")}
        indices = {index(body, name): title for name, title in titles.items()}
        return data | {"selected[]": list(indices)} | {f"title[{key}]": value for key, value in indices.items()}

    def receipt(data):
        status, _, location = request(save, data, header="location")
        require(status == 303, f"The import returned HTTP {status} instead of its receipt.")
        target = urlsplit(urljoin(save, location))
        require(target.path == route and "import_receipt=" in target.query
                and target.fragment == "image-import-response", "The redirect did not point to the import result.")
        destination = target.path + "?" + target.query
        status, body, _ = request(destination)
        require(status == 200 and body.count('id="image-import-response"') == 1
                and request(destination)[0] == 409,
                "The receipt lacked a unique jump target or could be reused.")
        return body

    try:
        require(request(save)[0] == 405 and request(route + "?action=savenewimages")[0] == 405,
                "An import writer accepted GET.")
        require(request(route + "?showthumb=alias.png&cat_id=1871")[0] == 404,
                "The classic preview followed a symbolic link.")
        status, initial, _ = request(route)
        require(status == 200 and "classic=1" in initial and 'name="cat_id"' in initial
                and 'checkimages.php#image-import-response' in initial
                and 'id="image-import-response"' not in initial,
                "The Add images menu did not open the modern import scan.")
        status, classic, _ = request(route + "?classic=1")
        require(status == 200 and 'name="num_newimages"' in classic and 'name="iptc_name"' in classic,
                "The advanced import controls became unavailable.")
        token = FormValue("__csrf", classic).value
        status, classic_scan, _ = request(route, {"action": "checkimages", "__csrf": token,
                                                  "cat_id_p": "1871", "num_newimages": "30",
                                                  "detailed": "0", "subcats": "0"})
        require(status == 200 and "parent-ready.png" in classic_scan
                and 'name="auto_resize"' not in classic_scan and 'name="annotate"' not in classic_scan,
                "The advanced scan lost its files or offered a change to the original.")
        for flag in ("auto_resize", "annotate", "big"):
            require(request(route + "?action=savenewimages", {"__csrf": token, flag: "1",
                    "num_newimages": "1"})[0] == 400, f"The advanced importer allowed {flag} on originals.")
        require(request(route + "?action=savenewimages", {"__csrf": token, "num_newimages": "1",
                                                         "addimage_1": "0.0"})[0] == 400,
                "The advanced importer accepted a noncanonical selection value.")
        require(request(route + "?action=savenewimages", {"__csrf": token, "num_newimages": "1", "addimage_1": "1",
                                                         "old_cat_id_1": "1871", "cat_id_1": "1871",
                                                         "image_media_file_1": " parent-ready.png"})[0] == 400,
                "The advanced importer accepted a source name with leading whitespace.")
        status, parent_scan, _ = request(route + "?action=checkimages&cat_id=1871")
        require(status == 200 and 'data-fourcms-media-pending=' in parent_scan
                and "parent-ready.png" in parent_scan and "child-ready.png" not in parent_scan,
                "A single-category scan included child files.")
        status, preview, _ = request(scan)
        require(status == 200 and preview.count('id="image-import-response"') == 1
                and 'action=importfiles#image-import-response' in preview
                and all(name in preview for name in ("registered.png", "invalid.png", "alias.png", "shared alias.png"))
                and preview.count('name="selected[]"') == 3 and 'id="image-import-preview-limit"' not in preview
                and 'Thumbnail available' in preview and 'Thumbnail missing' in preview
                and re.search(r'name="generate_thumbnails"[^>]* checked>', preview)
                and not list(generated_thumbnails.iterdir())
                and query("SELECT COUNT(*) FROM fixture_images WHERE cat_id IN (1871,1872);") == "1",
                "The scan did not distinguish existing, invalid and linked files from its ready set.")
        classic_entry = re.search(r'href="([^"]*checkimages\.php\?classic=1[^"]*)"', preview)
        require(classic_entry is not None, "The preview lost its link to the advanced form.")
        classic_target = urlsplit(urljoin(route, html.unescape(classic_entry[1])))
        classic_path = classic_target.path + "?" + classic_target.query
        status, scoped_classic, _ = request(classic_path)
        require(status == 200 and re.search(r'<option(?=[^>]*\bvalue="?1871"?)(?=[^>]*\bselected)[^>]*>', scoped_classic)
                and re.search(r'<input[^>]*name="subcats"[^>]*checked', scoped_classic)
                and 'parent-ready.png' not in scoped_classic and 'child-ready.png' not in scoped_classic
                and query("SELECT COUNT(*) FROM fixture_images WHERE cat_id IN (1871,1872);") == "1",
                "The advanced form lost the selected scope or started a scan on opening.")
        status, unavailable_classic, _ = request(route + "?classic=1&cat_id[]=1871&subcats=1")
        require(status == 200 and not re.search(r'<input[^>]*name="subcats"[^>]*checked', unavailable_classic)
                and 'parent-ready.png' not in unavailable_classic,
                "Invalid classic scope settings changed the default form.")
        status, bad_option, _ = request(save, form(preview, {"child-ready": "Invalid option"}) | {"generate_thumbnails[]": "1"})
        require(status == 422 and "Review the thumbnail option" in bad_option and not list(generated_thumbnails.iterdir()),
                "A malformed thumbnail choice started writes.")
        parent_index = index(preview, "parent-ready")
        child_index = index(preview, "child-ready")
        invalid = form(preview, {"parent-ready": "Parent & editable", "child-ready": ""})
        status, correction, _ = request(save, invalid)
        require(status == 422 and 'role="alert" id="image-import-response" tabindex="-1"' in correction
                and "Review the marked image titles." in correction
                and f'aria-invalid="true" aria-describedby="image-import-title-error-{child_index}"' in correction
                and f'id="image-import-title-error-{child_index}"' in correction
                and FormValue(f"title[{parent_index}]", correction).value == "Parent & editable"
                and FormValue(f"title[{child_index}]", correction).value == ""
                and FormValue("import_ticket", correction).value == invalid["import_ticket"]
                and not re.search(r'name="generate_thumbnails"[^>]* checked>', correction)
                and query("SELECT COUNT(*) FROM fixture_images WHERE cat_id IN (1871,1872);") == "1",
                "A title error discarded valid edits, lost its field association or wrote part of the selection.")
        for selected_index in (parent_index, child_index):
            require(re.search(r'<input[^>]*id="image-import-select-' + selected_index + r'"[^>]* checked>', correction),
                    "A title error cleared an import selection.")
        unusable = invalid | {f"title[{child_index}]": "Title with\x01 a control character"}
        status, correction, _ = request(save, unusable)
        require(status == 422 and FormValue(f"title[{child_index}]", correction).value == "",
                "An unusable title was replaced with a valid default instead of requesting a correction.")
        stale = form(preview, {"parent-ready": "importfixtureunique"})
        require(request(save, {key: value for key, value in stale.items() if key != "__csrf"})[0] == 403,
                "The media import accepted a POST without CSRF.")
        original.write_bytes(png + b"other")
        require("The file or category changed" in receipt(stale)
                and query("SELECT COUNT(*) FROM fixture_images WHERE image_name='importfixtureunique';") == "0",
                "The importer registered a file that changed after preview.")
        _, first, _ = request(scan)
        _, duplicate, _ = request(scan)
        selected = form(first, {"parent-ready": "importfixtureunique", "child-ready": "Reject import fixture"}) | {"generate_thumbnails": "1"}
        query("DELIMITER //\nCREATE TRIGGER reject_image_import AFTER INSERT ON fixture_images FOR EACH ROW "
              "BEGIN IF NEW.image_name = 'Reject import fixture' THEN "
              "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'import fixture'; END IF; END//\nDELIMITER ;\n")
        try:
            body = receipt(selected)
        finally:
            query("DROP TRIGGER reject_image_import;")
        require("Image added" in body and "The image was not created" in body
                and query("SELECT CONCAT(image_media_file, '|', image_thumb_file) FROM fixture_images "
                          "WHERE image_name='importfixtureunique';") == "parent-ready.png|parent-ready.png"
                and query("SELECT COUNT(*) FROM fixture_images WHERE image_name='Reject import fixture';") == "0",
                "The import did not distinguish a verified record from a compensated failure.")
        require(query("SELECT COUNT(*) FROM fixture_images i JOIN fixture_wordmatch m USING (image_id) "
                      "JOIN fixture_wordlist w USING (word_id) "
                      "WHERE i.cat_id=1871 AND w.word_text='importfixtureunique';") == "1"
                and original.read_bytes() == png + b"other" and other.read_bytes() == png
                and matching.read_bytes() == png,
                "The import altered source bytes or failed to build the verified search index.")
        data = form(duplicate, {"parent-ready": "Another import fixture"})
        require("The image is already registered" in receipt(data)
                and request(save, selected)[0] == 409
                and query("SELECT COUNT(*) FROM fixture_images WHERE cat_id IN (1871,1872);") == "2",
                "A second preview or retry produced a duplicate record.")
        defaults = query("SELECT setting_value FROM fixture_settings WHERE setting_name='auto_thumbnail_dimension';")
        query("UPDATE fixture_settings SET setting_value='1' WHERE setting_name='auto_thumbnail_dimension';")
        try:
            _, current, _ = request(scan)
            created = receipt(form(current, {"child-ready": "Generate import thumbnail", "child-opt-out": "Generate second thumbnail"})
                              | {"generate_thumbnails": "1"})
            require(created.count("Image added") == 2, "The default thumbnail option blocked image registration.")
            generated = query("SELECT image_thumb_file FROM fixture_images WHERE image_name='Generate import thumbnail';")
            if read_only:
                require(generated == "" and "The thumbnail could not be generated" in created,
                        "A failed thumbnail reported a saved preview or hid its failure.")
            else:
                require(re.fullmatch(r"thumb-import-[0-9a-f]{24}\.png", generated)
                        and struct.unpack_from(">II", (generated_thumbnails / generated).read_bytes(), 16) == (1, 1),
                        "An imported image missed its generated thumbnail or the current gallery size.")
            require(other.read_bytes() == png and opted_out.read_bytes() == png and matching.read_bytes() == png,
                    "Generating thumbnails changed original media or a supplied thumbnail.")
        finally:
            query(f"UPDATE fixture_settings SET setting_value='{int(defaults)}' WHERE setting_name='auto_thumbnail_dimension';")
        skipped_source = child / "child-unchecked.png"
        skipped_source.write_bytes(png)
        try:
            _, current, _ = request(scan)
            before_skip = set(generated_thumbnails.iterdir())
            receipt(form(current, {"child-unchecked": "No generated thumbnail"}))
            require(query("SELECT CONCAT(image_media_file,'|',image_thumb_file) FROM fixture_images "
                          "WHERE image_name='No generated thumbnail';") == "child-unchecked.png|"
                    and skipped_source.read_bytes() == png and set(generated_thumbnails.iterdir()) == before_skip,
                    "The unchecked option generated a file or altered the source.")
        finally:
            skipped_source.unlink()
        # Preview caps must describe displayed files without altering registration limits.
        extra_id = 1873
        extra = site / f"data/media/{extra_id}"
        extra.mkdir()
        query(f"INSERT INTO fixture_categories (cat_id,cat_name,cat_description) "
              f"VALUES ({extra_id},'Large import fixture','');")
        try:
            extra_scan = route + f"?action=checkimages&cat_id={extra_id}"
            for number in range(51):
                (extra / f"fixture-{number:02d}.png").write_bytes(png)
            status, limited, _ = request(extra_scan)
            require(status == 200 and limited.count('name="selected[]"') == 50
                    and 'id="image-import-preview-limit"' in limited,
                    "The import did not explain its limit for importable files.")
            status, correction, _ = request(save, {"__csrf": FormValue("__csrf", limited).value,
                                                    "import_ticket": FormValue("import_ticket", limited).value})
            require(status == 422 and 'id="image-import-preview-limit"' in correction,
                    "Correcting a capped preview lost the limit information.")
            for path in extra.glob("*.png"):
                path.unlink()
            for number in range(51):
                (extra / f"fixture-{number:02d}.png").write_bytes(b"not an image")
            status, limited, _ = request(extra_scan)
            require(status == 200 and 'name="selected[]"' not in limited
                    and limited.count('id="image-import-name-') == 50
                    and 'id="image-import-preview-limit"' in limited,
                    "The import did not explain its limit for skipped files.")
        finally:
            for path in extra.iterdir():
                path.unlink()
            extra.rmdir()
            query(f"DELETE FROM fixture_categories WHERE cat_id={extra_id};")
    finally:
        query("DELETE m FROM fixture_wordmatch m JOIN fixture_images i USING (image_id) WHERE i.cat_id IN (1871,1872);"
              "DELETE FROM fixture_wordlist WHERE word_text='importfixtureunique';"
              "DELETE FROM fixture_images WHERE cat_id IN (1871,1872);"
              "DELETE FROM fixture_categories WHERE cat_id IN (1871,1872);")
        for path in (original, other, matching, linked, opted_out, parent / "registered.png", parent / "invalid.png", parent / "alias.png"):
            path.unlink()
        for path in generated_thumbnails.iterdir():
            path.unlink()
        for path in (parent, child, thumbnails, generated_thumbnails):
            path.rmdir()


def check_thumbnailer(request, query, site, read_only):
    route = "/admin/thumbnailer.php"
    scan = route + "?action=checkthumbnails&cat_id=1881&num_newimages=10"
    save = route + "?action=createthumbnails"
    media = site / "data/media/1881"
    thumbs = site / "data/thumbnails/1881"
    for folder in (media, thumbs):
        folder.mkdir()
        folder.chmod(0o777)
    png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVR4nGNQCYr6csSUQTUj6cfbEwAlpAZaViqlXgAAAABJRU5ErkJggg==")
    source = media / "thumbnail-source.png"
    preserved = thumbs / "existing.png"
    source.write_bytes(png)
    preserved.write_bytes(png)
    unsuitable_thumb = thumbs / "not-a-file.png"
    unsuitable_thumb.mkdir()
    (media / "bad.png").write_bytes(b"not raster data")
    (media / "zero.png").write_bytes(png[:16] + b"\x00" * 4 + png[20:])
    (media / "large.png").write_bytes(png)
    with (media / "large.png").open("r+b") as candidate:
        candidate.truncate(64 * 1024 * 1024 + 1)
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description) VALUES (1881,'Thumbnail fixture','');"
          "INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_media_file,image_thumb_file) "
          "VALUES (1881,1881,'Local thumbnail fixture','','','thumbnail-source.png',''),"
          "(1882,1881,'Existing thumbnail fixture','','','thumbnail-source.png','existing.png'),"
          "(1883,1881,'External thumbnail fixture','','','https://fixture.invalid/unfetched.png',''),"
          "(1884,1881,'Invalid thumbnail fixture','','','bad.png',''),"
          "(1885,1881,'Large thumbnail fixture','','','large.png',''),"
          "(1886,1881,'Zero dimension fixture','','','zero.png',''),"
          "(1888,1881,'Missing source fixture','','','missing.png',''),"
          "(1889,1881,'Unusable preview path','','','thumbnail-source.png','not-a-file.png');")

    def get_form():
        status, body, _ = request(scan)
        form = {key: FormValue(key, body).value for key in ("__csrf", "thumbnail_ticket")}
        require(status == 200 and all(form.values()) and 'data-fourcms-media-pending=' in body
                and 'name="image_list[1881]"' in body and 'id="thumbnail-preview-limit"' not in body
                and body.count('id="thumbnail-response"') == 1
                and 'action=createthumbnails#thumbnail-response' in body
                and all(f'name="image_list[{ident}]"' not in body for ident in (1882,1883,1884,1885,1886))
                and 'src="https://fixture.invalid/unfetched.png"' not in body
                and '<details class="border-top pt-3" id="thumbnail-custom-settings">' in body
                and 'Displayed images by status' in body
                and all(reason in body for reason in ("Thumbnail exists", "File reference",
                    "Invalid or unsupported image file", "Size limit exceeded", "Source missing or unreadable", "Thumbnail path cannot be used safely")),
                "Thumbnail preview did not restrict selection to verified local sources without thumbnails.")
        return form | {"image_list[1881]": "1", "thumbnail_mode": "custom", "dimension": "1", "quality": "0", "resize_type": "2"}

    def receipt(data):
        status, _, location = request(save, data, header="location")
        require(status == 303, f"The thumbnail generator returned HTTP {status} instead of a receipt.")
        target = urlsplit(urljoin(save, location))
        require(target.path == route and "thumbnail_receipt=" in target.query
                and target.fragment == "thumbnail-response", "The redirect did not point to the thumbnail result.")
        destination = target.path + "?" + target.query
        status, body, _ = request(destination)
        require(status == 200 and body.count('id="thumbnail-response"') == 1 and request(destination)[0] == 409,
                "The thumbnail receipt lacked a unique jump target or could be reused.")
        return body

    try:
        require(request(save)[0] == 405, "The thumbnail writer accepted GET.")
        status, limited, _ = request(scan.replace("num_newimages=10", "num_newimages=1"))
        require(status == 200 and limited.count('name="image_list[') == 1
                and 'id="thumbnail-preview-limit"' in limited
                and '<dt>Missing thumbnail</dt><dd class="mb-0">1</dd>' in limited,
                "The preview did not describe its eligible image limit or show the visible counts.")
        limit_form = {key: FormValue(key, limited).value for key in ("__csrf", "thumbnail_ticket")}
        status, correction, _ = request(save, limit_form)
        require(status == 422 and 'id="thumbnail-preview-limit"' in correction
                and 'role="alert" id="thumbnail-response" tabindex="-1"' in correction,
                "Validation lost the preview limit or jump target.")
        query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description) "
              "VALUES (1887,'Skipped thumbnail fixture','');"
              "INSERT INTO fixture_images (cat_id,image_name,image_description,image_keywords,image_media_file,image_thumb_file) "
              "VALUES (1887,'Remote first','','','https://fixture.invalid/first.png',''),"
              "(1887,'Remote second','','','https://fixture.invalid/second.png','');")
        try:
            status, limited, _ = request(route + "?action=checkthumbnails&cat_id=1887&num_newimages=1")
            require(status == 200 and 'name="image_list[' not in limited and 'id="thumbnail-preview-limit"' in limited
                    and '<dt>File reference</dt><dd class="mb-0">1</dd>' in limited,
                    "The preview did not describe the limit when only skipped images were displayed.")
        finally:
            query("DELETE FROM fixture_images WHERE cat_id=1887;DELETE FROM fixture_categories WHERE cat_id=1887;")
        original_dimension = query("SELECT setting_value FROM fixture_settings WHERE setting_name='auto_thumbnail_dimension';")
        standard = get_form() | {"thumbnail_mode": "standard"}
        try:
            changed_dimension = 1 if original_dimension != "1" else 2
            query(f"UPDATE fixture_settings SET setting_value='{changed_dimension}' WHERE setting_name='auto_thumbnail_dimension';")
            status, changed, _ = request(save, standard)
            require(status == 409 and "The gallery defaults have changed." in changed
                    and query("SELECT image_thumb_file FROM fixture_images WHERE image_id=1881;") == "",
                    "Changed gallery standards did not require a fresh scan.")
            query("UPDATE fixture_settings SET setting_value='2' WHERE setting_name='auto_thumbnail_dimension';")
            standard = get_form() | {"thumbnail_mode": "standard", "dimension": "8193", "quality": "101", "resize_type": "0"}
            body = receipt(standard)
            name = query("SELECT image_thumb_file FROM fixture_images WHERE image_id=1881;")
            if read_only:
                require("Could not create the thumbnail" in body and name == "",
                        "The standard run incorrectly reported a read-only write as saved.")
            else:
                require("Thumbnail created!" in body and re.fullmatch(r"thumb-1881-[0-9a-f]{16}\.png", name)
                        and (thumbs / name).read_bytes()[16:24] == b"\x00\x00\x00\x02\x00\x00\x00\x02",
                        "The standard run used submitted override values instead of the gallery defaults.")
                query("UPDATE fixture_images SET image_thumb_file='' WHERE image_id=1881;")
                (thumbs / name).unlink()
        finally:
            query(f"UPDATE fixture_settings SET setting_value='{original_dimension}' WHERE setting_name='auto_thumbnail_dimension';")
        data = get_form()
        query("UPDATE fixture_images SET image_thumb_file='existing.png' WHERE image_id=1881;")
        try:
            require("changed since you checked it" in receipt(data) and preserved.read_bytes() == png,
                    "An existing thumbnail was replaced after a scan.")
        finally:
            query("UPDATE fixture_images SET image_thumb_file='' WHERE image_id=1881;")
        data = get_form()
        require(request(save, {key: value for key, value in data.items() if key != "__csrf"})[0] == 403,
                "The thumbnail generator accepted a POST without CSRF.")
        extra_rows = {f"image_list[{ident}]": "1" for ident in range(1882, 1893)}
        status, correction, _ = request(save, data | extra_rows)
        require(status == 422 and re.search(r'<input[^>]*id="thumbnail-select-1881"[^>]* checked>', correction)
                and 'name="image_list[1882]"' not in correction,
                "An oversized selection accepted an unavailable row or cleared the eligible image.")
        status, correction, _ = request(save, data | {"dimension": "8193"})
        require(status == 422 and "Review the marked thumbnail settings." in correction
                and re.search(r'<input[^>]*id="thumbnail-select-1881"[^>]* checked>', correction)
                and 'id="thumbnail-custom-settings" open' in correction
                and 'aria-describedby="thumbnail-dimension-error" required aria-invalid="true"' in correction
                and FormValue("dimension", correction).value == ""
                and FormValue("quality", correction).value == "0"
                and FormValue("thumbnail_ticket", correction).value == data["thumbnail_ticket"]
                and re.search(r'<input[^>]*id="thumbnail-resize-2"[^>]* checked', correction)
                and query("SELECT image_thumb_file FROM fixture_images WHERE image_id=1881;") == "",
                "An invalid dimension lost the selection, changed valid settings, or wrote a thumbnail.")
        status, correction, _ = request(save, data | {"quality": "101", "resize_type": "0"})
        require(status == 422 and FormValue("dimension", correction).value == "1"
                and FormValue("quality", correction).value == ""
                and 'aria-describedby="thumbnail-quality-error" required aria-invalid="true"' in correction
                and correction.count('aria-invalid="true" aria-describedby="thumbnail-resize-error"') == 3
                and not re.search(r'<input[^>]*name="resize_type"[^>]* checked', correction),
                "An invalid quality or resize mode silently acquired a valid default.")
        source.write_bytes(png + b"changed")
        require("changed since you checked it" in receipt(data)
                and query("SELECT image_thumb_file FROM fixture_images WHERE image_id=1881;") == "",
                "A changed source bypassed the thumbnail preview.")
        data = get_form()
        query("CREATE TRIGGER reject_thumbnail_update BEFORE UPDATE ON fixture_images FOR EACH ROW "
              "SET NEW.image_thumb_file=IF(NEW.image_id=1881, OLD.image_thumb_file, NEW.image_thumb_file);")
        try:
            require("Could not create the thumbnail" in receipt(data)
                    and sorted(path.name for path in thumbs.iterdir()) == ["existing.png", "not-a-file.png"]
                    and query("SELECT image_thumb_file FROM fixture_images WHERE image_id=1881;") == "",
                    "An unverified thumbnail write left a registered or newly created file.")
        finally:
            query("DROP TRIGGER reject_thumbnail_update;")
        data = get_form()
        body = receipt(data)
        name = query("SELECT image_thumb_file FROM fixture_images WHERE image_id=1881;")
        if read_only:
            require("Could not create the thumbnail" in body and name == "",
                    "A read-only thumbnail destination was reported as saved.")
        else:
            require("Thumbnail created!" in body and re.fullmatch(r"thumb-1881-[0-9a-f]{16}\.png", name)
                    and (thumbs / name).read_bytes()[16:24] == b"\x00\x00\x00\x01\x00\x00\x00\x01",
                    "The saved PNG did not honor the selected width.")
        require(preserved.read_bytes() == png and source.read_bytes() == png + b"changed"
                and request(save, data)[0] == 409,
                "The generator modified existing data or accepted a reused ticket.")
    finally:
        query("DELETE FROM fixture_images WHERE image_id BETWEEN 1881 AND 1886 OR image_id IN (1888,1889);"
              "DELETE FROM fixture_categories WHERE cat_id=1881;")
        unsuitable_thumb.rmdir()
        for path in (*media.iterdir(), *thumbs.iterdir()):
            path.unlink()
        media.rmdir()
        thumbs.rmdir()


def check_resizer(request, query, site, web, read_only):
    route = "/admin/resizer.php"
    scan = route + "?cat_id=1891&num_newimages=10&dimension=6&height=2&resize_type=1&quality=80&action="
    save = route + "?action=resizeoriginals"
    thumb_save = route + "?action=resizeimages"
    media_root = site / "data/media"
    thumb_root = site / "data/thumbnails"
    media = media_root / "1891"
    thumbs = thumb_root / "1891"
    for folder in (media, thumbs):
        folder.mkdir()
        folder.chmod(0o777)
    png = base64.b64decode("iVBORw0KGgoAAAANSUhEUgAAAAYAAAAECAIAAAAiZtkUAAAAEUlEQVR4nGPgqohCQwzkCgEACLkUoQjq4KUAAAAASUVORK5CYII=")
    source = media / "resize-source.png"
    shared = media / "resize-shared.png"
    thumb = thumbs / "resize-thumb.png"
    for path in (source, shared, thumb):
        path.write_bytes(png)
    animated = media / "resize-animated.gif"
    gif = base64.b64decode("R0lGODlhBgAEAPAAAP+lAAAAACH/C05FVFNDQVBFMi4wAwEAAAAh+QQABQAAACwAAAAABgAEAAACBISPqVcAIfkEAAUAAAAsAAAAAAYABACAAAD/AAAAAgSEj6lXADs=")
    animated.write_bytes(gif)
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_description) VALUES (1891,'Resize fixture','');"
          "INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_media_file,image_thumb_file) "
          "VALUES (1891,1891,'Resize original','','','resize-source.png','resize-thumb.png'),"
          "(1892,1891,'Resize shared A','','','resize-shared.png',''),"
          "(1893,1891,'Resize shared B','','','resize-shared.png',''),"
          "(1894,1891,'Resize external','','','https://fixture.invalid/unfetched.png',''),"
          "(1895,1891,'Resize animated','','','resize-animated.gif','');")

    def get_form(kind):
        review = "selectoriginals" if kind == "media" else "selectoptions"
        action = "resizeoriginals" if kind == "media" else "resizeimages"
        status, body, _ = request(scan + review)
        fields = {name: FormValue(name, body).value for name in ("__csrf", "resize_ticket")}
        require(status == 200 and all(fields.values()) and 'data-fourcms-media-pending=' in body
                and 'name="image_list[1891]"' in body and 'id="image-resizer-preview-limit"' not in body
                and body.count('id="resizer-response"') == 1 and f'action={action}#resizer-response' in body
                and all(f'name="image_list[{ident}]"' not in body for ident in (1892, 1893, 1894, 1895)),
                f"The resize preview for {kind} did not restrict the selected rows.")
        return fields | {"image_list[1891]": "1"}

    def receipt(data, original=True):
        endpoint = save if original else thumb_save
        status, _, location = request(endpoint, data, header="location")
        require(status == 303, f"The resizer returned HTTP {status} instead of a receipt.")
        target = urlsplit(urljoin(save, location))
        require(target.path == route and "resize_receipt=" in target.query
                and target.fragment == "resizer-response", "The redirect did not point to the result.")
        destination = target.path + "?" + target.query
        action = "selectoriginals" if original else "selectoptions"
        other_action = "selectoptions" if original else "selectoriginals"
        require(parse_qs(target.query).get("action") == [action]
                and request(destination.replace("action=" + action, "action=" + other_action))[0] == 409,
                "The receipt left its original workflow or was accepted in the other workflow.")
        status, body, _ = request(destination)
        require(status == 200 and body.count('id="resizer-response"') == 1 and request(destination)[0] == 409,
                "The resize receipt lacked a unique jump target or could be reused.")
        return body

    def check_replacement(body, file, expected, target):
        if read_only:
            require("Could not replace the file" in body and file.read_bytes() == expected
                    and not execute(["docker", "exec", web, "ls", "-A", "/var/www/fourcms-resize-backups"]).strip(),
                    "A read-only replacement was reported as saved or changed its source.")
            return
        backup = re.search(r'/var/www/fourcms-resize-backups/image-1891-[0-9a-f]{24}/original\.png', body)
        require("Image file converted!" in body and backup is not None, "A successful resize omitted its recovery copy.")
        recovered = subprocess.run(["docker", "exec", web, "cat", backup[0]], capture_output=True, check=True).stdout
        record = json.loads(execute(["docker", "exec", web, "cat", backup[0].removesuffix("original.png") + "recovery.json"]))
        require(recovered == expected and record["restore_path"] == target
                and record["original_sha256"] == hashlib.sha256(expected).hexdigest()
                and record["resized_sha256"] == hashlib.sha256(file.read_bytes()).hexdigest()
                and request("/" + backup[0].removeprefix("/var/www/"))[0] == 404,
                "The recovery copy lost its bytes, was reachable over HTTP or recorded the wrong source or target.")
        require(file.read_bytes()[16:24] == b"\x00\x00\x00\x03\x00\x00\x00\x02",
                "The verified result did not match the confirmed 3 × 2 bounds.")

    try:
        require(request(save)[0] == 405 and request(thumb_save)[0] == 405, "A resize writer accepted GET.")
        status, initial, _ = request(route)
        require(status == 200 and FormValue("action", initial).value == "selectoptions"
                and 'name="image_type"' not in initial and "Resize thumbnails" in initial
                and "action=selectoriginals" in initial,
                "The default did not lead to thumbnail review or exposed a mixed file-type selector.")
        status, original_page, _ = request(route + "?action=selectoriginals")
        require(status == 200 and FormValue("quality", original_page).value == "100"
                and FormValue("action", original_page).value == "selectoriginals"
                and "Back to thumbnails" in original_page and "Replace original files" in original_page,
                "The original workflow is not explicit or lost the default JPEG quality.")
        status, wrong, _ = request(scan + "selectoptions&image_type=media")
        require(status == 422 and "file type does not match" in wrong and 'name="resize_ticket"' not in wrong,
                "A custom file type switched the default action to original files.")
        invalid = (scan.replace("dimension=6", "dimension=8193").replace("height=2", "height=")
                   .replace("quality=80", "quality=0"))
        status, correction, _ = request(invalid + "selectoriginals")
        require(status == 422 and "Review the marked preview settings." in correction
                and 'aria-describedby="image-resizer-error-dimension"' in correction
                and 'aria-describedby="image-resizer-error-height"' in correction
                and FormValue("dimension", correction).value == ""
                and FormValue("height", correction).value == ""
                and FormValue("quality", correction).value == "0"
                and 'name="resize_ticket"' not in correction and source.read_bytes() == png,
                "Invalid proportional bounds silently used defaults, lost quality or issued a confirmation.")
        fixed_width = (scan.replace("dimension=6", "dimension=3").replace("height=2", "height=")
                       .replace("resize_type=1", "resize_type=2"))
        fixed_height = scan.replace("dimension=6", "dimension=").replace("resize_type=1", "resize_type=3")
        for path in (fixed_width, fixed_height):
            status, scoped, _ = request(path + "selectoriginals")
            require(status == 200 and FormValue("resize_ticket", scoped).value
                    and "6 × 4 px" in scoped and "3 × 2 px" in scoped and source.read_bytes() == png,
                    "Fixed-width or fixed-height review did not use only its relevant bound.")
        small_scan = scan.replace("num_newimages=10", "num_newimages=1")
        status, limited, _ = request(small_scan + "selectoriginals")
        require(status == 200 and limited.count('name="image_list[') == 1
                and 'id="image-resizer-preview-limit"' in limited
                and '<dt>Ready to resize</dt><dd class="mb-0">1</dd>' in limited,
                "The resizer did not describe the eligible-file limit or show the visible counts.")
        limit_form = {key: FormValue(key, limited).value for key in ("__csrf", "resize_ticket")}
        status, correction, _ = request(save, limit_form)
        require(status == 422 and 'id="image-resizer-preview-limit"' in correction
                and 'role="alert" id="resizer-response" tabindex="-1"' in correction,
                "Validation lost the preview limit or jump target.")
        unchanged_scan = small_scan.replace("dimension=6&height=2", "dimension=8192&height=8192")
        status, omitted, _ = request(unchanged_scan + "selectoriginals")
        require(status == 200 and 'name="resize_ticket"' not in omitted
                and 'id="image-resizer-preview-limit"' in omitted
                and '<dt>Already within dimensions</dt><dd class="mb-0">1</dd>' in omitted,
                "The resizer did not describe the limit when only skipped files were displayed.")
        data = get_form("media")
        thumb_data = get_form("thumb")
        require(request(thumb_save, data)[0] == 409 and request(save, thumb_data)[0] == 409
                and source.read_bytes() == png and thumb.read_bytes() == png,
                "A preview ticket could be submitted to the other resize action.")
        require(request(save, {key: value for key, value in data.items() if key != "__csrf"})[0] == 403,
                "A resize accepted a missing CSRF token.")
        status, correction, _ = request(save, data | {"image_list[1892]": "1"})
        require(status == 422 and re.search(r'<input[^>]*id="image-resizer-select-1891"[^>]* checked>', correction)
                and 'name="image_list[1892]"' not in correction,
                "An unconfirmed file was accepted or the valid selection disappeared.")
        recovery = "/var/www/fourcms-resize-backups"
        execute(["docker", "exec", web, "chmod", "0755", recovery])
        try:
            status, unavailable, _ = request(scan + "selectoriginals")
            require(status == 503 and "Recovery copy required" in unavailable
                    and "Configure a private recovery directory" in unavailable
                    and "6 × 4 px" in unavailable and "3 × 2 px" in unavailable
                    and '<dt>Recovery copy required</dt><dd class="mb-0">1</dd>' in unavailable
                    and '<dt>Ready to resize</dt>' not in unavailable
                    and unavailable.count('id="resizer-response"') == 1
                    and 'name="resize_ticket"' not in unavailable and 'name="image_list[1891]"' not in unavailable,
                    "The resizer handed out a write ticket without a private recovery destination or hid the dimensions.")
            status, retry, _ = request(save, data)
            require(status == 503 and "Configure a private recovery directory" in retry
                    and '<dt>Recovery copy required</dt><dd class="mb-0">1</dd>' in retry
                    and '<dt>Ready to resize</dt>' not in retry
                    and FormValue("resize_ticket", retry).value == data["resize_ticket"]
                    and re.search(r'<input[^>]*id="image-resizer-select-1891"[^>]* checked>', retry)
                    and source.read_bytes() == png
                    and not execute(["docker", "exec", web, "ls", "-A", recovery]).strip(),
                    "A recovery directory change wrote a file, lost the selection or consumed the preview.")
        finally:
            execute(["docker", "exec", web, "chmod", "0700", recovery])
        changed = png + b"changed"
        source.write_bytes(changed)
        require("changed after the preview" in receipt(data) and source.read_bytes() == changed,
                "A changed source bypassed its resize preview.")
        data = get_form("media")
        query("UPDATE fixture_images SET image_download_url='data/media/1891/resize-source.png' WHERE image_id=1893;")
        require("changed after the preview" in receipt(data) and source.read_bytes() == changed,
                "A new local alias did not protect the source.")
        query("UPDATE fixture_images SET image_download_url='' WHERE image_id=1893;")
        if not read_only:
            # The web user may write here, but the sticky bit blocks renaming the host-owned original.
            media.chmod(0o1777)
            try:
                require("Could not replace the file" in receipt(get_form("media")) and source.read_bytes() == changed
                        and not execute(["docker", "exec", web, "ls", "-A", "/var/www/fourcms-resize-backups"]).strip()
                        and not list(media.glob(".fourcms-category-resize-*")),
                        "A failed atomic replacement left a changed file or an unused recovery directory.")
            finally:
                media.chmod(0o777)
        data = get_form("media")
        # A POST field cannot replace the dimensions bound to the review ticket.
        body = receipt(data | {"dimension": "1", "height": "1"})
        check_replacement(body, source, changed, "data/media/1891/resize-source.png")
        require(request(save, data)[0] == 409, "A resize confirmation could be reused.")
        check_replacement(receipt(get_form("thumb"), original=False), thumb, png, "data/thumbnails/1891/resize-thumb.png")
        require(shared.read_bytes() == png and animated.read_bytes() == gif and query("SELECT CONCAT(image_media_file,'|',image_thumb_file) "
                "FROM fixture_images WHERE image_id=1891;") == "resize-source.png|resize-thumb.png",
                "A resize changed a shared file or the stored gallery paths.")
    finally:
        query("DELETE FROM fixture_images WHERE image_id BETWEEN 1891 AND 1895;"
              "DELETE FROM fixture_categories WHERE cat_id=1891;")
        for path in (source, shared, thumb, animated):
            path.unlink()
        for folder in (media, thumbs):
            folder.rmdir()


def check_published_image_edit(request, query, site, web, read_only):
    route = "/admin/images.php"
    edit = route + "?action=editimage&image_id=1911"
    update = route + "?action=updateimage"
    tag_schema = query("SHOW TABLES LIKE 'fixture_fourcms_tags';") == "fixture_fourcms_tags"

    def tag_assignments():
        return query("SELECT t.name FROM fixture_fourcms_image_tags m JOIN fixture_fourcms_tags t ON m.tag_id=t.id "
                     "WHERE m.image_id=1911 ORDER BY m.position;")

    def indexed_tags():
        return query("SELECT w.word_text FROM fixture_wordmatch m JOIN fixture_wordlist w USING(word_id) "
                     "WHERE m.image_id=1911 AND m.keys_match=1 ORDER BY w.word_text;")

    def inputs(path=edit):
        status, page, _ = request(path)
        token = FormValue("__csrf", page).value
        revision = FormValue("revision", page).value
        require(status == 200 and revision and token and 'name="old_file_name"' not in page,
                "The image editor did not use a protected revision form.")
        return {"__csrf": token, "revision": revision, "image_id": parse_qs(urlsplit(path).query)["image_id"][0]}

    form = inputs()
    _, default_editor, _ = request(edit)
    trail, current = acp_trail(default_editor)
    require(current == "North's \\ Panorama" and trail[-1][0] == "Edit images"
            and parse_qs(urlsplit(trail[-1][1]).query).get("action") == ["modifyimages"],
            "The published image editor lost its saved record name or list destination.")
    require('<details class="card fourcms-image-edit-counters">' in default_editor
            and 'data-fourcms-keywords="image-edit-image_keywords-hint"' in default_editor
            and 'name="update_counters" value="1" checked' not in default_editor
            and 'The gallery displays values from 0 to 5 when votes exist.' in default_editor,
            "The image editor did not start with manual statistics collapsed and unselected.")
    require(len(re.findall(r'type="checkbox" id="image-edit-image_(?:active|allow_comments)"', default_editor)) == 2,
            "The image editor did not render independent visibility and comment checkboxes.")
    require('href="../details.php?image_id=1911" target="_blank" rel="noopener"' in default_editor
            and request("/details.php?image_id=1911")[0] == 200,
            "The gallery action did not resolve to the saved published detail.")
    original_timestamp = int(query("SELECT image_date FROM fixture_images WHERE image_id=1911;"))
    try:
        repeated_hour = "2024-10-27 02:30:00"
        for instant in (1729989000, 1729992600):
            query(f"UPDATE fixture_images SET image_date={instant} WHERE image_id=1911;")
            _, dated_editor, _ = request(edit)
            require('type="datetime-local" id="image-edit-image_date"' in dated_editor
                    and FormValue("image_date", dated_editor).value == repeated_hour.replace(" ", "T")
                    and 'Europe/Berlin' in dated_editor
                    and request(update, inputs() | {"image_date": "2024-10-27T02:30"})[0] == 302
                    and query("SELECT image_date FROM fixture_images WHERE image_id=1911;") == str(instant),
                    "Saving unchanged published metadata shifted an occurrence of the repeated local hour.")
        values = inputs()
        for date in ("2024-03-31 02:30:00", "2024-02-31 13:15:00", "2120-01-01 01:00:00"):
            status, invalid_date, _ = request(update, values | {
                "image_date": date, "image_description": "Keep the published date draft",
            })
            require(status == 422 and 'id="image-edit-image_date-error"' in invalid_date
                    and FormValue("image_date", invalid_date).value == date
                    and "Keep the published date draft" in invalid_date
                    and query("SELECT image_date FROM fixture_images WHERE image_id=1911;") == "1729992600",
                    "The published editor accepted an invalid local time or lost the draft.")
        require(request(update, values | {"image_date": "2024-02-29"})[0] == 302
                and query("SELECT image_date FROM fixture_images WHERE image_id=1911;") == "1709161200",
                "A date-only edit did not save midnight in the gallery time zone.")
        require(request(update, inputs() | {"image_date": "2040-01-01T01:00"})[0] == 302
                and FormValue("image_date", request(edit)[1]).value == "2040-01-01T01:00:00"
                and query("SELECT image_date FROM fixture_images WHERE image_id=1911;") == "2208988800",
                "The published editor could not save a valid timestamp beyond the signed 32-bit range.")
        filter_route = route + "?" + urlencode({
            "action": "findimages", "image_id": "1911",
            "dateafter": "2040-01-01 00:59:59", "datebefore": "2040-01-01 01:00:01",
        })
        status, dated_results, _ = request(filter_route)
        require(status == 200 and 'name="deleteimages[]" value="1911"' in dated_results and 'Europe/Berlin' in dated_results,
                "The saved time did not match the same local time in the date filters.")
        require(request(route + "?" + urlencode({
            "action": "findimages", "datebefore": "2024-03-31 02:30:01",
        }))[0] == 422, "Published image filtering accepted a non-existent local time.")
    finally:
        query(f"UPDATE fixture_images SET image_date={original_timestamp} WHERE image_id=1911;")
    if not read_only:
        constants_path = site / "includes/constants.php"
        constants = constants_path.read_text()
        config = execute(["docker", "exec", web, "cat", "/var/www/html/config.php"])
        write_config = ["docker", "exec", "-i", web, "sh", "-c", "cat > /var/www/html/config.php"]
        require("define('TIME_OFFSET', 0);" in constants and "Europe/Berlin" in config,
                "The isolated date fixture did not start in the expected time zone.")
        try:
            query("UPDATE fixture_images SET image_date=1704061800 WHERE image_id=1911;")
            old_form = inputs()
            constants_path.write_text(constants.replace("define('TIME_OFFSET', 0);", "define('TIME_OFFSET', 2);", 1))
            wait_for(lambda: 'Europe/Berlin (+2 h)' in request(edit)[1], "the changed image display offset")
            _, shifted_editor, _ = request(edit)
            require(FormValue("image_date", shifted_editor).value == "2024-01-01T01:30:00"
                    and 'Europe/Berlin (+2 h)' in shifted_editor
                    and request(update, old_form | {"image_date": "2023-12-31 23:30:00"})[0] == 409,
                    "The display offset was ignored or an editor for a previous time zone could still write.")
            status, shifted_results, _ = request(route + "?" + urlencode({
                "action": "findimages", "image_id": "1911", "dateafter": "2024-01-01", "datebefore": "2024-01-01 02:00:00",
            }))
            require(status == 200 and 'name="deleteimages[]" value="1911"' in shifted_results
                    and request(update, inputs() | {"image_date": "2024-01-01 01:30:00"})[0] == 302
                    and query("SELECT image_date FROM fixture_images WHERE image_id=1911;") == "1704061800",
                    "The offset moved the stored instant or the image was lost by the matching date filter.")
            constants_path.write_text(constants)
            execute(write_config, data=config.replace("Europe/Berlin", "America/Sao_Paulo", 1))
            wait_for(lambda: 'Time zone America/Sao_Paulo.' in request(edit)[1], "the skipped-midnight fixture time zone")
            require(request(update, inputs() | {"image_date": "2018-11-04"})[0] == 422
                    and request(route + "?action=findimages&dateafter=2018-11-04")[0] == 200,
                    "The image editor accepted a missing midnight or the calendar filter rejected a valid day.")
        finally:
            constants_path.write_text(constants)
            execute(write_config, data=config)
            query(f"UPDATE fixture_images SET image_date={original_timestamp} WHERE image_id=1911;")
            wait_for(lambda: 'Time zone Europe/Berlin.' in request(edit)[1], "the restored image time zone")
    form = inputs()
    status, rejected_publication, _ = request(update, form | {"image_active": "0", "image_date": "2025-02-31"})
    require(status == 422 and 'href="../details.php?image_id=1911"' in rejected_publication
            and request("/details.php?image_id=1911")[0] == 200,
            "An unsaved visibility change altered the gallery action or public availability.")
    source_list = request(route + "?action=findimages&image_name=Panorama&limitnumber=3")[1]
    match = re.search(r'href="([^"]*action=editimage&amp;image_id=1911&amp;source=[a-f0-9]{32})"', source_list)
    require(match, "The edit link did not identify its originating search.")
    linked_editor = urljoin(route, html.unescape(match[1]))
    request(route + "?action=findimages&image_name=Unrelated")
    _, linked_page, _ = request(linked_editor)
    source_trail, _ = acp_trail(linked_page)
    require(parse_qs(urlsplit(source_trail[-1][1]).query).get("image_name") == ["Panorama"]
            and 'image_name=Panorama' in linked_page.partition('<div class="fourcms-image-edit-actions">')[2],
            "The breadcrumb or cancellation lost the originating image search.")
    save_action = re.search(r'<form class="fourcms-image-edit-form"[^>]+action="([^"]+)"', linked_page)
    require(save_action and "source=" in save_action[1] and "retry_image=1911" in save_action[1]
            and urlsplit(save_action[1]).fragment == "image-edit-response",
            "The edit form did not retain the originating search and image for upload errors.")
    linked_update = urljoin(route, html.unescape(save_action[1]))
    rejected = request(linked_update, inputs(linked_editor) | {"image_date": "2025-02-31"})
    require(rejected[0] == 422 and html.unescape(save_action[1]) in html.unescape(rejected[1]),
            "Validation lost the edit form's source.")
    second_search = request(route + "?action=findimages&image_name=Panorama&limitnumber=1&page=2")[1]
    second_link = re.search(r'href="([^"]*action=editimage&amp;image_id=1912&amp;source=[a-f0-9]{32})"', second_search)
    require(second_link, "The second page did not expose its image edit link.")
    second_editor = urljoin(route, html.unescape(second_link[1]))
    request(route + "?action=findimages&image_name=Broken")
    _, second_page, _ = request(second_editor)
    second_trail, _ = acp_trail(second_page)
    returned = urlsplit(urljoin(route, second_trail[-1][1]))
    cancel = re.search(r'<div class="fourcms-image-edit-actions">\s*<a class="btn" href="([^"]+)"', second_page)
    require(returned.fragment == "image-search-return"
            and all(parse_qs(returned.query).get(key) == [value] for key, value in
                    {"image_name": "Panorama", "page": "2", "return_image": "1912"}.items())
            and cancel and urlsplit(urljoin(route, html.unescape(cancel[1]))) == returned,
            "The breadcrumb and Cancel did not return to the same image on the original search page.")
    return_path = returned._replace(fragment="").geturl()
    _, result, _ = request(return_path)
    require(result.count('id="image-search-return"') == 1
            and re.search(r'<li[^>]*id="image-search-return" tabindex="-1">\s*<input[^>]*value="1912"', result)
            and "no longer on this results page" not in result, "The return target was not the selected result.")
    second_action = re.search(r'<form class="fourcms-image-edit-form"[^>]+action="([^"]+)"', second_page)
    require(second_action, "The second editor did not expose its save action.")
    original_name = query("SELECT HEX(image_name) FROM fixture_images WHERE image_id=1912;")
    try:
        status, _, receipt = request(urljoin(route, html.unescape(second_action[1])),
                                     inputs(second_editor) | {"image_name": "Outside the original search"}, header="location")
        require(status == 302, "The edited image was not saved.")
        destination = urlsplit(urljoin(route, receipt))
        _, saved, _ = request(destination.path + "?" + destination.query)
        saved_trail, _ = acp_trail(saved)
        require(saved_trail[-1][1] == second_trail[-1][1],
                "The success screen did not retain the same return target.")
        _, fallback, _ = request(return_path)
        require(fallback.count('id="image-search-return"') == 1
                and 'tabindex="-1">This image is no longer on this results page.' in fallback
                and 'action=editimage&amp;image_id=1911' in fallback,
                "A result that left the search did not return to the remaining results and a clear hint.")
    finally:
        query(f"UPDATE fixture_images SET image_name=UNHEX('{original_name}') WHERE image_id=1912;")
    status, missing, _ = request(linked_editor.replace("image_id=1911", "image_id=4294967295"))
    require(status == 404 and "image_name=Panorama" in missing,
            "The unavailable image screen lost the link back to its source.")
    title = 'Mosaic "after" \\ Nord'
    require(request(update + "&image_id=1911")[0] == 405 and request(update, {"image_id": "1911"})[0] == 403,
            "Image edit accepted GET or a missing form token.")
    status, limited, _ = request(update, form | {"image_name": "Retain the draft"}, uploads={"file": OVERSIZED_FILE})
    require(status == 422 and f'id="image-edit-file-error">{FILE_LIMIT_MESSAGE}' in limited
            and 'href="#image-edit-file"' in limited
            and 'value="Retain the draft"' in limited
            and query("SELECT image_name FROM fixture_images WHERE image_id=1911;") != "Retain the draft",
            "Image editing did not identify the PHP file limit while preserving the original and the draft.")
    status, invalid_fields, _ = request(update, form | {
        "image_date": "2025-02-31", "update_counters": "1", "image_rating": "5.555",
    })
    require(status == 422 and invalid_fields.count('id="image-edit-response"') == 1
            and all(f'href="#image-edit-{key}"' in invalid_fields for key in ("image_date", "image_rating"))
            and '<details class="card fourcms-image-edit-counters" open>' in invalid_fields
            and 'value="2025-02-31"' in invalid_fields and 'value="5.555"' in invalid_fields,
            "The editor did not retain both invalid values and link the summary to each visible field.")
    require(request(update, form | {"remote_file": "/fixtures/site-reference.png"})[0] == 422,
            "Image edit accepted an absolute reference as a site-relative path.")
    query("CREATE TRIGGER alter_published_image BEFORE UPDATE ON fixture_images FOR EACH ROW "
          "SET NEW.image_name = IF(NEW.image_name='Requested title', 'Adjusted title', NEW.image_name);")
    status, _, _ = request(update, form | {"image_name": "Requested title"})
    query("DROP TRIGGER alter_published_image;")
    require(status == 500 and query("SELECT HEX(image_name) FROM fixture_images WHERE image_id=1911;")
            == "North's \\ Panorama".encode().hex().upper(), "Image metadata rollback did not verify the original title.")
    query("UPDATE fixture_images SET image_hits=image_hits+1 WHERE image_id=1911;")
    require(request(update, form | {"update_counters": "1", "image_hits": "48"})[0] == 409,
            "An explicit counter change could overwrite a more recent count.")
    status, invalid_gate, _ = request(update, form | {"update_counters": " 1 ", "image_hits": "48"})
    require(status == 422 and '<details class="card fourcms-image-edit-counters" open>' in invalid_gate
            and 'aria-describedby="image-edit-counters-hint image-edit-counters-error" aria-invalid="true"' in invalid_gate
            and 'name="update_counters" value="1" checked' not in invalid_gate,
            "An invalid counter option was accepted or its field-level error was hidden.")
    status, _, metadata_receipt = request(update, form | {
        "image_description": "Updated while receiving views", "image_hits": "500",
    }, header="location")
    require(status == 302
            and query("SELECT image_hits FROM fixture_images WHERE image_id=1911;") == "41",
            "A metadata-only edit was blocked by or overwrote a newer view count.")
    form = inputs()
    status, invalid_rating, _ = request(update, form | {"update_counters": "1", "image_rating": "5.555"})
    require(status == 422 and '<details class="card fourcms-image-edit-counters" open>' in invalid_rating
            and 'name="update_counters" value="1" checked' in invalid_rating
            and 'name="image_rating" value="5.555"' in invalid_rating and 'id="image-edit-image_rating-error"' in invalid_rating,
            "A rejected rating did not reopen the statistics panel with the submitted value.")
    status, _, location = request(linked_update, form | {"image_name": title, "update_counters": "1", "image_rating": "8.50", "image_downloads": "29",
                                                "image_hits": "48", "image_active": "0", "image_allow_comments": "0",
                                                "image_keywords": "moonward,editorink",
                                                "old_cat_id": "1", "old_file_name": "ignored.png"}, header="location")
    receipt = urlsplit(urljoin(route, location))
    receipt_query = parse_qs(receipt.query)
    key = receipt_query.pop("receipt", [""])[0]
    require(status == 302 and receipt.path == route and receipt.fragment == "image-edit-response"
            and re.fullmatch(r"[a-f0-9]{32}", key) and receipt_query == parse_qs(urlsplit(linked_editor).query)
            and query("SELECT HEX(image_name),image_rating,image_downloads,image_hits,image_active,image_allow_comments,"
                      "image_media_file FROM fixture_images WHERE image_id=1911;")
            == title.encode().hex().upper() + "\t8.50\t29\t48\t0\t0\timage.png"
            and query("SELECT COUNT(*) FROM fixture_wordmatch m JOIN fixture_wordlist w ON m.word_id=w.word_id "
                      "WHERE m.image_id=1911 AND w.word_text='mosaic';") == "1",
            "Image editing failed to preserve literal fields, ignore client paths or update the search index.")
    if tag_schema:
        require(tag_assignments() == "moonward\neditorink" and indexed_tags() == "editorink\nmoonward",
                "The published editor did not store ordered tag links and keyword-only index entries.")
    receipt_path = receipt.path + "?" + receipt.query
    require('id="image-edit-response"' not in request(linked_editor)[1]
            and 'id="image-edit-response"' not in request(edit + "&receipt=" + key)[1]
            and 'id="image-edit-response"' not in request(receipt_path.replace("image_id=1911", "image_id=1912"))[1]
            and request(receipt_path, head=True)[0] == 200,
            "An ordinary editor view, unrelated source, different image or HEAD request accessed the save receipt.")
    hidden_editor = request(receipt_path)[1]
    saved_trail, _ = acp_trail(hidden_editor)
    require(parse_qs(urlsplit(saved_trail[-1][1]).query).get("limitnumber") == ["3"],
            "Saving a published image lost the source page size.")
    notice = hidden_editor.partition('id="image-edit-response"')[2].partition('</div>')[0]
    require('role="status" tabindex="-1"' in notice and 'limitnumber=3' in notice
            and '#image-search-return">Back to the image list</a>' in notice
            and 'id="image-edit-response"' not in request(receipt_path)[1],
            "The save receipt lost its return action or appeared again after being read.")
    earlier = urlsplit(urljoin(route, metadata_receipt))
    require(earlier.fragment == "image-edit-response"
            and 'id="image-edit-response"' in request(earlier.path + "?" + earlier.query)[1],
            "A later save replaced an unread receipt for the same image.")
    require('details.php?image_id=1911' not in hidden_editor and '>Hidden</span>' in hidden_editor
            and request("/details.php?image_id=1911", jar="/tmp/image-visibility.cookies")[0] == 404,
            "Clearing image visibility in the ACP still left the public detail directly reachable.")
    status, stale, _ = request(update, form | {"image_name": "Old form"})
    require(status == 409 and 'id="image-edit-response" role="alert" tabindex="-1"' in stale,
            "An outdated image form overwrote current values.")
    form = inputs()
    original_description = query("SELECT image_description FROM fixture_images WHERE image_id=1911;")
    index_retry = {"image_description": "Index retry marker"}
    if tag_schema:
        index_retry["image_keywords"] = "editretryink"
    query("CREATE TRIGGER reject_published_index BEFORE INSERT ON fixture_wordmatch FOR EACH ROW "
          "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture';")
    try:
        status, response, index_receipt = request(update, form | index_retry, header="location")
    finally:
        query("DROP TRIGGER reject_published_index;")
    if tag_schema:
        require(status == 500 and 'id="image-edit-response"' in response
                and "editretryink" in response and "Index retry marker" in response
                and query("SELECT image_description FROM fixture_images WHERE image_id=1911;") == original_description
                and tag_assignments() == "moonward\neditorink" and indexed_tags() == "editorink\nmoonward"
                and query("SELECT COUNT(*) FROM fixture_fourcms_tags WHERE name='editretryink';") == "0",
                "A failed tagged edit lost its draft or partially updated the image, catalogue, mappings or search index.")
        require(request(update, inputs() | index_retry)[0] == 302
                and query("SELECT image_description FROM fixture_images WHERE image_id=1911;") == "Index retry marker"
                and tag_assignments() == "editretryink" and indexed_tags() == "editretryink",
                "Retry did not commit the edited image, tag assignments and keyword-only index together.")
    else:
        index_target = urlsplit(urljoin(route, index_receipt))
        editor = request(index_target.path + "?" + index_target.query)[1]
        require(status == 302 and "search index could not be fully updated" in editor
                and query("SELECT image_description FROM fixture_images WHERE image_id=1911;") == "Index retry marker",
                "A failed index refresh was not reported separately from the verified image save.")
    require(request(update, inputs())[0] == 302
            and query("SELECT COUNT(*) FROM fixture_wordmatch m JOIN fixture_wordlist w ON m.word_id=w.word_id "
                      "WHERE m.image_id=1911 AND w.word_text='mosaic';") == "1",
            "The tested image did not retain the title in its search index.")
    status, _, detached_location = request(linked_update, inputs(linked_editor), header="location")
    detached = urlsplit(urljoin(route, detached_location))
    require(status == 302 and detached.fragment == "image-edit-response",
            "The image save did not issue a receipt before its list context was evicted.")
    for limit in range(10, 22):
        require(request(route + f"?action=findimages&limitnumber={limit}")[0] == 200,
                "The fixture failed to open a separate image list.")
    _, detached_editor, _ = request(detached.path + "?" + detached.query)
    detached_notice = detached_editor.partition('id="image-edit-response"')[2].partition('</div>')[0]
    require('action=modifyimages">Back to the image list</a>' in detached_notice,
            "An evicted list context suppressed the saved receipt or its safe list fallback.")
    reference = inputs(route + "?action=editimage&image_id=1912")
    require(request(update, reference | {"remote_file": "fixtures/reference.png"})[0] == 422,
            "An unknown site-relative reference was accepted.")
    require(request(update, reference | {"remote_file": "data/media/1992/image.png", "remote_thumb_file": ""})[0] == 302
            and query("SELECT image_media_file FROM fixture_images WHERE image_id=1912;") == "data/media/1992/image.png",
            "A site-relative image reference did not remain editable.")
    if read_only:
        print("ACP published image edit: metadata, reference, revision and protected writes passed with a read-only web root.")
        return

    source = site / "data/media/1992"
    source.chmod(0o777)
    thumbs = site / "data/thumbnails/1992"
    thumbs.chmod(0o777)
    for base in ("media", "thumbnails"):
        directory = site / "data" / base / "1991"
        directory.mkdir(mode=0o777)
        directory.chmod(0o777)
    query("UPDATE fixture_images SET image_media_file='https://gallery.example.invalid/remote.png' WHERE image_id=1912;")
    query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_media_file) "
          "VALUES (1999,1991,'Shared reference','','','data/media//1992/./image.png');")
    form = inputs()
    query("CREATE TRIGGER reject_published_move BEFORE UPDATE ON fixture_images FOR EACH ROW "
          "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture';")
    status, _, _ = request(update, form | {"cat_id": "1991"})
    query("DROP TRIGGER reject_published_move;")
    require(status == 500 and (source / "image.png").is_file() and (thumbs / "preview.png").is_file()
            and not list((site / "data/media/1991").iterdir()) and not list((site / "data/thumbnails/1991").iterdir()),
            "A failed published move left copies or removed a source.")
    status, limited, _ = request(update, form | {"cat_id": "1991"}, uploads={"thumb_file": OVERSIZED_FILE})
    require(status == 422 and f'id="image-edit-thumb_file-error">{FILE_LIMIT_MESSAGE}' in limited
            and (thumbs / "preview.png").is_file() and (source / "image.png").is_file(),
            "The over-limit replacement affected the original thumbnail or media.")
    require(request(update, form | {"cat_id": "1991", "delete_thumb_file": "1"}, uploads={"thumb_file": OVERSIZED_FILE})[0] == 302
            and query("SELECT cat_id,image_media_file,image_thumb_file FROM fixture_images WHERE image_id=1911;") == "1991\timage.png"
            and (source / "image.png").is_file() and not (thumbs / "preview.png").exists(),
            "Moving a published image did not preserve its other reference or remove its unshared thumbnail.")
    moved = site / "data/media/1991/image.png"
    require(moved.read_bytes() == (source / "image.png").read_bytes(), "Published move changed media bytes.")

    form = inputs()
    valid = "/var/www/html/data/media/1992/image.png;filename=Replacement.png"
    invalid = "/var/www/html/data/thumbnails/1992/invalid.png;filename=Invalid.png"
    require(request(update, form, uploads={"file": valid, "thumb_file": invalid})[0] == 422
            and moved.is_file() and len(list(moved.parent.iterdir())) == 1,
            "A rejected thumbnail did not undo its staged image replacement.")
    require(request(update, form, uploads={"file": valid, "thumb_file": valid})[0] == 302
            and query("SELECT image_media_file,image_thumb_file FROM fixture_images WHERE image_id=1911;").lower()
            == "replacement.png\treplacement.png" and not moved.exists() and (source / "image.png").is_file(),
            "A verified replacement did not update both files or preserve the other reference.")

    # Create an isolated JPEG with a synthetic IPTC title using the runtime's GD encoder.
    execute(["docker", "exec", "-u", "www-data", web, "php", "-r",
             '$p="/var/www/html/data/media/1991/iptc.jpg"; $im=imagecreatetruecolor(1,1); imagejpeg($im,$p); '
             '$tag=""; foreach ([5=>"IPTC fixture title",120=>"IPTC fixture caption",25=>"fixture-keyword"] as $key=>$v) '
             '{ $tag.="\\x1c\\x02".chr($key).pack("n",strlen($v)).$v; } '
             'file_put_contents($p,iptcembed($tag,$p));'])
    query("UPDATE fixture_images SET image_media_file='iptc.jpg' WHERE image_id=1911;")
    form = inputs()
    status, imported, _ = request(update, form | {"use_iptc": "image_name"})
    require(status == 200 and FormValue("image_name", imported).value == "IPTC fixture title"
            and query("SELECT HEX(image_name) FROM fixture_images WHERE image_id=1911;") == title.encode().hex().upper(),
            "Copying IPTC metadata persisted the image or did not fill the form.")
    status, imported, _ = request(update, form | {"use_iptc": "image_keywords", "image_keywords": "existing-keyword"})
    require(status == 200 and "existing-keyword,fixture-keyword" in imported,
            "IPTC keywords did not append to the existing draft.")
    query("UPDATE fixture_images SET image_hits=image_hits+1 WHERE image_id=1911;")
    require(request(update, form | {"use_iptc": "image_name", "update_counters": "1", "image_hits": "3"})[0] == 409,
            "IPTC preview renewed a stale counter revision.")
    status, imported, _ = request(update, form | {"use_iptc": "image_name", "image_hits": "3"})
    require(status == 200 and FormValue("image_hits", imported).value
            == query("SELECT image_hits FROM fixture_images WHERE image_id=1911;"),
            "IPTC preview returned stale counters with a renewed revision.")
    print("ACP published image edit: revision, metadata, index, rollback, move, safe replacement and local IPTC passed.")


def check_comments(request, query):
    route = "/admin/comments.php"

    def page_route(page, attribute, action):
        for href in re.findall(r'\b' + attribute + r'="([^"]+)"', page):
            target = urlsplit(urljoin(route, html.unescape(href)))
            if target.path == route and parse_qs(target.query).get("action") == [action]:
                return target.path + "?" + target.query
        raise AssertionError(f"Missing {attribute} for comment action {action}.")

    notice = 'id="comment-moderation-response"'

    def receipt_return(location, expected):
        target = urlsplit(location)
        parameters = parse_qs(target.query)
        receipt = parameters.pop("receipt", [""])[0]
        require(target.path == route and re.fullmatch(r"[a-f0-9]{32}", receipt)
                and parameters == parse_qs(urlsplit(expected).query)
                and target.fragment == "comment-moderation-response",
                "The comment confirmation did not preserve its return route and focus target.")
        return target.path + "?" + target.query, receipt

    rows = "FROM fixture_comments WHERE comment_id IN (901,902,903,904)"
    query("INSERT INTO fixture_comments (comment_id,image_id,user_id,user_name,comment_headline,comment_text,comment_date) "
          "VALUES (901,1901,1,'fixtureadmin','Moderation alpha','Comment body one',1700000000),"
          "(902,1901,1,'fixtureadmin','Moderation beta','Comment body two',1700000001),"
          "(903,998,1,'fixtureadmin','Moderation orphan','Comment body three',1700000002);")
    category = int(query("SELECT MIN(cat_id) FROM fixture_categories;"))
    query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,"
          "image_comments,image_active,image_allow_comments) "
          f"VALUES (1901,{category},'Moderation photo','','',2,1,1);")
    status, guest, _ = request(route, jar="/tmp/comments-guest.cookies")
    require(status == 200 and 'name="loginusername"' in guest, "Guest reached ACP comment management.")
    require(request("/admin/fourcms-admin-comments.php")[0] == 404
            and request("/admin/fourcms-admin-comments-view.php")[0] == 404,
            "A comment module was directly accessible.")

    results_target = 'id="comment-moderation-results" tabindex="-1"'
    feedback_target = 'id="comment-moderation-feedback"'
    search = route + "?" + urlencode({"action": "findcomments", "image_name": "Moderation", "limitnumber": 1})
    status, latest, _ = request(search)
    require(status == 200 and "Moderation beta" in latest and "Moderation alpha" not in latest
            and results_target in latest and 'action="comments.php#comment-moderation-results"' in latest
            and re.search(r'rel="next" href="[^"]+page=2#comment-moderation-results"', latest),
            "Comment search did not sort and limit the matching images.")
    status, older, _ = request(search + "&page=2")
    require(status == 200 and "Moderation alpha" in older and "Moderation beta" not in older,
            "Comment pagination did not preserve the image filter.")
    filtered_edit = page_route(older, "href", "editcomment")
    other_search = route + "?action=findcomments&comment_text=Comment+body+two"
    other_edit = page_route(request(other_search)[1], "href", "editcomment")
    primary_form = request(filtered_edit)[1]
    secondary_form = request(other_edit)[1]
    primary_return = page_route(primary_form, "href", "findcomments")
    secondary_return = page_route(secondary_form, "href", "findcomments")
    require(primary_return != secondary_return
            and "<h3>Moderation alpha</h3>" in request(primary_return)[1]
            and "<h3>Moderation beta</h3>" in request(secondary_return)[1],
            "The editors did not retain the two searches independently.")
    gallery_link = "../details.php?image_id=1901#comment"

    def comment_link_attributes(page, comment_id):
        match = re.search(r'<a\b[^>]*\bhref="' + re.escape(gallery_link + str(comment_id)) + r'"[^>]*>', page)
        return match[0] if match else ""

    def separate_preview(page, comment_id):
        attributes = comment_link_attributes(page, comment_id)
        return 'target="_blank"' in attributes and 'rel="noopener"' in attributes

    listing = request(route)[1]
    require("Moderation orphan" in listing and "#comment903" not in listing
            and all(comment_link_attributes(listing, identifier) and 'target=' not in comment_link_attributes(listing, identifier)
                    for identifier in (901, 902)),
            "The ACP did not link each available comment or offered a dead link for an orphan.")
    status, invalid_search, _ = request(route + "?action=findcomments&dateafter=2024-02-31")
    require(status == 422 and 'id="comment-moderation-results"' in invalid_search
            and 'href="#comments-dateafter"' in invalid_search
            and '<details class="fourcms-comments-advanced fourcms-comments-field-wide" open>' in invalid_search,
            "An impossible date was accepted or its field could not be reached from the search summary.")
    status, empty, _ = request(route + "?action=findcomments&comment_text=absent-moderation-fixture")
    require(status == 200 and results_target in empty and 'class="fourcms-admin-active-filters"' in empty,
            "Empty comment results lack the same focus target or a way to remove the filter.")
    status, combined, _ = request(search + '&dateafter=2024-01-01&direction=ASC')
    group = re.search(r'<ul class="fourcms-admin-active-filters"[^>]*>(.*?)</ul>', combined, re.S)
    require(status == 200 and group and '<details class="fourcms-comments-advanced fourcms-comments-field-wide">' in combined,
            "The active comment criteria were hidden or the advanced fields stayed open.")
    hrefs = [urlsplit(urljoin(route, html.unescape(href))) for href in re.findall(r'<a href="([^"]+)"', group[1])]
    remove_date = next((link for link in hrefs if 'dateafter' not in parse_qs(link.query)), None)
    require(remove_date and remove_date.fragment == 'comment-moderation-results'
            and parse_qs(remove_date.query).get('image_name') == ['Moderation']
            and parse_qs(remove_date.query).get('limitnumber') == ['1']
            and parse_qs(remove_date.query).get('direction') == ['ASC']
            and parse_qs(remove_date.query).get('page') == ['1'],
            "Removing a comment date filter changed another criterion or the page controls.")

    edit = route + "?action=editcomment&comment_id=901"
    status, form, _ = request(edit)
    revision = FormValue("revision", form).value
    token = FormValue("__csrf", form).value
    require(status == 200 and revision and token and "Moderation photo" in form and separate_preview(form, 901),
            "The comment edit form lacks its confirmation inputs or exact gallery link.")
    status, gallery, _ = request("/details.php?image_id=1901")
    require(status == 200 and re.search(r'(?:id|name)="comment901"', gallery),
            "The discussion did not render the targeted comment.")
    for action in ("editcomment", "removecomment"):
        links = (urlsplit(html.unescape(link)) for link in re.findall(r'href="([^"]+)"', gallery))
        target = next((link for link in links if link.path.endswith("admin/index.php")
                       and parse_qs(link.query).get("goto", [""])[0] == f"comments.php?action={action}&amp;comment_id=901"), None)
        require(target is not None, f"The gallery lacks the ACP {action} link for the selected comment.")
        status, _, location = request("/" + target.path.lstrip("/") + "?" + target.query, header="location")
        destination = urlsplit(location)
        require(status == 302 and destination.path.endswith("comments.php")
                and parse_qs(destination.query) == {"action": [action], "comment_id": ["901"]},
                f"The ACP gateway discarded the gallery comment or its {action} destination.")
    for field in ("image_active", "image_allow_comments"):
        query(f"UPDATE fixture_images SET {field}=0 WHERE image_id=1901;")
        try:
            for path in (route, edit, route + "?action=removecomment&comment_id=901"):
                status, unavailable, _ = request(path)
                require(status == 200 and "Moderation photo" in unavailable and gallery_link not in unavailable,
                        f"ACP route {path} offered a gallery discussion while {field} was disabled.")
        finally:
            query(f"UPDATE fixture_images SET {field}=1 WHERE image_id=1901;")
    update = route + "?action=updatecomment"
    headline = "Nord's \"Licht\" \\ Äpfel"
    values = {"comment_id": "901", "revision": revision, "user_name": "fixtureadmin", "comment_headline": headline,
              "comment_text": '<strong>Sample</strong> & text', "comment_ip": "127.0.0.1", "comment_date": "2025-02-21T09:30:01"}
    require(request(update + "&comment_id=901")[0] == 405 and request(update, values)[0] == 403,
            "Comment editing accepted a GET request or a POST without a valid form token.")
    delete = route + "?action=deletecomment"
    require(request(delete, {"deletecomments[]": "901", "revision": revision, "__csrf": token})[0] == 409,
            "An edit revision also authorized comment deletion.")
    filtered_update = page_route(primary_form, "action", "updatecomment")
    status, invalid, _ = request(filtered_update, values | {"__csrf": token, "comment_date": "2025-02-30"})
    require(status == 422 and separate_preview(invalid, 901) and feedback_target in invalid
            and 'href="#comments-comment_date"' in invalid
            and '#comment-moderation-feedback"' in invalid
            and page_route(invalid, "href", "findcomments") == primary_return,
            "An impossible date was accepted or the validation form lost its search or gallery context.")
    query("CREATE TRIGGER alter_comment_edit BEFORE UPDATE ON fixture_comments FOR EACH ROW "
          "SET NEW.comment_text = IF(NEW.comment_text='Requested edit', 'Adjusted by fixture', NEW.comment_text);")
    status, rejected, _ = request(update, values | {"__csrf": token, "comment_text": "Requested edit"})
    query("DROP TRIGGER alter_comment_edit;")
    require(status == 500 and "previous comment was restored" in rejected
            and query("SELECT comment_headline,comment_text,comment_date FROM fixture_comments WHERE comment_id=901;")
            == "Moderation alpha\tComment body one\t1700000000",
            "An unexpected database rewrite was not reversed.")
    status, _, location = request(filtered_update, values | {"__csrf": token}, header="location")
    require(status == 302
            and query("SELECT HEX(comment_headline),HEX(comment_text),FROM_UNIXTIME(comment_date) "
                      "FROM fixture_comments WHERE comment_id=901;")
            == headline.encode().hex().upper() + "\t" + values["comment_text"].encode().hex().upper() + "\t2025-02-21 09:30:01",
            "The comment edit did not preserve literal text and the database date.")
    primary_receipt, token_for_primary = receipt_return(location, primary_return)
    require(request(primary_receipt, head=True)[0] == 200
            and notice not in request(secondary_return + "&receipt=" + token_for_primary)[1]
            and notice not in request(primary_return)[1]
            and notice in request(primary_receipt)[1]
            and notice not in request(primary_receipt)[1],
            "The edit confirmation appeared outside its return URL or more than once.")
    require(request(update, values | {"__csrf": token, "comment_headline": "Stale edit"})[0] == 409,
            "An old edit form could overwrite a changed comment.")
    updated = request(edit)[1]
    require('type="datetime-local" id="comments-comment_date"' in updated
            and FormValue("comment_date", updated).value == "2025-02-21T09:30:01"
            and "&lt;strong&gt;Sample&lt;/strong&gt;" in updated and '<strong>Sample</strong>' not in updated,
            "The edit form did not present comment text safely.")
    query("UPDATE fixture_comments SET comment_headline=CONCAT('Second ', UNHEX('" + headline.encode().hex()
          + "')) WHERE comment_id=902;")
    literal = route + "?" + urlencode({"action": "findcomments", "comment_headline": headline, "limitnumber": 1})
    require(f"<h3>{headline}</h3>" in html.unescape(request(literal)[1])
            and f"<h3>Second {headline}</h3>" in html.unescape(request(literal + "&page=2")[1]),
            "Literal GET filters failed on the first or following page.")

    remove = route + "?action=removecomment"
    form = {"deletecomments[]": ["901", "902"], "__csrf": token}
    status, confirm, _ = request(remove, form)
    revision = FormValue("revision", confirm).value
    require(status == 200 and revision and "Second Nord" in confirm and feedback_target in confirm
            and all(separate_preview(confirm, identifier) for identifier in (901, 902)),
            "Bulk removal did not offer a separate gallery preview for each selected comment.")
    status, rejected_selection, _ = request(remove, {"__csrf": token})
    require(status == 422 and feedback_target in rejected_selection,
            "An empty bulk selection lacks a reachable error.")
    query("UPDATE fixture_comments SET comment_headline='Changed after preview' WHERE comment_id=902;")
    require(request(delete, form | {"revision": revision})[0] == 409
            and query("SELECT COUNT(*) " + rows) == "3", "A stale selection removed comments.")

    original_user_count = query("SELECT user_comments FROM fixture_users WHERE user_id=1;")
    for event, table, selector in (("DELETE", "comments", "OLD.comment_id=902"),
                                   ("UPDATE", "images", "OLD.image_id=1901"),
                                   ("UPDATE", "users", "OLD.user_id=1")):
        revision = FormValue("revision", request(remove, form)[1]).value
        query("DELIMITER //\n"
              f"CREATE TRIGGER reject_comment_delete BEFORE {event} ON fixture_{table} FOR EACH ROW "
              f"BEGIN IF {selector} THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture'; END IF; END//\n"
              "DELIMITER ;")
        status, response, _ = request(delete, form | {"revision": revision})
        query("DROP TRIGGER reject_comment_delete;")
        require(status == 500 and "were restored" in response and query("SELECT COUNT(*) " + rows) == "3"
                and query("SELECT image_comments FROM fixture_images WHERE image_id=1901;") == "2"
                and query("SELECT user_comments FROM fixture_users WHERE user_id=1;") == original_user_count,
                f"Comment removal did not restore its rows and counters after a failed {event} on {table}.")
    status, last_page, _ = request(search + "&page=2")
    require(status == 200 and "<h3>Changed after preview</h3>" in last_page,
            "The fixture did not put the selected comment on the last page.")
    single = {"deletecomments[]": "902", "__csrf": token}
    filtered_remove = page_route(last_page, "action", "removecomment")
    status, confirm, _ = request(filtered_remove, single)
    last_page_return = page_route(confirm, "href", "findcomments")
    require(status == 200 and "<h3>Changed after preview</h3>" in request(last_page_return)[1],
            "Cancelling a bulk selection did not restore its results.")
    filtered_delete = page_route(confirm, "action", "deletecomment")
    status, _, location = request(filtered_delete, single | {"revision": FormValue("revision", confirm).value},
                                  header="location")
    delete_receipt, _ = receipt_return(location, last_page_return)
    returned = request(delete_receipt)[1]
    require(status == 302 and notice in returned
            and "Changed after preview" not in returned and "Nord" in returned and "Moderation orphan" not in returned,
            "Deleting the last result on a page did not return to the nearest filtered page with confirmation.")

    query("INSERT INTO fixture_comments (comment_id,image_id,user_id,user_name,comment_headline,comment_text,comment_date) "
          "VALUES (904,1901,1,'fixtureadmin','Moderation batch','Another comment body',1700000003);"
          "UPDATE fixture_images SET image_comments=image_comments+1 WHERE image_id=1901;")
    batch = {"deletecomments[]": ["901", "904"], "__csrf": token}
    revision = FormValue("revision", request(remove, batch)[1]).value
    status, _, first_location = request(delete, batch | {"revision": revision}, header="location")
    require(status == 302 and query("SELECT COUNT(*) " + rows) == "1"
            and query("SELECT image_comments FROM fixture_images WHERE image_id=1901;") == "0"
            and query("SELECT user_comments FROM fixture_users WHERE user_id=1;")
            == query("SELECT COUNT(*) FROM fixture_comments WHERE user_id=1;"),
            "Confirmed deletion did not refresh the image and account counters.")
    orphan = request(route + "?action=editcomment&comment_id=903")[1]
    status, _, second_location = request(update, values | {
        "comment_id": "903", "comment_headline": "Orphan updated",
        "revision": FormValue("revision", orphan).value, "__csrf": token,
    }, header="location")
    overview = route + "?action=modifycomments"
    first_receipt, _ = receipt_return(first_location, overview)
    second_receipt, _ = receipt_return(second_location, overview)
    require(status == 302 and first_receipt != second_receipt
            and notice not in request(overview)[1]
            and 'aria-label="Comment edited" tabindex="-1"' in request(second_receipt)[1]
            and 'aria-label="Comment deleted" tabindex="-1"' in request(first_receipt)[1]
            and notice not in request(first_receipt)[1]
            and notice not in request(second_receipt)[1],
            "Two writes to the same comment list did not retain independent, single-use confirmations.")
    print("ACP comments: protected search, exact gallery links, filter return, pagination, verified edits and compensated deletes passed.")


def check_categories(request, query, site, web, database, read_only):
    route = "/admin/categories.php"
    status, page, _ = request(route)
    require(status == 200 and '<div class="fourcms-categories">' in page and "Fixture &amp; albums" in page,
            "The category list did not show the existing fixture.")
    edit_link = re.search(r'<a class="fourcms-category-name" href="([^"]*action=editcat[^"]*)">Fixture &amp; albums</a>', page)
    require(edit_link
            and 'name="fourcms-category-actions"' in page and 'action=removecat' in page
            and 'action=ordercat' in page and 'cat_parent_id=' in page,
            "The category row lost its edit link or secondary actions.")
    status, editor, _ = request("/admin/" + html.unescape(edit_link[1]).split("/")[-1])
    heading = re.search(r'<header class="fourcms-acp-pagehead">(.*?)</header>', editor, re.S)
    require(status == 200 and heading and '<h1 class="fourcms-acp-title">Fixture &amp; albums</h1>' in heading[1]
            and re.search(r'<a href="[^"]*categories\.php\?action=modifycats[^"]*">Edit categories</a>', heading[1])
            and 'id="category-details-heading">Name and description</h2>' in editor,
            "The category editor lost its escaped record heading, overview breadcrumb or form section heading.")
    require(re.search(r'<select[^>]*id="category-auth_postcomment"[^>]*aria-describedby="category-auth_postcomment-hint"', editor)
            and 'In the modern gallery, posting comments requires permission to read them.' in editor,
            "The category editor did not associate the reading requirement with the posting field.")
    parent = int(query("SELECT cat_id FROM fixture_categories WHERE cat_name='Fixture & albums';"))
    query("INSERT INTO fixture_categories (cat_id,cat_name,cat_parent_id,cat_description) "
          f"VALUES (1791,'Breadcrumb & branch',{parent},''),(1792,'Breadcrumb leaf',1791,'');")
    try:
        for action, category, expected in (("editcat", 1792, "Breadcrumb leaf"),
                                           ("addcat", 1791, "Add categories"),
                                           ("removecat", 1791, "Delete category")):
            category_key = "cat_parent_id" if action == "addcat" else "cat_id"
            status, state, _ = request(f"{route}?action={action}&{category_key}={category}")
            links, current = acp_trail(state)
            ids = [parse_qs(urlsplit(url).query).get("cat_id") for _, url in links[2:]]
            require(status == 200 and current == expected and ids == [[str(parent)], ["1791"]]
                    and [label for label, _ in links[2:]] == ["Fixture & albums", "Breadcrumb & branch"],
                    f"The {action} breadcrumb lost its ordered, escaped category links.")
    finally:
        query("DELETE FROM fixture_categories WHERE cat_id IN (1791,1792);")
    status, script, _ = request("/admin/fourcms-admin-categories.js")
    require(status == 200 and 'syncPositions' in script, "The category workspace script did not load.")
    for extension in ("css", "js"):
        asset = site / f"admin/fourcms-admin-categories.{extension}"
        version = hashlib.sha256(asset.read_bytes()).hexdigest()[:12]
        require(f"fourcms-admin-categories.{extension}?v={version}" in page,
                f"The category workspace did not link its installed {extension.upper()} version.")
    require("data-move-filtered hidden" in page and 'data-move-category hidden aria-haspopup="dialog"' in page,
            "The category move controls lost their progressive filtered placement state.")
    status, guest, _ = request(route, jar="/tmp/categories-guest.cookies")
    require(status == 200 and 'name="loginusername"' in guest and '<div class="fourcms-categories">' not in guest
            and 'fourcms-acp-trail' not in guest,
            "The category list was exposed before administrator sign-in.")

    def post(action, fields, form=route, expected=302):
        state = request(form)[1]
        token = FormValue("__csrf", state).value
        require(token, f"Missing CSRF input for {action}.")
        snapshot = {key: FormValue(key, state).value for key in
                    ("category_edit_revision", "category_hits_at_open", "category_parent_views")} \
            if action == "updatecat" else {}
        status, body, location = request(route + "?action=" + action, snapshot | fields | {"__csrf": token},
                                         header="location")
        require(status == expected, f"Category action {action} returned HTTP {status}, expected {expected}.")
        if expected == 302:
            target = urlsplit(location)
            query_params = parse_qs(target.query)
            key = query_params.pop("receipt", [""])[0]
            row = query_params.pop("opencat", None)
            fragment = f"category-{fields['cat_id']}" if row is not None else "category-result"
            require(target.path == route and query_params == {"action": ["modifycats"]}
                    and (row is None or action == "ordercat" and row == [fields["cat_id"]])
                    and re.fullmatch(r"[a-f0-9]{32}", key) and target.fragment == fragment,
                    f"Category action {action} did not return to its own confirmation.")
            return target.path + "?" + target.query + "#" + target.fragment
        return body

    default_permissions = dict(zip(
        ("auth_viewcat", "auth_viewimage", "auth_download", "auth_upload", "auth_directupload",
         "auth_vote", "auth_sendpostcard", "auth_readcomment", "auth_postcomment"),
        ("0", "0", "2", "2", "9", "0", "0", "0", "2"), strict=True,
    ))
    fields = default_permissions | {"cat_name": "Category alpha", "cat_description": "", "cat_parent_id": "0", "cat_position": "first"}
    add = route + "?action=addcat"
    require(request(route + "?action=ordercat&move=up&cat_id=9")[0] == 405
            and request(route + "?action=deletecat&cat_id=9")[0] == 405
            and request(route + "?action=savecat", fields)[0] == 403,
            "A category mutation accepted GET or a missing CSRF token.")

    if read_only:
        post("savecat", fields, add, 409)
        require(query("SELECT COUNT(*) FROM fixture_categories WHERE cat_name='Category alpha';") == "0",
                "A failed media-directory creation left a category row.")
        print("Read-only category creation retained the previous catalogue.")
        return

    for base in ("media", "thumbnails"):
        (site / "data" / base).chmod(0o777)
        stage = f"/data/{base}/.fourcms-category-1-fixture"
        execute(["docker", "exec", "-u", "www-data", web, "sh", "-ec",
                 'mkdir "$1"; printf %s private > "$1/fixture.png"',
                 "category-fixture", "/var/www/html" + stage])
        require(request(stage + "/fixture.png")[0] == 403, "Apache exposed a category staging directory.")
        execute(["docker", "exec", "-u", "www-data", web, "sh", "-ec",
                 'rm "$1/fixture.png"; rmdir "$1"', "category-fixture", "/var/www/html" + stage])

    # These requests verify persistence and use only synthetic, isolated addresses.
    execute(["docker", "exec", "-u", "www-data", web, "php", "-r",
             '$p="/var/www/html/config.php"; $s=file_get_contents($p); '
             'if (!is_string($s) || !str_ends_with($s, "?>")) {exit(1);} '
             'file_put_contents($p, substr($s, 0, -2).'
             "'$captcha_enable_upload = $captcha_enable_comments = $captcha_enable_postcards = 0;'"
             '."\n?>");'])
    title = "Benny's \"albums\" \\ Nord"
    alpha_receipt = post("savecat", fields | {"cat_name": title, "auth_viewcat": "3",
                              "cat_description": '<p class="fixture">Grüße <strong>Nord</strong></p>'}, add)
    alpha = int(query("SELECT cat_id FROM fixture_categories WHERE HEX(cat_name)='" + title.encode().hex().upper() + "';"))
    beta_receipt = post("savecat", fields | {"cat_name": "Category beta", "cat_position": "last"}, add)
    beta = int(query("SELECT cat_id FROM fixture_categories WHERE cat_name='Category beta';"))
    head_status, head_headers, _ = request(alpha_receipt, head=True)
    require(alpha_receipt != beta_receipt
            and 'id="category-result"' not in request(route)[1]
            and 'id="category-result"' not in request(alpha_receipt.replace("action=modifycats", "action=addcat"))[1]
            and 'id="category-result"' not in request(alpha_receipt, jar="/tmp/categories-guest.cookies")[1]
            and head_status == 200 and re.search(r"^Cache-Control:.*\bno-store\b", head_headers, re.I | re.M),
            "An unrelated view or HEAD request consumed or disclosed a category confirmation.")
    status, second_confirmation, _ = request(beta_receipt)
    require(status == 200 and f'#category-{beta}"' in second_confirmation
            and 'Current path · Category beta' in second_confirmation
            and f'#category-{alpha}"' not in second_confirmation,
            "Opening the second receipt did not identify only its own category.")
    status, created_page, _ = request(alpha_receipt)
    receipt = re.search(r'<div class="[^"]*fourcms-category-receipt"[^>]*>(.*?)</div>', created_page, re.S)
    require(status == 200 and receipt and 'Category created.' in receipt[1]
            and 'Current path · ' in receipt[1] and 'Group access' in receipt[1]
            and title in html.unescape(receipt[1])
            and f'#category-{alpha}"' in receipt[1]
            and f'../categories.php?cat_id={alpha}' in receipt[1]
            and f'images.php?action=addimages&amp;cat_id={alpha}#image-create-batch' in receipt[1],
            "The creation receipt lost the saved name, tree, gallery or upload link.")
    def check_receipt_replay(receipt_url, row=None):
        status, _, location = request(receipt_url, header="location")
        target = urlsplit(location)
        parameters = parse_qs(target.query)
        expected_outline = {"opencat": [str(row)]} if row is not None else {}
        require(status == 302 and "receipt" not in parameters and parameters.get("action") == ["modifycats"]
                and {key: value for key, value in parameters.items() if key != "action"} == expected_outline
                and target.fragment == (f"category-{row}" if row is not None else "acp-content"),
                "A used category receipt did not return to the clean tree URL.")
        clean_status, page, _ = request(target.path + "?" + target.query)
        require(clean_status == 200 and 'id="category-result"' not in page,
                "Reopening an already viewed receipt displayed a notice.")

    check_receipt_replay(alpha_receipt)
    require((site / "data/media" / str(alpha)).is_dir() and (site / "data/thumbnails" / str(alpha)).is_dir(),
            "Category creation did not provision both media directories.")
    status, gallery, _ = request(f"/categories.php?cat_id={alpha}")
    head = re.search(r"<title>(.*?)</title>", gallery)
    require(status == 200 and head and html.unescape(head[1]).startswith(title + " - "),
            "The public category title did not preserve the saved spelling.")
    require(query(f"SELECT HEX(cat_description) FROM fixture_categories WHERE cat_id={alpha};")
            == "<p>Grüße <strong>Nord</strong></p>".encode().hex().upper(),
            "The category did not retain the supported description formatting and filter its attributes.")

    child_form = add + f"&cat_parent_id={alpha}"
    status, inherited, _ = request(child_form)
    require(status == 200 and re.search(r'name="auth_viewcat"[^>]*>\s*.*?<option value="3"\s+selected', inherited, re.DOTALL),
            "The subcategory form did not inherit the parent's visibility setting.")
    require(f'action=modifycats&amp;opencat={alpha}' in inherited and f'#category-{alpha}">Cancel</a>' in inherited,
            "Cancelling subcategory creation did not return to its existing parent.")
    require('id="category-details-heading"' in inherited and 'id="category-placement-heading"' in inherited
            and 'id="category-permissions-heading"' in inherited
            and 'data-category-parent="0"' in inherited and 'action=savecat' in inherited,
            "The subcategory form lost its sections or unfiltered position choices for use without JavaScript.")
    post("savecat", fields | {"cat_name": "Category child", "cat_parent_id": str(alpha), "auth_viewcat": "3"}, child_form)
    child = int(query("SELECT cat_id FROM fixture_categories WHERE cat_name='Category child';"))
    require(query(f"SELECT cat_parent_id,auth_viewcat FROM fixture_categories WHERE cat_id={child};") == f"{alpha}\t3",
            "The child category lost its parent or visibility setting.")
    query(f"UPDATE fixture_categories SET auth_viewcat=0 WHERE cat_id={child};")
    status, folded, _ = request(route + "?action=modifycats&closeall=1")
    inherited_row = folded.split(f'<li data-category-id="{child}"', 1)[1].split('class="fourcms-category-menu"', 1)[0]
    require("fourcms-category-restricted" in inherited_row and "Group access" in inherited_row
            and 'fourcms-category-inherited">inherited' in inherited_row,
            "An inherited category restriction was not shown in the tree.")
    query(f"UPDATE fixture_categories SET auth_viewcat=3 WHERE cat_id={child};")
    require(status == 200 and re.search(r'<details class="fourcms-category-branch"\s*>', folded)
            and "Category child" in folded
            and re.search(r'href="[^"]*openall=1" data-category-expand="open"', folded)
            and re.search(r'href="[^"]*closeall=1" data-category-expand="close"', folded)
            and "data-category-outline-override" in folded,
            "Collapse all broke the category tree or its native expansion links.")
    _, direct_outline, _ = request(route + f"?action=modifycats&opencat={alpha}&opencat={child}&closecat=invalid")
    require(f'data-category-outline-target="{child}"' in direct_outline
            and "data-category-outline-override" not in direct_outline,
            "The enhanced tree did not receive the same validated category as the native outline.")
    require('class="fourcms-category-filter" hidden' in folded and 'id="category-filter"' in folded
            and 'class="fourcms-category-results mb-0" role="status"' in folded
            and 'aria-describedby="category-path-hint"' in folded and 'Example path: City / Roads' in folded
            and 'class="btn btn-sm fourcms-category-locate" hidden' in folded
            and f'aria-label="Show in tree: Category child (#{child})"' in folded
            and f'data-category-id="{child}"' in folded and 'class="fourcms-category-visibility"' in folded
            and 'class="fourcms-category-menu-add-child"' in folded
            and f'action=addcat&amp;cat_parent_id={alpha}' in folded,
            "The category tree lost its progressive filter, visibility label or direct child action.")

    def ordered():
        return query("SELECT cat_id FROM fixture_categories WHERE cat_parent_id=0 ORDER BY cat_order,cat_name,cat_id;")

    before = ordered().splitlines()
    require(before[0] == str(alpha) and before[-1] == str(beta), "Explicit first and last positions were not honored.")
    def revision():
        match = re.search(r'<ul class="fourcms-category-tree" role="list" data-order-revision="([a-f0-9]{64})"', request(route)[1])
        require(match, "Missing category order revision.")
        return match[1]

    move = {"cat_id": str(alpha), "move": "position", "order_revision": revision(), "position": str(len(before))}
    order_receipt = post("ordercat", move)
    _, receipt_page, _ = request(order_receipt)
    require(urlsplit(order_receipt).fragment == f'category-{alpha}'
            and 'class="fourcms-category-inline-receipt"' in receipt_page
            and f'data-category-result-position> · Current position {len(before)} of {len(before)}</span>' in receipt_page,
            "The order confirmation lost the moved category or its current sibling position.")
    check_receipt_replay(order_receipt, alpha)
    post("ordercat", move | {"position": "1"}, expected=409)
    move["order_revision"] = revision()
    post("ordercat", move | {"position": str(len(before) + 1)}, expected=422)
    post("ordercat", move | {"cat_id": str(child), "position": "1"}, expected=409)
    require(ordered().splitlines() == before[1:] + before[:1], "Position or conflict handling changed sibling order.")
    post("ordercat", move | {"position": "1"})
    require(ordered().splitlines() == before, "Restoring the first position failed.")

    def destination_revision(page, category):
        match = re.search(rf'<li data-category-id="{category}"[^>]+data-target-revision="([a-f0-9]{{64}})"', page)
        require(match, f"Missing placement revision for category {category}.")
        return match[1]

    # Move a root category below a second-level entry, and move it back.
    # Existing gallery permissions and the IDs associated with media are not rewritten.
    page = request(route)[1]
    root_revision = re.search(r'data-root-revision="([a-f0-9]{64})"', page)
    require(root_revision, "Missing top-level placement revision.")
    nest = {"cat_id": str(beta), "move": "position", "order_revision": revision(),
            "source_parent_revision": root_revision[1],
            "destination_parent": str(child), "target_revision": destination_revision(page, child),
            "source_view_rule": "0", "position": "1"}
    post("ordercat", nest | {"cat_id": str(alpha)}, expected=422)
    post("ordercat", nest | {"destination_parent": str(beta)}, expected=422)
    post("ordercat", nest | {"target_revision": "a" * 64}, expected=409)
    post("ordercat", nest | {"source_parent_revision": "a" * 64}, expected=409)
    post("ordercat", nest | {"position": "2"}, expected=422)
    query(f"UPDATE fixture_categories SET auth_viewcat=2 WHERE cat_id={alpha};")
    post("ordercat", nest, expected=409)
    query(f"UPDATE fixture_categories SET auth_viewcat=3 WHERE cat_id={alpha};"
          f"UPDATE fixture_categories SET auth_viewcat=2 WHERE cat_id={beta};")
    post("ordercat", nest, expected=409)
    query(f"UPDATE fixture_categories SET auth_viewcat=0 WHERE cat_id={beta};")
    require(ordered().splitlines() == before, "Rejected nesting changed the tree.")
    query("DELIMITER //\n"
          "CREATE TRIGGER reject_nested_rank BEFORE UPDATE ON fixture_categories FOR EACH ROW "
          f"BEGIN IF OLD.cat_id={beta} AND OLD.cat_order<>NEW.cat_order THEN "
          "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture'; END IF; END//\n"
          "DELIMITER ;")
    try:
        post("ordercat", nest, expected=500)
        require(ordered().splitlines() == before, "A rank failure left the category in its new parent.")
    finally:
        query("DROP TRIGGER reject_nested_rank;")
    moved_receipt = post("ordercat", nest)
    require(query(f"SELECT cat_parent_id,cat_name FROM fixture_categories WHERE cat_id={beta};") == f"{child}\tCategory beta",
            "Moving a category below a child lost its parent or name.")
    gallery_status, moved_album, _ = request(f"/categories.php?cat_id={beta}")
    links, current = gallery_trail(moved_album)
    require(gallery_status == 200 and current == "Category beta"
            and [label for label, _ in links[1:]] == [title, "Category child"],
            "The public breadcrumb did not follow the saved nested placement.")
    guest_status, _, guest_redirect = request(f"/categories.php?cat_id={beta}", jar="/tmp/category-placement-guest.cookies",
                                              header="location")
    require(guest_status == 302 and urlsplit(guest_redirect).path.endswith("/index.php"),
            "The saved move exposed a category to guests beneath a restricted ancestor.")
    saved = request(moved_receipt)[1]
    require("Category moved." in saved and 'class="fourcms-category-inline-receipt"' in saved
            and "Category child › Category beta" in saved and urlsplit(moved_receipt).fragment == f'category-{beta}',
            "The saved move receipt lost the new path or its category anchor.")
    check_receipt_replay(moved_receipt, beta)
    root_revision = re.search(r'data-root-revision="([a-f0-9]{64})"', saved)
    require(root_revision, "Missing top-level placement revision.")
    source_revision = hashlib.sha256(f"{child}/{beta}".encode()).hexdigest()
    post("ordercat", nest | {"destination_parent": "0", "target_revision": root_revision[1],
                             "source_parent_revision": destination_revision(saved, child),
                             "order_revision": source_revision, "position": str(len(before))})
    require(ordered().splitlines() == before, "Moving to the main level lost the selected position.")
    gallery_status, root_album, _ = request(f"/categories.php?cat_id={beta}", jar="/tmp/category-placement-guest.cookies")
    links, current = gallery_trail(root_album)
    require(gallery_status == 200 and current == "Category beta" and len(links) == 1,
            "The public breadcrumb retained the former parent after returning to the main level.")

    post("ordercat", {"cat_id": str(alpha), "move": "up"})
    require(ordered().splitlines() == before, "Moving the first sibling up changed the order.")
    post("ordercat", {"cat_id": str(beta), "move": "up"})
    require(ordered().splitlines() == before[:-2] + [before[-1], before[-2]], "A move did not swap neighboring siblings.")

    # A nonstandard stored permission must survive an unrelated edit. It is
    # local to the existing record and cannot become a new category default.
    query(f"UPDATE fixture_categories SET auth_download=7 WHERE cat_id={child};")
    edit_child = route + f"?action=editcat&cat_id={child}"
    status, custom, _ = request(edit_child)
    require(status == 200 and re.search(r'name="auth_download"[^>]*>(?:(?!</select>).)*<option value="7" selected', custom, re.S),
            "The editor failed to select the stored custom permission.")
    require(f'../categories.php?cat_id={child}' in custom and f'#category-{child}">Cancel</a>' in custom,
            "The editor lost the links to the saved gallery record or its place in the tree.")
    status, nested, _ = request(add + f"&cat_parent_id={child}")
    require(status == 200 and re.search(r'name="auth_download"[^>]* required[^>]*>\s*<option value="" selected', nested),
            "An unsupported inherited permission needs an explicit choice.")
    def edit_snapshot(page):
        return {key: FormValue(key, page).value for key in
                ("category_edit_revision", "category_hits_at_open", "category_parent_views")}

    original_edit = edit_snapshot(custom)
    query(f"UPDATE fixture_categories SET cat_hits=17 WHERE cat_id={child};")
    updated_receipt = post("updatecat", fields | original_edit | {"cat_id": str(child), "cat_name": "Renamed child", "cat_parent_id": str(alpha),
                               "cat_hits": "0", "cat_position": "keep", "auth_viewcat": "3", "auth_download": "7"},
         edit_child)
    require(query(f"SELECT auth_download,cat_hits FROM fixture_categories WHERE cat_id={child};") == "7\t17",
            "Renaming changed the stored custom permission or reset concurrent gallery views.")
    renamed = request(updated_receipt)[1]
    require("Renamed child" in renamed and f'#category-{child}"' in renamed and "Category saved." in renamed,
            "The edit receipt did not identify the saved name and permit inspection in the tree.")
    conflict = post("updatecat", fields | original_edit | {"cat_id": str(child), "cat_name": "Earlier draft",
                    "cat_parent_id": str(beta), "cat_hits": "0", "cat_position": "last", "auth_viewcat": "0"},
                    edit_child, 409)
    require(FormValue("cat_name", conflict).value == "Earlier draft"
            and 'Edit the current version (new tab)' in conflict
            and re.search(r'<button[^>]+type="submit" disabled>Save changes</button>', conflict)
            and query(f"SELECT cat_name,cat_parent_id,auth_viewcat FROM fixture_categories WHERE cat_id={child};")
            == f"Renamed child\t{alpha}\t3",
            "A stale editor lost its draft or overwrote the latest category.")
    proposed = fields | {"cat_id": str(child), "cat_name": "Draft with a new parent",
                         "cat_parent_id": str(beta), "cat_hits": "17", "cat_position": "last", "auth_viewcat": "0"}
    snapshot = edit_snapshot(request(edit_child)[1])
    query(f"UPDATE fixture_categories SET auth_viewcat=2 WHERE cat_id={beta};")
    conflict = post("updatecat", proposed | snapshot, edit_child, 409)
    require(re.search(rf'<option value="{beta}" selected(?:\s|>)', conflict)
            and query(f"SELECT cat_parent_id FROM fixture_categories WHERE cat_id={child};") == str(alpha),
            "The editor saved a draft against a destination whose visibility changed.")
    query(f"UPDATE fixture_categories SET auth_viewcat=0 WHERE cat_id={beta};"
          "INSERT INTO fixture_categories (cat_name,cat_parent_id,cat_description) "
          "VALUES ('Temporary destination',0,'');")
    temporary_parent = int(query("SELECT cat_id FROM fixture_categories WHERE cat_name='Temporary destination';"))
    snapshot = edit_snapshot(request(edit_child)[1])
    query(f"DELETE FROM fixture_categories WHERE cat_id={temporary_parent};")
    conflict = post("updatecat", proposed | snapshot | {"cat_parent_id": str(temporary_parent)}, edit_child, 409)
    require(f"#{temporary_parent}" in conflict and FormValue("cat_name", conflict).value == "Draft with a new parent",
            "The editor hid the proposed parent after that parent was removed.")
    snapshot = edit_snapshot(request(edit_child)[1])
    query(f"UPDATE fixture_categories SET cat_parent_id={beta} WHERE cat_id={child};")
    conflict = post("updatecat", proposed | snapshot | {"cat_parent_id": str(alpha), "cat_position": "keep"},
                    edit_child, 409)
    require(re.search(r'<li>[^<]+ · Keep position</li>', conflict),
            "The conflict replaced the previous position without identifying the draft's selection.")
    query(f"UPDATE fixture_categories SET cat_parent_id={alpha} WHERE cat_id={child};")

    query(f"INSERT INTO fixture_groupaccess (group_id,cat_id,auth_viewcat) VALUES (9,{child},1);")
    draft = "Unsaved name after validation"
    invalid = post("updatecat", fields | {"cat_id": str(alpha), "cat_name": draft, "cat_parent_id": str(child), "cat_hits": "0"},
                   route + f"?action=editcat&cat_id={alpha}", 422)
    saved_heading = re.search(r'<h1 class="fourcms-acp-title">([^<]+)</h1>', invalid)
    require(saved_heading and html.unescape(saved_heading[1]) == title and FormValue("cat_name", invalid).value == draft,
            "An invalid edit lost its saved record heading or the submitted draft.")
    require(query(f"SELECT cat_parent_id FROM fixture_categories WHERE cat_id={alpha};") == "0",
            "The category write introduced a parent cycle.")
    unsaved_move = post("updatecat", fields | {"cat_id": str(child), "cat_name": draft, "cat_parent_id": str(beta),
                                             "cat_hits": "invalid", "cat_position": "last", "auth_viewcat": "3"},
                        edit_child, 422)
    links, current = acp_trail(unsaved_move)
    require(current == "Renamed child" and links[-1][0] == title and FormValue("cat_name", unsaved_move).value == draft
            and FormValue("cat_hits", unsaved_move).value == FormValue("category_hits_at_open", unsaved_move).value,
            "The breadcrumb presented a rejected name or parent as a saved location.")
    post("updatecat", fields | {"cat_id": str(child), "cat_name": "Category child", "cat_parent_id": str(beta),
                                "cat_hits": "12", "cat_position": "keep", "auth_viewcat": "3"},
         route + f"?action=editcat&cat_id={child}")
    require(query(f"SELECT cat_parent_id,cat_hits,auth_viewcat FROM fixture_categories WHERE cat_id={child};")
            == f"{beta}\t12\t3" and query(f"SELECT COUNT(*) FROM fixture_groupaccess WHERE cat_id={child};") == "1",
            "Moving a category lost its metadata or group assignment.")
    links, current = acp_trail(request(edit_child)[1])
    require(current == "Category child" and links[-1][0] == "Category beta",
            "The category breadcrumb did not follow its confirmed move.")

    query(f"INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,image_media_file,image_active,image_allow_comments) "
          f"VALUES (801,{child},'Category fixture','','','held.png',1,1);"
          f" INSERT INTO fixture_images_temp (image_id,cat_id,image_name,image_description,image_keywords) "
          f"VALUES (802,{child},'Pending category fixture','','');"
          " INSERT INTO fixture_wordlist (word_id,word_text) VALUES (900,'categoryfixture');"
          " INSERT INTO fixture_wordmatch (image_id,word_id,name_match) VALUES (801,900,1);")
    # The category inventory and both destinations must agree even when the
    # gallery cache is stale and a child holds inactive and unreviewed images.
    query("UPDATE fixture_images SET image_active=0 WHERE image_id=801;")
    try:
        status, inventory, _ = request(route)
        require(status == 200 and 'id="category-scope"' in inventory, "Missing category inventory filters.")
        def inventory_row(category):
            return inventory.split(f'<li data-category-id="{category}"', 1)[1].split('class="fourcms-category-menu"', 1)[0]

        parent_row = inventory_row(beta)
        child_row = inventory_row(child)
        require('without' in parent_row and 'fourcms-category-pending' not in parent_row
                and 'inactive pending restricted' in child_row
                and 'fourcms-category-inactive' in child_row and 'Inactive 1' in child_row
                and 'Awaiting review 1' in child_row,
                "Category counts mixed descendants, inactive images or pending uploads.")
        require('fourcms-category-folder' not in inventory,
                "The category list still renders the unnecessary folder icon.")

        def follow(row, kind):
            href = re.search(r'<a class="[^"]*\bfourcms-category-' + kind + r'\b[^"]*" href="([^"]+)"', row)
            require(href, "Missing category inventory destination.")
            target = urlsplit(urljoin(route, html.unescape(href[1])))
            status, body, _ = request(target.path + '?' + target.query)
            require(status == 200, "Category inventory destination failed.")
            return body

        queue = follow(child_row, 'pending')
        require(queue.count(f'<option value="{child}" selected') == 1
                and 'Category fixture' in follow(child_row, 'count') and 'Category fixture' not in follow(parent_row, 'count')
                and 'Pending category fixture' in queue,
                "Category inventory links did not open the corresponding image and review lists.")
        # An unlisted category must not silently turn into "all" on the next submit.
        missing = 4294967294
        expected = int(query("SELECT COUNT(*) FROM fixture_images_temp;")) + 1
        query(f"INSERT INTO fixture_images_temp (image_id,cat_id,image_name,image_description,image_keywords) "
              f"VALUES (803,{missing},'Unassigned review fixture','','');")
        try:
            status, unassigned, _ = request(route)
            totals = re.search(r'<dl class="fourcms-category-totals">.*?</dl>', unassigned, re.S)
            require(status == 200 and totals and re.search(
                rf'href="[^"]*validateimages[.]php[?]action=validateimages[^"]*">{expected}<span', totals[0]),
                "The global review count omitted an upload with no available category.")
        finally:
            query("DELETE FROM fixture_images_temp WHERE image_id=803;")
        status, unlisted, _ = request(f"/admin/validateimages.php?action=validateimages&cat_id={missing}")
        require(status == 200 and f'<option value="{missing}" selected>#{missing}</option>' in unlisted
                and 'Pending category fixture' not in unlisted, "Review filter lost an unlisted category.")
    finally:
        query("UPDATE fixture_images SET image_active=1 WHERE image_id=801;")
    print("ACP category inventory, inactive images, direct counts and scoped review links passed.")
    media = site / "data/media" / str(child)
    execute(["docker", "exec", "-u", "www-data", web, "sh", "-ec",
             'printf %s retained > "$1/held.png"; ln -s ../index.html "$1/outside-link"',
             "category-fixture", f"/var/www/html/data/media/{child}"])

    confirm = route + f"?action=removecat&cat_id={beta}"
    pending_page = request(confirm)[1]
    revision = FormValue("category_revision", pending_page).value
    require(revision and re.search(r'<button[^>]*type="submit"[^>]*disabled', pending_page),
            "The delete confirmation remained enabled with pending uploads.")
    post("deletecat", {"cat_id": str(beta), "category_revision": revision}, confirm, 409)
    query("DELETE FROM fixture_images_temp WHERE image_id=802;")
    unknown = request(confirm)[1]
    require("unregistered files" in unknown and re.search(r'<button[^>]*type="submit"[^>]*disabled', unknown),
            "The category deletion remained enabled with an unregistered symlink.")
    post("deletecat", {"cat_id": str(beta), "category_revision": FormValue("category_revision", unknown).value}, confirm, 409)
    require((media / "outside-link").is_symlink() and (site / "data/media/index.html").is_file(),
            "A rejected operation modified unregistered media.")
    execute(["docker", "exec", "-u", "www-data", web, "sh", "-ec", 'unlink "$1/outside-link"',
             "category-fixture", f"/var/www/html/data/media/{child}"])
    stale = FormValue("category_revision", request(confirm)[1]).value
    execute(["docker", "exec", "-u", "www-data", web, "sh", "-ec", 'printf %s changed > "$1/held.png"',
             "category-fixture", f"/var/www/html/data/media/{child}"])
    post("deletecat", {"cat_id": str(beta), "category_revision": stale}, confirm, 409)
    require((media / "held.png").read_text() == "changed", "Deletion did not protect a media file changed after confirmation.")
    execute(["docker", "exec", "-u", "www-data", web, "sh", "-ec", 'printf %s retained > "$1/held.png"',
             "category-fixture", f"/var/www/html/data/media/{child}"])
    stale = FormValue("category_revision", request(confirm)[1]).value
    ranking_detail = f"/details.php?image_id=801&from_rank=downloads&from_rank_category={child}"
    status, comment_detail, _ = request(ranking_detail)
    form = re.search(r'<form class="fourcms-gallery-comment-form"[^>]*action="([^"]*)"[^>]*>.*?</form>',
                     comment_detail, re.DOTALL)
    require(status == 200 and form, "The ranked detail did not expose a comment form.")
    target = urlsplit(html.unescape(form[1]))
    gallery_token = FormValue("__csrf", form[0]).value
    require(gallery_token, "The gallery did not expose a comment form token.")
    comment = {"action": "postcomment", "id": "801", "image_id": "801", "user_name": "fixtureadmin",
               "comment_headline": "Before deletion", "comment_text": "Category fixture comment", "__csrf": gallery_token}
    query("CREATE TRIGGER reject_gallery_comment BEFORE INSERT ON fixture_comments FOR EACH ROW "
          "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture comment write failed';")
    try:
        status, refused, _ = request("/details.php?" + target.query, comment)
        refused_form = re.search(r'<form class="fourcms-gallery-comment-form"[^>]*>.*?</form>', refused, re.S)
        require(status == 200 and refused_form and 'role="alert">The comment could not be saved.' in refused_form[0]
                and 'value="Before deletion"' in refused_form[0] and 'Category fixture comment</textarea>' in refused_form[0]
                and query("SELECT COUNT(*) FROM fixture_comments WHERE image_id=801;") == "0",
                "A failed comment write did not retain the draft and report the failure at the form.")
    finally:
        query("DROP TRIGGER reject_gallery_comment;")
    status, _, location = request("/details.php?" + target.query, comment, header="location")
    destination = urlsplit(location)
    params = parse_qs(destination.query)
    comment_id = query("SELECT comment_id FROM fixture_comments WHERE image_id=801;")
    require(status == 302 and destination.path.endswith("/details.php") and params.get("image_id") == ["801"]
            and params.get("from_rank") == ["downloads"] and params.get("from_rank_category") == [str(child)]
            and comment_id.isdecimal() and params.get("posted_comment") == [comment_id]
            and destination.fragment == f"comment{comment_id}"
            and query("SELECT comment_text FROM fixture_comments WHERE image_id=801;") == "Category fixture comment",
            "The saved comment lost its image or ranking context.")
    query("INSERT INTO fixture_images (image_id,cat_id,image_name,image_description,image_keywords,"
          f"image_active,image_allow_comments) VALUES (803,{parent},'Another discussion','','',1,1);")
    try:
        status, another_image, _ = request(f"/details.php?image_id=803&posted_comment={comment_id}")
        require(status == 200 and 'class="fourcms-detail-comments"' in another_image
                and "Your comment has been saved" not in another_image,
                "A different image consumed or showed the comment receipt.")
    finally:
        query("DELETE FROM fixture_images WHERE image_id=803;")
    status, after_comment, _ = request("/details.php?" + destination.query)
    require(status == 200 and "Before deletion" in after_comment
            and f'class="fourcms-detail-ranking-return" href="./top.php?rank=downloads&amp;cat_id={child}' in after_comment,
            "The detail after posting did not show the saved comment and its ranking return link.")
    require(re.search(rf'<article class="fourcms-comment" id="comment{comment_id}" tabindex="-1"[^>]*>\s*'
                      r'<p class="fourcms-gallery-message" role="status">Your comment has been saved</p>', after_comment)
            and "Your comment has been saved" not in request("/details.php?" + destination.query)[1],
            "The saved comment did not show its one-time receipt next to the returned comment.")
    postcard = {"action": "previewcard", "image_id": "801", "bg_color": "ffffff", "border_color": "000000",
                "font_color": "000000", "font_face": "sans-serif", "sender_name": "Fixture sender",
                "sender_email": "sender@example.invalid", "recipient_name": "Fixture recipient",
                "recipient_email": "postcard@example.invalid", "headline": "Fixture card", "message": "Category fixture card",
                "__csrf": gallery_token}
    status, preview, _ = request("/postcards.php?image_id=801", postcard)
    draft = FormValue("postcard_draft", preview).value
    require(status == 200 and draft, "The category fixture E-Card did not preview.")
    send_card = {"action": "sendcard", "image_id": "801", "postcard_draft": draft, "__csrf": FormValue("__csrf", preview).value}
    require(request("/postcards.php?image_id=801", send_card)[0] == 303 and
            query("SELECT postcard_message FROM fixture_postcards WHERE image_id=801;") == "Category fixture card",
            "The gallery postcard form did not write against an existing image.")
    captured = execute(["docker", "exec", "-u", "www-data", web, "sh", "-ec",
                        'for message in /run/fourcms-recovery/mail-*; do '
                        'if [ -f "$message" ] && grep -q "^To: postcard@example[.]invalid" "$message"; '
                        'then printf "%s\n" "$message"; rm "$message"; fi; done']).splitlines()
    require(len(captured) == 1, "The postcard did not deliver exactly once to the isolated mail transport.")
    post("deletecat", {"cat_id": str(beta), "category_revision": stale}, confirm, 409)
    require((media / "held.png").is_file(), "A stale removal deleted a media file.")

    revision = FormValue("category_revision", request(confirm)[1]).value
    query(f"INSERT INTO fixture_groupaccess (group_id,cat_id,auth_viewcat) VALUES (9,{child},1);"
          "\nDELIMITER //\n"
          "CREATE TRIGGER category_acl_fixture BEFORE DELETE ON fixture_groupaccess FOR EACH ROW BEGIN\n"
          "  SET @fixture_acl_deleted = COALESCE(@fixture_acl_deleted, 0) + 1;\n"
          "  IF @fixture_acl_deleted = 2 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='duplicate ACL fixture'; END IF;\n"
          "END//\nDELIMITER ;")
    revision = FormValue("category_revision", request(confirm)[1]).value
    post("deletecat", {"cat_id": str(beta), "category_revision": revision}, confirm, 500)
    query("DROP TRIGGER category_acl_fixture;")
    require(query(f"SELECT COUNT(*) FROM fixture_groupaccess WHERE cat_id={child};") == "2"
            and (media / "held.png").is_file(), "Partial MyISAM deletion lost an identical ACL row or its media.")

    revision = FormValue("category_revision", request(confirm)[1]).value
    query("CREATE TRIGGER category_fixture BEFORE DELETE ON fixture_categories FOR EACH ROW "
          "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='category fixture';")
    post("deletecat", {"cat_id": str(beta), "category_revision": revision}, confirm, 500)
    query("DROP TRIGGER category_fixture;")
    require((media / "held.png").read_text() == "retained" and
            query("SELECT COUNT(*) FROM fixture_images WHERE image_id=801;") == "1"
            and query("SELECT COUNT(*) FROM fixture_comments WHERE image_id=801;") == "1"
            and query("SELECT COUNT(*) FROM fixture_postcards WHERE image_id=801;") == "1"
            and query("SELECT COUNT(*) FROM fixture_wordmatch WHERE image_id=801;") == "1"
            and query(f"SELECT COUNT(*) FROM fixture_groupaccess WHERE cat_id={child};") == "2",
            "A failed category removal did not restore its records and media.")

    revision = FormValue("category_revision", request(confirm)[1]).value
    post("deletecat", {"cat_id": str(beta), "category_revision": revision}, confirm)
    require(not media.exists() and (site / "data/media/index.html").is_file()
            and query(f"SELECT COUNT(*) FROM fixture_categories WHERE cat_id IN ({beta},{child});") == "0"
            and query("SELECT COUNT(*) FROM fixture_images WHERE image_id=801;") == "0"
            and query("SELECT COUNT(*) FROM fixture_comments WHERE image_id=801;") == "0"
            and query("SELECT COUNT(*) FROM fixture_postcards WHERE image_id=801;") == "0"
            and query("SELECT COUNT(*) FROM fixture_wordmatch WHERE image_id=801;") == "0"
            and query("SELECT COUNT(*) FROM fixture_wordlist WHERE word_id=900;") == "0",
            "Confirmed removal did not clean associated rows and media or touched files outside the subtree.")
    request("/details.php?image_id=801", comment)
    request("/postcards.php?image_id=801", postcard)
    require(query("SELECT COUNT(*) FROM fixture_comments WHERE image_id=801;") == "0"
            and query("SELECT COUNT(*) FROM fixture_postcards WHERE image_id=801;") == "0",
            "The gallery recreated an association for a removed image.")
    print("ACP categories: hierarchy, permissions, literal names, sorting, guarded deletion and MyISAM compensation passed.")

    # Avoid a remote request to make a thumbnail for the synthetic upload.
    old_thumb = query("SELECT setting_value FROM fixture_settings WHERE setting_name='auto_thumbnail';")
    query("UPDATE fixture_settings SET setting_value='0' WHERE setting_name='auto_thumbnail';")
    upload_form = f"/member.php?action=uploadform&cat_id={alpha}"
    status, page, _ = request(upload_form)
    upload_token = FormValue("__csrf", page).value
    require(status == 200 and upload_token, "The category-race fixture did not expose its upload form.")
    upload = {
        "action": "uploadimage", "__csrf": upload_token, "cat_id": str(alpha), "image_name": "Upload during category removal",
        "remote_media_file": "https://fixture.invalid/photo.png", "remote_thumb_file": "",
        "image_description": "", "image_keywords": "",
    }
    key = hashlib.sha256(b"fresh_setup:4cms-review:fixture_images_temp").hexdigest()
    with subprocess.Popen(["docker", "exec", "-i", database, "sh", "-ec",
                           'exec mariadb --unbuffered --skip-column-names -u "$MARIADB_USER" '
                           '--password="$MARIADB_PASSWORD" "$MARIADB_DATABASE"'],
                          stdin=subprocess.PIPE, stdout=subprocess.PIPE, text=True) as locker:
        locker.stdin.write(f"SELECT GET_LOCK('{key}', 0);\n")
        locker.stdin.flush()
        require(locker.stdout.readline().strip() == "1", "The category-race fixture could not hold its lock.")
        with ThreadPoolExecutor(max_workers=1) as pool:
            waiting = pool.submit(request, "/member.php", upload)
            try:
                # The uploader has processed the old category and must now wait on the writer's lock.
                for _ in range(20):
                    if query("SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE STATE='User lock';") == "1":
                        break
                    time.sleep(0.06)
                else:
                    require(False, "The public upload did not wait for the shared category lock.")
                locker.stdin.write(f"DELETE FROM fixture_categories WHERE cat_id={alpha}; SELECT RELEASE_LOCK('{key}');\n")
                locker.stdin.flush()
                require(locker.stdout.readline().strip() == "1", "The category-race fixture did not release its lock.")
            finally:
                locker.stdin.close()
            status, _, _ = waiting.result()
    require(status in (200, 403) and query(f"SELECT COUNT(*) FROM fixture_images WHERE cat_id={alpha};") == "0"
            and query(f"SELECT COUNT(*) FROM fixture_images_temp WHERE cat_id={alpha};") == "0",
            "The public upload wrote a reference to a category removed while it waited.")
    query(f"UPDATE fixture_settings SET setting_value='{old_thumb}' WHERE setting_name='auto_thumbnail';")
    # The simulated concurrent deletion bypasses normal directory cleanup.
    # Require empty folders so leftover uploads fail here, before an import
    # fixture can reuse the automatically allocated category number.
    for base in ("media", "thumbnails"):
        (site / "data" / base / str(alpha)).rmdir()
    print("Public upload waited for the category lock and rejected the removed destination.")


def settings_receipt_path(location, section=None):
    target = urlsplit(location)
    parameters = parse_qs(target.query)
    keys = parameters.get("receipt", [])
    require(target.netloc == "4cms.localhost:8411" and target.path == "/admin/settings.php"
            and target.fragment == "settings-save-feedback" and parameters.get("action") == ["modifysettings"]
            and parameters.get("section") == ([section] if section else None)
            and len(keys) == 1 and re.fullmatch(r"[a-f0-9]{32}", keys[0]),
            "Settings did not redirect to a focused receipt for the saved section.")
    return target.path + "?" + target.query


def check_admin_settings(request, query, archive, site, legacy_settings):
    route = "/admin/settings.php?action=modifysettings"
    if legacy_settings:
        query("ALTER TABLE fixture_settings CONVERT TO CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci, "
              "ENGINE=MyISAM ROW_FORMAT=DYNAMIC;")
    engine = query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() "
                   "AND TABLE_NAME='fixture_settings';")
    require(engine == ("MyISAM" if legacy_settings else "InnoDB"), "The settings fixture has the wrong engine.")

    with zipfile.ZipFile(archive) as source:
        baseline = source.read("4images/admin/settings.php").decode()
    expected = set(re.findall(r'show_setting_row\("([a-z_]+)"', baseline)) - {"category_separator"}
    seen = set()
    destinations = set()
    indexes = []
    for section in ("general", "categories", "images", "uploads", "comments", "appearance", "accounts"):
        status, page, _ = request(route + "&section=" + section)
        require(status == 200 and '<form method="post" class="fourcms-settings-form"' in page
                and FormValue("settings_section", page).value == section and "<table" not in page,
                f"The {section} settings did not render as a separate form.")
        active = re.search(r'<a class="fourcms-acp-link" href="([^"]*)" aria-current="page">', page)
        expected_link = route + ("&section=" + section if section != "general" else "")
        require(page.count('class="fourcms-acp-sidebar"') == 1 and active and html.unescape(active[1]).endswith(expected_link),
                f"The {section} settings did not show a single current link in the main navigation.")
        group = set(re.findall(r'name="setting_item\[([a-z_]+)\]"', page))
        require(group and not seen.intersection(group), f"The {section} settings overlap another settings section.")
        seen.update(group)
        require('fourcms-admin-settings.js' in page and 'id="settings-matches"' in page,
                "The settings finder is missing.")
        finder = page.split('id="settings-matches"', 1)[1].split("</ul>", 1)[0]
        links = re.findall(r'<a href="([^"]*)#settings-([a-z_]+)">', finder)
        require(len(links) == len(expected) and {key for _, key in links} == expected,
                "The finder omitted or duplicated a supported setting.")
        require(all(f'id="settings-{key}"' in page for key in group),
                "A finder destination has no matching field.")
        destinations.update((section, key) for key in group)
        indexes.append((section, links))
    for current, links in indexes:
        targets = {field: html.unescape(url) for url, field in links}
        for destination, key in destinations:
            base = targets[key]
            expected_url = route + ("&section=" + destination if destination != "general" else "")
            require(base == "" if current == destination else ("/admin/" + base).endswith(expected_url),
                    f"Incorrect finder link from {current} to {destination}/{key}.")
    require(seen == expected, f"The settings fields differ from the stock page: {seen.symmetric_difference(expected)}")
    status, guest, _ = request(route, jar="/tmp/settings-guest.cookies")
    require(status == 200 and 'name="loginusername"' in guest and 'name="setting_item[site_name]"' not in guest,
            "The settings form was exposed without login.")
    settings_destination = route + '&section=uploads'
    status, uploads, _ = request(settings_destination)
    require(status == 200 and acp_trail(uploads)[1] == "Upload settings",
            "The settings breadcrumb did not mark the active section.")
    for destination in ('settings.php?section=uploads', 'settings.php?action=modifysettings&section=uploads'):
        deep_link = '/admin/index.php?' + urlencode({'goto': destination})
        status, _, location = request(deep_link, header='location')
        require(status == 302 and location.endswith(settings_destination),
                'The administration entry point did not preserve the settings section.')
        status, login, _ = request(deep_link, jar="/tmp/settings-guest.cookies")
        require(status == 200 and FormValue("redirect", login).value == settings_destination.removeprefix('/admin/'),
                'The settings section was lost at sign-in.')
    require(request("/admin/settings.php?action=updatesettings")[0] == 405
            and request("/admin/settings.php", {"action": "updatesettings"})[0] == 403,
            "The settings writer accepted an unsafe method or absent CSRF token.")

    def post_settings(values, section=None, extra=None, revision=None):
        destination = route + ("&section=" + section if section else "")
        status, form, _ = request(destination)
        csrf = FormValue("__csrf", form).value
        require(status == 200 and csrf, "The settings form did not provide a session token.")
        fields = {"action": "updatesettings", "__csrf": csrf} | {
            f"setting_item[{key}]": value for key, value in values.items()
        }
        if section:
            fields["settings_section"] = section
            fields["settings_revision"] = revision or FormValue("settings_revision", form).value
        return request("/admin/settings.php", fields | (extra or {}), header="location")

    def save(values, section=None, extra=None, notice="success"):
        status, _, location = post_settings(values, section, extra)
        require(status == 302, f"Settings did not redirect after saving (HTTP {status}).")
        status, form, _ = request(settings_receipt_path(location, section))
        require(status == 200 and f'class="alert alert-{notice}"' in form,
                "The settings did not show the save result.")
        return form

    def value(key):
        return query(f"SELECT setting_value FROM fixture_settings WHERE setting_name='{key}';")

    navigation = request(route + "&section=appearance")[1]
    require("category_separator" not in navigation and "Category delimiter" not in navigation,
            "The retired separator was still exposed in the navigation section or settings finder.")
    separator = value("category_separator")
    paging_range = value("paging_range")
    status, _, first = post_settings({"paging_range": "9"}, "appearance")
    require(status == 302, "The navigation changes could not be saved.")
    first = settings_receipt_path(first, "appearance")
    status, _, second = post_settings({"site_name": value("site_name")}, "general")
    require(status == 302, "The unchanged general settings could not be submitted.")
    second = settings_receipt_path(second, "general")
    feedback = 'id="settings-save-feedback" tabindex="-1"'
    neutral = "This confirmation is no longer available."
    require(request(first, head=True)[0] == 200 and feedback not in request(route)[1]
            and feedback not in request(first, jar="/tmp/settings-guest.cookies")[1]
            and neutral in request(first.replace("section=appearance", "section=uploads"))[1],
            "A different section, ordinary request, guest or HEAD request read or consumed the receipt.")
    status, unchanged, cache = request(second)
    require(status == 200 and feedback in unchanged and "No settings changed in this section." in unchanged
            and "no-store" in cache.split(", "),
            f"The unchanged receipt lost its status or cache protection (HTTP {status}, cache {cache!r}).")
    status, saved, _ = request(first)
    require(status == 200 and feedback in saved and 'class="alert alert-success"' in saved
            and FormValue("setting_item[paging_range]", saved).value == "9"
            and neutral in request(first)[1] and neutral in request(second)[1],
            "Receipts did not match their own submissions or were read more than once.")
    save({"paging_range": paging_range}, "appearance")
    require(post_settings({"category_separator": "obsolete form", "paging_range": "9"}, "appearance")[0] == 422
            and value("category_separator") == separator and value("paging_range") == paging_range,
            "A stale form reached the retired separator or partially updated pagination.")
    save({"paging_range": "9"}, "appearance")
    require(value("paging_range") == "9", "The remaining navigation setting could not be saved.")
    save({"paging_range": paging_range}, "appearance")

    original_name = value("site_name")
    partial_template = site / "templates/fixture-incomplete"
    partial_template.mkdir()
    for filename in ("header.html", "home.html", "footer.html"):
        (partial_template / filename).write_text("Fixture", encoding="utf-8")
    empty_template = site / "templates/fixture-empty-view"
    empty_template.mkdir()
    for filename in (
        "header.html", "footer.html", "category_dropdown_form.html", "setperpage_dropdown_form.html",
        "user_loginform.html", "user_logininfo.html", "thumbnail_bit.html", "category_bit.html",
        "random_image.html", "random_cat_image.html", "whos_online.html",
    ):
        (empty_template / filename).write_text("Fixture", encoding="utf-8")
    (empty_template / "home.html").write_text("", encoding="utf-8")
    query("INSERT INTO fixture_settings VALUES ('plugin_fixture', 'retained');")
    require(post_settings({"site_name": "Invalid request"}, extra={"setting_item[cat_cells][]": "4"})[0] == 422
            and post_settings({"site_name": "Invalid request", "plugin_fixture": "replaced"})[0] == 422
            and post_settings({"site_name": "Invalid request", "cat_cells": "0"})[0] == 422
            and post_settings({"site_name": "Invalid request", "custom_row_steps": "101"})[0] == 422
            and post_settings({"site_name": "Invalid request", "smtp_host": "mail.example.invalid:2525"})[0] == 422
            and post_settings({"site_name": "Invalid request", "cat_order": "not_an_option"})[0] == 422
            and post_settings({"site_name": "Invalid request", "language_dir": "missing-package"})[0] == 422
            and post_settings({"site_name": "Invalid request", "template_dir": "missing-package"})[0] == 422
            and post_settings({"site_name": "Invalid request", "template_dir": "fixture-incomplete"})[0] == 422
            and post_settings({"site_name": "Invalid request", "template_dir": "fixture-empty-view"})[0] == 422
            and value("site_name") == original_name and value("plugin_fixture") == "retained",
            "A malformed key, value or missing package caused a partial save.")

    require(value("cat_order") == "" and value("cat_sort") == "", "The new-install fixture already has category sort values.")
    _, default_categories, _ = request(route + "&section=categories")
    require('<option value="cat_order, cat_name" selected' in default_categories,
            "The category form does not show the actual implicit sort order.")
    save({"cat_order": "cat_order, cat_name", "cat_sort": "ASC", "cat_cells": "2"}, "categories")
    require(value("cat_order") == "cat_order, cat_name", "Saving another category setting removed the default tie-breaker.")
    save({"cat_order": "cat_name", "cat_sort": "DESC"}, "categories")
    require(value("cat_order") == "cat_name" and value("cat_sort") == "DESC", "The category sort defaults were not upserted.")
    require(post_settings({"site_name": "Wrong section"}, "categories")[0] == 422,
            "A native section form could save an unrelated setting.")

    old_site_name = FormValue("settings_revision", request(route)[1]).value
    title = "Benny's \"gallery\" \\ Fotos"
    rendered = save({"site_name": title}, "general")
    require(FormValue("setting_item[site_name]", rendered).value == title, "The settings form lost literal punctuation.")
    require(post_settings({"site_name": "Stale edit"}, "general", revision=old_site_name)[0] == 409 and value("site_name") != "Stale edit",
            "A stale form overwrote settings saved from another view.")
    save({"site_name": title}, "general", notice="info")
    require(query("SELECT HEX(setting_value) FROM fixture_settings WHERE setting_name='site_name';")
            == title.encode().hex().upper(), "Resaving the site name changed its bytes.")
    status, home, _ = request("/")
    title_match = re.search(r"<title>(.*?)</title>", home)
    script_match = re.search(r'alert\("© Copyright by " \+ (".*?")\);', home)
    require(status == 200 and title_match and html.unescape(title_match[1]).endswith(title)
            and script_match and json.loads(script_match[1]) == title,
            "The gallery did not render the saved site name in HTML and script contexts.")

    secret = "  fixture's \"secret\" \\  "
    for fields, extra in (({"smtp_password": secret}, None), ({"smtp_password": ""}, None)):
        page = save(fields, "general", extra, notice="success" if fields["smtp_password"] else "info")
        require("fixture&#039;s" not in page and "fixture's" not in page
                and FormValue("setting_item[smtp_password]", page).value == ""
                and query("SELECT HEX(setting_value) FROM fixture_settings WHERE setting_name='smtp_password';")
                == secret.encode().hex().upper(), "The stored SMTP password was exposed or changed by a blank field.")
    require(post_settings({"smtp_password": "different"}, "general", {"clear_smtp_password": "1"})[0] == 422,
            "The same submission both replaced and removed an SMTP password.")
    save({"smtp_password": ""}, "general", {"clear_smtp_password": "1"})
    require(value("smtp_password") == "", "The explicit SMTP removal did not clear the password.")

    prior_cells = value("cat_cells")
    query("DELIMITER //\n"
          "CREATE TRIGGER settings_fixture BEFORE UPDATE ON fixture_settings FOR EACH ROW BEGIN\n"
          "  IF NEW.setting_name='cat_cells' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='settings fixture'; END IF;\n"
          "END//\nDELIMITER ;")
    status, failure, _ = post_settings({"site_name": "Must roll back", "cat_cells": "4"})
    require(status == 500 and "previous values were retained" in failure.lower() and 'alert-success' not in failure
            and query("SELECT HEX(setting_value) FROM fixture_settings WHERE setting_name='site_name';")
            == title.encode().hex().upper() and value("cat_cells") == prior_cells,
            f"{engine} kept a partial settings write or signalled a successful save.")
    query("DROP TRIGGER settings_fixture;")
    save({"site_name": original_name}, "general")
    status, overridden, _ = request(route + "&l=spanish")
    require(status == 200 and '<html lang="es"' in overridden and '<option value="english" selected' in overridden
            and value("language_dir") == "english", "The temporary interface language replaced the stored default.")
    print(f"ACP settings ({engine}): stock field inventory, section saves, method and CSRF guards, validated inputs, "
          "secrets, stale forms, contextual output and database failure handling passed.")


def check_admin_users(request, query):
    route = '/admin/users.php'
    search = route + '?action=findusers'
    query("INSERT INTO fixture_users (user_id,user_name,user_email,user_level,user_joindate,user_lastaction) VALUES "
          "(12181,'Directory O''Hara <Team>','directory-001@example.invalid',2,1706745600,1706832000),"
          "(12182,'Directory Two','directory-002@example.invalid',1,1706832000,1706918400),"
          "(12183,'Directory Za','directory-003@example.invalid',2,1706918400,1707004800),"
          "(12184,'Directory Zb','directory-004@example.invalid',2,1706918400,1707004800);")

    def routes_in(body, user_id):
        return all(f'{path}&amp;user_id={user_id}' in body for path in (
            'users.php?action=edituser', 'users.php?action=removeuser',
            'usergroups.php?action=editpermissions', 'usergroups.php?action=edituser'))

    status, directory, cache = request(route + '?action=modifyusers')
    require(status == 200 and 'no-store' in cache and 'id="acp-content"' in directory
            and 'Directory O&#039;Hara &lt;Team&gt;' in directory and routes_in(directory, 12181)
            and 'member.php?action=showprofile&amp;user_id=12181' in directory,
            'The ACP directory lost initial results, protected output or account actions.')
    token = FormValue('__csrf', directory).value
    require(token, 'The directory search form did not have CSRF protection.')

    def list_users(filters, submit_route=search):
        status, body, location = request(submit_route, filters | {'__csrf': token}, header='location')
        if status != 303:
            return status, body, None
        target = urlsplit(urljoin(route, location))
        require(target.path == route and target.fragment == 'user-directory-result'
                and re.fullmatch(r'action=findusers&page=\d+&user_search=[0-9a-f]{32}', target.query),
                'The search redirect did not use only an opaque, local search reference.')
        destination = target.path + '?' + target.query
        status, body, _ = request(destination)
        return status, body, destination

    status, signed_out, _ = request(route + '?action=modifyusers', jar='/tmp/user-directory-guest.cookies')
    require(status == 200 and 'name="loginusername"' in signed_out and 'directory-001@example.invalid' not in signed_out,
            'An unauthenticated ACP request showed user data.')
    status, disabled, _ = request('/admin/fourcms-admin-users.php')
    require(status == 404, 'The directory module was accessible directly.')

    status, literal, _ = list_users({'user_name': "o'HARA <team>", 'user_email': 'DIRECTORY-001', 'user_level': '2'})
    require(status == 200 and routes_in(literal, 12181) and not routes_in(literal, 12182),
            'Literal Unicode-safe account filters did not match the stored account.')
    status, dates, _ = list_users({'user_email': 'directory-', 'dateafter': '2024-02-01', 'datebefore': '2024-02-03',
                               'lastactionafter': '2024-02-02 00:00', 'lastactionbefore': '2024-02-04 00:00:00'})
    require(status == 200 and routes_in(dates, 12182)
            and not any(routes_in(dates, user_id) for user_id in (12181, 12183, 12184)),
            'Directory date filters did not apply strict after/before search bounds.')
    stable = {'user_name': 'Directory Z', 'orderby': 'user_joindate', 'direction': 'DESC', 'limitnumber': '1'}
    status, first, destination = list_users(stable)
    require(status == 200 and routes_in(first, 12183) and not routes_in(first, 12184),
            'Directory ordering did not break ties with the account ID.')
    require(destination is not None, 'The initial search did not return a pagination reference.')
    next_page = destination.replace('&page=1&', '&page=2&')
    status, second, _ = request(next_page)
    require(html.escape(next_page.removeprefix('/admin/')) in first, 'The visible next-page link lost its search reference.')
    status_expired, expired, _ = request(next_page.replace(next_page[-32:], '0' * 32))
    require(status_expired == 410 and 'This search has expired' in expired, 'An unknown search reference did not give a recovery notice.')
    require(status == 200 and routes_in(second, 12184) and not routes_in(second, 12183),
            'Directory pagination did not preserve the active filters.')
    token = FormValue('__csrf', first).value
    require(token, 'The selection form did not have CSRF protection.')
    status, legacy, _ = list_users(stable | {'action': 'findusers', 'limitstart': '2'}, submit_route=route)
    require(status == 200 and routes_in(legacy, 12184) and not routes_in(legacy, 12183),
            'Legacy CSRF-protected POST pagination no longer reached the requested page.')
    status, none, _ = list_users({'user_name': 'Missing directory fixture'})
    require(status == 200 and not routes_in(none, 12181) and 'id="user-directory-result" tabindex="-1"' in none,
            'An empty directory search returned another account or lost its focus target.')
    for invalid in ({'dateafter': '2024-02-30'}, {'user_level': '99'}, {'limitnumber': '101'}, {'user_name[]': 'Directory'}):
        status, invalid_filter, _ = list_users(invalid)
        require(status == 422 and 'id="user-directory-result" tabindex="-1"' in invalid_filter,
                'Invalid directory filters were accepted or lost their feedback target.')

    def row_action(path, body=second):
        match = re.search(r'href="([^"]*' + re.escape(path) + r'&amp;user_id=12184[^"]*)"', body)
        require(match, f'The directory row omitted {path}.')
        target = urlsplit(urljoin(route, html.unescape(match[1])))
        return target.path + '?' + target.query

    return_link = 'href="' + html.escape(next_page.removeprefix('/admin/')) + '"'
    account_return = next_page + '&return_user=12184'
    account_link = 'href="' + html.escape(account_return.removeprefix('/admin/')) + '#user-directory-return"'
    held = {'directory_page': '2', 'user_search': next_page[-32:]}
    status, edit, _ = request(row_action('users.php?action=edituser'))
    require(status == 200 and account_link in edit and 'action="users.php#user-account-response"' in edit
            and all(FormValue(key, edit).value == value for key, value in held.items()),
            'The account editor lost the original search after another search opened.')
    keys = ('__csrf', 'user_id', 'edit_revision', 'seen_lastaction')
    update = {key: FormValue(key, edit).value for key in keys} | held
    status, invalid, _ = request(route + '?action=updateuser', update | {'user_email': 'invalid'})
    require(status == 422 and account_link in invalid and 'id="user-account-response" tabindex="-1"' in invalid,
            'A rejected account edit lost its original directory or feedback target.')
    status, saved, _ = request(route + '?action=updateuser', update | {'user_homepage': 'https://example.invalid/updated'})
    require(status == 200 and account_link in saved and 'id="user-account-response" tabindex="-1"' in saved
            and 'https://example.invalid/updated' in saved,
            f'The edit receipt lost its original directory or saved field (HTTP {status}).')
    status, returned, _ = request(account_return)
    require(status == 200 and returned.count('id="user-directory-return"') == 1
            and 'id="user-directory-return" tabindex="-1" aria-labelledby="user-directory-name-12184"' in returned,
            'Returning to the account did not focus the original result.')
    try:
        query("UPDATE fixture_users SET user_name='Moved account' WHERE user_id=12184;")
        status, moved, _ = request(account_return)
        require(status == 200 and moved.count('id="user-directory-return"') == 1
                and 'This account is no longer on this results page.' in moved and routes_in(moved, 12183),
                'A moved account did not focus the fallback notice with remaining results.')
    finally:
        query("UPDATE fixture_users SET user_name='Directory Zb' WHERE user_id=12184;")
    status, expired_return, _ = request(account_return.replace(held['user_search'], '0' * 32))
    require(status == 410 and 'id="user-directory-return" tabindex="-1"' in expired_return,
            'Returning to an expired directory search lost the recovery target.')

    query("INSERT INTO fixture_groups (group_id,group_name,group_type) VALUES (12184,'Directory workflow group',1);"
          "INSERT INTO fixture_categories (cat_id,cat_name,cat_description,auth_viewcat,auth_download) "
          "VALUES (12184,'Directory workflow album','',0,3);")
    try:
        for action, update_action, field, choices in (
            ('edituser', 'updateuser', 'group_id', {'member': '0'}),
            ('editpermissions', 'updatepermissions', 'cat_id', {}),
        ):
            target = row_action('usergroups.php?action=' + action)
            status, configured, _ = request(target + '&' + field + '=12184')
            require(status == 200 and return_link in configured
                    and configured.count('name="directory_page" value="2"') == 2
                    and configured.count('name="user_search" value="' + held['user_search'] + '"') == 2,
                    f'The {action} picker or save form lost the directory origin.')
            token_fields = {key: FormValue(key, configured).value for key in ('__csrf', 'revision')}
            form = token_fields | held | {field: '12184', 'user_id': '12184'} | choices
            status, saved, _ = request('/admin/usergroups.php?action=' + update_action, form)
            require(status == 200 and return_link in saved, f'The {action} receipt lost the original results.')
    finally:
        query("DELETE FROM fixture_groups WHERE group_id=12184;"
              "DELETE FROM fixture_categories WHERE cat_id=12184;")

    status, forged, _ = request(route + '?action=edituser&user_id=12184&directory_page=2&user_search%5B%5D=invalid')
    require(status == 200 and 'href="users.php?action=modifyusers#user-directory-result"' in forged
            and FormValue('user_search', forged).value is None,
            'An invalid return reference was kept in the account form.')

    status, confirm, _ = request(route, {'action': 'removeuser', 'deleteusers[]': ['12183', '12184'], '__csrf': token})
    require(status == 200 and 'name="deleteusers[]" value="12183"' in confirm
            and 'name="deleteusers[]" value="12184"' in confirm
            and FormValue('__csrf', confirm).value, 'Bulk selection did not reach the existing confirmation form.')
    status, single, _ = request(route + '?action=removeuser&user_id=12181')
    require(status == 200 and 'name="deleteusers[]" value="12181"' in single,
            'The per-account confirmation link did not preserve the account ID.')
    require(request(route + '?action=deleteuser', header='allow')[::2] == (405, 'POST'),
            'The account delete endpoint did not restrict writing to POST.')
    tested_token = FormValue('__csrf', confirm).value
    require(request(route, {'action': 'deleteuser', 'deleteusers[]': '0', 'delimages': '0', 'delcomments': '0', '__csrf': tested_token})[0] == 422
            and request(route, {'action': 'deleteuser', 'deleteusers[]': '12181', 'delimages[]': '1', 'delcomments': '0', '__csrf': tested_token})[0] == 422
            and request(route, {'action': 'deleteuser', 'deleteusers[]': '12181'})[0] == 403
            and query('SELECT COUNT(*) FROM fixture_users WHERE user_id BETWEEN 12181 AND 12184') == '4',
            'The original account delete handler received an invalid or unauthorized selection.')
    status, preview, _ = request(row_action('users.php?action=removeuser'))
    require(status == 200 and return_link in preview, 'The row removal preview changed the original search.')
    edit_route = row_action('users.php?action=edituser')
    status, open_editor, _ = request(edit_route)
    require(status == 200, 'The account could not be opened before the deletion test.')
    open_update = {key: FormValue(key, open_editor).value for key in keys} | held
    status, preview, _ = request(route + '?action=removeuser', held | {'deleteusers[]': '12184', '__csrf': token})
    require(status == 200 and return_link in preview, 'The bulk form changed the original search.')
    status, _, _ = list_users({'user_name': "o'HARA <team>"})
    require(status == 200, 'A second open search could not be established.')
    csrf, revision = (FormValue(key, preview).value for key in ('__csrf', 'revision'))
    status, _, location = request(route + '?action=deleteuser', {
        '__csrf': csrf, 'revision': revision, 'delimages': '0', 'delcomments': '0', 'deleteusers[]': '12184',
    }, header='location')
    require(status == 303, 'Removing a selected fixture account failed.')
    target = urlsplit(urljoin(route, location))
    require(target.path == route and 'delete_receipt=' in target.query, 'Removal did not open a local receipt.')
    status, receipt, _ = request(target.path + '?' + target.query)
    require(status == 200 and return_link in receipt, 'The removal receipt retained the search from another tab.')
    status, read_receipt, _ = request(target.path + '?' + target.query)
    require(status == 409 and return_link in read_receipt, 'Repeating a removal receipt discarded the originating directory.')
    status, remaining, _ = request(next_page)
    require(status == 200 and routes_in(remaining, 12183) and not routes_in(remaining, 12184),
            'The directory did not return to the last surviving page after removal.')
    for missing_status, missing_editor, _ in (request(edit_route), request(route + '?action=updateuser', open_update)):
        require(missing_status == 404 and account_link in missing_editor
                and 'id="user-account-response" tabindex="-1"' in missing_editor,
                'The editor lost the return target after the account was removed in another tab.')
    status, missing_account, _ = request(account_return)
    require(status == 200 and 'id="user-directory-return" tabindex="-1"' in missing_account
            and 'This account is no longer on this results page.' in missing_account and routes_in(missing_account, 12183),
            'The filtered directory did not focus the fallback after the account was deleted.')
    query('DELETE FROM fixture_users WHERE user_id BETWEEN 12181 AND 12184')


def check_admin_account_forms(request, query, web):
    route = '/admin/users.php'
    batch = route + '?action=addusers&num_newusers=2'
    status, form, _ = request(batch)
    token = FormValue('__csrf', form).value
    require(status == 200 and token and FormValue('num_newusers', form).value == '2'
            and 'name="user_password_2"' in form and FormValue('user_password_2', form).value is None,
            'The ACP batch form did not show two accounts and an empty password field.')
    password = "Fixture ü ' / \\ alpha"
    create = {'action': 'saveusers', 'num_newusers': '2', '__csrf': token,
              'user_name_1': 'Account form first', 'user_email_1': 'acp-forms-first@example.invalid',
              'user_level_1': '2', 'user_password_1': password, 'user_homepage_1': 'example.invalid/first',
              'user_icq_1': '12345', 'user_showemail_1': '1', 'user_allowemails_1': '0', 'user_invisible_1': '1',
              'user_name_2': 'Account form pending', 'user_email_2': 'acp-forms-pending@example.invalid',
              'user_level_2': '1', 'user_password_2': password}
    require(request(route + '?action=saveusers', header='allow')[::2] == (405, 'POST')
            and request(route, {key: value for key, value in create.items() if key != '__csrf'})[0] == 403,
            'Account creation did not enforce POST and CSRF.')
    query("ALTER TABLE fixture_groups AUTO_INCREMENT=53001;"
          "INSERT INTO fixture_groupaccess (group_id,cat_id,auth_viewcat) VALUES (53001,12180,1);")
    require(request(route, create | {'num_newusers': '1'})[0] == 409
            and query('SELECT COUNT(*) FROM fixture_groups WHERE group_id=53001') == '0'
            and query('SELECT auth_viewcat FROM fixture_groupaccess WHERE group_id=53001') == '1'
            and query("SELECT COUNT(*) FROM fixture_users WHERE user_email='acp-forms-first@example.invalid'") == '0',
            'Account creation reused an orphaned personal group ID or changed prior permissions.')
    query('DELETE FROM fixture_groupaccess WHERE group_id=53001;')
    query('ALTER TABLE fixture_users AUTO_INCREMENT=53002;'
          'INSERT INTO fixture_groupmatch (group_id,user_id,groupmatch_startdate,groupmatch_enddate) VALUES (53003,53002,0,0);')
    require(request(route, create | {'num_newusers': '1'})[0] == 409
            and query('SELECT COUNT(*) FROM fixture_users WHERE user_id=53002') == '0'
            and query('SELECT group_id FROM fixture_groupmatch WHERE user_id=53002') == '53003',
            'Account creation reused or deleted existing group memberships for a prior user ID.')
    query('DELETE FROM fixture_groupmatch WHERE user_id=53002;')
    status, invalid, _ = request(route, create | {'user_name_2': 'ACCOUNT FORM FIRST'})
    require(status == 422 and 'Username already exists!' in invalid and password not in invalid
            and query("SELECT COUNT(*) FROM fixture_users WHERE user_email LIKE 'acp-forms-%'") == '0',
            'A collation-equivalent name in the batch was accepted or a rejected password was echoed.')
    status, result, _ = request(route, create)
    require(status == 200 and 'Created 2 of 2 accounts.' in result and password not in result,
            'A valid account batch did not report both creations.')
    first_id = query("SELECT user_id FROM fixture_users WHERE user_email='acp-forms-first@example.invalid'")
    pending_id = query("SELECT user_id FROM fixture_users WHERE user_email='acp-forms-pending@example.invalid'")
    group_lookup = 'SELECT group_id FROM fixture_groupmatch WHERE user_id = '
    group_id = query(group_lookup + first_id)
    pending_group = query(group_lookup + pending_id)
    require(group_id.isdigit() and pending_group.isdigit() and pending_group != group_id
            and query(f'SELECT group_name FROM fixture_groups WHERE group_id={group_id} AND group_type=2') == 'Account form first',
            'The new accounts did not each have a linked personal group.')
    original_hash = query(f'SELECT user_password FROM fixture_users WHERE user_id={first_id}')
    require(original_hash.startswith('$argon2id$')
            and query(f'SELECT user_showemail,user_allowemails,user_invisible,user_icq FROM fixture_users WHERE user_id={first_id}') == '1\t0\t1\t12345',
            'The new account did not retain its password format and preferences.')
    jar = '/tmp/acp-form-public-login.cookies'
    status, signin, _ = request('/login.php', jar=jar)
    require(status == 200 and request('/login.php', {'user_name': 'Account form first', 'user_password': password,
                                                     '__csrf': FormValue('__csrf', signin).value}, jar=jar)[0] in (302, 303),
            'A created account could not sign in with quotes, Unicode and a backslash in its password.')

    def edit_form(user_id):
        status, form, _ = request(route + '?action=edituser&user_id=' + user_id)
        fields = {name: FormValue(name, form).value for name in ('__csrf', 'user_id', 'edit_revision', 'seen_lastaction')}
        require(status == 200 and fields['user_id'] == user_id and fields['edit_revision']
                and fields['__csrf'] and FormValue('user_password', form).value is None,
                'The account editor did not provide the saved account and revision.')
        return fields | {'action': 'updateuser', 'user_password': ''}

    require(request(route + '?action=edituser&user_id=2100042742')[0] == 404
            and request(route + '?action=updateuser', header='allow')[::2] == (405, 'POST'),
            'An unavailable account or non-POST edit was not rejected.')
    query(f"INSERT INTO fixture_groupaccess (group_id,cat_id,auth_viewcat) VALUES ({group_id},12180,1);"
          f"UPDATE fixture_groups SET group_name='Historical personal group' WHERE group_id={group_id};")
    old_edit = edit_form(first_id)
    update = {'user_name': 'Account form renamed', 'user_joindate': '2024-02-01T01:02:03',
              'user_lastaction': '2024-02-02T04:05'}
    for invalid_date in ('2024-02-30', '2024-03-31 02:15:00', '2024-10-27 02:15:00'):
        status, invalid, _ = request(route, old_edit | update | {'user_joindate': invalid_date})
        require(status == 422 and 'aria-invalid="true"' in invalid and '<details class="border-top pt-3" open>' in invalid,
                'An invalid date or a missing or ambiguous local time could be submitted.')
    query(f"UPDATE fixture_users SET user_homepage='https://example.invalid/revised' WHERE user_id={first_id};")
    status, stale, _ = request(route, old_edit | update)
    require(status == 409 and 'This account has changed.' in stale and 'https://example.invalid/revised' in stale,
            'The editor did not reject stale changes or render the current account.')
    query("DELIMITER //\n"
          "CREATE TRIGGER acp_account_edit_failure BEFORE UPDATE ON fixture_users FOR EACH ROW "
          "BEGIN IF NEW.user_name='Account form renamed' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture'; END IF; END//\n"
          "DELIMITER ;")
    try:
        require(request(route, edit_form(first_id) | update)[0] == 409
                and query(f'SELECT group_name FROM fixture_groups WHERE group_id={group_id}') == 'Historical personal group',
                'A rejected user update renamed its personal group.')
    finally:
        query('DROP TRIGGER acp_account_edit_failure;')
    status, updated, _ = request(route, edit_form(first_id) | update)
    require(status == 200 and FormValue('user_name', updated).value == 'Account form renamed'
            and 'type="datetime-local" id="acp-account-user_joindate"' in updated
            and 'type="datetime-local" id="acp-account-user_lastaction"' in updated
            and FormValue('user_joindate', updated).value == '2024-02-01T01:02:03'
            and FormValue('user_lastaction', updated).value == '2024-02-02T04:05:00'
            and query(f'SELECT user_password FROM fixture_users WHERE user_id={first_id}') == original_hash
            and query(f'SELECT group_name FROM fixture_groups WHERE group_id={group_id}') == 'Account form renamed'
            and query(f'SELECT auth_viewcat FROM fixture_groupaccess WHERE group_id={group_id} AND cat_id=12180') == '1',
            'Account edit did not retain its password, exact dates or related permissions.')
    fresh = edit_form(first_id)
    query(f'UPDATE fixture_users SET user_lastaction=user_lastaction+27 WHERE user_id={first_id};')
    later = query(f'SELECT user_lastaction FROM fixture_users WHERE user_id={first_id}')
    require(request(route, fresh | {'user_lastaction': fresh['seen_lastaction'].replace(' ', 'T').removesuffix(':00'), 'user_allowemails': '1'})[0] == 200
            and query(f'SELECT user_lastaction FROM fixture_users WHERE user_id={first_id}') == later,
            'The editor overwrote a newer last activity when the displayed value was unchanged.')
    new_password = "Updated ü ' / \\ beta"
    status, changed, _ = request(route, edit_form(first_id) | {'user_password': new_password})
    new_hash = query(f'SELECT user_password FROM fixture_users WHERE user_id={first_id}')
    require(status == 200 and new_password not in changed and new_hash.startswith('$argon2id$') and new_hash != original_hash,
            'The editor did not save a new Argon2id password with a blank response field.')
    jar = '/tmp/acp-form-updated-login.cookies'
    _, signin, _ = request('/login.php', jar=jar)
    credentials = {'user_name': 'Account form renamed', '__csrf': FormValue('__csrf', signin).value}
    require(request('/login.php', credentials | {'user_password': password}, jar=jar)[0] == 200
            and request('/login.php', credentials | {'user_password': new_password}, jar=jar)[0] in (302, 303),
            'The account could not sign in with only the edited password.')
    require(request(route, edit_form('1') | {'user_level': '2'})[0] == 409
            and query('SELECT user_level FROM fixture_users WHERE user_id=1') == '9',
            'The editor allowed the last administrator to be demoted.')

    activation = query("SELECT setting_value FROM fixture_settings WHERE setting_name='account_activation'")
    query("UPDATE fixture_settings SET setting_value='2' WHERE setting_name='account_activation';")
    try:
        old_key = query(f'SELECT user_activationkey FROM fixture_users WHERE user_id={pending_id}')
        status, activated, _ = request(route, edit_form(pending_id) | {'user_level': '2', 'activation': '1'})
        new_role, new_key = query(f'SELECT user_level, user_activationkey FROM fixture_users WHERE user_id={pending_id}').split('\t')
        require(status == 200 and 'could not be sent' not in activated
                and new_role == '2' and re.fullmatch(r'[0-9a-f]{32}', new_key) and new_key != old_key,
                'Activating a pending account did not store the status, rotate the key and receive a mail acknowledgement.')
        captured = execute(['docker', 'exec', web, 'sh', '-ec',
                            'for mail in /run/fourcms-recovery/mail-*; do '
                            'if [ -f "$mail" ] && grep -qi "^To: acp-forms-pending@example[.]invalid[[:space:]]*$" "$mail"; '
                            'then printf "%s\\n" "$mail"; fi; done'])
        require(len(captured.splitlines()) == 1, 'The fixture mail sink did not record exactly one activation message for the new account.')
        require(request(route, edit_form(pending_id) | {'user_level': '1'})[0] == 200,
                'The account fixture could not reset the role for a delivery failure test.')
        failure_marker = '/run/fourcms-recovery/fail-mail'
        execute(['docker', 'exec', web, 'touch', failure_marker])
        try:
            status, failed_mail, _ = request(route, edit_form(pending_id) | {'user_level': '2', 'activation': '1'})
            require(status == 200 and 'activation message could not be sent' in failed_mail
                    and query(f'SELECT user_level FROM fixture_users WHERE user_id={pending_id}') == '2',
                    'A transport failure lost the saved activation or its separate warning.')
        finally:
            execute(['docker', 'exec', web, 'rm', '-f', failure_marker])
    finally:
        query("UPDATE fixture_settings SET setting_value='" + activation + "' WHERE setting_name='account_activation';")

    query("CREATE TRIGGER acp_account_group_failure BEFORE INSERT ON fixture_groupmatch FOR EACH ROW "
          "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture';")
    try:
        rejected = {'action': 'saveusers', 'num_newusers': '1', '__csrf': token, 'user_name_1': 'Account form undo',
                    'user_email_1': 'acp-forms-undo@example.invalid', 'user_level_1': '2', 'user_password_1': password}
        status, undone, _ = request(route, rejected)
        require(status == 409 and 'Created 0 of 1 accounts.' in undone
                and query("SELECT COUNT(*) FROM fixture_users WHERE user_email='acp-forms-undo@example.invalid'") == '0'
                and query("SELECT COUNT(*) FROM fixture_groups WHERE group_name='Account form undo'") == '0',
                'A failed personal group membership left behind an incomplete account.')
    finally:
        query('DROP TRIGGER acp_account_group_failure;')
    query(f'DELETE FROM fixture_groupaccess WHERE group_id={group_id} AND cat_id=12180;'
          f'DELETE FROM fixture_groupmatch WHERE user_id IN ({first_id},{pending_id});'
          f'DELETE FROM fixture_groups WHERE group_id IN ({group_id},{pending_group});'
          f'DELETE FROM fixture_users WHERE user_id IN ({first_id},{pending_id});')


def check_admin_groups(request, query, admin_password, site, web):
    route = '/admin/usergroups.php'
    user_id = '15721'
    personal_user = '15722'
    parent_id = '15721'
    child_id = '15722'
    middle_id = '15723'
    query("INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level) "
          "SELECT 15721,'ACL member','acl-member@example.invalid',user_password,2 FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level) "
          "SELECT 15722,'ACL personal','acl-personal@example.invalid',user_password,2 FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_categories (cat_id,cat_name,cat_description,cat_parent_id,auth_viewcat,auth_download,auth_readcomment) VALUES "
          "(15721,'Scoped ACL parent','',0,3,3,0),(15723,'Scoped ACL middle','',15721,0,3,0),"
          "(15722,'Scoped ACL child','',15723,0,3,0);")

    def form(action, params=None):
        path = route + '?' + urlencode({'action': action} | (params or {}))
        status, body, _ = request(path)
        require(status == 200 and 'id="acp-content"' in body, f'The group form {action} returned HTTP {status}.')
        fields = {name: FormValue(name, body).value for name in ('__csrf', 'revision')}
        return body, {name: value for name, value in fields.items() if value is not None} | (params or {})

    _, initial = form('modifygroups')
    def save(action, data):
        return request(route + '?action=' + action, data)[:2]

    status, _, _ = request(route + '?action=addgroup', header='allow')
    require(status == 405 and save('addgroup', {'group_name': 'Unauthorized fixture'})[0] == 403,
            'Group creation did not enforce POST and CSRF.')
    query("ALTER TABLE fixture_groups AUTO_INCREMENT=54001;"
          "INSERT INTO fixture_groupaccess (group_id,cat_id,auth_viewcat) VALUES (54001,15721,1);")
    status, orphaned = save('addgroup', initial | {'group_name': 'Unsafe inherited group'})
    require(status == 409 and 'orphaned memberships or permissions' in orphaned
            and query('SELECT COUNT(*) FROM fixture_groups WHERE group_id=54001') == '0'
            and query('SELECT auth_viewcat FROM fixture_groupaccess WHERE group_id=54001') == '1',
            'Group creation claimed or removed a prior orphaned grant.')
    query('DELETE FROM fixture_groupaccess WHERE group_id=54001;')
    status, listed = save('addgroup', initial | {'group_name': "ACL Team O'Hara <Test>"})
    require(status == 200 and 'ACL Team O&#039;Hara &lt;Test&gt;' in listed,
            'Group creation did not store literal names or escape the list output.')
    group_id = query("SELECT group_id FROM fixture_groups WHERE group_name='ACL Team O''Hara <Test>' AND group_type=1")
    require(group_id.isdigit(), 'The named group was not stored.')
    require(save('addgroup', initial | {'group_name': "acl team o'hara <test>"})[0] == 409,
            'An existing collation-equivalent group name was accepted.')
    group = {'group_id': group_id}
    _, rename = form('editgroup', group)
    require(save('updategroup', rename | {'group_name': 'Scoped ACL team'})[0] == 200
            and query(f'SELECT group_name FROM fixture_groups WHERE group_id={group_id}') == 'Scoped ACL team',
            'Renaming did not preserve the group ID.')
    require(save('updategroup', rename | {'group_name': 'Stale group name'})[0] == 409,
            'A stale group rename was accepted.')
    deeplink = route + '?' + urlencode({'action': 'editpermissions', 'cat_id': child_id, 'group_id': group_id})
    guest = '/tmp/acp-group-deeplink.cookies'
    status, signin, _ = request(deeplink, jar=guest)
    require(status == 200 and FormValue('redirect', signin).value == deeplink.removeprefix('/admin/'),
            'Signing in to a group permissions deep link lost its category or group ID.')

    target = group | {'user_id': user_id}
    query(f"INSERT INTO fixture_groups (group_name,group_type) VALUES ('Other group fixture',1);"
          f"INSERT INTO fixture_groupmatch (group_id,user_id,groupmatch_startdate,groupmatch_enddate) VALUES "
          f"(LAST_INSERT_ID(),{user_id},0,0),({group_id},{user_id},1706745600,1706832000),({group_id},{user_id},1706918400,1707004800);")
    schedule, membership = form('edituser', target)
    require('name="replace_schedule"' in schedule and membership.get('revision'),
            'Several existing intervals were not surfaced for explicit confirmation.')
    count_memberships = f'SELECT COUNT(*) FROM fixture_groupmatch WHERE user_id={user_id}'
    require(save('updateuser', membership | {'member': '0'})[0] == 422 and query(count_memberships) == '3',
            'An implicit schedule replacement altered the existing intervals.')
    require(save('updateuser', membership | {'member': '1', 'replace_schedule': '1',
            'start': '2024-02-02 04:00:00', 'end': '2024-02-01 04:00:00'})[0] == 422,
            'An invalid membership interval was saved.')
    require(save('updateuser', membership | {'member': '1', 'replace_schedule': '1', 'start': '', 'end': ''})[0] == 200
            and query(count_memberships + ' AND groupmatch_startdate=0 AND groupmatch_enddate=0') == '3',
            'Replacing intervals changed an unrelated membership or lost the selected group.')
    require(save('updateuser', membership | {'member': '0', 'replace_schedule': '1'})[0] == 409,
            'A stale membership revision remained valid.')

    acl = group | {'cat_id': child_id}
    query(f'INSERT INTO fixture_groupaccess (group_id,cat_id,auth_viewcat,auth_download,auth_readcomment) VALUES '
          f'({group_id},{parent_id},1,1,1),({group_id},{child_id},1,0,1),({group_id},{child_id},0,1,0);')
    acl_form, permission = form('editpermissions', acl)
    require('name="grants[auth_viewcat]"' in acl_form and 'name="grants[auth_download]"' in acl_form
            and 'name="grants[auth_readcomment]"' not in acl_form,
            'The ACL editor lost inherited category visibility or exposed an inactive setting.')
    require(save('updatepermissions', permission | {'grants[auth_readcomment]': '1'})[0] == 422,
            'An inactive ACL field was accepted from the request.')
    jar = '/tmp/acp-groups-public.cookies'
    _, login, _ = request('/login.php', jar=jar)
    require(request('/login.php', {'user_name': 'ACL member', 'user_password': admin_password,
                                   '__csrf': FormValue('__csrf', login).value}, jar=jar)[0] in (302, 303),
            'The public ACL test member could not sign in.')
    gallery = '/categories.php?cat_id=' + child_id
    _, allowed, _ = request(gallery, jar=jar)
    require('Scoped ACL child' in allowed and 'You do not have permission' not in allowed,
            'The public gallery did not honor the existing inherited category grant.')
    require(save('updatepermissions', permission | {'grants[auth_download]': '1'})[0] == 200,
            'The selected category grant was not updated.')
    stored = f'SELECT auth_viewcat,auth_download,auth_readcomment FROM fixture_groupaccess WHERE group_id={group_id}'
    require(query(stored + f' AND cat_id={child_id} ORDER BY auth_readcomment') == '0\t1\t0\n0\t0\t1'
            and query(stored + f' AND cat_id={parent_id}') == '1\t1\t1',
            'The grant update changed duplicate OR values, dormant rights or another category.')
    _, denied, _ = request(gallery, jar=jar)
    require('You do not have permission' in denied or 'Scoped ACL child' not in denied,
            'The public gallery still gave the member access after the view grant was revoked.')
    config = site / 'config.php'
    fixture_path = '/var/www/html/config.php'
    backup_path = '/tmp/fourcms-group-fixture-config.php'
    original_config = config.read_bytes() if config.stat().st_uid == os.getuid() else None
    if original_config is None:
        execute(['docker', 'exec', web, 'cp', '-p', fixture_path, backup_path])
    else:
        require(original_config.endswith(b'?>'), 'The fixture config has no closing tag.')
    try:
        if original_config is None:
            execute(['docker', 'exec', web, 'sed', '-i', r'$i $cache_enable = 1;', fixture_path])
        else:
            config.write_bytes(original_config[:-2] + b"\n$cache_enable = 1;\n?>")
        query("UPDATE fixture_settings SET setting_value='default' WHERE setting_name='template_dir';")
        marker = 'Stale group category list fixture'
        for key in (f'data.dropdown_form.policy2.{user_id}.default.english', 'data.dropdown_form.-1.default.english'):
            execute(['docker', 'exec', '-i', web, 'sh', '-ec', 'cat > "$1"', 'fixture',
                     '/var/www/html/cache/' + key], marker)
        enabled, home, _ = request('/', jar=jar)
        guest_status, guest_home, _ = request('/', jar='/tmp/group-acl-guest-cache.cookies')
        _, legacy_denied, _ = request(gallery, jar=jar)
        require(enabled == 200 and guest_status == 200 and 'id="copyright"' in home and 'id="copyright"' in guest_home
                and marker not in home and marker not in guest_home and 'Scoped ACL child' not in legacy_denied,
                'The legacy gallery used a cached category dropdown or an old view grant.')
    finally:
        if original_config is None:
            execute(['docker', 'exec', web, 'cp', '-p', backup_path, fixture_path])
            execute(['docker', 'exec', web, 'rm', '-f', backup_path])
        else:
            config.write_bytes(original_config)
        query("UPDATE fixture_settings SET setting_value='default_960px' WHERE setting_name='template_dir';")
    _, acl_refresh = form('editpermissions', acl)
    query(f'UPDATE fixture_categories SET auth_viewcat=9 WHERE cat_id={parent_id};')
    require(save('updatepermissions', acl_refresh | {'grants[auth_viewcat]': '1'})[0] == 409,
            'A former ACL form still applied after the category policy changed.')
    query(f'UPDATE fixture_categories SET auth_viewcat=3 WHERE cat_id={parent_id};')

    person = {'cat_id': child_id, 'user_id': personal_user}
    _, personal = form('editpermissions', person)
    name_count = "SELECT COUNT(*) FROM fixture_groups WHERE group_name='ACL personal' AND group_type=2"
    require(query(name_count) == '0' and save('updatepermissions', personal)[0] == 200 and query(name_count) == '0',
            'Viewing or saving an empty personal ACL created a group.')
    query("CREATE TRIGGER acp_group_first_grant_failure BEFORE INSERT ON fixture_groupaccess FOR EACH ROW "
          "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture';")
    try:
        require(save('updatepermissions', personal | {'grants[auth_viewcat]': '1'})[0] == 409
                and query(name_count) == '0' and query(count_memberships.replace(user_id, personal_user)) == '0',
                'Failed creation of the first grant left a personal group or membership.')
    finally:
        query('DROP TRIGGER acp_group_first_grant_failure;')
    require(save('updatepermissions', personal | {'grants[auth_viewcat]': '1'})[0] == 200 and query(name_count) == '1',
            'The first personal grant did not create its exclusive group and membership.')
    personal_group = query("SELECT group_id FROM fixture_groups WHERE group_name='ACL personal' AND group_type=2")
    require(request(route + '?action=removegroup&group_id=' + personal_group)[0] == 404
            and request(route + '?action=editpermissions&cat_id=' + child_id + '&group_id=' + personal_group)[0] == 404,
            'The ordinary group routes accepted a personal group.')

    _, removal = form('removegroup', group)
    query(f'INSERT INTO fixture_groupmatch VALUES ({group_id},{user_id},0,0);')
    require(save('deletegroup', removal)[0] == 409, 'A stale group removal changed membership or grants.')
    _, removal = form('removegroup', group)
    query("CREATE TRIGGER acp_group_delete_failure BEFORE DELETE ON fixture_groups FOR EACH ROW "
          "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture';")
    try:
        require(save('deletegroup', removal)[0] == 409
                and query(count_memberships + f' AND group_id={group_id}') == '3'
                and query(stored + f' AND cat_id={child_id} ORDER BY auth_readcomment') == '0\t1\t0\n0\t0\t1',
                'The failed group deletion did not restore duplicate memberships and category grants exactly.')
    finally:
        query('DROP TRIGGER acp_group_delete_failure;')
    require(save('deletegroup', removal)[0] == 200
            and query(f'SELECT COUNT(*) FROM fixture_groups WHERE group_id={group_id}') == '0'
            and query(stored) == '' and query(count_memberships) == '1' and query(name_count) == '1',
            'Confirmed group deletion left scoped rows or affected another group.')
    query(f'DELETE FROM fixture_groupaccess WHERE cat_id IN ({parent_id},{middle_id},{child_id});'
          f'DELETE FROM fixture_groupmatch WHERE user_id IN ({user_id},{personal_user});'
          "DELETE FROM fixture_groups WHERE group_name IN ('ACL personal','Other group fixture');"
          f'DELETE FROM fixture_categories WHERE cat_id IN ({parent_id},{middle_id},{child_id});'
          f'DELETE FROM fixture_users WHERE user_id IN ({user_id},{personal_user});')


def check_admin_user_deletion(request, query, site, admin_password, read_only):
    route = '/admin/users.php'
    user_keep, user_drop, user_other = 17281, 17282, 17283
    category = 17281
    kept, removed, survivor = 17281, 17282, 17283
    query("INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level,user_comments) "
          "SELECT 17281,'Deletion keep <test>','delete-keep@example.invalid',user_password,2,2 FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level,user_comments) "
          "SELECT 17282,'Deletion drop','delete-drop@example.invalid',user_password,2,1 FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level,user_comments) "
          "SELECT 17283,'Deletion witness','delete-other@example.invalid',user_password,2,2 FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_users (user_id,user_name,user_email,user_password,user_level,user_comments) "
          "SELECT 17284,'Deletion keep second','delete-second@example.invalid',user_password,2,0 FROM fixture_users WHERE user_id=1;"
          "INSERT INTO fixture_categories (cat_id,cat_name,cat_description) VALUES (17281,'Account removal fixture','');"
          "INSERT INTO fixture_images (image_id,cat_id,user_id,image_name,image_description,image_keywords,image_media_file,image_thumb_file,image_comments) VALUES "
          "(17281,17281,17281,'Account image keep','','','keep.png','',1),"
          "(17282,17281,17282,'Account image remove','','','remove.png','shared.png',2),"
          "(17283,17281,17283,'Account image witness','','','witness.png','shared.png',2);"
          "INSERT INTO fixture_images_temp (image_id,cat_id,user_id,image_name,image_description,image_keywords,image_media_file,image_thumb_file) VALUES "
          "(17283,17281,17282,'Account pending remove','','','account-pending.png',''),"
          "(17284,17281,17281,'Account pending keep','','','account-pending-keep.png','');"
          "INSERT INTO fixture_comments (comment_id,image_id,user_id,user_name,comment_headline,comment_text) VALUES "
          "(17281,17281,17281,'Historical name','Kept note',''),"
          "(17282,17282,17281,'Historical name','Cross-account note',''),"
          "(17283,17282,17283,'Witness','Another user on removed image',''),"
          "(17284,17283,17282,'Deletion drop','Deleted author on survivor',''),"
          "(17285,17283,17283,'Witness','Surviving note','');"
          "INSERT INTO fixture_postcards (postcard_id,image_id,postcard_message) VALUES ('account-delete-card',17282,'Test card');"
          "INSERT INTO fixture_wordlist (word_id,word_text) VALUES (17282,'accountdeletionword'),(17283,'accountsharedword');"
          "INSERT INTO fixture_wordmatch (image_id,word_id,name_match,keys_match) VALUES (17282,17282,1,0),(17282,17283,1,0),(17283,17283,1,0);"
          "INSERT INTO fixture_lightboxes (lightbox_id,user_id,lightbox_lastaction,lightbox_image_ids) VALUES "
          "('account-delete-list',17281,0,'17281'),('account-delete-list',17283,0,'00017282 17283'),"
          "('account-delete-owned',17282,0,'17281 17283');"
          "INSERT INTO fixture_groups (group_name,group_type) VALUES ('Account shared personal group',2);"
          "SET @shared_group=LAST_INSERT_ID();"
          "INSERT INTO fixture_groupmatch VALUES (@shared_group,17281,0,0),(@shared_group,17283,0,0);"
          "INSERT INTO fixture_groups (group_name,group_type) VALUES ('Historical exclusive group name',2);"
          "SET @exclusive_group=LAST_INSERT_ID();"
          "INSERT INTO fixture_groupmatch VALUES (@exclusive_group,17282,0,0);"
          "INSERT INTO fixture_groupaccess (group_id,cat_id,auth_viewcat) VALUES (@shared_group,17281,1),(@exclusive_group,17281,1);"
          "INSERT INTO fixture_sessions VALUES ('account-deletion-session-keep',17281,UNIX_TIMESTAMP(),'fixture','127.0.0.1');"
          "INSERT INTO fixture_sessionvars VALUES ('account-deletion-session-keep','fixture-session-state','retained-until-delete');")
    media = site / f'data/media/{category}'
    thumbs = site / f'data/thumbnails/{category}'
    pending = site / 'data/tmp_media'
    for directory in (media, thumbs):
        directory.mkdir(mode=0o777)
        directory.chmod(0o777)
    pending.chmod(0o777)
    files = [media / 'keep.png', media / 'remove.png', media / 'witness.png', thumbs / 'shared.png',
             pending / 'account-pending.png', pending / 'account-pending-keep.png']
    for path in files:
        path.write_bytes(b'Account removal fixture ' + path.name.encode())
    original_files = {path: hashlib.sha256(path.read_bytes()).digest() for path in files}
    shared = query("SELECT group_id FROM fixture_groups WHERE group_name='Account shared personal group'")
    exclusive = query("SELECT group_id FROM fixture_groups WHERE group_name='Historical exclusive group name'")
    require(request(route + '?action=removeuser&user_id=1')[0] == 403,
            'The deletion preview accepted the current administrator.')

    def preview(user_id):
        status, body, _ = request(route + '?action=removeuser&user_id=' + str(user_id))
        form = {key: FormValue(key, body).value for key in ('__csrf', 'revision')}
        require(status == 200 and all(form.values()) and FormValue('deleteusers[]', body).value == str(user_id)
                and 'acp-user-delete-keep-images' in body and 'acp-user-delete-keep-comments' in body,
                'Account removal did not display an exact, protected confirmation.')
        return body, form | {'deleteusers[]': str(user_id), 'delimages': '0', 'delcomments': '0'}

    def drop(form):
        return request(route + '?action=deleteuser', form, header='location')

    def receipt(location):
        target = urlsplit(urljoin(route, location))
        require(target.path == route and 'delete_receipt=' in target.query, 'Removal receipt did not stay inside the ACP.')
        destination = target.path + '?' + target.query
        status, body, _ = request(destination)
        require(status == 200 and 'selected accounts were deleted' in body and request(destination)[0] == 409,
                'The account delete result was unavailable or could be reused.')
        return body

    body, one = preview(user_keep)
    require('Deletion keep &lt;test&gt;' in body, 'Account confirmation did not escape the stored name.')
    batch = [str(user_keep), '17284']
    status, review, _ = request(route + '?action=removeuser', {'deleteusers[]': batch, '__csrf': one['__csrf']})
    keep = {key: FormValue(key, review).value for key in ('__csrf', 'revision')} | {
        'deleteusers[]': batch, 'delimages': '0', 'delcomments': '0',
    }
    require(status == 200 and keep['revision'] and all(f'name="deleteusers[]" value="{id}"' in review for id in batch),
            'The bulk confirmation did not bind every selected account.')
    require(drop(keep | {'deleteusers[]': str(user_drop)})[0] == 409 and drop({'deleteusers[]': str(user_keep)})[0] == 403,
            'An account selection could be swapped or submitted without CSRF.')
    status, _, location = drop(keep)
    require(status == 303, 'Keeping content failed to delete the selected local account.')
    receipt(location)
    require(query(f'SELECT COUNT(*) FROM fixture_users WHERE user_id IN ({user_keep},17284)') == '0'
            and query(f'SELECT user_id FROM fixture_images WHERE image_id={kept}') == '-1'
            and query('SELECT user_id FROM fixture_images_temp WHERE image_id=17284') == '-1'
            and query('SELECT user_id,user_name FROM fixture_comments WHERE comment_id=17281') == '-1\tHistorical name'
            and query(f'SELECT COUNT(*) FROM fixture_groupmatch WHERE user_id={user_keep}') == '0'
            and query(f'SELECT COUNT(*) FROM fixture_groupmatch WHERE group_id={shared} AND user_id={user_other}') == '1'
            and query(f'SELECT auth_viewcat FROM fixture_groupaccess WHERE group_id={shared}') == '1'
            and query("SELECT user_id FROM fixture_lightboxes WHERE lightbox_id='account-delete-list'") == str(user_other)
            and query("SELECT COUNT(*) FROM fixture_sessionvars WHERE session_id='account-deletion-session-keep'") == '0'
            and query(f'SELECT COUNT(*) FROM fixture_sessions WHERE session_user_id={user_keep}') == '0',
            'Keeping the gallery contents did not preserve attribution, shared groups or other users’ Lightbox lists.')
    require(all(path.is_file() for path in files), 'Keeping gallery contents removed a referenced file.')

    user_jar = '/tmp/deletion-fixture-user.cookies'
    _, signin, _ = request('/login.php', jar=user_jar)
    require(request('/login.php', {'user_name': 'Deletion drop', 'user_password': admin_password,
                                   '__csrf': FormValue('__csrf', signin).value}, jar=user_jar)[0] in (302, 303),
            'The account scheduled for deletion could not sign in for the test.')
    _, remove = preview(user_drop)
    remove |= {'delimages': '1', 'delcomments': '1'}
    query("INSERT INTO fixture_sessions VALUES ('account-deletion-session-new',17282,UNIX_TIMESTAMP(),'fixture','127.0.0.1');")
    require(drop(remove)[0] == 409 and query("SELECT COUNT(*) FROM fixture_sessions WHERE session_id='account-deletion-session-new'") == '1',
            'A confirmation still applied after the selected account acquired another session.')
    _, remove = preview(user_drop)
    remove |= {'delimages': '1', 'delcomments': '1'}
    query(f"UPDATE fixture_images SET image_name='Revised removal image' WHERE image_id={removed};")
    require(drop(remove)[0] == 409 and files[1].is_file(), 'A stale deletion confirmation touched the updated image.')
    _, remove = preview(user_drop)
    remove |= {'delimages': '1', 'delcomments': '1'}
    query("CREATE TRIGGER reject_account_removal BEFORE DELETE ON fixture_users FOR EACH ROW "
          "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='account fixture';")
    try:
        status, failure, _ = drop(remove)
        require(status == 500 and 'records were restored and verified' in failure and all(path.is_file() for path in files)
                and query(f'SELECT user_id,image_comments FROM fixture_images WHERE image_id={removed}') == f'{user_drop}\t2'
                and query(f'SELECT image_comments FROM fixture_images WHERE image_id={survivor}') == '2'
                and query(f'SELECT user_comments FROM fixture_users WHERE user_id={user_other}') == '2'
                and query(f'SELECT COUNT(*) FROM fixture_groupmatch WHERE group_id={exclusive}') == '1'
                and query('SELECT COUNT(*) FROM fixture_comments WHERE comment_id BETWEEN 17282 AND 17285') == '4'
                and query("SELECT lightbox_image_ids FROM fixture_lightboxes WHERE lightbox_id='account-delete-list'") == '00017282 17283'
                and query('SELECT COUNT(*) FROM fixture_wordmatch WHERE image_id=17282') == '2'
                and all(hashlib.sha256(path.read_bytes()).digest() == original_files[path] for path in files),
                'Failed account deletion did not restore database dependencies, counters and untouched files.')
    finally:
        query('DROP TRIGGER reject_account_removal;')
    _, remove = preview(user_drop)
    remove |= {'delimages': '1', 'delcomments': '1'}
    status, _, location = drop(remove)
    require(status == 303 and drop(remove)[0] == 409,
            'Account deletion did not complete or reused its one-time confirmation.')
    result = receipt(location)
    require(('Some files require manual review.' in result) == read_only,
            'Account removal did not report the expected storage outcome.')
    require(query(f'SELECT COUNT(*) FROM fixture_users WHERE user_id={user_drop}') == '0'
            and query(f'SELECT COUNT(*) FROM fixture_images WHERE image_id={removed}') == '0'
            and query(f'SELECT user_id,image_comments FROM fixture_images WHERE image_id={survivor}') == f'{user_other}\t1'
            and query(f'SELECT user_comments FROM fixture_users WHERE user_id={user_other}') == '1'
            and query('SELECT COUNT(*) FROM fixture_images_temp WHERE image_id=17283') == '0'
            and query('SELECT COUNT(*) FROM fixture_comments WHERE comment_id BETWEEN 17282 AND 17284') == '0'
            and query("SELECT COUNT(*) FROM fixture_postcards WHERE postcard_id='account-delete-card'") == '0'
            and query('SELECT COUNT(*) FROM fixture_wordlist WHERE word_id=17282') == '0'
            and query('SELECT word_id FROM fixture_wordmatch WHERE image_id=17283') == '17283'
            and query(f'SELECT COUNT(*) FROM fixture_groupaccess WHERE group_id={exclusive}') == '0'
            and query(f'SELECT COUNT(*) FROM fixture_groups WHERE group_id={exclusive}') == '0'
            and query("SELECT lightbox_image_ids FROM fixture_lightboxes WHERE lightbox_id='account-delete-list'") == '17283'
            and query(f'SELECT COUNT(*) FROM fixture_sessions WHERE session_user_id={user_drop}') == '0'
            and files[1].is_file() == read_only and files[4].is_file() == read_only
            and all(path.is_file() and hashlib.sha256(path.read_bytes()).digest() == original_files[path]
                    for path in (files[0], files[2], files[3], files[5])),
            'Account deletion left dependent records, changed unrelated/shared data or did not match the storage mode.')
    _, current, _ = request('/login.php', jar=user_jar)
    require('name="user_password"' in current and request('/login.php', {
                'user_name': 'Deletion drop', 'user_password': admin_password, '__csrf': FormValue('__csrf', current).value,
            }, jar=user_jar)[0] == 200, 'The removed account could still sign in.')
    query(f'DELETE FROM fixture_comments WHERE comment_id IN (17281,17285);DELETE FROM fixture_wordmatch WHERE image_id={survivor};'
          'DELETE FROM fixture_wordlist WHERE word_id=17283;DELETE FROM fixture_images_temp WHERE image_id=17284;'
          f'DELETE FROM fixture_images WHERE image_id IN ({kept},{survivor});DELETE FROM fixture_categories WHERE cat_id={category};'
          f'DELETE FROM fixture_groupmatch WHERE group_id={shared};DELETE FROM fixture_groupaccess WHERE group_id={shared};'
          f'DELETE FROM fixture_groups WHERE group_id={shared};DELETE FROM fixture_lightboxes WHERE user_id={user_other};'
          f'DELETE FROM fixture_users WHERE user_id={user_other};')


def check_pages_language(request, query, web, apache_rewrite=False):
    admin_jar = "/tmp/setup-test.cookies"
    page_slug = "qa-pages-i53-20261208"
    page_id = None

    def page_form(record_id=None):
        route = "/admin/pages.php" + ("" if record_id is None else "?id=" + str(record_id))
        status, body, _ = request(route, jar=admin_jar)
        require(status == 200 and "Pages" in body and "fourcms-page-content-en" in body,
                "The Pages manager did not open through its ACP route.")
        return body, FormValue("__csrf", body).value

    def save_page(body, token, *, active="1", content_en=None, content_de=None, meta=None):
        fields = {
            "page_action": "save", "id": str(page_id or ""),
            "updated_at": FormValue("updated_at", body).value or "",
            "slug": page_slug, "title_en": "Privacy & Safety", "title_de": "Datenschutz & Sicherheit",
            "content_en": content_en if content_en is not None else
                '<h2 onclick="runBadCode()">Details</h2><p>English <strong>content</strong> '
                '<script>runBadCode()</script><a href="javascript:alert(1)" onclick="runBadCode()">unsafe</a>'
                '<a href="https://example.invalid/policy" target="_blank">safe link</a></p>',
            "content_de": content_de if content_de is not None else '<p>Grüße aus Berlin.</p>',
            "active": active, "__csrf": token,
        }
        fields.update(meta or {})
        return request("/admin/pages.php", fields, jar=admin_jar)

    try:
        page_body, csrf = page_form()
        require(csrf, "The Pages form did not have a CSRF token.")
        meta = {
            "meta_title_en": "Privacy and safety", "meta_title_de": "Datenschutz und Sicherheit",
            "meta_description_en": "How this gallery handles privacy and safety.",
            "meta_description_de": "Wie diese Galerie Datenschutz und Sicherheit handhabt.",
            "social_image": "templates/fourcms-og-default.png",
        }
        status, result, _ = save_page(page_body, csrf, meta=meta)
        require(status == 302, "The Pages editor did not save its bilingual draft.")
        page_id = query(f"SELECT page_id FROM fixture_pages WHERE page_slug='{page_slug}';")
        require(page_id.isdigit(), "The Pages save did not create its record.")
        stored_meta = query(f"SELECT page_meta_title_en, page_meta_description_de, page_social_image"
                            f" FROM fixture_pages WHERE page_id={page_id};")
        require("Privacy and safety" in stored_meta and "Datenschutz und Sicherheit" in stored_meta
                and "Wie diese Galerie" in stored_meta and "templates/fourcms-og-default.png" in stored_meta,
                "The Pages save did not store the optional search and sharing fields: " + repr(stored_meta))
        stored = query(f"SELECT page_content_en FROM fixture_pages WHERE page_id={page_id};")
        safe_markers = [
            "<script" not in stored.lower(), "onclick" not in stored.lower(),
            "javascript:" not in stored.lower(), "<h2>Details</h2>" in stored,
            '<a href="https://example.invalid/policy">safe link</a>' in stored,
        ]
        require(all(safe_markers),
                "The server-side Pages sanitizer checks " + repr(safe_markers) + " failed: " + repr(stored))

        reopened, token = page_form(page_id)
        reopen_checks = [
            FormValue("slug", reopened).value == page_slug, "Privacy &amp; Safety" in reopened,
            "&lt;h2&gt;Details&lt;/h2&gt;" in reopened, "fourcms-jodit.js" in reopened,
            "fourcms-jodit.css" in reopened, 'value="Privacy and safety"' in reopened,
            'value="templates/fourcms-og-default.png"' in reopened,
        ]
        require(all(reopen_checks),
                "The saved Pages record did not reopen with localized field values and its local editor assets.")
        status, public, _ = request("/pages.php?slug=" + page_slug)
        rendered_content = re.search(
            r'<div class="fourcms-editorial-page-content">(.*?)</div>', public, flags=re.DOTALL
        )
        public_content = rendered_content.group(1) if rendered_content else ""
        public_checks = [
            status == 200, 'lang="en"' in public, "Privacy &amp; Safety" in public,
            "English <strong>content</strong>" in public_content,
            bool(rendered_content) and "<script" not in public_content.lower()
                and "onclick" not in public_content.lower() and "javascript:" not in public_content.lower(),
        ]
        require(all(public_checks),
                "The active public Page checks " + repr(public_checks) + " failed.")
        for asset in ('fourcms-mark.svg', 'fourcms-favicon.svg', 'fourcms-site.webmanifest'):
            asset_status, _, _ = request("/templates/" + asset)
            require(asset_status == 200, "The shipped branding asset was not served: " + asset)
        require('fourcms-mark.svg' in public and 'rel="manifest"' in public
                and '/templates/fourcms-og-default.png' in public,
                "The public header did not reference the shipped mark, manifest and social preview.")
        manifest_status, manifest_body, _ = request("/templates/fourcms-site.webmanifest")
        require(manifest_status == 200 and '"start_url": "../"' in manifest_body,
                "The web app manifest did not start at the gallery root.")
        head_checks = [
            '<meta property="og:title" content="Privacy and safety">' in public,
            '<meta name="description" content="How this gallery handles privacy and safety.">' in public,
            '<meta property="og:image" content="http://' in public and "/templates/fourcms-og-default.png" in public,
            '<link rel="canonical" href="http://' in public and "/pages.php?slug=" + page_slug in public,
            '<meta property="og:locale" content="en_US">' in public,
        ]
        require(all(head_checks), "The public Page metadata checks " + repr(head_checks) + " failed.")
        status, public_de, _ = request("/pages.php?slug=" + page_slug + "&l=deutsch")
        require(status == 200 and 'lang="de"' in public_de and "Datenschutz &amp; Sicherheit" in public_de
                and "Grüße aus Berlin." in public_de,
                "The public Page did not select the German content version.")
        status, missing, _ = request("/pages.php?slug=qa-pages-inactive-20261208")
        require(status == 404 and "Privacy &amp; Safety" not in missing,
                "A missing Page did not fail closed.")

        current_updated = query(f"SELECT page_updated_at FROM fixture_pages WHERE page_id={page_id};")
        status, invalid, _ = request("/admin/pages.php?id=" + page_id, {
            "page_action": "save", "id": page_id, "updated_at": current_updated,
            "slug": page_slug, "title_en": "Privacy & Safety", "title_de": "Datenschutz & Sicherheit",
            "content_en": "<p>English content.</p>", "content_de": "<p><br></p>",
            "active": "1", "__csrf": token,
        }, jar=admin_jar)
        require(status == 422 and 'id="fourcms-page-content-de-error"' in invalid
                and "visible text" in invalid,
                "The editor did not associate the empty-content rejection with its German field.")
        require(query(f"SELECT page_active FROM fixture_pages WHERE page_id={page_id};") == "1"
                and "Grüße aus Berlin." in query(f"SELECT page_content_de FROM fixture_pages WHERE page_id={page_id};"),
                "A rejected Pages update changed the saved record.")

        reopened, token = page_form(page_id)
        current_updated = FormValue("updated_at", reopened).value
        status, _, _ = request("/admin/pages.php?id=" + page_id, {
            "page_action": "save", "id": page_id, "updated_at": current_updated,
            "slug": page_slug, "title_en": "Privacy & Safety", "title_de": "Datenschutz & Sicherheit",
            "content_en": "<p>English content.</p>", "content_de": "<p>Deutscher Inhalt.</p>",
            "active": "0", "__csrf": token,
        }, jar=admin_jar)
        require(status == 302 and query(f"SELECT page_active FROM fixture_pages WHERE page_id={page_id};") == "0",
                "The Pages editor did not deactivate the selected record.")
        status, hidden, _ = request("/pages.php?slug=" + page_slug)
        require(status == 404 and "Privacy &amp; Safety" not in hidden,
                "An inactive Page exposed its content.")

        # A first-visit guest follows Accept-Language, then the explicit choice is saved in a cookie.
        guest_jar = "/tmp/pages-language-guest.cookies"
        status, guest, _ = request("/", jar=guest_jar, accept="de-DE,de;q=0.9,en;q=0.8")
        require(status == 200 and 'lang="de"' in guest, "A first-visit guest was not matched to German.")
        guest_csrf = FormValue("__csrf", guest).value
        require(guest_csrf, "The guest language selector did not receive a CSRF token.")
        status, _, _ = request("/language.php", {
            "language": "english", "return": "/", "__csrf": guest_csrf,
        }, jar=guest_jar)
        require(status == 302, "The guest language choice was not accepted.")
        status, guest_after, _ = request("/", jar=guest_jar, accept="de-DE,de;q=0.9")
        require(status == 200 and 'lang="en"' in guest_after,
                "The explicit guest choice did not persist in its cookie.")

        # A member choice is persisted on the account and outranks browser language.
        status, member_home, _ = request("/index.php", jar=admin_jar, accept="en-US,en;q=0.9")
        member_csrf = FormValue("__csrf", member_home).value
        require(status == 200 and member_csrf, "The signed-in language selector did not load.")
        status, _, _ = request("/language.php", {
            "language": "deutsch", "return": "/index.php", "__csrf": member_csrf,
        }, jar=admin_jar, accept="en-US,en;q=0.9")
        require(status == 302 and query("SELECT user_language FROM fixture_users WHERE user_id=1;") == "deutsch",
                "The explicit member choice was not stored on the account.")
        status, member_home, _ = request("/index.php", jar=admin_jar, accept="en-US,en;q=0.9")
        require(status == 200 and 'lang="de"' in member_home,
                "The saved member language did not outrank the browser locale.")
        status, explicit, _ = request("/index.php?l=english", jar=admin_jar)
        require(status == 200 and 'lang="en"' in explicit,
                "The supported legacy l parameter no longer overrides one request.")
        status, unsupported, _ = request("/index.php?l=spanish", jar=admin_jar)
        require(status == 200 and 'lang="de"' in unsupported and 'lang="es"' not in unsupported,
                "Spanish was still selectable through the legacy l parameter.")

        # Clean links are opt-in and preserve the original .php mode by default.
        status, settings, _ = request("/admin/settings.php?action=modifysettings&section=general", jar=admin_jar)
        settings_csrf = FormValue("__csrf", settings).value
        revision = FormValue("settings_revision", settings).value
        settings_checks = [
            status == 200, bool(settings_csrf), bool(revision),
            "Enable SEO URLs" in settings or "SEO-URLs aktivieren" in settings,
        ]
        require(all(settings_checks),
                "The SEO URL settings checks " + repr(settings_checks) + " failed: " + repr(settings[-1800:]))
        require("seo_urls_enabled" not in query("SELECT setting_name FROM fixture_settings WHERE setting_name='seo_urls_enabled';"),
                "The SEO URL setting unexpectedly started enabled in the fresh fixture.")
        status, _, _ = request("/admin/settings.php?action=updatesettings&section=general", {
            "settings_section": "general", "settings_revision": revision,
            "setting_item[seo_urls_enabled]": "1",
            "setting_item[site_description]": "A fresh fixture gallery for metadata checks.",
            "setting_item[social_image]": "templates/fourcms-og-default.png",
            "__csrf": settings_csrf,
        }, jar=admin_jar)
        require(status == 302 and query("SELECT setting_value FROM fixture_settings WHERE setting_name='seo_urls_enabled';") == "1",
                "The SEO URL option did not save through its ACP section.")
        require(query("SELECT setting_value FROM fixture_settings WHERE setting_name='site_description';")
                == "A fresh fixture gallery for metadata checks."
                and query("SELECT setting_value FROM fixture_settings WHERE setting_name='social_image';")
                == "templates/fourcms-og-default.png",
                "The site description or sharing image did not save through the general settings section.")
        status, clean_home, _ = request("/index.php", jar=admin_jar)
        require(status == 200 and "/search/" in clean_home and "/top/" in clean_home,
                "Enabling SEO URLs did not switch generated navigation links to clean paths.")
        meta_checks = [
            '<meta name="description" content="A fresh fixture gallery for metadata checks.">' in clean_home,
            '<meta property="og:description" content="A fresh fixture gallery for metadata checks.">' in clean_home,
            '/templates/fourcms-og-default.png' in clean_home,
            '<link rel="canonical" href="http://' in clean_home,
        ]
        require(all(meta_checks), "The configured site metadata checks " + repr(meta_checks) + " failed.")
        editor, page_csrf = page_form(page_id)
        status, _, _ = request("/admin/pages.php?id=" + page_id, {
            "page_action": "save", "id": page_id,
            "updated_at": FormValue("updated_at", editor).value or "",
            "slug": page_slug, "title_en": "Privacy & Safety", "title_de": "Datenschutz & Sicherheit",
            "content_en": "<p>English content.</p>", "content_de": "<p>Deutscher Inhalt.</p>",
            "active": "1", "__csrf": page_csrf,
        }, jar=admin_jar)
        require(status == 302, "The active Page could not be reopened after enabling clean URLs.")
        editor, _ = page_form(page_id)
        clean_page_link = re.search(
            r'<a\b[^>]*href="([^"]*' + re.escape(page_slug) + r'[^"]*)"', editor
        )
        require(clean_page_link is not None
                and clean_page_link.group(1).endswith("/" + page_slug + "/")
                and 'pages.php?slug=' not in editor,
                "The active Page link did not switch to its root-level slug under the SEO setting: "
                + repr(clean_page_link.group(1) if clean_page_link else None))
        if apache_rewrite:
            status, clean_page, _ = request("/" + page_slug + "/?l=english")
            clean_page_checks = [
                status == 200, 'lang="en"' in clean_page, "Privacy &amp; Safety" in clean_page,
                "English content." in clean_page,
            ]
            require(all(clean_page_checks),
                    "Apache Page rewrite checks " + repr(clean_page_checks) + " failed: "
                    + repr(clean_page[:1200]))
            status, clean_search, _ = request("/search/?search_keywords=blue+hour")
            require(status == 200 and "blue hour" in clean_search.lower(),
                    "Apache .htaccess did not route a fixed search path and retain its query.")
        require(query("SELECT user_language FROM fixture_users WHERE user_id=1;") == "deutsch",
                "The member language preference changed during route-setting verification.")

        editor, page_csrf = page_form(page_id)
        status, _, _ = request("/admin/pages.php", {
            "page_action": "toggle", "id": page_id,
            "updated_at": FormValue("updated_at", editor).value or "", "__csrf": page_csrf,
        }, jar=admin_jar)
        require(status == 302 and query(f"SELECT page_active FROM fixture_pages WHERE page_id={page_id};") == "0",
                "The Pages list did not deactivate the selected page.")
        editor, page_csrf = page_form(page_id)
        status, _, _ = request("/admin/pages.php", {
            "page_action": "toggle", "id": page_id,
            "updated_at": FormValue("updated_at", editor).value or "", "__csrf": page_csrf,
        }, jar=admin_jar)
        require(status == 302 and query(f"SELECT page_active FROM fixture_pages WHERE page_id={page_id};") == "1",
                "The Pages list did not reactivate the selected page.")

        status, languages, _ = request("/admin/languages.php", jar=admin_jar)
        language_csrf = FormValue("__csrf", languages).value
        require(status == 200 and language_csrf and "default_language" in languages,
                "The language catalogue did not expose its default-language form.")
        status, _, _ = request("/admin/languages.php", {
            "language_action": "default", "default_language": "deutsch", "__csrf": language_csrf,
        }, jar=admin_jar)
        require(status == 302 and query("SELECT setting_value FROM fixture_settings WHERE setting_name='language_dir';") == "deutsch",
                "The default language did not save.")
        status, languages, _ = request("/admin/languages.php", jar=admin_jar)
        language_csrf = FormValue("__csrf", languages).value
        status, _, _ = request("/admin/languages.php", {
            "language_action": "default", "default_language": "english", "__csrf": language_csrf,
        }, jar=admin_jar)
        require(status == 302 and query("SELECT setting_value FROM fixture_settings WHERE setting_name='language_dir';") == "english",
                "The default language could not be restored to English.")

        status, delete_page, _ = request("/admin/pages.php?delete=" + page_id, jar=admin_jar)
        delete_csrf = FormValue("__csrf", delete_page).value
        require(status == 200 and "fourcms-page-delete-title" in delete_page and delete_csrf,
                "The Pages manager did not offer its delete confirmation.")
        status, _, _ = request("/admin/pages.php", {
            "page_action": "delete", "id": page_id,
            "updated_at": FormValue("updated_at", delete_page).value or "", "__csrf": delete_csrf,
        }, jar=admin_jar)
        require(status == 302 and query(f"SELECT COUNT(*) FROM fixture_pages WHERE page_id={page_id};") == "0",
                "The Pages manager did not delete the confirmed record.")
        page_id = None

        status, dashboard, _ = request("/admin/home.php", jar=admin_jar)
        require(status == 200 and "fourcms-dash-quick" in dashboard and "fourcms-dash-chart" in dashboard
                and "fourcms-dash-chart-foot" in dashboard and "dashboard-latest-media" in dashboard
                and "dashboard-health-title" in dashboard and "fourcms-dash-people" in dashboard
                and "DB Error" not in dashboard,
                "The administration overview did not render its linked statistics and system sections.")
        status, catalog, _ = request("/admin/languages.php", jar=admin_jar)
        catalog_checks = [
            status == 200, ("English" in catalog or "Englisch" in catalog),
            ("German" in catalog or "Deutsch" in catalog),
            "Español" not in catalog, "Spanish" not in catalog,
        ]
        require(all(catalog_checks),
                "The ACP language catalog checks " + repr(catalog_checks) + " failed: "
                + repr([match.group(0) for match in re.finditer(r".{0,80}(?:Español|Spanish).{0,80}", catalog)]))
        print("Fresh ACP Pages save/reopen/toggle/delete, sanitizer, active/inactive routes, guest/member language persistence, default-language change, legacy l fallback and SEO setting passed.")
    finally:
        if page_id and page_id.isdigit():
            query(f"DELETE FROM fixture_pages WHERE page_id={int(page_id)};")
        query("UPDATE fixture_users SET user_language='' WHERE user_id=1; "
              "DELETE FROM fixture_settings WHERE setting_name='seo_urls_enabled';")


def run_fixture(archive, php_image, read_only, recovery, legacy_settings=False, package_bytes=None, *,
                tag_integration_only=False, date_range_only=False, webp_only=False, resizer_only=False, server_import_only=False, image_credit_only=False, image_approval_context_only=False,
                comment_composer_only=False, rss_subscription_only=False, maintenance_only=False, session_only=False, contact_only=False,
                box_only=False, categories_only=False, pages_only=False, dashboard_only=False, system_check_only=False, apache_rewrite=False):
    images = execute(["docker", "compose", "--file", str(ROOT / "compose.yaml"), "config", "--images"])
    db_image, = (image for image in images.splitlines() if image.startswith("mariadb:"))
    db_password = " " + secrets.token_hex(24) + " $&\"'"
    admin_password = secrets.token_hex(24) + " \\ ü'"
    setup_key = secrets.token_hex(32)

    with ExitStack() as stack:
        workspace = Path(stack.enter_context(tempfile.TemporaryDirectory(prefix="fourcms-installer-")))
        staged_site = stage(workspace, archive, package_bytes)
        hosting = workspace / 'hosting'
        hosting.mkdir()
        site = hosting / 'html'
        staged_site.rename(site)
        private_config = hosting / 'setup-private'
        private_config.mkdir(mode=0o700)
        (hosting / 'fourcms-resize-backups').mkdir()
        (hosting / 'fourcms-database-backups').mkdir()
        # Apache can create the config when this disposable directory is mounted writable.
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

        extra = ["--tmpfs", "/run/fourcms-recovery:uid=33,gid=33,mode=0700",
                 "--tmpfs", "/run/fourcms-setup:uid=33,gid=33,mode=0700",
                 "--env", "FOURCMS_SETUP_KEY_FILE=/run/fourcms-setup/key", "--env", "FOURCMS_SETUP_ALLOW_HTTP=1",
                 "--env", "FOURCMS_SETUP_CONFIG_STAGE=/var/www/setup-private",
                 "--tmpfs", "/var/www/fourcms-resize-backups:uid=33,gid=33,mode=0700",
                 "--tmpfs", "/var/www/fourcms-database-backups:uid=33,gid=33,mode=0700",
                 "--env", "FOURCMS_DATABASE_BACKUP_DIR=/var/www/fourcms-database-backups"]
        mailer = workspace / "mail.sh"
        mailer.write_text(
            "#!/bin/sh\n"
            "set -eu\n"
            "test ! -e /run/fourcms-recovery/fail-mail\n"
            "file=$(mktemp /run/fourcms-recovery/mail-XXXXXXXX)\n"
            "cat > \"$file\"\n"
        )
        ini = 'sendmail_path = "/bin/sh /tmp/fourcms-recovery-mail.sh"\n'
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
            ini += 'auto_prepend_file = "/tmp/fourcms-recovery-settings.php"\n'
            extra.extend(["--mount", f"type=bind,source={settings},target=/tmp/fourcms-recovery-settings.php,readonly"])
        override = workspace / "fixture.ini"
        override.write_text(ini)
        for source, target in (
            (mailer, "/tmp/fourcms-recovery-mail.sh"),
            (override, "/usr/local/etc/php/conf.d/zz-fourcms-fixture.ini"),
        ):
            extra.extend(["--mount", f"type=bind,source={source},target={target},readonly"])
        web_stack = stack.enter_context(ExitStack())

        def start_web(mount_read_only):
            mount = f"type=bind,source={hosting},target=/var/www"
            if mount_read_only:
                mount += ",readonly"
            apache_config = Path(__file__).with_name('apache.conf')
            if apache_rewrite:
                apache_config = workspace / 'apache-rewrite.conf'
                config_text = Path(__file__).with_name('apache.conf').read_text()
                require('AllowOverride None' in config_text, 'The fixture Apache config changed unexpectedly.')
                apache_config.write_text(config_text.replace('AllowOverride None', 'AllowOverride All'))
            server = container(
                web_stack, "--network", f"container:{database}", "--tmpfs", "/var/www/html/cache:mode=1777",
                "--mount", mount, "--mount",
                f"type=bind,source={apache_config.resolve()},"
                "target=/etc/apache2/conf-enabled/fourcms-dev.conf,readonly",
                *extra, php_image,
            )
            if apache_rewrite:
                execute(["docker", "exec", server, "a2enmod", "rewrite"])
                execute(["docker", "exec", server, "apache2ctl", "-k", "graceful"])
            if not mount_read_only:
                execute(['docker', 'exec', server, 'chown', '33:33', '/var/www/setup-private'])
                web_stack.callback(execute, ["docker", "exec", server, "chown", "-hR", f"{os.getuid()}:{os.getgid()}", "/var/www/html/data"])
                web_stack.callback(execute, ['docker', 'exec', server, 'chown', f'{os.getuid()}:{os.getgid()}', '/var/www/setup-private'])
            return server

        web = start_web(read_only)

        def request(route, form=None, jar="/tmp/setup-test.cookies", *, header="cache-control", uploads=None, binary=False,
                    palette=None, head=False, accept=None):
            args = ["docker", "exec", "-i", web, "curl", "--silent", "--show-error", "--max-time", "10",
                    "--noproxy", "*", "--connect-to", "4cms.localhost:8411:127.0.0.1:80",
                    "--cookie", jar, "--cookie-jar", jar,
                    "--write-out", "\n%{http_code}\t%header{" + header + "}", "http://4cms.localhost:8411" + route]
            if palette is not None:
                args.extend(["--cookie", "fourcms_gallery_palette=" + palette])
            if head:
                args.append("--head")
            if accept is not None:
                args.extend(["--header", "Accept: " + accept])
            data = None
            # An explicit empty mapping exercises multipart text fields without a file.
            if uploads is not None:
                for field, value in (form or {}).items():
                    args.extend(["--form-string", f"{field}={value}"])
                for field, source in uploads.items():
                    args.extend(["--form", f"{field}=@{source}"])
            elif form is not None:
                args.extend(["--data", "@-"])
                data = urlencode(form, doseq=True)
            if binary:
                result = subprocess.run(args, input=data.encode() if data is not None else None,
                                        capture_output=True, check=True).stdout
                body, metadata_bytes = result.rsplit(b"\n", 1)
                metadata = metadata_bytes.decode()
            else:
                body, metadata = execute(args, data).rsplit("\n", 1)
            status, value = metadata.split("\t", 1)
            return int(status), body, value

        def web_ready(statuses=(200,)):
            try:
                return request('/install.php')[0] in statuses
            except subprocess.CalledProcessError:
                return False

        def provision_key(value):
            execute(['docker', 'exec', '-i', web, 'sh', '-ec',
                     'umask 077; cat > /run/fourcms-setup/key; chown 33:33 /run/fourcms-setup/key'], value + '\n')

        def unlock(expect=200):
            status, body, cache = request('/install.php?install_lang=english')
            token = FormValue('csrf', body).value
            require('setup-media' not in body and 'memory_limit' not in body, 'Private diagnostics before unlock.')
            require(status == 200 and token and cache == 'no-store', 'Fresh setup did not show a protected access form.')
            status, body, _ = request('/install.php', {'action': 'unlock', 'install_lang': 'english', 'csrf': token, 'setup_key': setup_key})
            require(all(label in body for label in ('id="setup-media"', 'upload_max_filesize', 'post_max_size',
                    'memory_limit', 'JPEG', 'Safe Pages content (PHP ext-dom)', 'data/media', 'data/thumbnails',
                    'data/tmp_media', 'data/tmp_thumbnails')),
                    'Media diagnostics missing after unlock.')
            require(status == expect and setup_key not in body, 'Setup did not handle authorization and host readiness as expected.')
            return FormValue('csrf', body).value

        wait_for(lambda: web_ready((503,)), 'Apache with unprovisioned setup')
        require(request('/')[0] == 302, 'Fresh gallery did not redirect to setup.')
        query("CREATE TABLE Locked_settings (content VARCHAR(40)); INSERT INTO Locked_settings VALUES ('retained');")
        provision_key(setup_key)
        status, body, _ = request('/install.php?install_lang=english')
        initial = FormValue('csrf', body).value
        require(status == 200 and initial and request('/install.php', {'action': 'preview', 'csrf': initial})[0] == 403
                and request('/install.php', {'action': 'unlock', 'setup_key': setup_key})[0] == 403,
                'Setup allowed a request without authorization or without CSRF protection.')
        rejected, rejected_body, _ = request('/install.php', {'action': 'unlock', 'install_lang': 'english', 'csrf': initial, 'setup_key': '0' * 64})
        require('setup-media' not in rejected_body and 'memory_limit' not in rejected_body, 'Private diagnostics on rejection.')
        require(rejected == 403 and '0' * 64 not in rejected_body, 'Setup accepted or reflected an incorrect setup key.')
        token = unlock()
        require(token and token != initial, 'Setup did not rotate the form token on authorization.')

        values = {'action': 'preview', 'install_lang': 'english', 'csrf': token, 'license': '1',
                  'db_host': '127.0.0.1', 'db_port': '3306', 'db_name': 'fresh_setup', 'db_user': 'fourcms',
                  'db_password': db_password, 'table_prefix': 'fixture_', 'timezone': 'Europe/Berlin',
                  'site_name': "Fixture gallery & 'look'", 'site_url': 'http://4cms.localhost:8411',
                  'admin_email': 'fixture@example.invalid', 'admin_user': 'fixtureadmin'}

        def preview(**changes):
            return request('/install.php', values | changes)

        def confirmation(**changes):
            status, review, cache = preview(**changes)
            nonce = FormValue('setup_review', review).value
            require(status == 200 and nonce and cache == 'no-store' and db_password not in review and admin_password not in review
                    and FormValue('db_password', review).value is None and FormValue('admin_password', review).value is None,
                    'The installer review was unavailable or exposed a password.')
            return {'action': 'install', 'install_lang': 'english', 'csrf': values['csrf'], 'setup_review': nonce,
                    'db_password': changes.get('db_password', db_password),
                    'admin_password': admin_password, 'admin_password2': admin_password}

        require(preview(table_prefix='locked_')[0] == 409 and query('SHOW TABLES') == 'Locked_settings'
                and query('SELECT content FROM Locked_settings') == 'retained', 'Setup accepted an occupied prefix.')
        require(preview(table_prefix='invalid-prefix')[0] == 422 and preview(license='0')[0] == 422
                and preview(db_password='invalid fixture password')[0] == 422,
                'Setup accepted an invalid prefix, unacknowledged licence or invalid database login.')

        # Force the second CREATE to fail after the first has succeeded. No
        # stock administrator or active configuration may exist at that point.
        def root_query(statement):
            return execute(['docker', 'exec', '-i', database, 'sh', '-ec',
                            'exec mariadb --skip-column-names -uroot --password="$MARIADB_ROOT_PASSWORD"'], statement)

        partial_password = secrets.token_hex(24)
        root_query(f"CREATE USER 'fourcms_partial'@'%' IDENTIFIED BY '{partial_password}';"
                   "GRANT SELECT ON fresh_setup.* TO 'fourcms_partial'@'%';"
                   "GRANT CREATE ON fresh_setup.partial_categories TO 'fourcms_partial'@'%';")
        try:
            partial = confirmation(table_prefix='partial_', db_user='fourcms_partial', db_password=partial_password)
            status, failure, _ = request('/install.php', partial)
            require(status == 500 and query("SHOW TABLES LIKE 'partial\\_%'") == 'partial_categories'
                    and not (site / 'config.php').exists() and partial_password not in failure and admin_password not in failure
                    and preview(table_prefix='partial_')[0] == 409,
                    'A partially initialized prefix was reported as active, overwritten or left with credentials in HTML.')
        finally:
            root_query("DROP USER 'fourcms_partial'@'%';"
                       "DROP TABLE IF EXISTS fresh_setup.partial_categories;")

        form = confirmation()
        require(query('SHOW TABLES') == 'Locked_settings', 'Installer preflight wrote schema before confirmation.')
        require(request('/install.php', form | {'admin_password2': 'invalid fixture confirmation'})[0] == 422,
                'Setup accepted different administrator passwords.')
        with (site / 'install.php').open('rb') as lock:
            fcntl.flock(lock, fcntl.LOCK_EX)
            require(request('/install.php', form)[0] == 503, 'Setup ignored an active site lock.')
        require(request('/install.php', form)[0] == 409 and query('SHOW TABLES') == 'Locked_settings',
                'Setup accepted a consumed confirmation or changed a locked target.')
        form = confirmation()
        lock_name = "SHA2(CONCAT('4cms:setup:', LOWER(DATABASE())), 256)"
        with ThreadPoolExecutor(max_workers=1) as pool:
            held = pool.submit(query, f'SELECT GET_LOCK({lock_name}, 0); DO SLEEP(5);')
            wait_for(lambda: query(f'SELECT IS_USED_LOCK({lock_name}) IS NOT NULL;') == '1', 'database setup lock')
            require(request('/install.php', form)[0] == 503 and query('SHOW TABLES') == 'Locked_settings',
                    'Setup ignored an active database lock.')
            held.result()
        form = confirmation()
        config_path = site / 'config.php'
        config_path.symlink_to(site / 'nonexistent-fixture-config')
        try:
            require(request('/install.php', form)[0] == 409 and config_path.is_symlink() and query('SHOW TABLES') == 'Locked_settings',
                    'Setup accepted or changed a dangling configuration symlink.')
        finally:
            config_path.unlink()
        with config_path.open('x', encoding='utf-8') as file:
            file.write('<?php\n')
        require(request('/install.php', form)[0] == 409 and config_path.read_text() == '<?php\n',
                'Setup accepted or rewrote an existing inactive configuration.')
        config_path.unlink()

        provision_key('f' * 64)
        require(request('/install.php', form)[0] == 403 and query('SHOW TABLES') == 'Locked_settings',
                'A rotated setup key did not revoke the previous review.')
        provision_key(setup_key)
        values['csrf'] = unlock()
        form = confirmation()
        if read_only:
            status, body, disposition = request('/install.php', form, header='content-disposition')
            require(status == 200 and disposition == 'attachment; filename="config.php"'
                    and body.startswith('<?php\n') and body.endswith('?>') and admin_password not in body
                    and not config_path.exists() and request('/install.php', form)[0] == 403,
                    'The read-only installer did not return a one-time private configuration download.')
            with os.fdopen(os.open(config_path, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600), 'w', encoding='utf-8') as file:
                file.write(body)
        else:
            status, body, cache_control = request('/install.php', form)
            require(status == 200 and 'Your gallery is ready' in body and cache_control == 'no-store'
                    and FormValue('config_file', body).value is None and db_password not in body and admin_password not in body,
                    'The fresh installer did not complete securely.')
            require(config_path.is_file() and config_path.stat().st_mode & 0o777 == 0o600
                    and not list(site.glob('.fourcms-config-*')), 'The installer did not publish a private configuration cleanly.')
        require(query("SELECT setting_value FROM fixture_settings WHERE setting_name='site_name'") == values['site_name'],
                'The installer did not store the submitted gallery name.')
        if read_only:
            # Switch the already verified fixture to a read-only application mount.
            execute(['docker', 'run', '--pull=never', '--rm', '--network', 'none',
                     '--mount', f'type=bind,source={site},target=/fixture', php_image,
                     'chown', f'{os.getuid()}:33', '/fixture/config.php'])
            config_path.chmod(0o640)
            if recovery:
                # Test-only fixed CAPTCHA alphabet for the existing integration scenario.
                configured = config_path.read_text(encoding='utf-8')
                require(configured.endswith('?>'), 'Fixture config did not end with a PHP closing tag.')
                config_path.write_text(configured[:-2] + "$captcha_chars = 'b';\n?>", encoding='utf-8')
            wait_for(lambda: web_ready((302,)), 'Apache with read-only application')

        count = query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() "
                      "AND LEFT(TABLE_NAME, 8) = 'fixture_' AND TABLE_COLLATION = 'utf8mb4_unicode_520_ci';")
        has_tag_schema = (site / 'includes/fourcms-tag-schema.php').is_file()
        expected_tables = "19" if has_tag_schema else "16"
        require(count == expected_tables, f"The installed schema did not have {expected_tables} Unicode tables.")
        if has_tag_schema:
            settings = query("SELECT setting_value FROM fixture_settings WHERE setting_name='fourcms_tag_schema_002';")
            engines = query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() "
                            "AND TABLE_NAME IN ('fixture_fourcms_tags','fixture_fourcms_image_tags',"
                            "'fixture_fourcms_pending_image_tags','fixture_images','fixture_images_temp',"
                            "'fixture_wordlist','fixture_wordmatch');")
            triggers = query("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() "
                             "AND TRIGGER_NAME IN ('fixture_fc002_images_ai','fixture_fc002_images_au',"
                             "'fixture_fc002_images_temp_ai','fixture_fc002_images_temp_au');")
            require(settings == 'ready' and engines.splitlines() == ['InnoDB'] * 7 and triggers == '4',
                    "Fresh setup did not persist the tag schema marker, engines and four synchronization triggers.")
        require(query("SELECT user_name FROM fixture_users WHERE user_id = 1;") == "fixtureadmin",
                "The HTTP installer did not initialize the administrator.")
        require(request("/install.php", form)[0] == 302, "An active site accepted another setup request.")
        status, home_body, _ = request("/")
        if status != 200:
            print(f"Fresh home failed with HTTP {status}: {home_body[-3000:]}", file=sys.stderr)
            print(execute(["docker", "logs", web])[-4000:], file=sys.stderr)
            print(execute(["docker", "exec", web, "sh", "-ec", "tail -80 /var/log/apache2/error.log 2>/dev/null || true"]), file=sys.stderr)
        require(status == 200, "The installed gallery did not respond.")
        def acp_login(credential, jar):
            status, body, _ = request("/admin/index.php", jar=jar)
            token = FormValue("__csrf", body).value
            require(status == 200 and token, "The ACP did not expose a login form.")
            status, body, _ = request("/admin/index.php", {
                "loginusername": "fixtureadmin", "loginpassword": credential, "__csrf": token,
            }, jar=jar)
            if status != 302:
                print(f"ACP login POST failed with HTTP {status}: {body[:1200]}", file=sys.stderr)
                return False
            status, body, _ = request("/admin/home.php", jar=jar)
            valid = status == 200 and 'class="fourcms-acp-sidebar"' in body and "<frameset" not in body.lower()
            if not valid:
                print(f"ACP home after login failed with HTTP {status}: {body[-2400:]}", file=sys.stderr)
            return valid

        password_query = "SELECT user_password FROM fixture_users WHERE user_id = 1;"
        require(query(password_query).startswith("$argon2id$"), "Setup did not store an Argon2id password.")
        require(acp_login(admin_password, "/tmp/setup-test.cookies"), "Fresh ACP login failed.")
        if system_check_only:
            require(not read_only, "The system check fixture requires its isolated writable installation.")
            check_system_check(request, query, admin_password)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: ACP system check passed.")
            return
        if box_only:
            check_home_box(request, query, admin_password)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: home box passed.")
            return
        if pages_only:
            require(not read_only, "The Pages and language workflow fixture requires its isolated writable installation.")
            check_pages_language(request, query, web, apache_rewrite=apache_rewrite)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: Pages, language preference and SEO setting workflows passed.")
            return
        if dashboard_only:
            require(not read_only, "The dashboard fixture requires its isolated writable installation.")
            check_dashboard(request, query, site)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: ACP dashboard passed.")
            return
        if categories_only:
            require(not read_only, "The category workflow fixture requires its isolated writable installation.")
            if query("SELECT COUNT(*) FROM fixture_categories WHERE cat_name='Fixture & albums';") == "0":
                query("INSERT INTO fixture_categories (cat_name,cat_description,cat_hits) "
                      "VALUES ('Fixture & albums','',24);")
            check_categories(request, query, site, web, database, read_only=False)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: category workflow passed.")
            return
        if contact_only:
            check_contact_form(request, query, web, admin_password)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: contact form delivery passed.")
            return
        if session_only:
            check_sessions(request, web)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: session and logout passed.")
            return
        if maintenance_only:
            check_maintenance(request, query, database, web)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: maintenance jobs passed.")
            return
        if rss_subscription_only:
            check_rss_subscription(request, query)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: gallery RSS subscription passed.")
            return
        if comment_composer_only:
            check_comment_composer(request, query, admin_password, web)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: gallery comment composer passed.")
            return
        if image_approval_context_only:
            check_image_approval_context(request, query, site)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: image approval context passed.")
            return
        if image_credit_only:
            require(not read_only, "Image-credit verification requires writable synthetic media directories.")
            execute(["docker", "exec", web, "truncate", "-s", "2097153", OVERSIZED_FILE])
            execute(["docker", "exec", "-u", "www-data", web, "php", "-r",
                     '$p="/var/www/html/config.php"; $s=file_get_contents($p); '
                     'if (!is_string($s) || !str_ends_with($s, "?>")) {exit(1);} '
                     'if (file_put_contents($p, substr($s, 0, -2).'
                     "'$captcha_enable_upload = 0;'"
                     '."\n?>") === false) {exit(1);}'])
            execute(["docker", "exec", web, "chmod", "0777", "/var/www/html/data/tmp_media",
                     "/var/www/html/data/tmp_thumbnails"])
            check_gallery_embedded_metadata(request, query, site, web)
            check_public_upload(request, query, site, admin_password, read_only)
            check_published_image_import(request, query, site, read_only)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: image credit and server import checks passed.")
            return
        if server_import_only:
            check_published_image_import(request, query, site, read_only)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: server import preview, thumbnail creation and original integrity passed.")
            return
        if resizer_only:
            check_resizer(request, query, site, web, read_only)
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: thumbnail and original resize flows passed.")
            return
        if webp_only:
            check_webp_upload_previews(request, query, site, admin_password, web)
            return
        if date_range_only or not tag_integration_only:
            check_acp_date_ranges(request, query)
        if date_range_only:
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: ACP date-range fixture passed.")
            return
        if has_tag_schema:
            check_tag_integration(request, query)
        if tag_integration_only:
            if not read_only:
                check_admin_backup(request, query, web)
            require(has_tag_schema, "The targeted tag fixture was installed without the tag integration.")
            version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"]).strip()
            print(f"PHP {version}: tag fixture passed.")
            return
        check_public_account(request, admin_password)
        check_public_album_sign_in(request, admin_password, query)
        check_public_media_sign_in(request, admin_password)
        check_profile_media_search(request, query)
        check_gallery_media_labels(request, query, site)
        check_gallery_embedded_metadata(request, query, site, web)
        upload_limit = check_upload_limit_notices(web)
        require(execute(["docker", "exec", web, "php", "-r",
                        "echo ini_parse_quantity(ini_get('upload_max_filesize'));"]).strip() == "2097152"
                and upload_limit > 2097153 + 4096,
                "The fixture cannot exercise a single file just over its PHP limit.")
        execute(["docker", "exec", web, "truncate", "-s", "2097153", OVERSIZED_FILE])
        require(request("/admin/images.php?action=saveimages&retry_count=3", {"image_name_1": "No token"})[0] == 403
                and request("/admin/fourcms-admin-upload-limit.php")[0] == 404,
                "The upload limit handler altered authorization for a normal request.")
        if read_only:
            config_contents = config_path.read_text(encoding="utf-8")
            require(config_contents.endswith("?>"), "Fixture config did not end with a PHP closing tag.")
            config_path.write_text(config_contents[:-2] + "$cache_enable = 1;\n?>", encoding="utf-8")
            try:
                check_public_gallery(request, query, site, cache_enabled=True, admin_password=admin_password)
            finally:
                config_path.write_text(config_contents, encoding="utf-8")
        else:
            check_public_gallery(request, query, site, cache_enabled=False, admin_password=admin_password)
        if read_only and recovery:
            check_public_postcard(request, query, web, site)
        check_dashboard(request, query, site)
        check_admin_runtime(request, query, web, admin_password)
        if not read_only:
            check_admin_backup(request, query, web)
        check_admin_mail(request, query, web)
        check_admin_cache(request, web, query, admin_password)
        check_admin_stats(request, query)
        check_admin_templates(request, site, web, read_only)
        check_image_review(request, query, site, read_only)
        check_categories(request, query, site, web, database, read_only)
        if not read_only or recovery:
            check_public_upload(request, query, site, admin_password, read_only)
            print("Public upload permissions, retained fields, verification and moderation receipt passed.")
        check_public_contributor(request, query, site, admin_password, read_only)
        print("Contributor ownership, revisions, metadata, counters, dependency rollback and deletion passed.")
        check_comments(request, query)
        check_published_images(request, query, site)
        check_published_image_edit(request, query, site, web, read_only)
        check_published_image_create(request, query, site, read_only, database)
        print("ACP direct image creation: batch validation, duplicate prevention, confirmed inserts, indexing and partial recovery passed.")
        check_published_image_delete(request, query, site, read_only)
        print("ACP image deletion: exact confirmation, batch rollback, counters, Lightboxes and shared-media protection passed.")
        check_media_progress_window(request)
        check_published_image_import(request, query, site, read_only)
        print("ACP server media import: scan classification, exact identity, duplicate prevention, rollback and indexing passed.")
        check_thumbnailer(request, query, site, read_only)
        print("ACP thumbnails: eligibility, stale source, verified save, cleanup and original preservation passed.")
        check_resizer(request, query, site, web, read_only)
        print("ACP resizer: exact target, stale confirmation, shared-file protection, atomic replacement and protected recovery passed.")
        check_admin_users(request, query)
        print("ACP user directory: filters, stable pagination, authentication, and account action handoffs passed.")
        check_admin_account_forms(request, query, web)
        print("ACP account forms: validated batch, password parity, concurrent edit protection, personal groups, activation and compensation passed.")
        check_admin_groups(request, query, admin_password, site, web)
        print("ACP groups: scoped memberships and grants, personal group creation, revocation and recoverable group deletion passed.")
        check_admin_user_deletion(request, query, site, admin_password, read_only)
        print("ACP account deletion: exact confirmation, ownership transfer, dependency rollback, counters and protected media cleanup passed.")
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
        check_admin_settings(request, query, archive, site, legacy_settings)
        for language, locale, pending_label in (
            ("deutsch", "de", "Bilder zur Freischaltung"),
            ("spanish", "es", "Imágenes pendientes"),
            ("english", "en", "Pending image uploads"),
        ):
            status, settings_page, _ = request(settings_route)
            token = FormValue("__csrf", settings_page).value
            require(status == 200 and token, "The settings form did not expose a CSRF token.")
            status, _, location = request("/admin/settings.php", {
                "action": "updatesettings", "__csrf": token, "setting_item[language_dir]": language,
            }, header="location")
            require(status == 302, "Saving settings did not redirect to the shared page.")
            receipt = settings_receipt_path(location)
            status, localized, _ = request(receipt)
            require(status == 200 and f'<html lang="{locale}"' in localized and 'class="alert alert-success"' in localized,
                    "The language or save notice did not appear after the redirect.")
            require('class="alert alert-success"' not in request(receipt)[1],
                    "The settings save notice remained after being read.")
            status, translated_dashboard, _ = request("/admin/home.php")
            require(status == 200 and pending_label in translated_dashboard,
                    "The dashboard did not follow the saved ACP language.")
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
        login_status, login_form, _ = request("/login.php", jar=remember_jar)
        login_csrf = FormValue("__csrf", login_form).value
        require(login_status == 200 and login_csrf, "Gallery sign-in did not provide a CSRF token.")
        require(request("/login.php", {
            "user_name": "fixtureadmin", "user_password": legacy_password, "auto_login": "1", "__csrf": login_csrf,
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

        admin_password = changed_password

        if recovery:
            def captured_mail():
                return set(execute(["docker", "exec", web, "find", "/run/fourcms-recovery",
                                    "-maxdepth", "1", "-name", "mail-*"]).splitlines())

            # Earlier account and moderation checks share this isolated mail sink.
            earlier_mail = captured_mail()
            print(f"Recovery fixture starts after {len(earlier_mail)} earlier messages.")

            def mails():
                return sorted(captured_mail() - earlier_mail)

            jar = "/tmp/recovery-test.cookies"
            route = "/member.php"
            status, body, _ = request(route + "?action=lostpassword", jar=jar)
            csrf = FormValue("__csrf", body).value
            require(status == 200 and csrf and 'class="fourcms-gallery-account-page"' in body
                    and 'autocomplete="email"' in body, "Recovery request form was missing.")
            form = {"action": "sendpassword", "user_email": "fixture@example.invalid"}
            status = request(route, form, jar=jar)[0]
            require(status == 403, f"Recovery without CSRF returned HTTP {status}, expected 403.")
            require(not mails(), "A recovery request without CSRF sent mail.")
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
            localized_route = route + "?l=spanish"
            status, body, cache = request(localized_route, form, jar=jar)
            spanish_generic = "Si la dirección corresponde a una cuenta activa, recibirás un enlace."
            require(status == 200 and spanish_generic in body and cache == "no-store" and len(mails()) == 1
                    and query(password_query) == changed, "Request did not preserve the current password.")
            message = execute(["docker", "exec", web, "cat", mails()[0]])
            link = re.search(r"https://4cms[.]localhost:8411/member[.]php[?]action=passwordreset&token=\S+", message)
            require(link and "To: fixture@example.invalid" in message and changed_password not in message,
                    "Mail did not contain the configured link and stored recipient.")
            require(request(route, form, jar=jar)[0] == 200 and len(mails()) == 1,
                    "The account cooldown did not suppress a repeat mail.")

            target = urlsplit(link.group())
            require(target.query.endswith("&l=spanish"), "The recovery link lost the selected language.")
            recovery_route = target.path + "?" + target.query
            query("UPDATE fixture_users SET user_email = 'updated@example.invalid' WHERE user_id = 1;")
            changed_mail = request(recovery_route, jar=jar)
            require(FormValue("token", changed_mail[1]).value is None and query(password_query) == changed,
                    "The link stayed valid while the stored mailbox differed.")
            query("UPDATE fixture_users SET user_email = 'fixture@example.invalid' WHERE user_id = 1;")
            for palette in ("light", "dark", "unknown"):
                status, themed, cache = request(recovery_route, jar=jar, palette=palette)
                attribute = f' data-gallery-theme="{palette}"' if palette != "unknown" else ""
                require(status == 200 and cache == "no-store" and f'<html lang="es"{attribute}>' in themed
                        and "<script" not in themed and 'class="fourcms-recovery-main"' in themed,
                        "The script-free recovery page did not apply the allowed gallery palette.")
            status, body, cache = request(recovery_route, jar=jar)
            token = FormValue("token", body).value
            recovery_csrf = FormValue("recovery_csrf", body).value
            require(status == 200 and cache == "no-store" and token and recovery_csrf
                    and query(password_query) == changed, "Opening the link changed the current password.")
            require('class="fourcms-recovery-main"' in body and "templates/default_960px/fourcms-gallery.css" in body
                    and "<script" not in body, "The isolated recovery form did not use its local stylesheet.")
            require('<html lang="es">' in body and 'action="member.php?l=spanish"' in body
                    and 'href="login.php?l=spanish"' in body, "The reset page lost the selected language.")
            reset_status, reset_body, policy = request(recovery_route, jar=jar, header="content-security-policy")
            require(reset_status == 200 and "default-src 'none'" in policy and "style-src 'self'" in policy
                    and "frame-ancestors 'none'" in policy, "The reset page lost its restrictive content policy.")
            reset_status, reset_body, referrer = request(recovery_route, jar=jar, header="referrer-policy")
            recovery_csrf = FormValue("recovery_csrf", reset_body).value
            require(reset_status == 200 and referrer == "no-referrer" and recovery_csrf,
                    "The reset page did not suppress the recovery URL in referrers.")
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
            status, body, _ = request(localized_route, confirmation, jar=jar)
            recovered = query(password_query)
            require(status == 200 and "Tu contraseña ha cambiado." in body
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
            admin_password = new_password
            print("Recovery request, confirmation, cooldown, notification and session invalidation passed.")

            if read_only:
                try:
                    jar = "/tmp/new-registration.cookies"
                    status, agreement, _ = request("/register.php", jar=jar)
                    csrf = FormValue("__csrf", agreement).value
                    require(status == 200 and csrf, "Registration agreement did not render in the isolated fixture.")
                    status, signup, _ = request("/register.php", {"action": "register", "__csrf": csrf}, jar=jar)
                    csrf = FormValue("__csrf", signup).value
                    require(status == 200 and csrf and 'id="captcha_input"' in signup,
                            "Registration did not render the verification form.")
                    captcha_status, captcha_image, _ = request("/captcha.php", jar=jar, binary=True)
                    require(captcha_status == 200 and captcha_image, "Registration could not load its verification image.")
                    account_password = secrets.token_hex(18)
                    status, result, _ = request("/register.php", {
                        "action": "register", "__csrf": csrf, "user_name": "New gallery fixture",
                        "user_email": "new-gallery@example.invalid", "user_password": account_password, "captcha": "bbbbbb",
                    }, jar=jar)
                    row = query("SELECT user_level,user_password,user_activationkey FROM fixture_users "
                                "WHERE user_name='New gallery fixture';")
                    require(status == 200 and 'class="fourcms-gallery-account-page"' in result and row,
                            "The registration form did not create an account.")
                    level, password_hash, activation = row.split("\t")
                    require(level == "1" and password_hash.startswith("$argon2id$") and activation,
                            "Registration did not preserve the pending account and password storage.")
                    require(any("To: new-gallery@example.invalid" in execute(["docker", "exec", web, "cat", path])
                                for path in mails()), "Registration did not send its activation message.")
                    status, _, _ = request("/register.php?" + urlencode({"action": "activate", "activationkey": activation}),
                                           jar=jar)
                    require(status == 200 and query("SELECT user_level FROM fixture_users "
                                                   "WHERE user_name='New gallery fixture';") == "2",
                            "The registration activation link did not activate the account.")
                    def reject_profile_mail(reject):
                        command = ["touch"] if reject else ["rm", "-f"]
                        execute(["docker", "exec", web, *command, "/run/fourcms-recovery/fail-mail"])

                    check_public_profile(request, query, account_password, lambda: len(mails()), reject_profile_mail)
                finally:
                    query("DELETE FROM fixture_users WHERE user_name='New gallery fixture';")
                print("Public registration and email activation passed in the isolated mail fixture.")

        # These checks follow password changes and must start with the current
        # credential rather than reuse the setup cookie that recovery invalidated.
        execute(["docker", "exec", web, "rm", "-f", "/tmp/setup-test.cookies"])
        require(acp_login(admin_password, "/tmp/setup-test.cookies"),
                "The installer fixture could not reopen the ACP with the current credential.")
        check_admin_search_index(request, query, admin_password)
        check_admin_keyword_migration(request, query)
        check_admin_file_audit(request, query, site)
        check_signout(request, query, admin_password)
        logs = subprocess.run(["docker", "logs", web], stdout=subprocess.PIPE,
                              stderr=subprocess.STDOUT, text=True, check=True).stdout
        # Only the five warnings from the deliberately oversized requests are expected.
        expected = rf"PHP Warning:\s+PHP Request Startup: POST Content-Length of {upload_limit + 1} bytes exceeds the limit of {upload_limit} bytes in Unknown on line 0"
        logs, removed = re.subn(expected, "", logs, count=5)
        print(f"Expected oversized POST diagnostics matched: {removed}")
        diagnostic_pattern = re.compile(r"PHP (?:Fatal error|Warning|Notice|Deprecated):[^\r\n]*")
        observed = sorted({match.group().partition(", referer:")[0] for match in diagnostic_pattern.finditer(logs)})
        require(not observed, "Unexpected PHP diagnostics:\n" + "\n".join(observed))
        version = execute(["docker", "exec", web, "php", "-r", "echo PHP_VERSION;"])
        mode = "read-only" if read_only else "writable"
        print(f"PHP {version}: prefix and lock checks, HTTP setup ({mode}), ACP login, legacy upgrades and profile password change passed.")


def add_package_arguments(parser):
    parser.add_argument("--package", type=Path, help="exercise a verified local distribution rehearsal ZIP")
    parser.add_argument("--package-revision", help="source revision for the supplied ZIP (default: HEAD)")


def verified_package(parser, args):
    if args.package_revision and args.package is None:
        parser.error("--package-revision requires --package")
    package_bytes = None
    if args.package is not None:
        import package as pack

        try:
            files, manifest = pack.package_files(args.package_revision or "HEAD")
            package_bytes = pack.zip_bytes(files, manifest)
            pack.verify_package(args.package, package_bytes)
        except (OSError, ValueError, KeyError, TypeError) as error:
            parser.error(str(error))
        print(f"Using verified rehearsal ZIP for {manifest['suite_commit']}.")
    return package_bytes


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("archive", type=lambda path: Path(path).resolve(strict=True))
    parser.add_argument("--php-image", default="fourcms-dev-web:latest")
    parser.add_argument("--read-only", action="store_true")
    parser.add_argument("--recovery", action="store_true")
    parser.add_argument("--legacy-settings", action="store_true")
    parser.add_argument("--apache-rewrite", action="store_true",
                        help="enable .htaccess in the isolated Pages fixture and test clean paths")
    targeted = parser.add_mutually_exclusive_group()
    targeted.add_argument("--tag-integration-only", action="store_true")
    targeted.add_argument("--date-range-only", action="store_true")
    targeted.add_argument("--webp-only", action="store_true")
    targeted.add_argument("--resizer-only", action="store_true")
    targeted.add_argument("--server-import-only", action="store_true")
    targeted.add_argument("--image-credit-only", action="store_true")
    targeted.add_argument("--image-approval-context-only", action="store_true")
    targeted.add_argument("--comment-composer-only", action="store_true")
    targeted.add_argument("--rss-subscription-only", action="store_true")
    targeted.add_argument("--maintenance-only", action="store_true")
    targeted.add_argument("--session-only", action="store_true")
    targeted.add_argument("--contact-only", action="store_true")
    targeted.add_argument("--box-only", action="store_true")
    targeted.add_argument("--categories-only", action="store_true")
    targeted.add_argument("--pages-only", action="store_true")
    targeted.add_argument("--dashboard-only", action="store_true")
    targeted.add_argument("--system-check-only", action="store_true")
    add_package_arguments(parser)
    args = parser.parse_args()
    package_bytes = verified_package(parser, args)
    if args.apache_rewrite and not args.pages_only:
        parser.error("--apache-rewrite requires --pages-only")
    run_fixture(args.archive, args.php_image, args.read_only, args.recovery, args.legacy_settings, package_bytes,
                tag_integration_only=args.tag_integration_only, date_range_only=args.date_range_only,
                webp_only=args.webp_only, resizer_only=args.resizer_only, server_import_only=args.server_import_only,
                image_credit_only=args.image_credit_only, image_approval_context_only=args.image_approval_context_only,
                comment_composer_only=args.comment_composer_only, rss_subscription_only=args.rss_subscription_only,
                maintenance_only=args.maintenance_only, session_only=args.session_only, contact_only=args.contact_only,
                box_only=args.box_only, categories_only=args.categories_only, pages_only=args.pages_only,
                dashboard_only=args.dashboard_only, system_check_only=args.system_check_only, apache_rewrite=args.apache_rewrite)
