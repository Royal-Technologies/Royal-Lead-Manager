<?php
/**
 * REST API (rlm/v1) with hashed API key auth and per-key rate limiting.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_API {

	const NAMESPACE = 'rlm/v1';

	/**
	 * Register REST routes.
	 */
	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE,
			'/leads',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_leads' ),
					'permission_callback' => array( __CLASS__, 'authenticate' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'create_lead' ),
					'permission_callback' => array( __CLASS__, 'authenticate' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/leads/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_lead' ),
					'permission_callback' => array( __CLASS__, 'authenticate' ),
				),
				array(
					'methods'             => 'PATCH',
					'callback'            => array( __CLASS__, 'update_lead' ),
					'permission_callback' => array( __CLASS__, 'authenticate' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/leads/(?P<id>\d+)/activity',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'add_activity' ),
					'permission_callback' => array( __CLASS__, 'authenticate' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/batch',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'get_batch' ),
					'permission_callback' => array( __CLASS__, 'authenticate' ),
				),
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_batch_legacy' ),
					'permission_callback' => array( __CLASS__, 'authenticate' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/stats',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_stats' ),
					'permission_callback' => array( __CLASS__, 'authenticate' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/webhook/form',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'ingest_form_webhook' ),
					'permission_callback' => array( __CLASS__, 'authenticate' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/sms/status',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_sms_status' ),
					'permission_callback' => array( __CLASS__, 'authenticate' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/sms/send',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'send_sms' ),
					'permission_callback' => array( __CLASS__, 'authenticate_sms_send' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/sms/log',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_sms_log' ),
					'permission_callback' => array( __CLASS__, 'authenticate' ),
				),
			)
		);
	}

	/**
	 * Authenticate incoming REST requests using X-RLM-Key header + rate limit.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return true|WP_Error
	 */
	public static function authenticate( WP_REST_Request $request ) {
		// Enforce HTTPS on non-local environments (filterable for reverse proxies).
		$host         = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$is_local     = in_array( $host, array( 'localhost', '127.0.0.1' ), true ) || '.test' === substr( $host, -5 );
		$require_ssl  = (bool) apply_filters( 'rlm_api_require_https', ! $is_local );
		if ( $require_ssl && ! is_ssl() ) {
			return new WP_Error(
				'rlm_https_required',
				__( 'HTTPS is required for REST API requests.', 'royal-lead-manager' ),
				array( 'status' => 403 )
			);
		}

		// Throttle repeated failed API key attempts per client IP.
		$fail_check = self::check_failed_auth_limit();
		if ( is_wp_error( $fail_check ) ) {
			return $fail_check;
		}

		$api_key = $request->get_header( 'X-RLM-Key' );
		if ( empty( $api_key ) ) {
			$api_key = $request->get_header( 'x-rlm-key' );
		}

		if ( empty( $api_key ) || ! RLM_Settings::verify_api_key( $api_key ) ) {
			self::record_failed_auth();
			return new WP_Error(
				'rlm_unauthorized',
				__( 'Invalid or missing X-RLM-Key header.', 'royal-lead-manager' ),
				array( 'status' => 401 )
			);
		}

		$rate_check = self::check_rate_limit( $api_key );
		if ( is_wp_error( $rate_check ) ) {
			return $rate_check;
		}

		return true;
	}

	/**
	 * Authenticate POST /rlm/v1/sms/send with stricter per-minute rate limiting (max 5 req/min).
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return true|WP_Error
	 */
	public static function authenticate_sms_send( WP_REST_Request $request ) {
		$auth = self::authenticate( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$api_key = $request->get_header( 'X-RLM-Key' );
		if ( empty( $api_key ) ) {
			$api_key = $request->get_header( 'x-rlm-key' );
		}

		return self::check_sms_send_rate_limit( (string) $api_key );
	}

	/**
	 * Enforce strict per-key rate limit for SMS send endpoint (default: 5 requests per 60 seconds).
	 *
	 * @param string $api_key Plaintext API key.
	 * @return true|WP_Error
	 */
	private static function check_sms_send_rate_limit( $api_key ) {
		$limit  = max( 1, (int) apply_filters( 'rlm_api_sms_rate_limit', 5 ) );
		$bucket = 'rlm_rl_sms_' . substr( hash( 'sha256', $api_key ), 0, 20 );
		$data   = get_transient( $bucket );

		if ( ! is_array( $data ) || empty( $data['reset'] ) || $data['reset'] <= time() ) {
			$data = array(
				'count' => 1,
				'reset' => time() + 60,
			);
			set_transient( $bucket, $data, 60 );
			return true;
		}

		if ( $data['count'] >= $limit ) {
			$retry_after = max( 1, $data['reset'] - time() );
			return new WP_Error(
				'rlm_rate_limited',
				sprintf(
					/* translators: %d: seconds to retry */
					__( 'SMS send rate limit exceeded (max 5 requests per minute). Retry after %d seconds.', 'royal-lead-manager' ),
					$retry_after
				),
				array(
					'status'      => 429,
					'retry_after' => $retry_after,
				)
			);
		}

		$data['count']++;
		set_transient( $bucket, $data, max( 1, $data['reset'] - time() ) );
		return true;
	}

	/**
	 * Build a transient key for failed auth throttling based on client IP.
	 *
	 * @return string
	 */
	private static function failed_auth_bucket() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		return 'rlm_af_' . substr( hash( 'sha256', $ip ), 0, 20 );
	}

	/**
	 * Reject requests from IPs with too many recent invalid API key attempts.
	 *
	 * @return true|WP_Error
	 */
	private static function check_failed_auth_limit() {
		$max_fails = 10;
		$bucket    = self::failed_auth_bucket();
		$data      = get_transient( $bucket );
		if ( is_array( $data ) && ! empty( $data['reset'] ) && $data['reset'] > time() && (int) $data['count'] >= $max_fails ) {
			$retry_after = max( 1, $data['reset'] - time() );
			return new WP_Error(
				'rlm_auth_throttled',
				sprintf(
					/* translators: %d: seconds to retry */
					__( 'Too many failed authentication attempts. Retry after %d seconds.', 'royal-lead-manager' ),
					$retry_after
				),
				array(
					'status'      => 429,
					'retry_after' => $retry_after,
				)
			);
		}
		return true;
	}

	/**
	 * Increment failed authentication counter for current client IP.
	 */
	private static function record_failed_auth() {
		$bucket = self::failed_auth_bucket();
		$data   = get_transient( $bucket );
		if ( ! is_array( $data ) || empty( $data['reset'] ) || $data['reset'] <= time() ) {
			$data = array(
				'count' => 1,
				'reset' => time() + 60,
			);
			set_transient( $bucket, $data, 60 );
			return;
		}
		$data['count']++;
		set_transient( $bucket, $data, max( 1, $data['reset'] - time() ) );
	}

	/**
	 * Enforce per-key fixed-window rate limiting (requests per 60 seconds).
	 *
	 * @param string $api_key Plaintext API key.
	 * @return true|WP_Error
	 */
	private static function check_rate_limit( $api_key ) {
		$limit  = max( 5, (int) RLM_Settings::get( 'api_rate_limit', 60 ) );
		$bucket = 'rlm_rl_' . substr( hash( 'sha256', $api_key ), 0, 20 );
		$data   = get_transient( $bucket );

		if ( ! is_array( $data ) || empty( $data['reset'] ) || $data['reset'] <= time() ) {
			$data = array(
				'count' => 1,
				'reset' => time() + 60,
			);
			set_transient( $bucket, $data, 60 );
			return true;
		}

		if ( $data['count'] >= $limit ) {
			$retry_after = max( 1, $data['reset'] - time() );
			return new WP_Error(
				'rlm_rate_limited',
				sprintf(
					/* translators: %d: seconds to retry */
					__( 'Rate limit exceeded. Retry after %d seconds.', 'royal-lead-manager' ),
					$retry_after
				),
				array(
					'status'      => 429,
					'retry_after' => $retry_after,
				)
			);
		}

		$data['count']++;
		set_transient( $bucket, $data, max( 1, $data['reset'] - time() ) );
		return true;
	}

	/**
	 * GET /rlm/v1/leads
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function get_leads( WP_REST_Request $request ) {
		$args = array(
			'search'           => (string) $request->get_param( 'search' ),
			'type'             => (string) $request->get_param( 'type' ),
			'product'          => (string) $request->get_param( 'product' ),
			'status'           => (string) $request->get_param( 'status' ),
			'whatsapp_status'  => (string) $request->get_param( 'whatsapp_status' ),
			'area'             => (string) $request->get_param( 'area' ),
			'country'          => (string) $request->get_param( 'country' ),
			'segment'          => (string) $request->get_param( 'segment' ),
			'priority_tier'    => (string) $request->get_param( 'priority_tier' ),
			'outreach_channel' => (string) $request->get_param( 'outreach_channel' ),
			'has_phone'        => null !== $request->get_param( 'has_phone' ) ? (string) $request->get_param( 'has_phone' ) : '',
			'followup_filter'  => (string) $request->get_param( 'followup_filter' ),
			'opt_out'          => null !== $request->get_param( 'opt_out' ) ? $request->get_param( 'opt_out' ) : '',
			'orderby'          => $request->get_param( 'orderby' ) ? (string) $request->get_param( 'orderby' ) : 'created_at',
			'order'            => $request->get_param( 'order' ) ? (string) $request->get_param( 'order' ) : 'DESC',
			'page'             => $request->get_param( 'page' ) ? absint( $request->get_param( 'page' ) ) : 1,
			'per_page'         => $request->get_param( 'per_page' ) ? absint( $request->get_param( 'per_page' ) ) : 25,
		);

		$result = RLM_Leads::query( $args );

		$response = new WP_REST_Response(
			array(
				'data' => $result['items'],
				'meta' => array(
					'total'       => $result['total'],
					'page'        => $result['page'],
					'per_page'    => $result['per_page'],
					'total_pages' => $result['total_pages'],
				),
			),
			200
		);
		$response->header( 'X-WP-Total', (string) $result['total'] );
		$response->header( 'X-WP-TotalPages', (string) $result['total_pages'] );
		return $response;
	}

	/**
	 * POST /rlm/v1/leads
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function create_lead( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) || empty( $params ) ) {
			$params = $request->get_body_params();
		}
		if ( ! is_array( $params ) ) {
			$params = array();
		}

		$id = RLM_Leads::create( $params );
		if ( is_wp_error( $id ) ) {
			$status = in_array( $id->get_error_code(), array( 'duplicate_phone', 'duplicate_website' ), true ) ? 409 : 422;
			return new WP_Error(
				$id->get_error_code(),
				$id->get_error_message(),
				array(
					'status' => $status,
					'data'   => $id->get_error_data(),
				)
			);
		}

		return new WP_REST_Response(
			array(
				'data' => RLM_Leads::get( $id ),
			),
			201
		);
	}

	/**
	 * GET /rlm/v1/leads/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_lead( WP_REST_Request $request ) {
		$id   = absint( $request->get_param( 'id' ) );
		$lead = RLM_Leads::get( $id );
		if ( ! $lead ) {
			return new WP_Error( 'not_found', __( 'Lead not found.', 'royal-lead-manager' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response(
			array(
				'data'       => $lead,
				'activities' => RLM_Leads::get_activities( $id, 50 ),
			),
			200
		);
	}

	/**
	 * PATCH /rlm/v1/leads/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function update_lead( WP_REST_Request $request ) {
		$id     = absint( $request->get_param( 'id' ) );
		$params = $request->get_json_params();
		if ( ! is_array( $params ) || empty( $params ) ) {
			$params = $request->get_body_params();
		}
		if ( ! is_array( $params ) ) {
			$params = array();
		}

		$res = RLM_Leads::update( $id, $params );
		if ( is_wp_error( $res ) ) {
			$code   = $res->get_error_code();
			$status = 'not_found' === $code ? 404 : ( in_array( $code, array( 'duplicate_phone', 'duplicate_website' ), true ) ? 409 : 422 );
			return new WP_Error(
				$code,
				$res->get_error_message(),
				array(
					'status' => $status,
					'data'   => $res->get_error_data(),
				)
			);
		}

		return new WP_REST_Response(
			array(
				'data' => RLM_Leads::get( $id ),
			),
			200
		);
	}

	/**
	 * POST /rlm/v1/leads/{id}/activity
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function add_activity( WP_REST_Request $request ) {
		$id   = absint( $request->get_param( 'id' ) );
		$lead = RLM_Leads::get( $id );
		if ( ! $lead ) {
			return new WP_Error( 'not_found', __( 'Lead not found.', 'royal-lead-manager' ), array( 'status' => 404 ) );
		}

		$params = $request->get_json_params();
		if ( ! is_array( $params ) || empty( $params ) ) {
			$params = $request->get_body_params();
		}

		$type = isset( $params['type'] ) ? sanitize_key( $params['type'] ) : 'note';
		$body = isset( $params['body'] ) ? trim( (string) $params['body'] ) : '';

		if ( '' === $body ) {
			return new WP_Error( 'validation_error', __( 'Activity body is required.', 'royal-lead-manager' ), array( 'status' => 422 ) );
		}

		$allowed_types = array_keys( RLM_Helpers::get_activity_type_labels() );
		if ( ! in_array( $type, $allowed_types, true ) ) {
			return new WP_Error( 'validation_error', __( 'Invalid activity type.', 'royal-lead-manager' ), array( 'status' => 422 ) );
		}

		$act_id = RLM_Leads::add_activity( $id, $type, $body, 0 );
		if ( ! $act_id ) {
			return new WP_Error( 'db_error', __( 'Failed to record activity.', 'royal-lead-manager' ), array( 'status' => 500 ) );
		}

		return new WP_REST_Response(
			array(
				'data' => array(
					'id'      => $act_id,
					'lead_id' => $id,
					'type'    => $type,
					'body'    => sanitize_textarea_field( $body ),
				),
			),
			201
		);
	}

	/**
	 * POST /rlm/v1/batch?count=20
	 * Picks the next N new leads (marks them batch_given so they never repeat).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function get_batch( WP_REST_Request $request ) {
		$count   = $request->get_param( 'count' ) ? absint( $request->get_param( 'count' ) ) : (int) RLM_Settings::get( 'default_batch_size', 20 );
		$product = $request->get_param( 'product' ) ? sanitize_text_field( (string) $request->get_param( 'product' ) ) : '';

		$items    = RLM_Batch::generate_batch( $count, $product, false );
		$excluded = RLM_Batch::get_excluded_candidates( $product, 200 );

		return new WP_REST_Response(
			array(
				'data'    => $items,
				'skipped' => $excluded['items'],
				'meta'    => array(
					'count'   => count( $items ),
					'skipped' => (int) $excluded['total'],
				),
			),
			200
		);
	}

	/**
	 * Legacy GET /rlm/v1/batch wrapper with deprecation headers.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function get_batch_legacy( WP_REST_Request $request ) {
		$response = self::get_batch( $request );
		$response->header( 'Warning', '299 - "GET /rlm/v1/batch is deprecated; use POST /rlm/v1/batch instead."' );
		$response->header( 'X-RLM-Deprecated', 'Use POST /rlm/v1/batch' );
		return $response;
	}

	/**
	 * GET /rlm/v1/stats
	 *
	 * @return WP_REST_Response
	 */
	public static function get_stats() {
		return new WP_REST_Response(
			array(
				'data' => RLM_Leads::get_stats(),
			),
			200
		);
	}

	/**
	 * POST /rlm/v1/webhook/form
	 * Accepts generic form webhook payloads (including Rafin Addons Pro Webhook action).
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function ingest_form_webhook( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) || empty( $params ) ) {
			$params = $request->get_body_params();
		}
		if ( ! is_array( $params ) ) {
			return new WP_Error( 'invalid_payload', __( 'Invalid webhook payload.', 'royal-lead-manager' ), array( 'status' => 400 ) );
		}

		$fields = isset( $params['fields'] ) && is_array( $params['fields'] ) ? $params['fields'] : $params;
		$label  = ! empty( $params['form_name'] ) ? sanitize_text_field( (string) $params['form_name'] ) : 'Form Webhook';
		$lead_id = RLM_Integrations::ingest_mapped_lead( $fields, $label, sprintf( __( 'Captured via REST webhook (%s).', 'royal-lead-manager' ), $label ) );

		if ( ! $lead_id ) {
			return new WP_Error( 'no_valid_phone', __( 'Could not find a valid Bangladeshi mobile number in payload.', 'royal-lead-manager' ), array( 'status' => 422 ) );
		}

		return new WP_REST_Response(
			array(
				'ok'      => true,
				'lead_id' => $lead_id,
			),
			201
		);
	}

	/**
	 * Extract JSON or form body parameters safely from a REST request.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return array
	 */
	private static function get_request_params( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) || empty( $params ) ) {
			$params = $request->get_body_params();
		}
		return is_array( $params ) ? $params : array();
	}

	/**
	 * Parse a boolean parameter strictly from JSON or form input.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	private static function parse_bool( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_int( $value ) || is_float( $value ) ) {
			return 0 !== (int) $value;
		}
		return in_array( strtolower( trim( (string) $value ) ), array( '1', 'true', 'yes', 'on' ), true );
	}

	/**
	 * GET /rlm/v1/sms/status
	 * Returns SMS gateway status and live balance without exposing credentials.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_sms_status() {
		$enabled         = RLM_Campaigns::is_sms_enabled();
		$active_gateways = RLM_Settings::get_sms_gateways( true );
		$primary         = ! empty( $active_gateways ) ? $active_gateways[0] : null;

		$balance          = null;
		$balance_unit     = 'sms';
		$currency_balance = null;
		$balance_error    = null;

		if ( $primary ) {
			$bal_info         = RLM_Campaigns::inspect_gateway_balance( $primary );
			$balance          = $bal_info['balance'];
			$balance_unit     = $bal_info['balance_unit'];
			$currency_balance = $bal_info['currency_balance'];
			$balance_error    = ( empty( $bal_info['ok'] ) && ! empty( $bal_info['error'] ) ) ? RLM_Campaigns::sanitize_gateway_error( (string) $bal_info['error'] ) : null;
		}

		$payload = array(
			'enabled'          => (bool) $enabled,
			'gateway'          => $primary ? (string) $primary['name'] : '',
			'sender_id'        => $primary ? (string) $primary['sender_id'] : '',
			'balance'          => $balance,
			'balance_unit'     => $balance_unit,
			'currency_balance' => $currency_balance,
		);
		if ( null !== $balance_error ) {
			$payload['balance_error'] = $balance_error;
		}

		return new WP_REST_Response( $payload, 200 );
	}

	/**
	 * POST /rlm/v1/sms/send
	 * Send SMS via configured gateway to lead_ids and/or phones with dry-run, deduplication,
	 * opt-out enforcement, balance check, same-day repeat warning, and activity/log recording.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function send_sms( WP_REST_Request $request ) {
		if ( ! RLM_Campaigns::is_sms_enabled() ) {
			return new WP_Error(
				'rlm_sms_disabled',
				__( 'Bulk SMS is disabled in Settings. Enable Bulk SMS Campaigns in Settings -> Bulk SMS before sending via API.', 'royal-lead-manager' ),
				array( 'status' => 403 )
			);
		}

		$active_gateways = RLM_Settings::get_sms_gateways( true );
		if ( empty( $active_gateways ) ) {
			return new WP_Error(
				'rlm_sms_disabled',
				__( 'No active SMS gateway is configured. Add and activate an SMS gateway in Settings -> Bulk SMS.', 'royal-lead-manager' ),
				array( 'status' => 403 )
			);
		}
		$primary = $active_gateways[0];

		$params = self::get_request_params( $request );

		$message = isset( $params['message'] ) ? trim( sanitize_textarea_field( (string) $params['message'] ) ) : '';
		if ( '' === $message ) {
			return new WP_Error(
				'validation_error',
				__( 'SMS message text is required.', 'royal-lead-manager' ),
				array( 'status' => 422 )
			);
		}

		$has_lead_ids = array_key_exists( 'lead_ids', $params ) && null !== $params['lead_ids'];
		$has_phones   = array_key_exists( 'phones', $params ) && null !== $params['phones'];

		if ( $has_lead_ids && ! is_array( $params['lead_ids'] ) ) {
			return new WP_Error(
				'validation_error',
				__( 'lead_ids must be an array of lead IDs.', 'royal-lead-manager' ),
				array( 'status' => 422 )
			);
		}
		if ( $has_phones && ! is_array( $params['phones'] ) ) {
			return new WP_Error(
				'validation_error',
				__( 'phones must be an array of phone numbers.', 'royal-lead-manager' ),
				array( 'status' => 422 )
			);
		}

		$raw_lead_ids = $has_lead_ids ? array_values( $params['lead_ids'] ) : array();
		$raw_phones   = $has_phones ? array_values( $params['phones'] ) : array();

		if ( empty( $raw_lead_ids ) && empty( $raw_phones ) ) {
			return new WP_Error(
				'validation_error',
				__( 'Provide at least one recipient in lead_ids or phones.', 'royal-lead-manager' ),
				array( 'status' => 422 )
			);
		}

		if ( ( count( $raw_lead_ids ) + count( $raw_phones ) ) > 500 ) {
			return new WP_Error(
				'validation_error',
				__( 'Maximum 100 recipients are allowed per request.', 'royal-lead-manager' ),
				array(
					'status'         => 422,
					'max_recipients' => 100,
				)
			);
		}

		$category     = isset( $params['category'] ) ? substr( sanitize_text_field( (string) $params['category'] ), 0, 100 ) : '';
		$dry_run      = isset( $params['dry_run'] ) ? self::parse_bool( $params['dry_run'] ) : false;
		$allow_repeat = isset( $params['allow_repeat'] ) ? self::parse_bool( $params['allow_repeat'] ) : false;

		$eligible        = array();
		$skipped_results = array();
		$seen_phones     = array();
		$seen_lead_ids   = array();
		$recipient_count = 0;

		// 1. Resolve explicit lead_ids first (regardless of whatsapp_status).
		foreach ( $raw_lead_ids as $raw_id ) {
			$lead_id = is_scalar( $raw_id ) ? absint( $raw_id ) : 0;
			if ( $lead_id <= 0 ) {
				$recipient_count++;
				$skipped_results[] = array(
					'phone'   => null,
					'lead_id' => null,
					'status'  => 'skipped',
					'error'   => 'invalid_lead_id',
				);
				continue;
			}
			if ( isset( $seen_lead_ids[ $lead_id ] ) ) {
				continue;
			}
			$seen_lead_ids[ $lead_id ] = true;

			$lead = RLM_Leads::get( $lead_id );
			if ( ! $lead ) {
				$recipient_count++;
				$skipped_results[] = array(
					'phone'   => null,
					'lead_id' => $lead_id,
					'status'  => 'skipped',
					'error'   => 'lead_not_found',
				);
				continue;
			}

			$raw_phone  = isset( $lead['phone'] ) ? (string) $lead['phone'] : '';
			$normalized = RLM_Helpers::normalize_phone( $raw_phone );

			if ( '' === trim( $raw_phone ) || '' === $normalized ) {
				$recipient_count++;
				$skipped_results[] = array(
					'phone'   => null,
					'lead_id' => $lead_id,
					'status'  => 'skipped',
					'error'   => 'no_phone',
					'reason'  => __( 'Lead has no phone number.', 'royal-lead-manager' ),
				);
				continue;
			}

			if ( ! RLM_Helpers::is_valid_bd_phone( $normalized ) ) {
				$recipient_count++;
				$is_intl           = RLM_Helpers::is_valid_e164_phone( $normalized );
				$skipped_results[] = array(
					'phone'   => sanitize_text_field( $raw_phone ),
					'lead_id' => $lead_id,
					'status'  => 'skipped',
					'error'   => 'invalid_bd_phone',
					'reason'  => $is_intl
						? __( 'International phone numbers are not supported by Bangladeshi SMS gateways.', 'royal-lead-manager' )
						: __( 'Invalid Bangladeshi mobile number.', 'royal-lead-manager' ),
				);
				continue;
			}

			if ( isset( $seen_phones[ $normalized ] ) ) {
				continue;
			}
			$seen_phones[ $normalized ] = true;
			$recipient_count++;

			if ( ! empty( $lead['opt_out'] ) || 'opted_out' === $lead['status'] ) {
				$skipped_results[] = array(
					'phone'   => $normalized,
					'lead_id' => $lead_id,
					'status'  => 'skipped',
					'error'   => 'opted_out',
				);
				continue;
			}
			if ( 'excluded' === $lead['status'] ) {
				$skipped_results[] = array(
					'phone'   => $normalized,
					'lead_id' => $lead_id,
					'status'  => 'skipped',
					'error'   => 'excluded',
				);
				continue;
			}

			$eligible[] = array(
				'phone'   => $normalized,
				'lead_id' => $lead_id,
				'lead'    => $lead,
			);
		}

		// 2. Resolve raw phones (deduplicating against lead_ids and earlier phones; respecting opted_out/excluded leads).
		foreach ( $raw_phones as $raw_phone ) {
			$raw_str    = is_scalar( $raw_phone ) ? trim( sanitize_text_field( (string) $raw_phone ) ) : '';
			$normalized = RLM_Helpers::normalize_phone( $raw_str );

			if ( '' === $raw_str || '' === $normalized ) {
				$recipient_count++;
				$skipped_results[] = array(
					'phone'   => null,
					'lead_id' => null,
					'status'  => 'skipped',
					'error'   => 'no_phone',
					'reason'  => __( 'Phone number is empty.', 'royal-lead-manager' ),
				);
				continue;
			}

			if ( ! RLM_Helpers::is_valid_bd_phone( $normalized ) ) {
				$recipient_count++;
				$is_intl           = RLM_Helpers::is_valid_e164_phone( $normalized );
				$skipped_results[] = array(
					'phone'   => $raw_str,
					'lead_id' => null,
					'status'  => 'skipped',
					'error'   => 'invalid_bd_phone',
					'reason'  => $is_intl
						? __( 'International phone numbers are not supported by Bangladeshi SMS gateways.', 'royal-lead-manager' )
						: __( 'Invalid Bangladeshi mobile number.', 'royal-lead-manager' ),
				);
				continue;
			}

			if ( isset( $seen_phones[ $normalized ] ) ) {
				continue;
			}
			$seen_phones[ $normalized ] = true;
			$recipient_count++;

			$matched_lead = RLM_Leads::find_by_phone( $normalized );
			if ( $matched_lead ) {
				$matched_id = (int) $matched_lead['id'];
				if ( ! empty( $matched_lead['opt_out'] ) || 'opted_out' === $matched_lead['status'] ) {
					$skipped_results[] = array(
						'phone'   => $normalized,
						'lead_id' => $matched_id,
						'status'  => 'skipped',
						'error'   => 'opted_out',
					);
					continue;
				}
				if ( 'excluded' === $matched_lead['status'] ) {
					$skipped_results[] = array(
						'phone'   => $normalized,
						'lead_id' => $matched_id,
						'status'  => 'skipped',
						'error'   => 'excluded',
					);
					continue;
				}
				$eligible[] = array(
					'phone'   => $normalized,
					'lead_id' => $matched_id,
					'lead'    => $matched_lead,
				);
			} else {
				$eligible[] = array(
					'phone'   => $normalized,
					'lead_id' => null,
					'lead'    => null,
				);
			}
		}

		// Enforce maximum 100 unique recipients per request.
		if ( $recipient_count > 100 ) {
			return new WP_Error(
				'validation_error',
				__( 'Maximum 100 recipients are allowed per request.', 'royal-lead-manager' ),
				array(
					'status'         => 422,
					'max_recipients' => 100,
					'provided'       => $recipient_count,
				)
			);
		}

		// Message parts, same-day duplicate check, and balance check.
		$sms_meta      = RLM_Helpers::calculate_sms_parts( $message );
		$parts_per_sms = max( 1, (int) $sms_meta['parts'] );
		$total_parts   = count( $eligible ) * $parts_per_sms;

		$eligible_phones = array();
		foreach ( $eligible as $item ) {
			$eligible_phones[] = $item['phone'];
		}
		$sent_today_phones = RLM_Campaigns::get_phones_sent_today( $eligible_phones );
		$sent_today_map    = array_flip( $sent_today_phones );

		$warnings = array();
		if ( ! $allow_repeat ) {
			foreach ( $eligible as $item ) {
				if ( isset( $sent_today_map[ $item['phone'] ] ) ) {
					$warnings[] = sprintf(
						/* translators: %s: phone number */
						__( '%s already received an SMS today.', 'royal-lead-manager' ),
						$item['phone']
					);
				}
			}
		}

		$bal_info       = RLM_Campaigns::inspect_gateway_balance( $primary );
		$unit_price     = (float) $bal_info['unit_price'];
		$estimated_cost = $unit_price > 0 ? round( $total_parts * $unit_price, 4 ) : null;

		$sufficient_balance = null;
		if ( 0 === count( $eligible ) ) {
			$sufficient_balance = true;
		} elseif ( ! empty( $bal_info['ok'] ) && null !== $bal_info['balance'] ) {
			if ( 'sms' === $bal_info['balance_unit'] ) {
				$sufficient_balance = ( $bal_info['balance'] > 0 && $bal_info['balance'] >= $total_parts );
				if ( $sufficient_balance && null !== $bal_info['currency_balance'] && $unit_price > 0 ) {
					$sufficient_balance = ( $bal_info['currency_balance'] >= $estimated_cost );
				}
			} elseif ( null !== $bal_info['currency_balance'] ) {
				$sufficient_balance = ( $bal_info['currency_balance'] > 0 );
				if ( $sufficient_balance && $unit_price > 0 ) {
					$sufficient_balance = ( $bal_info['currency_balance'] >= $estimated_cost );
				}
			}
		}

		// Dry-run mode: return full calculation without sending or writing DB records.
		if ( $dry_run ) {
			$dry_results = array();
			foreach ( $eligible as $item ) {
				$entry = array(
					'phone'   => $item['phone'],
					'lead_id' => $item['lead_id'],
					'status'  => 'ready',
				);
				if ( ! $allow_repeat && isset( $sent_today_map[ $item['phone'] ] ) ) {
					$entry['warning'] = 'already_sent_today';
				}
				$dry_results[] = $entry;
			}
			$dry_results = array_merge( $dry_results, $skipped_results );

			return new WP_REST_Response(
				array(
					'dry_run'            => true,
					'would_send'         => count( $eligible ),
					'skipped'            => count( $skipped_results ),
					'message_chars'      => (int) $sms_meta['chars'],
					'message_encoding'   => (string) $sms_meta['encoding'],
					'message_parts'      => $parts_per_sms,
					'total_sms_parts'    => $total_parts,
					'unit_price'         => $unit_price > 0 ? $unit_price : null,
					'estimated_cost'     => $estimated_cost,
					'balance'            => $bal_info['balance'],
					'balance_unit'       => $bal_info['balance_unit'],
					'currency_balance'   => $bal_info['currency_balance'],
					'sufficient_balance' => $sufficient_balance,
					'warnings'           => $warnings,
					'results'            => $dry_results,
				),
				200
			);
		}

		// Reject when balance is known and insufficient.
		if ( count( $eligible ) > 0 && false === $sufficient_balance ) {
			return new WP_Error(
				'rlm_sms_no_balance',
				__( 'Insufficient SMS gateway balance to send this request.', 'royal-lead-manager' ),
				array(
					'status'           => 402,
					'balance'          => $bal_info['balance'],
					'balance_unit'     => $bal_info['balance_unit'],
					'currency_balance' => $bal_info['currency_balance'],
					'required_parts'   => $total_parts,
					'estimated_cost'   => $estimated_cost,
				)
			);
		}

		// Live dispatch loop.
		$sent         = 0;
		$failed       = 0;
		$send_results = array();
		$today        = RLM_Helpers::today();

		foreach ( $eligible as $item ) {
			$is_repeat = isset( $sent_today_map[ $item['phone'] ] );
			$res       = RLM_Campaigns::send_sms_via_gateway( $item['phone'], $message );

			$gw_id_candidate = isset( $res['gateway_id'] ) ? trim( (string) $res['gateway_id'] ) : '';
			$is_placeholder  = ( 'gw_legacy' === strtolower( $gw_id_candidate ) );
			$primary_prov    = isset( $primary['provider'] ) ? sanitize_key( (string) $primary['provider'] ) : 'generic';
			$confirmed_ok    = ! empty( $res['ok'] ) && ! $is_placeholder && ( 'bdwebs' !== $primary_prov || '' !== $gw_id_candidate );

			if ( $confirmed_ok ) {
				$sent++;
				$gw_id   = $gw_id_candidate;
				$gw_name = isset( $res['gateway_name'] ) && '' !== (string) $res['gateway_name']
					? (string) $res['gateway_name']
					: (string) $primary['name'];

				RLM_Campaigns::log_sms(
					array(
						'lead_id'      => $item['lead_id'],
						'phone'        => $item['phone'],
						'category'     => $category,
						'message'      => $message,
						'parts'        => $parts_per_sms,
						'status'       => 'sent',
						'gateway_name' => $gw_name,
						'gateway_id'   => $gw_id,
						'error'        => '',
						'source'       => 'api',
					)
				);

				if ( ! empty( $item['lead_id'] ) ) {
					$note = '' !== $category
						? sprintf( 'SMS sent via API, category: %s, message: %s', $category, $message )
						: sprintf( 'SMS sent via API, message: %s', $message );

					RLM_Leads::add_activity( (int) $item['lead_id'], 'sms_sent', $note, 0 );

					$lead_update = array( 'last_contact' => $today );
					if ( ! empty( $item['lead'] ) && isset( $item['lead']['status'] ) && 'new' === $item['lead']['status'] ) {
						$lead_update['status'] = 'contacted';
					}
					RLM_Leads::update( (int) $item['lead_id'], $lead_update );
				}

				$res_entry = array(
					'phone'      => $item['phone'],
					'lead_id'    => $item['lead_id'],
					'status'     => 'sent',
					'gateway_id' => $gw_id,
				);
			} else {
				$failed++;
				if ( ! empty( $res['ok'] ) && ( $is_placeholder || '' === $gw_id_candidate ) ) {
					$err_text = __( 'Gateway did not return a valid message ID; refusing to mark SMS as sent.', 'royal-lead-manager' );
				} else {
					$err_text = ! empty( $res['error'] )
						? RLM_Campaigns::sanitize_gateway_error( (string) $res['error'] )
						: __( 'SMS gateway send failed.', 'royal-lead-manager' );
				}

				RLM_Campaigns::log_sms(
					array(
						'lead_id'      => $item['lead_id'],
						'phone'        => $item['phone'],
						'category'     => $category,
						'message'      => $message,
						'parts'        => $parts_per_sms,
						'status'       => 'failed',
						'gateway_name' => (string) $primary['name'],
						'gateway_id'   => '',
						'error'        => $err_text,
						'source'       => 'api',
					)
				);

				$res_entry = array(
					'phone'   => $item['phone'],
					'lead_id' => $item['lead_id'],
					'status'  => 'failed',
					'error'   => $err_text,
				);
			}

			if ( $is_repeat && ! $allow_repeat ) {
				$res_entry['warning'] = 'already_sent_today';
			}
			$send_results[] = $res_entry;
		}

		$all_results = array_merge( $send_results, $skipped_results );

		RLM_Helpers::audit(
			'api_sms_send',
			sprintf(
				'sent=%d, failed=%d, skipped=%d, category=%s',
				$sent,
				$failed,
				count( $skipped_results ),
				'' !== $category ? $category : 'none'
			),
			0
		);

		$balance_after = $bal_info['balance'];
		if ( $sent > 0 ) {
			$after_info    = RLM_Campaigns::inspect_gateway_balance( $primary );
			$balance_after = ! empty( $after_info['ok'] ) ? $after_info['balance'] : null;
		}

		$response_body = array(
			'sent'          => $sent,
			'failed'        => $failed,
			'skipped'       => count( $skipped_results ),
			'results'       => $all_results,
			'balance_after' => $balance_after,
		);

		if ( ! empty( $warnings ) ) {
			$response_body['warnings'] = $warnings;
		}

		return new WP_REST_Response( $response_body, 200 );
	}

	/**
	 * GET /rlm/v1/sms/log
	 * Returns paginated recent SMS send log entries with optional filters.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_sms_log( WP_REST_Request $request ) {
		$raw_from = $request->get_param( 'date_from' );
		$raw_to   = $request->get_param( 'date_to' );

		$date_from = '';
		if ( null !== $raw_from && '' !== trim( (string) $raw_from ) ) {
			$date_from = RLM_Helpers::sanitize_date( (string) $raw_from );
			if ( '' === $date_from ) {
				return new WP_Error(
					'validation_error',
					__( 'date_from must be a valid date in YYYY-MM-DD format.', 'royal-lead-manager' ),
					array( 'status' => 422 )
				);
			}
		}

		$date_to = '';
		if ( null !== $raw_to && '' !== trim( (string) $raw_to ) ) {
			$date_to = RLM_Helpers::sanitize_date( (string) $raw_to );
			if ( '' === $date_to ) {
				return new WP_Error(
					'validation_error',
					__( 'date_to must be a valid date in YYYY-MM-DD format.', 'royal-lead-manager' ),
					array( 'status' => 422 )
				);
			}
		}

		$args = array(
			'per_page'  => $request->get_param( 'per_page' ) ? absint( $request->get_param( 'per_page' ) ) : 25,
			'page'      => $request->get_param( 'page' ) ? absint( $request->get_param( 'page' ) ) : 1,
			'date_from' => $date_from,
			'date_to'   => $date_to,
			'category'  => $request->get_param( 'category' ) ? sanitize_text_field( (string) $request->get_param( 'category' ) ) : '',
			'status'    => $request->get_param( 'status' ) ? sanitize_key( (string) $request->get_param( 'status' ) ) : '',
			'phone'     => $request->get_param( 'phone' ) ? sanitize_text_field( (string) $request->get_param( 'phone' ) ) : '',
			'lead_id'   => $request->get_param( 'lead_id' ) ? absint( $request->get_param( 'lead_id' ) ) : 0,
		);

		$result = RLM_Campaigns::query_sms_logs( $args );

		$response = new WP_REST_Response(
			array(
				'data' => $result['items'],
				'meta' => array(
					'total'       => $result['total'],
					'page'        => $result['page'],
					'per_page'    => $result['per_page'],
					'total_pages' => $result['total_pages'],
				),
			),
			200
		);
		$response->header( 'X-WP-Total', (string) $result['total'] );
		$response->header( 'X-WP-TotalPages', (string) $result['total_pages'] );
		return $response;
	}
}
