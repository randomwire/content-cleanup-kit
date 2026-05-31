<?php
/**
 * Content Cleanup Kit — Admin page with tab navigation.
 *
 * Renders Tools → Content Cleanup Kit and dispatches to each tab's content,
 * AJAX handlers, and assets. Adapted from the sibling Media Cleanup Kit shell.
 *
 * @package content-cleanup-kit
 */

defined( 'ABSPATH' ) || exit;

class CCK_Admin_Page {

	const NONCE_ACTION = 'cck_nonce';
	const PAGE_SLUG    = 'content-cleanup-kit';

	/**
	 * @var CCK_Tab[]
	 */
	private $tabs;

	/**
	 * @param CCK_Tab[] $tabs Registered tabs.
	 */
	public function __construct( array $tabs ) {
		$this->tabs = $tabs;

		add_action( 'admin_menu', array( $this, 'register_page' ) );
		add_action( 'admin_init', array( $this, 'register_ajax_handlers' ) );
	}

	/**
	 * Register the Tools → Content Cleanup Kit page.
	 */
	public function register_page(): void {
		$hook = add_management_page(
			__( 'Content Cleanup Kit', 'content-cleanup-kit' ),
			__( 'Content Cleanup Kit', 'content-cleanup-kit' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);

		if ( $hook ) {
			add_action(
				'admin_enqueue_scripts',
				function ( $page_hook ) use ( $hook ) {
					if ( $page_hook === $hook ) {
						$this->enqueue_assets();
					}
				}
			);
		}
	}

	/**
	 * Let each tab register its AJAX handlers.
	 */
	public function register_ajax_handlers(): void {
		foreach ( $this->tabs as $tab ) {
			$tab->register_ajax_handlers();
		}
	}

	/**
	 * Enqueue shared assets, localize, then each tab's assets.
	 */
	private function enqueue_assets(): void {
		// This screen has no editor, so WordPress Heartbeat does nothing useful
		// here — and on small servers its periodic admin-ajax requests compete
		// with our scan/apply requests for PHP workers. Drop it on this page.
		wp_deregister_script( 'heartbeat' );

		wp_enqueue_style(
			'cck-admin',
			CCK_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			CCK_VERSION
		);

		wp_enqueue_script(
			'cck-admin',
			CCK_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			CCK_VERSION,
			true
		);

		wp_enqueue_script(
			'cck-modal',
			CCK_PLUGIN_URL . 'assets/js/modal.js',
			array(),
			CCK_VERSION,
			true
		);

		wp_localize_script(
			'cck-admin',
			'cck',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
			)
		);

		foreach ( $this->tabs as $tab ) {
			$tab->enqueue_assets();
		}
	}

	/**
	 * Render the admin page shell.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tabs = array_values( $this->tabs );
		?>
		<div class="wrap" id="cck-app">
			<h1><?php esc_html_e( 'Content Cleanup Kit', 'content-cleanup-kit' ); ?></h1>
			<p><?php esc_html_e( 'Audit and safely fix accumulated HTML debt in your post content.', 'content-cleanup-kit' ); ?></p>

			<div class="notice notice-warning cck-admin-warning">
				<p>
					<strong><?php esc_html_e( 'Back up your database before applying fixes.', 'content-cleanup-kit' ); ?></strong>
					<?php esc_html_e( 'Each applied fix saves a WordPress revision you can restore from the post editor, but you are responsible for any unintended consequences. Test on a staging site if possible.', 'content-cleanup-kit' ); ?>
				</p>
			</div>

			<div class="cck-tabs-wrap">
				<div class="cck-tabs" role="tablist">
					<?php foreach ( $tabs as $i => $tab ) : ?>
						<button type="button"
							class="cck-tab<?php echo 0 === $i ? ' active' : ''; ?>"
							role="tab"
							data-tab="<?php echo esc_attr( $tab->get_slug() ); ?>"
							aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>"
							aria-controls="cck-tab-<?php echo esc_attr( $tab->get_slug() ); ?>">
							<?php echo esc_html( $tab->get_name() ); ?>
						</button>
					<?php endforeach; ?>
				</div>

				<div class="cck-tab-panels">
					<?php foreach ( $tabs as $i => $tab ) : ?>
						<div id="cck-tab-<?php echo esc_attr( $tab->get_slug() ); ?>"
							class="cck-tab-content"
							role="tabpanel"
							style="<?php echo 0 !== $i ? 'display:none;' : ''; ?>">
							<?php $tab->render(); ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
