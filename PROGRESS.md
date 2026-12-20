# SEO World AI — Release Hardening Progress

**Version:** 1.4.0 → **1.7.0** (Phases 2–4: AI engine, bulk/breadcrumbs/alt-text, encryption & WP-CLI)
**Status:** 🟢 Release-ready — hardened and runtime-verified on WordPress 7.2 (PHP 7.4.33 and 8.3.37)
**Last updated:** 2026-12-20

---

## Verdict

The plugin was **feature-complete** (10 modules, 31 REST routes, 9 admin screens, 5 AI providers, ~11k lines PHP) but **not release-ready**. All defects found in the audit are fixed, and the plugin has now been exercised at runtime against a real WordPress core (PHP-in-WASM via WordPress Playground CLI): activation, schema, cron, REST permissions, redirects, sitemaps, admin rendering, deactivation and uninstall all pass with zero PHP warnings. Runtime testing also uncovered and fixed a sitemap rewrite-flush defect (R1 below).

---

## 1.7.0 — Phases 2–4

| Phase | Summary | Key files | Status |
|---|---|---|---|
| 2 | AI engine refactor: `AiProviderException`, shared `ProviderHelpers`, per-model `Pricing`, unified `AiManager` retry/failover/cache pipeline, grouped `TokenTracker` summary + retention/row pruning, bounded `LinkAnalyzer` pool | `AI/*`, `AI/Providers/*`, `Core/Options.php`, `Core/Activator.php`, `Modules/InternalLinking/LinkAnalyzer.php` | ✅ Done |
| 3 | Bulk SEO editor (50-post cap, per-post `edit_post`), shared breadcrumb trail + shortcode/block/CSS, AI image alt text + capped missing-alt audit | `Admin/BulkEditor.php`, `Modules/Schema/Breadcrumbs.php`, `Modules/Media/AltTextManager.php`, `Api/RestController.php`, templates + JS/CSS | ✅ Done |
| 4 | API keys encrypted at rest (`swenc:v1:`, sodium or OpenSSL AES-256-GCM, HKDF from WP salts), masked settings with blank-keeps-value, server-side credential resolution, WP-CLI command suite | `Core/Crypto.php`, `Core/Options.php`, `Admin/AdminMenu.php`, `Api/RestController.php`, `Cli/CliCommand.php` (new), templates + `admin-dashboard.js` | ✅ Done |

### Verification (1.7.0)

| Check | Command | Result |
|---|---|---|
| PHP syntax, all files | `cd tools && npm run lint` | ✓ 78 files, 0 errors |
| JS syntax | `node --check` on `admin-dashboard.js` + 3 new scripts | ✓ no errors |
| Translation template | `cd tools && npm run pot` | ✓ 839 strings from 78 files |
| Phase 2–4 review | Manual diff review + API signature check | ✓ CLI commands match current APIs; secret placeholders valid UTF-8; prune queries match table schemas |

Runtime verification on a live WordPress install was not re-run for 1.7.0; CLI registration is guarded by `defined('WP_CLI') && WP_CLI`.

---

## 1.4.0 — Hardening pass

| # | Item | Files | Acceptance criteria | Status |
|---|---|---|---|---|
| H1 | **Uninstall cleanup was dead code.** `uninstall.php` read `seo_world_delete_data_on_uninstall`, which nothing ever wrote, so uninstalling dropped nothing | `uninstall.php`, `Core/Options.php`, `Admin/AdminMenu.php`, `templates/settings.php` | Flag lives in the options array as `delete_data_on_uninstall`; checkbox in Settings -> AI Spend Guard & Data; written explicitly in `save_settings()` because unchecked boxes are not submitted | ✅ Done |
| H2 | **No spend cap on AI routes.** `edit_posts` (Contributor+) could fire six provider calls with no throttle; `TokenTracker` logged after the fact | `AI/SpendGuard.php` (new), `AI/SpendLimitException.php` (new), `AI/AiManager.php`, `Core/Options.php`, `templates/settings.php` | Per-user hourly request limit (default 20, transient) and site-wide daily cost ceiling (default $5.00, summed from `seo_world_ai_logs`); both 0-disableable; checked before any provider call; a block throws outside the try block so it never triggers failover | ✅ Done |
| H3 | **15s AI timeout + failover on timeout.** A slow primary burned 15s, failed over, burned another 15s, and the editor request died at the gateway | `AI/Providers/*.php` (5), `AI/AiManager.php` | Default timeout 40s via `seo_world_http_timeout`; `is_timeout_exception()` short-circuits failover in both `generate_text` and `generate_json` | ✅ Done |
| H4 | **Sitemaps truncated at 1,000 URLs.** One `get_posts` call, no pagination | `Modules/Sitemap/SitemapGenerator.php`, `SitemapModule.php` | `render_post_type($type, $page)` paginates; index emits `-2`, `-3` entries per page; rewrite rule `^([a-zA-Z0-9_-]+)-sitemap-(\d+)\.xml$`; unknown post type returns a real 404 instead of an empty 200 | ✅ Done |
| H5 | **`Options::get()` re-read and re-merged on every call** (86 call sites, including inside the sitemap per-post loop) | `Core/Options.php`, `SitemapGenerator.php` | Merged array cached in a static; `set()` flushes it; `flush_cache()` exposed; `sitemap_include_images` hoisted out of the loop | ✅ Done |
| H6 | **Provider error text returned to the editor** (quota details, endpoint URLs, key fragments) | `Api/RestController.php` | `ai_error_message()` logs the detail and returns a generic string; `SpendLimitException` messages pass through because we wrote them; all 8 catch sites use `ai_error_response()` | ✅ Done |
| H7 | **Regex redirects scanned unbounded** on every unmatched request | `Modules/Redirection/RedirectEngine.php` | `LIMIT %d` at 200, overridable via `seo_world_regex_redirect_limit` | ✅ Done |
| H8 | **Interpolated `SHOW TABLES LIKE '$table'`** in 6 places | `AI/TokenTracker.php`, `RedirectEngine.php`, both importers, `templates/redirects.php` | All use `$wpdb->prepare('SHOW TABLES LIKE %s', $table)`; zero interpolated occurrences remain | ✅ Done |
| H9 | **`wp_kses_post()` used as an input filter** on AI route payloads | `Api/RestController.php` | Replaced with `sanitize_textarea_field()` at all 7 call sites; the model now receives the post as written | ✅ Done |
| H10 | **README directory tree** | `README.md`, `assets/img/workflow.svg` (new) | Tree removed; replaced with a five-stage request-flow diagram (SVG, renders on GitHub with no external service) plus a written walkthrough | ✅ Done |

