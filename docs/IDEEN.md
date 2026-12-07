# Ideen für 4cms

## Deine neuen Ideen

Schreib hier jederzeit frei weiter. Ein Stichpunkt genügt. Du kannst einen Eintrag direkt unter dieser Zeile ergänzen.

- Snackbar wie woltlab das macht
- Lazyload
- Masonry-Layout
- Verschiedene Slidermöglichkeiten anbieten wie unter anderem: von https://aniworld.to/, https://www.viecode.com/, https://gload.to/, und auch via acp konfigurierbar wie in einer idee schon beschrieben hier in der liste. So kann der admin auswählen wo eine slideshow angezeigt wird, welche variante angezeigt wird und kann diese mit sinnvollen konfigurationen anpassen
- https://www.elastic.co/elasticsearch selbst hosten(webspace geht das) wenn ja, dann https://www.elastic.co/elasticsearch auch umsetzen aber als Plugin
- Medien also bilder Copywight/Wasserzeichen System einsetzen
- Das https://github.com/Intervention/image komplett integrieren das man es vollständig für Bilder auch einsetzen kann, sehr wichtig!
- Javascript in Typescript portieren
- IPTC + EXIT System wie woltlab das handhabt
- Gutes Log/Debug System auch wie bei woltlab 
- Zeitzonen und sowas alles erneuern auch bei woltlab abschauen
- Keywords als einzeln entfernbare Chips eingeben. Enter oder Komma schließt ein Stichwort ab. Leerzeichen als alternativen Trenner prüfen, dabei mehrteilige Stichwörter wie „Blaue Stunde“ erhalten. Beim Speichern weiterhin die bestehende kommaseparierte Form verwenden.
- SEO URls als das System von woltlab übernehmen also Linkumschreibung etc
- Font https://vercel.com/font, https://fonts.google.com/specimen/Geist nutzen, aber local wegen datenschutz etc
- Komplett auf modernes mysql umstellen so wie wolrlab das auch macht, damit wir moderner werden
- Badword system wie bei woltlab/crizztube
- Boxen an den passenden Stellen der gesamten Galerie einsetzen: Spotlight/Slideshow mit ihren Einstellungen, angemeldete Benutzer und Online-Liste; Footer-Inhalte prüfen. Navigation und Footer nach WoltLab Core 6.3 neu ordnen.

- Datumsauswahl nach dem Vorbild von WoltLab prüfen. Kalender und direkte Eingabe per Tastatur im jeweiligen Ablauf, etwa bei Filtern und Datumsfeldern, gemeinsam betrachten.

- Wartung und geplante Aufgaben im ACP. Eine Wartungsseite listet Aufträge wie „Suchindex neu aufbauen“, „Zähler aktualisieren“ (Kommentare, Bewertungen, Downloads soweit aus Tabellen ableitbar), „Cache leeren“ und später „Vorschauen neu erzeugen“ mit Zustand, letzter und nächster Ausführung, Dauer und Ergebnis. „Jetzt ausführen“ startet sofort; ein token-geschützter Aufruf erlaubt System-Cron oder CLI, ohne Dauerprozess. Eine Sperre verhindert Doppelläufe, Ergebnisse stehen im Protokoll. WoltLab dient als Vorbild für Liste, Intervalle und „Anzeigen aktualisieren“. Gehört zu I-12, I-02, I-24 und I-67.

Bei der nächsten gemeinsamen Durchsicht lese ich diesen Abschnitt zuerst. Ich ordne neue Einträge ein, vergebe ihre Kennungen und berücksichtige sie beim Sortieren der übrigen Liste. Wenn ähnliche Ideen zusammengehören, vermerke ich den Zusammenhang. Die Sortierung erfolgt bei der Bearbeitung im Projekt.

## Sortierte Ideen

Import aus `4cms-ideen.txt`. Die Kennungen entsprechen der Reihenfolge der Einträge in der ursprünglichen Datei. „Später“ übernimmt die zeitliche Einordnung aus der Quelle. Die übrigen Gruppen sind ein Vorschlag für die Besprechung.

### Nahe an der laufenden Modernisierung · offene Besprechung

