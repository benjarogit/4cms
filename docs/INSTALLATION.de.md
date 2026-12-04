# Frische 4cms-Galerie einrichten

[English](INSTALLATION.md)

4cms setzt den geprüften Originalstand von 4images 1.11 voraus. Für eine frische Galerie integrierst du die lokale Original-ZIP oder nutzt den festgelegten GitHub-Abruf. Die Integration entpackt das Original und wendet die Modifikation an. Starte danach den Browserassistenten der integrierten Galerie. Er richtet eine Galerie mit einem unbenutzten Datenbankpräfix ein. Das Upgrade einer vorhandenen 4images-1.11-Galerie ist ein eigener Ablauf in Entwicklung. [Integrationsanleitung](INTEGRATION.de.md) · [Herkunft des Archivs](UPSTREAM-BASELINE.de.md)

Für eine Neuinstallation kannst du [das Original im Browser oder auf der Kommandozeile vorbereiten](INTEGRATION.de.md). Beim Browserweg stellst du vor der Datenbankeinrichtung das Webverzeichnis manuell um.

## Hosting vorbereiten

- Verwende HTTPS, das der Webserver oder der vertrauenswürdige Proxy an PHP meldet. PHP ab 8.4 benötigt MySQLi, Argon2id und funktionierende Sitzungen. Für die Bildverarbeitung braucht PHP GD und Schreibrechte in den vier Medienverzeichnissen.
- Bereite eine eigene MariaDB-10.11-Datenbank vor und halte während der Einrichtung andere Schreibzugriffe fern. Das Galeriekonto benötigt Zugriff auf alle zugehörigen Tabellen und Berechtigungen zum Anlegen, Lesen, Schreiben und für `LOCK TABLES`. Das gewählte Präfix muss frei sein. Der Assistent verwendet `utf8mb4` und prüft Tabellen-Engines, Kollation, Indizes, ausgewählte Einstellungen und das erste Administratorkonto.
- Erzeuge mit `openssl rand -hex 32` einen privaten Einrichtungsschlüssel. Lege ihn als Datei außerhalb aller öffentlichen Pfade mit Modus `0600` oder für eine dedizierte Gruppe mit Modus `0640` ab. Der PHP-Prozess benötigt Lesezugriff. Setze in seiner Umgebung `FOURCMS_SETUP_KEY_FILE` auf den absoluten Dateipfad oder verwende `.fourcms-setup-key` im Verzeichnis direkt oberhalb des Webroots.
- Für die automatische Konfiguration verweist `FOURCMS_SETUP_CONFIG_STAGE` auf ein privates Verzeichnis mit Modus `0700` außerhalb aller öffentlich erreichbaren Pfade. PHP benötigt dort und im Galerieverzeichnis Schreibrechte. Beide Verzeichnisse müssen sich auf demselben Dateisystem und Mount befinden und Hardlinks unterstützen. Ohne dieses Verzeichnis liefert der Assistent einen einmaligen Download.

## Galerie einrichten

1. Öffne `install.php`, wähle Deutsch oder Englisch und gib den Einrichtungsschlüssel ein.
2. Prüfe die Systemvoraussetzungen, akzeptiere die Galerielizenz und gib die Angaben für Datenbank, Galerie und Administratorkonto ein. Die Vorschau prüft die Verbindung und das Präfix vor dem ersten Schema-Schreibzugriff.

   Nach Eingabe des Einrichtungsschlüssels ersetzt **Medien und Server** den bisherigen Sammelhinweis zur Bildverarbeitung. Der Assistent zeigt den Uploadstatus, PHP-Grenzen, freien Speicher am Galerieverzeichnis und die GD-Unterstützung für JPEG, PNG, GIF und WebP. Er prüft die vier Medienordner einzeln und kennzeichnet fehlende Ordner, Verknüpfungen und fehlenden Schreibzugriff. Diese Hinweise blockieren die Einrichtung nicht. Da die Prüfung keine Testdateien anlegt, kontrolliere bei Problemen auch Zugriffsrechte, Quoten, separate Laufwerke und die erlaubten Dateitypen der Galerie.

3. Gib das Datenbankpasswort erneut ein und lege ein Administratorpasswort mit mindestens zwölf Zeichen fest und bestätige es. Verzichte auf Steuerzeichen und Leerraum am Anfang oder Ende. Bestätige den Plan. Der Assistent prüft die angelegten Tabellen und das Administratorkonto, bevor er die Galerie aktiviert oder die Konfiguration ausliefert.
4. Lege beim manuellen Ablauf die heruntergeladene `config.php` im Galerieverzeichnis ab. Beschränke die Dateirechte auf das Serverkonto oder eine dedizierte Gruppe und schütze die heruntergeladene Kopie. Melde dich nach beiden Einrichtungswegen mit dem neuen Administratorkonto an und entferne den Einrichtungsschlüssel.

Nach einem Schreibfehler können einzelne Tabellen zurückbleiben. Halte die Galerie inaktiv. Untersuche die vom Assistenten genannte Phase, die betroffene Datenbank und mögliche temporäre Dateien im privaten Verzeichnis auf dem Server. Verwende nach der Diagnose bei Bedarf eine neue dedizierte Datenbank. Halte den Zugriff beschränkt, wenn der Download einer geprüften Konfiguration unterbrochen wurde. Die Bestätigung gilt einmalig. Ein belegtes Präfix sperrt einen zweiten Einrichtungsversuch.

## Aus dem Quell-Checkout testen

Die lokale Compose-Galerie liegt auf einem schreibgeschützten Mount. Anfragen an ihren veröffentlichten HTTP-Port erreichen PHP über die Docker-Bridge. Die HTTP-Ausnahme für Loopback gilt nur für Anfragen innerhalb des Webcontainers. Für die Einrichtung im Browser öffne `install.php` per HTTPS in einer Hosting-Umgebung, die die oben genannten Voraussetzungen erfüllt.

Starte den isolierten HTTP-Test im Repository-Stamm mit dem geprüften Archiv. Der Test startet eigene Apache- und MariaDB-Container, verbindet sich innerhalb des Webcontainers über Loopback mit Apache und prüft die erste ACP-Anmeldung.

```sh
python3 -B dev/installer_smoke.py /path/to/4images1.11.zip
```

Ergänze `--read-only`, um den Konfigurationsdownload zu prüfen.
