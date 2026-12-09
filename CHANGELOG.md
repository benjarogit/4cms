# 4cms changelog

[Deutsch](CHANGELOG.de.md) · [Project status](docs/PROJECT-STATUS.md) · [Release requirements](docs/ARCHITECTURE.md#distribution-and-dependencies)

This log records changes to the 4cms suite for separately acquired 4images 1.11. Each entry describes the change, why it was made and the verification available at the time. Commits identify the implementation. Release dates and versions are assigned when a release is approved.

## Unreleased

### Read category depth left to right and switch plain visibility quickly

The previous row still made a parent look like a child: the injected disclosure sat in the leading slot together with the drag handle, so a chevron occupied the same place as a child's indent. The row now follows WoltLab's node-tree reading order. A fixed 44 px leading slot holds only the disclosure, so a top-level parent and a top-level leaf start their title at the same x; depth is expressed by the child indent and its guide line alone. The trailing group carries the quick visibility switch, the media counts, the 44 px drag handle and the 44 px row menu. The chevron is a stroked SVG on the same 20 px grid as the other row icons and keeps a 44 px target.

Categories whose own rule is plain public or admin-only can now be switched directly in the list. The switch posts through the existing locked update path with CSRF, POST-only and target-revision checks and writes `auth_viewcat`; it never flattens a group or signed-in rule, and inherited restrictions keep the static lock with the inherited wording. The accessible name names the category and the current level. A real active/disabled flag independent of permissions is not introduced.

Every ACP card header now uses one quiet treatment: a transparent surface with a 3 px accent bar, a hairline rule and a 17 px/660 title. This replaces the per-card tint from the first editor pass and the 15 px/650 variant recorded earlier in this section. Jodit uses one shared palette for its container, toolbar, workplace, placeholder and status bar in light and dark, so the editor no longer shows its own grey dark theme inside the ACP.

Reference basis: WoltLab Core 6.3 `categoryList.tpl` keeps the title left with the object toggle and row actions right, `categoryAdd.tpl` groups general, position and permissions, and `nodeTreeView.scss` uses indentation, a leading handle and trailing buttons. The live 6.3 ACP still refused the connection; no live WoltLab save is claimed.

Validation: `dev/tests/category_filter.py` passed on PHP 8.4.28, 8.5.13 and 8.6.0 (30 checks per runtime), including inherited visibility, filtered child counts, script-free rendering and invalid visibility. `dev/tests/category-handle-browser.cjs` passed in Chromium and Firefox at 320 px German and 1440 px English, now also asserting the switch's accessible name, label, target value, minimum size, viewport fit, control non-overlap and no horizontal overflow. The normal ACP route was rendered in Chromium in light and dark: rows stay 52 px, the leading slot is 44 px, titles start at 353/391/430 px for depths 1/2/3, and the trailing controls keep their order. A live toggle on category 4 moved public → administrators only → public with a receipt each time and returned `auth_viewcat` to 0; all other categories were unchanged. Evidence: `.local/evidence/category-admin-consistency-2026-12-08/`.

Upgrade impact: none; category view, controller, CSS, JavaScript, shared ACP stylesheet, regression tests and documentation change. No schema, category, ordering, permission or gallery data changes. Owner acceptance, a manual screen-reader pass and the global editor profiles remain open.

### Finish the category toolbar and editor and unify every ACP card header

The category list and editor now share one visual language. The filter toolbar is a single row of 40 px controls: a search field with its icon, a scope select, a 40 px icon-only reset and one segmented expand/collapse group. Visibility is an icon only, with a distinct shape and colour per level (public, registered, group, administration), a tooltip and the full wording in the accessible name; inherited restrictions remain part of that name. Media status reads as icon plus number; inactive and pending states share the same geometry and keep their links. Text labels remain only for assistive technology, so the row stays quiet.

The category description now uses the same Jodit editor as Pages, with a reduced toolbar limited to formatting and links. Descriptions are stored as sanitized HTML and rendered on the category page in the 4cms theme; legacy templates keep the escaped plain-text variable and RSS receives text only. The hint now explains where the description appears instead of describing the implementation.

Every administration card now uses one header treatment from the shared ACP stylesheet: the same quiet primary tint, hairline rule, rounded top corners and a 15 px/650 title. List, editor, dialog and module cards read as siblings; the per-card blue, green and amber colouring from the first editor pass is gone.

Validation: `dev/tests/category_filter.py` passed on PHP 8.4.28, 8.5.13 and 8.6.0, covering the icon-only visibility and media semantics, the single-row toolbar and the unchanged filtered, empty and invalid states. `dev/tests/category-handle-browser.cjs` passed in Chromium and Firefox at 320 px German and 1440 px English. The editor was rendered through the normal ACP route: Jodit initialises with the reduced toolbar, the sanitized description reaches the category page, and the category, Pages and comments card headers share the measured 15 px/650 title, tint, rule and rounded top corners. No category, ordering, permission or gallery data changed.

Upgrade impact: none; ACP templates, the shared and module stylesheets, the category controller, the new shared HTML allow-list, Jodit assets, the category description variable and regression tests change. No schema, category, permission or gallery data changes. Owner acceptance and a screen-reader pass remain open.

### Rebuild the ACP category rows on a compact leading rail

The owner rejected the previous category-list appearance. Re-measuring the rendered page showed concrete defects: the script-injected branch toggle sat on top of the 44 px drag handle, the trailing status column reserved 28–34 rem and the media cell 19 rem, so names wrapped to three lines at ordinary widths and the counts drifted far from the title; between 320 and 390 px the status group overflowed the row (the action menu started around x=429 on a 390 px viewport). The sidebar also still repeated “Kategorien verwalten” as a subheading directly above the link with the same label.

The tree now uses one compact row. A leading rail holds the 44 px disclosure and the 44 px drag handle side by side; the name, ID and child count plus the effective visibility follow inline; direct image totals, inactive images and pending approvals form a quiet trailing status group next to the row menu. Public visibility is muted text, while restricted, inactive and pending states keep a filled chip. Descriptions stay out of the tree. Rows measure 52 px from 900 to 1440 px and reflow by the actual list width (26 rem container query) instead of the viewport. The disclosure no longer renders a duplicate child count; the filtered child count remains in its title and accessible name. The duplicate sidebar subheading is removed, and the page title and active navigation label match. Handle-only dragging, the explicit move dialog, permissions and existing actions are unchanged.

Reference basis: WoltLab Core 6.3 source shows a dedicated node handle, title link and row actions; its live category route refused the connection on this pass, and the earlier QA list had only one item, so saved reordering is not claimed. CrozzTube Content was opened at `/admin/content`; Quick Actions → Manage Content Categories selected “Documentary”, and the dialog’s selection, name, sort order, Cancel, Delete and Save controls were inspected. Cancel exited without saving. The dialog informs action grouping but is not treated as a row-tree reference.

Validation: `dev/tests/category_filter.py` passed on PHP 8.4.28, 8.5.13 and 8.6.0, including inherited visibility, filtered child counts and script-free states. `dev/tests/category-handle-browser.cjs` passed in Chromium and Firefox at 320px German and 1440px English, including title/navigation consistency, handle-only drag, keyboard move preview, cancel without saving and a new assertion that disclosure, handle, information and action regions never intersect. The normal ACP route was rendered in Chromium at 1440, 1280, 1100, 1024, 997, 900, 768, 500, 390 and 320px: zero document/body overflow, no control intersections, no duplicate navigation labels and no console/page errors; the row menu and dark theme were checked separately. No category, ordering, permission or gallery data changed. Screenshots, measurements and checksums are in `.local/evidence/category-row-compact-2026-12-08/`.

Upgrade impact: none; ACP templates, CSS, JavaScript, the navigation subheading and regression tests change. No schema, category, permission or gallery data changes. The visual direction awaits owner acceptance; the current WoltLab live route and a saved reference reorder remain open.

### Add a read-only, grouped system check

The ACP now has a "System check" page with seven read-only groups: PHP runtime, PHP extensions, database, directories, cache, web/HTTPS and file state. Each row carries a value, a short explanation and a text status (ready, notice, attention, critical); the overall state summarises the counts. The page checks PHP 8.4+, memory, upload limits, required and optional extensions, GD formats, database version/charset/collation/engine/tables/size, media and temporary directories, cache and OPcache, HTTPS and session cookies, configuration permissions, core files and the installed 4images version. It changes nothing, accepts only GET/HEAD, sends `no-store`, and keeps the existing protected PHP report as a separate link. The former “System tools” group is now “System” with subheadings for Operations (maintenance, system check, PHP report), Backup, Templates and Data.

Validation: the new `--system-check-only` fixture passed on PHP 8.4.28, 8.5.13 and 8.6.0, covering all seven groups, representative rows, no-store, active navigation, POST rejection without rendering diagnostics or changing settings, and guest/member isolation. The dashboard fixture still passes on PHP 8.5.13. Chromium covered 1440, 390 and 320 px and the dark theme without horizontal overflow, duplicate IDs, unnamed links or page errors. Evidence: `.local/evidence/system-check-2026-12-08.log`, its screenshots and manifest.

Upgrade impact: none; the page and its two patch manifests are new files and no schema or data changes. Owner acceptance and a manual screen-reader pass remain open.

### Brand 4cms and give gallery pages a metadata contract

The suite now ships its own aperture mark as SVG, ICO, Apple touch icon and 192/512 app icons, plus a 1200 × 630 social preview and a web app manifest. The ACP uses the mark and the localized title "4cms · Verwaltung", sends `noindex,nofollow`, and references the same icons. The public header shows the mark with the configured site name instead of a hard-coded 4images label.

Every modern gallery page now emits one description, canonical URL, Open Graph and Twitter card block. The site-wide description and sharing image are editable under Settings → General. Pages can override the search title, search description and sharing image in English and German. Canonical URLs remove `sessionid` and `l`; sharing-image values accept only HTTP(S) or gallery-relative paths without traversal. Five Page columns store the optional overrides.

Validation: the fresh `--pages-only` fixture passed on PHP 8.4.28, 8.5.13 and 8.6.0 and now checks stored Page metadata, public OG/canonical output, the site description and sharing-image settings, and the SEO toggle. Chromium measured no horizontal overflow or page errors at 1440, 390 and 320 px, and the home, ACP, Pages and Settings surfaces were captured. Migration 004 was applied to the existing development database and is idempotent; the fresh-install schema hash was updated. Evidence: `.local/evidence/branding-meta-2026-12-08.log`, its JSON, screenshots and manifest.

Upgrade impact: existing installations run `dev/migrations/004-pages-meta.php` with `--check` and `--apply` after a database backup; fresh installs already contain the columns. No media or existing Page content is changed. A manual screen-reader run, Windows/IIS rewrite validation and the WoltLab-style read-only Systemprüfung remain open.

### Turn the ACP overview into a linked administration dashboard

The overview now combines operational counts with recent activity and system data. Eight quick-access pills reach categories, approvals, tags, Pages, boxes, maintenance, settings and backup. Four primary KPI cards for images, approvals, comments and users carry 30-day trend chips and 14-day sparklines; categories, tags and Pages keep compact tiles. A 14-day upload/comment chart adds a legend, an accessible SVG title/description and 14-day totals. The system-health card segments media, previews, database and cache, shows PHP, database, memory and upload values, and names non-writable directories instead of only flagging attention. Activity cards show media and comment thumbnails, member initials, pending badges and direct ACP links; compact presence chips pair relative times with role badges and no longer expose IP addresses or raw session locations; three ranking cards use relative bars, localized numbers and an out-of-range rating badge. ACP buttons now share one geometry (8 px radius, weight 600; 12 px small buttons) and the 4images blue, and the brand mark reads 4cms.

Validation: the fresh dashboard fixture (`--dashboard-only`) passed on PHP 8.4.28, 8.5.13 and 8.6.0, covering KPI counts, ranking order, guest aggregation, hidden addresses and media size; avatar initials use PCRE because mbstring is optional. The Pages/language/SEO fixture passed on PHP 8.5.13 with the new dashboard markers. Chromium measured no horizontal overflow and no console or database errors at 1440, 390 and 320 px. Accessibility: the chart is one described image whose grid, bars, axis and line are hidden from assistive technology; KPI links read as a sentence (for example "Bilder 26 27 in den letzten 30 Tagen"); the presence count is decorative because the paragraph repeats it; success, warning and neutral text use light-dark() contrast tokens (lowest measured 5.30:1 light, 7.68:1 dark); focus rings are 2 px; the chart anchors its labels on the last day and enlarges them below 620 px; the storage legend becomes single-column below 480 px. A manual screen-reader run, the WoltLab-style read-only system check and canonical Page-slug redirects remain open. Evidence: `.local/evidence/admin-dashboard-polish-2026-12-08.log`, its screenshots and manifest.

Upgrade impact: none; the ACP stylesheet cache buster changes and no schema or gallery data is touched.

### Complete editorial controls for Pages, languages and box titles

The Pages list now supports direct activation and deactivation plus deletion with a separate confirmation step. Both actions use the stored update time as a compare-and-set guard, so a stale list cannot overwrite or remove a page changed in another tab. Activation still requires visible text in both languages; deletion is available without `ext-dom`. Every row keeps Edit, public preview and the new status/delete controls.

The Languages page is no longer read-only. Administrators choose English or German as the default for new visitors; the choice is stored in `language_dir`, validated against the shipped EN/DE packs and clears the cache. Both languages stay available, Spanish remains unexposed, and the catalogue still shows code, availability and the active default.

Home-page box titles now have separate English and German names. The box table gains `box_name_en`/`box_name_de` with an idempotent upgrade and backfill from the previous single name; the ACP edits both names and shows the current language with the other as secondary text. The home page selects the active language with a fallback, so German shows “Top-Bilder”, “Neue Bilder”, “Kategorien” and the English page keeps its names. The box status switch’s screen-reader label was corrected (it announced the opposite state).

Validation: the fresh Pages fixture passed on PHP 8.4.28, 8.5.13 and 8.6.0 and now covers toggle, reactivate and confirmed delete; the home-box fixture passed with localized EN/DE rendering, ordering, visibility and delete; PHP lint and the in-app Chromium ACP check passed. Canonical redirects for changed Page slugs, the WoltLab-style separate ACP authentication/security model, Firefox/320 rechecks and screen-reader/WCAG passes remain open.

### Align the gallery shell with the owner's navigation feedback

The header is now an explicit overlay layer, so the open search panel and user menu render above sort, view and media controls instead of behind them. Opening one header panel closes the other, and outside clicks or Escape dismiss both. The current page is marked with `aria-current="page"` and a filled navigation state; hover and focus states use a visible accent underline.

The appearance switch moved from the header into the footer as a segmented System/Light/Dark control with icons and accessible names. The language selector is footer-only; the duplicate header copies are removed. The bracketed “[Admin Control Panel]” footer text is gone and administration remains in the user menu. The signed-in “Registered users” disclosures are removed from content pages because the user menu already provides profile, saved media, moderation and sign-out. User-menu entries gained consistent 18 px icons, and the saved-media button now uses a 20 px filled bookmark, an accent border and `aria-pressed` for its saved state. The footer’s “Back to top” control uses the same compact icon-and-label styling as the preference controls.

The demo’s duplicate “Slider (newest images)” box is disabled; the home page keeps the spotlight and the latest-images grid. No schema, permission or media data changed. Box names remain stored per record, so the demo’s remaining default box headings still appear in English on the German page until box titles become multilingual.

Validation: the fresh Pages/language/SEO fixture passed on PHP 8.4.28, 8.5.13 and 8.6.0; PHP lint, Pages sanitizer and route/language tests passed; `node --check` accepted the updated browser tests. A focused Playwright Chromium run at 1440 and 390 pixels confirmed the user menu above page controls, no page errors, no horizontal overflow, footer preference/language/back-to-top controls and a working theme switch that returned to System. The in-app Chromium check covered German home, rankings and the public Page. Firefox and 320-pixel checks passed for the shell; screen-reader and full Lighthouse rechecks remain open. Evidence: `../.local/evidence/shell-navigation-footer-2026-12-08.log`, its screenshots and `../.local/evidence/shell-seo-language-2026-12-08.manifest.txt`.

### Record category acceptance and shared-gallery scope decisions

The owner accepted the rendered category presentation and the approved ACP action hierarchy on 7 December 2026 at code revision `f4c61752c6df294559b174b2e140752e637154ea`. The category package remains limited to its approved scope; the management-page title and duplicate “Add categories” entry were not changed.

The owner confirmed the architecture boundary on 7 December and selected the implementation scope on 8 December: target public content routes (home, category/album, search/results, rankings, detail, saved media and public profiles), excluding login/registration, upload and e-cards initially; place boxes only in named slots; and consolidate media sources (Spotlight/latest/top/random/selected categories) and presentations (slideshow/grid/list) in one controller while preserving existing options. The shell uses one responsive layout/drawer; global user-menu actions own sign-in/profile/saved-media/sign-out, with optional Signed-In-As and online-list boxes as content only. Search behavior, filters, suggestions and options remain unchanged and only move into the shell. Initial in-app events are comments on a member’s media and confirmed approval/rejection of that member’s uploads (excluding follows, mentions and reactions), with unread count, recent list, item/mark-all-read actions, settings and a paginated full list. Detailed named slots/controller eligibility, media controls, notification recipients/read rules, preference defaults, email delivery and retention remain open. Implementation must suppress self-notifications, verify ownership on every list/read/settings request, and emit events only after confirmed source writes. No product code, schema, settings, box rows or gallery data changed.

Validation/evidence: read-only normal-route review of ACP Boxes, Appearance settings and gallery home; SQL inventory of six box records and relevant settings; WoltLab public user menu/notification list and scoped search control in Community 6.2.9; CrozzTube Website Configuration; source trace of box, home, header, footer, comment, upload-review and search behavior. The current WoltLab ACP box-list route redirected to reauthentication; no credentials were entered. Category acceptance: `.local/evidence/category-gallery-owner-acceptance-2026-12-07.log`. Architecture review and SHA-256: `.local/evidence/home-architecture-owner-review-2026-12-07.log` and `.log.sha256`. Owner scope choices and remaining questions: `.local/evidence/shared-shell-owner-decisions-2026-12-08.log` and `.log.sha256`. No tests were rerun because product code did not change.

Upgrade impact: none. Before implementation, agree concrete slots/controller eligibility and media controls, plus notification recipients/visibility/read semantics, preference defaults, retention/pagination and whether existing email notices remain separate or connect to the in-app center. The selected I-86 event and interaction scope is recorded; these remaining policy details gate the implementation package.

### Compare bundled WYSIWYG candidates for editorial Pages (I-53)

The owner-selected Pages scope is multilingual English/German with a title, unique slug, content and active state; both languages must be present before activation. Active pages are public, inactive/missing slugs reveal no content, and v1 has no group ACL. The minimal Pages system is not implemented.

The local prototypes compared Lexxy 1.0.4 (MIT, prototype only) with Jodit 4.21.1 (MIT). The owner selected Jodit's MIT core for local Pages integration, with no premium features. Chromium 158 and Firefox 157 verified Jodit's localized toolbars and heading menus, `Alt+F10`, `ArrowRight`, `Escape`, touch formatting, system/light/dark display, widths through 320 pixels, form-value serialization and zero external requests. The native `required` check accepts Jodit's visually empty `<p><br></p>` value, so product code must validate meaningful content on the server and return an editor-associated error. The package README advertises a paid premium/branding plan; its exact package MIT license does not state that purchase is required. Branding/distribution acceptability remains open for owner/legal review. No Pages product files/schema or sanitizer have been added. No PHP, save/reopen, screen-reader or full WCAG tests ran. Exact versions, hashes, screenshots, references and limitations are in `docs/SURFACES.md` and `.local/evidence/jodit-pages-prototype-evaluation-2026-12-08.log`.

Upgrade impact: none. Product editor integration still requires exact asset/notice review, an allowlisted server renderer/sanitizer, security tests and accessibility verification before release.

### Record sitewide SEO, language, shell and Pages security decisions (I-53/I-72/I-84/I-87/I-88)

The owner selected WoltLab-inspired paths for all public route families, including Pages, while keeping existing `.php` routes compatible: named routes for fixed views, type+stable-ID+slug for records, direct unique root-level slugs for Pages, and named account paths. Apache/LiteSpeed, Nginx, lighttpd and IIS are the requested server matrix; no authorized IIS test environment is available, so IIS remains unvalidated and must not be claimed as supported yet. The exact controller/query map, canonical redirect policy and rewrite adapters remain to be implemented and tested.

The selected language system targets English as default and English/German as the only exposed languages. Detect a supported browser language on first visit, persist explicit member choice in the account and guest choice in a cookie, and keep the existing Spanish source files intact. This is not yet implemented: current ACP language options and request-level `l` handling can still expose Spanish. WoltLab's main navigation and user-panel responsibilities are selected as a structure reference, independently styled for 4cms/CrozzTube and mapped to existing permission-appropriate actions. The owner also selected `ext-dom` as a Pages prerequisite following WoltLab's public WCF requirement; 4cms will write its own DOM allowlist and disable Pages clearly when the extension is absent. This does not change the general PHP 8.4 minimum. No product routes, language settings, shell, Pages schema or database changed in this decision package. [Reference/source evidence](.local/evidence/seo-language-owner-direction-2026-12-08.log)

Validation/evidence: source trace confirmed the current `language_dir` setting discovers Spanish, request-level `l` accepts any installed `main.php` and is propagated in generated URLs, setup offers English/German, and public views/actions include `index.php`, `categories.php`, `details.php`, `search.php`, `top.php`, `lightbox.php`, `member.php`, `login.php`, `register.php`, `logout.php`, `postcards.php` and `rss.php`; technical endpoints include `captcha.php`, `download.php` and `thumbnail.php`. WoltLab's live routes show route-name paths, typed ID+slug records and direct Page slugs; its URL-rewrite and language manuals, WCF input-filter sources and PHP `dom` requirement were read. Public WoltLab Pages/language ACP routes still require reauthentication. CrozzTube language, Pages and SEO screens were inspected read-only. No tests were rerun because product code did not change.

Upgrade impact: none for this documentation/decision package. Implementation must update the fresh-schema/setup contracts for member language preference and Pages storage, preserve old `.php` routes, verify supported server behavior, and explicitly leave IIS unverified until tested.

### Modernize the category journey from ACP ordering to gallery browsing

The approved category presentation now labels aggregate card counts only when visible subalbums contribute; direct-image results remain scoped to the current album. Parents with visible child albums show a neutral direct-image empty notice, while leaf albums retain their empty state. Cross-category random media is no longer inserted automatically into album content, but random media remains available in its other contexts for a future explicitly targeted box. The duplicate homepage category chooser and footer category directory are removed; the global header/drawer tree and contextual child cards remain, as do full-path selectors in search, Lightbox and recovery workflows. Section jumps are shown only on long listings. In the ACP, direct up/down row actions are removed while handle ordering and the explicit destination dialog remain; the existing ordering endpoint is retained for compatibility. Category and homepage cache-key versions were bumped to prevent old rendered HTML from surviving the change. The category management title and duplicate “Add categories” ACP navigation entry were not approved for this package and remain open.

Why: the previous interface mixed descendant totals with direct-image results, repeated instructions whose destination cards were already visible, offered overlapping category routes and could surface a random image from an unrelated album. The category journey is part of the larger box/page/menu/header/footer architecture; this package decides only the approved category-specific presentation and does not add a schema or remove the random-media feature.

Validation: category fixtures passed on PHP 8.4.28, 8.5.13 and 8.6.0; focused gallery checks passed in Chromium and Firefox at 320/768/1440 pixels in System/Light/Dark, guest/admin; keyboard and no-JavaScript paths were checked in both engines, touch activation in Chromium. ACP category handle checks passed in both engines at 320/1440; the category filter/placement regression suite passed at 320/1100. Lighthouse on category 10 scored 1.0 for accessibility, best practices and SEO. The broader `gallery-navigation.mjs` still fails at its earlier homepage-grid assertion on line 246, before its category checks run. Demo category hit counters 3, 6, 8 and 10 were restored to their recorded baseline. Evidence is indexed in [SURFACES](docs/SURFACES.md) and [project status](docs/PROJECT-STATUS.md), including the focused browser/PHP logs, Lighthouse JSON and the broad-suite failure.

Upgrade impact: no database or category-data migration. Existing category ordering routes and random-media behavior outside category pages remain. Deploy the changed integration patches and gallery assets together; cache-key changes ensure fresh output without requiring manual cache deletion. The owner accepted the rendered category result on 7 December 2026. The broad navigation suite’s unrelated homepage-grid failure remains open; distribution-rights review and release approval are still required.

### Restrict category dragging to the visible handle and restart the category UX review

The ACP category tree instructed “Drag the handle” but made the entire row draggable. Dragging a name/link could therefore begin a move despite the on-screen instruction. Only the visible handle now starts native dragging; it precedes the category details while the row menu stays at the trailing edge. Category names remain selectable and links remain navigation controls. The handle’s accessible name distinguishes drag from activating it to choose a destination. The existing destination path, position and inherited-visibility preview remain unchanged; no category data or schema was changed.

The review follows the normal ACP tree entry through a saved synthetic move and the public category path. The current demo category was not moved. WoltLab 6.3 source/live review confirmed a node tree with a dedicated drag handle, row title link, quick activation, context menu and a save-sorting action. The 4cms row-menu move and direct up/down shortcuts still overlap; owner acceptance of the overall workflow remains open.

Validation: `dev/tests/category_filter.py`; `dev/installer_smoke.py --categories-only` on PHP 8.4.28, 8.5.13 and 8.6.0; `dev/tests/category-handle-browser.cjs` in Chromium and Firefox at 320/1440 (name drag no-op, handle drag preview, keyboard menu, Escape cancel, saved order unchanged); public category checks in both browsers for guest/admin visibility at 320/1440. Upgrade impact: none; this changes only ACP presentation/interaction and its regression harness. [Evidence](docs/SURFACES.md#acp-categories-with-detail-editor--complete-function-row) · `.local/evidence/category-move-handle-live.log`

### Record the category-first UX scope and WoltLab 6.3 box/header/footer references

The handoff now starts with the owner’s category-backend → public-gallery review order. Owner notes extend I-32/I-33/I-72/I-83 and add I-84/I-85: consolidate the duplicate Spotlight/box sliders, consider account/online/footer widgets as boxes, rebuild the public header/footer around distinct menus and a protected credits row, and remove the per-box jump strip after confirmation. No box schema or public header/footer behavior changed in this package. The previous ACP list-pattern pilot is explicitly not treated as an accepted suite-wide design. [Ideas](docs/IDEEN.md) · [WoltLab comparison](docs/SURFACES.md)

### Review public category browsing before redesign

The read-only category walkthrough recorded issues that request handling alone cannot reveal: card totals include descendant albums while the image list counts direct assignments, an empty parent repeats an instruction to open children already shown above, and an empty leaf displays a global random image from another category. The category page also combines child navigation, site-wide category links, a chooser and section jumps; which paths remain should be decided with the shared menu/box/page layout rather than hidden in a local CSS pass. AnkerGames and the public WoltLab Plugin Store supplied catalogue patterns; PortWatch’s visible race list has no nested album equivalent. The WoltLab ACP category route required re-authentication on revisit, so its earlier one-category live observation remains the limit.

Validation: `/categories.php` with categories 3, 6 and 8 on the existing PHP 8.5.13 demo; System/Light/Dark at 1000×700 without horizontal overflow; live AnkerGames Filter and WoltLab Plugin Store category interactions. Existing guest/admin visibility and PHP 8.4/8.5/8.6 category fixture results remain tied to `1fa8f31`. No product code, schema, ACP/database setting, category data or permissions changed; the browser appearance selector was temporarily cycled and restored to System. No upgrade impact. Owner acceptance and the design decisions in [SURFACES](docs/SURFACES.md) remain open. Local captures are in `.local/evidence/category-gallery-redesign-discovery-2026-12-07.log`.

The current development baseline and test results are recorded below. A public package requires distribution rights review, an approved file inclusion list and release verification.

### Make routine decisions and bundle owner acceptance

The project rules now direct agents to make routine decisions within approved scope, finish feasible checks and present outstanding acceptance items together with evidence. The handoff applies this to the next joint review. [Project rules](AGENTS.md#starting-resuming-and-closing-a-work-package)

### Unify ACP lists and make box activation direct

The box manager, maintenance and tag catalogue now share one list structure: a page lead, a panel header with count and primary action, a data table with sentence-case headers, a status switch in the row, named icon actions and a deliberate empty state. Below 760 pixels each table becomes labelled cards, so 320-pixel layouts need no horizontal scrolling. Boxes use the pattern for direct activation and a compact name/content/position/status row; maintenance groups its jobs into panels and now sends CSRF tokens with every action; tags use the same panel and table. Shared styles live in `fourcms-admin.css`; page styles only add domain-specific widths and colours. WoltLab’s box grid and “Rebuild data” list were the references, with CrozzTube for the toolbar separation. Checked in Chromium and Firefox at 320, 768 and 1440 pixels, with the box harness on PHP 8.4.28, 8.5.13 and 8.6.0 and the maintenance and tag fixtures on PHP 8.5.13. Remaining lists follow in later stages. [Verification](docs/SURFACES.md#home-page-boxes--i-33)

### Complete the WoltLab ACP reference comparison

The signed-in WoltLab ACP was compared fully read-only on 7 December 2026: media, tags with editor, users, categories, settings, templates and template groups, dashboard, system check, mail form and statistics. The comparison confirms the tag model of a main tag with synonyms and the list patterns. It also shows the deliberate 4cms additions: field search across all settings, destination preview when moving, recipient selection and preview before sending, plus content counters, storage usage and an online list on the dashboard.

This QA instance lacks comment moderation, a backup view and a gallery module; the system check tests only the environment. The installer comparison requires a reinstall and stays open. Product code is unchanged. [Verification](docs/SURFACES.md#live-reference-woltlab-acp--7-december-2026) · `50157b2`

### Check the ACP plugin list

The list is built from the files under `admin/plugins` and shows the title from the file header or the filename as a fallback. A dedicated check confirms the four built-in entries, that unsafe file names and symbolic links are ignored, and that access requires an ACP session. Temporary check files are removed. Product behaviour is unchanged. [Verification](docs/SURFACES.md#acp-templates-and-plugins--complete-function-row)

### Verify the contact form in the test harness

The existing installer check now drives two synthetic members through the regular profile entry into the contact form. It asserts the rights of guest, locked account, member and administrator, the exact notice for empty fields without delivery, the refusal of injected headers in the subject, the success notice with the return to the recipient profile, exactly one mail captured in the local test mailbox with recipient and body, and an unknown and a locked recipient (`user_showemail=0`) rejected with the exact notice and no mail. The earlier failure was in the test, which reopened the profile after locking the recipient instead of reusing the form token it already had. Test accounts and mails are removed in `finally`; the demo keeps the separately documented error path because it has no mail transport. Passed on PHP 8.4.28, 8.5.13 and 8.6.0. In the browser, Chromium and Firefox passed labels, tab order, native validation, the notice with the retained draft and the layout without overflow at 390 px in German dark and 1440 px in English light and dark. [Verification](docs/SURFACES.md#contact-form-and-member-mail--function-row)

### Track ideas and evidence across work packages

The project rules now require an idea and architecture check when a work package starts or resumes, plus a recorded outcome, verification status, handoff and cleanup before closing. This keeps completed and still-open parts visible across OpenCode sessions. The rules for the product runtime and updates are unaffected. [Project rules](AGENTS.md#starting-resuming-and-closing-a-work-package)

### Remove and confirm keyword chips directly

Each keyword chip now carries a visible × with an accessible name, next to the existing tap-to-edit action. Removing drops only that term, keeps the remaining order and updates the submitted value. Starting an edit keeps the chip in the list and marks it, so the field no longer appears to lose an entry. Committed, changed, removed and duplicate terms are announced in one transient snackbar with a close button, pause on hover or focus, Escape and reduced-motion support; duplicates name the tag. The snackbar is a separate shared asset (`fourcms-snackbar.js`/`.css`) loaded by the gallery header and by every ACP page. Copying the gallery feed address, copying an album link in the category list and the search-index completion report now use it; the previous status regions stay as fallbacks. The search-index progress bar keeps its own element. The suggestion list now offers words from the media title, the selected category, the description and existing tags instead of whole tag titles, including a word from the middle of an existing tag name; a typed phrase with a space still completes existing tag names. Chromium and Firefox passed at 320, 918 and 1440 pixels in German, English and Spanish across the published editor, batch creation, approval queue, gallery upload and own-media edit; the comma-separated fallback still works. [Verification](docs/PROJECT-STATUS.md#keyword-chips-feedback)

### Keep visible tag suggestions under crowding

Single-word suggestions now run as two independent groups: tag names starting with the input and matches inside a name. Visibility, exclusions and the deterministic order apply before each group limit, so hidden or poorly ranked candidates cannot displace visible ones, and aliases count once through their main tag. Three prefix and two inner matches fill the visible five; the word table remains a draft and is not used. [Verification](docs/PROJECT-STATUS.md#tag-suggestion-crowding)

### Make category dragging unambiguous

The category row is now the only drag source, links no longer start their own drag, and text selection in the tree is disabled while ordering. A visible note names the handle and the row menu; the dialog shows how many subcategories move along. The server check moved only the chosen category and its branch; Chromium and Firefox confirmed the selection and the empty text selection. [Verification](docs/SURFACES.md#acp-categories-with-detail-editor--complete-function-row)

### Manage home page boxes in the ACP

Settings → Boxes replaces the single box from “Appearance”. The page lists boxes with name, ID, content type, position 1–5, order and a direct activation switch; create and edit offer the category multi-select, image count and disable switch, while the list supports delete with confirmation. The gallery sorts active boxes among the sections; empty and disabled boxes drop out with jump target and separator. Details from a box return to it. An existing single box is adopted once. The flow follows the WoltLab core (`Box.class.php`, `BoxAddForm`), reduced to one table with fixed controllers. “Create standard boxes” adds slider, top images, random image, new images, categories and account; fresh installations activate top images, new images and categories and leave slider, random and account disabled. Footer links remain reserved for the menu system. Checked on the demo, in Chromium/Firefox and with the `--box-only` harness fixture on PHP 8.4.28, 8.5.13 and 8.6.0. [Verification](docs/SURFACES.md#home-page-boxes--i-33)

### Leave settings without a browser dialog

The settings pages no longer block navigation with a `beforeunload` dialog; the visible notice about unsaved changes remains. Chromium and Firefox switched after a change without a dialog. [Verification](docs/PROJECT-STATUS.md#settings-without-a-dead-end)

### Configure the home page in the ACP

“Appearance” now contains only the home page slider and pagination; section order lives with the boxes and the former position fields are removed. Pagination moved from its own “Page navigation” section into “Appearance”, with old links redirecting. Saving clears the page cache. Checked on the demo and in Chromium/Firefox. [Verification](docs/SURFACES.md#home-page-configuration-in-the-acp--i-59)

### Reach maintenance from the ACP menu

The maintenance page was only reachable by its address; the ACP menu had no entry. It now sits in the “System tools” group labelled “Wartung”, “Maintenance” and “Mantenimiento” and opens the existing page with “Run now”, enable/disable and the token. The job behaviour is unchanged. Syntax was checked on PHP 8.4.28, 8.5.13 and 8.6.0, the regular entry in the demo in all three languages and the menu test. The patch manifest recognises the previous state as a preimage. [Verification](docs/SURFACES.md#further-actions--per-action-matrix)

### Schedule maintenance jobs

A maintenance page in the ACP lists the planned jobs with state, last and next run, interval and the last result. “Run now”, enable/disable and a token-protected `cron.php` entry or CLI call run them without a daemon; a database lock prevents double runs. Shipped are the comment-counter refresh, the resumable search-index rebuild and the cache clear. Jobs are grouped, and “Run all due jobs” executes everything that is pending. The token lives in the settings and can be regenerated. Fresh installations create the job table on first use, so no migration is needed. [Verification](docs/PROJECT-STATUS.md#maintenance-jobs)

### Load gallery thumbnails only when they are needed

Thumbnails now use native lazy loading: the first images stay eager, the first one also carries a high fetch priority, and every further thumbnail is deferred and decoded asynchronously. Width and height still come from the thumbnail, so reserved space prevents layout jumps. No JavaScript is required and the markup falls back to the previous behaviour in older browsers. The change sits in the shared thumbnail helper, so albums, search, lightbox, home and category views behave the same. [Verification](docs/PROJECT-STATUS.md#lazy-thumbnails)

### Give gallery feeds a stable channel identity

Gallery, album and image-comment feeds now derive the channel date from their newest entry instead of the request time, so repeated polling no longer looks like new content. An empty feed omits the date. Each channel names its language and an `atom:link` with `rel="self"`, so readers can identify the feed and its address. Existing feed URLs, counts, permission filtering, enclosure previews and `private, no-store` stay unchanged. No migration is needed. [Verification](docs/PROJECT-STATUS.md#stable-rss-channel-data)

### Keep merged keywords free of empty entries

Confirming a tag synonym now rebuilds the image keyword field from the retained entries and their separators. Previously the duplicate was emptied but its separator stayed, so a merge could store `Main,` or `Main,,Other`. Remaining keywords keep their order, duplicate assignments stay collapsed and the keyword search index is rebuilt. No migration is needed; existing stored entries are untouched until their next edit. The tag fixture covers a published image whose synonym follows another tag, the pending image, the order and the index, and passed on PHP 8.4.28, 8.5.13 and 8.6.0. The existing demo confirmed the stored result. [Verification](docs/PROJECT-STATUS.md#tag-synonyms-and-merges)

### Resolve tag synonyms and confirm merges

The tag editor can add alternate names to a main tag. Tag suggestions and whole-name synonym searches in the gallery resolve to the main tag. Image labels and result filters use the main name. If an alternate name already has its own assignments, the ACP previews the library and pending counts separately. Confirmation moves the assignments to the main tag, removes duplicates and preserves the old tag link. Replaying a confirmation or changing the reviewed assignments requires a fresh preview. Existing installations rerun the updated [tag migration](docs/UPDATING.md#central-image-tags). Tested on PHP 8.4.28, 8.5.13 and 8.6.0. The PHP 8.5 fixture restored a current backup and a fixture in the pre-synonym backup format. [Verification](docs/PROJECT-STATUS.md#tag-synonyms-and-merges)

### Label and copy gallery RSS subscriptions

Gallery, album and image pages identify which updates their existing RSS link carries. The copy button places the same feed address on the clipboard and confirms success in a brief snackbar. Where the clipboard is unavailable, the address can be copied manually. The native feed link works without JavaScript. Feed URLs and automatic discovery are preserved. No migration is needed. [Verification](docs/PROJECT-STATUS.md#rss-subscription-links)

### Use a readable question for guest comments

Where comment verification is enabled, guests in the modern gallery answer a simple addition question using the keyboard. The preview needs no answer. A wrong answer or an expired question returns a fresh question and preserves the draft. The question is session-bound, single-use and valid for ten minutes. Existing posting rights and flood checks apply. No migration is needed. [Verification](docs/PROJECT-STATUS.md#guest-comment-verification)

### Fix a blank comment preview in the integrated browser

The formatted draft now renders directly in the gallery with its light and dark colors. The preview keeps basic formatting and web links and excludes external media and draft HTML attributes. No migration is needed. [Verification](docs/PROJECT-STATUS.md#gallery-comment-composer)

### Open and preview gallery comments

“Write a comment” opens a compact editor on the image detail page. Bold and italic format the selection directly, and Link keeps selected words as the label. More holds the other BBCode controls. Preview retains the draft and uses the published text formatter in an isolated frame. Clicking Preview works without JavaScript. No database migration is needed. [Verification](docs/PROJECT-STATUS.md#gallery-comment-composer)

### Show visibility and IPTC status in the image approval queue

The ACP shows who can see each image after approval, using inherited album visibility and the destination album’s image access rule. The read-only IPTC status distinguishes an available suggestion, a confirmation that still matches the file, changed file details and sources that cannot be checked. These details sit beside the decision and are available as its accessible description. This update requires no additional migration. [Live verification](docs/PROJECT-STATUS.md#image-approval-context)

### Publish image credits after confirmation

Local JPEGs can suggest a creator, credit line, source and copyright from IPTC. The gallery upload receipt shows the proposal to the uploader and accepts a separate confirmation. The ACP batch result links to the image editor, where administrators can confirm or hide the credit. Modern and classic server imports offer a per-image opt-in. The gallery shows a compact line under the image once approved and leaves technical EXIF available in its expandable section. Unreviewed IPTC values are no longer rendered publicly. Original files stay byte-identical. Fresh setup includes the schema. Existing installations use migration 003. [Verification](docs/PROJECT-STATUS.md#confirmed-image-credits) · [Update guide](docs/UPDATING.md#enable-image-credits)

### Show and generate thumbnails during server import

The ACP server-import report shows whether an importable file has a thumbnail, needs one or has an unsupported format for automatic previews. “Generate missing thumbnails” is selected by default and uses the gallery's size, quality and fit settings. Turning it off still preserves valid existing thumbnails. The import leaves original bytes intact. The classic import keeps IPTC and additional fields. Resizing or annotating the original is unavailable from that import action. No database migration is needed. [Verification](docs/PROJECT-STATUS.md#thumbnails-during-server-import)

### Check thumbnails before resizing and separate original replacement

The ACP Auto-Image-Resizer opens in thumbnail mode using the gallery thumbnail defaults. A read-only check lists the current and target dimensions. Administrators select the individual thumbnails to resize. Replacing the image file displayed in the gallery and offered for download has a dedicated maintenance action and requires a private recovery copy before each replacement. The two workflows have separate review, write and receipt routes. No data migration is required. [Verification](docs/PROJECT-STATUS.md#separate-thumbnail-and-original-resizing)

### Serve smaller WebP gallery previews

The home grids, albums and search results can display a WebP copy of a local JPEG or PNG thumbnail. The preview route checks the current album and image permissions before serving either format. The existing thumbnail remains the fallback for browsers and servers without WebP and for images that would not benefit from conversion. The ACP batch form and gallery upload share automatic thumbnail generation and use the same size, fit and quality settings. Originals and custom thumbnails are preserved. No database migration or bulk conversion is required. [Verification](docs/PROJECT-STATUS.md#webp-gallery-previews)

### Repair missing thumbnails with gallery defaults

The ACP Auto-Thumbnailer puts eligible images first and explains why other files were skipped. Counts describe the rows shown and a notice identifies a truncated report. Administrators can generate selected previews using the same effective size, quality and fit settings as gallery uploads. One-off overrides are available in a collapsed section. A change to the defaults invalidates the standard preview before any file is written. The update replaces the relevant gallery and ACP files and needs no database migration. [Verification](docs/PROJECT-STATUS.md#repair-missing-thumbnails)

### Remove generated ZIP downloads for individual files

The image detail offers a single direct download. The single-file ZIP menu and archive generation have been removed. Retired links return a notice and a way back to visible media for users with download rights. A file that is already a ZIP still downloads in its original format. The saved-list ZIP remains available. The update replaces the gallery assets and the download route and needs no database migration. [Verification](docs/PROJECT-STATUS.md#removal-of-single-file-zip-downloads)

### Find saved images and see the ZIP count

The German gallery now uses “Merken” at the image and “Merkliste” in the menu, collection and confirmations. Each saved card puts a compact, keyboard-accessible remove control in a fixed position. The ZIP label counts readable local files within the current size limit across the entire collection, using the same rights and file selection as the archive. External files are identified separately and checked when downloading. The update replaces gallery routes, templates and assets. Existing saved lists need no database migration. [Verification](docs/PROJECT-STATUS.md#saved-images-and-zip-count)

### Rate an image directly beside its title

The image detail places the five stars next to the average and vote count in the title area. The stars show the current selection. The separate Rate button submits it, and the result returns to the same area. Keyboard selection and submission work without JavaScript. Viewers without voting rights still see the public score and vote count. The update replaces the gallery detail template, rating form and stylesheet. No database migration is needed. [Verification](docs/PROJECT-STATUS.md#image-rating-at-the-title)

### Remove individual album and tag filters from search results

Album and tag filters now have individual remove buttons beside the result count, including on empty searches. Removing a filter retains the other criteria, sort mode, result layout and page size, and opens page one. Removing the last search criterion opens the focused search form. The controls work without JavaScript. Updating replaces the gallery assets and the search route and needs no database migration. [Project status](docs/PROJECT-STATUS.md)

### Show direct image suggestions in the gallery header

The gallery search opens next to its header control. Typing the start of a title shows up to five direct links with the album and a local thumbnail when present. The existing album suggestions and extended search remain available. Enter in the search field submits the full gallery search. Arrow keys move between suggestions and Escape closes the panel and returns focus. Inactive media and pictures outside the viewer's allowed albums are excluded before suggestions are returned. The update replaces gallery assets and the search route and needs no database migration. [Project status](docs/PROJECT-STATUS.md)

### Show search index progress without a page reload

The ACP applies each confirmed batch to the status card and index totals. When the counter scrolls out of view, a single snackbar updates its count and offers a keyboard-accessible link to the counter. Pausing stops additional automatic batches and keeps completed work. If the browser loses a response, it reads the saved status before allowing manual continuation. The existing final confirmation still appears once and the result remains on the card. The existing demo verified scrolling, pause, recovery and a quiet reload after completion. The update replaces ACP assets and needs no database migration. [Project status](docs/PROJECT-STATUS.md)

### Show a one-time completion for rebuilding the search index

The final successful batch displays a brief snackbar with the number of images processed. The result remains on the status card when the page is reloaded or reopened. Manual and automatic runs were verified in the live demo. The search index and category screens use the same snackbar styling. Updating installs the shared stylesheet and needs no database migration. [Project status](docs/PROJECT-STATUS.md)

### Copy a gallery link from a category row

The ACP category menu offers “Copy gallery link”. The copied address retains the category and language and excludes session parameters. A short status appears after the clipboard accepts the link, and keyboard focus stays on the action. If clipboard access is unavailable, the menu presents the clean address for manual copying. Verified in the live demo with keyboard and mouse. Updating replaces the category assets and needs no database migration. [Project status](docs/PROJECT-STATUS.md)

### Show category ordering and moving feedback at the row

Both saves focus the affected row and show one compact confirmation with the saved path and a gallery link. Reordering also shows the current position. The one-time receipt is removed from the address after display. Reloading or opening a used link returns to the tree without an extra notice and keeps the row anchor when available. The live demo verified both saves and reloads. This update replaces the category assets and needs no database migration. [Project status](docs/PROJECT-STATUS.md)

### Return directly to a moved category

After a category moves to a different parent, the ACP opens the destination branch and focuses the moved row. The compact confirmation below it shows the saved path and a gallery link. A recoverable conflict reopens the move dialog with current hierarchy and permissions. If the proposed destination or position is unavailable, the dialog starts at the saved position and asks for a new selection. The demo confirmed the focused row and the matching gallery path for Passstraßen. Category rendering and retry fixtures ran separately on PHP 8.4.28, 8.5.13 and 8.6.0. Updating replaces the category assets and needs no database migration. [Project status](docs/PROJECT-STATUS.md)

### Pick dates and times in ACP editors

Published images, pending images, comments and editable account timestamps use a combined calendar and time field. The controls support keyboard entry and seconds. Existing saved times round-trip through the editors, including an unchanged local time in a repeated hour. Validation keeps an invalid draft available for correction. The list search continues to use calendar days. There is no database migration. [Project status](docs/PROJECT-STATUS.md)

### Filter users by registration and last activity dates

The advanced user directory filters group registration and last activity separately. Each accepts either calendar boundary with keyboard entry and a native calendar. Through includes the full selected day in the directory's displayed time zone. The directory uses the same PHP validation and range logic as the image and comment lists. Existing precise searches retain their exclusive bounds and the database session's time zone. Search tickets still retain the criteria for pagination and the return from an account. No database migration is needed. [Project status](docs/PROJECT-STATUS.md)

### Filter images and comments by calendar date

The advanced ACP filters group optional From and Through fields in a native date picker with keyboard entry. Through includes the full local day, and the same date in both fields selects that day. The image list filters on the stored date shown in the gallery. Both lists use the time zone of the displayed timestamp. Reversed ranges and invalid dates receive field feedback. Existing exact-time links remain exclusive and retain their original time-zone interpretation. Image and comment editors keep their precise timestamp entry.

The shared PHP range builder compares stored timestamps against one or more intervals. It handles short and long calendar days and keeps the neighbouring day out when a clock rollback crosses midnight. The update needs no database migration. [Project status](docs/PROJECT-STATUS.md)

### Add and manage tags from the ACP

The ACP has one Tags destination. The catalogue displays the name, clickable library image count and rename action in aligned columns. Search, sorting and the image assignment filter stay with the list. A compact editor on that page creates a tag or previews and confirms a rename. Duplicate-name feedback appears beside the input. Revising a preview preserves the proposed name. The exact catalogue selection follows a renamed tag. Unassigned tags can be suggested in the ACP. Gallery suggestions still depend on visible published images.

The workflow uses the existing central tag schema. There is no additional database migration. It also removes PHP warnings caused by image counts for missing categories and when closing the database connection after a failed query. Validation and open acceptance are tracked in the project status. [Project status](docs/PROJECT-STATUS.md)

### Manage image tags centrally

The ACP library lists tags with their image counts and opens the image list with an exact filter. The tag field suggests existing names alongside free entry. Gallery suggestions draw only from media visible to the current user. Administrators can preview a global rename, including its effect on pending uploads, and confirm the change. Links generated with the tag ID continue to work after renaming.

ACP batch creation, server imports and changes to a saved image's tags use InnoDB transactions alongside the existing media write lock. Full ACP restores preserve tag IDs, association order and the archived next IDs.

Fresh setup installs the tag tables and synchronizes them with the existing media writers. Migration 002 requires maintenance mode and a verified database backup. Legacy utf8mb3 data must first pass the staged Unicode conversion. The local verification covers PHP 8.4.28, 8.5.13 and 8.6.0. [Tag migration instructions](docs/UPDATING.md#central-image-tags) · [Verification](docs/PROJECT-STATUS.md)

### Show the parent album path on gallery cards

Media cards keep the album name and add its visible ancestors on a separate line. This distinguishes identical album names in results and saved media while keeping one link per album. Compact views shorten long paths visually. A directly accessible album below a restricted ancestor shows its own name. Apply the shared gallery context, image rendering patch, card templates, ranking renderer, gallery header and built stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Show the full album path in rankings

The album filter and results show the full path of a nested album, making names that recur in the gallery easier to distinguish. The form explains that an album ranking counts media directly in that album. Metric changes and detail returns keep the selected scope, including empty rankings. Update the gallery context, ranking controller and template, home and detail controllers, gallery header and built stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Show the full album scope in the gallery search

The search picker and result summary show the path of a nested album, so albums with the same name remain distinguishable. The form labels the unfiltered choice and explains that an album search includes its visible subalbums. The selected path is restored when revisiting results or changing pages. A directly granted album below a restricted parent is identified by its own name. Update the gallery context, search controller, helper and form together. [Verification](docs/PROJECT-STATUS.md)

### Remove an exact tag while refining the gallery search

An exact tag opened from a media detail appears as a checked option in the refinement form. Clear it and submit to keep the other chosen criteria, such as the album or search terms. The option remains available on an empty result. Long tag names wrap in the search summary and the form label shows a compact preview. Update the search helper and form together with the gallery header and built stylesheet. [Verification](docs/PROJECT-STATUS.md)

### Finish unavailable gallery details through the standard footer

An unavailable or newly hidden image completes the standard gallery response and session handling. The page continues to return a private 404 and offers the appropriate route back. Update the gallery context patch. [Verification](docs/PROJECT-STATUS.md)

### Show active filters in ACP moderation

The comment list and pending-upload queue show removable filters next to the result count or empty state. Removing one starts at page one with the remaining criteria, sort and page size. Submitting a queue filter or paging focuses the result heading. Comment search keeps advanced controls compact and opens them when correction requires them. Apply the shared ACP shell and styles together with the affected lists and queue patches. The database schema is unchanged. [Verification](docs/PROJECT-STATUS.md)

### Remove individual media filters from the ACP results

The image list shows applied filters beside its results, including when a search has no matches. Each filter can be removed with a direct link while keeping the other criteria, sort and page size. Removing the category also clears its subcategory option. The wider result set starts on page one. If a search needs correction, advanced fields open automatically when they are marked invalid or contain submitted values. Update the image-list view and stylesheet together. No database changes are required. [Validation](docs/PROJECT-STATUS.md)

### Keep the original selection after a failed download

A download error offers a focused return to the media title if the entry is still visible. If the entry is unavailable, the notice links to the validated source selection, such as the original album page or the search that supplied the result if it is still active. A Lightbox ZIP error links to the saved page controls or the empty collection. The media detail and download notices share the return logic. Apply the gallery context and download notice patches together. No database changes are required. [Validation](docs/PROJECT-STATUS.md)

### Return to the original selection when a media detail is unavailable

A detail link for a missing, unpublished or inaccessible media entry now returns a generic 404 page in the modern gallery. Its return link keeps the accessible album, search, ranking, home shelf, featured item or Lightbox origin when that context is available. An expired search leads back to the search form. A direct detail link offers a return to the gallery. The existing detail heading is the focus target when following a neighbour link. Neighbours whose title is `0` remain reachable. Update the detail controller, gallery helper and both detail templates together. No database changes are required. [Validation](docs/PROJECT-STATUS.md)

### Keep gallery pagination at the results

Previous, next and numbered links now focus the result controls in albums, search and the Lightbox. The focus group includes the current page and result range. Search keeps its existing query and tells the user when the results have expired. The Lightbox keeps a focus target if the collection becomes empty. Update the shared pager, the three public controllers and templates, and the gallery stylesheet and header together. No database changes are required. [Validation](docs/PROJECT-STATUS.md)

### Confirm Lightbox changes on the album page

The album places the one-time add or remove message above its images and keeps the selected page and page size. When the image is still on that page, the message includes its title and a link that focuses its card. If the image is unavailable, the message reports the result without naming it. Long titles wrap within the notice. Update the album controller, its template, the gallery helpers, stylesheet and gallery header together. No database changes are required. [Validation](docs/PROJECT-STATUS.md)

### Keep the compact gallery list in a single column on phones

The grid sizing for short albums now applies to the grid view. In the compact list, each album item gets a full row, and on narrow screens its title uses the space above the Lightbox action. In album lists, the author and comment count can wrap when space is tight. The existing thumbnail link shows a visible focus outline. Update the gallery stylesheet and header together. This update requires no database changes. [Validation](docs/PROJECT-STATUS.md)

### Move a category from filtered results

The row’s Move category action stays available after filtering. Its dialog uses the complete destination level to calculate the position, including siblings hidden by the filter. Cancelling keeps the current filter and returns focus to the row menu. The explicit destination picker is used while the tree is filtered. Update the category view, controller asset references, script and stylesheet together. This update requires no database changes. [Validation](docs/PROJECT-STATUS.md)

### Preview the exact category position before moving

The move dialog now shows the position within the destination level and names the adjacent categories. When the position is unchanged, it explains why Save is disabled. After a successful move or reorder, the existing confirmation shows the category’s current position. Update the category view, controller asset references, script and stylesheet together. This update requires no database changes. [Validation](docs/PROJECT-STATUS.md)

### Align media cards in the ACP grid

Neighbouring media cards now align the preview, title, status, metadata and file disclosure across each grid row. Long titles, category paths and file names break within the cards in both views. The compact list gives its title the full row on very narrow screens. The full values remain available alongside the existing edit and file actions. Update the media list view and its stylesheet together. This update requires no database changes. [Validation](docs/PROJECT-STATUS.md)

### Restore gallery media focus after sign-in

The header link and the inline sign-in form now use the same return destination. Signing in focuses the image card or its existing fallback in an album, search results, a ranking or the Lightbox. On the home page it restores the chosen Spotlight slide and focuses its section. The gallery checks visibility and the active search again on arrival. Update the shared gallery context and account helper together. This update requires no database changes. [Validation](docs/PROJECT-STATUS.md)

### Keep the subalbum focus after gallery sign-in

Signing in from an album return now opens the same subalbum card if the account can see it. The form keeps the destination when credentials need correcting, and the gallery rechecks access after sign-in. Update the shared gallery account helper. This update requires no database changes.

### Verify the ranking origin throughout the eCard flow

The integration test now checks the metric, category and original image from the ranking through the eCard form and back to the image. Corrections, preview, delivery retry and confirmation are exercised with that origin. The test verifies the route already produced by the gallery. No production files or data need updating for this test correction. [Validation](docs/PROJECT-STATUS.md)

### Return to the branch you came from

An album breadcrumb now opens the matching subalbum card in the chosen ancestor, including several levels up. Keyboard focus lands on the card. If the branch has moved or is unavailable, the parent shows a generic message at the return point. This keeps the surrounding album available for browsing. Update the category route, shared category renderer, gallery context, category template, gallery header and stylesheet together. This update requires no database changes. [Validation](docs/PROJECT-STATUS.md)

### Keep the category tree open where you were working

Expand all and Collapse all now update the ACP category tree in place. The tab remembers which branches you open, including after a visit to the editor. Returning to a particular category also opens its ancestors. Filtering can temporarily reveal additional branches and clearing it restores the prior outline. The existing links still work without scripts. Update the category view, controller asset reference and script together. This update requires no database changes. [Validation](docs/PROJECT-STATUS.md)

### Group the direct and ZIP downloads on media pages

The direct download remains the primary button. When a ZIP download is also available, its link sits in a small disclosure beside the button. The disclosure works without scripts. With scripts it also closes on Escape or when focus moves away. The Lightbox action remains visible and uses a secondary treatment while the direct download is available. Update the detail and header templates, gallery labels, stylesheet and script together. This update requires no database changes. [Validation](docs/PROJECT-STATUS.md)

### Focus the search response and the advanced search field

Submitting quick or advanced gallery search places keyboard focus at the result heading. When the result is empty, the focus target also describes the outcome and the next step. The advanced-search link in quick search opens at the search field. Both paths work without scripts. Update the gallery header, search templates and stylesheet together. This update requires no database changes. [Validation](docs/PROJECT-STATUS.md)

### Start at the media title after following a neighbour

Previous and next links in the modern gallery focus the new media title on arrival. The original catalogue or Spotlight return remains available. Narrow layouts align both previews and labels, while the directional arrows follow the reading direction. Update the detail template, gallery stylesheet and header together. This update requires no database changes. [Validation](docs/PROJECT-STATUS.md)

### Align the Spotlight controls with keyboard and touch navigation

On narrow screens the playback button and slide choices sit together, with the position and previous and next actions below. The keyboard reaches playback, the selected choice, the arrows and then the active slide. The six choices fit the tested 320-pixel layout with doubled text size. Right-to-left layouts mirror the arrows and progress direction and use the matching swipe direction. Update the gallery stylesheet, script and header together. This update requires no database changes. [Validation](docs/PROJECT-STATUS.md)

### Keep each ACP settings confirmation with its save

Each save returns to the affected settings section and focuses its own confirmation. Ordinary visits in other tabs leave the confirmation available. The message distinguishes a change from a submission with no changes. Reopening its address shows an explanation and the current saved values. Update both settings modules and the settings stylesheet together. This update requires no database changes. [Validation](docs/PROJECT-STATUS.md)

### Preview gallery page sizes in the ACP

The Images settings show how many items the modern gallery displays on a first visit and which page sizes visitors can choose. The preview updates while editing and explains when the selector is hidden. Saved values are visible without scripts. Larger sets show the beginning and the maximum. Update the settings view, its assets and both gallery helpers together. This update requires no database changes. [Validation](docs/PROJECT-STATUS.md)

### Return to the original finding in the ACP file check

Editing or reviewing the removal of one image leads back to the same report page and finding. A multi-image selection returns to the report heading. The file-check link focuses a short explanation if the record was removed or the report has been replaced. An older link without a report identifier offers the current check explicitly. New batches and report pagination focus the results heading. Update the file-check controller and view, image navigation, edit and removal controllers and views, and the ACP stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Keep each gallery-cache confirmation with its operation

Each cache clear opens a focused confirmation with its own removed and failed file counts. The current inventory remains visible below, including when a later operation has changed it. Ordinary page visits, other operations and HEAD requests leave the confirmation available. Reopening its address shows an explanation and the current inventory. Update the cache tool and ACP stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Return to the current gallery view after signing in

The gallery menu passes the current album, media, ranking, search or Lightbox view to sign-in. A rejected sign-in keeps the destination and user name for the next attempt. An active search uses its existing session reference, with an explanation if those results have since expired. The return preserves the display context and forwards only navigation parameters of local gallery views. Update the gallery login controller, account helper, gallery context and header together. [Validation](docs/PROJECT-STATUS.md)

### Correct comment fields directly on the media page

The comment form groups rejected fields above the draft and links each message to its input. The fields also show their own associated messages. A verification-code error keeps the standard challenge instructions. Text already entered stays in the form, including literal braces. A failed save still shows its general message at the form. Update the detail controller, comment template, gallery context, upload helper, header and stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Keep RSS feeds scoped to the requested content

An invalid or unavailable album or image ID produces a valid empty RSS feed. An album subscription cannot silently switch to the full gallery, and malformed image IDs cannot select another discussion. The full gallery feed remains available without an album ID or with the explicit value `0`. The update applies to the RSS controller and needs no database change. [Validation](docs/PROJECT-STATUS.md)

### Return to the original Lightbox card

Details opened from the Lightbox remember the original saved card and page size through neighbouring media and detail actions. The return focuses that card when it still appears on the current page. When the collection has changed, it focuses an explanation and keeps the remaining items available. Removing a saved item from its detail or deleting one’s own media keeps this return. Update the detail and Lightbox routes, gallery context, contributor and Lightbox helpers, Lightbox template, header and stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Return to the original album card

The album return preserves the starting album, page, page size and card through detail navigation. If an item moves to another album, the return still leads to the original album when it remains visible. The current page focuses the item or explains why it is absent. Contributor receipts use the same return after a deletion. Update the album route, gallery context, contributor helper, album template, ranking renderer, header and stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Return to the original ranking card

A detail opened from Top images remembers the original card along with the metric and album. The native return focuses the card even after browsing neighbouring images. When it drops out of the visible ranking, the current results explain the change without naming the missing item. Contributor receipts use the same return when the ranking is still browseable. Update the gallery context, contributor helper, ranking renderer and templates, header and stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Correct rejected edits to pending images in place

An unsuccessful save focuses a summary with links to the relevant editor inputs. Field messages retain the existing date and file guidance. The text draft and valid choices remain in the editor. A saved assignment to a missing account is shown explicitly. A new assignment requires an existing account or the Guest option. Rejected local replacements are identified beside the file control, with a reminder to choose files again. Structural request failures keep their existing response. Update the review service, queue editor and versioned stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Return to the pending image after editing

The pending editor opens the original queue at the affected entry, with its filter, sort and page preserved. A header-only request leaves the confirmation available for the next page visit. A save receipt links to the entry when it still appears on that page. If the entry moved or was removed, the editor link focuses a notice above the queue. Update the queue, editor, review labels and stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Go directly to the upload fields that need correction

Rejected gallery uploads open a focusable error summary. Its links lead to the affected entries, including the media and thumbnail URLs, title and files. An unconfirmed write shows a focused status without a retry form. Inline errors are associated with their inputs. Existing draft text and album selection remain in the form. Update the upload route, helper, form template, header and gallery stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Keep the upload confirmation with its album and current gallery link

The upload redirects to the confirmation heading. It names the destination album when its path is visible to the contributor. A directly published upload has a gallery link only while its record is active and visible to that contributor. HEAD can check that the private receipt exists without consuming it. The first GET from the submitting account’s session still opens it once. Confirmation links already issued in the previous format lead back to the upload form after this update. Update the upload route, helper, receipt, header and gallery stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Make adjacent media easier to find on detail pages

A single previous or next link fills the available row. When both links are shown, they have equally sized previews and a divider. If a local thumbnail is unavailable, the gallery uses the icon for the media type. Direction labels work for photos, audio, video and files. Update the detail route, shared gallery context, detail and header templates and stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Keep comment drafts open while checking the gallery

The ACP comment editor and the deletion review open the exact gallery comment in a separately labelled browser tab. This keeps edits and the selected items available for review. The results list opens the gallery link in the current tab. The same visibility check applies in all three views. Update the ACP comment view. [Validation](docs/PROJECT-STATUS.md)

### Make embedded image details easier to scan

Media details name camera data (EXIF) and editorial image data (IPTC) in the selected language. Each available group opens independently. Each field has a label and value. On narrow detail columns the pair stacks, while wider columns align values side by side. Images without embedded fields show neither panel. Update the detail and row templates, detail labels, header and gallery stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Keep status badges and titles legible in gallery previews

New and rating badges share a layer that wraps inside the preview and leaves the image link clickable. The compact list keeps both badges in separate corners and lets the media type wrap below a long title. At narrow card widths, large previews stack the image and details. Update the thumbnail and header templates and gallery stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Keep category confirmations with their own changes

Category creation, editing, reordering, moving and removal each redirect to their own confirmation. Other tabs and HEAD requests leave the confirmation available for its intended GET. The notice shows the category's current path and effective category-view rule, with links to the tree and gallery when the record still exists. Replayed confirmations show a neutral notice. Apply the category controller, view, stylesheet and script together. [Validation](docs/PROJECT-STATUS.md)

### Reach subalbums and media from the album heading

Albums containing both subalbums and media show a short navigation with the count for each section. The counts reflect visible direct subalbums and the album's own media. Albums containing only subalbums point visitors to those albums. The overflow link and the media breadcrumb place focus at the corresponding section. Update the category route, shared gallery modules, album and header templates, and stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Return to the media card that opened the details

The return link and breadcrumb restore the original search page, size and card, even after browsing to a neighboring result. If the card is no longer on the page, the results heading receives focus and describes what changed. The target uses only results visible to the visitor, including when a contributor opens the editing receipt after the media becomes unavailable. Update the search and detail patches, shared gallery and contributor modules, gallery templates and stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Reach comment results and corrections in the ACP

Comment searches, pagination, clearing filters and cancelling an editor or deletion confirmation move focus to the result count or empty state. A rejected search or edit links each error to its field. The bulk selection opens at the confirmation or the relevant error, and successful writes keep their individual receipt. A HEAD request leaves the receipt available for the next GET. Update the comment controller, view and stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Return to the edited account in the ACP directory

Search and page changes focus the directory results. Saving or correcting an account focuses the editor feedback. The return link preserves the original filter and page and focuses the same account there. If the account has moved out of the results page or was deleted, the directory focuses the corresponding notice. Apply the user and account controllers, account and directory views, and administration stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Keep the Lightbox in context after removing saved media

Removing the last item on a page leads directly to the last available page with the chosen page size. Removing or clearing saved media focuses a one-time notice beside the updated collection or its empty state. A failed action shows an error there and keeps the saved selection. Apply the Lightbox route, shared Lightbox PHP, template, gallery header and stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Keep eCard corrections at the affected fields

The eCard form links from a focused error summary to each affected field and keeps the entered draft. A contrast error identifies the background and text colors. A rejected CAPTCHA leads to the same preview with a link to the code field. The preview, returned form and delivery receipt receive focus after their respective actions. A busy write keeps the preview available with a clear retry message. Apply the eCard route, validation, templates, gallery header and stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Use the gallery time zone for published image dates

The published image editor and date filters use the gallery time zone and its configured display offset. Saving unchanged metadata preserves either occurrence of a repeated local time. A time skipped during the clock change is rejected at the field and the draft stays visible. Update the published-image editor, filters and shared review code together. Editors opened before the update or a time zone change ask for a fresh form. [Verification](docs/PROJECT-STATUS.md)

### Return to the featured image on the home page

The detail view links back to the exact image opened from the showcase. Moving to a neighboring image in the album keeps the original return destination. The home page restores the selection without JavaScript and starts with rotation paused. If the image is unavailable, the page explains this and shows the gallery the visitor can currently see. An editing receipt uses the same return when the image is no longer visible. Apply the home route, shared 4images functions, gallery and contributor PHP, header, home template and script patches together. [Verification](docs/PROJECT-STATUS.md)

### Show the scope of ACP image deletion and focus the result

Deletion review shows totals for selected images, comments and e-cards before the individual entries. Canceling a review of one selected image returns to its row. With several images selected, it returns to the filtered list. Successful deletion focuses its confirmation and provides a link to the original list or batch. Update the deletion controller, deletion view, media list view and shared administration stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Link image editor errors to the affected fields

A rejected save now focuses the error summary. Each known field has a labelled link to its control, including fields in the expanded statistics section. The draft stays in the editor. Correcting the fields and saving leads to the existing save confirmation. Update the image editor, view and stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Focus the image save confirmation and offer a direct return

After a verified save, the editor focuses its confirmation. A link returns to the original results page and row, or to the same image batch. Each save has its own single-use confirmation, so both confirmations remain available when the same image is saved in different tabs. If the original list is no longer available, the link opens the image list. Update the image editor, view and stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Focus the ACP media list after filtering or changing pages

The result count now sits directly above the media list. Search, reset and pagination focus it after the request. Empty searches focus the empty message and invalid filters focus the validation summary with the affected controls still available. The edit return continues to focus the original row where available. Update the media list view and its stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Show the full path in the album chooser

The native **Select category** field shows every available album with its ancestor path. This distinguishes identically named albums on the home page and in the album tools. The current album stays selected on its own page. Opening requires a selected album and keeps the selected language. The chooser is hidden when there are no available albums. Apply the shared gallery context and chooser template together. [Validation](docs/PROJECT-STATUS.md)

### Move through album matches with the keyboard

In the catalogue menu and quick search, Down moves from the search field to the first album match. Up and Down move between results, and Up from the first returns to the field. Each match retains its parent path, so albums with the same name can be told apart. Enter on a result opens that album. Enter in the quick-search field still runs a full search. Update the shared gallery script. [Validation](docs/PROJECT-STATUS.md)

### Return to the media title from its discussion

The discussion header offers **Back to media**. The link focuses the current media title and keeps the originating gallery list and selected language in the address. It appears for empty and populated discussions that the visitor can read. The page works with keyboard navigation and without JavaScript. Apply the detail template, gallery context and compiled stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Make the rating action visible on media details

The media title area shows the available average and vote count. A separate **Your rating** link appears when voting or feedback is available. The link opens the form or the vote receipt before the file facts and metadata. It works with the keyboard and without JavaScript. Apply the detail template and compiled gallery stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Navigate settings search results with the keyboard

Use Down from the search field to reach the first match, then Up and Down to move through visible results. Up from the first match returns to the field. Enter opens the focused setting, including in another section. Escape clears the search and returns focus to the field. This matches the main ACP page search. Update the original 4cms settings script via its versioned integration manifest. [Validation](docs/PROJECT-STATUS.md)

### Keep the current ACP page visible in short desktop windows

When an ACP page opens, the desktop sidebar scrolls internally if needed to reveal the active link. The work area and keyboard focus stay in place. The compact navigation retains its position when reopened. Switching between desktop and compact navigation also preserves the work area’s scroll position. Update the shared ACP script and stylesheet. [Validation](docs/PROJECT-STATUS.md)

### Focus the updated ranking after a metric or category change

The ranking shows its selected metric, scope and number of displayed entries above the results. Choosing a metric, applying a category or returning to all categories focuses that heading, including when there are no results. The transition works without JavaScript and keeps the selected language. Update the ranking renderer, template and compiled gallery stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Highlight the rank and selected metric on ranking cards

Each ranking card gives the rank a consistent badge and the selected measure its own row. Screen readers hear the localized rank with the detail link. Grid cards align the metadata below the metrics, and media type badges sit on the preview to leave room for the title. Update the ranking template, ranking renderer and compiled gallery stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Show home-card Lightbox feedback beside the originating shelf

Saving or removing a media item on **Top images** or **New images** returns to a status message beside that shelf and focuses it. Confirmation remains associated with the submitted action and appears once, including when multiple actions are pending. The add confirmation can open the Lightbox directly. Update the home and media-rendering patches, the home template and the Lightbox handler together. [Validation](docs/PROJECT-STATUS.md)

### Return to the home shelf after opening a media card

A direct link from **New images** or **Top images** keeps that shelf's sequence on the detail page. The return link leads to the shelf heading on the home page. Lightbox actions keep the same context. If a media edit makes the item unavailable, the receipt leads back to the shelf. Update the home and detail patches, home template and shared gallery handlers together. [Validation](docs/PROJECT-STATUS.md)

### Keep the newest images in the same order while browsing

The home preview and the complete **New images** list sort by newest first. Images with the same date appear in descending ID order. Previous and next on the media detail follow that sequence and the return link keeps the original catalogue page. Searches that combine recency with other filters still use the ACP gallery sort. Update the home, search and detail patches with the shared gallery context. [Validation](docs/PROJECT-STATUS.md)

### Match the home preview with the complete list of new images

The **New images** section on the home page and its complete list now use the same period configured in the ACP. Once an image is older than that period, it leaves the section. Older media remain available through the spotlight, rankings and albums. An empty section explains that no new images are available. Update the home and public search patches with the shared gallery context. [Validation](docs/PROJECT-STATUS.md)

### Show the media description in the home spotlight

A short excerpt gives visitors context before they open the featured image, video or file. Each slide uses its own description. The initial preview also works with JavaScript disabled. The local demo includes descriptions for six geometric illustrations. Apply the integration patch, shared spotlight template and rebuilt stylesheet together. [Validation](docs/PROJECT-STATUS.md)

### Keep search page size with the current results

After changing the page size, the gallery opens the same search at its updated address and focuses the result controls. Reloading and returning from a media detail keep the result reference, page size and page. Two tabs with the same search can use different sizes. Forms from a replaced search continue to show the existing expiry notice. Update the search patch, template and compiled gallery stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Keep the new album page size in the address

After changing the number of items per page in an album, the gallery opens the updated address and focuses the media controls. If the previous page no longer exists, it opens the last available page. Media opened from the resized album retain the same page and size in their return link. Update the album patch, template and compiled gallery stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Keep the chosen page size when browsing saved media

After a Lightbox page-size change, the gallery opens the updated address and focuses the page controls. Reloading keeps the selected size. Removing a card uses the same page size, and when fewer pages remain the list opens its last available page. Update the Lightbox patch, template and compiled gallery stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Follow the selected ranking between media details

Opening a result from Top images now makes the Previous and Next links follow the selected live ranking. They use the same metric, album scope, visibility checks and ten-result window as its cards. A global ranking can lead to the next eligible item in another album. If a detail has moved out of the ranking, the list return remains available. Update the detail patch, gallery context and ranking renderer together. [Verification](docs/PROJECT-STATUS.md)

### Show field-specific feedback in gallery editors

The gallery image and comment editors identify the inputs to correct after an unsuccessful save. They distinguish missing values, invalid choices and excessive lengths, retain the draft and associate each message with its field. The keywords editor preserves both its existing help and the new validation message. The feedback also works without JavaScript. Apply the updated gallery templates, validation, shared field renderer and rebuilt stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Keep comment moderation confirmations with their own actions

Saving or deleting a comment returns to the originating list and focuses its confirmation, including without JavaScript. Each submission has its own one-time confirmation. Two actions from the same list can therefore report their own outcomes, and opening that list from the menu leaves those confirmations available. Update the comment controller, view and ACP stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Open the moderation result after submitting

Saving a pending image or submitting review decisions returns to a named, keyboard-focusable result in the original queue, including with JavaScript disabled. The result remains specific to that submission and puts any available gallery link next to its image. Update the queue, review labels and ACP stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Explain resize preview counts and open the result

The resizing preview distinguishes files that can be resized, files that need a recovery copy, and skipped files. Its counters describe the displayed files and the preview explains its separate limits for eligible and other entries. After submission, the browser focuses the preview, receipt or resizer message, including without JavaScript. Apply the updated resizer patches and ACP stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Correct resize settings without losing valid inputs

The Auto-Image-Resizer marks invalid preview fields and preserves valid settings. Fixed-width resizing only needs a width, and fixed-height resizing only needs a height. Proportional fitting needs both. The preview explains which dimensions each mode uses. Apply both resizer patches together. [Verification](docs/PROJECT-STATUS.md)

### Check recovery availability in the resize preview

The Auto-Image-Resizer still shows the original and proposed dimensions when the private recovery directory is unavailable. It marks files that need a recovery copy and offers the resize action when that prerequisite is in place. If the directory becomes unavailable after the preview, the selected files stay checked and the existing confirmation remains available for retry. The write still checks recovery before attempting replacement. Apply both resizer patches together. [Verification](docs/PROJECT-STATUS.md)

### Explain thumbnail preview counts and open the response

The Auto-Thumbnailer labels the limit as the maximum number of new thumbnails. The preview shows the number of displayed images in each state and explains its separate limits for eligible and other images. After a scan or thumbnail generation the browser focuses the preview, receipt or Auto-Thumbnailer message, including without JavaScript. Apply the updated Auto-Thumbnailer patches and ACP stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Keep the thumbnail selection while correcting settings

The Auto-Thumbnailer keeps selected images and valid options when a size, quality or resize mode needs correction. It marks the affected control and provides a specific correction. A write starts after the selection and all three settings pass validation. Apply the updated Auto-Thumbnailer controller and view together. [Verification](docs/PROJECT-STATUS.md)

### Open the server import response after submission

Submitting a scan or a registration opens and focuses the resulting preview, receipt or message. This also applies to an empty scan and a correction for an invalid image title. The response works without JavaScript and clears the sticky navigation in the ACP. Apply the updated import patches and ACP stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Keep the category when opening advanced import tools

The link from the file preview carries the selected category and the choice to include subcategories into the advanced form. Opening that form displays the selection before the administrator starts a scan. Apply the updated import controller and view together. [Verification](docs/PROJECT-STATUS.md)

### Explain the server import preview limit

A limited preview states that the counters describe the visible files. The existing limit is 50 importable files and 50 other files per preview. The same explanation appears when the form returns after a validation error or a busy writer. Apply the updated import controller and view together. [Verification](docs/PROJECT-STATUS.md)

### Retain server import selections after a title error

The ACP server import keeps the checked files and entered titles when a selected title needs correction. It marks the affected field and associates the correction with that field for assistive technology. Correct the title and submit the same preview. A request with any invalid selection or title is rejected before registration. Apply the updated import controller and view together. [Verification](docs/PROJECT-STATUS.md)

### Resume pending images after a partial batch save

The receipt opens at the first pending image and keeps the original image numbers. Saved items appear below the pending form with their titles and the action for each record. While work remains, Edit opens a separate tab and the editor links back to the same batch. The receipt keeps the latest fields received by the server, including after validation or a busy writer. An oversized request links back to the prior receipt because PHP has discarded its body. The receipt and its active form stay tied to the administrator’s session, and the server rejects submissions with superseded tickets. Apply the updated ACP patches together. [Verification](docs/PROJECT-STATUS.md)

### Identify the matching batch image in the edit link

The screen-reader name of each Edit link now uses the same image number as the receipt row. The link still opens the saved record by its internal ID. Apply the updated ACP receipt view. [Verification](docs/PROJECT-STATUS.md)

### Preserve image numbers when retrying a batch

When part of an ACP batch saves, the remaining images keep their original numbers through validation and subsequent save confirmations. This matches the images on screen to the batch the administrator opened. Apply the two updated PHP patches together. Batches opened with earlier code can still be submitted. [Verification](docs/PROJECT-STATUS.md)

### Keep tags compact on gallery details

The detail page groups tags after the core media facts. It shows up to three short, distinct tags as links. A counted disclosure opens the remaining tags, including with JavaScript disabled. Long tags stay in the disclosure and wrap within the page, and the block is omitted on media without tags. The links keep the same exact tag filter. Update the detail template, tag renderer and built gallery stylesheet together. [Verification](docs/PROJECT-STATUS.md)

### Edit tags in one field

Existing tags and the typing area share one field in ACP and gallery media forms. Select a tag directly to edit it. Enter or a comma applies text, and spaces remain valid inside tags. An existing tag can be removed with the keyboard or by clearing its text and confirming. Switching away from an unconfirmed empty edit preserves the tag. Escape cancels the active edit. Comma-separated entry still works without JavaScript. Update both versioned editor assets and their ACP and gallery references together. [Verification](docs/PROJECT-STATUS.md)

### Find tagged and untagged images in the ACP

Edit images now has a Tags filter alongside the name and category filters. It can show all images, tagged images or untagged images. List and grid cards show each image's distinct tag count, including an explicit empty state. Tags containing multiple words count once, and empty values between separators do not count. The filter stays active through paging and on returning from the editor. Update the image list, view and stylesheet together. No database migration is required. [Verification](docs/PROJECT-STATUS.md)

### Find media with the exact selected tag

The modern gallery links tags on media details to a result list for the full assigned tag. Short tags, phrases and punctuation retain their meaning. Pagination, refinement and the return from an item keep the selected tag. Existing album and image visibility still govern results. Standard text search retains its current behaviour. Update the detail and search route patches together with the search helper and form. No database migration is required. [Verification](docs/PROJECT-STATUS.md)

### Use Tags consistently for media

The gallery and ACP now call assigned media keywords “Tags” across uploads, editing, moderation, filters, search scope and index maintenance. Spanish uses “Etiquetas”. General search asks for search terms. The import action identifies IPTC keywords as the source for tags. Existing tags and links keep their format. Update the versioned language and UI files together. No database migration is required. [Verification](docs/PROJECT-STATUS.md)

### Keep category drafts available when the saved state changes

The editor shows saved and proposed visibility together when they differ. If the record or a relevant category visibility level changed while the editor was open, the save is rejected and the draft stays visible. The current record can be opened in a new tab to reconcile the changes. The warning identifies a proposed parent or position that can no longer be selected. Saving an unrelated edit preserves gallery views recorded since the editor opened. Update the category view, controller and versioned assets together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Preview category visibility before moving to a new parent

The move dialog shows the current visibility level and the level at the selected destination. It explains that subcategories also recalculate inherited visibility. The server asks for a fresh preview if the moved category's rule or a source or destination ancestor rule changes between opening the dialog and saving. The dialog keeps its actions in view on narrow screens while the contents scroll. Update the category view, controller and versioned assets together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Keep the saved category in context across the ACP and gallery

Creation, editing and reordering now identify the saved category by its hierarchy path. The confirmation provides direct links to the tree and gallery and preserves the upload shortcut after creation. Its tree action reveals the row through active filters. The editor keeps a direct link to the saved gallery record in a new tab, so an open draft stays in place. Cancelling editing, subcategory creation or deletion review returns to the relevant row. Update the category controller, view and versioned assets together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Confirm a list page-size change on the home page

The home form identifies the preference as a size for full lists. It brings the visitor back to the control after submission and explains whether the change took effect. Home shelves keep their preview lengths, and subsequent lists use the saved session preference. The modern gallery validates the submitted number and checks the form token before changing the preference. Update the versioned gallery assets, context and templates together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Show the page size currently used by the gallery

The modern gallery selects the size actually used by the list, including when a link carries a size outside the configured increments. The ACP default stays available even when it exceeds those increments. The selector is omitted when visitors have no alternative. The Images settings now group the increment, default rows and visitor choices with explanations. Existing settings and links continue to work. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Keep the selected view on the last album page

A paginated album keeps its grid, compact list or large-preview view even when only one item is visible. In the grid that last card uses a normal column. An album with just one item still gives it a dedicated presentation. Album thumbnails use the shared New badge colours, which keep the label legible on dark backgrounds. Update the versioned gallery assets and header together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Find a destination when moving a category

The move dialog uses the same destination picker as the category editor. Search by name, path or ID, then review the selected parent and position before saving. The picker excludes the category being moved and its descendants. The destination selected by dragging remains available for review. The public gallery uses the saved hierarchy. Update the category view, controller and versioned assets together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Keep compact album rows aligned beside the Lightbox action

The compact album view keeps the title, author and comment count together beside the Lightbox button. Compact lists use a comment icon and number, with a text label for screen readers. Larger views retain the text label. Lightbox actions in media cards and details include the item title in their accessible name. Update the shared media renderer, card template, compiled gallery stylesheet and header together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Keep the current page in view in the compact ACP menu

The compact administration menu reveals the current page on its first opening. Closing and reopening it on the same page restores the last menu scroll position. Keyboard dismissal returns focus to the menu button and preserves the main page’s scroll position. Update the shared ACP script to apply the change. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Retry audio and video after a playback error

The modern gallery explains the failure beside the player and offers a keyboard-accessible retry. Activating it reloads the same media from the beginning and puts focus back on the player when the retry button had focus. If playback fails again, the action is available again. If the browser requires a separate Play action, the notice explains that. Update the versioned gallery script, stylesheet and header together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Keep media pages usable without a preview template

The modern gallery shows a file card when a detail has no usable preview. It shows a format label when available and distinguishes a missing original, a disabled preview format and a format without a renderer. The file card describes download availability using the same decision as the download action. Albums and other previews use their thumbnail or a local symbol when the renderer is missing. An installed custom renderer takes precedence, and JPEG uses the JPG renderer if it has no separate template. Update the shared renderer, gallery context and file templates together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Show approval blockers and skipped decisions in the upload queue

The queue explains missing albums and missing or unsupported staged originals and previews beside the affected entry. It disables approval for those entries and still offers editing, rejection and leaving them pending. The server checks availability again before storing changes. If an uncertain result stops a batch, the receipt lists each remaining decision by ID as skipped. Previously confirmed decisions retain their own result. Update the queue, review helper and queue styles together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Show where an image can be opened from the ACP

The image list links titles to the gallery when the saved record has a reachable detail page for the current administrator. Hidden images and records whose gallery page is unavailable remain editable. The editor displays the saved publication state and opens an available gallery page in a separate tab, so the draft stays open. Album access rules still govern gallery visits. Update the image list, shared image helper and editor view together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Return to the edited image in the ACP

The editor’s breadcrumb and Cancel return to the image on its originating results page, including after saving. An outline marks the result, and the next Tab reaches its selection control. When an edit changes the match, the original filters stay in place and the results explain why the image is absent from the returned page. Both list and grid use the same return target. Update the image list, editor view and list stylesheet together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Add and remove media keywords with clearer feedback

The shared keyword editor now has an explicit Add button alongside Enter and comma. Screen readers can receive confirmation when a keyword is added, already present or removed. The editor keeps multiword keywords together and waits until composed text is confirmed. Touch controls and button focus remain usable on narrow forms. The existing comma-separated storage and plain textarea fallback stay in use. Update both keyword assets and their ACP and gallery includes together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Keep Lightbox feedback with its originating page

Adding, removing and clearing saved media now return to a dedicated notice on the originating page. A different list or tab leaves that notice available. After a successful addition the notice links directly to the Lightbox when opened from elsewhere in the gallery. The existing list filters, page size and detail return stay intact. Update the Lightbox helper, the gallery header patch and template, and the compiled gallery styles together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Confirm media ratings beside the rating control

The modern media detail opens the rating section after submission and confirms the points saved. Rejected requests show a reason and keep the form available when the visitor can retry. A later visit explains that the media has already been rated in this browser session or in its recent-vote record. The detail link retains the album, search, ranking or Lightbox origin. The form check runs before storage, and the modern action binds the submitted item to its detail URL. Update the detail and header patches, gallery helper, templates and styles together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Return to the originating user search in the ACP

Account editing, memberships, personal permissions and removal review return to the search and page from which the user was selected. Switching groups or categories keeps that return path. The return path is available after saving and after validation errors or conflicts within a still-valid form. A deletion receipt retains the original path when reopened. If deletion removed the last result on a page, the directory opens the last available page. The existing search expiry still applies. Update the account, group, directory and removal modules together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Show the visible contents and children of an album

Category cards count media the current visitor can open, including permitted descendants. The New badge uses the same visibility rule. A public album remains reachable when access to its media is restricted, and the gallery home total excludes media hidden by category or media permissions. Direct child links form a list. A link states how many additional children are available and opens the complete section in the parent album. The category settings explain the preview limit and what zero does. Upgrade the owned templates, styles and PHP patches together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Reach the featured media directly from the slide selector

The featured gallery on the home page uses a single tab stop for its slide selector. Left, Right, Home and End select a slide. Tab then reaches the active preview link. Inactive slides remain unavailable to keyboard and assistive technology. A stable SVG represents play and pause, with the current action named in the interface language. The original preview and its link remain available without scripts. Update the home and header templates with the built gallery assets. No database update is required. [Verification](docs/PROJECT-STATUS.md)

### Recover from an empty gallery search

The search distinguishes missing criteria, an unavailable album and an unmatched query. When the query can be refined, the form opens with the active criteria so it can be corrected immediately. Profile searches distinguish an unavailable account from an account without visible media. A filtered profile search can reset its criteria within the same profile or start a separate gallery-wide search. The gallery hides result pagination controls and the unrelated random preview in these empty states. Update the search route, templates, renderer and gallery styles together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Use a consistent placeholder when a thumbnail is absent

Gallery cards, rankings and spotlights use local symbols for images, audio, video, archives and other files when no usable thumbnail is available. The file detail uses the same symbol style. Preview links retain the item name for assistive technology. The placeholder stays within the preview slot and works without scripts. Update the shared renderer, affected templates, header and compiled gallery assets together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Identify media types in gallery previews

Audio, video and known file formats now have compact labels on catalogue cards, in rankings and in the spotlight on home and album pages. The home spotlight links to the item's details with a media-specific action. The action is available on an individual spotlight and without scripts. The labels describe the stored type. Playback, downloads and visibility continue to follow the current media and category settings. Update the shared renderer, home entry, templates, script and compiled style together. The gallery header uses the new asset checksums to select the matching script and stylesheet. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Browse media by an exact profile

The media link on a public profile uses its account ID. The resulting catalogue names the author and links back to the profile. Keyword, album and new-media filters retain the author scope, as does the return from a media detail. ID-based links keep working after an author rename. Unavailable profiles yield an empty result, and the scoped catalogue leaves out the gallery-wide random preview. The general username search keeps its wildcard behavior. The result count uses the same category membership as the grid. Apply the profile and search routes, shared filter and gallery templates together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Show media request feedback beside the confirmation

Import, thumbnail and resize forms announce submission and prevent repeat submissions from the waiting page. The old progress URL explains where to find the result and links to the media library. Each tool returns its own result, and the forms submit without JavaScript. Apply the route, three forms and shared ACP files together. No schema update is required. [Verification](docs/PROJECT-STATUS.md)

### Create and review database backups in the ACP

Select gallery tables and optional Gzip compression. The inventory shows each archive with its date, size, download and SQL preview. Restore and deletion use separate confirmations bound to the exact file revision. Database rows are read under locks across the selected tables. Restore checks the completed archive, stages its rows in the installed schema and saves the previous tables in a separate recovery archive. Configure private storage outside the web root during an upgrade. Existing SQL archives can be moved there for preview and download. The ACP restores 4cms exports with a completion checksum. When gallery caching is enabled, the restore receipt links to the existing cache maintenance page. Media and configuration require separate backups. An existing database needs no schema update. [Verification and deployment](docs/PROJECT-STATUS.md)

### Recover from failed gallery downloads

The modern gallery explains denied, unavailable or failed downloads and links back to a visible media page or the relevant Lightbox page. Local downloads by non-administrators count when ready for delivery. HEAD requests leave the local counter unchanged. Lightbox ZIPs use the same permission scope as the collection, keep Unicode filenames and distinguish duplicate names. A file that exceeds the ZIP preparation budget can still be downloaded individually when access allows it. Update the download entry, archive writer, notices and Lightbox together. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Review administration email before sending

Compose a message and select active accounts that allow administrator email. The recipient selection starts empty. Filtering keeps selected accounts and draft text. The review shows the exact message and recipient accounts, and checks their current email preference and address again before sending. The gallery mailbox is the visible recipient. Other selected addresses are in BCC. The receipt reports transport acceptance or an unconfirmed outcome. Malformed form tokens are rejected by the shared validation. Update the mail entry, controller, view and CSRF helper together. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Sign out from gallery navigation

Signed-in visitors can open the sign-out confirmation from the gallery menu. Cancellation keeps their session active. Gallery and ACP sign-out accept a protected POST and return to the corresponding home or sign-in page. Old ACP sign-out links open the confirmation. The online list removes the signed-out browser's session and retains the other sessions of that account. Update the session code, gallery route and templates, and ACP sign-in files together. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Reliable image and comment feeds

The RSS links on the gallery home, album and detail pages carry the selected language. The feeds use UTF-8 XML, keep existing item identifiers and point comments back to the exact entry and album. Feed readers receive preview metadata for verified local thumbnails. Remote, missing or unverifiable previews omit the attachment. When an author's email is hidden, the feed carries their display name separately. Descriptions are plain summaries, and an unavailable discussion yields a valid empty feed. Update the RSS route, renderer, gallery context and gallery templates together. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Check gallery files in the ACP

The file check reports the state of originals and thumbnails separately. Choose a category, include its subcategories, and control the starting image ID and batch size. Public link checks and automatic continuation are optional. The report links to the image editor and the public detail page. Confirmed missing local files can be reviewed using the existing image removal workflow. A repair or a changed reference invalidates that selection. The scan does not write image records or remove files. Update the plugin entry, its shared checks, the report and the image removal handler together. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Review individual keyword conversions in the ACP

The legacy keyword tool now previews stored and converted values side by side. It lists possible whitespace-separated entries and requires selecting and confirming individual images. Fields containing commas stay outside the review, and unselected phrases keep their wording. Confirmed edits update stored keywords and search matches together. A stale selection must be reviewed again. Update the plugin entry, its form and the shared index module together. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Search index maintenance in the ACP

The search index overview shows the stored term and image-match counts and links to the public search. The update form supports a category, its subcategories, a starting image ID and a bounded batch size. Each batch resumes after the last processed image, including when IDs have gaps. Automatic continuation is optional and can be paused. Clearing requires a separate confirmation and invalidates outstanding continuations across sessions. Update the index plugin entry, its handler, view and script together. The existing settings table stores an internal index generation marker. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Cache maintenance in the ACP

The cache page shows the current caching setting and the number of recognized gallery cache files. Clear is a protected action on this page. The receipt reports how many files were removed and how many could not be removed. The action covers standard 4images page and category-data cache entries. Unmanaged files, hidden entries, directories and symbolic links are preserved. Update the cache entry and its ACP module together. Use a separate cache directory for each installation. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Show the PHP file limit next to the affected upload field

When PHP rejects a single file, the gallery upload and the ACP batch and editor name the exact server limit beside the image or preview input. The batch opens the first entry with errors. Typed details stay in the form. Rejected replacements leave saved files intact. Explicit preview removal still follows the existing edit workflow. Update the upload handlers, gallery template and built stylesheet together. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Retry after exceeding the server upload limit

The ACP batch and image editor show a 413 page if PHP discards an oversized request. The batch link restores its size and starting category. The edit link restores the original image and list context when available. The modern gallery explains why contributors must choose files and enter image details again. The recovery pages use ordinary GET links, so authorization still applies to the destination. Update the image route, upload views and recovery module together. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Submission feedback for image uploads

The ACP image batch and the modern gallery upload show an inline status after browser validation. The status announces that the form is being sent and that the result will follow. The form keeps its ordinary submission, validation and receipt, including when JavaScript is disabled. Returning through browser history clears the live status. Update the upload forms and shared script together. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### PHP runtime overview in the ACP

The PHP entry opens a responsive overview of the active PHP version, server interface, memory and upload settings, and relevant extensions. The full native PHP report remains available through an explicit administrator action and opens in a new tab. Looking up the overview or following a link does not open the raw diagnostics. Update the PHP entry patch and runtime module together. No schema or PHP configuration changes are required. [Verification](docs/PROJECT-STATUS.md)

### Preview files and play MP3 in the modern gallery

PDF, PPT, ZIP, MIDI, RealMedia and Flash now have a file card in the modern gallery. It shows the format, the available local thumbnail and whether downloading is permitted. The gallery explains when it cannot load a preview. It hides download actions when the local original is missing and no alternative is configured. An existing file remains downloadable under the current permissions if the preview format is disabled. MP3 uses the same native audio player as WAV. The existing download permission, route and upload format list still apply. The verified stock media templates are updated as a group. Custom files require review before installation will replace them. The classic template families retain their existing renderers. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Return to the discussion after moderating a comment

On an image you own, cancelling or saving an edit returns to the comment with the original album, search, ranking or Lightbox context. The confirmation after removal opens the discussion. If the edited comment has since disappeared, the confirmation opens the discussion. If comments have become unavailable, it opens the visible image or returns to an accessible gallery view. Update the detail patch and contributor modules together. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Keep the original gallery view when editing or removing your own image

Cancel, validation errors and the save confirmation keep the originating album page and page size, search, ranking filter or Lightbox page. After removal, the confirmation links to the list the member came from. The list applies its existing page limits. If the originating search has expired, removal returns to the album. An image that is still available can be opened from the edit confirmation. The confirmation states where its link leads. Update the detail patch, gallery context and contributor modules together. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Return to the same gallery view after composing an eCard

The image link in the eCard form, preview and send confirmation keeps the originating album page and page size, search, ranking filter or Lightbox page. An expired search returns to the image without linking to a different search. The recipient’s card and email continue to use their existing links. Update the gallery context, detail template and eCard modules together. No schema change is required. [Verification](docs/PROJECT-STATUS.md)

### Keep eCard confirmations separate

Each successfully sent eCard has its own confirmation in the sender's session. Sending a second card in another tab no longer replaces the first confirmation. The preview has a labelled return to the image, and its actions have a 44-pixel minimum height. A confirmation still records the completed send if the image has since become unavailable. In that case it omits the image link. Update the eCard route, helper, compose and preview templates and gallery stylesheet together. No schema change is required. Verification is recorded in the [project status](docs/PROJECT-STATUS.md).

### Save images to the Lightbox from a ranking

Members can save or remove an image directly on its ranking card. The same ranking metric and album remain selected after the action. If access to the album was withdrawn, the gallery opens the unfiltered ranking for that metric and leaves the saved selection intact. The compact layouts use a named icon button with a 44-pixel target. Update the ranking controller, card, gallery context, Lightbox helper and gallery stylesheet together. No database changes are required. Runtime and browser checks are recorded in the [project status](docs/PROJECT-STATUS.md).

### Keep search results when saving images to the Lightbox

Saving or removing an image from Search or New Images returns to the same results, page size and page. If a newer search has replaced those results, the old action opens the search form with an explanation and leaves the saved images unchanged. An older search card left open during an update follows the same fallback. Update the search controller patch and Lightbox helper together. No database changes are required.

### Keep the original album page and page size

Album pagination and image links carry their page size so a change made in another tab cannot change those results. Breadcrumbs, neighbouring images and detail forms keep the album context, including when a member adds or removes an image in the Lightbox. If the requested page is no longer available, links and action returns follow the first page the gallery actually displays. Update the category and detail patches together with the gallery context and Lightbox helpers. No database changes are required.

### Return to the right published media results

The published-media list keeps its filters, sort order and page when opening the editor or a deletion preview. The editor keeps that route through validation and saving. Single and batch deletion confirmations and receipts link back to the list where the selection began, including when a second tab opens a different search. Direct actions from outside the list lead to the general media list. Update the published-image list, edit and deletion modules and views together. No database changes are required.

### Keep media review results with their queue

Each saved review or pending-media edit has its own one-time result. Two open review tabs can display their respective outcomes, including the gallery link for a confirmed approval. Opening, correcting, leaving or saving the pending-media editor preserves the queue’s category, sort order, page size and page. The saved edit confirmation names the updated item. Update the queue and editor modules together. No database changes are required.

### Follow an approved upload into the gallery

The gallery upload receipt explains that review is pending and that approved media follow the album’s visibility rules. After a successful approval, the ACP result links to the newly published media page while it is active and visible to the administrator. The link can accompany a warning about file cleanup or indexing when publication itself is confirmed. Pending, rejected and unconfirmed items have no publication link. Update both review modules and the gallery upload helper and receipt together. No database changes are required.

### Return to filtered comment results

Saving, cancelling or confirming a deletion in the ACP takes the moderator back to the same comment filters, sort order and page. When a deletion empties the last page, the results move to the last available page. Two different searches can stay open in different tabs. The gallery still opens the individual moderation form, which leads back to the general comment list. Update both ACP comment modules together. This update needs no database changes. Verification is recorded in the project status.

### Direct links between comment moderation and the gallery

The ACP comment list, edit form and deletion preview identify the associated image and link to the exact gallery comment when its discussion is available to the administrator. Comments on inactive or missing images, or on images with discussions disabled, remain manageable in the ACP. The link still works after a form validation error. Update both ACP comment modules together. This update needs no database changes. See the project status for verification and the release requirements above.

### Feedback at the comment form and saved comment

The modern gallery returns to the comment form after validation or a database write fails and shows the reason alongside the retained draft. A successful submission opens the new comment and shows a one-time confirmation there. The image and its original search, ranking or Lightbox links are retained. Update the detail patch, both comment templates and the gallery context and stylesheet together.

### Consistent comment access in the gallery and ACP

In the modern gallery, posting requires permission both to read and to post comments. The ACP explains this beside the category’s posting setting. The gallery rejects a submission if reading permission was revoked after the form was opened. The save also checks that the image is still active and belongs to the album used for the permission check. Update the detail controller patch and category view together.

### Image visibility and comments as saved choices

The ACP editor and each entry in batch creation use checkboxes for visibility and comments. The gallery editor for a member’s own image uses the same comment choice. Both checked and cleared choices are submitted without JavaScript and take effect on save. Album access rules still apply. Clearing the comments choice hides the public discussion and keeps the existing comments stored. Update the two ACP views, gallery contributor template and route, and built gallery stylesheet together.

### Ranking return after moving between media or saving an item

The previous and next media previews carry the validated ranking selection to the open detail. Saving or removing an item in the Lightbox from a ranked detail also returns to that detail with the same selection. The return link and breadcrumb can still reopen the selected metric with or without an album filter. Update the detail controller patch and Lightbox helper together.

### Date validation for pending images

Saving pending image metadata preserves the original timestamp when its displayed date and time are unchanged, including the repeated hour at the end of daylight saving time. An invalid date, a skipped local time or a date outside the database range is flagged next to the field. The form retains the submitted date and other text fields. The localized hint explains that an empty date uses the current time. Update the pending editor and its save handler together. No database changes are required.

### Keyword chips for media forms

In the ACP, published-image editing, pending-image editing and each entry in batch creation use the same keyword input as gallery upload and own-image editing. Enter or a comma adds a removable chip. Pasted comma- or line-separated lists become individual keywords. Spaces stay inside phrases, and saving includes text still in the entry field. Without JavaScript, the comma-separated textarea remains available.

The input submits the original form value when the keyword list is unchanged, and the server applies its usual normalization. Direct gallery uploads and edits to a member’s own image index comma-separated phrases individually. Existing index entries can be refreshed through the ACP’s search-index rebuild. Update the shared keyword assets, their templates and the two PHP indexing helpers together. No database schema changes are required.

### 4cms development label in the footers

The gallery and administration identify the suite as a development build and display Sunny C.’s 4cms copyright. Their displays distinguish the suite from the installed 4images version, and the gallery preserves the original 4images credit and copyright. The shared label is available in English, German and Spanish. The integration installs it with both footers. No database changes are required.

### Spotlight navigation icons and active preview

Previous and Next use centred chevrons with localized button names. On wide screens a subtle background and a short marker identify the active preview. Keyboard focus has its own ring, and the marker remains visible in forced-colour mode. Compact previews keep their existing position indicators.

Update the gallery home template and stylesheet together after creating a backup. No database changes are required.

### Administration breadcrumbs and navigation settings

Administration pages identify the current view in a named breadcrumb. Category editors, subcategory forms and category deletion confirmations link through the saved hierarchy. A rejected edit continues to identify the saved category and parent. The image editor names the record, and image deletion retains the filtered return to the image list.

Removed the category separator from the navigation form, settings finder and accepted form fields. Breadcrumb separators come from the stylesheets. The previous database value is retained for separately selected classic templates. After backup, update the administration shell, affected views, settings and stylesheet together. No schema changes are required.

### Automatic gallery breadcrumbs

The gallery shows an ordered path to the current page with consistent chevrons. Album paths link to accessible ancestors. Media details link back to the originating album page, search, ranking or Lightbox. Category-scoped uploads show the album path while the general upload starts at the gallery. The home template omits the unused breadcrumb slot.

Update the gallery controllers, templates and stylesheet together after creating a backup. The database requires no changes. The separator setting continues to apply to older templates. The regression fixtures cover nested albums, hidden ranking scopes, page numbers, localized paths and the existing search and Lightbox return URLs.

### Spotlight badge wrapping

A standalone New badge now has the same usable space as a badge shown beside a rating. Standard translations stay on one line and the badge row aligns with the heading in the wide spotlight layout. Update the gallery stylesheet to receive the fix. No database changes are required.

### Ratings on featured media and additional rankings

The featured artwork and standalone random previews place the average directly on the image alongside the New badge when both apply. The views and downloads rankings show a valid average beside their primary metric, preserving the selected order. A score needs at least one vote and must fit the gallery scale. The rating and votes rankings continue to display their respective measures once.

After backup, update the stylesheet, both spotlight templates and the ranking renderer together. No database changes are required. The regression fixtures cover the spotlight, the ranking order and the exclusion of scores without votes or outside the scale.

### Return from media details to the Lightbox

Media details opened from the Lightbox show a named return link. The originating page and page size survive adjacent browsing, voting, commenting and removing the item from the Lightbox. If removal eliminates the last page, the return opens the last page with items. After removing the final item, the detail still links to the Lightbox and stops showing adjacent saved media.

After backup, update the Lightbox, shared renderer, page-size handling, detail page and affected templates together. The HTTP fixture covers a signed-in and a guest view, a vote, removal from page three, and removal of the final item. Gallery visibility and download rules continue to govern access.

### Return from media details to New Images or a search

Media details opened from New Images or search now show a labelled return link. It keeps the result page, page size and language during adjacent browsing, voting and commenting. If another search replaces the saved criteria, old pagination and return links lead to the search form with an explanation. The gallery applies current access rules when showing results.

After backup, update the shared gallery context and image renderer, search and detail pages, and their templates together. The regression fixture checks pagination, changing page size in another tab, stale links, a vote and comment validation.

### System appearance without JavaScript in administration and setup

The administration, archive assistant and installer now follow the operating-system appearance when JavaScript is unavailable. The same light and dark palettes apply to the page, navigation, form controls and image status colours. With scripts enabled, the existing System, Light and Dark choices still apply and saved choices persist.

After backup, update the administration, settings, image list and setup stylesheets together. The original Tabler asset remains the basis for controls. Browser checks cover both system appearances, shared controls and explicit choices.

### A separate statistics panel in the image editor

Visibility and comments have their own fields. Hits, downloads, rating and votes are grouped in a collapsed Statistics and rating panel. The panel shows when all four values are selected for saving, even after it is closed. A statistics error opens the panel and adds feedback at the affected field. Submitted statistics stay visible after a valid opt-in. The rating field explains the public gallery scale.

After backup, update the image editor view and stylesheet together. The existing permission check, explicit save selection and revision check still govern counter changes. The browser test checks the panel using the keyboard and without JavaScript. The HTTP fixture exercises invalid values, ordinary metadata saves and stale statistics.

### Comparable ratings in the public gallery

Public cards and featured previews show a rating only when a vote exists and the value fits the gallery scale. The media detail explains when a rating is unavailable and still gives the number of votes. The ratings ranking compares valid averages, and the votes ranking continues to count the votes already cast. A scope without comparable ratings has its own message.

After backup, update the gallery context, shared image renderer, rankings and affected templates together. This update reads existing data. The gallery fixture covers rated and unrated images, out-of-range stored scores, the ranking limit, category permissions and the existing vote flow.

### Ratings in the administration image library

List and grid show the vote count and the average out of five for scores within range beside the other image information. An unrated image has its own text state. A stored score outside the scale remains visible and is labelled. The list aligns the rating information across rows, so records are easier to compare even when the preview is missing.

After backup, update the image list query, view and stylesheet together. This update reads existing data and requires no schema change. The image list fixture covers a rated image, an image with zero votes and a recorded score, and an older out-of-range value.

### Comparable ratings in the administration overview

The rating ranking shows scores on the same five-point scale as the gallery and displays the vote count beside each entry. A stored score without votes no longer creates a ranking entry. Stored values outside the scale remain visible with a label and no bar. The distinction makes it easier to compare scores and identify records that need review.

Update the dashboard PHP and stylesheet together after backup. No database changes are needed. The dashboard fixture covers unrated records, a populated ranking, ties, legacy scores and unchanged totals for the other metrics.

### Ratings in shared media previews

Rated media display their average on the thumbnail in home shelves, albums, search results and Lightbox. The compact view uses a smaller badge beside the existing New indicator. Spotlight previews show the average in the caption. The star is decorative and the rating has a localized accessible label. An average is shown once at least one vote exists. The detail page provides the vote count, and rankings use their selected metric.

Chromium and Firefox checked grid, compact and large previews on home and album pages, narrow screens and the view without scripts. HTTP fixtures verify the correct rated image in the home shelves, album, search and Lightbox and distinguish unrated records. After backup, update the shared gallery context, thumbnail and spotlight templates and the compiled stylesheet together. Physical devices and screen readers remain open.

### Compact artwork and captions for random previews

The standalone random preview and the narrow home feature place the title and metadata on a contrasting panel within the image. Artwork keeps a visible area above long captions, and the New badge stays on the image. Missing-thumbnail icons have their own space above the panel. The wide home slider retains its split composition. Category-specific random previews use the same presentation when enabled.

Chromium and Firefox checked home, rankings, search, Lightbox, album and detail pages at 320, 390 and 1440 pixels, including the narrow page without JavaScript. The browser checks cover long names and audio and video previews. The discussion browser test checks the missing-thumbnail icon above its caption. After backup, update the compiled stylesheet and category random-preview manifest together. Physical devices and screen readers remain open.

### Clear neighbours and actions on media details

When both neighbouring previews are available, a short divider separates them. It is vertical in the two-column row and horizontal when the previews stack. The discussion link shows its count in a badge. Edit and Delete retain readable labels without brackets. On wide pointer-equipped screens, authorized actions sit in the image viewer. They stay below the media for touch, narrow layouts and embedded players. Keyboard order follows the visible groups.

Chromium and Firefox checked zero, one and two neighbours, image and player actions, keyboard order, narrow layout and operation without scripts. Chromium also checked a wide simulated touch layout. The existing discussion fixture covers the count badge and direct comment links. After backup, update the detail integration, detail template and compiled gallery stylesheet together. Physical devices and screen readers remain open.

### Ranking return survives posting a comment

The comment form submits to its own media detail with the validated ranking selection. The link still points to the selected metric and album after a comment is saved or the form returns validation errors. The submitted draft remains available when validation fails.

Chromium and Firefox checked the action URLs, including a narrow view and the form without scripts. HTTP fixtures exercise a declined CAPTCHA with a retained draft and a successful comment in an isolated album. All nine versioned detail inputs produce the same result. After backup, update the detail integration, comment form and shared gallery context together. Physical devices and screen readers remain open.

### Return from a media detail to the selected ranking

Opening an item from Top images adds a return link above the album path. It restores the metric, optional album filter and active language. 4cms validates the metric and checks the requested album and its ancestors again before rendering the link. The existing album path still leads to the media’s collection.

Chromium and Firefox followed the return link by keyboard at 320 and 1440 pixels, including the narrow page without JavaScript. HTTP fixtures cover all four metrics, the global ranking and unavailable or malformed scopes. After backup, update the ranking renderer, gallery context, detail template and compiled stylesheet together. The comment submission redirect currently drops the ranking context. Physical devices and screen readers remain open.

### Category editor heading and return link

The category editor names the saved category in the page heading. The breadcrumb links to the category list. The form labels its first section Name and description and retains the category ID, upload shortcut and Cancel action. Validation redisplays unsaved values with the saved name in the heading, so the record remains identifiable.

Chromium and Firefox checked the heading and keyboard return at 320 and 1440 pixels in light and dark modes, including the narrow page without JavaScript. The HTTP check covers a category name containing an ampersand. Both earlier integration revisions of the shared administration header transform to the current version. After backup, update the shared header and category editor together. Physical devices and screen readers remain open.

### Administration navigation stays reachable while scrolling

The shared desktop navigation stays below the header while the page scrolls. In short windows the sidebar scrolls independently. Opening Moderation keeps the work area at its current position and the links reachable. On narrow screens the menu button stays at the top and opens the existing drawer. With scripts disabled, the narrow inline menu stays in the page flow so that it cannot obscure the main content.

Chromium and Firefox checks cover opening Moderation and following its validation link after scrolling, the short desktop viewport without scripts, the compact drawer, and the compact skip link without scripts. After backup, update the shared administration stylesheet. Physical devices and screen readers remain open.

### Category editor visibility preview and guidance

The category editor groups permissions by task and adds a colour accent to each named access level. The visibility preview takes the selected parent and category rule into account. It links to the rule and, where the parent limits access, to the parent editor in a new tab. Without scripts, the editor shows the saved visibility or the initial values. Invalid input in a new category asks the editor to review access.

The category list help keeps its native disclosure and presents image counts, visibility and ordering as spaced topics. Each topic places its heading above its text on narrow screens.

Chromium and Firefox covered the visibility preview, keyboard links, retained unsaved edits and the help panel in light and dark modes. The unenhanced DOM fixture covers saved visibility and invalid input for a new category. Physical touch devices and screen readers remain open. After backup, update the category view, script and stylesheet together.

### Category visibility and direct upload handoff

The category tree shows the effective visibility derived from the same rules as the gallery. It marks restrictions inherited from an ancestor and displays the image count as a link to the filtered image list. Pending review remains a separate count. Visibility labels apply to the category itself. Compact counts share a minimum width, and the category notes use a native disclosure with a recognizable information icon.

Open Add images from the row menu, editor or creation receipt to preselect that category. The starting category survives batch resizing, validation and receipts, and each image can still select a different destination. A removed or invalid category in a shortcut produces an explanation and leaves the general batch opener available. Saved images continue to use their individually validated categories.

Chromium and Firefox exercised the category menu, editor, preselection on three entries and return to the editor at 320 and 1440 pixels. The HTTP fixture covers inherited visibility, the creation receipt shortcut, invalid destinations, missing per-image input and partial batch recovery. Physical touch devices and screen readers remain open. After backup, deploy the category and image-creation patches together.

### Long names and compact Lightbox actions in the gallery

The compact list gives the image title one line and separates the album, author and comment count. The grid reserves two title lines and one album line. The rankings apply the same limits to their grid and compact list. Short and long names keep consistent card heights. Overflow is shown with an ellipsis and full names remain available as text, on pointer hover and in details. Large previews let the labels wrap normally.

Compact rows place the Lightbox action alongside the captions as a 44-pixel square button at the standard text size. The accessible name describes adding or removing the item. Grid, full previews and the detail page retain the text label. The album is omitted from repeated metadata on its own album page.

Chromium and Firefox checked short, long and unbroken names at 320 and 1440 pixels. The Chromium gallery run also checked the compact icon, text buttons in the other views, sorting, Lightbox navigation, reduced motion and script-free views. Update the gallery templates, Lightbox module, script and compiled stylesheet together after backup.

### Image batches with visible progress

Opening an image batch lands on its entry count and selection. The active tab uses a filled surface. On taller screens the selection stays in view while scrolling. Selecting an entry reveals its fields without discarding other text or files. Linked headings expose the same entries without scripts. Native validation opens the first entry that needs attention. Server errors mark the relevant entries and partial success retains the existing receipt.

Chromium and Firefox covered initial focus and visibility, keyboard switching, file retention, native validation and script-free links at 320, 390 and 1440 pixels. Physical touch devices and screen readers remain open. After backup, update the batch view, script and shared image editor stylesheet together.

### Compact gallery shelves and streamlined category rows

The category tree uses one always-visible Actions control for subcategory creation, gallery access, ordering and deletion review. The visible drag handle also opens destination selection. The action panel opens without widening or moving the row. Drag instructions appear under About this category list.

Gallery cards in Grid have uniform heights across rows. The compact gallery list uses smaller thumbnails and groups attribution on a short line next to the artwork. Wide home shelves use two columns and narrow views use one. The ranking list aligns the title, measures and credits in columns on wide screens. The featured slider displays the existing New status as a badge on the artwork of eligible slides. The album link has a tinted surface. The New badge sits above the artwork treatment, including on wide featured slides.

Chromium and Firefox checked cards, thumbnail size, live slide badges and the category action panel at 320 and 1440 pixels. The category DOM checks also cover keyboard opening and cancelling a move. Physical touch devices and screen readers remain open. After a backup, update the category view and stylesheet and the gallery preview template and stylesheet together. Distribution rights and release sign-off remain open.

### Image row actions and category placement feedback

The image library gives each result a pencil for editing and a bin that opens the deletion review. On larger screens with a mouse, hovering or focusing a row reveals its actions. On narrow screens and touch devices, the actions stay visible. The icons carry localized accessible names with the image title and ID. Expand File names under the image metadata for the stored media and thumbnail names. List actions sit beside the record. Grid actions sit on the thumbnail alongside the selection control.

The category tree offers manual placement through its Actions menu and the visible handle. Secondary row controls appear with hover or focus on wide fine-pointer screens. The category tree uses an insertion line for neighboring positions and a framed surface for nesting. The move dialog shows the current parent and a preview of the resulting path in a dedicated area before confirmation. The controls retain the existing themes and reduced-motion behavior.

Chromium and Firefox covered image actions, focus, selection and file disclosure at 320, 390 and 1440 pixels. Native drag, cancellation and keyboard placement were checked in both browsers, including a 320-pixel layout. A wide Chromium touch emulation kept the actions visible. The path-preview label measured 5.2:1 in light mode and 6.3:1 in dark mode. Integration and account recovery passed with a read-only web root under PHP 8.4.28 and 8.6.0. Under PHP 8.5.13 the writable integration and account recovery passed. Physical touch devices and screen readers remain open. After backup, update the category view, script and stylesheet together, and update the image list view and stylesheet together. Distribution rights and release sign-off remain open.

### Category placement and gallery views

Drag the category row or its handle to an edge to place it beside a category, or to the center to place it inside. The picked-up row and destination each get a visible marker. Colour transitions follow the reduced motion setting. Activating the handle opens the same dialog with the current parent, destination and position. Top level is a destination. Descendants stay with the moved category. Source and destination placement are verified before saving. Saving reports the result and returns focus to the moved row. Existing row actions and the parent field in the editor keep the task available without JavaScript.

The gallery offers a grid, a compact list and large previews with details. On Top Images the third view retains the ranking overview, and the same metric, category scope and rank carry across all views. The browser remembers the choice within the tab session. The New label sits on the thumbnail in the gallery and uses the configured new-image window in Top Images. Wide imported detail values scroll within their field. Back up first, update the category and gallery files together and refresh the browser cache.

Chromium and Firefox verified nested placement from the handle and the free row area, keyboard placement at 320 pixels, and all three gallery views at 320 and 1440 pixels. PHP 8.4.28 and 8.6.0 passed read-only integration and account recovery. PHP 8.5.13 passed writable integration, category moves, conflict handling and rollback, and account recovery.

The placement test includes a nested destination, elevating a category to top level, stale source and target revisions, a blocked cycle, and rollback after the order update is refused. The controls remain available by keyboard. Physical touch devices and screen readers still require verification. Distribution rights and release sign-off remain open.

### ACP category inventory and controls · `255dd8a`

The category list groups the inventory totals and Add categories at the top. Search, filters and tree controls sit below. Assigned image totals include inactive records. The review count links to the global queue and includes uploads without a valid category. Overall totals stay visible during filtering. The match count shows the filtered scope. Review items remain reachable when the category list is empty. Back up first, update the category module, view and stylesheet together, and refresh browser caches.

Chromium and Firefox covered layout and controls at 320, 390 and 1440 pixels in German, English and Spanish, including the narrow layout without scripts. Independent review identified unassigned uploads missing from the count. The HTTP test covers them and verifies that child counts stay separate. Integration and recovery passed under PHP 8.4.28, 8.5.13 and 8.6.0. The writable PHP 8.5.13 flow passed as well. Physical touch devices and screen readers still need verification.

### Visible category handles and image range selection · `89ed163`

The category list puts handles directly beside reorderable entries. Dragging or activating a handle opens placement. Saving confirms the new order within the same level. Filtered lists hide handles. Narrow rows with a handle offer Add subcategory in the actions menu. The image library selects ranges via Shift-click or Shift-Space. Clear selection returns focus to the page selection checkbox. The explicit deletion action still leads to a review of the affected images. Back up first, update the ACP views, scripts and category stylesheet together, and refresh browser caches.

Chromium and Firefox confirmed an actual drag, the position dialog and cancelling on the demo, plus range selection, switching views, history navigation and keyboard operation. Existing actions remain usable without JavaScript. The HTTP run covers saving placements against isolated test data. Checks ran with PHP 8.4.28, 8.5.13 and 8.6.0 read-only with recovery, plus writable PHP 8.5.13. Physical touch devices and screen readers still need verification.

### Identify gallery images before editing or deleting · `f6fff44`

The forms show the image title, album and ID immediately above the editing fields or deletion confirmation. Active images also show an available local thumbnail. Inactive images and records without a local thumbnail retain the identifying text. Comment deletion still displays the comment excerpt. Back up first, update the contributor templates, PHP module and gallery stylesheet together and refresh browser caches.

Chromium and Firefox covered the visible thumbnail and returning to the same image on Cancel at 320, 390 and 1440 pixels in German, English and Spanish, including the narrow layout without scripts. Independent review prompted cases for inactive images and revoked permissions. HTTP checks ran on PHP 8.4.28, 8.5.13 and 8.6.0 with a read-only installation and recovery, plus a writable PHP 8.5.13 run with a real PNG preview. Physical touch devices and screen readers still need verification.

### Gallery search criteria and a fresh search · `3c9b397`

The summary names the chosen field and word matching mode when relevant. The form labels the two choices At least one word and All words. The hint explains when AND, OR and NOT affect results. New search opens a blank form from a populated query. Browsing back restores access to the previous results. Back up first, update the search module, form template and gallery stylesheet together and refresh browser caches.

Chromium and Firefox covered search, opening and returning from a result, the clean form and no matches at 320, 390 and 1440 pixels in German, English and Spanish, including the narrow layout without scripts. Independent review prompted clarification of operator precedence and displaying the saved form choice. The server test checks NOT in both modes. Integration and recovery passed under PHP 8.4.28, 8.5.13 and 8.6.0. Physical touch devices and screen readers still need verification.

### Full gallery lists and ranking scope · `bf2af78`

Links to the complete latest and popular lists retain visible labels on narrow screens. Populated albums link directly to their own rankings. The heading names the active scope. All categories clears the scope and keeps the selected metric. An unavailable scope exposes neither protected album names nor images. Back up first, update the ranking and album templates, ranking module and gallery stylesheet together and refresh browser caches.

Chromium and Firefox covered links, scope selection, clearing and back navigation at 320, 390 and 1440 pixels in German, English and Spanish, including the narrow layout without scripts. Independent review prompted a more precise check of the reset link for empty or restricted albums. Integration and recovery passed under PHP 8.4.28, 8.5.13 and 8.6.0. Physical touch devices and screen readers still need verification.

### Media actions and description on gallery detail pages · `dfb1343`

Authorized actions sit immediately below images, audio and video, before the adjacent items. Direct download is the primary action when the category allows it. A supplied description has its own section above metadata. Wide tables and preformatted text scroll inside the description. Embedded images scale proportionally. Back up first, update the detail template and gallery stylesheet together, reconcile custom templates and refresh browser caches.

Chromium and Firefox covered audio, portrait and landscape video at 320, 390, 928 and 1440 pixels, including the narrow layout without scripts. The navigation test covers tables and preformatted text at 320 pixels. Independent review identified the missing overflow protection for older descriptions. Integration and recovery passed under PHP 8.4.28, 8.5.13 and 8.6.0. Physical touch devices and screen readers still need verification.

### Slide previews on the gallery home page · `1bcdb6e`

At widths of 768 pixels and above, the slide buttons show uncropped artwork previews. A border marks the current item. Buttons show dots on narrow screens and when artwork is unavailable. The previews use previously loaded thumbnails. The accessible name gives the title and position. Update the gallery JavaScript and stylesheet together and refresh browser caches. The change requires no database migration.

Chromium and Firefox covered 320, 390, 768 and 1440 pixels and direct selection with unavailable artwork. The navigation test checked positioning, keyboard controls, swipes, paused playback and reduced motion. Independent review prompted a fix for the dot indicator in browsers without `:has()`. Integration and recovery ran on PHP 8.4.28, 8.5.13 and 8.6.0. Physical touch devices and screen readers still need verification.

### ACP image library · `9beb26e`

- The result count and Add images precede the search. Name and category stay directly accessible. Advanced filters contain image ID, filenames, dates and metrics. Related bounds appear in pairs and remain exclusive. Errors open the affected section. Ordering and page size have their own controls.
- List rows align category, uploader and date for comparison. Grid previews use the card width without cropping. Switching views preserves selection. Edit remains directly accessible. The three-dot control reveals filenames and the link to deletion review. Bulk deletion appears when rows are selected. Clearing the selection keeps the count available to assistive technology.
- Independent review prompted fixes to keyboard order, applied filter labels, selection feedback and forced colors. Project rules separate references by area. The library browser test verifies the address and view before each capture.
- Back up first, update the PHP view and its stylesheet together and refresh browser caches. Reconcile custom list markup. The database and all search and deletion functions remain intact.

Chromium and Firefox passed interaction checks at 1440, 390 and 320 pixels, including the narrow view without JavaScript. Chromium also checked forced colors. PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0 each passed writable and read-only recovery runs. The final CSS adjustment was checked in browsers. Physical touch devices, screen readers, populated WoltLab media rows and distribution rights remain open.

### Category ordering and image ratings · `f016d90` · `62621c1` · `4f110fa`

- Reorder sits next to Add categories and exposes handles in the complete list. A check mark identifies the active mode. Dragging, tapping and keyboard activation open the same position picker. It offers first place or a named predecessor with its ID. Saving moves the whole branch and returns focus to its handle.
- The insertion line accounts for expanded descendants. Filtering hides ordering. The server rejects stale positions if the sibling order or parent changed. Use the editor to change parents. Existing move controls remain available without JavaScript.
- The image title now includes the average and vote count or a note that nobody has voted yet. Eligible visitors can jump to five numbered stars and revise their choice before submitting. A recognized previous vote hides both the form and its link. Selection and returning to the second album page within the same visit also work with scripts disabled.
- English, German and Spanish are included. Back up first, apply the matching integration files, templates and browser assets together, refresh caches and reconcile custom templates separately. The database schema and stored votes remain intact.

Independent review led to fixes for insertion feedback, focus and rating presentation. Chromium and Firefox covered placement at 320, 390 and 1440 pixels. PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0 each passed writable setup and the read-only flow with recovery. Physical touch devices, screen readers, remaining per-function reviews and distribution rights still need review.

### Category editor, permissions and administration fields · `48fc0a3` · `06b771d`

- Wide screens show the name and description beside parent selection and ordering. Phones stack these tasks. The saved name and ID identify the record. The editable hit counter stays separate from the description and leaves room for Save and Cancel on phones.
- Permissions are grouped by viewing, contributions and discussion. Additional fields have a fallback group. A stored custom permission remains selected when editing. Previously the browser could select the first option and broaden access on save. A new child with an unsupported inherited value now requires an explicit choice.
- Standard administration fields use the shared dark background and clearer outlines. Review custom themes and refresh cached assets after applying the matching view and styles. No schema change is needed. Review historical category permissions if previous edits may have changed them. This update cannot infer or restore earlier choices.
- The surface register in the development repository tracks visual review separately for every action, including return paths and intermediate states.
- The concurrent deletion fixture now removes its own empty media and thumbnail directories. Leftover files fail that check immediately. This prevents a later import fixture from colliding with a reused category number. The changelog identifies the development-only surface register without linking to a file absent from the package. Writable installation, read-only installation and recovery passed on PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0. The repeated import passed after fixture cleanup. The distribution rehearsal verified 324 payload files, identical archives, integration and file rollback. No release was published.

Independent review and mixed-permission fixtures cover field preservation. PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0 passed category rendering, interaction and save checks, including a rename with a custom permission. Chromium and Firefox exercised create and edit views in English, German and Spanish at 320, 390 and 1440 px in both themes. The final mobile footer adjustment was checked again in German. Physical devices, screen readers, other views using shared fields and distribution rights remain open.

### Category management and direct album links · `c14cf6b` · `585e3c7`

- In administration, each expandable category has a control beside its name. The count follows visible direct children while filtering. Keyboard order follows the toolbar and each row. Compact controls leave more room for the tree on phones. Count guidance is available below the list. A failed search shows an example path.
- In the gallery, selecting a parent name opens its album directly. A separate arrow reveals children. Escape closes one level and returns focus to its control. Search retains full paths for duplicate names and uses the links already available to the visitor.
- Without scripts, native disclosures keep nested categories reachable in both interfaces. Apply the matching view, scripts and styles together through the checked integration and refresh cached assets. No database, permission or media changes are required.

The final category view passed rendering and Chromium interaction checks on PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0. The broader installer and recovery runs overlapped development. The targeted checks cover the final revision. Chromium and Firefox exercised administration in English, German and Spanish at 320, 390 and 1440 px in light and dark modes on the existing PHP 8.5.13 demo. Both browsers also checked direct gallery navigation and the script-free path. Independent review covered focus order, target size and filtered counts.

Physical touch devices, screen readers, the wider design review and distribution rights remain open. Keep the original 4images 1.11 archive separate.

### Administration overview and direct actions

`9e91d9e` · PHP 8.4.28 ✓ · PHP 8.5.13 ✓ · PHP 8.6.0 ✓

- Pending uploads remain visible. On wide screens the review queue sits beside inventory. Counts link to category, image and user management. Editors can start a category or image directly from the overview.
- Storage, current sessions and rankings expand independently. Online totals remain visible when session details are closed. The browser remembers storage and ranking panel choices locally and the activity panel in tab storage. Only open or closed is stored. These controls change presentation only. The server still renders the same authorized details.
- Rankings with positive scores appear first and use the administration palette. Each populated metric can be expanded separately. Lists without positive scores start closed and omit empty bars. Entries, totals and links remain available. Individual metric choices reset on navigation.
- Native disclosures and links work without scripts. If preference storage is unavailable, changes still work on the current page. Immediate reloads retain the latest choice when storage is writable.
- Back up and preview changes before updating the dashboard PHP, dashboard CSS and shared administration script together. Refresh cached assets. The integration accepts known earlier file hashes and preserves unknown edits. No database or permission changes. Distribution rights and release approval remain open.
- Chromium and Firefox passed English, German and Spanish checks in light and dark modes, including keyboard use, links, reloads, separate tabs and widths from 320 to 1440 px. German navigation also passed without scripts. Physical devices and screen readers remain untested for this change.

### Saved items, interface guidance and test cleanup

`bf42a62` · `ccb9bf3`

- Collection actions now sit beside the lightbox title. Page size and view controls belong with visible results. Removing an individual entry has less visual emphasis. Guests retain the sign-in form.
- An empty lightbox explains how to save media and links back to the gallery. A collection with no visible entries explains availability without listing hidden titles or counts. Clearing warns that it covers hidden entries too and preserves original files. New text covers English, German and Spanish.
- The [architecture guide](docs/ARCHITECTURE.md) records how CrozzTube, WoltLab, AnkerGames and PortWatch inform original components, accessibility checks and public versus private navigation.
- Installer tests now wait for Docker to remove each temporary container. Previously an immediate image cleanup could fail after a successful stop. Delayed removal, timeout, daemon failure and a disposable offline process were checked separately.
- Back up before updating. Review local differences and deploy the lightbox route, helper, template and rebuilt gallery CSS together. Refresh caches. No schema or stored selection changes. Original 1.11 and the previous suite route converge on identical output. Distribution rights and release approval remain open.
- Installer and recovery checks passed on PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0. Chromium and Firefox rendered English guest, empty, unavailable and populated fixtures at 320, 390, 768 and 1440 px in light and dark modes. Physical devices, screen readers and translated layout checks remain open.

### Mobile administration menu

`464cada`

- Below 980 px the menu opens beside the current task without pushing the page down. The same navigation retains expanded groups, plugin links and the current location. The list scrolls independently beneath a reachable close button.
- Escape, the close button and tapping outside return focus to the menu trigger. Switching to desktop restores the sidebar and retains a focused link. Without scripts or dialog support the inline menu remains available.
- Back up and review local edits before deploying both admin CSS and JavaScript together. Refresh cached assets. No database, permission or PHP changes. Distribution rights still require review.
- Chromium and Firefox passed keyboard, scrolling, dismissal, resizing, navigation and search checks in English, German and Spanish in light and dark modes, plus German navigation without scripts. Existing PHP 8.5.13 only. PHP 8.4 and 8.6 were not rerun. Physical devices and screen readers remain pending.

### Find administration pages from the header

`0702d3e`

- Search matches the menu destinations rendered for the signed-in account, including groups, subgroups, settings sections and plugins. Results show their menu path and prioritize exact names. Queries stay in the browser. People, media content and individual setting values are outside this search.
- At 980 pixels and above the search field sits in the header. On narrower screens the magnifier opens search in the same space. Arrow keys move between matches. Enter in the field focuses the first result, and Enter on a link opens it. Escape dismisses results. The selected link keeps focus across layout changes.
- Labels cover English, German and Spanish. The existing menu remains usable without JavaScript. Sign-in pages omit administration search.
- Back up and preview local edits before updating. Deploy `admin/fourcms-admin.css` and `admin/fourcms-admin.js` together and refresh browser caches. PHP, database, permissions and search index are unchanged.
- Chromium and Firefox passed in three languages, light and dark modes and six widths from 320 to 1440 pixels. Checks covered menu destinations, empty results, keyboard use, focus across resizing and opening category management. A separate German check followed the menu without scripts. Screen readers, physical devices and release approval remain open.

### Clean up local test environments

Project instructions now explicitly cover interrupted checks and reproducible rehearsal archives. We removed 28 local test archives after matching each byte for byte against its revision. One unchanged integration tree matched the original and the changes in `a21216c`. Its inventory was retained. Both development services remained healthy and the gallery returned HTTP 200. Installation, database and release status are unchanged.

### Media details and artwork before playback

`f8729c3` · `e60a9fd`

- Wide pages place the title, discussion link, permitted actions and facts beside the viewer. Narrow pages show the title, media and adjacent items before actions and details. The information heading remains available to screen readers. When comments are absent, the related suggestion uses both columns on wide screens.
- WAV, AIF and AU details display local artwork above the controls. MOV, AVI and MPG use it as a poster before playback. This works without gallery scripts. If a suitable local preview is missing, audio retains the file icon and video uses the browser default. Playback still starts on request. No extra media files are generated. A damaged file can still fail in the browser because the gallery checks the path and extension without decoding it on each request.
- The gallery checks the current item's existing preview. An optional parameter preserves existing media function calls. Visibility, download grants, allowed extensions and the database schema stay unchanged. Preview conflicts with custom function and template edits before updating.
- Back up files and database. Update the shared PHP file together with the detail template, six media templates and gallery CSS for `default_960px`. Refresh template, PHP and browser caches. Mixed versions can produce empty previews.
- Chromium and Firefox covered an image, audio and both video orientations at six widths in light and dark modes. Keyboard checks without gallery scripts covered 390 and 1440 pixels. Chromium also checked long text and the layout change at 927 and 928 pixels without comments or actions. Gallery tests passed separately on PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0. They cover missing previews, spaces in filenames and restricted actions.
- Seven known versions of the shared PHP file converge on the same result. Package verification, rollback and recovery on a new database server passed. Physical devices, screen readers, additional codecs and distribution rights still need review before release.

### Open albums and nested categories directly

`d072571`

- The home page and category views share one album layout. The name, count, new marker and side preview form a single link target. A folder icon stands in when no preview is available. Cover visibility and counting rules stay unchanged.
- Descriptions remain fully readable. Their links and direct child categories open independently of the parent album. Child links are at least 44 CSS pixels tall. Keyboard focus outlines the entire album target. Long names wrap beside the preview.
- Back up and review local changes to `category_bit.html` and `fourcms-gallery.css` in `default_960px`. Update both files together and refresh cached templates and styles. Database and media stay unchanged.
- Chromium and Firefox opened previews and nested destinations at 320, 390, 768 and 1440 pixels in light and dark modes. Chromium also checked empty albums, long names, focus and distinct link targets without the gallery script. Integration and rollback passed. Physical mobile devices, screen readers and distribution approval remain open.

### Gallery search with direct category matches

`1c38414`

- The magnifier opens a dialog and focuses the search field. Escape, the close button and a click outside dismiss it. Reopening on the same page retains the query. Advanced search remains directly accessible.
- Typing suggests up to five matching categories with their parent paths. Exact names come first. When more match, the dialog shows both the displayed and total counts. Typing “strasse” also matches “Straße”. Suggestions reuse the links visible in the category menu without sending requests as you type. Enter submits the regular media search.
- The expandable search remains available without scripting or dialog support. New labels cover English, German and Spanish.
- Back up and preview local conflicts before updating. Deploy gallery styles and script together and refresh cached assets. Database, search index and permissions are unchanged.
- Chromium and Firefox passed search at 320, 390, 768 and 1440 pixels in light and dark modes and without scripts at 320 pixels. Chromium also covered keyboard use, focus transitions, nested paths, hidden categories and the suggestion limit. Integration and rollback passed. Screen reader and physical mobile checks and distribution approval remain open.

### Play audio and video on gallery detail pages

`424609b`

- In `default_960px`, native controls replace the previous embeds for WAV, AIF, AU, MOV, AVI and MPG. Playback starts on request. Portrait video fits without cropping. With JavaScript, errors appear in English, German or Spanish and clear on successful retry.
- The optional local “Klang und Bewegung” subalbum adds three short notes and two minimalist animations with original previews. Import checks existing entries and avoids duplicates. Samples stay outside the package.
- Allowed extensions, the MP3 template and both other template families remain unchanged. Playback depends on browser codec support. Viewers receive playable media bytes. Hiding a download control cannot prevent copying.
- Back up files and database and preview conflicts with custom templates. Apply the nine file changes since `aa80e84` together. The database schema stays unchanged.
- Chromium and Firefox played WAV and both MOV orientations. Chromium also checked failure and retry. HTTP language and permission checks passed separately on PHP 8.4.28, PHP 8.5.13 and PHP 8.6.0. Packaging, rollback and recovery on a new database server passed. Additional codecs, mobile devices and distribution rights still need review before release.

### Home slideshow prototype

Wide previews fill the stage while portraits remain visible in full. Small screens place the title below the artwork. Multiple slides offer progress, direct selection and pause. The eight-second rotation pauses during touch, in hidden tabs and outside the viewport. Manual selection stops it. Reduced motion requires an explicit start. Horizontal swipes preserve focus and allow vertical scrolling. A Firefox fix keeps the touch target intact. The first item remains accessible without JavaScript.

Chromium and Firefox passed 16 combinations of four widths and two themes with emulated touch. Chromium also covered keyboard use, focus, reduced motion and gallery navigation without scripts. The design remains provisional pending comparison with the open references. Update CSS and JavaScript together. No database change.

### Page, action and component inventory

The register covers 14 public entry points, gallery setup and 22 administration entries including four maintenance plugins. It lists the archive wizard separately. The check compares both language versions with the verified original, patch files and integrated gallery. It flags omissions and identifies outstanding checks for media templates, secondary screens and component states. Named action matching is static. Browser verification remains separate. No installation or database change is required.

`python3 -B dev/tests/surface_inventory.py` · `docs/SURFACES.md`

### Installer upload limits and media checks

Before uploading the original 4images 1.11 ZIP, the wizard checks PHP limits for both fresh installations and comparisons with existing galleries. If uploads are disabled or the limit is clearly too small, the wizard hides the upload form. The underlined link to the server archive preserves the language and installation route. If limits are unknown or leave little room for form fields, upload stays available with a higher contrast warning. The web server may impose a lower limit.

Once you enter the setup key, **Media and server** replaces the general image processing notice. It shows upload status, PHP limits, free space at the gallery root and GD support for JPEG, PNG, GIF and WebP. It checks the four media directories separately and flags missing paths, symbolic links and lack of write access. These notices do not block installation. The check writes no test files. If uploads fail, also check permissions, quotas, separate mounts and the gallery file type policy.

Existing galleries need no database change. Back up and review the file comparison before updating. The suite recognises the two previous setup files by digest. Distribution rights review remains open.

Setup passed on PHP 8.4.28, 8.5.13 and 8.6.0 with read-only and writable gallery directories. Tests covered both installation routes, upload limits, missing functions, directory states and unlock. Chromium and Firefox checks covered the media panel and the switch to the server archive in English and German, in light and dark modes at 320, 749 and 1440 pixels. The rehearsal package for `df090e9` was byte-for-byte reproducible. Synthetic fixtures covered the update from `4cf9480`, rollback and recovery on a new database server.

### Inactive images and pending reviews in the local demo

`35be7da`

Two new geometric illustrations exercise the ACP filters. In “Stadt und Wege → Interne Auswahl”, “Abend am Bergsee” is inactive and “Schatten im Innenhof” awaits review. The 20 public illustrations and intentionally empty albums remain available.

The optional loader checks the category, filenames and checksums. Repeating the import recognizes the unchanged pair. The [demo guide](dev/demo-gallery/README.md) explains conflicts, partial imports and the limits of matching by filename. The standard local web mount is read-only, so use these examples for viewing and filtering. Static files may be directly accessible by URL.

Tests cover both ACP previews, guest listings, repeated imports, edited records and a forced failure on the second MyISAM insert. Both JPEG sizes reproduce from the SVG sources. This change is for development only. Existing installations need no update and receive no demo content.

### Images and pending reviews in the ACP category tree

`d71d181`

The image count opens image management for that category. It includes inactive images and shows their subtotal. A separate link opens the filtered review queue when uploads are pending. Both links work without JavaScript. If the selected category is absent from the review dropdown, its numeric ID remains selected.

Combine the new filter with a name, path or ID. Find categories with no direct images or uploads, inactive images, pending reviews or a local restriction on category visibility. Option counts cover the whole tree. The result count also accounts for the search text. Ancestors remain visible for context. Reset restores previously expanded branches.

Counts cover direct assignments only. A category with no images of its own can have populated children. The visibility filter checks the local setting and does not calculate effective user permissions. The listing reads both image tables in one grouped statement. Counts can change between loading the tree and following a link.

Update category management, its view, CSS, JavaScript and the review queue together. No schema, media or permission changes are needed. HTTP tests cover counts and link destinations on PHP 8.4.28, 8.5.13 and 8.6.0. Chromium and Firefox exercised fixture filters at four widths from 320 to 1200 CSS pixels in light and dark modes. Screen readers, physical touch devices and production-scale collections still need verification.

### Artwork grids and full previews

`919e321`

Home, category listings, search results and the Lightbox now offer two views. The default grid shows square crops. At normal text sizes two images fit side by side on narrow phones. Common groups of eight or nine use the available width more evenly. Links to rankings and recent images sit beside the respective home headings.

The second control shows complete previews alongside the title, contributor and comment count where available. Lightbox actions remain accessible in both views. Original files and stored thumbnails are unchanged. Category pages showing just one image retain the larger uncropped presentation.

Both home sections change together. The browser remembers the choice within the tab when session storage is available. Without JavaScript visitors retain complete previews and metadata. Controls have English, German and Spanish labels.

Update the gallery context, header and home templates, CSS and JavaScript together. No schema change or thumbnail regeneration is needed.

Verified on PHP 8.4.28, 8.5.13 and 8.6.0. Chromium and Firefox exercised both views on home and search in light and dark at five widths from 320 to 1440 CSS pixels. Chromium also covered keyboard operation, forced colours, pagination and the script-free fallback. A test document exercised Lightbox action visibility. HTTP tests separately cover saving, removal and permissions. Screen reader and physical touch checks remain open.

### Find nested categories in the gallery menu

`0e86c2e`

With at least two visible categories, visitors can filter the menu across gallery pages, including collapsed albums. Each result shows its parent path to distinguish identical names. For example, “Stadt Passstrassen” finds “Passstraßen” under “Stadt und Wege › Fernwege”.

Filtering uses only links already rendered for the visitor and runs locally. Enter focuses the first result. Escape clears the filter, then closes the category menu on the next press. Expanded branches retain their state. Without JavaScript the tree remains usable. Labels are available in English, German and Spanish.

Update the gallery context, header template, CSS and JavaScript together. No database change is required. HTTP tests cover restricted branches. Chromium and Firefox checks covered 320, 749, 960 and 1440 CSS pixels in light and dark modes with and without scripting. A separate Chromium check distinguishes identically named destinations. Screen reader and physical touch checks remain open.

### Search all 62 ACP settings

`2199109`

The seven settings sections share a search field. Combine terms such as “uploads width” or use an internal field name such as `max_thumb_width`. Each match identifies its section and group where applicable. Search runs locally over labels, groups, sections and field names only. Stored values and edits are excluded.

Enter in the search field focuses the first result. Escape clears the search. Following a match takes focus to the field or selected option. Jumps within a section preserve edits. Validation links now use the same translated labels as the fields.

An inline notice flags unsaved changes. The browser can also prompt before leaving. Save before switching sections because browsers can suppress the prompt and drafts are not persisted. Without JavaScript all seven sections remain available through the main navigation.

Update the ACP view, stylesheet and new script together. No schema change is needed. HTTP tests cover every destination from every section on PHP 8.4.28, 8.5.13 and 8.6.0. Chromium and Firefox fixtures exercised keyboard navigation, the leave prompt and edit retention in light and dark modes at 320 and 1100 CSS pixels. Screen reader and physical touch checks remain open.

### Choose an installation route and compare installed galleries in the browser

`3bacc9b`

The temporary wizard now opens with a choice between a new gallery and an installed 4images 1.11 or 4cms gallery. It explains the original dependency and backup before selection. Only fresh setup leads to preparation of a new gallery directory.

For an installed gallery, the operator selects an isolated restore through the PHP process variable `FOURCMS_EXISTING_SITE`. Without it, the wizard explains configuration and the CLI alternative. After confirmation and private key entry, it compares the copy using the original ZIP from the computer or server. The browser and `--plan-existing` share one comparison. Conflicts start expanded, with proposed additions and replacements listed separately. Counts are provisional while conflicts remain.

The preview never executes gallery configuration. Database, media, configuration values and additional files are outside its scope. Staging, checkpoints, activation and rollback remain CLI operations. The [update guide](docs/UPDATING.md) covers read permissions, backup and the procedure. Installed galleries need no schema change. Use the updated package outside the gallery and reopen the entry page if an older form is still open.

Browser tests on PHP 8.4.28, 8.5.13 and 8.6.0 compared paths and counts with the CLI for stock files, current 4cms, a local edit and missing configuration. Contents, modes and modification times were preserved. Chromium and Firefox checks covered the chooser, form and report at 320, 768 and 1440 CSS pixels, including 768 without JavaScript. The external GitHub fetch was not repeated in this run.

### Verify extracted files and rehearse both installation routes from the ZIP

`4304a53` / `0acafa1`

Local rehearsal packages now include `SHA256SUMS`. After comparing the complete ZIP with an independently obtained digest, run `sha256sum --check --strict SHA256SUMS` before executing scripts to check the 314 payload files and manifest. Missing or altered entries fail verification. Extra files are ignored, so extract into an empty private directory. The [package guide](docs/PACKAGE.md) separates fresh setup from updating an installed gallery.

The package test compares preview and staging, then checks the entire activated file set against fresh integration, accounting for local configuration, sample media, a custom file and the removed installer. After rollback, contents and file modes must match the starting inventory. Both HTTP test tools accept a specific ZIP and reject differences from the selected build before setup.

Tests using the package from `4304a53` covered fresh setup, rollback and recovery on a new database server. Starting from 4images 1.11 added 90 files and replaced 83. Starting from 4cms `a72f5c4` changed four files. Synthetic fixtures covered SQL, media and ACP sign-in. Web PHP 8.4.28, 8.5.13 and 8.6.0, CLI PHP 8.5.13.

No running gallery or database schema changes are required. The previous package at `3de3d50` still reproduces byte for byte. Customizations, target recovery, distribution rights and publication approval remain separate checks.

### See the leading images at a glance

`a75c952`

Wide pages show the first three images side by side, followed by compact entries in two columns. Narrow pages lead with one large preview. Albums with just one or two matches also use the available width. Rank numbers sit beside titles so the whole artwork stays visible. Keyboard focus highlights the preview and title together. Album and profile links remain separate.

The layout works without JavaScript. Browsers without CSS container queries show a single column. Ordering, visibility, links and database storage are unchanged. Update the bundled gallery stylesheet and clear its cache if necessary.

Chromium and Firefox checks covered light and dark layouts from 320 to 1440 CSS pixels, including Firefox at 320 pixels with a 32px default font. The repeatable browser test checks for overlap, rank order and both rating statistics with 1, 2, 3 and 10 entries. HTTP tests include all four sort orders and hidden categories.

### Find the right parent when adding or moving categories

`a42a40b`

In the ACP, search for a parent by name, branch or exact number such as `#12`. Full paths and IDs distinguish identically named destinations even deep in the tree. The picker shares the tree search rules and shows results in batches of 30. Moving a category still excludes its own descendants.

Enter in the search field focuses the first result. Only choosing a destination changes the form. Escape closes the search. Returning to a destination recalls its previous sibling position. New searches start at the top. Returning through browser history refreshes the displayed destination and available positions. The indented native list remains usable without JavaScript.

Update the ACP view, JavaScript and CSS together. Storage, permissions and the database schema are unchanged. The control supports English, German and Spanish.

Chromium fixtures cover nested duplicates, slashes, long names, error descriptions and the native fallback. Keyboard and layout checks also ran in Chromium and Firefox at 320 and 1100 CSS pixels in both themes. HTTP tests ran on PHP 8.4.28, 8.5.13 and 8.6.0. Screen reader and touch device checks remain open.

### Browse featured artwork from the gallery home page

`e8c51ca`

The featured image stays uncropped. Its already loaded preview supplies a soft background through a small decorative canvas. This requires no extra media request or stored derivative. Forced colours and reduced transparency suppress the backdrop in supporting browsers. Without scripts the initial image and links remain usable.

The controls now sit below the artwork. The position appears on wider screens and remains available to assistive technology on narrow ones. With focus on a selector, Left and Right wrap through the choices. Home and End select the first and last image. The gallery advances only on request. Icons distinguish rankings, recent images, categories and advanced search.

At large default font sizes on small screens, appearance moves below the menu and search. Discovery links stack and the image selectors stay together. This fixes horizontal header overflow and a tall column of individual selectors identified during review.

Reconcile local edits to the home template, gallery CSS and JavaScript together. Refresh cached assets. Media files, database and access rules are unchanged.

Chromium and Firefox covered 66 combinations including single-image, script-free, forced-colour and enlarged-text cases. WebKitGTK 2.54 exercised switching at 320, 768 and 1440 pixels. HTTP checks passed on PHP 8.4.28, 8.5.13 and 8.6.0. Safari devices and screen reader announcements remain unverified.

### Recover an installed gallery on a clean server

`f48bc33`

The upgrade rehearsal now starts from either installed stock 4images 1.11 or a trusted previous 4cms package. The tested stock path changed 173 files. Updating from `080215d` changed only the detail template and gallery stylesheet. Both retained the database schema. These counts describe this revision only.

The test compares preview and staging, verifies rollback against the entire fixture inventory, then discards the original test server, gallery and checkpoints. It rebuilds from the verified original, the previous suite package when applicable, saved configuration, a local file, SQL and paired media. Checks cover paths, ordinary permission bits, hashes, pending uploads, empty directories, the restored SQL dump, the update plan, served images, suite layout and ACP login.

Both paths passed with web PHP 8.4.28, 8.5.13 and 8.6.0 using CLI PHP 8.5.13. This changes development checks and [recovery guidance](docs/UPDATING.md). The fixture provisions database grants separately. Custom deployments still require their own tested backup, permissions and recovery plan.

### Preview file changes before an update

`8d76d44`

For configured galleries, `--plan-existing` lists blocking paths, additions and replacements with digests. Operators can identify local edits before creating an update directory. Preview and staging share file selection. Any conflict blocks the entire operation. Incomplete report output also fails.

The package includes the new [update guide](docs/UPDATING.md). Existing inspection and checkpoint receipt formats remain unchanged. Preview requires the original local 4images 1.11 ZIP and temporary space. It leaves the gallery untouched. Back up and check the database, media, extra files and configuration contents separately. Production updates remain unsupported.

Preview matched staged changes in fixtures on PHP 8.4.28, 8.5.13 and 8.6.0. Tests also covered unchanged installations, conflicts, activation and rollback. The package test exercises preview from the extracted ZIP and failed output on Linux.

### View artwork alongside its details and jump to the discussion

`0773145`

Wide screens place the image beside its information. Uploader and date precede the description and keywords. Narrow screens show the information after the viewer and its actions. Portrait, landscape and square images remain uncropped. Wide tables in descriptions scroll within their field.

When comments are visible, their count beside the title links directly to the discussion and moves keyboard focus there without JavaScript. Visitors without read permission see no shortcut. The random suggestion follows visual order when tabbing.

The update changes the detail template and gallery stylesheet in `default_960px`. Back up and reconcile local edits to both files. Database, original media and permissions are unchanged.

Chromium and Firefox exercised 60 combinations of image shape, width and palette without JavaScript. Additional checks covered keyboard traversal and, in Chromium, adjacent images, long comments and wide descriptions. Isolated HTTP tests on PHP 8.4.28, 8.5.13 and 8.6.0 included restricted discussions. Safari and screen readers were not tested in this pass.

### Give artwork more space in small categories

`b284c15`

The grid adapts to the number of images on the current page. A single work gets a large uncropped preview with its title and actions alongside on wide screens and underneath on narrow screens. Two to four works use the available columns. Four form two balanced rows on tablets. The random image remains available as a smaller suggestion. This also applies to the last page of a larger category.

The update replaces the recognized gallery stylesheet in the `default_960px` set. Back up and reconcile local CSS edits first. Database, permissions, media files and pagination are unchanged.

Thirty Chromium layout cases exercise long titles and actions. Across 72 local demo page loads, Chromium and Firefox covered light and dark at 320, 768 and 1440 pixels, including subcategories, an empty category and a subsequent page. CLI integration and rollback passed.

### Find templates and check changes before saving

`7095a90`

The ACP opens the configured template set, separates media files and filters by filename. Administrators can inspect HTML, XML, CSS, JavaScript and text even on a read-only site. English, German and Spanish labels cover empty results and unavailable files.

Direct saves now require a source comparison and backup confirmation. The editor identifies the first changed line. JavaScript adds a jump to that line. The server checks the reviewed draft and file revision again before replacing the file and verifying its contents. If another edit intervenes, copy the draft and reconcile both versions. Literal markup, whitespace, a UTF-8 BOM and consistent line endings survive the round trip.

No schema change. Separately acquired 4images 1.11 remains required. Review distribution rights before publication. See [integration guidance](docs/INTEGRATION.md) for limits and how to retain local edits.

Isolated HTTP tests covered writable and read-only installations on PHP 8.4.28, 8.5.13 and 8.6.0. Chromium, Firefox 157 and WebKitGTK 2.54 exercised the comparison at 320 and 1440 pixels with and without JavaScript. Firefox also passed keyboard activation. Safari itself remains untested.

### Preview statistics changes before applying them

`7f17611`

**Workflow.** Under System tools → Reset stats, a responsive Tabler form replaces immediate individual writes. It works without JavaScript in English, German and Spanish. Explicitly select all categories or one category by number and path. A single category excludes descendants. Inactive images count. Pending uploads and voting history remain untouched.

**Values.** Blank fields retain their values. Zero resets a value. Category views, image views, downloads and votes accept integers from 0 to 4294967295. Ratings from zero to the configured maximum accept either decimal separator and up to two decimal places. Saving now preserves fractional ratings. Ratings and vote counts remain independently editable.

**Review.** Check the scope, category and image counts, target values and actual change count per field. An unchanged selection has no apply button. Only the latest preview in the session is current, for up to 15 minutes. Changes to target records, membership or selected counters can require a new preview. Applying requires a protected form and acknowledgement of backup and scope. Integrations that posted writes directly must adopt this workflow.

**Operation and recovery.** Make a restorable database backup first. Schedule a quiet period for large or busy galleries. Applying locks both tables, compares the starting state and verifies the result. The temporary journal may use space in the PHP temporary directory. InnoDB supports transaction rollback. For MyISAM, 4cms attempts to restore and verify prior values after a caught failure. Process interruption can leave partial changes. If the result is uncertain, stop writers, compare the database with the backup and restore as needed before previewing again. Custom templates with page caching may display previous values until expiry.

**Integration and verification.** Integration preserves the original notice in `admin/stats.php` and adds two suite PHP files. No schema change is needed. Isolated MariaDB 10.11 HTTP tests cover single and global scope, missing confirmation, changed counters and membership, resubmission and forced write failures on InnoDB, MyISAM and mixed tables. A deliberately incomplete MyISAM recovery produced the warning. Chromium rendered the form and review fixture at 320 pixels in light mode and 1100 pixels in dark mode. Large gallery load tests, other browsers and distribution approval remain open.

### Find ACP categories by path and reveal them in the tree

`49283f0`

A path such as `City / Roads` distinguishes identically named categories across consecutive levels. Partial names work, and names containing a slash still match literally. Name and exact `#ID` searches remain available. The browser indexes parent relationships once when loading the tree.

**Show in tree** clears the search, opens the path and direct children, and moves keyboard focus to the selected entry. Unrelated branches return to their previous state. Administrators can see neighboring items before reordering. Reordering and deletion stay hidden while filtering. Revealing a result changes no stored data. Escape and ordinary clearing restore the previous view.

The controls are available in English, German and Spanish. The ordinary tree remains usable without JavaScript. Update the view, script and stylesheet together and refresh cached static assets if necessary. No database change is required.

Independent review found Chromium widening a requested 320-pixel window to 500 pixels. The test now measures the actual viewport. The rendered ACP fixture passed at 320 pixels in light mode and 1100 pixels in dark mode. Checks covered duplicate names, orphan categories, focus, keyboard operation and branch restoration. Isolated HTTP runs also checked the delivered view. Other browsers remain unverified for this change.

### Move between albums from the page footer

`e7463a9`

Gallery, search, ranking and image pages now link directly to visible root categories at the bottom of the page. Album pages also list direct children. A leaf links to neighboring albums and the parent. Links reuse the main menu order, language and permission checks without another database query. Empty galleries omit the directory.

Each group shows eight destinations before a native disclosure that works without JavaScript. Independent review caught the case where the current root falls beyond that limit. The disclosure now opens automatically for that root. Existing links, the return to the top and 4images attribution remain available.

Update the gallery context, footer template and compiled CSS together. Integration recognizes the previous revision. Custom templates need to include the new variables themselves. Database and media stay unchanged.

HTTP tests cover empty galleries, visible and restricted branches, a Spanish parent link and the eight and nine root boundaries. Chromium checked navigation at 320, 390, 959, 960 and 1440 pixels and followed a sibling link. Visual inspection covered light at 320 and dark at 1440 pixels. Firefox also rendered the footer at 390 pixels wide with JavaScript disabled. This was a visual check. Interaction tests ran in Chromium. Rebuilding CSS and producing two rehearsal packages gave byte-identical results for each. Publication rights remain open.

### Prepare the original 4images 1.11 archive in the browser

`46cf446`

The bilingual assistant accepts an original ZIP upload, a private server ZIP or the pinned GitHub download. It shares verification and staging with the CLI. One gallery is prepared without installing the original separately. The private record stays outside the site. A setup key and backup acknowledgement are required. Occupied destinations stay untouched. Switch the document root manually before database setup. Existing galleries keep their separate workflow. Distribution rights remain under review.

Upload and server tests covered rejection, recovery and the switch to the database form on all three runtimes. Separate Apache runs covered installation and ACP login. PHP 8.5 also fetched the live GitHub revision and verified it through the CLI. Chromium exercised upload and checked layouts at 320, 768 and 1440 pixels. Other engines remain untested. The rehearsal package passed standalone integration.

### Use the gallery appearance on script-free member pages

- The gallery and administration have independent appearance settings. Password reset and the gallery’s oversized upload notice now honor a saved Light or Dark gallery choice. A regular gallery visit mirrors it in the host-only session cookie `fourcms_gallery_palette`, scoped to the installation’s `member.php` path. It contains only the palette name, uses SameSite=Lax and adds Secure over HTTPS. Choosing System removes it.
- Without the cookie, these pages follow the operating system. This includes a direct visit after the cookie expires, until a regular gallery page restores the saved preference. A tab-only fallback stays local to that tab and can differ from the shared choice. A server or proxy that rejects an upload before PHP runs controls its own error page.
- The gallery now tracks system color changes even when its script is unavailable. Both layouts share palette definitions and the clearer dark input border. Recovery remains script-free. Update the member route, upload helper, gallery script and compiled CSS together. No database changes or feature removals. Include the preference cookie in deployment documentation. Distribution rights review remains open.
- Chromium checked opposite system and gallery settings, System changes, restoration and blocked gallery JavaScript. Other engines remain unverified. Node checked subdirectory scope, HTTPS, storage events, tab fallback and blocked cookie writes. Apache returned the styled HTTP 413 response on all three runtimes. Each run matched exactly one expected POST size warning. The PHP 8.6 development server returned its own 413 before PHP executed. All eight recognized member route inputs converged. The two rehearsal ZIPs were byte-identical and standalone integration passed. · `3d3f51f` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/theme-sync-{apache84,apache85,apache86,browser2,unit,history,distribution}.txt`

### Read and link individual gallery comments

- Image discussions now show the actual number of loaded posts. Each post has a byline, linked date, subject and full-width text. Following a date highlights the post. Existing `#comment` links still work. Long names and subjects wrap on small screens.
- Removed the nested layout tables, spacer graphic and empty column headings. Empty discussions show a localized message. When replies are allowed and posts exist, a shortcut leads to the form. Reading and posting permissions still apply separately.
- Expand a member name for account details, status and available contact links. Guests retain their name and role. Moderation actions and administrator-only IP information stay with the relevant post. The existing form, formatting and verification flow remain in place.
- The optional local demo import adds two labeled guest posts to “Gewebe aus Licht und Schatten”. Repeating it recognizes the unchanged pair. A customized discussion stops that optional step. Omit `--discussion` for subsequent catalogue imports. See the demo README for commands. Sample posts are excluded from the release package.
- Update the detail route, gallery context, both templates and built CSS together. Review custom `comment_bit.html` changes before integrating. No schema migration is needed. Distribution rights and publication approval remain open.
- Chromium checked direct links, long text and layout at 320, 390, 768 and 1440 pixels in light or dark system mode. Other engines remain unverified. HTTP tests covered empty, mixed and hidden discussions, member contact visibility, moderation links and form access. Temporary tables verified repeat imports, counter recovery and preservation of edits. All seven recognized route inputs converged. Two rehearsal archives were byte-identical and standalone integration passed. · `f2f8a70` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/discussion-{check84,check85,check86,browser,seed-check,history,distribution}.txt`

### Preview neighboring images on the detail page

- Previous and next links now show direction, title and an uncropped local thumbnail. The links stack on narrow screens. The title stays usable when a thumbnail is missing or external. Decorative previews have empty alternative text so the title is announced once.
- The viewer reuses the already filtered neighboring rows without another database query. Album covers and adjacent links share local thumbnail lookup and URL encoding. Apply the route, gallery context, detail template and built stylesheet together. No schema changes or feature removals. Distribution rights review remains open.
- The gallery navigation test follows links in both directions at 320, 768 and 1440 pixels and matches preview filenames to demo titles. HTTP tests check the text link with a missing thumbnail. The original and five recognized earlier route versions produced the same result. Rehearsal archives were byte-identical and standalone integration passed. Browser coverage is limited to Chromium. · `beae7a7` · PHP 8.4.28 / 8.5.13 / 8.6.0 · `.local/evidence/neighbors-{check84,check85,check86,browser,history,distribution}.txt`

### Browse ACP images across subcategories and switch views

- The category filter still searches the selected category by default. Include subcategories to search its entire branch. Full paths distinguish similarly named albums. Counts, other filters and pagination use the same scope.
- Switch between list and grid without losing checked images or expanded file names. The browser remembers the view when local storage and scripts are available. Browsers without CSS :has support retain the list.
- Open image creation directly from search. Missing previews have a label. File names expand on demand. Selection highlights, a live page count and an inactive delete button for an empty selection help prevent mistakes with JavaScript enabled. Selection applies to the current page only.
- Improved narrow layouts and contrast for status labels and delete actions after review. Added English, German and Spanish labels. No features removed or database changes required. Reapply the suite integration to update four recognized assets. Review local modifications before updating. Distribution rights remain under review.
- Chromium checked both views at 320, 390, 768 and 1440 pixels, system light and dark colors, selection, saved layout and operation without scripts. HTTP fixtures cover grandchildren, combined filters and pagination. Updating four files from 80e02c8 left no pending patches. Two rehearsal ZIPs were byte-identical and standalone integration with the original 4images 1.11 archive passed. Other browser engines remain unverified. · `f5ed144` · PHP 8.4.28, PHP 8.5.13, PHP 8.6.0 · `.local/evidence/media-list-` (`http84.txt`, `http85.txt`, `http86.txt`, `browser.txt`, `colors.txt`, `upgrade.txt`, `distribution.txt`)

### Find ACP categories and create children directly in the tree

- Search the loaded category tree locally by name or exact hash-prefixed ID. “Passstrassen” finds “Passstraßen” and “bogen” finds “Bögen”. Only a hash followed entirely by digits denotes an ID. Names such as “#Sommer” remain searchable.
- Matches are highlighted with their ancestor paths visible. The count excludes context-only ancestors. Escape in the input or the clear button restores previously expanded branches. Entries outside the regular hierarchy are searchable too. Without JavaScript the full tree and existing expand and collapse links remain available.
- Filtering hides reorder and delete controls because siblings or affected descendants may be absent from the visible results. Clearing restores the actions. Server permissions and confirmations are unchanged.
- The folder-plus link opens the child form directly with its parent selected and the existing initial permission defaults. Rows show IDs and the configured audience when category visibility is restricted. The label describes the category setting, not an individual access decision. On narrow screens both actions sit beside the name and the open action menu spans the row.
- The update replaces recognised view, stylesheet and script versions without schema changes. The first fresh installation rehearsal caught a missing script creation rule. The corrected package installs it when absent. Rechecking the three files after upgrading from `3b43708` found no pending changes.

The isolated `python3 -B dev/tests/category_filter.py` test covers orphan entries, branch restoration and the return of actions. Chromium exercised the local demo at 320, 390, 768 and 1440 pixels, mobile search controls in three languages and script-free operation. The 4images 1.11 packaging rehearsal produced byte-identical archives.

`5515afd` · `.local/evidence/acp-tree-*` · PHP 8.4.28 `http84.txt` · PHP 8.5.13 `http85-run2.txt` · PHP 8.6.0 `http86.txt` · Chromium `browser.txt`, `filter.txt`, `fixture.txt` · `upgrade.txt`, `distribution.txt`

### Larger demonstration gallery and compact album grids

- The local demo grows from six to 20 original geometric illustrations. The 14 additions include editable SVG sources and JPEG pairs for full views and previews. Square and panoramic images join portrait and landscape formats. The six earlier designs remain byte-identical.
- Seven root categories and six descendants exercise the two-column desktop menu, nested albums, empty states and an administrator-only category. Architektur has its own image and a populated child, Bögen und Treppen. Form und Farbe spans two pages with ten works at the default page size.
- At 320 pixels with default text sizing the album grid fits two complete previews side by side. Cards omit the repeated link to the current album. The new marker sits beside the author, leaving the full width for titles. Mixed listings retain their category links.
- The normal update ships the gallery CSS without a schema change. Demo material remains optional and outside the release package. Run `python3 -B dev/demo_gallery.py` to extend an existing local demo through the ACP importer. A second run left 20 distinct image files and 13 categories.

Chromium compared filenames and titles across both album pages against the catalogue at 320, 768 and 1440 pixels. Switching between 3, 12 and 9 images per page worked at four widths. All 40 JPEG checksums matched. Rendering the SVG sources reproduced the 28 new JPEGs byte for byte. The original archive rehearsal produced two identical ZIP files.

`f32269f` · `.local/evidence/demo-expand-*` · Chromium `navigation.txt`, `size.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `http{84,85,86}.txt` · `distribution.txt`

### Compact gallery navigation and a new footer

- Below 960 pixels, the menu, search and appearance controls share one row when JavaScript is enabled. On very narrow screens the gallery mark retains its accessible name. The expandable menu keeps the album hierarchy and existing account links in one scroll area. Without scripting the navigation stays usable in the document flow.
- Escape closes the category panel first and the mobile menu next, returning focus to the respective trigger. Clicking or focusing outside dismisses the mobile menu. Keyboard focus follows the switch between narrow and wide layouts.
- Desktop menus use two columns from seven visible top-level categories onward. Smaller galleries keep a compact list. Existing permission filtering and current-album markers are preserved.
- Footer links lead to the gallery, recent images, rankings and advanced search. Back to top focuses the gallery link in the header. RSS and administration retain their existing visibility rules. A separate credit identifies 4cms as an unofficial community extension alongside the unchanged original notice.
- Category selection and page size now have distinct action labels in English, German and Spanish. The update replaces recognised templates, language strings and local CSS and JavaScript assets. Database schema and permissions are unchanged.

With the local demo running, `node dev/tests/gallery-navigation.mjs` checks five Chromium widths, the 960-pixel transition, column threshold and focus return. Additional browser runs covered nested and empty albums, search, script-free navigation and the footer across eight pages in three languages. The original archive rehearsal produced byte-identical ZIPs. Distribution rights still require review.

`57a918b` · Chromium `.local/evidence/nav2-{regression,browser,search,footer}.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/nav3-http{84,85,86}.txt` · `.local/evidence/nav3-distribution.txt`

### Direct highlight selection and standalone gallery notices

- Visitors can select any of up to six homepage previews directly. Each marker has an accessible name containing its position and image title. An elongated marker and `aria-current` identify the selection. Arrows and live announcements remain available. The first image stays linked without JavaScript.
- The tablet caption column reserves room for all six targets and both arrows, keeping the controls clear of landscape images.
- Password recovery and oversized upload notices now use the gallery palette, system typography and a narrow layout that wraps long text. Password fields and the submit button fill the available width. This revision initially followed system colors. The later appearance update above adds the saved gallery choice. Recovery remains script-free.
- The update replaces recognised CSS and JavaScript versions without database changes. Chromium exercised selection, Enter activation and spacing at six widths from 320 to 1440 pixels. Standalone checks used a real invalid-link response and simulated form and upload layouts at four widths in both colour schemes. Isolated PHP runs during development covered setup and recovery. The final packaging rehearsal with 4images 1.11 produced byte-identical archives.

`9d709c0` / `c3df7ae` · Chromium `.local/evidence/standalone-browser.txt`, `.local/evidence/picker-browser.txt` · PHP 8.4.28 / 8.5.13 / 8.6.0 `.local/evidence/standalone-http*.txt` · `.local/evidence/picker-distribution.txt`

### Shared error pages and a wider Lightbox

2026-12-03 · `e365571`

- The suite error template now uses the shared gallery header, one search control and a localized browser title. Visitors can return to the gallery, open advanced search or sign in. Signed-in visitors retain account tools. Category and page-size controls remain available.
- Saved images use the full content width. The page-size selector sits above populated results. Account tools and the optional random preview follow them. Guests see the sign-in form directly. ZIP downloads, removal and the confirmation for clearing the collection retain their existing permissions and actions.
- Account, profile, contributor and Lightbox headings now follow the gallery typography. The fixed 960-pixel error table and duplicate header are gone from `default_960px`.
- Apply the templates, shared context and built stylesheet together. Compare customized templates before updating. No schema change is required. Existing response codes remain unchanged, including HTTP 403 for the tested denied upload and HTTP 200 for the guest profile-edit notice.
- The read-only installation and recovery fixtures passed on PHP 8.4.28, 8.5.13 and 8.6.0. Chromium covered guest layouts from 320 to 1440 pixels, keyboard navigation and saved or hidden Lightbox entries. The local rehearsal reproduced the ZIP with 296 payload files plus its manifest and integrated it with the original 1.11 archive. Distribution review remains open.

### Rankings, album covers and account access

2026-12-03 · `63a9002`, `5a7c40e`

- The public Top images page now uses the shared header with a single search control. Visitors can link to the ten leading images by views, rating, votes or downloads and narrow the list to one category. Cards show position, preview, author and album. Ratings and votes appear together. Missing or inaccessible selections stay empty. The classic template keeps its original route.
- The popular section on the home page still requires at least one view. Ties now follow the ranking order by name and then image ID. Rankings apply visibility before the ten-item limit and bypass the older page cache so a changed permission takes effect on the next request.
- Category cards can show a cropped local preview from the album itself or a visible descendant. The gallery checks up to four candidates per eligible category in batches. If none works, the card stays text-only. Original files and the random-image setting are unchanged.
- Guests can open registration from the shared header. The home page groups account access and online activity in expandable sections, retaining the server’s visibility rules and links.
- Apply the updated routes, templates, helpers and built assets together. Review differences in customized templates before updating. No database change is required. The package remains a local rehearsal pending distribution review.
- Chromium covered desktop and mobile layouts, keyboard navigation and category selection without JavaScript. The isolated HTTP and recovery tests passed on PHP 8.4.28, 8.5.13 and 8.6.0. All ten known inputs for the two revised home and category transformations produced the expected checksums.
- With JavaScript enabled, the gallery menu collapses below 960 CSS pixels. Sign-in and registration stay grouped, and keyboard focus follows the menu when the layout changes. Chromium covered both 959 and 960 pixels. The local rehearsal for `5a7c40e` reproduced a ZIP containing 294 payload files and a manifest and integrated it with the original 1.11 archive.

### Featured images and filters in the public gallery

2026-12-03 · `4e7acab`, `90714f5`, `62bc126`

- The home page opens with a random image when enabled. Visitors can step through up to six distinct previews drawn from images they can already see. The controls stay in place across different caption lengths, announce the position and title, and never advance automatically. With one image or JavaScript disabled, the original linked preview remains usable.
- A shortcut strip leads to available sections and advanced search. Search results use the full width. Visitors can change page size above the grid and reopen populated filters in place. The existing edit URL remains available. The ‘New images’ page has its own localized title. Account, category and random image tools follow the results.
- Portrait and landscape thumbnails share aligned frames. The image remains visible in full. Native selection arrows are visible again. Apply the route patches, templates and built assets together, then refresh cached assets. No schema change is needed.
- Chromium checked preview navigation and layout from 320 to 1440 pixels. Firefox screenshots covered 390 and 1440 pixels. Search checks included keyboard paging, filter restoration and submission without JavaScript. PHP 8.4.28, 8.5.13 and 8.6.0 passed the read-only installation and recovery fixtures. The local package rehearsal reproduced the ZIP and integrated it with 4images 1.11. Public redistribution and broader accessibility checks remain open.
- The recovery test now counts messages created during its own checks. Each run found one earlier fixture message. The test separately verifies rejection and absence of new mail. The ACP appearance test also covers Escape and keyboard focus across layout changes.

### One task sidebar for administration

2026-12-03 · `0315c49`

- The desktop ACP keeps one scrollable sidebar beside the workspace. Direct links expand the relevant group. Library separates category and image tools. This replaces the horizontal flyout and keeps settings links in the same navigation.
- Below 980 CSS pixels the menu folds into the page. Escape returns focus to its trigger. The trigger stays available during a resize until focus reaches the desktop navigation. Native disclosures keep links usable without JavaScript.
- Chromium covered widths from 320 to 1440 pixels, both sides of the breakpoint, keyboard use, light and dark appearances and a direct link with scripting disabled. HTTP fixtures passed separately on PHP 8.4.28, 8.5.13 and 8.6.0.
- Apply the shell, CSS and script together and refresh cached assets. Routes and stored data are unchanged. Other browsers and assistive technology still need release checks.

### Image viewer on public detail pages

2026-12-03 · `73dd803`

- The `default_960px` detail page places the image, authorized actions and links to previous and next images when available in one viewer. On wide screens, image information and the comment section, when visible, sit side by side. Narrow screens stack them in reading order.
- Search uses the shared gallery header. The optional random image and expandable account panel follow the image information and comments. The saved Lightbox collection, downloads, postcards, ratings, moderation and comment submission retain their existing routes and access conditions.
- Chromium checked landscape layouts at five widths from 320 to 1440 px, uncropped portrait images at 320 and 1440 px, System light and dark, keyboard navigation to an adjacent image and keyboard access to search and the account panel. HTTP fixtures exercised details, permission checks, availability of permitted media actions, voting and comment validation on PHP 8.4.28, 8.5.13 and 8.6.0.

### Album-first public category pages

2026-12-03 · `c69a7ff`

- The `default_960px` category page places nested albums above the image grid and uses the full gallery width for images. The page-size control sits above the grid when images are listed. Empty albums show their existing message below any subcategories.
- Category pages use the shared header search. The category selector and expandable account panel are below the gallery content. When available, the random image appears below the image grid. Authorized uploads, localized pagination and feeds retain their existing conditions.
- Chromium checked layouts from 320 to 1440 px, System light and dark, keyboard access to search and account controls, and nested and empty albums. The HTTP fixture covered visible and restricted categories, pagination, language, upload visibility and feeds on PHP 8.4.28, 8.5.13 and 8.6.0.

### Category workspace in the ACP

2026-12-03 · `a3b29a4`

- Replaced individual category cards with a compact tree. A category name opens its editor. The row actions provide subcategory creation, gallery view, sibling ordering and the existing deletion preview.
- Grouped the editor by name and description, placement and permissions. When JavaScript is available, the position selector shows positions under the selected parent and restores each parent's previous selection when you switch back. Changing the parent in the editor preserves the selected permissions. The server still validates the parent, position and permissions on save.
- Chromium checked the tree at 320, 390, 768 and 1440 px and the editor at 320, 390 and 1440 px. The browser check covered keyboard controls, System theme, position restoration and availability of position choices without JavaScript. The writable HTTP fixtures passed on PHP 8.4.28, 8.5.13 and 8.6.0, including category creation, moves, permissions and verified deletion.

### Gallery discovery and compact ACP navigation

2026-12-03 · `58b0467`, `2f570f5`, `1f294d9`

- Reordered the `default_960px` home page around an optional featured image, quick paths to categories and advanced search, popular and recent images, then the category catalogue. On desktop, the featured image has its own area beside the title and metadata. Narrow layouts stack them in reading order. Popular images appear only when permitted, published images have recorded views. The home page preserves complete images inside consistent preview frames, including sparse rankings, and keeps quick search in the header.
- Consolidated ACP navigation into a compact task bar with Library, Moderation, Users, Settings, and System tools, with a Plugins menu when plugin links are available. Menus open inline on small screens. Settings retain their section controls above the form. Both surfaces retain the System, Light and Dark options.
- Chromium checked the gallery at widths from 320 to 1440 px and the ACP at widths from 320 to 1440 px, including keyboard navigation and deep links in the ACP. The HTTP fixture on PHP 8.4.28, 8.5.13 and 8.6.0 covered empty and restricted gallery states, section order and existing ACP routes. The wider design pass for individual ACP workflows and gallery pages remains open.

### Upgrade and restore rehearsal for an installed 4images 1.11 gallery

2026-12-03 · `d7cf43b`

- Added an isolated HTTP rehearsal for the file-based upgrade with an original schema, existing images and thumbnails, and an existing administrator. On PHP 8.4.28, 8.5.13 and 8.6.0, the test verified the existing configuration and schema, signed in twice from fresh sessions and confirmed the transition from MD5 to Argon2id.
- The test also restored damaged and missing media from the paired backup, rolled back the managed files and restored the original SQL dump into a separate recovery schema. The original public gallery and administrator login passed HTTP checks against that schema. Plan rollback with the pre-upgrade database and media backup together, particularly after 4cms has written data.

### Pinned GitHub source for a fresh installation

2026-12-03 · `a75d737`

- Added `--from-github` for fresh integration from the official 4images 1.11 commit. The optional PHP cURL path limits the HTTPS transfer and checks every archive path, entry type and content digest against the vendor ZIP inventory before extraction. It records the commit and inventory digest in the integration receipt. The local ZIP option still checks the exact archive SHA-256. [Integration guide](docs/INTEGRATION.md)
- The actual GitHub download produced the same file tree and patch plan as the verified local ZIP. Offline archive validation ran on PHP 8.4.28 and 8.6.0. The PHP 8.5.13 integration suite also rejected a path outside the allowed tree, a symbolic-link entry and changed bytes of the same size. The separate installed-gallery path has its own upgrade and restore rehearsal.

### Fresh 4cms setup from the original 4images 1.11 ZIP

2026-12-03 · `5a8a75b`

- Narrowed the supported installation path to a fresh gallery created from the separately supplied, verified 4images 1.11 archive. The integration extracts the archive into one private staging tree and publishes that tree for browser setup. Migration 001 has been removed from the rehearsal package and kept in the source checkout as local development work. [Installation guide](docs/INSTALLATION.md)
- Enlarged the home page's featured image, kept the complete image visible, and removed the outer panel around the introduction. The featured picture now has more room beside the gallery title on desktop and fits the available width on mobile. Chromium verified width, image and theme behaviour from 320 to 1440 px.

### Managed-file activation and rollback for an existing gallery

2026-12-03 · `694d453`

- Added `--activate-existing` and `--rollback-existing` for a gallery in a maintenance window. Both commands validate the source and artifact pair under an exclusive lock, process files still in the starting state for that direction, and verify the resulting file inventory. Running the same command again after a verified completion reports zero changed files. [Integration guide](docs/INTEGRATION.md#activate-or-roll-back-the-managed-files)
- Replacements retain the recorded Unix mode and numeric owner and group. New checkpoints record those attributes for additions. Before deleting an added file, rollback checks that its bytes and metadata still match. A hard-link probe confirms that directories with pending writes share the mount of the private artifact directory. Each managed file is published atomically. Legacy checkpoints remain readable. Write commands involving additions require the recorded addition metadata.
- CLI regression tests on PHP 8.4.28, 8.5.13 and 8.6.0 resumed a mixed update, tested concurrent activation and rolled back the resulting files to their prior hashes and modes. A separate Linux test rejected distinct bind mounts on the same device before changing the gallery files. Configuration, media and custom templates stayed intact. The commands cover managed files. Database, configuration and media migration, website acceptance and production cutover still require separate verification.

### Read-only diagnosis of interrupted file updates

2026-12-03 · `87ff604`

- Added `--inspect-recovery` for an existing staging result and its file checkpoint. It verifies the source identity, original archive, current suite file tree, both receipts and all staged and backed-up bytes. It reconstructs the inspected pre-update file state and checks the complete planned change set when that state matches the saved snapshot. [Integration guide](docs/INTEGRATION.md#inspect-an-interrupted-file-update)
- The JSON report distinguishes files that match the original or staged bytes, unexpected states and metadata conflicts on replacements. It also flags drift in the remaining inspected file state. The command leaves the inspected site and update artifacts untouched. Configuration contents, database, media and untracked paths remain outside the inspection.
- Regression tests on PHP 8.4.28, 8.5.13 and 8.6.0 covered original, partially copied and fully copied states, exact recovery in the disposable fixture, unknown file bytes, changed mode, unrelated file drift, a moved source, corrupted backup bytes, duplicate JSON keys and a change omitted from both receipts. The active demo's artifact pair verified with zero changes. This revision added the diagnostic step before the subsequent write commands.

### Backup of managed files before an existing-gallery update

2026-12-03 · `b15f4a5`

- Added `--checkpoint-existing` and `--verify-checkpoint`. The commands recheck the pre-update source and the staged payload, then verify or create the associated private checkpoint. Its receipt ties it to the staged receipt and records exact original file hashes, modes and numeric owners and groups for replacements. Intended additions have no original copy. [Integration guide](docs/INTEGRATION.md#create-and-verify-a-file-checkpoint-before-activation)
- Checkpoint creation and staging share a lock. Artifact publication verifies the stored files and synchronizes them and their directories before a same-filesystem rename. It then synchronizes the publication directory and its parents. Existing checkpoint bytes are preserved if a source, payload or backup no longer verifies. Configuration, media and database backups remain separate.
- CLI regression tests passed on PHP 8.4.28, 8.5.13 and 8.6.0. After copying the payload, the test fixture restored the backed-up bytes and modes and removed added files. It checked the full file inventory against the initial one and verified the checkpoint again. It also covered concurrent checkpoint creation, altered backup bytes, source mode changes and a modified staged payload. The current demo had zero file changes. This revision added checkpoint verification for the pre-update state.

### Private staging for existing-gallery file changes

2026-12-03 · `c9de4e1`

- Added `--stage-existing SITE NAME` and `--verify-existing SITE NAME`. A conflict-free configured gallery can produce a private payload of files to add or replace. Each operation records the checked starting state and the expected target digest. Previously removed setup files covered by the preflight stay absent. Configuration contents, additional templates, media and the database are outside the payload. [Integration guide](docs/INTEGRATION.md#stage-and-verify-existing-site-file-changes)
- The receipt binds the payload to the original archive, expected suite tree, source directory and inspected file state. Verification recomputes the plan and checks the entire payload. Equivalent concurrent requests reuse one result. Unrecognized or changed files within the preflight scope, a different source directory and a modified payload prevent reuse while preserving the previous result.
- Regression tests on PHP 8.4.28, 8.5.13 and 8.6.0 covered a synthetic original with a readable placeholder configuration, an earlier file state listed in the fixture manifest, an already-current site, concurrent requests, stale state and payload changes. Copying the payload in the disposable test fixture preserved its configuration, custom template, media and missing setup files. The active demo produced a receipt and an empty payload directory. Live activation and automated recovery remain open.

### Read-only file preflight for existing galleries

2026-12-03 · `4f4270d`

- Added `--inspect-existing SITE_DIRECTORY` to the [local integration command](docs/INTEGRATION.md#file-preflight-for-an-existing-gallery). It compares known files with the verified 4images archive, the suite output and exact input digests from the patch manifests. A single JSON report lists the file states and identifies the verified original and expected tree. Conflicts return a nonzero exit status.
- With a readable regular configuration file, the report accounts for installer and update scripts, documentation and default SQL templates removed as described in the original setup instructions. Missing required originals, unknown contents, symbolic links and unreadable paths are flagged. The report lists excluded paths and reads no media or configuration contents. The existing site is left untouched.
- The integration regression suite passed on PHP 8.4.28, 8.5.13 and 8.6.0 with original and integrated trees, a synthetic earlier file state listed in the fixture manifest, post-setup removals, local edits, missing required files and invalid links. It also checked that a temporary directory inside the site is rejected. The active local demo passed the file preflight. Existing installations still need a verified backup and tested migration and recovery procedures before an update can be applied.

### Nested category navigation in the gallery header

2026-12-03 · `3bdd3bb`

- Added a category disclosure to the shared gallery header in `default_960px`. Album branches open on demand and show a link to the album represented by the branch, along with its visible children. When the menu opens on a category page, the current album is marked and its ancestors are expanded. Links retain the active language and session context.
- The tree uses the existing category order and category permissions, with no additional database query. It shows branches whose ancestors are visible. A direct category URL continues to use the existing access rules. The header omits the disclosure when there are no visible categories.
- With JavaScript, opening search closes categories and vice versa. A click or focus change outside closes either panel. Escape closes the active panel and returns focus to its trigger. On narrow screens the category tree expands within the navigation. The links and nested disclosures remain usable without JavaScript.
- Isolated HTTP runs on PHP 8.4.28, 8.5.13 and 8.6.0 verified nesting, inherited visibility, administrator access, language and current category. Chromium verified keyboard paths at 320, 390, 749, 861 and 1440 px, interaction with quick search, an empty nested album, and navigating with JavaScript disabled.

### Gallery header search and nested demo catalogue

2026-12-03 · `c380314` · Fresh integration `6317111` · Demo catalogue `04b40bc`

- Moved the public quick search into a header disclosure available on gallery pages that use the shared header. It opens from a search icon, focuses the input on keyboard opening and returns focus to the icon on Escape. Advanced search remains linked inside the disclosure. At narrower widths the navigation collapses sooner, keeping it clear of the header tools.
- The demo now has six minimalist geometric illustrations and nine categories in total. The public hierarchy includes siblings, three levels and a visibly empty album below a parent category. Another example is restricted to administrators. The loader updates the previous demo images only when the stored bytes match the recorded predecessor checksums. Existing IDs and captions stay associated with their images.
- Chromium exercised the quick search, popup dimensions, actual search results and keyboard access at 320, 390, 749 and 1440 px. The local HTTP checks confirmed the nested empty album and the different guest and administrator views.

### Deterministic local package rehearsal

2026-12-03 · `d8b10c8` · Packaged installer and documentation checks `0fd7dc7`

- The local builder reads an explicit file list and its regular Git blobs from a pinned suite commit. It checks the complete patch dependency set and local documentation link targets and creates a byte-reproducible ZIP. The checksum manifest records each payload file, its role, the source commit and the separate original archive. Rights review is marked pending per file.
- The archive includes a dedicated bilingual entry point, both full change logs, the original-integration scripts, built assets, notices and Migration 001. It omits the original ZIP, integrated gallery, local configuration, logs and demo catalogue. The builder stays bound to the suite checkout even when invoked with a foreign Git context.
- An independently extracted rehearsal integrates the original archive and matches the full source-commit integration plan, including file hashes. The HTTP fixture supports a verified rehearsal ZIP as its source and starts in a fresh isolated database and web container. Public packaging and distribution remain subject to release review. [Distribution guide](docs/DISTRIBUTION.md)

### Reproducible file integration from the original archive

2026-12-03 · `a21216c`

- Added an independent PHP command that checks the pinned ZIP and its members, computes the complete patch result in private staging, verifies the files and publishes a new, named integration under `.local/integrations`. The output contains the runnable `site` and a sibling JSON receipt with the archive checksum, patch plan and final file inventory.
- Planning leaves project storage untouched. A repeated apply verifies and reuses an equivalent result. Conflicting existing targets remain in place. The command serializes cooperating writers in the private integration directory. It leaves the running gallery, database and Compose credentials alone. Use the existing browser setup after staging the new site. [Integration guide](docs/INTEGRATION.md)
- PHP 8.4.28, 8.5.13 and 8.6.0 produced identical receipts and passed verification. Regression coverage includes simultaneous same-target runs, a modified asset referenced by the manifest, modified outputs, an existing empty directory, a dangling symlink and preservation of the development baseline. The HTTP installer and the migration rehearsal used the new staging path on PHP 8.5.13. In-place modernization, updates and release packaging remain open.

### Gallery spotlight and reusable demo catalogue

2026-12-03 · `46471ab` · Demo catalogue `fafe996`

- The public home page in `default_960px` starts with a spotlight drawn from the existing permission-filtered random image selection. Searching, new images and categories follow in reading order. Account controls and online activity remain accessible below the gallery content. The spotlight shows existing thumbnails without cropping portrait or landscape images and is omitted when no eligible image exists.
- The gallery uses cool blue surfaces and amber accents. The new image grid uses the available width, and search and appearance controls have stronger input borders. The gallery retains its separate System, Light and Dark settings and its local Flowbite build. AnkerGames informed the page structure and CrozzTube informs the visual direction.
- The [development sample catalogue](dev/demo-gallery/README.md) includes four original generated JPEGs, their matching thumbnails and four categories, one of which is empty. The local loader verifies asset checksums and the Compose mount, takes the existing database category lock while creating categories, and registers the images through the separately locked ACP importer. A second run reused the four existing images without duplicates or file overwrites. The development sample requires separate release review.
- HTTP checks under PHP 8.4.28, 8.5.13 and 8.6.0 verified the empty home page, hide/show permissions, the populated spotlight, and the placement of new images before account controls. Chromium exercised populated media, the empty album, keyboard navigation, search and appearance modes at widths from 320 to 1920 px. The search-field border measures 3.75:1 in Light and 3.64:1 in Dark against its field surface.

### Unified ACP navigation and settings layout

2026-12-03 · `c473ae7`

- The seven settings sections now use the single administration navigation. It opens the current group, marks the active section and allows at most one open group at a time in browsers that support native accordion grouping. Template editing, database backup, statistics reset and PHP information are grouped under System tools.
- Settings now use the full content column. On wide screens related form groups sit side by side, with a single column on narrow screens. The page heading identifies the current section. Dark mode uses blue-toned field backgrounds, and longer values such as the administration email have more room.
- Existing direct links remain valid. Settings sections survive the ACP entry redirect and a fresh sign-in, including links that omit the default action. The existing per-section save flow and original field inventory passed the settings HTTP checks on PHP 8.4.28, 8.5.13 and 8.6.0. Chromium exercised direct sign-in continuation, keyboard section links, the mobile menu and System, Light and Dark at 320, 390, 768, 1440 and 1920 px.

### Protected browser setup for a fresh gallery

2026-12-03 · `617028c`

- Replaced the classic setup form with a native Tabler wizard in English and German. It provides access, settings, review and completion screens, with System, Light and Dark themes. The review groups database, gallery and administrator details and shows the system checks. Gallery name, optional canonical address and time zone can be set during installation. A configured gallery address now retains the current administration directory in ACP redirects.
- Setup requires an operator-provisioned key outside the web root and HTTPS on normal hosting. A short-lived setup session, CSRF check and single-use review protect confirmation. Review validates the database connection and checks that the table prefix is unused. It leaves gallery files and the database schema untouched. Passwords are re-entered as needed and are kept out of the review, session and HTML. The original licence must be accepted.
- The wizard verifies the pinned schema, creates fifteen Unicode tables and seeds the first administrator directly with Argon2id. Site and database locks coordinate concurrent setup requests. Activation follows verification of the table set, engines, collation, indexes, selected settings and administrator account. Automatic activation publishes a mode `0600` configuration from private same-mount staging. The manual path serves a single attachment directly after confirmation, including on read-only hosting. A failed schema write can leave inactive tables for diagnosis. See the [installation guide](docs/INSTALLATION.md).
- With MariaDB 10.11.19, the complete HTTP fixture passed on PHP 8.5.13 for writable and read-only hosting. Focused setup and first ACP login passed on PHP 8.4.28 and 8.6.0 with the manual attachment. The checks include invalid access, CSRF, a rotated key, stale confirmation, an occupied prefix, conflicting configuration, both locks and an induced partial schema failure. Chromium checked rendered HTTP setup screens at 320, 390 and 1440 px in System, Light and Dark. Browser integration of the original archive, upgrades, in-place modernization and repair remain open.

### Account deletion in the ACP

2026-12-03 · `17885c1` · account checks on concurrent writes `9d94707`

- The existing user route previews deletion of up to 100 selected accounts in Tabler. It shows published images, pending submissions, authored comments, comments and postcards on affected photos, memberships, Lightboxes and SQL sessions. The default transfers images and comments to Guest, retaining the comment display names. If images are deleted, their comments, postcards and Lightbox references are removed as well. The other comment choice applies to comments on surviving images. The active administrator cannot delete their own account.
- POST, CSRF and a one-time administrator-session confirmation bind the exact account selection and reviewed data, including stable SQL session IDs. New SQL sessions for selected local accounts or changes to the reviewed state require renewed review. The writer rechecks the submitting administrator under the database locks. With site-wide external user integration enabled, the account record, SQL sessions and session variables are preserved. The writer still removes the local memberships, exclusive personal groups, grants and owned Lightboxes. The selected options control changes to local images and comments. An external integration was not available for end-to-end testing.
- The database step removes memberships, exclusive personal groups, saved lists and SQL sessions tied to local accounts. Shared personal groups retain the memberships and permissions of surviving users. Published image deletion also updates the search index and surviving comment counters. Pending image IDs are handled separately. Signed-in uploads, comments, SQL session writes and initial Lightbox creation check the account at the relevant database or locking boundary so a request in flight cannot use a deleted account ID for those writes.
- The operation verifies database updates under the common category advisory lock and `LOCK TABLES`. After a handled database failure, the writer attempts reverse-order compensation and reports whether restoration of rows, counters and Lightboxes was verified. Cleanup of eligible managed files begins after verified database updates and preserves shared files. A read-only filesystem or uncertain file identity can leave files for manual review after the records have been deleted. After a process interruption or failed restoration, reconcile the database and media against the paired backup before retrying or cleaning up.
- Private HTTP fixtures on PHP 8.4.28, 8.5.13 and 8.6.0 verified keep and delete options, single and bulk selection, stale confirmations, rejection of sign-in after removal, rollback after a forced account delete failure, shared files, ownership transfer and independent pending rows. PHP 8.5.13 exercised actual removal on a writable fixture. PHP 8.4.28 and 8.6.0 verified cleanup notices with a read-only mount. Chromium checked rendered confirmation and receipt in System, Light and Dark at 320, 390 and 1440 px.

### Group administration and category permissions

2026-12-03 · `9e9de90` · category policy and cache changes `1891f01`

- The existing group management route uses Tabler for creating, renaming and deleting groups, editing a user's membership of a selected group, and granting group or personal rights for a selected category. Memberships can start immediately or on a date and can expire or run without an end date. Distinct existing periods are shown and require explicit confirmation before replacement or removal. A replacement applies the chosen period to the existing rows and preserves their multiplicity.
- The category form shows the permissions controlled by groups for that category. It combines grants across existing ACL rows and preserves stored permissions that are inactive under the current category policy. A change affects only the selected category and group. Both the ACP and the gallery account for the full ancestry when determining category visibility, independent of category sort order. Permission-sensitive category summaries, dropdowns and page caches use a new namespace. Legacy templates bypass the affected list and feed caches for users whose permissions can depend on groups.
- Viewing personal permissions leaves the database untouched. A first grant can create a personal group and permanent membership after checking for ambiguous ownership and same-name remnants. Ordinary group actions apply only to ordinary groups. The group and account writers reject newly allocated IDs that already have orphaned ACL rows or memberships, and retain those prior rows for inspection.
- Protected writes use POST and CSRF. Existing groups, memberships and permission forms bind the selected scope and reviewed state to the administrator session. Deletion confirms memberships and ACL rows, deletes those dependencies before the group, and verifies the result. The shared category advisory lock and `LOCK TABLES` coordinate with media and account workflows. Tests reproduced a rejected deletion and verified restoration of duplicate rows. A process interruption or failed restoration can require reconciliation of the affected group, membership and ACL rows against a backup.
- Targeted private HTTP fixtures on PHP 8.4.28, 8.5.13 and 8.6.0 verified updates, stale requests, group and personal rights, nested inheritance, revocation on the public gallery, dropdown cache bypass in the stock `default` template with file caching enabled, and recovery after write failures. The tests cover the affected gallery paths in these fixtures. PHP 8.5.13 completed a writable installer regression run. Chromium checked membership and permission forms in System, Light and Dark at 320, 390 and 1440 px. At that revision, user account deletion still used its classic route.

### Account forms in the ACP

2026-12-03 · `13f65ff`

- The existing add and edit routes now use Tabler. Create one to ten accounts per batch. Profile and privacy controls and editable dates have dedicated expandable sections. Configured text, textarea and radio fields backed by existing account columns remain available. Field feedback preserves submitted values except passwords. A blank edit password keeps the existing Argon2id or legacy hash.
- Writes require an authenticated administrator, POST and CSRF. Edits compare a session-specific revision with current account data. Date entry uses the PHP display timezone and retains untouched timestamps, including last activity recorded during editing. New ambiguous or nonexistent local times are rejected. The last administrator remains protected from demotion. External account integrations retain responsibility for their own accounts.
- The writer checks submitted names and addresses for duplicates using the account collation before creating the batch. New or renamed account names fit the 100-character personal-group field. An account creation verifies the user, personal group and membership under table locks. A failed row is compensated where possible and the result reports the number of confirmed creations. A rename keeps the existing personal group ID, membership and permissions if the group can be identified unambiguously, including groups carrying a historical account name. Renames with ambiguous personal groups report a conflict.
- Activating a pending account rotates the former activation key. A pending email address change also rotates that key. The existing administrator activation link still opens the form. In administrator activation mode, the selected notification is sent to the stored address after verifying activation of a pending account. A mail transport failure is reported separately.
- Focused HTTP fixtures on PHP 8.4.28, 8.5.13 and 8.6.0 verified batch validation, password creation and changes, stale edits, date handling, group membership and permissions, activation mail and transport failure, and compensation for rejected writes. PHP 8.5.13 repeated the flow with the fixture user table converted to MyISAM. A separate PHP 8.5.13 fixture verified creation and editing of two configured additional fields. Chromium checked rendered add and edit forms at 320, 390 and 1440 px in System, Light and Dark. Writes require `LOCK TABLES`. An abrupt interruption can require reconciliation of account, group and membership rows. The concurrent classic public registration path and the entire classic account deletion flow remain outside this verification.

### User directory in the ACP

2026-12-03 · `a4d1f56`

- The existing user management route opens a Tabler directory with accounts immediately visible. Search by name, email and role. Expand the date and sorting controls to filter registration and last activity, choose the order and set the page size from 1 to 100. Ordering uses the account ID to break ties. Profile, account edit, permissions, group assignment and individual and bulk deletion confirmation remain available. External account integrations retain their existing restrictions on profile links and editing.
- Search sends filter values by CSRF-protected POST. Page links and the return route for filtered results carry an opaque search reference. A session remembers up to eight searches for up to 30 minutes. An expired or unavailable search asks the administrator to start again. Legacy search POSTs map their page-start values to the corresponding results page.
- The existing deletion confirmation remains in use. The handoff checks account ID format and range and removes duplicates. The final request requires POST, CSRF and explicit `0` or `1` choices about images and comments. At that revision, the account creation and edit forms, group management, and deletion of accounts and associated data used classic paths.
- Focused HTTP fixtures on PHP 8.4.28, 8.5.13 and 8.6.0 verified authentication, literal search, date bounds, stable paging, opaque URLs, feedback for an unknown search reference, confirmation and rejection of invalid write requests. The installer regression suite completed on PHP 8.5.13 with a writable fixture. Chromium checked rendered directory markup, keyboard selection and System, Light and Dark at 320, 390 and 1440 px. The account fixtures verify the handoff and request guards without executing account deletion.

### Automatic image resizing in the ACP

2026-12-03 · `1b529e2`

- The Tabler resizer previews originals or thumbnails from the published-image records by category. It shows current and target dimensions, with options for proportional fit within both bounds, fixed width, fixed height and quality. Dimensions accept 1 to 8192 pixels and quality accepts 0 to 100. The resizer skips files that would stay the same size or grow. Operators select up to 50 eligible files per batch. Only local GIF, JPEG and PNG files are eligible. Shared files and external or path references are excluded.
- POST, CSRF and a one-time administrator-session ticket bind the chosen files, their SHA-256 identities and the previewed dimensions. The server checks references and file state again under the shared category and database locks. Proportional resizing respects both bounds used in the review. The verified output atomically replaces the file at its existing path.
- Before a replacement, the tool writes a byte-for-byte recovery copy and a private manifest with image and category IDs, file type, restore path, UTC creation time and the original and resized digests. Recovery requires an existing writable private directory outside the application and document roots and public aliases. Set the PHP constant `FOURCMS_RESIZE_BACKUP_DIR` to use an existing directory other than the default `fourcms-resize-backups` beside the document root. The result gives the local recovery path. Recovery copies remain on disk for operator-controlled retention.
- The resizer and thumbnailer share private conversion and output checks, with bounds of 64 MiB per file, 64 million source pixels and 16 million output pixels. The resizer counts all frames of an animated GIF against these pixel limits. Configured ImageMagick can preserve animated GIFs within the converter limits. The resizer verifies the number of frames. GD and NetPBM skip animated GIFs in the resizer, while the thumbnailer continues to generate a single preview frame.
- Disposable HTTP fixtures verified exact 3 × 2 output from 6 × 2 bounds, one-time confirmation, stale sources, newly shared aliases and unchanged database paths. PHP 8.5.13 exercised writable GD replacement of a PNG original and a PNG thumbnail, a blocked atomic rename, cleanup, backup digests and HTTP protection of recovery copies. PHP 8.4.28 and 8.6.0 exercised the read-only path. A separate ImageMagick host test preserved both GIF frames and their distinct delays. Chromium checked rendered review and result pages and System, Light and Dark at 320, 390 and 1440 px.

### Automatic thumbnails in the ACP

2026-12-03 · `efa1913`

- The Tabler thumbnailer checks published-image records in all categories or a selected category. Each preview offers up to 50 eligible images and up to the same number of skipped rows. The default is ten of each. Each preview separates local GIF, JPEG and PNG images ready for generation from existing thumbnails, file references and unavailable sources. Administrators can select individual rows or all offered rows and choose proportional size, fixed width or fixed height from 1 to 8192 pixels and quality from 0 to 100. GD uses fixed PNG compression and GIF encoding without a quality argument. NetPBM applies quality to JPEG. Preview selection defaults to no rows selected.
- Generation uses POST, CSRF and a one-time administrator-session ticket. Before processing, it rechecks the selected source's SHA-256 digest, category and thumbnail state. Source files use a private working copy. Limits cover 64 MiB and 64 million header-declared source pixels, 16 million output pixels and 64 MiB of output, plus a PHP memory estimate before conversion. Remote and site-relative source references are skipped.
- GD checks the encoder result. The configured ImageMagick and NetPBM executables receive arguments without a command shell. External invocations have exit and output-size checks and a 15-second deadline per process. NetPBM uses a 256 MiB limit for its first intermediate and 64 MiB for subsequent stages. ImageMagick also receives pixel cache and thread limits. Animated input yields one thumbnail frame. The writer confirms the expected raster format and exact output dimensions before publishing.
- Thumbnails publish to a collision-safe filename under the shared category lock. The database row is checked after writing. A verified rejection cleans up the generated file, while an uncertain result asks the administrator to reconcile the record and files. Published media, existing thumbnail files and remote or site-relative thumbnail references are preserved. A missing ordinary local thumbnail can be replaced.
- Disposable HTTP fixtures exercised selection, CSRF, changed sources, invalid images, zero dimensions and oversized files. PHP 8.4.28 and 8.6.0 checked read-only handling. Writable PHP 8.5.13 verified GD generation of a 1-by-1 PNG and file cleanup after a blocked update. Separate host tests exercised ImageMagick and NetPBM on PNG, JPEG and animated GIF, checked single-frame output and rejected a converter that created a file before reporting failure. Chromium checked rendered pages, keyboard selection and System, Light and Dark at widths from 320 to 1440 px.

### Register server media in the ACP

2026-12-03 · `a65766f`

- The Tabler import scans existing category directories with an option to include subcategories. It lists up to 50 eligible files and up to 50 other results per scan. It distinguishes available, registered, unsupported and unreadable files. Eligible entries can be selected individually and given an image title before submission.
- The basic import registers the selected existing files in their current categories. It creates active entries with comments enabled, assigns ownership to the signed-in administrator and can attach an existing verified thumbnail with the same filename stem. Source media and thumbnails stay in place. The advanced tools for root-directory imports, moving and resizing files, IPTC and configured required fields remain available through the classic entry.
- The preview checks the configured extension and the detected raster format or media type. It verifies regular local files, skips symbolic links and stores SHA-256 digests and file identities in a ticket tied to the administrator and session for up to 30 minutes. Before saving, the importer rechecks the category, files and existing registrations under the same advisory and database locks used by other image writes. Local path references in published and pending records count as existing use. The shared path check recognizes percent-encoded and HTML-encoded paths.
- Saving the basic import uses POST, CSRF and the one-time preview ticket. Each new database row is verified before indexing. A failed insert can be compensated without altering the media. The receipt reports verified additions, changed files, existing registrations and failures per selection, with edit links for confirmed rows.
- The classic entry requires POST and CSRF for saving, accepts defined selection values, checks source paths and media types at save time and joins the shared advisory lock. Classic previews resolve verified local files, and media used through a managed path are excluded from classic moves. The classic transformation and original-file handling still require their own verification.
- Disposable HTTP fixtures on PHP 8.4.28 and 8.6.0 with read-only mounts and PHP 8.5.13 with writable media tested category and subcategory scans, existing and unsupported files, symbolic links, duplicate previews, a changed source, rollback after a rejected insert, search indexing and unchanged source bytes. They also checked access to the classic scan and method and selection guards. Chromium checked the rendered form and receipt, keyboard selection and layout from 320 to 1440 px in Light and Dark.

### Published image deletion in the ACP

2026-12-03 · `5571977`

- The Tabler confirmation works for one image or up to 100 selected search results. It shows the image, category, comment and eCard counts and an available local thumbnail. The administrator chooses whether to remove eligible local image and thumbnail files or keep all files. The cancel link and receipt return to the saved search or to the default image list if no search was saved.
- Deletion uses an administrator session, POST, CSRF and a one-time confirmation bound to the exact IDs and recorded versions of the selected images. It also checks comments, eCards and local file identities. A change to this state requires a fresh confirmation. Routine view and rating updates leave the confirmation valid.
- The ACP and gallery reuse the verified removal of image records, comments, eCards, search matches and unused search terms. The operation recalculates author comment counters where configured. Under the shared category and database locks, a failed database removal attempts to restore the prior rows and counters before any file cleanup.
- After confirming database deletion, the ACP removes the IDs from affected Lightbox lists and verifies the result. If it cannot confirm complete Lightbox cleanup, it reports a warning. The public Lightbox add action in `default_960px` checks existence, activity and the previously authorized category in the same SQL update that writes the list, so an add after a concurrent deletion cannot reinsert the deleted ID.
- Eligible local files are removed only after database removal is confirmed and the stored identity still matches. Files shared by other published or pending images and files that cannot be verified are preserved. The ACP displays a one-time outcome and distinguishes incomplete file or Lightbox cleanup from a completed removal.
- Disposable HTTP fixtures exercised selection, POST and CSRF guards, stale confirmations after content and file changes, a rejected dependency deletion and MyISAM recovery. PHP 8.4.28 and 8.6.0 used read-only mounts. PHP 8.5.13 used writable media. They verified search, counters, duplicate legacy Lightbox rows, shared-file protection, keeping files and a cleanup warning on a read-only mount. Chromium checked rendered pages and keyboard selection at 320, 390 and 1440 px in Light and Dark.

### Direct image creation in the ACP

2026-12-03 · `0354ae0`

- The Tabler form creates batches of one to ten images with separate image details, visibility, source and thumbnail controls. It retains owner selection, configured extra fields and the optional download link. Administrators can upload a file or link to a supported HTTP(S) or existing managed media file. When no categories exist, the form links directly to category creation.
- The POST form uses CSRF and a one-time ticket tied to the session, account and row count for up to 30 minutes. The system validates the entire batch before writing. Validation errors keep the entered values, mark the relevant fields and issue a new ticket. A busy writer preserves the draft and ticket. The server then processes rows individually. A one-time result page links to the ACP editor for saved images and lets the administrator retry safely rejected rows. Browsers require a fresh selection of local files after the form is redisplayed.
- The writer shares the category lock and refreshes the destination, owners and media references under database locks. It confirms each saved database row before indexing it. It compensates for a failed insert when it can identify the new row and safely remove the files created by that request. An uncertain outcome prompts the administrator to inspect the image list and storage before retrying.
- Direct creation protects existing files in every upload mode, including the legacy overwrite setting. The numbered mode resolves collisions with suffixes. Other modes reject collisions. When both files are uploaded, thumbnail naming starts from the published image's filename stem. An index failure has a separate result message for the saved image.
- Disposable HTTP fixtures with PHP 8.4.28, 8.5.13 and 8.6.0 exercised validation, CSRF, a busy lock, repeat submissions, index creation and partial recovery after a rejected insert. The writable fixture also checked paired names, collision protection and removal of files for the rejected row. Chromium checked rendered forms and receipts from 320 to 1440 px in Light and Dark.

### Member image editing and comment moderation

2026-12-03 · `3289f3c`

- In `default_960px`, members can edit the title, description, keywords, comment setting and configured extra fields on their own gallery images or remove an image when allowed. Image owners can edit and remove comments on those images when the corresponding permission is enabled. Comment attribution is retained. Administrators retain their override. The forms and BBCode buttons follow the gallery's System, Light and Dark settings. A separate confirmation explains permanent removal.
- Updates and removals require POST. They use the configured frontend CSRF protection and a session-bound revision of the displayed item. The server checks ownership, category permissions and the independent edit and delete settings again before writing. A stale form opens the current version and a validation error keeps the submitted values. A successful write redirects to a one-time result page.
- Changing image metadata rebuilds its search entries from stored values. Image removal deletes its comments, eCards, search matches and indexed terms that no other images use. It recalculates comment counts for affected registered authors when user comment counters are configured. Comment removal also recalculates the image's count. The MyISAM path attempts to restore changed database rows if an operation fails. Media cleanup starts after database removal is confirmed. Files used by other images are preserved. The result page warns when an unverified legacy file is retained or cleanup fails. A separate message reports unconfirmed search index updates.
- The gallery and the ACP reuse the same database checks for comments, image storage and dependent rows. The legacy member actions used by custom templates also require POST. They continue to use their existing forms.
- HTTP fixtures on PHP 8.4.28, 8.5.13 and 8.6.0 checked ownership, independent permissions, POST and CSRF handling, stale and invalid forms, search terms, counters and restoration after an induced dependency failure. The writable fixture also checked that a shared original survives and a dedicated thumbnail is removed. Chromium checked the four rendered forms and gallery themes across viewport widths from 320 to 1440 px.

### Public eCards

2026-12-03 · `69cb6b0`

- The `default_960px` gallery has redesigned eCard forms, preview and recipient pages. Compose retains the original sender, recipient, message, colour and font controls and requires 4.5:1 contrast between the text and background. The session holds up to five drafts, each valid for up to 30 minutes from preview. Editing invalidates the draft being edited. The card displays the message as literal text and omits the dedicated email-address fields. Local raster media can appear on the card. Other media remain reachable through the gallery image link.
- A holder of the recipient link can read the card for up to ten days from its first save, while the image remains active and the viewer has category and image access. Sending also requires permission to create eCards. The send action checks the draft, configured CAPTCHA and CSRF protection, and rechecks up-to-date category permissions under the shared lock before saving. The pages disable caching, referrers and search indexing. Recipient reads do not delete records. A confirmed new card triggers expiry cleanup.
- New card IDs are random 32-character hexadecimal strings. The email contains the card link and reply address, and leaves the message on the card page. The transport uses the gallery's configured address as the sender. A failed or unconfirmed handoff preserves the draft and reuses the saved card on retry. If a mail transport accepted a message before its answer was lost, retry may send the same link again. Confirmed transport acceptance consumes the draft and redirects to a receipt. The shared SMTP client treats acceptance after DATA as sufficient even if the server closes before answering QUIT.
- Read-only HTTP fixtures on PHP 8.4.28, 8.5.13 and 8.6.0 exercised compose, preview, editing, CSRF, CAPTCHA, a missing mail template, a failed mail handoff and a retry using the same card. They checked existing card IDs, literal text, current image permissions, expiry and SMTP acceptance without a QUIT response. A writable PHP 8.5.13 fixture verified that category deletion still removes cards and that a public upload waits for the shared lock. Chromium checked rendered pages and theme switching down to 320 px.

### Public gallery uploads

2026-12-03 · `ae955f8`

- The `default_960px` upload page groups the category, media, optional thumbnail, image details and verification controls. It lists categories the visitor can see and upload to. The form shows the configured limits. When validation returns the form, it retains the category if still available and keeps the text and URLs. The browser requires a fresh selection of local files.
- The upload route checks the request method and respects the existing CSRF setting. It rechecks upload and direct-publication permissions under the shared category lock, including time-limited group membership. It verifies local JPEG, GIF and PNG types and dimensions from the file and rejects files that fail decoding when GD is available. New public-upload descriptions are escaped for plain-text display. Linked HTTP(S) media and thumbnails are checked for URL syntax and filename extension. When enabled, automatic thumbnail generation uses a local raster upload with no supplied preview. The upload route does not fetch linked media.
- Local uploads use private staging directories and hard links to create destination files without overwriting existing names, including when a legacy overwrite setting is active. Modes 1 and 2 give colliding names a numbered suffix. The local Apache configuration denies HTTP access to the staging directories. After a confirmed write failure, cleanup attempts to remove only unchanged files created by that request. When a connection error prevents confirmation, the route retains the files for reconciliation and advises the uploader to check the gallery before retrying.
- A successful upload redirects to a one-time receipt. It distinguishes a queued submission, a directly saved image and a directly published image with a view link. The view link requires an active image and permission to view it. Revisiting the receipt returns to the form without repeating the submission. Failure to index or send a notification after a successful insert is logged without changing the saved result.
- Writable HTTP fixtures verified the direct upload, generated thumbnail, search entry, corrupted thumbnail handling, collision protection, rejected database insert and category removal race on PHP 8.4.28, 8.5.13 and 8.6.0. The PHP 8.5.13 read-only fixture exercised CAPTCHA and a linked submission for review. The development stack returned HTTP 413 with a localized upload response for an oversized request. Chromium checked the rendered form and receipt down to 320 px.
- All installation smoke fixtures now use private mail capture. The category workflow checks that the synthetic postcard reaches this transport exactly once.

### Public profiles and account settings

2026-12-03 · `01ca808`

- The `default_960px` gallery menu gives signed-in users direct access to account settings. The profile page uses separate forms for account details and password changes. It exposes the existing privacy preferences separately and keeps configured account fields in the private form.
- Public profiles link to the member's images and to a valid HTTP(S) website when available. The member's email preference controls display of the obfuscated address. Contact requires active sender and recipient accounts and a valid recipient address that is enabled for display. The form explains that the recipient sees the sender's email address. Other visitors cannot see the member's last activity when invisible mode is on. The profile shows saved ICQ numbers as text and skips the external status lookup.
- The profile and contact routes suppress caching, require POST for changes and respect the frontend CSRF setting. A failed contact delivery retains the subject and message. When a non-admin email change requires reactivation, the configured transport must accept the message to the new address or the administrator before the profile update runs. One prepared update checks the previous address, user level and activation key, then saves the new address, activation key and pending status together. The user is signed out after the save. If the database rejects the write after the transport has accepted the message, the link in that message may be unusable.
- The patch command can install the suite-owned gallery stylesheet on a clean site and replace only recognized earlier builds. The integration suite verified clean staging and conflict handling.
- Read-only HTTP fixtures passed on PHP 8.4.28, 8.5.13 and 8.6.0. They checked profile form protection, private fields, contact permissions, rejected writes and mail deliveries, a missing administrator email address and reactivation after a successful address change. Chromium checked rendered profile, settings and contact pages down to 320 px and switched appearance modes.

### Public sign-in, registration and account recovery

2026-12-03 · `d300608`

- The `default_960px` gallery has a dedicated sign-in page and a guest navigation link. The sign-in and registration forms use labeled fields and `autocomplete` attributes for password managers. An unsuccessful sign-in preserves the username and an allowed gallery destination. The home page is the fallback destination. When frontend CSRF protection is enabled, sign-in requests with a missing or invalid form token return HTTP 403.
- Registration presents the agreement, account details and configured verification controls in the gallery layout. Validation errors preserve the username and email address. Configured text and yes/no registration fields remain available.
- The recovery request uses the gallery layout. The isolated reset page follows the system colour scheme in `default_960px` and loads the stylesheet from the same origin. The reset form uses a session-bound confirmation token. The page suppresses referrers and caching and blocks scripts. When English, German or Spanish is explicitly selected, the mail link, reset form and return to sign-in carry that language forward.
- Read-only HTTP fixtures passed on PHP 8.4.28, 8.5.13 and 8.6.0. They checked sign-in and return navigation, a rejected registration CAPTCHA, successful registration and email activation, and password recovery in Spanish. Chromium checked sign-in, the registration agreement, the recovery request and the isolated reset page at widths down to 320 px.

### Public Lightbox

2026-12-03 · `c384748`

- The `default_960px` Lightbox uses the gallery grid, labeled pagination and a navigation link for signed-in users. The page shows the last update, a link back to the gallery when empty and an inline sign-in prompt for guests.
- Saving, removing and clearing images use native POST forms with the gallery CSRF guard. Clearing requires expanding a confirmation. Saving checks that the image is active and visible. After processing, the request returns to the originating gallery page when supported, or to the Lightbox, and reports the result. The server compares the previous stored value and can retry the update on the latest list up to three attempts in total.
- The gallery uses the same normalized image IDs for the Lightbox, adjacent-image navigation and ZIP downloads. The ZIP endpoint checks image and download permission when it builds the archive. Lists with saved images that have since become hidden still offer the clear action.
- For duplicate legacy rows, reads and modern writes use the first Lightbox ID in database order and preserve the additional rows. The shared CSRF guard now rejects a POST with a token when the session has no token list.
- Read-only HTTP fixtures passed on PHP 8.4.28, 8.5.13 and 8.6.0. They checked ordinary-account sign-in, rejected GET and POST actions, saving and retrying, removing and clearing, older saved lists, and actual ZIP contents before and after a download permission change. Chromium checked the rendered Lightbox at widths down to 320 px, the removal form and the keyboard-operated confirmation.

### Public gallery search

2026-12-03 · `847b298`

- The `default_960px` search uses labeled native controls for keywords, username, category, matching terms, search fields and new images. Results use the responsive gallery grid and labeled pagination with the current page marked. Editing a search restores the accepted filters. The image breadcrumb links to the results page last stored in the same session while the image belongs to the current search.
- Filters combine as required constraints. A keyword or username with zero matches produces zero results, including when another filter matches. The category selector can start a search on its own. Search counts, tiles and adjacent-image navigation use active images and check category and image visibility against the current permissions.
- Changing page size keeps the current query. For a POST request, the server updates the session criteria after the CSRF check succeeds. The existing per-session result context remains the basis for pagination and opening images from search.
- Read-only HTTP fixtures passed on PHP 8.4.28, 8.5.13 and 8.6.0. They checked field and combined filters, empty results, visibility revocation, page-size changes, rejected POST state and detail breadcrumb navigation. Chromium checked native form data, keyboard pagination and restored edit fields in Dark mode at widths down to 320 px.

### Public category pages and pagination

2026-12-03 · `f63f43f`

- The `default_960px` category page uses the gallery's responsive image and subcategory grids. The page retains its description, view count, search, account, random image and authorized upload link. It distinguishes an empty category from a category whose images the visitor cannot view.
- Pagination identifies the current page, keeps category and language parameters and shows the visible item range. The category and page-size selectors have native labels and explicit submit buttons. The category jump preserves language and URL-session context. Page sizes outside the allowed range leave the previous supported setting in effect.
- For `default_960px`, all image feeds honor category and image visibility. Image comment feeds also require permission to read comments and enabled comments. These feeds bypass the legacy disk cache and send a private, no-store response. Author email disclosure requires the account's public email setting. The shared RSS renderer handles comments without an enclosure on PHP 8.
- Read-only HTTP fixtures passed on PHP 8.4.28, 8.5.13 and 8.6.0. They checked empty and restricted categories, authorized upload links, page-size bounds, page and locale state, well-formed feeds, and access revocation with disk caching enabled. Chromium checked keyboard pagination and a native category jump with the selected language at widths down to 320 px.

### Public image detail pages

2026-12-03 · `2711861`

- The `default_960px` detail page places the original media at the center of the layout. Links to available previous and next images, metadata, comments and account access remain in the existing route. IPTC and EXIF metadata can be expanded when present. The image scales within the viewport and keeps its proportions.
- Download, ZIP, eCard and Lightbox actions use localized text links. The detail page shows actions for the current visitor's permissions and filters adjacent images by category and image visibility. The existing rating and comment forms have explicit labels, and the comment CAPTCHA can be refreshed from the keyboard when enabled and JavaScript is available. If validation fails, the form retains the comment draft.
- The shared rating handler checks that an image is active, visible and eligible for a vote. It calculates the updated average and increments the count in one database statement. A successful write is required before updating the session, setting the browser vote marker and displaying confirmation. Comments submitted through the modern detail route are tied to the displayed image.
- The local patch recognizes the original templates and previous gallery asset hashes. The detail layout applies to `default_960px`. The shared rating behavior applies across themes.
- Read-only HTTP fixtures passed on PHP 8.4.28, 8.5.13 and 8.6.0. They checked the PNG detail page and adjacent link, permission-based action links, German and Spanish labels, accepted and denied votes, and retention of a comment draft after failed CAPTCHA validation. Chromium checked the rendered fixture at 1440, 390 and 320 px, including dark mode, the labeled rating control and keyboard CAPTCHA refresh.


### Administration palette and dashboard hierarchy

2026-12-03 · `dcfc036`

- The Tabler administration again uses a navy navigation rail and gold current-page indicators. Light mode uses neutral surfaces. Dark mode uses slate surfaces and distinct action colors. Login, review, category and settings actions share the palette, with focus indicators matched to their backgrounds.
- The upload review queue uses a compact row. When uploads are pending, amber highlights the count and the top edge of the review card. Inventory totals and storage sit side by side on wide screens and stack at smaller widths. The online list keeps a single visible set of column labels on wide screens and shows the labels per entry on narrower screens.
- Chromium checked the dashboard, category and settings navigation, all three appearance modes and keyboard focus at widths down to 320 px. Four text samples reached at least 7.30:1 in Light and 7.88:1 in Dark. HTTP fixtures on PHP 8.4.28, 8.5.13 and 8.6.0 verified the empty and populated review states.
- The changes use the existing dashboard data and routes. The patch can update the two previously supported baselines along with fresh installations. [WoltLab dashboard design reference](https://www.woltlab.com/article/318-new-features-in-woltlab-suite-6-1-admin-panel-dashboard/)

### Administration appearance fix

- The administration discards a superseded appearance choice from older tabs. Clearing the current browser preference now restores System instead of bringing back the old choice. The regression test covers the reload after clearing.

### Public gallery frame and home page

2026-12-03 · `2c97b03`

- The `default_960px` gallery has a responsive Flowbite Community and Tailwind frame with navigation, a search link and a shared footer. Its home page presents category and image cards, flexible grids, explicit empty states, a search form and account entry points. It retains the catalogue totals, latest and random images, online activity, RSS, copyright and administration link. The other installed themes keep their own templates and assets.
- The gallery offers System, Light and Dark independently of the administration. System updates when the device preference changes. Explicit choices persist in browser storage when available. Chromium checked theme selection, the keyboard menu, the skip link, search submission and the rankings frame at 1440, 390 and 320 px.
- The home page checks category and image visibility before returning active new and random images. This template reads category permissions and dropdowns live and bypasses the legacy caches for the home, category and top pages so an access change takes effect even when disk caching is enabled. The site logo keeps the selected language and supports URL-based sessions.
- Flowbite Community 4.0.2 and Tailwind CSS 4.1.12 are pinned. The package uses local compiled styles and native controls with a small local script. Hosting uses these static files without Node.js or npm at runtime. The image details, search results and account pages use the common frame with their existing page templates.
- The patch installer can replace a complete template when its existing digest matches a known baseline. Customized or missing templates cause a conflict.
- Read-only HTTP fixtures passed on PHP 8.4.28, 8.5.13 and 8.6.0. They verify empty and populated catalogues, random images, access revocation with disk caching enabled, and the Spanish home link.

### Shared administration navigation, dashboard and appearance

2026-12-03 · `670dc8d`

- The shared Tabler frame groups administrative functions into native expandable sections. The current section opens on arrival and marks the active link. The standard navigation links, optional integration and plugin links, direct sign-in continuation and POST sign-out remain available. Native groups also work without JavaScript. On wide screens the navigation stays beside the content. On narrow screens the menu opens above the page when needed.
- The dashboard puts the upload review queue and its action first beside the catalogue and storage overview. A message shows whether the queue is empty. Online activity remains available without external user integration, and all five rankings remain in their own section. The numbers and relationships use the existing data and queries.
- The administration header provides explicit System, Light and Dark options in English, German and Spanish. System follows changes in the operating-system preference. Light and Dark stay fixed until changed. The choice persists across tabs when local storage is available. If writing fails, the current tab stores it in session storage when possible. With both stores unavailable, the selection applies to the current page. The old tab setting is carried forward when neither a valid shared choice nor a tab fallback exists. The script runs before the Tabler stylesheets, and the control becomes available with JavaScript.
- Isolated HTTP checks passed on PHP 8.4.28, 8.5.13 and 8.6.0 and in the read-only PHP 8.5.13 setup. They verify the three rendered options, early script inclusion, standard navigation and empty and populated dashboard data. Chromium exercised theme changes, cross-context preferences, navigation, keyboard focus and sign-out at desktop and mobile widths, including 320 px. Four text contrast samples measured at least 7.73:1 in light mode and 8.11:1 in dark mode. The separate Node test checks prior preferences, unavailable storage and pageshow restoration.
- At that point, the gallery redesign was still pending. The remaining legacy administration workflows and the full accessibility review also remain open.

### Editing images in the administration

2026-12-03 · `ff806e8`

- The existing edit route has a responsive Tabler form with metadata, category, owner, gallery visibility, whether comments are allowed, counters, rating and configured custom fields. The file area accepts replacements and references and can remove a thumbnail. It displays the current filenames and a local raster preview when available. It does not retrieve remote image data while opening the form.
- Existing local JPEGs can supply IPTC title, description, keywords and date on request. The operation fills the form without saving it. Description appends on a new line and keywords append with a comma. Title and date replace the draft values. Select any previous upload files again after applying a suggestion.
- Updates require POST, a CSRF token and a revision tied to the stored image. Metadata updates leave counters and the rating untouched unless explicitly requested. Updating them requires a separate match against the original counts. Source paths and category come from the database, and a fresh destination category is required. New references use HTTP(S) without embedded credentials or a site-relative path to an existing allowed file within a configured media or thumbnail category directory. Media and thumbnail references each check their applicable file type. Existing references can be retained as stored.
- Editing shares the database lock used for category changes, gallery uploads and pending image review. Replacement uploads check their actual MIME type. Local media copies are created without overwriting existing files. Old files remain until the database update is verified, and shared files remain when referenced by other records, including site-relative aliases. If the stored result diverges, the writer attempts to recover the prior values and checks the result before discarding the new files. The write requires `LOCK TABLES`.
- Search reindexing happens after the image write. Storage cleanup and index problems are reported explicitly after a confirmed save. When the outcome is uncertain, files are retained for review. In legacy overwrite mode a replacement using the previous filename gets a new name. Direct ACP image creation, deletion and import still need their own modernization and coordination with the shared lock.
- Isolated HTTP checks passed on PHP 8.4.28, 8.5.13 and 8.6.0 with writable media. They covered metadata and counter conflicts, MIME rejection, shared-file aliases, category moves, database rollback, an index failure with successful retry, and local IPTC title and keyword suggestions. With a read-only web root, PHP 8.5.13 verified metadata and reference edits. Chromium rendered the populated HTTP fixture at 1440, 390 and 320 px and verified light and dark presentation and the counter control. Abrupt termination and external user integration were outside these checks.

### Search and browse images in the administration

2026-12-03 · `722fa36`

- The original image-management route now opens a responsive Tabler search and list. Image name, ID and category are directly available. Description, keywords, filenames, dates, numeric ranges and sort options sit under expandable controls. Category choices show their parent paths. The list starts with newest image records, uses 50 rows by default and allows up to 100 per page.
- The search retains all 17 legacy filter fields and nine sort columns. Text filters match literal substrings without regard to case. Prepared statements bind search values. Page links preserve the search, and the old form’s POST field names and page-start offsets are accepted. The GET form preserves a URL session and a temporary language when in use.
- Search results show publication status, owner, category, date, and local file or reference status. The separate preview check accepts readable local JPEG, PNG, GIF or WebP thumbnails with a matching image header and extension. The checked paths exclude symbolic links. External references stay text in the list. Opening the list does not fetch remote media.
- Gallery links, the existing edit and remove actions, and the selection sent to the existing deletion confirmation remain available. Cancelling removal returns to the image search and page last saved in the same administration session. The shared select-all control also serves the image list, and individual selection works with JavaScript disabled. English, German and Spanish share the same controls.
- Isolated HTTP tests passed on PHP 8.4.28, 8.5.13 and 8.6.0 with writable media and PHP 8.5.13 with a read-only web root. They exercised private access, category paths, filters with punctuation, pagination and sorting, local file states, the existing confirmation and return links, and rejection of unsuitable previews. Chromium checked keyboard navigation, the actual search and filter reset, and horizontal fit at 1440, 390 and 320 px.
- This change covers discovery and selection. Direct image changes, ACP uploads, file removal and import still use the legacy workflows. Their media coordination and the full administration design and accessibility review remain open.

### Comment search, editing and confirmed removal

2026-12-03 · `957781f`

- The original comment administration route now opens a responsive Tabler list, newest first. Frequent filters are visible up front. Image ID, headline, date range, sort order and page size sit under expandable controls. Text searches match literal substrings without regard to case. Search values carry across pages, and the form preserves the temporary language and URL session when in use. The list limits each page to 100 comments. Comments whose images have been removed can still be moderated.
- Result cards show an excerpt, author, image and date. Administrators can open an edit form or review a single or multiple-comment removal. JavaScript adds one selection control for all results on the current page. Individual selection and confirmation also work with JavaScript disabled. The new interface follows the light and dark themes and supports English, German and Spanish.
- Editing retains the author name, headline, body, free-text IP field and date. Prepared queries preserve the submitted punctuation and verify the saved fields. If the stored result differs, the writer attempts to restore and verify the previous values under the same lock. Writes require POST, a CSRF token and a revision tied to the exact rows and requested action. Changed or missing comments require a fresh review before the operation proceeds.
- Removal verifies each deletion and refreshes counts for affected existing images and registered accounts while the tables are locked. Account counts apply when the user integration defines the field. If a database write fails, the operation attempts to reconstruct the prior comments and counts and labels unverified recovery separately. Database accounts need `LOCK TABLES`. The shared comment-count helper now counts and writes each total in a single database statement so a concurrent gallery request cannot reapply a count it read before deletion.
- Isolated HTTP workflows passed on PHP 8.4.28, 8.5.13 and 8.6.0, including the read-only web-root path under PHP 8.5.13. Fixtures covered protected navigation and writes, literal search and pagination, edit validation, a database trigger that changed a submitted value, outdated forms, count updates and recovery after forced failures in comment deletion, image count changes and account count changes. Chromium verified direct access, keyboard skip, search and filter reset with no horizontal overflow at 1440, 390 and 320 px. External user integration, abrupt interruption and the public count path under a live race were outside this check.

### Category hierarchy and safer removal

2026-12-03 · `0a129bc`

- Replaced the category table with a responsive, expandable hierarchy. Administrators can open or collapse all branches, add a subcategory from its parent, open the gallery for a category and edit or remove it from the same row. The empty list offers a direct route to creating the first category. English, German and Spanish use the same consistent controls.
- Creation and editing use grouped fields for the name, parent, position, description and nine category permissions. Subcategories can start with the parent’s nine permission values. Group assignments can be configured separately. Moving a category preserves its group assignments. Parent selection excludes the category and its descendants. Sibling order can be changed one step at a time or by selecting a position in the form. The edit form retains the editable hit count. Category names preserve apostrophes, quotes and backslashes, including in the public category title. Unicode support follows the stored database character set. Changed descriptions accept a limited set of formatting and links. Hosting without DOM displays newly saved descriptions as plain text.
- Category writes require POST and a verified session token. Creation provisions separate media and thumbnail directories and attempts to undo the database write if provisioning fails. A category removal shows the number of descendant categories, published images and pending uploads. It stops while any upload is pending or when the directory inventory contains unregistered or unsafe files. Its confirmation binds to the database rows and file contents so a changed subtree requires a fresh confirmation.
- A confirmed removal cleans the selected subtree and associated images, comments, postcards, category group assignments and search-index entries. Related local files are staged beneath both media roots and checked before rows are removed. A failed MyISAM write attempts to restore the rows and media, including identical duplicated permission rows. The account needs `LOCK TABLES`. Keep coordinated database and media backups for an interrupted or uncertain operation. The local Apache configuration denies HTTP access to staged files. Equivalent protection for `.fourcms-category-*` directories under both media roots is required when deploying category removal elsewhere.
- Category writes, image review and new gallery uploads share a database lock. A public upload checks the current destination and its permissions after acquiring the lock. New comments and postcards are inserted only while their image still exists. Direct image management and import in the legacy ACP still need to join the shared lock. Avoid direct ACP image changes and imports during category removal until those paths are migrated. The coordinated design pass and full accessibility review also remain open.
- Isolated HTTP tests passed on PHP 8.4.28, 8.5.13 and 8.6.0 with writable media. They covered hierarchy, storage, permissions, sorting, one public upload racing with category removal, gallery comments and postcards, POST and CSRF, stale confirmations, access to staging URLs and recovery from induced MyISAM write failures. A read-only PHP 8.5.13 fixture verified that failed directory creation leaves the catalogue intact. Chromium checked keyboard navigation, light and dark themes and layout at 1440, 390 and 320 px.

### Responsive administration settings

2026-12-03 · `609e7ef`

- Replaced the settings table with seven directly navigable Tabler sections. All 62 stock fields remain available. Related controls sit together, each section has its own save action, and validation links lead to the relevant fields. The layout reflows for narrow screens and uses the existing light and dark themes.
- Settings writes require POST and a verified session token. Only settings exposed by the stock form can change. The writer checks the submitted field names and validates new or changed values before writing, including sort values, numeric limits, the SMTP host without an explicit port and installed language or template choices. New converter paths must be absolute and avoid shell-special characters, and new category separators use text or entities. New template selections need the nonempty home page and supporting templates. Existing plugin settings stay intact. The category settings section carries the legacy secondary sort by name when the default is selected.
- SMTP passwords stay out of the form HTML. An empty field keeps the existing value, a replacement preserves the entered spaces and punctuation, and a separate control removes the stored password.
- Native section forms detect a stale version of that section and ask the administrator to review current values before saving again. Compatibility requests without a section still accept a validated partial update without the section revision. The stored default language stays separate from a temporary interface language.
- The writer verifies the saved values. InnoDB uses a transaction. MyISAM uses a write lock, verifies the result and attempts to restore affected values if a write fails. The MyISAM database account needs the `LOCK TABLES` privilege. An uncertain result requires checking the saved settings before retrying.
- The bundled gallery headers render the stored site name safely in HTML, attribute and script contexts. Names containing apostrophes, quotes and backslashes retain their spelling when saved and displayed.
- Isolated HTTP fixtures verified field parity, section saves, rejected input, password handling, revision conflicts, language changes and database failure handling on PHP 8.4.28, 8.5.13 and 8.6.0. PHP 8.5.13 also passed with a legacy MyISAM settings table and a read-only web root in separate fixtures. Chromium checked section navigation, the keyboard skip link and layout at 1440, 390 and 320 px. The local patch works on the original release and the previous patched settings route. The category pages, the shared visual review and the full accessibility checks remain open.

### Image review queue and pending-image editor

2026-12-03 · `dbe2c11`

- Replaced the review queue and editor with responsive Tabler forms. The queue retains category filtering, sorting, page size and pending, approved or rejected decisions. It preserves filters through pagination and submission, accepts up to 100 decisions per batch, and labels missing files and empty results. The editor retains media replacement, thumbnail replacement and removal, remote references, title, description, keywords, category, owner, date, download URL and configured additional fields.
- Restricted in-page previews to local raster files with recognized image headers. Remote references can be opened explicitly. The queue and editor avoid background remote lookups.
- Both write paths require POST and a verified session token. Moderation changes take a database lock shared by the queue and editor. Pending rows and original filenames come from the database, and form metadata is captured before the legacy bootstrap adds SQL escapes. Prepared updates preserve quotes and backslashes on repeated saves.
- Approvals publish staged copies and check the new row before removing the pending row and its unshared sources. Rejection removes the pending row before cleaning files. The editor commits changed references before removing old files. Replacement uploads check the actual MIME type. Newly staged files are removed after a confirmed write failure when they have no surviving references. An uncertain result stops the batch and asks the administrator to reconcile the database and files. A search-index failure is reported separately from publication.
- Pending and published files are protected from overwrite in this workflow. The suffix mode selects an unused name. The other modes report a collision and keep the pending item. The original MyISAM tables still require reconciliation after abrupt interruptions between filesystem and database operations.
- Isolated HTTP fixtures covered empty and populated data, metadata and thumbnail replacement, approval and rejection, POST and CSRF enforcement, retries, collisions, shared files, the search index and rejected database writes. PHP 8.4.28, 8.5.13 and 8.6.0 passed. On PHP 8.5.13 the read-only installation also retained a pending item when it could not publish to the media directory. Chromium checked the live empty queue and rendered populated queue and editor HTML from isolated fixtures at 1440, 390 and 320 px. The administration still needs a site-wide visual pass, including the category pages, settings and dashboard.

### Responsive administration dashboard

2026-12-03 · `7b8b928`

- Replaced the dashboard's layout tables and spacer-image bars with Tabler cards, labeled activity rows and ordered rankings. The layout fits narrow screens, including 320 px. Number cards show categories, active images and user accounts. A separate count links to the existing upload validation workflow.
- Retained media, thumbnail and database storage figures. Directory scans skip symbolic links and distinguish an empty directory from a directory whose size is unavailable. The database display uses the actual byte count when only a total is available.
- Kept the five existing rankings for category hits, image hits, image rating, votes and downloads. Ranks use the five highest values, with ID order for ties. The image rankings count inactive images, including in the displayed totals for hits, votes and downloads. Bars scale against each list's best value, including fractional ratings. Empty rankings have an explicit message.
- The online panel keeps the five-minute activity view and identifies administrators and invisible users. Multiple sessions collapse to the most recent row for each registered account or guest IP. The panel remains hidden with external user integration.
- Activity links use known gallery routes and numeric IDs. Download activity opens the corresponding image detail, and known profile links explicitly open the profile. Registered IP lookups use the RIPE web interface over HTTPS. Unrecognized or missing locations display an unavailable state. [RIPE web query form](https://docs.db.ripe.net/How-to-Query-the-RIPE-Database/Web-Query-Form)
- Isolated HTTP fixtures covered empty and populated data, ranking limits and totals, unsafe or duplicate session data, media symlink handling, sign-in protection, direct module access and the pending-upload label in English, German and Spanish on PHP 8.4.28, 8.5.13 and 8.6.0. Chromium checked light and dark presentation, 1440, 390 and 320 px layouts, wrapping of a synthetic long account name and the validation link. Its button text measured 7.22:1 contrast in light and dark screenshots. Existing prepared installations pick up the dashboard through the local patch command. The gallery and remaining administration workflows still require their own migration and verification.

### Shared Tabler administration layout

2026-12-03 · `f4d8e70` · `dbd8f26`

- Replaced the administration frameset with direct page navigation. The shared layout provides an overview link, grouped navigation, breadcrumbs and a page heading. It retains the existing permission checks and the configured user integration's restrictions. The plugin menu lists local PHP files with ASCII letters, digits, underscores or hyphens in their names. Symbolic links are excluded.
- Introduced a Tabler login card and an administration layout with a collapsible menu on narrow screens, a keyboard skip link, visible focus, and light and dark themes. The theme follows the browser preference and stores a manual choice within the current tab. The shared labels support English, German and Spanish.
- Successful sign-in redirects to the overview or a recognized administration page. Supported legacy links and direct entries preserve their page action and numeric record ID through sign-in, including a failed password attempt. Invalid destinations open the overview. Detail pages keep the appropriate section highlighted. The settings form returns to its own page after saving, shows the success message once and uses the selected language across the navigation. The shared header submits sign-out via POST.
- Removed the legacy external HTTP version-check script. The administration footer displays the installed 4images version.
- Added local Tabler 1.7.5 CSS, its license notices and suite-owned CSS and JavaScript. The browser loads these files from the same site. No npm installation is required on the web server. The patch tool validates the new files against SHA-256 and preserves conflicting files in the local installation. See [asset provenance and licenses](docs/THIRD-PARTY-LICENSES.md).
- Disposable HTTP tests covered setup, sign-in, user navigation, legacy deep links, English and German settings saves and credential recovery on PHP 8.4.28, 8.5.13 and 8.6.0. The read-only setup passed on PHP 8.5.13. Chromium checks exercised sign-in and sign-out, keyboard focus, active navigation, the mobile menu and theme persistence. At 390 px the overview and settings fit within the page width. Wide legacy tables can scroll inside the content area. A Chromium screenshot measured 12.0:1 text contrast for the three dark header controls at rest.
- This is the first administration UI change. Individual forms and tables still need responsive redesign and functional verification. The standalone PHP information and progress endpoints still need dedicated review.

### Confirmed account recovery and password-free registration mail

2026-12-03 · `343e7b7`

- A recovery request now sends a 30-minute HTTPS link to the uniquely matched stored mailbox. The request keeps the existing password valid. The link uses the explicitly configured site URL and binds to the account, stored address and current password hash.
- Confirmation requires a separate form submission, a session-bound CSRF token and a matching new password. The conditional database write consumes the link when it changes the password. Reuse, expiration, address changes and password changes invalidate it.
- Older authenticated sessions are checked against the current credential on their next request. Previously issued sessions without the credential marker require a new sign-in. Registration and activation messages in English, German and Spanish no longer include passwords.
- The mail fixture verified unchanged credentials before confirmation, the stored recipient, unknown and ambiguous address responses, cooldown, CSRF, expiration, reuse, the notification and rejection of the old session. HTTP checks passed on PHP 8.4.28, 8.5.13 and 8.6.0 with isolated mail capture.
- [Recovery configuration](README.md#account-recovery) describes the HTTPS URL, private state directory, key, query-free logging and request throttling needed for deployment. Live delivery and site-specific cutover remain pending.

### Argon2id password storage and upgrades on sign-in

2026-12-03 · `a1a2012`

- Fresh setup, registration, account administration, profile changes and the existing password-recovery write now store Argon2id hashes. PHP needs Argon2id support for password writes, and the installer checks that support before creating tables. The writer checks the password column's capacity before returning a hash for storage.
- Sign-in still accepts both salted and unsalted legacy MD5 hashes. A successful verification upgrades the account to Argon2id using a prepared update that compares the existing hash byte for byte. Failed verification leaves the hash intact. This lets users retain their credentials while their hashes are upgraded at sign-in.
- Profile password changes use the same conditional update. Remember-me cookies issued after a hash upgrade use the committed hash, so a newly issued cookie matches the credential stored in the database.
- Legacy password checks preserve the original form escaping. Argon2id reads the unescaped password, preserving characters such as quotes and backslashes across the transition.
- Disposable HTTP tests passed on PHP 8.4.28, 8.5.13 and 8.6.0. They covered fresh Argon2id storage, both MD5 upgrades, rejected credentials, repeated sign-in, a cookie issued after upgrade and a profile password change. Registration and administrator editing were checked at their write calls. At this change, the legacy registration and recovery mail paths still required separate modernization.

### Paired database and media recovery

2026-12-03 · `c461f4f`

- Added an offline media snapshot command for the four local media roots. It covers published images, thumbnails, pending uploads and pending thumbnails. Directory entries preserve empty category folders and nested originals.
- The media archive records individual file sizes and SHA-256 hashes and binds to the matching SQL dump by SHA-256. Capturing a shared recovery point requires stopping writes while taking both parts of the backup.
- Backup and restore reject symbolic links and special files. Restore also checks the archive inventory, file sizes and digests, requires a new private destination and cleans up an incomplete restore. These checks protect an existing destination and identify damaged or mismatched backup pairs.
- The database migration rehearsal now restores both the original and migrated media pairs. The disposable gallery loads its image detail page from the restored database and serves the published image and thumbnail with their original bytes. Pending media and nested originals were checked through the private file restore.
- The paired restore and HTTP checks passed on PHP 8.4.28, 8.5.13 and 8.6.0. Local recovery commands and requirements for a staging directory outside the web root are documented in the [README](README.md#staging-media-recovery). A production switch requires site-specific staging, ownership checks and approval.

### Versioned 4images database migration into staging

2026-12-03 · `b31629a`

- Added migration 001 for the supported 15-table 4images schema on MariaDB 10.11. The source must be a quiescent, restored snapshot with the expected engines and uniform `utf8mb3_general_ci`. The migration reads it through a read-only account and writes to a separate, empty staging database.
- The staging tool checks database naming, a migration lock, the empty target, source table definitions, indexes and collation conflicts before proceeding. It stops on unsupported differences, including values that would become equivalent under the new collation.
- Copied data is checked against row counts and signatures. Verification includes identifiers, the next auto-increment values and data held in MEMORY sessions. An incomplete staging target can be discarded after investigation while the preserved source snapshot remains available for recovery.
- Disposable fixtures on MariaDB 10.11.19 and PHP 8.4.28, 8.5.13 and 8.6.0 migrated 80 synthetic rows across 15 tables. Complete SQL dumps from before and after the migration were restored in separate schemas and reproduced byte for byte. Negative cases covered an occupied target, a held lock, name casing, schema drift and collation equivalence.
- The verified scope is the supported original schema. An existing installation needs separate review of custom database objects, account behavior and the application cutover.

### Guarded fresh installation

2026-12-03 · `12a6fd7`

- The patched legacy installer checks the MySQLi driver, the table prefix, the existing configuration and visible tables before schema writes. A local file lock and a MariaDB advisory lock serialize cooperating requests. The installer refuses an occupied prefix or existing configuration and stops before administrator updates if schema creation fails.
- Writable setup publishes the completed configuration atomically with mode `0600`. The legacy download fallback encodes the configuration and disables caching. Tests exercised database passwords containing spaces, quotes, dollar signs and ampersands.
- Added a disposable HTTP setup check for both writable and read-only web roots, including administrator sign-in. Writable setup passed on PHP 8.4.28, 8.5.13 and 8.6.0 with MariaDB 10.11.19. The download fallback was checked on PHP 8.5.13.
- Database account rights still determine which existing tables are visible. A DDL error can leave tables in an incomplete fresh schema. The approved upgrade workflow remains a separate task.

### Unicode schema for new installations

2026-12-03 · `7529d91`

- The fresh MySQLi schema specifies `utf8mb4_unicode_520_ci` for all 15 tables. Settings and users use InnoDB with dynamic row format to preserve their 255-character indexed fields. Session storage stays MEMORY, and the remaining engine choices, seed data and configurable prefix are retained.
- MySQLi requests `utf8mb4` and stops on a failed negotiation. The fresh schema removes the session-variable table drop. The isolated development database retains its `utf8mb3` server default so the original schema can still be reproduced.
- The patch format gained multiple verified input states and ordered edits within a file. This allows staged systems to move from either the original or a recognized earlier patch output while retaining the final digest check.
- The original setup parser ran the new schema in disposable MariaDB 10.11.19 fixtures on PHP 8.4.28, 8.5.13 and 8.6.0. Checks covered a custom prefix, full index lengths, settings round-trip and distinct supplementary characters in username and search-word comparisons.

### Reproducible development baseline and first compatibility fixes

2026-12-03 · `e8873f1`

- Established 4images 1.11 as the reproducible baseline. The supplied ZIP was checked against upstream tag `v1.11.0` at commit `ed63ba31e61710f753e43f91c707a4500c7833b5`. All 517 regular files matched by path and bytes. The archive digest and rights review are recorded in the [baseline](docs/UPSTREAM-BASELINE.md) and [third-party inventory](docs/THIRD-PARTY-LICENSES.md).
- Added private staging from the verified ZIP, a read-only dry run and explicit patch application. Managed files are checked against known input and output digests, unknown states stop before writing and known completed patches can be retried. File replacement is atomic per file. The original archive, generated tree and test credentials stay outside Git.
- Added a local-only Apache/PHP and MariaDB stack. The reference web root is mounted read-only and the cache is temporary and writable. The web service binds to loopback, the database has no published host port and the Compose network uses a checked subnet. Apache restricts access to the expected host and protects private paths. The original database baseline runs with `utf8mb3` because its MyISAM settings index exceeds its byte limit under `utf8mb4`.
- Fixed duplicate port numbers in redirects, PHP 8.6 diagnostics caused by constructor return values in both legacy database drivers, and the GIF encoder call during GD thumbnail creation and resizing.
- Added PHP, staging and HTTP checks, a source-based feature inventory, bilingual contributor instructions, an architecture and delivery roadmap, licensing records and a project handoff.
- The 76 PHP baseline files passed lint on PHP 8.4.28, 8.5.13 and 8.6.0. Basic gallery, search, ACP and post-setup redirects were checked, as were GD thumbnail creation and resizing for synthetic GIF, JPEG and PNG images. The original installer created 15 tables and a synthetic administrator on PHP 8.5.13. Chromium baseline captures showed the fixed-width original theme overflowing a 390-pixel viewport, giving the frontend redesign a reproducible reference.
