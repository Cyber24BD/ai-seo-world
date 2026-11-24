<?php
namespace SeoWorld\Modules;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Interface ModuleInterface
 * Standard contract for modular SEO World components.
 */
interface ModuleInterface {
    /**
     * Unique module identifier (e.g., 'meta', 'schema', 'sitemap').
     *
     * @return string
     */
    public function get_id(): string;

    /**
     * User-facing module title.
     *
     * @return string
     */
    public function get_title(): string;

    /**
     * User-facing description of what this module provides.
     *
     * @return string
     */
    public function get_description(): string;

    /**
     * Dashicon or icon slug for the admin UI.
     *
     * @return string
     */
    public function get_icon(): string;

    /**
     * Category grouping (e.g. 'Core SEO', 'AI Intelligence', 'Advanced').
     *
     * @return string
     */
    public function get_category(): string;

    /**
     * Bootstrap module hooks and filters.
     *
     * @return void
     */
    public function init(): void;
}
