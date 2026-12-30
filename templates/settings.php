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

$sms_providers = RLM_Settings::sms_providers();
$sms_gateways  = array_map( array( 'RLM_Settings', 'format_sms_gateway_for_ui' ), RLM_Settings::get_sms_gateways( false ) );
$api_keys      = array_map( array( 'RLM_Settings', 'format_api_key_for_ui' ), RLM_Settings::get_api_keys() );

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
					<div class="rlm-sms-apis-header">
						<div>
							<h3 class="rlm-sms-apis-title">
								<span class="dashicons dashicons-rss"></span>
								<?php esc_html_e( 'SMS APIs', 'royal-lead-manager' ); ?>
							</h3>
							<p class="rlm-sms-apis-subtitle"><?php esc_html_e( 'Configure multiple SMS gateways with priority and fallback support.', 'royal-lead-manager' ); ?></p>
						</div>
						<button type="button" class="rlm-btn rlm-btn-primary rlm-js-open-sms-gw-add">
							<span class="dashicons dashicons-plus-alt2"></span>
							<span><?php esc_html_e( 'Add New API', 'royal-lead-manager' ); ?></span>
						</button>
					</div>

					<div class="rlm-table-wrap rlm-sms-apis-table-wrap">
						<table class="rlm-table rlm-sms-apis-table" id="rlm-sms-gateways-table">
							<thead>
								<tr>
									<th style="width:90px;"><?php esc_html_e( 'Priority', 'royal-lead-manager' ); ?></th>
									<th><?php esc_html_e( 'Provider Name', 'royal-lead-manager' ); ?></th>
									<th><?php esc_html_e( 'API URL / Username', 'royal-lead-manager' ); ?></th>
									<th style="width:140px;"><?php esc_html_e( 'Balance', 'royal-lead-manager' ); ?></th>
									<th style="width:120px;"><?php esc_html_e( 'Status', 'royal-lead-manager' ); ?></th>
									<th style="width:170px;text-align:right;"><?php esc_html_e( 'Actions', 'royal-lead-manager' ); ?></th>
								</tr>
							</thead>
							<tbody id="rlm-sms-gateways-tbody">
								<?php if ( empty( $sms_gateways ) ) : ?>
									<tr class="rlm-sms-empty-row">
										<td colspan="6">
											<div class="rlm-empty-state rlm-empty-compact">
												<span class="dashicons dashicons-rss"></span>
												<p><?php esc_html_e( 'No SMS gateways configured yet. Click "+ Add New API" to add one.', 'royal-lead-manager' ); ?></p>
											</div>
										</td>
									</tr>
								<?php else : ?>
									<?php foreach ( $sms_gateways as $gw ) : ?>
										<?php
										$gw_endpoint = '' !== $gw['api_url'] ? $gw['api_url'] : ( '' !== $gw['username'] ? $gw['username'] : '—' );
										$gw_balance  = '' !== $gw['last_balance'] ? $gw['last_balance'] : __( 'Check', 'royal-lead-manager' );
										$gw_json     = wp_json_encode( $gw );
										?>
										<tr data-gateway-id="<?php echo esc_attr( $gw['id'] ); ?>">
											<td>
												<span class="rlm-sms-priority-badge"><?php echo esc_html( (string) $gw['priority'] ); ?></span>
											</td>
											<td>
												<div class="rlm-sms-gw-name"><?php echo esc_html( $gw['name'] ); ?></div>
												<div class="rlm-sms-gw-meta"><?php echo esc_html( $gw['added_ago'] ); ?></div>
											</td>
											<td class="rlm-sms-gw-url"><?php echo esc_html( $gw_endpoint ); ?></td>
											<td>
												<?php if ( ! empty( $gw['supports_balance'] ) ) : ?>
													<button
														type="button"
														class="rlm-sms-balance-pill rlm-js-sms-gw-balance"
														data-gateway-id="<?php echo esc_attr( $gw['id'] ); ?>"
														data-auto-balance="1"
														title="<?php esc_attr_e( 'Click to refresh live balance', 'royal-lead-manager' ); ?>"
													>
														<span class="dashicons dashicons-money-alt"></span>
														<span class="rlm-sms-balance-val"><?php echo esc_html( $gw_balance ); ?></span>
													</button>
												<?php else : ?>
													<span class="rlm-muted">&mdash;</span>
												<?php endif; ?>
											</td>
											<td>
												<?php if ( ! empty( $gw['status'] ) ) : ?>
													<span class="rlm-badge rlm-badge-success rlm-sms-status-pill">
														<span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Active', 'royal-lead-manager' ); ?>
													</span>
												<?php else : ?>
													<span class="rlm-badge rlm-badge-neutral rlm-sms-status-pill">
														<?php esc_html_e( 'Inactive', 'royal-lead-manager' ); ?>
													</span>
												<?php endif; ?>
											</td>
											<td style="text-align:right;">
												<div class="rlm-btn-group" style="justify-content:flex-end;">
													<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-outline rlm-js-open-sms-gw-edit" data-gateway="<?php echo esc_attr( $gw_json ); ?>">
														<span class="dashicons dashicons-edit"></span>
														<span><?php esc_html_e( 'Edit', 'royal-lead-manager' ); ?></span>
													</button>
													<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-danger-outline rlm-js-sms-gw-delete" data-gateway-id="<?php echo esc_attr( $gw['id'] ); ?>" data-gateway-name="<?php echo esc_attr( $gw['name'] ); ?>">
														<span class="dashicons dashicons-trash"></span>
														<span><?php esc_html_e( 'Delete', 'royal-lead-manager' ); ?></span>
													</button>
												</div>
											</td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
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

			<div class="rlm-api-keys-toolbar">
				<div class="rlm-field">
					<label for="rlm-new-api-key-name"><?php esc_html_e( 'Create New API Key', 'royal-lead-manager' ); ?></label>
					<div class="rlm-api-key-create-row">
						<input
							type="text"
							id="rlm-new-api-key-name"
							maxlength="100"
							autocomplete="off"
							class="rlm-input"
							placeholder="<?php esc_attr_e( 'e.g. Rahim, n8n Automation, Mobile App', 'royal-lead-manager' ); ?>"
						/>
						<button type="button" id="rlm-create-key-btn" class="rlm-btn rlm-btn-primary">
							<span class="dashicons dashicons-plus-alt2"></span>
							<span><?php esc_html_e( 'Generate Key', 'royal-lead-manager' ); ?></span>
						</button>
					</div>
					<small class="rlm-help"><?php esc_html_e( 'Give each person or app a clear name so you can revoke any key individually later. The full key is shown only once.', 'royal-lead-manager' ); ?></small>
				</div>
				<div class="rlm-field">
					<label for="rlm-api-rate-limit"><?php esc_html_e( 'Rate Limit (requests / min / key)', 'royal-lead-manager' ); ?></label>
					<input type="number" id="rlm-api-rate-limit" name="api_rate_limit" min="5" max="1000" value="<?php echo esc_attr( (string) $settings['api_rate_limit'] ); ?>" class="rlm-input" />
					<small class="rlm-help"><?php esc_html_e( 'Applied independently to each active API key.', 'royal-lead-manager' ); ?></small>
				</div>
			</div>

			<div class="rlm-sms-apis-header rlm-api-keys-header">
				<div>
					<h3 class="rlm-sms-apis-title">
						<span class="dashicons dashicons-admin-network"></span>
						<span><?php esc_html_e( 'Active API Keys', 'royal-lead-manager' ); ?></span>
						<span class="rlm-badge rlm-badge-soft" id="rlm-api-keys-count"><?php echo esc_html( (string) count( $api_keys ) ); ?></span>
					</h3>
					<p class="rlm-sms-apis-subtitle"><?php esc_html_e( 'Multiple API keys can stay active at the same time. Revoking one key does not affect any other key.', 'royal-lead-manager' ); ?></p>
				</div>
			</div>

			<div class="rlm-table-wrap rlm-sms-apis-table-wrap rlm-api-keys-table-wrap">
				<table class="rlm-table rlm-sms-apis-table" id="rlm-api-keys-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Name', 'royal-lead-manager' ); ?></th>
							<th style="width:190px;"><?php esc_html_e( 'API Key', 'royal-lead-manager' ); ?></th>
							<th style="width:185px;"><?php esc_html_e( 'Created', 'royal-lead-manager' ); ?></th>
							<th style="width:130px;"><?php esc_html_e( 'Last Used', 'royal-lead-manager' ); ?></th>
							<th style="width:190px;text-align:right;"><?php esc_html_e( 'Actions', 'royal-lead-manager' ); ?></th>
						</tr>
					</thead>
					<tbody id="rlm-api-keys-tbody">
						<?php if ( empty( $api_keys ) ) : ?>
							<tr class="rlm-api-keys-empty-row">
								<td colspan="5">
									<div class="rlm-empty-state rlm-empty-compact">
										<span class="dashicons dashicons-admin-network"></span>
										<p><?php esc_html_e( 'No active API keys yet. Enter a name above and click Generate Key.', 'royal-lead-manager' ); ?></p>
									</div>
								</td>
							</tr>
						<?php else : ?>
							<?php foreach ( $api_keys as $ak ) : ?>
								<tr data-key-id="<?php echo esc_attr( $ak['id'] ); ?>">
									<td>
										<div class="rlm-api-key-name-row">
											<span class="rlm-sms-gw-name"><?php echo esc_html( $ak['name'] ); ?></span>
											<?php if ( ! empty( $ak['is_legacy'] ) ) : ?>
												<span class="rlm-badge rlm-badge-warning"><?php esc_html_e( 'Legacy', 'royal-lead-manager' ); ?></span>
											<?php endif; ?>
										</div>
										<?php if ( ! empty( $ak['is_legacy'] ) ) : ?>
											<div class="rlm-sms-gw-meta"><?php esc_html_e( 'Preserved existing key — click Rename to label it', 'royal-lead-manager' ); ?></div>
										<?php elseif ( ! empty( $ak['created_by_name'] ) ) : ?>
											<div class="rlm-sms-gw-meta">
												<?php
												printf(
													/* translators: %s: WordPress user display name */
													esc_html__( 'Created by %s', 'royal-lead-manager' ),
													esc_html( $ak['created_by_name'] )
												);
												?>
											</div>
										<?php endif; ?>
									</td>
									<td>
										<code class="rlm-code-box rlm-code-box-sm"><?php echo esc_html( $ak['prefix'] ); ?></code>
									</td>
									<td class="rlm-mono rlm-api-key-date"><?php echo esc_html( $ak['created_label'] ); ?></td>
									<td><?php echo esc_html( $ak['last_used_label'] ); ?></td>
									<td style="text-align:right;">
										<div class="rlm-btn-group" style="justify-content:flex-end;">
											<button
												type="button"
												class="rlm-btn rlm-btn-sm rlm-btn-outline rlm-js-rename-api-key"
												data-key-id="<?php echo esc_attr( $ak['id'] ); ?>"
												data-key-name="<?php echo esc_attr( $ak['name'] ); ?>"
											>
												<span class="dashicons dashicons-edit"></span>
												<span><?php esc_html_e( 'Rename', 'royal-lead-manager' ); ?></span>
											</button>
											<button
												type="button"
												class="rlm-btn rlm-btn-sm rlm-btn-danger-outline rlm-js-revoke-api-key"
												data-key-id="<?php echo esc_attr( $ak['id'] ); ?>"
												data-key-name="<?php echo esc_attr( $ak['name'] ); ?>"
												data-key-prefix="<?php echo esc_attr( $ak['prefix'] ); ?>"
											>
												<span class="dashicons dashicons-no"></span>
												<span><?php esc_html_e( 'Revoke', 'royal-lead-manager' ); ?></span>
											</button>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div class="rlm-detail-block">
				<h3><?php esc_html_e( 'Available Endpoints', 'royal-lead-manager' ); ?></h3>
				<div class="rlm-endpoint-list">
					<div><span class="rlm-badge rlm-badge-success">GET</span> <code>/rlm/v1/leads</code> &mdash; <?php esc_html_e( 'List/filter leads with pagination', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-info">POST</span> <code>/rlm/v1/leads</code> &mdash; <?php esc_html_e( 'Create lead (duplicate BD phone rejected with 409)', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-success">GET</span> <code>/rlm/v1/leads/{id}</code> &mdash; <?php esc_html_e( 'Get single lead + activities', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-warning">PATCH</span> <code>/rlm/v1/leads/{id}</code> &mdash; <?php esc_html_e( 'Update lead fields', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-info">POST</span> <code>/rlm/v1/leads/{id}/activity</code> &mdash; <?php esc_html_e( 'Add activity entry', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-success">GET</span> <code>/rlm/v1/batch?count=20</code> &mdash; <?php esc_html_e( 'Pull next non-repeating batch with wa.me URLs (POST recommended)', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-success">GET</span> <code>/rlm/v1/stats</code> &mdash; <?php esc_html_e( 'Dashboard metrics & 30-day chart data', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-success">GET</span> <code>/rlm/v1/sms/status</code> &mdash; <?php esc_html_e( 'Check SMS gateway status, sender ID, and live balance', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-info">POST</span> <code>/rlm/v1/sms/send</code> &mdash; <?php esc_html_e( 'Send SMS to lead_ids/phones (supports dry_run, opt-out check, max 100/req, 5 req/min)', 'royal-lead-manager' ); ?></div>
					<div><span class="rlm-badge rlm-badge-success">GET</span> <code>/rlm/v1/sms/log</code> &mdash; <?php esc_html_e( 'Paginated SMS send log (filter by date_from, date_to, category)', 'royal-lead-manager' ); ?></div>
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

<!-- Right Slide-Over Drawer: Add / Edit SMS Gateway -->
<div class="rlm-drawer-overlay" id="rlm-drawer-sms-gateway" role="dialog" aria-modal="true" aria-labelledby="rlm-drawer-sms-gw-title" aria-hidden="true">
	<div class="rlm-drawer">
		<div class="rlm-drawer-header">
			<div class="rlm-drawer-header-text">
				<h2 class="rlm-drawer-title" id="rlm-drawer-sms-gw-title"><?php esc_html_e( 'Add New SMS API', 'royal-lead-manager' ); ?></h2>
				<p class="rlm-drawer-subtitle"><?php esc_html_e( 'Lower priority numbers are tried first. Active gateways act as automatic fallback.', 'royal-lead-manager' ); ?></p>
			</div>
			<button type="button" class="rlm-drawer-close" data-rlm-drawer-close aria-label="<?php esc_attr_e( 'Close modal', 'royal-lead-manager' ); ?>" title="<?php esc_attr_e( 'Close', 'royal-lead-manager' ); ?>">
				<span class="dashicons dashicons-no-alt"></span>
			</button>
		</div>

		<form id="rlm-sms-gw-form" class="rlm-drawer-form">
			<input type="hidden" name="id" id="rlm-gw-id" value="" />

			<div class="rlm-drawer-body">
				<div class="rlm-form-grid">
					<div class="rlm-field rlm-field-full">
						<label for="rlm-gw-provider"><?php esc_html_e( 'Gateway Provider *', 'royal-lead-manager' ); ?></label>
						<select id="rlm-gw-provider" name="provider" class="rlm-select">
							<?php foreach ( $sms_providers as $pkey => $plabel ) : ?>
								<option value="<?php echo esc_attr( $pkey ); ?>"><?php echo esc_html( $plabel ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="rlm-field">
						<label for="rlm-gw-name"><?php esc_html_e( 'Display / Provider Name *', 'royal-lead-manager' ); ?></label>
						<input type="text" id="rlm-gw-name" name="name" class="rlm-input" required placeholder="e.g. BDWebs SMS" />
					</div>

					<div class="rlm-field">
						<label for="rlm-gw-priority"><?php esc_html_e( 'Priority (1 = Highest) *', 'royal-lead-manager' ); ?></label>
						<input type="number" id="rlm-gw-priority" name="priority" min="1" max="999" value="1" class="rlm-input" required />
					</div>

					<div class="rlm-field rlm-sms-username-wrap">
						<label for="rlm-gw-username" id="rlm-gw-username-label"><?php esc_html_e( 'Username / Account Email', 'royal-lead-manager' ); ?></label>
						<input type="text" id="rlm-gw-username" name="username" class="rlm-input" />
					</div>

					<div class="rlm-field">
						<label for="rlm-gw-api-key" id="rlm-gw-api-key-label"><?php esc_html_e( 'API Key / Token / Password', 'royal-lead-manager' ); ?></label>
						<input type="password" id="rlm-gw-api-key" name="api_key" value="" class="rlm-input" autocomplete="new-password" />
						<label class="rlm-checkbox-label rlm-help" id="rlm-gw-clear-key-wrap" style="display:none;">
							<input type="checkbox" name="api_key_clear" id="rlm-gw-api-key-clear" value="1" />
							<?php esc_html_e( 'Clear saved API key', 'royal-lead-manager' ); ?>
						</label>
					</div>

					<div class="rlm-field">
						<label for="rlm-gw-sender-id" id="rlm-gw-sender-label"><?php esc_html_e( 'Approved Sender ID / Masking', 'royal-lead-manager' ); ?></label>
						<input type="text" id="rlm-gw-sender-id" name="sender_id" class="rlm-input" />
					</div>

					<div class="rlm-field rlm-sms-tx-wrap">
						<label for="rlm-gw-tx-type"><?php esc_html_e( 'MimSMS Transaction Type', 'royal-lead-manager' ); ?></label>
						<select id="rlm-gw-tx-type" name="transaction_type" class="rlm-select">
							<option value="T"><?php esc_html_e( 'T — Transactional', 'royal-lead-manager' ); ?></option>
							<option value="D"><?php esc_html_e( 'D — Dynamic', 'royal-lead-manager' ); ?></option>
							<option value="P"><?php esc_html_e( 'P — Promotional', 'royal-lead-manager' ); ?></option>
						</select>
					</div>

					<div class="rlm-field">
						<label for="rlm-gw-price"><?php esc_html_e( 'Per-SMS Price (for cost estimate)', 'royal-lead-manager' ); ?></label>
						<input type="number" step="0.0001" min="0" id="rlm-gw-price" name="price" class="rlm-input" placeholder="0.35" />
					</div>

					<div class="rlm-field rlm-sms-generic-field">
						<label for="rlm-gw-api-url"><?php esc_html_e( 'API Endpoint URL', 'royal-lead-manager' ); ?></label>
						<input type="url" id="rlm-gw-api-url" name="api_url" class="rlm-input" placeholder="https://api.example.com/sms/send" />
						<small class="rlm-help" id="rlm-gw-api-url-help" style="display:none;"><?php esc_html_e( 'Optional — leave blank to use the built-in BDWebs SMS endpoint.', 'royal-lead-manager' ); ?></small>
					</div>

					<div class="rlm-field rlm-sms-generic-field">
						<label for="rlm-gw-balance-url"><?php esc_html_e( 'Balance Check URL', 'royal-lead-manager' ); ?></label>
						<input type="url" id="rlm-gw-balance-url" name="balance_url" class="rlm-input" placeholder="https://api.example.com/balance" />
						<small class="rlm-help" id="rlm-gw-balance-url-help" style="display:none;"><?php esc_html_e( 'Optional — leave blank to use the built-in BDWebs balance endpoint.', 'royal-lead-manager' ); ?></small>
					</div>

					<div class="rlm-field rlm-sms-generic-only">
						<label for="rlm-gw-method"><?php esc_html_e( 'HTTP Method', 'royal-lead-manager' ); ?></label>
						<select id="rlm-gw-method" name="api_method" class="rlm-select">
							<option value="POST">POST</option>
							<option value="GET">GET</option>
						</select>
					</div>

					<div class="rlm-field rlm-sms-generic-only">
						<label for="rlm-gw-format"><?php esc_html_e( 'POST Body Format', 'royal-lead-manager' ); ?></label>
						<select id="rlm-gw-format" name="body_format" class="rlm-select">
							<option value="form">Form (x-www-form-urlencoded)</option>
							<option value="json">JSON</option>
						</select>
					</div>

					<div class="rlm-field rlm-sms-generic-only"><label for="rlm-gw-p-key"><?php esc_html_e( 'Param: API Key', 'royal-lead-manager' ); ?></label><input type="text" id="rlm-gw-p-key" name="param_api_key" value="api_key" class="rlm-input" /></div>
					<div class="rlm-field rlm-sms-generic-only"><label for="rlm-gw-p-sender"><?php esc_html_e( 'Param: Sender ID', 'royal-lead-manager' ); ?></label><input type="text" id="rlm-gw-p-sender" name="param_sender_id" value="senderid" class="rlm-input" /></div>
					<div class="rlm-field rlm-sms-generic-only"><label for="rlm-gw-p-to"><?php esc_html_e( 'Param: Recipient Number', 'royal-lead-manager' ); ?></label><input type="text" id="rlm-gw-p-to" name="param_to" value="number" class="rlm-input" /></div>
					<div class="rlm-field rlm-sms-generic-only"><label for="rlm-gw-p-msg"><?php esc_html_e( 'Param: Message Text', 'royal-lead-manager' ); ?></label><input type="text" id="rlm-gw-p-msg" name="param_message" value="message" class="rlm-input" /></div>

					<div class="rlm-field rlm-field-full rlm-sms-generic-only">
						<label for="rlm-gw-extra"><?php esc_html_e( 'Extra Static Parameters (JSON or key=value per line)', 'royal-lead-manager' ); ?></label>
						<textarea id="rlm-gw-extra" name="extra_params" rows="2" class="rlm-textarea" placeholder="type=unicode"></textarea>
					</div>

					<div class="rlm-field rlm-field-full">
						<label class="rlm-checkbox-label">
							<input type="checkbox" id="rlm-gw-status" name="status" value="1" checked />
							<strong><?php esc_html_e( 'Active (enabled for sending & fallback)', 'royal-lead-manager' ); ?></strong>
						</label>
					</div>
				</div>
			</div>

			<div class="rlm-drawer-footer">
				<span class="rlm-muted"><?php esc_html_e( 'Fields marked * are required.', 'royal-lead-manager' ); ?></span>
				<div class="rlm-drawer-footer-actions">
					<button type="button" class="rlm-btn rlm-btn-ghost" data-rlm-drawer-close><?php esc_html_e( 'Cancel', 'royal-lead-manager' ); ?></button>
					<button type="submit" class="rlm-btn rlm-btn-primary" id="rlm-gw-save-btn">
						<span class="dashicons dashicons-saved"></span>
						<span id="rlm-gw-submit-label"><?php esc_html_e( 'Save API', 'royal-lead-manager' ); ?></span>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>
