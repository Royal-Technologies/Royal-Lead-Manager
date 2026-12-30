<?php
/**
 * Dashboard view: KPI cards, follow-ups due, CSS bar breakdowns, inline SVG 30-day activity chart.
 *
 * @package Royal_Lead_Manager
 *
 * @var array   $stats
 * @var array   $sms_stats
 * @var array[] $due_leads
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rlm_statuses = RLM_Settings::get_statuses();
$rlm_types    = RLM_Settings::get_lead_types();
$today        = RLM_Helpers::today();

$kpis = array(
	array(
		'label' => __( 'Total Leads', 'royal-lead-manager' ),
		'value' => $stats['total'],
		'tone'  => 'blue',
		'icon'  => 'dashicons-groups',
		'url'   => RLM_Helpers::admin_url( 'leads' ),
	),
	array(
		'label' => __( 'New Leads', 'royal-lead-manager' ),
		'value' => $stats['new'],
		'tone'  => 'indigo',
		'icon'  => 'dashicons-star-filled',
		'url'   => RLM_Helpers::admin_url( 'leads', array( 'status' => 'new' ) ),
	),
	array(
		'label' => __( 'Contacted', 'royal-lead-manager' ),
		'value' => $stats['contacted'],
		'tone'  => 'sky',
		'icon'  => 'dashicons-email-alt',
		'url'   => RLM_Helpers::admin_url( 'leads', array( 'status' => 'contacted' ) ),
	),
	array(
		'label' => __( 'Replied', 'royal-lead-manager' ),
		'value' => $stats['replied'],
		'tone'  => 'teal',
		'icon'  => 'dashicons-format-chat',
		'url'   => RLM_Helpers::admin_url( 'leads', array( 'status' => 'replied' ) ),
	),
	array(
		'label' => __( 'Demos Booked', 'royal-lead-manager' ),
		'value' => $stats['demos'],
		'tone'  => 'amber',
		'icon'  => 'dashicons-video-alt3',
		'url'   => RLM_Helpers::admin_url( 'leads', array( 'status' => 'demo_booked' ) ),
	),
	array(
		'label' => __( 'Clients Won', 'royal-lead-manager' ),
		'value' => $stats['clients'],
		'tone'  => 'emerald',
		'icon'  => 'dashicons-awards',
		'url'   => RLM_Helpers::admin_url( 'leads', array( 'status' => 'client' ) ),
	),
	array(
		'label' => __( 'Follow-ups Due Today', 'royal-lead-manager' ),
		'value' => $stats['followups_due_today'],
		'tone'  => $stats['followups_overdue'] > 0 ? 'rose' : 'slate',
		'icon'  => 'dashicons-calendar-alt',
		'sub'   => $stats['followups_overdue'] > 0
			? sprintf(
				/* translators: %d: overdue count */
				__( '%d overdue', 'royal-lead-manager' ),
				$stats['followups_overdue']
			)
			: __( '0 overdue', 'royal-lead-manager' ),
		'url'   => RLM_Helpers::admin_url( 'followups', array( 'filter' => 'due' ) ),
	),
	array(
		'label' => __( 'WhatsApp Yes / No', 'royal-lead-manager' ),
		'value' => $stats['whatsapp_yes'] . ' / ' . $stats['whatsapp_no'],
		'tone'  => 'whatsapp',
		'icon'  => 'dashicons-yes-alt',
		'sub'   => sprintf(
			/* translators: %d: unknown count */
			__( '%d unknown', 'royal-lead-manager' ),
			$stats['whatsapp_unknown']
		),
		'url'   => RLM_Helpers::admin_url( 'leads', array( 'whatsapp_status' => 'yes' ) ),
	),
);

// Prepare inline SVG 30-day bar chart values.
$chart_data = isset( $stats['activity_30d'] ) ? $stats['activity_30d'] : array();
$max_act    = 1;
foreach ( $chart_data as $pt ) {
	if ( (int) $pt['count'] > $max_act ) {
		$max_act = (int) $pt['count'];
	}
}

$show_onboarding = ( (int) $stats['total'] === 0 && ! get_user_meta( get_current_user_id(), 'rlm_onboarding_dismissed', true ) );
?>

