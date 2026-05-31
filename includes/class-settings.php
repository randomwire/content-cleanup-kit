<?php
/**
 * Content Cleanup Kit — Settings store.
 *
 * All settings live in one option, cck_settings. The separate cck_preserve_data
 * flag is read during uninstall, so it is stored as its own top-level option.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Settings {

	const OPTION = 'cck_settings';

	/**
	 * Default settings. Rules default to enabled unless listed otherwise.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		return array(
			'post_types'    => array( 'post' ),
			'post_statuses' => array( 'publish' ),
			'rules'         => array(), // id => bool; absence means "use rule default (enabled)".
		);
	}

	/**
	 * Full settings array (stored merged over defaults).
	 *
	 * @return array<string,mixed>
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( self::defaults(), $stored );
	}

	/**
	 * Get a single top-level setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public static function get( string $key, $default = null ) {
		$all = self::all();
		return $all[ $key ] ?? $default;
	}

	/**
	 * Persist a settings array (merged over defaults).
	 *
	 * @param array<string,mixed> $new Settings to store.
	 */
	public static function update( array $new ): void {
		update_option( self::OPTION, array_merge( self::defaults(), $new ) );
	}

	/**
	 * Post types selected for scanning.
	 *
	 * @return string[]
	 */
	public static function get_post_types(): array {
		$types = (array) self::get( 'post_types', array( 'post' ) );
		return array_values( array_filter( array_map( 'sanitize_key', $types ) ) );
	}

	/**
	 * Post statuses selected for scanning.
	 *
	 * @return string[]
	 */
	public static function get_post_statuses(): array {
		$statuses = (array) self::get( 'post_statuses', array( 'publish' ) );
		return array_values( array_filter( array_map( 'sanitize_key', $statuses ) ) );
	}

	/**
	 * Whether a rule is enabled. Rules are enabled by default; a stored false
	 * disables them.
	 */
	public static function is_rule_enabled( string $rule_id ): bool {
		$rules = (array) self::get( 'rules', array() );
		return ! array_key_exists( $rule_id, $rules ) || (bool) $rules[ $rule_id ];
	}
}
