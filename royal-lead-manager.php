<?php
/**
 * Plugin Name:       Royal Lead Manager
 * Plugin URI:        https://www.royaltechbd.com/royal-lead-manager
 * Description:       A modern, 100% free lead management and outreach plugin for small businesses in Bangladesh. Collect leads, send WhatsApp messages manually with rotating templates, track follow-ups, and run optional compliant Email and SMS campaigns.
 * Version:           26.12.25.3
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Royal Technologies
 * Author URI:        https://www.royaltechbd.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       royal-lead-manager
 * Domain Path:       /languages
 * Update URI:        https://github.com/Royal-Technologies/Royal-Lead-Manager
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'RLM_VERSION' ) ) {
	$rlm_header = get_file_data(
		__FILE__,
		array(
			'version' => 'Version',
		)
	);
	define( 'RLM_VERSION', ! empty( $rlm_header['version'] ) ? $rlm_header['version'] : '26.12.25.3' );
}

define( 'RLM_PLUGIN_FILE', __FILE__ );
define( 'RLM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'RLM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'RLM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'RLM_CAPABILITY', 'manage_rlm_leads' );
define( 'RLM_DB_VERSION', '1.1.0' );
define( 'RLM_CRON_HOOK', 'rlm_process_campaign_queue' );
define( 'RLM_GITHUB_REPO', 'Royal-Technologies/Royal-Lead-Manager' );
define( 'RLM_UPDATE_MANIFEST_URL', 'https://raw.githubusercontent.com/Royal-Technologies/Royal-Lead-Manager/main/royal-lead-manager.json' );

require_once RLM_PLUGIN_DIR . 'includes/class-rlm-helpers.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-db.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-settings.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-scoring.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-leads.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-duplicates.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-exchange.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-templates.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-batch.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-campaigns.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-queue.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-reminders.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-privacy.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-integrations.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-api.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-changelog.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-updater.php';
require_once RLM_PLUGIN_DIR . 'includes/class-rlm-admin.php';

/**
 * Main plugin bootstrap class.
 */
final class RLM_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var RLM_Plugin|null
	 */
	private static $instance = null;

	/**
	 * GitHub auto-updater instance.
	 *
	 * @var RLM_Updater|null
	 */
	private $updater = null;

	/**
	 * Get singleton instance.
	 *
	 * @return RLM_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Wire hooks.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'ensure_db_and_caps' ), 5 );
		add_action( 'init', array( 'RLM_Campaigns', 'maybe_handle_unsubscribe' ), 1 );
		add_filter( 'cron_schedules', array( 'RLM_Queue', 'register_cron_schedules' ) );
		add_action( RLM_CRON_HOOK, array( 'RLM_Queue', 'process_due_items' ) );
		add_action( 'rest_api_init', array( 'RLM_API', 'register_routes' ) );
		add_action( 'init', array( 'RLM_Integrations', 'init' ), 10 );
		RLM_Reminders::init();
		RLM_Privacy::init();

		// Initialize GitHub updater for WP-Cron background updates & Plugins screen UI.
		$this->updater = new RLM_Updater(
			RLM_PLUGIN_FILE,
			RLM_UPDATE_MANIFEST_URL,
			RLM_GITHUB_REPO
		);

		if ( is_admin() ) {
			RLM_Admin::init();
		}
	}

	/**
	 * Load plugin translation files.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'royal-lead-manager',
			false,
			dirname( RLM_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Keep schema/capability synced if plugin files were updated without reactivation.
	 */
	public function ensure_db_and_caps() {
		$installed_version = get_option( 'rlm_db_version', '' );
		if ( RLM_DB_VERSION !== $installed_version ) {
			RLM_DB::create_tables();
			update_option( 'rlm_db_version', RLM_DB_VERSION );
		}

		$admin_role = get_role( 'administrator' );
		if ( $admin_role && ! $admin_role->has_cap( RLM_CAPABILITY ) ) {
			$admin_role->add_cap( RLM_CAPABILITY );
		}

		if ( ! wp_next_scheduled( RLM_CRON_HOOK ) ) {
			wp_schedule_event( time() + 60, 'rlm_five_minutes', RLM_CRON_HOOK );
		}
		RLM_Reminders::ensure_scheduled();
	}

	/**
	 * Activation callback.
	 */
	public static function activate() {
		RLM_DB::create_tables();
		RLM_Settings::seed_defaults();
		RLM_DB::seed_default_templates();

		$admin_role = get_role( 'administrator' );
		if ( $admin_role && ! $admin_role->has_cap( RLM_CAPABILITY ) ) {
			$admin_role->add_cap( RLM_CAPABILITY );
		}

		if ( ! get_option( 'rlm_unsubscribe_secret' ) ) {
			update_option( 'rlm_unsubscribe_secret', wp_generate_password( 48, true, true ), false );
		}

		update_option( 'rlm_db_version', RLM_DB_VERSION );

		add_filter( 'cron_schedules', array( 'RLM_Queue', 'register_cron_schedules' ) );
		if ( ! wp_next_scheduled( RLM_CRON_HOOK ) ) {
			wp_schedule_event( time() + 60, 'rlm_five_minutes', RLM_CRON_HOOK );
		}
		RLM_Reminders::ensure_scheduled();
	}

	/**
	 * Deactivation callback. Keeps all data intact.
	 */
	public static function deactivate() {
		$timestamp = wp_next_scheduled( RLM_CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, RLM_CRON_HOOK );
		}
		RLM_Reminders::unschedule();
	}
}

register_activation_hook( __FILE__, array( 'RLM_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'RLM_Plugin', 'deactivate' ) );

/**
 * Access the plugin singleton.
 *
 * @return RLM_Plugin
 */
function rlm_plugin() {
	return RLM_Plugin::instance();
}

rlm_plugin();
