<?php
/**
 * Admin UI: menu pages, asset enqueuing, settings, export, and view helpers.
 *
 * @package AuditPilot_Content_Audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the plugin's admin pages and handles admin-side requests
 * (settings save, CSV export) plus shared label/formatting helpers
 * used by the admin view templates.
 *
 * @since 1.0
 */
class APCA_Admin {

	/**
	 * Constructor. Registers admin hooks.
	 *
	 * @since 1.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu_pages' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this, 'handle_export' ) );
		add_action( 'admin_init', array( $this, 'save_settings' ) );
		add_filter( 'plugin_action_links_' . APCA_BASENAME, array( $this, 'add_plugin_links' ) );
	}

	/**
	 * Register the plugin's top-level and submenu admin pages.
	 *
	 * @since 1.0
	 *
	 * @return void
	 */
	public function add_menu_pages() {
		add_menu_page(
			__( 'AuditPilot', 'auditpilot-content-audit' ),
			__( 'AuditPilot', 'auditpilot-content-audit' ),
			'manage_options',
			'auditpilot-content-audit',
			array( $this, 'render_dashboard' ),
			'dashicons-search',
			80
		);

		add_submenu_page(
			'auditpilot-content-audit',
			__( 'Dashboard', 'auditpilot-content-audit' ),
			__( 'Dashboard', 'auditpilot-content-audit' ),
			'manage_options',
			'auditpilot-content-audit',
			array( $this, 'render_dashboard' )
		);

		add_submenu_page(
			'auditpilot-content-audit',
			__( 'Scan Results', 'auditpilot-content-audit' ),
			__( 'Scan Results', 'auditpilot-content-audit' ),
			'manage_options',
			'auditpilot-content-audit-results',
			array( $this, 'render_results' )
		);

		add_submenu_page(
			'auditpilot-content-audit',
			__( 'Settings', 'auditpilot-content-audit' ),
			__( 'Settings', 'auditpilot-content-audit' ),
			'manage_options',
			'auditpilot-content-audit-settings',
			array( $this, 'render_settings' )
		);
	}

