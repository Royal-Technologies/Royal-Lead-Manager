<?php
/**
 * Follow-ups screen: due today & overdue first, DataTables powered, quick actions.
 *
 * @package Royal_Lead_Manager
 *
 * @var string  $filter
 * @var array[] $leads
 * @var array[] $wa_templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$today              = RLM_Helpers::today();
$rlm_statuses       = RLM_Settings::get_statuses();
$rlm_channels       = RLM_Helpers::get_outreach_channels();
$countries          = isset( $countries ) && is_array( $countries ) ? $countries : array();
$selected_country   = isset( $country_filter ) ? trim( (string) $country_filter ) : '';
$intl_webform_count = isset( $intl_webform_count ) ? (int) $intl_webform_count : 0;
$country_options    = array();
$country_seen       = array();
foreach ( $countries as $ctry ) {
	$c_key = strtolower( trim( (string) $ctry ) );
	if ( '' !== $c_key && ! isset( $country_seen[ $c_key ] ) ) {
		$country_seen[ $c_key ] = true;
		$country_options[]      = trim( (string) $ctry );
	}
}
if ( '' !== $selected_country && ! isset( $country_seen[ strtolower( $selected_country ) ] ) ) {
	$country_options[] = $selected_country;
}
$pills              = array(
	'all_scheduled' => __( 'All Scheduled', 'royal-lead-manager' ),
	'due'           => __( 'Due & Overdue', 'royal-lead-manager' ),
	'overdue'       => __( 'Overdue Only', 'royal-lead-manager' ),
	'today'         => __( 'Today', 'royal-lead-manager' ),
	'upcoming'      => __( 'Upcoming', 'royal-lead-manager' ),
	'intl_webform'  => sprintf(
		/* translators: %d: count of international/web-form leads */
		__( 'International / Web Form (%d)', 'royal-lead-manager' ),
		$intl_webform_count
	),
);
?>

