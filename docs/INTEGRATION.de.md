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

## Dateiprüfung für eine bestehende Galerie

Verwende den tatsächlichen Pfad einer lokalen 4images- oder 4cms-Installation. Das temporäre Systemverzeichnis muss außerhalb der Installation liegen. Verwende ein Wartungsfenster oder einen unveränderten Dateisystemstand, damit sich die Dateien während der Prüfung nicht ändern.

```sh
php dev/integrate.php /path/to/4images1.11.zip --inspect-existing /path/to/gallery
```

Der JSON-Bericht identifiziert die geprüfte Original-ZIP und den erwarteten Dateibaum der Suite per SHA-256. Er listet die bekannten Dateien aus Originalarchiv und Suite auf. Jede Datei bekommt einen Status, und `counts` fasst die Ergebnisse zusammen.

- `original`, `current` und `recognized-preimage` stehen für bytegenaue Treffer mit dem geprüften Original, dem aktuellen Ergebnis der Suite oder einer im Patchmanifest hinterlegten Eingabeprüfsumme.
- `suite-file-absent` zeigt fehlende Dateien an, die die Suite ergänzt. Bei einer regulären lesbaren `config.php` erfassen `installer-removed` und `optional-file-absent` entfernte Installations- und Update-Skripte, Dokumentation oder Standard-SQL-Vorlagen entsprechend der Originalanleitung.
- `missing`, `modified`, `unsafe` und `unavailable` kennzeichnen Konflikte wie fehlende Originaldateien, lokale Änderungen, symbolische Links oder unlesbare Pfade. Ein unsicherer oder unlesbarer Konfigurationspfad zählt ebenfalls als Konflikt. Der Befehl endet bei gemeldeten Konflikten mit Status 1 und bei konfliktfreien geprüften Pfaden mit Status 0.

Der Befehl schreibt nichts in die untersuchte Installation und meldet, ob die Konfigurationsdatei fehlt, lesbar ist oder einen unsicheren Pfad hat. Der Status für eine lesbare Datei bestätigt nur das Vorhandensein einer regulären lesbaren Datei. Unter `notInspected` nennt der Bericht die ausgelassenen Bereiche, darunter Medienverzeichnisse, zusätzliche Pfade, Datenbank und Konfigurationsinhalte. Ein konfliktfreier Bericht beschreibt die zum Prüfzeitpunkt untersuchten Dateien. Für ein Update sind weiterhin eine verifizierte Sicherung und ein Verfahren für Migration und Wiederherstellung erforderlich.

## Dateiänderungen für eine bestehende Galerie vorbereiten und prüfen

```sh
php dev/integrate.php /path/to/4images1.11.zip --stage-existing /path/to/gallery modernization-run1
php dev/integrate.php /path/to/4images1.11.zip --verify-existing /path/to/gallery modernization-run1
```

Die Vorbereitung erfordert eine reguläre lesbare `config.php`, einen während der Prüfung unveränderten Dateibaum und eine konfliktfreie Dateiprüfung. Verwende den tatsächlichen Quellpfad. Temporäres Verzeichnis und `.local/updates` müssen physisch von der Quelle getrennt sein, auch bei Bind-Mounts. Halte `.local` und `.local/updates` privat und unter Kontrolle des Eigentümers.

Nach erfolgreicher Prüfung stellt der Befehl `.local/updates/modernization-run1` bereit. In `payload` stehen nur Dateien, die für diese Quelle hinzukommen oder ersetzt werden sollen. Bereits aktuelle Dateien und zuvor entfernte Setup-Dateien, die die Vorprüfung berücksichtigt, erfordern keinen Eingriff. Bei einer aktuellen Installation kann `payload` leer sein. Die daneben abgelegte `integration.json` bindet den Plan an das Quellverzeichnis, den geprüften Dateistand, das Originalarchiv und den erwarteten Dateibaum der Suite. Ein Ersatz verzeichnet die geprüfte Eingabe- und Zielprüfsumme. Eine Ergänzung hält fest, dass die Ausgangsdatei fehlt.

Beim Verifizieren wiederholt der Befehl die Dateiprüfung und vergleicht Protokoll und Dateipaket mit dem neu berechneten Ergebnis. Ein erneuter Aufruf zur Vorbereitung mit demselben Namen prüft und verwendet ein gleiches Ergebnis wieder. Wenn sich der Quellstand oder das Dateipaket geändert hat, bleibt das vorhandene Ergebnis erhalten. Verwende einen neuen Namen für einen neuen Plan. Ein hart beendeter Prozess kann ein verstecktes Verzeichnis mit dem Namensmuster `.fourcms-stage-*` hinterlassen. Prüfe vor dem Entfernen, ob der zugehörige Prozess beendet wurde.

