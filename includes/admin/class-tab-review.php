<?php
/**
 * Content Cleanup Kit — Review Queue tab.
 *
 * The scan → review → apply workflow. Drives the shared scan-ui.js engine:
 * a batched AJAX scan produces one finding per (post, rule); each row offers a
 * before/after diff preview and an Apply action that runs the Fixer.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Tab_Review extends CCK_Tab {

	public function get_slug(): string {
		return 'review';
	}

	public function get_name(): string {
		return __( 'Scan Content', 'content-cleanup-kit' );
	}

	// How many findings the bulk apply sends per request. Grouped by post
	// server-side, so a request touches at most this many posts.
	const APPLY_BATCH = 20;

	public function register_ajax_handlers(): void {
		add_action( 'wp_ajax_cck_scan', array( $this, 'ajax_scan' ) );
		add_action( 'wp_ajax_cck_apply', array( $this, 'ajax_apply' ) );
		add_action( 'wp_ajax_cck_apply_batch', array( $this, 'ajax_apply_batch' ) );
		add_action( 'wp_ajax_cck_preview', array( $this, 'ajax_preview' ) );
	}

	public function enqueue_assets(): void {
		wp_enqueue_script(
			'cck-scan-ui',
			CCK_PLUGIN_URL . 'assets/js/scan-ui.js',
			array( 'cck-admin' ),
			CCK_VERSION,
			true
		);

		wp_enqueue_script(
			'cck-review',
			CCK_PLUGIN_URL . 'assets/js/review.js',
			array( 'cck-scan-ui', 'cck-modal' ),
			CCK_VERSION,
			true
		);

		wp_localize_script(
			'cck-review',
			'cckReview',
			array(
				'scanAction'       => 'cck_scan',
				'applyAction'      => 'cck_apply',
				'batchApplyAction' => 'cck_apply_batch',
				'previewAction'    => 'cck_preview',
				'batchSize'        => CCK_Scanner::BATCH_SIZE,
				'applyBatch'       => self::APPLY_BATCH,
			)
		);
	}

	public function render(): void {
		$scanner = new CCK_Scanner();
		$total   = $scanner->get_total();
		?>
		<div class="cck-panel cck-scan-config" id="cck-review-config">
			<h2 class="cck-panel-title"><?php esc_html_e( 'Scan Content', 'content-cleanup-kit' ); ?></h2>
			<p class="cck-panel-description description">
				<?php esc_html_e( 'Scan your content for issues, preview each fix as a diff, then apply per row or in bulk. Each fix saves a restorable WordPress revision.', 'content-cleanup-kit' ); ?>
			</p>
			<p class="cck-panel-status">
				<?php
				printf(
					/* translators: %s: number of posts */
					esc_html__( '%s post(s) in scope (adjust in Settings).', 'content-cleanup-kit' ),
					'<strong>' . esc_html( number_format_i18n( $total ) ) . '</strong>'
				);
				?>
			</p>
			<?php if ( $total > 0 ) : ?>
				<p>
					<button type="button" id="cck-review-scan" class="button button-primary" data-total="<?php echo (int) $total; ?>">
						<?php esc_html_e( 'Run Scan', 'content-cleanup-kit' ); ?>
					</button>
				</p>
			<?php else : ?>
				<p><em><?php esc_html_e( 'No posts in scope. Check the Settings tab.', 'content-cleanup-kit' ); ?></em></p>
			<?php endif; ?>
		</div>

		<div class="cck-panel cck-scan-progress" id="cck-review-progress"></div>
		<div class="cck-panel cck-scan-results" id="cck-review-results"></div>
		<?php
	}

	/**
	 * Scan one batch of posts.
	 */
	public function ajax_scan(): void {
		check_ajax_referer( CCK_Admin_Page::NONCE_ACTION, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'content-cleanup-kit' ) ), 403 );
		}

		$scanner     = new CCK_Scanner();
		$offset      = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
		$known_total = isset( $_POST['total'] ) ? absint( $_POST['total'] ) : 0;
		$total       = ( 0 === $known_total ) ? $scanner->get_total() : $known_total;

		$findings    = $scanner->scan_batch( $offset, CCK_Scanner::BATCH_SIZE );
		$batch_count = min( CCK_Scanner::BATCH_SIZE, max( 0, $total - $offset ) );
		$processed   = $offset + $batch_count;
		$done        = $processed >= $total;

		wp_send_json_success(
			array(
				'items'     => $findings,
				'offset'    => $processed,
				'total'     => $total,
				'done'      => $done,
				'progress'  => array( 'posts_scanned' => $processed ),
				'log_lines' => array(),
			)
		);
	}

	/**
	 * Apply a finding's rule to its post.
	 */
	public function ajax_apply(): void {
		check_ajax_referer( CCK_Admin_Page::NONCE_ACTION, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'content-cleanup-kit' ) ), 403 );
		}

		$post_id  = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$rule_ids = isset( $_POST['rule_ids'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['rule_ids'] ) ) : array();

		if ( ! $post_id || empty( $rule_ids ) ) {
			wp_send_json_error( array( 'message' => __( 'Missing required parameters.', 'content-cleanup-kit' ) ) );
		}

		$result = ( new CCK_Fixer() )->apply( $post_id, $rule_ids );
		if ( empty( $result['success'] ) ) {
			wp_send_json_error( $result );
		}
		wp_send_json_success( $result );
	}

	/**
	 * Apply a batch of findings in one request.
	 *
	 * Accepts `pairs`: a JSON array of [ post_id, rule_id ] tuples. Findings are
	 * grouped by post so each post is updated once (one revision), and a result
	 * is returned per "post_id-rule_id" key so the client can update each row.
	 */
	public function ajax_apply_batch(): void {
		check_ajax_referer( CCK_Admin_Page::NONCE_ACTION, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'content-cleanup-kit' ) ), 403 );
		}

		$raw   = isset( $_POST['pairs'] ) ? json_decode( wp_unslash( $_POST['pairs'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$pairs = is_array( $raw ) ? $raw : array();

		// Group rule ids by post id.
		$by_post = array();
		foreach ( $pairs as $pair ) {
			if ( ! is_array( $pair ) || count( $pair ) < 2 ) {
				continue;
			}
			$post_id = absint( $pair[0] );
			$rule_id = sanitize_key( $pair[1] );
			if ( $post_id && '' !== $rule_id ) {
				$by_post[ $post_id ][] = $rule_id;
			}
		}

		$fixer   = new CCK_Fixer();
		$results = array();
		foreach ( $by_post as $post_id => $rule_ids ) {
			$rule_ids = array_values( array_unique( $rule_ids ) );
			$result   = $fixer->apply( $post_id, $rule_ids );
			$success  = ! empty( $result['success'] );
			$message  = $result['message'] ?? '';
			foreach ( $rule_ids as $rule_id ) {
				$results[ $post_id . '-' . $rule_id ] = array(
					'success' => $success,
					'message' => $message,
				);
			}
		}

		wp_send_json_success( array( 'results' => $results ) );
	}

	/**
	 * Return a before/after diff for a finding.
	 */
	public function ajax_preview(): void {
		check_ajax_referer( CCK_Admin_Page::NONCE_ACTION, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'content-cleanup-kit' ) ), 403 );
		}

		$post_id  = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$rule_ids = isset( $_POST['rule_ids'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['rule_ids'] ) ) : array();

		if ( ! $post_id || empty( $rule_ids ) ) {
			wp_send_json_error( array( 'message' => __( 'Missing required parameters.', 'content-cleanup-kit' ) ) );
		}

		$result = ( new CCK_Fixer() )->preview( $post_id, $rule_ids );
		if ( empty( $result['success'] ) ) {
			wp_send_json_error( $result );
		}
		wp_send_json_success( $result );
	}
}
