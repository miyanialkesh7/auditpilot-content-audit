<?php
/**
 * CSV export of scan results.
 *
 * @package AuditPilot_Content_Audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Streams a scan's issues to the browser as a downloadable CSV file.
 *
 * @since 1.0
 */
class APCA_Exporter {

	/**
	 * Neutralise spreadsheet formula injection in a CSV cell.
	 *
	 * Excel, LibreOffice and Google Sheets treat a cell beginning with
	 * =, +, -, @, tab or carriage return as a formula. Post titles come from
	 * authors, so they are prefixed with a single quote to force plain text.
	 *
	 * @since 1.1
	 *
	 * @param mixed $value Raw cell value.
	 * @return mixed Safe cell value; non-strings are returned unchanged.
	 */
	public static function sanitize_csv_cell( $value ) {
		if ( is_string( $value ) && '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * Output a scan's issues as a CSV download and exit.
	 *
	 * @since 1.0
	 *
	 * @param int $scan_id Scan ID to export.
	 * @return void
	 */
	public static function export_csv( $scan_id ) {
		$scan = APCA_Database::get_scan( $scan_id );
		if ( ! $scan ) {
			wp_die( esc_html__( 'Scan not found.', 'auditpilot-content-audit' ) );
		}

		$filename = 'auditpilot-content-audit-scan-' . $scan_id . '-' . gmdate( 'Y-m-d' ) . '.csv';

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fopen,WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Writing to php://output stream, not the filesystem.
		$output = fopen( 'php://output', 'w' );

		// UTF-8 BOM so Excel opens the file correctly.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fprintf
		fprintf( $output, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
		fputcsv(
			$output,
			array(
				__( 'Post ID', 'auditpilot-content-audit' ),
				__( 'Post Title', 'auditpilot-content-audit' ),
				__( 'Post Type', 'auditpilot-content-audit' ),
				__( 'Post URL', 'auditpilot-content-audit' ),
				__( 'Category', 'auditpilot-content-audit' ),
				__( 'Issue Type', 'auditpilot-content-audit' ),
				__( 'Severity', 'auditpilot-content-audit' ),
				__( 'Message', 'auditpilot-content-audit' ),
				__( 'Found At', 'auditpilot-content-audit' ),
			),
			',',
			'"',
			'' // Empty escape char: standard RFC 4180 quoting, and avoids the PHP 8.4+ deprecation for omitting this argument.
		);

		$issues = APCA_Database::get_all_issues_for_export( $scan_id );

		foreach ( $issues as $issue ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
			fputcsv(
				$output,
				array(
					$issue->post_id,
					self::sanitize_csv_cell( $issue->post_title ),
					self::sanitize_csv_cell( $issue->post_type ),
					self::sanitize_csv_cell( $issue->post_url ),
					self::sanitize_csv_cell( $issue->category ),
					self::sanitize_csv_cell( $issue->issue_type ),
					self::sanitize_csv_cell( $issue->severity ),
					self::sanitize_csv_cell( $issue->message ),
					$issue->created_at,
				),
				',',
				'"',
				''
			);
		}

		fclose( $output );
		// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fopen,WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
