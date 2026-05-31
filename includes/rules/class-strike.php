<?php
/**
 * Content Cleanup Kit — Rule: <strike> → <s>.
 *
 * <strike> is deprecated; <s> is the modern equivalent for text that is no
 * longer accurate or relevant.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Strike extends CCK_Rule_Tag_Swap {

	protected function from_tag(): string {
		return 'strike';
	}

	protected function to_tag(): string {
		return 's';
	}

	public function get_id(): string {
		return 'deprecated-strike';
	}

	public function get_name(): string {
		return __( 'Convert <strike> to <s>', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Convert the deprecated <strike> tag to <s>. Tags inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'info';
	}
}
