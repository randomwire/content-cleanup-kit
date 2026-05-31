<?php
/**
 * Content Cleanup Kit — Rule: <a name="…"> anchors.
 *
 * The name attribute on anchors is deprecated; id is the modern jump target.
 * The fix converts name to id on the same anchor (or drops name when an id is
 * already present). Partial: it converts in place rather than relocating the id
 * onto a following heading, which would require structural analysis.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Anchor_Name extends CCK_Rule {

	const PATTERN = '/<a\b([^>]*)>/i';
	// name="…" not preceded by - or word char (so "data-name" doesn't match).
	const NAME_ATTR = '/(?<![-\w])name=(["\'])([^"\']*)\1/i';

	public function get_id(): string {
		return 'structural-anchor-name';
	}

	public function get_name(): string {
		return __( 'Deprecated <a name> anchors', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Convert the deprecated name attribute on anchors to id. Anchors inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'warning';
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
			if ( preg_match( self::NAME_ATTR, $m[1] ) ) {
				$found[] = array( 'sample' => CCK_Content_Helper::sample( $m[0] ) );
			}
		}
		return $found;
	}

	public function fix( string $content, array $opts = array() ): ?string {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		$fixed = preg_replace_callback(
			self::PATTERN,
			function ( $m ) {
				$attrs = $m[1];
				if ( ! preg_match( self::NAME_ATTR, $attrs ) ) {
					return $m[0];
				}

				if ( preg_match( '/(?<![-\w])id=(["\'])/i', $attrs ) ) {
					// Already has an id — just drop the redundant name.
					$attrs = preg_replace( '/\s*(?<![-\w])name=(["\'])[^"\']*\1/i', '', $attrs );
				} else {
					$attrs = preg_replace( self::NAME_ATTR, 'id=$1$2$1', $attrs );
				}

				return '<a' . $attrs . '>';
			},
			$masked
		);

		return ( null === $fixed ) ? null : CCK_Content_Helper::unmask( $fixed, $map );
	}
}
