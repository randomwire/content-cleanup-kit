<?php
/**
 * Content Cleanup Kit — Plugin orchestrator.
 *
 * Registers the admin tabs, wires up the admin page, and handles the
 * activation hook.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Plugin {

	/**
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Registered tabs, keyed by slug.
	 *
	 * @var CCK_Tab[]
	 */
	private $tabs = array();

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->register_tabs();

		if ( is_admin() ) {
			new CCK_Admin_Page( $this->tabs );
		}

		add_filter( 'plugin_row_meta', array( $this, 'add_plugin_row_meta' ), 10, 2 );
	}

	/**
	 * Register the built-in workflow tabs, in display order.
	 */
	private function register_tabs(): void {
		foreach ( array( new CCK_Tab_Dashboard(), new CCK_Tab_Review(), new CCK_Tab_Settings() ) as $tab ) {
			$this->tabs[ $tab->get_slug() ] = $tab;
		}
	}

	/**
	 * Append a Donate link to the plugin's row on the Plugins screen.
	 *
	 * @param string[] $links Existing row meta.
	 * @param string   $file  Plugin file being filtered.
	 * @return string[]
	 */
	public function add_plugin_row_meta( $links, $file ) {
		if ( plugin_basename( CCK_PLUGIN_FILE ) === $file ) {
			$links[] = '<a href="https://ko-fi.com/randomwire" target="_blank" rel="noopener noreferrer">'
				. esc_html__( 'Donate', 'content-cleanup-kit' ) . '</a>';
		}
		return $links;
	}

	/**
	 * Activation: seed default settings.
	 */
	public static function on_activation(): void {
		if ( false === get_option( CCK_Settings::OPTION, false ) ) {
			add_option( CCK_Settings::OPTION, CCK_Settings::defaults() );
		}
	}
}
