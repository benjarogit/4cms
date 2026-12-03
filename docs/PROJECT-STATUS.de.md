# Projektstatus

[English](PROJECT-STATUS.md)

03.12.2026 · Lokaler Branch `suite` · [Übergabe](HANDOFF.de.md)

## Lokal umgesetzt

- Archiv und Git-Tag von 4images 1.11 wurden abgeglichen. Die unveränderte ZIP bleibt die Baseline und entspricht der dokumentierten SHA-256-Prüfsumme. Siehe [Baseline-Nachweis](UPSTREAM-BASELINE.de.md) und [quellengestützte Funktionsmatrix](INVENTORY.de.md).
- Eigener Entwicklungsstack mit PHP, lokalem Webport und projektspezifischer MariaDB 10.11.19. Der Docker-Standardadresspool war ausgeschöpft. Compose nutzt ein geprüftes, explizit konfiguriertes Subnetz. Die Datenbank veröffentlicht keinen Hostport. Die Anwendung läuft unter [4cms localhost](http://4cms.localhost:8411/).
- Exakte ZIP-Prüfung und privater lokaler Arbeitsbestand. Das Original bleibt außerhalb von Git. Die lokalen Patch-Manifeste korrigieren doppelte Portnummern in Weiterleitungen und die PHP-8.6-Deprecations durch Konstruktor-Rückgabewerte beider Datenbanktreiber sowie den GIF-Encoder-Aufruf für GD-Vorschaubilder und Größenänderungen. Der Dry Run prüft zuerst alle betroffenen Dateien. Die Aktivierung ist pro Datei atomar. Eine Wiederholung erkennt bereits korrigierte Dateien und verarbeitet bekannte verbleibende Originalzustände.
- Mit MariaDBs Standard `utf8mb4` konnte das Originalschema den MyISAM-Einstellungsindex nicht erstellen (Fehler 1071, 14 von 15 Tabellen). Die isolierte Baseline nutzt gezielt `utf8mb3`. In einer frischen Testdatenbank erzeugte der Originalinstaller alle 15 Tabellen und einen synthetischen Administrator. Galerie, Suche und ACP waren erreichbar. Unter PHP 8.5.13 gelang die ACP-Anmeldung.

## Nachweise und Grenzen

- Lokal verfügbar sind Git, Python, Docker Compose 5.8.1, PHP 8.5.13 CLI, Chromium, Firefox, Composer, Node.js und npm. Die ersten Prüfungen nutzen Git, PHP, Docker, Python und Chromium. Unabhängige Subagenten prüften Quellcodebefunde, Patch-Manifeste und Dokumentation. Ein vorhandener projektspezifischer 4cms-Harness wurde nicht gefunden.
- Alle 76 PHP-Dateien der gepatchten Baseline bestanden die Syntaxprüfung ohne Diagnosen unter PHP 8.4.28, 8.5.13 und 8.6.0. Auf allen drei Versionen lieferten die leere Galerie, Suche und der ACP-Einstieg die erwarteten Inhalte. Der Installer leitete nach der Einrichtung zur Galerie um. Gezielte GD-Tests für GIF-, JPEG- und PNG-Vorschaubilder und Größenänderung am Original bestanden. Geprüft wurden synthetische statische Bilder. Uploads, Transparenz, Animation und CAPTCHA bleiben offen. An einigen Stellen setzt der Originalcode weiterhin eine engere Fehlerstufe.
- Chromium-Aufnahmen der Baseline bei 1440 × 900 und 390 × 844 wurden visuell geprüft. Das ursprüngliche 960-Pixel-Template läuft mobil sichtbar über. Screenshots und Textnachweise liegen unter `.local/evidence/`.
- Geprüft wurden das eigene Netzwerk, die Beschränkung auf den vorgesehenen Host, die Datenbankverbindung und die Sperre direkter Abrufe privater Dateien. Während der Arbeit stoppte ein separater WSC-QA-Stack, bevor die 4cms-Container starteten. Docker-Ereignisse zeigten dessen getrennten Stopp. Seine Dienste wurden für 4cms-Tests nicht verwendet. Container-IDs und Hostportbindungen der laufenden CrozzTube-Dienste stimmten überein.
- Produktionsinstaller, Datenmigration, neue Oberflächen, vollständige PHP-Diagnostik und separates Distributionspaket stehen aus. Offen sind volle Funktions- und Browserabdeckung, Wiederherstellungsproben, Release-Prüfungen und die Rechteentscheidung. Siehe [Architektur und Roadmap](ARCHITECTURE.de.md).
