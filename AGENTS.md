# AGENTS.md — NicerApp-WebOS-6.0.z

## 1. Project Overview & Runtime Stack
**NicerApp-WebOS-6.0.z** is a multi-tenant web desktop environment, CMS, and social platform built on:
* **Backend:** PHP 8.3 (Apache2 / Nginx), backed primarily by **CouchDB 3.2.2** (`Sag` client library) with optional SQL augmentation via **ADOdb** (`adodb5`) and **Predis** (Redis).
* **Frontend:** HTML5, CSS3, jQuery, Three.js (`3d-force-graph`, `na3D.js`), TinyMCE (`na.tinymce.js`), and custom UI frameworks (`vividUserInterface`).
* **Automation / CLI / AI Tooling:** Bash scripts, Node.js (`puppeteer-extra` for headless screenshots), and Python 3.12/3.13 virtual environments (`ollama`, `pydantic`, `httpx` for automated wallpaper image-to-text descriptions).

---

## 2. Core Directory Architecture

### Root Entry Points & Core JS
* `index.php` / `boot.php` / `functions.php` — Primary application bootstrap, URL decoding, session initialization, and global PHP helpers.
* `site-6.0.0-beta-3.0.0.js` (and `site-6.y.z.js`) — Core client-side WebOS runtime (`na.*` namespace). *Note: Avoid editing `.bak.*` or `site-5.10.z.js` legacy files.*
* `na.themeEditor-2.y.z.js` / `na.colorGradients-1.2.0.source.js` / `na.miscellaneous.js` — Client-side theme customization, gradient generators, and utilities.
* `ajax_getConcatenatedFiles.php` / `ajax_getModule.php` (also mirrored under `/url-get/`) — Dynamic JS/CSS bundling and on-demand module loader.
* `db_init.php` / `db_init.css` — Database schema and CouchDB initialization routines. *(Do not use `db_init.uDB2-DRAFT-DONT-USE-YET.php` in production).*

### Business Logic (`/businessLogic`)
* `class.NicerAppWebOS.php` — Central WebOS server-side engine class.
* `class.NicerAppWebOS.diaries.php` — Business logic for filesystem-backed user/owner diaries (`./siteData/<domain>/diaries/...`).
* `class.NicerAppWebOS.errorHandler.php` & `class.NicerAppWebOS.log.php` — Centralized error trapping and structured logging into `./siteLogs/YYYY/MM/DD-Day/HH/`.
* `class.screenshots.php` & `nodeScreenshot.js` — Headless Puppeteer screenshot queue processor.
* **Database Layer (`/businessLogic/databases/`):**
  * Active API: `uDB-1.0.0` (`class.database_API.php`, `plugins/class.couchdb-3.2.2_1.0.1.php`, `plugins/CouchDB-specific/sag/`).
  * Next-Gen / Experimental: `uDB-2.0.0` (`naDB-2.0.0.class.php`, `uDB-2.5.0.class.byGrok.php`, `grok.com code/daemon.proxy-*.php`). Keep production CMS endpoints aligned with the active `uDB` interface unless explicitly migrating.
* **Core AJAX Endpoints (`/businessLogic/ajax/`):**
  * **Routing & Modules:** `ajax_get_content.php`, `ajax_loadJSmodule.php`
  * **Auth:** `ajax_login.php`, `ajax_register.php`
  * **Themes & Layout Positions:** `ajax_database_loadTheme.php`, `ajax_database_saveTheme.php`, `ajax_change_themeName.php`, `ajax_getThemesList.php`, `ajax_get_themeSettings.php`, `ajax_get_pageSpecificSettings.php`, `ajax_get_settings_positions.php`, `ajax_set_settings_positions.php`, `ajax_delete_vividDialog_settings.php`
  * **History & Diagnostics:** `ajax_getHistory.php`, `ajax_restoreHistory.php`, `ajax_addJSlogEntry.php`, `ajax_database_get_logged_errors.php`, `ajax_database_get_session_errors.php`, `ajax_testDBconnection.php`
* **UI Engine (`/businessLogic/vividUserInterface/`):**
  * Active 2D/3D UI components reside in `v6.y.z/` (`vividMenu-6.y.z.js`, `dialog.js`, `desktop.js`, `background.js`, `button-5.y.z.js`, `3D/na3D.js`) and experimental `v7.y.z/` / `v8.y.z/`.

---

## 3. CMS Business Logic & Data Model (`/apps/NicerAppWebOS/content-management-systems/NicerAppWebOS/`)

### Active CMS Modules
1. **`cmsManager/` (Primary CMS Tree & Document Editor):**
   * **Frontend:** `na.cms.source.js`, `na.cms.vividEditor.source.js` (TinyMCE integration).
   * **Views/Dialogs:** `app.dialog.siteContent.php`, `app.dialog.siteToolbarLeft.php`, `app.extraElements.php`, `app.title.site.php`.
   * **Tree Node AJAX Endpoints:**
     * `ajax_getTreeNodes.php` — Fetches hierarchical CMS navigation trees.
     * `ajax_addNode.php` / `ajax_deleteNode.php` / `ajax_moveNode.php` — Tree CRUD and drag-and-drop reparenting.
     * `ajax_changeNode_rename_node.php` / `ajax_changeNode_documentTitle.php` / `ajax_changeNode_mediaFolderTitle.php` — Node label & folder metadata updates.
     * `ajax_changeNodeStatus_openOrClosed.php` / `ajax_changeNodeStatus_selectedNode.php` — Tree UI state persistence.
   * **Document & SEO AJAX Endpoints:**
     * `ajax_loadDocument.php` / `ajax_editDocument.php` — Reads and mutates HTML/JSON CMS document bodies.
     * `ajax_changeNode_documentHeaders.php` — Updates document metadata/headers.
     * `ajax_getPageTitle.php`, `ajax_getSEOvalue.php`, `ajax_getURL1value.php` — Generates and resolves SEO-friendly slugs and route mappings.