- **I-83** · **Einheitliche ACP-Oberfläche mit wiederkehrenden Listen-, Grid- und Formularmustern.** Listen, Filterleisten, Karten, Tabellen, Statusanzeigen, Aktionen, Leerzustände und Formulare sollen in allen Verwaltungsbereichen gleich aufgebaut sein und sich nur dort unterscheiden, wo die Funktion es verlangt. Tabellen für dichte Daten, Karten/Grids für visuelle Inhalte, eine gemeinsame Kopfzeile mit Anzahl und Hauptaktion, konsistente Icon-Aktionen, Schalter für Ja/Nein-Zustände und dieselbe Snackbar für Rückmeldungen. Auf schmalen Bildschirmen werden Tabellen zu lesbaren Karten. WoltLab-ACP und CrozzTube-ACP dienen als Vorbild. **Stufe 1 umgesetzt, vom Eigentümer als unzureichend bewertet (7. Dezember 2026):** gemeinsame CSS-Bausteine und Muster für Boxen, Wartung und Tags. Das ist kein Beleg für ein bereits einheitliches ACP. Nächster Fokus ist die Kategorienverwaltung: den doppelten Einstieg „Edit categories“/„Add categories“ gegenüber einer einzigen Verwaltung „Categories“ mit primärer Add-Aktion vereinfachen, Baum, Zeilenaktionen und Positionsänderung nach dem WoltLab-6.3-Node-Tree-Muster ordnen; danach den gespeicherten Pfad und die Anzeige im öffentlichen Kategorieablauf kontrollieren. Weitere Listen folgen danach. Abnahme offen.
- **I-75** · **SMTP-Verbindung direkt im ACP testen.** Bei „E-Mail-Versand“ eine Testnachricht an eine eingegebene Adresse senden und das Ergebnis mit klarer Fehlermeldung anzeigen, ohne die Einstellungen vorher speichern zu müssen. WoltLab- und CrozzTube-ACP als Referenz für Felder, Testaktion und Rückmeldung prüfen; Zugangsdaten dürfen nicht im Protokoll erscheinen.
- **I-76** · **Kategorie-Einstellungen bei den Kategorien einordnen.** Die Seite „Kategorie-Einstellungen“ wirkt im allgemeinen Einstellungsbereich fehl am Platz. Prüfen, ob sie in die Kategorienverwaltung wandert oder als eigener Unterpunkt dort erscheint, damit Erwartung und Ablage zusammenpassen. Bestehende Links und Tests mitziehen.
- **I-77** · **„Alle aktualisieren“ in der Wartung wie WoltLab umsetzen.** Der heutige Knopf führt nur fällige Aufträge aus. WoltLab „Anzeigen aktualisieren“ bietet einen Lauf über alle Aktionen in fester Reihenfolge, Fortschritt je Eintrag, Ergebnis und eine Warnung zum Wartungsmodus. Reihenfolge, Sperren, Abbrüche und Rückmeldung für 4cms festlegen; gehört zu I-12.
- **I-78** · **Template-Bearbeitung komfortabler machen.** Dateiliste, Suche, Editor, Änderungsvergleich, Speichern und Zurücksetzen nach WoltLab-Vorbild prüfen. Gehört zu I-13 und zur einheitlichen ACP-Oberfläche (I-83).
- **I-79** · **Backup-System als vollwertiges Werkzeug.** Falls 4cms Backups anbietet, müssen Umfang, Zeitplan, Prüfsumme, Wiederherstellung, Aufbewahrung, Download und klare Fehlerfälle stimmen. WoltLab und CrozzTube als Referenz prüfen; keine halbe Lösung. Gehört zu I-02 und I-12.
- **I-80** · **Nutzen von „Statistiken zurücksetzen“ prüfen.** Heute wirkt die Funktion wie ein Überbleibsel. Entscheiden, ob sie für 4cms noch gebraucht wird, wer sie wann nutzt und ob sie durch eine gezieltere Reparatur oder einen klaren Neustart ersetzt wird. Gehört zu I-24.
- **I-81** · **PHP-Umgebung zur Systemprüfung ausbauen.** Die PHP-Seite zeigt bereits Laufzeit und Erweiterungen. Wie WoltLab zusätzlich wichtige Werte, Grenzen, fehlende Voraussetzungen, Schreibrechte und Empfehlungen prüfen und verständlich darstellen. Gehört zu I-67.
- **I-82** · **Vorhandene Plugin-Liste vom künftigen Plugin-System trennen.** Die unter „PHP“ gelisteten Plugins passen noch nicht zur geplanten Verwaltung. Prüfen, welche Einträge echte Erweiterungen sind, welche nur Diagnose bleiben und wo sie künftig erscheinen. Gehört zu I-60 und I-05.
- **I-71** · **Kompakte Statusdarstellung statt langer Beschriftungen.** Optionen wie „öffentlich anzeigen“/„nur Administration“ oder Bildstände wie aktiv, inaktiv und zur Freigabe beanspruchen viel Platz. Vorschlag: Icons oder Segmente mit Badge und zugänglichem Namen prüfen, in ACP-Formularen und Galerie-Filtern; immer mit Textalternative, Tastatur- und Touchbedienung. Besprechung offen.
- **I-68** · **Gemeinsame Snackbar für ACP und Galerie.** Umgesetzt als eigenes Asset (`templates/fourcms-snackbar.js`/`.css`), geladen von Galerie-Kopf und jeder ACP-Seite. Meldungen: Schließen, Pause bei Hover/Fokus, Escape, reduzierte Bewegung. Umgestellt sind Stichwort-Chips, Feed-Adresse kopieren, Galerie-Link kopieren und Suchindex-Abschluss. Getestet in Chromium und Firefox bei 320/918/1440 Pixeln in Deutsch, Englisch und Spanisch. Inzwischen nutzen auch Boxenverwaltung und Einstellungen die gemeinsame Snackbar statt eigener Erfolgsmeldungen. Abnahme durch den Eigentümer offen. Commits `94d493a`, `abbe31a`, `062036a`.
- **I-69** · **Lazyload für Galerie-Medien.** Vorschaubilder laden erst im Sichtbereich: die ersten vier eifrig (erstes mit hoher Priorität), danach `loading="lazy"` und asynchrones Dekodieren, Breite/Höhe bleiben für reservierten Platz. Zentral im Vorschaubild-Helfer, daher Alben, Suche, Lightbox, Startseite und Kategorien gleich. Getestet in der Demo (Netzwerk vor/nach Scrollen) und mit beiden Browsern. Abnahme offen. Commit `99ca67a`.
- **I-70** · **Stichwörter als einzeln entfernbare Chips.** Jeder Chip hat ein sichtbares ×, Bearbeiten bleibt sichtbar und markiert, Doppelte und Entferntes meldet die Snackbar, Leerzeichen bleibt im Begriff. Umgesetzt in ACP-Editor, Stapel, Freischaltung, Galerie-Upload und eigenen Medien. Vom Eigentümer am 4. Dezember bestätigt; Wortvorschläge getestet, `LIMIT 5`-Verdrängung offen (siehe I-18). Commits `062036a`, `8f8bf31`, `cf01fbe`.
- **I-56** · **Automatische Breadcrumbs.** Galerie und ACP bauen den Navigationspfad aus Seite und erreichbarer Hierarchie auf. Oberalben sind direkt verlinkt, die aktuelle Seite ist erkennbar, und der Trenner gehört ins Design. Auf schmalen Bildschirmen soll auch ein tiefer Pfad mit langen Namen bedienbar bleiben. Prüfen, wie die bisherigen Einstellungen umgestellt werden und wie Suche, Rangliste und Lightbox ihren jeweiligen Rückweg behalten.
- **I-73** · **Veraltete Kompressions- und Legacy-Einstellungen entfernen.** Die Einstellungsgruppe „Kompression“ (GZip/Zlib) wirkt überholt; prüfen, welche Kompression heute tatsächlich gebraucht wird, ob der Webserver sie übernimmt und welche Felder samt Übersetzungen, Tests und Dokumentation entfallen können. Nicht löschen, bevor bestehende Installationen und Backups geprüft sind.
- **I-74** · **Bildverarbeitung automatisch erkennen statt NetPBM anbieten.** Wie WoltLab die vorhandene, empfohlene Bibliothek nutzen (GD/Imagick), NetPBM nicht mehr unterstützen und die Auswahl auf das reduzieren, was tatsächlich geprüft wird. Überschneidet sich mit I-65 (Intervention Image) und I-09; Paketierung und PHP-Erweiterungen prüfen.
- **I-72** · **Navigationsmenüs für Kopf und Fuß.** Menüs als eigene Sammlungen mit Einträgen, die auf Seiten, Kategorien oder externe Adressen zeigen; Reihenfolge, Hierarchie, Sichtbarkeit und Aktivierung. ACP-Verwaltung getrennt von Boxen und Seiten. Den bestehenden Kopf mit Suche, Konto, Galerie- und Kategoriennavigation nach WoltLab Core 6.3 neu ordnen: Menüziele, Benutzerbereich und Suche klar trennen, mobil in einem einheitlichen Drawer, keine automatisch erzeugte Sprungnavigation für jede Startseitenbox. Footer-Linkzeile ist ein Menü; gesetzliche/urheberrechtliche Credits bleiben als geschützter Systemteil erhalten. WoltLab `MenuGridView`, `MenuItem` und 6.3 Header/Footer-Layouts dienen als Referenz. Noch nicht umgesetzt.
- **I-84** · **WoltLab-6.3-Header/Footer-Layouts als Gestaltungsreferenz.** WoltLab bietet getrennte Header-Layouts (Logo oben/unten/in der Leiste) und einen kompakten Footer, in dem Footer-Boxen mit dem Inhalt verbunden sind und Credits/Bedienelemente in einer festen unteren Zeile bleiben. Für 4cms eigene Layoutentscheidung für Desktop/Mobil prüfen; keinen fremden Code oder Stil übernehmen. Gehört zu I-72 und I-83.
- **I-85** · **Box-Positionen und Seitentargeting außerhalb der Startseite.** Online-Benutzer und „Angemeldet als“ sind bei WoltLab echte Box-Controller; Online-Benutzer unterstützt unter anderem Footer- und Seitenleistenpositionen. Für 4cms geeignete Slots/Seiten, Rechte, leere Inhalte und Reihenfolge festlegen. Boxen bleiben Inhaltsmodule; Menüziele und Header-Skelett sind keine gewöhnlichen Boxen. Pflicht-Copyright darf, falls als Systembox/-komponente ausgeführt, nicht normal löschbar sein. Gehört zu I-33/I-72.
- **I-57** · **Vorschaunavigation und Aktionen auf der Mediendetailseite.** Wenn ein vorheriges und ein nächstes Medium angezeigt werden, sollen die beiden Vorschauen einen dezenten Trenner bekommen. Je nach Medium und Rolle prüfen, welche Aktionen direkt auf der Vorschau Platz haben. Maus, Tastatur und Touch berücksichtigen. Texte und Zahlen in Klammern prüfen und je Aktion zwischen Icon, Beschriftung und einem Badge für den Status entscheiden. Der Trenner, das Kommentar-Badge und die Anordnung der Bearbeitungsaktionen sind auf der Mediendetailseite lokal umgesetzt. Die Kriterien anschließend auf verwandte Ansichten anwenden.
- **I-58** · **Zufallsbild kompakter darstellen.** Titel und Status stehen in der Demo auf einer Textfläche im Motiv. Die Darstellung ist für eigenständige Zufallskarten und die schmale Startseite umgesetzt.
- **I-61** · **Bewertungen auf Vorschauen sichtbar machen.** In der Galerie ist der Durchschnitt auf bewerteten Thumbnails und in der Zufallsvorschau umgesetzt. Die Detailseite zeigt auch die Stimmenzahl. Die Bewertung in Verwaltungslisten und Statistiken getrennt prüfen.
- **I-22** · **Kategorie-Sortierung im ACP.** Drag-and-drop ist im lokalen Stand vorhanden und öffnet eine Positionsbestätigung. Eine direktere Speicherung per Ajax oder ähnlichem sowie weitere manuell sortierbare Listen bleiben Gesprächspunkte.
  **Fehler gemeldet (7. Dezember 2026):** Beim Ziehen einer Kategorie werden häufig alle Hauptkategorien bewegt, statt nur der gewählten Kategorie samt ihren Unterkategorien. Die kleinere, gezielte Verschiebung über den zusätzlichen Button war nicht erkennbar genug. **Korrektur (7. Dezember 2026):** Die frühere Umsetzung behauptete, am Griff zu ziehen, machte aber die ganze Zeile zur Ziehquelle; dadurch konnten Link/Text oder eine unklare Zeilenfläche den Vorgang starten. Auf `1fa8f31` war nur noch der sichtbare Griff ziehbar; der Kategorie-Name blieb auswählbar und der Griff war zugänglich als „Ziehen oder Ziel wählen“ benannt. **Angenommene Folge, 7. Dezember 2026:** Direkte Zeilenaktionen „Nach oben/unten“ sind entfernt; Sortieren am Griff und der explizite Ziel-Dialog bleiben und schreiben erst nach Speichern. Der Sortier-Endpunkt bleibt kompatibel. `dev/tests/category-handle-browser.cjs`, Chromium/Firefox 320/1440 und Kategorie-Fixtures auf PHP 8.4/8.5/8.6 prüfen Zeilen-/Link-Drag, Griff, Vorschau, Abbruch und unveränderte Reihenfolge. **Noch offen:** WoltLabs Core 6.3 hat einen eigenen Griff und eine gemeinsame Aktion „Sortierung speichern“; die Live-QA-Liste mit einem Eintrag kann gespeichertes Umsortieren nicht belegen. Die lokalen Aktionsprüfungen sind bestanden; das gerenderte Gesamtergebnis wartet auf Eigentümerabnahme. Seitentitel und doppelter ACP-Eintrag „Add categories“ sowie die größere Box-/Menü-/Seiten-/Kopf-/Fußarchitektur bleiben offen. [Nachweis](../.local/evidence/category-move-handle-live.log) · [Aktuelle Browserprüfungen](../.local/evidence/category-handle-final-chromium.log) · [Vorheriger Zieh-Test](../.local/evidence/category-drag-hardening.log)
