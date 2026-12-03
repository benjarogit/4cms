# 4cms

4cms ist eine inoffizielle Modernisierungssuite für die separat bezogene Galerie 4images 1.11. Dieses Repository befindet sich in Entwicklung. Es enthält die lokalen Baseline-Werkzeuge der Suite und die Projektdokumentation.

[English](README.md) · [Bestandsaufnahme](docs/INVENTORY.de.md) · [Architektur und Roadmap](docs/ARCHITECTURE.de.md) · [Status](docs/PROJECT-STATUS.de.md) · [Changelog](CHANGELOG.de.md)

## Lokale Baseline

Verwende PHP 8.4 oder neuer mit der zip-Erweiterung sowie Docker Compose. Die Web-Laufzeit benötigt Argon2id-Unterstützung für Passwort-Schreibvorgänge. Benötigt wird die Original-ZIP von 4images 1.11, die im [Baseline-Nachweis](docs/UPSTREAM-BASELINE.de.md) beschrieben ist.

```sh
php dev/prepare.php /path/to/4images1.11.zip --verify
php dev/prepare.php /path/to/4images1.11.zip
php dev/patch.php
php dev/patch.php --apply
docker compose up --build --wait
```

Öffne [die lokale Baseline](http://4cms.localhost:8411/) auf Port 8411. Compose nutzt eine interne MariaDB mit eigenem Datenträger und dem Serverstandard `utf8mb3` und stellt die Originaldateien im Webcontainer schreibgeschützt bereit. Der Installer verwendet den Datenbankhost `database`, die Datenbank und den Benutzer `fourcms` sowie das erzeugte Anwendungspasswort in `.local/compose.env`. Der Container-Cache ist temporär und schreibbar. Tests für Uploads und Template-Bearbeitung stehen aus. Wegen des schreibgeschützten Verzeichnisses kann der Originalinstaller die Konfiguration als Download anbieten. Behandle heruntergeladene Konfigurationen als geheim. Der Projektstatus dokumentiert die geprüften Anwendungsabläufe.

Die [lokale Verwaltung](http://4cms.localhost:8411/admin/index.php) verwendet direkte Seitennavigation und lädt das Tabler-Stylesheet lokal. Auf schmalen Bildschirmen lässt sich das Menü aufklappen. Die Darstellung folgt der Browsereinstellung, bis du ein helles oder dunkles Design für den aktuellen Tab auswählst.

`docker compose down` stoppt die 4cms-Dienste und erhält den projektspezifischen Datenbankdatenträger. Ein normaler Neustart verwendet dieselben erzeugten Zugangsdaten. `docker compose logs web` zeigt die Anwendungsdiagnosen.

Für einen vollständigen Baseline-Test mit leerer 4cms-Datenbank und Python 3 führt `python3 dev/baseline_smoke.py` den Originalinstaller mit synthetischen Zugangsdaten aus und prüft das ACP-Login. Danach liegt das lokale Administratorkonto in der privaten Datei `.local/baseline-admin.txt`. Bei einem belegten Schema oder einer bestehenden Konfiguration bricht der Test ab. Die Entwicklungsadresse verwendet ein geprüftes eigenes Subnetz (`10.253.113.0/28` als Standard). Bei einem Konflikt auf einem anderen Host kann es mit `FOURCMS_SUBNET` für Compose geändert werden.

## Entwicklungsprüfungen

```sh
python3 dev/tests/integration.py /path/to/4images1.11.zip
docker compose exec -T -w /var/www/html web php -d error_reporting=-1 < dev/tests/media.php
bash dev/tests/fresh-schema.sh
python3 -B dev/installer_smoke.py /path/to/4images1.11.zip
python3 -B dev/media_snapshot_smoke.py
python3 -B dev/migration_smoke.py /path/to/4images1.11.zip
```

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
