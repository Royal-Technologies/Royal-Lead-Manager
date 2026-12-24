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
	 * Sanitize and validate lead input fields.
	 *
	 * @param array $input      Raw lead data.
	 * @param bool  $is_update  True if updating existing lead.
	 * @param int   $exclude_id Lead ID being updated.
	 * @return array|WP_Error Sanitized array ready for DB or WP_Error.
	 */
	public static function sanitize_and_validate( $input, $is_update = false, $exclude_id = 0 ) {
		$errors = array();
		$data   = array();

		if ( ! $is_update || array_key_exists( 'name', $input ) ) {
			$name = isset( $input['name'] ) ? sanitize_text_field( $input['name'] ) : '';
			if ( '' === $name ) {
				$errors['name'] = __( 'Institution / lead name is required.', 'royal-lead-manager' );
			}
			$data['name'] = $name;
		}

		if ( ! $is_update || array_key_exists( 'phone', $input ) ) {
			$raw_phone  = isset( $input['phone'] ) ? (string) $input['phone'] : '';
			$normalized = RLM_Helpers::normalize_phone( $raw_phone );
			if ( ! RLM_Helpers::is_valid_bd_phone( $normalized ) ) {
				$errors['phone'] = __( 'Please enter a valid Bangladeshi mobile number (01XXXXXXXXX).', 'royal-lead-manager' );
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
			$data['phone'] = $normalized;
		}

		if ( ! $is_update || array_key_exists( 'email', $input ) ) {
			$raw_email = isset( $input['email'] ) ? trim( (string) $input['email'] ) : '';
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

		$text_fields = array( 'area', 'product', 'source' );
		foreach ( $text_fields as $field ) {
			if ( ! $is_update || array_key_exists( $field, $input ) ) {
				$data[ $field ] = isset( $input[ $field ] ) ? sanitize_text_field( $input[ $field ] ) : '';
			}
		}

		if ( ! $is_update || array_key_exists( 'address', $input ) ) {
			$data['address'] = isset( $input['address'] ) ? sanitize_textarea_field( $input['address'] ) : '';
		}

		if ( ! $is_update || array_key_exists( 'notes', $input ) ) {
			$data['notes'] = isset( $input['notes'] ) ? sanitize_textarea_field( $input['notes'] ) : '';
		}

		foreach ( array( 'website', 'facebook' ) as $url_field ) {
			if ( ! $is_update || array_key_exists( $url_field, $input ) ) {
				$raw_url = isset( $input[ $url_field ] ) ? trim( (string) $input[ $url_field ] ) : '';
				if ( '' !== $raw_url && ! preg_match( '/^https?:\/\//i', $raw_url ) ) {
					$raw_url = 'https://' . $raw_url;
				}
				$data[ $url_field ] = '' === $raw_url ? '' : esc_url_raw( $raw_url );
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

		foreach ( array( 'last_contact', 'next_followup' ) as $date_field ) {
			if ( ! $is_update || array_key_exists( $date_field, $input ) ) {
				$sanitized           = isset( $input[ $date_field ] ) ? RLM_Helpers::sanitize_date( $input[ $date_field ] ) : '';
				$data[ $date_field ] = '' === $sanitized ? null : $sanitized;
			}
		}

		if ( ! empty( $errors ) ) {
			$code = isset( $errors['phone'] ) && false !== strpos( $errors['phone'], 'Duplicate' ) ? 'duplicate_phone' : 'validation_error';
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

		return (int) $wpdb->insert_id;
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
		}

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

		return (bool) $deleted;
	}

	/**
	 * Map lead columns to wpdb format specifiers.
	 *
	 * @param array $data Column => value map.
	 * @return string[]
	 */
	private static function get_column_formats( $data ) {
		$int_cols = array( 'opt_out', 'assigned_to' );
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
	 * Query leads with filters, search, sorting, and pagination.
	 *
	 * @param array $args Query arguments.
	 * @return array{items:array[],total:int,page:int,per_page:int,total_pages:int}
	 */
	public static function query( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'search'          => '',
			'type'            => '',
			'product'         => '',
			'status'          => '',
			'whatsapp_status' => '',
			'area'            => '',
			'opt_out'         => '',
			'exclude_opt_out' => false,
			'exclude_blocked' => false,
			'require_email'   => false,
			'assigned_to'     => 0,
			'followup_filter' => '',
			'orderby'         => 'created_at',
			'order'           => 'DESC',
			'page'            => 1,
			'per_page'        => 25,
			'no_limit'        => false,
		);
		$args     = wp_parse_args( $args, $defaults );

		$where  = array( '1=1' );
		$params = array();

		if ( '' !== trim( (string) $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( trim( (string) $args['search'] ) ) . '%';
			$where[]  = '(name LIKE %s OR phone LIKE %s OR email LIKE %s OR area LIKE %s OR product LIKE %s OR notes LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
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
		}

		$where_sql = implode( ' AND ', $where );
		$table     = RLM_DB::table( 'leads' );

		$allowed_orderby = array(
			'id'            => 'id',
			'name'          => 'name',
			'type'          => 'type',
			'area'          => 'area',
			'phone'         => 'phone',
			'product'       => 'product',
			'status'        => 'status',
			'last_contact'  => 'last_contact',
			'next_followup' => 'next_followup',
			'created_at'    => 'created_at',
			'updated_at'    => 'updated_at',
		);
		$orderby_col     = isset( $allowed_orderby[ $args['orderby'] ] ) ? $allowed_orderby[ $args['orderby'] ] : 'created_at';
		$order_dir       = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total     = empty( $params )
			? (int) $wpdb->get_var( $count_sql ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			: (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		$page     = max( 1, absint( $args['page'] ) );
		$per_page = max( 1, min( 500, absint( $args['per_page'] ) ) );

		if ( ! empty( $args['no_limit'] ) ) {
			$sql = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$orderby_col} {$order_dir}, id DESC"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = empty( $params )
				? $wpdb->get_results( $sql, ARRAY_A ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				: $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$total_pages = 1;
		} else {
			$offset       = ( $page - 1 ) * $per_page;
			$query_params = array_merge( $params, array( $per_page, $offset ) );
			$sql          = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$orderby_col} {$order_dir}, id DESC LIMIT %d OFFSET %d"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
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
	 * Return distinct values of a safe column (area, product, source) for filter dropdowns.
	 *
	 * @param string $column Column name.
	 * @return string[]
	 */
	public static function distinct_values( $column ) {
		global $wpdb;
		$allowed = array( 'area', 'product', 'source', 'type', 'status' );
		if ( ! in_array( $column, $allowed, true ) ) {
			return array();
		}
		$table = RLM_DB::table( 'leads' );
		$vals  = $wpdb->get_col( "SELECT DISTINCT {$column} FROM {$table} WHERE {$column} != '' ORDER BY {$column} ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return is_array( $vals ) ? $vals : array();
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

		return $ok ? (int) $wpdb->insert_id : false;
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
	 * @param string $action Bulk action (change_status, assign, delete).
	 * @param int[]  $ids    Lead IDs.
	 * @param array  $params Additional params (status, assigned_to).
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

		$headers = array(
			'id',
			'name',
			'type',
			'area',
			'address',
			'phone',
			'email',
			'website',
			'facebook',
			'product',
			'source',
			'status',
			'whatsapp_status',
			'opt_out',
			'assigned_to',
			'last_contact',
			'next_followup',
			'notes',
			'created_at',
		);
		fputcsv( $out, $headers );

		foreach ( $leads as $lead ) {
			$row = array();
			foreach ( $headers as $col ) {
				$row[] = RLM_Helpers::csv_safe_cell( isset( $lead[ $col ] ) ? $lead[ $col ] : '' );
			}
			fputcsv( $out, $row );
		}

		fclose( $out );
	}

	/**
	 * Parse a CSV string into header row + data rows.
	 *
	 * @param string $csv_content Raw CSV content.
	 * @return array{headers:string[],rows:array[]}
	 */
	public static function parse_csv_content( $csv_content ) {
		// Remove UTF-8 BOM if present.
		$csv_content = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $csv_content );

		$stream = fopen( 'php://temp', 'r+' );
		if ( false === $stream ) {
			return array(
				'headers' => array(),
				'rows'    => array(),
			);
		}
		fwrite( $stream, $csv_content );
		rewind( $stream );

		$headers = array();
		$rows    = array();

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
				$rows[] = $data;
			}
		}

		fclose( $stream );

		return array(
			'headers' => $headers,
			'rows'    => $rows,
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

			foreach ( array( 'source', 'product', 'type', 'status' ) as $def_key ) {
				if ( ( ! isset( $lead_data[ $def_key ] ) || '' === $lead_data[ $def_key ] ) && ! empty( $defaults[ $def_key ] ) ) {
					$lead_data[ $def_key ] = sanitize_text_field( $defaults[ $def_key ] );
				}
			}

			$raw_phone  = isset( $lead_data['phone'] ) ? $lead_data['phone'] : '';
			$normalized = RLM_Helpers::normalize_phone( $raw_phone );

			if ( ! RLM_Helpers::is_valid_bd_phone( $normalized ) ) {
				$report['failed']++;
				if ( count( $report['errors'] ) < 50 ) {
					$report['errors'][] = sprintf(
						/* translators: 1: row number, 2: invalid phone */
						__( 'Row %1$d: invalid BD phone "%2$s".', 'royal-lead-manager' ),
						$row_num,
						$raw_phone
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
			$existing           = self::find_by_phone( $normalized );

			if ( $existing ) {
				if ( 'skip' === $duplicate_mode ) {
					$report['skipped']++;
					continue;
				}

				// Update mode: only overwrite fields that were mapped and non-empty.
				$update_payload = array();
				foreach ( $lead_data as $k => $v ) {
					if ( 'phone' === $k ) {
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

		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! $host || ( false === stripos( $host, 'google.com' ) && false === stripos( $host, 'googleusercontent.com' ) ) ) {
			return new WP_Error( 'invalid_host', __( 'URL must be a published Google Sheets link (docs.google.com).', 'royal-lead-manager' ) );
		}

		// Convert standard view URL with gid/id to export CSV format if user pasted a regular sheet link.
		if ( false !== strpos( $url, 'docs.google.com/spreadsheets/d/' ) && false === strpos( $url, 'output=csv' ) && false === strpos( $url, 'format=csv' ) ) {
			if ( preg_match( '#/spreadsheets/d/([a-zA-Z0-9\-_]+)#', $url, $m ) ) {
				$gid = '0';
				if ( preg_match( '/[?#&]gid=(\d+)/', $url, $gm ) ) {
					$gid = $gm[1];
				}
				$url = 'https://docs.google.com/spreadsheets/d/' . $m[1] . '/export?format=csv&gid=' . $gid;
			}
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 20,
				'redirection' => 5,
				'sslverify'   => true,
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
			'activity_30d'        => $activity_30d,
		);
	}
}
