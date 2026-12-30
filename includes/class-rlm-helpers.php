<?php
/**
 * Shared helper utilities for Royal Lead Manager.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Helpers {

	/**
	 * Normalize a phone number.
	 * - Bangladeshi mobile numbers (+880 / 00880 / 880 / 1XXXXXXXXX / 01XXXXXXXXX) normalize to 01XXXXXXXXX.
	 * - International E.164 numbers starting with '+' (e.g. +1 415 555 0199) normalize to +<digits>.
	 *
	 * @param string $raw Raw phone number.
	 * @return string Normalized phone string (may be invalid if input is bad).
	 */
	public static function normalize_phone( $raw ) {
		$phone = trim( (string) $raw );
		if ( '' === $phone ) {
			return '';
		}

		// Convert Bangla digits to ASCII digits if entered in Bangla.
		$bangla_digits = array( '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' );
		$ascii_digits  = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		$phone         = str_replace( $bangla_digits, $ascii_digits, $phone );

		// Strip spaces, dashes, dots, parentheses, slashes.
		$phone = preg_replace( '/[\s\-\.\(\)\/]+/', '', $phone );

		// Handle Bangladeshi international prefix variants first so BD numbers stay 01XXXXXXXXX.
		if ( 0 === strpos( $phone, '+880' ) ) {
			$phone = substr( $phone, 4 );
		} elseif ( 0 === strpos( $phone, '00880' ) ) {
			$phone = substr( $phone, 5 );
		} elseif ( 0 === strpos( $phone, '880' ) && strlen( $phone ) >= 13 ) {
			$phone = substr( $phone, 3 );
		} elseif ( 0 === strpos( $phone, '+' ) ) {
			// International E.164 format: keep leading '+' and digits only.
			return '+' . preg_replace( '/\D+/', '', substr( $phone, 1 ) );
		}

		// Keep digits only after prefix removal.
		$phone = preg_replace( '/\D+/', '', $phone );

		// If stripped leading 0 (e.g., from +88017... or Excel export), restore it.
		if ( 10 === strlen( $phone ) && 0 === strpos( $phone, '1' ) ) {
			$phone = '0' . $phone;
		}

		return $phone;
	}

	/**
	 * Validate a normalized Bangladeshi mobile number (01[3-9]XXXXXXXX).
	 *
	 * @param string $normalized Normalized phone number.
	 * @return bool
	 */
	public static function is_valid_bd_phone( $normalized ) {
		return (bool) preg_match( '/^01[3-9]\d{8}$/', (string) $normalized );
	}

	/**
	 * Validate a normalized international E.164 phone number (+ followed by 7 to 15 digits, non-zero country code).
	 *
	 * @param string $normalized Normalized phone number.
	 * @return bool
	 */
	public static function is_valid_e164_phone( $normalized ) {
		return (bool) preg_match( '/^\+[1-9]\d{6,14}$/', (string) $normalized );
	}

	/**
	 * Validate either a Bangladeshi mobile number (01XXXXXXXXX) or an international E.164 number (+...).
	 *
	 * @param string $normalized Normalized phone number.
	 * @return bool
	 */
	public static function is_valid_phone( $normalized ) {
		return self::is_valid_bd_phone( $normalized ) || self::is_valid_e164_phone( $normalized );
	}

	/**
	 * Convert a normalized phone number (01XXXXXXXXX or +E.164) to digits-only international form.
	 *
	 * @param string $phone Raw or normalized phone number.
	 * @return string
	 */
	public static function phone_to_international( $phone ) {
		$normalized = self::normalize_phone( $phone );
		if ( '' === $normalized ) {
			return '';
		}
		if ( self::is_valid_bd_phone( $normalized ) ) {
			return '88' . $normalized;
		}
		if ( self::is_valid_e164_phone( $normalized ) ) {
			return substr( $normalized, 1 );
		}
		return preg_replace( '/\D+/', '', $normalized );
	}

	/**
	 * Extract and normalize the domain (host without leading www.) from a website URL.
	 *
	 * @param string $url Raw URL or domain string.
	 * @return string Lowercase normalized domain, or empty string if unparseable.
	 */
	public static function normalize_domain( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		if ( ! preg_match( '/^https?:\/\//i', $url ) ) {
			$url = 'https://' . $url;
		}
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			return '';
		}
		$host = strtolower( rtrim( trim( $host ), '.' ) );
		$host = (string) preg_replace( '/^www\./', '', $host );
		if ( '' === $host || false === strpos( $host, '.' ) ) {
			return '';
		}
		return $host;
	}

	/**
	 * Normalize a URL field (prepends https:// when scheme is omitted, allows http/https only).
	 *
	 * @param string $raw Raw URL input.
	 * @return string
	 */
	public static function normalize_url( $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return '';
		}
		if ( ! preg_match( '/^https?:\/\//i', $raw ) ) {
			$raw = 'https://' . $raw;
		}
		return esc_url_raw( $raw, array( 'http', 'https' ) );
	}

	/**
	 * Return allowed outreach channel slugs and display labels.
	 *
	 * @return array<string,string>
	 */
	public static function get_outreach_channels() {
		return array(
			'whatsapp' => __( 'WhatsApp', 'royal-lead-manager' ),
			'sms'      => __( 'SMS', 'royal-lead-manager' ),
			'email'    => __( 'Email', 'royal-lead-manager' ),
			'web_form' => __( 'Web Form', 'royal-lead-manager' ),
			'phone'    => __( 'Phone', 'royal-lead-manager' ),
		);
	}

	/**
	 * Check whether a country value represents Bangladesh (or is empty/unspecified for legacy leads).
	 *
	 * @param string $country Country string.
	 * @return bool
	 */
	public static function is_bangladesh_country( $country ) {
		$norm = strtolower( trim( (string) $country ) );
		return '' === $norm || in_array( $norm, array( 'bangladesh', 'bd', 'bgd' ), true );
	}

	/**
	 * Build a safe wa.me click-to-chat URL with pre-filled text.
	 * Strictly manual click-to-chat link — no automation or API sending.
	 *
	 * @param string $phone   Phone number.
	 * @param string $message Message text.
	 * @return string
	 */
	public static function build_whatsapp_url( $phone, $message = '' ) {
		$intl = self::phone_to_international( $phone );
		if ( '' === $intl ) {
			return '';
		}
		$url = 'https://wa.me/' . $intl;
		if ( '' !== $message ) {
			$url .= '?text=' . rawurlencode( $message );
		}
		return $url;
	}

	/**
	 * Count characters and SMS parts (supports GSM-7 and Bangla Unicode).
	 * Bangla / Unicode uses 70 chars per single SMS and 67 chars per part when multipart.
	 *
	 * @param string $text Message body.
	 * @return array{chars:int,is_unicode:bool,limit_single:int,limit_multi:int,parts:int,encoding:string}
	 */
	public static function calculate_sms_parts( $text ) {
		$text = (string) $text;
		if ( function_exists( 'mb_strlen' ) ) {
			$chars = mb_strlen( $text, 'UTF-8' );
		} else {
			$chars = strlen( $text );
		}

		// Basic GSM 7-bit check: anything outside standard printable ASCII + GSM extras is treated as Unicode.
		$is_unicode   = (bool) preg_match( '/[^\x09\x0A\x0D\x20-\x7E]/u', $text );
		$limit_single = $is_unicode ? 70 : 160;
		$limit_multi  = $is_unicode ? 67 : 153;

		if ( 0 === $chars ) {
			$parts = 0;
		} elseif ( $chars <= $limit_single ) {
			$parts = 1;
		} else {
			$parts = (int) ceil( $chars / $limit_multi );
		}

		return array(
			'chars'        => $chars,
			'is_unicode'   => $is_unicode,
			'limit_single' => $limit_single,
			'limit_multi'  => $limit_multi,
			'parts'        => $parts,
			'encoding'     => $is_unicode ? 'unicode' : 'gsm7',
		);
	}

	/**
	 * URL-safe base64 encode.
	 *
	 * @param string $data Raw bytes.
	 * @return string
	 */
	public static function base64url_encode( $data ) {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * URL-safe base64 decode.
	 *
	 * @param string $data Encoded string.
	 * @return string|false
	 */
	public static function base64url_decode( $data ) {
		$padded = str_pad( strtr( (string) $data, '-_', '+/' ), strlen( (string) $data ) % 4 ? strlen( (string) $data ) + ( 4 - strlen( (string) $data ) % 4 ) : strlen( (string) $data ), '=', STR_PAD_RIGHT );
		return base64_decode( $padded, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
	}

	/**
	 * Get the signing secret for unsubscribe tokens.
	 *
	 * @return string
	 */
	public static function get_unsubscribe_secret() {
		$secret = get_option( 'rlm_unsubscribe_secret', '' );
		if ( empty( $secret ) ) {
			$secret = wp_generate_password( 48, true, true );
			update_option( 'rlm_unsubscribe_secret', $secret, false );
		}
		return $secret . '|' . wp_salt( 'auth' );
	}

	/**
	 * Generate a signed unsubscribe token for a lead (and optional campaign).
	 *
	 * @param int $lead_id     Lead ID.
	 * @param int $campaign_id Campaign ID (0 if direct email).
	 * @return string
	 */
	public static function generate_unsubscribe_token( $lead_id, $campaign_id = 0 ) {
		$payload = wp_json_encode(
			array(
				'l' => absint( $lead_id ),
				'c' => absint( $campaign_id ),
				't' => time(),
			)
		);
		$encoded = self::base64url_encode( $payload );
		$sig     = hash_hmac( 'sha256', $encoded, self::get_unsubscribe_secret() );
		return $encoded . '.' . $sig;
	}

	/**
	 * Verify a signed unsubscribe token and return payload array or false.
	 *
	 * @param string $token Token string.
	 * @return array{l:int,c:int,t:int}|false
	 */
	public static function verify_unsubscribe_token( $token ) {
		$token = trim( (string) $token );
		$parts = explode( '.', $token );
		if ( 2 !== count( $parts ) ) {
			return false;
		}
		list( $encoded, $sig ) = $parts;
		$expected              = hash_hmac( 'sha256', $encoded, self::get_unsubscribe_secret() );
		if ( ! hash_equals( $expected, $sig ) ) {
			return false;
		}
		$json = self::base64url_decode( $encoded );
		if ( false === $json ) {
			return false;
		}
		$data = json_decode( $json, true );
		if ( ! is_array( $data ) || empty( $data['l'] ) ) {
			return false;
		}
		return array(
			'l' => absint( $data['l'] ),
			'c' => isset( $data['c'] ) ? absint( $data['c'] ) : 0,
			't' => isset( $data['t'] ) ? absint( $data['t'] ) : 0,
		);
	}

	/**
	 * Build the full unsubscribe URL for a lead/campaign.
	 *
	 * @param int $lead_id     Lead ID.
	 * @param int $campaign_id Campaign ID.
	 * @return string
	 */
	public static function get_unsubscribe_url( $lead_id, $campaign_id = 0 ) {
		$token = self::generate_unsubscribe_token( $lead_id, $campaign_id );
		return add_query_arg( 'rlm_unsubscribe', rawurlencode( $token ), home_url( '/' ) );
	}

	/**
	 * Check whether the current user has permission to manage leads.
	 *
	 * @return bool
	 */
	public static function current_user_can_manage() {
		return current_user_can( RLM_CAPABILITY ) || current_user_can( 'manage_options' );
	}

	/**
	 * Fine-grained permission map (permission key => WordPress capability).
	 *
	 * @return array<string,string>
	 */
	public static function permission_caps() {
		return array(
			'settings'  => 'rlm_manage_settings',
			'delete'    => 'rlm_delete_leads',
			'export'    => 'rlm_export_leads',
			'campaigns' => 'rlm_send_campaigns',
			'import'    => 'rlm_import_leads',
		);
	}

	/**
	 * Check a fine-grained permission. Administrators (manage_options) always pass.
	 * Every permission also requires base access to the plugin.
	 *
	 * @param string $permission One of settings, delete, export, campaigns, import. 'manage' = base access.
	 * @return bool
	 */
	public static function can( $permission = 'manage' ) {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( ! current_user_can( RLM_CAPABILITY ) ) {
			return false;
		}
		if ( 'manage' === $permission ) {
			return true;
		}
		$map = self::permission_caps();
		return isset( $map[ $permission ] ) && current_user_can( $map[ $permission ] );
	}

	/**
	 * Write an entry to the plugin audit log (activities table with lead_id = 0).
	 *
	 * @param string $event   Short event key (e.g. settings_saved, api_key_regenerated).
	 * @param string $message Human readable detail.
	 * @param int    $user_id Optional user ID (defaults to current user).
	 * @return int|false
	 */
	public static function audit( $event, $message = '', $user_id = null ) {
		global $wpdb;

		if ( null === $user_id ) {
			$user_id = get_current_user_id();
		}

		$body = sanitize_key( $event );
		if ( '' !== (string) $message ) {
			$body .= ': ' . sanitize_text_field( (string) $message );
		}

		$ok = $wpdb->insert(
			RLM_DB::table( 'activities' ),
			array(
				'lead_id'    => 0,
				'user_id'    => absint( $user_id ),
				'type'       => 'audit',
				'body'       => $body,
				'created_at' => self::now(),
			),
			array( '%d', '%d', '%s', '%s', '%s' )
		);

		return $ok ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Normalize a free-form tag list (array or comma/newline separated) into clean slugs-with-spaces.
	 * Tags are lowercase, trimmed, max 40 characters, deduplicated, and limited to 30 per lead.
	 *
	 * @param string|array $input Raw tags.
	 * @return string[]
	 */
	public static function normalize_tags( $input ) {
		if ( is_array( $input ) ) {
			$items = $input;
		} else {
			$items = preg_split( '/[\r\n,]+/', (string) $input );
		}
		$clean = array();
		foreach ( (array) $items as $item ) {
			$tag = trim( sanitize_text_field( (string) $item ) );
			$tag = function_exists( 'mb_strtolower' ) ? mb_strtolower( $tag, 'UTF-8' ) : strtolower( $tag );
			$tag = trim( str_replace( ',', '', $tag ) );
			if ( function_exists( 'mb_substr' ) ) {
				$tag = mb_substr( $tag, 0, 40, 'UTF-8' );
			} else {
				$tag = substr( $tag, 0, 40 );
			}
			if ( '' !== $tag && ! in_array( $tag, $clean, true ) ) {
				$clean[] = $tag;
			}
			if ( count( $clean ) >= 30 ) {
				break;
			}
		}
		return $clean;
	}

	/**
	 * Encode a tag array into the stored ',tag1,tag2,' form (searchable with LIKE '%,tag,%').
	 *
	 * @param string[] $tags Normalized tags.
	 * @return string
	 */
	public static function encode_tags( $tags ) {
		$tags = self::normalize_tags( $tags );
		return empty( $tags ) ? '' : ',' . implode( ',', $tags ) . ',';
	}

	/**
	 * Decode stored tag string into an array.
	 *
	 * @param string|null $stored Stored tag string.
	 * @return string[]
	 */
	public static function decode_tags( $stored ) {
		$stored = trim( (string) $stored, " ,\t\n\r" );
		if ( '' === $stored ) {
			return array();
		}
		return array_values( array_filter( array_map( 'trim', explode( ',', $stored ) ), 'strlen' ) );
	}

	/**
	 * Parse newline-separated or comma-separated settings entries into a clean array.
	 *
	 * @param string|array $input Raw input.
	 * @return string[]
	 */
	public static function parse_list( $input ) {
		if ( is_array( $input ) ) {
			$items = $input;
		} else {
			$items = preg_split( '/[\r\n,]+/', (string) $input );
		}
		$clean = array();
		foreach ( $items as $item ) {
			$item = trim( sanitize_text_field( (string) $item ) );
			if ( '' !== $item && ! in_array( $item, $clean, true ) ) {
				$clean[] = $item;
			}
		}
		return $clean;
	}

	/**
	 * Format a slug label into readable title case.
	 *
	 * @param string $slug Slug string.
	 * @return string
	 */
	public static function humanize_slug( $slug ) {
		$slug = str_replace( array( '_', '-' ), ' ', (string) $slug );
		return ucwords( trim( $slug ) );
	}

	/**
	 * Safe CSV cell escaping against formula injection in spreadsheets.
	 *
	 * @param mixed $value Cell value.
	 * @return string
	 */
	public static function csv_safe_cell( $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			// Keep leading '+' only for valid international E.164 phone-like values.
			if ( ! preg_match( '/^\+[1-9]\d{6,14}$/', $value ) ) {
				$value = "'" . $value;
			}
		}
		return $value;
	}

	/**
	 * Validate a date string (YYYY-MM-DD) or return empty string.
	 *
	 * @param string $date Date string.
	 * @return string
	 */
	public static function sanitize_date( $date ) {
		$date = trim( (string) $date );
		if ( '' === $date ) {
			return '';
		}
		$dt = DateTime::createFromFormat( 'Y-m-d', $date );
		if ( $dt && $dt->format( 'Y-m-d' ) === $date ) {
			return $date;
		}
		return '';
	}

	/**
	 * Validate a datetime string (YYYY-MM-DD HH:MM:SS or HTML datetime-local) into MySQL format.
	 *
	 * @param string $datetime Input datetime.
	 * @return string
	 */
	public static function sanitize_datetime( $datetime ) {
		$datetime = trim( str_replace( 'T', ' ', (string) $datetime ) );
		if ( '' === $datetime ) {
			return '';
		}
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}$/', $datetime ) ) {
			$datetime .= ':00';
		}
		$dt = DateTime::createFromFormat( 'Y-m-d H:i:s', $datetime );
		if ( $dt && $dt->format( 'Y-m-d H:i:s' ) === $datetime ) {
			return $datetime;
		}
		return '';
	}

	/**
	 * Today's date in WordPress timezone (Y-m-d).
	 *
	 * @return string
	 */
	public static function today() {
		return current_time( 'Y-m-d' );
	}

	/**
	 * Current timestamp in WordPress timezone (Y-m-d H:i:s).
	 *
	 * @return string
	 */
	public static function now() {
		return current_time( 'mysql' );
	}

	/**
	 * Add days to a Y-m-d date.
	 *
	 * @param string $date Base date (defaults to today).
	 * @param int    $days Number of days.
	 * @return string
	 */
	public static function add_days( $date, $days ) {
		if ( '' === $date ) {
			$date = self::today();
		}
		$ts = strtotime( $date . ' +' . (int) $days . ' days' );
		return $ts ? gmdate( 'Y-m-d', $ts ) : $date;
	}

	/**
	 * Return admin URL for a Royal Lead Manager screen.
	 *
	 * @param string $page   Page slug suffix (dashboard, leads, batch, etc.).
	 * @param array  $params Additional query args.
	 * @return string
	 */
	public static function admin_url( $page = 'dashboard', $params = array() ) {
		$menu_slug = 'dashboard' === $page ? 'royal-lead-manager' : 'rlm-' . sanitize_key( $page );
		$args      = array_merge( array( 'page' => $menu_slug ), $params );
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Extract client IP address for optional logging/rate limit context.
	 *
	 * @return string
	 */
	public static function get_activity_type_labels() {
		return array(
			'note'          => __( 'Note', 'royal-lead-manager' ),
			'status_change' => __( 'Status Change', 'royal-lead-manager' ),
			'message_sent'  => __( 'WhatsApp Sent', 'royal-lead-manager' ),
			'email_sent'    => __( 'Email Sent', 'royal-lead-manager' ),
			'sms_sent'      => __( 'SMS Sent', 'royal-lead-manager' ),
			'call'          => __( 'Call', 'royal-lead-manager' ),
			'demo'          => __( 'Demo', 'royal-lead-manager' ),
			'form_submit'   => __( 'Form Submission', 'royal-lead-manager' ),
			'merge'         => __( 'Merged', 'royal-lead-manager' ),
			'order'         => __( 'Order', 'royal-lead-manager' ),
			'reminder'      => __( 'Reminder', 'royal-lead-manager' ),
		);
	}
}