Die Vorbereitung erzeugt ein privates Dateipaket. Die Quelle bleibt an ihrem Ort. Die produktive Aktivierung setzt separate verifizierte Sicherungen, Prüfungen von Datenbank und Konfiguration sowie Verfahren zur Wiederherstellung voraus. Halte die vorbereiteten Dateien außerhalb von Webroots und öffentlichen Alias-Pfaden.

## Dateisicherung vor der Aktivierung erstellen und prüfen

```sh
php dev/integrate.php /path/to/4images1.11.zip --checkpoint-existing /path/to/gallery modernization-run1
php dev/integrate.php /path/to/4images1.11.zip --verify-checkpoint /path/to/gallery modernization-run1
```

Verwende dieselbe Quelle und denselben Namen wie bei der Vorbereitung. Beide Aufrufe prüfen den Ausgangsstand und das vorbereitete Dateipaket erneut. Die Vorbereitung und das Erstellen der Sicherung verwenden dieselbe Updatesperre. Die Quelle muss während der gesamten Prüfung stabil bleiben.

Die Sicherung liegt neben dem vorbereiteten Paket unter `.local/updates/modernization-run1.checkpoint`. Im Verzeichnis `originals` liegen die Ausgangsdateien für jeden geplanten Ersatz. Das Protokoll bindet die Sicherung per SHA-256 an das Staging-Protokoll und erfasst je ersetzter Datei den Modus sowie die numerischen Kennungen für Eigentümer und Gruppe. Für eine Ergänzung erfasst es, dass die Ausgangsdatei fehlt. Bei einem Wiederholungsaufruf wird eine vorhandene Sicherung geprüft. Änderungen an Quelle, Dateipaket, Sicherung oder erfassten Metadaten der Ausgangsdateien verhindern die Wiederverwendung. Die vorhandene Sicherung bleibt erhalten. Das lokale Dateisystem muss die Synchronisierung von Dateien und Verzeichnissen unterstützen. Der Befehl synchronisiert Dateien und Verzeichniseinträge, bevor er die erfolgreiche Erstellung meldet.

Die Sicherung erfasst nur die verwalteten Dateien aus dem vorbereiteten Update. Halte sie gemeinsam mit dem Paket privat. Bewahre das getrennte Wiederherstellungspaar aus Datenbank und Medien sowie die Sicherungen von Konfiguration und Deployment auf. Der Prüfbefehl setzt den Stand vor dem Update voraus. Automatisierte Aktivierung und Wiederherstellung nach einer unterbrochenen Bereitstellung brauchen noch einen eigenen Ablauf.

## Ein unterbrochenes Dateiupdate prüfen

```sh
php dev/integrate.php /path/to/4images1.11.zip --inspect-recovery /path/to/gallery modernization-run1
```

Verwende das ursprüngliche Quellverzeichnis, dasselbe Archiv, denselben Suite-Dateibaum und den Namen des Staging-Pakets mit der dazugehörigen Sicherung. Der Installationsstand muss während der Prüfung stabil bleiben. Der Befehl überprüft beide Protokolle sowie die Prüfsummen der vorbereiteten und gesicherten Dateien. Wenn der rekonstruierte Ausgangsstand mit dem gespeicherten Stand übereinstimmt, prüft er auch die Vollständigkeit des Dateiplans.

Der JSON-Bericht nennt den Status jeder geplanten Datei. `before` bedeutet, dass die Datei dem geprüften Ausgangsstand entspricht oder eine geplante Ergänzung noch fehlt. `after` bedeutet, dass die Datei dem vorbereiteten Ziel entspricht. Bei Ersetzungen müssen auch Modus, Eigentümer und Gruppe mit der Sicherung übereinstimmen. `unexpected` erfasst etwa unbekannte Inhalte oder fehlende und unsichere Pfade. `metadata-conflict` bedeutet, dass die Bytes einer zu ersetzenden Datei übereinstimmen, aber Modus, Eigentümer oder Gruppe von der Sicherung abweichen. `otherInspectedFilesMatch` vergleicht den Rest des geprüften Dateistands sowie Vorhandensein und Typ der Konfigurationsdatei mit dem Stand vor dem Update.

Eine Mischung aus `before` und `after` ist ein bekannter unterbrochener Zustand. Unerwartete Zustände, Metadatenkonflikte oder Abweichungen im übrigen Prüfumfang führen zu einem JSON-Konfliktbericht und Rückgabestatus 1. Bei einem ungültigen oder unvollständigen Paketpaar erscheint eine Fehlermeldung vor der Berichtsausgabe. Die Prüfung ist lesend. Aktivierung und Wiederherstellung bleiben separate Schritte. Datenbank, Medien, zusätzliche Pfade und Konfigurationsinhalte liegen weiterhin außerhalb der Prüfung.
