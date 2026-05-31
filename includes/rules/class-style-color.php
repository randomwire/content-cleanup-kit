<?php
/**
 * Content Cleanup Kit — Rule: arbitrary inline colour.
 *
 * Inline style="color: …" doesn't respond to theme changes or dark mode. By
 * default the fix strips the colour declaration (keeping any other styles and
 * dropping the style attribute if it empties out); set the rule to "review
 * only" in Settings to flag without changing anything. Excludes background-color.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Style_Color extends CCK_Rule {

	// A style attribute that contains a "color:" declaration (not background-color).
	const DETECT = '/style=(["\'])[^"\']*(?<![-\w])color\s*:[^"\']*\1/i';

	// Any element bearing a style attribute: $1 = leading space, $2 = quote, $3 = style.
	const STYLE_ATTR = '/(\s)style=(["\'])([^"\']*)\2/i';

	public function get_id(): string {
		return 'style-color';
	}

	public function get_name(): string {
		return __( 'Arbitrary inline colours', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Inline style="color:…" ignores theme palettes and dark mode. Strips the colour by default (background-color is left alone); switch to review-only below to just flag it. Elements inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'info';
	}

	public function get_options_schema(): array {
		return array(
			'strategy' => array(
				'label'   => __( 'Action', 'content-cleanup-kit' ),
				'type'    => 'select',
				'default' => 'strip',
				'choices' => array(
					'strip'  => __( 'Strip the colour', 'content-cleanup-kit' ),
					'review' => __( 'Flag for review only', 'content-cleanup-kit' ),
				),
			),
		);
	}

	/**
	 * Current fix strategy ('strip' or 'review').
	 */
	private function strategy(): string {
		$opts = class_exists( 'CCK_Settings' ) ? CCK_Settings::get_rule_options( $this->get_id() ) : array();
		return ( ( $opts['strategy'] ?? 'strip' ) === 'review' ) ? 'review' : 'strip';
	}

	public function get_auto_fixable(): string {
		return 'strip' === $this->strategy() ? 'yes' : 'no';
	}

	public function detect( string $content, WP_Post $post ): array {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		if ( ! preg_match_all( self::DETECT, $masked, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$found = array();
		foreach ( $matches as $m ) {
			$found[] = array( 'sample' => CCK_Content_Helper::sample( $m[0] ) );
		}
		return $found;
	}

	public function fix( string $content, array $opts = array() ): ?string {
		$strategy = ( ( $opts['strategy'] ?? $this->strategy() ) === 'review' ) ? 'review' : 'strip';
		if ( 'strip' !== $strategy ) {
			return null; // Review-only: no automatic change.
		}

		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		$fixed = preg_replace_callback(
			self::STYLE_ATTR,
			function ( $m ) {
				$decls = array_filter( array_map( 'trim', explode( ';', $m[3] ) ) );
				$kept  = array();
				foreach ( $decls as $decl ) {
					// Keep everything except a bare "color:" (background-color etc. stay).
					if ( ! preg_match( '/^color\s*:/i', $decl ) ) {
						$kept[] = $decl;
					}
				}

				if ( count( $kept ) === count( $decls ) ) {
					return $m[0]; // No colour declaration here.
				}
				if ( empty( $kept ) ) {
					return ''; // Style held only colour(s) — drop the attribute and its leading space.
				}
				return $m[1] . 'style=' . $m[2] . implode( '; ', $kept ) . $m[2];
			},
			$masked
		);

		return ( null === $fixed ) ? null : CCK_Content_Helper::unmask( $fixed, $map );
	}
}
