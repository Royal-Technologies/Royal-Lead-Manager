<?php
/**
 * Bulk Email & Bulk SMS campaigns view with right-slide-over drawer forms,
 * segment count, SMS counter, cost estimate, balance check, test send, and DataTables reports/queue.
 *
 * @package Royal_Lead_Manager
 *
 * @var bool       $email_enabled
 * @var bool       $sms_enabled
 * @var array[]    $campaigns
 * @var array[]    $email_templates
 * @var array[]    $sms_templates
 * @var string[]   $areas
 * @var string[]   $products
 * @var array|null $view_campaign
 * @var array[]    $queue_items
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
						$cls     = 'sent' === $q['status'] ? 'rlm-badge-success' : ( 'pending' === $q['status'] ? 'rlm-badge-warning' : 'rlm-badge-danger' );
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
