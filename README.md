# 4cms

4cms is an unofficial community upgrade for 4images 1.11. The original, separately acquired archive supplies the gallery application. 4cms supplies its own components and the changes applied during integration. The project is in development.

[Deutsch](README.de.md) · [Inventory](docs/INVENTORY.md) · [Architecture and roadmap](docs/ARCHITECTURE.md) · [Status](docs/PROJECT-STATUS.md) · [Changelog](CHANGELOG.md)

For fresh setup, [prepare the original in the browser or on the command line](docs/INTEGRATION.md). The browser route requires a manual document root switch before database setup.

Already have a gallery? [Preview file changes and rehearse recovery](docs/UPDATING.md).

## Local baseline

Use PHP 8.4 or newer with the zip extension and Docker Compose. The web runtime needs Argon2id support for password writes. Supply the original 1.11 ZIP identified in [the baseline record](docs/UPSTREAM-BASELINE.md).

```sh
php dev/prepare.php /path/to/4images1.11.zip --verify
php dev/prepare.php /path/to/4images1.11.zip
php dev/patch.php
php dev/patch.php --apply
docker compose up --build --wait
```

Open [the local baseline](http://4cms.localhost:8411/) at port 8411. Compose uses a private MariaDB with its own volume and keeps the web files read-only. The cache is writable and temporary. The [4cms installation guide](docs/INSTALLATION.md) covers fresh browser setup over HTTPS and the isolated HTTP test inside the web container.

The [local administration](http://4cms.localhost:8411/admin/index.php) uses direct page navigation and a locally served Tabler stylesheet. Its single menu includes all settings sections and collapses on narrow screens. Choose System, Light or Dark. The browser remembers the choice when local storage is available.

The gallery and administration have independent appearance settings. Password reset and the gallery’s oversized upload notice now honor a saved Light or Dark gallery choice. A regular gallery visit mirrors it in the host-only session cookie `fourcms_gallery_palette`, scoped to the installation’s `member.php` path. It contains only the palette name, uses SameSite=Lax and adds Secure over HTTPS. Choosing System removes it.

Without the cookie, these pages follow the operating system. This includes a direct visit after the cookie expires, until a regular gallery page restores the saved preference. A tab-only fallback stays local to that tab and can differ from the shared choice. A server or proxy that rejects an upload before PHP runs controls its own error page.

`docker compose down` stops the 4cms services and retains the project data volume. A normal restart reuses the same generated credentials. Inspect application diagnostics with `docker compose logs web`.

For a forensic check of the untouched upstream archive, use `python3 dev/baseline_smoke.py` before applying any patches, with a separate empty test database. Its private credentials file is `.local/baseline-admin.txt`. The development stack uses a dedicated network (`10.253.113.0/28` by default). Override an overlapping subnet with `FOURCMS_SUBNET`.

Use the [local demonstration catalogue](dev/demo-gallery/README.md) to populate the development gallery with sample categories and images.

For a separate fresh file tree, use the [local integration command](docs/INTEGRATION.md).

Build and test the [local distribution rehearsal](docs/DISTRIBUTION.md) separately from the integrated site.

## Development checks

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

The last two commands use disposable galleries and separate MariaDB containers. Supply a locally available web image with `--php-image` or build the Compose default first. The second rehearsal executes the earlier package from local Git history. Use only a trusted revision with recognized changes and the tested gallery layout. Host PHP runs the integration CLI. The selected image serves HTTP.

The integration check uses a temporary tree and the original ZIP. The media check uses synthetic files in the running dev container. Docker's project bridge separates the service network from other Compose projects and permits outbound connections.

The schema check requires OpenSSL and uses a disposable, network-isolated MariaDB container with in-memory storage. New tables explicitly use `utf8mb4`, independently of the database default. Existing tables keep their charset until a separately verified migration is run.

The HTTP check stages the verified ZIP in a temporary directory, starts an isolated Apache and MariaDB pair without a published port and removes the containers afterward. Use `--read-only` to verify the configuration download path.

Migration 001 is exercised with a restored 4images database and an empty staging target in the same disposable MariaDB instance. The migration account can only read the source. The check restores and compares the complete SQL dumps before and after the migration, including MEMORY session rows. The check restores the paired media and requests the recovered gallery through the isolated web container.

## Staging media recovery

Keep writes stopped while taking the SQL dump and capturing the media. Retain the two files together. The media archive binds to the dump by SHA-256. A shared point in time depends on keeping writes stopped.

```sh
python3 -B dev/media_snapshot.py backup /path/to/4images /private/database.sql /private/media.zip
python3 -B dev/media_snapshot.py restore /private/media.zip /private/database.sql /private/restored-media
```

Choose a new directory outside all web roots in a parent owned by your user and protected from writes by other users. Restore creates private staging files. Live cutover requires separate approval and verified file permissions.

## Account recovery

Set `FOURCMS_RECOVERY_URL` in the local PHP configuration to the canonical HTTPS base URL without a query or fragment. Supply a unique key of 64 random hex digits for `FOURCMS_RECOVERY_KEY` per installation. Rotate it when restoring older user rows. Point `FOURCMS_RECOVERY_STATE` to a dedicated writable directory with mode `0700` outside all web roots. Recovery sends mail only with a valid configuration.

Check delivery with the intended mail setup before enabling recovery. Require HTTPS for the recovery routes at the web server or trusted proxy. Configure the web server and upstream proxies to omit recovery query strings from logs and rate-limit recovery requests. The application throttles repeat mail per account. Existing sessions require a one-time sign-in after the session change is deployed.

Run the isolated mail check with `python3 -B dev/installer_smoke.py /path/to/4images1.11.zip --recovery`.
