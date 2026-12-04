# Local gallery demonstration / Lokale Galeriedemo

The 20 geometric JPEG illustrations and their thumbnails include landscape, portrait, square and panoramic formats across 13 categories. The catalogue includes a branch three levels deep, empty albums and an album restricted to administrators. Two additional illustrations are available for the optional moderation examples below.

Die 20 geometrischen JPEG-Illustrationen und ihre Vorschaubilder zeigen Querformat, Hochformat, Quadrat und Panorama in 13 Kategorien. Der Demokatalog zeigt drei Kategorieebenen, leere Alben und ein Album mit Zugriff ausschließlich für Administratoren. Zwei weitere Illustrationen stehen für die unten beschriebenen Freigabebeispiele bereit.

From the repository root, run `python3 -B dev/demo_gallery.py` against the dedicated local Compose development gallery. Use the `default_960px` template, schema `fourcms`, table prefix `4images_`, and `.local/baseline-admin.txt` with access restricted to its owner. The loader adds the sample categories and registers each file through the normal ACP media importer. Re-running the command after a partial import skips registered images. Matching files are reused. The loader updates files from the earlier photo demo when their checksums match the recorded predecessor. It rejects unknown changes. The script and demo assets are development material for separate review before any public packaging.

Führe `python3 -B dev/demo_gallery.py` im Repository-Stamm mit der dedizierten lokalen Compose-Entwicklungsgalerie aus. Benötigt werden die Vorlage `default_960px`, das Schema `fourcms`, das Tabellenpräfix `4images_` und die Datei `.local/baseline-admin.txt` mit Zugriff ausschließlich für den Eigentümer. Das Skript ergänzt die Beispielkategorien und registriert jede Datei über den regulären Medienimport im ACP. Ein erneuter Lauf nach einem Teilimport überspringt registrierte Bilder. Identische Dateien werden wiederverwendet. Der Import aktualisiert Bilder aus der früheren Fotodemo, wenn sie den hinterlegten Vorgängerprüfsummen entsprechen. Unbekannte Änderungen führen zum Abbruch. Skript und Demodateien sind Entwicklungsmaterial und erfordern vor einer öffentlichen Weitergabe eine eigene Freigabe.

## What to try / Beispiele zum Ausprobieren

Six illustrations across **Form und Farbe**, **Küstenlicht** and **Nachtlicht** have sample descriptions for the homepage spotlight. The loader uses the ACP editor to fill matching empty descriptions, index the new words and preserve existing text.

Sechs Illustrationen in **Form und Farbe**, **Küstenlicht** und **Nachtlicht** zeigen Beispielbeschreibungen für das Spotlight. Der Import ergänzt passende leere Beschreibungen über den ACP-Editor, indexiert die neuen Wörter und erhält bestehenden Text.

- **Form und Farbe** has ten images. With the default nine per page, follow the next link to the last image. Seven public top-level albums activate the two-column desktop menu.
- **Architektur → Bögen und Treppen** combines a parent image with a populated child. **Stadt und Wege → Fernwege → Passstraßen** demonstrates three levels. Its sibling **Touren in Vorbereitung** is empty. Guests should never see **Interne Auswahl**.
- Run `node dev/tests/gallery-navigation.mjs` with Chromium and the populated local demo to compare filenames and titles on both pages at three widths. The test expects the default page size and the supplied album contents.

- **Form und Farbe** enthält zehn Bilder. Bei der Voreinstellung von neun Bildern pro Seite führt der nächste Seitenlink zum letzten Motiv. Die sieben öffentlichen Hauptalben aktivieren das zweispaltige Desktopmenü.
- **Architektur → Bögen und Treppen** kombiniert ein Bild im Hauptalbum mit einem gefüllten Unteralbum. **Stadt und Wege → Fernwege → Passstraßen** zeigt drei Ebenen. Das benachbarte Album **Touren in Vorbereitung** ist leer. Gäste dürfen **Interne Auswahl** nicht sehen.
- Mit Chromium und gefüllter lokaler Demo vergleicht `node dev/tests/gallery-navigation.mjs` Dateinamen und Titel auf beiden Seiten bei drei Bildschirmbreiten. Der Test erwartet die voreingestellte Seitenlänge und die mitgelieferten Albuminhalte.

## Moderation examples / Beispiele für die Bildverwaltung

Run these commands after loading the catalogue in the dedicated local development stack. Leave out `--apply` for a preview.

Führe diese Befehle nach dem Katalogimport in der lokalen Entwicklungsumgebung aus. Ohne `--apply` prüft das Skript nur den Bestand.

```sh
python3 -B dev/demo_review.py
python3 -B dev/demo_review.py --apply
python3 -B dev/tests/demo_review_examples.py --installed
```

In **Categories → Stadt und Wege → Interne Auswahl**, follow the image count to see the inactive landscape **Abend am Bergsee**. The review count opens the pending portrait **Schatten im Innenhof**. Try both category filters. The loader creates these states directly in MariaDB. It does not submit a public upload. Guests should see neither example in the gallery listings. The JPEG files are static demo assets and may be directly accessible by URL. The standard Compose web mount is read-only. Use the disposable writable installer tests to exercise approval and rejection.

Unter **Kategorien → Stadt und Wege → Interne Auswahl** führt die Bildzahl zum inaktiven Querformat **Abend am Bergsee**. Der Freigabelink öffnet das wartende Hochformat **Schatten im Innenhof**. Probiere auch die beiden Kategoriefilter aus. Der Import legt diese Zustände direkt in MariaDB an. Er löst keinen öffentlichen Upload aus. Beide Beispiele bleiben aus den öffentlichen Galerielisten ausgeblendet. Die statischen JPEG-Demodateien können über ihre URL direkt erreichbar sein. Der Webserver hat im regulären Compose-Aufbau nur Lesezugriff. Freigeben und Ablehnen lassen sich in den isolierten beschreibbaren Installationstests prüfen.

