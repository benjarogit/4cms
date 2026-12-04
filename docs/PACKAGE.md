# 4cms local package rehearsal

[Deutsch](PACKAGE.de.md)

4cms is an unofficial community upgrade for 4images 1.11. This ZIP contains the integration tools, suite components and changes. The gallery application comes separately from the original 4images 1.11 ZIP or the pinned official GitHub download. This package is for local integration testing while publication rights remain under review. [Archive provenance](UPSTREAM-BASELINE.md) · [Component rights and notices](THIRD-PARTY-LICENSES.md)

## Before running anything

Compare the SHA-256 of the complete 4cms ZIP with a trusted value obtained independently for this exact build. Stop on a mismatch. Extract into a new private directory outside the web root. From that directory, check all listed files including `distribution.json` before running any scripts. On GNU/Linux use

```sh
sha256sum --check --strict SHA256SUMS
```

Stop on any error and recheck the package. The list detects missing or changed entries. It ignores extra files. The separately checked ZIP digest covers the list itself. Both routes need PHP 8.4 or newer with ZIP support.

## New gallery

[Prepare the original in the browser or on the command line](INTEGRATION.md) using the local original archive or the pinned GitHub download. For browser preparation, switch the document root to the integrated gallery afterwards. Run the [setup wizard](INSTALLATION.md) once in an isolated environment.

## Installed gallery

Back up the database, media, configuration and files and test restoration. Work on an isolated restore first. Keep the configuration and skip fresh setup. The browser wizard offers a read-only file comparison against a server-selected restore. Activation and rollback use the command line. [Use the original archive to preview changes, resolve local differences and rehearse activation and rollback](UPDATING.md).

## Package details

`distribution.json` records the source commit, file digests and rights status. The [changelog](../CHANGELOG.md) covers project history. Links to the project README, architecture, distribution workflow, status and demo documentation refer to the source checkout.
