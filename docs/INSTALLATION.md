# Fresh 4cms setup

[Deutsch](INSTALLATION.de.md)

Use the browser installer after preparing and patching the verified 4images 1.11 archive as described in the [README](../README.md#local-baseline). The browser route configures a fresh gallery. The roadmap tracks installation over an existing gallery, updates, and repair. Keep any existing configuration, database and media backed up before working on an existing gallery.

## Prepare the host

- Use HTTPS as reported to PHP by the web server or trusted proxy. Use PHP 8.4 or newer with MySQLi, Argon2id and working PHP sessions. For image processing, enable GD and make the four media directories writable by PHP.
- Prepare a dedicated MariaDB 10.11 database, keep other writers disconnected during setup, and grant the gallery account access to all its tables. Setup uses schema creation, reads and writes, and `LOCK TABLES`. An unused prefix is required. The installer uses `utf8mb4` and verifies the expected table engines, collation, indexes, selected settings and first administrator.
- Generate a private key with `openssl rand -hex 32`. Put it in an absolute file outside all public paths with mode `0600`, or mode `0640` for a dedicated group. The PHP worker needs read access. Configure its environment variable `FOURCMS_SETUP_KEY_FILE` or use `.fourcms-setup-key` in the directory directly above the document root.
- To enable automatic configuration, set `FOURCMS_SETUP_CONFIG_STAGE` in the PHP environment to a private, PHP-writable directory with mode `0700` outside all public paths. It must support hard links to the gallery root on the same filesystem and mount. PHP needs write access to the gallery root for this option. With the staging directory unset, setup prepares a one-time download instead.

## Set up the gallery

1. Open `install.php`, choose English or German, and enter the setup key.
2. Review system checks. Accept the gallery licence and enter the database, gallery and administrator details. Review verifies the connection and prefix before any schema change.
3. Re-enter the database password and set and confirm an administrator password with at least twelve characters. Leave out control characters and whitespace at either end. Confirm the plan. The installer validates the newly created tables and administrator before enabling the gallery or returning the configuration download.
4. For manual setup, place the downloaded `config.php` in the gallery directory. Restrict its permissions to the server account or dedicated group and protect the downloaded copy. After either setup path, sign in with the new administrator and remove the setup key.

A partial schema can remain after a write error. Keep it inactive. Identify the failed phase shown by the installer and inspect the failed database and any private staging files from the server. Use a new dedicated database after diagnosis if you need to repeat setup. Keep access restricted if a verified configuration download was interrupted. The install confirmation is single use and an occupied prefix blocks a second setup.

## Test locally

The Compose web service runs on loopback and explicitly enables loopback HTTP. It serves the gallery from a read-only mount. To try the patched browser installer on a fresh disposable local database, run:

```sh
openssl rand -hex 32 | docker compose exec -T web sh -ec 'umask 077; cat > /var/www/.fourcms-setup-key; chown www-data:www-data /var/www/.fourcms-setup-key'
```

Open [local setup](http://4cms.localhost:8411/install.php). Read the key privately from `/var/www/.fourcms-setup-key` in that container. Use database host `database`, database and user `fourcms`, and the application password from `.local/compose.env`. Place the downloaded configuration in `.local/site/config.php` and make it readable by the PHP worker. Container recreation clears the temporary setup key. Use `dev/installer_smoke.py` for automated testing with disposable data and separate containers.