<section class="rlm-card">
	<div class="rlm-pill-bar" style="justify-content:space-between;align-items:center;flex-wrap:wrap;">
		<div style="display:flex;gap:8px;flex-wrap:wrap;">
			<?php foreach ( $pills as $slug => $label ) : ?>
				<?php
				$pill_args = array( 'filter' => $slug );
				if ( '' !== $selected_country ) {
					$pill_args['country'] = $selected_country;
				}
				?>
				<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'followups', $pill_args ) ); ?>" class="rlm-pill <?php echo $filter === $slug ? 'is-active' : ''; ?>">
					<?php echo esc_html( $label ); ?>
				</a>
			<?php endforeach; ?>
		</div>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="rlm-filter-bar rlm-followup-country-form" style="display:flex;gap:8px;align-items:center;">
			<input type="hidden" name="page" value="rlm-followups" />
			<input type="hidden" name="filter" value="<?php echo esc_attr( $filter ); ?>" />
			<select name="country" class="rlm-select" style="min-width:160px;">
				<option value=""><?php esc_html_e( 'All Countries', 'royal-lead-manager' ); ?></option>
				<?php foreach ( $country_options as $ctry ) : ?>
					<option value="<?php echo esc_attr( $ctry ); ?>" <?php selected( strtolower( $selected_country ), strtolower( $ctry ) ); ?>><?php echo esc_html( $ctry ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="rlm-btn rlm-btn-secondary"><?php esc_html_e( 'Filter', 'royal-lead-manager' ); ?></button>
		</form>
	</div>

	<div class="rlm-table-wrap">
		<table class="rlm-datatable display nowrap" style="width:100%" data-page-length="25" data-order-col="2" data-order-dir="asc">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Lead', 'royal-lead-manager' ); ?></th>
					<th><?php esc_html_e( 'Contact & Channel', 'royal-lead-manager' ); ?></th>
					<th><?php esc_html_e( 'Follow-up Date', 'royal-lead-manager' ); ?></th>
					<th><?php esc_html_e( 'Status', 'royal-lead-manager' ); ?></th>
					<th data-orderable="false"><?php esc_html_e( 'Quick Actions', 'royal-lead-manager' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $leads as $lead ) : ?>
					<?php
					$fdate      = $lead['next_followup'];
					$is_overdue = ( $fdate && $fdate < $today );
					$is_today   = ( $fdate === $today );
					$has_phone  = '' !== trim( (string) $lead['phone'] );
					$wa_msg     = ( $has_phone && ! empty( $wa_templates ) ) ? RLM_Templates::render( $wa_templates[0]['body'], $lead ) : '';
					$wa_url     = $has_phone ? RLM_Helpers::build_whatsapp_url( $lead['phone'], $wa_msg ) : '';
					$ch_label   = ! empty( $lead['outreach_channel'] ) ? ( isset( $rlm_channels[ $lead['outreach_channel'] ] ) ? $rlm_channels[ $lead['outreach_channel'] ] : RLM_Helpers::humanize_slug( $lead['outreach_channel'] ) ) : '';
					?>
					<tr data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>">
						<td>
							<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads', array( 'action' => 'view', 'id' => $lead['id'] ) ) ); ?>" class="rlm-lead-name">
								<?php echo esc_html( $lead['name'] ); ?>
							</a>
							<?php
							$loc_bits = array_filter( array( ! empty( $lead['area'] ) ? $lead['area'] : '', ! empty( $lead['country'] ) ? $lead['country'] : '' ) );
							if ( ! empty( $loc_bits ) ) :
								?>
								<div class="rlm-cell-sub"><?php echo esc_html( implode( ', ', $loc_bits ) ); ?></div>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $has_phone ) : ?>
								<span class="rlm-mono"><?php echo esc_html( $lead['phone'] ); ?></span>
							<?php elseif ( ! empty( $lead['website'] ) ) : ?>
								<a href="<?php echo esc_url( $lead['website'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( RLM_Helpers::normalize_domain( $lead['website'] ) ?: $lead['website'] ); ?></a>
							<?php elseif ( ! empty( $lead['email'] ) ) : ?>
								<span><?php echo esc_html( $lead['email'] ); ?></span>
							<?php else : ?>
								<span class="rlm-muted">&mdash;</span>
							<?php endif; ?>
							<div class="rlm-cell-sub">
								<?php if ( '' !== $ch_label ) : ?>
									<span class="rlm-badge rlm-badge-neutral" style="font-size:10px;padding:1px 6px;"><?php echo esc_html( $ch_label ); ?></span>
								<?php endif; ?>
								<?php echo esc_html( $lead['product'] ? $lead['product'] : ( '' === $ch_label ? '—' : '' ) ); ?>
							</div>
						</td>
						<td data-order="<?php echo esc_attr( $fdate ? $fdate : '9999-99-99' ); ?>">
							<strong><?php echo esc_html( $fdate ? $fdate : '—' ); ?></strong>
							<?php if ( $is_overdue ) : ?>
								<div><span class="rlm-badge rlm-badge-danger"><?php esc_html_e( 'Overdue', 'royal-lead-manager' ); ?></span></div>
							<?php elseif ( $is_today ) : ?>
								<div><span class="rlm-badge rlm-badge-warning"><?php esc_html_e( 'Today', 'royal-lead-manager' ); ?></span></div>
							<?php endif; ?>
						</td>
						<td>
							<span class="rlm-badge rlm-status-<?php echo esc_attr( sanitize_html_class( $lead['status'] ) ); ?>">
								<?php echo esc_html( isset( $rlm_statuses[ $lead['status'] ] ) ? $rlm_statuses[ $lead['status'] ] : $lead['status'] ); ?>
							</span>
						</td>
						<td class="rlm-actions-cell">
							<div class="rlm-action-group">
								<?php if ( $has_phone ) : ?>
									<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer" class="rlm-icon-btn rlm-icon-wa rlm-js-wa-prompt" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>" title="<?php esc_attr_e( 'WhatsApp', 'royal-lead-manager' ); ?>">
										<span class="dashicons dashicons-format-chat"></span>
									</a>
								<?php endif; ?>
								<?php if ( ! empty( $lead['contact_form_url'] ) ) : ?>
									<a href="<?php echo esc_url( $lead['contact_form_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="rlm-icon-btn" title="<?php esc_attr_e( 'Open Contact Form', 'royal-lead-manager' ); ?>">
										<span class="dashicons dashicons-external"></span>
									</a>
								<?php endif; ?>
								<?php if ( ! empty( $lead['email'] ) ) : ?>
									<a href="mailto:<?php echo esc_attr( $lead['email'] ); ?>" class="rlm-icon-btn" title="<?php esc_attr_e( 'Email', 'royal-lead-manager' ); ?>">
										<span class="dashicons dashicons-email"></span>
									</a>
								<?php endif; ?>
								<?php if ( $has_phone ) : ?>
									<a href="tel:<?php echo esc_attr( $lead['phone'] ); ?>" class="rlm-icon-btn" title="<?php esc_attr_e( 'Call', 'royal-lead-manager' ); ?>">
										<span class="dashicons dashicons-phone"></span>
									</a>
								<?php endif; ?>
								<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-outline rlm-js-followup-done" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>">
									<?php esc_html_e( 'Done', 'royal-lead-manager' ); ?>
								</button>
								<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-ghost rlm-js-followup-reschedule" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>">
									<?php esc_html_e( 'Reschedule', 'royal-lead-manager' ); ?>
								</button>
							</div>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>
