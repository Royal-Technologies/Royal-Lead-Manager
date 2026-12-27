<?php
/**
 * Email and SMS campaign management, unsubscribe endpoint, and SMS gateway abstraction.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Campaigns {

	/**
	 * Built-in BDWebs SMS gateway endpoints (eSMS-compatible defaults).
	 */
	const BDWEBS_API_ENDPOINT     = 'http://63.142.254.221/api/v1/campaigns/sendsms/plain';
	const BDWEBS_BALANCE_ENDPOINT = 'http://63.142.254.221/balance';

	/**
	 * Format a raw balance value consistently (2 decimal places when numeric, matching eSMS).
	 *
	 * @param mixed $raw Raw balance value.
	 * @return string
	 */
	private static function format_balance_value( $raw ) {
		$val = trim( (string) $raw );
		if ( '' !== $val && is_numeric( $val ) ) {
			return number_format( (float) $val, 2, '.', '' );
		}
		return $val;
	}

	/**
	 * Check whether bulk email is enabled in settings.
	 *
	 * @return bool
	 */
	public static function is_email_enabled() {
		return (bool) RLM_Settings::get( 'enable_bulk_email', 0 );
	}

	/**
	 * Check whether bulk SMS is enabled in settings.
	 *
	 * @return bool
	 */
	public static function is_sms_enabled() {
		return (bool) RLM_Settings::get( 'enable_bulk_sms', 0 );
	}

	/**
	 * Get all campaigns (optionally filtered by channel).
	 *
	 * @param string $channel Optional channel ('email' or 'sms').
	 * @return array[]
	 */
	public static function get_all( $channel = '' ) {
		global $wpdb;
		$table = RLM_DB::table( 'campaigns' );
		if ( in_array( $channel, array( 'email', 'sms' ), true ) ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE channel = %s ORDER BY id DESC", $channel ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		if ( ! is_array( $rows ) ) {
			return array();
		}
		foreach ( $rows as &$row ) {
			$row['report'] = self::get_report( (int) $row['id'] );
		}
		unset( $row );
		return $rows;
	}

	/**
	 * Get a single campaign by ID.
	 *
	 * @param int $id Campaign ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = RLM_DB::table( 'campaigns' );
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		if ( ! $row ) {
			return null;
		}
		$row['report'] = self::get_report( (int) $row['id'] );
		return $row;
	}

	/**
	 * Count eligible recipients for a segment and channel.
	 * Always excludes opted-out and excluded leads.
	 *
	 * @param string $channel 'email' or 'sms'.
	 * @param array  $segment Filter array (type, product, status, area).
	 * @return array[] Matching lead rows.
	 */
	public static function get_segment_leads( $channel, $segment ) {
		$query_args = array(
			'type'            => isset( $segment['type'] ) ? sanitize_key( $segment['type'] ) : '',
			'product'         => isset( $segment['product'] ) ? sanitize_text_field( $segment['product'] ) : '',
			'status'          => isset( $segment['status'] ) ? sanitize_key( $segment['status'] ) : '',
			'area'            => isset( $segment['area'] ) ? sanitize_text_field( $segment['area'] ) : '',
			'exclude_blocked' => true,
			'require_email'   => ( 'email' === $channel ),
			'no_limit'        => true,
		);

		$res   = RLM_Leads::query( $query_args );
		$leads = $res['items'];

		// Secondary safety guard: strictly drop invalid emails or opted-out/excluded statuses.
		return array_values(
			array_filter(
				$leads,
				function ( $lead ) use ( $channel ) {
					if ( ! empty( $lead['opt_out'] ) ) {
						return false;
					}
					if ( in_array( $lead['status'], array( 'excluded', 'opted_out' ), true ) ) {
						return false;
					}
					if ( 'email' === $channel && ( empty( $lead['email'] ) || ! is_email( $lead['email'] ) ) ) {
						return false;
					}
					if ( 'sms' === $channel && ! RLM_Helpers::is_valid_bd_phone( RLM_Helpers::normalize_phone( $lead['phone'] ) ) ) {
						return false;
					}
					return true;
				}
			)
		);
	}

	/**
	 * Create a campaign and populate its queue.
	 *
	 * @param array $input Campaign form payload.
	 * @return int|WP_Error Campaign ID or WP_Error.
	 */
	public static function create( $input ) {
		global $wpdb;

		$channel = isset( $input['channel'] ) ? sanitize_key( $input['channel'] ) : 'email';
		if ( ! in_array( $channel, array( 'email', 'sms' ), true ) ) {
			return new WP_Error( 'invalid_channel', __( 'Invalid campaign channel.', 'royal-lead-manager' ) );
		}

		if ( 'email' === $channel && ! self::is_email_enabled() ) {
			return new WP_Error( 'feature_disabled', __( 'Bulk email is disabled. Enable it in Settings first.', 'royal-lead-manager' ) );
		}
		if ( 'sms' === $channel && ! self::is_sms_enabled() ) {
			return new WP_Error( 'feature_disabled', __( 'Bulk SMS is disabled. Enable it in Settings first.', 'royal-lead-manager' ) );
		}

		$name        = isset( $input['name'] ) ? sanitize_text_field( $input['name'] ) : '';
		$template_id = isset( $input['template_id'] ) ? absint( $input['template_id'] ) : 0;
		$throttle    = isset( $input['throttle_per_hour'] ) ? max( 1, min( 5000, absint( $input['throttle_per_hour'] ) ) ) : 50;
		$scheduled   = isset( $input['scheduled_at'] ) ? RLM_Helpers::sanitize_datetime( $input['scheduled_at'] ) : '';

		if ( '' === $name ) {
			return new WP_Error( 'validation_error', __( 'Campaign name is required.', 'royal-lead-manager' ) );
		}

		$template = RLM_Templates::get( $template_id );
		if ( ! $template || $template['channel'] !== $channel ) {
			return new WP_Error( 'validation_error', __( 'Please choose a valid template matching the campaign channel.', 'royal-lead-manager' ) );
		}

		$segment = array(
			'type'    => isset( $input['segment_type'] ) ? sanitize_key( $input['segment_type'] ) : '',
			'product' => isset( $input['segment_product'] ) ? sanitize_text_field( $input['segment_product'] ) : '',
			'status'  => isset( $input['segment_status'] ) ? sanitize_key( $input['segment_status'] ) : '',
			'area'    => isset( $input['segment_area'] ) ? sanitize_text_field( $input['segment_area'] ) : '',
		);

		$recipients = self::get_segment_leads( $channel, $segment );
		if ( empty( $recipients ) ) {
			return new WP_Error( 'no_recipients', __( 'No eligible opted-in leads match this segment.', 'royal-lead-manager' ) );
		}

		$status = '' !== $scheduled ? 'scheduled' : 'running';
		if ( '' === $scheduled ) {
			$scheduled = RLM_Helpers::now();
		}

		$table = RLM_DB::table( 'campaigns' );
		$ok    = $wpdb->insert(
			$table,
			array(
				'name'              => $name,
				'channel'           => $channel,
				'template_id'       => $template_id,
				'segment'           => wp_json_encode( $segment ),
				'status'            => $status,
				'scheduled_at'      => $scheduled,
				'throttle_per_hour' => $throttle,
				'total'             => count( $recipients ),
				'sent'              => 0,
				'failed'            => 0,
				'created_at'        => RLM_Helpers::now(),
			),
			array( '%s', '%s', '%d', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%s' )
		);

		if ( ! $ok ) {
			return new WP_Error( 'db_error', __( 'Failed to create campaign.', 'royal-lead-manager' ) );
		}

		$campaign_id = (int) $wpdb->insert_id;

		// Queue each recipient with pre-rendered message payload.
		foreach ( $recipients as $lead ) {
			$rendered_body    = RLM_Templates::render( $template['body'], $lead );
			$rendered_subject = 'email' === $channel ? RLM_Templates::render( $template['subject'], $lead ) : '';

			$payload = array(
				'to'      => 'email' === $channel ? $lead['email'] : RLM_Helpers::normalize_phone( $lead['phone'] ),
				'subject' => $rendered_subject,
				'body'    => $rendered_body,
			);

			if ( 'sms' === $channel ) {
				$sms_meta         = RLM_Helpers::calculate_sms_parts( $rendered_body );
				$payload['parts'] = $sms_meta['parts'];
			}

			RLM_Queue::enqueue( $campaign_id, (int) $lead['id'], $channel, $payload );
		}

		return $campaign_id;
	}

	/**
	 * Pause, resume, or cancel a campaign.
	 *
	 * @param int    $campaign_id Campaign ID.
	 * @param string $new_status  'paused', 'running', or 'cancelled'.
	 * @return bool
	 */
	public static function set_status( $campaign_id, $new_status ) {
		global $wpdb;
		$allowed = array( 'paused', 'running', 'cancelled', 'completed' );
		if ( ! in_array( $new_status, $allowed, true ) ) {
			return false;
		}
		return false !== $wpdb->update(
			RLM_DB::table( 'campaigns' ),
			array( 'status' => $new_status ),
			array( 'id' => absint( $campaign_id ) ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Recalculate campaign sent/failed/total counters from queue table.
	 * Marks campaign completed if no pending items remain.
	 *
	 * @param int $campaign_id Campaign ID.
	 */
	public static function sync_counters( $campaign_id ) {
		global $wpdb;
		$campaign_id = absint( $campaign_id );
		$queue_tbl   = RLM_DB::table( 'queue' );
		$camp_tbl    = RLM_DB::table( 'campaigns' );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT status, COUNT(*) AS cnt FROM {$queue_tbl} WHERE campaign_id = %d GROUP BY status", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$campaign_id
			),
			ARRAY_A
		);

		$counts = array(
			'pending' => 0,
			'sent'    => 0,
			'failed'  => 0,
			'bounced' => 0,
		);
		foreach ( (array) $rows as $r ) {
			if ( isset( $counts[ $r['status'] ] ) ) {
				$counts[ $r['status'] ] = (int) $r['cnt'];
			}
		}

		$total  = array_sum( $counts );
		$sent   = $counts['sent'];
		$failed = $counts['failed'] + $counts['bounced'];

		$update = array(
			'total'  => $total,
			'sent'   => $sent,
			'failed' => $failed,
		);
		$fmt    = array( '%d', '%d', '%d' );

		$current = $wpdb->get_var(
			$wpdb->prepare( "SELECT status FROM {$camp_tbl} WHERE id = %d", $campaign_id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		if ( 0 === $counts['pending'] && in_array( $current, array( 'running', 'scheduled' ), true ) ) {
			$update['status'] = 'completed';
			$fmt[]            = '%s';
		}

		$wpdb->update( $camp_tbl, $update, array( 'id' => $campaign_id ), $fmt, array( '%d' ) );
	}

	/**
	 * Compute live campaign report (total, pending, sent, failed, unsubscribed).
	 *
	 * @param int $campaign_id Campaign ID.
	 * @return array{total:int,pending:int,sent:int,failed:int,bounced:int,unsubscribed:int}
	 */
	public static function get_report( $campaign_id ) {
		global $wpdb;
		$campaign_id = absint( $campaign_id );
		$queue_tbl   = RLM_DB::table( 'queue' );
		$leads_tbl   = RLM_DB::table( 'leads' );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT status, COUNT(*) AS cnt FROM {$queue_tbl} WHERE campaign_id = %d GROUP BY status", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$campaign_id
			),
			ARRAY_A
		);

		$report = array(
			'total'        => 0,
			'pending'      => 0,
			'sent'         => 0,
			'failed'       => 0,
			'bounced'      => 0,
			'unsubscribed' => 0,
		);

		foreach ( (array) $rows as $r ) {
			if ( isset( $report[ $r['status'] ] ) ) {
				$report[ $r['status'] ] = (int) $r['cnt'];
			}
			$report['total'] += (int) $r['cnt'];
		}

		$unsub_map = get_option( 'rlm_campaign_unsubscribes', array() );
		if ( is_array( $unsub_map ) && isset( $unsub_map[ $campaign_id ] ) ) {
			$report['unsubscribed'] = count( array_unique( (array) $unsub_map[ $campaign_id ] ) );
		} else {
			// Fallback join against opted-out leads in queue.
			$report['unsubscribed'] = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(DISTINCT q.lead_id) FROM {$queue_tbl} q INNER JOIN {$leads_tbl} l ON l.id = q.lead_id WHERE q.campaign_id = %d AND l.opt_out = 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$campaign_id
				)
			);
		}

		return $report;
	}

	/**
	 * Send an email via wp_mail with From header and mandatory signed unsubscribe link.
	 *
	 * @param string $to          Recipient email.
	 * @param string $subject     Subject line.
	 * @param string $body        Plaintext/multiline message body.
	 * @param int    $lead_id     Lead ID (0 for test send).
	 * @param int    $campaign_id Campaign ID (0 for test send / direct email).
	 * @return array{ok:bool,error:string}
	 */
	public static function send_email( $to, $subject, $body, $lead_id = 0, $campaign_id = 0 ) {
		if ( ! is_email( $to ) ) {
			return array(
				'ok'    => false,
				'error' => __( 'Invalid recipient email address.', 'royal-lead-manager' ),
			);
		}

		$from_name  = RLM_Settings::get( 'email_from_name', get_bloginfo( 'name' ) );
		$from_email = RLM_Settings::get( 'email_from_email', get_option( 'admin_email' ) );
		$company    = RLM_Settings::get( 'company_name', 'Royal Technologies' );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( is_email( $from_email ) ) {
			$safe_name = str_replace( array( "\r", "\n" ), '', $from_name );
			$headers[] = sprintf( 'From: %s <%s>', $safe_name, $from_email );
		}

		$unsub_url = $lead_id > 0
			? RLM_Helpers::get_unsubscribe_url( $lead_id, $campaign_id )
			: add_query_arg( 'rlm_unsubscribe_preview', '1', home_url( '/' ) );

		if ( $lead_id > 0 ) {
			$headers[] = 'List-Unsubscribe: <' . esc_url_raw( $unsub_url ) . '>';
			$headers[] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click';
		}

		$html_body  = '<div style="font-family:Segoe UI,Arial,sans-serif;font-size:15px;line-height:1.6;color:#1e293b;max-width:620px;margin:0 auto;">';
		$html_body .= '<div>' . nl2br( esc_html( $body ) ) . '</div>';
		$html_body .= '<hr style="border:none;border-top:1px solid #e2e8f0;margin:28px 0 16px;">';
		$html_body .= '<p style="font-size:12px;color:#64748b;margin:0;">';
		$html_body .= esc_html( $company ) . ' &mdash; ';
		$html_body .= sprintf(
			/* translators: %s: unsubscribe link */
			__( 'If you do not wish to receive future emails, %s.', 'royal-lead-manager' ),
			'<a href="' . esc_url( $unsub_url ) . '" style="color:#475569;text-decoration:underline;">' . esc_html__( 'unsubscribe here', 'royal-lead-manager' ) . '</a>'
		);
		$html_body .= '</p></div>';

		$last_error = '';
		$error_hook = function ( $wp_error ) use ( &$last_error ) {
			if ( is_wp_error( $wp_error ) ) {
				$last_error = $wp_error->get_error_message();
			}
		};

		add_action( 'wp_mail_failed', $error_hook );
		$sent = wp_mail( $to, $subject, $html_body, $headers );
		remove_action( 'wp_mail_failed', $error_hook );

		if ( ! $sent ) {
			return array(
				'ok'    => false,
				'error' => '' !== $last_error ? $last_error : __( 'wp_mail returned false (check SMTP configuration).', 'royal-lead-manager' ),
			);
		}

		return array(
			'ok'    => true,
			'error' => '',
		);
	}

	/**
	 * Send a test email for a template to the specified/admin email before launching.
	 *
	 * @param int    $template_id Template ID.
	 * @param string $to_email    Destination email (defaults to admin email).
	 * @return array{ok:bool,error:string}
	 */
	public static function send_test_email( $template_id, $to_email = '' ) {
		$template = RLM_Templates::get( $template_id );
		if ( ! $template || 'email' !== $template['channel'] ) {
			return array(
				'ok'    => false,
				'error' => __( 'Email template not found.', 'royal-lead-manager' ),
			);
		}

		if ( '' === $to_email ) {
			$to_email = get_option( 'admin_email', '' );
		}

		$subject = '[TEST] ' . RLM_Templates::preview( $template['subject'] );
		$body    = RLM_Templates::preview( $template['body'] );

		return self::send_email( $to_email, $subject, $body, 0, 0 );
	}

	/**
	 * Public unsubscribe request handler (?rlm_unsubscribe=TOKEN).
	 * GET shows a confirmation page so email link scanners cannot accidentally opt out leads.
	 * POST executes the opt-out (supports both the confirmation button and RFC 8058 One-Click).
	 */
	public static function maybe_handle_unsubscribe() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		$token  = '';

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
		if ( 'POST' === $method && isset( $_POST['rlm_unsubscribe'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$token = sanitize_text_field( wp_unslash( $_POST['rlm_unsubscribe'] ) );
		} elseif ( isset( $_GET['rlm_unsubscribe'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$token = sanitize_text_field( wp_unslash( $_GET['rlm_unsubscribe'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		} else {
			return;
		}

		$payload = RLM_Helpers::verify_unsubscribe_token( $token );

		if ( false === $payload ) {
			self::render_unsubscribe_page(
				__( 'Invalid Unsubscribe Link', 'royal-lead-manager' ),
				__( 'This unsubscribe link is invalid or has been modified. Please contact us directly if you wish to stop receiving emails.', 'royal-lead-manager' ),
				400
			);
			exit;
		}

		$lead_id     = $payload['l'];
		$campaign_id = $payload['c'];
		$lead        = RLM_Leads::get( $lead_id );

		if ( ! $lead ) {
			self::render_unsubscribe_page(
				__( 'Already Removed', 'royal-lead-manager' ),
				__( 'Your contact record could not be found. You will not receive further emails.', 'royal-lead-manager' ),
				200
			);
			exit;
		}

		if ( 'POST' !== $method ) {
			self::render_unsubscribe_page(
				__( 'Confirm Unsubscribe', 'royal-lead-manager' ),
				__( 'Click the button below to confirm that you want to stop receiving future email updates from us.', 'royal-lead-manager' ),
				200,
				$token
			);
			exit;
		}

		RLM_Leads::update(
			$lead_id,
			array(
				'opt_out' => 1,
				'status'  => 'opted_out',
			)
		);

		RLM_Leads::add_activity(
			$lead_id,
			'status_change',
			__( 'Lead unsubscribed via signed email link (opt_out=1).', 'royal-lead-manager' ),
			0
		);

		if ( $campaign_id > 0 ) {
			$unsub_map = get_option( 'rlm_campaign_unsubscribes', array() );
			if ( ! is_array( $unsub_map ) ) {
				$unsub_map = array();
			}
			if ( ! isset( $unsub_map[ $campaign_id ] ) ) {
				$unsub_map[ $campaign_id ] = array();
			}
			$unsub_map[ $campaign_id ][] = $lead_id;
			$unsub_map[ $campaign_id ]   = array_values( array_unique( $unsub_map[ $campaign_id ] ) );
			update_option( 'rlm_campaign_unsubscribes', $unsub_map, false );
		}

		$message = RLM_Settings::get(
			'unsubscribe_page_text',
			__( 'You have been unsubscribed from future email updates. Thank you.', 'royal-lead-manager' )
		);

		self::render_unsubscribe_page(
			__( 'Unsubscribed Successfully', 'royal-lead-manager' ),
			$message,
			200
		);
		exit;
	}

	/**
	 * Render a clean standalone confirmation HTML page for unsubscribe links.
	 *
	 * @param string $title         Heading.
	 * @param string $message       Body message.
	 * @param int    $status_code   HTTP status code.
	 * @param string $confirm_token When non-empty, renders a POST confirmation button.
	 */
	private static function render_unsubscribe_page( $title, $message, $status_code = 200, $confirm_token = '' ) {
		status_header( $status_code );
		nocache_headers();
		$company = RLM_Settings::get( 'company_name', get_bloginfo( 'name' ) );
		?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<title><?php echo esc_html( $title ); ?> &mdash; <?php echo esc_html( $company ); ?></title>
			<style>
				body{margin:0;padding:24px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#f1f5f9;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;box-sizing:border-box;}
				.card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;max-width:480px;width:100%;padding:36px 32px;text-align:center;box-shadow:0 10px 25px rgba(15,23,42,.06);}
				.badge{display:inline-flex;align-items:center;justify-content:center;width:48px;height:48px;border-radius:999px;background:#ecfdf5;color:#059669;font-size:24px;margin-bottom:16px;}
				h1{font-size:22px;margin:0 0 12px;color:#0f172a;}
				p{font-size:15px;line-height:1.6;color:#475569;margin:0 0 20px;}
				.btn{display:inline-block;padding:11px 22px;border:0;border-radius:8px;background:#dc2626;color:#fff;font-size:15px;font-weight:600;cursor:pointer;}
				.btn:hover{background:#b91c1c;}
				.footer{font-size:12px;color:#94a3b8;margin-top:24px;}
			</style>
		</head>
		<body>
			<div class="card">
				<div class="badge"><?php echo 200 === $status_code ? '&#10003;' : '&#33;'; ?></div>
				<h1><?php echo esc_html( $title ); ?></h1>
				<p><?php echo esc_html( $message ); ?></p>
				<?php if ( '' !== $confirm_token ) : ?>
					<form method="post" action="<?php echo esc_url( add_query_arg( 'rlm_unsubscribe', rawurlencode( $confirm_token ), home_url( '/' ) ) ); ?>">
						<input type="hidden" name="rlm_unsubscribe" value="<?php echo esc_attr( $confirm_token ); ?>">
						<button type="submit" class="btn"><?php esc_html_e( 'Confirm Unsubscribe', 'royal-lead-manager' ); ?></button>
					</form>
				<?php endif; ?>
				<div class="footer"><?php echo esc_html( $company ); ?></div>
			</div>
		</body>
		</html>
		<?php
	}

	/**
	 * Send an SMS using the selected Bangladesh SMS provider preset (from eSMS)
	 * or the generic HTTP API gateway.
	 *
	 * Supported providers: generic, alpha (sms.net.bd), mimsms, bdwebs, greenweb, smsq.
	 *
	 * @param string $phone   Normalized BD phone (01XXXXXXXXX).
	 * @param string $message Unicode / Bangla message text.
	 * @return array{ok:bool,error:string,response:string}
	 */
	public static function send_sms_via_gateway( $phone, $message ) {
		$gateways = RLM_Settings::get_sms_gateways( true );
		if ( empty( $gateways ) ) {
			return array(
				'ok'       => false,
				'error'    => __( 'No active SMS gateway is configured. Add one in Settings → Bulk SMS.', 'royal-lead-manager' ),
				'response' => '',
			);
		}

		$errors = array();
		foreach ( $gateways as $gw ) {
			$res = self::send_sms_with_config( $gw, $phone, $message );
			if ( ! empty( $res['ok'] ) ) {
				return $res;
			}
			$gw_name  = isset( $gw['name'] ) && '' !== (string) $gw['name'] ? (string) $gw['name'] : strtoupper( (string) $gw['provider'] );
			$errors[] = $gw_name . ': ' . ( isset( $res['error'] ) ? (string) $res['error'] : __( 'Failed', 'royal-lead-manager' ) );
		}

		return array(
			'ok'       => false,
			'error'    => implode( ' | ', $errors ),
			'response' => '',
		);
	}

	/**
	 * Send an SMS message via a specific gateway configuration array.
	 *
	 * @param array  $gw      Gateway configuration array.
	 * @param string $phone   Recipient phone.
	 * @param string $message Unicode / Bangla message text.
	 * @return array{ok:bool,error:string,response:string}
	 */
	public static function send_sms_with_config( $gw, $phone, $message ) {
		$provider   = sanitize_key( (string) ( isset( $gw['provider'] ) ? $gw['provider'] : 'generic' ) );
		$username   = trim( (string) ( isset( $gw['username'] ) ? $gw['username'] : '' ) );
		$api_key    = trim( (string) ( isset( $gw['api_key'] ) ? $gw['api_key'] : '' ) );
		$sender_id  = trim( (string) ( isset( $gw['sender_id'] ) ? $gw['sender_id'] : '' ) );
		$tx_type    = (string) ( isset( $gw['transaction_type'] ) ? $gw['transaction_type'] : 'T' );
		$local      = RLM_Helpers::normalize_phone( $phone );
		$intl_phone = RLM_Helpers::phone_to_international( $phone );
		$message    = trim( (string) $message );
		$is_unicode = (bool) preg_match( '/[^\x00-\x7F]/', $message );

		// Provider: Alpha SMS (sms.net.bd)
		if ( 'alpha' === $provider ) {
			if ( '' === $api_key ) {
				return array( 'ok' => false, 'error' => __( 'Alpha SMS API key is not configured.', 'royal-lead-manager' ), 'response' => '' );
			}
			$params = array(
				'api_key' => $api_key,
				'msg'     => $message,
				'to'      => $local,
			);
			if ( '' !== $sender_id ) {
				$params['sender_id'] = $sender_id;
			}
			$url      = 'https://api.sms.net.bd/sendsms?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
			$response = wp_remote_get( $url, array( 'timeout' => 20, 'sslverify' => true ) );
			if ( is_wp_error( $response ) ) {
				return array( 'ok' => false, 'error' => $response->get_error_message(), 'response' => '' );
			}
			$body = trim( (string) wp_remote_retrieve_body( $response ) );
			$json = json_decode( $body, true );
			$ok   = ( 200 === (int) wp_remote_retrieve_response_code( $response ) ) && is_array( $json ) && isset( $json['error'] ) && 0 === (int) $json['error'];
			return array(
				'ok'       => $ok,
				'error'    => $ok ? '' : ( isset( $json['msg'] ) ? sanitize_text_field( (string) $json['msg'] ) : substr( $body, 0, 180 ) ),
				'response' => substr( $body, 0, 255 ),
			);
		}

		// Provider: MimSMS (api.mimsms.com)
		if ( 'mimsms' === $provider ) {
			if ( '' === $username || '' === $api_key ) {
				return array( 'ok' => false, 'error' => __( 'MimSMS username or API key is missing.', 'royal-lead-manager' ), 'response' => '' );
			}
			$payload = array(
				'UserName'        => $username,
				'Apikey'          => $api_key,
				'MobileNumber'    => $intl_phone,
				'CampaignId'      => 'null',
				'SenderName'      => $sender_id,
				'TransactionType' => '' !== $tx_type ? $tx_type : 'T',
				'Message'         => $message,
			);
			$response = wp_remote_post(
				'https://api.mimsms.com/api/SmsSending/SMS',
				array(
					'timeout'   => 20,
					'sslverify' => true,
					'headers'   => array(
						'Accept'       => 'application/json',
						'Content-Type' => 'application/json; charset=utf-8',
					),
					'body'      => wp_json_encode( $payload ),
				)
			);
			if ( is_wp_error( $response ) ) {
				return array( 'ok' => false, 'error' => $response->get_error_message(), 'response' => '' );
			}
			$body = trim( (string) wp_remote_retrieve_body( $response ) );
			$json = json_decode( $body, true );
			$ok   = is_array( $json ) && isset( $json['statusCode'] ) && '200' === (string) $json['statusCode'];
			return array(
				'ok'       => $ok,
				'error'    => $ok ? '' : ( isset( $json['responseResult'] ) ? sanitize_text_field( (string) $json['responseResult'] ) : substr( $body, 0, 180 ) ),
				'response' => substr( $body, 0, 255 ),
			);
		}

		// Provider: BDWebs SMS (bdwebs.com — eSMS-compatible default endpoint)
		if ( 'bdwebs' === $provider ) {
			if ( '' === $username || '' === $api_key ) {
				return array( 'ok' => false, 'error' => __( 'BDWebs SMS username or password is missing.', 'royal-lead-manager' ), 'response' => '' );
			}
			$endpoint = trim( (string) ( isset( $gw['api_url'] ) ? $gw['api_url'] : '' ) );
			if ( '' === $endpoint ) {
				$endpoint = self::BDWEBS_API_ENDPOINT;
			}
			if ( ! preg_match( '/^https?:\/\//i', $endpoint ) ) {
				return array( 'ok' => false, 'error' => __( 'BDWebs SMS API endpoint URL must start with http:// or https://.', 'royal-lead-manager' ), 'response' => '' );
			}
			$params = array(
				'username' => $username,
				'password' => $api_key,
				'sender'   => $sender_id,
				'text'     => $message,
				'to'       => $intl_phone,
			);
			if ( $is_unicode ) {
				$params['type']    = 'unicode';
				$params['unicode'] = '1';
				$params['coding']  = '2';
			}
			$response = wp_safe_remote_post(
				$endpoint,
				array(
					'timeout'   => 25,
					'sslverify' => true,
					'headers'   => array( 'Content-Type' => 'application/x-www-form-urlencoded; charset=UTF-8' ),
					'body'      => $params,
				)
			);
			if ( is_wp_error( $response ) || 405 === (int) wp_remote_retrieve_response_code( $response ) ) {
				$sep      = false !== strpos( $endpoint, '?' ) ? '&' : '?';
				$response = wp_safe_remote_get(
					$endpoint . $sep . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 ),
					array( 'timeout' => 25, 'sslverify' => true )
				);
			}
			if ( is_wp_error( $response ) ) {
				return array( 'ok' => false, 'error' => $response->get_error_message(), 'response' => '' );
			}
			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = trim( (string) wp_remote_retrieve_body( $response ) );
			$json = json_decode( $body, true );
			$ok   = self::is_bdwebs_success( $code, $body, $json );
			return array(
				'ok'       => $ok,
				'error'    => $ok ? '' : substr( wp_strip_all_tags( $body ), 0, 180 ),
				'response' => substr( $body, 0, 255 ),
			);
		}

		// Provider: GreenWeb SMS (greenweb.com.bd)
		if ( 'greenweb' === $provider ) {
			if ( '' === $api_key ) {
				return array( 'ok' => false, 'error' => __( 'GreenWeb API token is not configured.', 'royal-lead-manager' ), 'response' => '' );
			}
			$url      = 'https://api.greenweb.com.bd/api.php?' . http_build_query(
				array(
					'token'   => $api_key,
					'to'      => $local,
					'message' => $message,
				),
				'',
				'&',
				PHP_QUERY_RFC3986
			);
			$response = wp_remote_get( $url, array( 'timeout' => 20, 'sslverify' => true ) );
			if ( is_wp_error( $response ) ) {
				return array( 'ok' => false, 'error' => $response->get_error_message(), 'response' => '' );
			}
			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = trim( (string) wp_remote_retrieve_body( $response ) );
			$ok   = ( $code >= 200 && $code < 300 ) && ( 'OK' === strtoupper( $body ) || ( is_numeric( $body ) && (int) $body > 0 ) );
			return array(
				'ok'       => $ok,
				'error'    => $ok ? '' : substr( $body, 0, 180 ),
				'response' => substr( $body, 0, 255 ),
			);
		}

		// Provider: SMSQ (smsq.com.bd)
		if ( 'smsq' === $provider ) {
			if ( '' === $api_key ) {
				return array( 'ok' => false, 'error' => __( 'SMSQ API key is not configured.', 'royal-lead-manager' ), 'response' => '' );
			}
			$url      = 'https://api.smsq.com.bd/sms/send?' . http_build_query(
				array(
					'api_key'   => $api_key,
					'sender_id' => $sender_id,
					'number'    => $local,
					'message'   => $message,
				),
				'',
				'&',
				PHP_QUERY_RFC3986
			);
			$response = wp_remote_get( $url, array( 'timeout' => 20, 'sslverify' => true ) );
			if ( is_wp_error( $response ) ) {
				return array( 'ok' => false, 'error' => $response->get_error_message(), 'response' => '' );
			}
			$body = trim( (string) wp_remote_retrieve_body( $response ) );
			$json = json_decode( $body, true );
			$ok   = ( 200 === (int) wp_remote_retrieve_response_code( $response ) ) && is_array( $json ) && isset( $json['status'] ) && 'success' === strtolower( (string) $json['status'] );
			return array(
				'ok'       => $ok,
				'error'    => $ok ? '' : substr( $body, 0, 180 ),
				'response' => substr( $body, 0, 255 ),
			);
		}

		// Default: Generic HTTP API gateway with configurable parameter mapping.
		$api_url   = trim( (string) ( isset( $gw['api_url'] ) ? $gw['api_url'] : '' ) );
		$method    = strtoupper( (string) ( isset( $gw['api_method'] ) ? $gw['api_method'] : 'POST' ) );
		$format    = strtolower( (string) ( isset( $gw['body_format'] ) ? $gw['body_format'] : 'form' ) );
		$p_key     = (string) ( isset( $gw['param_api_key'] ) ? $gw['param_api_key'] : 'api_key' );
		$p_sender  = (string) ( isset( $gw['param_sender_id'] ) ? $gw['param_sender_id'] : 'senderid' );
		$p_to      = (string) ( isset( $gw['param_to'] ) ? $gw['param_to'] : 'number' );
		$p_message = (string) ( isset( $gw['param_message'] ) ? $gw['param_message'] : 'message' );
		$extra_raw = trim( (string) ( isset( $gw['extra_params'] ) ? $gw['extra_params'] : '' ) );

		if ( '' === $api_url || ! preg_match( '/^https?:\/\//i', $api_url ) ) {
			return array(
				'ok'       => false,
				'error'    => __( 'SMS Gateway URL is not configured.', 'royal-lead-manager' ),
				'response' => '',
			);
		}

		$params = array();
		if ( '' !== $p_key && '' !== $api_key ) {
			$params[ $p_key ] = $api_key;
		}
		if ( '' !== $p_sender && '' !== $sender_id ) {
			$params[ $p_sender ] = $sender_id;
		}
		$params[ $p_to ]      = $intl_phone;
		$params[ $p_message ] = $message;

		if ( '' !== $extra_raw ) {
			$decoded = json_decode( $extra_raw, true );
			if ( is_array( $decoded ) ) {
				foreach ( $decoded as $k => $v ) {
					$params[ sanitize_text_field( (string) $k ) ] = is_scalar( $v ) ? (string) $v : wp_json_encode( $v );
				}
			} else {
				$lines = preg_split( '/[\r\n&]+/', $extra_raw );
				foreach ( $lines as $line ) {
					if ( false !== strpos( $line, '=' ) ) {
						list( $ek, $ev ) = explode( '=', $line, 2 );
						$ek              = trim( $ek );
						if ( '' !== $ek ) {
							$params[ $ek ] = trim( $ev );
						}
					}
				}
			}
		}

		$req_args = array(
			'timeout'     => 20,
			'redirection' => 3,
			'sslverify'   => true,
		);

		if ( 'GET' === $method ) {
			$response = wp_remote_get( add_query_arg( $params, $api_url ), $req_args );
		} else {
			if ( 'json' === $format ) {
				$req_args['headers'] = array( 'Content-Type' => 'application/json; charset=utf-8' );
				$req_args['body']    = wp_json_encode( $params );
			} else {
				$req_args['body'] = $params;
			}
			$response = wp_remote_post( $api_url, $req_args );
		}

		if ( is_wp_error( $response ) ) {
			return array(
				'ok'       => false,
				'error'    => $response->get_error_message(),
				'response' => '',
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = trim( (string) wp_remote_retrieve_body( $response ) );

		if ( $code < 200 || $code >= 300 ) {
			return array(
				'ok'       => false,
				'error'    => sprintf(
					/* translators: 1: HTTP code, 2: response snippet */
					__( 'SMS gateway HTTP %1$d: %2$s', 'royal-lead-manager' ),
					$code,
					substr( $body, 0, 180 )
				),
				'response' => $body,
			);
		}

		$json = json_decode( $body, true );
		if ( is_array( $json ) ) {
			if ( isset( $json['status'] ) && in_array( strtolower( (string) $json['status'] ), array( 'error', 'failed', 'fail' ), true ) ) {
				return array(
					'ok'       => false,
					'error'    => isset( $json['message'] ) ? sanitize_text_field( (string) $json['message'] ) : substr( $body, 0, 180 ),
					'response' => $body,
				);
			}
			if ( isset( $json['response_code'] ) && (int) $json['response_code'] >= 400 ) {
				return array(
					'ok'       => false,
					'error'    => isset( $json['error_message'] ) ? sanitize_text_field( (string) $json['error_message'] ) : substr( $body, 0, 180 ),
					'response' => $body,
				);
			}
		}

		return array(
			'ok'       => true,
			'error'    => '',
			'response' => substr( $body, 0, 255 ),
		);
	}

	/**
	 * Determine whether a BDWebs SMS response signals success.
	 *
	 * @param int        $status_code HTTP status.
	 * @param string     $body        Raw body.
	 * @param array|null $json        Decoded JSON or null.
	 * @return bool
	 */
	private static function is_bdwebs_success( $status_code, $body, $json ) {
		if ( $status_code < 200 || $status_code >= 300 || '' === trim( $body ) ) {
			return false;
		}
		if ( is_array( $json ) ) {
			if ( array_key_exists( 'error', $json ) && ! in_array( $json['error'], array( 0, '0', false, '', null ), true ) ) {
				return false;
			}
			if ( array_key_exists( 'ErrorCode', $json ) && 0 !== (int) $json['ErrorCode'] ) {
				return false;
			}
			if ( array_key_exists( 'success', $json ) && in_array( $json['success'], array( false, 'false', 0, '0' ), true ) ) {
				return false;
			}
			if ( array_key_exists( 'status', $json ) ) {
				$sv = is_bool( $json['status'] ) ? ( $json['status'] ? 'true' : 'false' ) : strtolower( trim( (string) $json['status'] ) );
				if ( in_array( $sv, array( 'error', 'failed', 'fail', 'false', '0', 'rejected', 'invalid' ), true ) ) {
					return false;
				}
			}
			if ( array_key_exists( 'statusCode', $json ) && ! in_array( (string) $json['statusCode'], array( '200', '201', '202', '0' ), true ) ) {
				return false;
			}
			return true;
		}

		$lower    = strtolower( trim( $body ) );
		$prefixes = array( 'error', 'err:', 'failed', 'fail:', 'invalid', 'insufficient', 'unauthorized', 'forbidden', 'denied', 'missing', 'not enough', 'authentication failed', 'bad request' );
		foreach ( $prefixes as $prefix ) {
			if ( 0 === strpos( $lower, $prefix ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Query SMS gateway balance (native support for Alpha SMS, MimSMS, BDWebs, and Generic URL).
	 *
	 * @return array{ok:bool,balance:string,error:string}
	 */
	public static function check_sms_balance( $gateway_id = '' ) {
		$gw = null;
		if ( '' !== $gateway_id ) {
			$gw = RLM_Settings::get_sms_gateway( $gateway_id );
		} else {
			$active = RLM_Settings::get_sms_gateways( true );
			$gw     = ! empty( $active ) ? $active[0] : null;
		}

		if ( ! $gw ) {
			return array(
				'ok'         => false,
				'balance'    => '',
				'error'      => __( 'SMS gateway not found.', 'royal-lead-manager' ),
				'gateway_id' => $gateway_id,
			);
		}

		$gw_id    = isset( $gw['id'] ) ? (string) $gw['id'] : '';
		$provider = sanitize_key( (string) ( isset( $gw['provider'] ) ? $gw['provider'] : 'generic' ) );
		$username = trim( (string) ( isset( $gw['username'] ) ? $gw['username'] : '' ) );
		$api_key  = trim( (string) ( isset( $gw['api_key'] ) ? $gw['api_key'] : '' ) );
		$bal_url  = trim( (string) ( isset( $gw['balance_url'] ) ? $gw['balance_url'] : '' ) );
		$p_key    = (string) ( isset( $gw['param_api_key'] ) ? $gw['param_api_key'] : 'api_key' );

		if ( 'alpha' === $provider ) {
			if ( '' === $api_key ) {
				return array( 'ok' => false, 'balance' => '', 'error' => __( 'Alpha SMS API key is not configured.', 'royal-lead-manager' ), 'gateway_id' => $gw_id );
			}
			$alpha_bal_url = 'https://api.sms.net.bd/user/balance/?' . http_build_query( array( 'api_key' => $api_key ), '', '&', PHP_QUERY_RFC3986 );
			$response      = wp_remote_get( $alpha_bal_url, array( 'timeout' => 15, 'sslverify' => true ) );
			if ( is_wp_error( $response ) ) {
				return array( 'ok' => false, 'balance' => '', 'error' => $response->get_error_message(), 'gateway_id' => $gw_id );
			}
			$json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
			if ( is_array( $json ) && isset( $json['error'] ) && 0 === (int) $json['error'] && isset( $json['data']['balance'] ) ) {
				$bal = self::format_balance_value( $json['data']['balance'] );
				RLM_Settings::update_sms_gateway_balance( $gw_id, $bal );
				return array( 'ok' => true, 'balance' => $bal, 'error' => '', 'gateway_id' => $gw_id );
			}
			return array( 'ok' => false, 'balance' => '', 'error' => __( 'Could not read Alpha SMS balance.', 'royal-lead-manager' ), 'gateway_id' => $gw_id );
		}

		if ( 'mimsms' === $provider ) {
			if ( '' === $username || '' === $api_key ) {
				return array( 'ok' => false, 'balance' => '', 'error' => __( 'MimSMS username or API key is missing.', 'royal-lead-manager' ), 'gateway_id' => $gw_id );
			}
			$response = wp_remote_post(
				'https://api.mimsms.com/api/SmsSending/balanceCheck',
				array(
					'timeout'   => 15,
					'sslverify' => true,
					'headers'   => array(
						'Accept'       => 'application/json',
						'Content-Type' => 'application/json; charset=utf-8',
					),
					'body'      => wp_json_encode(
						array(
							'UserName' => $username,
							'Apikey'   => $api_key,
						)
					),
				)
			);
			if ( is_wp_error( $response ) ) {
				return array( 'ok' => false, 'balance' => '', 'error' => $response->get_error_message(), 'gateway_id' => $gw_id );
			}
			$json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
			if ( is_array( $json ) && isset( $json['statusCode'] ) && '200' === (string) $json['statusCode'] ) {
				$bal = self::format_balance_value( isset( $json['responseResult'] ) ? $json['responseResult'] : '0' );
				RLM_Settings::update_sms_gateway_balance( $gw_id, $bal );
				return array( 'ok' => true, 'balance' => $bal, 'error' => '', 'gateway_id' => $gw_id );
			}
			return array( 'ok' => false, 'balance' => '', 'error' => __( 'Could not read MimSMS balance.', 'royal-lead-manager' ), 'gateway_id' => $gw_id );
		}

		if ( 'bdwebs' === $provider ) {
			if ( '' === $username || '' === $api_key ) {
				return array( 'ok' => false, 'balance' => '', 'error' => __( 'BDWebs SMS username or password is missing.', 'royal-lead-manager' ), 'gateway_id' => $gw_id );
			}
			if ( '' === $bal_url ) {
				$bal_url = self::BDWEBS_BALANCE_ENDPOINT;
			}
			if ( ! preg_match( '/^https?:\/\//i', $bal_url ) ) {
				return array( 'ok' => false, 'balance' => '', 'error' => __( 'BDWebs SMS Balance Check URL must start with http:// or https://.', 'royal-lead-manager' ), 'gateway_id' => $gw_id );
			}
			$sep      = false !== strpos( $bal_url, '?' ) ? '&' : '?';
			$req_url  = $bal_url . $sep . http_build_query(
				array(
					'username' => $username,
					'password' => $api_key,
				),
				'',
				'&',
				PHP_QUERY_RFC3986
			);
			$response = wp_safe_remote_get(
				$req_url,
				array( 'timeout' => 20, 'sslverify' => true )
			);
			if ( is_wp_error( $response ) ) {
				return array( 'ok' => false, 'balance' => '', 'error' => $response->get_error_message(), 'gateway_id' => $gw_id );
			}
			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = trim( (string) wp_remote_retrieve_body( $response ) );
			if ( $code < 200 || $code >= 300 || '' === $body ) {
				return array(
					'ok'         => false,
					'balance'    => '',
					'error'      => '' !== $body
						? substr( wp_strip_all_tags( $body ), 0, 140 )
						: sprintf(
							/* translators: %d: HTTP status code */
							__( 'BDWebs SMS balance check returned HTTP %d.', 'royal-lead-manager' ),
							$code
						),
					'gateway_id' => $gw_id,
				);
			}
			$json = json_decode( $body, true );
			if ( is_array( $json ) ) {
				$candidates = array(
					isset( $json['balance'] ) ? $json['balance'] : null,
					isset( $json['credit'] ) ? $json['credit'] : null,
					isset( $json['Credits'] ) ? $json['Credits'] : null,
					isset( $json['credits'] ) ? $json['credits'] : null,
					isset( $json['Data'][0]['Credits'] ) ? $json['Data'][0]['Credits'] : null,
					isset( $json['data']['balance'] ) ? $json['data']['balance'] : null,
					isset( $json['data']['credit'] ) ? $json['data']['credit'] : null,
				);
				foreach ( $candidates as $candidate ) {
					if ( null !== $candidate && '' !== trim( (string) $candidate ) ) {
						$bal = self::format_balance_value( $candidate );
						RLM_Settings::update_sms_gateway_balance( $gw_id, $bal );
						return array( 'ok' => true, 'balance' => $bal, 'error' => '', 'gateway_id' => $gw_id );
					}
				}
				return array( 'ok' => false, 'balance' => '', 'error' => __( 'Could not read BDWebs SMS balance.', 'royal-lead-manager' ), 'gateway_id' => $gw_id );
			}
			if ( ! preg_match( '/error|invalid|failed|unauthorized|forbidden|denied/i', $body ) ) {
				$bal = self::format_balance_value( substr( wp_strip_all_tags( $body ), 0, 120 ) );
				RLM_Settings::update_sms_gateway_balance( $gw_id, $bal );
				return array( 'ok' => true, 'balance' => $bal, 'error' => '', 'gateway_id' => $gw_id );
			}
			return array( 'ok' => false, 'balance' => '', 'error' => substr( wp_strip_all_tags( $body ), 0, 140 ), 'gateway_id' => $gw_id );
		}

		// Generic balance URL fallback.
		if ( '' === $bal_url || ! preg_match( '/^https?:\/\//i', $bal_url ) ) {
			return array(
				'ok'         => false,
				'balance'    => '',
				'error'      => __( 'SMS balance check URL is not configured for this gateway.', 'royal-lead-manager' ),
				'gateway_id' => $gw_id,
			);
		}

		$url = $bal_url;
		if ( '' !== $api_key && '' !== $p_key && false === strpos( $url, $p_key . '=' ) ) {
			$sep = false !== strpos( $url, '?' ) ? '&' : '?';
			$url = $url . $sep . rawurlencode( $p_key ) . '=' . rawurlencode( $api_key );
		}

		$response = wp_safe_remote_get( $url, array( 'timeout' => 15, 'sslverify' => true ) );
		if ( is_wp_error( $response ) ) {
			return array( 'ok' => false, 'balance' => '', 'error' => $response->get_error_message(), 'gateway_id' => $gw_id );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = trim( (string) wp_remote_retrieve_body( $response ) );

		if ( $code < 200 || $code >= 300 ) {
			return array( 'ok' => false, 'balance' => '', 'error' => sprintf( 'HTTP %d: %s', $code, substr( $body, 0, 140 ) ), 'gateway_id' => $gw_id );
		}

		$bal = self::format_balance_value( substr( wp_strip_all_tags( $body ), 0, 200 ) );
		RLM_Settings::update_sms_gateway_balance( $gw_id, $bal );

		return array(
			'ok'         => true,
			'balance'    => $bal,
			'error'      => '',
			'gateway_id' => $gw_id,
		);
	}
}
