<?php
/**
 * Content Cleanup Kit — Rule: <font> tags.
 *
 * <font> is fully deprecated. The fix removes the tag and preserves its
 * content; the color/size/face attributes are intentionally dropped (they would
 * require theme CSS classes that may not exist), which is why this is a partial
 * auto-fix rather than a lossless one.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Font extends CCK_Rule {

	const PATTERN = '/<font(\s[^>]*)?>([\s\S]*?)<\/font>/i';

	public function get_id(): string {
		return 'deprecated-font';
	}

	public function get_name(): string {
		return __( 'Remove deprecated <font> tags', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Remove deprecated <font> tags, keeping their text content. Any color/size/face styling is dropped. Tags inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'critical';
	}

	public function get_auto_fixable(): string {
		return 'partial';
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

	public function fix( string $content, array $opts = array() ): ?string {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		// Loop to unwrap any nested <font> tags.
		do {
			$prev   = $masked;
			$masked = preg_replace( self::PATTERN, '$2', $masked );
			if ( null === $masked ) {
				return null;
			}
		} while ( $masked !== $prev );

		return CCK_Content_Helper::unmask( $masked, $map );
	}
}
