<?php
/**
 * Lead detail view with profile card, manual WhatsApp composer, quick status/follow-up, and activity timeline.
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
$activity_types = RLM_Helpers::get_activity_type_labels();
$default_wa_msg = ! empty( $wa_templates ) ? RLM_Templates::render( $wa_templates[0]['body'], $lead ) : '';
$wa_url         = RLM_Helpers::build_whatsapp_url( $lead['phone'], $default_wa_msg );
$assigned_user  = ! empty( $lead['assigned_to'] ) ? get_userdata( (int) $lead['assigned_to'] ) : false;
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
						<?php if ( ! empty( $lead['opt_out'] ) ) : ?>
							<span class="rlm-badge rlm-badge-danger"><?php esc_html_e( 'Opted Out', 'royal-lead-manager' ); ?></span>
						<?php endif; ?>
					</div>
				</div>
				<div class="rlm-btn-group">
					<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads', array( 'action' => 'edit', 'id' => $lead['id'] ) ) ); ?>" class="rlm-btn rlm-btn-outline">
						<span class="dashicons dashicons-edit"></span> <?php esc_html_e( 'Edit', 'royal-lead-manager' ); ?>
					</a>
					<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads' ) ); ?>" class="rlm-btn rlm-btn-ghost">&larr; <?php esc_html_e( 'Back', 'royal-lead-manager' ); ?></a>
				</div>
			</div>

			<div class="rlm-detail-grid">
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Phone', 'royal-lead-manager' ); ?></span><strong class="rlm-mono"><?php echo esc_html( $lead['phone'] ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Email', 'royal-lead-manager' ); ?></span><strong><?php echo $lead['email'] ? '<a href="mailto:' . esc_attr( $lead['email'] ) . '">' . esc_html( $lead['email'] ) . '</a>' : '—'; ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Area', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( $lead['area'] ? $lead['area'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Product', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( $lead['product'] ? $lead['product'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Source', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( $lead['source'] ? $lead['source'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Assigned To', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( $assigned_user ? $assigned_user->display_name : __( 'Unassigned', 'royal-lead-manager' ) ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Last Contact', 'royal-lead-manager' ); ?></span><strong><?php echo esc_html( $lead['last_contact'] ? $lead['last_contact'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Next Follow-up', 'royal-lead-manager' ); ?></span><strong id="rlm-detail-followup-val"><?php echo esc_html( $lead['next_followup'] ? $lead['next_followup'] : '—' ); ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Website', 'royal-lead-manager' ); ?></span><strong><?php echo $lead['website'] ? '<a href="' . esc_url( $lead['website'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $lead['website'] ) . '</a>' : '—'; ?></strong></div>
				<div><span class="rlm-detail-label"><?php esc_html_e( 'Facebook', 'royal-lead-manager' ); ?></span><strong><?php echo $lead['facebook'] ? '<a href="' . esc_url( $lead['facebook'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open Page', 'royal-lead-manager' ) . '</a>' : '—'; ?></strong></div>
			</div>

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
				<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer" class="rlm-btn rlm-btn-whatsapp rlm-js-wa-prompt" id="rlm-detail-wa-link" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>">
					<span class="dashicons dashicons-format-chat"></span> <?php esc_html_e( 'Send WhatsApp', 'royal-lead-manager' ); ?>
				</a>
				<a href="tel:<?php echo esc_attr( $lead['phone'] ); ?>" class="rlm-btn rlm-btn-outline">
					<span class="dashicons dashicons-phone"></span> <?php esc_html_e( 'Call', 'royal-lead-manager' ); ?>
				</a>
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
			</div>

			<form id="rlm-add-activity-form" class="rlm-activity-form" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>">
				<div class="rlm-activity-form-row">
					<select name="type" class="rlm-select">
						<?php foreach ( $activity_types as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<textarea name="body" rows="2" class="rlm-textarea" placeholder="<?php esc_attr_e( 'Write a note, call summary, or demo update...', 'royal-lead-manager' ); ?>" required></textarea>
				</div>
				<button type="submit" class="rlm-btn rlm-btn-primary">
					<span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e( 'Log Activity', 'royal-lead-manager' ); ?>
				</button>
			</form>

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
				<h2><?php esc_html_e( 'Quick Update', 'royal-lead-manager' ); ?></h2>
			</div>
			<form id="rlm-quick-update-form" class="rlm-stack-form" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>">
				<div class="rlm-field">
					<label><?php esc_html_e( 'Status', 'royal-lead-manager' ); ?></label>
					<select name="status" class="rlm-select">
						<?php foreach ( $rlm_statuses as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $lead['status'], $slug ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="rlm-field">
					<label><?php esc_html_e( 'WhatsApp Status', 'royal-lead-manager' ); ?></label>
					<select name="whatsapp_status" class="rlm-select">
						<option value="unknown" <?php selected( $lead['whatsapp_status'], 'unknown' ); ?>><?php esc_html_e( 'Unknown', 'royal-lead-manager' ); ?></option>
						<option value="yes" <?php selected( $lead['whatsapp_status'], 'yes' ); ?>><?php esc_html_e( 'Yes', 'royal-lead-manager' ); ?></option>
						<option value="no" <?php selected( $lead['whatsapp_status'], 'no' ); ?>><?php esc_html_e( 'No', 'royal-lead-manager' ); ?></option>
					</select>
				</div>
				<div class="rlm-field">
					<label><?php esc_html_e( 'Next Follow-up Date', 'royal-lead-manager' ); ?></label>
					<input type="date" name="next_followup" value="<?php echo esc_attr( $lead['next_followup'] ? $lead['next_followup'] : '' ); ?>" class="rlm-input" />
				</div>
				<div class="rlm-field">
					<label class="rlm-checkbox-label">
						<input type="checkbox" name="opt_out" value="1" <?php checked( (int) $lead['opt_out'], 1 ); ?> />
						<span><?php esc_html_e( 'Opt-out from bulk campaigns', 'royal-lead-manager' ); ?></span>
					</label>
				</div>
				<button type="submit" class="rlm-btn rlm-btn-primary rlm-btn-block">
					<?php esc_html_e( 'Save Changes', 'royal-lead-manager' ); ?>
				</button>
			</form>
		</section>

		<?php if ( ! empty( $wa_templates ) ) : ?>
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
