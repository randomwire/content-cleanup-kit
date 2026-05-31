<?php
/**
 * Content Cleanup Kit — Rule: skipped heading levels.
 *
 * Detects sequences where heading levels jump non-sequentially (e.g. an h2
 * followed directly by an h4). This breaks the document outline for screen
 * readers. Flagged for manual review only — the correct fix depends on the
 * intended structure.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Heading_Skip extends CCK_Rule {

	public function get_id(): string {
		return 'heading-skip';
	}

	public function get_name(): string {
		return __( 'Skipped heading levels', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Flag headings that jump more than one level (e.g. h2 → h4) for manual review. Not auto-fixed — the right structure depends on intent.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'info';
	}

	public function get_auto_fixable(): string {
		return 'no';
	}

	public function detect( string $content, WP_Post $post ): array {
		$map    = array();
		$masked = CCK_Content_Helper::mask( $content, $map );

		if ( ! preg_match_all( '/<h([1-6])\b/i', $masked, $matches ) ) {
			return array();
		}

		$levels = array_map( 'intval', $matches[1] );
		$found  = array();
		$prev   = 0;

		foreach ( $levels as $level ) {
			if ( $prev > 0 && $level > $prev + 1 ) {
				$found[] = array(
					'sample' => sprintf( 'h%d → h%d (skipped %d level(s))', $prev, $level, $level - $prev - 1 ),
				);
			}
			$prev = $level;
		}

		return $found;
	}
}
