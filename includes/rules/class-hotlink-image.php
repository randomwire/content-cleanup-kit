<?php
/**
 * Content Cleanup Kit — Rule: hotlinked external images.
 *
 * <img> tags whose src points at a third-party domain rather than this site's
 * media library are a reliability risk — the image vanishes if the remote site
 * removes it. Flagged for manual review; the eventual action (download + import
 * to the media library) requires fetching the file, so there is no auto-fix.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Hotlink_Image extends CCK_Rule {

	const PATTERN = '/<img\b[^>]*\bsrc=["\']https?:\/\/([^"\'\/?#]+)[^"\']*["\'][^>]*>/i';

	public function get_id(): string {
		return 'external-hotlink-image';
	}

	public function get_name(): string {
		return __( 'Hotlinked external images', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Flag images loaded from third-party domains for review — they break if the remote host removes them. Images inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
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

		if ( ! preg_match_all( self::PATTERN, $masked, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$host = CCK_Content_Helper::site_host();
		$found = array();
		foreach ( $matches as $m ) {
			$domain = preg_replace( '/^www\./i', '', strtolower( $m[1] ) );
			$base   = preg_replace( '/^www\./i', '', $host );
			if ( '' !== $base && $domain === $base ) {
				continue; // Local image — fine.
			}
			$found[] = array( 'sample' => CCK_Content_Helper::sample( $m[0] ) );
		}
		return $found;
	}
}
