<?php
/**
 * Database schema manager for Royal Lead Manager.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_DB {

	/**
	 * Return full prefixed table name.
	 *
	 * @param string $short Short table name (leads, activities, templates, campaigns, queue).
	 * @return string
	 */
	public static function table( $short ) {
		global $wpdb;
		return $wpdb->prefix . 'rlm_' . $short;
	}

	/**
	 * Return all plugin table names.
	 *
	 * @return string[]
	 */
	public static function all_tables() {
		return array(
			self::table( 'leads' ),
			self::table( 'activities' ),
			self::table( 'templates' ),
			self::table( 'campaigns' ),
			self::table( 'queue' ),
			self::table( 'sms_logs' ),
		);
	}

	/**
	 * Create or upgrade all custom tables using dbDelta.
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$leads      = self::table( 'leads' );
		$activities = self::table( 'activities' );
		$templates  = self::table( 'templates' );
		$campaigns  = self::table( 'campaigns' );
		$queue      = self::table( 'queue' );
		$sms_logs   = self::table( 'sms_logs' );

		$sql_leads = "CREATE TABLE {$leads} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(191) NOT NULL,
			type varchar(64) NOT NULL DEFAULT 'other',
			area varchar(120) NOT NULL DEFAULT '',
			address text NULL,
			phone varchar(32) NOT NULL DEFAULT '',
			email varchar(191) NOT NULL DEFAULT '',
			website varchar(255) NOT NULL DEFAULT '',
			contact_form_url varchar(500) NOT NULL DEFAULT '',
			facebook varchar(255) NOT NULL DEFAULT '',
			country varchar(100) NOT NULL DEFAULT '',
			segment varchar(120) NOT NULL DEFAULT '',
			priority_tier varchar(64) NOT NULL DEFAULT '',
			icp_score smallint(5) unsigned NULL DEFAULT NULL,
			buying_signal text NULL,
			relevant_offer varchar(255) NOT NULL DEFAULT '',
			outreach_channel varchar(32) NOT NULL DEFAULT '',
			confirmation_evidence text NULL,
			product varchar(120) NOT NULL DEFAULT '',
			source varchar(120) NOT NULL DEFAULT '',
			status varchar(64) NOT NULL DEFAULT 'new',
			whatsapp_status varchar(20) NOT NULL DEFAULT 'unknown',
			opt_out tinyint(1) unsigned NOT NULL DEFAULT 0,
			assigned_to bigint(20) unsigned NOT NULL DEFAULT 0,
			last_contact date NULL,
			next_followup date NULL,
			notes text NULL,
			tags text NULL,
			score smallint(5) unsigned NOT NULL DEFAULT 0,
			custom_fields longtext NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY phone (phone),
			KEY country (country),
			KEY segment (segment),
			KEY priority_tier (priority_tier),
			KEY outreach_channel (outreach_channel),
			KEY score (score),
			KEY email (email),
			KEY source (source),
			KEY status (status),
			KEY type (type),
			KEY product (product),
			KEY area (area),
			KEY whatsapp_status (whatsapp_status),
			KEY opt_out (opt_out),
			KEY next_followup (next_followup),
			KEY assigned_to (assigned_to)
		) {$charset_collate};";

		$sql_activities = "CREATE TABLE {$activities} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			lead_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			type varchar(40) NOT NULL DEFAULT 'note',
			body text NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY lead_id (lead_id),
			KEY type (type),
			KEY created_at (created_at)
		) {$charset_collate};";

		$sql_templates = "CREATE TABLE {$templates} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(191) NOT NULL,
			channel varchar(20) NOT NULL DEFAULT 'whatsapp',
			subject varchar(255) NOT NULL DEFAULT '',
			body text NOT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY channel (channel)
		) {$charset_collate};";

		$sql_campaigns = "CREATE TABLE {$campaigns} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(191) NOT NULL,
			channel varchar(20) NOT NULL DEFAULT 'email',
			template_id bigint(20) unsigned NOT NULL DEFAULT 0,
			segment longtext NULL,
			status varchar(32) NOT NULL DEFAULT 'draft',
			scheduled_at datetime NULL,
			throttle_per_hour int(11) unsigned NOT NULL DEFAULT 50,
			total int(11) unsigned NOT NULL DEFAULT 0,
			sent int(11) unsigned NOT NULL DEFAULT 0,
			failed int(11) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY channel (channel),
			KEY status (status),
			KEY scheduled_at (scheduled_at)
		) {$charset_collate};";

		$sql_queue = "CREATE TABLE {$queue} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			campaign_id bigint(20) unsigned NOT NULL,
			lead_id bigint(20) unsigned NOT NULL,
			channel varchar(20) NOT NULL DEFAULT 'email',
			payload longtext NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
			sent_at datetime NULL,
			error text NULL,
			PRIMARY KEY  (id),
			KEY campaign_id (campaign_id),
			KEY lead_id (lead_id),
			KEY status (status),
			KEY channel (channel),
			KEY sent_at (sent_at)
		) {$charset_collate};";

		$sql_sms_logs = "CREATE TABLE {$sms_logs} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			lead_id bigint(20) unsigned NULL DEFAULT NULL,
			phone varchar(32) NOT NULL,
			category varchar(100) NOT NULL DEFAULT '',
			message text NOT NULL,
			parts smallint(5) unsigned NOT NULL DEFAULT 1,
			status varchar(20) NOT NULL DEFAULT 'sent',
			gateway_name varchar(120) NOT NULL DEFAULT '',
			gateway_id varchar(120) NOT NULL DEFAULT '',
			error text NULL,
			source varchar(32) NOT NULL DEFAULT 'api',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY lead_id (lead_id),
			KEY phone (phone),
			KEY category (category),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";

		dbDelta( $sql_leads );
		self::migrate_phone_index();
		dbDelta( $sql_activities );
		dbDelta( $sql_templates );
		dbDelta( $sql_campaigns );
		dbDelta( $sql_queue );
		dbDelta( $sql_sms_logs );
	}

	/**
	 * Convert the legacy UNIQUE KEY on phone into a non-unique KEY so multiple
	 * phone-less leads (phone = '') can coexist. Uniqueness of non-empty phones
	 * is enforced at validation time.
	 */
	public static function migrate_phone_index() {
		global $wpdb;
		$leads = self::table( 'leads' );

		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $leads ) );
		if ( $exists !== $leads ) {
			return;
		}

		$unique_phone = $wpdb->get_row( "SHOW INDEX FROM {$leads} WHERE Key_name = 'phone' AND Non_unique = 0", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! empty( $unique_phone ) ) {
			$wpdb->query( "ALTER TABLE {$leads} DROP INDEX phone, ADD KEY phone (phone)" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
	}

	/**
	 * Seed default Bangla templates (3 WhatsApp, 1 Email, 1 SMS) on activation if table is empty.
	 * Generic business tone, no price mentioned in first message.
	 */
	public static function seed_default_templates() {
		global $wpdb;

		$table = self::table( 'templates' );
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $count > 0 ) {
			return;
		}

		$now = RLM_Helpers::now();

		$defaults = array(
			array(
				'name'    => __( 'WhatsApp Intro 1 — Polite Greeting (Bangla)', 'royal-lead-manager' ),
				'channel' => 'whatsapp',
				'subject' => '',
				'body'    => "আসসালামু আলাইকুম। আমি {sender_name}, {company} থেকে বলছি।\n\n{area} এলাকার {name}-এর দৈনন্দিন কার্যক্রম ও ব্যবস্থাপনা আরও সহজ করতে আমাদের {product} সমাধানটি অনেক প্রতিষ্ঠান ব্যবহার করছে।\n\nআপনার সুবিধাজনক সময়ে কি সংক্ষেপে দেখানোর জন্য ৫ মিনিট সময় পাবো?",
			),
			array(
				'name'    => __( 'WhatsApp Intro 2 — Efficiency Focus (Bangla)', 'royal-lead-manager' ),
				'channel' => 'whatsapp',
				'subject' => '',
				'body'    => "আসসালামু আলাইকুম {name} কর্তৃপক্ষ।\n\n{company}-এর পক্ষ থেকে আমি {sender_name}। আমরা {area} অঞ্চলের বিভিন্ন {type}-কে ডিজিটালভাবে পরিচালনা ও হিসাব-নিকাশ সহজ করতে {product} নিয়ে কাজ করছি।\n\nআপনাদের প্রতিষ্ঠানের জন্য এটি কীভাবে কাজে লাগতে পারে, তা একটি সংক্ষিপ্ত ডেমোতে দেখাতে পারি। আগ্রহী হলে জানাবেন।",
			),
			array(
				'name'    => __( 'WhatsApp Intro 3 — Short Demo Invite (Bangla)', 'royal-lead-manager' ),
				'channel' => 'whatsapp',
				'subject' => '',
				'body'    => "আসসালামু আলাইকুম। {company} থেকে {sender_name} বলছি।\n\n{name}-এর কাজকে আরও গোছানো ও সময়সাশ্রয়ী করতে আমাদের {product} সম্পর্কে একটি সংক্ষিপ্ত পরিচয় পাঠাতে চাচ্ছি। আপনার কি অনলাইনে ছোট একটি ডেমো দেখার সুযোগ হবে?",
			),
			array(
				'name'    => __( 'Email Intro — Business Overview (Bangla)', 'royal-lead-manager' ),
				'channel' => 'email',
				'subject' => '{name}-এর ব্যবস্থাপনা সহজ করতে {product} সম্পর্কে সংক্ষিপ্ত প্রস্তাব',
				'body'    => "প্রিয় {name} কর্তৃপক্ষ,\n\nআসসালামু আলাইকুম। আশা করি ভালো আছেন।\n\nআমি {sender_name}, {company} থেকে লিখছি। আমরা {area} এলাকার বিভিন্ন {type} প্রতিষ্ঠানের দৈনন্দিন কাজ ও ব্যবস্থাপনা সহজ করতে {product} প্রদান করে থাকি।\n\nআপনাদের প্রয়োজন অনুযায়ী কীভাবে এই সমাধানটি সময় বাঁচাতে এবং কাজের মান বাড়াতে পারে, তা একটি সংক্ষিপ্ত ডেমোর মাধ্যমে দেখাতে চাই।\n\nসুবিধাজনক একটি সময় জানালে আমরা যোগাযোগ করবো।\n\nধন্যবাদান্তে,\n{sender_name}\n{company}",
			),
			array(
				'name'    => __( 'SMS Intro — Concise Outreach (Bangla)', 'royal-lead-manager' ),
				'channel' => 'sms',
				'subject' => '',
				'body'    => 'আসসালামু আলাইকুম, {company} থেকে {sender_name}। {name}-এর জন্য {product} ডেমো দেখতে চাইলে রিপ্লাই দিন।',
			),
		);

		foreach ( $defaults as $tpl ) {
			$wpdb->insert(
				$table,
				array(
					'name'       => $tpl['name'],
					'channel'    => $tpl['channel'],
					'subject'    => $tpl['subject'],
					'body'       => $tpl['body'],
					'created_at' => $now,
					'updated_at' => $now,
				),
				array( '%s', '%s', '%s', '%s', '%s', '%s' )
			);
		}
	}

	/**
	 * Drop all custom plugin tables (only called from uninstall.php when opted in).
	 */
	public static function drop_tables() {
		global $wpdb;
		foreach ( self::all_tables() as $table ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
	}
}