### Verification performed (1.4.0)

| Check | Command | Result |
|---|---|---|
| PHP syntax, all files | `cd tools && npm run lint` | ✓ 69 files, 0 errors |
| SVG well-formedness | `[xml]` parse of `assets/img/workflow.svg` | ✓ parses; 1 svg, 19 rects, 21 paths, 60 text nodes, all closed |
| Diagram renders correctly | headless Chrome screenshot at 1100×760 | ✓ arrows route cleanly, no overlapping boxes or clipped labels |
| UTF-8 integrity after edits | byte check on `README.md`, `readme.txt`, provider files | ✓ no BOM, emoji and em dashes intact (a PowerShell `Set-Content` round-trip had introduced a BOM and double-encoded the emoji; both reverted and redone) |
| Interpolated `SHOW TABLES` remaining | recursive `Select-String` | ✓ 0 |
| `wp_kses_post` remaining in REST layer | `Select-String` | ✓ 0 |
| Raw `getMessage()` in REST responses | `Select-String` | ✓ 0 (only inside `ai_error_message()` and `error_log`) |

### Runtime verification (2026-12-20)

Environment: WordPress Playground CLI (`@wp-playground/cli`, PHP-in-WASM, SQLite) with the plugin mounted into `wp-content/plugins/seo-world`. All suites were run on **WordPress 7.2 with PHP 8.3.37 and PHP 7.4.33** (the declared minimum). Every assertion passed with 0 PHP warnings/notices.

| Suite | Coverage | Result |
|---|---|---|
| A — activation & wiring | activation, 5 tables + expected columns, 82 default option keys, 10 modules, 32-char IndexNow key, daily cron + hooks, all 4 sitemap rewrite rules present after activation, 31 REST routes, 9 admin render callbacks callable, 5 AI providers, 40s timeout filter | ✓ PASS on PHP 8.3.37 + 7.4.33 |
| B — core runtime paths | `Options` static cache + invalidation, `Activator::maybe_upgrade()` on stale/current/forced versions, Monitor404 noise filter/anonymisation/prune, TokenTracker, SpendGuard limits + per-user isolation, AiManager block-before-HTTP, timeout skips failover, non-timeout failover + logging, REST error envelope | ✓ PASS on PHP 8.3.37 + 7.4.33 |
| C — REST/auth/admin | anonymous/subscriber/contributor/editor/admin permission matrix, FAQ per-post ownership check, provider error sanitisation + SpendLimit pass-through, redirects CRUD/CSV import (BOM, skip/update, validation, 5,000-row cap)/bulk/export, 404-log clear, keyword tracker CRUD/deltas/prune, settings save (nonce, capability, unslashed data, unchecked checkboxes, provider key sync), all 9 admin templates render warning-free, admin menus registered | ✓ PASS on PHP 8.3.37 + 7.4.33 |
| D — exit paths & lifecycle | sitemap index pagination (lowered page size), post/page/taxonomy sitemaps, noindex exclusion, XSL stylesheet, unknown type 404, IndexNow key file, 410 Gone, redirect matching/hits/disabled/regex cap + filter/REST skip, 404 logging + auto-redirect, robots.txt filter, deactivation (cron + plugin rules removed, core rules kept), uninstall opt-out/opt-in (tables/options/post-meta) | ✓ PASS (69/69) on PHP 8.3.37 + 7.4.33 |
| HTTP smoke | live Playground server with pretty permalinks: `/sitemap_index.xml` (200 XML), `/post-sitemap.xml`, `/post-sitemap-2.xml` (200 XML), `/seo-world-sitemap.xsl` (`text/xsl`), missing URL (real 404 with plugin head tags) | ✓ PASS |

