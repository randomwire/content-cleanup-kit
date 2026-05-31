<?php
/**
 * Content Cleanup Kit — Rule: tables without headers.
 *
 * Data tables with no <thead>/<th> header row, or whose <th> cells lack a
 * scope attribute, are hard to navigate with a screen reader. Flagged for
 * manual review — adding the right headers depends on the table's meaning.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Table_Headers extends CCK_Rule {

	const TABLE = '/<table\b[^>]*>([\s\S]*?)<\/table>/i';

	public function get_id(): string {
		return 'a11y-table-headers';
	}

	public function get_name(): string {
		return __( 'Tables without headers', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Flag tables that have no header row, or whose <th> cells lack a scope attribute, for review. Tables inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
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

		if ( ! preg_match_all( self::TABLE, $masked, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$found = array();
		foreach ( $matches as $m ) {
			$inner   = $m[1];
			$has_th  = (bool) preg_match( '/<th\b/i', $inner );

			if ( ! $has_th ) {
				$found[] = array( 'sample' => __( 'Table has no header cells (<th>)', 'content-cleanup-kit' ) );
			} elseif ( ! preg_match( '/<th\b[^>]*\bscope=/i', $inner ) ) {
				$found[] = array( 'sample' => __( 'Table <th> cells have no scope attribute', 'content-cleanup-kit' ) );
			}
		}
		return $found;
	}
}
