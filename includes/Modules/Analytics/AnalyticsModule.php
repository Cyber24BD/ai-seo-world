<?php
namespace SeoWorld\Modules\Analytics;

use SeoWorld\Modules\ModuleInterface;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * AnalyticsModule
 * Modular integration for Google Analytics 4, Google Search Console, Bing Webmaster & Microsoft Clarity.
 */
class AnalyticsModule implements ModuleInterface {
    public function get_id(): string {
        return 'analytics';
    }

    public function get_title(): string {
        return __('Analytics & Webmaster Connectors', 'seo-world');
    }

    public function get_description(): string {
        return __('Connect Google Analytics 4 (GA4), live Google Search Console clicks & keyword rankings, Bing Webmaster Tools API, and Microsoft Clarity heatmaps.', 'seo-world');
    }

    public function get_icon(): string {
        return 'activity';
    }

    public function get_category(): string {
        return __('Analytics & Performance', 'seo-world');
    }

    public function init(): void {
        Ga4Tracker::init();
        BingConnector::init();
        KeywordTracker::init();
    }
}
