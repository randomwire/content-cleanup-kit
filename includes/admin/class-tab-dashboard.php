<?php
/**
 * Content Cleanup Kit — Dashboard tab.
 *
 * Shows a summary of the most recent scan and links through to the Review
 * Queue. The health-score formula and per-category traffic lights described in
 * SPEC arrive in a later milestone; for now this is a lean summary.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Tab_Dashboard extends CCK_Tab {

	const LAST_SCAN_OPTION = 'cck_last_scan';

	public function get_slug(): string {
		return 'dashboard';
	}

	public function get_name(): string {
		return __( 'Dashboard', 'content-cleanup-kit' );
	}

	public function render(): void {
		$last = get_option( self::LAST_SCAN_OPTION, array() );
		$last = is_array( $last ) ? $last : array();
		?>
		<div class="cck-panel">
			<h2 class="cck-panel-title"><?php esc_html_e( 'Overview', 'content-cleanup-kit' ); ?></h2>

			<?php if ( empty( $last ) ) : ?>
				<p class="cck-panel-description description">
					<?php esc_html_e( 'No scan has run yet. Head to the Review Queue and run a scan to see what can be cleaned up.', 'content-cleanup-kit' ); ?>
				</p>
			<?php else : ?>
				<p class="cck-panel-status">
					<?php
					printf(
						/* translators: 1: number of findings, 2: number of posts, 3: human-readable time difference */
						esc_html__( 'Last scan found %1$s issue(s) across %2$s post(s), %3$s ago.', 'content-cleanup-kit' ),
						'<strong>' . esc_html( number_format_i18n( (int) ( $last['findings'] ?? 0 ) ) ) . '</strong>',
						'<strong>' . esc_html( number_format_i18n( (int) ( $last['posts_with_issues'] ?? 0 ) ) ) . '</strong>',
						esc_html( human_time_diff( (int) ( $last['scanned_at'] ?? time() ) ) )
					);
					?>
				</p>

				<?php $by_severity = isset( $last['by_severity'] ) && is_array( $last['by_severity'] ) ? $last['by_severity'] : array(); ?>
				<?php if ( $by_severity ) : ?>
					<ul class="cck-dashboard-severity">
						<?php foreach ( array( 'critical', 'warning', 'info' ) as $sev ) : ?>
							<li>
								<span class="cck-badge cck-badge-<?php echo esc_attr( $sev ); ?>"><?php echo esc_html( ucfirst( $sev ) ); ?></span>
								<?php echo esc_html( number_format_i18n( (int) ( $by_severity[ $sev ] ?? 0 ) ) ); ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			<?php endif; ?>

			<p>
				<a href="#review" class="button button-primary" data-cck-goto="review">
					<?php esc_html_e( 'Go to Review Queue', 'content-cleanup-kit' ); ?>
				</a>
			</p>
		</div>
		<?php
	}
}
