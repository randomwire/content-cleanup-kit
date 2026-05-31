<?php
/**
 * Content Cleanup Kit — Shared content utilities.
 *
 * The hard rule across the whole plugin: content inside <code> and <pre>
 * is never modified. Every rule masks those regions before detecting or
 * fixing, then restores them afterwards.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Content_Helper {

	/**
	 * Replace every <code>…</code> and <pre>…</pre> block with an opaque
	 * placeholder token so rule regexes can never see inside them.
	 *
	 * @param string $content Raw post content.
	 * @param array  $map     Filled with token => original-block pairs (by reference).
	 * @return string Masked content.
	 */
	public static function mask( string $content, array &$map ): string {
		return self::mask_with( $content, '#<(code|pre)\b[^>]*>[\s\S]*?</\1>#i', $map, 'CCK' );
	}

	/**
	 * Replace every HTML tag (<…>) with an opaque placeholder, so a rule that
	 * rewrites text (e.g. smart quotes) cannot corrupt attribute values. Run
	 * after mask() to also keep <code>/<pre> contents out of reach.
	 *
	 * @param string $content Content (typically already code/pre-masked).
	 * @param array  $map     Filled with token => original-tag pairs (by reference).
	 * @return string
	 */
	public static function mask_tags( string $content, array &$map ): string {
		return self::mask_with( $content, '/<[^>]+>/', $map, 'CCKT' );
	}

	/**
	 * Replace all matches of $pattern with opaque placeholder tokens.
	 *
	 * @param string $content Content to mask.
	 * @param string $pattern Regex to mask.
	 * @param array  $map     Filled with token => original pairs (by reference).
	 * @param string $prefix  Token prefix (kept distinct per mask type).
	 * @return string
	 */
	private static function mask_with( string $content, string $pattern, array &$map, string $prefix ): string {
		$map = array();
		$i   = 0;

		return (string) preg_replace_callback(
			$pattern,
			function ( $m ) use ( &$map, &$i, $prefix ) {
				// Delimit with a Unicode private-use character (U+E000), not a
				// control byte: the control-character rule strips C0 controls, so
				// a control-byte delimiter would be counted as a stray character
				// (false positive) and stripped mid-fix (corrupting the token).
				$token         = "\u{E000}{$prefix}{$i}\u{E000}";
				$map[ $token ] = $m[0];
				$i++;
				return $token;
			},
			$content
		);
	}

	/**
	 * Restore tokens replaced by mask()/mask_tags().
	 *
	 * @param string $content Masked content.
	 * @param array  $map     Token => original pairs.
	 * @return string
	 */
	public static function unmask( string $content, array $map ): string {
		return empty( $map ) ? $content : strtr( $content, $map );
	}

	/**
	 * The current site's host (lowercased, no scheme), e.g. "example.com".
	 * Used by the link rules to recognise internal URLs.
	 */
	public static function site_host(): string {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		return is_string( $host ) ? strtolower( $host ) : '';
	}

	/**
	 * Truncate a matched fragment to a short, single-line sample for display.
	 *
	 * @param string $fragment Matched HTML.
	 * @param int    $length   Max characters.
	 * @return string
	 */
	public static function sample( string $fragment, int $length = 120 ): string {
		$fragment = trim( preg_replace( '/\s+/', ' ', $fragment ) );
		if ( mb_strlen( $fragment ) > $length ) {
			$fragment = mb_substr( $fragment, 0, $length - 1 ) . '…';
		}
		return $fragment;
	}
}