- **I-18** · **Erweiterte Suche.** Die Galeriesuche ist bereits überarbeitet. Offen sind zusätzliche Filter, flexiblere Suche und Performance. **Wortvorschläge umgesetzt und getestet:** Das Stichwortfeld schlägt Wörter aus Titel, Kategorie, Beschreibung und vorhandenen Tags vor (Wortgrenzen, Stoppwörter, CJK). Die Verdrängung ist ohne Schema gelöst: zwei Gruppen (Namensanfang/Innentreffer) mit Sichtbarkeit, Ausschlüssen und Sortierung vor dem Gruppenlimit, höchstens fünf sichtbar. **Vom Eigentümer bestätigt (7. Dezember 2026):** bei dieser Lösung bleiben; die Worttabelle erst einführen, wenn eine Messung mehr als etwa 200 gleich beginnende Tags zeigt oder wenn Suchranking/Rechtschreibnähe (I-63) dazukommt – der Zusatznutzen ist heute nicht sichtbar, die Pflege- und Schemakosten wären sofort da. Getestet mit 41 Präfixen plus Innentreffer und 205 verborgenen Kandidaten auf PHP 8.4/8.5/8.6 sowie in beiden Browsern. Commits `8f8bf31`, `cf01fbe` und die Gruppenlösung dieser Stufe; Nachweis in `keyword-chips-feedback-verification.log`. Abnahme offen.
- **I-24** · **Statistik umfassend überarbeiten.** CrozzTube-ACP und WoltLab-ACP als Referenzen für Datenauswahl und Darstellung. Vorab festlegen, welche Entscheidungen die Kennzahlen unterstützen sollen.
- **I-01** · **Rechtsklick-Sperren vollständig entfernen.** Zuerst prüfen, auf welchen Ansichten solche Sperren noch vorhanden sind.
- **I-16** · **RSS modernisieren.** Umgesetzt, getestet und gemeinsam abgenommen: stabile Kanaldaten (Datum des neuesten Eintrags, Sprache, Selbstverweis), kontextbezogene Beschriftung und Kopieraktion. Commits `96ec4e5`, `41680cc`; Nachweise `rss-feed-integrity-verification.log`, `rss-feed-acceptance-run1.log`.
- **I-23** · **ZIP-Download diskutieren.** Einzelne ZIP-Downloads infrage stellen und den Sammeldownload aus der Lightbox oder künftigen Favoriten berücksichtigen. Eine Entfernung bleibt eine ausdrückliche Entscheidung.

