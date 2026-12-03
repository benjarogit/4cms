# Local gallery demonstration / Lokale Galeriedemo

The six geometric JPEG illustrations and their thumbnails cover landscape and portrait formats. The catalogue includes a branch three levels deep, empty albums and an album restricted to administrators. Use the existing isolated HTTP tests for restricted, pending and failed uploads.

Die sechs geometrischen JPEG-Illustrationen und ihre Vorschaubilder decken Quer- und Hochformate ab. Der Demokatalog zeigt drei Kategorieebenen, leere Alben und ein Album mit Zugriff ausschließlich für Administratoren. Für eingeschränkte, ausstehende und fehlgeschlagene Uploads stehen die isolierten HTTP-Tests bereit.

From the repository root, run `python3 -B dev/demo_gallery.py` against the dedicated local Compose development gallery. Use the `default_960px` template, schema `fourcms`, table prefix `4images_`, and `.local/baseline-admin.txt` with access restricted to its owner. The loader adds the sample categories and registers each file through the normal ACP media importer. Re-running the command after a partial import skips registered images. Matching files are reused. The loader updates files from the earlier photo demo when their checksums match the recorded predecessor. It rejects unknown changes. The script and demo assets are development material for separate review before any public packaging.

Führe `python3 -B dev/demo_gallery.py` im Repository-Stamm mit der dedizierten lokalen Compose-Entwicklungsgalerie aus. Benötigt werden die Vorlage `default_960px`, das Schema `fourcms`, das Tabellenpräfix `4images_` und die Datei `.local/baseline-admin.txt` mit Zugriff ausschließlich für den Eigentümer. Das Skript ergänzt die Beispielkategorien und registriert jede Datei über den regulären Medienimport im ACP. Ein erneuter Lauf nach einem Teilimport überspringt registrierte Bilder. Identische Dateien werden wiederverwendet. Der Import aktualisiert Bilder aus der früheren Fotodemo, wenn sie den hinterlegten Vorgängerprüfsummen entsprechen. Unbekannte Änderungen führen zum Abbruch. Skript und Demodateien sind Entwicklungsmaterial und erfordern vor einer öffentlichen Weitergabe eine eigene Freigabe.

## Hierarchy / Hierarchie

- Stadt und Wege
  - Nahverkehr · Bild / image
  - Fernwege
    - Passstraßen · Bild / image
    - Touren in Vorbereitung · leer / empty
  - Interne Auswahl · nur Administratoren / administrators only

Die Motive sind eigens erstellte geometrische Illustrationen. Die vier bereits versionierten Motive und ihre Vorschauen behalten ihre bisherigen Abmessungen für Medientests. Die Prüfsummen liegen in `checksums.json`.

The examples are original geometric illustrations. The four previously versioned images and their thumbnails retain their original dimensions for media testing. Their checksums are recorded in `checksums.json`.
