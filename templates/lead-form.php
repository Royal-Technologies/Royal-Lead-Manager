<?php
/**
 * Add / Edit Lead form view.
 *
 * @package Royal_Lead_Manager
 *
 * @var array|null $lead
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rlm_types    = RLM_Settings::get_lead_types();
$rlm_statuses = RLM_Settings::get_statuses();
$rlm_products = RLM_Settings::get_products();
$rlm_users    = get_users( array( 'fields' => array( 'ID', 'display_name' ) ) );

$val = function ( $key, $default = '' ) use ( $lead ) {
	return ( is_array( $lead ) && isset( $lead[ $key ] ) && null !== $lead[ $key ] ) ? $lead[ $key ] : $default;
};
?>

<section class="rlm-card">
	<div class="rlm-card-header">
		<h2><?php echo $lead ? esc_html__( 'Edit Lead Details', 'royal-lead-manager' ) : esc_html__( 'Add New Lead', 'royal-lead-manager' ); ?></h2>
		<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads' ) ); ?>" class="rlm-btn rlm-btn-ghost">&larr; <?php esc_html_e( 'Back to Leads', 'royal-lead-manager' ); ?></a>
	</div>

	<form method="post" class="rlm-form">
		<?php wp_nonce_field( 'rlm_save_lead' ); ?>
		<input type="hidden" name="rlm_action" value="save_lead" />
		<input type="hidden" name="lead_id" value="<?php echo esc_attr( (string) $val( 'id', 0 ) ); ?>" />

		<div class="rlm-form-grid">
			<div class="rlm-field">
				<label for="rlm-name"><?php esc_html_e( 'Institution / Lead Name *', 'royal-lead-manager' ); ?></label>
				<input type="text" id="rlm-name" name="name" value="<?php echo esc_attr( $val( 'name' ) ); ?>" required class="rlm-input" placeholder="<?php esc_attr_e( 'e.g. Greenview High School', 'royal-lead-manager' ); ?>" />
			</div>

			<div class="rlm-field">
				<label for="rlm-phone"><?php esc_html_e( 'Mobile Phone (Bangladesh) *', 'royal-lead-manager' ); ?></label>
				<input type="text" id="rlm-phone" name="phone" value="<?php echo esc_attr( $val( 'phone' ) ); ?>" required class="rlm-input" placeholder="01XXXXXXXXX or +8801XXXXXXXXX" />
				<small class="rlm-help"><?php esc_html_e( 'Automatically normalized to 01XXXXXXXXX format and checked for duplicates.', 'royal-lead-manager' ); ?></small>
			</div>

			<div class="rlm-field">
				<label for="rlm-type"><?php esc_html_e( 'Lead Type', 'royal-lead-manager' ); ?></label>
				<select id="rlm-type" name="type" class="rlm-select">
					<?php foreach ( $rlm_types as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $val( 'type', 'other' ), $slug ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="rlm-field">
				<label for="rlm-email"><?php esc_html_e( 'Email Address', 'royal-lead-manager' ); ?></label>
				<input type="email" id="rlm-email" name="email" value="<?php echo esc_attr( $val( 'email' ) ); ?>" class="rlm-input" placeholder="name@example.com" />
			</div>

			<div class="rlm-field">
				<label for="rlm-area"><?php esc_html_e( 'Area / Thana / District', 'royal-lead-manager' ); ?></label>
				<input type="text" id="rlm-area" name="area" value="<?php echo esc_attr( $val( 'area' ) ); ?>" class="rlm-input" placeholder="<?php esc_attr_e( 'e.g. Mirpur, Dhaka', 'royal-lead-manager' ); ?>" />
			</div>

			<div class="rlm-field">
				<label for="rlm-product"><?php esc_html_e( 'Product / Service Interest', 'royal-lead-manager' ); ?></label>
				<input type="text" id="rlm-product" name="product" list="rlm-product-suggestions" value="<?php echo esc_attr( $val( 'product' ) ); ?>" class="rlm-input" />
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
						<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $val( 'status', 'new' ), $slug ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="rlm-field">
				<label for="rlm-wa-status"><?php esc_html_e( 'WhatsApp Status', 'royal-lead-manager' ); ?></label>
				<select id="rlm-wa-status" name="whatsapp_status" class="rlm-select">
					<option value="unknown" <?php selected( $val( 'whatsapp_status', 'unknown' ), 'unknown' ); ?>><?php esc_html_e( 'Unknown', 'royal-lead-manager' ); ?></option>
					<option value="yes" <?php selected( $val( 'whatsapp_status' ), 'yes' ); ?>><?php esc_html_e( 'Yes (Available)', 'royal-lead-manager' ); ?></option>
					<option value="no" <?php selected( $val( 'whatsapp_status' ), 'no' ); ?>><?php esc_html_e( 'No (Not on WhatsApp)', 'royal-lead-manager' ); ?></option>
				</select>
			</div>

			<div class="rlm-field">
				<label for="rlm-source"><?php esc_html_e( 'Source', 'royal-lead-manager' ); ?></label>
				<input type="text" id="rlm-source" name="source" value="<?php echo esc_attr( $val( 'source' ) ); ?>" class="rlm-input" placeholder="<?php esc_attr_e( 'e.g. Referral, Facebook, Walk-in', 'royal-lead-manager' ); ?>" />
			</div>

			<div class="rlm-field">
				<label for="rlm-assigned"><?php esc_html_e( 'Assigned To', 'royal-lead-manager' ); ?></label>
				<select id="rlm-assigned" name="assigned_to" class="rlm-select">
					<option value="0"><?php esc_html_e( 'Unassigned', 'royal-lead-manager' ); ?></option>
					<?php foreach ( $rlm_users as $u ) : ?>
						<option value="<?php echo esc_attr( (string) $u->ID ); ?>" <?php selected( (int) $val( 'assigned_to', 0 ), (int) $u->ID ); ?>><?php echo esc_html( $u->display_name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="rlm-field">
				<label for="rlm-website"><?php esc_html_e( 'Website URL', 'royal-lead-manager' ); ?></label>
				<input type="text" id="rlm-website" name="website" value="<?php echo esc_attr( $val( 'website' ) ); ?>" class="rlm-input" placeholder="https://..." />
			</div>

			<div class="rlm-field">
				<label for="rlm-facebook"><?php esc_html_e( 'Facebook Page URL', 'royal-lead-manager' ); ?></label>
				<input type="text" id="rlm-facebook" name="facebook" value="<?php echo esc_attr( $val( 'facebook' ) ); ?>" class="rlm-input" placeholder="https://facebook.com/..." />
			</div>

			<div class="rlm-field">
				<label for="rlm-last-contact"><?php esc_html_e( 'Last Contact Date', 'royal-lead-manager' ); ?></label>
				<input type="date" id="rlm-last-contact" name="last_contact" value="<?php echo esc_attr( $val( 'last_contact' ) ); ?>" class="rlm-input" />
			</div>

			<div class="rlm-field">
				<label for="rlm-next-followup"><?php esc_html_e( 'Next Follow-up Date', 'royal-lead-manager' ); ?></label>
				<input type="date" id="rlm-next-followup" name="next_followup" value="<?php echo esc_attr( $val( 'next_followup' ) ); ?>" class="rlm-input" />
			</div>

			<div class="rlm-field rlm-field-full">
				<label for="rlm-address"><?php esc_html_e( 'Full Address', 'royal-lead-manager' ); ?></label>
				<textarea id="rlm-address" name="address" rows="2" class="rlm-textarea"><?php echo esc_textarea( $val( 'address' ) ); ?></textarea>
			</div>

			<div class="rlm-field rlm-field-full">
				<label for="rlm-notes"><?php esc_html_e( 'Notes', 'royal-lead-manager' ); ?></label>
				<textarea id="rlm-notes" name="notes" rows="3" class="rlm-textarea"><?php echo esc_textarea( $val( 'notes' ) ); ?></textarea>
			</div>

			<div class="rlm-field rlm-field-full">
				<label class="rlm-checkbox-label">
					<input type="checkbox" name="opt_out" value="1" <?php checked( (int) $val( 'opt_out', 0 ), 1 ); ?> />
					<span><?php esc_html_e( 'Opted out (never include in Email or SMS campaigns)', 'royal-lead-manager' ); ?></span>
				</label>
			</div>
		</div>

		<div class="rlm-form-footer">
			<button type="submit" class="rlm-btn rlm-btn-primary">
				<span class="dashicons dashicons-saved"></span>
				<?php echo $lead ? esc_html__( 'Update Lead', 'royal-lead-manager' ) : esc_html__( 'Save Lead', 'royal-lead-manager' ); ?>
			</button>
			<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads' ) ); ?>" class="rlm-btn rlm-btn-ghost"><?php esc_html_e( 'Cancel', 'royal-lead-manager' ); ?></a>
		</div>
	</form>
</section>