<?php if ( $show_onboarding ) : ?>
	<section class="rlm-card" id="rlm-onboarding-card" style="background:linear-gradient(135deg,#eff6ff 0%,#f0fdf4 100%);border-color:#bfdbfe;">
		<div class="rlm-card-header">
			<div>
				<h2><?php esc_html_e( 'Welcome to Royal Lead Manager!', 'royal-lead-manager' ); ?></h2>
				<p class="rlm-muted"><?php esc_html_e( 'Get started in 3 quick steps:', 'royal-lead-manager' ); ?></p>
			</div>
			<button type="button" class="rlm-btn rlm-btn-ghost rlm-btn-sm rlm-js-dismiss-onboarding"><?php esc_html_e( 'Dismiss', 'royal-lead-manager' ); ?></button>
		</div>
		<div style="display:flex;gap:12px;flex-wrap:wrap;">
			<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'import' ) ); ?>" class="rlm-btn rlm-btn-primary"><?php esc_html_e( '1. Import CSV / Google Sheet', 'royal-lead-manager' ); ?></a>
			<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'settings' ) . '#integrations' ); ?>" class="rlm-btn rlm-btn-outline"><?php esc_html_e( '2. Connect Rafin Forms / CF7', 'royal-lead-manager' ); ?></a>
			<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'templates' ) ); ?>" class="rlm-btn rlm-btn-secondary"><?php esc_html_e( '3. Review Templates', 'royal-lead-manager' ); ?></a>
		</div>
	</section>
<?php endif; ?>

<div class="rlm-kpi-grid">
	<?php foreach ( $kpis as $kpi ) : ?>
		<a href="<?php echo esc_url( $kpi['url'] ); ?>" class="rlm-kpi-card rlm-tone-<?php echo esc_attr( $kpi['tone'] ); ?>">
			<div class="rlm-kpi-head">
				<span class="rlm-kpi-label"><?php echo esc_html( $kpi['label'] ); ?></span>
				<span class="rlm-kpi-icon"><span class="dashicons <?php echo esc_attr( $kpi['icon'] ); ?>"></span></span>
			</div>
			<div class="rlm-kpi-value"><?php echo esc_html( (string) $kpi['value'] ); ?></div>
			<?php if ( ! empty( $kpi['sub'] ) ) : ?>
				<div class="rlm-kpi-sub"><?php echo esc_html( $kpi['sub'] ); ?></div>
			<?php endif; ?>
		</a>
	<?php endforeach; ?>
</div>

<?php
$sms_overview = isset( $sms_stats ) && is_array( $sms_stats )
	? $sms_stats
	: array(
		'total'        => 0,
		'sent'         => 0,
		'failed'       => 0,
		'sent_today'   => 0,
		'failed_today' => 0,
		'parts_sent'   => 0,
		'parts_today'  => 0,
	);
