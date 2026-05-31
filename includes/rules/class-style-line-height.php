<?php
/**
 * Content Cleanup Kit — Rule: line-height on inline elements.
 *
 * line-height set on inline elements (<strong>, <a>, <span>, …) is usually a
 * residue of old editor behaviour with negligible visual effect — line-height
 * belongs at the block level. The declaration is stripped; if the style
 * attribute empties out, it is removed entirely.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Style_Line_Height extends CCK_Rule {

	// Inline opening tag: $1 = tag, $2 = attribute string.
	const PATTERN = '/<(a|span|strong|em|b|i|small|abbr|sub|sup|mark|ins|del|q|cite)\b([^>]*)>/i';

	public function get_id(): string {
		return 'style-line-height';
	}

	public function get_name(): string {
		return __( 'line-height on inline elements', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Remove inline line-height styling from elements like <strong> and <a>, where it has no useful effect. Elements inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'warning';
	}

	public function get_auto_fixable(): string {
		return 'yes';
	}

	/**
	 * Whether an attribute string has a style with a line-height declaration.
	 */
	private function has_line_height( string $attrs ): bool {
		return (bool) preg_match( '/style=(["\'])[^"\']*line-height\s*:[^"\']*\1/i', $attrs );
	}

	public function detect( string $content, WP_Post $post ): array {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		if ( ! preg_match_all( self::PATTERN, $masked, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$found = array();
		foreach ( $matches as $m ) {
			if ( $this->has_line_height( $m[2] ) ) {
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
				$tag   = $m[1];
				$attrs = $m[2];

				if ( ! preg_match( '/style=(["\'])([^"\']*)\1/i', $attrs, $sm ) ) {
					return $m[0];
				}
				if ( false === stripos( $sm[2], 'line-height' ) ) {
					return $m[0];
				}

				$new_style = preg_replace( '/\s*line-height\s*:[^;]*;?/i', '', $sm[2] );
				$new_style = trim( $new_style, " \t;" );

				if ( '' === $new_style ) {
					$attrs = str_replace( $sm[0], '', $attrs );
				} else {
					$attrs = str_replace( $sm[0], 'style=' . $sm[1] . $new_style . $sm[1], $attrs );
				}

				// Tidy whitespace left behind.
				$attrs = preg_replace( '/\s{2,}/', ' ', $attrs );
				$attrs = rtrim( $attrs );

				return '<' . $tag . $attrs . '>';
			},
			$masked
		);

		return ( null === $fixed ) ? null : CCK_Content_Helper::unmask( $fixed, $map );
	}
}
