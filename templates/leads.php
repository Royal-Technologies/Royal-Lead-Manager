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

$rlm_statuses      = RLM_Settings::get_statuses();
$rlm_types         = RLM_Settings::get_lead_types();
$countries         = isset( $countries ) && is_array( $countries ) ? $countries : array();
$areas_by_country  = isset( $areas_by_country ) && is_array( $areas_by_country ) ? $areas_by_country : array();
$outreach_channels = isset( $outreach_channels ) && is_array( $outreach_channels ) ? $outreach_channels : RLM_Helpers::get_outreach_channels();
$auto_open_drawer  = isset( $auto_open_drawer ) ? $auto_open_drawer : '';
$auto_lead_id      = isset( $auto_lead_id ) ? (int) $auto_lead_id : 0;
$all_tags          = isset( $all_tags ) && is_array( $all_tags ) ? $all_tags : array();
$duplicate_groups  = isset( $duplicate_groups ) && is_array( $duplicate_groups ) ? $duplicate_groups : array();
$country_options   = array();
$country_seen      = array();
foreach ( $countries as $ctry ) {
	$c_key = strtolower( trim( (string) $ctry ) );
	if ( '' !== $c_key && ! isset( $country_seen[ $c_key ] ) ) {
		$country_seen[ $c_key ] = true;
		$country_options[]      = trim( (string) $ctry );
	}
}
$selected_country = isset( $filters['country'] ) ? trim( (string) $filters['country'] ) : '';
if ( '' !== $selected_country && ! isset( $country_seen[ strtolower( $selected_country ) ] ) ) {
	$country_options[] = $selected_country;
}
$selected_country_key = strtolower( $selected_country );
$area_options         = '' === $selected_country_key
	? array_values( $areas )
	: ( isset( $areas_by_country[ $selected_country_key ] ) ? $areas_by_country[ $selected_country_key ] : array() );
$area_disabled        = ( '' !== $selected_country_key && empty( $area_options ) );
$selected_area        = isset( $filters['area'] ) ? trim( (string) $filters['area'] ) : '';
$export_args       = array(
	'rlm_export'       => 'csv',
	's'                => $filters['search'],
	'type'             => $filters['type'],
	'product'          => $filters['product'],
	'status'           => $filters['status'],
	'whatsapp_status'  => $filters['whatsapp_status'],
	'area'             => $filters['area'],
	'country'          => isset( $filters['country'] ) ? $filters['country'] : '',
	'outreach_channel' => isset( $filters['outreach_channel'] ) ? $filters['outreach_channel'] : '',
	'segment'          => isset( $filters['segment'] ) ? $filters['segment'] : '',
	'priority_tier'    => isset( $filters['priority_tier'] ) ? $filters['priority_tier'] : '',
	'tag'              => isset( $filters['tag'] ) ? $filters['tag'] : '',
	'min_score'        => isset( $filters['min_score'] ) ? $filters['min_score'] : '',
);
$export_url       = wp_nonce_url( add_query_arg( $export_args, admin_url( 'admin.php?page=rlm-leads' ) ), 'rlm_export_csv' );
$export_xlsx_url  = wp_nonce_url( add_query_arg( array_merge( $export_args, array( 'rlm_export' => 'xlsx' ) ), admin_url( 'admin.php?page=rlm-leads' ) ), 'rlm_export_csv' );
?>

<?php if ( 'add' === $auto_open_drawer ) : ?>
	<div class="rlm-js-auto-lead-drawer" data-mode="add" hidden></div>
<?php elseif ( 'edit' === $auto_open_drawer && $auto_lead_id > 0 ) : ?>
	<div class="rlm-js-auto-lead-drawer" data-mode="edit" data-lead-id="<?php echo esc_attr( (string) $auto_lead_id ); ?>" hidden></div>
<?php endif; ?>

