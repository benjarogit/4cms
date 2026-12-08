# Rehearse an update to an installed gallery

> **Historical state.** Since 7 December 2026 4cms targets fresh installations only. It does not take over existing data, and backward compatibility or database migration is not part of the scope. This section remains as evidence of earlier checks and will be removed in a separate cleanup. [Scope decision](HANDOFF.md#scope-decision--7-december-2026)

[Deutsch](UPDATING.de.md) · [Integration commands](INTEGRATION.md) · [Changes](../CHANGELOG.md)

**Development status.** Use an isolated test installation. The tools cover managed files. Production upgrades, automatic merging of customizations and database conversion for arbitrary modified galleries remain unsupported.

For a new gallery, follow [fresh integration](INTEGRATION.md) and run setup once. For an installed 4images 1.11 or 4cms gallery, keep the existing configuration. Never run fresh setup against its database. Both routes require the original application. The existing-site tools use the [verified local 1.11 ZIP](UPSTREAM-BASELINE.md) to reconstruct expected files privately. Only additions and replacements enter the update payload. The gallery needs no second running installation.

## 1. Establish a restore point

Record the installed revision, PHP version, active templates and extensions. Stop writes while taking a consistent backup of the database, original media, thumbnails, pending uploads, configuration, code and deployment settings. Keep it private. Restore it in isolation and verify login, nested categories, restricted images and downloads. Disconnect outgoing mail and scheduled jobs from production. Stop if restoration fails.

Keep the exact original archive and, for an existing 4cms installation, the previous suite package with its digest. Record removed setup files and preserve local changes separately. Test recovery in an empty environment without access to the previous site or update directory. Recreate database accounts and grants, restore the matching SQL and media, then verify the configuration, file inventory and permissions before serving requests. Check ownership, ACLs, external storage and service settings separately.

File rollback leaves database writes intact. For example, a login after activation can change the stored password format. Returning to the old code alone may then prevent sign-in. Rehearse restoring the matching database before allowing writes. If writes resumed, preserve newer uploads and records and plan reconciliation before restoring an older snapshot.

## 2. Preview without changing the gallery

### Optional browser comparison

The temporary wizard shows the same paths and counts as `--plan-existing`. Go straight to the command line if you cannot configure the web server for this step.

1. Use a stable isolated restore. Give the PHP account read-only access there. Keep the package, temporary space, upload directory, PHP sessions, logs and key outside the gallery and public directories.
2. Configure HTTPS, PHP 8.4 or newer, ZIP, sessions and the private setup key as described in the [integration guide](INTEGRATION.md). Temporarily serve only `dev/browser`. Never switch the document root to the restore for this check.
3. Set **FOURCMS_EXISTING_SITE** in the PHP process environment to the absolute restore directory without symbolic links. For example, use `env[FOURCMS_EXISTING_SITE] = /srv/test-gallery` in a dedicated PHP-FPM pool and reload the pool configuration. Form fields and URL parameters cannot set the target.
4. Choose **Review an existing gallery**. Upload the unchanged original ZIP or place it privately at `.local/4images1.11.zip`. Enter the setup key, confirm the tested backup and select **Compare files**. The wizard reconstructs the reference temporarily. It never executes the gallery configuration or creates an update or checkpoint.
5. Resolve all listed conflicts. Even with zero proposed changes, review configuration values, database, media and extra files separately. Close temporary access and remove the associated environment settings after inspection. Use the CLI report below for digests and subsequent steps. Skip fresh setup.

### Command-line comparison before staging

Run from the incoming suite directory with PHP 8.4 or newer and ZIP support. Substitute the real paths below. Keep the suite, archive and temporary storage outside the gallery and public aliases. Use a stable restored site.

```sh
php dev/integrate.php /private/4images1.11.zip --plan-existing /srv/test-gallery
```

The command needs temporary space to reconstruct the reference tree. It creates no update directory. Check the exit status and the complete JSON together.

- **0** means no blocked paths. Compare the counts for additions and replacements. With both at zero, no managed file change is proposed.
- **1** means stop. A complete report lists blocking paths. Any remaining changes are provisional. An archive, filesystem or output error can leave no usable report. Check stderr and repeat after correction.
- **2** means the arguments need correction.

Each proposed change has an operation and SHA-256 digests. An addition has a null starting digest. The report excludes configuration contents, untracked files, database and media as listed in `notInspected`. It does not establish database compatibility, available disk space or activation permissions. Use `--inspect-existing` for the full inventory of checked paths.

## 3. Resolve differences

- If `config.php` is absent or inaccessible, check the selected directory and the restored installation. Never fabricate a configuration to pass the check.
- For `missing`, `unsafe`, `unavailable` or `invalid-parent`, inspect the restored file, directory and permissions. Check the backup before repairing anything.
- For `modified`, preserve the local file. Compare it with the previous base and the incoming version. For example, a locally edited `templates/default_960px/details.html` can block an update that also replaces the gallery stylesheet. Rehearse with the recognized base in isolation and port the customization separately. Record it for future updates. Keep the deployment on hold if the merge is unresolved.

Repeat the preview. Never whitelist an unknown digest just to clear a conflict.

## 4. Rehearse activation and recovery

Follow the [integration procedure](INTEGRATION.md) for exact commands and filesystem requirements. Keep requests and other writers stopped during changes.

1. Stage under a new name and verify. Compare the receipt's changes with the preview. Staging repeats inspection and checks private artifact placement. A changed source needs a fresh review.
2. Create and verify the file checkpoint. Keep the same CLI revision, archive, site path and artifact pair. The checkpoint covers managed changes only.
3. Activate in isolation. Inspect recovery state. Defer local edits until after the rollback rehearsal. Check the gallery and ACP, guest and member access, uploads, comments, themes and custom templates. Record any separate data or configuration work.
4. Rehearse rollback on the unmodified activation result. Verify the starting state, repeat activation and test the merged customizations. After interruption, inspect recovery first. Mixed starting and target files can be resumed or rolled back if recognized. Stop on unknown content or metadata. Later custom edits may also block file rollback. Restore the full consistent backup when file rollback cannot recover the complete site.

Keep test results and the restore point. A successful file rehearsal alone cannot authorize production deployment.

## Central image tags

Fresh installations create the tag schema during setup. To rehearse adoption for an existing 4cms development database, stop its writers and restore a verified database backup into a separate private database. The restored database must use the 4cms Unicode schema. For the audited utf8mb3 baseline, the development checkout provides migration 001 in `dev/migrations/001-utf8mb4.php` and a rehearsal in `dev/migration_smoke.py`. Run migration 001 on a separate candidate and point the migration 002 configuration to that candidate.

```sh
php dev/migrations/002-tags.php --check /private/candidate/config.php
php dev/migrations/002-tags.php --apply /private/candidate/config.php
```

The migration creates association tables, foreign keys and triggers and converts the affected media and index tables to InnoDB. The migration account needs permission to create and alter the tables and create triggers. The read-only check validates the starting schema. Recheck and repeat the same command after an interruption. The database journal records completed batches. Verify library and pending tag assignments and rehearse a full restore that includes triggers. The file checkpoint covers the suite files. Keep the matching database backup for recovery from schema changes.

A full ACP archive includes the tag catalogue and both association tables. A complete restore preserves tag IDs, assignment order and archived sequence counters. For a media-only partial restore, 4cms rebuilds that table's assignments. If the partial archive cannot preserve an archived sequence or also contains other nontransactional tables, restore the complete media and tag family together.

Existing installations with central tags can rerun the updated migration 002 to enable synonyms. It adds a nullable main-tag reference to the existing catalogue and leaves existing tag IDs and assignments intact. A complete ACP restore accepts pre-synonym backups and gives their tags no synonym relationship. Keep the paired file and database checkpoint for rollback.

## Page search and sharing metadata

Fresh setup already includes the five Page metadata columns. For an existing installation, back up the database, stop application writes and run the [migration](../dev/migrations/004-pages-meta.php) with `--check` and then `--apply`. Use the private current configuration path as the second argument and run the command from the extracted suite, outside the web root, with PHP CLI and MySQLi.

```sh
php dev/migrations/004-pages-meta.php --check /private/current/config.php
php dev/migrations/004-pages-meta.php --apply /private/current/config.php
```

The migration only adds missing `page_meta_title_en`, `page_meta_description_en`, `page_meta_title_de`, `page_meta_description_de` and `page_social_image` columns with empty defaults; existing Page rows and content are preserved. It can resume after adding only some columns. After applying the suite files, open a Page in the ACP, fill the optional search and sharing fields, save, reopen and check the public page source for the description, canonical URL, Open Graph and Twitter data. Rollback uses the paired pre-update file and database backups.

## Enable image credits

Fresh setup already includes the two image credit columns. For an existing installation, back up the database, stop application writes and run the [migration](../dev/migrations/003-image-credit.php) with `--check` and then `--apply`. Use the private current configuration path as the second argument. Run the command from the extracted suite, outside the web root, with PHP CLI and MySQLi. The migration can safely resume after it adds only one of the two columns. Existing rows start without approval and can be reviewed in the ACP image editor. Apply the changed files with the normal update plan and verify the detail view. Rollback uses the paired pre-update file and database backups.
