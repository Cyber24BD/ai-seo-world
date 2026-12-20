# SEO World AI — Next-Gen AI-Native WordPress SEO Suite 🚀

![Version](https://img.shields.io/badge/version-1.7.0-09090b?style=flat-square)
![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-21759b?style=flat-square&logo=wordpress&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4?style=flat-square&logo=php&logoColor=white)
![License](https://img.shields.io/badge/license-GPL--2.0%2B-22c55e?style=flat-square)
![AI Providers](https://img.shields.io/badge/AI%20providers-5-6366f1?style=flat-square)

![Latest WordPress](https://img.shields.io/badge/latest%20WordPress-7.2-21759b?style=flat-square&logo=wordpress&logoColor=white)
![Latest PHP](https://img.shields.io/badge/latest%20PHP-8.6-777bb4?style=flat-square&logo=php&logoColor=white)

An enterprise-grade, PSR-4 compliant, AI-native WordPress SEO plugin architected to compete directly with **Rank Math Pro** and **Yoast SEO Premium**.

Built from the ground up around **multi-provider LLM intelligence (OpenAI, Google Gemini, Anthropic Claude, and DeepSeek)**, **SEO World AI** provides a complete suite of modern search engine optimization tools with zero external dependencies and a modular design.

### Compatibility

| | Minimum | Current release |
| :--- | :--- | :--- |
| **WordPress** | 5.8 | 7.2 |
| **PHP** | 7.4 | 8.6 |

> The minimums are what the plugin declares in `readme.txt` (`Requires at least`, `Requires PHP`). The current-release column is the latest upstream version at the time of writing (December 2026). `Tested up to` in `readme.txt` still reads 6.7 — it is only bumped after an actual run on that version, not on a version number alone.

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

## 🗺️ How It Works

One request, five stages: bootstrap, module dispatch, the AI engine, and the output that ships to the browser.

<p align="center">
  <img src="assets/img/workflow.svg" alt="SEO World AI request flow: bootstrap, module system, admin and editor entry points, AI engine with spend guard, and the meta, schema, sitemap and redirect output" width="100%" />
</p>

**The short version:**

1. **Bootstrap** — `seo-world.php` defines constants, registers the PSR-4 autoloader, and boots the `Plugin` singleton on `plugins_loaded`. `Activator::maybe_upgrade()` runs the schema migration once per version bump and then costs a single option read.
2. **Modules** — `ModuleManager` loads the ten active modules, each implementing `ModuleInterface`. Modules can be toggled individually without touching code.
3. **Entry points** — Nine admin screens, the editor metabox, and 31 REST routes under `seo-world/v1`. Permissions are split: `edit_posts` for editor-facing generation, `manage_options` for anything that changes site configuration.
4. **AI engine** — Every generation passes `SpendGuard` first (hourly request limit and a daily spend ceiling), then `AiManager` routes to the primary provider with automatic failover to the backup slot. A timeout is never retried on the backup engine. `TokenTracker` logs tokens and estimated cost for every call.
5. **Output** — `wp_head` emits meta, OpenGraph and JSON-LD; sitemaps are served from rewrite rules with pagination past 1,000 URLs; the redirect engine matches exact rules first, then a capped regex set.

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