$sms_log_url = RLM_Helpers::admin_url( 'campaigns', array( 'tab' => 'sms_logs' ) );
?>
<section class="rlm-card">
	<div class="rlm-card-header">
		<div>
			<h2><?php esc_html_e( 'SMS Delivery Overview', 'royal-lead-manager' ); ?></h2>
			<p class="rlm-muted"><?php esc_html_e( 'Combined log summary for Campaign and REST API SMS dispatches.', 'royal-lead-manager' ); ?></p>
		</div>
		<a href="<?php echo esc_url( $sms_log_url ); ?>" class="rlm-btn rlm-btn-outline rlm-btn-sm">
			<span class="dashicons dashicons-list-view"></span> <?php esc_html_e( 'View SMS Logs', 'royal-lead-manager' ); ?> &rarr;
		</a>
	</div>
	<div class="rlm-kpi-grid" style="margin-bottom:0;">
		<a href="<?php echo esc_url( add_query_arg( array( 'sms_status' => 'sent', 'sms_from' => $today, 'sms_to' => $today ), $sms_log_url ) ); ?>" class="rlm-kpi-card rlm-tone-emerald">
			<div class="rlm-kpi-head">
				<span class="rlm-kpi-label"><?php esc_html_e( 'SMS Sent Today', 'royal-lead-manager' ); ?></span>
				<span class="rlm-kpi-icon"><span class="dashicons dashicons-smartphone"></span></span>
			</div>
			<div class="rlm-kpi-value"><?php echo esc_html( (string) $sms_overview['sent_today'] ); ?></div>
			<div class="rlm-kpi-sub">
				<?php
				printf(
					/* translators: %d: failed SMS count today */
					esc_html__( '%d failed today', 'royal-lead-manager' ),
					(int) $sms_overview['failed_today']
				);
				?>
			</div>
		</a>
		<a href="<?php echo esc_url( add_query_arg( 'sms_status', 'sent', $sms_log_url ) ); ?>" class="rlm-kpi-card rlm-tone-blue">
			<div class="rlm-kpi-head">
				<span class="rlm-kpi-label"><?php esc_html_e( 'Total SMS Sent', 'royal-lead-manager' ); ?></span>
				<span class="rlm-kpi-icon"><span class="dashicons dashicons-yes-alt"></span></span>
			</div>
			<div class="rlm-kpi-value"><?php echo esc_html( (string) $sms_overview['sent'] ); ?></div>
			<div class="rlm-kpi-sub">
				<?php
				printf(
					/* translators: %d: total logged SMS attempts */
					esc_html__( '%d total logged', 'royal-lead-manager' ),
					(int) $sms_overview['total']
				);
				?>
			</div>
		</a>
		<a href="<?php echo esc_url( add_query_arg( 'sms_status', 'failed', $sms_log_url ) ); ?>" class="rlm-kpi-card rlm-tone-rose">
			<div class="rlm-kpi-head">
				<span class="rlm-kpi-label"><?php esc_html_e( 'SMS Failed', 'royal-lead-manager' ); ?></span>
				<span class="rlm-kpi-icon"><span class="dashicons dashicons-warning"></span></span>
			</div>
			<div class="rlm-kpi-value"><?php echo esc_html( (string) $sms_overview['failed'] ); ?></div>
			<div class="rlm-kpi-sub">
				<?php
				printf(
					/* translators: %d: failed SMS count today */
					esc_html__( '%d today', 'royal-lead-manager' ),
					(int) $sms_overview['failed_today']
				);
				?>
			</div>
		</a>
		<a href="<?php echo esc_url( $sms_log_url ); ?>" class="rlm-kpi-card rlm-tone-indigo">
			<div class="rlm-kpi-head">
				<span class="rlm-kpi-label"><?php esc_html_e( 'SMS Parts Sent', 'royal-lead-manager' ); ?></span>
				<span class="rlm-kpi-icon"><span class="dashicons dashicons-chart-bar"></span></span>
			</div>
			<div class="rlm-kpi-value"><?php echo esc_html( (string) $sms_overview['parts_sent'] ); ?></div>
			<div class="rlm-kpi-sub">
				<?php
				printf(
					/* translators: %d: SMS parts sent today */
					esc_html__( '%d parts today', 'royal-lead-manager' ),
					(int) $sms_overview['parts_today']
				);
				?>
			</div>
		</a>
	</div>
</section>