### Betrieb, Installation und Updates · Konzept klären

- **I-02** · **Cache überarbeiten.** OPcache und WoltLab als Anstoß. PHP-Bytecode und Anwendungsdaten getrennt prüfen, bevor über eine Umstellung entschieden wird.
- **I-04** · **Webserver-Kompatibilität ausbauen.** Apache, nginx, lighttpd und Microsoft IIS als genannte Kandidaten. Unterstützung jeweils anhand realer Installation und Tests entscheiden.
- **I-07** · **MySQL und MariaDB mit InnoDB.** Unterstützte Konfigurationen, Neuinstallation und Betriebsverhalten festlegen.
- **I-08** · **HTTPS und Proxy.** Ausgehende HTTPS-Verbindungen und Unterstützung von Proxy-Servern bei den Systemvoraussetzungen berücksichtigen. Abhängigkeit einzelner Funktionen klären.
- **I-06** · **Version und Updates.** Abgleich über GitHub und automatischer Update-Ablauf mit Prüfung und Rollback.
- **I-12** · **Geplante Aufgaben.** Cronjob-System nach WoltLab-Inspiration für bisher manuelle Arbeiten. Der Suchindex ist ein erster Kandidat für einen Hintergrundlauf nach Änderungen an der Indexlogik oder bei festgestellten Abweichungen. Die laufende Indexpflege bei Änderungen bleibt bestehen. Ein manueller Reparaturstart bleibt verfügbar. Die vorhandene Snackbar bleibt als Rückmeldung für manuell gestartete Läufe erhalten. **Umgesetzt (Stufe 1):** ACP „Wartung“ mit Gruppen („Anzeigen aktualisieren“, „Suchindex“, „System“), „Alle fälligen ausführen“, fortsetzbarem Suchindex-Auftrag, Kommentarzählern und Cache-Leeren; token-geschützter `cron.php`-Aufruf oder CLI, Datenbanksperre, Ergebnis mit Dauer. Getestet auf PHP 8.4.28/8.5.13/8.6.0 und in Chromium/Firefox (320/1440, System/Hell/Dunkel, Tastatur). Abnahme offen. Commits `245fe72`, `62c0cee`, `02afde2`.
- **I-09** · **Bildverarbeitung und WebP.** Lokal umgesetzt für Startseitenraster, Alben und Suche mit GD-WebP, Rückfall auf die vorhandene Vorschau und bytegleichen Originalen. ACP und Galerie nutzen dieselbe automatische Vorschauerzeugung. WebP als Uploadformat, größere Anzeigeversionen und alternative Encoder bleiben einzeln zu prüfen. [WoltLab-Dokumentation 6.3](https://github.com/WoltLab/docs.woltlab.com/tree/6.3)

### Schutz, Einwilligung und Erweiterbarkeit · Konzept klären

- **I-03** · **CAPTCHA modernisieren.** Bestehendes Verfahren und Fragen, reCAPTCHA, hCaptcha, kostenlos nutzbare Alternativen und Cloudflare Turnstile prüfen. Genannte selbst gehostete Kandidaten sind [mosparo](https://github.com/mosparo/mosparo), [Cap](https://github.com/tiagozip/cap) und [ALTCHA](https://github.com/altcha-org/altcha).
- **I-10** · **Consent-Manager im ACP.** Anbieter über den Plugin-Bereich konfigurierbar machen und den aktivierten Anbieter laden. Ein ähnliches Modell für CAPTCHA prüfen. Genannte Kandidaten sind [CookieConsent](https://github.com/orestbida/cookieconsent), [tarteaucitron.js](https://github.com/AmauriC/tarteaucitron.js), [c15t](https://github.com/c15t/c15t) und [Klaro](https://github.com/kiprotect/klaro).
- **I-11** · **Gestaltung von CAPTCHA und Consent.** Anbieter-Elemente sollen dem aktiven Stil folgen oder sich daran anpassen lassen.
- **I-05** · **Schnittstellen für Drittentwickler.** Template- und Event-Listener sowie Erweiterungspunkte prüfen.
- **I-13** · **Templates im ACP.** Die vorhandene Template-Bearbeitung prüfen und mit dem WoltLab-Ablauf vergleichen. Offen ist, welche Erweiterung des Templatesystems sinnvoll ist.
- **I-14** · **Styleeditor.** Einen auf 4cms zugeschnittenen Editor mit WoltLab als Inspiration prüfen.

### Galerie und Community · offene Ideen

- **I-17** · **BBCode und Editor überarbeiten.** Einen zeitgemäßen Editor mit BBCode-Unterstützung prüfen. Die Wahl des Editors ist offen.
- **I-19** · **Labels.** Anwendungsfälle für ein an WoltLab angelehntes Labelsystem bestimmen.
- **I-20** · **Medien empfehlen.** Festlegen, wer Empfehlungen abgeben kann und wo sie erscheinen.
- **I-21** · **Badges.** Ein an WoltLab angelehntes System für Abzeichen prüfen.

### Entwicklung und Projektpflege

- **I-15** · **Funktionen und System modernisieren.** Übergreifende Richtung des 4cms-Ziels.
- **I-27** · **Funktionen einzeln besprechen.** Vor dem Entwurf festhalten, welches konkrete Problem die Funktion löst, wer sie wie oft braucht, was bereits automatisch läuft und wann ein manueller Eingriff nötig ist. An einem realistischen Ablauf in der Demo prüfen, ob der Vorschlag Schritte spart oder ein Problem löst, und den Nutzen, die betroffenen Abläufe sowie den kleinsten sinnvollen Umfang gemeinsam entscheiden. Ideenliste und den vollständigen Ablauf vom Einstieg bis zur Rückmeldung einbeziehen. ACP-Abläufe live mit WoltLab ACP und CrozzTube ACP vergleichen (derzeit offen: beide nur mit Anmeldung erreichbar). Für die Galerie dienen AnkerGames, PortWatch und bei Katalogansichten ergänzend der WoltLab Plugin Store als Referenz. Pro Funktion gemeinsam entscheiden, was erhalten, vereinfacht, erweitert oder entfernt werden soll. Bedienung, PHP-Logik, Browsercode, Performance und die Auswirkungen zwischen ACP und Galerie zusammen prüfen. Entscheidungen und Nachweise im Oberflächenregister und umgesetzte Änderungen im Changelog festhalten.
- **I-62** · **JavaScript schrittweise durch TypeScript ersetzen.** Pro besprochener Funktion prüfen, welche Browserlogik, Datentypen und PHP-Schnittstellen vom Refactoring profitieren. WoltLabs Quellstruktur und Build dienen als Referenz. 4cms liefert gebautes JavaScript aus. Node.js und TypeScript gehören ausschließlich zur Entwicklung. Tastatur, Touch, Formular-Fallback, Ladeumfang und Laufzeit am jeweiligen Ablauf prüfen.
- **I-25** · **Upstream und Korrekturen dokumentieren.** Die Herkunft von Änderungen festhalten, damit Übernahmen und spätere Cherry-picks nachvollziehbar sind.
- **I-26** · **Credits pflegen.** Eingesetzte Dienste, übernommene Modifikationen und Gestaltungsreferenzen mit ihrer jeweiligen Rolle aufführen.
- **I-28** · **WoltLab-Bridge.** Eine mögliche Anbindung eines WoltLab-Forums klären.

### Später · Galerie und Inhaltsstruktur

- **I-32** · **Spotlight/Slideshow konsolidieren.** Die große Startseiten-Spotlight-Slideshow und die separate Box „Slider (neueste Bilder)“ wirken wie zwei konkurrierende Slider. Den Spotlight-Controller mit den dazugehörigen Einstellungen im Box-Editor prüfen, sodass Inhaltstyp, Auswahl, Navigation, Autoplay/Stoppen und Position an einem Ort zusammengehören. WoltLab-Box-Controller und I-33/I-59 sind die Referenz; zunächst keine zweite Slider-Variante hinzufügen.
- **I-33** · **Ein an WoltLab angelehntes Boxensystem über passende Seitentypen und Positionen.** Die bisherige Stufe ist nur eine Startseitenverwaltung und wurde vom Eigentümer als nicht ausreichend benutzerfreundlich bewertet. WoltLab 6.3 unterscheidet generische Inhaltsboxen, Menü-Datensätze und Seiten; Boxen besitzen Controller, Positionen, Bedingungen/Seitenauswahl und Reihenfolge. Als Kandidaten für 4cms wurden Spotlight, angemeldetes Benutzerkonto, Online-Liste, Kategorien und passende Footer-Widgets genannt. Nicht jede Zeile oder Navigation ist automatisch eine Box: Header/Footer-Layouts und Menüs bleiben eigene Systeme; Pflicht-Copyright kann als geschützte Systembox/-komponente modelliert werden, darf aber nicht normal löschbar sein. Noch offen: gemeinsame Positions-/Seitentargeting-Architektur und welche Widgets wo sinnvoll sind.
- **I-59** · **Startseite im ACP-Bereich „Optik“ konfigurieren.** Administratoren sollen Slider und Boxen ein- und ausblenden, platzieren und sortieren können. Als Inhalte kommen etwa Top-Bilder, neue Bilder und Medien aus ausgewählten Kategorien infrage. Sichtbare Abschnitte sollen klare Trenner bekommen, die bei ausgeblendeten oder leeren Boxen automatisch entfallen. Zusammen mit I-32 und I-33 ausarbeiten. **Stufe 1 umgesetzt und getestet (7. Dezember 2026):** Einstellungen → Optik blendet Slider, Top-Bilder, neue Bilder und Kategorien ein/aus und sortiert sie über Positionen 1–5 (0 = aus); verborgene und leere Abschnitte entfallen mit ihrem Sprungziel. **Paginierung umgezogen (7. Dezember 2026):** `paging_range` liegt jetzt bei „Optik“, die separate Sektion „Seitennavigation“ entfällt; alte Links leiten um. **I-33 Stufe 1 umgesetzt und getestet (7. Dezember 2026), vom Eigentümer als UX unzureichend bewertet:** eigene ACP-Seite „Boxen“ mit Liste, Anlegen/Bearbeiten, direktem Statusschalter, Löschen, Position und Reihenfolge; feste Controller. Die bisherige Galerie hat separate Spotlight- und Box-Slider, statische Benutzer-/Online-Abschnitte und einen generierten Box-Sprungstreifen. Diese Struktur wird nicht als abgenommen behandelt. Nächste Stufe erst nach Kategorien: gemeinsames Modell für Spotlight, Konto, Online-Benutzer und Footer-Widgets nach I-32/I-85; Menü/Header/Footer getrennt nach I-72/I-84; Seiten bleiben I-53. Seitentargeting, Rechte, Leerzustände und Pflicht-Copyright vor Implementierung entscheiden.
- **I-34** · Artikelsystem oder Blog nach WoltLab-Inspiration.
- **I-35** · Favoriten so erweitern, dass sie auch als flexible Playlisten nutzbar sind.
- **I-47** · Bewertungssystem grundlegend überarbeiten.
- **I-48** · Seitennavigation nach WoltLab-Inspiration überarbeiten.
- **I-49** · Kommentare einschließlich Editor überarbeiten.
- **I-50** · Zitatfunktion ähnlich der in WoltLab.
- **I-51** · Spoilerfunktion ähnlich der in WoltLab.
- **I-53** · **Seiten-System** ähnlich dem in WoltLab: statische Inhalte wie Impressum und Datenschutz mit Slug, Titel, Inhalt, Aktivierung und ACP-Editor; Menüeinträge verlinken Seiten. Klar getrennt von Boxen (Inhaltsbausteine) und Menüs (Linksammlungen). Noch nicht umgesetzt.

**Upload-Pipeline.** Bei der späteren Überarbeitung den vollständigen Medien-Upload in WoltLab live prüfen. Dateiauswahl, Einzel- und Stapelverarbeitung, Fortschritt, Fehlermeldungen, Wiederaufnahme und Weiterarbeit mit den hochgeladenen Medien mit den Abläufen in Galerie und ACP von 4cms abgleichen.

- **I-64** · **Bildnachweis und Wasserzeichen.** Sichtbaren Bildnachweis und eingebrannte Wasserzeichen separat prüfen. Entscheiden, welche Vorschauen und Downloads betroffen sind, wie vorhandene Dateien behandelt werden und wie das Original erhalten bleibt.
- **I-65** · **Intervention Image für die Bildverarbeitung prüfen.** Thumbnail-Erzeugung, Verkleinern, Upload, Formatkonvertierung und Wasserzeichen gegen die vorhandenen Verarbeitungspfade abgleichen. Relevante PHP-Laufzeiten, Bildtreiber, Paketierung und Ressourcenbedarf anhand realer Dateien prüfen. Gehört fachlich zu I-09. Quelle aus dem Ideeneingang: [Intervention Image](https://github.com/Intervention/image).
- **I-66** · **IPTC und EXIF auf der Bilddetailseite.** Bestätigter IPTC-Bildnachweis und aufklappbare EXIF-Daten sind lokal umgesetzt und in der Demo geprüft. Originale bleiben bytegleich.

### Später · Kommunikation und Community

- **I-29** · Ticketsystem.
- **I-30** · Shoutbox.
- **I-31** · Konversationen überarbeiten.
- **I-37** · Einladungs-Plugin prüfen.
- **I-38** · Newsletter-System prüfen.
- **I-42** · Moderatorensystem.
- **I-44** · Umfragesystem.

### Später · Betrieb und Erweiterungen

- **I-63** · **Elasticsearch als optionales Such-Plugin prüfen.** Hosting, Betrieb und einen konkreten Zusatznutzen gegenüber der Galeriesuche klären. Der Eintrag ist ein Erweiterungsvorschlag zu I-18 und I-60.
- **I-67** · **Protokolle und Debugging.** Vorhandene Fehlerdiagnose und Protokolle prüfen und mit WoltLab vergleichen. Klären, welche Informationen die Administration benötigt und wie sensible Daten geschützt bleiben.
- **I-60** · **Plugin-System mit eigener Verwaltung im ACP.** Plugins installieren, konfigurieren, aktivieren, vorübergehend deaktivieren, aktualisieren und deinstallieren können. Prüfen, wann Einstellungen und Plugin-Daten erhalten bleiben und wie ein fehlgeschlagenes Update zurückgenommen werden kann. Für Entwickler sind ein verständliches Paketformat, eine dokumentierte Schnittstelle und Beispiele wichtig. Template- und Event-Listener aus I-05 gehören dazu. Die Template-Bearbeitung aus I-13 bleibt ein eigener Ablauf. WordPress und das WoltLab-ACP dienen als Referenzen für Entwickler-Einstieg und Verwaltung.
- **I-36** · Quiz-Plugin prüfen.
- **I-39** · Adventskalender-Plugin prüfen.
- **I-40** · Progressive Web App prüfen.
- **I-41** · Dialog beim Öffnen externer Links mit Weiterleitung.
- **I-43** · Werbesystem ähnlich dem in WoltLab.
- **I-45** · Bereich für Impressum und Datenschutz ähnlich dem in WoltLab.
- **I-46** · Partnerlinks und „Link us“-Bereich.
- **I-52** · Feiertagslogo nach Zeitplan als Plugin.
- **I-54** · Ostereiersuche als Plugin.

### Später · bestehende Entscheidung klären

- **I-55** · **Migration von bestehenden 4images-Installationen.** Die Ideenliste nennt eine umfassende Migration. Die bisherige Entscheidung sieht ein Community-Upgrade mit 4images 1.11 als Voraussetzung und frischem Start vor. Gemeinsam klären, ob sich die Entscheidung ändern soll und welche Daten eine mögliche Migration umfassen würde.

## Entscheidungen und Gesprächsvorschläge

- **Lokal umgesetzt und in der Demo geprüft · Tag-Synonyme.** Suche und Vorschläge lösen alternative Namen zum Haupttag auf. Bestehende Zuordnungen werden erst nach Vorschau und Bestätigung zusammengeführt. [Prüfung](PROJECT-STATUS.de.md#tag-synonyme-und-zusammenführung)
- **Eigentümerentscheidung angenommen · Kategorien-ACP und Galerieansicht (I-22/I-32/I-33/I-72/I-85), 7. Dezember 2026.** Aggregierte Medienzahlen bleiben; nur Karten mit sichtbaren Unteralben beschriften sie ausdrücklich als Gesamtzahl einschließlich Unteralben. Bei bereits sichtbaren Unteralben ersetzt ein neutraler Direktbild-Leerhinweis die Anweisung, eines davon zu öffnen; ein leeres Blatt behält seinen Leerzustand. Albumfremde Zufallsbilder werden nicht automatisch in Albuminhalte gesetzt, sondern für eine spätere gezielte Box vorgesehen. Ein globales Kategorienmenü plus kontextuelle Unteralbenkarten; Startseitenwähler und Footer-Kategorienverzeichnis entfallen, der vollständige Pfad bleibt im Suchfeld sowie passenden Werkzeugabläufen. Abschnittssprünge nur bei langen Ansichten. Im ACP bleiben Ziehgriff und genauer Verschiebedialog; direkte Zeilenaktionen „Nach oben/unten“ entfallen, der Endpunkt bleibt kompatibel. Das angenommene Paket ist lokal umgesetzt und technisch geprüft; die Demo-Zähler sind zurückgesetzt, die sichtbare Abnahme ist offen. Der breitere Navigationsbrowserlauf scheitert vor den Kategorieprüfungen an der Homepage-Grid-Prüfung. Seitentitel und doppelter ACP-Eintrag „Add categories“ sowie die allgemeine Menü-/Box-/Seiten-/Kopf-/Fußarchitektur (I-33/I-53/I-72/I-84/I-85) bleiben offen. [Oberflächenregister](SURFACES.de.md) · [Projektstatus](PROJECT-STATUS.de.md)
- **Abgenommen im besprochenen Umfang · Galeriesuche (I-18).** Die kompakte Schnellsuche, direkte Bildtreffer und das einzelne Entfernen von Album und Tag wurden in der Demo abgenommen.
- **Abgenommen im besprochenen Umfang · Bildbewertung (I-47, I-61).** Die Sterne, der Durchschnitt und die Stimmenzahl stehen am Bildtitel. Die Auswahl wird ausdrücklich abgesendet. Rückmeldung und Gastansicht sind in der Demo geprüft.
- **Lokal umgesetzt · Merkliste und Sammeldownload (I-23).** „Merken“, „Merkliste“, kompakte Kartenaktionen und geprüfte ZIP-Anzahl sind in der Demo sichtbar. Mehrere benannte Listen bleiben unter I-35 offen.
- **Entschieden und lokal umgesetzt · Einzel-Download (I-23).** Automatisch erzeugte Einzel-ZIPs sind entfallen. Am Bild steht der direkte Dateidownload. Für die Merkliste gibt es weiterhin den Sammeldownload als ZIP.
- **Lokal umgesetzt und geprüft · Fehlende Vorschaubilder reparieren (I-09).** Der Auto-Thumbnailer zeigt fehlende Vorschauen und Gründe fürs Überspringen. Erzeugung mit Galerie-Standards und eingeklappte Sonderoptionen sind live geprüft. [Prüfnachweise](PROJECT-STATUS.de.md#fehlende-vorschaubilder-reparieren)
- **In der Demo abgenommen · Auto-Image-Resizer (I-09, I-65).** Der Standardweg prüft vorhandene Vorschaubilder mit den Galerie-Vorgaben und verkleinert erst die ausgewählten Dateien. Originale haben einen eigenen Wartungseinstieg mit privater Wiederherstellungskopie. Die Prüfung eines alternativen Bildtreibers bleibt unter I-65 offen. [Prüfnachweise](PROJECT-STATUS.de.md#vorschaubilder-und-originale-getrennt-verkleinern)
- **In der Demo abgenommen · Import lokaler Serverdateien (I-09).** Der Prüfbericht zeigt den Vorschaustatus. Fehlende Vorschauen werden mit Galerie-Vorgaben erzeugt, sofern die vorausgewählte Option aktiv bleibt. Passende vorhandene Vorschauen und die Bytes der Originale bleiben erhalten. Ein bestätigter Nachweis aus eingebetteten Quellenangaben ist für den Import umgesetzt. [Prüfnachweise](PROJECT-STATUS.de.md#vorschaubilder-beim-serverimport)
- **In der Demo abgenommen · Bestätigter Bildnachweis (I-66, I-64).** Der Galerie-Upload, die ACP-Stapelanlage und der Serverimport bieten IPTC-Vorschläge je Bild. Die öffentliche Detailseite zeigt bestätigte Angaben am Bild und technische EXIF-Daten im aufklappbaren Abschnitt. Wasserzeichen bleiben ein eigener Punkt unter I-64. [Prüfnachweise](PROJECT-STATUS.de.md#bestätigte-bildnachweise)
- **In der Demo abgenommen · Bildfreigabe nach Nutzer-Uploads (I-42, Upload-Pipeline, I-66).** Die Prüfliste zeigt vor der Entscheidung, wer das Bild nach der Freigabe sehen kann und welchen Status der IPTC-Nachweis hat. Die Prüfliste zeigt den Status ohne Aktion zur Bestätigung. [Live-Prüfung](SURFACES.de.md#bildfreigabe-nach-nutzer-uploads)
- **In der Demo abgenommen · Kommentarformular in der Galerie (I-49, I-17).** Der kompakte Editor öffnet auf Klick, formatiert markierten Text direkt und bietet eine Vorschau vor dem Absenden. Zitate (I-50) und Spoiler (I-51) stehen separat zur Besprechung. [Live-Prüfung](SURFACES.de.md#kommentarformular-in-der-galerie)
- **In der Demo abgenommen · Spamprüfung beim Gastkommentar (I-03, I-11).** Lesbare Textfrage für Gäste, Vorschau ohne Antwort, neue Frage bei Ablauf oder falscher Antwort mit erhaltenem Entwurf. Die übrigen Formulare und die Anbieter-Konfiguration aus I-10 bleiben eigene Entscheidungen. [Live-Prüfung](SURFACES.de.md#spamprüfung-beim-gastkommentar)
- **Lokal umgesetzt und in der Demo geprüft · RSS-Feeds verständlich abonnieren (I-16).** Galerie, Album und Bilddetail benennen ihre jeweiligen Feeds und bieten eine Kopieraktion mit kurzer Bestätigung. Bestehende RSS-Adressen und automatische Erkennung bleiben gültig. [Live-Prüfung](SURFACES.de.md#rss-feeds-abonnieren)
- **Offene Entscheidungen · Bildverarbeitung.** WebP als Uploadformat und größere Anzeigeversionen unter I-09 besprechen. Unter I-64 bleiben Wasserzeichen zur Besprechung. I-65 bleibt für die Prüfung von Intervention Image offen.
- **Zusätzliche Ideen zur Galerie.** Lazyload gehört zur Ladeleistung der bestehenden Medienansichten. Masonry ist eine mögliche weitere Ansicht. Die vorgeschlagenen Slider-Beispiele gehören zu I-32 und I-59.
- **Separat entscheiden · Statistik.** Zuerst bestimmen, welche Aufgaben ein Dashboard beantworten soll. Erst daraus ergeben sich Kennzahlen, Zeiträume und Gruppierungen.
- **Separat entscheiden · Migration.** Der neue Vorschlag und die bisherige Neuinstallationsentscheidung stehen bei I-55. Das Dateiformat und die Kosten einer Migration hängen davon ab, welche Installationen und Daten überhaupt unterstützt werden sollen.

Hier kommen nach unseren Gesprächen die Entscheidung, der Grund und bei Bedarf der vereinbarte nächste Schritt hinzu. Eine neue Idee wird erst nach Rücksprache Teil der Umsetzung.

## Status der freien Notizen · 7. Dezember 2026

Zuordnung der freien Stichpunkte zu Kennungen, Umsetzung und Nachweisen. Doppelungen verweisen auf den bestehenden Eintrag; neue Kennungen vergibt die Sortierung.

| Notiz | Kennung | Stand | Beleg |
| --- | --- | --- | --- |
| Snackbar wie WoltLab | I-68 | umgesetzt, getestet; Abnahme offen | `94d493a`, `abbe31a`, `062036a` |
| Lazyload | I-69 | umgesetzt, getestet; Abnahme offen | `99ca67a` |
| Keywords als entfernbare Chips | I-70 | umgesetzt; am 4. Dezember bestätigt; Erweiterung getestet | `062036a`, `8f8bf31`, `cf01fbe` |
| Wortvorschläge / `LIMIT 5` | I-18 | Vorschläge umgesetzt und getestet; Worttabelle offen | `8f8bf31`, `cf01fbe` |
| Wartung und geplante Aufgaben | I-12 | Stufe 1 umgesetzt und getestet; Abnahme offen | `245fe72`, `62c0cee`, `02afde2` |
| RSS | I-16 | umgesetzt, getestet, abgenommen | `96ec4e5`, `41680cc` |
| Startseiten-Boxen | I-33 | technische Stufe 1 getestet; Eigentümer fordert UX-/Architektur-Überarbeitung, keine Abnahme | `.local/evidence/home-box-manager.log` |
| Kategorie-Drag/Drop verschiebt zu viel | I-22 | technisch behoben und geprüft; Abnahme offen | `.local/evidence/category-drag-hardening.log` |
| Kategorien-Galerie und ACP-Aktionshierarchie | I-22/I-32/I-33/I-72/I-85 | freigegebener Umfang umgesetzt und technisch geprüft auf `f4c61752c6df294559b174b2e140752e637154ea`; Eigentümerabnahme offen; allgemeine Box-/Menü-/Seitenarchitektur bleibt offen | `category-gallery-evidence-manifest.txt`, `category-gallery-browser-{chromium,firefox}.log`, `category-gallery-release-php*.log`, `category-gallery-filter-final.log`, `category-gallery-navigation-broad-final.log` |
| Kompakte Statusdarstellung | I-71 | Idee; Besprechung offen | – |
| Kompressionseinstellungen veraltet | I-73 | Idee; Prüfung und Entscheidung offen | – |
| NetPBM/ Bildverarbeitung | I-74 | Idee; Auto-Erkennung wie WoltLab prüfen | – |
| Einheitliches ACP-UI/UX | I-83 | Stufe 1 umgesetzt, vom Eigentümer als unzureichend bewertet; Kategorien sind nächster Fokus | `.local/evidence/acp-pattern-stage1.log` |
| Kategorie-Ziehen widerspricht Griff-Hinweis | I-22/I-83 | Griff-only-Fix und angenommene Aktionsvereinfachung umgesetzt/getestet; Eigentümerabnahme des gerenderten Ergebnisses offen | `.local/evidence/category-handle-final-{chromium,firefox}.log`, `category-gallery-release-php*.log` |
| Spotlight-Einstellungen als Box prüfen | I-32/I-33 | neue Ausarbeitung: Doppel-Slider auflösen, Referenz WoltLab 6.3 | `.local/evidence/woltlab-box-header-footer-2026-12-07.log` |
| Boxen für Konto/Online/Footer | I-33/I-85 | Referenz bestätigt: eigene Box-Controller/Positionen; Architektur und Bereiche offen | `.local/evidence/woltlab-box-header-footer-2026-12-07.log` |
| Kopf-/Fußnavigation und Layout | I-72/I-84 | Referenz WoltLab 6.3 geprüft; 4cms-Neuaufbau offen | `.local/evidence/woltlab-box-header-footer-2026-12-07.log` |
| SMTP-Verbindungstest | I-75 | Idee; WoltLab/CrozzTube prüfen | – |
| Kategorie-Einstellungen einordnen | I-76 | Idee; Ablage prüfen | – |
| Wartung „Alle aktualisieren“ | I-77 | Idee; Verhalten wie WoltLab prüfen; gehört zu I-12 | – |
| Template-Bearbeitung | I-78 | Idee; WoltLab-Vorbild; gehört zu I-13 | – |
| Backup-System | I-79 | Idee; nur als vollwertiges Werkzeug | – |
| Statistik zurücksetzen | I-80 | Idee; Nutzen prüfen; gehört zu I-24 | – |
| PHP-Systemprüfung | I-81 | Idee; WoltLab-Vorbild; gehört zu I-67 | – |
| Plugin-Liste einordnen | I-82 | Idee; gehört zu I-60/I-05 | – |
| Kachelhöhen auf der Startseite | – | behoben: Aktionen am Kartenende ausgerichtet | `dev/gallery-assets/gallery.css` |
| Referenzvergleiche WoltLab/CrozzTube | I-27 | ACP-Bereiche live verglichen (Medien, Tags, Benutzer, Kategorien, Einstellungen, Templates, Dashboard, Systemüberprüfung, Mail, Statistiken); offen: Installer-Live-Installation nur mit separater Instanz, gespeicherte Ergebnisse in den Referenzen, kein Galerie-Modul in der QA-Instanz | `.local/evidence/reference-comparison-woltlab-2026-12-07.log` |

Neue Funktionen werden vor der Umsetzung besprochen. Offene Teile bleiben hier und im Handoff benannt.
