<?php
/**
 * Content Cleanup Kit — Rule: empty <div>/<span> elements.
 *
 * Attribute-less <div> or <span> tags whose content is empty or only whitespace
 * carry no meaning and are stripped. Tags with any attributes (class, id,
 * style, data-*) are left alone — they may be meaningful.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Empty_Element extends CCK_Rule {

	// <div>/<span> with NO attributes (only optional space before >), empty body.
	const PATTERN = '/<(div|span)\s*>(?:\s|&nbsp;|&#160;)*<\/\1>/i';

	public function get_id(): string {
		return 'structural-empty-element';
	}

	public function get_name(): string {
		return __( 'Empty <div>/<span> tags', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Remove empty <div>/<span> tags that have no attributes and no content. Tags inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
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

		// Loop to clear elements that become empty once an inner one is removed.
		do {
			$prev   = $masked;
			$masked = preg_replace( self::PATTERN, '', $masked );
			if ( null === $masked ) {
				return null;
			}
		} while ( $masked !== $prev );

		return CCK_Content_Helper::unmask( $masked, $map );
	}
}
