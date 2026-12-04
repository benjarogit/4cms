# 4cms local package rehearsal

[Deutsch](PACKAGE.de.md)

4cms is an unofficial community upgrade for 4images 1.11. This ZIP contains the integration tools, suite components and changes. The gallery application comes separately from the original 4images 1.11 ZIP or the pinned official GitHub download. This package is for local integration testing while publication rights remain under review. [Archive provenance](UPSTREAM-BASELINE.md) · [Component rights and notices](THIRD-PARTY-LICENSES.md)

For fresh setup, [prepare the original in the browser or on the command line](INTEGRATION.md). The browser route requires a manual document root switch before database setup.

Already have a gallery? [Preview file changes and rehearse recovery](UPDATING.md).

1. Extract the package into a private directory. Use PHP 8.4 or newer with the zip extension. [Integration guide](INTEGRATION.md)
2. Integrate the original local archive or use the pinned GitHub download, then use the browser installer once on the integrated gallery in an isolated hosting environment. [Installation guide](INSTALLATION.md)
3. Check `distribution.json` for the source commit, file digests and rights status. The changelog covers the project history. Its links to the project README, architecture, distribution workflow, status and demo documentation refer to the source checkout. [Changelog](../CHANGELOG.md)
