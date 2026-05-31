<?php
/**
 * Content Cleanup Kit — Rule: images missing alt text.
 *
 * <img> tags with no alt attribute (or an empty one) are inaccessible to
 * screen-reader users. Flagged for manual review — appropriate alt text can't
 * be generated automatically. (Note: an intentionally empty alt="" marks a
 * decorative image, so review each before adding text.)
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Img_Alt extends CCK_Rule {

	const IMG = '/<img\b[^>]*>/i';

	public function get_id(): string {
		return 'a11y-img-alt';
	}

	public function get_name(): string {
		return __( 'Images without alt text', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Flag <img> tags with a missing or empty alt attribute for review. Images inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'warning';
	}

	public function get_auto_fixable(): string {
		return 'no';
	}

	public function detect( string $content, WP_Post $post ): array {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		if ( ! preg_match_all( self::IMG, $masked, $matches ) ) {
			return array();
		}

		$found = array();
		foreach ( $matches[0] as $tag ) {
			$has_alt = preg_match( '/\balt\s*=\s*(["\'])(.*?)\1/is', $tag, $am );
			if ( ! $has_alt || '' === trim( (string) ( $am[2] ?? '' ) ) ) {
				$found[] = array( 'sample' => CCK_Content_Helper::sample( $tag ) );
			}
		}
		return $found;
	}
}
