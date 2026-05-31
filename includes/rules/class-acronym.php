<?php
/**
 * Content Cleanup Kit — Rule: <acronym> → <abbr>.
 *
 * <acronym> is deprecated in HTML5. <abbr> is the replacement; the swap
 * preserves the opening tag's attributes, so any title="" is carried over.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Rule_Acronym extends CCK_Rule_Tag_Swap {

	protected function from_tag(): string {
		return 'acronym';
	}

	protected function to_tag(): string {
		return 'abbr';
	}

	public function get_id(): string {
		return 'deprecated-acronym';
	}

	public function get_name(): string {
		return __( 'Convert <acronym> to <abbr>', 'content-cleanup-kit' );
	}

	public function get_description(): string {
		return __( 'Convert the deprecated <acronym> tag to <abbr>, preserving its title attribute. Tags inside <code>/<pre> are skipped.', 'content-cleanup-kit' );
	}

	public function get_severity(): string {
		return 'info';
	}
}
