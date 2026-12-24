<?php
/**
 * Leads list screen powered by local DataTables with filters, bulk actions, and CSV export.
 *
 * @package Royal_Lead_Manager
 *
 * @var array    $filters
 * @var array    $result
 * @var string[] $areas
 * @var string[] $products
 * @var array    $users
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rlm_statuses = RLM_Settings::get_statuses();
$rlm_types    = RLM_Settings::get_lead_types();
$export_url   = wp_nonce_url(
	add_query_arg(
		array(
			'rlm_export'      => 'csv',
			's'               => $filters['search'],
			'type'            => $filters['type'],
			'product'         => $filters['product'],
			'status'          => $filters['status'],
			'whatsapp_status' => $filters['whatsapp_status'],
			'area'            => $filters['area'],
		),
		admin_url( 'admin.php?page=rlm-leads' )
	),
	'rlm_export_csv'
);
?>

<section class="rlm-card">
	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="rlm-filter-bar">
		<input type="hidden" name="page" value="rlm-leads" />
		<input type="search" name="s" value="<?php echo esc_attr( $filters['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search name, phone, email, area...', 'royal-lead-manager' ); ?>" class="rlm-input" />
		<select name="type" class="rlm-select">
			<option value=""><?php esc_html_e( 'All Types', 'royal-lead-manager' ); ?></option>
			<?php foreach ( $rlm_types as $slug => $label ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $filters['type'], $slug ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="product" class="rlm-select">
			<option value=""><?php esc_html_e( 'All Products', 'royal-lead-manager' ); ?></option>
			<?php foreach ( $products as $prod ) : ?>
				<option value="<?php echo esc_attr( $prod ); ?>" <?php selected( $filters['product'], $prod ); ?>><?php echo esc_html( $prod ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="status" class="rlm-select">
			<option value=""><?php esc_html_e( 'All Statuses', 'royal-lead-manager' ); ?></option>
			<?php foreach ( $rlm_statuses as $slug => $label ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $filters['status'], $slug ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="whatsapp_status" class="rlm-select">
			<option value=""><?php esc_html_e( 'Any WhatsApp', 'royal-lead-manager' ); ?></option>
			<option value="yes" <?php selected( $filters['whatsapp_status'], 'yes' ); ?>><?php esc_html_e( 'WhatsApp: Yes', 'royal-lead-manager' ); ?></option>
			<option value="no" <?php selected( $filters['whatsapp_status'], 'no' ); ?>><?php esc_html_e( 'WhatsApp: No', 'royal-lead-manager' ); ?></option>
			<option value="unknown" <?php selected( $filters['whatsapp_status'], 'unknown' ); ?>><?php esc_html_e( 'WhatsApp: Unknown', 'royal-lead-manager' ); ?></option>
		</select>
		<select name="area" class="rlm-select">
			<option value=""><?php esc_html_e( 'All Areas', 'royal-lead-manager' ); ?></option>
			<?php foreach ( $areas as $area ) : ?>
				<option value="<?php echo esc_attr( $area ); ?>" <?php selected( $filters['area'], $area ); ?>><?php echo esc_html( $area ); ?></option>
			<?php endforeach; ?>
		</select>
		<div class="rlm-filter-actions">
			<button type="submit" class="rlm-btn rlm-btn-primary"><?php esc_html_e( 'Filter', 'royal-lead-manager' ); ?></button>
			<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads' ) ); ?>" class="rlm-btn rlm-btn-ghost"><?php esc_html_e( 'Reset', 'royal-lead-manager' ); ?></a>
			<a href="<?php echo esc_url( $export_url ); ?>" class="rlm-btn rlm-btn-outline rlm-btn-export">
				<span class="dashicons dashicons-download"></span>
				<?php esc_html_e( 'Export CSV', 'royal-lead-manager' ); ?>
			</a>
		</div>
	</form>
</section>

<section class="rlm-card">
	<form method="post" id="rlm-bulk-leads-form">
		<?php wp_nonce_field( 'rlm_bulk_leads' ); ?>
		<input type="hidden" name="rlm_action" value="bulk_leads" />
		<input type="hidden" name="f_search" value="<?php echo esc_attr( $filters['search'] ); ?>" />
		<input type="hidden" name="f_type" value="<?php echo esc_attr( $filters['type'] ); ?>" />
		<input type="hidden" name="f_product" value="<?php echo esc_attr( $filters['product'] ); ?>" />
		<input type="hidden" name="f_status" value="<?php echo esc_attr( $filters['status'] ); ?>" />
		<input type="hidden" name="f_whatsapp_status" value="<?php echo esc_attr( $filters['whatsapp_status'] ); ?>" />
		<input type="hidden" name="f_area" value="<?php echo esc_attr( $filters['area'] ); ?>" />

		<div class="rlm-bulk-bar">
			<div class="rlm-bulk-left">
				<select name="bulk_type" id="rlm-bulk-type" class="rlm-select">
					<option value=""><?php esc_html_e( 'Bulk Actions', 'royal-lead-manager' ); ?></option>
					<option value="change_status"><?php esc_html_e( 'Change Status', 'royal-lead-manager' ); ?></option>
					<option value="assign"><?php esc_html_e( 'Assign User', 'royal-lead-manager' ); ?></option>
					<option value="delete"><?php esc_html_e( 'Delete Selected', 'royal-lead-manager' ); ?></option>
					<option value="export_csv"><?php esc_html_e( 'Export Filtered CSV', 'royal-lead-manager' ); ?></option>
				</select>
				<select name="bulk_status" id="rlm-bulk-status" class="rlm-select" style="display:none;">
					<?php foreach ( $rlm_statuses as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="bulk_assigned_to" id="rlm-bulk-assign" class="rlm-select" style="display:none;">
					<option value="0"><?php esc_html_e( 'Unassigned', 'royal-lead-manager' ); ?></option>
					<?php foreach ( $users as $u ) : ?>
						<option value="<?php echo esc_attr( (string) $u->ID ); ?>"><?php echo esc_html( $u->display_name ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="rlm-btn rlm-btn-secondary" id="rlm-bulk-apply"><?php esc_html_e( 'Apply', 'royal-lead-manager' ); ?></button>
			</div>
			<div class="rlm-muted">
				<?php
				printf(
					/* translators: %d: total matching leads */
					esc_html__( '%d lead(s) found', 'royal-lead-manager' ),
					(int) $result['total']
				);
				?>
			</div>
		</div>

		<div class="rlm-table-wrap">
			<table class="rlm-datatable display nowrap" style="width:100%" data-page-length="25">
				<thead>
					<tr>
						<th class="rlm-col-check" data-orderable="false"><input type="checkbox" id="rlm-check-all" /></th>
						<th><?php esc_html_e( 'Lead / Institution', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Phone', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Type & Area', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Product', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Status', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'WhatsApp', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Next Follow-up', 'royal-lead-manager' ); ?></th>
						<th data-orderable="false"><?php esc_html_e( 'Actions', 'royal-lead-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $result['items'] as $lead ) : ?>
						<?php
						$st_label   = isset( $rlm_statuses[ $lead['status'] ] ) ? $rlm_statuses[ $lead['status'] ] : RLM_Helpers::humanize_slug( $lead['status'] );
						$type_label = isset( $rlm_types[ $lead['type'] ] ) ? $rlm_types[ $lead['type'] ] : RLM_Helpers::humanize_slug( $lead['type'] );
						$wa_class   = 'yes' === $lead['whatsapp_status'] ? 'rlm-badge-success' : ( 'no' === $lead['whatsapp_status'] ? 'rlm-badge-danger' : 'rlm-badge-neutral' );
						?>
						<tr data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>">
							<td><input type="checkbox" name="lead_ids[]" value="<?php echo esc_attr( (string) $lead['id'] ); ?>" class="rlm-row-check" /></td>
							<td>
								<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads', array( 'action' => 'view', 'id' => $lead['id'] ) ) ); ?>" class="rlm-lead-name">
									<?php echo esc_html( $lead['name'] ); ?>
								</a>
								<?php if ( ! empty( $lead['email'] ) ) : ?>
									<div class="rlm-cell-sub"><?php echo esc_html( $lead['email'] ); ?></div>
								<?php endif; ?>
							</td>
							<td>
								<span class="rlm-mono"><?php echo esc_html( $lead['phone'] ); ?></span>
							</td>
							<td>
								<span class="rlm-badge rlm-badge-soft"><?php echo esc_html( $type_label ); ?></span>
								<?php if ( ! empty( $lead['area'] ) ) : ?>
									<div class="rlm-cell-sub"><?php echo esc_html( $lead['area'] ); ?></div>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $lead['product'] ? $lead['product'] : '—' ); ?></td>
							<td>
								<span class="rlm-badge rlm-status-<?php echo esc_attr( sanitize_html_class( $lead['status'] ) ); ?>">
									<?php echo esc_html( $st_label ); ?>
								</span>
							</td>
							<td>
								<span class="rlm-badge <?php echo esc_attr( $wa_class ); ?>">
									<?php echo esc_html( ucfirst( $lead['whatsapp_status'] ) ); ?>
								</span>
							</td>
							<td><?php echo esc_html( ! empty( $lead['next_followup'] ) ? $lead['next_followup'] : '—' ); ?></td>
							<td class="rlm-actions-cell">
								<div class="rlm-action-group">
									<a href="<?php echo esc_url( RLM_Helpers::build_whatsapp_url( $lead['phone'] ) ); ?>" target="_blank" rel="noopener noreferrer" class="rlm-icon-btn rlm-icon-wa" title="<?php esc_attr_e( 'Open WhatsApp', 'royal-lead-manager' ); ?>">
										<span class="dashicons dashicons-format-chat"></span>
									</a>
									<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads', array( 'action' => 'view', 'id' => $lead['id'] ) ) ); ?>" class="rlm-icon-btn" title="<?php esc_attr_e( 'View', 'royal-lead-manager' ); ?>">
										<span class="dashicons dashicons-visibility"></span>
									</a>
									<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads', array( 'action' => 'edit', 'id' => $lead['id'] ) ) ); ?>" class="rlm-icon-btn" title="<?php esc_attr_e( 'Edit', 'royal-lead-manager' ); ?>">
										<span class="dashicons dashicons-edit"></span>
									</a>
									<button type="button" class="rlm-icon-btn rlm-icon-danger rlm-js-delete-lead" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>" title="<?php esc_attr_e( 'Delete', 'royal-lead-manager' ); ?>">
										<span class="dashicons dashicons-trash"></span>
									</button>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</form>
</section>
