<?php
/**
 * Settings view with instant client-side tabs, eSMS-compatible Bangladesh SMS providers,
 * API key management, and compliance warnings.
 *
 * @package Royal_Lead_Manager
 *
 * @var array $settings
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
			<button type="button" class="rlm-tab" data-tab="api"><?php esc_html_e( 'REST API', 'royal-lead-manager' ); ?></button>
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
