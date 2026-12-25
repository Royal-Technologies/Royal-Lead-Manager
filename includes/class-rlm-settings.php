<?php
/**
 * Settings manager for Royal Lead Manager.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Settings {

	const OPTION_KEY = 'rlm_settings';

	/**
	 * Default settings values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'company_name'              => get_bloginfo( 'name' ) ? get_bloginfo( 'name' ) : 'Royal Technologies',
			'sender_name'               => 'Team',
			'default_batch_size'        => 20,
			'product_list'              => array( 'School Management', 'Clinic Software', 'POS & Shop Software', 'Website Development' ),
			'product_priority'          => array(),
			'lead_types'                => array( 'school', 'clinic', 'shop', 'other' ),
			'custom_statuses'           => array(),
			'assignable_users'          => array(),
			'custom_fields'             => array(),
			'followup_digest'           => 0,
			'digest_extra_emails'       => '',
			'int_rafin_forms'           => 1,
			'int_cf7'                   => 0,
			'int_wpforms'               => 0,
			'int_elementor'             => 0,
			'int_woocommerce'           => 0,
			'int_default_tag'           => '',
			'webhook_url'               => '',
			'webhook_secret'            => '',
			'webhook_events'            => array( 'lead_created', 'status_changed' ),
			'enable_bulk_email'         => 0,
			'enable_bulk_sms'           => 0,
			'email_from_name'           => get_bloginfo( 'name' ) ? get_bloginfo( 'name' ) : 'Royal Technologies',
			'email_from_email'          => get_option( 'admin_email', '' ),
			'unsubscribe_page_text'     => __( 'You have been unsubscribed from future email updates. Thank you.', 'royal-lead-manager' ),
			'sms_provider'              => 'generic',
			'sms_username'              => '',
			'sms_api_url'               => '',
			'sms_api_method'            => 'POST',
			'sms_api_key'               => '',
			'sms_sender_id'             => '',
			'sms_transaction_type'      => 'T',
			'sms_param_api_key'         => 'api_key',
			'sms_param_sender_id'       => 'senderid',
			'sms_param_to'              => 'number',
			'sms_param_message'         => 'message',
			'sms_extra_params'          => '',
			'sms_balance_url'           => '',
			'sms_body_format'           => 'form',
			'sms_price'                 => '',
			'api_key_hash'              => '',
			'api_key_prefix'            => '',
			'api_rate_limit'            => 60,
			'delete_data_on_uninstall'  => 0,
		);
	}

	/**
	 * Built-in core pipeline statuses (always available).
	 *
	 * @return array<string,string>
	 */
	public static function core_statuses() {
		return array(
			'new'           => __( 'New', 'royal-lead-manager' ),
			'batch_given'   => __( 'Batch Given', 'royal-lead-manager' ),
			'contacted'     => __( 'Contacted', 'royal-lead-manager' ),
			'replied'       => __( 'Replied', 'royal-lead-manager' ),
			'demo_booked'   => __( 'Demo Booked', 'royal-lead-manager' ),
			'proposal_sent' => __( 'Proposal Sent', 'royal-lead-manager' ),
			'client'        => __( 'Client', 'royal-lead-manager' ),
			'excluded'      => __( 'Excluded', 'royal-lead-manager' ),
			'opted_out'     => __( 'Opted Out', 'royal-lead-manager' ),
		);
	}

	/**
	 * Seed default settings option if absent.
	 */
	public static function seed_defaults() {
		if ( false === get_option( self::OPTION_KEY, false ) ) {
			add_option( self::OPTION_KEY, self::defaults(), '', false );
		}
	}

	/**
	 * Retrieve all settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get_all() {
		$stored = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return wp_parse_args( $stored, self::defaults() );
	}

	/**
	 * Get a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::get_all();
		if ( array_key_exists( $key, $all ) ) {
			return $all[ $key ];
		}
		return $default;
	}

	/**
	 * Persist sanitized settings.
	 *
	 * @param array $raw Raw posted settings array.
	 * @return array Updated settings.
	 */
	public static function update( $raw ) {
		$current = self::get_all();

		$updated = $current;

		$updated['company_name']          = isset( $raw['company_name'] ) ? sanitize_text_field( wp_unslash( $raw['company_name'] ) ) : $current['company_name'];
		$updated['sender_name']           = isset( $raw['sender_name'] ) ? sanitize_text_field( wp_unslash( $raw['sender_name'] ) ) : $current['sender_name'];
		$updated['default_batch_size']    = isset( $raw['default_batch_size'] ) ? max( 1, min( 200, absint( $raw['default_batch_size'] ) ) ) : $current['default_batch_size'];
		$updated['product_list']          = isset( $raw['product_list'] ) ? RLM_Helpers::parse_list( wp_unslash( $raw['product_list'] ) ) : $current['product_list'];
		$updated['product_priority']      = isset( $raw['product_priority'] ) ? RLM_Helpers::parse_list( wp_unslash( $raw['product_priority'] ) ) : $current['product_priority'];
		$updated['lead_types']            = isset( $raw['lead_types'] ) ? array_map( 'sanitize_key', RLM_Helpers::parse_list( wp_unslash( $raw['lead_types'] ) ) ) : $current['lead_types'];
		$updated['custom_statuses']       = isset( $raw['custom_statuses'] ) ? array_map( 'sanitize_key', RLM_Helpers::parse_list( wp_unslash( $raw['custom_statuses'] ) ) ) : $current['custom_statuses'];

		$updated['custom_fields']         = isset( $raw['custom_fields'] ) ? RLM_Helpers::parse_list( wp_unslash( $raw['custom_fields'] ) ) : $current['custom_fields'];
		$updated['custom_fields']         = array_slice( array_values( (array) $updated['custom_fields'] ), 0, 20 );

		// Ensure core lead types stay non-empty.
		$updated['lead_types'] = array_values( array_unique( array_filter( $updated['lead_types'] ) ) );
		if ( empty( $updated['lead_types'] ) ) {
			$updated['lead_types'] = array( 'school', 'clinic', 'shop', 'other' );
		}
		$updated['custom_statuses'] = array_values( array_unique( array_filter( $updated['custom_statuses'] ) ) );

		if ( ! empty( $raw['assignable_users_submitted'] ) ) {
			$raw_users = isset( $raw['assignable_users'] ) ? (array) wp_unslash( $raw['assignable_users'] ) : array();
			$user_ids  = array_values( array_unique( array_filter( array_map( 'absint', $raw_users ) ) ) );
			if ( ! empty( $user_ids ) ) {
				$existing_ids = get_users(
					array(
						'include' => $user_ids,
						'fields'  => 'ID',
					)
				);
				$user_ids = array_values( array_map( 'absint', (array) $existing_ids ) );
			}
			$updated['assignable_users'] = $user_ids;
		}

		$updated['enable_bulk_email']        = ! empty( $raw['enable_bulk_email'] ) ? 1 : 0;
		$updated['followup_digest']          = ! empty( $raw['followup_digest'] ) ? 1 : 0;
		$updated['digest_extra_emails']      = isset( $raw['digest_extra_emails'] ) ? implode( ', ', array_filter( array_map( 'sanitize_email', RLM_Helpers::parse_list( wp_unslash( $raw['digest_extra_emails'] ) ) ) ) ) : $current['digest_extra_emails'];

		if ( ! empty( $raw['integrations_submitted'] ) ) {
			$updated['int_rafin_forms'] = ! empty( $raw['int_rafin_forms'] ) ? 1 : 0;
			$updated['int_cf7']         = ! empty( $raw['int_cf7'] ) ? 1 : 0;
			$updated['int_wpforms']     = ! empty( $raw['int_wpforms'] ) ? 1 : 0;
			$updated['int_elementor']   = ! empty( $raw['int_elementor'] ) ? 1 : 0;
			$updated['int_woocommerce'] = ! empty( $raw['int_woocommerce'] ) ? 1 : 0;
			$updated['int_default_tag'] = isset( $raw['int_default_tag'] ) ? sanitize_text_field( wp_unslash( $raw['int_default_tag'] ) ) : '';
			$updated['webhook_url']     = isset( $raw['webhook_url'] ) ? esc_url_raw( trim( wp_unslash( $raw['webhook_url'] ) ) ) : '';
			if ( ! empty( $raw['webhook_secret_clear'] ) ) {
				$updated['webhook_secret'] = '';
			} elseif ( isset( $raw['webhook_secret'] ) && '' !== trim( wp_unslash( $raw['webhook_secret'] ) ) ) {
				$updated['webhook_secret'] = sanitize_text_field( wp_unslash( $raw['webhook_secret'] ) );
			}
			$allowed_ev                = array( 'lead_created', 'status_changed' );
			$raw_ev                    = isset( $raw['webhook_events'] ) ? (array) wp_unslash( $raw['webhook_events'] ) : array();
			$updated['webhook_events'] = array_values( array_intersect( $allowed_ev, array_map( 'sanitize_key', $raw_ev ) ) );
		}
		$updated['enable_bulk_sms']          = ! empty( $raw['enable_bulk_sms'] ) ? 1 : 0;
		$updated['delete_data_on_uninstall'] = ! empty( $raw['delete_data_on_uninstall'] ) ? 1 : 0;

		$updated['email_from_name']       = isset( $raw['email_from_name'] ) ? sanitize_text_field( wp_unslash( $raw['email_from_name'] ) ) : $current['email_from_name'];
		$updated['email_from_email']      = isset( $raw['email_from_email'] ) ? sanitize_email( wp_unslash( $raw['email_from_email'] ) ) : $current['email_from_email'];
		$updated['unsubscribe_page_text'] = isset( $raw['unsubscribe_page_text'] ) ? sanitize_textarea_field( wp_unslash( $raw['unsubscribe_page_text'] ) ) : $current['unsubscribe_page_text'];

		$allowed_sms_providers   = array( 'generic', 'alpha', 'mimsms', 'bdwebs', 'greenweb', 'smsq' );
		$submitted_sms_provider  = isset( $raw['sms_provider'] ) ? sanitize_key( wp_unslash( $raw['sms_provider'] ) ) : $current['sms_provider'];
		$updated['sms_provider'] = in_array( $submitted_sms_provider, $allowed_sms_providers, true ) ? $submitted_sms_provider : 'generic';
		$updated['sms_username'] = isset( $raw['sms_username'] ) ? sanitize_text_field( wp_unslash( $raw['sms_username'] ) ) : $current['sms_username'];
		$tx_type                 = isset( $raw['sms_transaction_type'] ) ? strtoupper( sanitize_text_field( wp_unslash( $raw['sms_transaction_type'] ) ) ) : $current['sms_transaction_type'];
		$updated['sms_transaction_type'] = in_array( $tx_type, array( 'T', 'D', 'P' ), true ) ? $tx_type : 'T';

		$updated['sms_api_url']         = isset( $raw['sms_api_url'] ) ? esc_url_raw( trim( wp_unslash( $raw['sms_api_url'] ) ) ) : $current['sms_api_url'];
		$updated['sms_api_method']      = ( isset( $raw['sms_api_method'] ) && 'GET' === strtoupper( $raw['sms_api_method'] ) ) ? 'GET' : 'POST';
		$updated['sms_body_format']     = ( isset( $raw['sms_body_format'] ) && 'json' === strtolower( $raw['sms_body_format'] ) ) ? 'json' : 'form';

		// Keep existing SMS API key if blank field submitted unless clear flag is checked.
		if ( ! empty( $raw['sms_api_key_clear'] ) ) {
			$updated['sms_api_key'] = '';
		} elseif ( isset( $raw['sms_api_key'] ) && '' !== trim( wp_unslash( $raw['sms_api_key'] ) ) ) {
			$updated['sms_api_key'] = sanitize_text_field( wp_unslash( $raw['sms_api_key'] ) );
		}

		$updated['sms_sender_id']       = isset( $raw['sms_sender_id'] ) ? sanitize_text_field( wp_unslash( $raw['sms_sender_id'] ) ) : $current['sms_sender_id'];
		$updated['sms_param_api_key']   = isset( $raw['sms_param_api_key'] ) ? sanitize_text_field( wp_unslash( $raw['sms_param_api_key'] ) ) : $current['sms_param_api_key'];
		$updated['sms_param_sender_id'] = isset( $raw['sms_param_sender_id'] ) ? sanitize_text_field( wp_unslash( $raw['sms_param_sender_id'] ) ) : $current['sms_param_sender_id'];
		$updated['sms_param_to']        = isset( $raw['sms_param_to'] ) ? sanitize_text_field( wp_unslash( $raw['sms_param_to'] ) ) : $current['sms_param_to'];
		$updated['sms_param_message']   = isset( $raw['sms_param_message'] ) ? sanitize_text_field( wp_unslash( $raw['sms_param_message'] ) ) : $current['sms_param_message'];
		$updated['sms_extra_params']    = isset( $raw['sms_extra_params'] ) ? sanitize_textarea_field( wp_unslash( $raw['sms_extra_params'] ) ) : $current['sms_extra_params'];
		$updated['sms_balance_url']     = isset( $raw['sms_balance_url'] ) ? esc_url_raw( trim( wp_unslash( $raw['sms_balance_url'] ) ) ) : $current['sms_balance_url'];

		if ( isset( $raw['sms_price'] ) ) {
			$price = trim( wp_unslash( $raw['sms_price'] ) );
			$updated['sms_price'] = '' === $price ? '' : number_format( max( 0, (float) $price ), 4, '.', '' );
		}

		$updated['api_rate_limit'] = isset( $raw['api_rate_limit'] ) ? max( 5, min( 1000, absint( $raw['api_rate_limit'] ) ) ) : $current['api_rate_limit'];

		update_option( self::OPTION_KEY, $updated, false );
		return $updated;
	}

	/**
	 * Get configured custom lead fields as key => label.
	 *
	 * @return array<string,string>
	 */
	public static function get_custom_fields() {
		$raw    = self::get( 'custom_fields', array() );
		$fields = array();
		if ( ! is_array( $raw ) ) {
			return $fields;
		}
		foreach ( $raw as $label ) {
			$label = trim( (string) $label );
			if ( '' === $label ) {
				continue;
			}
			$fields[ self::custom_field_key( $label ) ] = $label;
		}
		return $fields;
	}

	/**
	 * Derive a stable storage key from a custom field label.
	 *
	 * @param string $label Field label.
	 * @return string
	 */
	public static function custom_field_key( $label ) {
		$key = sanitize_key( str_replace( ' ', '_', strtolower( remove_accents( (string) $label ) ) ) );
		if ( '' === $key ) {
			$key = 'cf' . substr( md5( (string) $label ), 0, 8 );
		}
		return substr( $key, 0, 40 );
	}

	/**
	 * Get merged statuses (core + custom).
	 *
	 * @return array<string,string>
	 */
	public static function get_statuses() {
		$statuses = self::core_statuses();
		$custom   = self::get( 'custom_statuses', array() );
		if ( is_array( $custom ) ) {
			foreach ( $custom as $slug ) {
				$slug = sanitize_key( $slug );
				if ( '' !== $slug && ! isset( $statuses[ $slug ] ) ) {
					$statuses[ $slug ] = RLM_Helpers::humanize_slug( $slug );
				}
			}
		}
		return $statuses;
	}

	/**
	 * Get configured lead types as slug => label.
	 *
	 * @return array<string,string>
	 */
	public static function get_lead_types() {
		$raw   = self::get( 'lead_types', array( 'school', 'clinic', 'shop', 'other' ) );
		$types = array();
		foreach ( $raw as $slug ) {
			$slug = sanitize_key( $slug );
			if ( '' !== $slug ) {
				$types[ $slug ] = RLM_Helpers::humanize_slug( $slug );
			}
		}
		if ( empty( $types ) ) {
			$types = array(
				'school' => __( 'School', 'royal-lead-manager' ),
				'clinic' => __( 'Clinic', 'royal-lead-manager' ),
				'shop'   => __( 'Shop', 'royal-lead-manager' ),
				'other'  => __( 'Other', 'royal-lead-manager' ),
			);
		}
		return $types;
	}

	/**
	 * Get product list.
	 *
	 * @return string[]
	 */
	public static function get_products() {
		$list = self::get( 'product_list', array() );
		return is_array( $list ) ? array_values( array_filter( $list ) ) : array();
	}

	/**
	 * Get product priority order for daily batches.
	 *
	 * @return string[]
	 */
	public static function get_product_priority() {
		$list = self::get( 'product_priority', array() );
		return is_array( $list ) ? array_values( array_filter( $list ) ) : array();
	}

	/**
	 * Get assignable WordPress user IDs configured in Settings.
	 *
	 * @return int[]
	 */
	public static function get_assignable_user_ids() {
		$ids = self::get( 'assignable_users', array() );
		if ( ! is_array( $ids ) ) {
			return array();
		}
		return array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
	}

	/**
	 * Get assignable WordPress users as user_id => display label.
	 * Returns only users explicitly checked in Settings.
	 * Appends (@username) when duplicate display names are selected.
	 *
	 * @return array<int,string>
	 */
	public static function get_assignable_users() {
		$ids = self::get_assignable_user_ids();
		if ( empty( $ids ) ) {
			return array();
		}

		$users = get_users(
			array(
				'include' => $ids,
				'orderby' => 'display_name',
				'order'   => 'ASC',
				'fields'  => array( 'ID', 'display_name', 'user_login' ),
			)
		);

		if ( empty( $users ) ) {
			return array();
		}

		$name_counts = array();
		foreach ( $users as $u ) {
			$key                 = strtolower( trim( (string) $u->display_name ) );
			$name_counts[ $key ] = isset( $name_counts[ $key ] ) ? $name_counts[ $key ] + 1 : 1;
		}

		$options = array();
		foreach ( $users as $u ) {
			$uid   = (int) $u->ID;
			$label = (string) $u->display_name;
			$key   = strtolower( trim( $label ) );
			if ( isset( $name_counts[ $key ] ) && $name_counts[ $key ] > 1 && '' !== (string) $u->user_login ) {
				$label .= ' (@' . $u->user_login . ')';
			}
			$options[ $uid ] = $label;
		}

		return $options;
	}

	/**
	 * Generate a new REST API key, save its hash, and return the plaintext key ONCE.
	 *
	 * @return string Plaintext API key.
	 */
	public static function generate_api_key() {
		$random    = bin2hex( random_bytes( 24 ) );
		$plaintext = 'rlm_' . $random;
		$hash      = self::hash_api_key( $plaintext );

		$settings                   = self::get_all();
		$settings['api_key_hash']   = $hash;
		$settings['api_key_prefix'] = substr( $plaintext, 0, 10 ) . '...' . substr( $plaintext, -4 );
		update_option( self::OPTION_KEY, $settings, false );

		return $plaintext;
	}

	/**
	 * Revoke the active REST API key.
	 */
	public static function revoke_api_key() {
		$settings                   = self::get_all();
		$settings['api_key_hash']   = '';
		$settings['api_key_prefix'] = '';
		update_option( self::OPTION_KEY, $settings, false );
	}

	/**
	 * Compute HMAC-SHA256 hash of an API key.
	 *
	 * @param string $api_key Plaintext API key.
	 * @return string
	 */
	public static function hash_api_key( $api_key ) {
		return hash_hmac( 'sha256', (string) $api_key, wp_salt( 'auth' ) );
	}

	/**
	 * Verify an incoming API key against the stored hash using constant-time comparison.
	 *
	 * @param string $api_key Plaintext API key from X-RLM-Key header.
	 * @return bool
	 */
	public static function verify_api_key( $api_key ) {
		$api_key = trim( (string) $api_key );
		if ( '' === $api_key ) {
			return false;
		}
		$stored_hash = (string) self::get( 'api_key_hash', '' );
		if ( '' === $stored_hash ) {
			return false;
		}
		$incoming_hash = self::hash_api_key( $api_key );
		return hash_equals( $stored_hash, $incoming_hash );
	}
}
