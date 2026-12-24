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

$today        = RLM_Helpers::today();
$rlm_statuses = RLM_Settings::get_statuses();
$pills        = array(
	'all_scheduled' => __( 'All Scheduled', 'royal-lead-manager' ),
	'due'           => __( 'Due & Overdue', 'royal-lead-manager' ),
	'overdue'       => __( 'Overdue Only', 'royal-lead-manager' ),
	'today'         => __( 'Today', 'royal-lead-manager' ),
	'upcoming'      => __( 'Upcoming', 'royal-lead-manager' ),
);
?>

<section class="rlm-card">
	<div class="rlm-pill-bar">
		<?php foreach ( $pills as $slug => $label ) : ?>
			<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'followups', array( 'filter' => $slug ) ) ); ?>" class="rlm-pill <?php echo $filter === $slug ? 'is-active' : ''; ?>">
				<?php echo esc_html( $label ); ?>
			</a>
		<?php endforeach; ?>
	</div>

	<div class="rlm-table-wrap">
		<table class="rlm-datatable display nowrap" style="width:100%" data-page-length="25" data-order-col="2" data-order-dir="asc">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Lead', 'royal-lead-manager' ); ?></th>
					<th><?php esc_html_e( 'Phone & Product', 'royal-lead-manager' ); ?></th>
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
					$wa_msg     = ! empty( $wa_templates ) ? RLM_Templates::render( $wa_templates[0]['body'], $lead ) : '';
					$wa_url     = RLM_Helpers::build_whatsapp_url( $lead['phone'], $wa_msg );
					?>
					<tr data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>">
						<td>
							<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads', array( 'action' => 'view', 'id' => $lead['id'] ) ) ); ?>" class="rlm-lead-name">
								<?php echo esc_html( $lead['name'] ); ?>
							</a>
							<?php if ( ! empty( $lead['area'] ) ) : ?>
								<div class="rlm-cell-sub"><?php echo esc_html( $lead['area'] ); ?></div>
							<?php endif; ?>
						</td>
						<td>
							<span class="rlm-mono"><?php echo esc_html( $lead['phone'] ); ?></span>
							<div class="rlm-cell-sub"><?php echo esc_html( $lead['product'] ? $lead['product'] : '—' ); ?></div>
						</td>
						<td data-order="<?php echo esc_attr( $fdate ); ?>">
							<strong><?php echo esc_html( $fdate ); ?></strong>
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
								<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer" class="rlm-icon-btn rlm-icon-wa rlm-js-wa-prompt" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>" title="<?php esc_attr_e( 'WhatsApp', 'royal-lead-manager' ); ?>">
									<span class="dashicons dashicons-format-chat"></span>
								</a>
								<?php if ( ! empty( $lead['email'] ) ) : ?>
									<a href="mailto:<?php echo esc_attr( $lead['email'] ); ?>" class="rlm-icon-btn" title="<?php esc_attr_e( 'Email', 'royal-lead-manager' ); ?>">
										<span class="dashicons dashicons-email"></span>
									</a>
								<?php endif; ?>
								<a href="tel:<?php echo esc_attr( $lead['phone'] ); ?>" class="rlm-icon-btn" title="<?php esc_attr_e( 'Call', 'royal-lead-manager' ); ?>">
									<span class="dashicons dashicons-phone"></span>
								</a>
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
