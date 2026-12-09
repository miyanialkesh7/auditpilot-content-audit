<?php
/**
 * Main plugin bootstrap class.
 *
 * @package AuditPilot_Content_Audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Singleton that loads the plugin's dependencies and registers its hooks.
 *
 * @since 1.0
 */
class APCA_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @since 1.0
	 *
	 * @var APCA_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the plugin's singleton instance.
	 *
	 * @since 1.0
	 *
	 * @return APCA_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @since 1.0
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->register_hooks();
	}

	/**
	 * Load the plugin's class files.
	 *
	 * @since 1.0
	 *
	 * @return void
	 */
	private function load_dependencies() {
		require_once APCA_PATH . 'includes/class-apca-database.php';
		require_once APCA_PATH . 'includes/audits/class-apca-abstract-audit.php';
		require_once APCA_PATH . 'includes/audits/class-apca-content-audit.php';
		require_once APCA_PATH . 'includes/audits/class-apca-media-audit.php';
		require_once APCA_PATH . 'includes/audits/class-apca-heading-audit.php';
		require_once APCA_PATH . 'includes/audits/class-apca-link-audit.php';
		require_once APCA_PATH . 'includes/audits/class-apca-seo-audit.php';
		require_once APCA_PATH . 'includes/audits/class-apca-builder-audit.php';
		require_once APCA_PATH . 'includes/class-apca-scanner.php';
		require_once APCA_PATH . 'includes/class-apca-exporter.php';
		require_once APCA_PATH . 'includes/class-apca-admin.php';
	}

	/**
	 * Register activation, deactivation, and admin hooks.
	 *
	 * @since 1.0
	 *
	 * @return void
	 */
	private function register_hooks() {
		register_activation_hook( APCA_FILE, array( 'APCA_Database', 'create_tables' ) );
		register_deactivation_hook( APCA_FILE, array( 'APCA_Database', 'maybe_drop_tables' ) );
		add_action( 'wp_initialize_site', array( $this, 'create_tables_for_new_site' ) );
		add_action( 'plugins_loaded', array( 'APCA_Database', 'maybe_upgrade' ) );

		if ( is_admin() ) {
			new APCA_Admin();
			new APCA_Scanner();
		}
	}

	/**
	 * Create the plugin's custom tables when a new Multisite sub-site is created.
	 *
	 * @since 1.0
	 *
	 * @param WP_Site $new_site Newly created site object.
	 * @return void
	 */
	public function create_tables_for_new_site( $new_site ) {
		switch_to_blog( (int) $new_site->blog_id );
		APCA_Database::create_tables();
		restore_current_blog();
	}
}
