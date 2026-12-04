# Local integration from the original archive

[Deutsch](INTEGRATION.de.md)

Use PHP 8.4 or newer with the zip extension and the [verified 4images 1.11 archive](UPSTREAM-BASELINE.md). Integration prepares a fresh file tree for the [browser setup](INSTALLATION.md). It requires temporary space for the extracted archive and the patch plan. It makes no database connection and leaves the running development gallery and its media alone.

The verified archive is the input, without a prior installation step. Integration extracts it into one private staging tree, replaces or adds files at their intended paths and publishes that same tree as the single gallery. The archive and the 4cms package stay outside the web root.

Already have a gallery? [Preview file changes and rehearse recovery](UPDATING.md).

## Prepare a fresh gallery in the browser

Use this route if you can change the web server document root. For an installed gallery choose **Review an existing gallery** instead and follow the [update guide](UPDATING.md). Back up files, media and the database and check that you can restore them before switching.

Before uploading the original 4images 1.11 ZIP, the wizard checks PHP limits for both fresh installations and comparisons with existing galleries. If uploads are disabled or the limit is clearly too small, the wizard hides the upload form. The underlined link to the server archive preserves the language and installation route. If limits are unknown or leave little room for form fields, upload stays available with a higher contrast warning. The web server may impose a lower limit.

1. Extract the suite privately. Keep the code read-only. Create `.local` with mode `0700` for the dedicated PHP account. Enable PHP sessions and ZIP. For uploads enable `file_uploads` and allow at least `2M` for uploads and `4M` for POST.
2. Generate a key with `openssl rand -hex 32`. Store the 64 hex characters in a private file outside both web roots and the integration directory. Allow PHP to read it with mode `0600` or a dedicated group and `0640`. Set **FOURCMS_SETUP_KEY_FILE** to its absolute path for both steps.
3. Temporarily serve only `dev/browser` over HTTPS. Keep the package and private directories inaccessible through other hosts and aliases. Open `/index.php` and choose **New gallery**. Upload the unchanged ZIP, place it privately at `.local/4images1.11.zip`, or use PHP cURL to fetch the pinned official GitHub revision. Arbitrary URLs are unsupported. Enter the key and confirm the backup notice.
4. Check the result in `.local/integrations/browser/integration.json`. After a timeout inspect the destination first. HTTP 409 means occupied, with no verification or replacement. Check configuration status. For a pristine result you can rerun `php dev/integrate.php /path/to/4images1.11.zip --verify browser` as the same account. For GitHub replace the ZIP argument with `--from-github`. Preserve uncertain results for inspection.
5. Disable the temporary endpoint. Serve or mount only `.local/integrations/browser/site`, keeping its parents private. Check static file access and the permissions in the [installation guide](INSTALLATION.md). Open `/install.php` with the same key to set up the database and administrator. Remove the key after setup.

## Prepare files on the command line

```sh
php dev/integrate.php /path/to/4images1.11.zip --plan
php dev/integrate.php /path/to/4images1.11.zip --apply example-run1
php dev/integrate.php /path/to/4images1.11.zip --verify example-run1
```

The CLI can also fetch the separately hosted, pinned 4images 1.11 GitHub snapshot. This option needs PHP cURL as well as ZIP.

```sh
php dev/integrate.php --from-github --apply github-run1
php dev/integrate.php --from-github --verify github-run1
```