2. **`cmsText/` & `diskText/`:**
   * Renders CouchDB-backed (`cmsText`) and filesystem-backed (`diskText`) rich-text content inside `app.dialog.siteContent.php`.
3. **`cmsViewMedia/` & `cmsViewMediaAlbum/`:**
   * Renders media galleries and albums tied to CMS tree nodes (`./siteData/<domain>/Users/...` and `./siteData/<domain>/Groups/...`).
4. **`usersGroupManager-0.1.0/`:**
   * Manages user accounts and group memberships (`role___guests`, `role___website`, user-specific trees/documents).
5. **Social Comments (`apps/NicerAppWebOS/userInterfaces/siteComments-3.0.0/`):**
   * Supplants deprecated `cmsComments`. Uses `class.naComments-3.0.0.php`, `na.comments.source.js`, and endpoints (`ajax_addComment.php`, `ajax_editComment.php`, `ajax_removeComment.php`, `ajax_toggleHiddenComment.php`, `aja_authorityHide.php`, `ajax_getCommentsSince.php`, `ajax_getNewComments.php`, `ajax_getHistory.php`, `ajax_exportHistory.php`).

### Deprecated / Backup CMS Folders (DO NOT MODIFY)
* `blogEditor.DEPRACATED.bak/`
* `usersGroupsManager.DEPRACATED.bak/`
* `cmsComments.bak.SUPPLANTED-BY.apps.NicerAppWebOS.userInterfaces.siteComments-3.0.0/`

### CouchDB Document & Database Naming Conventions
Based on database dump prefixes (`scripts.maintenance/dumps/`), CouchDB databases follow strict domain + namespace + user/role partitioning:
* `<domain>___cms_tree` / `<domain>___cms_tree___user___<username>` / `<domain>___cms_tree___role___<role>`
* `<domain>___cms_documents___user___<username>` / `<domain>___cms_documents___role___<role>`
* `<domain>___cms_comments`
* `<domain>___themes` & `<domain>___data_themes`
* `<domain>___views` & `<domain>___viewsids`
* `<domain>___errorhandling`, `<domain>___ip_info`, `<domain>___groups`, `<domain>___screenshots`, `<domain>___data_by_users`

---

## 4. Multi-Tenancy, Routing & File Storage

* **Multi-Tenant Domain Resolution:**
  * Domain-to-manufacturer mappings are defined in `./apps/manufacturerNameForDomainName_<DOMAIN>_val.txt` (e.g., `nicer.app`, `said.by`, `owl.nicer.app`, `localhost`).
  * Domain-specific media, wallpapers, user folders, group folders, and diaries live in `./siteData/<domain>/`.
* **URL Routing & Base64 JSON State:**
  * Avoid standard query strings (`?a=b`). State is serialized to JSON and encoded via URL-safe Base64 (`base64_encode_url()` / `base64_decode_url()` in PHP; `na.m.encode_base64_url()` / `na.m.decode_base64_url()` in JS) under `/view/<encoded_json>`.
  * SEO-friendly URLs are compiled into `.htaccess` via `scripts.maintenance/htaccess.build.php` and `scripts.maintenance/htaccess.build-views.php`.
* **Dialog Target Convention:**
  * Every 2D/3D app (`apps/NicerAppWebOS/applications/2D/<app>` or `3D/<app>`) exposes standardized entry files that map to `vividDialog` containers:
    * `app.dialog.siteContent.php`
    * `app.dialog.siteToolbarLeft.php`
    * `app.dialog.siteToolbarRight.php`
    * `app.title.site.php`

---

## 5. Rules & Guardrails for AI Agents

1. **Database Security:** Never connect directly to CouchDB (`:5984`) or SQL from frontend JavaScript. All reads/writes must pass through `/businessLogic/ajax/*.php` or app-scoped `ajax_*.php` endpoints using the `uDB` abstraction (`class.database_API.php`).
2. **Respect Active vs. Deprecated Paths:**
   * Always target `site-6.0.0-beta-3.0.0.js` (or active `site-6.y.z.js`), `vividUserInterface/v6.y.z/`, `cmsManager/`, and `siteComments-3.0.0/`.
   * Never edit files suffixed with `.bak`, `.old`, `.DEPRACATED`, `OBSOLETED`, or `BUGGY`.
3. **Preserve Source vs. Minified/Concatenated Conventions:**
   * Edit `.source.js` files (e.g., `na.cms.source.js`) when modifying application logic; `ajax_getConcatenatedFiles.php` handles bundling/serving.
4. **Permissions & Cache Invalidation:**
   * After adding new PHP endpoints, views, or cron scripts, ensure permissions align with `scripts.maintenance/setPermissions.sh` (and domain-specific `setPermissions-domain-*.sh`).
   * If modifying routes or SEO slugs in CMS views, regenerate rewrite rules via `scripts.maintenance/htaccess.build.php`.
5. **Sensitive Files & Credentials:**
   * Never commit or expose `businessLogic/ajax/ipinfo.io.key.txt`, `scripts.maintenance/LAN_passwords_EXAMPLE.sh` derivatives, `*.gpg` keys, or database dumps in `scripts.maintenance/dumps/`.
