# Lokaler 4cms-Paketprobelauf

[English](PACKAGE.md)

4cms ist ein inoffizielles Community-Upgrade für 4images 1.11. Dieses ZIP enthält die Integrationswerkzeuge, 4cms-Komponenten und Änderungen. Die Galeriesoftware kommt separat aus der Original-ZIP von 4images 1.11 oder über den festgelegten Abruf aus dem offiziellen GitHub-Repository. Das Paket dient der lokalen Integrationsprüfung, solange die Veröffentlichungsrechte geprüft werden. [Herkunft des Archivs](UPSTREAM-BASELINE.de.md) · [Rechte und Lizenzhinweise](THIRD-PARTY-LICENSES.de.md)

## Vor dem Start

Vergleiche die SHA-256 des gesamten 4cms-ZIP mit dem unabhängig bezogenen, vertrauenswürdigen Wert für genau diesen Build. Bei Abweichungen abbrechen. Entpacke es in ein neues privates Verzeichnis außerhalb des Webverzeichnisses. Prüfe dort vor dem ersten Skriptaufruf alle aufgeführten Dateien einschließlich `distribution.json`. Unter GNU/Linux geht das so

```sh
sha256sum --check --strict SHA256SUMS
```

Bei Fehlern die Einrichtung abbrechen und das Paket erneut prüfen. Die Liste erkennt fehlende und veränderte Einträge. Zusätzliche Dateien bleiben unberücksichtigt. Die Liste selbst ist durch die separat geprüfte ZIP-Prüfsumme abgedeckt. Für beide Wege brauchst du PHP ab 8.4 mit ZIP-Unterstützung.

## Neue Galerie

[Bereite das Original im Browser oder per Kommandozeile vor](INTEGRATION.de.md). Nutze das lokale Originalarchiv oder den festgelegten GitHub-Abruf. Beim Browserweg stellst du danach das Webverzeichnis auf die integrierte Galerie um. Führe den [Installationsassistenten](INSTALLATION.de.md) einmal in der isolierten Umgebung aus.

## Bestehende Galerie

Sichere Datenbank, Medien, Konfiguration und Dateien und teste die Wiederherstellung. Arbeite zuerst an einer isolierten Wiederherstellung. Behalte die Konfiguration und überspringe die Neuinstallation. Der Browserassistent kann eine serverseitig ausgewählte Kopie ohne Änderungen vergleichen. Aktivierung und Rücknahme erfolgen auf der Kommandozeile. [Prüfe mit dem Originalarchiv die geplanten Änderungen, kläre lokale Anpassungen und erprobe Aktivierung und Rücknahme](UPDATING.de.md).

## Paketstand

`distribution.json` nennt Quell-Commit, Dateiprüfsummen und Stand der Rechteprüfung. Der [Changelog](../CHANGELOG.de.md) enthält die Projekthistorie. Verweise auf Projekt-README, Architektur, Paketbau, Status und Demo beziehen sich auf das Quellrepository.
