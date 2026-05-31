<?php
/**
 * Content Cleanup Kit — Abstract rule base class.
 *
 * One rule = one kind of HTML issue. A rule knows how to DETECT its issue
 * in a post's content and (optionally) how to FIX it. The Scanner runs every
 * enabled rule's detect(); the Fixer runs selected rules' fix().
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

abstract class CCK_Rule {

	/**
	 * Stable unique id, e.g. 'deprecated-bold'. Used in AJAX payloads and settings.
	 */
	abstract public function get_id(): string;

	/**
	 * Human-readable name shown in the review queue.
	 */
	abstract public function get_name(): string;

	/**
	 * One-line description of what the rule does and why it matters.
	 */
	abstract public function get_description(): string;

	/**
	 * Severity: 'info', 'warning', or 'critical'.
	 */
	abstract public function get_severity(): string;

	/**
	 * Auto-fixable status: 'yes', 'no', or 'partial'.
	 */
	abstract public function get_auto_fixable(): string;

	/**
	 * Whether a human must review before applying. Defaults to true for any
	 * rule that isn't fully auto-fixable.
	 */
	public function requires_review(): bool {
		return 'yes' !== $this->get_auto_fixable();
	}

	/**
	 * Detect occurrences of this issue in a post's content.
	 *
	 * Implementations MUST mask <code>/<pre> via CCK_Content_Helper before
	 * matching. Returns a list of matches; each match is an associative array
	 * with at least a 'sample' key. An empty array means the post is clean.
	 *
	 * @param string  $content Post content.
	 * @param WP_Post $post    The post being scanned.
	 * @return array<int,array<string,mixed>>
	 */
	abstract public function detect( string $content, WP_Post $post ): array;

	/**
	 * Per-rule fix options exposed in Settings.
	 *
	 * Returns an associative array: option key => definition, where a definition
	 * is [ 'label' => string, 'type' => 'select', 'choices' => [ value => label ],
	 * 'default' => value ]. Empty means the rule has no configurable options.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function get_options_schema(): array {
		return array();
	}

	/**
	 * Apply the fix to a post's content and return the modified content.
	 *
	 * Returns null when the rule is not auto-fixable (review-only), or the
	 * unchanged content when there was nothing to do.
	 *
	 * @param string $content Post content.
	 * @param array  $opts    Per-rule fix options (from settings).
	 * @return string|null
	 */
	public function fix( string $content, array $opts = array() ): ?string {
		return null;
	}
}
