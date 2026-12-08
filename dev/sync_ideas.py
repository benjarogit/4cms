#!/usr/bin/env python3
"""Synchronise docs/IDEEN.md with the GitHub issue backlog.

The script is idempotent. Sorted ideas use a stable ``fourcms-idea:I-XX``
marker. Free notes under "Deine neuen Ideen" become triage issues until a
stable I-number is assigned.
"""

from __future__ import annotations

import argparse
import hashlib
import json
import os
import re
import subprocess
import sys
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
IDEAS = ROOT / "docs" / "IDEEN.md"
REPO = os.environ.get("GH_REPO") or "benjarogit/4cms"
BRANCH = os.environ.get("GH_BRANCH") or "suite"
SOURCE = f"https://github.com/{REPO}/blob/{BRANCH}/docs/IDEEN.md"

LABELS = {
    "idea": ("6f42c1", "Gesammelte Idee oder Vorhaben"),
    "feature": ("0e8a16", "Neue Funktion oder Erweiterung"),
    "bug": ("d73a4a", "Fehler oder Regression"),
    "documentation": ("0075ca", "Dokumentation und Nachweise"),
    "accessibility": ("5319e7", "Barrierefreiheit und WCAG"),
    "needs-triage": ("d4c5f9", "Neue Notiz ohne stabile Kennung"),
    "status: open": ("fbca04", "Offen oder zu besprechen"),
    "status: in-progress": ("1d76db", "In Arbeit oder teilweise umgesetzt"),
    "status: implemented": ("0e8a16", "Lokal umgesetzt; Abnahme offen"),
    "area: acp": ("c2e0c6", "Administrationsoberfläche"),
    "area: gallery": ("bfd4f2", "Öffentliche Galerie und Medien"),
    "area: system": ("f9d0c4", "Betrieb, Installation und System"),
    "area: content": ("fef2c0", "Inhalte, Navigation und Sprachen"),
    "area: community": ("d4c5f9", "Benutzer, Kommentare und Community"),
    "area: security": ("e99695", "Schutz, Rechte und Einwilligung"),
    "area: design": ("f7c6c7", "Gestaltung und visuelle Identität"),
}

MILESTONES = ["ACP & Shell", "Galerie & Medien", "System & Betrieb", "Inhalte & Community", "Release & Rechte"]


def gh(*args: str, data: str | None = None, check: bool = True) -> str:
    result = subprocess.run(
        ["gh", *args],
        input=data,
        text=True,
        capture_output=True,
        env={**os.environ, "GH_REPO": REPO},
    )
    if check and result.returncode != 0:
        raise RuntimeError(f"gh {' '.join(args)} failed: {result.stderr.strip()}")
    return result.stdout.strip()


def normalise(value: str) -> str:
    value = re.sub(r"<[^>]+>", " ", value)
    value = re.sub(r"[`*_>#\[\]()]", " ", value)
    value = re.sub(r"\s+", " ", value)
    return value.strip(" .:-").casefold()


def clean_title(value: str) -> str:
    value = re.sub(r"\s+", " ", value).replace("**", "").strip()
    return value.rstrip(" .")


def fix_links(value: str) -> str:
    return (
        value.replace("](../.local/evidence/", f"](https://github.com/{REPO}/tree/{BRANCH}/.local/evidence/")
        .replace("](.local/evidence/", f"](https://github.com/{REPO}/tree/{BRANCH}/.local/evidence/")
        .replace("](../dev/", f"](https://github.com/{REPO}/blob/{BRANCH}/dev/")
        .replace("](docs/", f"](https://github.com/{REPO}/blob/{BRANCH}/docs/")
        .replace("](PROJECT-STATUS.de.md", f"](https://github.com/{REPO}/blob/{BRANCH}/docs/PROJECT-STATUS.de.md")
        .replace("](SURFACES.de.md", f"](https://github.com/{REPO}/blob/{BRANCH}/docs/SURFACES.de.md")
    )


