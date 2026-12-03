# Local integration from the original archive

[Deutsch](INTEGRATION.de.md)

Use PHP 8.4 or newer with the zip extension and the [verified 4images 1.11 archive](UPSTREAM-BASELINE.md). The command prepares a fresh file tree for the [browser setup](INSTALLATION.md). It requires temporary space for the extracted archive and the patch plan. It makes no database connection and leaves the running development gallery and its media alone.

```sh
php dev/integrate.php /path/to/4images1.11.zip --plan
php dev/integrate.php /path/to/4images1.11.zip --apply example-run1
php dev/integrate.php /path/to/4images1.11.zip --verify example-run1
```

- **Plan.** The command checks the original ZIP and all patch inputs, computes file hashes and prints the expected result as JSON. It uses a temporary private directory and removes it when the run finishes. Plan mode creates no project files.
- **Integrate.** The command applies and verifies the plan in a private staging directory on the same filesystem as the output. It publishes `.local/integrations/example-run1` after verification. The runnable file tree is the `site` subdirectory. Its sibling `integration.json` records the archive SHA-256, planned changes and resulting file inventory. Keep the parent owner-managed and reserve changes to it for integration commands while a run is active. Integration requests share a lock across the preparation and publication of their directories.
- **Verify.** The command re-derives the inventory from the verified ZIP and the current suite and compares the existing output. A repeated apply verifies and reuses an equivalent result. An existing target that differs stays in place. To integrate different inputs, choose a new output name. After browser setup writes `config.php` or the gallery starts storing user data, the output intentionally differs from this pristine file inventory.

Names have 1–63 characters and use lower-case ASCII letters, digits, underscores and hyphens, beginning with a letter or digit. Both `.local` and `.local/integrations` require owner-only access. A handled failure removes the current staging directory. A process killed during staging can leave a hidden `.fourcms-integrate-*` directory. Determine whether the owning process has exited before removing its staging files.

For a new installation, provide only the `site` directory to the web server in an isolated target environment, for example through a dedicated bind mount. Keep the private parent directories and the integration record outside the web root. A PHP worker running under a separate account needs access through the target environment. Then follow the installation guide. The command covers a fresh file integration from the original archive. Modernizing a running gallery, migrating an existing database, upgrading a configured instance and packaging a distribution have separate requirements.
