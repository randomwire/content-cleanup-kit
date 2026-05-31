<?php
/**
 * Content Cleanup Kit — Scanner.
 *
 * Walks the selected posts in batches and runs every enabled rule's detect()
 * over each post's content, producing one "finding" per (post, rule) pair for
 * the review queue. Read-only — never mutates content.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Scanner {

	const BATCH_SIZE = 50;

	/**
	 * Shared WP_Query args describing the posts in scope (from settings).
	 *
	 * @return array<string,mixed>
	 */
	protected function query_args(): array {
		$args = array(
			'post_type'        => CCK_Settings::get_post_types(),
			'post_status'      => CCK_Settings::get_post_statuses(),
			'fields'           => 'ids',
			'orderby'          => 'ID',
			'order'            => 'ASC',
			'suppress_filters' => false,
			'no_found_rows'    => true,
		);

		$excluded = CCK_Settings::get_excluded_post_ids();
		if ( $excluded ) {
			$args['post__not_in'] = $excluded;
		}

		return $args;
	}

	/**
	 * Total number of posts in scope.
	 */
	public function get_total(): int {
		$ids = get_posts(
			array_merge(
				$this->query_args(),
				array( 'posts_per_page' => -1 )
			)
		);
		return is_array( $ids ) ? count( $ids ) : 0;
	}

	/**
	 * Scan one batch of posts.
	 *
	 * @param int $offset Zero-based post offset.
	 * @param int $limit  Batch size.
	 * @return array<int,array<string,mixed>> Findings for scan-ui.
	 */
	public function scan_batch( int $offset, int $limit ): array {
		$post_ids = get_posts(
			array_merge(
				$this->query_args(),
				array(
					'posts_per_page' => $limit,
					'offset'         => $offset,
				)
			)
		);

		$rules    = CCK_Rules::enabled();
		$findings = array();

		foreach ( $post_ids as $post_id ) {
			$post = get_post( $post_id );
			if ( ! $post instanceof WP_Post ) {
				continue;
			}

			foreach ( $rules as $rule ) {
				$matches = $rule->detect( (string) $post->post_content, $post );
				if ( empty( $matches ) ) {
					continue;
				}

				$findings[] = array(
					'id'           => $post_id . '-' . $rule->get_id(),
					'post_id'      => $post_id,
					// Decode entities (wptexturize on the_title turns … and ' into
					// &#8230;/&#8217;) so the JS layer can escape real characters.
					'post_title'   => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
					'edit_link'    => get_edit_post_link( $post_id, 'raw' ),
					'view_link'    => get_permalink( $post_id ),
					'rule_id'      => $rule->get_id(),
					// Raw name (may contain literal <b>/<strong> etc.); the JS layer
					// escapes it. Do NOT strip tags here — that would delete the tag
					// names from the rule label.
					'rule_name'    => $rule->get_name(),
					'severity'     => $rule->get_severity(),
					'auto_fixable' => $rule->get_auto_fixable(),
					'requires_review' => $rule->requires_review(),
					'count'        => count( $matches ),
					'sample'       => $matches[0]['sample'] ?? '',
				);
			}
		}

		return $findings;
	}
}
