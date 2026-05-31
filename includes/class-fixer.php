<?php
/**
 * Content Cleanup Kit — Fixer.
 *
 * Applies one or more rules' fix() to a single post and saves via
 * wp_update_post(), which records a native WordPress revision — the recovery
 * path for this plugin (see SPEC §5 / the "lean on revisions" decision).
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Fixer {

	/**
	 * Apply the given auto-fixable rules to a post.
	 *
	 * Rules run in sequence over the same (progressively transformed) content,
	 * then a single wp_update_post() saves the result.
	 *
	 * @param int      $post_id  Post to fix.
	 * @param string[] $rule_ids Rule ids to apply.
	 * @param array    $opts     Optional per-rule fix options.
	 * @return array{success:bool,message?:string,applied?:string[]}
	 */
	public function apply( int $post_id, array $rule_ids, array $opts = array() ): array {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return array(
				'success' => false,
				'message' => __( 'Post not found.', 'content-cleanup-kit' ),
			);
		}

		$content = (string) $post->post_content;
		$applied = array();

		foreach ( $rule_ids as $rule_id ) {
			$rule = CCK_Rules::get( $rule_id );
			if ( ! $rule || 'no' === $rule->get_auto_fixable() ) {
				continue;
			}

			$fixed = $rule->fix( $content, CCK_Settings::get_rule_options( $rule_id ) );
			if ( null !== $fixed && $fixed !== $content ) {
				$content   = $fixed;
				$applied[] = $rule_id;
			}
		}

		if ( empty( $applied ) ) {
			return array(
				'success' => false,
				'message' => __( 'Nothing to change for this post.', 'content-cleanup-kit' ),
			);
		}

		$result = wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => $content,
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			return array(
				'success' => false,
				'message' => $result->get_error_message(),
			);
		}

		return array(
			'success' => true,
			'applied' => $applied,
		);
	}

	/**
	 * Produce a before/after diff preview for the given rules on a post,
	 * without saving anything.
	 *
	 * @param int      $post_id  Post to preview.
	 * @param string[] $rule_ids Rule ids to apply in the preview.
	 * @return array{success:bool,message?:string,diff?:string,changed?:bool}
	 */
	public function preview( int $post_id, array $rule_ids ): array {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return array(
				'success' => false,
				'message' => __( 'Post not found.', 'content-cleanup-kit' ),
			);
		}

		$before = (string) $post->post_content;
		$after  = $before;

		foreach ( $rule_ids as $rule_id ) {
			$rule = CCK_Rules::get( $rule_id );
			if ( ! $rule ) {
				continue;
			}
			$fixed = $rule->fix( $after, CCK_Settings::get_rule_options( $rule_id ) );
			if ( null !== $fixed ) {
				$after = $fixed;
			}
		}

		if ( $after === $before ) {
			return array(
				'success' => true,
				'changed' => false,
				'diff'    => '',
			);
		}

		if ( ! function_exists( 'wp_text_diff' ) ) {
			require_once ABSPATH . WPINC . '/wp-diff.php';
		}

		$diff = wp_text_diff(
			$before,
			$after,
			array(
				'title_left'  => __( 'Current', 'content-cleanup-kit' ),
				'title_right' => __( 'After fix', 'content-cleanup-kit' ),
			)
		);

		return array(
			'success' => true,
			'changed' => true,
			'diff'    => $diff,
		);
	}
}
