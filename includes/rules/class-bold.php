<?php
/**
 * Content Cleanup Kit — Rule: <b> → <strong>.
 *
 * <b> is presentational with no semantic meaning; <strong> indicates
 * importance and is preferred for accessibility and SEO. In blog content,
 * <b> almost always implies importance, making this a safe auto-conversion.
 *
 * Ported from sample-scripts/bold-convert.php, with <code>/<pre> exclusion.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Bold extends CCK_Rule {

	/**
	 * Matches <b> … </b>, preserving any attributes on the opening tag.
	 */
	const PATTERN = '/<b(\s[^>]*)?>([\s\S]*?)<\/b>/i';

	public function get_id(): string {
		return 'deprecated-bold';
	}

	public function get_name(): string {
		return __( '<b> → <strong>', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Convert presentational <b> tags to semantic <strong>. Tags inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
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
		$fixed  = preg_replace( self::PATTERN, '<strong$1>$2</strong>', $masked );

		if ( null === $fixed ) {
			return null; // regex error — leave content untouched.
		}

		return CCK_Content_Helper::unmask( $fixed, $map );
	}
}
