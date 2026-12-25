<?php
/**
 * Integrations: Rafin Addons Forms, Contact Form 7, WPForms, Elementor Pro Forms,
 * WooCommerce customer/order sync, and signed outbound webhooks.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Integrations {

	/**
	 * Wire all enabled integration hooks.
	 */
	public static function init() {
		$settings = RLM_Settings::get_all();

		// Rafin Addons Pro — Forms (capture saved rafin_form_entry submissions AND webhook payload filter).
		if ( ! empty( $settings['int_rafin_forms'] ) ) {
			add_action( 'added_post_meta', array( __CLASS__, 'handle_rafin_form_meta' ), 20, 4 );
			add_action( 'updated_post_meta', array( __CLASS__, 'handle_rafin_form_meta' ), 20, 4 );
			add_filter( 'rafin_form_webhook_payload', array( __CLASS__, 'handle_rafin_webhook_filter' ), 20, 3 );
		}

		// Contact Form 7.
		if ( ! empty( $settings['int_cf7'] ) ) {
			add_action( 'wpcf7_mail_sent', array( __CLASS__, 'handle_cf7' ), 20, 1 );
		}

		// WPForms.
		if ( ! empty( $settings['int_wpforms'] ) ) {
			add_action( 'wpforms_process_complete', array( __CLASS__, 'handle_wpforms' ), 20, 4 );
		}

		// Elementor Pro Forms.
		if ( ! empty( $settings['int_elementor'] ) ) {
			add_action( 'elementor_pro/forms/new_record', array( __CLASS__, 'handle_elementor' ), 20, 2 );
		}

		// WooCommerce orders.
		if ( ! empty( $settings['int_woocommerce'] ) ) {
			add_action( 'woocommerce_thankyou', array( __CLASS__, 'handle_wc_order' ), 20, 1 );
			add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'handle_wc_order' ), 20, 1 );
		}

		// Outbound webhooks on lead lifecycle events.
		add_action( 'rlm_lead_created', array( __CLASS__, 'dispatch_webhook_created' ), 20, 2 );
		add_action( 'rlm_lead_status_changed', array( __CLASS__, 'dispatch_webhook_status' ), 20, 3 );
	}

	/**
	 * Capture Rafin Addons Pro Form submission when saved to database (rafin_form_entry CPT).
	 *
	 * @param int    $meta_id    Meta ID.
	 * @param int    $post_id    Submission post ID.
	 * @param string $meta_key   Meta key.
	 * @param mixed  $meta_value Meta value.
	 */
	public static function handle_rafin_form_meta( $meta_id, $post_id, $meta_key, $meta_value ) {
		if ( '_rafin_form_fields' !== $meta_key && '_rafin_form_fields_detailed' !== $meta_key ) {
			return;
		}
		if ( 'rafin_form_entry' !== get_post_type( $post_id ) ) {
			return;
		}
		// Prevent duplicate processing for the same entry post.
		if ( get_post_meta( $post_id, '_rlm_lead_synced', true ) ) {
			return;
		}

		$fields = array();
		if ( '_rafin_form_fields_detailed' === $meta_key && is_array( $meta_value ) ) {
			foreach ( $meta_value as $item ) {
				if ( is_array( $item ) && isset( $item['value'] ) ) {
					$key = ! empty( $item['label'] ) ? $item['label'] : ( isset( $item['id'] ) ? $item['id'] : '' );
					if ( '' !== $key ) {
						$fields[ $key ] = $item['value'];
					}
				}
			}
		} elseif ( is_array( $meta_value ) ) {
			$fields = $meta_value;
		}

		if ( empty( $fields ) ) {
			return;
		}

		$form_name = get_post_meta( $post_id, '_rafin_form_name', true );
		$source    = 'Rafin Forms' . ( $form_name ? ': ' . $form_name : '' );

		$lead_id = self::ingest_mapped_lead( $fields, $source, __( 'Captured via Rafin Addons Form submission.', 'royal-lead-manager' ) );
		if ( $lead_id ) {
			update_post_meta( $post_id, '_rlm_lead_synced', (int) $lead_id );
		}
	}

	/**
	 * Capture Rafin Addons Pro Form submission when its Webhook action runs.
	 * Passes payload through untouched.
	 *
	 * @param array $payload  Webhook payload.
	 * @param mixed $record   Form_Record instance.
	 * @param array $settings Widget settings.
	 * @return array
	 */
	public static function handle_rafin_webhook_filter( $payload, $record, $settings ) {
		if ( ! is_array( $payload ) || empty( $payload['fields'] ) || ! is_array( $payload['fields'] ) ) {
			return $payload;
		}
		$form_name = ! empty( $payload['form_name'] ) ? $payload['form_name'] : '';
		$source    = 'Rafin Forms' . ( $form_name ? ': ' . $form_name : '' );
		self::ingest_mapped_lead( $payload['fields'], $source, __( 'Captured via Rafin Addons Form (Webhook).', 'royal-lead-manager' ) );
		return $payload;
	}

	/**
	 * Capture Contact Form 7 submission.
	 *
	 * @param object $contact_form WPCF7_ContactForm instance.
	 */
	public static function handle_cf7( $contact_form ) {
		if ( ! class_exists( 'WPCF7_Submission' ) ) {
			return;
		}
		$submission = WPCF7_Submission::get_instance();
		if ( ! $submission ) {
			return;
		}
		$posted = $submission->get_posted_data();
		if ( ! is_array( $posted ) || empty( $posted ) ) {
			return;
		}
		$title  = method_exists( $contact_form, 'title' ) ? $contact_form->title() : '';
		$source = 'Contact Form 7' . ( $title ? ': ' . $title : '' );
		self::ingest_mapped_lead( $posted, $source, __( 'Captured via Contact Form 7.', 'royal-lead-manager' ) );
	}

	/**
	 * Capture WPForms submission.
	 *
	 * @param array $fields    Submitted fields.
	 * @param array $entry     Entry data.
	 * @param array $form_data Form config.
	 * @param int   $entry_id  Entry ID.
	 */
	public static function handle_wpforms( $fields, $entry, $form_data, $entry_id = 0 ) {
		if ( ! is_array( $fields ) || empty( $fields ) ) {
			return;
		}
		$mapped = array();
		foreach ( $fields as $field ) {
			if ( ! is_array( $field ) || ! isset( $field['value'] ) ) {
				continue;
			}
			$key            = ! empty( $field['name'] ) ? $field['name'] : ( isset( $field['type'] ) ? $field['type'] : '' );
			$mapped[ $key ] = $field['value'];
		}
		$title  = isset( $form_data['settings']['form_title'] ) ? $form_data['settings']['form_title'] : '';
		$source = 'WPForms' . ( $title ? ': ' . $title : '' );
		self::ingest_mapped_lead( $mapped, $source, __( 'Captured via WPForms.', 'royal-lead-manager' ) );
	}

	/**
	 * Capture Elementor Pro Form submission.
	 *
	 * @param object $record  Form record.
	 * @param object $handler Ajax handler.
	 */
	public static function handle_elementor( $record, $handler ) {
		if ( ! is_object( $record ) || ! method_exists( $record, 'get' ) ) {
			return;
		}
		$raw_fields = $record->get( 'fields' );
		if ( ! is_array( $raw_fields ) || empty( $raw_fields ) ) {
			return;
		}
		$mapped = array();
		foreach ( $raw_fields as $id => $field ) {
			$label            = ! empty( $field['title'] ) ? $field['title'] : $id;
			$mapped[ $label ] = isset( $field['value'] ) ? $field['value'] : '';
		}
		$form_name = method_exists( $record, 'get_form_settings' ) ? (string) $record->get_form_settings( 'form_name' ) : '';
		$source    = 'Elementor Form' . ( $form_name ? ': ' . $form_name : '' );
		self::ingest_mapped_lead( $mapped, $source, __( 'Captured via Elementor Form.', 'royal-lead-manager' ) );
	}

	/**
	 * Capture WooCommerce order customer as a lead.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function handle_wc_order( $order_id ) {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return;
		}
		$order = wc_get_order( absint( $order_id ) );
		if ( ! $order ) {
			return;
		}
		if ( $order->get_meta( '_rlm_lead_synced' ) ) {
			return;
		}

		$name    = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$company = $order->get_billing_company();
		if ( '' !== $company ) {
			$name = '' !== $name ? $company . ' (' . $name . ')' : $company;
		}
		$phone = $order->get_billing_phone();
		$email = $order->get_billing_email();
		$area  = trim( $order->get_billing_city() . ( $order->get_billing_state() ? ', ' . $order->get_billing_state() : '' ) );

		$items    = array();
		foreach ( $order->get_items() as $item ) {
			$items[] = $item->get_name();
		}
		$product = implode( ', ', array_slice( $items, 0, 2 ) );

		$lead_id = self::ingest_mapped_lead(
			array(
				'name'    => $name,
				'phone'   => $phone,
				'email'   => $email,
				'area'    => $area,
				'address' => trim( $order->get_billing_address_1() . ' ' . $order->get_billing_address_2() ),
				'product' => $product,
			),
			'WooCommerce',
			sprintf(
				/* translators: 1: order ID, 2: order total */
				__( 'WooCommerce Order #%1$d (Total: %2$s)', 'royal-lead-manager' ),
				$order->get_id(),
				$order->get_total()
			),
			'order'
		);

		if ( $lead_id ) {
			$order->update_meta_data( '_rlm_lead_synced', (int) $lead_id );
			$order->save();
		}
	}

	/**
	 * Heuristically map arbitrary form field labels/keys to RLM lead columns and upsert.
	 *
	 * @param array  $fields        Submitted key => value pairs.
	 * @param string $source        Lead source label.
	 * @param string $activity_note Activity log body.
	 * @param string $activity_type Activity type (default 'form_submit').
	 * @return int|false Lead ID or false if phone is missing/invalid.
	 */
	public static function ingest_mapped_lead( $fields, $source, $activity_note = '', $activity_type = 'form_submit' ) {
		$name    = '';
		$phone   = '';
		$email   = '';
		$area    = '';
		$address = '';
		$product = '';
		$notes   = array();

		foreach ( (array) $fields as $raw_key => $raw_val ) {
			if ( is_array( $raw_val ) ) {
				$raw_val = implode( ', ', array_map( 'strval', $raw_val ) );
			}
			$val = trim( sanitize_textarea_field( (string) $raw_val ) );
			if ( '' === $val ) {
				continue;
			}
			$k = strtolower( trim( (string) $raw_key ) );

			if ( '' === $phone && ( false !== strpos( $k, 'phone' ) || false !== strpos( $k, 'mobile' ) || false !== strpos( $k, 'tel' ) || false !== strpos( $k, 'whatsapp' ) || false !== strpos( $k, 'number' ) || false !== strpos( $k, 'ফোন' ) || false !== strpos( $k, 'মোবাইল' ) ) ) {
				$phone = $val;
			} elseif ( '' === $email && ( false !== strpos( $k, 'email' ) || false !== strpos( $k, 'e-mail' ) || false !== strpos( $k, 'ইমেইল' ) ) ) {
				$email = $val;
			} elseif ( '' === $name && ( false !== strpos( $k, 'name' ) || false !== strpos( $k, 'institution' ) || false !== strpos( $k, 'company' ) || false !== strpos( $k, 'নাম' ) || false !== strpos( $k, 'প্রতিষ্ঠান' ) ) ) {
				$name = $val;
			} elseif ( '' === $area && ( false !== strpos( $k, 'area' ) || false !== strpos( $k, 'city' ) || false !== strpos( $k, 'district' ) || false !== strpos( $k, 'thana' ) || false !== strpos( $k, 'location' ) || false !== strpos( $k, 'এলাকা' ) ) ) {
				$area = $val;
			} elseif ( '' === $address && ( false !== strpos( $k, 'address' ) || false !== strpos( $k, 'ঠিকানা' ) ) ) {
				$address = $val;
			} elseif ( '' === $product && ( false !== strpos( $k, 'product' ) || false !== strpos( $k, 'service' ) || false !== strpos( $k, 'package' ) || false !== strpos( $k, 'subject' ) || false !== strpos( $k, 'পণ্য' ) ) ) {
				$product = $val;
			} else {
				$notes[] = sanitize_text_field( (string) $raw_key ) . ': ' . $val;
			}
		}

		// Fallback: scan any value for a BD mobile number if no labeled phone field matched.
		if ( '' === $phone ) {
			foreach ( (array) $fields as $raw_val ) {
				if ( is_scalar( $raw_val ) ) {
					$candidate = RLM_Helpers::normalize_phone( (string) $raw_val );
					if ( RLM_Helpers::is_valid_bd_phone( $candidate ) ) {
						$phone = $candidate;
						break;
					}
				}
			}
		}

		$normalized = RLM_Helpers::normalize_phone( $phone );
		if ( ! RLM_Helpers::is_valid_bd_phone( $normalized ) ) {
			return false;
		}

		if ( '' === $name ) {
			$name = '' !== $email ? $email : $normalized;
		}

		$default_tag = sanitize_text_field( (string) RLM_Settings::get( 'int_default_tag', '' ) );
		$tags        = '' !== $default_tag ? RLM_Helpers::normalize_tags( $default_tag ) : array();
		$note_text   = implode( "\n", $notes );

		$existing = RLM_Leads::find_by_phone( $normalized );
		if ( $existing ) {
			$lead_id = (int) $existing['id'];
			$updates = array();
			if ( empty( $existing['email'] ) && '' !== $email && is_email( $email ) ) {
				$updates['email'] = sanitize_email( $email );
			}
			if ( empty( $existing['area'] ) && '' !== $area ) {
				$updates['area'] = sanitize_text_field( $area );
			}
			if ( empty( $existing['product'] ) && '' !== $product ) {
				$updates['product'] = sanitize_text_field( $product );
			}
			if ( ! empty( $updates ) ) {
				RLM_Leads::update( $lead_id, $updates );
			}
			if ( ! empty( $tags ) ) {
				RLM_Leads::add_tags( $lead_id, $tags );
			}
		} else {
			$created = RLM_Leads::create(
				array(
					'name'    => sanitize_text_field( $name ),
					'phone'   => $normalized,
					'email'   => $email,
					'area'    => sanitize_text_field( $area ),
					'address' => $address,
					'product' => sanitize_text_field( $product ),
					'source'  => sanitize_text_field( $source ),
					'status'  => 'new',
					'notes'   => $note_text,
					'tags'    => $tags,
				)
			);
			if ( is_wp_error( $created ) ) {
				return false;
			}
			$lead_id = (int) $created;
		}

		$body = trim( $activity_note . ( '' !== $note_text ? "\n" . $note_text : '' ) );
		RLM_Leads::add_activity( $lead_id, $activity_type, $body, 0 );
		return $lead_id;
	}

	/**
	 * Fire outbound webhook on lead created.
	 *
	 * @param int   $lead_id Lead ID.
	 * @param array $data    Lead data.
	 */
	public static function dispatch_webhook_created( $lead_id, $data ) {
		self::send_outbound_webhook( 'lead_created', $lead_id, array( 'lead' => RLM_Leads::get( $lead_id ) ) );
	}

	/**
	 * Fire outbound webhook on status changed.
	 *
	 * @param int    $lead_id    Lead ID.
	 * @param string $old_status Previous status.
	 * @param string $new_status New status.
	 */
	public static function dispatch_webhook_status( $lead_id, $old_status, $new_status ) {
		self::send_outbound_webhook(
			'status_changed',
			$lead_id,
			array(
				'old_status' => $old_status,
				'new_status' => $new_status,
				'lead'       => RLM_Leads::get( $lead_id ),
			)
		);
	}

	/**
	 * POST a signed JSON payload to the configured outbound webhook URL (non-blocking).
	 *
	 * @param string $event   Event key.
	 * @param int    $lead_id Lead ID.
	 * @param array  $extra   Extra payload data.
	 */
	public static function send_outbound_webhook( $event, $lead_id, $extra = array() ) {
		$url = trim( (string) RLM_Settings::get( 'webhook_url', '' ) );
		if ( '' === $url ) {
			return;
		}
		$events = (array) RLM_Settings::get( 'webhook_events', array( 'lead_created', 'status_changed' ) );
		if ( ! in_array( $event, $events, true ) ) {
			return;
		}

		$payload = array_merge(
			array(
				'event'     => $event,
				'lead_id'   => absint( $lead_id ),
				'site_url'  => home_url( '/' ),
				'timestamp' => current_time( 'c' ),
			),
			$extra
		);
		$json    = wp_json_encode( $payload );
		$headers = array(
			'Content-Type' => 'application/json',
			'X-RLM-Event'  => $event,
		);
		$secret  = trim( (string) RLM_Settings::get( 'webhook_secret', '' ) );
		if ( '' !== $secret ) {
			$headers['X-RLM-Signature'] = 'sha256=' . hash_hmac( 'sha256', (string) $json, $secret );
		}

		wp_safe_remote_post(
			$url,
			array(
				'headers'     => $headers,
				'body'        => $json,
				'timeout'     => 5,
				'blocking'    => false,
				'data_format' => 'body',
			)
		);
	}

	/**
	 * Send a synchronous test webhook POST to verify the configured URL and secret.
	 *
	 * @return array{ok:bool,code:int,error:string}
	 */
	public static function send_test_webhook() {
		$url = trim( (string) RLM_Settings::get( 'webhook_url', '' ) );
		if ( '' === $url ) {
			return array(
				'ok'    => false,
				'code'  => 0,
				'error' => __( 'Please save a Webhook URL first.', 'royal-lead-manager' ),
			);
		}

		$payload = array(
			'event'     => 'rlm_test',
			'lead_id'   => 0,
			'site_url'  => home_url( '/' ),
			'timestamp' => current_time( 'c' ),
			'message'   => 'Test webhook from Royal Lead Manager.',
		);
		$json    = wp_json_encode( $payload );
		$headers = array(
			'Content-Type' => 'application/json',
			'X-RLM-Event'  => 'rlm_test',
		);
		$secret  = trim( (string) RLM_Settings::get( 'webhook_secret', '' ) );
		if ( '' !== $secret ) {
			$headers['X-RLM-Signature'] = 'sha256=' . hash_hmac( 'sha256', (string) $json, $secret );
		}

		$response = wp_safe_remote_post(
			$url,
			array(
				'headers'     => $headers,
				'body'        => $json,
				'timeout'     => 10,
				'blocking'    => true,
				'data_format' => 'body',
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'ok'    => false,
				'code'  => 0,
				'error' => $response->get_error_message(),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		return array(
			'ok'    => $code >= 200 && $code < 300,
			'code'  => $code,
			'error' => '',
		);
	}

	/**
	 * Manual WooCommerce customer/order sync (processes up to $limit unsynced orders).
	 *
	 * @param int $limit Max orders per run.
	 * @return int Number of orders synced.
	 */
	public static function sync_wc_orders( $limit = 100 ) {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return 0;
		}
		$orders = wc_get_orders(
			array(
				'limit'   => max( 1, min( 500, absint( $limit ) ) ),
				'orderby' => 'date',
				'order'   => 'DESC',
				'status'  => array( 'wc-processing', 'wc-completed', 'wc-on-hold' ),
			)
		);
		$synced = 0;
		foreach ( (array) $orders as $order ) {
			if ( ! $order->get_meta( '_rlm_lead_synced' ) ) {
				self::handle_wc_order( $order->get_id() );
				if ( $order->get_meta( '_rlm_lead_synced' ) ) {
					$synced++;
				}
			}
		}
		return $synced;
	}
}
