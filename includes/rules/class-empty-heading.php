<?php
/**
 * Content Cleanup Kit — Rule: empty headings.
 *
 * Heading tags with no content or only whitespace/&nbsp;/<br> serve no purpose
 * and clutter the document outline. The fix removes them entirely.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Empty_Heading extends CCK_Rule {

	const PATTERN = '/<h([1-6])(\s[^>]*)?>(?:\s|&nbsp;|<br\s*\/?>)*<\/h\1>/i';

	public function get_id(): string {
		return 'empty-heading';
	}

	public function get_name(): string {
		return __( 'Empty headings', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Remove heading tags (h1–h6) that contain nothing but whitespace. Headings inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'warning';
	}

	public function get_auto_fixable(): string {
		return 'yes';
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
		$fixed  = preg_replace( self::PATTERN, '', $masked );

		return ( null === $fixed ) ? null : CCK_Content_Helper::unmask( $fixed, $map );
	}
}