Defects found during runtime verification and fixed:

| # | Defect | Fix |
|---|---|---|
| R1 | **Sitemap rewrite rules were never stored after activation.** `Activator::activate()` called `flush_rewrite_rules()` before `init` registered the module rules, so `/sitemap_index.xml` 404'd until permalinks were re-saved. Toggling the module and deactivating also left stale/missing rules | Deferred flush flag (`Activator::FLUSH_OPTION`) consumed at `init` priority 99 (`Activator::maybe_flush_rewrites()`); queued on activation, upgrade and sitemap module toggle; `Deactivator` strips plugin rules before flushing; uninstall deletes the flag |
| R2 | **`Options` static cache could go stale** when the option was updated directly via `update_option()` | `Plugin::bootstrap()` hooks `update_option_` / `add_option_` for `seo_world_options` to `Options::flush_cache` |
| R3 | **`Htaccess` called `get_home_path()`** unconditionally, which is only loaded during wp-admin requests | `Htaccess::home_path()` lazily requires `wp-admin/includes/file.php` |
| R4 | **Uninstall post-meta cleanup used unescaped LIKE** (`_seo_world_%`), treating `_` as wildcards | Uses `$wpdb->esc_like()` + `$wpdb->prepare()` |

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

- ~~Runtime test suite on a real WP install~~ ✅ runtime-verified on WP 7.2 (PHP 7.4 + 8.3) via Playground CLI — see above
- ~~Keyword research / SERP rank tracker~~ ✅ shipped in 1.3.0
- ~~Bulk editor + redirect CSV import/export~~ ✅ shipped in 1.3.0 (CSV round-trip + bulk enable/disable/delete)
- ~~Breadcrumb settings UI~~ ✅ shipped in 1.7.0
- ~~WP-CLI commands~~ ✅ shipped in 1.7.0
- ~~Image alt-text AI~~ ✅ shipped in 1.7.0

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

**Runtime verification:** the items previously listed here (activation, `dbDelta()`, cron, REST permissions, admin rendering, SpendGuard) are now exercised by suites A–D above on PHP 7.4.33 and 8.3.37 / WordPress 7.2.

## Environment notes

- **No system PHP binary** (`php: command not found`, no XAMPP/WAMP/Local). Runtime verification uses WordPress Playground CLI (`npx --yes @wp-playground/cli@latest run-blueprint` / `server`) with `--mount-dir` mounts, giving a real WordPress 7.2 + PHP 7.4/8.3 runtime without installing PHP.
- `languages/*.po` translations still need human/AI translation work — the template only makes it possible.

## Log

| Date | Change | Verified by |
|---|---|---|
| 2025-11-24 | Audit of 79 files; 7 defects identified, plan written | source reading only |
| 2025-11-24 | P0-1…P0-4, P1-5…P1-7 implemented | static parse check (65 files), tag balance, pot generation |
| 2026-12-09 | U1 keyword research / SERP rank tracker implemented | static parse check, source review (runtime blocked) |
| 2026-12-09 | U2 redirect CSV import/export + bulk actions implemented | static parse check, source review (runtime blocked) |
| 2026-12-20 | 1.4.0 hardening: H1–H10 (spend guard, uninstall opt-in, timeout, sitemap pagination, options cache, error sanitizing, regex cap, prepared queries, input sanitizing, README flow chart) | static parse check (69 files), SVG XML parse, headless render, byte-level encoding check |
| 2026-12-20 | Runtime verification via WordPress Playground CLI (suites A–D + HTTP smoke); fixed R1 sitemap rewrite flush (activation/upgrade/toggle/deactivation), R2 option-cache invalidation, R3 `get_home_path()` guard, R4 uninstall LIKE escaping; bumped `Tested up to` to 7.2 | WordPress 7.2 on PHP 8.3.37 and 7.4.33: 4 suites + HTTP smoke all PASS, 0 warnings; lint 69 files / 0 errors; pot 714 strings |
| 2026-12-20 | 1.7.0 Phases 2–4: AI engine refactor + usage/pricing/pruning, bulk editor + breadcrumbs + alt text, encrypted API keys + WP-CLI; version bump to 1.7.0 | lint 78 files / 0 errors; `node --check` 4 JS files; pot 839 strings; manual review |
| 2026-12-21 | 1.7.0 runtime verification via WordPress Playground CLI (smoke + suites A17–D17): fixed REST backup-slot credential resolver to mirror `AiManager::get_backup_config()` (`backup_same_key` no longer inherits primary Base URL/key when reuse is disabled) | WP 7.2 / PHP 8.3.37: smoke + A17/B17/C17/D17 all PASS, 0 warnings; lint 78 files / 0 errors |
