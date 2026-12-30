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
			'sms_gateways'              => array(),
			'api_keys'                  => array(),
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

		// Always preserve multi-gateway list and API keys when saving main settings form.
		$updated['sms_gateways']   = isset( $current['sms_gateways'] ) && is_array( $current['sms_gateways'] ) ? $current['sms_gateways'] : array();
		$updated['api_keys']       = isset( $current['api_keys'] ) && is_array( $current['api_keys'] ) ? $current['api_keys'] : array();
		$updated['api_key_hash']   = isset( $current['api_key_hash'] ) ? (string) $current['api_key_hash'] : '';
		$updated['api_key_prefix'] = isset( $current['api_key_prefix'] ) ? (string) $current['api_key_prefix'] : '';

		$updated['api_rate_limit'] = isset( $raw['api_rate_limit'] ) ? max( 5, min( 1000, absint( $raw['api_rate_limit'] ) ) ) : $current['api_rate_limit'];

		update_option( self::OPTION_KEY, $updated, false );
		return $updated;
	}

	/**
	 * Supported SMS gateway provider slugs and labels.
	 *
	 * @return array<string,string>
	 */
	public static function sms_providers() {
		return array(
			'generic'  => __( 'Generic HTTP API (Custom URL & Param Mapping)', 'royal-lead-manager' ),
			'alpha'    => __( 'Alpha SMS (sms.net.bd)', 'royal-lead-manager' ),
			'mimsms'   => __( 'MimSMS (api.mimsms.com)', 'royal-lead-manager' ),
			'bdwebs'   => __( 'BDWebs SMS (bdwebs.com — Auto Bangla Unicode)', 'royal-lead-manager' ),
			'greenweb' => __( 'GreenWeb SMS (greenweb.com.bd)', 'royal-lead-manager' ),
			'smsq'     => __( 'SMSQ (smsq.com.bd)', 'royal-lead-manager' ),
		);
	}

	/**
	 * Short display name for a provider slug.
	 *
	 * @param string $provider Provider slug.
	 * @return string
	 */
	public static function sms_provider_short_label( $provider ) {
		$map = array(
			'generic'  => __( 'Generic HTTP API', 'royal-lead-manager' ),
			'alpha'    => __( 'Alpha Net SMS', 'royal-lead-manager' ),
			'mimsms'   => __( 'MimSMS', 'royal-lead-manager' ),
			'bdwebs'   => __( 'BDWebs SMS', 'royal-lead-manager' ),
			'greenweb' => __( 'GreenWeb SMS', 'royal-lead-manager' ),
			'smsq'     => __( 'SMSQ', 'royal-lead-manager' ),
		);
		$provider = sanitize_key( (string) $provider );
		return isset( $map[ $provider ] ) ? $map[ $provider ] : __( 'Generic HTTP API', 'royal-lead-manager' );
	}

	/**
	 * Build a normalized SMS gateway array from raw data.
	 *
	 * @param array $raw      Raw gateway fields.
	 * @param array $existing Existing gateway fields (for preserving API key).
	 * @return array
	 */
	private static function normalize_sms_gateway( $raw, $existing = array() ) {
		$allowed_providers = array_keys( self::sms_providers() );
		$provider          = isset( $raw['provider'] ) ? sanitize_key( (string) $raw['provider'] ) : ( isset( $existing['provider'] ) ? $existing['provider'] : 'generic' );
		if ( ! in_array( $provider, $allowed_providers, true ) ) {
			$provider = 'generic';
		}

		$name = isset( $raw['name'] ) ? sanitize_text_field( (string) $raw['name'] ) : ( isset( $existing['name'] ) ? (string) $existing['name'] : '' );
		if ( '' === $name ) {
			$name = self::sms_provider_short_label( $provider );
		}

		$tx_type = isset( $raw['transaction_type'] ) ? strtoupper( sanitize_text_field( (string) $raw['transaction_type'] ) ) : ( isset( $existing['transaction_type'] ) ? (string) $existing['transaction_type'] : 'T' );
		if ( ! in_array( $tx_type, array( 'T', 'D', 'P' ), true ) ) {
			$tx_type = 'T';
		}

		$api_key = isset( $existing['api_key'] ) ? (string) $existing['api_key'] : '';
		if ( ! empty( $raw['api_key_clear'] ) ) {
			$api_key = '';
		} elseif ( isset( $raw['api_key'] ) && '' !== trim( (string) $raw['api_key'] ) ) {
			$api_key = sanitize_text_field( (string) $raw['api_key'] );
		}

		$price_raw = isset( $raw['price'] ) ? trim( (string) $raw['price'] ) : ( isset( $existing['price'] ) ? (string) $existing['price'] : '' );
		$price     = '' === $price_raw ? '' : number_format( max( 0, (float) $price_raw ), 4, '.', '' );

		$id = isset( $existing['id'] ) && '' !== (string) $existing['id']
			? sanitize_key( (string) $existing['id'] )
			: 'gw_' . substr( md5( uniqid( '', true ) ), 0, 10 );

		$created_at = isset( $existing['created_at'] ) && '' !== (string) $existing['created_at']
			? (string) $existing['created_at']
			: ( isset( $raw['created_at'] ) && '' !== (string) $raw['created_at'] ? sanitize_text_field( (string) $raw['created_at'] ) : current_time( 'mysql' ) );

		$last_balance = isset( $raw['last_balance'] )
			? sanitize_text_field( (string) $raw['last_balance'] )
			: ( isset( $existing['last_balance'] ) ? (string) $existing['last_balance'] : '' );

		return array(
			'id'               => $id,
			'name'             => $name,
			'provider'         => $provider,
			'priority'         => max( 1, min( 999, isset( $raw['priority'] ) ? absint( $raw['priority'] ) : ( isset( $existing['priority'] ) ? absint( $existing['priority'] ) : 1 ) ) ),
			'status'           => isset( $raw['status'] ) ? ( ! empty( $raw['status'] ) ? 1 : 0 ) : ( isset( $existing['status'] ) ? ( ! empty( $existing['status'] ) ? 1 : 0 ) : 1 ),
			'username'         => isset( $raw['username'] ) ? sanitize_text_field( (string) $raw['username'] ) : ( isset( $existing['username'] ) ? (string) $existing['username'] : '' ),
			'api_key'          => $api_key,
			'sender_id'        => isset( $raw['sender_id'] ) ? sanitize_text_field( (string) $raw['sender_id'] ) : ( isset( $existing['sender_id'] ) ? (string) $existing['sender_id'] : '' ),
			'transaction_type' => $tx_type,
			'price'            => $price,
			'api_url'          => isset( $raw['api_url'] ) ? esc_url_raw( trim( (string) $raw['api_url'] ) ) : ( isset( $existing['api_url'] ) ? (string) $existing['api_url'] : '' ),
			'balance_url'      => isset( $raw['balance_url'] ) ? esc_url_raw( trim( (string) $raw['balance_url'] ) ) : ( isset( $existing['balance_url'] ) ? (string) $existing['balance_url'] : '' ),
			'api_method'       => isset( $raw['api_method'] ) ? ( 'GET' === strtoupper( (string) $raw['api_method'] ) ? 'GET' : 'POST' ) : ( isset( $existing['api_method'] ) ? (string) $existing['api_method'] : 'POST' ),
			'body_format'      => isset( $raw['body_format'] ) ? ( 'json' === strtolower( (string) $raw['body_format'] ) ? 'json' : 'form' ) : ( isset( $existing['body_format'] ) ? (string) $existing['body_format'] : 'form' ),
			'param_api_key'    => isset( $raw['param_api_key'] ) ? sanitize_text_field( (string) $raw['param_api_key'] ) : ( isset( $existing['param_api_key'] ) ? (string) $existing['param_api_key'] : 'api_key' ),
			'param_sender_id'  => isset( $raw['param_sender_id'] ) ? sanitize_text_field( (string) $raw['param_sender_id'] ) : ( isset( $existing['param_sender_id'] ) ? (string) $existing['param_sender_id'] : 'senderid' ),
			'param_to'         => isset( $raw['param_to'] ) ? sanitize_text_field( (string) $raw['param_to'] ) : ( isset( $existing['param_to'] ) ? (string) $existing['param_to'] : 'number' ),
			'param_message'    => isset( $raw['param_message'] ) ? sanitize_text_field( (string) $raw['param_message'] ) : ( isset( $existing['param_message'] ) ? (string) $existing['param_message'] : 'message' ),
			'extra_params'     => isset( $raw['extra_params'] ) ? sanitize_textarea_field( (string) $raw['extra_params'] ) : ( isset( $existing['extra_params'] ) ? (string) $existing['extra_params'] : '' ),
			'last_balance'     => $last_balance,
			'created_at'       => $created_at,
		);
	}

	/**
	 * Build a legacy SMS gateway entry from flat sms_* settings when migrating.
	 *
	 * @param array $settings Full settings array.
	 * @return array|null
	 */
	private static function legacy_sms_gateway( $settings ) {
		$has_legacy = ( '' !== trim( (string) ( isset( $settings['sms_api_key'] ) ? $settings['sms_api_key'] : '' ) ) )
			|| ( '' !== trim( (string) ( isset( $settings['sms_api_url'] ) ? $settings['sms_api_url'] : '' ) ) )
			|| ( '' !== trim( (string) ( isset( $settings['sms_username'] ) ? $settings['sms_username'] : '' ) ) );

		if ( ! $has_legacy ) {
			return null;
		}

		$provider = isset( $settings['sms_provider'] ) ? sanitize_key( (string) $settings['sms_provider'] ) : 'generic';

		return self::normalize_sms_gateway(
			array(
				'name'             => self::sms_provider_short_label( $provider ),
				'provider'         => $provider,
				'priority'         => 1,
				'status'           => 1,
				'username'         => isset( $settings['sms_username'] ) ? $settings['sms_username'] : '',
				'api_key'          => isset( $settings['sms_api_key'] ) ? $settings['sms_api_key'] : '',
				'sender_id'        => isset( $settings['sms_sender_id'] ) ? $settings['sms_sender_id'] : '',
				'transaction_type' => isset( $settings['sms_transaction_type'] ) ? $settings['sms_transaction_type'] : 'T',
				'price'            => isset( $settings['sms_price'] ) ? $settings['sms_price'] : '',
				'api_url'          => isset( $settings['sms_api_url'] ) ? $settings['sms_api_url'] : '',
				'balance_url'      => isset( $settings['sms_balance_url'] ) ? $settings['sms_balance_url'] : '',
				'api_method'       => isset( $settings['sms_api_method'] ) ? $settings['sms_api_method'] : 'POST',
				'body_format'      => isset( $settings['sms_body_format'] ) ? $settings['sms_body_format'] : 'form',
				'param_api_key'    => isset( $settings['sms_param_api_key'] ) ? $settings['sms_param_api_key'] : 'api_key',
				'param_sender_id'  => isset( $settings['sms_param_sender_id'] ) ? $settings['sms_param_sender_id'] : 'senderid',
				'param_to'         => isset( $settings['sms_param_to'] ) ? $settings['sms_param_to'] : 'number',
				'param_message'    => isset( $settings['sms_param_message'] ) ? $settings['sms_param_message'] : 'message',
				'extra_params'     => isset( $settings['sms_extra_params'] ) ? $settings['sms_extra_params'] : '',
			),
			array(
				'id' => 'gw_legacy',
			)
		);
	}

	/**
	 * Retrieve all configured SMS gateways sorted by priority ascending.
	 * Auto-includes legacy flat SMS config if no multi-gateway entries exist yet.
	 *
	 * @param bool $active_only Return only active gateways.
	 * @return array[]
	 */
	public static function get_sms_gateways( $active_only = false ) {
		$all      = self::get_all();
		$gateways = isset( $all['sms_gateways'] ) && is_array( $all['sms_gateways'] ) ? $all['sms_gateways'] : array();

		if ( empty( $gateways ) ) {
			$legacy = self::legacy_sms_gateway( $all );
			if ( null !== $legacy ) {
				$gateways = array( $legacy );
			}
		}

		usort(
			$gateways,
			function ( $a, $b ) {
				$pa = isset( $a['priority'] ) ? (int) $a['priority'] : 99;
				$pb = isset( $b['priority'] ) ? (int) $b['priority'] : 99;
				if ( $pa !== $pb ) {
					return $pa - $pb;
				}
				return strcmp( isset( $a['created_at'] ) ? (string) $a['created_at'] : '', isset( $b['created_at'] ) ? (string) $b['created_at'] : '' );
			}
		);

		if ( $active_only ) {
			$gateways = array_values(
				array_filter(
					$gateways,
					function ( $gw ) {
						return ! empty( $gw['status'] );
					}
				)
			);
		}

		return array_values( $gateways );
	}

	/**
	 * Get a single SMS gateway by ID.
	 *
	 * @param string $id Gateway ID.
	 * @return array|null
	 */
	public static function get_sms_gateway( $id ) {
		$id = sanitize_key( (string) $id );
		if ( '' === $id ) {
			return null;
		}
		foreach ( self::get_sms_gateways( false ) as $gw ) {
			if ( isset( $gw['id'] ) && $gw['id'] === $id ) {
				return $gw;
			}
		}
		return null;
	}

	/**
	 * Create or update an SMS gateway entry.
	 *
	 * @param array $raw Raw POST data.
	 * @return array Saved gateway record.
	 */
	public static function save_sms_gateway( $raw ) {
		$all      = self::get_all();
		$gateways = self::get_sms_gateways( false );
		$id       = isset( $raw['id'] ) ? sanitize_key( (string) $raw['id'] ) : '';
		$found    = false;
		$saved    = null;

		foreach ( $gateways as $idx => $gw ) {
			if ( '' !== $id && isset( $gw['id'] ) && $gw['id'] === $id ) {
				$saved            = self::normalize_sms_gateway( $raw, $gw );
				$gateways[ $idx ] = $saved;
				$found            = true;
				break;
			}
		}

		if ( ! $found ) {
			$saved      = self::normalize_sms_gateway( $raw, array() );
			$gateways[] = $saved;
		}

		$all['sms_gateways'] = array_values( $gateways );

		// Sync primary legacy flat fields to highest-priority active gateway for compatibility.
		$active = array_values(
			array_filter(
				$all['sms_gateways'],
				function ( $gw ) {
					return ! empty( $gw['status'] );
				}
			)
		);
		if ( ! empty( $active ) ) {
			usort(
				$active,
				function ( $a, $b ) {
					return ( (int) $a['priority'] ) - ( (int) $b['priority'] );
				}
			);
			$primary                  = $active[0];
			$all['sms_provider']      = $primary['provider'];
			$all['sms_username']      = $primary['username'];
			$all['sms_api_key']       = $primary['api_key'];
			$all['sms_sender_id']     = $primary['sender_id'];
			$all['sms_transaction_type'] = $primary['transaction_type'];
			$all['sms_api_url']       = $primary['api_url'];
			$all['sms_balance_url']   = $primary['balance_url'];
			$all['sms_api_method']    = $primary['api_method'];
			$all['sms_body_format']   = $primary['body_format'];
			$all['sms_param_api_key'] = $primary['param_api_key'];
			$all['sms_param_sender_id'] = $primary['param_sender_id'];
			$all['sms_param_to']      = $primary['param_to'];
			$all['sms_param_message'] = $primary['param_message'];
			$all['sms_extra_params']  = $primary['extra_params'];
			$all['sms_price']         = $primary['price'];
		}

		update_option( self::OPTION_KEY, $all, false );
		return $saved;
	}

	/**
	 * Delete an SMS gateway by ID.
	 *
	 * @param string $id Gateway ID.
	 * @return bool True if deleted.
	 */
	public static function delete_sms_gateway( $id ) {
		$id       = sanitize_key( (string) $id );
		$all      = self::get_all();
		$gateways = self::get_sms_gateways( false );
		$kept     = array();
		$deleted  = false;

		foreach ( $gateways as $gw ) {
			if ( isset( $gw['id'] ) && $gw['id'] === $id ) {
				$deleted = true;
				continue;
			}
			$kept[] = $gw;
		}

		if ( ! $deleted ) {
			return false;
		}

		$all['sms_gateways'] = array_values( $kept );

		// Clear legacy flat credentials when deleting the migrated legacy entry or last gateway.
		if ( empty( $kept ) || 'gw_legacy' === $id ) {
			$all['sms_api_key']   = '';
			$all['sms_api_url']   = '';
			$all['sms_username']  = '';
			$all['sms_sender_id'] = '';
		}

		update_option( self::OPTION_KEY, $all, false );
		return true;
	}

	/**
	 * Persist cached balance text for a gateway.
	 *
	 * @param string $id      Gateway ID.
	 * @param string $balance Balance text.
	 */
	public static function update_sms_gateway_balance( $id, $balance ) {
		$id       = sanitize_key( (string) $id );
		$all      = self::get_all();
		$gateways = self::get_sms_gateways( false );
		$changed  = false;

		foreach ( $gateways as $idx => $gw ) {
			if ( isset( $gw['id'] ) && $gw['id'] === $id ) {
				$gateways[ $idx ]['last_balance'] = sanitize_text_field( (string) $balance );
				$changed                          = true;
				break;
			}
		}

		if ( $changed ) {
			$all['sms_gateways'] = array_values( $gateways );
			update_option( self::OPTION_KEY, $all, false );
		}
	}

	/**
	 * Get the effective per-SMS price (from highest-priority active gateway or legacy setting).
	 *
	 * @return float
	 */
	public static function get_effective_sms_price() {
		$active = self::get_sms_gateways( true );
		foreach ( $active as $gw ) {
			if ( isset( $gw['price'] ) && '' !== trim( (string) $gw['price'] ) ) {
				return (float) $gw['price'];
			}
		}
		return (float) self::get( 'sms_price', 0 );
	}

	/**
	 * Determine whether a gateway supports live balance queries.
	 *
	 * @param array $gw Gateway record.
	 * @return bool
	 */
	public static function sms_gateway_supports_balance( $gw ) {
		$provider = isset( $gw['provider'] ) ? sanitize_key( (string) $gw['provider'] ) : 'generic';
		if ( in_array( $provider, array( 'alpha', 'mimsms', 'bdwebs' ), true ) ) {
			return true;
		}
		return ! empty( $gw['balance_url'] );
	}

	/**
	 * Prepare a gateway record for safe frontend JSON (masks API key).
	 *
	 * @param array $gw Gateway record.
	 * @return array
	 */
	public static function format_sms_gateway_for_ui( $gw ) {
		$created_ts = ! empty( $gw['created_at'] ) ? strtotime( (string) $gw['created_at'] ) : false;
		$added_ago  = $created_ts
			? sprintf(
				/* translators: %s: human-readable time difference */
				__( 'Added %s ago', 'royal-lead-manager' ),
				human_time_diff( $created_ts, current_time( 'timestamp' ) )
			)
			: __( 'Configured', 'royal-lead-manager' );

		return array(
			'id'               => (string) ( isset( $gw['id'] ) ? $gw['id'] : '' ),
			'name'             => (string) ( isset( $gw['name'] ) ? $gw['name'] : '' ),
			'provider'         => (string) ( isset( $gw['provider'] ) ? $gw['provider'] : 'generic' ),
			'provider_label'   => self::sms_provider_short_label( isset( $gw['provider'] ) ? $gw['provider'] : 'generic' ),
			'priority'         => (int) ( isset( $gw['priority'] ) ? $gw['priority'] : 1 ),
			'status'           => ! empty( $gw['status'] ) ? 1 : 0,
			'username'         => (string) ( isset( $gw['username'] ) ? $gw['username'] : '' ),
			'has_api_key'      => ! empty( $gw['api_key'] ),
			'sender_id'        => (string) ( isset( $gw['sender_id'] ) ? $gw['sender_id'] : '' ),
			'transaction_type' => (string) ( isset( $gw['transaction_type'] ) ? $gw['transaction_type'] : 'T' ),
			'price'            => (string) ( isset( $gw['price'] ) ? $gw['price'] : '' ),
			'api_url'          => (string) ( isset( $gw['api_url'] ) ? $gw['api_url'] : '' ),
			'balance_url'      => (string) ( isset( $gw['balance_url'] ) ? $gw['balance_url'] : '' ),
			'api_method'       => (string) ( isset( $gw['api_method'] ) ? $gw['api_method'] : 'POST' ),
			'body_format'      => (string) ( isset( $gw['body_format'] ) ? $gw['body_format'] : 'form' ),
			'param_api_key'    => (string) ( isset( $gw['param_api_key'] ) ? $gw['param_api_key'] : 'api_key' ),
			'param_sender_id'  => (string) ( isset( $gw['param_sender_id'] ) ? $gw['param_sender_id'] : 'senderid' ),
			'param_to'         => (string) ( isset( $gw['param_to'] ) ? $gw['param_to'] : 'number' ),
			'param_message'    => (string) ( isset( $gw['param_message'] ) ? $gw['param_message'] : 'message' ),
			'extra_params'     => (string) ( isset( $gw['extra_params'] ) ? $gw['extra_params'] : '' ),
			'last_balance'     => (string) ( isset( $gw['last_balance'] ) ? $gw['last_balance'] : '' ),
			'supports_balance' => self::sms_gateway_supports_balance( $gw ),
			'added_ago'        => $added_ago,
		);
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
	 * Build a masked prefix representation of a plaintext API key.
	 *
	 * @param string $plaintext Plaintext API key.
	 * @return string
	 */
	private static function mask_api_key_prefix( $plaintext ) {
		$plaintext = (string) $plaintext;
		return substr( $plaintext, 0, 10 ) . '...' . substr( $plaintext, -4 );
	}

	/**
	 * Normalize a single API key name/label.
	 *
	 * @param string $name Raw key label.
	 * @return string
	 */
	private static function sanitize_api_key_name( $name ) {
		$name = trim( sanitize_text_field( (string) $name ) );
		if ( '' === $name ) {
			return '';
		}
		if ( function_exists( 'mb_substr' ) ) {
			$name = mb_substr( $name, 0, 100, 'UTF-8' );
		} else {
			$name = substr( $name, 0, 100 );
		}
		return $name;
	}

	/**
	 * Build a legacy API key entry from the old single-key option fields so existing
	 * integrations keep working seamlessly after upgrading to multiple API keys.
	 *
	 * @param array $settings Full settings array.
	 * @return array|null
	 */
	private static function legacy_api_key_entry( $settings ) {
		$hash = isset( $settings['api_key_hash'] ) ? trim( (string) $settings['api_key_hash'] ) : '';
		if ( '' === $hash ) {
			return null;
		}
		$prefix = isset( $settings['api_key_prefix'] ) ? sanitize_text_field( (string) $settings['api_key_prefix'] ) : '';
		if ( '' === $prefix ) {
			$prefix = 'rlm_...';
		}
		return array(
			'id'         => 'key_legacy',
			'name'       => __( 'Legacy API Key', 'royal-lead-manager' ),
			'hash'       => $hash,
			'prefix'     => $prefix,
			'created_at' => '',
			'created_by' => 0,
			'is_legacy'  => true,
		);
	}

	/**
	 * Return all stored REST API keys (including any unmigrated legacy single key).
	 *
	 * @return array[]
	 */
	public static function get_api_keys() {
		$settings = self::get_all();
		$raw_keys = isset( $settings['api_keys'] ) && is_array( $settings['api_keys'] ) ? $settings['api_keys'] : array();
		$keys     = array();
		$seen_ids = array();

		foreach ( $raw_keys as $entry ) {
			if ( ! is_array( $entry ) || empty( $entry['hash'] ) || empty( $entry['id'] ) ) {
				continue;
			}
			$id = sanitize_key( (string) $entry['id'] );
			if ( '' === $id || isset( $seen_ids[ $id ] ) ) {
				continue;
			}
			$seen_ids[ $id ] = true;
			$name            = isset( $entry['name'] ) ? self::sanitize_api_key_name( $entry['name'] ) : '';
			$keys[]          = array(
				'id'         => $id,
				'name'       => '' !== $name ? $name : __( 'API Key', 'royal-lead-manager' ),
				'hash'       => (string) $entry['hash'],
				'prefix'     => isset( $entry['prefix'] ) ? sanitize_text_field( (string) $entry['prefix'] ) : 'rlm_...',
				'created_at' => isset( $entry['created_at'] ) ? sanitize_text_field( (string) $entry['created_at'] ) : '',
				'created_by' => isset( $entry['created_by'] ) ? absint( $entry['created_by'] ) : 0,
				'is_legacy'  => ! empty( $entry['is_legacy'] ),
			);
		}

		// Preserve any existing single-key hash that has not yet been materialized into api_keys.
		$legacy = self::legacy_api_key_entry( $settings );
		if ( null !== $legacy ) {
			$already_present = false;
			foreach ( $keys as $existing ) {
				if ( hash_equals( $existing['hash'], $legacy['hash'] ) || $existing['id'] === $legacy['id'] ) {
					$already_present = true;
					break;
				}
			}
			if ( ! $already_present ) {
				array_unshift( $keys, $legacy );
			}
		}

		return array_values( $keys );
	}

	/**
	 * Read the last-used timestamp for an API key (stored separately to avoid option races).
	 *
	 * @param string $id Key ID.
	 * @return string MySQL datetime string or empty string.
	 */
	public static function get_api_key_last_used( $id ) {
		$id = sanitize_key( (string) $id );
		if ( '' === $id ) {
			return '';
		}
		$val = get_transient( 'rlm_ak_lu_' . $id );
		if ( is_array( $val ) && ! empty( $val['at'] ) ) {
			return (string) $val['at'];
		}
		return '';
	}

	/**
	 * Update the last-used timestamp for an API key (throttled to once every 5 minutes).
	 *
	 * @param string $id Key ID.
	 */
	private static function touch_api_key_last_used( $id ) {
		$id = sanitize_key( (string) $id );
		if ( '' === $id ) {
			return;
		}
		$now  = time();
		$prev = get_transient( 'rlm_ak_lu_' . $id );
		if ( is_array( $prev ) && ! empty( $prev['ts'] ) && ( $now - (int) $prev['ts'] ) < 300 ) {
			return;
		}
		set_transient(
			'rlm_ak_lu_' . $id,
			array(
				'ts' => $now,
				'at' => RLM_Helpers::now(),
			),
			30 * DAY_IN_SECONDS
		);
	}

	/**
	 * Format an API key record safely for admin UI output (never exposes the hash).
	 *
	 * @param array $entry Key entry from get_api_keys().
	 * @return array
	 */
	public static function format_api_key_for_ui( $entry ) {
		$id         = isset( $entry['id'] ) ? sanitize_key( (string) $entry['id'] ) : '';
		$created_at = isset( $entry['created_at'] ) ? (string) $entry['created_at'] : '';
		$created_by = isset( $entry['created_by'] ) ? absint( $entry['created_by'] ) : 0;
		$is_legacy  = ! empty( $entry['is_legacy'] );

		$created_by_name = '';
		if ( $created_by > 0 ) {
			$u               = get_userdata( $created_by );
			$created_by_name = $u ? (string) $u->display_name : '';
		}

		if ( '' !== $created_at ) {
			$created_label = $created_at;
		} elseif ( $is_legacy ) {
			$created_label = __( 'Existing (before multi-key)', 'royal-lead-manager' );
		} else {
			$created_label = '—';
		}

		$last_used       = self::get_api_key_last_used( $id );
		$last_used_label = __( 'Never', 'royal-lead-manager' );
		if ( '' !== $last_used ) {
			$lu_ts = strtotime( $last_used );
			if ( $lu_ts ) {
				$last_used_label = sprintf(
					/* translators: %s: human-readable time difference */
					__( '%s ago', 'royal-lead-manager' ),
					human_time_diff( $lu_ts, current_time( 'timestamp' ) )
				);
			} else {
				$last_used_label = $last_used;
			}
		}

		return array(
			'id'              => $id,
			'name'            => isset( $entry['name'] ) ? (string) $entry['name'] : __( 'API Key', 'royal-lead-manager' ),
			'prefix'          => isset( $entry['prefix'] ) ? (string) $entry['prefix'] : 'rlm_...',
			'created_at'      => $created_at,
			'created_label'   => $created_label,
			'created_by_name' => $created_by_name,
			'last_used'       => $last_used,
			'last_used_label' => $last_used_label,
			'is_legacy'       => $is_legacy,
		);
	}

	/**
	 * Persist the materialized API key list and clear legacy single-key fields so
	 * revoked legacy keys cannot reappear.
	 *
	 * @param array[] $keys Full API key list to persist.
	 */
	private static function save_api_keys( $keys ) {
		$settings                   = self::get_all();
		$settings['api_keys']       = array_values( $keys );
		$settings['api_key_hash']   = '';
		$settings['api_key_prefix'] = '';
		update_option( self::OPTION_KEY, $settings, false );
	}

	/**
	 * Create a new named REST API key without affecting existing keys.
	 * Returns the plaintext key ONCE inside the result array.
	 *
	 * @param string $name Human-readable label for the key (e.g. person or app name).
	 * @return array{key:string,record:array}|WP_Error
	 */
	public static function create_api_key( $name ) {
		$name = self::sanitize_api_key_name( $name );
		if ( '' === $name ) {
			return new WP_Error(
				'rlm_api_key_name_required',
				__( 'Please enter a name or label for this API key.', 'royal-lead-manager' )
			);
		}

		$keys = self::get_api_keys();
		$ids  = array();
		foreach ( $keys as $existing ) {
			$ids[ $existing['id'] ] = true;
		}

		do {
			$id = 'ak_' . bin2hex( random_bytes( 6 ) );
		} while ( isset( $ids[ $id ] ) );

		$plaintext = 'rlm_' . bin2hex( random_bytes( 24 ) );
		$record    = array(
			'id'         => $id,
			'name'       => $name,
			'hash'       => self::hash_api_key( $plaintext ),
			'prefix'     => self::mask_api_key_prefix( $plaintext ),
			'created_at' => RLM_Helpers::now(),
			'created_by' => get_current_user_id(),
			'is_legacy'  => false,
		);

		$keys[] = $record;
		self::save_api_keys( $keys );

		return array(
			'key'    => $plaintext,
			'record' => $record,
		);
	}

	/**
	 * Rename an existing REST API key by ID.
	 *
	 * @param string $id   Key ID.
	 * @param string $name New label.
	 * @return array|WP_Error Updated key record or WP_Error.
	 */
	public static function rename_api_key( $id, $name ) {
		$id   = sanitize_key( (string) $id );
		$name = self::sanitize_api_key_name( $name );
		if ( '' === $id ) {
			return new WP_Error( 'rlm_api_key_invalid', __( 'Invalid API key ID.', 'royal-lead-manager' ) );
		}
		if ( '' === $name ) {
			return new WP_Error( 'rlm_api_key_name_required', __( 'Please enter a name or label for this API key.', 'royal-lead-manager' ) );
		}

		$keys  = self::get_api_keys();
		$found = null;

		foreach ( $keys as $idx => $entry ) {
			if ( $entry['id'] === $id ) {
				$keys[ $idx ]['name'] = $name;
				$found                = $keys[ $idx ];
				break;
			}
		}

		if ( null === $found ) {
			return new WP_Error( 'rlm_api_key_not_found', __( 'API key not found.', 'royal-lead-manager' ) );
		}

		self::save_api_keys( $keys );
		return $found;
	}

	/**
	 * Generate a new REST API key, append it to the key list, and return plaintext ONCE.
	 * Kept for backward compatibility; never overwrites existing keys.
	 *
	 * @param string $name Optional key label.
	 * @return string Plaintext API key.
	 */
	public static function generate_api_key( $name = '' ) {
		$label = self::sanitize_api_key_name( $name );
		if ( '' === $label ) {
			$label = sprintf(
				/* translators: %s: current date */
				__( 'API Key (%s)', 'royal-lead-manager' ),
				RLM_Helpers::today()
			);
		}
		$res = self::create_api_key( $label );
		return is_wp_error( $res ) ? '' : $res['key'];
	}

	/**
	 * Revoke a single REST API key by ID without affecting other active keys.
	 *
	 * @param string $id Key ID to revoke.
	 * @return array|false Revoked key record, or false if not found.
	 */
	public static function revoke_api_key( $id = '' ) {
		$id = sanitize_key( (string) $id );
		if ( '' === $id ) {
			return false;
		}

		$keys    = self::get_api_keys();
		$kept    = array();
		$revoked = false;

		foreach ( $keys as $entry ) {
			if ( $entry['id'] === $id ) {
				$revoked = $entry;
				continue;
			}
			$kept[] = $entry;
		}

		if ( false === $revoked ) {
			return false;
		}

		self::save_api_keys( $kept );
		delete_transient( 'rlm_ak_lu_' . $id );
		return $revoked;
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
	 * Verify an incoming API key against all stored keys using constant-time comparison.
	 *
	 * @param string $api_key Plaintext API key from X-RLM-Key header.
	 * @return bool
	 */
	public static function verify_api_key( $api_key ) {
		$api_key = trim( (string) $api_key );
		if ( '' === $api_key ) {
			return false;
		}
		$keys = self::get_api_keys();
		if ( empty( $keys ) ) {
			return false;
		}

		$incoming_hash = self::hash_api_key( $api_key );
		$matched       = null;

		// Check every stored key so response time does not leak key position.
		foreach ( $keys as $entry ) {
			if ( ! empty( $entry['hash'] ) && hash_equals( (string) $entry['hash'], $incoming_hash ) ) {
				$matched = $entry;
			}
		}

		if ( null === $matched ) {
			return false;
		}

		self::touch_api_key_last_used( $matched['id'] );
		return true;
	}
}
