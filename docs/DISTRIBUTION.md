# Local distribution rehearsal

[Deutsch](DISTRIBUTION.de.md)

The local rehearsal ZIP is built from a single Git commit. It contains the suite files needed for a fresh integration, setup documentation, built assets and notices. The original is acquired separately as the verified 4images 1.11 ZIP or by the pinned GitHub download. This package supports a fresh gallery. The rehearsal is for internal integration testing, with publication rights still under review. [Integration guide](INTEGRATION.md) · [Component rights](THIRD-PARTY-LICENSES.md)

## Build and verify

Run these commands from the suite checkout with Python 3.12 or newer and Git. The resulting ZIP uses the existing PHP integration entry point.

```sh
python3 -B dev/package.py inventory
python3 -B dev/package.py build rehearsal-run1
python3 -B dev/package.py verify rehearsal-run1
python3 -B dev/tests/distribution.py /path/to/4images1.11.zip
```

All commands use `HEAD` by default. To reproduce an older rehearsal, pass its commit with `--revision`. The output is stored under `.local/packages`. An existing ZIP is reused when its bytes are identical. A conflicting ZIP stays in place. The file policy comes from the same commit as the packaged files. It lists exact paths. Every patch manifest, asset and shared replacement fragment used by the integration must be covered.

The ZIP uses sorted entries and fixed timestamps and modes. `distribution.json` records the suite commit, the expected original archive, the package role and review status per file, the source Git blob and SHA-256. The JSON manifest lists the payload files. The command separately reports the whole ZIP checksum. The package excludes the original archive, the integrated site, local data and configuration, and sample or development fixtures.

The distribution test unpacks the rehearsal into a fresh temporary tree, integrates the original archive with the packaged scripts, and compares the resulting verification record with a separate integration from the pinned suite. The rehearsal carries no publication approval. Review the named source commit and every exact payload file, including patch context and notices, before any public release.
