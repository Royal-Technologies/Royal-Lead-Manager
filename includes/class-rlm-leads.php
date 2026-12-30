<?php
/**
 * Leads data access, import/export, activities, and reporting.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Leads {

	/**
	 * Fetch a single lead by ID.
	 *
	 * @param int $id Lead ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = RLM_DB::table( 'leads' );
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		return $row ? $row : null;
	}

	/**
	 * Fetch a lead by normalized phone number.
	 *
	 * @param string $phone      Raw or normalized phone.
	 * @param int    $exclude_id Optional lead ID to exclude.
	 * @return array|null
	 */
	public static function find_by_phone( $phone, $exclude_id = 0 ) {
		global $wpdb;
		$normalized = RLM_Helpers::normalize_phone( $phone );
		if ( '' === $normalized ) {
			return null;
		}
		$table = RLM_DB::table( 'leads' );
		if ( $exclude_id > 0 ) {
			$row = $wpdb->get_row(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE phone = %s AND id != %d", $normalized, absint( $exclude_id ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				ARRAY_A
			);
		} else {
			$row = $wpdb->get_row(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE phone = %s", $normalized ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				ARRAY_A
			);
		}
		return $row ? $row : null;
	}

	/**
	 * Fetch a lead by normalized website domain (strips scheme, path, query, and leading www.).
	 *
	 * @param string $website    Raw website URL or domain.
	 * @param int    $exclude_id Optional lead ID to exclude.
	 * @return array|null
	 */
	public static function find_by_website_domain( $website, $exclude_id = 0 ) {
		global $wpdb;
		$target_domain = RLM_Helpers::normalize_domain( $website );
		if ( '' === $target_domain ) {
			return null;
		}
		$table = RLM_DB::table( 'leads' );
		$like  = '%' . $wpdb->esc_like( $target_domain ) . '%';
		if ( $exclude_id > 0 ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE website != '' AND LOWER(website) LIKE %s AND id != %d ORDER BY id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$like,
					absint( $exclude_id )
				),
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE website != '' AND LOWER(website) LIKE %s ORDER BY id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$like
				),
				ARRAY_A
			);
		}
		foreach ( (array) $rows as $row ) {
			if ( RLM_Helpers::normalize_domain( $row['website'] ) === $target_domain ) {
				return $row;
			}
		}
		return null;
	}

	/**
	 * Sanitize and validate lead input fields.
	 *
	 * @param array $input      Raw lead data.
	 * @param bool  $is_update  True if updating existing lead.
	 * @param int   $exclude_id Lead ID being updated.
	 * @return array|WP_Error Sanitized array ready for DB or WP_Error.
	 */
	public static function sanitize_and_validate( $input, $is_update = false, $exclude_id = 0 ) {
		$errors        = array();
		$data          = array();
		$existing_lead = ( $is_update && $exclude_id > 0 ) ? self::get( $exclude_id ) : null;

		if ( ! $is_update || array_key_exists( 'name', $input ) ) {
			$name = isset( $input['name'] ) ? sanitize_text_field( $input['name'] ) : '';
			if ( '' === $name ) {
				$errors['name'] = __( 'Institution / lead name is required.', 'royal-lead-manager' );
			}
			$data['name'] = $name;
		}

		if ( ! $is_update || array_key_exists( 'phone', $input ) ) {
			$raw_phone  = isset( $input['phone'] ) && null !== $input['phone'] ? (string) $input['phone'] : '';
			$normalized = RLM_Helpers::normalize_phone( $raw_phone );
			if ( '' !== $normalized ) {
				if ( ! RLM_Helpers::is_valid_phone( $normalized ) ) {
					$errors['phone'] = __( 'Please enter a valid Bangladeshi mobile number (01XXXXXXXXX) or international number in E.164 format (+countrycode, 7-15 digits).', 'royal-lead-manager' );
				} else {
					$existing = self::find_by_phone( $normalized, $exclude_id );
					if ( $existing ) {
						$errors['phone'] = sprintf(
							/* translators: %s: existing lead name */
							__( 'Duplicate phone number: already belongs to "%s".', 'royal-lead-manager' ),
							$existing['name']
						);
					}
				}
			}
			$data['phone'] = $normalized;
		}

		if ( ! $is_update || array_key_exists( 'email', $input ) ) {
			$raw_email = isset( $input['email'] ) && null !== $input['email'] ? trim( (string) $input['email'] ) : '';
			if ( '' !== $raw_email ) {
				$email = sanitize_email( $raw_email );
				if ( ! is_email( $email ) ) {
					$errors['email'] = __( 'Please enter a valid email address.', 'royal-lead-manager' );
				}
				$data['email'] = $email;
			} else {
				$data['email'] = '';
			}
		}

		$allowed_types = array_keys( RLM_Settings::get_lead_types() );
		if ( ! $is_update || array_key_exists( 'type', $input ) ) {
			$type = isset( $input['type'] ) ? sanitize_key( $input['type'] ) : 'other';
			if ( '' === $type || ! in_array( $type, $allowed_types, true ) ) {
				$type = 'other';
			}
			$data['type'] = $type;
		}

		$allowed_statuses = array_keys( RLM_Settings::get_statuses() );
		if ( ! $is_update || array_key_exists( 'status', $input ) ) {
			$status = isset( $input['status'] ) ? sanitize_key( $input['status'] ) : 'new';
			if ( '' === $status || ! in_array( $status, $allowed_statuses, true ) ) {
				$status = 'new';
			}
			$data['status'] = $status;
		}

		$allowed_wa = array( 'unknown', 'yes', 'no' );
		if ( ! $is_update || array_key_exists( 'whatsapp_status', $input ) ) {
			$wa = isset( $input['whatsapp_status'] ) ? sanitize_key( $input['whatsapp_status'] ) : 'unknown';
			if ( ! in_array( $wa, $allowed_wa, true ) ) {
				$wa = 'unknown';
			}
			$data['whatsapp_status'] = $wa;
		}

		$allowed_channels = array_keys( RLM_Helpers::get_outreach_channels() );
		if ( ! $is_update || array_key_exists( 'outreach_channel', $input ) ) {
			$raw_channel = isset( $input['outreach_channel'] ) && null !== $input['outreach_channel'] ? trim( (string) $input['outreach_channel'] ) : '';
			if ( '' === $raw_channel ) {
				$data['outreach_channel'] = '';
			} else {
				$channel = sanitize_key( $raw_channel );
				if ( ! in_array( $channel, $allowed_channels, true ) ) {
					$errors['outreach_channel'] = __( 'Invalid outreach_channel. Allowed values: whatsapp, sms, email, web_form, phone.', 'royal-lead-manager' );
				}
				$data['outreach_channel'] = $channel;
			}
		}

		$text_fields = array( 'area', 'product', 'source', 'country', 'segment', 'priority_tier', 'relevant_offer' );
		foreach ( $text_fields as $field ) {
			if ( ! $is_update || array_key_exists( $field, $input ) ) {
				$data[ $field ] = isset( $input[ $field ] ) && null !== $input[ $field ] ? sanitize_text_field( (string) $input[ $field ] ) : '';
			}
		}

		if ( ! $is_update || array_key_exists( 'icp_score', $input ) ) {
			$raw_icp = isset( $input['icp_score'] ) ? $input['icp_score'] : null;
			if ( null === $raw_icp || '' === trim( (string) $raw_icp ) ) {
				$data['icp_score'] = null;
			} elseif ( is_bool( $raw_icp ) || ! is_numeric( $raw_icp ) || (float) $raw_icp < 0 || (float) $raw_icp > 65535 ) {
				$errors['icp_score'] = __( 'ICP score must be a number between 0 and 65535.', 'royal-lead-manager' );
			} else {
				$data['icp_score'] = (int) round( (float) $raw_icp );
			}
		}

		foreach ( array( 'address', 'notes', 'buying_signal', 'confirmation_evidence' ) as $ta_field ) {
			if ( ! $is_update || array_key_exists( $ta_field, $input ) ) {
				$data[ $ta_field ] = isset( $input[ $ta_field ] ) && null !== $input[ $ta_field ] ? sanitize_textarea_field( (string) $input[ $ta_field ] ) : '';
			}
		}

		foreach ( array( 'website', 'facebook', 'contact_form_url' ) as $url_field ) {
			if ( ! $is_update || array_key_exists( $url_field, $input ) ) {
				$raw_url            = isset( $input[ $url_field ] ) && null !== $input[ $url_field ] ? (string) $input[ $url_field ] : '';
				$data[ $url_field ] = RLM_Helpers::normalize_url( $raw_url );
			}
		}

		// Require at least website or email when phone is empty, and deduplicate phone-less leads by website domain.
		$effective_phone   = array_key_exists( 'phone', $data ) ? $data['phone'] : ( $existing_lead ? (string) $existing_lead['phone'] : '' );
		$effective_email   = array_key_exists( 'email', $data ) ? $data['email'] : ( $existing_lead ? (string) $existing_lead['email'] : '' );
		$effective_website = array_key_exists( 'website', $data ) ? $data['website'] : ( $existing_lead ? (string) $existing_lead['website'] : '' );

		if ( '' === $effective_phone && ! isset( $errors['phone'] ) ) {
			if ( '' === $effective_website && '' === $effective_email ) {
				$errors['contact'] = __( 'Please provide a phone number, website, or email address.', 'royal-lead-manager' );
			} elseif ( '' !== $effective_website && ( ! $is_update || array_key_exists( 'phone', $input ) || array_key_exists( 'website', $input ) ) ) {
				$domain = RLM_Helpers::normalize_domain( $effective_website );
				if ( '' === $domain && '' === $effective_email ) {
					$errors['website'] = __( 'Please enter a valid website URL or an email address.', 'royal-lead-manager' );
				} elseif ( '' !== $domain ) {
					$existing_domain = self::find_by_website_domain( $effective_website, $exclude_id );
					if ( $existing_domain ) {
						$errors['website'] = sprintf(
							/* translators: 1: normalized domain, 2: existing lead name */
							__( 'Duplicate website domain (%1$s): already belongs to "%2$s".', 'royal-lead-manager' ),
							$domain,
							$existing_domain['name']
						);
					}
				}
			}
		}

		if ( ! $is_update || array_key_exists( 'opt_out', $input ) ) {
			$data['opt_out'] = ! empty( $input['opt_out'] ) ? 1 : 0;
		}

		if ( isset( $data['status'] ) && 'opted_out' === $data['status'] ) {
			$data['opt_out'] = 1;
		}

		if ( ! $is_update || array_key_exists( 'assigned_to', $input ) ) {
			$data['assigned_to'] = isset( $input['assigned_to'] ) ? absint( $input['assigned_to'] ) : 0;
		}

		if ( array_key_exists( 'tags', $input ) ) {
			$data['tags'] = RLM_Helpers::encode_tags( $input['tags'] );
		} elseif ( ! $is_update ) {
			$data['tags'] = '';
		}

		if ( array_key_exists( 'custom_fields', $input ) ) {
			$data['custom_fields'] = self::encode_custom_fields( $input['custom_fields'] );
		}

		foreach ( array( 'last_contact', 'next_followup' ) as $date_field ) {
			if ( ! $is_update || array_key_exists( $date_field, $input ) ) {
				$sanitized           = isset( $input[ $date_field ] ) ? RLM_Helpers::sanitize_date( $input[ $date_field ] ) : '';
				$data[ $date_field ] = '' === $sanitized ? null : $sanitized;
			}
		}

		if ( ! empty( $errors ) ) {
			if ( isset( $errors['phone'] ) && false !== strpos( $errors['phone'], 'Duplicate' ) ) {
				$code = 'duplicate_phone';
			} elseif ( isset( $errors['website'] ) && false !== strpos( $errors['website'], 'Duplicate' ) ) {
				$code = 'duplicate_website';
			} else {
				$code = 'validation_error';
			}
			return new WP_Error( $code, reset( $errors ), array( 'errors' => $errors ) );
		}

		return $data;
	}

	/**
	 * Create a new lead.
	 *
	 * @param array $input Raw lead data.
	 * @return int|WP_Error Inserted lead ID or WP_Error.
	 */
	public static function create( $input ) {
		global $wpdb;

		$data = self::sanitize_and_validate( $input, false, 0 );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$now                = RLM_Helpers::now();
		$data['created_at'] = $now;
		$data['updated_at'] = $now;

		$table   = RLM_DB::table( 'leads' );
		$formats = self::get_column_formats( $data );
		$ok      = $wpdb->insert( $table, $data, $formats );

		if ( false === $ok ) {
			return new WP_Error( 'db_error', $wpdb->last_error ? $wpdb->last_error : __( 'Failed to save lead.', 'royal-lead-manager' ) );
		}

		$new_id = (int) $wpdb->insert_id;
		RLM_Scoring::recalculate( $new_id );

		/**
		 * Fires after a lead has been created.
		 *
		 * @param int   $new_id Lead ID.
		 * @param array $data   Saved column data.
		 */
		do_action( 'rlm_lead_created', $new_id, $data );

		return $new_id;
	}

	/**
	 * Update an existing lead.
	 *
	 * @param int   $id    Lead ID.
	 * @param array $input Partial or full lead fields.
	 * @return bool|WP_Error
	 */
	public static function update( $id, $input ) {
		global $wpdb;

		$id       = absint( $id );
		$existing = self::get( $id );
		if ( ! $existing ) {
			return new WP_Error( 'not_found', __( 'Lead not found.', 'royal-lead-manager' ) );
		}

		$data = self::sanitize_and_validate( $input, true, $id );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		if ( empty( $data ) ) {
			return true;
		}

		$data['updated_at'] = RLM_Helpers::now();
		$table              = RLM_DB::table( 'leads' );
		$formats            = self::get_column_formats( $data );
		$result             = $wpdb->update( $table, $data, array( 'id' => $id ), $formats, array( '%d' ) );

		if ( false === $result ) {
			return new WP_Error( 'db_error', $wpdb->last_error ? $wpdb->last_error : __( 'Failed to update lead.', 'royal-lead-manager' ) );
		}

		// Auto-log status changes when status changes.
		if ( isset( $data['status'] ) && $data['status'] !== $existing['status'] ) {
			$statuses = RLM_Settings::get_statuses();
			$old_lbl  = isset( $statuses[ $existing['status'] ] ) ? $statuses[ $existing['status'] ] : $existing['status'];
			$new_lbl  = isset( $statuses[ $data['status'] ] ) ? $statuses[ $data['status'] ] : $data['status'];
			self::add_activity(
				$id,
				'status_change',
				sprintf(
					/* translators: 1: previous status, 2: new status */
					__( 'Status changed from %1$s to %2$s.', 'royal-lead-manager' ),
					$old_lbl,
					$new_lbl
				)
			);

			/**
			 * Fires when a lead's pipeline status changes.
			 *
			 * @param int    $id         Lead ID.
			 * @param string $old_status Previous status slug.
			 * @param string $new_status New status slug.
			 */
			do_action( 'rlm_lead_status_changed', $id, $existing['status'], $data['status'] );
		}

		RLM_Scoring::recalculate( $id );

		/**
		 * Fires after a lead has been updated.
		 *
		 * @param int   $id       Lead ID.
		 * @param array $data     Changed columns.
		 * @param array $existing Lead row before the update.
		 */
		do_action( 'rlm_lead_updated', $id, $data, $existing );

		return true;
	}

	/**
	 * Delete a lead and its activities and queue entries.
	 *
	 * @param int $id Lead ID.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;
		$id = absint( $id );
		if ( ! $id ) {
			return false;
		}

		$wpdb->delete( RLM_DB::table( 'activities' ), array( 'lead_id' => $id ), array( '%d' ) );
		$wpdb->delete( RLM_DB::table( 'queue' ), array( 'lead_id' => $id ), array( '%d' ) );
		$deleted = $wpdb->delete( RLM_DB::table( 'leads' ), array( 'id' => $id ), array( '%d' ) );

		if ( $deleted ) {
			/**
			 * Fires after a lead has been deleted.
			 *
			 * @param int $id Lead ID.
			 */
			do_action( 'rlm_lead_deleted', $id );
		}

		return (bool) $deleted;
	}

	/**
	 * Encode a custom-field array into JSON, keeping only keys configured in Settings.
	 *
	 * @param array|string $input Key => value pairs.
	 * @return string JSON or empty string.
	 */
	public static function encode_custom_fields( $input ) {
		if ( is_string( $input ) ) {
			$decoded = json_decode( $input, true );
			$input   = is_array( $decoded ) ? $decoded : array();
		}
		$allowed = RLM_Settings::get_custom_fields();
		$clean   = array();
		foreach ( (array) $input as $key => $value ) {
			$key = sanitize_key( $key );
			if ( '' === $key || ! isset( $allowed[ $key ] ) || is_array( $value ) ) {
				continue;
			}
			$value = sanitize_text_field( (string) $value );
			if ( '' !== $value ) {
				$clean[ $key ] = $value;
			}
		}
		return empty( $clean ) ? '' : wp_json_encode( $clean );
	}

	/**
	 * Decode a lead's custom fields into an array.
	 *
	 * @param array|string $lead Lead row or raw JSON string.
	 * @return array<string,string>
	 */
	public static function get_custom_fields_of( $lead ) {
		$raw = is_array( $lead ) ? ( isset( $lead['custom_fields'] ) ? $lead['custom_fields'] : '' ) : (string) $lead;
		if ( '' === (string) $raw ) {
			return array();
		}
		$decoded = json_decode( (string) $raw, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * Add tags to a lead (keeps existing ones).
	 *
	 * @param int          $lead_id Lead ID.
	 * @param string|array $tags    Tags to add.
	 * @return bool
	 */
	public static function add_tags( $lead_id, $tags ) {
		$lead = self::get( $lead_id );
		if ( ! $lead ) {
			return false;
		}
		$merged = array_merge( RLM_Helpers::decode_tags( $lead['tags'] ), RLM_Helpers::normalize_tags( $tags ) );
		$res    = self::update( $lead_id, array( 'tags' => $merged ) );
		return ! is_wp_error( $res );
	}

	/**
	 * Remove tags from a lead.
	 *
	 * @param int          $lead_id Lead ID.
	 * @param string|array $tags    Tags to remove.
	 * @return bool
	 */
	public static function remove_tags( $lead_id, $tags ) {
		$lead = self::get( $lead_id );
		if ( ! $lead ) {
			return false;
		}
		$remaining = array_values( array_diff( RLM_Helpers::decode_tags( $lead['tags'] ), RLM_Helpers::normalize_tags( $tags ) ) );
		$res       = self::update( $lead_id, array( 'tags' => $remaining ) );
		return ! is_wp_error( $res );
	}

	/**
	 * All tags in use with lead counts (tag => count), most used first.
	 *
	 * @return array<string,int>
	 */
	public static function all_tags() {
		global $wpdb;
		$table = RLM_DB::table( 'leads' );
		$rows  = $wpdb->get_col( "SELECT tags FROM {$table} WHERE tags IS NOT NULL AND tags != ''" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$count = array();
		foreach ( (array) $rows as $stored ) {
			foreach ( RLM_Helpers::decode_tags( $stored ) as $tag ) {
				$count[ $tag ] = isset( $count[ $tag ] ) ? $count[ $tag ] + 1 : 1;
			}
		}
		arsort( $count );
		return $count;
	}

	/**
	 * Map lead columns to wpdb format specifiers.
	 *
	 * @param array $data Column => value map.
	 * @return string[]
	 */
	private static function get_column_formats( $data ) {
		$int_cols = array( 'opt_out', 'assigned_to', 'score', 'icp_score' );
		$formats  = array();
		foreach ( $data as $key => $val ) {
			if ( in_array( $key, $int_cols, true ) ) {
				$formats[] = '%d';
			} else {
				$formats[] = '%s';
			}
		}
		return $formats;
	}

	/**
	 * SQL predicate restricting leads to daily WhatsApp batch eligibility:
	 * valid Bangladeshi mobile number, not web_form channel, and empty/Bangladesh country.
	 *
	 * @return string
	 */
	public static function batch_eligible_sql() {
		return "phone REGEXP '^01[3-9][0-9]{8}$' AND outreach_channel != 'web_form' AND (country = '' OR LOWER(TRIM(country)) IN ('bangladesh', 'bd', 'bgd'))";
	}

	/**
	 * SQL predicate identifying international or web-form leads routed to the separate follow-up list.
	 *
	 * @return string
	 */
	public static function intl_webform_sql() {
		return "(outreach_channel = 'web_form' OR phone = '' OR phone NOT REGEXP '^01[3-9][0-9]{8}$' OR (country != '' AND LOWER(TRIM(country)) NOT IN ('bangladesh', 'bd', 'bgd')))";
	}

	/**
	 * Query leads with filters, search, sorting, and pagination.
	 *
	 * @param array $args Query arguments.
	 * @return array{items:array[],total:int,page:int,per_page:int,total_pages:int}
	 */
	public static function query( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'search'           => '',
			'type'             => '',
			'product'          => '',
			'status'           => '',
			'whatsapp_status'  => '',
			'area'             => '',
			'country'          => '',
			'segment'          => '',
			'priority_tier'    => '',
			'outreach_channel' => '',
			'has_phone'        => '',
			'batch_eligible'   => false,
			'opt_out'          => '',
			'exclude_opt_out'  => false,
			'exclude_blocked'  => false,
			'require_email'    => false,
			'assigned_to'      => 0,
			'tag'              => '',
			'min_score'        => '',
			'source'           => '',
			'created_from'     => '',
			'created_to'       => '',
			'followup_filter'  => '',
			'orderby'          => 'created_at',
			'order'            => 'DESC',
			'page'             => 1,
			'per_page'         => 25,
			'no_limit'         => false,
		);
		$args     = wp_parse_args( $args, $defaults );

		$where  = array( '1=1' );
		$params = array();

		if ( '' !== trim( (string) $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( trim( (string) $args['search'] ) ) . '%';
			$where[]  = '(name LIKE %s OR phone LIKE %s OR email LIKE %s OR website LIKE %s OR contact_form_url LIKE %s OR country LIKE %s OR segment LIKE %s OR area LIKE %s OR product LIKE %s OR relevant_offer LIKE %s OR buying_signal LIKE %s OR notes LIKE %s)';
			for ( $i = 0; $i < 12; $i++ ) {
				$params[] = $like;
			}
		}

		if ( '' !== $args['type'] ) {
			$where[]  = 'type = %s';
			$params[] = sanitize_key( $args['type'] );
		}

		if ( '' !== $args['product'] ) {
			$where[]  = 'product = %s';
			$params[] = sanitize_text_field( $args['product'] );
		}

		if ( '' !== $args['status'] ) {
			$where[]  = 'status = %s';
			$params[] = sanitize_key( $args['status'] );
		}

		if ( '' !== $args['whatsapp_status'] ) {
			$where[]  = 'whatsapp_status = %s';
			$params[] = sanitize_key( $args['whatsapp_status'] );
		}

		if ( '' !== $args['area'] ) {
			$where[]  = 'area = %s';
			$params[] = sanitize_text_field( $args['area'] );
		}

		if ( '' !== trim( (string) $args['country'] ) ) {
			$where[]  = 'LOWER(TRIM(country)) = LOWER(TRIM(%s))';
			$params[] = sanitize_text_field( (string) $args['country'] );
		}

		if ( '' !== trim( (string) $args['segment'] ) ) {
			$where[]  = 'segment = %s';
			$params[] = sanitize_text_field( (string) $args['segment'] );
		}

		if ( '' !== trim( (string) $args['priority_tier'] ) ) {
			$where[]  = 'priority_tier = %s';
			$params[] = sanitize_text_field( (string) $args['priority_tier'] );
		}

		if ( '' !== trim( (string) $args['outreach_channel'] ) ) {
			$where[]  = 'outreach_channel = %s';
			$params[] = sanitize_key( (string) $args['outreach_channel'] );
		}

		if ( '' !== $args['has_phone'] && null !== $args['has_phone'] ) {
			$hp = strtolower( trim( (string) $args['has_phone'] ) );
			if ( in_array( $hp, array( '1', 'true', 'yes' ), true ) ) {
				$where[] = "phone != ''";
			} elseif ( in_array( $hp, array( '0', 'false', 'no' ), true ) ) {
				$where[] = "phone = ''";
			}
		}

		if ( ! empty( $args['batch_eligible'] ) ) {
			$where[] = self::batch_eligible_sql();
		}

		if ( '' !== $args['opt_out'] && null !== $args['opt_out'] ) {
			$where[]  = 'opt_out = %d';
			$params[] = absint( $args['opt_out'] );
		}

		if ( ! empty( $args['exclude_opt_out'] ) ) {
			$where[] = 'opt_out = 0';
		}

		if ( ! empty( $args['exclude_blocked'] ) ) {
			$where[] = "opt_out = 0 AND status NOT IN ('excluded', 'opted_out')";
		}

		if ( ! empty( $args['require_email'] ) ) {
			$where[] = "email != ''";
		}

		if ( absint( $args['assigned_to'] ) > 0 ) {
			$where[]  = 'assigned_to = %d';
			$params[] = absint( $args['assigned_to'] );
		}

		if ( '' !== trim( (string) $args['tag'] ) ) {
			$tag_list = RLM_Helpers::normalize_tags( $args['tag'] );
			if ( ! empty( $tag_list ) ) {
				$where[]  = 'tags LIKE %s';
				$params[] = '%,' . $wpdb->esc_like( $tag_list[0] ) . ',%';
			}
		}

		if ( '' !== (string) $args['min_score'] && null !== $args['min_score'] ) {
			$where[]  = 'score >= %d';
			$params[] = absint( $args['min_score'] );
		}

		if ( '' !== trim( (string) $args['source'] ) ) {
			$where[]  = 'source = %s';
			$params[] = sanitize_text_field( $args['source'] );
		}

		$created_from = RLM_Helpers::sanitize_date( $args['created_from'] );
		if ( '' !== $created_from ) {
			$where[]  = 'created_at >= %s';
			$params[] = $created_from . ' 00:00:00';
		}
		$created_to = RLM_Helpers::sanitize_date( $args['created_to'] );
		if ( '' !== $created_to ) {
			$where[]  = 'created_at <= %s';
			$params[] = $created_to . ' 23:59:59';
		}

		$today = RLM_Helpers::today();
		if ( 'due' === $args['followup_filter'] ) {
			$where[]  = "next_followup IS NOT NULL AND next_followup <= %s AND status NOT IN ('client', 'excluded', 'opted_out')";
			$params[] = $today;
		} elseif ( 'overdue' === $args['followup_filter'] ) {
			$where[]  = "next_followup IS NOT NULL AND next_followup < %s AND status NOT IN ('client', 'excluded', 'opted_out')";
			$params[] = $today;
		} elseif ( 'today' === $args['followup_filter'] ) {
			$where[]  = "next_followup = %s AND status NOT IN ('client', 'excluded', 'opted_out')";
			$params[] = $today;
		} elseif ( 'upcoming' === $args['followup_filter'] ) {
			$where[]  = "next_followup IS NOT NULL AND next_followup > %s AND status NOT IN ('client', 'excluded', 'opted_out')";
			$params[] = $today;
		} elseif ( 'all_scheduled' === $args['followup_filter'] ) {
			$where[] = "next_followup IS NOT NULL AND status NOT IN ('client', 'excluded', 'opted_out')";
		} elseif ( 'intl_webform' === $args['followup_filter'] ) {
			$where[] = self::intl_webform_sql() . " AND status NOT IN ('client', 'excluded', 'opted_out')";
		}

		$where_sql = implode( ' AND ', $where );
		$table     = RLM_DB::table( 'leads' );

		$allowed_orderby = array(
			'id'               => 'id',
			'name'             => 'name',
			'type'             => 'type',
			'area'             => 'area',
			'country'          => 'country',
			'segment'          => 'segment',
			'priority_tier'    => 'priority_tier',
			'icp_score'        => 'icp_score',
			'outreach_channel' => 'outreach_channel',
			'phone'            => 'phone',
			'product'          => 'product',
			'status'           => 'status',
			'last_contact'     => 'last_contact',
			'next_followup'    => 'next_followup',
			'score'            => 'score',
			'source'           => 'source',
			'created_at'       => 'created_at',
			'updated_at'       => 'updated_at',
		);
		$orderby_col     = isset( $allowed_orderby[ $args['orderby'] ] ) ? $allowed_orderby[ $args['orderby'] ] : 'created_at';
		$order_dir       = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';
		$order_clause    = ( 'next_followup' === $orderby_col && 'ASC' === $order_dir )
			? 'CASE WHEN next_followup IS NULL THEN 1 ELSE 0 END ASC, next_followup ASC'
			: "{$orderby_col} {$order_dir}";

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total     = empty( $params )
			? (int) $wpdb->get_var( $count_sql ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			: (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		$page     = max( 1, absint( $args['page'] ) );
		$per_page = max( 1, min( 500, absint( $args['per_page'] ) ) );

		if ( ! empty( $args['no_limit'] ) ) {
			$sql = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$order_clause}, id DESC"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = empty( $params )
				? $wpdb->get_results( $sql, ARRAY_A ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				: $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$total_pages = 1;
		} else {
			$offset       = ( $page - 1 ) * $per_page;
			$query_params = array_merge( $params, array( $per_page, $offset ) );
			$sql          = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$order_clause}, id DESC LIMIT %d OFFSET %d"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows         = $wpdb->get_results( $wpdb->prepare( $sql, $query_params ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$total_pages  = $total > 0 ? (int) ceil( $total / $per_page ) : 1;
		}

		return array(
			'items'       => is_array( $rows ) ? $rows : array(),
			'total'       => $total,
			'page'        => $page,
			'per_page'    => $per_page,
			'total_pages' => $total_pages,
		);
	}

	/**
	 * Return distinct values of a safe column for filter dropdowns.
	 *
	 * @param string $column Column name.
	 * @return string[]
	 */
	public static function distinct_values( $column ) {
		global $wpdb;
		$allowed = array( 'area', 'product', 'source', 'type', 'status', 'country', 'segment', 'priority_tier', 'outreach_channel' );
		if ( ! in_array( $column, $allowed, true ) ) {
			return array();
		}
		$table = RLM_DB::table( 'leads' );
		$vals  = $wpdb->get_col( "SELECT DISTINCT {$column} FROM {$table} WHERE {$column} != '' ORDER BY {$column} ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return is_array( $vals ) ? $vals : array();
	}

	/**
	 * Return distinct non-empty areas grouped by lowercase trimmed country.
	 * Matches RLM_Leads::query()'s exact country filter (LOWER(TRIM(country))).
	 *
	 * @return array<string,string[]>
	 */
	public static function areas_by_country() {
		global $wpdb;
		$table = RLM_DB::table( 'leads' );
		$rows  = $wpdb->get_results(
			"SELECT LOWER(TRIM(country)) AS c_key, TRIM(area) AS area_val
			 FROM {$table}
			 WHERE TRIM(area) != ''
			 GROUP BY c_key, area_val
			 ORDER BY area_val ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		$map = array();
		foreach ( (array) $rows as $row ) {
			$c_key = isset( $row['c_key'] ) ? (string) $row['c_key'] : '';
			$area  = isset( $row['area_val'] ) ? (string) $row['area_val'] : '';
			if ( '' === $area ) {
				continue;
			}
			if ( ! isset( $map[ $c_key ] ) ) {
				$map[ $c_key ] = array();
			}
			if ( ! in_array( $area, $map[ $c_key ], true ) ) {
				$map[ $c_key ][] = $area;
			}
		}
		return $map;
	}

	/**
	 * Return distinct areas for a specific country, or all areas when country is empty.
	 *
	 * @param string $country Country filter string.
	 * @return string[]
	 */
	public static function areas_for_country( $country = '' ) {
		$key = strtolower( trim( (string) $country ) );
		if ( '' === $key ) {
			return self::distinct_values( 'area' );
		}
		$map = self::areas_by_country();
		return isset( $map[ $key ] ) ? $map[ $key ] : array();
	}

	/**
	 * Add an activity log entry for a lead.
	 *
	 * @param int    $lead_id Lead ID.
	 * @param string $type    Activity type.
	 * @param string $body    Message body.
	 * @param int    $user_id Optional user ID (defaults to current user).
	 * @return int|false Activity ID or false.
	 */
	public static function add_activity( $lead_id, $type, $body, $user_id = null ) {
		global $wpdb;

		$allowed_types = array_keys( RLM_Helpers::get_activity_type_labels() );
		$type          = sanitize_key( $type );
		if ( ! in_array( $type, $allowed_types, true ) ) {
			$type = 'note';
		}

		if ( null === $user_id ) {
			$user_id = get_current_user_id();
		}

		$ok = $wpdb->insert(
			RLM_DB::table( 'activities' ),
			array(
				'lead_id'    => absint( $lead_id ),
				'user_id'    => absint( $user_id ),
				'type'       => $type,
				'body'       => sanitize_textarea_field( (string) $body ),
				'created_at' => RLM_Helpers::now(),
			),
			array( '%d', '%d', '%s', '%s', '%s' )
		);

		$new_activity_id = $ok ? (int) $wpdb->insert_id : false;

		if ( $ok && absint( $lead_id ) > 0 ) {
			RLM_Scoring::recalculate( absint( $lead_id ) );
		}

		return $new_activity_id;
	}

	/**
	 * Fetch activities for a lead (newest first).
	 *
	 * @param int $lead_id Lead ID.
	 * @param int $limit   Max items.
	 * @return array[]
	 */
	public static function get_activities( $lead_id, $limit = 100 ) {
		global $wpdb;
		$activities = RLM_DB::table( 'activities' );
		$rows       = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$activities} WHERE lead_id = %d ORDER BY created_at DESC, id DESC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				absint( $lead_id ),
				max( 1, min( 500, absint( $limit ) ) )
			),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Apply bulk action on lead IDs.
	 *
	 * @param string $action Bulk action (change_status, assign, delete, add_tag, remove_tag, opt_out, opt_in, set_product, set_followup).
	 * @param int[]  $ids    Lead IDs.
	 * @param array  $params Additional params (status, assigned_to, tags, product, next_followup).
	 * @return int Affected count.
	 */
	public static function bulk_action( $action, $ids, $params = array() ) {
		$ids   = array_values( array_filter( array_map( 'absint', (array) $ids ) ) );
		$count = 0;
		if ( empty( $ids ) ) {
			return 0;
		}

		foreach ( $ids as $id ) {
			if ( 'change_status' === $action && ! empty( $params['status'] ) ) {
				$status = sanitize_key( $params['status'] );
				$res    = self::update( $id, array( 'status' => $status ) );
				if ( ! is_wp_error( $res ) ) {
					$count++;
				}
			} elseif ( 'assign' === $action && isset( $params['assigned_to'] ) ) {
				$res = self::update( $id, array( 'assigned_to' => absint( $params['assigned_to'] ) ) );
				if ( ! is_wp_error( $res ) ) {
					$count++;
				}
			} elseif ( 'add_tag' === $action && ! empty( $params['tags'] ) ) {
				if ( self::add_tags( $id, $params['tags'] ) ) {
					$count++;
				}
			} elseif ( 'remove_tag' === $action && ! empty( $params['tags'] ) ) {
				if ( self::remove_tags( $id, $params['tags'] ) ) {
					$count++;
				}
			} elseif ( 'opt_out' === $action || 'opt_in' === $action ) {
				$fields = array( 'opt_out' => 'opt_out' === $action ? 1 : 0 );
				if ( 'opt_out' === $action ) {
					$fields['status'] = 'opted_out';
				} else {
					$current = self::get( $id );
					if ( $current && 'opted_out' === $current['status'] ) {
						$fields['status'] = 'new';
					}
				}
				$res = self::update( $id, $fields );
				if ( ! is_wp_error( $res ) ) {
					$count++;
				}
			} elseif ( 'set_product' === $action && isset( $params['product'] ) && '' !== trim( (string) $params['product'] ) ) {
				$res = self::update( $id, array( 'product' => sanitize_text_field( $params['product'] ) ) );
				if ( ! is_wp_error( $res ) ) {
					$count++;
				}
			} elseif ( 'set_followup' === $action && ! empty( $params['next_followup'] ) ) {
				$res = self::update( $id, array( 'next_followup' => $params['next_followup'] ) );
				if ( ! is_wp_error( $res ) ) {
					$count++;
				}
			} elseif ( 'delete' === $action ) {
				if ( self::delete( $id ) ) {
					$count++;
				}
			}
		}

		return $count;
	}

	/**
	 * Stream filtered leads as a downloadable UTF-8 CSV (with BOM for Excel/Bangla compatibility).
	 *
	 * @param array $filters Filter arguments matching query().
	 */
	public static function export_csv( $filters = array() ) {
		$filters['no_limit'] = true;
		$result              = self::query( $filters );
		$leads               = $result['items'];

		$filename = 'royal-leads-' . gmdate( 'Y-m-d-His' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . $filename );

		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			return;
		}

		// UTF-8 BOM so Microsoft Excel renders Bangla cleanly.
		fwrite( $out, "\xEF\xBB\xBF" );

		$table   = self::export_table( $leads );
		$headers = $table['headers'];
		fputcsv( $out, $headers );

		foreach ( $table['rows'] as $row ) {
			fputcsv( $out, $row );
		}

		fclose( $out );
	}

	/**
	 * Export dispatcher: stream leads as csv or xlsx.
	 *
	 * @param array  $filters Filter arguments matching query().
	 * @param string $format  'csv' or 'xlsx'.
	 */
	public static function export( $filters = array(), $format = 'csv' ) {
		if ( 'xlsx' === $format && class_exists( 'RLM_Exchange' ) && RLM_Exchange::xlsx_supported() ) {
			$filters['no_limit'] = true;
			$result              = self::query( $filters );
			$table               = self::export_table( $result['items'], false );
			RLM_Exchange::stream_xlsx( 'royal-leads-' . gmdate( 'Y-m-d-His' ) . '.xlsx', $table['headers'], $table['rows'] );
			return;
		}
		self::export_csv( $filters );
	}

	/**
	 * Build the export header row and data rows for a set of leads.
	 *
	 * @param array[] $leads    Lead rows.
	 * @param bool    $csv_safe Whether to neutralize spreadsheet formula injection in cells.
	 * @return array{headers:string[],rows:array[]}
	 */
	public static function export_table( $leads, $csv_safe = true ) {
		$columns = array(
			'id',
			'name',
			'type',
			'area',
			'address',
			'phone',
			'email',
			'website',
			'contact_form_url',
			'facebook',
			'country',
			'segment',
			'priority_tier',
			'icp_score',
			'buying_signal',
			'relevant_offer',
			'outreach_channel',
			'confirmation_evidence',
			'product',
			'source',
			'status',
			'whatsapp_status',
			'opt_out',
			'assigned_to',
			'last_contact',
			'next_followup',
			'notes',
			'tags',
			'score',
			'created_at',
		);
		$custom  = RLM_Settings::get_custom_fields();
		$headers = $columns;
		foreach ( $custom as $key => $label ) {
			$headers[] = 'cf_' . $key;
		}

		$rows = array();
		foreach ( $leads as $lead ) {
			$row = array();
			foreach ( $columns as $col ) {
				$value = isset( $lead[ $col ] ) ? $lead[ $col ] : '';
				if ( 'tags' === $col ) {
					$value = implode( ', ', RLM_Helpers::decode_tags( $value ) );
				}
				$row[] = $csv_safe ? RLM_Helpers::csv_safe_cell( $value ) : (string) $value;
			}
			$cf = self::get_custom_fields_of( $lead );
			foreach ( $custom as $key => $label ) {
				$value = isset( $cf[ $key ] ) ? $cf[ $key ] : '';
				$row[] = $csv_safe ? RLM_Helpers::csv_safe_cell( $value ) : (string) $value;
			}
			$rows[] = $row;
		}

		return array(
			'headers' => $headers,
			'rows'    => $rows,
		);
	}

	/**
	 * Parse a CSV string into header row + data rows.
	 *
	 * @param string $csv_content Raw CSV content.
	 * @return array{headers:string[],rows:array[]}
	 */
	public static function parse_csv_content( $csv_content ) {
		$max_rows = 10000;
		$csv_content = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $csv_content );

		$stream = fopen( 'php://temp', 'r+' );
		if ( false === $stream ) {
			return array(
				'headers'   => array(),
				'rows'      => array(),
				'truncated' => false,
			);
		}
		fwrite( $stream, $csv_content );
		rewind( $stream );

		$headers   = array();
		$rows      = array();
		$truncated = false;

		while ( false !== ( $data = fgetcsv( $stream, 0, ',' ) ) ) {
			// Skip completely empty rows.
			$non_empty = array_filter(
				$data,
				function ( $v ) {
					return '' !== trim( (string) $v );
				}
			);
			if ( empty( $non_empty ) ) {
				continue;
			}
			if ( empty( $headers ) ) {
				$headers = array_map(
					function ( $h ) {
						return trim( (string) $h );
					},
					$data
				);
			} else {
				if ( count( $rows ) >= $max_rows ) {
					$truncated = true;
					break;
				}
				$rows[] = $data;
			}
		}

		fclose( $stream );

		return array(
			'headers'   => $headers,
			'rows'      => $rows,
			'truncated' => $truncated,
		);
	}

	/**
	 * Import parsed CSV rows according to column mapping and duplicate strategy.
	 *
	 * @param array[] $rows           Indexed CSV data rows.
	 * @param array   $column_map     Map of lead_field => csv_column_index (or -1 to ignore).
	 * @param string  $duplicate_mode 'skip' or 'update'.
	 * @param array   $defaults       Optional default values (source, product, type, status).
	 * @return array{added:int,updated:int,skipped:int,failed:int,errors:string[]}
	 */
	public static function import_rows( $rows, $column_map, $duplicate_mode = 'skip', $defaults = array() ) {
		$report = array(
			'added'   => 0,
			'updated' => 0,
			'skipped' => 0,
			'failed'  => 0,
			'errors'  => array(),
		);

		$duplicate_mode = 'update' === $duplicate_mode ? 'update' : 'skip';
		$row_num        = 1;

		foreach ( $rows as $row ) {
			$row_num++;
			$lead_data = array();

			foreach ( $column_map as $field => $col_index ) {
				if ( '' === $col_index || null === $col_index || (int) $col_index < 0 ) {
					continue;
				}
				$idx                 = (int) $col_index;
				$lead_data[ $field ] = isset( $row[ $idx ] ) ? trim( (string) $row[ $idx ] ) : '';
			}

			foreach ( array( 'source', 'product', 'type', 'status', 'country', 'outreach_channel', 'segment', 'priority_tier' ) as $def_key ) {
				if ( ( ! isset( $lead_data[ $def_key ] ) || '' === $lead_data[ $def_key ] ) && ! empty( $defaults[ $def_key ] ) ) {
					$lead_data[ $def_key ] = sanitize_text_field( $defaults[ $def_key ] );
				}
			}

			$raw_phone   = isset( $lead_data['phone'] ) ? $lead_data['phone'] : '';
			$normalized  = RLM_Helpers::normalize_phone( $raw_phone );
			$raw_website = isset( $lead_data['website'] ) ? trim( (string) $lead_data['website'] ) : '';
			$raw_email   = isset( $lead_data['email'] ) ? trim( (string) $lead_data['email'] ) : '';

			if ( '' !== $normalized && ! RLM_Helpers::is_valid_phone( $normalized ) ) {
				$report['failed']++;
				if ( count( $report['errors'] ) < 50 ) {
					$report['errors'][] = sprintf(
						/* translators: 1: row number, 2: invalid phone */
						__( 'Row %1$d: invalid phone "%2$s".', 'royal-lead-manager' ),
						$row_num,
						$raw_phone
					);
				}
				continue;
			}

			if ( '' === $normalized && '' === $raw_website && '' === $raw_email ) {
				$report['failed']++;
				if ( count( $report['errors'] ) < 50 ) {
					$report['errors'][] = sprintf(
						/* translators: %d: row number */
						__( 'Row %d: missing phone, website, or email.', 'royal-lead-manager' ),
						$row_num
					);
				}
				continue;
			}

			if ( empty( $lead_data['name'] ) ) {
				$report['failed']++;
				if ( count( $report['errors'] ) < 50 ) {
					$report['errors'][] = sprintf(
						/* translators: %d: row number */
						__( 'Row %d: missing name.', 'royal-lead-manager' ),
						$row_num
					);
				}
				continue;
			}

			$lead_data['phone'] = $normalized;
			$existing           = '' !== $normalized
				? self::find_by_phone( $normalized )
				: ( '' !== $raw_website ? self::find_by_website_domain( $raw_website ) : null );

			if ( $existing ) {
				if ( 'skip' === $duplicate_mode ) {
					$report['skipped']++;
					continue;
				}

				// Update mode: only overwrite fields that were mapped and non-empty.
				// Never downgrade opt_out or protected statuses (opted_out / excluded) via import.
				$update_payload   = array();
				$existing_opt_out = ! empty( $existing['opt_out'] );
				$existing_status  = isset( $existing['status'] ) ? (string) $existing['status'] : '';

				foreach ( $lead_data as $k => $v ) {
					if ( 'phone' === $k || ( '' === $normalized && 'website' === $k ) ) {
						continue;
					}
					if ( 'opt_out' === $k && $existing_opt_out && empty( $v ) ) {
						continue;
					}
					if ( 'status' === $k && ( $existing_opt_out || in_array( $existing_status, array( 'opted_out', 'excluded' ), true ) ) ) {
						continue;
					}
					if ( '' !== $v ) {
						$update_payload[ $k ] = $v;
					}
				}
				$res = self::update( (int) $existing['id'], $update_payload );
				if ( is_wp_error( $res ) ) {
					$report['failed']++;
					if ( count( $report['errors'] ) < 50 ) {
						$report['errors'][] = sprintf(
							/* translators: 1: row number, 2: error message */
							__( 'Row %1$d: %2$s', 'royal-lead-manager' ),
							$row_num,
							$res->get_error_message()
						);
					}
				} else {
					$report['updated']++;
				}
				continue;
			}

			$res = self::create( $lead_data );
			if ( is_wp_error( $res ) ) {
				$report['failed']++;
				if ( count( $report['errors'] ) < 50 ) {
					$report['errors'][] = sprintf(
						/* translators: 1: row number, 2: error message */
						__( 'Row %1$d: %2$s', 'royal-lead-manager' ),
						$row_num,
						$res->get_error_message()
					);
				}
			} else {
				$report['added']++;
			}
		}

		return $report;
	}

	/**
	 * Fetch a published Google Sheets CSV URL safely.
	 *
	 * @param string $url Google Sheets CSV URL.
	 * @return string|WP_Error Raw CSV text or WP_Error.
	 */
	public static function fetch_google_sheets_csv( $url ) {
		$url = esc_url_raw( trim( (string) $url ) );
		if ( empty( $url ) || ! preg_match( '/^https:\/\//i', $url ) ) {
			return new WP_Error( 'invalid_url', __( 'Please enter a valid HTTPS Google Sheets CSV URL.', 'royal-lead-manager' ) );
		}

		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( '' === $host || ( 'docs.google.com' !== $host && ! preg_match( '/\.googleusercontent\.com$/', $host ) ) ) {
			return new WP_Error( 'invalid_host', __( 'URL must be a published Google Sheets link (docs.google.com or *.googleusercontent.com).', 'royal-lead-manager' ) );
		}

		// Convert standard view URL with gid/id to export CSV format if user pasted a regular sheet link.
		if ( 'docs.google.com' === $host && false !== strpos( $url, '/spreadsheets/d/' ) && false === strpos( $url, 'output=csv' ) && false === strpos( $url, 'format=csv' ) ) {
			if ( preg_match( '#/spreadsheets/d/([a-zA-Z0-9\-_]+)#', $url, $m ) ) {
				$gid = '0';
				if ( preg_match( '/[?#&]gid=(\d+)/', $url, $gm ) ) {
					$gid = $gm[1];
				}
				$url = 'https://docs.google.com/spreadsheets/d/' . $m[1] . '/export?format=csv&gid=' . $gid;
			}
		}

		$max_bytes = 5 * 1024 * 1024;
		$response  = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 20,
				'redirection'         => 3,
				'sslverify'           => true,
				'limit_response_size' => $max_bytes,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return new WP_Error(
				'http_error',
				sprintf(
					/* translators: %d: HTTP status code */
					__( 'Could not fetch Google Sheet CSV (HTTP %d). Ensure it is published to the web as CSV.', 'royal-lead-manager' ),
					$code
				)
			);
		}

		$body = wp_remote_retrieve_body( $response );
		if ( '' === trim( $body ) ) {
			return new WP_Error( 'empty_csv', __( 'The Google Sheet CSV response was empty.', 'royal-lead-manager' ) );
		}

		return $body;
	}

	/**
	 * Gather dashboard statistics and report breakdowns.
	 *
	 * @return array
	 */
	public static function get_stats() {
		global $wpdb;

		$leads      = RLM_DB::table( 'leads' );
		$activities = RLM_DB::table( 'activities' );
		$today      = RLM_Helpers::today();

		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$leads}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$status_rows = $wpdb->get_results( "SELECT status, COUNT(*) AS cnt FROM {$leads} GROUP BY status", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by_status   = array();
		foreach ( (array) $status_rows as $r ) {
			$by_status[ $r['status'] ] = (int) $r['cnt'];
		}

		$type_rows = $wpdb->get_results( "SELECT type, COUNT(*) AS cnt FROM {$leads} GROUP BY type ORDER BY cnt DESC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by_type   = array();
		foreach ( (array) $type_rows as $r ) {
			$by_type[ $r['type'] ] = (int) $r['cnt'];
		}

		$product_rows = $wpdb->get_results( "SELECT IF(product = '', 'Unspecified', product) AS product, COUNT(*) AS cnt FROM {$leads} GROUP BY product ORDER BY cnt DESC LIMIT 12", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by_product   = array();
		foreach ( (array) $product_rows as $r ) {
			$by_product[ $r['product'] ] = (int) $r['cnt'];
		}

		$country_rows = $wpdb->get_results( "SELECT IF(TRIM(country) = '', 'Unspecified', TRIM(country)) AS country_lbl, COUNT(*) AS cnt FROM {$leads} GROUP BY country_lbl ORDER BY cnt DESC LIMIT 15", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by_country   = array();
		foreach ( (array) $country_rows as $r ) {
			$by_country[ $r['country_lbl'] ] = (int) $r['cnt'];
		}

		$channel_rows        = $wpdb->get_results( "SELECT IF(TRIM(outreach_channel) = '', 'unspecified', LOWER(TRIM(outreach_channel))) AS ch_lbl, COUNT(*) AS cnt FROM {$leads} GROUP BY ch_lbl ORDER BY cnt DESC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by_outreach_channel = array();
		foreach ( (array) $channel_rows as $r ) {
			$by_outreach_channel[ $r['ch_lbl'] ] = (int) $r['cnt'];
		}

		$source_rows = $wpdb->get_results(
			"SELECT IF(source = '', 'Unspecified', source) AS src,
			        COUNT(*) AS total_cnt,
			        SUM(CASE WHEN status = 'client' THEN 1 ELSE 0 END) AS won_cnt
			 FROM {$leads}
			 GROUP BY src
			 ORDER BY total_cnt DESC
			 LIMIT 10", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		$by_source   = array();
		foreach ( (array) $source_rows as $r ) {
			$t = (int) $r['total_cnt'];
			$w = (int) $r['won_cnt'];
			$by_source[] = array(
				'source' => $r['src'],
				'total'  => $t,
				'won'    => $w,
				'rate'   => $t > 0 ? round( ( $w / $t ) * 100, 1 ) : 0,
			);
		}

		$wa_rows     = $wpdb->get_results( "SELECT whatsapp_status, COUNT(*) AS cnt FROM {$leads} GROUP BY whatsapp_status", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by_whatsapp = array(
			'yes'     => 0,
			'no'      => 0,
			'unknown' => 0,
		);
		foreach ( (array) $wa_rows as $r ) {
			$by_whatsapp[ $r['whatsapp_status'] ] = (int) $r['cnt'];
		}

		$followups_due_today = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$leads} WHERE next_followup = %s AND status NOT IN ('client', 'excluded', 'opted_out')", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$today
			)
		);
		$followups_overdue   = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$leads} WHERE next_followup IS NOT NULL AND next_followup < %s AND status NOT IN ('client', 'excluded', 'opted_out')", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$today
			)
		);
		$opted_out_count     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$leads} WHERE opt_out = 1" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		// Last 30 days activity counts by date.
		$start_date = RLM_Helpers::add_days( $today, -29 );
		$act_rows   = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE(created_at) AS d, COUNT(*) AS cnt FROM {$activities} WHERE DATE(created_at) >= %s GROUP BY DATE(created_at) ORDER BY d ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$start_date
			),
			ARRAY_A
		);
		$act_map    = array();
		foreach ( (array) $act_rows as $r ) {
			$act_map[ $r['d'] ] = (int) $r['cnt'];
		}

		$activity_30d = array();
		for ( $i = 29; $i >= 0; $i-- ) {
			$date           = RLM_Helpers::add_days( $today, -$i );
			$activity_30d[] = array(
				'date'  => $date,
				'label' => gmdate( 'M j', strtotime( $date ) ),
				'count' => isset( $act_map[ $date ] ) ? $act_map[ $date ] : 0,
			);
		}

		return array(
			'total'               => $total,
			'new'                 => isset( $by_status['new'] ) ? $by_status['new'] : 0,
			'batch_given'         => isset( $by_status['batch_given'] ) ? $by_status['batch_given'] : 0,
			'contacted'           => isset( $by_status['contacted'] ) ? $by_status['contacted'] : 0,
			'replied'             => isset( $by_status['replied'] ) ? $by_status['replied'] : 0,
			'demos'               => isset( $by_status['demo_booked'] ) ? $by_status['demo_booked'] : 0,
			'proposal_sent'       => isset( $by_status['proposal_sent'] ) ? $by_status['proposal_sent'] : 0,
			'clients'             => isset( $by_status['client'] ) ? $by_status['client'] : 0,
			'excluded'            => isset( $by_status['excluded'] ) ? $by_status['excluded'] : 0,
			'opted_out'           => $opted_out_count,
			'followups_due_today' => $followups_due_today,
			'followups_overdue'   => $followups_overdue,
			'whatsapp_yes'        => $by_whatsapp['yes'],
			'whatsapp_no'         => $by_whatsapp['no'],
			'whatsapp_unknown'    => $by_whatsapp['unknown'],
			'by_status'           => $by_status,
			'by_type'             => $by_type,
			'by_product'          => $by_product,
			'by_country'          => $by_country,
			'by_outreach_channel' => $by_outreach_channel,
			'by_source'           => $by_source,
			'activity_30d'        => $activity_30d,
		);
	}
}
