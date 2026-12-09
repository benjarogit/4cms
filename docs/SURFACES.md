# 4cms pages, actions and components

[Deutsch](SURFACES.de.md) · [Original feature inventory](INVENTORY.md) · [Runtime evidence](PROJECT-STATUS.md)

The category tree uses a line for insertion and a frame for nesting, following Atlassian’s separate insertion and group targets. Adobe’s tree example shows why keyboard placement needs a clear destination. 4cms offers the placement dialog from the handle and Actions menu and shows the resulting path before the explicit save. [Atlassian Drag and Drop](https://atlassian.design/components/pragmatic-drag-and-drop/design-guidelines/) · [Adobe React Aria Tree](https://react-aria.adobe.com/Tree)

Use this register to plan and review changes across the integrated application. Each line in the source list is an item to inspect. File presence, a modified checksum and a passing request test establish different things. None alone demonstrates that a screen works well.

## Design review by function

**Category rows, quick visibility and one card header · tested 8 December 2026; owner acceptance open.** The owner reported that a parent with children read like a child because of the arrow, that icons were inconsistent, and that important states could not be toggled quickly; the editor also looked colour-wise wrong and the card headers were still poor. The rendered page confirmed the cause: the injected chevron and the drag handle shared the leading slot, so a parent's disclosure sat where a child's indent begins, and the handle interrupted the reading order before the title.

WoltLab 6.3 source reads title left with the object toggle and row actions right (`categoryList.tpl`), indents children in `nodeTreeView.scss`, and groups general, position and permissions in `categoryAdd.tpl`; its category add form also offers an explicit “deactivate category” switch. 4cms adopts the reading order without copying markup: a fixed 44 px leading slot holds only the chevron, titles start at the same x for parents and leaves, depth comes from the child indent and guide line, and the trailing group carries the visibility control, media counts, the 44 px handle and the 44 px menu. The chevron is a stroked 20 px SVG at a 44 px target. The quick switch is offered only where the category's own rule is plain public or admin-only and matches the effective level; group and signed-in rules keep the static icon and inherited restrictions keep the inherited lock, so no deliberate rule is flattened. 4images has no active/disabled column, so the switch changes `auth_viewcat`; a real non-permission active state remains undecided. Every ACP card header now uses a transparent surface, a 3 px accent bar, a hairline rule and a 17 px/660 title; Jodit shares one light/dark palette including its status bar. Missing verification: the live WoltLab 6.3 category route still refused the connection, so only its source was reviewed; a saved WoltLab reorder, a manual screen-reader pass and owner acceptance remain open. [Evidence and measurements](../.local/evidence/category-admin-consistency-2026-12-08/) · [WoltLab category list](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/acp/templates/categoryList.tpl) · [WoltLab node tree](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/style/ui/nodeTreeView.scss)

**Category ACP polish · 8 December 2026.** Superseded in part by the entry above: the handle now trails the information, plain public visibility is a switch and the card header is 17 px/660 on a transparent surface. The observations below record the state of that pass. WoltLab 6.3’s category list is a node tree with a dedicated drag handle and a page-header add action; its editor groups general fields (title, description, disabled), placement (parent, order) and permissions. The live QA list still has only one category, so saved reordering is not established there. 4cms adopts the useful parts without copying markup: the decorative folder icon is removed, rows are denser, the handle starts the row, visibility remains a badge, inactive and pending counts become separate chips, parents name their child count, and dragging a parent tints its descendants. The editor moves the hit counter into placement, aligns the two top cards, uses three permission columns on wide screens and keeps the footer right-aligned. The duplicate “Add categories” sidebar entry is removed; the page-header add action remains. Owner acceptance and the wider menu structure (I-90) remain open. [Category evidence](../.local/evidence/category-backend-polish-2026-12-08.log) · [WoltLab category tree source](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/nodeTreeView/admin/CategoryNodeTreeView.class.php)

**Category rows rebuilt on a compact leading rail · tested 8 December 2026; superseded in part by the entry above.** The handle and disclosure have since moved to opposite ends of the row, plain public visibility became a switch and the card header changed to 17 px/660. The measurements and the reference observations remain valid for that pass. The owner rejected the earlier row treatment. Re-measuring the rendered page found structural faults rather than spacing nits: the script-injected disclosure was absolutely positioned on top of the 44 px drag handle, the trailing status column reserved 28–34 rem and the media cell 19 rem, so names wrapped to three lines at ordinary ACP widths, and between 320 and 390 px the status group and action menu left the row. The sidebar also repeated “Kategorien verwalten” as a subheading directly above the link with the same label.

The rebuilt row is one compact line: a leading rail holds the 44 px disclosure beside the 44 px drag handle; name, ID and child count follow inline with the effective visibility; direct image totals, inactive images and pending approvals form a quiet trailing status group next to the row menu. Public visibility is muted text, while restricted, inactive and pending states keep a filled chip so exceptions stand out. Descriptions stay out of the tree. The disclosure keeps the child count only in its title and accessible name, because the name line already states it. Rows measure 52 px from 900 to 1440 px and reflow by a 26 rem container query on the actual list width, not the viewport. The duplicate sidebar subheading is gone; page title and active navigation label match. Handle-only dragging, the explicit move dialog, permissions and existing row actions are unchanged. No category, ordering, permission or gallery data was written during the review. In CrozzTube Content at `https://crozztube.local:8443/admin/content`, Quick Actions → Manage Content Categories selected the existing “Documentary” entry; Cancel exited without saving. The WoltLab article-category route `https://shr1nkr-qa.localhost/acp/index.php?article-category-list/` returned `ERR_CONNECTION_REFUSED`; its 6.3 sources show the dedicated handle/title/actions, but the earlier one-item QA list cannot prove a saved reorder. [Evidence, screenshots and measurements](../.local/evidence/category-row-compact-2026-12-08/) · [WoltLab node-tree source](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/style/ui/nodeTreeView.scss)

**ACP system check and System group · implemented 8 December 2026.** The ACP entry `admin/system-check.php` is read-only and groups PHP runtime, extensions, database, directories, cache, web/HTTPS and file state with text severities. It accepts GET/HEAD, sends `no-store`, blocks guests/members, and links the existing protected PHP report. The former “System tools” group is now “System”, with subheadings for Operations (maintenance, system check, PHP report), Backup, Templates and Data. The wider information architecture is tracked as I-90: proposed “Content” for Pages/boxes/menus, “Appearance” for languages/templates/settings, and “System” for operations/backup/statistics, to be agreed as a route-and-role matrix before further moves. [Evidence](../.local/evidence/system-check-2026-12-08.log) · [I-90](https://github.com/benjarogit/4cms/issues/70)

**Branding and sharing metadata · implemented 8 December 2026.** The owner selected the refined aperture mark and metadata as site defaults with per-Page overrides. The mark now appears in the public header and ACP with SVG/ICO/Apple-touch/192/512 assets, a 1200 × 630 social preview and a web app manifest. The ACP title is “4cms · Verwaltung”, carries `noindex,nofollow` and the shared icons. Modern gallery pages emit one description, canonical URL, Open Graph and Twitter card block; canonical URLs drop `sessionid` and `l`. Settings → General owns the site description and sharing image; the Pages editor exposes English/German search titles, descriptions and a sharing image inside a collapsed “Search and sharing” group. Sharing-image input accepts HTTP(S) or gallery-relative paths only and rejects traversal and script schemes. No new WoltLab route was opened for this package; the metadata contract follows the existing 4cms shell and the owner decision. The read-only grouped Systemprüfung remains the next reference package. [Evidence](../.local/evidence/branding-meta-2026-12-08.log)

**Category row · copy gallery link.** In the signed-in WoltLab error log, copying an existing entry showed a brief status at the lower left. In the CrozzTube Content category dialog, choosing an existing category showed save, delete and cancel. A matching copy action was absent from that dialog. In 4cms, the new menu action confirms successful copying and leaves keyboard focus on the button. The live demo pasted the exact category URL into the category filter for verification, then cleared the filter. [WoltLab error log](https://shr1nkr-qa.localhost/acp/index.php?exception-log-view/) · [CrozzTube Content](https://crozztube.local:8443/admin/content)

**ACP snackbar · live reference and proposal, 5 December 2026.** In the signed-in [WoltLab error log](https://shr1nkr-qa.localhost/acp/index.php?exception-log-view/), opening an existing entry and choosing the copy action showed a short confirmation at the lower left. The notification used `role="status"` and disappeared automatically. The log was left intact. The vendor also documents progress notifications that turn into success feedback on completion. A proposed 4cms pilot is a gallery-link copy action in the ACP row menu, with a single confirmation after the clipboard operation succeeds. Longer maintenance operations can be considered after checking their current progress and result screens. Category placement details and correction prompts stay available at the affected entry or form. CrozzTube's corresponding copy feedback and WoltLab's progress state remain open. [WoltLab Snackbar documentation](https://docs.woltlab.com/6.3/javascript/components_snackbar/)

**ACP list and form patterns · stage 1, 7 December 2026.** WoltLab’s box list uses one dense table with a title link, type, position, a row-level activation switch and an action menu; “Rebuild data” uses a primary “Update all” action above an ordered action list. CrozzTube separates a compact toolbar from the content. 4cms now provides shared classes for the page lead, panel header with count and primary action, data table, status switch, icon actions and empty state; tables turn into labelled cards below 760px. Boxes, maintenance and tags use the pattern. Forms keep their domain fields but share the shell, headings and feedback. Pages with a different job, such as the category tree or split backup layout, keep their specialised structure. [Evidence](../.local/evidence/acp-pattern-stage1.log) · [WoltLab boxes](https://shr1nkr-qa.localhost/acp/index.php?box-list/) · [WoltLab rebuild data](https://shr1nkr-qa.localhost/acp/index.php?rebuild-data/)

**Category ordering and moving · implemented feedback.** The same status and gallery link appear under the focused entry. Reordering adds its current sibling position. In the 4cms demo, both saves preserved the row anchor on reload while the confirmation cleared. A used link targeting a missing category returned to the content anchor. WoltLab 6.3 documents short success snackbars at the bottom of the screen and multi-step progress feedback that becomes success on completion. The 4cms row feedback keeps the path and link reachable until navigation. The WoltLab category save snackbar remains unobserved. [WoltLab Snackbar documentation](https://docs.woltlab.com/6.3/javascript/components_snackbar/)

**Category ordering and moving · live feedback review, 5 December 2026.** In [WoltLab article categories](https://shr1nkr-qa.localhost/acp/index.php?article-category-list/), the row menu opened the category editor. Pressing Up changed the position field from 1 to 2 in the draft. The list reopened without a success notice when leaving the editor without submitting. In [CrozzTube Content](https://crozztube.local:8443/admin/content), Quick Actions opened Manage Content Categories. Selecting a category and pressing Up changed its Sort order from 10 to 11 in the draft. Cancel returned focus to the action in the list. Success and reload after submission in both references remain open. In 4cms, a parent change returns to the row while a reorder still uses the top banner. Refreshing a used receipt shows an expired-confirmation notice. Proposed for discussion: use the same compact row confirmation for both saves, with the relevant path or position and the gallery link. A used receipt should return to the ordinary tree silently and preserve the row anchor when available.

**Moved category · confirmation at the saved row.** The owner chose a direct return to the moved entry after the 4cms walkthrough. The existing tree opens the destination and places the new path and gallery link under the focused entry. The live demo returned Passstraßen to Architektur › Bögen und Treppen and showed the same path in the gallery. The signed-in reference comparison below covered forms and navigation. The saved results in WoltLab ACP and CrozzTube ACP remain open.

**ACP category management · live comparison, 5 December 2026.** WoltLab’s media category list was empty. Its add form offered a title, a disable switch and a numeric position. Its article category list had one entry. The row showed an activation switch and a menu with edit, add child and delete. The child form opened with the parent selected. The editor grouped order and access rights separately. In CrozzTube Content, Quick Actions opened one dialog for adding or selecting and editing a category. The category picker supported arrow-key navigation. Cancel returned focus to the list action. The forms were opened and exited without saving. Saved results, drag across multiple levels and permission effects in the reference systems remain open. For 4cms, discuss action placement and return feedback within the existing tree workflow. Check parent, visibility and the public result together with deep demo data. [WoltLab article categories](https://shr1nkr-qa.localhost/acp/index.php?article-category-list/) · [WoltLab media categories](https://shr1nkr-qa.localhost/acp/index.php?media-category-list/) · [CrozzTube Content](https://crozztube.local:8443/admin/content)

**Category page entry and title · follow-up required.** WoltLab names the management page “Kategorien” and puts “Kategorie hinzufügen” beside the heading. 4cms currently calls the list “Edit categories”, has a separate “Add categories” sidebar destination, and also has an add button on the list. This duplicates the entry and frames the main screen as an edit-only task. In the next category ACP pass, use one “Categories” management entry/title with the add action in the page header; keep subcategory creation on the affected row. The add route remains available to validated internal links.

**WoltLab Core 6.3 category tree · live and source check, 7 December 2026.** The signed-in article category list again showed one item: title link, quick active switch and “More options”; the menu offered edit, add subcategory and delete. Its editor’s “Choose category” button switches which category record is being edited; the add/edit form’s separate “Parent category” field chooses the hierarchy. The add form also groups title/description, active state, sort field/order, parent, show order and rights. The live fixture has only one article category and no media categories, so it cannot establish a real move or sibling reorder. The 6.3 source’s `ArticleCategoryListPage` uses `AbstractCategoryNodeTreeViewPage` and `CategoryNodeTreeView`; `NodeTreeView.js` enables sorting only through `.nodeTreeView__item__handle` and reveals one “Save sorting” action after a drag. Quick activation and row context-menu interactions are separate. WoltLab’s handler does not provide 4cms’s destination-path/permission preview; keep that protection if it proves clear to users. [Node tree page](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/acp/page/AbstractCategoryNodeTreeViewPage.class.php) · [Category tree](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/nodeTreeView/admin/CategoryNodeTreeView.class.php) · [Tree interaction](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/js/WoltLabSuite/Core/Component/NodeTreeView.js)

**ACP category drag source · historical handle correction and approved follow-up.** The first correction fixed a mismatch: the list said “Drag the handle” while the whole row had `draggable=true`. At `1fa8f31`, only the visible leading handle started native dragging; the row/name/link remained selectable, the destination preview stayed protected, and Escape cancelled without saving. The owner-approved follow-up now removes direct up/down row actions, leaving handle ordering and the explicit row-menu destination dialog; the ordering endpoint remains for compatibility. Chromium/Firefox handle, menu, cancellation and no-direct-action checks are recorded in `category-handle-final-{chromium,firefox}.log` and `category-gallery-filter-final.log`. WoltLab 6.3 live/source evidence supports a dedicated leading handle, but its one-item QA list does not prove a saved reorder. [Earlier live browser evidence](../.local/evidence/category-move-handle-live.log) · [WoltLab 6.3 source](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/js/WoltLabSuite/Core/Component/NodeTreeView.js)

**Public category after the ACP workflow · read-only follow-through.** The existing demo route `/categories.php?cat_id=3&l=deutsch` shows the `Stadt und Wege` breadcrumb/title, two public child categories and two images for a guest; an administrator also sees the restricted `Interne Auswahl` child. Synthetic move fixtures save and reopen the same record, then verify the public breadcrumb after nesting and after returning it to the root. The live demo’s category tree was not moved during this review. [Browser evidence](../.local/evidence/category-frontend-visibility.log) · [PHP evidence](../.local/evidence/category-move-handle-php85.log)

**Public category browsing · full-page review, 7 December 2026.** On the read-only PHP 8.5.13 demo, `/categories.php?cat_id=3&l=deutsch` showed breadcrumb, title, description, upload action, local “Subcategories/Images” jump links, those same section headings, child cards and the direct-image list. A deeper route (`cat_id=6`) displayed its child albums and then repeated “This album contains subalbums. Open one…” in the empty direct-image area. A leaf route (`cat_id=8`) showed the no-images message and then a “Random image” from another category: image 17 in “Architecture” (category 11). The fixture uses `SHOW_RANDOM_CAT_IMAGE=0`; `get_random_image()` then takes its global-random path. This is separate from the current album’s direct-image query.

The card count and result count also have different scopes: `functions.php` sums media in descendant categories for a category card, while `categories.php` lists only images assigned directly to the selected category. The current card label does not say that descendants are included. Full-path values in the category chooser distinguish duplicate names such as the two “Küstenlicht” albums, while several other category links show only the name. The page template also combines the generic category chooser, the current-category/footer navigation, and the random-image section with the core album content. These findings do not establish that each shortcut is harmful: a local section link may help on a long page, and the chooser is reused on other workflows.

Reference comparison: AnkerGames `/genre/action` groups a category title and summary/count with related genre cards, then a media catalogue; its Filter opens separate type, platform, genre, date and scene-group criteria. It is a useful flat-catalogue pattern, not a nested-album equivalent. The public WoltLab Plugin Store’s Plugins list separates category facets/counts and price/version filters from the result list. PortWatch’s Race has status/platform filters beside a named result list but no equivalent category hierarchy. The WoltLab ACP category URL required re-authentication on this revisit; its earlier one-category live observation and 6.3 source evidence remain the limits. Local evidence: `.local/evidence/category-gallery-redesign-discovery-2026-12-07.log`, the `category-gallery-*` screenshots and the `category-reference-*` screenshots.

**Owner decision and acceptance · 7 December 2026.** The owner accepted the rendered category package at tested code revision `f4c61752c6df294559b174b2e140752e637154ea`. Keep breadcrumb, title, description, permitted upload action, child albums and direct-image results. Retain aggregate card counts and label their descendant scope only when visible subalbums contribute; direct-image result counts remain scoped to the current album. When child cards are visible, use a neutral notice that no images are assigned directly to this album; keep the clear empty state for a leaf album. Do not insert cross-category random media into album content; retain the feature in other contexts and reserve album placement for a future targeted box (I-33/I-85). Use one global header/drawer category menu plus contextual child cards; remove the homepage chooser and duplicate footer category directory; keep full-path selectors in search, Lightbox and relevant recovery workflows. Show section jumps only on long listings (four or more visible children, or more than one page of direct images, when both sections are present). In the ACP retain handle ordering and the explicit move dialog; remove direct up/down row actions while preserving the endpoint. Category and homepage cache-key versions were bumped so pre-change rendered HTML cannot persist under the old key. No schema or category data changed. PHP category workflow fixtures passed on 8.4.28/8.5.13/8.6.0; focused gallery checks passed in Chromium and Firefox at 320/768/1440, System/Light/Dark, guest/admin, and no-JavaScript; keyboard paths passed in both engines and touch activation in Chromium. ACP handle checks passed in both engines at 320/1440; the category filter/placement suite passed at 320/1100. Lighthouse on category 10 scored 1.0 in accessibility, best practices and SEO. Evidence and SHA-256 bindings: `../.local/evidence/category-gallery-release-php84.log`, `category-gallery-release-php85.log`, `category-gallery-release-php86.log`, `category-gallery-browser-chromium.log`, `category-gallery-browser-firefox.log`, `category-handle-final-chromium.log`, `category-handle-final-firefox.log`, `category-gallery-filter-final.log`, `category-gallery-lighthouse-2026-12-07.json`, `category-gallery-owner-acceptance-2026-12-07.log`, and `../.local/evidence/category-gallery-evidence-manifest.txt`. The broader `gallery-navigation.mjs` still fails at the earlier homepage-grid assertion on line 246, so its category checks remain unverified; see `category-gallery-navigation-broad-final.log`. Demo `cat_hits` for categories 3, 6, 8 and 10 were restored (`category-gallery-hit-cleanup-final.log`). The category-management title and duplicate “Add categories” entry were outside this approval and remain open.

**Tested source state and evidence scope.** The package was tested on local commit `f4c61752c6df294559b174b2e140752e637154ea` (tree `bc8c7842190080883cd990b05e28aa0e75959bf4`); SHA-256 evidence bindings are recorded in `../.local/evidence/category-gallery-evidence-manifest.txt`. `9be9c73` is the read-only discovery baseline, and `1fa8f31` is the earlier handle-only check. The three `category-gallery-release-php*.log` files report the PHP category workflow fixtures; the browser logs are the evidence for rendered counts, empty states, random-media removal, navigation and conditional section jumps. Do not infer public rendering details from the PHP fixture summaries alone.

### Public category gallery · complete journey · owner accepted 7 December 2026

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Album counts and direct-image results | yes | AnkerGames catalogue and WoltLab Plugin Store category facets; PortWatch has no nested equivalent | explain aggregate totals only where visible descendants contribute; keep result counts direct | yes | rendered labels in Chromium/Firefox at 320/768/1440, System/Light/Dark; PHP category workflow fixtures separately on 8.4.28/8.5.13/8.6.0 | yes · 7 Dec 2026 | `.local/evidence/category-gallery-browser-{chromium,firefox}.log`; PHP fixtures: `category-gallery-release-php*.log` | — |
| Parent and leaf empty states | yes | public catalogue empty/result patterns | neutral direct-image notice for parent; retain leaf empty state | yes | rendered parent/leaf states in both browsers, guest and administrator | yes · 7 Dec 2026 | `category-gallery-browser-{chromium,firefox}.log` | — |
| Global, contextual and utility navigation | yes | AnkerGames, WoltLab Plugin Store, PortWatch; WoltLab ACP category observations and source | one header/drawer tree; child cards and breadcrumbs locally; remove home chooser/footer directory; keep full-path utility selectors | yes | Chromium/Firefox keyboard and no-JavaScript; Chromium touch; Search and Lightbox paths | yes · 7 Dec 2026 | `category-gallery-browser-{chromium,firefox}.log` | — |
| Random media and long-page jumps | yes | same gallery references | no automatic cross-category media in albums; keep feature elsewhere; show jumps only on long lists | yes | rendered short/long category routes in both browsers; Lighthouse category 10 | yes · 7 Dec 2026 | `category-gallery-browser-{chromium,firefox}.log`, `category-gallery-lighthouse-2026-12-07.json` | broad suite stops before category checks at homepage assertion |

### Shared gallery shell · boxes, pages, menus and notifications

| Area | current state | reference | owner direction | implemented/tested | open |
| --- | --- | --- | --- | --- | --- |
| System boundaries | Box manager covers home controllers; no suite-owned page/menu manager | WoltLab 6.3 separates BoxGridView, MenuGridView and pages; CrozzTube Website Configuration covers branding/design, not boxes | boxes=content, menus=links, pages=editorial content; shell separate, credits protected | direction confirmed 7 Dec 2026; no product change yet | controller and schema contracts |
| Target pages and positions | Home-only table, fixed controllers, positions 1–5, no target-page field | WoltLab assigns boxes to pages and named positions | Public content routes: home, category/album, search/results, rankings, detail, saved media and public profile; exclude login/registration, upload and e-cards initially; explicit named slots | scope selected 8 Dec; not implemented/tested | named slots, route mapping, conditions/permissions and controller allowlist |
| Spotlight and media boxes | Spotlight setting and active “Slider (newest images)” box are separate | WoltLab box controllers; AnkerGames home catalogue | one controller selects source (Spotlight/latest/top/random/selected categories) and presentation (slideshow/grid/list); preserve existing functions/options as modes | source-plus-presentation scope selected 8 Dec; not implemented/tested | exact mode mapping, settings and editor controls |
| Responsive shell and user panel | Header/user actions/footer are partly static; Account box duplicates some actions | WoltLab 6.3 live QA root: Dashboard/Articles/Members/Top Short URLs plus Search/Moderation/Notifications/Control Center; CrozzTube visual identity | one responsive layout/shared drawer; adopt main-navigation and user-panel responsibilities but restyle for 4cms/CrozzTube; preserve existing gallery semantics and role-gate ACP links | owner-selected 8 Dec; no 4cms shell changes yet | exact 4cms route/role mapping, nav collection/schema, footer links and language selector slot |
| Search and notifications | Header quick search and advanced search exist; notifications are email-only | WoltLab Community 6.2.9: user-menu notification panel, settings/all-list link; date-grouped event links and scoped search control | retain search semantics and place existing search in shell. Initial in-app events: comments on own media and confirmed upload approval/rejection; unread count, recent list, item/mark-all read, settings and paginated full list | scope selected 8 Dec; no product/schema change; suppress self-notifications, verify recipient ownership on every notification list/read/settings request, emit only after confirmed writes | recipient/visibility and read rules, preference defaults, email delivery, retention and pagination policy (I-86) |

Read-only evidence and current 4cms state: `../.local/evidence/home-architecture-owner-review-2026-12-07.log`; SHA-256: `../.local/evidence/home-architecture-owner-review-2026-12-07.log.sha256`. Owner-selected scope and unresolved questions: `../.local/evidence/shared-shell-owner-decisions-2026-12-08.log` and `.log.sha256`. The current WoltLab ACP box-list route requested reauthentication; earlier live/source observations remain in the WoltLab box/header/footer evidence log.

### Editorial Pages · I-53

| Area | current state | reference | owner direction / recommendation | implemented/tested | open |
| --- | --- | --- | --- | --- | --- |
| Page record | Suite-owned Pages table, ACP list/editor and public route are implemented | WoltLab manual describes multilingual Pages, Text/HTML/Template types; live ACP `?page-list/` redirected to reauthentication. CrozzTube Website Configuration is not an equivalent workflow | One logical page: title, unique slug, content and active state; German and English title/content required before activation; no group ACL in v1; menus may link Pages | Implemented; save/reopen, duplicate/reserved slug, stale update and both-language validation covered by the fresh fixture on PHP 8.4.28/8.5.13/8.6.0 | Canonical redirects for changed slugs; per-language menu/page labels; owner acceptance |
| Visibility | Implemented with active switch and empty 404 for inactive/missing slugs | WoltLab manual includes access-restriction controls; live workflow unavailable | Active pages are public; inactive/missing slugs return no content | Implemented; public EN/DE render and inactive/missing HTTP 404 checked in the fixture and the in-app browser | Exact status for deleted historical URLs; menu behavior when a linked page is deactivated |
| Editor | Jodit 4.21.1 MIT core and local assets are shipped with the ACP Pages editor | WoltLab Pages manual: Text uses WYSIWYG; live Page ACP requires reauthentication. CrozzTube `/admin/pages` was operated read-only; selecting “Terms of Service” showed `/terms`, separate page title/footer label/SEO description, publish control and structured content sections, but no WYSIWYG equivalent | Owner selected Jodit 4.21.1 MIT, core only/no premium features; use localized EN/DE toolbars | Product assets installed; fresh ACP save/reopen, localized toolbar and editor values verified. Prototype covered touch, System/Light/Dark, 320/390/1280 and no external requests | Screen-reader, Firefox product pass and full device matrix; branding/license review before publication |
| Content validation | Server-side DOM allowlist and empty-content rejection are implemented | WoltLab 6.2 `HtmlInputProcessor` runs `MessageHtmlInputFilter` backed by HTMLPurifier; WoltLab requirements list PHP `dom`; Text, raw HTML and Template are distinct page types | Use an independent server-side DOM allowlist; accept only the selected text formatting and safe links; no raw HTML/template/attachments/embeds; require DOM for Pages | `dev/tests/pages-security.php` covers tag/attribute/URL stripping, second-pass stability, empty `<p><br></p>` rejection, reserved slugs and inactive drafts; fixture checks stored/public sanitized HTML | Independent security review of the allowlist; attachment/embed decisions remain out of scope |

Jodit 4.21.1 MIT core and its licence notice are integrated; no premium features are used. Its README advertises a one-time paid branding/premium plan, but the package MIT license does not state that purchase is required; branding/distribution remain legal review items before publication. Product evidence now covers ACP save/reopen, slug uniqueness, reserved slugs, stale updates, sanitized storage, EN/DE public rendering, inactive/missing 404s and `ext-dom` availability on PHP 8.4.28/8.5.13/8.6.0. Screen-reader and full WCAG checks, a product Firefox pass and independent review of the sanitizer remain open. Exact versions/hashes, prototype output and screenshots: `../.local/evidence/jodit-pages-prototype-evaluation-2026-12-08.log`, `../.local/evidence/jodit-pages-prototype-browser.json` and `../.local/evidence/jodit-pages-prototype-evidence-manifest.txt`.

### Sitewide SEO routes and languages · I-87/I-88

| Area | current state | reference | owner direction | implemented/tested | open |
| --- | --- | --- | --- | --- | --- |
| Route rewriting | Opt-in resolver, generated links, clean-route Pages and server rules are implemented; `.php` routes remain valid | WoltLab URL Rewrites manual: optional ACP toggle and server-specific Apache/LiteSpeed, Nginx, IIS rules. Live QA links use `index.php?article-list/`, `index.php?search/`, `index.php?user/1-admin/`, and `index.php?datenschutzerklaerung/`; rewrite setting unverified. CrozzTube SEO & Sitemaps covers metadata/indexing/sitemap, not rewrites | Rewrite every public route family, Pages included; preserve existing `.php` URLs. Owner selected route-name paths for fixed views, type+ID+slug for records, direct unique root slug for Pages and named account paths. Four-server target matrix: Apache/LiteSpeed, Nginx, lighttpd, IIS | Implemented; Apache, Nginx and lighttpd each pass 15 clean/legacy route, query and POST checks; Pages fixture verifies clean root slug and opt-in setting | Canonical redirects for stale slugs; real-host configuration; IIS unavailable and unvalidated |
| Language registry/default | Only EN/DE are accepted; English is the default. Browser detection, guest cookie and member `user_language` persist the choice; ACP catalogue lists EN/DE only; legacy `l=spanish` is ignored | WoltLab Languages manual: installed pack catalog/default; 6.3 footer/mobile language selector and browser detection. CrozzTube `/admin/languages` catalog has default/availability, translations, plurals, patterns and metadata; current data has English only | Target: only EN/DE supported, English default; detect supported browser language on first visit; save member choice in account and guest choice in cookie. Preserve Spanish source files but stop offering/runtime selection after I-88 is implemented | Implemented; guest first visit, explicit guest cookie, member persistence, logout/login precedence and legacy `l` checks pass on PHP 8.4/8.5/8.6 | Language selector now lives in the footer; screen-reader pass, additional locales and cache interactions remain open |

WoltLab's live QA root confirms the route conventions: fixed views use a route key after `index.php?` (`article-list/`, `members-list/`, `search/`, `notification-list/`); a member uses a typed route, numeric ID and slug (`user/1-admin/`); a custom Page uses its unique slug (`datenschutzerklaerung/`). The public URL Rewrites manual's fixed-route example is `index.php?board-list/` → `/board-list/`; it describes ACP opt-in and separate server rules. This QA installation's rewrite setting could not be verified. For 4cms, the owner selected the adapted route-name / typed ID-slug / root-Page-slug model while retaining `.php` compatibility.

The current public human-view/action controller inventory includes `index.php`, `categories.php`, `details.php`, `search.php`, `top.php`, `lightbox.php`, `member.php`, `login.php`, `register.php`, `logout.php`, `postcards.php` and `rss.php`. Technical endpoints also include `captcha.php`, `download.php` and `thumbnail.php`; their path treatment must retain access checks and avoid indexing media/captcha payloads. ACP and installer routes are separate from the public gallery. Still open: exact route-to-controller/query mapping, canonical redirect behavior, reserved Page-slug conflicts, treatment of technical endpoints and server-rule tests. Apache/LiteSpeed, Nginx and lighttpd can be tested locally; IIS remains unvalidated. CrozzTube SEO & Sitemaps is not rewrite configuration. [Route evidence](../.local/evidence/seo-language-owner-direction-2026-12-08.log)

### Shared main navigation and user panel · I-72/I-84/I-86

On WoltLab QA public root `/`, the main links are Dashboard, Articles, Members and Top Short URLs. The user panel contains Search, Moderation, Notifications and Control Center. Opening Control Center by Enter showed profile edit, ACP, user account, preferences/privacy, community and sign-out; Escape returned focus to the trigger. Search opens the query-route search page with text/tag tabs, content type and advanced filters. The QA Moderation item went to a 404 and is not accepted as behavior evidence. No notification was opened to avoid changing read state. [WoltLab root](https://shr1nkr-qa.localhost/) · [Owner route/action log](../.local/evidence/seo-language-owner-direction-2026-12-08.log)

The owner selected this navigation/user-panel structure for 4cms, with CrozzTube styling and mappings only to existing 4cms actions. Search semantics stay unchanged; moderation remains permission-gated; I-86 owns the notification feature. Map the route/role matrix before implementation; do not copy WoltLab code or visuals.

**Shell review · owner feedback addressed 8 December 2026.** The header is an explicit overlay layer: the open search panel and user menu stay above sort, view and media controls, and opening one closes the other. Current routes use `aria-current="page"` with a filled navigation state; hover and focus use a visible accent underline. The appearance switch moved to the footer as a segmented System/Light/Dark control; language is footer-only. Administration and account actions live in the user menu; the bracketed footer admin link and signed-in “Registered users” disclosures were removed. User-menu icons use 18 px outline symbols, and saved media uses a 20 px filled bookmark with an accent border and `aria-pressed`. The duplicate “Slider (newest images)” demo box is disabled; the spotlight and latest-images grid remain. Chromium and Firefox cover 320/390/1440 px, no overflow, no page errors, menu stacking and the theme round-trip; screen reader remains open. Pages now toggle activation and delete with confirmation; languages select the EN/DE default; box titles are bilingual. The ACP overview now opens with eight quick-access pills, four trend KPIs, a 14-day chart with totals, segmented storage/system health with a writability note, equal-height activity cards with previews and compact presence chips, and three ranking cards; one button geometry and the 4images blue apply across the ACP. Chromium covered 1440/390/320 px without overflow, the dashboard fixture passed on PHP 8.4/8.5/8.6, and automated accessibility checks cover heading order, named links, the chart description, sentence-style KPI names and contrast tokens (lowest 5.30:1) in light and dark; a manual screen-reader pass remains open. [Shell evidence](../.local/evidence/shell-navigation-footer-2026-12-08.log) · [Dashboard evidence](../.local/evidence/admin-dashboard-polish-2026-12-08.log)

**Gallery upload validation.** The previously inspected AnkerGames report form keeps the selected item visible while asking for its reason and description. PortWatch places reporting at the relevant build. 4cms keeps the draft with the error and places links to the correct inputs at the start of the upload form. The reference comparison covered entry and input states. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Gallery upload confirmation.** The inspected AnkerGames report form keeps the selected item’s name in the dialog. PortWatch Race places its report action by the associated build. In 4cms, the confirmation keeps the sent title and visible destination together and points to the currently available detail after a direct publication. The existing ACP queue takes over pending submissions. The comparison covered the public entry and input states. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Unavailable media detail.** The inspected AnkerGames Subnautica detail shows its catalogue breadcrumb and series links. PortWatch Race places each build’s links next to its status. In 4cms the unavailable detail keeps the validated list return in a single action. A neighbour link still targets the detail heading when the item disappears. The reference observations cover visible entry and return controls. Their unpublished-item states remain open. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Adjacent media previews.** The AnkerGames Subnautica page links to specific items in “More from Subnautica Series”. PortWatch Race places each build’s link at the corresponding entry in its ordered list. In 4cms, previous and next links represent the current media order and show the actual destination title with a thumbnail or type symbol. The reference comparison covered contextual item links. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

The live AnkerGames Subnautica detail names each entry in its series and PortWatch keeps labels alongside the corresponding progress in Race. 4cms gives each adjacent item a consistent mobile row and uses the selected item’s title as the arrival point, while the original Spotlight return remains available. Equivalent focus transitions in the references remain unverified. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Gallery context in ACP comment moderation.** CrozzTube Reports keeps “Review item” at the affected row and opens the corresponding video route. The WoltLab ACP opened its sign-in page, so the authenticated comparison remains open. 4cms opens gallery comment context separately while an editor or deletion review is active. The list still uses a direct link. [CrozzTube ACP Reports](https://crozztube.local:8443/admin/reports) · [WoltLab ACP](https://shr1nkr-qa.localhost/acp/)

**Embedded image data.** The AnkerGames Subnautica detail gives system requirements their own section below the item information. PortWatch Race places each technical measure beside its label on the build entry. In 4cms, embedded data stays with the media and uses two optional, independently expandable description lists that place labels above values on narrow panels. The comparison covered labelled specifications on those public surfaces. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Gallery thumbnails.** The AnkerGames collection uses distinct status labels on the cover. PortWatch places compact status labels beside the name. 4cms keeps New and rating on the media and lets the type label wrap beside or below the title. The comparison covered the public collection and its cards and the public Race entries. [AnkerGames collection](https://ankergames.net/collection/subnautica-series) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Account return in the ACP.** The live CrozzTube Users view opens its Edit user dialog from the row, where Cancel returns to the list. The local WoltLab ACP user-list route opened the sign-in screen. In 4cms, the existing full-page editor returns to the same filtered row or to a notice beside the remaining results. The reference observation covered the list, edit and cancellation in CrozzTube. [CrozzTube ACP Users](https://crozztube.local:8443/admin/users) · [WoltLab ACP users](https://shr1nkr-qa.localhost/acp/index.php?user-list/)

**Pagination in album, search and Lightbox.** The live AnkerGames catalogue uses Previous and Next and identifies page two in the document title. The public WoltLab Plugin Store provides numbered pages and adjacent links above and below its results. PortWatch keeps the Watchlist disclosure with its entries and the sort control with Race. In 4cms the three paginated result screens retain their numbered and adjacent links. After a page change, the focused group is described by the result range, the expired search message or the empty Lightbox message. The two catalogue references were followed to page two. Their observed focus was at the document. [AnkerGames catalogue](https://ankergames.net/games) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/file-list/) · [PortWatch](https://portwatch-vi.xyz/#watchlist)

**Lightbox feedback in an album.** The signed-in AnkerGames Subnautica detail places Favorite beside the item actions. PortWatch puts its Watchlist toggle beside the named section and keeps each build’s status beside its name in Race. In 4cms the result belongs to the album’s image section. A visible image gets a named confirmation and a keyboard link to its card. The receipt uses the title only if the published image is still accessible on that album page. The comparison covered the visible controls and status placement. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Watchlist](https://portwatch-vi.xyz/#watchlist)

**Lightbox collection feedback.** The signed-in AnkerGames detail view presents saved states with the Favorite action. The PortWatch Watchlist names the list and shows the count with its disclosure control. In 4cms, the confirmation sits with the saved collection and the URL identifies the page that remains after the action. The reference observation covered the menu and the list layout. [AnkerGames detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch Watchlist](https://portwatch-vi.xyz/#watchlist)

**eCard correction and confirmation.** The signed-in AnkerGames report dialog keeps the selected item visible while it asks for structured input. PortWatch ties “Report a test” to the specific entry in “The race”. 4cms keeps the media context across composing, previewing and correcting an eCard. The error links and receipt use native focus targets. The reference observation stopped at the form and entry actions. [AnkerGames detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch](https://portwatch-vi.xyz/#race)

**Published image dates.** In the live CrozzTube ACP, Content shows a publication date by each item and sends edits to Creator Studio. The WoltLab ACP media list returned to sign-in. In 4cms, the existing direct input and filters display their time zone, with validation attached to the relevant field. The separate calendar interaction remains an open idea. [CrozzTube ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab ACP media](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**Featured media return.** The signed-in AnkerGames detail view offers distinct home, catalogue and genre destinations. PortWatch links to named positions in its long home page. 4cms combines those principles with a labeled return to the exact featured item and keeps album navigation available on the detail page. The comparison covered the public detail and in-page navigation surfaces. [AnkerGames detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch](https://portwatch-vi.xyz/#race)

Work on one complete task at a time. Include related ACP settings and public screens when the same task uses both. Prioritize small changes that unblock a task or establish a reusable component. Schedule larger changes after those dependencies. Capture feedback on other tasks here and keep it available for their own review.

Every action in the register below starts with its visual review open. Record separate findings for listing, creating, editing, confirming, cancelling and recovering from errors, even when they share a route. A shared layout change or a passing request leaves those reviews open. Include dialogs, menus, permission variants, plugins, setup and standalone notices.

For each action record the user’s task, the actual reference screen and interaction inspected, what fits 4cms, what was left out and why. Compare the resulting screen and its return path on desktop and mobile. Attach the revision, observed states, evidence and remaining issues to the handoff. Keep local screenshots private. If a necessary comparison is missing, leave the decision open and consult the owner before a fundamental redesign.

The category hierarchy combines WoltLab ACP handles with CrozzTube’s separation of page and row actions. Explicit placement complements dragging for keyboard and touch. Image ratings and discussion sit near the title as on the AnkerGames detail page. The brief summary follows PortWatch’s emphasis on immediate status. Retain the compact rankings. For each remaining view, assess tiles for visual comparison, lists for comparing precise values and disclosures for occasional detail. Keep errors and primary actions reachable.

Review every public and ACP screen from the visitor’s or editor’s perspective. Make the title and current scope, result or state, and primary next action apparent at a glance. Align comparable information across entries. Keep secondary actions with their entries and reachable by keyboard and on narrow screens. Compare the rendered screen before and after changes in populated, empty and restricted states.

Choose controls by the data and action. Use multi-line fields for free-form descriptions, labelled selection for discrete choices, and sliders for bounded ranges where an approximate value is useful. Offer an exact input when precision matters. Keep status text visible when colour or icons carry meaning.

**ACP settings search.** CrozzTube ACP’s Website Configuration groups fields under visible headings such as Branding and Typography and shows the global search separately. Its visible configuration screen has no matching field finder. The WoltLab ACP URL opened its login screen. The authenticated settings comparison remains open. For keyboard navigation within field results, 4cms follows its existing ACP page search. The result retains its section name and opens the actual setting in either section. Browser evidence covers 320 and 1080 pixels. [CrozzTube ACP](https://crozztube.local:8443/admin/website-configuration) · [WoltLab ACP](https://shr1nkr-qa.localhost/acp/)

**ACP timestamp editors.** The signed-in WoltLab article editor was checked at `article-add/`. The Date field reports `datetime-local`, places calendar and time in one input, and exposes a separate browser picker button. Clicking that control and dismissing it left the value and article form intact. 4cms applies the combined control to saved timestamps in the published image, pending image, comment and account editors. It keeps seconds to preserve existing values. List filters retain calendar-day input. The CrozzTube article counterpart was not exposed in the open browser tabs. [WoltLab article editor](https://shr1nkr-qa.localhost/acp/index.php?article-add/&isMultilingual=0)

**ACP date entry · joint design review.** On 5 December 2026 the signed-in WoltLab ACP showed native date and time range inputs in the media filter for upload and last download and in the user filter for registration and last activity. Each pair has separately labelled bounds. WoltLab also provides a day-only range. An earlier live CrozzTube ACP content check showed two date-only upload bounds under More Filters. [WoltLab media](https://shr1nkr-qa.localhost/acp/index.php?media-list/) · [WoltLab users](https://shr1nkr-qa.localhost/acp/index.php?user-list/) · [WoltLab day filter](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/view/filter/DateFilter.class.php) · [CrozzTube ACP](https://crozztube.local:8443/admin/content)

The 4cms image, comment and user lists each parse and compare dates in a different path. Date-only upper bounds currently exclude the selected day. Images use the gallery offset. Comments and user filters convert dates through the database session. Proposed behavior for image and comment lists is an optional calendar-day range in the existing advanced filters. Only offer time precision where the workflow needs to distinguish events within a day. Keep precise timestamps in authorized image and comment editors, including round trips of existing values. Registration suits day filters by default. Assess last activity separately because a short time window can be useful. Display-only timestamps need no input. Refactor shared parsing, field errors and range boundaries with an explicit local time zone. Preserve existing links and stored timestamps, test daylight saving transitions and retain distinct save rules for editors. The image and comment lists now implement the day-only version. Existing precise comment links retain the database time zone, which is identified beside the fields. Saved-time editors keep their separate workflows. The user directory now groups registration and last activity separately under its advanced filters. Both use the shared day range. Precise criteria already stored in the search session still use the original database time zone.

**Joint review · image tags**

**Live ACP comparison.** On 5 December 2026 the signed-in WoltLab ACP showed a Tags table with sortable usage, bulk actions, an add button and a separate form with Name and Synonyms fields. The authenticated WordPress ACP was absent from the open tabs. Its official documentation places creation and the tag table together. In 4cms one direct Tags link opens the catalogue. A compact editor above the list creates tags or previews a rename. The same filtered rows remain visible. Usage counts open the exact image list. The earlier live CrozzTube ACP editor check remains the reference for media form styling. [WoltLab list](https://shr1nkr-qa.localhost/acp/index.php?tag-list/) · [WordPress tag screen](https://wordpress.org/documentation/article/posts-tags-screen/) · [CrozzTube ACP](https://crozztube.local:8443/admin/content)

**Central tag management · delivered locally, awaiting owner acceptance.** WoltLab 6.3 provides the reference for the searchable catalogue, usage links, suggestions and central renaming. In the CrozzTube ACP editor, the tag field sits next to title and description with its limits visible. 4cms keeps this placement in the media forms and uses the existing chip field. The ACP library links each positive count to the exact image filter. The rename preview separates library and pending usage. The published tag keeps its ID after renaming. The live CrozzTube editor and the WoltLab source were checked. The authenticated WoltLab screen remains unverified. [WoltLab tag list](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/gridView/admin/TagGridView.class.php) · [WoltLab rename form](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/acp/form/TagAddForm.class.php) · [CrozzTube ACP Content](https://crozztube.local:8443/admin/content)

1. **Entry and removal · keep as implemented.** The owner confirmed the removable chips and current entry behaviour on 4 December 2026 after trying the input. Enter or a comma completes a keyword. Spaces preserve phrases such as “blue hour”. Chromium verified published and pending ACP edits, batch creation, gallery upload and contributor edits at 320, 918 and 1440 pixels. The gallery upload also passed the comma-separated fallback check with JavaScript disabled. These browser checks submitted no media changes.
2. **Detail page presentation · owner accepted the local result on 4 December 2026.** Show up to three short, distinct tags at the end of the media facts. A disclosure names the remaining count when a preview is shown and works without scripts. AnkerGames groups genre links after its summary and core facts. The live PortWatch Watchlist shows a count before revealing secondary entries. 4cms applies those patterns to secondary tag links scoped to one medium. [AnkerGames detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch](https://portwatch-vi.xyz/#watchlist)
3. **Search from the detail page · implemented locally.** A visible tag opens results for that full assigned tag. The active tag remains visible and is retained through refinement and the return from a media detail.

**Naming · implemented locally.** Use “Tags” for media tags in the gallery and ACP. The visible terminology covers upload, editing, moderation, filters and search. Treat the embedded IPTC keyword field as source metadata. A wording change needs no storage migration.

**WoltLab comparison.** The 6.3 Core template shows a dedicated list for tagged content and allows visitors to switch content types with result counts. The Database manual documents separate controls for assigning and displaying tags. In 4cms, detail-page tags already open a list of media with the exact assigned tag. Consider content-type switching when multiple types can be browsed. The opened WoltLab tab was inaccessible in this chat, so the exact visual placement on its detail page remains unverified. [Tagged content template](https://github.com/WoltLab/WCF/blob/6.3/com.woltlab.wcf/templates/taggedListView.tpl) · [WoltLab Database manual](https://manual.woltlab.com/en/wsdb-databases/)

**Shared review · central tag management.** The WoltLab 6.3 ACP source shows a searchable, sortable tag list with usage counts, language and synonym information. Counts above zero link to the matching content. Its tag input offers suggestions from the existing catalogue. The local ACP opened its sign-in screen on 5 December 2026. Its authenticated visual layout remains open. The owner accepted the overview, suggestions and global renaming with stable IDs. Synonyms remain a separate feature proposal. [WoltLab tag list](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/gridView/admin/TagGridView.class.php) · [WoltLab tag input](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/acp/templates/tagInput.tpl) · [WoltLab tag suggestions](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/data/tag/TagAction.class.php)

**Live reference follow-up.** The current browser's tab list opened the public WoltLab Plugin Store and the signed-in AnkerGames detail page for Hela. The older shared references had failed. Hela groups genre links after its summary and core facts, below the title and item actions. Each genre leads to a corresponding catalogue view. 4cms groups tag links at the end of the media information. Leave the local WoltLab ACP comparison open until its tab is available. [AnkerGames detail](https://ankergames.net/game/hela-of-mice-magic)

**Editor follow-up · implemented locally.** Existing tags and text entry share one field. Users can select tags by pointer or Left Arrow and Enter, edit the selected text and confirm with Enter or comma. Clearing text only removes the old tag after explicit confirmation. Escape cancels an active edit. The native comma-separated field remains available without scripts.

**Shared review · suggestions in the tag field.** The WoltLab 6.3 source connects its tag field to a server-side prefix search. The endpoint checks permission to view tags, accepts exclusions and an optional language filter, and returns at most five results. 4cms offers suggestions below the current field after two characters. It omits tags already selected in that field and supports keyboard, mouse and touch. Free tags use Enter or comma, and spaces remain part of a name. Gallery forms suggest tags from visible published media based on category and image permissions. The authenticated WoltLab layout remains unverified. [WoltLab tag field](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/acp/templates/tagInput.tpl) · [WoltLab suggestion endpoint](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/data/tag/TagAction.class.php)

**Exact tag navigation · current search check.** The text search index drops short terms such as “KI”, reserved terms such as “und”, and terms above its length limit. It normalizes “Größe” and “Groesse” to the same entry. The existing keyword-only filter uses this index. The dedicated tag link searches full assigned tags. The local checks cover title-only matches, overlapping tags, phrases, punctuation, short and long tags, media visibility, pagination and return from a media detail.

**Shared review · consistent tag interpretation.** A read-only probe on the existing PHP 8.5.13 and MariaDB 10.11 development services compared the input parser, ACP presence filter and count, and exact gallery match with synthetic strings, without submitting a browser form. They agree on separator-only data, nonbreaking spaces, the full multiword tag and the tag named `0`. Two invisible characters expose a difference. The input parser trims U+FEFF at the edge. PHP and MariaDB retain it as part of a tag. PHP and MariaDB trim U+0085, while the input parser retains it. Neither appeared in the 25 images or the one pending image in the current demo. The existing ACP count treats duplicate occurrences on one medium as one tag. If we proceed with the tag overview, agree on one interpretation for entry, counts and exact results before sharing the data with that view. No stored values were modified in this check. Evidence under `.local/evidence/tag-management-consistency-*`.

**Shared review · demo counts and the image-list destination.** The current ACP library contains 25 media items, two of which have eight distinct assigned tags between them. The pending upload has no tags. The read-only snapshot counts each medium once per tag. The exact guest gallery search for “Geometrie” reported two results. Both methods produced the same counts for the eight demo tags. The current ACP “Tags contains” filter also matches parts of longer tags. A synthetic row with “Geometrie in Farbe” demonstrated why the proposed usage count should link to an exact filter. The proposed first view counts records from the same library as its destination. Pending uploads would keep their separate queue. Evidence under `.local/evidence/tag-management-demo-overview.*`.

The entry proposal comes from the owner's [ideas list](IDEEN.md). Record the owner's decision and rationale per item before scheduling any resulting implementation.

**Gallery search · remove an active filter**

On AnkerGames' Subnautica detail page, the written-reviews quick filter was toggled off and back on. In PortWatch Race, activating Linux changed its pressed state and pressing it again removed the scope. Both examples keep the filter controls by the list. In 4cms, explicit Album and Tag buttons under the result count remove a single criterion from the saved search. The demo retained the term and selected field when removing the tag, recovered a result after removing Nachtlicht from an empty search, and returned from page two to page one at the same size and list view. Removing the last filter focused the search field. [AnkerGames reviews](https://ankergames.net/game/subnautica#reviews-section) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Gallery search · header and direct image suggestions**

In the public WoltLab Plugin Store the search button reveals the field beside the header and focuses it. Submitting “Kalender” opened a result page with the original query and expandable filters. In the AnkerGames Subnautica tab, typing “Subnaut” showed three title links and an all-results link. An invented title showed the explanatory empty state. PortWatch's Race list updated its scope when the Linux filter was activated. The 4cms comparison found one image for “Gewebe”, two for the exact tag “Geometrie”, and none after adding Nachtlicht. Changing the album to “All albums” restored both tag results. The header now uses a compact disclosure with up to five visible title-prefix hits and existing album suggestions. Enter from the field goes to the full gallery results. Active album and tag filters can be removed separately below the result heading, including when there are no matches. Other criteria, page size and view remain in place. The result list restarts on page one. Removing the last criterion opens and focuses the search form. [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/) · [WoltLab header source](https://github.com/WoltLab/WCF/blob/6.3/com.woltlab.wcf/templates/pageHeaderSearch.tpl) · [AnkerGames](https://ankergames.net/game/subnautica) · [PortWatch](https://portwatch-vi.xyz/#race)

**Gallery search · refine an empty result**

AnkerGames distinguishes direct search by title or Steam ID from its filter action, and its company directory puts the criteria before the result list. The WoltLab Plugin Store states the search scope. PortWatch's project documentation associates status with the corresponding entry. In 4cms the search shows the criteria before results and opens the same form when correction is possible. Profile searches offer a scope-preserving reset when relevant. The allowed album selection follows ACP category permissions. Direct comparison with the live PortWatch view and empty results on the reference sites remains open. [AnkerGames search](https://ankergames.net/) · [AnkerGames directory](https://ankergames.net/companies) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

The live AnkerGames quick search focuses its input and offers a separate Filter link. PortWatch places sorting next to the list it changes. 4cms opens its advanced form at the keyword input and moves the focus to the result group after submission. A no-match result links its explanation to that focus target and keeps the filters open. The equivalent focus after submission in the references remains unverified. [AnkerGames](https://ankergames.net/game/subnautica) · [PortWatch](https://portwatch-vi.xyz/#watchlist)

**Lightbox · feedback and opening saved media**

The public AnkerGames detail puts the favourite action next to the item controls. PortWatch's project documentation associates recorded changes with individual entries. In 4cms the result belongs to the originating gallery page and a successful addition links to the Lightbox. The user can do another task in a separate tab and still see the first result on its return page. The current category permissions continue to govern saving media. The signed-in favourite action on the reference and the live PortWatch view remain unverified. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

**ACP image deletion · scope and return.** The live CrozzTube ACP Content row menu places deletion after actions such as Edit content and visibility changes. The WoltLab ACP media list returned the sign-in screen. In 4cms the review puts overall counts before the named entries and keeps exact dependencies and file choices visible. Cancel routes to the specific row or list, and the post-delete feedback focuses before the return. The confirmation flow and effects in the references remain unverified. [CrozzTube ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab ACP Media](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**ACP image editor · invalid fields.** The live CrozzTube ACP “Edit Video” form labels its title, description and tags in the editor and displays its required title and limits with the fields. The WoltLab ACP media route opened the sign-in screen. 4cms keeps its field-level messages and uses the same labels in the focused error summary. The authenticated WoltLab editor and rejected saves in the references remain open for comparison. [CrozzTube ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab ACP Media](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**ACP image editor · save confirmation and return.** The live CrozzTube ACP Content row action opens a dedicated “Edit Video” page with an explicit “Save changes” control. Its save step was observed up to the button. The WoltLab media route opened the sign-in screen. 4cms keeps the editor open after a save, focuses a confirmation scoped to this request, and offers the original row or batch beside it. The authenticated WoltLab comparison remains open. [CrozzTube ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab ACP Media](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**ACP media list · focus after search.** The populated CrozzTube ACP Content page groups primary filters above its table and puts a result-range counter next to pagination. The WoltLab ACP media URL returned the sign-in screen in this check. Earlier observations cover its grouped media filters. In 4cms the count appears at the next task, directly above the list, and native navigation focuses the count or the appropriate empty or error message. The authenticated WoltLab comparison after filtering remains open. [CrozzTube ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab ACP Media](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**ACP media list · applied filters.** The CrozzTube ACP Content page places its main filters by the list. Its source puts advanced fields behind More Filters. The WoltLab ACP Media source renders labels and values for active filters through its shared grid view. 4cms puts removable filters after the result heading, keeps ordering separate and opens advanced fields on validation errors. The last visible 4cms tab was signed out, so the populated and empty states were reviewed in an isolated ACP fixture. The authenticated WoltLab reference remains open. [CrozzTube ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab ACP Media](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**ACP media list · scan grid cards with long labels**

The live CrozzTube ACP Content table kept row actions beside each item and used compact summaries beside long titles. The WoltLab ACP media list returned its sign-in screen. 4cms keeps its two existing views and aligns status and facts across neighbouring grid cards. The full labels wrap inside the card, including the file disclosure. The authenticated WoltLab states remain unverified. [CrozzTube ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab ACP Media](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**Native album choice · full paths.** The live AnkerGames media detail keeps the catalogue path in its breadcrumbs. The live PortWatch Race places a labelled select next to the controls that determine its scope. 4cms uses the available ancestor path inside each option in its existing native category picker. The signed-in reference detail and the live Race informed path visibility and control placement. Both Küstenlicht albums remain distinguishable without scripts, and the same category visibility scope applies to the menu and picker. [AnkerGames detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Album suggestions · keyboard navigation.** The live AnkerGames quick search shows a short list of named destinations and a separate link to all results. The live PortWatch Race places its scope controls above the list. 4cms keeps native links with ancestor paths in both the menu filter and the gallery search dialog, with a predictable keyboard path from the field into the list and back. The public search still submits from its input. [AnkerGames detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Media discussion · return to the title.** The signed-in Hela detail at AnkerGames places comments on the same page as the media and provides a global return to the top. PortWatch names and links the Race section near the top of its long home page. 4cms makes the two directions local to the current media detail. The comment count links to the discussion and a labelled return in the discussion header focuses the same media title. The links keep the locale and catalogue context. [AnkerGames detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch](https://portwatch-vi.xyz/#race)

The 4cms demo saved “Signal in Senfgelb” from its image detail, followed the receipt link to the Lightbox, and removed the same image from its card. The existing “Serpentinen im Abendlicht” entry stayed in the collection. German screens alternate between “Lightbox” and “Leuchtkasten”, and differently sized metadata stacks place the remove buttons at different heights. The collection showed its existing ZIP link. This walkthrough stopped before initiating a download.

On AnkerGames’ signed-in Subnautica detail, opening the menu showed the Collections link. Its Favorite control remains with the item. On PortWatch at `/#watchlist`, opening “Show 26 projects” exposed the Watchlist table. The two references show where to place an entry-level action and a destination. Private collections and their ZIP export were not demonstrated in either reference. In 4cms the navigation link opens the saved list. The remove controls are proportional to the cards, and the ZIP action reports the checked local scope. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Watchlist](https://portwatch-vi.xyz/#watchlist) · [Verification](PROJECT-STATUS.md#saved-images-and-zip-count)

**Thumbnail generation · automatic upload and manual repair**

On demo revision `c453adf`, the gallery upload settings had automatic thumbnails enabled with GD, proportional resizing to 100 pixels and quality 75. The public upload code generates a thumbnail for a supported local JPEG, GIF or PNG upload when the uploader supplies no thumbnail. A submission awaiting moderation uses pending storage. The walkthrough checked the upload settings and source. It did not submit another image.

In the existing demo, the category thumbnail directory was temporarily replaced by an empty writable directory. The Passstraßen album showed a placeholder for “Serpentinen im Abendlicht”. The Auto-Thumbnailer at `admin/thumbnailer.php?action=checkthumbnails&cat_id=7` offered the single eligible image. Generating it at 100 pixels, proportional, quality 75 returned “Fertig!”. The gallery used a separate 100 × 66 JPEG named `thumb-6-4f03e2df7a2d7716.jpg` under `data/thumbnails/7/`. Restoring the original assignment and read-only mount left identical original and existing preview files. Local captures are in `.local/evidence/thumb-walkthrough-*.png`. The first test assertion used the wrong receipt text. The generated file, its database reference and the gallery render were verified separately.

For the redesign, WoltLab’s signed-in media list at `media-list/` opened its Filter dialog and showed no entries. Checking against populated WoltLab rows remains open. CrozzTube Content opened its additional filters and its Upload Content action led to the video upload form with a separate thumbnail control. The reviewed CrozzTube screens did not show a corresponding thumbnail repair action. In 4cms, the repair report puts missing thumbnail candidates first, explains the skipped rows, displays the configured defaults and collapses the one-off options. [WoltLab ACP Media](https://shr1nkr-qa.localhost/acp/index.php?media-list/) · [CrozzTube ACP Content](https://crozztube.local:8443/admin/content) · [Verification](PROJECT-STATUS.md#repair-missing-thumbnails)

**Server import · review registration and image processing.**

At revision `34dac02`, the modern ACP `admin/checkimages.php` scanned the WebP demo album. It showed one selectable PNG, two already registered images and one invalid file as unsupported. The title was editable. The classic import link preserved the category. Its scan preselected automatic resizing and thumbnail creation, with the larger-file copy option off. IPTC title, description, keywords and date had independent controls. The walkthrough stopped before registration and removed the temporary files. Evidence is under .local/evidence/server-import-next-live.log and .local/evidence/server-import-next-{preview,classic}.png.

The WoltLab ACP search opened Data Import with no configured source. In CrozzTube Content, Mass Import showed URL entry, batch size and duplicate checking selected by default. The video-specific dialog was cancelled. A comparable registration flow for locally staged images remains unobserved in both references. Discuss showing thumbnail status, optionally generating missing thumbnails and directing original replacement to its separate maintenance action.

The approved change adds thumbnail status to each eligible row and an initially checked generation control. The live demo submitted new, supplied and unchecked thumbnail cases through the modern form. It verified the stored previews and a WebP response in the album. The classic scan continues to offer IPTC and thumbnail settings and now leaves original transforms to maintenance. [Verification](PROJECT-STATUS.md#thumbnails-during-server-import)

### Gallery comment form

In the existing demo at revision `847dae4`, the German detail page `details.php?image_id=13&l=deutsch#comments` showed two comments below “Gewebe aus Licht und Schatten”. “Kommentar posten” jumped to the form. Selecting draft text and activating Bold opened the legacy prompt. Dismissing it left the draft unchanged. Source review confirms that accepting the prompt appends a separately entered BBCode passage. The form offered no preview. The test draft was cleared without submitting.

On AnkerGames `/game/subnautica`, “Kommentar hinzufügen…” opened a compact toolbar and an editable message area on demand. The submit button was disabled for an empty draft. Cancel closed the editor. On PortWatch `/#watchlist`, individual build cards offered a “Report a test” link. A comparable comment editor was not observed on that route.

The walkthrough led to a proposal for a compact toolbar that formats the current selection and a preview using the published rendering rules and existing posting permissions. [AnkerGames](https://ankergames.net/game/subnautica) · [PortWatch](https://portwatch-vi.xyz/#watchlist)

Approved and implemented on revision `bae0e98`. The composer opens on demand. The primary formatting actions work on the selection, with the remaining BBCode controls under More. Preview keeps the composer open and shows the draft body in a sandbox using the published formatter. The live demo covered keyboard operation and the native script-free form. [Live verification](PROJECT-STATUS.md#gallery-comment-composer)

The integrated browser displayed a blank frame while the preview text was present inside it. Revision `4a6ca60` renders sanitized formatting in the gallery page. The same browser showed the existing draft in Dark and Light. [Follow-up verification](PROJECT-STATUS.md#gallery-comment-composer)

### Spam protection for guest comments

On demo revision `20a4562`, the guest composer on image 26 displayed distorted characters as an image, a code field and a refresh button. Activating the refresh button loaded a new image and kept the existing draft preview visible. No alternate challenge was visible on this form. The walkthrough entered no answer and submitted no comment.

In the signed-out discussion on AnkerGames `/game/subnautica`, the comment entry opened sign-in. PortWatch's “Report a test” under `/#watchlist` opened `/lab/#report/larp-amd` with Fluxer sign-in and disabled report fields. These visits establish the guest entry points. Verification after sign-in and a comparable guest challenge remain unobserved. Discuss an accessible check at submission for albums that permit guest comments, together with the recovery path if the check needs repeating. [AnkerGames](https://ankergames.net/game/subnautica) · [PortWatch](https://portwatch-vi.xyz/#watchlist)

Revision `33dd66a` replaces the image in the modern guest composer with a plain-text question. In the demo, Tab reached the answer, Preview worked with it empty, and a wrong answer returned a new question and the same draft. The remaining forms use their existing paths. [Verification](PROJECT-STATUS.md#guest-comment-verification)

### Tag synonyms

On 6 December 2026, the WoltLab ACP tag-list route declined the connection. The previous authenticated check showed the Name and Synonyms fields. The 6.3 code attaches alternatives to a main tag. A WoltLab tag-editor path transfers existing assignments and removes duplicate assignments. The earlier CrozzTube media editor was used for tag field placement. A corresponding CrozzTube merge control and a live WoltLab merge result have not been verified. [WoltLab tag form](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/acp/form/TagAddForm.class.php) · [WoltLab tag editor](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/data/tag/TagEditor.class.php)

4cms adds the action inside the existing editor. The preview names the main tag and alternate name and counts affected library and pending images. Only confirmation writes the relationship. Suggestions, image links and the gallery filter display the main name. On `571e1df` the demo merged one existing image assignment, retained the old tag ID, and returned the image for an exact alias search. The joint walkthrough on 7 December 2026 showed the same steps visibly in the ACP and the gallery; the captured old address carried the main tag afterwards. Revision `afbb35a` also removes the duplicate's separator from the keyword field during a merge. [Acceptance](../.local/evidence/tag-synonyms-live-acceptance-run1.log) · [Fix](../.local/evidence/tag-merge-separator-verification.log)

### Subscribe to RSS feeds

On demo revision `c75897e`, the footer link labeled “RSS” opened three different RSS 2.0 documents directly in the browser. The gallery index linked to newly added media, album 16 to that album's images, and image 26 to its comments. The album feed matched the address advertised for automatic discovery. The comment feed had no items, consistent with the gallery showing zero comments. The visible link label did not identify which updates it covered.

PortWatch announced its news feed through automatic discovery under `/#watchlist`. No comparable link or discovery entry was visible in the reviewed public WoltLab Plugin Store. The earlier AnkerGames detail reference did not show a comparable link. Discuss a contextual label and an action to copy the address into a feed reader, with brief feedback. Existing RSS URLs already provide the required data. [PortWatch](https://portwatch-vi.xyz/#watchlist) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/)

Revision `6311ffb` labels each scope and adds copying beside the link. The user-facing action copied the existing address by keyboard on all three pages and showed a short confirmation. The native anchor and discovery address still matched. [Verification](PROJECT-STATUS.md#rss-subscription-links)

On 7 December 2026 the gallery, album 16 and the comment feed of image 26 were requested twice for reading. All three answered HTTP 200 with `private, no-store` and kept their item counts (10, 2 and 0). The channel `pubDate` changed on every request, including the empty comment feed. None of the feeds supplied `channel/language` or an `atom:link` with `rel="self"`. The observation was the starting point for I-16.

The channel date is now the newest entry's date and is omitted for an empty scope, alongside `language` and `atom:link rel="self"`. Two requests per scope are byte-identical in the demo, and the item counts and permission filters stayed unchanged. The joint acceptance in the visible browser covered the gallery, album 16 and the empty comment feed through the gallery footer. [Verification](PROJECT-STATUS.md#stable-rss-channel-data) · [Acceptance](../.local/evidence/rss-feed-acceptance-run1.log)

### Image approval after user uploads

On demo revision `f545c42`, the ACP queue at `admin/validateimages.php` showed “Schatten im Innenhof” in “Interne Auswahl”, with “Zurückstellen” selected. The queue names the destination album without summarizing its effective visibility after approval. Its Edit link opens the pending image editor. A separate synthetic pending JPEG with IPTC showed no credit status in either view. Approval was selected in the form without submitting. The temporary file and row were removed. The existing approval code carries a previously confirmed credit into the published entry. [Queue](../.local/evidence/moderation-next-acp.png) · [Editor](../.local/evidence/moderation-next-editor.png) · [Run](../.local/evidence/moderation-next-acp.log)

In CrozzTube ACP `/admin/reports`, “Review queue” and the row actions exposed the waiting state, review and resolution controls for a report. The local WoltLab ACP media list and its navigation did not expose a gallery approval queue. WoltLab’s Gallery 6.3 walkthrough documents the pre-upload moderation notice, and its developer documentation confirms gallery moderation queue entries. Discuss showing effective album visibility and the credit state next to the existing 4cms approval decision. [WoltLab Gallery walkthrough](https://www.woltlab.com/article/361-neuerungen-in-woltlab-suite-6-3-hochladen-und-bearbeiten-in-der-galerie/) · [Gallery developer documentation](https://docs.woltlab.com/6.3/migration/wsc62/gallery/)

The implemented view on revision `95f1ddb` shows visibility and credit status above the approval control. The existing demo showed “Schatten im Innenhof” as visible only to administrators. Synthetic pending images exercised public and restricted destinations, an available proposal, a valid confirmation and changed file details. At 390 pixels, the approval control remained usable by keyboard. The demo check stopped before submission, verified unchanged files and rows, and removed the fixtures. [Desktop](../.local/evidence/moderation-approval-desktop.png) · [Narrow layout](../.local/evidence/moderation-approval-mobile.png)

### Image information in the gallery

On demo revision `3d05533`, the guest image detail page at `details.php?image_id=37&l=deutsch` named the uploader separately and showed closed IPTC and EXIF disclosures for a synthetic JPEG. Enter opened both. IPTC listed the test photographer, credit and source. EXIF listed the camera and capture date. An isolated Chromium run with JavaScript disabled confirmed both disclosures on a second temporary record. A regular demo image without embedded metadata showed neither group. The temporary records and file were removed. Local evidence is under `.local/evidence/metadata-next-live-iptc.png`, `.local/evidence/metadata-next-live-exif.png` and `.local/evidence/metadata-next-live.log`.

The WoltLab ACP search for EXIF opened “EXIF-Daten in Bildern entfernen” at `index.php?option/8/&optionName=image_strip_exif#category_general.system`. The setting was enabled and described saving extracted EXIF data to the database and removing it from the image file when applicable. This baseline check covered the ACP setting. It informed the proposal to confirm a public image credit and keep technical metadata available on demand. [WoltLab documentation](https://www.woltlab.com/article/335-neuerungen-in-woltlab-suite-6-2-mehr-komfort-im-editor-und-bildkomprimierung/)

On the follow-up, the WoltLab Workbench opened the signed-in ACP. Opening the filter at `media-list/` showed title, uploader, date and images-only fields for an empty list. WoltLab’s published Gallery 6.3 walkthrough shows when metadata is entered during upload and uses the same editor for a single or multiple images. CrozzTube ACP `/admin/content` led through “Upload Content” to the studio’s title, description, thumbnail and visibility controls. The 4cms upload receipt keeps the proposed credit next to its confirmation. The ACP batch links to the image’s credit section, and server import asks per image. The reference screens reviewed demonstrate the placement of metadata and publication controls. The WoltLab 6.3 Gallery walkthrough is vendor evidence for the Gallery module. [WoltLab Gallery walkthrough](https://www.woltlab.com/article/361-neuerungen-in-woltlab-suite-6-3-hochladen-und-bearbeiten-in-der-galerie/) · [CrozzTube ACP](https://crozztube.local:8443/admin/content) · [Demo verification](PROJECT-STATUS.md#confirmed-image-credits)

**Auto-Image-Resizer · review originals and thumbnails separately.**

On revision `2c683be`, 4cms ACP defaulted to the image file at `admin/resizer.php?action=selectoptions`. The two WebP demo images showed a planned change from 480 × 320 to 240 × 160 pixels. Switching to thumbnails showed 100 × 66 to 80 × 52 pixels. Both reports displayed the target dimensions and required private recovery storage in the demo before offering a write action. Original checksums matched the uploads after the walkthrough. Evidence is under .local/evidence/resizer-next-walkthrough.jsonl and .local/evidence/resizer-next-{media,thumb}.png.

WoltLab's `media-list/` filter dialog displayed the images-only option and the media list was empty. CrozzTube Content exposed watch, edit, visibility and delete actions on a row. Its edit action opened the studio. A comparable ACP resize flow remains unobserved in both references. Discuss using existing thumbnails as the default in 4cms and whether original replacement needs its own explicit maintenance action.

The approved split is implemented. In the demo, the thumbnail check used the gallery defaults and offered only thumbnails. A separate link opened original maintenance with a warning and its own write action. The no-script browser run verified file selection, both receipts, the correct gallery files and the sign-in return. The equivalent reference workflows remain open. [Verification](PROJECT-STATUS.md#separate-thumbnail-and-original-resizing)

**WebP · upload entry points, previews and originals**

The live 4cms album Passstraßen loaded `data/thumbnails/7/mountain-switchbacks.jpg` at 560 × 374, and its image detail loaded `data/media/7/mountain-switchbacks.jpg` at 1024 × 683. In the existing demo, the signed-in ACP batch entry and the public gallery upload form, including its optional thumbnail, were opened. A guest received HTTP 403 at the gallery upload URL. The category permits uploads by registered users and reserves direct publication for administrators. The upload allowlist omitted WebP and GD in that baseline build did not support WebP. This initial walkthrough did not submit an upload.

WoltLab’s signed-in media list at `media-list/` showed its upload entry and the image-only filter. It was empty. Searching for WebP in that ACP returned no results. WoltLab 6.3 documents shared processing for attachments and media, and the Gallery uses Core’s upload pipeline and WebP thumbnails at several sizes. It can also convert uploaded originals according to configuration. For decision I-09, the 4cms proposal is to share processing between upload entry points while preserving each entry’s permissions, preserve uploaded originals byte for byte, and begin with a separate WebP thumbnail for frequently used previews. A larger display copy can be assessed separately with the image viewer and homepage. [WoltLab media](https://www.woltlab.com/article/351-neuerungen-in-woltlab-suite-6-3-medien/) · [WoltLab Gallery technical documentation](https://docs.woltlab.com/6.3/migration/wsc62/gallery/#thumbnails-rotation-and-watermark)

The implementation was exercised in the existing demo by opening the Passstraßen album from the image detail, returning to the home grids and submitting “Serpentinen” from the header search. The browser loaded `thumbnail.php` in all three views and the detail still loaded the 1024 × 683 original. In the CrozzTube ACP Content upload screen the earlier thumbnail review verified the controls for original and preview. The WoltLab ACP list was empty, so submission and hardware conversion settings there remain unobserved. The decision for 4cms is to share thumbnail generation and to offer WebP only from cards. [Verification](PROJECT-STATUS.md#webp-gallery-previews)

**Media detail · original download and guest access**

On revision `4e49f9a`, the signed-in demo used “Herunterladen” on “Serpentinen im Abendlicht”. The received JPEG matched the stored 56,491-byte original. The album requires membership for downloads. The guest could view the same image and the download controls were absent. Opening the download URL directly as a guest returned HTTP 403, a reason and a link back to the image. Local captures are in `.local/evidence/download-demo-{guest,denied}.png`. The detail also offers a single-file ZIP in its Download Options disclosure. Its usefulness is open for discussion under I-23.

I-23 was decided after the live walkthrough. The image now offers the direct download. The generated ZIP belongs to the saved list. Old single-file links show a retirement notice and a return to the image when the current viewer may download it. [Verification](PROJECT-STATUS.md#removal-of-single-file-zip-downloads)

**Media detail · rating feedback and return**

The signed-in AnkerGames detail makes score actions visible beside the title and keeps review filters further down. PortWatch places the score and its meaning together and labels related actions separately, as seen in the live Race section. 4cms keeps the average and count readable beside an explicit link to the form or receipt. The target comes before file facts. The signed-in comparison inspected the displayed controls. External votes were left untouched. [AnkerGames detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch Race](https://portwatch-vi.xyz/#race)

The rating section shows the saved score, an existing vote or why a retry is available or why voting is unavailable. Album, search, ranking and Lightbox retain their return paths. Category permissions determine who can vote.

On demo revision `c20d97c`, “Spätnachmittag im Glashaus” started with no ratings. Selecting 4 with the keyboard and submitting confirmed 4 of 5 points. Reloading showed that the media had already been rated. The album thumbnail showed 4.00 / 5. The rating ranking showed position 5 and one vote. A signed-out Chromium session with a temporary members-only voting rule still showed the average and count and had no ballot. The original rule was restored. Evidence is stored locally in `.local/evidence/rating-review-no-right.png`.

On the signed-in AnkerGames Subnautica page, five star actions and the average with its count appear next to the title. In the signed-in WoltLab Plugin Store, the “Später-Ablage: Kalender” detail shows an average and count near the title. “Rezension erstellen” opens a form where the stars can be selected before the separate submission action. The form also asks for a title and review text. No external rating was submitted. For discussion in 4cms, place the star control at the title, keep an explicit submission action and retain a short standalone vote. [AnkerGames detail](https://ankergames.net/game/subnautica) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/file/8843-sp%C3%A4ter-ablage-kalender/)

The implemented image detail brings the native five-star control, public score and vote count into the title area. The submission returns to the rating region and confirms the result in that same place. In the live demo, arrow keys changed the selection before Enter submitted it. With voting restricted to members, the guest still saw the score and count. The vote and permission used for this check were restored to their starting state. [Verification](PROJECT-STATUS.md#image-rating-at-the-title)

**User directory · return after editing a record**

WoltLab's user manual places editing and single or bulk removal in the user list. Previously inspected CrozzTube ACP Content and Reports attach actions to their individual records. 4cms keeps the row actions tied to the originating user search through editing, membership, personal permissions and removal, including form errors and receipts. The 4cms directory can be used in two tabs with separate searches. The two open ACP reference tabs were unavailable, so their actual post-save return paths remain unverified. [WoltLab user management](https://manual.woltlab.com/en/users/)

**Category changes · confirmation and current location**

In the live CrozzTube ACP the Content page opens a dedicated category-management dialog. The form names the selected category before editing or creating it. The shared WoltLab ACP URL opened its sign-in screen. 4cms keeps the confirmation alongside links to the corresponding tree entry and gallery page, with the current path and effective category-view rule visible beside the operation result. Independent category confirmations and the post-save state in the reference ACPs remain unverified. [CrozzTube Content](https://crozztube.local:8443/admin/content) · [WoltLab ACP](https://shr1nkr-qa.localhost/acp/)

**Category cards · child navigation and permitted media**

The public AnkerGames home distinguishes featured genres from the full list and its collection detail gives the scope before listing entries. The WoltLab Plugin Store keeps counts beside their labels and catalogue sections beside their full-list links. 4cms uses the same scoping principles for the category and its children. The child preview preserves the ACP limit, and the overflow link lands at the complete visible list. Media-view permission applies to the card and the home total. Direct comparison with the live PortWatch view and the corresponding ACP configuration in the reference systems remains open. [AnkerGames home](https://ankergames.net/) · [AnkerGames collection](https://ankergames.net/collection/subnautica-series) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/)

**Album heading and section navigation**

The live AnkerGames Subnautica collection places its item count on the catalogue heading. PortWatch's Watchlist can be reached from its section navigation and names the number of entries at the disclosure. 4cms combines the two patterns for albums with both direct subalbums and media. Each shortcut lands at a focusable section. A collection containing only subalbums explains where its content is, while an empty leaf and restricted media retain their respective notices. Equivalent restricted and empty collection states in the references remain unverified. [AnkerGames collection](https://ankergames.net/collection/subnautica-series) · [PortWatch Watchlist](https://portwatch-vi.xyz/#watchlist)

**Nested albums · return through an ancestor**

The live AnkerGames Subnautica collection shows each level of its collection breadcrumb before the entries. PortWatch's section navigation opens named positions within its long page. 4cms combines the hierarchy with a native focus target on the relevant subalbum card in each ancestor. A guest receives a generic message if that card is no longer available. Equivalent stale or restricted branches in the references remain unverified. [AnkerGames collection](https://ankergames.net/collection/subnautica-series) · [PortWatch Watchlist](https://portwatch-vi.xyz/#watchlist)

**Gallery home · keyboard selection and opening the featured item**

The supplied AnkerGames home screenshot puts indicators and arrows below the featured artwork. The 4cms control strip keeps that location. The W3C carousel pattern informs the linked direct selector and preview panels. Keyboard users can move through the selectors with arrows and proceed directly to the chosen media link. The existing ACP category permissions govern both the starting preview and the enhanced selection. The open AnkerGames tab and live PortWatch view were unavailable for direct interaction. [AnkerGames home](https://ankergames.net/) · [PortWatch project](https://github.com/4lwayz/portwatch-vi) · [W3C carousel pattern](https://www.w3.org/WAI/ARIA/apg/patterns/carousel/)

**Media previews · absent thumbnail**

The AnkerGames company directory uses a small letter mark alongside names in its cards. The WoltLab file page groups thumbnails separately from file facts. PortWatch's project documentation locates the current state on each entry. In 4cms, a common local symbol fills the preview slot for the stored media type. It keeps the title available on the preview link. The spotlights reserve separate space for the symbol and caption. Direct comparison with the live PortWatch view remains open. [AnkerGames directory](https://ankergames.net/companies) · [WoltLab file detail](https://www.woltlab.com/pluginstore/file/9081-saison-stile/) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

**Featured and catalogue items · media type and action**

In the live desktop home, AnkerGames gives the featured entry a short description near its primary action. PortWatch's live dashboard groups short explanatory copy with the status it describes. The 4cms spotlight keeps the image, headline, status badges and action, and inserts a short excerpt where the item has a description. This works with the initial server slide and alternative slides. Direct visual comparison of the reference at mobile widths remains open. [AnkerGames home](https://ankergames.net/) · [PortWatch](https://portwatch-vi.xyz/)

The public AnkerGames home puts platform metadata and actions beside the featured entry. The WoltLab file detail keeps acquisition and file facts near the item. PortWatch's project documentation associates relevant status with each card. The 4cms shared gallery tiles, rankings and spotlight show the type when it distinguishes an item in a mixed catalogue. The home action points to the permitted detail, including on a single preview and without scripts. PortWatch's live view remained unavailable during the earlier media-type comparison. [AnkerGames home](https://ankergames.net/) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/file/9081-saison-stile/) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

**Public profile · author's catalogue and return path**

The AnkerGames company page names the credited company and groups its catalogued games below it. The public WoltLab file page links the publisher next to the file identity. PortWatch's project documentation groups the recorded status with its corresponding entry. In 4cms, the existing media link opens the exact account's gallery results with an author heading and a direct return to the profile. The same scope applies to filters and detail navigation. The PortWatch live page and the linked WoltLab publisher profile were unavailable for inspection. [AnkerGames company page](https://ankergames.net/companies/11-bit-studios) · [WoltLab Plugin Store detail](https://www.woltlab.com/pluginstore/file/9081-saison-stile/) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

**Media operations · waiting and results**

The import, thumbnail and resize forms report a pending submission beside the confirmation. The operation's receipt carries the result. The previous window remains a compact fallback and explains the return path. Direct comparison with the corresponding CrozzTube and WoltLab ACP workflows remains open.

**ACP database backups**

The backup inventory and creation form share one workspace. The full selection is preselected. An expandable area lists the tables with plain-language labels and their technical names. The choice uses labelled checkboxes. Gzip is an optional checkbox. Restore shows the affected tables and row counts with a maintenance confirmation. Deletion confirms the exact file. An unavailable private directory has its own recovery message. The matching CrozzTube and WoltLab ACP screens remain open for direct comparison.

**Gallery download recovery**

The live AnkerGames Subnautica detail places its download next to item actions and keeps the catalogue breadcrumb above them. In PortWatch Race, the report and statistics links are tied to the build. In 4cms a failed download keeps the link to the current detail while the item remains visible. An unavailable item links to its validated source list, with the gallery as the fallback. A ZIP failure keeps its Lightbox page. The reference observations cover visible entry actions. Download failure states in the references remain open. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Administration email**

The compose page places the message beside the recipient chooser on wide screens. The recipient filter preserves selections and fields. The review keeps the final text, account list and send action together. A receipt reports the status from the transport. The equivalent CrozzTube and WoltLab ACP workflow comparison remains open.

**Gallery and ACP sign-out**

The gallery menu gives signed-in users an explicit entry. Its account panel explains the scope and offers cancellation. The existing ACP button uses its own sign-in destination. The linked confirmation and the direct ACP action were exercised separately. The reference workflow comparison remains open.

**Gallery sign-in · return to the current view**

PortWatch Lab's visible login link names the Lab as its return destination. The open AnkerGames Subnautica detail was already signed in and showed item actions in context. 4cms passes the current browse route from its header and keeps it through the login form, with an explicit stale-search state when applicable. The header link and inline form share the same destination. A focused return resumes at the matching card or the existing fallback in an album, a search, a ranking or the Lightbox. Spotlight restores its selected slide and focuses the section. The reference sign-in results remain unverified. [PortWatch Lab](https://portwatch-vi.xyz/lab/) · [AnkerGames detail](https://ankergames.net/game/subnautica)

**Gallery feeds**

The footer and feed discovery advertise the same language-aware URL on the home, album and media detail pages. The feed keeps the current category scope and links back to the matching album, media item or comment. This work covers the existing RSS responses and their entry points. A dedicated subscription view would need comparison with public references.

AnkerGames shows the discussion within the open Subnautica detail. PortWatch advertises a site news feed through browser discovery. The inspected AnkerGames detail has no equivalent feed link. 4cms validates the requested album or discussion before listing entries, including when a reader follows a malformed or outdated address. A dedicated subscription screen remains open. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch News](https://portwatch-vi.xyz/#news)

**File audit and affected images**

Use category selection for scope, independent checkboxes for optional checks, and numeric inputs for precise limits. A result groups the original, thumbnail and relevant actions by image, with plain-language labels for each status. The linked public detail and ACP editor let staff verify the same record in both contexts. The removal selection uses the existing confirmation. Comparison with CrozzTube ACP and WoltLab ACP in equivalent file maintenance states is pending. The broad layout review remains open.

CrozzTube Content puts editing and deletion in the selected row menu. The local WoltLab ACP media list returned its sign-in page. 4cms combines the per-record entry point with a return to the exact audit row after editing or reviewing removal. When the report or row is no longer available, the focus goes to an explanation. The authenticated WoltLab flow and an equivalent file-check return in CrozzTube remain unverified. [CrozzTube ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab ACP media](https://shr1nkr-qa.localhost/acp/index.php?media-list/)

**Long names and compact Lightbox actions in the gallery**

The live AnkerGames Subnautica collection shows consistent cover slots. The live PortWatch Race places each build’s name, state and links in its own entry. In 4cms a short album keeps the compact list in one column on narrow screens. Titles have the available caption width above the Lightbox action, while the thumbnail remains the detail link. Empty and restricted albums retain their messages. The references were inspected for layout and action placement. [AnkerGames collection](https://ankergames.net/collection/subnautica-series) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Home · apply a size to the full lists**

The choice at the bottom of the home page now names the lists it affects. The explicit Apply action returns to a named feedback area with or without gallery scripts. The existing permission-filtered shelves keep their length, and the next album uses the changed preference. Direct comparison with the current AnkerGames and PortWatch tabs was unavailable.

**ACP settings · confirmation after save**

CrozzTube Website Configuration labels its save action for the area it affects. 4cms also keeps the return and confirmation within the affected section. Two submissions can retain their own results even when the administrator changes tabs. The local WoltLab ACP previously opened at sign-in. Its matching save outcome and the result of a write on CrozzTube remain unverified. [CrozzTube ACP](https://crozztube.local:8443/admin/website-configuration) · [WoltLab ACP](https://shr1nkr-qa.localhost/acp/)

**Page size · match the active catalogue**

CrozzTube Website Configuration places a live login and registration preview alongside the settings that affect it. 4cms applies the same proximity to the computed first-visit size and choices for the modern gallery. The AnkerGames catalogue places controls with its results and the PortWatch watchlist groups filters and sorting with the list. The gallery keeps its labelled size control and explicit Apply action alongside pagination. The local WoltLab ACP opened its sign-in page. Its equivalent settings remain unverified. [CrozzTube website configuration](https://crozztube.local:8443/admin/website-configuration) · [WoltLab ACP](https://shr1nkr-qa.localhost/acp/) · [AnkerGames catalogue](https://ankergames.net/games-list) · [PortWatch watchlist](https://portwatch-vi.xyz/#watchlist)

**Album views · keep the last page consistent**

The public AnkerGames catalogue places browsing options at the top of its results. In 4cms the selected view stays available across the server-generated pages, including after a return from media detail. A short last page keeps the chosen card proportions. The public catalogue markup was accessible, while the open AnkerGames and PortWatch tabs could not be inspected in this pass. [AnkerGames catalogue](https://ankergames.net/games-list)

**Category editing · compare saved visibility and keep the draft**

The editor displays the saved category visibility alongside a different draft proposal. A separate link opens the current record after a conflict. The rejected draft stays visible, including the previous placement choice if its target or position disappeared. The native form carries the same saved-state check. Current CrozzTube and WoltLab ACP comparison tabs could not be reached for this pass.

**Category placement · work from a filtered result**

Earlier CrozzTube ACP inspection showed the category dialog as a separate task with its own selection and sort field. The local WoltLab ACP reached sign-in. In 4cms the category’s row action is reachable from a name or status filter. The move dialog shows the full destination level and Cancel returns to the filtered result's menu. Equivalent filtered placement in the references remains unverified. [CrozzTube ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab ACP](https://shr1nkr-qa.localhost/acp/)

**Category placement · confirm the sibling position**

The live CrozzTube ACP category dialog puts Sort order next to the category fields. WoltLab ACP opened its sign-in screen in this check. 4cms shows what a position means within the target branch. Dragging, keyboard entry and touch use the same path and neighbour preview. The existing receipt shows the current position. The authenticated reference confirmation remains unverified. [CrozzTube ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab ACP](https://shr1nkr-qa.localhost/acp/)

**Category placement · preview visibility at the destination**

The existing ordering handle and destination picker stay as documented in the earlier category review. The dialog adds labelled current and destination levels when the parent changes and keeps the confirmation controls in view while the content scrolls. A move uses the same inherited category rule as the gallery and requires a fresh preview after changes to the underlying rules. A direct comparison with the current CrozzTube and WoltLab ACP dialogs remains open.

**Category management · from the tree to the saved gallery**

Earlier reviews found ordering handles and a record breadcrumb in WoltLab ACP and row-specific actions in CrozzTube ACP. In 4cms creation, editing and moving now lead to a visible receipt with the saved path, a link to the affected row and a link to the gallery. The editor opens the saved album beside the draft. Cancel navigates to the associated row, including when creating a child or reviewing deletion. The gallery applies the saved category and inherited permissions. The current reference tabs could not be reopened, so this pass used the existing page structure and the previously recorded reference observations.

CrozzTube Content keeps broader list controls separate from the actions of each record. Earlier WoltLab ACP inspection showed a saved category in the editor breadcrumb. 4cms keeps the bulk controls with the outline and opens the destination path on return alongside the branches the administrator already opened. The current WoltLab ACP opened its sign-in page. Its authenticated tree-state behaviour remains unverified. [CrozzTube Content](https://crozztube.local:8443/admin/content) · [WoltLab ACP](https://shr1nkr-qa.localhost/acp/)

**Find the parent when moving a category**

Earlier inspection of WoltLab ACP showed ordering handles, and CrozzTube ACP kept row actions distinct from page actions. In 4cms the category editor and move dialog share the destination search. It allows name, path and ID, shows the selected branch, and keeps sibling position separate. The result appears in the public gallery breadcrumb after saving. Direct comparison with the two current ACP reference tabs remains open because the chat could not reopen them for this pass.

**Compact gallery shelves and streamlined category rows**

The gallery uses the compact media-list principle of presenting a small thumbnail beside scannable information. The two home shelves provide two compact columns when space permits. Grid equalizes complete cards. Featured slides use the existing New status. [Adobe Experience Manager Assets](https://experienceleague.adobe.com/en/docs/experience-manager-cloud-service/content/assets/manage/search-assets)

AnkerGames’ company directory groups a short visual mark with the name and a count. The WoltLab Plugin Store places counts beside their related items, and the PortWatch documentation associates status with individual entries. In 4cms the compact album keeps title and attribution beside the Lightbox action, and compact lists use the comment icon beside the count. The larger previews retain the comment text. The open reference tabs and equivalent signed-in layouts remain unverified. [AnkerGames directory](https://ankergames.net/companies) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

The category tree uses one always-visible Actions control for subcategory creation, gallery access, ordering and deletion review. The visible drag handle also opens destination selection. The action panel opens without widening or moving the row. Drag instructions appear under About this category list.

**Add images · feedback when opening a batch**

The batch opens at the visible entry count. Tabs retain draft fields and files during switching. Individual validation and partial success remain visible. Review focus after both client and server errors and preserve the no-script entry links.

**Joint review · batch result after saving.** Chromium and Firefox confirmed that opening a batch shows the entry count and active tab, keeps selected files when switching, and moves to the correct field on native validation errors. The current receipt names saved images by slot number only. After a partial save, remaining entries keep their original positions through validation and retry. Saved and remaining entries have distinct numbers. Each Edit link announces the position shown in its row and opens the corresponding saved image. The receipt URL is single-use, which matters when considering a return from the editor to unfinished entries. Discuss showing the entered title beside each status and offering the next action in the receipt. Confirmed saves, recoverable errors and unconfirmed saves need distinct wording. The browser check did not change media. Both ACP reference tabs were unavailable for the current review.

**Returning from the editor after a partial save.** The Cancel link in the saved image editor leads to the image list. In an isolated browser test, Chromium restored the pending entry and its edited title using Back. Firefox returned to a fresh batch. Reloading produced a fresh batch in both browsers. Priority for joint review is an explicit return to the same batch. Decide whether to lead with the next pending entry or the full result. The prior CrozzTube Reports review supports actions on each record. The prior WoltLab editor review supports showing the record name and an explicit way back. The equivalent partial-save state in either reference ACP remains unverified.

**Owner decision · pending images first.** After a partial save, 4cms opens the first pending entry and puts the result list below its form. Saved images keep their title and original number. While entries remain, their editors open in a separate tab with an explicit return to the same batch. Completed receipts open at the results. The browser-history findings above describe the previous revision. The equivalent partial-save state of both reference ACPs remains open for comparison.

**Joint review · register files already on the server.** The current workflow checks a category or branch, distinguishes unregistered files from existing, unsupported and unreadable files, then registers only the selection. A limited preview explains that its counters apply to the displayed files. Submitting the scan or registration focuses the resulting preview, receipt or notice. The link to the advanced form keeps the selected category and subcategory choice. Title validation keeps checked items and their entered titles with a field-level correction. Prior ACP observations showed grouped filters in WoltLab Media and actions beside each record in CrozzTube Content. Neither reference ACP tab was present for this pass, so a direct comparison of a partial import is still open. After a partial import, the existing receipt shows the outcome for each submitted file and a new scan is needed to continue. Discuss whether to offer a fresh verification of failed files directly from the receipt, with their entered titles prefilled.

**Joint review · create missing thumbnails.** The scan labels local candidates, existing thumbnails, file references and unavailable files. The selection applies to local candidates only. The preview counts only displayed rows and explains the limit when records can be absent. Submitting the scan or creation focuses the resulting preview, receipt or notice. After a server-side settings error the form retains the selected candidates and valid fields and explains each invalid setting. Earlier ACP observations showed grouped filters in WoltLab Media and status and actions per record in CrozzTube Content. Equivalent thumbnail creation and recovery states in those ACPs remain unverified.

**Joint review · resize local images.** The preview form explains the dimensions used by each resize mode and marks invalid settings while retaining valid inputs. The preview shows original and proposed dimensions, labels shared and unavailable files, and explains the required private recovery copy before replacement. If the recovery check fails, the proposed dimensions stay visible and the preview shows which files would require recovery. The preview counts visible files by status and explains the limits. Submitting the form focuses the preview, notice or receipt. The result names the recovery copy for confirmed replacements. Prior ACP observations showed grouped options in the WoltLab editor and per-record actions in CrozzTube Content. Equivalent preview, backup and recovery states in those ACPs remain unverified.

**Category visibility and direct upload handoff**

The category tree shows the effective visibility derived from the same rules as the gallery. It marks restrictions inherited from an ancestor and displays the image count as a link to the filtered image list. Pending review remains a separate count. Visibility labels apply to the category itself. Compact counts share a minimum width, and the category notes use a native disclosure with a recognizable information icon.

Open Add images from the row menu, editor or creation receipt to preselect that category. The starting category survives batch resizing, validation and receipts, and each image can still select a different destination. A removed or invalid category in a shortcut produces an explanation and leaves the general batch opener available. Saved images continue to use their individually validated categories.

**Category editor · permission groups**

The category editor groups permissions by task and adds a colour accent to each named access level. The visibility preview takes the selected parent and category rule into account. It links to the rule and, where the parent limits access, to the parent editor in a new tab. Without scripts, the editor shows the saved visibility or the initial values. Invalid input in a new category asks the editor to review access.

**Category placement and gallery views**

The tree adds row dragging and a destination dialog alongside the visible handle. Row links and secondary actions remain individually actionable. The gallery applies the list and grid concepts to the same content, with a large-preview option for detailed browsing and the configured New state on the thumbnail. Ranking views share the same scope and numerical rank.

**ACP · breadcrumbs and navigation settings**

The previously viewed compact CrozzTube ACP keeps menu navigation separate from page content. WoltLab’s manual describes collapsible submenus. In 4cms the compact menu now brings the current page into view on first opening and remembers subsequent menu scrolling while the work area stays in place. The equivalent reopen behaviour in the current reference tabs could not be verified. [WoltLab ACP manual](https://manual.woltlab.com/en/acp/#menu)

The live CrozzTube Reports ACP has a navigation pane that scrolls independently of the work area. In 4cms that scroll area now also reveals the active link on initial desktop entry in a short window. It keeps focus and the document scroll position in place. The shared compact drawer behavior remains available. The previously shared WoltLab ACP tab could not be resolved, and opening its URL presented the sign-in form. The direct navigation comparison for WoltLab remains open.

The inspected WoltLab category editor identifies the saved record and links back from its heading. The CrozzTube Reports and Content screens previously reviewed keep record actions separate from their list context. The 4cms path links saved category ancestors, identifies the current page and preserves the filtered image return for deletion. This chat could not reopen either reference tab for the current pass. Direct comparisons for a rejected category move and image deletion remain open.

When a component takes over a previously configurable behaviour, check the settings form, finder, write validation and any remaining template consumers in the same work package. The ACP navigation section retains pagination. The obsolete separator field is removed and the classic template data is preserved.

**ACP · Inventory and tree controls**

The ACP category inventory and primary action sit above tree filtering and disclosure controls. The grouping follows the observed separation of page and row actions in CrozzTube administration. WoltLab’s list controls are the reference for filters and manual order. The inventory uses data already available in the category view.

**ACP · Category handles and image selection**

The category tree makes WoltLab-style manual ordering easier to find with visible handles on complete sibling lists. Row actions follow the CrozzTube reference. The image library uses the same selection for its two views, including selecting ranges and clearing the selection.

**ACP · Manual ordering and view switching**

WoltLab's drag and drop is a reference for lists with a saved manual order. The 4cms category list shows an insertion marker, moves descendants with their branch, and offers explicit placement for keyboard and touch. Apply the same criteria to other manually ordered lists. Sorting by column and applying filters determine the current display.

WoltLab's list and grid switching fits media lists. In 4cms image administration the grid helps compare artwork and the list helps compare names, categories and statuses. The same records, selection and actions carry across views. For each additional ACP list, assess which view helps with the specific task.

**Media metadata · keyword entry**

The previously inspected WoltLab ACP Media page separates upload and browsing. The CrozzTube ACP Content view keeps record actions with each item. The 4cms editor uses a removable list only for stored media metadata, in both the ACP and gallery forms. Searches keep their own text semantics. A direct keyword-entry comparison with the ACP references and equivalent public upload screens remains open. The WoltLab tab was unavailable for this check.

The same control now offers an explicit Add action for touch and keyboard use. A status region reports each committed change. The WoltLab Media manual confirms that management and uploads share a media area. The public AnkerGames detail presents multiword classification as individual labels. These observations inform the compact list. The equivalent reference editors and their feedback states remain unverified. [WoltLab Media](https://manual.woltlab.com/en/media/) · [AnkerGames detail](https://ankergames.net/game/subnautica) · [W3C status technique](https://www.w3.org/WAI/WCAG22/Techniques/aria/ARIA22.html)

On 7 December 2026 the demo state was checked. The ACP image editor loads the chip field with its entry, explicit action and status region; “Blaue Stunde” stays one term when committed with Enter and the hidden field receives the comma-separated form. The owner's free note about keyword entry therefore matches the delivered scope. The earlier open points remain: screen-reader use, real touch devices and the direct comparison with the ACP references.

After the owner's report every chip carries a visible × for removal. Tapping the chip still edits it but keeps the chip visible and marked; duplicates and removals are reported in a short snackbar. The earlier effect, where a click looked like a lost entry, is gone. Evidence: `.local/evidence/keyword-chips-feedback-verification.log`.

**Media metadata · visibility and discussion choices**

The previously reviewed CrozzTube ACP Content list shows visibility beside each record. The previously reviewed WoltLab ACP category editor groups permissions by task. In 4cms, the image editor and batch creation use separately labelled checkboxes for the two saved binary preferences. The gallery editor for a member’s own image offers the matching discussion control. Album permissions still govern access. The CrozzTube tab was unavailable for this check, and a direct comparison with both reference edit forms remains open.

**Pending image editor · date feedback**

The date keeps its typed format and shows validation beside the affected field. The server preserves an unchanged local date even when the clock repeats an hour. This correction uses the existing Tabler form feedback. A direct date-control comparison with WoltLab ACP and CrozzTube ACP remains open. The WoltLab tab was unavailable for this check.

**Discussion permissions across the ACP and gallery**

The previously reviewed WoltLab ACP category form groups access choices separately. The previously reviewed CrozzTube ACP keeps actions and status attached to the record. In 4cms, the posting and reading fields remain adjacent, with the read requirement described on the posting field. The modern gallery applies the same condition to the editor and save path. The check covers the image-level discussion flag and the public comment feed. A live comparison of these permission controls remains open.

**Maintenance · keyword conversion**

The ACP shows before and after text beside a per-image choice. The confirmation distinguishes unseparated legacy terms from modern multiword keywords. The gallery search consumes the updated matches. The equivalent maintenance workflow in the CrozzTube and WoltLab ACPs remains open for comparison.

**Maintenance · search index**

**Completion snackbar implemented.** The status card remains the source of the saved result. The final successful batch issues a one-time confirmation with the processed-image count. The live demo covered one manual batch and two automatic batches. Reload kept the result card and showed no snackbar. Progress continues through the existing status card and controls.

In the signed-in WoltLab ACP, Management → Maintenance → Rebuild Data opens a list of independent tasks, including search indexing for short URLs, CMS pages and articles. The WoltLab source shows that the action immediately starts a worker and displays progress and completion in a dialog. After completion, it marks success beside that task. In the CrozzTube ACP, SEO & Sitemaps displays external indexing rules. System Updates displays the current status and a dedicated history for completed, failed and recovered updates. The reference checks covered the entry points and current states. A running or completed rebuild was not observed live.

4cms updates the status card and index totals after each confirmed batch on the existing route. A single progress snackbar appears while the counter is out of view and links back to it. Pause keeps the saved count, and an uncertain response triggers a read-only status check before manual continuation. Clearing has a separate confirmation. [WoltLab Rebuild Data](https://shr1nkr-qa.localhost/acp/index.php?rebuild-data/) · [WoltLab worker source](https://github.com/WoltLab/WCF/blob/6.3/ts/WoltLabSuite/Core/Acp/Ui/Worker.ts) · [WoltLab task completion source](https://github.com/WoltLab/WCF/blob/6.3/ts/WoltLabSuite/Core/Acp/Ui/Maintenance/RebuildData.ts) · [CrozzTube SEO & Sitemaps](https://crozztube.local:8443/admin/seo) · [CrozzTube System Updates](https://crozztube.local:8443/admin/system-updates)

**Maintenance · gallery cache**

The overview shows the affected cache, its activation state, the managed file count and an explicit clear action. It covers empty, missing and unwritable directories and reports the outcome on return. The design uses the existing ACP status and action components.

CrozzTube places Clear Cache in Maintenance Mode alongside Server Status. The local WoltLab ACP returned its sign-in screen. 4cms keeps the current file count alongside the outcome of the requested operation and focuses that confirmation on return. The reference check reached the CrozzTube control. The outcome of clearing there and the authenticated WoltLab equivalent remain open. [CrozzTube ACP maintenance](https://crozztube.local:8443/admin/system-settings?section=maintenance) · [WoltLab ACP](https://shr1nkr-qa.localhost/acp/)

**Image upload · individual file-size errors**

The ACP and gallery show the PHP limit next to the specific local file input. The existing batch tabs open the first entry with errors. The gallery uses its alert palette with a field-linked description. Comparable errors for media and preview replacements in the ACP and public references remain open.

**Image upload · request-size recovery**

ACP batch creation and image editing link back to the affected form after a body discarded by PHP. The public gallery uses a permission-aware retry link. Both pages explain that the user should choose smaller files and enter the details again. The ACP uses its Tabler palette and the gallery its account recovery style. A directly comparable size error in the ACP and public references has yet to be verified.

**Image upload · submission and waiting state**

The ACP batch and public gallery place feedback beside their submit actions. Their original form submission leads to the server's receipt or errors. The older ACP popup has no caller in these forms. Earlier ACP reference inspections cover WoltLab's separate upload action and the task-local feedback patterns in CrozzTube. A direct waiting-state comparison in the two ACPs and the public AnkerGames and PortWatch references remains open.

**Media review · from upload receipt to published detail**

The CrozzTube ACP review previously showed record-specific actions in Reports, and the WoltLab ACP media overview separated uploading from the list of existing items. The AnkerGames detail previously showed item context with the available actions. In 4cms, the upload receipt describes the remaining review. The ACP result places the gallery action next to the confirmed record and follows its current visibility. A direct comparison with moderation outcomes in the reference ACPs and an authenticated upload flow in the public references remains open.

**Published media · return from edit and deletion**

The previously viewed CrozzTube Content screen separated filters from record actions. The previously viewed WoltLab ACP editor identified the record and offered a way back near its heading. 4cms puts the original results in the breadcrumb and the cancel action, including on deletion confirmation. The CrozzTube tab was unavailable for this check. Direct comparison of edited or deleted records from two simultaneous searches remains open.

**Media review · return from a decision or edit**

The previously viewed CrozzTube Reports screen keeps actions attached to their own records. The previously viewed WoltLab ACP editor shows the record identity and a route back. 4cms keeps the queue selection during an edit. On return, the browser focuses the named result, including with scripts disabled. The WoltLab tab was unavailable for this check. Direct comparison of batch results in both reference ACPs remains open.

The same record now shows the cause when approval is unavailable. The relevant correction is adjacent to the edit action, and the decision menu includes the remaining choices. When a batch stops with an unconfirmed outcome, the result distinguishes each skipped decision from completed work. The uploader still receives the private pending confirmation, and an approved record still links to its gallery page. The current CrozzTube and WoltLab tabs could not be opened for direct comparison of these failure and recovery states.

**Pending media editor · failed input.** CrozzTube ACP Content provides editing in each record’s action menu. It opens Creator Studio. The WoltLab ACP returned its sign-in screen. The exact ACP validation states remain unverified. 4cms follows the same focus and field-feedback pattern as its published image editor and keeps the original queue return. [CrozzTube ACP Content](https://crozztube.local:8443/admin/content) · [WoltLab ACP](https://shr1nkr-qa.localhost/acp/)

**Pending media editor · resume at the same queue entry.** The current CrozzTube Reports screen separates filter controls from report rows. Its prior populated inspection showed actions on the relevant record. The current WoltLab tab reached its sign-in page. Its previously inspected article category editor shows the record name and provides a return in the breadcrumb. The 4cms editor returns directly to the entry under the original filters and page. The receipt offers the same action when the row is still visible. The exact pending edit-and-return state in WoltLab remains unverified.

**Lightbox · resume in a personal collection.** The signed-in AnkerGames detail places its Favourite action alongside the other item actions. PortWatch links directly to the watchlist section and shows how many additional projects it contains. In 4cms the return follows the originating saved card through adjacent details. A removed card leads to a focused explanation and the remaining collection. The corresponding saved-card round trip in the references remains unverified. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Watchlist](https://portwatch-vi.xyz/#watchlist)

**Albums · resume at the originating card.** The inspected AnkerGames detail links its genre near the title and PortWatch shows direct navigation to named sections. 4cms keeps the item's visible hierarchy in the breadcrumb and provides a separate return to the original page and card, including if the media moved to a different album. The references' return after moving a record was not verified. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch sections](https://portwatch-vi.xyz/#watchlist)

**Media cards · identify equally named albums.** AnkerGames related-media cards keep the genre near the title, while PortWatch Race places each build's status and mode next to its heading. The public WoltLab Plugin Store keeps author and other supporting facts with their entry. 4cms keeps the album as the single linked destination and shows visible ancestors in smaller text below its name. The exact case of albums with the same name was unavailable in the references. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race) · [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/)

**Rankings · identify the album across metric changes.** The open AnkerGames Adventure catalogue names its genre above the list and exposes filters and a clear action. PortWatch Race places scope and metric choices alongside its leaderboard. 4cms uses the gallery's full album paths in the picker and repeats the current path at the focused ranking results. The form explains the exact-album scope. The reference checks did not cover nested albums with matching names or the equivalent empty ranked scope. [AnkerGames Adventure](https://ankergames.net/genre/adventure) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Rankings · resume at the originating card.** AnkerGames Subnautica shows catalogue and genre paths near the detail heading. The live PortWatch progress markers link directly to the matching rows in Race. 4cms keeps metric and album context in the explicit return, focuses the originally opened card after following neighbours and provides a focused fallback when the item leaves the list. An equivalent round trip after an entry falls out of the ranking remains unverified in the references. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Return from a search result to its card**

In the live AnkerGames walkthrough the search dialog offers a full results page with a card link. Its detailed entry has catalogue and genre paths at the top. PortWatch links from its progress summary to individual entries in the filtered leaderboard. 4cms keeps its breadcrumb and visible return action and points both to the original search card or an explanation by the results heading. A direct reference comparison of a card that disappeared while its details were open remains pending. [AnkerGames results](https://ankergames.net/search/Hela) · [PortWatch leaderboard](https://portwatch-vi.xyz/#race)

**Comment moderation · review the original discussion**

The previously viewed CrozzTube ACP attaches actions to the corresponding record in Content and Reports. The previously viewed WoltLab ACP category editor identifies the saved record above its form. In 4cms, the associated image is visible in the comment form and deletion preview. The gallery action leads to moderation for the individual comment, and the ACP links back to that comment when the discussion is reachable. A fresh comparison with the CrozzTube and WoltLab moderation screens remains open.

**Comment moderation · return to results**

The previously viewed CrozzTube ACP Content separates filters from row actions. The previously viewed WoltLab ACP identifies the saved record and shows a way back near the editor heading. For 4cms, cancelling, saving and confirming deletion lead back to the corresponding filtered list and page. The gallery still opens the selected comment directly in the ACP. The WoltLab tab was unavailable for this check. Direct comparison of return after a moderated deletion in the reference ACPs remains open.

Every save and confirmed deletion has its own confirmation. The originating list can be open in several tabs. The browser focuses the confirmation belonging to each submission, including without JavaScript.

The existing filter card now leads to the result count, empty state or summary of invalid filters. Each error leads to the affected field, and a rejected edit uses the same pattern. The recorded CrozzTube Content and WoltLab editor observations above informed the existing form and list hierarchy. The shared ACP tabs were absent during this check. Direct comparison of invalid filters and rejected edits remains open.

**ACP moderation · understand and remove the current filters.** In the CrozzTube ACP Reports source, a filter bar precedes the rows and a reset is available there. WoltLab's ACP user grid source exposes text, date and selection filters; its authenticated moderation state and the exact filtered-empty state in both reference ACPs remain unverified. In 4cms, the comment results and pending-upload queue now reuse the small removal links from the image list, including in an empty result. When sort or page size differs from the defaults, comment search shows the current values beside the advanced controls. Queue paging and filter changes arrive at the count or empty heading.

**Gallery comments · feedback and return position**

The public AnkerGames detail links readers directly to the reviews for the current item. The PortWatch project documentation groups updates with their corresponding item. 4cms keeps validation and save feedback at the comment form and opens the new comment after success. Both use server-rendered feedback where the reader lands. The admin comment editor remains available for moderation. A direct reference comparison of the post-and-return interaction remains open. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

AnkerGames places its composer within the Subnautica discussion. PortWatch links from individual builds to their own test report. 4cms keeps correction at the current image's composer. It links each rejected field and shows the message alongside the control, including the verification hint when present. The reference checks covered the entry points. External failed submissions remain unverified. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Editing and deleting gallery contributions**

The public WoltLab Plugin Store gives the title and file information distinct places. The gallery applies this hierarchy to contributor actions where people need to verify the targeted image. The preview and identifying text sit together. Record details and consequences precede the deletion confirmation.

The signed-in AnkerGames detail view keeps the comment composer and its moderation notice in the discussion. PortWatch places test-report actions on each project, and the equivalent edit-validation state remains unverified. In 4cms, correcting an unsuccessful edit keeps the draft, item context and return action, with a specific message beside each invalid field. [AnkerGames detail](https://ankergames.net/game/hela-of-mice-magic) · [PortWatch](https://portwatch-vi.xyz/)

**Gallery search · filters and fresh search**

The public WoltLab Plugin Store keeps the selection close to the catalogue. The 4cms criteria stay visible while the form is collapsed. The summary describes saved form choices so a language change does not reinterpret the previous matching mode. The fresh search uses an ordinary link and works without JavaScript.

**Gallery search · choose and recover an album scope.** The open AnkerGames Subnautica detail shows its catalogue and genre path together, while PortWatch Race places scope controls directly before the list. 4cms uses the gallery's full native option paths in the search form and repeats the chosen path in the collapsed summary, including when a nested album has no matches. The reference checks did not cover reopening a saved nested scope on page two. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Gallery search · change the exact-tag constraint.** On the opened AnkerGames Subnautica detail, the review filters expose selected quick options alongside their result group. PortWatch Race places named toggle filters immediately before its list. 4cms gives the existing exact-tag search a checked option within refinement. It applies the changed criteria through the same Search action. The collapsed summary keeps the current tag visible. The exact combined-tag and empty-result states in the references remain unverified. [AnkerGames detail](https://ankergames.net/game/subnautica#reviews-section) · [PortWatch Race](https://portwatch-vi.xyz/#race)

**Home shelves, albums and rankings**

AnkerGames and the public WoltLab Plugin Store connect home shelves to complete lists. WoltLab keeps the scope and categories close to the catalogue. 4cms retains labels for both list links on narrow screens and shows the current album beside the link to the global rankings. The brief status line draws on PortWatch.

The **New images** preview and its complete gallery list share the recency period from the ACP. AnkerGames separates the latest and popular home entries and links from the latest section to its catalogue. PortWatch groups concise status with the relevant entry. In 4cms, the New images status and the complete list agree on which public media are recent. The spotlight and rankings can still include earlier entries. The home preview, the complete New images list and its detail navigation now follow the same newest-first order. The list preview and first catalogue page agree on the order even when their page sizes differ. Combined searches still use the configured gallery order. [AnkerGames home](https://ankergames.net/) · [PortWatch](https://portwatch-vi.xyz/)

Direct home shelf cards retain the sequence and provide an explicit return to the shelf heading. This applies when a neighbor belongs to a different album and after a detail action. The existing links to complete lists still open their catalogues. The arrangement follows the division between featured entries, shelves and complete lists on AnkerGames. PortWatch groups navigation and status with the section they refer to. [AnkerGames home](https://ankergames.net/) · [PortWatch](https://portwatch-vi.xyz/)

Home Lightbox actions return to a focusable confirmation alongside the shelf that supplied the card. The one-time receipt prevents another shelf from displaying its confirmation. AnkerGames keeps actions associated with their entries. PortWatch groups short status messages with the relevant content. A directly comparable save action on the reference home pages remains unverified. [AnkerGames home](https://ankergames.net/) · [PortWatch](https://portwatch-vi.xyz/)

**Gallery detail · actions and description**

The previously reviewed AnkerGames detail page groups the primary action with the content. PortWatch places the information needed first before supporting data. The 4cms detail page puts actions alongside the media and gives the description a separate section before metadata. Each section appears only when the corresponding content or action is available.

The public [WoltLab Plugin Store](https://www.woltlab.com/pluginstore/) complements the gallery references. Its home page offers separate entry points for new, popular and updated items with links to full lists. The catalogue keeps categories and filters close to results. The reviewed Saison-Stile detail page separates the primary action, description, images and file information. For 4cms, the relevant patterns are moving from previews to a complete media list and grouping file facts for scanning.

**Clear neighbours and actions on media details**

The AnkerGames game detail provides nearby content actions with distinct labels. PortWatch’s project documentation separates item status from supporting information. For 4cms, the divider makes two neighboring previews distinct and the discussion count becomes a badge. Edit and Delete stay identified by text because they affect the current record. The photograph viewer can accommodate these actions in its wide layout. The player layout keeps its controls clear. The live PortWatch interface and authenticated reference actions remain unverified. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

**Return from a media detail to the selected ranking**

AnkerGames collections link to individual media details. The game detail places its catalogue path above the title. PortWatch’s project documentation puts the most important status first on its leaderboard cards. The PortWatch live page and the open browser tabs were unavailable for this check. In 4cms the detail page shows the ranking return above the breadcrumb. It restores the metric and filter on the direct list-to-detail route. The direct return after saving a comment now retains the validated ranking metric and album. The authenticated reference submission paths remain unverified. [AnkerGames collection](https://ankergames.net/collection/subnautica-series) · [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

AnkerGames collections link each result to its own detail. In the previously opened PortWatch Race ranking, the metric and project order stay with the result list. In 4cms, the two detail links now follow the selected ranking as well as keeping its return link. Direct next/previous navigation within a reference ranking remains unverified. [AnkerGames collection](https://ankergames.net/collection/subnautica-series) · [PortWatch](https://portwatch-vi.xyz/#race)

**Gallery and ACP · product identification in the footer**

The supplied AnkerGames home screenshot places site credits after navigation. In 4cms, the public credit for the 4images base and the suite’s development label and copyright occupy separate blocks. The ACP uses the same translated label and shows the installed 4images version beside it. Direct verification of footer versions in CrozzTube and WoltLab administration remains open.

**System tools · PHP runtime and full report**

The existing ACP design review groups routine information near its task and places occasional details in disclosures. The PHP overview uses the same Tabler shell and distinguishes runtime, upload limits and capabilities. The full report is a secondary action with its own disclosure. The opened WoltLab ACP and CrozzTube ACP tabs were unavailable, so the corresponding diagnostic views remain unverified.

**Media details · files, previews and download actions**

The public AnkerGames detail keeps the trailer near the item actions, and a separate recovery text sits beside its launcher. The PortWatch project describes status and blockers for individual entries. In 4cms audio and video retain their native controls. A localized notice and retry action appear at the affected player. The open reference tabs and comparable playback failures remain unverified. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

AnkerGames shows its scoped download above the extended review. The WoltLab Plugin Store keeps the download or purchase next to version information and groups file facts in their own section. The 4cms detail keeps the actual download with the media actions. A compact file card names the kind and format and uses local artwork where available. Its status covers denied downloads and missing previews. MP3 uses the existing native audio player. Browser checks cover the modern file cards. A separate HTTP check compares the unchanged classic ZIP page. [AnkerGames detail](https://ankergames.net/game/subnautica) · [WoltLab Plugin Store detail](https://www.woltlab.com/pluginstore/file/9081-saison-stile/)

The live AnkerGames Subnautica detail distinguishes its primary download from the launcher and favourite actions. PortWatch links from Race to the corresponding Lab test action. 4cms keeps the direct file action visible with an adjacent ZIP choice when both are permitted. An equivalent direct/ZIP choice in the references remains unverified. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch](https://portwatch-vi.xyz/#race)

AnkerGames places an explanation beside an action that may be unavailable. PortWatch’s project documentation keeps blockers with the matching entry. The 4cms file card now names the preview problem beside the format and the active download state. Album previews show a thumbnail or symbol when the format has no renderer. The open reference tabs could not be reached for live comparison of the equivalent error states. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

**Image discussion · return after editing or removing a comment**

Previously observed AnkerGames details keep the catalogue context near the item. PortWatch’s project documentation describes item-level status. In 4cms, the confirmation returns to the edited comment or to the remaining discussion after removal. It retains the originating gallery context and honours current discussion visibility. The signed-in moderation and return flows on the reference sites remain unverified. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

**Own images · return from editing and removal**

The observed AnkerGames detail keeps the catalogue path above the item. PortWatch’s project documentation places status beside the corresponding entry. In 4cms, the member form keeps the visible originating view. The removal confirmation names the list that the member can return to after the image has gone. The existing image-owner actions and category permissions determine access. The signed-in editing and removal flows on the reference sites remain unverified. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

**eCards · preview, back link and confirmation**

The observed AnkerGames details keep the item's title and origin nearby. PortWatch's project documentation describes item-level status. In 4cms, the eCard preview provides a text link back to its media, separate from editing or sending. The confirmation belongs to the individual draft and checks current media visibility before showing a return link. The image link keeps the active album page, search, ranking filter or Lightbox page. The recipient starts at the image. The ACP has separate category permissions for viewing images and sending eCards. Direct comparison with the authenticated reference flows for sharing media is open. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

The live AnkerGames chart puts the leading measure near the title and offers chart and grid views. The live PortWatch leaderboard puts the rank and current score ahead of supporting measures. 4cms gives every position a stable badge, makes the selected measure the primary line, and keeps independent media actions accessible in all three views. In the grid, a media type shares the preview area with the New badge, leaving more room for the title. The references were visually compared on desktop. [AnkerGames charts](https://ankergames.net/top-games) · [PortWatch leaderboard](https://portwatch-vi.xyz/#race)

The AnkerGames chart keeps genre, measure and view controls together. In the PortWatch leaderboard, the selected measure sits directly above the projects. 4cms shows the active metric, category and displayed count with the results. A metric change, a category submission and a reset focus this summary even when the scope is empty. The native form retains the language. [AnkerGames charts](https://ankergames.net/top-games) · [PortWatch leaderboard](https://portwatch-vi.xyz/#race)

**Ranking cards · save an image while browsing**

Past reference observations show item-level actions beside catalogue entries in AnkerGames and relevant status on the leaderboard card in PortWatch's project documentation. 4cms places the Lightbox action on the ranked item itself and keeps the selected metric and album. The short icon control stays visible to members and keeps its label for keyboard and assistive technology. The action follows category visibility as configured in the ACP. The open AnkerGames tab was unavailable. Direct comparison with the signed-in saving workflows remains open. [AnkerGames catalogue](https://ankergames.net/) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

**Ranked media · keep list context through detail actions**

The public AnkerGames Subnautica page identifies the catalogue context immediately before the detail. PortWatch’s project documentation describes item-level information alongside a shared leaderboard. In 4cms, previous and next previews and the Lightbox action now keep the ranking selection available as the user browses album neighbors. The 4cms fixtures revoke image visibility for the album and verify that the gallery stops offering the inaccessible ranking. The category editor stores distinct audience choices for category and image access. The image editor keeps changing counters behind an explicit checkbox, and the gallery classifies which scores can be ranked. The AnkerGames tab and live PortWatch interaction were unavailable. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

**Gallery navigation · automatic breadcrumbs**

The observed AnkerGames detail puts the catalogue path immediately above the content. The PortWatch project documentation puts the active context alongside the item it describes. In 4cms, the breadcrumb links visible ancestors and identifies the current page. Results, rankings and saved items keep their validated return paths, while category-scoped uploads keep the album links. The separator is part of the gallery style and the path wraps on narrow screens. Direct comparisons for signed-in account and error states remain open. [AnkerGames detail](https://ankergames.net/game/subnautica) · [PortWatch documentation](https://github.com/4lwayz/portwatch-vi)

**Compact artwork and captions for random previews**

AnkerGames uses a title and action over the home artwork. PortWatch’s project documentation describes concise status next to its lead content. For 4cms, the narrow home view and standalone random card use an opaque caption panel on the artwork. The title points to the detail page and the New badge uses the existing media status. Audio and video use their own thumbnails. The wide home layout retains the main artwork and selector structure. The authenticated reference screens and physical devices still need review. [AnkerGames](https://ankergames.net/) · [PortWatch](https://github.com/4lwayz/portwatch-vi)

**Ratings in shared media previews**

AnkerGames shows the average and review count beside the title on the Subnautica detail. PortWatch’s project documentation pairs its headline measure with supporting context at the item level. The 4cms home, album, search and Lightbox use one thumbnail rating badge in all three views where offered. The standalone preview and featured slider show the same average on the artwork, beside the New badge when both apply. In the views and downloads rankings, a valid average appears beside the selected metric. The media detail gives the vote count and voting controls. A badge requires a vote and a score within the gallery scale. The rating ranking requires the same conditions. The votes ranking retains vote counts and the detail page explains when a stored score cannot be displayed. A visible scope without comparable scores has its own empty state. The ACP overview and image library use the same scale for scores within range. [AnkerGames · Subnautica](https://ankergames.net/game/subnautica) · [PortWatch](https://github.com/4lwayz/portwatch-vi)

**Administration overview · rating ranking**

The rating ranking keeps the existing disclosure. Each row shows the average and vote count next to the media detail link. Scores within the gallery scale include the denominator. A gallery with media and no votes has its own empty state. Older stored scores outside the scale have a written label. The ACP image library also exposes vote counts and older out-of-scale values. The chat could not access the CrozzTube ACP tab. A direct WoltLab comparison of this ranking is still open.

**Lightbox · return from a media detail**

The detail page provides a named return to saved media. It uses the same placement as the existing links to lists and rankings. The return retains the original page and size. If removal eliminates that page, the return opens the last available page. When no saved media remain, the return leads to the empty state. A direct comparison with a saved-items detail in the reference sites remains open.

The previously reviewed AnkerGames catalogue keeps controls with the list. PortWatch uses controls at the ranking, where their effect is visible. The Lightbox now returns to the page controls after a size change. The new size is in the address, so reloading and removing a card keep the same list view. A directly comparable size change on a personal list in the references remains unverified.

**Albums · keep the originating page**

The previously viewed AnkerGames catalogue keeps browse controls by its media list and identifies the entry on the detail page. PortWatch’s project documentation locates changes alongside the corresponding item. 4cms uses the album breadcrumb for the return and keeps the originating page and size through media navigation and Lightbox actions. The open AnkerGames tab was unavailable for this check. Direct comparison of return after changing list size remains open.

Applying a size now returns to the album controls at an address containing the selected size. Reloading and returning from a media detail use that same album page and size. The equivalent size-change return has yet to be verified in the references.

**Lightbox actions from search results**

The earlier AnkerGames catalogue showed item actions beside the corresponding entry. PortWatch’s project documentation keeps the current context with the relevant entry. 4cms places the Lightbox action on the search card and returns to the same results page. An expired form goes to the existing search notice. The open AnkerGames tab was unavailable for this check. Direct comparison of a saved-item action in a paginated reference search remains open.

**Search and New Images · return from a media detail**

AnkerGames links its home shelves to full lists. The public WoltLab Plugin-Store keeps page controls with its catalogue. In 4cms, the New Images shelf opens the full filtered catalogue and its details link back by name. The return and pagination retain page size and page within the same active search. A new search expires old result links and displays an explanation.

After a size change the controls receive focus and the address names the same result set at its selected size. Two open tabs with that result set can keep different sizes after a reload. A direct equivalent size-change return in the reference catalogues remains unverified.

**Gallery home · slider and direct selection**

In the supplied screenshot of AnkerGames’ home page, slide selection, progress and arrows sit below the main artwork. PortWatch places its current status and numeric context next to the content. The 4cms controls sit directly below the artwork and show each slide’s preview on wider screens. The narrow layout uses dots with a position counter. The direct selectors retain the full portrait and landscape artwork. Centred chevrons retain labelled click targets. A tint and marker indicate the active preview, with keyboard focus shown separately. The AnkerGames tab was unavailable for this follow-up.

At 918 pixels, the signed-in AnkerGames home exposed eight direct slide choices and separate previous and next actions. PortWatch places its list status near its watchlist and sorting. 4cms keeps selection and movement next to the artwork and the position in the same control area. The layout now follows the order of the controls in the keyboard path. The equivalent touch and right-to-left states of the references remain unverified. [AnkerGames home](https://ankergames.net/) · [PortWatch](https://portwatch-vi.xyz/#watchlist)

**Image administration · list, grid and filters**

- **Tag status · implemented locally.** Keep the With tags and Without tags options alongside the main filters so an editor can find a tagged item without knowing its name. List and grid show the distinct assigned tag count beside each record's status. The known-term filter remains in Advanced filters. This follows the observed separation of common and optional criteria in CrozzTube Content and the grouped filter controls in WoltLab Media. Neither ACP reference was present in the current tab list for a direct follow-up.
- CrozzTube ACP, Content (`/admin/content`). The populated list groups selection, preview, title and visibility. Each row has its own action control. More Filters keeps uncommon criteria out of the main search. Reports (`/admin/reports`) was the entry point.
- WoltLab ACP, Content → Media (`/acp/index.php?media-list/`). Upload is a page action. Filter opens a dialog with paired bounds. The local list was empty, so populated WoltLab rows and their actions remain unverified.
- 4cms ACP, Edit images (`/admin/images.php?action=modifyimages`). Edit and deletion review use individual icons beside the record in list view and on the thumbnail in grid view. Hover or focus reveals the controls on wide fine-pointer screens. On touch and narrow layouts they are visible directly. File names expand under the metadata. Pair related bounds while preserving strict greater/less semantics. The native disclosure retains context without scripts.
- Ratings stay with the image information in both layouts, including cards with no preview. This follows the observed CrozzTube row grouping. The filter arrangement based on the observed WoltLab media view stays available for sorting and narrowing results. Rated, unrated and out-of-scale states are visible in 4cms.
- The image editor’s breadcrumb and Cancel lead back to the original page and highlight the record in either layout. When that page no longer contains the image, the target moves to a short explanation above the results. This extends the previously observed CrozzTube row-level workflow and the WoltLab ACP pattern of an editor breadcrumb back to its list. Direct inspection of the current reference tabs and the equivalent return after saving a media record remains open.
- Gallery availability is shown with the saved record in both the editor and results. The CrozzTube Content screen previously grouped a record’s state with its actions. WoltLab’s manual describes media access alongside fields in the editor. On the gallery side, AnkerGames places actions on the item detail, while the PortWatch interface remains unavailable. The 4cms link opens the saved gallery detail from the editor without losing the draft, and the results omit links to unreachable detail pages. The authenticated reference tabs and equivalent editor-to-detail transitions remain open for direct comparison. [WoltLab Media](https://manual.woltlab.com/en/media/) · [AnkerGames detail](https://ankergames.net/game/subnautica)
- Image editor, Statistics and rating. The CrozzTube media list groups status and actions per item. The observed WoltLab category edit uses separate groups for distinct settings. The 4cms image editor keeps visibility and comments together and gives the occasional statistics change its own disclosure. The selected state remains visible when closed, and field errors reopen it. A direct comparison of this statistics panel with the reference editors remains open.
- Verify the application, administration route and visible state before comparing any capture. A previously inspected public CrozzTube image is excluded from this comparison. The local browser test checks the 4cms origin, administration path and search form before saving a named capture.

- **Administration.** Compare the corresponding workflows in both CrozzTube administration and WoltLab ACP. Check where the task starts, which controls stay visible, how related records are selected and where focus returns after saving or cancelling.
- **Gallery.** Compare the corresponding discovery, detail and account interactions in AnkerGames and PortWatch. Check the route from a preview to the full item, how context survives the return trip and when supporting information becomes useful. Use CrozzTube’s visual language across both areas.
- **Current evidence.** The gallery album menu separates opening a destination from expanding its children. The administration tree exposes visible child counts and keeps row actions nearby. The category editor separates placement from content and groups access decisions. These are implemented changes. Direct comparisons of the individual editor states and the full gallery journeys remain open. No other action inherits their results.

CrozzTube’s Reports and Roles & Permissions pages separate page actions from individual records. The category editor keeps access choices grouped near the record. Platform-wide metrics would distract from editing one category. In WoltLab 6.3 we inspected the article category list, creation form and existing record without submitting changes. The list places creation beside the heading. The editor names the record in its heading and links back through the breadcrumb. Ordering and group access are separate sections. Keep the explicit 4cms permission choices. A category has individual viewing, upload and discussion rules. In 4cms the category name is now the page heading, and the breadcrumb leads back to the list. The first card names its fields. Cancel remains beside Save.

## What to inspect

The integrated tree has 15 public entry files, one gallery installer and 22 administration entries including the four bundled maintenance plugins. The archive wizard runs separately from the checkout or package. Count a page with several tasks once here. Review each task and its intermediate states separately.


### ACP media flow · complete function row

Status levels kept separate: recorded, compared, decided, implemented, tested, accepted. Applies to published media; approval and delete are separate steps.

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Entry and list | yes | WoltLab media list live 7 Dec (filters, empty state), CrozzTube content | keep the Tabler list with grid/list | yes | PHP 8.4/8.5/8.6, Chromium/Firefox | no | `.local/evidence/acp-media-layout-*` | acceptance |
| Search and filters | yes | WoltLab filter bar | keep removable filters and the return path | yes | PHP 8.4/8.5/8.6, Chromium/Firefox, without scripts | no | `.local/evidence/acp-image-filter-chips-*` | acceptance |
| Image editor | yes | WoltLab editor, CrozzTube record actions | keep fields, date, visibility, chips | yes | PHP 8.4/8.5/8.6, both browsers, five forms | chips confirmed on 4 December | `keyword-chips-feedback-verification.log` | acceptance of the other fields |
| Batch creation | yes | WoltLab multi-upload | one form per media, chips per entry | yes | PHP 8.4/8.5/8.6, both browsers | no | `keyword-input-*` | acceptance |
| Approval | yes | WoltLab media list without an approval queue | show visibility and credit at the entry | yes | PHP 8.4/8.5/8.6, Chromium/Firefox | no | `.local/evidence/moderation-approval-*` | acceptance |
| Delete | yes | WoltLab delete confirmation | confirmation with consequences and return | yes | PHP 8.4/8.5/8.6, Chromium/Firefox | no | `.local/evidence/acp-image-delete-*` | acceptance |

Missing equivalents: the WoltLab media list was compared signed in on 7 December 2026 (“Hochladen”, filter, empty state); it has no approval queue. CrozzTube content was read-only.

### ACP users and groups · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| User list and search | yes | WoltLab user list live 7 Dec (quick search, columns, filter) | two independent searches, per-tab return | yes | PHP 8.4/8.5/8.6, Chromium/Firefox | no | `.local/evidence/directory-origin-*` | acceptance |
| Edit account | yes | WoltLab manual, CrozzTube record actions | actions at the row, keep return origins | yes | live demo: saving reports “User edited” and returns through the preserved directory origin with a row target; a stale draft gets 409 with the exact notice and no overwrite; an invalid address gets 422 with the typed value kept | no | `.local/evidence/acp-account-return-live.log`, `.local/evidence/acp-user-delete-*` | acceptance |
| Delete account | yes | WoltLab bulk delete | single and bulk delete with a receipt | yes | PHP 8.4/8.5/8.6, both browsers | no | `.local/evidence/acp-user-delete-*` | acceptance |
| Groups and permissions | yes | WoltLab group rights | memberships and category rights in the form | yes | PHP 8.4/8.5.13/8.6, Chromium 1440/390/320, system/light/dark | no | `.local/evidence/acp-groups-http-php8*.txt`, `acp-groups-browser.txt` | acceptance |
| Date filters | yes | WoltLab filters | separate registration and activity fields | yes | PHP 8.4/8.5/8.6, both browsers, with and without scripts | no | `.local/evidence/acp-user-date-range-*` | acceptance |

Missing equivalents: the opened ACP reference tabs were unreachable; the references' actual return paths after saving remain unverified. The comparison relies on the manual and earlier observations.

### ACP settings · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Overview and settings search | yes | WoltLab configuration live 7 Dec (tabs, no field search), CrozzTube configuration | field search across all 62 settings, hit opens its section | yes | PHP 8.4/8.5/8.6, Chromium/Firefox 320/1080 | no | `.local/evidence/finder-*`, `.local/evidence/reference-comparison-woltlab-2026-12-07.log` | acceptance |
| Save and feedback | yes | CrozzTube grouped fields | focus below the header, neutral notice on reload, receipt per change | yes | PHP 8.4 MyISAM, 8.5.13/8.6.0 InnoDB, both browsers, without scripts | no | `.local/evidence/settings-receipts-*` | acceptance |
| Language and appearance | yes | WoltLab language choice, CrozzTube branding | language choice in the ACP, system/light/dark | yes | PHP 8.4/8.5/8.6, Chromium/Firefox 320–1440; browser: light and dark applied, kept after reload, no overflow | no | `.local/evidence/acp-design-settings-*`, `acp-palette-settings-*`, `.local/evidence/acp-palette-browser-verification.log`, `dev/tests/acp-palette.cjs` | acceptance |
| Storage and upload limits | yes | WoltLab system requirements | limits in the form with notice and check | yes | `acp-upload-limit-apply.txt`, preflight runs on 8.4/8.5/8.6 | no | `preflight-*` | acceptance |
| Image processing | yes | WoltLab image handling | fixed and proportional sizes, quality, kept selection | yes | PHP 8.4/8.5/8.6, Chromium 918/1200, Firefox 360 without scripts | no | `.local/evidence/resizer-settings-*`, `thumbnail-settings-*` | acceptance |
| Page navigation | yes | WoltLab navigation | save paths and navigation settings | yes | PHP 8.4/8.5/8.6, Chromium/Firefox 320–1440 | no | `.local/evidence/acp-breadcrumbs-*` | acceptance |

Missing equivalents: the WoltLab configuration was compared signed in on 7 December 2026 (tabs, fields, no field search); CrozzTube shows grouped fields but no field search on the inspected page.

### ACP comment moderation · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| List, search and filters | yes | CrozzTube reports live 7 Dec; the WoltLab instance has no comment moderation (only notices and failed logins) | removable filters, per-search return, empty state | yes | PHP 8.4/8.5/8.6, Chromium 1200 dark, Firefox 320 light without scripts | no | `.local/evidence/acp-moderation-filters-*` | acceptance |
| Gallery preview | yes | CrozzTube “Review item” at the row | the concrete comment from edit, error and delete check | yes | PHP 8.4/8.5/8.6, Chromium 1280, Firefox 320 dark without scripts | no | `.local/evidence/acp-comment-preview-*` | acceptance |
| Edit and return paths | yes | WoltLab category editor (record above the form) | focus, cancel, field links after rejected input | yes | PHP 8.4/8.5/8.6, both browsers, without scripts | no | `.local/evidence/comment-navigation-*` | acceptance |
| Delete with confirmation | yes | CrozzTube row actions | separate receipts per action, single use, page number after delete | yes | PHP 8.4/8.5/8.6, Chromium 1200, Firefox 360 without scripts | no | `.local/evidence/comment-moderation-*` | acceptance |
| Date filter | yes | WoltLab date filters | filter by comment date, keep time links | yes | PHP 8.4/8.5/8.6, both browsers, 320/1180, without scripts | no | `.local/evidence/acp-date-range-*` | acceptance |

Missing equivalents: this WoltLab QA instance offers no comment moderation; the menu lists only notices and failed logins. CrozzTube reports served as the pattern for row actions.

### ACP backup and restore · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Overview and table selection | yes | WoltLab ACP without a backup feature (no menu entry) | all tables preselected, readable and technical names | yes | PHP 8.4/8.5/8.6, Chromium/Firefox 320/918/1440, three languages, 320 without scripts | no | `acp-backup-php8*`, `acp-backup-{320,918,1440}.png`, `acp-backup-browser*` | production hosting, acceptance |
| Export and download | yes | no equivalent checked | SQL and Gzip, protected output | yes | PHP 8.4/8.5/8.6; altered, truncated and stale archives rejected | no | `acp-backup-php8*.txt`, `acp-backup-apply.txt` | acceptance |
| Restore | yes | no equivalent checked | scope, maintenance confirmation, backup of the previous state | yes | PHP 8.4/8.5/8.6; partial and full restore, trigger rejection, restored public category | no | `acp-backup-*` | production hosting, acceptance |
| Delete a backup | yes | no equivalent checked | check the concrete file, notice for a missing private folder | yes | PHP 8.4/8.5/8.6 | no | `acp-backup-*` | acceptance |
| Return, focus and errors | yes | – | focus after the action, return to the overview | yes | both browsers, three languages, without scripts at 320 | no | `acp-backup-browser*` | acceptance |

Missing equivalents: neither the WoltLab ACP nor CrozzTube offers a backup view; production hosting remains untested. The development instance uses a private persistent volume.

### Gallery detail page · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Media, title, description | yes | AnkerGames detail | details and actions at the media | yes | PHP 8.4/8.5/8.6, Chromium/Firefox 320–1440 | no | `php-lint-matrix.txt`, `detail-*` | acceptance |
| Neighbouring media | yes | AnkerGames “More from”, PortWatch Race | title and preview/symbol, focus on the target | yes | 3 runtimes, both browsers, 320/1200 | no | `neighbors-*`, `acp-comment-preview-*` | acceptance |
| Comments | yes | AnkerGames editor | direct formatting, native preview, draft kept | yes | 3 runtimes, both browsers, dark at 390 | yes (preview on 4 December) | `comment-composer-verification.log` | acceptance of the other states |
| Guest check | yes | – | text question only on submit, draft kept | yes | 3 runtimes, both browsers | no | `guest-comment-check-verification.log` | acceptance |
| Rating | yes | AnkerGames favourite, PortWatch status | labelled action, order, focus | yes | 3 runtimes, both browsers, without scripts | no | `detail-rating-position-*` | acceptance |
| Tags | yes | WoltLab tag links | main name on the media, filter in results | yes | 3 runtimes, both browsers | yes (tag acceptance) | `.local/evidence/tags-unified-php8*-run1.log`, `tags-unified-chromium-run1.log`, `tags-unified-firefox-run1.log`, `tag-synonyms-live-acceptance-run1.log`, `tag-synonyms-live-acceptance-run2.log` | – |
| Embedded data | yes | AnkerGames requirements, PortWatch metrics | IPTC/EXIF separately expandable | yes | 3 runtimes, both browsers, without scripts | no | `.local/evidence/detail-metadata-php8*`, `detail-metadata-browser.log`, `metadata-next-live-*` | acceptance |
| Return paths and unavailable page | yes | AnkerGames catalogue path, PortWatch status link | return to album, search, ranking, lightbox | yes | 3 runtimes, both browsers, 320 without scripts | no | `detail-unavailable-*`, `album-card-return-*`, `contributor-origin-*` | acceptance |

Missing equivalents: comparable focus changes and hidden states in the references remain unverified; the references show public views without signing in.

### Gallery home and catalogue · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Spotlight and return | yes | AnkerGames home | switching, return focus, notice kept | yes | PHP 8.4/8.5/8.6, Chromium 1280, Firefox 360 without scripts | no | `.local/evidence/spotlight-return-*` | acceptance, slider configuration (I-32/I-59) |
| New images | yes | AnkerGames “New” | preview and full list, visibility | yes | 3 runtimes, both browsers, without scripts | no | `.local/evidence/home-recency-*` | acceptance |
| Top images and rankings | yes | PortWatch list | order, per-section links | yes | 3 runtimes, both browsers | no | `.local/evidence/rankings-*` | acceptance |
| Sections and categories | yes | AnkerGames catalogue, WoltLab Plugin Store | cards and anchors, focus on the target | yes | 3 runtimes, both browsers, without scripts | no | `.local/evidence/home-card-origin-*`, `tiles-*` | acceptance |
| Card actions | yes | AnkerGames favourite | lightbox per card, feedback at the section | yes | 3 runtimes, both browsers, without scripts | no | `.local/evidence/home-card-lightbox-*` | acceptance |
| Header search entry | yes | AnkerGames search, PortWatch sorting | field with local preview and native search | yes | 3 runtimes, both browsers, 320 without scripts | no | `.local/evidence/header-image-search-*` | acceptance |
| Page size and feedback | yes | – | notice at the returned section | yes | 3 runtimes, both browsers, 320 without scripts | no | `.local/evidence/home-size-feedback-*` | acceptance |
| Section order | yes | AnkerGames structure | spotlight, new, top, categories, category box | yes | 3 runtimes, both browsers; configurable in Settings → Appearance (I-59/I-33) | no | `.local/evidence/home-order-*`, `.local/evidence/home-box-verification.log` | acceptance |
| Tile heights per row | yes | AnkerGames cards | image, title, metadata and action aligned to the card bottom | yes | Chromium 390/768/1440: action areas share the top within each row, no overflow | no | `.local/evidence/home-box-verification.log`, `dev/gallery-assets/gallery.css` | acceptance |

Scope selected on 8 December: public content families (home, category/album, search/results, rankings, detail, saved media and public profiles), excluding login/registration, upload and e-cards initially. The first 4cms stage remains a homepage-only manager with fixed controllers. Named slots, route mapping, controller eligibility and media settings remain to be specified. A live comparison of the home catalogue with the WoltLab Plugin Store remains open.

**Owner direction · shared gallery shell and box/page/menu boundary, 7/8 December 2026.** The owner confirmed: boxes are content widgets, menus are link collections and pages are separate editorial content; header/footer remain a site shell with a protected credits row. The selected initial box scope targets public content routes in explicit named slots, not login/registration, upload or e-card workflows. Consolidate the Spotlight and “Slider (newest images)” through one media controller selecting both source and presentation while preserving current modes/options. Use one responsive header/mobile drawer, without selectable WoltLab-style layout variants in the first design. Search semantics stay unchanged; the user menu owns global account actions, while optional Signed-In-As and online-list boxes are content-only. Initial in-app events and full list/read UX are selected below.

The read-only current 4cms home snapshot at `f4c61752` confirms why the next package crosses multiple modules: Spotlight is still rendered separately from the active slider box; the generated box-jump strip lists Slider/Top/New/Categories while New/Top are also in the header; the registered-user and online-user blocks are fixed template output; footer link/feed/admin actions and credits occupy separate fixed rows. The ACP Boxes route currently has six fixed controllers and only homepage position 1–5, without a page-target field. The account box duplicates some header links. Each box save/toggle/delete clears all flat cache files in the application cache directory. Details, route snapshots, SQL row state and source references are in `../.local/evidence/home-architecture-owner-review-2026-12-07.log`.

The reference evidence supports separate WoltLab BoxGridView and MenuGridView records, named page positions, an online-user footer box and a shared mobile drawer. The earlier WoltLab ACP list/menu comparison remains documented in the source below; today’s revisit to its ACP box-list route redirected to reauthentication, and no credentials were entered. WoltLab’s public Community 6.2.9 user menu and `/notification-list/` were operated read-only: the notification pane links to settings and the full list, which groups event links by date and paginates. No notification was opened or marked read. CrozzTube’s live Website Configuration groups branding, login/registration preview and design tokens, but did not show a box/menu/notification workflow in that screen. Evidence: `../.local/evidence/home-architecture-owner-review-2026-12-07.log`, `.local/evidence/woltlab-box-header-footer-2026-12-07.log`, `.local/evidence/reference-comparison-2026-12-07.log`.

**Still to decide before implementation:** named slots and route mapping/controller eligibility; detailed media modes, preserved settings and editor controls; notification recipient/visibility and read/idempotency rules, preference defaults, email delivery, retention and pagination. User-menu/content-box responsibilities and preserving current search semantics are selected. The current 4cms has email notifications for uploads/account activation, but no in-app notification centre (I-86). No product or schema change was made.

| Surface | Current 4cms state | Reference evidence | Owner direction | Implementation / test | Still open |
| --- | --- | --- | --- | --- | --- |
| System boundaries | Box manager is home-only; menus/pages do not have suite managers; header/footer are template shells | WoltLab 6.3 separates BoxGridView, MenuGridView and pages; CrozzTube Website Configuration is grouped design settings, not a box manager | Keep boxes=content, menus=links, pages=editorial content; shell separate; protect credits | boundary confirmed 7 Dec; no shared schema or shell changes | controller contracts, permissions and fresh-install schema |
| Page targeting | fixed home positions 1–5, no target page field | WoltLab named page positions and box assignments | target public content routes; exclude login/registration, upload and e-cards initially; explicit named slots | scope selected 8 Dec; not implemented/tested | route mapping, named slots, default visibility and controller allowlist |
| Media controllers | separate Spotlight setting plus fixed “Slider (newest images)” box and shelves | WoltLab controller-based boxes; AnkerGames separates featured content and catalogues | one generic controller selects source and presentation while preserving current modes/options | scope selected 8 Dec; not implemented/tested | exact mode mapping, preserved settings and editor controls |
| Header/footer shell | global header links/search and fixed two-row footer; account/online output is partly duplicated/static | WoltLab 6.3 header/mobile drawer and compact footer source/article; WoltLab menu/box lists live earlier; CrozzTube config has no matching content controls | one responsive layout/mobile drawer; user menu owns global account actions; optional Signed-In-As/online boxes are content-only | scope selected 8 Dec; no shell change yet | menu labels/order, box slots and online-list placement |
| Search and notifications | Header quick search and advanced search exist; notifications are email-only | WoltLab Community 6.2.9: user-menu notification panel, settings/all-list link; date-grouped event links and scoped search control | retain search semantics and place existing search in shell. Initial in-app events: comments on own media and confirmed upload approval/rejection; unread count, recent list, item/mark-all read, settings and paginated full list | scope selected 8 Dec; no product/schema change; suppress self-notifications, verify recipient ownership on every notification list/read/settings request, emit only after confirmed writes | recipient/visibility and read rules, preference defaults, email delivery, retention and pagination policy (I-86) |

[WoltLab 6.3 header/footer](https://www.woltlab.com/article/348-new-features-in-woltlab-suite-6-3-header-footer) · [Box handler](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/box/BoxHandler.class.php) · [Box grid](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/gridView/admin/BoxGridView.class.php) · [Menu grid](https://github.com/WoltLab/WCF/blob/6.3/wcfsetup/install/files/lib/system/gridView/admin/MenuGridView.class.php) · Read-only evidence with SHA-256: `../.local/evidence/home-architecture-owner-review-2026-12-07.log` and `.log.sha256`; owner scope decisions: `../.local/evidence/shared-shell-owner-decisions-2026-12-08.log` and `.log.sha256`.

### Gallery lightbox · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Collection and pages | yes | PortWatch watchlist | keep page, page size and context | yes | PHP 8.4/8.5/8.6, Chromium 1280 light, Firefox 360 dark without scripts | no | `.local/evidence/lightbox-collection-feedback-*`, `gallery-pagination-focus-*` | acceptance |
| Add and remove | yes | AnkerGames favourite, PortWatch status | feedback at the section, single notice | yes | 3 runtimes, Chromium 918, Firefox 320, without scripts | no | `.local/evidence/album-lightbox-*`, `home-card-lightbox-*` | acceptance |
| Clear | yes | – | focus after clearing, next keyboard action | yes | 3 runtimes, both browsers | no | `.local/evidence/lightbox-collection-feedback-*` | acceptance |
| ZIP download | yes | AnkerGames download | single ZIP, download counter, error return | yes | 3 runtimes, Chromium 1200, Firefox 320 without scripts | no | `.local/evidence/download-origin-*` | acceptance |
| Return paths | yes | AnkerGames series links | to the source card, detail, search, after deletion | yes | 3 runtimes, both browsers, without scripts | no | `.local/evidence/lightbox-card-return-*`, `detail-unavailable-*` | acceptance |
| Roles and guest limits | yes | – | guest and account limits, kept per-page count | yes | 3 runtimes; seven route pre-images produce the same target | no | `.local/evidence/lightbox-card-return-*` | acceptance |

Missing equivalents: a live view of the reference collections with a signed-in account is missing; the references show public watchlists without detailed account actions.

### Gallery upload and own profile · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Upload form | yes | AnkerGames report dialog | fields, category, chips, limits in the form | yes | PHP 8.4/8.5/8.6, Chromium/Firefox 320–1280, without scripts | no | `.local/evidence/upload-field-feedback-*`, `keyword-input-*` | acceptance |
| Validation errors | yes | AnkerGames form | focus on the summary, jump links, draft kept | yes | 3 runtimes, both browsers, without scripts | no | `.local/evidence/upload-field-feedback-*` | acceptance |
| Receipt and target | yes | AnkerGames confirmation | title, target path, return to album choice | yes | 3 runtimes; original and eleven pre-images identical | no | `.local/evidence/upload-receipt-context-*` | acceptance |
| Own media | yes | PortWatch entry | edit/delete with return to the right row | yes | 3 runtimes, both browsers, 320 without scripts | no | `.local/evidence/contributor-origin-*` | acceptance |
| Account and sign-in | yes | AnkerGames account | return to the card, notice for a missing image | yes | 3 runtimes, Chromium 1200, Firefox 320 without scripts | no | `.local/evidence/media-sign-in-*`, `account-recovery-*` | acceptance |
| Profile and page size | yes | PortWatch settings | save profile data and page size | yes | 3 runtimes, both browsers | no | `.local/evidence/gallery-page-size-*`, `gallery-account-*` | acceptance |

Missing equivalents: the references show public report and account entries; signed-in upload and profile states were not walked there. A direct comparison of the receipt views remains open.

### ACP categories with detail editor · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Tree and branch state | yes | WoltLab article/media categories live 7 Dec (add form, row actions), CrozzTube content | bulk actions, separate tabs, filter reset | yes | PHP 8.4/8.5/8.6, Chromium/Firefox 320 dark, 1200 light, 360 without scripts | no | `.local/evidence/category-branch-state-*`, `categories-chromium.txt` | acceptance |
| Create and edit | yes | WoltLab editor (record above the form) | current path, effective permission, receipt | yes | 3 runtimes, Chromium 1200, Firefox 360 dark without scripts | no | `.local/evidence/category-scoped-receipt-*` | acceptance |
| Move destination | yes | WoltLab 6.3 category form/tree source; CrozzTube category editor | searchable destination, branch exclusion, destination path/position and inherited-view preview; native form fallback | yes | synthetic saves and reopen on PHP 8.4/8.5/8.6; public path and ACL after move | no | `.local/evidence/category-move-picker-*`, `category-move-filter-*`, `category-move-handle-php*.log` | acceptance |
| Drag source and ordering | yes | WoltLab 6.3 `CategoryNodeTreeView`: leading dedicated handle; “Save sorting” after changes | only the leading handle starts native drag; row title/info/menu read left-to-right; name/link stay selectable; handle and row-menu action open the protected destination dialog; remove direct up/down row actions | yes | `dev/tests/category-handle-browser.cjs`: text drag no-op, handle preview, no direct order action, keyboard menu, Escape cancel; Chromium/Firefox 320/1440; isolated tree at 320/1100 light/dark | yes · 7 Dec 2026 for approved action hierarchy | `.local/evidence/category-handle-final-{chromium,firefox}.log`, `.local/evidence/category-gallery-filter-final.log`, existing category move evidence | page title and duplicate Add entry remain outside accepted scope |
| Sort and position | yes | WoltLab 6.3 save-sorting endpoint | saved path/position receipt on the affected row; explicit moves are revision-checked; remove redundant direct actions | yes | PHP 8.4.28/8.5.13/8.6.0, Chromium/Firefox 320/1100/1440 | yes · 7 Dec 2026 for approved action hierarchy | `.local/evidence/category-order-feedback-*`, `category-move-position-*`, `category-gallery-release-php*.log`, `category-handle-final-*` | saved WoltLab reorder remains unobservable with its one-item data |
| Visibility and rights | yes | WoltLab permissions | inherited rights, guest limits | yes | 3 runtimes, both browsers | no | `.local/evidence/category-scoped-receipt-*`, `category-move-filter-*` | acceptance |
| Delete and restore | yes | WoltLab delete check | existing delete and restore cases | yes | 3 runtimes | no | `.local/evidence/category-scoped-receipt-*` | acceptance |
| Gallery navigation path | yes | WoltLab navigation | path after nesting and return | yes | 3 runtimes, both browsers | no | `.local/evidence/category-saved-context-*` | acceptance |

Remaining reference gap: the signed-in WoltLab 6.3 QA instance has only one article category and an empty media category list, so no saved sibling reorder or parent move was observable. The add/edit forms and row actions were opened without saving; source evidence describes the node tree but is not runtime proof. CrozzTube category management was observed on 5 December.

### ACP file audit and server import · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Run the file audit | yes | WoltLab system check live 7 Dec (environment, PHP/MySQL, filesystem, HTTPS; no media completeness) | running and finished reports, report-bound selection | yes | PHP 8.4/8.5/8.6, Chromium 1200 light, Firefox 320 dark without scripts | no | `.local/evidence/acp-file-audit-*`, `.local/evidence/reference-comparison-woltlab-2026-12-07.log` | acceptance |
| Result and return | yes | no equivalent checked | focus on the heading, return to the row, notice for another run | yes | 3 runtimes, both browsers | no | `.local/evidence/acp-file-audit-return-*` | acceptance |
| Single deletion | yes | no equivalent checked | receipt after deletion on page two, missing record | yes | 3 runtimes | no | `.local/evidence/acp-file-audit-return-*` | acceptance |
| Import preview | yes | WoltLab multi-upload (earlier view) | scan, selection, limit and counter | yes | PHP 8.4/8.5/8.6, Chromium 918, Firefox 360 without scripts | no | `.local/evidence/import-preview-limit-*` | acceptance |
| Title and category | yes | – | mixed selection, title kept, field notice | yes | 3 runtimes, both browsers | no | `.local/evidence/import-title-*`, `import-classic-scope-*` | acceptance |
| Submit and receipt | yes | – | form targets, anchor, redirect to the receipt | yes | 3 runtimes, Chromium 1200, Firefox 360 without scripts | no | `.local/evidence/import-response-*` | acceptance |

Missing equivalents: no direct live comparison with WoltLab or CrozzTube was made for the file audit and server import; the references show media lists and uploads, not the repair views.

### ACP templates and plugins · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Find and show templates | yes | WoltLab templates live 7 Dec (list with app, name, last change; template group selector; groups with directory and counts) | search, list, recognise write protection | yes | 3 runtimes, read-write and read-only paths separate; live demo: set selector, search, file list | no | `.local/evidence/templates-*`, `.local/evidence/reference-comparison-woltlab-2026-12-07.log` | acceptance |
| Edit and review | yes | WoltLab editor | review the change before saving | yes | 3 runtimes, Chromium/Firefox, GTK fallback | no | `templates-rw8*`, `templates-ro8*`, `templates-browser.txt`, `templates-gtk.txt` | acceptance |
| Plugin list | yes | WoltLab plugin management | existing maintenance tools in one place | yes | 3 runtimes (cache, file audit, search index, keywords); dedicated list test: four built-in entries, title from the file header, filename fallback, unsafe names and symlinks ignored, pages only with an ACP session | no | `.local/evidence/acp-plugins-verification.log`, `acp-cache-*`, `acp-file-audit-*`, `acp-index-*` | acceptance |
| Run and return | yes | WoltLab ACP | receipt, focus, return per tool | yes | 3 runtimes, Chromium/Firefox 320–1440 | no | `acp-cache-browser*`, `acp-index-*` | acceptance |
| Rights and errors | yes | – | admin right, error notices | yes | 3 runtimes | no | `acp-cache-*`, `acp-file-audit-*` | acceptance |

Missing equivalents: the WoltLab template list and groups were compared live on 7 December 2026; creating a template there requires an own template group first. Neither system offers a plugin manager with install and uninstall; 4cms currently ships only the bundled maintenance tools (I-60 open).

### ACP mail and statistics · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Recipients and preview | yes | WoltLab mail form live 7 Dec (subject, message, placeholders, HTML; no recipient selection or preview) | allowed accounts, filter edges, special characters kept | yes | PHP 8.4/8.5/8.6 with local test mailbox; Chromium/Firefox 320/918/1440, 320 without scripts | no | `.local/evidence/acp-mail-*`, `.local/evidence/reference-comparison-woltlab-2026-12-07.log` | external delivery, acceptance |
| Delivery and errors | yes | – | stale recipients, repeat protection, BCC, transport error | yes | 3 runtimes, local mailbox | no | `.local/evidence/acp-mail-*` | acceptance |
| Metrics in the image editor | yes | WoltLab media view (earlier) | review values, confirm before saving | yes | 3 runtimes, both browsers, 320 without scripts | no | `.local/evidence/acp-image-statistics-*` | acceptance |
| Review a statistics change | yes | – | preview of the change before saving | yes | 3 runtimes, screenshots 320/1100 | no | `.local/evidence/stats-{form,review}-*`, `stats-release*` | acceptance |
| Return, rights and errors | yes | – | focus, return to the draft, admin right | yes | 3 runtimes, both browsers | no | `acp-mail-*`, `stats-*` | acceptance |

Missing equivalents: the WoltLab mail form was compared live (subject, message, placeholders, HTML; no recipient selection or preview), as was the statistics view (period, unit, values). No CrozzTube or WoltLab equivalent for recipient selection and preview exists; external mail delivery stays installation-specific.

### Gallery search and album page · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Quick search in the header | yes | AnkerGames search | suggestions, local choice, native search | yes | PHP 8.4/8.5/8.6, Chromium 1200, Firefox 320 without scripts | no | `.local/evidence/header-image-search-*`, `album-result-keys-*` | acceptance |
| Advanced search and filters | yes | AnkerGames filter bar, PortWatch sorting | removable filters, keep album/tag criteria | yes | 3 runtimes, both browsers, without scripts | no | `.local/evidence/search-remove-filters-*`, `search-album-scope-*` | acceptance |
| Tag refinement | yes | WoltLab Plugin Store filter | keep/drop tag, album stays | yes | 3 runtimes, 1200 light, 320 dark without scripts | no | `.local/evidence/search-tag-refinement-*` | acceptance |
| Results, empty state, focus | yes | – | focus on results, correction without loss | yes | 3 runtimes, both browsers | no | `.local/evidence/search-response-focus-*` | acceptance |
| Pagination and size | yes | AnkerGames pagination | page size, return from detail | yes | 3 runtimes, Chromium 1200, Firefox 360 | no | `.local/evidence/search-size-*`, `gallery-pagination-focus-*` | acceptance |
| Album page and subalbums | yes | WoltLab Plugin Store categories | catalogue, subalbums, last page, return | yes | 3 runtimes, 320/768/1440, without scripts | no | `.local/evidence/album-page-view-*`, `album-sections-*` | acceptance |

Missing equivalents: the references show public catalogues; a comparison of advanced filter semantics and empty states with the WoltLab/CrozzTube ACPs is outstanding.

### E-cards, postcards and profile media · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Entry and draft | yes | AnkerGames report (related) | remember the entry from detail, ranking, album in the draft | yes | PHP 8.4/8.5/8.6, Chromium/Firefox 320/918/1440 | no | `.local/evidence/postcard-origin-*`, `postcard-ranking-*` | acceptance |
| Preview and correction | yes | – | field links, draft, focus in preview/edit | yes | 3 runtimes, both browsers, without scripts | no | `.local/evidence/postcard-feedback-*` | acceptance |
| Delivery and receipt | yes | – | check code, write lock, retry, receipt binding | yes | 3 runtimes, both browsers | no | `.local/evidence/postcard-receipts-*`, `postcard-feedback-*` | acceptance |
| Recipient view | yes | – | current image rights, expiry, recipient link | yes | 3 runtimes | no | `.local/evidence/postcard-receipts-*` | acceptance |
| Return paths | yes | – | to detail, album, ranking, “New images” | yes | 3 runtimes, 320/918/1440 | no | `.local/evidence/postcard-origin-*` | acceptance |
| Profile media | yes | WoltLab profile (earlier) | media per account, filter, return from detail | yes | 3 runtimes, Chromium/Firefox 320/918/1440, 320 without scripts | no | `.local/evidence/gallery-profile-media-*` | acceptance |

Missing equivalents: no direct reference exists for e-cards; profile media were only compared with earlier WoltLab views. A signed-in live pass remains open.

### ACP overview and dashboard · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Metrics and status | yes | WoltLab dashboard live 7 Dec (version, database, webserver, PHP, limits; no content counters) | pending approvals, trend KPIs, storage status | yes | PHP 8.4/8.5/8.6 dashboard fixture; Chromium 1440/390/320 without overflow: quick-access bar, four trend KPIs, three tiles, 14-day chart with totals, segmented storage/health, three ranking cards | no | `.local/evidence/admin-dashboard-polish-2026-12-08.log`, `.local/evidence/reference-comparison-woltlab-2026-12-07.log` | acceptance |
| Quick actions | yes | CrozzTube ACP | eight quiet pills for category, approvals, tags, Pages, boxes, maintenance, settings and backup; one ACP button geometry | yes | 3 runtimes, both browsers | no | `.local/evidence/admin-dashboard-polish-2026-12-08.log`, `acp-navigation-*` | acceptance |
| Presence and activity | yes | WoltLab online list (earlier) | compact chips with relative time and roles, no IP or raw session location; media/member/comment previews and pending badges | yes | 3 runtimes dashboard fixture; Chromium 1440/390/320, hidden addresses | no | `.local/evidence/admin-dashboard-polish-2026-12-08.log` | acceptance |
| Navigation and shell | yes | WoltLab ACP | desktop navigation, compact menu, scroll position | yes | 3 runtimes, Chromium/Firefox 320×395 and wide | no | `.local/evidence/acp-navigation-*`, `acp-drawer-position-*` | acceptance |
| System/light/dark and keyboard | yes | – | switch, focus, return | yes | 3 runtimes, both browsers | no | `acp-structure-*`, `acp-navigation-*` | acceptance |
| Status messages | yes | – | notices on dashboard entries | yes | 3 runtimes | no | `acp-drawer-position-*` | acceptance |

Missing equivalents: the WoltLab dashboard exists only as a reference screenshot; a signed-in live comparison and the CrozzTube dashboard view are missing.

### Setup and installation · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Entry and lock | yes | WoltLab installer through source evidence (language, license, system requirements, database, account, package installation); no live install | release key, locked state | yes | PHP 8.4/8.5/8.6, Chromium/Firefox (own setup local) | no | `.local/evidence/acp-setup-*`, `.local/evidence/reference-comparison-woltlab-installer-source.log` | live install as an open reference check (needs a separate instance), acceptance |
| Checks | yes | – | requirements, database, write access, upload limits | yes | 3 runtimes, installer and preflight runs | no | `acp-setup-installer-*`, `preflight-*` | acceptance |
| Form and errors | yes | – | field errors, kept input, focus | yes | 3 runtimes, Chromium/Firefox 320 dark | no | `acp-setup-form-mobile-dark.png`, `acp-setup-http-*` | acceptance |
| Completion and receipt | yes | – | summary, focus, return | yes | 3 runtimes, both browsers | no | `acp-setup-review-desktop.png`, `acp-setup-browser.txt` | acceptance |
| Read-only and retry | yes | – | read-only install, repeated visit | yes | 3 runtimes | no | `acp-setup-http-php85-readonly.txt`, `acp-setup-installer-php85-readonly.txt` | acceptance |

Missing equivalents: the own setup is verified locally on PHP 8.4.28, 8.5.13 and 8.6.0, including the read-only run and a repeated run. The WoltLab installer is available as source evidence (steps and fields, `.local/evidence/reference-comparison-woltlab-installer-source.log`); a live install would need a separate instance, and the existing QA instance stays untouched. It remains noted as an open reference check.

### Sign-in, registration and account recovery · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Sign-in in the gallery context | yes | AnkerGames sign-in | return to card/search, notice for expired results | yes | PHP 8.4/8.5/8.6, Chromium 1200, Firefox 320 without scripts | no | `.local/evidence/media-sign-in-*`, `gallery-login-origin-*` | acceptance |
| Registration | yes | AnkerGames has no own registration form (only Fluxer chat registration) | form, terms, errors | yes | 3 runtimes, Chromium/Firefox 320–1440 | no | `public-gallery-account-php8*`, `.local/evidence/gallery-account-*`, `.local/evidence/reference-comparison-2026-12-07.log` | acceptance |
| Forgot password | yes | – | reset link, expiry, repeat lock | yes | 3 runtimes, isolated mail and HTTP check | no | `.local/evidence/account-recovery-*` | acceptance |
| Account recovery | yes | – | 30-minute link, bound to hash and address, single use | yes | 3 runtimes, local test environment | no | `account-recovery-http.txt` | production delivery |
| Error states | yes | – | wrong credentials, kept input, focus | yes | PHP 8.5.13: installer fixture with wrong credentials (exact notice, username kept, no password echo); Chromium/Firefox 320/1440: notice, kept input, field label, no overflow | no | `.local/evidence/acp-accounts-installer-php85*.txt`, `.local/evidence/login-error-browser-verification.log`, `dev/tests/login-error.cjs`, `error-login-*.png` | acceptance |

Missing equivalents: AnkerGames has no own registration form; the registration linked there belongs to the external chat (Fluxer) and shows no gallery account details. WoltLab and CrozzTube sign-in flows were not live-compared.

### Rankings and top images · complete function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Metrics and entry | yes | PortWatch list | hits, ratings, comments, downloads | yes | PHP 8.4/8.5/8.6, Chromium/Firefox 320–1440 | no | `.local/evidence/rankings-*` | acceptance |
| Album paths and choice | yes | PortWatch status at the row | distinguishable paths, chosen scope, reset | yes | 3 runtimes, both browsers, without scripts | no | `.local/evidence/ranking-album-scope-*` | acceptance |
| Cards and actions | yes | AnkerGames cards | grid/list, lightbox per card | yes | 3 runtimes, 320/918/1440 | no | `.local/evidence/ranking-actions-*` | acceptance |
| Returns and focus | yes | – | focus on the card, return from detail | yes | 3 runtimes, both browsers | no | `ranking-album-scope-*`, `rankings-*` | acceptance |

Missing equivalents: a direct comparison of the ranking logic with WoltLab/CrozzTube is missing; PortWatch served as the pattern for status at the row.

### Contact form and member mail · function row

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Entry and rights | yes | – | contact only for signed-in members; guest gets the login | yes | guest: no form, notice about the missing sign-in; locked account (`user_level=1`) is refused and cannot reach the form; member and administrator can send; injected headers in the subject are refused (harness) | no | `.local/evidence/contact-php8*-run4.log` | acceptance |
| Recipient check | yes | – | check `user_showemail`/`user_allowemails` and the global setting | yes | locked recipient: exact “No user found!” notice, no extra mail (harness) | no | `.local/evidence/contact-php8*.log` | acceptance |
| Form and errors | yes | – | fields, kept input, focus | yes | harness: empty fields give the exact notice without mail; browser: labels and form heading linked, Tab from subject to message, native validation blocks an empty message, server notice with retained draft, no overflow at 390/1440 px in light and dark (Chromium/Firefox) | no | `.local/evidence/contact-php8*-run4.log`, `.local/evidence/contact-form-browser.log` | acceptance |
| Delivery and receipt | yes | – | local test delivery, feedback | yes | harness: success notice, exactly one captured mail with recipient and body; live demo: transport error “Es ist ein Fehler aufgetreten” (no mail transport) | no | `.local/evidence/contact-php8*-run3.log` | acceptance |
| Return paths | yes | – | back to the profile | yes | after sending, the recipient profile appears with the success notice (harness); in the browser the back link to the profile is present | no | `.local/evidence/contact-php8*-run4.log`, `.local/evidence/contact-form-browser.log` | acceptance |

Missing equivalents: the rights matrix is evidenced for guest, locked account, member and administrator; no separate group check is needed because contact permission follows the user level. Success, empty fields, header injection, unknown and locked recipient, return path and test delivery have harness evidence on PHP 8.4.28, 8.5.13 and 8.6.0; labels, tab order, native validation and layout are evidenced in Chromium and Firefox at 390/1440 px in light and dark. Only joint acceptance remains open.

### Home page configuration in the ACP · I-59

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| “Appearance” entry | yes | WoltLab options, CrozzTube website configuration | “Appearance” keeps only the home page slider; section order moves to box management | yes | demo: Settings → Appearance, German/English/Spanish | no | `.local/evidence/home-sections-verification.log` | acceptance |
| Pagination | yes | WoltLab pagination | `paging_range` moved from its own “Page navigation” section into “Appearance”; old links redirect there | yes | demo: field in Appearance, `section=navigation` redirects to `appearance#settings-paging_range` | no | `.local/evidence/settings-navigation.log` | acceptance |
| Section order | yes | WoltLab boxes | no longer in settings, but via box position/order (I-33) | yes | demo: top images, new images and categories are boxes in default order | no | `.local/evidence/home-box-manager.log` | acceptance |
| Immediate effect | yes | – | settings and box changes clear the page cache | yes | Chromium/Firefox: change visible without a stale cache | no | `.local/evidence/settings-navigation.log`, `.local/evidence/home-box-manager.log` | acceptance |

Missing equivalents: home page order now lives entirely in boxes; I-59 limits itself to slider and pagination. Further options (for example page size) remain separate areas.

### Home page boxes · I-33

| Step | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Administration | yes | WoltLab box list (`gridView`: ID, name, type, position, row switch, action menu), CrozzTube website configuration | dedicated ACP page “Boxes”; direct activation switch in the row, compact panel/table, icon actions and shared snackbar | yes | demo: list, create, edit, toggle, delete; Chromium/Firefox 320/1440; harness 3 runtimes | no | `.local/evidence/home-box-manager.log`, `.local/evidence/acp-pattern-homeboxes-320.png`, `dev/installer_smoke.py --box-only` | acceptance |
| Shared list pattern | yes | WoltLab box list and “Rebuild data” action list, CrozzTube content lists | one page lead, panel header with count and primary action, shared data table, status switch, icon actions, empty state; labelled cards below 760px | yes | Chromium/Firefox: boxes, maintenance and tags at 320/768/1440 without horizontal overflow; harness on PHP 8.4/8.5/8.6 | no | `.local/evidence/acp-pattern-stage1.log`, `.local/evidence/acp-pattern-*.png` | acceptance |
| Standard boxes | yes | WoltLab system boxes (slider, user, categories, lists) | slider, top images, random image, new images, categories and account as predefined types; footer links stay menus | yes | demo: “Create standard boxes” adds six boxes; fresh installs activate top images, new images and categories and leave slider, random and account disabled | no | `.local/evidence/home-box-manager.log` | acceptance |
| Position and order | yes | WoltLab position/order | position 1–5 and order within the position; multiple boxes | yes | demo: two boxes before the latest section, one box at position 4 | no | `.local/evidence/home-box-manager.log` | acceptance |
| Visible images and rights | yes | WoltLab box with category filter | only active images, category/image rights, author, WebP cards | yes | demo and harness: visible images, inactive and restricted category excluded | no | `.local/evidence/home-box-manager.log` | acceptance |
| Empty and disabled | yes | WoltLab `isDisabled` and `hasContent()` | disabled and empty boxes drop out with target and separator | yes | demo and harness: disabled and empty box without section/target | no | `.local/evidence/home-box-manager.log` | acceptance |
| Origin and return | yes | WoltLab box detail | detail from a box returns to its jump target | yes | demo: “Back to selected box” with `from_home=box-<id>` | no | `.local/evidence/home-box-manager.log` | acceptance |
| Leaving settings | yes | – | no blocking browser dialog; visible notice remains | yes | Chromium/Firefox: switching after a change without a dialog, notice visible | no | `.local/evidence/settings-navigation.log` | acceptance |

Missing equivalents: WoltLab separates box, content, page table and page order and allows arbitrary controllers and conditions; 4cms uses one table with fixed controllers. The owner selected targeting across public content page families; named slots, route mapping, controller eligibility and conditions remain open.

### Further actions · per-action matrix

Additional actions without their own function row yet. Status levels as above; “accepted” remains open everywhere.

| Action | recorded | compared | decided | implemented | tested | accepted | Revision and evidence | open |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| ACP tag management | yes | WoltLab tag list and editor live 7 Dec (“Synonym für” column, name + comma-separated synonyms), CrozzTube tag field | list, search, usage, rename, synonyms | yes | 3 runtimes, Chromium/Firefox 320/1180; live demo: exact/partial search, usage filter, sort by image count, method and CSRF guards, 404 for missing tags, 422 for an empty name | live synonym acceptance yes | `.local/evidence/tag-synonyms-live-acceptance-run2.log`, `acp-tags-live-verification.log`, `tags-acp-workspace-*`, `tag-synonyms-live-acceptance-run1.log` | acceptance of the other actions |
| Guest check (CAPTCHA) | yes | – | text question only on submit | yes | 3 runtimes, both browsers | no | `guest-comment-check-verification.log` | effectiveness against spam |
| Single and ZIP download | yes | AnkerGames download | rights, counter, error return | yes | 3 runtimes, both browsers | no | `download-origin-*` | acceptance |
| Search index maintenance | yes | I-12 | scope, rollback, lock, feedback | yes | 3 runtimes, both browsers; “Maintenance” menu entry in three languages, page reachable through the regular entry | no | `acp-index-*`, `.local/evidence/maintenance-nav-verification.log`, `dev/tests/acp-plugins.py` | acceptance |
| Keyword migration | yes | – | migration, check, return | yes | 3 runtimes, Chromium/Firefox 320/918/1440 | no | `acp-keywords-*` | acceptance |
| Log out | yes | – | confirmation, end session, return | yes | PHP 8.4/8.5/8.6; Chromium/Firefox 320/1440; pre-logout cookie rejected | no | `session-php8*.log`, `dev/tests/session.cjs` | acceptance |

Missing equivalents: live comparisons of the ACP actions with WoltLab and CrozzTube are missing; the matrix relies on earlier observations and source code.

Every recorded action now has at least one status level. The remaining acceptance needs the owner.


### Live reference CrozzTube ACP · 7 December 2026

Checked while signed in: **Content** (Type/Category/Visibility/Status filters, “More Filters”, reset, bulk actions, export/mass import, empty “No records found”), **Reports** (Content/Users/Live/Copyright/Appeals tabs, Report Type/Priority/Status/Moderator filters, reset, resolution rate, review queue) and **Website Configuration** (grouped Branding and Login & Registration sections with preview/edit, no field search seen). Applied to 4cms: filter bar with reset before the entries, actions at the row, grouped settings with preview. WoltLab remains open: the `wsc-shr1nkr-qa` stack is stopped (exited), ports 80/443 unpublished; starting it needs the owner's approval.

### Live reference WoltLab ACP · 7 December 2026

Checked read-only while signed in through the WSC Local dashboard (“ACP öffnen”, one-time handover):

- **Media** (`?media-list/`): heading “Medien”, action “Hochladen”, “Filter”, empty state “Es wurden keine Einträge gefunden.” – filter bar before the entries, as in 4cms.
- **Tags** (`?tag-list/`): “Tag hinzufügen”, filter; columns ID, Name, **Synonym für**, language, usages; rows “test” and “xx test”. The editor (`?tag-edit/1-test/`) offers **Name** and **Synonyme** as a comma-separated list with a note that tags are separated by commas; “xx” is stored there as a synonym of “test”. Confirms the 4cms model (main tag + synonyms, usage count); 4cms adds the preview and confirmation before a merge.
- **Users** (`?user-list/`): “Schnellsuche”, “Benutzer hinzufügen”, “Spalten”, “Filter”; columns ID, avatar, username, email, registration, last activity. 4cms keeps search/filter and row actions.
- **Configuration** (`?option/8/`): tabs page/maintenance/system/emails/payment, fields with “einsprachig” and yes/no choices. No field search was visible in the header; 4cms adds one across all 62 settings.
- **Templates** (`?template-list/`, `?template-group-list/`): “Template hinzufügen”, filter, selector “Templategruppe: Standardtemplates”; columns ID, App, Name, last change. The group list shows ID, name, directory, template and style counts. “Template hinzufügen” requires an own template group first; 4cms edits the files of the active set with search and write protection instead.
- **Installer** (source evidence from the suite archive, SHA-256 `6368e40d…`): steps for language, license, system requirements, database (host, user, password, name; conflicting tables), admin account (name, password + confirmation, email + confirmation) and package installation. No live install; the 4cms setup is checked locally on three runtimes.
- **Dashboard** (`?index/`): version, database name, webserver, MySQL and PHP version plus memory, POST and upload limits, and vendor credits. Content counters, storage usage or an online list are absent.
- **Comment moderation:** this QA instance has no entry for it; the menu lists only notices and failed logins. CrozzTube reports cover moderation.
- **System check** (`?system-check/`): tests for webserver, PHP, MySQL, filesystem and HTTPS, each “Test bestanden”. Checks the environment, not media file completeness.
- **Email all users** (`?user-mail/&action=all`): subject, message, `{$username}`/`{$email}` placeholders and “E-Mail als HTML versenden”; no recipient selection and no preview.
- **Statistics** (`?stat/`): period and unit (day, week, month, year), values/change/total, sections general data, users, attachments; “Als Tabelle anzeigen” and refresh.
- **Categories** (`?article-category-list/`, `?media-category-list/`): list with “Kategorie hinzufügen” and filter; the article list holds “Default Category”, the media list is empty (“Es wurden keine Einträge gefunden.”). The add form offers title, description, “HTML in der Beschreibung verwenden”, “Kategorie deaktivieren”, sort field, ascending/descending order, parent category and position. Row actions open the editor, a subcategory and deletion. The 4cms category list adds a path/ID filter, filter presets (no direct images, with inactive images, awaiting review, restricted visibility), expand/collapse all, and the “Current parent → Destination parent” preview with the target path and visibility; WoltLab shows no destination preview before saving. This QA instance has no gallery module, but the core category lists cover the flow.

Access through the intended dashboard action; no credentials were read or logged.

### Public gallery

- **Navigation and discovery.** Follow the header, footer, search dialog with category paths and its script-free disclosure, album tree, account controls and appearance selector across the entire gallery. Start at `index.php` with no visible media, one item, then a mixed collection. Check the feature area, popular and recent shelves, category previews, browse controls and online list. Follow each link to its destination. Inspect the header and home templates, gallery script and `includes/page_header.php`.
- **Albums, search and rankings.** In `categories.php` descend through at least three levels and return through breadcrumbs. Include a parent with children only, an empty leaf and a restricted sibling. In `search.php` test quick and advanced searches, editing criteria, zero matches and pagination. In `top.php` switch between views, rating, votes and downloads. Preserve filters, page size and the current location when changing views.
- **Media detail and collections.** In `details.php` check media, description, EXIF/IPTC, neighbouring items, comments, rating and allowed actions. Follow saved items to `lightbox.php`, remove individual items and check the empty collection. Exercise single and ZIP delivery in `download.php`. Shared actions also live in `includes/page_header.php`. Check image and comment feeds in `rss.php` and challenge images in `captcha.php` as responses with their own formats.
- **Accounts and contributions.** Follow sign-in, return destination, sign-out, signup and activation through `login.php`, `logout.php` and `register.php`. Split `member.php` into public profile and contact, own profile, password recovery, upload, contribution editing, removal confirmations and receipts. Include moderation, validation failures and cancelled changes. In `postcards.php` inspect composition, preview, correction, sending, receipt, recipient view and expiration. Inspect the corresponding mail templates separately.

### Administration

- **Entry and shared controls.** Start signed out at `admin/index.php`. Check login, deep links, account controls, current location, compact navigation and return to the gallery. The shared sources are `admin_global.php`, `admin_functions.php`, `fourcms-admin-shell.php`, the ACP stylesheet and script under `admin/`. In `home.php` compare empty and populated summaries, rankings, links and pending work.
- **Albums and media.** Cover hierarchy, ordering, permissions and removal impact in `categories.php`. Follow the image list through search, selection, creation, editing and removal in `images.php`. Compare import preview and classic import in `checkimages.php`. Inspect progress, duplicates, partial failures, result receipts, thumbnail generation and resizing. The progress window has its own `progress.php` document.
- **Moderation and people.** In `validateimages.php` inspect pending media, corrections, approval, rejection and mixed batch outcomes. In `comments.php` check filtering, editing and removal. In `users.php` and `usergroups.php` check activation, editing, memberships, permissions and ownership changes on deletion. Include recipient choice and delivery feedback in `email.php`. Check conditional menu items with the applicable account integration.
- **Configuration.** Cover all seven sections and 62 declared fields below. Check discovery, dependencies, validation, retained values and return after saving. Compare the template catalogue, source view, editing and preview in `templates.php`. Include read-only operation and concurrent changes.
- **Operations.** Review the statistics scope, preview and confirmation, backup selection, download and restore, PHP information, cache clearing, file checking, keyword migration and search indexing. Use isolated fixtures for writes and a local mail sink. Include long-running stages, empty results and interrupted work.

### Setup and shared states

The administration shell, archive assistant and installer use the operating-system appearance while the theme script is unavailable or has yet to apply a saved choice. The explicit System, Light and Dark controls remain available with scripts. The CSS check covers the image list, settings controls and the two setup entry pages.

Review both archive routes, source selection, size warnings, conflicts and the comparison result in `dev/browser/index.php` and `dev/browser-view.php`. In `install.php` follow unlock, requirements, media diagnostics, database and administrator form, preview, correction, configuration handoff and completion. The four original `update_*` scripts remain in the file list for provenance. They are outside the supported installation flow.

For every interactive surface record the route, fixture, role, locale, viewport, theme, build, expected outcome and observed result. Include guest, member and administrator where relevant. Check German, English and existing Spanish variants, keyboard focus and return, zoom, reduced motion, touch, script-free fallback, system/light/dark appearance and narrow through wide screens. Check empty, single, crowded, long text, missing preview, denied access, errors and successful completion. Keep sensitive host and account details out of screenshots. Existing checks include `dev/installer_smoke.py`, `dev/tests/browser_integration.py`, the gallery navigation and theme tests, category layout, settings finder and template review. Record the exact tested states before closing an item.

## Gaps to carry forward

1. The modern gallery targets `default_960px`. The other two families retain most original views. A template may remain for an alternate branch even when the modern route uses a replacement. Verify the active branch before changing or removing anything.
2. Seven default_960px media templates use native playback and seven use file cards. The three still-image templates remain unchanged, as do all 17 in each other family. Check real rendering and fallback separately for still images, portrait and landscape video, audio, documents, archives and unsupported formats. A file extension in this list says nothing about decoder support, upload policy or a working preview.
3. Maintenance retains its original entry URLs, including the compact media progress fallback. Inspect the remaining interruption, partial failure and recovery states directly, including the classic advanced import route.
4. A gallery feature area, the ACP shell and the installer are separate contexts. Verify common typography, spacing, focus and actions across them while keeping their navigation task-specific. Dynamic extensions, third-party templates and deployment-specific permissions require a separate run against the actual installation.

## Reproduce and interpret the source list

From the checkout, use a clean integrated tree prepared via [integration](INTEGRATION.md).

```sh
python3 -B dev/tests/surface_inventory.py /path/to/4images1.11.zip --site .local/site
```

The check verifies the archive digest, compares relevant integrated files against the archive and patch digests, then compares the generated block with both documents. With `--print` it prints the proposed block for review without editing files. When it changes, inspect the affected flows, update both narratives and replace both blocks. The check runs without loading the gallery configuration, contacting the database or executing site PHP.

- `+` means added, `~` changed, `=` identical to the archive. Paths are relative to the integrated site except the separate archive wizard. Its labels are response states. Other labels are literal action names. A dash means no named action was detected.
- `↳` identifies additional sources and shared or historical action branches. `◇` lists literal template references found in the selected sources. The settings list gives the declared input type. The remaining groups cover support PHP, template, feed, email, CSS and JS files. A shared group lists matching filenames and change classifications across directories. File contents may differ by language or theme.
- Extraction uses known comparisons, lists, dispatch maps and menu links. Dynamic routing, early returns, permission checks, conditional templates, query options and JS-only states require source and browser review. References may include inactive branches. Static checks do not establish reachability, accessibility or visual acceptance.

<!-- surface-inventory -->
```text
+ dev/browser/index.php  access choose configure confirm download failed form invalid occupied preview ready requirements size

~ admin/backup.php  deletebackup downloadbackup makebackup modifybackups restorebackup reviewdelete
    reviewrestore showbackup
    ↳ admin/fourcms-admin-backup.php, admin/fourcms-admin-backup-view.php
~ admin/categories.php  addcat deletecat editcat modifycats ordercat removecat savecat updatecat
    ↳ admin/fourcms-admin-categories.php
~ admin/checkimages.php  checkimages importfiles savenewimages
~ admin/comments.php  deletecomment editcomment findcomments modifycomments removecomment
    updatecomment
    ↳ admin/fourcms-admin-comments.php
~ admin/email.php  editdraft emailusers previewemail sendemails
    ↳ admin/fourcms-admin-mail.php, admin/fourcms-admin-mail-view.php
~ admin/home.php  home
~ admin/images.php  addimages deleteimage editimage findimages modifyimages removeimage saveimages
    tags tagsuggestions updateimage
~ admin/index.php  login
    ↳ admin/admin_global.php
~ admin/phpinfo.php  –
~ admin/plugins/clear_cache.php  clearcache
    ↳ admin/fourcms-admin-cache.php
~ admin/plugins/files_check.php  checkimages deleteimage final intro removeimage
    ↳ admin/fourcms-admin-file-audit.php, admin/fourcms-admin-file-audit-view.php
~ admin/plugins/migrate_keywords.php  migratekeywords
    ↳ admin/fourcms-admin-keyword-migration.php, admin/fourcms-admin-keyword-migration-view.php
~ admin/plugins/rebuild_searchindex.php  buildsearchindex emptyindex
    ↳ admin/fourcms-admin-search-index.php, admin/fourcms-admin-search-index-view.php
~ admin/progress.php  –
    ↳ admin/fourcms-admin-progress.php
~ admin/resizer.php  resizeimages resizeoriginals selectoptions selectoriginals
    ↳ admin/fourcms-admin-resizer.php
~ admin/settings.php  modifysettings updatesettings
    ↳ admin/fourcms-admin-settings-view.php
~ admin/stats.php  editstats previewstats resetstats updatestats
    ↳ admin/fourcms-admin-stats.php
~ admin/templates.php  edittemplate loadtemplate modifytemplates previewtemplate savetemplate
    ↳ admin/fourcms-admin-templates.php
~ admin/thumbnailer.php  checkthumbnails createthumbnails
~ admin/usergroups.php  addgroup deletegroup editgroup editpermissions edituser modifygroups
    removegroup updategroup updatepermissions updateuser
    ↳ admin/fourcms-admin-groups.php
~ admin/users.php  addusers deleteuser edituser findusers modifyusers removeuser saveusers
    updateuser
~ admin/validateimages.php  editimage saveimages updateimage validateimages
= captcha.php  –
~ categories.php  –
    ◇ categories thumbnail_bit
~ details.php  postcomment
    ◇ bbcode comment_bit comment_form details
~ download.php  lightbox zip
    ↳ includes/fourcms-gallery-download.php, includes/fourcms-gallery-download-notice.php
    ◇ fourcms_account
~ index.php  –
    ◇ home random_image thumbnail_bit
~ install.php  edit install preview unlock
    ↳ fourcms-setup.php
~ lightbox.php  –
    ◇ lightbox thumbnail_bit
~ login.php  –
    ◇ error fourcms_account user_loginform
~ logout.php  –
    ↳ includes/fourcms-gallery-signout.php
    ◇ error fourcms_account
~ member.php  contributorreceipt deletecomment deleteimage editcomment editimage editprofile
    emailuser lostpassword mailform passwordreset profileupdated removecomment removeimage
    sendpassword showprofile updatecomment updateimage updatepassword updateprofile uploadform
    uploadimage uploadreceipt
    ↳ includes/fourcms-gallery-contributor-route.php, includes/fourcms-gallery-upload.php
    ◇ bbcode fourcms_account fourcms_upload_receipt member member_deletecomment member_deleteimage
      member_editcomment member_editimage member_editprofile member_lostpassword member_mailform
      member_profile member_uploadform
~ postcards.php  createcard modifycard previewcard receipt sendcard showcard
    ↳ includes/fourcms-gallery-postcard-route.php
    ◇ fourcms_account fourcms_postcard_compose fourcms_postcard_preview postcard_create
      postcard_preview
~ register.php  activate register signup
    ◇ fourcms_account register register_form register_signup
~ rss.php  comments images
    ↳ includes/fourcms-gallery-rss.php
    ◇ rss rss_item
~ search.php  –
    ◇ search search_form thumbnail_bit
+ thumbnail.php  –
~ top.php  –
    ◇ top

↳ admin/fourcms-admin-account.php  addusers saveusers updateuser
↳ admin/fourcms-admin-image-edit.php  updateimage
↳ admin/fourcms-admin-image-import.php  savenewimages
↳ admin/fourcms-admin-upload-limit.php  saveimages updateimage
↳ admin/fourcms-admin-user-delete.php  deleteuser
↳ admin/fourcms-image-editor.php  updateimage
↳ admin/fourcms-image-queue.php  saveimages
↳ admin/fourcms-image-review.php  updateimage
↳ includes/fourcms-gallery-lightbox.php  addtolightbox clearlightbox removefromlightbox
↳ includes/page_header.php  addtolightbox clearlightbox rateimage removefromlightbox
↳ update_1.0_to_1.5.php  addnewtables finish intro updatecategoriestable updateimagestable updatelighboxestable updatesettings updateuserstable
↳ update_1.5_to_1.6.php  buildsearchindex emptyindex finish intro starteditsearchindex updatetables
↳ update_1.6.1_to_1.7.php  finish intro updatesettings
↳ update_RC-1_to_RC-2.php  addsearchindex addtables copyimages createcategories finish intro

admin/settings.php
  general
    site_name(text) site_email(email) template_dir(select) language_dir(select) date_format(text)
    time_format(text) use_smtp(radio) smtp_host(text) smtp_username(text) smtp_password(password)
    convert_tool(select) convert_tool_path(text) gz_compress(radio) gz_compress_level(integer)
  categories
    cat_order(select) cat_sort(select) cat_cells(integer) cat_table_width(width)
    cat_table_cellspacing(integer) cat_table_cellpadding(integer) num_subcats(integer)
  images
    image_order(select) image_sort(select) new_cutoff(integer) image_border(integer)
    image_table_width(width) image_table_cellspacing(integer) image_table_cellpadding(integer)
    image_cells(integer) default_image_rows(integer) custom_row_steps(integer)
  uploads
    upload_mode(radio) allowed_mediatypes(text) max_thumb_width(integer) max_thumb_height(integer)
    max_thumb_size(integer) max_image_width(integer) max_image_height(integer)
    max_media_size(integer) upload_notify(radio) upload_emails(text) auto_thumbnail(radio)
    auto_thumbnail_dimension(integer) auto_thumbnail_resize_type(radio)
    auto_thumbnail_quality(integer)
  comments
    badword_list(textarea) badword_replace_char(text) wordwrap_comments(integer)
    html_comments(radio) bb_comments(radio) bb_img_comments(radio)
  navigation
    paging_range(integer)
  accounts
    user_edit_image(radio) user_delete_image(radio) user_edit_comments(radio)
    user_delete_comments(radio) account_activation(radio) activation_time(integer)
    session_timeout(integer) display_whosonline(radio) highlight_admin(radio)

+ ./
  fourcms-setup-storage.php fourcms-setup-view.php fourcms-setup.php

= ./
  config.new.php update_1.0_to_1.5.php update_1.5_to_1.6.php update_1.6.1_to_1.7.php
  update_RC-1_to_RC-2.php

~ ./
  global.php

+ admin/
  fourcms-admin-account-view.php fourcms-admin-account.php fourcms-admin-backup-restore.php
  fourcms-admin-backup-storage.php fourcms-admin-backup-tags.php fourcms-admin-backup-view.php
  fourcms-admin-backup.php fourcms-admin-cache.php fourcms-admin-categories-view.php
  fourcms-admin-categories.css fourcms-admin-categories.js fourcms-admin-categories.php
  fourcms-admin-category-delete.php fourcms-admin-comments-view.php fourcms-admin-comments.css
  fourcms-admin-comments.js fourcms-admin-comments.php fourcms-admin-dashboard.css
  fourcms-admin-dashboard.php fourcms-admin-date-range.php fourcms-admin-file-audit-view.php
  fourcms-admin-file-audit.php fourcms-admin-groups-store.php fourcms-admin-groups-view.php
  fourcms-admin-groups.php fourcms-admin-image-create-view.php fourcms-admin-image-create.js
  fourcms-admin-image-create.php fourcms-admin-image-delete-view.php fourcms-admin-image-delete.php
  fourcms-admin-image-edit-view.php fourcms-admin-image-edit.css fourcms-admin-image-edit.php
  fourcms-admin-image-import-view.php fourcms-admin-image-import.php fourcms-admin-images-view.php
  fourcms-admin-images.css fourcms-admin-images.php fourcms-admin-keyword-migration-view.php
  fourcms-admin-keyword-migration.php fourcms-admin-mail-view.php fourcms-admin-mail.php
  fourcms-admin-progress.php fourcms-admin-raster.php fourcms-admin-resizer-view.php
  fourcms-admin-resizer.php fourcms-admin-runtime.php fourcms-admin-search-index-view.php
  fourcms-admin-search-index.js fourcms-admin-search-index.php fourcms-admin-settings-view.php
  fourcms-admin-settings.css fourcms-admin-settings.js fourcms-admin-settings.php
  fourcms-admin-shell.php fourcms-admin-snackbar.css fourcms-admin-stats-view.php
  fourcms-admin-stats.php fourcms-admin-tags.php fourcms-admin-templates-view.php
  fourcms-admin-templates.js fourcms-admin-templates.php fourcms-admin-thumbnailer-view.php
  fourcms-admin-thumbnailer.php fourcms-admin-upload-limit.php fourcms-admin-user-delete-plan.php
  fourcms-admin-user-delete-view.php fourcms-admin-user-delete-writer.php
  fourcms-admin-user-delete.php fourcms-admin-users-view.php fourcms-admin-users.php
  fourcms-admin.css fourcms-admin.js fourcms-image-editor.php fourcms-image-queue.css
  fourcms-image-queue.php fourcms-image-review.php fourcms-setup.css fourcms-tabler.min.css

= admin/
  browserSniffer.js calendar.js cpstyle.css

~ admin/
  admin_functions.php admin_global.php

+ includes/
  fourcms-category-policy.php fourcms-category-upload-guard.php fourcms-comment-storage.php
  fourcms-content-storage.php fourcms-file-audit-remote.php fourcms-gallery-account.php
  fourcms-gallery-context.php fourcms-gallery-contributor-route.php fourcms-gallery-contributor.php
  fourcms-gallery-download-notice.php fourcms-gallery-download.php fourcms-gallery-lightbox.php
  fourcms-gallery-mail.php fourcms-gallery-postcard-route.php fourcms-gallery-postcards.php
  fourcms-gallery-profile.php fourcms-gallery-rankings.php fourcms-gallery-rss.php
  fourcms-gallery-signout.php fourcms-gallery-upload.php fourcms-gallery-webp.php
  fourcms-image-deletion.php fourcms-image-storage.php fourcms-index-storage.php fourcms-product.php
  fourcms-public-search.php fourcms-tag-schema.php fourcms-tag-suggestions.php fourcms-tags.php
  fourcms-upload-file-limit.php

= includes/
  captcha_utils.php constants.php db_field_definitions.php db_utils.php page_footer.php
  search_utils.php template.php upload.php upload_definitions.php

~ includes/
  auth.php cache_utils.php csrf_utils.php db_mysql.php db_mysqli.php email.php functions.php
  image_utils.php page_header.php paging.php security_utils.php sessions.php zip.php

= lang/deutsch/ lang/english/ lang/spanish/
  install.php

~ lang/deutsch/ lang/english/ lang/spanish/
  admin.php main.php

= lang/deutsch/email/ lang/english/email/ lang/spanish/email/
  activation_success.html admin_activation.html admin_email.html lost_password.html
  mailform_message.html newemail_activation.html upload_notify.html

~ lang/deutsch/email/ lang/english/email/ lang/spanish/email/
  postcard_message.html register_activation.html register_activation_admin.html
  register_activation_none.html

+ templates/
  fourcms-keywords.css fourcms-keywords.js fourcms-upload-status.js

= templates/default/ templates/default_full/
  bbcode.html categories.html category_bit.html category_dropdown_form.html comment_bit.html
  comment_form.html details.html error.html exif_bit.html footer.html home.html iptc_bit.html
  lightbox.html member.html member_deletecomment.html member_deleteimage.html
  member_editcomment.html member_editimage.html member_editprofile.html member_lostpassword.html
  member_mailform.html member_profile.html member_uploadform.html postcard_create.html
  postcard_preview.html postcard_send.html random_cat_image.html random_image.html rate_form.html
  register.html register_form.html register_signup.html rss.xml rss_item.xml search.html
  search_form.html setperpage_dropdown_form.html style.css thumbnail_bit.html top.html
  user_loginform.html user_logininfo.html whos_online.html

~ templates/default/ templates/default_full/
  header.html

= templates/default/media/ templates/default_full/media/
  aif.html au.html avi.html gif.html jpg.html mid.html mov.html mp3.html mpg.html pdf.html png.html
  ppt.html ra.html rm.html swf.html wav.html zip.html

+ templates/default_960px/
  fourcms-gallery.css fourcms-gallery.js fourcms_account.html fourcms_contributor_delete.html
  fourcms_contributor_editcomment.html fourcms_contributor_editimage.html
  fourcms_gallery_detail_unavailable.html fourcms_gallery_file.html fourcms_postcard_card.html
  fourcms_postcard_compose.html fourcms_postcard_preview.html fourcms_ranking_card.html
  fourcms_upload_receipt.html

= templates/default_960px/
  bbcode.html member.html member_deletecomment.html member_deleteimage.html member_editcomment.html
  member_editimage.html postcard_create.html postcard_preview.html postcard_send.html register.html
  rss.xml rss_item.xml style.css user_logininfo.html

~ templates/default_960px/
  categories.html category_bit.html category_dropdown_form.html comment_bit.html comment_form.html
  details.html error.html exif_bit.html footer.html header.html home.html iptc_bit.html
  lightbox.html member_editprofile.html member_lostpassword.html member_mailform.html
  member_profile.html member_uploadform.html random_cat_image.html random_image.html rate_form.html
  register_form.html register_signup.html search.html search_form.html setperpage_dropdown_form.html
  thumbnail_bit.html top.html user_loginform.html whos_online.html

= templates/default_960px/media/
  gif.html jpg.html png.html

~ templates/default_960px/media/
  aif.html au.html avi.html mid.html mov.html mp3.html mpg.html pdf.html ppt.html ra.html rm.html
  swf.html wav.html zip.html
```
<!-- /surface-inventory -->
