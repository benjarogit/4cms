# Seiten, Aktionen und Komponenten von 4cms

[English](SURFACES.md) · [Funktionsumfang des Originals](INVENTORY.de.md) · [Laufzeitnachweise](PROJECT-STATUS.de.md)

Der Kategoriebaum zeigt eine Linie zum Einfügen und einen Rahmen zum Verschachteln. Vorbild sind Atlassians getrennte Markierungen für Einfüge- und Gruppenziele. Adobes Baumbeispiel zeigt, wie wichtig ein eindeutiges Ziel bei der Tastaturbedienung ist. In 4cms öffnet der Griff oder das Aktionsmenü den Dialog, der den neuen Pfad vor dem Speichern zeigt. [Atlassian Drag-and-drop](https://atlassian.design/components/pragmatic-drag-and-drop/design-guidelines/) · [Adobe React Aria Tree](https://react-aria.adobe.com/Tree)

Dieses Verzeichnis hilft bei Planung und Prüfung von Änderungen an der integrierten Anwendung. Jede Zeile der Quellliste benennt einen Prüfgegenstand. Eine vorhandene Datei, eine geänderte Prüfsumme und ein erfolgreicher HTTP-Test belegen jeweils unterschiedliche Dinge. Die Bedienqualität einer Seite bleibt gesondert zu prüfen.

## Gestaltungsprüfung je Funktion

**Kategoriezeilen, Schnellsichtbarkeit und ein Card-Header · am 8. Dezember geprüft; Eigentümerabnahme offen.** Der Eigentümer meldete, dass eine Oberkategorie mit Kindern wegen des Pfeils wie eine Unterkategorie wirkt, dass die Icons nicht konsistent sind und dass wichtige Zustände nicht schnell umschaltbar sind; außerdem wirkte der Editor farblich falsch und die Card-Header weiterhin schlecht. Die gerenderte Seite bestätigte die Ursache: Der eingefügte Chevron und der Ziehgriff teilten sich die führende Schiene, sodass der Aufklappschalter einer Oberkategorie dort saß, wo der Einzug eines Kindes beginnt, und der Griff die Leserichtung vor dem Titel unterbrach.

WoltLab 6.3 liest den Titel links mit Objekt-Schalter und Zeilenaktionen rechts (`categoryList.tpl`), rückt Kinder in `nodeTreeView.scss` ein und gruppiert in `categoryAdd.tpl` Allgemein, Position und Rechte; das Hinzufügen-Formular bietet zusätzlich einen ausdrücklichen Schalter „Kategorie deaktivieren“. 4cms übernimmt die Leserichtung ohne Markup-Kopie: Eine feste 44-Pixel-Führungsschiene enthält nur das Chevron, Titel beginnen für Oberkategorie und Blatt an derselben x-Position, die Tiefe ergibt sich aus dem Kind-Einzug und seiner Führungslinie, und die rechte Gruppe trägt Sichtbarkeitssteuerung, Medienzahlen, den 44-Pixel-Griff und das 44-Pixel-Menü. Das Chevron ist ein gezeichnetes 20-Pixel-SVG mit 44-Pixel-Ziel. Der Schnellschalter erscheint nur, wenn die eigene Regel der Kategorie schlicht öffentlich oder nur Administration ist und der effektiven Stufe entspricht; Gruppen- und Angemeldet-Regeln behalten das statische Symbol, geerbte Einschränkungen das geerbte Schloss, damit keine bewusste Regel eingeebnet wird. 4images hat keine Aktiv-/Inaktiv-Spalte, daher ändert der Schalter `auth_viewcat`; ein echtes aktives Flag unabhängig von Rechten bleibt unentschieden. Alle ACP-Card-Header nutzen jetzt eine transparente Fläche, einen 3-Pixel-Akzentbalken, eine Haarlinie und einen 17 px/660 gesetzten Titel; Jodit teilt eine Hell-/Dunkel-Palette einschließlich Statusleiste. Fehlende Prüfung: Die Live-Kategorieroute von WoltLab 6.3 verweigerte weiterhin die Verbindung, daher wurde nur die Quelle geprüft; ein gespeichertes WoltLab-Umsortieren, ein manueller Screenreader-Durchgang und die Eigentümerabnahme bleiben offen. [Nachweise und Messungen](../.local/evidence/category-admin-consistency-2026-12-08/) · [WoltLab-Kategorienliste](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/acp/templates/categoryList.tpl) · [WoltLab-Node-Tree](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/style/ui/nodeTreeView.scss)

**Kategorien-ACP-Feinschliff · 8. Dezember 2026.** Teilweise durch den obigen Eintrag überholt: Der Griff folgt jetzt den Informationen, einfache öffentliche Sichtbarkeit ist ein Schalter und der Card-Header steht bei 17 px/660 auf transparenter Fläche. WoltLabs 6.3-Kategorienliste ist ein Node-Tree mit eigenem Ziehgriff und einer Hinzufügen-Aktion im Seitenkopf; der Editor gruppiert allgemeine Felder (Titel, Beschreibung, deaktiviert), Platzierung (Eltern, Reihenfolge) und Berechtigungen. Die Live-QA-Liste enthält weiterhin nur eine Kategorie, daher ist gespeichertes Umsortieren dort nicht belegt. 4cms übernimmt die nützlichen Teile ohne Markup-Kopie: Das dekorative Ordner-Icon entfällt, die Zeilen sind dichter, der Griff beginnt die Zeile, die Sichtbarkeit bleibt ein Badge, inaktive und offene Freigaben werden eigene Chips, übergeordnete Zeilen nennen die Zahl ihrer Unterkategorien, und beim Ziehen einer Hauptkategorie werden die Unterzeilen getönt. Der Editor legt den Aufrufzähler in die Platzierung, richtet die beiden oberen Karten aus, nutzt auf breiten Bildschirmen drei Berechtigungsspalten und hält den Fuß rechtsbündig. Der doppelte Sidebar-Eintrag „Kategorien hinzufügen“ entfällt; die Hinzufügen-Aktion im Seitenkopf bleibt. Eigentümerabnahme und die weitergehende Menüstruktur (I-90) bleiben offen. [Kategorien-Nachweis](../.local/evidence/category-backend-polish-2026-12-08.log) · [WoltLab-Kategoriebaum-Quelle](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/nodeTreeView/admin/CategoryNodeTreeView.class.php)

**Kategoriezeilen auf kompakter Führungsschiene neu gebaut · am 8. Dezember geprüft; teilweise durch den obigen Eintrag überholt.** Griff und Aufklappschalter liegen inzwischen an entgegengesetzten Zeilenenden, die einfache öffentliche Sichtbarkeit wurde ein Schalter und der Card-Header wechselte auf 17 px/660. Messungen und Referenzbeobachtungen jenes Durchgangs bleiben gültig. Der Eigentümer hat die frühere Zeilenoptik zurückgewiesen. Die erneute Messung der gerenderten Seite zeigte strukturelle Fehler statt reiner Abstandsprobleme: Der per Skript eingefügte Aufklappschalter lag absolut positioniert über dem 44-Pixel-Ziehgriff, die rechte Statusspalte reservierte 28–34 rem und die Medienzelle 19 rem, sodass Namen bei üblichen ACP-Breiten auf drei Zeilen umbrachen; zwischen 320 und 390 Pixeln verließen Statusgruppe und Aktionsmenü die Zeile. Die Seitenleiste zeigte außerdem „Kategorien verwalten“ als Zwischenüberschrift direkt über dem gleichnamigen Link.

Die neu gebaute Zeile ist eine kompakte Linie: Eine führende Schiene hält den 44-Pixel-Aufklappschalter neben dem 44-Pixel-Ziehgriff; Name, ID und Unterkategorie-Zahl folgen in derselben Linie mit der effektiven Sichtbarkeit; direkte Bildanzahl, inaktive Bilder und offene Freigaben bilden eine ruhige Statusgruppe am Zeilenende vor dem Aktionsmenü. Öffentliche Sichtbarkeit steht als gedämpfter Text, nur eingeschränkte, inaktive und offene Zustände behalten einen gefüllten Chip, damit Ausnahmen auffallen. Beschreibungen bleiben aus dem Baum. Die Unterkategorie-Zahl steht am Aufklappschalter nur in Titel und zugänglichem Namen, weil die Namenszeile sie bereits nennt. Zeilen sind von 900 bis 1440 Pixeln 52 Pixel hoch und brechen über eine 26-rem-Containerabfrage nach der tatsächlichen Listenbreite um, nicht nach dem Viewport. Die doppelte Zwischenüberschrift ist entfernt; Seitentitel und aktive Navigation stimmen überein. Ziehen nur am Griff, der explizite Verschiebedialog, Rechte und vorhandene Zeilenaktionen bleiben unverändert. Während der Prüfung wurden keine Kategorie-, Sortier-, Rechte- oder Galeriedaten geschrieben. In CrozzTube Content unter `https://crozztube.local:8443/admin/content` wählten Schnellaktionen → Manage Content Categories den vorhandenen Eintrag „Documentary“; Abbrechen verließ den Dialog ohne Speichern. Die WoltLab-Artikelkategorienroute `https://shr1nkr-qa.localhost/acp/index.php?article-category-list/` lieferte `ERR_CONNECTION_REFUSED`; ihre 6.3-Quellen zeigen Griff/Titel/Aktionen, doch die frühere QA-Liste mit einem Eintrag kann kein gespeichertes Umsortieren belegen. [Nachweise, Screenshots und Messungen](../.local/evidence/category-row-compact-2026-12-08/) · [WoltLab-Node-Tree-Quelle](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/style/ui/nodeTreeView.scss)

**ACP-Systemprüfung und Systemgruppe · umgesetzt am 8. Dezember 2026.** Der ACP-Einstieg `admin/system-check.php` ist lesend und gruppiert PHP-Laufzeit, Erweiterungen, Datenbank, Verzeichnisse, Cache, Web/HTTPS und Dateistand mit Textschweregraden. Er akzeptiert GET/HEAD, sendet `no-store`, blockiert Gäste/Mitglieder und verlinkt den bestehenden geschützten PHP-Bericht. Die frühere Gruppe „Systemwerkzeuge“ heißt jetzt „System“ mit Unterteilungen für Betrieb (Wartung, Systemprüfung, PHP-Bericht), Sicherung, Vorlagen und Daten. Die weitergehende Informationsarchitektur ist I-90: vorgeschlagen sind „Inhalte“ für Pages/Boxen/Menüs, „Darstellung“ für Sprachen/Templates/Einstellungen und „System“ für Betrieb/Sicherung/Statistik; vor weiteren Verschiebungen ist eine Routen-/Rollenmatrix abzustimmen. [Nachweis](../.local/evidence/system-check-2026-12-08.log) · [I-90](https://github.com/benjarogit/4cms/issues/70)

**Branding und Teilen-Metadaten · umgesetzt am 8. Dezember 2026.** Der Eigentümer wählte die verfeinerte Blendenmarke und Metadaten als Seitenstandard mit Überschreibung je Page. Die Marke erscheint jetzt im öffentlichen Kopf und im ACP mit SVG-/ICO-/Apple-Touch-/192-/512-Assets, einer 1200 × 630 großen Vorschau und einem Web-App-Manifest. Der ACP-Titel lautet „4cms · Verwaltung“, trägt `noindex,nofollow` und die gemeinsamen Icons. Moderne Galerieseiten geben eine Beschreibung, kanonische Adresse sowie Open-Graph- und Twitter-Card-Daten aus; kanonische Adressen entfernen `sessionid` und `l`. Einstellungen → Allgemein verwalten Seitenbeschreibung und Vorschaubild; der Pages-Editor bietet englische/deutsche Suchtitel, Beschreibungen und ein Vorschaubild in einer eingeklappten Gruppe „Suche und Teilen“. Das Vorschaubild akzeptiert nur HTTP(S) oder galerie-relative Pfade und weist Verzeichniswechsel sowie Skriptschemata zurück. Für dieses Paket wurde keine neue WoltLab-Route geöffnet; der Metadatenvertrag folgt der bestehenden 4cms-Shell und der Eigentümerentscheidung. Die lesende gruppierte Systemprüfung bleibt das nächste Referenzpaket. [Nachweis](../.local/evidence/branding-meta-2026-12-08.log)

**Kategoriezeile · Galerielink kopieren.** Im angemeldeten WoltLab-Fehlerprotokoll bestätigte ein kurzer Status unten links das Kopieren eines vorhandenen Eintrags. Im CrozzTube-Kategoriedialog erschienen nach Auswahl einer vorhandenen Kategorie Speichern, Löschen und Abbrechen. Eine entsprechende Kopieraktion fehlte in diesem Dialog. In 4cms bestätigt die neue Menüaktion das erfolgreiche Kopieren und lässt den Tastaturfokus auf der Schaltfläche. In der Live-Demo wurde die genaue Kategorieadresse zur Prüfung in den Kategoriefilter eingefügt und der Filter danach geleert. [WoltLab-Fehlerprotokoll](https://shr1nkr-qa.localhost/acp/index.php?exception-log-view/) · [CrozzTube Content](https://crozztube.local:8443/admin/content)

**Snackbar im ACP · Live-Referenz und Vorschlag vom 5. Dezember 2026.** Im angemeldeten [WoltLab-Fehlerprotokoll](https://shr1nkr-qa.localhost/acp/index.php?exception-log-view/) öffnete ich einen vorhandenen Eintrag und benutzte die Kopieraktion. Unten links erschien eine kurze Bestätigung mit `role="status"`, die selbstständig verschwand. Das Protokoll blieb erhalten. WoltLab dokumentiert außerdem Fortschrittsanzeigen, die beim Abschluss zur Erfolgsmeldung wechseln. Als erster Einsatz in 4cms bietet sich „Galerielink kopieren“ im Aktionsmenü einer Zeile an. Die Bestätigung erscheint einmal nach erfolgreichem Kopieren. Längere Wartungsvorgänge kommen nach Prüfung ihrer vorhandenen Fortschritts- und Ergebnisansichten infrage. Angaben zum neuen Kategoriepfad und Hinweise zur Korrektur bleiben an der betroffenen Zeile beziehungsweise am Formular erreichbar. Das entsprechende Kopierfeedback in CrozzTube und der Fortschrittszustand in WoltLab bleiben offen. [WoltLab-Dokumentation zur Snackbar](https://docs.woltlab.com/6.3/javascript/components_snackbar/)

**ACP-Listen- und Formularmuster · Stufe 1, 7. Dezember 2026.** Die WoltLab-Boxenliste nutzt eine dichte Tabelle mit Titellink, Typ, Position, Aktivierungsschalter in der Zeile und Aktionsmenü; „Anzeigen aktualisieren“ setzt eine Hauptaktion „Alle aktualisieren“ über eine geordnete Aktionsliste. CrozzTube trennt eine kompakte Werkzeugleiste vom Inhalt. 4cms stellt jetzt gemeinsame Klassen für Seiteneinstieg, Panel-Kopf mit Anzahl und Hauptaktion, Datentabelle, Statusschalter, Icon-Aktionen und Leerzustand bereit; unter 760 Pixeln werden Tabellen zu beschrifteten Karten. Boxen, Wartung und Tags verwenden das Muster. Formulare behalten ihre Fachfelder, teilen aber Shell, Überschriften und Rückmeldung. Seiten mit anderer Aufgabe, etwa der Kategoriebaum oder die geteilte Backup-Ansicht, behalten ihre spezialisierte Struktur. [Nachweis](../.local/evidence/acp-pattern-stage1.log) · [WoltLab-Boxen](https://shr1nkr-qa.localhost/acp/index.php?box-list/) · [WoltLab Anzeigen aktualisieren](https://shr1nkr-qa.localhost/acp/index.php?rebuild-data/)

**Kategorien umsortieren und verschieben · umgesetzte Rückmeldung.** Status und Galerielink stehen in beiden Fällen unter dem fokussierten Eintrag. Beim Umsortieren kommt die aktuelle Position auf derselben Ebene hinzu. In der 4cms-Demo blieb bei beiden Speichervorgängen der Zeilenanker beim Neuladen erhalten, während die Meldung entfiel. Ein verwendeter Link zu einer fehlenden Kategorie führte zum Inhaltsanker. WoltLab 6.3 dokumentiert kurze Erfolgsmeldungen am unteren Bildschirmrand sowie Fortschrittsmeldungen, die nach Abschluss zum Erfolgshinweis wechseln. In 4cms bleiben der Pfad und der Galerielink bis zum Seitenwechsel an der Zeile verfügbar. Eine WoltLab-Snackbar nach dem Speichern einer Kategorie wurde bisher nicht beobachtet. [WoltLab-Dokumentation zur Snackbar](https://docs.woltlab.com/6.3/javascript/components_snackbar/)

**Kategorien umsortieren und verschieben · Live-Prüfung der Rückmeldung vom 5. Dezember 2026.** In den [WoltLab-Artikelkategorien](https://shr1nkr-qa.localhost/acp/index.php?article-category-list/) öffnete das Zeilenmenü den Kategorieeditor. Die Pfeiltaste nach oben änderte die Position im Entwurf von 1 auf 2. Beim Verlassen des Editors ohne Absenden erschien die Liste ohne Erfolgsmeldung. In [CrozzTube Content](https://crozztube.local:8443/admin/content) öffnete die Schnellaktion „Manage Content Categories“ den Kategoriedialog. Nach Auswahl einer Kategorie änderte die Pfeiltaste „Sort order“ im Entwurf von 10 auf 11. Abbrechen setzte den Fokus zurück auf die Schnellaktion in der Liste. Die Erfolgsmeldung und das Neuladen nach dem Speichern bleiben in beiden Referenzen offen. In 4cms springt der Wechsel der Oberkategorie zur Zeile, während Umsortieren noch das Banner oben verwendet. Beim Neuladen eines verwendeten Belegs erscheint ein Hinweis zum abgelaufenen Beleg. Vorschlag zur Besprechung. Beide Speichervorgänge verwenden dieselbe kompakte Bestätigung an der Zeile mit passendem Pfad oder Position und Galerielink. Ein bereits verwendeter Beleg kehrt still zum normalen Baum zurück und behält den Zeilenanker, wenn er verfügbar ist.

**Verschobene Kategorie · Bestätigung an der gespeicherten Zeile.** Nach der gemeinsamen Durchsicht von 4cms entschied sich der Eigentümer für den direkten Rücksprung zum verschobenen Eintrag. Der vorhandene Baum öffnet das Ziel und zeigt den neuen Pfad und Galerielink unter dem fokussierten Eintrag. Die Live-Demo verschob „Passstraßen“ zurück nach „Architektur › Bögen und Treppen“. Die Galerie zeigte denselben Pfad. Der folgende Vergleich der angemeldeten Referenzen erfasste Formulare und Navigation. Die gespeicherten Ergebnisse im WoltLab-ACP und CrozzTube-ACP bleiben offen.

**ACP-Kategorieverwaltung · Live-Vergleich vom 5. Dezember 2026.** WoltLabs Medienkategorienliste war leer. Das Anlageformular bot Titel, einen Schalter zum Deaktivieren und eine numerische Position. In den Artikelkategorien gab es einen Eintrag. Die Zeile zeigte einen Aktivierungsschalter und ein Menü zum Bearbeiten, Hinzufügen einer Unterkategorie und Löschen. Das Unterkategorieformular öffnete sich mit vorausgewählter Oberkategorie. Im Editor standen Reihenfolge und Zugriffsrechte in eigenen Abschnitten. In CrozzTube Content öffneten die Schnellaktionen einen Dialog zum Anlegen oder zum Auswählen und Bearbeiten einer Kategorie. Die Auswahl ließ sich mit Pfeiltasten bedienen. Nach dem Abbrechen lag der Fokus wieder auf der Listenaktion. Die Formulare wurden geöffnet und ohne Speichern verlassen. Gespeicherte Ergebnisse, Ziehen über mehrere Ebenen und die Wirkung von Berechtigungen bleiben in den Referenzsystemen offen. Für 4cms die Platzierung der Aktionen und die Rückmeldung beim Rückweg im bestehenden Baumablauf besprechen. Oberkategorie, Sichtbarkeit und Galerieansicht gemeinsam an tief verschachtelten Demodaten prüfen. [WoltLab-Artikelkategorien](https://shr1nkr-qa.localhost/acp/index.php?article-category-list/) · [WoltLab-Medienkategorien](https://shr1nkr-qa.localhost/acp/index.php?media-category-list/) · [CrozzTube Content](https://crozztube.local:8443/admin/content)

**Einstieg und Titel der Kategorienseite · Folgepunkt.** WoltLab nennt die Verwaltungsseite „Kategorien“ und setzt „Kategorie hinzufügen“ neben die Überschrift. 4cms nennt die Liste derzeit „Edit categories“, bietet einen eigenen Sidebar-Eintrag „Add categories“ und zusätzlich den Hinzufügen-Button in der Liste. Das dupliziert den Einstieg und wirkt, als wäre die Hauptseite nur zum Bearbeiten da. Im nächsten ACP-Kategorien-Paket einen einzigen Einstieg/Titel „Categories“ mit Hinzufügen-Aktion im Seitenkopf nutzen; Unterkategorien bleiben eine Aktion an der betroffenen Zeile. Die Add-Route bleibt für geprüfte interne Links erreichbar.

**WoltLab-Core-6.3-Kategoriebaum · Live- und Quellprüfung, 7. Dezember 2026.** Die angemeldete Artikelliste zeigte wieder einen Eintrag: Titellink, Aktivierungsschalter und „Mehr Optionen“. Das Menü bot Bearbeiten, Unterkategorie hinzufügen und Löschen. „Kategorie wählen“ im Editor wechselt den zu bearbeitenden Datensatz; das separate Feld „Übergeordnete Kategorie“ im Formular bestimmt die Hierarchie. Das Anlageformular gruppiert Titel/Beschreibung, Aktivierung, Sortierfeld/-richtung, Oberkategorie, Reihenfolge und Rechte. Die Live-Instanz hat nur eine Artikelkategorie und keine Medienkategorien; ein gespeichertes Verschieben oder Umsortieren ließ sich dort nicht beobachten. Die 6.3-Quelle `ArticleCategoryListPage` verwendet `AbstractCategoryNodeTreeViewPage` und `CategoryNodeTreeView`; `NodeTreeView.js` sortiert ausschließlich am Griff `.nodeTreeView__item__handle` und blendet nach einer Änderung eine gemeinsame Aktion „Sortierung speichern“ ein. Aktivierung und Zeilenmenü sind getrennte Schnell-/Kontextaktionen. WoltLab bietet keine Zielpfad-/Berechtigungsvorschau wie 4cms; diesen Schutz nur dann behalten, wenn er verständlich bleibt. [Node-Tree-Seite](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/acp/page/AbstractCategoryNodeTreeViewPage.class.php) · [Kategoriebaum](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/nodeTreeView/admin/CategoryNodeTreeView.class.php) · [Tree-Interaktion](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/js/WoltLabSuite/Core/Component/NodeTreeView.js)

**Ziehquelle im ACP-Kategoriebaum · frühere Griffkorrektur und angenommene Folge.** Die erste Korrektur behob einen Widerspruch: Die Liste sagte „am Griff ziehen“, aber die ganze Zeile hatte `draggable=true`. Auf `1fa8f31` startete nur der sichtbare vordere Griff Drag; Zeile/Name/Link blieben auswählbar, die Zielvorschau geschützt und Escape brach ohne Speichern ab. Die vom Eigentümer angenommene Folge entfernt jetzt direkte Auf-/Abwärtsaktionen; Sortieren am Griff und der explizite Ziel-Dialog aus dem Zeilenmenü bleiben, der Sortier-Endpunkt bleibt kompatibel. Chromium-/Firefox-Prüfungen für Griff, Menü, Abbruch und fehlende Direktaktionen stehen in `category-handle-final-{chromium,firefox}.log` und `category-gallery-filter-final.log`. WoltLabs Core 6.3 stützt den eigenen vorderen Griff, doch die QA-Liste mit nur einem Eintrag belegt kein gespeichertes Umsortieren. [Früherer Live-Browsernachweis](../.local/evidence/category-move-handle-live.log) · [WoltLab-6.3-Quelle](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/js/WoltLabSuite/Core/Component/NodeTreeView.js)

**Öffentliche Kategorie nach dem ACP-Ablauf · lesende Kontrolle.** Die Demo-Route `/categories.php?cat_id=3&l=deutsch` zeigt für Gäste „Stadt und Wege“ mit den zwei öffentlichen Unterkategorien und zwei Bildern; ein Administrator sieht zusätzlich „Interne Auswahl“. Synthetische Move-Fixtures speichern und öffnen denselben Datensatz erneut und prüfen danach den öffentlichen Pfad beim Verschachteln und beim Zurückverschieben auf die Hauptebene. Der Live-Demo-Baum blieb während dieser Prüfung unverändert. [Browsernachweis](../.local/evidence/category-frontend-visibility.log) · [PHP-Nachweis](../.local/evidence/category-move-handle-php85.log)

**Öffentliche Kategorienavigation · vollständige Seitenprüfung, 7. Dezember 2026.** Auf der nur lesend geprüften PHP-8.5.13-Demo zeigte `/categories.php?cat_id=3&l=deutsch` Breadcrumb, Titel, Beschreibung, Upload-Aktion, lokale Sprunglinks „Unterkategorien/Bilder“, dieselben Abschnittsüberschriften, Unteralben-Karten und die direkt zugeordneten Bilder. Eine tiefere Route (`cat_id=6`) zeigte Unteralben und wiederholte danach im leeren direkten Bildbereich den Hinweis „Dieses Album enthält Unteralben. Öffne eines davon, um seine Inhalte anzusehen.“ Ein Blatt ohne Unteralben (`cat_id=8`) zeigte die Meldung zu fehlenden Bildern und danach ein „Zufallsbild“ aus einer anderen Kategorie: Bild 17 aus „Architektur“ (Kategorie 11). Die Fixture setzt `SHOW_RANDOM_CAT_IMAGE=0`; damit nimmt `get_random_image()` den globalen Zufallspfad. Das ist getrennt von der direkten Bildabfrage des aktuellen Albums.

Karten- und Ergebniszahlen haben außerdem unterschiedliche Bereiche: `functions.php` summiert für eine Kategorienkarte Medien in Unterkategorien, `categories.php` listet dagegen nur Bilder, die direkt der gewählten Kategorie zugeordnet sind. Die Kartenbeschriftung weist nicht auf die mitgezählten Unteralben hin. Vollständige Pfade im Kategorienwähler unterscheiden gleichnamige Alben wie die beiden „Küstenlicht“-Kategorien; mehrere andere Kategorielinks zeigen nur den Namen. Das Seitentemplate verbindet außerdem allgemeinen Kategorienwähler, Navigation zur aktuellen Kategorie/im Footer und Zufallsbild mit dem eigentlichen Albuminhalt. Daraus folgt nicht automatisch, dass jeder Schnellweg schadet: Ein lokaler Abschnittslink kann auf langen Seiten helfen, und der Wähler wird auch in anderen Abläufen genutzt.

Referenzvergleich: AnkerGames `/genre/action` gruppiert Kategorieüberschrift und Zusammenfassung/Anzahl mit verwandten Genre-Karten, danach folgt der Medienkatalog. „Filter“ öffnet getrennte Kriterien für Typ, Plattform, Genre, Zeitraum und Szenengruppe. Das ist ein nützliches Muster für flache Kataloge, aber kein verschachteltes Album. Der öffentliche WoltLab Plugin Store trennt in „Plugins“ Kategorien/Anzahlen sowie Preis-/Versionsfilter von der Ergebnisliste. PortWatch Race zeigt Status-/Plattformfilter neben einer benannten Ergebnisliste, hat aber keine entsprechende Kategorienhierarchie. Der WoltLab-ACP-Kategorienpfad verlangte bei dieser Wiederholung eine erneute Anmeldung; die frühere Live-Beobachtung mit einer Kategorie und die 6.3-Quellprüfung bleiben die Grenzen. Lokaler Nachweis: `.local/evidence/category-gallery-redesign-discovery-2026-12-07.log`, die Screenshots `category-gallery-*` und `category-reference-*`.

**Eigentümerentscheidung und Abnahme · 7. Dezember 2026.** Der Eigentümer nahm das gerenderte Kategorienpaket auf dem Code-Stand `f4c61752c6df294559b174b2e140752e637154ea` an. Breadcrumb, Titel, Beschreibung, erlaubte Upload-Aktion, Unteralben und direkte Bildergebnisse bleiben. Aggregierte Kartenanzahlen werden nur dann als einschließlich Unteralben beschriftet, wenn sichtbare Unteralben beitragen; direkte Ergebnisse bleiben auf das aktuelle Album begrenzt. Sichtbare Unteralben und leere Blätter behalten unterschiedliche Leerzustände. Albumfremde Zufallsmedien erscheinen nicht automatisch in Alben; die Funktion bleibt anderswo verfügbar. Der globale Kategorienbaum im Kopf/Drawer und kontextuelle Unteralbenkarten bleiben; Startseitenwähler und doppeltes Footer-Kategorienverzeichnis entfallen, Werkzeug-Pfadwähler bleiben. Abschnittssprünge erscheinen nur auf langen Ansichten. Im ACP bleiben Ziehgriff und expliziter Verschiebedialog; direkte Auf-/Abwärtsaktionen entfallen, der Endpunkt bleibt erhalten. Cacheversionen für Kategorie-/Startseite wurden angehoben. Keine Schema- oder Kategorieänderung. PHP-Workflow-Fixtures bestanden auf 8.4.28/8.5.13/8.6.0; fokussierte Browserprüfungen und Lighthouse-Nachweise sind in `../.local/evidence/category-gallery-evidence-manifest.txt` gebunden. Die breite `gallery-navigation.mjs`-Suite stoppt an Zeile 246 vor den Kategorieprüfungen. Demo-Zähler sind zurückgesetzt. Seitentitel und doppelter „Add categories“-Einstieg waren nicht Teil der Annahme und bleiben offen.

**Geprüfter Quellstand und Nachweisumfang.** Das Paket wurde auf lokalem Commit `f4c61752c6df294559b174b2e140752e637154ea` (Tree `bc8c7842190080883cd990b05e28aa0e75959bf4`) geprüft; SHA-256-Bindungen der Belege stehen in `../.local/evidence/category-gallery-evidence-manifest.txt`. `9be9c73` ist der lesende Entdeckungsstand, `1fa8f31` die frühere Griff-only-Prüfung. Die drei `category-gallery-release-php*.log`-Dateien fassen die PHP-Kategorie-Workflow-Fixtures zusammen; gerenderte Zahlen, Leerzustände, entferntes Zufallsbild, Navigation und bedingte Abschnittssprünge belegen die Browserprotokolle. Aus den PHP-Fixture-Zusammenfassungen allein keine Details zur öffentlichen Darstellung ableiten.

### Öffentliche Kategoriegalerie · vollständiger Ablauf

| Schritt | dokumentiert | verglichen | entschieden | umgesetzt | geprüft | abgenommen | Revision und Nachweis | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Albumanzahlen und direkte Bildergebnisse | ja | AnkerGames-Katalog und WoltLab-Plugin-Store-Kategoriefacetten; PortWatch hat keine verschachtelte Entsprechung | Gesamtzahlen nur bei sichtbaren Unteralben kenntlich machen; Ergebniszahlen direkt halten | ja | gerenderte Beschriftungen in Chromium/Firefox 320/768/1440, System/Hell/Dunkel; PHP-Kategorie-Workflow-Fixtures getrennt auf 8.4.28/8.5.13/8.6.0 | ja · 7.12.2026 | `.local/evidence/category-gallery-browser-{chromium,firefox}.log`; PHP-Fixtures: `category-gallery-release-php*.log` | — |
| Leerzustand für Eltern- und Blattkategorien | ja | öffentliche Katalog-Leer-/Ergebnismuster | neutraler Direktbildhinweis beim Elternalbum; Leerzustand des Blatts behalten | ja | gerenderte Eltern-/Blattzustände in beiden Browsern, Gast und Administrator | ja · 7.12.2026 | `category-gallery-browser-{chromium,firefox}.log` | — |
| Globale, kontextuelle und Werkzeugnavigation | ja | AnkerGames, WoltLab Plugin Store, PortWatch; WoltLab-ACP-Kategorienbeobachtung und Quellcode | ein Baum im Kopf/Drawer; lokale Karten und Breadcrumbs; Startseitenwähler/Footer-Verzeichnis entfernen; Werkzeug-Pfadwähler behalten | ja | Chromium/Firefox mit Tastatur und ohne JavaScript; Touch in Chromium; Suche und Merkliste | ja · 7.12.2026 | `category-gallery-browser-{chromium,firefox}.log` | — |
| Zufallsmedien und Sprünge langer Seiten | ja | dieselben Galeriereferenzen | keine albumfremden Zufallsmedien automatisch in Alben; Funktion anderswo behalten; Sprünge nur bei langen Listen | ja | gerenderte kurze/lange Kategorien in beiden Browsern; Lighthouse Kategorie 10 | ja · 7.12.2026 | `category-gallery-browser-{chromium,firefox}.log`, `category-gallery-lighthouse-2026-12-07.json` | breite Suite stoppt vor Kategorieprüfungen an Homepage-Assertion |

### Gemeinsame Galerie-Shell · Boxen, Seiten, Menüs, Benachrichtigungen

| Bereich | aktueller Stand | Referenz | Eigentümer-Richtung | umgesetzt/geprüft | offen |
| --- | --- | --- | --- | --- | --- |
| Systemgrenzen | Boxen verwalten nur Home-Controller; keine suite-eigene Seiten-/Menüverwaltung | WoltLab 6.3 trennt BoxGridView, MenuGridView und Seiten; CrozzTube Website Configuration enthält Branding/Design, keine Boxverwaltung | Boxen = Inhalte, Menüs = Links, Seiten = redaktioneller Inhalt; Shell separat, Credits geschützt | Richtung am 7.12.2026 bestätigt; noch keine Produktänderung | Controller- und Schema-Verträge |
| Zielseiten und Positionen | Home-Tabelle mit festen Controllern und Position 1–5, kein Seitenfeld | WoltLab weist Boxen Seiten und benannten Positionen zu | öffentliche Inhaltsrouten: Startseite, Kategorie/Album, Suche/Ergebnisse, Ranglisten, Detail, Merkliste und öffentliche Profile; Login/Registrierung, Upload und E-Cards zunächst ausgeschlossen; explizite benannte Slots | Umfang am 8.12. ausgewählt; nicht umgesetzt/getestet | konkrete Slots, Routenzuordnung, Bedingungen/Rechte und Controller-Allowlist |
| Spotlight und Medienboxen | Spotlight-Einstellung und aktive „Slider (newest images)“-Box sind getrennt | WoltLab-Box-Controller, AnkerGames Home-Katalog | ein Controller wählt Quelle (Spotlight/neu/Top/Zufall/ausgewählte Kategorien) und Darstellung (Slideshow/Raster/Liste); bestehende Funktionen/Einstellungen als Modi erhalten | Quelle-plus-Darstellung am 8.12. ausgewählt; nicht umgesetzt/getestet | genaue Moduszuordnung, Einstellungen und Editor-Bedienelemente |
| Responsive Shell und Benutzerpanel | Header/User-Aktionen/Footer teils statisch; Account-Box dupliziert Aktionen | WoltLab-6.3-QA-Startseite: Dashboard/Artikel/Mitglieder/Top-Kurz-URLs sowie Suche/Moderation/Benachrichtigungen/Kontrollzentrum; CrozzTube-Gestaltung | ein responsives Layout/gemeinsamer Drawer; Hauptnavigation und Aufgaben des Benutzerpanels übernehmen, aber eigenständig für 4cms/CrozzTube gestalten; Galerie-Semantik erhalten, ACP-Ziele rollenbasiert anzeigen | vom Eigentümer am 8.12. ausgewählt; keine 4cms-Shell-Änderung | genaue 4cms-Routen-/Rollen-Zuordnung, Navigationsschema, Footer-Links und Slot der Sprachauswahl |
| Suche und Benachrichtigungen | Header-Schnellsuche und erweiterte Suche vorhanden; Benachrichtigungen derzeit E-Mail-only | WoltLab Public Community 6.2.9: User-Menü mit Benachrichtigungsansicht, Einstellungen, Gesamtansicht; Datum gruppierte Eventlinks und Suche mit Bereichsfilter | Suchsemantik beibehalten, bestehende Suche in Shell platzieren. In-App-Startumfang: Kommentare zu eigenen Medien und bestätigte Upload-Freigabe/-Ablehnung; Ungelesen-Zähler, aktuelle Liste, Einzel-/Alle-gelesen-Aktionen, Einstellungen und vollständige paginierte Liste | Umfang am 8.12. ausgewählt; keine Produkt-/Schemaänderung; Selbstbenachrichtigungen unterdrücken, Eigentümerschaft pro Anfrage prüfen, nur bestätigte Quellschreibvorgänge auslösen | Empfänger-/Sichtbarkeit und Leseregeln, Voreinstellungen, E-Mail-Zustellung, Aufbewahrung und Paginierungsrichtlinie (I-86) |

Lesende aktuelle 4cms-Nachweise und SHA-256: `../.local/evidence/home-architecture-owner-review-2026-12-07.log` und `.log.sha256`. Eigentümer-Auswahl und offene Punkte: `../.local/evidence/shared-shell-owner-decisions-2026-12-08.log` und `.log.sha256`. Der aktuelle WoltLab-ACP-Boxlistenaufruf verlangte erneute Anmeldung; frühere Live-/Quellbeobachtungen bleiben dokumentiert.

### Redaktionelle Seiten · I-53

| Bereich | aktueller Stand | Referenz | Eigentümer-Richtung / Empfehlung | umgesetzt/geprüft | offen |
| --- | --- | --- | --- | --- | --- |
| Seitendatensatz | Suite-eigene Seitentabelle, ACP-Liste/-Editor und öffentliche Route sind umgesetzt | WoltLab-Handbuch beschreibt mehrsprachige Seiten und Typen Text/HTML/Template; der Live-ACP-Aufruf `?page-list/` leitete zur erneuten Anmeldung. CrozzTube Website Configuration ist kein gleichwertiger Ablauf | Eine logische Seite: Titel, eindeutiger Slug, Inhalt und Aktivstatus; deutscher und englischer Titel/Inhalt vor Aktivierung erforderlich; in v1 keine Gruppen-ACL; Menüs dürfen auf Seiten verlinken | Umgesetzt; Speichern/Wiederöffnen, doppelter/reservierter Slug, veralteter Stand und Pflicht beider Sprachen im Neuinstallations-Fixture auf PHP 8.4.28/8.5.13/8.6.0 geprüft | Kanonische Weiterleitung bei Slug-Änderung; mehrsprachige Menü-/Seitenlabels; Eigentümerabnahme |
| Sichtbarkeit | Aktivschalter und leere 404 für inaktive/fehlende Slugs umgesetzt | WoltLab-Handbuch enthält Zugriffsbeschränkungen; Live-Ablauf nicht zugänglich | Aktive Seiten sind öffentlich; inaktive/fehlende Slugs liefern keinen Inhalt | Umgesetzt; öffentliche EN/DE-Ausgabe und 404 für inaktive/fehlende Seiten im Fixture und im laufenden Browser geprüft | Status für gelöschte historische URLs; Menüverhalten bei deaktivierter verlinkter Seite |
| Editor | Jodit 4.21.1 MIT-Core und lokale Assets sind mit dem ACP-Pages-Editor ausgeliefert | WoltLab-Seitenhandbuch: Textseiten nutzen WYSIWYG; live Pages-ACP erfordert erneute Anmeldung. CrozzTube `/admin/pages` wurde nur lesend bedient: Auswahl „Terms of Service“ zeigte `/terms`, getrennte Titel-/Footer-/SEO-Felder, Freigabesteuerung und strukturierte Inhaltsbereiche, aber keinen gleichwertigen WYSIWYG-Ablauf | Eigentümer wählte Jodit 4.21.1 MIT, nur Core/keine Premiumfunktionen; lokalisierte EN/DE-Toolbars | Produkt-Assets installiert; Speichern/Wiederöffnen, lokalisierte Toolbar und Editorwerte geprüft. Prototyp deckte Touch, System/Hell/Dunkel, 320/390/1280 und keine externen Requests ab | Screenreader-, Firefox-Produkt- und vollständige Gerätematrix; Branding/Lizenzprüfung vor Veröffentlichung |
| Inhaltsprüfung | Serverseitige DOM-Allowlist und Ablehnung leerer Inhalte sind umgesetzt | WoltLab 6.2 `HtmlInputProcessor` wendet `MessageHtmlInputFilter` mit HTMLPurifier an; WoltLab-Voraussetzungen nennen PHP `dom`; Text, Roh-HTML und Template sind getrennte Seitentypen | Eigentümer beschloss `ext-dom` als Voraussetzung für Pages; eigene DOM-Allowlist für ausgewählte Textformatierung/sichere Links; kein Roh-HTML/Template/Anhang/Embed; Pages ohne DOM deaktivieren | `dev/tests/pages-security.php` prüft Tag-/Attribut-/URL-Entfernung, Stabilität im zweiten Durchlauf, Ablehnung von `<p><br></p>`, reservierte Slugs und inaktive Entwürfe; Fixture prüft gespeichertes/öffentliches bereinigtes HTML | Unabhängige Sicherheitsprüfung der Allowlist; Anhänge/Einbettungen bleiben außerhalb des Umfangs |

Jodit 4.21.1 MIT-Core und Lizenzhinweis sind integriert; Premiumfunktionen werden nicht genutzt. Die README bewirbt einen einmaligen kostenpflichtigen Branding-/Premiumplan, laut Paket-MIT-Lizenz ist der Kauf jedoch keine Nutzungsvoraussetzung; Branding/Weitergabe bleiben vor Veröffentlichung rechtlich zu prüfen. Die Produktnachweise umfassen jetzt ACP-Speichern/Wiederöffnen, Slug-Eindeutigkeit, reservierte Slugs, veraltete Stände, bereinigte Speicherung, öffentliche EN/DE-Ausgabe, 404 für inaktive/fehlende Seiten und `ext-dom`-Verfügbarkeit auf PHP 8.4.28/8.5.13/8.6.0. Screenreader- und vollständige WCAG-Prüfungen, ein Firefox-Produktdurchgang und eine unabhängige Sanitizer-Prüfung bleiben offen. Exakte Versionen/Prüfsummen, Prototypausgabe und Screenshots: `../.local/evidence/jodit-pages-prototype-evaluation-2026-12-08.log`, `../.local/evidence/jodit-pages-prototype-browser.json` und `../.local/evidence/jodit-pages-prototype-evidence-manifest.txt`.

### Siteweite SEO-Routen und Sprachen · I-87/I-88

| Bereich | aktueller Stand | Referenz | Eigentümer-Richtung | umgesetzt/geprüft | offen |
| --- | --- | --- | --- | --- | --- |
| URL-Umschreibung | Optionaler Resolver, generierte Links, Clean-Route-Pages und Serverregeln sind umgesetzt; `.php`-Routen bleiben gültig | WoltLab-Handbuch: optionale ACP-Aktivierung und Regeln für Apache/LiteSpeed, Nginx und IIS. Live-QA-Links verwenden `index.php?article-list/`, `index.php?search/`, `index.php?user/1-admin/` und `index.php?datenschutzerklaerung/`; Rewrite-Status nicht verifiziert. CrozzTube SEO/Sitemaps behandelt Metadaten/Indexierung, nicht Umschreibung | Alle öffentlichen Routengruppen einschließlich Pages umschreiben; vorhandene `.php`-URLs kompatibel lassen. Eigentümer wählte Routennamen für feste Ansichten, Typ+ID+Slug für Datensätze, eindeutige Root-Slugs für Pages und benannte Kontopfade. Zielmatrix Apache/LiteSpeed, Nginx, lighttpd, IIS | Umgesetzt; Apache, Nginx und lighttpd bestehen je 15 Prüfungen für saubere/alte Routen, Query und POST; Pages-Fixture prüft Root-Slug und optionalen Schalter | Kanonische Weiterleitungen für veraltete Slugs; echte Host-Konfiguration; IIS fehlt und ist ungeprüft |
| Sprachkatalog/Standard | Nur EN/DE werden akzeptiert; Englisch ist Standard. Browsererkennung, Gästecookie und `user_language` speichern die Wahl; ACP-Katalog zeigt nur EN/DE; `l=spanish` wird ignoriert | WoltLab-Sprachhandbuch: installierte Pakete und Standardsprache; 6.3-Auswahl in Footer/Mobilmenü und Browsererkennung. CrozzTube `/admin/languages` zeigt Katalog/Default/Verfügbarkeit; dort ist aktuell nur Englisch vorhanden | Zielzustand: nur EN/DE unterstützt, Englisch Standard; unterstützte Browsersprache beim Erstbesuch erkennen; bewusste Mitgliederwahl im Konto, Gastwahl per Cookie speichern. Spanische Quellen erhalten, aber nach I-88 nicht mehr anbieten/auswählen | Umgesetzt; Erstbesuch, Gastcookie, Mitgliederpersistenz, Login-/Logout-Priorität und Legacy-`l` auf PHP 8.4/8.5/8.6 geprüft | Sprachauswahl jetzt im Fuß; Screenreader-Pass, weitere Sprachen und Cache-Wechselwirkungen offen |

Die WoltLab-Live-QA-Startseite bestätigt die Routenkonventionen: feste Ansichten verwenden einen Routenschlüssel nach `index.php?` (`article-list/`, `members-list/`, `search/`, `notification-list/`); ein Mitglied nutzt Routentyp, numerische ID und Slug (`user/1-admin/`); eine eigene Page nutzt ihren eindeutigen Slug (`datenschutzerklaerung/`). Das öffentliche URL-Rewrites-Handbuch zeigt `index.php?board-list/` → `/board-list/`, mit ACP-Aktivierung und getrennten Serverregeln. Die Rewrite-Einstellung dieser QA-Installation ließ sich nicht verifizieren. Für 4cms wählte der Eigentümer das angepasste Modell aus Routennamen, typisierten ID-Slugs und Root-Page-Slugs bei weiter unterstützten `.php`-URLs.

Das aktuelle öffentliche Ansichten-/Aktionsinventar umfasst `index.php`, `categories.php`, `details.php`, `search.php`, `top.php`, `lightbox.php`, `member.php`, `login.php`, `register.php`, `logout.php`, `postcards.php` und `rss.php`. Technische Endpunkte umfassen außerdem `captcha.php`, `download.php` und `thumbnail.php`; ihre Pfade müssen Berechtigungsprüfungen erhalten und dürfen keine Medien-/Captcha-Nutzdaten indexieren. ACP und Installer sind getrennt von öffentlichen Galeriepfaden. Offen: genaue 4cms-Controller-/Query-Zuordnung, kanonische Weiterleitung, Slug-Kollisionen, Umgang mit technischen Endpunkten und Regeltests. Apache/LiteSpeed, Nginx und lighttpd können lokal geprüft werden; IIS ist ungeprüft. CrozzTube SEO/Sitemaps ist keine Rewrite-Konfiguration. [Routennachweis](../.local/evidence/seo-language-owner-direction-2026-12-08.log)

### Gemeinsame Hauptnavigation und Benutzerpanel · I-72/I-84/I-86

Auf der öffentlichen WoltLab-QA-Startseite `/` stehen Dashboard, Artikel, Mitglieder und Top-Kurz-URLs in der Hauptnavigation. Das Benutzerpanel enthält Suche, Moderation, Benachrichtigungen und Kontrollzentrum. Das per Enter geöffnete Kontrollzentrum zeigte Profilbearbeitung, ACP, Benutzerkonto, Datenschutz/Einstellungen, Community und Abmeldung; Escape stellte den Fokus auf den Auslöser zurück. Suche öffnet die Query-Route mit Text/Tag, Inhaltstyp und erweiterten Filtern. Der QA-Moderationslink führte zu 404 und gilt nicht als Verhaltensbeleg. Eine Benachrichtigung wurde nicht geöffnet, um den Lesestatus nicht zu ändern. [WoltLab-Startseite](https://shr1nkr-qa.localhost/) · [Protokoll](../.local/evidence/seo-language-owner-direction-2026-12-08.log)

Der Eigentümer wählte diese Struktur für 4cms, mit CrozzTube-Gestaltung und Verknüpfungen nur zu vorhandenen 4cms-Aktionen. Suchsemantik bleibt unverändert; Moderation bleibt rollenabhängig; I-86 verantwortet Benachrichtigungen. Routen- und Rollenmatrix wurden für die vorhandenen Aktionen abgeglichen; WoltLab-Code und -Darstellung wurden nicht kopiert.

**Shell-Prüfung · Eigentümerrückmeldung vom 8. Dezember 2026 eingearbeitet.** Der Kopf ist eine ausdrückliche Überlagerungsebene: offenes Suchfeld und Benutzermenü bleiben über Sortier-, Ansichts- und Mediensteuerelementen; das Öffnen eines Bereichs schließt den anderen. Aktuelle Routen nutzen `aria-current="page"` mit gefülltem Navigationszustand; Hover und Fokus zeigen eine sichtbare Akzentlinie. Der Darstellungsschalter liegt im Fuß als segmentierte System-/Hell-/Dunkel-Auswahl; Sprache bleibt ausschließlich im Fuß. Verwaltung und Kontoaktionen liegen im Benutzermenü; der geklammerte Fußlink und „Registrierte Benutzer“-Einblendungen für Angemeldete entfallen. Symbole im Benutzermenü nutzen 18-px-Konturen; gespeicherte Medien zeigen ein gefülltes 20-px-Lesezeichen mit Akzentkontur und `aria-pressed`. Die doppelte Demo-Box „Slider (neueste Bilder)“ ist deaktiviert; Spotlight und Raster der neuesten Bilder bleiben. Chromium und Firefox decken 320/390/1440 Pixel, keinen Überlauf, keine Seitenfehler, Menü-Überlagerung und den Darstellungswechsel ab; Screenreader bleibt offen. Pages schalten Aktivierung um und löschen mit Bestätigung; Sprachen wählen den EN/DE-Standard; Boxtitel sind zweisprachig. Die ACP-Übersicht beginnt mit acht Schnellzugriff-Pillen, vier Trend-KPIs, einem 14-Tage-Diagramm mit Summen, segmentiertem Speicher/Systemzustand mit Schreibschutz-Hinweis, gleich hohen Aktivitätskarten mit Vorschauen und kompakten Anwesenheits-Chips sowie drei Ranglisten-Karten; eine gemeinsame Button-Geometrie und das 4images-Blau gelten im gesamten ACP. Chromium deckte 1440/390/320 Pixel ohne Überlauf ab, das Dashboard-Fixture bestand auf PHP 8.4/8.5/8.6; automatisierte Barrierefreiheitsprüfungen decken Überschriftenfolge, benannte Links, die Diagrammbeschreibung, KPI-Namen als Satz und Kontrasttokens (niedrigster Wert 5,30:1) in Hell und Dunkel ab; ein manueller Screenreader-Durchgang bleibt offen. [Shell-Nachweis](../.local/evidence/shell-navigation-footer-2026-12-08.log) · [Dashboard-Nachweis](../.local/evidence/admin-dashboard-polish-2026-12-08.log)


**Eingabeprüfung beim Galerie-Upload.** Der zuvor betrachtete AnkerGames-Meldedialog zeigt den ausgewählten Eintrag mit Gründen und Beschreibung. PortWatch platziert die Meldung beim zugehörigen Eintrag. In 4cms bleibt der Entwurf bei der Rückmeldung. Am Formularanfang führen Links zu den betroffenen Eingaben. Der Referenzvergleich erfasste Einstiege und Eingabestände. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Bestätigung des Galerie-Uploads.** Im betrachteten AnkerGames-Meldedialog steht der Name des ausgewählten Eintrags direkt am Formular. PortWatch Race platziert den Einstieg zur Testmeldung am jeweiligen Eintrag. In 4cms zeigt die Bestätigung eingereichten Titel und sichtbares Ziel zusammen. Nach einer direkten Veröffentlichung verlinkt sie die aktuell verfügbare Detailseite. Offene Einreichungen übernimmt die vorhandene ACP-Warteschlange. Der Vergleich erfasste die öffentlichen Einstiege und Eingabestände. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Nicht verfügbare Mediendetailseite.** Die geprüfte Subnautica-Detailseite bei AnkerGames zeigt den Katalogpfad und Links zur Serie. PortWatch platziert im Bereich „The race“ die Links beim Status des jeweiligen Eintrags. In 4cms bietet die Fehlerseite eine Aktion zurück zur geprüften Auswahl. Ein Link zum Nachbarmedium fokussiert weiterhin die Detailüberschrift, wenn das Medium inzwischen fehlt. Der Referenzvergleich erfasste sichtbare Einstiegs- und Rückwege. Die Zustände für ausgeblendete Einträge bleiben dort offen. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Vorschauen benachbarter Medien.** Die Subnautica-Detailseite bei AnkerGames verlinkt unter „More from Subnautica Series“ einzelne Ziele. PortWatch Race platziert den Link der jeweiligen Version am zugehörigen Eintrag in der geordneten Liste. In 4cms folgen „Vorheriges Medium“ und „Nächstes Medium“ der aktuellen Reihenfolge und zeigen den Titel des Ziels mit Vorschaubild oder Symbol für die Medienart. Der Referenzvergleich erfasste Links im jeweiligen Inhaltskontext. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

Die live geprüfte AnkerGames-Detailseite zu Subnautica nennt jeden Eintrag der Serie. PortWatch zeigt die Beschriftung jeweils beim zugehörigen Fortschritt in Race. 4cms richtet beide Nachbarlinks auf Mobilgeräten gleich aus und setzt den Fokus auf den Titel des gewählten Mediums. Der Rückweg zum ursprünglichen Spotlight bleibt erreichbar. Vergleichbare Fokuswechsel in den Referenzen bleiben ungeprüft. [AnkerGames-Detailseite](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Galeriekontext in der ACP-Kommentarmoderation.** CrozzTube Reports platziert „Review item“ am jeweiligen Eintrag und öffnet die zugehörige Videoseite. Das WoltLab-ACP zeigte die Anmeldung. Der Vergleich im angemeldeten Zustand bleibt offen. 4cms öffnet den Galeriekommentar aus einem laufenden Editor oder einer Löschprüfung in einem eigenen Tab. Die Ergebnisliste verlinkt direkt. [CrozzTube-ACP Reports](https://crozztube.local:8443/admin/reports) · [WoltLab-ACP](https://shr1nkr-qa.localhost/acp/)

**Eingebettete Bilddaten.** Auf der Subnautica-Detailseite bei AnkerGames haben die Systemanforderungen einen eigenen Abschnitt unter den Angaben zum Spiel. PortWatch stellt technische Messwerte direkt mit ihrer Bezeichnung beim jeweiligen Eintrag dar. In 4cms gehören eingebettete Daten zum Medium. Bei vorhandenen Daten erscheinen einzeln aufklappbare Beschreibungslisten. In schmalen Bereichen steht der Feldname über seinem Wert. Verglichen wurden die beschrifteten technischen Angaben in den beiden öffentlichen Ansichten. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Galerievorschauen.** Die Sammlung bei AnkerGames unterscheidet Zustände mit eigenen Labels auf dem Vorschaubild. PortWatch zeigt kompakte Statusangaben beim Namen. 4cms zeigt „Neu“ und die Bewertung auf der Vorschau und erlaubt den Umbruch der Medienart neben oder unter den Titel. Verglichen wurden die öffentliche Sammlung mit ihren Karten und die öffentlichen Einträge im Bereich „The race“. [AnkerGames-Sammlung](https://ankergames.net/collection/subnautica-series) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Kontorückweg im ACP.** Im live betrachteten CrozzTube-ACP öffnet die Benutzerliste „Edit user“ aus der jeweiligen Zeile. „Cancel“ führt zurück zur Liste. Der Aufruf der lokalen WoltLab-Benutzerliste führte zur Anmeldung. Der vorhandene Seiteneditor in 4cms führt zur selben gefilterten Zeile oder zu einem Hinweis bei den verbleibenden Treffern. Der Referenzvergleich erfasste die Liste, die Bearbeitung und den Abbruch in CrozzTube. [CrozzTube-ACP Benutzer](https://crozztube.local:8443/admin/users) · [WoltLab-ACP Benutzer](https://shr1nkr-qa.localhost/acp/index.php?user-list/)

**Seitennavigation in Album, Suche und Leuchtkasten.** Der live geprüfte AnkerGames-Katalog bietet „Zurück“ und „Weiter“ und nennt Seite zwei im Dokumenttitel. Der öffentliche WoltLab Plugin Store bietet nummerierte und benachbarte Seitenlinks ober- und unterhalb der Treffer. PortWatch hält das Aufklappelement bei der Watchlist und die Sortierung bei „The race“. In 4cms bleiben die nummerierten und benachbarten Links in den drei Ergebnisansichten erhalten. Nach dem Blättern beschreibt der Trefferbereich, der Hinweis zur abgelaufenen Suche oder der Leerzustand des Leuchtkastens die fokussierte Gruppe. In beiden Katalogen wurde der Wechsel zu Seite zwei geprüft. Dort lag der Fokus jeweils auf dem Dokument. [AnkerGames-Katalog](https://ankergames.net/games) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/file-list/) · [PortWatch](https://portwatch-vi.xyz/#watchlist)

**Leuchtkasten-Rückmeldung im Album.** Die angemeldete Subnautica-Detailseite bei AnkerGames platziert „Favorit“ bei den Aktionen des Eintrags. PortWatch platziert das Aufklappelement der Watchlist am benannten Abschnitt und den Status jeder Version im Bereich „The race“ an deren Namen. In 4cms steht das Ergebnis im Bildbereich des Albums. Bei einem sichtbaren Bild nennt die Rückmeldung den Titel und bietet einen Tastaturlink zur Karte. Die Rückmeldung nennt den Titel, wenn das veröffentlichte Bild auf dieser Albumseite weiterhin sichtbar ist. Der Vergleich erfasste die sichtbaren Bedienelemente und die Platzierung der Statusangaben. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch-Watchlist](https://portwatch-vi.xyz/#watchlist)

**Rückmeldung in der Leuchtkastensammlung.** AnkerGames zeigt im geöffneten Favoritenmenü der angemeldeten Detailansicht die möglichen Zustände beim Eintrag. Die PortWatch-Watchlist benennt ihre Liste und zeigt die Anzahl beim Aufklappelement. In 4cms steht die Rückmeldung bei der gespeicherten Sammlung. Die Adresse beschreibt die Seite, die nach der Aktion verfügbar bleibt. Der Referenzvergleich erfasste das Menü und die Listenanordnung. [AnkerGames-Detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch-Watchlist](https://portwatch-vi.xyz/#watchlist)

**E-Cards korrigieren und bestätigen.** Der Meldedialog im angemeldeten AnkerGames zeigt den ausgewählten Eintrag neben den Eingaben. PortWatch bindet „Report a test“ im Bereich „The race“ an den jeweiligen Eintrag. 4cms erhält den Bildkontext zwischen Verfassen, Vorschau und Korrektur. Fehlerlinks und Beleg nutzen native Fokusziele. Der Referenzvergleich erfasste das Formular und die Aktionen am Eintrag. [AnkerGames-Detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch](https://portwatch-vi.xyz/#race)

**Datum veröffentlichter Bilder.** Im live betrachteten CrozzTube-ACP steht das Veröffentlichungsdatum am Eintrag in „Content“. Die Bearbeiten-Aktion öffnet das Creator Studio. Die Medienliste des WoltLab-ACPs leitete zur Anmeldung weiter. In 4cms nennen die vorhandene Direkteingabe und die Filter ihre Zeitzone. Fehlerhinweise gehören zum jeweiligen Feld. Eine eigene Kalenderbedienung bleibt eine offene Idee. [CrozzTube-ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab-ACP Medien](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**Rückweg zur Startseitenvorschau.** Die angemeldete Detailansicht von AnkerGames bietet eigene Links für Startseite, Katalog und Genre. PortWatch verlinkt benannte Positionen auf seiner langen Startseite. 4cms verbindet beide Prinzipien mit einem beschrifteten Rückweg zum konkreten Vorschaubild und der bisherigen Navigation durch das Album. Der Vergleich erfasste die öffentliche Detailansicht und die Abschnittsnavigation. [AnkerGames-Detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch](https://portwatch-vi.xyz/#race)

Jeweils einen vollständigen Ablauf bearbeiten. Wenn derselbe Ablauf öffentliche Ansichten und ACP-Einstellungen berührt, gehören beide in dasselbe Arbeitspaket. Kleine Änderungen zuerst umsetzen, wenn sie einen Ablauf freigeben oder ein wiederverwendbares Muster schaffen. Größere Arbeiten folgen ihren Abhängigkeiten. Hinweise zu anderen Funktionen bleiben hier für deren eigene Prüfung festgehalten.

Für jede Aktion im folgenden Verzeichnis bleibt die gestalterische Prüfung zunächst offen. Auflisten, Anlegen, Bearbeiten, Bestätigen, Abbrechen und Fehlerkorrektur getrennt dokumentieren, auch wenn dieselbe Seite dafür zuständig ist. Änderungen am gemeinsamen Layout oder erfolgreiche Seitenaufrufe lassen diese Prüfungen offen. Dialoge, Menüs, unterschiedliche Berechtigungen, Plugins, Einrichtung und eigenständige Hinweise gehören dazu.

Je Aktion die Aufgabe des Nutzers, die tatsächlich betrachtete Referenzansicht und deren Bedienung festhalten. Begründen, was zu 4cms passt und was entfällt. Ergebnis und Rückweg auf Desktop und Mobilgerät vergleichen. Stand, beobachtete Zustände, Nachweise und offene Probleme in der Übergabe festhalten. Lokale Screenshots privat halten. Fehlt ein notwendiger Vergleich, die Entscheidung offenlassen und grundlegende Umgestaltungen mit dem Eigentümer abstimmen.

Für die Kategoriehierarchie verbindet die Liste die Griffe aus dem WoltLab-ACP mit der Trennung von Seiten- und Eintragsaktionen aus CrozzTube. Die Positionswahl ergänzt das Ziehen für Tastatur und Touch. Auf der Bildseite stehen Bewertung und Diskussion wie bei der Detailansicht von AnkerGames nahe am Titel. Die knappe Zusammenfassung greift die Gewichtung von PortWatch auf. Die kompaktere Rangliste bleibt erhalten. Bei weiteren Ansichten einzeln prüfen, ob Bildvergleich Kacheln, exakter Wertevergleich eine Liste oder selten benötigte Details einen aufklappbaren Abschnitt erfordern. Fehler und Hauptaktionen müssen erreichbar bleiben.

Prüfe jede Ansicht in Frontend und ACP zuerst aus Nutzersicht. Titel und aktueller Umfang, Ergebnis oder Zustand sowie die wichtigste nächste Aktion müssen auf den ersten Blick erkennbar sein. Lege Vergleichsinformationen an einheitliche Stellen. Ordne Nebenaktionen dem betroffenen Eintrag zu und halte sie bei Tastaturbedienung und auf schmalen Bildschirmen erreichbar. Prüfe die tatsächliche Darstellung vor und nach Änderungen in befüllten, leeren und eingeschränkten Zuständen.

Bedienelemente nach Datentyp und Aktion wählen. Mehrzeilige Felder eignen sich für freie Beschreibungen, beschriftete Auswahlen für klar unterscheidbare Werte und Schieberegler für begrenzte Bereiche, in denen eine ungefähre Wahl genügt. Wenn Genauigkeit wichtig ist, ein direktes Eingabefeld anbieten. Statustexte sichtbar halten, wenn Farben oder Symbole eine Bedeutung tragen.

**ACP-Einstellungssuche.** Die Website-Konfiguration im CrozzTube-ACP gruppiert Felder unter sichtbaren Überschriften wie „Branding“ und „Typography“. Die globale Suche steht separat. Auf der betrachteten Konfigurationsseite gibt es keine entsprechende Feldsuche. Die WoltLab-ACP-Adresse führte zur Anmeldung. Der Vergleich der geschützten Einstellungen bleibt offen. Bei der Tastaturbedienung folgt 4cms der vorhandenen ACP-Seitensuche. Der Treffer nennt weiterhin seinen Abschnitt und öffnet das Feld im selben oder in einem anderen Abschnitt. Browsertests decken 320 und 1080 Pixel ab. [CrozzTube-ACP](https://crozztube.local:8443/admin/website-configuration) · [WoltLab-ACP](https://shr1nkr-qa.localhost/acp/)

**Zeitpunkte im ACP-Editor.** Der angemeldete WoltLab-Artikel-Editor wurde unter `article-add/` geprüft. Das Datumsfeld verwendet `datetime-local`, kombiniert Kalender und Uhrzeit und bietet eine eigene Browser-Schaltfläche für die Auswahl. Nach dem Anklicken und Schließen blieben der Wert und der Artikelentwurf erhalten. 4cms verwendet die kombinierte Eingabe für veröffentlichte und wartende Bilder, Kommentare und bearbeitbare Kontozeitpunkte. Sekunden erhalten die Genauigkeit vorhandener Werte. Listenfilter verwenden Kalendertage. Das entsprechende CrozzTube-Formular war in den geöffneten Tabs nicht verfügbar. [WoltLab-Artikel-Editor](https://shr1nkr-qa.localhost/acp/index.php?article-add/&isMultilingual=0)

**Datumseingabe im ACP · gemeinsame Durchsicht.** Am 5. Dezember 2026 zeigte das angemeldete WoltLab-ACP native Felder für Datum und Uhrzeit. Der Medienfilter verwendet sie für Upload und letzten Download, der Benutzerfilter für Registrierung und letzte Aktivität. Beide Grenzen sind getrennt beschriftet. WoltLab bietet auch eine Variante für reine Kalendertage. Im früher geprüften CrozzTube-ACP lagen zwei reine Upload-Datumsgrenzen unter „More Filters“. [WoltLab-Medien](https://shr1nkr-qa.localhost/acp/index.php?media-list/) · [WoltLab-Benutzer](https://shr1nkr-qa.localhost/acp/index.php?user-list/) · [WoltLab-Tagesfilter](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/view/filter/DateFilter.class.php) · [CrozzTube-ACP](https://crozztube.local:8443/admin/content)

Die 4cms-Listen für Bilder, Kommentare und Benutzer prüfen und vergleichen Datumsangaben jeweils separat. Reine Datumsobergrenzen schließen derzeit den gewählten Tag aus. Bilder verwenden den Galerieversatz. Kommentare und Benutzerfilter rechnen über die Datenbanksitzung um. Der Vorschlag für Bilder und Kommentare ist ein optionaler Kalendertagesbereich unter den vorhandenen erweiterten Filtern. Eine Uhrzeit ist dort sinnvoll, wo der Ablauf Ereignisse innerhalb eines Tages unterscheiden muss. In den berechtigten Bild- und Kommentarformularen bleiben vorhandene genaue Zeitpunkte einschließlich unveränderter Rückübernahme erhalten. Für die Registrierung eignet sich standardmäßig ein Tagesfilter. Die letzte Aktivität ist separat zu bewerten, weil kurze Zeitfenster nützlich sein können. Reine Zeitstempelanzeigen brauchen kein Eingabefeld. Das geplante Refactoring vereinheitlicht Eingabeprüfung, Feldfehler und Bereichsgrenzen mit ausdrücklich verwendeter Zeitzone. Bestehende Filterlinks und gespeicherte Zeitpunkte bleiben verwendbar. Zeitumstellungen gehören in die Tests, die Regeln beim Speichern bleiben von der Filterlogik getrennt. Die Bild- und Kommentarliste verwenden jetzt die Variante für Kalendertage. Bestehende Kommentarfilter mit Uhrzeit behalten die Datenbank-Zeitzone, die bei diesen Feldern genannt wird. Zeitstempel werden weiterhin im jeweiligen Editor bearbeitet. Die Benutzerliste gruppiert nun Registrierung und letzte Aktivität getrennt unter den erweiterten Filtern. Beide verwenden den gemeinsamen Kalendertagesbereich. Bereits in der Suchsitzung gespeicherte genaue Uhrzeiten behalten die Datenbank-Zeitzone.

**Gemeinsame Durchsicht · Tags bei Bildern**

**Live-Vergleich im ACP.** Am 5. Dezember 2026 zeigte das angemeldete WoltLab-ACP eine Tag-Tabelle mit sortierbaren Verwendungen, Sammelaktionen und einer Schaltfläche zum separaten Formular mit Name und Synonymen. Unter den geöffneten Tabs war kein angemeldetes WordPress-ACP. Dessen offizielle Dokumentation zeigt Anlage und Liste auf derselben Seite. In 4cms führt ein einzelner Menüpunkt zur Übersicht. Über der Liste steht ein kompaktes Formular zum Anlegen oder zur Vorschau einer Umbenennung. Die gefilterten Zeilen bleiben sichtbar. Die Bildanzahl verlinkt weiterhin die exakte Bilderliste. Der frühere Live-Vergleich des CrozzTube-ACP-Editors bleibt die Referenz für die Gestaltung des Medienformulars. [WoltLab-Liste](https://shr1nkr-qa.localhost/acp/index.php?tag-list/) · [WordPress-Tag-Verwaltung](https://wordpress.org/documentation/article/posts-tags-screen/) · [CrozzTube-ACP](https://crozztube.local:8443/admin/content)

**Zentrale Tag-Verwaltung · lokal umgesetzt, Abnahme ausstehend.** WoltLab 6.3 ist die Referenz für die durchsuchbare Liste, Nutzungslinks, Eingabevorschläge und zentrales Umbenennen. Im CrozzTube-ACP steht das Tag-Feld bei Titel und Beschreibung mit sichtbaren Grenzwerten. 4cms behält diese Platzierung in den Medienformularen und verwendet das bestehende Chip-Feld. In der ACP-Bibliothek führt jede positive Nutzungszahl zum exakten Bilderfilter. Die Vorschau der Umbenennung unterscheidet Bilder in der Bibliothek und in der Freigabe. Der veröffentlichte Tag behält beim Umbenennen seine ID. Der Live-Editor von CrozzTube und der WoltLab-Quellcode wurden geprüft. Die angemeldete WoltLab-Ansicht bleibt ungeprüft. [WoltLab-Tag-Liste](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/gridView/admin/TagGridView.class.php) · [WoltLab-Bearbeitungsformular](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/acp/form/TagAddForm.class.php) · [CrozzTube-ACP Content](https://crozztube.local:8443/admin/content)

1. **Eingeben und entfernen · bestehende Umsetzung beibehalten.** Der Eigentümer hat die Eingabe ausprobiert und am 4. Dezember 2026 bestätigt. Die Chips bleiben einzeln entfernbar. Enter oder Komma schließt ein Stichwort ab. Leerzeichen erhalten Begriffe wie „Blaue Stunde“. Chromium bestätigte die Eingabe bei veröffentlichten und wartenden Bildern im ACP, bei der Stapelanlage, beim Galerie-Upload und beim Bearbeiten eigener Bilder bei 320, 918 und 1440 Pixeln. Beim Galerie-Upload funktionierte auch das Kommafeld mit deaktiviertem JavaScript. Die Browserprüfungen speicherten keine Medienänderungen.
2. **Darstellung auf der Detailseite · der Eigentümer hat die lokale Ansicht am 4. Dezember 2026 bestätigt.** Am Ende der Bildinfos stehen bis zu drei kurze, unterschiedliche Tags. Wenn eine Vorschau sichtbar ist, nennt das Aufklappelement die Anzahl der übrigen Tags. Es funktioniert auch ohne Skripte. AnkerGames gruppiert Genre-Links nach Kurzbeschreibung und Eckdaten. Die geöffnete PortWatch-Watchlist nennt die Anzahl, bevor sie weitere Einträge zeigt. 4cms nutzt diese Prinzipien für die nachrangigen Links eines Mediums. [AnkerGames-Detailseite](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch](https://portwatch-vi.xyz/#watchlist)
3. **Suche von der Detailseite · lokal umgesetzt.** Ein Tag öffnet die Trefferliste für den vollständigen zugewiesenen Tag. Der aktive Tag bleibt sichtbar und wird beim Filtern und beim Rückweg aus einer Mediendetailseite beibehalten.

**Bezeichnung · lokal umgesetzt.** In der Galerie und im ACP heißen zugewiesene Medien-Stichwörter „Tags“. Die sichtbare Bezeichnung betrifft Upload, Bearbeitung, Moderation, Filter und Suche. Eingebettete IPTC-Schlüsselwörter sind Metadaten der Quelldatei. Für die Textänderung ist keine Datenmigration nötig.

**WoltLab-Vergleich.** Das 6.3-Core-Template zeigt eine eigene Liste für getaggte Inhalte und bietet einen Wechsel zwischen Inhaltstypen mit Trefferzahlen. Das Datenbank-Handbuch dokumentiert getrennte Optionen für die Vergabe und Anzeige von Tags. In 4cms öffnen Tags auf der Detailseite bereits eine Liste der Medien mit genau diesem zugewiesenen Tag. Den Wechsel zwischen Inhaltstypen prüfen, sobald mehrere Typen gemeinsam durchsuchbar sind. Der geöffnete WoltLab-Tab war für diesen Chat nicht erreichbar. Die genaue Position auf der WoltLab-Detailseite ist daher noch ungeprüft. [Template für getaggte Inhalte](https://github.com/WoltLab/WCF/blob/6.3/com.woltlab.wcf/templates/taggedListView.tpl) · [WoltLab-Handbuch zu Datenbanken](https://manual.woltlab.com/de/wsdb-databases/)

**Gemeinsame Durchsicht · zentrale Tag-Verwaltung.** Der Quellcode des WoltLab-6.3-ACP zeigt eine durchsuchbare, sortierbare Tag-Liste mit Nutzungszahl, Sprache und Synonymen. Nutzungszahlen über null verlinken auf die zugehörigen Inhalte. Das Eingabefeld schlägt vorhandene Tags vor. Das lokale ACP öffnete am 5. Dezember 2026 die Anmeldung. Die Ansicht nach der Anmeldung bleibt offen. Der Eigentümer hat Übersicht, Vorschläge und globales Umbenennen mit stabilen IDs zur Umsetzung freigegeben. Synonyme bleiben ein eigener Funktionsvorschlag. [WoltLab-Tag-Liste](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/gridView/admin/TagGridView.class.php) · [WoltLab-Tag-Eingabe](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/acp/templates/tagInput.tpl) · [WoltLab-Tag-Vorschläge](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/data/tag/TagAction.class.php)

**Erneuter Vergleich im Browser.** Über die aktuelle Tabliste ließen sich der öffentliche WoltLab Plugin-Store und die AnkerGames-Detailseite zu Hela im angemeldeten Zustand öffnen. Die früher geteilten Tabverweise hatten zuvor einen Fehler geliefert. Bei Hela folgen die Genre-Links nach Kurzbeschreibung und Eckdaten, unterhalb von Titel und Aktionen. Jedes Genre führt zur passenden Katalogansicht. 4cms bündelt die Tag-Links am Ende der Medieninfos. Der Vergleich mit dem lokalen WoltLab-ACP bleibt offen, bis sein Tab wieder verfügbar ist. [AnkerGames-Detailseite](https://ankergames.net/game/hela-of-mice-magic)

**Eingabe beim Bearbeiten · lokal umgesetzt.** Bestehende Tags und Texteingabe stehen in einem Feld. Einen Tag mit Maus, Touch oder Pfeil links und Enter auswählen. Text direkt ändern und mit Enter oder Komma übernehmen. Leerer Text entfernt den alten Tag erst nach ausdrücklicher Bestätigung. Escape bricht die laufende Bearbeitung ab. Das native Kommafeld bleibt ohne Skripte verfügbar.

**Gemeinsame Durchsicht · Vorschläge im Tag-Feld.** Der Quellcode von WoltLab 6.3 verbindet das Tag-Feld mit einer serverseitigen Suche nach dem Anfang des Tagnamens. Der Endpunkt prüft die Berechtigung zur Anzeige von Tags, unterstützt Ausschlüsse und einen optionalen Sprachfilter und liefert höchstens fünf Treffer. 4cms zeigt Vorschläge ab zwei Zeichen unter dem bestehenden Feld. Bereits ausgewählte Tags fehlen in der Vorschlagsliste. Die Auswahl funktioniert per Tastatur, Maus und Touch. Enter oder Komma übernimmt freie Eingaben, Leerzeichen bleiben Teil des Namens. In Galerieformularen stammen Vorschläge aus sichtbaren veröffentlichten Medien und beachten die Kategorie- und Bildberechtigungen. Die angemeldete WoltLab-Ansicht ist noch ungeprüft. [WoltLab-Tag-Feld](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/acp/templates/tagInput.tpl) · [WoltLab-Vorschläge](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/data/tag/TagAction.class.php)

**Taggenaue Navigation · Prüfung der aktuellen Suche.** Der Textsuchindex lässt kurze Begriffe wie „KI“, reservierte Wörter wie „und“ und Begriffe oberhalb seiner Längengrenze aus. „Größe“ und „Groesse“ landen im selben Indexeintrag. Der vorhandene Filter „Nur Tags“ verwendet diesen Index. Der direkte Tag-Link sucht nach vollständigen zugewiesenen Tags. Die lokalen Prüfungen decken reine Titeltreffer, überlappende Tags, mehrteilige Tags, Satzzeichen, kurze und lange Tags, die Sichtbarkeit der Medien, das Blättern und den Rückweg aus der Detailseite ab.

**Gemeinsame Durchsicht · Tags einheitlich auswerten.** Eine lesende Probe in der bestehenden Entwicklung mit PHP 8.5.13 und MariaDB 10.11 verglich anhand synthetischer Beispiele die Aufbereitung im Eingabefeld, den ACP-Filter, die Tag-Zählung und die exakte Galeriesuche. Das Formular wurde dabei nicht im Browser abgesendet. Die Auswertung stimmt bei leeren Einträgen, geschützten Leerzeichen, mehrteiligen Tags und beim Tag `0` überein. Zwei unsichtbare Zeichen werden unterschiedlich behandelt. Der Parser des Eingabefelds entfernt U+FEFF am Rand. PHP und MariaDB behalten es als Teil des Tags. Bei U+0085 entfernen PHP und MariaDB das Zeichen. Der Parser des Eingabefelds behält es. Keines der beiden Zeichen kam in den 25 Bildern oder im einen offenen Upload der aktuellen Demo vor. Die bestehende ACP-Zählung zählt doppelte Vorkommen pro Medium einmal. Wenn die Tag-Übersicht umgesetzt wird, legen wir zuvor die gemeinsame Auswertung für Eingabe, Zählung und exakte Treffer fest. Die Prüfung hat keine gespeicherten Werte geändert. Nachweise unter `.local/evidence/tag-management-consistency-*`.

**Gemeinsame Durchsicht · Demo-Zahlen und Ziel des Nutzungslinks.** In der aktuellen ACP-Bilderliste stehen 25 Medien. Zwei davon haben zusammen acht unterschiedliche Tags. Der offene Upload hat keine Tags. Die lesende Auswertung zählt jedes Medium pro Tag einmal. Die exakte Galeriesuche nach „Geometrie“ meldete als Gast zwei Treffer. In der Demo lieferten beide Varianten dieselben Zählwerte für alle acht Tags. Der bestehende ACP-Filter „Tags enthält“ erfasst auch Teile längerer Tags. Das synthetische Beispiel „Geometrie in Farbe“ zeigt, warum die vorgeschlagene Nutzungszahl auf einen exakten Filter führen sollte. Die vorgeschlagene erste Übersicht zählt Einträge aus derselben Bilderliste, zu der sie führt. Offene Uploads bleiben im eigenen Ablauf der Warteschlange. Nachweise unter `.local/evidence/tag-management-demo-overview.*`.

Der Vorschlag zur Eingabe stammt aus der [Ideenliste](IDEEN.md). Vor der Planung einer Umsetzung je Punkt die Entscheidung des Eigentümers und den Grund festhalten.

**Nach einem fehlgeschlagenen Galerie-Download weiterkommen**

Die live geprüfte Subnautica-Detailseite bei AnkerGames platziert den Download bei den Aktionen des Eintrags und zeigt den Katalogpfad darüber. Im Bereich „The race“ von PortWatch sind Meldung und Statistik der jeweiligen Version zugeordnet. In 4cms führt ein fehlgeschlagener Download zurück zur Detailseite, solange das Medium sichtbar bleibt. Ist es nicht verfügbar, führt der Link zur geprüften Ursprungsliste oder zur Galerie, falls der Einstieg fehlt. Beim ZIP-Fehler bleibt die Leuchtkastenseite erhalten. Der Referenzvergleich erfasste die sichtbaren Einstiegsaktionen. Die Download-Fehlerzustände der Referenzen bleiben offen. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Galeriesuche · Kopfzeile und direkte Bildvorschläge**

Im öffentlichen WoltLab Plugin-Store öffnet die Lupe das Feld an der Kopfzeile und setzt den Fokus hinein. „Kalender“ öffnete die Trefferseite mit unveränderter Eingabe und ausklappbaren Filtern. Im geöffneten Subnautica-Tab von AnkerGames zeigte „Subnaut“ drei Titellinks und den Zugang zu allen Treffern. Ein erfundener Begriff führte zum erklärten Leerzustand. Die PortWatch-Rangliste aktualisierte ihren Bereich nach Auswahl des Linux-Filters. In 4cms lieferte „Gewebe“ ein Bild und der exakte Tag „Geometrie“ zwei Bilder. Mit dem zusätzlichen Album „Nachtlicht“ gab es keine Treffer. „Alle Alben“ stellte beide Tag-Treffer wieder her. Die Kopfzeile öffnet jetzt ein kompaktes Suchfeld mit maximal fünf sichtbaren Treffern zum Titelanfang sowie den vorhandenen Albumvorschlägen. Enter im Suchfeld öffnet alle Ergebnisse. Aktive Album- und Tag-Filter lassen sich unter der Trefferüberschrift einzeln entfernen, auch bei null Treffern. Kriterien, Seitengröße und Ansicht bleiben erhalten und die Liste beginnt wieder auf Seite eins. Das letzte Kriterium führt zurück zum fokussierten Suchfeld. [WoltLab Plugin-Store](https://www.woltlab.com/pluginstore/) · [WoltLab-Quellcode der Kopfzeile](https://github.com/WoltLab/WCF/blob/6.3/com.woltlab.wcf/templates/pageHeaderSearch.tpl) · [AnkerGames](https://ankergames.net/game/subnautica) · [PortWatch](https://portwatch-vi.xyz/#race)

**Galeriesuche · einen aktiven Filter entfernen**

Auf der Subnautica-Detailseite von AnkerGames ließ sich der Schnellfilter für schriftliche Rezensionen aus- und wieder einschalten. In der PortWatch-Rangliste wechselte der Linux-Filter beim Einschalten in den gedrückten Zustand und ließ sich mit derselben Aktion wieder lösen. Beide Referenzen halten die Filter bei der Liste. In 4cms entfernen die Schaltflächen für Album und Tag unter der Trefferzahl jeweils genau ein Kriterium. In der Demo blieben Suchwort und Suchfeld beim Entfernen des Tags erhalten. Das Entfernen von „Nachtlicht“ stellte einen Treffer wieder her. Beim Wechsel von Seite zwei auf Seite eins blieben Größe und Listenansicht erhalten. Nach dem letzten Filter erhielt das Suchfeld den Fokus. [AnkerGames-Rezensionen](https://ankergames.net/game/subnautica#reviews-section) · [PortWatch-Rangliste](https://portwatch-vi.xyz/#race)

**Galeriesuche · leere Ergebnisse korrigieren**

AnkerGames trennt die direkte Suche nach Titel oder Steam-ID von der Filteraktion. Das Firmenverzeichnis zeigt die Kriterien vor der Trefferliste. Der WoltLab Plugin-Store nennt den Suchbereich. Die PortWatch-Dokumentation ordnet den Status dem jeweiligen Eintrag zu. In 4cms zeigt die Suche die Kriterien vor den Treffern und öffnet dasselbe Formular, wenn eine Korrektur möglich ist. In Profilsuchen lassen sich aktive Filter für dasselbe Konto zurücksetzen. Die Albumauswahl folgt den ACP-Kategorieberechtigungen. Der Vergleich mit der Live-Ansicht von PortWatch und den Leerzuständen der Referenzen steht aus. [AnkerGames-Suche](https://ankergames.net/) · [AnkerGames-Verzeichnis](https://ankergames.net/companies) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/) · [PortWatch-Dokumentation](https://github.com/4lwayz/portwatch-vi)

Die live geprüfte AnkerGames-Schnellsuche setzt den Fokus ins Suchfeld und bietet einen eigenen Filterlink. PortWatch zeigt die Sortierung bei der betroffenen Liste. In 4cms öffnet sich die erweiterte Suche am Suchfeld. Nach dem Absenden erhält die Ergebnisgruppe den Fokus. Gibt es keine Treffer, ist der Hinweis mit diesem Fokusziel verknüpft, und die Filter bleiben geöffnet. Der Fokus nach dem Absenden in den Referenzen bleibt ungeprüft. [AnkerGames](https://ankergames.net/game/subnautica) · [PortWatch](https://portwatch-vi.xyz/#watchlist)

**Lightbox · Rückmeldung und gespeicherte Medien öffnen**

Die öffentliche AnkerGames-Detailseite platziert die Favoritenaktion bei den Aktionen des Eintrags. Die PortWatch-Dokumentation ordnet Änderungen dem jeweiligen Eintrag zu. In 4cms gehört die Rückmeldung zur ursprünglichen Galerieseite. Nach dem Hinzufügen führt ein Link zur Lightbox. Wer in einem anderen Tab weiterarbeitet, kann die erste Rückmeldung weiterhin auf ihrer Zielseite abrufen. Für das Speichern gelten die aktuellen Kategorieberechtigungen. Die angemeldete Favoritenaktion in der Referenz und die Live-Ansicht von PortWatch bleiben ungeprüft. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch-Dokumentation](https://github.com/4lwayz/portwatch-vi)

**ACP-Bildlöschung · Umfang und Rückweg.** Das Zeilenmenü der live betrachteten CrozzTube-ACP-Ansicht „Content“ führt Löschen nach Bearbeiten und den Sichtbarkeitsaktionen auf. Die WoltLab-ACP-Medienliste führte zur Anmeldung. In 4cms stehen Gesamtsummen vor den namentlich aufgeführten Einträgen. Die Abhängigkeiten und Dateiauswahl bleiben sichtbar. Abbrechen führt zur passenden Zeile oder Liste. Nach dem Löschen erhält zuerst die Bestätigung den Fokus. Bestätigung und Auswirkungen in den Referenzen bleiben ungeprüft. [CrozzTube-ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab-ACP Medien](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**ACP-Bildeditor · ungültige Eingaben.** Im live betrachteten CrozzTube-ACP-Editor „Edit Video“ stehen die Beschriftungen für Titel, Beschreibung und Tags an den Feldern. Dort sind auch Pflichtfeld und Längenangaben sichtbar. Die WoltLab-ACP-Medienroute führte zur Anmeldung. In 4cms stehen die Fehlerhinweise weiter an den Feldern. Dieselben Beschriftungen führen aus der fokussierten Fehlerübersicht dorthin. Der angemeldete WoltLab-Editor und abgelehnte Speicherungen in den Referenzen bleiben im Vergleich offen. [CrozzTube-ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab-ACP Medien](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**ACP-Bildeditor · Speicherbestätigung und Rückweg.** Die Zeilenaktion in der live betrachteten CrozzTube-ACP-Ansicht „Content“ öffnet eine eigene Seite „Edit Video“ mit „Save changes“. Der Vergleich erfasste den Ablauf bis zur Schaltfläche. Die WoltLab-Medienroute führte zur Anmeldung. Nach einem Speichervorgang bleibt der 4cms-Editor offen und fokussiert die Bestätigung für genau diesen Vorgang. Daneben steht der Rückweg zur ursprünglichen Zeile oder zum Stapel. Der angemeldete Vergleich mit WoltLab bleibt offen. [CrozzTube-ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab-ACP Medien](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**ACP-Medienliste · Fokus nach der Suche.** Die befüllte CrozzTube-ACP-Ansicht „Content“ bündelt die Hauptfilter oben und zeigt dort einen Zähler für den angezeigten Trefferbereich neben der Seitennavigation. Der Aufruf der WoltLab-Medienliste führte zur Anmeldung. Die früheren Beobachtungen erfassen dort die gruppierten Medienfilter. In 4cms steht die Trefferzahl direkt über der Liste. Die native Navigation fokussiert sie oder den passenden Leer- oder Fehlerhinweis. Der angemeldete WoltLab-Vergleich nach dem Filtern bleibt offen. [CrozzTube-ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab-ACP Medien](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**ACP-Medienliste · angewendete Filter.** CrozzTube platziert im ACP die Hauptfilter bei der Inhaltsliste. Im Quelltext liegen erweiterte Felder hinter „More Filters“. Die ACP-Medienansicht von WoltLab erzeugt über ihre gemeinsame Rasteransicht die Beschriftung und den Wert aktiver Filter. 4cms platziert entfernbare Filter nach der Ergebnisüberschrift, führt die Sortierung separat und öffnet erweiterte Felder bei Eingabefehlern. Der sichtbare 4cms-Tab war abgemeldet. Die gefüllte und die leere Ansicht wurden deshalb in einer isolierten ACP-Instanz geprüft. Der angemeldete WoltLab-Referenzzustand bleibt offen. [CrozzTube-ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab-ACP Medien](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**ACP-Medienliste · Rasterkarten mit langen Bezeichnungen erfassen**

Die live betrachtete CrozzTube-ACP-Medienliste hält die Aktionen beim jeweiligen Eintrag und verwendet kompakte Zusammenfassungen neben langen Titeln. Die WoltLab-ACP-Medienliste öffnete ihre Anmeldeseite. 4cms behält seine beiden Ansichten und richtet Status und Fakten nebeneinanderliegender Rasterkarten aneinander aus. Die vollständigen Bezeichnungen brechen innerhalb der Karte und in den aufklappbaren Dateiangaben um. Die Ansichten nach der WoltLab-Anmeldung bleiben ungeprüft. [CrozzTube-ACP Inhalte](https://crozztube.local:8443/admin/content) · [WoltLab-ACP Medien](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**Native Albumauswahl · vollständige Pfade.** Die live betrachtete Detailseite von AnkerGames zeigt den Katalogpfad im Navigationspfad. PortWatch stellt im Bereich „The race“ eine beschriftete Auswahl neben die Filter. In 4cms enthält jede Option im vorhandenen nativen Auswahlfeld die sichtbaren Oberkategorien. Damit bleiben beide Küstenlicht-Alben auch ohne Skripte unterscheidbar. Menü und Auswahl berücksichtigen dieselbe Kategoriesichtbarkeit. [AnkerGames-Detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch-Rangliste](https://portwatch-vi.xyz/#race)

**Albumvorschläge · Tastaturbedienung.** Die live betrachtete Schnellsuche bei AnkerGames zeigt eine kurze Liste beschrifteter Ziele und einen separaten Link zu allen Ergebnissen. PortWatch stellt die Auswahl des Geltungsbereichs im Bereich „The race“ über die Liste. 4cms verwendet im Menüfilter und im Suchdialog vorhandene Albumlinks mit Elternpfaden. Die Pfeiltasten führen vom Feld in die Liste und zurück. Die vollständige Galeriesuche bleibt direkt aus dem Suchfeld erreichbar. [AnkerGames-Detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch-Rangliste](https://portwatch-vi.xyz/#race)

**Bilddiskussion · zurück zum Medientitel.** Das angemeldete Hela-Detail bei AnkerGames zeigt die Kommentare auf derselben Seite wie das Medium und bietet einen allgemeinen Sprung nach oben. PortWatch benennt und verlinkt den Ranglistenabschnitt „The race“ am Anfang seiner langen Startseite. In 4cms führt die Kommentarzahl zur Diskussion. Dort führt ein beschrifteter Rücklink zum Titel desselben Mediums und setzt den Fokus darauf. Beide Links erhalten Sprache und Katalogkontext. [AnkerGames-Detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch](https://portwatch-vi.xyz/#race)

In der 4cms-Demo wurde „Signal in Senfgelb“ von der Bilddetailseite aus gemerkt, über den Link in der Bestätigung wiedergefunden und an seiner Karte einzeln entfernt. „Serpentinen im Abendlicht“ blieb in der Sammlung. Die deutsche Oberfläche wechselt zwischen „Lightbox“ und „Leuchtkasten“. Unterschiedlich lange Angaben setzen die Entfernen-Schaltflächen auf verschiedene Höhen. Die Sammlung zeigte den vorhandenen ZIP-Link. Im Durchlauf wurde kein Download ausgelöst.

Im angemeldeten Subnautica-Detail bei AnkerGames zeigte das geöffnete Menü den Eintrag „Sammlungen“. Die Favoritenaktion steht am Spiel. Bei PortWatch unter `/#watchlist` öffnete „Show 26 projects“ die Watchlist-Tabelle. Die beiden Referenzen zeigen die Platzierung einer Aktion am Eintrag und den Zugang zu einer Liste. Private Sammlungen und ihren ZIP-Export haben wir in den Referenzen nicht vorgeführt. In 4cms öffnet der Menülink die Merkliste. Die Entfernen-Aktionen passen zur Größe der Karten. Die ZIP-Aktion nennt den geprüften lokalen Umfang. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch-Watchlist](https://portwatch-vi.xyz/#watchlist) · [Prüfnachweise](PROJECT-STATUS.de.md#merkliste-und-zip-anzahl)

**Vorschaubilder · beim Upload und bei manueller Reparatur**

In der Demo auf Revision `c453adf` waren automatische Vorschaubilder mit GD, proportionaler Verkleinerung auf 100 Pixel und Qualität 75 aktiviert. Der Galerie-Upload erzeugt beim unterstützten lokalen JPEG-, GIF- oder PNG-Upload eine Vorschau, wenn keine eigene Vorschau mitgegeben wird. Bei ausstehender Freigabe nutzt er den Zwischenordner. Der Durchlauf prüfte Upload-Einstellungen und Quellcode. Dabei wurde kein zusätzliches Bild hochgeladen.

Ein leerer beschreibbarer Vorschauordner ersetzte vorübergehend den Ordner der Kategorie in der bestehenden Demo. Passstraßen zeigte einen Platzhalter für „Serpentinen im Abendlicht“. Der Auto-Thumbnailer unter `admin/thumbnailer.php?action=checkthumbnails&cat_id=7` bot das eine geeignete Bild an. Nach der proportionalen Erzeugung mit 100 Pixeln und Qualität 75 erschien „Fertig!“. Die Galerie lud das separate JPEG `thumb-6-4f03e2df7a2d7716.jpg` mit 100 × 66 Pixeln aus `data/thumbnails/7/`. Nach Wiederherstellung der ursprünglichen Zuordnung und des schreibgeschützten Ordners waren Original und bestehende Vorschau bytegleich. Lokale Aufnahmen liegen unter `.local/evidence/thumb-walkthrough-*.png`. Die erste Testabfrage erwartete einen anderen Meldungstext. Datei, Datenbankzuordnung und Darstellung wurden separat bestätigt.

Für die Überarbeitung öffnete die angemeldete WoltLab-Medienliste unter `media-list/` ihren Filterdialog. Die Liste war leer. Der Vergleich mit befüllten Medienzeilen bleibt offen. In CrozzTube Content ließen sich zusätzliche Filter öffnen. „Upload Content“ führte zum Videoformular mit eigener Thumbnail-Aktion. Die betrachteten CrozzTube-Ansichten zeigten keine entsprechende Vorschau-Reparatur. In 4cms stehen fehlende Vorschauen im Prüfbericht zuerst, übersprungene Einträge nennen den Grund, und die Standardaktion zeigt die Vorgaben neben ihrem Button. Einmalige Sonderoptionen bleiben eingeklappt. [WoltLab-ACP Medien](https://shr1nkr-qa.localhost/acp/index.php?media-list/) · [CrozzTube-ACP Inhalt](https://crozztube.local:8443/admin/content) · [Prüfnachweise](PROJECT-STATUS.de.md#fehlende-vorschaubilder-reparieren)

**Serverimport · Registrierung und Bildverarbeitung prüfen.**

Auf Revision `34dac02` prüfte der moderne ACP-Einstieg `admin/checkimages.php` den Ordner des WebP-Demoalbums. Er zeigte eine auswählbare PNG-Datei, zwei bereits registrierte Bilder und eine defekte Datei als „Nicht unterstützt“. Der Bildtitel war änderbar. Der Link zu den klassischen Importwerkzeugen übernahm die Kategorie. Nach „Prüfen“ waren die automatische Größenänderung und die Thumbnail-Erzeugung vorausgewählt. Die Option zur Kopie des größeren Bildes war ausgeschaltet. IPTC-Titel, Beschreibung, Stichwörter und Datum hatten eigene Auswahlfelder. Der Vergleich endete vor dem Registrieren. Die Testdateien wurden aus dem Ordner entfernt. Nachweise unter .local/evidence/server-import-next-live.log und .local/evidence/server-import-next-{preview,classic}.png.

In WoltLabs ACP führte die Suche zum Datenimport. Dort war keine Datenquelle verfügbar. CrozzTube Content öffnete „Mass Import“ mit URL-Eingabe, Stapelgröße und vorausgewählter Duplikatprüfung. Der Dialog wurde abgebrochen. Der CrozzTube-Einstieg betrifft Videobeiträge. Ein vergleichbarer Import bereits lokal abgelegter Bilder blieb in beiden Referenzen offen. In 4cms stehen als nächste Entscheidung der sichtbare Vorschaubild-Status, die optionale Erzeugung fehlender Vorschauen und der Abstand zur Originalwartung zur Besprechung.

Die beschlossene Änderung ergänzt den Vorschaustatus je auswählbarer Datei und die vorausgewählte Erzeugung. In der Live-Demo wurden fehlende, mitgelieferte und abgewählte Vorschauen über das moderne Formular geprüft. Das Album lieferte zusätzlich die WebP-Variante. Die klassische Ansicht bietet weiterhin IPTC- und Vorschaueinstellungen. Bearbeiten von Originalen gehört zur Wartungsaktion. [Prüfung](PROJECT-STATUS.de.md#vorschaubilder-beim-serverimport)

### Kommentarformular in der Galerie

In der bestehenden Demo mit Revision `847dae4` zeigte die deutsche Detailseite `details.php?image_id=13&l=deutsch#comments` zwei Kommentare unter „Gewebe aus Licht und Schatten“. „Kommentar posten“ sprang zum Formular. Nach Markieren des Entwurfs und Klick auf Fett öffnete sich der alte Dialog. Nach dem Schließen blieb der Entwurf unverändert. Der Quellcode bestätigt, dass ein im Dialog bestätigter Text als eigener BBCode-Abschnitt angehängt wird. Das Formular hatte keine Vorschau. Der Testentwurf wurde ohne Absenden geleert.

Bei AnkerGames öffnete „Kommentar hinzufügen…“ unter `/game/subnautica` bei Bedarf das Textfeld mit einer kompakten Leiste. Bei leerem Entwurf war das Absenden deaktiviert. „Stornieren“ schloss den Editor. Bei PortWatch boten einzelne Build-Karten unter `/#watchlist` einen Link „Report a test“. Ein vergleichbarer Kommentar-Editor war auf der geprüften Seite nicht zu sehen.

Aus dem Durchlauf entstand der Vorschlag für eine kompakte Leiste zur direkten Formatierung der Markierung und eine Vorschau mit den Darstellungsregeln veröffentlichter Kommentare und den bestehenden Schreibrechten. [AnkerGames](https://ankergames.net/game/subnautica) · [PortWatch](https://portwatch-vi.xyz/#watchlist)

Freigegeben und auf Revision `bae0e98` umgesetzt. Der Editor öffnet auf Wunsch. Die wichtigsten Formatierungen wirken auf die Markierung, die übrigen BBCode-Werkzeuge stehen unter „Mehr“. Die Vorschau hält den Editor offen und zeigt den Entwurfstext isoliert mit demselben Formatter wie bei veröffentlichten Kommentaren. Die Live-Demo prüfte Tastaturbedienung und das native Formular ohne JavaScript. [Live-Prüfung](PROJECT-STATUS.de.md#kommentar-editor-in-der-galerie)

Der integrierte Browser zeigte einen leeren Rahmen, obwohl der Vorschautext darin vorhanden war. Revision `4a6ca60` rendert die bereinigte Formatierung direkt in der Galerieseite. Derselbe Browser zeigte den Entwurf in Dunkel und Hell. [Nachprüfung](PROJECT-STATUS.de.md#kommentar-editor-in-der-galerie)

### Spamprüfung beim Gastkommentar

Auf Demo-Revision `20a4562` zeigte das Gastformular an Bild 26 verzerrte Zeichen als Bild, ein Codefeld und einen Knopf zum Erneuern. Ein Klick lud ein neues Bild und ließ die Vorschau des Entwurfs stehen. Auf diesem Formular war keine alternative Prüfung sichtbar. Beim Durchlauf wurden weder eine Antwort eingegeben noch ein Kommentar abgeschickt.

Bei AnkerGames öffnete der Einstieg zur Diskussion auf `/game/subnautica` als Gast die Anmeldung. PortWatchs „Report a test“ unter `/#watchlist` öffnete `/lab/#report/larp-amd` mit Fluxer-Anmeldung und deaktivierten Meldefeldern. Beobachtet wurden die Gasteinstiege. Die Prüfung nach der Anmeldung und ein vergleichbares Gastprüfverfahren wurden nicht beobachtet. Zur Besprechung stehen eine zugängliche Prüfung beim Absenden in Alben mit Gastkommentaren und der Ablauf bei einer erforderlichen Wiederholung. [AnkerGames](https://ankergames.net/game/subnautica) · [PortWatch](https://portwatch-vi.xyz/#watchlist)

Revision `33dd66a` ersetzt das Bild im modernen Gastformular durch eine Textfrage. In der Demo erreichte Tab das Antwortfeld, die Vorschau funktionierte bei leerem Feld und eine falsche Antwort brachte eine neue Frage bei gleichem Entwurf. Die übrigen Formulare verwenden ihre bisherigen Abläufe. [Prüfung](PROJECT-STATUS.de.md#prüffrage-für-gastkommentare)

### Tag-Synonyme

Am 6. Dezember 2026 lehnte das WoltLab-ACP beim Aufruf der Tag-Liste die Verbindung ab. Beim früheren angemeldeten Vergleich waren die Felder für Name und Synonyme sichtbar. Der Quellcode für 6.3 hängt alternative Namen an einen Haupttag. Ein Pfad des WoltLab-Tag-Editors überträgt vorhandene Zuordnungen und entfernt Doppelzuordnungen. Der frühere CrozzTube-Medieneditor war die Referenz für die Platzierung des Tag-Feldes. Ein entsprechender Zusammenführungsdialog in CrozzTube und das gespeicherte Ergebnis einer WoltLab-Zusammenführung wurden live noch nicht beobachtet. [WoltLab-Tag-Formular](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/acp/form/TagAddForm.class.php) · [WoltLab-Tag-Editor](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/data/tag/TagEditor.class.php)

4cms bietet die Aktion im bestehenden Tag-Editor. Die Vorschau nennt Haupttag und alternativen Namen und zählt betroffene Bilder in Mediathek und Freigabe. Die Zuordnung wird erst nach Bestätigung gespeichert. Vorschläge, Bildlinks und Galeriefilter zeigen den Hauptnamen. In der Demo mit Revision `571e1df` wurde eine bestehende Bildzuordnung zusammengeführt. Die frühere Tag-ID blieb erhalten und die Suche mit dem exakten Synonym fand das Bild. Die gemeinsame Vorführung am 7. Dezember 2026 zeigte dieselben Schritte sichtbar im ACP und in der Galerie; die gesicherte alte Adresse trug danach den Haupttag. Revision `afbb35a` entfernt beim Zusammenführen zusätzlich das Trennzeichen des Duplikats im Stichwortfeld. [Abnahme](../.local/evidence/tag-synonyms-live-acceptance-run1.log) · [Korrektur](../.local/evidence/tag-merge-separator-verification.log)

### RSS-Feeds abonnieren

Auf Demo-Revision `c75897e` öffnete der Fußlink „RSS“ je nach Seite eines von drei RSS-2.0-Dokumenten direkt im Browser. Die Startseite verlinkte auf neue Medien der Galerie, Album 16 auf Bilder dieses Albums und Bild 26 auf seine Kommentare. Die Feed-Adresse des Albums entsprach der automatischen Erkennung. Der Kommentarfeed enthielt passend zur Anzeige in der Galerie keinen Eintrag. Der sichtbare Linktext verriet nicht, welche Aktualisierungen er umfasst.

PortWatch kündigte unter `/#watchlist` seinen Nachrichtenfeed über die automatische Erkennung an. Im geprüften öffentlichen WoltLab Plugin-Store war kein vergleichbarer Link oder Eintrag für die automatische Erkennung sichtbar. Die zuvor geprüfte AnkerGames-Detailseite zeigte keinen vergleichbaren Link. Zur Besprechung stehen eine Beschriftung je nach Seite und eine Aktion zum Kopieren der Adresse in einen Feedreader mit kurzer Rückmeldung. Die bisherigen RSS-Adressen liefern bereits die nötigen Daten. [PortWatch](https://portwatch-vi.xyz/#watchlist) · [WoltLab Plugin-Store](https://www.woltlab.com/pluginstore/)

Revision `6311ffb` beschriftet die drei Geltungsbereiche und ergänzt das Kopieren neben dem Link. Per Tastatur wurde auf allen drei Seiten die vorhandene Adresse kopiert und kurz bestätigt. Der native Link und die Adresse für die automatische Erkennung stimmten weiter überein. [Prüfung](PROJECT-STATUS.de.md#rss-links-zum-abonnieren)

Am 7. Dezember 2026 wurden Galerie, Album 16 und der Kommentarfeed von Bild 26 zweimal lesend abgefragt. Alle drei antworteten mit HTTP 200 und `private, no-store`, die Eintragszahlen blieben gleich (10, 2 und 0). Das `pubDate` des Kanals änderte sich jedoch bei jedem Abruf, auch im leeren Kommentarfeed. Keiner der Feeds lieferte `channel/language` oder ein `atom:link` mit `rel="self"`. Die Beobachtung war der Ausgangstest für I-16.

Umgesetzt ist das Kanaldatum als Datum des neuesten Eintrags, ohne Datum bei leerem Umfang, dazu `language` und `atom:link rel="self"`. Zwei Abrufe je Umfang sind in der Demo byte-identisch; die Eintragszahlen und die Rechtefilter blieben gleich. Die gemeinsame Abnahme im sichtbaren Browser prüfte Galerie, Album 16 und den leeren Kommentarfeed über den Fußbereich der Galerie. [Prüfung](PROJECT-STATUS.de.md#stabile-rss-kanaldaten) · [Abnahme](../.local/evidence/rss-feed-acceptance-run1.log)

### Bildfreigabe nach Nutzer-Uploads

Auf Demo-Revision `f545c42` zeigte die ACP-Prüfliste unter `admin/validateimages.php` „Schatten im Innenhof“ in „Interne Auswahl“. „Zurückstellen“ war vorausgewählt. Die Liste nennt das Zielalbum. Wer das Bild dort nach der Freigabe tatsächlich sehen kann, steht bei der Entscheidung nicht dabei. „Bearbeiten“ öffnet den Editor für den wartenden Eintrag. Ein separates synthetisches JPEG mit IPTC zeigte in beiden Ansichten keinen Nachweisstatus. „Freigeben“ wurde im Formular ausgewählt, aber nicht abgesendet. Testdatei und Testeintrag wurden entfernt. Die vorhandene Freigabelogik übernimmt einen zuvor bestätigten Nachweis in den veröffentlichten Eintrag. [Prüfliste](../.local/evidence/moderation-next-acp.png) · [Editor](../.local/evidence/moderation-next-editor.png) · [Durchlauf](../.local/evidence/moderation-next-acp.log)

Im CrozzTube-ACP unter `/admin/reports` zeigten „Review queue“ und das Zeilenmenü den Wartestatus, die Prüfung und weitere Aktionen für eine Meldung. Die lokale WoltLab-Medienliste und ihre Navigation zeigten keine Galerie-Freigabewarteschlange. WoltLabs Galerie-Rundgang für 6.3 dokumentiert den Moderationshinweis vor dem Upload. Die Entwicklerdokumentation bestätigt Einträge der Galerie in der Moderationswarteschlange. Zur Besprechung steht, die spätere Sichtbarkeit im Album und den Nachweisstatus in 4cms direkt bei der Freigabeentscheidung anzuzeigen. [WoltLab-Galerierundgang](https://www.woltlab.com/article/361-neuerungen-in-woltlab-suite-6-3-hochladen-und-bearbeiten-in-der-galerie/) · [Galerie-Entwicklerdokumentation](https://docs.woltlab.com/6.3/migration/wsc62/gallery/)

Auf Revision `95f1ddb` stehen Sichtbarkeit und Nachweisstatus oberhalb der Freigabeauswahl. „Schatten im Innenhof“ war in der Demo als „Nur Administration“ gekennzeichnet. Synthetische Warteschlangeneinträge deckten öffentliche und eingeschränkte Ziele, einen vorhandenen Vorschlag, eine gültige Bestätigung und geänderte Dateiangaben ab. Bei 390 Pixeln ließ sich die Auswahl weiterhin per Tastatur bedienen. Die Demo-Prüfung endete vor dem Absenden und bestätigte unveränderte Dateien und Einträge. Die Testdaten wurden entfernt. [Desktop](../.local/evidence/moderation-approval-desktop.png) · [Schmale Ansicht](../.local/evidence/moderation-approval-mobile.png)

### Bildinformationen in der Galerie

Auf Demo-Revision `3d05533` zeigte die Gastansicht unter `details.php?image_id=37&l=deutsch` den Upload-Namen separat und bei einem synthetischen JPEG zwei eingeklappte Abschnitte für IPTC und EXIF. Beide ließen sich mit Enter öffnen. IPTC enthielt Testangaben zu Urheber, Bildnachweis und Quelle. EXIF enthielt Kamera und Aufnahmedatum. Ein separater Chromium-Durchlauf ohne JavaScript bestätigte beide Abschnitte an einem zweiten temporären Eintrag. Ein reguläres Demobild ohne eingebettete Metadaten zeigte keinen der beiden Abschnitte. Temporäre Einträge und Datei wurden entfernt. Lokale Nachweise liegen unter `.local/evidence/metadata-next-live-iptc.png`, `.local/evidence/metadata-next-live-exif.png` und `.local/evidence/metadata-next-live.log`.

Die ACP-Suche nach EXIF öffnete in WoltLab „EXIF-Daten in Bildern entfernen“ unter `index.php?option/8/&optionName=image_strip_exif#category_general.system`. Die Einstellung war aktiviert. Ihre Beschreibung erläuterte, dass ausgelesene EXIF-Daten in der Datenbank gespeichert und gegebenenfalls aus der Bilddatei entfernt werden. Diese erste Prüfung betraf die ACP-Einstellung. Daraus entstand der Vorschlag, den öffentlichen Bildnachweis zu bestätigen und technische Metadaten bei Bedarf aufklappbar zu lassen. [WoltLab-Dokumentation](https://www.woltlab.com/article/335-neuerungen-in-woltlab-suite-6-2-mehr-komfort-im-editor-und-bildkomprimierung/)

Beim erneuten Abgleich öffnete die WoltLab Workbench das angemeldete ACP. Der Filter unter `media-list/` zeigte Felder für Titel, hochladendes Konto, Datum und den Schalter „Nur Bilder“. Die Medienliste war leer. WoltLabs veröffentlichter Rundgang für Galerie 6.3 zeigt die Eingabe von Angaben während des Uploads und denselben Editor für einzelne und mehrere Bilder. Im CrozzTube-ACP führte „Upload Content“ unter `/admin/content` zu Titel, Beschreibung, Thumbnail und Sichtbarkeit im Studio. 4cms zeigt Vorschlag und Bestätigung zusammen im Upload-Beleg. Das ACP-Stapelergebnis verlinkt den Nachweisabschnitt am Bild und der Serverimport fragt je Bild. Die geprüften Referenzansichten zeigen die Platzierung von Angaben und Veröffentlichungsoptionen. Der WoltLab-Rundgang dient als Herstellernachweis für das Galerie-Modul. [WoltLab-Galerierundgang](https://www.woltlab.com/article/361-neuerungen-in-woltlab-suite-6-3-hochladen-und-bearbeiten-in-der-galerie/) · [CrozzTube-ACP](https://crozztube.local:8443/admin/content) · [Demo-Prüfung](PROJECT-STATUS.de.md#bestätigte-bildnachweise)

**Auto-Image-Resizer · Original und Vorschau getrennt prüfen.**

Auf Revision `2c683be` war „Bild-Datei“ im 4cms-ACP unter `admin/resizer.php?action=selectoptions` vorausgewählt. Im Album „WebP-Demo · zwei Upload-Wege“ ergab „Vorschau anzeigen“ für beide Bilddateien 480 × 320 → 240 × 160 Pixel. Bei der Auswahl „Thumbnail“ waren es 100 × 66 → 80 × 52 Pixel. Beide Berichte zeigten die Zielmaße, verlangten in der Demo eine private Wiederherstellungskopie und boten keine Schreibaktion an. Die Originalprüfsummen blieben gleich. Nachweise unter .local/evidence/resizer-next-walkthrough.jsonl und .local/evidence/resizer-next-{media,thumb}.png.

WoltLabs Filterdialog in `media-list/` zeigte „Nur Bilder“. Die Medienliste war leer. CrozzTube Content zeigte die Eintragsaktionen „Watch content“, „Edit content“, Sichtbarkeit und Löschen. „Edit content“ führte in das Studio. Ein entsprechender ACP-Ablauf zum Verkleinern blieb in beiden Referenzen offen. Zur Besprechung steht, ob 4cms vorhandene Vorschaubilder als Standard anbietet und das Ersetzen von Originalen als ausdrücklich gewählte Wartungsaufgabe braucht.

Die besprochene Trennung ist umgesetzt. In der Demo zeigte die Standardprüfung mit Galerie-Vorgaben nur Vorschaubilder. Ein eigener Link öffnete die Originalwartung mit Hinweis und eigenem Schreibvorgang. Der Browserdurchlauf ohne JavaScript prüfte die Auswahl, die Belege, die richtigen Galeriedateien und die Rückkehr nach der Anmeldung. Entsprechende Abläufe in den Referenzen bleiben offen. [Prüfung](PROJECT-STATUS.de.md#vorschaubilder-und-originale-getrennt-verkleinern)

**WebP · Upload-Einstiege, Vorschauen und Originale**

Das 4cms-Demoalbum Passstraßen lud `data/thumbnails/7/mountain-switchbacks.jpg` mit 560 × 374 Pixeln. Die Bilddetailseite lud `data/media/7/mountain-switchbacks.jpg` mit 1024 × 683 Pixeln. In der angemeldeten Demo wurden die ACP-Stapelanlage und das Galerie-Uploadformular einschließlich des optionalen Vorschaubilds geöffnet. Ein Gast erhielt an der Upload-Adresse der Galerie HTTP 403. Die Kategorie erlaubt registrierten Benutzern das Hochladen und behält die direkte Veröffentlichung der Administration vor. WebP fehlt in der aktuellen Dateitypenliste. GD meldet in der Demo keine WebP-Unterstützung. Bei der Prüfung wurde keine Datei hochgeladen oder konvertiert.

Die angemeldete WoltLab-Medienliste unter `media-list/` zeigte den Upload-Einstieg und den Filter „Nur Bilder“. Die Liste war leer. Die ACP-Suche nach WebP lieferte keine Treffer. WoltLab 6.3 dokumentiert eine gemeinsame Verarbeitung für Dateianhänge und Medien. Die Galerie verwendet denselben Upload-Dienst und WebP-Vorschauen in mehreren Größen. WoltLab kann auch hochgeladene Originale nach Konfiguration umwandeln. Für I-09 steht zur Besprechung, dass 4cms die Verarbeitung beider Upload-Einstiege vereinheitlicht und ihre jeweiligen Rechte erhält. Originale bleiben bytegleich. Als erster Schritt bietet sich eine separate WebP-Datei für häufig geladene kleine Vorschauen an. Eine größere Anzeigeversion bleibt bei Bildbetrachter und Startseite gesondert zu prüfen. [WoltLab-Medienverwaltung](https://www.woltlab.com/article/351-neuerungen-in-woltlab-suite-6-3-medien/) · [Technische WoltLab-Galeriedokumentation](https://docs.woltlab.com/6.3/migration/wsc62/gallery/#thumbnails-rotation-and-watermark)

In der bestehenden Demo führte der Weg von der Detailseite zum Album „Passstraßen“, weiter zu den Startseitenrastern und über die Kopfsuche zu „Serpentinen“. Der Browser lud in allen drei Ansichten `thumbnail.php`. Die Detailseite lud weiterhin das Original mit 1024 × 683 Pixeln. Im CrozzTube-ACP zeigte der frühere Thumbnail-Abgleich im Bereich „Content“ die Eingaben für Original und Vorschau. Die WoltLab-Medienliste war leer. Absenden und konkrete Serveroptionen zur Konvertierung blieben dort offen. 4cms verwendet die gemeinsame Vorschauerzeugung und bietet WebP zunächst auf den Bildkarten an. [Prüfung](PROJECT-STATUS.de.md#webp-vorschauen-in-der-galerie)

**Mediendetail · Original-Download und Gastzugriff**

In der angemeldeten Demo auf Revision `4e49f9a` lud „Herunterladen“ bei „Serpentinen im Abendlicht“ das JPEG. Die Datei entsprach bytegenau dem gespeicherten Original mit 56.491 Byte. Das Album erlaubt Downloads für Mitglieder. Gäste konnten dasselbe Bild betrachten. Die Download-Aktionen fehlten. Die direkte Download-Adresse lieferte für Gäste HTTP 403, eine Erklärung und einen Rücklink zum Bild. Die lokalen Aufnahmen liegen unter `.local/evidence/download-demo-{guest,denied}.png`. Die Detailseite bietet in den Download-Optionen zusätzlich ein Einzel-ZIP an. Dessen Nutzen ist bei I-23 zur Besprechung offen.

I-23 wurde nach dem Live-Durchlauf entschieden. Am Bild steht der direkte Download. Das erzeugte ZIP gehört zur Merkliste. Alte Einzel-ZIP-Links zeigen bei vorhandenem Downloadrecht einen Hinweis und den Rückweg zum Bild. [Prüfnachweise](PROJECT-STATUS.de.md#einzel-zip-downloads-entfernt)

**Mediendetail · Rückmeldung zur Bewertung**

Im angemeldeten AnkerGames-Detail stehen die Bewertungsaktionen beim Titel und die Filter für Rezensionen weiter unten. PortWatch zeigt im live betrachteten Bereich „The race“ den Wert mit seiner Bedeutung und beschriftet die zugehörigen Aktionen separat. In 4cms bleiben Durchschnitt und Stimmenzahl neben einem ausdrücklichen Link zum Formular oder Beleg lesbar. Das Ziel steht vor den Dateiangaben. Der Referenzvergleich erfasste die angezeigten Bedienelemente im angemeldeten Zustand. Externe Bewertungen blieben unverändert. [AnkerGames-Detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch-Rangliste](https://portwatch-vi.xyz/#race)

Der Bewertungsabschnitt zeigt die gespeicherte Punktzahl, den Hinweis auf eine bestehende Stimme oder den Grund, warum ein neuer Versuch möglich ist oder ausbleibt. Album, Suche, Rangliste und Lightbox behalten den Rückweg. Das Kategoriestimmrecht bestimmt, wer bewerten darf.

In der Demo auf Revision `c20d97c` hatte „Spätnachmittag im Glashaus“ zunächst keine Bewertung. Die Auswahl von 4 per Tastatur und das Absenden bestätigten 4 von 5 Punkten. Nach dem Neuladen erschien der Hinweis auf die bereits abgegebene Stimme. Die Albumvorschau zeigte 4.00 / 5. Die Bewertungsrangliste zeigte Platz 5 und eine Stimme. Eine abgemeldete Chromium-Sitzung zeigte bei vorübergehend auf Mitglieder beschränktem Stimmrecht weiterhin Durchschnitt und Stimmenzahl. Das Abstimmformular entfiel. Anschließend wurde die ursprüngliche Regel wiederhergestellt. Der Nachweis liegt lokal unter `.local/evidence/rating-review-no-right.png`.

Auf der angemeldeten Subnautica-Seite bei AnkerGames stehen fünf Sternaktionen sowie Durchschnitt und Stimmenzahl beim Titel. Im angemeldeten WoltLab Plugin Store stehen bei „Später-Ablage: Kalender“ ebenfalls Durchschnitt und Stimmenzahl am Titel. „Rezension erstellen“ öffnet ein Formular, in dem die Sterne vor dem separaten Absenden ausgewählt werden können. Das Formular verlangt außerdem Titel und Rezensionstext. In den Referenzen wurde keine Bewertung abgesendet. Vorschlag für die Besprechung in 4cms ist eine Sternauswahl beim Titel mit ausdrücklichem Absenden als kurze, eigenständige Stimmabgabe. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/file/8843-sp%C3%A4ter-ablage-kalender/)

Die Bilddetailseite zeigt die native Fünf-Sterne-Auswahl, den öffentlichen Durchschnitt und die Stimmenzahl im Titelbereich. Nach dem Absenden führt die Seite zur Bewertung zurück und bestätigt dort das Ergebnis. In der Live-Demo änderten die Pfeiltasten die Auswahl, bevor Enter die Stimme absendete. Bei einem auf Mitglieder beschränkten Stimmrecht sah der Gast weiterhin Durchschnitt und Stimmenzahl. Teststimme und Stimmrecht wurden auf den Ausgangszustand zurückgesetzt. [Prüfnachweise](PROJECT-STATUS.de.md#bildbewertung-am-titel)

**Benutzerverzeichnis · Rückkehr nach der Bearbeitung**

Das WoltLab-Handbuch verortet Bearbeitung, Einzel- und Sammellöschung in der Benutzerliste. In den bereits betrachteten CrozzTube-ACP-Ansichten Content und Reports stehen Aktionen am jeweiligen Eintrag. 4cms erhält die Herkunft der Zeilenaktionen bei Kontobearbeitung, Gruppenmitgliedschaften, persönlichen Rechten und Löschprüfung, auch bei Formularfehlern und Belegen. Zwei Tabs können unterschiedliche Suchen behalten. Die geöffneten ACP-Referenztabs waren nicht erreichbar. Ihre tatsächlichen Rückwege nach dem Speichern bleiben ungeprüft. [WoltLab-Benutzerverwaltung](https://manual.woltlab.com/de/users/)

**Kategorieänderungen · Beleg und aktueller Pfad**

Im live betrachteten CrozzTube-ACP öffnet die Inhaltsverwaltung einen eigenen Dialog für Kategorien. Vor dem Anlegen oder Bearbeiten benennt das Formular die Auswahl. Die geteilte WoltLab-ACP-Adresse führte zur Anmeldung. In 4cms stehen beim Beleg die Links zum Baumeintrag und zur Galerie sowie der aktuelle Pfad und die wirksame Sichtbarkeitsregel. Unabhängige Belege und der Zustand nach dem Speichern bleiben in den Referenz-ACPs ungeprüft. [CrozzTube-Inhaltsverwaltung](https://crozztube.local:8443/admin/content) · [WoltLab-ACP](https://shr1nkr-qa.localhost/acp/)

**Kategoriekarten · Unterkategorien und erlaubte Medien**

Die öffentliche AnkerGames-Startseite unterscheidet ausgewählte Genres von der vollständigen Liste. Ihre Sammlungsseite nennt den Umfang vor den Einträgen. Der WoltLab Plugin-Store zeigt Zahlen neben ihren Bezeichnungen und verlinkt von den Katalogabschnitten zur vollständigen Ansicht. 4cms wendet diese Anordnung auf Kategorie und Unterkategorien an. Die Vorschau verwendet die ACP-Grenze. Der Link für weitere Unterkategorien springt zur vollständigen sichtbaren Liste. Die Medienberechtigung gilt für die Karten und den Gesamtwert der Startseite. Der direkte Vergleich mit der PortWatch-Live-Ansicht und der entsprechenden ACP-Konfiguration in den Referenzsystemen bleibt offen. [AnkerGames-Startseite](https://ankergames.net/) · [AnkerGames-Sammlung](https://ankergames.net/collection/subnautica-series) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/)

**Albumkopf und Abschnittsnavigation**

Die live betrachtete AnkerGames-Sammlung „Subnautica Series“ nennt die Anzahl bei der Katalogüberschrift. Die PortWatch-Watchlist ist über die Abschnittsnavigation erreichbar und nennt die Zahl der Einträge beim Aufklappen. 4cms verbindet beide Muster in Alben mit direkten Unteralben und eigenen Medien. Jeder Sprunglink setzt den Fokus am jeweiligen Abschnitt. Ein Album mit ausschließlich Unteralben erklärt, wo seine Inhalte liegen. Leere und für den Medienzugriff gesperrte Alben behalten ihre eigenen Hinweise. Vergleichbare leere und gesperrte Sammlungen in den Referenzen bleiben ungeprüft. [AnkerGames-Sammlung](https://ankergames.net/collection/subnautica-series) · [PortWatch-Watchlist](https://portwatch-vi.xyz/#watchlist)

**Verschachtelte Alben · Rückweg über ein Oberalbum**

Die live betrachtete AnkerGames-Sammlung „Subnautica Series“ zeigt die Ebenen ihres Navigationspfads vor den Einträgen. Die PortWatch-Navigation öffnet benannte Positionen auf der langen Seite. 4cms verbindet den Pfad mit einem nativen Fokusziel auf der passenden Unteralbum-Karte in jedem Oberalbum. Gäste erhalten einen allgemeinen Hinweis, falls diese Karte nicht mehr verfügbar ist. Vergleichbare verschobene oder gesperrte Zweige in den Referenzen bleiben ungeprüft. [AnkerGames-Sammlung](https://ankergames.net/collection/subnautica-series) · [PortWatch-Watchlist](https://portwatch-vi.xyz/#watchlist)

**Startseite · Slider per Tastatur bedienen und Medium öffnen**

Der bereitgestellte Screenshot von AnkerGames zeigt Indikatoren und Pfeile unter dem Motiv. Die Steuerzeile von 4cms bleibt an dieser Stelle. Das W3C-Karussellmuster liefert die Verknüpfung zwischen Auswahl und Vorschau. Mit Pfeiltasten lässt sich das Motiv wechseln und danach direkt der gewählte Medienlink erreichen. Die bestehenden ACP-Kategorieberechtigungen bestimmen die sichtbaren Medien für die erste Vorschau und die Direktwahl. Der geöffnete AnkerGames-Tab und die PortWatch-Live-Ansicht waren für die direkte Interaktion nicht erreichbar. [AnkerGames-Startseite](https://ankergames.net/) · [PortWatch-Projekt](https://github.com/4lwayz/portwatch-vi) · [W3C-Karussellmuster](https://www.w3.org/WAI/ARIA/apg/patterns/carousel/)

**Medienvorschau · fehlendes Vorschaubild**

Das Firmenverzeichnis bei AnkerGames verwendet ein kleines Buchstabenzeichen neben dem Namen auf der Karte. Die WoltLab-Dateiseite gruppiert Vorschaubilder getrennt von den Dateiinformationen. Die PortWatch-Dokumentation ordnet den aktuellen Zustand dem jeweiligen Eintrag zu. In 4cms füllt ein gemeinsames lokales Symbol den Vorschaubereich für den gespeicherten Medientyp. Der Titel bleibt am Vorschaulink verfügbar. Das Spotlight hält Platz für Symbol und Beschriftung frei. Der direkte Vergleich mit der Live-Ansicht von PortWatch steht aus. [AnkerGames-Verzeichnis](https://ankergames.net/companies) · [WoltLab-Dateiseite](https://www.woltlab.com/pluginstore/file/9081-saison-stile/) · [PortWatch-Dokumentation](https://github.com/4lwayz/portwatch-vi)

**Spotlight und Katalog · Medientyp und Aktion**

Auf der live betrachteten Desktop-Startseite hält AnkerGames eine kurze Beschreibung neben der Hauptaktion des hervorgehobenen Eintrags. Die Live-Ansicht von PortWatch gruppiert kurze Erläuterungen beim zugehörigen Status. Das 4cms-Spotlight behält Motiv, Titel, Status-Badges und Aktion und zeigt einen kurzen Auszug, wenn das Medium eine Beschreibung hat. Das gilt für die serverseitige erste Vorschau und für die Direktwahl. Der direkte visuelle Vergleich der Referenz bei mobilen Breiten bleibt offen. [AnkerGames-Startseite](https://ankergames.net/) · [PortWatch](https://portwatch-vi.xyz/)

Die öffentliche AnkerGames-Startseite platziert Plattformdaten und Aktionen am hervorgehobenen Eintrag. Der WoltLab Plugin Store hält die Bezugsaktion und Dateiinformationen am zugehörigen Eintrag. Die PortWatch-Dokumentation ordnet den Status der jeweiligen Karte zu. Die gemeinsamen Galeriekarten, Ranglisten und das Spotlight von 4cms zeigen den Typ, wo er in einer gemischten Liste bei der Orientierung hilft. Die Startseitenaktion führt zur erlaubten Detailseite, auch bei einer einzelnen Vorschau und ohne Skripte. Beim damaligen Vergleich der Medientypen war die Live-Ansicht von PortWatch nicht erreichbar. [AnkerGames-Startseite](https://ankergames.net/) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/file/9081-saison-stile/) · [PortWatch-Dokumentation](https://github.com/4lwayz/portwatch-vi)

**Öffentliches Profil · Medienkatalog und Rückweg**

Das Firmenprofil bei AnkerGames nennt den zugeordneten Anbieter und zeigt darunter dessen Einträge im Spielekatalog. Im WoltLab Plugin Store ist der Anbieter neben dem Dateinamen verlinkt. Die PortWatch-Dokumentation ordnet den erfassten Status dem jeweiligen Eintrag zu. In 4cms öffnet der bestehende Medienlink die Treffer des betreffenden Kontos mit Autorentitel und einem direkten Rückweg zum Profil. Dieselbe Auswahl gilt für Filter und Detailnavigation. Die Live-Seite von PortWatch und das verlinkte WoltLab-Anbieterprofil waren für diese Prüfung nicht erreichbar. [AnkerGames-Firmenprofil](https://ankergames.net/companies/11-bit-studios) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/file/9081-saison-stile/) · [PortWatch-Dokumentation](https://github.com/4lwayz/portwatch-vi)

**Medienaktionen · Wartezeit und Ergebnis**

Die Formulare für Import, Vorschaubilder und Größenänderungen zeigen den Versand neben der Bestätigung. Das Ergebnis meldet das jeweilige Werkzeug. Das bisherige Fenster bleibt als kompakte Zwischenansicht erreichbar und erklärt den Rückweg. Der direkte Vergleich mit den entsprechenden Abläufen im CrozzTube- und WoltLab-ACP steht aus.

**Datenbanksicherungen im ACP**

Sicherungsübersicht und Formular zum Erstellen teilen sich eine Seite. Alle Tabellen sind vorausgewählt. Ein aufklappbarer Bereich zeigt die verständlichen Bezeichnungen und technischen Namen der Tabellen. Die Auswahl und die optionale Gzip-Komprimierung verwenden beschriftete Kontrollkästchen. Die Wiederherstellung zeigt betroffene Tabellen und die Anzahl der Datensätze und erfordert eine Bestätigung der Wartungsvorbereitung. Beim Löschen wird die konkrete Datei geprüft. Für einen fehlenden privaten Ordner erscheint ein eigener Hinweis. Der direkte Vergleich mit den entsprechenden Ansichten im CrozzTube- und WoltLab-ACP steht aus.

**E-Mail-Versand im ACP**

Auf breiten Bildschirmen stehen Nachricht und Empfängerauswahl nebeneinander. Der Filter erhält Auswahl und Texteingaben. In der Vorschau stehen endgültiger Nachrichtentext, Kontoliste und Versandaktion zusammen. Die Rückmeldung zeigt den Status des Maildienstes. Der Vergleich mit den entsprechenden Abläufen im CrozzTube- und WoltLab-ACP steht aus.

**Abmelden in Galerie und ACP**

Das Galeriemenü bietet angemeldeten Besuchern einen sichtbaren Einstieg. Die Kontoseite erklärt den Umfang und bietet die Möglichkeit abzubrechen. Der vorhandene ACP-Button führt zurück zur ACP-Anmeldung. Die verlinkte Bestätigung und die direkte ACP-Aktion wurden getrennt geprüft. Der Referenzvergleich für den Ablauf bleibt offen.

**Galerieanmeldung · Rückkehr zur aktuellen Ansicht**

Der sichtbare Anmeldelink im PortWatch Lab nennt das Lab als Rücksprungziel. Die geöffnete Subnautica-Detailseite bei AnkerGames war bereits angemeldet und zeigte die Aktionen direkt am Eintrag. 4cms übergibt die aktuelle Galerieansicht über den Kopfbereich und behält sie im Anmeldeformular bei. Ist eine Suche inzwischen abgelaufen, erklärt die Galerie den Zustand. Anmeldelink und Inline-Formular verwenden dasselbe Ziel. Beim Rücksprung erhält die passende Karte oder der vorhandene Hinweis den Fokus im Album, in der Suche, in einer Rangliste oder in der Lightbox. Im Spotlight erscheint wieder die ausgewählte Vorschau und der Abschnitt erhält den Fokus. Die Rücksprünge nach der Anmeldung auf den Referenzseiten sind offen. [PortWatch Lab](https://portwatch-vi.xyz/lab/) · [AnkerGames-Detail](https://ankergames.net/game/subnautica)

**Galerie-Feeds**

Fußzeile und automatische Feed-Erkennung führen auf Startseite, Album und Mediendetail dieselbe sprachabhängige Adresse. Der Feed behält den Kategorieumfang bei und verlinkt auf das jeweilige Album, Medium oder den Kommentar. Dieser Stand deckt die bestehenden RSS-Antworten und ihre Einstiege ab. Eine eigene Abonnementansicht braucht den Vergleich mit öffentlichen Referenzen.

AnkerGames zeigt die Diskussion auf der geöffneten Subnautica-Detailseite. PortWatch bietet seinen Nachrichten-Feed über die automatische Feed-Erkennung an. Die geprüfte AnkerGames-Detailseite hat keinen vergleichbaren Feed-Link. 4cms prüft vor der Ausgabe das angeforderte Album oder die Diskussion, auch wenn ein RSS-Reader eine fehlerhafte oder veraltete Adresse aufruft. Eine eigene Abonnementansicht bleibt offen. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch-Nachrichten](https://portwatch-vi.xyz/#news)

**Dateiprüfung und betroffene Bilder**

Eine Kategorieauswahl grenzt den Umfang ein, Checkboxen steuern unabhängige Prüfoptionen, Zahlenfelder nehmen genaue Werte auf. Das Ergebnis gruppiert Original, Vorschau und passende Aktionen pro Bild. Jeder Status ist ausgeschrieben. Öffentliche Detailseite und Bildeditor erlauben denselben Datensatz in beiden Ansichten zu prüfen. Die Löschauswahl führt zur vorhandenen Bestätigung. Der Vergleich mit den entsprechenden Wartungsabläufen im CrozzTube-ACP und WoltLab-ACP steht aus. Die übergreifende Layoutprüfung bleibt offen.

CrozzTube bietet Bearbeiten und Löschen im Menü der jeweiligen Medienzeile an. Die Medienliste des lokalen WoltLab-ACP führte zur Anmeldung. 4cms verbindet den Einstieg am Fund mit dem Rücksprung zur passenden Berichtszeile nach dem Bearbeiten oder der Löschprüfung. Ist ein Bericht oder eine Zeile nicht mehr verfügbar, erhält ein Hinweis den Fokus. Der angemeldete WoltLab-Ablauf und ein entsprechender Rücksprung aus der Dateiprüfung in CrozzTube bleiben offen. [CrozzTube-ACP Inhalte](https://crozztube.local:8443/admin/content) · [WoltLab-ACP Medien](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**Lange Namen und kompakte Lightbox-Aktionen in der Galerie**

Die live betrachtete AnkerGames-Sammlung „Subnautica Series“ verwendet gleich große Vorschaubereiche. Die PortWatch-Rangliste ordnet Namen, Status und Links jeweils dem zugehörigen Eintrag zu. In kurzen 4cms-Alben bleibt die kompakte Liste auf schmalen Geräten einspaltig. Die Titel nutzen die Beschriftungsbreite oberhalb der Lightbox-Aktion. Der Vorschaulink führt zur Detailseite. Leere und eingeschränkt sichtbare Alben zeigen ihre eigenen Hinweise. Der Vergleich erfasste den Aufbau und die Platzierung der Aktionen. [AnkerGames-Sammlung](https://ankergames.net/collection/subnautica-series) · [PortWatch-Rangliste](https://portwatch-vi.xyz/#race)

**Startseite · Seitengröße für vollständige Listen übernehmen**

Das Feld am Ende der Startseite benennt den Geltungsbereich der Einstellung. Nach dem Absenden führt der Browser auch ohne Galerieskript zum Bereich mit der Rückmeldung. Die berechtigungsabhängigen Vorschauen behalten ihren Umfang. Das nächste Album verwendet die geänderte Auswahl. Der direkte Vergleich mit den aktuellen Tabs von AnkerGames und PortWatch war nicht möglich.

**ACP-Einstellungen · Rückmeldung nach dem Speichern**

CrozzTube benennt in der Website-Konfiguration die Speicheraktion für den jeweiligen Bereich. In 4cms bleiben auch Rückweg und Bestätigung beim betroffenen Bereich. Zwei Speichervorgänge behalten eigene Ergebnisse, auch wenn Administratoren den Tab wechseln. Das lokale WoltLab-ACP öffnete zuvor die Anmeldung. Die vergleichbare Rückmeldung in WoltLab und das Ergebnis eines Speichervorgangs in CrozzTube bleiben ungeprüft. [CrozzTube-ACP](https://crozztube.local:8443/admin/website-configuration) · [WoltLab-ACP](https://shr1nkr-qa.localhost/acp/)

**Seitengröße · Auswahl an die aktuelle Liste anpassen**

CrozzTube zeigt in der Website-Konfiguration eine Live-Vorschau für Anmeldung und Registrierung neben den zugehörigen Einstellungen. 4cms platziert entsprechend die berechnete Standardgröße und die Auswahl für den ersten Besuch bei den drei Zahlenfeldern für die moderne Galerie. Der AnkerGames-Katalog hält die Bedienelemente bei den Ergebnissen, die PortWatch-Watchlist bündelt Filter und Sortierung bei der Liste. Die Galerie verwendet weiterhin die beschriftete Größenauswahl mit ausdrücklicher Übernahme bei der Seitensteuerung. Das lokale WoltLab-ACP öffnete seine Anmeldeseite. Die vergleichbaren Einstellungen bleiben ungeprüft. [CrozzTube-Website-Konfiguration](https://crozztube.local:8443/admin/website-configuration) · [WoltLab-ACP](https://shr1nkr-qa.localhost/acp/) · [AnkerGames-Katalog](https://ankergames.net/games-list) · [PortWatch-Watchlist](https://portwatch-vi.xyz/#watchlist)

**Albumansichten · Darstellung auf der letzten Seite beibehalten**

Der öffentliche AnkerGames-Katalog platziert die Bedienelemente vor seinen Ergebnissen. In 4cms bleibt die gewählte Ansicht über die serverseitig erzeugten Seiten hinweg verfügbar, auch nach der Rückkehr von einem Medium. Die Karten behalten ihre Proportionen auf einer kurzen letzten Seite. Der öffentliche Katalog war abrufbar. Die offenen Tabs von AnkerGames und PortWatch waren bei diesem Durchgang nicht erreichbar. [AnkerGames-Katalog](https://ankergames.net/games-list)

**Kategorie bearbeiten · Sichtbarkeit vergleichen und Entwurf erhalten**

Der Editor zeigt die gespeicherte Kategorie-Sichtbarkeit neben einer abweichenden Vorschau. Bei einem Konflikt öffnet ein eigener Link den aktuellen Stand. Der abgewiesene Entwurf bleibt sichtbar, auch wenn seine Oberkategorie oder Position nicht mehr gewählt werden kann. Das native Formular prüft denselben gespeicherten Stand. Die aktuellen Vergleichsansichten in CrozzTube und WoltLab waren für diesen Durchgang nicht erreichbar.

**Kategorieplatzierung · aus gefilterten Treffern arbeiten**

Der zuvor betrachtete CrozzTube-ACP-Kategoriedialog hat eine eigene Auswahl und ein separates Sortierfeld. Das lokale WoltLab-ACP führte zur Anmeldung. In 4cms ist die Zeilenaktion unter Namens- und Statusfiltern erreichbar. Der Verschiebedialog zeigt die vollständige Zielebene. Abbrechen führt zurück zum Menü des gefilterten Treffers. Ein entsprechender Verschiebeablauf in den Referenzen bleibt ungeprüft. [CrozzTube-ACP Inhalte](https://crozztube.local:8443/admin/content) · [WoltLab-ACP](https://shr1nkr-qa.localhost/acp/)

**Kategorieplatzierung · Position innerhalb der Ebene bestätigen**

Der live betrachtete CrozzTube-ACP-Kategoriedialog zeigt seine Sortierreihenfolge neben den Kategoriefeldern. Das WoltLab-ACP öffnete bei dieser Prüfung die Anmeldeseite. 4cms macht sichtbar, was eine Position innerhalb des Zielzweigs bedeutet. Ziehen, Tastatur und Touch verwenden dieselbe Vorschau mit Pfad und Nachbarn. Die vorhandene Bestätigung zeigt die aktuelle Position. Vergleichbare Bestätigungen in den angemeldeten Referenzen sind ungeprüft. [CrozzTube-ACP Inhalte](https://crozztube.local:8443/admin/content) · [WoltLab-ACP](https://shr1nkr-qa.localhost/acp/)

**Kategorie verschieben · Sichtbarkeit am Ziel prüfen**

Die Sortiergriffe und die Zielauswahl folgen dem bisherigen Ablauf der Kategorieverwaltung. Beim Wechsel der Oberkategorie zeigt der Dialog die bisherige und die erwartete Sichtbarkeit. Die Bestätigung bleibt beim Scrollen erreichbar. Beim Speichern greift dieselbe vererbte Kategorieregel wie in der Galerie. Ändert sich die Grundlage, ist eine neue Prüfung nötig. Der direkte Vergleich mit entsprechenden Ansichten im CrozzTube- und WoltLab-ACP steht aus.

**Kategorieverwaltung · vom Baum zum gespeicherten Album**

Bei früheren Prüfungen zeigte das WoltLab-ACP Sortiergriffe und einen Navigationspfad am Datensatz. Im CrozzTube-ACP lagen Aktionen am jeweiligen Eintrag. In 4cms führen Anlegen, Bearbeiten und Verschieben jetzt zu einer sichtbaren Rückmeldung mit dem gespeicherten Pfad und Links zur Zeile und Galerie. Der Editor öffnet den gespeicherten Eintrag neben dem Entwurf. Abbrechen führt zur passenden Zeile, auch beim Anlegen einer Unterkategorie und bei der Löschprüfung. Die Galerie verwendet die gespeicherte Kategorie und ihre geerbten Rechte. Die aktuellen Referenztabs waren nicht erreichbar. Für diesen Durchgang dienten die bisherige Seitenstruktur und die dokumentierten Beobachtungen als Grundlage.

CrozzTube Content hält die allgemeinen Listenaktionen getrennt von den Aktionen am einzelnen Eintrag. Im zuvor geprüften WoltLab-ACP führte der Navigationspfad des Editors zur gespeicherten Kategorie. 4cms hält die Sammelaktionen am Baum und öffnet beim Rücksprung den Zielpfad zusätzlich zu den vom Administrator aufgeklappten Zweigen. Das aktuelle WoltLab-ACP öffnete die Anmeldung. Wie es den Baumzustand im angemeldeten Bereich behandelt, bleibt ungeprüft. [CrozzTube Content](https://crozztube.local:8443/admin/content) · [WoltLab-ACP](https://shr1nkr-qa.localhost/acp/)

**Oberkategorie beim Verschieben finden**

Im zuvor betrachteten WoltLab-ACP gab es Griffe zum Sortieren. Das CrozzTube-ACP unterschied Aktionen der Zeile von Aktionen der Seite. In 4cms teilen sich Kategorie-Bearbeitung und Verschieben-Dialog die Zielsuche. Sie findet Name, Pfad und ID, zeigt den ausgewählten Zweig und bietet eine eigene Auswahl für die Position. Nach dem Speichern erscheint die neue Hierarchie im Galerienavigationspfad. Der direkte Vergleich mit den beiden aktuellen ACP-Referenztabs bleibt offen, weil dieser Chat sie für diesen Durchgang nicht öffnen konnte.

**Kompaktere Galerielisten und aufgeräumte Kategoriezeilen**

Das Firmenverzeichnis von AnkerGames bündelt eine kleine Bildmarke mit Name und Anzahl. Der WoltLab Plugin Store zeigt Zahlen beim zugehörigen Eintrag, und die PortWatch-Dokumentation ordnet den Status ebenfalls einzelnen Einträgen zu. In 4cms stehen Titel und Metadaten im kompakten Album neben der Lightbox-Aktion. Kompakte Listen zeigen die Kommentaranzahl am Symbol. Größere Vorschauen behalten den Kommentartext. Die offenen Referenztabs und vergleichbaren angemeldeten Ansichten stehen für die direkte Prüfung noch aus. [AnkerGames-Firmenverzeichnis](https://ankergames.net/companies) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/) · [PortWatch-Dokumentation](https://github.com/4lwayz/portwatch-vi)

Die Galerie nutzt das Prinzip kompakter Medienlisten mit kleiner Vorschau und übersichtlichen Angaben daneben. Die beiden Listen der Startseite verwenden bei ausreichender Breite je zwei Spalten. Die Rasteransicht gleicht die Höhe der vollständigen Karten an. Im Slider dient die vorhandene Neu-Markierung als Badge am Bild. [Adobe Experience Manager Assets](https://experienceleague.adobe.com/en/docs/experience-manager-cloud-service/content/assets/manage/search-assets)

Der Kategoriebaum bündelt Unterkategorie anlegen, Galerie öffnen, Reihenfolge ändern und Löschprüfung in einem sichtbaren Aktionsmenü. Die Zielauswahl lässt sich auch über den sichtbaren Griff öffnen. Das Menü öffnet sich ohne Größenänderung oder Verschiebung der Zeile. Die Anleitung zum Ziehen steht unter „Hinweise zur Kategorieübersicht“.

**Bilder hinzufügen · Rückmeldung zur Stapelanlage**

Die Stapelansicht öffnet bei der sichtbaren Eintragszahl. Registerkarten erhalten Eingaben und Dateien beim Wechsel. Fehler je Eintrag und Teilerfolg bleiben sichtbar. Den Fokus nach Browser- und Serverfehlern prüfen und die Sprunglinks ohne Skript erhalten.

**Gemeinsame Durchsicht · Stapelergebnis nach dem Speichern.** Chromium und Firefox bestätigten beim Öffnen die sichtbare Anzahl und aktive Registerkarte, erhaltene Dateiauswahl beim Wechsel und den Sprung zum ersten ungültigen Feld. Der Beleg nennt gespeicherte Bilder derzeit nur nach Position. Nach einem Teilerfolg behalten offene Einträge ihre ursprüngliche Position auch bei Eingabefehlern und beim erneuten Speichern. Gespeicherte und offene Einträge haben dadurch eindeutige Bildnummern. Jeder Bearbeiten-Link nennt die Nummer seiner Belegzeile und öffnet das zugehörige gespeicherte Bild. Die Beleg-URL lässt sich einmal abrufen. Das ist bei der Rückkehr vom Editor zu offenen Einträgen zu berücksichtigen. Bildtitel und passende Folgeaktion pro Status besprechen. Bestätigte Speicherung, korrigierbare Fehler und unbestätigte Speicherung eindeutig benennen. Die Browserprüfung änderte keine Medien. Beide ACP-Referenztabs waren bei dieser Prüfung nicht erreichbar.

**Rückkehr vom Bildeditor nach einem Teilerfolg.** „Abbrechen“ im Editor des gespeicherten Bildes führt zur Bildliste. Im isolierten Browsertest stellte Chromium mit „Zurück“ den offenen Eintrag samt geändertem Titel wieder her. Firefox öffnete einen neuen Stapel. Nach Neuladen zeigten beide Browser einen neuen Stapel. Für die gemeinsame Durchsicht hat ein ausdrücklicher Rückweg zum selben Stapel Vorrang. Zu entscheiden ist, ob der nächste offene Eintrag oder das vollständige Ergebnis zuerst erscheint. Im bereits geprüften CrozzTube-Bereich „Reports“ stehen Aktionen am jeweiligen Eintrag. Der zuvor geprüfte WoltLab-Editor zeigt den Namen des Eintrags und einen ausdrücklichen Rückweg. Der vergleichbare Teilerfolg in den beiden Referenz-ACPs bleibt ungeprüft.

**Entscheidung des Eigentümers · offene Bilder zuerst.** Nach einem Teilerfolg öffnet 4cms den ersten offenen Eintrag und zeigt die Ergebnisliste unter dem Formular. Gespeicherte Bilder behalten Titel und ursprüngliche Nummer. Solange Einträge offen sind, öffnen sich ihre Editoren im separaten Tab mit einem ausdrücklichen Rückweg zum selben Stapel. Abgeschlossene Belege öffnen am Ergebnis. Die obigen Befunde zum Browserverlauf beschreiben die frühere Revision. Der vergleichbare Teilerfolg in beiden Referenz-ACPs bleibt für den Vergleich offen.

**Gemeinsame Durchsicht · vorhandene Serverdateien registrieren.** Der Ablauf prüft eine Kategorie oder einen Zweig. Er unterscheidet neue, vorhandene, nicht unterstützte und nicht lesbare Dateien und registriert die Auswahl. Bei begrenzter Vorschau erklärt ein Hinweis, dass die Zähler nur angezeigte Dateien erfassen. Nach dem Scannen oder Registrieren erhält die Vorschau, der Beleg oder die Meldung den Fokus. Der Link zum erweiterten Formular übernimmt die Kategorie und die Einstellung für Unterkategorien. Die Titelprüfung erhält die ausgewählten Dateien samt eingegebenen Titeln und markiert das betroffene Feld. Zuvor waren gruppierte Filter in WoltLab Medien und Aktionen am jeweiligen Eintrag in CrozzTube Content zu sehen. Beide Referenz-ACPs waren bei dieser Prüfung nicht in der Tabliste. Ein direkter Vergleich des Teilimports bleibt offen. Der aktuelle Beleg zeigt das Ergebnis pro Datei. Zum Fortsetzen ist ein neuer Scan nötig. Zu besprechen ist eine erneute Prüfung fehlgeschlagener Dateien direkt aus dem Beleg mit vorausgefüllten Titeln.

**Gemeinsame Durchsicht · fehlende Vorschaubilder erstellen.** Die Prüfung kennzeichnet geeignete lokale Bilder, vorhandene Vorschaubilder, Dateiverweise und nicht verfügbare Dateien. Auswählen lassen sich geeignete lokale Bilder. Die Vorschau zählt die angezeigten Einträge und erklärt, wann die Grenze weitere Einträge auslassen kann. Nach dem Prüfen oder Erstellen erhält die Vorschau, der Beleg oder die Meldung den Fokus. Nach einem serverseitigen Eingabefehler bleiben die Auswahl und gültige Einstellungen erhalten. Jedes ungültige Feld erhält einen konkreten Hinweis. In WoltLab Medien waren zuvor gruppierte Filter zu sehen. CrozzTube Content ordnet Status und Aktionen den Einträgen zu. Vergleichbare Zustände beim Erstellen und Korrigieren von Vorschaubildern in diesen ACPs bleiben ungeprüft.

**Gemeinsame Durchsicht · lokale Bilder verkleinern.** Das Formular erklärt die Maße pro Modus und markiert ungültige Einstellungen. Gültige Eingaben bleiben erhalten. Die Vorschau zeigt ursprüngliche und geplante Maße, kennzeichnet gemeinsam genutzte und nicht verfügbare Dateien und erklärt die private Wiederherstellungskopie vor dem Austausch. Scheitert die Wiederherstellungsprüfung, bleiben die geplanten Maße sichtbar und die Vorschau markiert die Dateien, die eine Kopie erfordern. Die Vorschau zählt die sichtbaren Dateien nach Status und erklärt die Grenzen. Nach dem Absenden erhält die Vorschau, die Meldung oder der Beleg den Fokus. Das Ergebnis nennt die Kopie bei bestätigtem Austausch. Zuvor waren gruppierte Optionen im WoltLab-Editor und Aktionen pro Eintrag in CrozzTube Content zu sehen. Vergleichbare Vorschau-, Sicherungs- und Wiederherstellungszustände in diesen ACPs bleiben ungeprüft.

**Sichtbarkeit von Kategorien und direkter Einstieg zum Upload**

Der Kategoriebaum zeigt die wirksame Sichtbarkeit nach denselben Regeln wie die Galerie. Einschränkungen aus einer Oberkategorie sind gekennzeichnet. Die Bildzahl führt als Link zur gefilterten Bildliste. Offene Freigaben stehen separat. Die Angaben zur Sichtbarkeit beziehen sich auf die Kategorie selbst. Die Bildzähler haben eine gemeinsame Mindestbreite. Ein Info-Symbol kennzeichnet die aufklappbaren Kategoriehinweise.

„Bilder hinzufügen“ im Zeilenmenü, in der Bearbeitungsansicht und in der Anlagebestätigung übernimmt die Kategorie als Vorauswahl. Sie bleibt beim Ändern der Stapelgröße, nach Eingabefehlern und im Ergebnis erhalten. Jedes Bild kann weiterhin eine andere Kategorie erhalten. Ein ungültiges oder entferntes Ziel führt zu einer Meldung und lässt den allgemeinen Einstieg zum Bilderstapel verfügbar. Beim Speichern wird die Kategorie jedes Bildes einzeln geprüft.

**Kategorie bearbeiten · Berechtigungsgruppen**

Der Kategorieeditor gruppiert die Berechtigungen nach Aufgabe und markiert die beschrifteten Zugriffsstufen farblich. Die Sichtbarkeitsvorschau berücksichtigt die gewählte Oberkategorie und die Regel der Kategorie. Sie führt zum zugehörigen Feld und bei einer Einschränkung zur Oberkategorie in einem neuen Tab. Ohne Skript zeigt der Editor den gespeicherten Stand oder die Startwerte. Bei einer fehlerhaften Neuanlage fordert die Anzeige zur Prüfung des Zugriffs auf.

**Kategorien verschachteln und Galerieansichten wählen**

Die Kategorienliste ergänzt das Ziehen an der Zeile und einen Zieldialog neben dem sichtbaren Griff. Zeilenlinks und Nebenaktionen bleiben einzeln erreichbar. Die Galerie verwendet dieselben Inhalte für Raster, kompakte Liste und große Vorschauen mit Angaben. Die Neu-Markierung sitzt auf dem Vorschaubild. Die Ranglistenansichten verwenden denselben Umfang und dieselbe Rangfolge.

**ACP · Navigationspfade und Navigationseinstellungen**

Das zuvor geprüfte kompakte CrozzTube-ACP trennt die Navigation von der Arbeitsseite. Das WoltLab-Handbuch beschreibt einklappbare Untermenüs. In 4cms zeigt das kompakte Menü beim ersten Öffnen die aktuelle Seite und merkt sich danach die Position im Menü. Die Arbeitsseite bleibt an ihrer Stelle. Das erneute Öffnen konnte in den aktuellen Referenztabs nicht geprüft werden. [WoltLab-Handbuch zum ACP](https://manual.woltlab.com/en/acp/#menu)

Im live geöffneten CrozzTube-ACP „Reports“ scrollt die Navigation unabhängig vom Arbeitsbereich. In 4cms zeigt dieser Scrollbereich beim Einstieg in einem niedrigen Desktopfenster jetzt auch den aktiven Link. Fokus und Dokumentposition bleiben erhalten. Das kompakte Menü behält seine Bedienung. Der früher geteilte WoltLab-ACP-Tab ließ sich nicht auflösen. Beim Aufruf der Adresse erschien die Anmeldung. Der direkte Navigationsvergleich für WoltLab bleibt offen.

Der betrachtete Kategorieeditor von WoltLab benennt den gespeicherten Datensatz und bietet einen Rückweg im Seitenkopf. Bei den zuvor betrachteten CrozzTube-Ansichten „Reports“ und „Content“ bleiben Aktionen am Datensatz vom Listenkontext getrennt. 4cms verlinkt die gespeicherten Oberkategorien, markiert die aktuelle Seite und erhält beim Löschen den Rückweg zur gefilterten Bildliste. Die beiden Referenz-Tabs ließen sich in diesem Chat für diesen Schritt nicht erneut öffnen. Direkte Vergleiche für einen abgelehnten Kategorieumzug und das Löschen von Bildern bleiben offen.

Wenn eine Komponente eine bisher einstellbare Funktion übernimmt, im selben Arbeitspaket Formular, Einstellungssuche, Speicherprüfung und die übrigen Vorlagen prüfen, die den Wert verwenden. Im ACP bleibt die Einstellung für die Seitennavigation erhalten. Das überholte Trennzeichenfeld ist entfernt, die Daten für klassische Vorlagen bleiben bestehen.

**ACP · Bestand und Baumsteuerung**

Bestand und Hauptaktion der ACP-Kategorien sind nun vom Filtern und Aufklappen des Baums abgesetzt. Das folgt der beobachteten Trennung von Seitenaktionen und Eintragsaktionen im CrozzTube-ACP. WoltLabs eigenständige Listensteuerung bleibt Referenz für Filter und manuelle Reihenfolge. Die Bestandszahlen verwenden bereits vorhandene Daten.

**ACP · Sortiergriffe und Bildauswahl**

Die WoltLab-Referenz für manuelle Reihenfolgen wird in der Kategorienliste durch dauerhaft sichtbare Griffe bei vollständiger Geschwisterliste besser auffindbar. Die zeilenbezogenen Aktionen folgen CrozzTube. Die Bildverwaltung verwendet für Liste und Raster dieselbe Auswahl; Bereichsauswahl und Aufheben funktionieren in beiden Ansichten.

**ACP · Reihenfolgen und Ansichtswechsel**

WoltLabs Drag-and-drop ist eine Referenz für Listen mit gespeicherter manueller Reihenfolge. Die 4cms-Kategorien zeigen eine Einfügemarke, halten Unterkategorien beim Verschieben zusammen und bieten eine Positionswahl für Tastatur und Touch. Dieselben Kriterien gelten bei weiteren manuell geordneten Listen. Spalten- und Filtersortierung bestimmen die momentan gezeigte Ansicht.

Für Medienlisten eignet sich WoltLabs Wechsel zwischen Liste und Raster. In der 4cms-Bildverwaltung dient das Raster dem Vergleich von Motiven und die Liste dem Vergleich von Namen, Kategorien und Status. Beim Wechsel bleiben Treffer, Auswahl und Aktionen am selben Eintrag. Bei jeder weiteren ACP-Liste prüfen, welche Ansicht den konkreten Arbeitsschritt erleichtert.

**Medienmetadaten · Stichworteingabe**

Die zuvor betrachtete Medienseite im WoltLab-ACP trennt Upload und Übersicht. Im CrozzTube-ACP bleiben die Aktionen beim jeweiligen Datensatz. 4cms nutzt die einzeln entfernbaren Einträge in den Metadatenformularen von Galerie und ACP. Suchfelder behalten ihre eigene Suchlogik. Ein direkter Vergleich der Stichworteingabe in den ACP-Referenzen und in entsprechenden öffentlichen Upload-Ansichten steht noch aus. Der WoltLab-Tab war bei dieser Prüfung nicht erreichbar.

Dasselbe Feld bietet eine sichtbare Aktion für Touch und Tastatur. Ein Statusbereich meldet die übernommene Änderung. Das WoltLab-Medienhandbuch ordnet Verwaltung und Upload demselben Medienbereich zu. Die öffentliche AnkerGames-Detailseite zeigt mehrteilige Kategorien als einzelne Bezeichnungen. Diese Beobachtungen stützen die kompakte Liste. Die entsprechenden Referenzeditoren und ihre Rückmeldungen bleiben ungeprüft. [WoltLab-Medienhandbuch](https://manual.woltlab.com/en/media/) · [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [W3C-Statusmeldungen](https://www.w3.org/WAI/WCAG22/Techniques/aria/ARIA22.html)

Am 7. Dezember 2026 wurde der Demo-Stand geprüft. Der Bild-Editor im ACP lädt das Chip-Feld mit Eingabezeile, sichtbarer Aktion und Statusbereich; „Blaue Stunde“ bleibt beim Abschluss mit Enter ein Begriff, und das verborgene Feld erhält die kommaseparierte Form. Damit entspricht die freie Notiz zur Stichworteingabe dem bereits ausgelieferten Umfang. Offen bleiben die früher vermerkten Punkte: Bedienung mit Screenreader, echte Touchgeräte und der direkte Vergleich mit den ACP-Referenzen.

Nach der Rückmeldung des Eigentümers trägt jeder Chip ein sichtbares × zum Entfernen. Das Antippen des Chips bearbeitet weiterhin, lässt den Chip aber sichtbar und markiert ihn; Doppelte und Entferntes meldet eine kurze Snackbar. Damit entfällt die frühere Wirkung, dass ein Klick wie ein verschwundener Eintrag aussah. Die Prüfung liegt unter `.local/evidence/keyword-chips-feedback-verification.log`.

**Medienmetadaten · Sichtbarkeit und Diskussion**

Die zuvor betrachtete Inhaltsliste im CrozzTube-ACP zeigt die Sichtbarkeit beim jeweiligen Eintrag. Der zuvor betrachtete WoltLab-Kategorieeditor gruppiert Berechtigungen nach Aufgaben. In 4cms verwenden der Bildeditor und die Stapelanlage getrennt beschriftete Kontrollkästchen für beide Einstellungen. Im Galerie-Editor für eigene Bilder ist dieselbe Diskussionsoption verfügbar. Die Zugriffsrechte des Albums gelten weiterhin. Der CrozzTube-Tab war bei dieser Prüfung nicht erreichbar, und der direkte Vergleich mit beiden Referenzformularen steht aus.

**Wartende Bilder · Rückmeldung zur Datumseingabe**

Das Datum bleibt direkt eingabefähig. Fehlermeldungen stehen beim betroffenen Feld. Der Server erhält ein unverändertes lokales Datum auch dann, wenn die Uhr eine Stunde wiederholt. Die Korrektur nutzt die bestehende Tabler-Formularrückmeldung. Der direkte Vergleich mit der Datumseingabe im WoltLab-ACP und CrozzTube-ACP steht aus. Der WoltLab-Tab war bei dieser Prüfung nicht erreichbar.

**Diskussionsrechte in ACP und Galerie**

Der zuvor betrachtete WoltLab-Kategorieeditor gruppiert Zugriffsrechte separat. Im zuvor betrachteten CrozzTube-ACP bleiben Aktionen und Status am jeweiligen Eintrag. In 4cms stehen Lese- und Schreibrecht beieinander. Die Lesevoraussetzung ist direkt am Schreibrecht erklärt. Die modernisierte Galerie prüft dieselbe Voraussetzung beim Anzeigen des Formulars und beim Speichern. Zur Prüfung gehören auch die Kommentaroption am Bild und der öffentliche Kommentar-Feed. Ein direkter Vergleich dieser Rechtefelder steht aus.

**Wartung · Schlagwörter umwandeln**

Das ACP zeigt gespeicherten und vorgeschlagenen Text bei der Auswahl des jeweiligen Bilds. Die Bestätigung hilft, alte getrennte Schlagwörter von heutigen Mehrwortbegriffen zu unterscheiden. Die Galeriesuche nutzt die aktualisierten Suchverknüpfungen. Der Vergleich mit den entsprechenden Wartungsabläufen im CrozzTube- und WoltLab-ACP steht aus.

**Wartung · Suchindex**

**Abschluss-Snackbar umgesetzt.** Die Statuskarte zeigt weiterhin das gespeicherte Ergebnis. Nach dem letzten erfolgreichen Stapel erscheint einmalig die Bestätigung mit der Zahl verarbeiteter Bilder. Die Live-Demo deckte einen manuellen Stapel und zwei automatische Stapel ab. Beim Neuladen blieb die Ergebniskarte sichtbar und die Snackbar entfiel. Fortschritt und Bedienung laufen weiter über die vorhandene Karte.

Im angemeldeten WoltLab-ACP öffnet Verwaltung → Wartung → Anzeigen aktualisieren eine Liste einzelner Aufgaben, darunter Suchindizes für Kurz-URLs, CMS-Seiten und Artikel. Der WoltLab-Quellcode zeigt, dass die Aktion sofort einen Vorgang startet und Fortschritt und Abschluss im Dialog ausgibt. Nach dem Abschluss erhält die jeweilige Aufgabe eine Erfolgsmarkierung. Im CrozzTube-ACP zeigt „SEO & Sitemaps“ die Regeln zur externen Indexierung. „System Updates“ zeigt den aktuellen Status und einen eigenen Verlauf für abgeschlossene, fehlgeschlagene und wiederhergestellte Updates. Die Referenzprüfung erfasste die Einstiege und sichtbaren Ausgangszustände. Ein laufender oder abgeschlossener Neuaufbau wurde live noch nicht beobachtet.

4cms aktualisiert Statuskarte und Indexbestand nach jedem bestätigten Stapel auf derselben Seite. Eine einzelne Fortschritts-Snackbar erscheint außerhalb des sichtbaren Zählers und verlinkt zurück zu ihm. Beim Anhalten bleibt der gespeicherte Zähler stehen. Fehlt eine Antwort, prüft das ACP den Stand lesend vor der manuellen Fortsetzung. Das Leeren hat eine eigene Bestätigung. [WoltLab-Anzeigen aktualisieren](https://shr1nkr-qa.localhost/acp/index.php?rebuild-data/) · [WoltLab-Quellcode zum Fortschritt](https://github.com/WoltLab/WCF/blob/6.3/ts/WoltLabSuite/Core/Acp/Ui/Worker.ts) · [WoltLab-Quellcode zum Abschluss](https://github.com/WoltLab/WCF/blob/6.3/ts/WoltLabSuite/Core/Acp/Ui/Maintenance/RebuildData.ts) · [CrozzTube SEO & Sitemaps](https://crozztube.local:8443/admin/seo) · [CrozzTube System Updates](https://crozztube.local:8443/admin/system-updates)

**Wartung · Galerie-Cache**

Die Übersicht zeigt den betroffenen Cache, den Aktivierungszustand, die Zahl erkannter Dateien und die ausdrückliche Aktion zum Leeren. Sie behandelt leere, fehlende und nicht beschreibbare Verzeichnisse und zeigt anschließend das Ergebnis. Gestaltung und Bedienung nutzen die vorhandenen ACP-Statusanzeigen und Schaltflächen.

CrozzTube zeigt die Aktion zum Leeren im Wartungsmodus neben dem Serverstatus. Das lokale WoltLab-ACP öffnete seine Anmeldung. 4cms zeigt den aktuellen Bestand neben dem Ergebnis des angeforderten Vorgangs und setzt beim Rücksprung den Fokus auf die Bestätigung. In CrozzTube wurde die Schaltfläche geprüft. Das Ergebnis des Leerens dort und der entsprechende Bereich im angemeldeten WoltLab-ACP bleiben offen. [CrozzTube-ACP Wartung](https://crozztube.local:8443/admin/system-settings?section=maintenance) · [WoltLab-ACP](https://shr1nkr-qa.localhost/acp/)

**Bilder hochladen · Größenfehler je Datei**

ACP und Galerie zeigen das PHP-Limit neben der betroffenen Dateiauswahl. Die vorhandenen Stapel-Tabs öffnen den ersten fehlerhaften Eintrag. Die Galerie setzt ihre Fehlerfarbe ein und verknüpft den Hinweis mit dem Feld. Entsprechende Fehler bei Bild- und Vorschauersatz in den ACP- und öffentlichen Referenzen sind noch zu prüfen.

**Bilder hochladen · Rückweg nach Überschreiten der Gesamtgröße**

Stapel und Bildbearbeitung im ACP verlinken nach einer von PHP verworfenen Anfrage zum betroffenen Formular. In der Galerie berücksichtigt der Rücklink die Berechtigungen. Beide Seiten erklären die erneute Auswahl kleinerer Dateien und die erneute Eingabe. Das ACP verwendet seine Tabler-Farben, die Galerie die Gestaltung ihrer Wiederherstellungsseiten. Gleichartige Fehlerzustände in den ACP- und öffentlichen Referenzen sind noch zu prüfen.

**Bilder hochladen · Absenden und Warten**

Stapel im ACP und Upload in der Galerie zeigen die Rückmeldung bei der Absendeaktion. Die bestehende Formularübermittlung führt zum serverseitigen Beleg oder zu den Fehlerhinweisen. Beide Formulare rufen das alte ACP-Fortschrittsfenster nicht auf. Frühere Vergleiche der ACPs erfassten WoltLabs eigenständige Upload-Aktion und aufgabenbezogene Rückmeldungen in CrozzTube. Der direkte Vergleich des Wartestatus in beiden ACPs und den öffentlichen Referenzen AnkerGames und PortWatch ist offen.

**Medienfreigabe · von der Upload-Bestätigung zur veröffentlichten Detailseite**

Im zuvor betrachteten CrozzTube-ACP lagen Aktionen in „Reports“ am Eintrag. Die Medienübersicht im WoltLab-ACP trennte den Upload vom vorhandenen Bestand. Die zuvor betrachtete AnkerGames-Detailseite zeigte den Kontext und die verfügbaren Aktionen am Eintrag. In 4cms beschreibt die Upload-Bestätigung die ausstehende Prüfung. Das ACP zeigt den Galerielink beim bestätigten Eintrag und berücksichtigt dessen aktuelle Sichtbarkeit. Der direkte Vergleich mit Freigabeergebnissen in den Referenz-ACPs und einem angemeldeten Upload-Ablauf in den öffentlichen Referenzen steht aus.

**Veröffentlichte Medien · Rückkehr nach Bearbeiten und Löschen**

Die zuvor betrachtete CrozzTube-Ansicht „Content“ trennte Filter von Aktionen am Eintrag. Der zuvor betrachtete WoltLab-Editor benannte den Eintrag und bot einen Rückweg am Formularkopf. In 4cms stehen die ursprünglichen Treffer im Navigationspfad und führen über „Abbrechen“ zurück. Das gilt auch für die Löschbestätigung. Der CrozzTube-Tab war bei dieser Prüfung nicht erreichbar. Ein direkter Vergleich der Bearbeitungs- und Löschabläufe aus zwei gleichzeitig geöffneten Suchen steht aus.

**Medienfreigabe · Rückkehr nach einer Entscheidung oder Bearbeitung**

Am Eintrag steht der Grund, wenn die Freigabe gesperrt ist. Der passende Korrekturhinweis steht bei der Bearbeitung, und das Entscheidungsmenü enthält die verbleibenden Aktionen. Wird ein Stapel nach einem unklaren Ausgang angehalten, unterscheidet die Rückmeldung übersprungene von bereits bearbeiteten Entscheidungen. Die private Upload-Bestätigung und der Link zur Galerieseite nach der Freigabe bleiben Teil des Ablaufs. Die aktuellen CrozzTube- und WoltLab-Tabs ließen sich für den direkten Vergleich dieser Fehlerzustände und Rückwege nicht öffnen.

In der zuvor betrachteten CrozzTube-Ansicht „Reports“ liegen Aktionen am jeweiligen Eintrag. Der zuvor betrachtete WoltLab-Editor zeigt den Namen des Eintrags und einen Rückweg. In 4cms bleibt die Auswahl der Warteschlange beim Bearbeiten erhalten. Beim Rücksprung öffnet das ACP das zugehörige Ergebnis und setzt den Fokus darauf. Das funktioniert auch ohne JavaScript. Der WoltLab-Tab war bei dieser Prüfung nicht erreichbar. Ein direkter Vergleich der Stapelergebnisse beider Referenz-ACPs steht aus.

**Offene Medien bearbeiten · Eingabefehler.** In „Content“ im CrozzTube-ACP steht die Bearbeitung im Aktionsmenü des Eintrags und öffnet das Creator Studio. Das WoltLab-ACP zeigte die Anmeldung. Die entsprechenden Fehlerzustände im Referenz-ACP bleiben offen. 4cms nutzt dieselbe Fokus- und Fehlerführung wie im Editor für veröffentlichte Bilder und behält den Rückweg zur ursprünglichen Warteschlange. [CrozzTube-ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab-ACP](https://shr1nkr-qa.localhost/acp/)

**Offene Medien bearbeiten · zum Eintrag in der Warteschlange zurück.** In der live betrachteten CrozzTube-Ansicht „Reports“ stehen Filter oberhalb der Meldungen. Bei der früheren Prüfung einer gefüllten Liste lagen die Aktionen am jeweiligen Eintrag. Der aktuelle WoltLab-Tab öffnete die Anmeldung. Der zuvor geprüfte Artikelkategorie-Editor nennt den Eintrag und bietet einen Rückweg im Navigationspfad. In 4cms führt der Editorlink direkt zum Eintrag unter den bisherigen Filtern und auf derselben Seite. Die Bestätigung bietet diesen Rückweg für weiterhin sichtbare Einträge. Der entsprechende Rückweg aus der Medienfreigabe in WoltLab bleibt offen.

**Leuchtkasten · in der persönlichen Sammlung weiterstöbern.** Auf der angemeldeten AnkerGames-Detailseite steht „Favorit“ bei den übrigen Aktionen am Eintrag. PortWatch verlinkt direkt zur Watchlist und zeigt die Anzahl weiterer Projekte. In 4cms bleibt der Rückweg zur ursprünglich geöffneten Karte beim Blättern erhalten. Eine entfernte Karte führt zu einem fokussierbaren Hinweis und den übrigen Einträgen. Der entsprechende Rückweg zu einem gespeicherten Eintrag bleibt in den Referenzen offen. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch Watchlist](https://portwatch-vi.xyz/#watchlist)

**Alben · an der Ausgangskarte weiterstöbern.** Die geprüfte AnkerGames-Detailseite verlinkt das Genre nahe am Titel. PortWatch bietet direkte Sprünge zu benannten Abschnitten. In 4cms zeigt der Navigationspfad die sichtbare Hierarchie des Bildes. Ein eigener Link führt zur ursprünglichen Seite und Karte, auch nach einem Albumwechsel. Der entsprechende Rückweg nach einer Verschiebung blieb in beiden Referenzen offen. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch-Abschnitte](https://portwatch-vi.xyz/#watchlist)

**Medienkarten · gleichnamige Alben erkennen.** AnkerGames zeigt das Genre verwandter Medien beim Titel. PortWatch Race platziert den Status und Modus des jeweiligen Eintrags an seiner Überschrift. Im öffentlichen WoltLab Plugin-Store stehen der Autor und weitere Angaben beim jeweiligen Eintrag. 4cms führt mit einem Link zum Album und zeigt sichtbare Oberalben kleiner unter seinem Namen. Der genaue Fall gleichnamiger Alben war in den Referenzen nicht verfügbar. [AnkerGames-Detailseite](https://ankergames.net/game/subnautica) · [PortWatch-Rangliste](https://portwatch-vi.xyz/#race) · [WoltLab Plugin-Store](https://www.woltlab.com/pluginstore/)

**Ranglisten · das Album beim Kennzahlwechsel erkennen.** Der geöffnete Adventure-Katalog von AnkerGames nennt sein Genre oberhalb der Liste und bietet Filter samt Rücksetzfunktion. PortWatch Race platziert den Geltungsbereich und die Auswahl der Kennzahl bei der Rangliste. 4cms verwendet die vollständigen Albenpfade der Galerie in der Auswahl und zeigt den aktuellen Pfad bei den fokussierten Ergebnissen. Das Formular erklärt die Beschränkung auf das gewählte Album. Die Referenzprüfung umfasste keine gleichnamigen verschachtelten Alben oder vergleichbaren leeren Ranglisten. [AnkerGames Adventure](https://ankergames.net/genre/adventure) · [PortWatch-Rangliste](https://portwatch-vi.xyz/#race)

**Ranglisten · an der Ausgangskarte weiterstöbern.** Auf der live geprüften Subnautica-Detailseite führt der Navigationspfad zu Katalog und Genre. Die Fortschrittsmarken bei PortWatch springen direkt zu den zugehörigen Einträgen in „Race“. In 4cms bleiben Rangfolge und Album beim expliziten Rückweg erhalten. Nach dem Blättern erhält die Ausgangskarte den Fokus. Fehlt sie inzwischen, führt der Rückweg zu einem Hinweis. Der entsprechende Rückweg nach einer Rangänderung blieb in beiden Referenzen offen. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Vom Suchtreffer zur ursprünglichen Karte zurückkehren**

Im live betrachteten AnkerGames-Suchdialog führt ein Link zur vollständigen Trefferseite mit Karten. Die Detailseite bietet oben Wege zu Katalog und Genre. PortWatch verlinkt aus der Fortschrittsübersicht einzelne Einträge in der filterbaren Rangliste. In 4cms führen Navigationspfad und sichtbarer Rücklink zur ursprünglichen Medienkarte oder zu einem Hinweis am Ergebniskopf. Ein direkter Vergleich des Rückwegs zu einem inzwischen entfallenen Treffer steht aus. [AnkerGames-Ergebnisse](https://ankergames.net/search/Hela) · [PortWatch-Rangliste](https://portwatch-vi.xyz/#race)

**Kommentarmoderation · ursprüngliche Diskussion prüfen**

Das zuvor betrachtete CrozzTube-ACP ordnet in Content und Reports die Aktionen den jeweiligen Einträgen zu. Der zuvor betrachtete WoltLab-Kategorieeditor benennt den gespeicherten Eintrag oberhalb des Formulars. In 4cms steht das zugehörige Bild im Kommentarformular und in der Löschvorschau. Die Galerieaktion führt zur Moderation des einzelnen Kommentars. Das ACP verlinkt den Kommentar, wenn die Diskussion erreichbar ist. Ein erneuter Vergleich mit den Moderationsansichten von CrozzTube und WoltLab steht aus.

**Kommentarmoderation · Rückkehr zur Trefferliste**

Die zuvor betrachtete CrozzTube-Ansicht „Content“ trennt Filter von Aktionen am jeweiligen Eintrag. Das zuvor betrachtete WoltLab-ACP zeigt den gespeicherten Eintrag und einen Rückweg am Formularkopf. In 4cms führen Abbrechen, Speichern und bestätigtes Löschen zur zugehörigen gefilterten Liste und Seite. Aus der Galerie öffnet sich weiterhin der ausgewählte Kommentar direkt im ACP. Der WoltLab-Tab war bei dieser Prüfung nicht erreichbar. Ein direkter Vergleich des Rückwegs nach moderiertem Löschen in den Referenz-ACPs steht aus.

Speichern und bestätigtes Löschen erhalten jeweils eine eigene Bestätigung. Die ursprüngliche Liste kann in mehreren Tabs geöffnet sein. Der Browser fokussiert die Bestätigung der jeweiligen Aktion, auch ohne JavaScript.

Die Filterkarte führt zur Trefferzahl, zum Leerzustand oder zur Übersicht ungültiger Filter. Jeder Fehler führt zum betreffenden Feld. Eine abgewiesene Bearbeitung verwendet dasselbe Muster. Die oben beschriebenen Beobachtungen zu CrozzTube Content und dem WoltLab-Editor flossen in die vorhandene Anordnung von Formular und Liste ein. Die geteilten ACP-Tabs fehlten bei dieser Prüfung. Der direkte Vergleich ungültiger Filter und abgewiesener Bearbeitungen bleibt offen.

**ACP-Moderation · aktive Filter erkennen und entfernen.** Im Quellcode des CrozzTube-ACP „Reports“ steht eine Filterleiste mit Rücksetzfunktion vor den Einträgen. Der Quellcode der WoltLab-ACP-Benutzerliste bietet Text-, Datums- und Auswahlfilter. Die angemeldete Moderationsansicht in WoltLab und der genaue gefilterte Leerzustand in beiden Referenz-ACPs sind noch nicht verifiziert. Kommentarliste und Upload-Warteschlange nutzen in 4cms dieselben kompakten Links zum Entfernen wie die Bilderliste, auch ohne Treffer. Weichen Sortierung oder Seitengröße vom Standard ab, zeigt die Kommentarsuche die aktuellen Werte bei den erweiterten Optionen. Filtern und Blättern in der Warteschlange führen zur Trefferzahl oder zur Überschrift des Leerhinweises.

**Galeriekommentare · Rückmeldung und Rücksprung**

Die öffentliche Detailseite bei AnkerGames führt direkt zu den Bewertungen des aktuellen Eintrags. Die PortWatch-Projektdokumentation ordnet Aktualisierungen dem zugehörigen Eintrag zu. In 4cms erscheinen Eingabe- und Speicherfehler am Kommentarformular. Erfolgreiche Einsendungen führen zum neuen Beitrag. Die Rückmeldung erscheint serverseitig an der jeweiligen Stelle. Die Kommentarbearbeitung im ACP bleibt für die Moderation verfügbar. Ein direkter Vergleich der Einsendeabläufe steht aus. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch-Dokumentation](https://github.com/4lwayz/portwatch-vi)

AnkerGames zeigt den Einstieg zum Kommentieren innerhalb der Subnautica-Diskussion. PortWatch verlinkt den Testbericht direkt am jeweiligen Build. In 4cms bleibt die Korrektur im Formular des aktuellen Bildes. Die Meldungen verlinken fehlerhafte Felder und erscheinen direkt am jeweiligen Feld, beim Bestätigungscode zusammen mit der Anleitung. Die Referenzprüfung umfasst die Einstiege. Fehlgeschlagene Einsendungen auf den Referenzseiten sind offen. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch-Rangliste](https://portwatch-vi.xyz/#race)

**Eigene Bilder bearbeiten und löschen**

Der öffentliche WoltLab Plugin-Store zeigt Titel und Datei-Informationen als getrennte Orientierungspunkte. Die Galerie verwendet diese Hierarchie auch in Beitragshandlungen, bei denen Nutzer prüfen müssen, welches Bild betroffen ist. Vor der Bestätigung stehen Vorschau und eindeutige Textangaben zusammen. Der bestehenden Löschprüfung gehen die Informationen über den Beitrag und die Folgen voraus.

Die angemeldete Detailansicht bei AnkerGames öffnet den Editor und den Moderationshinweis direkt in der Diskussion. PortWatch ordnet die Aktion zum Melden eines Tests dem jeweiligen Projekt zu. Ein vergleichbarer Eingabefehler beim Bearbeiten wurde in den Referenzen nicht geprüft. In 4cms bleiben Entwurf, Bezug zum Beitrag und Rückweg bei der Korrektur erhalten. Jedes ungültige Feld erhält einen konkreten Hinweis. [AnkerGames-Detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch](https://portwatch-vi.xyz/)

**Galeriesuche · Filter und Neustart**

Der öffentliche WoltLab Plugin-Store hält die Auswahl beim Katalog. 4cms zeigt die Suchkriterien auch bei eingeklapptem Formular. Die Zusammenfassung beschreibt die gespeicherten Formularwerte, damit ein Sprachwechsel die vorherige Verknüpfung nicht nachträglich neu bewertet. Die neue Suche verwendet ein gewöhnliches Linkziel und eignet sich auch für die Bedienung ohne JavaScript.

**Leuchtkasten · Rückweg von der Mediendetailseite**

Der Rücklink zu den gespeicherten Medien steht an derselben Stelle wie der Rücklink zu Listen oder Ranglisten. Der Rücklink behält die ursprüngliche Seite und Seitengröße bei. Fällt diese Seite nach dem Entfernen weg, öffnet er die letzte verfügbare Seite. Sind keine Medien mehr gespeichert, öffnet er den Leerzustand. Ein direkter Vergleich mit einer entsprechenden Detailseite der Referenzangebote steht noch aus.

Der zuvor betrachtete AnkerGames-Katalog hält die Bedienelemente bei der Liste. Bei PortWatch stehen sie bei der Rangliste, auf die sie wirken. Im Leuchtkasten führt die Änderung der Seitengröße zur Seitensteuerung zurück. Die neue Größe steht in der Adresse und bleibt beim Neuladen oder Entfernen eines Mediums erhalten. Eine vergleichbare Größenänderung in einer persönlichen Liste der Referenzen steht noch zur Prüfung aus.

**Alben · zur ursprünglichen Seite zurückkehren**

Der zuvor betrachtete AnkerGames-Katalog hält die Bedienelemente bei der Medienliste und nennt den Eintrag auf der Detailseite. Die PortWatch-Projektdokumentation ordnet Änderungen dem jeweiligen Eintrag zu. In 4cms führt der Navigationspfad zum Album zurück. Die Seite und Seitengröße bleiben beim Wechsel zwischen Medien und bei Leuchtkasten-Aktionen erhalten. Der offene AnkerGames-Tab war bei dieser Prüfung nicht erreichbar. Ein direkter Vergleich des Rückwegs nach einer geänderten Seitengröße steht aus.

Nach einer Größenänderung führt die Galerie zur Mediensteuerung des Albums zurück. Die gewählte Größe steht in der Adresse. Neuladen und der Rücksprung von der Mediendetailseite verwenden dieselbe Albumseite und Größe. Der entsprechende Rückweg nach einer Größenänderung bleibt in den Referenzen ungeprüft.

**Leuchtkasten-Aktionen aus den Suchtreffern**

Im zuvor betrachteten AnkerGames-Katalog standen die Aktionen beim jeweiligen Eintrag. Die PortWatch-Projektdokumentation ordnet den aktuellen Kontext dem zugehörigen Eintrag zu. In 4cms steht die Leuchtkasten-Aktion auf der Suchkarte und führt zur selben Trefferseite zurück. Ein abgelaufenes Formular führt zum vorhandenen Suchhinweis. Der offene AnkerGames-Tab war bei dieser Prüfung nicht erreichbar. Ein direkter Vergleich der Aktion in einer Referenzsuche mit mehreren Seiten steht aus.

**Suche und neue Bilder · Rückweg von der Mediendetailseite**

AnkerGames verlinkt von den Startseitenrubriken zu vollständigen Listen. Im öffentlichen WoltLab Plugin-Store bleiben die Seitenkontrollen beim Katalog. In 4cms öffnet „Neue Bilder“ den vollständigen gefilterten Katalog, und die Detailseite nennt ihn im Rücklink. Rückweg und Blätterlinks erhalten Seitengröße und Seite innerhalb derselben aktiven Suche. Eine neue Suche setzt ältere Trefferlinks außer Kraft. Das Suchformular erklärt den Rücksprung.

Nach einer Änderung der Seitengröße erhält die Ergebnissteuerung den Fokus. Die Adresse beschreibt dieselbe Suche mit der gewählten Größe. Zwei offene Tabs mit derselben Suche behalten beim Neuladen ihre jeweilige Größe. Ein direkt vergleichbarer Rückweg nach einer Größenänderung in den Referenzkatalogen steht zur Prüfung aus.

**Galeriesuche · Album wählen und Suchbereich wiederfinden.** Die geöffnete Subnautica-Detailseite von AnkerGames zeigt den Pfad über Katalog und Genre. PortWatch Race stellt Filter für den Geltungsbereich direkt vor die Liste. 4cms verwendet die vollständigen Pfade der nativen Albumauswahl auch im Suchformular und zeigt den gewählten Pfad in der eingeklappten Übersicht, auch wenn ein verschachteltes Album keine Treffer liefert. Die Referenzprüfung umfasste keine Rückkehr zu einem gespeicherten verschachtelten Suchbereich auf Seite zwei. [AnkerGames-Detailseite](https://ankergames.net/game/subnautica) · [PortWatch-Rangliste](https://portwatch-vi.xyz/#race)

**Galeriesuche · den exakten Tag-Filter ändern.** In der geöffneten Subnautica-Detailseite von AnkerGames stehen Schnellfilter für Bewertungen mit erkennbarem Auswahlzustand bei den zugehörigen Ergebnissen. PortWatch zeigt beschriftete Filter direkt vor der Rangliste. In 4cms erhält der vorhandene exakte Tag-Filter ein aktiviertes Kästchen im Suchformular. Die reguläre Suchaktion übernimmt die geänderten Kriterien. Der aktuelle Tag steht als einzeln entfernbarer Filter unter der Trefferüberschrift. Die genaue Kombination von Tags mit weiteren Kriterien und der Leerzustand bleiben in den Referenzen ungeprüft. [AnkerGames-Detailseite](https://ankergames.net/game/subnautica#reviews-section) · [PortWatch-Rangliste](https://portwatch-vi.xyz/#race)

**Startseitenrubriken, Alben und Ranglisten**

AnkerGames und der öffentliche WoltLab Plugin-Store führen von Startseitenrubriken zu vollständigen Listen. WoltLab hält Auswahl und Kategorien beim Katalog. 4cms benennt beide Listenlinks auch auf schmalen Ansichten. Die Rangliste macht das aktuelle Album und die Rückkehr zur Gesamtauswahl direkt sichtbar. Die kurze Statuszeile knüpft an PortWatch an.

Die Vorschau **Neue Bilder** und ihre vollständige Trefferliste verwenden dieselbe im ACP eingestellte Frist. AnkerGames zeigt aktuelle und beliebte Einträge in eigenen Rubriken und verlinkt von den aktuellen Einträgen zum Katalog. PortWatch ordnet knappe Statusangaben dem jeweiligen Eintrag zu. In 4cms stimmen der Hinweis zur Rubrik und die vollständige Liste überein. Spotlight und Ranglisten können weiterhin ältere Medien anzeigen. Startseite, vollständige Neuheitenliste und die zugehörigen Blätterlinks zeigen die neuesten Medien zuerst. Vorschau und erste Katalogseite haben dieselbe Reihenfolge, auch wenn sie unterschiedlich viele Medien zeigen. Kombinierte Suchen folgen weiter der eingestellten Galeriesortierung. [AnkerGames-Startseite](https://ankergames.net/) · [PortWatch](https://portwatch-vi.xyz/)

Direkte Medienlinks von der Startseite behalten ihre Rubrikreihenfolge und bieten einen Rückweg zur Überschrift der Rubrik. Das gilt auch beim Blättern in ein anderes Album und bei Aktionen auf der Detailseite. Die vorhandenen Links zu vollständigen Listen öffnen weiterhin ihre Kataloge. Die Aufteilung knüpft an hervorgehobene Inhalte, Rubriken und Kataloge bei AnkerGames an. PortWatch ordnet Navigation und Status dem jeweiligen Abschnitt zu. [AnkerGames-Startseite](https://ankergames.net/) · [PortWatch](https://portwatch-vi.xyz/)

Leuchtkasten-Aktionen auf der Startseite führen zu einer fokussierbaren Bestätigung an der Rubrik der Karte. Der einmalige Beleg bindet die Rückmeldung an diese Rubrik. AnkerGames ordnet Aktionen dem jeweiligen Eintrag zu. PortWatch zeigt kurze Statusmeldungen beim zugehörigen Inhalt. Eine direkt vergleichbare Speicheraktion auf den Referenz-Startseiten bleibt ungeprüft. [AnkerGames-Startseite](https://ankergames.net/) · [PortWatch](https://portwatch-vi.xyz/)

**Galeriedetail · Aktionen und Beschreibung**

Die zuvor betrachtete Detailseite von AnkerGames bündelt die Hauptaktion beim Inhalt, die Statusansicht von PortWatch gruppiert entscheidende Informationen vor den ergänzenden Daten. Die 4cms-Detailseite setzt das mit Aktionen am Medium, einem eigenständigen Beschreibungsabschnitt und nachgeordneten Metadaten um. Für Medien ohne Beschreibung oder ohne erlaubte Aktionen entfallen die betreffenden Bereiche.

Der öffentliche [WoltLab Plugin-Store](https://www.woltlab.com/pluginstore/) ergänzt die Frontend-Referenzen. Seine Startseite bietet eigene Einstiege für neue, beliebte und aktualisierte Einträge, jeweils mit Link zur vollständigen Liste. Der Katalog hält Kategorien und Filter bei der Ergebnisliste. Die betrachtete Detailseite „Saison-Stile“ trennt die Hauptaktion, Beschreibung, Bilder und Datei-Informationen. Für 4cms eignen sich der Wechsel von Auszügen zur vollständigen Medienliste und eine eigene, scanbare Gruppe für Metadaten.

**Trenner und Aktionen auf der Mediendetailseite**

Die Spielseite bei AnkerGames beschriftet die Aktionen direkt beim Inhalt. Die PortWatch-Projektdokumentation trennt den Status eines Eintrags von ergänzenden Angaben. In 4cms markiert eine kurze Linie den Übergang zwischen zwei Nachbarvorschauen. Die Kommentarzahl wird zum Badge. „Bearbeiten“ und „Löschen“ bleiben als Text verständlich, weil sie das aktuelle Medium betreffen. Die breite Bildansicht bietet dafür Platz am Motiv, während die Bedienelemente der Player frei bleiben. Die Live-Oberfläche von PortWatch und angemeldete Referenzaktionen bleiben ungeprüft. [AnkerGames-Detailseite](https://ankergames.net/game/subnautica) · [PortWatch-Projektdokumentation](https://github.com/4lwayz/portwatch-vi)

**Von einem Medium zurück zur gewählten Rangliste**

Bei AnkerGames führen Sammlungen zu einzelnen Medien. Die Spielseite zeigt den Katalogpfad über dem Titel. Laut PortWatch-Projektdokumentation steht der wichtigste Status auf den Ranglistenkarten zuerst. Die Live-Seite von PortWatch und die geöffneten Browser-Tabs waren bei dieser Prüfung nicht erreichbar. In 4cms steht der Rücklink zur konkreten Rangliste über dem Navigationspfad. Beim direkten Weg über die Rangliste bleiben Rangfolge und Filter erhalten. Nach dem Speichern eines Kommentars bleiben die geprüfte Rangfolge und das Album im Rücklink erhalten. Die angemeldeten Abläufe zum Speichern eines Kommentars bei den Referenzen bleiben ungeprüft. [AnkerGames-Sammlung](https://ankergames.net/collection/subnautica-series) · [AnkerGames-Detailseite](https://ankergames.net/game/subnautica) · [PortWatch-Projektdokumentation](https://github.com/4lwayz/portwatch-vi)

AnkerGames-Sammlungen öffnen zu jedem Treffer eine Detailseite. In der zuvor geöffneten PortWatch-Rangliste stehen Rangfolge und Projektreihenfolge bei der Liste. In 4cms folgen jetzt auch die beiden Blätterlinks auf dem Mediendetail der gewählten Rangliste. Der Rücklink bleibt erreichbar. Ein entsprechender Wechsel zwischen Treffern einer Referenzrangliste steht für die direkte Prüfung aus. [AnkerGames-Sammlung](https://ankergames.net/collection/subnautica-series) · [PortWatch](https://portwatch-vi.xyz/#race)

**Galerie und ACP · Produktangaben in der Fußzeile**

Der bereitgestellte Screenshot von AnkerGames zeigt die Angaben zur Website nach der Navigation. In der 4cms-Galerie stehen der Hinweis zur 4images-Basis und die Angaben zur 4cms-Entwicklungsversion samt Copyright in getrennten Blöcken. Das ACP verwendet dieselbe Übersetzung und nennt daneben die installierte 4images-Version. Ein direkter Vergleich der Versionsangaben in den Fußzeilen von CrozzTube und WoltLab steht noch aus.

**Systemwerkzeuge · PHP-Umgebung und vollständiger Bericht**

Die bisherige ACP-Gestaltungsprüfung stellt regelmäßig benötigte Angaben direkt zur Aufgabe und bündelt seltene Details in einem aufklappbaren Abschnitt. Die PHP-Übersicht nutzt den bestehenden Tabler-Rahmen und trennt Laufzeit, Uploadgrenzen und PHP-Funktionen. Der vollständige Bericht ist eine Nebenaktion im aufklappbaren Abschnitt. Die geöffneten ACP-Tabs von WoltLab und CrozzTube waren nicht erreichbar. Die entsprechenden Diagnoseansichten bleiben als Referenz ungeprüft.

**Mediendetails · Dateien, Vorschau und Download-Aktionen**

AnkerGames platziert den Trailer in der Nähe der Aktionen am Eintrag und einen separaten Hilfehinweis beim Launcher. Die PortWatch-Dokumentation nennt Status und Hindernisse beim jeweiligen Eintrag. In 4cms behalten Audio und Video ihre nativen Bedienelemente. Der übersetzte Hinweis und der erneute Versuch erscheinen beim betroffenen Player. Die offenen Referenztabs und vergleichbare Wiedergabefehler stehen für die direkte Prüfung noch aus. [AnkerGames-Detailseite](https://ankergames.net/game/subnautica) · [PortWatch-Dokumentation](https://github.com/4lwayz/portwatch-vi)

AnkerGames erklärt direkt bei einer Aktion, warum sie unter Umständen nicht verfügbar ist. Die PortWatch-Dokumentation führt Hindernisse beim jeweiligen Eintrag. In 4cms steht der Vorschauhinweis jetzt beim Format und beim aktuellen Download-Status. Albumvorschauen zeigen bei fehlender Vorlage ein Vorschaubild oder Symbol. Die offenen Referenztabs waren für einen direkten Vergleich der entsprechenden Fehlerzustände nicht erreichbar. [AnkerGames-Detailseite](https://ankergames.net/game/subnautica) · [PortWatch-Dokumentation](https://github.com/4lwayz/portwatch-vi)

AnkerGames zeigt den Download oberhalb der ausführlichen Beschreibung. Im WoltLab Plugin-Store steht die Download- oder Kaufaktion bei den Versionsangaben, und Dateiinformationen haben einen eigenen Abschnitt. In 4cms bleibt der Download bei den Medienaktionen. Die kompakte Dateikarte nennt Typ und Format und nutzt ein vorhandenes lokales Vorschaubild. Der Status berücksichtigt fehlende Downloads und Vorschauen. MP3 verwendet den vorhandenen Browser-Player. Browserprüfungen decken die modernen Dateikarten ab. Eine separate HTTP-Prüfung prüft die bisherige klassische ZIP-Seite. [AnkerGames-Detailseite](https://ankergames.net/game/subnautica) · [WoltLab Plugin-Store](https://www.woltlab.com/pluginstore/file/9081-saison-stile/)

Auf der live geprüften Subnautica-Detailseite unterscheidet AnkerGames den primären Download vom Launcher und der Favoritenaktion. PortWatch verlinkt aus Race zur zugehörigen Lab-Testaktion. In 4cms bleibt der direkte Download sichtbar, und die optionale ZIP-Auswahl steht daneben, wenn beide erlaubt sind. Eine vergleichbare Auswahl zwischen direktem Download und ZIP bleibt in den Referenzen ungeprüft. [AnkerGames-Detailseite](https://ankergames.net/game/subnautica) · [PortWatch](https://portwatch-vi.xyz/#race)

**Bilddiskussion · Rückweg nach Bearbeiten oder Löschen eines Kommentars**

Die betrachtete AnkerGames-Detailseite zeigt den Katalogkontext beim Eintrag. Die PortWatch-Projektdokumentation beschreibt Statusinformationen am einzelnen Eintrag. In 4cms führt die Bestätigung zurück zum bearbeiteten Kommentar oder nach einer Löschung zur verbleibenden Diskussion. Sie behält den Einstieg aus der Galerie bei und berücksichtigt, ob die Diskussion weiterhin sichtbar ist. Moderation und Rückwege im angemeldeten Zustand bleiben bei den Referenzen ungeprüft. [AnkerGames-Detailseite](https://ankergames.net/game/subnautica) · [PortWatch-Projektdokumentation](https://github.com/4lwayz/portwatch-vi)

**Eigene Bilder · Rückweg nach Bearbeiten und Löschen**

Die betrachtete AnkerGames-Detailseite zeigt den Katalogpfad unmittelbar über dem Eintrag. Die PortWatch-Projektdokumentation ordnet Statusmeldungen dem jeweiligen Eintrag zu. In 4cms behält das Mitgliedsformular die sichtbare Ursprungsliste. Die Bestätigung nach dem Löschen nennt die Liste, zu der das Mitglied zurückkehrt. Die bestehenden Rechte für Bildbesitzer und Kategorien bestimmen den Zugriff. Die Bearbeitungs- und Löschabläufe im angemeldeten Zustand bleiben bei den Referenzen ungeprüft. [AnkerGames-Detailseite](https://ankergames.net/game/subnautica) · [PortWatch-Projektdokumentation](https://github.com/4lwayz/portwatch-vi)

**E-Cards · Vorschau, Rückweg und Versandbestätigung**

Die betrachtete AnkerGames-Detailseite zeigt Titel und Herkunft beim Eintrag. Die PortWatch-Projektdokumentation beschreibt Statusinformationen am einzelnen Eintrag. In 4cms bietet die E-Card-Vorschau neben Bearbeiten und Senden einen beschrifteten Rücklink zum Bild. Die Bestätigung gehört zum einzelnen Entwurf und prüft vor Ausgabe eines Rücklinks die aktuelle Bildsichtbarkeit. Der Bildlink behält die aktive Albumseite, die Suche, den Ranglistenfilter oder die Leuchtkastenseite bei. Für Empfänger führt er direkt zum Bild. Bildansicht und E-Card-Versand sind im ACP getrennte Kategorierechte. Der direkte Vergleich mit den Abläufen zum Teilen von Medien in angemeldeten Referenzansichten bleibt offen. [AnkerGames-Detailseite](https://ankergames.net/game/subnautica) · [PortWatch-Projektdokumentation](https://github.com/4lwayz/portwatch-vi)

Die live geprüfte AnkerGames-Topliste setzt die führende Kennzahl nahe an den Titel und bietet Chart und Raster. PortWatch stellt Rang und aktuellen Wert vor den Zusatzwerten dar. 4cms verwendet ein einheitliches Rang-Badge, hebt die gewählte Kennzahl hervor und hält die Medienaktionen in allen drei Ansichten erreichbar. Im Raster teilen sich Medientyp und Neu-Badge die Vorschau, damit mehr Titeltext sichtbar bleibt. Der visuelle Referenzvergleich fand am Desktop statt. [AnkerGames-Topliste](https://ankergames.net/top-games) · [PortWatch-Rangliste](https://portwatch-vi.xyz/#race)

Die AnkerGames-Topliste gruppiert Genre, Kennzahl und Ansicht. PortWatch zeigt die gewählte Sortierung unmittelbar über den Projekten. In 4cms stehen Kennzahl, Kategorie und sichtbare Eintragszahl bei den Ergebnissen. Kennzahlwechsel, Kategorieauswahl und Rückkehr zu allen Kategorien fokussieren diese Zusammenfassung auch bei leerer Auswahl. Das native Formular erhält die gewählte Sprache. [AnkerGames-Topliste](https://ankergames.net/top-games) · [PortWatch-Rangliste](https://portwatch-vi.xyz/#race)

**Ranglistenkarten · Bilder beim Stöbern speichern**

Die bisherigen Referenzbeobachtungen zeigen Aktionen am jeweiligen Katalogeintrag bei AnkerGames und den relevanten Status auf der Ranglistenkarte in der PortWatch-Projektdokumentation. 4cms platziert die Leuchtkasten-Aktion direkt am Ranglisteneintrag und behält Kennzahl und Album bei. Die kompakte Symbolschaltfläche bleibt für Mitglieder sichtbar und ist per Tastatur und mit Hilfstechnik bedienbar. Die Aktion berücksichtigt die im ACP eingestellte Kategoriesichtbarkeit. Der offene AnkerGames-Tab war nicht erreichbar. Ein direkter Vergleich der Speicherfunktion im angemeldeten Zustand bleibt offen. [AnkerGames-Katalog](https://ankergames.net/) · [PortWatch-Projektdokumentation](https://github.com/4lwayz/portwatch-vi)

**Medien aus einer Rangliste · Rückweg bei Aktionen**

Die öffentliche Subnautica-Seite bei AnkerGames zeigt den Katalogkontext unmittelbar vor dem Detail. Die PortWatch-Projektdokumentation beschreibt Informationen zum einzelnen Eintrag neben einer gemeinsamen Rangliste. In 4cms bleibt die Ranglistenauswahl beim Blättern durch Nachbarmedien im Album und bei der Leuchtkasten-Aktion verfügbar. Die 4cms-Tests entziehen das Bildansichtsrecht für das Album und prüfen, dass die Galerie die gesperrte Rangliste dann nicht mehr anbietet. Der Kategorieeditor speichert getrennte Zielgruppen für Kategorie- und Bildzugriff. Bildzähler werden im Editor nur mit ausdrücklich gesetztem Kontrollkästchen geändert. Die Galerie prüft, welche Bewertungen für die Rangliste vergleichbar sind. Der geöffnete AnkerGames-Tab und die PortWatch-Liveansicht waren nicht zugänglich. [AnkerGames-Detail](https://ankergames.net/game/subnautica) · [PortWatch-Dokumentation](https://github.com/4lwayz/portwatch-vi)

**Galerienavigation · automatische Navigationspfade**

Die betrachtete AnkerGames-Detailseite zeigt den Katalogpfad unmittelbar über dem Inhalt. Laut PortWatch-Projektdokumentation steht der aktuelle Kontext beim jeweiligen Eintrag. In 4cms verlinkt der Navigationspfad erreichbare Oberseiten und markiert die aktuelle Seite. Suche, Ranglisten und Leuchtkasten behalten ihre geprüften Rückwege. Beim Upload aus einem Album bleiben die Albumlinks sichtbar. Der Trenner ist Teil des Galerie-Designs. Auf schmalen Bildschirmen bricht der Pfad um. Direkte Vergleiche für angemeldete Kontoseiten und Fehlerzustände bleiben offen. [AnkerGames-Detailseite](https://ankergames.net/game/subnautica) · [PortWatch-Projektdokumentation](https://github.com/4lwayz/portwatch-vi)

**Kompakte Zufallsbild-Vorschauen mit Text auf dem Motiv**

AnkerGames zeigt den Titel und eine Aktion auf dem Startseitenmotiv. Die PortWatch-Projektdokumentation beschreibt knappe Statusangaben nahe beim Hauptinhalt. In 4cms sitzt der Text auf schmalen Startseiten und eigenständigen Zufallskarten auf einer deckenden Fläche im Motiv. Der Titel führt zur Detailseite. Das Badge „Neu“ nutzt den vorhandenen Status. Audio und Video verwenden ihre Vorschaubilder. Die breite Startseite behält die Anordnung von Motiv und Direktwahl. Angemeldete Referenzansichten und echte Geräte bleiben offen. [AnkerGames](https://ankergames.net/) · [PortWatch](https://github.com/4lwayz/portwatch-vi)

**Bewertungen in gemeinsamen Medienvorschauen**

AnkerGames zeigt den Durchschnitt und die Zahl der Rezensionen beim Titel auf der Subnautica-Detailseite. Die PortWatch-Projektdokumentation ordnet ergänzende Informationen direkt der Kennzahl des jeweiligen Eintrags zu. In 4cms verwenden Startseite, Alben, Suche und Lightbox dasselbe Thumbnail-Badge in den jeweils angebotenen Ansichten. Zufallsbilder und Startseiten-Slider zeigen den Durchschnitt auf dem Bild, wenn vorhanden neben dem Neu-Badge. In den Ranglisten für Aufrufe und Downloads steht ein gültiger Durchschnitt bei der jeweils gewählten Kennzahl. Die Detailseite zeigt Stimmenzahl und Bewertungsauswahl. Das Badge setzt mindestens eine Stimme und einen Wert innerhalb der Galerieskala voraus. Die Bewertungsrangliste verwendet dieselben Bedingungen. Die Stimmenrangliste erhält die Stimmenzahl. Die Detailseite erklärt, wenn ein gespeicherter Wert nicht angezeigt werden kann. Eine sichtbare Auswahl ohne vergleichbare Bewertungen erhält einen eigenen Leerzustand. Die ACP-Übersicht und die Bildverwaltung nutzen dieselbe Skala für Werte im gültigen Bereich. [AnkerGames · Subnautica](https://ankergames.net/game/subnautica) · [PortWatch](https://github.com/4lwayz/portwatch-vi)

**Verwaltungsübersicht · Bewertungsrangliste**

Die Bewertungsrangliste bleibt aufklappbar. Jede Zeile zeigt die Bewertung und die Stimmenzahl beim Link zur Mediendetailseite. Werte auf der Galerieskala zeigen den Höchstwert als Nenner. Eine Galerie mit Medien und ohne Stimmen hat einen eigenen Leerzustand. Ältere Werte außerhalb der Skala erhalten einen Texthinweis. Die Bildverwaltung zeigt ebenfalls Stimmenzahlen und ältere Werte außerhalb der Skala. Der CrozzTube-ACP-Tab war aus diesem Chat nicht erreichbar. Ein direkter Vergleich dieser Rangliste mit WoltLab steht noch aus.

**Startseite · Slider und Direktwahl**

Auf AnkerGames’ Startseite im bereitgestellten Screenshot stehen Positionswahl, Fortschritt und Pfeile unter dem großen Motiv. PortWatch stellt den laufenden Status und die numerische Orientierung unmittelbar beim Inhalt dar. 4cms belässt die Steuerung direkt unter dem Motiv und zeigt auf breiten Ansichten das jeweilige Bild als Auswahlhilfe. Die Mobilansicht verwendet Punkte mit Positionsangabe. Hochformate und Querformate werden in der Direktwahl vollständig gezeigt. Die Pfeile sitzen mittig in ihren beschrifteten Schaltflächen. Hintergrund und Markierung kennzeichnen die aktive Vorschau, während der Fokusrahmen der Tastatur folgt. Der AnkerGames-Tab war bei diesem Detailabgleich nicht erreichbar.

Bei 918 Pixeln zeigte die angemeldete AnkerGames-Startseite acht Direktwahlen und getrennte Pfeile. PortWatch hält Status und Sortierung bei der Watchlist. 4cms bündelt Bildwahl, Pfeile und Position direkt am Motiv. Die Darstellung folgt jetzt der Tastaturreihenfolge der Bedienelemente. Entsprechende Touch- und Rechts-nach-links-Zustände in den Referenzen bleiben ungeprüft. [AnkerGames-Startseite](https://ankergames.net/) · [PortWatch](https://portwatch-vi.xyz/#watchlist)

**Bildverwaltung · Liste, Raster und Filter**

- **Tag-Status · lokal umgesetzt.** „Mit Tags“ und „Ohne Tags“ stehen bei den Hauptfiltern, damit ein getaggtes Bild ohne bekannten Begriff auffindbar ist. Liste und Raster zeigen die Anzahl unterschiedlicher Tags beim Status des Bildes. Die Suche nach einem bekannten Tag-Begriff bleibt unter „Erweiterte Filter“. Die Platzierung greift die bereits beobachtete Trennung häufiger und gelegentlicher Kriterien in CrozzTube Content und die Gruppierung der Filter in WoltLab Medien auf. Die beiden ACP-Referenzseiten standen in der aktuellen Tabliste für einen direkten erneuten Vergleich nicht bereit.
- Der Navigationspfad und „Abbrechen“ führen von der Bildbearbeitung zur ursprünglichen Ergebnisseite zurück und heben den Eintrag in beiden Ansichten hervor. Fehlt er, führt der Rückweg zu einem kurzen Hinweis oberhalb der Ergebnisse. Die Umsetzung knüpft an die bereits beobachteten Eintragsaktionen im CrozzTube-ACP und den Rückweg per Navigationspfad in WoltLab an. Die direkte Prüfung der aktuellen Referenztabs und des entsprechenden Rückwegs nach dem Speichern eines Mediums steht aus.
- Editor und Bildliste zeigen die Galerieverfügbarkeit beim gespeicherten Eintrag. Der bereits geprüfte CrozzTube-Bereich „Content“ bündelt Status und Aktionen am Eintrag. Das WoltLab-Handbuch beschreibt den Medienzugriff zusammen mit den Feldern der Bearbeitung. Im öffentlichen Teil platziert AnkerGames die Aktionen auf der Detailseite. Die Oberfläche von PortWatch blieb unerreichbar. Der Galerielink im 4cms-Editor öffnet den gespeicherten Eintrag, während das Formular offen bleibt. Die Bildliste verlinkt nur erreichbare Detailseiten. Die angemeldeten Referenztabs und vergleichbaren Wechsel von der Bearbeitung in die Detailseite stehen für die direkte Prüfung noch aus. [WoltLab-Medienverwaltung](https://manual.woltlab.com/en/media/) · [AnkerGames-Detailseite](https://ankergames.net/game/subnautica)

- CrozzTube-ACP, Content (`/admin/content`). Die befüllte Liste bündelt Auswahl, Vorschau, Titel und Sichtbarkeit. Jede Zeile hat eigene Aktionen. „More Filters“ hält selten benötigte Kriterien aus der Hauptsuche heraus. Der Einstieg erfolgte über Reports (`/admin/reports`).
- WoltLab-ACP, Inhalt → Medien (`/acp/index.php?media-list/`). Hochladen ist eine Seitenaktion. Der Filter öffnet einen Dialog mit paarweise angeordneten Grenzwerten. Die lokale Liste war leer. Befüllte WoltLab-Zeilen und ihre Aktionen bleiben ungeprüft.
- 4cms-ACP, Bilder bearbeiten (`/admin/images.php?action=modifyimages`). Stift und Papierkorb führen direkt zu Bearbeitung und Löschprüfung. In der Rasteransicht liegen beide am Vorschaubild. Auf breiten Ansichten mit genauem Zeiger erscheinen die Aktionen bei Maus oder Tastaturfokus. Auf schmalen Ansichten und Touchgeräten sind sie direkt sichtbar. Dateinamen lassen sich unter den Bildangaben aufklappen. Zusammengehörige Grenzwerte stehen paarweise und behalten die strikte Größer- und Kleiner-Bedingung. Die native Aufklappfunktion erhält den Kontext auch ohne Skripte.
- Bewertungen stehen in Liste und Raster bei den Bildangaben, auch ohne Vorschau. Das folgt der beobachteten Gruppierung pro Eintrag im CrozzTube-ACP. Die an der betrachteten WoltLab-Medienliste orientierte Filteranordnung bleibt zum Sortieren und Eingrenzen verfügbar. Bewertete, unbewertete und außerhalb der Skala liegende Werte sind in 4cms erkennbar.
- Bildbearbeitung, Statistik und Bewertung. Die betrachtete CrozzTube-Medienliste gruppiert Status und Aktionen je Eintrag. Der betrachtete WoltLab-Kategorieeditor verwendet getrennte Bereiche für unterschiedliche Einstellungen. 4cms hält Sichtbarkeit und Kommentare zusammen und bietet für gelegentliche Statistikänderungen einen aufklappbaren Abschnitt. Die Auswahl bleibt zugeklappt sichtbar. Feldfehler öffnen ihn erneut. Ein direkter Vergleich dieses Statistikbereichs mit den Referenzeditoren steht noch aus.
- Vor jedem Vergleich Anwendung, Verwaltungspfad und sichtbaren Zustand prüfen. Eine zuvor betrachtete Aufnahme der öffentlichen CrozzTube-Seite ist für diesen Vergleich ausgeschlossen. Der lokale Browsertest prüft vor jeder benannten Aufnahme die 4cms-Adresse, den Verwaltungspfad und das Suchformular.

- **Verwaltung.** Die entsprechenden Abläufe in der CrozzTube-Verwaltung und im WoltLab-ACP vergleichen. Einstieg, dauerhaft sichtbare Aktionen, Auswahl verwandter Einträge und Fokus nach dem Speichern oder Abbrechen prüfen.
- **Galerie.** Die passenden Abläufe zum Entdecken, zur Detailansicht und zum eigenen Konto bei AnkerGames und PortWatch vergleichen. Den Weg von der Vorschau zum Inhalt prüfen, ebenso den Erhalt der Ausgangsansicht beim Zurückkehren und den passenden Zeitpunkt für ergänzende Informationen. Die Gestaltung beider Bereiche orientiert sich an CrozzTube.
- **Bisherige Nachweise.** Im Galeriemenü lassen sich Alben direkt öffnen und Unteralben getrennt ausklappen. Der Verwaltungsbaum zeigt die Zahl sichtbarer direkter Unterkategorien und die Aktionen am Eintrag. Die Bearbeitungsmaske trennt Einordnung und Inhalt und gruppiert die Rechte. Diese Änderungen sind umgesetzt. Direkte Vergleiche der einzelnen Formularzustände und der vollständigen Wege durch die Galerie bleiben offen. Die Ergebnisse gelten jeweils nur für die geprüfte Aktion.

CrozzTube trennt in der Meldungsübersicht und der Rollenverwaltung die Seitenaktionen von einzelnen Einträgen. In der Kategoriebearbeitung bleiben die Rechte beim jeweiligen Eintrag gruppiert. Plattformweite Kennzahlen würden hier von der Bearbeitung ablenken. In WoltLab 6.3 haben wir die Liste der Artikelkategorien, das Anlegen und einen bestehenden Eintrag ohne Speichern betrachtet. Die Liste bietet das Anlegen neben der Überschrift an. Beim Bearbeiten nennt die Überschrift den Eintrag und der Navigationspfad führt zur Liste zurück. Reihenfolge und Gruppenrechte haben eigene Abschnitte. Die einzelnen Auswahlfelder in 4cms bleiben sinnvoll, weil Sichtbarkeit, Upload und Diskussion eigene Regeln haben. In 4cms steht der Kategoriename jetzt im Seitenkopf. Der Navigationspfad führt zur Liste zurück. Der erste Formularabschnitt benennt seine Felder. „Abbrechen“ bleibt neben „Speichern“.

## Was zu prüfen ist

Die integrierte Anwendung enthält 15 öffentliche Einstiegsdateien, einen Galerie-Installer und 22 Einstiege in die Administration einschließlich der vier mitgelieferten Wartungsplugins. Der Archivassistent läuft separat aus dem Checkout oder Paket. Eine Seite mit mehreren Aufgaben zählt hier einmal. Jede Aufgabe und ihre Zwischenzustände sind einzeln zu prüfen.


### ACP-Medienablauf · vollständige Funktionszeile

Statusstufen getrennt: erfasst, verglichen, entschieden, umgesetzt, getestet, abgenommen. Gilt für veröffentlichte Medien; Freigaben und Löschen sind eigene Schritte.

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Einstieg und Liste | ja | WoltLab-Medienliste live 7.12. (Filter, Leerzustand), CrozzTube-Inhalt | Tabler-Liste mit Raster/Liste behalten | ja | PHP 8.4/8.5/8.6, Chromium/Firefox | nein | `.local/evidence/acp-media-layout-*` | Abnahme |
| Suche und Filter | ja | WoltLab-Filterleiste | entfernbare Filter, Rückweg behalten | ja | PHP 8.4/8.5/8.6, Chromium/Firefox, ohne Skripte | nein | `.local/evidence/acp-image-filter-chips-*` | Abnahme |
| Bildeditor | ja | WoltLab-Editor, CrozzTube-Datensatzaktionen | Felder, Datum, Sichtbarkeit, Chips behalten | ja | PHP 8.4/8.5/8.6, beide Browser, fünf Formulare | Chips am 4. Dezember bestätigt | `keyword-chips-feedback-verification.log` | Abnahme der übrigen Felder |
| Stapelanlage | ja | WoltLab-Mehrfachupload | ein Formular je Medium, Chips je Eintrag | ja | PHP 8.4/8.5/8.6, beide Browser | nein | `keyword-input-*` | Abnahme |
| Freigabe | ja | WoltLab-Medienliste ohne Freigabewarteschlange | Sichtbarkeit und Nachweis am Eintrag zeigen | ja | PHP 8.4/8.5/8.6, Chromium/Firefox | nein | `.local/evidence/moderation-approval-*` | Abnahme |
| Löschen | ja | WoltLab-Löschbestätigung | Bestätigung mit Folgen, Rückweg zur Liste | ja | PHP 8.4/8.5/8.6, Chromium/Firefox | nein | `.local/evidence/acp-image-delete-*` | Abnahme |

Fehlende Entsprechungen: Die WoltLab-Medienliste wurde am 7. Dezember 2026 angemeldet verglichen (Aktion „Hochladen“, Filter, Leerzustand); eine Freigabewarteschlange fehlt dort. CrozzTube-Inhalte wurden nur lesend geprüft.

### ACP-Benutzer und Gruppen · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Benutzerliste und Suche | ja | WoltLab-Benutzerliste live 7.12. (Schnellsuche, Spalten, Filter) | zwei unabhängige Suchen, Rückweg je Tab | ja | PHP 8.4/8.5/8.6, Chromium/Firefox | nein | `.local/evidence/directory-origin-*` | Abnahme |
| Konto bearbeiten | ja | WoltLab-Handbuch, CrozzTube-Datensatzaktionen | Aktionen am Eintrag, Herkunft der Rückwege erhalten | ja | Live-Demo: Speichern meldet „User edited“ und führt über den erhaltenen Verzeichnis-Ursprung mit Zeilenanker zurück; veralteter Entwurf 409 mit exakter Meldung ohne Überschreiben; ungültige Adresse 422 mit erhaltener Eingabe | nein | `.local/evidence/acp-account-return-live.log`, `.local/evidence/acp-user-delete-*` | Abnahme |
| Konto löschen | ja | WoltLab-Sammellöschung | Einzel- und Sammellöschung mit Beleg | ja | PHP 8.4/8.5/8.6, beide Browser | nein | `.local/evidence/acp-user-delete-*` | Abnahme |
| Gruppen und Rechte | ja | WoltLab-Gruppenrechte | Mitgliedschaften und Kategorienrechte im Formular | ja | PHP 8.4/8.5/8.6, Chromium 1440/390/320, System/Hell/Dunkel | nein | `.local/evidence/acp-groups-http-php8*.txt`, `acp-groups-browser.txt` | Abnahme |
| Datumsfilter | ja | WoltLab-Filter | getrennte Felder für Registrierung und Aktivität | ja | PHP 8.4/8.5/8.6, beide Browser, mit und ohne Skripte | nein | `.local/evidence/acp-user-date-range-*` | Abnahme |

Fehlende Entsprechungen: Die geöffneten ACP-Referenztabs waren nicht erreichbar; die tatsächlichen Rückwege der Referenzen nach dem Speichern bleiben ungeprüft. Vergleich stützt sich auf Handbuch und frühere Beobachtungen.

### ACP-Einstellungen · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Übersicht und Einstellungssuche | ja | WoltLab-Konfiguration live 7.12. (Tabs, keine Feldsuche), CrozzTube-Konfiguration | Feldsuche über alle 62 Einstellungen, Treffer öffnet den Abschnitt | ja | PHP 8.4/8.5/8.6, Chromium/Firefox 320/1080 | nein | `.local/evidence/finder-*`, `.local/evidence/reference-comparison-woltlab-2026-12-07.log` | Abnahme |
| Speichern und Rückmeldung | ja | CrozzTube gruppierte Felder | Fokus unter der Kopfzeile, neutraler Hinweis beim Neuladen, Beleg je Änderung | ja | PHP 8.4 MyISAM, 8.5.13/8.6.0 InnoDB, beide Browser, ohne Skripte | nein | `.local/evidence/settings-receipts-*` | Abnahme |
| Sprache und Darstellung | ja | WoltLab-Sprachwahl, CrozzTube-Branding | Sprachwahl im ACP, System/Hell/Dunkel | ja | PHP 8.4/8.5/8.6, Chromium/Firefox 320–1440; Browser: Hell/Dunkel angewendet, nach Neuladen erhalten, ohne Überlauf | nein | `acp-palette-php8*`, `.local/evidence/acp-palette-browser-verification.log`, `dev/tests/acp-palette.cjs` | Abnahme |
| Speicher- und Uploadgrenzen | ja | WoltLab-Systemvoraussetzungen | Grenzen im Formular mit Hinweis und Prüfung | ja | `.local/evidence/acp-upload-limit-apply.txt`, Preflight-Läufe PHP 8.4/8.5/8.6 | nein | `preflight-*` | Abnahme |
| Bildverarbeitung | ja | WoltLab-Bildverarbeitung | feste und proportionale Maße, Qualität, erhaltene Auswahl | ja | PHP 8.4/8.5/8.6, Chromium 918/1200, Firefox 360 ohne Skripte | nein | `.local/evidence/resizer-settings-*`, `thumbnail-settings-*` | Abnahme |
| Seitennavigation | ja | WoltLab-Navigation | Pfade und Navigationseinstellungen speichern | ja | PHP 8.4/8.5/8.6, Chromium/Firefox 320–1440 | nein | `.local/evidence/acp-breadcrumbs-*` | Abnahme |

Fehlende Entsprechungen: Die WoltLab-Konfiguration wurde am 7. Dezember 2026 angemeldet verglichen (Tabs, Felder, keine Feldsuche); CrozzTube zeigt gruppierte Felder, jedoch keine Feldsuche auf der betrachteten Seite.

### ACP-Kommentarmoderation · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Liste, Suche und Filter | ja | CrozzTube Reports live 7.12.; WoltLab-Instanz ohne Kommentarverwaltung (nur Hinweise und fehlgeschlagene Anmeldungen) | entfernbare Filter, Rückweg je Suche, Leerzustand | ja | PHP 8.4/8.5/8.6, Chromium 1200 dunkel, Firefox 320 hell ohne Skripte | nein | `.local/evidence/acp-moderation-filters-*` | Abnahme |
| Galerie-Vorschau | ja | CrozzTube „Review item" am Eintrag | konkreter Kommentar aus Bearbeitung, Fehler und Löschprüfung | ja | PHP 8.4/8.5/8.6, Chromium 1280, Firefox 320 dunkel ohne Skripte | nein | `.local/evidence/acp-comment-preview-*` | Abnahme |
| Bearbeiten und Rückwege | ja | WoltLab-Kategorieeditor (Eintrag oberhalb des Formulars) | Fokus, Abbruch, Feldlinks nach abgewiesenen Eingaben | ja | PHP 8.4/8.5/8.6, beide Browser, ohne Skripte | nein | `.local/evidence/comment-navigation-*` | Abnahme |
| Löschen mit Bestätigung | ja | CrozzTube-Aktionen am Eintrag | getrennte Belege je Aktion, einmalige Verwendung, Seitennummer nach Löschen | ja | PHP 8.4/8.5/8.6, Chromium 1200, Firefox 360 ohne Skripte | nein | `.local/evidence/comment-moderation-*` | Abnahme |
| Datumsfilter | ja | WoltLab-Datumsfilter | Kommentardatum filtern, Uhrzeit-Links erhalten | ja | PHP 8.4/8.5/8.6, beide Browser, 320/1180, ohne Skripte | nein | `.local/evidence/acp-date-range-*` | Abnahme |

Fehlende Entsprechungen: WoltLab bietet in dieser QA-Instanz keine Kommentarverwaltung; das Menü nennt nur Hinweise und fehlgeschlagene Anmeldungen. CrozzTube Reports diente als Muster für Aktionen am Eintrag.

### ACP-Backup und Wiederherstellung · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Übersicht und Tabellenauswahl | ja | WoltLab-ACP ohne Sicherungsfunktion (Menü ohne Eintrag) | alle Tabellen vorausgewählt, verständliche und technische Namen | ja | PHP 8.4/8.5/8.6, Chromium/Firefox 320/918/1440, drei Sprachen, 320 ohne Skripte | nein | `acp-backup-php8*`, `acp-backup-{320,918,1440}.png`, `acp-backup-browser*` | Produktionshosting, Abnahme |
| Export und Download | ja | keine Entsprechung geprüft | SQL und Gzip, geschützte Ausgabe | ja | PHP 8.4/8.5/8.6; veränderte, abgeschnittene und veraltete Archive abgelehnt | nein | `acp-backup-php8*.txt`, `acp-backup-apply.txt` | Abnahme |
| Wiederherstellung | ja | keine Entsprechung geprüft | Umfang, Bestätigung der Wartungsvorbereitung, Sicherung des vorherigen Stands | ja | PHP 8.4/8.5/8.6; teilweise und vollständige Wiederherstellung, Trigger-Ablehnung, öffentliche Kategorie geprüft | nein | `acp-backup-*` | Produktionshosting, Abnahme |
| Löschen einer Sicherung | ja | keine Entsprechung geprüft | konkrete Datei prüfen, Hinweis bei fehlendem privatem Ordner | ja | PHP 8.4/8.5/8.6 | nein | `acp-backup-*` | Abnahme |
| Rückwege, Fokus und Fehler | ja | – | Fokus nach Aktion, Rückweg zur Übersicht | ja | beide Browser, drei Sprachen, ohne Skripte bei 320 | nein | `acp-backup-browser*` | Abnahme |

Fehlende Entsprechungen: Weder das WoltLab-ACP noch CrozzTube bieten eine Sicherungsansicht; die Prüfung auf Produktionshosting steht aus. Die Entwicklungsinstanz nutzt ein privates dauerhaftes Volume.

### Galerie-Detailseite · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Medium, Titel, Beschreibung | ja | AnkerGames-Detail | Angaben und Aktionen am Medium | ja | PHP 8.4/8.5/8.6, Chromium/Firefox 320–1440 | nein | `php-lint-matrix.txt`, `detail-*` | Abnahme |
| Nachbarmedien | ja | AnkerGames „More from“, PortWatch Race | Titel und Vorschau/Symbol, Fokus auf dem Ziel | ja | 3 Laufzeiten, beide Browser, 320/1200 | nein | `neighbors-*`, `acp-comment-preview-*` | Abnahme |
| Kommentare | ja | AnkerGames-Editor | direkte Formatierung, native Vorschau, Entwurf erhalten | ja | 3 Laufzeiten, beide Browser, dunkel bei 390 | ja (Vorschau am 4. Dez.) | `comment-composer-verification.log` | Abnahme der übrigen Zustände |
| Gastprüfung | ja | – | Textfrage erst beim Absenden, Entwurf bleibt | ja | 3 Laufzeiten, beide Browser | nein | `guest-comment-check-verification.log` | Abnahme |
| Bewertung | ja | AnkerGames-Favorit, PortWatch-Status | beschriftete Aktion, Reihenfolge, Fokus | ja | 3 Laufzeiten, beide Browser, ohne Skripte | nein | `detail-rating-position-*` | Abnahme |
| Tags | ja | WoltLab-Tag-Links | Hauptname am Bild, Filter im Ergebnis | ja | 3 Laufzeiten, beide Browser | ja (Tag-Abnahme) | `.local/evidence/tags-unified-php8*-run1.log`, `tags-unified-chromium-run1.log`, `tags-unified-firefox-run1.log`, `tag-synonyms-live-acceptance-run1.log`, `tag-synonyms-live-acceptance-run2.log` | – |
| Eingebettete Daten | ja | AnkerGames-Systemanforderungen, PortWatch-Messwerte | IPTC/EXIF einzeln aufklappbar | ja | 3 Laufzeiten, beide Browser, ohne Skripte | nein | `.local/evidence/detail-metadata-php8*`, `detail-metadata-browser.log`, `metadata-next-live-*` | Abnahme |
| Rückwege und nicht verfügbare Seite | ja | AnkerGames-Katalogpfad, PortWatch-Statuslink | Rückweg zu Album, Suche, Rangliste, Leuchtkasten | ja | 3 Laufzeiten, beide Browser, 320 ohne Skripte | nein | `detail-unavailable-*`, `album-card-return-*`, `contributor-origin-*` | Abnahme |

Fehlende Entsprechungen: Vergleichbare Fokuswechsel und ausgeblendete Zustände in den Referenzen bleiben ungeprüft; die Referenzen zeigen öffentliche Ansichten ohne Anmeldung.

### Galerie-Startseite und Katalog · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Spotlight und Rückweg | ja | AnkerGames-Startseite | Wechsel, Rücksprungfokus, Hinweis erhalten | ja | PHP 8.4/8.5/8.6, Chromium 1280, Firefox 360 ohne Skripte | nein | `.local/evidence/spotlight-return-*` | Abnahme, Slider-Konfiguration (I-32/I-59) |
| Neue Bilder | ja | AnkerGames „New" | Vorschau und vollständige Liste, Sichtbarkeit | ja | 3 Laufzeiten, beide Browser, ohne Skripte | nein | `.local/evidence/home-recency-*` | Abnahme |
| Top-Bilder und Ranglisten | ja | PortWatch-Liste | Rangfolge, Links je Rubrik | ja | 3 Laufzeiten, beide Browser | nein | `.local/evidence/rankings-*` | Abnahme |
| Rubriken und Kategorien | ja | AnkerGames-Katalog, WoltLab Plugin Store | Karten und Sprunganker, Fokus am Ziel | ja | 3 Laufzeiten, beide Browser, ohne Skripte | nein | `.local/evidence/home-card-origin-*`, `tiles-*` | Abnahme |
| Aktionen auf Karten | ja | AnkerGames-Favorit | Leuchtkasten je Karte, Rückmeldung an der Rubrik | ja | 3 Laufzeiten, beide Browser, ohne Skripte | nein | `.local/evidence/home-card-lightbox-*` | Abnahme |
| Sucheinstieg in der Kopfzeile | ja | AnkerGames-Suche, PortWatch-Sortierung | Suchfeld mit lokaler Vorschau und native Suche | ja | 3 Laufzeiten, beide Browser, 320 ohne Skripte | nein | `.local/evidence/header-image-search-*` | Abnahme |
| Seitengröße und Rückmeldung | ja | – | Hinweis am zurückgegebenen Bereich | ja | 3 Laufzeiten, beide Browser, 320 ohne Skripte | nein | `.local/evidence/home-size-feedback-*` | Abnahme |
| Reihenfolge der Abschnitte | ja | AnkerGames-Aufbau | Spotlight, Neu, Top, Kategorien, Kategorie-Box | ja | 3 Laufzeiten, beide Browser; konfigurierbar über Einstellungen → Optik (I-59/I-33) | nein | `.local/evidence/home-order-*`, `.local/evidence/home-box-verification.log` | Abnahme |
| Kachelhöhen je Zeile | ja | AnkerGames-Karten | Bild, Titel, Metadaten und Aktion am Kartenende ausgerichtet | ja | Chromium 390/768/1440: Aktionsflächen je Zeile auf gleicher Höhe, kein Überlauf | nein | `.local/evidence/home-box-verification.log`, `dev/gallery-assets/gallery.css` | Abnahme |

Am 8. Dezember ausgewählter Umfang: öffentliche Inhaltsrouten (Startseite, Kategorie/Album, Suche/Ergebnisse, Ranglisten, Detail, Merkliste und öffentliche Profile), zunächst ohne Login/Registrierung, Upload und E-Cards. Die erste 4cms-Stufe bleibt eine Startseitenverwaltung mit festen Controllern. Noch zu spezifizieren sind benannte Slots/Routenzuordnung, Controller-Regeln und Medieneinstellungen. Ein Live-Vergleich des Home-Katalogs mit dem WoltLab Plugin Store bleibt offen.

**Eigentümer-Richtung · Kopf, Startseitenboxen und Fuß, 7./8. Dezember 2026.** Die aktuelle Startseite zeigt eine eigenständige Spotlight-Slideshow, zusätzlich die aktive Box „Slider (neueste Bilder)“ und einen automatisch erzeugten Sprungstreifen zu Boxen; „Neue Bilder“ und „Top-Bilder“ erscheinen außerdem im Hauptmenü. Bei 320 Pixeln ist der Kopf ein Drawer, der Sprungstreifen bleibt aber in drei Reihen sichtbar; bei 1440 stehen Neu/Top sowohl im Kopf als auch im Streifen. Das Disclosure „Registrierte Benutzer“ und die Online-Liste sind statische Ausgabe außerhalb der Boxenverwaltung; der Account-Controller in der Boxliste dupliziert einige Headeraktionen. Die zwei Footer-Zeilen sind Template-Markup: Links passen in I-72, Credits bleiben geschützt. WoltLab 6.3 trennt BoxGridView und MenuGridView, unterstützt Seiten/Positionen und Online-Benutzer als Footer-Box. Der kompakte Footer hält Copyright in einer eigenen Systemzeile. Der Eigentümer bestätigte die Zuständigkeiten am 7. Dezember und wählte am 8. Dezember Routenumfang, User-Menü-/Inhaltsbox-Aufteilung, Suchintegration und den initialen Benachrichtigungsumfang. [WoltLab-6.3-Kopf/Fuß](https://www.woltlab.com/article/348-new-features-in-woltlab-suite-6-3-header-footer) · [BoxHandler](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/box/BoxHandler.class.php) · [BoxGridView](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/gridView/admin/BoxGridView.class.php) · [MenuGridView](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/gridView/admin/MenuGridView.class.php)

Lesender aktueller 4cms-Stand, SQL-Inventar, Referenzzustände und SHA-256: `../.local/evidence/home-architecture-owner-review-2026-12-07.log` und `.log.sha256`. Eigentümer-Auswahl und verbleibende Punkte: `../.local/evidence/shared-shell-owner-decisions-2026-12-08.log` und `.log.sha256`. Der heutige WoltLab-ACP-Boxlistenaufruf leitete zur erneuten Anmeldung um; die frühere Live-/Quellbeobachtung bleibt dokumentiert. Die öffentliche WoltLab-Community (6.2.9) zeigte im User-Menü einen Benachrichtigungsbereich mit Einstellungen und Gesamtansicht; die Liste gruppiert Ereignisse nach Datum. Die CrozzTube Website Configuration zeigte Branding und Designparameter, nicht Boxen/Benachrichtigungen. Keine Referenzdaten wurden geändert.

**Vor Implementierung weiterhin zu klären:** konkrete Slots/Routenzuordnung und Controller-Allowlist; Medienmodi, Einstellungsabbildung und Editor-Bedienelemente; Empfänger-/Sichtbarkeits- und Leseregeln, Voreinstellungen, E-Mail-Zustellung, Aufbewahrung und Paginierung für I-86. Suchsemantik und User-Menü-/Inhaltsbox-Aufteilung sind entschieden.

| Bereich | aktueller Stand | Referenz | Eigentümer-Richtung | umgesetzt/geprüft | offen |
| --- | --- | --- | --- | --- | --- |
| Systemgrenzen | Boxen verwalten nur Home-Controller; keine suite-eigene Seiten-/Menüverwaltung | WoltLab 6.3 trennt BoxGridView, MenuGridView und Seiten; CrozzTube Website Configuration enthält Branding/Design, keine Boxverwaltung | Boxen = Inhalte, Menüs = Links, Seiten = redaktioneller Inhalt; Shell separat, Credits geschützt | Grenzen am 7.12. bestätigt; keine Schema-/Shelländerung | Controller- und Schema-Verträge |
| Zielseiten und Positionen | Home-Tabelle mit festen Controllern und Position 1–5, kein Seitenfeld | WoltLab weist Boxen Seiten und benannten Positionen zu | öffentliche Inhaltsrouten; Login/Registrierung, Upload und E-Cards zunächst ausnehmen; explizite benannte Slots | Umfang am 8.12. ausgewählt; nicht implementiert/getestet | Routenzuordnung, konkrete Slots, Bedingungen/Rechte und Controller-Allowlist |
| Spotlight und Medienboxen | Spotlight-Einstellung und aktive „Slider (newest images)“-Box sind getrennt | WoltLab-Box-Controller, AnkerGames-Startseite | ein generischer Controller für Quelle und Darstellung; bestehende Modi/Optionen erhalten | Umfang am 8.12. ausgewählt; nicht implementiert/getestet | genaue Modusabbildung, erhaltene Einstellungen und Editor-Bedienelemente |
| Responsive Shell und User-Menü | Header, User-Aktionen und Footer teils statisch; Account-/Online-Ausgabe teils doppelt/statisch | WoltLab Header/Footer und User-Menü; CrozzTube Website Configuration | ein responsives Layout/Drawer; User-Menü für Kontoaktionen; optionale Account-/Online-Boxen nur Inhalt | Umfang am 8.12. ausgewählt; keine Shelländerung | Menübeschriftung/-reihenfolge, Box-Slots und Online-Platzierung |
| Suche und Benachrichtigungen | Header-Schnellsuche und erweiterte Suche vorhanden; Benachrichtigungen derzeit E-Mail-only | WoltLab Public Community 6.2.9: User-Menü mit Benachrichtigungsansicht, Einstellungen, Gesamtansicht; Datum gruppierte Eventlinks und Suche mit Bereichsfilter | Suchsemantik beibehalten, bestehende Suche in Shell platzieren. In-App-Startumfang: Kommentare zu eigenen Medien und bestätigte Upload-Freigabe/-Ablehnung; Ungelesen-Zähler, aktuelle Liste, Einzel-/Alle-gelesen-Aktionen, Einstellungen und vollständige paginierte Liste | Umfang am 8.12. ausgewählt; keine Produkt-/Schemaänderung; Selbstbenachrichtigungen unterdrücken, Eigentümerschaft pro Anfrage prüfen, nur bestätigte Quellschreibvorgänge auslösen | Empfänger-/Sichtbarkeit und Leseregeln, Voreinstellungen, E-Mail-Zustellung, Aufbewahrung und Paginierungsrichtlinie (I-86) |

### Galerie-Leuchtkasten · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Sammlung und Seiten | ja | PortWatch-Watchlist | Seite, Seitengröße und Kontext erhalten | ja | PHP 8.4/8.5/8.6, Chromium 1280 hell, Firefox 360 dunkel ohne Skripte | nein | `.local/evidence/lightbox-collection-feedback-*`, `gallery-pagination-focus-*` | Abnahme |
| Hinzufügen und Entfernen | ja | AnkerGames-Favorit, PortWatch-Status | Rückmeldung am Bereich, einmalige Meldung | ja | 3 Laufzeiten, Chromium 918, Firefox 320, ohne Skripte | nein | `.local/evidence/album-lightbox-*`, `home-card-lightbox-*` | Abnahme |
| Leeren | ja | – | Fokus nach dem Leeren, nächste Tastaturaktion | ja | 3 Laufzeiten, beide Browser | nein | `.local/evidence/lightbox-collection-feedback-*` | Abnahme |
| ZIP-Download | ja | AnkerGames-Download | Einzel-ZIP, Downloadzähler, Fehlerrückweg | ja | 3 Laufzeiten, Chromium 1200, Firefox 320 ohne Skripte | nein | `.local/evidence/download-origin-*` | Abnahme |
| Rückwege | ja | AnkerGames-Serienlinks | zur Ausgangskarte, Detailseite, Suche, nach Löschung | ja | 3 Laufzeiten, beide Browser, ohne Skripte | nein | `.local/evidence/lightbox-card-return-*`, `detail-unavailable-*` | Abnahme |
| Rollen und Gastgrenzen | ja | – | Gast- und Kontogrenzen, erhaltene Anzahl pro Seite | ja | 3 Laufzeiten; sieben Ausgangsversionen der Route ergeben dieselbe Zieldatei | nein | `.local/evidence/lightbox-card-return-*` | Abnahme |

Fehlende Entsprechungen: Eine Live-Ansicht der Referenz-Sammlungen mit Anmeldung fehlt; die Referenzen zeigen öffentliche Merklisten ohne Kontoaktionen im Detail.

### Galerie-Upload und eigenes Profil · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Upload-Formular | ja | AnkerGames-Meldedialog | Felder, Kategorie, Chips, Grenzen am Formular | ja | PHP 8.4/8.5/8.6, Chromium/Firefox 320–1280, ohne Skripte | nein | `.local/evidence/upload-field-feedback-*`, `keyword-input-*` | Abnahme |
| Eingabefehler | ja | AnkerGames-Formular | Fokus auf der Übersicht, Sprunglinks, Entwurf bleibt | ja | 3 Laufzeiten, beide Browser, ohne Skripte | nein | `.local/evidence/upload-field-feedback-*` | Abnahme |
| Beleg und Ziel | ja | AnkerGames-Bestätigung | Titel, Zielpfad, Rückweg zur Albumauswahl | ja | 3 Laufzeiten; Original und elf Ausgangsstände identisch | nein | `.local/evidence/upload-receipt-context-*` | Abnahme |
| Eigene Medien | ja | PortWatch-Eintrag | Bearbeiten/Löschen mit Rückweg zur richtigen Zeile | ja | 3 Laufzeiten, beide Browser, 320 ohne Skripte | nein | `.local/evidence/contributor-origin-*` | Abnahme |
| Konto und Anmeldung | ja | AnkerGames-Konto | Rücksprung zur Karte, Hinweis bei fehlendem Bild | ja | 3 Laufzeiten, Chromium 1200, Firefox 320 ohne Skripte | nein | `.local/evidence/media-sign-in-*`, `account-recovery-*` | Abnahme |
| Profil und Seitengröße | ja | PortWatch-Einstellungen | Profilangaben und Seitengröße speichern | ja | 3 Laufzeiten, beide Browser | nein | `.local/evidence/gallery-page-size-*`, `gallery-account-*` | Abnahme |

Fehlende Entsprechungen: Die Referenzen zeigen öffentliche Melde- und Kontoeinstiege; angemeldete Upload- und Profilzustände wurden dort nicht durchlaufen. Ein direkter Vergleich der Belegansichten bleibt offen.

### ACP-Kategorien mit Detail-Editor · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Baum und Zweigzustand | ja | WoltLab-Artikel-/Medienkategorien live 7.12. (Anlageformular, Zeilenaktionen), CrozzTube Content | Sammelaktionen, getrennte Tabs, Filterrücksetzung | ja | PHP 8.4/8.5/8.6, Chromium/Firefox 320 dunkel, 1200 hell, 360 ohne Skripte | nein | `.local/evidence/category-branch-state-*`, `categories-chromium.txt` | Abnahme |
| Anlegen und Bearbeiten | ja | WoltLab-Editor (Eintrag oberhalb des Formulars) | aktueller Pfad, wirksame Berechtigung, Beleg | ja | 3 Laufzeiten, Chromium 1200, Firefox 360 dunkel ohne Skripte | nein | `.local/evidence/category-scoped-receipt-*` | Abnahme |
| Verschiebeziel | ja | WoltLab-Core-6.3-Kategoriebaum/-Formular; CrozzTube-Kategoriedialog | durchsuchbares Ziel, Zweigausschluss, Zielpfad/Position und geerbte Sichtbarkeit; natives Formular als Rückfall | ja | synthetisches Speichern und Wiederöffnen auf PHP 8.4/8.5/8.6; öffentlicher Pfad und Rechte nach dem Verschieben | nein | `.local/evidence/category-move-picker-*`, `category-move-filter-*`, `category-move-handle-php*.log` | Abnahme |
| Ziehquelle und Reihenfolge | ja | WoltLab 6.3 `CategoryNodeTreeView`: eigener führender Griff; „Sortierung speichern“ nach Änderung | nur der führende Griff startet native Ziehaktion; Reihenfolge von Griff, Kategoriename/-angaben und Zeilenmenü; Name/Link auswählbar; Griff und Zeilenaktion öffnen den geschützten Zieldialog; direkte Auf-/Abwärtsaktionen entfernen | ja | `dev/tests/category-handle-browser.cjs`: Ziehen am Text ohne Wirkung, Griffvorschau, keine direkte Sortieraktion, Tastaturmenü, Escape-Abbruch; Chromium/Firefox 320/1440; isolierter Baum bei 320/1100 hell/dunkel | ja · 7.12.2026 für die angenommene Aktionshierarchie | `.local/evidence/category-handle-final-{chromium,firefox}.log`, `.local/evidence/category-gallery-filter-final.log`, bestehende Kategorie-Move-Nachweise | Seitentitel und doppelter Add-Eintrag bleiben außerhalb des angenommenen Umfangs |
| Sortieren und Position | ja | WoltLab-6.3-Sortier-Endpunkt | Pfad-/Positionsbeleg an betroffener Zeile; explizite Verschiebung mit Revisionsprüfung; redundante direkte Aktionen entfernen | ja | PHP 8.4.28/8.5.13/8.6.0, Chromium/Firefox 320/1100/1440 | ja · 7.12.2026 für die angenommene Aktionshierarchie | `.local/evidence/category-order-feedback-*`, `category-move-position-*`, `category-gallery-release-php*.log`, `category-handle-final-*` | gespeichertes WoltLab-Umsortieren mit nur einem Eintrag nicht beobachtbar |
| Sichtbarkeit und Rechte | ja | WoltLab-Berechtigungen | geerbte Rechte, Gastgrenzen | ja | 3 Laufzeiten, beide Browser | nein | `.local/evidence/category-scoped-receipt-*`, `category-move-filter-*` | Abnahme |
| Löschen und Wiederherstellen | ja | WoltLab-Löschprüfung | vorhandene Lösch- und Wiederherstellungsfälle | ja | 3 Laufzeiten | nein | `.local/evidence/category-scoped-receipt-*` | Abnahme |
| Galerie-Navigationspfad | ja | WoltLab-Navigation | Pfad nach Verschachteln und Rückkehr | ja | 3 Laufzeiten, beide Browser | nein | `.local/evidence/category-saved-context-*` | Abnahme |

Offene Referenzlücke: Die angemeldete WoltLab-6.3-QA-Instanz hat nur eine Artikelkategorie und eine leere Medienkategorienliste; ein gespeichertes Umsortieren oder Verschieben war daher nicht beobachtbar. Anlage-/Bearbeitungsformulare und Zeilenaktionen wurden geöffnet, aber nicht gespeichert. Quellcode beschreibt den Node-Tree, ist jedoch kein Laufzeitnachweis. CrozzTube-Kategorien wurden am 5. Dezember beobachtet.

### ACP-Dateiprüfung und Serverimport · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Dateiprüfung ausführen | ja | WoltLab-Systemüberprüfung live 7.12. (Umgebung, PHP/MySQL, Dateisystem, HTTPS; keine Medienvollständigkeit) | laufende und abgeschlossene Berichte, berichtsgebundene Auswahl | ja | PHP 8.4/8.5/8.6, Chromium 1200 hell, Firefox 320 dunkel ohne Skripte | nein | `.local/evidence/acp-file-audit-*`, `.local/evidence/reference-comparison-woltlab-2026-12-07.log` | Abnahme |
| Ergebnis und Rückweg | ja | keine Entsprechung geprüft | Fokus auf der Überschrift, Rückweg zur Zeile, Hinweis bei anderem Lauf | ja | 3 Laufzeiten, beide Browser | nein | `.local/evidence/acp-file-audit-return-*` | Abnahme |
| Einzelne Löschung | ja | keine Entsprechung geprüft | Beleg nach Löschung auf Seite zwei, fehlender Datensatz | ja | 3 Laufzeiten | nein | `.local/evidence/acp-file-audit-return-*` | Abnahme |
| Import-Vorschau | ja | WoltLab-Mehrfachupload (frühere Ansicht) | Scan, Auswahl, Grenze und Zähler | ja | PHP 8.4/8.5/8.6, Chromium 918, Firefox 360 ohne Skripte | nein | `.local/evidence/import-preview-limit-*` | Abnahme |
| Titel und Kategorie | ja | – | gemischte Auswahl, Titel erhalten, Feldhinweis | ja | 3 Laufzeiten, beide Browser | nein | `.local/evidence/import-title-*`, `import-classic-scope-*` | Abnahme |
| Absenden und Beleg | ja | – | Formularziele, Anker, Weiterleitung zum Beleg | ja | 3 Laufzeiten, Chromium 1200, Firefox 360 ohne Skripte | nein | `.local/evidence/import-response-*` | Abnahme |

Fehlende Entsprechungen: Für Dateiprüfung und Serverimport wurde kein direkter Live-Vergleich mit WoltLab oder CrozzTube durchgeführt; die Referenzen zeigen Medienlisten und Uploads, nicht die Reparaturansichten.

### ACP-Templates und Plugins · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Vorlagen finden und anzeigen | ja | WoltLab-Templates live 7.12. (Liste mit App, Name, letzter Änderung; Templategruppen-Auswahl; Gruppen mit Verzeichnis und Zählern) | Suche, Liste, Schreibschutz erkennen | ja | PHP 8.4/8.5/8.6, rw und ro getrennt; Live-Demo: Satz-Auswahl, Suche, Dateiliste | nein | `.local/evidence/templates-*`, `.local/evidence/reference-comparison-woltlab-2026-12-07.log` | Abnahme |
| Bearbeiten und prüfen | ja | WoltLab-Editor | Änderung vor dem Speichern prüfen | ja | 3 Laufzeiten, Chromium/Firefox, GTK-Rückfall | nein | `templates-rw8*`, `templates-ro8*`, `templates-browser.txt`, `templates-gtk.txt` | Abnahme |
| Plugin-Liste | ja | WoltLab-Plugin-Verwaltung | vorhandene Wartungswerkzeuge an einem Ort | ja | 3 Laufzeiten (Cache, Dateiprüfung, Suchindex, Schlagwörter); eigener Listentest: vier mitgelieferte Einträge, Titel aus der Dateikopfzeile, Dateiname als Rückfall, unsichere Namen und symbolische Links ignoriert, Seiten nur mit ACP-Sitzung | nein | `.local/evidence/acp-plugins-verification.log`, `acp-cache-*`, `acp-file-audit-*`, `acp-index-*` | Abnahme |
| Ausführung und Rückweg | ja | WoltLab-ACP | Beleg, Fokus, Rückweg je Werkzeug | ja | 3 Laufzeiten, Chromium/Firefox 320–1440 | nein | `acp-cache-browser*`, `acp-index-*` | Abnahme |
| Rechte und Fehler | ja | – | Admin-Recht, Fehlerhinweise | ja | 3 Laufzeiten | nein | `acp-cache-*`, `acp-file-audit-*` | Abnahme |

Fehlende Entsprechungen: WoltLab-Templateliste und -gruppen wurden am 7. Dezember 2026 live verglichen; die Anlage verlangt dort zuerst eine eigene Templategruppe. Eine Plugin-Verwaltung mit Installation und Deinstallation fehlt in beiden Systemen; 4cms bietet bisher nur die mitgelieferten Wartungswerkzeuge (I-60 offen).

### ACP-Mail und Statistik · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Empfänger und Vorschau | ja | WoltLab-Mailformular live 7.12. (Betreff, Nachricht, Platzhalter, HTML; keine Empfängerauswahl oder Vorschau) | erlaubte Konten, Filtergrenzen, Sonderzeichen erhalten | ja | PHP 8.4/8.5/8.6 mit lokalem Testpostfach; Chromium/Firefox 320/918/1440, 320 ohne Skripte | nein | `.local/evidence/acp-mail-*`, `.local/evidence/reference-comparison-woltlab-2026-12-07.log` | externe Zustellung, Abnahme |
| Versand und Fehler | ja | – | veraltete Empfänger, Wiederholschutz, BCC, Transportfehler | ja | 3 Laufzeiten, lokales Postfach | nein | `.local/evidence/acp-mail-*` | Abnahme |
| Kennzahlen im Bildeditor | ja | WoltLab-Medienansicht (früher) | Werte prüfen, vor dem Speichern bestätigen | ja | 3 Laufzeiten, beide Browser, 320 ohne Skripte | nein | `.local/evidence/acp-image-statistics-*` | Abnahme |
| Statistikänderung prüfen | ja | – | Vorschau der Änderung vor dem Speichern | ja | 3 Laufzeiten, Screenshots 320/1100 | nein | `.local/evidence/stats-{form,review}-*`, `stats-release*` | Abnahme |
| Rückwege, Rechte und Fehler | ja | – | Fokus, Rückweg zum Entwurf, Admin-Recht | ja | 3 Laufzeiten, beide Browser | nein | `acp-mail-*`, `stats-*` | Abnahme |

Fehlende Entsprechungen: Das WoltLab-Mailformular wurde live verglichen (Betreff, Nachricht, Platzhalter, HTML; keine Empfängerauswahl oder Vorschau), die Statistikansicht ebenfalls (Zeitraum, Einheit, Werte). Eine CrozzTube- oder WoltLab-Entsprechung für Empfängerauswahl und Vorschau fehlt; die externe Mailzustellung bleibt installationsabhängig.

### Galerie-Suche und Albumseite · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Schnellsuche in der Kopfzeile | ja | AnkerGames-Suche | Vorschläge, lokale Auswahl, native Suche | ja | PHP 8.4/8.5/8.6, Chromium 1200, Firefox 320 ohne Skripte | nein | `.local/evidence/header-image-search-*`, `album-result-keys-*` | Abnahme |
| Erweiterte Suche und Filter | ja | AnkerGames-Filterleiste, PortWatch-Sortierung | entfernbare Filter, Album-/Tag-Kriterien erhalten | ja | 3 Laufzeiten, beide Browser, ohne Skripte | nein | `.local/evidence/search-remove-filters-*`, `search-album-scope-*` | Abnahme |
| Tag-Verfeinerung | ja | WoltLab-Plugin-Store-Filter | Tag beibehalten/abwählen, Album bleibt | ja | 3 Laufzeiten, 1200 hell, 320 dunkel ohne Skripte | nein | `.local/evidence/search-tag-refinement-*` | Abnahme |
| Treffer, Leerzustand, Fokus | ja | – | Fokus auf Treffer, Korrektur ohne Verlust | ja | 3 Laufzeiten, beide Browser | nein | `.local/evidence/search-response-focus-*` | Abnahme |
| Seitennavigation und Größe | ja | AnkerGames-Pagination | Seitengröße, Rückweg aus dem Detail | ja | 3 Laufzeiten, Chromium 1200, Firefox 360 | nein | `.local/evidence/search-size-*`, `gallery-pagination-focus-*` | Abnahme |
| Albumseite und Unteralben | ja | WoltLab-Plugin-Store-Kategorien | Katalog, Unteralben, letzte Seite, Rückweg | ja | 3 Laufzeiten, 320/768/1440, ohne Skripte | nein | `.local/evidence/album-page-view-*`, `album-sections-*` | Abnahme |

Fehlende Entsprechungen: Die Referenzen zeigen öffentliche Kataloge; ein Vergleich der erweiterten Filtersemantik und der leeren Zustände mit WoltLab/CrozzTube-ACPs steht aus.

### E-Cards, Postkarten und Profilmedien · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Einstieg und Entwurf | ja | AnkerGames-Meldung (verwandt) | Einstieg aus Detail, Rangliste, Album am Entwurf merken | ja | PHP 8.4/8.5/8.6, Chromium/Firefox 320/918/1440 | nein | `.local/evidence/postcard-origin-*`, `postcard-ranking-*` | Abnahme |
| Vorschau und Korrektur | ja | – | Fehlerlinks, Entwurf, Fokus in Vorschau/Bearbeitung | ja | 3 Laufzeiten, beide Browser, ohne Skripte | nein | `.local/evidence/postcard-feedback-*` | Abnahme |
| Versand und Beleg | ja | – | Prüfcode, Schreibsperre, Wiederholung, Belegzuordnung | ja | 3 Laufzeiten, beide Browser | nein | `.local/evidence/postcard-receipts-*`, `postcard-feedback-*` | Abnahme |
| Empfängeransicht | ja | – | aktuelle Bildrechte, Ablauf, Empfängerlink | ja | 3 Laufzeiten | nein | `.local/evidence/postcard-receipts-*` | Abnahme |
| Rückwege | ja | – | zur Detailseite, Album, Rangliste, „Neue Bilder" | ja | 3 Laufzeiten, 320/918/1440 | nein | `.local/evidence/postcard-origin-*` | Abnahme |
| Profilmedien | ja | WoltLab-Profil (früher) | Medien je Konto, Filter, Rückweg aus Detail | ja | 3 Laufzeiten, Chromium/Firefox 320/918/1440, 320 ohne Skripte | nein | `.local/evidence/gallery-profile-media-*` | Abnahme |

Fehlende Entsprechungen: Für E-Cards existiert keine direkte Referenz; Profilmedien wurden nur gegen frühere WoltLab-Ansichten verglichen. Ein Live-Durchlauf mit Anmeldung bleibt offen.

### ACP-Übersicht und Dashboard · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Kennzahlen und Status | ja | WoltLab-Dashboard live 7.12. (Version, Datenbank, Webserver, PHP, Grenzen; keine Inhaltskennzahlen) | offene Freigaben, Trend-KPIs, Speicherstatus | ja | Dashboard-Fixture auf PHP 8.4/8.5/8.6; Chromium 1440/390/320 ohne Überlauf: Schnellzugriff, vier Trend-KPIs, drei Kacheln, 14-Tage-Diagramm mit Summen, segmentierter Speicher/Systemzustand, drei Ranglisten-Karten | nein | `.local/evidence/admin-dashboard-polish-2026-12-08.log`, `.local/evidence/reference-comparison-woltlab-2026-12-07.log` | Abnahme |
| Schnellaktionen | ja | CrozzTube-ACP | acht ruhige Pillen für Kategorie, Freigaben, Tags, Seiten, Boxen, Wartung, Einstellungen und Sicherung; eine ACP-Button-Geometrie | ja | 3 Laufzeiten, beide Browser | nein | `.local/evidence/admin-dashboard-polish-2026-12-08.log`, `acp-navigation-*` | Abnahme |
| Anwesenheit und Aktivität | ja | WoltLab-Online-Liste (früher) | kompakte Chips mit relativer Zeit und Rollen, keine IP oder rohe Sitzungsadresse; Medien-/Mitglieds-/Kommentarvorschauen und Freigabe-Badges | ja | Dashboard-Fixture auf 3 Laufzeiten; Chromium 1440/390/320, verborgene Adressen | nein | `.local/evidence/admin-dashboard-polish-2026-12-08.log` | Abnahme |
| Navigation und Shell | ja | WoltLab-ACP | Desktop-Navigation, kompaktes Menü, Scrollposition | ja | 3 Laufzeiten, Chromium/Firefox 320×395 und breit | nein | `.local/evidence/acp-navigation-*`, `acp-drawer-position-*` | Abnahme |
| System/Hell/Dunkel und Tastatur | ja | – | Umschalter, Fokus, Rückkehr | ja | 3 Laufzeiten, beide Browser | nein | `acp-structure-*`, `acp-navigation-*` | Abnahme |
| Statusmeldungen | ja | – | Hinweise an Dashboard-Einträgen | ja | 3 Laufzeiten | nein | `acp-drawer-position-*` | Abnahme |

Fehlende Entsprechungen: Das WoltLab-Dashboard liegt nur als Referenzscreenshot vor; ein angemeldeter Live-Vergleich und die CrozzTube-Dashboard-Ansicht fehlen.

### Setup und Installation · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Einstieg und Sperre | ja | WoltLab-Installer über Quellbelege (Sprache, Lizenz, Systemanforderungen, Datenbank, Benutzerkonto, Paketinstallation); Live-Installation nicht durchgeführt | Freigabeschlüssel, gesperrter Zustand | ja | PHP 8.4/8.5/8.6, Chromium/Firefox (eigene Einrichtung lokal) | nein | `.local/evidence/acp-setup-*`, `.local/evidence/reference-comparison-woltlab-installer-source.log` | Live-Installation als offene Referenzprüfung (setzt separate Instanz voraus), Abnahme |
| Prüfungen | ja | – | Anforderungen, Datenbank, Schreibrechte, Uploadgrenzen | ja | 3 Laufzeiten, Installer- und Preflight-Läufe | nein | `acp-setup-installer-*`, `preflight-*` | Abnahme |
| Formular und Fehler | ja | – | Feldfehler, erhaltene Eingaben, Fokus | ja | 3 Laufzeiten, Chromium/Firefox 320 dunkel | nein | `acp-setup-form-mobile-dark.png`, `acp-setup-http-*` | Abnahme |
| Abschluss und Beleg | ja | – | Zusammenfassung, Fokus, Rückweg | ja | 3 Laufzeiten, beide Browser | nein | `acp-setup-review-desktop.png`, `acp-setup-browser.txt` | Abnahme |
| Schreibgeschützt und Wiederholung | ja | – | Read-only-Installation, erneuter Aufruf | ja | 3 Laufzeiten | nein | `acp-setup-http-php85-readonly.txt`, `acp-setup-installer-php85-readonly.txt` | Abnahme |

Fehlende Entsprechungen: Die eigene Einrichtung ist lokal auf PHP 8.4.28, 8.5.13 und 8.6.0 einschließlich schreibgeschütztem Lauf und Wiederholung geprüft. Der WoltLab-Installer liegt als Quellbeleg vor (Schritte und Felder, `.local/evidence/reference-comparison-woltlab-installer-source.log`); eine Live-Installation würde eine separate Instanz erfordern, die bestehende QA-Instanz bleibt unangetastet. Sie bleibt als offene Referenzprüfung notiert.

### Anmeldung, Registrierung und Kontowiederherstellung · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Anmeldung im Galeriekontext | ja | AnkerGames-Anmeldung | Rücksprung zur Karte/Suche, Hinweis bei abgelaufenen Ergebnissen | ja | PHP 8.4/8.5/8.6, Chromium 1200, Firefox 320 ohne Skripte | nein | `.local/evidence/media-sign-in-*`, `gallery-login-origin-*` | Abnahme |
| Registrierung | ja | AnkerGames ohne eigenes Registrierungsformular (nur Chat-Registrierung bei Fluxer) | Formular, Bedingungen, Fehler | ja | 3 Laufzeiten, Chromium/Firefox 320–1440 | nein | `public-gallery-account-php8*`, `.local/evidence/gallery-account-*`, `.local/evidence/reference-comparison-2026-12-07.log` | Abnahme |
| Passwort vergessen | ja | – | Rücksetzlink, Ablauf, Wiederholsperre | ja | 3 Laufzeiten, isolierte Mail- und HTTP-Prüfung | nein | `.local/evidence/account-recovery-*` | Abnahme |
| Kontowiederherstellung | ja | – | 30-Minuten-Link, Bindung an Hash und Adresse, einmalige Einlösung | ja | 3 Laufzeiten, lokale Testumgebung | nein | `account-recovery-http.txt` | produktive Zustellung |
| Fehlerzustände | ja | – | falsche Zugangsdaten, erhaltene Eingaben, Fokus | ja | PHP 8.5.13: Installer-Fixture mit falschen Zugangsdaten (exakte Meldung, Benutzername erhalten, kein Passwort-Echo); Chromium/Firefox 320/1440: Meldung, erhaltene Eingabe, Feldbeschriftung, kein Überlauf | nein | `.local/evidence/acp-accounts-installer-php85*.txt`, `.local/evidence/login-error-browser-verification.log`, `dev/tests/login-error.cjs`, `error-login-*.png` | Abnahme |

Fehlende Entsprechungen: AnkerGames bietet kein eigenes Registrierungsformular; die dort verlinkte Registrierung gehört zum externen Chat (Fluxer) und zeigt keine Kontodetails der Galerie. WoltLab- und CrozzTube-Anmeldeabläufe wurden nicht live verglichen.

### Ranglisten und Top-Bilder · vollständige Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Kennzahlen und Einstieg | ja | PortWatch-Liste | Hits, Bewertungen, Kommentare, Downloads | ja | PHP 8.4/8.5/8.6, Chromium/Firefox 320–1440 | nein | `.local/evidence/rankings-*` | Abnahme |
| Albenpfade und Auswahl | ja | PortWatch-Status am Eintrag | unterscheidbare Pfade, gewählter Bereich, Reset | ja | 3 Laufzeiten, beide Browser, ohne Skripte | nein | `.local/evidence/ranking-album-scope-*` | Abnahme |
| Karten und Aktionen | ja | AnkerGames-Karten | Raster/Liste, Leuchtkasten je Karte | ja | 3 Laufzeiten, 320/918/1440 | nein | `.local/evidence/ranking-actions-*` | Abnahme |
| Rückwege und Fokus | ja | – | Fokus auf der Karte, Rückweg aus Detail | ja | 3 Laufzeiten, beide Browser | nein | `ranking-album-scope-*`, `rankings-*` | Abnahme |

Fehlende Entsprechungen: Ein direkter Vergleich der Ranglistenlogik mit WoltLab/CrozzTube fehlt; PortWatch diente als Muster für Status am Eintrag.

### Kontaktformular und Mitglieder-Mail · Funktionszeile

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Einstieg und Rechte | ja | – | Kontakt nur für angemeldete Mitglieder; Gast erhält die Anmeldung | ja | Gast: kein Formular, Hinweis auf fehlende Anmeldung; gesperrtes Konto (`user_level=1`) wird abgewiesen und erreicht das Formular nicht; Mitglied und Administrator senden; eingespeiste Kopfzeilen im Betreff werden abgewiesen (Harness) | nein | `.local/evidence/contact-php8*-run4.log` | Abnahme |
| Empfängerprüfung | ja | – | `user_showemail`/`user_allowemails` und globale Einstellung prüfen | ja | gesperrter Empfänger: exakte Meldung „No user found!“, keine zusätzliche Mail (Harness) | nein | `.local/evidence/contact-php8*.log` | Abnahme |
| Formular und Fehler | ja | – | Felder, erhaltene Eingaben, Fokus | ja | Harness: leere Felder ergeben die exakte Meldung ohne Mail; Browser: Beschriftungen und Formularüberschrift verknüpft, Tabulator vom Betreff zur Nachricht, native Prüfung blockt leere Nachricht, serverseitige Meldung mit erhaltenem Entwurf, kein Überlauf bei 390/1440 px in Hell und Dunkel (Chromium/Firefox) | nein | `.local/evidence/contact-php8*-run4.log`, `.local/evidence/contact-form-browser.log` | Abnahme |
| Versand und Beleg | ja | – | lokale Testzustellung, Rückmeldung | ja | Harness: Erfolgsmeldung, genau eine aufgefangene Mail mit Empfänger und Inhalt; Live-Demo: Transportfehler „Es ist ein Fehler aufgetreten“ (kein Mailtransport) | nein | `.local/evidence/contact-php8*-run3.log` | Abnahme |
| Rückwege | ja | – | zurück zum Profil | ja | nach dem Versand erscheint das Empfängerprofil mit der Erfolgsmeldung (Harness); im Browser ist der Rückweg zum Profil als Link vorhanden | nein | `.local/evidence/contact-php8*-run4.log`, `.local/evidence/contact-form-browser.log` | Abnahme |

Fehlende Entsprechungen: Die Rechte-Matrix ist für Gast, gesperrtes Konto, Mitglied und Administrator belegt; eine gesonderte Gruppenprüfung entfällt, weil die Kontaktfreigabe in 4images an der Benutzerstufe hängt. Erfolg, leere Felder, Kopfzeilen-Einspeisung, unbekannter und gesperrter Empfänger, Rückweg und Testzustellung besitzen Harness-Nachweise auf PHP 8.4.28, 8.5.13 und 8.6.0; Beschriftungen, Tabulatorreihenfolge, native Prüfung und Layout sind in Chromium und Firefox bei 390/1440 px in Hell und Dunkel belegt. Offen bleibt nur die gemeinsame Abnahme.

### Startseite im ACP konfigurieren · I-59

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Einstieg „Optik“ | ja | WoltLab-Optionen, CrozzTube-Website-Konfiguration | „Optik“ enthält nur noch den Startseiten-Slider; Abschnittsreihenfolge wandert in die Boxenverwaltung | ja | Demo: Einstellungen → Optik, Deutsch/Englisch/Spanisch | nein | `.local/evidence/home-sections-verification.log` | Abnahme |
| Paginierung | ja | WoltLab-Seitennavigation | `paging_range` aus der eigenen Sektion „Seitennavigation“ in „Optik“ verschoben; alte Links leiten dorthin um | ja | Demo: Feld in Optik, `section=navigation` leitet auf `appearance#settings-paging_range` | nein | `.local/evidence/settings-navigation.log` | Abnahme |
| Abschnittsreihenfolge | ja | WoltLab-Boxen | nicht mehr über Einstellungen, sondern über Position/Reihenfolge der Boxen (I-33) | ja | Demo: Top-Bilder, neue Bilder und Kategorien sind Boxen in Standardreihenfolge | nein | `.local/evidence/home-box-manager.log` | Abnahme |
| Sofortige Wirkung | ja | – | Einstellungen und Boxänderungen räumen den Seitencache | ja | Chromium/Firefox: Änderung sichtbar ohne Neuladen des Caches | nein | `.local/evidence/settings-navigation.log`, `.local/evidence/home-box-manager.log` | Abnahme |

Fehlende Entsprechungen: Die Startseitenreihenfolge liegt jetzt vollständig bei den Boxen; I-59 beschränkt sich auf Slider und Paginierung. Weitere Optionen (z. B. Seitengröße) bleiben eigene Bereiche.

### Startseiten-Boxen · I-33

| Schritt | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Verwaltung | ja | WoltLab-Boxenliste (`gridView`: ID, Name, Typ, Position, Schalter in der Zeile, Aktionsmenü), CrozzTube-Website-Konfiguration | eigene ACP-Seite „Boxen“; direkter Aktivierungsschalter in der Zeile, kompaktes Panel/Table, Icon-Aktionen und gemeinsame Snackbar | ja | Demo: Liste, Anlegen, Bearbeiten, Umschalten, Löschen; Chromium/Firefox 320/1440; Harness 3 Laufzeiten | nein | `.local/evidence/home-box-manager.log`, `.local/evidence/acp-pattern-homeboxes-320.png`, `dev/installer_smoke.py --box-only` | Abnahme |
| Gemeinsames Listenmuster | ja | WoltLab-Boxenliste und „Anzeigen aktualisieren“, CrozzTube-Inhaltslisten | ein Seiteneinstieg, Panel-Kopf mit Anzahl und Hauptaktion, gemeinsame Datentabelle, Statusschalter, Icon-Aktionen, Leerzustand; unter 760 Pixeln beschriftete Karten | ja | Chromium/Firefox: Boxen, Wartung und Tags bei 320/768/1440 ohne waagerechten Überlauf; Harness auf PHP 8.4/8.5/8.6 | nein | `.local/evidence/acp-pattern-stage1.log`, `.local/evidence/acp-pattern-*.png` | Abnahme |
| Standardboxen | ja | WoltLab-Systemboxen (Slider, Benutzer, Kategorien, Listen) | Slider, Top-Bilder, Zufallsbild, neue Bilder, Kategorien und Konto als vorkonfigurierte Typen; Fußzeilenlinks bleiben Menüs | ja | Demo: „Standardboxen anlegen“ ergänzt sechs Boxen; frische Installationen aktivieren Top-Bilder, neue Bilder und Kategorien, Slider, Zufall und Konto bleiben deaktiviert | nein | `.local/evidence/home-box-manager.log` | Abnahme |
| Position und Reihenfolge | ja | WoltLab-Position/Reihenfolge | Position 1–5 und Reihenfolge innerhalb der Position; mehrere Boxen | ja | Demo: zwei Boxen vor dem Latest-Bereich, einzelne Box auf Position 4 | nein | `.local/evidence/home-box-manager.log` | Abnahme |
| Sichtbare Bilder und Rechte | ja | WoltLab-Box mit Kategorie-Filter | nur aktive Bilder, Kategorie-/Bildrechte, Autorenname, WebP-Karten | ja | Demo und Harness: sichtbare Bilder, inaktive und gesperrte Kategorie ausgeschlossen | nein | `.local/evidence/home-box-manager.log` | Abnahme |
| Leer und deaktiviert | ja | WoltLab `isDisabled` und `hasContent()` | deaktivierte und leere Boxen entfallen mit Sprungziel und Trenner | ja | Demo und Harness: deaktivierte und leere Box ohne Abschnitt/Sprungziel | nein | `.local/evidence/home-box-manager.log` | Abnahme |
| Herkunft und Rückweg | ja | WoltLab-Box-Detail | Detail aus einer Box führt zu ihrem Sprungziel zurück | ja | Demo: „Zurück zur ausgewählten Box“ bei `from_home=box-<id>` | nein | `.local/evidence/home-box-manager.log` | Abnahme |
| Einstellungen verlassen | ja | – | kein blockierender Browserdialog; sichtbarer Hinweis bleibt | ja | Chromium/Firefox: nach Änderung Wechsel ohne Dialog, Hinweis sichtbar | nein | `.local/evidence/settings-navigation.log` | Abnahme |

Fehlende Entsprechungen: WoltLab trennt Box, Inhalt, Seitentabelle und Seitenreihenfolge und erlaubt beliebige Controller sowie Bedingungen; 4cms nutzt eine Tabelle mit festen Controllern. Seitentargeting für öffentliche Inhaltsrouten ist ausgewählt; konkrete Slots, Routenzuordnung und Controller-/Bedingungsregeln bleiben offen.

### Weitere Aktionen · Einzelaktionsmatrix

Ergänzende Aktionen, die noch keine eigene Funktionszeile haben. Statusstufen wie oben; „abgenommen" bleibt überall offen.

| Aktion | erfasst | verglichen | entschieden | umgesetzt | getestet | abgenommen | Revision und Belege | offen |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| ACP-Tag-Verwaltung | ja | WoltLab-Tagliste und -Editor live 7.12. (Spalte „Synonym für“, Name + kommagetrennte Synonyme), CrozzTube-Tagfeld | Liste, Suche, Nutzung, Umbenennen, Synonyme | ja | 3 Laufzeiten, Chromium/Firefox 320/1180; Live-Demo: Suche exakt/teilweise, Nutzungsfilter, Sortierung nach Bildzahl, Methoden- und CSRF-Schutz, 404 für fehlende Tags, 422 bei leerem Namen | Live-Abnahme der Synonyme ja | `.local/evidence/tag-synonyms-live-acceptance-run2.log`, `acp-tags-live-verification.log`, `tags-acp-workspace-*`, `tag-synonyms-live-acceptance-run1.log` | Abnahme der übrigen Aktionen |
| Gastprüfung (CAPTCHA) | ja | – | Textfrage erst beim Absenden | ja | 3 Laufzeiten, beide Browser | nein | `guest-comment-check-verification.log` | Wirksamkeit gegen Spam |
| Einzel- und ZIP-Download | ja | AnkerGames-Download | Rechte, Zähler, Fehlerrückweg | ja | 3 Laufzeiten, beide Browser | nein | `download-origin-*` | Abnahme |
| Suchindex-Wartung | ja | I-12 | Umfang, Rollback, Sperre, Rückmeldung | ja | 3 Laufzeiten, beide Browser; Menüeintrag „Wartung“ in drei Sprachen vorhanden, Seite über den regulären Einstieg erreichbar | nein | `acp-index-*`, `.local/evidence/maintenance-nav-verification.log`, `dev/tests/acp-plugins.py` | Abnahme |
| Schlagwort-Migration | ja | – | Migration, Prüfung, Rückweg | ja | 3 Laufzeiten, Chromium/Firefox 320/918/1440 | nein | `acp-keywords-*` | Abnahme |
| Abmelden | ja | – | Bestätigung, Sitzung beenden, Rückweg | ja | PHP 8.4/8.5/8.6; Chromium/Firefox 320/1440; alter Cookie-Stand abgewiesen | nein | `session-php8*.log`, `session-verification.log`, `dev/tests/session.cjs` | Abnahme |

Fehlende Entsprechungen: Die Live-Vergleiche der ACP-Aktionen mit WoltLab und CrozzTube fehlen; die Matrix stützt sich auf frühere Beobachtungen und Quellcode.

Damit sind alle erfassten Aktionen mindestens einer Stufe zugeordnet. Die verbleibenden Abnahmen brauchen den Eigentümer.


### Live-Referenz CrozzTube-ACP · 7. Dezember 2026

Angemeldet geprüft: **Content** (Filter Type/Category/Visibility/Status, „More Filters", Reset, Massenaktionen, Export/Mass Import, leerer Zustand „No records found"), **Reports** (Tabs Content/Users/Live/Copyright/Appeals, Filter Report Type/Priority/Status/Moderator, Reset, Auflösungsquote, Review-Queue) und **Website Configuration** (gruppierte Abschnitte Branding und Login & Registration mit Vorschau/Bearbeiten, Feldsuche nicht gesehen). Übertragen auf 4cms: Filterleiste mit Rücksetzen vor den Einträgen, Aktionen am jeweiligen Eintrag, gruppierte Einstellungen mit Vorschau. WoltLab bleibt offen: der Stack `wsc-shr1nkr-qa` ist gestoppt (Exited), Port 80/443 nicht veröffentlicht; Start braucht die Freigabe des Eigentümers.

### Live-Referenz WoltLab-ACP · 7. Dezember 2026

Über das WSC-Lokal-Dashboard („ACP öffnen", Einmal-Übergabe) angemeldet geprüft, nur lesend:

- **Medien** (`?media-list/`): Überschrift „Medien", Aktion „Hochladen", „Filter", Leerzustand „Es wurden keine Einträge gefunden." – Liste mit Filterleiste vor den Einträgen wie in 4cms.
- **Tags** (`?tag-list/`): „Tag hinzufügen“, Filter; Spalten ID, Name, **Synonym für**, Sprache, Verwendungen; Zeilen „test“ und „xx test“. Der Editor (`?tag-edit/1-test/`) bietet **Name** und **Synonyme** als kommagetrennte Liste mit dem Hinweis, dass mehrere Tags durch Komma zu trennen sind; „xx“ ist dort als Synonym von „test“ hinterlegt. Bestätigt das 4cms-Modell (Haupttag + Synonyme, Nutzungszahl); 4cms ergänzt die Vorschau und Bestätigung vor einer Zusammenführung.
- **Benutzer** (`?user-list/`): „Schnellsuche", „Benutzer hinzufügen", „Spalten", „Filter"; Spalten ID, Avatar, Benutzername, E-Mail, Registrierung, Letzte Aktivität. 4cms behält Suche/Filter und Zeilenaktionen.
- **Konfiguration** (`?option/8/`): Tabs Seite/Wartungsmodus/System/E-Mails/Zahlungsoptionen, Felder mit „einsprachig" und Ja/Nein-Auswahl. Eine Feldsuche war im Kopf nicht sichtbar; 4cms ergänzt sie über alle 62 Einstellungen.
- **Templates** (`?template-list/`, `?template-group-list/`): „Template hinzufügen“, Filter, Auswahl „Templategruppe: Standardtemplates“; Spalten ID, App, Name, letzte Änderung. Die Gruppenliste zeigt ID, Name, Verzeichnis, Template- und Stilzahl. „Template hinzufügen“ verlangt zuerst eine eigene Templategruppe; 4cms bearbeitet stattdessen die Dateien des aktiven Satzes mit Suche und Schreibschutz.
- **Installer** (Quellbelege aus dem Suite-Archiv, SHA-256 `6368e40d…`): Schritte Sprache, Lizenz, Systemanforderungen, Datenbank (Host, Benutzer, Passwort, Name; Konflikttabellen), Administratorkonto (Name, Passwort + Bestätigung, E-Mail + Bestätigung) und Paketinstallation. Keine Live-Installation; die 4cms-Einrichtung ist lokal auf drei Laufzeiten geprüft.
- **Dashboard** (`?index/`): Version, Datenbankname, Webserver, MySQL- und PHP-Version sowie Grenzen für Speicher, POST und Upload; dazu die Herstellerangaben. Inhaltskennzahlen, Speicherbelegung oder eine Online-Liste fehlen.
- **Kommentarmoderation:** In dieser QA-Instanz gibt es keinen Eintrag dafür; das Menü nennt nur „Hinweise“ und „Fehlgeschlagene Anmeldungen“. CrozzTube Reports deckt die Moderation ab.
- **Systemüberprüfung** (`?system-check/`): Tests für Webserver, PHP, MySQL, Dateisystem und HTTPS mit Ergebnis „Test bestanden“. Prüft die Umgebung, nicht die Vollständigkeit der Mediendateien.
- **E-Mail an alle Benutzer** (`?user-mail/&action=all`): Betreff, Nachricht, Platzhalter `{$username}`/`{$email}` und „E-Mail als HTML versenden“; keine Empfängerauswahl, keine Vorschau.
- **Statistiken** (`?stat/`): Zeitraum und Einheit (Tag, Woche, Monat, Jahr), Werte/Veränderung/Gesamtzahl, Abschnitte Allgemeine Daten, Benutzer, Dateianhänge; „Als Tabelle anzeigen“ und Aktualisieren.
- **Kategorien** (`?article-category-list/`, `?media-category-list/`): Liste mit „Kategorie hinzufügen“ und Filter; die Artikelliste enthält „Default Category“, die Medienliste ist leer („Es wurden keine Einträge gefunden.“). Das Anlageformular bietet Titel, Beschreibung, „HTML in der Beschreibung verwenden“, „Kategorie deaktivieren“, Sortierung, Reihenfolge auf-/absteigend, „Übergeordnete Kategorie“ und Position. Die Zeilenaktionen öffnen Editor, Unterkategorie und Löschen. Die 4cms-Kategorienliste ergänzt Pfad-/ID-Filter, Filtervoreinstellungen (ohne direkte Bilder, mit inaktiven Bildern, Freigabe, eingeschränkte Sichtbarkeit), „Alles aufklappen/Zuklappen“ und die Vorschau „Current parent → Destination parent“ mit Zielpfad und Sichtbarkeit am Ziel; WoltLab zeigt keine Zielvorschau vor dem Speichern. Ein Galerie-Modul fehlt in dieser QA-Instanz, die Core-Kategorien decken den Ablauf aber ab.

Zugang über die vorgesehene Dashboard-Aktion; keine Zugangsdaten gelesen oder protokolliert.

### Öffentliche Galerie

- **Navigation und Entdecken.** Kopf- und Fußbereich, Suchdialog mit Kategoriepfaden und aufklappbarer Suche ohne Skript, Albumbaum, Kontofunktionen und Darstellungswahl durch die gesamte Galerie verfolgen. Auf `index.php` ohne sichtbare Medien beginnen, dann mit einem Eintrag und einer gemischten Sammlung prüfen. Hervorgehobene Inhalte, beliebte und neue Medien, Kategorievorschauen, Anzeigeoptionen und Online-Liste einbeziehen. Die Zielseiten aller Links prüfen. Quellen sind die Vorlagen für Kopfbereich und Startseite, das Galerieskript und `includes/page_header.php`.
- **Alben, Suche und Ranglisten.** In `categories.php` mindestens drei Ebenen durchlaufen und über den Navigationspfad zurückkehren. Eine Oberkategorie mit ausschließlich untergeordneten Alben, eine leere Unterkategorie und ein gesperrtes Nachbaralbum einbeziehen. In `search.php` Schnellsuche, erweiterte Suche, geänderte Kriterien, fehlende Treffer und Seitenwechsel prüfen. In `top.php` zwischen Aufrufen, Bewertung, Stimmen und Downloads wechseln. Filter, Seitengröße und Position beim Ansichtswechsel erhalten.
- **Mediendetails und Sammlungen.** In `details.php` Medien, Beschreibung, EXIF/IPTC, benachbarte Einträge, Kommentare, Bewertung und erlaubte Aktionen prüfen. Gespeicherten Einträgen zu `lightbox.php` folgen, einzelne entfernen und die leere Sammlung prüfen. Einzel- und ZIP-Downloads in `download.php` testen. Gemeinsame Aktionen liegen auch in `includes/page_header.php`. Bild- und Kommentarfeeds in `rss.php` sowie Prüfzeichen in `captcha.php` im jeweiligen Ausgabeformat kontrollieren.
- **Konten und Beiträge.** Anmeldung, Rücksprung, Abmeldung, Registrierung und Aktivierung über `login.php`, `logout.php` und `register.php` verfolgen. Bei `member.php` öffentliches Profil und Kontakt, eigenes Profil, Passwortwiederherstellung, Upload, Beitragsbearbeitung, Löschbestätigungen und Ergebnisse einzeln prüfen. Moderation, Eingabefehler und Abbruch einbeziehen. In `postcards.php` Entwurf, Vorschau, Korrektur, Versand, Bestätigung, Empfang und Ablauf prüfen. Zugehörige Mailvorlagen separat kontrollieren.

### Administration

- **Einstieg und gemeinsame Bedienung.** Abgemeldet auf `admin/index.php` beginnen. Anmeldung, Direktlinks, Kontoaktionen, aktive Position, kompakte Navigation und Rückkehr zur Galerie prüfen. Gemeinsame Quellen unter `admin/` sind `admin_global.php`, `admin_functions.php`, `fourcms-admin-shell.php`, das ACP-Stylesheet und das Skript. In `home.php` leere und gefüllte Übersichten, Ranglisten, Links und offene Aufgaben vergleichen.
- **Alben und Medien.** Hierarchie, Reihenfolge, Rechte und Löschfolgen in `categories.php` prüfen. In `images.php` von der Liste über Suche und Auswahl bis zum Anlegen, Bearbeiten und Entfernen gehen. Importvorschau und klassischen Import in `checkimages.php` vergleichen. Fortschritt, Duplikate, Teilfehler, Ergebnisse, Vorschaubilder und Größenänderungen prüfen. Das Fortschrittsfenster hat mit `progress.php` ein eigenes Dokument.
- **Moderation und Personen.** In `validateimages.php` ausstehende Medien, Korrekturen, Freigabe, Ablehnung und gemischte Stapelergebnisse prüfen. In `comments.php` filtern, bearbeiten und entfernen. In `users.php` und `usergroups.php` Aktivierung, Bearbeitung, Mitgliedschaften, Rechte und Eigentumsübertragung beim Löschen prüfen. Empfängerauswahl und Versandmeldung in `email.php` einbeziehen. Bedingt eingeblendete Menüpunkte mit der jeweiligen Kontoanbindung prüfen.
- **Konfiguration.** Alle sieben Bereiche und 62 deklarierten Felder unten einbeziehen. Auffindbarkeit, Abhängigkeiten, Validierung, erhaltene Eingaben und Rückkehr nach dem Speichern prüfen. Vorlagenübersicht, Quellansicht, Bearbeitung und Vorschau in `templates.php` vergleichen. Schreibschutz und gleichzeitige Änderungen einbeziehen.
- **Betrieb.** Umfang, Vorschau und Bestätigung der Statistikänderung, Backup-Auswahl, Download und Wiederherstellung, PHP-Informationen, Cache-Leerung, Dateiprüfung, Schlagwortmigration und Suchindexaufbau prüfen. Schreibvorgänge in isolierten Testbeständen und E-Mails mit lokalem Testempfänger prüfen. Lange Verarbeitung, leere Ergebnisse und Unterbrechungen einbeziehen.

### Einrichtung und gemeinsame Zustände

Der Verwaltungsrahmen, der Archivassistent und der Installer folgen der Systemdarstellung, solange das Skript keine gespeicherte Auswahl anwendet oder nicht verfügbar ist. Mit JavaScript stehen System, Hell und Dunkel zur Auswahl. Die CSS-Prüfung deckt Bildliste, Einstellungsfelder und beide Einstiege in die Einrichtung ab.

Beide Archivwege, Quellenwahl, Größenwarnungen, Konflikte und Vergleichsergebnis in `dev/browser/index.php` und `dev/browser-view.php` prüfen. In `install.php` Freischaltung, Voraussetzungen, Medienprüfung, Datenbank- und Administratorformular, Vorschau, Korrektur, Konfigurationsübergabe und Abschluss durchlaufen. Die vier ursprünglichen `update_*`-Skripte bleiben zur Herkunftsdokumentation in der Liste. Sie liegen außerhalb des unterstützten Installationswegs.

Für jede interaktive Ansicht Route, Testbestand, Rolle, Sprache, Fenstergröße, Darstellung, Build, Erwartung und Ergebnis festhalten. Je nach Funktion Gast, Mitglied und Administrator einbeziehen. Deutsch, Englisch und vorhandene spanische Varianten, Tastaturfokus und Rückkehr, Zoom, reduzierte Bewegung, Touch, Bedienung ohne JavaScript, System/Hell/Dunkel sowie schmale bis breite Ansichten prüfen. Leere, einzelne und zahlreiche Einträge, lange Texte, fehlende Vorschau, verweigerten Zugriff, Fehler und Erfolg abdecken. Vertrauliche Host- und Kontodaten aus Bildschirmaufnahmen heraushalten. Vorhandene Prüfungen umfassen `dev/installer_smoke.py`, `dev/tests/browser_integration.py`, Galerienavigation und Darstellung, Kategorielayout, Einstellungssuche und Vorlagenvergleich. Vor Abschluss die tatsächlich geprüften Zustände festhalten.

## Offene Punkte

1. Die moderne Galerie zielt auf `default_960px`. Die beiden anderen Familien behalten die meisten ursprünglichen Ansichten. Eine Vorlage kann für einen alternativen Zweig erhalten bleiben, während der moderne Weg einen Ersatz nutzt. Vor Änderung oder Entfernung den aktiven Zweig prüfen.
2. In default_960px verwenden sieben Medienvorlagen die Browserwiedergabe und sieben Medienvorlagen die Dateikarte. Die drei Bildvorlagen bleiben unverändert, ebenso alle 17 je weiterer Familie. Darstellung und Ersatzansicht für Bilder, Hoch- und Querformatvideos, Audio, Dokumente, Archive und ungeeignete Formate einzeln prüfen. Eine aufgeführte Endung sagt nichts über Decoder, Uploadregeln oder eine funktionierende Vorschau aus.
3. Die Wartungsfunktionen behalten ihre ursprünglichen Einstiegsadressen, einschließlich der kompakten Zwischenansicht für Medienaktionen. Die noch offenen Zustände bei Unterbrechungen, Teilfehlern und Wiederaufnahme direkt prüfen. Dazu gehört der klassische erweiterte Import.
4. Hervorgehobene Galerieinhalte, ACP-Rahmen und Installer haben unterschiedliche Aufgaben. Gemeinsame Typografie, Abstände, Fokus und Aktionen durchgängig prüfen und die Navigation an der jeweiligen Aufgabe ausrichten. Dynamische Erweiterungen, fremde Vorlagen und installationsabhängige Rechte erfordern einen eigenen Durchlauf in der tatsächlichen Installation.

## Quellliste erzeugen und lesen

Im Checkout einen sauberen, nach [Integrationsanleitung](INTEGRATION.de.md) vorbereiteten Baum verwenden.

```sh
python3 -B dev/tests/surface_inventory.py /pfad/zu/4images1.11.zip --site .local/site
```

Die Prüfung verifiziert den Archivhash, gleicht relevante integrierte Dateien mit Archiv und Patch-Prüfsummen ab und vergleicht den erzeugten Block mit beiden Dokumenten. Mit `--print` gibt sie den Vorschlag zur Prüfung aus und lässt Dateien unverändert. Bei Änderungen die betroffenen Abläufe prüfen, beide Beschreibungen aktualisieren und beide Blöcke ersetzen. Die Prüfung lädt keine Galeriekonfiguration, kontaktiert keine Datenbank und führt kein PHP der Website aus.

- `+` bedeutet hinzugefügt, `~` geändert, `=` identisch zum Archiv. Pfade beziehen sich auf die integrierte Website mit Ausnahme des separaten Archivassistenten. Dort stehen Antwortzustände. Sonst sind es direkt benannte Aktionen. Ein Strich bedeutet, dass keine benannte Aktion erkannt wurde.
- `↳` kennzeichnet weitere Quellen sowie gemeinsame oder historische Aktionszweige. `◇` nennt direkt angegebene Vorlagenverweise in den ausgewählten Quellen. Die Einstellungsliste enthält den deklarierten Eingabetyp. Die weiteren Gruppen umfassen PHP-Hilfsdateien, Vorlagen, Feeds, E-Mails, CSS und JS. Zusammengefasste Verzeichnisse haben dieselben Dateinamen und Änderungsklassen. Inhalte können sich je nach Sprache oder Darstellung unterscheiden.
- Die Erfassung nutzt bekannte Vergleiche, Listen, Aktionszuordnungen und Menülinks. Dynamische Weiterleitungen, vorzeitige Rückgaben, Rechte, bedingte Vorlagen, Abfrageoptionen und reine JavaScript-Zustände brauchen eine Quell- und Browserprüfung. Verweise können inaktive Zweige enthalten. Die statische Prüfung belegt weder Erreichbarkeit noch Barrierefreiheit oder gestalterische Abnahme.

<!-- surface-inventory -->
```text
+ dev/browser/index.php  access choose configure confirm download failed form invalid occupied preview ready requirements size

~ admin/backup.php  deletebackup downloadbackup makebackup modifybackups restorebackup reviewdelete
    reviewrestore showbackup
    ↳ admin/fourcms-admin-backup.php, admin/fourcms-admin-backup-view.php
~ admin/categories.php  addcat deletecat editcat modifycats ordercat removecat savecat updatecat
    ↳ admin/fourcms-admin-categories.php
~ admin/checkimages.php  checkimages importfiles savenewimages
~ admin/comments.php  deletecomment editcomment findcomments modifycomments removecomment
    updatecomment
    ↳ admin/fourcms-admin-comments.php
~ admin/email.php  editdraft emailusers previewemail sendemails
    ↳ admin/fourcms-admin-mail.php, admin/fourcms-admin-mail-view.php
~ admin/home.php  home
~ admin/images.php  addimages deleteimage editimage findimages modifyimages removeimage saveimages
    tags tagsuggestions updateimage
~ admin/index.php  login
    ↳ admin/admin_global.php
~ admin/phpinfo.php  –
~ admin/plugins/clear_cache.php  clearcache
    ↳ admin/fourcms-admin-cache.php
~ admin/plugins/files_check.php  checkimages deleteimage final intro removeimage
    ↳ admin/fourcms-admin-file-audit.php, admin/fourcms-admin-file-audit-view.php
~ admin/plugins/migrate_keywords.php  migratekeywords
    ↳ admin/fourcms-admin-keyword-migration.php, admin/fourcms-admin-keyword-migration-view.php
~ admin/plugins/rebuild_searchindex.php  buildsearchindex emptyindex
    ↳ admin/fourcms-admin-search-index.php, admin/fourcms-admin-search-index-view.php
~ admin/progress.php  –
    ↳ admin/fourcms-admin-progress.php
~ admin/resizer.php  resizeimages resizeoriginals selectoptions selectoriginals
    ↳ admin/fourcms-admin-resizer.php
~ admin/settings.php  modifysettings updatesettings
    ↳ admin/fourcms-admin-settings-view.php
~ admin/stats.php  editstats previewstats resetstats updatestats
    ↳ admin/fourcms-admin-stats.php
~ admin/templates.php  edittemplate loadtemplate modifytemplates previewtemplate savetemplate
    ↳ admin/fourcms-admin-templates.php
~ admin/thumbnailer.php  checkthumbnails createthumbnails
~ admin/usergroups.php  addgroup deletegroup editgroup editpermissions edituser modifygroups
    removegroup updategroup updatepermissions updateuser
    ↳ admin/fourcms-admin-groups.php
~ admin/users.php  addusers deleteuser edituser findusers modifyusers removeuser saveusers
    updateuser
~ admin/validateimages.php  editimage saveimages updateimage validateimages
= captcha.php  –
~ categories.php  –
    ◇ categories thumbnail_bit
~ details.php  postcomment
    ◇ bbcode comment_bit comment_form details
~ download.php  lightbox zip
    ↳ includes/fourcms-gallery-download.php, includes/fourcms-gallery-download-notice.php
    ◇ fourcms_account
~ index.php  –
    ◇ home random_image thumbnail_bit
~ install.php  edit install preview unlock
    ↳ fourcms-setup.php
~ lightbox.php  –
    ◇ lightbox thumbnail_bit
~ login.php  –
    ◇ error fourcms_account user_loginform
~ logout.php  –
    ↳ includes/fourcms-gallery-signout.php
    ◇ error fourcms_account
~ member.php  contributorreceipt deletecomment deleteimage editcomment editimage editprofile
    emailuser lostpassword mailform passwordreset profileupdated removecomment removeimage
    sendpassword showprofile updatecomment updateimage updatepassword updateprofile uploadform
    uploadimage uploadreceipt
    ↳ includes/fourcms-gallery-contributor-route.php, includes/fourcms-gallery-upload.php
    ◇ bbcode fourcms_account fourcms_upload_receipt member member_deletecomment member_deleteimage
      member_editcomment member_editimage member_editprofile member_lostpassword member_mailform
      member_profile member_uploadform
~ postcards.php  createcard modifycard previewcard receipt sendcard showcard
    ↳ includes/fourcms-gallery-postcard-route.php
    ◇ fourcms_account fourcms_postcard_compose fourcms_postcard_preview postcard_create
      postcard_preview
~ register.php  activate register signup
    ◇ fourcms_account register register_form register_signup
~ rss.php  comments images
    ↳ includes/fourcms-gallery-rss.php
    ◇ rss rss_item
~ search.php  –
    ◇ search search_form thumbnail_bit
+ thumbnail.php  –
~ top.php  –
    ◇ top

↳ admin/fourcms-admin-account.php  addusers saveusers updateuser
↳ admin/fourcms-admin-image-edit.php  updateimage
↳ admin/fourcms-admin-image-import.php  savenewimages
↳ admin/fourcms-admin-upload-limit.php  saveimages updateimage
↳ admin/fourcms-admin-user-delete.php  deleteuser
↳ admin/fourcms-image-editor.php  updateimage
↳ admin/fourcms-image-queue.php  saveimages
↳ admin/fourcms-image-review.php  updateimage
↳ includes/fourcms-gallery-lightbox.php  addtolightbox clearlightbox removefromlightbox
↳ includes/page_header.php  addtolightbox clearlightbox rateimage removefromlightbox
↳ update_1.0_to_1.5.php  addnewtables finish intro updatecategoriestable updateimagestable updatelighboxestable updatesettings updateuserstable
↳ update_1.5_to_1.6.php  buildsearchindex emptyindex finish intro starteditsearchindex updatetables
↳ update_1.6.1_to_1.7.php  finish intro updatesettings
↳ update_RC-1_to_RC-2.php  addsearchindex addtables copyimages createcategories finish intro

admin/settings.php
  general
    site_name(text) site_email(email) template_dir(select) language_dir(select) date_format(text)
    time_format(text) use_smtp(radio) smtp_host(text) smtp_username(text) smtp_password(password)
    convert_tool(select) convert_tool_path(text) gz_compress(radio) gz_compress_level(integer)
  categories
    cat_order(select) cat_sort(select) cat_cells(integer) cat_table_width(width)
    cat_table_cellspacing(integer) cat_table_cellpadding(integer) num_subcats(integer)
  images
    image_order(select) image_sort(select) new_cutoff(integer) image_border(integer)
    image_table_width(width) image_table_cellspacing(integer) image_table_cellpadding(integer)
    image_cells(integer) default_image_rows(integer) custom_row_steps(integer)
  uploads
    upload_mode(radio) allowed_mediatypes(text) max_thumb_width(integer) max_thumb_height(integer)
    max_thumb_size(integer) max_image_width(integer) max_image_height(integer)
    max_media_size(integer) upload_notify(radio) upload_emails(text) auto_thumbnail(radio)
    auto_thumbnail_dimension(integer) auto_thumbnail_resize_type(radio)
    auto_thumbnail_quality(integer)
  comments
    badword_list(textarea) badword_replace_char(text) wordwrap_comments(integer)
    html_comments(radio) bb_comments(radio) bb_img_comments(radio)
  navigation
    paging_range(integer)
  accounts
    user_edit_image(radio) user_delete_image(radio) user_edit_comments(radio)
    user_delete_comments(radio) account_activation(radio) activation_time(integer)
    session_timeout(integer) display_whosonline(radio) highlight_admin(radio)

+ ./
  fourcms-setup-storage.php fourcms-setup-view.php fourcms-setup.php

= ./
  config.new.php update_1.0_to_1.5.php update_1.5_to_1.6.php update_1.6.1_to_1.7.php
  update_RC-1_to_RC-2.php

~ ./
  global.php

+ admin/
  fourcms-admin-account-view.php fourcms-admin-account.php fourcms-admin-backup-restore.php
  fourcms-admin-backup-storage.php fourcms-admin-backup-tags.php fourcms-admin-backup-view.php
  fourcms-admin-backup.php fourcms-admin-cache.php fourcms-admin-categories-view.php
  fourcms-admin-categories.css fourcms-admin-categories.js fourcms-admin-categories.php
  fourcms-admin-category-delete.php fourcms-admin-comments-view.php fourcms-admin-comments.css
  fourcms-admin-comments.js fourcms-admin-comments.php fourcms-admin-dashboard.css
  fourcms-admin-dashboard.php fourcms-admin-date-range.php fourcms-admin-file-audit-view.php
  fourcms-admin-file-audit.php fourcms-admin-groups-store.php fourcms-admin-groups-view.php
  fourcms-admin-groups.php fourcms-admin-image-create-view.php fourcms-admin-image-create.js
  fourcms-admin-image-create.php fourcms-admin-image-delete-view.php fourcms-admin-image-delete.php
  fourcms-admin-image-edit-view.php fourcms-admin-image-edit.css fourcms-admin-image-edit.php
  fourcms-admin-image-import-view.php fourcms-admin-image-import.php fourcms-admin-images-view.php
  fourcms-admin-images.css fourcms-admin-images.php fourcms-admin-keyword-migration-view.php
  fourcms-admin-keyword-migration.php fourcms-admin-mail-view.php fourcms-admin-mail.php
  fourcms-admin-progress.php fourcms-admin-raster.php fourcms-admin-resizer-view.php
  fourcms-admin-resizer.php fourcms-admin-runtime.php fourcms-admin-search-index-view.php
  fourcms-admin-search-index.js fourcms-admin-search-index.php fourcms-admin-settings-view.php
  fourcms-admin-settings.css fourcms-admin-settings.js fourcms-admin-settings.php
  fourcms-admin-shell.php fourcms-admin-snackbar.css fourcms-admin-stats-view.php
  fourcms-admin-stats.php fourcms-admin-tags.php fourcms-admin-templates-view.php
  fourcms-admin-templates.js fourcms-admin-templates.php fourcms-admin-thumbnailer-view.php
  fourcms-admin-thumbnailer.php fourcms-admin-upload-limit.php fourcms-admin-user-delete-plan.php
  fourcms-admin-user-delete-view.php fourcms-admin-user-delete-writer.php
  fourcms-admin-user-delete.php fourcms-admin-users-view.php fourcms-admin-users.php
  fourcms-admin.css fourcms-admin.js fourcms-image-editor.php fourcms-image-queue.css
  fourcms-image-queue.php fourcms-image-review.php fourcms-setup.css fourcms-tabler.min.css

= admin/
  browserSniffer.js calendar.js cpstyle.css

~ admin/
  admin_functions.php admin_global.php

+ includes/
  fourcms-category-policy.php fourcms-category-upload-guard.php fourcms-comment-storage.php
  fourcms-content-storage.php fourcms-file-audit-remote.php fourcms-gallery-account.php
  fourcms-gallery-context.php fourcms-gallery-contributor-route.php fourcms-gallery-contributor.php
  fourcms-gallery-download-notice.php fourcms-gallery-download.php fourcms-gallery-lightbox.php
  fourcms-gallery-mail.php fourcms-gallery-postcard-route.php fourcms-gallery-postcards.php
  fourcms-gallery-profile.php fourcms-gallery-rankings.php fourcms-gallery-rss.php
  fourcms-gallery-signout.php fourcms-gallery-upload.php fourcms-gallery-webp.php
  fourcms-image-deletion.php fourcms-image-storage.php fourcms-index-storage.php fourcms-product.php
  fourcms-public-search.php fourcms-tag-schema.php fourcms-tag-suggestions.php fourcms-tags.php
  fourcms-upload-file-limit.php

= includes/
  captcha_utils.php constants.php db_field_definitions.php db_utils.php page_footer.php
  search_utils.php template.php upload.php upload_definitions.php

~ includes/
  auth.php cache_utils.php csrf_utils.php db_mysql.php db_mysqli.php email.php functions.php
  image_utils.php page_header.php paging.php security_utils.php sessions.php zip.php

= lang/deutsch/ lang/english/ lang/spanish/
  install.php

~ lang/deutsch/ lang/english/ lang/spanish/
  admin.php main.php

= lang/deutsch/email/ lang/english/email/ lang/spanish/email/
  activation_success.html admin_activation.html admin_email.html lost_password.html
  mailform_message.html newemail_activation.html upload_notify.html

~ lang/deutsch/email/ lang/english/email/ lang/spanish/email/
  postcard_message.html register_activation.html register_activation_admin.html
  register_activation_none.html

+ templates/
  fourcms-keywords.css fourcms-keywords.js fourcms-upload-status.js

= templates/default/ templates/default_full/
  bbcode.html categories.html category_bit.html category_dropdown_form.html comment_bit.html
  comment_form.html details.html error.html exif_bit.html footer.html home.html iptc_bit.html
  lightbox.html member.html member_deletecomment.html member_deleteimage.html
  member_editcomment.html member_editimage.html member_editprofile.html member_lostpassword.html
  member_mailform.html member_profile.html member_uploadform.html postcard_create.html
  postcard_preview.html postcard_send.html random_cat_image.html random_image.html rate_form.html
  register.html register_form.html register_signup.html rss.xml rss_item.xml search.html
  search_form.html setperpage_dropdown_form.html style.css thumbnail_bit.html top.html
  user_loginform.html user_logininfo.html whos_online.html

~ templates/default/ templates/default_full/
  header.html

= templates/default/media/ templates/default_full/media/
  aif.html au.html avi.html gif.html jpg.html mid.html mov.html mp3.html mpg.html pdf.html png.html
  ppt.html ra.html rm.html swf.html wav.html zip.html

+ templates/default_960px/
  fourcms-gallery.css fourcms-gallery.js fourcms_account.html fourcms_contributor_delete.html
  fourcms_contributor_editcomment.html fourcms_contributor_editimage.html
  fourcms_gallery_detail_unavailable.html fourcms_gallery_file.html fourcms_postcard_card.html
  fourcms_postcard_compose.html fourcms_postcard_preview.html fourcms_ranking_card.html
  fourcms_upload_receipt.html

= templates/default_960px/
  bbcode.html member.html member_deletecomment.html member_deleteimage.html member_editcomment.html
  member_editimage.html postcard_create.html postcard_preview.html postcard_send.html register.html
  rss.xml rss_item.xml style.css user_logininfo.html

~ templates/default_960px/
  categories.html category_bit.html category_dropdown_form.html comment_bit.html comment_form.html
  details.html error.html exif_bit.html footer.html header.html home.html iptc_bit.html
  lightbox.html member_editprofile.html member_lostpassword.html member_mailform.html
  member_profile.html member_uploadform.html random_cat_image.html random_image.html rate_form.html
  register_form.html register_signup.html search.html search_form.html setperpage_dropdown_form.html
  thumbnail_bit.html top.html user_loginform.html whos_online.html

= templates/default_960px/media/
  gif.html jpg.html png.html

~ templates/default_960px/media/
  aif.html au.html avi.html mid.html mov.html mp3.html mpg.html pdf.html ppt.html ra.html rm.html
  swf.html wav.html zip.html
```
<!-- /surface-inventory -->
