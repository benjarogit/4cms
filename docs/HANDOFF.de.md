# Übergabe

[English](HANDOFF.md)

Lies bei der Wiederaufnahme von UI-Arbeiten mit Orqen die [Projektregeln](../AGENTS.de.md) und das bestehende [Seitenverzeichnis](SURFACES.de.md). Für Datumsangaben im ACP nennt das Verzeichnis die live beobachteten Listenfilter. Halte Beobachtungen im Editor sowie 4cms-Prüfungen mit Speichern und erneutem Öffnen gesondert für das betroffene Feld und die getestete Revision fest.

## Einstieg für die Fortsetzung · 9. Dezember 2026

## Aktuelle Eigentümer-Richtung · Kategorienablauf angenommen; neu gebaute ACP-Zeilen in der Richtung bestätigt; als Nächstes gemeinsame Galeriearchitektur · Entdeckungsstand `9be9c73`

Der Eigentümer hat die vollständige Modernisierung von 4cms Funktion für Funktion gestartet und ausdrücklich eine modernisierte Galerie-Kategorieseite ohne unnötige Wiederholungen verlangt. Der vollständige Ablauf umfasst ACP-Kategorienbaum und Editor → gespeicherte Hierarchie/Berechtigungen → öffentliche Kategoriennavigation. Den vorherigen „einheitliche ACP“-/Boxenpilot nicht als abgenommen behandeln. WoltLab Core 6.3 wurde live und in der Quelle geprüft. **Historischer Stand auf `1fa8f31`:** Nur der sichtbare linke Griff startete Drag; Ziehen am Text machte nichts, ein Drop zeigte die Zielvorschau und Escape ließ den Baum unverändert. Damals überschnitten sich Zeilenmenü „Kategorie verschieben“, Griffklick zur Zielwahl und direkte Auf-/Abwärtsaktionen. Die unten beschriebene angenommene Folge hat inzwischen die direkten Auf-/Abwärtsaktionen entfernt; Griff und expliziter Verschiebedialog bleiben.

Die öffentliche Galerie wurde am 7. Dezember auf dem lesenden Entdeckungsstand `9be9c73` in der PHP-8.5.13-Demo über Kategorie 3, tiefere Kategorie 6 und leeres Blatt 8 verfolgt. Beobachtet wurden überlappende Kategorienavigationswege, Kartenanzahlen einschließlich Unteralben bei direkten Bildanzahlen, ein wiederholter Leerhinweis für Kategorien mit sichtbaren Unteralben sowie Zufallsbilder außerhalb des aktuellen Zweigs. Zusätzlich wurden System/Hell/Dunkel und Live-Muster von AnkerGames und WoltLab Plugin Store geprüft; PortWatch hat keine entsprechende verschachtelte Kategoriehierarchie. Nachweise: `.local/evidence/category-gallery-redesign-discovery-2026-12-07.log`, Screenshots `category-gallery-*` und `category-reference-*`. Es wurden weder Kategorien noch ACP-/Datenbankeinstellungen gespeichert; der Browserdarstellungsschalter wurde vorübergehend umgestellt und auf System zurückgesetzt. Frühere Gast-/Admin-Prüfungen und Kategorie-Fixtures sind historische Nachweise für `1fa8f31`, den damaligen Griff-only-Stand. Das angenommene Paket wurde lokal getestet und unter `f4c61752c6df294559b174b2e140752e637154ea` committet (Tree `bc8c7842190080883cd990b05e28aa0e75959bf4`); private Prüfsummen und Laufzeitangaben stehen in `../.local/evidence/category-gallery-evidence-manifest.txt`.

**Kategorienpaket · vom Eigentümer am 7. Dezember 2026 angenommen.** Die angenommene Ansicht behält aggregierte Anzahlen (mit Kennzeichnung, wenn sichtbare Unteralben beitragen), unterscheidet Eltern-/Blatt-Leerzustände, entfernt albumfremde Zufallsbilder aus Alben, lässt die Zufallsfunktion anderswo bestehen, nutzt den globalen Kategorienbaum im Kopf/Drawer mit lokalen Karten, entfernt Startseitenwähler und doppeltes Footer-Verzeichnis, behält Werkzeug-Pfadwähler, zeigt Abschnittssprünge nur in langen Listen und entfernt direkte ACP-Auf-/Abwärtsaktionen bei erhaltenem Griff, Verschiebedialog und Endpunkt. PHP-Fixtures auf 8.4.28/8.5.13/8.6.0 sowie fokussierte Chromium-/Firefox-Prüfungen bestanden; die breite `gallery-navigation.mjs`-Suite stoppt an Zeile 246 vor den Kategorieprüfungen. Demo-Zähler sind zurückgesetzt. Quellstand und Prüfsummen stehen in [Projektstatus](PROJECT-STATUS.de.md), [Oberflächenregister](SURFACES.de.md) und `../.local/evidence/category-gallery-evidence-manifest.txt`. Seitentitel und doppelter ACP-Eintrag „Add categories“ waren nicht freigegeben und bleiben offen.

**Gemeinsame Galeriearchitektur · Grenzen am 7. Dezember, Paketumfang am 8. Dezember 2026 bestätigt.** Boxen (Inhaltsmodule), Menüs (Linksammlungen) und Seiten (eigenständige redaktionelle Inhalte) bleiben getrennt; Kopf/Fuß sind eine responsive Shell mit geschützter Credits-Zeile. Boxen zielen zunächst auf öffentliche Inhaltsseiten: Startseite, Kategorie/Album, Suche/Ergebnisse, Ranglisten, Mediendetail, Merkliste und öffentliche Profile; Login/Registrierung, Upload und E-Cards bleiben außerhalb der ersten Slotmenge. Jede Platzierung erfolgt ausdrücklich in einem benannten Slot. Ein Medien-Controller wählt Quelle (Spotlight, neu, Top, Zufall oder ausgewählte Kategorien) und Darstellung (Slideshow, Raster oder Liste); bestehende Funktionen/Einstellungen bleiben als Modi erhalten. Die responsive Shell nutzt einen gemeinsamen mobilen Drawer. Globale User-Menü-Aktionen übernehmen Anmeldung/Profil/Merkliste/Abmeldung; optionale Boxen „Angemeldet als“ und Online-Liste bleiben reine Inhalte. Bestehende Suchsemantik, Filter, Vorschläge und Optionen bleiben erhalten; dieses Paket ändert nur die Platzierung in der Shell. Der vereinbarte In-App-Benachrichtigungsumfang umfasst neue Kommentare zu eigenen Medien und bestätigte Freigabe-/Ablehnungsentscheidungen zu eigenen Uploads (keine Follows, Erwähnungen oder Reaktionen), mit Ungelesen-Zähler, aktueller Liste, Einzel-/Alle-gelesen-Aktionen, Einstellungen und vollständiger paginierter Liste. Selbstbenachrichtigungen unterdrücken, Eigentümerschaft bei jeder Benachrichtigungslisten-, Lese- und Einstellungsanfrage prüfen und Ereignisse nur nach bestätigtem Quellschreibvorgang erzeugen. Konkrete Slots/Controller, Mediensteuerelemente, Benachrichtigungsvorgaben/-standardwerte, Zustellung/Aufbewahrung und genaue Empfänger-/Leseregeln sind vor Implementierung noch festzulegen. In diesem Dokumentationspaket wurden Produktcode und Schema nicht geändert. Lesende Nachweise und SHA-256 stehen im [Oberflächenregister](SURFACES.de.md), in `../.local/evidence/home-architecture-owner-review-2026-12-07.log` / `.log.sha256` und im [Entscheidungsnachweis vom 8. Dezember](../.local/evidence/shared-shell-owner-decisions-2026-12-08.log).

**Seiten, SEO-Routen, EN/DE-Sprachen und Shell · lokal umgesetzt am 8. Dezember 2026; Abnahme offen.** Pages haben jetzt Speicherung, eine ACP-Liste/-Editor, Servervalidierung und eine öffentliche Root-Slug-Route. Jeder Datensatz hat einen eindeutigen Kleinbuchstaben-Slug, englischen/deutschen Titel und Inhalt sowie einen Aktivschalter; vor Aktivierung müssen beide Sprachfassungen sichtbaren Text enthalten. Aktive Seiten sind öffentlich, inaktive/fehlende Slugs liefern eine leere 404-Seite, v1 hat keine Gruppen-ACL. Der ACP nutzt den lokalen Jodit-4.21.1-MIT-Core (keine Premiumfunktionen) und eine eigenständige DOM-Allowlist; `ext-dom` ist für Pages erforderlich und sein Fehlen wird in Setup/ACP erklärt. Branding-/Weitergabeprüfung bleibt ein offener Release-Punkt. Nachweise: `../.local/evidence/jodit-pages-prototype-evaluation-2026-12-08.log` und `../.local/evidence/seo-language-pages-php{84,85,86}-2026-12-08.log`.

Die siteweite SEO-Umschreibung ist optional und standardmäßig aus. Feste Ansichten nutzen benannte Routen, Datensätze Typ + stabile ID + lesbaren Slug, Pages ihren eindeutigen Root-Slug und Kontoaktionen benannte Pfade; bestehende `.php`-URLs und Query-/Filtersemantik bleiben gültig. Apache-`.htaccess`, Nginx und lighttpd wurden in flüchtigen Containern ausgeführt; für IIS fehlt eine autorisierte Windows-Testumgebung, Unterstützung darf nicht behauptet werden. Englisch ist Standard; nur Englisch/Deutsch werden akzeptiert: Browsersprache setzt den Erstbesuch, eine bewusste Mitgliederwahl liegt im Konto, Gäste nutzen ein Cookie, `l=spanish` wird ignoriert, spanische Quelldateien bleiben erhalten. Der ACP-Sprachkatalog führt nur EN/DE. [Routen-/Sprachnachweis](../.local/evidence/seo-language-owner-direction-2026-12-08.log)

Die erste Eigentümerprüfung der laufenden Shell ist eingearbeitet: Der Kopf ist eine Überlagerungsebene, damit Suche und Benutzermenü über den Seitensteuerelementen bleiben; das Öffnen eines Bereichs schließt den anderen. Die aktuelle Navigation nutzt `aria-current` mit gefülltem Zustand und sichtbarem Hover/Fokus. Darstellung und Sprache liegen im Fuß; Verwaltung und Kontoaktionen im Benutzermenü, der geklammerte Fußlink und „Registrierte Benutzer“-Einblendungen für Angemeldete entfallen. Symbole im Benutzermenü und die Merken-Schaltfläche nutzen einheitliche Größen und Zustände. Die doppelte Demo-Box „Slider (neueste Bilder)“ ist deaktiviert; Spotlight und Raster der neuesten Bilder bleiben. Offen: Screenreader-Wiederholung, kanonische Page-Slug-Weiterleitungen und das separate WoltLab-artige ACP-Authentifizierungsmodell. [Shell-Nachweis](../.local/evidence/shell-navigation-footer-2026-12-08.log)

**ACP-Übersicht · 8. Dezember 2026.** Die Übersicht beginnt mit acht Schnellzugriff-Pillen, danach folgen vier primäre KPI-Karten mit 30-Tage-Trends und 14-Tage-Sparklines, drei sekundäre Kacheln, ein 14-Tage-Diagramm für Uploads/Kommentare mit Summen, eine Systemzustandskarte mit segmentiertem Speicher und ausdrücklichem Hinweis auf nicht beschreibbare Verzeichnisse, gleich hohe Aktivitätskarten mit Medienvorschauen, Mitgliedsinitialen, Kommentarvorschauen und Freigabe-Badges, kompakte Anwesenheits-Chips mit relativer Zeit aber ohne IP oder rohe Sitzungsadresse sowie drei Ranglisten-Karten mit relativen Balken. Eine gemeinsame Button-Geometrie und das 4images-Blau gelten jetzt im gesamten ACP; die Marke lautet 4cms mit eigenem Zeichen. Das Layout folgt WoltLabs Systeminformations-Dashboard und CrozzTubes KPI-/Systemstruktur mit eigenem Markup. Chromium maß bei 1440, 390 und 320 Pixeln keinen horizontalen Überlauf; das Dashboard-Fixture besteht auf PHP 8.4.28, 8.5.13 und 8.6.0. Automatisierte Barrierefreiheitsprüfungen decken das Diagramm (ein beschriebenes Bild mit ausgeblendeter Geometrie), KPI-Namen als Satz, einen dekorativen Anwesenheitszähler und Light-dark-Kontrasttokens ab (niedrigster Messwert 5,30:1); Fokusringe sind 2 px breit, das Diagramm behält das heutige Datum und bleibt bei 320 px lesbar, die Speicherlegende wird unter 480 px einspaltig. Ein manueller Screenreader-Durchgang, kanonische Page-Slug-Weiterleitungen und eine WoltLab-orientierte lesende Systemprüfung bleiben offen. [Dashboard-Nachweis](../.local/evidence/admin-dashboard-polish-2026-12-08.log)

**Branding und Galerie-Metadaten · 8. Dezember 2026.** Die Suite liefert jetzt eine eigenständige Blendenmarke als SVG, ICO, Apple-Touch-Icon sowie 192/512-App-Icons, eine 1200 × 630 große Vorschau und ein Web-App-Manifest. Das ACP nutzt die Marke, den lokalisierten Titel „4cms · Verwaltung“, `noindex,nofollow` und dieselben Icons. Der öffentliche Kopf zeigt die Marke mit dem konfigurierten Galerienamen statt einer fest eingebauten 4images-Bezeichnung. Jede moderne Galerieseite gibt Beschreibung, kanonische Adresse sowie Open-Graph- und Twitter-Card-Daten aus; Seitenbeschreibung und Vorschaubild liegen unter Einstellungen → Allgemein, Pages dürfen Suchtitel, Beschreibung und Vorschaubild in beiden Sprachen überschreiben. Kanonische Adressen entfernen `sessionid` und `l`; Vorschaubilder akzeptieren nur HTTP(S) oder galerie-relative Pfade ohne Verzeichniswechsel. Der Eigentümer wählte am 8. Dezember die verfeinerte Blendenmarke und Metadaten als Standard mit Überschreibung. Migration 004 ergänzt fünf Page-Spalten und wurde idempotent auf der bestehenden Entwicklungsdatenbank ausgeführt; der Schema-Hash der Neuinstallation wurde aktualisiert. Das `--pages-only`-Fixture bestand auf PHP 8.4.28, 8.5.13 und 8.6.0 mit den neuen Metadatenprüfungen; Chromium deckte 1440/390/320 Pixel ohne Überlauf oder Seitenfehler ab. Für das nächste Paket wählte der Eigentümer eine lesende, gruppierte WoltLab-orientierte Systemprüfung mit Schweregraden und ohne automatische Änderungen. [Branding-Nachweis](../.local/evidence/branding-meta-2026-12-08.log)

