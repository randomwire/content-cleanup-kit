<?php
/**
 * Content Cleanup Kit — Rule: <p><small> → small font-size class.
 *
 * The legacy "small print" pattern <p><small>…</small></p> is converted to
 * <p class="has-small-font-size">…</p>, the WordPress font-size class, merging
 * with any existing class on the paragraph.
 *
 * Ported from sample-scripts/convert-small-tags.php.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Small_Tag extends CCK_Rule {

	// <p [attrs]> <small>…</small> </p>; $1 = p attrs, $2 = inner content.
	const PATTERN = '/<p([^>]*)>\s*<small>([\s\S]*?)<\/small>\s*<\/p>/i';

	public function get_id(): string {
		return 'small-tag-paragraph';
	}

	public function get_name(): string {
		return __( '<p><small> blocks', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Convert <p><small>…</small></p> to <p class="has-small-font-size">. Blocks inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'info';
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

		$fixed = preg_replace_callback(
			self::PATTERN,
			function ( $m ) {
				$attrs = trim( $m[1] );
				$inner = $m[2];

				if ( preg_match( '/class=(["\'])([^"\']*)\1/i', $attrs, $cm ) ) {
					$new_class = trim( $cm[2] . ' has-small-font-size' );
					$attrs     = str_replace( $cm[0], 'class=' . $cm[1] . $new_class . $cm[1], $attrs );
				} else {
					$attrs = trim( 'class="has-small-font-size" ' . $attrs );
				}

				return '<p ' . trim( $attrs ) . '>' . $inner . '</p>';
			},
			$masked
		);

		return ( null === $fixed ) ? null : CCK_Content_Helper::unmask( $fixed, $map );
	}
}
