<?php
/**
 * Content Cleanup Kit — Rule: <strong>/<b> inside headings.
 *
 * Headings are already bold by convention and semantically important; wrapping
 * their content in <strong>/<b> is redundant and can affect screen-reader
 * behaviour. The fix strips those tags from inside h1–h6, keeping the content.
 *
 * Ported from sample-scripts/heading-convert.php.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Heading_Strong extends CCK_Rule {

	const HEADING = '/<h([1-6])(\s[^>]*)?>([\s\S]*?)<\/h\1>/i';
	const INNER   = '/<\/?(?:strong|b)(\s[^>]*)?>/i';

	public function get_id(): string {
		return 'heading-strong';
	}

	public function get_name(): string {
		return __( '<strong> inside headings', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Strip redundant <strong>/<b> tags from inside h1–h6, preserving the heading text. Headings inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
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

		if ( ! preg_match_all( self::HEADING, $masked, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$found = array();
		foreach ( $matches as $m ) {
			if ( preg_match( '/<(?:strong|b)(\s[^>]*)?>/i', $m[3] ) ) {
				$found[] = array( 'sample' => CCK_Content_Helper::sample( $m[0] ) );
			}
		}
		return $found;
	}

	public function fix( string $content, array $opts = array() ): ?string {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		$fixed = preg_replace_callback(
			self::HEADING,
			function ( $m ) {
				$inner = preg_replace( self::INNER, '', $m[3] );
				return '<h' . $m[1] . ( $m[2] ?? '' ) . '>' . $inner . '</h' . $m[1] . '>';
			},
			$masked
		);

		return ( null === $fixed ) ? null : CCK_Content_Helper::unmask( $fixed, $map );
	}
}
