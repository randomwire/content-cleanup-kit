<?php
/**
 * Content Cleanup Kit — Rule: nested <p> tags.
 *
 * A <p> inside another <p> is invalid HTML and renders unpredictably (browsers
 * auto-close the outer paragraph). Flagged for manual review — the correct fix
 * depends on the intended structure.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Nested_Paragraph extends CCK_Rule {

	// An opening <p>, then content with no </p>, then another opening <p>.
	const PATTERN = '/<p\b[^>]*>(?:(?!<\/p>)[\s\S])*?<p\b/i';

	public function get_id(): string {
		return 'structural-nested-paragraph';
	}

	public function get_name(): string {
		return __( 'Nested <p> tags', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Flag <p> elements nested inside other <p> elements (invalid HTML) for manual review.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'critical';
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
