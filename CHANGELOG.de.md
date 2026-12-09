# 4cms-Changelog

[English](CHANGELOG.md) · [Projektstatus](docs/PROJECT-STATUS.de.md) · [Voraussetzungen für die Veröffentlichung](docs/ARCHITECTURE.de.md#distribution-und-abhängigkeiten)

Dieses Changelog dokumentiert die Änderungen der 4cms-Suite für separat bezogenes 4images 1.11. Jeder Eintrag beschreibt die Änderung, ihren Grund und die zum jeweiligen Zeitpunkt verfügbaren Prüfnachweise. Die Commits identifizieren die Umsetzung. Versionsnummer und Veröffentlichungsdatum werden bei der Release-Freigabe vergeben.

## Unveröffentlicht

### Kategorietiefe von links nach rechts lesen und einfache Sichtbarkeit schnell umschalten

Die vorherige Zeile ließ eine Oberkategorie weiterhin wie eine Unterkategorie wirken: Der eingefügte Aufklappschalter lag in der führenden Schiene zusammen mit dem Ziehgriff, sodass ein Chevron denselben Platz belegte wie der Einzug eines Kindes. Die Zeile folgt jetzt der Leserichtung von WoltLabs Node-Tree. Eine feste 44-Pixel-Führungsschiene enthält nur den Aufklappschalter; Oberkategorie und oberste Unterkategorie beginnen ihren Titel deshalb an derselben x-Position, und die Tiefe ergibt sich allein aus dem Einzug der Kinder und seiner Führungslinie. Die rechte Gruppe trägt den Schnellschalter für Sichtbarkeit, die Medienzahlen, den 44-Pixel-Ziehgriff und das 44-Pixel-Zeilenmenü. Das Chevron ist ein gezeichnetes SVG auf demselben 20-Pixel-Raster wie die übrigen Zeilensymbole und behält ein 44-Pixel-Ziel.

Kategorien, deren eigene Regel schlicht öffentlich oder nur Administration ist, lassen sich jetzt direkt in der Liste umschalten. Der Schalter sendet über den vorhandenen gesperrten Aktualisierungspfad mit CSRF-, Nur-POST- und Zielrevisions-Prüfung und schreibt `auth_viewcat`; eine Gruppen- oder Angemeldet-Regel wird nie eingeebnet, und geerbte Einschränkungen behalten das statische Schloss mit dem Hinweis auf die Vererbung. Der zugängliche Name nennt Kategorie und aktuelle Stufe. Ein echtes Aktiv-/Inaktiv-Flag unabhängig von Rechten wird nicht eingeführt.

Alle ACP-Card-Header nutzen jetzt eine ruhige Behandlung: transparente Fläche mit 3-Pixel-Akzentbalken, Haarlinie und 17 px/660 gesetztem Titel. Das ersetzt die Einfärbung je Karte aus dem ersten Editor-Durchgang und die früher in diesem Abschnitt genannte 15 px/650-Variante. Jodit nutzt eine gemeinsame Palette für Container, Toolbar, Arbeitsfläche, Platzhalter und Statusleiste in Hell und Dunkel, sodass der Editor nicht mehr sein eigenes graues Dunkeldesign in der Verwaltung zeigt.

Referenz: WoltLab Core 6.3 `categoryList.tpl` hält den Titel links und Objekt-Schalter sowie Zeilenaktionen rechts, `categoryAdd.tpl` gruppiert Allgemein, Position und Rechte, und `nodeTreeView.scss` nutzt Einzug, führenden Griff und abschließende Schaltflächen. Das Live-ACP 6.3 verweigerte weiterhin die Verbindung; ein gespeichertes WoltLab-Umsortieren wird nicht behauptet.

Prüfung: `dev/tests/category_filter.py` bestand auf PHP 8.4.28, 8.5.13 und 8.6.0 (30 Prüfungen je Laufzeit), einschließlich geerbter Sichtbarkeit, gefilterter Unterkategorie-Zahlen, JavaScript-freier Darstellung und ungültiger Sichtbarkeit. `dev/tests/category-handle-browser.cjs` bestand in Chromium und Firefox bei 320 Pixeln auf Deutsch und 1440 auf Englisch und prüft jetzt zusätzlich den zugänglichen Namen, das Label, den Zielwert, die Mindestgröße und Viewport-Lage des Schalters, überschneidungsfreie Steuerelemente und fehlenden horizontalen Überlauf. Der reguläre ACP-Einstieg wurde in Chromium in Hell und Dunkel dargestellt: Zeilen bleiben 52 Pixel hoch, die Führungsschiene 44 Pixel breit, Titel beginnen bei 353/391/430 Pixeln für Tiefe 1/2/3, und die rechten Steuerelemente behalten ihre Reihenfolge. Ein Live-Umschalten von Kategorie 4 wechselte öffentlich → nur Administration → öffentlich, jeweils mit Rückmeldung, und stellte `auth_viewcat` auf 0 zurück; alle anderen Kategorien blieben unverändert. Nachweis: `.local/evidence/category-admin-consistency-2026-12-08/`.

Upgrade-Wirkung: keine; Kategorie-Ansicht, Controller, CSS, JavaScript, gemeinsames ACP-Stylesheet, Regressionstests und Dokumentation ändern sich. Schema, Kategorie-, Sortier-, Rechte- und Galeriedaten bleiben unverändert. Eigentümerabnahme, ein manueller Screenreader-Durchgang und die globalen Editor-Profile bleiben offen.

### Kategorie-Toolbar und Editor fertigstellen und alle ACP-Card-Header vereinheitlichen

Kategorienliste und Editor nutzen jetzt eine gemeinsame Formensprache. Die Filter-Toolbar ist eine Zeile aus 40-Pixel-Steuerelementen: Suchfeld mit Symbol, Bereichsauswahl, 40-Pixel-Zurücksetzen nur als Symbol und eine zusammengefasste Gruppe zum Auf- und Zuklappen. Sichtbarkeit erscheint nur als Symbol mit eigener Form und Farbe je Stufe (öffentlich, angemeldet, Gruppe, Administration), Titel und vollständigem Text im zugänglichen Namen; geerbte Einschränkungen bleiben Teil dieses Namens. Medienstatus liest sich als Symbol plus Zahl; inaktive und offene Zustände teilen dieselbe Geometrie und behalten ihre Links. Textlabels bleiben nur für Hilfstechnik erhalten, damit die Zeile ruhig wirkt.

Die Kategoriebeschreibung nutzt jetzt denselben Jodit-Editor wie Pages, mit reduzierter Toolbar für Formatierung und Links. Beschreibungen werden als bereinigtes HTML gespeichert und im 4cms-Theme auf der Kategorieseite ausgegeben; ältere Themes behalten die maskierte Textvariable, RSS erhält nur Text. Der Hinweis erklärt nun, wo die Beschreibung erscheint, statt die Implementierung zu beschreiben.

Alle Karten in der Verwaltung nutzen jetzt eine Header-Behandlung aus dem gemeinsamen ACP-Stylesheet: dieselbe ruhige Primärtönung, Haarlinie, abgerundeten oberen Ecken und ein 15 px/650 gesetzter Titel. Listen-, Editor-, Dialog- und Modulkarten wirken wie Geschwister; die blau-grün-bernsteinfarbene Einfärbung je Karte aus dem ersten Editor-Durchgang ist entfernt.

Prüfung: `dev/tests/category_filter.py` bestand auf PHP 8.4.28, 8.5.13 und 8.6.0 und deckt die reine Symbol-Darstellung von Sichtbarkeit und Medienstatus, die einzeilige Toolbar sowie die unveränderten Filter-, Leer- und Fehlerzustände ab. `dev/tests/category-handle-browser.cjs` bestand in Chromium und Firefox bei 320 Pixeln auf Deutsch und 1440 auf Englisch. Der Editor wurde über den regulären ACP-Einstieg dargestellt: Jodit startet mit der reduzierten Toolbar, die bereinigte Beschreibung erreicht die Kategorieseite, und Kategorien-, Pages- und Kommentar-Card-Header teilen den gemessenen 15 px/650-Titel, Tönung, Linie und abgerundeten oberen Ecken. Kategorie-, Sortier-, Rechte- und Galeriedaten blieben unverändert.

Upgrade-Wirkung: keine; ACP-Vorlagen, gemeinsames und modulbezogenes Stylesheet, Kategorie-Controller, die neue gemeinsame HTML-Allowlist, Jodit-Assets, die Beschreibungsvariable und Regressionstests ändern sich. Schema, Kategorie-, Rechte- und Galeriedaten bleiben unverändert. Eigentümerabnahme und ein Screenreader-Durchgang bleiben offen.

### Kategorienzeilen im ACP auf eine kompakte Führungsschiene umbauen

Der Eigentümer hat die vorherige Listenoptik zurückgewiesen. Die erneute Messung der gerenderten Seite zeigte konkrete Fehler: Der per Skript eingefügte Zweig-Schalter lag über dem 44-Pixel-Ziehgriff, die rechte Statusspalte reservierte 28–34 rem und die Medienzelle 19 rem, sodass Namen bei üblichen Breiten auf drei Zeilen umbrachen und die Zähler weit vom Titel abrückten; zwischen 320 und 390 Pixeln lief die Statusgruppe aus der Zeile (das Aktionsmenü begann bei 390 Pixeln etwa bei x=429). Die Seitenleiste zeigte außerdem weiter „Kategorien verwalten“ als Zwischenüberschrift direkt über dem gleichnamigen Link.

Der Baum nutzt jetzt eine kompakte Zeile. Eine führende Schiene hält den 44-Pixel-Aufklappschalter und den 44-Pixel-Ziehgriff nebeneinander; Name, ID, Unterkategorie-Zahl und effektive Sichtbarkeit folgen in einer Zeile; direkte Bildanzahl, inaktive Bilder und offene Freigaben bilden eine ruhige Statusgruppe am Zeilenende vor dem Aktionsmenü. Öffentliche Sichtbarkeit steht als gedämpfter Text, nur eingeschränkte, inaktive und offene Zustände behalten einen gefüllten Chip. Beschreibungen bleiben aus dem Baum. Zeilen sind von 900 bis 1440 Pixeln 52 Pixel hoch und brechen nach der tatsächlichen Listenbreite um (26-rem-Containerabfrage) statt nach dem Viewport. Der Aufklappschalter zeigt die Zahl nicht mehr doppelt; die gefilterte Anzahl bleibt in Titel und zugänglichem Namen. Die doppelte Zwischenüberschrift in der Seitenleiste ist entfernt, Seitentitel und aktive Navigation stimmen überein. Ziehen nur am Griff, der explizite Verschiebedialog, Rechte und vorhandene Aktionen bleiben unverändert.

Referenzen: WoltLab-Core-6.3-Quellen zeigen eigenen Node-Griff, Titellink und Zeilenaktionen. Die Live-Kategorie-Route verweigerte in dieser Prüfung die Verbindung; außerdem hatte die frühere QA-Liste nur einen Eintrag, daher wird gespeichertes Umsortieren nicht behauptet. CrozzTube Content wurde unter `/admin/content` geöffnet; Schnellaktionen → Manage Content Categories wählte „Documentary“. Auswahl, Kategoriename, Sortierung sowie Abbrechen, Löschen und Speichern wurden im Dialog geprüft. Abbrechen verließ ihn ohne Speichern. Der Dialog dient der Aktionsgruppierung, nicht als Baumzeilen-Vorlage.

Prüfung: `dev/tests/category_filter.py` bestand auf PHP 8.4.28, 8.5.13 und 8.6.0, einschließlich geerbter Sichtbarkeit, gefilterter Unterkategorie-Zahlen und JavaScript-freier Zustände. `dev/tests/category-handle-browser.cjs` bestand in Chromium und Firefox bei 320 Pixeln auf Deutsch und 1440 auf Englisch; geprüft wurden passende Seitentitel/Navigation, Griff-only-Ziehen, Tastatur-Zielvorschau, Abbruch ohne Speichern und eine neue Prüfung, dass Aufklappschalter, Griff, Information und Aktionsbereich sich nie überschneiden. Der reguläre ACP-Einstieg wurde in Chromium bei 1440, 1280, 1100, 1024, 997, 900, 768, 500, 390 und 320 Pixeln dargestellt: kein Dokument-/Seitenüberlauf, keine Steuerungsüberschneidungen, keine doppelten Navigationsnamen, keine Browser-/Seitenfehler; Zeilenmenü und dunkles Design wurden separat geprüft. Kategorie-, Sortier-, Rechte- und Galeriedaten blieben unverändert. Screenshots, Messungen und Prüfsummen liegen in `.local/evidence/category-row-compact-2026-12-08/`.

Upgrade-Wirkung: keine; ACP-Vorlage, CSS, JavaScript, die Navigations-Zwischenüberschrift und Regressionstests ändern sich. Schema, Kategorie-, Rechte- und Galeriedaten bleiben unverändert. Die visuelle Richtung benötigt noch Eigentümerabnahme; die aktuelle WoltLab-Live-Route und ein gespeichertes Referenz-Umsortieren bleiben offen.

### Lesende, gruppierte Systemprüfung hinzufügen

Das ACP hat jetzt eine Seite „Systemprüfung“ mit sieben lesenden Gruppen: PHP-Laufzeit, PHP-Erweiterungen, Datenbank, Verzeichnisse, Cache, Web/HTTPS und Dateistand. Jede Zeile trägt einen Wert, eine kurze Erklärung und einen Textstatus (Bereit, Hinweis, Aufmerksamkeit, Kritisch); der Gesamtstatus fasst die Zähler zusammen. Geprüft werden PHP 8.4+, Speicher, Uploadgrenzen, benötigte und optionale Erweiterungen, GD-Formate, Datenbankversion/Zeichensatz/Collation/Engine/Tabellen/Größe, Medien- und temporäre Verzeichnisse, Cache und OPcache, HTTPS und Sitzungscookies, Konfigurationsrechte, Kerndateien und die installierte 4images-Version. Die Seite ändert nichts, akzeptiert nur GET/HEAD, sendet `no-store` und behält den bestehenden geschützten PHP-Bericht als separaten Link. Die frühere Gruppe „Systemwerkzeuge“ heißt jetzt „System“ mit Unterteilungen für Betrieb (Wartung, Systemprüfung, PHP-Bericht), Sicherung, Vorlagen und Daten.

Prüfung: Das neue `--system-check-only`-Fixture bestand auf PHP 8.4.28, 8.5.13 und 8.6.0 und deckt alle sieben Gruppen, repräsentative Zeilen, no-store, aktive Navigation, POST-Abweisung ohne Diagnoseausgabe oder Änderung sowie Gast-/Mitgliederisolation ab. Das Dashboard-Fixture besteht weiterhin auf PHP 8.5.13. Chromium deckte 1440, 390 und 320 Pixel sowie die dunkle Darstellung ohne horizontalen Überlauf, doppelte IDs, unbenannte Links oder Seitenfehler ab. Nachweis: `.local/evidence/system-check-2026-12-08.log`, Screenshots und Manifest.

Upgrade-Wirkung: keine; Seite und beide Patch-Manifeste sind neue Dateien, Schema und Daten bleiben unverändert. Eigentümerabnahme und ein manueller Screenreader-Durchgang bleiben offen.

### 4cms-Marke einführen und Galerieseiten eine Metadaten-Schnittstelle geben

Die Suite liefert jetzt eine eigene Blendenmarke als SVG, ICO, Apple-Touch-Icon sowie 192/512-App-Icons, dazu eine 1200 × 630 große Vorschau und ein Web-App-Manifest. Das ACP nutzt die Marke und den lokalisierten Titel „4cms · Verwaltung“, sendet `noindex,nofollow` und verweist auf dieselben Icons. Der öffentliche Kopf zeigt die Marke mit dem konfigurierten Galerienamen statt einer fest eingebauten 4images-Bezeichnung.

Jede moderne Galerieseite gibt nun eine Beschreibung, eine kanonische Adresse sowie Open-Graph- und Twitter-Card-Daten aus. Seitenbeschreibung und Vorschaubild lassen sich unter Einstellungen → Allgemein bearbeiten. Pages können Suchtitel, Suchbeschreibung und Vorschaubild auf Englisch und Deutsch überschreiben. Kanonische Adressen entfernen `sessionid` und `l`; Vorschaubilder akzeptieren nur HTTP(S) oder galerie-relative Pfade ohne Verzeichniswechsel. Fünf Page-Spalten speichern die optionalen Überschreibungen.

Prüfung: Das frische `--pages-only`-Fixture bestand auf PHP 8.4.28, 8.5.13 und 8.6.0 und prüft jetzt gespeicherte Page-Metadaten, öffentliche OG-/Canonical-Ausgabe, die Einstellungen für Seitenbeschreibung und Vorschaubild sowie den SEO-Schalter. Chromium maß bei 1440, 390 und 320 Pixeln keinen horizontalen Überlauf und keine Seitenfehler; Startseite, ACP, Pages und Einstellungen wurden aufgenommen. Migration 004 wurde auf der bestehenden Entwicklungsdatenbank ausgeführt und ist idempotent; der Schema-Hash der Neuinstallation wurde aktualisiert. Nachweis: `.local/evidence/branding-meta-2026-12-08.log`, JSON, Screenshots und Manifest.

Upgrade-Wirkung: Bestehende Installationen führen nach einer Datenbanksicherung `dev/migrations/004-pages-meta.php` mit `--check` und `--apply` aus; Neuinstallationen enthalten die Spalten bereits. Medien und bestehende Page-Inhalte bleiben unverändert. Ein manueller Screenreader-Durchgang, die Windows-/IIS-Rewrite-Prüfung und die WoltLab-orientierte lesende Systemprüfung bleiben offen.

Die aktuelle Entwicklungsbasis und ihre Prüfnachweise stehen unten. Für ein öffentliches Paket sind die Vertriebsrechte zu klären, der Dateiumfang freizugeben und das Release zu prüfen.

### ACP-Übersicht als verlinktes Administrationsdashboard

Die Übersicht verbindet Betriebszahlen mit aktuellen Vorgängen und Systemdaten. Acht Schnellzugriff-Pillen führen zu Kategorien, Freigaben, Tags, Seiten, Boxen, Wartung, Einstellungen und Sicherung. Vier primäre KPI-Karten für Bilder, Freigaben, Kommentare und Benutzer tragen 30-Tage-Trends und 14-Tage-Sparklines; Kategorien, Tags und Seiten bleiben kompakte Kacheln. Ein 14-Tage-Diagramm für Uploads und Kommentare ergänzt Legende, zugänglichen SVG-Titel samt Beschreibung und Summen. Die Systemzustandskarte segmentiert Medien, Vorschauen, Datenbank und Cache, zeigt PHP-, Datenbank-, Speicher- und Upload-Werte und benennt nicht beschreibbare Verzeichnisse, statt nur „Aufmerksamkeit“ zu melden. Aktivitätskarten zeigen Medien- und Kommentarvorschauen, Mitgliedsinitialen, Freigabe-Badges und direkte ACP-Links; kompakte Anwesenheits-Chips verbinden relative Zeiten mit Rollen-Badges und geben keine IP-Adressen oder rohe Sitzungsadressen mehr aus; drei Ranglisten-Karten nutzen relative Balken, lokalisierte Zahlen und ein Badge für Werte außerhalb der Skala. ACP-Buttons teilen jetzt eine Geometrie (8 px Radius, Gewicht 600; kleine Buttons 12 px) und das 4images-Blau; die Marke lautet 4cms.

Prüfung: Das neue Dashboard-Fixture (`--dashboard-only`) bestand auf PHP 8.4.28, 8.5.13 und 8.6.0 und deckt KPI-Zähler, Rangfolge, Gäste-Zusammenfassung, verborgene Adressen und Mediengröße ab; Mitgliedsinitialen nutzen PCRE, weil mbstring optional ist. Das Pages-/Sprach-/SEO-Fixture bestand auf PHP 8.5.13 mit den neuen Dashboard-Markern. Chromium maß bei 1440, 390 und 320 Pixeln keinen horizontalen Überlauf und keine Konsolen- oder Datenbankfehler. Barrierefreiheit: Das Diagramm ist ein beschriebenes Bild, dessen Raster, Balken, Achse und Linie für Hilfstechnik ausgeblendet sind; KPI-Links lesen sich als Satz (etwa "Bilder 26 27 in den letzten 30 Tagen"); der Anwesenheitszähler ist dekorativ, weil der Absatz die Summe wiederholt; Erfolgs-, Warn- und Neutraltext nutzen Light-dark-Kontrasttokens (niedrigster Messwert 5,30:1 hell, 7,68:1 dunkel); Fokusringe sind 2 px breit; das Diagramm verankert seine Beschriftung am letzten Tag und vergrößert sie unter 620 px; die Speicherlegende wird unter 480 px einspaltig. Ein manueller Screenreader-Durchgang, die WoltLab-orientierte lesende Systemprüfung und kanonische Weiterleitungen für Page-Slugs bleiben offen. Nachweis: `.local/evidence/admin-dashboard-polish-2026-12-08.log`, Screenshots und Manifest.

Upgrade-Wirkung: keine; der Cache-Buster des ACP-Stylesheets ändert sich, Schema und Galeriedaten bleiben unberührt.

### Redaktionelle Verwaltung für Pages, Sprachen und Boxtitel vervollständigen

Die Pages-Liste unterstützt jetzt direktes Aktivieren/Deaktivieren sowie Löschen mit eigenem Bestätigungsschritt. Beide Aktionen nutzen den gespeicherten Änderungszeitpunkt als Compare-and-Set-Schutz, damit eine veraltete Liste keine zwischenzeitlich geänderte Seite überschreibt oder entfernt. Aktivieren verlangt weiterhin sichtbaren Text in beiden Sprachen; Löschen funktioniert auch ohne `ext-dom`. Jede Zeile behält Bearbeiten, öffentliche Vorschau und die neuen Status-/Löschaktionen.

Die Sprachenseite ist nicht mehr nur lesend. Administratoren wählen Englisch oder Deutsch als Standard für neue Besucher; die Wahl liegt in `language_dir`, wird gegen die ausgelieferten EN/DE-Pakete geprüft und leert den Cache. Beide Sprachen bleiben verfügbar, Spanisch bleibt unangeboten, und der Katalog zeigt Code, Verfügbarkeit und aktiven Standard.

Boxtitel haben jetzt getrennte englische und deutsche Namen. Die Boxtabelle erhält `box_name_en`/`box_name_de` mit idempotentem Upgrade und Rückfüllung aus dem bisherigen Einzelnamen; der ACP bearbeitet beide Namen und zeigt die aktive Sprache mit der anderen als Zweitzeile. Die Startseite wählt die aktive Sprache mit Rückfall, sodass Deutsch „Top-Bilder“, „Neue Bilder“ und „Kategorien“ zeigt, während die englische Seite ihre Namen behält. Das Screenreader-Label des Box-Statusschalters wurde korrigiert (es meldete den umgekehrten Zustand).

Prüfung: Das Pages-Fixture bestand auf PHP 8.4.28, 8.5.13 und 8.6.0 und deckt jetzt Umschalten, Reaktivieren und bestätigtes Löschen ab; das Boxen-Fixture bestand mit lokalisierter EN/DE-Ausgabe, Reihenfolge, Sichtbarkeit und Löschen; PHP-Lint und die Chromium-ACP-Prüfung in der laufenden App bestanden. Kanonische Weiterleitungen bei geänderten Page-Slugs, das WoltLab-artige separate ACP-Authentifizierungs-/Sicherheitsmodell, Firefox-/320-Pixel-Wiederholungen und Screenreader-/WCAG-Durchgänge bleiben offen.

### Galerie-Shell an die Navigationsrückmeldung des Eigentümers anpassen

Der Kopfbereich ist jetzt eine ausdrückliche Überlagerungsebene; offenes Suchfeld und Benutzermenü erscheinen über Sortier-, Ansichts- und Mediensteuerelementen statt dahinter. Das Öffnen eines Kopfbereichs schließt den anderen; Klick außerhalb oder Escape schließt beide. Die aktuelle Seite erhält `aria-current="page"` und einen gefüllten Navigationszustand; Hover und Fokus nutzen eine sichtbare Akzentlinie.

Der Darstellungsschalter wechselt vom Kopf in den Fuß als segmentierte System-/Hell-/Dunkel-Auswahl mit Symbolen und zugänglichen Namen. Die Sprachauswahl bleibt ausschließlich im Fuß; die doppelten Kopien im Kopf entfallen. Der geklammerte Fußtext „[Admin Control Panel]“ ist entfernt, die Verwaltung bleibt im Benutzermenü. Die „Registrierte Benutzer“-Einblendungen für Angemeldete entfallen aus den Inhaltsseiten, da das Benutzermenü bereits Profil, Merkliste, Moderation und Abmeldung führt. Die Einträge des Benutzermenüs erhalten einheitliche 18-px-Symbole; die Merken-Schaltfläche nutzt ein gefülltes 20-px-Lesezeichen, eine Akzentkontur und `aria-pressed` für den gespeicherten Zustand. „Nach oben“ im Fuß verwendet dieselbe kompakte Symbol-und-Text-Darstellung wie die Einstellungen.

Die doppelte Demo-Box „Slider (neueste Bilder)“ ist deaktiviert; die Startseite behält Spotlight und das Raster der neuesten Bilder. Schema, Rechte und Mediendaten wurden nicht geändert. Boxnamen bleiben pro Datensatz gespeichert; deshalb erscheinen die übrigen Standard-Boxüberschriften auf der deutschen Seite weiterhin englisch, bis Boxtitel mehrsprachig werden.

Prüfung: Das Neuinstallations-Fixture für Pages/Sprache/SEO bestand auf PHP 8.4.28, 8.5.13 und 8.6.0; PHP-Lint, Pages-Sanitizer und Routen-/Sprachtests bestanden; `node --check` akzeptierte die angepassten Browsertests. Ein fokussierter Playwright-Chromium-Lauf bei 1440 und 390 Pixeln bestätigte das Benutzermenü über den Seitensteuerelementen, keine Seitenfehler, keinen waagerechten Überlauf, Fuß-Einstellungen/Sprache/„Nach oben“ und einen funktionierenden Darstellungswechsel mit Rückkehr zu System. Die Chromium-Prüfung in der laufenden App umfasste deutsche Startseite, Rangliste und öffentliche Seite. Firefox- und 320-Pixel-Prüfungen bestanden für die Shell; Screenreader und vollständige Lighthouse-Wiederholung bleiben offen. Nachweise: `../.local/evidence/shell-navigation-footer-2026-12-08.log`, die Screenshots und `../.local/evidence/shell-seo-language-2026-12-08.manifest.txt`.

### Kategorienabnahme und Umfang der gemeinsamen Galerie-Shell festhalten

Der Eigentümer nahm die gerenderte Kategorienansicht und die angenommene ACP-Aktionshierarchie am 7. Dezember 2026 für Code-Revision `f4c61752c6df294559b174b2e140752e637154ea` ab. Der Umfang bleibt auf das freigegebene Paket begrenzt; Seitentitel und doppelter Navigationseintrag „Add categories“ wurden nicht geändert.

Am 7. Dezember bestätigte der Eigentümer die Architekturgrenzen; am 8. Dezember wählte er den Umsetzungsumfang: öffentliche Inhaltsrouten (Startseite, Kategorie/Album, Suche/Ergebnisse, Ranglisten, Detail, Merkliste und öffentliche Profile), zunächst ohne Login/Registrierung, Upload und E-Cards; Boxen nur in benannten Slots; Medienquellen (Spotlight/neu/Top/Zufall/ausgewählte Kategorien) und Darstellungen (Slideshow/Raster/Liste) in einem Controller, bei Erhalt der bisherigen Optionen. Die Shell nutzt ein responsives Layout/einen Drawer; globale User-Menüaktionen übernehmen Anmeldung/Profil/Merkliste/Abmeldung, optionale Boxen „Angemeldet als“ und Online-Liste bleiben reine Inhalte. Suchverhalten, Filter, Vorschläge und Optionen bleiben erhalten und werden nur in die Shell integriert. Erste In-App-Ereignisse sind Kommentare zu eigenen Medien und bestätigte Freigabe/Ablehnung eigener Uploads (keine Follows, Erwähnungen oder Reaktionen), mit Zähler, Kurzliste, Einzel-/Alle-gelesen-Aktionen, Einstellungen und paginierter Vollansicht. Slots/Controller, Mediensteuerelemente, Empfänger-/Leseregeln, Voreinstellungen, E-Mail-Zustellung und Aufbewahrung bleiben offen. Bei der Umsetzung Selbstbenachrichtigungen unterdrücken, Eigentümerschaft bei jeder Listen-/Lese-/Einstellungsanfrage prüfen und Ereignisse nur nach bestätigten Quellschreibvorgängen erzeugen. Produktcode, Schema, Einstellungen, Boxzeilen und Galerieinhalte wurden nicht geändert.

Prüfung/Nachweise: lesender Aufruf von ACP-Boxenverwaltung, Optik-Einstellungen und Galerie-Startseite; SQL-Inventar von sechs Boxdatensätzen und Einstellungen; WoltLab-User-Menü/Benachrichtigungsliste und Suchsteuerung in Community 6.2.9; CrozzTube Website Configuration; Quellprüfung von Box, Home, Header, Footer, Kommentar, Uploadprüfung und Suche. Der aktuelle WoltLab-ACP-Boxlistenaufruf verlangte erneute Anmeldung; Zugangsdaten wurden nicht eingegeben. Kategorienabnahme: `.local/evidence/category-gallery-owner-acceptance-2026-12-07.log`. Architekturprüfung samt SHA-256: `.local/evidence/home-architecture-owner-review-2026-12-07.log` und `.log.sha256`. Eigentümer-Auswahl und offene Punkte: `.local/evidence/shared-shell-owner-decisions-2026-12-08.log` und `.log.sha256`. Da kein Produktcode geändert wurde, liefen keine Tests erneut.

Auswirkung beim Update: keine. Vor der Umsetzung konkrete Slots/Controller und Mediensteuerelemente sowie Benachrichtigungsempfänger/Sichtbarkeit, Lesesemantik, Voreinstellungen, Aufbewahrung/Paginierung und die Abgrenzung zur bestehenden E-Mail-Zustellung festlegen. Der ausgewählte I-86-Ereignis- und Bedienumfang ist dokumentiert; diese Richtlinien sind noch die Voraussetzung des Implementierungspakets.

### WYSIWYG-Kandidaten für redaktionelle Seiten vergleichen (I-53)

Der vom Eigentümer ausgewählte Seitenumfang ist zweisprachig (Deutsch/Englisch) und umfasst Titel, eindeutigen Slug, Inhalt und Aktivstatus; vor der Aktivierung müssen beide Sprachen vorliegen. Aktive Seiten sind öffentlich, inaktive/fehlende Slugs geben keinen Inhalt preis und v1 hat keine Gruppen-ACL. Das minimale Seitensystem ist noch nicht umgesetzt.

Die lokalen Prototypen verglichen Lexxy 1.0.4 (MIT, nur Prototyp) mit Jodit 4.21.1 (MIT). Der Eigentümer wählte Jodits MIT-Core zur lokalen Pages-Integration, ohne Premiumfunktionen. Chromium 158 und Firefox 157 prüften Jodits lokalisierte Toolbars/Überschriftenmenüs, `Alt+F10`, `ArrowRight`, `Escape`, Touchformatierung, System/Hell/Dunkel, Ansichten bis 320 Pixel, Formularserialisierung und keine externen Requests. Native `required`-Prüfung akzeptiert Jodits optisch leeren Inhalt `<p><br></p>`; Produktcode muss sinnvolle Inhalte deshalb serverseitig validieren und einen dem Editor zugeordneten Fehler zurückgeben. Die README bewirbt einen kostenpflichtigen Premium-/Branding-Plan; die konkrete MIT-Lizenz nennt den Kauf nicht als Voraussetzung. Branding/Weitergabe bleiben Eigentümer-/Rechtsprüfung. Pages-Produktdateien/-schema oder Sanitizer sind nicht ergänzt. PHP-, Speichern/Wiederöffnen-, Screenreader- und vollständige WCAG-Prüfungen liefen nicht. Exakte Versionen, Prüfsummen, Screenshots, Referenzen und Grenzen stehen in `docs/SURFACES.de.md` und `.local/evidence/jodit-pages-prototype-evaluation-2026-12-08.log`.

Auswirkung beim Update: keine. Vor Veröffentlichung der Integration sind genaue Asset-/Hinweisprüfung, ein serverseitiger Allowlist-Renderer/Sanitizer sowie Sicherheits- und Barrierefreiheitsprüfungen nötig.

### Siteweite SEO-, Sprach-, Shell- und Pages-Sicherheitsentscheidungen festhalten (I-53/I-72/I-84/I-87/I-88)

Der Eigentümer wählte WoltLab-inspirierte Pfade für alle öffentlichen Routengruppen einschließlich Pages; bestehende `.php`-Routen bleiben kompatibel: benannte Routen für feste Ansichten, Typ+stabile ID+Slug für Datensätze, eindeutige direkte Root-Slugs für Pages sowie benannte Kontopfade. Gewünschte Servermatrix: Apache/LiteSpeed, Nginx, lighttpd und IIS. Eine autorisierte IIS-Testumgebung fehlt; IIS ist nicht validiert und darf derzeit nicht als unterstützt zugesagt werden. Genaue Controller-/Query-Zuordnung, kanonische Weiterleitung und Rewrite-Adapter müssen noch implementiert und getestet werden.

Das ausgewählte Sprachsystem zielt auf Englisch als Standard und ausschließlich sichtbare Sprachen Englisch/Deutsch. Beim Erstbesuch wird eine unterstützte Browsersprache erkannt; bewusste Mitgliederwahl wird im Konto, Gastwahl per Cookie gespeichert. Spanische Quelldateien bleiben unverändert. Dies ist noch nicht umgesetzt: Die aktuelle ACP-Sprachauswahl und der Anfrageparameter `l` können Spanisch weiterhin offenlegen. WoltLabs Hauptnavigation und Benutzerpanel dienen als strukturelle Referenz und werden eigenständig für 4cms/CrozzTube mit vorhandenen, berechtigungsgerechten Aktionen umgesetzt. Der Eigentümer wählte außerdem `ext-dom` als Pages-Voraussetzung nach WoltLabs öffentlicher WCF-Anforderung; 4cms erstellt eine eigene DOM-Allowlist und deaktiviert Pages mit verständlicher Meldung, wenn die Erweiterung fehlt. Die allgemeine PHP-8.4-Mindestversion ändert sich nicht. In diesem Entscheidungspaket wurden Produkt-Routen, Spracheinstellungen, Shell, Pages-Schema oder Datenbank nicht geändert. [Quell-/Referenznachweise](.local/evidence/seo-language-owner-direction-2026-12-08.log)

Prüfung/Nachweise: Quellprüfung bestätigte, dass die aktuelle `language_dir`-Einstellung Spanisch dynamisch entdeckt, Anfrageparameter `l` jede installierte `main.php` akzeptiert und in generierten URLs weitergereicht wird. Öffentliche Ansichten/Aktionen liegen in `index.php`, `categories.php`, `details.php`, `search.php`, `top.php`, `lightbox.php`, `member.php`, `login.php`, `register.php`, `logout.php`, `postcards.php` und `rss.php`; technische Endpunkte sind `captcha.php`, `download.php` und `thumbnail.php`. WoltLabs Live-Routen zeigen Routennamen, typisierte ID+Slug-Datensätze und direkte Pages-Slugs; Rewrite-/Sprachenhandbücher, WCF-Filterquellen und PHP-`dom`-Voraussetzung wurden geprüft. Die öffentlichen WoltLab-ACP-Routen für Pages/Sprachen verlangten weiterhin erneute Anmeldung. CrozzTube-Sprachen, Pages und SEO wurden nur lesend untersucht. Da kein Produktcode geändert wurde, liefen keine Tests erneut.

Auswirkung beim Update: keine für dieses Dokumentations-/Entscheidungspaket. Die Umsetzung muss die Neuinstallations-/Setup-Verträge für Mitglieder-Sprachwahl und Pages-Speicherung erweitern, alte `.php`-Routen erhalten, unterstützte Server testen und IIS bis zu einem echten Test ausdrücklich als ungeprüft führen.

### Kategorienablauf von ACP-Sortierung bis Galerie modernisieren

Die angenommene Kategorienansicht kennzeichnet aggregierte Kartenanzahlen jetzt nur dann, wenn sichtbare Unteralben beitragen; direkte Bildergebnisse bleiben auf das aktuelle Album begrenzt. Elternalben mit sichtbaren Unteralben zeigen einen neutralen Leerhinweis für direkte Bilder, während leere Blätter ihren Leerzustand behalten. Albumfremde Zufallsmedien werden nicht mehr automatisch in Albuminhalte eingefügt; die Zufallsbildfunktion bleibt in anderen Abläufen für eine spätere gezielte Box verfügbar. Der doppelte Startseiten-Kategorienwähler und das Footer-Kategorienverzeichnis entfallen; globaler Kategorienbaum im Kopf/Drawer und kontextuelle Unteralbenkarten bleiben, ebenso vollständige Pfadwähler in Suche, Merkliste und Wiederherstellungsabläufen. Abschnittssprünge erscheinen nur auf langen Listen. Im ACP entfallen direkte Auf-/Abwärtsaktionen in der Zeile; Sortieren am Griff und der explizite Zieldialog bleiben. Der bestehende Sortier-Endpunkt bleibt aus Kompatibilitätsgründen erhalten. Die Cache-Schlüsselversionen für Kategorien und Startseite wurden angehoben, damit alte gerenderte HTML-Ausgabe nicht weiterverwendet wird. Seitentitel der Kategorieverwaltung und der doppelte ACP-Navigationseintrag „Add categories“ waren nicht Teil dieser Freigabe und bleiben offen.

Grund: Die bisherige Oberfläche vermischte Unteralben-Gesamtzahlen mit direkten Bildergebnissen, wiederholte Hinweise trotz sichtbarer Zielkarten, bot überlappende Kategorienwege und konnte Zufallsbilder aus einem anderen Album einblenden. Der Kategorienablauf gehört zur größeren Architektur aus Boxen, Seiten, Menüs, Kopf- und Fußbereich; dieses Paket ändert nur die ausdrücklich angenommenen Kategorieansichten und ergänzt kein Schema und entfernt keine Zufallsbildfunktion.

Prüfung: Kategorie-Fixtures bestanden auf PHP 8.4.28, 8.5.13 und 8.6.0; fokussierte Galerieprüfungen bestanden in Chromium und Firefox bei 320/768/1440 Pixeln in System/Hell/Dunkel, als Gast/Administrator. Tastatur- und JavaScript-freie Wege wurden in beiden Engines geprüft, Touchbedienung in Chromium. ACP-Griffprüfungen bestanden in beiden Engines bei 320/1440; die Kategorienfilter-/Platzierungssuite bestand bei 320/1100. Lighthouse auf Kategorie 10 erzielte je 1,0 für Barrierefreiheit, Best Practices und SEO. Die breitere `gallery-navigation.mjs`-Suite scheitert noch an der vorherigen Homepage-Grid-Prüfung in Zeile 246, bevor ihre Kategorieprüfungen laufen. Die Demo-Zähler der Kategorien 3, 6, 8 und 10 sind auf den aufgezeichneten Ausgangsstand zurückgesetzt. Nachweise stehen im [Oberflächenregister](docs/SURFACES.de.md) und [Projektstatus](docs/PROJECT-STATUS.de.md), darunter fokussierte Browser-/PHP-Protokolle, Lighthouse-JSON und der Fehler der breiten Suite.

Auswirkung beim Update: keine Datenbankschema- oder Kategorie-Datenmigration. Bestehende Sortierwege und Zufallsbilder außerhalb der Kategorieseiten bleiben erhalten. Die geänderten Integrationspatches und Galerie-Assets gemeinsam ausrollen; geänderte Cache-Schlüssel liefern neue Ausgabe ohne manuelles Leeren des Caches. Der Eigentümer nahm das gerenderte Kategorieergebnis am 7. Dezember 2026 ab. Der unabhängige Fehler der breiten Homepage-Grid-Prüfung bleibt offen; Rechteprüfung und Freigabe zur Veröffentlichung stehen weiterhin aus.

### Kategorie-Ziehen an den sichtbaren Griff binden und Kategorien-UX neu prüfen

Der Hinweis im ACP-Kategoriebaum sagte „am Griff ziehen“, technisch war jedoch die ganze Zeile ziehbar. Das Ziehen am Namen/Link konnte damit trotz Hinweis einen Umzug starten. Jetzt startet nur noch der sichtbare Griff die native Ziehaktion; er steht vor den Kategorieangaben, das Zeilenmenü bleibt am rechten Rand. Kategorienamen bleiben auswählbar und Links bleiben Navigation. Der zugängliche Name des Griffs unterscheidet Ziehen vom Aktivieren zur Zielwahl. Zielpfad-, Positions- und Sichtbarkeitsvorschau bleiben erhalten; Kategorien und Schema wurden nicht geändert.

Die Prüfung folgt dem regulären ACP-Baumeinstieg über einen gespeicherten synthetischen Umzug bis zum öffentlichen Kategoriepfad. Die echte Demo-Kategorie wurde nicht verschoben. WoltLab-Core-6.3-Quelle und Live-Ansicht bestätigen einen Baum mit eigenem Ziehgriff, Titellink, direkter Aktivierung, Kontextmenü und einer Speicheraktion für Sortierung. Zeilenmenü-Verschieben und direkte Auf-/Abwärtsaktionen überlappen in 4cms weiterhin; die Gesamtabnahme ist offen.

Prüfungen: `dev/tests/category_filter.py`; `dev/installer_smoke.py --categories-only` auf PHP 8.4.28, 8.5.13 und 8.6.0; `dev/tests/category-handle-browser.cjs` in Chromium und Firefox bei 320/1440 (Ziehen am Namen macht nichts, Griff zeigt Vorschau, Tastaturmenü, Escape bricht ab, gespeicherte Reihenfolge unverändert); öffentliche Kategorieansicht in beiden Browsern für Gast/Administrator bei 320/1440. Upgrade-Folge: keine; geändert wurden ACP-Darstellung/Interaktion und ihre Regressionstests. [Nachweis](docs/SURFACES.de.md#acp-kategorien-mit-detail-editor--vollständige-funktionszeile) · `.local/evidence/category-move-handle-live.log`

### Kategorien zuerst; WoltLab-6.3-Referenzen für Boxen/Kopf/Fuß festhalten

Der Handoff folgt jetzt der Eigentümer-Reihenfolge ACP-Kategorien → öffentliche Galerie. Die Hinweise erweitern I-32/I-33/I-72/I-83 und ergänzen I-84/I-85: doppelte Spotlight-/Box-Slider zusammenführen, Konto-/Online-/Footer-Widgets als Boxen prüfen, öffentlichen Kopf/Fuß mit getrennten Menüs und geschützter Credits-Zeile neu ordnen und den Sprungstreifen je Box erst nach Bestätigung entfernen. In diesem Paket wurden weder Box-Schema noch öffentlicher Kopf/Fuß geändert. Der frühere ACP-Listenpilot gilt ausdrücklich nicht als abgenommener Suite-Standard. [Ideen](docs/IDEEN.md) · [WoltLab-Vergleich](docs/SURFACES.de.md)

### Öffentliche Kategorienavigation vor dem Redesign prüfen

Die lesende Kategorienprüfung hielt Probleme fest, die ein reiner Requesttest nicht zeigt: Kartenanzahlen umfassen Unteralben, während die Bildliste nur direkte Zuordnungen zählt; ein leeres übergeordnetes Album wiederholt den Hinweis auf Unteralben, die direkt darüber bereits sichtbar sind; ein leeres Blatt zeigt ein globales Zufallsbild aus einer anderen Kategorie. Die Kategorienseite verbindet außerdem Unteralbenavigation, globale Kategorienlinks, Pfadwähler und Abschnittssprünge. Welche Wege bleiben, soll gemeinsam mit dem Menü-/Box-/Seitenlayout entschieden werden, nicht in einem isolierten CSS-Pass. AnkerGames und der öffentliche WoltLab Plugin Store lieferten Katalogmuster; PortWatch Race hat in der sichtbaren Liste kein entsprechendes verschachteltes Album. Der WoltLab-ACP-Kategorienpfad erforderte bei der Wiederholung eine erneute Anmeldung; die frühere Live-Beobachtung mit einer Kategorie bleibt die Grenze.

Prüfung: `/categories.php` mit Kategorien 3, 6 und 8 auf der bestehenden PHP-8.5.13-Demo; System/Hell/Dunkel bei 1000×700 ohne horizontalen Überlauf; Live-Interaktionen mit AnkerGames-Filter und WoltLab-Plugin-Store-Kategorie. Die früheren Gast-/Admin-Sichtbarkeitsprüfungen und PHP-Fixtures auf 8.4/8.5/8.6 bleiben an `1fa8f31` gebunden. Keine Produktcode-, Schema-, ACP-/Datenbankeinstellungs-, Kategorie- oder Rechteänderung; der Browserdarstellungsschalter wurde vorübergehend durch Hell/Dunkel geschaltet und auf System zurückgesetzt. Keine Upgrade-Folge. Eigentümerabnahme und Gestaltungsentscheidungen in [SURFACES](docs/SURFACES.de.md) sind offen. Lokale Aufnahmen: `.local/evidence/category-gallery-redesign-discovery-2026-12-07.log`.


### Routineentscheidungen selbst treffen und die Abnahme bündeln

Die Projektregeln geben Agenten vor, Routineentscheidungen im freigegebenen Umfang selbst zu treffen, machbare Prüfungen abzuschließen und ausstehende Abnahmepunkte samt Nachweisen gemeinsam vorzulegen. Die Übergabe wendet die Regel auf den nächsten gemeinsamen Durchgang an. [Projektregeln](AGENTS.de.md#arbeitspakete-beginnen-wieder-aufnehmen-und-abschließen)

### ACP-Listen vereinheitlichen und Boxen direkt schalten

Boxenverwaltung, Wartung und Tag-Katalog teilen jetzt einen Listenaufbau: Seiteneinstieg, Panel-Kopf mit Anzahl und Hauptaktion, Datentabelle mit Überschriften in Gemischtschreibung, Statusschalter in der Zeile, benannte Icon-Aktionen und ein bewusster Leerzustand. Unter 760 Pixeln wird jede Tabelle zu beschrifteten Karten, sodass 320-Pixel-Ansichten ohne waagerechtes Scrollen auskommen. Die Boxen nutzen das Muster für direktes Aktivieren und eine kompakte Zeile aus Name, Inhalt, Position und Status; die Wartung gruppiert ihre Aufträge in Panels und sendet nun bei jeder Aktion ein CSRF-Token mit; Tags verwenden dasselbe Panel und dieselbe Tabelle. Die gemeinsamen Stile liegen in `fourcms-admin.css`; Seitenstile ergänzen nur fachliche Breiten und Farben. WoltLab-Boxenraster und die Aktionsliste „Anzeigen aktualisieren“ dienten als Referenz, CrozzTube für die Trennung von Werkzeugleiste und Inhalt. Geprüft in Chromium und Firefox bei 320, 768 und 1440 Pixeln, mit der Boxen-Harness auf PHP 8.4.28, 8.5.13 und 8.6.0 sowie Wartungs- und Tag-Fixture auf PHP 8.5.13. Weitere Listen folgen in späteren Stufen. [Prüfung](docs/SURFACES.de.md#startseiten-boxen--i-33)

### Referenzvergleich mit dem WoltLab-ACP vervollständigen

Der angemeldete WoltLab-ACP wurde am 7. Dezember 2026 vollständig lesend verglichen: Medien, Tags mit Editor, Benutzer, Kategorien, Einstellungen, Templates und Templategruppen, Dashboard, Systemüberprüfung, Mailformular und Statistiken. Der Vergleich bestätigt das Tag-Modell aus Haupttag und Synonymen und die Listenmuster. Er zeigt zugleich die bewussten Ergänzungen von 4cms: Feldsuche über alle Einstellungen, Zielpfad-Vorschau beim Verschieben, Empfängerauswahl und Vorschau vor dem Versand sowie Inhaltskennzahlen, Speicherbelegung und Online-Liste im Dashboard.

In dieser QA-Instanz fehlen Kommentarmoderation, Sicherungsansicht und Galerie-Modul; die Systemüberprüfung prüft nur die Umgebung. Der Installer-Vergleich setzt eine Neuinstallation voraus und bleibt offen. Am Produktcode ändert sich nichts. [Prüfung](docs/SURFACES.de.md#live-referenz-woltlab-acp--7-dezember-2026) · `50157b2`

### ACP-Plugin-Liste prüfen

Die Liste entsteht aus den Dateien unter `admin/plugins` und zeigt den Titel aus der Dateikopfzeile oder ersatzweise den Dateinamen. Ein eigener Test bestätigt die vier mitgelieferten Einträge, das Ignorieren unsicherer Dateinamen und symbolischer Links sowie den Zugriff nur mit ACP-Sitzung. Die temporären Prüfdateien werden entfernt. Am Produktverhalten ändert sich nichts. [Prüfung](docs/SURFACES.de.md#acp-templates-und-plugins--vollständige-funktionszeile)

### Kontaktformular im Testharness prüfen

Die vorhandene Installer-Prüfung führt jetzt zwei synthetische Mitglieder über den regulären Profileinstieg durch das Kontaktformular. Geprüft werden die Rechte von Gast, gesperrtem Konto, Mitglied und Administrator, die exakte Meldung bei leeren Feldern ohne Versand, die Abweisung eingeschleuster Kopfzeilen im Betreff, die Erfolgsmeldung mit Rückkehr zum Empfängerprofil, genau eine im lokalen Testpostfach aufgefangene Mail mit Empfänger und Inhalt sowie ein unbekannter und ein gesperrter Empfänger (`user_showemail=0`), die mit der exakten Meldung abgelehnt werden und keine Mail erhalten. Der frühere Fehlschlag lag im Test, der das Profil nach dem Sperren erneut öffnete, statt das bereits geholte Formular-Token zu verwenden. Testkonten und Mails werden im `finally` entfernt; die Demo bleibt ohne Mailtransport beim getrennt dokumentierten Fehlerpfad. Bestanden auf PHP 8.4.28, 8.5.13 und 8.6.0. Im Browser bestanden Chromium und Firefox bei 390 px in Deutsch und Dunkel sowie 1440 px in Englisch, Hell und Dunkel die Beschriftungen, die Tabulatorreihenfolge, die native Prüfung, die Meldung mit erhaltenem Entwurf und das Layout ohne Überlauf. [Prüfung](docs/SURFACES.de.md#kontaktformular-und-mitglieder-mail--funktionszeile)

### Ideen und Nachweise über Arbeitspakete hinweg verfolgen

Die Projektregeln verlangen jetzt einen Abgleich von Ideen und Architektur beim Beginn oder bei der Wiederaufnahme eines Arbeitspakets. Vor dem Abschluss halten sie Ergebnis, Prüfstand, Übergabe und Aufräumen fest. So bleiben erledigte und offene Teile über OpenCode-Sitzungen hinweg sichtbar. Für Produktlaufzeit und Updates ergeben sich daraus keine Änderungen. [Projektregeln](AGENTS.de.md#arbeitspakete-beginnen-wieder-aufnehmen-und-abschließen)

### Stichwort-Chips direkt entfernen und bestätigen

Jeder Stichwort-Chip trägt jetzt ein sichtbares × mit zugänglichem Namen neben der bisherigen Aktion zum Bearbeiten. Das Entfernen löscht nur diesen Begriff, behält die übrige Reihenfolge und aktualisiert den übermittelten Wert. Beim Bearbeiten bleibt der Chip sichtbar und markiert, sodass das Feld keinen Eintrag mehr zu verlieren scheint. Übernommene, geänderte, entfernte und doppelte Begriffe meldet eine kurze Snackbar mit Schließen-Aktion, Pause bei Hover oder Fokus, Escape und Rücksicht auf reduzierte Bewegung; Doppelte nennen den Tag. Die Snackbar ist ein eigenes gemeinsames Asset (`fourcms-snackbar.js`/`.css`), geladen vom Galerie-Kopf und jeder ACP-Seite. Das Kopieren der Feed-Adresse, das Kopieren eines Album-Links in der Kategorienliste und die Abschlussmeldung des Suchindex nutzen sie jetzt; die bisherigen Statusflächen bleiben als Rückfall. Der Fortschrittsbalken des Suchindex behält sein eigenes Element. Die Vorschlagsliste bietet jetzt Wörter aus Bildtitel, ausgewählter Kategorie, Beschreibung und vorhandenen Tags statt ganzer Tag-Titel, auch aus der Mitte eines vorhandenen Tag-Namens; eine eingetippte Wortgruppe mit Leerzeichen vervollständigt weiterhin vorhandene Tag-Namen. Chromium und Firefox bestanden bei 320, 918 und 1440 Pixeln in Deutsch, Englisch und Spanisch für Bild-Editor, Stapelanlage, Freischaltung, Galerie-Upload und eigene Medien; das kommaseparierte Textfeld funktioniert weiterhin. [Prüfung](docs/PROJECT-STATUS.de.md#stichwort-chips-rückmeldung)

### Sichtbare Tag-Vorschläge auch bei Gedränge erhalten

Vorschläge für ein Wort laufen jetzt in zwei unabhängigen Gruppen: Namen, die mit der Eingabe beginnen, und Treffer innerhalb eines Namens. Sichtbarkeit, Ausschlüsse und die feste Sortierung greifen vor dem Limit jeder Gruppe, damit verborgene oder schlechter gereihte Kandidaten sichtbare nicht verdrängen; Synonyme zählen über ihren Haupttag nur einmal. Drei Präfix- und zwei Innentreffer füllen die sichtbaren fünf; die Worttabelle bleibt Entwurf und wird nicht verwendet. [Prüfung](docs/PROJECT-STATUS.de.md#tag-vorschläge-bei-gedränge)

### Kategorie-Ziehen eindeutig machen

Die Kategoriezeile ist jetzt die einzige Ziehquelle, Links starten keinen eigenen Ziehvorgang, und die Textauswahl im Baum ist beim Sortieren ausgeschaltet. Ein sichtbarer Hinweis nennt Griff und Zeilenmenü; der Dialog zeigt die Zahl der mitziehenden Unterkategorien. Die Serverprüfung bewegte nur die gewählte Kategorie samt Zweig; Chromium und Firefox bestätigten die Auswahl und die leere Textauswahl. [Prüfung](docs/SURFACES.de.md#acp-kategorien-mit-detail-editor--vollständige-funktionszeile)

### Startseiten-Boxen im ACP verwalten

Einstellungen → Boxen ersetzt die einzelne Box aus „Optik“. Die Seite listet Boxen mit Name, ID, Inhaltstyp, Position 1–5, Reihenfolge und direktem Aktivierungsschalter; Anlegen und Bearbeiten bieten Kategorien-Mehrfachauswahl, Bildzahl und Deaktivieren, die Liste erlaubt Löschen mit Bestätigung. Die Galerie sortiert aktive Boxen zwischen den Abschnitten ein; leere und deaktivierte Boxen entfallen samt Sprungziel und Trenner. Details aus einer Box führen zurück. Eine bisherige Einzelbox wird einmalig übernommen. Am Modell orientiert sich der Ablauf am WoltLab-Core (`Box.class.php`, `BoxAddForm`), vereinfacht auf eine Tabelle mit festen Controllern. „Standardboxen anlegen“ ergänzt Slider, Top-Bilder, Zufallsbild, neue Bilder, Kategorien und Konto; frische Installationen aktivieren Top-Bilder, neue Bilder und Kategorien und lassen Slider, Zufall und Konto deaktiviert. Fußzeilenlinks bleiben dem Menü-System vorbehalten. Geprüft in der Demo, in Chromium/Firefox und mit der Harness-Fixture `--box-only` auf PHP 8.4.28, 8.5.13 und 8.6.0. [Prüfung](docs/SURFACES.de.md#startseiten-boxen--i-33)

### Einstellungen ohne Browserdialog verlassen

Die Einstellungsseiten blockieren den Wechsel nicht mehr mit einem `beforeunload`-Dialog; der sichtbare Hinweis auf ungespeicherte Änderungen bleibt. Chromium und Firefox wechselten nach einer Änderung ohne Dialog. [Prüfung](docs/PROJECT-STATUS.de.md#einstellungen-ohne-sackgasse)

### Startseite im ACP konfigurieren

„Optik“ enthält nur noch den Startseiten-Slider und die Paginierung; die Reihenfolge der Startseitenbereiche liegt bei den Boxen, die früheren Positionsfelder sind entfernt. Die Pagination wanderte aus der eigenen Sektion „Seitennavigation“ nach „Optik“, alte Links leiten um. Speichern räumt den Seitencache. Geprüft in der Demo und in Chromium/Firefox. [Prüfung](docs/SURFACES.de.md#startseite-im-acp-konfigurieren--i-59)

### Wartung aus dem ACP-Menü erreichen

Die Wartungsseite war bisher nur über ihre Adresse erreichbar; im ACP-Menü fehlte der Eintrag. Er steht jetzt in der Gruppe „Systemwerkzeuge“ mit den Beschriftungen „Wartung“, „Maintenance“ und „Mantenimiento“ und führt auf die bestehende Seite mit „Jetzt ausführen“, Aktivierung und Token. Am Ablauf der Aufträge ändert sich nichts. Geprüft wurden die Syntax unter PHP 8.4.28, 8.5.13 und 8.6.0, der reguläre Einstieg in der Demo in allen drei Sprachen und der Menütest. Der Patch-Manifest erkennt den bisherigen Stand als Vorversion. [Prüfung](docs/SURFACES.de.md#weitere-aktionen--einzelaktionsmatrix)

### Wartungsaufträge planen

Eine Wartungsseite im ACP listet die geplanten Aufträge mit Zustand, letzter und nächster Ausführung, Intervall und letztem Ergebnis. „Jetzt ausführen“, Aktivieren/Deaktivieren und ein token-geschützter `cron.php`-Aufruf oder die Kommandozeile führen sie ohne Dauerprozess aus; eine Datenbanksperre verhindert Doppelläufe. Mitgeliefert sind Kommentarzähler, ein fortsetzbarer Suchindex-Neuaufbau und Cache-Leeren. Die Aufträge sind gruppiert, „Alle fälligen ausführen“ startet alles Ausstehende. Der Token liegt in den Einstellungen und lässt sich neu erzeugen. Frische Installationen legen die Auftragstabelle beim ersten Zugriff an, eine Migration ist nicht nötig. [Prüfung](docs/PROJECT-STATUS.de.md#wartungsaufträge)

### Galerie-Vorschaubilder erst bei Bedarf laden

Vorschaubilder nutzen jetzt natives Lazy Loading: die ersten Bilder bleiben sofort, das erste zusätzlich mit hoher Ladepriorität, alle weiteren werden verzögert geladen und asynchron dekodiert. Breite und Höhe stammen weiterhin aus dem Vorschaubild, reservierter Platz verhindert Sprünge. Es ist kein JavaScript nötig, ältere Browser fallen auf das bisherige Verhalten zurück. Die Änderung sitzt im gemeinsamen Vorschaubild-Helfer, damit Alben, Suche, Lightbox, Startseite und Kategorien gleich reagieren. [Prüfung](docs/PROJECT-STATUS.de.md#lazy-vorschaubilder)

### Galerie-Feeds mit stabiler Kanalidentität

Galerie-, Album- und Kommentarfeed leiten das Kanaldatum jetzt vom neuesten Eintrag ab statt von der Anfragezeit. Wiederholtes Abrufen sieht damit nicht mehr wie neuer Inhalt aus. Ein leerer Feed lässt das Datum weg. Jeder Kanal nennt seine Sprache und einen `atom:link` mit `rel="self"`, sodass Lesegeräte Feed und Adresse einordnen können. Bestehende Feed-Adressen, Eintragszahlen, Rechtefilter, Vorschauen und `private, no-store` bleiben unverändert. Eine Migration ist nicht nötig. [Prüfung](docs/PROJECT-STATUS.de.md#stabile-rss-kanaldaten)

### Zusammengeführte Stichwörter ohne leere Einträge speichern

Beim Bestätigen eines Tag-Synonyms wird das Stichwortfeld jetzt aus den behaltenen Einträgen und ihren Trennzeichen neu aufgebaut. Bisher blieb nach dem Entfernen des Duplikats sein Trennzeichen stehen, sodass eine Zusammenführung `Haupttag,` oder `Haupttag,,Weiterer` speichern konnte. Die übrigen Stichwörter behalten ihre Reihenfolge, Doppelzuordnungen bleiben zusammengeführt und der Stichwort-Suchindex wird neu aufgebaut. Eine Migration ist nicht nötig; vorhandene Einträge bleiben bis zur nächsten Bearbeitung unverändert. Die Tag-Prüfung deckt ein veröffentlichtes Bild mit dem Synonym hinter einem weiteren Tag, das ausstehende Bild, die Reihenfolge und den Index ab und bestand auf PHP 8.4.28, 8.5.13 und 8.6.0. Die bestehende Demo bestätigte das gespeicherte Ergebnis. [Prüfung](docs/PROJECT-STATUS.de.md#tag-synonyme-und-zusammenführung)

### Tag-Synonyme finden und Zusammenführungen bestätigen

Im Tag-Editor lassen sich alternative Namen einem Haupttag zuordnen. Tag-Vorschläge und die Suche nach einem vollständigen Synonym führen zum Haupttag. Am Bild und im Ergebnisfilter steht der Hauptname. Hat der alternative Name bereits eigene Zuordnungen, zeigt die Vorschau die Anzahl der betroffenen Bilder in Mediathek und Freigabe. Erst die Bestätigung überträgt die Zuordnungen auf den Haupttag und entfernt Doppelzuordnungen. Der bisherige Tag-Link bleibt gültig. Eine verbrauchte Bestätigung oder geänderte Zuordnungen erfordern eine neue Vorschau. Bestehende Installationen führen die aktualisierte [Tag-Migration](docs/UPDATING.de.md#zentrale-medien-tags) erneut aus. Geprüft auf PHP 8.4.28, 8.5.13 und 8.6.0. Unter PHP 8.5.13 wurden eine aktuelle Sicherung und ein Testarchiv im Format vor der Synonym-Erweiterung wiederhergestellt. [Prüfung](docs/PROJECT-STATUS.de.md#tag-synonyme-und-zusammenführung)

### RSS-Abos beschriften und Feed-Adressen kopieren

Galerie, Album und Bilddetail zeigen, welche Aktualisierungen der jeweilige RSS-Link liefert. Die Kopieraktion legt dieselbe Feed-Adresse in die Zwischenablage und bestätigt das kurz per Snackbar. Wenn die Zwischenablage nicht verfügbar ist, lässt sich die Adresse manuell kopieren. Der Feed-Link funktioniert auch ohne JavaScript. Feed-Adressen und automatische Erkennung bleiben erhalten. Eine Migration ist nicht nötig. [Prüfung](docs/PROJECT-STATUS.de.md#rss-links-zum-abonnieren)

### Lesbare Prüffrage für Gastkommentare einsetzen

Bei aktiver Kommentarprüfung beantworten Gäste in der modernen Galerie eine einfache Additionsfrage per Tastatur. Die Vorschau braucht keine Antwort. Eine falsche Antwort oder eine abgelaufene Frage führt zu einer neuen Frage bei erhaltenem Entwurf. Die Frage ist sitzungsgebunden, einmalig und zehn Minuten gültig. Die bestehenden Schreibrechte und die Begrenzung aufeinanderfolgender Kommentare gelten weiter. Eine Migration ist nicht nötig. [Prüfung](docs/PROJECT-STATUS.de.md#prüffrage-für-gastkommentare)

### Leere Kommentarvorschau im integrierten Browser korrigieren

Der formatierte Entwurf erscheint direkt in der Galerie und übernimmt deren Hell- und Dunkelfarben. Die Vorschau zeigt Grundformatierungen und Weblinks und lässt externe Medien und HTML-Attribute aus dem Entwurf weg. Eine Migration ist nicht nötig. [Prüfung](docs/PROJECT-STATUS.de.md#kommentar-editor-in-der-galerie)

### Galerie-Kommentare schreiben und als Vorschau ansehen

„Kommentar schreiben“ öffnet auf der Bilddetailseite einen kompakten Editor. Fett und Kursiv formatieren die Markierung direkt. Link übernimmt markierte Wörter als Linktext. Unter „Mehr“ stehen die übrigen BBCode-Werkzeuge. Die Vorschau erhält den Entwurf und verwendet denselben Textformatter wie der veröffentlichte Kommentar in einem isolierten Rahmen. Die Vorschau funktioniert auch ohne JavaScript. Eine Datenbankmigration ist nicht nötig. [Prüfung](docs/PROJECT-STATUS.de.md#kommentar-editor-in-der-galerie)

### Sichtbarkeit und IPTC-Status in der Bildfreigabe anzeigen

Das ACP zeigt je Bild, wer es nach der Freigabe sehen kann. Dafür gelten die geerbte Sichtbarkeit des Albums und das Bildrecht des Zielalbums. Der IPTC-Status dient nur zur Anzeige und unterscheidet einen vorhandenen Vorschlag, eine weiterhin passende Bestätigung, geänderte Dateiangaben und nicht prüfbare Quellen. Die Angaben sind direkt an der Entscheidung sichtbar und als zugängliche Beschreibung mit ihr verknüpft. Dieses Update braucht keine weitere Migration. [Live-Prüfung](docs/PROJECT-STATUS.de.md#sichtbarkeit-bei-der-bildfreigabe)

### Bildnachweise nach Bestätigung veröffentlichen

Bei lokalen JPEGs kann 4cms Urheber, Namensnennung, Quelle und Copyright aus IPTC vorschlagen. Der Upload-Beleg in der Galerie zeigt den Vorschlag dem hochladenden Konto und bietet eine eigene Bestätigung. Das ACP-Stapelergebnis verlinkt den Bildeditor, in dem die Administration den Nachweis bestätigen oder ausblenden kann. Der moderne und der klassische Serverimport bieten eine Auswahl je Bild. Nach Bestätigung erscheint eine kompakte Zeile unter dem Bild. Technische EXIF-Daten bleiben aufklappbar. Ungeprüfte IPTC-Werte werden öffentlich nicht mehr angezeigt. Die Originaldateien bleiben bytegleich. Die Neuinstallation bringt das Schema mit. Bestehende Installationen verwenden Migration 003. [Prüfung](docs/PROJECT-STATUS.de.md#bestätigte-bildnachweise) · [Update-Anleitung](docs/UPDATING.de.md#bildnachweise-aktivieren)

### Vorschau-Status und fehlende Vorschaubilder beim Serverimport

Der ACP-Prüfbericht zeigt je importierbarer Datei, ob eine Vorschau vorhanden ist, fehlt oder nicht automatisch erzeugt werden kann. „Fehlende Vorschaubilder erzeugen“ ist vorausgewählt und verwendet Größe, Qualität und Anpassung aus den Galerie-Einstellungen. Beim Ausschalten übernimmt der Import weiterhin passende vorhandene Vorschauen. Die Bytes der Originaldateien bleiben erhalten. Der klassische Import bietet weiterhin IPTC- und Zusatzfelder. Die Importaktion verkleinert und beschriftet keine Originale. Es ist keine Datenbankmigration nötig. [Prüfung](docs/PROJECT-STATUS.de.md#vorschaubilder-beim-serverimport)

### Vorschaubilder gezielt verkleinern und Originale separat ersetzen

Der Auto-Image-Resizer startet bei Vorschaubildern mit den Galerie-Vorgaben für Maße und Qualität. Die Prüfung zeigt ohne Dateischreibzugriff die aktuellen und geplanten Maße. Erst danach lassen sich einzelne Vorschauen zum Verkleinern auswählen. Das Ersetzen der Bilddatei für Galerieansicht und Download hat einen eigenen Wartungseinstieg und erfordert vor jedem Austausch eine private Wiederherstellungskopie. Prüfung, Schreibaktion und Ergebnisbeleg greifen jeweils nur für den gewählten Dateityp. Es ist keine Datenbankmigration nötig. [Prüfung](docs/PROJECT-STATUS.de.md#vorschaubilder-und-originale-getrennt-verkleinern)

### Kleinere WebP-Vorschauen in der Galerie

Die Raster der Startseite, Alben und Suchtreffer können lokale JPEG- und PNG-Vorschaubilder als WebP anzeigen. Die Auslieferung prüft die aktuellen Album- und Bildrechte. Die vorhandene Vorschau bleibt für Browser und Server ohne WebP sowie für ungeeignete Dateien verfügbar. ACP-Stapel und Galerie-Upload erzeugen automatische Vorschauen mit derselben Verarbeitung für Größe, Anpassung und Qualität. Originaldateien und manuell gewählte Vorschauen bleiben erhalten. Es ist weder eine Datenbankmigration noch eine Stapelkonvertierung nötig. [Prüfung](docs/PROJECT-STATUS.de.md#webp-vorschauen-in-der-galerie)

### Fehlende Vorschaubilder mit Galerie-Standards reparieren

Der Auto-Thumbnailer zeigt auswählbare Bilder zuerst und nennt für übersprungene Dateien den Grund. Die Zähler beziehen sich auf die angezeigten Zeilen. Ein Hinweis macht einen begrenzten Bericht erkennbar. Ausgewählte Vorschauen lassen sich mit denselben wirksamen Vorgaben für Größe, Qualität und Größenanpassung wie beim Galerie-Upload erzeugen. Abweichende Einstellungen stehen eingeklappt bereit. Geänderte Galerie-Standards erfordern vor dem Schreiben eine erneute Prüfung. Das Update ersetzt die betroffenen Galerie- und ACP-Dateien. Eine Datenbankmigration ist dafür nicht nötig. [Prüfnachweise](docs/PROJECT-STATUS.de.md#fehlende-vorschaubilder-reparieren)

### Einzel-ZIPs von der Bilddetailseite entfernen

Die Bilddetailseite bietet den direkten Dateidownload. Das Einzel-ZIP-Menü und die Erzeugung solcher Archive entfallen. Alte Links zeigen bei sichtbaren Medien und vorhandenem Downloadrecht einen Hinweis mit Rückweg zum Bild. Bereits als ZIP gespeicherte Dateien werden weiterhin im Originalformat ausgeliefert. Der ZIP-Download der Merkliste bleibt verfügbar. Das Update ersetzt Galeriedateien und die Downloadroute. Eine Datenbankmigration ist dafür nicht nötig. [Prüfnachweise](docs/PROJECT-STATUS.de.md#einzel-zip-downloads-entfernt)

### Bilder merken und den ZIP-Umfang erkennen

Die deutsche Galerie bietet „Merken“ am Bild an und verwendet „Merkliste“ im Menü, in der Sammlung und in Rückmeldungen. Jede Karte hat eine kompakte Entfernen-Aktion an einer festen Position, die auch mit der Tastatur erreichbar ist. Die ZIP-Schaltfläche zählt die lesbaren lokalen Dateien innerhalb des aktuellen Größenlimits in der gesamten Liste. Anzeige und Archiv verwenden dieselbe Auswahl nach Rechten und verfügbaren Dateien. Externe Dateien sind separat gekennzeichnet und werden beim Download geprüft. Das Update ersetzt Galerierouten, Vorlagen und Galeriedateien. Für bestehende Merklisten ist keine Datenbankmigration nötig. [Prüfnachweise](docs/PROJECT-STATUS.de.md#merkliste-und-zip-anzahl)

### Bilder direkt am Titel bewerten

Die Bilddetailseite zeigt die fünf Sterne gemeinsam mit Durchschnitt und Stimmenzahl im Titelbereich. Die Sterne zeigen die gewählte Punktzahl. Erst die separate Schaltfläche „Bewerten“ sendet die Stimme ab. Das Ergebnis erscheint an derselben Stelle. Auswahl und Absenden funktionieren per Tastatur und ohne JavaScript. Wer kein Stimmrecht hat, sieht weiterhin den öffentlichen Durchschnitt und die Stimmenzahl. Das Update ersetzt Detailvorlage, Bewertungsformular und Galerie-Stylesheet. Eine Datenbankmigration ist dafür nicht nötig. [Prüfnachweise](docs/PROJECT-STATUS.de.md#bildbewertung-am-titel)

### Album und Tag direkt an den Suchtreffern entfernen

Aktive Album- und Tag-Filter haben je eine eigene Aktion unter der Trefferzahl. Die Aktionen stehen auch bei null Treffern bereit. Beim Entfernen bleiben die übrigen Kriterien, Sortierung, Ansicht und Seitengröße erhalten. Die Treffer öffnen wieder auf Seite eins. Entfällt das letzte Suchkriterium, öffnet sich das Suchformular mit Fokus im Eingabefeld. Die Aktionen funktionieren auch ohne JavaScript. Das Update ersetzt Galeriedateien und die Suchroute. Eine Datenbankmigration ist dafür nicht nötig. [Projektstatus](docs/PROJECT-STATUS.de.md)

### Direkte Bildvorschläge in der Galerie-Kopfzeile anzeigen

Die Galeriesuche öffnet sich direkt an der Kopfzeile. Wer den Anfang eines Titels eingibt, sieht bis zu fünf direkte Links mit Album und, falls vorhanden, lokaler Vorschau. Die bisherigen Albumvorschläge und die erweiterte Suche sind verfügbar. Enter im Suchfeld öffnet die vollständige Trefferliste. Pfeiltasten wechseln zwischen Vorschlägen. Escape schließt das Feld und setzt den Fokus zurück auf die Lupe. Inaktive Medien und Bilder aus Alben ohne Zugriffsrecht erscheinen nicht in den Vorschlägen. Das Update ersetzt Galeriedateien und die Suchroute. Eine Datenbankmigration ist dafür nicht nötig. [Projektstatus](docs/PROJECT-STATUS.de.md)

### Suchindex-Fortschritt ohne Seitenwechsel anzeigen

Das ACP aktualisiert nach jedem bestätigten Stapel die Statuskarte und den Indexbestand. Ist der Zähler außerhalb des sichtbaren Bereichs, zeigt eine einzelne Snackbar den aktuellen Stand. „Zum Fortschritt“ führt auch per Tastatur zum Zähler. Beim Anhalten bleiben abgeschlossene Stapel erhalten. Fehlt eine Antwort, liest das ACP vor einer manuellen Fortsetzung den gespeicherten Stand. Die Abschlussmeldung erscheint weiterhin einmalig und das Ergebnis bleibt auf der Karte. In der bestehenden Demo wurden Scrollen, Pause, Wiederaufnahme und Neuladen nach Abschluss geprüft. Das Update ersetzt ACP-Dateien und braucht keine Datenbankmigration. [Projektstatus](docs/PROJECT-STATUS.de.md)

### Suchindex-Neuaufbau einmalig bestätigen

Nach dem letzten erfolgreichen Stapel erscheint kurz eine Snackbar mit der Zahl der verarbeiteten Bilder. Beim Neuladen oder erneuten Öffnen bleibt das Ergebnis auf der Statuskarte sichtbar. Manuelle und automatische Läufe wurden in der Live-Demo geprüft. Suchindex und Kategorieverwaltung verwenden dieselbe Snackbar-Gestaltung. Die Aktualisierung installiert das gemeinsame Stylesheet und benötigt keine Datenbankmigration. [Projektstatus](docs/PROJECT-STATUS.de.md)

### Galerielink direkt an der Kategorie kopieren

Im ACP-Kategoriemenü gibt es „Galerielink kopieren“. Die kopierte Adresse behält Kategorie und Sprache. Sitzungsparameter werden entfernt. Nach erfolgreichem Kopieren erscheint ein kurzer Statushinweis, und der Tastaturfokus bleibt auf der Aktion. Ist der Zugriff auf die Zwischenablage nicht verfügbar, bietet das Menü die bereinigte Adresse zum manuellen Kopieren an. In der Live-Demo mit Tastatur und Maus geprüft. Die Aktualisierung ersetzt die Kategoriedateien und benötigt keine Datenbankmigration. [Projektstatus](docs/PROJECT-STATUS.de.md)

### Umsortieren und Verschieben an der Kategoriezeile bestätigen

Nach beiden Speichervorgängen erhält die betroffene Zeile den Fokus. Darunter stehen eine kompakte Bestätigung, der gespeicherte Pfad und ein Galerielink. Beim Umsortieren erscheint zusätzlich die aktuelle Position. Nach der Anzeige verschwindet die Beleg-ID aus der Adresse. Neuladen und bereits verwendete Beleg-Links führen ohne zusätzliche Meldung zum Baum und behalten den Zeilenanker, sofern die Kategorie noch vorhanden ist. Die Live-Demo hat beide Speichervorgänge und das Neuladen bestätigt. Die Aktualisierung ersetzt die Kategoriedateien und benötigt keine Datenbankmigration. [Projektstatus](docs/PROJECT-STATUS.de.md)

### Direkt zur verschobenen Kategorie springen

Nach einem Wechsel der Oberkategorie öffnet das ACP den Zielzweig und setzt den Fokus auf die verschobene Zeile. Die kompakte Bestätigung darunter zeigt den gespeicherten Pfad und einen Galerielink. Bei einem korrigierbaren Konflikt öffnet sich der Verschiebedialog mit dem aktuellen Baum und den geltenden Berechtigungen erneut. Ist das vorgeschlagene Ziel oder die Position nicht mehr verfügbar, beginnt er an der gespeicherten Position und fordert eine neue Auswahl. Die Demo bestätigte den Fokus auf „Passstraßen“ und den passenden Galeriepfad. Die Tests für die Kategorieansicht und erneute Auswahl liefen getrennt auf PHP 8.4.28, 8.5.13 und 8.6.0. Die Aktualisierung ersetzt die Kategoriedateien und benötigt keine Datenbankmigration. [Projektstatus](docs/PROJECT-STATUS.de.md)

### Datum und Uhrzeit im ACP-Editor auswählen

Veröffentlichte und wartende Bilder, Kommentare und bearbeitbare Kontozeitpunkte verwenden ein gemeinsames Eingabefeld für Kalender und Uhrzeit. Die Felder unterstützen Tastatureingabe und Sekunden. Beim erneuten Speichern bleiben vorhandene Zeitpunkte erhalten, auch bei einer unveränderten Uhrzeit in der wiederholten Stunde. Die Validierung erhält einen ungültigen Entwurf zur Korrektur. Die Listenfilter arbeiten weiterhin mit Kalendertagen. Eine Datenbankmigration entfällt. [Projektstatus](docs/PROJECT-STATUS.de.md)

### Benutzer nach Registrierung und letzter Aktivität filtern

In den erweiterten Filtern der Benutzerliste sind Registrierung und letzte Aktivität getrennt gruppiert. Beide haben optionale Datumsgrenzen mit Kalender und Tastatureingabe. „Bis einschließlich“ erfasst den ganzen ausgewählten Tag in der Zeitzone der Listenanzeige. Die Benutzerliste nutzt dieselbe PHP-Prüfung und Bereichslogik wie Bilder und Kommentare. Bestehende Suchen mit genauer Uhrzeit behalten ihre ausschließenden Grenzen und die Zeitzone der Datenbanksitzung. Suchparameter bleiben beim Blättern und beim Rückweg aus einem Konto über die Sitzungsreferenz erhalten. Eine Datenbankmigration entfällt. [Projektstatus](docs/PROJECT-STATUS.de.md)

### Bilder und Kommentare nach Kalendertag filtern

In den erweiterten ACP-Filtern stehen zwei optionale Felder mit Kalender und Tastatureingabe. „Bis einschließlich“ erfasst den ganzen lokalen Tag. Derselbe Tag in beiden Feldern filtert genau diesen Tag. Die Bilderliste filtert nach dem gespeicherten Datum, das die Galerie am Bild zeigt. Beide Listen verwenden die Zeitzone ihrer Datumsanzeige. Ungültige Eingaben und umgekehrte Zeiträume werden am Feld gemeldet. Bestehende Filterlinks mit Uhrzeit behalten ihre ausschließenden Grenzen und die ursprüngliche Zeitzonenauslegung. Bilder und Kommentare können beim Bearbeiten weiterhin mit genauer Uhrzeit gespeichert werden.

Die gemeinsame PHP-Logik filtert gespeicherte Zeitstempel über ein oder mehrere Intervalle. Sie berücksichtigt kurze und lange Kalendertage und hält bei einer Rückstellung über Mitternacht den Nachbartag aus der Auswahl heraus. Eine Datenbankmigration entfällt. [Projektstatus](docs/PROJECT-STATUS.de.md)

### Tags direkt im ACP anlegen und verwalten

Das ACP hat einen Menüpunkt „Tags“. Die Übersicht zeigt Namen, verlinkte Bildanzahlen aus der Bibliothek und die Umbenennung in festen Spalten. Suche, Sortierung und der Filter für die Bildzuordnung bleiben bei der Liste. Ein kompaktes Formular auf derselben Seite legt Tags an oder führt durch Vorschau und Bestätigung der Umbenennung. Doppelte Namen werden direkt am Feld gemeldet. Bei der Überarbeitung einer Vorschau bleibt der vorgeschlagene Name erhalten. Eine exakte Auswahl folgt dem umbenannten Tag. Auch unzugeordnete Tags sind in den ACP-Vorschlägen verfügbar. Die Galerie schlägt weiterhin nur Tags sichtbarer veröffentlichter Bilder vor.

Der Ablauf verwendet das zentrale Tag-Schema. Eine zusätzliche Datenbankmigration entfällt. Außerdem entfallen PHP-Warnungen beim Zählen von Bildern ohne vorhandene Kategorie sowie beim Schließen der Datenbankverbindung nach fehlgeschlagenen Abfragen. Prüfnachweise und offene Abnahme stehen im Projektstatus. [Projektstatus](docs/PROJECT-STATUS.de.md)

### Medien-Tags zentral verwalten

Die ACP-Bibliothek zeigt Tags mit ihrer Bildanzahl und öffnet die Bilderliste mit einem exakten Filter. Das Tag-Feld schlägt vorhandene Namen vor. Freie Eingaben bleiben möglich. In der Galerie stammen Vorschläge nur aus Medien, die die aktuelle Person sehen darf. Administratoren sehen vor dem globalen Umbenennen die Auswirkungen auf die Bibliothek und die Freigabewarteschlange. Verweise mit Tag-ID funktionieren auch nach einer Umbenennung.

Das Anlegen von Bilderstapeln, der Serverimport und Änderungen an den Tags eines gespeicherten Bildes nutzen im ACP InnoDB-Transaktionen zusammen mit der bestehenden Mediensperre. Vollständige ACP-Wiederherstellungen erhalten Tag-IDs, die Reihenfolge der Zuordnungen und die archivierten nächsten IDs.

Die Neuinstallation richtet die Tag-Tabellen ein und hält sie mit den vorhandenen Schreibabläufen für Medien synchron. Migration 002 braucht einen Wartungszeitraum und eine geprüfte Datenbanksicherung. Daten mit utf8mb3 müssen vorher die Unicode-Konvertierung auf einer separaten Datenbank durchlaufen. Die lokalen Prüfungen decken PHP 8.4.28, 8.5.13 und 8.6.0 ab. [Anleitung zur Tag-Migration](docs/UPDATING.de.md#zentrale-medien-tags) · [Prüfung](docs/PROJECT-STATUS.de.md)

### Oberalben auf Galeriekarten anzeigen

Medienkarten zeigen sichtbare Oberalben unter dem Albumnamen. So lassen sich gleichnamige Alben in Trefferlisten und gespeicherten Medien unterscheiden. Pro Album bleibt ein Link. Kompakte Ansichten kürzen lange Pfade optisch. Bei einem direkt freigegebenen Album unter einem gesperrten Oberalbum erscheint der eigene Name. Gemeinsamen Galeriekontext, Patch zur Bildausgabe, Kartenvorlagen, Ranglistenausgabe, Galeriekopf und gebautes Stylesheet zusammen einspielen. [Prüfung](docs/PROJECT-STATUS.de.md)

### Den vollständigen Albenpfad in Ranglisten anzeigen

Albumauswahl und Ergebnisse zeigen den vollständigen Pfad verschachtelter Alben. Dadurch bleiben gleichnamige Alben unterscheidbar. Das Formular erklärt, dass eine Albumrangliste nur Medien direkt in diesem Album zählt. Beim Wechsel der Kennzahl und bei der Rückkehr aus den Details bleibt der gewählte Bereich erhalten, auch bei leeren Ranglisten. Galeriekontext, Ranglistencontroller und Vorlage, Startseiten- und Detailcontroller, Galeriekopf und gebautes Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Den vollständigen Albenpfad in der Galeriesuche anzeigen

Die Albumauswahl und die Suchübersicht zeigen bei verschachtelten Alben den Pfad. Gleichnamige Alben bleiben dadurch unterscheidbar. Das Formular benennt die Auswahl ohne Albumbeschränkung und erklärt, dass die Suche sichtbare Unteralben einschließt. Die Auswahl bleibt bei der Rückkehr zur Trefferliste und beim Blättern erhalten. Ein direkt freigegebenes Album unter einem gesperrten Oberalbum erscheint mit seinem eigenen Namen. Galeriekontext, Suchcontroller, Suchhelfer und Formular gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Einen exakten Tag beim Verfeinern der Galeriesuche abwählen

Ein von einer Mediendetailseite geöffneter exakter Tag erscheint im Suchformular als aktiviertes Kästchen. Wer es abwählt und das Formular absendet, behält die übrigen Kriterien wie Album oder Suchbegriffe. Die Option bleibt auch ohne Treffer erreichbar. Lange Tag-Namen brechen in der Suchübersicht um und erscheinen am Kästchen in einer kompakten Vorschau. Suchhelfer und Formular zusammen mit dem Galeriekopf und dem gebauten Stylesheet aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Nicht verfügbare Galeriedetails über den regulären Footer abschließen

Bei einem nicht verfügbaren oder inzwischen ausgeblendeten Bild schließt die Galerie die Antwort und die Sitzungsverarbeitung regulär ab. Die Seite liefert weiterhin eine private 404-Antwort und bietet den passenden Rückweg. Den Patch für den Galeriekontext aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Aktive Filter in der ACP-Moderation anzeigen

Kommentarliste und Upload-Warteschlange zeigen entfernbare Filter bei der Trefferzahl oder beim Leerhinweis. Nach dem Entfernen eines Filters beginnt die Liste auf Seite eins und behält die übrigen Kriterien, die Sortierung und die Seitengröße. Filtern und Blättern in der Warteschlange führen zur Ergebnisüberschrift. Die Kommentarsuche hält erweiterte Optionen kompakt und öffnet sie, wenn sie bei der Korrektur gebraucht werden. ACP-Rahmen und gemeinsame Styles mit den Patches für die betroffenen Listen und die Warteschlange einspielen. Das Datenbankschema bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Einzelne Medienfilter direkt an den ACP-Ergebnissen entfernen

Die Bilderliste zeigt angewendete Filter bei den Ergebnissen, auch wenn die Suche keine Treffer hat. Jeder Filter lässt sich über einen direkten Link entfernen. Die übrigen Kriterien, Sortierung und Seitengröße bleiben erhalten. Wird die Kategorie entfernt, entfällt auch ihre Unterkategorien-Option. Die neue Ergebnisliste beginnt auf Seite eins. Muss die Suche korrigiert werden, öffnen sich erweiterte Felder automatisch, wenn sie einen Fehler oder eine Eingabe enthalten. Bilderlistenansicht und Stylesheet gemeinsam aktualisieren. Die Datenbank benötigt keine Änderung. [Prüfung](docs/PROJECT-STATUS.de.md)

### Nach einem fehlgeschlagenen Download zur Auswahl zurückkehren

Ist der Eintrag weiterhin sichtbar, führt die Download-Fehlerseite zurück zur fokussierten Medienüberschrift. Ist der Eintrag nicht mehr verfügbar, führt sie zum geprüften Einstieg, etwa zur ursprünglichen Albumseite oder zur noch gültigen Suche, aus der das Medium geöffnet wurde. Beim Fehler eines Leuchtkasten-ZIPs führt der Link zur Seitensteuerung oder zum leeren Leuchtkasten. Mediendetail und Download-Fehlerseite verwenden dieselbe Logik für den Rückweg. Galerie-Kontext und Download-Fehlerseite gemeinsam aktualisieren. Die Datenbank benötigt keine Änderung. [Prüfung](docs/PROJECT-STATUS.de.md)

### Bei einem nicht verfügbaren Medium zur ursprünglichen Auswahl zurückkehren

Fehlt der Medieneintrag, wurde er ausgeblendet oder fehlen die Leserechte, zeigt die moderne Galerie eine allgemeine 404-Seite. Der Rücklink erhält den zugänglichen Einstieg über Album, Suche, Rangliste, Startseitenliste, Startseitenvorschau oder Leuchtkasten, sofern dieser Kontext verfügbar ist. Eine abgelaufene Suche führt zum Suchformular, ein Direktlink ohne Einstieg zur Galerie. Beim Öffnen über die Nachbarvorschau fokussiert der Browser die Überschrift. Nachbarmedien mit dem Titel `0` bleiben erreichbar. Detailcontroller, Galerie-Hilfsfunktion und beide Detailvorlagen gemeinsam aktualisieren. Die Datenbank benötigt keine Änderung. [Prüfung](docs/PROJECT-STATUS.de.md)

### Beim Blättern in der Galerie bei den Ergebnissen bleiben

Links zur vorherigen, nächsten oder nummerierten Seite setzen den Fokus im Album, in der Suche und im Leuchtkasten an die Ergebnissteuerung. Zu dieser Gruppe gehören die aktuelle Seite und der sichtbare Trefferbereich. Die Suche erhält die Suchkriterien und erklärt abgelaufene Ergebnisse. Der Leuchtkasten behält auch dann ein Fokusziel, wenn die Sammlung inzwischen leer ist. Gemeinsame Seitennavigation, die drei öffentlichen Controller und Vorlagen sowie Stylesheet und Galeriekopf gemeinsam aktualisieren. Die Datenbank benötigt keine Änderung. [Prüfung](docs/PROJECT-STATUS.de.md)

### Leuchtkasten-Aktionen im Album bestätigen

Das Album zeigt die einmalige Rückmeldung zum Hinzufügen oder Entfernen oberhalb seiner Bilder. Seite und Seitengröße bleiben erhalten. Steht das Bild weiterhin auf der Seite, zeigt die Meldung seinen Titel und bietet einen Link, der die Karte fokussiert. Bei einem nicht mehr verfügbaren Bild erscheint das Ergebnis ohne Titel. Lange Titel brechen innerhalb der Meldung um. Albumcontroller, Vorlage, Galerie-Hilfsfunktionen, Stylesheet und Galeriekopf gemeinsam aktualisieren. Die Datenbank benötigt keine Änderung. [Prüfung](docs/PROJECT-STATUS.de.md)

### Kompakte Galerieliste auf dem Handy einspaltig halten

Die Größenregeln für kurze Alben gelten jetzt für das Raster. In der kompakten Liste bekommt jedes Medium eine eigene Zeile. Auf schmalen Bildschirmen nutzt der Titel den Platz oberhalb der Lightbox-Aktion. In Albumlisten können Name und Kommentarzahl bei wenig Platz untereinander stehen. Der vorhandene Vorschaulink zeigt seinen Tastaturfokus sichtbar an. Galeriestylesheet und Kopfvorlage gemeinsam aktualisieren. Die Datenbank benötigt keine Änderung. [Prüfung](docs/PROJECT-STATUS.de.md)

### Kategorien aus gefilterten Treffern verschieben

Die Zeilenaktion „Kategorie verschieben“ bleibt nach dem Filtern erreichbar. Der Dialog berechnet die Position für die vollständige Zielebene, einschließlich ausgeblendeter Nachbarn. Beim Abbrechen bleibt der Filter erhalten und der Fokus kehrt zum Zeilenmenü zurück. Im gefilterten Baum erfolgt das Verschieben über die ausdrückliche Zielauswahl. Kategorieansicht, Asset-Verweise im Controller, Skript und Stylesheet gemeinsam aktualisieren. Die Datenbank benötigt keine Änderung. [Prüfung](docs/PROJECT-STATUS.de.md)

### Genaue Kategorieposition vor dem Verschieben sehen

Der Verschiebedialog zeigt die Stelle innerhalb der Zielebene und nennt die benachbarten Kategorien. Bleibt die Position gleich, erklärt der Dialog, warum Speichern deaktiviert ist. Nach dem Verschieben oder Umsortieren zeigt die vorhandene Bestätigung die aktuelle Position der Kategorie. Kategorieansicht, Asset-Verweise im Controller, Skript und Stylesheet gemeinsam aktualisieren. Die Datenbank benötigt keine Änderung. [Prüfung](docs/PROJECT-STATUS.de.md)

### Medienkarten im ACP-Raster ausrichten

Nebeneinander angeordnete Medienkarten richten Vorschau, Titel, Status, Metadaten und den Bereich für Dateinamen je Reihe aneinander aus. Lange Titel, Kategoriepfade und Dateinamen brechen in beiden Ansichten innerhalb der Karten um. Auf sehr schmalen Bildschirmen erhält der Titel in der kompakten Liste die ganze Zeile. Die vollständigen Werte bleiben mit den vorhandenen Bearbeitungs- und Dateiaktionen erreichbar. Medienliste und Stylesheet gemeinsam aktualisieren. Die Datenbank benötigt keine Änderung. [Prüfung](docs/PROJECT-STATUS.de.md)

### Medienfokus nach der Galerieanmeldung wiederherstellen

Der Anmeldelink im Kopfbereich und das Anmeldeformular auf der jeweiligen Seite verwenden dasselbe Rücksprungziel. Nach der Anmeldung erhält die Bildkarte oder der vorgesehene Hinweis den Fokus im Album, in den Suchergebnissen, in der Rangliste oder in der Lightbox. Auf der Startseite erscheint wieder die gewählte Spotlight-Vorschau und der Fokus landet in ihrem Abschnitt. Die Galerie prüft am Ziel erneut die Sichtbarkeit und eine aktive Suche. Den gemeinsamen Galeriekontext und den Kontohelfer zusammen aktualisieren. Die Datenbank benötigt keine Änderung. [Prüfung](docs/PROJECT-STATUS.de.md)

### Unteralbum nach der Galerieanmeldung wieder fokussieren

Die Anmeldung von einem Album-Rücksprung aus öffnet dieselbe Unteralbum-Karte, sofern das Konto sie sehen darf. Das Formular behält das Ziel bei einer Korrektur der Anmeldedaten. Die Galerie prüft die Berechtigung nach der Anmeldung erneut. Den gemeinsamen Kontohelfer der Galerie aktualisieren. Die Datenbank benötigt keine Änderung.

### Ranglisten-Ursprung im gesamten E-Card-Ablauf prüfen

Der Integrationstest prüft jetzt Kennzahl, Kategorie und Ausgangsbild von der Rangliste über das E-Card-Formular zurück zum Bild. Korrekturen, Vorschau, erneuter Versandversuch und Versandbestätigung werden mit diesem Ursprung geprüft. Der Test prüft die Adresse, die die Galerie bereits erzeugt. Die Testkorrektur erfordert keine Aktualisierung von Produktionsdateien oder Daten. [Prüfung](docs/PROJECT-STATUS.de.md)

### Zum bisherigen Zweig im Oberalbum zurückkehren

Der Navigationspfad öffnet die passende Unteralbum-Karte im gewählten Oberalbum, auch über mehrere Ebenen hinweg. Der Tastaturfokus landet auf der Karte. Ist der Zweig verschoben oder gesperrt, zeigt das Oberalbum am Sprungziel einen allgemeinen Hinweis. Das übrige Album bleibt direkt erreichbar. Die Kategorieroute, die gemeinsame Kategorieausgabe, den Galeriekontext, das Kategorietemplate, den Galeriekopf und das Stylesheet gemeinsam aktualisieren. Die Datenbank benötigt keine Änderung. [Prüfung](docs/PROJECT-STATUS.de.md)

### Den aufgeklappten Kategoriebaum beim Weiterarbeiten behalten

„Alle aufklappen“ und „Alle zuklappen“ aktualisieren den Kategoriebaum direkt. Der Tab merkt sich aufgeklappte Zweige auch nach einem Besuch im Editor. Beim Rücksprung zu einer Kategorie öffnen sich zusätzlich ihre Oberkategorien. Filter können vorübergehend weitere Zweige öffnen. Beim Zurücksetzen erscheint der vorherige Baumzustand. Die vorhandenen Links funktionieren auch ohne Skripte. Kategorieansicht, Skript und Skriptverweis im Controller gemeinsam aktualisieren. Die Datenbank braucht keine Änderung. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Direkten Download und ZIP-Auswahl bei den Medien bündeln

Der direkte Download bleibt die Hauptaktion. Wenn auch ein ZIP-Download verfügbar ist, steht dessen Link in einem kleinen Menü neben der Schaltfläche. Das Menü funktioniert ohne Skripte und schließt mit Skripten bei Escape oder beim Wechsel des Fokus. Die Lightbox-Aktion bleibt sichtbar und ist dezenter gestaltet, solange der direkte Download verfügbar ist. Detail- und Kopfvorlagen, Galerie-Beschriftungen, Stylesheet und Skript gemeinsam aktualisieren. Die Datenbank braucht keine Änderung. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Fokus auf Suchergebnis und erweitertes Suchfeld setzen

Nach dem Absenden der Schnell- oder erweiterten Suche steht der Tastaturfokus bei der Ergebnisüberschrift. Bei einer leeren Ergebnisliste verknüpft das Fokusziel auch den Hinweis und die nächsten Schritte. Der Link zur erweiterten Suche in der Schnellsuche führt direkt ins Suchfeld. Beide Wege funktionieren ohne Skripte. Galerie-Kopfvorlage, Suchvorlagen und Stylesheet gemeinsam aktualisieren. Die Datenbank braucht keine Änderung. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Beim Weiterblättern direkt am Medientitel ankommen

Die Links zum vorherigen und nächsten Medium setzen den Fokus auf den neuen Medientitel. Der Rückweg zur Ausgangsliste oder zum Spotlight bleibt erreichbar. Auf schmalen Bildschirmen sind beide Vorschauen und Titel bündig ausgerichtet. Die Pfeile folgen der Leserichtung. Detailvorlage, Galerie-Stylesheet und Kopfvorlage gemeinsam aktualisieren. Die Datenbank braucht keine Änderung. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Spotlight auf Tastatur und Touch abstimmen

Auf schmalen Bildschirmen stehen Start/Pause und die Bildauswahl zusammen. Darunter folgen Bildposition und Pfeile. Die Tastatur erreicht Start/Pause, die aktive Bildauswahl, die Pfeile und dann den sichtbaren Beitrag. Im geprüften Layout passen alle sechs Bildpunkte bei 320 Pixeln und doppelter Schriftgröße in eine Zeile. Bei Rechts-nach-links-Sprachen folgen Pfeile, Fortschritt und Wischen der Leserichtung. Galerie-Stylesheet, Skript und Kopfvorlage gemeinsam aktualisieren. Die Datenbank braucht keine Änderung. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Jede ACP-Speicherbestätigung bleibt bei ihren Einstellungen

Speichern öffnet den betroffenen Einstellungsbereich und setzt den Fokus auf die zugehörige Bestätigung. Normale Aufrufe in anderen Tabs lassen die Bestätigung verfügbar. Sie unterscheidet gespeicherte Änderungen von einem Speicherversuch ohne Änderungen. Wer die Adresse erneut öffnet, sieht einen Hinweis und die aktuell gespeicherten Werte. Beide Einstellungsmodule und das zugehörige Stylesheet gemeinsam aktualisieren. Die Datenbank braucht keine Änderung. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Galerieseitengrößen im ACP vorab sehen

Die Bildeinstellungen zeigen, wie viele Medien die moderne Galerie beim ersten Besuch anzeigt und welche Seitengrößen zur Auswahl stehen. Die Vorschau aktualisiert sich bei der Eingabe und erklärt, wann die Auswahl ausgeblendet wird. Gespeicherte Werte sind ohne Skripte sichtbar. Bei vielen Optionen zeigt die Vorschau den Anfang und den größten Wert. Einstellungsansicht, zugehörige Assets und beide Galerie-Hilfsfunktionen gemeinsam aktualisieren. Die Datenbank braucht keine Änderung. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Zum ursprünglichen Befund der ACP-Dateiprüfung zurückkehren

Beim Bearbeiten oder bei der Löschprüfung eines einzelnen Bildes führt der Rückweg zur selben Berichtsseite und zum ursprünglichen Befund. Bei einer Mehrfachauswahl landet der Fokus auf der Berichtsüberschrift. Wurde das Bild entfernt oder der Bericht ersetzt, erhält ein entsprechender Hinweis den Fokus. Ältere Links ohne Berichtskennung bieten den aktuellen Prüflauf ausdrücklich an. Neue Durchgänge und Seitenwechsel setzen den Fokus auf die Ergebnisüberschrift. Route und Ansicht der Dateiprüfung, Bildnavigation, Routen und Ansichten für Bildbearbeitung und Löschung sowie ACP-Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Jeden Cache-Vorgang mit seiner eigenen Bestätigung anzeigen

Nach dem Leeren erhält die Bestätigung mit der Zahl entfernter und fehlgeschlagener Dateien den Tastaturfokus. Darunter steht der aktuelle Bestand, auch wenn ihn ein späterer Vorgang geändert hat. Normale Seitenaufrufe, andere Vorgänge und HEAD-Anfragen lassen die Bestätigung verfügbar. Beim erneuten Öffnen der Adresse erscheinen ein Hinweis und der aktuelle Bestand. Cache-Werkzeug und ACP-Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Nach der Anmeldung zur aktuellen Galerieansicht zurückkehren

Das Galeriemenü übergibt das aktuelle Album, Medium, die Rangliste, Suche oder den Leuchtkasten an die Anmeldung. Bei einer abgelehnten Anmeldung bleiben Ziel und Benutzername für den nächsten Versuch erhalten. Eine aktive Suche verwendet ihre Sitzungsreferenz. Sind die Ergebnisse inzwischen abgelaufen, erscheint ein entsprechender Hinweis. Der Rückweg übernimmt den Anzeigekontext und leitet ausschließlich Navigationsparameter lokaler Galerieansichten weiter. Anmelderoute, Kontohelfer, Galeriekontext und Kopfvorlage gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Kommentarfehler direkt auf der Medienseite beheben

Das Kommentarformular listet fehlerhafte Felder oberhalb des Entwurfs auf. Jede Meldung verlinkt auf das betroffene Feld und erscheint auch direkt dort. Bei einem Fehler im Bestätigungscode bleibt die Anleitung sichtbar. Bereits eingegebener Text bleibt erhalten, auch mit geschweiften Klammern. Scheitert das Speichern, erscheint die allgemeine Meldung weiterhin am Formular. Detailroute, Kommentarvorlage, Galeriekontext, Upload-Helfer, Kopfvorlage und Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### RSS-Feeds auf den angeforderten Inhalt begrenzen

Bei einer ungültigen oder nicht verfügbaren Album- oder Bild-ID liefert die Galerie einen gültigen leeren RSS-Feed. Ein Albumabonnement wechselt dadurch nicht unbemerkt zur gesamten Galerie. Fehlerhafte Bild-IDs öffnen keine andere Diskussion. Der Galerie-Feed bleibt ohne Album-ID oder mit dem ausdrücklichen Wert `0` verfügbar. Die Änderung betrifft die RSS-Route und benötigt keine Datenbankänderung. [Prüfung](docs/PROJECT-STATUS.de.md)

### Zur ursprünglichen Karte im Leuchtkasten zurückkehren

Eine aus dem Leuchtkasten geöffnete Detailansicht merkt sich die Ausgangskarte und die Bildanzahl pro Seite, auch beim Blättern oder bei Detailaktionen. Steht die Ausgangskarte weiterhin auf der aktuellen Seite, erhält sie beim Rücksprung den Fokus. Hat sich die Sammlung geändert, erhält ein Hinweis den Fokus. Die übrigen Einträge bleiben erreichbar. Das gilt auch beim Entfernen eines gespeicherten Eintrags aus seiner Detailansicht oder beim Löschen eines eigenen Bildes. Detail- und Leuchtkastenroute, Galeriekontext, Hilfsdateien für Beiträge und Leuchtkasten, Leuchtkastenvorlage, Kopfvorlage und Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Zur ursprünglichen Karte im Album zurückkehren

Der Rückweg bewahrt Album, Seite, Bildanzahl pro Seite und Ausgangskarte beim Blättern. Wird ein Bild in ein anderes Album verschoben, bleibt der Rückweg zum ursprünglichen Album verfügbar, solange es sichtbar ist. Auf der aktuellen Seite erhält die Karte oder ein Hinweis auf ihr Fehlen den Fokus. Beitragsbestätigungen nutzen denselben Rückweg nach einer Löschung. Albumroute, Galeriekontext, Beitragshilfe, Albumvorlage, Ranglisten-Renderer, Kopfvorlage und Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Zur ursprünglichen Karte in der Rangliste zurückkehren

Eine aus „Top-Bilder“ geöffnete Detailansicht merkt sich die ursprüngliche Karte, die Rangfolge und das Album. Der Rücksprung fokussiert die Karte auch nach dem Blättern zwischen Nachbarbildern. Ist sie aus der sichtbaren Liste gefallen, erklärt ein Hinweis den Wechsel und nennt dabei keinen Titel. Beitragsbestätigungen verwenden denselben Rückweg, solange die Rangliste erreichbar ist. Galeriekontext, Beitragshilfe, Ranglisten-Renderer, Ranglistenvorlagen, Kopfvorlage und Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Abgelehnte Änderungen an offenen Bildern direkt korrigieren

Nach einem fehlgeschlagenen Speicherversuch führt der Fokus zur Übersicht mit Links zu den betroffenen Eingaben. Die Feldmeldungen ergänzen die vorhandenen Datums- und Dateihinweise. Texte und gültige Auswahlen bleiben im Editor. Ein bereits zugeordnetes, nicht mehr verfügbares Konto wird ausdrücklich angezeigt. Eine neue Zuordnung erfordert ein vorhandenes Konto oder die Auswahl „Gast“. Bei einer abgelehnten Ersatzdatei steht die Meldung direkt am Dateifeld. Ein Hinweis erinnert daran, lokale Dateien erneut auszuwählen. Fehlerhafte Anfragestrukturen behalten ihre bisherige Antwort. Prüfdienst, Warteschlangeneditor und versioniertes Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Nach dem Bearbeiten zum offenen Bild zurückkehren

Der Editor öffnet die ursprüngliche Warteschlange direkt am bearbeiteten Eintrag. Filter, Sortierung und Seite bleiben erhalten. Ein Abruf der HTTP-Kopfzeilen lässt die Bestätigung für den nächsten Seitenaufruf verfügbar. Die Speicherbestätigung verweist auf den Eintrag, solange er auf dieser Seite steht. Ist das Bild verschoben oder entfernt worden, führt der Editorlink zu einem Hinweis oberhalb der Warteschlange. Warteschlange, Editor, Meldungstexte und Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Direkt zu den Feldern springen, die beim Upload korrigiert werden müssen

Abgelehnte Galerie-Uploads öffnen eine fokussierbare Fehlerübersicht. Ihre Links führen zu den betroffenen Eingaben, etwa der Medien- und Vorschau-URL, dem Titel und den Dateifeldern. Bei einem unklaren Speicherergebnis erscheint eine fokussierbare Meldung ohne Formular für einen erneuten Upload. Die Meldungen am Feld sind der jeweiligen Eingabe zugeordnet. Entwurfstexte und Albumauswahl bleiben im Formular. Upload-Route, Hilfsdatei, Formularvorlage, Kopfvorlage und Galeriestylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Upload-Bestätigung mit Zielalbum und aktuellem Galerielink

Nach einem Upload führt die Weiterleitung zur Bestätigungsüberschrift. Der Beleg nennt das Zielalbum, wenn sein Pfad für die einreichende Person sichtbar ist. Bei einer direkten Veröffentlichung erscheint der Galerielink nur, solange der Eintrag aktiv und für dieses Konto sichtbar ist. HEAD kann die Verfügbarkeit des privaten Belegs prüfen, ohne ihn zu verbrauchen. Der erste GET-Aufruf aus der Sitzung des einreichenden Kontos öffnet ihn einmalig. Bereits ausgegebene Beleglinks im alten Format führen nach dem Update zum Uploadformular. Upload-Route, Hilfsdatei, Beleg, Kopfvorlage und Galeriestylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Vorherige und nächste Medien leichter finden

Ein einzelner Blätterlink nutzt die verfügbare Breite. Sind beide Links vorhanden, stehen gleich große Vorschauen mit einem Trenner bereit. Fehlt ein lokales Vorschaubild, zeigt die Galerie das passende Symbol für die Medienart. Die Richtungsangaben passen zu Fotos, Audio, Video und Dateien. Detailroute, gemeinsamen Galeriekontext, Detail- und Kopfvorlage sowie Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Kommentarentwürfe beim Blick in die Galerie offen halten

Die ACP-Kommentarbearbeitung und die Löschprüfung öffnen den konkreten Galeriekommentar über einen beschrifteten Link in einem eigenen Tab. Eingaben und ausgewählte Einträge bleiben zum Prüfen verfügbar. Aus der Ergebnisliste öffnet sich die Galerie im aktuellen Tab. Für alle drei Ansichten gilt dieselbe Sichtbarkeitsprüfung. Die ACP-Kommentaransicht aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Eingebettete Bilddaten leichter lesen

Die Bilddetailseite benennt Aufnahmedaten (EXIF) und redaktionelle Bilddaten (IPTC) in der gewählten Sprache. Jede vorhandene Gruppe lässt sich einzeln aufklappen. Jeder Feldname ist seinem Wert zugeordnet. In schmalen Detailspalten stehen beide untereinander, in breiten nebeneinander. Bei Bildern ohne eingebettete Felder entfallen beide Bereiche. Detail- und Zeilenvorlagen, Beschriftungen, Kopfvorlage und Galeriestylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Lesbare Badges und Titel in den Galerievorschauen

„Neu“ und die Bewertung teilen sich eine Ebene, die innerhalb der Vorschau umbrechen kann und den Bildlink bedienbar lässt. Die kompakte Liste platziert beide Badges in getrennten Ecken. Die Medienart kann unter einen langen Titel wechseln. Bei geringer Kartenbreite stehen Bild und Details in der großen Vorschau untereinander. Thumbnail- und Kopfvorlage gemeinsam mit dem Galeriestylesheet aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Eigener Beleg für jede Änderung am Kategoriebaum

Anlegen, Bearbeiten, Sortieren, Verschieben und Löschen führen jeweils zum eigenen Beleg. Andere Tabs und HEAD-Anfragen lassen ihn für den zugehörigen GET-Aufruf verfügbar. Bei einer vorhandenen Kategorie zeigt der Beleg ihren aktuellen Pfad und die wirksame Berechtigung zur Kategorieansicht. Er verlinkt den Eintrag im Baum und in der Galerie. Beim erneuten Öffnen erscheint ein neutraler Hinweis. Controller, Ansicht, Stylesheet und Skript der Kategorieverwaltung gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Unteralben und Medien aus dem Albumkopf erreichen

Alben mit Unteralben und Medien zeigen eine kurze Navigation mit der Anzahl pro Abschnitt. Sie zählt sichtbare direkte Unteralben und Medien im geöffneten Album. Enthält ein Album nur Unteralben, weist es auf diese hin. Der Link zu weiteren Unteralben und der Navigationspfad auf Mediendetailseiten setzen den Fokus am jeweiligen Abschnitt. Kategorieroute, gemeinsame Galeriemodule, Album- und Kopfvorlage sowie Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Zur geöffneten Medienkarte zurückkehren

Rücklink und Navigationspfad führen zur ursprünglichen Suchseite mit derselben Seitengröße und Medienkarte. Das gilt auch nach dem Blättern zu einem Nachbarmedium. Ist die Karte dort nicht mehr vorhanden, erhält der Ergebniskopf den Fokus und erklärt die Änderung. Das Sprungziel richtet sich nach den für den Besucher sichtbaren Treffern. Das gilt auch beim Bearbeitungsbeleg, wenn das Medium inzwischen ausgeblendet wurde. Such- und Detail-Patches, gemeinsame Galerie- und Beitragsmodule, Galerievorlagen und Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### In der ACP-Kommentarverwaltung Treffer und Korrekturen erreichen

Nach dem Suchen, Blättern, Zurücksetzen der Filter und Abbrechen einer Bearbeitung oder Löschbestätigung erhält die Trefferzahl oder der Leerzustand den Fokus. Weist das ACP eine Suche oder Bearbeitung ab, verlinkt die Übersicht jeden Fehler mit dem zugehörigen Feld. Die Sammelauswahl öffnet die Bestätigung oder den betreffenden Fehler. Erfolgreiche Änderungen behalten ihren eigenen Beleg. Eine HEAD-Anfrage lässt ihn für den nächsten GET-Aufruf verfügbar. Kommentarcontroller, Ansicht und Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Im ACP zum bearbeiteten Benutzerkonto zurückkehren

Nach einer Suche oder einem Seitenwechsel erhalten die Treffer den Fokus. Beim Speichern oder Korrigieren eines Kontos landet der Fokus auf der Rückmeldung im Editor. Der Rücklink bewahrt Filter und Seite und fokussiert dort dasselbe Konto. Steht es nicht mehr auf der Ergebnisseite oder wurde es gelöscht, erhält der entsprechende Hinweis den Fokus. Verzeichnis- und Kontocontroller, Konto- und Verzeichnisansicht sowie ACP-Stylesheet gemeinsam aktualisieren. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Nach dem Entfernen im Leuchtkasten die Orientierung behalten

Verschwindet der letzte Eintrag einer Seite, führt der Rückweg mit der gewählten Seitengröße direkt zur letzten verfügbaren Seite. Nach dem Entfernen oder Leeren erhält die einmalige Rückmeldung bei der aktualisierten Sammlung oder beim Leerzustand den Fokus. Scheitert eine Aktion, erscheint dort der Fehler und die gespeicherte Auswahl bleibt erhalten. Leuchtkastenroute, gemeinsames Leuchtkasten-PHP, Vorlage, Galeriekopf und Stylesheet gemeinsam aktualisieren. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### E-Card-Fehler direkt am betroffenen Feld korrigieren

Die fokussierte Fehlerübersicht verlinkt auf jedes betroffene Feld und die Eingaben bleiben erhalten. Bei zu geringem Kontrast sind Hintergrund- und Textfarbe markiert. Ein abgelehnter Prüfcode führt zurück zur selben Vorschau mit einem Link zum Codefeld. Vorschau, Bearbeitungsformular und Versandbeleg erhalten nach der jeweiligen Aktion den Fokus. Bei belegter Schreibsperre bleibt die Vorschau mit einem Hinweis zum erneuten Versuch geöffnet. E-Card-Route, Validierung, Vorlagen, Galeriekopf und Stylesheet gemeinsam aktualisieren. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Veröffentlichte Bilder nach der Galeriezeitzone datieren

Der Bildeditor und die Datumsfilter verwenden die Zeitzone und den eingestellten Anzeigeversatz der Galerie. Beim Speichern unveränderter Bilddaten bleibt auch in der wiederholten Stunde der ursprüngliche Zeitpunkt erhalten. Eine bei der Uhrumstellung übersprungene Uhrzeit wird am Feld markiert. Der Entwurf bleibt sichtbar. Bildeditor, Datumsfilter und gemeinsamen Prüfcode zusammen aktualisieren. Bei einem vor dem Update oder einem Zeitzonenwechsel geöffneten Editor fordert das ACP ein neues Formular an. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Zur Startseitenvorschau zurückkehren

Die Detailansicht verlinkt auf genau das Bild, das in der großen Vorschau geöffnet wurde. Beim Wechsel zu einem Nachbarbild im Album bleibt das ursprüngliche Rücksprungziel erhalten. Die Startseite stellt die Auswahl auch ohne JavaScript wieder her. Die Diashow ist nach der Rückkehr angehalten. Ist das Bild nicht mehr verfügbar, erscheint ein Hinweis und die Galerie zeigt die aktuell sichtbaren Inhalte. Der Bearbeitungsbeleg nutzt denselben Rückweg, wenn das Bild nicht mehr sichtbar ist. Startseitenroute, gemeinsame 4images-Funktionen, Galerie- und Beitrags-PHP, Kopfvorlage, Startseitenvorlage und Skript zusammen aktualisieren. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Umfang und Ergebnis der ACP-Bildlöschung klar anzeigen

Die Löschprüfung zeigt vor den einzelnen Einträgen die Gesamtzahl ausgewählter Bilder, Kommentare und Postkarten. Ist ein Bild ausgewählt, führt „Abbrechen“ zurück zu seiner Zeile. Bei mehreren Bildern führt der Rückweg zur gefilterten Liste. Nach dem Löschen erhält die Bestätigung den Fokus und bietet den Rückweg zur Liste oder zum Bilderstapel. Löschcontroller, Löschvorlage, Medienlistenvorlage und gemeinsames ACP-Stylesheet zusammen aktualisieren. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Fehler im Bildeditor mit den betroffenen Feldern verlinken

Nach einer abgelehnten Speicherung erhält die Fehlerübersicht den Fokus. Bei Fehlern mit zugeordnetem Feld führt dessen Beschriftung direkt zur Eingabe. Das gilt auch für Felder im geöffneten Statistikabschnitt. Der Entwurf bleibt im Editor. Nach der Korrektur führt das Speichern zur vorhandenen Bestätigung. Bildeditor, Vorlage und Stylesheet gemeinsam aktualisieren. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Speicherbestätigung und Rückweg im Bildeditor anzeigen

Nach erfolgreichem Speichern erhält die Bestätigung den Fokus. Ein Link führt zur ursprünglichen Ergebnisseite und Zeile oder zurück zum selben Bilderstapel. Jeder Speichervorgang hat eine eigene einmalige Bestätigung. Auch beim Speichern desselben Bildes in einem zweiten Tab bleiben beide Bestätigungen abrufbar. Ist die ursprüngliche Liste abgelaufen, öffnet der Link die allgemeine Bildliste. Bildeditor, Vorlage und Stylesheet gemeinsam aktualisieren. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Medienliste nach Suche oder Seitenwechsel fokussieren

Die Trefferzahl steht direkt über der ACP-Medienliste. Suchen, Zurücksetzen und Seitenwechsel setzen den Fokus nach der Anfrage dorthin. Bei leeren Treffern erhält der Leerhinweis den Fokus. Bei ungültigen Filtern erhält ihn der Fehlerhinweis und die betroffenen Eingaben bleiben verfügbar. Beim Rückweg aus dem Editor erhält weiterhin der ursprüngliche Eintrag den Fokus, sofern er noch in der Liste steht. Medienlistenvorlage und Stylesheet gemeinsam aktualisieren. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Vollständige Pfade im Auswahlfeld für Alben anzeigen

Das native Feld **Kategorie wählen** zeigt jedes erreichbare Album mit seinen Oberkategorien. Damit lassen sich gleichnamige Alben auf der Startseite und in den Albumwerkzeugen unterscheiden. Auf einer Albumseite bleibt das aktuelle Album vorausgewählt. Das Öffnen setzt eine gültige Auswahl voraus und behält die gewählte Sprache bei. Gibt es keine erreichbaren Alben, entfällt das Auswahlfeld. Gemeinsamen Galeriekontext und Auswahlvorlage zusammen aktualisieren. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Albumtreffer mit den Pfeiltasten durchgehen

Im Kategoriemenü und in der Schnellsuche führt Pfeil nach unten vom Suchfeld zum ersten Albumtreffer. Die Pfeiltasten wechseln zwischen Treffern. Pfeil nach oben führt vom ersten Treffer zurück ins Suchfeld. Der übergeordnete Pfad macht gleichnamige Alben unterscheidbar. Enter öffnet das gewählte Album. Enter im Eingabefeld der Schnellsuche führt weiterhin zur vollständigen Suche. Das gemeinsame Galerieskript aktualisieren. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Von den Kommentaren zurück zum Medientitel springen

Im Kommentarbereich führt **Zurück zum Medium** direkt zum Titel des geöffneten Mediums. Der Sprung setzt den Tastaturfokus auf den Titel und erhält die Herkunft aus der Galerie sowie die gewählte Sprache. Der Link erscheint in leeren und befüllten Diskussionen, die für den Besucher sichtbar sind. Detailvorlage, Galeriekontext und kompiliertes Stylesheet gemeinsam aktualisieren. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Bewertungsaktion auf Mediendetailseiten sichtbar machen

Beim Medientitel stehen der verfügbare Durchschnitt und die Stimmenzahl. Der Link **Deine Bewertung** erscheint, wenn man abstimmen kann oder eine Rückmeldung vorliegt. Der Link führt zum Formular oder zur Rückmeldung vor den Dateiangaben und Metadaten. Das funktioniert mit der Tastatur und ohne JavaScript. Detailvorlage und kompiliertes Galerie-Stylesheet gemeinsam aktualisieren. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Treffer der Einstellungssuche mit der Tastatur durchgehen

Mit Pfeil nach unten gelangt man aus dem Suchfeld zum ersten Treffer. Die Pfeiltasten wechseln zwischen sichtbaren Treffern. Pfeil nach oben führt vom ersten Treffer zurück ins Suchfeld. Enter öffnet das gewählte Feld auch in einem anderen Abschnitt. Escape leert die Suche und setzt den Fokus zurück. Damit lässt sich die Einstellungssuche wie die ACP-Seitensuche bedienen. Das versionierte Integrationsmanifest aktualisiert das 4cms-Einstellungsskript. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Aktuellen ACP-Menüpunkt in niedrigen Desktopfenstern anzeigen

Beim Öffnen einer ACP-Seite bewegt sich die Desktop-Seitenleiste bei Bedarf zum aktiven Eintrag. Der Arbeitsbereich und der Tastaturfokus bleiben an ihrer Stelle. Das kompakte Menü merkt sich seine Scrollposition beim erneuten Öffnen. Auch beim Layoutwechsel bleibt der Arbeitsbereich an seiner Scrollposition. Gemeinsames ACP-Skript und Stylesheet aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Aktualisierte Rangliste nach einem Filterwechsel fokussieren

Über den Ergebnissen stehen die gewählte Kennzahl, die Kategorie und die Anzahl der angezeigten Einträge. Beim Wechsel der Kennzahl, nach Auswahl einer Kategorie und bei der Rückkehr zu allen Kategorien erhält die Ergebnisüberschrift den Fokus. Das funktioniert auch bei leeren Ergebnissen und ohne JavaScript. Die gewählte Sprache bleibt erhalten. Ranglistenrenderer, Vorlage und gebautes Galerie-Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Rang und gewählte Kennzahl auf Ranglistenkarten hervorheben

Jede Ranglistenkarte zeigt den Rang als Badge und die gewählte Kennzahl in einer eigenen Zeile. Screenreader lesen den lokalisierten Rang mit dem Detail-Link vor. Im Raster sind die Metadaten unter den Kennzahlen ausgerichtet. Dort sitzt der Medientyp auf der Vorschau und lässt Platz für den Titel. Ranglistenvorlage, Renderer und gebautes Galerie-Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Leuchtkasten-Aktionen an der Startseitenrubrik bestätigen

Beim Speichern oder Entfernen eines Mediums unter **Top-Bilder** oder **Neue Bilder** erscheint die Rückmeldung an der jeweiligen Rubrik und erhält den Tastaturfokus. Jede Bestätigung gehört zur ausgelösten Aktion und erscheint einmal, auch wenn mehrere Rückmeldungen offen sind. Nach dem Hinzufügen lässt sich der Leuchtkasten direkt öffnen. Startseitenpatch, Medienrenderer, Startseitenvorlage und Leuchtkasten gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Von der Detailansicht zur passenden Startseitenrubrik zurückkehren

Ein Direktlink aus **Neue Bilder** oder **Top-Bilder** übernimmt die Reihenfolge der Rubrik in die Detailansicht. Der Rücklink führt zur passenden Überschrift auf der Startseite. Aktionen im Leuchtkasten erhalten diesen Kontext. Ist ein Medium nach einer Bearbeitung nicht mehr sichtbar, führt der Beleg zurück zur Rubrik. Startseiten- und Detailpatch, Startseitenvorlage und gemeinsame Galeriehandler zusammen aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### „Neue Bilder“ durchgehend in derselben Reihenfolge zeigen

Die Startseite und die vollständige Liste zeigen die neuesten Bilder zuerst. Bei gleichem Zeitstempel entscheidet die absteigende Bild-ID. Die Detailansicht blättert in derselben Reihenfolge und der Rücklink führt auf die ursprüngliche Listenseite. Suchen mit weiteren Filtern folgen der im ACP eingestellten Galeriesortierung. Startseiten-, Such- und Detailpatch gemeinsam mit dem Galeriekontext aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### „Neue Bilder“ auf Startseite und Trefferliste abstimmen

Die Rubrik **Neue Bilder** auf der Startseite und ihre vollständige Trefferliste verwenden dieselbe im ACP eingestellte Frist. Ältere Medien bleiben über Spotlight, Ranglisten und Alben erreichbar. Die leere Rubrik erklärt, wenn es keine neuen Bilder gibt. Startseitenpatch und öffentlichen Suchpatch gemeinsam mit dem Galeriekontext aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Medienbeschreibungen im Spotlight der Startseite anzeigen

Ein kurzer Auszug gibt bei vorgestellten Bildern, Videos und Dateien Kontext, bevor Besucher die Detailseite öffnen. Jede Vorschau verwendet ihre eigene Beschreibung. Die erste Vorschau funktioniert auch bei deaktiviertem JavaScript. Die lokale Demo enthält Beschreibungen für sechs geometrische Illustrationen. Integrationspatch, gemeinsame Spotlight-Vorlage und neu gebautes Stylesheet zusammen aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Seitengröße mit den aktuellen Suchtreffern verknüpfen

Nach einer Größenänderung öffnet die Galerie dieselbe Suche unter der aktualisierten Adresse und setzt den Fokus auf die Ergebnissteuerung. Beim Neuladen und beim Rückweg von einem Medium bleiben Suche, Seite und Seitengröße erhalten. Zwei Tabs mit derselben Suche können unterschiedliche Größen verwenden. Formulare aus einer abgelösten Suche zeigen weiterhin den vorhandenen Hinweis. Suchpatch, Template und gebautes Galerie-Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Neue Seitengröße in der Albumadresse halten

Nach einer Änderung der Seitengröße öffnet die Galerie das Album unter der aktualisierten Adresse und setzt den Fokus auf die Mediensteuerung. Existiert die bisherige Seite mit der neuen Größe nicht mehr, öffnet sich die letzte verfügbare Seite. Von dort geöffnete Medien behalten dieselbe Seite und Größe im Rücklink. Albumpatch, Template und gebautes Galerie-Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Gewählte Seitengröße im Leuchtkasten beibehalten

Nach einer Änderung der Seitengröße öffnet die Galerie die aktualisierte Adresse und setzt den Fokus auf die Seitensteuerung. Beim Neuladen bleibt die Auswahl erhalten. Auch beim Entfernen eines Mediums gilt dieselbe Seitengröße. Entfallen dadurch Seiten, öffnet sich die letzte verfügbare Seite. Lightbox-Patch, Template und gebautes Galerie-Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Medien aus „Top-Bilder“ in ihrer Rangfolge durchblättern

Nach dem Einstieg über „Top-Bilder“ folgen die Blätterlinks auf der Mediendetailseite der gewählten Rangliste. Sie verwenden dieselbe Rangfolge, Albumauswahl, Sichtbarkeitsprüfung und Grenze von zehn Treffern wie die Ranglistenkarten. In der Gesamtliste kann der nächste Treffer in einem anderen Album liegen. Fällt ein Medium aus der Rangliste, bleibt der Rücklink zur Liste erreichbar. Detailpatch, Galeriekontext und Ranglistenansicht zusammen aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Eingabefehler direkt im Galerieformular erklären

Beim Bearbeiten von Bildern und Kommentaren zeigt die Galerie, welche Eingaben korrigiert werden müssen. Die Hinweise unterscheiden unter anderem leere Pflichtfelder, ungültige Auswahlen und zu lange Texte. Der Entwurf bleibt im Formular. Die Tag-Eingabe verbindet ihre Bedienhilfe mit dem Fehlerhinweis. Die Rückmeldung funktioniert auch ohne JavaScript. Galerietemplates, Validierung, gemeinsame Feldausgabe und neu gebautes Stylesheet zusammen aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Bestätigungen den jeweiligen Kommentaraktionen zuordnen

Nach dem Speichern oder Löschen eines Kommentars kehrt das ACP zur ursprünglichen Liste zurück und setzt den Fokus auf die Bestätigung. Das funktioniert auch ohne JavaScript. Jede übermittelte Aktion erhält ihren eigenen einmaligen Beleg, auch bei mehreren Aktionen aus derselben Liste. Beim Öffnen der Liste über das Menü bleiben diese Belege verfügbar. Kommentar-Controller, Ansicht und ACP-Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Ergebnis der Bildprüfung nach dem Absenden öffnen

Nach dem Bearbeiten eines ausstehenden Bildes oder dem Absenden von Freigabeentscheidungen öffnet das ACP das zugehörige Ergebnis in der ursprünglichen Warteschlange und setzt den Fokus darauf. Das funktioniert auch ohne JavaScript. Ein verfügbarer Galerielink steht direkt beim Bild. Warteschlange, Beschriftungen der Bildprüfung und ACP-Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Zähler in der Größenänderungsvorschau erklären und Ergebnis öffnen

Die Vorschau unterscheidet auswählbare Dateien, Dateien mit fehlender Sicherungsvoraussetzung und übersprungene Dateien. Die Zähler beziehen sich auf die angezeigten Dateien. Ein Hinweis erklärt die getrennten Grenzen für geeignete und übrige Einträge. Nach dem Absenden erhält die Vorschau, der Beleg oder die Meldung des Resizers den Fokus, auch ohne JavaScript. Resizer-Patches und ACP-Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Einstellungen beim Verkleinern gezielt korrigieren

Der Auto-Image-Resizer markiert ungültige Felder für die Vorschau und erhält gültige Einstellungen. Bei fester Breite genügt die Breite, bei fester Höhe die Höhe. Die proportionale Anpassung braucht beide Maße. Das Formular erklärt, welche Maße für den jeweiligen Modus gelten. Beide Resizer-Patches gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Wiederherstellung bereits in der Größenänderungsvorschau prüfen

Wenn das private Wiederherstellungsverzeichnis fehlt oder ungeeignet ist, zeigt der Auto-Image-Resizer weiterhin die ursprünglichen und geplanten Maße. Er markiert Dateien, die eine Wiederherstellungskopie benötigen. Die Aktion zum Verkleinern erscheint bei erfüllter Voraussetzung. Wird das Verzeichnis nach der Vorschau unbrauchbar, bleiben die ausgewählten Dateien markiert und die Bestätigung kann erneut verwendet werden. Vor dem Austausch prüft der Resizer die Wiederherstellung erneut. Beide Resizer-Patches gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Vorschauzahlen im Auto-Thumbnailer erklären und Rückmeldung öffnen

Der Auto-Thumbnailer bezeichnet die Obergrenze als maximale Anzahl neuer Vorschaubilder. Die Vorschau zeigt für jeden Zustand die Zahl der angezeigten Bilder und erklärt die getrennten Grenzen für geeignete und übrige Bilder. Nach der Prüfung oder Erstellung setzt der Browser den Fokus auf die Vorschau, den Beleg oder die Meldung des Auto-Thumbnailers, auch ohne JavaScript. Auto-Thumbnailer-Patches und ACP-Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Bildauswahl bei einer Korrektur im Auto-Thumbnailer erhalten

Der Auto-Thumbnailer behält ausgewählte Bilder und gültige Einstellungen, wenn Größe, Qualität oder Größenanpassung korrigiert werden müssen. Das betroffene Feld wird markiert und erhält einen konkreten Hinweis. Die Erstellung beginnt nach erfolgreicher Prüfung der Auswahl und aller drei Einstellungen. Controller und Ansicht des Auto-Thumbnailers gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Rückmeldung beim Serverimport nach dem Absenden öffnen

Nach dem Scannen oder Registrieren springt der Browser zur Vorschau, zum Ergebnis oder zur Meldung und setzt dort den Fokus. Das gilt auch bei einem leeren Scan und bei der Korrektur eines ungültigen Bildtitels. Die Rückmeldung funktioniert ohne JavaScript und bleibt unter der fixierten ACP-Navigation sichtbar. Import-Patches und ACP-Stylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Kategorie beim Öffnen der erweiterten Importwerkzeuge übernehmen

Der Link aus der Dateivorschau übernimmt die gewählte Kategorie und die Einstellung für Unterkategorien in das erweiterte Formular. Dort ist die Auswahl sichtbar, bevor der Administrator die Prüfung startet. Controller und Ansicht des Imports gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Begrenzung der Vorschau beim Serverimport erklären

Eine begrenzte Vorschau erklärt, dass sich ihre Zähler auf die sichtbaren Dateien beziehen. Die bestehende Grenze liegt bei 50 importierbaren und 50 weiteren Dateien pro Vorschau. Der Hinweis bleibt nach einem Eingabefehler oder bei belegter Schreibsperre sichtbar. Controller und Ansicht des Imports gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Auswahl beim Serverimport nach einem Titelfehler erhalten

Der ACP-Serverimport behält die ausgewählten Dateien und eingegebenen Titel, wenn ein ausgewählter Titel korrigiert werden muss. Das betroffene Feld wird markiert und der Hinweis ist für assistierende Technik mit dem Feld verknüpft. Nach der Korrektur lässt sich dieselbe Vorschau absenden. Bei einer fehlerhaften Auswahl oder einem Titelfehler weist der Server den gesamten Vorgang vor der Registrierung ab. Controller und Ansicht des Imports gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Offene Bilder nach einem Teilerfolg weiterbearbeiten

Der Stapelbeleg öffnet beim ersten offenen Bild und erhält die ursprünglichen Bildnummern. Gespeicherte Einträge erscheinen unter dem Formular mit Titel und Bearbeiten-Link. Solange Bilder offen sind, öffnet sich die Bearbeitung in einem separaten Tab. Der Editor verlinkt zurück zum selben Stapel. Der Beleg erhält die zuletzt am Server angekommenen Eingaben, auch bei Eingabefehlern und belegter Schreibsperre. Bei einem zu großen Upload führt der Link zum vorigen Beleg, weil PHP den Anfrageinhalt verworfen hat. Beleg und aktives Formular gehören zur Administratorsitzung. Der Server lehnt Schreibversuche mit einem abgelösten Ticket ab. Die aktualisierten ACP-Patches gemeinsam einspielen. [Prüfung](docs/PROJECT-STATUS.de.md)

### Bearbeiten-Link dem Bild im Stapel zuordnen

Der Screenreader-Name des Bearbeiten-Links verwendet jetzt dieselbe Bildnummer wie der Beleg. Die interne ID bestimmt weiterhin, welches gespeicherte Bild der Editor öffnet. Die aktualisierte ACP-Belegansicht einspielen. [Prüfung](docs/PROJECT-STATUS.de.md)

### Bildnummern beim erneuten Speichern eines Stapels erhalten

Wenn ein ACP-Stapel teilweise gespeichert wird, behalten die offenen Bilder ihre ursprüngliche Nummer bei der Eingabeprüfung und auf dem späteren Speicherbeleg. So kann der Administrator die Bilder dem geöffneten Stapel zuordnen. Beide aktualisierten PHP-Patches zusammen einspielen. Zuvor geöffnete Stapel lassen sich weiterhin absenden. [Prüfung](docs/PROJECT-STATUS.de.md)

### Tags auf der Bilddetailseite kompakt anzeigen

Die Detailseite bündelt Tags unterhalb der zentralen Bildinfos. Bis zu drei kurze, unterschiedliche Tags sind als Links sichtbar. Ein Aufklappelement mit Anzahl zeigt weitere Tags, auch ohne JavaScript. Lange Begriffe stehen im aufklappbaren Bereich und brechen dort innerhalb der Seite um. Bei Bildern ohne Tags entfällt der Bereich. Die Links führen weiterhin zur taggenauen Trefferliste. Detailvorlage, Tag-Ausgabe und gebautes Galeriestylesheet gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Tags in einem gemeinsamen Feld bearbeiten

Vorhandene Tags und die Texteingabe stehen in den Medienformularen von ACP und Galerie in einem Feld. Ein Tag lässt sich direkt auswählen und bearbeiten. Enter oder Komma übernimmt die Eingabe, Leerzeichen bleiben innerhalb eines Tags möglich. Einen Tag per Tastatur entfernen oder seinen Text leeren und bestätigen. Beim Wechsel zu einem anderen Tag bleibt ein geleerter Tag bis zur Bestätigung erhalten. Escape verwirft die laufende Bearbeitung. Ohne JavaScript funktioniert die kommaseparierte Eingabe. Beide versionierten Dateien der Eingabe und ihre Verweise in ACP und Galerie gemeinsam aktualisieren. [Prüfung](docs/PROJECT-STATUS.de.md)

### Bilder mit oder ohne Tags im ACP finden

„Bilder bearbeiten“ bietet einen Tag-Filter neben Bildname und Kategorie. Er zeigt alle Bilder, Bilder mit Tags oder Bilder ohne Tags. Liste und Raster nennen die Anzahl unterschiedlicher Tags pro Bild und zeigen „Keine Tags“ bei leeren Einträgen. Mehrteilige Tags zählen einmal. Leere Werte zwischen Trennzeichen zählen nicht. Der Filter bleibt beim Blättern und beim Rückweg aus der Bearbeitung aktiv. Bildliste, Ansicht und Stylesheet gemeinsam aktualisieren. Eine Datenbankmigration ist nicht nötig. [Prüfung](docs/PROJECT-STATUS.de.md)

### Medien mit genau dem gewählten Tag finden

In der modernen Galerie führt ein Tag auf der Detailseite zu Medien, die genau diesen vollständigen Tag tragen. Kurze und mehrteilige Tags sowie Satzzeichen bleiben erhalten. Die Trefferauswahl bleibt beim Blättern, Filtern und beim Rückweg aus der Detailseite aktiv. Die bestehenden Sichtbarkeitsregeln für Alben und Medien gelten auch für Tag-Treffer. Die allgemeine Textsuche behält ihre Bedienung. Die Routen-Patches für Detailseite und Suche zusammen mit Suchlogik und Formular aktualisieren. Eine Datenbankmigration ist nicht nötig. [Prüfung](docs/PROJECT-STATUS.de.md)

### Medien-Tags einheitlich benennen

Galerie und ACP nennen zugewiesene Medien-Stichwörter jetzt „Tags“. Das gilt für Upload, Bearbeitung, Moderation, Filter, den Suchbereich und die Indexpflege. Auf Spanisch heißt die Funktion „Etiquetas“. In der allgemeinen Suche steht „Suchbegriffe“. Beim Import bleibt erkennbar, dass IPTC-Stichwörter als Quelle für Tags dienen. Vorhandene Tags und Links behalten ihr Format. Sprachdateien und versionierte Oberflächendateien gemeinsam aktualisieren. Eine Datenbankmigration ist nicht nötig. [Prüfung](docs/PROJECT-STATUS.de.md)

### Kategorieentwürfe bei einem geänderten Stand erhalten

Der Editor zeigt gespeicherte und geplante Sichtbarkeit zusammen, sobald sie sich unterscheiden. Hat sich die Kategorie oder eine für ihre Platzierung relevante Sichtbarkeitsstufe geändert, bleibt der Entwurf bei der abgewiesenen Speicherung sichtbar. Der aktuelle Stand lässt sich zum Abgleich in einem neuen Tab öffnen. Der Hinweis nennt eine Oberkategorie oder Position, die inzwischen nicht mehr gewählt werden kann. Beim Speichern anderer Änderungen bleiben die seit dem Öffnen gezählten Galerieaufrufe erhalten. Kategorieansicht, Steuerung und versionierte Dateien gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Sichtbarkeit vor dem Wechsel der Oberkategorie prüfen

Der Verschieben-Dialog zeigt die bisherige Sichtbarkeit und die Stufe am gewählten Ziel. Ein Hinweis erklärt die Neuberechnung geerbter Sichtbarkeit für Unterkategorien. Ändert sich die Regel der verschobenen Kategorie oder einer Quell- oder Zieloberkategorie vor dem Speichern, fordert der Server eine neue Prüfung. Auf schmalen Bildschirmen bleiben die Dialogaktionen sichtbar, während der Inhalt scrollt. Kategorieansicht, Steuerung und versionierte Dateien gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Nach Kategorieänderungen beim richtigen Eintrag bleiben

Nach Anlegen, Bearbeiten und Verschieben nennt die Rückmeldung den Pfad der gespeicherten Kategorie. Sie führt direkt in den Baum und zur Galerie. Nach dem Anlegen steht auch der Upload für diese Kategorie bereit. „Im Baum zeigen“ legt die Zeile bei aktivem Filter frei. Aus der Bearbeitung lässt sich das gespeicherte Album in einem neuen Tab öffnen, während der Entwurf offen bleibt. Abbrechen führt bei Bearbeitung, Unterkategorie-Anlage und Löschprüfung zum betreffenden Eintrag zurück. Steuerung, Ansicht und versionierte Dateien der Kategorieverwaltung gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Die Seitengröße für Listen auf der Startseite bestätigen

Das Formular auf der Startseite benennt die Einstellung als Seitengröße für vollständige Listen. Nach dem Absenden führt der Browser zum Feld zurück und zeigt das Ergebnis an. Die Startseitenvorschauen behalten ihren Umfang. Vollständige Listen verwenden die in der Sitzung gespeicherte Größe. Die moderne Galerie prüft die Zahl und die Formularfreigabe, bevor sie die Einstellung ändert. Versionierte Galeriedateien, Kontext und Vorlagen gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Die tatsächlich verwendete Seitengröße anzeigen

Die moderne Galerie zeigt im Auswahlfeld die Größe der aktuellen Liste, auch wenn ein Link einen gültigen Wert außerhalb der konfigurierten Stufen vorgibt. Die im ACP gesetzte Standardgröße bleibt wählbar. Gibt es keine Alternative, entfällt das Auswahlfeld. Im ACP sind Schrittweite, Standardzeilen und Auswahlstufen unter „Medien pro Galerieseite“ zusammengefasst und erklärt. Bestehende Einstellungen und Links funktionieren weiterhin. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Die gewählte Ansicht bis zur letzten Albumseite beibehalten

Ein mehrseitiges Album behält Raster, kompakte Liste oder große Vorschau auch dann bei, wenn gerade nur ein Medium sichtbar ist. Im Raster bleibt die letzte Karte in einer regulären Spalte. Ein Album mit insgesamt einem Medium erhält weiterhin eine eigene große Darstellung. Die Neu-Markierung auf Albumvorschauen verwendet die einheitlichen Farben der Galerie und bleibt auf dunklem Hintergrund gut lesbar. Galeriedateien und Kopfvorlage gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Beim Verschieben einer Kategorie das Ziel finden

Der Verschieben-Dialog nutzt dieselbe Zielauswahl wie die Kategorie-Bearbeitung. Nach Name, Pfad oder ID suchen und die gewählte Oberkategorie samt Position vor dem Speichern prüfen. Die zu verschiebende Kategorie und ihre Unterkategorien sind von der Auswahl ausgeschlossen. Ein per Ziehen gewähltes Ziel lässt sich im Dialog prüfen. Die Galerie verwendet die gespeicherte Hierarchie. Kategorieansicht, Steuerung und versionierte Dateien gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Kompakte Albumzeilen neben der Lightbox-Aktion ausrichten

In der kompakten Albumansicht stehen Titel, Autor und Kommentarzahl zusammen neben der Lightbox-Schaltfläche. Kompakte Listen zeigen ein Kommentarsymbol und die Anzahl. Der Text bleibt für Screenreader verfügbar, und größere Ansichten zeigen ihn weiterhin. Lightbox-Aktionen an Medienkarten und auf Detailseiten nennen für Screenreader auch den Titel des Mediums. Gemeinsamen Medienrenderer, Kartenvorlage, gebaute Galeriestile und Kopfvorlage gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Die aktuelle Seite im kompakten ACP-Menü sichtbar halten

Beim ersten Öffnen zeigt das kompakte Verwaltungsmenü den Eintrag der aktuellen Seite. Beim erneuten Öffnen auf derselben Seite stellt es die zuletzt verwendete Scrollposition im Menü wieder her. Beim Schließen per Tastatur kehrt der Fokus zum Menüknopf zurück. Die Position der Arbeitsseite bleibt dabei erhalten. Das gemeinsame ACP-Skript aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Audio und Video nach einem Wiedergabefehler erneut starten

Die moderne Galerie zeigt den Fehler beim Player und bietet einen erneuten Versuch per Tastatur an. Die Aktion lädt dasselbe Medium von Anfang an und setzt den Fokus zurück auf den Player, wenn die Schaltfläche zuvor fokussiert war. Bei einem weiteren Fehler ist die Aktion wieder verfügbar. Wenn der Browser die Wiedergabe erst nach Betätigung seiner Play-Taste zulässt, erklärt das der Hinweis. Versioniertes Galerieskript, Stylesheet und Kopfvorlage gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Medienseiten ohne Vorschauvorlage nutzbar halten

Die moderne Galerie zeigt eine Dateikarte, wenn keine nutzbare Vorschau verfügbar ist. Sie zeigt das Format, sofern es als Kurzbezeichnung vorliegt, und unterscheidet eine fehlende Originaldatei, ein deaktiviertes Vorschauformat und ein Format ohne Vorlage. Die Karte nennt dieselbe Download-Verfügbarkeit wie die Download-Aktion. Alben und andere Vorschauansichten greifen bei fehlender Vorlage auf das Vorschaubild oder ein lokales Symbol zurück. Eine installierte eigene Vorlage hat Vorrang. JPEG nutzt die JPG-Vorlage, falls es keine eigene gibt. Gemeinsamen Medienrenderer, Galeriekontext und Dateivorlagen zusammen aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Hindernisse und übersprungene Entscheidungen bei der Freigabe anzeigen

Die Warteschlange erklärt am betroffenen Eintrag, wenn das zugewiesene Album fehlt oder eine Mediendatei oder Vorschau fehlt oder nicht unterstützt wird. Die Freigabe ist dann gesperrt. Bearbeiten, Ablehnen und Zurückstellen bleiben möglich. Der Server prüft die Verfügbarkeit vor dem Speichern erneut. Wenn ein unklarer Ausgang den Stapel anhält, nennt die Rückmeldung jede übersprungene Entscheidung mit ihrer ID. Bereits bestätigte Entscheidungen behalten ihre eigene Rückmeldung. Warteschlange, Prüfhelfer und Stylesheet gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Galerieseiten aus der Bildverwaltung gezielt öffnen

Die Bildliste verlinkt den Titel mit der Galerie, wenn der gespeicherte Eintrag für das aktuelle Administratorkonto erreichbar ist. Ausgeblendete Bilder und Einträge ohne erreichbare Galerieseite bleiben bearbeitbar. Der Editor zeigt den gespeicherten Veröffentlichungsstand und öffnet die verfügbare Galerieseite in einem separaten Tab. Der Entwurf bleibt dadurch offen. In der Galerie gelten weiterhin die Albumrechte. Bildliste, gemeinsamen Bildhelfer und Editoransicht zusammen aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Zum bearbeiteten Bild im ACP zurückkehren

Der Navigationspfad und „Abbrechen“ führen zum Bild auf der ursprünglichen Ergebnisseite zurück, auch nach dem Speichern. Der Eintrag ist umrandet und Tab führt direkt zu seiner Auswahl. Wenn das Bild nach der Bearbeitung aus den Ergebnissen fällt, bleiben die Filter erhalten. Ein Hinweis erklärt, warum das Bild auf der aufgerufenen Seite fehlt. Liste und Raster nutzen dasselbe Sprungziel. Bildliste, Bearbeitungsansicht und Stylesheet gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Stichwörter direkt hinzufügen und Änderungen nachvollziehen

Der gemeinsame Stichwort-Editor bietet eine sichtbare Aktion zum Hinzufügen neben Enter und Komma. Screenreader können Rückmeldungen zu hinzugefügten, bereits vorhandenen und entfernten Stichwörtern ausgeben. Mehrteilige Begriffe bleiben zusammen. Der Editor wartet bei Eingabemethoden auf bestätigten Text. Schaltflächen bleiben auf kleinen Bildschirmen per Touch und Tastatur erreichbar. Die kommaseparierte Speicherung und das Textfeld ohne JavaScript bleiben erhalten. Stichwort-Dateien und Einbindungen in ACP und Galerie gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Lightbox-Rückmeldungen an der ursprünglichen Seite behalten

Hinzufügen, Entfernen und Leeren führen zu einer eigenen Rückmeldung auf der ursprünglichen Seite. Die Rückmeldung bleibt verfügbar, bis die passende Zieladresse geöffnet wird. Dadurch kann eine andere Liste sie nicht vorzeitig abrufen. Wenn ein Medium außerhalb der Lightbox hinzugefügt wurde, führt ein Link in der Bestätigung direkt dorthin. Filter, Seitengröße und der Rückweg aus der Detailansicht bleiben erhalten. Lightbox-Helfer, Kopf-Patch, Kopfvorlage und gebaute Galeriestile gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Medienbewertung am Bewertungsfeld bestätigen

Nach dem Absenden öffnet die moderne Mediendetailseite den Bewertungsabschnitt und bestätigt die gespeicherte Punktzahl. Abgelehnte Anfragen zeigen den Grund und lassen das Formular erreichbar, wenn ein neuer Versuch möglich ist. Bei einem späteren Besuch zeigt der Abschnitt, ob die aktuelle Sitzung oder der Browser das Medium bereits als bewertet kennt. Der Rückweg zu Album, Suche, Rangliste und Lightbox bleibt verfügbar. Die Formularprüfung erfolgt vor dem Speichern. Die moderne Aktion bindet die Eingabe an das Medium aus der Detailadresse. Detail- und Kopf-Patches, Galeriehelfer, Vorlagen und Stile gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Im ACP zur ursprünglichen Benutzersuche zurückkehren

Kontobearbeitung, Gruppenmitgliedschaften, persönliche Rechte und Löschprüfung führen zur Suche und Ergebnisseite zurück, von der aus das Konto gewählt wurde. Die Auswahl einer Gruppe oder Kategorie erhält diesen Rückweg. Nach dem Speichern sowie bei Eingabefehlern oder Konflikten in noch gültigen Formularen bleibt der Rückweg verfügbar. Auch ein erneut geöffneter Löschbeleg führt zur ursprünglichen Suche. Wenn nach dem Löschen eine Seite leer ist, öffnet das Verzeichnis die letzte verfügbare Seite. Die Suchgültigkeit bleibt wie bisher begrenzt. Konto-, Gruppen-, Verzeichnis- und Löschmodule gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Sichtbare Medien und Unterkategorien auf Kategoriekarten anzeigen

Kategoriekarten zählen die Medien, die der Besucher öffnen darf, einschließlich erlaubter Nachfahren. Das Neu-Badge folgt derselben Berechtigungsprüfung. Ein öffentlich erreichbares Album bleibt auch bei beschränktem Medienzugriff erreichbar. Die Gesamtzahl auf der Galeriestartseite berücksichtigt die Kategorie- und Medienrechte. Direkte Links auf Unterkategorien stehen in einer Liste. Ein Link nennt die Anzahl der weiteren Unterkategorien und führt zum vollständigen Abschnitt im übergeordneten Album. Das ACP erklärt die Vorschaugrenze und den Wert 0. Vorlagen, Stile und PHP-Patches gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Direkt von der Slider-Auswahl zum Medium wechseln

Die Direktwahl im Startseiten-Slider hat einen Tabstopp. Links, Rechts, Pos1 und Ende wechseln die Vorschau. Die nächste Tab-Taste führt zum aktiven Vorschaulink. Ausgeblendete Vorschauen bleiben für Tastatur und assistive Technik inaktiv. Ein festes SVG zeigt Start und Pause. Die Aktion ist in der Sprache der Oberfläche beschriftet. Ohne Skripte bleiben Vorschau und Link verfügbar. Startseiten- und Kopfvorlage gemeinsam mit den Galeriedateien aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Leere Galeriesuchen direkt korrigieren

Die Suche unterscheidet fehlende Kriterien, ein nicht verfügbares Album und eine Suche ohne Treffer. Wenn sich die Suche verfeinern lässt, öffnet sich das Formular mit den gewählten Kriterien zur direkten Korrektur. Die Profilsuche erkennt unverfügbare Konten und erreichbare Profile ohne sichtbare Medien. Bei einer gefilterten Profilsuche lassen sich die Kriterien für dasselbe Profil zurücksetzen oder eine neue Suche in der ganzen Galerie starten. In diesen Leerzuständen blendet die Galerie die Seitengröße und das kontextfremde Zufallsbild aus. Suchroute, Vorlagen, Renderer und Galeriestile gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Gemeinsame Ersatzansicht für Beiträge ohne Vorschaubild

Medienkarten, Ranglisten und Spotlights zeigen lokale Symbole für Bild, Audio, Video, Archiv oder Datei, wenn kein nutzbares Vorschaubild vorliegt. Die Dateidetailseite verwendet dieselbe Symbolgestaltung. Vorschaulinks behalten den Namen des Beitrags für assistive Technik. Das Symbol bleibt im vorgesehenen Vorschaubereich und funktioniert ohne Skripte. Den gemeinsamen Renderer, die betroffenen Vorlagen, den Galeriekopf und die gebauten Galerieelemente gemeinsam aktualisieren. Das Datenbankschema bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Medientyp in Galerievorschauen erkennen

Audio, Video und bekannte Dateiformate erhalten eine kompakte Kennzeichnung auf Medienkarten, in Ranglisten und im Spotlight auf Startseite und Albumseiten. Die Hauptaktion im Spotlight führt mit einer zum Medientyp passenden Beschriftung zur Detailseite. Sie ist auch bei einem einzelnen Beitrag und ohne Skripte verfügbar. Die Kennzeichnung beschreibt den gespeicherten Typ. Wiedergabe, Download und Sichtbarkeit richten sich weiterhin nach Medium und Kategorierechten. Den gemeinsamen Renderer, Startseiteneinstieg, Vorlagen, Skript und gebauten Stil gemeinsam aktualisieren. Der Galeriekopf verwendet die neuen Prüfsummen, um das passende Skript und Stylesheet zu laden. Das Datenbankschema bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Medien eines bestimmten Profils ansehen

Der Medienlink im öffentlichen Profil verwendet die Konto-ID. Die Ergebnisliste nennt den Autor und führt zurück zum Profil. Filter für Stichwörter, Alben und neue Medien behalten den Profilbezug ebenso wie der Rückweg aus einer Mediendetailseite. Links mit Konto-ID funktionieren nach einer Umbenennung weiter. Bei nicht verfügbaren Profilen bleibt die Liste leer. Im Autorenkatalog entfällt die galerieweite Zufallsvorschau. Die allgemeine Namenssuche unterstützt weiterhin Platzhalter. Trefferzahl und Raster berücksichtigen dieselbe Kategoriezuordnung. Profil- und Suchroute, gemeinsame Filterung und Galerievorlagen zusammen aktualisieren. Das Datenbankschema bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Rückmeldung direkt an der Medienaktion anzeigen

Die Formulare für Import, Vorschaubilder und Größenänderungen melden den Versand und fangen weitere Auslösungen auf der wartenden Seite ab. Die bisherige Fortschrittsadresse erklärt, wo das Ergebnis erscheint, und verlinkt auf die Mediathek. Das jeweilige Werkzeug liefert sein eigenes Ergebnis. Die Formulare lassen sich auch ohne JavaScript absenden. Route, drei Formulare und gemeinsame ACP-Dateien zusammen aktualisieren. Das Datenbankschema bleibt unverändert. [Prüfung](docs/PROJECT-STATUS.de.md)

### Datenbanksicherungen im ACP erstellen und prüfen

Galerietabellen und bei Bedarf Gzip-Komprimierung auswählen. Die Übersicht zeigt Datum und Größe jeder Sicherung sowie Aktionen zum Herunterladen und zur SQL-Vorschau. Wiederherstellung und Löschen haben eigene Bestätigungen, die an den geprüften Dateistand gebunden sind. Beim Export werden die ausgewählten Tabellen gemeinsam gegen Schreibzugriffe gesperrt. Die Wiederherstellung prüft die Vollständigkeit des Archivs, lädt die Datensätze in vorbereitete Tabellen mit dem installierten Schema und sichert den vorherigen Stand separat. Beim Upgrade einen privaten Speicherordner außerhalb des Webroots einrichten. Vorhandene SQL-Dateien lassen sich dorthin verschieben und dann ansehen oder herunterladen. Das ACP stellt vollständige 4cms-Exporte mit Abschlussprüfsumme wieder her. Bei aktivem Galerie-Cache führt die Rückmeldung zur bestehenden Cache-Verwaltung. Medien und Konfiguration separat sichern. Eine bestehende Datenbank benötigt keine Schemaänderung. [Prüfung und Einrichtung](docs/PROJECT-STATUS.de.md)

### Nach einem fehlgeschlagenen Download weiterkommen

Die moderne Galerie erklärt gesperrte, fehlende oder fehlgeschlagene Downloads und führt zur sichtbaren Medienseite oder zur passenden Leuchtkasten-Seite zurück. Lokale Downloads von Nicht-Administratoren zählen, sobald die Dateien zur Übergabe bereitstehen. HEAD-Abfragen lassen den lokalen Zähler unverändert. Leuchtkasten-ZIPs verwenden dieselben Berechtigungen wie die Sammlung, erhalten Unicode-Dateinamen und unterscheiden doppelte Namen. Überschreitet eine Datei das Limit für das Erstellen eines ZIPs, kann sie mit entsprechender Berechtigung weiterhin einzeln heruntergeladen werden. Download-Einstieg, ZIP-Schreiber, Hinweise und Leuchtkasten gemeinsam aktualisieren. Das Datenbankschema bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### E-Mails vor dem Versand im ACP prüfen

Eine Nachricht verfassen und aktive Konten auswählen, die E-Mails von Administratoren erlauben. Die Empfängerauswahl beginnt leer. Filtern erhält die Auswahl und den Entwurf. Die Vorschau zeigt den genauen Nachrichtentext und die Empfängerkonten. Vor dem Versand werden E-Mail-Einstellung und Adresse erneut geprüft. Das Galerie-Postfach ist als Empfänger sichtbar. Weitere ausgewählte Adressen stehen in BCC. Die Rückmeldung zeigt, ob der Maildienst die Nachricht angenommen hat oder ob seine Annahme unbestätigt ist. Die gemeinsame Formularprüfung weist falsch formatierte Token zurück. E-Mail-Einstieg, Verarbeitung, Ansicht und Formularprüfung gemeinsam aktualisieren. Das Datenbankschema bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Abmelden aus dem Galeriemenü

Angemeldete Besucher können die Abmeldebestätigung im Galeriemenü öffnen. Beim Abbrechen bleibt die Sitzung aktiv. Galerie und ACP verlangen einen geschützten Formularversand und führen zur jeweiligen Start- oder Anmeldeseite zurück. Alte ACP-Abmeldelinks öffnen die Bestätigung. Die Online-Liste entfernt die Sitzung des abgemeldeten Browsers und behält andere Sitzungen desselben Kontos. Sitzungscode, Galerie-Route und Vorlagen sowie Dateien der ACP-Anmeldung gemeinsam aktualisieren. Das Datenbankschema bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Verlässliche Bild- und Kommentarfeeds

Die RSS-Links auf Startseite, Album und Detailseite übernehmen die gewählte Sprache. Die Feeds verwenden UTF-8-XML, erhalten die bisherigen Beitragskennungen und verlinken Kommentare beim jeweiligen Eintrag und Album. Feedreader erhalten Vorschaudaten für geprüfte lokale Vorschaubilder. Bei externen, fehlenden oder nicht prüfbaren Vorschauen entfällt der Anhang. Bei ausgeblendeter E-Mail-Adresse liefert der Feed den Anzeigenamen separat. Beschreibungen erscheinen als Textzusammenfassung. Ist eine Diskussion unerreichbar, liefert der Feed ein gültiges leeres Dokument. RSS-Route, XML-Ausgabe, gemeinsamen Galeriekontext und Galerievorlagen gemeinsam aktualisieren. Das Datenbankschema bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Galeriedateien im ACP prüfen

Die Dateiprüfung zeigt den Zustand von Original und Vorschau getrennt. Kategorie, Unterkategorien, Start-ID und Anzahl pro Durchgang sind wählbar. Externe Linkprüfung und automatisches Fortfahren sind optional. Der Bericht verlinkt den Bildeditor und die öffentliche Detailseite. Bestätigte lokale Fehlbefunde lassen sich zur vorhandenen Bild-Löschbestätigung übergeben. Wurde eine Datei wiederhergestellt oder eine Referenz geändert, verfällt die Auswahl. Die Prüfung verändert keine Bilddatensätze und löscht keine Dateien. Plugin-Einstieg, Prüfregeln, Bericht und Löschbestätigung gemeinsam aktualisieren. Das Datenbankschema bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Einzelne Schlagwortänderungen im ACP prüfen

Das Werkzeug für alte Schlagwörter zeigt gespeicherten und umgewandelten Wert nebeneinander. Die Vorschau listet mögliche durch Leerzeichen getrennte Einträge. Bilder müssen einzeln ausgewählt und die Änderung muss bestätigt werden. Felder mit Kommas werden ausgelassen. Bestätigte Änderungen aktualisieren gespeicherte Schlagwörter und Suchverknüpfungen gemeinsam. Eine veraltete Auswahl muss erneut geprüft werden. Plugin-Einstieg, Formular und gemeinsames Suchindex-Modul gemeinsam aktualisieren. Das Datenbankschema bleibt gleich. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Suchindex-Wartung im ACP

Die Übersicht zeigt die gespeicherten Suchbegriffe und Bildverknüpfungen und verlinkt direkt zur Galeriesuche. Die Aktualisierung kann auf eine Kategorie mit optionalen Unterkategorien, eine Start-ID und eine begrenzte Stapelgröße eingestellt werden. Jeder Durchgang setzt nach der zuletzt verarbeiteten Bild-ID fort, auch bei Lücken in der Nummerierung. Die automatische Fortsetzung ist optional und lässt sich anhalten. Das Leeren verlangt eine eigene Bestätigung und macht ausstehende Durchgänge auch in anderen Sitzungen ungültig. Plugin-Einstieg, Handler, Ansicht und Skript gemeinsam aktualisieren. Die vorhandene Einstellungstabelle speichert eine interne Kennung für den Indexstand. Das Datenbankschema bleibt gleich. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Cache-Wartung im ACP

Die Cache-Seite zeigt, ob die Zwischenspeicherung aktiv ist und wie viele Galeriedateien sie erkannt hat. Das Leeren erfolgt über eine geschützte Aktion auf dieser Seite. Das Ergebnis nennt die Anzahl entfernter Dateien und fehlgeschlagener Löschungen. Erfasst werden die regulären Cachedateien von 4images für Seiten und Kategoriedaten. Andere Dateien, versteckte Einträge, Verzeichnisse und symbolische Links bleiben erhalten. Cache-Einstieg und ACP-Modul gemeinsam aktualisieren. Jede Installation benötigt ein eigenes Cache-Verzeichnis. Es ist keine Datenbankänderung erforderlich. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### PHP-Dateilimit am betroffenen Upload-Feld anzeigen

Lehnt PHP eine einzelne Datei wegen ihrer Größe ab, nennen Galerie-Upload, ACP-Stapelanlage und Bildbearbeitung die genaue Servergrenze am Bild- oder Vorschaufeld. Der Stapel öffnet den ersten fehlerhaften Eintrag. Texteingaben bleiben erhalten. Abgelehnte Ersatzdateien verändern gespeicherte Dateien nicht. Das ausdrückliche Löschen einer Vorschau folgt weiterhin dem vorhandenen Bearbeitungsablauf. Upload-Handler, Galerievorlage und gebaute CSS-Datei gemeinsam aktualisieren. Es ist keine Datenbankänderung erforderlich. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Erneuter Versuch nach Überschreiten des Upload-Limits

Die Stapelanlage und Bildbearbeitung im ACP zeigen eine 413-Seite, wenn PHP eine zu große Anfrage verwirft. Der Rücklink zur Stapelanlage übernimmt Anzahl und Startkategorie. In der Bildbearbeitung führt er zum selben Bild und berücksichtigt den bisherigen Listenkontext, solange er verfügbar ist. Die moderne Galerie erklärt, dass Dateiauswahl und Bilddaten erneut eingegeben werden müssen. Die Rücklinks öffnen reguläre Seiten mit den dort geltenden Zugriffsprüfungen. Bildroute, Upload-Ansichten und Fehlermodul gemeinsam aktualisieren. Es ist keine Datenbankänderung erforderlich. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Rückmeldung beim Absenden von Bildern

Die Stapelanlage im ACP und der Upload der modernen Galerie melden nach der Formularprüfung durch den Browser, dass das Formular übermittelt wird und das Ergebnis folgt. Das Formular verwendet weiterhin seine reguläre Übermittlung, Prüfung und Ergebnisanzeige, auch bei deaktiviertem JavaScript. Bei der Rückkehr über den Browserverlauf verschwindet die Statusmeldung. Upload-Formulare und gemeinsames Skript zusammen aktualisieren. Das Datenbankschema bleibt gleich. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### PHP-Umgebung im ACP auf einen Blick

Der PHP-Eintrag öffnet eine responsive Übersicht über die aktive PHP-Version, die Server-Schnittstelle, Speicher- und Uploadgrenzen sowie relevante Erweiterungen. Administratoren können den vollständigen nativen PHP-Bericht bewusst in einem neuen Tab öffnen. Beim normalen Seitenaufruf bleibt es bei der Übersicht. PHP-Einstieg und Laufzeitmodul gemeinsam aktualisieren. Die Datenbankstruktur und PHP-Konfiguration bleiben unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Dateien in der modernen Galerie anzeigen und MP3 abspielen

PDF, PPT, ZIP, MIDI, RealMedia und Flash haben jetzt eine Dateikarte in der modernen Galerie. Sie zeigt das Format, ein vorhandenes lokales Vorschaubild und die Verfügbarkeit des Downloads. Kann die Galerie eine Vorschau nicht laden, erscheint ein entsprechender Hinweis. Fehlt das lokale Original und gibt es kein Alternativziel, entfallen die Download-Aktionen. Vorhandene Dateien bleiben mit dem aktuellen Downloadrecht abrufbar, wenn ihr Vorschauformat deaktiviert wurde. MP3 verwendet denselben Browser-Player wie WAV. Downloadrecht, Downloadroute und die Liste zugelassener Uploadformate gelten weiter. Das Update ersetzt die geprüften Originalvorlagen als Gruppe. Bei angepassten Vorlagen stoppt die Installation zur Prüfung. Die klassischen Vorlagenfamilien behalten ihre bisherige Darstellung. Die Datenbankstruktur bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Nach der Kommentarmoderation zur Diskussion zurückkehren

Bei eigenen Bildern springen Abbrechen und Speichern zum Kommentar zurück. Album, Suche, Rangliste oder Leuchtkasten bleiben als Einstieg erhalten. Nach dem Löschen führt die Bestätigung zur Diskussion. Auch wenn der bearbeitete Kommentar inzwischen entfernt wurde, öffnet sich die Diskussion. Sind Kommentare nicht mehr verfügbar, führt der Link zum sichtbaren Bild oder zu einer zugänglichen Galerieansicht. Detail-Patch und Bearbeitungsmodule gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Beim Bearbeiten oder Löschen eigener Bilder den Galerie-Einstieg behalten

Abbrechen, Eingabefehler und die Speicherbestätigung behalten Albumseite und Seitengröße, die Suche, den Ranglistenfilter oder die Leuchtkastenseite bei. Nach einer Löschung verlinkt die Bestätigung die ursprüngliche Liste. Die Liste berücksichtigt ihre aktuellen Seitengrenzen. Ist die ursprüngliche Suche abgelaufen, führt der Rückweg nach einer Löschung zum Album. Die Speicherbestätigung bietet einen Bildlink, wenn das Bild weiterhin sichtbar ist. Die Beschriftung nennt das jeweilige Ziel. Detail-Patch, Galeriekontext und Bearbeitungsmodule gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Nach einer E-Card zur ursprünglichen Galerieansicht zurückkehren

Der Rücklink in Formular, Vorschau und Versandbestätigung öffnet die Bilddetailseite mit ihrem bisherigen Einstieg. Von dort bleiben Albumseite und Seitengröße, Suchergebnisse, Ranglistenfilter oder Leuchtkastenseite erreichbar. Ist die Suche abgelaufen, öffnet sich die Bilddetailseite ohne Suchbezug. Die E-Card und E-Mail für den Empfänger behalten ihre bisherigen Links. Galeriekontext, Detailvorlage und E-Card-Module gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. [Prüfnachweise](docs/PROJECT-STATUS.de.md)

### Versandbestätigungen für E-Cards getrennt halten

Für jede erfolgreich versendete E-Card gibt es eine eigene Bestätigung in der Sitzung des Absenders. Eine zweite Karte in einem anderen Tab überschreibt die erste Bestätigung nicht mehr. Die Vorschau bietet einen beschrifteten Rückweg zum Bild und mindestens 44 Pixel hohe Schaltflächen. Ist das Bild inzwischen nicht mehr sichtbar, zeigt die Bestätigung weiterhin den erfolgreichen Versand und blendet den Bildlink aus. E-Card-Route, Hilfsfunktionen, Eingabe- und Vorschauvorlagen sowie Galerie-Stylesheet gemeinsam aktualisieren. Die Datenbankstruktur bleibt unverändert. Die Prüfnachweise stehen im [Projektstatus](docs/PROJECT-STATUS.de.md).

### Bilder direkt aus einer Rangliste im Leuchtkasten speichern

Mitglieder können ein Bild direkt auf seiner Ranglistenkarte im Leuchtkasten speichern oder daraus entfernen. Kennzahl und Album bleiben nach der Aktion ausgewählt. Wurde der Zugriff auf das Album entzogen, zeigt die Galerie die ungefilterte Rangliste derselben Kennzahl und belässt die Auswahl im Leuchtkasten. In kompakten Ansichten hat die beschriftete Symbolschaltfläche eine 44 Pixel große Bedienfläche. Controller und Karte der Rangliste, Galeriekontext, Leuchtkasten und Galerie-Stylesheet gemeinsam aktualisieren. Die Datenbank bleibt beim Update unverändert. Laufzeit- und Browserprüfungen stehen im [Projektstatus](docs/PROJECT-STATUS.de.md).

### Suchtreffer beim Speichern im Leuchtkasten beibehalten

Wer ein Bild aus der Suche oder aus „Neue Bilder“ im Leuchtkasten speichert oder entfernt, kehrt zu denselben Treffern, derselben Seitengröße und derselben Seite zurück. Hat eine neuere Suche die Ergebnisse ersetzt, öffnet die alte Aktion das Suchformular mit einem Hinweis. Die gespeicherten Bilder bleiben dabei unverändert. Derselbe Rückweg gilt für Suchkarten, die während einer Aktualisierung offen bleiben. Suchintegration und Leuchtkasten-Helfer werden gemeinsam aktualisiert. Eine Datenbankänderung ist dafür nicht nötig.

### Albumseite und Seitengröße beibehalten

Seitenlinks und Bildlinks eines Albums führen die Seitengröße mit. Eine Änderung in einem anderen Tab verändert diese Treffer dadurch nicht. Navigationspfad, Nachbarbilder und Detailformulare behalten den Albumkontext, auch wenn ein Mitglied ein Bild im Leuchtkasten speichert oder daraus entfernt. Ist die angeforderte Seite nicht mehr verfügbar, richten sich Links und Rückwege nach der tatsächlich angezeigten ersten Seite. Kategorie- und Detailintegration werden gemeinsam mit den Helfern für Galeriekontext und Leuchtkasten aktualisiert. Eine Datenbankänderung ist dafür nicht nötig.

### Zur richtigen Trefferliste veröffentlichter Medien zurückkehren

Beim Bearbeiten veröffentlichter Medien und beim Öffnen der Löschvorschau bleiben Filter, Sortierung und Seite erhalten. Die Bearbeitung behält den Rückweg bei Eingabefehlern und nach dem Speichern. Bestätigung und Ergebnis beim Löschen einzelner oder mehrerer Medien führen zur Liste zurück, in der die Auswahl begann. Das gilt auch, wenn in einem zweiten Tab eine andere Suche geöffnet wird. Direktaktionen außerhalb der Liste führen zur allgemeinen Medienübersicht. Listen-, Bearbeitungs- und Löschmodule werden mit ihren Ansichten gemeinsam aktualisiert. Eine Datenbankänderung ist dafür nicht nötig.

### Freigabeergebnisse der jeweiligen Warteschlange zuordnen

Jede gespeicherte Freigabeentscheidung und jede Bearbeitung eines offenen Mediums erhält eine einmalige Ergebnismeldung. Zwei geöffnete Tabs zeigen damit jeweils ihr eigenes Ergebnis samt Galerielink, sofern eine Freigabe bestätigt wurde. Beim Öffnen, Korrigieren, Verlassen oder Speichern der Bearbeitung bleiben Kategorie, Sortierung, Seitengröße und Seite der Warteschlange erhalten. Die Speicherbestätigung nennt den aktualisierten Eintrag. Warteschlange und Bearbeitungsmodul werden zusammen aktualisiert. Eine Datenbankänderung ist dafür nicht nötig.

### Freigegebene Uploads direkt in der Galerie öffnen

Die Upload-Bestätigung erklärt, dass die Prüfung noch aussteht und freigegebene Medien den Sichtbarkeitsregeln der Kategorie folgen. Nach erfolgreicher Freigabe verlinkt das ACP die neu veröffentlichte Detailseite, solange das Medium aktiv und für den Administrator sichtbar ist. Ist die Veröffentlichung bestätigt, kann der Link auch neben einem Hinweis zur Dateibereinigung oder zum Suchindex erscheinen. Ausstehende, abgelehnte und unbestätigte Einträge erhalten keinen Veröffentlichungslink. Beide Freigabemodule sowie Upload-Helfer und Bestätigungsvorlage der Galerie werden zusammen aktualisiert. Eine Datenbankänderung ist dafür nicht nötig.

### Rückkehr zur gefilterten Kommentarliste

Nach Speichern, Abbrechen oder bestätigtem Löschen führt das ACP zur Kommentarliste mit denselben Filtern, derselben Sortierung und derselben Seite zurück. Leert das Löschen die letzte Seite, erscheint die letzte noch verfügbare Seite. Zwei unterschiedliche Suchen können in getrennten Tabs offen bleiben. Aus der Galerie öffnet sich weiterhin das Formular für den einzelnen Kommentar. Von dort führt der Rückweg zur allgemeinen Kommentarliste. Beide ACP-Kommentarmodule werden zusammen aktualisiert. Die Aktualisierung erfordert keine Datenbankänderung. Prüfnachweise stehen im Projektstatus.

### Direkte Links zwischen Kommentarmoderation und Galerie

Kommentarliste, Bearbeitungsformular und Löschvorschau im ACP zeigen das zugehörige Bild und verlinken den einzelnen Galeriekommentar, wenn die Diskussion für den Administrator erreichbar ist. Kommentare zu inaktiven oder fehlenden Bildern und zu deaktivierten Diskussionen bleiben im ACP verwaltbar. Der Link bleibt auch bei Eingabefehlern im Formular verfügbar. Beide ACP-Kommentarmodule werden zusammen aktualisiert. Die Aktualisierung erfordert keine Datenbankänderung. Prüfnachweise stehen im Projektstatus, die Voraussetzungen zur Veröffentlichung oben.

### Rückmeldung am Kommentarformular und am gespeicherten Beitrag

Bei Eingabe- und Speicherfehlern führt die modernisierte Galerie zurück zum Kommentarformular. Die Meldung steht direkt am erhaltenen Entwurf. Nach erfolgreichem Speichern öffnet die Galerie den neuen Kommentar und zeigt dort einmalig die Bestätigung. Das Bild und der Rückweg zu Suche, Rangliste oder Leuchtkasten bleiben erhalten. Die Detailintegration, beide Kommentarvorlagen sowie Galeriekontext und Stylesheet werden zusammen aktualisiert.

### Kommentarrechte in Galerie und ACP

In der modernisierten Galerie werden zum Schreiben sowohl das Lese- als auch das Schreibrecht für Kommentare benötigt. Im ACP steht diese Abhängigkeit direkt am Schreibrecht der Kategorie. Wird das Leserecht zwischen Öffnen und Absenden entzogen, weist die Galerie das Formular zurück. Beim Speichern wird außerdem geprüft, ob das Bild noch aktiv ist und zu dem Album gehört, dessen Rechte geprüft wurden. Detailintegration und Kategorieansicht werden zusammen aktualisiert.

### Sichtbarkeit und Kommentare mit Kontrollkästchen

Die Bildbearbeitung im ACP und jeder Eintrag der Stapelanlage verwenden Kontrollkästchen für Sichtbarkeit und Kommentare. Im Galerie-Editor für eigene Bilder ist die Kommentaroption ebenfalls ein Kontrollkästchen. Gesetzte und leere Kästchen werden auch ohne JavaScript übermittelt und erst beim Speichern wirksam. Die Albumrechte gelten weiterhin. Ohne Häkchen ist die öffentliche Diskussion ausgeblendet. Vorhandene Kommentare bleiben gespeichert. Die ACP-Ansichten, das Galerieformular mit seinem Controller und das gebaute Galerie-Stylesheet werden zusammen aktualisiert.

### Rückweg zur Rangliste beim Blättern und Speichern

Die Vorschauen für das vorherige und nächste Medium geben die geprüfte Ranglistenauswahl an die geöffnete Detailseite weiter. Wer dort einen Eintrag im Leuchtkasten speichert oder entfernt, kehrt mit derselben Auswahl zur Detailseite zurück. Über Rücklink und Navigationspfad lässt sich die gewählte Kennzahl mit oder ohne Albumfilter wieder öffnen. Die Detailintegration und der Leuchtkasten-Helfer werden zusammen aktualisiert.

### Datumsprüfung für wartende Bilder

Beim Speichern der Metadaten bleibt der ursprüngliche Zeitstempel erhalten, wenn das angezeigte Datum und die Uhrzeit unverändert sind. Das gilt auch für die doppelte Stunde am Ende der Sommerzeit. Ein ungültiges Datum, eine übersprungene Ortszeit oder ein Datum außerhalb des Datenbankbereichs wird direkt am Feld markiert. Das Formular behält das eingegebene Datum und die übrigen Texteingaben. Der übersetzte Hinweis erklärt, dass ein leeres Datum die aktuelle Zeit verwendet. Editor und Speicherlogik werden zusammen aktualisiert. Die Datenbank braucht keine Änderung.

### Einzeln entfernbare Stichwörter in Medienformularen

Die Bearbeitung veröffentlichter und wartender Bilder, jeder Eintrag in der Stapelanlage, der Galerie-Upload und die Bearbeitung eigener Bilder nutzen dieselbe Stichworteingabe. Enter oder Komma fügt ein einzeln entfernbares Stichwort hinzu. Eingefügte Listen werden an Kommas und Zeilenumbrüchen getrennt. Leerzeichen bleiben innerhalb eines Begriffs erhalten. Beim Speichern wird auch ein noch offener Eintrag übernommen. Ohne JavaScript bleibt das kommaseparierte Textfeld verfügbar.

Die Eingabe sendet bei unveränderter Stichwortliste den ursprünglichen Formularwert, und der Server wendet seine bisherige Normalisierung an. Direkte Galerie-Uploads und Änderungen an eigenen Bildern erfassen kommaseparierte Mehrwortbegriffe einzeln im Suchindex. Bestehende Einträge lassen sich über „Suchindex neu erstellen“ im ACP aktualisieren. Die gemeinsamen Browser-Dateien, die Vorlagen und beide PHP-Helfer für den Suchindex werden zusammen aktualisiert. Das Datenbankschema bleibt gleich.

### 4cms-Entwicklungsversion in den Fußzeilen

Galerie und Verwaltung kennzeichnen 4cms als Entwicklungsversion und zeigen den eigenen Copyright-Hinweis für Sunny C. Die Angabe steht getrennt von der installierten 4images-Version. Die Galerie behält den Originalhinweis und das Copyright von 4images. Die gemeinsame Kennzeichnung ist auf Deutsch, Englisch und Spanisch verfügbar und wird mit beiden Fußzeilen installiert. Die Datenbank braucht keine Änderung.

### Pfeile und aktive Vorschau im Startseiten-Slider

„Vorheriges Bild“ und „Nächstes Bild“ verwenden mittig ausgerichtete Pfeil-Icons mit übersetzten Beschriftungen. Auf breiten Bildschirmen markieren eine dezente Hintergrundfläche und ein kurzer Strich die aktive Vorschau. Der Tastaturfokus hat einen eigenen Ring. Die Auswahlmarkierung bleibt auch im Modus für erzwungene Farben sichtbar. Die kompakte Ansicht behält ihre Positionspunkte.

Nach einer Sicherung die Galerie-Startseitenvorlage und das Stylesheet gemeinsam aktualisieren. Die Datenbank braucht keine Änderung.

### Navigationspfade und Navigationseinstellungen im ACP

Die Verwaltung kennzeichnet die aktuelle Ansicht in einem benannten Navigationspfad. Kategorie-Editor, Unterkategorie-Formular und Löschbestätigung verlinken die gespeicherte Hierarchie. Nach einer abgelehnten Änderung zeigt der Pfad weiterhin die gespeicherte Kategorie und ihr Oberalbum. Der Bildeditor nennt den Datensatz. Beim Löschen von Bildern führt der Pfad zur gefilterten Bildliste zurück.

Das Trennzeichenfeld wurde aus dem Navigationsformular, der Einstellungssuche und den akzeptierten Formularfeldern entfernt. Die Trenner gehören zu den Stylesheets. Der vorhandene Datenbankwert bleibt für separat ausgewählte klassische Vorlagen erhalten. Nach einer Sicherung Verwaltung, betroffene Ansichten, Einstellungen und Stylesheet gemeinsam aktualisieren. Das Datenbankschema braucht keine Änderung.

### Automatische Navigationspfade in der Galerie

Die Galerie zeigt einen geordneten Pfad zur aktuellen Seite mit einheitlichen Pfeiltrennern. Albumpfade verlinken erreichbare Oberalben. Mediendetails führen zur ursprünglichen Albumseite, Suche, Rangliste oder zum Leuchtkasten zurück. Beim Upload aus einem Album erscheint dessen Pfad. Der allgemeine Upload beginnt bei der Galerie. Die Startseitenvorlage kommt ohne den ungenutzten Platzhalter für den Navigationspfad aus.

Nach einer Sicherung Galerie-Controller, Vorlagen und Stylesheet gemeinsam aktualisieren. Die Datenbank braucht keine Änderung. Die Trennzeichen-Einstellung gilt weiterhin für ältere Vorlagen. Die Tests decken verschachtelte Alben, verborgene Ranglistenbereiche, Seitennummern, übersetzte Pfade und die bestehenden Rückwege zur Suche und zum Leuchtkasten ab.

### Zeilenumbruch beim Neu-Badge im Spotlight

Ein einzelnes Neu-Badge hat jetzt denselben Platz wie ein Badge neben einer Bewertung. Die mitgelieferten Beschriftungen bleiben einzeilig. Im breiten Spotlight-Layout ist die Badge-Zeile an der Überschrift ausgerichtet. Für die Korrektur das Galerie-Stylesheet aktualisieren. Die Datenbank braucht keine Änderung.

### Bewertungen auf hervorgehobenen Bildern und in weiteren Ranglisten

Der Startseiten-Slider und einzelne Zufallsbilder zeigen den Durchschnitt direkt auf dem Bild. Wenn vorhanden, steht das Neu-Badge daneben. Die Ranglisten für Aufrufe und Downloads zeigen eine gültige Bewertung bei der Hauptkennzahl. Die gewählte Sortierung bleibt erhalten. Eine Bewertung braucht mindestens eine Stimme und einen Wert innerhalb der Galerieskala. Die Ranglisten für Bewertungen und Stimmen zeigen ihre Kennzahlen weiterhin jeweils einmal.

Nach einer Sicherung das Stylesheet, beide Vorlagen für hervorgehobene Bilder und die Ranglistenausgabe gemeinsam aktualisieren. Die Datenbank braucht keine Änderung. Die Testdaten decken die hervorgehobene Vorschau, die Rangfolge und das Ausblenden von Werten ohne Stimmen oder außerhalb der Skala ab.

### Rückweg von der Mediendetailseite zum Leuchtkasten

Eine aus dem Leuchtkasten geöffnete Mediendetailseite zeigt einen beschrifteten Rücklink. Seite und Seitengröße bleiben beim Blättern zwischen Bildern, Bewerten, Kommentieren und Entfernen aus dem Leuchtkasten erhalten. Fällt beim Entfernen die letzte Seite weg, öffnet der Rücklink die letzte Seite mit Einträgen. Nach dem Entfernen des letzten Eintrags bleibt der Rücklink sichtbar. Die Detailseite zeigt dann keine gespeicherten Nachbarn mehr.

Nach einer Sicherung Leuchtkasten, gemeinsame Bildausgabe, Seitengrößenlogik, Detailseite und betroffene Vorlagen zusammen aktualisieren. Die HTTP-Prüfung deckt Gästesicht, Anmeldung, eine Bewertung, Entfernen von Seite drei und Entfernen des letzten Eintrags ab. Sichtbarkeits- und Downloadrechte bestimmen weiterhin den Zugriff.

### Rückweg von der Mediendetailseite zu neuen Bildern oder zur Suche

Bilder, die über „Neue Bilder“ oder eine Suche geöffnet wurden, haben jetzt einen beschrifteten Rücklink. Ergebnisseite, Seitengröße und Sprache bleiben beim Blättern zwischen Bildern, Bewerten und Kommentieren erhalten. Ersetzt eine neue Suche die gespeicherten Kriterien, führen alte Rück- und Blätterlinks mit einem Hinweis zum Suchformular. Die Galerie verwendet beim Anzeigen der Treffer die aktuellen Zugriffsrechte.

Nach einer Sicherung Galeriekontext, gemeinsame Bildausgabe, Such- und Detailseite sowie ihre Vorlagen gemeinsam aktualisieren. Die Prüfung deckt Blättern, eine geänderte Seitengröße im zweiten Tab, alte Links, eine Bewertung und die Validierung eines Kommentars ab.

### Systemdarstellung ohne JavaScript in Verwaltung und Einrichtung

Die Verwaltung, der Archivassistent und der Installer folgen jetzt der Systemdarstellung, wenn JavaScript nicht verfügbar ist. Dieselben Hell- und Dunkelfarben gelten für Seiten, Navigation, Formularfelder und Bildstatus. Mit JavaScript stehen weiterhin System, Hell und Dunkel zur Auswahl. Die gespeicherte Auswahl bleibt wirksam.

Nach einer Sicherung die Stylesheets von Verwaltung, Einstellungen, Bildliste und Einrichtung gemeinsam aktualisieren. Die Bedienelemente verwenden weiterhin Tabler als Grundlage. Die Browserprüfungen decken beide Systemdarstellungen, gemeinsame Bedienelemente und die ausdrückliche Auswahl ab.

### Eigener Statistikbereich in der Bildbearbeitung

Sichtbarkeit und Kommentare haben einen eigenen Bereich. Aufrufe, Downloads, Bewertung und Stimmen stehen im zunächst eingeklappten Abschnitt „Statistik und Bewertung“. Ein Hinweis zeigt auch nach dem Zuklappen an, dass alle vier Werte zum Speichern ausgewählt sind. Bei einem Fehler im Statistikbereich öffnet sich der Abschnitt mit einem Hinweis am betroffenen Feld. War die Speicherauswahl gültig, bleiben die eingegebenen Statistikwerte sichtbar. Das Bewertungsfeld erklärt die Skala der öffentlichen Galerie.

Nach einer Sicherung die Ansicht und das Stylesheet der Bildbearbeitung gemeinsam aktualisieren. Berechtigungen, ausdrückliche Auswahl zum Speichern und Revisionsprüfung regeln weiterhin Änderungen an den Zählern. Der Browsertest prüft den Abschnitt per Tastatur und ohne JavaScript. Die HTTP-Prüfung deckt ungültige Werte, Änderungen an den Bilddaten und veraltete Statistikwerte ab.

### Vergleichbare Bewertungen in der öffentlichen Galerie

Bildkarten und hervorgehobene Vorschauen zeigen eine Bewertung, sobald Stimmen vorliegen und der Wert zur Galerieskala passt. Die Mediendetailseite erklärt, wenn eine Bewertung nicht verfügbar ist, und nennt weiterhin die Stimmenzahl. Die Bewertungsrangliste vergleicht gültige Durchschnitte. Die Rangliste nach Stimmen zählt weiterhin alle abgegebenen Stimmen. Eine Auswahl ohne vergleichbare Bewertungen hat einen eigenen Hinweis.

Nach einer Sicherung Galeriekontext, gemeinsame Bildausgabe, Ranglisten und betroffene Vorlagen zusammen aktualisieren. Die Änderung liest vorhandene Daten. Die Galerieprüfung deckt bewertete und unbewertete Bilder, gespeicherte Werte außerhalb der Skala, die Ranglistengrenze, Kategorierechte und den vorhandenen Bewertungsablauf ab.

### Bewertungen in der Bildverwaltung

Liste und Raster zeigen die Stimmenzahl in den Bildangaben. Bewertungen im gültigen Bereich erscheinen auf der Fünf-Punkte-Skala. Bilder ohne Stimmen haben einen eigenen Texthinweis. Ein gespeicherter Wert außerhalb der Skala bleibt sichtbar und ist gekennzeichnet. Die Liste richtet Bewertungen über mehrere Zeilen aus. So bleiben Einträge auch bei fehlender Vorschau vergleichbar.

Nach einer Sicherung die Abfrage, Ansicht und das Stylesheet der Bildliste gemeinsam aktualisieren. Die Änderung liest vorhandene Daten und kommt ohne Schemaänderung aus. Die Prüfung deckt ein bewertetes Bild, ein Bild mit gespeichertem Wert und ohne Stimmen sowie einen älteren Wert außerhalb der Skala ab.

### Vergleichbare Bewertungen in der Verwaltungsübersicht

Die Rangliste nutzt die gleiche Fünferskala wie die Galerie und zeigt bei jedem Eintrag die Anzahl der Stimmen. Ein gespeicherter Wert ohne Stimmen erzeugt keinen Ranglisteneintrag mehr. Werte außerhalb der Skala bleiben mit einem Hinweis sichtbar und haben keinen Balken. So lassen sich Bewertungen vergleichen und auffällige Werte erkennen.

Nach einer Sicherung die PHP-Datei und das Stylesheet der Übersicht gemeinsam aktualisieren. Eine Datenbankänderung ist entbehrlich. Der Test für die Übersicht deckt unbewertete Einträge, eine gefüllte Rangliste, Gleichstände, ältere Werte und unveränderte Summen der anderen Kennzahlen ab.

### Bewertungen in gemeinsamen Medienvorschauen

Bewertete Medien zeigen ihren Durchschnitt direkt auf dem Thumbnail in Startseitenlisten, Alben, Suchergebnissen und der Lightbox. In der kompakten Liste passt das kleinere Badge neben die vorhandene Neu-Markierung. Zufallsbilder und Slider zeigen den Durchschnitt bei den Bildangaben. Der Stern dient der visuellen Orientierung. Die Bewertung hat eine lokalisierte Beschriftung für Hilfstechniken. Der Durchschnitt erscheint ab der ersten Stimme. Auf der Detailseite steht die Stimmenzahl. Die Ranglisten nutzen weiterhin die gewählte Kennzahl.

Chromium und Firefox prüften Raster, kompakte Liste und große Vorschauen auf Startseite und Album, schmale Bildschirme und die Ansicht ohne Skript. Die HTTP-Prüfungen prüfen die Zuordnung zum richtigen Medium auf Startseite, im Album, in Suchergebnissen und in der Lightbox sowie den Unterschied zwischen bewerteten und unbewerteten Einträgen. Nach einer Sicherung Galeriekontext, Thumbnail- und Zufallsbildvorlage und kompiliertes Stylesheet gemeinsam aktualisieren. Echte Geräte und Screenreader bleiben offen.

### Kompakte Zufallsbild-Vorschauen mit Text auf dem Motiv

Die eigenständige Zufallsbild-Karte und der Startseiten-Slider auf schmalen Bildschirmen zeigen Titel und Metadaten auf einer kontrastreichen Fläche im Motiv. Über längeren Bildunterschriften bleibt ein Teil des Motivs frei. „Neu“ bleibt als Badge auf dem Bild. Ersatzsymbole für fehlende Vorschaubilder haben über dem Text ihren eigenen Platz. Der breite Startseiten-Slider behält die Anordnung mit Text und Motiv. Kategoriebezogene Zufallsbilder nutzen dieselbe Darstellung, wenn sie aktiviert sind.

Chromium und Firefox prüften Startseite, Rangliste, Suche, Lightbox, Album und Detailseite bei 320, 390 und 1440 Pixeln einschließlich der schmalen Ansicht ohne JavaScript. Die Browserprüfungen decken lange Namen sowie Audio- und Videovorschauen ab. Der Diskussionstest im Browser prüft das Ersatzsymbol oberhalb des Textes. Nach einer Sicherung das kompilierte Stylesheet und die Integration der Kategorie-Zufallsvorschau gemeinsam aktualisieren. Echte Geräte und Screenreader bleiben offen.

### Trenner und Aktionen auf der Mediendetailseite

Sind beide Nachbarvorschauen vorhanden, trennt sie eine kurze Linie. Sie steht nebeneinander senkrecht und untereinander waagerecht. Die Kommentarzahl steht als Badge am Diskussionslink. „Bearbeiten“ und „Löschen“ haben lesbare Beschriftungen ohne Klammern. Bei breiten Ansichten mit Maus liegen berechtigte Aktionen im Bildbereich. Bei Touch, schmalen Ansichten und eingebetteten Playern stehen sie unter dem Medium. Die Tab-Reihenfolge folgt der sichtbaren Anordnung.

Chromium und Firefox prüften null, eine und zwei Nachbarvorschauen sowie die Aktionen für Bilder und Player, die Tab-Reihenfolge, die schmale Ansicht und die Bedienung ohne Skripte. Chromium prüfte zusätzlich eine simulierte breite Touchansicht. Die vorhandene Beispieldiskussion deckt das Badge und die Kommentar-Direktlinks ab. Nach einer Sicherung die Integration der Detailseite, die Detailvorlage und das kompilierte Galeriestylesheet gemeinsam aktualisieren. Echte Geräte und Screenreader bleiben offen.

### Rückweg zur Rangliste bleibt beim Kommentieren erhalten

Das Kommentarformular übermittelt die geprüfte Ranglistenauswahl an die Detailseite des Mediums. Der Rücklink führt nach dem Speichern und nach Eingabefehlern zur gewählten Rangfolge und zum gewählten Album. Bei Eingabefehlern bleibt der Entwurf im Formular.

Chromium und Firefox prüften die Formularziele einschließlich einer schmalen Ansicht und ohne Skripte. Die HTTP-Prüfungen decken den Fehler bei fehlender CAPTCHA-Eingabe mit erhaltenem Entwurf und einen erfolgreich gespeicherten Kommentar in einem isolierten Album ab. Alle neun bekannten Ausgangsstände der Detailseite ergeben dieselbe Zieldatei. Nach einer Sicherung die Integration der Detailseite, die Kommentarvorlage und den gemeinsamen Galeriekontext zusammen aktualisieren. Echte Geräte und Screenreader bleiben offen.

### Von einem Medium zurück zur gewählten Rangliste

Beim Öffnen eines Mediums aus „Top-Bilder“ erscheint über dem Albumpfad ein Rücklink. Er öffnet dieselbe Rangfolge mit dem gewählten Albumfilter und der aktiven Sprache. Vor der Anzeige prüft 4cms die Rangfolge, das gewählte Album und seine Oberalben erneut. Über den Albumpfad bleibt die Sammlung des Mediums erreichbar.

Chromium und Firefox prüften den Tastaturrückweg bei 320 und 1440 Pixeln, einschließlich der schmalen Ansicht ohne JavaScript. Die HTTP-Prüfungen decken alle vier Rangfolgen, die globale Rangliste sowie ungültige und nicht verfügbare Albumfilter ab. Nach einer Sicherung Rangliste, Galeriekontext, Detailvorlage und kompiliertes Stylesheet gemeinsam aktualisieren. Die Weiterleitung nach dem Speichern eines Kommentars verliert derzeit den Ranglistenkontext. Echte Geräte und Screenreader bleiben offen.

### Kategorie im Seitenkopf und Rückweg zur Übersicht

Beim Bearbeiten steht der gespeicherte Kategoriename im Seitenkopf. Der Navigationspfad führt zur Kategorieübersicht zurück. Der erste Formularabschnitt heißt „Name und Beschreibung“. Kategorie-ID, Upload-Einstieg und „Abbrechen“ bleiben verfügbar. Bei Eingabefehlern zeigt das Formular die Entwurfswerte und der Seitenkopf nennt weiterhin den geöffneten Datensatz.

Chromium und Firefox prüften Überschrift und Tastaturrückweg bei 320 und 1440 Pixeln im hellen und dunklen Design, einschließlich der schmalen Ansicht ohne JavaScript. Die HTTP-Prüfung deckt einen Kategorienamen mit kaufmännischem Und ab. Beide früheren Fassungen des gemeinsamen ACP-Seitenkopfs lassen sich aktualisieren. Nach einer Sicherung Seitenkopf und Kategorieeditor gemeinsam aktualisieren. Echte Geräte und Screenreader bleiben offen.

### ACP-Menü bleibt beim Scrollen erreichbar

Die gemeinsame Desktop-Navigation bleibt beim Scrollen unter der Kopfzeile. In niedrigen Fenstern lässt sich die Seitenleiste unabhängig vom Inhalt scrollen. Beim Öffnen von „Moderation“ bleibt der Arbeitsbereich an seiner Position und die Links sind erreichbar. Auf schmalen Bildschirmen bleibt der Menüschalter oben sichtbar und öffnet das vorhandene Seitenmenü. Ohne Skript bleibt das aufgeklappte Menü auf schmalen Bildschirmen im Seitenfluss, damit es den Hauptinhalt nicht verdeckt.

Die Prüfungen in Chromium und Firefox decken das Öffnen der Moderation und den Link zur Bildfreigabe nach dem Scrollen ab. Dazu kommen das niedrige Desktopfenster ohne Skript, das Menü auf schmalen Bildschirmen und dort auch der Sprunglink zum Inhalt ohne Skript. Nach einer Sicherung das gemeinsame ACP-Stylesheet aktualisieren. Echte Geräte und Screenreader bleiben offen.

### Sichtbarkeitsvorschau und Hinweise für Kategorien

Der Kategorieeditor gruppiert die Berechtigungen nach Aufgabe und markiert die beschrifteten Zugriffsstufen farblich. Die Sichtbarkeitsvorschau berücksichtigt die gewählte Oberkategorie und die Regel der Kategorie. Sie führt zum zugehörigen Feld und bei einer Einschränkung zur Oberkategorie in einem neuen Tab. Ohne Skript zeigt der Editor den gespeicherten Stand oder die Startwerte. Bei einer fehlerhaften Neuanlage fordert die Anzeige zur Prüfung des Zugriffs auf.

Die Hinweise zur Kategorieübersicht bleiben aufklappbar und gliedern Bildbestand, Sichtbarkeit und Reihenfolge mit mehr Abstand. Auf schmalen Bildschirmen steht jede Überschrift über ihrem Text.

Chromium und Firefox prüften Sichtbarkeitsvorschau, Tastaturlinks, erhaltene ungespeicherte Eingaben und die Hinweise im hellen und dunklen Design. Die DOM-Prüfung ohne Skript deckt den gespeicherten Stand und ungültige Eingaben bei einer neuen Kategorie ab. Echte Touchgeräte und Screenreader bleiben offen. Nach einer Sicherung Kategorieansicht, Skript und Stylesheet gemeinsam aktualisieren.

### Sichtbarkeit von Kategorien und direkter Einstieg zum Upload

Der Kategoriebaum zeigt die wirksame Sichtbarkeit nach denselben Regeln wie die Galerie. Einschränkungen aus einer Oberkategorie sind gekennzeichnet. Die Bildzahl führt als Link zur gefilterten Bildliste. Offene Freigaben stehen separat. Die Angaben zur Sichtbarkeit beziehen sich auf die Kategorie selbst. Die Bildzähler haben eine gemeinsame Mindestbreite. Ein Info-Symbol kennzeichnet die aufklappbaren Kategoriehinweise.

„Bilder hinzufügen“ im Zeilenmenü, in der Bearbeitungsansicht und in der Anlagebestätigung übernimmt die Kategorie als Vorauswahl. Sie bleibt beim Ändern der Stapelgröße, nach Eingabefehlern und im Ergebnis erhalten. Jedes Bild kann weiterhin eine andere Kategorie erhalten. Ein ungültiges oder entferntes Ziel führt zu einer Meldung und lässt den allgemeinen Einstieg zum Bilderstapel verfügbar. Beim Speichern wird die Kategorie jedes Bildes einzeln geprüft.

Chromium und Firefox prüften das Kategoriemenü, den Einstieg aus der Bearbeitung, die Vorauswahl für drei Einträge und den Rückweg bei 320 und 1440 Pixeln. Der HTTP-Test deckt geerbte Sichtbarkeit, den Link in der Anlagebestätigung, ungültige Ziele, fehlende Eingaben je Bild und die Wiederaufnahme nach einem Teilerfolg ab. Echte Touchgeräte und Screenreader bleiben offen. Nach einer Sicherung die Änderungen an Kategorien und Bilderstapeln gemeinsam aktualisieren.

### Lange Namen und kompakte Lightbox-Aktionen in der Galerie

Die kompakte Liste gibt dem Bildtitel eine Zeile und trennt Album, Autor und Kommentarzahl. Das Raster reserviert zwei Titelzeilen und eine Albumzeile. Die Ranglisten nutzen passende Begrenzungen in Raster und kompakter Liste. Kurze und lange Namen behalten einheitliche Kartenhöhen. Auslassungspunkte kennzeichnen Überlänge. Die vollen Namen sind als Text, bei Mauszeiger und in der Detailansicht verfügbar. Große Vorschauen lassen die Namen normal umbrechen.

In kompakten Zeilen steht die Lightbox-Aktion als quadratischer Button mit 44 Pixeln bei Standardschriftgröße neben den Angaben. Der zugängliche Name beschreibt Hinzufügen oder Entfernen. Raster, große Vorschau und Detailansicht zeigen weiterhin den Text. Auf der Albumseite wird das Album bei seinen eigenen Bildern nicht wiederholt.

Chromium und Firefox prüften kurze, lange und ungetrennte Namen bei 320 und 1440 Pixeln. Der Chromium-Galerielauf prüfte außerdem das kompakte Symbol, die Textbuttons in den anderen Ansichten, Sortierung, Lightbox-Navigation, reduzierte Bewegung und Ansichten ohne Skript. Nach einer Sicherung Galerievorlagen, Lightbox-Modul, Skript und gebautes Stylesheet gemeinsam aktualisieren.

### Bilderstapel mit sichtbarer Eintragswahl

Ein neuer Bilderstapel öffnet sich bei der Anzahl und der Auswahl der Einträge. Der aktive Tab erhält eine gefüllte Fläche. Auf höheren Bildschirmen bleibt die Auswahl beim Scrollen sichtbar. Der Wechsel zwischen Einträgen erhält Texte und ausgewählte Dateien. Sprunglinks erschließen dieselben Eingaben ohne Skript. Die Browserprüfung öffnet den ersten fehlerhaften Eintrag. Serverfehler markieren die betroffenen Einträge. Bei Teilerfolg zeigt die Ansicht weiterhin den Ergebnisbeleg.

Chromium und Firefox prüften sichtbaren Einstieg, Fokus, Tastaturwechsel, Dateierhalt, Browserprüfung und Sprunglinks ohne Skript bei 320, 390 und 1440 Pixeln. Echte Touchgeräte und Screenreader bleiben offen. Nach einer Sicherung Stapelansicht, Skript und das gemeinsame Stylesheet des Bildeditors gemeinsam aktualisieren.

### Kompaktere Galerielisten und aufgeräumte Kategoriezeilen

Der Kategoriebaum bündelt Unterkategorie anlegen, Galerie öffnen, Reihenfolge ändern und Löschprüfung in einem sichtbaren Aktionsmenü. Die Zielauswahl lässt sich auch über den sichtbaren Griff öffnen. Das Menü öffnet sich ohne Größenänderung oder Verschiebung der Zeile. Die Anleitung zum Ziehen steht unter „Hinweise zur Kategorieübersicht“.

Im Galerieraster haben die vollständigen Karten über alle Zeilen dieselbe Höhe. Die kompakte Liste verwendet kleinere Vorschauen und bündelt die Angaben in einer kurzen Zeile neben dem Bild. Auf breiten Startseiten stehen die Listen in zwei Spalten. Schmale Ansichten verwenden eine Spalte. Die Ranglistenansicht ordnet Titel, Kennzahlen und Herkunftsangaben auf breiten Ansichten in Spalten an. Der Slider zeigt die vorhandene Neu-Markierung bei den entsprechenden Motiven als Badge am Bild. Der Albumlink erhält eine eigene Farbfläche. „Neu“ liegt oberhalb des Bildverlaufs und bleibt auch bei breiten Slider-Ansichten sichtbar.

Chromium und Firefox prüften Karten, Vorschaugröße, Badge am aktiven Motiv und das Aktionsmenü bei 320 und 1440 Pixeln. Die Kategorieprüfung deckt auch das Öffnen per Tastatur und das Abbrechen der Platzierung ab. Echte Touchgeräte und Screenreader bleiben offen. Nach einer Sicherung Kategorieansicht und Stylesheet sowie Galerievorschau und Stylesheet gemeinsam aktualisieren. Vertriebsrechte und Freigabe zur Veröffentlichung stehen aus.

### Bildaktionen an der Zeile und Rückmeldung im Kategoriebaum

Die Bildverwaltung zeigt an jedem Treffer einen Stift zum Bearbeiten und einen Papierkorb, der zur Löschprüfung führt. Auf breiten Ansichten mit Maus erscheinen die Aktionen beim Überfahren der Zeile oder bei Tastaturfokus. Auf schmalen Ansichten und Touchgeräten sind sie direkt sichtbar. Die Symbole haben übersetzte zugängliche Namen mit Bildtitel und ID. Unter den Bildangaben lassen sich die gespeicherten Medien- und Vorschaudateinamen aufklappen. In der Liste stehen die Aktionen neben dem Eintrag. Im Raster liegen sie mit der Auswahl am Vorschaubild.

Im Kategoriebaum öffnet das Aktionsmenü dieselbe manuelle Platzierung wie der sichtbare Griff. Nebenaktionen erscheinen auf breiten Ansichten mit genauem Zeiger bei Maus oder Tastaturfokus. Der Kategoriebaum zeigt beim Einordnen neben einem Eintrag eine Einfügelinie und beim Verschachteln eine umrandete Zielfläche. Der Dialog zeigt die aktuelle Oberkategorie und vor dem Speichern eine eigene Vorschau des neuen Pfads. Die Bedienelemente eignen sich für die vorhandenen Farbschemata und berücksichtigen reduzierte Bewegung.

Chromium und Firefox prüften Bildaktionen, Fokus, Auswahl und Dateinamen bei 320, 390 und 1440 Pixeln. Ziehen, Abbrechen und Tastaturplatzierung wurden in beiden Browsern geprüft, einschließlich einer 320-Pixel-Ansicht. Bei der Touch-Simulation auf breiter Ansicht in Chromium blieben die Aktionen sichtbar. Die Beschriftung der Pfadvorschau erreichte 5,2:1 im hellen und 6,3:1 im dunklen Design. Die Integration und Kontowiederherstellung bestanden unter PHP 8.4.28 und 8.6.0 mit schreibgeschütztem Webverzeichnis. Unter PHP 8.5.13 bestanden die schreibbare Integration und die Kontowiederherstellung. Echte Touchgeräte und Screenreader bleiben offen. Nach einer Sicherung Kategorieansicht, Skript und Stylesheet gemeinsam aktualisieren. Bildlistenansicht und Stylesheet ebenfalls gemeinsam aktualisieren. Vertriebsrechte und Freigabe zur Veröffentlichung stehen aus.

### Kategorien verschachteln und Galerieansichten wählen

Ziehe die Kategoriezeile oder ihren Griff an den Rand einer Zeile, um die Kategorie daneben einzuordnen. In der Mitte wird sie zur Unterkategorie. Die aufgenommene Zeile und das Ziel sind gleichzeitig markiert. Der Farbübergang berücksichtigt reduzierte Bewegung. Ein Klick auf den Griff öffnet denselben Dialog mit aktueller Oberkategorie, Ziel und Position. Die Hauptebene steht als Ziel zur Wahl. Unterkategorien ziehen mit. Beim Speichern werden Ausgangs- und Zielposition geprüft. Die Oberfläche meldet das Ergebnis und setzt den Fokus auf den verschobenen Eintrag. Zeilenaktionen und Oberkategorie im Bearbeitungsformular bleiben ohne JavaScript erreichbar.

Die Galerie bietet Raster, kompakte Liste und große Vorschauen mit Angaben. Bei den Top-Bildern erhält die dritte Ansicht die Ranglistenübersicht. Kennzahl, Kategorieauswahl und Rangfolge gelten in jeder Ansicht. Die Auswahl bleibt in der Sitzung des Browser-Tabs erhalten. Die Neu-Markierung sitzt auf dem Vorschaubild und verwendet bei den Top-Bildern die konfigurierte Zeitspanne. Breite importierte Detailwerte lassen sich im Feld scrollen. Nach einer Sicherung die Kategorie- und Galeriedateien gemeinsam aktualisieren und den Browsercache erneuern.

Chromium und Firefox prüften das Verschachteln am Griff und an der freien Zeilenfläche, die Tastaturbedienung bei 320 Pixeln und alle drei Galerieansichten bei 320 und 1440 Pixeln. Unter PHP 8.4.28 und 8.6.0 bestanden die schreibgeschützte Integration und Kontowiederherstellung. Unter PHP 8.5.13 bestanden die schreibbare Integration, Kategorieverschiebungen, Konfliktbehandlung und Wiederherstellung sowie die Kontowiederherstellung.

Die Platzierungsprüfung deckt die Verschachtelung, das Hochstufen zur Hauptebene, veraltete Ausgangs- und Zielpositionen, einen abgewehrten Zyklus und die Wiederherstellung nach einer verweigerten Reihenfolgeänderung ab. Die Bedienung per Tastatur ist verfügbar. Echte Touchgeräte und Screenreader bleiben zu prüfen. Vertriebsrechte und Freigabe zur Veröffentlichung stehen aus.

### Kategorienbestand und Werkzeuge im ACP · `255dd8a`

Die Kategorienliste bündelt den Gesamtbestand und „Kategorien hinzufügen“ oben. Darunter stehen Suche, Filter und Baumsteuerung. Die Übersicht zeigt zugeordnete Bilder einschließlich inaktiver Motive. Der Zähler für offene Freigaben führt zum globalen Postfach und umfasst auch Uploads ohne gültige Kategorie. Der Gesamtbestand bleibt beim Filtern sichtbar. Die Trefferzahl bezieht sich auf den Filter. Ohne Kategorien bleibt ein vorhandener Freigabebedarf erreichbar. Nach einer Sicherung Kategoriemodul, Ansicht und Stylesheet gemeinsam aktualisieren und Browsercaches erneuern.

Chromium und Firefox prüften Bedienung und Darstellung bei 320, 390 und 1440 Pixeln auf Deutsch, Englisch und Spanisch, einschließlich der schmalen Ansicht ohne Skript. Die unabhängige Prüfung identifizierte die fehlenden Uploads ohne Zuordnung. Der HTTP-Test berücksichtigt diesen Fall und die getrennten Zahlen für Unterkategorien. Die Integrations- und Wiederherstellungsläufe bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Unter PHP 8.5.13 bestand auch der schreibbare Ablauf. Echte Touchgeräte und Screenreader bleiben offen.

### Sichtbare Sortiergriffe und Bereichsauswahl im ACP · `89ed163`

Die Kategorienliste zeigt Sortiergriffe direkt bei verschiebbaren Einträgen. Ziehen oder Aktivieren des Griffs öffnet die Positionswahl. Gespeichert wird nach Bestätigung innerhalb derselben Ebene. Gefilterte Listen blenden die Griffe aus. Auf schmalen Bildschirmen liegt „Unterkategorie hinzufügen“ bei Zeilen mit Griff im Aktionsmenü. Die Bildverwaltung markiert zusammenhängende Treffer mit Umschalt-Klick oder Umschalt-Leertaste. „Auswahl aufheben“ gibt den Fokus an die Seitenauswahl zurück. Die eindeutig beschriftete Löschaktion führt weiterhin zur Vorschau der betroffenen Bilder. Nach der Sicherung ACP-Vorlagen, Skripte und Kategoriestylesheet gemeinsam aktualisieren und Browsercaches erneuern.

Chromium und Firefox bestätigten echtes Ziehen, Positionsdialog und Abbrechen auf der Demo sowie Bereichsauswahl, Ansichtwechsel, Zurück-Navigation und Tastaturbedienung. Ohne JavaScript funktionieren die vorhandenen Aktionen weiterhin. Der Serverlauf prüft das Speichern von Positionen anhand isolierter Testdaten. Die Prüfungen liefen mit PHP 8.4.28, 8.5.13 und 8.6.0 schreibgeschützt mit Wiederherstellung sowie unter PHP 8.5.13 zusätzlich schreibbar. Echte Touchgeräte und Screenreader bleiben offen.

### Eigene Bilder vor dem Bearbeiten und Löschen identifizieren · `f6fff44`

Die Formulare zeigen Bildtitel, Album und ID unmittelbar über den Feldern beziehungsweise der Löschbestätigung. Bei aktiven Bildern ergänzt ein vorhandenes lokales Vorschaubild die Angaben. Inaktive Bilder und Einträge ohne lokale Vorschau behalten die Textangaben. Beim Löschen von Kommentaren bleibt der Kommentarauszug sichtbar. Nach einer Sicherung die Beitragsformulare, das zugehörige PHP-Modul und das Galeriestylesheet gemeinsam aktualisieren und den Browsercache erneuern.

Chromium und Firefox prüften sichtbare Vorschau und Rückkehr zum selben Bild nach „Abbrechen“ bei 320, 390 und 1440 Pixeln auf Deutsch, Englisch und Spanisch, einschließlich der schmalen Ansicht ohne Skript. Die unabhängige Prüfung führte zu Testfällen für inaktive Bilder und entzogene Rechte. Die HTTP-Prüfungen liefen unter PHP 8.4.28, 8.5.13 und 8.6.0 mit schreibgeschützter Installation und Wiederherstellung sowie unter PHP 8.5.13 zusätzlich mit schreibbarer Installation und echter PNG-Vorschau. Echte Touchgeräte und Screenreader bleiben offen.

### Suchkriterien und neue Suche in der Galerie · `3c9b397`

Die Zusammenfassung nennt das gewählte Suchfeld und die Standardverknüpfung, wenn sie für die Eingabe relevant ist. Im Formular stehen „Mindestens ein Wort“ und „Alle Wörter“ statt einzelner Operatoren. Die Hilfe erklärt, in welchem Modus AND, OR und NOT wirken. „Neue Suche“ führt vom ausgefüllten Formular zu einer leeren Suche. Wer zurückgeht, kann die vorherige Trefferliste wieder öffnen. Nach einer Sicherung Suchmodul, Formularvorlage und Galerie-Stylesheet gemeinsam aktualisieren und Browsercaches erneuern.

Chromium und Firefox prüften Suche, Weg zum Treffer und zurück, leeres Formular und erfolglose Suche bei 320, 390 und 1440 Pixeln auf Deutsch, Englisch und Spanisch, einschließlich der schmalen Ansicht ohne Skript. Die unabhängige Prüfung führte zur Klarstellung des Operatorvorrangs und zur Anzeige gespeicherter Formularwerte. Der Servertest prüft NOT in beiden Modi. Die Integration mit Wiederherstellung bestand unter PHP 8.4.28, 8.5.13 und 8.6.0. Echte Touchgeräte und Screenreader bleiben offen.

### Vollständige Galerielisten und Albumauswahl in der Rangliste · `bf2af78`

Beschriftete Links zu den neuen und beliebtesten Bildern sind auch auf schmalen Bildschirmen sichtbar. Befüllte Alben verlinken direkt zu ihrer Rangliste. Die aktuelle Auswahl steht unter der Überschrift. „Alle Kategorien“ hebt die Auswahl auf und behält die aktive Kennzahl. Eine unverfügbare Auswahl zeigt keine geschützten Albumnamen oder Bilder. Nach der Sicherung Ranglisten- und Albumvorlage, Ranglistenmodul und Galerie-Stylesheet gemeinsam aktualisieren und Browsercaches erneuern.

Chromium und Firefox prüften Links, Albumauswahl, Zurücksetzen und Rücknavigation bei 320, 390 und 1440 Pixeln auf Deutsch, Englisch und Spanisch, einschließlich der schmalen Ansicht ohne Skript. Die unabhängige Prüfung führte zu einem präziseren Test des Rücksetzlinks für leere oder gesperrte Alben. Die Integration mit Wiederherstellung bestand unter PHP 8.4.28, 8.5.13 und 8.6.0. Echte Touchgeräte und Screenreader bleiben offen.

### Medienaktionen und Beschreibung auf der Galeriedetailseite · `dfb1343`

Berechtigte Aktionen stehen direkt unter Bild, Audio oder Video, gefolgt von den Nachbarmotiven. Der direkte Download ist als Hauptaktion hervorgehoben, wenn die Kategorie ihn erlaubt. Eine vorhandene Beschreibung steht als eigener Abschnitt über den Metadaten. Breite Tabellen und vorformatierter Text bleiben im Beschreibungsbereich horizontal scrollbar. Eingebettete Bilder skalieren proportional. Nach einer Sicherung Detailvorlage und Galerie-Stylesheet gemeinsam aktualisieren, eigene Vorlagen abgleichen und Browsercaches erneuern.

Chromium und Firefox prüften Audio und Video in Hoch- und Querformat bei 320, 390, 928 und 1440 Pixeln einschließlich der schmalen Ansicht ohne Skript. Der Navigationstest deckt Tabellen und vorformatierten Text bei 320 Pixeln ab. Die unabhängige Prüfung identifizierte den fehlenden Überlaufschutz für ältere Beschreibungen. Die Integrations- und Wiederherstellungsläufe bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Echte Touchgeräte und Screenreader bleiben offen.

### Motivvorschauen im Startseiten-Slider · `1bcdb6e`

Ab 768 Pixeln zeigen die Direktwahltasten unbeschnittene Motivvorschauen. Ein Rahmen markiert den aktuellen Beitrag. Auf schmalen Ansichten und bei fehlender Vorschau zeigen die Tasten Punkte. Die Darstellung verwendet bereits geladene Vorschaubilder und der zugängliche Name enthält weiterhin Titel und Position. Bei einer Aktualisierung Galerie-JavaScript und Stylesheet gemeinsam ersetzen und Browsercaches erneuern. Die Änderung benötigt keine Datenbankmigration.

Chromium und Firefox prüften 320, 390, 768 und 1440 Pixel sowie die Direktwahl bei fehlgeschlagener Bildladung. Der Navigationstest prüfte Position, Tastatur, Wischgesten, pausierte Wiedergabe und reduzierte Bewegung. Die unabhängige Prüfung führte zur Korrektur der Punktanzeige auf Browsern ohne `:has()`. Die Integration mit Wiederherstellung lief unter PHP 8.4.28, 8.5.13 und 8.6.0. Bedienung auf echten Touchgeräten und mit Screenreader bleibt offen.

### Bildverwaltung im ACP · `9beb26e`

- Die Trefferzahl und „Bilder hinzufügen“ stehen vor der Suche. Name und Kategorie bleiben direkt zugänglich. Bild-ID, Dateinamen, Zeiträume und Kennzahlen liegen in den erweiterten Filtern. Zusammengehörige Grenzen stehen paarweise und schließen die Grenzwerte weiterhin aus. Fehler öffnen den betroffenen Bereich. Sortierung und Seitenlänge lassen sich getrennt ändern.
- Die Liste richtet Kategorie, hochladendes Konto und Datum zum Vergleichen aus. Das Raster nutzt die Kartenbreite für unbeschnittene Vorschauen. Beim Wechsel bleibt die Auswahl erhalten. Bearbeiten ist direkt erreichbar. Das Menü mit den drei Punkten enthält die Dateinamen und den Weg zur Löschbestätigung. Die Sammellöschung erscheint bei einer Auswahl. Beim Abwählen bleibt die Anzahl für Hilfstechniken verfügbar.
- Die unabhängige Prüfung führte zu Korrekturen an Tastaturreihenfolge, Kennzeichnung angewendeter Filter, Auswahlmeldung und Kontrastmodus. Die Projektregeln trennen die Referenzen nach Bereich. Der Browsertest für die Bildverwaltung prüft Adresse und Ansicht vor jeder Aufnahme.
- Nach einer Sicherung die PHP-Ansicht und das zugehörige Stylesheet gemeinsam aktualisieren und den Browsercache erneuern. Eigene Anpassungen an der Listenstruktur abgleichen. Keine Datenbankänderung und keine entfernte Such- oder Löschfunktion.

Chromium und Firefox bestanden die Bedienprüfungen bei 1440, 390 und 320 Pixeln, darunter die schmale Ansicht ohne JavaScript. Chromium prüfte zusätzlich die erzwungenen Systemfarben. PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0 bestanden jeweils den Schreibtest und den schreibgeschützten Ablauf mit Wiederherstellung. Die abschließende CSS-Anpassung wurde im Browser geprüft. Echte Touchgeräte, Screenreader, befüllte WoltLab-Medienzeilen und Veröffentlichungsrechte bleiben offen.

### Kategorien sortieren und Bilder bewerten · `f016d90` · `62621c1` · `4f110fa`

- „Sortieren“ steht neben „Kategorien hinzufügen“ und blendet in der vollständigen Liste die Griffe ein. Ein Häkchen kennzeichnet den aktiven Modus. Ziehen, Antippen und Tastatur führen zur selben Positionswahl. Der Dialog nennt die erste Position oder den Vorgänger mit Kennung. Erst Speichern verschiebt den gesamten Zweig. Danach erhält sein Griff wieder den Fokus.
- Die Einfügelinie berücksichtigt aufgeklappte Unterkategorien. Aktive Filter blenden die Sortierung aus. Hat sich die Reihenfolge oder die übergeordnete Kategorie inzwischen geändert, lehnt der Server die veraltete Position ab. Für einen Wechsel der übergeordneten Kategorie bleibt der Editor zuständig. Ohne JavaScript bleiben die bisherigen Verschiebefunktionen verfügbar.
- Auf der Bildseite stehen Durchschnitt und Stimmenzahl oder der Hinweis auf die fehlende erste Stimme beim Titel. Wer abstimmen darf, erreicht dort direkt fünf nummerierte Sterne. Die Auswahl lässt sich vor dem Absenden ändern. Bei einer bereits erkannten Stimme entfällt das Formular samt Sprunglink. Auch ohne JavaScript funktionieren die Auswahl und die Rückkehr zur zweiten Albumseite im selben Besuch.
- Die Änderungen umfassen Deutsch, Englisch und Spanisch. Nach einer Sicherung die zusammengehörigen Integrationsdateien, Vorlagen und Browserdateien aktualisieren und zwischengespeicherte Fassungen erneuern. Eigene Vorlagen separat abgleichen. Datenbankschema und gespeicherte Stimmen bleiben erhalten.

Die unabhängige Prüfung führte zu Korrekturen an Einfügelinie, Fokus und Bewertungsanzeige. Chromium und Firefox deckten die Positionswahl bei 320, 390 und 1440 Pixeln ab. PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0 bestanden jeweils die Installation mit Schreibzugriff sowie den schreibgeschützten Ablauf mit Wiederherstellung. Tests auf echten Touchgeräten, mit Screenreadern, die übrigen Einzelprüfungen und die Prüfung der Veröffentlichungsrechte bleiben offen.

### Kategoriebearbeitung, Rechte und Eingabefelder der Verwaltung · `48fc0a3` · `06b771d`

- Auf breiten Bildschirmen stehen Name und Beschreibung neben der Auswahl der Oberkategorie und der Reihenfolge. Auf dem Handy folgen die Bereiche untereinander. Gespeicherter Name und ID kennzeichnen den Eintrag. Der bearbeitbare Aufrufzähler steht getrennt von der Beschreibung und lässt auf dem Handy Platz für Speichern und Abbrechen.
- Die Rechte sind nach Sichtbarkeit, Beiträgen und Diskussion gruppiert. Zusätzliche Felder erhalten eine eigene Gruppe. Gespeicherte Sonderwerte bleiben beim Bearbeiten ausgewählt. Zuvor konnte der Browser die erste Option wählen und beim Speichern den Zugriff erweitern. Übernimmt eine neue Unterkategorie einen unbekannten Wert, ist eine ausdrückliche Auswahl erforderlich.
- Die üblichen Eingabefelder der Verwaltung nutzen im dunklen Modus die gemeinsame Hintergrundfarbe und haben deutlichere Umrisse. Nach dem gemeinsamen Einspielen von Ansicht und Styles eigene Designs prüfen und den Cache aktualisieren. Das Datenbankschema bleibt unverändert. Bei möglicherweise betroffenen früheren Änderungen die Kategorienrechte prüfen. Frühere Einstellungen lassen sich daraus nicht automatisch rekonstruieren.
- Das Seitenverzeichnis im Entwicklungsprojekt führt die gestalterische Prüfung für jede Aktion einschließlich Rückweg und Zwischenzuständen getrennt.
- Der Test für gleichzeitiges Löschen entfernt seine eigenen leeren Medien- und Vorschaubildordner. Zurückgebliebene Dateien lassen die Prüfung sofort fehlschlagen. Damit kollidiert der spätere Importtest bei einer erneut vergebenen Kategorienummer nicht mehr mit alten Ordnern. Das Changelog nennt das Seitenverzeichnis im Entwicklungsprojekt ohne einen im Paket ungültigen Link. Installation mit Schreibzugriff, schreibgeschützte Installation und Wiederherstellung bestanden unter PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0. Nach der Testbereinigung bestand auch der wiederholte Import. Die Paketprüfung bestätigte 324 Nutzdateien, identische Archive, Integration und Rücknahme der Dateiänderungen. Es wurde nichts veröffentlicht.

Die unabhängige Prüfung und Testdaten mit gemischten Rechten decken den Erhalt der Felder ab. PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0 bestanden die Ausgabe-, Bedien- und Speicherprüfungen einschließlich einer Umbenennung mit Sonderrecht. Chromium und Firefox prüften Anlegen und Bearbeiten auf Deutsch, Englisch und Spanisch bei 320, 390 und 1440 Pixeln in beiden Darstellungen. Die abschließende Änderung der mobilen Aktionszeile wurde auf Deutsch erneut geprüft. Echte Geräte, Screenreader, weitere Ansichten mit gemeinsamen Eingabefeldern und Vertriebsrechte bleiben offen.

### Kategorieverwaltung und direkte Albumlinks · `c14cf6b` · `585e3c7`

- In der Verwaltung steht der Schalter zum Aufklappen direkt neben dem Kategorienamen. Beim Filtern zählt er die sichtbaren direkten Unterkategorien. Die Tab-Reihenfolge folgt den Werkzeugen und den Aktionen jeder Zeile. Kompakte Schalter lassen auf dem Handy mehr Platz für den Baum. Die Erklärung der Bildzahlen steht unter der Liste. Bleibt eine Suche erfolglos, erscheint ein Beispielpfad.
- In der Galerie öffnet der Name einer übergeordneten Kategorie direkt das Album. Ein eigener Pfeil zeigt die Unteralben. Escape schließt jeweils eine Ebene und setzt den Fokus auf den zugehörigen Schalter zurück. Die Suche unterscheidet gleichnamige Alben anhand ihrer vollständigen Pfade und verwendet die für den Besucher verfügbaren Links.
- Ohne JavaScript bleiben verschachtelte Kategorien in beiden Oberflächen über aufklappbare Listen erreichbar. Ansicht, Skripte und Styles gemeinsam über die geprüfte Integration aktualisieren und zwischengespeicherte Dateien erneuern. Datenbank, Berechtigungen und Medien bleiben unverändert.

Die abschließende Kategorieansicht bestand die Ausgabe- und Bedienprüfungen mit Chromium unter PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0. Die umfangreicheren Installations- und Wiederherstellungstests liefen teilweise parallel zur Entwicklung. Die gezielten Prüfungen decken den abschließenden Stand ab. Chromium und Firefox prüften die Verwaltung auf Deutsch, Englisch und Spanisch bei 320, 390 und 1440 Pixeln in Hell und Dunkel in der bestehenden Demo unter PHP 8.5.13. Beide Browser prüften auch die direkte Galerienavigation und den Weg ohne JavaScript. Die unabhängige Prüfung umfasste Fokusreihenfolge, Trefferflächen und gefilterte Zähler.

Echte Touchgeräte, Screenreader, die weitere gestalterische Prüfung und die Vertriebsrechte bleiben offen. Das Originalarchiv von 4images 1.11 weiterhin separat beziehen.

### Verwaltungsübersicht und direkte Aktionen

`9e91d9e` · PHP 8.4.28 ✓ · PHP 8.5.13 ✓ · PHP 8.6.0 ✓

- Ausstehende Freigaben bleiben sichtbar. Auf breiten Bildschirmen steht die Warteschlange neben dem Bestand. Die Zahlen führen zur Verwaltung von Kategorien, Bildern und Benutzern. Kategorien und Bilder lassen sich direkt aus der Übersicht anlegen.
- Speicher, aktuelle Sitzungen und Ranglisten lassen sich einzeln aufklappen. Die Online-Zahlen bleiben bei geschlossenen Sitzungsdetails sichtbar. Der Browser merkt sich die Anzeige von Speicher und Ranglisten lokal und die Sitzungsansicht im Tab-Speicher. Gespeichert wird nur der Zustand offen oder geschlossen. Das betrifft ausschließlich die Darstellung. Der Server liefert weiterhin dieselben zulässigen Details.
- Ranglisten mit positiven Werten stehen zuerst und verwenden die Farben der Verwaltung. Jede gefüllte Rangliste lässt sich einzeln aufklappen. Listen ohne positive Werte starten geschlossen und verzichten auf leere Balken. Einträge, Summen und Links bleiben verfügbar. Beim Seitenwechsel gilt für einzelne Ranglisten wieder die Vorgabe.
- Aufklappen und Verlinkungen funktionieren ohne JavaScript. Ist der Browserspeicher gesperrt, bleibt die Bedienung auf der aktuellen Seite möglich. Bei beschreibbarem Speicher bleibt die letzte Auswahl auch beim sofortigen Neuladen erhalten.
- Vor dem Update sichern und die Änderungen in der Vorschau prüfen. PHP und CSS der Übersicht sowie das gemeinsame Verwaltungsskript zusammen aktualisieren. Caches erneuern. Die Integration akzeptiert bekannte frühere Dateiprüfsummen und erhält unbekannte Änderungen. Datenbank und Berechtigungen bleiben unverändert. Vertriebsrechte und Freigabe zur Veröffentlichung sind noch offen.
- Chromium und Firefox bestanden die Prüfungen auf Deutsch, Englisch und Spanisch in Hell und Dunkel. Geprüft wurden Tastatur, Links, Neuladen, getrennte Tabs und Breiten von 320 bis 1440 Pixeln. Die deutsche Navigation bestand auch ohne JavaScript. Echte Geräte und Screenreader stehen für diese Änderung noch aus.

### Leuchtkasten, Gestaltungsvorgaben und Testbereinigung

`bf42a62` · `ccb9bf3`

- Aktionen für die gesamte Sammlung stehen beim Titel des Leuchtkastens. Seitengröße und Ansicht stehen bei sichtbaren Ergebnissen. Das Entfernen einzelner Einträge ist optisch zurückgenommen. Gäste behalten das Anmeldeformular.
- Ein leerer Leuchtkasten erklärt das Speichern und führt zurück zur Galerie. Sind gespeicherte Einträge nicht sichtbar, erklärt ein eigener Hinweis die Verfügbarkeit, ohne verborgene Titel oder Anzahlen anzuzeigen. Die Bestätigung zum Leeren schließt unsichtbare Einträge ein und erläutert den Erhalt der Originaldateien. Die neuen Texte liegen auf Deutsch, Englisch und Spanisch vor.
- Die [Architekturübersicht](docs/ARCHITECTURE.de.md) hält fest, wie CrozzTube, WoltLab, AnkerGames und PortWatch die eigenen Komponenten, Prüfungen der Barrierefreiheit sowie öffentliche und private Navigation prägen.
- Installationstests warten jetzt, bis Docker jeden temporären Container entfernt hat. Zuvor konnte die sofortige Bereinigung eines Testabbilds trotz erfolgreichem Stopp fehlschlagen. Verzögerte Entfernung, Zeitüberschreitung, Ausfall des Docker-Dienstes und ein temporärer Offline-Prozess wurden gesondert geprüft.
- Vor dem Update sichern. Lokale Unterschiede prüfen und Leuchtkasten-Route, Hilfsdatei, Vorlage und neu erstelltes Galerie-CSS gemeinsam aktualisieren. Caches erneuern. Datenbankschema und gespeicherte Auswahl bleiben unverändert. Original 1.11 und die bisherige Suite-Route ergeben dieselbe Zieldatei. Vertriebsrechte und Veröffentlichung sind noch zu klären.
- Installation und Wiederherstellung bestanden unter PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0. Chromium und Firefox zeigten die englischen Testfälle für Gäste, leere, nicht verfügbare und gefüllte Sammlungen bei 320, 390, 768 und 1440 Pixeln in Hell und Dunkel. Echte Geräte, Screenreader und die Layoutprüfung der Übersetzungen stehen noch aus.

### Mobiles Verwaltungsmenü

`464cada`

- Unter 980 Pixeln öffnet sich das Menü seitlich, ohne die Seite nach unten zu verschieben. Dieselbe Navigation behält aufgeklappte Gruppen, Plugin-Links und die aktuelle Position bei. Die Liste scrollt unabhängig unter der erreichbaren Schließen-Schaltfläche.
- Escape, Schließen und Tippen außerhalb führen den Fokus zurück zum Menüauslöser. Beim Wechsel zur Desktopansicht erscheint die Seitenleiste wieder und ein fokussierter Link bleibt ausgewählt. Ohne JavaScript oder Dialogunterstützung bleibt das eingebettete Menü verfügbar.
- Vor dem Update sichern und lokale Anpassungen prüfen. CSS und JavaScript der Verwaltung gemeinsam aktualisieren und den Browser-Cache erneuern. Keine Änderungen an Datenbank, Berechtigungen oder PHP. Die Vertriebsrechte sind weiterhin zu prüfen.
- Chromium und Firefox bestanden die Prüfungen für Tastatur, Scrollen, Schließen, Größenwechsel, Navigation und Suche auf Englisch, Deutsch und Spanisch in Hell und Dunkel sowie die deutsche Navigation ohne JavaScript. Bestehende Instanz mit PHP 8.5.13. PHP 8.4 und 8.6 wurden nicht erneut getestet. Echte Mobilgeräte und Screenreader stehen noch aus.

### Verwaltungsseiten direkt in der Kopfzeile finden

`0702d3e`

- Die Suche durchsucht die für das angemeldete Konto ausgegebenen Menüpunkte samt Gruppen, Untergruppen, Einstellungsbereichen und Plugins. Sie zeigt den Pfad zum Treffer und bevorzugt exakte Namen. Die Eingabe bleibt im Browser. Personen, Medieninhalte und einzelne Einstellungswerte werden dabei nicht durchsucht.
- Ab 980 Pixeln steht das Suchfeld direkt in der Kopfzeile. Darunter öffnet die Lupe die Suche am selben Platz. Pfeiltasten wechseln zwischen Treffern. Enter im Feld fokussiert den ersten Treffer, Enter auf einem Link öffnet ihn. Escape schließt die Liste. Beim Breitenwechsel bleibt der ausgewählte Treffer erhalten.
- Die Beschriftungen sind auf Deutsch, Englisch und Spanisch verfügbar. Ohne JavaScript bleibt das bestehende Menü bedienbar. Am Anmeldebildschirm erscheint keine Verwaltungssuche.
- Vor dem Update sichern und lokale Änderungen prüfen. `admin/fourcms-admin.css` und `admin/fourcms-admin.js` gemeinsam aktualisieren und den Browser-Cache erneuern. Keine Änderung an PHP, Datenbank, Berechtigungen oder Suchindex.
- Chromium und Firefox bestanden die Prüfung in drei Sprachen, Hell und Dunkel und sechs Breiten von 320 bis 1440 Pixeln. Geprüft wurden Menüziele, leere Trefferlisten, Tastatur, Fokus beim Größenwechsel und der Aufruf der Kategorieverwaltung. Ohne Skript wurde der deutsche Menüweg separat geprüft. Bildschirmleser, reale Mobilgeräte und die Freigabe zur Veröffentlichung bleiben offen.

### Lokale Testumgebungen aufräumen

Die Projektregeln erfassen jetzt auch abgebrochene Prüfläufe und reproduzierbare Testarchive. Nach dem bytegenauen Vergleich mit den jeweiligen Revisionen wurden 28 lokale Testarchive entfernt. Ein unveränderter Integrationsbaum entsprach dem Original und den Änderungen aus `a21216c`. Sein Prüfprotokoll bleibt erhalten. Beide Entwicklungsdienste waren danach gesund und die Galerie antwortete mit HTTP 200. Keine Änderung an Installation, Datenbank oder Freigabestatus.

### Mediendetails und Vorschaubilder vor der Wiedergabe

`f8729c3` · `e60a9fd`

- Auf breiten Seiten stehen Titel, Kommentarlink, erlaubte Aktionen und Angaben zum Medium neben der Ansicht. Auf schmalen Seiten folgen unter dem Titel zuerst das Medium und seine Nachbarn, danach die Aktionen und Details. Die Überschrift des Informationsbereichs bleibt für Bildschirmleser erhalten. Ohne Kommentarbereich nutzt der weitere Medienvorschlag auf breiten Seiten beide Spalten.
- Die Detailseite zeigt bei WAV, AIF und AU die lokale Vorschau über den Bedienelementen. Bei MOV, AVI und MPG dient sie als Standbild vor dem Start. Das funktioniert ohne Galerieskript. Fehlt eine geeignete lokale Vorschau, bleibt bei Audio das Dateisymbol erhalten und Video verwendet die Browserdarstellung. Der Player startet weiterhin auf Wunsch. Es entstehen keine zusätzlichen Mediendateien. Eine beschädigte Datei kann im Browser weiterhin ausfallen. Die Galerie prüft Pfad und Endung und verzichtet auf das Dekodieren bei jedem Aufruf.
- Die Galerie prüft die vorhandene Vorschau des geöffneten Eintrags. Ein optionaler Parameter erhält bestehende Aufrufe der Medienfunktion. Sichtbarkeit, Downloadrechte, erlaubte Dateitypen und Datenbankschema bleiben unverändert. Eigene Anpassungen an der Funktion und den Vorlagen vorab in der Vorschau vergleichen.
- Vor dem Aktualisieren Dateien und Datenbank sichern. Die gemeinsame PHP-Datei, die Detailvorlage, die sechs Medienvorlagen und das Galerie-CSS für `default_960px` zusammen aktualisieren. Vorlagen-, PHP- und Browser-Caches erneuern. Ein gemischter Stand kann leere Vorschauen liefern.
- Chromium und Firefox prüften ein Bild, Audio und zwei Videoausrichtungen bei sechs Breiten in Hell und Dunkel. Die Tastaturprüfung ohne Galerieskript umfasste 390 und 1440 Pixel. Chromium prüfte außerdem lange Texte und den Layoutwechsel bei 927 und 928 Pixeln ohne Kommentare und Aktionen. Die Galerieprüfungen bestanden separat mit PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0. Sie decken fehlende Vorschaudateien, Leerzeichen in Dateinamen und eingeschränkte Aktionen ab.
- Sieben bekannte Ausgangsstände der gemeinsamen PHP-Datei führen zum gleichen Ergebnis. Paketprüfung, Rücknahme und Wiederherstellung auf einem neuen Datenbankserver bestanden. Tests mit echten Mobilgeräten und Bildschirmlesern, weitere Codecs und die Rechteprüfung vor der Veröffentlichung bleiben offen.

### Alben und Unterkategorien direkt öffnen

`d072571`

- Startseite und Kategorieansichten verwenden dieselbe Albumdarstellung. Name, Anzahl, Neu-Markierung und seitliche Vorschau bilden ein gemeinsames Linkziel. Ohne verfügbares Vorschaubild erscheint ein Ordnersymbol. Die Auswahl sichtbarer Bilder und die Zählung bleiben unverändert.
- Beschreibungen bleiben vollständig lesbar. Links darin und direkte Unterkategorien lassen sich unabhängig vom übergeordneten Album öffnen. Unterkategorielinks sind mindestens 44 CSS-Pixel hoch. Bei Tastaturbedienung umrandet der Fokus das gesamte Albumziel. Lange Namen umbrechen neben der Vorschau.
- Vor dem Update sichern und lokale Änderungen an `category_bit.html` und `fourcms-gallery.css` in `default_960px` prüfen. Beide Dateien zusammen aktualisieren und zwischengespeicherte Vorlagen und Stile erneuern. Datenbank und Medien bleiben unverändert.
- Chromium und Firefox öffneten Vorschauen und verschachtelte Ziele bei 320, 390, 768 und 1440 Pixeln in Hell und Dunkel. Chromium prüfte zusätzlich leere Alben, lange Namen, Fokus und getrennte Linkziele ohne Galerieskript. Integration und Rücknahme bestanden. Echte Mobilgeräte, Bildschirmleser und die Freigabe zur Weitergabe bleiben offen.

### Galeriesuche mit direkten Kategorietreffern

`1c38414`

- Die Lupe öffnet einen Dialog und setzt den Fokus ins Suchfeld. Escape, Schließen und ein Klick neben den Dialog schließen ihn. Die Eingabe bleibt beim erneuten Öffnen auf derselben Seite erhalten. Die erweiterte Suche ist direkt erreichbar.
- Während der Eingabe erscheinen bis zu fünf passende Kategorien mit ihrem übergeordneten Pfad. Exakte Namen stehen zuerst. Bei mehr Treffern zeigt der Dialog die sichtbare und die gesamte Anzahl. Auch „strasse“ findet „Straße“. Der Dialog nutzt dieselben sichtbaren Links wie das Kategorienmenü. Beim Tippen sendet er keine Suchanfragen. Enter startet die reguläre Mediensuche.
- Ohne Skript oder Dialogunterstützung bleibt die aufklappbare Suche erhalten. Die neuen Beschriftungen liegen auf Deutsch, Englisch und Spanisch vor.
- Vor dem Update sichern und eigene Änderungen in der Vorschau prüfen. Galeriestile und Skript gemeinsam aktualisieren und zwischengespeicherte Dateien erneuern. Keine Änderung an Datenbank, Suchindex oder Berechtigungen.
- Chromium und Firefox bestanden die Suche bei 320, 390, 768 und 1440 Pixeln in Hell und Dunkel sowie ohne Skript bei 320 Pixeln. Chromium prüfte zusätzlich Tastatur, Fokuswechsel, verschachtelte Pfade, ausgeblendete Kategorien und die Treffergrenze. Integration und Rücknahme bestanden. Prüfungen mit Bildschirmlesern und echten Mobilgeräten sowie die Freigabe zur Weitergabe stehen aus.

### Ton und Video direkt in der Galerie abspielen

`424609b`

- In `default_960px` ersetzen Browser-Steuerelemente die bisherigen Einbindungen für WAV, AIF, AU, MOV, AVI und MPG. Die Wiedergabe startet auf Wunsch. Hochformat bleibt vollständig sichtbar. Mit JavaScript erscheinen Fehler auf Deutsch, Englisch oder Spanisch und verschwinden nach erfolgreichem Neustart.
- Das optionale lokale Unteralbum „Klang und Bewegung“ ergänzt drei kurze Töne und zwei minimalistische Animationen mit eigenen Vorschaubildern. Der Import prüft vorhandene Einträge und vermeidet Duplikate. Die Beispiele bleiben außerhalb des Pakets.
- Die erlaubten Dateitypen, die MP3-Vorlage und die beiden anderen Vorlagenfamilien bleiben unverändert. Der Browser muss den Codec unterstützen. Wer abspielen darf, erhält die Mediendaten. Eine ausgeblendete Download-Schaltfläche verhindert keine Kopien.
- Vor dem Update Dateien und Datenbank sichern und die Vorschau auf eigene Vorlagenänderungen prüfen. Die neun Dateiänderungen gegenüber `aa80e84` zusammen übernehmen. Das Datenbankschema bleibt unverändert.
- Chromium und Firefox spielten WAV und beide MOV-Ausrichtungen ab. Chromium prüfte zusätzlich Fehler und erneute Wiedergabe. Die HTTP-Prüfung für Sprachen und Berechtigungen bestand unter PHP 8.4.28, PHP 8.5.13 und PHP 8.6.0 jeweils separat. Paketbau, Rücknahme und Wiederherstellung auf einem neuen Datenbankserver bestanden. Weitere Codecs, mobile Geräte und Weitergaberechte bleiben vor Veröffentlichung zu prüfen.

### Startseiten-Slider im Entwurf

Breite Vorschaubilder füllen die Bühne, Hochformate bleiben vollständig sichtbar. Auf kleinen Bildschirmen steht der Titel unter dem Motiv. Bei mehreren Motiven zeigt die Galerie Fortschritt, Direktwahl und eine Pausefunktion. Der automatische Wechsel nach acht Sekunden pausiert bei Berührung, in ausgeblendeten Tabs und außerhalb des sichtbaren Bereichs. Manuelle Auswahl stoppt ihn. Bei reduzierter Bewegung startet er erst auf Wunsch. Horizontales Wischen erhält den Fokus und lässt vertikales Scrollen zu. Eine Korrektur erhält das Berührungsziel in Firefox. Ohne JavaScript bleibt das erste Motiv erreichbar.

Chromium und Firefox bestanden 16 kombinierte Prüfungen bei vier Breiten in Hell und Dunkel mit emulierter Berührung. Chromium prüfte zusätzlich Tastatur, Fokus, reduzierten Bewegungsumfang und Galerienavigation ohne JavaScript. Die Gestaltung bleibt bis zum Vergleich mit den geöffneten Referenzen vorläufig. CSS und JavaScript gemeinsam aktualisieren. Keine Datenbankänderung.

### Prüfverzeichnis für Seiten, Aktionen und Komponenten

Das neue Verzeichnis erfasst 14 öffentliche Einstiege, den Galerie-Installer und 22 Verwaltungseinstiege einschließlich vier Wartungsplugins. Der Archivassistent wird separat geführt. Die Prüfung gleicht die Quellliste in beiden Sprachen mit dem verifizierten Original, den Patchdateien und der integrierten Galerie ab. Sie macht fehlende Einträge sichtbar und benennt offene Prüfungen für Medienvorlagen, Nebenansichten und Zustände. Die Zuordnung benannter Aktionen ist statisch und ersetzt keine Prüfung im Browser. Keine Änderung an Installation oder Datenbank.

`python3 -B dev/tests/surface_inventory.py` · `docs/SURFACES.de.md`

### Uploadgrenzen und Medienprüfung im Installer

Bei einer Neuinstallation und beim Vergleich mit einer bestehenden Galerie prüft der Assistent vor dem Upload, ob das Original-ZIP von 4images 1.11 in die PHP-Grenzen passt. Ist der Upload deaktiviert oder das Limit eindeutig zu klein, entfällt das Uploadformular. Der unterstrichene Link zum Archiv auf dem Server behält Sprache und Installationsweg bei. Bei knappem Platz für Formularfelder oder unbekannten Grenzen bleibt der Upload mit einem kontrastreicheren Hinweis verfügbar. Der Webserver kann die Anfrage zusätzlich begrenzen.

Nach Eingabe des Einrichtungsschlüssels ersetzt **Medien und Server** den bisherigen Sammelhinweis zur Bildverarbeitung. Der Assistent zeigt den Uploadstatus, PHP-Grenzen, freien Speicher am Galerieverzeichnis und die GD-Unterstützung für JPEG, PNG, GIF und WebP. Er prüft die vier Medienordner einzeln und kennzeichnet fehlende Ordner, Verknüpfungen und fehlenden Schreibzugriff. Diese Hinweise blockieren die Einrichtung nicht. Da die Prüfung keine Testdateien anlegt, kontrolliere bei Problemen auch Zugriffsrechte, Quoten, separate Laufwerke und die erlaubten Dateitypen der Galerie.

Bestehende Galerien benötigen keine Datenbankänderung. Erstelle vor der Aktualisierung ein Backup und prüfe den Dateivergleich. Die Suite erkennt beide bisherigen Einrichtungsdateien anhand ihrer Prüfsummen. Die Rechteprüfung vor Veröffentlichung bleibt offen.

Die Einrichtung lief unter PHP 8.4.28, 8.5.13 und 8.6.0 mit schreibgeschütztem und beschreibbarem Galerieverzeichnis. Die Tests erfassten beide Installationswege, Uploadgrenzen, fehlende Funktionen, Ordnerzustände und die Freischaltung. In Chromium und Firefox wurden die Medienanzeige und der Wechsel zum Serverarchiv auf Deutsch und Englisch im hellen und dunklen Modus bei 320, 749 und 1440 Pixeln geprüft. Das Testpaket zu `df090e9` war bytegenau reproduzierbar. Die Aktualisierung von `4cf9480`, das Zurücksetzen und die Wiederherstellung auf einem neuen Datenbankserver wurden mit Testdaten geprüft.

### Inaktive Bilder und offene Freigaben in der lokalen Demo

`35be7da`

Zwei neue geometrische Illustrationen machen die Filter im ACP mit konkreten Beispielen nutzbar. Im Unteralbum „Stadt und Wege → Interne Auswahl“ ist „Abend am Bergsee“ inaktiv. „Schatten im Innenhof“ wartet auf Freigabe. Die 20 öffentlichen Motive und die leeren Beispielalben bleiben erhalten.

Der optionale Import prüft zuerst Kategorie, Dateinamen und Prüfsummen. Ein erneuter Lauf erkennt das unveränderte Paar. Die [Demoanleitung](dev/demo-gallery/README.md) beschreibt Konflikte, Teilimporte und die Grenzen der Wiedererkennung. Das reguläre lokale Webverzeichnis ist schreibgeschützt. Die Beispiele dienen dort zum Ansehen und Filtern. Die statischen Dateien können über ihre URL erreichbar sein.

Die Tests prüfen beide ACP-Vorschauen, die öffentlichen Listen, Wiederholungen, bearbeitete Einträge und einen erzwungenen Fehler beim zweiten MyISAM-Eintrag. Beide JPEG-Größen lassen sich aus den SVG-Quellen reproduzieren. Die Erweiterung betrifft nur die Entwicklung. Bestehende Installationen benötigen kein Update und erhalten keine Demodaten.

### Bilder und offene Freigaben im ACP-Kategoriebaum

`d71d181`

Die Bildzahl öffnet die Bildverwaltung für genau diese Kategorie. Sie enthält auch inaktive Bilder und weist deren Anzahl separat aus. Ein eigener Link führt bei offenen Uploads direkt zur gefilterten Freigabe. Beide Links funktionieren ohne JavaScript. Fehlt die gewählte Kategorie in der Auswahlliste der Freigabe, bleibt ihre ID ausgewählt.

Der neue Filter lässt sich mit Name, Pfad oder ID kombinieren. Er findet Kategorien ohne eigene Bilder und Uploads, mit inaktiven Bildern, mit offenen Freigaben oder mit einer eigenen Einschränkung der Kategorieansicht. Die Zahlen in der Auswahl gelten für den gesamten Baum. Die Trefferzahl berücksichtigt zusätzlich den Suchtext. Übergeordnete Kategorien bleiben zur Orientierung sichtbar. Zurücksetzen stellt die zuvor aufgeklappten Zweige wieder her.

Die Zählung berücksichtigt nur direkt zugeordnete Einträge. Eine Kategorie ohne eigene Bilder kann gefüllte Unterkategorien haben. Der Sichtbarkeitsfilter prüft die lokale Einstellung. Er berechnet keine effektiven Benutzerrechte. Die Übersicht liest beide Bildtabellen in einer gemeinsamen gruppierten Abfrage. Beim Öffnen eines Links kann sich der Bestand inzwischen geändert haben.

Beim Update Kategorieverwaltung, Ansicht, CSS, JavaScript und Freigabeliste gemeinsam übernehmen. Keine Änderung an Datenbankschema, Medien oder Rechten. Die HTTP-Tests prüfen Zählung und Linkziele unter PHP 8.4.28, 8.5.13 und 8.6.0. Chromium und Firefox prüften die Filter mit Beispieldaten bei vier Breiten von 320 bis 1200 CSS-Pixeln in Hell und Dunkel. Prüfungen mit Screenreader, echten Touchgeräten und großen produktionsnahen Beständen stehen aus.

### Bildraster und vollständige Vorschauen

`919e321`

Auf Startseite, Kategorieseiten, in Suchergebnissen und in der Lightbox gibt es zwei Ansichten. Standardmäßig zeigt das Raster quadratische Ausschnitte. Auf schmalen Geräten passen bei normaler Schriftgröße zwei Bilder nebeneinander. Häufige Gruppen mit acht oder neun Bildern nutzen die verfügbare Breite besser. Die Links zu Rangliste und neuen Bildern stehen direkt an der jeweiligen Überschrift.

Der zweite Schalter zeigt die vollständigen Vorschaubilder neben Titel, Urheber und gegebenenfalls Kommentarzahl. Lightbox-Aktionen bleiben in beiden Ansichten erreichbar. Originaldateien und gespeicherte Vorschaubilder bleiben unverändert. Zeigt eine Kategorieseite nur ein Bild, bleibt die große unbeschnittene Einzelansicht erhalten.

Beide Bereiche der Startseite wechseln gemeinsam. Der Browser merkt sich die Wahl im aktuellen Tab, sofern der Sitzungsspeicher verfügbar ist. Ohne JavaScript bleiben die vollständigen Vorschauen und Angaben sichtbar. Die Schalter sind auf Deutsch, Englisch und Spanisch beschriftet.

Beim Update Galerie-Kontext, Kopf- und Startseitenvorlage, CSS und JavaScript gemeinsam übernehmen. Keine Datenbankänderung oder Neuberechnung von Vorschaubildern nötig.

Geprüft unter PHP 8.4.28, 8.5.13 und 8.6.0. Chromium und Firefox zeigten Startseite und Suchergebnisse in beiden Ansichten bei fünf Breiten von 320 bis 1440 CSS-Pixeln in Hell und Dunkel. Chromium prüfte zusätzlich Tastatur, erzwungene Systemfarben, Seitenwechsel und die Darstellung ohne Skript. Für die sichtbaren Lightbox-Aktionen wurde ein Testdokument verwendet. Die HTTP-Tests prüfen Speichern, Entfernen und Berechtigungen separat. Screenreader und echte Touchgeräte stehen aus.

### Unterkategorien im Galeriemenü finden

`0e86c2e`

Ab zwei sichtbaren Kategorien lässt sich das Menü auf jeder Galerieseite durchsuchen. Auch eingeklappte Alben sind erreichbar. Der Pfad unterscheidet gleichnamige Treffer. Beispielsweise findet „Stadt Passstrassen“ das Album „Passstraßen“ unter „Stadt und Wege › Fernwege“.

Die Suche verarbeitet ausschließlich die bereits für den Besucher ausgegebenen Links im Browser. Eingabe setzt den Fokus auf den ersten Treffer. Escape leert zuerst den Filter und schließt beim nächsten Drücken das Kategorienmenü. Aufgeklappte Zweige bleiben erhalten. Ohne JavaScript bleibt der Baum direkt bedienbar. Die Beschriftungen liegen auf Deutsch, Englisch und Spanisch vor.

Beim Update Galerie-Kontext, Kopfvorlage, CSS und JavaScript gemeinsam übernehmen. Keine Datenbankänderung. Die HTTP-Tests prüfen auch eingeschränkte Zweige. Chromium und Firefox wurden bei 320, 749, 960 und 1440 CSS-Pixeln in Hell und Dunkel mit und ohne Skript geprüft. Ein zusätzlicher Chromium-Test unterscheidet gleichnamige Ziele. Screenreader und echte Touchgeräte stehen noch aus.

### Alle 62 Einstellungen im ACP durchsuchen

`2199109`

Die sieben Einstellungsbereiche teilen sich eine Suche. Begriffe lassen sich kombinieren, etwa „Uploads Breite“. Auch technische Feldnamen wie `max_thumb_width` funktionieren. Jeder Treffer zeigt seinen Bereich und gegebenenfalls die Gruppe. Die Suche läuft lokal und berücksichtigt ausschließlich Bezeichnungen, Gruppen, Bereiche und Feldnamen. Konfigurationswerte und Eingaben bleiben außen vor.

Die Eingabetaste im Suchfeld fokussiert den ersten Treffer. Escape leert die Suche. Ein gewählter Treffer führt zum Feld oder zur ausgewählten Option. Sprünge im selben Bereich behalten den Entwurf. Auch Fehlerverweise verwenden jetzt dieselben übersetzten Bezeichnungen wie die Felder.

Bei Änderungen erscheint ein Hinweis. Beim Verlassen kann der Browser zusätzlich nachfragen. Speichere vor dem Bereichswechsel, da Browser die Rückfrage unterdrücken können und kein Entwurf dauerhaft gespeichert wird. Ohne JavaScript bleiben die sieben Bereiche über die Hauptnavigation erreichbar.

Beim Aktualisieren die ACP-Ansicht, das Stylesheet und das neue Skript gemeinsam übernehmen. Keine Schemaänderung. Die HTTP-Tests prüfen alle Ziele aus jedem Bereich unter PHP 8.4.28, 8.5.13 und 8.6.0. Chromium und Firefox prüften mit Testdaten die Tastaturbedienung, die Rückfrage und das Beibehalten von Eingaben in Hell und Dunkel bei 320 und 1100 CSS-Pixeln. Prüfungen mit Screenreader und auf Touchgeräten stehen aus.

### Installationsart wählen und vorhandene Galerien im Browser vergleichen

`3bacc9b`

Der temporäre Assistent unterscheidet beim Einstieg zwischen einer neuen Galerie und einer vorhandenen Installation von 4images 1.11 oder 4cms. Er nennt die Originalabhängigkeit, zeigt den Sicherungshinweis vor der Auswahl und führt nur bei der Neuinstallation zur Vorbereitung eines neuen Galerieverzeichnisses.

Für eine bestehende Galerie gibt der Betreiber eine isolierte Wiederherstellung über die PHP-Prozessvariable `FOURCMS_EXISTING_SITE` vor. Ohne diese Angabe erklärt der Assistent die Einrichtung und den alternativen CLI-Weg. Nach Bestätigung und Eingabe des privaten Schlüssels vergleicht er die Kopie anhand des Original-ZIP vom Rechner oder Server. Browser und `--plan-existing` verwenden denselben Vergleich. Konflikte sind aufgeklappt, geplante Ergänzungen und Ersetzungen separat einsehbar. Bei Konflikten bleiben die Zahlen vorläufig.

Die Vorschau führt die Galeriekonfiguration nicht aus. Sie prüft weder Datenbank noch Medien, Konfigurationswerte oder zusätzliche Dateien. Bereitstellung, Sicherungspunkt, Aktivierung und Rücknahme bleiben auf der Kommandozeile. Die [Aktualisierungsanleitung](docs/UPDATING.de.md) beschreibt Leserechte, Sicherung und Ablauf. Bereits installierte Galerien benötigen keine Schemaänderung. Verwende das aktualisierte Paket außerhalb der Galerie und öffne den Einstieg neu, falls noch ein älteres Formular offen ist.

Die Browserprüfung unter PHP 8.4.28, 8.5.13 und 8.6.0 verglich Pfade und Anzahlen mit der CLI bei unverändertem Original, aktuellem 4cms, lokaler Anpassung und fehlender Konfiguration. Dateiinhalte, Modi und Änderungszeiten blieben erhalten. Chromium und Firefox zeigten Auswahl, Formular und Bericht bei 320, 768 und 1440 CSS-Pixeln, bei 768 auch ohne JavaScript. Der externe GitHub-Abruf wurde in diesem Durchlauf nicht wiederholt.

### Paketdateien prüfen und beide Installationswege aus dem ZIP erproben

`4304a53` / `0acafa1`

Das lokale Prüfpaket enthält jetzt `SHA256SUMS`. Nach dem Vergleich des gesamten ZIP mit einer unabhängig bezogenen Prüfsumme lassen sich die 314 Nutzdateien und das Manifest vor dem ersten Skriptaufruf mit `sha256sum --check --strict SHA256SUMS` prüfen. Fehlende oder veränderte Einträge führen zum Fehler. Zusätzliche Dateien erfasst die Liste nicht. Deshalb in ein leeres privates Verzeichnis entpacken. Die [Paketanleitung](docs/PACKAGE.de.md) trennt Neuinstallation und Aktualisierung einer bestehenden Galerie.

Der Pakettest vergleicht Vorschau und bereitgestellte Änderungen, anschließend den gesamten aktivierten Dateibestand mit einer frischen Integration. Lokale Konfiguration, Testmedien, eine eigene Datei und das entfernte Installationsskript werden dabei berücksichtigt. Nach der Rücknahme müssen Inhalte und Dateimodi wieder dem Ausgangszustand entsprechen. Beide Webtests akzeptieren ein konkretes ZIP und lehnen Abweichungen vom gewählten Build vor der Einrichtung ab.

Mit dem Paket aus `4304a53` wurden Neuinstallation sowie Rücknahme und Wiederherstellung auf einem neuen Datenbankserver geprüft. Ausgehend von 4images 1.11 gab es 90 neue und 83 ersetzte Dateien. Ausgehend von 4cms `a72f5c4` änderten sich vier Dateien. SQL, Medien und ACP-Anmeldung wurden mit synthetischen Daten geprüft. Web-PHP 8.4.28, 8.5.13 und 8.6.0, Kommandozeile 8.5.13.

Keine Änderung an laufenden Galerien oder am Datenbankschema. Der vorherige Paketstand `3de3d50` bleibt bytegleich reproduzierbar. Eigene Anpassungen, Wiederherstellung im Zielsystem, Vertriebsrechte und Veröffentlichung bleiben separat zu prüfen beziehungsweise freizugeben.

### Die vorderen Plätze der Bilderrangliste auf einen Blick

`a75c952`

Auf breiten Seiten stehen die ersten drei Bilder nebeneinander. Darunter folgen kompakte Einträge in zwei Spalten. Auf schmalen Seiten bekommt Platz eins die große Vorschau. Auch Kategorien mit nur einem oder zwei Treffern nutzen die verfügbare Breite. Platznummern stehen neben dem Titel und lassen das gesamte Motiv sichtbar. Beim Navigieren mit der Tastatur werden Vorschau und Titel gemeinsam hervorgehoben. Album und Profil bleiben separat erreichbar.

Die Darstellung funktioniert ohne JavaScript. Browser ohne CSS-Containerabfragen zeigen eine einspaltige Liste. Sortierung, Sichtbarkeit, Verweise und Datenbank bleiben unverändert. Beim Update das mitgelieferte Galerie-Stylesheet erneuern und gegebenenfalls dessen Cache leeren.

Chromium und Firefox wurden bei 320 bis 1440 CSS-Pixeln in Hell und Dunkel geprüft, Firefox zusätzlich bei 320 Pixeln mit 32 Pixel großer Standardschrift. Der wiederholbare Browsertest prüft 1, 2, 3 und 10 Einträge auf überdeckte Texte, Reihenfolge und beide Bewertungsangaben. Die HTTP-Tests prüfen unter anderem die vier Sortierungen und nicht sichtbare Kategorien.

### Oberkategorie beim Anlegen und Verschieben gezielt auswählen

`a42a40b`

Im ACP lässt sich die Oberkategorie nach Name, Pfad oder exakter Nummer wie `#12` suchen. Vollständige Pfade und Nummern unterscheiden gleichnamige Ziele auch über viele Ebenen hinweg. Die Suche verwendet dieselben Regeln wie der Kategoriebaum und zeigt jeweils 30 weitere Treffer an. Eigene Unterkategorien bleiben beim Verschieben ausgeschlossen.

Die Eingabetaste im Suchfeld fokussiert den ersten Treffer. Erst die Auswahl ändert das Formular. Escape schließt die Suche. Beim Wechsel zurück zu einem Ziel bleibt die zuvor gewählte Reihenfolge verfügbar. Eine neue Suche beginnt oben. Nach der Rückkehr über den Browser werden Zielanzeige und verfügbare Positionen erneut abgeglichen. Ohne JavaScript bleibt die eingerückte Auswahlliste bedienbar.

Die Änderung umfasst die ACP-Ansicht, JavaScript und CSS. Alle drei Dateien gemeinsam aktualisieren. Datenbank, Rechte und Speicherformat bleiben unverändert. Die Oberfläche unterstützt Deutsch, Englisch und Spanisch.

Geprüft mit verschachtelten Testdaten in Chromium, einschließlich gleicher Namen, Schrägstrichen, langen Einträgen, Fehlerhinweisen und der Auswahl ohne JavaScript. Tastatur und Darstellung zusätzlich in Chromium und Firefox bei 320 und 1100 CSS-Pixeln in Hell und Dunkel geprüft. Die HTTP-Tests liefen mit PHP 8.4.28, 8.5.13 und 8.6.0. Die Prüfung mit Screenreader und auf Touchgeräten steht aus.

### Hervorgehobene Bilder auf der Startseite durchblättern

`e8c51ca`

Das hervorgehobene Bild bleibt vollständig sichtbar. Ein kleines dekoratives Canvas erzeugt aus der bereits geladenen Vorschau einen weichen Hintergrund in den Bildfarben. Dafür braucht es weder einen weiteren Medienabruf noch eine zusätzliche Bilddatei. Unterstützte Browser blenden den Hintergrund bei erzwungenen Farben oder reduzierter Transparenz aus. Ohne JavaScript bleiben das erste Bild und die Verweise erreichbar.

Die Steuerung steht unter dem Bild. Die Position ist auf breiten Bildschirmen sichtbar und bleibt auf schmalen für Hilfstechnologien verfügbar. Liegt der Fokus auf einem Auswahlpunkt, wechseln die Pfeiltasten nach links und rechts auch über das Listenende hinaus. Pos1 und Ende wählen das erste und letzte Bild. Der Wechsel erfolgt ausschließlich auf Wunsch. Symbole unterscheiden Rangliste, neue Bilder, Kategorien und erweiterte Suche.

Bei großer Standardschrift auf kleinen Bildschirmen rückt die Farbauswahl unter Menü und Suche. Die Schnellzugriffe stehen untereinander und die Bildauswahl bleibt zusammen. Das behebt zwei im Review beobachtete Probleme. Die Kopfzeile ragte über den Bildschirm hinaus und die Auswahlpunkte bildeten eine lange senkrechte Reihe.

Gleiche eigene Änderungen an Startseitenvorlage, Galerie-CSS und JavaScript gemeinsam ab und aktualisiere zwischengespeicherte Dateien. Medien, Datenbank und Zugriffsrechte bleiben unverändert.

Chromium und Firefox deckten 66 Kombinationen ab, darunter Einzelbild, deaktiviertes JavaScript, erzwungene Farben und vergrößerte Schrift. WebKitGTK 2.54 prüfte den Bildwechsel bei 320, 768 und 1440 Pixeln. HTTP-Prüfungen bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Safari auf Geräten und die Ansagen von Screenreadern bleiben ungeprüft.

### Eingerichtete Galerie auf einem leeren Server wiederherstellen

`f48bc33`

Die Upgrade-Probe beginnt wahlweise mit installiertem 4images 1.11 oder einem vertrauenswürdigen früheren 4cms-Paket. Beim Original änderten sich 173 Dateien. Ausgehend von `080215d` änderten sich nur Detailvorlage und Galerie-Stylesheet. Das Datenbankschema blieb in beiden Fällen erhalten. Die Dateizahlen gelten für diesen Prüfstand.

Der Test vergleicht Vorschau und Vorbereitung, prüft die Rücknahme am gesamten Dateibestand und entfernt danach den ursprünglichen Testserver, die Testgalerie und die Dateisicherungen der Updatefunktion. Für den Neuaufbau nutzt er das geprüfte Original, gegebenenfalls das frühere 4cms-Paket, gesicherte Konfiguration, eine eigene Datei, SQL und zugehörige Medien. Geprüft werden Pfade, einfache Dateirechte, Prüfsummen, ausstehende Uploads, leere Verzeichnisse, wiederhergestellter SQL-Dump, Updateplan, ausgelieferte Bilder, Vorlagenstand und ACP-Anmeldung.

Beide Wege bestanden mit Web-PHP 8.4.28, 8.5.13 und 8.6.0 sowie CLI-PHP 8.5.13. Geändert wurden Entwicklungsprüfungen und [Wiederherstellungshinweise](docs/UPDATING.de.md). Der Test richtet Datenbankrechte separat ein. Angepasste Installationen benötigen weiterhin eine eigene geprüfte Sicherung, Rechtevergabe und Wiederherstellungsplanung.

### Dateiänderungen vor einem Update prüfen

`8d76d44`

Mit `--plan-existing` zeigt die CLI für eine eingerichtete Galerie blockierende Pfade, Ergänzungen und Ersetzungen samt Prüfsummen. So fallen eigene Änderungen auf, bevor ein Updateverzeichnis entsteht. Die Vorschau verwendet dieselbe Dateiauswahl wie die Vorbereitung. Bei Konflikten bleibt der gesamte Vorgang blockiert. Eine unvollständige Berichtsausgabe führt ebenfalls zum Fehler.

Die neue [Updateanleitung](docs/UPDATING.de.md) gehört zum Paket. Bestehende Prüfberichte und Sicherungsbelege behalten ihr Format. Die Vorschau benötigt die originale lokale 4images-1.11-ZIP und temporären Speicher. Sie verändert die Galerie nicht. Datenbank, Medien, eigene Zusatzdateien und Konfigurationsinhalte benötigen eine separate Sicherung und Prüfung. Produktive Updates bleiben offen.

Unter PHP 8.4.28, 8.5.13 und 8.6.0 stimmten Vorschau und vorbereitete Änderungen in den Testfällen überein. Geprüft wurden auch unveränderte Installationen, Konflikte, Aktivierung und Rücknahme. Der Pakettest prüft die Vorschau aus dem entpackten ZIP und unter Linux einen fehlgeschlagenen Schreibvorgang.

### Bild, Bilddaten und Diskussion auf der Detailseite

`0773145`

Auf breiten Bildschirmen stehen Bild und Informationen nebeneinander. Wer das Bild eingestellt hat und wann, steht vor Beschreibung und Schlagwörtern. Auf schmalen Geräten folgen die Daten unter dem Bild und seinen Aktionen. Hochformat, Querformat und quadratische Bilder bleiben vollständig sichtbar. Breite Tabellen in Beschreibungen lassen sich innerhalb des Feldes scrollen.

Wenn Kommentare sichtbar sind, führt ihre Anzahl am Titel direkt zur Diskussion und setzt den Tastaturfokus dorthin. Das funktioniert ohne JavaScript. Bei fehlendem Leserecht entfällt der Link. In der Zufallsempfehlung folgt die Tab-Reihenfolge der sichtbaren Reihenfolge.

Das Update ändert die Detailvorlage und das Galerie-Stylesheet im Set `default_960px`. Eigene Änderungen an beiden Dateien vorher sichern und abgleichen. Datenbank, Originalmedien und Berechtigungen bleiben unverändert.

Chromium und Firefox prüften 60 Kombinationen aus Bildformat, Breite und Farbschema ohne JavaScript. Hinzu kamen Tastaturtests sowie Chromium-Prüfungen für Nachbarbilder, lange Kommentare und breite Beschreibungen. Die isolierten HTTP-Tests unter PHP 8.4.28, 8.5.13 und 8.6.0 prüften unter anderem gesperrte Diskussionen. Safari und Screenreader wurden für diesen Schritt nicht geprüft.

### Mehr Platz für Bilder in kleinen Kategorien

`b284c15`

Die Galerie passt das Raster an die Anzahl der Bilder auf der aktuellen Seite an. Ein einzelnes Werk erhält eine große, unbeschnittene Vorschau. Titel und Aktionen stehen auf breiten Bildschirmen daneben und auf schmalen darunter. Zwei bis vier Bilder nutzen die verfügbaren Spalten. Vier Bilder bilden auf Tablets zwei gleichmäßige Reihen. Das Zufallsbild bleibt als kleinere Empfehlung erreichbar. Das gilt auch für die letzte Seite einer umfangreichen Kategorie.

Das Update ersetzt das bekannte Galerie-Stylesheet im Set `default_960px`. Eigene CSS-Anpassungen vorher sichern und abgleichen. Datenbank, Rechte, Bilddateien und Seitenauswahl bleiben unverändert.

30 Layoutfälle in Chromium prüfen unter anderem lange Titel und Aktionen. 72 Aufrufe der lokalen Demo in Chromium und Firefox deckten Hell und Dunkel bei 320, 768 und 1440 Pixeln ab, einschließlich Unterkategorien, leerer Kategorie und Folgeseite. Integration und Rücknahme bestanden den CLI-Test.

### Vorlagen finden und Änderungen vor dem Speichern prüfen

`7095a90`

Das ACP öffnet das konfigurierte Vorlagenset, trennt Mediendateien von den übrigen Vorlagen und filtert nach Dateinamen. Auch bei Schreibschutz lassen sich HTML, XML, CSS, JavaScript und Text einsehen. Hinweise auf leere Trefferlisten und nicht verfügbare Dateien gibt es auf Deutsch, Englisch und Spanisch.

Vor dem Speichern vergleichst du den Quelltext und bestätigst die Sicherung. Der Editor nennt die erste geänderte Zeile. Mit JavaScript kannst du direkt dorthin springen. Der Server prüft Entwurf und Dateistand erneut, ersetzt die Datei und kontrolliert ihren Inhalt. Bei zwischenzeitlichen Änderungen kannst du deinen Entwurf kopieren und beide Fassungen abgleichen. Markup, Leerraum, eine vorhandene UTF-8-BOM und einheitliche Zeilenenden bleiben erhalten.

Das Datenbankschema bleibt unverändert. Separat bezogenes 4images 1.11 bleibt Voraussetzung. Vor Veröffentlichung sind die Vertriebsrechte zu prüfen. Die [Integrationsanleitung](docs/INTEGRATION.de.md) erklärt Grenzen und den Umgang mit eigenen Anpassungen.

Isolierte HTTP-Tests deckten beschreibbare und schreibgeschützte Installationen unter PHP 8.4.28, 8.5.13 und 8.6.0 ab. Chromium, Firefox 157 und WebKitGTK 2.54 prüften den Vergleich bei 320 und 1440 Pixeln mit und ohne JavaScript. Firefox bestand auch den Tastaturtest. Safari selbst ist noch ungeprüft.

### Statistikänderungen vor dem Speichern prüfen

`7f17611`

**Bedienung.** Unter Systemwerkzeuge → Statistiken zurücksetzen ersetzt ein responsives Tabler-Formular die sofortigen Einzeländerungen. Es funktioniert ohne JavaScript auf Deutsch, Englisch und Spanisch. Wähle ausdrücklich alle Kategorien oder eine Kategorie anhand von Nummer und Pfad. Bei einer Einzelkategorie bleiben Unterkategorien unberührt. Inaktive Bilder zählen mit. Ausstehende Uploads und die Abstimmungshistorie bleiben erhalten.

**Werte.** Leere Felder bleiben unverändert. Null setzt einen Wert zurück. Kategorieaufrufe, Bildaufrufe, Downloads und Stimmen akzeptieren ganze Zahlen von 0 bis 4294967295. Bewertungen von 0 bis zum konfigurierten Maximum akzeptieren Punkt oder Komma und bis zu zwei Nachkommastellen. Nachkommastellen gehen beim Speichern nicht mehr verloren. Bewertung und Stimmen bleiben unabhängig einstellbar.

**Vorschau.** Prüfe den gewählten Bereich, die Anzahl der Kategorien und Bilder sowie Zielwert und Anzahl tatsächlicher Änderungen je Feld. Bei unveränderten Werten entfällt die Schreibaktion. Die jeweils letzte Vorschau gilt in der Sitzung 15 Minuten. Änderungen an betroffenen Datensätzen, Zuordnungen oder ausgewählten Zählern können eine neue Vorschau erfordern. Zum Speichern sind ein geschütztes Formular und die Bestätigung von Sicherung und Umfang nötig. Alte direkte Schreibaufrufe müssen auf diesen Ablauf umgestellt werden.

**Betrieb und Wiederherstellung.** Vorher eine wiederherstellbare Datenbanksicherung anlegen. Bei großen oder stark besuchten Galerien ein ruhiges Zeitfenster wählen. Beim Anwenden sperrt 4cms beide Tabellen, vergleicht den Ausgangsstand und prüft das Ergebnis. Das temporäre Protokoll kann Speicherplatz im PHP-Temp-Verzeichnis benötigen. InnoDB unterstützt den Transaktionsrücklauf. Bei MyISAM versucht 4cms nach einem abgefangenen Fehler, die früheren Werte wieder einzutragen und zu prüfen. Bei Prozessabbruch kann die Änderung unvollständig bleiben. Bei unklarem Ergebnis Schreibzugriffe anhalten, Datenbank mit der Sicherung vergleichen und gegebenenfalls wiederherstellen. Erst danach eine neue Vorschau erstellen. Eigene Vorlagen mit Seitencache können bis zum Ablauf ältere Werte anzeigen.

**Integration und Prüfung.** Die Integration erhält den Originalhinweis in `admin/stats.php` und ergänzt zwei eigene PHP-Dateien. Es gibt keine Schemaänderung. Die isolierten HTTP-Tests auf MariaDB 10.11 prüfen Einzel- und Gesamtauswahl, fehlende Bestätigung, geänderte Zähler und Zuordnungen, erneute Übermittlung sowie erzwungene Schreibfehler bei InnoDB, MyISAM und gemischten Tabellen. Eine absichtlich unvollständige MyISAM-Wiederherstellung löste den Warnhinweis aus. Chromium zeigte Eingabe und Vorschau in einer Testansicht bei 320 Pixeln in Hell und 1100 Pixeln in Dunkel. Lasttests mit großen Galerien, weitere Browser und die Vertriebsfreigabe stehen aus.

### Kategorien im ACP per Pfad finden und im Baum öffnen

`49283f0`

Bei gleichnamigen Kategorien grenzt ein Pfad wie `Stadt / Fernwege` die Suche auf aufeinanderfolgende Ebenen ein. Teilnamen sind erlaubt. Namen mit einem Schrägstrich bleiben auch wörtlich auffindbar. Die Suche nach Name und exakter `#ID` bleibt erhalten. Der Browser erfasst die Elternbeziehungen beim Laden einmal und nutzt sie bei jeder Eingabe.

**Im Baum zeigen** beendet die Suche, öffnet den Pfad und die direkten Unterkategorien und setzt den Tastaturfokus auf den gewählten Eintrag. Andere Zweige behalten ihren vorherigen Zustand. Damit sind Nachbarn beim Sortieren wieder sichtbar. Sortieren und Löschen bleiben während der Suche ausgeblendet. Der Sprung selbst ändert keine Daten. Escape und das Leeren der Suche stellen die vorherige Ansicht wieder her.

Die Bedienung ist auf Deutsch, Englisch und Spanisch verfügbar. Ohne JavaScript bleibt der normale Kategoriebaum bedienbar. Ansicht, Skript und CSS gemeinsam aktualisieren und bei Bedarf den statischen Cache erneuern. Es gibt keine Datenbankänderung.

Das unabhängige Review deckte auf, dass Chromium ein angefordertes 320-Pixel-Fenster auf 500 Pixel verbreiterte. Der Test misst nun die tatsächliche Breite. Die gerenderte ACP-Testansicht bestand bei 320 Pixeln in Hell und 1100 Pixeln in Dunkel. Geprüft wurden unter anderem doppelte Namen, verwaiste Kategorien, Fokus, Tastatur und das Wiederherstellen der Zweige. Die isolierten HTTP-Läufe prüften zusätzlich die ausgelieferte Ansicht. Weitere Browser bleiben für diese Änderung offen.

### Über den Seitenfuß zwischen Alben wechseln

`e7463a9`

Am Ende von Galerie-, Such-, Ranglisten- und Bildseiten führen direkte Links zu den sichtbaren Hauptkategorien. Auf Albumseiten kommen die direkten Unterkategorien hinzu. In einer Kategorie ohne sichtbare Unterkategorien führt der Weg zu benachbarten Alben und zur übergeordneten Kategorie. Die Links übernehmen Reihenfolge, Sprache und Rechte aus dem Hauptmenü. Dafür ist keine weitere Datenbankabfrage nötig. Bei leerer Galerie entfällt der Abschnitt.

Pro Gruppe sind acht Ziele direkt sichtbar. Weitere lassen sich ohne JavaScript öffnen. Liegt die aktuelle Hauptkategorie hinter dieser Grenze, öffnet sich die Liste von selbst. Dieser Fall fiel im unabhängigen Review auf. Die bisherigen Links, der Sprung nach oben und die Hinweise zu 4images bleiben erhalten.

Beim Aktualisieren gehören Galeriekontext, Fußvorlage und kompiliertes CSS zusammen. Die Integration erkennt den vorherigen Stand. Eigene Vorlagen müssen die neuen Variablen selbst einbinden. Datenbank und Medien bleiben unverändert.

Die HTTP-Tests prüfen leere Galerien, sichtbare und gesperrte Zweige, die spanische Elternverknüpfung sowie acht und neun Hauptkategorien. Chromium prüfte die Navigation bei 320, 390, 959, 960 und 1440 Pixeln und folgte einem Nachbaralbum. Die Sichtprüfung umfasste Hell bei 320 und Dunkel bei 1440 Pixeln. Firefox zeigte den Seitenfuß bei 390 Pixeln Breite auch mit deaktiviertem JavaScript. Hier wurde die Darstellung geprüft. Der Interaktionstest lief in Chromium. Der CSS-Neubau und die beiden Testpakete waren jeweils bytegleich. Die Veröffentlichungsrechte bleiben offen.

### Originalarchiv von 4images 1.11 im Browser einbinden

`46cf446`

Der zweisprachige Assistent akzeptiert das Original-ZIP als Upload, ein privat abgelegtes Serverarchiv oder den festgelegten GitHub-Abruf. Er nutzt dieselbe Prüfung und Vorbereitung wie die Kommandozeile. Es entsteht eine Galerie ohne separate Vorinstallation des Originals. Das private Protokoll bleibt außerhalb der Galerie. Einrichtungsschlüssel und Bestätigung des Sicherungshinweises sind erforderlich. Belegte Ziele bleiben unverändert. Vor der Datenbankeinrichtung ist das Webverzeichnis manuell umzustellen. Für bestehende Galerien bleibt der separate Ablauf erhalten. Die Vertriebsrechte sind noch zu klären.

Die Tests für Upload und Serverarchiv prüften Ablehnung, Wiederholung nach Fehlern und den Wechsel zum Datenbankformular auf allen drei PHP-Versionen. Separate Apache-Läufe prüften Installation und ACP-Anmeldung. PHP 8.5 rief zusätzlich den echten GitHub-Stand ab und verifizierte ihn über die Kommandozeile. Chromium prüfte den Upload und die Darstellung bei 320, 768 und 1440 Pixeln. Andere Browser-Engines sind hier ungeprüft. Die eigenständige Integration aus dem Testpaket bestand.

### Galeriedarstellung auf skriptfreien Mitgliederseiten übernehmen

- Galerie und Verwaltung haben getrennte Darstellungseinstellungen. Die Passwortzurücksetzung und der Galeriehinweis bei zu großen Uploads übernehmen jetzt die gespeicherte Wahl Hell oder Dunkel. Beim Besuch einer regulären Galerieseite wird sie im Sitzungscookie `fourcms_gallery_palette` hinterlegt. Es gilt nur für den aktuellen Host und den Installationspfad von `member.php`. Es enthält ausschließlich den Farbnamen, verwendet SameSite=Lax und bei HTTPS zusätzlich Secure. Die Wahl System entfernt es.
- Ohne dieses Cookie folgen die Sonderseiten dem Betriebssystem. Das gilt auch beim direkten Aufruf nach Ablauf des Cookies, bis eine reguläre Galerieseite die gespeicherte Wahl wieder überträgt. Eine nur im aktuellen Tab verfügbare Auswahl kann von der gemeinsamen Einstellung abweichen. Lehnt der Server oder Proxy einen Upload bereits vor dem PHP-Aufruf ab, bestimmt er seine eigene Fehlerseite.
- Die Galerie folgt Änderungen der Systemfarben auch bei ausgefallenem Galerieskript. Beide Ansichten verwenden gemeinsame Farbdefinitionen und den deutlicheren Feldrand im Dunkelmodus. Die Passwortzurücksetzung bleibt skriptfrei. Mitgliederroute, Upload-Hilfsdatei, Galerieskript und gebautes CSS gemeinsam aktualisieren. Keine Datenbankänderung und keine entfernten Funktionen. Das Einstellungscookie in der Betriebsdokumentation berücksichtigen. Die Prüfung der Vertriebsrechte bleibt offen.
- Chromium prüfte gegensätzliche System- und Galeriefarben, Systemwechsel, Wiederherstellung und blockiertes Galerie-JavaScript. Andere Browser-Engines bleiben ungeprüft. Node prüfte Unterverzeichnisse, HTTPS, Speicheränderungen, die tablokale Auswahl und blockierte Cookie-Schreibzugriffe. Apache lieferte bei allen drei PHP-Versionen die gestaltete HTTP-413-Antwort. Jeder Lauf enthielt genau die eine erwartete Warnung zur POST-Größe. Der PHP-8.6-Entwicklungsserver antwortete bereits vor der PHP-Ausführung mit seiner eigenen 413-Seite. Alle acht bekannten Stände der Mitgliederroute führten zum selben Ergebnis. Die beiden Testarchive waren bytegleich und die eigenständige Integration gelang. · `3d3f51f` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/theme-sync-{apache84,apache85,apache86,browser2,unit,history,distribution}.txt`

### Einzelne Galeriekommentare lesen und verlinken

- Die Diskussion zeigt die tatsächliche Anzahl der geladenen Beiträge. Jeder Beitrag erhält eine Autorenzeile, ein verlinktes Datum, einen Betreff und die volle Breite für den Text. Der Datumslink hebt den Beitrag hervor. Bestehende `#comment`-Verweise funktionieren weiter. Lange Namen und Titel brechen auf schmalen Bildschirmen um.
- Die verschachtelten Layouttabellen, die Abstandsgrafik und leere Spaltenüberschriften entfallen. Eine leere Diskussion zeigt einen lokalisierten Hinweis. Wer schreiben darf, kann bei vorhandenen Beiträgen direkt zum Formular springen. Lese- und Schreibrechte gelten weiterhin getrennt.
- Ein Klick auf den Mitgliedsnamen öffnet Kontoinformationen, Status und verfügbare Kontaktlinks. Bei Gästen stehen Name und Rolle. Moderationsaktionen und die nur für Administratoren sichtbare IP-Angabe bleiben beim jeweiligen Beitrag. Formular, Formatierung und Verifizierung bleiben erhalten.
- Der optionale lokale Demoimport ergänzt zwei gekennzeichnete Gastbeiträge zu „Gewebe aus Licht und Schatten“. Ein erneuter Lauf erkennt das unveränderte Paar. Eine individuell bearbeitete Diskussion stoppt diesen optionalen Schritt. Bei späteren Katalogimporten `--discussion` weglassen. Die Demoanleitung enthält die Befehle. Die Beispielbeiträge gehören nicht zum Veröffentlichungspaket.
- Detailroute, Galeriekontext, beide Vorlagen und gebautes CSS gemeinsam aktualisieren. Eigene Anpassungen an `comment_bit.html` vor der Integration prüfen. Keine Datenbankmigration erforderlich. Vertriebsrechte und Veröffentlichungsfreigabe bleiben offen.
- Chromium prüfte Direktlinks, lange Texte und Layout bei 320, 390, 768 und 1440 Pixeln mit heller oder dunkler Systemdarstellung. Andere Browser-Engines bleiben ungeprüft. HTTP-Tests umfassten leere, gemischte und verborgene Diskussionen, Kontaktfreigaben, Moderationslinks und Formularzugriff. Temporäre Tabellen bestätigten wiederholte Importe, Zählerkorrektur und den Erhalt eigener Änderungen. Alle sieben bekannten Eingangsstände der Detailroute ergaben dasselbe Ergebnis. Zwei Testarchive waren bytegleich und die eigenständige Integration gelang. · `f2f8a70` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/discussion-{check84,check85,check86,browser,seed-check,history,distribution}.txt`

### Vorschau auf benachbarte Bilder in der Detailansicht

- Die Links zum vorherigen und nächsten Bild zeigen Richtung, Titel und eine unbeschnittene lokale Vorschau. Auf schmalen Bildschirmen stehen die Links untereinander. Bei fehlenden oder externen Vorschaudateien bleibt der Titel anklickbar. Der leere Alternativtext verhindert, dass Screenreader den Titel doppelt vorlesen.
- Die Detailansicht verwendet die bereits nach Zugriffsrechten gefilterten Nachbarbilder ohne zusätzliche Datenbankabfrage. Albumcover und Nachbarbilder teilen sich die Prüfung lokaler Vorschaudateien und die URL-Kodierung. Beim Update die Detailroute, den Galeriekontext, das Detailtemplate und das gebaute Stylesheet gemeinsam aktualisieren. Keine Datenbankänderung und keine entfernten Funktionen. Die Vertriebsrechte bleiben zu prüfen.
- Der Navigationstest folgt den Links in beide Richtungen bei 320, 768 und 1440 Pixeln und gleicht die Vorschaudateien mit den Demotiteln ab. HTTP-Tests prüfen den Textlink bei fehlender Vorschau. Das Original und fünf bekannte frühere Stände der Detailroute ergaben dasselbe Ergebnis. Die Testarchive waren bytegleich und die eigenständige Integration gelang. Die Browserprüfung beschränkt sich auf Chromium. · `beae7a7` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/neighbors-{check84,check85,check86,browser,history,distribution}.txt`

### Bilder im ACP über Unterkategorien hinweg finden und die Ansicht wechseln

- Der Filter durchsucht standardmäßig die gewählte Kategorie. Auf Wunsch berücksichtigt er alle Unterkategorien. Vollständige Pfade unterscheiden gleichnamige Alben. Trefferzahl, weitere Filter und Folgeseiten berücksichtigen dieselbe Auswahl.
- Beim Wechsel zwischen Liste und Raster bleiben markierte Bilder und aufgeklappte Dateinamen erhalten. Mit JavaScript und verfügbarem lokalem Speicher merkt sich der Browser die Ansicht. Browser ohne CSS-Unterstützung für :has zeigen die Liste.
- Die Suche führt direkt zum Hinzufügen von Bildern. Fehlende Vorschaubilder sind gekennzeichnet. Dateinamen lassen sich bei Bedarf aufklappen. Markierungen, ein laufender Zähler und eine bei leerer Auswahl deaktivierte Löschaktion erleichtern mit JavaScript die Mehrfachauswahl. Sie gilt nur für die aktuelle Seite.
- Nach dem Review wurden die mobile Ansicht und die Kontraste der Statusanzeigen und Löschaktionen verbessert. Neue Texte liegen auf Deutsch, Englisch und Spanisch vor. Keine Funktionen entfernt, keine Datenbankänderung erforderlich. Die Suite-Integration erneut anwenden, um vier bekannte Dateien zu aktualisieren. Eigene Anpassungen vorher prüfen. Die Prüfung der Vertriebsrechte bleibt offen.
- Chromium prüfte beide Ansichten bei 320, 390, 768 und 1440 Pixeln, helle und dunkle Systemfarben, Auswahl, gespeicherte Ansicht und Bedienung ohne Skripte. HTTP-Tests decken zwei Unterebenen, kombinierte Filter und Folgeseiten ab. Nach der Aktualisierung von vier Dateien aus 80e02c8 waren keine weiteren Patches nötig. Zwei Testarchive waren bytegleich. Die eigenständige Integration mit dem Originalarchiv von 4images 1.11 gelang. Weitere Browser-Engines sind ungeprüft. · `f5ed144` · PHP 8.4.28, PHP 8.5.13, PHP 8.6.0 · `.local/evidence/media-list-` (`http84.txt`, `http85.txt`, `http86.txt`, `browser.txt`, `colors.txt`, `upgrade.txt`, `distribution.txt`)

### Kategorien im ACP finden und Unterkategorien direkt anlegen

- Die Suche filtert den geladenen Kategoriebaum im Browser nach Namen oder exakter ID mit Raute. „Passstrassen“ findet „Passstraßen“, „bogen“ findet „Bögen“. Nur eine Raute mit anschließenden Ziffern steht für eine ID. Namen wie „#Sommer“ bleiben suchbar.
- Treffer werden hervorgehoben und mit ihren übergeordneten Kategorien angezeigt. Die Trefferzahl zählt nur passende Einträge. Escape im Suchfeld oder die Löschtaste der Suche stellt die zuvor geöffneten Zweige wieder her. Auch Einträge außerhalb der regulären Hierarchie sind durchsuchbar. Ohne JavaScript bleibt der vollständige Baum mit den bisherigen Auf- und Zuklapplinks bedienbar.
- Während der Suche blendet die Oberfläche Sortieren und Löschen aus, weil Geschwister oder betroffene Unterkategorien fehlen können. Nach dem Leeren sind die Aktionen wieder sichtbar. Die serverseitigen Rechte und Bestätigungen bleiben unverändert.
- Das Ordnersymbol mit Plus öffnet direkt das Formular für eine Unterkategorie mit vorausgewähltem Elternknoten und dessen bisherigen Startwerten. Jede Zeile zeigt die ID. Bei eingeschränkter Kategoriesichtbarkeit steht die konfigurierte Zielgruppe dabei. Diese Angabe beschreibt die Kategorieeinstellung, keine individuelle Rechteprüfung. Auf schmalen Geräten stehen beide Aktionen neben dem Namen und das geöffnete Aktionsmenü nutzt die Zeilenbreite.
- Das Update ersetzt bekannte Stände der Ansicht, des Stylesheets und des Skripts ohne Schemaänderung. Die erste Neuinstallationsprobe erkannte eine fehlende Anlegeregel für das Skript. Das korrigierte Paket legt es bei Bedarf an. Ein erneuter Abgleich nach der Aktualisierung von `3b43708` ergab für alle drei Dateien keine ausstehenden Änderungen.

Der isolierte Test `python3 -B dev/tests/category_filter.py` prüft unter anderem verwaiste Einträge, die Wiederherstellung des Baums und die Rückkehr der Aktionen. Chromium prüfte die lokale Demo bei 320, 390, 768 und 1440 Pixeln, die mobile Suchsteuerung in drei Sprachen sowie die Bedienung ohne JavaScript. Die Paketprobe mit 4images 1.11 lieferte bytegleiche Archive.

`5515afd` · `.local/evidence/acp-tree-*` · PHP 8.4.28 `http84.txt` · PHP 8.5.13 `http85-run2.txt` · PHP 8.6.0 `http86.txt` · Chromium `browser.txt`, `filter.txt`, `fixture.txt` · `upgrade.txt`, `distribution.txt`

### Größere Galeriedemo und kompaktere Albumansicht

- Die lokale Demo wächst von sechs auf 20 eigene geometrische Illustrationen. Die 14 zusätzlichen Motive liegen als bearbeitbare SVG-Quellen und als JPEG-Paare für Originalansicht und Vorschau vor. Quadrate und Panoramen ergänzen Hoch- und Querformate. Die bisherigen sechs Motive bleiben bytegleich.
- Sieben Hauptkategorien und sechs Unterkategorien zeigen das zweispaltige Desktopmenü, verschachtelte Alben, leere Zustände und eine nur für Administratoren sichtbare Kategorie. „Architektur“ enthält ein eigenes Bild und das gefüllte Unteralbum „Bögen und Treppen“. „Form und Farbe“ verteilt zehn Motive bei der Voreinstellung auf zwei Seiten.
- Das Albumraster zeigt bei 320 Pixeln und Standardschrift zwei Bilder nebeneinander. Die Vorschauen bleiben vollständig sichtbar. Die Karten lassen den wiederholten Link zum gerade geöffneten Album weg. Der Neu-Hinweis steht neben dem Autor und lässt dem Titel die volle Breite. Gemischte Listen behalten ihre Kategorielinks.
- Das normale Update liefert das geänderte Galerie-CSS ohne Schemaänderung. Die Demo bleibt optional und außerhalb des Veröffentlichungspakets. Bestehende lokale Demos ergänzt `python3 -B dev/demo_gallery.py` über den ACP-Import. Der zweite Lauf ergab unverändert 20 verschiedene Bilddateien und 13 Kategorien.

Chromium verglich Dateinamen und Titel auf beiden Albumseiten bei 320, 768 und 1440 Pixeln mit dem Katalog. Der Wechsel zwischen 3, 12 und 9 Bildern pro Seite funktionierte bei vier Breiten. Alle 40 JPEG-Prüfsummen stimmten. Die 28 neuen JPEGs ließen sich aus den SVG-Quellen bytegleich erzeugen. Die Paketprobe mit dem Originalarchiv ergab zwei identische ZIP-Dateien.

`f32269f` · `.local/evidence/demo-expand-*` · Chromium `navigation.txt`, `size.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `http{84,85,86}.txt` · `distribution.txt`

### Kompaktes Galeriemenü und neue Fußzeile

- Unter 960 Pixeln stehen Menü, Suche und Darstellung mit aktiviertem JavaScript in einer Zeile. Auf sehr schmalen Geräten bleibt das Galeriesymbol mit zugänglichem Namen sichtbar. Das aufklappbare Menü enthält die Albumhierarchie und die bisherigen Kontolinks. Es hat eine gemeinsame Scrollfläche für tiefe Unterkategorien. Ohne JavaScript bleibt die Navigation direkt im Seitenfluss bedienbar.
- Escape schließt zuerst die geöffnete Kategorieübersicht und anschließend das Hauptmenü. Der Fokus kehrt zur jeweiligen Taste zurück. Ein Klick oder Fokuswechsel außerhalb schließt das mobile Menü. Bei einem Wechsel zwischen schmaler und breiter Ansicht bleibt die Tastaturbedienung erhalten.
- Ab sieben sichtbaren Hauptkategorien nutzt das Desktopmenü zwei Spalten. Kleinere Galerien behalten eine kompakte Liste. Bestehende Zugriffsfilter und die Markierung des aktuellen Albums bleiben erhalten.
- Am Seitenende führen Links zur Galerie, zu neuen Bildern, zur Rangliste und zur erweiterten Suche. „Nach oben“ setzt den Fokus auf den Galerielink im Kopf. RSS und Administration bleiben abhängig von der bisherigen Verfügbarkeit sichtbar. Neben dem unveränderten Originalhinweis steht 4cms ausdrücklich als inoffizielle Community-Erweiterung.
- Die Kategorieauswahl und die Anzahl der Bilder pro Seite haben eigene Aktionsnamen in Deutsch, Englisch und Spanisch. Das Update ersetzt bekannte Vorlagen, Sprachtexte und lokale CSS- und JavaScript-Dateien. Es ändert weder Datenbankschema noch Berechtigungen.

Mit laufender lokaler Demo prüft `node dev/tests/gallery-navigation.mjs` in Chromium fünf Breiten, den Wechsel bei 960 Pixeln, die Spaltengrenze und die Fokusrückgabe. Ergänzende Browserläufe prüften verschachtelte und leere Alben, die Suche, die Bedienung ohne JavaScript sowie die Fußzeile auf acht Seiten in drei Sprachen. Die Paketprobe mit dem Originalarchiv ergab bytegleiche ZIP-Dateien. Die Kennzeichnung ersetzt keine Prüfung der Vertriebsrechte.

`57a918b` · Chromium `.local/evidence/nav2-{regression,browser,search,footer}.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/nav3-http{84,85,86}.txt` · `.local/evidence/nav3-distribution.txt`

### Direkte Bildauswahl und eigenständige Galeriehinweise

- Auf der Startseite lässt sich jedes der bis zu sechs Vorschaubilder direkt auswählen. Die Punkte tragen Bildtitel und Position als zugänglichen Namen. Eine längliche Markierung und `aria-current` kennzeichnen die Auswahl. Die Pfeile und die Ansage des Bildwechsels bleiben erhalten. Ohne JavaScript bleibt das erste Bild verlinkt.
- Auf Tablets hat die Textspalte genügend Platz für alle sechs Ziele und beide Pfeile. Damit liegen die Bedienelemente auch bei breiten Bildern außerhalb des Motivs.
- Passwortwiederherstellung und der Hinweis auf zu große Uploads verwenden jetzt die Galeriepalette, gut lesbare Systemschrift und eine schmale, umbrechende Ansicht. Passwortfelder und Schaltfläche nutzen die verfügbare Breite. Dieser Stand folgte zunächst den Systemfarben. Die oben dokumentierte spätere Änderung ergänzt die gespeicherte Galeriewahl. Die Wiederherstellung bleibt skriptfrei.
- Das Update ersetzt bekannte CSS- und JavaScript-Stände ohne Datenbankänderung. Chromium prüfte die Auswahl einschließlich Eingabetaste und Abständen bei sechs Breiten von 320 bis 1440 Pixeln. Für die Sonderseiten wurden eine echte Meldung zu einem ungültigen Link und nachgebildete Formular- und Uploadansichten bei vier Breiten in Hell und Dunkel geprüft. Die isolierten PHP-Läufe während der Arbeit deckten Einrichtung und Wiederherstellung ab. Die abschließende Paketprobe mit 4images 1.11 ergab bytegleiche Archive.

`9d709c0` / `c3df7ae` · Chromium `.local/evidence/standalone-browser.txt`, `.local/evidence/picker-browser.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/standalone-http*.txt` · `.local/evidence/picker-distribution.txt`

### Gemeinsame Fehleransicht und mehr Platz im Leuchtkasten

2026-12-03 · `e365571`

- Die Fehlervorlage der Suite verwendet die gemeinsame Kopfzeile, eine einzige Suche und einen übersetzten Browsertitel. Besucher können zur Galerie zurückkehren, die erweiterte Suche öffnen oder sich anmelden. Angemeldete Nutzer behalten ihre Kontofunktionen. Kategorieauswahl und Seitengröße bleiben erreichbar.
- Gespeicherte Bilder nutzen die gesamte Inhaltsbreite. Bei gefülltem Leuchtkasten steht die Seitengröße über den Bildern. Kontofunktionen und die optionale Zufallsvorschau folgen darunter. Gäste sehen das Anmeldeformular direkt. ZIP-Download, Entfernen und die Bestätigung zum Leeren behalten ihre bisherigen Rechte und Funktionen.
- Überschriften in Konto, Profil, Bildverwaltung der Mitglieder und Leuchtkasten folgen der Galerietypografie. Die starre 960-Pixel-Tabelle und die doppelte Kopfzeile entfallen in der Fehlervorlage von `default_960px`.
- Vorlagen, gemeinsamen Galeriekontext und fertiges Stylesheet zusammen aktualisieren. Eigene Vorlagen vorher abgleichen. Das Datenbankschema bleibt unverändert. Die bisherigen Antwortcodes bleiben erhalten, darunter HTTP 403 beim geprüften gesperrten Upload und HTTP 200 beim Hinweis für Gäste in der Profilbearbeitung.
- Die Tests für Installation mit schreibgeschütztem Webverzeichnis und Kontowiederherstellung bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Chromium prüfte Gastansichten von 320 bis 1440 Pixeln, Tastaturbedienung sowie gespeicherte und ausgeblendete Einträge im Leuchtkasten. Die lokale Paketprobe erzeugte identische ZIP-Dateien mit 296 Nutzdateien und Manifest und integrierte das Paket mit dem Originalarchiv 1.11. Die Prüfung der Vertriebsrechte steht aus.

### Ranglisten, Albumvorschauen und Kontozugang

2026-12-03 · `63a9002`, `5a7c40e`

- Die öffentliche Seite „Top Bilder“ verwendet die gemeinsame Kopfzeile mit einer einzigen Suche. Die zehn führenden Bilder nach Aufrufen, Bewertung, Stimmen oder Downloads lassen sich direkt verlinken und auf eine Kategorie eingrenzen. Jede Karte zeigt Platz, Vorschau, Urheber und Album. Bewertung und Stimmen stehen zusammen. Fehlende oder gesperrte Auswahlen bleiben leer. Das klassische Template behält seine bisherige Verarbeitung.
- Die Startseite zeigt weiterhin nur Bilder mit mindestens einem Aufruf in der Rangvorschau. Bei Gleichstand gilt jetzt dieselbe Reihenfolge wie in der Rangliste nach Name und anschließend Bild-ID. Die Rangliste prüft die Sichtbarkeit vor der Begrenzung auf zehn Treffer. Sie umgeht den alten Seitencache, damit geänderte Rechte beim nächsten Aufruf greifen.
- Kategoriekarten können einen Ausschnitt aus einer lokalen Vorschau des Albums selbst oder eines sichtbaren Unteralbums zeigen. Die Galerie prüft gebündelt bis zu vier Kandidaten je berechtigter Kategorie. Ohne passenden Treffer bleibt die Karte rein textbasiert. Originaldateien und die Zufallsbild-Einstellung bleiben unverändert.
- Gäste erreichen die Registrierung über die gemeinsame Kopfzeile. Auf der Startseite lassen sich Kontozugang und Online-Aktivität aufklappen. Sichtbarkeitsregeln und Links bleiben erhalten.
- Geänderte Routen, Vorlagen, Hilfsfunktionen und fertige Oberflächendateien gemeinsam einspielen. Eigene Vorlagen vorher abgleichen. Das Datenbankschema bleibt unverändert. Das Paket dient bis zur Prüfung der Vertriebsrechte der lokalen Erprobung.
- Chromium prüfte Desktop- und Mobilansichten, Tastaturbedienung und die Kategorieauswahl ohne JavaScript. Die isolierten HTTP- und Wiederherstellungstests bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Alle zehn bekannten Eingangsstände der beiden geänderten Transformationen für Startseite und Kategorien ergaben die erwarteten Prüfsummen.
- Bei aktiviertem JavaScript klappt das Galeriemenü unter 960 CSS-Pixeln ein. Anmeldung und Registrierung bleiben zusammen. Beim Layoutwechsel folgt der Tastaturfokus dem Menü. Chromium prüfte beide Seiten der Grenze bei 959 und 960 Pixeln. Die lokale Paketprobe für `5a7c40e` erzeugte ein reproduzierbares ZIP mit 294 Nutzdateien und einem Manifest und integrierte es mit dem Originalarchiv 1.11.

### Bildauswahl und Filter in der öffentlichen Galerie

2026-12-03 · `4e7acab`, `90714f5`, `62bc126`

- Wenn das Zufallsbild aktiviert ist, eröffnet es die Startseite. Besucher können durch bis zu sechs unterschiedliche, für sie sichtbare Vorschauen blättern. Die Steuerung bleibt bei unterschiedlich langen Titeln an derselben Stelle und meldet Position und Titel an assistive Technik. Der Wechsel erfolgt ausschließlich auf Wunsch. Bei einem einzelnen Bild oder ohne JavaScript bleibt die verlinkte Vorschau nutzbar.
- Eine Leiste führt zu den verfügbaren Abschnitten und zur erweiterten Suche. Suchtreffer nutzen die gesamte Breite. Die Seitengröße lässt sich oberhalb des Rasters ändern. Die ausgefüllten Filter können direkt über den Treffern geöffnet werden. Die bisherige Bearbeitungsadresse bleibt erreichbar. Die Seite „Neue Bilder“ hat einen eigenen übersetzten Titel. Konto, Kategorieauswahl und Zufallsbild folgen unter den Treffern.
- Hoch- und Querformate bleiben vollständig sichtbar und erhalten gleich hohe Vorschaufelder. Die Auswahlpfeile sind wieder sichtbar. Routen, Vorlagen und fertige Oberflächendateien gemeinsam aktualisieren und zwischengespeicherte Dateien erneuern. Das Datenbankschema bleibt unverändert.
- Chromium prüfte Bildwechsel und Layout von 320 bis 1440 Pixeln. Für Firefox wurden Bildschirmaufnahmen bei 390 und 1440 Pixeln geprüft. Die Suchtests umfassten Blättern per Tastatur, Wiederherstellung der Filter und Absenden ohne JavaScript. PHP 8.4.28, 8.5.13 und 8.6.0 bestanden die Tests zu Installation mit schreibgeschütztem Webverzeichnis und Kontowiederherstellung. Die lokale Paketprobe erzeugte identische ZIP-Dateien und integrierte das Paket mit 4images 1.11. Vertriebsfreigabe und weitergehende Barrierefreiheitsprüfungen stehen aus.
- Der Wiederherstellungstest zählt nur die während seiner eigenen Prüfungen erzeugten Nachrichten. In jedem Lauf lag bereits eine ältere Testnachricht vor. Ablehnung der Anfrage und Ausbleiben neuer Nachrichten werden getrennt geprüft. Der ACP-Darstellungstest prüft zusätzlich Escape und Tastaturfokus beim Layoutwechsel.

### Eine gemeinsame Seitenleiste für die Verwaltung

2026-12-03 · `0315c49`

- Im Desktop-ACP bleibt eine scrollbare Seitenleiste neben der Arbeitsfläche sichtbar. Direktlinks öffnen die passende Gruppe. Die Bibliothek trennt Kategorie- und Bildwerkzeuge. Die horizontale Ausklappnavigation entfällt. Auch die Einstellungen sind über dieselbe Leiste erreichbar.
- Unter 980 CSS-Pixeln lässt sich das Menü im Seiteninhalt aufklappen. Escape bringt den Fokus zum Menüschalter zurück. Beim Vergrößern bleibt der Schalter erreichbar, bis der Fokus in die Desktop-Navigation gewechselt ist. Die Gruppen funktionieren auch ohne JavaScript.
- Chromium prüfte Breiten von 320 bis 1440 Pixeln, beide Seiten des Layoutwechsels, Tastaturbedienung, helle und dunkle Darstellung sowie einen Direktlink ohne JavaScript. Die HTTP-Tests bestanden einzeln unter PHP 8.4.28, 8.5.13 und 8.6.0.
- Rahmen, CSS und Skript gemeinsam aktualisieren und zwischengespeicherte Dateien erneuern. URLs und gespeicherte Daten bleiben erhalten. Weitere Browser und assistive Technik sind vor der Veröffentlichung noch zu prüfen.

### Bildbetrachter auf öffentlichen Detailseiten

2026-12-03 · `73dd803`

- Die Detailseite in `default_960px` bündelt Bild, berechtigte Aktionen und Links zu den Nachbarbildern in einem Betrachter. Auf breiten Bildschirmen stehen Bildinformationen und der Kommentarbereich nebeneinander, sofern Kommentare angezeigt werden. Auf schmalen Bildschirmen stehen sie in Lesereihenfolge untereinander.
- Die Suche läuft über die gemeinsame Galeriekopfzeile. Ein verfügbares Zufallsbild und der aufklappbare Kontobereich folgen nach Bildinformationen und Kommentaren. Die Lightbox-Sammlung, Downloads, Postkarten, Bewertungen, Moderation und Kommentarfunktion verwenden weiterhin ihre bisherigen Routen und Zugriffsbedingungen.
- Chromium prüfte unbeschnittene Querformate bei fünf Breiten von 320 bis 1440 px, Hochformate bei 320 und 1440 px, Systemdarstellung in Hell und Dunkel, die Tastaturnavigation zu einem Nachbarbild und den Tastaturzugang zu Suche und Konto. Die HTTP-Tests deckten Detailseiten, Rechte, Sichtbarkeit berechtigter Medienaktionen, Bewertungen und Kommentarprüfung unter PHP 8.4.28, 8.5.13 und 8.6.0 ab.

### Öffentliche Kategorieseiten mit Unteralben vor dem Bildraster

2026-12-03 · `c69a7ff`

- Kategorieseiten in `default_960px` zeigen Unteralben oberhalb des Bildrasters und nutzen die verfügbare Galeriebreite für Bilder. Die Seitengröße lässt sich oberhalb des Rasters ändern, wenn Bilder angezeigt werden. Bei leeren Alben steht der bestehende Hinweis unter den eventuell vorhandenen Unterkategorien.
- Kategorieseiten nutzen die gemeinsame Suche in der Kopfzeile. Die Kategorieauswahl und der aufklappbare Kontobereich stehen unter dem Galerieinhalt. Wenn ein Zufallsbild verfügbar ist, steht es unter dem Bildbereich. Für berechtigte Uploads, übersetzte Seitennavigation und Feeds gelten weiterhin ihre bisherigen Bedingungen.
- Chromium prüfte Bildschirmbreiten von 320 bis 1440 px, Systemdarstellung in Hell und Dunkel, Tastaturzugang zu Suche und Konto sowie verschachtelte und leere Alben. Die HTTP-Tests deckten sichtbare und zugriffsbeschränkte Kategorien, Seitennavigation, Sprache, Sichtbarkeit der Upload-Aktion und Feeds unter PHP 8.4.28, 8.5.13 und 8.6.0 ab.

### Kategorieverwaltung im ACP

2026-12-03 · `a3b29a4`

- Der kompakte Kategoriebaum ersetzt die einzelnen Karten. Der Kategoriename verlinkt auf die Bearbeitung. Im Zeilenmenü lassen sich Unterkategorien anlegen, die Galerie öffnen, Einträge auf derselben Ebene verschieben und die bestehende Löschvorschau aufrufen.
- Das Formular gliedert sich in Name und Beschreibung, Platz im Kategoriebaum und Berechtigungen. Mit JavaScript zeigt die Positionsauswahl die Positionen unter der gewählten übergeordneten Kategorie. Beim Zurückwechseln stellt sie die vorherige Auswahl für diesen Zweig wieder her. Ein Wechsel der übergeordneten Kategorie erhält die ausgewählten Rechte. Beim Speichern prüft der Server weiterhin übergeordnete Kategorie, Position und Rechte.
- Chromium prüfte den Baum bei 320, 390, 768 und 1440 px sowie das Formular bei 320, 390 und 1440 px. Der Browsertest deckte Tastaturbedienung, Systemdarstellung, das Wiederherstellen der Position und die Positionsauswahl ohne JavaScript ab. Die HTTP-Tests mit schreibbaren Testmedien bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0, einschließlich Anlegen, Verschieben, Berechtigungen und bestätigtem Löschen.

### Galerie zum Entdecken und kompakte ACP-Navigation

2026-12-03 · `58b0467`, `2f570f5`, `1f294d9`

- Die Startseite von `default_960px` beginnt mit einem hervorgehobenen Bild, sofern ein geeignetes Bild vorhanden ist. Auf breiten Bildschirmen steht das Motiv neben Titel und Metadaten. Auf schmalen Bildschirmen stehen sie in Lesereihenfolge untereinander. Es folgen Schnellzugriffe auf Kategorien und erweiterte Suche, beliebte und neueste Bilder und danach der Kategorienkatalog. Beliebte Bilder erscheinen, sobald sichtbare, veröffentlichte Bilder Aufrufe haben. Die Startseite zeigt vollständige Bilder in einheitlichen Vorschauen, auch bei wenigen Einträgen in der Rangliste. Die Schnellsuche bleibt in der Kopfzeile.
- Das ACP bündelt den Zugang zu Mediathek, Moderation, Benutzern, Einstellungen, Systemwerkzeugen in einer kompakten Leiste. Sind Plugin-Links vorhanden, gibt es dort auch ein Plugin-Menü. Auf schmalen Bildschirmen klappen die Menüs im Seitenfluss auf. Die Auswahl der Einstellungsabschnitte bleibt über dem Formular. Beide Oberflächen bieten weiterhin System, Hell und Dunkel.
- Chromium prüfte die Galerie und das ACP bei Bildschirmbreiten von 320 bis 1440 px, im ACP auch Tastaturbedienung und Direktaufrufe. Der HTTP-Test unter PHP 8.4.28, 8.5.13 und 8.6.0 deckte leere und zugriffsbeschränkte Galerien, die Abschnittsreihenfolge und bestehende ACP-Routen ab. Der weitere Design-Durchgang für einzelne ACP-Abläufe und Galerieseiten steht aus.

### Upgrade und Wiederherstellung einer installierten 4images-1.11-Galerie

2026-12-03 · `d7cf43b`

- Ein isolierter HTTP-Probelauf prüft das dateibasierte Upgrade mit Originalschema, vorhandenen Bildern und Vorschaubildern sowie einem bestehenden Administratorkonto. Unter PHP 8.4.28, 8.5.13 und 8.6.0 blieben Konfiguration und Schema erhalten. Der Test meldete sich zweimal mit frischer Sitzung an und bestätigte die Umstellung des Passwort-Hashes von MD5 auf Argon2id.
- Der Test stellte auch beschädigte und fehlende Medien aus der zugehörigen Sicherung wieder her, nahm die verwalteten Dateien zurück und spielte den ursprünglichen SQL-Dump in ein separates Wiederherstellungsschema ein. Die Originalgalerie und ACP-Anmeldung bestanden gegen dieses Schema die HTTP-Prüfung. Plane für den Rücklauf die zusammengehörige Datenbank- und Mediensicherung von vor dem Upgrade ein, besonders nach Schreibzugriffen durch 4cms.

### Festgelegter GitHub-Abruf für die Neuinstallation

2026-12-03 · `a75d737`

- `--from-github` integriert eine frische Galerie aus dem offiziellen 4images-1.11-Commit. Der optionale PHP-cURL-Pfad begrenzt den HTTPS-Transfer und prüft vor dem Entpacken Pfade, Eintragstypen und Inhaltsprüfsummen anhand des Bestands der Anbieter-ZIP. Das Integrationsprotokoll hält Commit und Bestandsprüfsumme fest. Bei der lokalen ZIP gilt weiterhin die exakte SHA-256-Prüfsumme des Archivs. [Integrationsanleitung](docs/INTEGRATION.de.md)
- Der tatsächliche GitHub-Abruf ergab denselben Dateibaum und Patchplan wie die geprüfte lokale ZIP. Die Offline-Archivprüfung lief unter PHP 8.4.28 und 8.6.0. Die Integrationstests unter PHP 8.5.13 wiesen zusätzlich einen Pfad außerhalb des erlaubten Baums, einen symbolischen Link und geänderte Bytes bei gleicher Dateigröße zurück. Das separate Upgrade einer eingerichteten 4images-1.11-Galerie wurde mit Originalschema und synthetischen Testdaten geprüft.

### Frische 4cms-Galerie aus der Original-ZIP von 4images 1.11

2026-12-03 · `5a8a75b`

- Der unterstützte Installationsweg führt jetzt über eine frische Galerie aus der separat bezogenen, geprüften ZIP von 4images 1.11. Die Integration entpackt das Archiv in einen privaten Dateibaum und stellt diesen für die Browser-Einrichtung bereit. Migration 001 entfällt im Paketprobelauf und bleibt als lokaler Entwicklungsstand im Checkout. [Installationsanleitung](docs/INSTALLATION.de.md)
- Das hervorgehobene Bild auf der Startseite erhält mehr Platz, bleibt vollständig sichtbar und braucht keinen zusätzlichen Außenrahmen um den Einleitungsbereich. Auf Desktop steht das Bild neben dem Galerietitel. Auf schmalen Bildschirmen passt es sich der verfügbaren Breite an. Chromium prüfte Bilddarstellung, Breite und den automatisch gewählten Hell- und Dunkelmodus von 320 bis 1440 px.

### Verwaltete Dateien einer bestehenden Galerie aktivieren oder zurückrollen

2026-12-03 · `694d453`

- `--activate-existing` und `--rollback-existing` sind für Galerien im Wartungsfenster vorgesehen. Beide Befehle prüfen Quelle und Paketpaar unter einer exklusiven Sperre, bearbeiten die für die gewählte Richtung noch ausstehenden Dateien und verifizieren den resultierenden Dateibestand. Eine Wiederholung nach erfolgreichem Abschluss meldet null geänderte Dateien. [Integrationsanleitung](docs/INTEGRATION.de.md#verwaltete-dateien-aktivieren-oder-zurückrollen)
- Ersetzungen behalten den erfassten Unix-Modus sowie die numerischen Kennungen für Eigentümer und Gruppe. Neue Sicherungen erfassen diese Attribute für Ergänzungen. Der Rücklauf entfernt eine hinzugefügte Datei nur bei passenden Bytes und Metadaten. Eine Hardlink-Probe prüft, dass Zielverzeichnisse mit ausstehenden Schreibvorgängen denselben Mount wie das private Artefaktverzeichnis verwenden. Jede verwaltete Datei wird atomar veröffentlicht. Ältere Sicherungen bleiben lesbar. Schreibende Vorgänge mit Ergänzungen benötigen deren erfasste Metadaten.
- Die CLI-Regressionstests unter PHP 8.4.28, 8.5.13 und 8.6.0 setzten einen gemischten Updatestand fort, prüften parallele Aktivierungsaufrufe und rollten die Dateien auf die vorherigen Prüfsummen und Modi zurück. Ein separater Linux-Test lehnte unterschiedliche Bind-Mounts auf demselben Gerät ab, bevor Galeriedateien verändert wurden. Konfiguration, Medien und eigene Templates blieben erhalten. Die Befehle decken verwaltete Dateien ab. Migration von Datenbank, Konfiguration und Medien, Funktionsabnahme und produktiver Anwendungswechsel benötigen separate Prüfungen.

### Lesende Diagnose unterbrochener Dateiupdates

2026-12-03 · `87ff604`

- `--inspect-recovery` prüft ein vorhandenes Staging-Paket mit seiner Dateisicherung. Der Befehl überprüft die Quellidentität, das Originalarchiv, den aktuellen Suite-Dateibaum, beide Protokolle und die vorbereiteten und gesicherten Bytes. Er rekonstruiert den geprüften Dateistand vor dem Update. Stimmt dieser mit dem gespeicherten Stand überein, prüft er die Vollständigkeit des Änderungsplans. [Integrationsanleitung](docs/INTEGRATION.de.md#ein-unterbrochenes-dateiupdate-prüfen)
- Der JSON-Bericht unterscheidet den Ausgangszustand, den Zielzustand, unerwartete Zustände und Metadatenkonflikte bei ersetzten Dateien. Er weist auch auf Abweichungen im übrigen geprüften Dateistand hin. Installation und Updatepakete bleiben erhalten. Konfigurationsinhalte, Datenbank, Medien und zusätzliche Pfade liegen außerhalb der Prüfung.
- Die Regressionstests unter PHP 8.4.28, 8.5.13 und 8.6.0 deckten den Ausgangsstand sowie teilweise und vollständig kopierte Pakete ab. Sie deckten ferner die bytegenaue Wiederherstellungsprobe, unbekannte Dateiinhalte, einen geänderten Dateimodus, Änderungen außerhalb des Pakets, ein verschobenes Quellverzeichnis, beschädigte Sicherungsdateien, doppelte JSON-Schlüssel und eine beidseitig ausgelassene Änderung ab. Die Prüfung des Paketpaars für die aktive Demo ergab null Dateiänderungen. Diese Revision lieferte die Diagnose als Grundlage für die späteren Schreibbefehle.

### Sicherung verwalteter Dateien vor der Aktualisierung einer bestehenden Galerie

2026-12-03 · `b15f4a5`

- `--checkpoint-existing` und `--verify-checkpoint` prüfen den Ausgangsstand und das vorbereitete Dateipaket erneut und erstellen oder verifizieren die zugehörige private Sicherung. Das Sicherungsprotokoll ist an das Staging-Protokoll gebunden und erfasst bei geplanten Ersetzungen die exakte Ausgangsprüfsumme, den Modus und die numerischen Kennungen für Eigentümer und Gruppe. Für geplante Ergänzungen gibt es keine Ausgangskopie. [Integrationsanleitung](docs/INTEGRATION.de.md#dateisicherung-vor-der-aktivierung-erstellen-und-prüfen)
- Sicherung und Staging verwenden dieselbe Sperre. Der Befehl prüft die gespeicherten Dateien und synchronisiert sie und ihre Verzeichnisse vor dem Umbenennen auf demselben Dateisystem. Anschließend synchronisiert er das Veröffentlichungsverzeichnis und seine Eltern. Eine vorhandene Sicherung bleibt erhalten, wenn sich Quelle, Paket oder Sicherung nicht mehr verifizieren lassen. Konfiguration, Medien und Datenbank benötigen separate Sicherungen.
- Die CLI-Regressionstests bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Nach dem Kopieren des Pakets stellte der Test gesicherte Bytes und Modi wieder her und entfernte die hinzugefügten Dateien. Er glich den gesamten Dateibestand mit dem Ausgangszustand ab und prüfte die Sicherung erneut. Weitere Fälle waren parallele Sicherungsaufrufe, veränderte Sicherungsdateien, geänderte Dateimodi und ein manipuliertes Staging-Paket. Bei der aktuellen Demo waren keine Dateiänderungen nötig. Diese Revision ergänzte die Sicherungsprüfung für den Stand vor dem Update.

### Private Vorbereitung von Dateiänderungen für bestehende Galerien

2026-12-03 · `c9de4e1`

- `--stage-existing SITE NAME` erstellt für eine konfliktfreie Galerie mit regulärer lesbarer Konfigurationsdatei ein privates Paket mit zu ergänzenden oder zu ersetzenden Dateien. `--verify-existing SITE NAME` prüft das vorhandene Paket. Jede Aktion erfasst den geprüften Ausgangszustand und die erwartete Zielprüfsumme. Zuvor entfernte Setup-Dateien, die die Vorprüfung berücksichtigt, bleiben abwesend. Konfigurationsinhalte, zusätzliche Templates, Medien und Datenbank liegen außerhalb des Pakets. [Integrationsanleitung](docs/INTEGRATION.de.md#dateiänderungen-für-eine-bestehende-galerie-vorbereiten-und-prüfen)
- Das Protokoll bindet das Dateipaket an das Originalarchiv, den erwarteten Dateibaum der Suite, das Quellverzeichnis und den geprüften Dateistand. Der Prüfbefehl berechnet den Plan erneut und kontrolliert das gesamte Paket. Gleichwertige parallele Aufrufe verwenden dasselbe Ergebnis. Unbekannte oder veränderte Dateien im Prüfumfang, ein anderes Quellverzeichnis und ein verändertes Paket verhindern die Wiederverwendung. Das vorherige Ergebnis bleibt erhalten.
- Regressionstests unter PHP 8.4.28, 8.5.13 und 8.6.0 deckten eine synthetische Originalgalerie mit lesbarer Platzhalter-Konfiguration, einen früheren Dateistand aus dem Testmanifest, eine aktuelle Galerie, parallele Aufrufe sowie nachträglich veränderte Quell- und Paketdateien ab. Beim Kopieren des Pakets in der temporären Testinstallation blieben Konfiguration, eigenes Template und Medien erhalten. Fehlende Setup-Dateien blieben entfernt. Für die aktive Demo enthielt das Paket ein Protokoll und ein leeres `payload`-Verzeichnis. Produktive Aktivierung und automatisierte Wiederherstellung stehen noch aus.

### Lesende Dateiprüfung für bestehende Galerien

2026-12-03 · `4f4270d`

- Der [lokale Integrationsbefehl](docs/INTEGRATION.de.md#dateiprüfung-für-eine-bestehende-galerie) bietet `--inspect-existing SITE_DIRECTORY`. Die Prüfung vergleicht bekannte Dateien mit dem geprüften 4images-Archiv, dem Ergebnis der Suite und den exakten Eingabeprüfsummen aus den Patchmanifesten. Ein JSON-Bericht listet die Dateizustände auf und identifiziert das geprüfte Original und den erwarteten Dateibaum. Bei Konflikten liefert der Befehl einen Fehlerstatus.
- Bei einer regulären lesbaren Konfigurationsdatei berücksichtigt der Bericht die laut Originalanleitung entfernbaren Installations- und Update-Skripte, Dokumentation und Standard-SQL-Vorlagen. Fehlende Pflichtdateien, unbekannte Inhalte, symbolische Links und unlesbare Pfade werden gemeldet. Der Bericht weist ausgelassene Pfade aus. Die Prüfung liest weder Medien noch Konfigurationsinhalte und schreibt nichts in die untersuchte Galerie.
- Die Integrationstests bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Geprüft wurden originale und integrierte Dateibäume, ein synthetischer früherer Dateistand mit Prüfsumme im Testmanifest, entfernte Setup-Dateien, lokale Änderungen, fehlende Pflichtdateien und ungültige Verknüpfungen. Der Test bestätigte außerdem, dass ein temporäres Verzeichnis innerhalb der Installation abgelehnt wird. Die aktive lokale Demo bestand die Dateiprüfung. Für ein Update bleiben eine verifizierte Sicherung sowie Verfahren für Migration und Wiederherstellung erforderlich.

### Verschachtelte Kategorienavigation in der Galeriekopfzeile

2026-12-03 · `3bdd3bb`

- Die gemeinsame Galeriekopfzeile in `default_960px` bietet ein aufklappbares Kategorien-Menü. Ein geöffneter Zweig zeigt einen Link zu seinem eigenen Album sowie dessen sichtbare Unteralben. Öffnet man das Menü auf einer Albumseite, sind die übergeordneten Alben aufgeklappt und das aktuelle Album markiert. Links behalten Sprache und Sitzungskontext.
- Der Baum nutzt die bestehende Reihenfolge und die Kategorierechte ohne zusätzliche Datenbankabfrage. Er zeigt Zweige mit sichtbaren Vorfahren. Beim direkten Aufruf einer Kategorie gelten weiterhin die bestehenden Zugriffsregeln. Gibt es keine sichtbaren Kategorien, entfällt das Kategorien-Menü.
- Mit JavaScript schließen sich Suche und Kategorien beim Öffnen gegenseitig. Ein Klick oder Fokuswechsel nach außen schließt den geöffneten Bereich. Escape schließt ihn und setzt den Fokus auf den Auslöser zurück. Auf schmalen Bildschirmen klappt der Baum innerhalb der Navigation aus. Links und Untermenüs funktionieren auch ohne JavaScript.
- Isolierte HTTP-Prüfungen unter PHP 8.4.28, 8.5.13 und 8.6.0 bestätigten Hierarchie, geerbte Sichtbarkeit, Admin-Zugriff, Sprache und aktive Kategorie. Chromium prüfte Tastaturbedienung bei 320, 390, 749, 861 und 1440 px, das Zusammenspiel mit der Schnellsuche, ein leeres Unteralbum und die Navigation ohne JavaScript.

### Kopfzeilensuche und verschachtelte Demoalben

2026-12-03 · `c380314` · Frische Integration `6317111` · Demokatalog `04b40bc`

- Die Schnellsuche öffnet sich auf Galerieseiten mit gemeinsamer Kopfzeile über eine Lupe in der Kopfzeile. Beim Öffnen per Tastatur erhält das Suchfeld den Fokus. Escape schließt das Suchfeld und setzt den Fokus zurück auf die Lupe. Die erweiterte Suche bleibt dort erreichbar. Auf schmaleren Ansichten klappt die Navigation früher ein und hält Platz für die Kopfzeilenaktionen frei.
- Die Demo enthält jetzt sechs minimalistische geometrische Illustrationen und insgesamt neun Kategorien. Die öffentliche Hierarchie zeigt Unteralben auf drei Ebenen, mehrere Geschwister und ein leeres Unteralbum. Eine weitere Kategorie ist nur für Administratoren sichtbar. Der Import aktualisiert Bilder aus der vorherigen Demo ausschließlich bei passenden Vorgängerprüfsummen. IDs und bestehende Bildtitel bleiben ihren Bildern zugeordnet.
- Chromium prüfte Suche, sichtbare Größe des Suchfelds, echte Ergebnisse und Tastaturbedienung bei 320, 390, 749 und 1440 px. Lokale HTTP-Prüfungen bestätigten das leere Unteralbum und die unterschiedlichen Ansichten für Gäste und Administratoren.

### Deterministischer lokaler Paketprobelauf

2026-12-03 · `d8b10c8` · Paketierte Einrichtung und Dokumentationsprüfungen `0fd7dc7`

- Der lokale Paketbau liest die explizite Dateiliste und reguläre Git-Blobs aus einem festgelegten Suite-Commit. Er prüft sämtliche Patch-Abhängigkeiten und lokale Dateiziele von Dokumentationslinks und erzeugt ein bytegenau reproduzierbares ZIP. Das Prüfsummenmanifest enthält Nutzdateien, ihre Rollen, den Quell-Commit und das separat bezogene Originalarchiv. Die Rechteprüfung ist pro Datei als ausstehend markiert.
- Das Archiv enthält einen eigenen zweisprachigen Einstieg, beide vollständigen Changelogs, die Integrationsskripte, fertig gebaute Assets, Lizenzhinweise und Migration 001. Original-ZIP, integrierte Galerie, lokale Konfigurationen, Logs und Demokatalog liegen außerhalb des Pakets. Der Paketbau bleibt auch bei einem fremden Git-Kontext an den vorgesehenen Suite-Checkout gebunden.
- Ein unabhängig entpacktes Prüf-ZIP integriert das Originalarchiv und liefert denselben vollständigen Integrationsplan einschließlich Dateiprüfsummen wie der Quell-Commit. Der HTTP-Test kann ein verifiziertes Prüf-ZIP als Quelle verwenden und läuft mit einer frischen isolierten Datenbank und einem separaten Webcontainer. Das öffentliche Paket und seine Weitergabe setzen weiterhin eine Release-Prüfung voraus. [Distributionsanleitung](docs/DISTRIBUTION.de.md)

### Reproduzierbare Dateiintegration aus dem Originalarchiv

2026-12-03 · `a21216c`

- Ein eigener PHP-Befehl prüft die fest hinterlegte ZIP und ihre Einträge, berechnet das vollständige Patch-Ergebnis in privater Vorbereitung, prüft die Dateien und stellt die Integration unter einem neuen Namen in `.local/integrations` bereit. Die Ausgabe enthält das ausführbare Verzeichnis `site` und daneben ein JSON-Protokoll mit Archiv-Prüfsumme, Patchplan und resultierendem Dateibestand.
- Der Planungsmodus verändert den Projektbestand nicht. Ein erneuter Lauf prüft und verwendet ein gleiches Ergebnis wieder. Abweichende vorhandene Ziele bleiben erhalten. Die Integrationsbefehle führen Schreibzugriffe im privaten Integrationsverzeichnis nacheinander aus. Laufende Galerie, Datenbank und Compose-Zugangsdaten bleiben erhalten. Nach der Dateiintegration folgt die bestehende Einrichtung im Browser. [Integrationsanleitung](docs/INTEGRATION.de.md)
- PHP 8.4.28, 8.5.13 und 8.6.0 erzeugten identische Integrationsprotokolle und bestanden die Verifikation. Die Regressionstests decken parallele Aufrufe für dasselbe Ziel, ein verändertes, im Manifest referenziertes Asset, geänderte Ausgaben, ein vorhandenes leeres Verzeichnis, einen ins Leere zeigenden Symlink und den Erhalt der Entwicklungs-Baseline ab. Browser-Installer und Migrationsprobe verwendeten unter PHP 8.5.13 den neuen Vorbereitungspfad. Modernisierung im laufenden Bestand, Aktualisierung und Release-Paketierung bleiben offen.

### Bildzentrierte Galerie und wiederverwendbare Beispieldaten

2026-12-03 · `46471ab` · Demokatalog `fafe996`

- Die öffentliche Startseite in `default_960px` beginnt mit einem Bild aus der vorhandenen Zufallsauswahl mit Rechteprüfung. Suche, neue Bilder und Kategorien folgen in Leserichtung. Kontofunktionen und Online-Aktivität bleiben unter den Galerieinhalten erreichbar. Der Einstieg zeigt vorhandene Vorschaubilder im Quer- und Hochformat ohne Beschnitt. Ist kein sichtbares Bild vorhanden, entfällt der Medieneinstieg.
- Die Galerie verwendet kühle Blauflächen mit bernsteinfarbenen Akzenten. Das Raster für neue Bilder nutzt die verfügbare Breite. Suche und Darstellungswahl haben kontrastreichere Eingaberänder. Die Galerie verwendet weiterhin ihre eigene Auswahl System, Hell und Dunkel und den lokalen Flowbite-Build. AnkerGames diente als Referenz für den Seitenaufbau. Die visuelle Richtung orientiert sich an CrozzTube.
- Der [Demokatalog für die Entwicklung](dev/demo-gallery/README.md) enthält vier eigenständig generierte JPEG-Bilder, passende Vorschauen und vier Kategorien, davon eine ohne Bilder. Das lokale Skript prüft Datei-Prüfsummen und den Compose-Mount, nutzt beim Anlegen der Kategorien die bestehende Datenbanksperre und registriert Bilder über den separat gesperrten ACP-Import. Ein zweiter Lauf verwendete die vier vorhandenen Bilder ohne Duplikate oder überschriebene Dateien. Die Beispiele benötigen eine eigene Prüfung für eine mögliche Veröffentlichung.
- HTTP-Prüfungen unter PHP 8.4.28, 8.5.13 und 8.6.0 deckten die leere Startseite, die Rechtefilterung, den befüllten Medieneinstieg und die Anordnung der neuen Bilder vor den Kontofunktionen ab. Chromium prüfte befüllte Medien, das leere Album, Tastaturbedienung, Suche und Darstellungsmodi zwischen 320 und 1920 px. Der Suchfeldrand erreicht zur Feldfläche 3,75:1 in Hell und 3,64:1 in Dunkel.

### Eine ACP-Navigation und mehr Platz für Einstellungen

2026-12-03 · `c473ae7`

- Alle sieben Einstellungsbereiche liegen in der gemeinsamen Verwaltungsnavigation. Sie öffnet die aktuelle Gruppe, markiert den gewählten Bereich und erlaubt in Browsern mit entsprechender Funktion höchstens eine offene Gruppe gleichzeitig. Template-Bearbeitung, Datenbanksicherung, Statistik-Reset und PHP-Informationen sind unter Systemwerkzeuge gebündelt.
- Die Einstellungen nutzen die gesamte Inhaltsspalte. Zusammengehörige Formulargruppen stehen auf großen Bildschirmen nebeneinander und auf schmalen untereinander. Die Seitenüberschrift nennt den geöffneten Bereich. Eingabefelder im Dunkelmodus greifen die blauen Töne des ACP auf. Längere Werte wie die Administrator-E-Mail haben mehr Platz.
- Bestehende Direktlinks bleiben gültig. Der gewählte Einstellungsbereich bleibt beim ACP-Einstieg und bei einer erneuten Anmeldung erhalten, auch wenn der Link die Standardaktion weglässt. Der Speicherablauf pro Bereich und der ursprüngliche Feldbestand bestanden die HTTP-Prüfungen unter PHP 8.4.28, 8.5.13 und 8.6.0. Chromium prüfte den Rücksprung nach dem Login, Tastaturnavigation, das mobile Menü sowie System, Hell und Dunkel bei 320, 390, 768, 1440 und 1920 px.

### Geschützte Browser-Einrichtung für eine frische Galerie

2026-12-03 · `617028c`

- Das klassische Setup-Formular wurde durch einen eigenen Tabler-Assistenten auf Deutsch und Englisch ersetzt. Er führt mit System, Hell und Dunkel von der Freigabe über Einstellungen und Prüfung bis zum Abschluss. Die Vorschau gruppiert Datenbank-, Galerie- und Administratordaten und zeigt die Systemprüfungen. Galeriename, optionale kanonische Adresse und Zeitzone lassen sich bei der Einrichtung festlegen. Bei gesetzter Galerieadresse bleibt das aktuelle Verwaltungsverzeichnis in ACP-Weiterleitungen erhalten.
- Die Einrichtung erfordert einen privat bereitgestellten Schlüssel außerhalb des Webroots sowie HTTPS im regulären Hosting. Eine kurzlebige Sitzung, CSRF-Prüfung und einmalige Vorschau schützen die Bestätigung. Die Vorschau prüft die Datenbankverbindung und das freie Tabellenpräfix. Sie lässt Galeriedateien und Datenbankschema unangetastet. Zugangsdaten werden bei Bedarf erneut eingegeben und bleiben aus Vorschau, Sitzung und HTML. Die Originallizenz muss akzeptiert werden.
- Der Assistent prüft das festgelegte Schema, erstellt fünfzehn Unicode-Tabellen und legt das erste Administratorkonto direkt mit Argon2id an. Datei- und Datenbanksperren koordinieren parallele Anfragen. Die Aktivierung folgt auf die Prüfung von Tabellenbestand, Engines, Kollation, Indizes, ausgewählten Einstellungen und Administratorkonto. Die automatische Aktivierung veröffentlicht die Konfiguration mit Modus `0600` aus einem privaten Verzeichnis auf demselben Mount. Der manuelle Ablauf liefert die Datei direkt nach der Bestätigung als einmaligen Download aus, auch bei schreibgeschütztem Webroot. Nach einem Schemafehler können inaktive Tabellen zur Diagnose zurückbleiben. Siehe [Installationsanleitung](docs/INSTALLATION.de.md).
- Mit MariaDB 10.11.19 bestand der vollständige HTTP-Test unter PHP 8.5.13 bei beschreibbarem und schreibgeschütztem Webroot. Gezielte Tests unter PHP 8.4.28 und 8.6.0 bestätigten die Einrichtung per Download und die erste ACP-Anmeldung. Geprüft wurden unberechtigter Zugriff, CSRF, Schlüsselwechsel, veraltete Bestätigung, belegtes Präfix, Konfigurationskonflikte, beide Sperren und ein erzwungener Teilfehler beim Schemaaufbau. Chromium prüfte gerenderte Einrichtungsseiten bei 320, 390 und 1440 px in System, Hell und Dunkel. Browser-Integration des Originalarchivs, Aktualisierung, Modernisierung bestehender Galerien und Reparatur stehen aus.

### Kontolöschung im ACP

2026-12-03 · `17885c1` · Kontoprüfungen bei gleichzeitigen Schreibzugriffen `9d94707`

- Die vorhandene Benutzerverwaltung zeigt vor dem Löschen von bis zu 100 gewählten Konten eine Tabler-Vorschau. Sie zählt veröffentlichte und wartende Bilder, selbst verfasste Kommentare, Kommentare und Postkarten zu betroffenen Bildern, Mitgliedschaften, Merklisten und SQL-Sitzungen. Standardmäßig werden Bilder und Kommentare dem Gastkonto zugeordnet. Die angezeigten Kommentarnamen bleiben erhalten. Beim Löschen von Bildern werden auch die zugehörigen Kommentare, Postkarten und Verweise in Merklisten entfernt. Die Kommentarauswahl gilt für Kommentare zu weiterhin vorhandenen Bildern. Das eigene Administratorkonto ist vom Löschen ausgeschlossen.
- POST, CSRF und eine einmalige Bestätigung in der Administratorsitzung binden die genau ausgewählten Konten und geprüften Daten einschließlich stabiler SQL-Sitzungs-IDs. Neue SQL-Sitzungen gewählter lokaler Konten oder Änderungen am geprüften Zustand verlangen eine erneute Prüfung. Der Schreibweg überprüft während der Tabellensperren erneut das handelnde Administratorkonto. Bei installationsweit aktivierter externer Benutzerintegration bleiben Kontodatensätze, SQL-Sitzungen und Sitzungsvariablen erhalten. Lokale Mitgliedschaften, exklusive persönliche Gruppen samt Rechten und eigene Merklisten werden weiterhin entfernt. Für Bilder und Kommentare gelten die gewählten Optionen. Eine externe Integration stand für einen durchgehenden Test nicht zur Verfügung.
- Der Datenbankschritt entfernt Mitgliedschaften, exklusiv zugeordnete persönliche Gruppen, Merklisten und SQL-Sitzungen lokaler Konten. Geteilte persönliche Gruppen behalten die Mitgliedschaften und Rechte verbleibender Benutzer. Beim Löschen veröffentlichter Bilder werden auch Suchindex und verbleibende Kommentarzähler aktualisiert. IDs wartender Bilder werden separat behandelt. Uploads angemeldeter Benutzer, Kommentare, SQL-Sitzungen und die erstmalige Anlage einer Merkliste prüfen die Konto-ID unter der zugehörigen Sperre oder direkt in der SQL-Anweisung. So können laufende Anfragen bei diesen Schreibzugriffen keine gelöschte ID verwenden.
- Der Vorgang prüft Datenbankänderungen unter der gemeinsamen Kategoriesperre und `LOCK TABLES`. Nach einem behandelten Datenbankfehler versucht der Schreibweg die Wiederherstellung in umgekehrter Reihenfolge und meldet, ob Zeilen, Zähler und Merklisten vollständig geprüft werden konnten. Erst nach geprüften Datenbankänderungen werden eindeutig zuordenbare lokale Dateien bereinigt. Geteilte Dateien bleiben erhalten. Bei schreibgeschütztem Dateisystem oder unklarer Dateizuordnung können nach erfolgreicher Datenbanklöschung Dateien zur manuellen Prüfung zurückbleiben. Nach einem Prozessabbruch oder fehlgeschlagener Wiederherstellung sind Datenbank und Medien vor einem erneuten Versuch mit dem passenden Sicherungspaar abzugleichen.
- Isolierte HTTP-Prüfungen unter PHP 8.4.28, 8.5.13 und 8.6.0 bestätigten Beibehalten und Löschen, Einzel- und Sammelauswahl, veraltete Bestätigungen, die Ablehnung der Anmeldung nach Kontolöschung, Wiederherstellung nach erzwungenem Löschfehler, geteilte Dateien, Eigentümerwechsel und die getrennte Behandlung wartender Bilder. Unter PHP 8.5.13 wurden Dateien in einer beschreibbaren Testinstanz gelöscht. PHP 8.4.28 und 8.6.0 bestätigten den Bereinigungshinweis bei schreibgeschütztem Webverzeichnis. Chromium prüfte gerenderte Bestätigung und Rückmeldung in System, Hell und Dunkel bei 320, 390 und 1440 px.

### Gruppenverwaltung und Kategorierechte

2026-12-03 · `9e9de90` · Kategorieregeln und Cache `1891f01`

- Die vorhandene Gruppenverwaltung verwendet Tabler für Anlage, Umbenennung und Löschen von Gruppen, die Mitgliedschaft eines Benutzers in einer gewählten Gruppe sowie Gruppenrechte und persönliche Rechte in einer gewählten Kategorie. Mitgliedschaften beginnen sofort oder ab einem Datum und laufen befristet oder unbefristet. Unterschiedliche vorhandene Zeiträume werden angezeigt. Ihr Ersetzen oder Entfernen erfordert eine ausdrückliche Bestätigung. Beim Ersetzen erhalten die vorhandenen Zeilen den gewählten Zeitraum und ihre Anzahl bleibt erhalten.
- Das Kategorieformular zeigt die Rechte, die in dieser Kategorie über Gruppen gesteuert werden. Es fasst Freigaben aus vorhandenen Berechtigungszeilen zusammen und erhält gespeicherte Rechte, die nach der aktuellen Kategorieeinstellung inaktiv sind. Änderungen wirken nur auf die gewählte Kategorie und Gruppe. ACP und Galerie berücksichtigen bei der Kategoriesichtbarkeit alle übergeordneten Kategorien, unabhängig von der Sortierung. Berechtigungsabhängige Übersichten, Auswahllisten und Seiten verwenden neue Cache-Schlüssel. Wenn die Rechte eines Benutzers von Gruppen abhängen können, umgehen auch klassische Templates die betroffenen Listen- und Feed-Caches.
- Das Anzeigen persönlicher Rechte verändert die Datenbank nicht. Die erste Freigabe kann nach Prüfung auf uneindeutige Zuordnungen und gleichnamige Altbestände eine persönliche Gruppe samt unbefristeter Mitgliedschaft anlegen. Die gewöhnlichen Gruppenaktionen gelten für normale Gruppen. Gruppen- und Kontoanlage weisen neue IDs mit verwaisten Berechtigungs- oder Mitgliedschaftseinträgen ab und lassen die vorhandenen Einträge zur Prüfung erhalten.
- Schreibzugriffe erfordern POST und CSRF. Formulare zum Ändern von Gruppen, Mitgliedschaften und Rechten binden die gewählte Zuordnung und den geprüften Zustand an die Administratorsitzung. Nach der Löschbestätigung entfernt der Schreibweg zuerst die Berechtigungen und Mitgliedschaften, dann die Gruppe, und prüft das Ergebnis. Die gemeinsame Kategoriesperre und `LOCK TABLES` koordinieren Gruppenänderungen mit Medien- und Kontoabläufen. Ein Test erzwang einen Löschfehler und bestätigte die Wiederherstellung einschließlich doppelter Zeilen. Nach einem Prozessabbruch oder einer fehlgeschlagenen Wiederherstellung kann ein Abgleich mit der Sicherung erforderlich sein.
- Gezielte HTTP-Prüfungen in isolierten Testinstanzen unter PHP 8.4.28, 8.5.13 und 8.6.0 bestätigten Änderungen, veraltete Anfragen, Gruppen- und persönliche Rechte, Sichtbarkeit über mehrere Kategorieebenen, Widerruf in der öffentlichen Galerie, das Umgehen zwischengespeicherter Auswahllisten im mitgelieferten `default`-Template bei aktiviertem Datei-Cache und die Wiederherstellung nach Schreibfehlern. Die Prüfungen decken die in diesen Testinstanzen ausgeführten Galerierouten ab. Der Installer-Regressionstest bestand unter PHP 8.5.13 mit beschreibbarer Testinstanz. Chromium prüfte Mitgliedschafts- und Rechteformulare in System, Hell und Dunkel bei 320, 390 und 1440 px. Zu diesem Stand verwendete die Kontolöschung noch ihren klassischen Ablauf.

### Kontoformulare im ACP

2026-12-03 · `13f65ff`

- Die vorhandenen Seiten zum Anlegen und Bearbeiten von Konten verwenden jetzt Tabler. Pro Stapel lassen sich ein bis zehn Konten anlegen. Optionen für Profil und Datenschutz sowie bearbeitbare Datumsangaben stehen in aufklappbaren Bereichen. Konfigurierte Textfelder, Textbereiche und Ja/Nein-Optionsfelder mit vorhandenen Kontospalten bleiben verfügbar. Bei Feldfehlern bleiben Eingaben bis auf Passwörter erhalten. Ein leeres Passwortfeld beim Bearbeiten behält den vorhandenen Argon2id- oder Legacy-Hash bei.
- Schreibzugriffe erfordern eine Administratoranmeldung, POST und CSRF. Beim Bearbeiten wird eine sitzungsgebundene Revision mit dem aktuellen Konto abgeglichen. Die Datumseingabe verwendet dieselbe PHP-Zeitzone wie die Anzeige. Unveränderte Zeitwerte bleiben erhalten, auch wenn zwischenzeitlich eine neuere Aktivität gespeichert wurde. Neue mehrdeutige oder durch eine Zeitumstellung übersprungene Uhrzeiten werden abgewiesen. Das letzte Administratorkonto kann nicht herabgestuft werden. Externe Benutzerintegrationen verwalten ihre Konten weiterhin selbst.
- Vor der Stapelanlage prüft der Schreibweg Namen und Adressen auf Duplikate nach der Kollation der Kontospalten. Neue oder geänderte Kontonamen passen in das Feld der persönlichen Gruppe mit höchstens 100 Zeichen. Die Kontoanlage prüft Benutzer, persönliche Gruppe und Mitgliedschaft unter Tabellensperren. Bei einem Fehler versucht sie, die betroffenen Einträge rückgängig zu machen. Das Ergebnis nennt die Anzahl bestätigter Kontoanlagen. Bei einer Umbenennung bleiben Gruppen-ID, Mitgliedschaft und Berechtigungen erhalten, sofern die persönliche Gruppe eindeutig zugeordnet ist. Das gilt auch für Gruppen, die einen früheren Kontonamen tragen. Bei mehrdeutiger Zuordnung meldet das ACP einen Konflikt.
- Bei der Freischaltung wird der bisherige Aktivierungsschlüssel ersetzt. Das gilt auch beim Ändern der E-Mail-Adresse eines noch nicht freigeschalteten Kontos. Der vorhandene Admin-Freischaltungslink öffnet weiterhin das Formular. Bei administrativer Freischaltung geht die gewählte Benachrichtigung nach bestätigter Aktivierung eines ausstehenden Kontos an die hinterlegte Adresse. Ein Versandfehler wird separat gemeldet.
- Gezielte HTTP-Prüfungen unter PHP 8.4.28, 8.5.13 und 8.6.0 bestätigten Stapelvalidierung, Passwortanlage und -änderung, veraltete Bearbeitungen, Datumsverarbeitung, Gruppenmitgliedschaft und Berechtigungen, Aktivierungsnachricht und Versandfehler sowie die Bereinigung nach abgewiesenen Schreibvorgängen. Unter PHP 8.5.13 bestand der Ablauf auch mit einer auf MyISAM umgestellten Test-Kontotabelle. Eine separate Testinstanz unter PHP 8.5.13 prüfte das Speichern zweier konfigurierter Zusatzfelder beim Anlegen und Bearbeiten. Chromium prüfte gerenderte Formulare bei 320, 390 und 1440 px in System, Hell und Dunkel. Schreibzugriffe brauchen `LOCK TABLES`. Nach einer abrupten Unterbrechung kann ein Abgleich von Konten, Gruppen und Mitgliedschaften erforderlich sein. Gleichzeitige Schreibvorgänge der klassischen öffentlichen Registrierung und der gesamte klassische Kontolöschablauf liegen außerhalb dieser Prüfung.

### Benutzerübersicht im ACP

2026-12-03 · `a4d1f56`

- Die vorhandene Benutzerverwaltung öffnet eine Tabler-Übersicht, die sofort Konten anzeigt. Die Suche filtert nach Name, E-Mail und Rolle. Im aufklappbaren Bereich lassen sich Registrierung und letzte Aktivität eingrenzen, die Sortierung ändern und 1 bis 100 Konten pro Seite anzeigen. Bei gleichen Sortierwerten entscheidet die Konto-ID. Profil, Kontobearbeitung, Berechtigungen, Gruppenzuordnung sowie Einzel- und Sammelbestätigung zum Löschen bleiben erreichbar. Für externe Benutzerintegrationen gelten die vorhandenen Regeln für Profilverweise und Bearbeitung.
- Die Suche sendet Filterwerte per CSRF-geschütztem POST. Seitennavigation und Rücksprung verwenden für gefilterte Ergebnisse eine zufällige Suchkennung. Eine Sitzung speichert bis zu acht Suchen für höchstens 30 Minuten. Bei einer abgelaufenen oder unbekannten Kennung bittet die Übersicht um eine neue Suche. Die Startposition aus bisherigen Such-POSTs wird auf die entsprechende Ergebnisseite umgerechnet.
- Die vorhandene Löschbestätigung bleibt im Einsatz. Die Übergabe prüft Format und Wertebereich der Konto-IDs und entfernt doppelte IDs. Die abschließende Anfrage verlangt POST, CSRF und ausdrücklich `0` oder `1` für Bilder und Kommentare. In diesem Stand verwendeten die Kontoformulare, die Gruppenverwaltung und die Löschung von Konten und zugehörigen Daten noch die klassischen Wege.
- Gezielte HTTP-Tests unter PHP 8.4.28, 8.5.13 und 8.6.0 prüften Anmeldung, Suche nach wörtlichen Zeichenfolgen, Datumsgrenzen, stabile Seitennavigation, Suchkennungen in URLs, die Meldung bei einer unbekannten Suchkennung, die Bestätigung und die Ablehnung ungültiger Schreibanfragen. Der Installer-Regressionstest bestand unter PHP 8.5.13 mit beschreibbarer Testinstanz. Chromium prüfte gerendertes HTML, Tastaturauswahl und System, Hell und Dunkel bei 320, 390 und 1440 px. Die Kontoprüfungen decken die Übergabe und Validierung ab. Sie führen keine Kontolöschung aus.

### Automatische Größenänderung im ACP

2026-12-03 · `1b529e2`

- Der Tabler-Resizer zeigt je Kategorie eine Vorschau für Originale oder Vorschaubilder aus den veröffentlichten Bilddatensätzen mit aktuellen Maßen und Zielmaßen. Zur Auswahl stehen proportionale Anpassung an beide Grenzen, feste Breite, feste Höhe und Qualität. Maße können 1 bis 8192 Pixel betragen, die Qualität 0 bis 100. Der Resizer überspringt Dateien, die gleich groß blieben oder vergrößert würden. Pro Stapel lassen sich bis zu 50 geeignete Dateien wählen. Der Ablauf verarbeitet lokale GIF-, JPEG- und PNG-Dateien. Gemeinsam verwendete Dateien, externe Quellen und Pfadverweise sind von der Auswahl ausgeschlossen.
- POST, CSRF und ein Einmal-Ticket der Administratorsitzung binden die gewählten Dateien, ihre SHA-256-Prüfsummen und die bestätigten Zielmaße. Vor dem Ersetzen prüft der Server Dateizustand und Verweise unter der gemeinsamen Kategoriesperre und Tabellensperren erneut. Die proportionale Größenänderung berücksichtigt beide bestätigten Grenzen. Das geprüfte Ergebnis ersetzt die Datei atomar am selben Pfad.
- Vor dem Ersetzen schreibt der Resizer eine bytegenaue Wiederherstellungskopie und ein privates Manifest mit Bild- und Kategorie-ID, Dateityp, Wiederherstellungspfad, UTC-Erstellungszeit und den Prüfsummen von Original und Ergebnis. Die Sicherung benötigt ein vorhandenes beschreibbares privates Verzeichnis außerhalb des Anwendungs- und Webroots sowie aller öffentlichen Aliase. Mit der PHP-Konstante `FOURCMS_RESIZE_BACKUP_DIR` lässt sich ein vorhandener Pfad anstelle von `fourcms-resize-backups` neben dem Dokumentenstamm angeben. Die Rückmeldung zeigt den lokalen Sicherungspfad. Der Betreiber entscheidet über die Aufbewahrung der Kopien.
- Resizer und Thumbnailer nutzen gemeinsame private Konvertierung und Ausgabekontrollen. Die Grenzen liegen bei 64 MiB je Datei, 64 Millionen Quellpixeln und 16 Millionen Ausgabepixeln. Beim Resizer zählen alle Einzelbilder eines animierten GIFs zu diesen Pixelgrenzen. Ein konfiguriertes ImageMagick kann animierte GIFs innerhalb der Konvertergrenzen erhalten. Der Resizer prüft die Zahl der Einzelbilder. GD und NetPBM überspringen animierte GIFs im Resizer. Die Vorschaubilderstellung erzeugt weiterhin ein einzelnes Bild.
- HTTP-Tests prüften eine Ausgabe von 3 × 2 Pixeln bei bestätigten Grenzen von 6 × 2 Pixeln, Einmalbestätigung, geänderte Quellen, später hinzugekommene Pfadverweise und unveränderte Datenbankpfade. PHP 8.5.13 prüfte mit beschreibbaren Medien den GD-Dateiaustausch für ein PNG-Original und ein PNG-Vorschaubild, einen blockierten atomaren Austausch, Bereinigung, Sicherungsprüfsummen und den HTTP-Schutz der Wiederherstellungskopien. PHP 8.4.28 und 8.6.0 prüften den schreibgeschützten Betrieb. Ein separater ImageMagick-Test auf dem Host bestätigte beide GIF-Einzelbilder und ihre unterschiedlichen Anzeigedauern. Chromium prüfte gerenderte Vorschauen und Rückmeldungen sowie System, Hell und Dunkel bei 320, 390 und 1440 px.

### Automatische Vorschaubilder im ACP

2026-12-03 · `efa1913`

- Der Tabler-Thumbnailer prüft die veröffentlichten Bilddatensätze aller Kategorien oder einer ausgewählten Kategorie. Jede Vorschau zeigt bis zu 50 geeignete und bis zu ebenso viele übersprungene Einträge. Die Voreinstellung ist jeweils zehn. Die Vorschau unterscheidet geeignete lokale GIF-, JPEG- und PNG-Bilder von vorhandenen Vorschaubildern, Dateiverweisen und nicht verfügbaren Quellen. Der Administrator kann einzelne oder alle angebotenen Zeilen auswählen sowie proportionale Größe, feste Breite oder feste Höhe von 1 bis 8192 Pixeln sowie die Qualität von 0 bis 100 einstellen. GD nutzt feste PNG-Kompression und einen GIF-Encoder ohne Qualitätsargument. NetPBM wendet die Qualität auf JPEG an. Beim Öffnen der Vorschau ist keine Zeile ausgewählt.
- Die Erstellung verwendet POST, CSRF und ein Einmal-Ticket der Administratorsitzung. Vor der Verarbeitung prüft sie SHA-256-Prüfsumme, Kategorie und Vorschaubildstatus der gewählten Quelle erneut. Die Verarbeitung nutzt eine private Arbeitskopie. Die Grenzen liegen bei 64 MiB und 64 Millionen laut Dateikopf angegebenen Quellpixeln sowie 16 Millionen Ausgabepixeln und 64 MiB Ausgabe. Vor der Konvertierung wird der PHP-Speicherbedarf geschätzt. Externe und site-relative Quellverweise werden übersprungen.
- GD prüft das Ergebnis des Encoders. Die konfigurierten ImageMagick- und NetPBM-Programme erhalten ihre Argumente ohne Kommando-Shell. Externe Aufrufe werden auf Endstatus und Ausgabegröße geprüft. Pro Prozess gilt eine Frist von 15 Sekunden. Bei NetPBM ist die erste Zwischendatei auf 256 MiB und sind weitere Ausgaben auf 64 MiB begrenzt. ImageMagick erhält zusätzlich Grenzen für Pixelcache und Threads. Animierte Eingaben ergeben ein einzelnes Vorschaubild. Vor der Veröffentlichung prüft der Schreibweg Rasterformat und genaue Zielmaße.
- Die Vorschaubilder werden unter der gemeinsamen Kategoriesperre mit kollisionssicheren Dateinamen veröffentlicht. Der Datenbankeintrag wird nach dem Schreiben geprüft. Bei bestätigt abgelehntem Speichern wird die erzeugte Datei bereinigt. Bei unklarem Ausgang bittet die Rückmeldung um einen Abgleich von Eintrag und Dateien. Originalbilder, vorhandene Vorschaubilddateien sowie externe oder site-relative Vorschaubildverweise bleiben erhalten. Ein fehlendes gewöhnliches lokales Vorschaubild kann ersetzt werden.
- HTTP-Tests prüften Auswahl, CSRF, Änderungen der Quelle, ungültige Bilder, Nullmaße und zu große Dateien. PHP 8.4.28 und 8.6.0 prüften den schreibgeschützten Betrieb. Unter PHP 8.5.13 wurden mit beschreibbaren Medien ein 1 × 1 Pixel großes PNG per GD erzeugt und die Dateibereinigung nach einem blockierten Update geprüft. Separate Host-Tests nutzten ImageMagick und NetPBM für PNG, JPEG und animierte GIFs. Sie prüften die Ausgabe eines Einzelbilds und die Ablehnung eines fehlgeschlagenen Konverters trotz erzeugter Datei. Chromium prüfte gerenderte Seiten, Tastaturauswahl und System, Hell und Dunkel bei Breiten von 320 bis 1440 px.

### Vorhandene Serverdateien im ACP importieren

2026-12-03 · `a65766f`

- Der Tabler-Import prüft vorhandene Kategorieverzeichnisse auf Wunsch mit Unterkategorien. Die Vorschau zeigt pro Scan bis zu 50 importierbare Dateien und bis zu 50 weitere Ergebnisse. Sie unterscheidet importierbare, bereits registrierte, nicht unterstützte und nicht lesbare Dateien. Importierbare Einträge lassen sich einzeln auswählen und vor dem Speichern mit einem Bildtitel versehen.
- Der Basisimport registriert ausgewählte vorhandene Dateien in ihren aktuellen Kategorien. Er aktiviert die neuen Einträge, erlaubt Kommentare und trägt den angemeldeten Administrator als Eigentümer ein. Ein vorhandenes geprüftes Vorschaubild mit demselben Namensstamm kann zugeordnet werden. Originale und Vorschaubilder bleiben an ihrem Speicherort. Für Dateien im Medien-Hauptverzeichnis, Verschieben, Größenänderungen, IPTC und konfigurierte Pflichtfelder steht der klassische Einstieg zur Verfügung.
- Die Vorschau prüft die konfigurierte Dateiendung und das erkannte Rasterformat oder den Medientyp. Sie prüft reguläre lokale Dateien, überspringt symbolische Links und speichert SHA-256-Prüfsummen und Dateimerkmale bis zu 30 Minuten in einem an Administrator und Sitzung gebundenen Ticket. Vor dem Speichern prüft der Import Kategorie, Dateien und bestehende Registrierungen unter denselben Anwendungs- und Tabellensperren wie die übrigen Bildoperationen erneut. Lokale Pfadverweise in veröffentlichten und ausstehenden Datensätzen zählen als vorhandene Verwendung. Die gemeinsame Pfadprüfung erkennt Prozent- und HTML-Kodierung.
- Das Speichern im Basisimport verwendet POST, CSRF und das einmalig verwendbare Vorschau-Ticket. Jeder neue Datensatz wird vor der Aktualisierung des Suchindex bestätigt. Fehlgeschlagene Einfügevorgänge können ohne Änderung der Mediendateien rückgängig gemacht werden. Die Rückmeldung zeigt je Datei bestätigte Einträge, zwischenzeitliche Änderungen, vorhandene Registrierungen und Fehler. Bestätigte Einträge haben einen Bearbeitungslink.
- Der klassische Einstieg verlangt zum Speichern POST und CSRF, akzeptiert definierte Auswahlwerte, prüft Quellpfade und Medientypen beim Speichern und nutzt die gemeinsame Anwendungssperre. Klassische Vorschauen greifen auf geprüfte lokale Dateien zu. Dateien, die bereits über einen verwalteten Pfad verwendet werden, sind von klassischen Verschiebungen ausgeschlossen. Die klassischen Bildbearbeitungen und der Umgang mit Originaldateien brauchen eine eigene Prüfung.
- HTTP-Tests mit PHP 8.4.28 und 8.6.0 in schreibgeschützten Verzeichnissen sowie PHP 8.5.13 mit beschreibbaren Medien prüften Kategorien und Unterkategorien, vorhandene und nicht unterstützte Dateien, symbolische Links, doppelte Vorschauen, einen geänderten Dateistand, Wiederherstellung nach einem abgelehnten Einfügen, Suchindex und erhaltene Originaldaten. Sie prüften auch den Zugang zum klassischen Scan sowie dessen Methoden- und Auswahlprüfungen. Chromium prüfte gerenderte Formulare und Rückmeldungen, Tastaturauswahl und Layout von 320 bis 1440 px in Hell und Dunkel.

### Veröffentlichte Bilder im ACP löschen

2026-12-03 · `5571977`

- Die Tabler-Bestätigung funktioniert für ein Bild oder bis zu 100 ausgewählte Suchtreffer. Sie zeigt Bild, Kategorie, Anzahl der Kommentare und E-Cards sowie ein verfügbares lokales Vorschaubild. Der Administrator wählt, ob die zugeordneten lokalen Bilder und Vorschaubilder entfernt oder alle Dateien behalten werden. Abbrechen und Rückmeldung verlinken zur gespeicherten Suche oder zur Standardliste, falls keine Suche gespeichert war.
- Die Löschung verwendet eine Administratorsitzung, POST, CSRF und eine Einmalbestätigung für die genauen IDs und den erfassten Stand der gewählten Bilder. Sie prüft auch Kommentare, E-Cards und die Identität lokaler Dateien. Bei einer Änderung dieses Stands ist eine erneute Bestätigung erforderlich. Normale Aufrufe und Bewertungen lassen die Bestätigung gültig.
- ACP und Galerie verwenden dieselbe geprüfte Löschung von Bildern, Kommentaren, E-Cards, Suchzuordnungen und Suchbegriffen ohne weitere Zuordnung. Der Vorgang berechnet die Kommentarzähler der Autoren neu, sofern diese konfiguriert sind. Scheitert die Datenbanklöschung unter der gemeinsamen Kategorie- und den Tabellensperren, versucht der Schreibweg, die bisherigen Zeilen und Zähler vor der Dateibereinigung wiederherzustellen.
- Nach bestätigter Datenbanklöschung entfernt das ACP die Bild-IDs aus betroffenen Lightbox-Listen und prüft das Ergebnis. Wenn sich die Bereinigung nicht vollständig bestätigen lässt, erscheint eine Warnung. Die öffentliche Lightbox in `default_960px` prüft Existenz, Aktivität und zuvor autorisierte Kategorie im selben SQL-Update der Liste. Damit kann eine laufende Speicheranfrage die ID nach einer parallelen Löschung nicht erneut eintragen.
- Geeignete lokale Dateien werden nach bestätigter Datenbanklöschung entfernt, sofern ihre Identität noch übereinstimmt. Gemeinsam mit anderen veröffentlichten oder ausstehenden Bildern verwendete und nicht prüfbare Dateien bleiben erhalten. Die einmalige ACP-Rückmeldung unterscheidet unvollständige Datei- oder Lightbox-Bereinigung von einem abgeschlossenen Vorgang.
- HTTP-Tests prüften Auswahl, POST und CSRF, veraltete Bestätigungen nach Änderungen von Inhalten oder Dateien, eine abgelehnte Löschung von Abhängigkeiten und die Wiederherstellung unter MyISAM. PHP 8.4.28 und 8.6.0 verwendeten schreibgeschützte Verzeichnisse. PHP 8.5.13 verwendete beschreibbare Medien. Sie prüften Suche, Zähler, mehrfache alte Lightbox-Zeilen, Schutz gemeinsam verwendeter Dateien, die Option zum Behalten und die Bereinigungswarnung im schreibgeschützten Betrieb. Chromium prüfte gerenderte Seiten und Tastaturauswahl bei 320, 390 und 1440 px in Hell und Dunkel.

### Bilder direkt im ACP anlegen

2026-12-03 · `0354ae0`

- Das Tabler-Formular legt ein bis zehn Bilder pro Stapel an. Bilddaten, Sichtbarkeit, Quelle und Vorschaubild sind getrennt gruppiert. Die Auswahl des Eigentümers, konfigurierte Zusatzfelder und der optionale Downloadlink stehen weiterhin zur Verfügung. Administratoren können eine Datei hochladen oder auf eine unterstützte HTTP(S)-Adresse oder eine vorhandene verwaltete Mediendatei verweisen. Wenn noch keine Kategorie existiert, verlinkt das Formular direkt zur Kategorieanlage.
- Das POST-Formular verwendet CSRF und ein einmalig verwendbares Token, das für bis zu 30 Minuten an Sitzung, Konto und Anzahl der Zeilen gebunden ist. Das System prüft den gesamten Stapel vor dem Schreiben. Bei Eingabefehlern bleiben die Werte erhalten. Die Oberfläche markiert die betroffenen Felder und stellt ein neues Token aus. Bei belegter Schreibsperre bleiben Entwurf und Token erhalten. Anschließend verarbeitet der Server die Zeilen einzeln. Eine einmalig angezeigte Rückmeldung verlinkt zum ACP-Editor für gespeicherte Bilder und bietet sicher abgelehnte Einträge zur Wiederholung an. Beim erneuten Anzeigen des Formulars verlangt der Browser eine neue Auswahl lokaler Dateien.
- Der Schreibvorgang nutzt die gemeinsame Kategoriesperre und prüft Ziel, Eigentümer und Dateiverweise unter Datenbanksperren erneut. Jeder gespeicherte Datensatz wird vor der Aktualisierung des Suchindex bestätigt. Bei fehlgeschlagenem Einfügen stellt der Ablauf den vorherigen Stand wieder her, sofern er den neuen Datensatz eindeutig erkennen und die für diese Anfrage angelegten Dateien sicher entfernen kann. Bei unklarem Ausgang bittet die Rückmeldung um eine Prüfung von Bildliste und Dateispeicher.
- Die direkte Anlage schützt vorhandene Dateien in jedem Uploadmodus, auch mit der bisherigen Einstellung zum Überschreiben. Der nummerierte Modus löst Namenskollisionen mit einem Suffix. Andere Modi weisen Kollisionen ab. Wenn beide Dateien hochgeladen werden, leitet sich der Name des Vorschaubildes vom Namensstamm des gespeicherten Bildes ab. Ein fehlgeschlagener Suchindex erhält eine eigene Meldung zum gespeicherten Bild.
- HTTP-Tests mit PHP 8.4.28, 8.5.13 und 8.6.0 prüften Eingabevalidierung, CSRF, eine belegte Sperre, erneute Absendungen, Suchindex und Teilwiederherstellung nach einem abgelehnten Einfügen. Die beschreibbare Testinstallation prüfte zusätzlich die Zuordnung der Dateinamen, den Schutz vorhandener Dateien und die Bereinigung der Dateien eines abgelehnten Eintrags. Chromium prüfte gerenderte Formulare und Rückmeldungen von 320 bis 1440 px in Hell und Dunkel.

### Eigene Bilder bearbeiten und Kommentare dazu moderieren

2026-12-03 · `3289f3c`

- In `default_960px` können Mitglieder Titel, Beschreibung, Stichwörter, Kommentarfunktion und konfigurierte Zusatzfelder ihrer eigenen Galeriebilder bearbeiten oder ein Bild bei entsprechender Berechtigung entfernen. Bildeigentümer können mit den jeweiligen Berechtigungen Kommentare zu diesen Bildern bearbeiten und entfernen. Die Urheberschaft der Kommentare bleibt erhalten. Administratoren behalten ihre Sonderrechte. Die Formulare und BBCode-Schaltflächen folgen der Galerieeinstellung System, Hell oder Dunkel. Eine eigene Bestätigung erklärt die Folgen des endgültigen Entfernens.
- Änderungen und Löschungen erfordern POST. Sie verwenden den konfigurierten CSRF-Schutz des Frontends und einen sitzungsgebundenen Stand des angezeigten Eintrags. Der Server prüft vor dem Schreiben Eigentum, Kategorierechte und die getrennten Einstellungen für Bearbeiten und Löschen erneut. Bei einem veralteten Formular erscheint der aktuelle Stand. Bei einem Eingabefehler bleiben die eingegebenen Werte erhalten. Nach erfolgreicher Änderung führt eine Weiterleitung zu einer einmalig angezeigten Rückmeldung.
- Nach einer Änderung der Bilddaten baut die Suche ihre Einträge aus den gespeicherten Werten neu auf. Beim Löschen eines Bildes werden Kommentare, E-Cards, Suchzuordnungen und Suchbegriffe ohne weitere Bildzuordnung entfernt. Wenn benutzerbezogene Kommentarzähler konfiguriert sind, werden die Zähler der betroffenen registrierten Autoren neu berechnet. Beim Löschen eines einzelnen Kommentars wird auch der Bildzähler neu berechnet. Scheitert ein Vorgang, versucht der MyISAM-Schreibweg, veränderte Datenbankzeilen wiederherzustellen. Die Dateibereinigung beginnt nach bestätigter Löschung in der Datenbank. Dateien, die weitere Bilder verwenden, bleiben erhalten. Die Rückmeldung warnt, wenn eine nicht eindeutig prüfbare Altdatei erhalten bleibt oder die Bereinigung fehlschlägt. Für einen nicht bestätigten Suchindex gibt es eine eigene Meldung.
- Galerie und ACP verwenden gemeinsame Datenbankprüfungen für Kommentare, Bildspeicherung und zugehörige Datensätze. Die bisherigen Aktionen für Mitglieder mit eigenen Templates erfordern ebenfalls POST. Sie verwenden weiterhin ihre vorhandenen Formulare.
- HTTP-Tests unter PHP 8.4.28, 8.5.13 und 8.6.0 prüften Eigentum, getrennte Berechtigungen, POST und CSRF, veraltete und ungültige Formulare, Suchbegriffe, Zähler und Wiederherstellung nach einem gezielt ausgelösten Fehler beim Löschen einer Abhängigkeit. Die beschreibbare Testinstallation prüfte zusätzlich, dass ein gemeinsam verwendetes Original erhalten bleibt und eine eigene Miniaturdatei entfernt wird. Chromium prüfte alle vier gerenderten Formulare und die Galeriedarstellung bei Fensterbreiten von 320 bis 1440 px.

### E-Cards in der öffentlichen Galerie

2026-12-03 · `69cb6b0`

- Die Galerie in `default_960px` hat überarbeitete Seiten zum Verfassen, Prüfen und Lesen von E-Cards. Absender, Empfänger, Nachricht, Farben und Schrift sind weiterhin einstellbar. Text und Hintergrund brauchen mindestens ein Kontrastverhältnis von 4,5:1. Die Sitzung hält bis zu fünf Entwürfe. Jeder ist ab der Vorschau bis zu 30 Minuten gültig. Beim Bearbeiten wird der verwendete Entwurf ungültig. Die Karte zeigt die Nachricht als Klartext und gibt die E-Mail-Adressen aus den Formularfeldern nicht auf der Karte aus. Lokale Rasterbilder können direkt erscheinen. Andere Medien bleiben über den Bildlink in der Galerie erreichbar.
- Wer den Empfängerlink hat, kann die Karte ab der ersten Speicherung bis zu zehn Tage lesen. Das Bild muss weiterhin aktiv sein und der Betrachter braucht die Rechte für Kategorie und Bild. Zum Versand ist zusätzlich das E-Card-Recht erforderlich. Der Versand prüft Entwurf, konfiguriertes Prüfzeichen und CSRF-Schutz und gleicht vor dem Speichern die aktuellen Kategorierechte unter der gemeinsamen Sperre ab. Die Seiten unterbinden Zwischenspeicherung, Referrer und Suchmaschinenindexierung. Beim Lesen werden keine Datensätze gelöscht. Ein bestätigter neuer Datensatz löst die Bereinigung abgelaufener Karten aus.
- Neue Karten-IDs bestehen aus 32 zufälligen Hex-Zeichen. Die E-Mail enthält Kartenlink und Antwortadresse, während der Nachrichtentext auf der Kartenseite bleibt. Der Versand verwendet die konfigurierte Adresse der Galerie als Absender. Bei fehlgeschlagenem oder unbestätigtem Versand bleibt der Entwurf erhalten. Ein neuer Versuch verwendet dieselbe gespeicherte Karte. Hat der Mailtransport die Nachricht angenommen und ist die Antwort verloren gegangen, kann der erneute Versand denselben Link nochmals zustellen. Eine bestätigte Mailannahme verbraucht den Entwurf und leitet zur Bestätigung weiter. Im gemeinsamen SMTP-Transport gilt eine Annahme nach DATA auch dann, wenn der Server die Verbindung vor der Antwort auf QUIT beendet.
- HTTP-Tests mit schreibgeschütztem Webroot prüften unter PHP 8.4.28, 8.5.13 und 8.6.0 das Verfassen, die Vorschau, das Bearbeiten, CSRF, CAPTCHA, eine fehlende Mailvorlage, einen Versandfehler und den erneuten Versand derselben Karte. Sie prüften auch bestehende Karten-IDs, Klartext, aktuelle Bildrechte, Ablauf und SMTP-Annahme ohne Antwort auf QUIT. Ein schreibbarer Test unter PHP 8.5.13 prüfte, dass die Kategorielöschung weiterhin Karten mit entfernt und der öffentliche Upload auf die gemeinsame Sperre wartet. Chromium prüfte gerenderte Seiten und Darstellungswechsel bis 320 px Breite.

### Uploads in der öffentlichen Galerie

2026-12-03 · `ae955f8`

- Die Upload-Seite in `default_960px` gliedert Kategorie, Mediendatei, optionales Vorschaubild, Bilddaten und Prüfzeichen. Die Auswahl enthält Kategorien, die der Besucher sehen und in die er hochladen darf. Das Formular zeigt die konfigurierten Grenzen. Wenn es nach einem Validierungsfehler erneut erscheint, bleiben Texte, Adressen und die weiterhin verfügbare Kategorie erhalten. Lokale Dateien müssen im Browser neu ausgewählt werden.
- Die Upload-Route prüft die Anfragemethode und berücksichtigt die bestehende CSRF-Einstellung. Unter der gemeinsamen Kategoriesperre prüft sie Upload- und Direktfreigaberechte erneut, einschließlich befristeter Gruppenmitgliedschaften. Bei lokalen JPEG-, GIF- und PNG-Dateien prüft sie Typ und Abmessungen anhand der Datei. Wenn GD verfügbar ist, weist sie Dateien ab, die sich damit nicht dekodieren lassen. Neue Beschreibungen aus dem öffentlichen Upload werden für die Klartextanzeige maskiert. Bei verlinkten HTTP(S)-Medien und Vorschaubildern prüft die Route URL-Syntax und Dateiendung. Wenn die automatische Vorschau aktiviert ist, entsteht sie aus einer lokalen Rasterdatei ohne mitgeliefertes Vorschaubild. Die Upload-Route ruft keine verlinkten Medien ab.
- Lokale Uploads verwenden private Zwischenordner und legen Zieldateien per Hardlink ohne Überschreiben an. In den Modi 1 und 2 bekommen kollidierende Dateinamen einen Zahlensuffix. Die lokale Apache-Konfiguration sperrt den HTTP-Zugriff auf die Zwischenordner. Bei einem bestätigten Schreibfehler versucht die Route, ausschließlich unveränderte Dateien des aktuellen Uploads zu entfernen. Kann sie die Speicherung wegen eines Verbindungsfehlers nicht bestätigen, behält sie die Dateien für den Abgleich und bittet den Benutzer, vor dem Wiederholen in der Galerie nachzusehen.
- Nach erfolgreicher Speicherung führt eine Weiterleitung zu einer einmaligen Bestätigung. Sie unterscheidet Einreichung zur Freigabe, direkte Speicherung und direkte Veröffentlichung mit Bildlink. Der Bildlink setzt ein aktives Bild und die nötigen Anzeigerechte voraus. Ein erneuter Aufruf der Bestätigung führt zum Formular, ohne den Upload zu wiederholen. Fehler bei Suchindex oder Benachrichtigung nach der Speicherung werden protokolliert und ändern den gespeicherten Stand nicht.
- Schreibbare HTTP-Testinstallationen prüften Direktupload, automatisch erzeugte Vorschau, Suchindex, Ablehnung eines beschädigten Vorschaubilds, Namenskollisionen, Ablehnung eines Datenbank-Inserts und eine konkurrierende Kategorielöschung unter PHP 8.4.28, 8.5.13 und 8.6.0. Der schreibgeschützte Test unter PHP 8.5.13 prüfte CAPTCHA und die Einreichung eines verlinkten Mediums. Die lokale Entwicklungsumgebung lieferte für eine zu große Anfrage HTTP 413 mit übersetzbarer Rückmeldung. Chromium prüfte das gerenderte Formular und die Bestätigung bis 320 px Breite.
- Alle Installations-Smoke-Tests fangen E-Mails in der isolierten Testumgebung ab. Der Kategorie-Test prüft, dass die Testpostkarte den Mailtransport genau einmal erreicht.

### Öffentliche Profile und Kontoeinstellungen

2026-12-03 · `01ca808`

- Angemeldete Benutzer erreichen die Kontoeinstellungen direkt aus dem Galeriemenü in `default_960px`. Die Profilseite hat getrennte Formulare für Kontodaten und Passwortänderung. Die bisherigen Privatsphäre-Einstellungen bleiben einzeln einstellbar. Konfigurierte Profilfelder stehen im privaten Formular zur Verfügung.
- Öffentliche Profile führen zu den Bildern des Mitglieds und zur Website, wenn eine gültige HTTP(S)-Adresse vorliegt. Die Einstellung zur E-Mail-Anzeige steuert, ob die verschleierte Adresse erscheint. Kontakt setzt aktive Absender- und Empfängerkonten sowie eine gültige, zur Anzeige freigegebene Empfängeradresse voraus. Das Formular erklärt, dass der Empfänger die Absenderadresse sieht. Bei verborgenem Online-Status sehen andere Besucher die letzte Aktivität nicht. Das Profil zeigt gespeicherte ICQ-Nummern als Text und lässt die externe Statusabfrage entfallen.
- Die Profil- und Kontaktrouten unterdrücken die Zwischenspeicherung, verlangen POST für Änderungen und berücksichtigen die CSRF-Einstellung des Frontends. Bei einem Versandfehler bleiben Betreff und Nachricht im Formular. Wenn der E-Mail-Wechsel eines Benutzers ohne Admin-Rechte eine Aktivierung erfordert, muss der konfigurierte Mailtransport zuerst die Nachricht an die neue Adresse oder an die Verwaltung annehmen. Ein vorbereitetes Datenbank-Update gleicht bisherige Adresse, Benutzerstufe und Aktivierungsschlüssel ab und speichert dann neue Adresse, Aktivierungsschlüssel und ausstehenden Status gemeinsam. Nach dem Speichern wird der Benutzer abgemeldet. Weist die Datenbank das Schreiben nach der Annahme durch den Mailtransport ab, kann die bereits angenommene Nachricht einen unbrauchbaren Link enthalten.
- Der Patch-Befehl kann das 4cms-Stylesheet der Galerie bei einer Neuinstallation anlegen und ersetzt nur bekannte frühere Fassungen. Die Integrationstests prüften den Aufbau einer frischen Installation und die Behandlung von Konflikten.
- HTTP-Tests mit schreibgeschütztem Webroot bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Sie prüften Formularschutz, private Felder, Kontaktberechtigungen, abgelehnte Datenbank-Schreibvorgänge und Mailversuche, eine fehlende Admin-E-Mail-Adresse und die Reaktivierung nach einem erfolgreichen Adresswechsel. Chromium prüfte Ausgabe, Kontoeinstellungen und Kontaktformular bis 320 px Breite sowie den Wechsel der Darstellungsmodi.

### Öffentliche Anmeldung, Registrierung und Kontowiederherstellung

2026-12-03 · `d300608`

- Die Galerie im Template `default_960px` hat eine eigene Anmeldeseite und einen Menülink für Gäste. Die Formulare für Anmeldung und Registrierung haben beschriftete Felder und `autocomplete`-Angaben für Passwortmanager. Nach einer fehlgeschlagenen Anmeldung bleiben Benutzername und erlaubtes Galerieziel erhalten. Als Ersatzziel dient die Startseite. Bei aktiviertem CSRF-Schutz im Frontend antwortet die Anmeldung auf ein fehlendes oder ungültiges Formular-Token mit HTTP 403.
- Die Registrierung zeigt Nutzungsbedingungen, Kontodaten und konfigurierte Prüfungen im Galerielayout. Bei Validierungsfehlern bleiben Benutzername und E-Mail-Adresse erhalten. Konfigurierte Text- und Ja/Nein-Felder stehen weiterhin zur Verfügung.
- Die Anforderung eines Rücksetzlinks nutzt das Galerielayout. Die separate Rücksetzseite folgt im Template `default_960px` der Systemdarstellung und lädt das Stylesheet vom selben Ursprung. Das Formular verwendet ein sitzungsgebundenes Bestätigungstoken. Die Seite unterdrückt Referrer und Zwischenspeicherung und blockiert Skripte. Wenn Deutsch, Englisch oder Spanisch ausdrücklich gewählt wurde, übernehmen der Mail-Link, das Rücksetzformular und der Rücklink zur Anmeldung diese Sprache.
- HTTP-Tests mit schreibgeschütztem Webroot bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Sie prüften die Anmeldung mit Rücksprung, die Abweisung einer Registrierung ohne gültiges Prüfzeichen, die erfolgreiche Registrierung mit E-Mail-Aktivierung und die Passwort-Wiederherstellung auf Spanisch. Chromium prüfte Anmeldung, Nutzungsbedingungen, Anforderung eines Rücksetzlinks und die separate Rücksetzseite bis 320 px Breite.

### Öffentliche Lightbox

2026-12-03 · `c384748`

- Die Lightbox in `default_960px` verwendet das Galerieraster, eine beschriftete Seitennavigation und einen Menülink für angemeldete Benutzer. Sie zeigt die letzte Änderung, bei leerer Liste einen Link zur Galerie und für Gäste einen Hinweis zur Anmeldung.
- Speichern, Entfernen und Leeren verwenden native POST-Formulare mit dem CSRF-Schutz der Galerie. Zum Leeren muss die Bestätigung aufgeklappt werden. Beim Speichern prüft der Server, ob das Bild aktiv und sichtbar ist. Nach der Verarbeitung führt eine Weiterleitung zur Ausgangsseite, wenn diese unterstützt wird, oder zur Lightbox. Dort erscheint das Ergebnis. Der Server gleicht den vorherigen Stand ab und kann die Änderung auf der aktuellen Liste mit insgesamt bis zu drei Versuchen anwenden.
- Lightbox, Navigation zwischen gespeicherten Bildern und ZIP-Download lesen ältere Bild-ID-Listen einheitlich ein. Der ZIP-Endpunkt prüft Bild- und Downloadrechte beim Erstellen des Archivs. Auch wenn alle gespeicherten Bilder inzwischen verborgen sind, lässt sich die Merkliste leeren.
- Bei mehrfach vorhandenen Lightbox-Datensätzen verwenden der Leser und der neue Schreibvorgang die erste Lightbox-ID der Datenbanksortierung. Weitere Datensätze bleiben erhalten. Der gemeinsame CSRF-Schutz weist POST-Anfragen mit einem Token ab, wenn in der Sitzung keine Tokenliste vorhanden ist.
- HTTP-Testinstallationen im schreibgeschützten Betrieb bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Sie prüften die Anmeldung mit einem normalen Konto, abgewiesene GET- und POST-Aktionen, Speichern und Wiederholen, Entfernen und Leeren, ältere Merklisten und den tatsächlichen ZIP-Download vor und nach einem Rechteentzug. Chromium prüfte die Lightbox bis 320 px, das Entfernen-Formular und die Bestätigung per Tastatur.

### Öffentliche Galeriesuche

2026-12-03 · `847b298`

- Die Suche in `default_960px` verwendet beschriftete native Felder für Stichwort, Benutzername, Kategorie, Verknüpfung, Suchfelder und neue Bilder. Treffer nutzen das responsive Galerieraster und eine beschriftete Seitennavigation mit markierter aktueller Seite. „Suche bearbeiten“ lädt die zuletzt angenommenen Filter. Gehört das Bild zur aktuellen Suche, führt der Navigationspfad zur zuletzt in der Sitzung gespeicherten Ergebnisseite.
- Die Suche verknüpft gesetzte Filter als zwingende Bedingungen. Ein Stichwort oder Benutzername ohne Treffer ergibt auch dann null Ergebnisse, wenn ein anderer Filter passt. Eine Kategorie kann auch allein als Suchfilter dienen. Trefferzahl, Bildkarten und die Navigation zwischen Bildern berücksichtigen aktive Bilder und die aktuell gültigen Kategorie- und Bildrechte.
- Eine Änderung der Seitengröße erhält die aktuelle Suche. Bei POST aktualisiert der Server den Suchstand der Sitzung nach erfolgreicher CSRF-Prüfung. Seitennavigation und Aufruf von Bildern aus der Suche verwenden weiterhin den Suchstand der Sitzung.
- HTTP-Testinstallationen im schreibgeschützten Betrieb bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Sie prüften einzelne und kombinierte Filter, leere Trefferlisten, Rechteentzug, Seitengrößenwechsel, den Suchstand nach abgewiesenem POST und den Rücksprung aus der Bilddetailseite. Chromium prüfte native Formularwerte, Seitennavigation per Tastatur und wiederhergestellte Eingaben im Dunkelmodus bis 320 px.

### Öffentliche Kategorieseiten und Seitennavigation

2026-12-03 · `f63f43f`

- Die Kategorieseite des Templates `default_960px` verwendet die responsiven Bild- und Unterkategorienraster der Galerie. Beschreibung, Aufrufzahl, Suche, Konto, Zufallsbild und berechtigter Upload bleiben erreichbar. Die Seite unterscheidet leere Kategorien von Kategorien, deren Bilder der Besucher nicht ansehen darf.
- Die Seitennavigation kennzeichnet die aktuelle Seite, erhält Kategorie und Sprache und zeigt den sichtbaren Bildbereich an. Kategorie- und Seitengrößenauswahl haben native Beschriftungen und eigene Schaltflächen. Der Kategoriesprung erhält Sprache und URL-Sitzung. Seitengrößen außerhalb des zulässigen Bereichs lassen die bisherige gültige Auswahl bestehen.
- Für `default_960px` gilt das Kategorie- und Bildrecht auch in Bilderfeeds. Kommentarfeeds berücksichtigen zusätzlich die Kommentarfunktion und das Leserecht. Die Feeds umgehen den bisherigen Dateicache und senden eine private Antwort mit `no-store`. Die Autorenadresse erscheint nur bei ausdrücklich öffentlicher E-Mail-Adresse. Die gemeinsame RSS-Ausgabe verarbeitet Kommentarartikel ohne Medienanhang unter PHP 8.
- HTTP-Testinstallationen im schreibgeschützten Betrieb bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Sie prüften leere und gesperrte Kategorien, berechtigte Upload-Links, Grenzen der Seitengröße, Seiten- und Sprachwahl, gültiges RSS-XML und Rechteentzug bei aktivem Dateicache. Chromium prüfte die Seitennavigation per Tastatur und den nativen Kategoriesprung mit gewählter Sprache bis 320 px.

### Öffentliche Bilddetailseiten

2026-12-03 · `2711861`

- Die Detailseite im Template `default_960px` stellt das Originalmedium in den Mittelpunkt. Verfügbare vorherige und nächste Bilder, Metadaten, Kommentare und Konto bleiben auf der bestehenden Detailroute erreichbar. Vorhandene IPTC- und EXIF-Daten lassen sich aufklappen. Das Bild passt sich proportional der verfügbaren Breite an.
- Download, ZIP, E-Card und Lightbox verwenden übersetzte Textlinks. Die Detailseite zeigt Aktionen gemäß den Rechten des Besuchers und verlinkt nur zugängliche Nachbarbilder. Bewertungs- und Kommentarformular haben eindeutige Feldbeschriftungen. Das Prüfzeichen für Kommentare lässt sich bei aktiviertem CAPTCHA und verfügbarem JavaScript per Tastatur erneuern. Bei fehlgeschlagener Prüfung bleibt der Entwurf im Formular erhalten.
- Die gemeinsame Bewertungsaktion prüft, ob das Bild aktiv und sichtbar ist und ob der Besucher abstimmen darf. Sie berechnet den Durchschnitt und erhöht den Zähler in derselben Datenbankanweisung. Erst nach erfolgreichem Schreiben setzt sie die Markierungen für die abgegebene Stimme in der Sitzung und im Browser und zeigt eine Bestätigung. Das neue Kommentarformular ist an das angezeigte Bild gebunden.
- Der lokale Patch erkennt die Originalvorlagen und bekannte Prüfsummen früherer Galerie-Assets. Das neue Detaillayout gilt für `default_960px`. Die gemeinsame Bewertungsaktion gilt für alle Themes.
- HTTP-Testinstallationen im schreibgeschützten Betrieb bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0. Geprüft wurden die PNG-Detailseite und der Nachbarlink, berechtigungsabhängige Aktionslinks, deutsche und spanische Beschriftungen, erlaubte und abgewiesene Bewertungen sowie der erhaltene Kommentarentwurf nach einem CAPTCHA-Fehler. Chromium prüfte die gerenderte Testseite bei 1440, 390 und 320 px, einschließlich Dunkelmodus, beschriftetem Bewertungsfeld und CAPTCHA-Erneuerung per Tastatur.


### Farbgebung und Gliederung der Verwaltungsübersicht

2026-12-03 · `dcfc036`

- Die Tabler-Verwaltung verwendet wieder eine marineblaue Navigation mit goldener Markierung für die aktuelle Seite. Helle Flächen sind neutral, dunkle Flächen schieferfarben. Anmeldung, Freigabe, Kategorien und Einstellungen verwenden je Modus abgestimmte Aktionsfarben und zum Hintergrund passende Fokusmarkierungen.
- Die Upload-Freigabe steht in einer kompakten Zeile. Bei ausstehenden Uploads hebt Bernstein die Anzahl und die obere Kante der Karte hervor. Bestand und Speicher stehen auf breiten Bildschirmen nebeneinander und rücken auf schmaleren Ansichten untereinander. Die Online-Liste zeigt die Spaltenbeschriftungen breit einmal und schmal bei jedem Eintrag.
- Chromium prüfte die Übersicht, die Navigation zu Kategorien und Einstellungen, alle drei Darstellungsmodi und den Tastaturfokus bis 320 px. Vier Textstichproben erreichten mindestens 7,30:1 in Hell und 7,88:1 in Dunkel. HTTP-Testinstallationen unter PHP 8.4.28, 8.5.13 und 8.6.0 prüften die leere und die befüllte Freigabewarteschlange.
- Die Änderungen verwenden die bestehenden Daten und Routen der Übersicht. Der Patch unterstützt Neuinstallationen und die beiden bisherigen Dateistände. [WoltLab-Dashboard als Gestaltungsreferenz](https://www.woltlab.com/article/317-neuerungen-in-woltlab-suite-6-1-acp-dashboard/)

### Korrektur der Darstellungswahl in der Verwaltung

- Die Verwaltung verwirft eine überholte Darstellungswahl aus älteren Tabs. Wird die aktuelle Browsereinstellung gelöscht, gilt beim Neuladen wieder System. Ein Regressionstest prüft diesen Ablauf.

### Öffentliche Galerie und Startseite

2026-12-03 · `2c97b03`

- Die Galerie im Template `default_960px` hat einen responsiven Rahmen mit Flowbite Community und Tailwind, Navigation, Suchlink und gemeinsamer Fußzeile. Die Startseite zeigt Kategorien und Bilder in flexiblen Kartenrastern mit Hinweisen für leere Bestände. Sie enthält ein Suchformular und den Kontobereich. Bestandszahlen, neue Bilder und Zufallsbilder, Online-Aktivität, RSS, der Copyright-Hinweis und der Verwaltungslink bleiben erreichbar. Andere installierte Themes verwenden weiterhin ihre eigenen Vorlagen und Assets.
- Die Galerie bietet System, Hell und Dunkel unabhängig von der Verwaltung an. System folgt Änderungen der Geräteeinstellung. Ausdrückliche Einstellungen bleiben bei verfügbarem Browserspeicher erhalten. Chromium prüfte Moduswechsel, Menübedienung per Tastatur, Sprunglink, Suchformular und den Rahmen der Ranglisten bei 1440, 390 und 320 px.
- Die Startseite prüft Kategorie- und Bildberechtigungen für aktive neue Bilder und Zufallsbilder. Das Template liest Kategorierechte und Auswahlfelder aktuell ein und umgeht die bisherigen Seitencaches für Startseite, Kategorien und Ranglisten. Dadurch greift ein Rechtewechsel auch bei eingeschaltetem Dateicache. Der Logo-Link behält die gewählte Sprache und unterstützt Sitzungen über die URL.
- Flowbite Community 4.0.2 und Tailwind CSS 4.1.12 sind fest versioniert. Die Galerie verwendet lokal kompilierte Styles, native Bedienelemente und ein kleines lokales Skript. Für die Auslieferung der statischen Dateien braucht das Hosting weder Node.js noch npm. Bilddetails, Suchergebnisse und Kontoseiten verwenden den gemeinsamen Rahmen mit ihren bisherigen Seitenvorlagen.
- Der Patch-Installer kann eine vollständig neu geschriebene Vorlage einsetzen, wenn die Prüfsumme der vorhandenen Datei einem bekannten Ausgangsstand entspricht. Abweichende oder fehlende Vorlagen führen zu einem Konflikt.
- Die HTTP-Tests bestanden in schreibgeschützten Installationen mit PHP 8.4.28, 8.5.13 und 8.6.0. Sie prüfen leere und befüllte Bestände, Zufallsbilder, den Rechteentzug bei aktivem Dateicache und den spanischen Logo-Link.

### Gemeinsame Navigation, Übersicht und Darstellung der Verwaltung

2026-12-03 · `670dc8d`

- Der gemeinsame Tabler-Rahmen gruppiert die Verwaltungsfunktionen in nativ aufklappbare Bereiche. Der aktuelle Bereich öffnet sich beim Aufruf und markiert den aktiven Link. Die Standardnavigation, verfügbare Integrations- und Plugin-Links, die Weiterleitung nach der Anmeldung und die Abmeldung per POST bleiben erreichbar. Die nativen Gruppen funktionieren auch ohne JavaScript. Auf breiten Bildschirmen steht die Navigation neben dem Inhalt. Auf schmalen Bildschirmen öffnet sich das Menü bei Bedarf oberhalb der Seite.
- In der Übersicht steht die Warteschlange für Uploads mit ihrer Aktion neben der Zusammenfassung von Bestand und Speicherplatz. Ein Hinweis zeigt, ob die Warteschlange leer ist. Die Online-Aktivität bleibt ohne externe Benutzerintegration verfügbar. Alle fünf Ranglisten stehen weiterhin in einem eigenen Abschnitt. Die Zahlen verwenden die bestehenden Daten und Abfragen.
- Die Kopfzeile der Verwaltung bietet die ausdrückliche Auswahl System, Hell und Dunkel auf Deutsch, Englisch und Spanisch. System folgt Änderungen der Betriebssystem-Einstellung. Hell und Dunkel bleiben fest ausgewählt, bis der Modus gewechselt wird. Bei verfügbarem lokalem Browserspeicher gilt die Auswahl tabübergreifend. Schlägt das Schreiben fehl, speichert der aktuelle Tab die Auswahl nach Möglichkeit im Sitzungsspeicher. Sind beide Speicher nicht verfügbar, gilt die Auswahl für die aktuelle Seite. Die alte Tab-Einstellung wird übernommen, sofern keine gültige gemeinsame Wahl und kein Tab-Rückfallwert vorliegen. Das Skript läuft vor den Tabler-Stylesheets. Die Modusauswahl ist mit JavaScript bedienbar.
- Die isolierten HTTP-Tests bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0 sowie im schreibgeschützten Aufbau unter PHP 8.5.13. Sie prüfen die drei ausgegebenen Optionen, die frühe Skripteinbindung, Standardnavigation und leere sowie befüllte Übersichten. Chromium prüfte Moduswechsel, gemeinsame Einstellungen, Navigation, Tastaturfokus und Abmeldung auf Desktop und Mobilgeräten bis 320 px. Vier Text-Kontraststichproben erreichten mindestens 7,73:1 im hellen und 8,11:1 im dunklen Modus. Der separate Node-Test prüft alte Einstellungen, fehlenden Speicherzugriff und die Wiederherstellung beim pageshow-Ereignis.
- Zu diesem Zeitpunkt stand die Überarbeitung der Galerie noch aus. Die übrigen Verwaltungsabläufe und die vollständige Barrierefreiheitsprüfung stehen ebenfalls noch aus.

### Bilder in der Verwaltung bearbeiten

2026-12-03 · `ff806e8`

- Die bisherige Bearbeitungsroute bietet ein responsives Tabler-Formular für Metadaten, Kategorie, Besitzer, Sichtbarkeit, Erlaubnis zum Kommentieren, Zähler, Bewertung und konfigurierte Zusatzfelder. Im Dateibereich lassen sich Dateien ersetzen, Verweise setzen und Vorschaubilder entfernen. Das Formular zeigt die aktuellen Dateinamen und eine lokale Rastervorschau, sofern verfügbar. Beim Öffnen lädt es keine externen Bilddaten.
- Lokale JPEGs können auf Wunsch IPTC-Titel, Beschreibung, Stichwörter und Datum liefern. Der Vorgang füllt das Formular ohne zu speichern. Die Beschreibung wird in einer neuen Zeile ergänzt, Stichwörter mit einem Komma. Titel und Datum ersetzen die jeweiligen Werte. Zuvor ausgewählte Upload-Dateien müssen danach erneut ausgewählt werden.
- Änderungen erfordern POST, einen CSRF-Nachweis und eine Revision des gespeicherten Bildes. Metadatenänderungen lassen Zähler und Bewertung bestehen, solange keine ausdrückliche Änderung gewählt wurde. Für eine solche Änderung werden die ursprünglichen Zähler getrennt geprüft. Ausgangspfade und Kategorie stammen aus der Datenbank. Die Zielkategorie wird erneut geprüft. Neue Verweise verwenden HTTP(S) ohne eingebettete Zugangsdaten oder einen relativen Pfad zu einer vorhandenen zulässigen Datei in einem konfigurierten Medien- oder Vorschaubild-Kategorieordner. Der jeweils zulässige Dateityp wird geprüft. Bestehende Verweise können unverändert übernommen werden.
- Die Bearbeitung verwendet dieselbe Datenbanksperre wie Kategorieänderungen, Galerie-Uploads und Bildfreischaltung. Ersatzdateien werden auf ihren tatsächlichen MIME-Typ geprüft. Lokale Medienkopien überschreiben vorhandene Dateien nicht. Die alten Dateien bleiben bis zum bestätigten Datenbank-Update erhalten. Gemeinsam genutzte Dateien bleiben auch bei relativen Verweisen aus anderen Datensätzen bestehen. Weicht das gespeicherte Ergebnis ab, versucht die Bearbeitung, vorherige Werte wiederherzustellen. Vor dem Verwerfen neuer Dateien prüft sie das Ergebnis. Der Schreibweg benötigt `LOCK TABLES`.
- Der Suchindex wird nach dem Bild-Update aufgefrischt. Probleme bei der Medienbereinigung oder beim Index erscheinen ausdrücklich nach dem bestätigten Speichern. Bei unklarem Ausgang bleiben Dateien zur Prüfung erhalten. Im bisherigen Überschreibmodus bekommt eine Ersatzdatei mit dem bisherigen Dateinamen einen neuen Namen. Direktes Anlegen und Löschen im ACP sowie der Import brauchen eigene Modernisierung und die Koordination mit der gemeinsamen Sperre.
- Die isolierten HTTP-Tests bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0 mit schreibbaren Medien. Sie prüften Metadaten und Zählerkonflikte, abgewiesene Dateitypen, alternative Verweise auf gemeinsam genutzte Dateien, Kategorieverschiebung, Datenbank-Wiederherstellung, Indexfehler mit erfolgreichem erneutem Speichern sowie lokale IPTC-Vorschläge für Titel und Stichwörter. Mit schreibgeschütztem Webverzeichnis wurden Metadaten- und Verweisänderungen unter PHP 8.5.13 geprüft. Chromium zeigte das befüllte HTTP-Testformular bei 1440, 390 und 320 px und prüfte helles und dunkles Design und die Zählerauswahl. Abrupter Abbruch und externe Benutzerintegration lagen außerhalb dieser Prüfungen.

### Bilder in der Verwaltung suchen und sichten

2026-12-03 · `722fa36`

- Die bisherige Route der Bildverwaltung öffnet eine responsive Tabler-Suche mit Trefferliste. Name, ID und Kategorie sind direkt verfügbar. Beschreibung, Stichwörter, Dateinamen, Datums- und Zahlenbereiche sowie Sortierung stehen unter aufklappbaren Optionen. Die Kategorieauswahl zeigt den Pfad übergeordneter Kategorien. Die Liste beginnt mit den neuesten Bilddatensätzen und zeigt standardmäßig 50, höchstens 100 Treffer pro Seite.
- Die Suche erhält alle 17 bisherigen Filterfelder und neun Sortierspalten. Textfilter finden wörtliche Teilstrings unabhängig von der Groß- und Kleinschreibung. Parametrisierte Abfragen binden die Suchwerte. Seitenlinks übernehmen die Suche, und die bisherigen POST-Feldnamen und Seitenanfänge aus dem alten Formular werden weiter akzeptiert. Das GET-Formular erhält bei Bedarf die Sitzungskennung in der URL und die vorübergehend gewählte Sprache.
- Treffer zeigen die Sichtbarkeit, den Besitzer, Kategorie, Datum und den Status lokaler Dateien oder Verweise. Die separate Vorschauprüfung nimmt lesbare lokale JPEG-, PNG-, GIF- oder WebP-Dateien mit passendem Bild-Header und passender Dateiendung an. Die geprüften Pfade schließen symbolische Links aus. Externe Verweise erscheinen als Text. Das Öffnen der Liste lädt keine externen Medien.
- Galerielinks, bisherige Bearbeitungs- und Löschaktionen sowie die Auswahl für die bisherige Löschbestätigung bleiben erreichbar. Beim Abbrechen führt die Bestätigung zur zuletzt in derselben Verwaltungssitzung gespeicherten Bildsuche und Seite zurück. Alle Treffer auf der aktuellen Seite lassen sich gemeinsam per JavaScript auswählen. Einzelauswahl funktioniert auch bei deaktiviertem JavaScript. Deutsch, Englisch und Spanisch nutzen dieselben Bedienelemente.
- Die isolierten HTTP-Tests bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0 mit schreibbaren Medien sowie unter PHP 8.5.13 mit schreibgeschütztem Webverzeichnis. Geprüft wurden der geschützte Zugriff, Kategoriepfade, Suchwerte mit Satzzeichen, Seitennavigation und Sortierung, lokale Dateizustände, die bisherige Bestätigung mit Rücksprung und die Ablehnung ungeeigneter Vorschauen. Chromium prüfte Tastaturnavigation, Suche und Filter-Reset sowie das Layout ohne horizontalen Überlauf bei 1440, 390 und 320 px.
- Diese Änderung umfasst Suche, Sichtung und Auswahl. Direkte Bildänderungen, ACP-Uploads, Dateilöschung und Import verwenden weiterhin die bisherigen Abläufe. Die gemeinsame Koordination der Medienzugriffe, der vollständige Design-Durchgang und die Barrierefreiheitsprüfung der Verwaltung stehen noch aus.

### Kommentare suchen, bearbeiten und bestätigt löschen

2026-12-03 · `957781f`

- Die bisherige Route der Kommentarverwaltung öffnet eine responsive Tabler-Liste mit den neuesten Kommentaren zuerst. Häufig genutzte Filter sind direkt sichtbar. Bild-ID, Überschrift, Datumsbereich, Sortierung und Seitengröße stehen unter aufklappbaren Optionen. Die Textsuche findet wörtliche Teilstrings unabhängig von der Groß- und Kleinschreibung. Beim Blättern bleiben die Suchwerte erhalten. Das Formular erhält die vorübergehend gewählte Sprache und bei Bedarf die Sitzungskennung in der URL. Pro Seite erscheinen höchstens 100 Kommentare. Kommentare zu entfernten Bildern lassen sich weiterhin moderieren.
- Die Treffer zeigen einen Textauszug, Autor, Bild und Datum. Administratoren können einen Kommentar bearbeiten, einzeln löschen oder eine Auswahl prüfen und löschen. JavaScript ergänzt eine Auswahl aller Treffer auf der aktuellen Seite. Einzelauswahl und Bestätigung funktionieren auch bei deaktiviertem JavaScript. Die Oberfläche unterstützt das helle und dunkle Design sowie Deutsch, Englisch und Spanisch.
- Bearbeitbar bleiben Autorname, Überschrift, Inhalt, IP-Freitextfeld und Datum. Parametrisierte Abfragen erhalten die eingegebenen Satzzeichen und prüfen die gespeicherten Werte. Weicht das gespeicherte Ergebnis ab, versucht der Schreibweg unter derselben Sperre, die vorherigen Werte wiederherzustellen und zu prüfen. Änderungen verlangen POST, einen CSRF-Nachweis und eine auf die konkreten Zeilen und die jeweilige Aktion bezogene Revision. Bei geänderten oder fehlenden Kommentaren ist vor der Ausführung eine erneute Prüfung nötig.
- Die Löschfunktion prüft jede entfernte Zeile und aktualisiert unter Tabellensperre die Zähler betroffener vorhandener Bilder und registrierter Konten. Benutzerzähler werden aktualisiert, wenn die Benutzerzuordnung das Zählerfeld definiert. Schlägt ein Schreibzugriff fehl, versucht sie, die vorherigen Kommentare und Zähler wiederherzustellen. Ein unklarer Ausgang wird gesondert angezeigt. Das Datenbankkonto braucht `LOCK TABLES`. Die gemeinsame Zählerfunktion zählt und schreibt jeden Wert in einer einzigen Datenbankabfrage. Dadurch kann eine parallele Galerieanfrage keinen vor dem Löschen gelesenen Zähler zurückschreiben.
- Isolierte HTTP-Abläufe bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0, einschließlich eines schreibgeschützten Webverzeichnisses unter PHP 8.5.13. Die Tests prüften geschützte Navigation und Schreibzugriffe, wörtliche Suche und Seitennavigation, Eingabeprüfung, eine durch einen Datenbank-Trigger veränderte Bearbeitung, veraltete Formulare, Zähler und Wiederherstellung nach erzwungenen Fehlern beim Löschen und bei Bild- oder Benutzerzählern. Chromium prüfte Direktzugriff, Tastatur-Sprunglink, Suche und Filter-Reset ohne horizontalen Überlauf bei 1440, 390 und 320 px. Externe Benutzerzuordnung, abrupte Unterbrechungen und ein gleichzeitiger Galerie-Schreibzugriff auf die Zähler wurden dabei nicht geprüft.

### Kategoriehierarchie und abgesichertes Löschen

2026-12-03 · `0a129bc`

- Eine responsive, aufklappbare Hierarchie ersetzt die Kategorietabelle. Alle Zweige lassen sich gemeinsam öffnen oder schließen. Direkt am Eintrag können Administratoren Unterkategorien anlegen, die Galerie öffnen und die Kategorie bearbeiten oder löschen. Bei einer leeren Liste führt eine Schaltfläche zum Anlegen der ersten Kategorie. Deutsch, Englisch und Spanisch verwenden dieselben Bedienelemente.
- Die Formulare gruppieren Name, übergeordnete Kategorie, Position, Beschreibung und neun Kategorieberechtigungen. Unterkategorien können mit den neun Berechtigungswerten der übergeordneten Kategorie beginnen. Gruppenzuweisungen lassen sich separat einrichten. Beim Verschieben bleiben Gruppenzuweisungen erhalten. Die Kategorie selbst und ihre untergeordneten Kategorien stehen bei der Wahl der übergeordneten Kategorie nicht zur Auswahl. Die Reihenfolge auf derselben Ebene lässt sich schrittweise oder durch eine Positionswahl im Formular ändern. Im Bearbeitungsformular bleibt der Aufrufzähler änderbar. Apostrophe, Anführungszeichen und Backslashes bleiben in Kategorienamen auch im öffentlichen Seitentitel erhalten. Die Unicode-Unterstützung richtet sich nach dem Zeichensatz der Datenbank. Geänderte Beschreibungen erlauben ausgewählte Formatierungen und Links. Ohne die PHP-Erweiterung DOM werden neu gespeicherte Beschreibungen als Klartext angezeigt.
- Änderungen erfordern POST und einen geprüften Sitzungsnachweis. Beim Anlegen werden Ordner für Medien und Vorschaubilder erstellt. Schlägt das fehl, versucht der Ablauf, den angelegten Datenbankeintrag zurückzunehmen. Die Löschbestätigung nennt die Zahl der untergeordneten Kategorien, veröffentlichten Bilder und ausstehenden Uploads. Ausstehende Uploads sowie nicht registrierte Dateien oder unsichere Dateieinträge blockieren das Löschen. Ändern sich Datensätze oder Dateiinhalte im betroffenen Zweig, ist eine neue Bestätigung nötig.
- Bestätigtes Löschen räumt den ausgewählten Zweig samt Bildern, Kommentaren, Postkarten, Kategorie-Gruppenzuweisungen und Suchindexeinträgen auf. Zugehörige lokale Dateien werden in beiden Medienverzeichnissen zwischengelagert und vor dem Löschen der Datensätze erneut geprüft. Bei MyISAM-Schreibfehlern versucht der Ablauf, Datensätze und Medien wiederherzustellen. Dazu gehören auch identische doppelte Berechtigungszeilen. Das Datenbankkonto braucht `LOCK TABLES`. Bei einer Unterbrechung oder einem unklaren Ergebnis sind zusammengehörige Datenbank- und Mediensicherungen erforderlich. Die lokale Apache-Konfiguration sperrt den HTTP-Zugriff auf zwischengelagerte Dateien. Andere Installationen brauchen für `.fourcms-category-*` unter beiden Medienverzeichnissen einen gleichwertigen Schutz.
- Kategorieschreibzugriffe, Bildfreischaltung und neue Galerie-Uploads verwenden dieselbe Datenbanksperre. Der Galerie-Upload prüft die aktuelle Zielkategorie und ihre Rechte nach Erwerb der Sperre erneut. Neue Kommentare und Postkarten werden nur für noch vorhandene Bilder eingetragen. Die direkte Bildverwaltung und der Import im alten ACP müssen noch an die gemeinsame Sperre angebunden werden. Bis dahin während einer Kategorienlöschung keine direkten ACP-Bildänderungen oder Importe ausführen. Der gemeinsame Design-Durchgang und die vollständige Barrierefreiheitsprüfung stehen ebenfalls noch aus.
- Isolierte HTTP-Tests bestanden unter PHP 8.4.28, 8.5.13 und 8.6.0 mit schreibbaren Medien. Sie prüften Hierarchie, Medienordner, Berechtigungen, Sortierung, einen parallelen Galerie-Upload beim Löschen, Galerie-Kommentare und Postkarten, POST und CSRF, veraltete Bestätigungen, Zugriff auf Zwischenverzeichnisse und Wiederherstellung nach erzwungenen MyISAM-Schreibfehlern. Ein schreibgeschützter Test unter PHP 8.5.13 bestätigte, dass das Anlegen ohne beschreibbare Medienordner den bisherigen Katalog bewahrt. Chromium prüfte Tastaturnavigation, helles und dunkles Design sowie das Layout bei 1440, 390 und 320 px.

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