The loader recognizes the pair by its reserved filenames and checks the expected fields and file bytes. It preserves matching files and stops on conflicts. If both names disappear, another explicit import can recreate the pair. Avoid concurrent edits. A failed second insert normally removes the newly inserted draft. A crash can leave partial records or staged files. Inspect both lists and the four paths below before retrying. Matching staged files can be reused. Preserve edited or unrelated data.

Der Import erkennt das Paar an den reservierten Dateinamen und prüft die erwarteten Felder und Dateiinhalte. Er verwendet identische Dateien weiter und stoppt bei Konflikten. Verschwinden beide Namen, kann ein erneuter expliziter Import das Paar neu anlegen. Während des Imports keine parallelen Änderungen vornehmen. Scheitert der zweite Eintrag, entfernt die Fehlerbehandlung den gerade angelegten Entwurf. Nach einem Absturz können einzelne Einträge oder vorbereitete Dateien zurückbleiben. Vor einem erneuten Lauf beide Listen und die vier folgenden Pfade prüfen. Identische Dateien lassen sich wiederverwenden. Geänderte oder fremde Daten erhalten.

- `data/media/<category-id>/fourcms-dusk.jpg`
- `data/thumbnails/<category-id>/fourcms-dusk.jpg`
- `data/tmp_media/fourcms-courts.jpg`
- `data/tmp_thumbnails/fourcms-courts.jpg`

## Sample discussion / Beispieldiskussion

Run `python3 -B dev/demo_gallery.py --discussion` to add two clearly labeled guest posts to the empty discussion on “Gewebe aus Licht und Schatten” in “Form und Farbe”. This also runs the normal demo import. Repeating the command recognizes the two unchanged posts. If someone edits them or adds replies, the optional step stops and preserves the discussion. Omit the flag for future catalogue imports. Other images remain available to test empty discussions.

Mit `python3 -B dev/demo_gallery.py --discussion` ergänzt der reguläre Demoimport zwei gekennzeichnete Gastbeiträge in der leeren Diskussion zu „Gewebe aus Licht und Schatten“ im Album „Form und Farbe“. Ein erneuter Lauf erkennt das unveränderte Beispielpaar. Bei bearbeiteten Beiträgen oder zusätzlichen Antworten stoppt der optionale Schritt und erhält die Diskussion. Für spätere Katalogimporte den Schalter weglassen. Andere Motive bleiben zum Prüfen leerer Diskussionen verfügbar.

- `node dev/tests/gallery-navigation.mjs --discussion` checks the sample posts, direct links and long text in Chromium. / Prüft Beispielbeiträge, Direktlinks und lange Texte in Chromium.
- `python3 -B dev/tests/demo_discussion.py` checks repeat imports, counter recovery and preservation of edits in temporary tables. / Prüft Wiederholungen, Zählerkorrektur und den Erhalt eigener Änderungen in temporären Tabellen.

## Artwork / Bildquellen

The six earlier illustrations retain their dimensions and bytes. The 14 additional designs have editable SVG sources in `artwork/`. The two moderation designs have their own sources, JPEGs and checksums in `review/`. Only JPEG files enter the gallery. From the repository root, `bash dev/demo-gallery/verify-artwork.sh` renders both sizes in memory and checks byte equality. The reference tools are librsvg 2.63.4 and ImageMagick 7.1.2-36. Other encoder versions may produce different bytes. The loader checks all 40 JPEG files against `checksums.json` without requiring graphics tools.

Die sechs bisherigen Illustrationen bleiben bytegleich und behalten ihre Abmessungen. Für die 14 neuen Motive liegen bearbeitbare SVG-Quellen unter `artwork/`. Die beiden Freigabemotive haben eigene Quellen, JPEGs und Prüfsummen unter `review/`. Nur JPEG-Dateien gelangen in die Galerie. Vom Projektstamm aus rendert `bash dev/demo-gallery/verify-artwork.sh` beide Größen im Speicher und prüft die Bytegleichheit. Die Referenzversionen sind librsvg 2.63.4 und ImageMagick 7.1.2-36. Andere Encoder-Versionen können abweichende Dateien erzeugen. Der Import prüft alle 40 JPEG-Dateien anhand von `checksums.json` und benötigt keine Grafikwerkzeuge.

## Optional audio and video / Optionale Ton- und Videobeispiele

After importing the base catalogue, preview the public subalbum **Form und Farbe → Klang und Bewegung** with `python3 -B dev/demo_playback.py`. Add `--apply` to register one WAV and two silent MOV clips through the local administration. This changes the demo database and media directories. Keep the local import receipt so later runs detect moved or deleted examples.

Nach dem Grundkatalog zeigt `python3 -B dev/demo_playback.py` die Vorschau für das öffentliche Unteralbum **Form und Farbe → Klang und Bewegung**. Mit `--apply` registriert die lokale Verwaltung eine WAV-Datei und zwei stumme MOV-Clips. Das ändert die Demodatenbank und Medienordner. Den lokalen Importbeleg aufbewahren, damit spätere Läufe verschobene oder gelöschte Beispiele erkennen.

[Generate and verify the files / Dateien erzeugen und prüfen](playback/README.md)

```sh
python3 -B dev/tests/demo_playback.py --installed
node dev/tests/gallery-navigation.mjs --playback
```
