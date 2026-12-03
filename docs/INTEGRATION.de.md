# Lokale Integration aus dem Originalarchiv

[English](INTEGRATION.md)

Verwende PHP ab 8.4 mit der ZIP-Erweiterung und das [geprüfte 4images-1.11-Archiv](UPSTREAM-BASELINE.de.md). Der Befehl erzeugt einen frischen Dateibaum für die [Browser-Einrichtung](INSTALLATION.de.md). Er braucht temporären Platz für Archivinhalt und Patchplan. Dabei verbindet er sich mit keiner Datenbank. Die laufende Entwicklungsgalerie und ihre Medien bleiben erhalten.

```sh
php dev/integrate.php /path/to/4images1.11.zip --plan
php dev/integrate.php /path/to/4images1.11.zip --apply example-run1
php dev/integrate.php /path/to/4images1.11.zip --verify example-run1
```

- **Planen.** Der Befehl prüft die Original-ZIP und die Ausgangsdateien aller Patches, berechnet Dateiprüfsummen und gibt das erwartete Ergebnis als JSON aus. Er verwendet ein privates temporäres Verzeichnis und räumt es am Ende des Laufs auf. Der Planungsmodus legt keine Projektdateien an.
- **Integrieren.** Der Befehl wendet den Plan in einem privaten Vorbereitungsverzeichnis auf demselben Dateisystem wie die Ausgabe an und prüft das Ergebnis. Nach erfolgreicher Prüfung stellt er `.local/integrations/example-run1` bereit. Der ausführbare Dateibaum liegt im Unterverzeichnis `site`. Daneben dokumentiert `integration.json` den SHA-256-Wert des Archivs, die geplanten Änderungen und den resultierenden Dateibestand. Halte das übergeordnete Verzeichnis unter Kontrolle des Eigentümers und ändere es während eines Laufs ausschließlich über die Integrationsbefehle. Die Aufrufe verwenden eine gemeinsame Sperre für Vorbereitung und Bereitstellung.
- **Prüfen.** Der Befehl berechnet den Bestand aus der geprüften ZIP und der aktuellen Suite erneut und vergleicht die vorhandene Ausgabe. Eine erneute Integration prüft und verwendet ein gleiches Ergebnis wieder. Ein abweichendes vorhandenes Ziel bleibt erhalten. Verwende für andere Eingaben einen neuen Ausgabenamen. Sobald die Browser-Einrichtung eine `config.php` schreibt oder die Galerie Benutzerdaten ablegt, weicht die Ausgabe erwartungsgemäß vom frischen Dateibestand ab.

Namen haben 1–63 Zeichen. Sie verwenden kleingeschriebene ASCII-Buchstaben, Ziffern, Unterstriche und Bindestriche und beginnen mit einem Buchstaben oder einer Ziffer. Für `.local` und `.local/integrations` benötigt ausschließlich der Eigentümer Zugriff. Nach einem behandelten Fehler räumt der Befehl das aktuelle Vorbereitungsverzeichnis auf. Ein hart beendeter Prozess kann ein verstecktes Verzeichnis mit dem Namensmuster `.fourcms-integrate-*` hinterlassen. Prüfe vor dem Entfernen, ob der zugehörige Prozess beendet wurde.

Stelle für eine Neuinstallation nur `site` in einer isolierten Zielumgebung für den Webserver bereit, etwa über einen eigenen Bind-Mount. Die privaten Elternverzeichnisse und das Integrationsprotokoll bleiben außerhalb des Webroots. Ein PHP-Prozess mit separatem Konto benötigt Zugriff über die Zielumgebung. Folge danach der Installationsanleitung. Der Befehl deckt die frische Dateiintegration aus dem Originalarchiv ab. Für die Modernisierung einer laufenden Galerie, die Migration einer vorhandenen Datenbank, die Aktualisierung einer eingerichteten Instanz und die Paketierung gelten eigene Anforderungen.
