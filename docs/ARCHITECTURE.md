# Architecture and roadmap

[Deutsch](ARCHITECTURE.de.md)

## Target integration boundary

4cms owns the versioned integration runner, independently authored components and three asset bundles. Start with a recognized 4images input, prepare changes outside the public web root, and publish the verified installation locally. Its web-facing areas are the Flowbite gallery, Tabler ACP and Tabler setup. Render PHP templates on the server and progressively enhance with locally built CSS and JavaScript. Keep the 4images branding, copyrights, existing routes and gallery semantics. Use existing data and template interfaces until tests establish a compatible replacement. Bootstrap and Tailwind are built and loaded in separate areas.

Keep the application, suite version, component manifest and schema version independently identifiable. Represent mandatory changes as an ordered set with explicit prerequisite versions. Introduce a module registry when the first independently installed extension requires it. Security and compatibility changes form part of the installed base.

## Patch and installer lifecycle

- Recognize the exact 4images 1.11 release ZIP and compare known source and target hashes before publishing the fresh integration. Existing-site file tooling is a local development experiment.
- Keep dry runs read-only and report each affected file, required migration and risk. Stage file changes before activation. Bind a confirmed plan to the checked input and hold an installation lock across execution and validation. A same-version repeat can succeed only when the expected state is already verified.
- Keep the installer access token and run state outside the public web root, use short-lived sessions and CSRF validation, and redact secrets from status and logs. Apply steps sequentially and persist verifiable checkpoints. Validate system, archive, database, config and permissions before first mutation. Require authorization for an existing installation. Fetch remote packages only if a future authenticated update channel provides signature and compatibility verification.
- Securely extract valid archives with path confinement, file type and size budgets. The local baseline's first stage accepts one exact audited ZIP. Support for other archive layouts requires new validators and tests.
- Finalize a version only after file and schema verification. Prevent concurrent changes and maintain a backed-up recovery journal outside the web root. An interrupted filesystem update and an interrupted database migration require separate recovery decisions.
- Provide the fresh-install sequence in the web wizard. Report actual progress, keep entered secrets server-side, validate the result and deactivate the web entry point when complete.

## Data and application security

