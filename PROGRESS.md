# SEO World AI — Release Hardening Progress

**Version:** 1.2.2 → **1.3.0**
**Status:** 🟢 Code work complete — awaiting runtime verification on a real WordPress install
**Last updated:** 2026-12-09

---

## Verdict

The plugin was **feature-complete** (10 modules, 31 REST routes, 9 admin screens, 5 AI providers, ~11k lines PHP) but **not release-ready**. All defects found in the audit are now fixed and statically verified. The only thing left is activating it on a real WordPress install, which this machine cannot do (no PHP).

---

## Work plan

### P0 — Blockers

| # | Item | Files | Acceptance criteria | Status |
|---|---|---|---|---|
| P0-1 | **Upgrade routine missing.** `Activator` only ran on activation; `seo_world_db_version` was written but never compared, so existing installs never received new tables | `includes/Core/Activator.php`, `includes/Plugin.php` | `Activator::maybe_upgrade()` runs on `plugins_loaded`; compares stored vs `SEO_WORLD_VERSION`; early-returns on match (one autoloaded option read per request); runs `create_tables()` + defaults + cron + IndexNow key when stale | ✅ Done |
| P0-2 | **Capability bypass on FAQ generation.** `handle_generate_faqs` wrote `_seo_world_faqs` meta with only `edit_posts`, so a Contributor could write schema into another author's post | `includes/Api/RestController.php` | Returns `WP_Error('rest_forbidden')` with `rest_authorization_required_code()` when `! current_user_can('edit_post', $post_id)`; no meta written | ✅ Done |
| P0-3 | **404 log unbounded, no bot filter, raw IP stored.** `seo_world_daily_maintenance` was cleared on deactivate but never scheduled; `log_404_limit` was defined and never read | `includes/Modules/Redirection/Monitor404.php`, `Activator.php`, `Options.php`, `templates/redirects.php` | (a) `is_noise()` skips static assets, exploit-probe paths and 44 crawler/scanner UA fragments, plus empty UAs; (b) daily cron scheduled in `Activator::schedule_events()`, `prune_logs()` deletes expired rows then trims to `log_404_limit`; (c) `log_404_anonymize_ip` (default 1) masks the last IPv4 octet / IPv6 group; (d) all four controls exposed in a "404 Logging Rules" card on the Redirects screen | ✅ Done |
| P0-4 | **`save_settings()` never `wp_unslash()`ed `$_POST`.** Saved values got literal `\'`, mangling robots.txt, social URLs, org names | `includes/Admin/AdminMenu.php` | `seo_world[...]`, `google_indexing_json`, `custom_robots_txt` and `$_GET['page']` all unslashed before sanitizing | ✅ Done |

### P1 — Before public release

| # | Item | Files | Acceptance criteria | Status |
|---|---|---|---|---|
| P1-5 | **Version + doc drift.** Header `1.2.1` vs `readme.txt` Stable tag `1.1.0`; changelog stopped at 1.1.0; `README.md` tree missed Analytics, Migration, OpenRouter, AdminBar, Icons, 3 templates | `seo-world.php`, `readme.txt`, `README.md` | All three agree on **1.2.2**; changelog documents every 1.2.2 fix; README tree matches the 65 shipped PHP files | ✅ Done |
| P1-6 | **No `languages/` or `.pot`** despite `Text Domain` + `Domain Path` | `languages/seo-world.pot`, `tools/make-pot.js` | Generated `.pot` with 629 strings, correct header/domain, `msgid_plural` support | ✅ Done |
| P1-7 | **Zero static verification** | `tools/php-lint.js`, `tools/make-pot.js`, `tools/package.json` | All 65 PHP files parse with 0 syntax errors; harness proven to catch a broken file (exit 1) | ✅ Done |

### P2 — Backlog

- Runtime test suite on a real WP install — **blocked**, see below
- ~~Keyword research / SERP rank tracker~~ ✅ shipped in 1.3.0
- ~~Bulk editor + redirect CSV import/export~~ ✅ shipped in 1.3.0 (CSV round-trip + bulk enable/disable/delete)
- Breadcrumb settings UI
- WP-CLI commands
- Image alt-text AI

### 1.3.0 — Update 1 & 2

| # | Item | Files | Acceptance criteria | Status |
|---|---|---|---|---|
| U1 | **Keyword research / SERP rank tracker** | `includes/Modules/Analytics/KeywordTracker.php` (new), `SearchConsoleClient.php`, `BingConnector.php`, `Activator.php`, `Options.php`, `Prompts.php`, `AiManager.php`, `RestController.php`, `templates/analytics.php`, `assets/js/admin-dashboard.js`, `Icons.php` | Analytics screen has a Keyword Tracker tab; keywords are stored in `wp_seo_world_keywords`; daily WP-Cron snapshots Google + Bing positions into `wp_seo_world_keyword_history`; 7-day deltas shown; AI research expands a seed keyword and can track results; demo/fake GSC data is never persisted | ✅ Done |
| U2 | **Redirect CSV import/export + bulk actions** | `RestController.php`, `templates/redirects.php`, `assets/js/admin-dashboard.js`, `Icons.php`, `YoastImporter.php`, `RankMathImporter.php` | Export downloads all redirect rows; import accepts source_url/target_url plus optional code/regex/status with skip/update modes, validation errors and a 5,000-row cap; row checkboxes support bulk enable, disable and delete; disabled rules stop redirecting | ✅ Done |
| U2b | **JWT base64url fix** | `Core/Crypto.php` (new), `SearchConsoleClient.php`, `GoogleIndexingClient.php` | Service-account JWTs use RFC 4648 base64url, so OAuth succeeds for keys whose signatures contain `+`, `/` or `=` | ✅ Done |

---

## Verification performed

| Check | Command | Result |
|---|---|---|
| PHP syntax, all files | `cd tools && npm run lint` | ✓ 67 files, 0 errors |
| Linter really catches errors | temp file with `function broken( {` | ✓ reported line 2, exit 1 |
| Template HTML balance | div/form tag count on both edited templates | ✓ analytics 78/78 divs, 3/3 forms; redirects 57/57 divs, 2/2 forms |
| REST registration consistency | script comparing route handlers to methods | ✓ 31 routes, 31 unique handlers, 0 missing |
| JS syntax | `node --check assets/js/admin-dashboard.js` | ✓ no errors |
| Translation template | `cd tools && npm run pot` | ✓ 702 strings from 67 files, 0 garbage entries |
| Icon keys used in new UI exist | `includes/Admin/Icons.php` | ✓ `upload`, `trending-up`, `shield-check`, `check` present |

**Not verified — no PHP binary on this machine:** activation, `dbDelta()` output, cron execution, WP-Cron prune run, REST permission behaviour, admin page rendering. Everything was verified by parsing and source review only.

## Blockers / environment

- **No PHP runtime** (`php: command not found`, no XAMPP/WAMP/Local). To close verification: install PHP 8.x (e.g. `winget install PHP.PHP`) **or** drop the folder into a local WP install and activate. Both are system-level decisions for the user.
- `languages/*.po` translations still need human/AI translation work — the template only makes it possible.

## Log

| Date | Change | Verified by |
|---|---|---|
| 2025-11-24 | Audit of 79 files; 7 defects identified, plan written | source reading only |
| 2025-11-24 | P0-1…P0-4, P1-5…P1-7 implemented | static parse check (65 files), tag balance, pot generation |
| 2026-12-09 | U1 keyword research / SERP rank tracker implemented | static parse check, source review (runtime blocked) |
| 2026-12-09 | U2 redirect CSV import/export + bulk actions implemented | static parse check, source review (runtime blocked) |
