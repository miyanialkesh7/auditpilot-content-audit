<?php
/**
 * Uninstall routine: removes custom tables and options created by the plugin.
 *
 * @package AuditPilot_Content_Audit
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the plugin's tables and options from the current site.
 *
 * @since 1.1
 */
function apca_uninstall_current_site() {
	global $wpdb;

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall must drop custom tables directly; no WordPress API handles schema removal.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'apca_issues' ) );
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'apca_scans' ) );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

	delete_option( 'apca_settings' );
	delete_option( 'apca_db_version' );
}

if ( is_multisite() ) {
	// Each sub-site has its own prefixed tables and options, so clean every one of them.
	$apca_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $apca_site_ids as $apca_site_id ) {
		switch_to_blog( $apca_site_id );
		apca_uninstall_current_site();
		restore_current_blog();
	}
} else {
	apca_uninstall_current_site();
}
