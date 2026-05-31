<?php
/**
 * Content Cleanup Kit — Rule: insecure http:// iframes.
 *
 * <iframe> embeds loaded over http:// are blocked as mixed content on https
 * sites. The fix upgrades the src to https://. (A domain that genuinely doesn't
 * support https will break either way; that's surfaced in the preview diff.)
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Iframe_Http extends CCK_Rule {

	const DETECT = '/<iframe\b[^>]*\bsrc=["\']http:\/\/[\s\S]*?>/i';
	const FIX    = '/(<iframe\b[^>]*\bsrc=["\'])http:\/\//i';

	public function get_id(): string {
		return 'external-iframe-http';
	}

	public function get_name(): string {
		return __( 'Insecure http:// iframes', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Upgrade <iframe> embeds loaded over http:// to https:// to avoid mixed-content blocking. Iframes inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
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
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );
		$fixed  = preg_replace( self::FIX, '$1https://', $masked );

		return ( null === $fixed ) ? null : CCK_Content_Helper::unmask( $fixed, $map );
	}
}
