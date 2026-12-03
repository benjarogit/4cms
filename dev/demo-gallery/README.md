# Local gallery demonstration / Lokale Galeriedemo

The 20 geometric JPEG illustrations and their thumbnails include landscape, portrait, square and panoramic formats across 13 categories. The catalogue includes a branch three levels deep, empty albums and an album restricted to administrators. Use the existing isolated HTTP tests for restricted, pending and failed uploads.

Die 20 geometrischen JPEG-Illustrationen und ihre Vorschaubilder zeigen Querformat, Hochformat, Quadrat und Panorama in 13 Kategorien. Der Demokatalog zeigt drei Kategorieebenen, leere Alben und ein Album mit Zugriff ausschließlich für Administratoren. Für eingeschränkte, ausstehende und fehlgeschlagene Uploads stehen die isolierten HTTP-Tests bereit.

From the repository root, run `python3 -B dev/demo_gallery.py` against the dedicated local Compose development gallery. Use the `default_960px` template, schema `fourcms`, table prefix `4images_`, and `.local/baseline-admin.txt` with access restricted to its owner. The loader adds the sample categories and registers each file through the normal ACP media importer. Re-running the command after a partial import skips registered images. Matching files are reused. The loader updates files from the earlier photo demo when their checksums match the recorded predecessor. It rejects unknown changes. The script and demo assets are development material for separate review before any public packaging.

Führe `python3 -B dev/demo_gallery.py` im Repository-Stamm mit der dedizierten lokalen Compose-Entwicklungsgalerie aus. Benötigt werden die Vorlage `default_960px`, das Schema `fourcms`, das Tabellenpräfix `4images_` und die Datei `.local/baseline-admin.txt` mit Zugriff ausschließlich für den Eigentümer. Das Skript ergänzt die Beispielkategorien und registriert jede Datei über den regulären Medienimport im ACP. Ein erneuter Lauf nach einem Teilimport überspringt registrierte Bilder. Identische Dateien werden wiederverwendet. Der Import aktualisiert Bilder aus der früheren Fotodemo, wenn sie den hinterlegten Vorgängerprüfsummen entsprechen. Unbekannte Änderungen führen zum Abbruch. Skript und Demodateien sind Entwicklungsmaterial und erfordern vor einer öffentlichen Weitergabe eine eigene Freigabe.

## What to try / Beispiele zum Ausprobieren

- **Form und Farbe** has ten images. With the default nine per page, follow the next link to the last image. Seven public top-level albums activate the two-column desktop menu.
- **Architektur → Bögen und Treppen** combines a parent image with a populated child. **Stadt und Wege → Fernwege → Passstraßen** demonstrates three levels. Its sibling **Touren in Vorbereitung** is empty. Guests should never see **Interne Auswahl**.
- Run `node dev/tests/gallery-navigation.mjs` with Chromium and the populated local demo to compare filenames and titles on both pages at three widths. The test expects the default page size and the supplied album contents.

- **Form und Farbe** enthält zehn Bilder. Bei der Voreinstellung von neun Bildern pro Seite führt der nächste Seitenlink zum letzten Motiv. Die sieben öffentlichen Hauptalben aktivieren das zweispaltige Desktopmenü.
- **Architektur → Bögen und Treppen** kombiniert ein Bild im Hauptalbum mit einem gefüllten Unteralbum. **Stadt und Wege → Fernwege → Passstraßen** zeigt drei Ebenen. Das benachbarte Album **Touren in Vorbereitung** ist leer. Gäste dürfen **Interne Auswahl** nicht sehen.
- Mit Chromium und gefüllter lokaler Demo vergleicht `node dev/tests/gallery-navigation.mjs` Dateinamen und Titel auf beiden Seiten bei drei Bildschirmbreiten. Der Test erwartet die voreingestellte Seitenlänge und die mitgelieferten Albuminhalte.

## Sample discussion / Beispieldiskussion

Run `python3 -B dev/demo_gallery.py --discussion` to add two clearly labeled guest posts to the empty discussion on “Gewebe aus Licht und Schatten” in “Form und Farbe”. This also runs the normal demo import. Repeating the command recognizes the two unchanged posts. If someone edits them or adds replies, the optional step stops and preserves the discussion. Omit the flag for future catalogue imports. Other images remain available to test empty discussions.

Mit `python3 -B dev/demo_gallery.py --discussion` ergänzt der reguläre Demoimport zwei gekennzeichnete Gastbeiträge in der leeren Diskussion zu „Gewebe aus Licht und Schatten“ im Album „Form und Farbe“. Ein erneuter Lauf erkennt das unveränderte Beispielpaar. Bei bearbeiteten Beiträgen oder zusätzlichen Antworten stoppt der optionale Schritt und erhält die Diskussion. Für spätere Katalogimporte den Schalter weglassen. Andere Motive bleiben zum Prüfen leerer Diskussionen verfügbar.

- `node dev/tests/gallery-navigation.mjs --discussion` checks the sample posts, direct links and long text in Chromium. / Prüft Beispielbeiträge, Direktlinks und lange Texte in Chromium.
- `python3 -B dev/tests/demo_discussion.py` checks repeat imports, counter recovery and preservation of edits in temporary tables. / Prüft Wiederholungen, Zählerkorrektur und den Erhalt eigener Änderungen in temporären Tabellen.

## Artwork / Bildquellen

The six earlier illustrations retain their dimensions and bytes. The 14 additional designs have editable SVG sources in `artwork/`. Only JPEG files enter the gallery. From the repository root, `bash dev/demo-gallery/verify-artwork.sh` renders both sizes in memory and checks byte equality. The reference tools are librsvg 2.63.4 and ImageMagick 7.1.2-36. Other encoder versions may produce different bytes. The loader checks all 40 JPEG files against `checksums.json` without requiring graphics tools.

Die sechs bisherigen Illustrationen bleiben bytegleich und behalten ihre Abmessungen. Für die 14 neuen Motive liegen bearbeitbare SVG-Quellen unter `artwork/`. Nur JPEG-Dateien gelangen in die Galerie. Vom Projektstamm aus rendert `bash dev/demo-gallery/verify-artwork.sh` beide Größen im Speicher und prüft die Bytegleichheit. Die Referenzversionen sind librsvg 2.63.4 und ImageMagick 7.1.2-36. Andere Encoder-Versionen können abweichende Dateien erzeugen. Der Import prüft alle 40 JPEG-Dateien anhand von `checksums.json` und benötigt keine Grafikwerkzeuge.
