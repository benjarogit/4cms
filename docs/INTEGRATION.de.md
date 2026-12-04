# Lokale Integration aus dem Originalarchiv

[English](INTEGRATION.md)

Verwende PHP ab 8.4 mit der ZIP-Erweiterung und das [geprüfte 4images-1.11-Archiv](UPSTREAM-BASELINE.de.md). Die Integration erzeugt einen frischen Dateibaum für die [Browser-Einrichtung](INSTALLATION.de.md). Sie braucht temporären Platz für Archivinhalt und Patchplan. Dabei verbindet sie sich mit keiner Datenbank. Die laufende Entwicklungsgalerie und ihre Medien bleiben erhalten.

Die Einrichtung beginnt mit dem geprüften Archiv. Die Integration entpackt sie in ein privates Verzeichnis, ersetzt oder ergänzt Dateien an den vorgesehenen Pfaden und stellt denselben Dateibaum als einzige Galerie bereit. Das Archiv und das 4cms-Paket bleiben außerhalb des Webroots.

Galerie bereits eingerichtet? [Dateiänderungen vorab prüfen und Wiederherstellung erproben](UPDATING.de.md).

## Neue Galerie im Browser vorbereiten

Dieser Weg setzt voraus, dass du das Webverzeichnis umstellen kannst. Bei einer vorhandenen Galerie wähle stattdessen **Bestehende Galerie prüfen** und folge der [Aktualisierungsanleitung](UPDATING.de.md). Sichere vor einem Wechsel Dateien, Medien und Datenbank und prüfe die Wiederherstellung.

Bei einer Neuinstallation und beim Vergleich mit einer bestehenden Galerie prüft der Assistent vor dem Upload, ob das Original-ZIP von 4images 1.11 in die PHP-Grenzen passt. Ist der Upload deaktiviert oder das Limit eindeutig zu klein, entfällt das Uploadformular. Der unterstrichene Link zum Archiv auf dem Server behält Sprache und Installationsweg bei. Bei knappem Platz für Formularfelder oder unbekannten Grenzen bleibt der Upload mit einem kontrastreicheren Hinweis verfügbar. Der Webserver kann die Anfrage zusätzlich begrenzen.

1. Entpacke das Paket außerhalb öffentlicher Verzeichnisse. Belasse den Code schreibgeschützt. Lege `.local` mit Modus `0700` für das eigene PHP-Konto an. Aktiviere PHP-Sitzungen und ZIP. Für Uploads aktiviere `file_uploads` und erlaube mindestens `2M` pro Datei und `4M` pro POST.
2. Erzeuge mit `openssl rand -hex 32` einen Schlüssel. Speichere die 64 Hexzeichen außerhalb beider Webverzeichnisse und des Integrationsziels in einer privaten Datei. PHP braucht Lesezugriff mit Modus `0600` oder eigener Gruppe und `0640`. Setze **FOURCMS_SETUP_KEY_FILE** für beide Schritte auf den absoluten Dateipfad.
3. Gib vorübergehend ausschließlich `dev/browser` über HTTPS frei. Halte Paket und private Verzeichnisse auch über andere Hosts und Aliase geschlossen. Öffne `/index.php` und wähle **Neue Galerie**. Lade das unveränderte ZIP hoch, lege es privat unter `.local/4images1.11.zip` ab oder hole den festgelegten offiziellen GitHub-Stand über PHP-cURL. Beliebige URLs werden nicht unterstützt. Gib den Schlüssel ein und bestätige den Sicherungshinweis.
4. Prüfe das Ergebnis in `.local/integrations/browser/integration.json`. Kontrolliere nach einem Timeout zuerst das Ziel. HTTP 409 bedeutet, dass es belegt ist. Der Assistent prüft und ersetzt dort nichts. Kläre, ob die Galerie schon eingerichtet ist. Im unveränderten Ausgangszustand kannst du als dasselbe Konto `php dev/integrate.php /pfad/zu/4images1.11.zip --verify browser` ausführen. Bei GitHub ersetzt du den ZIP-Pfad durch `--from-github`. Bewahre unklare Ergebnisse zur Prüfung auf.
5. Schalte den temporären Zugang ab. Gib ausschließlich `.local/integrations/browser/site` frei oder binde dieses Verzeichnis separat ein. Halte die Elternverzeichnisse privat. Prüfe den Zugriff auf statische Dateien und die Rechte laut [Installationsanleitung](INSTALLATION.de.md). Öffne `/install.php` mit demselben Schlüssel für Datenbank und Administratorkonto. Entferne anschließend den Schlüssel.

