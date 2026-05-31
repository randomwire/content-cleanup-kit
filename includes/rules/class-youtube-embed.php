<?php
/**
 * Content Cleanup Kit — Rule: legacy YouTube embeds.
 *
 * Modernises pre-Gutenberg YouTube embeds:
 *  - [youtube …] shortcodes (various forms) → a standard responsive iframe.
 *  - existing YouTube <iframe>s → https, drop the obsolete wmode parameter, and
 *    add loading="lazy".
 *
 * Partial: shortcode forms whose video id can't be parsed are left untouched.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Youtube_Embed extends CCK_Rule {

	const SHORTCODE = '/\[youtube[\s=]([^\]]*)\]/i';
	const IFRAME    = '/<iframe\b([^>]*)>/i';

	public function get_id(): string {
		return 'external-youtube-embed';
	}

	public function get_name(): string {
		return __( 'Legacy YouTube embeds', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Convert old [youtube] shortcodes to iframes and modernise YouTube iframes (https, drop wmode, lazy-load). Embeds inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'info';
	}

	public function get_auto_fixable(): string {
		return 'partial';
	}

	/**
	 * Pull an 11-character YouTube video id out of a URL, id="…", or bare id.
	 */
	private function video_id( string $arg ): ?string {
		if ( preg_match( '/id=["\']?([A-Za-z0-9_-]{11})/i', $arg, $m ) ) {
			return $m[1];
		}
		if ( preg_match( '#(?:v=|youtu\.be/|embed/|/v/)([A-Za-z0-9_-]{11})#i', $arg, $m ) ) {
			return $m[1];
		}
		$bare = trim( $arg, " \t\"'=" );
		if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $bare ) ) {
			return $bare;
		}
		return null;
	}

	/**
	 * A modern responsive YouTube iframe for the given id.
	 */
	private function iframe_for( string $id ): string {
		return '<iframe width="560" height="315" src="https://www.youtube.com/embed/' . $id . '"'
			. ' title="YouTube video player" frameborder="0" loading="lazy"'
			. ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"'
			. ' allowfullscreen></iframe>';
	}

	/**
	 * Whether an iframe attribute string points at YouTube.
	 */
	private function is_youtube( string $attrs ): bool {
		return false !== stripos( $attrs, 'youtube.com' ) || false !== stripos( $attrs, 'youtu.be' );
	}

	/**
	 * Whether a YouTube iframe is stale (http, has wmode, or lacks lazy-loading).
	 */
	private function iframe_is_stale( string $attrs ): bool {
		return (bool) preg_match( '/src=["\']http:\/\//i', $attrs )
			|| (bool) preg_match( '/[?&]wmode=/i', $attrs )
			|| ! preg_match( '/\bloading=/i', $attrs );
	}

	public function detect( string $content, WP_Post $post ): array {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );
		$found  = array();

		if ( preg_match_all( self::SHORTCODE, $masked, $sc, PREG_SET_ORDER ) ) {
			foreach ( $sc as $m ) {
				$found[] = array( 'sample' => CCK_Content_Helper::sample( $m[0] ) );
			}
		}

		if ( preg_match_all( self::IFRAME, $masked, $ifr, PREG_SET_ORDER ) ) {
			foreach ( $ifr as $m ) {
				if ( $this->is_youtube( $m[1] ) && $this->iframe_is_stale( $m[1] ) ) {
					$found[] = array( 'sample' => CCK_Content_Helper::sample( $m[0] ) );
				}
			}
		}

		return $found;
	}

	public function fix( string $content, array $opts = array() ): ?string {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		// 1. Shortcodes → iframes (only when the id parses).
		$masked = preg_replace_callback(
			self::SHORTCODE,
			function ( $m ) {
				$id = $this->video_id( $m[1] );
				return $id ? $this->iframe_for( $id ) : $m[0];
			},
			$masked
		);
		if ( null === $masked ) {
			return null;
		}

		// 2. Modernise existing YouTube iframes.
		$masked = preg_replace_callback(
			self::IFRAME,
			function ( $m ) {
				$attrs = $m[1];
				if ( ! $this->is_youtube( $attrs ) ) {
					return $m[0];
				}
				$attrs = preg_replace( '/(src=["\'])http:\/\//i', '$1https://', $attrs );
				$attrs = preg_replace( '/[?&]wmode=[^&"\'\s]*/i', '', $attrs );
				if ( ! preg_match( '/\bloading=/i', $attrs ) ) {
					$attrs = rtrim( $attrs ) . ' loading="lazy"';
				}
				return '<iframe' . $attrs . '>';
			},
			$masked
		);
		if ( null === $masked ) {
			return null;
		}

		return CCK_Content_Helper::unmask( $masked, $map );
	}
}
