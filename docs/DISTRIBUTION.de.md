# Lokaler Distributionsprobelauf

[English](DISTRIBUTION.md)

Das ZIP für den lokalen Probelauf entsteht aus einem einzelnen Git-Commit. Es enthält die Suite-Dateien für eine frische Integration, Einrichtungsdokumentation, fertig gebaute Assets und Lizenzhinweise. Das Original kommt separat als geprüfte 4images-1.11-ZIP oder über den festgelegten GitHub-Abruf hinzu. Die [Paketanleitung](PACKAGE.de.md) trennt Neuinstallation und Dateiaktualisierung bestehender Galerien. Der Probelauf dient der internen Integrationsprüfung. Die Veröffentlichungsrechte werden separat geprüft. [Integrationsanleitung](INTEGRATION.de.md) · [Drittanbieterrechte](THIRD-PARTY-LICENSES.de.md)

## Erstellen und prüfen

Führe diese Befehle mit Python ab 3.12 und Git (der Test benötigt auch PHP mit ZIP-Unterstützung und GNU sha256sum) im Suite-Arbeitsverzeichnis aus. Das erzeugte ZIP nutzt den bestehenden PHP-Einstieg für die Integration.

```sh
python3 -B dev/package.py inventory
python3 -B dev/package.py build rehearsal-run1
python3 -B dev/package.py verify rehearsal-run1
python3 -B dev/tests/distribution.py /path/to/4images1.11.zip
```

Alle Befehle verwenden standardmäßig `HEAD`. Gib mit `--revision` den damaligen Commit an, um einen älteren Probelauf zu reproduzieren. Die Ausgabe liegt in `.local/packages`. Bei identischen Bytes wird ein vorhandenes ZIP wiederverwendet. Ein abweichendes ZIP bleibt erhalten. Die Dateiliste stammt aus demselben Commit wie die Paketdateien und enthält exakte Pfade. Sie muss alle für die Integration verwendeten Patch-Manifeste, Assets und gemeinsamen Ersetzungsfragmente abdecken.

Das ZIP verwendet sortierte Einträge und feste Zeitstempel und Dateimodi. `distribution.json` hält den Suite-Commit, das erwartete Originalarchiv sowie Rolle, Prüfstatus, Git-Blob und SHA-256 pro Datei fest. Das JSON-Manifest führt die Nutzdateien auf. Die Prüfsumme über das gesamte ZIP gibt der Befehl separat aus. Originalarchiv, integrierte Galerie, lokale Daten und Konfigurationen sowie Beispiel- und Entwicklungsdaten liegen außerhalb des Pakets.

Der Distributionstest entpackt den Probelauf in einen frischen temporären Baum, integriert das Originalarchiv mit den paketierten Skripten und vergleicht das Ergebnisprotokoll mit einer separaten Integration aus dem festgelegten Suite-Commit. Die Veröffentlichungsfreigabe bleibt offen. Prüfe vor einem öffentlichen Release den angegebenen Quell-Commit und die konkreten Paketdateien einschließlich Patch-Kontext und Lizenzhinweisen.

Ab Dateilistenformat 3 enthält das ZIP zusätzlich `SHA256SUMS` für alle Nutzdateien und das Manifest. Halte die vom Build ausgegebene ZIP-Prüfsumme separat fest. Für ältere Stände, deren Dateien die heutige Paketregel ausschließt, verwende den damaligen geprüften Builder in Isolation.

Der Test prüft auch fehlende und veränderte Dateien. Für Pakete mit Aktualisierungsanleitung richtet er eine zweite, synthetisch konfigurierte Originalinstallation ein. Er vergleicht den bereitgestellten Umfang mit der Vorschau, alle aktivierten Dateiinhalte mit der Neuinstallation einschließlich definierter lokaler Abweichungen und nach der Rücknahme die Dateien und Modi mit dem Ausgangszustand. Datenbank und laufender Webbetrieb benötigen eigene Prüfungen.

## Das konkrete ZIP mit Datenbank prüfen

Verwende Docker Compose, ein lokal verfügbares Web-Image des Projekts und die Testabhängigkeiten aus der [Projekt-README](../README.de.md). Erstelle zuerst `rehearsal-run1` aus dem gewählten Commit. Setze `original` auf das geprüfte Original-ZIP, `revision` auf den eingehenden Commit und `previous` auf einen vertrauenswürdigen früheren Suite-Stand mit erkannten Änderungen.

```sh
set -- --package .local/packages/rehearsal-run1.zip --package-revision "$revision"
python3 -B dev/installer_smoke.py "$original" "$@" --read-only --recovery
python3 -B dev/existing_upgrade_smoke.py "$original" "$@"
python3 -B dev/existing_upgrade_smoke.py "$original" "$@" --previous-revision "$previous"
```

Die Tests vergleichen das angegebene ZIP byteweise mit dem gewählten Build, bevor sie dessen Integrationswerkzeuge verwenden. Der erste Befehl nach `set` prüft die Neuinstallation. Die beiden weiteren beginnen mit dem unveränderten 1.11-Dateistand beziehungsweise der früheren Suite. Sie erproben Aktivierung, Rücknahme und Wiederherstellung auf einem neuen Datenbankserver mit temporären Testdaten. Die Integrationsbefehle laufen mit dem PHP des Hosts. Wiederhole die Tests mit `--php-image` für jede unterstützte Web-Laufzeit. Prüfe reale Anpassungen separat an einer privaten Wiederherstellung.
