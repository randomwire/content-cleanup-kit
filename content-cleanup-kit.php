<?php
/**
 * Plugin Name:       Content Cleanup Kit
 * Plugin URI:        https://github.com/randomwire/content-cleanup-kit
 * Description:       Audits, reports on, and safely fixes accumulated HTML debt in post content — deprecated tags, junk inline styles, unsafe links, encoding corruption, and more — with preview-before-commit and per-post rollback.
 * Version:           0.3.1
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

define( 'CCK_VERSION', '0.3.1' );
define( 'CCK_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CCK_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CCK_PLUGIN_FILE', __FILE__ );

/**
 * Autoloader for Content Cleanup Kit classes.
 *
 * Maps the `CCK_` class prefix to files under includes/:
 *   CCK_Scanner        → includes/class-scanner.php
 *   CCK_Rule_Bold      → includes/rules/class-bold.php       (concrete rules)
 *   CCK_Admin_Page     → includes/admin/class-admin-page.php (admin page)
 *   CCK_Tab_Review     → includes/admin/class-tab-review.php (admin tabs)
 *   CCK_Rule / CCK_Tab → includes/class-rule.php / class-tab.php (base classes)
 */
spl_autoload_register(
	function ( $class ) {
		if ( strpos( $class, 'CCK_' ) !== 0 ) {
			return;
		}

		$parts = array_map( 'strtolower', explode( '_', substr( $class, 4 ) ) );

		if ( count( $parts ) > 1 && 'rule' === $parts[0] ) {
			// Concrete rule: CCK_Rule_Bold → includes/rules/class-bold.php
			array_shift( $parts );
			$file = CCK_PLUGIN_DIR . 'includes/rules/class-' . implode( '-', $parts ) . '.php';
		} elseif ( 'admin' === $parts[0] || ( count( $parts ) > 1 && 'tab' === $parts[0] ) ) {
			// Admin page + concrete tabs → includes/admin/class-*.php
			$file = CCK_PLUGIN_DIR . 'includes/admin/class-' . implode( '-', $parts ) . '.php';
		} else {
			$file = CCK_PLUGIN_DIR . 'includes/class-' . implode( '-', $parts ) . '.php';
		}

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);

register_activation_hook( __FILE__, array( 'CCK_Plugin', 'on_activation' ) );

add_action( 'plugins_loaded', array( 'CCK_Plugin', 'instance' ) );
