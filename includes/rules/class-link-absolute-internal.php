<?php
/**
 * Content Cleanup Kit — Rule: absolute links to your own domain.
 *
 * Links like https://example.com/my-post/ that point at this site can be made
 * relative (/my-post/), so they survive a future domain change. Matches both
 * http and https to this host; external links are untouched.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Link_Absolute_Internal extends CCK_Rule {

	/**
	 * Match href="http(s)://(www.)?ourhost(/path)?" — $1 = quote, $2 = path.
	 */
	private function pattern(): ?string {
		$host = CCK_Content_Helper::site_host();
		if ( '' === $host ) {
			return null;
		}
		$host = preg_quote( $host, '/' );
		return '/href=(["\'])https?:\/\/(?:www\.)?' . $host . '(\/[^"\']*)?\1/i';
	}

	public function get_id(): string {
		return 'link-absolute-internal';
	}

	public function get_name(): string {
		return __( 'Absolute links to your own domain', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Convert absolute internal links to root-relative paths so they survive a domain change. Optional — disable if you prefer absolute URLs.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'info';
	}

	public function get_auto_fixable(): string {
		return 'yes';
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

		$fixed = preg_replace_callback(
			$pattern,
			function ( $m ) {
				$quote = $m[1];
				$path  = isset( $m[2] ) && '' !== $m[2] ? $m[2] : '/';
				return 'href=' . $quote . $path . $quote;
			},
			$masked
		);

		return ( null === $fixed ) ? null : CCK_Content_Helper::unmask( $fixed, $map );
	}
}
