<?php
/**
 * Content Cleanup Kit — Abstract admin tab.
 *
 * Each tab on the Tools → Content Cleanup Kit page is a CCK_Tab. Unlike the
 * sibling plugin's one-tool-per-tab model, our tabs are the workflow stages
 * (Dashboard, Review Queue, Settings); the rule engine is shared across them.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

abstract class CCK_Tab {

	/**
	 * Unique slug (used for tab id, nav, and URL hash).
	 */
	abstract public function get_slug(): string;

	/**
	 * Tab label.
	 */
	abstract public function get_name(): string;

	/**
	 * Render the tab's panel content.
	 */
	abstract public function render(): void;

	/**
	 * Register any AJAX handlers this tab needs. Called on admin_init.
	 */
	public function register_ajax_handlers(): void {}

	/**
	 * Enqueue any tab-specific JS/CSS. Called only on the plugin's admin page.
	 */
	public function enqueue_assets(): void {}
}
