<?php
/**
 * Content Cleanup Kit — Rule: block elements inside inline elements.
 *
 * For example <span><p>…</p></span> or <a><div>…</div></a>. Invalid HTML that
 * browsers reparse unpredictably. Flagged for manual review.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Block_In_Inline extends CCK_Rule {

	// An inline element ($1) whose content (before its close) opens a block element.
	const PATTERN = '/<(span|a|strong|em|b|i|small|abbr|sub|sup|mark|cite|q|label)\b[^>]*>(?:(?!<\/\1>)[\s\S])*?<(div|p|h[1-6]|ul|ol|li|table|blockquote|section|article|figure|header|footer|hr)\b/i';

	public function get_id(): string {
		return 'structural-block-in-inline';
	}

	public function get_name(): string {
		return __( 'Block elements inside inline elements', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Flag block elements (div, p, headings, lists…) wrapped in inline elements (span, a…) for manual review — invalid HTML.', 'content-cleanup-kit' );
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
