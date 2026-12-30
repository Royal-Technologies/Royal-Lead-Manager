<?php
/**
 * Lead detail view with profile card, manual WhatsApp composer, read-only quick summary,
 * activity timeline, and right-slide-over drawers for Quick Update & Log Activity.
 *
 * @package Royal_Lead_Manager
 *
 * @var array   $lead
 * @var array[] $activities
 * @var array[] $wa_templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rlm_statuses   = RLM_Settings::get_statuses();
$rlm_types      = RLM_Settings::get_lead_types();
$rlm_channels   = RLM_Helpers::get_outreach_channels();
$activity_types = RLM_Helpers::get_activity_type_labels();
$has_phone      = '' !== trim( (string) $lead['phone'] );
$default_wa_msg = ( $has_phone && ! empty( $wa_templates ) ) ? RLM_Templates::render( $wa_templates[0]['body'], $lead ) : '';
$wa_url         = $has_phone ? RLM_Helpers::build_whatsapp_url( $lead['phone'], $default_wa_msg ) : '';
$assigned_user  = ! empty( $lead['assigned_to'] ) ? get_userdata( (int) $lead['assigned_to'] ) : false;
$wa_labels      = array(
	'unknown' => __( 'Unknown', 'royal-lead-manager' ),
	'yes'     => __( 'Yes', 'royal-lead-manager' ),
	'no'      => __( 'No', 'royal-lead-manager' ),
);
$wa_label       = isset( $wa_labels[ $lead['whatsapp_status'] ] ) ? $wa_labels[ $lead['whatsapp_status'] ] : ucfirst( $lead['whatsapp_status'] );
?>

<div class="rlm-grid-detail">
	<div>
		<section class="rlm-card">
			<div class="rlm-card-header">
				<div>
					<h2 class="rlm-detail-name"><?php echo esc_html( $lead['name'] ); ?></h2>
					<div class="rlm-chip-row">
						<span class="rlm-badge rlm-status-<?php echo esc_attr( sanitize_html_class( $lead['status'] ) ); ?>" id="rlm-detail-status-badge">
							<?php echo esc_html( isset( $rlm_statuses[ $lead['status'] ] ) ? $rlm_statuses[ $lead['status'] ] : $lead['status'] ); ?>
						</span>
						<span class="rlm-badge rlm-badge-soft">
							<?php echo esc_html( isset( $rlm_types[ $lead['type'] ] ) ? $rlm_types[ $lead['type'] ] : $lead['type'] ); ?>
						</span>
						<?php
						$rlm_score_val = isset( $lead['score'] ) ? (int) $lead['score'] : 0;
						$rlm_s_bucket  = RLM_Scoring::bucket( $rlm_score_val );
						$rlm_s_cls     = 'hot' === $rlm_s_bucket['key'] ? 'rlm-badge-danger' : ( 'warm' === $rlm_s_bucket['key'] ? 'rlm-badge-warning' : 'rlm-badge-neutral' );
						?>
						<span class="rlm-badge <?php echo esc_attr( $rlm_s_cls ); ?>">
							<?php echo esc_html( $rlm_score_val . ' pts · ' . $rlm_s_bucket['label'] ); ?>
						</span>
						<span class="rlm-badge rlm-badge-danger" id="rlm-detail-optout-badge" style="<?php echo ! empty( $lead['opt_out'] ) ? '' : 'display:none;'; ?>"><?php esc_html_e( 'Opted Out', 'royal-lead-manager' ); ?></span>
					</div>
				</div>
				<div class="rlm-btn-group">
					<button type="button" class="rlm-btn rlm-btn-outline rlm-js-open-lead-edit" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>">
						<span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Edit', 'royal-lead-manager' ); ?>
					</button>
					<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads' ) ); ?>" class="rlm-btn rlm-btn-ghost">&larr; <?php esc_html_e( 'Back', 'royal-lead-manager' ); ?></a>
				</div>
			</div>

			<div class="rlm-detail-grid">
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Phone', 'royal-lead-manager' ); ?></span><strong class="rlm-mono"><?php echo $has_phone ? esc_html( $lead['phone'] ) : '—'; ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Email', 'royal-lead-manager' ); ?></span><strong><?php echo $lead['email'] ? '<a href="mailto:' . esc_attr( $lead['email'] ) . '">' . esc_html( $lead['email'] ) . '</a>' : '—'; ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Country', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( ! empty( $lead['country'] ) ? $lead['country'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Outreach Channel', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( ! empty( $lead['outreach_channel'] ) ? ( isset( $rlm_channels[ $lead['outreach_channel'] ] ) ? $rlm_channels[ $lead['outreach_channel'] ] : RLM_Helpers::humanize_slug( $lead['outreach_channel'] ) ) : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Area', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( $lead['area'] ? $lead['area'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Segment', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( ! empty( $lead['segment'] ) ? $lead['segment'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Priority Tier', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( ! empty( $lead['priority_tier'] ) ? $lead['priority_tier'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'ICP Score', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( ( isset( $lead['icp_score'] ) && null !== $lead['icp_score'] && '' !== $lead['icp_score'] ) ? (string) $lead['icp_score'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Product', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( $lead['product'] ? $lead['product'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Relevant Offer', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( ! empty( $lead['relevant_offer'] ) ? $lead['relevant_offer'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Source', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( $lead['source'] ? $lead['source'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Assigned To', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( $assigned_user ? $assigned_user->display_name : __( 'Unassigned', 'royal-lead-manager' ) ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Last Contact', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( $lead['last_contact'] ? $lead['last_contact'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Next Follow-up', 'royal-lead-manager' ); ?></span><strong id="rlm-detail-followup-val"><?php echo esc_html( $lead['next_followup'] ? $lead['next_followup'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Website', 'royal-lead-manager' ); ?></span><strong><?php echo $lead['website'] ? '<a href="' . esc_url( $lead['website'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $lead['website'] ) . '</a>' : '—'; ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Contact Form URL', 'royal-lead-manager' ); ?></span><strong><?php echo ! empty( $lead['contact_form_url'] ) ? '<a href="' . esc_url( $lead['contact_form_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $lead['contact_form_url'] ) . '</a>' : '—'; ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Facebook', 'royal-lead-manager' ); ?></span><strong><?php echo $lead['facebook'] ? '<a href="' . esc_url( $lead['facebook'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open Page', 'royal-lead-manager' ) . '</a>' : '—'; ?></strong></div>
			</div>

			<?php
			$rlm_lead_tags = RLM_Helpers::decode_tags( isset( $lead['tags'] ) ? $lead['tags'] : '' );
			if ( ! empty( $rlm_lead_tags ) ) :
				?>
				<div class="rlm-detail-block">
					<span class="rlm-detail-label"><?php esc_html_e( 'Tags', 'royal-lead-manager' ); ?></span>
					<div class="rlm-chip-row" style="margin-top:6px;">
						<?php foreach ( $rlm_lead_tags as $tg ) : ?>
							<span class="rlm-badge rlm-badge-neutral">#<?php echo esc_html( $tg ); ?></span>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php
			$rlm_cf_defs = RLM_Settings::get_custom_fields();
			$rlm_cf_vals = RLM_Leads::get_custom_fields_of( $lead );
			$rlm_cf_show = array();
			foreach ( $rlm_cf_defs as $cf_k => $cf_lbl ) {
				if ( isset( $rlm_cf_vals[ $cf_k ] ) && '' !== $rlm_cf_vals[ $cf_k ] ) {
					$rlm_cf_show[ $cf_lbl ] = $rlm_cf_vals[ $cf_k ];
				}
			}
			if ( ! empty( $rlm_cf_show ) ) :
				?>
				<div class="rlm-detail-block">
					<span class="rlm-detail-label"><?php esc_html_e( 'Custom Fields', 'royal-lead-manager' ); ?></span>
					<div class="rlm-detail-grid" style="margin-top:6px;">
						<?php foreach ( $rlm_cf_show as $cf_lbl => $cf_val ) : ?>
							<div><span class="rlm-detail-label"><?php echo esc_html( $cf_lbl ); ?></span><strong><?php echo esc_html( $cf_val ); ?></strong></div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $lead['buying_signal'] ) ) : ?>
				<div class="rlm-detail-block">
					<span class="rlm-detail-label"><?php esc_html_e( 'Buying Signal', 'royal-lead-manager' ); ?></span>
					<p><?php echo nl2br( esc_html( $lead['buying_signal'] ) ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $lead['confirmation_evidence'] ) ) : ?>
				<div class="rlm-detail-block">
					<span class="rlm-detail-label"><?php esc_html_e( 'Confirmation Evidence', 'royal-lead-manager' ); ?></span>
					<p><?php echo nl2br( esc_html( $lead['confirmation_evidence'] ) ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $lead['address'] ) ) : ?>
				<div class="rlm-detail-block">
					<span class="rlm-detail-label"><?php esc_html_e( 'Address', 'royal-lead-manager' ); ?></span>
					<p><?php echo nl2br( esc_html( $lead['address'] ) ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $lead['notes'] ) ) : ?>
				<div class="rlm-detail-block">
					<span class="rlm-detail-label"><?php esc_html_e( 'Notes', 'royal-lead-manager' ); ?></span>
					<p><?php echo nl2br( esc_html( $lead['notes'] ) ); ?></p>
				</div>
			<?php endif; ?>

			<div class="rlm-quick-actions-box">
				<?php if ( $has_phone ) : ?>
					<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer" class="rlm-btn rlm-btn-whatsapp rlm-js-wa-prompt" id="rlm-detail-wa-link" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>">
						<span class="dashicons dashicons-format-chat"></span> <?php esc_html_e( 'Send WhatsApp', 'royal-lead-manager' ); ?>
					</a>
					<a href="tel:<?php echo esc_attr( $lead['phone'] ); ?>" class="rlm-btn rlm-btn-outline">
						<span class="dashicons dashicons-phone"></span> <?php esc_html_e( 'Call', 'royal-lead-manager' ); ?>
					</a>
				<?php endif; ?>
				<?php if ( ! empty( $lead['contact_form_url'] ) ) : ?>
					<a href="<?php echo esc_url( $lead['contact_form_url'] ); ?>" target="_blank" rel="noopener noreferrer" class="rlm-btn rlm-btn-primary">
						<span class="dashicons dashicons-external"></span> <?php esc_html_e( 'Open Contact Form', 'royal-lead-manager' ); ?>
					</a>
				<?php endif; ?>
				<?php if ( ! empty( $lead['email'] ) ) : ?>
					<a href="mailto:<?php echo esc_attr( $lead['email'] ); ?>" class="rlm-btn rlm-btn-outline">
						<span class="dashicons dashicons-email"></span> <?php esc_html_e( 'Email', 'royal-lead-manager' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</section>

		<section class="rlm-card">
			<div class="rlm-card-header">
				<h2><?php esc_html_e( 'Activity Timeline', 'royal-lead-manager' ); ?></h2>
				<button type="button" class="rlm-btn rlm-btn-primary rlm-btn-sm" data-rlm-drawer-open="rlm-drawer-activity">
					<span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e( 'Log Activity', 'royal-lead-manager' ); ?>
				</button>
			</div>

			<div class="rlm-timeline" id="rlm-timeline">
				<?php if ( empty( $activities ) ) : ?>
					<p class="rlm-muted" id="rlm-timeline-empty"><?php esc_html_e( 'No activities logged yet.', 'royal-lead-manager' ); ?></p>
				<?php else : ?>
					<?php foreach ( $activities as $act ) : ?>
						<?php
						$u      = ! empty( $act['user_id'] ) ? get_userdata( (int) $act['user_id'] ) : false;
						$author = $u ? $u->display_name : __( 'System', 'royal-lead-manager' );
						$tlabel = isset( $activity_types[ $act['type'] ] ) ? $activity_types[ $act['type'] ] : $act['type'];
						?>
						<div class="rlm-timeline-item">
							<div class="rlm-timeline-dot rlm-dot-<?php echo esc_attr( sanitize_html_class( $act['type'] ) ); ?>"></div>
							<div class="rlm-timeline-body">
								<div class="rlm-timeline-meta">
									<strong><?php echo esc_html( $tlabel ); ?></strong>
									<span><?php echo esc_html( $author ); ?> &middot; <?php echo esc_html( $act['created_at'] ); ?></span>
								</div>
								<p><?php echo nl2br( esc_html( $act['body'] ) ); ?></p>
							</div>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</section>
	</div>

	<aside>
		<section class="rlm-card">
			<div class="rlm-card-header">
				<h2><?php esc_html_e( 'Quick Status', 'royal-lead-manager' ); ?></h2>
				<button type="button" class="rlm-btn rlm-btn-outline rlm-btn-sm" data-rlm-drawer-open="rlm-drawer-quick-update">
					<span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Update', 'royal-lead-manager' ); ?>
				</button>
			</div>
			<div class="rlm-summary-list">
				<div class="rlm-summary-row">
					<span><?php esc_html_e( 'Pipeline Status', 'royal-lead-manager' ); ?></span>
					<strong id="rlm-summary-status"><?php echo esc_html( isset( $rlm_statuses[ $lead['status'] ] ) ? $rlm_statuses[ $lead['status'] ] : $lead['status'] ); ?></strong>
				</div>
				<div class="rlm-summary-row">
					<span><?php esc_html_e( 'WhatsApp', 'royal-lead-manager' ); ?></span>
					<strong id="rlm-summary-wa"><?php echo esc_html( $wa_label ); ?></strong>
				</div>
				<div class="rlm-summary-row">
					<span><?php esc_html_e( 'Next Follow-up', 'royal-lead-manager' ); ?></span>
					<strong id="rlm-summary-followup"><?php echo esc_html( $lead['next_followup'] ? $lead['next_followup'] : '—' ); ?></strong>
				</div>
				<div class="rlm-summary-row">
					<span><?php esc_html_e( 'Campaign Opt-out', 'royal-lead-manager' ); ?></span>
					<strong id="rlm-summary-optout"><?php echo ! empty( $lead['opt_out'] ) ? esc_html__( 'Yes', 'royal-lead-manager' ) : esc_html__( 'No', 'royal-lead-manager' ); ?></strong>
				</div>
			</div>
		</section>

		<?php if ( $has_phone && ! empty( $wa_templates ) ) : ?>
			<section class="rlm-card">
				<div class="rlm-card-header">
					<h2><?php esc_html_e( 'WhatsApp Template Message', 'royal-lead-manager' ); ?></h2>
				</div>
				<div class="rlm-stack-form">
					<div class="rlm-field">
						<select id="rlm-detail-wa-tpl" class="rlm-select" data-phone="<?php echo esc_attr( RLM_Helpers::phone_to_international( $lead['phone'] ) ); ?>">
							<?php foreach ( $wa_templates as $tpl ) : ?>
								<option value="<?php echo esc_attr( RLM_Templates::render( $tpl['body'], $lead ) ); ?>"><?php echo esc_html( $tpl['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<textarea id="rlm-detail-wa-text" rows="6" class="rlm-textarea"><?php echo esc_textarea( $default_wa_msg ); ?></textarea>
				</div>
			</section>
		<?php endif; ?>
	</aside>
</div>

<!-- Right Slide-Over Drawer: Log Activity -->
<div class="rlm-drawer-overlay" id="rlm-drawer-activity" role="dialog" aria-modal="true" aria-labelledby="rlm-drawer-activity-title" aria-hidden="true">
	<div class="rlm-drawer rlm-drawer-sm">
		<div class="rlm-drawer-header">
			<div class="rlm-drawer-header-text">
				<h2 class="rlm-drawer-title" id="rlm-drawer-activity-title"><?php esc_html_e( 'Log Activity', 'royal-lead-manager' ); ?></h2>
				<p class="rlm-drawer-subtitle"><?php echo esc_html( $lead['name'] ); ?></p>
			</div>
			<button type="button" class="rlm-drawer-close" data-rlm-drawer-close aria-label="<?php esc_attr_e( 'Close modal', 'royal-lead-manager' ); ?>" title="<?php esc_attr_e( 'Close', 'royal-lead-manager' ); ?>">
				<span class="dashicons dashicons-no-alt"></span>
			</button>
		</div>

		<form id="rlm-add-activity-form" class="rlm-drawer-form" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>">
			<div class="rlm-drawer-body">
				<div class="rlm-stack-form">
					<div class="rlm-field">
						<label for="rlm-act-type"><?php esc_html_e( 'Activity Type', 'royal-lead-manager' ); ?></label>
						<select id="rlm-act-type" name="type" class="rlm-select">
							<?php foreach ( $activity_types as $slug => $label ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="rlm-field">
						<label for="rlm-act-body"><?php esc_html_e( 'Details *', 'royal-lead-manager' ); ?></label>
						<textarea id="rlm-act-body" name="body" rows="5" class="rlm-textarea" placeholder="<?php esc_attr_e( 'Write a note, call summary, or demo update...', 'royal-lead-manager' ); ?>" required></textarea>
					</div>
				</div>
			</div>
			<div class="rlm-drawer-footer">
				<span class="rlm-muted"><?php esc_html_e( 'Saved to lead timeline immediately.', 'royal-lead-manager' ); ?></span>
				<div class="rlm-drawer-footer-actions">
					<button type="button" class="rlm-btn rlm-btn-ghost" data-rlm-drawer-close><?php esc_html_e( 'Close', 'royal-lead-manager' ); ?></button>
					<button type="submit" class="rlm-btn rlm-btn-primary">
						<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Activity', 'royal-lead-manager' ); ?>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>

<!-- Right Slide-Over Drawer: Quick Update -->
<div class="rlm-drawer-overlay" id="rlm-drawer-quick-update" role="dialog" aria-modal="true" aria-labelledby="rlm-drawer-quick-title" aria-hidden="true">
	<div class="rlm-drawer rlm-drawer-sm">
		<div class="rlm-drawer-header">
			<div class="rlm-drawer-header-text">
				<h2 class="rlm-drawer-title" id="rlm-drawer-quick-title"><?php esc_html_e( 'Quick Update', 'royal-lead-manager' ); ?></h2>
				<p class="rlm-drawer-subtitle"><?php echo esc_html( $lead['name'] ); ?></p>
			</div>
			<button type="button" class="rlm-drawer-close" data-rlm-drawer-close aria-label="<?php esc_attr_e( 'Close modal', 'royal-lead-manager' ); ?>" title="<?php esc_attr_e( 'Close', 'royal-lead-manager' ); ?>">
				<span class="dashicons dashicons-no-alt"></span>
			</button>
		</div>

		<form id="rlm-quick-update-form" class="rlm-drawer-form" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>">
			<div class="rlm-drawer-body">
				<div class="rlm-stack-form">
					<div class="rlm-field">
						<label for="rlm-qu-status"><?php esc_html_e( 'Status', 'royal-lead-manager' ); ?></label>
						<select id="rlm-qu-status" name="status" class="rlm-select">
							<?php foreach ( $rlm_statuses as $slug => $label ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $lead['status'], $slug ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="rlm-field">
						<label for="rlm-qu-wa"><?php esc_html_e( 'WhatsApp Status', 'royal-lead-manager' ); ?></label>
						<select id="rlm-qu-wa" name="whatsapp_status" class="rlm-select">
							<option value="unknown" <?php selected( $lead['whatsapp_status'], 'unknown' ); ?>><?php esc_html_e( 'Unknown', 'royal-lead-manager' ); ?></option>
							<option value="yes" <?php selected( $lead['whatsapp_status'], 'yes' ); ?>><?php esc_html_e( 'Yes', 'royal-lead-manager' ); ?></option>
							<option value="no" <?php selected( $lead['whatsapp_status'], 'no' ); ?>><?php esc_html_e( 'No', 'royal-lead-manager' ); ?></option>
						</select>
					</div>
					<div class="rlm-field">
						<label for="rlm-qu-followup"><?php esc_html_e( 'Next Follow-up Date', 'royal-lead-manager' ); ?></label>
						<input id="rlm-qu-followup" type="date" name="next_followup" value="<?php echo esc_attr( $lead['next_followup'] ? $lead['next_followup'] : '' ); ?>" class="rlm-input" />
					</div>
					<div class="rlm-field">
						<label class="rlm-checkbox-label">
							<input type="checkbox" name="opt_out" value="1" <?php checked( (int) $lead['opt_out'], 1 ); ?> />
							<span><?php esc_html_e( 'Opt-out from bulk campaigns', 'royal-lead-manager' ); ?></span>
						</label>
					</div>
				</div>
			</div>
			<div class="rlm-drawer-footer">
				<span></span>
				<div class="rlm-drawer-footer-actions">
					<button type="button" class="rlm-btn rlm-btn-ghost" data-rlm-drawer-close><?php esc_html_e( 'Close', 'royal-lead-manager' ); ?></button>
					<button type="submit" class="rlm-btn rlm-btn-primary">
						<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Changes', 'royal-lead-manager' ); ?>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>