**GitHub-Veröffentlichung und Issue-Backlog · 8. Dezember 2026.** Der Eigentümer hat den öffentlichen Push und die GitHub-Umstellung freigegeben. Der Branch `suite` ist unter `8085406` veröffentlicht; `master` bleibt der importierte Upstream-Stand und wurde nicht verändert. Die Historien sind unabhängig, daher wurde kein Pull Request gegen `master` geöffnet. Issues sind aktiviert. Das Backlog-Issue [#1](https://github.com/benjarogit/4cms/issues/1) verzeichnet die Ideenliste; die Issues #2–#67 spiegeln I-83 bis I-55 mit `idea`-, `status:*`- und `area:*`-Labels sowie einem von fünf Meilensteinen; [#68](https://github.com/benjarogit/4cms/issues/68) bündelt die Release-Bereitschaft. Das nächste Umsetzungspaket ist I-81, die lesende gruppierte Systemprüfung, verfolgt in [#9](https://github.com/benjarogit/4cms/issues/9).

**Lesende Systemprüfung · 8. Dezember 2026.** Das ACP hat jetzt unter `admin/system-check.php` den Eintrag „Systemprüfung“ mit sieben lesenden Gruppen: PHP-Laufzeit, Erweiterungen, Datenbank, Verzeichnisse, Cache, Web/HTTPS und Dateistand. Die Zeilen tragen Wert, Erklärung und Textstatus; die Seite fasst Bereit-, Hinweis-, Aufmerksamkeits- und Kritisch-Zähler zusammen. Geprüft werden PHP 8.4+, Speicher- und Uploadgrenzen, benötigte/optionale Erweiterungen und GD-Formate, Datenbankversion/Zeichensatz/Collation/Engine/Tabellen/Größe, beschreibbare Medien-/Temp-/Cache-Verzeichnisse, HTTPS und Sitzungscookies, Konfigurationsrechte, Kerndateien und die installierte 4images-Version. Die Seite ändert nichts, akzeptiert GET/HEAD, sendet `no-store` und behält den bestehenden geschützten PHP-Bericht separat. Die frühere Gruppe „Systemwerkzeuge“ heißt jetzt „System“ mit Unterteilungen für Betrieb, Sicherung, Vorlagen und Daten; die weitergehende Menüstruktur bleibt I-90. Das `--system-check-only`-Fixture bestand auf PHP 8.4.28, 8.5.13 und 8.6.0; Chromium deckte 1440/390/320 Pixel und Dunkel ohne Überlauf oder Seitenfehler ab. Eigentümerabnahme und ein manueller Screenreader-Durchgang bleiben offen. [Systemprüfungs-Nachweis](../.local/evidence/system-check-2026-12-08.log) · [Issue #9](https://github.com/benjarogit/4cms/issues/9)

**Kategorien-ACP-Feinschliff · 8. Dezember 2026.** Die Kategorienliste rendert das dekorative Ordner-Icon nicht mehr; der Griff beginnt die Zeile und die Zeilen sind dichter. Die Sichtbarkeit bleibt ein Badge, inaktive Bilder und offene Freigaben sind eigene Chips, übergeordnete Zeilen nennen die Zahl ihrer Unterkategorien, und beim Ziehen einer Hauptkategorie werden alle Unterzeilen mit linkem Akzent getönt. Der Editor legt den Aufrufzähler in die Platzierungskarte, richtet die beiden oberen Karten aus, nutzt auf breiten Bildschirmen drei Berechtigungsspalten und hält den Fuß rechtsbündig. Das `--categories-only`-Fixture besteht auf PHP 8.5.13 und prüft jetzt, dass das Ordner-Icon fehlt; Chromium deckte 1440/390/320 ohne Überlauf oder Seitenfehler ab. WoltLab 6.3 bestätigte in der Quelle Node-Tree-Griff, Hinzufügen-Aktion im Kopf und die Gruppierung Allgemein/Position/Berechtigungen. Der doppelte Sidebar-Eintrag „Kategorien hinzufügen“ entfällt; die Hinzufügen-Aktion im Seitenkopf bleibt. Eigentümerabnahme und die weitergehende Menüstruktur (I-90) bleiben offen. [Kategorien-Nachweis](../.local/evidence/category-backend-polish-2026-12-08.log)

**Kategoriezeilen im ACP auf kompakter Führungsschiene neu gebaut · Quell-Commit `70ac7a9950c88d5e267583b072d55e365a2022de` geprüft; Richtung vom Eigentümer bestätigt, finale Abnahme offen.** Der Eigentümer wies die vorherige Listenoptik zurück. Die Messung der gerenderten Seite zeigte strukturelle Fehler: Der eingefügte Aufklappschalter lag auf dem 44-Pixel-Ziehgriff, die rechte Statusspalte reservierte 28–34 rem und die Medienzelle 19 rem, Namen brachen bei üblichen ACP-Breiten auf drei Zeilen um, und bei 320–390 Pixeln verließ die Statusgruppe die Zeile. Die Zeile ist jetzt eine kompakte Linie: Eine führende Schiene hält den 44-Pixel-Aufklappschalter neben dem 44-Pixel-Griff, Name/ID/Unterkategorie-Zahl und effektive Sichtbarkeit folgen inline, und direkte Bilder, inaktive Bilder und offene Freigaben bilden eine ruhige Statusgruppe am Zeilenende. Öffentlichkeit steht als gedämpfter Text; eingeschränkte, inaktive und offene Zustände behalten einen gefüllten Chip. Zeilen sind von 900 bis 1440 Pixeln 52 Pixel hoch und brechen über eine 26-rem-Containerabfrage um. Die doppelte Seitenleisten-Zwischenüberschrift ist entfernt; Seitentitel und aktive Navigation stimmen überein. CrozzTube Content `/admin/content` → Schnellaktionen → Manage Content Categories wurde mit „Documentary“ bedient; Abbrechen verließ den Dialog ohne Speichern. Die WoltLab-Live-Route lieferte weiterhin `ERR_CONNECTION_REFUSED`. Kategorie-Fixtures auf PHP 8.4.28/8.5.13/8.6.0 und Griffprüfungen in Chromium/Firefox bestehen, inklusive neuer Überschneidungsprüfung; die Chromium-Geometrie wurde bei zehn Breiten von 1440 bis 320 Pixeln gemessen. Keine Kategorie-/Rechtedaten geändert. Nachweise: `../.local/evidence/category-row-compact-2026-12-08/`. Der Eigentümer bestätigte die Richtung; die finale Abnahme der gebauten Zeilen ist offen. Die nächsten Eigentümerhinweise betreffen Kategorie-Editor, Filterleiste und Icon-/Schalterbehandlung und werden gegen WoltLab und CrozzTube geprüft.

**Kategorie-Leserichtung, Schnellsichtbarkeit und gemeinsame Card-Header · geprüft am 8.–9. Dezember 2026 auf Quell-Commit `c1b5881`.** Der Eigentümerhinweis ergab, dass eine Oberkategorie mit Kindern wegen des Pfeils weiterhin wie eine Unterkategorie wirkte, die Icons nicht konsistent waren, wichtige Zustände einen Schnellschalter brauchen und Editor sowie Card-Header farblich falsch wirkten. Die Zeile folgt jetzt WoltLabs Leserichtung: Eine feste 44-Pixel-Führungsschiene enthält nur das gezeichnete Chevron, Titel von Oberkategorie und Blatt teilen dieselbe x-Position, die Tiefe ergibt sich aus dem Kind-Einzug, und Schnellsichtbarkeit, Medienzahlen, 44-Pixel-Griff und 44-Pixel-Menü folgen den Informationen. Der Schalter erscheint nur bei schlichter öffentlicher bzw. Admin-Regel und schreibt `auth_viewcat`; Gruppen-, Angemeldet- und geerbte Regeln behalten das statische Symbol. Jeder ACP-Card-Header ist jetzt transparent mit 3-Pixel-Akzentbalken, Haarlinie und 17 px/660 gesetztem Titel; Jodit nutzt eine gemeinsame Hell-/Dunkel-Palette einschließlich Statusleiste. `category_filter.py` bestand auf PHP 8.4.28/8.5.13/8.6.0; der Griff-Test bestand in Chromium und Firefox bei 320 Pixeln Deutsch und 1440 Englisch mit neuen Prüfungen für Schalter, Überschneidungen und Überlauf. Ein Live-Umschalten von Kategorie 4 wurde auf öffentlich zurückgestellt; keine anderen Daten änderten sich. Nachweis: `../.local/evidence/category-admin-consistency-2026-12-08/`. Eigentümerabnahme, ein manueller Screenreader-Durchgang und die globalen Editor-Profile bleiben offen. Nächstes Umsetzungspaket ist der gemeinsame Rich-Text-Editor: benannte Toolbar-Profile, im ACP für Backend- und Frontend-Kontexte gewählt, zuerst für Kategoriebeschreibung und Pages. Ein echtes Aktiv-/Inaktiv-Flag unabhängig von `auth_viewcat` braucht vorher eine Eigentümerentscheidung.

**Prüfung und offene Punkte.** Pages-/Sprach-/SEO-Fixtures bestehen auf PHP 8.4.28, 8.5.13 und 8.6.0, einschließlich Page-Umschalten, Reaktivieren und bestätigtem Löschen sowie Standardsprachwechsel; das Boxen-Fixture besteht mit lokalisierten EN/DE-Titeln; das Schema-Fixture meldet 16 Tabellen mit Pages-/Benutzersprach-Verträgen; Apache, Nginx und lighttpd bestehen je 15 Routen-/Query-/POST-Prüfungen. Chromium und Firefox decken die deutsche Shell bei 320, 390 und 1440 Pixeln und das angemeldete Menü ab. Kanonische Weiterleitungen für veraltete Slugs fehlen (numerische IDs sind maßgeblich); Screenreader, ein vollständiger WCAG-/Lighthouse-Durchgang, echte Host-Serverkonfiguration und die IIS-Prüfung bleiben offen.


**Ausgangsdurchlauf · nur lesend auf `9be9c73`, vor der Umsetzung:**
1. `http://4cms.localhost:8411/categories.php?cat_id=3&l=deutsch` öffnen und Sprunglinks „Unterkategorien/Bilder“, Überschriften, Karten, aggregierte Kartenanzahlen und direkte Bildanzahl vergleichen.
2. „Fernwege“ (`cat_id=6`), danach „Touren in Vorbereitung“ (`cat_id=8`) öffnen. Den Leerhinweis des Elternalbums und den Kategorienlink des Zufallsbilds prüfen.
3. Kategorienwähler öffnen und die zwei Einträge „Küstenlicht“ vergleichen; vollständige Pfade unterscheiden sie. Footer-Kategorielinks und Header-Kategorienmenü als alternative Einstiege ansehen.
4. Mit AnkerGames `/genre/action` und WoltLab Plugin Store `/pluginstore/category-file-list/1100-plugins/` vergleichen. PortWatch `/#race` hat listennahe Filter, aber kein verschachteltes Album. Der frische WoltLab-ACP-Kategorienpfad verlangt erneut Anmeldung.
5. Im ACP „Library → Edit categories“ öffnen und Zeilenmenü, Ziehgriff und Auf-/Abwärtsaktionen prüfen, ohne zu speichern. Die frühere WoltLab-Live-Liste hatte nur einen Eintrag; gespeichertes Umordnen bleibt dort unbelegt.

Der Eigentümer hat das getestete Kategorienergebnis am 7. Dezember 2026 angenommen. Reproduktion bleibt dokumentiert: `/categories.php?cat_id=3&l=deutsch`, danach „Fernwege“ (`cat_id=6`), „Touren in Vorbereitung“ (`cat_id=8`) und das lange Album `cat_id=10`; Kategorienmenü, Pfadwähler, Gast/Admin-Sichtbarkeit sowie ACP-Griff und Verschiebedialog. Die breite Navigationssuite scheitert vor den Kategorieprüfungen an der früheren Homepage-Grid-Prüfung. Keine Demo-Kategorie wurde verschoben; Testzähler wurden zurückgesetzt.

**Abgeschlossen: die gemeinsame Live-Vorführung der Tag-Synonyme.** Die Vorführung lief am 7. Dezember 2026 im sichtbaren Browser der bestehenden Demo unter PHP 8.5.13. Im ACP-Tag-Katalog entstanden zwei verwendete Testtags, die Vorschau nannte ein Bild in der Mediathek und keines in der Freigabe, und die bestätigte Zusammenführung speicherte das Synonym. Die Galeriesuche nach dem vollständigen Synonym zeigte den Haupttag im Filter und am Bild. Die vorher gesicherte alte Adresse zeigte danach weiterhin das Bild mit dem Haupttag. Bildfeld, Zuordnungen und Testtags sind wieder entfernt; die Demo steht auf dem Ausgangsstand. Revision `afbb35a`. [Abnahme](../.local/evidence/tag-synonyms-live-acceptance-run1.log)

**Aufgeräumt und geprüft: Tag-Verwaltung.** 205 unbenutzte Testtags aus dem Gedränge-Test lagen noch in der Demo; ohne Bildzuordnung, Wörter, ausstehende Zuordnungen oder Stichwortbezug wurden sie entfernt, der Bestand steht wieder bei neun Tags und neun Zuordnungen. Die Listenbedienung und die Schutzmaßnahmen sind live geprüft: exakte und teilweise Suche, Nutzungsfilter, Sortierung nach Bildzahl, 405/404/403/422 ohne neue Datensätze. [Nachweise](../.local/evidence/acp-tags-live-verification.log)

**Wiederholt auf der aktuellen Revision.** Die Vorführung lief am 7. Dezember 2026 erneut im sichtbaren Browser (`563e31a`, Code `3fb9301`): zwei Testtags an Bild 26, Vorschau mit einem Bild in der Mediathek und keinem in der Freigabe, bestätigte Zusammenführung, Synonymsuche und alter Link mit Haupttag in Filter und Bild, Detailseite mit Haupttag. Testtags und Bildfeld wurden entfernt; Bestand wieder neun Tags, neun Zuordnungen, drei Indexzeilen für Bild 26. Die gemeinsame Abnahme bleibt offen. [Nachweis](../.local/evidence/tag-synonyms-live-acceptance-run2.log)

**Dabei behoben: leere Einträge nach einer Zusammenführung.** Die Zusammenführung leerte das Duplikat im Stichwortfeld, ließ aber sein Trennzeichen stehen. Die Korrektur in `dev/patches/fourcms-tags.php` baut das Feld aus den behaltenen Einträgen und ihren Trennzeichen neu auf. Die Tag-Prüfung deckt ein veröffentlichtes Bild mit dem Synonym hinter einem weiteren Tag, das ausstehende Bild, die Reihenfolge und den Suchindex ab und bestand auf PHP 8.4.28, 8.5.13 und 8.6.0. Die bestehende Demo speicherte `Demokontur 1208` ohne abschließendes Komma; Zuordnung, Synonym und Suchindex stimmten. [Nachweise](../.local/evidence/tag-merge-separator-verification.log)

**Historischer nächster Schritt, durch die aktuelle Architekturprüfung überholt.** I-16 wurde am 7. Dezember 2026 im sichtbaren Browser gemeinsam abgenommen (Galerie, Album 16, leerer Kommentarfeed). Das Kategorienpaket oben ist inzwischen vom Eigentümer abgenommen. Der Eigentümer hat den oben dokumentierten Umfang der Shell ausgewählt; als nächste Schritte bleiben benannte Slots/Controller, Medienoptionen und Benachrichtigungsrichtlinien vor der Umsetzung. Jede spätere Änderung unter `dev/patches` erfordert einen erneuten Lauf der betroffenen Prüfung auf allen drei Laufzeiten und anschließend `php dev/patch.php --apply` für die Demo.

**Geprüfter Umfang.** Die Tag-HTTP-Prüfungen bestanden einzeln auf PHP 8.4.28, 8.5.13 und 8.6.0. Unter PHP 8.5.13 wurden auch eine aktuelle Sicherung und ein Testarchiv im Format vor der Synonym-Erweiterung zurückgespielt. Migration 002 wurde nach privater Sicherung in der Demo angewandt. Die technische Prüfung ist von der gemeinsamen Abnahme getrennt dokumentiert. [Aktualisierung](UPDATING.de.md#zentrale-medien-tags)


**Kontaktformular: Versand im Harness belegt.** Zwei synthetische Mitglieder durchlaufen den regulären Einstieg über den Kontakt-Link im Empfängerprofil. Geprüft sind die Rechte von Gast, gesperrtem Konto, Mitglied und Administrator, die exakte Meldung bei leeren Feldern ohne Versand, die Abweisung eingeschleuster Kopfzeilen, die Erfolgsmeldung mit Rückkehr ins Empfängerprofil, genau eine im lokalen Testpostfach aufgefangene Mail mit Empfänger und Inhalt sowie ein unbekannter und ein gesperrter Empfänger, die mit der exakten Meldung abgelehnt werden und keine Mail erhalten. Bestanden auf PHP 8.4.28, 8.5.13 und 8.6.0; die Live-Demo bleibt ohne Mailtransport beim getrennt dokumentierten Fehlerpfad. Testkonten und Mails werden im `finally` entfernt.

Im Browser bestanden Chromium und Firefox bei 390 px (Deutsch, dunkel) und 1440 px (Englisch, hell und dunkel): verknüpfte Überschrift und Feldbeschriftungen, Tabulator vom Betreff zur Nachricht, native Prüfung gegen leere Nachricht, serverseitige Meldung mit erhaltenem Entwurf, kein waagerechter Überlauf und sichtbarer Rückweg zum Profil. Der Lauf nutzt `dev/tests/contact-form.cjs` mit `NODE_PATH=.local/tools/node_modules` (playwright-core 1.64.1 im ignorierten Werkzeugpfad), `BROWSER_BIN=/usr/bin/chromium` beziehungsweise `$HOME/.cache/ms-playwright/firefox-1555/firefox/firefox`. [Browser-Nachweis](../.local/evidence/contact-form-browser.log) · [Harness-Nachweis](../.local/evidence/contact-php84-run4.log)

### Gebündelte Abnahme · Vorschlag für den nächsten gemeinsamen Durchgang

Geprüfter Stand: `dca10dc` (7. Dezember 2026); die Belege je Bereich stehen im Oberflächenregister. Produktionsnachweise (Mail, Hosting, im Betrieb gemessene Spam-Wirkung) und eine optionale Live-Installation des WoltLab-Installers bleiben offen und blockieren die Abnahme der lokalen Funktionen nicht.

Diese Liste ist eine Abnahmeübersicht, nicht die aktuelle Arbeitsreihenfolge. Der Eigentümer hat das getestete Kategorienergebnis angenommen und den Umfang der gemeinsamen Shell ausgewählt. Vor einer Umsetzung bleiben benannte Slots/Controller je Route, genaue Medienoptionen und Benachrichtigungsrichtlinien für Empfänger/Lesestatus, Standardwerte, Zustellung und Aufbewahrung festzulegen. Frühere Bestätigungen bewahren und neue Punkte erst nach Bestätigung als abgenommen markieren. [Projektregeln](../AGENTS.de.md#arbeitspakete-beginnen-wieder-aufnehmen-und-abschließen)

1. **Tags und Stichwörter** – Synonyme und Zusammenführung (live gezeigt, `afbb35a`), Chips und Snackbar, Vorschläge bei Gedränge (I-18, `b9c9f7f`). Nachvollziehen: zwei Testtags am Demo-Bild speichern, im ACP-Tag-Editor das Synonym am Haupttag prüfen, Vorschau ansehen und bestätigen; danach in der Galerie nach dem Synonym suchen. Erwartet: Haupttag im Filter und am Bild, alter Tag-Link bleibt gültig, Testdaten wieder entfernt.
2. **Feeds** – I-16 ist gemeinsam abgenommen; keine offene Zeile.
3. **Medien und Freigabe** – Lazy-Vorschaubilder, Bildfreigabe, Dateiprüfung, Serverimport, Bildeditor. Nachvollziehen: ausstehendes Bild im ACP freigeben und in der Galerie prüfen; Ladeverhalten der Startseite beobachten; Dateiprüfung starten; Importvorschau öffnen. Erwartet: Freigabe erscheint, Berichte und Rückwege stimmen.
4. **Kategorien** – Das angenommene Darstellungs-/Aktionspaket wurde am 7. Dezember 2026 vom Eigentümer bestätigt. Der Seitentitel und der doppelte Add-Einstieg bleiben außerhalb des angenommenen Umfangs.
5. **Benutzer und Rechte** – Liste, Konto bearbeiten/löschen, Gruppen. Nachvollziehen: Konto bearbeiten und speichern (Rückweg und Meldung), Löschen mit Bestätigung, Gruppenrechte prüfen. Erwartet: „User edited“, Rückweg mit Zeilenanker, veralteter Entwurf wird abgewiesen.
6. **Einstellungen und System** – Einstellungen mit Suche, Wartungsaufträge, Sicherung/Wiederherstellung, Vorlagen, Plugins, Cache. Nachvollziehen: ACP → Einstellungen mit Feldsuche; ACP → Wartung → „Jetzt ausführen“; Sicherung exportieren; Vorlagenliste und Plugin-Seite öffnen. Erwartet: Treffer öffnen den Abschnitt, Aufträge melden ihr Ergebnis, Rückwege stimmen.
7. **Galerie** – Startseite, Detail, Suche, Alben, Lightbox, Upload, Profil, Kontaktformular, E-Cards, Anmeldung/Registrierung/Rücksetzen. Nachvollziehen: je Ansicht den regulären Einstieg nutzen, Fehler- und Leerzustände prüfen; Kontaktformular mit zwei Testkonten senden. Erwartet: Rückwege, Rechte und Rückmeldungen wie im Register.
8. **Einzelaktionsmatrix** – Sammelaktionen, Einzel- und ZIP-Download, Tag-Verfeinerung, Suchindex-Wartung, Abmelden. Nachvollziehen: je Aktion auslösen und Ergebnis prüfen; Abmelden mit altem Cookie wiederholen. Erwartet: Aktionen nur mit Recht, Belege einmalig verwendbar.
9. **Startseite konfigurieren (I-59)** – Einstellungen → Optik: Startseiten-Slider schalten und Paginierung prüfen. Nachvollziehen: Galerie öffnen; alter Link `section=navigation` leitet nach Optik um. Erwartet: nur Slider und Paginierung, keine Abschnittspositionen mehr (die liegen bei den Boxen). Belegt in der Demo und in Chromium/Firefox.
10. **Startseiten-Boxen (I-33, Stufe 1; Eigentümer verlangt Überarbeitung)** – Einstellungen → Boxen: Liste, Anlegen/Bearbeiten, direktes Aktivieren/Deaktivieren und Löschen. Der technische Ablauf ist auf drei Laufzeiten geprüft, aber der Eigentümer hat die Gesamt-UX als nicht gut genug bewertet. Die bestätigte Richtung trennt Inhaltsboxen, Linkmenüs, redaktionelle Seiten und responsive Shell; die erste Slotmenge umfasst öffentliche Inhaltsrouten, Quelle und Darstellung werden im Medien-Controller kombiniert. Stufe 1 nicht als abgenommen behandeln.
Die Demo zeigt derzeit Slider, Top-Bilder, neue Bilder und Kategorien aktiv; Zufallsbild und Konto bleiben inaktiv. Das ist der sichtbare Prüfstand, kein gespeicherter Standard.

11. **Einheitliche ACP-Listen (I-83, Stufe 1; Eigentümer verlangt Überarbeitung)** – Der Boxen-/Wartungs-/Tag-Pilot ist getestet, wurde aber ausdrücklich als kein ausreichendes einheitliches ACP bewertet. Der Kategorienablauf ist inzwischen umgesetzt, geprüft und vom Eigentümer abgenommen; Seitentitel und doppelter „Add categories“-Einstieg lagen außerhalb des Umfangs. Den alten Listenpilot nicht als fertiges/abgenommenes Designsystem verwenden.

Nutze das Oberflächenregister für Revision, Nachweise und offene Prüflücken je Punkt. Rechte-Matrix und visuelle Fokusprüfung des Kontaktformulars sind abgeschlossen (Harness, `dev/tests/contact-form.cjs`). Vorlagen sind live mit WoltLab verglichen; für die Registrierung bietet AnkerGames keine eigene Entsprechung, die dort verlinkte Registrierung gehört zum externen Chat. Lokale Funktionsnachweise liegen vor: Testpostfach für Kontakt und Kontowiederherstellung, lokale Sicherung und Wiederherstellung mit synthetischen Daten sowie Gastprüfung mit HTTP- und Browsertests. Echte produktive Zustellung, die Prüfung auf der Hosting-Zielumgebung und im Betrieb gemessene Spam-Wirkung bleiben als Produktionsnachweise offen und blockieren die Abnahme der lokalen Funktionen nicht.

### Wartung · Stand 7. Dezember 2026

Das Wartungscenter ist gruppiert („Anzeigen aktualisieren", „Suchindex", „System") und bietet „Alle fälligen ausführen". Es nutzt jetzt das gemeinsame Panel-/Tabellenmuster und sendet bei jeder Aktion ein CSRF-Token; „Alle fälligen ausführen" startet weiterhin nur fällige Aufträge und bleibt von WoltLabs Alle-aktualisieren-Ablauf zu unterscheiden (I-77). Der Suchindex ist ein resumierbarer Auftrag mit Fortschritt im Auftragsstatus. Die Fixture deckt Token, Sperre, fällige und deaktivierte Aufträge, Zähler, Cache, Suchindex, Ergebnis und „Alle fälligen" ab; Chromium und Firefox prüfen 320/1440 px in System, Hell und Dunkel mit Tastaturbedienung. Die `LIMIT 5`-Verdrängung ist ohne Schema gelöst (zwei Gruppen, Filter vor dem Limit, höchstens fünf sichtbar); die Worttabelle bleibt Entwurf. Die Referenzvergleiche mit angemeldeten WoltLab- und CrozzTube-Sitzungen sind erledigt (siehe Referenzvergleich oben). Der Menüeintrag „Wartung“ fehlte und ist jetzt in drei Sprachen vorhanden; die Seite ist über den regulären Einstieg erreichbar und der Patch-Manifest erkennt den bisherigen Stand als Vorversion. Der Kommentarzähler lief über diesen Einstieg mit Status ok, 1 ms und „changed: 0“. [Menüeintrag](../.local/evidence/maintenance-nav-verification.log) · [Lauf](../.local/evidence/maintenance-live-run.log)


### Gemeinsame Arbeitsweise · Stand 7. Dezember 2026

Die Übergabe bündelt drei Stränge. **Funktionsabdeckung:** Die [Funktionsmatrix](INVENTORY.de.md) ist eine grobe Bereichsübersicht; die einzelne Aktion mit Originalverhalten, Ist-Stand, Referenz, Entscheidung, Prüfstand, Revision und offenen Teilen wird im [Oberflächenregister](SURFACES.de.md) und im [Projektstatus](PROJECT-STATUS.de.md) geführt. Statusstufen sind getrennt: erfasst, verglichen, entschieden, umgesetzt, getestet, vom Eigentümer abgenommen. Belegt sind Tag-Verwaltung inklusive Synonymen, Galerie-Suche mit entfernbarem Filter, Stichwort-Chips mit Snackbar, RSS, Lazyload, Wartungsaufträge mit Suchindex und die Vorschlagsgruppen. **Vergleich und Gestaltung:** ACP-Abläufe wurden gegen WoltLab-Quellen und das CrozzTube-ACP geprüft, soweit ohne Anmeldung erreichbar; Galerie-Abläufe gegen AnkerGames, PortWatch und den WoltLab Plugin Store. Fehlende Entsprechungen und nicht geprüfte Zustände stehen in den jeweiligen Abschnitten. **GitHub und Qualität:** Ziel ist `benjarogit/4cms`, Upstream bleibt unverändert; Standardbranch `master`, lokale Arbeit auf `suite`, Push gesperrt. Issues, PRs, Workflows und Einstellungen ändern sich nur mit ausdrücklicher Freigabe. Beide Changelogs werden je Paket geführt; Nachweise sind an die geprüfte Revision gebunden.

**Nächster Prüfblock.** Der Eigentümer hat Zielrouten, Quellen-/Darstellungsmodell, User-Menü-/Inhaltsbox-Aufteilung, zwei Benachrichtigungsereignisfamilien samt vollständiger Listen-/Lesebedienung sowie Suchintegration ohne Semantikänderung ausgewählt. Vor Implementierung noch benannte Slots und Controller je Route, konkrete Medienoptionen sowie Empfänger-/Leseregeln, Benachrichtigungsstandardwerte, Zustellung und Aufbewahrung vereinbaren. Der aktuelle WoltLab-ACP-Boxlistenaufruf verlangt erneut Anmeldung; der frühere Live-/Quellvergleich bleibt dokumentiert. Die vorherige Boxen-Stufe und der einheitliche ACP-Pilot sind weiterhin nicht als fertiges Design akzeptiert.

**Offene Punkte · nach Zuständigkeit getrennt.**

- **I-18:** Die Gruppenlösung ist lokal umgesetzt und getestet (`b9c9f7f`, PHP 8.4/8.5/8.6, Chromium/Firefox). Die gemeinsame Demo-Abnahme dieses Vorschlagsverhaltens fehlt. Eine Worttabelle ist ein optionaler späterer Ausbau bei nachgewiesenem Bedarf und derzeit keine Freigabefrage und kein Blocker.
- **WoltLab:** Der vorhandene angemeldete QA-Tab wurde nur lesend verwendet; Stack nicht starten oder verändern. Diese Kategorienprüfung öffnete Artikelliste, Editor/Anlageformular sowie Boxen- und Menüliste. Es gibt dort eine Artikelkategorie und keine Medienkategorien, daher war kein gespeichertes Umordnen/Verschieben beobachtbar. Die 6.3-Node-Tree-Quelle beschreibt eigenen Griff und eine gemeinsame Speicheraktion, ist aber kein Laufzeitnachweis. Weitere Live-Beobachtungen stehen unten. Der CrozzTube-Vergleich ist abgeschlossen (`d3cf133`, `SURFACES`, `reference-comparison-2026-12-07.log`).
- **GitHub:** Lokale Vorbereitung ist erlaubt und liegt vor (`.local/pr-draft-suite.md`); nur die externe Veröffentlichung und Änderungen am öffentlichen Repository brauchen die vereinbarte Freigabe. Die Push-Sperre bleibt bestehen.


### Referenzvergleich · Stand · 7. Dezember 2026

**CrozzTube ist live verglichen** (angemeldet): Content mit Filterleiste, „More Filters", Reset, Massenaktionen und Leerzustand; Reports mit Tabs, Filtern und Review-Queue; Website-Konfiguration mit gruppierten Abschnitten und Vorschau. Belege: `d3cf133`, `SURFACES`, `.local/evidence/reference-comparison-2026-12-07.log`. Die frühere Meldung „Anmeldung nötig" ist historisch.

**WoltLab ist live verglichen** (7. Dezember 2026, nur lesend): Einstieg über das WSC-Lokal-Dashboard `http://127.0.0.1:9099/` → Projekt `shr1nkr-qa` → „ACP öffnen“. Der Tab war angemeldet; keine Zugangsdaten gelesen oder protokolliert. Beobachtet: Medienliste mit „Hochladen“, Filter und Leerzustand; Tag-Liste/Editor; Benutzerliste mit Schnellsuche/Filtern; Artikelkategorien-Baum mit einem Eintrag, Aktivierung und Optionen; leere Medienkategorienliste; Kategorie-Editor/Anlageformular; getrennte Boxen- und Menüliste; Konfiguration, Templates, Dashboard, Systemüberprüfung, Mail und Statistiken. „Kategorie wählen“ im Editor wechselt den bearbeiteten Datensatz; das Feld „Übergeordnete Kategorie“ setzt die Hierarchie. Wegen nur eines Eintrags ließ sich in dieser Live-Liste kein gespeicherter Umzug oder Geschwister-Sortieren prüfen. Die 6.3-Quelle `CategoryNodeTreeView` nutzt einen eigenen Griff und eine gemeinsame Speicheraktion; der Online-Benutzer-Controller unterstützt Footer-Positionen. Der 6.3-Artikel zum Kopf/Fuß beschreibt Layoutvarianten, mobilen Drawer und kompakte Footer-Boxen. Keine Entsprechung in dieser QA-Instanz: Kommentarmoderation, Sicherungsansicht und Galerie-Modul. Der Installer bleibt Quellbeleg; eine Live-Installation erfordert eine separate Instanz. Nachweise: `SURFACES`, `.local/evidence/reference-comparison-woltlab-2026-12-07.log`, `.local/evidence/woltlab-box-header-footer-2026-12-07.log`. Den Launcher findest du oben; QA-Stack nicht verändern.

### Scope-Entscheidung · 7. Dezember 2026

4cms ist ein Dev-Build auf dem Weg zum ersten Release und richtet sich ausschließlich an **Neuinstallationen**. Bestandsdaten werden nicht übernommen, es gibt keine Abwärtskompatibilität und keinen Datenbank-Migrationspfad für vorhandene Galerien. Neue Tabellen und Spalten gehören direkt in das frische Schema; Wiederherstellungs- und Umstiegsproben für Altdaten entfallen. Die bisherigen Upgrade-Hinweise in [UPDATING](UPDATING.de.md) bleiben als historischer Stand markiert, bis sie in einem eigenen Aufräumschritt entfernt werden. Diese Entscheidung hat der Eigentümer am 7. Dezember 2026 getroffen.

### Verbindliche Projektkoordination mit Orqen

Nutze Orqen beim Start jedes Arbeitspakets und bei der Wiederaufnahme nach einer Unterbrechung. Starte im 4cms-Checkout `python3 -I -B ~/.agents/skills/orqen/scripts/run.py project-handoff "$PWD" --task "<konkreter Auftrag>"`. Gleiche die ausgegebenen Projektreferenzen mit den Projektregeln, der Ideenliste, dem Status und den Nachweisen ab. Führe die Übergabe nach Code- und Dokumentänderungen mit den betroffenen Pfaden erneut aus. Verwende die vorhandenen 4cms-Prüfwerkzeuge und bei riskanten Änderungen eine unabhängige Prüfung. Für 4cms meldet Orqen zum Zeitpunkt dieser Übergabe keinen eigenen Adapter. Der allgemeine Bericht unterstützt die Arbeit. Ausgeführte Tests und die Live-Abnahme brauchen weiterhin eigene Nachweise.

### Ziel und Arbeitsweise

- **Produkt und Veröffentlichung.** 4cms ist ein inoffizielles Community-Upgrade für separat bezogenes 4images 1.11. Die zwei besprochenen Installationswege verwenden ein geprüftes Originalarchiv für eine Neuinstallation oder setzen auf einem passenden 4images-Ausgangsstand auf. Eine umfassende Migration individuell modifizierter Altinstallationen bleibt eine Entscheidung unter I-55. Bewahre Namen, Hinweise und Lizenzbedingungen des Originals. Projekt-Issues und PRs gehören ausschließlich in den Fork `benjarogit/4cms`. Für eine Veröffentlichung ist die Zustimmung des Nutzers erforderlich. [Projektregeln](../AGENTS.de.md) · [Integration](INTEGRATION.de.md)
- **Design und Funktionsabläufe.** Für das Tabler-ACP dienen WoltLab ACP und CrozzTube ACP als Referenzen. Für den Aufbau der Flowbite-Galerie dienen AnkerGames und PortWatch, ergänzt durch den WoltLab Plugin Store, wo er passt. CrozzTube bildet die gemeinsame visuelle Richtung. Unterstütze System, Hell und Dunkel. Halte wiederkehrende Bedienelemente konsistent und platzsparend. Prüfe Tastatur, Touch und schmale Ansichten. Gehe jede Funktion von ihrem regulären Einstieg bis zum gespeicherten Ergebnis durch, einschließlich der Auswirkungen zwischen ACP und Galerie. Besprich Zweck, Referenz und Änderungen, bevor neue Vorschläge in die Umsetzung gehen. [Oberflächenregister](SURFACES.de.md)
- **Technik und Nachweise.** PHP 8.4 ist die Untergrenze. Prüfe 8.4, 8.5 und 8.6 getrennt. Refactore die betroffene PHP-Logik, wo der Funktionsablauf davon profitiert. TypeScript wird schrittweise eingeführt. Ausgeliefert werden die gebauten Dateien. Verwende die bestehende Compose-Demo `fourcms-dev` unter `4cms.localhost:8411`. Ihre PHP-8.5-Instanz und Datenbank liefen bei der Übergabe. Halte Originale, Zugangsdaten, Sicherungen und lokale Nachweise privat. Dokumentiere Revision, Prüfungen und Nutzerabnahme getrennt, räume temporäre Testdaten auf und führe beide Changelogs. [Projektstatus](PROJECT-STATUS.de.md) · [Changelog](../CHANGELOG.de.md)

### Was bei der Modernisierung umgesetzt werden soll

- **ACP.** WoltLab ACP liefert Anregungen für Informationsarchitektur, kompakte Verwaltungslisten und Formulare, klare Rückmeldungen sowie vollständige Medien- und Berechtigungsabläufe. CrozzTube ACP ist Referenz für verständliche Gruppierung, Aktionen am Eintrag und visuelle Hierarchie. Die Kategorieverwaltung soll tiefe Bäume, Hoch- und Herabstufen, Drag-and-drop und eine explizite Verschiebeaktion abdecken. Ziel, Rechte und Rückmeldung gehören sichtbar zum betroffenen Eintrag. Aktionen müssen per Tastatur und Touch zuverlässig erreichbar sein. Listen, Kacheln, Tabs oder Akkordeons je nach Aufgabe einsetzen. Einstellungen, Upload-Stapel, Moderation, Benutzerverwaltung und Wartung jeweils als vollständigen Ablauf prüfen.
- **Galerie.** AnkerGames dient als Referenz für die Struktur von Katalog, Spotlight, Einstiegen zum Entdecken und Detailseiten. PortWatch liefert Ideen für kompakte Informationen und kontextnahe Aktionen. Der WoltLab Plugin Store ergänzt den Vergleich bei Katalogansichten, Kategorien, Details und Funktionen wie Bewertung oder RSS. Die CrozzTube-Optik ist die visuelle Richtung für 4cms. Startseite, Alben und tief verschachtelte Unteralben, Detailseiten, Suche, Ranglisten, Merkliste, Uploads und weitere Galeriezustände prüfen. Sinnvolle Raster, kompakte Listen und große Vorschauen konsistent gestalten. Auch lange Titel brauchen gleichmäßige Kartenhöhen. Overlays und Badges dort einsetzen, wo sie Information liefern und die Hauptaktion klar erkennbar bleibt.
- **Code und Bedienung.** Jede Funktion als Ganzes modernisieren. Datenmodell und PHP prüfen, gemeinsame Logik in ACP und Galerie wiederverwenden und mögliche Auswirkungen auf die Performance messen. TypeScript nach I-62 schrittweise dort einführen, wo die betroffene Browserlogik davon profitiert. Passende Formularelemente, sichtbaren Tastaturfokus, lesbare Kontraste und dezente Bewegung vorsehen. Kurze Rückmeldungen per Snackbar, dauerhafte Fehler und Ergebnisse am betroffenen Bereich anzeigen. Gestaltung und Bedienmuster wiederverwenden. Für die Demo minimalistische synthetische Medien, verschachtelte Kategorien sowie leere, gesperrte und weitere relevante Zustände mit unterschiedlich langen Titeln nutzen.
- **Größere Ideen.** Modulare Boxen, konfigurierbare Startseiten-Slider und Platzierung, Plugin-Verwaltung, geplante Aufgaben, die gesamte an WoltLab orientierte Upload-Pipeline, Bildverarbeitung und Wasserzeichen sowie Suche und Betrieb mit der Ideenliste verknüpfen. Der Nutzer möchte von kleinen, sinnvollen Grundlagen zu größeren Vorhaben gehen und jede bestehende Funktion vollständig betrachten, bevor Erweiterungen ausgewählt werden. Die komplette Sammlung mit neuen Nutzernotizen bleibt in der Ideenliste. [Ideenliste](IDEEN.md)

### Bisheriger Umfang und offene Entscheidungen

Vorhanden sind unter anderem ACP-Tag-Verwaltung und Datumsfelder, Kategorieverschiebung und Sortierrückmeldung, Galeriesuche und einzeln entfernbare Filter, Bildbewertung, Merkliste und Sammel-ZIP, Vorschau-Reparatur und Verkleinerung, WebP-Vorschauen, Serverimport, bestätigte IPTC-Nachweise, Kontext bei der Bildfreigabe sowie Kommentar-Editor und Gastprüfung. Die Prüfungen und Abnahmen sind je Funktion unterschiedlich. Eine abgenommene Teilverbesserung belegt nur ihren besprochenen Umfang. [Projektstatus](PROJECT-STATUS.de.md) · [Entscheidungen](IDEEN.md#entscheidungen-und-gesprächsvorschläge)

I-16 RSS steht nach den kontextbezogenen Links und dem Kopieren der Adresse. Die gemeinsame Feed-Erzeugung und die kontextbezogene Platzierung sind besprochen und brauchen ihren eigenen Umsetzungs- und Abnahmeschritt. Der Suchindex bleibt ein Cronjob-Kandidat unter I-12. Slider und Boxensystem stehen unter I-32, I-33 und I-59. Vor dem nächsten Thema zuerst die freien Notizen des Nutzers in `docs/IDEEN.md` lesen. Die Datei enthält eigene Änderungen des Nutzers außerhalb der letzten Commits. Sie bleiben erhalten und ergänzen die Bestandsaufnahme der Funktionen. [Ideenliste](IDEEN.md)

Tag-Synonyme

Revision `571e1df` ergänzt alternative Namen und die ausdrückliche Zusammenführung im bestehenden Tag-Editor. Auf der Demo mit PHP 8.5.13 wurde der ACP-Ablauf per authentifiziertem HTTP und die Galeriesuche im integrierten Browser geprüft. Die gemeinsame Vorführung fand am 7. Dezember 2026 auf der Demo statt; Testtags, Vorschau, bestätigte Zusammenführung, Galeriesuche und die gesicherte alte Adresse wurden sichtbar geprüft und die Testdaten entfernt. Revision `afbb35a` behebt zusätzlich das stehen gebliebene Trennzeichen im Stichwortfeld; die Tag-Prüfung bestand auf PHP 8.4.28, 8.5.13 und 8.6.0. Das Referenz-ACP war beim erneuten Aufruf nicht erreichbar; der Synonymvergleich stützt sich auf die frühere Beobachtung und den WoltLab-Quellcode. [Oberflächenvergleich](SURFACES.de.md#tag-synonyme) · [Abnahme](../.local/evidence/tag-synonyms-live-acceptance-run1.log) · [Korrektur](../.local/evidence/tag-merge-separator-verification.log)

RSS-Feeds abonnieren

Nach der Abnahme der Gastprüfung steht der bestehende RSS-Einstieg zur Besprechung. Auf Demo-Revision `c75897e` lieferten die Fußlinks der Galerie, des Albums und des Bilds RSS 2.0 mit ihrem jeweiligen Umfang. Vorgeschlagen sind eine kontextbezogene Beschriftung und eine Kopieraktion für die Adresse. [Beobachtungen](SURFACES.de.md#rss-feeds-abonnieren) · [Lokaler Prüfnachweis](../.local/evidence/rss-subscribe-next-live.log)

Revision `6311ffb` ergänzt die kontextbezogene Beschriftung und die Kopieraktion. Sie kopiert die vorhandene Link-Adresse und bestätigt das erfolgreiche Schreiben in die Zwischenablage per Snackbar. [Prüfung](../.local/evidence/rss-subscription-verification.log)

Spamprüfung beim Gastkommentar

Nach der Abnahme des Kommentarformulars steht die bestehende Gastprüfung zur Besprechung. Auf Demo-Revision `20a4562` wurden das Erneuern des Bildes und die erhaltene Vorschau vor dem Absenden geprüft. [Beobachtungen](SURFACES.de.md#spamprüfung-beim-gastkommentar) · [Lokaler Prüfnachweis](../.local/evidence/comment-captcha-next-live.log)

Die beschlossene Änderung für Gäste ist auf Revision `33dd66a` umgesetzt. Sie verwendet die bestehende Einstellung für die Kommentarprüfung, erhält den Entwurf und prüft die Antwort erst beim Absenden. [Prüfung](../.local/evidence/guest-comment-check-verification.log)

Kommentarformular in der Galerie

Auf Demo-Revision `847dae4` (PHP 8.5.13) wurden das bestehende Kommentarformular und der Editor von AnkerGames ohne Absenden geprüft. Revision `bae0e98` setzt direkte Formatierung und Vorschau um. Browser- und PHP-Prüfungen stehen im Prüfnachweis. Zitate und Spoiler sind eigene Ideenlisteneinträge. [Beobachtungen](SURFACES.de.md#kommentarformular-in-der-galerie) · [Lokaler Prüfnachweis](../.local/evidence/comment-composer-next.log) · [Prüfung](../.local/evidence/comment-composer-verification.log)

Revision `4a6ca60` rendert die Vorschau direkt in der Seite, nachdem der integrierte Browser einen leeren Rahmen zeigte. Der Entwurf blieb unveröffentlicht. [Nachweis zur Korrektur](../.local/evidence/comment-preview-fix-verification.log)

Sichtbarkeit bei der Bildfreigabe

Revision `95f1ddb` bestimmt die Zielgruppe der Prüfliste mit denselben geerbten Albumrechten und dem aktuellen Bildrecht wie die Galerie. Die Liste liest die IPTC-Bestätigung und gleicht sie mit der aktuellen lokalen Datei ab. Sie zeigt den Status, ohne eingebettete Nachweiswerte auszugeben. Separate HTTP-Prüfungen bestanden auf PHP 8.4.28, 8.5.13 und 8.6.0. Die Orqen-Prüfung verglich die Galerierechte und den reinen Leseablauf. [Demo-Beobachtungen](SURFACES.de.md#bildfreigabe-nach-nutzer-uploads) · [Laufzeiten und Nachweise](../.local/evidence/moderation-approval-verification.log)

Bestätigte Bildnachweise

Code-Revision `bade6c8` wurde in der bestehenden Demo geprüft. Beide Bildtabellen brauchen ihre Nachweisspalte. Galerie-Beleg, Detailvorlage und ACP-Komponenten gehören beim Ausrollen zusammen. Eine Bestätigung vor der Moderation wandert in den veröffentlichten Eintrag. Geht die Moderation voraus, bleibt der alte Upload-Beleg ohne Freigabe und der aktuelle Vorschlag kann im ACP-Bildeditor bestätigt werden. Die Nachweise enthalten Revision, Laufzeiten, lokale Screenshots und Dateiprüfsummen. [Prüfung](PROJECT-STATUS.de.md#bestätigte-bildnachweise) · [Nachweisindex](../.local/evidence/image-credit-verification.log)

Vorschaubilder beim Serverimport

Die moderne Ordnerprüfung zeigt den Vorschaustatus vor der Auswahl. Die gemeinsamen Galerie-Vorgaben gelten für ausgewählte Dateien ohne passende Vorschau, sofern die Erzeugung aktiv ist. Die erzeugten Dateien nutzen die vorhandene Rücknahme des Bildimports. Der klassische Import behält IPTC- und Zusatzfelder und sperrt Änderungen an Originalbildern. [Prüfung](PROJECT-STATUS.de.md#vorschaubilder-beim-serverimport) · [Geprüfte Revision und Nachweise](../.local/evidence/import-previews-verification.log)

Vorschaubilder und Originale getrennt verkleinern

Der ACP-Standardeinstieg übernimmt die Einstellungen für Vorschaubilder. Die Originalwartung hat eine eigene Prüfung mit Hinweis darauf, welche Anzeige- und Downloaddatei ersetzt wird. Schreibaktionen brauchen das bestehende private Wiederherstellungsverzeichnis. Der direkte Link zur Originalprüfung bleibt beim Anmelden erhalten. [Prüfung](PROJECT-STATUS.de.md#vorschaubilder-und-originale-getrennt-verkleinern) · [Live-Durchlauf](../.local/evidence/resizer-mode-live.log) · [Geprüfte Revision und Prüfsummen](../.local/evidence/resizer-mode-verification.log)

WebP-Vorschauen in der Galerie

Spiele das Galeriestylesheet, den Header, die gemeinsame Verarbeitung und die Vorschauroute zusammen ein. Uploadformat und Downloadlinks der Originale bleiben gleich. Die Route verwendet kleinere WebP-Ableitungen, sofern GD sie erzeugen kann. Die Dateien liegen im vorhandenen geschützten Anwendungscache und lassen sich mit der ACP-Cache-Aktion entfernen. Jede Karte behält die bisherige Vorschau als Rückfall. [Prüfung](PROJECT-STATUS.de.md#webp-vorschauen-in-der-galerie)

Code-Revision `9d26228` wurde in der bestehenden Demo über die normale Galerienavigation und die Kopfsuche geprüft. Die Nachweise stehen im [Live-Durchlauf](../.local/evidence/webp-live-browser.log) und im [Test bei 320 Pixeln](../.local/evidence/webp-mobile.log). Separate HTTP-Tests prüften Uploads und Bildrechte unter PHP 8.4.28, 8.5.13 und 8.6.0. Die Paketprobe prüfte Integration aus dem Originalarchiv, Einspielen und Rücknahme. Lasttests mit großen Galerien und das spätere Release-Hosting stehen noch aus.

Filter an Suchtreffern entfernen

Das Formular der aktiven Filter sendet einen geschützten POST mit der Referenz der angezeigten Suche. Der Server entfernt das gewählte Kriterium aus gespeicherter Abfrage und Formularwerten, erzeugt eine neue Referenz und führt zur Überschrift auf Seite eins. Beim letzten Kriterium öffnet sich das Suchfeld. Die anschließende Verfeinerung übernimmt die Seitengröße der aktuellen Treffer. Veraltete Aktionen führen zum Suchformular. Erweitertes Formular und Profilbereich bleiben verfügbar. Nachweise unter `.local/evidence/search-remove-filters-*`. [Prüfung](PROJECT-STATUS.de.md)

Suchfeld in der Galerie-Kopfzeile

Das reguläre Formular bleibt in einem nativen Klappbereich. Der Browser fragt Titelvorschläge mit kurzer Verzögerung ab, verwirft veraltete Antworten und hält die vollständige Suche bei Fehlern verfügbar. Die Suchroute verwendet ihre bestehende Sitzung. Sie prüft beide Sichtbarkeitsregeln für Alben und Bilder anhand der erlaubten Kategorien. Medien müssen aktiv sein. Die Vorschau stammt aus dem Thumbnail-Ordner der Kategorie. Änderungen an den Ergebnisfiltern vorab mit dem Eigentümer anhand des Ablaufs mit Album und Tag besprechen. Nachweise liegen unter `.local/evidence/header-image-search-*`. [Prüfung](PROJECT-STATUS.de.md)

Suchindex-Fortschritt

Der Browser sendet die vorhandenen geschützten POST-Formulare. Nach jeder bestätigten Antwort aktualisiert er Statuskarte und Zähler auf derselben Seite. Die Fortschritts-Snackbar erscheint nur außerhalb des sichtbaren Zählers. Beim Anhalten während einer Anfrage darf der laufende Stapel fertig werden. Die Pause wird mit dem danach gültigen Cursor gespeichert. Fehlt die Antwort, liest das ACP den gespeicherten Stand und wartet auf eine manuelle Fortsetzung. Die serverseitig gerenderten Formulare bleiben verfügbar. Nachweise und geprüfte Revision liegen unter `.local/evidence/search-index-progress-*`. [Prüfung](PROJECT-STATUS.de.md)

Fehlende Vorschaubilder reparieren

Die Standardaktion verwendet dieselben wirksamen Vorgaben wie der Galerie-Upload. Wurden die Vorgaben geändert, muss der Prüfbericht neu erstellt werden. Sonderwerte gelten für den jeweiligen Auftrag. Kategoriesperre, Quellnachweis und Prüfung der Vorschauzuordnung sichern das Schreiben. [Prüfnachweise](PROJECT-STATUS.de.md#fehlende-vorschaubilder-reparieren)

Einzel-ZIP-Downloads entfernt

Rendercode, Galerievorlagen und Downloadroute gemeinsam einspielen. Der Original-Download und das ZIP der Merkliste bleiben verfügbar. Alte Einzel-ZIP-Links für sichtbare und herunterladbare Medien liefern HTTP 410 mit einem Rückweg zum Bild. [Prüfnachweise](PROJECT-STATUS.de.md#einzel-zip-downloads-entfernt)

Merkliste und ZIP-Anzahl

Der [Projektstatus](PROJECT-STATUS.de.md#merkliste-und-zip-anzahl) enthält die Live-Prüfung. Merkliste und ZIP-Endpunkt verwenden dieselbe Auswahl nach Dateien und Rechten. Geänderte Routen und Galeriedateien gemeinsam einspielen. Bestehende Einträge bleiben erhalten. Benannte Listen sind weiterhin als Idee I-35 erfasst.

Bild am Titel bewerten

Sternauswahl, Durchschnitt, Stimmenzahl und Rückmeldung stehen im Titelbereich. Das native Formular behält Tastaturbedienung, Pflichtauswahl und ausdrückliches Absenden. Die Demo prüfte gespeichertes Ergebnis, Neuladen, Vorschaubadge, Stimmenzahl in der Rangliste und die Gastansicht ohne Stimmrecht. Vorlagenänderungen und Stylesheet-Version werden gemeinsam eingespielt. Nachweise und Laufzeitprüfungen stehen im [Projektstatus](PROJECT-STATUS.de.md#bildbewertung-am-titel).

Galerielink an einer Kategoriezeile kopieren

Im Kategoriemenü lässt sich jetzt der Galerielink kopieren. Erst nach erfolgreichem Schreiben in die Zwischenablage erscheint der Hinweis für drei Sekunden. Die Kopieradresse enthält die Kategorie und gegebenenfalls die Sprache. Bei einem Fehler steht sie zur manuellen Übernahme bereit. Vor dem Einsatz des Statushinweises für weitere Aktionen den Pilotbetrieb mit dem Eigentümer durchgehen. Live-Nachweise, die drei Prüflaufzeiten und die Revision stehen unter `.local/evidence/category-gallery-copy-*`. [Prüfung](PROJECT-STATUS.de.md)

Abschluss des Suchindex-Neuaufbaus

Der letzte erfolgreiche Stapel stellt einen einmaligen Beleg in der jeweiligen ACP-Sitzung aus. Der passende GET-Aufruf verbraucht ihn unabhängig vom abgeschlossenen Vorgang auf der Statuskarte. Suchindex und Kategorien-ACP nutzen ein gemeinsames Snackbar-Stylesheet. Die Fortschrittsanzeige und ihre Prüfung sind oben dokumentiert. Quellrevision, Laufzeitprüfungen und Browserbeobachtungen stehen unter `.local/evidence/search-index-completion-*`. [Prüfung](PROJECT-STATUS.de.md)

Bestätigung nach einem Kategorieumzug

Dieselbe Bestätigung an der Zeile gilt beim Umsortieren. Nach der Anzeige entfernt der Browser den einmaligen Belegparameter. Verwendete Links leiten ohne Meldung weiter und behalten den gültigen Zeilenanker oder öffnen den Inhaltsanker. Beide Abläufe wurden live in der vorhandenen Demo geprüft. Quellrevision und kompakte Nachweise stehen unter `.local/evidence/category-order-feedback-*`. Vor der Übernahme in weitere Bereiche die Darstellung mit dem Eigentümer durchgehen. [Live-Vergleich](SURFACES.de.md) · [Prüfung](PROJECT-STATUS.de.md)

Nach erfolgreichem Wechsel der Oberkategorie öffnet sich der gespeicherte Zielpfad und der einmalige Beleg steht unter der verschobenen Zeile. Bei korrigierbaren Konflikten zeigt das ACP den aktuellen Baum und öffnet die Auswahl erneut. Wenn Ziel oder Position fehlen, beginnt der Entwurf am gespeicherten Ort. Die bestehende Demo steht auf „Architektur › Bögen und Treppen › Passstraßen“. Vor der nächsten Änderung an der Kategorieverwaltung den kompakten Beleg mit dem Eigentümer durchgehen. [Prüfung](PROJECT-STATUS.de.md)

ACP-Editoren für genaue Zeitpunkte

Die Formulare für veröffentlichte und wartende Bilder, Kommentare und Konten verwenden ihre vorhandenen Feldhelfer für die native Datum-Uhrzeit-Eingabe. Die gemeinsame Normalisierung verarbeitet Browserwerte mit und ohne Sekunden. Die Speicherregeln und Zeitzonen der jeweiligen Editoren gelten weiter. Der vorhandene Installationstest prüft native Felder, Speichern und Wiederöffnen. Browsernachweise und Revision liegen unter `.local/evidence/acp-timestamp-*`. [Editorvergleich](SURFACES.de.md) · [Prüfung](PROJECT-STATUS.de.md)

ACP-Kalenderfilter für Bilder und Kommentare

Der gemeinsame Helfer verwendet für Tagesgrenzen die Zeitzone und den Anzeigeversatz der Listen. Er bildet Kalendertage auf Zeitstempelintervalle mit ausschließender Obergrenze ab. Uhrzeiten in bestehenden Links behalten ihre ausschließenden Grenzen. Für genaue Kommentarfilter gilt weiterhin die Zeitzone der Datenbanksitzung wie im Kommentarformular. Beide Editoren erlauben weiterhin genaue Zeitstempel. Der Datumsfiltertest deckt beide Listeneinstiege, einseitige Zeiträume, lokale Zeitumstellungen, Feldprüfung und bestehende Uhrzeit-Links ab. [Projektstatus](PROJECT-STATUS.de.md)

Das Benutzerverzeichnis übergibt beide Feldpaare an denselben Datumshelfer. Bei weiteren Änderungen an Filtern und Anzeige bleiben die POST-Suche und ihre Sitzungsreferenz die Grundlage für Blättern und Rücksprung.

Zentrale Medien-Tags

Die bestehende Entwicklungsinstanz verwendet das zentrale Tag-Schema. Die ID dient dem exakten Filter und bleibt beim Umbenennen erhalten. Trigger erhalten die Kompatibilität mit den bisherigen Schreibpfaden für Medien. Die Umbenennung aktualisiert den zentralen Namen, die Medienfelder und den betroffenen Suchindex in einer Transaktion. Die Neuinstallation richtet das Schema ein. Die ursprüngliche und die migrierte Datenbanksicherung sowie der Sicherungspunkt der geänderten Dateien liegen im privaten Aktivierungsverzeichnis. Vor Abschluss die drei Bedienabläufe gemeinsam mit dem Eigentümer abnehmen. [Prüfung](PROJECT-STATUS.de.md) · [Aktualisierung](UPDATING.de.md#zentrale-medien-tags)

Der ACP-Menüpunkt „Tags“ enthält Übersicht und Formular. Die Übersicht zeigt zunächst die Anlage. Die Zeilenaktion wechselt im selben Formular zur Umbenennung und lässt die gefilterte Liste darunter stehen. Die Vorschau lässt sich mit dem vorhandenen Entwurf überarbeiten. Eine exakte Auswahl folgt dem umbenannten Tag. Prüfe mit dem Eigentümer den vollständigen Ablauf vom Menü über Anlage und Bildzuordnung bis zur exakten Suche und Umbenennung. [Ansichtenregister](SURFACES.de.md)

Oberalben auf Medienkarten

Die gemeinsame Bildausgabe bestimmt den Oberalbenpfad für jede Karte neu. Die separate Ranglistenausgabe verwendet dieselbe Hilfsfunktion. Sie nutzt den auf Leserechte geprüften Galeriepfad und lässt die zweite Zeile weg, wenn der Pfad verborgen ist. Vorschaubilder und Ranglisten verlinken das Album der jeweiligen Karte. Ein eigener Anzeigewert sorgt dafür, dass auch ein Oberalbum mit dem Namen `0` erscheint. Kompakte Ansichten kürzen die zweite Zeile optisch, und der Link enthält den vollständigen Text. Nachweise unter `.local/evidence/card-album-context-*`.

Albenpfade in Ranglisten

Das Ranglistenformular verwendet dieselben nach Berechtigungen gefilterten Auswahloptionen wie die übrige Galerie. Der Ranglistencontroller ermittelt die zulässigen Album-IDs und den Sichtbarkeitsstatus. Startseitenrubrik und Detailnavigation der Rangliste nutzen dieselben zulässigen IDs. Bei den Ergebnissen erscheint derselbe auf Leserechte geprüfte Pfad wie in der Pfadnavigation. Bei einem nicht verfügbaren Album bleibt der allgemeine Eintrag ausgewählt. Die bisherigen Ranglistenregeln gelten für die Auswahl genau eines Albums, die Treffergrenze sowie die Adressen für Kennzahlen und Rückwege. Nachweise unter `.local/evidence/ranking-album-scope-*`.

Suchbereich der Albumauswahl

Das moderne Suchformular verwendet die native Optionsliste aus dem nach Berechtigungen gefilterten Galeriebaum. Beim Rendern der Suche wählt der Galeriekontext das gespeicherte Album aus. Die Suchübersicht verwendet den auf Leserechte geprüften Pfad. Wenn eine direkte Freigabe den Zugriff auf das gewählte Album erlaubt und ein Vorfahr gesperrt ist, führt das Formular das gewählte Album allein auf und die Übersicht zeigt nur seinen Namen. Das Formular sendet weiterhin die Kategorie-ID. Suchlogik und Einbeziehung der Unteralben bleiben erhalten. Ältere Vorlagen behalten ihre Albumauswahl. Nachweise unter `.local/evidence/search-album-scope-*`.

Exakter Tag im Suchformular der Galerie

Das bestehende Formular sendet das geprüfte Token für den exakten Tag nur, solange das Kästchen aktiviert ist. Bei abgewähltem Kästchen fehlt das Token. Der vorhandene Suchcontroller baut die Suche dann aus den übrigen übermittelten Kriterien auf. Der Server maskiert die vollständige Beschriftung einschließlich der geschweiften Klammern, die das Vorlagensystem verwendet. Bei langen Tags ist die sichtbare Beschriftung auf zwei Zeilen begrenzt. Suchübersicht und zugänglicher Name des Kästchens enthalten den vollständigen Namen. Nachweise unter `.local/evidence/search-tag-refinement-*`.

Antwort und Sitzungsverarbeitung bei nicht verfügbaren Galeriedetails abschließen

Die Ansicht für nicht verfügbare Bilder wird innerhalb einer Funktion gerendert. Der eingebundene Originalfooter erhält jetzt die Datenbank-, Zeitmessungs- und Kompressionsvariablen der Anfrage. Er schließt die Verbindung und beendet die aktuelle Sitzungsverarbeitung auf dem bestehenden privaten 404-Pfad. Die Installer-Prüfung ruft ein gesperrtes Medium per GET und HEAD auf. Sie prüft die privaten 404-Header, das vollständige HTML der GET-Antwort und das PHP-Protokoll auf unerwartete Meldungen.

Gemeinsame aktive Filter im ACP

Der ACP-Rahmen rendert dieselben Links für die veröffentlichte Bilderliste, die Kommentarliste und die Upload-Warteschlange. Die Links nutzen die normalisierten Kriterien des jeweiligen Controllers und führen zur Ergebnisüberschrift auf Seite eins. In der Warteschlange führen auch das Filterformular und die Navigation zur vorherigen oder nächsten Seite zur Überschrift. Rückkehr zum einzelnen Eintrag und Entscheidungsbelege behalten eigene Sprungziele. Die gemeinsame ACP-Funktionsdatei verlinkt die Versionskennung des Stylesheets. Nachweise unter `.local/evidence/acp-moderation-filters-*`.

Angewendete Filter in der ACP-Bilderliste

Die Bilderlistenansicht zeigt entfernbare Filter nach erfolgreicher Eingabeprüfung. Jeder Link baut die bestehende Suchadresse auf Seite eins mit den verbleibenden gültigen Kriterien auf. Mit der Kategorie entfällt die abhängige Unterkategorien-Option. Der native Fokus landet auf der Ergebnisüberschrift. Lange Beschriftungen können über zwei Zeilen laufen und bleiben im zugänglichen Namen vollständig. Bei einer fehlgeschlagenen Eingabeprüfung öffnen sich die erweiterten Felder, wenn sie Fehler oder eingegebene Werte enthalten. Nachweise unter `.local/evidence/acp-image-filter-chips-*`.

Rückweg nach einem Download-Fehler

Die moderne Mediendetailseite und die Download-Fehlerseite nutzen dieselben geprüften Ziele. Ein sichtbarer Eintrag behält seine Detailadresse mit Sprungziel zur Überschrift. Ist der Eintrag nicht verfügbar, führt die Seite zum ursprünglichen sichtbaren Ergebnisbereich oder zur Galerie. Eine abgelaufene Suche führt zum Suchformular. Die Fehlermeldung für ein Leuchtkasten-ZIP erhält Seite und Seitengröße und verwendet das vorhandene Ziel für Steuerung oder Leerzustand. Die Download-Prüfungen entscheiden vor der Ausgabe der Meldung über Berechtigung und Auslieferung. Nachweise unter `.local/evidence/download-origin-*`.

Rückweg von einer nicht verfügbaren Mediendetailseite

Die moderne Detailroute liefert bei GET oder HEAD für ein nicht verfügbares Bild eine allgemeine private 404 ohne Cache. Die Ausgabe erfolgt vor den Mediendaten, Bewertungen und Kommentaren. Rangliste, Startseite und Album nutzen ihre bekannten Rückwege. Ziele in Suche und Leuchtkasten hängen von der geprüften Herkunft ab. Eine abgelaufene Suche führt zur Suchsteuerung und ihrem übersetzten Hinweis. Das gewohnte Sprungziel zur Überschrift gibt es auch auf der 404-Seite. Die Nachbarlinks prüfen die Bild-ID und bleiben damit auch beim Titel `0` verfügbar. Nachweise unter `.local/evidence/detail-unavailable-*`.

Fokus nach dem Blättern in der Galerie

Die gemeinsame Seitennavigation hängt das feste Sprungziel des jeweiligen Ergebnisbereichs an die bestehenden maskierten Seitenadressen an. Das Ziel stammt aus dem Controller. Der sichtbare Trefferbereich beschreibt die fokussierten Steuerelemente. Bei abgelaufenen Treffern bleibt der Suchkopf das Ziel. Verschwindet der letzte Treffer aus dem Leuchtkasten, liegt das Fokusziel im Leerzustand. Albumseiten verwenden eine neue Cache-Version, damit auch bisher gespeicherte Seiten die neuen Links erhalten. Nachweise unter `.local/evidence/gallery-pagination-focus-*`.

Leuchtkasten-Rückmeldung im Album

Der vorhandene Sitzungsbeleg enthält die ID des betroffenen Bildes und gleicht Konto und genaue Albumroute ab. Bei einem eingelösten Beleg umgeht das Album den Seitencache. Das gilt auch für ältere Belege. Die aktuell sichtbare Zeile im Album liefert den für HTML und die Vorlage maskierten Namen und das Sprungziel zur Karte. Fehlt die passende sichtbare Zeile, zeigt derselbe Beleg ein allgemeines Ergebnis im Bildbereich. Sprungziel und Links nutzen den nativen Fokus. Nachweise unter `.local/evidence/album-lightbox-*`.

Rückweg aus verschachtelten Galeriealben

Jedes Oberalbum im Navigationspfad erhält den direkten Zweig zum derzeit geöffneten Album. Die Kategorieroute prüft die aktuelle Elternbeziehung und die Leseberechtigung. Der sichtbare Zweig erhält das native Fokusziel. Im anderen Fall zeigt die Albumseite einen allgemeinen Hinweis. Albumnamen bleiben sowohl für HTML als auch bei der Template-Verarbeitung maskiert. Aufrufe mit Rücksprungziel umgehen den Seitencache. Normale Albumseiten verwenden eine neue Cache-Version. Die Galerieanmeldung erhält ein gültiges Unteralbum-Ziel auch bei einem erneuten Versuch und setzt beim Rücksprung das fest vorgegebene Sprungziel. Die Albumroute entscheidet nach der Anmeldung über den Zugriff. Nachweise unter `.local/evidence/subalbum-return-*` und `.local/evidence/postcard-ranking-login-*`.

Geöffnete Zweige im ACP-Kategoriebaum

Der Baum speichert die IDs der offenen Zweige für den aktuellen Tab und ACP-Pfad im Sitzungsspeicher. Der Server liefert das geprüfte Ziel und kennzeichnet ausdrückliche Anweisungen zur Baumansicht. Das Skript ergänzt beim Rücksprung den Zielpfad und berücksichtigt solche Anweisungen. Die Sammelaktionen behalten ihre Serverlinks. Filter folgen vorübergehend den Treffern. Beim Zurücksetzen erscheint der vorherige Zustand. Bei ungültigem oder nicht verfügbarem Browserspeicher gilt der vom Server erzeugte Baum. Nachweise unter `.local/evidence/category-branch-state-*`. Die isolierte UI-Prüfung setzt den Ausgangsfokus, den beim echten Speichern die Weiterleitung setzt.

Download-Optionen der Galerie

Die moderne Mediendetailseite bündelt den direkten Download und die native ZIP-Auswahl. Die vorhandenen Downloadlinks und Berechtigungsprüfungen bestimmen, welche Bedienelemente verfügbar sind. Der gemeinsame Galerie-Handler schließt das offene Menü mit Escape oder bei einer Interaktion außerhalb. Der direkte Download bleibt die Hauptaktion. Neben einem verfügbaren Direktdownload ist die Lightbox-Schaltfläche dezenter gestaltet. Der vorhandene Download-Controller liefert weiterhin die Dateien aus. Nachweise unter `.local/evidence/detail-download-options-*`.

Fokus in der Galeriesuche

Die beiden Suchformulare verwenden den nativen Sprungpunkt für die vorhandene Ergebnisgruppe. Bei einem Hinweis verknüpft die Gruppe dessen Überschrift und Hilfetext als Beschreibung. Der Link zur erweiterten Suche führt aus der Schnellsuche direkt zum Suchfeld im erweiterten Formular. Der Controller verarbeitet und erhält die Suchkriterien wie bisher. Nachweise unter `.local/evidence/search-response-focus-*`.

Fokus beim Wechsel zum Nachbarmedium

Die moderne Detailvorlage hängt den vorhandenen Sprungpunkt für den Medientitel an beide Nachbarlinks. Der Browser setzt den Fokus damit auch ohne Skripte auf die Überschrift. Der Controller bestimmt weiterhin die Ziele und berücksichtigt die Berechtigungen. Der Rücklink zum ursprünglichen Spotlight oder zum Katalog behält sein eigenes Ziel. Auf schmalen Bildschirmen beginnen beide Vorschauen und Titel bündig. Auf breiten Bildschirmen rahmen die Vorschauen weiterhin die Links ein. Nachweise unter `.local/evidence/detail-neighbor-arrival-*`.

Reihenfolge und Leserichtung im Spotlight

Das Skript setzt die Bildauswahl vor die erste Pfeiltaste auf der obersten Ebene der Steuerung. Das Raster folgt dieser Fokusreihenfolge auf schmalen und breiten Ansichten. Die kompakte Auswahl hält sechs Punkte in einer Zeile, solange Platz für ihre Mindestgrößen bleibt. Der erweiterte Bildbereich nutzt horizontales Wischen zur Auswahl und erlaubt vertikales Scrollen sowie Zwei-Finger-Zoom. Pfeile, Fortschritt und horizontale Eingaben berücksichtigen die geerbte Leserichtung. Die erste Vorschau funktioniert weiterhin ohne Skripte. Nachweise unter `.local/evidence/spotlight-controls-order-*`.

Speicherbestätigungen für ACP-Einstellungen

Die Weiterleitung enthält eine eindeutige Ergebniskennung und setzt den Fokus auf die Rückmeldung. Die Sitzung hält bis zu zwölf Bestätigungen für das aktuelle Konto und den Zielbereich bereit. Ein passender GET-Aufruf liest das Ergebnis einmalig. Normale Aufrufe und HEAD-Anfragen lassen es verfügbar. Ein erneut geöffneter oder nicht verfügbarer Beleg führt zum Formular mit den aktuell gespeicherten Werten und einem neutralen Hinweis. Die vorhandenen Berechtigungs-, Eingabe-, Versions- und Speicherprüfungen bestimmen weiterhin das Ergebnis. Nachweise unter `.local/evidence/settings-receipts-*`. Der Smoke-Test für Aktivierungsmails zählt passende Empfängerzeilen und prüft nach Nachrichten an andere Empfänger weiter.

Vorschau der Galerieseitengröße

Das ACP verwendet dieselbe serverseitige Berechnung wie die moderne Galerie. Die Vorschau zeigt den ersten Besuch. Eine bereits getroffene Auswahl berücksichtigt weiterhin die Galerie. Die Live-Vorschau prüft dieselben Ganzzahlgrenzen und berechnet nach Wiederherstellung der Formularwerte erneut. Ohne Skripte verwendet der Server die gespeicherten Werte oder bei einem fehlgeschlagenen Speicherversuch die übermittelten Eingaben. Die erkannten Vorversionen beider PHP-Dateien ergeben jeweils dieselbe integrierte Fassung. Nachweise unter `.local/evidence/gallery-page-size-preview-*`.

Rücksprung in die ACP-Dateiprüfung

Die Sitzung hält den aktuellen Prüflauf und eine begrenzte Ergebnisliste bereit. Die Berichtslinks enthalten die genaue Durchgangskennung und Seite. Der gemeinsame Rückweg der Bildverwaltung führt von der Bearbeitung, Speicherbestätigung und einzelnen Löschung zum ursprünglichen Befund. Die Dateiprüfung prüft auch in laufenden Durchgängen, ob die Ergebniszeile noch verfügbar ist. Bei einem ersetzten Durchgang oder einem älteren Link ohne Kennung erhält ein Hinweis mit einem Link zur aktuellen Prüfung den Fokus. Die Löschprüfung verwendet die geschützte Auswahl des Berichts. Nachweise unter `.local/evidence/acp-file-audit-return-*`.

Bestätigungen für das Leeren des Galerie-Caches

Vor der Verarbeitung erhält jeder Vorgang eine Zufallskennung. Die Sitzung hält bis zu zwölf Ergebnisse fest, jeweils dem ACP-Konto zugeordnet. Ein passender GET-Aufruf verbraucht sein Ergebnis. Normale Aufrufe und HEAD-Anfragen lassen ausstehende Bestätigungen verfügbar. Die Weiterleitung setzt den Fokus auf den Rückmeldebereich. Der angezeigte Bestand liest das aktuelle Cache-Verzeichnis nach denselben Dateiregeln wie der Löschvorgang. Nachweise unter `.local/evidence/acp-cache-receipts-*`.

Kompakte Galeriezeilen in kurzen Alben

Die Spaltenregeln für kurze Alben gelten für das Raster oder die native Standardansicht. Die kompakte Liste und die großen Vorschauen verwenden ihre eigenen Breiten. In der kompakten Liste kann der Titel auf schmalen Bildschirmen die ganze Beschriftungsbreite oberhalb der Aktion nutzen. In Albumlisten können Name und Kommentarzahl bei wenig Platz untereinander stehen. Raster und kompakte Liste zeigen den Tastaturfokus außen an der Vorschau. Die Einzelansicht für ein Album mit genau einem Medium und ohne Seitennavigation bleibt außerhalb des Ansichtswechsels. Nachweise unter `.local/evidence/compact-gallery-media-*`.

Verschieben aus gefilterten Kategorien

Der Filter blendet Zeilen im vorhandenen Baum aus. Der Verschiebedialog baut seine Zielauswahl und Positionen weiterhin aus dem vollständigen Baum auf. Beim Speichern gelten die vorhandenen Revisionsprüfungen. Die Zeilenaktion bleibt beim Filtern erreichbar. Ein Hinweis am Positionsfeld erklärt den vollständigen Umfang. Abbrechen gibt den Fokus an das Zeilenmenü zurück. Ziehen und schrittweises Sortieren bleiben im gefilterten Baum deaktiviert. Nachweise unter `.local/evidence/category-move-filter-*`.

Position beim Verschieben einer Kategorie

Die Vorschau verwendet dieselbe Liste benachbarter Kategorien wie das Positionsfeld. Sie zeigt den Zielpfad, die Position auf der Zielebene und die geplanten Nachbarn. Bei einer unveränderten Auswahl bleibt Speichern deaktiviert und die Vorschau erklärt den Grund. Nach erfolgreichem Verschieben oder Umsortieren zeigt die Bestätigung die aktuelle Reihenfolge des Servers. Die Vorschau speichert keine Platzierungsdaten. Nachweise unter `.local/evidence/category-move-position-*`.

Ausrichtung im ACP-Medienraster

Das Raster richtet Vorschau, Titel, Status, Metadaten und optionale Dateidetails über gemeinsame Zeilen aus. Ohne Subgrid bleibt das bisherige Raster nutzbar. Die Umbruchregeln gelten in beiden Ansichten, auch im aufklappbaren Bereich für Dateinamen. Bis 26 rem Breite steht der Titel in der Liste unter der Vorschau in einer eigenen Zeile. Die Medienliste verlinkt den genauen Stylesheet-Stand. Der Integrationstest für veröffentlichte Medien prüft diese Zuordnung. Nachweise unter `.local/evidence/acp-media-layout-*`.

Rücksprung nach der Galerieanmeldung

Das Gastmenü und Inline-Anmeldeformulare verwenden dieselbe relative Galerieadresse. Der Kontohelfer leitet aus einer gültigen Rücksprung-ID das feste Fokusziel für Spotlight, Album, Suche, Rangliste und Lightbox ab. Auf Albumseiten hat ein ausdrücklich gewähltes Unteralbum Vorrang. Nachweise unter `.local/evidence/media-sign-in-*`.

Die Anmelderoute prüft das Ziel vor dem Rücksprung erneut. Ein Wiederholungsversuch behält den Formularwert. Bei nicht unterstützten Zielen öffnet sich die Startseite. Die erlaubten Routen und Parameter schließen Formularaktionen und Sitzungskennungen im verschachtelten Ziel aus. Die Suche verwendet ihre vorhandene Referenz mit der Ablaufprüfung. Album- und Medienseiten prüfen am Ziel die aktuellen Berechtigungen. Nachweise unter `.local/evidence/gallery-login-origin-*`.

Feldmeldungen beim Kommentieren

Die Detailroute ordnet Eingabefehler dem Namen, Betreff, Kommentartext oder Bestätigungscode zu. Das Formular behält sein Sprungziel und verlinkt die betroffenen Felder. Beim Bestätigungscode bleiben Anleitung und Fehlermeldung zugeordnet. Upload und Beitragsbearbeitung verwenden denselben Helfer für Feldmeldungen. Meldungen zu Berechtigungen oder zum Speichern behalten ihr bisheriges Ziel. Die vorhandene Rechteprüfung gilt weiterhin. Geschweifte Klammern werden für die Verarbeitung durch die klassische Vorlage maskiert. Nachweise unter `.local/evidence/comment-fields-*`.

Geltungsbereich der RSS-Feeds

Die moderne RSS-Route erfasst die eingehende Album- und Bild-ID, bevor die gemeinsame Initialisierung die Anfrageparameter bereinigt. Die ID-Prüfung der Galerie ermittelt daraus die Werte für den Feed. Ohne Album-ID oder mit dem ausdrücklichen Wert `0` wird der Galerie-Feed ausgewählt. Fehlerhafte IDs, fehlende Einträge und verweigerter Zugriff führen zu einem gültigen leeren RSS-Feed. Die Originaldatei sowie die frühere und die zuletzt lokalisierte RSS-Route ergeben dieselbe Zieldatei. Nachweise unter `.local/evidence/rss-scope-*`.

Zur Karte im Leuchtkasten zurückkehren

Die klassische Route verwendet ihre bisherige Tabelle. Der moderne Leuchtkasten verwendet dieselbe Kartenausgabe wie Alben und setzt das Sprungziel nur an eine aktuell sichtbare Karte auf der gewählten Seite. Das angemeldete Konto, aktive Einträge und aktuelle Leserechte bestimmen das Ergebnis. Fehlt die Karte, erscheint ein neutraler Hinweis, auch in der leeren Sammlung. Gäste sehen die reguläre Anmeldung. Detail- und Beitragslinks verwenden denselben Rückweg. Die Änderungsbestätigungen des Leuchtkastens behalten ihren eigenen Fokus und Geltungsbereich. Nachweise unter `.local/evidence/lightbox-card-return-*`.

Zur Albumkarte zurückkehren

Die Galerie prüft die aktuellen Leserechte für das Ausgangsalbum und die Seitengröße, bevor sie den Kartenkontext übernimmt. Auf der Zielseite zählen ausschließlich die aktuell gerenderten Einträge. Rücksprünge umgehen den Album-Seitencache. Normale Aufrufe der modernen Seite verwenden einen neuen Cache-Schlüssel. Der native Sprung fokussiert die Karte oder einen kurzen Hinweis. Der Navigationspfad der Detailseite zeigt das aktuelle Album des Bildes, wenn seine Hierarchie sichtbar ist. Beitragsbestätigungen nach Änderungen oder Löschungen verwenden denselben geprüften Ursprung. Nachweise unter `.local/evidence/album-card-return-*`.

Zur Ranglistenkarte zurückkehren

Der Detailaufruf aus der Rangliste führt die ID der Ausgangskarte über die vorhandenen Navigationsparameter mit. Die aktuell sichtbaren Ergebnisse bestimmen das Ziel. Bei einem Treffer erhält der Detaillink den Fokus. Fehlt die Karte, erhält der Ergebniskopf den Fokus und nennt den Grund. Die Prüfung verwendet ausschließlich die bereits gefilterte Rangliste. Beitragsbestätigungen prüfen den Zugriff erneut und wählen ein anderes sichtbares Ziel, wenn das gewählte Album inzwischen nicht erreichbar ist. Nachweise unter `.local/evidence/ranking-card-return-*`.

Feldeingaben für offene Medien korrigieren

Titel, Album, Konto, Datum und URLs werden vor dem Dateiaustausch und dem Schreiben in die Datenbank geprüft. Das Kontoverzeichnis wird nur bei einer neuen Zuordnung abgefragt. „Gast“ und die vorhandene Voreinstellung für das Administratorkonto bleiben möglich. Der Editor kennzeichnet ein entfallenes Konto und erhält seine gespeicherte Zuordnung. Zusatzfelder verwenden im Editor und beim Speichern dieselbe Liste zulässiger Tabellenspalten. Nach einer abgelehnten Ersatzdatei wird der Austausch zurückgenommen und das betroffene Dateifeld markiert. Ist das Ergebnis des Speicherns oder der Rücknahme unklar, zeigt die Übersicht den vorhandenen Prüfhinweis. Der Formularsprung setzt den Fokus auf die Übersicht. Ihre Links führen zu den jeweiligen Eingaben. Nachweise unter `.local/evidence/pending-editor-feedback-*`.

Zum offenen Bild in der Warteschlange zurückkehren

Der Editor übergibt die ID des offenen Bildes als Navigationshinweis an die ursprüngliche Warteschlange. Die Ergebnisse der aktuellen Seite bestimmen, ob der Eintrag oder ein kurzer Hinweis den Fokus erhält. Der Hinweis verändert weder die Abfrage noch die Freigabe. Speicherbestätigungen erhalten zuerst den Fokus. Erst ein GET-Aufruf verbraucht sie. Editor und Warteschlange verwenden denselben Stylesheet-Link mit einer Versionskennung aus dem Dateiinhalt. Eine optionale ID ergänzt den Rücksprung, wenn der Eintrag auf der aktuellen Seite steht. Nachweise unter `.local/evidence/review-row-return-*`.

Feldfehler beim Galerie-Upload

Der Upload-Dienst liefert Fehler nach Eingabefeld. Das moderne Formular zeigt die Übersicht am nativen Sprungziel des Formulars und ordnet Feldfehler den sichtbaren Eingaben zu. Das Formular erhält die abgesendeten Werte zurück. Bei einem nicht mehr verfügbaren Album kann die vorhandene Albumauswahl erscheinen. Fehlt das Formular, erscheint der Hinweis ohne Sprunglink zu einer fehlenden Eingabe. Die Ausgabe schützt geschweifte Klammern vor der Auswertung durch das Vorlagensystem. Ein unklarer Schreibvorgang nutzt dasselbe Fokusziel mit einem Statushinweis ohne Formular für einen erneuten Upload. Nachweise unter `.local/evidence/upload-field-feedback-*`.

Bestätigung des Galerie-Uploads

Die Weiterleitung springt zur fokussierbaren Überschrift. Passende HEAD-Anfragen lassen den Beleg verfügbar. Belege gehören zum angemeldeten Konto und nutzen dessen Sitzungsspeicher. Beim GET verwendet der Beleg den aktuell sichtbaren Pfad des ursprünglichen Ziels. Ein direkt hochgeladenes Medium erhält einen Link, wenn der veröffentlichte Eintrag der einreichenden Person gehört und die Galerie den Zugriff auf die aktuelle Kategorie erlaubt. Die Warteschlange übernimmt die Freigabe. Der Upload-Beleg bestätigt die Einreichung zur Prüfung. Nachweise unter `.local/evidence/upload-receipt-context-*`.

Vorschauen benachbarter Medien

Die Detailroute übergibt die berechtigten Nachbareinträge an dieselbe Funktion für lokale Vorschaubilder, die auch sonst in der Galerie zum Einsatz kommt. Fehlt ein Vorschaubild, erscheint ein dekoratives Symbol für die Medienart. Titel und übersetzte Richtungsangaben benennen den Link. Ein einzelner Link nutzt auf breiten Ansichten beide Spalten. Die Galerie verwendet native Detaillinks und rendert auch ohne Skripte. Nachweise unter `.local/evidence/detail-neighbors-*`.

Galeriekontext in der ACP-Kommentarmoderation

Bearbeitung und Löschprüfung öffnen das vorhandene, berechtigungsgeprüfte Galerieziel in einem neuen Tab mit `noopener`. Der Link nennt Aktion und Tabwechsel in der aktuellen Sprache. Der Ergebnislink verwendet den aktuellen Tab. Das native Öffnen erhält Formular, Auswahl und Rückweg ohne JavaScript. Nachweise unter `.local/evidence/acp-comment-preview-*`.

Eingebettete Bilddaten auf Detailseiten

Die moderne Detailvorlage zeigt nur gefüllte IPTC- und EXIF-Gruppen. Jede native Aufklappzeile benennt die zugehörige Beschreibungsliste und kennzeichnet ihren offenen Zustand. Die bisherige Verarbeitung liefert die Werte, die Detailroute prüft die Berechtigungen. Die Zeilenvorlagen ordnen jedem Feldnamen seinen Wert zu. Das Detailstylesheet stellt beide in schmalen Bereichen untereinander und bricht lange Texte um. Das Prüf-JPEG entsteht mit synthetischen APP1- und APP13-Metadaten. Nachweise unter `.local/evidence/detail-metadata-*`.

Badges und Titel in den Galerievorschauen

Die gemeinsame Vorschauvorlage gruppiert „Neu“ und Bewertung. CSS positioniert die Gruppe im Bildrahmen. Maus- und Touch-Eingaben erreichen den darunterliegenden Bildlink. Kompakte Karten zeigen „Neu“ unten und die Bewertung oben. Große Vorschauen richten die Anordnung von Bild und Details an der verfügbaren Kartenbreite aus. Spotlight und Ranking verwenden ihre eigenen Positionsregeln. Nachweise unter `.local/evidence/thumbnail-status-*`.

Belege für Änderungen am Kategoriebaum

Die Administratorsitzung hält die zwölf jüngsten Kategoriebelege. Nur ein GET-Aufruf der Übersicht mit passender Kennung verbraucht einen Beleg. Die native Sprungmarke markiert die Rückmeldung oder den Hinweis beim erneuten Öffnen. Der Beleg verlinkt den aktuell gespeicherten Eintrag und zeigt die aktuell wirksame Berechtigung zur Kategorieansicht, die sich seit dem Vorgang geändert haben kann. Nachweise unter `.local/evidence/category-scoped-receipt-*`.

Abschnittsnavigation im Album

Die Links im Albumkopf erscheinen, wenn Unteralben und Medien sichtbar sind. Die Anzahl der Unteralben stammt aus denselben nach Berechtigungen gefilterten Einträgen wie die gerenderten Karten. Das gilt auch bei direkter Freigabe unter einem ausgeblendeten Oberalbum. Für die Medien gilt dieselbe Gesamtzahl wie für die Seitennavigation. Native Sprungmarken fokussieren die Unteralbenüberschrift oder die vorhandene Mediensteuerung. Der Navigationspfad eines aus dem Album geöffneten Mediums behält Seite und Seitengröße und verwendet dasselbe Sprungziel. Nachweise unter `.local/evidence/album-sections-*`.

Rückkehr aus den Details zur Suchkarte

Der Detailkontext enthält die Karten-ID zusammen mit Suchreferenz, Seite und Seitengröße. Nachbarlinks und Detailaktionen behalten diesen Ursprung bei. Beim Rückweg prüft der Server die ID beim Rendern der aktuellen Treffer. Eine native Sprungmarke verweist auf die passende Karte oder den Ergebniskopf. Der Hinweis auf einen fehlenden Treffer benötigt keine Abfrage seines Titels. Der Bearbeitungsbeleg nutzt denselben Rückweg, wenn das Medium inzwischen ausgeblendet ist. Geschweifte Klammern bleiben im zugänglichen Kartennamen beim Rendern der 4images-Vorlage erhalten. Nachweise unter `.local/evidence/search-card-return-*`.

Suche und Korrekturen in der Kommentarmoderation

Native Sprungmarken führen zur Ergebnisliste, zur Rückmeldung beim Bearbeiten oder Löschen und zum einmaligen Beleg. Die Fehlerübersicht verlinkt die Feld-IDs und verwendet deren sichtbare Beschriftungen. Bei ungültigen erweiterten Filtern öffnet bereits der Server den Abschnitt. Nur ein passender GET-Aufruf verbraucht den Beleg. Die Stylesheet-Adresse enthält den Anfang der Prüfsumme. Beim Abbrechen bleibt die vorhandene Listenreferenz erhalten und das Ergebnis erhält den Fokus. Nachweise unter `.local/evidence/comment-navigation-*`.

Kontorückweg und Fokus auf die Rückmeldung

Der Kontoeditor verwendet für den Rückweg die bestehende Suchreferenz und Seite und ergänzt die Konto-ID. Das Verzeichnis gleicht die ID mit den Einträgen ab, die auf dieser Seite sichtbar sind. Bei einem aus dem Filter gefallenen oder gelöschten Konto, einer abgelaufenen Suche oder leeren Treffern bleibt ein Hinweis per Fokus erreichbar. Suchweiterleitungen, Seitenwechsel und Absenden im Kontoeditor verwenden native Sprunganker. Nachweise unter `.local/evidence/directory-focus-*`.

Rückweg im Leuchtkasten nach Entfernen oder Leeren

Die Leuchtkastenaktion leitet bei Bedarf direkt zur letzten verfügbaren Seite weiter und übernimmt die ausdrücklich gewählte Seitengröße. Derselbe Sichtbarkeitsfilter zählt die Medien beim Anzeigen und nach dem Schreiben. Der einmalige Beleg erscheint zwischen Bedienleiste und Karten oder unmittelbar vor dem Leerzustand. Dort erscheint bei einer fehlgeschlagenen Aktion auch der Fehlerhinweis. Die vorhandenen Berechtigungsprüfungen bestimmen, welche Medien sichtbar sind. Nachweise unter `.local/evidence/lightbox-collection-feedback-*`.

E-Card-Rückmeldung und Fokus

Die Validierung ordnet Fehler den Feldern zu. Die Route rendert eine fokussierbare Übersicht. Am Feld bleiben Beschriftung und Hilfe zusätzlich zum Fehler erhalten. Ein nativer Sprunganker führt zur Fehlerübersicht, zur Vorschauüberschrift, zum zurückgegebenen Formular oder zum einmaligen Beleg. Ist das Bild beim Öffnen des Belegs nicht mehr verfügbar, führt ein Link zur Galerie. Für Entwurf, Versand und Wiederholung gelten die vorhandenen Prüfungen. Nachweise unter `.local/evidence/postcard-feedback-*`.

Lokale Datumsangaben bei veröffentlichten Bildern

Der Editor formatiert den gespeicherten Zeitpunkt mit der konfigurierten PHP-Zeitzone und dem Anzeigeversatz der Galerie und nutzt dieselbe Datumsprüfung wie die Moderation. Die Formularrevision bindet den Editor an beide Einstellungen. Entspricht die Eingabe der angezeigten Uhrzeit des gespeicherten Zeitpunkts, bleibt dieser erhalten. Ein Datum ohne Uhrzeit gilt als lokale Mitternacht, sofern diese existiert. Die Datumsfilter verwenden dieselbe Zeitzone. Ihre Vergleiche „vor“ und „nach“ schließen den Grenzwert weiterhin aus. Die Hinweise an den Feldern nennen die Zeitzone. Bestehende Zeitstempel müssen nicht migriert werden. Nachweise unter `.local/evidence/published-date-*`.

Rückweg zur Startseitenvorschau

Alle drei Links der Vorschau tragen dieselbe Bild-ID. Der gemeinsame Detailkontext erhält den Ursprung bei Nachbarbildern und bei Detailaktionen, die dieselbe Rücksprungadresse verwenden. Der Rücklink lädt die Galerie mit dieser ID und fokussiert den Vorschauabschnitt. Die Startseite verwendet die vorhandene Abfrage für aktive Bilder mit den aktuellen Kategorie- und Bildleserechten. Der Sprunganker bleibt erreichbar, wenn alle Bilder ausgeblendet sind. Der Hinweis ist mit dem Fokusziel verknüpft. Die Diashow startet angehalten. Bearbeitungsbelege nutzen denselben Rückweg, wenn das bearbeitete Bild nicht mehr sichtbar ist. Die Galerie-Kopfvorlage lädt das Skript mit seiner aktualisierten Versionskennung. Nachweise unter `.local/evidence/spotlight-return-*`.

Prüfung und Rückweg bei der ACP-Bildlöschung

Die Löschprüfung berechnet ihre Summen aus dem vorhandenen Löschplan. Ist ein Bild ausgewählt, führt „Abbrechen“ zur ursprünglichen Zeile, sofern sie erreichbar ist. Bei mehreren Bildern und nach dem Löschen führt der Rückweg zur ursprünglichen Liste oder zum Stapel. Erfolgreiche Weiterleitungen und abgelehnte Bestätigungen verwenden dieselbe Sprungmarke. HEAD prüft den Beleg, ohne ihn zu verbrauchen. Die Überprüfung des konkreten Löschplans und der Umgang mit Dateien folgen den bestehenden Regeln. Nachweise unter `.local/evidence/acp-image-delete-review-*`.

Fehlerführung im ACP-Bildeditor

Formular und Speicherweiterleitung verwenden dieselbe Sprungmarke. Der Editor rendert dafür ein Ziel bei der Validierung, der Speicherbestätigung oder der IPTC-Vorschau. Die Fehlerübersicht nutzt für bekannte Felder dieselben Beschriftungen wie das Formular und verlinkt deren IDs. Allgemeine Fehler erscheinen als Text. Bei einem Versionskonflikt oder einem fehlenden Bild steht das Sprungziel am jeweiligen Hinweis. Nachweise unter `.local/evidence/acp-image-error-navigation-*`.

Speicherbestätigung im ACP-Bildeditor

Nach erfolgreicher Bearbeitung speichert der Editor einen Beleg mit Bild-ID, Ursprung und Konto in einer begrenzten Liste der Sitzung. Nur ein passender GET-Aufruf verbraucht ihn. Die Weiterleitung fokussiert die Statusmeldung und der benachbarte Link verwendet den vorhandenen Rückweg. Wenn der Listenkontext abgelaufen ist, bleibt der Beleg sichtbar und der Link führt zur allgemeinen Bildliste. Hinweise zu Suchindex und Dateibereinigung gehören zum jeweiligen Speichervorgang. IPTC-Vorschläge verwenden weiterhin die Rückmeldung zum Entwurf. Nachweise unter `.local/evidence/acp-image-save-receipt-*`.

Fokus nach der Navigation in der ACP-Medienliste

Filterformular, Rücksetzlink und Seitennavigation verwenden dieselbe Sprungmarke. Jede Antwort liefert dafür ein Ziel bei der Trefferzahl, beim Leerhinweis oder beim Fehlerhinweis. Der Rückweg aus dem Editor verwendet weiterhin das separate Zeilenziel beziehungsweise den Hinweis auf einen fehlenden Eintrag. Filterauswertung, Sprachübernahme und Einstieg in die Sammelaktionen verwenden ihre bisherigen Routen. Nachweise unter `.local/evidence/acp-image-results-focus-*`.

Native Albumauswahl mit vollständigen Pfaden

Der Galeriebaum erstellt die Auswahloptionen im selben Durchlauf nach Berechtigungen. Jede Option enthält die unveränderte Kategorie-ID und den Pfad über die Oberkategorien. Die aktuelle Auswahl folgt dem Seitenkontext. Die native Pflichtfeldprüfung verhindert das Absenden einer leeren Auswahl. Das Formular verwendet dieselbe GET-Route und erhält den Sprach- und Sitzungskontext. Bestehende klassische Vorlagen behalten ihre eigene Auswahl. Nachweise unter `.local/evidence/album-jump-paths-*`.

Tastaturbedienung der Albumtreffer

Beide Trefferlisten setzen den Fokus zwischen dem Eingabefeld und den vorhandenen Links. Die Suche und die angezeigten Elternpfade nutzen weiterhin die Einträge aus dem nach Berechtigungen gefilterten Kategoriebaum. Escape leert den Filter im Menü. In der Schnellsuche schließt Escape den Dialog. Die vollständige Suche bleibt über das Eingabefeld erreichbar. Nachweise unter `.local/evidence/album-result-keys-*`.

Rückweg von den Kommentaren zum Medium

Der Kopf des Kommentarbereichs verlinkt auf den fokussierbaren Titel im selben Dokument. Nur die Sprungmarke ändert sich. Die Sprungziele der Diskussion, des Formulars und einzelner Kommentare bleiben erreichbar. Die Vorlage zeigt den Rücklink, wenn Kommentare am Medium aktiviert sind und der Besucher sie laut Kategorieberechtigung lesen darf. Nachweise unter `.local/evidence/discussion-return-*`.

Bewertungsaktion auf Mediendetailseiten

Die Detailvorlage setzt einen beschrifteten Sprunglink neben den Durchschnitt und die Stimmenzahl. Das Ziel behält seine Sprungmarke und steht vor Dateiangaben sowie optionalen EXIF- und IPTC-Abschnitten. Stimmrecht und verfügbare Rückmeldung bestimmen, wann der Link erscheint. Die Bewertung erfolgt weiterhin über die native Optionsgruppe und die Schaltfläche zum Absenden. Der Browsertest prüft Link und Reihenfolge. Nachweise unter `.local/evidence/detail-rating-position-*`.

Tastaturbedienung der Einstellungssuche

Die Suche verschiebt den Fokus zwischen den sichtbaren Trefferlinks und dem Suchfeld. Die normalen Links behalten den Sprung zum Feld im selben oder in einem anderen Abschnitt bei. Bei einer Optionsgruppe erhält die ausgewählte Option den Fokus. Die Browsertests prüfen beide Wege. Der synthetische Suchtest prüft außerdem ungespeicherte Eingaben. Das Manifest legt die von 4cms stammende Datei bei einer frischen Installation an und erkennt den Hash der vorherigen Fassung. Nachweise unter `.local/evidence/settings-keyboard-*`.

Aktiver ACP-Menüpunkt in niedrigen Fenstern

Das gemeinsame Skript ermittelt den aktiven Link oder die aktuelle Gruppenüberschrift und bewegt ausschließlich den Scrollbereich der Navigation. Beim Desktop-Einstieg wird ein Eintrag außerhalb des Sichtfelds sichtbar, ohne den Fokus zu verschieben. Beim Layoutwechsel bleibt die erweiterte Navigation bis zum Wechsel in den Drawer außerhalb des Seitenflusses. Die Fokusübergabe verschiebt den Arbeitsbereich nicht. Beim ersten Öffnen richtet das kompakte Menü die aktuelle Seite mittig aus. Beim erneuten Öffnen verwendet es die gemerkte Position. Ohne Skript bleibt das native Menü bedienbar. Nachweise unter `.local/evidence/acp-nav-current-*`.

Fokus auf Ranglistenergebnisse

Das native GET-Kategorieformular, die Links zur Kennzahl und der Rücklink zu allen Kategorien zielen auf die fokussierbare Ergebnisüberschrift. Dort steht die Kennzahl mit der aktuellen Kategorie und, falls vorhanden, der Zahl angezeigter Karten. Der Renderer zählt beim Aufbau die bereits begrenzten und nach Berechtigung gefilterten Einträge. Der sichtbare Leerhinweis gehört bei leeren Ergebnissen zur zugänglichen Beschreibung des Fokusziels. Nachweise unter `.local/evidence/ranking-results-navigation-*`.

Informationshierarchie auf Ranglistenkarten

Im Renderer bleibt die gewählte Kennzahl der erste Eintrag der Definitionsliste. Das Galerie-Stylesheet gibt dieser Zeile und dem Rang-Badge feste Positionen. Im Raster richtet es die Herkunftsangaben unter den Kennzahlen aus und zeigt den Medientyp auf der Vorschau. Der zugängliche Name des Detail-Links enthält den lokalisierten Rang. Liste, Raster und große Vorschau verwenden dieselbe Vorlage. Nachweise unter `.local/evidence/ranking-card-metrics-*`.

Leuchtkasten-Rückmeldung an der Startseitenrubrik

Nur die Startseite berücksichtigt die beiden Rubriken aus dem Kartenformular. Die Berechtigungsprüfung und CSRF-Validierung gelten für den POST. Sein Beleg ist an Zieladresse und Konto gebunden. Ein passender Beleg zeigt die Rückmeldung an der Rubrik statt im Kopfbereich. Ist die Top-Rubrik inzwischen leer, erscheint ihre Rückmeldung bei der Startseitennavigation. Der Sprunganker setzt den Fokus auch ohne JavaScript auf die Meldung. Nachweise unter `.local/evidence/home-card-lightbox-*`.

Direktlinks aus Startseitenrubriken

Die Galerie akzeptiert die beiden bekannten Rubrikenkennungen. Top-Bilder setzt die globale Aufrufrangliste voraus. Die Abfragen für die Blätterlinks wenden dieselben Grenzen und Sichtbarkeitsregeln wie die Rubriken an. Der Rücklink führt zum passenden festen Anker. Ist die Top-Rubrik inzwischen leer, sitzt ihr Anker bei der Startseitennavigation. Weiterleitungen im Leuchtkasten und Bearbeitungsbelege verwenden denselben geprüften Ursprung. Spotlight-Links öffnen die Mediendetails weiterhin im normalen Albumkontext. Nachweise unter `.local/evidence/home-card-origin-*`.

Reihenfolge beim Blättern durch neue Bilder

Startseite und reine Neuheitenliste verwenden dieselbe absteigende Sortierung nach Datum und Bild-ID. Die Detailansicht verwendet die gespeicherte Suche, um in derselben Reihenfolge zu blättern und den Rücklink zu beschriften. Kombinierte Suchen, Alben, Ranglisten und Leuchtkasten behalten ihre jeweilige Sortierung. Nachweise unter `.local/evidence/home-order-*`.

Neue Bilder auf der Galerie-Startseite

Die Startseite verwendet weiterhin ihre sortierte, nach Berechtigungen gefilterte Auswahl für das Spotlight. In der Rubrik „Neue Bilder“ erscheint eine Karte ab dem Stichtag, den Startseite und öffentliche Suche aus derselben ACP-Einstellung bestimmen. Beliebte Medien bleiben unabhängig vom Datum auffindbar. Nachweise unter `.local/evidence/home-recency-*`.

Beschreibungen im Spotlight der Startseite

Der gemeinsame Medienrenderer übergibt die formatierte Beschreibung an die moderne Startseitenvorlage. Der Auszug entfernt Formatierungen, vereinheitlicht Leerraum, kürzt auf höchstens 150 Graphemcluster zuzüglich Auslassungszeichen und maskiert den Text für die Galerievorlage. Die bestehende öffentliche Medienabfrage bestimmt die sichtbaren Vorschauen. Der Demoimport ergänzt Beschreibungen bei sechs passenden Beispielen über den ACP-Editor und aktualisiert dabei ihren Suchindex. Nachweise unter `.local/evidence/spotlight-excerpt-*`.

Seitengröße in der Suche ändern

Die Suche prüft das Formular und eine mitgelieferte Ergebnisreferenz. Die Seitensteuerung übermittelt diese Referenz immer. Eine direkt abgesendete Größenänderung ohne Referenz verwendet weiterhin die aktuelle Suche der Sitzung. Nach dem Zählen sichtbarer Treffer führt eine gültige Größenänderung per HTTP 303 zur aktuellen Suche mit der neuen Größe und einer gültigen Seitennummer. Das gilt auch für exakte Tags und Profilmedien. Formulare aus einer abgelösten Suche laufen weiterhin ab. Nachweise unter `.local/evidence/search-size-*`.

Seitengröße in Alben ändern

Das Album verwendet die vorhandene Formularprüfung und prüft vor der Weiterleitung die Kategoriesichtbarkeit. Eine gültige Größenänderung führt per HTTP 303 zur neuen Größe und einer Seite innerhalb der sichtbaren Treffer. Bei sichtbaren Medien erhält die Mediensteuerung den Fokus. Normale GET-Seitenaufrufe verwenden weiterhin ihre bestehende Seitennavigation. Nachweise unter `.local/evidence/album-size-*`.

Seitengröße im Leuchtkasten ändern

Nach der gemeinsamen Formularprüfung begrenzt der Leuchtkasten die Seitennummer anhand der sichtbaren Medien. Nach einer gültigen Größenänderung führt HTTP 303 zur gewählten Größe und ermittelten Seite. Sichtbare Seitensteuerungen erhalten den Fokus. Die Adresse liefert die Größe auch für die folgenden Anfragen. Nachweise unter `.local/evidence/lightbox-size-*`.

Nachbarmedien aus der gewählten Galerierangliste

Ranglistenkarten und Mediendetails nutzen dieselbe Albumauswahl, Sortierung und Abfrage für bis zu zehn Treffer. Beim Öffnen der Detailseite gilt die aktuelle Reihenfolge der Liste. Veränderte Werte oder Berechtigungen können die Reihenfolge zwischen zwei Aufrufen ändern. Suche und Leuchtkasten behalten ihre eigene Navigation. Nachweise unter `.local/evidence/ranking-neighbor-*`.

Feldhinweise beim Bearbeiten in der Galerie

Die Eingabeprüfung liefert die Zuordnung zwischen Feldern und Fehlergründen zusammen mit dem erhaltenen Entwurf. Die Ansicht zeigt in der aktuellen Sprache Hinweise zu Standardfeldern und Zusatzfeldern. Tags und Sichtbarkeit der Kommentare behalten ihre Bedienhilfe. Berechtigungen, Revisionsprüfung und Speicherprüfung gelten weiterhin bei jedem Speicherversuch. Nachweise unter `.local/evidence/contributor-errors-*`.

Bestätigungen in der Kommentarmoderation

Für jede erfolgreiche Aktion entsteht ein einmaliger Beleg mit der ursprünglichen Trefferliste. Die Zahl gespeicherter Belege ist begrenzt. Der passende Rücksprung liest ihn nach erfolgreicher Abfrage der Liste. Die Sprungmarke fokussiert die Bestätigung auch dann, wenn nach dem Löschen die letzte Seite entfällt. Verfügbare Galerielinks führen weiterhin zum einzelnen Kommentar. Nachweise unter `.local/evidence/comment-moderation-*`.

Fokus auf das Ergebnis der Bildprüfung

Die gemeinsame Weiterleitung nach Freigabeentscheidungen und nach der Bearbeitung ausstehender Bilder hängt die Sprungmarke an die Beleg-URL. Der benannte Abschnitt erhält den Fokus und zeigt einen verfügbaren Galerielink direkt beim jeweiligen Bild. Die ursprünglichen Filter und der einmalige Beleg gelten weiterhin. Der direkte Vergleich der Stapelergebnisse in den Referenz-ACPs steht aus. Nachweise unter `.local/evidence/review-response-*`.

Zähler und Fokus in der Größenänderungsvorschau

Der Scan kennzeichnet die Vorschau, wenn er bei der gewählten Anzahl geeigneter Dateien stoppt oder übersprungene Dateien auslässt. Die Kennzeichnung aus dem Vorschau-Ticket bleibt bei Eingabefehlern und vorübergehenden Fehlern sichtbar. Scheitert die Prüfung des privaten Sicherungsverzeichnisses, werden die ansonsten geeigneten Dateien ihrem gesperrten Status zugeordnet. Eine vorhandene Bestätigung erhält die Auswahl für einen erneuten Versuch. Formulare und Weiterleitung zum Beleg springen zur ersten Meldung oder zum Ergebnis. Die gemeinsame Anfrageprüfung behandelt unzulässige Methoden und ungültige CSRF-Tokens vor der Resizer-Ansicht. Nachweise unter `.local/evidence/resizer-preview-response-*`.

Einstellungen für die Größenänderungsvorschau korrigieren

Das GET-Formular markiert ungültige Angaben zu Kategorie, Dateityp, Größenanpassung und Zahlenfeldern und erhält gültige Werte einschließlich Qualität null. Der Server verlangt die Maße, die der gewählte Modus verwendet, und gibt die Bestätigung nach erfolgreicher Prüfung aus. Beim Schreiben stammen die bestätigten Einstellungen weiterhin aus dem serverseitigen Ticket. Nachweise unter `.local/evidence/resizer-settings-*`.

Wiederherstellungsvoraussetzung in der Größenänderungsvorschau

Die Vorschau verwendet dieselbe Prüfung des privaten Wiederherstellungsverzeichnisses wie der Schreibvorgang. Bei ungeeignetem Verzeichnis bleiben die ursprünglichen und geplanten Maße geeigneter Dateien sichtbar. Die Seite erklärt die Voraussetzung und gibt bei erfolgreicher Prüfung eine neue Bestätigung aus. Liegt bereits eine gültige Bestätigung vor und ist das Wiederherstellungsverzeichnis vorübergehend nicht verfügbar oder die Schreibsperre belegt, bleibt die Auswahl geeigneter Dateien erhalten. Beim finalen Austausch prüft und schreibt der Resizer die Wiederherstellungsdaten, bevor er das Original ändert. Nachweise unter `.local/evidence/resizer-recovery-preview-*`.

Vorschau und Rückmeldung im Auto-Thumbnailer

Der Scan stoppt, sobald er die gewählte Anzahl geeigneter Bilder erreicht. Er zeigt höchstens dieselbe Anzahl übersprungener Einträge. Die Vorschau wird gekennzeichnet, wenn durch eine der beiden Grenzen weitere Einträge fehlen können. Die Kennzeichnung aus dem Vorschau-Ticket bleibt bei Eingabefehlern und belegter Schreibsperre sichtbar. Scan, Erstellungsformular und Weiterleitung zum Beleg verwenden dieselbe Sprungmarke. Die erste Meldung oder das erste Ergebnis in der Thumbnailer-Ansicht erhält sie. Die gemeinsame Anfrageprüfung behandelt unzulässige Methoden und ungültige CSRF-Tokens vor dieser Ansicht. Nachweise unter `.local/evidence/thumbnail-preview-*`.

Einstellungen im Auto-Thumbnailer korrigieren

Der Controller zeigt bei einem Eingabefehler oder einer belegten Schreibsperre erneut die ausgewählten, geeigneten Bilder. Ungültige Zahlenfelder sind leer und markiert. Bei einer ungültigen Größenanpassung bleibt die Auswahlgruppe leer und zeigt einen Korrekturhinweis. Gültige Einstellungen bleiben im Formular. Dasselbe Vorschau-Ticket gilt für das erneute Absenden. Nachweise unter `.local/evidence/thumbnail-settings-*`.

Fokus nach dem Absenden beim Serverimport

Beide Formulare und die Weiterleitung nach der Registrierung verwenden dieselbe Sprungmarke. Nur die jeweils aktive Meldung, der Beleg oder die Vorschau erhält diese ID. Das Ziel kann den Fokus aufnehmen und ist kein zusätzlicher Tabstopp. Das ACP-Stylesheet hält das Ziel unter der fixierten Navigation. Die gemeinsame Anfrageprüfung behandelt unzulässige Methoden und ungültige CSRF-Tokens vor der Importansicht. Nachweise unter `.local/evidence/import-response-*`.

Kategorie beim Öffnen der erweiterten Importwerkzeuge

Der Vorschaulink übergibt Kategorie und Auswahl der Unterkategorien als GET-Parameter. Der Adapter prüft die Kategorie und setzt nur die sichtbare Vorauswahl des klassischen Formulars. Der klassische Scan und die Registrierung laufen weiter über ihre vorhandenen POST-Aktionen. Nachweise unter `.local/evidence/import-classic-scope-*`.

Grenze der Vorschau beim Serverimport

Der Scan kennzeichnet die Vorschau, wenn er bei der 50. importierbaren Datei stoppt oder eine Datei aus den übrigen Ergebnissen auslässt. Die bestehende Suchreihenfolge und die Grenzen gelten weiter. Das Sitzungs-Ticket erhält die Kennzeichnung für Eingabefehler und belegte Schreibsperren. Zuvor ausgegebene Tickets lassen sich weiterhin verwenden. Nachweise unter `.local/evidence/import-preview-limit-*`.

Titelprüfung beim Serverimport

Der Controller ergänzt die Kopie der geprüften Dateien für die aktuelle Anfrage um die Auswahl und Feldfehler. Bei einer Korrektur übernimmt er die eingegebenen Titel der ausgewählten, importierbaren Dateien. Lässt sich ein ungültiger Titel nicht sicher anzeigen, bleibt das markierte Feld leer. So wird der vorgeschlagene Dateititel nicht versehentlich gespeichert. Das Vorschau-Ticket gilt für das erneute Absenden. Die bestehende Prüfung der Originaldateien gilt weiterhin. Nachweise unter `.local/evidence/import-title-*`.

Offene Bilder nach einem Teilerfolg weiterbearbeiten

Der Stapel behält seinen Belegschlüssel. Eingabefehler erzeugen ein neues Formular-Ticket, ein abgeschlossener Schreibversuch verbraucht es. Bei belegter Schreibsperre gilt das Ticket weiter. Die PHP-Sitzung bindet ihn an den Administrator und prüft die Ablaufzeit. Die bestehenden Grenzen von sechs jüngsten Stapeln und 30 Minuten gelten weiter. Der Bildeditor erkennt den Beleg direkt in der Sitzung. Die Navigation durch die Bildliste beeinflusst diesen Rückweg daher nicht. Das Formular bleibt offen, wenn ein gespeicherter Eintrag in einem anderen Tab geöffnet wird. Der Rücklink und Neuladen stellen die zuletzt am Server angekommenen Eingaben und Fehler wieder her. Lokale Dateien nach einem fehlgeschlagenen Upload erneut auswählen. Nach erfolgreicher Nachbearbeitung zeigt derselbe Beleg alle Ergebnisse. Nachweise unter `.local/evidence/batch-resume-final-*`.

Browserverlauf nach dem Öffnen eines gespeicherten Stapelbildes

Eine isolierte Testinstanz mit PHP 8.5.13 auf Revision `d0c1fab` speicherte das erste Bild, löste beim zweiten einen korrigierbaren Fehler aus und öffnete das erste im ACP-Editor. Chromium stellte über „Zurück“ das zweite Bild und seinen im Browser geänderten Titel wieder her. Firefox öffnete einen neuen Stapel. Nach Neuladen zeigten beide Browser einen neuen Stapel. „Abbrechen“ im Editor führt zur Bildliste. Die lokale Browserprobe nutzte einen lokalen HTTP-Proxy über Loopback, der die Cache-Header weitergab. Das zeigt, wo ein verlässlicher Rückweg nötig ist. Vergleich und offene Ablaufentscheidung stehen im Funktionsverzeichnis. Nachweis unter `.local/evidence/batch-return-browser-run3.log`.

Bearbeiten-Links im ACP-Stapelbeleg

Der zugängliche Name des Links verwendet die ursprüngliche Stapelposition. Das Linkziel verwendet die ID des gespeicherten Bildes. Die Integrationsprüfung öffnet die Links nach einem Teilerfolg und nach dem erneuten Speichern. Sie prüft den geladenen Titel im Editor und ob der offene Eintrag nach dem Besuch des ersten Editors noch gespeichert werden kann. Nachweise unter `.local/evidence/batch-receipt-link-*`.

Bildnummern beim erneuten Speichern eines ACP-Stapels

Der Controller übernimmt ursprüngliche Bildpositionen aus dem Sitzungsbeleg in das nächste Formular-Ticket. Feldnamen, DOM-IDs und Fehlerzuordnungen verwenden weiterhin lückenlose Indizes. Tickets und Belege ohne Positionsangaben verwenden ihre bisherige Nummerierung. Der Smoke-Test deckt Teilerfolg, anschließende Eingabefehler und erfolgreiches erneutes Speichern ab. Nachweise unter `.local/evidence/batch-positions-*`.

Kompakte Tag-Anzeige in der Galerie

Die Detailvorlage zeigt den Tag-Bereich nach den zentralen Bildinfos. Die gemeinsame Ausgabe zeigt bis zu drei unterschiedliche Tags mit höchstens 48 Zeichen. Längere und weitere Tags erscheinen vollständig im nativen Aufklappelement. Suchziele, Maskierung und die Textanzeige für überlange Tags verwenden die bestehende Tag-Logik. In der laufenden Demo hat Bild 13 drei Tags und Bild 16 sechs. Das Galeriestylesheet wurde aus `dev/gallery-assets/details.css` neu gebaut. Nachweise unter `.local/evidence/public-tag-disclosure-*`.

Kompaktes Tag-Feld

Das Formular übermittelt die Tags weiterhin über das ursprüngliche Kommafeld. Ohne JavaScript ist dieses Feld direkt sichtbar. Bestehende Tags stehen als auswählbare Schaltflächen im selben Feld wie die Texteingabe. Eine leere Bearbeitung erhält den vorhandenen Tag, bis Enter das Entfernen bestätigt. Ein per Tastatur fokussierter Tag lässt sich auch mit Entf oder Rücktaste entfernen. Wird ein Tag in einen bereits vorhandenen Tag geändert, bleibt der ursprüngliche erhalten. Unfertige Zeicheneingaben verändern den übertragenen Wert nicht. Beide Einbindungen verwenden die aktualisierten Datei-Prüfsummen. Nachweise unter `.local/evidence/compact-tag-editor-*`.

Tag-Status in der ACP-Bildverwaltung

Das native Auswahlfeld „Tags“ steht bei den Hauptfiltern und lässt sich mit den vorhandenen Kriterien kombinieren. Der Rückweg führt zur gefilterten Ergebnisseite. Dieselbe Karte zeigt in Liste und Raster ein neutrales Tag-Badge. Die Anzahl zählt unterschiedliche vollständige Tags nach dem Entfernen von Leerraum um Trennzeichen. In der laufenden Demo hat „Gewebe aus Licht und Schatten“ drei Tags. Nachweise unter `.local/evidence/acp-tag-filter-*`.

Taggenaue Navigation

Die moderne Detailseite verlinkt den vollständigen zugewiesenen Tag mit dem bestehenden Suchkatalog. Das Suchergebnis zeigt den gewählten Tag an und das Formular übernimmt ihn beim erneuten Filtern. Der Vergleich erhält Schreibweise und Großschreibung und entfernt Leerraum um Trennzeichen. Tags mit mehr als 2048 Byte bleiben als Text sichtbar, damit der Link innerhalb der Servergrenzen liegt. Die Abfrage prüft das gespeicherte Tag-Feld zusammen mit den bestehenden Sichtbarkeitsregeln. Vor einer Entscheidung über einen eigenen Index mit größeren repräsentativen Bildbeständen messen. Nachweise unter `.local/evidence/tag-search-*`.

Bezeichnung der Medien-Tags

Die vereinbarte Bezeichnung läuft auf der lokalen Instanz. Die Patch-Manifeste erfassen die originalen deutschen, englischen und spanischen Sprachdateien. Galerie und ACP verweisen auf die aktualisierten Texte. Als eigene Punkte sind Platzierung und taggenaue Suche von der Detailseite, die kompaktere Eingabe und der Tag-Status der ACP-Bildliste offen. Nachweise unter `.local/evidence/tag-terminology-*`.

Kategorieentwurf mit dem aktuellen Stand abgleichen

Innerhalb der Kategoriesperre vergleicht der Editor den Datensatzstand und die wirksame Sichtbarkeit der gewählten Oberkategorie mit dem Formularstand. Auch das native Formular enthält diese Vergleichswerte. Bei einem Konflikt bleibt der Entwurf sichtbar und verlorene Platzierungswerte werden genannt. Die aktuelle Bearbeitung lässt sich separat öffnen. Die gespeicherte Sichtbarkeit erscheint neben der Vorschau, sobald sie abweicht. Der anfängliche Aufrufwert unterscheidet bewusste Zähleränderungen von zwischenzeitlichen Galerieaufrufen. Zeigt das Formular nach einer ungültigen Eingabe einen Ersatzwert, dient dieser als neue Vergleichsbasis. Nachweise unter `.local/evidence/category-editor-draft-*`.

Sichtbarkeit im Verschieben-Dialog

Der Dialog verwendet dieselben Sichtbarkeitsstufen wie der Kategoriebaum und die Galerie. Bei einer anderen Oberkategorie zeigt er die strengere Stufe aus der eigenen Regel und der wirksamen Zielregel. Die Vorschau beschreibt die Zugriffsstufe der Kategorie. Kontobezogene Freigaben und eigene Medienberechtigungen gelten weiterhin in der Galerie. Vor dem Speichern vergleicht der Server innerhalb der bestehenden Sperre die eigene Regel sowie die Regelstände der Quell- und Zieloberkategorien. Bei einem veralteten Stand ist die Liste erneut zu öffnen. Nachweise unter `.local/evidence/category-move-access-*`.

Gespeicherte Kategorie im Zusammenhang prüfen

Die Rückmeldung in der Übersicht zeigt den gespeicherten Pfad und verlinkt auf den Baum, das Album und nach dem Anlegen auf den Upload. Nach dem Speichern erhält sie den Tastaturfokus. Ihr Baumlink legt die Kategorie über dieselbe Funktion wie die Trefferaktion frei. Ohne JavaScript führt ein normaler Link mit Anker zum passenden Zweig. Der Editor öffnet das gespeicherte Album getrennt vom Entwurf. Die Zugriffsrechte der Kategorie gelten weiterhin für Gäste. Abbrechen und der Übersichtslink im Navigationspfad führen zur betroffenen Zeile. Die Ausgangsansichten und die aktuellen Aufnahmen des verschachtelten Beispiels liegen lokal. Nachweise unter `.local/evidence/category-saved-context-*` und `.local/evidence/category-workflow-before-*`.

Bestätigung der Seitengröße für Listen auf der Startseite

Das Startseitenformular verwendet dieselbe native Auswahl wie die Galerie, mit eigener Beschriftung und einem Anker für die Rückkehr. Nach dem Absenden erhält der Bereich mit der Rückmeldung den Fokus. Der Umfang der Startseitenvorschauen hängt nicht von der Einstellung ab. Die Rückmeldung zeigt die Größe der aktuellen Antwort. Gültige Anfragen speichern die Einstellung erst nach der vorhandenen Formularprüfung. Abgewiesene Anfragen ändern den Sitzungswert nicht. Nachweise unter `.local/evidence/home-size-feedback-*`.

Nächster vollständiger Ablauf

Die Kategorieverwaltung als Ganzes durchgehen, vom Finden oder Anlegen über Reihenfolge, Oberkategorie und Sichtbarkeit bis zur Kontrolle in der Galerie. Kategoriebaum, Bearbeitung und öffentliches Album sind die Ausgangspunkte für den Vergleich mit den entsprechenden Ansichten im CrozzTube- und WoltLab-ACP. Vorher und nachher an einem verschachtelten Zweig auf breitem und schmalem Bildschirm zeigen. Verschieben per Tastatur, geerbte Berechtigungen und die Ansicht als Gast gehören zur Abnahme. Die Snackbar-Idee zuerst dort prüfen, wo sie Rückmeldung bei Kategorieänderungen verbessert. Lazyload anhand des Ladeverhaltens im Katalog bewerten. Masonry zusammen mit den vorhandenen Katalogansichten besprechen und zusätzliche Slider-Varianten zusammen mit der Startseitenkonfiguration betrachten (I-32, I-33 und I-59). Diese Erweiterungen brauchen vor der Umsetzung eine Entscheidung.

Seitengröße der Galerie

Der Seitenkopf ergänzt die konfigurierten Stufen der modernen Auswahl um Standardgröße und aktuelle Größe, entfernt doppelte Werte und sortiert die Optionen. Der bisherige Wertebereich, die Sitzung und der Rückweg aus der Detailseite bestimmen weiterhin die tatsächliche Seitengröße. Die Einstellungen im ACP verwenden dieselben Werte. Die Gruppe unter „Bilder“ erklärt die Auswahl für die Seiten von Medienlisten. Klassische Vorlagen behalten ihre Bedienung. Nachweise unter `.local/evidence/gallery-page-size-*`.

Gewählte Ansicht auf Albumseiten mit einem Medium

Die Galerie erkennt an der serverseitig erzeugten Seitennavigation, ob ein Album insgesamt ein Medium hat oder auf der aktuellen Seite lediglich eines übrig ist. Eine mehrseitige Liste behält die Ansichtsauswahl und verwendet im Raster eine reguläre Spalte. Die Auswahl gilt für den aktuellen Tab und steht auch nach dem Rückweg von der Detailseite wieder bereit. Ohne JavaScript funktionieren Seitennavigation und Medienlink weiterhin. Die Albumstile übernehmen für die Neu-Markierung wieder Vorder- und Hintergrundfarbe der gemeinsamen Galerievorschau. Nachweise unter `.local/evidence/album-page-view-*`.

Ziel beim Verschieben einer Kategorie

Der Verschieben-Dialog und die Bearbeitung teilen sich die durchsuchbare Auswahl der Oberkategorie. Für jede zu verschiebende Kategorie baut der Dialog seine Auswahl neu auf. Er übernimmt die beim Ziehen vorgeschlagene Oberkategorie und Position. Bei einer neuen Auswahl aktualisiert das Formular den Zielstand und die zulässigen Positionen. Escape schließt zuerst die Auswahl und setzt den Fokus zurück auf ihre Schaltfläche. Der Server prüft weiterhin ungültige oder veraltete Ziele. Der Galerienavigationspfad folgt der gespeicherten Hierarchie. Die beiden ACP-Referenztabs waren in diesem Chat nicht erreichbar. Nachweise unter `.local/evidence/category-move-picker-*`.

Kompakte Albumzeilen und benannte Lightbox-Aktionen

Die formatfüllenden Metadaten-Regeln des Albums gelten außerhalb der kompakten Liste. Die kompakte Zeile verwendet eine gemeinsame Spalte für Titel und Metadaten und eine eigene für die Lightbox-Schaltfläche. In kompakten Galerielisten sehen Besucher das Kommentarsymbol und die Anzahl. Screenreader erhalten die Textbeschriftung. Die Rechte zum Ansehen und die bestehenden Prüfungen für Formularaktionen bestimmen weiterhin, welche Aktionen angeboten werden. Die Lightbox-Schaltfläche nennt für Screenreader den gespeicherten Medientitel. Nachweise unter `.local/evidence/compact-album-actions-*`.

Scrollposition im kompakten ACP-Menü

Beim ersten Öffnen scrollt nur das Menü bis zum aktuellen Eintrag. Ist dessen Gruppe eingeklappt, erscheint stattdessen die Gruppenüberschrift. Der Fokus liegt auf „Menü schließen“. Beim erneuten Öffnen des Menüs auf derselben Seite gilt die zuletzt verwendete Position innerhalb des Menüs. Beim Schließen kehrt der Fokus ohne Scrollsprung zur Schaltfläche zurück. Ohne JavaScript steht weiterhin das eingebettete Menü bereit. Nachweise unter `.local/evidence/acp-drawer-position-*`.

Erneuter Versuch bei nativer Medienwiedergabe

Das Galerieskript bietet nach einem Wiedergabefehler eine weitere Aktion an. Eine vom Browser erkannte Netzwerkunterbrechung erhält einen eigenen Hinweis. Die Aktion lädt die aktuelle Quelle erneut. Verspätete Ergebnisse bleiben dem Versuch zugeordnet, der sie ausgelöst hat. Sobald die Wiedergabe läuft, verschwindet der Hinweis. Die nativen Bedienelemente stehen auch ohne JavaScript zur Verfügung. Beim erneuten Versuch wird weder ein Download-Link ergänzt noch die gespeicherte Quelle geändert. Nachweise unter `.local/evidence/playback-retry-*`.

Medien ohne installierte Vorschau

Die moderne Galerie ermittelt die verfügbare Vorlage vor dem Rendern. Installierte eigene Vorlagen haben Vorrang. Fehlt bei JPEG die eigene Vorlage, nutzt die Galerie JPG. Ist keine Vorlage nutzbar, zeigt die Detailseite die gemeinsame Dateikarte. Alben und hervorgehobene Medien verwenden die vorhandene Darstellung für Vorschaubilder. Die Karte unterscheidet Dateiverfügbarkeit und Vorschau-Einstellungen und zeigt den bereitgestellten Status `allow_download`. Sie lädt dabei nur ein lokales Vorschaubild. Der Download bleibt an die vorhandene Berechtigungsprüfung gebunden. Nachweise unter `.local/evidence/media-detail-fallback-*`.

Freigabehindernisse und angehaltene Stapel

Die Warteschlange prüft das zugewiesene Album und verwendet dieselbe Einordnung der Quelldateien wie die Freigabe. Eine leere Vorschau ist zulässig. URL-Verweise werden anhand ihres Formats geprüft und dabei nicht abgerufen. Die Hinweise zeigen bekannte Hindernisse vor der Freigabe. Die bestehenden Rechte-, Datei- und Datenbankprüfungen bestimmen weiterhin das tatsächliche Ergebnis. Ist ein Vorgang nicht sicher bestätigt, vermerkt der Stapel jede verbleibende Freigabe- oder Ablehnungsentscheidung als übersprungen und versucht keinen weiteren Schreibvorgang. Die Warteschlange liest den Beleg nach dem Laden der Ergebnisse. Scheitert der Aufruf, bleibt der Beleg verfügbar. Die Upload-Bestätigung bleibt privat. Nach erfolgreicher Freigabe erscheint der Link, wenn die Galeriedetailseite erreichbar ist. Nachweise unter `.local/evidence/review-readiness-*`.

Galerieverfügbarkeit in der ACP-Bildbearbeitung

Liste und Editor prüfen den gespeicherten Veröffentlichungsstatus, das Vorhandensein des zugewiesenen Albums und dieselben Album- und Medienrechte wie die Galeriedetailseite. Der Editor zeigt den gespeicherten Stand auch dann, wenn das Formular eine vorgeschlagene Änderung wegen eines Eingabefehlers erneut anzeigt. Der Galerielink öffnet die reguläre Detailseite mit den Rechten des aktuellen Kontos in einem separaten Tab. Die Texte stehen auf Deutsch, Englisch und Spanisch zur Verfügung. Nachweise unter `.local/evidence/image-gallery-target-*`.

Rückweg aus der ACP-Bildbearbeitung

Der Bildeditor ergänzt den Rückweg zur bestehenden Suche um die aktuelle Bild-ID und ein Sprungziel. Die Bildliste nutzt die ID für die Anzeige und markiert einen Eintrag nur, wenn er auf der erlaubten Ergebnisseite bereits enthalten ist. Fehlt er, führt das Sprungziel zu einem übersetzten Hinweis zwischen den Filtern und den Ergebnissen. Das funktioniert in beiden Ansichten und ohne JavaScript. Filter und Seitenlänge bleiben erhalten. Wenn die Ergebnisse weniger Seiten füllen, endet der Rückweg auf der letzten verfügbaren Seite. Nachweise unter `.local/evidence/image-return-*`.

Stichwort-Eingabe und Rückmeldungen

ACP-Bildformulare, öffentlicher Upload und Bearbeitung eigener Medien verwenden dieselben versionierten Stil- und Skriptdateien. Nach dem Ende der Texteingabe lässt sich der aktuelle Entwurf mit „Hinzufügen“ übernehmen. Enter, Komma, Einfügen und einzelnes Entfernen arbeiten mit derselben Liste. Bedienaktionen aktualisieren einen zugehörigen Statusbereich. Für die Statusmeldung wechselt der Tastaturfokus nicht eigens. Das Formular sendet weiterhin das ursprüngliche benannte Textfeld. Unveränderte Bestandswerte behalten ihre ursprüngliche Schreibweise. Nachweise unter `.local/evidence/keyword-actions-*`.

Lightbox-Rückmeldungen in getrennten Tabs

Beim Hinzufügen, Entfernen und Leeren erstellt die moderne Galerie einen separaten Beleg für das aktuelle Konto und den Rückweg. Der passende GET-Aufruf liest die Rückmeldung einmalig. Andere Seiten, Parameter und HEAD-Aufrufe lassen sie verfügbar. Die Sitzung hält bis zu sechs Belege, und die Zielseite hat ein Sprungziel ohne JavaScript. Der Speichervorgang und die vorhandenen Berechtigungen bestimmen das Ergebnis. Ein Speicherfehler liefert eine übersetzte Meldung. Die internen Diagnosen bleiben außerhalb der Antwort. Nachweise unter `.local/evidence/lightbox-feedback-*`.

Galeriebewertung absenden und bestätigen

Die moderne Detailseite prüft nach Formular- und Medienzugriff die gesendete Punktzahl und Medien-ID gegen die Detailadresse. Der vorhandene Schreibvorgang berücksichtigt das aktuelle Stimmrecht und aktualisiert Durchschnitt und Anzahl. Ein Speicherfehler zeigt eine übersetzte Meldung für den erneuten Versuch. Nach dem Absenden führt die Detailadresse mit dem bestehenden Katalog-Rückweg zum Bewertungsabschnitt. Die einmalige Bestätigung ist an die aktuelle Sitzung und die konkrete Medien-ID gebunden und wird bei GET gelesen. Sitzung und Cookie für kürzlich abgegebene Stimmen bestimmen weiterhin den Zustand „bereits bewertet“. Nachweise unter `.local/evidence/gallery-rating-*`.

Rückwege im ACP-Benutzerverzeichnis

Jede administrative Zeilenaktion und das Formular zur Sammellöschung tragen die Ergebnisseite und bei gefilterten Suchen deren undurchsichtige Sitzungsreferenz. Kontobearbeitung, Gruppenmitgliedschaften und persönliche Rechte reichen die Herkunft in ihren nativen Formularen weiter. Die Löschprüfung speichert den Weg zusammen mit den ausgewählten Konten. Der Löschbeleg behält ihn auch, wenn die einmalige Meldung gelesen wurde. Das Verzeichnis liest nur Suchen der aktuellen Sitzung, hält bis zu acht, lässt sie nach 30 Minuten ablaufen und korrigiert die Seitennummer nach dem Löschen. Ein direkter Aufruf führt beim Zurückgehen zum allgemeinen Verzeichnis. Nachweise unter `.local/evidence/directory-origin-*`.

Kategoriekarten, Unterkategorien und sichtbare Medienzahlen

Die öffentlichen Kategoriekarten sammeln Nachfahren nach den bestehenden Sichtbarkeitsregeln. Die Berechtigung zum Anzeigen der Medien gilt für die Anzahl aktiver Medien und das Neu-Badge. Die Gesamtzahl auf der Startseite nutzt dieselben Rechte. Die moderne Liste und ihre Zahlen werden mit den aktuellen Berechtigungen aufgebaut, auch wenn andere Seiten zwischengespeichert werden. Die Vorschaugrenze beschränkt die direkten Links in der bestehenden Reihenfolge. Der Wert 0 blendet die Vorschau-Links aus. Die Seite der übergeordneten Kategorie listet alle sichtbaren direkten Unterkategorien unabhängig von dieser Grenze. Der Link am Ende der Vorschau nennt die Anzahl der übrigen Unterkategorien und führt zum Abschnitt. Nachweise unter `.local/evidence/album-card-*`.

Startseiten-Slider und Tastaturreihenfolge

Die Direktwahl verknüpft Tabs und Vorschauen. Das aktive Motiv erhält den einzigen Tabstopp der Auswahl. In der Tastaturreihenfolge kommen die Schaltflächen für die vorherige und die nächste Vorschau vor der Direktwahl. Direkt danach folgt der aktive Vorschaulink. Die Steuerzeile bleibt sichtbar unter dem Motiv. Nur die aktive Vorschau gibt ihre Links frei. Der Server rendert die erste Vorschau auch dann, wenn nur ein Motiv verfügbar ist oder Skripte deaktiviert sind. Für die Auswahl gelten die bestehenden Prüfungen zur Medienfreigabe und Kategoriesichtbarkeit. Nachweise unter `.local/evidence/spotlight-tablist-*`.

Leere Suchergebnisse und Profilbezug

Die Suchroute erhält Stichwörter, Kontobezug, zulässige Albumauswahl und Formularoptionen. Ein natives Aufklappelement öffnet sich, wenn eine Korrektur möglich ist. Namen fehlender oder gesperrter Alben erscheinen nicht unter den Kriterien. Unverfügbare oder leere Profile bieten den direkten Wechsel zur allgemeinen Suche. Bei aktiven Filtern für ein verfügbares Profil setzt eine eigene Aktion die Suche für dieselbe Konto-ID zurück. Die geltenden ACP-Berechtigungen bestimmen weiterhin die Sichtbarkeit von Kategorien. Nachweise unter `.local/evidence/gallery-search-refine-*`.

Ersatzansichten bei fehlenden Vorschaubildern

Die moderne Vorschau und die Ranglistenkarten verwenden je nach gespeichertem Medientyp dasselbe lokale Symbol. Ein Vorschaulink behält den Medientitel als zugänglichen Namen. Die Symbole benötigen weder eine Netzwerkanfrage noch ein Skript. Wenn die bestehende Vorschauprüfung ein Bild findet, rendert die Galerie es über den normalen Bildpfad. Die Detailseite bestimmt weiterhin, ob das Original angezeigt oder abgespielt werden kann. Die klassischen Vorlagen verwenden ihre bisherigen Dateisymbole. Nachweise unter `.local/evidence/gallery-media-placeholder-*`.

Medientypen im Spotlight und Katalog

Der gemeinsame Medienrenderer leitet eine kurze Kennzeichnung aus bekannten gespeicherten Dateiendungen ab. Die Ranglisten nutzen dieselbe Funktion. Standbilder benötigen keine zusätzliche Typkennzeichnung. Die serverseitige Spotlight-Aktion der Startseite verwendet die vorhandene freigegebene Detailadresse. Der Slider übernimmt diese Aktion beim Wechsel des Eintrags. Nach dem Laden erzeugt er keinen zusätzlichen Link. Die Kennzeichnung bezieht sich auf den Medientyp. Ob Vorschau, Download oder Wiedergabe verfügbar sind, zeigt die Detailseite. Nachweise unter `.local/evidence/gallery-media-kind-*`.

Medienlinks im öffentlichen Profil

Das moderne Profil übergibt eine numerische Konto-ID an die vorhandene Suchroute. Die Suche speichert den Autor zusammen mit den anderen Filtern. Beim Verfeinern bleibt die ID in einem verborgenen Feld erhalten. Die angebotenen Filter wirken innerhalb dieses Profils. Beim Absenden einer neuen allgemeinen Suche entfällt der Profilbezug. Die gemeinsame Filterung prüft, ob das Profil noch existiert, und wendet dieselbe Autorenauswahl und dieselben Kategorierechte auf Trefferzahl, Karten und Detailnavigation an. Der sichtbare Name wird erneut abgefragt. Für Seitenwechsel und den Rückweg aus einem Detail gelten weiterhin die Suchreferenzen der Sitzung. Nachweise unter `.local/evidence/gallery-profile-media-*`.

Rückmeldung bei Medienaktionen

Import, Vorschaubilder und Größenänderungen verwenden dieselbe Statusanzeige neben der Bestätigung. Das gemeinsame ACP-Skript füllt sie beim Absenden. Eine weitere Auslösung aus demselben Dokument wird während der Wartezeit abgefangen. Schaltfläche und Formularwerte bleiben Teil der nativen Anfrage. Die Rückkehr über den Browserverlauf setzt die Anzeige zurück. Wenn der Browser die Anfrage abbricht und das Formular geöffnet bleibt, erklärt die Meldung, wie der Nutzer das Werkzeug erneut öffnet und das Ergebnis vor einem weiteren Versuch prüft. Die bisherige Fortschrittsadresse bleibt für angemeldete Administratoren erreichbar. Das Fenster verweist für das Ergebnis auf das aufrufende Werkzeug. Nachweise unter `.local/evidence/acp-media-pending-*`.

Speicher und Wiederherstellung für Datenbanksicherungen im ACP

Für `FOURCMS_DATABASE_BACKUP_DIR` einen absoluten, kanonischen Ordner außerhalb von Webroot und Anwendung angeben, der nur dieser Installation dient. Dem Webdienst Zugriff geben. Unter Unix gilt Modus `0700`. Neben dem Webroot liegt der Standardordner `fourcms-database-backups-…` mit einem vom kanonischen Anwendungspfad abgeleiteten Namenszusatz. Jeder konfigurierte Pfad gehört zu genau einer Installation. Das gilt auch bei einem gemeinsamen Konto des Webdienstes. Der Compose-Webdienst für die Entwicklung bindet ein eigenes dauerhaftes Volume ein. Bestehende SQL-Dateien lassen sich für Vorschau und Download manuell in den privaten Ordner verschieben. Alte Archive ohne Abschlussprüfsumme offline in einer isolierten Datenbank verwenden. Medien, Konfiguration und eine unabhängige aktuelle Sicherung getrennt aufbewahren.

Die Auswahl umfasst die Galerietabellen von 4images. Der Export sperrt die gesamte Auswahl gegen Schreibzugriffe, bis Datensätze und Anzahlen erfasst sind. Für eine Wiederherstellung ein Wartungsfenster einrichten und weitere Schreibzugriffe und Schemaänderungen anhalten. Das Datenbankkonto braucht Rechte zum Sperren, Lesen, Anlegen, Befüllen, Umbenennen und Löschen der Tabellen. Die Wiederherstellung setzt ein direkt vergebenes `TRIGGER`-Recht für das Schema oder für den gesamten Datenbankserver voraus, damit alle Trigger sichtbar sind. Angepasste Schemas mit Triggern oder Fremdschlüsseln erfordern eine betreute Wiederherstellung außerhalb des ACP. Das ACP verarbeitet vollständige eigene SQL- oder Gzip-Exporte bis 512 MiB für gespeicherte und entpackte Daten. Pro SQL-Zeile sind einschließlich Syntax bis zu 4 MiB möglich. Die Prüfsumme erkennt beschädigte und unvollständige Inhalte. Nur Sicherungen aus vertrauenswürdiger Quelle verwenden.

Die Oberfläche kopiert die Eingabedatei in einen privaten Bereich, prüft die Prüfsumme und lädt die Inhalte über gebundene Parameter in vorbereitete Tabellen mit dem installierten Schema. Die geprüften Tabellen werden in einem einzigen Umbenennungsbefehl gewechselt. Das Verhalten bei einem Serverabsturz hängt von Datenbank und Tabellen-Engine ab. Das private Protokoll nennt vorbereitete Tabellen, vorherige Tabellen und die zugehörige Wiederherstellungsdatei. Bei einem Abbruch oder einer Warnung zur Bereinigung weitere Änderungen anhalten und anhand des Protokolls feststellen, welche Tabellen aktiv sind und ob die Wiederherstellungsdatei vorliegt. Nach Änderungen an Schema oder Kontodaten kann eine erneute Anmeldung erforderlich sein. Einen aktiven Galerie-Cache vor der Freigabe leeren. Die Rückmeldung verlinkt auf die Cache-Verwaltung im ACP. Diese lässt sich auch nach erneuter Anmeldung öffnen. Nachweise unter `.local/evidence/acp-backup-*`. [MariaDB-Tabellenumbenennung](https://mariadb.com/docs/server/reference/sql-statements/data-definition/rename-table) · [MySQL-Tabellenumbenennung](https://dev.mysql.com/doc/refman/8.4/en/rename-table.html)

Download-Antworten und Rückwege in der Galerie

Die Standardgalerie unterscheidet ein nicht erreichbares Medium, ein sichtbares Medium ohne Downloadrecht, einen Download ohne gültigen Einstieg, eine fehlende lokale Datei und ein nicht erstellbares ZIP. Sichtbare Detailseiten behalten den geprüften Rückweg zu Album, Rangliste, Suche oder Leuchtkasten. Raster, Seitennavigation und Archiv des Leuchtkastens verwenden bekannte erlaubte Kategorien und berücksichtigen geerbte Rechte. Bereits vorhandene ZIP-Dateien werden als normale Anhänge ausgeliefert. Lokale Anhänge verwenden UTF-8-Dateinamen mit einem ASCII-Ersatz. Temporäre ZIPs prüfen jeden Eintrag und die Endlänge, bevor eine lokale Übergabe gezählt wird. Der ZIP32-Schreiber begrenzt Gesamtgröße und Speicherbedarf. Pro Quelldatei stehen höchstens 64 MiB zur Verfügung, bei weniger freiem PHP-Speicher entsprechend weniger. Klassische Vorlagen behalten ihre bisherige Darstellung. Externe Downloadquellen sind noch nicht verifiziert. Nachweise unter `.local/evidence/download-*`. [Dateinamen für HTTP-Anhänge](https://www.rfc-editor.org/rfc/rfc6266.html)

Empfängerauswahl und Versandbestätigung im ACP

Der Versand berücksichtigt aktive Konten, die E-Mails erlauben und eine brauchbare Adresse haben. Die Suche findet Namen oder Adressen und erhält ausgewählte Konten außerhalb der dargestellten Treffer. Ein Entwurf umfasst bis zu 50 Konten. Seine Vorschau gilt 15 Minuten. Sie bindet Nachricht, Empfänger und aktuelle Versandeinstellungen und prüft sie beim Bestätigen erneut. Vor der Übergabe an den konfigurierten Maildienst speichert und prüft der Server den Verbrauch der Bestätigung. Die Rückmeldung unterscheidet die Annahme durch den Maildienst von einer unbestätigten Annahme. Der Eingang im Zielpostfach bleibt separat zu prüfen. Bis zu sechs aktuelle Ergebnisse sind 30 Minuten abrufbar. Die Tests übergeben Nachrichten ausschließlich an ein isoliertes lokales Testpostfach. Nachweise unter `.local/evidence/acp-mail-*`.

Abmelden in Galerie und ACP

Die moderne Galerie zeigt den bestehenden Abmeldeweg im Menü für angemeldete Besucher. Die Bestätigung verwendet das Kontolayout. Klassische Vorlagen verwenden ihren bestehenden Seitenrahmen. GET und HEAD lassen die Sitzung aktiv. Das ACP-Formular sendet direkt an den ACP-Einstieg. Alte ACP-Links öffnen die Bestätigung mit festem Rückweg zur ACP-Anmeldung. Beide Formulare prüfen ein an die aktuelle Sitzung gebundenes Formular-Token. Die Abmeldung löscht den Anmeldestatus dieser Galerie und das Cookie für die dauerhafte Anmeldung in diesem Browser. Die Online-Liste wird anhand von Sitzungs-ID und Konto bereinigt. Nachweise unter `.local/evidence/signout-*`.

Galerie-Feeds und sprachabhängige Links

Die Standardgalerie erzeugt RSS 2.0 nach den vorhandenen Datenbankabfragen und Berechtigungsprüfungen. Die XML-Ausgabe maskiert die URL-Trenner und behält bisherige Beitragskennungen und Kommentaranker bei. Der Kopf der Galerie meldet dieselbe sprachabhängige Feed-Adresse, die Besucher in der Fußzeile öffnen können. Die Antwort ist privat und vom Zwischenspeichern ausgeschlossen. Lokale JPEG-, PNG-, GIF- und WebP-Vorschauen benötigen einen bestätigten Dateityp und eine gültige Dateigröße als Anhang. Der Kommentarfeed verwendet für das optionale Kanalbild JPEG, PNG oder GIF. Bei externen oder nicht prüfbaren Vorschauen entfällt der Anhang. Andere Vorlagen nutzen weiterhin ihre eigene Ausgabe. Nachweise unter `.local/evidence/gallery-rss-*`. [RSS-2.0-Spezifikation](https://www.rssboard.org/rss-specification)

Dateiprüfung und Übergabe an die Bild-Löschbestätigung

Die Prüfung arbeitet in Stapeln nach Bild-ID bis zur beim Start erfassten Obergrenze. Sie zählt alle Auffälligkeiten und hält die ersten 500 zur Prüfung vor. Über Kategorie und Start-ID lassen sich spätere Einträge gezielt prüfen. Fehlende Dateien, nicht hinterlegte Vorschauen und ungeprüfte Pfade haben eigene Status. Die optionale Prüfung öffentlicher Links verwendet HEAD über HTTP oder HTTPS auf den Standardports. DNS-Antworten werden geprüft und die Verbindung wird an eine öffentliche Zieladresse gebunden. Weiterleitungen und Proxys sind deaktiviert. Das cURL-Limit von zwei Sekunden gilt nach der DNS-Auflösung. Lokale Fehlbefunde werden beim Öffnen der vorhandenen Löschbestätigung und vor deren Schreibvorgang erneut geprüft. Ausdrücklich gespeicherte relative Webpfade gelten ohne eindeutige Zuordnung zum Speicherort als ungeprüft. Nachweise unter `.local/evidence/acp-file-audit-*`. [Adressauflösung in libcurl](https://curl.se/libcurl/c/CURLOPT_RESOLVE.html)

Schlagwörter nach Vorschau migrieren

Das Plugin listet mögliche alte Schlagwortlisten ohne Kommas. Die Verwaltung entscheidet je Eintrag, ob der angezeigte Text mehrere Schlagwörter enthält. Die Auswahl verweist auf eine begrenzte, sitzungsgebundene Vorschau mit Prüfsummen der ursprünglichen Schlagwörter. Der Server verifiziert alle ausgewählten Werte vor dem Schreiben und nutzt für die neuen Suchbegriffe dieselbe Reparaturlogik wie die Index-Wartung. InnoDB kann die Auswahl zurückrollen. Unter MyISAM zählt das Werkzeug abgeschlossene Einträge und stellt das fehlgeschlagene Bild soweit möglich wieder her. Die Warnung benennt eine nicht bestätigte Rückschreibung anhand der Bild-ID und verlinkt zur Index-Wartung. Nachweise unter `.local/evidence/acp-keywords-*`.

Suchindex warten

Die Indexaktionen im ACP verwenden geschützte POST-Formulare. Ein Stapel folgt vorhandenen Bild-IDs bis zur beim Start erfassten Obergrenze. Die installationsbezogene Sitzung speichert die Fortsetzungsposition und den gewählten Modus. Das Leeren ändert eine interne Kennung in der Einstellungstabelle. Dadurch müssen alte Durchgänge in anderen Sitzungen neu gestartet werden. Moderne Medienschreibvorgänge und die Indexwartung verwenden dieselbe benannte Sperre. InnoDB kann einen fehlgeschlagenen Schreibvorgang zurückrollen. Unter MyISAM werden die betroffenen Tabellen gesperrt und bei einem abgelehnten Bild die bisherigen Verknüpfungen und Suchbegriffe wiederhergestellt. Bei einer teilweise fehlgeschlagenen MyISAM-Leerung können die Verknüpfungen bereits entfernt sein. Prüfe dann den sichtbaren Bestand und baue den Index bei Bedarf neu auf. Die Wartung verwendet die bestehende Aufbereitung von Suchbegriffen und Stichwörtern. Nachweise unter `.local/evidence/acp-index-*`.

Galerie-Cache im ACP warten

Der vorhandene Plugin-Einstieg verwendet weiterhin seine bisherige Anmeldung. Das neue Modul prüft die Anfragemethode und verwendet den CSRF-Schutz des ACP. Es zählt und entfernt reguläre Dateien aus den sieben Standardgruppen für Seiten und Galeriedaten, einschließlich der Dateinamen mit Richtlinienversion. Nach einer 303-Weiterleitung erscheint das Ergebnis einmalig. Durch Galerieaufrufe neu erzeugte Dateien stehen im aktuellen Bestand, während die Meldung den Ausgang dieser Aktion zeigt. Jede Installation braucht einen eigenen `$cache_path`. Die Standarddateinamen enthalten keine Installationskennung. Unbekannte Einträge und symbolische Links bleiben erhalten. Nachweise unter `.local/evidence/acp-cache-*`.

Fehler je Upload-Datei in ACP und Galerie

Die gemeinsame Funktion meldet PHPs `UPLOAD_ERR_INI_SIZE` am zugehörigen Feld und liest die angezeigte Grenze aus `upload_max_filesize`. Die vorhandenen Tabs der ACP-Stapelanlage zeigen den ersten fehlerhaften Eintrag. Die Bearbeitung prüft Ersatzdateien vor Änderungen an gespeicherten Medien und berücksichtigt das ausdrückliche Löschen einer Vorschau. Die Galerie verknüpft Fehlerbeschreibungen über `aria-describedby` mit dem Eingabefeld. PHP-Anfragelimit, Galerieregeln und weitere Uploadfehler verwenden ihre jeweiligen Prüfungen. Nachweise unter `.local/evidence/upload-file-limit-*`.

Upload-Limit und erneuter Versuch im ACP und in der Galerie

Das ACP behandelt ausschließlich POST-Anfragen an `saveimages` und `updateimage`, deren bekannte Länge ein positives PHP-Limit `post_max_size` übersteigt und deren geparste Felder und Dateien leer sind. Es beantwortet sie vor dem ACP-Einstieg mit 413 und gibt einen relativen, begrenzten GET-Rücklink aus. Normale Übermittlungen und der Aufruf des Rückziels durchlaufen die vorhandenen ACP-Prüfungen. Angaben in der Anfrage erhalten Anzahl, Kategorie oder Bildkennung. Ohne Sitzungscookies kann eine erneute Anmeldung erforderlich sein, weil der ACP-Rücklink keine Sitzungskennung aus der URL übernimmt. Der Rücklink der modernen Galerie berücksichtigt weiterhin die Berechtigungen. Verwirft ein Webserver oder Proxy die Anfrage, bevor PHP läuft, bestimmt er seine eigene Fehlerseite.

Rückmeldung beim Absenden von Bildern

Die Stapelanlage im ACP und der Upload der modernen Galerie laden `templates/fourcms-upload-status.js`. Das Skript befüllt die vorhandene Statusregion, sobald die Formularprüfung des Browsers das Absenden zulässt. Der Browser übermittelt die ursprüngliche Multipart-Anfrage. Der Server bestimmt weiterhin das Prüfergebnis, den Stapelbeleg oder den Moderationsstatus. Bei der Rückkehr aus dem Browsercache ist die Statusregion wieder leer. Beide heutigen Formulare haben keinen Aufruf des alten Fortschrittsfensters. Nachweise unter `.local/evidence/upload-status-*`.

PHP-Umgebung im ACP

Der Einstieg über `admin/phpinfo.php` verwendet weiterhin die bestehende ACP-Anmeldung. Die Übersicht liest nur die angezeigten PHP-Einstellungen und Funktionsmerkmale. Uploadwerte beschreiben PHP selbst. Webserver und Galerie können weitere Grenzen setzen. Der vollständige native Bericht erfordert eine Administratorsitzung, einen POST und den CSRF-Token der Sitzung. Die Antwort darf nicht zwischengespeichert werden. Browseraufnahmen zeigen nur die Übersicht. Tests des Rohberichts laufen in temporären Testcontainern und speichern dessen Inhalt nicht. Nachweise unter `.local/evidence/` beginnen mit `acp-runtime-`.

Dateivorschauen und MP3-Wiedergabe in der modernen Galerie

Die moderne Medienansicht übergibt Dateiformat, lokales Vorschaubild und Status an die Vorlage. Dieselbe Vorlage stellt Dokumente, Archive, ältere Formate und eine nicht ladbare Medienvorschau dar. Die Dateikarten rufen die Originaldatei nicht auf. Der Download bleibt eine separat berechtigte Galerie-Aktion. Fehlen das lokale Original und ein Alternativziel, entfallen Download-Aktionen und Downloadfreigabe. Eine vorhandene Datei mit deaktiviertem Vorschauformat und ein hinterlegtes Alternativziel bleiben unter den bisherigen Berechtigungen abrufbar. Die einzelnen Medien-Patches ersetzen nur die geprüften Originalvorlagen. WAV und MP3 verwenden dieselbe Vorlage mit Browser-Player. Nachweise unter `.local/evidence/` beginnen mit `file-preview-`.

Kommentarmoderation und Rückkehr zur Galerie

Die moderne Detailseite übernimmt den geprüften Galerie-Einstieg in die Moderationslinks für Bildbesitzer. Das Formular verwendet ihn in der POST-URL. Die Bestätigung nutzt den bestehenden Sitzungseintrag pro Aktion und prüft erneut, ob Bild und Diskussion sichtbar sind. Der direkte Sprung zum Kommentar setzt voraus, dass er noch zum Bild gehört. Nach einer Löschung oder bei einem inzwischen fehlenden Kommentar führt der Rückweg zur sichtbaren Diskussion. Der Abruf unterstützt auch ältere Bestätigungen. Die Kommentarverwaltung im ACP verwendet ihre eigenen Routen. Nachweise unter `.local/evidence/` beginnen mit `comment-moderation-return-`.

Eigene Bilder bearbeiten und zur Galerie zurückkehren

Die moderne Bilddetailseite übernimmt den Einstieg in die Links zum Bearbeiten und Löschen eigener Bilder. Das Formular prüft die Angaben erneut und übernimmt sie in seine POST-URL. Die Angaben dienen dem Rückweg. Der Schreibvorgang verwendet die bestehenden Mitglieds-, Kategorie- und Revisionsprüfungen. Bildbestätigungen speichern den Rückweg in der bisherigen Sitzung und prüfen vor dem Anzeigen des Links Bildsichtbarkeit und Galerie-Zugriff erneut. Nach einer Löschung geht es zur geprüften Ursprungsliste oder zu einem sichtbaren Album. Bestätigungen aus der Zeit vor dem Speichern des Navigationskontexts verwenden weiterhin ihren gespeicherten Link. Nur ein GET verbraucht eine Bestätigung. Nachweise unter `.local/evidence/` beginnen mit `contributor-origin-`.

Rückkehr zur ursprünglichen Galerieansicht aus einer E-Card

Die moderne Bilddetailseite gibt ihre geprüften Navigationsparameter bei bestehender Versandberechtigung an das E-Card-Formular weiter. Formular und Rücklink verwenden die Prüfungen der Detailseite für Album, Suche, Rangliste und Leuchtkasten. Bearbeiten, Versand und Bestätigung übernehmen den mit dem Entwurf hinterlegten Einstieg. Die Bestätigung prüft Einstieg und Bildsichtbarkeit vor Ausgabe des Rücklinks erneut. Ältere offene Entwürfe und Bestätigungen ohne Einstieg führen direkt zum Bild. Die Links für Empfänger und E-Mails bleiben von der Navigation des Absenders unabhängig. Die Nachweise beginnen mit `postcard-origin-` unter `.local/evidence/`.

E-Card-Vorschau und Versandbestätigungen

Der Verweis auf den Entwurf kennzeichnet nach der Mailübergabe auch die einmalig abrufbare Bestätigung. Die Sitzung des Absenders hält bis zu zwölf Bestätigungen, jeweils bis zu dreißig Minuten. Nur ein GET verbraucht die angeforderte Bestätigung. Beim Abruf der HTTP-Kopfzeilen bleibt sie verfügbar. Eine vor dem Update ausgestellte Bestätigung lässt sich über den bisherigen Link noch einmal öffnen. Vor Ausgabe des Bildlinks prüft der Rückweg die aktuelle Sichtbarkeit des Bildes. Die Vorschau führt direkt zur Bilddetailseite. Die Nachweise beginnen mit `postcard-receipts-` unter `.local/evidence/`.

Leuchtkasten-Aktionen auf Ranglistenkarten

Ranglistenkarten verwenden das vorhandene serverseitige Leuchtkasten-Formular für berechtigte Mitglieder. Ausgabe und Verarbeitung verwenden dieselben Hilfsfunktionen für Kennzahl und URL. Die Verarbeitung liest das Album aus der Aktions-URL und prüft den Ranglistenbereich vor jeder Änderung. Bei entzogenem Zugriff führt der Rückweg zur ungefilterten Rangliste derselben Kennzahl. Der Bildtitel ist Teil der für Hilfstechnik lesbaren Schaltflächenbeschriftung. Die kompakte Symbolschaltfläche übernimmt die Gestaltung der Albumliste. Im schmalen Raster stehen Album und Name des Beitragenden untereinander neben der Schaltfläche. Die Nachweise beginnen mit `ranking-actions-` unter `.local/evidence/`.

Leuchtkasten-Aktionen aus der Trefferliste

Die Formulare der Suchkarten führen den aktiven Suchverweis, die gewählte Seitengröße und die tatsächlich angezeigte Seite mit. Die Suche prüft Suchverweis und Größe aus der Aktionsadresse, bevor der gemeinsame Leuchtkasten-Helfer Änderungen speichern kann. Eine Aktion aus der Trefferliste mit fehlendem oder ersetztem Verweis nutzt den vorhandenen Hinweis zur nicht mehr aktiven Suche. Das Formular zur Seitengröße sendet seinen Suchverweis weiterhin in den eigenen POST-Feldern. Für direkt geöffnete Bilddetails, den Leuchtkasten und Alben gelten die jeweiligen Kontextregeln. Laufzeit-, Browser- und Patchnachweise stehen in `.local/evidence/search-saved-return-*`.

Rückkehr zur Albumseite

Links in der modernisierten Galerie führen neben der Seite die geprüfte Seitengröße mit. Eine in einem anderen Tab gespeicherte Größe wirkt sich auf gewöhnliche Albumaufrufe ohne diesen Kontext aus. Detailaktionen und Nachbarbilder behalten die ursprüngliche Seite und Größe. Albumlinks und Weiterleitungen des Leuchtkastens verwenden die tatsächlich angezeigte Seite aus der bestehenden Seitennavigation. Für den Rückweg gelten dieselben Kategorie- und Bildrechte wie im Album. Die Prüfung historischer Patchstände steht in `.local/evidence/album-return-history.txt`. Laufzeit- und Browsernachweise beginnen mit `album-return-`.

Rückkehr zur Liste veröffentlichter Medien

Aktionen aus der Liste führen in der Administratorsitzung einen Verweis auf ihre ursprüngliche Seite mit. Die Sitzung hält bis zu zwölf solcher Verweise vor. Das Bearbeitungsformular, die Weiterleitung nach dem Speichern und die Meldung zu einem nicht verfügbaren Bild behalten den Rückweg. Die Löschbestätigung übernimmt ihn in die vorhandenen Bestätigungs- und Ergebnisdatensätze. Beim Neuladen einer bereits angezeigten Löschmeldung führt der Weg weiterhin zu den ursprünglichen Treffern, solange der Verweis verfügbar ist. Öffnet sich eine Aktion ohne gültigen Verweis, ist die allgemeine Liste das Standardziel. Der Verweis steuert nur die Navigation. Nachweise stehen in `.local/evidence/published-return-*`.

Rückkehr zur Medienfreigabe

Nach einer Entscheidung oder gespeicherten Bearbeitung führt ein eigener Verweis zur einmaligen Meldung in der Administratorsitzung. Sie gehört zu den ursprünglichen Filtern. Die Sitzung hält bis zu zwölf ungelesene Ergebnisse vor. Beim Neuladen, bei einem unbekannten Verweis oder bei abweichenden Filtern erscheint die Warteschlange ohne diese Meldung. Die Bearbeitung eines offenen Mediums führt die ursprünglichen Filter in ihren Links und im Formularziel mit. Diese steuern nur die Navigation. Die bearbeitete Kategorie stammt weiterhin aus den abgesendeten Formularfeldern. Verlässt ein Medium die Trefferliste, gelten die vorhandenen Seitengrenzen. Nachweise stehen in `.local/evidence/review-return-*`.

Upload und Freigabe

Die Upload-Bestätigung bleibt auf die einreichende Sitzung beschränkt und erklärt die Prüfung und die Sichtbarkeitsbedingungen. Die Freigabe übergibt die neu vergebene ID erst an das Ergebnis, wenn der offene Eintrag entfernt wurde. Das ACP kann auch frühere Meldungen ohne Veröffentlichungs-ID anzeigen. Vor dem Ausgeben der Links lädt es die aktiven veröffentlichten Datensätze gemeinsam und prüft dieselben Kategorie- und Bildrechte wie die Galerie. Schlägt diese zusätzliche Abfrage fehl, zeigt das ACP die gespeicherte Entscheidung weiterhin an. Die vorhandene Veröffentlichungs- und Wiederherstellungslogik bestimmt weiterhin das jeweilige Ergebnis. Nachweise stehen in `.local/evidence/upload-to-gallery-*`.

Rückkehr zur Kommentarsuche

Gefilterte Trefferseiten halten die geprüften Kriterien und die Seite in der Administratorsitzung. Aktionslinks und Formulare führen einen kurzen Verweis darauf mit. Das gilt für die Löschvorschau einzelner und mehrerer Kommentare, Eingabefehler, abgebrochene Formulare und erfolgreiche Änderungen. Bei der Rückkehr zur Suche erscheint die jüngste Erfolgsmeldung für deren Filter und Seite einmal. Das gilt auch, wenn die Seitennummer nach dem Löschen zurückgesetzt werden muss. Die zwölf zuletzt erzeugten Suchkontexte bleiben innerhalb der Sitzung verfügbar. Ein fehlender oder abgelaufener Verweis führt zu den allgemeinen Ergebnissen. Bei Moderationslinks aus der Galerie bleibt die allgemeine Übersicht der Rückweg. Der Suchkontext steuert nur die Navigation. Nachweise stehen in `.local/evidence/comment-list-return-*`.

Kommentarmoderation und Galerielinks

Die Kommentarliste liest den Bildkontext mit den Suchergebnissen. Bearbeitung und Löschvorschau laden ihn getrennt von der gespeicherten Kommentarrevision. Ein Galerielink setzt ein vorhandenes, aktives Bild mit eingeschalteten Kommentaren und dieselben Kategorie-, Bild- und Leserechte wie in der Galerie voraus. Der übersetzte Link führt zum vorhandenen Kommentaranker. Über die bestehenden Administratoraktionen in der Galerie gelangt man zur Bearbeitung oder Löschvorschau für diesen Kommentar. Das Löschen erfordert weiterhin eine Bestätigung. Automatisierte Browserprüfungen stehen in `.local/evidence/moderation-link-browser.txt`. Die Prüfungen in `check_comments` decken Bildsichtbarkeit, ausgeblendete Diskussionen, fehlende Bilder, beide Moderationsziele und Eingabefehler ab.

Rückmeldung zu Galeriekommentaren

Bei Eingabe- und Speicherfehlern steht die übersetzte, als Text ausgegebene Meldung oberhalb der vorhandenen Felder, sofern das Formular verfügbar bleibt. Der Formularanker führt auch ohne Skripte zum Entwurf. Nach dem Speichern erhält die Weiterleitung den Galeriekontext und führt zum neuen Kommentar. Die Sitzung hält bis zu acht ausstehende Bestätigungen nach Kommentar-ID und zugehörigem Bild vor. Der passende Aufruf verbraucht seine Bestätigung. Klassische Vorlagen verwenden die bisherige Seitenmeldung.

Nachweise · `.local/evidence/comment-feedback-php{84,85,86}-verified.log`, `comment-feedback-browser-final.log` und `comment-feedback-history.log`. Im Browser wurde das abgelehnte Formular geprüft. Der HTTP-Test deckt die Ablehnung durch die Datenbank und die einmalige Bestätigung nach erfolgreichem Speichern ab.

Kommentarrechte der Galerie

Die Detailseite in `default_960px` prüft vor dem Speichern das Leserecht, das auch die Anzeige der Diskussion steuert. Der Schreibvorgang prüft im selben Datenbankbefehl, ob das Bild aktiv ist und zum geprüften Album gehört. Kategorie- und Gruppenrechte stammen aus dem Berechtigungsstand der laufenden Anfrage. Im ACP erklärt das Feld für das Schreibrecht die Voraussetzung für die modernisierte Galerie. Der Kommentar-Feed berücksichtigt weiterhin die gespeicherte Diskussionseinstellung und das Leserecht.

Nachweise · `.local/evidence/comment-access-php{84,85,86}-final.log`, `comment-access-browser-final.log` und `comment-access-history.log`.

Bildsichtbarkeit und Kommentare

Die beiden ACP-Formulare und der Editor für eigene Galeriebilder senden die bisherigen Zahlenwerte. Vor jedem Kontrollkästchen steht ein verborgenes Feld mit dem Wert `0`. Bei gesetztem Häkchen folgt `1`, und PHP übernimmt den letzten Wert. Die bisherigen Rechte-, Versions- und Speicherprüfungen bleiben wirksam. Die Albumrechte bestimmen weiterhin den Zugang. Kommentare einer ausgeblendeten Diskussion bleiben gespeichert.

Nachweise · `.local/evidence/image-checkboxes-browser-final.log`, `image-checkboxes-php{84,85,86}-final.log`.

Ranglistenauswahl auf der Mediendetailseite

Die Detailseite baut die Links zu Nachbarmedien und die Leuchtkasten-Aktionen aus der bereits geprüften Ranglistenauswahl. Die Medienvorschauen folgen der Reihenfolge des Albums. Die gewählte Rangliste bleibt nach beiden Aktionen erreichbar. Direkte Rücklinks prüfen weiterhin die Kennzahl und die Sichtbarkeit des Albums. Bei einer manuell zusammengestellten URL prüft das den Zugriff auf die Rangliste. Der Navigationspfad verwendet eine Rangliste mit Albumfilter nur, wenn sie zum Album des Bildes gehört.

Nachweise · `.local/evidence/ranking-journey-php{84,85,86}.log`, `ranking-journey-history.log` und `ranking-journey-browser-final.log`.

Datumsprüfung für wartende Bilder

Der Editor nutzt die konfigurierte PHP-Zeitzone. Bleibt das Datum unverändert, wird der ursprüngliche Zeitpunkt gespeichert. Der Server prüft geänderte Datumswerte vor jedem Schreibzugriff auf Dateien oder Metadaten. Bei ungültigen Werten wird der übersetzte Fehlerhinweis dem Datumsfeld zugeordnet. Andere Texteingaben bleiben im Formular. Ein leeres Datum verwendet weiterhin die aktuelle Zeit.

Nachweise · `.local/evidence/pending-date-php{84,85,86}.log` und `pending-date-browser-final.log`. Die Gestaltung einer übergreifenden Datumsauswahl bleibt ein Gesprächspunkt.

Einzeln entfernbare Stichwörter in Medienformularen

Die beiden gemeinsamen Browser-Dateien laden nur in den fünf Metadatenformularen. Die erweiterte Eingabe sendet weiter das bisherige benannte Textfeld. Bei unveränderter Stichwortliste erhält sie den ursprünglichen Formularwert und übergibt beim Speichern auch einen offenen Eintrag. Enter, Kommas und eingefügte Zeilenumbrüche trennen Stichwörter. Suchfilter bleiben Textfelder mit ihrer bisherigen Suchlogik.

Direkte Galerie-Uploads und Änderungen eigener Bilder nutzen den ursprünglichen Stichwortmodus des Suchindex. Der gemeinsame Helfer indexiert auch beim Bearbeiten veröffentlichter Bilder und bei der Stapelanlage im ACP. Beim Speichern wird der Index des betroffenen Bildes aktualisiert. Ältere Einträge lassen sich über „Suchindex neu erstellen“ im ACP auffrischen.

Browser-Nachweise · `.local/evidence/keyword-input-{chromium,firefox}-verified.log`. HTTP-Nachweise · `.local/evidence/keyword-input-php85-verified.log` und `keyword-input-php{84,86}-writable.log` mit schreibbaren Medien sowie `keyword-input-php{84,86}-verified.log` mit schreibgeschütztem Webverzeichnis. Ohne Skripte bleibt das kommaseparierte Textfeld verfügbar. Screenreader und echte Touchgeräte bleiben offen.

4cms-Entwicklungsversion in den Fußzeilen

Die Galerie und das ACP einschließlich Anmeldung zeigen die übersetzte 4cms-Entwicklungskennzeichnung und den freigegebenen Copyright-Hinweis für Sunny C. In der Galerie bleibt der Originalhinweis von 4images samt Copyright erhalten. Die 4images-Version steht in beiden Bereichen separat. Die gemeinsame Produktkennzeichnung zusammen mit Verwaltung, Galeriekontext und Fußzeilenvorlage installieren. Eine eigene Versionsnummer wird bei der Freigabe zur Veröffentlichung vergeben.

Browser-Nachweise · `.local/evidence/footer-identity-{chromium,firefox}-run2.log`. ACP-Anmeldung und Galerie werden serverseitig gerendert.

Pfeile und aktive Vorschau im Startseiten-Slider

Die Pfeile verwenden die vorhandenen übersetzten Schaltflächennamen. Die gesamte Schaltfläche bleibt anklickbar. Die ausgewählte Bildvorschau hat eine dezente Fläche und eine Markierung. Der Fokusrahmen folgt der Tastatur. Bei erzwungenen Farben verwendet die Markierung eine Systemfarbe. Ohne Skripte führt die anfängliche Vorschau weiterhin zum Bild. Startseitenvorlage und Galerie-Stylesheet gemeinsam aktualisieren.

Browser-Nachweise · `.local/evidence/spotlight-controls-{chromium,firefox}-verified.log` und `spotlight-controls-navigation-run2.log`. Die öffentliche Galerieprüfung bestand auf PHP 8.4.28, 8.5.13 und 8.6.0. HTTP-Nachweise · `spotlight-controls-php{84,85,86}.log`. Screenreader und echte Touchgeräte bleiben offen.

Navigationspfade und Navigationseinstellungen im ACP

Das ACP nutzt einen benannten, geordneten Pfad und markiert die aktuelle Seite. Eine bestehende Kategorie zeigt ihren gespeicherten Namen und ihr Oberalbum auch dann, wenn eine Validierung den Entwurf erneut anzeigt. Beim Anlegen oder Löschen einer Kategorie bleiben die übergeordneten Datensätze verlinkt. Der Bildeditor verlinkt die Bildliste. Beim Löschen führt der Pfad zur selben gefilterten Suche wie „Abbrechen“. Das Trennzeichenfeld fehlt im Formular und in der Suche. Übermittelt ein altes Formular das Feld trotzdem, lehnt der Server die Anfrage vor dem Speichern ab. Der gespeicherte Wert bleibt für klassische Vorlagen erhalten.

Browser-Nachweise · `.local/evidence/acp-breadcrumbs-{chromium,firefox}-run2.log`. Die Einstellung bei 918 Pixeln ist in `acp-breadcrumbs-navigation-settings-918.png` dokumentiert. HTTP-Nachweise · `acp-breadcrumbs-php{84,85,86}-run2.log`. Screenreader und echte Touchgeräte bleiben offen.

Automatische Navigationspfade in der Galerie

Die öffentliche Galerie rendert einen benannten Navigationsbereich mit genau einem aktuellen Eintrag. Albumpfade beachten die Rechte der betrachtenden Person. Die Albumliste übergibt die ursprüngliche Seite im Medienlink, sodass der Rückweg auch ohne Herkunftsheader funktioniert. Suche und Leuchtkasten verwenden dieselben URLs wie ihre bestehenden Rücklinks. Eine auf ein Album begrenzte Rangliste kann im Detailpfad nur bei einem Bild aus diesem Album erscheinen. Uploads aus einer festen Kategorie zeigen die sichtbare Hierarchie. Allgemeine Kontoseiten und Fehlermeldungen verlinken zur Galeriestartseite.

Browser-Nachweise · `.local/evidence/gallery-breadcrumbs-browser-run2.log` und `.local/evidence/gallery-breadcrumbs-navigation-run2.log`. HTTP-Nachweise · `.local/evidence/gallery-breadcrumbs-php{84,85,86}-run4.log`. Screenreader und echte Touchgeräte bleiben offen. Die Navigation in der Verwaltung ist ein eigener Bereich.

Zeilenumbruch beim Neu-Badge im Spotlight

Die Badge-Gruppe richtete ihre Breite nach ihrem Inhalt. Bei nur einem Badge wurde dessen Prozentbreite innerhalb dieser schmalen Gruppe berechnet, sodass die Beschriftung umbrach. Die Gruppe nutzt jetzt den Platz zwischen den seitlichen Innenabständen des Spotlight. Der Bildlink bleibt unter den Badges anklickbar.

Der Browsertest reproduziert den ursprünglichen Umbruch bei 918 Pixeln. Chromium und Firefox prüften Englisch, Deutsch und Spanisch von 320 bis 1440 Pixeln, einschließlich beider Seiten des Layout-Wechsels. Nachweise · `.local/evidence/spotlight-bug-*`. Diese Änderung betrifft das Galerie-Stylesheet.

Bewertungen auf hervorgehobenen Bildern und in weiteren Ranglisten

Der Startseiten-Slider und die einzelne Zufallsvorschau zeigen denselben Stern mit Durchschnitt auf dem Bild. Beide teilen sich den Bereich über dem Motiv mit dem Neu-Badge, ohne den Bildlink zu blockieren. Startseiten-Kacheln, Alben, Suche und Leuchtkasten verwenden das bisherige Thumbnail-Badge. Aufrufe und Downloads behalten ihre Hauptkennzahl mit einem gültigen Durchschnitt daneben. Beide Vorschauvorlagen, das Stylesheet und die Ranglistenausgabe gemeinsam aktualisieren.

Die Galerieprüfung bestand unter PHP 8.4.28 und 8.6.0 mit schreibgeschütztem Anwendungsverzeichnis und unter PHP 8.5.13 mit schreibbarem Anwendungsverzeichnis. Sie prüft die einmalige Anzeige auf dem Bild sowie das Ausblenden von Werten ohne Stimmen oder außerhalb der Skala in beiden Ranglisten. Lokale Nachweise · `.local/evidence/ratings-coverage-*`. Screenreader und echte Touchgeräte bleiben offen.

Rückweg zum Leuchtkasten

Die Mediendetailseite verlinkt auf den eigenen Leuchtkasten des angemeldeten Kontos und behält die beim Einstieg verwendete Seitengröße bei. Der Leuchtkasten begrenzt eine veraltete Seitennummer auf die letzte verfügbare Seite. Nach dem Entfernen aus der Detailseite bleibt der Rückweg erhalten. Ein leerer Leuchtkasten zeigt keine Albumnachbarn als gespeicherte Medien. Bewertung und Kommentar behalten die Herkunft, und das Entfernen trägt sie durch die Weiterleitung. Die Suche nutzt dieselbe serverseitige Prüfung der Seitengröße.

Die Galerieprüfung lief auf PHP 8.4.28 und 8.6.0 mit schreibgeschütztem Anwendungsverzeichnis und auf PHP 8.5.13 mit schreibbarem Anwendungsverzeichnis. PHP-Nachweise unter `.local/evidence/gallery-lightbox-return-php{84,85,86}-verified.log`. Browser-Nachweise unter `.local/evidence/gallery-lightbox-return-{chromium,firefox}.log`. Screenreader und echte Touchgeräte bleiben offen.

Rückweg zur Suche und zu neuen Bildern

Die Mediendetailseite zeigt je nach Herkunft den Rücklink zur Suche oder zu „Neue Bilder“. Trefferlinks enthalten eine interne Kennung der aktuellen Suche in der Sitzung sowie Seite und Seitengröße. Die aktuellen Berechtigungen bestimmen weiterhin die Treffer. Nach einer neuen Suche führen alte Blätter- und Rücklinks mit einem Hinweis zum leeren Suchformular. Detailseiten mit abgelaufener Kennung nutzen den Albumkontext. Kommentare und Bewertungen verwenden dasselbe Formularziel der Detailseite.

Die Galerieprüfung bestand unter PHP 8.4.28 und 8.6.0 mit schreibgeschütztem Anwendungsverzeichnis und unter PHP 8.5.13 mit schreibbarem Anwendungsverzeichnis. Lokale Nachweise · `.local/evidence/gallery-search-return-*`. Screenreader und echte Touchgeräte bleiben offen.

Systemdarstellung ohne JavaScript

Die Verwaltung und beide Einstiege in die Einrichtung folgen der Systemdarstellung, solange das Skript keine Auswahl anwendet oder nicht verfügbar ist. Die ausdrückliche Wahl von Hell oder Dunkel verwendet weiterhin die bisherige Steuerung und Speicherung. In der Bildliste wurden Seitenhintergrund, Statusfarben, Feldhintergründe und Auswahlpfeil beim Systemwechsel ohne JavaScript geprüft. Eigene Browserprüfungen decken Archivassistent und Installer ab.

Die Laufzeitprüfungen verwendeten PHP 8.4.28 und 8.6.0 mit schreibgeschütztem Anwendungsverzeichnis und PHP 8.5.13 mit schreibbarem Anwendungsverzeichnis. Lokale Nachweise · `.local/evidence/acp-system-theme-*`. Screenreader und echte Touchgeräte bleiben offen.

Statistikbereich in der Bildbearbeitung

Die Auswahlfelder für Sichtbarkeit und Kommentare sind direkt sichtbar. Die Statistik beginnt eingeklappt und erfordert die bisherige ausdrückliche Auswahl. Die Zusammenfassung zeigt an, wenn alle vier Werte zum Speichern ausgewählt sind. Fehler im Statistikbereich öffnen den Abschnitt mit zugeordneten Hinweisen erneut. War die Speicherauswahl gültig, bleiben die eingegebenen Werte sichtbar. Das Bewertungsfeld erklärt den öffentlichen Wertebereich. Der lokale Browsertest klappt den Bereich auf und zu und prüft die Formulardaten, ohne Änderungen an der Demo zu speichern.

Die Prüfung der Bildbearbeitung bestand unter PHP 8.4.28 und 8.6.0 mit schreibgeschütztem Anwendungsverzeichnis und unter PHP 8.5.13 mit schreibbarem Anwendungsverzeichnis. Lokale Nachweise · `.local/evidence/acp-image-statistics-*`. Screenreader und echte Touchgeräte bleiben offen.

Bewertungsskala der öffentlichen Galerie

Vorschauen zeigen den Durchschnitt, sobald Stimmen vorliegen und der Wert zur Galerieskala passt. Die Detailseite zeigt auch bei nicht verfügbarer Bewertung die Stimmenzahl. Die Bewertungsrangliste verwendet vergleichbare Werte. Die Stimmenrangliste zählt unabhängig vom Durchschnitt. Bei fehlenden vergleichbaren Bewertungen erklärt ein Hinweis den Grund. Gespeicherte Ausreißer bleiben in der Verwaltung sichtbar. Gemeinsame Bildausgabe, Galeriekontext, Ranglisten und Vorlagen zusammen aktualisieren.

Die Galerieprüfung bestand unter PHP 8.4.28 und 8.6.0 mit schreibgeschütztem Anwendungsverzeichnis und unter PHP 8.5.13 mit schreibbarem Anwendungsverzeichnis. Lokale Nachweise · `.local/evidence/gallery-rating-scale-*`. Screenreader und echte Touchgeräte bleiben offen.

Bewertungen in der Bildverwaltung

Liste und Raster zeigen Bewertung und Stimmenzahl bei den Bildangaben, auch bei fehlender Vorschau. Bilder ohne Stimmen sind als unbewertet gekennzeichnet. Werte außerhalb der Skala behalten ihren gespeicherten Wert und einen erklärenden Hinweis. Nach einer Sicherung Abfrage, Ansicht und Stylesheet der Bildliste gemeinsam aktualisieren.

Die Prüfung der Bildverwaltung bestand unter PHP 8.4.28 und 8.6.0 mit schreibgeschütztem Anwendungsverzeichnis und unter PHP 8.5.13 mit schreibbarem Anwendungsverzeichnis. Lokale Nachweise · `.local/evidence/acp-library-ratings-*`. Screenreader und echte Touchgeräte bleiben offen.

Bewertungen in der Verwaltungsübersicht

Die Bewertungsrangliste nutzt die Skala der Galerie und gibt für jeden Eintrag die Zahl der Stimmen an. Werte ohne Stimmen fehlen in der Rangliste. Ein gespeicherter Wert außerhalb der Skala bleibt mit Hinweis und ohne Vergleichsbalken sichtbar. Andere Kennzahlen behalten ihre Summen und relativen Balken. Die PHP-Datei und das Stylesheet der Übersicht gemeinsam aktualisieren.

Die Prüfung der Übersicht bestand unter PHP 8.4.28 und 8.6.0 mit schreibgeschütztem Anwendungsverzeichnis und unter PHP 8.5.13 mit schreibbarem Anwendungsverzeichnis. Lokale Nachweise · `.local/evidence/acp-rating-rank-*`. Screenreader und echte Touchgeräte bleiben offen.

Bewertungen in gemeinsamen Medienvorschauen

Bewertete Medien zeigen ihren Durchschnitt direkt auf dem Thumbnail in Startseitenlisten, Alben, Suchergebnissen und der Lightbox. In der kompakten Liste passt das kleinere Badge neben die vorhandene Neu-Markierung. Zufallsbilder und Slider zeigen den Durchschnitt bei den Bildangaben. Der Stern dient der visuellen Orientierung. Die Bewertung hat eine lokalisierte Beschriftung für Hilfstechniken. Der Durchschnitt erscheint ab der ersten Stimme. Auf der Detailseite steht die Stimmenzahl. Die Ranglisten nutzen weiterhin die gewählte Kennzahl.

Chromium und Firefox prüften Raster, kompakte Liste und große Vorschauen auf Startseite und Album, schmale Bildschirme und die Ansicht ohne Skript. Die HTTP-Prüfungen prüfen die Zuordnung zum richtigen Medium auf Startseite, im Album, in Suchergebnissen und in der Lightbox sowie den Unterschied zwischen bewerteten und unbewerteten Einträgen. Nach einer Sicherung Galeriekontext, Thumbnail- und Zufallsbildvorlage und kompiliertes Stylesheet gemeinsam aktualisieren. Echte Geräte und Screenreader bleiben offen.

Die Galerieprüfungen bestanden unter PHP 8.4.28 und 8.6.0 mit schreibgeschütztem Anwendungsverzeichnis und unter PHP 8.5.13 mit schreibbarem Anwendungsverzeichnis. Lokale Nachweise · `.local/evidence/gallery-preview-rating-*`.

Kompakte Zufallsbild-Vorschauen mit Text auf dem Motiv

Die eigenständige Zufallsbild-Karte und der Startseiten-Slider auf schmalen Bildschirmen zeigen Titel und Metadaten auf einer kontrastreichen Fläche im Motiv. Über längeren Bildunterschriften bleibt ein Teil des Motivs frei. „Neu“ bleibt als Badge auf dem Bild. Ersatzsymbole für fehlende Vorschaubilder haben über dem Text ihren eigenen Platz. Der breite Startseiten-Slider behält die Anordnung mit Text und Motiv. Kategoriebezogene Zufallsbilder nutzen dieselbe Darstellung, wenn sie aktiviert sind.

Chromium und Firefox prüften Startseite, Rangliste, Suche, Lightbox, Album und Detailseite bei 320, 390 und 1440 Pixeln einschließlich der schmalen Ansicht ohne JavaScript. Die Browserprüfungen decken lange Namen sowie Audio- und Videovorschauen ab. Der Diskussionstest im Browser prüft das Ersatzsymbol oberhalb des Textes. Nach einer Sicherung das kompilierte Stylesheet und die Integration der Kategorie-Zufallsvorschau gemeinsam aktualisieren. Echte Geräte und Screenreader bleiben offen.

Lokale Nachweise · `.local/evidence/compact-random-card-*`.

Trenner und Aktionen auf der Mediendetailseite

Sind beide Nachbarvorschauen vorhanden, trennt sie eine kurze Linie. Sie steht nebeneinander senkrecht und untereinander waagerecht. Die Kommentarzahl steht als Badge am Diskussionslink. „Bearbeiten“ und „Löschen“ haben lesbare Beschriftungen ohne Klammern. Bei breiten Ansichten mit Maus liegen berechtigte Aktionen im Bildbereich. Bei Touch, schmalen Ansichten und eingebetteten Playern stehen sie unter dem Medium. Die Tab-Reihenfolge folgt der sichtbaren Anordnung.

Chromium und Firefox prüften null, eine und zwei Nachbarvorschauen sowie die Aktionen für Bilder und Player, die Tab-Reihenfolge, die schmale Ansicht und die Bedienung ohne Skripte. Chromium prüfte zusätzlich eine simulierte breite Touchansicht. Die vorhandene Beispieldiskussion deckt das Badge und die Kommentar-Direktlinks ab. Nach einer Sicherung die Integration der Detailseite, die Detailvorlage und das kompilierte Galeriestylesheet gemeinsam aktualisieren. Echte Geräte und Screenreader bleiben offen.

Lokale Nachweise · `.local/evidence/detail-preview-divider-*`.

Rückweg zur Rangliste bleibt beim Kommentieren erhalten

Das Kommentarformular übermittelt die geprüfte Ranglistenauswahl an die Detailseite des Mediums. Der Rücklink führt nach dem Speichern und nach Eingabefehlern zur gewählten Rangfolge und zum gewählten Album. Bei Eingabefehlern bleibt der Entwurf im Formular.

Chromium und Firefox prüften die Formularziele einschließlich einer schmalen Ansicht und ohne Skripte. Die HTTP-Prüfungen decken den Fehler bei fehlender CAPTCHA-Eingabe mit erhaltenem Entwurf und einen erfolgreich gespeicherten Kommentar in einem isolierten Album ab. Alle neun bekannten Ausgangsstände der Detailseite ergeben dieselbe Zieldatei. Nach einer Sicherung die Integration der Detailseite, die Kommentarvorlage und den gemeinsamen Galeriekontext zusammen aktualisieren. Echte Geräte und Screenreader bleiben offen.

Lokale Nachweise · `.local/evidence/ranking-comment-*`.

Von einem Medium zurück zur gewählten Rangliste

Beim Öffnen eines Mediums aus „Top-Bilder“ erscheint über dem Albumpfad ein Rücklink. Er öffnet dieselbe Rangfolge mit dem gewählten Albumfilter und der aktiven Sprache. Vor der Anzeige prüft 4cms die Rangfolge, das gewählte Album und seine Oberalben erneut. Über den Albumpfad bleibt die Sammlung des Mediums erreichbar.

Chromium und Firefox prüften den Tastaturrückweg bei 320 und 1440 Pixeln, einschließlich der schmalen Ansicht ohne JavaScript. Die HTTP-Prüfungen decken alle vier Rangfolgen, die globale Rangliste sowie ungültige und nicht verfügbare Albumfilter ab. Nach einer Sicherung Rangliste, Galeriekontext, Detailvorlage und kompiliertes Stylesheet gemeinsam aktualisieren. Echte Geräte und Screenreader bleiben offen.

Lokale Nachweise · `.local/evidence/gallery-ranking-return-*`.

Kategorie im Seitenkopf und Rückweg zur Übersicht

Beim Bearbeiten steht der gespeicherte Kategoriename im Seitenkopf. Der Navigationspfad führt zur Kategorieübersicht zurück. Der erste Formularabschnitt heißt „Name und Beschreibung“. Kategorie-ID, Upload-Einstieg und „Abbrechen“ bleiben verfügbar. Bei Eingabefehlern zeigt das Formular die Entwurfswerte und der Seitenkopf nennt weiterhin den geöffneten Datensatz.

Chromium und Firefox prüften Überschrift und Tastaturrückweg bei 320 und 1440 Pixeln im hellen und dunklen Design, einschließlich der schmalen Ansicht ohne JavaScript. Die HTTP-Prüfung deckt einen Kategorienamen mit kaufmännischem Und ab. Beide früheren Fassungen des gemeinsamen ACP-Seitenkopfs lassen sich aktualisieren. Nach einer Sicherung Seitenkopf und Kategorieeditor gemeinsam aktualisieren. Echte Geräte und Screenreader bleiben offen.

Lokale Nachweise · `.local/evidence/category-heading-*`.

ACP-Menü bleibt beim Scrollen erreichbar

Die gemeinsame Desktop-Navigation bleibt beim Scrollen unter der Kopfzeile. In niedrigen Fenstern lässt sich die Seitenleiste unabhängig vom Inhalt scrollen. Beim Öffnen von „Moderation“ bleibt der Arbeitsbereich an seiner Position und die Links sind erreichbar. Auf schmalen Bildschirmen bleibt der Menüschalter oben sichtbar und öffnet das vorhandene Seitenmenü. Ohne Skript bleibt das aufgeklappte Menü auf schmalen Bildschirmen im Seitenfluss, damit es den Hauptinhalt nicht verdeckt.

Die Prüfungen in Chromium und Firefox decken das Öffnen der Moderation und den Link zur Bildfreigabe nach dem Scrollen ab. Dazu kommen das niedrige Desktopfenster ohne Skript, das Menü auf schmalen Bildschirmen und dort auch der Sprunglink zum Inhalt ohne Skript. Nach einer Sicherung das gemeinsame ACP-Stylesheet aktualisieren. Echte Geräte und Screenreader bleiben offen.

Lokale Nachweise · `.local/evidence/acp-navigation-scroll-*`.

Sichtbarkeitsvorschau und Hinweise für Kategorien

Der Kategorieeditor gruppiert die Berechtigungen nach Aufgabe und markiert die beschrifteten Zugriffsstufen farblich. Die Sichtbarkeitsvorschau berücksichtigt die gewählte Oberkategorie und die Regel der Kategorie. Sie führt zum zugehörigen Feld und bei einer Einschränkung zur Oberkategorie in einem neuen Tab. Ohne Skript zeigt der Editor den gespeicherten Stand oder die Startwerte. Bei einer fehlerhaften Neuanlage fordert die Anzeige zur Prüfung des Zugriffs auf.

Die Hinweise zur Kategorieübersicht bleiben aufklappbar und gliedern Bildbestand, Sichtbarkeit und Reihenfolge mit mehr Abstand. Auf schmalen Bildschirmen steht jede Überschrift über ihrem Text.

Chromium und Firefox prüften Sichtbarkeitsvorschau, Tastaturlinks, erhaltene ungespeicherte Eingaben und die Hinweise im hellen und dunklen Design. Die DOM-Prüfung ohne Skript deckt den gespeicherten Stand und ungültige Eingaben bei einer neuen Kategorie ab. Echte Touchgeräte und Screenreader bleiben offen. Nach einer Sicherung Kategorieansicht, Skript und Stylesheet gemeinsam aktualisieren.

Lokale Nachweise · `.local/evidence/category-permission-editor-*`.

Sichtbarkeit von Kategorien und direkter Einstieg zum Upload

Der Kategoriebaum zeigt die wirksame Sichtbarkeit nach denselben Regeln wie die Galerie. Einschränkungen aus einer Oberkategorie sind gekennzeichnet. Die Bildzahl führt als Link zur gefilterten Bildliste. Offene Freigaben stehen separat. Die Angaben zur Sichtbarkeit beziehen sich auf die Kategorie selbst. Die Bildzähler haben eine gemeinsame Mindestbreite. Ein Info-Symbol kennzeichnet die aufklappbaren Kategoriehinweise.

„Bilder hinzufügen“ im Zeilenmenü, in der Bearbeitungsansicht und in der Anlagebestätigung übernimmt die Kategorie als Vorauswahl. Sie bleibt beim Ändern der Stapelgröße, nach Eingabefehlern und im Ergebnis erhalten. Jedes Bild kann weiterhin eine andere Kategorie erhalten. Ein ungültiges oder entferntes Ziel führt zu einer Meldung und lässt den allgemeinen Einstieg zum Bilderstapel verfügbar. Beim Speichern wird die Kategorie jedes Bildes einzeln geprüft.

Chromium und Firefox prüften das Kategoriemenü, den Einstieg aus der Bearbeitung, die Vorauswahl für drei Einträge und den Rückweg bei 320 und 1440 Pixeln. Der HTTP-Test deckt geerbte Sichtbarkeit, den Link in der Anlagebestätigung, ungültige Ziele, fehlende Eingaben je Bild und die Wiederaufnahme nach einem Teilerfolg ab. Echte Touchgeräte und Screenreader bleiben offen. Nach einer Sicherung die Änderungen an Kategorien und Bilderstapeln gemeinsam aktualisieren.

Lokale Nachweise · `.local/evidence/category-upload-*`.

Lange Namen und kompakte Lightbox-Aktionen in der Galerie

Die kompakte Liste gibt dem Bildtitel eine Zeile und trennt Album, Autor und Kommentarzahl. Das Raster reserviert zwei Titelzeilen und eine Albumzeile. Die Ranglisten nutzen passende Begrenzungen in Raster und kompakter Liste. Kurze und lange Namen behalten einheitliche Kartenhöhen. Auslassungspunkte kennzeichnen Überlänge. Die vollen Namen sind als Text, bei Mauszeiger und in der Detailansicht verfügbar. Große Vorschauen lassen die Namen normal umbrechen.

In kompakten Zeilen steht die Lightbox-Aktion als quadratischer Button mit 44 Pixeln bei Standardschriftgröße neben den Angaben. Der zugängliche Name beschreibt Hinzufügen oder Entfernen. Raster, große Vorschau und Detailansicht zeigen weiterhin den Text. Auf der Albumseite wird das Album bei seinen eigenen Bildern nicht wiederholt.

Chromium und Firefox prüften kurze, lange und ungetrennte Namen bei 320 und 1440 Pixeln. Der Chromium-Galerielauf prüfte außerdem das kompakte Symbol, die Textbuttons in den anderen Ansichten, Sortierung, Lightbox-Navigation, reduzierte Bewegung und Ansichten ohne Skript. Nach einer Sicherung Galerievorlagen, Lightbox-Modul, Skript und gebautes Stylesheet gemeinsam aktualisieren.

Lokale Nachweise · `.local/evidence/long-gallery-names-*`.

Bilderstapel mit sichtbarer Eintragswahl

Ein neuer Bilderstapel öffnet sich bei der Anzahl und der Auswahl der Einträge. Der aktive Tab erhält eine gefüllte Fläche. Auf höheren Bildschirmen bleibt die Auswahl beim Scrollen sichtbar. Der Wechsel zwischen Einträgen erhält Texte und ausgewählte Dateien. Sprunglinks erschließen dieselben Eingaben ohne Skript. Die Browserprüfung öffnet den ersten fehlerhaften Eintrag. Serverfehler markieren die betroffenen Einträge. Bei Teilerfolg zeigt die Ansicht weiterhin den Ergebnisbeleg.

Chromium und Firefox prüften sichtbaren Einstieg, Fokus, Tastaturwechsel, Dateierhalt, Browserprüfung und Sprunglinks ohne Skript bei 320, 390 und 1440 Pixeln. Echte Touchgeräte und Screenreader bleiben offen. Nach einer Sicherung Stapelansicht, Skript und das gemeinsame Stylesheet des Bildeditors gemeinsam aktualisieren.

Lokale Nachweise · `.local/evidence/acp-image-batch-*`.

Kompaktere Galerielisten und aufgeräumte Kategoriezeilen

Der Kategoriebaum bündelt Unterkategorie anlegen, Galerie öffnen, Reihenfolge ändern und Löschprüfung in einem sichtbaren Aktionsmenü. Die Zielauswahl lässt sich auch über den sichtbaren Griff öffnen. Das Menü öffnet sich ohne Größenänderung oder Verschiebung der Zeile. Die Anleitung zum Ziehen steht unter „Hinweise zur Kategorieübersicht“.

Im Galerieraster haben die vollständigen Karten über alle Zeilen dieselbe Höhe. Die kompakte Liste verwendet kleinere Vorschauen und bündelt die Angaben in einer kurzen Zeile neben dem Bild. Auf breiten Startseiten stehen die Listen in zwei Spalten. Schmale Ansichten verwenden eine Spalte. Die Ranglistenansicht ordnet Titel, Kennzahlen und Herkunftsangaben auf breiten Ansichten in Spalten an. Der Slider zeigt die vorhandene Neu-Markierung bei den entsprechenden Motiven als Badge am Bild. Der Albumlink erhält eine eigene Farbfläche. „Neu“ liegt oberhalb des Bildverlaufs und bleibt auch bei breiten Slider-Ansichten sichtbar.

Chromium und Firefox prüften Karten, Vorschaugröße, Badge am aktiven Motiv und das Aktionsmenü bei 320 und 1440 Pixeln. Die Kategorieprüfung deckt auch das Öffnen per Tastatur und das Abbrechen der Platzierung ab. Echte Touchgeräte und Screenreader bleiben offen. Nach einer Sicherung Kategorieansicht und Stylesheet sowie Galerievorschau und Stylesheet gemeinsam aktualisieren. Vertriebsrechte und Freigabe zur Veröffentlichung stehen aus.

Lokale Nachweise · `.local/evidence/compact-media-refine-*`.

Bildaktionen an der Zeile und Rückmeldung im Kategoriebaum

Die Bildverwaltung zeigt an jedem Treffer einen Stift zum Bearbeiten und einen Papierkorb, der zur Löschprüfung führt. Auf breiten Ansichten mit Maus erscheinen die Aktionen beim Überfahren der Zeile oder bei Tastaturfokus. Auf schmalen Ansichten und Touchgeräten sind sie direkt sichtbar. Die Symbole haben übersetzte zugängliche Namen mit Bildtitel und ID. Unter den Bildangaben lassen sich die gespeicherten Medien- und Vorschaudateinamen aufklappen. In der Liste stehen die Aktionen neben dem Eintrag. Im Raster liegen sie mit der Auswahl am Vorschaubild.

Im Kategoriebaum öffnet das Aktionsmenü dieselbe manuelle Platzierung wie der sichtbare Griff. Nebenaktionen erscheinen auf breiten Ansichten mit genauem Zeiger bei Maus oder Tastaturfokus. Der Kategoriebaum zeigt beim Einordnen neben einem Eintrag eine Einfügelinie und beim Verschachteln eine umrandete Zielfläche. Der Dialog zeigt die aktuelle Oberkategorie und vor dem Speichern eine eigene Vorschau des neuen Pfads. Die Bedienelemente eignen sich für die vorhandenen Farbschemata und berücksichtigen reduzierte Bewegung.

Chromium und Firefox prüften Bildaktionen, Fokus, Auswahl und Dateinamen bei 320, 390 und 1440 Pixeln. Ziehen, Abbrechen und Tastaturplatzierung wurden in beiden Browsern geprüft, einschließlich einer 320-Pixel-Ansicht. Bei der Touch-Simulation auf breiter Ansicht in Chromium blieben die Aktionen sichtbar. Die Beschriftung der Pfadvorschau erreichte 5,2:1 im hellen und 6,3:1 im dunklen Design. Die Integration und Kontowiederherstellung bestanden unter PHP 8.4.28 und 8.6.0 mit schreibgeschütztem Webverzeichnis. Unter PHP 8.5.13 bestanden die schreibbare Integration und die Kontowiederherstellung. Echte Touchgeräte und Screenreader bleiben offen. Nach einer Sicherung Kategorieansicht, Skript und Stylesheet gemeinsam aktualisieren. Bildlistenansicht und Stylesheet ebenfalls gemeinsam aktualisieren. Vertriebsrechte und Freigabe zur Veröffentlichung stehen aus.

Lokale Nachweise · `.local/evidence/acp-row-icons-*` · `.local/evidence/acp-placement-polish-*`.

Kategorien verschachteln und Galerieansichten wählen

Ziehe die Kategoriezeile oder ihren Griff an den Rand einer Zeile, um die Kategorie daneben einzuordnen. In der Mitte wird sie zur Unterkategorie. Die aufgenommene Zeile und das Ziel sind gleichzeitig markiert. Der Farbübergang berücksichtigt reduzierte Bewegung. Ein Klick auf den Griff öffnet denselben Dialog mit aktueller Oberkategorie, Ziel und Position. Die Hauptebene steht als Ziel zur Wahl. Unterkategorien ziehen mit. Beim Speichern werden Ausgangs- und Zielposition geprüft. Die Oberfläche meldet das Ergebnis und setzt den Fokus auf den verschobenen Eintrag. Zeilenaktionen und Oberkategorie im Bearbeitungsformular bleiben ohne JavaScript erreichbar.

Die Galerie bietet Raster, kompakte Liste und große Vorschauen mit Angaben. Bei den Top-Bildern erhält die dritte Ansicht die Ranglistenübersicht. Kennzahl, Kategorieauswahl und Rangfolge gelten in jeder Ansicht. Die Auswahl bleibt in der Sitzung des Browser-Tabs erhalten. Die Neu-Markierung sitzt auf dem Vorschaubild und verwendet bei den Top-Bildern die konfigurierte Zeitspanne. Breite importierte Detailwerte lassen sich im Feld scrollen. Nach einer Sicherung die Kategorie- und Galeriedateien gemeinsam aktualisieren und den Browsercache erneuern.

Chromium und Firefox prüften das Verschachteln am Griff und an der freien Zeilenfläche, die Tastaturbedienung bei 320 Pixeln und alle drei Galerieansichten bei 320 und 1440 Pixeln. Unter PHP 8.4.28 und 8.6.0 bestanden die schreibgeschützte Integration und Kontowiederherstellung. Unter PHP 8.5.13 bestanden die schreibbare Integration, Kategorieverschiebungen, Konfliktbehandlung und Wiederherstellung sowie die Kontowiederherstellung.

Die Platzierungsprüfung deckt die Verschachtelung, das Hochstufen zur Hauptebene, veraltete Ausgangs- und Zielpositionen, einen abgewehrten Zyklus und die Wiederherstellung nach einer verweigerten Reihenfolgeänderung ab. Die Bedienung per Tastatur ist verfügbar. Echte Touchgeräte und Screenreader bleiben zu prüfen. Vertriebsrechte und Freigabe zur Veröffentlichung stehen aus.

Lokale Nachweise · `.local/evidence/acp-category-nesting-*`, `.local/evidence/gallery-image-views-*`.

Kategorienbestand und Werkzeuge im ACP · `255dd8a`

Die Kategorienliste bündelt den Gesamtbestand und „Kategorien hinzufügen“ oben. Darunter stehen Suche, Filter und Baumsteuerung. Die Übersicht zeigt zugeordnete Bilder einschließlich inaktiver Motive. Der Zähler für offene Freigaben führt zum globalen Postfach und umfasst auch Uploads ohne gültige Kategorie. Der Gesamtbestand bleibt beim Filtern sichtbar. Die Trefferzahl bezieht sich auf den Filter. Ohne Kategorien bleibt ein vorhandener Freigabebedarf erreichbar. Nach einer Sicherung Kategoriemodul, Ansicht und Stylesheet gemeinsam aktualisieren und Browsercaches erneuern.

Chromium und Firefox prüften Bedienung und Darstellung bei 320, 390 und 1440 Pixeln auf Deutsch, Englisch und Spanisch, einschließlich der schmalen Ansicht ohne Skript. Die unabhängige Prüfung identifizierte die fehlenden Uploads ohne Zuordnung. Der HTTP-Test berücksichtigt diesen Fall und die getrennten Zahlen für Unterkategorien. Die Integrations- und Wiederherstellungsläufe bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Unter PHP 8.5.13 bestand auch der schreibbare Ablauf. Echte Touchgeräte und Screenreader bleiben offen.

Lokale Nachweise unter `.local/evidence/` · `acp-category-overview-browser.txt`, `acp-category-overview-filter.txt`, `acp-category-overview-final-php*.txt`, `4cms-acp-category-overview-*.png`, `acp-category-overview-distribution.txt`.

Sichtbare Sortiergriffe und Bereichsauswahl im ACP · `89ed163`

Die Kategorienliste zeigt Sortiergriffe direkt bei verschiebbaren Einträgen. Ziehen oder Aktivieren des Griffs öffnet die Positionswahl. Gespeichert wird nach Bestätigung innerhalb derselben Ebene. Gefilterte Listen blenden die Griffe aus. Auf schmalen Bildschirmen liegt „Unterkategorie hinzufügen“ bei Zeilen mit Griff im Aktionsmenü. Die Bildverwaltung markiert zusammenhängende Treffer mit Umschalt-Klick oder Umschalt-Leertaste. „Auswahl aufheben“ gibt den Fokus an die Seitenauswahl zurück. Die eindeutig beschriftete Löschaktion führt weiterhin zur Vorschau der betroffenen Bilder. Nach der Sicherung ACP-Vorlagen, Skripte und Kategoriestylesheet gemeinsam aktualisieren und Browsercaches erneuern.

Chromium und Firefox bestätigten echtes Ziehen, Positionsdialog und Abbrechen auf der Demo sowie Bereichsauswahl, Ansichtwechsel, Zurück-Navigation und Tastaturbedienung. Ohne JavaScript funktionieren die vorhandenen Aktionen weiterhin. Der Serverlauf prüft das Speichern von Positionen anhand isolierter Testdaten. Die Prüfungen liefen mit PHP 8.4.28, 8.5.13 und 8.6.0 schreibgeschützt mit Wiederherstellung sowie unter PHP 8.5.13 zusätzlich schreibbar. Echte Touchgeräte und Screenreader bleiben offen.

Lokale Nachweise unter `.local/evidence/` · `acp-sort-live-before.txt`, `acp-sort-live-after.txt`, `acp-sort-direct-filter.txt`, `acp-selection-chromium.txt`, `acp-selection-firefox.txt`, `acp-selection-php*.txt`, `acp-selection-distribution.txt`.

Eigene Bilder vor dem Bearbeiten und Löschen identifizieren · `f6fff44`

Die Formulare zeigen Bildtitel, Album und ID unmittelbar über den Feldern beziehungsweise der Löschbestätigung. Bei aktiven Bildern ergänzt ein vorhandenes lokales Vorschaubild die Angaben. Inaktive Bilder und Einträge ohne lokale Vorschau behalten die Textangaben. Beim Löschen von Kommentaren bleibt der Kommentarauszug sichtbar. Nach einer Sicherung die Beitragsformulare, das zugehörige PHP-Modul und das Galeriestylesheet gemeinsam aktualisieren und den Browsercache erneuern.

Chromium und Firefox prüften sichtbare Vorschau und Rückkehr zum selben Bild nach „Abbrechen“ bei 320, 390 und 1440 Pixeln auf Deutsch, Englisch und Spanisch, einschließlich der schmalen Ansicht ohne Skript. Die unabhängige Prüfung führte zu Testfällen für inaktive Bilder und entzogene Rechte. Die HTTP-Prüfungen liefen unter PHP 8.4.28, 8.5.13 und 8.6.0 mit schreibgeschützter Installation und Wiederherstellung sowie unter PHP 8.5.13 zusätzlich mit schreibbarer Installation und echter PNG-Vorschau. Echte Touchgeräte und Screenreader bleiben offen.

Lokale Nachweise unter `.local/evidence/` · `contributor-identity-browser.txt`, `contributor-identity-final-php*.txt`, `4cms-gallery-contributor-identity-*.png`, `contributor-identity-distribution.txt`.

Suchkriterien und neue Suche in der Galerie · `3c9b397`

Die Zusammenfassung nennt das gewählte Suchfeld und die Standardverknüpfung, wenn sie für die Eingabe relevant ist. Im Formular stehen „Mindestens ein Wort“ und „Alle Wörter“ statt einzelner Operatoren. Die Hilfe erklärt, in welchem Modus AND, OR und NOT wirken. „Neue Suche“ führt vom ausgefüllten Formular zu einer leeren Suche. Wer zurückgeht, kann die vorherige Trefferliste wieder öffnen. Nach einer Sicherung Suchmodul, Formularvorlage und Galerie-Stylesheet gemeinsam aktualisieren und Browsercaches erneuern.

Chromium und Firefox prüften Suche, Weg zum Treffer und zurück, leeres Formular und erfolglose Suche bei 320, 390 und 1440 Pixeln auf Deutsch, Englisch und Spanisch, einschließlich der schmalen Ansicht ohne Skript. Die unabhängige Prüfung führte zur Klarstellung des Operatorvorrangs und zur Anzeige gespeicherter Formularwerte. Der Servertest prüft NOT in beiden Modi. Die Integration mit Wiederherstellung bestand unter PHP 8.4.28, 8.5.13 und 8.6.0. Echte Touchgeräte und Screenreader bleiben offen.

Lokale Nachweise unter `.local/evidence/` · `search-refine2-browser.txt`, `search-refine2-nav.txt`, `search-refine2-final-php*.txt`, `4cms-gallery-search-refinement-*.png`, `search-refine2-distribution.txt`.

Vollständige Galerielisten und Albumauswahl in der Rangliste · `bf2af78`

Beschriftete Links zu den neuen und beliebtesten Bildern sind auch auf schmalen Bildschirmen sichtbar. Befüllte Alben verlinken direkt zu ihrer Rangliste. Die aktuelle Auswahl steht unter der Überschrift. „Alle Kategorien“ hebt die Auswahl auf und behält die aktive Kennzahl. Eine unverfügbare Auswahl zeigt keine geschützten Albumnamen oder Bilder. Nach der Sicherung Ranglisten- und Albumvorlage, Ranglistenmodul und Galerie-Stylesheet gemeinsam aktualisieren und Browsercaches erneuern.

Chromium und Firefox prüften Links, Albumauswahl, Zurücksetzen und Rücknavigation bei 320, 390 und 1440 Pixeln auf Deutsch, Englisch und Spanisch, einschließlich der schmalen Ansicht ohne Skript. Die unabhängige Prüfung führte zu einem präziseren Test des Rücksetzlinks für leere oder gesperrte Alben. Die Integration mit Wiederherstellung bestand unter PHP 8.4.28, 8.5.13 und 8.6.0. Echte Touchgeräte und Screenreader bleiben offen.

Lokale Nachweise unter `.local/evidence/` · `ranking-scope-browser.txt`, `ranking-scope-navigation.txt`, `ranking-scope-final-php*.txt`, `4cms-gallery-ranking-scope-*.png`, `ranking-scope-distribution.txt`.

Medienaktionen und Beschreibung auf der Galeriedetailseite · `dfb1343`

Berechtigte Aktionen stehen direkt unter Bild, Audio oder Video, gefolgt von den Nachbarmotiven. Der direkte Download ist als Hauptaktion hervorgehoben, wenn die Kategorie ihn erlaubt. Eine vorhandene Beschreibung steht als eigener Abschnitt über den Metadaten. Breite Tabellen und vorformatierter Text bleiben im Beschreibungsbereich horizontal scrollbar. Eingebettete Bilder skalieren proportional. Nach einer Sicherung Detailvorlage und Galerie-Stylesheet gemeinsam aktualisieren, eigene Vorlagen abgleichen und Browsercaches erneuern.

Chromium und Firefox prüften Audio und Video in Hoch- und Querformat bei 320, 390, 928 und 1440 Pixeln einschließlich der schmalen Ansicht ohne Skript. Der Navigationstest deckt Tabellen und vorformatierten Text bei 320 Pixeln ab. Die unabhängige Prüfung identifizierte den fehlenden Überlaufschutz für ältere Beschreibungen. Die Integrations- und Wiederherstellungsläufe bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Echte Touchgeräte und Screenreader bleiben offen.

Lokale Nachweise unter `.local/evidence/` · `detail-action-browser.txt`, `detail-action-nav.txt`, `detail-action-php*.txt`, `4cms-gallery-detail-actions-*.png`, `detail-action-distribution.txt`.

Motivvorschauen im Startseiten-Slider · `1bcdb6e`

Ab 768 Pixeln zeigen die Direktwahltasten unbeschnittene Motivvorschauen. Ein Rahmen markiert den aktuellen Beitrag. Auf schmalen Ansichten und bei fehlender Vorschau zeigen die Tasten Punkte. Die Darstellung verwendet bereits geladene Vorschaubilder und der zugängliche Name enthält weiterhin Titel und Position. Bei einer Aktualisierung Galerie-JavaScript und Stylesheet gemeinsam ersetzen und Browsercaches erneuern. Die Änderung benötigt keine Datenbankmigration.

Chromium und Firefox prüften 320, 390, 768 und 1440 Pixel sowie die Direktwahl bei fehlgeschlagener Bildladung. Der Navigationstest prüfte Position, Tastatur, Wischgesten, pausierte Wiedergabe und reduzierte Bewegung. Die unabhängige Prüfung führte zur Korrektur der Punktanzeige auf Browsern ohne `:has()`. Die Integration mit Wiederherstellung lief unter PHP 8.4.28, 8.5.13 und 8.6.0. Bedienung auf echten Touchgeräten und mit Screenreader bleibt offen.

Lokale Nachweise unter `.local/evidence/` · `home-preview-rail-browser.txt`, `home-preview-rail-navigation.txt`, `home-preview-php*.txt`, `4cms-gallery-preview-*.png`, `home-preview-distribution.txt`.

Bildverwaltung im ACP · `9beb26e`

- Die Trefferzahl und „Bilder hinzufügen“ stehen vor der Suche. Name und Kategorie bleiben direkt zugänglich. Bild-ID, Dateinamen, Zeiträume und Kennzahlen liegen in den erweiterten Filtern. Zusammengehörige Grenzen stehen paarweise und schließen die Grenzwerte weiterhin aus. Fehler öffnen den betroffenen Bereich. Sortierung und Seitenlänge lassen sich getrennt ändern.
- Die Liste richtet Kategorie, hochladendes Konto und Datum zum Vergleichen aus. Das Raster nutzt die Kartenbreite für unbeschnittene Vorschauen. Beim Wechsel bleibt die Auswahl erhalten. Bearbeiten ist direkt erreichbar. Das Menü mit den drei Punkten enthält die Dateinamen und den Weg zur Löschbestätigung. Die Sammellöschung erscheint bei einer Auswahl. Beim Abwählen bleibt die Anzahl für Hilfstechniken verfügbar.
- Die unabhängige Prüfung führte zu Korrekturen an Tastaturreihenfolge, Kennzeichnung angewendeter Filter, Auswahlmeldung und Kontrastmodus. Die Projektregeln trennen die Referenzen nach Bereich. Der Browsertest für die Bildverwaltung prüft Adresse und Ansicht vor jeder Aufnahme.
- Nach einer Sicherung die PHP-Ansicht und das zugehörige Stylesheet gemeinsam aktualisieren und den Browsercache erneuern. Eigene Anpassungen an der Listenstruktur abgleichen. Keine Datenbankänderung und keine entfernte Such- oder Löschfunktion.

Chromium und Firefox bestanden die Bedienprüfungen bei 1440, 390 und 320 Pixeln, darunter die schmale Ansicht ohne JavaScript. Chromium prüfte zusätzlich die erzwungenen Systemfarben. PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0 bestanden jeweils den Schreibtest und den schreibgeschützten Ablauf mit Wiederherstellung. Die abschließende CSS-Anpassung wurde im Browser geprüft. Echte Touchgeräte, Screenreader, befüllte WoltLab-Medienzeilen und Veröffentlichungsrechte bleiben offen.

Lokale Nachweise unter `.local/evidence/` · `library-write-*.txt`, `library-recovery-*.txt`, `library-chromium.txt`, `library-firefox.txt`, `library-search.txt`, `4cms-acp-images-*.png`, `library-distribution.txt`.

Kategorien sortieren und Bilder bewerten · `f016d90` · `62621c1` · `4f110fa`

- „Sortieren“ steht neben „Kategorien hinzufügen“ und blendet in der vollständigen Liste die Griffe ein. Ein Häkchen kennzeichnet den aktiven Modus. Ziehen, Antippen und Tastatur führen zur selben Positionswahl. Der Dialog nennt die erste Position oder den Vorgänger mit Kennung. Erst Speichern verschiebt den gesamten Zweig. Danach erhält sein Griff wieder den Fokus.
- Die Einfügelinie berücksichtigt aufgeklappte Unterkategorien. Aktive Filter blenden die Sortierung aus. Hat sich die Reihenfolge oder die übergeordnete Kategorie inzwischen geändert, lehnt der Server die veraltete Position ab. Für einen Wechsel der übergeordneten Kategorie bleibt der Editor zuständig. Ohne JavaScript bleiben die bisherigen Verschiebefunktionen verfügbar.
- Auf der Bildseite stehen Durchschnitt und Stimmenzahl oder der Hinweis auf die fehlende erste Stimme beim Titel. Wer abstimmen darf, erreicht dort direkt fünf nummerierte Sterne. Die Auswahl lässt sich vor dem Absenden ändern. Bei einer bereits erkannten Stimme entfällt das Formular samt Sprunglink. Auch ohne JavaScript funktionieren die Auswahl und die Rückkehr zur zweiten Albumseite im selben Besuch.
- Die Änderungen umfassen Deutsch, Englisch und Spanisch. Nach einer Sicherung die zusammengehörigen Integrationsdateien, Vorlagen und Browserdateien aktualisieren und zwischengespeicherte Fassungen erneuern. Eigene Vorlagen separat abgleichen. Datenbankschema und gespeicherte Stimmen bleiben erhalten.

Die unabhängige Prüfung führte zu Korrekturen an Einfügelinie, Fokus und Bewertungsanzeige. Chromium und Firefox deckten die Positionswahl bei 320, 390 und 1440 Pixeln ab. PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0 bestanden jeweils die Installation mit Schreibzugriff sowie den schreibgeschützten Ablauf mit Wiederherstellung. Tests auf echten Touchgeräten, mit Screenreadern, die übrigen Einzelprüfungen und die Prüfung der Veröffentlichungsrechte bleiben offen.

Lokale Nachweise unter `.local/evidence/` · `sort-final-*.txt`, `sort-recovery-*.txt`, `sort-browser-final.txt`, `sort-filter.txt`, `sort-navigation.txt`, `sort-native-flow.txt`, `sort-distribution.txt`.

Kategoriebearbeitung, Rechte und Eingabefelder der Verwaltung · `48fc0a3` · `06b771d`

Der Test für gleichzeitiges Löschen entfernt seine eigenen leeren Medien- und Vorschaubildordner. Zurückgebliebene Dateien lassen die Prüfung sofort fehlschlagen. Damit kollidiert der spätere Importtest bei einer erneut vergebenen Kategorienummer nicht mehr mit alten Ordnern. Das Changelog nennt das Seitenverzeichnis im Entwicklungsprojekt ohne einen im Paket ungültigen Link. Installation mit Schreibzugriff, schreibgeschützte Installation und Wiederherstellung bestanden unter PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0. Nach der Testbereinigung bestand auch der wiederholte Import. Die Paketprüfung bestätigte 324 Nutzdateien, identische Archive, Integration und Rücknahme der Dateiänderungen. Es wurde nichts veröffentlicht.

Die unabhängige Prüfung und Testdaten mit gemischten Rechten decken den Erhalt der Felder ab. PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0 bestanden die Ausgabe-, Bedien- und Speicherprüfungen einschließlich einer Umbenennung mit Sonderrecht. Chromium und Firefox prüften Anlegen und Bearbeiten auf Deutsch, Englisch und Spanisch bei 320, 390 und 1440 Pixeln in beiden Darstellungen. Die abschließende Änderung der mobilen Aktionszeile wurde auf Deutsch erneut geprüft. Echte Geräte, Screenreader, weitere Ansichten mit gemeinsamen Eingabefeldern und Vertriebsrechte bleiben offen.

CrozzTube trennt in der Meldungsübersicht und der Rollenverwaltung die Seitenaktionen von einzelnen Einträgen. In der Kategoriebearbeitung bleiben die Rechte beim jeweiligen Eintrag gruppiert. Plattformweite Kennzahlen würden hier von der Bearbeitung ablenken. In WoltLab 6.3 haben wir die Liste der Artikelkategorien, das Anlegen und einen bestehenden Eintrag ohne Speichern betrachtet. Die Liste bietet das Anlegen neben der Überschrift an. Beim Bearbeiten nennt die Überschrift den Eintrag und der Navigationspfad führt zur Liste zurück. Reihenfolge und Gruppenrechte haben eigene Abschnitte. Die einzelnen Auswahlfelder in 4cms bleiben sinnvoll, weil Sichtbarkeit, Upload und Diskussion eigene Regeln haben. In 4cms steht der Name derzeit im Formular und der Rückweg zur Liste unten. Die Einbindung beider Angaben in den gemeinsamen Seitenkopf bleibt offen.

Für den lokalen WoltLab-Vergleich in WSC lokal beim vorhandenen Projekt **ACP öffnen** wählen. Der neue Tab ist bereits angemeldet. Nach der Prüfung zur Übersicht zurückkehren und das Referenzprojekt unverändert lassen.

`.local/evidence/editor-{render-,php,write-php}{84,85,86}.txt` · `.local/evidence/editor-{browser-final,footer-browser,shell-chromium,shell-firefox,plan,inventory,distribution}.txt`

Kategorieverwaltung und direkte Albumlinks · `c14cf6b` · `585e3c7`

Die abschließende Kategorieansicht bestand die Ausgabe- und Bedienprüfungen mit Chromium unter PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0. Die umfangreicheren Installations- und Wiederherstellungstests liefen teilweise parallel zur Entwicklung. Die gezielten Prüfungen decken den abschließenden Stand ab. Chromium und Firefox prüften die Verwaltung auf Deutsch, Englisch und Spanisch bei 320, 390 und 1440 Pixeln in Hell und Dunkel in der bestehenden Demo unter PHP 8.5.13. Beide Browser prüften auch die direkte Galerienavigation und den Weg ohne JavaScript. Die unabhängige Prüfung umfasste Fokusreihenfolge, Trefferflächen und gefilterte Zähler.

Echte Touchgeräte, Screenreader, die weitere gestalterische Prüfung und die Vertriebsrechte bleiben offen. Das Originalarchiv von 4images 1.11 weiterhin separat beziehen.

`.local/evidence/category-render-{84,85,86}.txt` · `.local/evidence/category-next-{browser,php84,php85,php86,plan,distribution}.txt` · `.local/evidence/album-branch-{browser,navigation}.txt`

Verwaltungsübersicht und direkte Aktionen · `9e91d9e` · PHP 8.4.28 ✓ · PHP 8.5.13 ✓ · PHP 8.6.0 ✓

Die Installationstests prüfen leere und gefüllte Datenbestände. Die Browsertests nutzen die bestehende Demo mit PHP 8.5.13. Sitzungsdetails für geteilte Screenshots geschlossen halten. Gesperrten Speicher mit `node dev/tests/acp-theme.mjs` und das Browserverhalten mit `node dev/tests/acp-page-search.cjs` prüfen. Chromium und Firefox bestanden die Prüfungen auf Deutsch, Englisch und Spanisch in Hell und Dunkel. Geprüft wurden Tastatur, Links, Neuladen, getrennte Tabs und Breiten von 320 bis 1440 Pixeln. Die deutsche Navigation bestand auch ohne JavaScript. Echte Geräte und Screenreader stehen für diese Änderung noch aus.

`.local/evidence/overview-{84,85,86,chromium,firefox,storage,plan,distribution}.txt`

Leuchtkasten, Gestaltungsvorgaben und Testbereinigung · `bf42a62` · `ccb9bf3`

Installation und Wiederherstellung bestanden unter PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0. Chromium und Firefox zeigten die englischen Testfälle für Gäste, leere, nicht verfügbare und gefüllte Sammlungen bei 320, 390, 768 und 1440 Pixeln in Hell und Dunkel. Echte Geräte, Screenreader und die Layoutprüfung der Übersetzungen stehen noch aus. Die Browsertests verwendeten minimalistische Ersatzbilder. Die PHP-Prüfungen umfassten die Leuchtkasten-Änderung vor der separaten Anpassung der Testbereinigung. Paketprüfung und Rechteprüfung für jeden Veröffentlichungskandidaten wiederholen.

`.local/evidence/saved-{release84,release85,86,browser,cleanup,distribution,plan,navigation}.txt`

Mobiles Verwaltungsmenü · `464cada` · `dev/tests/acp-page-search.cjs` · `.local/evidence/drawer-{chromium,firefox}.{txt,png}`

Chromium und Firefox bestanden die Prüfungen für Tastatur, Scrollen, Schließen, Größenwechsel, Navigation und Suche auf Englisch, Deutsch und Spanisch in Hell und Dunkel sowie die deutsche Navigation ohne JavaScript. Bestehende Instanz mit PHP 8.5.13. PHP 8.4 und 8.6 wurden nicht erneut getestet. Echte Mobilgeräte und Screenreader stehen noch aus.

Verwaltungsseiten direkt in der Kopfzeile finden · `0702d3e` · `.local/evidence/acp-find-{chromium-4,firefox-4,plan}.txt`

Die bestehende lokale Instanz mit PHP 8.5.13 diente dem Browsertest. Für diese reine CSS- und JavaScript-Änderung gab es keinen neuen PHP-8.4- oder PHP-8.6-Lauf. Für die Wiederholung benötigt `node dev/tests/acp-page-search.cjs` ein lokal auflösbares `playwright-core`, das Entwicklungskonto sowie `BROWSER` und `BROWSER_BIN` für Browser und ausführbare Datei. Der Test meldet seine eigenen Kontositzungen wieder ab.

Mediendetails und Vorschaubilder vor der Wiedergabe · `f8729c3` · `e60a9fd` · PHP 8.4.28 ✓ · PHP 8.5.13 ✓ · PHP 8.6.0 ✓ · `.local/evidence/poster-{run1-84,run1-85,run1-86,nav,cross,key,cli,upgrade}.txt`

Die Detailseite verwendet vorhandene lokale Vorschaubilder. Keine neuen Uploadtypen. Vor einer Veröffentlichung weiterhin Geräte, Bildschirmleser, Codecs und Rechte prüfen. Die übergreifende Gestaltung von Galerie und Verwaltung bleibt offen.

Alben und Unterkategorien direkt öffnen · `d072571` · `.local/evidence/tiles-{cross2,nav,skip,cli,upgrade}.txt`

Die Änderung betrifft die gemeinsame Albumvorlage und das Galerie-CSS. Kein neuer PHP-Code und kein neuer Durchlauf der Servermatrix. Die letzten getrennten Prüfungen mit PHP 8.4.28, 8.5.13 und 8.6.0 betreffen die Medienwiedergabe. Die Detailansicht und das ACP bleiben separat zu überarbeiten.

Galeriesuche mit direkten Kategorietreffern · `1c38414` · `.local/evidence/search-{nav4,cross3,cli,distribution}.txt`

Nur Galerie-CSS und JavaScript ändern sich in der Installation. Keine neue PHP-Matrix für diesen Schritt. Die letzten getrennten Serverprüfungen mit PHP 8.4.28, 8.5.13 und 8.6.0 betreffen die Medienwiedergabe. Auf kleinen Geräten die Bildschirmtastatur und lange Kategoriepfade prüfen.

Ton und Video direkt in der Galerie abspielen · `424609b`

PHP 8.4.28 ✓ · PHP 8.5.13 ✓ · PHP 8.6.0 ✓ · 324 Paketdateien · `.local/evidence/playback-{run3-84,run3-85,run3-86,cross2,nav,distribution,upgrade2}.txt`

Der integrierte Browser funktioniert wieder. Im geöffneten CrozzTube-ACP ließ sich die seitliche Navigation bei schmaler Ansicht öffnen und schließen. Suche und Kontofunktionen stehen oben, Filter direkt an der Ergebnisliste. AnkerGames zeigte im selben Browser eine Suche über dem abgedunkelten Inhalt, Kategorieverweise mit Vorschau vor dem Raster und eine Detailansicht mit Pfad, Titelbild, Bewertung und Aktionen. Desktop-ACP, mobile Galerie und weitere Unterseiten noch vergleichen. Keine fremden Inhalte übernehmen.

Startseiten-Slider im Entwurf · `692a367` · `.local/evidence/showcase-{nav2,cross3,category}.txt`

Chromium und Firefox bestanden 16 kombinierte Prüfungen bei vier Breiten in Hell und Dunkel mit emulierter Berührung. Chromium prüfte zusätzlich Tastatur, Fokus, reduzierten Bewegungsumfang und Galerienavigation ohne JavaScript. Die Gestaltung bleibt bis zum Vergleich mit den geöffneten Referenzen vorläufig. CSS und JavaScript gemeinsam aktualisieren. Keine Datenbankänderung.

[Prüfverzeichnis für Seiten, Aktionen und Komponenten](SURFACES.de.md)

Das neue Verzeichnis erfasst 14 öffentliche Einstiege, den Galerie-Installer und 22 Verwaltungseinstiege einschließlich vier Wartungsplugins. Der Archivassistent wird separat geführt. Die Prüfung gleicht die Quellliste in beiden Sprachen mit dem verifizierten Original, den Patchdateien und der integrierten Galerie ab. Sie macht fehlende Einträge sichtbar und benennt offene Prüfungen für Medienvorlagen, Nebenansichten und Zustände. Die Zuordnung benannter Aktionen ist statisch und ersetzt keine Prüfung im Browser. Keine Änderung an Installation oder Datenbank.

Uploadgrenzen und Medienprüfung im Installer · `c73c8e9`, `df090e9` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/preflight-{run2,write1}-{84,85,86}.txt`, `preflight-browser{84,85,86}.txt`, `preflight-{visual,upload,cli,code-distribution,code-upgrade}.txt`

Die Einrichtung lief unter PHP 8.4.28, 8.5.13 und 8.6.0 mit schreibgeschütztem und beschreibbarem Galerieverzeichnis. Die Tests erfassten beide Installationswege, Uploadgrenzen, fehlende Funktionen, Ordnerzustände und die Freischaltung. In Chromium und Firefox wurden die Medienanzeige und der Wechsel zum Serverarchiv auf Deutsch und Englisch im hellen und dunklen Modus bei 320, 749 und 1440 Pixeln geprüft.

Das Testpaket zu `df090e9` war bytegenau reproduzierbar. Die Aktualisierung von `4cf9480`, das Zurücksetzen und die Wiederherstellung auf einem neuen Datenbankserver wurden mit Testdaten geprüft. Bestehende Galerien benötigen keine Datenbankänderung. Erstelle vor der Aktualisierung ein Backup und prüfe den Dateivergleich. Die Suite erkennt beide bisherigen Einrichtungsdateien anhand ihrer Prüfsummen. Die Rechteprüfung vor Veröffentlichung bleibt offen.

Inaktive Bilder und offene Freigaben in der lokalen Demo · `35be7da` · PHP 8.5.13 · `.local/evidence/demo-{installed,repeat,art,nav,distribution}.txt`

Mit `python3 -B dev/demo_review.py` den Bestand prüfen, mit `--apply` anlegen und mit `python3 -B dev/tests/demo_review_examples.py --installed` beide Ansichten prüfen. Die öffentliche Navigation blieb im Chromium-Test erhalten. Freigeben und Ablehnen wurden für den unveränderten PHP-Code zuvor in beschreibbaren Testinstallationen unter PHP 8.4.28, 8.5.13 und 8.6.0 geprüft. Siehe `.local/evidence/tree-write1-{84,85,86}.txt`.

Bilder und offene Freigaben im ACP-Kategoriebaum · `d71d181` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/tree-{run2,write1}-{84,85,86}.txt`, `tree-{browser,cross,cli,distribution,upgrade}.txt`

Mit `python3 -B dev/tests/category_filter.py` den Baum prüfen. Die HTTP-Tests in `dev/installer_smoke.py` folgen beiden Links. Vor Freigabe die Abfragezeit bei großen Beständen messen.

Bildraster und vollständige Vorschauen · `919e321` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/layout-run2-{84,85,86}.txt`, `layout-{nav,cross,albums,cli,distribution,upgrade}.txt`

Mit `node dev/tests/gallery-navigation.mjs --discussion` und `python3 -B dev/tests/category_layout.py` prüfen. Vor Freigabe auch die angemeldete Lightbox auf Touchgeräten und mit Screenreader testen.

Unterkategorien im Galeriemenü finden · `0e86c2e` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/browse-run3-{84,85,86}.txt`, `browse-{nav,cross,cli,distribution,upgrade}.txt`

Mit `node dev/tests/gallery-navigation.mjs --discussion` die lokale Demo prüfen. Die gleichnamigen Alben existieren nur im Testdokument. Vor Freigabe mit Screenreader und Touchgerät prüfen.

Alle 62 Einstellungen im ACP durchsuchen · `2199109` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/finder-package{84,85,86}.txt`, `finder-{browser,cross,cli,distribution}.txt`

Mit `python3 -B dev/tests/settings_finder.py` die Bedienung prüfen. Der HTTP-Test in `dev/installer_smoke.py` gleicht die Ziele mit dem Original ab. Vor Freigabe mit Screenreader und Touchgerät prüfen.

Installationsart wählen und vorhandene Galerien im Browser vergleichen · `3bacc9b` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/route-final{84,85,86}.txt`, `route-{visual5,cli,distribution}.txt`

Siehe [Aktualisierung](UPDATING.de.md). Mit `python3 -B dev/tests/browser_integration.py /pfad/4images1.11.zip --suite /pfad/entpacktes-paket` beide Wege prüfen. Die Freigabe für echte Installationen und die Rechteprüfung bleiben offen.

Paketdateien prüfen und beide Installationswege aus dem ZIP erproben · `4304a53` / `0acafa1` · Web PHP 8.4.28 / 8.5.13 / 8.6.0 · CLI PHP 8.5.13 · `.local/evidence/checksum-{run1-,stock,previous}{84,85,86}.txt`, `checksum-distribution2.txt`, `package-check-legacy3.txt`

Siehe [Paketprüfung](DISTRIBUTION.de.md). Die Webtests verwendeten das Paket aus `4304a53`. Nach der Dokumentationsänderung die Paketprüfung wiederholen und die ZIP-Prüfsumme separat festhalten. Keine öffentliche Freigabe.

Die vorderen Plätze der Bilderrangliste auf einen Blick · `a75c952` · Web PHP 8.4.28 / 8.5.13 / 8.6.0 · CLI PHP 8.5.13 · `.local/evidence/ranks-run1-{84,85,86}.txt`, `ranks-{nav,cross,cli,distribution}.txt`

Auf der befüllten Demo `node dev/tests/gallery-navigation.mjs --discussion` ausführen. Die Prüfung verkürzt die Liste nur im Browser. Vor Veröffentlichung auf echten Touchgeräten prüfen.

Oberkategorie beim Anlegen und Verschieben gezielt auswählen · `a42a40b` · Web PHP 8.4.28 / 8.5.13 / 8.6.0 · CLI PHP 8.5.13 · `.local/evidence/placement-run1-{84,85,86}.txt`, `placement-{browser,cross,cli,distribution}.txt`

Mit `python3 -B dev/tests/category_filter.py` Baum und Auswahl prüfen. Vor Veröffentlichung die Ansagen bei der Zielwahl und die Bedienung auf Touchgeräten prüfen.

Hervorgehobene Bilder auf der Startseite durchblättern · `e8c51ca` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/feature-run4-{84,85,86}.txt`, `feature-{nav,cross,gtk,theme,cli,distribution}.txt`

Führe `node dev/tests/gallery-navigation.mjs --discussion` mit der befüllten Demo aus. Der Test enthält 320 CSS-Pixel Breite mit 32 Pixeln Standardschrift. Prüfe vor Veröffentlichung Ansagen und Touch-Bedienung auf Geräten.

Eingerichtete Galerie auf einem leeren Server wiederherstellen · `f48bc33` · Web PHP 8.4.28 / 8.5.13 / 8.6.0 · CLI PHP 8.5.13 · `.local/evidence/restore-{stock,suite}{84,85,86}-2.txt`, `restore-media.txt`

Wiederhole beide Proben aus der README mit dem jeweiligen Web-Image. Der Neuaufbau schließt die bisherige Lücke für synthetische Daten. Vor Produktiveinsatz bleiben eigene Dateien, Datenbankrechte, Eigentümer, externer Zustand und Änderungen seit der Sicherung je Installation zu prüfen.

Dateiänderungen vor einem Update prüfen · `8d76d44` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/update-{84,85,86,distribution}.txt`, `update-demo.json`

Die Demo meldete beim Prüflauf keine ausstehenden Dateiänderungen. Die unabhängige Prüfung führte zur Fehlerbehandlung für unvollständige Ausgaben. Siehe [Updateanleitung](UPDATING.de.md).

Bild, Bilddaten und Diskussion auf der Detailseite · `0773145` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/detail-run2-{84,85,86}.txt`, `detail-{live,tab,nav,cli,distribution}.txt`

Mit `node dev/tests/gallery-navigation.mjs --discussion` die erweiterte lokale Demo prüfen. Bild 13 enthält zwei Kommentare. Bild 20 zeigt das Hochformat. Die unabhängige Prüfung fand einen Rücksprung beim Tabben in der Empfehlung. Nach der Korrektur bestanden Chromium und Firefox den Tastaturtest. Safari und Screenreader bleiben offen.

Mehr Platz für Bilder in kleinen Kategorien · `b284c15` · Chromium / Firefox · `.local/evidence/albums-{layout,live,cli,distribution}.txt`

Mit `python3 -B dev/tests/category_layout.py` das ausgelieferte CSS prüfen. Die Demo zeigt unter Kategorie 3 Unterkategorien und unter Kategorie 10 auf Seite 2 ein Einzelbild. Nur CSS geändert. Die PHP-Matrix wurde für diesen Schritt nicht wiederholt.

Vorlagen finden und Änderungen vor dem Speichern prüfen · `7095a90` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/templates-{rw,ro}{84,85,86}-3.txt`, `templates-{text,browser,cross,gtk,inventory,cli,distribution}.txt`

Alle 195 lokalen Vorlagendateien aus drei Sets ließen sich lesen. Die Demo bleibt schreibgeschützt. Schreib- und Konflikttests nur mit Wegwerfdaten wiederholen. Firefox bestand den Tastaturtest. Das installierte WebKitGTK bestand den Vergleich, nachdem dem mitgelieferten Browser ICU 74 fehlte. Safari auf einem Gerät prüfen. Vor Updates angepasster Dateien die [Betriebshinweise](INTEGRATION.de.md) beachten.

Statistikänderungen vor dem Speichern prüfen · `7f17611` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/stats-{release84,release85,release86,repeat,cli,distribution}.txt` · `.local/evidence/stats-{form,review}-{320,1100}.png`

**Bedienung.** Unter Systemwerkzeuge → Statistiken zurücksetzen ersetzt ein responsives Tabler-Formular die sofortigen Einzeländerungen. Es funktioniert ohne JavaScript auf Deutsch, Englisch und Spanisch. Wähle ausdrücklich alle Kategorien oder eine Kategorie anhand von Nummer und Pfad. Bei einer Einzelkategorie bleiben Unterkategorien unberührt. Inaktive Bilder zählen mit. Ausstehende Uploads und die Abstimmungshistorie bleiben erhalten.

**Werte.** Leere Felder bleiben unverändert. Null setzt einen Wert zurück. Kategorieaufrufe, Bildaufrufe, Downloads und Stimmen akzeptieren ganze Zahlen von 0 bis 4294967295. Bewertungen von 0 bis zum konfigurierten Maximum akzeptieren Punkt oder Komma und bis zu zwei Nachkommastellen. Nachkommastellen gehen beim Speichern nicht mehr verloren. Bewertung und Stimmen bleiben unabhängig einstellbar.

**Vorschau.** Prüfe den gewählten Bereich, die Anzahl der Kategorien und Bilder sowie Zielwert und Anzahl tatsächlicher Änderungen je Feld. Bei unveränderten Werten entfällt die Schreibaktion. Die jeweils letzte Vorschau gilt in der Sitzung 15 Minuten. Änderungen an betroffenen Datensätzen, Zuordnungen oder ausgewählten Zählern können eine neue Vorschau erfordern. Zum Speichern sind ein geschütztes Formular und die Bestätigung von Sicherung und Umfang nötig. Alte direkte Schreibaufrufe müssen auf diesen Ablauf umgestellt werden.

**Betrieb und Wiederherstellung.** Vorher eine wiederherstellbare Datenbanksicherung anlegen. Bei großen oder stark besuchten Galerien ein ruhiges Zeitfenster wählen. Beim Anwenden sperrt 4cms beide Tabellen, vergleicht den Ausgangsstand und prüft das Ergebnis. Das temporäre Protokoll kann Speicherplatz im PHP-Temp-Verzeichnis benötigen. InnoDB unterstützt den Transaktionsrücklauf. Bei MyISAM versucht 4cms nach einem abgefangenen Fehler, die früheren Werte wieder einzutragen und zu prüfen. Bei Prozessabbruch kann die Änderung unvollständig bleiben. Bei unklarem Ergebnis Schreibzugriffe anhalten, Datenbank mit der Sicherung vergleichen und gegebenenfalls wiederherstellen. Erst danach eine neue Vorschau erstellen. Eigene Vorlagen mit Seitencache können bis zum Ablauf ältere Werte anzeigen.

**Integration und Prüfung.** Die Integration erhält den Originalhinweis in `admin/stats.php` und ergänzt zwei eigene PHP-Dateien. Es gibt keine Schemaänderung. Die isolierten HTTP-Tests auf MariaDB 10.11 prüfen Einzel- und Gesamtauswahl, fehlende Bestätigung, geänderte Zähler und Zuordnungen, erneute Übermittlung sowie erzwungene Schreibfehler bei InnoDB, MyISAM und gemischten Tabellen. Eine absichtlich unvollständige MyISAM-Wiederherstellung löste den Warnhinweis aus. Chromium zeigte Eingabe und Vorschau in einer Testansicht bei 320 Pixeln in Hell und 1100 Pixeln in Dunkel. Lasttests mit großen Galerien, weitere Browser und die Vertriebsfreigabe stehen aus.

Kategorien im ACP per Pfad finden und im Baum öffnen · `49283f0` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/locate-{final84,final85,final86,filter,repeat,distribution}.txt` · `.local/evidence/locate-{320,1100}.png`

Bei gleichnamigen Kategorien grenzt ein Pfad wie `Stadt / Fernwege` die Suche auf aufeinanderfolgende Ebenen ein. Teilnamen sind erlaubt. Namen mit einem Schrägstrich bleiben auch wörtlich auffindbar. Die Suche nach Name und exakter `#ID` bleibt erhalten. Der Browser erfasst die Elternbeziehungen beim Laden einmal und nutzt sie bei jeder Eingabe.

**Im Baum zeigen** beendet die Suche, öffnet den Pfad und die direkten Unterkategorien und setzt den Tastaturfokus auf den gewählten Eintrag. Andere Zweige behalten ihren vorherigen Zustand. Damit sind Nachbarn beim Sortieren wieder sichtbar. Sortieren und Löschen bleiben während der Suche ausgeblendet. Der Sprung selbst ändert keine Daten. Escape und das Leeren der Suche stellen die vorherige Ansicht wieder her.

Die Bedienung ist auf Deutsch, Englisch und Spanisch verfügbar. Ohne JavaScript bleibt der normale Kategoriebaum bedienbar. Ansicht, Skript und CSS gemeinsam aktualisieren und bei Bedarf den statischen Cache erneuern. Es gibt keine Datenbankänderung.

Das unabhängige Review deckte auf, dass Chromium ein angefordertes 320-Pixel-Fenster auf 500 Pixel verbreiterte. Der Test misst nun die tatsächliche Breite. Die gerenderte ACP-Testansicht bestand bei 320 Pixeln in Hell und 1100 Pixeln in Dunkel. Geprüft wurden unter anderem doppelte Namen, verwaiste Kategorien, Fokus, Tastatur und das Wiederherstellen der Zweige. Die isolierten HTTP-Läufe prüften zusätzlich die ausgelieferte Ansicht. Weitere Browser bleiben für diese Änderung offen.

Über den Seitenfuß zwischen Alben wechseln · `e7463a9` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/footer-{final84,final85,final86,browser,repeat,distribution}.txt` · `.local/evidence/footer-{320,1440,firefox}.png`

Am Ende von Galerie-, Such-, Ranglisten- und Bildseiten führen direkte Links zu den sichtbaren Hauptkategorien. Auf Albumseiten kommen die direkten Unterkategorien hinzu. In einer Kategorie ohne sichtbare Unterkategorien führt der Weg zu benachbarten Alben und zur übergeordneten Kategorie. Die Links übernehmen Reihenfolge, Sprache und Rechte aus dem Hauptmenü. Dafür ist keine weitere Datenbankabfrage nötig. Bei leerer Galerie entfällt der Abschnitt.

Pro Gruppe sind acht Ziele direkt sichtbar. Weitere lassen sich ohne JavaScript öffnen. Liegt die aktuelle Hauptkategorie hinter dieser Grenze, öffnet sich die Liste von selbst. Dieser Fall fiel im unabhängigen Review auf. Die bisherigen Links, der Sprung nach oben und die Hinweise zu 4images bleiben erhalten.

Beim Aktualisieren gehören Galeriekontext, Fußvorlage und kompiliertes CSS zusammen. Die Integration erkennt den vorherigen Stand. Eigene Vorlagen müssen die neuen Variablen selbst einbinden. Datenbank und Medien bleiben unverändert.

Die HTTP-Tests prüfen leere Galerien, sichtbare und gesperrte Zweige, die spanische Elternverknüpfung sowie acht und neun Hauptkategorien. Chromium prüfte die Navigation bei 320, 390, 959, 960 und 1440 Pixeln und folgte einem Nachbaralbum. Die Sichtprüfung umfasste Hell bei 320 und Dunkel bei 1440 Pixeln. Firefox zeigte den Seitenfuß bei 390 Pixeln Breite auch mit deaktiviertem JavaScript. Hier wurde die Darstellung geprüft. Der Interaktionstest lief in Chromium. Der CSS-Neubau und die beiden Testpakete waren jeweils bytegleich. Die Veröffentlichungsrechte bleiben offen.

Originalarchiv von 4images 1.11 im Browser einbinden · `46cf446` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/archive-{browser84,browser85,browser86,http84,http85,http86,github,visual,cli,distribution,package}.txt`

Der zweisprachige Assistent akzeptiert das Original-ZIP als Upload, ein privat abgelegtes Serverarchiv oder den festgelegten GitHub-Abruf. Er nutzt dieselbe Prüfung und Vorbereitung wie die Kommandozeile. Es entsteht eine Galerie ohne separate Vorinstallation des Originals. Das private Protokoll bleibt außerhalb der Galerie. Einrichtungsschlüssel und Bestätigung des Sicherungshinweises sind erforderlich. Belegte Ziele bleiben unverändert. Vor der Datenbankeinrichtung ist das Webverzeichnis manuell umzustellen. Für bestehende Galerien bleibt der separate Ablauf erhalten. Die Vertriebsrechte sind noch zu klären.

Die Tests für Upload und Serverarchiv prüften Ablehnung, Wiederholung nach Fehlern und den Wechsel zum Datenbankformular auf allen drei PHP-Versionen. Separate Apache-Läufe prüften Installation und ACP-Anmeldung. PHP 8.5 rief zusätzlich den echten GitHub-Stand ab und verifizierte ihn über die Kommandozeile. Chromium prüfte den Upload und die Darstellung bei 320, 768 und 1440 Pixeln. Andere Browser-Engines sind hier ungeprüft. Die eigenständige Integration aus dem Testpaket bestand.

Galeriedarstellung auf skriptfreien Mitgliederseiten übernehmen · `3d3f51f` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/theme-sync-{apache84,apache85,apache86,browser2,unit,history,distribution}.txt`

Chromium prüfte gegensätzliche System- und Galeriefarben, Systemwechsel, Wiederherstellung und blockiertes Galerie-JavaScript. Andere Browser-Engines bleiben ungeprüft. Node prüfte Unterverzeichnisse, HTTPS, Speicheränderungen, die tablokale Auswahl und blockierte Cookie-Schreibzugriffe. Apache lieferte bei allen drei PHP-Versionen die gestaltete HTTP-413-Antwort. Jeder Lauf enthielt genau die eine erwartete Warnung zur POST-Größe. Der PHP-8.6-Entwicklungsserver antwortete bereits vor der PHP-Ausführung mit seiner eigenen 413-Seite. Alle acht bekannten Stände der Mitgliederroute führten zum selben Ergebnis. Die beiden Testarchive waren bytegleich und die eigenständige Integration gelang.

Einzelne Galeriekommentare lesen und verlinken · `f2f8a70` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/discussion-{check84,check85,check86,browser,seed-check,history,distribution}.txt`

Chromium prüfte Direktlinks, lange Texte und Layout bei 320, 390, 768 und 1440 Pixeln mit heller oder dunkler Systemdarstellung. Andere Browser-Engines bleiben ungeprüft. HTTP-Tests umfassten leere, gemischte und verborgene Diskussionen, Kontaktfreigaben, Moderationslinks und Formularzugriff. Temporäre Tabellen bestätigten wiederholte Importe, Zählerkorrektur und den Erhalt eigener Änderungen. Alle sieben bekannten Eingangsstände der Detailroute ergaben dasselbe Ergebnis. Zwei Testarchive waren bytegleich und die eigenständige Integration gelang.

Vorschau auf benachbarte Bilder in der Detailansicht · `beae7a7` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/neighbors-{check84,check85,check86,browser,history,distribution}.txt`

Der Navigationstest folgt den Links in beide Richtungen bei 320, 768 und 1440 Pixeln und gleicht die Vorschaudateien mit den Demotiteln ab. HTTP-Tests prüfen den Textlink bei fehlender Vorschau. Das Original und fünf bekannte frühere Stände der Detailroute ergaben dasselbe Ergebnis. Die Testarchive waren bytegleich und die eigenständige Integration gelang. Die Browserprüfung beschränkt sich auf Chromium.

Bilder im ACP über Unterkategorien hinweg finden und die Ansicht wechseln · `f5ed144` · PHP 8.4.28, PHP 8.5.13, PHP 8.6.0 · `.local/evidence/media-list-` (`http84.txt`, `http85.txt`, `http86.txt`, `browser.txt`, `colors.txt`, `upgrade.txt`, `distribution.txt`)

Chromium prüfte beide Ansichten bei 320, 390, 768 und 1440 Pixeln, helle und dunkle Systemfarben, Auswahl, gespeicherte Ansicht und Bedienung ohne Skripte. HTTP-Tests decken zwei Unterebenen, kombinierte Filter und Folgeseiten ab. Nach der Aktualisierung von vier Dateien aus 80e02c8 waren keine weiteren Patches nötig. Zwei Testarchive waren bytegleich. Die eigenständige Integration mit dem Originalarchiv von 4images 1.11 gelang. Weitere Browser-Engines sind ungeprüft.

Prüfe die weiteren Galerieansichten. Die Prüfung der Vertriebsrechte steht noch aus.

Kategorien im ACP finden und Unterkategorien direkt anlegen · `5515afd` · `.local/evidence/acp-tree-*` · PHP 8.4.28 `http84.txt` · PHP 8.5.13 `http85-run2.txt` · PHP 8.6.0 `http86.txt` · Chromium `browser.txt`, `filter.txt`, `fixture.txt` · `upgrade.txt`, `distribution.txt`

Der isolierte Test `python3 -B dev/tests/category_filter.py` prüft unter anderem verwaiste Einträge, die Wiederherstellung des Baums und die Rückkehr der Aktionen. Chromium prüfte die lokale Demo bei 320, 390, 768 und 1440 Pixeln, die mobile Suchsteuerung in drei Sprachen sowie die Bedienung ohne JavaScript. Die Paketprobe mit 4images 1.11 lieferte bytegleiche Archive.

Größere Galeriedemo und kompaktere Albumansicht · `f32269f` · `.local/evidence/demo-expand-*` · Chromium `navigation.txt`, `size.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `http{84,85,86}.txt` · `distribution.txt`

Chromium verglich Dateinamen und Titel auf beiden Albumseiten bei 320, 768 und 1440 Pixeln mit dem Katalog. Der Wechsel zwischen 3, 12 und 9 Bildern pro Seite funktionierte bei vier Breiten. Alle 40 JPEG-Prüfsummen stimmten. Die 28 neuen JPEGs ließen sich aus den SVG-Quellen bytegleich erzeugen. Die Paketprobe mit dem Originalarchiv ergab zwei identische ZIP-Dateien.

Kompaktes Galeriemenü und neue Fußzeile · `57a918b` · Chromium `.local/evidence/nav2-{regression,browser,search,footer}.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/nav3-http{84,85,86}.txt` · `.local/evidence/nav3-distribution.txt`

Mit laufender lokaler Demo prüft `node dev/tests/gallery-navigation.mjs` in Chromium fünf Breiten, den Wechsel bei 960 Pixeln, die Spaltengrenze und die Fokusrückgabe. Ergänzende Browserläufe prüften verschachtelte und leere Alben, die Suche, die Bedienung ohne JavaScript sowie die Fußzeile auf acht Seiten in drei Sprachen. Die Paketprobe mit dem Originalarchiv ergab bytegleiche ZIP-Dateien. Die Kennzeichnung ersetzt keine Prüfung der Vertriebsrechte.

Direkte Bildauswahl und eigenständige Galeriehinweise · `9d709c0` / `c3df7ae` · Chromium `.local/evidence/standalone-browser.txt`, `.local/evidence/picker-browser.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/standalone-http*.txt` · `.local/evidence/picker-distribution.txt`

Gemeinsame Fehleransicht und Leuchtkasten mit voller Inhaltsbreite · `e365571` · Chromium `.local/evidence/error-browser.txt`, `.local/evidence/error-lightbox-browser.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/error-http-run2-*.txt` · ZIP `.local/evidence/error-distribution.txt`

Ranglisten, verschachtelte Albumvorschauen und Kontozugang · `63a9002`, `5a7c40e` · Chromium `.local/evidence/rankings-browser.txt`, `.local/evidence/covers-browser.txt`, `.local/evidence/gallery-account-browser.txt`, `.local/evidence/gallery-noscript-run1.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/gallery-package-run4-*.txt` · ZIP `.local/evidence/gallery-release-package.txt`

Die Galerie bietet eine manuelle Bildauswahl und direkt bearbeitbare Suchfilter. Browsernachweise `.local/evidence/home-feature-*`, `.local/evidence/catalog-search-*` · PHP 8.4.28 / 8.5.13 / 8.6.0 + ZIP `.local/evidence/gallery-feature-*` · `4e7acab`

Das ACP hat eine gemeinsame responsive Seitenleiste mit geöffnetem aktivem Bereich und Fokusübergabe beim Layoutwechsel. `0315c49` · Chromium `.local/evidence/acp-backend-reference-*` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/acp-final-*.txt`

Übertrage die von WoltLab inspirierte Aufgabengliederung nach der Kategorieverwaltung auf weitere häufig genutzte ACP-Abläufe. Führe die visuelle Linie von CrozzTube in den gemeinsamen Oberflächen fort. Übertrage die Galeriegestaltung auf die verbleibenden öffentlichen Ansichten. Die lokale Demo enthält die Revisionen `58b0467`, `2f570f5` und `1f294d9`. Browsernachweise stehen in `.local/evidence/home-discovery-*` und `.local/evidence/acp-structure-*`. HTTP-Nachweise unter PHP 8.4.28, 8.5.13 und 8.6.0 stehen in `.local/evidence/restructured-gallery-acp-final-php*.txt`.

Der öffentliche Bildbetrachter in `default_960px` verwendet Revision `73dd803`. Halte Bild, Aktionsrouten und Navigation zu Nachbarbildern zusammen. Wenn Kommentare sichtbar sind, behält ihr Abschnitt den Anker `#comments`. Die Dateien unter `.local/evidence/public-detail-redesign-*` dokumentieren Chromium und die PHP-Testmatrix.

Die öffentlichen Kategorieseiten in `default_960px` verwenden Revision `c69a7ff`. Die Seitengrößenauswahl steht oberhalb des Bildrasters, wenn Bilder angezeigt werden. Kategorieauswahl und Kontozugang stehen unterhalb des Inhalts. Die Suche läuft über die gemeinsame Kopfzeile. Die Dateien unter `.local/evidence/public-category-redesign-*` dokumentieren Chromium und die PHP-Testmatrix.

Der [lokale Integrationsbefehl](INTEGRATION.de.md) erzeugt unter `.local/integrations` einen frischen, separaten Dateibaum. Die HTTP-Testläufe für Einrichtung und Migration verwenden diesen Einstieg. Erhalte die aktive Demo und verwende für die Einrichtung ein isoliertes Ziel. Die Neuinstallation beginnt mit der Original-ZIP von 4images 1.11 oder dem festgelegten offiziellen GitHub-Stand. Der Abruf verwendet die Code-Revision `a75d737`. Die Nachweise stehen unter `.local/evidence/github-baseline-*`. Revision `d7cf43b` ergänzt eine separate Upgrade- und Wiederherstellungsprobe für eine eingerichtete 1.11-Galerie mit Originalschema und Testdaten. Die genannten HTTP-Protokolle zu PHP 8.4.28, 8.5.13 und 8.6.0 dokumentieren auch diese Prüfung. Prüfe vor dem Einsatz die konkrete Installation und ihre Sicherungen.

Die [Dateiprüfung für bestehende Galerien](INTEGRATION.de.md#dateiprüfung-für-eine-bestehende-galerie) verwendet die Code-Revision `4f4270d`. Die Nachweise liegen unter `.local/evidence/existing-site-preflight-*`. Verwende einen lokalen Dateibaum, der sich während der Prüfung nicht ändert. Die erwartete Baumprüfsumme identifiziert das Ergebnis der Suite. Jeder Dateistatus beschreibt den geprüften Stand. Die [private Vorbereitung und Prüfung](INTEGRATION.de.md#dateiänderungen-für-eine-bestehende-galerie-vorbereiten-und-prüfen) verwendet die Code-Revision `c9de4e1`. Unter `.local/evidence/existing-staging-*` liegen die CLI-Prüfungen und der Probelauf, bei dem das Paket in eine temporäre Testinstallation kopiert wurde. Die [Sicherung verwalteter Dateien](INTEGRATION.de.md#dateisicherung-vor-der-aktivierung-erstellen-und-prüfen) verwendet die Code-Revision `b15f4a5`. Unter `.local/evidence/existing-checkpoint-*` liegen die CLI-Tests und die Wiederherstellungsprobe einer temporären Installation. Baue die Aktivierung auf dieser Sicherung und dem zusammengehörigen Sicherungspaar aus Datenbank und Medien auf. Die [Prüfung unterbrochener Updates](INTEGRATION.de.md#ein-unterbrochenes-dateiupdate-prüfen) verwendet die Code-Revision `87ff604` und verifiziert das Paketpaar sowie beide Dateizustände. Die Tests liegen unter `.local/evidence/recovery-inspect-*`. Die [Dateiaktivierung und der Rücklauf](INTEGRATION.de.md#verwaltete-dateien-aktivieren-oder-zurückrollen) verwenden die Code-Revision `694d453`. Regressionstests und die Prüfung der Linux-Mount-Grenze liegen unter `.local/evidence/recovery-write-*`. Dieser lokale Entwicklungsversuch ändert nur verwaltete Dateien.

Die lokale Galerie enthält 20 geometrische Demobilder in einer Hierarchie aus 13 Kategorien, darunter ein leeres Unteralbum und eine Kategorie nur für Administratoren. Der [Demoimport](../dev/demo-gallery/README.md) lässt sich wiederholen. Nutze die isolierten HTTP-Tests für leere Galerien, Rechteänderungen und Fehlerfälle.

Arbeite im lokalen Branch `suite` im 4images-Arbeitsverzeichnis. Lies [Projektregeln](../AGENTS.de.md), [Herkunft der Baseline](UPSTREAM-BASELINE.de.md), [Funktionsmatrix](INVENTORY.de.md), [Architektur](ARCHITECTURE.de.md) und [Status](PROJECT-STATUS.de.md). Die Remotes origin und upstream sind mit deaktivierten Push-URLs eingetragen.

`php dev/patch.php` prüft die bekannten Dateizustände. `docker compose ps` prüft die lokale Laufzeit. Der generierte Arbeitsbestand und die Testdaten liegen im ignorierten Verzeichnis `.local/` und im Compose-Datenbankvolume. Erhalte die synthetische Datenbank bei normalen Codeprüfungen. Verwende für einen Neuinstallationstest eigens vorbereitete, leere 4cms-Testdaten. Der Originalinstaller darf kein bestehendes Schema und kein anderes Projekt verwenden. Die Upstream-ZIP enthält die Originalversionen der Dateien. `dev/baseline.json` hält ihre Prüfsumme fest. `.local/evidence/` enthält lokale Prüfnachweise und Browseraufnahmen.

Erweitere die quellgebundenen Kompatibilitätsprüfungen um Funktionstests für Medien und PHP-Diagnostik, einschließlich CAPTCHA und Uploads. Die GD-Tests sind für synthetische GIF-, JPEG- und PNG-Dateien vorhanden. Das MySQLi-Neuschema und die Verbindung nutzen `utf8mb4` in temporären SQL-Testinstanzen. Die bestehende Datenbank behält ihren bisherigen Zeichensatz. Migration 001 kopiert eine ruhende, wiederhergestellte 4images-Sicherung mit 15 Tabellen in eine leere Staging-Datenbank unter MariaDB 10.11. Sie setzt die Original-Engines und einheitliches `utf8mb3_general_ci` voraus, prüft Textschlüssel auf Kollisionen und vergleicht Spalten, Indizes, Zeilensignaturen und nächste IDs. Halte das Staging-Ziel isoliert. Bei einem Fehler im Schemaaufbau oder Kopieren kann ein unvollständiges Ziel zurückbleiben. Starte nach der Diagnose mit einem neuen Ziel. Die erhaltene Quellsicherung bleibt der Wiederherstellungspunkt. Prüfe die Sicherung vor einem Anwendungswechsel mit einem privilegierten Konto auf eigene Trigger, Routinen und weitere Objekte außerhalb der 15 Originaltabellen. Prüfe die Kontowiederherstellung nach dem Kollationswechsel. Die Mediensicherung erfasst die vier lokalen Medienwurzeln und ist an den passenden SQL-Dump gebunden. Temporäre Ende-zu-Ende-Tests stellen das alte und migrierte Sicherungspaar wieder her und laden die migrierte Bildseite sowie Original und Vorschaubild per HTTP. Der geplante Upgrade-Weg braucht Prüfungen von Medien, Eigentümern, Anwendungsfunktionen und Rücklauf auf einer installationsspezifischen Testkopie. Der [eigene Browserassistent](INSTALLATION.de.md) richtet nach dem Patchen des geprüften Archivs eine frische Galerie ein. Nutze den isolierten HTTP-Test für Freigabe, Vorschau, Schemafehler, beide Konfigurationswege und die erste ACP-Anmeldung. Modernisierung, Aktualisierung und Reparatur vorhandener Galerien liegen außerhalb des aktuellen Einrichtungsumfangs. Passwort-Schreibvorgänge verwenden jetzt Argon2id. Nach erfolgreicher Anmeldung werden beide unterstützten alten Hashformate aktualisiert. Die Kontowiederherstellung nutzt jetzt einen befristeten Einmallink auf der konfigurierten HTTPS-Adresse. Die isolierte Mail-Testumgebung prüft Versand, Bestätigung und Sitzungswiderruf. Konfiguriere vor der produktiven Aktivierung das private Verzeichnis außerhalb des Webroots, die sichere Zugriffsprotokollierung und den vorgesehenen SMTP- oder lokalen Mailtransport. Binde Patches an verifizierte Ausgangsdateien, modelliere Wiederherstellung von Dateien und Datenbank getrennt und dokumentiere Kompatibilität je Laufzeit und geprüftem Ablauf. Release und Repository-Änderungen setzen die in der Architektur beschriebenen Entscheidungen des Eigentümers und Rechteinhabers voraus.

Die Verwaltungsseiten brauchen als Nächstes responsive Tabellen und Formulare. Das gemeinsame Tabler-Layout läuft bereits lokal. Die Dateien `acp-http-php*.txt`, `acp-chromium.txt` und `acp-*.png` in `.local/evidence/` dokumentieren die geprüften Pfade und Browserprüfungen. Prüfe die eigenständigen Seiten für PHP-Information und Fortschritt sowie sämtliche Verwaltungsabläufe, bevor die Verwaltung als vollständig gilt. Führe Browser- und Barrierefreiheitsprüfungen beim weiteren Ausbau von Tabler und Flowbite fort.

Die bisherige Übersichtsroute rendert das Dashboard jetzt über eine eigene PHP-Ansicht und ein lokal begrenztes Stylesheet. Die Code-Revision ist `7b8b928`. Die Nachweise stehen unter `.local/evidence/dashboard-*`. Das Dashboard verlinkt auf die Bildfreischaltung. Die anderen Verwaltungsseiten und die vollständige Barrierefreiheitsprüfung stehen noch aus.

Die Bildfreischaltung läuft über die bisherige Route validateimages. Die Code-Revision ist `dbe2c11`. Die Nachweise stehen unter `.local/evidence/image-review-*`. Nach einer Unterbrechung sind etwaige verbliebene Warteschlangeneinträge, veröffentlichte Datensätze und zugehörige Dateien zu prüfen. Gleiche sie manuell ab, bevor du eine unklare Entscheidung wiederholst. Vor der Abnahme braucht die gesamte Verwaltung einen abgestimmten Design-Durchgang.

Die Einstellungsroute rendert mit Code-Revision `609e7ef` sieben Abschnittsformulare. Die Nachweise stehen unter `.local/evidence/settings-*`. InnoDB verwendet eine Transaktion. Schreibzugriffe auf MyISAM-Einstellungen benötigen `LOCK TABLES` und versuchen bei Fehlern, die vorherigen Werte wiederherzustellen. Ein abrupter Abbruch oder unklarer Ausgang kann einen manuellen Abgleich erfordern. Beim Ändern des Schreibwegs bleiben die bisherige Schnittstelle für Teiländerungen ohne Abschnitt und die Revisionsprüfung des angezeigten Abschnitts zu berücksichtigen.

Der kompakte Baum und das gegliederte Formular verwenden Code-Revision `a3b29a4`. Die HTTP-Nachweise stehen in `.local/evidence/category-workspace-http-php*.txt`, der Chromium-Lauf in `.local/evidence/category-workspace-browser.txt`. Der Positionsfilter ergänzt die Bedienung bei verfügbarem JavaScript. Der Server prüft weiterhin alle Schreibzugriffe.

Die Kategorieverwaltung nutzt mit Code-Revision `0a129bc` die bisherige ACP-Route. Die Nachweise stehen unter `.local/evidence/categories-*`. Schreibzugriffe sind Administratoren vorbehalten. Halte `LOCK TABLES` verfügbar und sperre den HTTP-Zugriff auf `.fourcms-category-*` in den konfigurierten Medien- und Vorschaubildverzeichnissen. Die lokale Apache-Konfiguration schützt die Standardpfade `data/media` und `data/thumbnails`. Nach einem abgebrochenen Löschvorgang sind die betroffenen Zeilen, die Originalpfade und vorhandene Zwischenverzeichnisse unter beiden Medienwurzeln mit der zusammengehörigen Datenbank- und Mediensicherung abzugleichen. Erst dann erneut versuchen oder aufräumen. Nach bestätigter Zeilenlöschung mit Aufräumwarnung können geschützte Zwischenverzeichnisse zur Prüfung zurückbleiben. Beide ACP-Importwege nutzen die gemeinsame Kategoriesperre und prüfen das Ziel erneut. Prüfe bei der Modernisierung der klassischen Bildbearbeitung die Wiederherstellung von Dateien und Datenbank getrennt.

Die Kommentarverwaltung nutzt mit Code-Revision `957781f` die bisherige ACP-Route. Die Nachweise stehen unter `.local/evidence/comments-*`. Halte `LOCK TABLES` für das Datenbankkonto verfügbar. Lässt sich eine Löschung oder Wiederherstellung nicht bestätigen, prüfe vor einem neuen Versuch die betroffenen Kommentare und die Bild- und Benutzerzähler anhand des vorherigen Stands. Behalte bei Änderungen an Galerie-Kommentaren und Bildabläufen je Zähler ein einzelnes SQL-UPDATE mit eingebettetem COUNT bei. Direkte Bild- und Importpfade sowie der abgestimmte Design-Durchgang stehen noch aus.

Bildsuche und Trefferliste nutzen mit Code-Revision `722fa36` die bisherige ACP-Route. Die Nachweise stehen unter `.local/evidence/published-images-*`. Die Löschseite verwendet die bisherigen Suchfeldnamen und den aus geprüften Suchwerten erzeugten Rücksprung. Die bisherige Zurück-Aktion verbraucht einen gemeinsam genutzten Sitzungswert. Begrenze Vorschauen auf geprüfte lokale Raster-Vorschaubilder. Die Bildbearbeitung nutzt die bestehende gemeinsame Sperre für Kategorieänderungen, Galerie-Upload und Bildfreischaltung.

Die Bildbearbeitung nutzt mit Code-Revision `ff806e8` die bisherige ACP-Route. Die Nachweise stehen unter `.local/evidence/published-image-edit-*`. Halte `LOCK TABLES` verfügbar. Dateioperationen brauchen Schreibrechte an den konfigurierten Medien- und Vorschaubildverzeichnissen. Prüfe nach einem unklaren Speichervorgang die gespeicherte Kategorie, die Dateiverweise, alte und neue Dateien und den Suchindex vor dem Aufräumen oder einem neuen Versuch. Klassische Bildbearbeitungen brauchen noch eine geprüfte Wiederherstellung kopierter oder veränderter Dateien.

Die direkte Bildanlage im ACP verwendet Code-Revision `0354ae0`. Nachweise liegen unter `.local/evidence/acp-image-create-*`. Lokale Uploads benötigen beschreibbare Ziele für Medien und Vorschaubilder mit Hardlink-Unterstützung. Halte `LOCK TABLES` und die gemeinsame Sperre mit der Kategorieverwaltung und den Uploads verfügbar. Prüfe bei einem unklaren Stapelergebnis Datensätze, Medien- und Vorschaubildverweise, vorhandene Dateien und Suchindex vor einem erneuten Versuch.

Die Löschung veröffentlichter Bilder im ACP verwendet Code-Revision `5571977`. Nachweise liegen unter `.local/evidence/acp-image-delete-*`. Halte `LOCK TABLES` und die gemeinsame Kategoriesperre verfügbar. Lokale Dateibereinigung benötigt beschreibbare Medien- und Vorschaubildverzeichnisse. Gleiche bei unklarem Ausgang Bilder, abhängige Zeilen, Lightbox-Listen, Autorenzähler und Dateiverweise vor einem erneuten Versuch oder Aufräumen ab. Die Testfälle decken behandelte Datenbankfehler ab. Ein abrupter Abbruch erfordert den Abgleich mit der Sicherung.

Der Basisimport vorhandener Serverdateien im ACP verwendet Code-Revision `a65766f`. Nachweise liegen unter `.local/evidence/acp-image-import-*`. Halte `LOCK TABLES` und die gemeinsame Kategoriesperre verfügbar. Der Basisimport liest Medien- und Vorschaubildverzeichnisse und prüft die registrierten Datensätze. Prüfe klassische Größenänderungen, Dateiverschiebungen und Originalsicherungen auf einer isolierten Kopie vor dem Einsatz in einem bestehenden Katalog.

Der automatische Thumbnailer verwendet Code-Revision `efa1913`. Nachweise liegen unter `.local/evidence/acp-thumbnail-*`. Er benötigt ein temporäres Systemverzeichnis außerhalb des Webroots, ein beschreibbares Vorschaubildziel mit Hardlink-Unterstützung sowie die gemeinsame Kategoriesperre und Tabellensperren. Für ImageMagick und NetPBM sind `proc_open` und ausführbare Konverterpfade erforderlich. Prüfe bei unklarem Ergebnis den Bilddatensatz und die Vorschaubilddateien vor einem erneuten Versuch.

Der ACP-Resizer verwendet Code-Revision `1b529e2`. Nachweise liegen unter `.local/evidence/acp-resizer-*`. Stelle ein privates temporäres Verzeichnis für die Konvertierung und beschreibbare Medien- oder Vorschaubildverzeichnisse für den Austausch im selben Dateisystem bereit. Die Wiederherstellung benötigt ein vorhandenes beschreibbares Verzeichnis mit Modus `0700` oder strenger außerhalb des Web- und Anwendungsroots sowie aller öffentlichen Aliase. Die Voreinstellung ist `fourcms-resize-backups` neben dem Dokumentenstamm. Ein vorhandener privater Pfad kann mit der PHP-Konstante `FOURCMS_RESIZE_BACKUP_DIR` angegeben werden. Halte `LOCK TABLES` und die gemeinsame Kategoriesperre verfügbar. Gleiche bei der manuellen Wiederherstellung mit `recovery.json` den gespeicherten Pfad, das Bild und die Prüfsummen von Original und Ergebnis mit dem aktuellen Datensatz und der Datei ab. Schütze aufbewahrte Originale in den Standortsicherungen und berücksichtige ihren Speicherbedarf getrennt.

Der gemeinsame ACP-Durchgang umfasst mit Code-Revision `670dc8d` den Rahmen, die gruppierte Navigation, die Moduswahl und die Übersicht. Die Nachweise liegen unter `.local/evidence/acp-shell-design-*` und in `.local/evidence/acp-shell-theme-unit.txt`. Übertrage Hierarchie und Bedienmuster auf die übrigen Seiten. Siehe [Architektur](ARCHITECTURE.de.md).

Der Flowbite-Rahmen und die Startseite des Templates `default_960px` verwenden Code-Revision `2c97b03`. Siehe [Changelog](../CHANGELOG.de.md#öffentliche-galerie-und-startseite) und Nachweise unter `.local/evidence/public-gallery-*`. Baue das ausgelieferte CSS bei Änderungen mit `npm ci --prefix dev/gallery-assets --ignore-scripts` und anschließend `npm run build --prefix dev/gallery-assets` neu. Aktualisiere bei geänderter Ausgabe die CSS-Prüfsumme im Patch-Manifest und führe die Integrationstests aus. Das Hosting verwendet die mitgelieferten statischen Dateien.

Die Farbgebung der Verwaltung und die Gliederung der Übersicht wurden in Code-Revision `dcfc036` überarbeitet. Nachweise liegen unter `.local/evidence/acp-palette-*`. Verwende für die weiteren ACP-Seiten das gemeinsame Marineblau, Gold, neutrale Flächen und die zum Modus passenden Aktionsfarben.

Die öffentliche Bilddetailseite für `default_960px` verwendet Code-Revision `2711861`. Nachweise liegen unter `.local/evidence/public-gallery-details-*` und `.local/evidence/public-gallery-detail-*.png`. Erhalte für jeden Medientyp die bestehende Medienvorlage und die Rechteprüfungen. Berücksichtige beim Ausbau der Bedienung die bisherige Doppelstimmenprüfung über Sitzung und Browser-Cookie sowie das serverseitige Schreibergebnis.

Die öffentlichen Kategorieseiten in `default_960px` verwenden Code-Revision `f63f43f`. Nachweise liegen unter `.local/evidence/public-gallery-categories-*` und `.local/evidence/public-gallery-category-*.png`. Verwende die gemeinsame Seitennavigation auch für weitere Ergebnislisten der Galerie. Prüfe für `default_960px` vor der Ausgabe das Bildrecht und halte rechteabhängige Feeds aus dem bisherigen Dateicache heraus.

Die öffentliche Suche in `default_960px` verwendet Code-Revision `847b298`. Nachweise liegen unter `.local/evidence/public-gallery-search-*`. Verwende dieselbe Sichtbarkeitsprüfung für Trefferzahlen und Bildnavigation. Prüfe bei POST zuerst den CSRF-Token. Unterscheide einen aktiven Filter ohne Treffer von einem ungesetzten Filter.

Die öffentliche Lightbox in `default_960px` verwendet Code-Revision `c384748`. Nachweise liegen unter `.local/evidence/public-gallery-lightbox-*`. Behalte POST- und CSRF-Prüfungen vor Schreibzugriffen bei und verwende dieselben bereinigten IDs für Galerie, Detailnavigation und ZIP-Token.

Öffentliche Anmeldung, Registrierung und Kontowiederherstellung verwenden Code-Revision `d300608`. Nachweise liegen unter `.local/evidence/public-gallery-account-*`. Behalte die Liste der erlaubten Anmeldeziele sowie das sitzungsgebundene Token, das Stylesheet vom selben Ursprung und die Referrer- und Cache-Regeln der Rücksetzseite bei. Der Seitenrahmen lässt sich für Profil und Upload wiederverwenden.

Öffentliches Profil, private Kontoeinstellungen und Kontaktformular verwenden Code-Revision `01ca808`. Nachweise liegen unter `.local/evidence/public-gallery-profile-*`. Unterscheide die Sichtbarkeit im Profil, die Berechtigung zur Kontaktaufnahme und den Empfang von Admin-Mails. Eine vom Transport angenommene Reaktivierungsmail kann nach einem abgelehnten Schreibvorgang im Postfach ankommen. Bei einem unklaren Schreibausgang prüfe vor dem Wiederholen den gespeicherten Kontostatus und die Adresse.

Der öffentliche Upload in `default_960px` verwendet Code-Revision `ae955f8`. Nachweise liegen unter `.local/evidence/public-gallery-upload-*`. Die Medienziele müssen beschreibbar sein und Hardlinks im jeweiligen Dateisystem unterstützen. Übertrage die HTTP-Sperre der Zwischenordner auf eigene Medienpfade oder Serverkonfigurationen. Gleiche bei unklarem Datenbankausgang oder Prozessabbruch vor einem erneuten Upload die gespeicherten Referenzen mit Medien und Vorschaubildern ab. Die schreibbaren HTTP-Tests prüfen die Bereinigung bei bestätigten Fehlern.

Die öffentlichen E-Cards in `default_960px` verwenden Code-Revision `69cb6b0`. Nachweise liegen unter `.local/evidence/public-gallery-postcard-*`. Verwende für E-Mails eine gültige Galerie-Absenderadresse und eine vertrauenswürdige Galerie-URL über eine Host-Freigabeliste oder `SCRIPT_URL`. Halte Zugriffsprotokolle mit Kartenlinks privat. Karten sind nach zehn Tagen nicht mehr lesbar. Das bestätigte Speichern einer neuen Karte stößt die Bereinigung abgelaufener Datensätze an. Bei unbestätigter Mailannahme kann ein erneuter Versand denselben Link erneut zustellen.

Die Bearbeitung eigener Bilder und die Moderation der zugehörigen Kommentare in `default_960px` verwendet Code-Revision `3289f3c`. Nachweise liegen unter `.local/evidence/public-gallery-contributor-*`. Prüfe bei einer Meldung zur unvollständigen Bereinigung die verbliebenen Dateien und ihre Verweise vor dem Entfernen. Schreibzugriffe benötigen die Datenbankberechtigung für `LOCK TABLES` und die gemeinsame Sperre mit der Kategorieverwaltung und den Uploads. Prüfe bei einem unklaren Ergebnis Bilddatensatz, Kommentare, E-Cards, Zähler und Suchindex vor einem erneuten Versuch. Abrupte Unterbrechungen und externe Benutzerintegrationen wurden im Test nicht abgedeckt.

Die Tabler-Benutzerübersicht verwendet die Code-Revision `a4d1f56`. Die Nachweise liegen unter `.local/evidence/acp-users-*`. Suchwerte gehören in den POST-Body und begrenzte Sitzungsdaten. Seitennavigation und der bisherige Rücksprung verwenden die Suchkennung.

Die Tabler-Kontoformulare verwenden die Code-Revision `13f65ff`. Die Nachweise liegen unter `.local/evidence/acp-accounts-*`. Erhalte die bisherigen Kontorouten, Zusatzfelder, Passwortnormalisierung und Aktivierungsoptionen. Kontoschreibzugriffe benötigen `LOCK TABLES` mit Schreibsperren für Konten, Gruppen und Mitgliedschaften sowie einer Lesesperre für die Berechtigungstabelle. Prüfe bei einem unklaren Speicherausgang diese Tabellen gemeinsam. Gleiche bestätigte Einträge und Gruppen-IDs ab, bevor du nach einem teilweise abgeschlossenen Stapel erneut speicherst. Die klassische öffentliche Registrierung prüft und speichert weiterhin in getrennten Schritten.

Die Gruppenverwaltung verwendet die Code-Revision `9e9de90`, die gemeinsame Kategorieregel `1891f01`. Die Nachweise liegen unter `.local/evidence/acp-groups-*`. Die gemeinsame Kategoriesperre muss zuerst geholt werden. Danach folgen Schreibsperren für Gruppen, Mitgliedschaften und Rechte sowie Lesesperren für Kategorien und Konten. Gleiche bei unklarem Lösch- oder Wiederherstellungsausgang diese Tabellen vor einem erneuten Versuch mit der Sicherung ab. Erhalte inaktive Berechtigungen und vorhandene Zeiträume beim Ändern der Auswahl. ACP und Galerie berücksichtigen dieselben übergeordneten Kategorien. Alte berechtigungsabhängige Cache-Einträge werden durch die neuen Schlüssel umgangen.

Die Kontolöschung verwendet `17885c1`. Die zugehörigen Sitzungs- und Inhaltsprüfungen verwenden `9d94707`. Die Nachweise liegen unter `.local/evidence/acp-user-delete-*`. Hole zuerst die gemeinsame Kategoriesperre und danach die Tabellensperren für Konten und Galerie. Gleiche bei unklarem Ausgang Konten, Gruppen, Mitgliedschaften, Berechtigungszeilen, Sitzungen und Sitzungsvariablen, veröffentlichte und wartende Bilder, Kommentare samt Bild- und Benutzerzählern, Postkarten, Merklisten, Suchindex und lokale Dateien mit dem Sicherungspaar ab. Prüfe bei einem Bereinigungshinweis die lokalen Dateien. Behandle veröffentlichte und wartende Bild-IDs weiterhin getrennt. Externe Integrationen und Wiederherstellung nach einem Prozessabbruch brauchen installationsspezifische Prüfungen.
