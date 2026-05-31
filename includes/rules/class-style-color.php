<?php
/**
 * Content Cleanup Kit — Rule: arbitrary inline colour.
 *
 * Inline style="color: …" doesn't respond to theme changes or dark mode.
 * Flagged for manual review — the resolution (map to a theme palette class or
 * strip) depends on design intent. Excludes background-color.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Style_Color extends CCK_Rule {

	// "color:" inside a style attribute, but not "background-color:" etc.
	const PATTERN = '/style=(["\'])[^"\']*(?<![-\w])color\s*:[^"\']*\1/i';

	public function get_id(): string {
		return 'style-color';
	}

	public function get_name(): string {
		return __( 'Arbitrary inline colours', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Flag inline style="color:…" for review — hard-coded colours ignore theme palettes and dark mode. Excludes background-color.', 'content-cleanup-kit' );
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
