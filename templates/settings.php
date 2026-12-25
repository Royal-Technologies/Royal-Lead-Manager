<?php
/**
 * Settings view with instant client-side tabs, eSMS-compatible Bangladesh SMS providers,
 * API key management, and compliance warnings.
 *
 * @package Royal_Lead_Manager
 *
 * @var array     $settings
 * @var WP_User[] $all_users
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$sms_providers = array(
	'generic'  => __( 'Generic HTTP API (Custom URL & Param Mapping)', 'royal-lead-manager' ),
	'alpha'    => __( 'Alpha SMS (sms.net.bd)', 'royal-lead-manager' ),
	'mimsms'   => __( 'MimSMS (api.mimsms.com)', 'royal-lead-manager' ),
	'bdwebs'   => __( 'BDWebs SMS (bdwebs.com — Auto Bangla Unicode)', 'royal-lead-manager' ),
	'greenweb' => __( 'GreenWeb SMS (greenweb.com.bd)', 'royal-lead-manager' ),
	'smsq'     => __( 'SMSQ (smsq.com.bd)', 'royal-lead-manager' ),
);

$assignable_user_ids = isset( $settings['assignable_users'] ) && is_array( $settings['assignable_users'] )
	? array_map( 'absint', $settings['assignable_users'] )
	: array();
$all_wp_users        = isset( $all_users ) && is_array( $all_users ) ? $all_users : array();
$wp_roles_obj        = wp_roles();
$wp_role_names       = $wp_roles_obj ? $wp_roles_obj->get_names() : array();
?>

<form method="post" id="rlm-settings-form">
	<?php wp_nonce_field( 'rlm_save_settings' ); ?>
	<input type="hidden" name="rlm_action" value="save_settings" />
	<input type="hidden" name="active_tab" id="rlm-settings-active-tab" value="general" />

	<section class="rlm-card" data-rlm-tabs="settings">
		<div class="rlm-tabs" role="tablist">
			<button type="button" class="rlm-tab is-active" data-tab="general"><?php esc_html_e( 'General', 'royal-lead-manager' ); ?></button>
			<button type="button" class="rlm-tab" data-tab="email"><?php esc_html_e( 'Bulk Email', 'royal-lead-manager' ); ?></button>
			<button type="button" class="rlm-tab" data-tab="sms"><?php esc_html_e( 'Bulk SMS (eSMS)', 'royal-lead-manager' ); ?></button>
			<button type="button" class="rlm-tab" data-tab="integrations"><?php esc_html_e( 'Integrations', 'royal-lead-manager' ); ?></button>
			<button type="button" class="rlm-tab" data-tab="api"><?php esc_html_e( 'REST API', 'royal-lead-manager' ); ?></button>
			<button type="button" class="rlm-tab" data-tab="audit"><?php esc_html_e( 'Audit Log', 'royal-lead-manager' ); ?></button>
			<button type="button" class="rlm-tab" data-tab="data"><?php esc_html_e( 'Safety & Data', 'royal-lead-manager' ); ?></button>
		</div>

		<!-- TAB: General -->
		<div class="rlm-tab-panel is-active" data-panel="general">
			<div class="rlm-form-grid">
				<div class="rlm-field">
					<label><?php esc_html_e( 'Company Name', 'royal-lead-manager' ); ?></label>
					<input type="text" name="company_name" value="<?php echo esc_attr( $settings['company_name'] ); ?>" class="rlm-input" />
					<small class="rlm-help"><?php esc_html_e( 'Used by {company} placeholder in templates and email footer.', 'royal-lead-manager' ); ?></small>
				</div>
				<div class="rlm-field">
					<label><?php esc_html_e( 'Sender Name', 'royal-lead-manager' ); ?></label>
					<input type="text" name="sender_name" value="<?php echo esc_attr( $settings['sender_name'] ); ?>" class="rlm-input" />
					<small class="rlm-help"><?php esc_html_e( 'Used by {sender_name} placeholder in templates.', 'royal-lead-manager' ); ?></small>
				</div>
				<div class="rlm-field">
					<label><?php esc_html_e( 'Default Daily Batch Size', 'royal-lead-manager' ); ?></label>
					<input type="number" name="default_batch_size" min="1" max="200" value="<?php echo esc_attr( (string) $settings['default_batch_size'] ); ?>" class="rlm-input" />
				</div>
				<div class="rlm-field">
					<label><?php esc_html_e( 'Lead Types (comma or newline separated)', 'royal-lead-manager' ); ?></label>
					<textarea name="lead_types" rows="3" class="rlm-textarea"><?php echo esc_textarea( implode( "\n", (array) $settings['lead_types'] ) ); ?></textarea>
				</div>
				<div class="rlm-field">
					<label><?php esc_html_e( 'Products List (one per line)', 'royal-lead-manager' ); ?></label>
					<textarea name="product_list" rows="4" class="rlm-textarea"><?php echo esc_textarea( implode( "\n", (array) $settings['product_list'] ) ); ?></textarea>
				</div>
				<div class="rlm-field">
					<label><?php esc_html_e( 'Batch Product Priority Order (one per line)', 'royal-lead-manager' ); ?></label>
					<textarea name="product_priority" rows="4" class="rlm-textarea"><?php echo esc_textarea( implode( "\n", (array) $settings['product_priority'] ) ); ?></textarea>
					<small class="rlm-help"><?php esc_html_e( 'Top listed products are picked first in Today\'s Batch.', 'royal-lead-manager' ); ?></small>
				</div>
				<div class="rlm-field rlm-field-full">
					<label><?php esc_html_e( 'Custom Pipeline Statuses (one slug per line)', 'royal-lead-manager' ); ?></label>
					<textarea name="custom_statuses" rows="2" class="rlm-textarea" placeholder="follow_up_later&#10;warm_lead"><?php echo esc_textarea( implode( "\n", (array) $settings['custom_statuses'] ) ); ?></textarea>
					<small class="rlm-help"><?php esc_html_e( 'Core statuses (new, batch_given, contacted, replied, demo_booked, proposal_sent, client, excluded, opted_out) are always included.', 'royal-lead-manager' ); ?></small>
				</div>

				<div class="rlm-field rlm-field-full">
					<label><?php esc_html_e( 'Custom Lead Fields (one label per line, max 20)', 'royal-lead-manager' ); ?></label>
					<textarea name="custom_fields" rows="3" class="rlm-textarea" placeholder="Student Count&#10;Current Software"><?php echo esc_textarea( implode( "\n", (array) $settings['custom_fields'] ) ); ?></textarea>
					<small class="rlm-help"><?php esc_html_e( 'These extra fields appear on the lead form, lead detail screen, and in exports. Renaming a label creates a new field; old values stay stored.', 'royal-lead-manager' ); ?></small>
				</div>

				<div class="rlm-field rlm-field-full">
					<label class="rlm-checkbox-label">
						<input type="checkbox" name="followup_digest" value="1" <?php checked( ! empty( $settings['followup_digest'] ) ); ?> />
						<span><?php esc_html_e( 'Email a daily follow-up reminder digest to assigned users (and admin for unassigned leads)', 'royal-lead-manager' ); ?></span>
					</label>
					<input type="text" name="digest_extra_emails" value="<?php echo esc_attr( (string) $settings['digest_extra_emails'] ); ?>" class="rlm-input" placeholder="<?php esc_attr_e( 'Extra digest recipients (comma separated emails, optional)', 'royal-lead-manager' ); ?>" />
				</div>

				<div class="rlm-field rlm-field-full rlm-user-picker-field">
					<label><?php esc_html_e( 'Assignable Users ("Assigned To" Dropdown)', 'royal-lead-manager' ); ?></label>
					<small class="rlm-help"><?php esc_html_e( 'Only the WordPress users checked below will appear in the "Assigned To" dropdown on the Lead form and bulk assign actions. Leave all unchecked to show only "Unassigned".', 'royal-lead-manager' ); ?></small>
					<input type="hidden" name="assignable_users_submitted" value="1" />

					<div class="rlm-user-picker-toolbar">
						<input type="search" id="rlm-user-picker-search" class="rlm-input" placeholder="<?php esc_attr_e( 'Search users by name, username, email, or role...', 'royal-lead-manager' ); ?>" autocomplete="off" />
						<div class="rlm-user-picker-actions">
							<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-outline" id="rlm-user-picker-select-all"><?php esc_html_e( 'Select All', 'royal-lead-manager' ); ?></button>
							<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-ghost" id="rlm-user-picker-clear-all"><?php esc_html_e( 'Clear All', 'royal-lead-manager' ); ?></button>
							<span class="rlm-badge rlm-badge-soft" id="rlm-user-picker-count">
								<?php
								$selected_count = count(
									array_intersect(
										$assignable_user_ids,
										array_map(
											function ( $usr ) {
												return (int) $usr->ID;
											},
											$all_wp_users
										)
									)
								);
								printf(
									/* translators: 1: selected users count, 2: total users count */
									esc_html__( '%1$d / %2$d selected', 'royal-lead-manager' ),
									(int) $selected_count,
									count( $all_wp_users )
								);
								?>
							</span>
						</div>
					</div>

					<div class="rlm-user-picker-list" id="rlm-user-picker-list">
						<?php if ( empty( $all_wp_users ) ) : ?>
							<p class="rlm-muted rlm-user-picker-empty"><?php esc_html_e( 'No WordPress users found.', 'royal-lead-manager' ); ?></p>
						<?php else : ?>
							<?php foreach ( $all_wp_users as $wp_u ) : ?>
								<?php
								$uid         = (int) $wp_u->ID;
								$is_checked  = in_array( $uid, $assignable_user_ids, true );
								$role_labels = array();
								if ( ! empty( $wp_u->roles ) && is_array( $wp_u->roles ) ) {
									foreach ( $wp_u->roles as $role_slug ) {
										$role_labels[] = isset( $wp_role_names[ $role_slug ] ) ? translate_user_role( $wp_role_names[ $role_slug ] ) : RLM_Helpers::humanize_slug( $role_slug );
									}
								}
								$role_text   = ! empty( $role_labels ) ? implode( ', ', $role_labels ) : __( 'No role', 'royal-lead-manager' );
								$search_blob = strtolower( $wp_u->display_name . ' ' . $wp_u->user_login . ' ' . $wp_u->user_email . ' ' . $role_text );
								?>
								<label class="rlm-user-picker-item<?php echo $is_checked ? ' is-selected' : ''; ?>" data-search="<?php echo esc_attr( $search_blob ); ?>">
									<input type="checkbox" class="rlm-user-picker-check" name="assignable_users[]" value="<?php echo esc_attr( (string) $uid ); ?>" <?php checked( $is_checked ); ?> />
									<span class="rlm-user-picker-info">
										<span class="rlm-user-picker-name">
											<strong><?php echo esc_html( $wp_u->display_name ); ?></strong>
											<span class="rlm-user-picker-login">@<?php echo esc_html( $wp_u->user_login ); ?></span>
										</span>
										<span class="rlm-user-picker-email"><?php echo esc_html( $wp_u->user_email ); ?></span>
									</span>
									<span class="rlm-badge rlm-badge-neutral rlm-user-picker-role"><?php echo esc_html( $role_text ); ?></span>
								</label>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>

		<!-- TAB: Bulk Email -->
		<div class="rlm-tab-panel" data-panel="email">
			<div class="rlm-notice rlm-notice-warning">
				<span class="dashicons dashicons-email-alt"></span>
				<div>
					<strong><?php esc_html_e( 'Deliverability Best Practice:', 'royal-lead-manager' ); ?></strong>
					<?php esc_html_e( 'Always send bulk emails from a dedicated subdomain (for example, mail.example.com) with properly configured SPF, DKIM, and DMARC records. Never use your primary corporate domain for bulk outreach. Configure Royal SMTP or another SMTP plugin to handle wp_mail delivery.', 'royal-lead-manager' ); ?>
				</div>
			</div>

			<div class="rlm-form-grid">
				<div class="rlm-field rlm-field-full">
					<label class="rlm-checkbox-label">
						<input type="checkbox" name="enable_bulk_email" value="1" <?php checked( (int) $settings['enable_bulk_email'], 1 ); ?> />
						<strong><?php esc_html_e( 'Enable Bulk Email Campaigns (Default: Off)', 'royal-lead-manager' ); ?></strong>
					</label>
				</div>
				<div class="rlm-field">
					<label><?php esc_html_e( 'From Name', 'royal-lead-manager' ); ?></label>
					<input type="text" name="email_from_name" value="<?php echo esc_attr( $settings['email_from_name'] ); ?>" class="rlm-input" />
				</div>
				<div class="rlm-field">
					<label><?php esc_html_e( 'From Email Address', 'royal-lead-manager' ); ?></label>
					<input type="email" name="email_from_email" value="<?php echo esc_attr( $settings['email_from_email'] ); ?>" class="rlm-input" placeholder="news@mail.example.com" />
				</div>
				<div class="rlm-field rlm-field-full">
					<label><?php esc_html_e( 'Unsubscribe Confirmation Page Text', 'royal-lead-manager' ); ?></label>
					<textarea name="unsubscribe_page_text" rows="3" class="rlm-textarea"><?php echo esc_textarea( $settings['unsubscribe_page_text'] ); ?></textarea>
				</div>
			</div>
		</div>

		<!-- TAB: Bulk SMS -->
		<div class="rlm-tab-panel" data-panel="sms">
			<div class="rlm-notice rlm-notice-danger">
				<span class="dashicons dashicons-warning"></span>
				<div>
					<strong><?php esc_html_e( 'BTRC & Opt-Out Compliance Notice:', 'royal-lead-manager' ); ?></strong>
					<?php esc_html_e( 'Follow all Bangladesh Telecommunication Regulatory Commission (BTRC) rules: use only an approved Sender ID / Masking, never send promotional SMS to unknown or purchased lists, and honor opt-out requests immediately. Opt-out keyword replies must be marked manually on the lead record (opt_out = 1 / status = Opted Out).', 'royal-lead-manager' ); ?>
				</div>
			</div>

			<div class="rlm-form-grid">
				<div class="rlm-field rlm-field-full">
					<label class="rlm-checkbox-label">
						<input type="checkbox" name="enable_bulk_sms" value="1" <?php checked( (int) $settings['enable_bulk_sms'], 1 ); ?> />
						<strong><?php esc_html_e( 'Enable Bulk SMS Campaigns (Default: Off)', 'royal-lead-manager' ); ?></strong>
					</label>
				</div>

				<div class="rlm-field rlm-field-full">
					<label for="rlm-sms-provider"><?php esc_html_e( 'SMS Gateway Provider (compatible with eSMS drivers)', 'royal-lead-manager' ); ?></label>
					<select id="rlm-sms-provider" name="sms_provider" class="rlm-select">
						<?php foreach ( $sms_providers as $pkey => $plabel ) : ?>
							<option value="<?php echo esc_attr( $pkey ); ?>" <?php selected( $settings['sms_provider'], $pkey ); ?>><?php echo esc_html( $plabel ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="rlm-field rlm-sms-username-wrap">
					<label><?php esc_html_e( 'Username / Account Email (MimSMS / BDWebs)', 'royal-lead-manager' ); ?></label>
					<input type="text" name="sms_username" value="<?php echo esc_attr( $settings['sms_username'] ); ?>" class="rlm-input" />
				</div>

				<div class="rlm-field">
					<label><?php esc_html_e( 'API Key / Token / Password', 'royal-lead-manager' ); ?></label>
					<input type="password" name="sms_api_key" value="" class="rlm-input" placeholder="<?php echo '' !== $settings['sms_api_key'] ? esc_attr__( '•••••••• (saved — leave blank to keep)', 'royal-lead-manager' ) : ''; ?>" autocomplete="new-password" />
					<?php if ( '' !== $settings['sms_api_key'] ) : ?>
						<label class="rlm-checkbox-label rlm-help"><input type="checkbox" name="sms_api_key_clear" value="1" /> <?php esc_html_e( 'Clear saved API key', 'royal-lead-manager' ); ?></label>
					<?php endif; ?>
				</div>

				<div class="rlm-field">
					<label><?php esc_html_e( 'Approved Sender ID / Masking', 'royal-lead-manager' ); ?></label>
					<input type="text" name="sms_sender_id" value="<?php echo esc_attr( $settings['sms_sender_id'] ); ?>" class="rlm-input" />
				</div>

				<div class="rlm-field rlm-sms-tx-wrap">
					<label><?php esc_html_e( 'MimSMS Transaction Type', 'royal-lead-manager' ); ?></label>
					<select name="sms_transaction_type" class="rlm-select">
						<option value="T" <?php selected( $settings['sms_transaction_type'], 'T' ); ?>><?php esc_html_e( 'T — Transactional', 'royal-lead-manager' ); ?></option>
						<option value="D" <?php selected( $settings['sms_transaction_type'], 'D' ); ?>><?php esc_html_e( 'D — Dynamic', 'royal-lead-manager' ); ?></option>
						<option value="P" <?php selected( $settings['sms_transaction_type'], 'P' ); ?>><?php esc_html_e( 'P — Promotional', 'royal-lead-manager' ); ?></option>
					</select>
				</div>

				<div class="rlm-field">
					<label><?php esc_html_e( 'Per-SMS Price (for cost estimate)', 'royal-lead-manager' ); ?></label>
					<input type="number" step="0.0001" min="0" name="sms_price" value="<?php echo esc_attr( (string) $settings['sms_price'] ); ?>" class="rlm-input" placeholder="0.35" />
				</div>

				<div class="rlm-field rlm-sms-generic-field">
					<label><?php esc_html_e( 'API Endpoint URL', 'royal-lead-manager' ); ?></label>
					<input type="url" name="sms_api_url" value="<?php echo esc_attr( $settings['sms_api_url'] ); ?>" class="rlm-input" placeholder="https://api.example.com/sms/send" />
				</div>

				<div class="rlm-field rlm-sms-generic-field">
					<label><?php esc_html_e( 'Balance Check URL', 'royal-lead-manager' ); ?></label>
					<input type="url" name="sms_balance_url" value="<?php echo esc_attr( $settings['sms_balance_url'] ); ?>" class="rlm-input" placeholder="https://api.example.com/balance" />
				</div>

				<div class="rlm-field rlm-sms-generic-only">
					<label><?php esc_html_e( 'HTTP Method', 'royal-lead-manager' ); ?></label>
					<select name="sms_api_method" class="rlm-select">
						<option value="POST" <?php selected( $settings['sms_api_method'], 'POST' ); ?>>POST</option>
						<option value="GET" <?php selected( $settings['sms_api_method'], 'GET' ); ?>>GET</option>
					</select>
				</div>

				<div class="rlm-field rlm-sms-generic-only">
					<label><?php esc_html_e( 'POST Body Format', 'royal-lead-manager' ); ?></label>
					<select name="sms_body_format" class="rlm-select">
						<option value="form" <?php selected( $settings['sms_body_format'], 'form' ); ?>>Form (x-www-form-urlencoded)</option>
						<option value="json" <?php selected( $settings['sms_body_format'], 'json' ); ?>>JSON</option>
					</select>
				</div>

				<div class="rlm-field rlm-sms-generic-only"><label><?php esc_html_e( 'Param: API Key', 'royal-lead-manager' ); ?></label><input type="text" name="sms_param_api_key" value="<?php echo esc_attr( $settings['sms_param_api_key'] ); ?>" class="rlm-input" /></div>
				<div class="rlm-field rlm-sms-generic-only"><label><?php esc_html_e( 'Param: Sender ID', 'royal-lead-manager' ); ?></label><input type="text" name="sms_param_sender_id" value="<?php echo esc_attr( $settings['sms_param_sender_id'] ); ?>" class="rlm-input" /></div>
				<div class="rlm-field rlm-sms-generic-only"><label><?php esc_html_e( 'Param: Recipient Number', 'royal-lead-manager' ); ?></label><input type="text" name="sms_param_to" value="<?php echo esc_attr( $settings['sms_param_to'] ); ?>" class="rlm-input" /></div>
				<div class="rlm-field rlm-sms-generic-only"><label><?php esc_html_e( 'Param: Message Text', 'royal-lead-manager' ); ?></label><input type="text" name="sms_param_message" value="<?php echo esc_attr( $settings['sms_param_message'] ); ?>" class="rlm-input" /></div>
				<div class="rlm-field rlm-field-full rlm-sms-generic-only">
					<label><?php esc_html_e( 'Extra Static Parameters (JSON or key=value per line)', 'royal-lead-manager' ); ?></label>
					<textarea name="sms_extra_params" rows="2" class="rlm-textarea" placeholder='type=unicode'><?php echo esc_textarea( $settings['sms_extra_params'] ); ?></textarea>
				</div>

				<div class="rlm-field rlm-field-full">
					<button type="button" class="rlm-btn rlm-btn-outline rlm-js-sms-balance">
						<span class="dashicons dashicons-money-alt"></span> <?php esc_html_e( 'Test / Check SMS Balance', 'royal-lead-manager' ); ?>
					</button>
				</div>
			</div>
		</div>

		<!-- TAB: REST API -->
		<div class="rlm-tab-panel" data-panel="api">
			<div class="rlm-notice rlm-notice-info">
				<span class="dashicons dashicons-rest-api"></span>
				<div>
					<strong><?php esc_html_e( 'REST Namespace:', 'royal-lead-manager' ); ?></strong>
					<code><?php echo esc_html( rest_url( 'rlm/v1/' ) ); ?></code>
					&mdash; <?php esc_html_e( 'Authenticate requests with header', 'royal-lead-manager' ); ?> <code>X-RLM-Key: YOUR_KEY</code>.
					<?php esc_html_e( 'Keys are stored securely using HMAC-SHA256 hashing.', 'royal-lead-manager' ); ?>
				</div>
			</div>

			<div class="rlm-form-grid">
				<div class="rlm-field">
					<label><?php esc_html_e( 'Active API Key', 'royal-lead-manager' ); ?></label>
					<div class="rlm-api-key-row">
						<code id="rlm-api-key-prefix" class="rlm-code-box">
							<?php echo ! empty( $settings['api_key_prefix'] ) ? esc_html( $settings['api_key_prefix'] ) : esc_html__( 'No active key', 'royal-lead-manager' ); ?>
						</code>
						<button type="button" id="rlm-regen-key-btn" class="rlm-btn rlm-btn-primary"><?php esc_html_e( 'Generate / Regenerate', 'royal-lead-manager' ); ?></button>
						<button type="button" id="rlm-revoke-key-btn" class="rlm-btn rlm-btn-danger-outline"><?php esc_html_e( 'Revoke', 'royal-lead-manager' ); ?></button>
					</div>
				</div>
				<div class="rlm-field">
					<label><?php esc_html_e( 'Rate Limit (requests per minute per key)', 'royal-lead-manager' ); ?></label>
					<input type="number" name="api_rate_limit" min="5" max="1000" value="<?php echo esc_attr( (string) $settings['api_rate_limit'] ); ?>" class="rlm-input" />
				</div>
			</div>

			<div class="rlm-detail-block">
				<h3><?php esc_html_e( 'Available Endpoints', 'royal-lead-manager' ); ?></h3>
				<div class="rlm-endpoint-list">
					<div><span class="rlm-badge rlm-badge-success">GET</span> <code>/rlm/v1/leads</code> &mdash; <?php esc_html_e( 'List/filter leads with pagination', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-info">POST</span> <code>/rlm/v1/leads</code> &mdash; <?php esc_html_e( 'Create lead (duplicate BD phone rejected with 409)', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-success">GET</span> <code>/rlm/v1/leads/{id}</code> &mdash; <?php esc_html_e( 'Get single lead + activities', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-warning">PATCH</span> <code>/rlm/v1/leads/{id}</code> &mdash; <?php esc_html_e( 'Update lead fields', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-info">POST</span> <code>/rlm/v1/leads/{id}/activity</code> &mdash; <?php esc_html_e( 'Add activity entry', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-success">GET</span> <code>/rlm/v1/batch?count=20</code> &mdash; <?php esc_html_e( 'Pull next non-repeating batch with wa.me URLs', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-success">GET</span> <code>/rlm/v1/stats</code> &mdash; <?php esc_html_e( 'Dashboard metrics & 30-day chart data', 'royal-lead-manager' ); ?></div>
				</div>
			</div>
		</div>

		<!-- TAB: Integrations -->
		<div class="rlm-tab-panel" data-panel="integrations">
			<input type="hidden" name="integrations_submitted" value="1" />
			<div class="rlm-notice rlm-notice-info">
				<span class="dashicons dashicons-plugins-checked"></span>
				<div>
					<strong><?php esc_html_e( 'Auto Lead Capture:', 'royal-lead-manager' ); ?></strong>
					<?php esc_html_e( 'When a visitor submits an enabled form containing a valid Bangladeshi mobile number, it is automatically added (or updated) as a lead with a timeline note.', 'royal-lead-manager' ); ?>
				</div>
			</div>

			<div class="rlm-form-grid">
				<div class="rlm-field rlm-field-full">
					<label class="rlm-checkbox-label">
						<input type="checkbox" name="int_rafin_forms" value="1" <?php checked( ! empty( $settings['int_rafin_forms'] ) ); ?> />
						<strong><?php esc_html_e( 'Rafin Addons Pro — Form Widget', 'royal-lead-manager' ); ?></strong>
					</label>
					<small class="rlm-help">
						<?php esc_html_e( 'Automatically captures Rafin Form submissions saved to the database (rafin_form_entry) AND submissions using the Webhook action. No extra code needed.', 'royal-lead-manager' ); ?>
					</small>
				</div>

				<div class="rlm-field">
					<label class="rlm-checkbox-label">
						<input type="checkbox" name="int_cf7" value="1" <?php checked( ! empty( $settings['int_cf7'] ) ); ?> />
						<span><?php esc_html_e( 'Contact Form 7', 'royal-lead-manager' ); ?></span>
					</label>
				</div>
				<div class="rlm-field">
					<label class="rlm-checkbox-label">
						<input type="checkbox" name="int_wpforms" value="1" <?php checked( ! empty( $settings['int_wpforms'] ) ); ?> />
						<span><?php esc_html_e( 'WPForms', 'royal-lead-manager' ); ?></span>
					</label>
				</div>
				<div class="rlm-field">
					<label class="rlm-checkbox-label">
						<input type="checkbox" name="int_elementor" value="1" <?php checked( ! empty( $settings['int_elementor'] ) ); ?> />
						<span><?php esc_html_e( 'Elementor Pro Forms', 'royal-lead-manager' ); ?></span>
					</label>
				</div>
				<div class="rlm-field">
					<label class="rlm-checkbox-label">
						<input type="checkbox" name="int_woocommerce" value="1" <?php checked( ! empty( $settings['int_woocommerce'] ) ); ?> />
						<span><?php esc_html_e( 'WooCommerce Orders', 'royal-lead-manager' ); ?></span>
					</label>
					<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-outline rlm-js-sync-wc" style="margin-top:6px;">
						<span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Sync Past Orders Now', 'royal-lead-manager' ); ?>
					</button>
				</div>
				<div class="rlm-field rlm-field-full">
					<label><?php esc_html_e( 'Default Tag for Captured Leads', 'royal-lead-manager' ); ?></label>
					<input type="text" name="int_default_tag" value="<?php echo esc_attr( (string) ( isset( $settings['int_default_tag'] ) ? $settings['int_default_tag'] : '' ) ); ?>" class="rlm-input" placeholder="<?php esc_attr_e( 'e.g. website, inbound', 'royal-lead-manager' ); ?>" />
				</div>
			</div>

			<div class="rlm-detail-block">
				<h3><?php esc_html_e( 'Outbound Webhook (Optional)', 'royal-lead-manager' ); ?></h3>
				<div class="rlm-form-grid">
					<div class="rlm-field">
						<label><?php esc_html_e( 'Webhook URL', 'royal-lead-manager' ); ?></label>
						<input type="url" name="webhook_url" value="<?php echo esc_attr( (string) ( isset( $settings['webhook_url'] ) ? $settings['webhook_url'] : '' ) ); ?>" class="rlm-input" placeholder="https://example.com/webhook" />
					</div>
					<div class="rlm-field">
						<label><?php esc_html_e( 'Signing Secret (HMAC-SHA256)', 'royal-lead-manager' ); ?></label>
						<input type="password" name="webhook_secret" value="" autocomplete="new-password" class="rlm-input" placeholder="<?php echo ! empty( $settings['webhook_secret'] ) ? esc_attr__( 'Saved (leave blank to keep)', 'royal-lead-manager' ) : esc_attr__( 'Optional secret key', 'royal-lead-manager' ); ?>" />
						<?php if ( ! empty( $settings['webhook_secret'] ) ) : ?>
							<label class="rlm-checkbox-label"><input type="checkbox" name="webhook_secret_clear" value="1" /> <span><?php esc_html_e( 'Clear saved secret', 'royal-lead-manager' ); ?></span></label>
						<?php endif; ?>
					</div>
					<div class="rlm-field rlm-field-full">
						<label><?php esc_html_e( 'Events', 'royal-lead-manager' ); ?></label>
						<?php $wh_events = isset( $settings['webhook_events'] ) ? (array) $settings['webhook_events'] : array(); ?>
						<div style="display:flex;gap:18px;flex-wrap:wrap;">
							<label class="rlm-checkbox-label"><input type="checkbox" name="webhook_events[]" value="lead_created" <?php checked( in_array( 'lead_created', $wh_events, true ) ); ?> /> <span><?php esc_html_e( 'Lead Created', 'royal-lead-manager' ); ?></span></label>
							<label class="rlm-checkbox-label"><input type="checkbox" name="webhook_events[]" value="status_changed" <?php checked( in_array( 'status_changed', $wh_events, true ) ); ?> /> <span><?php esc_html_e( 'Status Changed', 'royal-lead-manager' ); ?></span></label>
						</div>
					</div>
				</div>
				<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:8px;">
					<small class="rlm-help">
						<?php esc_html_e( 'Inbound form webhook endpoint (requires X-RLM-Key header):', 'royal-lead-manager' ); ?>
						<code><?php echo esc_html( rest_url( 'rlm/v1/webhook/form' ) ); ?></code>
					</small>
					<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-outline rlm-js-test-webhook">
						<span class="dashicons dashicons-rss"></span> <?php esc_html_e( 'Send Test Webhook', 'royal-lead-manager' ); ?>
					</button>
				</div>
			</div>

			<div class="rlm-detail-block">
				<h3><?php esc_html_e( 'Follow-up Digest Test', 'royal-lead-manager' ); ?></h3>
				<button type="button" class="rlm-btn rlm-btn-outline rlm-js-send-digest">
					<span class="dashicons dashicons-email-alt"></span> <?php esc_html_e( 'Send Follow-up Reminder Email Now', 'royal-lead-manager' ); ?>
				</button>
			</div>
		</div>

		<!-- TAB: Audit Log -->
		<div class="rlm-tab-panel" data-panel="audit">
			<?php
			global $wpdb;
			$audit_tbl  = RLM_DB::table( 'activities' );
			$audit_rows = $wpdb->get_results( "SELECT * FROM {$audit_tbl} WHERE lead_id = 0 AND type = 'audit' ORDER BY id DESC LIMIT 100", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			?>
			<div class="rlm-table-wrap">
				<table class="rlm-datatable display nowrap" style="width:100%" data-page-length="25">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Date / Time', 'royal-lead-manager' ); ?></th>
							<th><?php esc_html_e( 'User', 'royal-lead-manager' ); ?></th>
							<th><?php esc_html_e( 'Event', 'royal-lead-manager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( (array) $audit_rows as $ar ) : ?>
							<?php $u = ! empty( $ar['user_id'] ) ? get_userdata( (int) $ar['user_id'] ) : null; ?>
							<tr>
								<td class="rlm-mono"><?php echo esc_html( $ar['created_at'] ); ?></td>
								<td><?php echo esc_html( $u ? $u->display_name : __( 'System', 'royal-lead-manager' ) ); ?></td>
								<td><?php echo esc_html( $ar['body'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- TAB: Safety & Data -->
		<div class="rlm-tab-panel" data-panel="data">
			<div class="rlm-notice rlm-notice-warning">
				<span class="dashicons dashicons-shield-alt"></span>
				<div>
					<strong><?php esc_html_e( 'WhatsApp Safety Policy:', 'royal-lead-manager' ); ?></strong>
					<?php esc_html_e( 'Royal Lead Manager never automates bulk WhatsApp sending or uses unofficial APIs. Sending automated bulk WhatsApp messages can result in permanent suspension of your phone number.', 'royal-lead-manager' ); ?>
				</div>
			</div>

			<div class="rlm-field">
				<label class="rlm-checkbox-label">
					<input type="checkbox" name="delete_data_on_uninstall" value="1" <?php checked( (int) $settings['delete_data_on_uninstall'], 1 ); ?> />
					<strong><?php esc_html_e( 'Delete all plugin tables and settings when uninstalling', 'royal-lead-manager' ); ?></strong>
				</label>
				<small class="rlm-help"><?php esc_html_e( 'Deactivating the plugin always keeps your data safe. Data is only dropped during uninstall if this box is checked.', 'royal-lead-manager' ); ?></small>
			</div>
		</div>

		<div class="rlm-form-footer">
			<button type="submit" class="rlm-btn rlm-btn-primary">
				<span class="dashicons dashicons-saved"></span>
				<?php esc_html_e( 'Save All Settings', 'royal-lead-manager' ); ?>
			</button>
		</div>
	</section>
</form>
