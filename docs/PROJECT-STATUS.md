# Project status

[Deutsch](PROJECT-STATUS.de.md)

2026-12-03 · Local branch `suite` · [Handoff](HANDOFF.md)

## Delivered locally

- The 4images 1.11 archive and Git tag have been reconciled. The pristine ZIP remains the baseline and matches the recorded SHA-256. See [baseline details](UPSTREAM-BASELINE.md) and [the verified feature inventory](INVENTORY.md).
- Dedicated development stack with PHP, a local-only web port and project-scoped MariaDB 10.11.19. Docker's default address pool was exhausted. Compose uses a checked, explicit subnet instead. The DB has no host-published port. The active application is at [4cms localhost](http://4cms.localhost:8411/).
- Exact ZIP verification and private staging, with the original excluded from Git. The local patch manifests correct duplicate ports in 4images redirects and the PHP 8.6 constructor-return diagnostics in both database drivers, and use the correct GD encoder signature for GIF thumbnails and resizing. Dry-run checks the full batch first. Renames are atomic per file. A retry recognizes completed files and processes the remaining known pre-images.
- The legacy schema failed to create the MyISAM settings index under MariaDB's default `utf8mb4` (error 1071, 14 of 15 tables). The running reference database still uses `utf8mb3`. With a fresh test database, the original installer created all 15 tables and a synthetic administrator. The application returned gallery, search and ACP pages and authenticated that administrator under PHP 8.5.13.
- The version-bound fresh MySQLi schema explicitly uses `utf8mb4_unicode_520_ci` for all 15 tables. Only settings and users move to InnoDB with dynamic row format to keep both 255-character indexes intact. Session storage stays MEMORY. The MySQLi connection requests `utf8mb4` and stops on negotiation failure. The original seed data and configurable prefix are retained. The fresh schema removes the active session-variable table drop.

## Evidence and limits

- The original setup parser executed the new schema in disposable MariaDB 10.11.19 fixtures under PHP 8.4.28, 8.5.13 and 8.6.0 without diagnostics. A custom prefix, full index lengths, settings round-trip, and distinct supplementary characters in username and search-word comparisons were checked. The preexisting local site was checked separately. A full HTTP installation with the new schema and any migration of an existing database remain open.
- Host tooling observed includes Git, Python, Docker Compose 5.8.1, PHP 8.5.13 CLI, Chromium, Firefox, Composer, Node.js and npm. The initial QA uses Git, PHP, Docker, Python and Chromium. Independent subagents reviewed source observations, patch manifests and documentation. No native 4cms harness was present.
- All 76 PHP files of the patched baseline passed lint without diagnostics on PHP 8.4.28, 8.5.13 and 8.6.0. On all three runtimes, the empty gallery, search and ACP entry returned the expected markup and the installer redirected to the gallery after setup. Focused GD tests passed for GIF, JPEG and PNG thumbnails and in-place resize. This check covers synthetic static images. Uploads, transparency, animation and CAPTCHA remain open. Original code still applies its own narrower error-reporting policy in some paths.
- Chromium baseline screenshots at 1440 × 900 and 390 × 844 were inspected. The 960px original template visibly overflows the mobile viewport. Captures and text results are under `.local/evidence/`.
- Isolated network configuration, host restriction, MariaDB connectivity and denial of direct private files were checked. During the work a separate WSC QA stack stopped before the 4cms containers came up. Docker events showed its separate shutdown, and its services were not used for 4cms testing. Running CrozzTube container IDs and host port bindings matched.
- No production installer, data migration, updated UI, full diagnostic coverage or redistributable package is available yet. Full behavioral tests, browser coverage, restore drills, release checks and a rights decision remain open. See [architecture and roadmap](ARCHITECTURE.md).
