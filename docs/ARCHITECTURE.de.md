# Architektur und Roadmap

[English](ARCHITECTURE.md)

## Integrationsgrenze im Zielzustand

Zu 4cms gehören der versionierte Integrationsprozess, eigenständig erstellte Komponenten und drei Asset-Bundles. Ausgangspunkt ist ein erkanntes 4images-Original. Änderungen werden außerhalb des Webroots vorbereitet. Erst die geprüfte Installation wird lokal bereitgestellt. Sie umfasst die Flowbite-Galerie, das Tabler-ACP und die Tabler-Einrichtung. Servergerenderte PHP-Templates erhalten schrittweise Erweiterungen mit lokal gebautem CSS und JavaScript. Name, Copyright, bestehende Routen und Galerieverhalten von 4images bleiben erhalten. Bestehende Daten- und Template-Schnittstellen bleiben im Einsatz, bis Tests einen kompatiblen Ersatz bestätigen. Bootstrap und Tailwind werden getrennt gebaut und in getrennten Bereichen geladen.

Originalversion, Suite-Version, Komponentenmanifest und Schemaversion bleiben unabhängig nachvollziehbar. Pflichtänderungen bilden eine geordnete Liste mit eindeutigen Versionsvoraussetzungen. Eine Modulregistrierung kommt hinzu, sobald die erste einzeln installierte Erweiterung sie benötigt. Sicherheits- und Kompatibilitätsänderungen sind Teil der installierten Basis.

## Lebenszyklus von Patch und Installer

- Erkenne die exakte Release-ZIP von 4images 1.11 und vergleiche bekannte Quell- und Zielprüfsummen vor dem Bereitstellen der frischen Integration. Dateiwerkzeuge für bestehende Installationen sind lokale Entwicklungsversuche.
- Halte Dry Runs schreibgeschützt und zeige betroffene Dateien, Migrationen und Risiken. Bereite Dateiänderungen vor der Aktivierung vor. Binde den bestätigten Plan an die geprüfte Eingabe und halte während Ausführung und Validierung eine Installationssperre. Eine Wiederholung für dieselbe Version darf erst nach Prüfung des erwarteten Zustands Erfolg melden.
- Halte Installationsschlüssel und Ausführungszustand außerhalb des Webroots, nutze kurzlebige Sitzungen und CSRF-Prüfungen und lasse Geheimnisse aus Statusmeldungen und Logs. Führe Schritte nacheinander aus und speichere prüfbare Zwischenstände. Prüfe System, Archiv, Datenbank, Konfiguration und Rechte vor der ersten Änderung. Verlange die Freigabe für bestehende Installationen. Beziehe Remote-Pakete erst über einen späteren authentifizierten Update-Kanal mit Signatur- und Kompatibilitätsprüfung.
- Entpacke geeignete Archive mit Pfadbegrenzung sowie Prüfungen auf Dateitypen und Größenlimits. Der erste lokale Schritt akzeptiert eine exakt geprüfte ZIP. Zusätzliche Archivstrukturen brauchen eigene Prüflogik und Tests.
- Schließe eine Version erst nach Datei- und Schemaprüfung ab. Verhindere gleichzeitige Änderungen und halte ein gesichertes Wiederherstellungsprotokoll außerhalb des Webroots. Ein unterbrochenes Dateiupdate und eine unterbrochene Datenbankmigration erfordern getrennte Wiederherstellungsentscheidungen.
- Bilde die Neuinstallation im Webassistenten ab. Zeige den tatsächlichen Fortschritt, halte eingegebene Zugangsdaten serverseitig, prüfe das Ergebnis und deaktiviere den Webzugang zum Assistenten nach Abschluss.

## Daten und Anwendungssicherheit

