<?php
/**
 * Content Cleanup Kit — Rule: <i> → <em>.
 *
 * <i> is presentational; <em> indicates stress emphasis. Legacy blog content
 * that uses <i> almost always intends emphasis. (HTML5 re-specifies <i> for
 * idiomatic text, but <em> is correct for the vast majority of old usage.)
 *
 * Ported from sample-scripts/italic-convert.php, with <code>/<pre> exclusion.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Italic extends CCK_Rule_Tag_Swap {

	protected function from_tag(): string {
		return 'i';
	}

	protected function to_tag(): string {
		return 'em';
	}

	public function get_id(): string {
		return 'deprecated-italic';
	}

	public function get_name(): string {
		return __( 'Convert <i> to <em>', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Convert presentational <i> tags to semantic <em>. Tags inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'warning';
	}
}
