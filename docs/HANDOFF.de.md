# Übergabe

[English](HANDOFF.md)

Arbeite im lokalen Branch `suite` im 4images-Arbeitsverzeichnis. Lies [Projektregeln](../AGENTS.de.md), [Herkunft der Baseline](UPSTREAM-BASELINE.de.md), [Funktionsmatrix](INVENTORY.de.md), [Architektur](ARCHITECTURE.de.md) und [Status](PROJECT-STATUS.de.md). Die Remotes origin und upstream sind mit deaktivierten Push-URLs eingetragen.

`php dev/patch.php` prüft die bekannten Dateizustände. `docker compose ps` prüft die lokale Laufzeit. Der generierte Arbeitsbestand und die Testdaten liegen im ignorierten Verzeichnis `.local/` und im Compose-Datenbankvolume. Erhalte die synthetische Datenbank bei normalen Codeprüfungen. Verwende für einen Neuinstallationstest eigens vorbereitete, leere 4cms-Testdaten. Der Originalinstaller darf kein bestehendes Schema und kein anderes Projekt verwenden. Die Upstream-ZIP enthält die Originalversionen der Dateien. `dev/baseline.json` hält ihre Prüfsumme fest. `.local/evidence/` enthält lokale Prüfnachweise und Browseraufnahmen.

Erweitere die quellgebundenen Kompatibilitätsprüfungen um Funktionstests für Medien und PHP-Diagnostik, einschließlich CAPTCHA und Uploads. Die GD-Tests sind für synthetische GIF-, JPEG- und PNG-Dateien vorhanden. Ergänze einen geprüften `utf8mb4`-Schemapfad und eine vollständige Wiederherstellungsprobe, bevor bestehende Datenbanken modernisiert werden. Binde Patches an verifizierte Ausgangsdateien, modelliere Wiederherstellung von Dateien und Datenbank getrennt und dokumentiere Kompatibilität je Laufzeit und geprüftem Ablauf. Nutze bei Tabler- und Flowbite-Oberflächen die Skills für Browserprüfung und Barrierefreiheit. Release und Repository-Änderungen setzen die in der Architektur beschriebenen Entscheidungen des Eigentümers und Rechteinhabers voraus.
