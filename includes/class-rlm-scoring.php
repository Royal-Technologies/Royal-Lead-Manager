<?php
/**
 * Lead scoring engine (0-100). Higher scores indicate warmer, more engaged leads.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Scoring {

	/**
	 * Base points granted for each pipeline status.
	 *
	 * @return array<string,int>
	 */
	public static function status_points() {
		$points = array(
			'new'           => 0,
			'batch_given'   => 5,
			'contacted'     => 10,
			'replied'       => 30,
			'demo_booked'   => 50,
			'proposal_sent' => 65,
			'client'        => 100,
			'excluded'      => 0,
			'opted_out'     => 0,
		);

		/**
		 * Filter the points granted for each pipeline status.
		 *
		 * @param array<string,int> $points Status => points.
		 */
		return apply_filters( 'rlm_score_status_points', $points );
	}

	/**
	 * Calculate a score for a lead row using pre-counted activity totals.
	 *
	 * @param array $lead     Lead row.
	 * @param array $activity Counts keyed by activity type.
	 * @return int 0-100.
	 */
	public static function calculate( $lead, $activity = array() ) {
		if ( ! empty( $lead['opt_out'] ) || in_array( isset( $lead['status'] ) ? $lead['status'] : '', array( 'excluded', 'opted_out' ), true ) ) {
			return 0;
		}

		$status_points = self::status_points();
		$status        = isset( $lead['status'] ) ? (string) $lead['status'] : 'new';
		$score         = isset( $status_points[ $status ] ) ? (int) $status_points[ $status ] : 5;

		if ( ! empty( $lead['email'] ) ) {
			$score += 8;
		}
		if ( ! empty( $lead['website'] ) ) {
			$score += 4;
		}
		if ( ! empty( $lead['facebook'] ) ) {
			$score += 2;
		}
		if ( ! empty( $lead['product'] ) ) {
			$score += 4;
		}
		if ( ! empty( $lead['next_followup'] ) ) {
			$score += 3;
		}

		$wa = isset( $lead['whatsapp_status'] ) ? (string) $lead['whatsapp_status'] : 'unknown';
		if ( 'yes' === $wa ) {
			$score += 8;
		} elseif ( 'no' === $wa ) {
			$score -= 8;
		}

		$calls = isset( $activity['call'] ) ? (int) $activity['call'] : 0;
		$demos = isset( $activity['demo'] ) ? (int) $activity['demo'] : 0;
		$sent  = ( isset( $activity['message_sent'] ) ? (int) $activity['message_sent'] : 0 )
			+ ( isset( $activity['email_sent'] ) ? (int) $activity['email_sent'] : 0 )
			+ ( isset( $activity['sms_sent'] ) ? (int) $activity['sms_sent'] : 0 );

		$score += min( 12, $calls * 4 );
		$score += min( 10, $demos * 5 );
		$score += min( 5, $sent );

		if ( ! empty( $activity['form_submit'] ) ) {
			// Inbound interest (the lead reached out to us) is a strong buying signal.
			$score += 12;
		}
		if ( ! empty( $activity['order'] ) ) {
			$score += 10;
		}

		/**
		 * Filter the final calculated lead score before clamping.
		 *
		 * @param int   $score    Raw score.
		 * @param array $lead     Lead row.
		 * @param array $activity Activity counts by type.
		 */
		$score = (int) apply_filters( 'rlm_lead_score', $score, $lead, $activity );

		return max( 0, min( 100, $score ) );
	}

	/**
	 * Count activities by type for a lead.
	 *
	 * @param int $lead_id Lead ID.
	 * @return array<string,int>
	 */
	public static function activity_counts( $lead_id ) {
		global $wpdb;
		$table = RLM_DB::table( 'activities' );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT type, COUNT(*) AS cnt FROM {$table} WHERE lead_id = %d GROUP BY type", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				absint( $lead_id )
			),
			ARRAY_A
		);
		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[ $row['type'] ] = (int) $row['cnt'];
		}
		return $out;
	}

	/**
	 * Recalculate and persist the score for a single lead.
	 *
	 * @param int $lead_id Lead ID.
	 * @return int|false New score or false when the lead does not exist.
	 */
	public static function recalculate( $lead_id ) {
		global $wpdb;

		$lead = RLM_Leads::get( $lead_id );
		if ( ! $lead ) {
			return false;
		}

		$score = self::calculate( $lead, self::activity_counts( $lead_id ) );
		if ( (int) $lead['score'] !== $score ) {
			$wpdb->update(
				RLM_DB::table( 'leads' ),
				array( 'score' => $score ),
				array( 'id' => absint( $lead_id ) ),
				array( '%d' ),
				array( '%d' )
			);
		}
		return $score;
	}

	/**
	 * Recalculate scores for a chunk of leads (used after upgrades). Returns the next offset or -1 when done.
	 *
	 * @param int $offset Row offset.
	 * @param int $limit  Chunk size.
	 * @return int
	 */
	public static function recalculate_chunk( $offset = 0, $limit = 200 ) {
		global $wpdb;
		$table = RLM_DB::table( 'leads' );
		$ids   = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT id FROM {$table} ORDER BY id ASC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				max( 1, absint( $limit ) ),
				max( 0, absint( $offset ) )
			)
		);
		foreach ( (array) $ids as $id ) {
			self::recalculate( (int) $id );
		}
		return count( (array) $ids ) < $limit ? -1 : $offset + $limit;
	}

	/**
	 * Map a score to a temperature bucket.
	 *
	 * @param int $score Score 0-100.
	 * @return array{key:string,label:string}
	 */
	public static function bucket( $score ) {
		$score = (int) $score;
		if ( $score >= 60 ) {
			return array(
				'key'   => 'hot',
				'label' => __( 'Hot', 'royal-lead-manager' ),
			);
		}
		if ( $score >= 30 ) {
			return array(
				'key'   => 'warm',
				'label' => __( 'Warm', 'royal-lead-manager' ),
			);
		}
		return array(
			'key'   => 'cold',
			'label' => __( 'Cold', 'royal-lead-manager' ),
		);
	}
}