## Dateien über die Kommandozeile vorbereiten

```sh
php dev/integrate.php /path/to/4images1.11.zip --plan
php dev/integrate.php /path/to/4images1.11.zip --apply example-run1
php dev/integrate.php /path/to/4images1.11.zip --verify example-run1
```

Die CLI kann den separat bezogenen, fest vorgegebenen GitHub-Stand von 4images 1.11 auch selbst abrufen. Dafür braucht PHP zusätzlich zur ZIP-Erweiterung cURL.

```sh
php dev/integrate.php --from-github --apply github-run1
php dev/integrate.php --from-github --verify github-run1
```

Der Abruf verwendet das offizielle Repository mit einem festgelegten Commit. 4cms prüft den vollständigen Datei- und Verzeichnisbestand vor dem Entpacken gegen die verifizierte Anbieter-ZIP. Die lokale ZIP bleibt der Weg ohne Internetzugriff. Verwende zum Prüfen oder Wiederholen eines benannten Laufs dieselbe Bezugsart, damit die aufgezeichnete Herkunft übereinstimmt. Lege lokale Archive außerhalb des öffentlichen Webroots ab. Die GitHub-Option gilt für `--plan`, `--apply` und `--verify` der Neuinstallation. Befehle für bestehende Galerien verwenden die lokale Original-ZIP. [4images-Release v1.11.0](https://github.com/4images/4images/releases/tag/v1.11.0)

- **Planen.** Der Befehl prüft die Original-ZIP und die Ausgangsdateien aller Patches, berechnet Dateiprüfsummen und gibt das erwartete Ergebnis als JSON aus. Er verwendet ein privates temporäres Verzeichnis und räumt es am Ende des Laufs auf. Der Planungsmodus legt keine Projektdateien an.
- **Integrieren.** Der Befehl wendet den Plan in einem privaten Vorbereitungsverzeichnis auf demselben Dateisystem wie die Ausgabe an und prüft das Ergebnis. Nach erfolgreicher Prüfung stellt er `.local/integrations/example-run1` bereit. Der ausführbare Dateibaum liegt im Unterverzeichnis `site`. Daneben dokumentiert `integration.json` den SHA-256-Wert des Archivs, die geplanten Änderungen und den resultierenden Dateibestand. Halte das übergeordnete Verzeichnis unter Kontrolle des Eigentümers und ändere es während eines Laufs ausschließlich über die Integrationsbefehle. Die Aufrufe verwenden eine gemeinsame Sperre für Vorbereitung und Bereitstellung.
- **Prüfen.** Der Befehl berechnet den Bestand aus der geprüften ZIP und der aktuellen Suite erneut und vergleicht die vorhandene Ausgabe. Eine erneute Integration prüft und verwendet ein gleiches Ergebnis wieder. Ein abweichendes vorhandenes Ziel bleibt erhalten. Verwende für andere Eingaben einen neuen Ausgabenamen. Sobald die Browser-Einrichtung eine `config.php` schreibt oder die Galerie Benutzerdaten ablegt, weicht die Ausgabe erwartungsgemäß vom frischen Dateibestand ab.

Namen haben 1–63 Zeichen. Sie verwenden kleingeschriebene ASCII-Buchstaben, Ziffern, Unterstriche und Bindestriche und beginnen mit einem Buchstaben oder einer Ziffer. Für `.local` und `.local/integrations` benötigt ausschließlich der Eigentümer Zugriff. Nach einem behandelten Fehler räumt der Befehl das aktuelle Vorbereitungsverzeichnis auf. Ein hart beendeter Prozess kann ein verstecktes Verzeichnis mit dem Namensmuster `.fourcms-integrate-*` hinterlassen. Prüfe vor dem Entfernen, ob der zugehörige Prozess beendet wurde.

Stelle für eine Neuinstallation nur `site` in einer isolierten Zielumgebung für den Webserver bereit, etwa über einen eigenen Bind-Mount. Die privaten Elternverzeichnisse und das Integrationsprotokoll bleiben außerhalb des Webroots. Ein PHP-Prozess mit separatem Konto benötigt Zugriff über die Zielumgebung. Folge danach der Installationsanleitung. Der Befehl deckt die frische Dateiintegration aus dem Originalarchiv ab. Für die Modernisierung einer laufenden Galerie, die Migration einer vorhandenen Datenbank, die Aktualisierung einer eingerichteten Instanz und die Paketierung gelten eigene Anforderungen.

## Eigene Vorlagen bei Updates erhalten

1. Sichere die Ausgangsdatei und verwalte eigene Änderungen außerhalb des Webverzeichnisses in der Versionsverwaltung. Die Bestätigung erstellt keine Sicherung. Der Vergleich zeigt den Quelltext. Prüfe die Darstellung separat in der Galerie.
2. Das ACP verarbeitet UTF-8 bis 2 MiB mit einheitlichen Zeilenenden. Browser-Zeilenumbrüche und Multipart-Daten können ein POST-Limit über 4 MiB erfordern. Bearbeite andere Formate lokal. Hebe bestehenden Schreibschutz dafür nicht auf. Speichern erfordert eine beschreibbare Datei samt Verzeichnis und deaktivierte PHP-Ausführung in Vorlagen. Geschützte Lizenzhinweise bleiben schreibgeschützt.
3. Stimme externe Änderungen ab. Beim Ersetzen bleiben Eigentümer, Gruppe und normale Dateirechte erhalten. Externe Programme können die freiwillige Sperre ignorieren. Pflege Dateien mit ACLs oder erweiterten Attributen außerhalb des ACP.
4. Vergleiche vor dem Update Ausgangsversion, eigene Anpassungen und neue Fassung. Lokale Änderungen an verwalteten Dateien können die Vorprüfung stoppen. Führe die Änderungen in einer Testumgebung zusammen und behalte die Prüfsummenkontrolle bei. Prüfe betroffene Seiten, Medien und Sprachen vor der Aktivierung. Halte eine geprüfte Sicherung einschließlich eigener Dateien zur Wiederherstellung bereit.

## Entwicklungswerkzeuge für bestehende Galerien

Die folgenden Werkzeuge liefern lokale Dateiprüfung, Vorbereitung und Wiederherstellung für eine vorhandene 4images-1.11-Galerie. Der Neuaufbau wurde mit synthetischen Daten erprobt. Prüfe Sicherungen, tatsächliche Konfiguration und Daten für jede Installation separat.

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

Die Sicherung erfasst nur die verwalteten Dateien aus dem vorbereiteten Update. Halte sie gemeinsam mit dem Paket privat. Bewahre das getrennte Wiederherstellungspaar aus Datenbank und Medien sowie die Sicherungen von Konfiguration und Deployment auf. Der Prüfbefehl setzt den Stand vor dem Update voraus. Eine neu erstellte Sicherung erfasst für Ergänzungen den Modus `0644` sowie Eigentümer und Gruppe des Ziel-Elternverzeichnisses als numerische Kennungen.

## Ein unterbrochenes Dateiupdate prüfen

```sh
php dev/integrate.php /path/to/4images1.11.zip --inspect-recovery /path/to/gallery modernization-run1
```

Verwende das ursprüngliche Quellverzeichnis, dasselbe Archiv, denselben Suite-Dateibaum und den Namen des Staging-Pakets mit der dazugehörigen Sicherung. Der Installationsstand muss während der Prüfung stabil bleiben. Der Befehl überprüft beide Protokolle sowie die Prüfsummen der vorbereiteten und gesicherten Dateien. Wenn der rekonstruierte Ausgangsstand mit dem gespeicherten Stand übereinstimmt, prüft er auch die Vollständigkeit des Dateiplans.

Der JSON-Bericht nennt den Status jeder geplanten Datei. `before` bedeutet, dass die Datei dem geprüften Ausgangsstand entspricht oder eine geplante Ergänzung noch fehlt. `after` bedeutet, dass die Datei dem vorbereiteten Ziel und gegebenenfalls dem erfassten Modus, Eigentümer und der Gruppe entspricht. `unexpected` erfasst etwa unbekannte Inhalte oder fehlende und unsichere Pfade. `metadata-conflict` bedeutet, dass die Bytes übereinstimmen, aber erfasste Metadaten von der Sicherung abweichen. `otherInspectedFilesMatch` vergleicht den Rest des geprüften Dateistands sowie Vorhandensein und Typ der Konfigurationsdatei mit dem Stand vor dem Update.

Eine Mischung aus `before` und `after` ist ein bekannter unterbrochener Zustand. Unerwartete Zustände, Metadatenkonflikte oder Abweichungen im übrigen Prüfumfang führen zu einem JSON-Konfliktbericht und Rückgabestatus 1. Bei einem ungültigen oder unvollständigen Paketpaar erscheint eine Fehlermeldung vor der Berichtsausgabe. Die Prüfung ist lesend. Aktivierung und Wiederherstellung bleiben separate Schritte. Datenbank, Medien, zusätzliche Pfade und Konfigurationsinhalte liegen weiterhin außerhalb der Prüfung.

## Verwaltete Dateien aktivieren oder zurückrollen

```sh
php dev/integrate.php /path/to/4images1.11.zip --activate-existing /path/to/gallery modernization-run1
php dev/integrate.php /path/to/4images1.11.zip --rollback-existing /path/to/gallery modernization-run1
```

Stoppe während des Wartungsfensters Anfragen und andere Schreibzugriffe einschließlich weiterer Deployments. Die Mounts müssen stabil bleiben. Bewahre geprüfte Sicherungen von Datenbank, Medien, Konfiguration und Deployment auf. Verwende für den gesamten Vorgang denselben Suite-Checkout, dieselbe Galerie und dasselbe Paketpaar. Das private Artefaktverzeichnis muss außerhalb von Webroots und öffentlichen Alias-Pfaden liegen. Zielverzeichnisse mit ausstehenden Schreibvorgängen und das Artefaktverzeichnis müssen auf demselben schreibbaren Linux-Mount liegen. Der Befehl überprüft das mit einer Hardlink-Probe.

Die Aktivierung spielt die geprüften Zieldateien ein. Der Rücklauf stellt die gesicherten Ausgangsdateien wieder her und entfernt Ergänzungen nur bei passenden Zielbytes und Metadaten. Bei Ersetzungen bleiben Unix-Modus sowie die numerischen Kennungen für Eigentümer und Gruppe erhalten. Der Befehl erzeugt neue Inodes. Deployments, die dateispezifische POSIX-ACLs, erweiterte Attribute oder Hardlink-Beziehungen benötigen, brauchen ein eigenes Verfahren für den Dateiaustausch. Ältere Sicherungen ohne Metadaten für Ergänzungen lassen sich weiterhin prüfen. Enthält der Plan Ergänzungen, benötigen beide Schreibbefehle eine Sicherung der aktuellen CLI. Bereite die Quelle im Ausgangsstand unter einem neuen Namen vor, um sie zu erstellen.

Beide Befehle halten eine exklusive Sperre auf dem Artefaktverzeichnis, prüfen Suite und Quelle unter dieser Sperre, verifizieren das Ergebnis und melden die Zahl geänderter Dateien. Sie veröffentlichen jede Datei atomar. Eine Unterbrechung kann eine Mischung aus Ausgangs- und Zielversionen hinterlassen. Prüfe diesen Stand und wiederhole danach die Aktivierung oder starte den Rücklauf. Konflikte bei der Vorprüfung stoppen den Befehl vor Änderungen an verwalteten Dateien. Ein späterer Schreibfehler kann einen teilweise aktualisierten Stand hinterlassen. Ein hart beendeter Prozess kann leere Testdateien mit dem Muster `.fourcms-mount-*` in einem geprüften Verzeichnis oder private Dateien mit dem Muster `.fourcms-live-*` im Artefaktverzeichnis hinterlassen. Prüfe vor dem Entfernen, ob der Prozess beendet wurde. Die Befehle decken den Dateiaustausch ab. Datenbankarbeiten und Funktionstests der laufenden Galerie erfolgen getrennt.
