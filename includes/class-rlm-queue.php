<?php
/**
 * Campaign queue processor with hourly throttling and automatic bounce exclusion.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Queue {

	const MAX_FAILURES_BEFORE_EXCLUDE = 3;

	/**
	 * Register custom 5-minute WP-Cron schedule.
	 *
	 * @param array $schedules Existing WP cron schedules.
	 * @return array
	 */
	public static function register_cron_schedules( $schedules ) {
		if ( ! isset( $schedules['rlm_five_minutes'] ) ) {
			$schedules['rlm_five_minutes'] = array(
				'interval' => 300,
				'display'  => __( 'Every 5 Minutes (Royal Lead Manager)', 'royal-lead-manager' ),
			);
		}
		return $schedules;
	}

	/**
	 * Insert one message item into the campaign queue.
	 *
	 * @param int    $campaign_id Campaign ID.
	 * @param int    $lead_id     Lead ID.
	 * @param string $channel     'email' or 'sms'.
	 * @param array  $payload     JSON-serializable message payload.
	 * @return int|false Inserted queue row ID.
	 */
	public static function enqueue( $campaign_id, $lead_id, $channel, $payload ) {
		global $wpdb;

		$ok = $wpdb->insert(
			RLM_DB::table( 'queue' ),
			array(
				'campaign_id' => absint( $campaign_id ),
				'lead_id'     => absint( $lead_id ),
				'channel'     => sanitize_key( $channel ),
				'payload'     => wp_json_encode( $payload ),
				'status'      => 'pending',
				'attempts'    => 0,
				'sent_at'     => null,
				'error'       => '',
			),
			array( '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%s' )
		);

		return $ok ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Count items sent for a campaign in the trailing 60 minutes.
	 *
	 * @param int $campaign_id Campaign ID.
	 * @return int
	 */
	public static function sent_last_hour( $campaign_id ) {
		global $wpdb;
		$table  = RLM_DB::table( 'queue' );
		$cutoff = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 3600 );

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE campaign_id = %d AND status = 'sent' AND sent_at >= %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				absint( $campaign_id ),
				$cutoff
			)
		);
	}

	/**
	 * Fetch recent queue entries for a campaign.
	 *
	 * @param int $campaign_id Campaign ID.
	 * @param int $limit       Max rows.
	 * @return array[]
	 */
	public static function get_campaign_items( $campaign_id, $limit = 100 ) {
		global $wpdb;
		$q_tbl = RLM_DB::table( 'queue' );
		$l_tbl = RLM_DB::table( 'leads' );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT q.*, l.name AS lead_name, l.phone AS lead_phone, l.email AS lead_email
				 FROM {$q_tbl} q
				 LEFT JOIN {$l_tbl} l ON l.id = q.lead_id
				 WHERE q.campaign_id = %d
				 ORDER BY q.id DESC
				 LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				absint( $campaign_id ),
				max( 1, min( 500, absint( $limit ) ) )
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Calculate how many items can be dispatched right now for a campaign respecting throttle.
	 *
	 * @param int $campaign_id       Campaign ID.
	 * @param int $throttle_per_hour Configured hourly limit.
	 * @param int $hard_batch_cap    Max per single cron tick so PHP never times out.
	 * @return int
	 */
	public static function allowed_batch_size( $campaign_id, $throttle_per_hour, $hard_batch_cap = 20 ) {
		$throttle_per_hour = max( 1, (int) $throttle_per_hour );
		$sent_recently     = self::sent_last_hour( $campaign_id );
		$remaining         = $throttle_per_hour - $sent_recently;
		if ( $remaining <= 0 ) {
			return 0;
		}
		return min( $remaining, max( 1, (int) $hard_batch_cap ) );
	}

	/**
	 * Process due items across all running/scheduled campaigns (WP-Cron entry point).
	 * Uses a transient lock to prevent overlapping runs.
	 *
	 * @param int $max_per_campaign Max sends per campaign in this tick.
	 * @return array{processed:int,sent:int,failed:int,skipped:int}
	 */
	public static function process_due_items( $max_per_campaign = 20 ) {
		$summary = array(
			'processed' => 0,
			'sent'      => 0,
			'failed'    => 0,
			'skipped'   => 0,
		);

		if ( get_transient( 'rlm_queue_lock' ) ) {
			return $summary;
		}
		set_transient( 'rlm_queue_lock', 1, 240 );

		try {
			global $wpdb;
			$camp_tbl  = RLM_DB::table( 'campaigns' );
			$queue_tbl = RLM_DB::table( 'queue' );
			$now       = RLM_Helpers::now();

			$campaigns = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$camp_tbl} WHERE status IN ('running', 'scheduled') AND (scheduled_at IS NULL OR scheduled_at <= %s) ORDER BY id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$now
				),
				ARRAY_A
			);

			if ( empty( $campaigns ) ) {
				delete_transient( 'rlm_queue_lock' );
				return $summary;
			}

			foreach ( $campaigns as $campaign ) {
				$campaign_id = (int) $campaign['id'];
				$channel     = $campaign['channel'];

				// Respect global feature toggles.
				if ( 'email' === $channel && ! RLM_Campaigns::is_email_enabled() ) {
					continue;
				}
				if ( 'sms' === $channel && ! RLM_Campaigns::is_sms_enabled() ) {
					continue;
				}

				if ( 'scheduled' === $campaign['status'] ) {
					RLM_Campaigns::set_status( $campaign_id, 'running' );
				}

				$allowed = self::allowed_batch_size( $campaign_id, (int) $campaign['throttle_per_hour'], $max_per_campaign );
				if ( $allowed <= 0 ) {
					continue;
				}

				$items = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT * FROM {$queue_tbl} WHERE campaign_id = %d AND status = 'pending' ORDER BY id ASC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$campaign_id,
						$allowed
					),
					ARRAY_A
				);

				if ( empty( $items ) ) {
					RLM_Campaigns::sync_counters( $campaign_id );
					continue;
				}

				foreach ( $items as $item ) {
					$result = self::dispatch_item( $item );
					$summary['processed']++;
					if ( 'sent' === $result ) {
						$summary['sent']++;
					} elseif ( 'failed' === $result ) {
						$summary['failed']++;
					} else {
						$summary['skipped']++;
					}
				}

				RLM_Campaigns::sync_counters( $campaign_id );
			}
		} finally {
			delete_transient( 'rlm_queue_lock' );
		}

		return $summary;
	}

	/**
	 * Send a single queue item and update its status, lead activity, and bounce counters.
	 *
	 * @param array $item Queue row.
	 * @return string 'sent', 'failed', or 'skipped'.
	 */
	private static function dispatch_item( $item ) {
		global $wpdb;

		$queue_tbl   = RLM_DB::table( 'queue' );
		$queue_id    = (int) $item['id'];
		$campaign_id = (int) $item['campaign_id'];
		$lead_id     = (int) $item['lead_id'];
		$channel     = $item['channel'];
		$attempts    = (int) $item['attempts'] + 1;
		$now         = RLM_Helpers::now();

		$lead = RLM_Leads::get( $lead_id );
		if ( ! $lead || ! empty( $lead['opt_out'] ) || in_array( $lead['status'], array( 'excluded', 'opted_out' ), true ) ) {
			$wpdb->update(
				$queue_tbl,
				array(
					'status'   => 'failed',
					'attempts' => $attempts,
					'sent_at'  => $now,
					'error'    => __( 'Skipped: lead is deleted, opted out, or excluded.', 'royal-lead-manager' ),
				),
				array( 'id' => $queue_id ),
				array( '%s', '%d', '%s', '%s' ),
				array( '%d' )
			);
			return 'skipped';
		}

		$payload = json_decode( (string) $item['payload'], true );
		if ( ! is_array( $payload ) ) {
			$payload = array();
		}

		if ( 'email' === $channel ) {
			$to      = isset( $payload['to'] ) ? $payload['to'] : $lead['email'];
			$subject = isset( $payload['subject'] ) ? $payload['subject'] : '';
			$body    = isset( $payload['body'] ) ? $payload['body'] : '';
			$res     = RLM_Campaigns::send_email( $to, $subject, $body, $lead_id, $campaign_id );
		} else {
			$phone      = isset( $payload['to'] ) ? trim( (string) $payload['to'] ) : trim( (string) $lead['phone'] );
			$normalized = RLM_Helpers::normalize_phone( $phone );
			if ( '' === $phone || '' === $normalized ) {
				$wpdb->update(
					$queue_tbl,
					array(
						'status'   => 'skipped',
						'attempts' => $attempts,
						'sent_at'  => $now,
						'error'    => __( 'Skipped: lead has no phone number.', 'royal-lead-manager' ),
					),
					array( 'id' => $queue_id ),
					array( '%s', '%d', '%s', '%s' ),
					array( '%d' )
				);
				return 'skipped';
			}
			if ( ! RLM_Helpers::is_valid_bd_phone( $normalized ) ) {
				$wpdb->update(
					$queue_tbl,
					array(
						'status'   => 'skipped',
						'attempts' => $attempts,
						'sent_at'  => $now,
						'error'    => __( 'Skipped: only Bangladeshi mobile numbers (01XXXXXXXXX) are supported for SMS.', 'royal-lead-manager' ),
					),
					array( 'id' => $queue_id ),
					array( '%s', '%d', '%s', '%s' ),
					array( '%d' )
				);
				return 'skipped';
			}
			$body = isset( $payload['body'] ) ? $payload['body'] : '';
			$res  = RLM_Campaigns::send_sms_via_gateway( $normalized, $body );
			if ( ! empty( $res['skipped'] ) ) {
				$wpdb->update(
					$queue_tbl,
					array(
						'status'   => 'skipped',
						'attempts' => $attempts,
						'sent_at'  => $now,
						'error'    => isset( $res['error'] ) ? sanitize_text_field( (string) $res['error'] ) : __( 'Skipped: lead has no phone number.', 'royal-lead-manager' ),
					),
					array( 'id' => $queue_id ),
					array( '%s', '%d', '%s', '%s' ),
					array( '%d' )
				);
				return 'skipped';
			}
			if ( ! empty( $res['response'] ) ) {
				$payload['gateway_response'] = $res['response'];
			}

			$sms_meta  = RLM_Helpers::calculate_sms_parts( $body );
			$sms_parts = isset( $payload['parts'] ) ? max( 1, (int) $payload['parts'] ) : max( 1, (int) $sms_meta['parts'] );

			RLM_Campaigns::log_sms(
				array(
					'lead_id'      => $lead_id,
					'phone'        => $normalized,
					'category'     => sprintf( 'campaign:%d', $campaign_id ),
					'message'      => $body,
					'parts'        => $sms_parts,
					'status'       => ! empty( $res['ok'] ) ? 'sent' : 'failed',
					'gateway_name' => isset( $res['gateway_name'] ) ? (string) $res['gateway_name'] : '',
					'gateway_id'   => isset( $res['gateway_id'] ) ? (string) $res['gateway_id'] : '',
					'error'        => empty( $res['ok'] ) ? ( isset( $res['error'] ) ? (string) $res['error'] : __( 'Send failed.', 'royal-lead-manager' ) ) : '',
					'source'       => 'campaign',
				)
			);
		}

		if ( ! empty( $res['ok'] ) ) {
			$wpdb->update(
				$queue_tbl,
				array(
					'status'   => 'sent',
					'attempts' => $attempts,
					'sent_at'  => $now,
					'payload'  => wp_json_encode( $payload ),
					'error'    => '',
				),
				array( 'id' => $queue_id ),
				array( '%s', '%d', '%s', '%s', '%s' ),
				array( '%d' )
			);

			RLM_Leads::add_activity(
				$lead_id,
				'email' === $channel ? 'email_sent' : 'sms_sent',
				sprintf(
					/* translators: 1: channel, 2: campaign ID */
					__( 'Campaign %1$s sent (Campaign #%2$d).', 'royal-lead-manager' ),
					strtoupper( $channel ),
					$campaign_id
				),
				0
			);
			return 'sent';
		}

		$error_msg = isset( $res['error'] ) ? sanitize_text_field( (string) $res['error'] ) : __( 'Send failed.', 'royal-lead-manager' );

		$wpdb->update(
			$queue_tbl,
			array(
				'status'   => 'failed',
				'attempts' => $attempts,
				'sent_at'  => $now,
				'payload'  => wp_json_encode( $payload ),
				'error'    => $error_msg,
			),
			array( 'id' => $queue_id ),
			array( '%s', '%d', '%s', '%s', '%s' ),
			array( '%d' )
		);

		self::check_auto_exclude( $lead_id );
		return 'failed';
	}

	/**
	 * Re-queue failed items for a campaign so WP-Cron retries sending them.
	 *
	 * @param int $campaign_id Campaign ID.
	 * @return int Number of queue rows reset to pending.
	 */
	public static function retry_failed( $campaign_id ) {
		global $wpdb;
		$campaign_id = absint( $campaign_id );
		if ( ! $campaign_id ) {
			return 0;
		}
		$table   = RLM_DB::table( 'queue' );
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET status = 'pending', error = '', sent_at = NULL WHERE campaign_id = %d AND status = 'failed' AND attempts < %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$campaign_id,
				self::MAX_FAILURES_BEFORE_EXCLUDE
			)
		);
		if ( $updated > 0 ) {
			RLM_Campaigns::set_status( $campaign_id, 'running' );
			RLM_Campaigns::sync_counters( $campaign_id );
		}
		return (int) $updated;
	}

	/**
	 * Auto-exclude a lead once it reaches 3 failed/bounced queue sends.
	 *
	 * @param int $lead_id Lead ID.
	 */
	public static function check_auto_exclude( $lead_id ) {
		global $wpdb;
		$lead_id   = absint( $lead_id );
		$queue_tbl = RLM_DB::table( 'queue' );

		$failures = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$queue_tbl} WHERE lead_id = %d AND status IN ('failed', 'bounced')", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$lead_id
			)
		);

		if ( $failures >= self::MAX_FAILURES_BEFORE_EXCLUDE ) {
			$lead = RLM_Leads::get( $lead_id );
			if ( $lead && 'excluded' !== $lead['status'] ) {
				RLM_Leads::update( $lead_id, array( 'status' => 'excluded' ) );
				RLM_Leads::add_activity(
					$lead_id,
					'status_change',
					sprintf(
						/* translators: %d: failure count */
						__( 'Auto-excluded from future campaigns after %d delivery failures.', 'royal-lead-manager' ),
						$failures
					),
					0
				);
			}
		}
	}
}
