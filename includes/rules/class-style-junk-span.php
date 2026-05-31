<?php
/**
 * Content Cleanup Kit — Rule: junk copy-paste spans.
 *
 * Spans whose style is nothing but layout-reset noise from pasting out of a
 * word processor or another site — box-sizing: border-box; margin: 0; padding:
 * 0 and the like. They have no visual effect, so the <span> wrapper is stripped
 * and its content kept.
 *
 * Generalises sample-scripts/box-convert.php: a span is junk only if EVERY
 * style declaration is in the known-noise set.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Style_Junk_Span extends CCK_Rule {

	// Span carrying a style attribute; $1 = quote, $2 = style, $3 = content.
	const PATTERN = '/<span\s+style=(["\'])(.*?)\1\s*>([\s\S]*?)<\/span>/i';

	// Declarations that carry no meaningful styling (normalised, no spaces).
	const NOISE = array(
		'box-sizing:border-box',
		'margin:0',
		'margin:0px',
		'margin:0em',
		'padding:0',
		'padding:0px',
		'padding:0em',
	);

	public function get_id(): string {
		return 'style-junk-span';
	}

	public function get_name(): string {
		return __( 'Junk copy-paste spans', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Strip <span> wrappers whose only styling is layout-reset noise (box-sizing/margin/padding), keeping their content. Spans inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'warning';
	}

	public function get_auto_fixable(): string {
		return 'yes';
	}

	/**
	 * True when every declaration in the style string is layout-reset noise.
	 */
	private function is_noise( string $style ): bool {
		$decls = array_filter( array_map( 'trim', explode( ';', $style ) ) );
		if ( empty( $decls ) ) {
			return false;
		}
		foreach ( $decls as $decl ) {
			$normalised = strtolower( preg_replace( '/\s+/', '', $decl ) );
			if ( ! in_array( $normalised, self::NOISE, true ) ) {
				return false;
			}
		}
		return true;
	}

	public function detect( string $content, WP_Post $post ): array {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		if ( ! preg_match_all( self::PATTERN, $masked, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$found = array();
		foreach ( $matches as $m ) {
			if ( $this->is_noise( $m[2] ) ) {
				$found[] = array( 'sample' => CCK_Content_Helper::sample( $m[0] ) );
			}
		}
		return $found;
	}

	public function fix( string $content, array $opts = array() ): ?string {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		// Loop to unwrap nested junk spans.
		do {
			$prev   = $masked;
			$masked = preg_replace_callback(
				self::PATTERN,
				function ( $m ) {
					return $this->is_noise( $m[2] ) ? $m[3] : $m[0];
				},
				$masked
			);
			if ( null === $masked ) {
				return null;
			}
		} while ( $masked !== $prev );

		return CCK_Content_Helper::unmask( $masked, $map );
	}
}
