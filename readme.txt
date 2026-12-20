=== SEO World AI — Next-Gen AI-Native WordPress SEO Suite ===
Contributors: seoworld
Donate link: https://seoworld.ai
Tags: seo, ai seo, rank math, yoast, schema, xml sitemap, redirections, chatgpt, gemini, claude, deepseek
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Enterprise-grade, AI-native WordPress SEO suite. Multi-LLM intelligence (OpenAI, Gemini, Claude, DeepSeek), 0-100 real-time score, Schema & Sitemaps.

== Description ==

**SEO World AI** is an advanced, AI-native WordPress SEO plugin built from the ground up to rival and exceed traditional plugins like Yoast SEO and Rank Math. 

While legacy plugins treat AI as an afterthought or charge monthly subscriptions with strict credit limits, **SEO World AI** offers a **Bring-Your-Own-Key (BYOK)** multi-provider architecture. Connect your own OpenAI, Google Gemini, Anthropic Claude, or DeepSeek API keys and unlock unlimited AI-driven search engine dominance.

### 🌟 Core Competitive Features:

* **Multi-Provider AI Brain (BYOK & Custom Endpoints)**: Connect OpenRouter (access 200+ models), OpenAI (GPT-4o, GPT-4o-mini, o3-mini), Google Gemini (1.5 Flash, 1.5 Pro, 2.0 Flash), Anthropic Claude (3.5 Sonnet, 3.5 Haiku), DeepSeek (V3, R1), or ANY custom OpenAI-compatible Base URL (Groq, Together AI, local Ollama, LM Studio, or proxies).
* **Live 0-100 Algorithmic SEO Gauge**: Real-time content diagnostics analyzing keyword density, heading structures (H2/H3), introduction placement, link counts, and readability.
* **AI One-Click Title & Description Generator**: Craft 5 high-converting, emotional-hook titles and click-worthy meta descriptions calibrated to Google's 60-character title and 160-character description cutoffs.
* **Google SERP & Social Preview Simulator**: Real-time desktop & mobile search snippet simulator with breadcrumbs, favicon, and title/description progress indicators.
* **Automated JSON-LD Schema Generator**: Full Google Knowledge Graph builder with 23 selectable rich types — Article, NewsArticle, BlogPosting, TechArticle, FAQPage, HowTo, Product, Service, SoftwareApplication, LocalBusiness, Restaurant, Event, Course, JobPosting, Recipe, VideoObject, ImageObject, plus WebSite, Organization, BreadcrumbList, CollectionPage, and AI-extracted FAQPage. Per-type fields, live JSON-LD preview, and Google-valid nesting for reviews and ratings.
* **Dynamic High-Speed XML Sitemaps**: Automated index sitemap (`/sitemap_index.xml`) with dedicated post, page, category, and image sitemaps plus a sleek XSL browser viewer.
* **Full Redirection & 404 Monitor**: Create 301, 302, 307, and 410 redirects with regex support, automatically track broken 404 errors, and recover lost link equity.
* **Keyword Research & SERP Rank Tracker**: AI keyword clustering plus daily Google Search Console and Bing Webmaster position snapshots with 7-day trend deltas.
* **Redirect CSV Import/Export & Bulk Actions**: Round-trip redirect rules through CSV with skip/update modes and per-row validation, plus bulk enable, disable and delete.
* **Instant Indexing (IndexNow & Google Indexing API)**: Instantly notify search engines (Bing, Yandex, Naver, Seznam, and Google) the second you publish or update a post.
* **1-Click SEO Migration Wizard**: Effortlessly transfer all historical metadata, multi-focus keywords, 301/302 redirects, and search console verification keys from Yoast SEO or Rank Math with zero downtime or data loss.
* **Google Analytics 4 & Search Console Connectors**: Live Search Console performance monitoring (Clicks, Impressions, CTR, Position, Top Queries) inside WordPress, plus GA4 / GTM frontend script injection with admin exclusion and GDPR IP anonymization.
* **Bing Webmaster Tools & Microsoft Clarity**: Instant verification, Bing Webmaster API connectivity, and free user session replay heatmaps from Clarity.
* **Smart AI Internal Linking**: Discovers semantic opportunities within your content to link relevant existing posts using natural anchor text.
* **Webmaster Tools**: Virtual robots.txt editor and .htaccess inspection tools.

