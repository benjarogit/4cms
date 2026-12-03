# 4cms

4cms is an unofficial modernization suite for the separately acquired 4images 1.11 gallery. This repository is in development. It contains the suite's local baseline tools and project documentation.

[Deutsch](README.de.md) · [Inventory](docs/INVENTORY.md) · [Architecture and roadmap](docs/ARCHITECTURE.md) · [Status](docs/PROJECT-STATUS.md) · [Changelog](CHANGELOG.md)

## Local baseline

Use PHP 8.4 or newer with the zip extension and Docker Compose. The web runtime needs Argon2id support for password writes. Supply the original 1.11 ZIP identified in [the baseline record](docs/UPSTREAM-BASELINE.md).

```sh
php dev/prepare.php /path/to/4images1.11.zip --verify
php dev/prepare.php /path/to/4images1.11.zip
php dev/patch.php
php dev/patch.php --apply
docker compose up --build --wait
```

Open [the local baseline](http://4cms.localhost:8411/) at port 8411. Compose uses a private MariaDB with its own volume and a server default of `utf8mb3` and keeps the original files in a read-only web mount. The installer uses database host `database`, database and user `fourcms`, and the generated local application password in `.local/compose.env`. The container cache is writable and temporary. Uploads and template editing are pending. The original installer can offer a configuration download because the web mount is read-only. Treat any downloaded configuration as a secret. The status document records which application flows have been verified.

The [local administration](http://4cms.localhost:8411/admin/index.php) uses direct page navigation and a locally served Tabler stylesheet. Its menu collapses on narrow screens. The theme follows the browser preference until you choose a light or dark appearance for the current tab.

`docker compose down` stops the 4cms services and retains the project data volume. A normal restart reuses the same generated credentials. Inspect application diagnostics with `docker compose logs web`.

On an empty 4cms database, run `python3 dev/baseline_smoke.py` with Python 3 to drive the original setup with synthetic credentials and check ACP login. The private file `.local/baseline-admin.txt` then holds the local administrator credentials. The check stops on a populated schema or existing configuration. The development stack uses a verified dedicated subnet, `10.253.113.0/28` by default. On another host with an overlap, set `FOURCMS_SUBNET` for Compose.

## Development checks

```sh
python3 dev/tests/integration.py /path/to/4images1.11.zip
docker compose exec -T -w /var/www/html web php -d error_reporting=-1 < dev/tests/media.php
bash dev/tests/fresh-schema.sh
python3 -B dev/installer_smoke.py /path/to/4images1.11.zip
python3 -B dev/media_snapshot_smoke.py
python3 -B dev/migration_smoke.py /path/to/4images1.11.zip
```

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
