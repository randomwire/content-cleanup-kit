<?php
/**
 * Content Cleanup Kit — Settings tab.
 *
 * Post types and statuses to scan, plus per-rule enable/disable. Submits to
 * admin-post.php and redirects back to the Settings tab with a notice.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Tab_Settings extends CCK_Tab {

	const ACTION = 'cck_save_settings';

	public function get_slug(): string {
		return 'settings';
	}

	public function get_name(): string {
		return __( 'Settings', 'content-cleanup-kit' );
	}

	public function register_ajax_handlers(): void {
		// Settings post to admin-post.php (a full request), not admin-ajax.
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_save' ) );
	}

	public function render(): void {
		$saved         = isset( $_GET['cck_saved'] ) && '1' === $_GET['cck_saved']; // phpcs:ignore WordPress.Security.NonceVerification
		$post_types    = CCK_Settings::get_post_types();
		$post_statuses = CCK_Settings::get_post_statuses();
		$excluded_ids  = CCK_Settings::get_excluded_post_ids();
		?>
		<div class="cck-panel">
			<h2 class="cck-panel-title"><?php esc_html_e( 'Settings', 'content-cleanup-kit' ); ?></h2>

			<?php if ( $saved ) : ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'Settings saved.', 'content-cleanup-kit' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
				<?php wp_nonce_field( self::ACTION ); ?>

				<h3><?php esc_html_e( 'Post types to scan', 'content-cleanup-kit' ); ?></h3>
				<?php foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) : ?>
					<?php
					if ( 'attachment' === $type->name ) {
						continue;
					}
					?>
					<label class="cck-checkbox">
						<input type="checkbox" name="post_types[]" value="<?php echo esc_attr( $type->name ); ?>"
							<?php checked( in_array( $type->name, $post_types, true ) ); ?> />
						<?php echo esc_html( $type->labels->name ); ?>
					</label><br />
				<?php endforeach; ?>

				<h3><?php esc_html_e( 'Post statuses to scan', 'content-cleanup-kit' ); ?></h3>
				<?php foreach ( array( 'publish', 'draft', 'pending', 'private', 'future' ) as $status ) : ?>
					<label class="cck-checkbox">
						<input type="checkbox" name="post_statuses[]" value="<?php echo esc_attr( $status ); ?>"
							<?php checked( in_array( $status, $post_statuses, true ) ); ?> />
						<?php echo esc_html( $status ); ?>
					</label><br />
				<?php endforeach; ?>

				<h3><?php esc_html_e( 'Excluded posts', 'content-cleanup-kit' ); ?></h3>
				<p class="description">
					<?php esc_html_e( 'Post IDs to skip in every scan (one per line, or comma/space separated).', 'content-cleanup-kit' ); ?>
				</p>
				<textarea name="excluded_post_ids" rows="3" class="large-text code" placeholder="e.g. 1121, 783"><?php echo esc_textarea( implode( ", ", $excluded_ids ) ); ?></textarea>

				<h3><?php esc_html_e( 'Rules', 'content-cleanup-kit' ); ?></h3>
				<table class="widefat striped cck-rules-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Enabled', 'content-cleanup-kit' ); ?></th>
							<th><?php esc_html_e( 'Rule', 'content-cleanup-kit' ); ?></th>
							<th><?php esc_html_e( 'Severity', 'content-cleanup-kit' ); ?></th>
							<th><?php esc_html_e( 'Auto-fixable', 'content-cleanup-kit' ); ?></th>
							<th><?php esc_html_e( 'Description', 'content-cleanup-kit' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( CCK_Rules::all() as $rule ) : ?>
							<tr>
								<td>
									<input type="checkbox" name="rules[]" value="<?php echo esc_attr( $rule->get_id() ); ?>"
										<?php checked( CCK_Settings::is_rule_enabled( $rule->get_id() ) ); ?> />
								</td>
								<td><strong><?php echo esc_html( $rule->get_name() ); ?></strong></td>
								<td><span class="cck-badge cck-badge-<?php echo esc_attr( $rule->get_severity() ); ?>"><?php echo esc_html( $rule->get_severity() ); ?></span></td>
								<td><?php echo esc_html( $rule->get_auto_fixable() ); ?></td>
								<td class="description">
									<?php echo esc_html( $rule->get_description() ); ?>
									<?php $this->render_rule_options( $rule ); ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<p class="submit">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Settings', 'content-cleanup-kit' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Render a rule's configurable fix options (if any) as labelled selects.
	 */
	private function render_rule_options( CCK_Rule $rule ): void {
		$schema = $rule->get_options_schema();
		if ( empty( $schema ) ) {
			return;
		}

		$current = CCK_Settings::get_rule_options( $rule->get_id() );
		echo '<div class="cck-rule-options">';
		foreach ( $schema as $key => $def ) {
			if ( ( $def['type'] ?? 'select' ) !== 'select' ) {
				continue;
			}
			$field = sprintf( 'rule_options[%s][%s]', esc_attr( $rule->get_id() ), esc_attr( $key ) );
			$value = $current[ $key ] ?? ( $def['default'] ?? '' );
			echo '<label class="cck-rule-option"><span>' . esc_html( $def['label'] ?? $key ) . ':</span> ';
			echo '<select name="' . $field . '">';
			foreach ( (array) ( $def['choices'] ?? array() ) as $choice => $choice_label ) {
				printf(
					'<option value="%s"%s>%s</option>',
					esc_attr( $choice ),
					selected( (string) $value, (string) $choice, false ),
					esc_html( $choice_label )
				);
			}
			echo '</select></label>';
		}
		echo '</div>';
	}

	/**
	 * Persist submitted settings and redirect back to the Settings tab.
	 */
	public function handle_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'content-cleanup-kit' ) );
		}
		check_admin_referer( self::ACTION );

		$post_types    = isset( $_POST['post_types'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['post_types'] ) ) : array();
		$post_statuses = isset( $_POST['post_statuses'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['post_statuses'] ) ) : array();
		$enabled       = isset( $_POST['rules'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['rules'] ) ) : array();

		// Fall back to sane defaults if a group was entirely unchecked.
		if ( empty( $post_types ) ) {
			$post_types = array( 'post' );
		}
		if ( empty( $post_statuses ) ) {
			$post_statuses = array( 'publish' );
		}

		// Excluded post IDs: accept newlines, commas, or spaces between numbers.
		$excluded_post_ids = array();
		if ( isset( $_POST['excluded_post_ids'] ) ) {
			$tokens            = preg_split( '/[\s,]+/', (string) wp_unslash( $_POST['excluded_post_ids'] ) );
			$excluded_post_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $tokens ) ) ) );
		}

		// Store explicit enable/disable per known rule.
		$rules           = array();
		$posted_options  = isset( $_POST['rule_options'] ) ? (array) wp_unslash( $_POST['rule_options'] ) : array();
		$rule_options    = array();

		foreach ( CCK_Rules::all() as $rule_id => $rule ) {
			$rules[ $rule_id ] = in_array( $rule_id, $enabled, true );

			// Validate each posted option against the rule's schema (choices only).
			$schema = $rule->get_options_schema();
			if ( empty( $schema ) ) {
				continue;
			}
			foreach ( $schema as $key => $def ) {
				$choices  = array_keys( (array) ( $def['choices'] ?? array() ) );
				$submitted = isset( $posted_options[ $rule_id ][ $key ] ) ? sanitize_text_field( $posted_options[ $rule_id ][ $key ] ) : '';
				$rule_options[ $rule_id ][ $key ] = in_array( $submitted, $choices, true ) ? $submitted : ( $def['default'] ?? '' );
			}
		}

		CCK_Settings::update(
			array(
				'post_types'        => $post_types,
				'post_statuses'     => $post_statuses,
				'rules'             => $rules,
				'rule_options'      => $rule_options,
				'excluded_post_ids' => $excluded_post_ids,
			)
		);

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'      => CCK_Admin_Page::PAGE_SLUG,
					'cck_saved' => '1',
				),
				admin_url( 'tools.php' )
			) . '#settings'
		);
		exit;
	}
}
