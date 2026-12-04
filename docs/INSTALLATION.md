# Fresh 4cms setup

[Deutsch](INSTALLATION.de.md)

4cms requires the verified 4images 1.11 baseline. For a fresh gallery, integrate the original local ZIP or use the pinned GitHub download. The integration step extracts the original and applies the suite. Run the browser installer on that integrated site to create a gallery with an unused database prefix. Upgrading an existing 4images 1.11 gallery is a separate workflow under development. [Integration guide](INTEGRATION.md) · [Archive provenance](UPSTREAM-BASELINE.md)

For fresh setup, [prepare the original in the browser or on the command line](INTEGRATION.md). The browser route requires a manual document root switch before database setup.

## Prepare the host

- Use HTTPS as reported to PHP by the web server or trusted proxy. Use PHP 8.4 or newer with MySQLi, Argon2id and working PHP sessions. For image processing, enable GD and make the four media directories writable by PHP.
- Prepare a dedicated MariaDB 10.11 database, keep other writers disconnected during setup, and grant the gallery account access to all its tables. Setup uses schema creation, reads and writes, and `LOCK TABLES`. An unused prefix is required. The installer uses `utf8mb4` and verifies the expected table engines, collation, indexes, selected settings and first administrator.
- Generate a private key with `openssl rand -hex 32`. Put it in an absolute file outside all public paths with mode `0600`, or mode `0640` for a dedicated group. The PHP worker needs read access. Configure its environment variable `FOURCMS_SETUP_KEY_FILE` or use `.fourcms-setup-key` in the directory directly above the document root.
- To enable automatic configuration, set `FOURCMS_SETUP_CONFIG_STAGE` in the PHP environment to a private, PHP-writable directory with mode `0700` outside all public paths. It must support hard links to the gallery root on the same filesystem and mount. PHP needs write access to the gallery root for this option. With the staging directory unset, setup prepares a one-time download instead.

## Set up the gallery

1. Open `install.php`, choose English or German, and enter the setup key.
2. Review system checks. Accept the gallery licence and enter the database, gallery and administrator details. Review verifies the connection and prefix before any schema change.

   Once you enter the setup key, **Media and server** replaces the general image processing notice. It shows upload status, PHP limits, free space at the gallery root and GD support for JPEG, PNG, GIF and WebP. It checks the four media directories separately and flags missing paths, symbolic links and lack of write access. These notices do not block installation. The check writes no test files. If uploads fail, also check permissions, quotas, separate mounts and the gallery file type policy.

3. Re-enter the database password and set and confirm an administrator password with at least twelve characters. Leave out control characters and whitespace at either end. Confirm the plan. The installer validates the newly created tables and administrator before enabling the gallery or returning the configuration download.
4. For manual setup, place the downloaded `config.php` in the gallery directory. Restrict its permissions to the server account or dedicated group and protect the downloaded copy. After either setup path, sign in with the new administrator and remove the setup key.

A partial schema can remain after a write error. Keep it inactive. Identify the failed phase shown by the installer and inspect the failed database and any private staging files from the server. Use a new dedicated database after diagnosis if you need to repeat setup. Keep access restricted if a verified configuration download was interrupted. The install confirmation is single use and an occupied prefix blocks a second setup.

## Test from the source checkout

The local Compose gallery uses a read-only mount. Requests to its published HTTP port reach PHP from the Docker bridge. The setup exception for loopback HTTP applies only to requests made inside the web container. For interactive setup, open `install.php` over HTTPS in a prepared hosting environment using the requirements above.

Run the isolated HTTP test from the repository root with the verified archive. The test starts its own Apache and MariaDB containers, connects to Apache over loopback inside the web container and checks the first ACP sign-in.

```sh
python3 -B dev/installer_smoke.py /path/to/4images1.11.zip
```

Add `--read-only` to test the configuration download path.
