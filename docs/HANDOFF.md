# Handoff

[Deutsch](HANDOFF.de.md)

When resuming UI work through Orqen, read the [project rules](../AGENTS.md) and the existing [surface register](SURFACES.md). For ACP dates, the register identifies live list-filter observations. Track editor observations and 4cms save-and-reopen checks separately for the affected field and revision.

## Start here · 9 December 2026

## Current owner direction · category journey accepted; rebuilt ACP rows confirmed in direction; shared gallery architecture next · discovery baseline `9be9c73`

The owner has launched a complete, function-by-function modernization of 4cms and specifically asked for the public category pages to be modernized with unnecessary repetition removed. Treat the work as one full category journey: ACP category tree and editing → saved hierarchy/permissions → public category browsing. The previous “unified ACP”/box pilot remains unaccepted. WoltLab Core 6.3 was checked live and in source. **Historical state at `1fa8f31`:** only the visible leading handle started a drag; text/name drag did nothing, a handle drop previewed the destination and Escape left the tree unchanged. At that revision, the row-menu move, handle click-to-position and direct up/down actions still overlapped. The approved follow-up below has since removed direct up/down row actions; the handle and explicit move dialog remain.

The 7 December read-only public review at discovery baseline `9be9c73` followed category 3, deep category 6 and empty leaf category 8 in the PHP 8.5.13 demo. It found overlapping category-navigation paths, card counts that include descendants while results count only direct images, a repeated empty-parent instruction, and global random images from outside the current branch. It also checked the category selector in System/Light/Dark and live AnkerGames/WoltLab Plugin Store patterns; PortWatch has no comparable nested category hierarchy. Evidence: `.local/evidence/category-gallery-redesign-discovery-2026-12-07.log`, the `category-gallery-*` and `category-reference-*` screenshots. No category or ACP/database setting was saved; the browser appearance selector was temporarily switched and restored to System. Earlier Chromium/Firefox guest/admin visibility checks and category fixtures are historical evidence against `1fa8f31`, the earlier handle-only state. The approved package was tested and committed locally as `f4c61752c6df294559b174b2e140752e637154ea` (tree `bc8c7842190080883cd990b05e28aa0e75959bf4`); private evidence checksums and runtime details are in `../.local/evidence/category-gallery-evidence-manifest.txt`.

**Category package · owner accepted 7 December 2026.** The accepted presentation keeps descendant totals (labelled only when visible subalbums contribute), separates parent/leaf empty states, removes cross-category random images from albums but retains random media elsewhere, uses the global header/drawer category tree with contextual child cards, removes the home chooser and duplicate footer directory, retains utility full-path selectors, shows section jumps only on long listings, and removes direct ACP up/down actions while retaining handle ordering, the move dialog and endpoint. Cache keys were versioned. PHP 8.4.28/8.5.13/8.6.0 fixtures and focused Chromium/Firefox checks passed; the broad `gallery-navigation.mjs` still stops at the homepage-grid assertion on line 246 before category assertions. Test-generated category hit counters were restored. Tested code revision and SHA-256 evidence are in [project status](PROJECT-STATUS.md), [surface register](SURFACES.md) and `../.local/evidence/category-gallery-evidence-manifest.txt`. The category-management title and duplicate “Add categories” ACP entry were outside this approval and remain open.

**Shared gallery architecture · boundary confirmed 7 December, package scope selected 8 December 2026.** Keep Boxes (content widgets), Menus (link collections) and Pages (standalone editorial content) separate; the Header/Footer are a responsive shell, with credits in a protected system row. Target boxes to public content families: home, category/album, search/results, rankings, media detail, saved media and public profile; keep login/registration, upload and e-card workflows outside the first slot set. Every placement is explicit in a named slot. Consolidate Spotlight and the newest-image slider with one media controller selecting both source (Spotlight, latest, top, random or selected categories) and presentation (slideshow, grid or list); preserve the existing functions/options as modes. The responsive shell uses one shared mobile drawer. Header user-menu actions own sign-in/profile/saved-media/sign-out; optional Signed-In-As and online-list boxes are content-only. Keep existing search semantics, filters, suggestions and options; this package changes only its shell placement. The agreed in-app notification scope is new comments on a member’s media and confirmed approval/rejection outcomes for their uploads (not follows, mentions or reactions), with an unread count, recent list, per-item/mark-all-read actions, settings and a full paginated list. Suppress self-notifications, verify recipient ownership on every notification list/read/settings request, and emit events only after confirmed source writes. Detailed slot/controller eligibility, media controls, notification preferences/defaults, delivery/retention and exact read/recipient policy remain to be specified before implementation. No product/schema changes were made in this documentation package. Read-only evidence and SHA-256 are in [SURFACES](SURFACES.md) and `../.local/evidence/home-architecture-owner-review-2026-12-07.log` / `.log.sha256` and the 8 December [decision record](../.local/evidence/shared-shell-owner-decisions-2026-12-08.log).

**Pages, SEO routes, EN/DE languages and shell · implemented locally 8 December 2026; owner acceptance open.** Pages now have storage, an ACP list/editor, server validation and a public root-slug route. Each record has one unique lowercase slug, English/German title and content and an active switch; both language versions require visible text before activation. Active pages render publicly, inactive/missing slugs return an empty 404, and v1 has no group ACL. The ACP uses the local Jodit 4.21.1 MIT core (no premium features) and an independently written DOM allowlist; `ext-dom` is required for Pages and their absence is explained in setup/ACP. Branding/distribution review remains an open release item. Evidence: `../.local/evidence/jodit-pages-prototype-evaluation-2026-12-08.log` and `../.local/evidence/seo-language-pages-php{84,85,86}-2026-12-08.log`.

Sitewide SEO URLs are opt-in and default off. Fixed views use named routes, records use type + stable ID + readable slug, Pages use their unique root slug, and account actions use named paths; existing `.php` URLs and query/filter semantics remain valid. Apache `.htaccess`, Nginx and lighttpd were exercised in disposable containers; IIS has no authorized Windows test environment and must not be claimed as validated. English is the default and only English/German are accepted: browser language seeds the first visit, an explicit member choice is stored in the account, guests use a cookie, and legacy `l=spanish` is ignored while Spanish source files remain. The ACP language catalogue lists EN/DE only. [Route/language evidence](../.local/evidence/seo-language-owner-direction-2026-12-08.log)

The first owner review of the running shell is addressed: the header is an overlay layer so search and the user menu stay above page controls; opening one closes the other. Current navigation exposes `aria-current` with a filled state and visible hover/focus. Appearance and language moved to the footer; administration and account actions live in the user menu, and the bracketed footer admin link plus signed-in “Registered users” disclosures are removed. User-menu icons and the saved-media button use consistent sizes and states. The duplicate “Slider (newest images)” demo box is disabled; the spotlight and latest-images grid remain. Remaining shell work: screen-reader rechecks, canonical Page-slug redirects and the separate WoltLab-style ACP authentication model. [Shell evidence](../.local/evidence/shell-navigation-footer-2026-12-08.log)

**ACP overview · 8 December 2026.** The overview opens with eight quick-access pills, then four primary KPI cards with 30-day trends and 14-day sparklines, three secondary tiles, a 14-day upload/comment chart with totals, a system-health card with segmented storage and an explicit warning for non-writable directories, equal-height activity cards with media thumbnails, member initials, comment thumbnails and pending badges, compact presence chips with relative times but no IP or raw session location, and three ranking cards with relative bars. One button geometry and the 4images blue now apply across the ACP; the brand reads 4cms with its own mark. The layout follows WoltLab’s system-information dashboard and CrozzTube’s KPI/health structure with original markup. Chromium measured no horizontal overflow at 1440, 390 and 320 px, and the dashboard fixture passes on PHP 8.4.28, 8.5.13 and 8.6.0. Automated accessibility checks cover the chart (one described image with hidden geometry), sentence-style KPI names, a decorative presence count and light-dark contrast tokens (lowest measured 5.30:1); focus rings are 2 px, the chart keeps today's date and stays legible at 320 px, and the storage legend becomes single-column below 480 px. A manual screen-reader run, canonical Page-slug redirects and a WoltLab-style read-only system check remain open. [Dashboard evidence](../.local/evidence/admin-dashboard-polish-2026-12-08.log)

**Branding and gallery metadata · 8 December 2026.** The suite now ships a distinct aperture mark as SVG, ICO, Apple touch icon and 192/512 app icons, a 1200 × 630 social preview and a web app manifest. The ACP uses the mark, the localized title "4cms · Verwaltung", `noindex,nofollow` and the shared icons. The public header uses the mark with the configured site name instead of a hard-coded 4images label. Every modern gallery page emits a description, canonical URL, Open Graph and Twitter card; site-wide description and sharing image are under Settings → General, while Pages may override search title, description and sharing image in both languages. Canonical URLs drop `sessionid` and `l`; sharing-image values accept only HTTP(S) or gallery-relative paths without traversal. The owner selected the refined aperture direction and standards-plus-override metadata on 8 December. Migration 004 adds five Page columns and was applied idempotently to the existing development database; the fresh-install schema hash was updated. The `--pages-only` fixture passed on PHP 8.4.28, 8.5.13 and 8.6.0 with the new metadata assertions, and Chromium covered 1440/390/320 px without overflow or page errors. For the next package the owner selected a read-only, grouped WoltLab-style Systemprüfung with severities and no automatic changes. [Branding evidence](../.local/evidence/branding-meta-2026-12-08.log)

