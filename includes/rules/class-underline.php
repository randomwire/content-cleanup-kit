<?php
/**
 * Content Cleanup Kit — Rule: <u> (underline).
 *
 * <u> is valid in HTML5 but discouraged in body text because underlined text
 * is visually indistinguishable from a link. Flagged for manual review only —
 * the right resolution (remove, convert to <em>, or keep) depends on intent.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Underline extends CCK_Rule {

	// <u …>…</u>, without matching <ul>/<ul …> (the char after "u" must be
	// whitespace or ">").
	const PATTERN = '/<u(\s[^>]*)?>([\s\S]*?)<\/u>/i';

	public function get_id(): string {
		return 'deprecated-underline';
	}

	public function get_name(): string {
		return __( 'Underline <u> in body text', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Flag <u> tags in body text for review — underlined text reads as a link. Resolve by hand (remove, convert to <em>, or keep).', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'warning';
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
