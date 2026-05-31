<?php
/**
 * Content Cleanup Kit — Rule: <b> → <strong>.
 *
 * <b> is presentational with no semantic meaning; <strong> indicates
 * importance and is preferred for accessibility and SEO. In blog content,
 * <b> almost always implies importance, making this a safe auto-conversion.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Bold extends CCK_Rule_Tag_Swap {

	protected function from_tag(): string {
		return 'b';
	}

	protected function to_tag(): string {
		return 'strong';
	}

	public function get_id(): string {
		return 'deprecated-bold';
	}

	public function get_name(): string {
		return __( 'Convert <b> to <strong>', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Convert presentational <b> tags to semantic <strong>. Tags inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'warning';
	}
}
