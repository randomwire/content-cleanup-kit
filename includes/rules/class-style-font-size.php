<?php
/**
 * Content Cleanup Kit — Rule: inline font-size.
 *
 * Inline style="font-size: …" doesn't respond to theme typography settings.
 * Flagged for manual review — the resolution (map to a WordPress font-size
 * class such as has-small-font-size, or strip) depends on intent.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Style_Font_Size extends CCK_Rule {

	const PATTERN = '/style=(["\'])[^"\']*font-size\s*:[^"\']*\1/i';

	public function get_id(): string {
		return 'style-font-size';
	}

	public function get_name(): string {
		return __( 'Inline font sizes', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Flag inline style="font-size:…" for review — fixed sizes ignore theme typography. Resolve by mapping to a font-size class or stripping.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'info';
	}

	public function get_auto_fixable(): string {
		return 'no';
	}

	public function detect( string $content, WP_Post $post ): array {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		if ( ! preg_match_all( self::PATTERN, $masked, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$found = array();
		foreach ( $matches as $m ) {
			$found[] = array( 'sample' => CCK_Content_Helper::sample( $m[0] ) );
		}
		return $found;
	}
}
