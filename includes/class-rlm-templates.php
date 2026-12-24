<?php
/**
 * Message template CRUD, placeholder rendering, rotation, and preview.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Templates {

	/**
	 * Supported template channels.
	 *
	 * @return array<string,string>
	 */
	public static function channels() {
		return array(
			'whatsapp' => __( 'WhatsApp', 'royal-lead-manager' ),
			'email'    => __( 'Email', 'royal-lead-manager' ),
			'sms'      => __( 'SMS', 'royal-lead-manager' ),
		);
	}

	/**
	 * Supported placeholders list.
	 *
	 * @return array<string,string>
	 */
	public static function placeholders() {
		return array(
			'{name}'        => __( 'Institution / Lead name', 'royal-lead-manager' ),
			'{type}'        => __( 'Lead type (school/clinic/shop)', 'royal-lead-manager' ),
			'{area}'        => __( 'Area / Location', 'royal-lead-manager' ),
			'{product}'     => __( 'Product name', 'royal-lead-manager' ),
			'{sender_name}' => __( 'Sender name (from settings)', 'royal-lead-manager' ),
			'{company}'     => __( 'Company name (from settings)', 'royal-lead-manager' ),
		);
	}

	/**
	 * Get all templates (optionally filtered by channel).
	 *
	 * @param string $channel Optional channel filter.
	 * @return array[]
	 */
	public static function get_all( $channel = '' ) {
		global $wpdb;
		$table = RLM_DB::table( 'templates' );
		if ( '' !== $channel && array_key_exists( $channel, self::channels() ) ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE channel = %s ORDER BY id ASC", $channel ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY channel ASC, id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Fetch a single template by ID.
	 *
	 * @param int $id Template ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = RLM_DB::table( 'templates' );
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		return $row ? $row : null;
	}

	/**
	 * Create a new template.
	 *
	 * @param array $input Raw template fields.
	 * @return int|WP_Error
	 */
	public static function create( $input ) {
		global $wpdb;

		$validated = self::validate( $input );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		$now                     = RLM_Helpers::now();
		$validated['created_at'] = $now;
		$validated['updated_at'] = $now;

		$ok = $wpdb->insert(
			RLM_DB::table( 'templates' ),
			$validated,
			array( '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return $ok ? (int) $wpdb->insert_id : new WP_Error( 'db_error', __( 'Failed to save template.', 'royal-lead-manager' ) );
	}

	/**
	 * Update an existing template.
	 *
	 * @param int   $id    Template ID.
	 * @param array $input Raw template fields.
	 * @return bool|WP_Error
	 */
	public static function update( $id, $input ) {
		global $wpdb;

		$id = absint( $id );
		if ( ! self::get( $id ) ) {
			return new WP_Error( 'not_found', __( 'Template not found.', 'royal-lead-manager' ) );
		}

		$validated = self::validate( $input );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		$validated['updated_at'] = RLM_Helpers::now();
		$ok                      = $wpdb->update(
			RLM_DB::table( 'templates' ),
			$validated,
			array( 'id' => $id ),
			array( '%s', '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);

		return false !== $ok ? true : new WP_Error( 'db_error', __( 'Failed to update template.', 'royal-lead-manager' ) );
	}

	/**
	 * Delete a template.
	 *
	 * @param int $id Template ID.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;
		return (bool) $wpdb->delete( RLM_DB::table( 'templates' ), array( 'id' => absint( $id ) ), array( '%d' ) );
	}

	/**
	 * Sanitize & validate template fields.
	 *
	 * @param array $input Raw input.
	 * @return array|WP_Error
	 */
	private static function validate( $input ) {
		$name    = isset( $input['name'] ) ? sanitize_text_field( $input['name'] ) : '';
		$channel = isset( $input['channel'] ) ? sanitize_key( $input['channel'] ) : 'whatsapp';
		$subject = isset( $input['subject'] ) ? sanitize_text_field( $input['subject'] ) : '';
		$body    = isset( $input['body'] ) ? sanitize_textarea_field( $input['body'] ) : '';

		if ( '' === $name ) {
			return new WP_Error( 'validation_error', __( 'Template name is required.', 'royal-lead-manager' ) );
		}
		if ( ! array_key_exists( $channel, self::channels() ) ) {
			$channel = 'whatsapp';
		}
		if ( '' === $body ) {
			return new WP_Error( 'validation_error', __( 'Template message body is required.', 'royal-lead-manager' ) );
		}

		return array(
			'name'    => $name,
			'channel' => $channel,
			'subject' => 'email' === $channel ? $subject : '',
			'body'    => $body,
		);
	}

	/**
	 * Render placeholders inside a template text for a given lead.
	 *
	 * @param string $text Template subject or body.
	 * @param array  $lead Lead data array.
	 * @return string
	 */
	public static function render( $text, $lead ) {
		$company = RLM_Settings::get( 'company_name', 'Royal Technologies' );
		$sender  = RLM_Settings::get( 'sender_name', 'Team' );

		$types      = RLM_Settings::get_lead_types();
		$type_slug  = isset( $lead['type'] ) ? $lead['type'] : 'other';
		$type_label = isset( $types[ $type_slug ] ) ? $types[ $type_slug ] : RLM_Helpers::humanize_slug( $type_slug );

		$replacements = array(
			'{name}'        => isset( $lead['name'] ) && '' !== $lead['name'] ? $lead['name'] : __( 'Sir/Madam', 'royal-lead-manager' ),
			'{type}'        => $type_label,
			'{area}'        => isset( $lead['area'] ) && '' !== $lead['area'] ? $lead['area'] : __( 'your area', 'royal-lead-manager' ),
			'{product}'     => isset( $lead['product'] ) && '' !== $lead['product'] ? $lead['product'] : __( 'our solution', 'royal-lead-manager' ),
			'{sender_name}' => $sender,
			'{company}'     => $company,
		);

		return str_replace( array_keys( $replacements ), array_values( $replacements ), (string) $text );
	}

	/**
	 * Sample lead data for template previews.
	 *
	 * @return array
	 */
	public static function sample_lead() {
		$products = RLM_Settings::get_products();
		return array(
			'name'    => 'Greenview High School',
			'type'    => 'school',
			'area'    => 'Mirpur, Dhaka',
			'product' => ! empty( $products ) ? $products[0] : 'School Management',
		);
	}

	/**
	 * Render a preview of a template string using sample data.
	 *
	 * @param string $text Template text.
	 * @return string
	 */
	public static function preview( $text ) {
		return self::render( $text, self::sample_lead() );
	}

	/**
	 * Pick rotating templates for a sequence of leads so consecutive leads do not share identical text.
	 *
	 * @param string $channel Channel name (whatsapp/email/sms).
	 * @param int    $count   Number of leads needing templates.
	 * @return array[] List of length $count containing template arrays (or empty array if none).
	 */
	public static function rotate_for_batch( $channel, $count ) {
		$templates = self::get_all( $channel );
		$total_tpl = count( $templates );
		if ( 0 === $total_tpl || $count <= 0 ) {
			return array_fill( 0, max( 0, (int) $count ), array() );
		}

		$offset   = (int) get_option( 'rlm_rotation_offset_' . $channel, 0 );
		$assigned = array();

		for ( $i = 0; $i < $count; $i++ ) {
			$idx        = ( $offset + $i ) % $total_tpl;
			$assigned[] = $templates[ $idx ];
		}

		update_option( 'rlm_rotation_offset_' . $channel, ( $offset + $count ) % $total_tpl, false );

		return $assigned;
	}
}
