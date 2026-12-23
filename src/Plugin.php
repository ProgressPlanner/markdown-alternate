<?php
/**
 * Core plugin orchestrator.
 *
 * @package MarkdownAlternate
 */

namespace MarkdownAlternate;

use MarkdownAlternate\Discovery\AlternateLinkHandler;
use MarkdownAlternate\Integration\YoastLlmsTxt;
use MarkdownAlternate\Integration\WooCommerce;
use MarkdownAlternate\Router\RewriteHandler;
use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

/**
 * Main plugin class implementing singleton pattern.
 */
class Plugin {

    /**
     * Plugin instance.
     *
     * @var Plugin|null
     */
    private static $instance = null;

    /**
     * Router instance.
     *
     * @var RewriteHandler
     */
    private $router;

    /**
     * Discovery handler instance.
     *
     * @var AlternateLinkHandler
     */
    private $discovery;

    /**
     * Get plugin instance.
     *
     * @return Plugin
     */
    public static function instance(): Plugin {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Private constructor to enforce singleton.
     */
    private function __construct() {
        $this->router = new RewriteHandler();
        $this->router->register();

        $this->discovery = new AlternateLinkHandler();
        $this->discovery->register();

		if ( self::should_load_update_checker() ) {
			PucFactory::buildUpdateChecker(
				'https://github.com/ProgressPlanner/markdown-alternate/',
				MARKDOWN_ALTERNATE_FILE,
				'markdown-alternate'
			);
		}

        add_action( 'plugins_loaded', [ $this, 'register_integrations' ] );
		add_action( 'init', array( $this, 'load_translations' ) );
    }

	/**
	 * Whether to build the GitHub update checker on this request.
	 *
	 * The checker loads on every request by default, as the update checker
	 * library recommends, so management tools outside wp-admin see updates.
	 * Sites that update only from wp-admin, cron or WP-CLI can return false for
	 * other requests from a must-use plugin, which keeps the checker's classes
	 * off front-end page views. The plugin file builds the checker when it
	 * loads, so a filter added by a regular plugin or theme is too late.
	 *
	 * @return bool
	 */
	public static function should_load_update_checker(): bool {
		/**
		 * Filters whether the GitHub update checker loads on this request.
		 *
		 * @param bool $load Default true.
		 */
		return (bool) apply_filters( 'markdown_alternate_load_update_checker', true );
	}

	/**
	 * Register bundled translations once WordPress has initialized.
	 *
	 * @return void
	 */
	public function load_translations(): void {
		load_plugin_textdomain( 'markdown-alternate', false, dirname( plugin_basename( MARKDOWN_ALTERNATE_FILE ) ) . '/languages' );
	}

    /**
     * Register integrations with third-party plugins.
     *
     * @return void
     */
    public function register_integrations(): void {
		if ( class_exists( 'WooCommerce' ) ) {
			( new WooCommerce() )->register();
		}
        if ( defined( 'WPSEO_VERSION' ) ) {
            ( new YoastLlmsTxt() )->register();
        }
    }

    /**
     * Plugin activation callback.
     *
     * Registers rewrite rules and flushes to persist them.
     *
     * @return void
     */
    public static function activate(): void {
        $handler = new RewriteHandler();
        $handler->add_rewrite_rules();
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation callback.
     *
     * Flushes rewrite rules to remove .md URL endpoints.
     *
     * @return void
     */
    public static function deactivate(): void {
        flush_rewrite_rules();
    }
}
