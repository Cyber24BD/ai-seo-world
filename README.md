# SEO World AI — Next-Gen AI-Native WordPress SEO Suite 🚀

An enterprise-grade, PSR-4 compliant, AI-native WordPress SEO plugin architected to compete directly with **Rank Math Pro** and **Yoast SEO Premium**.

Built from the ground up around **multi-provider LLM intelligence (OpenAI, Google Gemini, Anthropic Claude, and DeepSeek)**, **SEO World AI** provides a complete suite of modern search engine optimization tools with zero external dependencies and a modular design.

---

## ⚡ Highlights & Competitive Advantage

| Feature | Yoast SEO | Rank Math | **SEO World AI** |
| :--- | :---: | :---: | :---: |
| **AI Architecture** | Proprietary / Extra Fee | Credit-based Subscription | **Native Multi-LLM BYOK (OpenAI, Gemini, Claude, DeepSeek)** |
| **Estimated Cost Per Post** | High subscription | Extra credit cost | **$0.0001 - $0.001 (Direct API pricing)** |
| **Real-time 0-100 SEO Score** | Basic Red/Green | 0-100 Score | **0-100 Live Gauge + AI One-Click Auto-Fix** |
| **SERP Simulation** | Desktop / Mobile | Desktop / Mobile | **Desktop / Mobile + Live Progress Bars** |
| **Schema Generation** | Basic JSON-LD | Custom Schema | **Full Graph JSON-LD + Auto AI FAQ Extractor** |
| **Instant Indexing** | Addon needed | IndexNow / Google API | **Built-in IndexNow + Google API Support** |
| **301 Redirects & 404s** | Premium only | Built-in | **Built-in with hit tracking and auto-recovery** |
| **Redirect CSV Import/Export** | No | Premium | **Built-in with bulk enable/disable/delete** |
| **Keyword Rank Tracking** | Addon / External | Limited | **Built-in GSC + Bing tracker with AI clustering** |
| **XML Sitemaps** | Basic | XSL Styled | **Ultra-Fast Dynamic Sitemaps + Modern Dark XSL** |
| **Modular Extensibility** | Monolithic | Modular | **100% Modular with `ModuleInterface` system** |

---

## 🏗️ Architecture & Directory Structure