	/**
	 * Enqueue admin CSS/JS on the plugin's own admin pages.
	 *
	 * @since 1.0
	 *
	 * @param string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		$apca_pages = array(
			'toplevel_page_auditpilot-content-audit',
			'auditpilot-content-audit_page_auditpilot-content-audit-results',
			'auditpilot-content-audit_page_auditpilot-content-audit-settings',
		);

		if ( ! in_array( $hook, $apca_pages, true ) ) {
			return;
		}

		wp_enqueue_style(
			'apca-admin',
			APCA_URL . 'admin/css/admin.css',
			array(),
			APCA_VERSION
		);

		wp_enqueue_script(
			'apca-admin',
			APCA_URL . 'admin/js/admin.js',
			array( 'jquery' ),
			APCA_VERSION,
			true
		);

		wp_localize_script(
			'apca-admin',
			'apcaData',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'apca_scan_nonce' ),
				'batchSize' => 10,
				'i18n'      => array(
					'scanning'    => __( 'Scanning...', 'auditpilot-content-audit' ),
					'complete'    => __( 'Scan complete!', 'auditpilot-content-audit' ),
					'error'       => __( 'An error occurred during scanning.', 'auditpilot-content-audit' ),
					'starting'    => __( 'Preparing scan...', 'auditpilot-content-audit' ),
					/* translators: 1: current post number being scanned, 2: total posts to scan */
					'progress'    => __( 'Scanning post %1$d of %2$d...', 'auditpilot-content-audit' ),
					'redirecting' => __( 'Redirecting to results...', 'auditpilot-content-audit' ),
					'startScan'   => __( 'Start New Scan', 'auditpilot-content-audit' ),
				),
			)
		);
	}

	/**
	 * Stop rendering for users who lack the capability to manage the plugin.
	 *
	 * The menu registration already enforces this; the extra check keeps the
	 * views safe if a callback is ever invoked from somewhere else.
	 *
	 * @since 1.1
	 *
	 * @return void
	 */
	private function authorize_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'auditpilot-content-audit' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Render the dashboard admin page.
	 *
	 * @since 1.0
	 *
	 * @return void
	 */
	public function render_dashboard() {
		$this->authorize_page();
		require_once APCA_PATH . 'admin/views/dashboard.php';
	}

	/**
	 * Render the scan results admin page.
	 *
	 * @since 1.0
	 *
	 * @return void
	 */
	public function render_results() {
		$this->authorize_page();
		require_once APCA_PATH . 'admin/views/results.php';
	}

	/**
	 * Render the settings admin page.
	 *
	 * @since 1.0
	 *
	 * @return void
	 */
	public function render_settings() {
		$this->authorize_page();
		require_once APCA_PATH . 'admin/views/settings.php';
	}

	/**
	 * Handle the CSV export request on admin_init, if one was made.
	 *
	 * @since 1.0
	 *
	 * @return void
	 */
	public function handle_export() {
		// Read-only routing check; the nonce is verified below, once we know this is an export request.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'], $_GET['action'], $_GET['scan_id'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = sanitize_key( wp_unslash( $_GET['page'] ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = sanitize_key( wp_unslash( $_GET['action'] ) );

		if ( 'auditpilot-content-audit-results' !== $page || 'export_csv' !== $action ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'auditpilot-content-audit' ) );
		}

		check_admin_referer( 'apca_export_csv' );

		$scan_id = absint( wp_unslash( $_GET['scan_id'] ) );
		APCA_Exporter::export_csv( $scan_id );
	}

	/**
	 * Save the plugin's settings from the settings page form submission.
	 *
	 * @since 1.0
	 *
	 * @return void
	 */
	public function save_settings() {
		if (
			! isset( $_POST['apca_settings_nonce'] ) ||
			! wp_verify_nonce( sanitize_key( $_POST['apca_settings_nonce'] ), 'apca_save_settings' )
		) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Every list is intersected with its allowlist so a forged request can't store unknown post types, statuses or audit modules.
		$post_types     = $this->filter_to_allowed( self::get_posted_list( 'post_types' ), array_keys( get_post_types( array( 'public' => true ) ) ) );
		$post_statuses  = $this->filter_to_allowed( self::get_posted_list( 'post_statuses' ), self::get_allowed_statuses() );
		$enabled_audits = $this->filter_to_allowed( self::get_posted_list( 'enabled_audits' ), self::get_allowed_audits() );

		// Numeric limits mirror the min/max attributes on the settings form fields.
		$settings = array(
			'post_types'              => $post_types,
			'post_statuses'           => $post_statuses,
			'enabled_audits'          => $enabled_audits,
			'short_content_threshold' => $this->clamp_posted_int( 'short_content_threshold', 300, 50, 5000 ),
			'old_draft_days'          => $this->clamp_posted_int( 'old_draft_days', 30, 1, 365 ),
			'large_image_kb'          => $this->clamp_posted_int( 'large_image_kb', 500, 50, 10000 ),
			'check_external_links'    => ! empty( $_POST['check_external_links'] ),
			'delete_on_deactivation'  => ! empty( $_POST['delete_on_deactivation'] ),
		);

		update_option( 'apca_settings', $settings );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'auditpilot-content-audit-settings',
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Read a submitted list of slugs from the settings form.
	 *
	 * The nonce is verified by save_settings() before this is called.
	 *
	 * @since 1.1
	 *
	 * @param string $key Field name in $_POST.
	 * @return string[] Sanitized slugs.
	 */
	private static function get_posted_list( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in save_settings().
		if ( ! isset( $_POST[ $key ] ) ) {
			return array();
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified in save_settings(); each value is sanitized by sanitize_key() below.
		return array_map( 'sanitize_key', (array) wp_unslash( $_POST[ $key ] ) );
	}

	/**
	 * Keep only the values that appear in an allowlist.
	 *
	 * @since 1.1
	 *
	 * @param string[] $values  Submitted values.
	 * @param string[] $allowed Permitted values.
	 * @return string[] Re-indexed list of permitted, unique values.
	 */
	private function filter_to_allowed( $values, $allowed ) {
		return array_values( array_unique( array_intersect( $values, $allowed ) ) );
	}

	/**
	 * Read a submitted integer and clamp it to a range.
	 *
	 * @since 1.1
	 *
	 * @param string $key     Field name in $_POST.
	 * @param int    $fallback Value used when the field is missing.
	 * @param int    $min     Lowest permitted value.
	 * @param int    $max     Highest permitted value.
	 * @return int Value within $min and $max.
	 */
	private function clamp_posted_int( $key, $fallback, $min, $max ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in save_settings().
		if ( ! isset( $_POST[ $key ] ) ) {
			return $fallback;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in save_settings().
		return max( $min, min( $max, absint( wp_unslash( $_POST[ $key ] ) ) ) );
	}

	/**
	 * Get the post statuses that can be selected for scanning.
	 *
	 * @since 1.1
	 *
	 * @return string[] Status slugs.
	 */
	public static function get_allowed_statuses() {
		return array( 'publish', 'draft', 'pending', 'private' );
	}

	/**
	 * Get the audit modules that can be enabled.
	 *
	 * @since 1.1
	 *
	 * @return string[] Audit slugs.
	 */
	public static function get_allowed_audits() {
		return array( 'content', 'media', 'headings', 'links', 'seo', 'builder' );
	}

	/**
	 * Add Dashboard/Settings links to the plugin's row on the Plugins page.
	 *
	 * @since 1.0
	 *
	 * @param string[] $links Existing plugin action links.
	 * @return string[] Modified plugin action links.
	 */
	public function add_plugin_links( $links ) {
		$plugin_links = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=auditpilot-content-audit' ) ) . '">' . esc_html__( 'Dashboard', 'auditpilot-content-audit' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=auditpilot-content-audit-settings' ) ) . '">' . esc_html__( 'Settings', 'auditpilot-content-audit' ) . '</a>',
		);
		return array_merge( $plugin_links, $links );
	}

	/**
	 * Get a human-readable label for an issue severity.
	 *
	 * @since 1.0
	 *
	 * @param string $severity Severity slug.
	 * @return string Display label.
	 */
	public static function get_severity_label( $severity ) {
		$labels = array(
			'error'   => __( 'Error', 'auditpilot-content-audit' ),
			'warning' => __( 'Warning', 'auditpilot-content-audit' ),
			'info'    => __( 'Info', 'auditpilot-content-audit' ),
		);
		return isset( $labels[ $severity ] ) ? $labels[ $severity ] : ucfirst( $severity );
	}

	/**
	 * Get a human-readable label for an issue category.
	 *
	 * @since 1.0
	 *
	 * @param string $category Category slug.
	 * @return string Display label.
	 */
	public static function get_category_label( $category ) {
		$labels = array(
			'content'  => __( 'Content', 'auditpilot-content-audit' ),
			'media'    => __( 'Media', 'auditpilot-content-audit' ),
			'headings' => __( 'Headings', 'auditpilot-content-audit' ),
			'links'    => __( 'Links', 'auditpilot-content-audit' ),
			'seo'      => __( 'SEO', 'auditpilot-content-audit' ),
			'builder'  => __( 'Builder', 'auditpilot-content-audit' ),
		);
		return isset( $labels[ $category ] ) ? $labels[ $category ] : ucfirst( $category );
	}

	/**
	 * Get a human-readable label for a scan status.
	 *
	 * @since 1.0
	 *
	 * @param string $status Status slug.
	 * @return string Display label.
	 */
	public static function get_scan_status_label( $status ) {
		$labels = array(
			'running'   => __( 'Running', 'auditpilot-content-audit' ),
			'completed' => __( 'Completed', 'auditpilot-content-audit' ),
			'pending'   => __( 'Pending', 'auditpilot-content-audit' ),
		);
		return isset( $labels[ $status ] ) ? $labels[ $status ] : ucfirst( $status );
	}

	/**
	 * Get a CSS class name for a score, based on its value band.
	 *
	 * @since 1.0
	 *
	 * @param int $score Score value (0-100).
	 * @return string CSS class: 'good', 'average', or 'poor'.
	 */
	public static function get_score_class( $score ) {
		if ( $score >= 80 ) {
			return 'good';
		} elseif ( $score >= 60 ) {
			return 'average';
		}
		return 'poor';
	}
}