def infer(title: str, body: str) -> tuple[list[str], str | None]:
    text = f"{title} {body}".casefold()
    if re.search(r"stufe 1|teilweise|in arbeit", body, re.I):
        status = "status: in-progress"
    elif re.search(r"umgesetzt|abgenommen|bestätigt|erledigt", body, re.I):
        status = "status: implemented"
    else:
        status = "status: open"
    kind = "bug" if re.search(r"fehler|problem|regression|defekt|falsch", body, re.I) else "feature"
    labels = ["idea", status, kind]
    if re.search(r"screenreader|wcag|barriere", text):
        labels.append("accessibility")
    if re.search(r"dokument|credits|upstream|herkunft", title, re.I):
        labels.append("documentation")
    areas: list[str] = []
    if re.search(r"acp|verwaltung|einstellung|backup|template|statistik|plugin|systemprüfung", text):
        areas.append("acp")
    if re.search(r"galerie|bild|medien|kategorie|suche|kommentar|bewertung|rss|lightbox|upload|vorschau", text):
        areas.append("gallery")
    if re.search(r"php|mysql|mariadb|cache|webserver|https|update|cron|system|installation|migration|iis|nginx|lighttpd", text):
        areas.append("system")
    if re.search(r"page|seite|box|menü|navigation|sprache|seo|metadaten|marke|branding|inhalt", text):
        areas.append("content")
    if re.search(r"benutzer|benachrichtigung|community|forum|ticket|umfrage|newsletter|konversation|badge|label", text):
        areas.append("community")
    if re.search(r"captcha|consent|recht|schutz|sicherheit|spam|wasserzeichen|copyright", text):
        areas.append("security")
    if re.search(r"design|layout|darstellung|ui|ux|statusdarstellung|gestaltung", text):
        areas.append("design")
    if not areas:
        areas = ["acp"]
    labels += [f"area: {area}" for area in areas[:2]]
    primary = areas[0]
    milestone = {
        "acp": "ACP & Shell",
        "design": "ACP & Shell",
        "gallery": "Galerie & Medien",
        "system": "System & Betrieb",
        "security": "System & Betrieb",
        "content": "Inhalte & Community",
        "community": "Inhalte & Community",
    }.get(primary, "Inhalte & Community")
    if re.search(r"release|weitergabe|branding|credits|upstream", text):
        milestone = "Release & Rechte"
    return labels, milestone


def ensure_metadata() -> None:
    for name, (colour, description) in LABELS.items():
        gh("label", "create", name, "--repo", REPO, "--color", colour, "--description", description, "--force", check=False)
    existing = {item["title"] for item in json.loads(gh("api", f"repos/{REPO}/milestones", "--jq", ".") or "[]")}
    for title in MILESTONES:
        if title not in existing:
            gh("api", f"repos/{REPO}/milestones", "-f", f"title={title}", check=False)


def issues() -> dict[str, dict]:
    payload = gh("issue", "list", "--repo", REPO, "--limit", "300", "--state", "all", "--json", "number,title,body,labels,milestone")
    return {str(item["number"]): item for item in json.loads(payload or "[]")}


def marker(body: str, name: str) -> str | None:
    match = re.search(rf"<!-- {re.escape(name)}:([^>]+) -->", body or "")
    return match.group(1) if match else None


def issue_body(iid: str, title: str, description: str, labels: list[str], status: str | None = None) -> str:
    status = status or next((label.replace("status: ", "") for label in labels if label.startswith("status: ")), "open")
    return f"""<!-- fourcms-idea:{iid} -->
## {iid} · {clean_title(title)}

**Quelle:** [docs/IDEEN.md]({SOURCE})
**Stand:** `{status}`

### Beschreibung

{fix_links(description.strip())}

### Abschlusskriterien

- [ ] Umfang und offene Entscheidungen sind geklärt
- [ ] Umsetzung ist beschrieben und gegen die vorhandenen Abläufe geprüft
- [ ] Relevante Tests und Nachweise sind verlinkt
- [ ] Eigentümerabnahme ist dokumentiert

> Automatisch aus der 4cms-Ideenliste übernommen. Details, Entscheidungen und Evidenz stehen in `docs/IDEEN.md`.
"""


def create_issue(title: str, body: str, labels: list[str], milestone: str | None) -> str:
    with tempfile.NamedTemporaryFile("w", suffix=".md", delete=False, encoding="utf-8") as handle:
        handle.write(body)
        path = handle.name
    try:
        args = ["issue", "create", "--repo", REPO, "--title", title[:250], "--body-file", path]
        for label in dict.fromkeys(labels):
            args.extend(["--label", label])
        if milestone:
            args.extend(["--milestone", milestone])
        return gh(*args)
    finally:
        Path(path).unlink(missing_ok=True)


def update_issue(number: str, title: str, body: str) -> None:
    with tempfile.NamedTemporaryFile("w", suffix=".md", delete=False, encoding="utf-8") as handle:
        handle.write(body)
        path = handle.name
    try:
        gh("issue", "edit", number, "--repo", REPO, "--title", title[:250], "--body-file", path)
    finally:
        Path(path).unlink(missing_ok=True)


def parse_ideas(text: str) -> list[tuple[str, str, str]]:
    return re.findall(r"^- \*\*(I-\d+)\*\* · \*\*(.+?)\*\*(.*?)(?=^\- \*\*I-\d+\*\*|\Z)", text, re.M | re.S)


