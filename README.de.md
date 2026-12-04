# 4cms

4cms ist ein inoffizielles Community-Upgrade für 4images 1.11. Das separat bezogene Originalarchiv liefert die Galeriesoftware. 4cms liefert eigene Komponenten und die Änderungen, die bei der Integration angewendet werden. Das Projekt befindet sich in Entwicklung.

[English](README.md) · [Bestandsaufnahme](docs/INVENTORY.de.md) · [Architektur und Roadmap](docs/ARCHITECTURE.de.md) · [Status](docs/PROJECT-STATUS.de.md) · [Changelog](CHANGELOG.de.md)

Für eine Neuinstallation kannst du [das Original im Browser oder auf der Kommandozeile vorbereiten](docs/INTEGRATION.de.md). Beim Browserweg stellst du vor der Datenbankeinrichtung das Webverzeichnis manuell um.

Galerie bereits eingerichtet? [Dateiänderungen vorab prüfen und Wiederherstellung erproben](docs/UPDATING.de.md).

## Lokale Baseline

Verwende PHP 8.4 oder neuer mit der zip-Erweiterung sowie Docker Compose. Die Web-Laufzeit benötigt Argon2id-Unterstützung für Passwort-Schreibvorgänge. Benötigt wird die Original-ZIP von 4images 1.11, die im [Baseline-Nachweis](docs/UPSTREAM-BASELINE.de.md) beschrieben ist.

```sh
php dev/prepare.php /path/to/4images1.11.zip --verify
php dev/prepare.php /path/to/4images1.11.zip
php dev/patch.php
php dev/patch.php --apply
docker compose up --build --wait
```

