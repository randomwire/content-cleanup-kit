<?php
/**
 * Content Cleanup Kit — Uninstall teardown.
 *
 * Runs only through the official Plugins → Delete flow. Removes everything the
 * plugin stored unless the user opted to preserve data. There are no custom
 * tables or post-meta backups (the plugin relies on native WP revisions), so
 * teardown is limited to options, transients, and user meta under the cck_ prefix.
 *
 * @package content-cleanup-kit
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove this plugin's data from a single site.
 */
function cck_uninstall_site() {
	global $wpdb;

	// Honour the opt-in retention flag (read before deleting anything).
	if ( get_option( 'cck_preserve_data' ) ) {
		return;
	}

	// Known options.
	delete_option( 'cck_settings' );
	delete_option( 'cck_last_scan' );
	delete_option( 'cck_preserve_data' );

	// Any stray cck_ options + transients.
	$like = $wpdb->esc_like( 'cck_' ) . '%';
	$t_like = $wpdb->esc_like( '_transient_cck_' ) . '%';
	$ts_like = $wpdb->esc_like( '_transient_timeout_cck_' ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $like ) ); // phpcs:ignore WordPress.DB
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $t_like ) ); // phpcs:ignore WordPress.DB
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $ts_like ) ); // phpcs:ignore WordPress.DB

	// Per-user review-queue / dismissed-notice preferences.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $like ) ); // phpcs:ignore WordPress.DB
}

if ( is_multisite() ) {
	$site_ids = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );
		cck_uninstall_site();
		restore_current_blog();
	}
} else {
	cck_uninstall_site();
}
