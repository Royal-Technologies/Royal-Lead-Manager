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
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_batch' ),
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
	}

	/**
	 * Authenticate incoming REST requests using X-RLM-Key header + rate limit.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return true|WP_Error
	 */
	public static function authenticate( WP_REST_Request $request ) {
		$api_key = $request->get_header( 'X-RLM-Key' );
		if ( empty( $api_key ) ) {
			$api_key = $request->get_header( 'x-rlm-key' );
		}

		if ( empty( $api_key ) || ! RLM_Settings::verify_api_key( $api_key ) ) {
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
			'search'          => (string) $request->get_param( 'search' ),
			'type'            => (string) $request->get_param( 'type' ),
			'product'         => (string) $request->get_param( 'product' ),
			'status'          => (string) $request->get_param( 'status' ),
			'whatsapp_status' => (string) $request->get_param( 'whatsapp_status' ),
			'area'            => (string) $request->get_param( 'area' ),
			'opt_out'         => null !== $request->get_param( 'opt_out' ) ? $request->get_param( 'opt_out' ) : '',
			'orderby'         => $request->get_param( 'orderby' ) ? (string) $request->get_param( 'orderby' ) : 'created_at',
			'order'           => $request->get_param( 'order' ) ? (string) $request->get_param( 'order' ) : 'DESC',
			'page'            => $request->get_param( 'page' ) ? absint( $request->get_param( 'page' ) ) : 1,
			'per_page'        => $request->get_param( 'per_page' ) ? absint( $request->get_param( 'per_page' ) ) : 25,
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
			$status = 'duplicate_phone' === $id->get_error_code() ? 409 : 422;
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
			$status = 'not_found' === $code ? 404 : ( 'duplicate_phone' === $code ? 409 : 422 );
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
	 * GET /rlm/v1/batch?count=20
	 * Picks the next N new leads (marks them batch_given so they never repeat).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function get_batch( WP_REST_Request $request ) {
		$count   = $request->get_param( 'count' ) ? absint( $request->get_param( 'count' ) ) : (int) RLM_Settings::get( 'default_batch_size', 20 );
		$product = $request->get_param( 'product' ) ? sanitize_text_field( (string) $request->get_param( 'product' ) ) : '';

		$items = RLM_Batch::generate_batch( $count, $product, false );

		return new WP_REST_Response(
			array(
				'data' => $items,
				'meta' => array(
					'count' => count( $items ),
				),
			),
			200
		);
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
}