```
seo-world/
├── seo-world.php                         # Main Plugin Bootstrap & Lifecycle Hooks
├── uninstall.php                         # Clean Database Cleanup Routine
├── readme.txt                            # Official WordPress.org Readme
├── README.md                             # Developer Documentation & Architecture Guide
├── includes/
│   ├── Autoloader.php                    # PSR-4 Autoloader for SeoWorld\* namespace
│   ├── Plugin.php                        # Main Singleton Container
│   ├── Core/
│   │   ├── Activator.php                 # Database Table Migrations (Redirects, 404s, AI logs, Keywords)
│   │   ├── Deactivator.php               # Cleanup & Rewrite flushing
│   │   ├── Crypto.php                    # base64url JWT helper for Google service accounts
│   │   └── Options.php                   # Centralized Settings & Module State Manager
│   ├── AI/
│   │   ├── ProviderInterface.php         # Unified LLM Provider Contract
│   │   ├── AiManager.php                 # Provider Orchestrator & High-Level Task API
│   │   ├── Prompts.php                   # SEO-Tuned System & Task Prompt Library
│   │   ├── TokenTracker.php              # Logs Token Consumption & Estimated Cost in DB
│   │   └── Providers/
│   │       ├── OpenAiProvider.php        # GPT-4o, GPT-4o-mini, o3-mini, any OpenAI-compatible endpoint
│   │       ├── OpenRouterProvider.php    # 200+ routed models via a single key
│   │       ├── GeminiProvider.php        # Gemini 1.5 Flash, 2.0 Flash, 1.5 Pro
│   │       ├── AnthropicProvider.php     # Claude 3.5 Sonnet, Claude 3.5 Haiku
│   │       └── DeepSeekProvider.php      # DeepSeek-V3, DeepSeek-R1
│   ├── Modules/
│   │   ├── ModuleInterface.php           # Standard Module Interface
│   │   ├── ModuleManager.php             # Dynamic Module Registry & Bootstrapper
│   │   ├── Meta/                         # Meta Titles, Descriptions, Canonical, OG, Twitter
│   │   │   ├── MetaModule.php
│   │   │   ├── MetaBox.php               # Post/Page Editor Meta Box (Gutenberg & Classic)
│   │   │   └── FrontendTags.php          # Injects clean tags into <head>
│   │   ├── ContentAnalysis/             # Real-time 0-100 Score & Content Auditor
│   │   │   ├── ContentAnalysisModule.php
│   │   │   └── Analyzer.php              # Algorithmic Scoring (Keyword density, intro, length)
│   │   ├── Schema/                       # Google-valid JSON-LD Structured Data
│   │   │   ├── SchemaModule.php
│   │   │   ├── SchemaTypes.php           # Catalog of 23 selectable Schema.org types
│   │   │   ├── SchemaFields.php          # Per-type field storage (price, address, steps, ...)
│   │   │   ├── SchemaBuilders.php        # One builder per type (Product, LocalBusiness, Event, Recipe, ...)
│   │   │   └── SchemaGenerator.php       # Graph assembler: WebSite, Organization, Breadcrumbs, FAQPage
│   │   ├── Sitemap/                      # Dynamic XML Sitemaps
│   │   │   ├── SitemapModule.php
│   │   │   ├── SitemapGenerator.php      # Index, Post, Page, Category sitemaps
│   │   │   └── XslStylesheet.php         # Browser-rendered XSL layout
│   │   ├── Redirection/                  # 301/302 Redirects & 404 Monitor
│   │   │   ├── RedirectionModule.php
│   │   │   ├── RedirectEngine.php        # Intercepts requests & redirects with hit counter
│   │   │   └── Monitor404.php            # Logs broken URLs and auto-redirects
│   │   ├── InternalLinking/              # Smart AI Internal Linking Assistant
│   │   │   ├── InternalLinkingModule.php
│   │   │   └── LinkAnalyzer.php          # Contextual anchor-text and topic cluster finder
│   │   ├── InstantIndexing/              # Search Engine Instant Indexing
│   │   │   ├── InstantIndexingModule.php
│   │   │   ├── IndexNowClient.php        # IndexNow protocol (Bing, Yandex, Naver)
│   │   │   └── GoogleIndexingClient.php  # Google Indexing API via Service Account JSON
│   │   ├── Analytics/                    # GA4, Search Console, Bing & Clarity connectors
│   │   │   ├── AnalyticsModule.php
│   │   │   ├── Ga4Tracker.php            # GA4 / GTM frontend injection with IP anonymization
│   │   │   ├── SearchConsoleClient.php   # GSC clicks, impressions, CTR, position
│   │   │   ├── KeywordTracker.php        # Tracked keywords, ranking history & daily snapshots
│   │   │   └── BingConnector.php         # Bing Webmaster API connectivity
│   │   ├── Migration/                    # 1-Click importer from competing plugins
│   │   │   ├── MigrationModule.php
│   │   │   ├── MigrationEngine.php       # Batched, non-blocking importer
│   │   │   ├── ImporterInterface.php
│   │   │   ├── YoastImporter.php
│   │   │   └── RankMathImporter.php
│   │   └── Tools/                        # Webmaster Tools
│   │       ├── ToolsModule.php
│   │       ├── RobotsTxt.php             # Dynamic robots.txt filter with sitemap pointer
│   │       └── Htaccess.php              # Server .htaccess file inspector
│   ├── Api/
│   │   └── RestController.php            # WordPress REST API Endpoints (/wp-json/seo-world/v1/...)
│   └── Admin/
│       ├── AdminMenu.php                 # WordPress Admin Menu, Submenus & settings save
│       ├── AdminBar.php                  # Frontend/Admin toolbar SEO shortcuts
│       ├── Icons.php                     # Inline SVG icon set
│       └── Assets.php                    # Enqueues CSS & JavaScript for Admin & Editor
├── assets/
│   ├── css/
│   │   ├── admin-dashboard.css           # Premium Admin Dashboard UI
│   │   └── metabox.css                   # Post Editor Meta Box, SERP simulator & Modal
│   └── js/
│       ├── admin-dashboard.js            # Module toggles, API test, redirect & indexing console, keyword tracker, CSV import/export
│       └── editor-metabox.js             # Live 0-100 score, SERP preview, AI generators
├── templates/
│   ├── dashboard.php                     # Overview Dashboard with metrics & token tracker
│   ├── modules.php                       # Rank Math style Module Toggle Manager
│   ├── settings.php                      # Multi-provider API keys & SEO defaults
│   ├── sitemaps.php                      # Sitemap settings & index links
│   ├── redirects.php                     # Redirect rules table, 404 log & logging rules
│   ├── instant-indexing.php              # Manual submission console & credentials
│   ├── analytics.php                     # GA4, Search Console, Bing & Clarity settings
│   ├── migration.php                     # Yoast / Rank Math import wizard
│   └── tools.php                         # Robots.txt editor & .htaccess inspector
├── languages/
│   └── seo-world.pot                     # Translation template
└── tools/
    └── php-lint.js                       # Static PHP syntax check (no PHP runtime needed)
```

