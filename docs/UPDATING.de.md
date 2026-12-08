# Update einer installierten Galerie erproben

> **Historischer Stand.** Seit 7. Dezember 2026 richtet sich 4cms ausschließlich an Neuinstallationen. Bestandsdaten werden nicht übernommen, Abwärtskompatibilität und Datenbank-Migration sind nicht Teil des Auftrags. Dieser Abschnitt bleibt nur als Nachweis früherer Prüfungen stehen und wird in einem eigenen Aufräumschritt entfernt. [Scope-Entscheidung](HANDOFF.de.md#scope-entscheidung--7-dezember-2026)

[English](UPDATING.md) · [Integrationsbefehle](INTEGRATION.de.md) · [Änderungen](../CHANGELOG.de.md)

**Entwicklungsstand.** Verwende eine isolierte Testinstallation. Die Werkzeuge bearbeiten verwaltete Dateien. Produktive Updates, das automatische Zusammenführen eigener Anpassungen und die Datenbankumstellung beliebig modifizierter Galerien sind noch nicht unterstützt.

Für eine neue Galerie folgst du der [Neuinstallation](INTEGRATION.de.md) und führst die Einrichtung einmal aus. Bei installiertem 4images 1.11 oder 4cms bleibt die Konfiguration erhalten. Führe die Neueinrichtung niemals gegen die bestehende Datenbank aus. Beide Wege benötigen die Originalanwendung. Bei einer bestehenden Galerie erzeugt das Werkzeug aus der [geprüften lokalen ZIP von 1.11](UPSTREAM-BASELINE.de.md) privat den erwarteten Dateistand. Nur Ergänzungen und Ersetzungen gelangen ins Update. Die Galerie benötigt keine zweite laufende Installation.

## 1. Wiederherstellung absichern

Notiere installierten Stand, PHP-Version, aktive Vorlagen und Erweiterungen. Stoppe Schreibzugriffe für eine zusammengehörige Sicherung von Datenbank, Originalmedien, Vorschaubildern, ausstehenden Uploads, Konfiguration, Code und Betriebsumgebung. Verwahre sie geschützt. Stelle sie isoliert wieder her und prüfe Anmeldung, Unterkategorien, geschützte Bilder und Downloads. Trenne Mailversand und geplante Aufgaben vom Produktivbetrieb. Brich ab, wenn die Wiederherstellung scheitert.

Bewahre das genaue Originalarchiv und bei bestehendem 4cms das frühere Paket samt Prüfsumme auf. Dokumentiere entfernte Einrichtungsdateien und sichere eigene Änderungen separat. Erprobe die Wiederherstellung in leerer Umgebung ohne Zugriff auf die bisherige Galerie oder das Updateverzeichnis. Richte Datenbankkonten und Rechte wieder ein, stelle zusammengehörige SQL- und Medienbestände wieder her und prüfe vor dem ersten Aufruf Konfiguration, Dateibestand und Rechte. Prüfe Eigentümer, ACLs, externe Speicher und Diensteinstellungen separat.

Die Dateirücknahme lässt Datenbankänderungen bestehen. Beispielsweise kann eine Anmeldung nach der Aktivierung das gespeicherte Passwortformat ändern. Nach der Rückkehr zum alten Code kann dann die Anmeldung scheitern. Erprobe die Wiederherstellung der passenden Datenbank, bevor du Schreibzugriffe freigibst. Gab es bereits neue Schreibzugriffe, sichere neuere Uploads und Datensätze und plane ihren Abgleich vor dem Einspielen einer älteren Sicherung.

## 2. Änderungen vorab ansehen

### Optionaler Dateivergleich im Browser

Der temporäre Assistent zeigt dieselben Pfade und Anzahlen wie `--plan-existing`. Du kannst direkt die Kommandozeile verwenden, falls du den Webserver nicht entsprechend konfigurieren kannst.

1. Verwende eine isolierte, ruhende Wiederherstellung. Erlaube dem PHP-Konto dort ausschließlich Lesezugriff. Halte das Paket, temporäre Dateien, Upload-Verzeichnis, PHP-Sitzungen, Protokolle und Schlüssel außerhalb der Galerie und öffentlicher Verzeichnisse.
2. Richte HTTPS, PHP ab 8.4, ZIP, Sitzungen und den privaten Einrichtungsschlüssel wie in der [Integrationsanleitung](INTEGRATION.de.md) ein. Gib vorübergehend nur `dev/browser` als Webverzeichnis frei. Stelle das Webverzeichnis für diese Prüfung niemals auf die Kopie um.
3. Setze **FOURCMS_EXISTING_SITE** in der Prozessumgebung von PHP auf den absoluten Pfad der Kopie ohne symbolische Links. Beispiel für einen eigenen PHP-FPM-Pool ist `env[FOURCMS_EXISTING_SITE] = /srv/testgalerie`. Lade die Pool-Konfiguration neu. Ein Formularfeld oder URL-Parameter kann das Ziel nicht festlegen.
4. Wähle **Bestehende Galerie prüfen**. Lade das unveränderte Original-ZIP hoch oder lege es privat unter `.local/4images1.11.zip` ab. Gib den Einrichtungsschlüssel ein und bestätige die geprüfte Sicherung. Wähle **Dateien vergleichen**. Der Assistent rekonstruiert den Referenzstand temporär. Er führt die Konfiguration der Galerie nicht aus und legt weder ein Update noch einen Sicherungspunkt an.
5. Kläre alle aufgeführten Konflikte. Auch bei null geplanten Änderungen bleiben Konfigurationswerte, Datenbank, Medien und zusätzliche Dateien separat zu prüfen. Schließe den temporären Zugang und entferne dessen Umgebungsvariablen nach der Prüfung. Verwende für die weiteren Schritte den folgenden CLI-Bericht mit Prüfsummen. Führe keine Neuinstallation aus.

### Vergleich auf der Kommandozeile vor der Bereitstellung

Starte im neuen 4cms-Paket mit PHP ab 8.4 und ZIP-Unterstützung. Ersetze die Beispielpfade durch die tatsächlichen Pfade. Halte Paket, Archiv und temporären Speicher außerhalb der Galerie und öffentlicher Aliase. Die wiederhergestellte Galerie muss während der Prüfung unverändert bleiben.

```sh
php dev/integrate.php /privat/4images1.11.zip --plan-existing /srv/testgalerie
```

Der Befehl braucht vorübergehend Platz für den Referenzstand. Er legt kein Updateverzeichnis an. Prüfe Rückgabewert und vollständigen JSON-Bericht gemeinsam.

- **0** bedeutet, dass kein geprüfter Pfad blockiert. Prüfe die Anzahl der Ergänzungen und Ersetzungen. Stehen beide auf null, ist keine Änderung an verwalteten Dateien vorgesehen.
- **1** bedeutet Abbruch. Ein vollständiger Bericht benennt blockierende Pfade. Andere aufgeführte Änderungen sind vorläufig. Bei Archiv-, Dateisystem- oder Ausgabefehlern kann ein verwertbarer Bericht fehlen. Prüfe die Fehlerausgabe und wiederhole den Lauf nach der Korrektur.
- **2** weist auf fehlerhafte Argumente hin.

Jede geplante Änderung enthält die Aktion und SHA-256-Prüfsummen. Bei Ergänzungen ist der Ausgangswert `null`. Konfigurationsinhalte, nicht erfasste Dateien, Datenbank und Medien liegen außerhalb der Prüfung. Die Ausnahmen stehen unter `notInspected`. Datenbankkompatibilität, freier Speicher und Rechte für die Aktivierung sind damit noch offen. Mit `--inspect-existing` erhältst du die vollständige Liste der geprüften Pfade.

## 3. Abweichungen klären

- Fehlt `config.php` oder ist die Datei unzugänglich, prüfe das gewählte Verzeichnis und die Wiederherstellung. Erzeuge keine Scheinkonfiguration, um die Prüfung zu bestehen.
- Prüfe bei `missing`, `unsafe`, `unavailable` oder `invalid-parent` die wiederhergestellte Datei, das Verzeichnis und die Rechte. Vergleiche vor Reparaturen die Sicherung.
- Sichere bei `modified` die lokale Datei. Vergleiche sie mit dem früheren Ausgangsstand und der neuen Fassung. Eine eigene Änderung an `templates/default_960px/details.html` kann beispielsweise ein Update blockieren, das auch das Galerie-Stylesheet ersetzt. Erprobe den Ablauf isoliert mit dem erkannten Ausgangsstand und übertrage die Anpassung separat. Dokumentiere sie für spätere Updates. Solange Konflikte offen sind, bleibt die Umstellung ausgesetzt.

Wiederhole die Vorschau. Trage unbekannte Prüfsummen niemals nur deshalb als zulässig ein, um einen Konflikt zu umgehen.

## 4. Aktivierung und Rücknahme erproben

Die [Integrationsanleitung](INTEGRATION.de.md) enthält die genauen Befehle und Dateisystemvoraussetzungen. Unterbinde während der Änderungen Anfragen und andere Schreibzugriffe.

1. Bereite das Update unter einem neuen Namen vor und verifiziere es. Vergleiche die Änderungen im Beleg mit der Vorschau. Die Vorbereitung wiederholt die Prüfung und kontrolliert den privaten Ablageort. Hat sich die Quelle geändert, prüfe den Plan erneut.
2. Erstelle und verifiziere die Dateisicherung des Werkzeugs. Behalte CLI-Version, Archiv, Galeriepfad und beide zusammengehörigen Verzeichnisse bei. Diese Sicherung umfasst nur die verwalteten Änderungen.
3. Aktiviere isoliert. Prüfe den Wiederherstellungsstatus. Warte mit eigenen Anpassungen bis nach der Rücknahmeprobe. Teste Galerie und ACP, Gast- und Mitgliederrechte, Uploads, Kommentare, Darstellung und eigene Vorlagen. Dokumentiere separate Daten- oder Konfigurationsarbeiten.
4. Erprobe die Rücknahme am unveränderten Ergebnis der Aktivierung. Prüfe den Ausgangsstand, aktiviere erneut und teste dann die zusammengeführten Anpassungen. Prüfe nach einer Unterbrechung zuerst den Wiederherstellungsstatus. Bei einer erkannten Mischung aus Ausgangs- und Zielstand kannst du fortsetzen oder zurückrollen. Stoppe bei unbekannten Inhalten oder Metadaten. Auch nachträgliche Anpassungen können die Rücknahme blockieren. Stelle bei Bedarf die vollständige zusammengehörige Sicherung wieder her.

Bewahre Prüfergebnisse und Sicherung auf. Eine erfolgreiche Dateiprobe allein reicht für den Produktivbetrieb nicht aus.

## Zentrale Medien-Tags

Neuinstallationen legen das Tag-Schema während der Einrichtung an. Um die Übernahme für eine bestehende 4cms-Entwicklungsdatenbank zu erproben, stoppe Schreibzugriffe und stelle eine geprüfte Datenbanksicherung in einer separaten privaten Datenbank wieder her. Die wiederhergestellte Datenbank muss das 4cms-Unicode-Schema verwenden. Für den geprüften utf8mb3-Ausgangsstand enthält der Entwicklungsquellbaum Migration 001 in `dev/migrations/001-utf8mb4.php` und ihre Probe in `dev/migration_smoke.py`. Führe Migration 001 auf einer separaten Zieldatenbank aus und richte die Konfiguration für Migration 002 auf diese Datenbank.

```sh
php dev/migrations/002-tags.php --check /privat/test/config.php
php dev/migrations/002-tags.php --apply /privat/test/config.php
```

Die Migration legt Zuordnungstabellen, Fremdschlüssel und Trigger an und stellt die betroffenen Medien- und Suchindextabellen auf InnoDB um. Das Datenbankkonto braucht Rechte zum Anlegen und Ändern der Tabellen sowie zum Anlegen von Triggern. Die lesende Vorprüfung prüft das Ausgangsschema. Nach einer Unterbrechung prüfe den Stand und wiederhole denselben Befehl. Das Datenbankjournal erfasst abgeschlossene Stapel. Prüfe die Zuordnungen in Bibliothek und Freigabe und erprobe eine vollständige Wiederherstellung einschließlich Triggern. Der Dateisicherungspunkt sichert die Suite-Dateien. Bewahre die passende Datenbanksicherung für die Rücknahme von Schemaänderungen auf.

Ein vollständiges ACP-Archiv enthält den Tag-Katalog und beide Zuordnungstabellen. Eine vollständige Wiederherstellung erhält Tag-IDs, Zuordnungsreihenfolge und archivierte ID-Zähler. Bei einer Teilwiederherstellung einer Medientabelle baut 4cms deren Zuordnungen neu auf. Kann eine Teilsicherung einen archivierten ID-Zähler nicht erhalten oder enthält sie zusätzlich nicht transaktionale Tabellen, stelle den kompletten Medien- und Tag-Verbund gemeinsam wieder her.

Bestehende Installationen mit zentralen Tags können die aktualisierte Migration 002 erneut ausführen, um Synonyme zu aktivieren. Sie ergänzt im Katalog einen optionalen Verweis auf den Haupttag. Vorhandene Tag-IDs und Zuordnungen bleiben erhalten. Bei einer vollständigen Wiederherstellung im ACP bleiben Sicherungen aus der Zeit vor den Synonymen verwendbar. Ihre Tags starten ohne Synonymbeziehung. Bewahre für die Rücknahme zusammengehörige Dateisicherung und Datenbanksicherung auf.

## Such- und Teilen-Metadaten für Pages

Die Neuinstallation enthält die fünf Page-Metadatenspalten bereits. Sichere bei einer bestehenden Installation die Datenbank, stoppe Schreibzugriffe der Anwendung und führe die [Migration](../dev/migrations/004-pages-meta.php) mit `--check` und danach mit `--apply` aus. Das zweite Argument ist der private Pfad zur aktuellen Konfiguration; führe den Befehl aus der entpackten Suite außerhalb des Webroots mit PHP CLI und MySQLi aus.

```sh
php dev/migrations/004-pages-meta.php --check /privat/aktuell/config.php
php dev/migrations/004-pages-meta.php --apply /privat/aktuell/config.php
```

Die Migration ergänzt nur fehlende Spalten `page_meta_title_en`, `page_meta_description_en`, `page_meta_title_de`, `page_meta_description_de` und `page_social_image` mit leeren Standardwerten; bestehende Page-Zeilen und Inhalte bleiben erhalten. Sie lässt sich fortsetzen, wenn zunächst nur einige Spalten angelegt wurden. Öffne nach dem Dateiupdate eine Seite im ACP, fülle die optionalen Such- und Teilen-Felder, speichere, öffne sie erneut und prüfe im Quelltext der öffentlichen Seite Beschreibung, kanonische Adresse sowie Open-Graph- und Twitter-Daten. Für die Rückkehr dienen die zusammengehörigen Datei- und Datenbanksicherungen vom Stand vor dem Update.

## Bildnachweise aktivieren

Die Neuinstallation enthält die beiden Nachweisspalten bereits. Sichere bei einer bestehenden Installation die Datenbank, stoppe Schreibzugriffe der Anwendung und führe die [Migration](../dev/migrations/003-image-credit.php) mit `--check` und danach mit `--apply` aus. Das zweite Argument ist jeweils der private Pfad zur aktuellen Konfiguration. Führe den Befehl aus der entpackten Suite außerhalb des Webroots mit PHP CLI und MySQLi aus. Falls zunächst nur eine Spalte angelegt wurde, lässt sich die Migration fortsetzen. Bestehende Einträge starten ohne Bestätigung und können im ACP-Bildeditor geprüft werden. Übernimm die geänderten Dateien mit dem üblichen Update-Plan und prüfe die Detailansicht. Für die Rückkehr dienen die zusammengehörigen Datei- und Datenbanksicherungen vom Stand vor dem Update.
