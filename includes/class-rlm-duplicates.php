<?php
/**
 * Duplicate lead detection and safe merge engine.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Duplicates {

	/**
	 * Find potential duplicate groups by matching email, phone tail (last 10 digits),
	 * or exact normalized name.
	 *
	 * @param int $limit Max groups to return.
	 * @return array[] Array of groups: array( 'reason' => string, 'key' => string, 'leads' => array[] ).
	 */
	public static function find_groups( $limit = 50 ) {
		global $wpdb;
		$table  = RLM_DB::table( 'leads' );
		$groups = array();
		$seen   = array();

		// 1. Exact non-empty email match (case-insensitive).
		$email_dupes = $wpdb->get_col(
			"SELECT LOWER(TRIM(email)) AS e FROM {$table} WHERE email != '' GROUP BY e HAVING COUNT(*) > 1 LIMIT 30" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		foreach ( (array) $email_dupes as $email ) {
			if ( '' === $email ) {
				continue;
			}
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE LOWER(TRIM(email)) = %s ORDER BY id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$email
				),
				ARRAY_A
			);
			if ( count( $rows ) > 1 ) {
				$sig = implode( ',', wp_list_pluck( $rows, 'id' ) );
				if ( ! isset( $seen[ $sig ] ) ) {
					$seen[ $sig ] = true;
					$groups[]     = array(
						'reason' => 'email',
						'label'  => __( 'Same Email', 'royal-lead-manager' ),
						'key'    => $email,
						'leads'  => $rows,
					);
				}
			}
			if ( count( $groups ) >= $limit ) {
				return $groups;
			}
		}

		// 2. Phone last-10-digits match (catches format quirks).
		$tail_dupes = $wpdb->get_col(
			"SELECT RIGHT(phone, 10) AS tail FROM {$table} WHERE CHAR_LENGTH(phone) >= 10 GROUP BY tail HAVING COUNT(*) > 1 LIMIT 30" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		foreach ( (array) $tail_dupes as $tail ) {
			if ( '' === $tail ) {
				continue;
			}
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE RIGHT(phone, 10) = %s ORDER BY id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$tail
				),
				ARRAY_A
			);
			if ( count( $rows ) > 1 ) {
				$sig = implode( ',', wp_list_pluck( $rows, 'id' ) );
				if ( ! isset( $seen[ $sig ] ) ) {
					$seen[ $sig ] = true;
					$groups[]     = array(
						'reason' => 'phone',
						'label'  => __( 'Similar Phone', 'royal-lead-manager' ),
						'key'    => $tail,
						'leads'  => $rows,
					);
				}
			}
			if ( count( $groups ) >= $limit ) {
				return $groups;
			}
		}

		// 3. Same non-empty normalized website domain match.
		$site_rows = $wpdb->get_results(
			"SELECT id, website FROM {$table} WHERE website != '' ORDER BY id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		$domain_map = array();
		foreach ( (array) $site_rows as $sr ) {
			$dom = RLM_Helpers::normalize_domain( $sr['website'] );
			if ( '' !== $dom ) {
				$domain_map[ $dom ][] = (int) $sr['id'];
			}
		}
		foreach ( $domain_map as $dom => $dom_ids ) {
			if ( count( $dom_ids ) < 2 ) {
				continue;
			}
			$placeholders = implode( ',', array_fill( 0, count( $dom_ids ), '%d' ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE id IN ({$placeholders}) ORDER BY id ASC", $dom_ids ), ARRAY_A );
			if ( count( $rows ) > 1 ) {
				$sig = implode( ',', wp_list_pluck( $rows, 'id' ) );
				if ( ! isset( $seen[ $sig ] ) ) {
					$seen[ $sig ] = true;
					$groups[]     = array(
						'reason' => 'website',
						'label'  => __( 'Same Domain', 'royal-lead-manager' ),
						'key'    => $dom,
						'leads'  => $rows,
					);
				}
			}
			if ( count( $groups ) >= $limit ) {
				return $groups;
			}
		}

		// 4. Exact case-insensitive name match.
		$name_dupes = $wpdb->get_col(
			"SELECT LOWER(TRIM(name)) AS n FROM {$table} WHERE name != '' GROUP BY n HAVING COUNT(*) > 1 LIMIT 30" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		foreach ( (array) $name_dupes as $name ) {
			if ( '' === $name ) {
				continue;
			}
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE LOWER(TRIM(name)) = %s ORDER BY id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$name
				),
				ARRAY_A
			);
			if ( count( $rows ) > 1 ) {
				$sig = implode( ',', wp_list_pluck( $rows, 'id' ) );
				if ( ! isset( $seen[ $sig ] ) ) {
					$seen[ $sig ] = true;
					$groups[]     = array(
						'reason' => 'name',
						'label'  => __( 'Same Name', 'royal-lead-manager' ),
						'key'    => $name,
						'leads'  => $rows,
					);
				}
			}
			if ( count( $groups ) >= $limit ) {
				return $groups;
			}
		}

		return $groups;
	}

	/**
	 * Merge a duplicate (secondary) lead into a primary lead.
	 * Preserves empty fields on primary, unions tags, appends notes,
	 * re-assigns activities and queue rows, then removes secondary.
	 *
	 * @param int $primary_id   ID of the lead to keep.
	 * @param int $secondary_id ID of the lead to merge and remove.
	 * @return true|WP_Error
	 */
	public static function merge( $primary_id, $secondary_id ) {
		global $wpdb;

		$primary_id   = absint( $primary_id );
		$secondary_id = absint( $secondary_id );

		if ( ! $primary_id || ! $secondary_id || $primary_id === $secondary_id ) {
			return new WP_Error( 'invalid_ids', __( 'Please choose two different leads to merge.', 'royal-lead-manager' ) );
		}

		$primary   = RLM_Leads::get( $primary_id );
		$secondary = RLM_Leads::get( $secondary_id );
		if ( ! $primary || ! $secondary ) {
			return new WP_Error( 'not_found', __( 'One or both selected leads could not be found.', 'royal-lead-manager' ) );
		}

		$update = array();
		$fill   = array( 'phone', 'email', 'area', 'address', 'website', 'contact_form_url', 'facebook', 'country', 'segment', 'priority_tier', 'buying_signal', 'relevant_offer', 'outreach_channel', 'confirmation_evidence', 'product', 'source', 'last_contact', 'next_followup' );
		foreach ( $fill as $col ) {
			if ( empty( $primary[ $col ] ) && ! empty( $secondary[ $col ] ) ) {
				$update[ $col ] = $secondary[ $col ];
			}
		}
		if ( ( ! isset( $primary['icp_score'] ) || null === $primary['icp_score'] || '' === $primary['icp_score'] ) && isset( $secondary['icp_score'] ) && null !== $secondary['icp_score'] && '' !== $secondary['icp_score'] ) {
			$update['icp_score'] = (int) $secondary['icp_score'];
		}

		if ( 'unknown' === $primary['whatsapp_status'] && 'unknown' !== $secondary['whatsapp_status'] ) {
			$update['whatsapp_status'] = $secondary['whatsapp_status'];
		}

		if ( empty( $primary['assigned_to'] ) && ! empty( $secondary['assigned_to'] ) ) {
			$update['assigned_to'] = (int) $secondary['assigned_to'];
		}

		// Never lose an opt-out preference during merge.
		if ( ! empty( $secondary['opt_out'] ) ) {
			$update['opt_out'] = 1;
		}

		// Merge notes safely.
		$primary_notes   = trim( (string) $primary['notes'] );
		$secondary_notes = trim( (string) $secondary['notes'] );
		if ( '' !== $secondary_notes ) {
			$prefix          = '' !== $primary_notes ? $primary_notes . "\n\n---\n" : '';
			$merged_header   = sprintf(
				/* translators: 1: secondary lead name, 2: secondary phone */
				__( 'Merged from %1$s (%2$s):', 'royal-lead-manager' ),
				$secondary['name'],
				$secondary['phone']
			);
			$update['notes'] = $prefix . $merged_header . "\n" . $secondary_notes;
		}

		// Union tags.
		$tags_a = RLM_Helpers::decode_tags( isset( $primary['tags'] ) ? $primary['tags'] : '' );
		$tags_b = RLM_Helpers::decode_tags( isset( $secondary['tags'] ) ? $secondary['tags'] : '' );
		$merged_tags = array_values( array_unique( array_merge( $tags_a, $tags_b ) ) );
		if ( ! empty( $merged_tags ) ) {
			$update['tags'] = $merged_tags;
		}

		// Merge custom fields (primary wins on conflict).
		$cf_a = RLM_Leads::get_custom_fields_of( $primary );
		$cf_b = RLM_Leads::get_custom_fields_of( $secondary );
		$cf_merged = array_merge( $cf_b, $cf_a );
		if ( ! empty( $cf_merged ) ) {
			$update['custom_fields'] = $cf_merged;
		}

		// Move activities and queue items to primary before deleting secondary.
		$wpdb->update(
			RLM_DB::table( 'activities' ),
			array( 'lead_id' => $primary_id ),
			array( 'lead_id' => $secondary_id ),
			array( '%d' ),
			array( '%d' )
		);
		$wpdb->update(
			RLM_DB::table( 'queue' ),
			array( 'lead_id' => $primary_id ),
			array( 'lead_id' => $secondary_id ),
			array( '%d' ),
			array( '%d' )
		);

		if ( ! empty( $update ) ) {
			$res = RLM_Leads::update( $primary_id, $update );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
		}

		// Log merge activity on primary.
		RLM_Leads::add_activity(
			$primary_id,
			'merge',
			sprintf(
				/* translators: 1: secondary lead name, 2: secondary phone, 3: secondary ID */
				__( 'Merged duplicate lead "%1$s" (%2$s, #%3$d) into this record.', 'royal-lead-manager' ),
				$secondary['name'],
				$secondary['phone'],
				$secondary_id
			)
		);

		// Delete secondary record directly (its activities/queue were already moved).
		$wpdb->delete( RLM_DB::table( 'leads' ), array( 'id' => $secondary_id ), array( '%d' ) );

		RLM_Scoring::recalculate( $primary_id );
		RLM_Helpers::audit( 'lead_merged', sprintf( '#%d into #%d', $secondary_id, $primary_id ) );

		return true;
	}
}
