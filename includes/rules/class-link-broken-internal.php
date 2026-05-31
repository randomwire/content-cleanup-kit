<?php
/**
 * Content Cleanup Kit — Rule: broken internal links.
 *
 * Internal links pointing at a path that resolves to no post, page, or term.
 * Verified against the database (not via HTTP requests). Review-only — the
 * correct fix (repoint or remove) depends on intent.
 *
 * Ported from sample-scripts/broken-links.php.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Link_Broken_Internal extends CCK_Rule {

	public function get_id(): string {
		return 'link-broken-internal';
	}

	public function get_name(): string {
		return __( 'Broken internal links', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Flag internal links whose path no longer resolves to a post, page, or term. Checked against the database. Review and fix by hand.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'critical';
	}

	public function get_auto_fixable(): string {
		return 'no';
	}

	public function detect( string $content, WP_Post $post ): array {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		$host    = preg_quote( CCK_Content_Helper::site_host(), '/' );
		$home     = rtrim( (string) home_url(), '/' );
		$home_q   = preg_quote( $home, '/' );

		// href="[https://ourhost]/path" — capture the root-relative path.
		$pattern = '/href=["\'](?:' . $home_q . '|https?:\/\/(?:www\.)?' . $host . ')?(\/[^"\'#?]*)/i';

		if ( ! preg_match_all( $pattern, $masked, $matches ) ) {
			return array();
		}

		$seen  = array();
		$found = array();
		foreach ( $matches[1] as $path ) {
			$slug = trim( $path, '/' );
			if ( '' === $slug || isset( $seen[ $slug ] ) ) {
				continue;
			}
			$seen[ $slug ] = true;

			if ( ! $this->slug_exists( $slug ) ) {
				$found[] = array( 'sample' => '/' . $slug );
			}
		}
		return $found;
	}

	/**
	 * Whether a root-relative slug resolves to a post/page or any public term.
	 */
	private function slug_exists( string $slug ): bool {
		$slug = trim( $slug, '/' );
		if ( '' === $slug ) {
			return true;
		}

		if ( get_page_by_path( $slug, OBJECT, array( 'post', 'page' ) ) ) {
			return true;
		}

		// For nested paths, term checks use the final segment.
		$parts = explode( '/', $slug );
		$last  = end( $parts );

		if ( get_term_by( 'slug', $last, 'category' ) || get_term_by( 'slug', $last, 'post_tag' ) ) {
			return true;
		}

		foreach ( get_taxonomies( array( 'public' => true, '_builtin' => false ) ) as $taxonomy ) {
			if ( get_term_by( 'slug', $last, $taxonomy ) ) {
				return true;
			}
		}

		return false;
	}
}
