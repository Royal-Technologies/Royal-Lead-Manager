<?php
/**
 * Daily WhatsApp batch picker and quick-action handler.
 * Guarantees that batch leads transition out of "new" into "batch_given"
 * so they never repeat in any future batch.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Batch {

	const ACTIVE_OPTION = 'rlm_active_batch';

	/**
	 * Pick the next N leads with status='new' respecting product priority order.
	 * Transitions picked leads to status='batch_given' immediately so they never repeat.
	 *
	 * @param int    $count          Number of leads to pick.
	 * @param string $product_filter Optional single product filter.
	 * @param bool   $persist_active Whether to save as today's active admin UI batch.
	 * @return array[] Array of batch card items.
	 */
	public static function generate_batch( $count = 0, $product_filter = '', $persist_active = true ) {
		global $wpdb;

		if ( $count <= 0 ) {
			$count = (int) RLM_Settings::get( 'default_batch_size', 20 );
		}
		$count = max( 1, min( 200, $count ) );

		$table  = RLM_DB::table( 'leads' );
		$where  = array( "status = 'new'", 'opt_out = 0', RLM_Leads::batch_eligible_sql() );
		$params = array();

		if ( '' !== trim( (string) $product_filter ) ) {
			$where[]  = 'product = %s';
			$params[] = sanitize_text_field( $product_filter );
		}

		$where_sql = implode( ' AND ', $where );

		// Build product priority ORDER BY using safe CASE WHEN with prepared values.
		$priority_list = RLM_Settings::get_product_priority();
		if ( ! empty( $priority_list ) ) {
			$case_parts = array();
			$case_args  = array();
			foreach ( $priority_list as $idx => $prod ) {
				$case_parts[] = 'WHEN product = %s THEN ' . (int) $idx;
				$case_args[]  = $prod;
			}
			$order_sql = 'CASE ' . implode( ' ', $case_parts ) . ' ELSE 9999 END ASC, id ASC';
			$params    = array_merge( $params, $case_args, array( $count ) );
		} else {
			$order_sql = 'id ASC';
			$params[]  = $count;
		}

		$sql   = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$order_sql} LIMIT %d"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$leads = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $leads ) ) {
			return array();
		}

		// Secondary safety guard: strictly keep Bangladeshi mobile leads that are not web_form or non-BD country.
		$leads = array_values(
			array_filter(
				$leads,
				function ( $row ) {
					$normalized = RLM_Helpers::normalize_phone( isset( $row['phone'] ) ? $row['phone'] : '' );
					if ( ! RLM_Helpers::is_valid_bd_phone( $normalized ) ) {
						return false;
					}
					if ( isset( $row['outreach_channel'] ) && 'web_form' === $row['outreach_channel'] ) {
						return false;
					}
					if ( ! RLM_Helpers::is_bangladesh_country( isset( $row['country'] ) ? $row['country'] : '' ) ) {
						return false;
					}
					return true;
				}
			)
		);

		if ( empty( $leads ) ) {
			return array();
		}

		$templates = RLM_Templates::rotate_for_batch( 'whatsapp', count( $leads ) );
		$now       = RLM_Helpers::now();
		$items     = array();
		$state     = array();

		foreach ( $leads as $i => $lead ) {
			$lead_id = (int) $lead['id'];
			$tpl     = isset( $templates[ $i ] ) ? $templates[ $i ] : array();
			$tpl_id  = isset( $tpl['id'] ) ? (int) $tpl['id'] : 0;
			$body    = isset( $tpl['body'] ) ? RLM_Templates::render( $tpl['body'], $lead ) : '';
			$wa_url  = RLM_Helpers::build_whatsapp_url( $lead['phone'], $body );

			// Transition immediately to batch_given so this lead can never repeat in another batch.
			$wpdb->update(
				$table,
				array(
					'status'     => 'batch_given',
					'updated_at' => $now,
				),
				array( 'id' => $lead_id ),
				array( '%s', '%s' ),
				array( '%d' )
			);

			RLM_Leads::add_activity(
				$lead_id,
				'status_change',
				__( 'Assigned to daily WhatsApp batch (status set to Batch Given).', 'royal-lead-manager' )
			);

			$lead['status'] = 'batch_given';

			$items[] = array(
				'lead'          => $lead,
				'template_id'   => $tpl_id,
				'template_name' => isset( $tpl['name'] ) ? $tpl['name'] : '',
				'message'       => $body,
				'whatsapp_url'  => $wa_url,
				'batch_action'  => 'pending',
			);

			$state[] = array(
				'lead_id'       => $lead_id,
				'template_id'   => $tpl_id,
				'template_name' => isset( $tpl['name'] ) ? $tpl['name'] : '',
				'message'       => $body,
				'action'        => 'pending',
			);
		}

		if ( $persist_active ) {
			update_option(
				self::ACTIVE_OPTION,
				array(
					'date'  => RLM_Helpers::today(),
					'items' => $state,
				),
				false
			);
		}

		return $items;
	}

	/**
	 * Report new, opted-in leads excluded from daily batch picking (no phone, international phone,
	 * web_form channel, or non-Bangladesh country) so API responses can explain skipped items.
	 *
	 * @param string $product_filter Optional single product filter.
	 * @param int    $limit          Max items returned in detail array.
	 * @return array{total:int,items:array[]}
	 */
	public static function get_excluded_candidates( $product_filter = '', $limit = 200 ) {
		global $wpdb;

		$table  = RLM_DB::table( 'leads' );
		$where  = array( "status = 'new'", 'opt_out = 0', RLM_Leads::intl_webform_sql() );
		$params = array();

		if ( '' !== trim( (string) $product_filter ) ) {
			$where[]  = 'product = %s';
			$params[] = sanitize_text_field( $product_filter );
		}

		$where_sql = implode( ' AND ', $where );
		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total     = empty( $params )
			? (int) $wpdb->get_var( $count_sql ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			: (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		if ( 0 === $total || $limit <= 0 ) {
			return array(
				'total' => $total,
				'items' => array(),
			);
		}

		$list_params = array_merge( $params, array( absint( $limit ) ) );
		$sql         = "SELECT id, name, phone, country, outreach_channel FROM {$table} WHERE {$where_sql} ORDER BY id ASC LIMIT %d"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows        = $wpdb->get_results( $wpdb->prepare( $sql, $list_params ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		$items = array();
		foreach ( (array) $rows as $row ) {
			$raw_phone = isset( $row['phone'] ) ? trim( (string) $row['phone'] ) : '';
			$channel   = isset( $row['outreach_channel'] ) ? (string) $row['outreach_channel'] : '';
			$country   = isset( $row['country'] ) ? (string) $row['country'] : '';

			if ( '' === $raw_phone ) {
				$reason_code = 'no_phone';
				$reason_text = __( 'Lead has no phone number.', 'royal-lead-manager' );
			} elseif ( 'web_form' === $channel ) {
				$reason_code = 'web_form_channel';
				$reason_text = __( 'Web-form leads are excluded from daily WhatsApp batches.', 'royal-lead-manager' );
			} elseif ( ! RLM_Helpers::is_bangladesh_country( $country ) ) {
				$reason_code = 'non_bd_country';
				$reason_text = __( 'International leads are excluded from daily WhatsApp batches.', 'royal-lead-manager' );
			} else {
				$reason_code = 'international_phone';
				$reason_text = __( 'Non-Bangladeshi phone numbers are excluded from daily WhatsApp batches.', 'royal-lead-manager' );
			}

			$items[] = array(
				'lead_id'          => (int) $row['id'],
				'name'             => (string) $row['name'],
				'phone'            => '' !== $raw_phone ? $raw_phone : null,
				'country'          => $country,
				'outreach_channel' => $channel,
				'status'           => 'skipped',
				'error'            => $reason_code,
				'reason'           => $reason_text,
			);
		}

		return array(
			'total' => $total,
			'items' => $items,
		);
	}

	/**
	 * Load the currently persisted batch for Today's Batch screen.
	 * Does not automatically consume new leads unless explicitly requested.
	 *
	 * @return array{date:string,items:array[]}
	 */
	public static function get_active_batch() {
		$saved = get_option( self::ACTIVE_OPTION, array() );
		if ( ! is_array( $saved ) || empty( $saved['items'] ) ) {
			return array(
				'date'  => RLM_Helpers::today(),
				'items' => array(),
			);
		}

		$hydrated = array();
		foreach ( $saved['items'] as $entry ) {
			$lead = RLM_Leads::get( absint( $entry['lead_id'] ) );
			if ( ! $lead ) {
				continue;
			}
			$msg        = isset( $entry['message'] ) ? (string) $entry['message'] : '';
			$lead_phone = isset( $lead['phone'] ) ? trim( (string) $lead['phone'] ) : '';
			$hydrated[] = array(
				'lead'          => $lead,
				'template_id'   => isset( $entry['template_id'] ) ? absint( $entry['template_id'] ) : 0,
				'template_name' => isset( $entry['template_name'] ) ? (string) $entry['template_name'] : '',
				'message'       => $msg,
				'whatsapp_url'  => '' !== $lead_phone ? RLM_Helpers::build_whatsapp_url( $lead_phone, $msg ) : '',
				'batch_action'  => isset( $entry['action'] ) ? (string) $entry['action'] : 'pending',
			);
		}

		return array(
			'date'  => isset( $saved['date'] ) ? (string) $saved['date'] : RLM_Helpers::today(),
			'items' => $hydrated,
		);
	}

	/**
	 * Clear the active UI batch cache (leads stay in batch_given / updated status).
	 */
	public static function clear_active_batch() {
		delete_option( self::ACTIVE_OPTION );
	}

	/**
	 * Record a quick action on a batch card (sent, no_whatsapp, replied, skip).
	 *
	 * @param int    $lead_id Lead ID.
	 * @param string $action  Action slug.
	 * @param string $message Optional sent message text to log.
	 * @return array|WP_Error Updated lead summary.
	 */
	public static function perform_action( $lead_id, $action, $message = '' ) {
		$lead_id = absint( $lead_id );
		$lead    = RLM_Leads::get( $lead_id );
		if ( ! $lead ) {
			return new WP_Error( 'not_found', __( 'Lead not found.', 'royal-lead-manager' ) );
		}

		$action = sanitize_key( $action );
		$today  = RLM_Helpers::today();

		if ( in_array( $action, array( 'sent', 'replied' ), true ) && '' === trim( (string) $lead['phone'] ) ) {
			return new WP_Error( 'no_phone', __( 'Skipped: lead has no phone number for WhatsApp outreach.', 'royal-lead-manager' ) );
		}

		switch ( $action ) {
			case 'sent':
				$next_followup = RLM_Helpers::add_days( $today, 2 );
				RLM_Leads::update(
					$lead_id,
					array(
						'status'          => 'contacted',
						'whatsapp_status' => 'unknown' === $lead['whatsapp_status'] ? 'yes' : $lead['whatsapp_status'],
						'last_contact'    => $today,
						'next_followup'   => $next_followup,
					)
				);
				$log_text = '' !== trim( $message )
					? sprintf(
						/* translators: %s: sent message preview */
						__( 'WhatsApp message sent: %s', 'royal-lead-manager' ),
						mb_substr( trim( $message ), 0, 280 )
					)
					: __( 'WhatsApp message marked as sent from batch.', 'royal-lead-manager' );
				RLM_Leads::add_activity( $lead_id, 'message_sent', $log_text );
				break;

			case 'no_whatsapp':
				RLM_Leads::update(
					$lead_id,
					array(
						'whatsapp_status' => 'no',
					)
				);
				RLM_Leads::add_activity( $lead_id, 'note', __( 'Marked as No WhatsApp available on this number.', 'royal-lead-manager' ) );
				break;

			case 'replied':
				RLM_Leads::update(
					$lead_id,
					array(
						'status'          => 'replied',
						'whatsapp_status' => 'yes',
						'last_contact'    => $today,
					)
				);
				RLM_Leads::add_activity( $lead_id, 'message_sent', __( 'Lead replied on WhatsApp.', 'royal-lead-manager' ) );
				break;

			case 'skip':
				// Keeps status as batch_given so it never repeats in a later batch.
				RLM_Leads::add_activity( $lead_id, 'note', __( 'Skipped in daily batch.', 'royal-lead-manager' ) );
				break;

			default:
				return new WP_Error( 'invalid_action', __( 'Invalid batch action.', 'royal-lead-manager' ) );
		}

		// Update stored active batch card state.
		$saved = get_option( self::ACTIVE_OPTION, array() );
		if ( is_array( $saved ) && ! empty( $saved['items'] ) ) {
			foreach ( $saved['items'] as &$entry ) {
				if ( (int) $entry['lead_id'] === $lead_id ) {
					$entry['action'] = $action;
					break;
				}
			}
			unset( $entry );
			update_option( self::ACTIVE_OPTION, $saved, false );
		}

		return array(
			'lead'   => RLM_Leads::get( $lead_id ),
			'action' => $action,
		);
	}
}