Use [OWASP ASVS](https://owasp.org/projects/asvs/) as the verification baseline. Prioritize install/update authorization, media uploads, ACP authorization and credential persistence.

- Define an allowlisted server-side authorization policy per resource and action. Centralize state-change and CSRF checks. Secure the session cookie, rotate session identifiers at login and privilege changes, and use short-lived, revocable persistent-login tokens. Verify legacy password formats and rehash with PHP's password API after successful login. Use a compare-and-set write to preserve concurrent password changes.
- Introduce prepared statements per query path. Keep dynamic identifiers behind explicit allowlists. Guard configuration, logs and errors against accidental exposure. Escape untrusted output by HTML, attribute, URL and JSON context and avoid executable template constructs.
- Store writable media outside executable paths. Validate actual format and content independently of client headers, limit input and decoded image size, generate thumbnails under resource limits and reject ambiguous paths. Protect media access according to category permissions.
- For database migrations, inventory charset, collation, keys, row counts, media and representative synthetic content values before changes. Verify Unicode conversion and check for uniqueness collisions. Preserve legacy IDs, permission relationships and content. MyISAM and DDL require an actual restore plan for database and files. Only claim upgrade support after success, interruption and full restore tests on synthetic datasets. Keep derived indexes rebuildable.

## Distribution and dependencies

Create an explicit package inclusion list of approved suite components, built assets, integration and fresh setup instructions, manifest, third-party notices and digests. Build it from a clean suite checkout. Independently inspect and test the resulting archive against separately supplied 4images. Publish only after rights review and owner approval.

Maintain an inventory of approved assets and licenses at the pinned-version level. Review original-code transformations individually, including patch context and templates. Keep the ZIP, integrated tree, bundled original fonts, credentials, test data and build-only dependencies out of the release. Package rights and GitHub history are separate concerns. The existing public fork retains original history. Maintaining a local suite branch keeps development possible while rights and the public repository structure are resolved. An approved history-independent publication destination or permission for the existing fork requires an owner decision.

Tabler and Tabler Icons, Flowbite Community, Bootstrap and Tailwind are designated UI inputs. Pin and review their dependency licenses before adoption. See [third-party components and rights](THIRD-PARTY-LICENSES.md). Evaluate Alba as an installer implementation candidate and WoltLab 6.3 as a UX reference. Use the existing PHP architecture and select additional dependencies only when required. Classic hosting needs PHP with the selected extensions and a supported SQL server. Bundled assets remove the need for Node.js, npm and Composer at installation.

Preserve the complete feature set and existing data. Modernize information architecture, navigation, page layout and workflows around the needs of image collections and administration. Give the Tabler administration and the Flowbite gallery each an explicit System, Light and Dark choice. System follows the operating-system preference.

Use the owner’s CrozzTube design as a visual reference for color, typography and spacing. Adapt those choices independently to a media-first public gallery and to an administration area for frequent editing and review. Use WoltLab as an additional reference for the organization of administration workflows. Evaluate any asset proposed for reuse against the distribution file list and its own licence.

[AnkerGames](https://ankergames.net/) is the structural reference for the entire public frontend. The home page leads from featured artwork to collections and categories. Listings, search and nested categories should support discovery and comparison. Detail pages prioritize the work, its information and permitted actions. Implement these patterns with original gallery components.

### Applying the references to individual screens

These are design requirements for ongoing work. Track implementation and outstanding checks separately in the [surface inventory](SURFACES.md) and [project status](PROJECT-STATUS.md).

- **Administration.** Combine the task hierarchy of the WoltLab 6.3 ACP with CrozzTube’s compact header, search and editing workflows. Keep one navigation tree. Group destinations by what an editor wants to do. A parent with its own destination needs a separate, named expansion control. Show the current branch and page. Keep plugin destinations discoverable. On narrow screens the same tree opens over the task.
- **Gallery.** Use AnkerGames for the relationship between discovery, results, details and personal collections. Keep the public contributor profile distinct from private saved items and account settings. Retain context when switching views. Show filters and counts only where they describe accessible results.
- **Nested category navigation · owner decision, 7 December 2026.** The header/mobile drawer category tree is the one global category destination; child-album cards and breadcrumbs carry local context. Do not duplicate the full tree as a homepage/category-page chooser or a footer directory. Keep a full-path category selector in workflows that need it, such as search and Lightbox. Do not inject a global random image into an album; reserve it for a separately targeted box. The generic box controller, page targeting and slot model remain open under I-33/I-85; this decision adds no schema.
- **Interaction.** [PortWatch](https://portwatch-vi.xyz/) and its [repository](https://github.com/4lwayz/portwatch-vi) illustrate how a short status can lead to supporting detail. For gallery activity or processing jobs, show what changed, when and what the user can do next. Only display progress against a known total. Provide text equivalents for visual indicators. Implement independently and review distribution rights before any reuse.

### Shared presentation and interaction rules

1. Use CrozzTube as the visual reference across both surfaces. Map canvas, raised surface, text, muted text, divider, action, focus and warning to the existing palette variables in each bundle. Reserve the warm accent for selection and high-priority actions. Indicate state with text, shape or an icon as well as colour.
2. Use scalable type, one page title and ordered section headings. Keep labels close to fields. Start with half a rem between related controls, one rem inside groups and more space between tasks. Allow long translations to wrap. Limit reading and form widths while letting grids and tables use available space.
3. Give each card one clear destination. Keep secondary actions independently focusable. Preserve the full work on detail pages. Provide artwork or a labelled fallback for audio, video and files. Featured slides need named controls, keyboard access and a way to stop automatic movement. Respect reduced motion.
4. Place collection actions near the title, view controls above results and item actions beside their item. Explain the scope of destructive operations before confirmation. Tables need associated headers and usable narrow layouts. Use consistent outline icons, hide decorative icons from assistive technology and name icon-only buttons.
5. Prefer links and native forms for navigation and changes. Enhance dialogs with initial focus, Escape, an accessible close control and focus return. Keep focus visible and distinct from selection. Preserve input after recoverable errors. Distinguish sign-in, empty, filtered, unavailable, pending, success and failure wherever relevant.
6. Reuse server templates, component styles and behaviour within each bundle. Check keyboard operation, zoom, long labels, nested albums, missing artwork, restricted roles and script-free paths. Compare narrow and wide layouts in System, Light and Dark against WCAG 2.2 AA. Record actual coverage and unresolved differences.
7. Build administration lists from one recurring structure: page lead, a panel with a count and primary action, a shared data table, a status switch, named icon actions and a deliberate empty state. Below 760 pixels the table becomes labelled cards. Lists for dense values use tables; media and other visual sets use grids. Forms keep their domain-specific fields but share the page head, field rhythm, action placement and feedback. A page may keep a specialised structure when its task requires it, such as the category tree or a split backup view.

## Prioritized delivery

The verified 4images 1.11 baseline is the only supported source version. Fresh integration accepts the original local ZIP or a pinned download from the official GitHub repository. The planned upgrade path for an already installed 1.11 gallery starts with checked backups of its files, configuration, database and media. It inspects managed files and stops at unknown changes. Clean recovery passed for synthetic stock and previous-suite installations. Each real deployment still needs its own acceptance test.

1. **Baseline and isolation.** Reproduce the upstream ZIP, maintain the file inventory, run PHP diagnostics and record actual results. Keep the reference installation separated from suite source.
2. **Core and integration.** Expand the verified patch model across bootstrap, diagnostics, media, database and authentication. Add per-operation regressions, conflict detection, safe recovery and independent review. Capture original behavior on synthetic data before revising it.
3. **Fresh setup.** Verify the complete path from the supported archive through integration, browser setup, and the first gallery and administrator requests.
4. **Administration.** Replace frames with a shared Tabler shell. Port actions and check authorization, accessibility, responsive behavior and real data for every screen.
5. **Gallery.** Port existing gallery, discovery, account and interaction paths to Flowbite with keyboard navigation, light/dark mode and local media assets. Measure mobile/desktop behavior, accessibility and performance.
6. **Release candidate.** Test the full support matrix on PHP 8.4, 8.5 and 8.6. Test Chromium, Firefox and WebKit across the specified viewport widths where available. Cover full functionality, fresh setup from the verified archive, dependencies, WCAG 2.2 AA and classic hosting. Rebuild and test a rights-reviewed standalone package using a clean input. Future functional extensions begin after separate commissioning.

[PHP supported versions](https://www.php.net/supported-versions.php) · [8.4 migration](https://www.php.net/manual/en/migration84.php) · [8.5 migration](https://www.php.net/manual/en/migration85.php) · [8.6 migration](https://www.php.net/manual/en/migration86.php)