---

## 🔌 Developer Guide: Adding Future Modules

The plugin is 100% modular. To add new features (e.g., **Auto AI Keyword & Tag Generator**, **SERP Rank Tracker**, or **Competitor Gap Analyzer**):

### 1. Create your module class implementing `ModuleInterface`:

```php
namespace SeoWorld\Modules\AutoKeyword;

use SeoWorld\Modules\ModuleInterface;

class AutoKeywordModule implements ModuleInterface {
    public function get_id(): string {
        return 'auto_keywords';
    }

    public function get_title(): string {
        return __('Automated AI Keywords & Tags', 'seo-world');
    }

    public function get_description(): string {
        return __('Automatically generates and assigns target keywords, secondary LSI terms, and taxonomy tags when a post is published.', 'seo-world');
    }

    public function get_icon(): string {
        return 'dashicons-tag';
    }

    public function get_category(): string {
        return __('AI Intelligence', 'seo-world');
    }

    public function init(): void {
        // Register your WordPress action hooks here
        add_action('publish_post', [$this, 'auto_tag_post'], 10, 2);
    }

    public function auto_tag_post($post_id, $post) {
        // Logic to extract keywords with AiManager::instance() and assign wp_set_post_tags()
    }
}
```

### 2. Register the module via the filter hook:

```php
add_filter('seo_world_registered_modules', function($modules) {
    $modules['auto_keywords'] = new \SeoWorld\Modules\AutoKeyword\AutoKeywordModule();
    return $modules;
});
```

Your new module will automatically appear on the **Modules Manager** screen with an interactive toggle switch, save its status to the database, and only execute its `init()` method when enabled!

---

## 📡 REST API Reference

Base Namespace: `/wp-json/seo-world/v1`

| Route | Method | Access | Description |
| :--- | :---: | :---: | :--- |
| `/ai/generate-titles` | `POST` | Editor | Generates 5 CTR-optimized titles with rationale. |
| `/ai/generate-descriptions` | `POST` | Editor | Generates 3 meta descriptions under 160 characters. |
| `/ai/generate-faqs` | `POST` | Editor | Extracts FAQs from content and generates Schema JSON. |
| `/ai/optimize-content` | `POST` | Editor | Returns algorithmic metrics + AI intro rewrite and fixes. |
| `/ai/extract-keywords` | `POST` | Editor | Extracts primary keyword, LSI terms, and entities. |
| `/ai/suggest-links` | `POST` | Editor | Analyzes existing posts to recommend contextual internal links. |
| `/analyze` | `POST` | Editor | Algorithmic 0-100 score calculator without calling AI. |
| `/schema/preview` | `POST` | Editor | Returns the full JSON-LD graph a post will output, for admin verification. |
| `/modules/toggle` | `POST` | Admin | Enables or disables an SEO module. |
| `/settings/test-connection` | `POST` | Admin | Tests connectivity with selected model to OpenAI, OpenRouter, Gemini, Claude, or DeepSeek. |
| `/settings/fetch-models` | `POST` | Admin | Dynamically fetches available remote models from provider endpoint. |
| `/redirects` | `GET` | Admin | Fetches list of active redirects. |
| `/redirects/save` | `POST` | Admin | Adds a new 301/302/410 redirect rule. |
| `/redirects/delete` | `POST` | Admin | Deletes an existing redirect. |
| `/404-logs` | `GET` | Admin | Fetches logged 404 errors. |
| `/404-logs/clear` | `POST` | Admin | Truncates 404 log table. |
| `/instant-indexing/submit` | `POST` | Admin | Submits URLs directly to IndexNow or Google Indexing API. |

---

## 🔒 Security & Best Practices

- **Zero-Dependency Core**: Uses native `wp_remote_post` and WordPress APIs. No heavy Composer vendor bundles required.
- **CSRF Protection**: All form submissions and AJAX requests verify standard WordPress nonces (`wp_rest` and `wp_create_nonce`).
- **Capability Checks**: All write actions enforce `edit_posts` or `manage_options`.
- **Database Safety**: Tables created via `dbDelta()`, queries use `$wpdb->prepare()`.
- **Safe Uninstallation**: Optional cleanup routine removes custom tables and options only when opted in.

---

## 📜 License

Licensed under the **GNU General Public License v2.0 or later** (GPL-2.0+).
Developed for WordPress 5.8+ and PHP 7.4 to 8.3+.