<section class="rlm-card">
	<form
		method="get"
		action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>"
		class="rlm-filter-bar"
		data-all-areas="<?php echo esc_attr( wp_json_encode( array_values( $areas ) ) ); ?>"
		data-areas-by-country="<?php echo esc_attr( wp_json_encode( (object) $areas_by_country ) ); ?>"
	>
		<input type="hidden" name="page" value="rlm-leads" />
		<input type="search" name="s" value="<?php echo esc_attr( $filters['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search name, phone, email, website, country...', 'royal-lead-manager' ); ?>" class="rlm-input" />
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
		<select name="country" class="rlm-select" data-rlm-country-filter>
			<option value=""><?php esc_html_e( 'All Countries', 'royal-lead-manager' ); ?></option>
			<?php foreach ( $country_options as $ctry ) : ?>
				<option value="<?php echo esc_attr( $ctry ); ?>" <?php selected( $selected_country_key, strtolower( $ctry ) ); ?>><?php echo esc_html( $ctry ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="area" class="rlm-select" data-rlm-area-filter <?php disabled( $area_disabled ); ?>>
			<?php if ( $area_disabled ) : ?>
				<option value=""><?php esc_html_e( 'No areas for this country', 'royal-lead-manager' ); ?></option>
			<?php else : ?>
				<option value=""><?php esc_html_e( 'All Areas', 'royal-lead-manager' ); ?></option>
				<?php foreach ( $area_options as $area ) : ?>
					<option value="<?php echo esc_attr( $area ); ?>" <?php selected( strtolower( $selected_area ), strtolower( $area ) ); ?>><?php echo esc_html( $area ); ?></option>
				<?php endforeach; ?>
			<?php endif; ?>
		</select>
		<select name="whatsapp_status" class="rlm-select">
			<option value=""><?php esc_html_e( 'Any WhatsApp', 'royal-lead-manager' ); ?></option>
			<option value="yes" <?php selected( $filters['whatsapp_status'], 'yes' ); ?>><?php esc_html_e( 'WhatsApp: Yes', 'royal-lead-manager' ); ?></option>
			<option value="no" <?php selected( $filters['whatsapp_status'], 'no' ); ?>><?php esc_html_e( 'WhatsApp: No', 'royal-lead-manager' ); ?></option>
			<option value="unknown" <?php selected( $filters['whatsapp_status'], 'unknown' ); ?>><?php esc_html_e( 'WhatsApp: Unknown', 'royal-lead-manager' ); ?></option>
		</select>
		<select name="outreach_channel" class="rlm-select">
			<option value=""><?php esc_html_e( 'All Channels', 'royal-lead-manager' ); ?></option>
			<?php foreach ( $outreach_channels as $ch_slug => $ch_label ) : ?>
				<option value="<?php echo esc_attr( $ch_slug ); ?>" <?php selected( isset( $filters['outreach_channel'] ) ? $filters['outreach_channel'] : '', $ch_slug ); ?>><?php echo esc_html( $ch_label ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="tag" class="rlm-select">
			<option value=""><?php esc_html_e( 'All Tags', 'royal-lead-manager' ); ?></option>
			<?php foreach ( $all_tags as $t_name => $t_cnt ) : ?>
				<option value="<?php echo esc_attr( $t_name ); ?>" <?php selected( isset( $filters['tag'] ) ? $filters['tag'] : '', $t_name ); ?>><?php echo esc_html( $t_name . ' (' . $t_cnt . ')' ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="min_score" class="rlm-select">
			<option value=""><?php esc_html_e( 'Any Score', 'royal-lead-manager' ); ?></option>
			<option value="60" <?php selected( isset( $filters['min_score'] ) ? (string) $filters['min_score'] : '', '60' ); ?>><?php esc_html_e( 'Hot (60+)', 'royal-lead-manager' ); ?></option>
			<option value="30" <?php selected( isset( $filters['min_score'] ) ? (string) $filters['min_score'] : '', '30' ); ?>><?php esc_html_e( 'Warm (30+)', 'royal-lead-manager' ); ?></option>
		</select>
		<div class="rlm-filter-actions">
			<button type="submit" class="rlm-btn rlm-btn-primary"><?php esc_html_e( 'Filter', 'royal-lead-manager' ); ?></button>
			<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads' ) ); ?>" class="rlm-btn rlm-btn-ghost"><?php esc_html_e( 'Reset', 'royal-lead-manager' ); ?></a>
			<a href="<?php echo esc_url( $export_url ); ?>" class="rlm-btn rlm-btn-outline rlm-btn-export">
				<span class="dashicons dashicons-download"></span>
				<?php esc_html_e( 'CSV', 'royal-lead-manager' ); ?>
			</a>
			<?php if ( class_exists( 'RLM_Exchange' ) && RLM_Exchange::xlsx_supported() ) : ?>
				<a href="<?php echo esc_url( $export_xlsx_url ); ?>" class="rlm-btn rlm-btn-outline rlm-btn-export">
					<span class="dashicons dashicons-media-spreadsheet"></span>
					<?php esc_html_e( 'Excel', 'royal-lead-manager' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</form>
</section>

<section class="rlm-card" data-rlm-tabs="leads-view">
	<div class="rlm-tabs" role="tablist">
		<button type="button" class="rlm-tab is-active" data-tab="table"><?php esc_html_e( 'Table View', 'royal-lead-manager' ); ?> (<?php echo (int) $result['total']; ?>)</button>
		<button type="button" class="rlm-tab" data-tab="kanban"><?php esc_html_e( 'Pipeline (Kanban)', 'royal-lead-manager' ); ?></button>
		<button type="button" class="rlm-tab" data-tab="duplicates">
			<?php esc_html_e( 'Duplicates', 'royal-lead-manager' ); ?>
			<?php if ( ! empty( $duplicate_groups ) ) : ?>
				<span class="rlm-badge rlm-badge-danger" style="margin-left:4px;"><?php echo count( $duplicate_groups ); ?></span>
			<?php endif; ?>
		</button>
	</div>

	<div class="rlm-tab-panel is-active" data-panel="table">
	<form method="post" id="rlm-bulk-leads-form">
		<?php wp_nonce_field( 'rlm_bulk_leads' ); ?>
		<input type="hidden" name="rlm_action" value="bulk_leads" />
		<input type="hidden" name="f_search" value="<?php echo esc_attr( $filters['search'] ); ?>" />
		<input type="hidden" name="f_type" value="<?php echo esc_attr( $filters['type'] ); ?>" />
		<input type="hidden" name="f_product" value="<?php echo esc_attr( $filters['product'] ); ?>" />
		<input type="hidden" name="f_status" value="<?php echo esc_attr( $filters['status'] ); ?>" />
		<input type="hidden" name="f_whatsapp_status" value="<?php echo esc_attr( $filters['whatsapp_status'] ); ?>" />
		<input type="hidden" name="f_area" value="<?php echo esc_attr( $filters['area'] ); ?>" />
		<input type="hidden" name="f_country" value="<?php echo esc_attr( isset( $filters['country'] ) ? $filters['country'] : '' ); ?>" />
		<input type="hidden" name="f_outreach_channel" value="<?php echo esc_attr( isset( $filters['outreach_channel'] ) ? $filters['outreach_channel'] : '' ); ?>" />
		<input type="hidden" name="f_segment" value="<?php echo esc_attr( isset( $filters['segment'] ) ? $filters['segment'] : '' ); ?>" />
		<input type="hidden" name="f_priority_tier" value="<?php echo esc_attr( isset( $filters['priority_tier'] ) ? $filters['priority_tier'] : '' ); ?>" />
		<input type="hidden" name="f_tag" value="<?php echo esc_attr( isset( $filters['tag'] ) ? $filters['tag'] : '' ); ?>" />
		<input type="hidden" name="f_min_score" value="<?php echo esc_attr( isset( $filters['min_score'] ) ? $filters['min_score'] : '' ); ?>" />

		<div class="rlm-bulk-bar">
			<div class="rlm-bulk-left">
				<select name="bulk_type" id="rlm-bulk-type" class="rlm-select">
					<option value=""><?php esc_html_e( 'Bulk Actions', 'royal-lead-manager' ); ?></option>
					<option value="change_status"><?php esc_html_e( 'Change Status', 'royal-lead-manager' ); ?></option>
					<option value="assign"><?php esc_html_e( 'Assign User', 'royal-lead-manager' ); ?></option>
					<option value="add_tag"><?php esc_html_e( 'Add Tag', 'royal-lead-manager' ); ?></option>
					<option value="remove_tag"><?php esc_html_e( 'Remove Tag', 'royal-lead-manager' ); ?></option>
					<option value="set_product"><?php esc_html_e( 'Set Product', 'royal-lead-manager' ); ?></option>
					<option value="set_followup"><?php esc_html_e( 'Set Follow-up Date', 'royal-lead-manager' ); ?></option>
					<option value="opt_out"><?php esc_html_e( 'Mark Opted Out', 'royal-lead-manager' ); ?></option>
					<option value="opt_in"><?php esc_html_e( 'Clear Opt-out', 'royal-lead-manager' ); ?></option>
					<option value="delete"><?php esc_html_e( 'Delete Selected', 'royal-lead-manager' ); ?></option>
					<option value="export_csv"><?php esc_html_e( 'Export Filtered CSV', 'royal-lead-manager' ); ?></option>
					<option value="export_xlsx"><?php esc_html_e( 'Export Filtered Excel (.xlsx)', 'royal-lead-manager' ); ?></option>
				</select>
				<select name="bulk_status" id="rlm-bulk-status" class="rlm-select" style="display:none;">
					<?php foreach ( $rlm_statuses as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="bulk_assigned_to" id="rlm-bulk-assign" class="rlm-select" style="display:none;">
					<option value="0"><?php esc_html_e( 'Unassigned', 'royal-lead-manager' ); ?></option>
					<?php foreach ( $users as $uid => $ulabel ) : ?>
						<option value="<?php echo esc_attr( (string) $uid ); ?>"><?php echo esc_html( $ulabel ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="text" name="bulk_tags" id="rlm-bulk-tags" class="rlm-input" placeholder="<?php esc_attr_e( 'tag1, tag2', 'royal-lead-manager' ); ?>" style="display:none;max-width:160px;" />
				<input type="text" name="bulk_product" id="rlm-bulk-product" class="rlm-input" placeholder="<?php esc_attr_e( 'Product name', 'royal-lead-manager' ); ?>" style="display:none;max-width:160px;" />
				<input type="date" name="bulk_followup" id="rlm-bulk-followup" class="rlm-input" style="display:none;max-width:160px;" />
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
						<th><?php esc_html_e( 'Score', 'royal-lead-manager' ); ?></th>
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
								<?php
								$lead_tags = RLM_Helpers::decode_tags( isset( $lead['tags'] ) ? $lead['tags'] : '' );
								if ( ! empty( $lead_tags ) ) :
									?>
									<div class="rlm-cell-sub" style="display:flex;gap:4px;flex-wrap:wrap;margin-top:2px;">
										<?php foreach ( array_slice( $lead_tags, 0, 3 ) as $tg ) : ?>
											<span class="rlm-badge rlm-badge-neutral" style="font-size:10px;padding:1px 6px;">#<?php echo esc_html( $tg ); ?></span>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( '' !== trim( (string) $lead['phone'] ) ) : ?>
									<span class="rlm-mono"><?php echo esc_html( $lead['phone'] ); ?></span>
								<?php else : ?>
									<span class="rlm-muted">&mdash;</span>
								<?php endif; ?>
								<?php if ( ! empty( $lead['outreach_channel'] ) ) : ?>
									<?php $ch_lbl = isset( $outreach_channels[ $lead['outreach_channel'] ] ) ? $outreach_channels[ $lead['outreach_channel'] ] : RLM_Helpers::humanize_slug( $lead['outreach_channel'] ); ?>
									<div class="rlm-cell-sub"><span class="rlm-badge rlm-badge-neutral" style="font-size:10px;padding:1px 6px;"><?php echo esc_html( $ch_lbl ); ?></span></div>
								<?php endif; ?>
							</td>
							<td>
								<span class="rlm-badge rlm-badge-soft"><?php echo esc_html( $type_label ); ?></span>
								<?php
								$loc_parts = array_filter(
									array(
										! empty( $lead['area'] ) ? $lead['area'] : '',
										! empty( $lead['country'] ) ? $lead['country'] : '',
									)
								);
								if ( ! empty( $loc_parts ) ) :
									?>
									<div class="rlm-cell-sub"><?php echo esc_html( implode( ', ', $loc_parts ) ); ?></div>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $lead['product'] ? $lead['product'] : '—' ); ?></td>
							<td>
								<?php
								$score_val = isset( $lead['score'] ) ? (int) $lead['score'] : 0;
								$s_bucket  = RLM_Scoring::bucket( $score_val );
								$s_cls     = 'hot' === $s_bucket['key'] ? 'rlm-badge-danger' : ( 'warm' === $s_bucket['key'] ? 'rlm-badge-warning' : 'rlm-badge-neutral' );
								?>
								<span class="rlm-badge <?php echo esc_attr( $s_cls ); ?>"><?php echo esc_html( $score_val . ' · ' . $s_bucket['label'] ); ?></span>
							</td>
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
									<?php if ( '' !== trim( (string) $lead['phone'] ) ) : ?>
										<a href="<?php echo esc_url( RLM_Helpers::build_whatsapp_url( $lead['phone'] ) ); ?>" target="_blank" rel="noopener noreferrer" class="rlm-icon-btn rlm-icon-wa" title="<?php esc_attr_e( 'Open WhatsApp', 'royal-lead-manager' ); ?>">
											<span class="dashicons dashicons-format-chat"></span>
										</a>
									<?php elseif ( ! empty( $lead['contact_form_url'] ) ) : ?>
										<a href="<?php echo esc_url( $lead['contact_form_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="rlm-icon-btn" title="<?php esc_attr_e( 'Open Contact Form', 'royal-lead-manager' ); ?>">
											<span class="dashicons dashicons-external"></span>
										</a>
									<?php endif; ?>
									<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads', array( 'action' => 'view', 'id' => $lead['id'] ) ) ); ?>" class="rlm-icon-btn" title="<?php esc_attr_e( 'View', 'royal-lead-manager' ); ?>">
										<span class="dashicons dashicons-visibility"></span>
									</a>
									<button type="button" class="rlm-icon-btn rlm-js-open-lead-edit" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>" title="<?php esc_attr_e( 'Edit', 'royal-lead-manager' ); ?>">
										<span class="dashicons dashicons-edit"></span>
									</button>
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
	</div>

	<!-- TAB: Pipeline (Kanban) -->
	<div class="rlm-tab-panel" data-panel="kanban">
		<?php
		$kanban_cols = array( 'new', 'contacted', 'replied', 'demo_booked', 'proposal_sent', 'client' );
		$by_col      = array();
		foreach ( $kanban_cols as $kc ) {
			$by_col[ $kc ] = array();
		}
		foreach ( $result['items'] as $lead ) {
			if ( isset( $by_col[ $lead['status'] ] ) ) {
				$by_col[ $lead['status'] ][] = $lead;
			}
		}
		?>
		<div style="display:flex;gap:12px;overflow-x:auto;padding-bottom:8px;">
			<?php foreach ( $kanban_cols as $kc ) : ?>
				<?php $col_label = isset( $rlm_statuses[ $kc ] ) ? $rlm_statuses[ $kc ] : RLM_Helpers::humanize_slug( $kc ); ?>
				<div class="rlm-kanban-col" data-status="<?php echo esc_attr( $kc ); ?>" style="min-width:240px;flex:0 0 240px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px;">
					<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
						<strong><?php echo esc_html( $col_label ); ?></strong>
						<span class="rlm-badge rlm-badge-neutral rlm-kanban-count"><?php echo count( $by_col[ $kc ] ); ?></span>
					</div>
					<div class="rlm-kanban-list" style="display:flex;flex-direction:column;gap:8px;min-height:80px;max-height:520px;overflow-y:auto;">
						<?php if ( empty( $by_col[ $kc ] ) ) : ?>
							<div class="rlm-muted rlm-kanban-empty" style="font-size:12px;padding:6px 0;"><?php esc_html_e( 'Drop leads here', 'royal-lead-manager' ); ?></div>
						<?php else : ?>
							<?php foreach ( array_slice( $by_col[ $kc ], 0, 40 ) as $kl ) : ?>
								<div class="rlm-kanban-card" draggable="true" data-lead-id="<?php echo esc_attr( (string) $kl['id'] ); ?>" style="background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;cursor:grab;">
									<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads', array( 'action' => 'view', 'id' => $kl['id'] ) ) ); ?>" class="rlm-lead-name" style="font-size:13px;">
										<?php echo esc_html( $kl['name'] ); ?>
									</a>
									<?php $kl_contact = '' !== trim( (string) $kl['phone'] ) ? $kl['phone'] : ( ! empty( $kl['country'] ) ? $kl['country'] : ( ! empty( $kl['email'] ) ? $kl['email'] : ( ! empty( $kl['website'] ) ? RLM_Helpers::normalize_domain( $kl['website'] ) : '—' ) ) ); ?>
									<div class="rlm-cell-sub"><?php echo esc_html( $kl_contact ); ?></div>
									<?php if ( ! empty( $kl['product'] ) ) : ?>
										<div class="rlm-cell-sub"><?php echo esc_html( $kl['product'] ); ?></div>
									<?php endif; ?>
									<div style="margin-top:6px;display:flex;justify-content:space-between;align-items:center;">
										<span class="rlm-badge rlm-badge-soft" style="font-size:10px;"><?php echo esc_html( (string) ( isset( $kl['score'] ) ? $kl['score'] : 0 ) ); ?> pts</span>
										<?php if ( '' !== trim( (string) $kl['phone'] ) ) : ?>
											<a href="<?php echo esc_url( RLM_Helpers::build_whatsapp_url( $kl['phone'] ) ); ?>" target="_blank" rel="noopener noreferrer" class="rlm-icon-btn rlm-icon-wa" title="WhatsApp"><span class="dashicons dashicons-format-chat"></span></a>
										<?php elseif ( ! empty( $kl['contact_form_url'] ) ) : ?>
											<a href="<?php echo esc_url( $kl['contact_form_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="rlm-icon-btn" title="<?php esc_attr_e( 'Open Contact Form', 'royal-lead-manager' ); ?>"><span class="dashicons dashicons-external"></span></a>
										<?php endif; ?>
									</div>
								</div>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>

	<!-- TAB: Duplicates -->
	<div class="rlm-tab-panel" data-panel="duplicates">
		<?php if ( empty( $duplicate_groups ) ) : ?>
			<div class="rlm-empty-state rlm-empty-compact">
				<span class="dashicons dashicons-yes-alt"></span>
				<p><?php esc_html_e( 'No potential duplicate leads detected!', 'royal-lead-manager' ); ?></p>
			</div>
		<?php else : ?>
			<div style="display:flex;flex-direction:column;gap:14px;">
				<?php foreach ( $duplicate_groups as $grp ) : ?>
					<div style="border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;background:#f8fafc;">
						<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
							<div>
								<span class="rlm-badge rlm-badge-warning"><?php echo esc_html( $grp['label'] ); ?></span>
								<strong style="margin-left:6px;"><?php echo esc_html( $grp['key'] ); ?></strong>
							</div>
						</div>
						<table class="widefat striped" style="border:1px solid #e2e8f0;">
							<thead>
								<tr>
									<th>ID</th>
									<th><?php esc_html_e( 'Name', 'royal-lead-manager' ); ?></th>
									<th><?php esc_html_e( 'Phone', 'royal-lead-manager' ); ?></th>
									<th><?php esc_html_e( 'Email', 'royal-lead-manager' ); ?></th>
									<th><?php esc_html_e( 'Status', 'royal-lead-manager' ); ?></th>
									<th><?php esc_html_e( 'Action', 'royal-lead-manager' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php
								$primary_lead = $grp['leads'][0];
								foreach ( $grp['leads'] as $idx => $dl ) :
									?>
									<tr>
										<td>#<?php echo (int) $dl['id']; ?></td>
										<td><strong><?php echo esc_html( $dl['name'] ); ?></strong></td>
										<td class="rlm-mono"><?php echo '' !== trim( (string) $dl['phone'] ) ? esc_html( $dl['phone'] ) : '—'; ?></td>
										<td><?php echo esc_html( $dl['email'] ? $dl['email'] : '—' ); ?></td>
										<td><?php echo esc_html( $dl['status'] ); ?></td>
										<td>
											<?php if ( 0 === $idx ) : ?>
												<span class="rlm-badge rlm-badge-success"><?php esc_html_e( 'Primary (Keep)', 'royal-lead-manager' ); ?></span>
											<?php else : ?>
												<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-primary rlm-js-merge-dup" data-primary="<?php echo esc_attr( (string) $primary_lead['id'] ); ?>" data-secondary="<?php echo esc_attr( (string) $dl['id'] ); ?>">
													<?php printf( esc_html__( 'Merge into #%d', 'royal-lead-manager' ), (int) $primary_lead['id'] ); ?>
												</button>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
