<?php
/**
 * Bulk Email & Bulk SMS campaigns view with right-slide-over drawer forms,
 * segment count, SMS counter, cost estimate, balance check, test send, and DataTables reports/queue.
 *
 * @package Royal_Lead_Manager
 *
 * @var string     $active_tab
 * @var bool       $email_enabled
 * @var bool       $sms_enabled
 * @var array[]    $campaigns
 * @var array[]    $email_templates
 * @var array[]    $sms_templates
 * @var string[]   $areas
 * @var string[]   $products
 * @var array|null $view_campaign
 * @var array[]    $queue_items
 * @var array      $sms_stats
 * @var array      $sms_filters
 * @var array[]    $sms_logs
 * @var int        $sms_logs_total
 * @var int        $legacy_fake_sms_count
 * @var string[]   $sms_categories
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$active_tab            = isset( $active_tab ) ? $active_tab : 'campaigns';
$sms_stats             = isset( $sms_stats ) && is_array( $sms_stats ) ? $sms_stats : array( 'total' => 0, 'sent' => 0, 'failed' => 0, 'sent_today' => 0, 'failed_today' => 0, 'parts_sent' => 0, 'parts_today' => 0 );
$sms_filters           = isset( $sms_filters ) && is_array( $sms_filters ) ? $sms_filters : array( 'status' => '', 'source' => '', 'category' => '', 'date_from' => '', 'date_to' => '', 'phone' => '' );
$sms_logs              = isset( $sms_logs ) && is_array( $sms_logs ) ? $sms_logs : array();
$sms_logs_total        = isset( $sms_logs_total ) ? (int) $sms_logs_total : 0;
$legacy_fake_sms_count = isset( $legacy_fake_sms_count ) ? (int) $legacy_fake_sms_count : 0;
$sms_categories    = isset( $sms_categories ) && is_array( $sms_categories ) ? $sms_categories : array();
$rlm_statuses      = RLM_Settings::get_statuses();
$rlm_types         = RLM_Settings::get_lead_types();
$admin_email       = get_option( 'admin_email', '' );
$sms_price         = RLM_Settings::get_effective_sms_price();
$active_sms_gws    = RLM_Settings::get_sms_gateways( true );
$primary_sms_label = ! empty( $active_sms_gws )
	? $active_sms_gws[0]['name'] . ( count( $active_sms_gws ) > 1 ? sprintf( ' (+%d %s)', count( $active_sms_gws ) - 1, __( 'fallback', 'royal-lead-manager' ) ) : '' )
	: strtoupper( (string) RLM_Settings::get( 'sms_provider', 'generic' ) );
?>

<?php if ( $view_campaign ) : ?>
	<?php $rep = $view_campaign['report']; ?>
	<section class="rlm-card">
		<div class="rlm-card-header">
			<div>
				<h2><?php echo esc_html( $view_campaign['name'] ); ?></h2>
				<div class="rlm-chip-row">
					<span class="rlm-badge rlm-ch-<?php echo esc_attr( $view_campaign['channel'] ); ?>"><?php echo esc_html( strtoupper( $view_campaign['channel'] ) ); ?></span>
					<span class="rlm-badge rlm-badge-soft"><?php echo esc_html( ucfirst( $view_campaign['status'] ) ); ?></span>
					<span class="rlm-muted"><?php printf( esc_html__( 'Throttle: %d/hr', 'royal-lead-manager' ), (int) $view_campaign['throttle_per_hour'] ); ?></span>
				</div>
			</div>
			<div class="rlm-btn-group">
				<?php if ( (int) $rep['failed'] > 0 ) : ?>
					<button type="button" class="rlm-btn rlm-btn-secondary rlm-js-retry-campaign" data-campaign-id="<?php echo esc_attr( (string) $view_campaign['id'] ); ?>">
						<span class="dashicons dashicons-controls-repeat"></span> <?php esc_html_e( 'Retry Failed', 'royal-lead-manager' ); ?>
					</button>
				<?php endif; ?>
				<button type="button" class="rlm-btn rlm-btn-outline rlm-js-run-queue">
					<span class="dashicons dashicons-controls-play"></span> <?php esc_html_e( 'Process Queue Now', 'royal-lead-manager' ); ?>
				</button>
				<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'campaigns' ) ); ?>" class="rlm-btn rlm-btn-ghost">&larr; <?php esc_html_e( 'Back', 'royal-lead-manager' ); ?></a>
			</div>
		</div>

		<?php
		$c_total = max( 1, (int) $rep['total'] );
		$p_sent  = round( ( (int) $rep['sent'] / $c_total ) * 100 );
		$p_pend  = round( ( (int) $rep['pending'] / $c_total ) * 100 );
		$p_fail  = round( ( (int) ( $rep['failed'] + $rep['bounced'] ) / $c_total ) * 100 );
		?>
		<div style="margin-bottom:16px;">
			<div style="display:flex;height:12px;border-radius:999px;overflow:hidden;background:#e2e8f0;">
				<?php if ( $p_sent > 0 ) : ?><div style="width:<?php echo esc_attr( (string) $p_sent ); ?>%;background:#10b981;" title="<?php esc_attr_e( 'Sent', 'royal-lead-manager' ); ?>: <?php echo esc_attr( (string) $p_sent ); ?>%"></div><?php endif; ?>
				<?php if ( $p_pend > 0 ) : ?><div style="width:<?php echo esc_attr( (string) $p_pend ); ?>%;background:#f59e0b;" title="<?php esc_attr_e( 'Pending', 'royal-lead-manager' ); ?>: <?php echo esc_attr( (string) $p_pend ); ?>%"></div><?php endif; ?>
				<?php if ( $p_fail > 0 ) : ?><div style="width:<?php echo esc_attr( (string) $p_fail ); ?>%;background:#f43f5e;" title="<?php esc_attr_e( 'Failed', 'royal-lead-manager' ); ?>: <?php echo esc_attr( (string) $p_fail ); ?>%"></div><?php endif; ?>
			</div>
		</div>

		<div class="rlm-kpi-grid rlm-kpi-5">
			<div class="rlm-kpi-card rlm-tone-blue"><div class="rlm-kpi-label"><?php esc_html_e( 'Total', 'royal-lead-manager' ); ?></div><div class="rlm-kpi-value"><?php echo esc_html( (string) $rep['total'] ); ?></div></div>
			<div class="rlm-kpi-card rlm-tone-amber"><div class="rlm-kpi-label"><?php esc_html_e( 'Pending', 'royal-lead-manager' ); ?></div><div class="rlm-kpi-value"><?php echo esc_html( (string) $rep['pending'] ); ?></div></div>
			<div class="rlm-kpi-card rlm-tone-emerald"><div class="rlm-kpi-label"><?php esc_html_e( 'Sent', 'royal-lead-manager' ); ?></div><div class="rlm-kpi-value"><?php echo esc_html( (string) $rep['sent'] ); ?></div></div>
			<div class="rlm-kpi-card rlm-tone-rose"><div class="rlm-kpi-label"><?php esc_html_e( 'Failed / Bounced', 'royal-lead-manager' ); ?></div><div class="rlm-kpi-value"><?php echo esc_html( (string) ( $rep['failed'] + $rep['bounced'] ) ); ?></div></div>
			<div class="rlm-kpi-card rlm-tone-slate"><div class="rlm-kpi-label"><?php esc_html_e( 'Unsubscribed', 'royal-lead-manager' ); ?></div><div class="rlm-kpi-value"><?php echo esc_html( (string) $rep['unsubscribed'] ); ?></div></div>
		</div>

		<div class="rlm-table-wrap">
			<table class="rlm-datatable display nowrap" style="width:100%" data-page-length="25">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Lead', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Destination', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Status', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Attempts', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Sent At', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Error / Response', 'royal-lead-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $queue_items as $q ) : ?>
						<?php
						$payload = json_decode( (string) $q['payload'], true );
						$dest    = isset( $payload['to'] ) ? $payload['to'] : ( 'email' === $q['channel'] ? $q['lead_email'] : $q['lead_phone'] );
						$cls     = 'sent' === $q['status'] ? 'rlm-badge-success' : ( 'pending' === $q['status'] ? 'rlm-badge-warning' : ( 'skipped' === $q['status'] ? 'rlm-badge-neutral' : 'rlm-badge-danger' ) );
						$note    = '' !== (string) $q['error'] ? $q['error'] : ( isset( $payload['gateway_response'] ) ? $payload['gateway_response'] : '' );
						?>
						<tr>
							<td><?php echo esc_html( $q['lead_name'] ? $q['lead_name'] : '#' . $q['lead_id'] ); ?></td>
							<td class="rlm-mono"><?php echo esc_html( (string) $dest ); ?></td>
							<td><span class="rlm-badge <?php echo esc_attr( $cls ); ?>"><?php echo esc_html( ucfirst( $q['status'] ) ); ?></span></td>
							<td><?php echo esc_html( (string) $q['attempts'] ); ?></td>
							<td><?php echo esc_html( $q['sent_at'] ? $q['sent_at'] : '—' ); ?></td>
							<td><?php echo esc_html( $note ? $note : '—' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>
<?php else : ?>
	<div class="rlm-pill-bar" style="margin-bottom:16px;">
		<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'campaigns' ) ); ?>" class="rlm-pill <?php echo 'campaigns' === $active_tab ? 'is-active' : ''; ?>">
			<?php esc_html_e( 'All Campaigns', 'royal-lead-manager' ); ?> (<?php echo esc_html( (string) count( $campaigns ) ); ?>)
		</a>
		<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'campaigns', array( 'tab' => 'sms_logs' ) ) ); ?>" class="rlm-pill <?php echo 'sms_logs' === $active_tab ? 'is-active' : ''; ?>">
			<?php esc_html_e( 'SMS Logs', 'royal-lead-manager' ); ?> (<?php echo esc_html( (string) $sms_stats['total'] ); ?>)
		</a>
	</div>

	<?php if ( 'sms_logs' === $active_tab ) : ?>
		<div class="rlm-kpi-grid">
			<div class="rlm-kpi-card rlm-tone-emerald">
				<div class="rlm-kpi-label"><?php esc_html_e( 'Sent Today', 'royal-lead-manager' ); ?></div>
				<div class="rlm-kpi-value"><?php echo esc_html( (string) $sms_stats['sent_today'] ); ?></div>
				<div class="rlm-kpi-sub"><?php printf( esc_html__( '%d failed today', 'royal-lead-manager' ), (int) $sms_stats['failed_today'] ); ?></div>
			</div>
			<div class="rlm-kpi-card rlm-tone-blue">
				<div class="rlm-kpi-label"><?php esc_html_e( 'Total Sent', 'royal-lead-manager' ); ?></div>
				<div class="rlm-kpi-value"><?php echo esc_html( (string) $sms_stats['sent'] ); ?></div>
				<div class="rlm-kpi-sub"><?php printf( esc_html__( '%d total logged', 'royal-lead-manager' ), (int) $sms_stats['total'] ); ?></div>
			</div>
			<div class="rlm-kpi-card rlm-tone-rose">
				<div class="rlm-kpi-label"><?php esc_html_e( 'Failed', 'royal-lead-manager' ); ?></div>
				<div class="rlm-kpi-value"><?php echo esc_html( (string) $sms_stats['failed'] ); ?></div>
				<div class="rlm-kpi-sub"><?php printf( esc_html__( '%d today', 'royal-lead-manager' ), (int) $sms_stats['failed_today'] ); ?></div>
			</div>
			<div class="rlm-kpi-card rlm-tone-indigo">
				<div class="rlm-kpi-label"><?php esc_html_e( 'SMS Parts Sent', 'royal-lead-manager' ); ?></div>
				<div class="rlm-kpi-value"><?php echo esc_html( (string) $sms_stats['parts_sent'] ); ?></div>
				<div class="rlm-kpi-sub"><?php printf( esc_html__( '%d parts today', 'royal-lead-manager' ), (int) $sms_stats['parts_today'] ); ?></div>
			</div>
		</div>

		<?php if ( $legacy_fake_sms_count > 0 && current_user_can( 'manage_options' ) ) : ?>
			<div class="rlm-card" style="border-left:4px solid #f59e0b;background:#fffbeb;margin-bottom:16px;">
				<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;">
					<div>
						<h3 style="margin:0 0 6px;color:#92400e;">
							<?php
							printf(
								/* translators: %d: number of fake legacy sent SMS logs */
								esc_html__( '%d Legacy Unconfirmed SMS Log(s) Detected (gateway_id: gw_legacy)', 'royal-lead-manager' ),
								(int) $legacy_fake_sms_count
							);
							?>
						</h3>
						<p class="rlm-muted" style="margin:0;color:#78350f;">
							<?php esc_html_e( 'These entries were marked "sent" with the placeholder gateway_id "gw_legacy" before strict BDWebs response verification was added. Clean them up to fix SMS totals, matching lead activity notes, and each affected lead\'s last_contact date.', 'royal-lead-manager' ); ?>
						</p>
					</div>
					<div class="rlm-btn-group">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="rlm-js-confirm-form" data-confirm-title="<?php esc_attr_e( 'Mark legacy gw_legacy logs as failed and fix affected leads?', 'royal-lead-manager' ); ?>">
							<?php wp_nonce_field( 'rlm_repair_fake_sms_logs' ); ?>
							<input type="hidden" name="rlm_action" value="repair_fake_sms_logs" />
							<input type="hidden" name="repair_mode" value="mark_failed" />
							<button type="submit" class="rlm-btn rlm-btn-secondary"><?php esc_html_e( 'Mark Failed & Fix Leads', 'royal-lead-manager' ); ?></button>
						</form>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="rlm-js-confirm-form" data-confirm-title="<?php esc_attr_e( 'Delete legacy gw_legacy logs and fix affected leads?', 'royal-lead-manager' ); ?>">
							<?php wp_nonce_field( 'rlm_repair_fake_sms_logs' ); ?>
							<input type="hidden" name="rlm_action" value="repair_fake_sms_logs" />
							<input type="hidden" name="repair_mode" value="delete" />
							<button type="submit" class="rlm-btn rlm-btn-outline" style="color:#be123c;border-color:#fda4af;"><?php esc_html_e( 'Delete Logs & Fix Leads', 'royal-lead-manager' ); ?></button>
						</form>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<section class="rlm-card">
			<div class="rlm-card-header">
				<div>
					<h2><?php esc_html_e( 'SMS Logs', 'royal-lead-manager' ); ?> (<?php echo esc_html( (string) $sms_logs_total ); ?>)</h2>
					<p class="rlm-muted"><?php esc_html_e( 'Delivery log for SMS sent via Campaigns and the REST API (/rlm/v1/sms/send). Showing up to the latest 500 matching entries.', 'royal-lead-manager' ); ?></p>
				</div>
				<button type="button" class="rlm-btn rlm-btn-outline rlm-js-sms-balance">
					<span class="dashicons dashicons-money-alt"></span> <?php esc_html_e( 'Check SMS Balance', 'royal-lead-manager' ); ?>
				</button>
			</div>

			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="rlm-filter-bar" style="margin-bottom:16px;">
				<input type="hidden" name="page" value="rlm-campaigns" />
				<input type="hidden" name="tab" value="sms_logs" />
				<input type="text" name="sms_phone" value="<?php echo esc_attr( $sms_filters['phone'] ); ?>" placeholder="<?php esc_attr_e( 'Phone (01XXXXXXXXX)', 'royal-lead-manager' ); ?>" class="rlm-input" />
				<select name="sms_status" class="rlm-select">
					<option value=""><?php esc_html_e( 'All Statuses', 'royal-lead-manager' ); ?></option>
					<option value="sent" <?php selected( $sms_filters['status'], 'sent' ); ?>><?php esc_html_e( 'Sent', 'royal-lead-manager' ); ?></option>
					<option value="failed" <?php selected( $sms_filters['status'], 'failed' ); ?>><?php esc_html_e( 'Failed', 'royal-lead-manager' ); ?></option>
				</select>
				<select name="sms_source" class="rlm-select">
					<option value=""><?php esc_html_e( 'All Sources', 'royal-lead-manager' ); ?></option>
					<option value="campaign" <?php selected( $sms_filters['source'], 'campaign' ); ?>><?php esc_html_e( 'Campaign', 'royal-lead-manager' ); ?></option>
					<option value="api" <?php selected( $sms_filters['source'], 'api' ); ?>><?php esc_html_e( 'REST API', 'royal-lead-manager' ); ?></option>
				</select>
				<select name="sms_category" class="rlm-select">
					<option value=""><?php esc_html_e( 'All Categories', 'royal-lead-manager' ); ?></option>
					<?php foreach ( $sms_categories as $cat ) : ?>
						<option value="<?php echo esc_attr( $cat ); ?>" <?php selected( $sms_filters['category'], $cat ); ?>><?php echo esc_html( $cat ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="date" name="sms_from" value="<?php echo esc_attr( $sms_filters['date_from'] ); ?>" class="rlm-input" title="<?php esc_attr_e( 'From date', 'royal-lead-manager' ); ?>" />
				<input type="date" name="sms_to" value="<?php echo esc_attr( $sms_filters['date_to'] ); ?>" class="rlm-input" title="<?php esc_attr_e( 'To date', 'royal-lead-manager' ); ?>" />
				<div class="rlm-filter-actions">
					<button type="submit" class="rlm-btn rlm-btn-primary"><?php esc_html_e( 'Filter', 'royal-lead-manager' ); ?></button>
					<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'campaigns', array( 'tab' => 'sms_logs' ) ) ); ?>" class="rlm-btn rlm-btn-ghost"><?php esc_html_e( 'Reset', 'royal-lead-manager' ); ?></a>
				</div>
			</form>

			<div class="rlm-table-wrap">
				<table class="rlm-datatable display rlm-sms-logs-table" style="width:100%" data-page-length="25" data-auto-width="false">
					<thead>
						<tr>
							<th class="rlm-sms-col-date"><?php esc_html_e( 'Date & Time', 'royal-lead-manager' ); ?></th>
							<th class="rlm-sms-col-lead"><?php esc_html_e( 'Lead', 'royal-lead-manager' ); ?></th>
							<th class="rlm-sms-col-phone"><?php esc_html_e( 'Phone', 'royal-lead-manager' ); ?></th>
							<th class="rlm-sms-col-source"><?php esc_html_e( 'Source / Category', 'royal-lead-manager' ); ?></th>
							<th class="rlm-sms-col-parts"><?php esc_html_e( 'Parts', 'royal-lead-manager' ); ?></th>
							<th class="rlm-sms-col-gateway"><?php esc_html_e( 'Gateway', 'royal-lead-manager' ); ?></th>
							<th class="rlm-sms-col-status"><?php esc_html_e( 'Status', 'royal-lead-manager' ); ?></th>
							<th class="rlm-sms-col-error"><?php esc_html_e( 'Error / ID', 'royal-lead-manager' ); ?></th>
							<th class="rlm-sms-col-action" data-orderable="false"><?php esc_html_e( 'Action', 'royal-lead-manager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $sms_logs as $log ) : ?>
							<?php
							$is_sent    = ( 'sent' === $log['status'] );
							$badge_cls  = $is_sent ? 'rlm-badge-success' : 'rlm-badge-danger';
							$src_label  = 'campaign' === $log['source'] ? __( 'Campaign', 'royal-lead-manager' ) : ( 'api' === $log['source'] ? __( 'REST API', 'royal-lead-manager' ) : ucfirst( (string) $log['source'] ) );
							$full_msg   = (string) $log['message'];
							$lead_label = ! empty( $log['lead_name'] ) ? $log['lead_name'] : ( ! empty( $log['lead_id'] ) ? '#' . $log['lead_id'] : '' );
							$gw_label   = '' !== (string) $log['gateway'] ? $log['gateway'] : '—';
							$camp_match = array();
							$camp_link  = '';
							if ( 'campaign' === $log['source'] && preg_match( '/^campaign:(\d+)$/', (string) $log['category'], $camp_match ) ) {
								$camp_link = RLM_Helpers::admin_url( 'campaigns', array( 'view' => (int) $camp_match[1] ) );
							}
							?>
							<tr>
								<td class="rlm-mono rlm-sms-col-date"><?php echo esc_html( $log['date'] ); ?></td>
								<td class="rlm-sms-col-lead">
									<?php if ( ! empty( $log['lead_id'] ) ) : ?>
										<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads', array( 'action' => 'view', 'id' => $log['lead_id'] ) ) ); ?>" class="rlm-lead-name">
											<?php echo esc_html( $lead_label ); ?>
										</a>
									<?php else : ?>
										<span class="rlm-muted">&mdash;</span>
									<?php endif; ?>
								</td>
								<td class="rlm-mono rlm-sms-col-phone"><?php echo esc_html( $log['phone'] ); ?></td>
								<td class="rlm-sms-col-source">
									<span class="rlm-badge rlm-badge-soft"><?php echo esc_html( $src_label ); ?></span>
									<?php if ( '' !== (string) $log['category'] ) : ?>
										<div class="rlm-cell-sub">
											<?php if ( '' !== $camp_link ) : ?>
												<a href="<?php echo esc_url( $camp_link ); ?>"><?php echo esc_html( $log['category'] ); ?></a>
											<?php else : ?>
												<?php echo esc_html( $log['category'] ); ?>
											<?php endif; ?>
										</div>
									<?php endif; ?>
								</td>
								<td class="rlm-sms-col-parts"><?php echo esc_html( (string) $log['parts'] ); ?></td>
								<td class="rlm-sms-col-gateway"><?php echo esc_html( $gw_label ); ?></td>
								<td class="rlm-sms-col-status"><span class="rlm-badge <?php echo esc_attr( $badge_cls ); ?>"><?php echo esc_html( ucfirst( $log['status'] ) ); ?></span></td>
								<td class="rlm-sms-col-error">
									<?php if ( ! empty( $log['error'] ) ) : ?>
										<span style="color:#be123c;" title="<?php echo esc_attr( $log['error'] ); ?>"><?php echo esc_html( $log['error'] ); ?></span>
									<?php elseif ( '' !== (string) $log['gateway_id'] ) : ?>
										<span class="rlm-mono"><?php echo esc_html( $log['gateway_id'] ); ?></span>
									<?php else : ?>
										<span class="rlm-muted">&mdash;</span>
									<?php endif; ?>
								</td>
								<td class="rlm-actions-cell rlm-sms-col-action">
									<button
										type="button"
										class="rlm-icon-btn rlm-js-view-sms-log"
										data-message="<?php echo esc_attr( $full_msg ); ?>"
										data-date="<?php echo esc_attr( $log['date'] ); ?>"
										data-phone="<?php echo esc_attr( $log['phone'] ); ?>"
										data-lead="<?php echo esc_attr( $lead_label ); ?>"
										data-status="<?php echo esc_attr( ucfirst( $log['status'] ) ); ?>"
										data-is-sent="<?php echo $is_sent ? '1' : '0'; ?>"
										data-parts="<?php echo esc_attr( (string) $log['parts'] ); ?>"
										data-gateway="<?php echo esc_attr( $gw_label ); ?>"
										data-error="<?php echo esc_attr( (string) $log['error'] ); ?>"
										data-gateway-id="<?php echo esc_attr( (string) $log['gateway_id'] ); ?>"
										title="<?php esc_attr_e( 'View Message', 'royal-lead-manager' ); ?>"
										aria-label="<?php esc_attr_e( 'View Message', 'royal-lead-manager' ); ?>"
									>
										<span class="dashicons dashicons-visibility"></span>
									</button>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>
	<?php else : ?>
	<section class="rlm-card">
		<div class="rlm-card-header">
			<div>
				<h2><?php esc_html_e( 'All Campaigns', 'royal-lead-manager' ); ?> (<?php echo count( $campaigns ); ?>)</h2>
				<p class="rlm-muted"><?php esc_html_e( 'Campaign queues are processed automatically every 5 minutes by WP-Cron while respecting each campaign\'s hourly throttle.', 'royal-lead-manager' ); ?></p>
			</div>
			<div class="rlm-btn-group">
				<button type="button" class="rlm-btn rlm-btn-primary" data-rlm-drawer-open="rlm-drawer-email-campaign">
					<span class="dashicons dashicons-email-alt"></span> <?php esc_html_e( 'New Email Campaign', 'royal-lead-manager' ); ?>
				</button>
				<button type="button" class="rlm-btn rlm-btn-secondary" data-rlm-drawer-open="rlm-drawer-sms-campaign">
					<span class="dashicons dashicons-smartphone"></span> <?php esc_html_e( 'New SMS Campaign', 'royal-lead-manager' ); ?>
				</button>
				<button type="button" class="rlm-btn rlm-btn-outline rlm-js-run-queue">
					<span class="dashicons dashicons-controls-play"></span> <?php esc_html_e( 'Process Queue Now', 'royal-lead-manager' ); ?>
				</button>
			</div>
		</div>

		<div class="rlm-table-wrap">
			<table class="rlm-datatable display nowrap" style="width:100%" data-page-length="25">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Campaign', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Channel', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Status', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Progress', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Failed', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Unsubscribed', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Throttle', 'royal-lead-manager' ); ?></th>
						<th data-orderable="false"><?php esc_html_e( 'Actions', 'royal-lead-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $campaigns as $c ) : ?>
						<?php $rep = $c['report']; ?>
						<tr>
							<td>
								<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'campaigns', array( 'view' => $c['id'] ) ) ); ?>" class="rlm-lead-name">
									<?php echo esc_html( $c['name'] ); ?>
								</a>
								<div class="rlm-cell-sub"><?php echo esc_html( $c['scheduled_at'] ); ?></div>
							</td>
							<td><span class="rlm-badge rlm-ch-<?php echo esc_attr( $c['channel'] ); ?>"><?php echo esc_html( strtoupper( $c['channel'] ) ); ?></span></td>
							<td><span class="rlm-badge rlm-badge-soft"><?php echo esc_html( ucfirst( $c['status'] ) ); ?></span></td>
							<td><?php echo esc_html( $rep['sent'] . ' / ' . $rep['total'] ); ?></td>
							<td><?php echo esc_html( (string) ( $rep['failed'] + $rep['bounced'] ) ); ?></td>
							<td><?php echo esc_html( (string) $rep['unsubscribed'] ); ?></td>
							<td><?php echo esc_html( $c['throttle_per_hour'] . '/hr' ); ?></td>
							<td class="rlm-actions-cell">
								<div class="rlm-action-group">
									<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'campaigns', array( 'view' => $c['id'] ) ) ); ?>" class="rlm-btn rlm-btn-sm rlm-btn-outline"><?php esc_html_e( 'Report', 'royal-lead-manager' ); ?></a>
									<?php if ( 'running' === $c['status'] ) : ?>
										<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-ghost rlm-js-camp-status" data-id="<?php echo esc_attr( (string) $c['id'] ); ?>" data-status="paused"><?php esc_html_e( 'Pause', 'royal-lead-manager' ); ?></button>
									<?php elseif ( 'paused' === $c['status'] ) : ?>
										<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-primary-outline rlm-js-camp-status" data-id="<?php echo esc_attr( (string) $c['id'] ); ?>" data-status="running"><?php esc_html_e( 'Resume', 'royal-lead-manager' ); ?></button>
									<?php endif; ?>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>

	<!-- Right Slide-Over Drawer: New Email Campaign -->
	<div class="rlm-drawer-overlay" id="rlm-drawer-email-campaign" role="dialog" aria-modal="true" aria-labelledby="rlm-drawer-email-title" aria-hidden="true">
		<div class="rlm-drawer rlm-drawer-lg">
			<div class="rlm-drawer-header">
				<div class="rlm-drawer-header-text">
					<h2 class="rlm-drawer-title" id="rlm-drawer-email-title"><?php esc_html_e( 'New Email Campaign', 'royal-lead-manager' ); ?></h2>
					<p class="rlm-drawer-subtitle"><?php esc_html_e( 'Opted-out and excluded leads are skipped automatically.', 'royal-lead-manager' ); ?></p>
				</div>
				<button type="button" class="rlm-drawer-close" data-rlm-drawer-close aria-label="<?php esc_attr_e( 'Close modal', 'royal-lead-manager' ); ?>" title="<?php esc_attr_e( 'Close', 'royal-lead-manager' ); ?>">
					<span class="dashicons dashicons-no-alt"></span>
				</button>
			</div>

			<?php if ( ! $email_enabled ) : ?>
				<div class="rlm-drawer-body">
					<div class="rlm-notice rlm-notice-warning">
						<span class="dashicons dashicons-lock"></span>
						<div>
							<strong><?php esc_html_e( 'Bulk Email is currently disabled.', 'royal-lead-manager' ); ?></strong>
							<?php esc_html_e( 'Enable it in Settings -> Bulk Email (and configure SMTP on a dedicated subdomain with SPF/DKIM/DMARC).', 'royal-lead-manager' ); ?>
							<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'settings' ) . '#email' ); ?>"><?php esc_html_e( 'Open Email Settings', 'royal-lead-manager' ); ?> &rarr;</a>
						</div>
					</div>
				</div>
				<div class="rlm-drawer-footer">
					<span></span>
					<div class="rlm-drawer-footer-actions">
						<button type="button" class="rlm-btn rlm-btn-ghost" data-rlm-drawer-close><?php esc_html_e( 'Close', 'royal-lead-manager' ); ?></button>
					</div>
				</div>
			<?php else : ?>
				<form method="post" class="rlm-drawer-form rlm-campaign-form" data-channel="email">
					<?php wp_nonce_field( 'rlm_create_campaign' ); ?>
					<input type="hidden" name="rlm_action" value="create_campaign" />
					<input type="hidden" name="channel" value="email" />

					<div class="rlm-drawer-body">
						<div class="rlm-notice rlm-notice-info">
							<span class="dashicons dashicons-info"></span>
							<div><?php esc_html_e( 'Opted-out and Excluded leads are automatically skipped. Every email includes a signed one-click unsubscribe link. Leads with 3 failures are auto-excluded.', 'royal-lead-manager' ); ?></div>
						</div>
						<div class="rlm-form-grid">
							<div class="rlm-field"><label><?php esc_html_e( 'Campaign Name *', 'royal-lead-manager' ); ?></label><input type="text" name="name" required class="rlm-input" /></div>
							<div class="rlm-field">
								<label><?php esc_html_e( 'Email Template *', 'royal-lead-manager' ); ?></label>
								<select name="template_id" id="rlm-email-tpl" required class="rlm-select">
									<?php foreach ( $email_templates as $tpl ) : ?>
										<option value="<?php echo esc_attr( (string) $tpl['id'] ); ?>"><?php echo esc_html( $tpl['name'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="rlm-field"><label><?php esc_html_e( 'Schedule (optional)', 'royal-lead-manager' ); ?></label><input type="datetime-local" name="scheduled_at" class="rlm-input" /></div>
							<div class="rlm-field"><label><?php esc_html_e( 'Throttle per Hour', 'royal-lead-manager' ); ?></label><input type="number" name="throttle_per_hour" value="50" min="1" max="5000" class="rlm-input" /></div>
							<div class="rlm-field"><label><?php esc_html_e( 'Filter: Type', 'royal-lead-manager' ); ?></label><select name="segment_type" class="rlm-select rlm-seg-field"><option value=""><?php esc_html_e( 'Any', 'royal-lead-manager' ); ?></option><?php foreach ( $rlm_types as $s => $l ) : ?><option value="<?php echo esc_attr( $s ); ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></div>
							<div class="rlm-field"><label><?php esc_html_e( 'Filter: Product', 'royal-lead-manager' ); ?></label><select name="segment_product" class="rlm-select rlm-seg-field"><option value=""><?php esc_html_e( 'Any', 'royal-lead-manager' ); ?></option><?php foreach ( $products as $p ) : ?><option value="<?php echo esc_attr( $p ); ?>"><?php echo esc_html( $p ); ?></option><?php endforeach; ?></select></div>
							<div class="rlm-field"><label><?php esc_html_e( 'Filter: Status', 'royal-lead-manager' ); ?></label><select name="segment_status" class="rlm-select rlm-seg-field"><option value=""><?php esc_html_e( 'Any Eligible', 'royal-lead-manager' ); ?></option><?php foreach ( $rlm_statuses as $s => $l ) : if ( in_array( $s, array( 'excluded', 'opted_out' ), true ) ) { continue; } ?><option value="<?php echo esc_attr( $s ); ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></div>
							<div class="rlm-field"><label><?php esc_html_e( 'Filter: Area', 'royal-lead-manager' ); ?></label><select name="segment_area" class="rlm-select rlm-seg-field"><option value=""><?php esc_html_e( 'Any', 'royal-lead-manager' ); ?></option><?php foreach ( $areas as $a ) : ?><option value="<?php echo esc_attr( $a ); ?>"><?php echo esc_html( $a ); ?></option><?php endforeach; ?></select></div>
						</div>
						<div class="rlm-seg-summary" data-for="email" style="margin-top:14px;"></div>
					</div>

					<div class="rlm-drawer-footer">
						<div class="rlm-drawer-footer-actions">
							<button type="button" class="rlm-btn rlm-btn-outline rlm-js-check-segment" data-channel="email"><?php esc_html_e( 'Count Eligible Leads', 'royal-lead-manager' ); ?></button>
							<button type="button" class="rlm-btn rlm-btn-secondary rlm-js-test-email" data-admin-email="<?php echo esc_attr( $admin_email ); ?>"><?php esc_html_e( 'Send Test Email', 'royal-lead-manager' ); ?></button>
						</div>
						<div class="rlm-drawer-footer-actions">
							<button type="button" class="rlm-btn rlm-btn-ghost" data-rlm-drawer-close><?php esc_html_e( 'Close', 'royal-lead-manager' ); ?></button>
							<button type="submit" class="rlm-btn rlm-btn-primary"><?php esc_html_e( 'Launch Email Campaign', 'royal-lead-manager' ); ?></button>
						</div>
					</div>
				</form>
			<?php endif; ?>
		</div>
	</div>

	<!-- Right Slide-Over Drawer: New SMS Campaign -->
	<div class="rlm-drawer-overlay" id="rlm-drawer-sms-campaign" role="dialog" aria-modal="true" aria-labelledby="rlm-drawer-sms-title" aria-hidden="true">
		<div class="rlm-drawer rlm-drawer-lg">
			<div class="rlm-drawer-header">
				<div class="rlm-drawer-header-text">
					<h2 class="rlm-drawer-title" id="rlm-drawer-sms-title"><?php esc_html_e( 'New SMS Campaign', 'royal-lead-manager' ); ?></h2>
					<p class="rlm-drawer-subtitle"><?php esc_html_e( 'Estimate recipients and Bangla SMS parts before launching.', 'royal-lead-manager' ); ?></p>
				</div>
				<button type="button" class="rlm-drawer-close" data-rlm-drawer-close aria-label="<?php esc_attr_e( 'Close modal', 'royal-lead-manager' ); ?>" title="<?php esc_attr_e( 'Close', 'royal-lead-manager' ); ?>">
					<span class="dashicons dashicons-no-alt"></span>
				</button>
			</div>

			<?php if ( ! $sms_enabled ) : ?>
				<div class="rlm-drawer-body">
					<div class="rlm-notice rlm-notice-warning">
						<span class="dashicons dashicons-lock"></span>
						<div>
							<strong><?php esc_html_e( 'Bulk SMS is currently disabled.', 'royal-lead-manager' ); ?></strong>
							<?php esc_html_e( 'Enable it in Settings -> Bulk SMS after reviewing BTRC compliance rules and configuring your SMS gateway.', 'royal-lead-manager' ); ?>
							<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'settings' ) . '#sms' ); ?>"><?php esc_html_e( 'Open SMS Settings', 'royal-lead-manager' ); ?> &rarr;</a>
						</div>
					</div>
				</div>
				<div class="rlm-drawer-footer">
					<span></span>
					<div class="rlm-drawer-footer-actions">
						<button type="button" class="rlm-btn rlm-btn-ghost" data-rlm-drawer-close><?php esc_html_e( 'Close', 'royal-lead-manager' ); ?></button>
					</div>
				</div>
			<?php else : ?>
				<form method="post" class="rlm-drawer-form rlm-campaign-form" data-channel="sms">
					<?php wp_nonce_field( 'rlm_create_campaign' ); ?>
					<input type="hidden" name="rlm_action" value="create_campaign" />
					<input type="hidden" name="channel" value="sms" />

					<div class="rlm-drawer-body">
						<div class="rlm-bulk-bar">
							<span class="rlm-badge rlm-badge-soft">
								<?php printf( esc_html__( 'Provider: %s', 'royal-lead-manager' ), esc_html( $primary_sms_label ) ); ?>
							</span>
							<button type="button" class="rlm-btn rlm-btn-outline rlm-js-sms-balance">
								<span class="dashicons dashicons-money-alt"></span> <?php esc_html_e( 'Check SMS Balance', 'royal-lead-manager' ); ?>
							</button>
						</div>
						<div class="rlm-form-grid">
							<div class="rlm-field"><label><?php esc_html_e( 'Campaign Name *', 'royal-lead-manager' ); ?></label><input type="text" name="name" required class="rlm-input" /></div>
							<div class="rlm-field">
								<label><?php esc_html_e( 'SMS Template *', 'royal-lead-manager' ); ?></label>
								<select name="template_id" id="rlm-sms-tpl" required class="rlm-select">
									<?php foreach ( $sms_templates as $tpl ) : ?>
										<option value="<?php echo esc_attr( (string) $tpl['id'] ); ?>" data-body="<?php echo esc_attr( $tpl['body'] ); ?>"><?php echo esc_html( $tpl['name'] ); ?></option>
									<?php endforeach; ?>
								</select>
								<div id="rlm-camp-sms-counter" class="rlm-sms-counter"></div>
							</div>
							<div class="rlm-field"><label><?php esc_html_e( 'Schedule (optional)', 'royal-lead-manager' ); ?></label><input type="datetime-local" name="scheduled_at" class="rlm-input" /></div>
							<div class="rlm-field"><label><?php esc_html_e( 'Throttle per Hour', 'royal-lead-manager' ); ?></label><input type="number" name="throttle_per_hour" value="100" min="1" max="5000" class="rlm-input" /></div>
							<div class="rlm-field"><label><?php esc_html_e( 'Filter: Type', 'royal-lead-manager' ); ?></label><select name="segment_type" class="rlm-select rlm-seg-field"><option value=""><?php esc_html_e( 'Any', 'royal-lead-manager' ); ?></option><?php foreach ( $rlm_types as $s => $l ) : ?><option value="<?php echo esc_attr( $s ); ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></div>
							<div class="rlm-field"><label><?php esc_html_e( 'Filter: Product', 'royal-lead-manager' ); ?></label><select name="segment_product" class="rlm-select rlm-seg-field"><option value=""><?php esc_html_e( 'Any', 'royal-lead-manager' ); ?></option><?php foreach ( $products as $p ) : ?><option value="<?php echo esc_attr( $p ); ?>"><?php echo esc_html( $p ); ?></option><?php endforeach; ?></select></div>
							<div class="rlm-field"><label><?php esc_html_e( 'Filter: Status', 'royal-lead-manager' ); ?></label><select name="segment_status" class="rlm-select rlm-seg-field"><option value=""><?php esc_html_e( 'Any Eligible', 'royal-lead-manager' ); ?></option><?php foreach ( $rlm_statuses as $s => $l ) : if ( in_array( $s, array( 'excluded', 'opted_out' ), true ) ) { continue; } ?><option value="<?php echo esc_attr( $s ); ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></div>
							<div class="rlm-field"><label><?php esc_html_e( 'Filter: Area', 'royal-lead-manager' ); ?></label><select name="segment_area" class="rlm-select rlm-seg-field"><option value=""><?php esc_html_e( 'Any', 'royal-lead-manager' ); ?></option><?php foreach ( $areas as $a ) : ?><option value="<?php echo esc_attr( $a ); ?>"><?php echo esc_html( $a ); ?></option><?php endforeach; ?></select></div>
						</div>
						<div class="rlm-seg-summary" data-for="sms" style="margin-top:14px;"></div>
						<?php if ( $sms_price > 0 ) : ?>
							<small class="rlm-help" style="display:block;margin-top:8px;"><?php printf( esc_html__( 'Configured unit price: %s per SMS part (Bangla Unicode: 70 chars single / 67 chars multipart).', 'royal-lead-manager' ), esc_html( number_format( $sms_price, 4 ) ) ); ?></small>
						<?php endif; ?>
					</div>

					<div class="rlm-drawer-footer">
						<div class="rlm-drawer-footer-actions">
							<button type="button" class="rlm-btn rlm-btn-outline rlm-js-check-segment" data-channel="sms"><?php esc_html_e( 'Estimate Recipients & Cost', 'royal-lead-manager' ); ?></button>
						</div>
						<div class="rlm-drawer-footer-actions">
							<button type="button" class="rlm-btn rlm-btn-ghost" data-rlm-drawer-close><?php esc_html_e( 'Close', 'royal-lead-manager' ); ?></button>
							<button type="submit" class="rlm-btn rlm-btn-primary"><?php esc_html_e( 'Launch SMS Campaign', 'royal-lead-manager' ); ?></button>
						</div>
					</div>
				</form>
			<?php endif; ?>
		</div>
	</div>
	<?php endif; ?>
<?php endif; ?>
