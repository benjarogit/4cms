# Architecture and roadmap

[Deutsch](ARCHITECTURE.de.md)

## Target integration boundary

4cms owns the versioned integration runner, independently authored components and three asset bundles. Start with a recognized 4images input, prepare changes outside the public web root, and publish the verified installation locally. Its web-facing areas are the Flowbite gallery, Tabler ACP and Tabler setup. Render PHP templates on the server and progressively enhance with locally built CSS and JavaScript. Keep the 4images branding, copyrights, existing routes and gallery semantics. Use existing data and template interfaces until tests establish a compatible replacement. Bootstrap and Tailwind are built and loaded in separate areas.

Keep the application, suite version, component manifest and schema version independently identifiable. Represent mandatory changes as an ordered set with explicit prerequisite versions. Introduce a module registry when the first independently installed extension requires it. Security and compatibility changes form part of the installed base.

## Patch and installer lifecycle

- Recognize an exact release ZIP or verify managed files in a supported existing tree. Compare hashes against known source and target states. Treat configuration, user media, cache and original/custom templates according to explicit preservation rules. Stop before changing unknown managed files.
- Keep dry runs read-only and report each affected file, required migration and risk. Stage file changes before activation. Bind a confirmed plan to the checked input and hold an installation lock across execution and validation. A same-version repeat can succeed only when the expected state is already verified.
- Keep the installer access token and run state outside the public web root, use short-lived sessions and CSRF validation, and redact secrets from status and logs. Apply steps sequentially and persist verifiable checkpoints. Validate system, archive, database, config and permissions before first mutation. Require authorization for an existing installation. Fetch remote packages only if a future authenticated update channel provides signature and compatibility verification.
- Securely extract valid archives with path confinement, file type and size budgets. The local baseline's first stage accepts one exact audited ZIP. Support for other archive layouts requires new validators and tests.
- Finalize a version only after file and schema verification. Prevent concurrent changes and maintain a backed-up recovery journal outside the web root. An interrupted filesystem update and an interrupted database migration require separate recovery decisions.
- Provide the requested setup sequence in the web wizard with a mode-specific form for fresh install, modernization, update or recovery. Report actual progress, keep entered secrets server-side, validate the result and deactivate the web entry point when complete.

## Data and application security

Use [OWASP ASVS](https://owasp.org/projects/asvs/) as the verification baseline. Prioritize install/update authorization, media uploads, ACP authorization and credential persistence.

- Define an allowlisted server-side authorization policy per resource and action. Centralize state-change and CSRF checks. Secure the session cookie, rotate session identifiers at login and privilege changes, and use short-lived, revocable persistent-login tokens. Verify legacy password formats and rehash with PHP's password API after successful login. Use a compare-and-set write to preserve concurrent password changes.
- Introduce prepared statements per query path. Keep dynamic identifiers behind explicit allowlists. Guard configuration, logs and errors against accidental exposure. Escape untrusted output by HTML, attribute, URL and JSON context and avoid executable template constructs.
- Store writable media outside executable paths. Validate actual format and content independently of client headers, limit input and decoded image size, generate thumbnails under resource limits and reject ambiguous paths. Protect media access according to category permissions.
- For database migrations, inventory charset, collation, keys, row counts, media and representative synthetic content values before changes. Verify Unicode conversion and check for uniqueness collisions. Preserve legacy IDs, permission relationships and content. MyISAM and DDL require an actual restore plan for database and files. Only claim upgrade support after success, interruption and full restore tests on synthetic datasets. Keep derived indexes rebuildable.

## Distribution and dependencies

Create an explicit package inclusion list of approved suite components, built assets, integration and migration instructions, manifest, third-party notices and digests. Build it from a clean suite checkout. Independently inspect and test the resulting archive against separately supplied 4images. Publish only after rights review and owner approval.

Maintain an inventory of approved assets and licenses at the pinned-version level. Review original-code transformations individually, including patch context and templates. Keep the ZIP, integrated tree, bundled original fonts, credentials, test data and build-only dependencies out of the release. Package rights and GitHub history are separate concerns. The existing public fork retains original history. Maintaining a local suite branch keeps development possible while rights and the public repository structure are resolved. An approved history-independent publication destination or permission for the existing fork requires an owner decision.

Tabler and Tabler Icons, Flowbite Community, Bootstrap and Tailwind are designated UI inputs. Pin and review their dependency licenses before adoption. See [third-party components and rights](THIRD-PARTY-LICENSES.md). Evaluate Alba as an installer implementation candidate and WoltLab 6.3 as a UX reference. Use the existing PHP architecture and select additional dependencies only when required. Classic hosting needs PHP with the selected extensions and a supported SQL server. Bundled assets remove the need for Node.js, npm and Composer at installation.

Preserve the complete feature set and existing data. Modernize information architecture, navigation, page layout and workflows around the needs of image collections and administration. Give the Tabler administration and the Flowbite gallery each an explicit System, Light and Dark choice. System follows the operating-system preference.

Use the owner’s CrozzTube design as a visual reference for color, typography and spacing. Adapt those choices independently to a media-first public gallery and to an administration area for frequent editing and review. Use WoltLab as an additional reference for the organization of administration workflows. Evaluate any asset proposed for reuse against the distribution file list and its own licence.

Use the [AnkerGames start page](https://ankergames.net/) as a reference for the public home page’s content order. 4cms leads with a visible gallery image, then discovery, the image grid and categories. CrozzTube remains the reference for the visual language across the public gallery and administration.

## Prioritized delivery

The supported starting point is the separately obtained, verified 4images 1.11 archive. The suite integrates it before browser setup creates a fresh gallery. Older archives and automatic migration of customised installations are outside this support scope. Prior migration and file-recovery experiments remain in the checkout for development.

1. **Baseline and isolation.** Reproduce the upstream ZIP, maintain the file inventory, run PHP diagnostics and record actual results. Keep the reference installation separated from suite source.
2. **Core and integration.** Expand the verified patch model across bootstrap, diagnostics, media, database and authentication. Add per-operation regressions, conflict detection, safe recovery and independent review. Capture original behavior on synthetic data before revising it.
3. **Fresh setup.** Verify the complete path from the supported archive through integration, browser setup, and the first gallery and administrator requests.
4. **Administration.** Replace frames with a shared Tabler shell. Port actions and check authorization, accessibility, responsive behavior and real data for every screen.
5. **Gallery.** Port existing gallery, discovery, account and interaction paths to Flowbite with keyboard navigation, light/dark mode and local media assets. Measure mobile/desktop behavior, accessibility and performance.
6. **Release candidate.** Test the full support matrix on PHP 8.4, 8.5 and 8.6. Test Chromium, Firefox and WebKit across the specified viewport widths where available. Cover full functionality, integrations, update/recovery, dependencies, WCAG 2.2 AA and classic hosting. Rebuild and test a rights-reviewed standalone package using a clean input. Future functional extensions begin after separate commissioning.

[PHP supported versions](https://www.php.net/supported-versions.php) · [8.4 migration](https://www.php.net/manual/en/migration84.php) · [8.5 migration](https://www.php.net/manual/en/migration85.php) · [8.6 migration](https://www.php.net/manual/en/migration86.php)
