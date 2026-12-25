<?php
/**
 * Add / Edit Lead right-slide-over drawer modal (global partial).
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rlm_types    = RLM_Settings::get_lead_types();
$rlm_statuses = RLM_Settings::get_statuses();
$rlm_products = RLM_Settings::get_products();
$rlm_users    = RLM_Settings::get_assignable_users();
?>

<div class="rlm-drawer-overlay" id="rlm-drawer-lead" role="dialog" aria-modal="true" aria-labelledby="rlm-drawer-lead-title" aria-hidden="true">
	<div class="rlm-drawer rlm-drawer-lg">
		<div class="rlm-drawer-header">
			<div class="rlm-drawer-header-text">
				<h2 class="rlm-drawer-title" id="rlm-drawer-lead-title"><?php esc_html_e( 'Add New Lead', 'royal-lead-manager' ); ?></h2>
				<p class="rlm-drawer-subtitle" id="rlm-drawer-lead-subtitle"><?php esc_html_e( 'Enter institution or contact details below.', 'royal-lead-manager' ); ?></p>
			</div>
			<button type="button" class="rlm-drawer-close" data-rlm-drawer-close aria-label="<?php esc_attr_e( 'Close modal', 'royal-lead-manager' ); ?>" title="<?php esc_attr_e( 'Close', 'royal-lead-manager' ); ?>">
				<span class="dashicons dashicons-no-alt"></span>
			</button>
		</div>

		<form method="post" id="rlm-lead-drawer-form" class="rlm-drawer-form">
			<?php wp_nonce_field( 'rlm_save_lead' ); ?>
			<input type="hidden" name="rlm_action" value="save_lead" />
			<input type="hidden" name="lead_id" id="rlm-lead-id" value="0" />

			<div class="rlm-drawer-body">
				<div class="rlm-drawer-loading" id="rlm-lead-drawer-loading" style="display:none;">
					<span class="dashicons dashicons-update"></span>
					<span><?php esc_html_e( 'Loading lead details...', 'royal-lead-manager' ); ?></span>
				</div>

				<div class="rlm-form-grid" id="rlm-lead-drawer-fields">
					<div class="rlm-field">
						<label for="rlm-name"><?php esc_html_e( 'Institution / Lead Name *', 'royal-lead-manager' ); ?></label>
						<input type="text" id="rlm-name" name="name" value="" required class="rlm-input" placeholder="<?php esc_attr_e( 'e.g. Greenview High School', 'royal-lead-manager' ); ?>" />
					</div>

					<div class="rlm-field">
						<label for="rlm-phone"><?php esc_html_e( 'Mobile Phone (Bangladesh) *', 'royal-lead-manager' ); ?></label>
						<input type="text" id="rlm-phone" name="phone" value="" required class="rlm-input" placeholder="01XXXXXXXXX or +8801XXXXXXXXX" />
						<small class="rlm-help"><?php esc_html_e( 'Automatically normalized to 01XXXXXXXXX format and checked for duplicates.', 'royal-lead-manager' ); ?></small>
					</div>

					<div class="rlm-field">
						<label for="rlm-type"><?php esc_html_e( 'Lead Type', 'royal-lead-manager' ); ?></label>
						<select id="rlm-type" name="type" class="rlm-select">
							<?php foreach ( $rlm_types as $slug => $label ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( 'other', $slug ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="rlm-field">
						<label for="rlm-email"><?php esc_html_e( 'Email Address', 'royal-lead-manager' ); ?></label>
						<input type="email" id="rlm-email" name="email" value="" class="rlm-input" placeholder="name@example.com" />
					</div>

					<div class="rlm-field">
						<label for="rlm-area"><?php esc_html_e( 'Area / Thana / District', 'royal-lead-manager' ); ?></label>
						<input type="text" id="rlm-area" name="area" value="" class="rlm-input" placeholder="<?php esc_attr_e( 'e.g. Mirpur, Dhaka', 'royal-lead-manager' ); ?>" />
					</div>

					<div class="rlm-field">
						<label for="rlm-product"><?php esc_html_e( 'Product / Service Interest', 'royal-lead-manager' ); ?></label>
						<input type="text" id="rlm-product" name="product" list="rlm-product-suggestions" value="" class="rlm-input" />
						<datalist id="rlm-product-suggestions">
							<?php foreach ( $rlm_products as $prod ) : ?>
								<option value="<?php echo esc_attr( $prod ); ?>"></option>
							<?php endforeach; ?>
						</datalist>
					</div>

					<div class="rlm-field">
						<label for="rlm-status"><?php esc_html_e( 'Pipeline Status', 'royal-lead-manager' ); ?></label>
						<select id="rlm-status" name="status" class="rlm-select">
							<?php foreach ( $rlm_statuses as $slug => $label ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( 'new', $slug ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="rlm-field">
						<label for="rlm-wa-status"><?php esc_html_e( 'WhatsApp Status', 'royal-lead-manager' ); ?></label>
						<select id="rlm-wa-status" name="whatsapp_status" class="rlm-select">
							<option value="unknown"><?php esc_html_e( 'Unknown', 'royal-lead-manager' ); ?></option>
							<option value="yes"><?php esc_html_e( 'Yes (Available)', 'royal-lead-manager' ); ?></option>
							<option value="no"><?php esc_html_e( 'No (Not on WhatsApp)', 'royal-lead-manager' ); ?></option>
						</select>
					</div>

					<div class="rlm-field">
						<label for="rlm-source"><?php esc_html_e( 'Source', 'royal-lead-manager' ); ?></label>
						<input type="text" id="rlm-source" name="source" value="" class="rlm-input" placeholder="<?php esc_attr_e( 'e.g. Referral, Facebook, Walk-in', 'royal-lead-manager' ); ?>" />
					</div>

					<div class="rlm-field">
						<label for="rlm-assigned"><?php esc_html_e( 'Assigned To', 'royal-lead-manager' ); ?></label>
						<select id="rlm-assigned" name="assigned_to" class="rlm-select">
							<option value="0"><?php esc_html_e( 'Unassigned', 'royal-lead-manager' ); ?></option>
							<?php foreach ( $rlm_users as $uid => $ulabel ) : ?>
								<option value="<?php echo esc_attr( (string) $uid ); ?>"><?php echo esc_html( $ulabel ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="rlm-field">
						<label for="rlm-website"><?php esc_html_e( 'Website URL', 'royal-lead-manager' ); ?></label>
						<input type="text" id="rlm-website" name="website" value="" class="rlm-input" placeholder="https://..." />
					</div>

					<div class="rlm-field">
						<label for="rlm-facebook"><?php esc_html_e( 'Facebook Page URL', 'royal-lead-manager' ); ?></label>
						<input type="text" id="rlm-facebook" name="facebook" value="" class="rlm-input" placeholder="https://facebook.com/..." />
					</div>

					<div class="rlm-field">
						<label for="rlm-last-contact"><?php esc_html_e( 'Last Contact Date', 'royal-lead-manager' ); ?></label>
						<input type="date" id="rlm-last-contact" name="last_contact" value="" class="rlm-input" />
					</div>

					<div class="rlm-field">
						<label for="rlm-next-followup"><?php esc_html_e( 'Next Follow-up Date', 'royal-lead-manager' ); ?></label>
						<input type="date" id="rlm-next-followup" name="next_followup" value="" class="rlm-input" />
					</div>

					<div class="rlm-field rlm-field-full">
						<label for="rlm-tags"><?php esc_html_e( 'Tags (comma separated)', 'royal-lead-manager' ); ?></label>
						<input type="text" id="rlm-tags" name="tags" value="" class="rlm-input" placeholder="<?php esc_attr_e( 'e.g. vip, dhaka, follow-up-q1', 'royal-lead-manager' ); ?>" />
					</div>

					<?php
					$rlm_custom_fields = RLM_Settings::get_custom_fields();
					foreach ( $rlm_custom_fields as $cf_key => $cf_label ) :
						?>
						<div class="rlm-field">
							<label for="rlm-cf-<?php echo esc_attr( $cf_key ); ?>"><?php echo esc_html( $cf_label ); ?></label>
							<input type="text" id="rlm-cf-<?php echo esc_attr( $cf_key ); ?>" name="custom_fields[<?php echo esc_attr( $cf_key ); ?>]" value="" class="rlm-input rlm-cf-input" data-cf-key="<?php echo esc_attr( $cf_key ); ?>" />
						</div>
					<?php endforeach; ?>

					<div class="rlm-field rlm-field-full">
						<label for="rlm-address"><?php esc_html_e( 'Full Address', 'royal-lead-manager' ); ?></label>
						<textarea id="rlm-address" name="address" rows="2" class="rlm-textarea"></textarea>
					</div>

					<div class="rlm-field rlm-field-full">
						<label for="rlm-notes"><?php esc_html_e( 'Notes', 'royal-lead-manager' ); ?></label>
						<textarea id="rlm-notes" name="notes" rows="3" class="rlm-textarea"></textarea>
					</div>

					<div class="rlm-field rlm-field-full">
						<label class="rlm-checkbox-label">
							<input type="checkbox" id="rlm-opt-out" name="opt_out" value="1" />
							<span><?php esc_html_e( 'Opted out (never include in Email or SMS campaigns)', 'royal-lead-manager' ); ?></span>
						</label>
					</div>
				</div>
			</div>

			<div class="rlm-drawer-footer">
				<span class="rlm-muted"><?php esc_html_e( 'Fields marked * are required.', 'royal-lead-manager' ); ?></span>
				<div class="rlm-drawer-footer-actions">
					<button type="button" class="rlm-btn rlm-btn-ghost" data-rlm-drawer-close><?php esc_html_e( 'Close', 'royal-lead-manager' ); ?></button>
					<button type="submit" class="rlm-btn rlm-btn-primary" id="rlm-lead-submit-btn">
						<span class="dashicons dashicons-saved"></span>
						<span id="rlm-lead-submit-label"><?php esc_html_e( 'Save Lead', 'royal-lead-manager' ); ?></span>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>