== Installation ==

1. Upload the `seo-world` folder to your `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. If migrating from another plugin, open **SEO World AI -> Migration Wizard** to import all past metadata and redirects in 1 click!
4. Navigate to **SEO World AI -> AI Engine & Settings** to enter your preferred AI API key (OpenAI, Gemini, Claude, or DeepSeek).
5. Review your active modules in **SEO World AI -> Modules Manager**.
6. Edit any post or page to experience the real-time 0-100 SEO score gauge and AI generation buttons!

== Frequently Asked Questions ==

= Do I need a paid subscription to use SEO World AI? =
No! SEO World AI is completely Bring-Your-Own-Key (BYOK). You use your own direct API key from OpenAI, Google AI Studio, Anthropic, or DeepSeek. Google Gemini has a generous free tier, and DeepSeek/OpenAI cost fractions of a cent per article.

= Can I migrate from Yoast SEO or Rank Math? =
Yes! SEO World AI includes a dedicated **1-Click Migration Wizard** under `SEO World -> Migration Wizard`. It automatically detects your existing posts, multi-focus keywords, 301/302 redirects, and webmaster verification codes from Yoast SEO and Rank Math, importing them in safe non-blocking batches. You can also automatically deactivate the old plugin once done.

= Does SEO World AI work with Gutenberg and Classic Editor? =
Yes! The plugin fully integrates with both Gutenberg (Block Editor) and the Classic Editor.

== Changelog ==

= 1.7.0 =
* New: AI engine refactor - one shared pipeline for text/JSON generation with structured provider errors, bounded retries with backoff, failover, and a short-lived response cache.
* New: Per-model AI pricing in USD with provider-reported cost preferred, usage totals grouped by provider/model/action, and bounded AI log storage (retention days + row cap, pruned daily and opportunistically).
* New: Bulk SEO Editor - edit SEO titles, meta descriptions and focus keywords for up to 50 posts at once, plus batch AI title/description generation with per-post permission checks and partial failure reporting.
* New: Visible breadcrumbs - `[seo_world_breadcrumbs]` shortcode and `seo-world/breadcrumbs` block sharing the JSON-LD BreadcrumbList trail, with configurable separator, home label and front-page visibility.
* New: AI image alt text - generate and edit attachment alt text from the media view, plus a capped audit of images missing alt text.
* New: API keys encrypted at rest - AI provider keys, Bing Webmaster key, IndexNow key and Google Indexing JSON use sodium secretbox or OpenSSL AES-256-GCM with a key derived from WordPress salts via HKDF. Settings never echo stored secrets, blank secret submissions keep the saved value, and legacy plaintext values are migrated automatically.
* New: WP-CLI support - `wp seo-world status | analyze <id> | audit-alt | sitemap | redirects prune | 404 prune | keywords refresh | ai-usage | prune | migrate yoast|rankmath`.
* New: Settings for breadcrumbs and alt-text limits; new options for AI log retention and max rows.

= 1.4.0 =
* New: AI Spend Guard — a per-user hourly request limit (default 20) and a site-wide daily spend ceiling (default $5.00), both configurable under Settings -> AI Spend Guard & Data. Requests are refused before any provider call, so a Contributor can no longer drain the API balance.
* New: "Delete all plugin data when uninstalled" opt-in setting. The cleanup routine in uninstall.php was previously unreachable because nothing ever wrote the flag it checked.
* Fixed: AI HTTP timeout raised from 15s to 40s (filter `seo_world_http_timeout`). A timeout is no longer retried on the backup engine, which previously burned two full timeouts and left the editor request hanging.
* Fixed: XML sitemaps were truncated at 1,000 URLs. Post type sitemaps are now paginated (`post-sitemap-2.xml`, ...) and the index lists every page.
* Fixed: sitemap rewrite rules were flushed before they were registered on activation, so `/sitemap_index.xml` could 404 until permalinks were re-saved. Activation, upgrades and the sitemap module toggle now flush after the rules are registered, and deactivation removes the plugin's sitemap rules.
* Fixed: an unknown post type in a sitemap URL returned an empty 200; it now returns a real 404.
* Fixed: raw provider error text (quota details, endpoint URLs) was returned to the editor. Details are logged; the client gets a generic message.
* Fixed: regex redirects are capped at 200 evaluated rules per request (filter `seo_world_regex_redirect_limit`).
* Fixed: `Options::get()` re-read and re-merged the options array on every call, including inside the sitemap loop. The merged array is now cached and invalidated on write.
* Fixed: `SHOW TABLES LIKE` queries now use `$wpdb->prepare()` everywhere.
* Fixed: AI route input used `wp_kses_post()` (an output-escaping function) as an input filter, mangling post content before it reached the model.
* Docs: README directory tree replaced with a request-flow diagram and a five-stage walkthrough.

= 1.3.0 =
* New: Keyword Tracker tab in Analytics & Webmaster — AI keyword research, tracked-keyword management, daily Google Search Console + Bing Webmaster ranking snapshots, 7-day position deltas and configurable history retention.
* New: redirect CSV export/import with skip/update modes, row-level validation errors and a 5,000-row import cap.
* New: bulk redirect actions — select rows to enable, disable or delete.
* Fixed: Google service-account JWTs used standard base64 instead of base64url, breaking OAuth token exchange for keys whose signature contained +, / or =.
* Fixed: Yoast and Rank Math redirect migration wrote a non-existent is_active column, so migrated redirects were silently dropped.

= 1.2.2 =
* Fixed: plugin updates never ran database migrations. Schema, defaults and cron events now upgrade automatically whenever the files are newer than the stored DB version.
* Fixed: the FAQ generator could write FAQ schema onto a post the current user is not allowed to edit.
* Fixed: settings dropped apostrophes and backslashes (robots.txt paths, organisation names, social URLs) because request data was sanitized without unslashing first.
* New: 404 logging rules panel — crawler and exploit-probe filter, IP anonymization (on by default), configurable maximum rows and retention period, pruned daily by WP-Cron.
* New: languages/seo-world.pot translation template.
* Docs: README architecture tree now matches the shipped modules (Analytics, Migration, OpenRouter, Admin Bar).

= 1.1.0 =
* Schema engine rebuilt around a type registry with 23 selectable Schema.org types.
* Per-type fields (price, ratings, addresses, opening hours, ingredients, steps, salary, course instances, and more) stored as scoped post meta.
* New builders for Product, Service, SoftwareApplication, LocalBusiness, Restaurant, Event, Course, JobPosting, Recipe, HowTo, VideoObject, and ImageObject.
* AggregateRating and Review now nest inside the entity Google expects instead of standalone graph nodes.
* Richer Organization graph: logo, sameAs, contactPoint, and configurable organization type.
* New Organization & Schema Defaults settings panel.
* New JSON-LD Preview button and POST /wp-json/seo-world/v1/schema/preview REST endpoint.
* Breadcrumbs now include full taxonomy ancestor chains.
* Fixed: the selected schema type was previously ignored and every page emitted Article-shaped output.

= 1.0.0 =
* Initial enterprise release.
* Multi-provider AI engine (OpenAI, Gemini, Claude, DeepSeek).
* Real-time 0-100 content scoring engine.
* Automated JSON-LD Schema generator.
* XML Sitemaps with custom XSL browser stylesheet.
* 301/302 Redirection engine and 404 hit logger.
* IndexNow and Google Indexing API integration.