Nutze [OWASP ASVS](https://owasp.org/projects/asvs/) als Prüfgrundlage. Priorität haben die Rechte für Installation und Updates, Medien-Uploads, ACP-Berechtigungen und der Umgang mit gespeicherten Zugangsdaten.

- Definiere serverseitig die erlaubten Rollen je Ressource und Aktion. Zentralisiere Prüfungen für schreibende Vorgänge und CSRF. Sichere Sitzungscookies ab, rotiere die Sitzungs-ID bei Anmeldung und Berechtigungsänderungen und nutze kurzlebige, widerrufbare Tokens zum Angemeldetbleiben. Prüfe alte Passwortformate und migriere den Hash nach erfolgreicher Anmeldung mit der PHP-Passwort-API. Ein bedingtes Update schützt parallele Passwortänderungen.
- Führe Prepared Statements pro Abfragepfad ein. Begrenze dynamische Bezeichner mit Zulassungslisten. Schütze Konfiguration, Protokolle und Fehlermeldungen vor ungewollter Offenlegung. Kodiere nicht vertrauenswürdige Ausgabe abhängig von HTML-, Attribut-, URL- und JSON-Kontext und vermeide ausführbare Template-Konstrukte.
- Speichere schreibbare Medien außerhalb ausführbarer Pfade. Prüfe tatsächliches Format und Inhalt unabhängig von Client-Headern, begrenze Eingabe- und Bildgröße nach Dekodierung, generiere Vorschaubilder mit Ressourcenlimits und lehne mehrdeutige Pfade ab. Schütze den Medienzugriff anhand der Kategorierechte.
- Erfasse vor Datenbankmigrationen Zeichensätze, Kollationen, Schlüssel, Zeilenzahlen, Medien und synthetische Testwerte. Prüfe Unicode-Konvertierung auf Kollisionen bei eindeutigen Werten. Erhalte IDs, Berechtigungsbeziehungen und Inhalte. MyISAM und DDL brauchen einen Wiederherstellungsweg für Datenbank und Dateien. Melde Upgrade-Support erst nach Tests von Erfolg, Unterbrechung und vollständiger Wiederherstellung mit synthetischen Testdaten. Abgeleitete Indizes bleiben neu aufbaubar.

## Distribution und Abhängigkeiten

Erstelle eine Dateifreigabeliste für zulässige Suite-Komponenten, fertige Assets, Hilfen für Integration und Neuinstallation, Manifest, Drittanbieterhinweise und Prüfsummen. Baue das Paket aus einem sauberen Suite-Checkout. Prüfe und teste das Archiv unabhängig gegen separat bereitgestelltes 4images. Veröffentlichung setzt die Rechteprüfung und Freigabe des Eigentümers voraus.

Pflege eine Übersicht zugelassener Assets und ihrer Lizenzen für die jeweils festgelegte Version. Prüfe Transformationen von Originalcode einzeln, einschließlich Patch-Kontext und Templates. ZIP, integrierter Arbeitsbestand, Originalschriftarten, Zugangsdaten, Testdaten und reine Entwicklungsabhängigkeiten bleiben außerhalb des Release-Pakets. Paketlizenz und GitHub-Historie sind getrennte Fragen. Der vorhandene öffentliche Fork enthält Originalhistorie. Der lokale Suite-Branch ermöglicht Entwicklung während der Klärung von Rechten und öffentlicher Repository-Struktur. Ein von der Historie unabhängiges Veröffentlichungsziel oder die Genehmigung für den bestehenden Fork erfordert die Entscheidung des Eigentümers.

Tabler und Tabler Icons, Flowbite Community, Bootstrap und Tailwind sind für die Oberflächen vorgesehen. Lege ihre Versionen fest und prüfe die Abhängigkeitslizenzen vor der Übernahme. Siehe [Drittanbieterkomponenten und Rechte](THIRD-PARTY-LICENSES.de.md). Evaluiere Alba als Installer-Kandidaten und WoltLab 6.3 als Referenz für die Benutzerführung. Nutze die bestehende PHP-Architektur und ergänze nur erforderliche Abhängigkeiten. Klassisches Hosting benötigt PHP mit den gewählten Erweiterungen und einen unterstützten SQL-Server. Fertige Assets machen Node.js, npm und Composer bei der Installation entbehrlich.

Erhalte den vollständigen Funktionsumfang und die vorhandenen Daten. Modernisiere Informationsarchitektur, Navigation, Seitenaufbau und Bedienabläufe passend zur Bildsammlung und ihrer Verwaltung. Die Verwaltung mit Tabler und die Galerie mit Flowbite erhalten jeweils die explizite Auswahl System, Hell und Dunkel. System folgt der Einstellung des Betriebssystems.

Das CrozzTube-Design des Eigentümers dient als visuelle Referenz für Farben, Typografie und Abstände. Übertrage diese Gestaltungsprinzipien eigenständig auf eine Galerie mit Schwerpunkt auf Medien und eine Verwaltung für häufige Bearbeitungs- und Prüfaufgaben. WoltLab dient ergänzend als Referenz für den Aufbau der Verwaltungsabläufe. Prüfe bei jedem zur Übernahme vorgesehenen Asset seine eigene Lizenz und die Freigabe für das Release-Paket.

[AnkerGames](https://ankergames.net/) ist die strukturelle Referenz für das gesamte öffentliche Frontend. Die Startseite führt vom hervorgehobenen Bild zu Sammlungen und Kategorien. Listen, Suche und Unterkategorien sollen das Entdecken und Vergleichen erleichtern. Auf Detailseiten stehen das Werk, seine Daten und erlaubte Aktionen im Mittelpunkt. 4cms setzt diese Muster mit eigenen Komponenten für Galerien um.

CrozzTube gibt die visuelle Richtung für Galerie und Verwaltung vor. Das ACP orientiert sich beim Aufbau am WoltLab-ACP und am Backend von CrozzTube. Es hat eine eigene Verwaltungsnavigation. Beide Oberflächen unterstützen System, Hell und Dunkel.

## Priorisierte Umsetzung

Der geprüfte Originalstand von 4images 1.11 ist die einzige unterstützte Ausgangsversion. Für eine frische Galerie verwendet die Integration die lokale Original-ZIP oder den festgelegten Abruf aus dem offiziellen GitHub-Repository. Der geplante Upgrade-Weg für eine bereits eingerichtete 1.11-Galerie beginnt mit geprüften Sicherungen von Dateien, Konfiguration, Datenbank und Medien. Er prüft die verwalteten Dateien und hält bei unbekannten Änderungen an. Die Wiederherstellung in leerer Umgebung gelang für synthetische Installationen mit Original und früherem 4cms-Stand. Die Abnahme jeder realen Installation steht weiterhin aus.

1. **Baseline und Isolation.** Upstream-ZIP reproduzieren, Dateibestand pflegen, PHP-Diagnosen erfassen und tatsächliche Ergebnisse dokumentieren. Referenzinstallation von Suite-Quellen trennen.
2. **Kern und Integration.** Prüffähiges Patch-Verfahren für Bootstrap, Diagnosen, Medien, Datenbank und Anmeldung ausbauen. Regressionstests, Konflikterkennung, sichere Wiederherstellung und unabhängige Reviews ergänzen. Originalverhalten vor Änderungen mit synthetischen Daten erfassen.
3. **Neuinstallation.** Den vollständigen Ablauf vom unterstützten Originalarchiv über die Integration und die Browser-Einrichtung bis zum ersten Aufruf von Galerie und ACP prüfen.
4. **Administration.** Frames durch ein gemeinsames Tabler-Layout ersetzen. Aktionen übernehmen und für jede Seite Berechtigungen, Barrierefreiheit, responsive Darstellung und echte Daten prüfen.
5. **Galerie.** Bestehende Galerie-, Such-, Konto- und Interaktionspfade mit Flowbite, Tastaturbedienung, Hell-/Dunkelmodus und lokalen Medienassets umsetzen. Verhalten auf Mobilgeräten und Desktop, Barrierefreiheit und Leistung messen.
6. **Release-Kandidat.** Vollständige Support-Matrix unter PHP 8.4, 8.5 und 8.6 testen. Chromium, Firefox und WebKit, soweit verfügbar, mit den vorgesehenen Viewportbreiten prüfen. Funktionen, Neuinstallation aus dem geprüften Archiv, Abhängigkeiten, WCAG 2.2 AA und klassisches Hosting abdecken. Ein rechtlich geprüftes separates Paket reproduzierbar bauen und mit einer sauberen Eingabe testen. Neue fachliche Erweiterungen beginnen nach gesonderter Beauftragung.

[Unterstützte PHP-Versionen](https://www.php.net/supported-versions.php) · [Migration 8.4](https://www.php.net/manual/en/migration84.php) · [Migration 8.5](https://www.php.net/manual/en/migration85.php) · [Migration 8.6](https://www.php.net/manual/en/migration86.php)
