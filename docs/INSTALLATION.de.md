# Frische 4cms-Galerie einrichten

[English](INSTALLATION.md)

Bereite das geprüfte 4images-1.11-Archiv nach der [README](../README.de.md#lokale-baseline) vor und spiele die Patches ein. Der Browserassistent richtet danach eine frische Galerie ein. Modernisierung einer vorhandenen Galerie, Aktualisierung und Reparatur stehen auf dem Projektfahrplan. Sichere bei Arbeiten an einer bestehenden Galerie die Konfiguration, Datenbank und Medien.

## Hosting vorbereiten

- Verwende HTTPS, das der Webserver oder der vertrauenswürdige Proxy an PHP meldet. PHP ab 8.4 benötigt MySQLi, Argon2id und funktionierende Sitzungen. Für die Bildverarbeitung braucht PHP GD und Schreibrechte in den vier Medienverzeichnissen.
- Bereite eine eigene MariaDB-10.11-Datenbank vor und halte während der Einrichtung andere Schreibzugriffe fern. Das Galeriekonto benötigt Zugriff auf alle zugehörigen Tabellen und Berechtigungen zum Anlegen, Lesen, Schreiben und für `LOCK TABLES`. Das gewählte Präfix muss frei sein. Der Assistent verwendet `utf8mb4` und prüft Tabellen-Engines, Kollation, Indizes, ausgewählte Einstellungen und das erste Administratorkonto.
- Erzeuge mit `openssl rand -hex 32` einen privaten Einrichtungsschlüssel. Lege ihn als Datei außerhalb aller öffentlichen Pfade mit Modus `0600` oder für eine dedizierte Gruppe mit Modus `0640` ab. Der PHP-Prozess benötigt Lesezugriff. Setze in seiner Umgebung `FOURCMS_SETUP_KEY_FILE` auf den absoluten Dateipfad oder verwende `.fourcms-setup-key` im Verzeichnis direkt oberhalb des Webroots.
- Für die automatische Konfiguration verweist `FOURCMS_SETUP_CONFIG_STAGE` auf ein privates Verzeichnis mit Modus `0700` außerhalb aller öffentlich erreichbaren Pfade. PHP benötigt dort und im Galerieverzeichnis Schreibrechte. Beide Verzeichnisse müssen sich auf demselben Dateisystem und Mount befinden und Hardlinks unterstützen. Ohne dieses Verzeichnis liefert der Assistent einen einmaligen Download.

## Galerie einrichten

1. Öffne `install.php`, wähle Deutsch oder Englisch und gib den Einrichtungsschlüssel ein.
2. Prüfe die Systemvoraussetzungen, akzeptiere die Galerielizenz und gib die Angaben für Datenbank, Galerie und Administratorkonto ein. Die Vorschau prüft die Verbindung und das Präfix vor dem ersten Schema-Schreibzugriff.
3. Gib das Datenbankpasswort erneut ein und lege ein Administratorpasswort mit mindestens zwölf Zeichen fest und bestätige es. Verzichte auf Steuerzeichen und Leerraum am Anfang oder Ende. Bestätige den Plan. Der Assistent prüft die angelegten Tabellen und das Administratorkonto, bevor er die Galerie aktiviert oder die Konfiguration ausliefert.
4. Lege beim manuellen Ablauf die heruntergeladene `config.php` im Galerieverzeichnis ab. Beschränke die Dateirechte auf das Serverkonto oder eine dedizierte Gruppe und schütze die heruntergeladene Kopie. Melde dich nach beiden Einrichtungswegen mit dem neuen Administratorkonto an und entferne den Einrichtungsschlüssel.

Nach einem Schreibfehler können einzelne Tabellen zurückbleiben. Halte die Galerie inaktiv. Untersuche die vom Assistenten genannte Phase, die betroffene Datenbank und mögliche temporäre Dateien im privaten Verzeichnis auf dem Server. Verwende nach der Diagnose bei Bedarf eine neue dedizierte Datenbank. Halte den Zugriff beschränkt, wenn der Download einer geprüften Konfiguration unterbrochen wurde. Die Bestätigung gilt einmalig. Ein belegtes Präfix sperrt einen zweiten Einrichtungsversuch.

## Lokal testen

Compose bindet den Webdienst an Loopback und erlaubt dort ausdrücklich HTTP. Die Galerie liegt auf einem schreibgeschützten Mount. Für einen Versuch mit dem gepatchten Browserassistenten und einer frischen lokalen Testdatenbank:

```sh
openssl rand -hex 32 | docker compose exec -T web sh -ec 'umask 077; cat > /var/www/.fourcms-setup-key; chown www-data:www-data /var/www/.fourcms-setup-key'
```

Öffne [den lokalen Assistenten](http://4cms.localhost:8411/install.php). Lies den Schlüssel vertraulich aus `/var/www/.fourcms-setup-key` im Container. Verwende den Datenbankserver `database`, Datenbank und Benutzer `fourcms` sowie das Anwendungspasswort aus `.local/compose.env`. Lege die heruntergeladene Konfiguration in `.local/site/config.php` ab und gib dem PHP-Prozess Lesezugriff. Beim Neuerstellen des Containers entfällt der temporäre Schlüssel. Für den automatisierten Test mit separaten Containern und Testdaten steht `dev/installer_smoke.py` bereit.