<div class="rlm-grid-2">
	<section class="rlm-card">
		<div class="rlm-card-header">
			<h2><?php esc_html_e( 'Last 30 Days Activity', 'royal-lead-manager' ); ?></h2>
			<span class="rlm-badge rlm-badge-neutral">
				<?php
				$sum_30 = 0;
				foreach ( $chart_data as $pt ) {
					$sum_30 += (int) $pt['count'];
				}
				printf(
					/* translators: %d: total activities in 30 days */
					esc_html__( '%d total events', 'royal-lead-manager' ),
					(int) $sum_30
				);
				?>
			</span>
		</div>
		<div class="rlm-svg-chart-wrap">
			<svg viewBox="0 0 600 180" class="rlm-svg-chart" role="img" aria-label="<?php esc_attr_e( 'Last 30 Days Activity Chart', 'royal-lead-manager' ); ?>">
				<line x1="0" y1="150" x2="600" y2="150" stroke="#e2e8f0" stroke-width="1" />
				<line x1="0" y1="100" x2="600" y2="100" stroke="#f1f5f9" stroke-width="1" stroke-dasharray="4 4" />
				<line x1="0" y1="50" x2="600" y2="50" stroke="#f1f5f9" stroke-width="1" stroke-dasharray="4 4" />
				<?php
				$chart_count = count( $chart_data );
				$last_idx    = $chart_count - 1;
				$mid_idx     = (int) floor( $last_idx / 2 );
				$bar_slot    = 600 / max( 1, $chart_count );
				$bar_w       = max( 4, $bar_slot - 5 );
				foreach ( $chart_data as $idx => $pt ) :
					$cnt = (int) $pt['count'];
					$h   = $cnt > 0 ? max( 6, round( ( $cnt / $max_act ) * 130 ) ) : 2;
					$x   = round( $idx * $bar_slot + 2, 1 );
					$y   = 150 - $h;
					$fil = $cnt > 0 ? '#2563eb' : '#e2e8f0';
					?>
					<rect x="<?php echo esc_attr( (string) $x ); ?>" y="<?php echo esc_attr( (string) $y ); ?>" width="<?php echo esc_attr( (string) $bar_w ); ?>" height="<?php echo esc_attr( (string) $h ); ?>" rx="3" fill="<?php echo esc_attr( $fil ); ?>">
						<title><?php echo esc_html( $pt['label'] . ': ' . $cnt ); ?></title>
					</rect>
					<?php if ( 0 === $idx || $mid_idx === $idx || $last_idx === $idx ) : ?>
						<?php
						if ( 0 === $idx ) {
							$lbl_x      = $x;
							$lbl_anchor = 'start';
						} elseif ( $last_idx === $idx ) {
							$lbl_x      = $x + $bar_w;
							$lbl_anchor = 'end';
						} else {
							$lbl_x      = $x + ( $bar_w / 2 );
							$lbl_anchor = 'middle';
						}
						?>
						<text x="<?php echo esc_attr( (string) $lbl_x ); ?>" y="170" text-anchor="<?php echo esc_attr( $lbl_anchor ); ?>" font-size="10" fill="#64748b"><?php echo esc_html( $pt['label'] ); ?></text>
					<?php endif; ?>
				<?php endforeach; ?>
			</svg>
		</div>
	</section>

	<section class="rlm-card">
		<div class="rlm-card-header">
			<h2><?php esc_html_e( 'Due & Overdue Follow-ups', 'royal-lead-manager' ); ?></h2>
			<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'followups', array( 'filter' => 'due' ) ) ); ?>" class="rlm-link-btn">
				<?php esc_html_e( 'View All', 'royal-lead-manager' ); ?> &rarr;
			</a>
		</div>
		<?php if ( empty( $due_leads ) ) : ?>
			<div class="rlm-empty-state rlm-empty-compact">
				<span class="dashicons dashicons-yes-alt"></span>
				<p><?php esc_html_e( 'All caught up! No follow-ups due today or overdue.', 'royal-lead-manager' ); ?></p>
			</div>
		<?php else : ?>
			<div class="rlm-mini-list">
				<?php foreach ( $due_leads as $lead ) : ?>
					<?php $is_overdue = ( ! empty( $lead['next_followup'] ) && $lead['next_followup'] < $today ); ?>
					<div class="rlm-mini-item">
						<div class="rlm-mini-main">
							<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads', array( 'action' => 'view', 'id' => $lead['id'] ) ) ); ?>" class="rlm-lead-name">
								<?php echo esc_html( $lead['name'] ); ?>
							</a>
							<div class="rlm-mini-meta">
								<?php $mini_contact = '' !== trim( (string) $lead['phone'] ) ? $lead['phone'] : ( ! empty( $lead['email'] ) ? $lead['email'] : ( ! empty( $lead['website'] ) ? $lead['website'] : '—' ) ); ?>
								<span><?php echo esc_html( $mini_contact ); ?></span>
								<?php if ( ! empty( $lead['country'] ) ) : ?>
									&middot; <span><?php echo esc_html( $lead['country'] ); ?></span>
								<?php endif; ?>
								<?php if ( '' !== $lead['product'] ) : ?>
									&middot; <span><?php echo esc_html( $lead['product'] ); ?></span>
								<?php endif; ?>
							</div>
						</div>
						<div class="rlm-mini-side">
							<span class="rlm-badge <?php echo $is_overdue ? 'rlm-badge-danger' : 'rlm-badge-warning'; ?>">
								<?php echo esc_html( $is_overdue ? __( 'Overdue', 'royal-lead-manager' ) : __( 'Today', 'royal-lead-manager' ) ); ?>
							</span>
							<?php if ( '' !== trim( (string) $lead['phone'] ) ) : ?>
								<a href="<?php echo esc_url( RLM_Helpers::build_whatsapp_url( $lead['phone'] ) ); ?>" target="_blank" rel="noopener noreferrer" class="rlm-icon-btn rlm-icon-wa" title="<?php esc_attr_e( 'WhatsApp', 'royal-lead-manager' ); ?>">
									<span class="dashicons dashicons-format-chat"></span>
								</a>
							<?php elseif ( ! empty( $lead['contact_form_url'] ) ) : ?>
								<a href="<?php echo esc_url( $lead['contact_form_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="rlm-icon-btn" title="<?php esc_attr_e( 'Open Contact Form', 'royal-lead-manager' ); ?>">
									<span class="dashicons dashicons-external"></span>
								</a>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>
