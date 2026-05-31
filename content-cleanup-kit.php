<?php
/**
 * Plugin Name:       Content Cleanup Kit
 * Plugin URI:        https://github.com/randomwire/content-cleanup-kit
 * Description:       Audits, reports on, and safely fixes accumulated HTML debt in post content — deprecated tags, junk inline styles, unsafe links, encoding corruption, and more — with preview-before-commit and per-post rollback.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            David Gilbert
 * Author URI:        https://randomwire.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       content-cleanup-kit
 * Domain Path:       /languages
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/updater.php';
randomwire_init_github_updater( __FILE__ );

define( 'CCK_VERSION', '0.1.0' );
define( 'CCK_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CCK_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CCK_PLUGIN_FILE', __FILE__ );

/**
 * Autoloader for Content Cleanup Kit classes.
 *
 * Maps the `CCK_` class prefix to files under includes/, e.g.
 *   CCK_Scanner        → includes/class-scanner.php
 *   CCK_Rules_InlineStyles → includes/rules/class-inlinestyles.php
 */
spl_autoload_register(
	function ( $class ) {
		if ( strpos( $class, 'CCK_' ) !== 0 ) {
			return;
		}

		$relative = substr( $class, strlen( 'CCK_' ) );
		$parts    = array_map( 'strtolower', explode( '_', $relative ) );

		// CCK_Rules_* → includes/rules/class-*.php
		if ( 'rules' === $parts[0] ) {
			array_shift( $parts );
			$file = CCK_PLUGIN_DIR . 'includes/rules/class-' . implode( '-', $parts ) . '.php';
		} else {
			$file = CCK_PLUGIN_DIR . 'includes/class-' . implode( '-', $parts ) . '.php';
		}

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);
