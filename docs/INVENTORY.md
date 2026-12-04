# 4images 1.11 feature inventory

[Deutsch](INVENTORY.de.md)

[Page, action and component inventory](SURFACES.md)

The archive baseline contains 76 PHP files. The implementation and risk observations below come from static inspection. Runtime evidence is tracked in [project status](PROJECT-STATUS.md).

| Area and source | Observed behavior and state | Modernization and regression coverage |
| --- | --- | --- |
| Bootstrap and configuration · `global.php`, `config.new.php` | Shared configuration, database and routing bootstrap. Restricts error reporting in the application and retains old PHP compatibility paths. | Handle settings and route inputs at their boundaries. Capture all diagnostic levels and run every public and ACP entry point under PHP 8.4–8.6. |
| Setup and legacy updates · `install.php`, `update_*.php` | Language, database and administrator form with a configuration download fallback. SQL includes a live `DROP TABLE` for session variables. | Separate fresh install, migration, update and recovery. Reject an existing table prefix for fresh install. Check state and backups before applying changes. |
| Database · `includes/db_mysqli.php`, `db_utils.php`, `data/database/default/mysqli_default.sql` | 15 tables, of which 14 are MyISAM and one HEAP. The driver sets `utf8`, takes SQL strings and offers escaping. Modern MySQL 8 is excluded in vendor docs. | Test MariaDB locally. Bind values and validate identifiers. Inventory actual encodings and engines before migrating. Rehearse full restore. |
| Identity and access · `login.php`, `register.php`, `member.php`, `includes/auth.php`, `sessions.php`, `security_utils.php`, `csrf_utils.php` | Accounts, profiles, activation, sessions, legacy MD5 password forms, persistent login, group and category permissions, CSRF token support. Session schema has 32-character ID and 15-character IP fields. | Upgrade hashes after verified login and replace persistent tokens. Cover session rotation, permissions, IPv6 schema and CSRF on state changes. |
| Gallery and metadata · `index.php`, `categories.php`, `details.php`, `includes/functions.php` | Category tree, previews, image details, IPTC and EXIF metadata paths. | Preserve navigation and metadata behavior. Cover empty and nested categories, imported media and contextual escaping. |
| Media · `member.php`, `includes/upload.php`, `image_utils.php`, `captcha_utils.php` | Upload, editing, temporary media, type and extension checks, thumbnails through GD or external tools. The original GD resize path passes the quality argument to the two-argument GIF encoder. Its `imagedestroy()` calls are guarded for PHP below 8.0. | Validate files server-side, isolate writable storage from script handlers, limit decode dimensions and test CAPTCHA, thumbnails and invalid uploads. |
| Discovery · `search.php`, `includes/search_utils.php`, `paging.php`, `top.php`, `rss.php` | Word index, search, pagination, ranking and feeds. | Verify index rebuild, encoding, query behavior, stable paging and feed serialization. |
| Interaction · `details.php`, `includes/page_header.php`, `lightbox.php`, `download.php`, `postcards.php`, `captcha.php` | Comments, voting, lightbox, ZIP download, postcards, CAPTCHA. | Preserve enabled features and permissions. Test CSRF, safe downloads, session state, and mail through a project-only test transport. |
| Rendering and locales · `includes/template.php`, `templates/`, `lang/` | Three template families, English/German/Spanish text and icon variants. Template compilation evaluates generated PHP. The default configuration disables template PHP input. | Keep compatible template data contracts. Replace execution-based evaluation incrementally and preserve translated and escaped output. |
| ACP · `admin/index.php`, `admin/*.php` | Frames, category/image/comment administration, user/groups, settings, statistics, template edits, mail, backup/restore, image validation and repair tools. | Move to a shared Tabler shell and retire frames. Recheck every permission and write action. Test keyboard and responsive flows across all ACP pages. |
| ACP maintenance · `admin/plugins/` | Cache clearing, file check, keyword migration, search-index rebuilding. | Preserve supported commands and protect them with ACP authorization and explicit confirmation where necessary. Test repair using synthetic data. |

Upstream claims PHP 8.5 compatibility in its changelog. Source observations establish both compatibility improvements and remaining follow-up work. [Upstream changelog](https://github.com/4images/4images/blob/v1.11.0/docs/Changelog.txt)