</div>

<div class="rlm-grid-3">
	<section class="rlm-card">
		<div class="rlm-card-header">
			<h2><?php esc_html_e( 'Leads by Status', 'royal-lead-manager' ); ?></h2>
		</div>
		<?php
		$max_status = max( 1, ! empty( $stats['by_status'] ) ? max( $stats['by_status'] ) : 1 );
		if ( empty( $stats['by_status'] ) ) :
			?>
			<p class="rlm-muted"><?php esc_html_e( 'No leads recorded yet.', 'royal-lead-manager' ); ?></p>
		<?php else : ?>
			<div class="rlm-bars">
				<?php foreach ( $stats['by_status'] as $st => $cnt ) : ?>
					<?php
					$lbl = isset( $rlm_statuses[ $st ] ) ? $rlm_statuses[ $st ] : RLM_Helpers::humanize_slug( $st );
					$pct = round( ( $cnt / $max_status ) * 100 );
					?>
					<div class="rlm-bar-row">
						<div class="rlm-bar-meta">
							<span><?php echo esc_html( $lbl ); ?></span>
							<strong><?php echo esc_html( (string) $cnt ); ?></strong>
						</div>
						<div class="rlm-bar-track">
							<div class="rlm-bar-fill rlm-fill-status-<?php echo esc_attr( sanitize_html_class( $st ) ); ?>" style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>

	<section class="rlm-card">
		<div class="rlm-card-header">
			<h2><?php esc_html_e( 'Leads by Product', 'royal-lead-manager' ); ?></h2>
		</div>
		<?php
		$max_prod = max( 1, ! empty( $stats['by_product'] ) ? max( $stats['by_product'] ) : 1 );
		if ( empty( $stats['by_product'] ) ) :
			?>
			<p class="rlm-muted"><?php esc_html_e( 'No products tracked yet.', 'royal-lead-manager' ); ?></p>
		<?php else : ?>
			<div class="rlm-bars">
				<?php foreach ( $stats['by_product'] as $prod => $cnt ) : ?>
					<?php $pct = round( ( $cnt / $max_prod ) * 100 ); ?>
					<div class="rlm-bar-row">
						<div class="rlm-bar-meta">
							<span><?php echo esc_html( $prod ); ?></span>
							<strong><?php echo esc_html( (string) $cnt ); ?></strong>
						</div>
						<div class="rlm-bar-track">
							<div class="rlm-bar-fill rlm-fill-indigo" style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>

	<section class="rlm-card">
		<div class="rlm-card-header">
			<h2><?php esc_html_e( 'Leads by Type', 'royal-lead-manager' ); ?></h2>
		</div>
		<?php
		$max_type = max( 1, ! empty( $stats['by_type'] ) ? max( $stats['by_type'] ) : 1 );
		if ( empty( $stats['by_type'] ) ) :
			?>
			<p class="rlm-muted"><?php esc_html_e( 'No lead types recorded yet.', 'royal-lead-manager' ); ?></p>
		<?php else : ?>
			<div class="rlm-bars">
				<?php foreach ( $stats['by_type'] as $tp => $cnt ) : ?>
					<?php
					$lbl = isset( $rlm_types[ $tp ] ) ? $rlm_types[ $tp ] : RLM_Helpers::humanize_slug( $tp );
					$pct = round( ( $cnt / $max_type ) * 100 );
					?>
					<div class="rlm-bar-row">
						<div class="rlm-bar-meta">
							<span><?php echo esc_html( $lbl ); ?></span>
							<strong><?php echo esc_html( (string) $cnt ); ?></strong>
						</div>
						<div class="rlm-bar-track">
							<div class="rlm-bar-fill rlm-fill-emerald" style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>
</div>