Öffne [die lokale Baseline](http://4cms.localhost:8411/) auf Port 8411. Compose nutzt eine private MariaDB mit eigenem Datenträger und stellt die Webdateien schreibgeschützt bereit. Der Cache ist temporär und schreibbar. Die [4cms-Installationsanleitung](docs/INSTALLATION.de.md) beschreibt die Neueinrichtung im Browser über HTTPS und den isolierten HTTP-Test innerhalb des Webcontainers.

Die [lokale Verwaltung](http://4cms.localhost:8411/admin/index.php) verwendet direkte Seitennavigation und lädt das Tabler-Stylesheet lokal. Das gemeinsame Menü enthält alle Einstellungsbereiche und lässt sich auf schmalen Bildschirmen aufklappen. Du kannst System, Hell oder Dunkel wählen. Der Browser merkt sich die Auswahl, wenn lokaler Speicher verfügbar ist.

Galerie und Verwaltung haben getrennte Darstellungseinstellungen. Die Passwortzurücksetzung und der Galeriehinweis bei zu großen Uploads übernehmen jetzt die gespeicherte Wahl Hell oder Dunkel. Beim Besuch einer regulären Galerieseite wird sie im Sitzungscookie `fourcms_gallery_palette` hinterlegt. Es gilt nur für den aktuellen Host und den Installationspfad von `member.php`. Es enthält ausschließlich den Farbnamen, verwendet SameSite=Lax und bei HTTPS zusätzlich Secure. Die Wahl System entfernt es.

Ohne dieses Cookie folgen die Sonderseiten dem Betriebssystem. Das gilt auch beim direkten Aufruf nach Ablauf des Cookies, bis eine reguläre Galerieseite die gespeicherte Wahl wieder überträgt. Eine nur im aktuellen Tab verfügbare Auswahl kann von der gemeinsamen Einstellung abweichen. Lehnt der Server oder Proxy einen Upload bereits vor dem PHP-Aufruf ab, bestimmt er seine eigene Fehlerseite.

`docker compose down` stoppt die 4cms-Dienste und erhält den projektspezifischen Datenbankdatenträger. Ein normaler Neustart verwendet dieselben erzeugten Zugangsdaten. `docker compose logs web` zeigt die Anwendungsdiagnosen.

Für eine Prüfung des unveränderten Originals steht `python3 dev/baseline_smoke.py` vor dem Patchen mit einer separaten leeren Testdatenbank zur Verfügung. Die privaten Zugangsdaten stehen danach in `.local/baseline-admin.txt`. Der Entwicklungsstack verwendet ein separates Netz mit dem Standard `10.253.113.0/28`. Ein überlappendes Netz lässt sich mit `FOURCMS_SUBNET` ändern.

Der [lokale Demokatalog](dev/demo-gallery/README.md) füllt die Entwicklungsgalerie mit Beispielkategorien und Bildern.

Für einen separaten frischen Dateibaum steht der [lokale Integrationsbefehl](docs/INTEGRATION.de.md) bereit.

Der [lokale Distributionsprobelauf](docs/DISTRIBUTION.de.md) lässt sich getrennt von der integrierten Galerie erstellen und testen.

## Entwicklungsprüfungen

```sh
python3 dev/tests/integration.py /path/to/4images1.11.zip
docker compose exec -T -w /var/www/html web php -d error_reporting=-1 < dev/tests/media.php
bash dev/tests/fresh-schema.sh
python3 -B dev/installer_smoke.py /path/to/4images1.11.zip
python3 -B dev/media_snapshot_smoke.py
python3 -B dev/migration_smoke.py /path/to/4images1.11.zip
python3 -B dev/existing_upgrade_smoke.py /path/to/4images1.11.zip
python3 -B dev/existing_upgrade_smoke.py /path/to/4images1.11.zip --previous-revision 080215d6326b6aea88dd4fdb4afe088dfbb8d387
```

Die letzten beiden Befehle verwenden temporäre Galerien und getrennte MariaDB-Container. Gib mit `--php-image` ein lokal verfügbares Web-Image an oder baue zuerst das Compose-Standardimage. Die zweite Probe führt das frühere Paket aus der lokalen Git-Historie aus. Verwende nur einen vertrauenswürdigen Stand mit erkannten Änderungen und geprüftem Galerieaufbau. Das PHP des Hosts führt die Integrationsbefehle aus. Das gewählte Image bedient HTTP.

Die Integrationsprüfung verwendet einen temporären Arbeitsbestand und die Original-ZIP. Die Medienprüfung nutzt synthetische Dateien im laufenden Entwicklungscontainer. Die Docker-Bridge trennt das Dienstnetz von anderen Compose-Projekten und lässt ausgehende Verbindungen zu.

Die Schema-Prüfung benötigt OpenSSL und verwendet einen temporären MariaDB-Container ohne Netzwerkzugriff mit Daten im Arbeitsspeicher. Neue Tabellen erhalten ausdrücklich `utf8mb4`, unabhängig vom Datenbankstandard. Bestehende Tabellen behalten ihren Zeichensatz, bis eine getrennt geprüfte Bestandsmigration ausgeführt wird.

Die HTTP-Prüfung entpackt die verifizierte ZIP in ein temporäres Verzeichnis, startet isolierte Apache- und MariaDB-Container ohne freigegebenen Port und räumt sie anschließend auf. `--read-only` prüft den Konfigurationsdownload.

Migration 001 wird mit einer wiederhergestellten 4images-Datenbank und einem leeren Staging-Ziel in derselben temporären MariaDB-Instanz geprüft. Das Migrationskonto hat auf der Quelle nur Leserechte. Der Test stellt die vollständigen SQL-Dumps vor und nach der Migration wieder her und vergleicht sie einschließlich der MEMORY-Sitzungszeilen. Der Test stellt auch die zugehörigen Medien wieder her und ruft die Galerie aus dem isolierten Testcontainer ab.

## Mediensicherung im Staging

Halte Schreibzugriffe während der Aufnahme des SQL-Dumps und der Mediensicherung an. Bewahre beide Dateien zusammen auf. Der Medien-SHA-256-Abgleich prüft die Zuordnung zum Dump. Der gemeinsame Aufnahmezeitpunkt hängt von der Schreibpause ab.

```sh
python3 -B dev/media_snapshot.py backup /path/to/4images /private/database.sql /private/media.zip
python3 -B dev/media_snapshot.py restore /private/media.zip /private/database.sql /private/restored-media
```

Wähle einen neuen Zielordner außerhalb aller Webroots in einem übergeordneten Verzeichnis, das deinem Benutzer gehört und für andere Benutzer nicht schreibbar ist. Die Dateien werden als private Staging-Kopie wiederhergestellt. Der produktive Wechsel erfordert eine getrennte Freigabe und geprüfte Dateirechte.

## Kontowiederherstellung

Lege in der lokalen PHP-Konfiguration `FOURCMS_RECOVERY_URL` als kanonische HTTPS-Basisadresse ohne Query oder Fragment fest. Verwende pro Installation einen eigenen Schlüssel aus 64 zufälligen Hex-Zeichen für `FOURCMS_RECOVERY_KEY`. Wechsle ihn nach der Wiederherstellung älterer Benutzerzeilen. `FOURCMS_RECOVERY_STATE` verweist auf ein eigenes, beschreibbares Verzeichnis mit Modus `0700` außerhalb aller Webroots. Ohne gültige Konfiguration versendet der Wiederherstellungspfad keine Mails.

Versende Wiederherstellungslinks erst nach einem Probeversand mit der vorgesehenen Mailkonfiguration. Erzwinge HTTPS für die Wiederherstellung am Webserver oder am vertrauenswürdigen Proxy. Stelle am Webserver und in vorgeschalteten Proxys sicher, dass Wiederherstellungs-URLs ohne Query protokolliert werden und Wiederherstellungsanfragen begrenzt sind. Der Anwendungscode drosselt Wiederholungsmails pro Konto. Nach Einspielen der Sitzungsänderung müssen ältere Sitzungen sich einmal neu anmelden.

Die isolierte Mailprüfung läuft mit `python3 -B dev/installer_smoke.py /path/to/4images1.11.zip --recovery`.
