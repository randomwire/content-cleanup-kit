<?php
/**
 * Content Cleanup Kit — Rule: insecure http:// links to your own domain.
 *
 * Internal links using http:// rather than https:// are upgraded in place. Only
 * links to this site's host are touched; external http links are left alone
 * (they may not support HTTPS).
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Link_Http_Internal extends CCK_Rule {

	public function get_id(): string {
		return 'link-http-internal';
	}

	public function get_name(): string {
		return __( 'Insecure http:// internal links', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Upgrade http:// links pointing at your own domain to https://. External links are not changed.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'warning';
	}

	public function get_auto_fixable(): string {
		return 'yes';
	}

	/**
	 * Match href="http://(www.)?ourhost…" — capturing the quote ($1) and the
	 * remainder after the scheme ($2).
	 */
	private function pattern(): ?string {
		$host = CCK_Content_Helper::site_host();
		if ( '' === $host ) {
			return null;
		}
		$host = preg_quote( $host, '/' );
		return '/(href=)(["\'])http:\/\/((?:www\.)?' . $host . '[^"\']*)\2/i';
	}

	public function detect( string $content, WP_Post $post ): array {
		$pattern = $this->pattern();
		if ( null === $pattern ) {
			return array();
		}

		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		if ( ! preg_match_all( $pattern, $masked, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$found = array();
		foreach ( $matches as $m ) {
			$found[] = array( 'sample' => CCK_Content_Helper::sample( $m[0] ) );
		}
		return $found;
	}

	public function fix( string $content, array $opts = array() ): ?string {
		$pattern = $this->pattern();
		if ( null === $pattern ) {
			return null;
		}

		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );
		$fixed  = preg_replace( $pattern, '$1$2https://$3$2', $masked );

		return ( null === $fixed ) ? null : CCK_Content_Helper::unmask( $fixed, $map );
	}
}