<?php
$by_country          = isset( $stats['by_country'] ) && is_array( $stats['by_country'] ) ? $stats['by_country'] : array();
$by_outreach_channel = isset( $stats['by_outreach_channel'] ) && is_array( $stats['by_outreach_channel'] ) ? $stats['by_outreach_channel'] : array();
$channel_labels      = RLM_Helpers::get_outreach_channels();
?>
<div class="rlm-grid-2">
	<section class="rlm-card">
		<div class="rlm-card-header">
			<h2><?php esc_html_e( 'Leads by Country', 'royal-lead-manager' ); ?></h2>
		</div>
		<?php
		$max_country = max( 1, ! empty( $by_country ) ? max( $by_country ) : 1 );
		if ( empty( $by_country ) ) :
			?>
			<p class="rlm-muted"><?php esc_html_e( 'No countries recorded yet.', 'royal-lead-manager' ); ?></p>
		<?php else : ?>
			<div class="rlm-bars">
				<?php foreach ( $by_country as $country_lbl => $cnt ) : ?>
					<?php
					$pct         = round( ( $cnt / $max_country ) * 100 );
					$is_unspec   = ( 'Unspecified' === $country_lbl );
					$country_url = $is_unspec ? '' : RLM_Helpers::admin_url( 'leads', array( 'country' => $country_lbl ) );
					?>
					<?php if ( '' !== $country_url ) : ?>
						<a href="<?php echo esc_url( $country_url ); ?>" class="rlm-bar-row rlm-bar-row-link">
					<?php else : ?>
						<div class="rlm-bar-row">
					<?php endif; ?>
						<div class="rlm-bar-meta">
							<span><?php echo esc_html( $country_lbl ); ?></span>
							<strong><?php echo esc_html( (string) $cnt ); ?></strong>
						</div>
						<div class="rlm-bar-track">
							<div class="rlm-bar-fill rlm-fill-sky" style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></div>
						</div>
					<?php if ( '' !== $country_url ) : ?>
						</a>
					<?php else : ?>
						</div>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>

	<section class="rlm-card">
		<div class="rlm-card-header">
			<h2><?php esc_html_e( 'Leads by Outreach Channel', 'royal-lead-manager' ); ?></h2>
		</div>
		<?php
		$max_ch = max( 1, ! empty( $by_outreach_channel ) ? max( $by_outreach_channel ) : 1 );
		if ( empty( $by_outreach_channel ) ) :
			?>
			<p class="rlm-muted"><?php esc_html_e( 'No outreach channels recorded yet.', 'royal-lead-manager' ); ?></p>
		<?php else : ?>
			<div class="rlm-bars">
				<?php foreach ( $by_outreach_channel as $ch_slug => $cnt ) : ?>
					<?php
					$is_unspec = ( 'unspecified' === $ch_slug );
					$ch_lbl    = $is_unspec
						? __( 'Unspecified', 'royal-lead-manager' )
						: ( isset( $channel_labels[ $ch_slug ] ) ? $channel_labels[ $ch_slug ] : RLM_Helpers::humanize_slug( $ch_slug ) );
					$pct       = round( ( $cnt / $max_ch ) * 100 );
					$ch_url    = $is_unspec ? '' : RLM_Helpers::admin_url( 'leads', array( 'outreach_channel' => $ch_slug ) );
					?>
					<?php if ( '' !== $ch_url ) : ?>
						<a href="<?php echo esc_url( $ch_url ); ?>" class="rlm-bar-row rlm-bar-row-link">
					<?php else : ?>
						<div class="rlm-bar-row">
					<?php endif; ?>
						<div class="rlm-bar-meta">
							<span><?php echo esc_html( $ch_lbl ); ?></span>
							<strong><?php echo esc_html( (string) $cnt ); ?></strong>
						</div>
						<div class="rlm-bar-track">
							<div class="rlm-bar-fill rlm-fill-ch-<?php echo esc_attr( sanitize_html_class( $ch_slug ) ); ?>" style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></div>
						</div>
					<?php if ( '' !== $ch_url ) : ?>
						</a>
					<?php else : ?>
						</div>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>
</div>

<?php if ( ! empty( $stats['by_source'] ) ) : ?>
	<section class="rlm-card">
		<div class="rlm-card-header">
			<h2><?php esc_html_e( 'Source Conversion Report', 'royal-lead-manager' ); ?></h2>
		</div>
		<div class="rlm-table-wrap">
			<table class="widefat striped" style="border:1px solid #e2e8f0;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Source', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Total Leads', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Clients Won', 'royal-lead-manager' ); ?></th>
						<th><?php esc_html_e( 'Conversion Rate', 'royal-lead-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $stats['by_source'] as $sr ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $sr['source'] ); ?></strong></td>
							<td><?php echo esc_html( (string) $sr['total'] ); ?></td>
							<td><?php echo esc_html( (string) $sr['won'] ); ?></td>
							<td><span class="rlm-badge <?php echo $sr['rate'] > 0 ? 'rlm-badge-success' : 'rlm-badge-neutral'; ?>"><?php echo esc_html( $sr['rate'] . '%' ); ?></span></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>
<?php endif; ?>
