# Lokaler Distributionsprobelauf

[English](DISTRIBUTION.md)

Das ZIP für den lokalen Probelauf entsteht aus einem einzelnen Git-Commit. Es enthält die Suite-Dateien für eine frische Integration, Einrichtungsdokumentation, fertig gebaute Assets und Lizenzhinweise. Das Original kommt separat als geprüfte 4images-1.11-ZIP oder über den festgelegten GitHub-Abruf hinzu. Das Paket unterstützt die Einrichtung einer frischen Galerie. Der Probelauf dient der internen Integrationsprüfung. Die Veröffentlichungsrechte werden separat geprüft. [Integrationsanleitung](INTEGRATION.de.md) · [Drittanbieterrechte](THIRD-PARTY-LICENSES.de.md)

## Erstellen und prüfen

Führe diese Befehle mit Python ab 3.12 und Git im Suite-Arbeitsverzeichnis aus. Das erzeugte ZIP nutzt den bestehenden PHP-Einstieg für die Integration.

```sh
python3 -B dev/package.py inventory
python3 -B dev/package.py build rehearsal-run1
python3 -B dev/package.py verify rehearsal-run1
python3 -B dev/tests/distribution.py /path/to/4images1.11.zip
```

Alle Befehle verwenden standardmäßig `HEAD`. Gib mit `--revision` den damaligen Commit an, um einen älteren Probelauf zu reproduzieren. Die Ausgabe liegt in `.local/packages`. Bei identischen Bytes wird ein vorhandenes ZIP wiederverwendet. Ein abweichendes ZIP bleibt erhalten. Die Dateiliste stammt aus demselben Commit wie die Paketdateien und enthält exakte Pfade. Sie muss alle für die Integration verwendeten Patch-Manifeste, Assets und gemeinsamen Ersetzungsfragmente abdecken.

Das ZIP verwendet sortierte Einträge und feste Zeitstempel und Dateimodi. `distribution.json` hält den Suite-Commit, das erwartete Originalarchiv sowie Rolle, Prüfstatus, Git-Blob und SHA-256 pro Datei fest. Das JSON-Manifest führt die Nutzdateien auf. Die Prüfsumme über das gesamte ZIP gibt der Befehl separat aus. Originalarchiv, integrierte Galerie, lokale Daten und Konfigurationen sowie Beispiel- und Entwicklungsdaten liegen außerhalb des Pakets.

Der Distributionstest entpackt den Probelauf in einen frischen temporären Baum, integriert das Originalarchiv mit den paketierten Skripten und vergleicht das Ergebnisprotokoll mit einer separaten Integration aus dem festgelegten Suite-Commit. Die Veröffentlichungsfreigabe bleibt offen. Prüfe vor einem öffentlichen Release den angegebenen Quell-Commit und die konkreten Paketdateien einschließlich Patch-Kontext und Lizenzhinweisen.
