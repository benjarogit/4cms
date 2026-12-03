# 4cms-Changelog

[English](CHANGELOG.md) · [Projektstatus](docs/PROJECT-STATUS.de.md) · [Voraussetzungen für die Veröffentlichung](docs/ARCHITECTURE.de.md#distribution-und-abhängigkeiten)

Dieses Changelog dokumentiert die Änderungen der 4cms-Suite für separat bezogenes 4images 1.11. Jeder Eintrag beschreibt die Änderung, ihren Grund und die zum jeweiligen Zeitpunkt verfügbaren Prüfnachweise. Die Commits identifizieren die Umsetzung. Versionsnummer und Veröffentlichungsdatum werden bei der Release-Freigabe vergeben.

## Unveröffentlicht

Die aktuelle Entwicklungsbasis und ihre Prüfnachweise stehen unten. Für ein öffentliches Paket sind die Vertriebsrechte zu klären, der Dateiumfang freizugeben und das Release zu prüfen.

### Responsive Einstellungen in der Verwaltung

2026-12-03 · `609e7ef`

- Die Einstellungstabelle wurde durch sieben direkt anwählbare Tabler-Bereiche ersetzt. Alle 62 bisherigen Felder sind verfügbar. Zusammengehörige Angaben stehen beieinander, jeder Bereich lässt sich einzeln speichern und Fehlermeldungen verlinken auf die betreffenden Felder. Das Layout passt sich schmalen Bildschirmen an und verwendet das vorhandene helle und dunkle Design.
- Änderungen verlangen POST und einen geprüften Sitzungsnachweis. Änderbar sind die Felder des bisherigen Standardformulars. Vor dem Schreiben werden die Feldnamen sowie neue und geänderte Werte geprüft, einschließlich Sortierwerten, Zahlengrenzen, SMTP-Host ohne expliziten Port und installierten Sprach- und Template-Paketen. Neue Konverterpfade müssen absolut sein und dürfen keine Shell-Sonderzeichen enthalten. Neue Kategorie-Trennzeichen verwenden Text oder Entitäten. Neu gewählte Templates brauchen die nichtleere Startseite und die benötigten Teilvorlagen. Bestehende Plugin-Einstellungen bleiben erhalten. Bei der Standardsortierung der Kategorien bleibt der Name als zweiter Sortierschlüssel erhalten.
- SMTP-Passwörter stehen nicht im Formularquelltext. Ein leeres Feld behält den gespeicherten Wert bei. Beim Ersetzen bleiben eingegebene Leerzeichen und Satzzeichen erhalten. Das Löschen erfolgt über eine eigene Option.
- Native Abschnittsformulare erkennen, wenn sich der betreffende Bereich seit dem Öffnen geändert hat. Vor dem erneuten Speichern sind die aktuellen Werte zu prüfen. Kompatible Anfragen ohne Abschnitt können weiterhin geprüfte Teiländerungen ohne Abschnittsrevision senden. Die gespeicherte Standardsprache bleibt von einer vorübergehend gewählten Oberflächensprache getrennt.
- Der Schreibweg überprüft die gespeicherten Werte. InnoDB verwendet eine Transaktion. Bei MyISAM wird eine Schreibsperre gesetzt, das Ergebnis geprüft und bei einem Fehler die Wiederherstellung der betroffenen Werte versucht. Das MyISAM-Datenbankkonto benötigt das Recht `LOCK TABLES`. Bei unklarem Ausgang sind die gespeicherten Werte vor einem neuen Versuch zu prüfen.
- Die mitgelieferten Galerie-Kopfvorlagen geben den gespeicherten Seitennamen sicher in HTML, Attributen und JavaScript aus. Apostrophe, Anführungszeichen und Backslashes bleiben beim Speichern und Anzeigen erhalten.
- Isolierte HTTP-Tests prüften die vorhandenen Felder, Abschnittsspeicherung, abgewiesene Eingaben, Passwörter, Revisionskonflikte, Sprachwechsel und Schreibfehler unter PHP 8.4.28, 8.5.13 und 8.6.0. PHP 8.5.13 wurde zusätzlich mit einer älteren MyISAM-Einstellungstabelle und separatem schreibgeschütztem Webverzeichnis geprüft. Chromium prüfte Bereichsnavigation, Tastatur-Sprunglink und Darstellung bei 1440, 390 und 320 px. Der lokale Patch funktioniert auf der ursprünglichen Version und auf der bereits gepatchten Einstellungsroute. Die Kategorieseiten, der gemeinsame Design-Durchgang und die vollständige Barrierefreiheitsprüfung stehen noch aus.

### Bildfreischaltung und Bearbeitung ausstehender Bilder

2026-12-03 · `dbe2c11`

- Warteschlange und Bearbeitung verwenden responsive Tabler-Formulare. Die Liste bietet weiterhin Kategoriefilter, Sortierung, Seitengröße und die Entscheidungen Zurückstellen, Freigeben und Ablehnen. Sie behält Filter beim Blättern und Absenden bei, verarbeitet bis zu 100 Entscheidungen pro Stapel und kennzeichnet fehlende Dateien und leere Trefferlisten. Die Bearbeitung erhält Dateiaustausch, Austauschen und Entfernen von Vorschaubildern, externe Referenzen, Titel, Beschreibung, Schlagwörter, Kategorie, Besitzer, Datum, Download-URL und konfigurierte Zusatzfelder.
- Eingebettete Vorschauen verwenden nur lokale Rasterdateien mit erkanntem Bildformat. Externe Referenzen lassen sich gezielt öffnen. Liste und Formular rufen sie im Hintergrund nicht ab.
- Beide Schreibwege verlangen POST und einen geprüften Sitzungsnachweis. Warteschlange und Bearbeitung nutzen dieselbe Datenbanksperre. Ausstehende Datensätze und ursprüngliche Dateinamen kommen aus der Datenbank. Formularwerte werden erfasst, bevor der Legacy-Bootstrap SQL-Maskierungen ergänzt. Vorbereitete Updates erhalten Anführungszeichen und Backslashes auch beim erneuten Speichern.
- Beim Freigeben werden neue Kopien bereitgestellt und der neue Datensatz wird geprüft, bevor der ausstehende Eintrag und seine ungeteilten Quelldateien entfernt werden. Beim Ablehnen wird erst der Eintrag entfernt, dann werden Dateien bereinigt. Die Bearbeitung speichert neue Referenzen vor der Bereinigung alter Dateien. Ausgetauschte Uploads werden anhand des tatsächlichen MIME-Typs geprüft. Nach einem bestätigten Schreibfehler werden neue Dateien ohne verbleibende Referenzen entfernt. Ist der Zustand ungewiss, stoppt der Stapel und fordert einen Abgleich von Datenbank und Dateien. Suchindexfehler werden getrennt von der Freigabe gemeldet.
- In diesem Ablauf werden ausstehende und veröffentlichte Dateien vor dem Überschreiben geschützt. Im Suffix-Modus wird ein unbenutzter Name gewählt. Die anderen Modi melden eine Kollision und lassen das Bild in der Warteschlange. Die bisherigen MyISAM-Tabellen erfordern bei einem abrupten Abbruch zwischen Dateisystem- und Datenbankoperationen weiterhin einen Abgleich.
- Isolierte HTTP-Tests prüften leere und befüllte Datenbestände, Metadaten und Vorschaubildaustausch, Freigabe und Ablehnung, POST-Pflicht und CSRF-Prüfung, Wiederholungen, Kollisionen, gemeinsam referenzierte Dateien, den Suchindex und abgewiesene Datenbankschreibvorgänge. Die Prüfungen bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Unter PHP 8.5.13 blieb bei schreibgeschütztem Webverzeichnis ein Bild in der Warteschlange, wenn die Veröffentlichung im Medienordner scheiterte. Chromium prüfte die lokal leere Warteschlange und renderte befüllte Listen- und Formularseiten aus isolierten Testdaten bei 1440, 390 und 320 px. Ein gemeinsamer Design-Durchgang für die Verwaltung einschließlich Kategorien, Einstellungen und Dashboard steht noch aus.

### Responsives Dashboard für die Verwaltung

2026-12-03 · `7b8b928`

- Die alten Layouttabellen und Balken aus Abstandsgrafiken wurden durch Tabler-Karten, beschriftete Aktivitätszeilen und geordnete Ranglisten ersetzt. Das Layout passt auch auf 320 px breite Bildschirme. Die Übersicht zeigt Kategorien, aktive Bilder und Benutzerkonten. Ein eigener Zähler verlinkt auf die vorhandene Freischaltung von Uploads.
- Die Größenangaben für Medien, Vorschaubilder und Datenbank bleiben erhalten. Die Verzeichnisberechnung überspringt symbolische Links und unterscheidet leere Verzeichnisse von Verzeichnissen, deren Größe nicht verfügbar ist. Wenn für die Datenbank nur die Gesamtgröße vorliegt, verwendet die Anzeige die tatsächliche Bytezahl.
- Die fünf vorhandenen Ranglisten für Kategorieaufrufe, Bildaufrufe, Bildbewertung, Stimmen und Downloads bleiben erhalten. Die Listen zeigen die fünf höchsten Werte, bei Gleichstand nach ID. Die Bildranglisten zählen weiter inaktive Bilder mit, auch in den angezeigten Summen für Aufrufe, Stimmen und Downloads. Balken richten sich nach dem besten Wert der Liste, auch bei Bewertungen unter eins. Leere Listen haben eine eigene Meldung.
- Die Online-Übersicht zeigt weiterhin die Aktivität der letzten fünf Minuten und kennzeichnet Administratoren und unsichtbare Nutzer. Pro registriertem Konto oder Gast-IP erscheint nur die jüngste Sitzung. Bei externer Benutzerintegration bleibt die Übersicht ausgeblendet.
- Aktivitätslinks verwenden bekannte Galerieseiten und numerische IDs. Eine Download-Aktivität führt zum zugehörigen Bilddetail, ein erkanntes Profilziel direkt zum Profil. IP-Abfragen für registrierte Nutzer führen per HTTPS zur RIPE-Weboberfläche. Unbekannte oder fehlende Seitenziele erhalten einen Hinweis. [RIPE-Webabfrage](https://docs.db.ripe.net/How-to-Query-the-RIPE-Database/Web-Query-Form)
- Isolierte HTTP-Tests prüften leere und befüllte Datenbestände, Ranglistenlängen und Summen, ungültige und doppelte Sitzungsdaten, symbolische Links im Medienordner, den Zugriffsschutz und die Beschriftung der ausstehenden Uploads auf Englisch, Deutsch und Spanisch unter PHP 8.4.28, 8.5.13 und 8.6.0. Chromium prüfte helles und dunkles Design, 1440, 390 und 320 px, den Umbruch eines synthetischen langen Kontonamens und den Freischaltungslink. Der Text der Schaltfläche erreichte in beiden Darstellungen einen Kontrast von 7,22:1. Vorhandene vorbereitete Installationen erhalten das Dashboard über den lokalen Patch-Befehl. Die Galerie und die übrigen Verwaltungsabläufe müssen noch eigens migriert und geprüft werden.

### Gemeinsames Tabler-Layout für die Verwaltung

2026-12-03 · `f4d8e70` · `dbd8f26`

- Das Frameset der Verwaltung wurde durch direkte Seitennavigation ersetzt. Das gemeinsame Layout bietet einen Link zur Übersicht, gruppierte Navigation, einen Navigationspfad und eine Seitenüberschrift. Die vorhandenen Berechtigungsprüfungen und die Einschränkungen bei eingebundener Benutzerverwaltung gelten weiterhin. Das Plugin-Menü zeigt lokale PHP-Dateien mit ASCII-Buchstaben, Ziffern, Unterstrichen oder Bindestrichen im Namen. Symbolische Links werden ausgelassen.
- Die Anmeldung verwendet eine Tabler-Karte. Das Verwaltungslayout bietet auf schmalen Bildschirmen ein aufklappbares Menü sowie einen Sprunglink, sichtbaren Tastaturfokus und ein helles und dunkles Design. Die Darstellung folgt der Browsereinstellung. Eine manuelle Auswahl gilt für den aktuellen Tab. Gemeinsame Beschriftungen sind auf Deutsch, Englisch und Spanisch verfügbar.
- Nach erfolgreicher Anmeldung öffnet sich die Übersicht oder eine bekannte Verwaltungsseite. Unterstützte alte und direkte Links behalten die Seitenaktion und numerische Datensatz-ID über die Anmeldung hinweg, auch nach einem fehlgeschlagenen Passwortversuch. Ungültige Ziele führen zur Übersicht. Detailseiten markieren den passenden Bereich im Menü. Nach dem Speichern öffnet sich die Einstellungsseite erneut, zeigt die Bestätigung einmalig und übernimmt die gewählte Sprache auch für die Navigation. Die Abmeldung in der Kopfzeile wird per POST ausgelöst.
- Das externe HTTP-Skript zur Versionsprüfung wurde entfernt. Die Fußzeile der Verwaltung zeigt die installierte 4images-Version.
- Tabler 1.7.5 ist mit lokalem CSS und den Lizenzhinweisen hinterlegt. Eigenes CSS und JavaScript ergänzen das Layout. Der Browser lädt diese Dateien von der eigenen Website. Auf dem Webserver ist keine npm-Installation nötig. Das Patch-Werkzeug prüft die neuen Dateien per SHA-256 und lässt abweichende Dateien der lokalen Installation unangetastet. Siehe [Herkunft und Lizenzen](docs/THIRD-PARTY-LICENSES.de.md).
- Isolierte HTTP-Tests prüften Einrichtung, Anmeldung, Benutzernavigation, alte Direktlinks, das Speichern der englischen und deutschen Spracheinstellung und die Kontowiederherstellung unter PHP 8.4.28, 8.5.13 und 8.6.0. Die Einrichtung mit schreibgeschütztem Webverzeichnis bestand unter PHP 8.5.13. In Chromium wurden An- und Abmeldung, Tastaturfokus, aktive Navigation, das mobile Menü und der Erhalt der Designauswahl geprüft. Bei 390 px passten Übersicht und Einstellungen in die Seitenbreite. Breite alte Tabellen sind innerhalb des Inhaltsbereichs scrollbar. Die drei Bedienelemente in der dunklen Kopfzeile erreichten im Chromium-Screenshot im Ruhezustand 12,0:1 Textkontrast.
- Dies ist der erste Umbau der Verwaltungsoberfläche. Einzelne Formulare und Tabellen brauchen noch eine responsive Überarbeitung und Funktionsprüfung. Die eigenständigen Seiten für PHP-Information und Fortschritt stehen noch zur Prüfung aus.

### Bestätigte Kontowiederherstellung und Registrierungsmails ohne Passwort

2026-12-03 · `343e7b7`

- Eine Wiederherstellungsanfrage sendet einen 30 Minuten gültigen HTTPS-Link an die eindeutig zugeordnete gespeicherte Adresse. Das bisherige Passwort bleibt dabei gültig. Der Link verwendet die ausdrücklich konfigurierte Website-Adresse und bindet sich an Konto, gespeicherte Adresse und aktuellen Passwort-Hash.
- Die Bestätigung benötigt eine separate Formularübermittlung, ein sitzungsgebundenes CSRF-Token und ein übereinstimmendes neues Passwort. Der bedingte Schreibzugriff verbraucht den Link beim Passwortwechsel. Ein bereits genutzter oder abgelaufener Link sowie eine Änderung des Passworts oder der E-Mail-Adresse machen den Link ungültig.
- Bestehende Anmeldungen werden bei der nächsten Anfrage am aktuellen Passwortstand geprüft. Vor der Änderung ausgestellte Sitzungen ohne dieses Merkmal brauchen eine neue Anmeldung. Registrierungs- und Aktivierungsmails auf Deutsch, Englisch und Spanisch enthalten keine Passwörter mehr.
- Die Mail-Testumgebung prüfte unveränderte Zugangsdaten vor der Bestätigung, die gespeicherte Empfängeradresse, unbekannte und mehrdeutige Adressen, Sperrfrist, CSRF-Schutz, Ablauf, Wiederverwendung, Benachrichtigung und Ablehnung der alten Sitzung. Die HTTP-Prüfungen mit isoliertem Mailversand bestanden auf PHP 8.4.28, 8.5.13 und 8.6.0.
- Die [Konfiguration der Kontowiederherstellung](README.de.md#kontowiederherstellung) beschreibt die HTTPS-Adresse, das private Verzeichnis, den Schlüssel, Protokolle ohne Query und die Begrenzung von Anfragen. Produktiver Mailversand und installationsspezifischer Anwendungswechsel stehen aus.

### Argon2id-Passwortspeicherung und Umstellung bei der Anmeldung

2026-12-03 · `a1a2012`

- Neue Installationen, Registrierung, Benutzerverwaltung, Profiländerungen und der bisherige Passwort-Schreibvorgang der Kontowiederherstellung speichern Argon2id-Hashes. PHP benötigt dafür Argon2id-Unterstützung. Der Installer prüft sie vor dem Anlegen von Tabellen. Der Schreibpfad prüft die Kapazität der Passwortspalte, bevor er den Hash zur Speicherung zurückgibt.
- Die Anmeldung akzeptiert weiterhin alte MD5-Hashes mit und ohne Salt. Nach erfolgreicher Prüfung stellt ein vorbereitetes Update das Konto auf Argon2id um. Der bisherige Hash wird dabei bytegenau verglichen. Eine fehlgeschlagene Prüfung lässt den Hash unverändert. So können Benutzer ihre Passwörter behalten, während ihre Hashes bei der Anmeldung auf das neue Verfahren umgestellt werden.
- Passwortänderungen im Profil verwenden denselben bedingten Schreibzugriff. Nach einer Hash-Umstellung verwendet ein neu ausgestelltes Cookie für dauerhaftes Anmelden den tatsächlich gespeicherten Hash. Damit stimmt das Cookie mit dem Stand in der Datenbank überein.
- Die Prüfung alter Passwörter berücksichtigt die ursprüngliche Maskierung der Formulareingabe. Argon2id verwendet das demaskierte Passwort, sodass Zeichen wie Anführungszeichen und Backslashes bei der Umstellung erhalten bleiben.
- Die HTTP-Tests in temporären Instanzen bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Sie deckten Argon2id beim Einrichten, beide MD5-Umstellungen, abgelehnte Anmeldungen, erneute Anmeldungen, das Cookie nach der Umstellung und die Passwortänderung im Profil ab. Registrierung und Benutzerbearbeitung im ACP wurden an ihren Schreibstellen geprüft. Zu diesem Stand mussten die bisherigen Registrierungsmails und der Mailablauf zur Kontowiederherstellung noch eigens modernisiert werden.

### Gemeinsame Wiederherstellung von Datenbank und Medien

2026-12-03 · `c461f4f`

- Ein CLI-Befehl erstellt eine Offline-Mediensicherung der vier lokalen Medienwurzeln. Sie umfasst veröffentlichte Bilder, Vorschaubilder, ausstehende Uploads und deren Vorschaubilder. Verzeichniseinträge erhalten leere Kategorieordner und verschachtelte Originale.
- Das Medienarchiv erfasst Dateigrößen und SHA-256-Prüfsummen und bindet sich per SHA-256 an den passenden SQL-Dump. Ein gemeinsamer Wiederherstellungspunkt setzt voraus, dass während beider Sicherungsschritte keine Änderungen geschrieben werden.
- Sicherung und Wiederherstellung weisen symbolische Links und Sonderdateien ab. Die Wiederherstellung prüft außerdem Archivinhalt, Dateigrößen und Prüfsummen, benötigt ein neues privates Zielverzeichnis und räumt eine unvollständige Wiederherstellung auf. So bleiben bestehende Ziele geschützt und beschädigte oder falsch zugeordnete Sicherungspaare werden erkannt.
- Der Test der Datenbankmigration stellt nun auch die Medienpaare vor und nach der Migration wieder her. Die temporäre Galerie lädt ihre Bilddetailseite aus der zurückgespielten Datenbank und liefert veröffentlichtes Bild und Vorschaubild bytegenau aus. Ausstehende Medien und verschachtelte Originale wurden durch die Wiederherstellung in ein privates Verzeichnis geprüft.
- Die gemeinsame Wiederherstellung und die HTTP-Prüfungen bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Befehle und Anforderungen an ein Staging-Verzeichnis außerhalb des Webroots stehen in der [README](README.de.md#mediensicherung-im-staging). Der produktive Wechsel braucht installationsspezifische Staging-Prüfungen, geprüfte Dateirechte und eine Freigabe.

### Versionierte 4images-Datenbankmigration ins Staging

2026-12-03 · `b31629a`

- Migration 001 unterstützt das 4images-Schema mit 15 Tabellen unter MariaDB 10.11. Als Quelle dient eine wiederhergestellte Sicherung ohne laufende Schreibzugriffe mit den erwarteten Storage-Engines und einheitlichem `utf8mb3_general_ci`. Die Migration liest sie über ein Konto mit reinen Leserechten und schreibt in eine eigene leere Staging-Datenbank.
- Das Werkzeug prüft Datenbanknamen, Sperre und leeres Ziel sowie Tabellendefinitionen, Indizes und Kollationskonflikte im Quellschema. Es stoppt bei nicht unterstützten Abweichungen, etwa wenn die neue Kollation bisher unterschiedliche Werte gleich behandeln würde.
- Die kopierten Daten werden anhand von Zeilenzahlen und Zeilensignaturen geprüft. Die Prüfung umfasst Kennungen, die nächsten Auto-Increment-Werte und Daten aus MEMORY-Sitzungen. Ein unvollständiges Staging-Ziel kann nach der Diagnose verworfen werden. Die erhaltene Quellsicherung bleibt der Wiederherstellungspunkt.
- Temporäre Instanzen mit MariaDB 10.11.19 und PHP 8.4.28, 8.5.13 und 8.6.0 migrierten 80 synthetische Zeilen aus 15 Tabellen. Vollständige SQL-Dumps vor und nach der Migration ließen sich in getrennten Schemata wiederherstellen und wurden bytegleich reproduziert. Negativfälle deckten belegte Ziele, gesperrte Ziele, abweichende Großschreibung, Strukturabweichungen und Kollisionsfälle ab.
- Die Nachweise beziehen sich auf das unterstützte Originalschema. Für eine Bestandsinstallation sind eigene Datenbankobjekte, das Verhalten der Benutzerkonten und der Anwendungswechsel gesondert zu prüfen.

### Abgesicherte Neuinstallation

2026-12-03 · `12a6fd7`

- Der gepatchte Legacy-Installer prüft MySQLi, Tabellenpräfix, vorhandene Konfiguration und sichtbare Tabellen vor Schema-Schreibzugriffen. Eine lokale Dateisperre und eine MariaDB-Sperre serialisieren beteiligte Aufrufe. Der Installer weist belegte Präfixe und vorhandene Konfigurationen ab und stoppt bei einem Schemafehler vor Änderungen am Administratorkonto.
- Bei Schreibzugriff wird die fertige Konfiguration atomar mit Modus `0600` veröffentlicht. Beim bisherigen Konfigurationsdownload werden die Daten kodiert und Caching deaktiviert. Geprüft wurden Datenbankpasswörter mit Leerzeichen, Anführungszeichen, Dollar- und Und-Zeichen.
- Eine temporäre HTTP-Setup-Prüfung deckt schreibbare und schreibgeschützte Webroots sowie die Anmeldung im ACP ab. Die schreibbare Installation bestand unter PHP 8.4.28, 8.5.13 und 8.6.0 mit MariaDB 10.11.19. Der Downloadpfad wurde unter PHP 8.5.13 geprüft.
- Die Datenbankrechte bestimmen weiterhin, welche vorhandenen Tabellen sichtbar sind. Nach einem DDL-Fehler können Tabellen eines unvollständigen Neuschemas zurückbleiben. Der freigegebene Upgrade-Ablauf bleibt eine eigene Aufgabe.

### Unicode-Schema für neue Installationen

2026-12-03 · `7529d91`

- Das MySQLi-Neuschema setzt für alle 15 Tabellen `utf8mb4_unicode_520_ci`. Einstellungen und Benutzer wechseln zu InnoDB mit dynamischem Zeilenformat, um ihre indizierten Felder mit 255 Zeichen vollständig zu erhalten. Die Sitzungstabelle bleibt bei MEMORY. Die übrigen Storage-Engines, Ausgangsdaten und das konfigurierbare Präfix bleiben erhalten.
- MySQLi fordert `utf8mb4` an und stoppt, wenn die Aushandlung fehlschlägt. Das Neuschema entfernt den Löschbefehl für die Tabelle der Sitzungsvariablen. Der Serverstandard der isolierten Entwicklungsdatenbank bleibt `utf8mb3`, damit sich das Originalschema weiterhin reproduzieren lässt.
- Das Patch-Format unterstützt mehrere geprüfte Eingabestände und geordnete Änderungen innerhalb einer Datei. Damit lassen sich sowohl das Original als auch ein bekannter früherer Patch-Stand auf den neuen Stand bringen. Die Prüfsumme des Ergebnisses wird weiterhin überprüft.
- Der originale Setup-Parser führte das Neuschema unter PHP 8.4.28, 8.5.13 und 8.6.0 in temporären MariaDB-10.11.19-Instanzen aus. Geprüft wurden ein eigenes Tabellenpräfix, volle Indexlängen, Lesen und Schreiben von Einstellungen sowie unterschiedliche Vier-Byte-Zeichen in Benutzernamen und Suchwörtern.

### Reproduzierbare Entwicklungsbasis und erste Kompatibilitätskorrekturen

2026-12-03 · `e8873f1`

- 4images 1.11 ist die reproduzierbare Basis. Das bereitgestellte ZIP wurde mit dem Upstream-Tag `v1.11.0` auf Commit `ed63ba31e61710f753e43f91c707a4500c7833b5` abgeglichen. Die Pfade und Inhalte aller 517 regulären Dateien stimmen bytegenau überein. Archivprüfsumme und Rechteprüfung sind im [Baseline-Nachweis](docs/UPSTREAM-BASELINE.de.md) und in der [Übersicht der Drittanbieterkomponenten](docs/THIRD-PARTY-LICENSES.de.md) festgehalten.
- Hinzu kamen privates Staging aus dem geprüften ZIP, ein schreibfreier Dry Run und das explizite Anwenden der Patches. Verwaltete Dateien werden gegen bekannte Eingabe- und Ausgabeprüfsummen abgeglichen. Unbekannte Stände stoppen vor dem Schreiben, und erkannte abgeschlossene Patches lassen sich erneut prüfen. Der Austausch erfolgt atomar pro Datei. Originalarchiv, generierter Arbeitsbestand und Testzugangsdaten bleiben außerhalb von Git.
- Die lokale Apache/PHP- und MariaDB-Umgebung bindet den Referenz-Webroot schreibgeschützt ein und stellt einen temporären schreibbaren Cache bereit. Der Webserver ist auf Loopback beschränkt, die Datenbank hat keinen freigegebenen Hostport und Compose nutzt ein geprüftes Subnetz. Apache akzeptiert den vorgesehenen Host und schützt private Pfade. Die Originaldatenbank läuft mit `utf8mb3`, weil der MyISAM-Einstellungsindex unter `utf8mb4` seine Byte-Grenze überschreitet.
- Korrigiert wurden doppelte Portnummern in Weiterleitungen, PHP-8.6-Diagnosen durch Konstruktor-Rückgabewerte in beiden Legacy-Datenbanktreibern und der GIF-Encoder-Aufruf bei GD-Vorschaubildern und Größenänderungen.
- Hinzu kamen PHP-, Staging- und HTTP-Prüfungen, ein quellenbasierter Funktionsbestand, zweisprachige Projekthinweise, eine Architektur- und Umsetzungsübersicht, Lizenznachweise und eine Projektübergabe.
- Alle 76 PHP-Dateien der Basis bestanden die Syntaxprüfung unter PHP 8.4.28, 8.5.13 und 8.6.0. Galerie, Suche, ACP-Einstieg und Weiterleitungen nach der Einrichtung wurden geprüft, ebenso GD-Vorschaubilder und Größenänderungen für synthetische GIF-, JPEG- und PNG-Dateien. Der Originalinstaller legte unter PHP 8.5.13 alle 15 Tabellen und einen synthetischen Administrator an. Chromium-Aufnahmen zeigten, dass das ursprüngliche Template mit fester Breite bei 390 Pixeln überläuft. Das gibt der späteren Frontend-Überarbeitung einen reproduzierbaren Ausgangspunkt.
