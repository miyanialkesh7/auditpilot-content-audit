<?php
/**
 * Scan results page view.
 *
 * Included by APCA_Admin::render_results(), so it runs inside that method's scope.
 *
 * Query args read (display filters only, no writes): scan_id, category, severity,
 * post_type, issue_type, s (search) and paged.
 *
 * Variables built here for the markup below:
 *   $scan        object  The scan row being shown (latest scan if scan_id is absent).
 *   $issues      array   Issue rows for the current page, after filters.
 *   $total       int     Total issues matching the filters, across all pages.
 *   $score_data  array   Overall and per-category scores, or null if nothing was scanned.
 *   $summary     array   Issue counts grouped by severity, category and post type.
 *   $base_url    string  Results page URL for this scan, used to build filter and pagination links.
 *
 * @since 1.0
 *
 * @package AuditPilot_Content_Audit
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template file included inside APCA_Admin; variables are local to the method scope, not truly global.
// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- Same as above: $search/$per_page/$cat are local template variables here, not the WordPress query globals of the same name.
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- All $_GET params here are read-only display filters; no data is written or deleted. Page is already protected by manage_options capability check in add_submenu_page().
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$scan_id = isset( $_GET['scan_id'] ) ? (int) $_GET['scan_id'] : 0;

if ( ! $scan_id ) {
	$latest = APCA_Database::get_latest_scan();
	if ( $latest ) {
		$scan_id = (int) $latest->id;
	}
}

$scan = $scan_id ? APCA_Database::get_scan( $scan_id ) : null;

if ( ! $scan ) {
	echo '<div class="wrap"><div class="notice notice-warning"><p>' . esc_html__( 'No scan results found. Please run a scan first.', 'auditpilot-content-audit' ) . '</p></div></div>';
	return;
}

$filter_category   = isset( $_GET['category'] ) ? sanitize_key( $_GET['category'] ) : '';
$filter_severity   = isset( $_GET['severity'] ) ? sanitize_key( $_GET['severity'] ) : '';
$filter_post_type  = isset( $_GET['post_type'] ) ? sanitize_key( $_GET['post_type'] ) : '';
$filter_issue_type = isset( $_GET['issue_type'] ) ? sanitize_key( $_GET['issue_type'] ) : '';
$search            = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$current_page      = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
$per_page          = 25;

$result = APCA_Database::get_issues(
	$scan_id,
	array(
		'category'   => $filter_category,
		'severity'   => $filter_severity,
		'post_type'  => $filter_post_type,
		'issue_type' => $filter_issue_type,
		'search'     => $search,
		'per_page'   => $per_page,
		'page'       => $current_page,
	)
);

$issues      = $result['items'];
$total       = $result['total'];
$total_pages = $result['pages'];

$score_data = APCA_Database::get_score_data( $scan_id );
$summary    = APCA_Database::get_summary( $scan_id );

$base_url = admin_url( 'admin.php?page=auditpilot-content-audit-results&scan_id=' . $scan_id );
?>
<div class="wrap apca-wrap">
	<div class="apca-header">
		<h1 class="apca-title">
			<?php esc_html_e( 'Scan Results', 'auditpilot-content-audit' ); ?>
			<?php if ( 'completed' === $scan->status ) : ?>
				<span class="apca-title-meta">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: human-readable time difference, e.g. "5 minutes" */
							__( '%s ago', 'auditpilot-content-audit' ),
							human_time_diff( strtotime( $scan->completed_at ), strtotime( current_time( 'mysql' ) ) )
						)
					);
					?>
				</span>
			<?php endif; ?>
		</h1>
		<div class="apca-header-actions">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=auditpilot-content-audit' ) ); ?>" class="button button-secondary">
				<?php esc_html_e( '← Dashboard', 'auditpilot-content-audit' ); ?>
			</a>
			<a href="<?php echo esc_url( wp_nonce_url( $base_url . '&action=export_csv', 'apca_export_csv' ) ); ?>" class="button button-secondary">
				<?php esc_html_e( 'Export CSV', 'auditpilot-content-audit' ); ?>
			</a>
		</div>
	</div>

	<?php if ( $score_data ) : ?>
	<div class="apca-scores-row">
		<?php foreach ( array_merge( array( 'overall' => $score_data['overall'] ), $score_data['categories'] ) as $key => $score ) : ?>
		<div class="apca-score-pill apca-score-<?php echo esc_attr( APCA_Admin::get_score_class( $score ) ); ?>">
			<span class="apca-score-pill-num"><?php echo esc_html( $score ); ?></span>
			<span class="apca-score-pill-label"><?php echo esc_html( 'overall' === $key ? __( 'Overall', 'auditpilot-content-audit' ) : APCA_Admin::get_category_label( $key ) ); ?></span>
		</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<div class="apca-filters-bar">
		<form method="get" class="apca-filters-form">
			<input type="hidden" name="page" value="auditpilot-content-audit-results">
			<input type="hidden" name="scan_id" value="<?php echo esc_attr( (string) $scan_id ); ?>">

			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search posts or messages...', 'auditpilot-content-audit' ); ?>" aria-label="<?php esc_attr_e( 'Search posts or messages', 'auditpilot-content-audit' ); ?>" class="apca-search-input">

			<select name="category">
				<option value=""><?php esc_html_e( 'All Categories', 'auditpilot-content-audit' ); ?></option>
				<?php foreach ( array( 'content', 'media', 'headings', 'links', 'seo', 'builder' ) as $cat ) : ?>
				<option value="<?php echo esc_attr( $cat ); ?>" <?php selected( $filter_category, $cat ); ?>>
					<?php echo esc_html( APCA_Admin::get_category_label( $cat ) ); ?>
				</option>
				<?php endforeach; ?>
			</select>

			<select name="severity">
				<option value=""><?php esc_html_e( 'All Severities', 'auditpilot-content-audit' ); ?></option>
				<option value="error" <?php selected( $filter_severity, 'error' ); ?>><?php esc_html_e( 'Error', 'auditpilot-content-audit' ); ?></option>
				<option value="warning" <?php selected( $filter_severity, 'warning' ); ?>><?php esc_html_e( 'Warning', 'auditpilot-content-audit' ); ?></option>
				<option value="info" <?php selected( $filter_severity, 'info' ); ?>><?php esc_html_e( 'Info', 'auditpilot-content-audit' ); ?></option>
			</select>

			<?php
			$post_types_in_results = array();
			if ( ! empty( $summary['by_post_type'] ) ) {
				foreach ( $summary['by_post_type'] as $pt ) {
					$post_types_in_results[ $pt->post_type ] = get_post_type_object( $pt->post_type );
				}
			}
			if ( ! empty( $post_types_in_results ) ) :
				?>
			<select name="post_type">
				<option value=""><?php esc_html_e( 'All Post Types', 'auditpilot-content-audit' ); ?></option>
				<?php foreach ( $post_types_in_results as $pt_slug => $pt_obj ) : ?>
				<option value="<?php echo esc_attr( $pt_slug ); ?>" <?php selected( $filter_post_type, $pt_slug ); ?>>
					<?php echo esc_html( $pt_obj ? $pt_obj->labels->singular_name : $pt_slug ); ?>
				</option>
				<?php endforeach; ?>
			</select>
			<?php endif; ?>

			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'auditpilot-content-audit' ); ?></button>

			<?php if ( $filter_category || $filter_severity || $filter_post_type || $search ) : ?>
			<a href="<?php echo esc_url( $base_url ); ?>" class="button apca-reset-filters"><?php esc_html_e( 'Reset', 'auditpilot-content-audit' ); ?></a>
			<?php endif; ?>
		</form>

		<div class="apca-results-count">
			<?php
			echo wp_kses(
				sprintf(
					/* translators: 1: number of issues shown, 2: total issues */
					__( 'Showing %1$s of %2$s issues', 'auditpilot-content-audit' ),
					'<strong>' . esc_html( number_format_i18n( count( $issues ) ) ) . '</strong>',
					'<strong>' . esc_html( number_format_i18n( $total ) ) . '</strong>'
				),
				array( 'strong' => array() )
			);
			?>
		</div>
	</div>

	<?php if ( empty( $issues ) ) : ?>
	<div class="apca-no-results">
		<p><?php esc_html_e( 'No issues found with the current filters.', 'auditpilot-content-audit' ); ?></p>
	</div>
	<?php else : ?>

	<table class="wp-list-table widefat fixed striped apca-issues-table">
		<thead>
			<tr>
				<th class="apca-col-severity"><?php esc_html_e( 'Severity', 'auditpilot-content-audit' ); ?></th>
				<th class="apca-col-post"><?php esc_html_e( 'Post', 'auditpilot-content-audit' ); ?></th>
				<th class="apca-col-type"><?php esc_html_e( 'Post Type', 'auditpilot-content-audit' ); ?></th>
				<th class="apca-col-category"><?php esc_html_e( 'Category', 'auditpilot-content-audit' ); ?></th>
				<th class="apca-col-issue"><?php esc_html_e( 'Issue', 'auditpilot-content-audit' ); ?></th>
				<th class="apca-col-actions"><?php esc_html_e( 'Actions', 'auditpilot-content-audit' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $issues as $issue ) : ?>
				<?php
				/**
				 * Row object returned by APCA_Database::get_issues().
				 *
				 * @var object{id:int,scan_id:int,post_id:int,post_type:string,post_title:string,category:string,severity:string,issue_type:string,message:string,post_url:string} $issue
				 */
				$post_type_obj = get_post_type_object( $issue->post_type );
				$pt_label      = $post_type_obj ? $post_type_obj->labels->singular_name : $issue->post_type;
				?>
			<tr class="apca-issue-row apca-issue-<?php echo esc_attr( $issue->severity ); ?>">
				<td class="apca-col-severity">
					<span class="apca-severity-badge apca-severity-<?php echo esc_attr( $issue->severity ); ?>">
						<?php echo esc_html( APCA_Admin::get_severity_label( $issue->severity ) ); ?>
					</span>
				</td>
				<td class="apca-col-post">
					<strong><?php echo esc_html( $issue->post_title ? $issue->post_title : __( '(no title)', 'auditpilot-content-audit' ) ); ?></strong>
				</td>
				<td class="apca-col-type">
					<?php echo esc_html( $pt_label ); ?>
				</td>
				<td class="apca-col-category">
					<a href="<?php echo esc_url( add_query_arg( 'category', $issue->category, $base_url ) ); ?>" class="apca-category-link">
						<?php echo esc_html( APCA_Admin::get_category_label( $issue->category ) ); ?>
					</a>
				</td>
				<td class="apca-col-issue">
					<?php echo esc_html( $issue->message ); ?>
				</td>
				<td class="apca-col-actions">
					<?php if ( ! empty( $issue->post_url ) ) :
						// get_edit_post_link() returns null when the user can't edit the post, or it was deleted since the scan.
						$edit_link = get_edit_post_link( $issue->post_id );

						if ( $edit_link ) : ?>
							<a href="<?php echo esc_url( $edit_link ); ?>" class="button button-small" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'Edit', 'auditpilot-content-audit' ); ?>
							</a>
						<?php endif; ?>
						<a href="<?php echo esc_url( $issue->post_url ); ?>" class="button button-small" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'View', 'auditpilot-content-audit' ); ?>
						</a>
					<?php endif; ?>
				</td>
			</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

		<?php
		if ( $total_pages > 1 ) :
			// Carry every active filter (including search, post type and issue type) onto the pagination links.
			$active_filters = array_filter(
				array(
					'category'   => $filter_category,
					'severity'   => $filter_severity,
					'post_type'  => $filter_post_type,
					'issue_type' => $filter_issue_type,
					's'          => $search,
				),
				static function ( $value ) {
					return '' !== $value;
				}
			);

			// Add the filters first and append the %#% page placeholder last: add_query_arg() would URL-encode
			// the placeholder, and paginate_links() could then no longer substitute the page number.
			$pagination_args = array(
				'base'      => add_query_arg( $active_filters, $base_url ) . '&paged=%#%',
				'format'    => '',
				'prev_text' => '&laquo;',
				'next_text' => '&raquo;',
				'total'     => $total_pages,
				'current'   => $current_page,
			);
			?>
	<div class="apca-pagination">
			<?php echo paginate_links( $pagination_args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
		<?php endif; ?>

	<?php endif; ?>
</div>