**GitHub publication and issue backlog · 8 December 2026.** The owner approved the public push and GitHub restructuring. The `suite` branch is published at `8085406`; `master` remains the imported upstream source and was not changed. The two histories are unrelated, so no pull request against `master` was opened. Issues are enabled. The backlog issue [#1](https://github.com/benjarogit/4cms/issues/1) indexes the idea list; issues #2–#67 mirror I-83 through I-55 with `idea`, `status:*` and `area:*` labels and one of five milestones; [#68](https://github.com/benjarogit/4cms/issues/68) tracks release readiness. The next implementation package is I-81, the read-only grouped Systemprüfung, tracked in [#9](https://github.com/benjarogit/4cms/issues/9).

**Read-only system check · 8 December 2026.** The ACP now has a "System check" entry at `admin/system-check.php` with seven read-only groups: PHP runtime, extensions, database, directories, cache, web/HTTPS and file state. Rows carry a value, explanation and text status; the page summarises ready, notice, attention and critical counts. It checks PHP 8.4+, memory and upload limits, required/optional extensions and GD formats, database version/charset/collation/engine/tables/size, writable media/temp/cache directories, HTTPS and session cookies, configuration permissions, core files and the installed 4images version. The page changes nothing, accepts GET/HEAD, sends `no-store`, and keeps the existing protected PHP report separate. The former “System tools” group is now “System” with subheadings for Operations, Backup, Templates and Data; the wider menu structure remains I-90. The `--system-check-only` fixture passed on PHP 8.4.28, 8.5.13 and 8.6.0; Chromium covered 1440/390/320 px and dark without overflow or page errors. Owner acceptance and a manual screen-reader pass remain open. [System-check evidence](../.local/evidence/system-check-2026-12-08.log) · [Issue #9](https://github.com/benjarogit/4cms/issues/9)

**Category backend polish · 8 December 2026.** The category list no longer renders the decorative folder icon; the handle starts the row and rows are denser. Visibility stays a badge, inactive images and pending approvals are separate chips, parents show their child count, and dragging a parent tints all descendant rows with a left accent. The editor moves the hit counter into the placement card, aligns the two top cards, uses three permission columns on wide screens and keeps the footer right-aligned. The `--categories-only` fixture passes on PHP 8.5.13 and now asserts the folder icon is gone; Chromium covered 1440/390/320 without overflow or page errors. WoltLab 6.3 source confirmed the node-tree handle, header add action and general/position/permissions grouping. The duplicate “Add categories” sidebar entry is removed; the page-header add action remains. Owner acceptance and the wider menu structure (I-90) remain open. [Category evidence](../.local/evidence/category-backend-polish-2026-12-08.log)

**ACP category rows rebuilt on a compact leading rail · tested source commit `70ac7a9950c88d5e267583b072d55e365a2022de`; owner direction confirmed, final sign-off pending.** The owner rejected the previous list appearance. Measuring the rendered page found structural faults: the injected disclosure sat on the 44 px drag handle, the trailing status column reserved 28–34 rem and the media cell 19 rem, names wrapped to three lines at normal ACP widths, and the status group left the row at 320–390 px. The row is now one compact line: a leading rail holds the 44 px disclosure beside the 44 px handle, name/ID/child count and effective visibility follow inline, and direct images, inactive images and pending approvals form a quiet trailing status group. Public visibility is muted text; restricted, inactive and pending states keep a filled chip. Rows are 52 px from 900 to 1440 px and reflow through a 26 rem container query. The duplicate sidebar subheading is gone; page title and active navigation match. CrozzTube Content `/admin/content` → Quick Actions → Manage Content Categories was operated with “Documentary”; Cancel exited without saving. WoltLab’s live route still returned `ERR_CONNECTION_REFUSED`. PHP 8.4.28/8.5.13/8.6.0 fixtures and Chromium/Firefox handle tests pass, including a new control non-overlap assertion; Chromium geometry was measured at ten widths from 1440 to 320 px. No category or permission data changed. Evidence: `../.local/evidence/category-row-compact-2026-12-08/`. The owner confirmed the direction; final sign-off of the built rows is still open. The next owner notes concern the category editor, the filter toolbar and icon/switch treatment, and are being assessed against WoltLab and CrozzTube.

**Category row reading order, quick visibility and shared card headers · tested 8–9 December 2026 at source commit `c1b5881`.** The owner's follow-up said a parent with children still looked like a child because of the arrow, the icons were inconsistent, important states needed a quick toggle, and the editor and card headers were colour-wise wrong. The row now uses WoltLab's reading order: a fixed 44 px leading slot holds only the stroked chevron, parent and leaf titles share the same x, depth comes from the child indent, and the quick visibility switch, media counts, 44 px handle and 44 px menu trail the information. The switch appears only for plain public/admin rules and writes `auth_viewcat`; group, signed-in and inherited rules keep the static icon. Every ACP card header is now transparent with a 3 px accent bar, hairline rule and 17 px/660 title; Jodit uses one shared light/dark palette including its status bar. `category_filter.py` passed on PHP 8.4.28/8.5.13/8.6.0; the handle test passed in Chromium and Firefox at 320 px German and 1440 px English with new switch, overlap and overflow assertions. A live toggle on category 4 was restored to public; no other data changed. Evidence: `../.local/evidence/category-admin-consistency-2026-12-08/`. Owner acceptance, a manual screen-reader pass and the global editor profiles remain open. The next implementation package is the shared rich-text editor: named toolbar profiles selected in the ACP for backend and frontend contexts, first applied to the category description and Pages. A real category active/disabled flag independent of `auth_viewcat` still needs an owner decision before it is added.

**Verification and open items.** Pages/language/SEO fixtures pass on PHP 8.4.28, 8.5.13 and 8.6.0, including Page toggle, reactivate and confirmed delete plus the default-language change; the home-box fixture passes with localized EN/DE titles; the fresh schema reports 16 tables with the Pages/user-language contracts; Apache, Nginx and lighttpd each pass 15 route/query/POST checks. Chromium and Firefox cover the German shell at 320, 390 and 1440 pixels and the signed-in menu. Canonical redirects for stale slugs are not implemented (numeric IDs are authoritative); screen readers, a full WCAG/Lighthouse pass, real-host server configuration and IIS validation remain open.

**Baseline walkthrough · read-only at `9be9c73`, before implementation:**
1. Open `http://4cms.localhost:8411/categories.php?cat_id=3&l=deutsch`; compare the “Unterkategorien/Bilder” jumps, headings, cards, aggregate card counts and direct-image count.
2. Follow “Fernwege” (`cat_id=6`), then “Touren in Vorbereitung” (`cat_id=8`). Check the empty-parent instruction and the random image’s category link.
3. Open the category chooser and compare the two “Küstenlicht” entries; the full paths distinguish them. Inspect the footer category links and header category disclosure as alternative destinations.
4. Compare the category page with AnkerGames `/genre/action` and WoltLab Plugin Store `/pluginstore/category-file-list/1100-plugins/`. PortWatch `/#race` has local filters but no nested album equivalent. The fresh WoltLab ACP category route currently requests re-authentication.
5. In the ACP, open Library → Edit categories and review the move menu, drag handle and up/down actions without saving. The earlier WoltLab live category list had one item only, so saved reorder behavior remains unverified there.

The owner accepted the tested category presentation on 7 December 2026. The routes `/categories.php?cat_id=3&l=deutsch`, `cat_id=6`, `cat_id=8` and the long album `cat_id=10` remain the reproduction path for that accepted result; the header category disclosure, Search/Lightbox full-path selectors, guest/admin visibility, ACP handle/move dialog and protected credits are documented in the browser logs. The broad navigation-suite failure remains a separate homepage-grid limitation, before its category assertions.

**Completed: the joint live tag synonym walkthrough.** The walkthrough ran on 7 December 2026 in the visible browser of the existing PHP 8.5.13 demo. Two used test tags were created in the ACP tag catalogue, the preview named one library image and zero pending images, and the confirmed merge stored the synonym. A gallery search for the full synonym showed the main tag in the filter and on the image. The captured old address then still showed the image with the main tag. The image field, assignments and test tags were removed again; the demo is back at its starting state. Revision `afbb35a`. [Acceptance](../.local/evidence/tag-synonyms-live-acceptance-run1.log)

**Cleaned up and checked: tag administration.** 205 unused test tags from the crowding test were still in the demo; without image assignment, words, pending assignments or keyword references they were removed, and the state is back at nine tags and nine assignments. The list controls and safeguards are checked live: exact and partial search, usage filter, sorting by image count, 405/404/403/422 without new records. [Evidence](../.local/evidence/acp-tags-live-verification.log)

**Repeated on the current revision.** The walkthrough ran again in the visible browser on 7 December 2026 (`563e31a`, code `3fb9301`): two test tags on image 26, a preview with one library image and none in review, the confirmed merge, the synonym search and the old link with the main tag in filter and image, and the detail page with the main tag. Test tags and the image field were removed; the state is back at nine tags, nine assignments and three index rows for image 26. Joint acceptance remains open. [Evidence](../.local/evidence/tag-synonyms-live-acceptance-run2.log)

**Fixed along the way: empty entries after a merge.** The merge emptied the duplicate in the keyword field but left its separator. The fix in `dev/patches/fourcms-tags.php` rebuilds the field from the retained entries and their separators. The tag fixture covers a published image whose synonym follows another tag, the pending image, the order and the search index, and passed on PHP 8.4.28, 8.5.13 and 8.6.0. The existing demo stored `Demokontur 1208` without a trailing comma; assignment, synonym and search index were correct. [Evidence](../.local/evidence/tag-merge-separator-verification.log)

**Historical next-step note, superseded by the current architecture review.** I-16 was implemented and jointly accepted in the visible browser on 7 December 2026 (gallery, album 16, empty comment feed). The category package above is now owner-accepted. The owner selected the shared-shell scope recorded above; the remaining work order is to settle named slots/controller eligibility, detailed media controls and notification policy before implementation. Any later change under `dev/patches` requires a fresh run of the affected check on all three runtimes and then `php dev/patch.php --apply` for the demo.

**Verified scope.** Tag HTTP checks passed separately on PHP 8.4.28, 8.5.13 and 8.6.0. PHP 8.5.13 also restored a current archive and a test archive in the pre-synonym format. Migration 002 was applied to the demo after a private backup. Technical verification and joint acceptance are documented separately. [Update procedure](UPDATING.md#central-image-tags)


**Contact form: delivery proven in the harness.** Two synthetic members go through the regular entry via the contact link in the recipient profile. The check covers the rights of guest, locked account, member and administrator, the exact notice for empty fields without delivery, refused injected headers, the success notice with the return to the recipient profile, exactly one mail captured in the local test mailbox with recipient and body, and an unknown and a locked recipient rejected with the exact notice and receiving no mail. Passed on PHP 8.4.28, 8.5.13 and 8.6.0; the demo keeps the separately documented error path because it has no mail transport. Test accounts and mails are removed in `finally`.

Chromium and Firefox passed in the browser at 390 px (German, dark) and 1440 px (English, light and dark): linked heading and field labels, Tab from subject to message, native validation against an empty message, the server notice with the retained draft, no horizontal overflow and a visible return to the profile. The run uses `dev/tests/contact-form.cjs` with `NODE_PATH=.local/tools/node_modules` (playwright-core 1.64.1 in the ignored tool path) and `BROWSER_BIN=/usr/bin/chromium` or `$HOME/.cache/ms-playwright/firefox-1555/firefox/firefox`. [Browser evidence](../.local/evidence/contact-form-browser.log) · [Harness evidence](../.local/evidence/contact-php84-run4.log)

### Bundled acceptance · proposal for the next joint pass

Tested state: `dca10dc` (7 December 2026); evidence per area is in the surface register. Production proofs (mail, hosting, spam effectiveness measured in operation) and an optional live install of the WoltLab installer stay open and do not block acceptance of the local functions.

This bundle is an acceptance inventory, not the current work order. The owner accepted the tested category presentation on 7 December 2026 and has now selected the shared-shell scope below. The remaining review is limited to concrete slots/controller eligibility, detailed media controls and notification policy/recipient/read rules before implementation. Preserve previous confirmations and mark new work accepted only after the owner confirms it. [Project rules](../AGENTS.md#starting-resuming-and-closing-a-work-package)

1. **Tags and keywords** – synonyms and merge (demonstrated live, `afbb35a`), chips and snackbar, suggestions under crowding (I-18, `b9c9f7f`). To reproduce: store two test tags on a demo image, open the synonym at the main tag in the ACP tag editor, view the preview and confirm; then search the gallery for the synonym. Expected: the main tag in the filter and on the image, the old tag link stays valid, test data removed again.
2. **Feeds** – I-16 is jointly accepted; no open row.
3. **Media and review** – lazy thumbnails, image review, file audit, server import, image editor. To reproduce: release a pending image in the ACP and check it in the gallery; watch the home page loading; run the file audit; open the import preview. Expected: the release appears, reports and return paths match.
4. **Categories** – the approved presentation/action package was owner-accepted on 7 December 2026. The separate page title and duplicate “Add categories” entry remain undecided.
5. **Users and rights** – list, edit/delete account, groups. To reproduce: edit and save an account (return path and notice), delete with confirmation, check group rights. Expected: “User edited”, return with row anchor, stale draft refused.
6. **Settings and system** – settings with search, maintenance jobs, backup/restore, templates, plugins, cache. To reproduce: ACP → settings with field search; ACP → Maintenance → “Run now”; export a backup; open the template list and a plugin page. Expected: hits open their section, jobs report their result, return paths match.
7. **Gallery** – home, detail, search, albums, Lightbox, upload, profile, contact form, eCards, sign-in/registration/reset. To reproduce: use the regular entry per view and check error and empty states; send the contact form with two test accounts. Expected: return paths, rights and feedback as in the register.
8. **Per-action matrix** – bulk actions, single and ZIP download, tag refinement, search index maintenance, sign out. To reproduce: trigger each action and check the result; repeat sign-out with the old cookie. Expected: actions only with permission, receipts single-use.
9. **Home page configuration (I-59)** – Settings → Appearance: toggle the home slider and check pagination. To reproduce: open the gallery; the old `section=navigation` link redirects to Appearance. Expected: only slider and pagination, no section positions (those live with the boxes). Evidenced on the demo and in Chromium/Firefox.
10. **Home page boxes (I-33, stage 1; owner says rework)** – Settings → Boxes: list, create/edit, direct enable/disable and delete. The technical flow is covered on three runtimes, but the owner rejected the overall UX as not good enough. The accepted architecture direction now separates content boxes, link menus, editorial pages and the responsive shell; the first slot scope covers public content routes, and the media controller combines source and presentation. Do not treat stage 1 as accepted.
The demo currently has the slider, top images, new images and categories boxes active; random and account stay inactive. This is the visible state for review, not a stored default.

11. **Unified ACP lists (I-83, stage 1; owner says rework)** – Existing box/maintenance/tag pilot is tested but was explicitly judged insufficient as a consistent ACP. The category workflow is now implemented, tested and owner-accepted; its title and duplicate “Add categories” entry remain outside scope. Do not use the prior list pilot as a done/accepted design system.


Use the surface register for revision, evidence and open gaps per item. The contact-form rights matrix and visual focus check are complete (harness, `dev/tests/contact-form.cjs`). Templates are compared live with WoltLab; for registration AnkerGames offers no own equivalent, as the registration linked there belongs to the external chat. Local function checks exist: a test mailbox for contact and account recovery, local backup and restore with synthetic data, and the guest check with HTTP and browser tests. Real production delivery, checks on the target hosting environment and spam effectiveness measured in operation remain open as production proofs and do not block acceptance of the local functions.

### Maintenance · state 7 December 2026

The maintenance center is grouped (“Refresh displays”, “Search index”, “System”) and offers “Run all due jobs”. It now uses the shared panel/table pattern and sends a CSRF token with every action; “Run all due jobs” still runs only due jobs and remains distinct from WoltLab’s run-all sequence (I-77). The search index is a resumable job with progress in the job record. The fixture covers the token, lock, due and disabled jobs, counters, cache, search index, result and run-all; Chromium and Firefox check 320/1440 px in system, light and dark with keyboard use. The `LIMIT 5` crowding is solved without a schema change (two groups, filters before the limit, five visible at most); the word table stays a draft. The reference comparisons with signed-in WoltLab and CrozzTube sessions are done (see reference comparison above). The “Maintenance” menu entry was missing and now exists in three languages; the page is reachable through the regular entry and the patch manifest recognises the previous state as a preimage. The comment counter ran through this entry with status ok, 1 ms and “changed: 0”. [Menu entry](../.local/evidence/maintenance-nav-verification.log) · [Run](../.local/evidence/maintenance-live-run.log)


### Joint working mode · state 7 December 2026

The handoff bundles three strands. **Function coverage:** the [function matrix](INVENTORY.md) is a coarse area overview; every single action with original behaviour, current state, reference, decision, test state, revision and open parts is tracked in the [surface register](SURFACES.md) and the [project status](PROJECT-STATUS.md). Status levels stay separate: recorded, compared, decided, implemented, tested, owner-accepted. Proven are tag management with synonyms, gallery search with removable filters, keyword chips with the snackbar, RSS, lazyload, maintenance jobs with the search index and the suggestion groups. **Comparison and design:** ACP flows were checked against WoltLab sources and the CrozzTube ACP where reachable without a login; gallery flows against AnkerGames, PortWatch and the WoltLab Plugin Store. Missing equivalents and unverified states stay in their sections. **GitHub and quality:** the target is `benjarogit/4cms`, upstream stays unchanged; default branch `master`, local work on `suite`, push blocked. Issues, PRs, workflows and settings change only with explicit approval. Both changelogs accompany each package; evidence is bound to the tested revision.

**Next small check block.** Category rendering is accepted. The owner selected the target route families, source-plus-presentation media model, user-menu/content-widget split, two initial notification event families with the full list/read UX, and shell-only search integration. Before implementation, agree the named slots and controller allowlist per route, exact media settings/mode mapping, and notification recipient/read rules, preference defaults, delivery and retention. The WoltLab ACP box list currently requires reauthentication; its previous live box/menu comparison remains recorded, and its public notification UI was inspected read-only. The previous “unified ACP” and home-box stage 1 remain explicitly unaccepted as complete designs.

**Open items · separated by responsibility.**

- **I-18:** the grouped solution is implemented and tested locally (`b9c9f7f`, PHP 8.4/8.5/8.6, Chromium/Firefox). The joint demo acceptance of this suggestion behaviour is missing. A word table is an optional later expansion on proven need and is neither an approval question nor a blocker today.
- **WoltLab:** the existing signed-in QA tab was used read-only; do not start or alter its stack. This category follow-up reopened the article category list, edit form and add form, plus the box and menu grids. It contains one article category and no media categories, so no saved sibling reorder/drag result was observable. The 6.3 NodeTreeView source describes a dedicated handle and a single save-sorting action but is not live behavior evidence. Other live observations are recorded below. The CrozzTube comparison is done (`d3cf133`, `SURFACES`, `reference-comparison-2026-12-07.log`).
- **GitHub:** local preparation is allowed and present (`.local/pr-draft-suite.md`); only external publication and changes to the public repository need the agreed approval. The push lock remains.


### Reference comparison · state · 7 December 2026

**CrozzTube is compared live** (signed in): content with filter bar, “More Filters”, reset, bulk actions and empty state; reports with tabs, filters and review queue; website configuration with grouped sections and preview. Evidence: `d3cf133`, `SURFACES`, `.local/evidence/reference-comparison-2026-12-07.log`. The earlier “login needed” note is historical.

**WoltLab is compared live** (7 December 2026, read-only): entry through the WSC Local dashboard `http://127.0.0.1:9099/` → project `shr1nkr-qa` → “ACP öffnen”. The tab was signed in; no credentials were read or logged. Observed: media list with “Hochladen”, filter and empty state; tag list/editor; user list with quick search and filters; article category tree with one item, row activation and options; empty media-category list; category editor/add form; separate box and menu grids; configuration, templates, dashboard, system check, mail and statistics. The category editor’s “Choose category” dropdown switches the edited record; its “Parent category” field sets hierarchy. The live category dataset cannot prove a saved move/reorder because there is only one item. The 6.3 source’s `CategoryNodeTreeView` uses a dedicated handle and “Save sorting”; the user-online controller supports footer positions. The 6.3 header/footer article describes layout variants, mobile drawer and compact footer boxes. No equivalent in this QA instance: comment moderation, backup view and gallery module. The installer remains source evidence; a live install needs a separate instance. Evidence: `SURFACES`, `.local/evidence/reference-comparison-woltlab-2026-12-07.log`, `.local/evidence/woltlab-box-header-footer-2026-12-07.log`. The launcher is documented above; never alter the QA stack.

### Scope decision · 7 December 2026

4cms is a dev build on the way to a first release and targets **fresh installations only**. It does not take over existing data and provides no backward compatibility or database migration path for installed galleries. New tables and columns belong directly in the fresh schema; restore and switch-over rehearsals for legacy data are dropped. The existing upgrade notes in [UPDATING](UPDATING.md) stay marked as historical until a separate cleanup removes them. The owner made this decision on 7 December 2026.

### Required project coordination with Orqen

Use Orqen at the start of every work package and when resuming after an interruption. Run `python3 -I -B ~/.agents/skills/orqen/scripts/run.py project-handoff "$PWD" --task "<concrete task>"` from the 4cms checkout. Read the resulting project references alongside the native rules, ideas, status and evidence. Repeat the handoff for changed code and documentation with the affected paths. Use the existing 4cms test tools and independent review for high-risk changes. Orqen intake has no dedicated 4cms adapter at this handoff. Its generic report informs the workflow. Executed tests and live acceptance still need their own evidence.

### What 4cms is building

- **Product and delivery.** 4cms is an unofficial community modernization of separately acquired 4images 1.11. The two installation paths under discussion use a verified original archive for a fresh setup or apply 4cms over a matching 4images baseline. Broad migration of modified legacy installs remains a decision in I-55. Preserve the upstream name, notices and licensing. Use only the owner's `benjarogit/4cms` fork for project issues and PRs. Get owner approval for publication. [Project rules](../AGENTS.md) · [Integration](INTEGRATION.md)
- **Design and workflow.** Use WoltLab ACP and CrozzTube ACP for administration, with Tabler. Use AnkerGames and PortWatch for the Flowbite gallery structure and the WoltLab Plugin Store where it fits. CrozzTube supplies the shared visual direction. Support System, Light and Dark. Keep recurring controls consistent, fit the available space and verify keyboard, touch and narrow layouts. Walk each feature from its normal entry point through the saved result, including linked ACP and gallery behavior. Discuss the purpose, reference behavior and changes before implementing newly proposed work. [Surface register](SURFACES.md)
- **Engineering and evidence.** Keep PHP 8.4 as the minimum and test 8.4, 8.5 and 8.6 separately. Refactor affected PHP during feature work where warranted. Move browser code toward TypeScript incrementally and ship built assets. Reuse the existing `fourcms-dev` Compose instance at `4cms.localhost:8411`. Its PHP 8.5 demo and database were healthy at handoff. Keep original files, credentials, backups and local evidence private. Record the revision, checks and owner acceptance separately, clean up temporary fixtures and keep both changelogs current. [Project status](PROJECT-STATUS.md) · [Changelog](../CHANGELOG.md)

### Modernization scope for the next contributor

- **ACP.** Use WoltLab ACP for information architecture, compact administration lists and forms, clear feedback, and complete media and permission workflows. Use CrozzTube ACP for practical grouping, per-record actions and visual hierarchy. The category workflow must support deep trees, promoting or nesting categories, drag-and-drop and an explicit move control. Provide stable keyboard and touch access, a clear destination, permissions and feedback beside the affected row. Use grids, lists, tabs or disclosures when each suits the task. Review settings, batch uploads, moderation, accounts and maintenance one workflow at a time.
- **Gallery.** Use AnkerGames for the organization of the catalogue, spotlight, discovery sections and detail pages. Use PortWatch for compact information and interactions near their context. Use the WoltLab Plugin Store as an additional reference for catalogue views, categories, detail pages and features such as ratings or RSS. Apply the CrozzTube visual direction to the 4cms interface. Check home, albums and deep subalbums, details, search, rankings, saved media, uploads and other gallery states. Offer consistent grid, compact list and large-preview views where useful. Keep card heights consistent with long titles and use overlays and badges when they add information without competing with the main action.
- **Code and interactions.** Modernize the feature end to end. Review the data model and PHP, reuse shared behaviors across ACP and gallery, and measure performance where the change can affect it. Apply gradual TypeScript migration under I-62 as the touched browser logic justifies it. Choose sensible form controls, visible keyboard focus, readable contrast and restrained motion. Put short feedback in a snackbar and durable errors or results alongside the relevant controls. Reuse styling and interaction patterns across screens. Use minimalist synthetic media, nested categories and fixtures for empty, restricted, long-title and other relevant states.
- **Larger ideas.** Keep modular boxes, configurable front-page sliders and content placement, plugin installation and maintenance, scheduled jobs, the full WoltLab-inspired upload pipeline, image processing and watermark decisions, and search and infrastructure work linked to the roadmap. The user wants to build from small, useful foundations toward larger work and review the current feature as a whole before choosing expansions. The complete idea inventory and new additions remain in the ideas list. [Roadmap and owner notes](IDEEN.md)

### Current scope and open decisions

The project already has ACP tag management and date controls, category ordering and move feedback, the gallery header search and removable filters, image ratings, saved images and collection ZIP downloads, thumbnail repair and resizing, WebP previews, server import, approved IPTC credits, image moderation context, and comment composition and guest verification. Individual features have different acceptance and verification records. Do not infer completion of a whole feature from one accepted improvement. [Project status](PROJECT-STATUS.md) · [Owner decisions](IDEEN.md#entscheidungen-und-gesprächsvorschläge)

I-16 RSS is paused after contextual links and address copying. Shared feed generation and contextual placement were discussed and are awaiting their own implementation and acceptance. Keep the search-index Cron candidate under I-12 and the future slider and box configuration under I-32, I-33 and I-59. Before selecting a new task, read the owner's unsorted notes in `docs/IDEEN.md`. The file contains owner edits outside the latest commits. Preserve them and use the ideas alongside the inventory of existing features. [Ideas](IDEEN.md)

Tag synonyms

Revision `571e1df` implements alternate names and explicit merging in the existing tag editor. The demo at PHP 8.5.13 exercised the ACP workflow by authenticated HTTP and the gallery route in the integrated browser. The joint walkthrough ran on the demo on 7 December 2026: test tags, preview, confirmed merge, gallery search and the captured old address were checked visibly and the test data was removed. Revision `afbb35a` also fixes the separator left in the keyword field; the tag fixture passed on PHP 8.4.28, 8.5.13 and 8.6.0. The reference ACP could not be opened again, so the synonym UI comparison uses the previous observation and the WoltLab source. [Surface observations](SURFACES.md#tag-synonyms) · [Acceptance](../.local/evidence/tag-synonyms-live-acceptance-run1.log) · [Fix](../.local/evidence/tag-merge-separator-verification.log)

Subscribe to RSS feeds

After acceptance of the guest check, the next discussion candidate is the existing RSS entry point. On demo revision `c75897e`, the gallery, album and image footer links all led to RSS 2.0 with their own scopes. A contextual label and address copying are proposed. [Surface observations](SURFACES.md#subscribe-to-rss-feeds) · [Local walkthrough log](../.local/evidence/rss-subscribe-next-live.log)

Revision `6311ffb` adds the contextual link and copy button. The action copies the existing anchor URL, and the snackbar reports a successful clipboard write. [Verification](../.local/evidence/rss-subscription-verification.log)

Guest comment spam protection

The discussion priority after comment form acceptance is the existing guest challenge. Demo revision `20a4562` exercised image refresh and retained preview before submission. [Surface observations](SURFACES.md#spam-protection-for-guest-comments) · [Local walkthrough log](../.local/evidence/comment-captcha-next-live.log)

The approved guest-only change is implemented on revision `33dd66a`. It uses the existing comment verification setting, preserves draft values and checks the answer only on submission. [Verification](../.local/evidence/guest-comment-check-verification.log)

Gallery comment form

On demo revision `847dae4` (PHP 8.5.13), the existing comment form and the AnkerGames composer were exercised without posting. Revision `bae0e98` implements direct formatting and preview. Browser and PHP runtime evidence is recorded in the verification log. Quotes and spoilers are separate roadmap items. [Surface observations](SURFACES.md#gallery-comment-form) · [Local walkthrough log](../.local/evidence/comment-composer-next.log) · [Verification](../.local/evidence/comment-composer-verification.log)

Revision `4a6ca60` renders the preview inline after the integrated browser painted a blank frame. The draft stays unpublished. [Follow-up evidence](../.local/evidence/comment-preview-fix-verification.log)

Image approval context

Revision `95f1ddb` derives the queue’s audience from the same inherited album policy and current image-view rule as the gallery. The queue reads the IPTC confirmation and compares it with the current local file. It displays the state without exposing embedded credit values. Separate HTTP runs passed on PHP 8.4.28, 8.5.13 and 8.6.0. Orqen review checked the gallery permission combinations and the read-only path. [Demo observations](SURFACES.md#image-approval-after-user-uploads) · [Runtime and evidence index](../.local/evidence/moderation-approval-verification.log)

Confirmed image credits

Code revision `bade6c8` was verified on the existing demo. Keep the two credit columns available in both image tables and deploy the gallery receipt, detail template and ACP components together. Confirming a pending credit before moderation carries the approval to the published row. When moderation wins the race, the old uploader receipt fails closed and the published ACP editor can confirm the current proposal. Evidence includes revision, runtimes, local screenshots and byte checks. [Verification](PROJECT-STATUS.md#confirmed-image-credits) · [Evidence index](../.local/evidence/image-credit-verification.log)

Thumbnails during server import

The modern directory scan reports thumbnail status before selection. The import applies the shared gallery thumbnail defaults only to selected files without a matching thumbnail and with generation enabled. Generated files participate in the existing file rollback. Classic import keeps IPTC and additional fields and blocks transforms on originals. [Verification](PROJECT-STATUS.md#thumbnails-during-server-import) · [Tested revision and evidence](../.local/evidence/import-previews-verification.log)

Separate thumbnail and original resizing

The default ACP route uses gallery thumbnail settings. The original maintenance link opens a separate check that explains the displayed and downloaded file will be replaced. The existing private recovery directory is required for writes. Direct links to the read-only original check survive sign-in. [Verification](PROJECT-STATUS.md#separate-thumbnail-and-original-resizing) · [Live check](../.local/evidence/resizer-mode-live.log) · [Tested revision and evidence checksums](../.local/evidence/resizer-mode-verification.log)

WebP gallery previews

Deploy the generated gallery stylesheet, header, shared converter and thumbnail route together. The original upload format and all download links stay in place. The route makes a smaller WebP where GD supports it and keeps its derivatives in the existing protected application cache. The ACP cache action clears them. The original thumbnail is still available for each card. [Verification](PROJECT-STATUS.md#webp-gallery-previews)

Code revision `9d26228` was verified in the existing demo with the normal gallery navigation and header search. Browser evidence is in [the live run](../.local/evidence/webp-live-browser.log) and [the 320-pixel check](../.local/evidence/webp-mobile.log). Separate HTTP runs verified the upload flows and image rights on PHP 8.4.28, 8.5.13 and 8.6.0. The packaging rehearsal verified the original-archive integration, change activation and rollback. Large-catalogue load tests and release hosting remain open.

Repair missing thumbnails

The default writer uses the same effective settings as gallery upload and requires a fresh scan if those settings changed. The custom action takes per-run settings without saving them to gallery configuration. The category write lock, source proof and thumbnail association checks still guard publishing. [Verification](PROJECT-STATUS.md#repair-missing-thumbnails)

Remove single-file ZIP downloads

Deploy the media renderer, gallery templates and download route together. The original-file action and the saved-list archive remain available. Retired links on visible downloadable media return HTTP 410 with a link back to the detail. [Verification](PROJECT-STATUS.md#removal-of-single-file-zip-downloads)

Saved gallery images and ZIP count

Live verification is linked from [project status](PROJECT-STATUS.md#saved-images-and-zip-count). The collection page and ZIP endpoint share file selection and permissions. Deploy the changed routes and gallery assets together. Existing saved IDs stay in place. Named lists remain a separate idea under I-35.

Rate an image at the title

The star group, average, count and receipt share the image title area. The native form retains keyboard navigation, required selection and explicit submission. The demo checked the saved result, reload, album badge, rank count and the guest state without voting rights. The template changes and the stylesheet version must deploy together. Evidence and runtime results are linked from [project status](PROJECT-STATUS.md#image-rating-at-the-title).

Copy a gallery link from a category row

The category row menu now has a gallery-link copy action. Only a successful clipboard write triggers the three-second status. The copy address includes just the category and available language, with a manual fallback on clipboard failure. Review the pilot with the owner before reusing the status design for other actions. The live evidence, three fixture runtimes and revision are under `.local/evidence/category-gallery-copy-*`. [Verification](PROJECT-STATUS.md)

Removing search filters from results

The active-filter form sends a protected POST bound to the displayed search reference. The server removes the chosen key from the saved criteria and form values, issues a new reference and redirects to page one at the result heading. When the last criterion is removed the redirect opens the search field. The next refinement keeps the page size from the current results. Stale controls return to the search form. The full edit form and profile scope remain available. Evidence under `.local/evidence/search-remove-filters-*`. [Verification](PROJECT-STATUS.md)

Gallery header search

The regular form remains in a native disclosure. The browser requests title-prefix suggestions after a short debounce, discards outdated responses and keeps the full search available during errors. The search route uses its existing session and an explicit allowlist for both album and image visibility. Media must be active. Thumbnail links use files in the category thumbnail directory. Before accepting changes to the result filters, review the album and tag recovery scenario with the owner. Evidence is under `.local/evidence/header-image-search-*`. [Verification](PROJECT-STATUS.md)

Search index progress

The browser serializes the existing protected POST forms. Each confirmed response updates the saved status card and counts in place. The progress snackbar appears only while the counter is outside the viewport. Pausing during a request waits for the running batch and submits the pause with the returned cursor. After an uncertain response a read-only check recovers the saved count and requires a manual next step. The server-rendered forms remain available. Evidence and the tested revision are under `.local/evidence/search-index-progress-*`. [Verification](PROJECT-STATUS.md)

Search index completion

The final successful batch provides a one-time receipt in that administrator session. The matching GET consumes it independently of the completed job shown on the card. The search index and category ACP share the snackbar stylesheet. The batch progress enhancement and its verification are recorded above. Source revision, runtime checks and browser observations are under `.local/evidence/search-index-completion-*`. [Verification](PROJECT-STATUS.md)

Category move confirmation

The same row confirmation covers reordering. The browser removes the one-time receipt parameter after rendering. Used links redirect without a notice and keep a valid row anchor or fall back to the content anchor. Both flows were exercised live on the existing demo. The source revision and compact evidence are recorded under `.local/evidence/category-order-feedback-*`. Review the row treatment with the owner before applying it elsewhere. [Live comparison](SURFACES.md) · [Verification](PROJECT-STATUS.md)

A successful change of parent opens the saved destination and puts the one-time receipt under the relocated row. A recoverable move conflict renders the current tree and reopens the selection. A draft with a missing target or position starts at the saved location. The existing demo keeps Passstraßen under Architektur › Bögen und Treppen. Review the compact receipt with the owner before the next category change. [Verification](PROJECT-STATUS.md)

ACP timestamp editors

The published image, pending image, comment and account forms render native date/time input through the existing field helpers. The shared normalizer accepts native submissions with or without seconds and leaves each editor's storage and time-zone policy in place. The normal installer test checks native-field markup, saving and reopening. The browser evidence and revision are under `.local/evidence/acp-timestamp-*`. [Editor comparison](SURFACES.md) · [Verification](PROJECT-STATUS.md)

ACP calendar filters for images and comments

The shared helper interprets day bounds in the same time zone and display offset as the lists. It maps calendar bounds to half-open stored timestamp intervals. Exact times in existing links stay exclusive. For comment links the precise legacy path retains the database session conversion used by the comment editor. Both editors still accept precise saved timestamps. The date-range smoke fixture covers both list entry points and one-sided ranges, local transition days, validation and legacy times. [Project status](PROJECT-STATUS.md)

The user directory passes its two field pairs through the same date helper. Preserve the existing POST and opaque session search ticket when changing the filters or their display.

Central image tags

The existing development instance uses the central tag schema. Tag IDs serve the exact filters and stay stable during rename. Triggers retain compatibility with the current media writers, and the rename transaction updates the central name, media fields and affected keyword index. Fresh setup initializes the schema. The original and migrated database backups and the changed-file checkpoint remain under the private activation directory. Confirm the three workflows with the owner before closing the tag work. [Verification](PROJECT-STATUS.md) · [Update procedure](UPDATING.md#central-image-tags)

The ACP Tags destination hosts both the catalogue and its editor. Normal browsing opens the creation field. A row action switches the same field to rename and keeps the filtered list underneath. The preview can return to the draft, and an exact selection follows a renamed tag. Check the full owner workflow from menu to creation, library assignment, exact navigation and rename. [Surface register](SURFACES.md)

Parent album context on media cards

The shared image renderer refreshes the parent label for every card. The separate ranking renderer calls the same trail helper. It uses the gallery's permission-checked trail and leaves the parent line empty when the trail is hidden. Thumbnail cards and rankings link to the album of each card. The templates use a separate presence flag so a parent named `0` still renders. Compact layouts visually truncate the parent line while the link retains the full text. Evidence under `.local/evidence/card-album-context-*`.

Album paths in rankings

The ranking form renders the same permission-filtered native options as the rest of the gallery. The ranking scope resolver supplies eligible album IDs and the visibility flag. The home shelf and ranking detail navigation read the same eligible IDs. The result heading uses the same permission-checked trail as the breadcrumb. A requested unavailable scope keeps the generic selected option. Exact-album matching, the result limit and the metric and return URLs follow the existing ranking rules. Evidence under `.local/evidence/ranking-album-scope-*`.

Album scope in gallery search

The modern search form uses the native option list from the gallery navigation's permission-filtered tree. The gallery context selects the saved search album when rendering the search route. The result summary uses the permission-checked trail. When a direct grant permits the selected album but hides an ancestor, the form adds only the selected album and the summary shows only its name. The native form still submits the category ID, and the controller keeps the existing search and descendant matching. The older templates keep their category dropdown. Evidence under `.local/evidence/search-album-scope-*`.

Exact tag in the gallery refinement form

The existing form POST sends the validated exact-tag token only while its native checkbox is checked. An unchecked checkbox omits the token, which the current search controller already handles when rebuilding the search from the other submitted criteria. The server escapes the full label, including braces used by the template engine. The label is visually limited to two lines for long tags. The search summary and accessible checkbox name retain the full name. Evidence under `.local/evidence/search-tag-refinement-*`.

Unavailable detail response and session completion

The unavailable view renders inside a function. Its footer include now receives the request-scoped database, timing and compression variables used by the upstream footer. That include closes the connection and finishes the current session on the existing private 404 path. The installer check requests restricted media with GET and HEAD and verifies the private 404 headers, complete GET markup and absence of unexpected PHP diagnostics.

Shared active filters in the ACP

The shell renders the same links for the published image list, comment list and pending-upload queue. Links use each controller's normalized criteria and target the result heading on page one. The queue also uses the heading for ordinary GET filtering and previous/next links. The queue's return-to-entry and decision receipts keep their own targets. The stylesheet version is linked from the shared admin functions. Evidence under `.local/evidence/acp-moderation-filters-*`.

Applied filters in the ACP image list

The image-list view renders removable filters only after successful validation. Each link rebuilds the existing search route on page one from the remaining normalized criteria. Category removal also removes the dependent subcategory flag. The result heading receives native focus. A long label can wrap to two lines and keeps its full text in the accessible name. On validation failure the advanced disclosure opens if it contains a field error or submitted advanced criteria. Evidence under `.local/evidence/acp-image-filter-chips-*`.

Return after a download failure

The modern media detail and the download notice use the same validated browse destinations. A visible item keeps its detail route and the heading fragment. An unavailable item uses the original visible result context or the generic gallery fallback. An expired search points back to its form. The Lightbox ZIP notice retains page and size and uses the existing controls or empty-state target. The download checks still determine authorization and delivery before any notice is rendered. Evidence under `.local/evidence/download-origin-*`.

Return from an unavailable media detail

The modern detail route serves a generic private, uncached 404 for an unavailable image on GET or HEAD. The response is rendered before media data, ratings or comments. It reuses the known ranking, start-page and album returns. Search and Lightbox destinations depend on the validated origin. An expired search points to the search options and the localized expiry message. The normal neighbour heading fragment is present on the 404. The neighbour link condition checks the image ID so a title of `0` remains usable. Evidence under `.local/evidence/detail-unavailable-*`.

Focus after gallery pagination

The shared gallery pager appends each screen’s fixed result fragment to its existing escaped page URLs. Fixed fragments keep screen targets out of request-derived data. A result range describes the focused controls. The search options remain the target when the result set expires, and the Lightbox options move to the empty state when its last results disappear. Album page caches use a new version so existing pages acquire the updated links. Evidence under `.local/evidence/gallery-pagination-focus-*`.

Lightbox feedback in an album

The existing session receipt carries the affected image ID and matches the account and exact album route. The album bypasses the page cache for a consumed receipt, including older receipts. The currently visible album row supplies the HTML- and template-escaped name and card anchor. When there is no matching visible row, the same receipt gives a general result in the image section. The fragment and links use native focus. Evidence under `.local/evidence/album-lightbox-*`.

Return from nested gallery albums

Each breadcrumb ancestor carries the immediate child leading to the album currently open. The category route checks the current parent relationship and view permission. The visible branch receives the native focus target or the category page displays a generic fallback. Names remain escaped for both HTML and the template pass. Contextual responses bypass the page cache and the regular album cache uses a new version. The gallery login carries a valid subalbum target through the form, including a retry, and reconstructs its fixed fragment on return. The album route decides access after login. Evidence under `.local/evidence/subalbum-return-*` and `.local/evidence/postcard-ranking-login-*`.

ACP category branch state

The tree keeps a list of open branch IDs in session storage, scoped to the current tab and ACP path. The server exposes the validated target and any explicit outline override. The script merges a contextual return with the remembered branches and honours an explicit outline address. Bulk controls retain their server URLs. A filter temporarily follows the matches and clearing it restores the previous branch state. Invalid or unavailable browser storage falls back to the rendered tree. Evidence under `.local/evidence/category-branch-state-*`. The isolated UI fixture now supplies the starting focus that a real save redirect would set.

Gallery download options

The modern media detail renders the direct download and native ZIP disclosure in one group. Existing download links and permission checks determine which controls are available. The shared gallery disclosure handler closes the open choice on Escape or interaction outside it. The direct link remains primary, and the Lightbox button takes a secondary treatment when shown alongside a direct download. The existing download controller still delivers files. Evidence under `.local/evidence/detail-download-options-*`.

Gallery search focus

Both search form actions carry the native fragment for the existing result group. If an outcome exists, the group describes it using the outcome heading and help text. The quick search’s advanced link points directly to the keyword field on the advanced form. The controller still accepts the same criteria and keeps them as before. Evidence under `.local/evidence/search-response-focus-*`.

Neighbouring media arrival

The modern detail template appends the existing title fragment to both neighbour URLs. The fragment lets the browser focus the heading with scripts disabled. The controller still builds the routes and their permission-filtered context. The return link to the original Spotlight or catalogue retains its separate destination. On narrow screens the two thumbnails and captions line up at the start of their rows. At wider sizes the previews continue to frame the adjacent links. Evidence under `.local/evidence/detail-neighbor-arrival-*`.

Spotlight control order and direction

The script inserts the slide tab list before the first top-level step button. The control grid follows that focus order at narrow and wide sizes. The compact picker fits six dots in one line when there is room for their minimum hit targets. The enhanced stage reserves horizontal swipes while allowing vertical pan and pinch zoom. The chevrons, progress and horizontal input use the inherited direction. The initial server preview still works without scripts. Evidence under `.local/evidence/spotlight-controls-order-*`.

ACP settings confirmations

The settings redirect carries a unique result key and focuses the feedback. The session keeps up to twelve confirmations, scoped to the current account and destination section. A matching GET reads the result once. Ordinary visits and HEAD requests leave it available. A reused or unavailable receipt falls back to the current saved form and a neutral notice. The existing permission, validation, revision and persistence checks still determine the save result. Evidence under `.local/evidence/settings-receipts-*`. The activation-mail smoke check now counts only matching recipient headers and continues past messages for other recipients.

Gallery page-size preview

The ACP uses the same server-side calculation as the modern gallery. The preview represents a first visit, so a visitor's active override remains a gallery concern. The live preview validates the same integer bounds and recalculates after restored form values. Without scripts the server uses saved values or the submitted values on a failed save. The recognized predecessors of both upstream PHP files converge to their respective integrated versions. Evidence under `.local/evidence/gallery-page-size-preview-*`.

ACP file-check return

The session holds the current check and bounded findings. Report links carry the exact batch cursor and page. The shared image source leads to the same finding through the editor, save receipt and single-record removal. The audit route rechecks whether the row is available, including during an unfinished batch. A replaced batch or an older source without a cursor leads to a focused explanation and a link to the current check. Removal from the report uses its protected selection. Evidence under `.local/evidence/acp-file-audit-return-*`.

Gallery cache confirmations

Clearing the cache creates a random receipt key before processing files. The session keeps up to twelve results, each bound to the ACP account. A matching GET consumes its result. A normal visit or HEAD request leaves the pending confirmations available. The redirect targets the focusable feedback region. The inventory reads the current cache directory using the same managed-file rules as the clear action. Evidence under `.local/evidence/acp-cache-receipts-*`.

Compact gallery rows in short albums

The album stylesheet limits its column rules for short sets to the grid or native fallback. The selected compact list gets its own columns, and the large-preview layout controls its own widths. At narrow viewports the compact title spans its caption above the action. Album attribution can wrap rather than compress the author beside the comment count. Grid and compact-list previews share the outer keyboard focus outline. The unpaginated single-image presentation stays outside the view switcher. Evidence under `.local/evidence/compact-gallery-media-*`.

Move from filtered categories

Filtering hides rows in the existing tree. The move dialog still builds its choices and sibling positions from the complete DOM and uses the existing revision checks on submit. The row action remains available during filtering. A hint beside the position field explains the full scope and Cancel restores focus to the row menu. Drag and the one-step order forms stay disabled in the filtered outline. Evidence under `.local/evidence/category-move-filter-*`.

Category move placement

The move preview uses the same sibling list as its position select. It shows the destination path, position relative to the other entries at that level, and the proposed neighbours. An unchanged choice keeps Save disabled and says why. A successful move or reorder uses the current server ordering when it renders the existing confirmation. No placement data is written by the preview. Evidence under `.local/evidence/category-move-position-*`.

ACP media grid alignment

The grid aligns preview, title, status, metadata and optional file details with shared row tracks. The original grid stays usable without subgrid. Wrapping rules apply in both layouts, including the native file disclosure. At widths up to 26 rem the narrow list places the title below the preview on its own row. The view links the exact stylesheet revision, checked by the published-media integration test. Evidence under `.local/evidence/acp-media-layout-*`.

Gallery sign-in return

The guest menu and inline sign-in forms share a relative gallery destination and its navigation parameters. The account helper derives a fixed focus fragment from a valid return ID for Spotlight, album, search, ranking and Lightbox routes. An explicit subalbum target takes precedence on an album page. Evidence under `.local/evidence/media-sign-in-*`.

The login controller validates the return again before using it. It keeps the explicit form value on retry and falls back to the gallery home for unsupported destinations. The route and query allowlists keep form actions and session identifiers out of the nested target. Search uses the existing reference and expiry behaviour, and album and media routes check current permissions at the destination. Evidence under `.local/evidence/gallery-login-origin-*`.

Gallery comment field feedback

The detail controller assigns validation errors to the name, headline, comment and verification fields. The form keeps the native fragment, renders links to those controls, and combines the verification hint with its new error description. The upload and contributor forms use the same field feedback helper. General authorization or persistence notices keep their existing destination and writes follow the existing permission checks. Literal braces are escaped for the legacy template pass. Evidence under `.local/evidence/comment-fields-*`.

RSS feed scope

The modern RSS route preserves the incoming album and image arguments before the legacy bootstrap rewrites them. The gallery ID validator resolves those arguments for the feed queries. An absent album argument or explicit zero selects the global image feed. Malformed, missing-record and denied scopes return the established empty RSS response. The original, earlier suite and previous localized RSS controllers converge to the same output. Evidence under `.local/evidence/rss-scope-*`.

Lightbox card return

The legacy route continues to render the existing table. The modern collection shares the album card renderer and attaches the fragment target only to a currently visible card on the requested page. The current account, active records and current viewing grants define the result. A missing card gets a neutral message, including on the empty collection screen. Guests see the normal login state. Detail and contributor links use the same return path. The existing Lightbox operation receipts keep their own focus and scope. Evidence under `.local/evidence/lightbox-card-return-*`.

Album card return

The gallery validates the original album’s current viewing grants and page size before retaining a card context. At the destination, the current page searches only its rendered rows. Return requests bypass the album page cache and regular modern requests use a new cache key. The native fragment focuses the matching list item or a short notice. The detail breadcrumb represents the item's current album when its hierarchy is visible. Contributor removal and save receipts resolve the same validated origin. Evidence under `.local/evidence/album-card-return-*`.

Ranked card return

The ranked detail link carries the starting card ID through the existing navigation parameters. The current ranking rows determine the target. A matching card focuses its detail link. A missing card focuses the results heading with a localized explanation. The lookup never widens the filter or inspects an unavailable card. Contributor receipts revalidate the ranking scope and fall back to another visible destination if the scoped album becomes inaccessible. Evidence under `.local/evidence/ranking-card-return-*`.

Pending media correction

Field checks for title, album, account, date and URLs run before file replacement and the database update. Only a new assignment is checked against the account directory. The explicit Guest and existing administrative default are retained. The form names saved accounts that disappeared without silently changing their assignment. Additional fields use the same schema-backed allowlist in the editor and writer. File validation reports the affected input after compensating any staged replacement. If compensation or persistence is uncertain, the summary retains the existing attention message. The native form fragment focuses the summary and each link targets its input. Evidence under `.local/evidence/pending-editor-feedback-*`.

Replace the generic pending-media return

The editor passes the pending ID as a navigation hint in the original queue route. The bounded result set determines whether to focus the entry or a short notice. The hint never alters the query or the approval payload. Save receipts still focus the confirmation first and only a GET consumes them. The editor and queue use the same stylesheet URL with a content-derived version. An optional pending ID adds the return link when the row remains on the effective page. Evidence under `.local/evidence/review-row-return-*`.

Gallery upload field errors

The upload service returns field errors by input name. The modern form places the summary at its native action fragment and associates field errors with their visible controls. The same form receives the submitted values. An unavailable album can lead to the existing category picker. An unavailable form shows the message without a link to a missing control. View escaping preserves literal braces before the legacy template pass. An uncertain write uses the same focus target with a status message and no retry form. Evidence under `.local/evidence/upload-field-feedback-*`.

Public upload confirmation

The redirect jumps to the focusable heading. Matching HEAD requests return without consuming the receipt. Receipts belong to the authenticated account and use the same session storage as the account. On GET the receipt uses the current visible path of the original destination. A direct upload is a candidate for a link only when the currently published record belongs to the contributing account and the gallery ACL allows the current category. The review queue still handles the pending entry and the upload receipt records that it was submitted for review. Evidence under `.local/evidence/upload-receipt-context-*`.

Adjacent media previews

The detail route passes its authorized neighbor rows to the same local-thumbnail reader used elsewhere in the gallery. If a thumbnail is unavailable, the media type supplies a decorative symbol. Titles and localized directions name the links. A sole link spans both desktop columns. The gallery keeps its normal native detail links and rendering without scripts. Evidence under `.local/evidence/detail-neighbors-*`.

Gallery context in ACP comment moderation

The editor and deletion review share a link that opens the existing, permission-checked gallery destination in a new tab with `noopener`. The start of the link identifies the action and the tab change in the current language. The results link still uses the current tab. Native opening preserves the form, selection and return context without JavaScript. Evidence under `.local/evidence/acp-comment-preview-*`.

Embedded image data on detail pages

The modern detail template exposes only populated IPTC and EXIF groups. Each native disclosure names its description list and indicates its open state. The original extractor supplies values and the detail route checks access. The row templates pair each term with its value. The detail stylesheet stacks the pair on narrow panels and wraps long text. The test JPEG is generated with synthetic APP1 and APP13 metadata. Evidence under `.local/evidence/detail-metadata-*`.

Gallery thumbnail status and title layout

The shared thumbnail template groups New and rating. CSS positions the group inside the frame and leaves pointer events to the underlying link. Compact cards keep New at the bottom and ratings at the top. Large previews use the available card width to stack media and details. Existing Spotlight and ranking templates retain their own positioning rules. Evidence under `.local/evidence/thumbnail-status-*`.

Category operation confirmations

The administrator session keeps the twelve most recent category receipts. Only a GET on the overview with the matching receipt key consumes one. The native fragment marks the specific confirmation or replay notice. The receipt links to the current persisted record and shows the effective category-view rule, which may have changed since that operation. Evidence under `.local/evidence/category-scoped-receipt-*`.

Album section navigation

The header links appear when both the child and media lists are present. The child count comes from the same permission-filtered rows as the rendered subalbum cards. This also covers a direct grant below an unlisted ancestor. The media count uses the same direct result total as pagination. Native fragments focus the subalbum heading or the existing media controls. A media breadcrumb with an album origin preserves its page and size and uses the same target. Evidence under `.local/evidence/album-sections-*`.

Return to the search card from the details

The detail origin carries the card ID with its existing search reference, page and size. Neighbor links and detail actions retain the origin. On return the server checks the ID while rendering the current results. One native fragment names the matching card or the results header. A missing result is explained without looking up its title. The contributor receipt uses this same return when the media becomes unavailable. The accessible card name preserves literal braces through 4images template rendering. Evidence under `.local/evidence/search-card-return-*`.

Comment moderation search and correction

Native fragments distinguish the results, the edit or deletion feedback and the one-time receipt. A validation summary links to the same field IDs and uses the visible labels. Invalid advanced filters open the disclosure on the server. Only a matching GET consumes the receipt. The comment stylesheet URL carries its checksum prefix. Cancellation uses the existing list reference before focusing the results. Evidence under `.local/evidence/comment-navigation-*`.

Account return and feedback focus

The return from the editor uses the existing directory search reference and page and includes the account ID. The list resolves that ID against the results already visible on the page. A changed filter match, deleted account, expired search or empty results page still has a focusable notice. Search redirects, pagination and account form submissions use native fragments. Evidence is under `.local/evidence/directory-focus-*`.

Lightbox return after removal or clearing

A collection POST redirects to the last available page when needed and carries the explicit page size. The same visibility filter counts media before rendering and after a write. The scoped, one-time receipt is rendered between the toolbar and cards or immediately before the empty state. Collection failures place an alert there too. Existing checks determine which media can appear. Evidence is under `.local/evidence/lightbox-collection-feedback-*`.

eCard feedback and focus

The validator reports errors by field. The controller renders a focusable summary and the input keeps its original label and help text alongside the error. A native fragment targets the summary, the preview heading, the returned form or the one-time receipt. If the image is unavailable when the receipt is opened, the receipt offers a link to the gallery. Card ownership, delivery and retry behavior follow the existing checks. Evidence is under `.local/evidence/postcard-feedback-*`.

Local dates for published images

The editor formats the stored instant with the configured PHP time zone and the gallery display offset and uses the same round-trip validation as pending moderation. The edit revision binds the form to both values. A value that matches the stored instant's displayed clock time preserves that instant. A date alone is accepted as local midnight where that midnight exists. Date filters use the same time zone and retain their strict before and after comparisons. The form hints identify the zone. Existing timestamps require no conversion. Evidence is under `.local/evidence/published-date-*`.

Return to the featured image

All three showcase links carry the same image ID. The common detail context retains that origin through album neighbors and detail actions that use the shared return query. The return reloads the gallery with that ID and focuses the showcase section. The home renderer uses the existing active-image query and current category and image read permissions. The same fragment works when all available images are gone. The unavailable notice is linked to the focus target, and rotation starts paused. Editing receipts also use this return when the edited image becomes unavailable. The gallery header references the revised script digest. Evidence is under `.local/evidence/spotlight-return-*`.

Review and return for ACP image deletion

The confirmation renders its totals from the existing deletion plan. Canceling a confirmation for one selected image uses the existing row target when available. Reviews for several images and completed deletions use the existing list or batch destination. Successful POST redirects and rejected confirmations use a shared focus fragment. HEAD can inspect the receipt without consuming it. The exact plan check and file handling retain their existing behavior. Evidence under `.local/evidence/acp-image-delete-review-*`.

Error navigation in the ACP image editor

The form action and save redirect use the same response fragment. The editor renders one target for validation, saved feedback or an IPTC preview. Known errors link to the IDs of their controls using the same display labels as the form. General errors remain text. Revision conflicts and missing images expose the response target in their notices. Evidence under `.local/evidence/acp-image-error-navigation-*`.

Save confirmation in the ACP image editor

Each successful edit issues a bounded session receipt with the image ID, originating source and account. A matching GET consumes it. The redirect targets the focusable status message and the view uses the existing back route for its nearby action. An expired list context keeps the confirmation and uses the general image list as the return destination. Index and cleanup feedback travels with the save. IPTC suggestions still use the draft feedback. Evidence under `.local/evidence/acp-image-save-receipt-*`.

Focus after ACP media list navigation

The GET filter, reset and pagination links share a fixed fragment. Each response renders one destination for that fragment, using the count heading, empty heading or error summary. The edit return retains its separate row target and missing-row notice. Filter parsing, locale transport and the bulk form entry point keep their existing routes. Evidence under `.local/evidence/acp-image-results-focus-*`.

Native album choice with full paths

The gallery tree generates the options during the same permission-filtered walk. Each option retains the stable category ID and includes the ancestor path. The current category selection follows the existing page context. Native required-field validation stops a blank submission. The form transports the same GET route, language and session context. Existing legacy templates retain their own dropdown. Evidence under `.local/evidence/album-jump-paths-*`.

Keyboard navigation in album matches

Both gallery result lists move focus between the input and existing native links. The matcher and displayed ancestor paths continue to use entries from the permission-filtered category tree. The menu clears its filter on Escape. The quick search dialog closes on Escape and retains its full-search submit path. Evidence under `.local/evidence/album-result-keys-*`.

Return from a discussion to the media

The comments header links to the focusable heading within the same document. Only the fragment changes. The comment anchor, composer link and direct links to comment articles keep their targets. The template renders the return when the media item allows comments and category permissions let the visitor read them. Evidence under `.local/evidence/discussion-return-*`.

Rating action on media details

The detail template places a labelled jump link next to the read-only average and count. The target retains the existing rating fragment and comes before file facts and optional EXIF and IPTC sections. Voting permission and available feedback determine when the link appears. Vote submission still uses the native radio group and explicit button. The browser test checks the link and target order. Evidence under `.local/evidence/detail-rating-position-*`.

Keyboard navigation in the settings finder

The finder moves focus between native links for visible results and the search input. Native link activation retains same-section fragment handling, selected radio focus and cross-section navigation. Browser coverage exercises both destinations and the existing synthetic finder test covers unsaved changes. The manifest creates the original 4cms asset on fresh installations and recognizes the previous installed digest. Evidence under `.local/evidence/settings-keyboard-*`.

Active ACP navigation in short windows

The shared script finds the current link or active group heading and adjusts only the navigation scroll container. Desktop initialization reveals an offscreen active entry without focusing it. Breakpoint focus transfers prevent page scroll, and the enhanced navigation stays out of normal document flow while moving into the drawer. The initial compact drawer opening centers the active entry. Reopening retains the drawer's recorded position. The native disclosure remains usable with scripts disabled. Evidence under `.local/evidence/acp-nav-current-*`.

Ranking result focus

The native GET category form, metric links and category reset target the focusable heading above the ranking. The heading identifies the measure and describes its current scope, with a count of the displayed cards where available. The renderer obtains that count while rendering the existing limited and permission-filtered result set. The visible empty-state message is part of the focus target’s accessible description. Evidence under `.local/evidence/ranking-results-navigation-*`.

Ranking card hierarchy

The renderer keeps the selected metric first in the definition list. The gallery styles give that row and the rank badge fixed visual positions. The grid aligns attribution below the metrics and overlays the media type on the preview. The rank includes a localized prefix in the detail link's accessible name. The existing list, grid and large preview use the same markup. Evidence under `.local/evidence/ranking-card-metrics-*`.

Lightbox feedback on home shelves

Only the home route accepts the two shelf values from the card form. The POST uses the existing permissions and CSRF validation. Its receipt remains keyed to the exact destination and account. A matched receipt sends the status to the home template and suppresses the generic header message. The popular shelf status stays near the discovery navigation if the shelf has emptied. The fragment focuses the status without JavaScript. Evidence under `.local/evidence/home-card-lightbox-*`.

Direct links from home shelves

Only the two known home shelf identifiers are accepted, with the popular shelf requiring the global view ranking. Neighbor queries use the shelf limits and visibility rules. The home return resolves to the corresponding fixed fragment. If the popular shelf has become empty, its anchor moves to the discovery navigation. Lightbox redirects and contributor receipts reuse the validated origin. Spotlight links continue to open the media detail in its normal album context. Evidence under `.local/evidence/home-card-origin-*`.

New images browsing order

The home route and the pure New images search share descending date and ID ordering. The details route uses the saved search form to select the same order when resolving neighbors and naming the return link. Combined searches, album browsing, rankings and Lightbox retain their respective orders. Evidence under `.local/evidence/home-order-*`.

New images on the gallery home page

The home route keeps its existing ordered, permission-filtered candidates for the spotlight. It renders a New images card only when the stored date is on or after the cutoff shared with public search. The cutoff reads the existing ACP setting. Popular media can appear regardless of date. Evidence under `.local/evidence/home-recency-*`.

Home spotlight descriptions

The shared media renderer passes the formatted description to the modern home template. The excerpt removes formatting, normalizes whitespace, bounds the text at 150 graphemes plus an ellipsis when truncated and escapes it for the gallery template. The existing public media query determines which slides are eligible. The demo loader uses the ACP editor to seed descriptions for six matching examples and update their search index. Evidence under `.local/evidence/spotlight-excerpt-*`.

Search page-size changes

The search checks any supplied result reference and validates the form before responding. The page-size control always submits the reference. A direct submission without a reference continues to use the current session search. After counting the visible results, an accepted size change returns HTTP 303 with the current reference, selected size and page clamped to the last available. The new address applies to result types such as exact tags and profile media. A replaced search still expires its old form. Evidence under `.local/evidence/search-size-*`.

Album page-size changes

The album uses the existing form validation and checks album visibility before redirecting. A valid size update returns HTTP 303 with the new size and a page within the visible results. The controls receive focus when the album contains visible media. Ordinary GET pagination keeps its existing behavior. Evidence under `.local/evidence/album-size-*`.

Lightbox page-size changes

After the shared page header validates the form, the gallery Lightbox clamps the requested page against the visible item count. A successful size update returns HTTP 303 with the selected size and page, and the page controls receive focus when visible. The URL also supplies the starting size for subsequent requests. Evidence under `.local/evidence/lightbox-size-*`.

Neighbors in the selected public ranking

The ranking cards and details share the ranking scope, sort order and ten-result query. Ranking navigation uses the current query when the detail opens. A changed score or visibility can reorder the results between requests. Search and Lightbox retain their own neighbor ordering. Evidence under `.local/evidence/ranking-neighbor-*`.

Gallery contributor field feedback

The validated input returns a field-to-error map with the retained values. The controller resolves the current language and renders accessible descriptions beside standard and custom inputs. Keyword and comment-visibility fields keep their help text. The existing permission, revision and persistence checks govern every save. Evidence under `.local/evidence/contributor-errors-*`.

Comment moderation confirmations

Each successful mutation stores a bounded, single-use receipt with the originating list context. Only the matching redirect consumes it after the list query succeeds. The native fragment focuses the status, including after a deletion that shortens the last page. The gallery links continue to target the individual comment where available. Evidence under `.local/evidence/comment-moderation-*`.

Moderation receipt focus

The shared redirect for review decisions and pending-image edits appends the result fragment after the receipt query. The named region is focusable on arrival and includes the per-image action when a gallery link is available. The response still uses its original filters and a one-time receipt. The directly comparable batch outcome in the reference ACPs remains open. Evidence under `.local/evidence/review-response-*`.

Resize preview counts and response focus

The scan flags a preview that stops at the selected number of eligible files or omits skipped files. The ticket keeps that flag through validation and recoverable errors. If the private recovery check fails, otherwise eligible rows are counted with their blocked status. An existing confirmation keeps its selections for a retry. Form actions and the receipt redirect target the first resizer notice or result. The shared request guard handles rejected methods and invalid CSRF tokens before the resizer view. Evidence under `.local/evidence/resizer-preview-response-*`.

Correcting settings for the resize preview

The GET form identifies invalid category, file type, mode and numeric fields and preserves valid values, including quality zero. The server requires only the dimensions used by the selected mode and issues a confirmation ticket after validation. The confirmed settings still come from the server-side ticket at write time. Evidence under `.local/evidence/resizer-settings-*`.

Recovery prerequisite in the resize preview

The preview uses the same private recovery directory check as the write path. Suitable files still show their before and after dimensions when recovery fails the check. The response explains the prerequisite and issues a new confirmation only when it passes. If a valid ticket already exists and recovery or the writer is temporarily unavailable, eligible selections are retained. The final replacement still verifies and writes its recovery data before the original changes. Evidence under `.local/evidence/resizer-recovery-preview-*`.

Auto-Thumbnailer preview and response

The scanner stops when it reaches the selected number of eligible images and displays at most that many skipped entries. It marks a limited preview when either bound is reached and more results can be absent. The preview ticket carries that flag through validation and a busy writer response. The scan, creation form and receipt redirect share a native fragment. The first notice or result in the Thumbnailer view receives it. The shared request guard handles rejected methods and invalid CSRF tokens before this view. Evidence under `.local/evidence/thumbnail-preview-*`.

Correcting Auto-Thumbnailer settings

The controller redisplays selected eligible images on a validation error or a busy writer. Invalid numeric fields are empty and marked, and an invalid resize mode leaves the radio group unselected with a correction message. Valid options remain in the form. The same preview ticket is available for resubmission. Evidence under `.local/evidence/thumbnail-settings-*`.

Focus after submitting a server import form

Both form actions and the POST redirect target the same response fragment. The notice, receipt or scan preview receives that ID exclusively and can take focus without becoming a tab stop. The ACP stylesheet keeps the destination below the sticky navigation. The shared request guard still handles rejected methods and invalid CSRF tokens before the import response is rendered. Evidence under `.local/evidence/import-response-*`.

Scope when opening advanced import tools

The preview link passes the category and subcategory choice as GET parameters. The adapter verifies the category and sets only the classic form’s scope defaults. The classic scan and registration still run through their original POST actions. Evidence under `.local/evidence/import-classic-scope-*`.

Server import preview limit

The scanner marks a preview when it stops at the 50th importable file or leaves out a file from the other results. The existing scan order and limits still apply. The session ticket carries the flag for validation and lock-error responses. Tickets issued by earlier versions remain usable. Evidence under `.local/evidence/import-preview-limit-*`.

Server import title validation

The controller keeps display errors and selections on the request’s copy of the scanned rows. Corrections preserve titles for selected, importable rows. If an invalid title cannot be displayed safely, the marked field is left empty so the file’s suggested title cannot be saved by mistake. The preview ticket remains valid for the corrected submission, and original file checks stay in place. Evidence under `.local/evidence/import-title-*`.

Continue pending images after a partial save

The batch context stays constant. Input errors rotate the submission ticket, and a completed write consumes it. A busy writer preserves the ticket. The PHP session binds the context to the administrator and validates its timeout. The existing limit of six recent batches and 30-minute lifetime apply. The image editor recognizes the receipt directly in the session, so it remains reachable independently of image-list navigation. The form stays open when a saved record opens in another tab. The return link and a refresh restore the most recent server-received fields and errors. Select local files again after a failed upload. After a successful retry, the same receipt shows the accumulated results. Evidence under `.local/evidence/batch-resume-final-*`.

Browser history after visiting a saved batch image

On revision `d0c1fab` an isolated PHP 8.5.13 fixture saved the first image, forced a recoverable failure on the second and then opened the first in the ACP editor. Chromium restored the second image and its locally edited title through Back. Firefox opened a fresh batch. Reloading opened a fresh batch in both browsers. The editor’s Cancel link points to the image list. The local browser probe used a loopback HTTP relay with the original cache headers. This establishes where a dependable return path is needed. The comparison and open workflow decision are in the surface register. Evidence under `.local/evidence/batch-return-browser-run3.log`.

Edit links in the ACP batch receipt

The result link takes its accessible name from the original batch position and its destination from the persisted image ID. The integration check follows links after both a partial save and a retry. It verifies the title loaded in the editor and that the pending entry can still be saved after visiting the first editor. Evidence under `.local/evidence/batch-receipt-link-*`.

ACP batch retry numbers

The controller keeps original image positions in the session receipt and carries them into the next form ticket. Form field names, DOM IDs and error associations remain consecutive. Tickets and receipts without position metadata fall back to their existing numbering. The smoke check covers a partial save, a subsequent invalid submission and a successful retry. Evidence under `.local/evidence/batch-positions-*`.

Compact gallery tag disclosure

The detail template puts the tag group after the core media facts. The shared renderer shows up to three distinct tags of at most 48 characters. Longer labels and any other tags are available in full in the native disclosure. Search destinations, tag escaping and text-only display for oversized values use the existing tag handling. The current demo has three tags on image 13 and six on image 16. The gallery asset build regenerated the CSS from `dev/gallery-assets/details.css`. Evidence under `.local/evidence/public-tag-disclosure-*`.

Compact tag field

The shared tag editor keeps the submitted textarea as its data source and script-free fallback. Existing entries are buttons inside the same field as the typing area. A tag can be edited directly, with focus returning to the input. An empty edit preserves the saved tag until Enter confirms removal. A keyboard-focused tag can also be removed with Delete or Backspace. Duplicate edits preserve the original tag, and unfinished input method composition does not change the submitted value. Both asset references use updated content hashes. Evidence under `.local/evidence/compact-tag-editor-*`.

ACP image tag status

The native Tags select is part of the main image search. It combines with the existing filters and travels with the return to a filtered page. The shared list and grid card shows a neutral tag badge. Counts use distinct complete tags after trimming separator whitespace. The current Demo image “Gewebe aus Licht und Schatten” has three assigned tags. Evidence under `.local/evidence/acp-tag-filter-*`.

Exact tag navigation

The modern detail page links a complete assigned tag to the existing search catalogue. The result criteria carry the tag and the refinement form passes it onward. The comparison preserves spelling and capitalisation and trims whitespace around separators. Tags over 2048 bytes remain visible as text so the generated URL stays within server limits. The query checks the stored tag string with the existing visibility rules. Benchmark the tag membership scan with larger representative catalogues before choosing an index for it. Evidence under `.local/evidence/tag-search-*`.

Media tag terminology

The approved wording is locally deployed. Patch manifests cover the original German, English and Spanish language files, and both UI bundles reference the updated copy. The pending design topics are tag placement and exact matching from the detail page, the compact editor and tag presence in the ACP image list. Evidence under `.local/evidence/tag-terminology-*`.

Reconcile a category editor draft

Under the category lock, the editor compares the stored record revision and the effective visibility of the selected parent with the submitted snapshot. The native form carries that snapshot as well. A conflict response keeps the draft visible, identifies a lost placement, and offers the current editor separately. The saved visibility is added when the client-side proposal differs. The hits baseline distinguishes an explicit counter change from visits logged while the editor was open. A replacement counter value on a validation response becomes the new baseline. Evidence under `.local/evidence/category-editor-draft-*`.

Visibility in the category move dialog

The dialog uses the same visibility levels as the category tree and gallery. For a different parent, the displayed level is the stricter of the category's own rule and the destination's effective rule. The preview describes the category access level. Account-specific grants and media permissions continue to apply in the gallery. Before writing, category moves compare the submitted rule and the revisions for the source and destination chains under the existing lock. A stale snapshot requires reopening the list. Evidence under `.local/evidence/category-move-access-*`.

Saved category context

The overview receipt renders the current saved hierarchy and leads to the tree, the saved public route, and the upload form after creation. The receipt receives keyboard focus after a save. Its tree link opens the relevant branch with the existing reveal logic. A regular URL with a fragment provides the same destination without scripts. The editor opens the saved gallery page separately from the draft, and category permissions still govern guest access. Cancel and the editor's overview breadcrumb return to a named row. Before snapshots and current screenshots for the nested category walkthrough are local. Evidence under `.local/evidence/category-saved-context-*` and `.local/evidence/category-workflow-before-*`.

Home confirmation for list page size

The home form reuses the native gallery size control with its own label and return fragment. The fragment focuses the control's feedback region after a submission. The home shelf lengths are independent of this preference. The feedback uses the size used on the current response. A valid modern request writes the preference only after the existing form-token check. Rejections leave the current session value intact. Evidence under `.local/evidence/home-size-feedback-*`.

Next visible workflow review

Review category management as a whole, from finding or creating a category through changing its order, parent and visibility to verifying the result in the gallery. Use the existing category tree, editor and public album as the starting point for the comparison with the matching CrozzTube and WoltLab ACP screens. The review should show before-and-after views and include a nested branch on a wide and narrow screen, keyboard placement, inherited access and a guest view. The open design questions belong with that workflow. Check whether the Snackbar idea improves feedback for category changes before turning it into a general component. Review Lazyload with measured catalogue load behaviour. Discuss masonry with the existing catalogue views and extra slider variants with the homepage layout controls (I-32, I-33 and I-59). These additions need a decision before implementation.

Gallery page size

The page header derives options from the configured increments, adds the default and active sizes when the modern selector is enabled, and sorts and deduplicates the result. The existing allowed interval, session behaviour and URL return context still govern the requested size. A save in the ACP Images section supplies the same values. The Images settings group explains the controls for paginated views. The classic templates retain their size controls. Evidence under `.local/evidence/gallery-page-size-*`.

Selected view on sparse album pages

The gallery uses the server-rendered pagination to distinguish a short page in a browsable album from an album with one item. The former keeps the common view selector and a regular column in grid mode. The choice remains local to the tab and survives a detail-page return. The native pagination and media link remain available with scripts disabled. The album stylesheet drops its thumbnail badge background override so the shared foreground and background colours apply together. Evidence under `.local/evidence/album-page-view-*`.

Category move destination

The placement dialog and editor share a searchable parent picker. The dialog rebuilds its choices for each source and retains the parent and position proposed by dragging. Choosing a destination refreshes the form’s target revision and permitted sibling positions. Escape first closes the picker and returns focus to its button. The move continues to use the existing server checks for stale or invalid destinations. The gallery breadcrumb follows the saved hierarchy. The two ACP reference tabs were unavailable to this chat. Evidence under `.local/evidence/category-move-picker-*`.

Compact album rows and named Lightbox actions

The album’s full-width metadata rules skip the compact list, which gives the title and metadata one track and the Lightbox button its own track. In compact gallery lists the comment label is available to screen readers while the icon and count are visible. The view and post permission checks still determine which actions are rendered. The common Lightbox action uses the saved media title in its accessible name. Evidence under `.local/evidence/compact-album-actions-*`.

Scroll position in the compact ACP menu

When opening for the first time on a page, the drawer scrolls only its navigation to show the current page, or its group heading when the current link is collapsed. The close button receives focus. Subsequent openings reuse the last navigation offset for that document. Closing restores focus without scrolling the work area. The existing inline fallback with scripts disabled remains available. Evidence under `.local/evidence/acp-drawer-position-*`.

Retry for native media playback

The modern browser script adds a secondary action after a media error. A recognized network interruption gets a specific message. Explicit activation reloads the current source, and late promise results are tied to the retry that initiated them. Actual playback clears the notice. The browser's native controls remain available with scripts disabled. The retry creates no download action and never changes the saved source. Evidence under `.local/evidence/playback-retry-*`.

Media without an installed preview

The modern media view resolves the installed template before parsing it. It keeps installed custom renderers and tries JPG for JPEG if a separate JPEG renderer is absent. If no renderer can be used, detail pages use the common file card, and album and spotlight calls use the existing thumbnail renderer. The card distinguishes file resolution from preview policy and shows the registered `allow_download` state. The file card itself only loads local thumbnail artwork. It neither contacts the original nor relaxes the download check. Evidence under `.local/evidence/media-detail-fallback-*`.

Upload review blockers and stopped batches

The queue joins the assigned album and shares the staged source classification used by approval. An omitted preview is allowed. A URL reference is checked for its supported form without fetching it. The hints describe known blockers before approval. The existing permission, file and database checks still determine the operation’s result. If it cannot be confirmed, the batch adds a separate skipped result for each remaining approval or rejection without attempting another write. The queue reads the receipt after loading its results, so a failed load keeps it available. The public upload receipt remains private, and successful approvals still offer a link when the gallery detail is accessible. Evidence under `.local/evidence/review-readiness-*`.

Gallery availability in the ACP image editor

The list and editor use the same check for the saved active flag, the existence of the assigned album and the same album and media view permissions used by the detail route. The editor shows the saved state even when validation returns a proposed visibility change. The gallery link opens a separate tab and uses the ordinary detail page, with the current account’s access. The text is available in English, German and Spanish. Evidence under `.local/evidence/image-gallery-target-*`.

Returning from the ACP image editor

The image editor adds the current image ID and a fragment to the route associated with the existing search reference. The list treats the ID as a presentation hint and only targets a record already on the authorized results page. If it is absent, the page targets a localized hint between the filters and results. The native fragment works in both layouts and with scripts disabled. The original filter and page size stay in the route, and the existing pagination clamp handles a shortened result set. Evidence under `.local/evidence/image-return-*`.

Keyword entry controls and status

The ACP image forms and the public upload and owner editor share one stylesheet and script, each referenced by its content revision. The Add button is available after composition ends and commits the draft when activated. Enter, comma, paste and individual removal use the same list. Explicit changes update a local status region without moving focus solely to announce the message. Native submission still uses the original named textarea. Untouched legacy entries retain the original textarea value. Evidence under `.local/evidence/keyword-actions-*`.

Lightbox feedback and separate tabs

On add, remove and clear the modern gallery issues a separate receipt for the active account and normalized return route. The matching GET consumes it. Other routes, parameters and HEAD requests leave it pending. The session keeps the six most recent receipts and the destination has a native fragment target. The save operation and existing permissions remain authoritative. A failed write produces a localized message without leaking the diagnostic into the response. Evidence under `.local/evidence/lightbox-feedback-*`.

Gallery rating submission and confirmation

The modern detail validates the posted score and item ID against the route after the usual form check and media access check. The existing rating writer applies current voting permission and updates the average and count. A failed write produces a localized retry message. The POST redirects to the rating section on the canonical detail URL with the existing catalogue origin. The one-time receipt is scoped to the current session and exact media ID and consumed on GET. The session and recent-vote cookie still establish the later already-rated state. Evidence under `.local/evidence/gallery-rating-*`.

Return paths in the ACP user directory

Each administrative row action and the bulk removal form carry the directory page and, for a filtered search, its opaque session reference. The account editor and the membership and personal-permission selectors pass that origin through their native forms. The removal confirmation binds the return path to the selected IDs, and its receipt retains it even when the one-time message has been consumed. The existing directory reads only searches held by the current session, keeps up to eight, expires them after 30 minutes and clamps the result page after deletion. A direct link without an origin returns to the general directory. Evidence under `.local/evidence/directory-origin-*`.

Category cards, child links and visible media totals

The public category cards use the existing category visibility rules to collect descendants and the media-view rule to count active media and compute the New indicator. The home total uses the same permissions. The modern list and its totals are rendered with live permissions, including when caching is enabled for other pages. The category preview limit caps the direct child links in existing order. A value of zero hides the preview links. The parent album lists all visible direct children regardless of the limit. The preview suffix gives their remaining count and takes the reader to the section. Evidence under `.local/evidence/album-card-*`.

Home slide selector and keyboard sequence

The selector uses linked tabs and panels. The active option holds the only sequential tab stop in the selector. The previous and next buttons precede the selector in keyboard order, and the active preview follows it. The control strip stays visually beneath the artwork. Only the active slide exposes links. The server renders the initial preview and its link, including for a single preview or when scripts are disabled. The existing active-media and category visibility checks remain the source of the featured entries. Evidence under `.local/evidence/spotlight-tablist-*`.

Empty search results and profile scope

The search route preserves the submitted keywords, account scope, permitted album and form choices. One native disclosure opens on a recoverable empty result. Missing or restricted album names are omitted from the criteria. An unavailable or empty profile offers a direct route to a general search. When refinements are active on an available profile, a separate reset uses the same account ID. The ACP controls category visibility through the existing permissions. Evidence under `.local/evidence/gallery-search-refine-*`.

Gallery placeholders for absent thumbnails

The modern thumbnail renderer and the ranking cards use the same local symbol for each stored media type. A preview link still has the media title as its accessible name. The symbols make no network request and need no script. When a preview was accepted by the existing thumbnail lookup, it is rendered through the ordinary image path. Existing media detail checks determine whether the original can be shown or played. The legacy template family still uses its existing file icons. Evidence under `.local/evidence/gallery-media-placeholder-*`.

Media types in the featured area and catalogue

The common media renderer derives a short label from recognized stored extensions. Rankings use the same presentation helper. Still images have no redundant type label. The home spotlight uses the existing permitted detail URL for its server-rendered action. The slider reuses that action as it changes slots. It does not construct an additional link after load. The labels do not imply that a preview, download or playable original exists. Evidence under `.local/evidence/gallery-media-kind-*`.

Media linked from a public profile

The modern profile sends a numeric author ID to the existing search route. The accepted search remembers the author together with its other filters. Refinement keeps the ID in a hidden field and presents filters within that scope. Submitting a new general search clears the author scope. The shared filter verifies that the profile still exists and applies the same author and category permissions to counts, cards and media detail navigation. The visible author name is looked up again. Existing session-based search references still govern pagination and detail return. Evidence under `.local/evidence/gallery-profile-media-*`.

Media operations and request feedback

Import, thumbnail and resize use the same live status beside their confirmation button. The shared ACP script fills it on submission. A repeated submission from that document is ignored while it waits. Native requests retain the submitter and form values. Returning from browser history clears the waiting state. If the browser stops loading and stays on the same form, the notice explains how to reopen the tool and check the result before retrying. The original progress URL remains available to authenticated administrators. The window directs them to the initiating tool for results. Evidence under `.local/evidence/acp-media-pending-*`.

ACP database backup storage and restore

Set `FOURCMS_DATABASE_BACKUP_DIR` to an absolute, canonical, installation-specific directory outside the web and application roots. Give the web service access and use mode `0700` on Unix. The default is a sibling of the web root named `fourcms-database-backups-…` with a suffix derived from the canonical application path. Reserve each configured path for one installation, including when several installations use the same web service account. The development Compose service mounts a dedicated persistent volume. Existing SQL files may be moved manually into private storage for preview and download. Handle old unsealed archives offline in an isolated database. Keep media, configuration and independent recent backups separately.

The source is 4images gallery tables. Export takes a read lock on the entire selection until row counts and data are written. Coordinate a maintenance window for restore and pause other writers and schema changes. The ACP needs database privileges to lock, read, create, fill, rename and drop tables. Restore requires a direct schema-wide or global `TRIGGER` grant to inspect every trigger. Custom schemas with triggers or foreign key dependencies require supervised offline recovery. The ACP accepts its own complete plaintext or Gzip exports up to 512 MiB each for the stored and decoded data. Each SQL line, including its syntax, is limited to 4 MiB. The checksum detects damaged or incomplete data. Only import backups from a trusted source.

The restore copies incoming bytes to private storage, checks their checksum and loads data through bound parameters into staging tables based on the installed schema. A single multi-table rename promotes the verified copies. Crash behavior depends on the database engine and server. The private journal names the staging tables, previous tables and recovery archive. If a restore is interrupted or warns about cleanup, stop further changes and use that journal to establish which tables are active and whether the recovery file exists. When schema or account data changes, access may need to be established again. Clear any enabled gallery cache before reopening public traffic. The restore receipt links to the ACP cache maintenance page. You can also open it again after signing in. Evidence under `.local/evidence/acp-backup-*`. [MariaDB table rename](https://mariadb.com/docs/server/reference/sql-statements/data-definition/rename-table) · [MySQL table rename](https://dev.mysql.com/doc/refman/8.4/en/rename-table.html)

Gallery download responses and return paths

The default gallery distinguishes an unavailable item, a visible item without download rights, a request without a valid download token, a missing local file and unavailable ZIP preparation. Visible details retain the validated album, ranking, search or Lightbox origin. The Lightbox grid, pagination and archive use known permitted categories including inherited restrictions. Existing ZIP files are passed through as ordinary attachments. Local attachment responses use UTF-8 filenames and an ASCII fallback. Temporary ZIPs verify each entry and the final length before counting local delivery. The ZIP32 writer bounds total output and source memory. For each source it uses up to 64 MiB with a lower limit when PHP has less memory available. Classic routes retain their original presentation. External download compatibility remains unverified. Evidence under `.local/evidence/download-*`. [HTTP attachment filenames](https://www.rfc-editor.org/rfc/rfc6266.html)

ACP email selection and confirmation

Send email uses active accounts that allow administrator email and have usable addresses. The picker searches by name or address and retains selected accounts outside the displayed results. A draft can include up to 50 accounts. Its review is valid for 15 minutes. It binds the message, recipients and current mail settings, and rechecks them on confirmation. The server persists and verifies consumption of the confirmation before handing the message to the configured transport. The receipt distinguishes transport acceptance from an unconfirmed result. It does not assert mailbox delivery. Six recent results may be consulted for 30 minutes. Tests hand messages only to an isolated local mail sink. Evidence under `.local/evidence/acp-mail-*`.

Gallery and ACP sign-out

The modern gallery exposes the existing logout route in the signed-in menu and uses the account panel for its confirmation. Classic templates render the confirmation through their existing page wrapper. GET and HEAD leave the session active. The ACP form submits directly to the ACP entry. Old ACP links lead to the gallery confirmation with a fixed return to ACP sign-in. Both POST paths require the current session's token. The sign-out clears this gallery’s authenticated session state and remembered-login cookie in the current browser and scopes online-list cleanup to its session ID and account. Evidence under `.local/evidence/signout-*`.

Gallery feeds and language-aware links

The default gallery uses a dedicated RSS 2.0 serializer after the existing feed query and permission checks. Its links use raw query separators before XML escaping, and retain the established item GUIDs and comment fragments. The header advertises the same localized feed URL that visitors can open in the footer. The serializer sends private no-store headers. Local JPEG, PNG, GIF and WebP previews need a matching type and byte length for an enclosure. Comment channels use JPEG, PNG or GIF for their optional channel image. Remote and unverifiable previews omit the attachment. Existing alternate templates use their own renderer. Evidence under `.local/evidence/gallery-rss-*`. [RSS 2.0 specification](https://www.rssboard.org/rss-specification)

Gallery file audit and removal handoff

The audit scans batches by image ID up to a recorded upper bound. It counts every finding and retains the first 500 for review. A category filter and starting ID let administrators inspect later entries. The stored checks distinguish missing files, unassigned thumbnails and unverified paths. The optional public link check uses HEAD with HTTP or HTTPS on standard ports. DNS answers are validated and restricted to a public address pinned for the connection. Redirects and proxies are disabled. The two-second connection budget covers cURL after DNS resolution. Local paths are checked again before the existing removal form opens and before it writes. Explicitly stored relative web paths are unverified when they cannot be tied to the configured storage layout. Evidence under `.local/evidence/acp-file-audit-*`. [libcurl address resolution](https://curl.se/libcurl/c/CURLOPT_RESOLVE.html)

Keyword migration with review

The plugin only lines up possible legacy lists without commas. The admin decides whether the visible text represents separate terms. The selection refers to a bounded, session-owned preview with a digest of the original keywords. The server verifies all selected values before making changes and uses the same repair code as the search-index tool to index the new keywords. InnoDB can roll back the selection. Under MyISAM, completed entries are counted and the failed image is restored when possible. The warning identifies a keyword restoration that could not be verified and links to index maintenance. Evidence under `.local/evidence/acp-keywords-*`.

Search index maintenance

The ACP index actions use protected POST forms. A batch follows actual image IDs up to a recorded upper bound. An installation-scoped session retains the cursor and continuation mode. Clearing updates an internal generation marker in the settings table, so other sessions must restart their old jobs. Modern media writes and index maintenance share the same named lock. InnoDB can roll back a failed write. Legacy MyISAM locks the affected tables and compensates a rejected image by restoring its previous matches and terms. A partial MyISAM clear can already have removed the matches. Check the visible counts and rebuild if that happens. The maintenance tool uses the existing tokenization and keyword handling. Evidence under `.local/evidence/acp-index-*`.

ACP gallery cache maintenance

The existing plugin entry retains its original authentication bootstrap. The new module checks the request method and uses the ACP CSRF protection. It counts and clears regular files from the seven stock page and data groups, including the policy-versioned forms of their names. The result appears once after a 303 redirect. Files recreated by gallery traffic appear in the current inventory, while the receipt shows the outcome of that operation. Use one `$cache_path` per installation. The stock names have no installation identifier. The tool leaves unidentified entries and symbolic links untouched. Evidence under `.local/evidence/acp-cache-*`.

Per-file upload errors in ACP and gallery

The shared helper reports PHP's `UPLOAD_ERR_INI_SIZE` on the corresponding field and derives the displayed limit from `upload_max_filesize`. The ACP batch marks the first invalid entry using its existing tabs. The editor checks the replacement before changing stored media and honors an explicit preview deletion. Gallery errors use descriptions linked to their input with `aria-describedby`. PHP request limits, local gallery rules and other upload errors keep their own checks. Evidence under `.local/evidence/upload-file-limit-*`.

Upload limit and retry in the ACP and gallery

The ACP handles only POSTs to `saveimages` and `updateimage` whose known content length exceeds a positive PHP `post_max_size` and whose parsed fields and files are empty. It returns a terminal 413 before the ACP bootstrap with a bounded relative GET link. Ordinary submissions and access to the retry destination go through the existing ACP checks. Request hints retain the batch size, category or image identity. A browser without session cookies may have to sign in again because the ACP recovery link omits URL-carried session identifiers. The modern gallery keeps its permission-aware retry link. A web server or proxy that rejects a request before PHP runs controls its own error page.

Submission feedback for image uploads

The ACP batch creation and modern gallery upload load `templates/fourcms-upload-status.js`. It fills the existing status region after native validation accepts a submission. The browser sends the original multipart request. The server still determines the validation result, batch receipt or moderation state. On a return from browser cache, the status region is empty again. The old progress window has no caller in either current form. Evidence under `.local/evidence/upload-status-*`.

PHP runtime overview in the ACP

The `admin/phpinfo.php` entry keeps the original administrator bootstrap. The summary reads only the displayed PHP settings and capability flags. Upload values describe PHP itself. Web-server and gallery limits can apply separately. The existing full native report requires an authenticated administrator, POST, and the session’s CSRF token. It sends a no-store response. Visual checks use only the summary, and raw report tests run in disposable fixture containers without retaining the report body. Evidence uses the `acp-runtime-` prefix under `.local/evidence/`.

File previews and MP3 playback in the modern gallery

The modern media view registers the file type, a local thumbnail and status before parsing the template. The same template handles documents, archives, older formats and an unreadable media preview. File cards contain no source-file requests. The download remains a separate authorized gallery action. A missing local original with no alternate target loses its gallery download actions and token. An existing local file outside the enabled preview formats and a configured alternate can still be downloaded under the original permission checks. Individual media patch manifests replace only the known stock templates. WAV and MP3 share the native audio template. Evidence uses the `file-preview-` prefix under `.local/evidence/`.

Member comment moderation and gallery return

The modern details page includes the validated gallery origin in the image owner’s comment links. The contributor form carries it in the POST URL. The confirmation uses the existing per-action session record and checks current media and discussion visibility. The exact anchor also requires that the edited comment still belongs to the image. Removal and a missing comment use the discussion anchor while the discussion is visible. The same receipt reader accepts records created before this change. ACP comment actions still use their own routes. Evidence uses the `comment-moderation-return-` prefix under `.local/evidence/`.

Owner image editing and gallery return

The modern media detail retains the navigation criteria on owner edit and remove links. The contributor form revalidates the criteria and keeps them in its POST URL. They only affect navigation. The existing member, category and revision checks control writes. Image confirmations store a compact return context in the existing session record, and recheck image availability and gallery access when opened. A deleted image returns to the validated source list or a visible album. Confirmations created before navigation context was recorded can still use their stored link. Only GET consumes a confirmation. Evidence uses the `contributor-origin-` prefix under `.local/evidence/`.

eCard return to the originating gallery view

The modern media detail sends its validated navigation parameters to the eCard form under the existing category permission. The form and return link share the detail page’s album, search, ranking and Lightbox validation. Correcting a preview, sending and viewing the confirmation use the originating parameters stored with the draft. The receipt revalidates the origin and image visibility before offering a link. Older active drafts and receipts without an origin return to the image. Recipient links and mail stay independent of sender navigation. Evidence uses the `postcard-origin-` prefix under `.local/evidence/`.

eCard preview and confirmations

The draft reference also identifies the single-use confirmation after mail handoff. The sender's session keeps up to twelve confirmations, each valid for thirty minutes. Only a GET consumes the requested confirmation. A header-only request leaves it available. A pending receipt created before the update can still be opened once through the old URL. The receipt checks current image visibility before offering a return. A preview returns directly to the image detail. Evidence uses the `postcard-receipts-` prefix under `.local/evidence/`.

Ranking card actions in the Lightbox

Ranking cards use the existing server-rendered Lightbox form for eligible members. Both the renderer and the handler use the shared metric and URL helpers. The handler takes the album from the action URL and checks the ranking scope before any write. If the member lost access, it returns to the unfiltered ranking for the same metric. The media title is part of the button's accessible name. The compact icon shares its style with album rows. The narrow grid stacks category and contributor credits next to the button. Evidence uses the `ranking-actions-` prefix under `.local/evidence/`.

Search result actions in the Lightbox

Result-card forms carry the active search reference, chosen page size and effective page. Search validates the reference and size from the action URL before the shared Lightbox handler can write. A missing or replaced reference on a result-card action leads to the existing expired-search response. The page-size form still sends its search reference in its own POST fields. Direct Detail, Lightbox and album routes keep their own context rules. Runtime, browser and historical patch evidence is under `.local/evidence/search-saved-return-*`.

Album browsing context

Modern album links carry the validated page size in addition to the page. A size saved in another tab affects ordinary visits to an album without this context. Detail actions and neighbours keep the originating page and size. Album links and Lightbox redirects use the effective page computed by the existing pagination component. The return respects the same category and image viewing permissions as the album. Historical patch verification is in `.local/evidence/album-return-history.txt`. Runtime and browser evidence share the `album-return-` prefix.

Published media return

List actions carry a reference to their originating page in the administrator’s session. The session keeps up to twelve recent references. The edit form, save redirect and unavailable-image screen keep the route back. Deletion confirmation captures the resolved route in the existing confirmation and result records. Refreshing a used deletion receipt still returns to the original results while the list reference is available. If an action opens without a valid reference, its default destination is the general list. The source reference only controls navigation. Evidence is under `.local/evidence/published-return-*`.

Media review return

Each decision or saved edit returns to the queue with its own reference to a one-time notice in the administrator’s session. The notice applies to the originating filters. The session retains up to twelve unseen results. A refresh, an unknown reference or different filters shows the queue without that notice. The pending-media editor carries the source filters in its links and form action. They only affect navigation. The edited category still comes from the submitted form. The queue applies its existing page bounds when an item leaves the result set. Evidence is under `.local/evidence/review-return-*`.

Gallery upload and approval

The upload receipt remains private to the submitting session and describes the review and visibility conditions. The approval service passes the published row’s assigned ID to the review result only after the pending row has been removed. The ACP accepts older notices without a published ID. Before rendering links, it loads the active published rows together and applies the same category and image viewing permissions as the gallery. If that optional lookup fails, the ACP still shows the recorded decision. The existing publication and recovery logic still controls each outcome. Evidence is under `.local/evidence/upload-to-gallery-*`.

Comment search return

A filtered results page keeps its validated criteria and page in the administrator’s session. The action links and forms carry a short reference to that state. It applies to the single and bulk deletion preview, edit validation, cancelled forms and successful writes. Returning from moderation shows the last success notice for that filter and page once, including when pagination has to move back after deletion. The twelve most recently created result contexts remain available for the session. A missing or expired reference leads to the general results. The gallery’s moderation links retain their overview route. The search context influences navigation only. Evidence is under `.local/evidence/comment-list-return-*`.

Comment moderation and gallery links

The comment list reads image context with the result rows. The edit form and deletion preview look up the image context separately from the stored comment revision. A gallery link requires an existing active image with comments enabled and the same category, image and read permissions as the gallery. The localized link targets the existing comment fragment. The gallery’s existing administrator actions open the ACP editor or deletion preview for that comment. The deletion still requires confirmation. Automated browser evidence is in `.local/evidence/moderation-link-browser.txt`. Targeted fixtures in `check_comments` cover image visibility, hidden discussions, missing images, both moderation destinations and validation errors.

Gallery comment feedback

Validation and write failures display an escaped, localized message above the existing form fields when the form remains available. The form’s fragment brings the response back to the draft without scripts. On success, the redirect keeps the active gallery context and targets the new comment. The session keeps up to eight pending confirmations keyed by comment ID and bound to the corresponding image. The matching GET consumes its confirmation. Classic templates use the existing page message.

Evidence · `.local/evidence/comment-feedback-php{84,85,86}-verified.log`, `comment-feedback-browser-final.log` and `comment-feedback-history.log`. Automated browser checks cover the rejected form. The HTTP fixture covers both rejection by the database and a successful, one-time confirmation.

Gallery comment permissions

The `default_960px` detail checks the read permission that controls discussion rendering before saving a comment. The write checks the target image’s active flag and album in the same statement. Category and group permissions come from the request’s permission snapshot. The ACP posting field explains the requirement for the modern gallery. The comment feed continues to follow the saved discussion and read access.

Evidence · `.local/evidence/comment-access-php{84,85,86}-final.log`, `comment-access-browser-final.log` and `comment-access-history.log`.

Image visibility and comments

The two ACP forms and the gallery own-image editor send the same numeric values as before. A hidden `0` precedes each checkbox. When checked, `1` follows `0` in the submitted form, and PHP keeps the last value. Existing permission, revision and persistence checks are shared with the original submission paths. Album permissions still govern access. Hidden discussions keep their stored comments.

Evidence · `.local/evidence/image-checkboxes-browser-final.log`, `image-checkboxes-php{84,85,86}-final.log`.

Ranking selection through the media detail

The detail builds adjacent URLs and Lightbox actions from the existing validated ranking query. The media previews keep their album order. The selected ranking remains available after either action. Direct return URLs still validate the metric and album visibility. On a manually assembled URL, that establishes access to the ranking, while the breadcrumb only uses a scoped ranking if it matches the image’s album.

Evidence · `.local/evidence/ranking-journey-php{84,85,86}.log`, `ranking-journey-history.log` and `ranking-journey-browser-final.log`.

Date validation for pending images

The open editor uses the configured PHP time zone. Saving an unchanged local date keeps the stored instant. The server validates changed dates before writing any file or metadata. Invalid values get a localized message associated with the date field, and other text fields retain their drafts. A blank date continues to use the current time.

Evidence · `.local/evidence/pending-date-php{84,85,86}.log` and `pending-date-browser-final.log`. The broader date-picker design is still a discussion item.

Keyword chips for media forms

The two shared browser assets are loaded only in the five metadata forms. The enhanced input sends the existing named textarea, preserves the original form value when the keyword list is unchanged and includes any unsaved draft at submission time. Enter, commas and pasted line breaks separate keywords. Search filters remain text fields with their existing matching rules.

Direct gallery uploads and edits to a member’s own images now use the original keyword indexing mode. The shared edit indexer also serves the published ACP editor and ACP batch creation. The update refreshes keywords for the image being saved. The ACP’s search-index rebuild can refresh older entries.

Browser evidence · `.local/evidence/keyword-input-{chromium,firefox}-verified.log`. HTTP evidence · `.local/evidence/keyword-input-php85-verified.log` and `keyword-input-php{84,86}-writable.log` with writable media, plus `keyword-input-php{84,86}-verified.log` with a read-only web root. The script-free field remains a comma-separated textarea. Screen readers and physical touch devices remain open.

4cms development label in the footers

The gallery footer and ACP, including sign-in, show the localized 4cms development label and the owner-approved copyright for Sunny C. The gallery keeps the original 4images credit and copyright. The 4images version is separately visible in both surfaces. Install the shared product label with the shell, context and footer template. An official release number is assigned when publication is approved.

Browser evidence · `.local/evidence/footer-identity-{chromium,firefox}-run2.log`. The ACP sign-in and public gallery render without script.

Spotlight navigation icons and active preview

The Previous and Next chevrons use the existing localized button names and keep the full button as a hit target. A selected artwork preview has a tint and marker. The focus ring follows the keyboard target, and the marker uses a system colour in forced-colour mode. The script-free home still links the initial preview. Update the home template and gallery stylesheet together.

Browser evidence · `.local/evidence/spotlight-controls-{chromium,firefox}-verified.log` and `spotlight-controls-navigation-run2.log`. Public gallery rendering passed on PHP 8.4.28, 8.5.13 and 8.6.0. HTTP evidence · `spotlight-controls-php{84,85,86}.log`. Screen readers and physical touch devices remain open.

Administration breadcrumbs and navigation settings

The ACP uses a named, ordered path and marks the active page. An existing category uses its saved name and parent even when validation returns a draft. The Add subcategory and category deletion paths include the enclosing record links. The image editor links to its image list, and deletion uses the same server-selected search as Cancel. The category separator is absent from both the page and the finder. Posts that still submit it are rejected before writes. The stored legacy value remains for classic templates.

Browser evidence · `.local/evidence/acp-breadcrumbs-{chromium,firefox}-run2.log`. The settings screenshot at 918 pixels is `acp-breadcrumbs-navigation-settings-918.png`. HTTP evidence · `acp-breadcrumbs-php{84,85,86}-run2.log`. Screen readers and physical touch devices remain open.

Automatic gallery breadcrumbs

The public gallery renders a named navigation landmark with one current item. Category trails are checked against the viewer's grants. The album list includes the originating page in the media link so returning works even without a referrer. Search and Lightbox share the URLs used by their existing return links. A scoped ranking can appear in the detail breadcrumb only for a matching image category. Uploads from a fixed category use the visible hierarchy, while generic account and error templates link to the gallery root.

Browser evidence · `.local/evidence/gallery-breadcrumbs-browser-run2.log` and `.local/evidence/gallery-breadcrumbs-navigation-run2.log`. HTTP evidence · `.local/evidence/gallery-breadcrumbs-php{84,85,86}-run4.log`. Manual screen reader and physical touch checks remain open. The administration breadcrumb is a separate surface.

Spotlight badge wrapping

The previous badge group used the intrinsic width of its contents. When it had one badge, the badge’s percentage width was calculated inside that narrow space and the label broke across lines. The group now uses the space between the spotlight’s side insets. The image link remains clickable through the badges.

The browser regression reproduces the original wrapping at 918 pixels. Chromium and Firefox checked English, German and Spanish from 320 to 1440 pixels, including both sides of the layout breakpoint. Evidence · `.local/evidence/spotlight-bug-*`. This change affects the gallery stylesheet.

Ratings on featured media and additional rankings

The featured artwork and the standalone random preview put the same star and average on the image. They share the badge area with the New indicator, above the artwork and separate from the click target. Home shelves, albums, search and Lightbox use the existing thumbnail badge. Views and downloads keep their leading metric with a valid average beside it. Update both spotlight templates, the stylesheet and ranking renderer together.

The public gallery checkpoint passed on PHP 8.4.28 and 8.6.0 with a read-only application root and on PHP 8.5.13 with a writable application root. The fixture checks the placement of the rating once on the artwork and the exclusion of scores without votes or outside the scale in both rankings. Local evidence · `.local/evidence/ratings-coverage-*`. Screen readers and physical touch devices remain open.

Lightbox return path

The media detail links to the signed-in user’s Lightbox and retains the page size used at entry. The Lightbox clamps an outdated page number to the last available page. Removing an item from its media detail keeps the return. When the saved list becomes empty, album neighbours no longer appear as saved media. Vote and comment forms retain the origin, and the Remove form preserves it through the redirect. Search uses the same server-side page-size validation.

The public gallery check ran on PHP 8.4.28 and 8.6.0 with a read-only application root and on PHP 8.5.13 with a writable application root. PHP evidence · `.local/evidence/gallery-lightbox-return-php{84,85,86}-verified.log`. Browser evidence · `.local/evidence/gallery-lightbox-return-{chromium,firefox}.log`. Screen readers and physical touch devices remain open.

Search and New Images return path

The media detail shows a matching return label from Search or New Images. Result links carry an opaque reference to the current session search, the result page, and the page size. Current permission checks still govern results. A replacement search expires old paging and return links, with an explanation on the blank search form. Detail links with an expired reference use the album context. Comments and votes use the same detail form destination.

The public gallery check passed on PHP 8.4.28 and 8.6.0 with a read-only application root and on PHP 8.5.13 with a writable application root. Local evidence · `.local/evidence/gallery-search-return-*`. Screen readers and physical touch devices remain open.

System appearance without JavaScript

The administration and both setup entry points follow the operating-system appearance before the theme script applies a selection or when it is unavailable. Explicit Light and Dark selections still use the existing control and storage. The administration image list verifies its page background, status colours, field backgrounds and select icon when the system changes without JavaScript. Separate browser checks cover the archive assistant and installer.

The runtime fixtures used PHP 8.4.28 and 8.6.0 with a read-only application root and PHP 8.5.13 with a writable application root. Local evidence · `.local/evidence/acp-system-theme-*`. Screen readers and physical touch devices remain open.

Image editor statistics panel

The visibility and comment selectors stay directly visible. Manual statistics start collapsed and require the existing opt-in. The summary shows when the four values are selected for saving. Errors in the statistics panel reopen it and link the field feedback. A valid opt-in keeps the submitted values visible. The public rating range is described at the rating field. The local browser test opens, closes and inspects the form payload without submitting a live change.

The image-edit fixtures passed on PHP 8.4.28 and 8.6.0 with a read-only application root and on PHP 8.5.13 with a writable application root. Local evidence · `.local/evidence/acp-image-statistics-*`. Screen readers and physical touch devices remain open.

Public gallery rating scale

Previews show an average when a vote exists and the value fits the gallery scale. The detail page shows vote counts even when a score is unavailable. The rating ranking uses comparable values, while votes count independently of the average. The empty rating state gives a reason. Any stored outlier remains available to the administration. Update the shared renderer, context, ranking and templates together.

The public gallery check passed on PHP 8.4.28 and 8.6.0 with a read-only application root, and on PHP 8.5.13 with a writable application root. Local evidence · `.local/evidence/gallery-rating-scale-*`. Screen readers and physical touch devices remain open.

Ratings in the administration image library

Both list and grid place the score and vote count next to the image metadata. The metadata remains available when the preview is missing. Zero votes show the unrated state, and out-of-scale values keep their original number and an explanatory label. Update the image list controller, view and stylesheet together after backup.

The image library check passed on PHP 8.4.28 and 8.6.0 with a read-only application root and on PHP 8.5.13 with a writable application root. Local evidence · `.local/evidence/acp-library-ratings-*`. Screen readers and physical touch devices remain open.

Administration overview ratings

The rating ranking uses the gallery scale and gives the vote count for each row. Scores with zero votes are omitted. An out-of-range stored score keeps its raw value and is labelled, with no comparison bar. Other ranking metrics retain their totals and relative bars. Update the dashboard template and stylesheet together.

The dashboard checks passed on PHP 8.4.28 and 8.6.0 with a read-only application root and on PHP 8.5.13 with a writable application root. Local evidence · `.local/evidence/acp-rating-rank-*`. Screen readers and physical touch devices remain open.

Ratings in shared media previews

Rated media display their average on the thumbnail in home shelves, albums, search results and Lightbox. The compact view uses a smaller badge beside the existing New indicator. Spotlight previews show the average in the caption. The star is decorative and the rating has a localized accessible label. An average is shown once at least one vote exists. The detail page provides the vote count, and rankings use their selected metric.

Chromium and Firefox checked grid, compact and large previews on home and album pages, narrow screens and the view without scripts. HTTP fixtures verify the correct rated image in the home shelves, album, search and Lightbox and distinguish unrated records. After backup, update the shared gallery context, thumbnail and spotlight templates and the compiled stylesheet together. Physical devices and screen readers remain open.

The gallery checks passed on PHP 8.4.28 and 8.6.0 with a read-only application root and on PHP 8.5.13 with a writable application root. Local evidence · `.local/evidence/gallery-preview-rating-*`.

Compact artwork and captions for random previews

The standalone random preview and the narrow home feature place the title and metadata on a contrasting panel within the image. Artwork keeps a visible area above long captions, and the New badge stays on the image. Missing-thumbnail icons have their own space above the panel. The wide home slider retains its split composition. Category-specific random previews use the same presentation when enabled.

Chromium and Firefox checked home, rankings, search, Lightbox, album and detail pages at 320, 390 and 1440 pixels, including the narrow page without JavaScript. The browser checks cover long names and audio and video previews. The discussion browser test checks the missing-thumbnail icon above its caption. After backup, update the compiled stylesheet and category random-preview manifest together. Physical devices and screen readers remain open.

Local evidence · `.local/evidence/compact-random-card-*`.

Clear neighbours and actions on media details

When both neighbouring previews are available, a short divider separates them. It is vertical in the two-column row and horizontal when the previews stack. The discussion link shows its count in a badge. Edit and Delete retain readable labels without brackets. On wide pointer-equipped screens, authorized actions sit in the image viewer. They stay below the media for touch, narrow layouts and embedded players. Keyboard order follows the visible groups.

Chromium and Firefox checked zero, one and two neighbours, image and player actions, keyboard order, narrow layout and operation without scripts. Chromium also checked a wide simulated touch layout. The existing discussion fixture covers the count badge and direct comment links. After backup, update the detail integration, detail template and compiled gallery stylesheet together. Physical devices and screen readers remain open.

Local evidence · `.local/evidence/detail-preview-divider-*`.

Ranking return survives posting a comment

The comment form submits to its own media detail with the validated ranking selection. The link still points to the selected metric and album after a comment is saved or the form returns validation errors. The submitted draft remains available when validation fails.

Chromium and Firefox checked the action URLs, including a narrow view and the form without scripts. HTTP fixtures exercise a declined CAPTCHA with a retained draft and a successful comment in an isolated album. All nine versioned detail inputs produce the same result. After backup, update the detail integration, comment form and shared gallery context together. Physical devices and screen readers remain open.

Local evidence · `.local/evidence/ranking-comment-*`.

Return from a media detail to the selected ranking

Opening an item from Top images adds a return link above the album path. It restores the metric, optional album filter and active language. 4cms validates the metric and checks the requested album and its ancestors again before rendering the link. The existing album path still leads to the media’s collection.

Chromium and Firefox followed the return link by keyboard at 320 and 1440 pixels, including the narrow page without JavaScript. HTTP fixtures cover all four metrics, the global ranking and unavailable or malformed scopes. After backup, update the ranking renderer, gallery context, detail template and compiled stylesheet together. Physical devices and screen readers remain open.

Local evidence · `.local/evidence/gallery-ranking-return-*`.

Category editor heading and return link

The category editor names the saved category in the page heading. The breadcrumb links to the category list. The form labels its first section Name and description and retains the category ID, upload shortcut and Cancel action. Validation redisplays unsaved values with the saved name in the heading, so the record remains identifiable.

Chromium and Firefox checked the heading and keyboard return at 320 and 1440 pixels in light and dark modes, including the narrow page without JavaScript. The HTTP check covers a category name containing an ampersand. Both earlier integration revisions of the shared administration header transform to the current version. After backup, update the shared header and category editor together. Physical devices and screen readers remain open.

Local evidence · `.local/evidence/category-heading-*`.

Administration navigation stays reachable while scrolling

The shared desktop navigation stays below the header while the page scrolls. In short windows the sidebar scrolls independently. Opening Moderation keeps the work area at its current position and the links reachable. On narrow screens the menu button stays at the top and opens the existing drawer. With scripts disabled, the narrow inline menu stays in the page flow so that it cannot obscure the main content.

Chromium and Firefox checks cover opening Moderation and following its validation link after scrolling, the short desktop viewport without scripts, the compact drawer, and the compact skip link without scripts. After backup, update the shared administration stylesheet. Physical devices and screen readers remain open.

Local evidence · `.local/evidence/acp-navigation-scroll-*`.

Category editor visibility preview and guidance

The category editor groups permissions by task and adds a colour accent to each named access level. The visibility preview takes the selected parent and category rule into account. It links to the rule and, where the parent limits access, to the parent editor in a new tab. Without scripts, the editor shows the saved visibility or the initial values. Invalid input in a new category asks the editor to review access.

The category list help keeps its native disclosure and presents image counts, visibility and ordering as spaced topics. Each topic places its heading above its text on narrow screens.

Chromium and Firefox covered the visibility preview, keyboard links, retained unsaved edits and the help panel in light and dark modes. The unenhanced DOM fixture covers saved visibility and invalid input for a new category. Physical touch devices and screen readers remain open. After backup, update the category view, script and stylesheet together.

Local evidence · `.local/evidence/category-permission-editor-*`.

Category visibility and direct upload handoff

The category tree shows the effective visibility derived from the same rules as the gallery. It marks restrictions inherited from an ancestor and displays the image count as a link to the filtered image list. Pending review remains a separate count. Visibility labels apply to the category itself. Compact counts share a minimum width, and the category notes use a native disclosure with a recognizable information icon.

Open Add images from the row menu, editor or creation receipt to preselect that category. The starting category survives batch resizing, validation and receipts, and each image can still select a different destination. A removed or invalid category in a shortcut produces an explanation and leaves the general batch opener available. Saved images continue to use their individually validated categories.

Chromium and Firefox exercised the category menu, editor, preselection on three entries and return to the editor at 320 and 1440 pixels. The HTTP fixture covers inherited visibility, the creation receipt shortcut, invalid destinations, missing per-image input and partial batch recovery. Physical touch devices and screen readers remain open. After backup, deploy the category and image-creation patches together.

Local evidence · `.local/evidence/category-upload-*`.

Long names and compact Lightbox actions in the gallery

The compact list gives the image title one line and separates the album, author and comment count. The grid reserves two title lines and one album line. The rankings apply the same limits to their grid and compact list. Short and long names keep consistent card heights. Overflow is shown with an ellipsis and full names remain available as text, on pointer hover and in details. Large previews let the labels wrap normally.

Compact rows place the Lightbox action alongside the captions as a 44-pixel square button at the standard text size. The accessible name describes adding or removing the item. Grid, full previews and the detail page retain the text label. The album is omitted from repeated metadata on its own album page.

Chromium and Firefox checked short, long and unbroken names at 320 and 1440 pixels. The Chromium gallery run also checked the compact icon, text buttons in the other views, sorting, Lightbox navigation, reduced motion and script-free views. Update the gallery templates, Lightbox module, script and compiled stylesheet together after backup.

Local evidence · `.local/evidence/long-gallery-names-*`.

Image batches with visible progress

Opening an image batch lands on its entry count and selection. The active tab uses a filled surface. On taller screens the selection stays in view while scrolling. Selecting an entry reveals its fields without discarding other text or files. Linked headings expose the same entries without scripts. Native validation opens the first entry that needs attention. Server errors mark the relevant entries and partial success retains the existing receipt.

Chromium and Firefox covered initial focus and visibility, keyboard switching, file retention, native validation and script-free links at 320, 390 and 1440 pixels. Physical touch devices and screen readers remain open. After backup, update the batch view, script and shared image editor stylesheet together.

Local evidence · `.local/evidence/acp-image-batch-*`.

Compact gallery shelves and streamlined category rows

The category tree uses one always-visible Actions control for subcategory creation, gallery access, ordering and deletion review. The visible drag handle also opens destination selection. The action panel opens without widening or moving the row. Drag instructions appear under About this category list.

Gallery cards in Grid have uniform heights across rows. The compact gallery list uses smaller thumbnails and groups attribution on a short line next to the artwork. Wide home shelves use two columns and narrow views use one. The ranking list aligns the title, measures and credits in columns on wide screens. The featured slider displays the existing New status as a badge on the artwork of eligible slides. The album link has a tinted surface. The New badge sits above the artwork treatment, including on wide featured slides.

Chromium and Firefox checked cards, thumbnail size, live slide badges and the category action panel at 320 and 1440 pixels. The category DOM checks also cover keyboard opening and cancelling a move. Physical touch devices and screen readers remain open. After a backup, update the category view and stylesheet and the gallery preview template and stylesheet together. Distribution rights and release sign-off remain open.

Local evidence · `.local/evidence/compact-media-refine-*`.

Image row actions and category placement feedback

The image library gives each result a pencil for editing and a bin that opens the deletion review. On larger screens with a mouse, hovering or focusing a row reveals its actions. On narrow screens and touch devices, the actions stay visible. The icons carry localized accessible names with the image title and ID. Expand File names under the image metadata for the stored media and thumbnail names. List actions sit beside the record. Grid actions sit on the thumbnail alongside the selection control.

The category tree offers manual placement through its Actions menu and the visible handle. Secondary row controls appear with hover or focus on wide fine-pointer screens. The category tree uses an insertion line for neighboring positions and a framed surface for nesting. The move dialog shows the current parent and a preview of the resulting path in a dedicated area before confirmation. The controls retain the existing themes and reduced-motion behavior.

Chromium and Firefox covered image actions, focus, selection and file disclosure at 320, 390 and 1440 pixels. Native drag, cancellation and keyboard placement were checked in both browsers, including a 320-pixel layout. A wide Chromium touch emulation kept the actions visible. The path-preview label measured 5.2:1 in light mode and 6.3:1 in dark mode. Integration and account recovery passed with a read-only web root under PHP 8.4.28 and 8.6.0. Under PHP 8.5.13 the writable integration and account recovery passed. Physical touch devices and screen readers remain open. After backup, update the category view, script and stylesheet together, and update the image list view and stylesheet together. Distribution rights and release sign-off remain open.

Local evidence · `.local/evidence/acp-row-icons-*` · `.local/evidence/acp-placement-polish-*`.

Category placement and gallery views

Drag the category row or its handle to an edge to place it beside a category, or to the center to place it inside. The picked-up row and destination each get a visible marker. Colour transitions follow the reduced motion setting. Activating the handle opens the same dialog with the current parent, destination and position. Top level is a destination. Descendants stay with the moved category. Source and destination placement are verified before saving. Saving reports the result and returns focus to the moved row. Existing row actions and the parent field in the editor keep the task available without JavaScript.

The gallery offers a grid, a compact list and large previews with details. On Top Images the third view retains the ranking overview, and the same metric, category scope and rank carry across all views. The browser remembers the choice within the tab session. The New label sits on the thumbnail in the gallery and uses the configured new-image window in Top Images. Wide imported detail values scroll within their field. Back up first, update the category and gallery files together and refresh the browser cache.

Chromium and Firefox verified nested placement from the handle and the free row area, keyboard placement at 320 pixels, and all three gallery views at 320 and 1440 pixels. PHP 8.4.28 and 8.6.0 passed read-only integration and account recovery. PHP 8.5.13 passed writable integration, category moves, conflict handling and rollback, and account recovery.

The placement test includes a nested destination, elevating a category to top level, stale source and target revisions, a blocked cycle, and rollback after the order update is refused. The controls remain available by keyboard. Physical touch devices and screen readers still require verification. Distribution rights and release sign-off remain open.

Local evidence · `.local/evidence/acp-category-nesting-*`, `.local/evidence/gallery-image-views-*`.

ACP category inventory and controls · `255dd8a`

The category list groups the inventory totals and Add categories at the top. Search, filters and tree controls sit below. Assigned image totals include inactive records. The review count links to the global queue and includes uploads without a valid category. Overall totals stay visible during filtering. The match count shows the filtered scope. Review items remain reachable when the category list is empty. Back up first, update the category module, view and stylesheet together, and refresh browser caches.

Chromium and Firefox covered layout and controls at 320, 390 and 1440 pixels in German, English and Spanish, including the narrow layout without scripts. Independent review identified unassigned uploads missing from the count. The HTTP test covers them and verifies that child counts stay separate. Integration and recovery passed under PHP 8.4.28, 8.5.13 and 8.6.0. The writable PHP 8.5.13 flow passed as well. Physical touch devices and screen readers still need verification.

Local evidence under `.local/evidence/` · `acp-category-overview-browser.txt`, `acp-category-overview-filter.txt`, `acp-category-overview-final-php*.txt`, `4cms-acp-category-overview-*.png`, `acp-category-overview-distribution.txt`.

Visible category handles and image range selection · `89ed163`

The category list puts handles directly beside reorderable entries. Dragging or activating a handle opens placement. Saving confirms the new order within the same level. Filtered lists hide handles. Narrow rows with a handle offer Add subcategory in the actions menu. The image library selects ranges via Shift-click or Shift-Space. Clear selection returns focus to the page selection checkbox. The explicit deletion action still leads to a review of the affected images. Back up first, update the ACP views, scripts and category stylesheet together, and refresh browser caches.

Chromium and Firefox confirmed an actual drag, the position dialog and cancelling on the demo, plus range selection, switching views, history navigation and keyboard operation. Existing actions remain usable without JavaScript. The HTTP run covers saving placements against isolated test data. Checks ran with PHP 8.4.28, 8.5.13 and 8.6.0 read-only with recovery, plus writable PHP 8.5.13. Physical touch devices and screen readers still need verification.

Local evidence under `.local/evidence/` · `acp-sort-live-before.txt`, `acp-sort-live-after.txt`, `acp-sort-direct-filter.txt`, `acp-selection-chromium.txt`, `acp-selection-firefox.txt`, `acp-selection-php*.txt`, `acp-selection-distribution.txt`.

Identify gallery images before editing or deleting · `f6fff44`

The forms show the image title, album and ID immediately above the editing fields or deletion confirmation. Active images also show an available local thumbnail. Inactive images and records without a local thumbnail retain the identifying text. Comment deletion still displays the comment excerpt. Back up first, update the contributor templates, PHP module and gallery stylesheet together and refresh browser caches.

Chromium and Firefox covered the visible thumbnail and returning to the same image on Cancel at 320, 390 and 1440 pixels in German, English and Spanish, including the narrow layout without scripts. Independent review prompted cases for inactive images and revoked permissions. HTTP checks ran on PHP 8.4.28, 8.5.13 and 8.6.0 with a read-only installation and recovery, plus a writable PHP 8.5.13 run with a real PNG preview. Physical touch devices and screen readers still need verification.

Local evidence under `.local/evidence/` · `contributor-identity-browser.txt`, `contributor-identity-final-php*.txt`, `4cms-gallery-contributor-identity-*.png`, `contributor-identity-distribution.txt`.

Gallery search criteria and a fresh search · `3c9b397`

The summary names the chosen field and word matching mode when relevant. The form labels the two choices At least one word and All words. The hint explains when AND, OR and NOT affect results. New search opens a blank form from a populated query. Browsing back restores access to the previous results. Back up first, update the search module, form template and gallery stylesheet together and refresh browser caches.

Chromium and Firefox covered search, opening and returning from a result, the clean form and no matches at 320, 390 and 1440 pixels in German, English and Spanish, including the narrow layout without scripts. Independent review prompted clarification of operator precedence and displaying the saved form choice. The server test checks NOT in both modes. Integration and recovery passed under PHP 8.4.28, 8.5.13 and 8.6.0. Physical touch devices and screen readers still need verification.

Local evidence under `.local/evidence/` · `search-refine2-browser.txt`, `search-refine2-nav.txt`, `search-refine2-final-php*.txt`, `4cms-gallery-search-refinement-*.png`, `search-refine2-distribution.txt`.

Full gallery lists and ranking scope · `bf2af78`

Links to the complete latest and popular lists retain visible labels on narrow screens. Populated albums link directly to their own rankings. The heading names the active scope. All categories clears the scope and keeps the selected metric. An unavailable scope exposes neither protected album names nor images. Back up first, update the ranking and album templates, ranking module and gallery stylesheet together and refresh browser caches.

Chromium and Firefox covered links, scope selection, clearing and back navigation at 320, 390 and 1440 pixels in German, English and Spanish, including the narrow layout without scripts. Independent review prompted a more precise check of the reset link for empty or restricted albums. Integration and recovery passed under PHP 8.4.28, 8.5.13 and 8.6.0. Physical touch devices and screen readers still need verification.

Local evidence under `.local/evidence/` · `ranking-scope-browser.txt`, `ranking-scope-navigation.txt`, `ranking-scope-final-php*.txt`, `4cms-gallery-ranking-scope-*.png`, `ranking-scope-distribution.txt`.

Media actions and description on gallery detail pages · `dfb1343`

Authorized actions sit immediately below images, audio and video, before the adjacent items. Direct download is the primary action when the category allows it. A supplied description has its own section above metadata. Wide tables and preformatted text scroll inside the description. Embedded images scale proportionally. Back up first, update the detail template and gallery stylesheet together, reconcile custom templates and refresh browser caches.

Chromium and Firefox covered audio, portrait and landscape video at 320, 390, 928 and 1440 pixels, including the narrow layout without scripts. The navigation test covers tables and preformatted text at 320 pixels. Independent review identified the missing overflow protection for older descriptions. Integration and recovery passed under PHP 8.4.28, 8.5.13 and 8.6.0. Physical touch devices and screen readers still need verification.

Local evidence under `.local/evidence/` · `detail-action-browser.txt`, `detail-action-nav.txt`, `detail-action-php*.txt`, `4cms-gallery-detail-actions-*.png`, `detail-action-distribution.txt`.

Slide previews on the gallery home page · `1bcdb6e`

At widths of 768 pixels and above, the slide buttons show uncropped artwork previews. A border marks the current item. Buttons show dots on narrow screens and when artwork is unavailable. The previews use previously loaded thumbnails. The accessible name gives the title and position. Update the gallery JavaScript and stylesheet together and refresh browser caches. The change requires no database migration.

Chromium and Firefox covered 320, 390, 768 and 1440 pixels and direct selection with unavailable artwork. The navigation test checked positioning, keyboard controls, swipes, paused playback and reduced motion. Independent review prompted a fix for the dot indicator in browsers without `:has()`. Integration and recovery ran on PHP 8.4.28, 8.5.13 and 8.6.0. Physical touch devices and screen readers still need verification.

Local evidence under `.local/evidence/` · `home-preview-rail-browser.txt`, `home-preview-rail-navigation.txt`, `home-preview-php*.txt`, `4cms-gallery-preview-*.png`, `home-preview-distribution.txt`.

ACP image library · `9beb26e`

- The result count and Add images precede the search. Name and category stay directly accessible. Advanced filters contain image ID, filenames, dates and metrics. Related bounds appear in pairs and remain exclusive. Errors open the affected section. Ordering and page size have their own controls.
- List rows align category, uploader and date for comparison. Grid previews use the card width without cropping. Switching views preserves selection. Edit remains directly accessible. The three-dot control reveals filenames and the link to deletion review. Bulk deletion appears when rows are selected. Clearing the selection keeps the count available to assistive technology.
- Independent review prompted fixes to keyboard order, applied filter labels, selection feedback and forced colors. Project rules separate references by area. The library browser test verifies the address and view before each capture.
- Back up first, update the PHP view and its stylesheet together and refresh browser caches. Reconcile custom list markup. The database and all search and deletion functions remain intact.

Chromium and Firefox passed interaction checks at 1440, 390 and 320 pixels, including the narrow view without JavaScript. Chromium also checked forced colors. PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0 each passed writable and read-only recovery runs. The final CSS adjustment was checked in browsers. Physical touch devices, screen readers, populated WoltLab media rows and distribution rights remain open.

Local evidence under `.local/evidence/` · `library-write-*.txt`, `library-recovery-*.txt`, `library-chromium.txt`, `library-firefox.txt`, `library-search.txt`, `4cms-acp-images-*.png`, `library-distribution.txt`.

Category ordering and image ratings · `f016d90` · `62621c1` · `4f110fa`

- Reorder sits next to Add categories and exposes handles in the complete list. A check mark identifies the active mode. Dragging, tapping and keyboard activation open the same position picker. It offers first place or a named predecessor with its ID. Saving moves the whole branch and returns focus to its handle.
- The insertion line accounts for expanded descendants. Filtering hides ordering. The server rejects stale positions if the sibling order or parent changed. Use the editor to change parents. Existing move controls remain available without JavaScript.
- The image title now includes the average and vote count or a note that nobody has voted yet. Eligible visitors can jump to five numbered stars and revise their choice before submitting. A recognized previous vote hides both the form and its link. Selection and returning to the second album page within the same visit also work with scripts disabled.
- English, German and Spanish are included. Back up first, apply the matching integration files, templates and browser assets together, refresh caches and reconcile custom templates separately. The database schema and stored votes remain intact.

Independent review led to fixes for insertion feedback, focus and rating presentation. Chromium and Firefox covered placement at 320, 390 and 1440 pixels. PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0 each passed writable setup and the read-only flow with recovery. Physical touch devices, screen readers, remaining per-function reviews and distribution rights still need review.

Local evidence under `.local/evidence/` · `sort-final-*.txt`, `sort-recovery-*.txt`, `sort-browser-final.txt`, `sort-filter.txt`, `sort-navigation.txt`, `sort-native-flow.txt`, `sort-distribution.txt`.

Category editor, permissions and administration fields · `48fc0a3` · `06b771d`

The concurrent deletion fixture now removes its own empty media and thumbnail directories. Leftover files fail that check immediately. This prevents a later import fixture from colliding with a reused category number. The changelog identifies the development-only surface register without linking to a file absent from the package. Writable installation, read-only installation and recovery passed on PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0. The repeated import passed after fixture cleanup. The distribution rehearsal verified 324 payload files, identical archives, integration and file rollback. No release was published.

Independent review and mixed-permission fixtures cover field preservation. PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0 passed category rendering, interaction and save checks, including a rename with a custom permission. Chromium and Firefox exercised create and edit views in English, German and Spanish at 320, 390 and 1440 px in both themes. The final mobile footer adjustment was checked again in German. Physical devices, screen readers, other views using shared fields and distribution rights remain open.

CrozzTube’s Reports and Roles & Permissions pages separate page actions from individual records. The category editor keeps access choices grouped near the record. Platform-wide metrics would distract from editing one category. In WoltLab 6.3 we inspected the article category list, creation form and existing record without submitting changes. The list places creation beside the heading. The editor names the record in its heading and links back through the breadcrumb. Ordering and group access are separate sections. Keep the explicit 4cms permission choices. A category has individual viewing, upload and discussion rules. The 4cms record name currently sits in the form and the list return is at the bottom. Moving context and return navigation into the shared page heading remains open.

For local WoltLab reference access, use **ACP öffnen** on the existing project in WSC lokal. This opens an authenticated tab. Return to the dashboard after inspection. Leave the reference project unchanged.

`.local/evidence/editor-{render-,php,write-php}{84,85,86}.txt` · `.local/evidence/editor-{browser-final,footer-browser,shell-chromium,shell-firefox,plan,inventory,distribution}.txt`

Category management and direct album links · `c14cf6b` · `585e3c7`

The final category view passed rendering and Chromium interaction checks on PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0. The broader installer and recovery runs overlapped development. The targeted checks cover the final revision. Chromium and Firefox exercised administration in English, German and Spanish at 320, 390 and 1440 px in light and dark modes on the existing PHP 8.5.13 demo. Both browsers also checked direct gallery navigation and the script-free path. Independent review covered focus order, target size and filtered counts.

Physical touch devices, screen readers, the wider design review and distribution rights remain open. Keep the original 4images 1.11 archive separate.

`.local/evidence/category-render-{84,85,86}.txt` · `.local/evidence/category-next-{browser,php84,php85,php86,plan,distribution}.txt` · `.local/evidence/album-branch-{browser,navigation}.txt`

Administration overview and direct actions · `9e91d9e` · PHP 8.4.28 ✓ · PHP 8.5.13 ✓ · PHP 8.6.0 ✓

The installer fixtures cover empty and populated data. Browser checks use the existing PHP 8.5.13 demo. Keep online details closed in shared screenshots. Test denied storage with `node dev/tests/acp-theme.mjs` and browser behavior with `node dev/tests/acp-page-search.cjs`. Chromium and Firefox passed English, German and Spanish checks in light and dark modes, including keyboard use, links, reloads, separate tabs and widths from 320 to 1440 px. German navigation also passed without scripts. Physical devices and screen readers remain untested for this change.

`.local/evidence/overview-{84,85,86,chromium,firefox,storage,plan,distribution}.txt`

Saved items, interface guidance and test cleanup · `bf42a62` · `ccb9bf3`

Installer and recovery checks passed on PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0. Chromium and Firefox rendered English guest, empty, unavailable and populated fixtures at 320, 390, 768 and 1440 px in light and dark modes. Physical devices, screen readers and translated layout checks remain open. The browser fixtures used minimal replacement artwork. The runtime matrix covered the lightbox revision before the separate cleanup change. Repeat packaging and rights review for any release candidate.

`.local/evidence/saved-{release84,release85,86,browser,cleanup,distribution,plan,navigation}.txt`

Mobile administration menu · `464cada` · `dev/tests/acp-page-search.cjs` · `.local/evidence/drawer-{chromium,firefox}.{txt,png}`

Chromium and Firefox passed keyboard, scrolling, dismissal, resizing, navigation and search checks in English, German and Spanish in light and dark modes, plus German navigation without scripts. Existing PHP 8.5.13 only. PHP 8.4 and 8.6 were not rerun. Physical devices and screen readers remain pending.

Find administration pages from the header · `0702d3e` · `.local/evidence/acp-find-{chromium-4,firefox-4,plan}.txt`

Browser tests used the existing local PHP 8.5.13 instance. No new PHP 8.4 or PHP 8.6 run for this CSS and JavaScript change. To repeat, `node dev/tests/acp-page-search.cjs` needs a locally resolvable `playwright-core`, the development account and `BROWSER` and `BROWSER_BIN` for the engine and executable. The test signs out its own account sessions.

Media details and artwork before playback · `f8729c3` · `e60a9fd` · PHP 8.4.28 ✓ · PHP 8.5.13 ✓ · PHP 8.6.0 ✓ · `.local/evidence/poster-{run1-84,run1-85,run1-86,nav,cross,key,cli,upgrade}.txt`

Details reuse existing local previews. No new upload types. Check devices, screen readers, codecs and rights before release. The wider gallery and administration redesign remains open.

Open albums and nested categories directly · `d072571` · `.local/evidence/tiles-{cross2,nav,skip,cli,upgrade}.txt`

This changes the shared album template and gallery CSS. No new PHP code or server matrix run. The last separate checks on PHP 8.4.28, 8.5.13 and 8.6.0 cover media playback. Detail pages and administration still need separate design work.

Gallery search with direct category matches · `1c38414` · `.local/evidence/search-{nav4,cross3,cli,distribution}.txt`

Only gallery CSS and JavaScript change in the installation. No new PHP matrix for this step. The last separate server checks on PHP 8.4.28, 8.5.13 and 8.6.0 cover media playback. Check the on-screen keyboard and long category paths on small devices.

Play audio and video on gallery detail pages · `424609b`

PHP 8.4.28 ✓ · PHP 8.5.13 ✓ · PHP 8.6.0 ✓ · 324 payload files · `.local/evidence/playback-{run3-84,run3-85,run3-86,cross2,nav,distribution,upgrade2}.txt`

The integrated browser works again. The open CrozzTube administration tab allowed opening and dismissing its narrow-screen navigation drawer. Search and account controls sit above the page, with filters next to results. In the same browser AnkerGames showed search over a dimmed page, category previews above the grid and a detail view with breadcrumbs, cover, rating and actions. Compare desktop administration, mobile gallery and remaining subpages before settling the layout. Keep third-party content out of the suite.

Home slideshow prototype · `692a367` · `.local/evidence/showcase-{nav2,cross3,category}.txt`

Chromium and Firefox passed 16 combinations of four widths and two themes with emulated touch. Chromium also covered keyboard use, focus, reduced motion and gallery navigation without scripts. The design remains provisional pending comparison with the open references. Update CSS and JavaScript together. No database change.

[Page, action and component inventory](SURFACES.md)

The register covers 14 public entry points, gallery setup and 22 administration entries including four maintenance plugins. It lists the archive wizard separately. The check compares both language versions with the verified original, patch files and integrated gallery. It flags omissions and identifies outstanding checks for media templates, secondary screens and component states. Named action matching is static. Browser verification remains separate. No installation or database change is required.

Installer upload limits and media checks · `c73c8e9`, `df090e9` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/preflight-{run2,write1}-{84,85,86}.txt`, `preflight-browser{84,85,86}.txt`, `preflight-{visual,upload,cli,code-distribution,code-upgrade}.txt`

Setup passed on PHP 8.4.28, 8.5.13 and 8.6.0 with read-only and writable gallery directories. Tests covered both installation routes, upload limits, missing functions, directory states and unlock. Chromium and Firefox checks covered the media panel and the switch to the server archive in English and German, in light and dark modes at 320, 749 and 1440 pixels.

The rehearsal package for `df090e9` was byte-for-byte reproducible. Synthetic fixtures covered the update from `4cf9480`, rollback and recovery on a new database server. Existing galleries need no database change. Back up and review the file comparison before updating. The suite recognises the two previous setup files by digest. Distribution rights review remains open.

Inactive images and pending reviews in the local demo · `35be7da` · PHP 8.5.13 · `.local/evidence/demo-{installed,repeat,art,nav,distribution}.txt`

Preview with `python3 -B dev/demo_review.py`, add with `--apply` and verify both views with `python3 -B dev/tests/demo_review_examples.py --installed`. Public navigation passed in Chromium. Earlier writable fixtures exercised approval and rejection on the unchanged PHP code under PHP 8.4.28, 8.5.13 and 8.6.0. See `.local/evidence/tree-write1-{84,85,86}.txt`.

Images and pending reviews in the ACP category tree · `d71d181` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/tree-{run2,write1}-{84,85,86}.txt`, `tree-{browser,cross,cli,distribution,upgrade}.txt`

Run `python3 -B dev/tests/category_filter.py` for tree interactions. HTTP tests in `dev/installer_smoke.py` follow both links. Measure query time on large collections before release.

Artwork grids and full previews · `919e321` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/layout-run2-{84,85,86}.txt`, `layout-{nav,cross,albums,cli,distribution,upgrade}.txt`

Run `node dev/tests/gallery-navigation.mjs --discussion` and `python3 -B dev/tests/category_layout.py`. Include the signed-in Lightbox in physical touch and screen reader checks before release.

Find nested categories in the gallery menu · `0e86c2e` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/browse-run3-{84,85,86}.txt`, `browse-{nav,cross,cli,distribution,upgrade}.txt`

Run `node dev/tests/gallery-navigation.mjs --discussion` on the local demo. Duplicate album names exist only in the test document. Check with a screen reader and touch device before release.

Search all 62 ACP settings · `2199109` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/finder-package{84,85,86}.txt`, `finder-{browser,cross,cli,distribution}.txt`

Run `python3 -B dev/tests/settings_finder.py` for interaction checks. The HTTP fixture in `dev/installer_smoke.py` compares destinations with stock fields. Check with a screen reader and touch device before release.

Choose an installation route and compare installed galleries in the browser · `3bacc9b` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/route-final{84,85,86}.txt`, `route-{visual5,cli,distribution}.txt`

See [updating](UPDATING.md). Run `python3 -B dev/tests/browser_integration.py /path/4images1.11.zip --suite /path/unpacked-package` for both routes. Target deployment and rights review remain open.

Verify extracted files and rehearse both installation routes from the ZIP · `4304a53` / `0acafa1` · Web PHP 8.4.28 / 8.5.13 / 8.6.0 · CLI PHP 8.5.13 · `.local/evidence/checksum-{run1-,stock,previous}{84,85,86}.txt`, `checksum-distribution2.txt`, `package-check-legacy3.txt`

See [package verification](DISTRIBUTION.md). HTTP rehearsals used the package from `4304a53`. Repeat distribution checks after documentation changes and record the ZIP digest separately. No public approval.

See the leading images at a glance · `a75c952` · Web PHP 8.4.28 / 8.5.13 / 8.6.0 · CLI PHP 8.5.13 · `.local/evidence/ranks-run1-{84,85,86}.txt`, `ranks-{nav,cross,cli,distribution}.txt`

Run `node dev/tests/gallery-navigation.mjs --discussion` on the populated demo. The test trims only the browser document. Check on physical touch devices before release.

Find the right parent when adding or moving categories · `a42a40b` · Web PHP 8.4.28 / 8.5.13 / 8.6.0 · CLI PHP 8.5.13 · `.local/evidence/placement-run1-{84,85,86}.txt`, `placement-{browser,cross,cli,distribution}.txt`

Run `python3 -B dev/tests/category_filter.py` for the tree and picker. Check announcements when choosing a destination and test touch devices before release.

Browse featured artwork from the gallery home page · `e8c51ca` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/feature-run4-{84,85,86}.txt`, `feature-{nav,cross,gtk,theme,cli,distribution}.txt`

Run `node dev/tests/gallery-navigation.mjs --discussion` on the populated demo. The regression includes 320 CSS pixels with a 32px default font. Verify announcements and touch controls on devices before release.

Recover an installed gallery on a clean server · `f48bc33` · Web PHP 8.4.28 / 8.5.13 / 8.6.0 · CLI PHP 8.5.13 · `.local/evidence/restore-{stock,suite}{84,85,86}-2.txt`, `restore-media.txt`

Repeat both README rehearsals with the chosen web image. The clean rebuild closes the earlier synthetic recovery gap. Next validate each deployment’s custom files, database grants, ownership, external state and post-backup writes before considering production use.

Preview file changes before an update · `8d76d44` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/update-{84,85,86,distribution}.txt`, `update-demo.json`

The demo reported no pending file changes during inspection. Independent review led to handling incomplete output. See the [update guide](UPDATING.md).

View artwork alongside its details and jump to the discussion · `0773145` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/detail-run2-{84,85,86}.txt`, `detail-{live,tab,nav,cli,distribution}.txt`

Run `node dev/tests/gallery-navigation.mjs --discussion` on the expanded local demo. Image 13 has two comments. Image 20 is portrait. Independent review found backwards keyboard traversal in the suggestion. Chromium and Firefox passed the keyboard check after correction. Safari and screen readers remain open.

Give artwork more space in small categories · `b284c15` · Chromium / Firefox · `.local/evidence/albums-{layout,live,cli,distribution}.txt`

Run `python3 -B dev/tests/category_layout.py` against the shipped CSS. Demo category 3 has children and category 10 has one image on page 2. Only CSS changed at runtime. The PHP matrix was not repeated for this step.

Find templates and check changes before saving · `7095a90` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/templates-{rw,ro}{84,85,86}-3.txt`, `templates-{text,browser,cross,gtk,inventory,cli,distribution}.txt`

All 195 local template sources decoded across three sets. Keep the demo read-only. Repeat write and conflict checks only on disposable fixtures. Firefox keyboard activation passed. System WebKitGTK passed after the bundled browser lacked ICU 74. Check Safari on a device. See [operator guidance](INTEGRATION.md) before updating edited files.

Preview statistics changes before applying them · `7f17611` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/stats-{release84,release85,release86,repeat,cli,distribution}.txt` · `.local/evidence/stats-{form,review}-{320,1100}.png`

**Workflow.** Under System tools → Reset stats, a responsive Tabler form replaces immediate individual writes. It works without JavaScript in English, German and Spanish. Explicitly select all categories or one category by number and path. A single category excludes descendants. Inactive images count. Pending uploads and voting history remain untouched.

**Values.** Blank fields retain their values. Zero resets a value. Category views, image views, downloads and votes accept integers from 0 to 4294967295. Ratings from zero to the configured maximum accept either decimal separator and up to two decimal places. Saving now preserves fractional ratings. Ratings and vote counts remain independently editable.

**Review.** Check the scope, category and image counts, target values and actual change count per field. An unchanged selection has no apply button. Only the latest preview in the session is current, for up to 15 minutes. Changes to target records, membership or selected counters can require a new preview. Applying requires a protected form and acknowledgement of backup and scope. Integrations that posted writes directly must adopt this workflow.

**Operation and recovery.** Make a restorable database backup first. Schedule a quiet period for large or busy galleries. Applying locks both tables, compares the starting state and verifies the result. The temporary journal may use space in the PHP temporary directory. InnoDB supports transaction rollback. For MyISAM, 4cms attempts to restore and verify prior values after a caught failure. Process interruption can leave partial changes. If the result is uncertain, stop writers, compare the database with the backup and restore as needed before previewing again. Custom templates with page caching may display previous values until expiry.

**Integration and verification.** Integration preserves the original notice in `admin/stats.php` and adds two suite PHP files. No schema change is needed. Isolated MariaDB 10.11 HTTP tests cover single and global scope, missing confirmation, changed counters and membership, resubmission and forced write failures on InnoDB, MyISAM and mixed tables. A deliberately incomplete MyISAM recovery produced the warning. Chromium rendered the form and review fixture at 320 pixels in light mode and 1100 pixels in dark mode. Large gallery load tests, other browsers and distribution approval remain open.

Find ACP categories by path and reveal them in the tree · `49283f0` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/locate-{final84,final85,final86,filter,repeat,distribution}.txt` · `.local/evidence/locate-{320,1100}.png`

A path such as `City / Roads` distinguishes identically named categories across consecutive levels. Partial names work, and names containing a slash still match literally. Name and exact `#ID` searches remain available. The browser indexes parent relationships once when loading the tree.

**Show in tree** clears the search, opens the path and direct children, and moves keyboard focus to the selected entry. Unrelated branches return to their previous state. Administrators can see neighboring items before reordering. Reordering and deletion stay hidden while filtering. Revealing a result changes no stored data. Escape and ordinary clearing restore the previous view.

The controls are available in English, German and Spanish. The ordinary tree remains usable without JavaScript. Update the view, script and stylesheet together and refresh cached static assets if necessary. No database change is required.

Independent review found Chromium widening a requested 320-pixel window to 500 pixels. The test now measures the actual viewport. The rendered ACP fixture passed at 320 pixels in light mode and 1100 pixels in dark mode. Checks covered duplicate names, orphan categories, focus, keyboard operation and branch restoration. Isolated HTTP runs also checked the delivered view. Other browsers remain unverified for this change.

Move between albums from the page footer · `e7463a9` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/footer-{final84,final85,final86,browser,repeat,distribution}.txt` · `.local/evidence/footer-{320,1440,firefox}.png`

Gallery, search, ranking and image pages now link directly to visible root categories at the bottom of the page. Album pages also list direct children. A leaf links to neighboring albums and the parent. Links reuse the main menu order, language and permission checks without another database query. Empty galleries omit the directory.

Each group shows eight destinations before a native disclosure that works without JavaScript. Independent review caught the case where the current root falls beyond that limit. The disclosure now opens automatically for that root. Existing links, the return to the top and 4images attribution remain available.

Update the gallery context, footer template and compiled CSS together. Integration recognizes the previous revision. Custom templates need to include the new variables themselves. Database and media stay unchanged.

HTTP tests cover empty galleries, visible and restricted branches, a Spanish parent link and the eight and nine root boundaries. Chromium checked navigation at 320, 390, 959, 960 and 1440 pixels and followed a sibling link. Visual inspection covered light at 320 and dark at 1440 pixels. Firefox also rendered the footer at 390 pixels wide with JavaScript disabled. This was a visual check. Interaction tests ran in Chromium. Rebuilding CSS and producing two rehearsal packages gave byte-identical results for each. Publication rights remain open.

Prepare the original 4images 1.11 archive in the browser · `46cf446` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/archive-{browser84,browser85,browser86,http84,http85,http86,github,visual,cli,distribution,package}.txt`

The bilingual assistant accepts an original ZIP upload, a private server ZIP or the pinned GitHub download. It shares verification and staging with the CLI. One gallery is prepared without installing the original separately. The private record stays outside the site. A setup key and backup acknowledgement are required. Occupied destinations stay untouched. Switch the document root manually before database setup. Existing galleries keep their separate workflow. Distribution rights remain under review.

Upload and server tests covered rejection, recovery and the switch to the database form on all three runtimes. Separate Apache runs covered installation and ACP login. PHP 8.5 also fetched the live GitHub revision and verified it through the CLI. Chromium exercised upload and checked layouts at 320, 768 and 1440 pixels. Other engines remain untested. The rehearsal package passed standalone integration.

Use the gallery appearance on script-free member pages · `3d3f51f` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/theme-sync-{apache84,apache85,apache86,browser2,unit,history,distribution}.txt`

Chromium checked opposite system and gallery settings, System changes, restoration and blocked gallery JavaScript. Other engines remain unverified. Node checked subdirectory scope, HTTPS, storage events, tab fallback and blocked cookie writes. Apache returned the styled HTTP 413 response on all three runtimes. Each run matched exactly one expected POST size warning. The PHP 8.6 development server returned its own 413 before PHP executed. All eight recognized member route inputs converged. The two rehearsal ZIPs were byte-identical and standalone integration passed.

Read and link individual gallery comments · `f2f8a70` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/discussion-{check84,check85,check86,browser,seed-check,history,distribution}.txt`

Chromium checked direct links, long text and layout at 320, 390, 768 and 1440 pixels in light or dark system mode. Other engines remain unverified. HTTP tests covered empty, mixed and hidden discussions, member contact visibility, moderation links and form access. Temporary tables verified repeat imports, counter recovery and preservation of edits. All seven recognized route inputs converged. Two rehearsal archives were byte-identical and standalone integration passed.

Preview neighboring images on the detail page · `beae7a7` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/neighbors-{check84,check85,check86,browser,history,distribution}.txt`

The gallery navigation test follows links in both directions at 320, 768 and 1440 pixels and matches preview filenames to demo titles. HTTP tests check the text link with a missing thumbnail. The original and five recognized earlier route versions produced the same result. Rehearsal archives were byte-identical and standalone integration passed. Browser coverage is limited to Chromium.

Browse ACP images across subcategories and switch views · `f5ed144` · PHP 8.4.28, PHP 8.5.13, PHP 8.6.0 · `.local/evidence/media-list-` (`http84.txt`, `http85.txt`, `http86.txt`, `browser.txt`, `colors.txt`, `upgrade.txt`, `distribution.txt`)

Chromium checked both views at 320, 390, 768 and 1440 pixels, system light and dark colors, selection, saved layout and operation without scripts. HTTP fixtures cover grandchildren, combined filters and pagination. Updating four files from 80e02c8 left no pending patches. Two rehearsal ZIPs were byte-identical and standalone integration with the original 4images 1.11 archive passed. Other browser engines remain unverified.

Continue reviewing gallery views. Distribution rights review remains open.

Find ACP categories and create children directly in the tree · `5515afd` · `.local/evidence/acp-tree-*` · PHP 8.4.28 `http84.txt` · PHP 8.5.13 `http85-run2.txt` · PHP 8.6.0 `http86.txt` · Chromium `browser.txt`, `filter.txt`, `fixture.txt` · `upgrade.txt`, `distribution.txt`

The isolated `python3 -B dev/tests/category_filter.py` test covers orphan entries, branch restoration and the return of actions. Chromium exercised the local demo at 320, 390, 768 and 1440 pixels, mobile search controls in three languages and script-free operation. The 4images 1.11 packaging rehearsal produced byte-identical archives.

Larger demonstration gallery and compact album grids · `f32269f` · `.local/evidence/demo-expand-*` · Chromium `navigation.txt`, `size.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `http{84,85,86}.txt` · `distribution.txt`

Chromium compared filenames and titles across both album pages against the catalogue at 320, 768 and 1440 pixels. Switching between 3, 12 and 9 images per page worked at four widths. All 40 JPEG checksums matched. Rendering the SVG sources reproduced the 28 new JPEGs byte for byte. The original archive rehearsal produced two identical ZIP files.

Compact gallery navigation and a new footer · `57a918b` · Chromium `.local/evidence/nav2-{regression,browser,search,footer}.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/nav3-http{84,85,86}.txt` · `.local/evidence/nav3-distribution.txt`

With the local demo running, `node dev/tests/gallery-navigation.mjs` checks five Chromium widths, the 960-pixel transition, column threshold and focus return. Additional browser runs covered nested and empty albums, search, script-free navigation and the footer across eight pages in three languages. The original archive rehearsal produced byte-identical ZIPs. Distribution rights still require review.

Direct highlight selection and standalone gallery notices · `9d709c0` / `c3df7ae` · Chromium `.local/evidence/standalone-browser.txt`, `.local/evidence/picker-browser.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/standalone-http*.txt` · `.local/evidence/picker-distribution.txt`

Shared error pages and full-width Lightbox · `e365571` · Chromium `.local/evidence/error-browser.txt`, `.local/evidence/error-lightbox-browser.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/error-http-run2-*.txt` · ZIP `.local/evidence/error-distribution.txt`

Rankings, nested covers and account shortcuts · `63a9002`, `5a7c40e` · Chromium `.local/evidence/rankings-browser.txt`, `.local/evidence/covers-browser.txt`, `.local/evidence/gallery-account-browser.txt`, `.local/evidence/gallery-noscript-run1.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/gallery-package-run4-*.txt` · ZIP `.local/evidence/gallery-release-package.txt`

The gallery offers manual featured previews and inline search filters. Browser evidence `.local/evidence/home-feature-*`, `.local/evidence/catalog-search-*` · PHP 8.4.28 / 8.5.13 / 8.6.0 + ZIP `.local/evidence/gallery-feature-*` · `4e7acab`

The ACP uses a single responsive task sidebar with active branches and keyboard focus transfer. `0315c49` · Chromium `.local/evidence/acp-backend-reference-*` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/acp-final-*.txt`

Continue the WoltLab-inspired grouping through high-use ACP workflows after category management. Apply the CrozzTube visual direction to the shared surfaces and continue the gallery design through the remaining public routes. The local demo includes revisions `58b0467`, `2f570f5` and `1f294d9`. Browser evidence is in `.local/evidence/home-discovery-*` and `.local/evidence/acp-structure-*`. HTTP evidence for PHP 8.4.28, 8.5.13 and 8.6.0 is in `.local/evidence/restructured-gallery-acp-final-php*.txt`.

The public image detail viewer in `default_960px` uses revision `73dd803`. Keep the media, action routes and neighbor navigation together. When comments are visible, their section retains the `#comments` anchor. The `.local/evidence/public-detail-redesign-*` files record Chromium and the PHP matrix.

The public category layout in `default_960px` uses revision `c69a7ff`. Keep the page-size form above the image grid when images are listed. Category jumping and account access go below the content. The shared header handles search. The `.local/evidence/public-category-redesign-*` files record Chromium and the PHP matrix.

The [local integration command](INTEGRATION.md) produces a fresh, separate site under `.local/integrations`. The installation and migration HTTP fixtures use that entry point. Preserve the active demo and use an isolated target for setup. Fresh integration starts with the original 4images 1.11 ZIP or the pinned official GitHub snapshot. The acquisition code uses revision `a75d737` and evidence is in `.local/evidence/github-baseline-*`. Revision `d7cf43b` adds a separate upgrade and paired restore rehearsal for an installed 1.11 gallery with stock test data. The same PHP 8.4.28, 8.5.13 and 8.6.0 logs also record the installed-gallery check. Review the real installation and its backups before any deployment.

The [existing-site file preflight](INTEGRATION.md#file-preflight-for-an-existing-gallery) uses code revision `4f4270d`. Evidence is in `.local/evidence/existing-site-preflight-*`. Run it against a stable local directory. Its expected tree digest identifies the suite output, while each file state describes the inspected snapshot. The [private staging and verification commands](INTEGRATION.md#stage-and-verify-existing-site-file-changes) use code revision `c9de4e1`. See `.local/evidence/existing-staging-*` for the CLI matrix and disposable payload-copy rehearsal. The [managed-file checkpoint](INTEGRATION.md#create-and-verify-a-file-checkpoint-before-activation) uses code revision `b15f4a5`. See `.local/evidence/existing-checkpoint-*` for the CLI tests and the disposable fixture restored from the checkpoint. Build activation on this checkpoint and the paired database and media backups. The [interrupted-update inspection](INTEGRATION.md#inspect-an-interrupted-file-update) uses code revision `87ff604` and verifies the paired artifacts and both file states. See `.local/evidence/recovery-inspect-*` for its tests. The [managed-file activation and rollback commands](INTEGRATION.md#activate-or-roll-back-the-managed-files) use code revision `694d453`. Their regression tests and the Linux mount boundary check are in `.local/evidence/recovery-write-*`. This local experiment changes managed files only.

The local gallery contains 20 geometric demo images across a 13-category hierarchy, including an empty nested album and an album restricted to administrators. The [demo loader](../dev/demo-gallery/README.md) can repeat the import safely. Use isolated smoke tests for empty sites, permission changes and negative cases.

Start from the local `suite` branch in the 4images workspace. Read [project rules](../AGENTS.md), [baseline provenance](UPSTREAM-BASELINE.md), [feature inventory](INVENTORY.md), [architecture](ARCHITECTURE.md) and [status](PROJECT-STATUS.md). The origin and upstream remotes already exist with disabled push URLs.

Run `php dev/patch.php` to check the known file states and `docker compose ps` to check the local runtime. The generated tree and test data are under the ignored `.local/` and the Compose database volume. Keep the synthetic DB when running ordinary code checks. For a fresh install test use an independently prepared, empty 4cms fixture. Do not reuse the original installer on an existing schema or another project. The upstream ZIP is the source of the original file versions, and `dev/baseline.json` pins its digest. `.local/evidence/` holds local test records and browser captures.

Expand the known-source compatibility checks into functional tests for media and PHP diagnostics, including CAPTCHA and uploads. The headless GD tests for synthetic files already cover GIF, JPEG and PNG. The fresh MySQLi schema and connection now exercise `utf8mb4` in disposable SQL fixtures. The existing site database stays on its original charset. Migration 001 now copies a quiescent, restored 15-table 4images snapshot into a dedicated empty MariaDB 10.11 staging database. It accepts the original engines and uniform `utf8mb3_general_ci`, checks for text key collisions, validates columns and indexes and verifies row signatures and next IDs. Keep the staging target isolated. A failure during schema creation or copying can leave an incomplete target. Start a new candidate after diagnosis. The preserved source snapshot remains the recovery point. Before cutover, inspect the snapshot with a privileged account for custom triggers, routines or other objects outside the 15-table contract. Verify account recovery after the collation change. The media snapshot covers the four local media roots and binds to the matching SQL dump. Disposable end-to-end tests restore the legacy and migrated recovery pairs and load the migrated image page, original and thumbnail over HTTP. The planned upgrade path needs verification of media, ownership, application behavior and rollback on a site-specific staging copy. The [native browser installer](INSTALLATION.md) handles fresh setup after patching the verified archive. Use the disposable installer smoke test for authorization, review, schema failure, both configuration paths and the first ACP login. Modernization, updates and repair of existing galleries are outside the current product setup scope. Password writes now use Argon2id. Successful login upgrades both supported legacy hash formats. Account recovery now uses an expiring one-time link in the configured HTTPS origin. A disposable mail fixture covers dispatch, confirmation and session invalidation. Before a live enablement, configure the private recovery state outside the web root, safe access logging and the intended SMTP or local mail transport. Keep subsequent patches source-bound, model file and database recovery separately, and record compatibility by runtime and by exercised flow. Release and repository changes require the owner and rights holder decisions described in the architecture.

Continue with the individual administration screens and responsive table and form replacements. The shared Tabler layout is deployed locally. The `acp-http-php*.txt`, `acp-chromium.txt` and `acp-*.png` files in `.local/evidence/` record the verified paths and browser checks. Inspect the remaining standalone PHP information and progress pages and verify every operation before treating the administration as complete. Use browser and accessibility checks as the Tabler and Flowbite interfaces expand.

The dashboard is now rendered by the stock home route with an owned PHP view and a scoped local stylesheet. The code revision is `7b8b928`. Dashboard evidence is in `.local/evidence/dashboard-*`. The dashboard links to image review. Other administration pages and the full accessibility matrix remain open.

Image review is available through the existing validateimages route. The code revision is `dbe2c11`. Evidence is in `.local/evidence/image-review-*`. For an interrupted operation, inspect any remaining queue and published rows and their associated files. Reconcile them manually before retrying an uncertain decision. Continue the coordinated visual treatment across the administration before final acceptance.

The settings route now renders seven section forms at code revision `609e7ef`. Evidence is in `.local/evidence/settings-*`. InnoDB uses a transaction. MyISAM settings writes need `LOCK TABLES` and attempt to restore prior values on a failed write. An abrupt interruption or uncertain result can require manual reconciliation. Preserve the legacy sectionless partial-update interface when changing the writer, and keep the revision check for the displayed section.

The compact tree and grouped editor use code revision `a3b29a4`. HTTP evidence is in `.local/evidence/category-workspace-http-php*.txt`. The Chromium run is in `.local/evidence/category-workspace-browser.txt`. The parent-position filter is progressive enhancement. Server validation still handles all writes.

Category administration uses the original ACP route at code revision `0a129bc`. Evidence is in `.local/evidence/categories-*`. Allow only administrators to submit changes. Keep `LOCK TABLES` available and deny HTTP access to `.fourcms-category-*` directories in the configured media and thumbnail roots. The local Apache configuration covers the defaults `data/media` and `data/thumbnails`. For an interrupted removal, compare the affected rows, original paths and any remaining staging directories under both media roots with the paired database and media backups before retrying or cleaning up. A cleanup warning after verified deletion can leave protected staging directories to inspect. Both ACP import paths use the shared category lock and check the destination. Verify file and database recovery separately when modernizing the classic transformations.

Comment administration uses the original ACP route at code revision `957781f`. Evidence is in `.local/evidence/comments-*`. Keep `LOCK TABLES` available for the admin database account. If removal or its recovery cannot be verified, compare the affected comment rows and image and user counters with the previous state before retrying. Keep each public counter update in one SQL UPDATE with an embedded COUNT when changing comment or image workflows. The direct image and import paths and the coordinated design pass remain open.

Image search and list use the original ACP route at code revision `722fa36`. Evidence is in `.local/evidence/published-images-*`. Preserve the legacy search field names and the return URL built from validated search values. The legacy back action consumes a shared session value. Keep previews limited to verified local raster thumbnails. The image editor reuses the shared lock for category changes, gallery upload and image review.

Image editing uses the original ACP route at code revision `ff806e8`. Evidence is in `.local/evidence/published-image-edit-*`. Keep `LOCK TABLES` available and allow writes to the configured media and thumbnail directories for file operations. After an uncertain save, verify the stored category and media fields, both old and new files, and the search index before cleanup or a retry. Classic image transformations still need verified recovery for copied or modified files.

Direct ACP image creation uses code revision `0354ae0`. Evidence is in `.local/evidence/acp-image-create-*`. Local uploads require writable media and thumbnail destinations with hard-link support. Keep `LOCK TABLES` and the advisory lock shared with category management and uploads available. If a batch result is uncertain, check image rows, media and thumbnail references, the files on disk and the search index before retrying.

The coordinated ACP redesign now covers the shared frame, grouped navigation, appearance control and dashboard at code revision `670dc8d`. Evidence is in `.local/evidence/acp-shell-design-*` and `.local/evidence/acp-shell-theme-unit.txt`. Carry the hierarchy and interaction patterns into the remaining screens. See the [architecture](ARCHITECTURE.md).

The Flowbite frame and home page of the `default_960px` template use code revision `2c97b03`. Read the paired [changelog](../CHANGELOG.md#public-gallery-frame-and-home-page) and inspect `.local/evidence/public-gallery-*`. To rebuild the packaged CSS, run `npm ci --prefix dev/gallery-assets --ignore-scripts` followed by `npm run build --prefix dev/gallery-assets`. Refresh the stylesheet checksum in its patch manifest when the output changes and run the integration checks. Hosting uses the checked-in static assets.

Published image deletion in ACP uses code revision `5571977`. Evidence is in `.local/evidence/acp-image-delete-*`. Keep `LOCK TABLES` and the shared category lock available. Local cleanup requires writable media and thumbnail directories. If a result is uncertain, reconcile image and dependency rows, Lightboxes, author counters and file references before retrying or cleaning up. The recovery fixtures cover handled database failures. An abrupt interruption requires reconciliation against the backup.

Basic server media import in the ACP uses code revision `a65766f`. Evidence is in `.local/evidence/acp-image-import-*`. Keep `LOCK TABLES` and the shared category lock available. It reads the media and thumbnail directories and verifies the registered rows. Test classic resizing, file moves and original backups on an isolated copy before using them on an existing catalogue.

The automatic thumbnailer uses code revision `efa1913`. Evidence is in `.local/evidence/acp-thumbnail-*`. It needs an operating-system temporary directory outside the web root, a writable thumbnail destination with hard-link support and the shared category and database locks. ImageMagick and NetPBM require `proc_open` and executable converter paths. For uncertain results, compare the image record and thumbnail files before retrying.

The ACP image resizer uses code revision `1b529e2`. Evidence is in `.local/evidence/acp-resizer-*`. Provide a private temporary directory for conversion and writable media or thumbnail directories for same-filesystem replacement. Provision an existing writable recovery directory with mode `0700` or stricter outside the web and application roots and all public aliases. The default is `fourcms-resize-backups` beside the document root. An existing private location can be supplied with the PHP constant `FOURCMS_RESIZE_BACKUP_DIR`. Keep `LOCK TABLES` and the shared category lock available. For manual recovery, use `recovery.json` to check the recorded restore path, image, original digest and resized digest against the current row and file. Protect retained originals in site backups and account for their storage separately.

The administration palette and dashboard hierarchy were refined at code revision `dcfc036`. Evidence is in `.local/evidence/acp-palette-*`. Use the shared navy, gold and neutral palette and the mode-specific action colors for further ACP screens.

The public `default_960px` image detail page uses code revision `2711861`. Evidence is in `.local/evidence/public-gallery-details-*` and `.local/evidence/public-gallery-detail-*.png`. Keep the stock media template and authorization checks for each media type. Watch the existing duplicate-vote check in the session and browser cookie and the server-side update result when extending interactions.

Public category browsing in the `default_960px` template uses code revision `f63f43f`. Evidence is in `.local/evidence/public-gallery-categories-*` and `.local/evidence/public-gallery-category-*.png`. Use the shared paging markup on future gallery result lists. For the `default_960px` template, check image visibility before rendering and keep the authorization-sensitive feeds out of the legacy disk cache.

Public search in `default_960px` uses code revision `847b298`. Evidence is in `.local/evidence/public-gallery-search-*`. Reuse the same visibility predicate for result counts and image navigation. Check CSRF before updating the search session from a POST. Preserve the difference between an active filter with zero matches and an unused filter.

The public Lightbox in `default_960px` uses code revision `c384748`. Evidence is in `.local/evidence/public-gallery-lightbox-*`. Keep the POST and CSRF guards before list writes, and use the same normalized IDs for the gallery, detail navigation and ZIP token.

Public sign-in, registration and account recovery use code revision `d300608`. Evidence is in `.local/evidence/public-gallery-account-*`. Keep the sign-in destination allowlist and the reset page's session-bound token, same-origin stylesheet, referrer policy and cache control. The account frame can be reused for future profile and upload screens.

The public profile, private account settings and contact form use code revision `01ca808`. Evidence is in `.local/evidence/public-gallery-profile-*`. Keep profile visibility, permission to contact members and administrator-mail preferences distinct. An accepted reactivation email can outlive a rejected write. If the write outcome is uncertain, check the stored account status and address before retrying.

The public upload in `default_960px` uses code revision `ae955f8`. Evidence is in `.local/evidence/public-gallery-upload-*`. The route needs writable media destinations and hard-link support within each destination filesystem. Apply the staging-directory HTTP denial to custom media roots or server configurations. If the database outcome is uncertain or the process is interrupted, reconcile database references with the media and thumbnail directories before a retry. The writable smoke fixtures cover request-level cleanup for confirmed failures.

The public eCard workflow in `default_960px` uses code revision `69cb6b0`. Evidence is in `.local/evidence/public-gallery-postcard-*`. Use a valid gallery sender address and a trusted canonical gallery URL for email, supplied by a host allowlist or `SCRIPT_URL`. Keep access logs that include eCard links private. A card becomes unreadable after ten days. The confirmed save of a new card attempts to remove expired rows. When a mail result is uncertain, a retry can send the same link again.

Member image and comment management in `default_960px` uses code revision `3289f3c`. Evidence is in `.local/evidence/public-gallery-contributor-*`. An incomplete cleanup warning calls for verifying the remaining files and their references before removing them. Writes require database permission for `LOCK TABLES` and the advisory lock shared with category management and uploads. If the result is uncertain, check the image record, comments, eCards, counters and search index before retrying. Abrupt interruptions and external user integration remain outside the fixture coverage.

The Tabler user directory uses code revision `a4d1f56`. Evidence is in `.local/evidence/acp-users-*`. Keep administrator search values in the POST body and bounded session data. Use the opaque reference for paging and the legacy back action.

The Tabler account forms use code revision `13f65ff`. Evidence is in `.local/evidence/acp-accounts-*`. Preserve the stock account routes, extension fields, password normalization and activation options. Account writes require `LOCK TABLES` with WRITE access for the user, group and membership tables and READ access for the ACL table. Inspect the affected account, group and membership rows together if a save outcome is uncertain. Reconcile confirmed rows and group IDs before retrying a partially completed batch. Classic public registration still validates and writes separately.

The ACP group editor uses code revision `9e9de90` and the shared category policy uses `1891f01`. Evidence is in `.local/evidence/acp-groups-*`. Keep the shared category advisory lock ahead of the WRITE locks for groups, memberships and ACL and the READ locks for categories and accounts. If a rollback or deletion is uncertain, compare those tables with the pre-change backup and reconcile all linked rows before retrying. Keep dormant grants and duplicate intervals when changing selectors. Deep category visibility is calculated from the same ancestry in ACP and the gallery. Old permission-sensitive cache files are bypassed by the new namespace.

The ACP account deletion flow uses `17885c1` and related session and content guards use `9d94707`. Evidence is in `.local/evidence/acp-user-delete-*`. Keep the category advisory lock ahead of the account and gallery table locks. If a rollback or removal is uncertain, reconcile accounts, groups, memberships, ACL rows, sessions and session variables, published and pending images, comments and their image and user counters, postcards, Lightboxes, search rows and local files with the paired backup. Review local files after a media cleanup warning. Preserve the independence of published and pending IDs. External integrations and crash recovery still need deployment-specific validation.
