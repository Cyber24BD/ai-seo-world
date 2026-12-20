# SEO World AI — Upgrade Roadmap (Phases 2–4)

**Branch/base:** `main` at `b89050f` (v1.4.0)
**Working rules:** keep changes lean, PHP 7.4-compatible, follow existing `SeoWorld\` conventions, cap every growing log table and prune the oldest rows, cache aggregate reads, run `cd tools && npm run lint` + `node --check` + POT regeneration after each phase.

---

## Phase 2 — AI engine refactor, spend & usage

### Goals
- One shared failover pipeline for text/JSON generation instead of two duplicated copies.
- Structured provider errors (timeout / retryable / HTTP status) instead of string matching.
- Bounded retry with backoff for transient provider errors (429/5xx/transport).
- Short-lived response cache to avoid duplicate paid calls.
- Per-model price table (USD) instead of flat per-token rates; provider-reported cost wins when present.
- Usage summary grouped by provider/model/action + recent-call visibility in admin.
- Bounded AI log storage: retention days + max rows, pruned daily and opportunistically.

### Tasks
- [x] Add `AiProviderException` (error code, HTTP status, retryable, timeout flag).
- [x] Add `Pricing` helper with per-provider/model rates and prefix fallback; wire all 5 providers to it.
- [x] Harden providers: consistent custom `base_url` handling (including already-suffixed URLs), Anthropic/Gemini honour `base_url` in text/connection/models, consistent JSON instructions/parsing, structured errors.
- [x] Refactor `AiManager::generate_text()` / `generate_json()` into one `run($mode, ...)` pipeline: policy block → cache → primary (retry) → backup failover → logging.
- [x] Add transient retry/backoff (`seo_world_ai_max_retries`, default 1; skip timeout retries).
- [x] Add response cache controlled by `ai_cache_ttl` option (default 300s, 0 disables) with `no_cache` opt-out.
- [x] Upgrade `TokenTracker`: log insert, `prune()`, cached `get_summary()` with totals + provider/model/action breakdown, `get_recent()`.
- [x] Wire daily maintenance cron to `TokenTracker::prune()`; add opportunistic prune on log.
- [x] Options: `ai_log_retention_days` (90), `ai_log_max_rows` (5000), `ai_cache_ttl` (300).
- [x] Activator: add `created_at` index to AI logs table.
- [x] SpendGuard: preserve original hourly window TTL; keep policy blocks out of failover.
- [x] Improve `LinkAnalyzer` candidate selection with relevance ranking (title/content/focus keyword overlap) on a bounded candidate pool.
- [x] Admin usage visibility: summary + provider/model/action breakdown on dashboard/settings; new settings controls for cache/retention/cap.
- [x] ~~New REST route for AI usage~~ — dashboard is server-rendered; `TokenTracker::get_summary()` supplies the breakdown, so no extra route needed.
- [x] Lint + POT + docs/version notes.

### Acceptance criteria
- Duplicate failover code removed; timeout errors skip retry/failover; retryable errors retry once before failover.
- Identical repeated request within TTL returns cached result without logging a new call or consuming quota.
- `wp_seo_world_ai_logs` never grows past `ai_log_max_rows` rows after pruning and drops rows older than `ai_log_retention_days`; summary reads are cached.
- Settings/dashboard show usage by provider, model and action.
- Existing custom providers implementing `ProviderInterface` still work (plain `\Exception` still supported).

### DB retention caps (Phase 2)
| Table | Policy |
|---|---|
| `wp_seo_world_ai_logs` | Retain `ai_log_retention_days` (default 90); hard cap `ai_log_max_rows` (default 5000), oldest deleted by id. Pruned daily + occasionally on insert. |

---

## Phase 3 — Bulk editor, breadcrumbs & alt text

### Goals
- Bulk metadata editor for posts/pages: inline SEO title/description/focus keyword columns, bulk AI generate/apply actions, bounded batches.
- Visible breadcrumbs reusing the same trail as BreadcrumbList schema (shortcode + block + settings).
- AI image alt-text generator (single attachment + editor/classic support) plus missing-alt audit.

### Tasks
- [x] Bulk editor screen + list-table columns (title, description, focus keyword, score/status).
- [x] Bulk save route + bulk AI generate titles/descriptions route, max 50 IDs per batch, per-post permission checks.
- [x] Admin JS for bulk screen with progress/status messaging.
- [x] Breadcrumbs: expose shared trail builder from `SchemaGenerator`, render shortcode `[seo_world_breadcrumbs]`, block and settings (enable, separator, home label, show on front).
- [x] Breadcrumb markup + minimal styling (theme-agnostic, accessible nav/aria).
- [x] Alt-text generator: REST route using existing AI JSON/text pipeline, writes `_wp_attachment_image_alt`, per-attachment permission check.
- [x] Alt-text UI in media modal / attachment edit + bulk audit list of missing alt text.
- [x] Option keys for breadcrumbs and alt-text limits; POT + docs.

### Acceptance criteria
- Bulk edit saves sanitized meta only for posts the user can edit; AI bulk returns partial failures without aborting whole batch.
- Breadcrumb HTML and BreadcrumbList JSON-LD use the same trail on singular/archive views; shortcode works in classic/block content.
- Alt text generated from attachment title/context is saved only by users with `edit_post`; missing-alt audit is capped (e.g. 100 rows) and queries attachments efficiently.

---

## Phase 4 — API key encryption & WP-CLI

### Goals
- API keys stored encrypted at rest in `wp_options`; transparent decryption; one-time migration of existing plaintext keys.
- WP-CLI commands for maintenance/automation.

### Tasks
- [x] `Crypto::encrypt()` / `decrypt()` using sodium (preferred) or OpenSSL AES-256-GCM with key derived from WP salts via HKDF; versioned `swenc:v1:` prefix; graceful no-op when no crypto backend.
- [x] `Options`: transparent encrypt on set / decrypt on get for secret keys (`*_api_key`, `google_indexing_json`, webmaster keys? focus on AI/API keys), migration of existing plaintext values, never expose plaintext in settings echo.
- [x] Update settings UI to show masked state / “leave blank to keep” for keys; `AdminMenu::save_settings()` preserves encrypted keys; test-connection/fetch-models use decrypted values server-side.
- [x] `WP_CLI` command class: `wp seo-world status | analyze <id> | audit-alt | sitemap | redirects prune | 404 prune | keywords refresh | ai-usage | prune | migrate yoast|rankmath` — registered only when `WP_CLI` is defined; lean outputs.
- [x] Docs/readme/POT/PROGRESS/TODO updates; version bump.

### Acceptance criteria
- Existing plaintext keys are encrypted on upgrade/first read without losing access; `Options::get('primary_api_key')` returns usable value while DB row contains ciphertext.
- Settingsform never prints the stored key; saving with blank key keeps existing value.
- `wp seo-world` commands are listed and usable without loading admin; no CLI class loaded outside WP-CLI.
- `cd tools && npm run lint`, `node --check` on edited JS, and POT regeneration pass clean.

---

## Verification log
- [x] Phase 2: lint (72 files, 0 errors) / POT (734 strings) / manual review
- [x] Phase 3: lint (77 files, 0 errors) / POT (804 strings) / `node --check` (4 JS files) / manual review
- [x] Phase 4: lint (78 files, 0 errors) / POT (839 strings) / `node --check` (4 JS files) / manual review
- [x] Runtime verification (Playground WP 7.2 / PHP 8.3.37): smoke + suites A17–D17 PASS, 0 warnings (D17: 260 checks incl. secrets, AI pipeline, bulk, breadcrumbs, alt text, WP-CLI); fixed REST backup-slot credential resolution
