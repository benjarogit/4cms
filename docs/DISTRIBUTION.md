# Local distribution rehearsal

[Deutsch](DISTRIBUTION.de.md)

The local rehearsal ZIP is built from a single Git commit. It contains the suite files needed for a fresh integration, setup documentation, built assets and notices. The original is acquired separately as the verified 4images 1.11 ZIP or by the pinned GitHub download. The [package guide](PACKAGE.md) separates fresh setup from an installed-gallery file update. The rehearsal is for internal integration testing, with publication rights still under review. [Integration guide](INTEGRATION.md) · [Component rights](THIRD-PARTY-LICENSES.md)

## Build and verify

Run these commands from the suite checkout with Python 3.12 or newer and Git (the test also uses PHP with ZIP support and GNU sha256sum). The resulting ZIP uses the existing PHP integration entry point.

```sh
python3 -B dev/package.py inventory
python3 -B dev/package.py build rehearsal-run1
python3 -B dev/package.py verify rehearsal-run1
python3 -B dev/tests/distribution.py /path/to/4images1.11.zip
```

All commands use `HEAD` by default. To reproduce an older rehearsal, pass its commit with `--revision`. The output is stored under `.local/packages`. An existing ZIP is reused when its bytes are identical. A conflicting ZIP stays in place. The file policy comes from the same commit as the packaged files. It lists exact paths. Every patch manifest, asset and shared replacement fragment used by the integration must be covered.

The ZIP uses sorted entries and fixed timestamps and modes. `distribution.json` records the suite commit, the expected original archive, the package role and review status per file, the source Git blob and SHA-256. The JSON manifest lists the payload files. The command separately reports the whole ZIP checksum. The package excludes the original archive, the integrated site, local data and configuration, and sample or development fixtures.

The distribution test unpacks the rehearsal into a fresh temporary tree, integrates the original archive with the packaged scripts, and compares the resulting verification record with a separate integration from the pinned suite. The rehearsal carries no publication approval. Review the named source commit and every exact payload file, including patch context and notices, before any public release.

File policy version 3 adds `SHA256SUMS` covering every payload file and the manifest. Keep the ZIP digest printed by the build separately. For historical revisions with paths excluded by current policy, use the corresponding reviewed builder in isolation.

The test also exercises missing and altered files. For packages with an update guide it prepares a second original installation with synthetic configuration. It compares staged scope to the preview, every activated file to fresh integration with explicit local exceptions, and restored files and modes to the starting inventory. Database and running web behaviour need separate checks.

## Exercise the actual ZIP with a database

Use Docker Compose, a locally available project web image and the test dependencies in the [project README](../README.md). Build `rehearsal-run1` from the selected commit first. Set `original` to the verified original ZIP, `revision` to the incoming commit and `previous` to a trusted earlier suite revision with recognized changes.

```sh
set -- --package .local/packages/rehearsal-run1.zip --package-revision "$revision"
python3 -B dev/installer_smoke.py "$original" "$@" --read-only --recovery
python3 -B dev/existing_upgrade_smoke.py "$original" "$@"
python3 -B dev/existing_upgrade_smoke.py "$original" "$@" --previous-revision "$previous"
```

The tests compare the supplied ZIP byte for byte with the selected build before using its integration tools. The first command after `set` exercises fresh setup. The other two start from stock 1.11 and the previous suite respectively. They rehearse activation, rollback and restoration on a new database server using disposable fixtures. Host PHP runs the integration commands. Repeat with `--php-image` for each supported web runtime. Test real customizations separately on a private restore.
