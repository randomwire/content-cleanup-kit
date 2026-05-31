<?php
/**
 * Content Cleanup Kit — Rule: <center> tags.
 *
 * <center> is deprecated. The fix replaces it with a <div> carrying
 * style="text-align:center", preserving the visual result while removing the
 * obsolete element.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Center extends CCK_Rule {

	const PATTERN = '/<center(\s[^>]*)?>([\s\S]*?)<\/center>/i';

	public function get_id(): string {
		return 'deprecated-center';
	}

	public function get_name(): string {
		return __( 'Replace deprecated <center> tags', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Replace deprecated <center> with <div style="text-align:center">. Tags inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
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

		do {
			$prev   = $masked;
			$masked = preg_replace( self::PATTERN, '<div style="text-align:center">$2</div>', $masked );
			if ( null === $masked ) {
				return null;
			}
		} while ( $masked !== $prev );

		return CCK_Content_Helper::unmask( $masked, $map );
	}
}