NOTE_TO_IDEA = {
    "slider": "I-32",
    "slideshow": "I-32",
    "elasticsearch": "I-63",
    "wasserzeichen": "I-64",
    "intervention": "I-65",
    "typescript": "I-62",
    "iptc": "I-66",
    "log/debug": "I-67",
    "keywords": "I-70",
    "seo url": "I-87",
    "mysql": "I-07",
    "boxen": "I-33",
    "user-menü": "I-72",
    "benachrichtigungen": "I-86",
}


def note_covered(note: str, entries: list[tuple[str, str, str]]) -> bool:
    normalised = normalise(note)
    if any(key in normalised for key in NOTE_TO_IDEA):
        return True
    words = {word for word in re.findall(r"[a-z0-9äöüß]{5,}", normalised)}
    if not words:
        return False
    for _, title, body in entries:
        haystack = normalise(f"{title} {body}")
        if any(len(word) >= 8 and word in haystack for word in words):
            return True
        hits = sum(1 for word in words if word in haystack)
        if hits >= max(2, len(words) // 3):
            return True
    return False


def parse_notes(text: str) -> list[str]:
    section = re.search(r"^## Deine neuen Ideen\s*$(.*?)(?=^## |\Z)", text, re.M | re.S)
    if not section:
        return []
    notes = []
    for line in section.group(1).splitlines():
        line = line.strip()
        if line.startswith("- ") and len(line) > 2:
            notes.append(line[2:].strip())
    return notes


def mapped_notes(text: str) -> set[str]:
    mapped = set()
    for line in text.splitlines():
        if not line.startswith("|") or line.startswith("| ---") or line.startswith("| Notiz"):
            continue
        cells = [cell.strip() for cell in line.strip("|").split("|")]
        if len(cells) >= 2 and cells[0]:
            mapped.add(normalise(cells[0]))
    return mapped


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--dry-run", action="store_true")
    args = parser.parse_args()
    text = IDEAS.read_text(encoding="utf-8")
    entries = parse_ideas(text)
    if not entries:
        print("No sorted idea entries found.", file=sys.stderr)
        return 1
    if not args.dry_run:
        ensure_metadata()
    known = issues()
    by_marker = {}
    for number, item in known.items():
        value = marker(item.get("body") or "", "fourcms-idea")
        if value:
            by_marker[value] = item
    created = updated = 0
    for iid, title, description in entries:
        labels, milestone = infer(title, description)
        current = by_marker.get(iid)
        current_status = next(
            (label["name"].replace("status: ", "") for label in current.get("labels", [])
             if label["name"].startswith("status: ")),
            None,
        ) if current else None
        body = issue_body(iid, title, description, labels, current_status)
        full_title = f"{iid} · {clean_title(title)}" 
        if current is None:
            if args.dry_run:
                print(f"CREATE {full_title}")
            else:
                print(create_issue(full_title, body, labels, milestone))
                created += 1
        elif current["title"] != full_title or (current.get("body") or "") != body:
            if args.dry_run:
                print(f"UPDATE {full_title}")
            else:
                update_issue(str(current["number"]), full_title, body)
                updated += 1
    notes = parse_notes(text)
    known_notes = mapped_notes(text)
    by_note = {}
    for item in known.values():
        value = marker(item.get("body") or "", "fourcms-note")
        if value:
            by_note[value] = item
    for note in notes:
        normalised = normalise(note)
        if any(normalised == known or normalised.startswith(known) or known.startswith(normalised)
               for known in known_notes if known):
            continue
        if note_covered(note, entries):
            continue
        digest = hashlib.sha1(normalise(note).encode("utf-8")).hexdigest()[:16]
        if digest in by_note:
            continue
        title = f"Triage: {clean_title(note)[:90]}"
        body = f"""<!-- fourcms-note:{digest} -->
## {title}

**Quelle:** [docs/IDEEN.md]({SOURCE})

### Notiz

{note}

### Nächster Schritt

- [ ] Stabile Kennung `I-XX` vergeben und die Notiz in die sortierte Ideenliste übernehmen
- [ ] Umfang, Status und Bereich prüfen
- [ ] Dieses Triage-Issue schließen und auf das endgültige Ideen-Issue verweisen

> Automatisch aus dem Abschnitt „Deine neuen Ideen“ übernommen.
"""
        if args.dry_run:
            print(f"CREATE {title}")
        else:
            print(create_issue(title, body, ["idea", "status: open", "needs-triage"], None))
            created += 1
    print(f"ideen: {len(entries)} · neu: {created} · aktualisiert: {updated} · notizen: {len(notes)}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
