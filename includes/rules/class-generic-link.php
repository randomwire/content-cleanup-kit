<?php
/**
 * Content Cleanup Kit — Rule: links with generic anchor text.
 *
 * Anchor text like "click here", "read more", or "this" is content-free and
 * unhelpful out of context (screen-reader users often navigate by link list).
 * Flagged for manual review so the text can be rewritten descriptively.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Generic_Link extends CCK_Rule {

	const ANCHOR = '/<a\b[^>]*>([\s\S]*?)<\/a>/i';

	const GENERIC = array(
		'click here', 'click', 'here', 'read more', 'read on', 'more',
		'this', 'this link', 'this page', 'link', 'continue reading',
		'learn more', 'find out more', 'go', 'download',
	);

	public function get_id(): string {
		return 'a11y-generic-link';
	}

	public function get_name(): string {
		return __( 'Links with generic text', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Flag links whose text is content-free ("click here", "read more"…) for review. Links inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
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

		if ( ! preg_match_all( self::ANCHOR, $masked, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$found = array();
		foreach ( $matches as $m ) {
			$text = trim( wp_strip_all_tags( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) ) );
			$text = strtolower( preg_replace( '/[\s\x{00A0}]+/u', ' ', $text ) );
			$text = rtrim( $text, " .!:»>" );
			if ( '' !== $text && in_array( $text, self::GENERIC, true ) ) {
				$found[] = array( 'sample' => CCK_Content_Helper::sample( $m[0] ) );
			}
		}
		return $found;
	}
}
