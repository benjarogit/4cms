# Local gallery demonstration / Lokale Galeriedemo

The four JPEG originals and matching thumbnails are generated sample material for development. They cover landscape and portrait photographs. The catalogue includes a visibly empty album and multiple images in the same category. Use the existing isolated HTTP tests for restricted, pending and failed uploads.

Die vier JPEG-Originale und ihre Vorschaubilder sind generierte Beispieldateien für die Entwicklung. Sie decken Quer- und Hochformate ab. Der Katalog enthält ein sichtbar leeres Album und mehrere Bilder in einer Kategorie. Für eingeschränkte, ausstehende und fehlgeschlagene Uploads stehen die isolierten HTTP-Tests bereit.

From the repository root, run `python3 -B dev/demo_gallery.py` against the dedicated local Compose development gallery. Use the `default_960px` template, schema `fourcms`, table prefix `4images_`, and `.local/baseline-admin.txt` with access restricted to its owner. The loader adds the sample categories and registers each file through the normal ACP media importer. Re-running the command after a partial import skips registered images. Existing files are reused only if their bytes match. The script and demo assets are development material for separate review before any public packaging.

Führe `python3 -B dev/demo_gallery.py` im Repository-Stamm mit der dedizierten lokalen Compose-Entwicklungsgalerie aus. Benötigt werden die Vorlage `default_960px`, das Schema `fourcms`, das Tabellenpräfix `4images_` und die Datei `.local/baseline-admin.txt` mit Zugriff ausschließlich für den Eigentümer. Das Skript ergänzt die Beispielkategorien und registriert jede Datei über den regulären Medienimport im ACP. Ein erneuter Lauf nach einem Teilimport überspringt registrierte Bilder. Vorhandene Dateien werden nur bei identischem Inhalt wiederverwendet. Skript und Demodateien sind Entwicklungsmaterial und erfordern vor einer öffentlichen Weitergabe eine eigene Freigabe.

## Image prompts / Bildprompts

The built-in image generator produced the source images. The JPEG versions use metadata stripping, resizing and compression for the gallery and thumbnail sizes.

Der integrierte Bildgenerator erstellte die Ausgangsbilder. Für Galerie und Vorschau wurden daraus verkleinerte, komprimierte JPEGs ohne Metadaten erstellt.

- `tidal-light.jpg` — A natural editorial photograph of a broad rocky Atlantic coastline at blue hour. A distant lighthouse with a tiny warm beam on the left, kind of quiet dark navy sea, surf traces and fine clouds. Wide 3:2 landscape composition, no typography, real texture, no border. This is a standalone original example photo for a demo gallery.
- `glasshouse.jpg` — A vertical 2:3 editorial photograph looking up through a botanical glasshouse, layered fern fronds and late afternoon amber sunlight, muted blue-green tones, rich photographic detail, no people, no text, no marks, no border. Standalone original demo gallery image.
- `blue-platform.jpg` — A natural cinematic editorial photograph of a quiet elevated railway platform viewed obliquely from the sidewalk after light rain, blue-hour city tones with warm tungsten lights, inviting symmetry and wet reflections, wide 3:2 landscape, no readable signage or typography, no borders. Standalone original demo gallery image.
- `alpine-pass.jpg` — A landscape photograph of a remote alpine road cutting diagonally through soft snow and dark mountain forest, blue twilight and a thread of warm lights, natural documentary color, an unobstructed distant horizon, wide 3:2 landscape. No text, logo, or border. Standalone original demo gallery image.