The download uses the official repository at a fixed commit. 4cms checks the complete file and directory inventory against the verified vendor ZIP before extraction. Using the local ZIP remains the offline option. For a named integration, use the same source option when verifying or repeating it so the recorded provenance matches. Keep any local archive outside the public web root. The GitHub option is for fresh `--plan`, `--apply` and `--verify` only. Existing-site commands use the original local ZIP. [4images release v1.11.0](https://github.com/4images/4images/releases/tag/v1.11.0)

- **Plan.** The command checks the original ZIP and all patch inputs, computes file hashes and prints the expected result as JSON. It uses a temporary private directory and removes it when the run finishes. Plan mode creates no project files.
- **Integrate.** The command applies and verifies the plan in a private staging directory on the same filesystem as the output. It publishes `.local/integrations/example-run1` after verification. The runnable file tree is the `site` subdirectory. Its sibling `integration.json` records the archive SHA-256, planned changes and resulting file inventory. Keep the parent owner-managed and reserve changes to it for integration commands while a run is active. Integration requests share a lock across the preparation and publication of their directories.
- **Verify.** The command re-derives the inventory from the verified ZIP and the current suite and compares the existing output. A repeated apply verifies and reuses an equivalent result. An existing target that differs stays in place. To integrate different inputs, choose a new output name. After browser setup writes `config.php` or the gallery starts storing user data, the output intentionally differs from this pristine file inventory.

Names have 1–63 characters and use lower-case ASCII letters, digits, underscores and hyphens, beginning with a letter or digit. Both `.local` and `.local/integrations` require owner-only access. A handled failure removes the current staging directory. A process killed during staging can leave a hidden `.fourcms-integrate-*` directory. Determine whether the owning process has exited before removing its staging files.

For a new installation, provide only the `site` directory to the web server in an isolated target environment, for example through a dedicated bind mount. Keep the private parent directories and the integration record outside the web root. A PHP worker running under a separate account needs access through the target environment. Then follow the installation guide. The command covers a fresh file integration from the original archive. Modernizing a running gallery, migrating an existing database, upgrading a configured instance and packaging a distribution have separate requirements.

## Keep local template changes across updates

1. Back up the original file and keep your edits under version control outside the web root. The confirmation creates no backup. The comparison shows source only. Check the rendered gallery separately.
2. Use the ACP for UTF-8 files up to 2 MiB with consistent line endings. Browser line breaks and multipart framing can require a POST limit above 4 MiB. Edit other formats offline. Keep read-only deployments locked down. Saving requires a writable file and directory and disabled template PHP execution. Protected notices remain read-only.
3. Coordinate external editors. Replacement preserves owner, group and ordinary permission bits, but writers ignoring advisory locks can race it. Manage files with ACLs or extended attributes offline.
4. Before updating, compare the previous base, your edits and the incoming version separately. A managed file with local edits can fail preflight. Resolve the difference in staging without bypassing digest checks. Test the affected pages, media and languages before activation. Keep a verified restore point including custom files.

## Development utilities for existing galleries

The following tools provide the local file checks, staging and recovery steps for an existing 4images 1.11 gallery. Clean recovery has been rehearsed with synthetic data. Verify backups and test the actual configuration and data separately for each deployment.

## File preflight for an existing gallery

Run the preflight against a stable local 4images or 4cms directory. Supply its real path and keep the system temporary directory outside it. Check the directory during a maintenance window or use an unchanged snapshot.

```sh
php dev/integrate.php /path/to/4images1.11.zip --inspect-existing /path/to/gallery
```

The JSON report identifies the verified original ZIP and the expected suite tree by SHA-256. It lists known files from the original archive and suite. Each file has a state, and `counts` summarizes the results.

- `original`, `current` and `recognized-preimage` identify exact byte matches to the tested original, current suite output or an input digest listed in a patch manifest.
- `suite-file-absent` identifies an addition missing from the inspected site. With a readable regular `config.php`, `installer-removed` and `optional-file-absent` record removed installer and update scripts, documentation or default SQL templates permitted by the original setup instructions.
- `missing`, `modified`, `unsafe` and `unavailable` identify conflicts such as absent originals, local edits, symbolic links or unreadable paths. An unsafe or unreadable configuration path also counts as a conflict. The command exits with status 1 when it reports conflicts, and status 0 if the checked paths have none.

The command writes nothing to the inspected site and reports whether its configuration file is absent, readable or unsafe. The readable state confirms only the presence of a regular readable file. The report lists the excluded scope in `notInspected`, including media directories, untracked paths, the database and configuration contents. A conflict-free report only describes the files checked at that moment. Applying an update still requires a verified backup and a migration and recovery procedure.

## Stage and verify existing-site file changes

```sh
php dev/integrate.php /path/to/4images1.11.zip --stage-existing /path/to/gallery modernization-run1
php dev/integrate.php /path/to/4images1.11.zip --verify-existing /path/to/gallery modernization-run1
```

Staging requires a readable regular `config.php`, a stable source tree and a conflict-free file preflight. Use the actual source path. Keep temporary storage and `.local/updates` physically separate from the source, including behind bind mounts. Keep `.local` and `.local/updates` private and under the owner's control.

The command publishes `.local/updates/modernization-run1` after verification. Its `payload` contains only files to add or replace for this source. Files already current and previously removed setup files covered by the preflight require no operation. An up-to-date source can produce an empty payload. The sibling `integration.json` binds the plan to the source directory identity, inspected file state, original archive and expected suite tree. Each replacement records the verified starting and target hash. An addition records an absent starting file.

Verification repeats the file preflight and compares both the receipt and payload against the newly derived result. Repeating staging with the same name verifies and reuses an equivalent result. If the source state or payload changes, the existing result stays in place. Choose a new name for a new plan. A killed process may leave a hidden `.fourcms-stage-*` directory. Determine whether its process has exited before removing it.

Staging creates a private file payload. The source remains in place. Live activation requires separate verified backups, database and configuration checks, and recovery procedures. Keep the staging area outside web roots and deployment aliases.

## Create and verify a file checkpoint before activation

```sh
php dev/integrate.php /path/to/4images1.11.zip --checkpoint-existing /path/to/gallery modernization-run1
php dev/integrate.php /path/to/4images1.11.zip --verify-checkpoint /path/to/gallery modernization-run1
```

Use the same source and name as the staged update. Both commands recheck the pre-update source and the staged payload. Staging and checkpoint creation share the update lock. The source must stay unchanged throughout the run.

The checkpoint is saved alongside the staging result in `.local/updates/modernization-run1.checkpoint`. The `originals` directory contains the pre-update bytes for replacements. The receipt binds the checkpoint to the staged receipt by SHA-256 and records the original mode, numeric owner and group for each replaced file. It records an absent starting file for an intended addition. If the checkpoint already exists, a repeated command verifies it. A changed input, payload, checkpoint or recorded source-file metadata prevents reuse and leaves the existing checkpoint in place. Publication requires a local filesystem that supports synchronizing files and directories. The command synchronizes the files and directory entries before reporting successful creation.

This checkpoint covers only the managed files in the staged update. Keep it private with the staging result. Retain the separate database and media recovery pair, configuration and deployment backups. Checkpoint verification uses the pre-update state. A newly created checkpoint records mode `0644` and the target parent directory's numeric owner and group for additions.

## Inspect an interrupted file update

```sh
php dev/integrate.php /path/to/4images1.11.zip --inspect-recovery /path/to/gallery modernization-run1
```

Use the original source directory, the same archive and suite file tree, and the staging name with its paired checkpoint. Keep the installation stable throughout the inspection. The command checks the two receipts and the hashes of the staged and backed-up files. If the reconstructed pre-update state matches the recorded snapshot, it also verifies the completeness of the file plan.

The JSON report lists the state of each planned file. `before` means the checked starting version is present or an intended addition is still absent. `after` means the file matches the staged version and any mode, owner and group recorded for that file. `unexpected` includes unknown bytes or a missing or unsafe path. `metadata-conflict` identifies a file whose bytes match but whose recorded mode, owner or group differs from the checkpoint. `otherInspectedFilesMatch` compares the remaining inspected file state and the configuration file's presence and type with the pre-update report.

A mix of `before` and `after` is a recognized interrupted state. Unexpected states, metadata conflicts or differences elsewhere in the checked scope produce a JSON conflict report and exit status 1. An invalid or incomplete artifact pair produces an error before a report is issued. This is a read-only diagnosis. It neither activates an update nor restores files. The reported exclusions still apply to the database, media, untracked paths and configuration contents.

## Activate or roll back the managed files

```sh
php dev/integrate.php /path/to/4images1.11.zip --activate-existing /path/to/gallery modernization-run1
php dev/integrate.php /path/to/4images1.11.zip --rollback-existing /path/to/gallery modernization-run1
```

In a maintenance window, stop requests and other writes to the site, including other deployments, and keep the mounts stable. Preserve verified database, media, configuration and deployment backups. Use the same CLI checkout, site and artifact pair throughout the operation. Placement of the private artifact directory outside web roots and all public aliases is required. Target directories with pending writes must share a writable Linux mount with the artifact directory. The command verifies this with a hard-link probe.

Activation installs the validated staged files. Rollback restores the backed-up originals and removes only additions matching the verified target bytes and metadata. Replacements retain the recorded Unix mode, numeric owner and group. The command creates new file inodes. Deployments that depend on file-specific POSIX ACLs, extended attributes or hard-link relationships need a separate file activation method. Checkpoints from before addition metadata was recorded still support inspection. When the plan includes additions, either write command requires a checkpoint made with the current CLI. Stage the pre-update source under a new name to create one.

Both operations hold an exclusive artifact lock, check the suite and source under that lock, verify the result and report the changed file count. They publish each file atomically. An interruption can leave a mixture of starting and target versions. Inspect that state and then repeat activation or run rollback. A conflict in the initial check stops the command before any managed files change. A later write error can leave part of the update applied. A killed process can leave empty `.fourcms-mount-*` test files in a checked directory or private `.fourcms-live-*` files in the artifact directory. Determine whether the process has exited before removing them. The file commands are one part of a deployment. Site-specific database work and service checks remain separate.
