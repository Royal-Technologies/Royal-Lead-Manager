<?php
/**
 * Admin controller: menus, assets, POST/AJAX handlers, CSV export, and template rendering.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Admin {

	/**
	 * Wire admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_admin_actions' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_csv_export' ) );

		// AJAX endpoints (all protected by nonce + capability check).
		add_action( 'wp_ajax_rlm_batch_action', array( __CLASS__, 'ajax_batch_action' ) );
		add_action( 'wp_ajax_rlm_batch_generate', array( __CLASS__, 'ajax_batch_generate' ) );
		add_action( 'wp_ajax_rlm_lead_quick_update', array( __CLASS__, 'ajax_lead_quick_update' ) );
		add_action( 'wp_ajax_rlm_lead_add_activity', array( __CLASS__, 'ajax_lead_add_activity' ) );
		add_action( 'wp_ajax_rlm_lead_delete', array( __CLASS__, 'ajax_lead_delete' ) );
		add_action( 'wp_ajax_rlm_get_lead', array( __CLASS__, 'ajax_get_lead' ) );
		add_action( 'wp_ajax_rlm_template_preview', array( __CLASS__, 'ajax_template_preview' ) );
		add_action( 'wp_ajax_rlm_test_email', array( __CLASS__, 'ajax_test_email' ) );
		add_action( 'wp_ajax_rlm_sms_balance', array( __CLASS__, 'ajax_sms_balance' ) );
		add_action( 'wp_ajax_rlm_sms_gateway_save', array( __CLASS__, 'ajax_sms_gateway_save' ) );
		add_action( 'wp_ajax_rlm_sms_gateway_delete', array( __CLASS__, 'ajax_sms_gateway_delete' ) );
		add_action( 'wp_ajax_rlm_process_queue_now', array( __CLASS__, 'ajax_process_queue_now' ) );
		add_action( 'wp_ajax_rlm_segment_count', array( __CLASS__, 'ajax_segment_count' ) );
		add_action( 'wp_ajax_rlm_campaign_status', array( __CLASS__, 'ajax_campaign_status' ) );
		add_action( 'wp_ajax_rlm_followup_done', array( __CLASS__, 'ajax_followup_done' ) );
		add_action( 'wp_ajax_rlm_create_api_key', array( __CLASS__, 'ajax_create_api_key' ) );
		add_action( 'wp_ajax_rlm_rename_api_key', array( __CLASS__, 'ajax_rename_api_key' ) );
		add_action( 'wp_ajax_rlm_regenerate_api_key', array( __CLASS__, 'ajax_regenerate_api_key' ) );
		add_action( 'wp_ajax_rlm_revoke_api_key', array( __CLASS__, 'ajax_revoke_api_key' ) );
		add_action( 'wp_ajax_rlm_load_view', array( __CLASS__, 'ajax_load_view' ) );
		add_action( 'wp_ajax_rlm_merge_duplicates', array( __CLASS__, 'ajax_merge_duplicates' ) );
		add_action( 'wp_ajax_rlm_retry_campaign', array( __CLASS__, 'ajax_retry_campaign' ) );
		add_action( 'wp_ajax_rlm_send_digest_now', array( __CLASS__, 'ajax_send_digest_now' ) );
		add_action( 'wp_ajax_rlm_sync_wc', array( __CLASS__, 'ajax_sync_wc' ) );
		add_action( 'wp_ajax_rlm_dismiss_onboarding', array( __CLASS__, 'ajax_dismiss_onboarding' ) );
		add_action( 'wp_ajax_rlm_test_webhook', array( __CLASS__, 'ajax_test_webhook' ) );

		add_filter( 'plugin_action_links_' . RLM_PLUGIN_BASENAME, array( __CLASS__, 'add_plugin_action_links' ) );
	}

	/**
	 * Add quick Settings / Dashboard links on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public static function add_plugin_action_links( $links ) {
		$custom = array(
			'<a href="' . esc_url( RLM_Helpers::admin_url( 'dashboard' ) ) . '">' . esc_html__( 'Dashboard', 'royal-lead-manager' ) . '</a>',
		);
		if ( current_user_can( 'manage_options' ) ) {
			$custom[] = '<a href="' . esc_url( RLM_Helpers::admin_url( 'settings' ) ) . '">' . esc_html__( 'Settings', 'royal-lead-manager' ) . '</a>';
		}
		return array_merge( $custom, $links );
	}

	/**
	 * Register top-level "Lead Manager" menu and submenus.
	 */
	public static function register_menus() {
		$cap = RLM_CAPABILITY;

		add_menu_page(
			__( 'Royal Lead Manager', 'royal-lead-manager' ),
			__( 'Lead Manager', 'royal-lead-manager' ),
			$cap,
			'royal-lead-manager',
			array( __CLASS__, 'render_dashboard_page' ),
			'dashicons-groups',
			24
		);

		add_submenu_page( 'royal-lead-manager', __( 'Dashboard', 'royal-lead-manager' ), __( 'Dashboard', 'royal-lead-manager' ), $cap, 'royal-lead-manager', array( __CLASS__, 'render_dashboard_page' ) );
		add_submenu_page( 'royal-lead-manager', __( 'All Leads', 'royal-lead-manager' ), __( 'Leads', 'royal-lead-manager' ), $cap, 'rlm-leads', array( __CLASS__, 'render_leads_page' ) );
		add_submenu_page( 'royal-lead-manager', __( "Today's Batch", 'royal-lead-manager' ), __( "Today's Batch", 'royal-lead-manager' ), $cap, 'rlm-batch', array( __CLASS__, 'render_batch_page' ) );
		add_submenu_page( 'royal-lead-manager', __( 'Follow-ups', 'royal-lead-manager' ), __( 'Follow-ups', 'royal-lead-manager' ), $cap, 'rlm-followups', array( __CLASS__, 'render_followups_page' ) );
		add_submenu_page( 'royal-lead-manager', __( 'Templates', 'royal-lead-manager' ), __( 'Templates', 'royal-lead-manager' ), $cap, 'rlm-templates', array( __CLASS__, 'render_templates_page' ) );
		add_submenu_page( 'royal-lead-manager', __( 'Import / Export', 'royal-lead-manager' ), __( 'Import / Export', 'royal-lead-manager' ), $cap, 'rlm-import', array( __CLASS__, 'render_import_page' ) );
		add_submenu_page( 'royal-lead-manager', __( 'Campaigns', 'royal-lead-manager' ), __( 'Campaigns', 'royal-lead-manager' ), $cap, 'rlm-campaigns', array( __CLASS__, 'render_campaigns_page' ) );
		add_submenu_page( 'royal-lead-manager', __( 'Settings', 'royal-lead-manager' ), __( 'Settings', 'royal-lead-manager' ), 'manage_options', 'rlm-settings', array( __CLASS__, 'render_settings_page' ) );
		add_submenu_page( 'royal-lead-manager', __( 'About', 'royal-lead-manager' ), __( 'About', 'royal-lead-manager' ), $cap, 'rlm-about', array( __CLASS__, 'render_about_page' ) );
		add_submenu_page( 'royal-lead-manager', __( "What's New", 'royal-lead-manager' ), __( "What's New", 'royal-lead-manager' ), $cap, 'rlm-whats-new', array( __CLASS__, 'render_whats_new_page' ) );
	}

	/**
	 * Check whether current admin screen belongs to Royal Lead Manager.
	 *
	 * @param string $hook Current hook suffix.
	 * @return bool
	 */
	private static function is_rlm_screen( $hook ) {
		if ( false !== strpos( $hook, 'royal-lead-manager' ) || false !== strpos( $hook, 'rlm-' ) ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return ( 'royal-lead-manager' === $page || 0 === strpos( $page, 'rlm-' ) );
	}

	/**
	 * Enqueue local SweetAlert2, local DataTables, custom CSS, and JS only on plugin pages.
	 *
	 * @param string $hook Admin page hook suffix.
	 */
	public static function enqueue_assets( $hook ) {
		if ( ! self::is_rlm_screen( $hook ) ) {
			return;
		}

		// Local SweetAlert2 (no external CDN requests).
		wp_enqueue_style(
			'rlm-sweetalert2',
			RLM_PLUGIN_URL . 'assets/lib/sweetalert2/sweetalert2.min.css',
			array(),
			'11.0.0'
		);
		wp_enqueue_script(
			'rlm-sweetalert2',
			RLM_PLUGIN_URL . 'assets/lib/sweetalert2/sweetalert2.all.min.js',
			array(),
			'11.0.0',
			true
		);

		// Local DataTables (no external CDN requests).
		wp_enqueue_style(
			'rlm-datatables',
			RLM_PLUGIN_URL . 'assets/lib/datatables/datatables.css',
			array(),
			'2.0.0'
		);
		wp_enqueue_script(
			'rlm-datatables',
			RLM_PLUGIN_URL . 'assets/lib/datatables/datatables.js',
			array( 'jquery' ),
			'2.0.0',
			true
		);

		// Plugin design system & JS (append filemtime so browser never serves stale cached assets).
		$css_path = RLM_PLUGIN_DIR . 'assets/css/admin.css';
		$js_path  = RLM_PLUGIN_DIR . 'assets/js/admin.js';
		$css_ver  = RLM_VERSION . '.' . ( file_exists( $css_path ) ? filemtime( $css_path ) : '0' );
		$js_ver   = RLM_VERSION . '.' . ( file_exists( $js_path ) ? filemtime( $js_path ) : '0' );

		wp_enqueue_style(
			'rlm-admin',
			RLM_PLUGIN_URL . 'assets/css/admin.css',
			array( 'rlm-sweetalert2', 'rlm-datatables' ),
			$css_ver
		);
		wp_enqueue_script(
			'rlm-admin',
			RLM_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'rlm-sweetalert2', 'rlm-datatables' ),
			$js_ver,
			true
		);

		$flash = self::pop_flash();

		wp_localize_script(
			'rlm-admin',
			'rlmData',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'rlm_ajax_nonce' ),
				'company'      => RLM_Settings::get( 'company_name', 'Royal Technologies' ),
				'senderName'   => RLM_Settings::get( 'sender_name', 'Team' ),
				'smsPrice'     => (string) RLM_Settings::get_effective_sms_price(),
				'flash'        => $flash,
				'sampleLead'     => RLM_Templates::sample_lead(),
				'leadTypes'      => RLM_Settings::get_lead_types(),
				'allAreas'       => array_values( RLM_Leads::distinct_values( 'area' ) ),
				'areasByCountry' => (object) RLM_Leads::areas_by_country(),
				'i18n'           => array(
					'allAreas'          => __( 'All Areas', 'royal-lead-manager' ),
					'noAreasForCountry' => __( 'No areas for this country', 'royal-lead-manager' ),
					'saved'             => __( 'Saved successfully!', 'royal-lead-manager' ),
					'errorTitle'        => __( 'Something went wrong', 'royal-lead-manager' ),
					'confirmDelete'     => __( 'Are you sure?', 'royal-lead-manager' ),
					'confirmDeleteText' => __( 'This action cannot be undone.', 'royal-lead-manager' ),
					'yesDelete'         => __( 'Yes, delete it', 'royal-lead-manager' ),
					'cancel'            => __( 'Cancel', 'royal-lead-manager' ),
					'confirmBulkDelete' => __( 'Delete selected leads?', 'royal-lead-manager' ),
					'confirmRegenKey'         => __( 'Generate New API Key?', 'royal-lead-manager' ),
					'confirmRegenText'        => __( 'Existing API keys will keep working.', 'royal-lead-manager' ),
					'confirmRevokeKey'        => __( 'Revoke API Key?', 'royal-lead-manager' ),
					'confirmRevokeText'       => __( 'This key will immediately stop working. Other API keys will remain active.', 'royal-lead-manager' ),
					'apiKeyNameRequired'      => __( 'Please enter a name or label for this API key (e.g. person or app name).', 'royal-lead-manager' ),
					'renameApiKeyTitle'       => __( 'Rename API Key', 'royal-lead-manager' ),
					'renameApiKeyPlaceholder' => __( 'e.g. Rahim, n8n Automation, Mobile App', 'royal-lead-manager' ),
					'saveNameLabel'           => __( 'Save Name', 'royal-lead-manager' ),
					'copyKeyLabel'            => __( 'Copy Key', 'royal-lead-manager' ),
					'apiKeyNameLabel'         => __( 'Name', 'royal-lead-manager' ),
					'apiKeyCreated'           => __( 'API key created', 'royal-lead-manager' ),
					'apiKeyRenamed'           => __( 'API key renamed', 'royal-lead-manager' ),
					'apiKeyRevoked'           => __( 'API key revoked', 'royal-lead-manager' ),
					'legacyBadgeLabel'        => __( 'Legacy', 'royal-lead-manager' ),
					'legacyHintLabel'         => __( 'Preserved existing key — click Rename to label it', 'royal-lead-manager' ),
					'createdByLabel'          => __( 'Created by', 'royal-lead-manager' ),
					'renameLabel'             => __( 'Rename', 'royal-lead-manager' ),
					'revokeLabel'             => __( 'Revoke', 'royal-lead-manager' ),
					'yesRevoke'               => __( 'Yes, revoke it', 'royal-lead-manager' ),
					'noApiKeysMessage'        => __( 'No active API keys yet. Enter a name above and click Generate Key.', 'royal-lead-manager' ),
					'copied'            => __( 'Copied to clipboard!', 'royal-lead-manager' ),
					'processing'        => __( 'Processing...', 'royal-lead-manager' ),
					'sentConfirmTitle'  => __( 'After sending on WhatsApp', 'royal-lead-manager' ),
					'sentConfirmText'   => __( 'Mark this lead based on what happened:', 'royal-lead-manager' ),
					'markSent'          => __( 'Sent', 'royal-lead-manager' ),
					'markReplied'       => __( 'Replied', 'royal-lead-manager' ),
					'markNoWa'          => __( 'No WhatsApp', 'royal-lead-manager' ),
					'searchPlaceholder' => __( 'Quick search...', 'royal-lead-manager' ),
					'charsLabel'        => __( 'chars', 'royal-lead-manager' ),
					'partsLabel'        => __( 'SMS part(s)', 'royal-lead-manager' ),
					'unicodeLabel'      => __( 'Unicode / Bangla (70 chars/part)', 'royal-lead-manager' ),
					'gsmLabel'          => __( 'Standard GSM-7 (160 chars/part)', 'royal-lead-manager' ),
					'selectLeadFirst'   => __( 'Please select at least one lead first.', 'royal-lead-manager' ),
					'apiKeyReady'       => __( 'New API Key Generated', 'royal-lead-manager' ),
					'apiKeyWarning'     => __( 'Copy this key now. For security, it will never be shown again!', 'royal-lead-manager' ),
					'batchUpdated'      => __( 'Batch updated', 'royal-lead-manager' ),
					'done'              => __( 'Done', 'royal-lead-manager' ),
					'smsMessageTitle'   => __( 'SMS Message', 'royal-lead-manager' ),
					'leadLabel'         => __( 'Lead', 'royal-lead-manager' ),
					'phoneLabel'        => __( 'Phone', 'royal-lead-manager' ),
					'dateTimeLabel'     => __( 'Date & Time', 'royal-lead-manager' ),
					'statusLabel'       => __( 'Status', 'royal-lead-manager' ),
					'partsOnlyLabel'    => __( 'Parts', 'royal-lead-manager' ),
					'gatewayLabel'      => __( 'Gateway', 'royal-lead-manager' ),
					'errorLabel'        => __( 'Error', 'royal-lead-manager' ),
					'gatewayIdLabel'    => __( 'Gateway ID', 'royal-lead-manager' ),
					'messageLabel'      => __( 'Message', 'royal-lead-manager' ),
					'closeLabel'        => __( 'Close', 'royal-lead-manager' ),
				),
			)
		);
	}

	/**
	 * Store a flash notification for SweetAlert2 display after redirect.
	 *
	 * @param string $type    'success', 'error', 'warning', or 'info'.
	 * @param string $message Notification text.
	 * @param string $title   Optional title.
	 */
	public static function set_flash( $type, $message, $title = '' ) {
		set_transient(
			'rlm_flash_' . get_current_user_id(),
			array(
				'type'    => sanitize_key( $type ),
				'title'   => sanitize_text_field( $title ),
				'message' => sanitize_text_field( $message ),
			),
			60
		);
	}

	/**
	 * Retrieve and clear the current user's flash message.
	 *
	 * @return array|null
	 */
	private static function pop_flash() {
		$key  = 'rlm_flash_' . get_current_user_id();
		$data = get_transient( $key );
		if ( false !== $data ) {
			delete_transient( $key );
			return is_array( $data ) ? $data : null;
		}
		return null;
	}

	/**
	 * Handle standard POST form submissions cleanly before headers are sent.
	 */
	public static function handle_admin_actions() {
		if ( empty( $_POST['rlm_action'] ) ) {
			return;
		}
		if ( ! RLM_Helpers::current_user_can_manage() ) {
			wp_die( esc_html__( 'You do not have permission to access this action.', 'royal-lead-manager' ) );
		}

		$action = sanitize_key( wp_unslash( $_POST['rlm_action'] ) );

		switch ( $action ) {
			case 'save_lead':
				check_admin_referer( 'rlm_save_lead' );
				$lead_id = isset( $_POST['lead_id'] ) ? absint( $_POST['lead_id'] ) : 0;
				$fields  = array(
					'name'                  => isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : '',
					'type'                  => isset( $_POST['type'] ) ? wp_unslash( $_POST['type'] ) : 'other',
					'area'                  => isset( $_POST['area'] ) ? wp_unslash( $_POST['area'] ) : '',
					'country'               => isset( $_POST['country'] ) ? wp_unslash( $_POST['country'] ) : '',
					'address'               => isset( $_POST['address'] ) ? wp_unslash( $_POST['address'] ) : '',
					'phone'                 => isset( $_POST['phone'] ) ? wp_unslash( $_POST['phone'] ) : '',
					'email'                 => isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : '',
					'website'               => isset( $_POST['website'] ) ? wp_unslash( $_POST['website'] ) : '',
					'contact_form_url'      => isset( $_POST['contact_form_url'] ) ? wp_unslash( $_POST['contact_form_url'] ) : '',
					'facebook'              => isset( $_POST['facebook'] ) ? wp_unslash( $_POST['facebook'] ) : '',
					'segment'               => isset( $_POST['segment'] ) ? wp_unslash( $_POST['segment'] ) : '',
					'priority_tier'         => isset( $_POST['priority_tier'] ) ? wp_unslash( $_POST['priority_tier'] ) : '',
					'icp_score'             => isset( $_POST['icp_score'] ) ? wp_unslash( $_POST['icp_score'] ) : '',
					'buying_signal'         => isset( $_POST['buying_signal'] ) ? wp_unslash( $_POST['buying_signal'] ) : '',
					'relevant_offer'        => isset( $_POST['relevant_offer'] ) ? wp_unslash( $_POST['relevant_offer'] ) : '',
					'outreach_channel'      => isset( $_POST['outreach_channel'] ) ? wp_unslash( $_POST['outreach_channel'] ) : '',
					'confirmation_evidence' => isset( $_POST['confirmation_evidence'] ) ? wp_unslash( $_POST['confirmation_evidence'] ) : '',
					'product'               => isset( $_POST['product'] ) ? wp_unslash( $_POST['product'] ) : '',
					'source'                => isset( $_POST['source'] ) ? wp_unslash( $_POST['source'] ) : '',
					'status'                => isset( $_POST['status'] ) ? wp_unslash( $_POST['status'] ) : 'new',
					'whatsapp_status'       => isset( $_POST['whatsapp_status'] ) ? wp_unslash( $_POST['whatsapp_status'] ) : 'unknown',
					'opt_out'               => ! empty( $_POST['opt_out'] ) ? 1 : 0,
					'assigned_to'           => isset( $_POST['assigned_to'] ) ? absint( $_POST['assigned_to'] ) : 0,
					'last_contact'          => isset( $_POST['last_contact'] ) ? wp_unslash( $_POST['last_contact'] ) : '',
					'next_followup'         => isset( $_POST['next_followup'] ) ? wp_unslash( $_POST['next_followup'] ) : '',
					'notes'                 => isset( $_POST['notes'] ) ? wp_unslash( $_POST['notes'] ) : '',
					'tags'                  => isset( $_POST['tags'] ) ? wp_unslash( $_POST['tags'] ) : '',
					'custom_fields'         => isset( $_POST['custom_fields'] ) && is_array( $_POST['custom_fields'] ) ? wp_unslash( $_POST['custom_fields'] ) : array(),
				);

				if ( $lead_id > 0 ) {
					$res = RLM_Leads::update( $lead_id, $fields );
					if ( is_wp_error( $res ) ) {
						self::set_flash( 'error', $res->get_error_message(), __( 'Validation Error', 'royal-lead-manager' ) );
						wp_safe_redirect( RLM_Helpers::admin_url( 'leads', array( 'action' => 'edit', 'id' => $lead_id ) ) );
					} else {
						self::set_flash( 'success', __( 'Lead updated successfully.', 'royal-lead-manager' ), __( 'Saved', 'royal-lead-manager' ) );
						wp_safe_redirect( RLM_Helpers::admin_url( 'leads', array( 'action' => 'view', 'id' => $lead_id ) ) );
					}
				} else {
					$res = RLM_Leads::create( $fields );
					if ( is_wp_error( $res ) ) {
						self::set_flash( 'error', $res->get_error_message(), __( 'Validation Error', 'royal-lead-manager' ) );
						wp_safe_redirect( RLM_Helpers::admin_url( 'leads', array( 'action' => 'add' ) ) );
					} else {
						RLM_Leads::add_activity( $res, 'note', __( 'Lead created.', 'royal-lead-manager' ) );
						self::set_flash( 'success', __( 'New lead added successfully.', 'royal-lead-manager' ), __( 'Lead Added', 'royal-lead-manager' ) );
						wp_safe_redirect( RLM_Helpers::admin_url( 'leads', array( 'action' => 'view', 'id' => $res ) ) );
					}
				}
				exit;

			case 'bulk_leads':
				check_admin_referer( 'rlm_bulk_leads' );
				$bulk_type = isset( $_POST['bulk_type'] ) ? sanitize_key( wp_unslash( $_POST['bulk_type'] ) ) : '';
				$ids       = isset( $_POST['lead_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['lead_ids'] ) ) : array();

				if ( 'export_csv' === $bulk_type || 'export_xlsx' === $bulk_type ) {
					$filters = array(
						'search'           => isset( $_POST['f_search'] ) ? sanitize_text_field( wp_unslash( $_POST['f_search'] ) ) : '',
						'type'             => isset( $_POST['f_type'] ) ? sanitize_key( wp_unslash( $_POST['f_type'] ) ) : '',
						'product'          => isset( $_POST['f_product'] ) ? sanitize_text_field( wp_unslash( $_POST['f_product'] ) ) : '',
						'status'           => isset( $_POST['f_status'] ) ? sanitize_key( wp_unslash( $_POST['f_status'] ) ) : '',
						'whatsapp_status'  => isset( $_POST['f_whatsapp_status'] ) ? sanitize_key( wp_unslash( $_POST['f_whatsapp_status'] ) ) : '',
						'area'             => isset( $_POST['f_area'] ) ? sanitize_text_field( wp_unslash( $_POST['f_area'] ) ) : '',
						'country'          => isset( $_POST['f_country'] ) ? sanitize_text_field( wp_unslash( $_POST['f_country'] ) ) : '',
						'outreach_channel' => isset( $_POST['f_outreach_channel'] ) ? sanitize_key( wp_unslash( $_POST['f_outreach_channel'] ) ) : '',
						'segment'          => isset( $_POST['f_segment'] ) ? sanitize_text_field( wp_unslash( $_POST['f_segment'] ) ) : '',
						'priority_tier'    => isset( $_POST['f_priority_tier'] ) ? sanitize_text_field( wp_unslash( $_POST['f_priority_tier'] ) ) : '',
						'tag'              => isset( $_POST['f_tag'] ) ? sanitize_text_field( wp_unslash( $_POST['f_tag'] ) ) : '',
						'min_score'        => isset( $_POST['f_min_score'] ) ? sanitize_text_field( wp_unslash( $_POST['f_min_score'] ) ) : '',
					);
					RLM_Leads::export( $filters, 'export_xlsx' === $bulk_type ? 'xlsx' : 'csv' );
					exit;
				}

				if ( empty( $ids ) ) {
					self::set_flash( 'warning', __( 'Please select at least one lead.', 'royal-lead-manager' ) );
				} else {
					$params = array(
						'status'        => isset( $_POST['bulk_status'] ) ? sanitize_key( wp_unslash( $_POST['bulk_status'] ) ) : '',
						'assigned_to'   => isset( $_POST['bulk_assigned_to'] ) ? absint( $_POST['bulk_assigned_to'] ) : 0,
						'tags'          => isset( $_POST['bulk_tags'] ) ? sanitize_text_field( wp_unslash( $_POST['bulk_tags'] ) ) : '',
						'product'       => isset( $_POST['bulk_product'] ) ? sanitize_text_field( wp_unslash( $_POST['bulk_product'] ) ) : '',
						'next_followup' => isset( $_POST['bulk_followup'] ) ? sanitize_text_field( wp_unslash( $_POST['bulk_followup'] ) ) : '',
					);
					$count  = RLM_Leads::bulk_action( $bulk_type, $ids, $params );
					self::set_flash(
						'success',
						sprintf(
							/* translators: %d: number of leads updated */
							__( '%d lead(s) processed successfully.', 'royal-lead-manager' ),
							$count
						)
					);
				}
				wp_safe_redirect( RLM_Helpers::admin_url( 'leads' ) );
				exit;

			case 'save_template':
				check_admin_referer( 'rlm_save_template' );
				$tpl_id = isset( $_POST['template_id'] ) ? absint( $_POST['template_id'] ) : 0;
				$data   = array(
					'name'    => isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : '',
					'channel' => isset( $_POST['channel'] ) ? wp_unslash( $_POST['channel'] ) : 'whatsapp',
					'subject' => isset( $_POST['subject'] ) ? wp_unslash( $_POST['subject'] ) : '',
					'body'    => isset( $_POST['body'] ) ? wp_unslash( $_POST['body'] ) : '',
				);
				$res    = $tpl_id > 0 ? RLM_Templates::update( $tpl_id, $data ) : RLM_Templates::create( $data );
				if ( is_wp_error( $res ) ) {
					self::set_flash( 'error', $res->get_error_message() );
				} else {
					self::set_flash( 'success', __( 'Template saved successfully.', 'royal-lead-manager' ), __( 'Saved', 'royal-lead-manager' ) );
				}
				wp_safe_redirect( RLM_Helpers::admin_url( 'templates' ) );
				exit;

			case 'delete_template':
				check_admin_referer( 'rlm_delete_template' );
				$tpl_id = isset( $_POST['template_id'] ) ? absint( $_POST['template_id'] ) : 0;
				RLM_Templates::delete( $tpl_id );
				self::set_flash( 'success', __( 'Template deleted.', 'royal-lead-manager' ) );
				wp_safe_redirect( RLM_Helpers::admin_url( 'templates' ) );
				exit;

			case 'save_settings':
				check_admin_referer( 'rlm_save_settings' );
				if ( ! current_user_can( 'manage_options' ) ) {
					wp_die( esc_html__( 'You do not have permission to change settings.', 'royal-lead-manager' ), 403 );
				}
				$tab = isset( $_POST['active_tab'] ) ? sanitize_key( wp_unslash( $_POST['active_tab'] ) ) : 'general';
				RLM_Settings::update( $_POST );
				RLM_Helpers::audit( 'settings_saved', 'Tab: ' . $tab );
				self::set_flash( 'success', __( 'Settings saved successfully.', 'royal-lead-manager' ), __( 'Settings Updated', 'royal-lead-manager' ) );
				wp_safe_redirect( RLM_Helpers::admin_url( 'settings' ) . '#' . $tab );
				exit;

			case 'repair_fake_sms_logs':
				if ( ! current_user_can( 'manage_options' ) ) {
					wp_die( esc_html__( 'Administrator permission is required to repair SMS logs.', 'royal-lead-manager' ), 403 );
				}
				check_admin_referer( 'rlm_repair_fake_sms_logs' );
				$mode  = isset( $_POST['repair_mode'] ) && 'delete' === sanitize_key( wp_unslash( $_POST['repair_mode'] ) ) ? 'delete' : 'mark_failed';
				$stats = RLM_Campaigns::repair_fake_sms_logs( $mode );
				if ( 'delete' === $mode ) {
					$msg = sprintf(
						/* translators: 1: logs deleted, 2: activity notes updated, 3: leads updated */
						__( 'Deleted %1$d legacy fake SMS log(s), corrected %2$d activity note(s), and recalculated last_contact for %3$d lead(s).', 'royal-lead-manager' ),
						$stats['logs_deleted'],
						$stats['activities_updated'],
						$stats['leads_updated']
					);
				} else {
					$msg = sprintf(
						/* translators: 1: logs marked failed, 2: activity notes updated, 3: leads updated */
						__( 'Marked %1$d legacy fake SMS log(s) as failed, corrected %2$d activity note(s), and recalculated last_contact for %3$d lead(s).', 'royal-lead-manager' ),
						$stats['logs_updated'],
						$stats['activities_updated'],
						$stats['leads_updated']
					);
				}
				self::set_flash( 'success', $msg, __( 'SMS Logs Repaired', 'royal-lead-manager' ) );
				wp_safe_redirect( RLM_Helpers::admin_url( 'campaigns', array( 'tab' => 'sms_logs' ) ) );
				exit;

			case 'create_campaign':
				check_admin_referer( 'rlm_create_campaign' );
				$res = RLM_Campaigns::create( wp_unslash( $_POST ) );
				if ( is_wp_error( $res ) ) {
					self::set_flash( 'error', $res->get_error_message(), __( 'Campaign Error', 'royal-lead-manager' ) );
				} else {
					self::set_flash( 'success', __( 'Campaign created and queued successfully.', 'royal-lead-manager' ), __( 'Campaign Launched', 'royal-lead-manager' ) );
				}
				$ch = isset( $_POST['channel'] ) ? sanitize_key( wp_unslash( $_POST['channel'] ) ) : 'email';
				wp_safe_redirect( RLM_Helpers::admin_url( 'campaigns' ) . '#tab-' . $ch );
				exit;

			case 'import_upload':
				check_admin_referer( 'rlm_import_upload' );
				$source_mode = isset( $_POST['import_source'] ) ? sanitize_key( wp_unslash( $_POST['import_source'] ) ) : 'csv';
				$csv_text    = '';

				if ( 'gsheet' === $source_mode ) {
					$url = isset( $_POST['gsheet_url'] ) ? wp_unslash( $_POST['gsheet_url'] ) : '';
					$res = RLM_Leads::fetch_google_sheets_csv( $url );
					if ( is_wp_error( $res ) ) {
						self::set_flash( 'error', $res->get_error_message(), __( 'Import Failed', 'royal-lead-manager' ) );
						wp_safe_redirect( RLM_Helpers::admin_url( 'import' ) . '#tab-gsheet' );
						exit;
					}
					$csv_text = $res;
				} else {
					if ( empty( $_FILES['csv_file']['tmp_name'] ) || ! empty( $_FILES['csv_file']['error'] ) ) {
						self::set_flash( 'error', __( 'Please upload a valid CSV file.', 'royal-lead-manager' ) );
						wp_safe_redirect( RLM_Helpers::admin_url( 'import' ) );
						exit;
					}
					$max_bytes = 5 * 1024 * 1024;
					if ( isset( $_FILES['csv_file']['size'] ) && (int) $_FILES['csv_file']['size'] > $max_bytes ) {
						self::set_flash( 'error', __( 'CSV file is too large. Maximum allowed size is 5 MB.', 'royal-lead-manager' ) );
						wp_safe_redirect( RLM_Helpers::admin_url( 'import' ) );
						exit;
					}
					$ext = strtolower( pathinfo( sanitize_file_name( $_FILES['csv_file']['name'] ), PATHINFO_EXTENSION ) );
					if ( 'csv' !== $ext && 'txt' !== $ext ) {
						self::set_flash( 'error', __( 'Only .csv files are supported.', 'royal-lead-manager' ) );
						wp_safe_redirect( RLM_Helpers::admin_url( 'import' ) );
						exit;
					}
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
					$csv_text = file_get_contents( $_FILES['csv_file']['tmp_name'] );
					if ( false === $csv_text || strlen( $csv_text ) > $max_bytes ) {
						self::set_flash( 'error', __( 'Could not read CSV file or file exceeds 5 MB limit.', 'royal-lead-manager' ) );
						wp_safe_redirect( RLM_Helpers::admin_url( 'import' ) );
						exit;
					}
				}

				$parsed = RLM_Leads::parse_csv_content( $csv_text );
				if ( empty( $parsed['headers'] ) || empty( $parsed['rows'] ) ) {
					self::set_flash( 'error', __( 'CSV appears to be empty or missing data rows.', 'royal-lead-manager' ) );
					wp_safe_redirect( RLM_Helpers::admin_url( 'import' ) );
					exit;
				}
				if ( ! empty( $parsed['truncated'] ) ) {
					self::set_flash( 'warning', __( 'Only the first 10,000 rows were loaded for import. Split larger files into smaller batches.', 'royal-lead-manager' ), __( 'Row Limit Reached', 'royal-lead-manager' ) );
				}

				set_transient( 'rlm_import_buffer_' . get_current_user_id(), $parsed, 1800 );
				wp_safe_redirect( RLM_Helpers::admin_url( 'import', array( 'step' => 'map' ) ) );
				exit;

			case 'import_execute':
				check_admin_referer( 'rlm_import_execute' );
				$parsed = get_transient( 'rlm_import_buffer_' . get_current_user_id() );
				if ( ! is_array( $parsed ) || empty( $parsed['rows'] ) ) {
					self::set_flash( 'error', __( 'Import session expired. Please upload the CSV again.', 'royal-lead-manager' ) );
					wp_safe_redirect( RLM_Helpers::admin_url( 'import' ) );
					exit;
				}

				$map            = isset( $_POST['map'] ) ? array_map( 'intval', (array) wp_unslash( $_POST['map'] ) ) : array();
				$duplicate_mode = isset( $_POST['duplicate_mode'] ) ? sanitize_key( wp_unslash( $_POST['duplicate_mode'] ) ) : 'skip';
				$defaults       = array(
					'source'  => isset( $_POST['default_source'] ) ? sanitize_text_field( wp_unslash( $_POST['default_source'] ) ) : '',
					'product' => isset( $_POST['default_product'] ) ? sanitize_text_field( wp_unslash( $_POST['default_product'] ) ) : '',
					'type'    => isset( $_POST['default_type'] ) ? sanitize_key( wp_unslash( $_POST['default_type'] ) ) : '',
					'status'  => isset( $_POST['default_status'] ) ? sanitize_key( wp_unslash( $_POST['default_status'] ) ) : 'new',
				);

				$report = RLM_Leads::import_rows( $parsed['rows'], $map, $duplicate_mode, $defaults );
				delete_transient( 'rlm_import_buffer_' . get_current_user_id() );
				set_transient( 'rlm_import_report_' . get_current_user_id(), $report, 600 );

				self::set_flash(
					'success',
					sprintf(
						/* translators: 1: added, 2: updated, 3: skipped, 4: failed */
						__( 'Import complete: %1$d added, %2$d updated, %3$d skipped, %4$d failed.', 'royal-lead-manager' ),
						$report['added'],
						$report['updated'],
						$report['skipped'],
						$report['failed']
					),
					__( 'Import Finished', 'royal-lead-manager' )
				);
				wp_safe_redirect( RLM_Helpers::admin_url( 'import', array( 'step' => 'report' ) ) );
				exit;

			case 'restore_backup':
				check_admin_referer( 'rlm_restore_backup' );
				if ( ! current_user_can( 'manage_options' ) ) {
					wp_die( esc_html__( 'You do not have permission to restore backups.', 'royal-lead-manager' ), 403 );
				}
				if ( empty( $_FILES['backup_file']['tmp_name'] ) || ! empty( $_FILES['backup_file']['error'] ) ) {
					self::set_flash( 'error', __( 'Please upload a valid JSON backup file.', 'royal-lead-manager' ) );
					wp_safe_redirect( RLM_Helpers::admin_url( 'import' ) . '#tab-backup' );
					exit;
				}
				$ext = strtolower( pathinfo( sanitize_file_name( $_FILES['backup_file']['name'] ), PATHINFO_EXTENSION ) );
				if ( 'json' !== $ext ) {
					self::set_flash( 'error', __( 'Only .json backup files are supported.', 'royal-lead-manager' ) );
					wp_safe_redirect( RLM_Helpers::admin_url( 'import' ) . '#tab-backup' );
					exit;
				}
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$json = file_get_contents( $_FILES['backup_file']['tmp_name'] );
				$res  = RLM_Exchange::restore_backup( $json );
				if ( is_wp_error( $res ) ) {
					self::set_flash( 'error', $res->get_error_message(), __( 'Restore Failed', 'royal-lead-manager' ) );
				} else {
					self::set_flash(
						'success',
						sprintf(
							/* translators: 1: leads added, 2: leads skipped, 3: templates added */
							__( 'Restore complete: %1$d lead(s) added, %2$d skipped, %3$d template(s) added.', 'royal-lead-manager' ),
							$res['leads_added'],
							$res['leads_skipped'],
							$res['templates_added']
						),
						__( 'Backup Restored', 'royal-lead-manager' )
					);
				}
				wp_safe_redirect( RLM_Helpers::admin_url( 'import' ) . '#tab-backup' );
				exit;
		}
	}

	/**
	 * Handle direct GET CSV / XLSX / JSON backup export with nonce verification.
	 */
	public static function handle_csv_export() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['rlm_export'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$format = sanitize_key( wp_unslash( $_GET['rlm_export'] ) );
		if ( ! in_array( $format, array( 'csv', 'xlsx', 'backup' ), true ) ) {
			return;
		}
		if ( ! RLM_Helpers::current_user_can_manage() ) {
			wp_die( esc_html__( 'Unauthorized.', 'royal-lead-manager' ) );
		}

		if ( 'backup' === $format ) {
			check_admin_referer( 'rlm_export_backup' );
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Only administrators can export full backups.', 'royal-lead-manager' ), 403 );
			}
			RLM_Exchange::stream_backup();
			exit;
		}

		check_admin_referer( 'rlm_export_csv' );

		$filters = array(
			'search'           => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
			'type'             => isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '',
			'product'          => isset( $_GET['product'] ) ? sanitize_text_field( wp_unslash( $_GET['product'] ) ) : '',
			'status'           => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '',
			'whatsapp_status'  => isset( $_GET['whatsapp_status'] ) ? sanitize_key( wp_unslash( $_GET['whatsapp_status'] ) ) : '',
			'area'             => isset( $_GET['area'] ) ? sanitize_text_field( wp_unslash( $_GET['area'] ) ) : '',
			'country'          => isset( $_GET['country'] ) ? sanitize_text_field( wp_unslash( $_GET['country'] ) ) : '',
			'outreach_channel' => isset( $_GET['outreach_channel'] ) ? sanitize_key( wp_unslash( $_GET['outreach_channel'] ) ) : '',
			'segment'          => isset( $_GET['segment'] ) ? sanitize_text_field( wp_unslash( $_GET['segment'] ) ) : '',
			'priority_tier'    => isset( $_GET['priority_tier'] ) ? sanitize_text_field( wp_unslash( $_GET['priority_tier'] ) ) : '',
			'tag'              => isset( $_GET['tag'] ) ? sanitize_text_field( wp_unslash( $_GET['tag'] ) ) : '',
			'min_score'        => isset( $_GET['min_score'] ) ? sanitize_text_field( wp_unslash( $_GET['min_score'] ) ) : '',
		);

		RLM_Leads::export( $filters, $format );
		exit;
	}

	/**
	 * Verify AJAX capability & nonce.
	 *
	 * @param bool $require_admin Require manage_options for sensitive settings/key/gateway actions.
	 */
	private static function verify_ajax( $require_admin = false ) {
		check_ajax_referer( 'rlm_ajax_nonce', 'nonce' );
		if ( ! RLM_Helpers::current_user_can_manage() ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'royal-lead-manager' ) ), 403 );
		}
		if ( $require_admin && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Administrator permission required.', 'royal-lead-manager' ) ), 403 );
		}
	}

	/**
	 * AJAX: Quick action on a daily batch card.
	 */
	public static function ajax_batch_action() {
		self::verify_ajax();
		$lead_id = isset( $_POST['lead_id'] ) ? absint( $_POST['lead_id'] ) : 0;
		$action  = isset( $_POST['batch_action'] ) ? sanitize_key( wp_unslash( $_POST['batch_action'] ) ) : '';
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

		$res = RLM_Batch::perform_action( $lead_id, $action, $message );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		wp_send_json_success( $res );
	}

	/**
	 * AJAX: Generate a new daily batch.
	 */
	public static function ajax_batch_generate() {
		self::verify_ajax();
		$count   = isset( $_POST['count'] ) ? absint( $_POST['count'] ) : 0;
		$product = isset( $_POST['product'] ) ? sanitize_text_field( wp_unslash( $_POST['product'] ) ) : '';
		$items    = RLM_Batch::generate_batch( $count, $product, true );
		$excluded = RLM_Batch::get_excluded_candidates( $product, 200 );
		wp_send_json_success(
			array(
				'count'   => count( $items ),
				'items'   => $items,
				'skipped' => (int) $excluded['total'],
			)
		);
	}

	/**
	 * AJAX: Quick-update lead status, follow-up, WhatsApp status, or opt-out.
	 */
	public static function ajax_lead_quick_update() {
		self::verify_ajax();
		$lead_id = isset( $_POST['lead_id'] ) ? absint( $_POST['lead_id'] ) : 0;
		$fields  = array();
		foreach ( array( 'status', 'whatsapp_status', 'next_followup', 'last_contact', 'opt_out' ) as $k ) {
			if ( isset( $_POST[ $k ] ) ) {
				$fields[ $k ] = wp_unslash( $_POST[ $k ] );
			}
		}
		$res = RLM_Leads::update( $lead_id, $fields );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		wp_send_json_success( array( 'lead' => RLM_Leads::get( $lead_id ) ) );
	}

	/**
	 * AJAX: Add an activity note/call/demo/message to a lead.
	 */
	public static function ajax_lead_add_activity() {
		self::verify_ajax();
		$lead_id = isset( $_POST['lead_id'] ) ? absint( $_POST['lead_id'] ) : 0;
		$type    = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'note';
		$body    = isset( $_POST['body'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['body'] ) ) ) : '';

		if ( '' === $body ) {
			wp_send_json_error( array( 'message' => __( 'Please enter an activity note.', 'royal-lead-manager' ) ), 400 );
		}

		$act_id = RLM_Leads::add_activity( $lead_id, $type, $body );
		if ( ! $act_id ) {
			wp_send_json_error( array( 'message' => __( 'Failed to save activity.', 'royal-lead-manager' ) ), 500 );
		}

		$labels = RLM_Helpers::get_activity_type_labels();
		wp_send_json_success(
			array(
				'id'         => $act_id,
				'type'       => $type,
				'type_label' => isset( $labels[ $type ] ) ? $labels[ $type ] : $type,
				'body'       => $body,
				'created_at' => RLM_Helpers::now(),
				'user_name'  => wp_get_current_user()->display_name,
			)
		);
	}

	/**
	 * AJAX: Delete a single lead.
	 */
	public static function ajax_lead_delete() {
		self::verify_ajax();
		$lead_id = isset( $_POST['lead_id'] ) ? absint( $_POST['lead_id'] ) : 0;
		if ( ! RLM_Leads::delete( $lead_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not delete lead.', 'royal-lead-manager' ) ), 400 );
		}
		wp_send_json_success( array( 'deleted' => $lead_id ) );
	}

	/**
	 * AJAX: Fetch a single lead record to populate the Edit Lead drawer modal.
	 */
	public static function ajax_get_lead() {
		self::verify_ajax();
		$lead_id = isset( $_POST['lead_id'] ) ? absint( $_POST['lead_id'] ) : 0;
		if ( $lead_id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid lead ID.', 'royal-lead-manager' ) ), 400 );
		}
		$lead = RLM_Leads::get( $lead_id );
		if ( ! $lead ) {
			wp_send_json_error( array( 'message' => __( 'Lead not found.', 'royal-lead-manager' ) ), 404 );
		}
		wp_send_json_success( array( 'lead' => $lead ) );
	}

	/**
	 * AJAX: Render template preview with sample data.
	 */
	public static function ajax_template_preview() {
		self::verify_ajax();
		$subject = isset( $_POST['subject'] ) ? wp_unslash( $_POST['subject'] ) : '';
		$body    = isset( $_POST['body'] ) ? wp_unslash( $_POST['body'] ) : '';
		wp_send_json_success(
			array(
				'subject' => RLM_Templates::preview( $subject ),
				'body'    => RLM_Templates::preview( $body ),
			)
		);
	}

	/**
	 * AJAX: Send a test campaign email before launching.
	 */
	public static function ajax_test_email() {
		self::verify_ajax( true );
		$tpl_id = isset( $_POST['template_id'] ) ? absint( $_POST['template_id'] ) : 0;
		$to     = isset( $_POST['to_email'] ) ? sanitize_email( wp_unslash( $_POST['to_email'] ) ) : get_option( 'admin_email' );
		$res    = RLM_Campaigns::send_test_email( $tpl_id, $to );
		if ( empty( $res['ok'] ) ) {
			wp_send_json_error( array( 'message' => $res['error'] ), 400 );
		}
		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %s: recipient email */
					__( 'Test email sent to %s.', 'royal-lead-manager' ),
					$to
				),
			)
		);
	}

	/**
	 * AJAX: Check SMS gateway account balance.
	 */
	public static function ajax_sms_balance() {
		self::verify_ajax( true );
		$gateway_id = isset( $_POST['gateway_id'] ) ? sanitize_key( wp_unslash( $_POST['gateway_id'] ) ) : '';
		$res        = RLM_Campaigns::check_sms_balance( $gateway_id );
		if ( empty( $res['ok'] ) ) {
			wp_send_json_error( array( 'message' => $res['error'] ), 400 );
		}
		wp_send_json_success(
			array(
				'balance'    => $res['balance'],
				'gateway_id' => isset( $res['gateway_id'] ) ? $res['gateway_id'] : $gateway_id,
			)
		);
	}

	/**
	 * AJAX: Create or update an SMS gateway profile.
	 */
	public static function ajax_sms_gateway_save() {
		self::verify_ajax( true );

		$raw = array(
			'id'               => isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '',
			'name'             => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'provider'         => isset( $_POST['provider'] ) ? sanitize_key( wp_unslash( $_POST['provider'] ) ) : 'generic',
			'priority'         => isset( $_POST['priority'] ) ? absint( $_POST['priority'] ) : 1,
			'status'           => ! empty( $_POST['status'] ) ? 1 : 0,
			'username'         => isset( $_POST['username'] ) ? sanitize_text_field( wp_unslash( $_POST['username'] ) ) : '',
			'api_key'          => isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '',
			'api_key_clear'    => ! empty( $_POST['api_key_clear'] ) ? 1 : 0,
			'sender_id'        => isset( $_POST['sender_id'] ) ? sanitize_text_field( wp_unslash( $_POST['sender_id'] ) ) : '',
			'transaction_type' => isset( $_POST['transaction_type'] ) ? sanitize_text_field( wp_unslash( $_POST['transaction_type'] ) ) : 'T',
			'price'            => isset( $_POST['price'] ) ? sanitize_text_field( wp_unslash( $_POST['price'] ) ) : '',
			'api_url'          => isset( $_POST['api_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['api_url'] ) ) ) : '',
			'balance_url'      => isset( $_POST['balance_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['balance_url'] ) ) ) : '',
			'api_method'       => isset( $_POST['api_method'] ) ? sanitize_text_field( wp_unslash( $_POST['api_method'] ) ) : 'POST',
			'body_format'      => isset( $_POST['body_format'] ) ? sanitize_text_field( wp_unslash( $_POST['body_format'] ) ) : 'form',
			'param_api_key'    => isset( $_POST['param_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['param_api_key'] ) ) : 'api_key',
			'param_sender_id'  => isset( $_POST['param_sender_id'] ) ? sanitize_text_field( wp_unslash( $_POST['param_sender_id'] ) ) : 'senderid',
			'param_to'         => isset( $_POST['param_to'] ) ? sanitize_text_field( wp_unslash( $_POST['param_to'] ) ) : 'number',
			'param_message'    => isset( $_POST['param_message'] ) ? sanitize_text_field( wp_unslash( $_POST['param_message'] ) ) : 'message',
			'extra_params'     => isset( $_POST['extra_params'] ) ? sanitize_textarea_field( wp_unslash( $_POST['extra_params'] ) ) : '',
		);

		$is_new = '' === $raw['id'];
		$saved  = RLM_Settings::save_sms_gateway( $raw );
		$list   = array_map( array( 'RLM_Settings', 'format_sms_gateway_for_ui' ), RLM_Settings::get_sms_gateways( false ) );

		RLM_Helpers::audit(
			$is_new ? 'sms_gateway_added' : 'sms_gateway_updated',
			$saved['name']
		);

		wp_send_json_success(
			array(
				'message'  => $is_new ? __( 'SMS gateway added.', 'royal-lead-manager' ) : __( 'SMS gateway updated.', 'royal-lead-manager' ),
				'gateway'  => RLM_Settings::format_sms_gateway_for_ui( $saved ),
				'gateways' => $list,
			)
		);
	}

	/**
	 * AJAX: Delete an SMS gateway profile.
	 */
	public static function ajax_sms_gateway_delete() {
		self::verify_ajax( true );
		$id       = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		$existing = '' !== $id ? RLM_Settings::get_sms_gateway( $id ) : null;
		if ( '' === $id || ! RLM_Settings::delete_sms_gateway( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'SMS gateway not found.', 'royal-lead-manager' ) ), 404 );
		}

		$list = array_map( array( 'RLM_Settings', 'format_sms_gateway_for_ui' ), RLM_Settings::get_sms_gateways( false ) );
		RLM_Helpers::audit( 'sms_gateway_deleted', $existing && ! empty( $existing['name'] ) ? $existing['name'] : $id );

		wp_send_json_success(
			array(
				'message'  => __( 'SMS gateway deleted.', 'royal-lead-manager' ),
				'gateways' => $list,
			)
		);
	}

	/**
	 * AJAX: Run queue processor immediately.
	 */
	public static function ajax_process_queue_now() {
		self::verify_ajax();
		$summary = RLM_Queue::process_due_items( 20 );
		wp_send_json_success( $summary );
	}

	/**
	 * AJAX: Count eligible recipients for a campaign segment (plus SMS cost estimate).
	 */
	public static function ajax_segment_count() {
		self::verify_ajax();
		$channel = isset( $_POST['channel'] ) ? sanitize_key( wp_unslash( $_POST['channel'] ) ) : 'email';
		$segment = array(
			'type'    => isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '',
			'product' => isset( $_POST['product'] ) ? sanitize_text_field( wp_unslash( $_POST['product'] ) ) : '',
			'status'  => isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '',
			'area'    => isset( $_POST['area'] ) ? sanitize_text_field( wp_unslash( $_POST['area'] ) ) : '',
		);

		$leads = RLM_Campaigns::get_segment_leads( $channel, $segment );
		$count = count( $leads );

		$response = array(
			'count' => $count,
		);

		if ( 'sms' === $channel ) {
			$tpl_id      = isset( $_POST['template_id'] ) ? absint( $_POST['template_id'] ) : 0;
			$tpl         = $tpl_id ? RLM_Templates::get( $tpl_id ) : null;
			$total_parts = 0;
			if ( $tpl ) {
				foreach ( $leads as $lead ) {
					$rendered     = RLM_Templates::render( $tpl['body'], $lead );
					$meta         = RLM_Helpers::calculate_sms_parts( $rendered );
					$total_parts += $meta['parts'];
				}
			}
			$price                      = RLM_Settings::get_effective_sms_price();
			$skipped_info               = RLM_Campaigns::count_sms_skipped_leads( $segment );
			$response['total_parts']    = $total_parts;
			$response['estimated_cost'] = $price > 0 ? round( $total_parts * $price, 2 ) : 0;
			$response['skipped_no_phone'] = (int) $skipped_info['no_phone'];
			$response['skipped_non_bd']   = (int) $skipped_info['non_bd_phone'];
		}

		wp_send_json_success( $response );
	}

	/**
	 * AJAX: Update campaign status (pause / resume / cancel).
	 */
	public static function ajax_campaign_status() {
		self::verify_ajax();
		$campaign_id = isset( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
		$status      = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		if ( ! RLM_Campaigns::set_status( $campaign_id, $status ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not update campaign status.', 'royal-lead-manager' ) ), 400 );
		}
		wp_send_json_success( array( 'status' => $status ) );
	}

	/**
	 * AJAX: Mark a follow-up completed or reschedule.
	 */
	public static function ajax_followup_done() {
		self::verify_ajax();
		$lead_id = isset( $_POST['lead_id'] ) ? absint( $_POST['lead_id'] ) : 0;
		$mode    = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'done';
		$date    = isset( $_POST['next_date'] ) ? RLM_Helpers::sanitize_date( wp_unslash( $_POST['next_date'] ) ) : '';

		if ( 'reschedule' === $mode && '' !== $date ) {
			RLM_Leads::update( $lead_id, array( 'next_followup' => $date ) );
			RLM_Leads::add_activity( $lead_id, 'note', sprintf( __( 'Follow-up rescheduled to %s.', 'royal-lead-manager' ), $date ) );
		} else {
			RLM_Leads::update(
				$lead_id,
				array(
					'last_contact'  => RLM_Helpers::today(),
					'next_followup' => '',
				)
			);
			RLM_Leads::add_activity( $lead_id, 'note', __( 'Follow-up marked as completed.', 'royal-lead-manager' ) );
		}

		wp_send_json_success( array( 'lead' => RLM_Leads::get( $lead_id ) ) );
	}

	/**
	 * AJAX: Create a new named REST API key (returns plaintext key once).
	 */
	public static function ajax_create_api_key() {
		self::verify_ajax( true );
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$res  = RLM_Settings::create_api_key( $name );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}

		$record = RLM_Settings::format_api_key_for_ui( $res['record'] );
		$keys   = array_map( array( 'RLM_Settings', 'format_api_key_for_ui' ), RLM_Settings::get_api_keys() );

		RLM_Helpers::audit( 'api_key_created', $record['name'] . ' (' . $record['prefix'] . ')' );

		wp_send_json_success(
			array(
				'key'    => $res['key'],
				'record' => $record,
				'keys'   => $keys,
			)
		);
	}

	/**
	 * AJAX: Rename an existing REST API key.
	 */
	public static function ajax_rename_api_key() {
		self::verify_ajax( true );
		$key_id = isset( $_POST['key_id'] ) ? sanitize_key( wp_unslash( $_POST['key_id'] ) ) : '';
		$name   = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';

		$existing_name = '';
		foreach ( RLM_Settings::get_api_keys() as $entry ) {
			if ( $entry['id'] === $key_id ) {
				$existing_name = (string) $entry['name'];
				break;
			}
		}

		$res = RLM_Settings::rename_api_key( $key_id, $name );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}

		$record = RLM_Settings::format_api_key_for_ui( $res );
		$keys   = array_map( array( 'RLM_Settings', 'format_api_key_for_ui' ), RLM_Settings::get_api_keys() );

		RLM_Helpers::audit(
			'api_key_renamed',
			$existing_name . ' -> ' . $record['name'] . ' (' . $record['prefix'] . ')'
		);

		wp_send_json_success(
			array(
				'record' => $record,
				'keys'   => $keys,
			)
		);
	}

	/**
	 * AJAX: Backward-compatible alias that appends a new key instead of replacing existing keys.
	 */
	public static function ajax_regenerate_api_key() {
		self::verify_ajax( true );
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		if ( '' === trim( $name ) ) {
			$name = sprintf(
				/* translators: %s: current date */
				__( 'API Key (%s)', 'royal-lead-manager' ),
				RLM_Helpers::today()
			);
		}
		$res = RLM_Settings::create_api_key( $name );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		$record = RLM_Settings::format_api_key_for_ui( $res['record'] );
		$keys   = array_map( array( 'RLM_Settings', 'format_api_key_for_ui' ), RLM_Settings::get_api_keys() );
		RLM_Helpers::audit( 'api_key_created', $record['name'] . ' (' . $record['prefix'] . ')' );
		wp_send_json_success(
			array(
				'key'    => $res['key'],
				'prefix' => $record['prefix'],
				'record' => $record,
				'keys'   => $keys,
			)
		);
	}

	/**
	 * AJAX: Revoke a specific REST API key by ID without affecting other active keys.
	 */
	public static function ajax_revoke_api_key() {
		self::verify_ajax( true );
		$key_id  = isset( $_POST['key_id'] ) ? sanitize_key( wp_unslash( $_POST['key_id'] ) ) : '';
		$revoked = RLM_Settings::revoke_api_key( $key_id );
		if ( false === $revoked ) {
			wp_send_json_error( array( 'message' => __( 'API key not found.', 'royal-lead-manager' ) ), 404 );
		}
		$keys = array_map( array( 'RLM_Settings', 'format_api_key_for_ui' ), RLM_Settings::get_api_keys() );
		RLM_Helpers::audit( 'api_key_revoked', $revoked['name'] . ' (' . $revoked['prefix'] . ')' );
		wp_send_json_success(
			array(
				'revoked' => true,
				'key_id'  => $key_id,
				'keys'    => $keys,
			)
		);
	}

	/**
	 * AJAX: Merge a duplicate lead into a primary lead.
	 */
	public static function ajax_merge_duplicates() {
		self::verify_ajax();
		$primary_id   = isset( $_POST['primary_id'] ) ? absint( $_POST['primary_id'] ) : 0;
		$secondary_id = isset( $_POST['secondary_id'] ) ? absint( $_POST['secondary_id'] ) : 0;
		$res          = RLM_Duplicates::merge( $primary_id, $secondary_id );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		wp_send_json_success( array( 'primary_id' => $primary_id, 'secondary_id' => $secondary_id ) );
	}

	/**
	 * AJAX: Re-queue failed items in a campaign for retry.
	 */
	public static function ajax_retry_campaign() {
		self::verify_ajax();
		$campaign_id = isset( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
		$count       = RLM_Queue::retry_failed( $campaign_id );
		wp_send_json_success(
			array(
				'requeued' => $count,
				'message'  => sprintf(
					/* translators: %d: number of items re-queued */
					__( '%d failed item(s) re-queued for retry.', 'royal-lead-manager' ),
					$count
				),
			)
		);
	}

	/**
	 * AJAX: Send daily follow-up reminder digest immediately (manual trigger).
	 */
	public static function ajax_send_digest_now() {
		self::verify_ajax( true );
		$res = RLM_Reminders::send_daily_digest( true );
		wp_send_json_success(
			array(
				'sent'    => $res['sent'],
				'leads'   => $res['leads'],
				'message' => sprintf(
					/* translators: 1: emails sent, 2: due leads */
					__( 'Digest sent to %1$d recipient(s) covering %2$d due follow-up(s).', 'royal-lead-manager' ),
					$res['sent'],
					$res['leads']
				),
			)
		);
	}

	/**
	 * AJAX: Manually sync recent WooCommerce orders into leads.
	 */
	public static function ajax_sync_wc() {
		self::verify_ajax( true );
		if ( ! function_exists( 'wc_get_orders' ) ) {
			wp_send_json_error( array( 'message' => __( 'WooCommerce is not active on this site.', 'royal-lead-manager' ) ), 400 );
		}
		$count = RLM_Integrations::sync_wc_orders( 100 );
		wp_send_json_success(
			array(
				'synced'  => $count,
				'message' => sprintf(
					/* translators: %d: number of orders synced */
					__( 'Synced %d WooCommerce order(s) into leads.', 'royal-lead-manager' ),
					$count
				),
			)
		);
	}

	/**
	 * AJAX: Dismiss the first-run onboarding guide banner.
	 */
	public static function ajax_dismiss_onboarding() {
		self::verify_ajax();
		update_user_meta( get_current_user_id(), 'rlm_onboarding_dismissed', 1 );
		wp_send_json_success( array( 'dismissed' => true ) );
	}

	/**
	 * AJAX: Send a synchronous test webhook request.
	 */
	public static function ajax_test_webhook() {
		self::verify_ajax( true );
		$res = RLM_Integrations::send_test_webhook();
		if ( ! $res['ok'] ) {
			$msg = $res['error'] ? $res['error'] : sprintf( __( 'Webhook returned HTTP %d.', 'royal-lead-manager' ), $res['code'] );
			wp_send_json_error( array( 'message' => $msg ), 400 );
		}
		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %d: HTTP status code */
					__( 'Test webhook delivered (HTTP %d).', 'royal-lead-manager' ),
					$res['code']
				),
			)
		);
	}

	/**
	 * Map a menu slug or short page slug to a canonical page key.
	 *
	 * @param string $raw Raw slug from request.
	 * @return string Empty string if unrecognized.
	 */
	private static function normalize_page_key( $raw ) {
		$raw = sanitize_key( $raw );
		$map = array(
			'royal-lead-manager' => 'dashboard',
			'dashboard'          => 'dashboard',
			'rlm-leads'          => 'leads',
			'leads'              => 'leads',
			'rlm-batch'          => 'batch',
			'batch'              => 'batch',
			'rlm-followups'      => 'followups',
			'followups'          => 'followups',
			'rlm-templates'      => 'templates',
			'templates'          => 'templates',
			'rlm-import'         => 'import',
			'import'             => 'import',
			'rlm-campaigns'      => 'campaigns',
			'campaigns'          => 'campaigns',
			'rlm-settings'       => 'settings',
			'settings'           => 'settings',
			'rlm-about'          => 'about',
			'about'              => 'about',
			'rlm-whats-new'      => 'whats-new',
			'whats-new'          => 'whats-new',
			'whats_new'          => 'whats-new',
		);
		return isset( $map[ $raw ] ) ? $map[ $raw ] : '';
	}

	/**
	 * Build view name and template variables for any RLM screen.
	 *
	 * @param string $page  Canonical page key.
	 * @param array  $query Optional sanitized query parameters.
	 * @return array{view:string,vars:array}|WP_Error
	 */
	private static function get_view_data( $page, $query = array() ) {
		switch ( $page ) {
			case 'dashboard':
				$stats     = RLM_Leads::get_stats();
				$followups = RLM_Leads::query(
					array(
						'followup_filter' => 'due',
						'orderby'         => 'next_followup',
						'order'           => 'ASC',
						'per_page'        => 8,
					)
				);
				return array(
					'view' => 'dashboard',
					'vars' => array(
						'current_page' => 'dashboard',
						'page_title'   => __( 'Dashboard', 'royal-lead-manager' ),
						'stats'        => $stats,
						'sms_stats'    => RLM_Campaigns::get_sms_log_stats(),
						'due_leads'    => $followups['items'],
					),
				);

			case 'leads':
				$action = isset( $query['action'] ) ? sanitize_key( $query['action'] ) : 'list';
				$id     = isset( $query['id'] ) ? absint( $query['id'] ) : 0;

				if ( 'view' === $action && $id > 0 ) {
					$lead = RLM_Leads::get( $id );
					if ( ! $lead ) {
						return new WP_Error( 'rlm_lead_not_found', __( 'Lead not found.', 'royal-lead-manager' ), array( 'status' => 404 ) );
					}
					return array(
						'view' => 'lead-detail',
						'vars' => array(
							'current_page' => 'leads',
							'page_title'   => $lead['name'],
							'lead'         => $lead,
							'activities'   => RLM_Leads::get_activities( $id, 100 ),
							'wa_templates' => RLM_Templates::get_all( 'whatsapp' ),
						),
					);
				}

				$auto_open_drawer = '';
				$auto_lead_id     = 0;
				if ( 'add' === $action ) {
					$auto_open_drawer = 'add';
				} elseif ( 'edit' === $action && $id > 0 ) {
					$auto_open_drawer = 'edit';
					$auto_lead_id     = $id;
				}

				$filters = array(
					'search'           => isset( $query['s'] ) ? sanitize_text_field( $query['s'] ) : '',
					'type'             => isset( $query['type'] ) ? sanitize_key( $query['type'] ) : '',
					'product'          => isset( $query['product'] ) ? sanitize_text_field( $query['product'] ) : '',
					'status'           => isset( $query['status'] ) ? sanitize_key( $query['status'] ) : '',
					'whatsapp_status'  => isset( $query['whatsapp_status'] ) ? sanitize_key( $query['whatsapp_status'] ) : '',
					'area'             => isset( $query['area'] ) ? sanitize_text_field( $query['area'] ) : '',
					'country'          => isset( $query['country'] ) ? sanitize_text_field( $query['country'] ) : '',
					'outreach_channel' => isset( $query['outreach_channel'] ) ? sanitize_key( $query['outreach_channel'] ) : '',
					'segment'          => isset( $query['segment'] ) ? sanitize_text_field( $query['segment'] ) : '',
					'priority_tier'    => isset( $query['priority_tier'] ) ? sanitize_text_field( $query['priority_tier'] ) : '',
					'tag'              => isset( $query['tag'] ) ? sanitize_text_field( $query['tag'] ) : '',
					'min_score'        => isset( $query['min_score'] ) ? sanitize_text_field( $query['min_score'] ) : '',
					'orderby'          => isset( $query['orderby'] ) ? sanitize_key( $query['orderby'] ) : 'created_at',
					'order'            => isset( $query['order'] ) ? sanitize_key( $query['order'] ) : 'DESC',
					'no_limit'         => false,
					'per_page'         => 250,
					'page'             => isset( $query['paged'] ) ? max( 1, absint( $query['paged'] ) ) : 1,
				);

				$result = RLM_Leads::query( $filters );

				return array(
					'view' => 'leads',
					'vars' => array(
						'current_page'      => 'leads',
						'page_title'        => __( 'All Leads', 'royal-lead-manager' ),
						'filters'           => $filters,
						'result'            => $result,
						'areas'             => RLM_Leads::distinct_values( 'area' ),
						'areas_by_country'  => RLM_Leads::areas_by_country(),
						'countries'         => RLM_Leads::distinct_values( 'country' ),
						'outreach_channels' => RLM_Helpers::get_outreach_channels(),
						'products'          => array_values( array_unique( array_merge( RLM_Settings::get_products(), RLM_Leads::distinct_values( 'product' ) ) ) ),
						'all_tags'          => RLM_Leads::all_tags(),
						'duplicate_groups'  => RLM_Duplicates::find_groups( 30 ),
						'users'             => RLM_Settings::get_assignable_users(),
						'auto_open_drawer'  => $auto_open_drawer,
						'auto_lead_id'      => $auto_lead_id,
					),
				);

			case 'batch':
				$active   = RLM_Batch::get_active_batch();
				$new_left = RLM_Leads::query(
					array(
						'status'          => 'new',
						'exclude_opt_out' => true,
						'batch_eligible'  => true,
						'per_page'        => 1,
					)
				);
				$excluded = RLM_Batch::get_excluded_candidates( '', 0 );
				return array(
					'view' => 'batch',
					'vars' => array(
						'current_page'   => 'batch',
						'page_title'     => __( "Today's WhatsApp Batch", 'royal-lead-manager' ),
						'batch'          => $active,
						'new_count'      => $new_left['total'],
						'excluded_count' => (int) $excluded['total'],
						'products'       => array_values( array_unique( array_merge( RLM_Settings::get_products(), RLM_Leads::distinct_values( 'product' ) ) ) ),
					),
				);

			case 'followups':
				$filter         = isset( $query['filter'] ) ? sanitize_key( $query['filter'] ) : 'all_scheduled';
				$country_filter = isset( $query['country'] ) ? sanitize_text_field( $query['country'] ) : '';
				if ( ! in_array( $filter, array( 'due', 'overdue', 'today', 'upcoming', 'all_scheduled', 'intl_webform' ), true ) ) {
					$filter = 'all_scheduled';
				}

				$result = RLM_Leads::query(
					array(
						'followup_filter' => $filter,
						'country'         => $country_filter,
						'orderby'         => 'next_followup',
						'order'           => 'ASC',
						'per_page'        => 300,
					)
				);

				$intl_count = RLM_Leads::query(
					array(
						'followup_filter' => 'intl_webform',
						'country'         => $country_filter,
						'per_page'        => 1,
					)
				);

				return array(
					'view' => 'followups',
					'vars' => array(
						'current_page'       => 'followups',
						'page_title'         => __( 'Follow-ups', 'royal-lead-manager' ),
						'filter'             => $filter,
						'country_filter'     => $country_filter,
						'countries'          => RLM_Leads::distinct_values( 'country' ),
						'leads'              => $result['items'],
						'intl_webform_count' => (int) $intl_count['total'],
						'wa_templates'       => RLM_Templates::get_all( 'whatsapp' ),
					),
				);

			case 'templates':
				$edit_id = isset( $query['edit'] ) ? absint( $query['edit'] ) : 0;
				$editing = $edit_id > 0 ? RLM_Templates::get( $edit_id ) : null;
				return array(
					'view' => 'templates',
					'vars' => array(
						'current_page' => 'templates',
						'page_title'   => __( 'Message Templates', 'royal-lead-manager' ),
						'templates'    => RLM_Templates::get_all(),
						'editing'      => $editing,
					),
				);

			case 'import':
				$step   = isset( $query['step'] ) ? sanitize_key( $query['step'] ) : 'upload';
				$buffer = get_transient( 'rlm_import_buffer_' . get_current_user_id() );
				$report = get_transient( 'rlm_import_report_' . get_current_user_id() );
				return array(
					'view' => 'import',
					'vars' => array(
						'current_page' => 'import',
						'page_title'   => __( 'Import / Export Leads', 'royal-lead-manager' ),
						'step'         => $step,
						'buffer'       => is_array( $buffer ) ? $buffer : null,
						'report'       => is_array( $report ) ? $report : null,
					),
				);

			case 'campaigns':
				$view_id     = isset( $query['view'] ) ? absint( $query['view'] ) : 0;
				$campaign    = $view_id > 0 ? RLM_Campaigns::get( $view_id ) : null;
				$queue_items = $campaign ? RLM_Queue::get_campaign_items( $view_id, 200 ) : array();
				$active_tab  = isset( $query['tab'] ) ? sanitize_key( $query['tab'] ) : 'campaigns';
				if ( ! in_array( $active_tab, array( 'campaigns', 'sms_logs' ), true ) ) {
					$active_tab = 'campaigns';
				}
				if ( $campaign ) {
					$active_tab = 'campaigns';
				}

				$sms_stats            = RLM_Campaigns::get_sms_log_stats();
				$legacy_fake_sms_cnt  = 0;
				$sms_categories       = array();
				$sms_logs             = array();
				$sms_logs_total       = 0;
				$sms_filters          = array(
					'status'    => isset( $query['sms_status'] ) ? sanitize_key( $query['sms_status'] ) : '',
					'source'    => isset( $query['sms_source'] ) ? sanitize_key( $query['sms_source'] ) : '',
					'category'  => isset( $query['sms_category'] ) ? sanitize_text_field( $query['sms_category'] ) : '',
					'date_from' => isset( $query['sms_from'] ) ? RLM_Helpers::sanitize_date( $query['sms_from'] ) : '',
					'date_to'   => isset( $query['sms_to'] ) ? RLM_Helpers::sanitize_date( $query['sms_to'] ) : '',
					'phone'     => isset( $query['sms_phone'] ) ? sanitize_text_field( $query['sms_phone'] ) : '',
				);

				if ( 'sms_logs' === $active_tab ) {
					$legacy_fake_sms_cnt = RLM_Campaigns::count_legacy_fake_sms_logs();
					$sms_categories      = RLM_Campaigns::distinct_sms_log_categories();
					$log_res        = RLM_Campaigns::query_sms_logs(
						array(
							'per_page'        => 500,
							'page'            => 1,
							'status'          => $sms_filters['status'],
							'source'          => $sms_filters['source'],
							'category'        => $sms_filters['category'],
							'date_from'       => $sms_filters['date_from'],
							'date_to'         => $sms_filters['date_to'],
							'phone'           => $sms_filters['phone'],
							'include_details' => true,
						)
					);
					$sms_logs       = $log_res['items'];
					$sms_logs_total = $log_res['total'];
				}

				return array(
					'view' => 'campaigns',
					'vars' => array(
						'current_page'          => 'campaigns',
						'page_title'            => 'sms_logs' === $active_tab ? __( 'SMS Logs', 'royal-lead-manager' ) : __( 'Email & SMS Campaigns', 'royal-lead-manager' ),
						'active_tab'            => $active_tab,
						'email_enabled'         => RLM_Campaigns::is_email_enabled(),
						'sms_enabled'           => RLM_Campaigns::is_sms_enabled(),
						'campaigns'             => RLM_Campaigns::get_all(),
						'email_templates'       => RLM_Templates::get_all( 'email' ),
						'sms_templates'         => RLM_Templates::get_all( 'sms' ),
						'areas'                 => RLM_Leads::distinct_values( 'area' ),
						'products'              => array_values( array_unique( array_merge( RLM_Settings::get_products(), RLM_Leads::distinct_values( 'product' ) ) ) ),
						'view_campaign'         => $campaign,
						'queue_items'           => $queue_items,
						'sms_stats'             => $sms_stats,
						'legacy_fake_sms_count' => $legacy_fake_sms_cnt,
						'sms_filters'           => $sms_filters,
						'sms_logs'              => $sms_logs,
						'sms_logs_total'        => $sms_logs_total,
						'sms_categories'        => $sms_categories,
					),
				);

			case 'settings':
				if ( ! current_user_can( 'manage_options' ) ) {
					return new WP_Error( 'rlm_forbidden', __( 'Administrator permission is required to access Settings.', 'royal-lead-manager' ), array( 'status' => 403 ) );
				}
				return array(
					'view' => 'settings',
					'vars' => array(
						'current_page' => 'settings',
						'page_title'   => __( 'Settings', 'royal-lead-manager' ),
						'settings'     => RLM_Settings::get_all(),
						'all_users'    => get_users(
							array(
								'orderby' => 'display_name',
								'order'   => 'ASC',
							)
						),
					),
				);

			case 'about':
				return array(
					'view' => 'about',
					'vars' => array(
						'current_page' => 'about',
						'page_title'   => __( 'About', 'royal-lead-manager' ),
						'check_url'    => wp_nonce_url( admin_url( 'plugins.php?rlm_check_update=1' ), 'rlm_check_update' ),
					),
				);

			case 'whats-new':
				return array(
					'view' => 'whats-new',
					'vars' => array(
						'current_page' => 'whats-new',
						'page_title'   => __( "What's New", 'royal-lead-manager' ),
						'changelog'    => RLM_Changelog::get_grouped_by_day(),
					),
				);
		}

		return new WP_Error( 'rlm_invalid_page', __( 'Invalid page requested.', 'royal-lead-manager' ), array( 'status' => 400 ) );
	}

	/**
	 * AJAX: Return rendered inner view HTML for instant tab navigation.
	 */
	public static function ajax_load_view() {
		self::verify_ajax();

		$raw_page = isset( $_POST['page'] ) ? wp_unslash( $_POST['page'] ) : 'dashboard';
		$page     = self::normalize_page_key( $raw_page );
		if ( '' === $page ) {
			wp_send_json_error( array( 'message' => __( 'Invalid page requested.', 'royal-lead-manager' ) ), 400 );
		}

		$query = array();
		if ( isset( $_POST['query'] ) && is_array( $_POST['query'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$raw_query = wp_unslash( $_POST['query'] );
			$allowed   = array( 'action', 'id', 's', 'type', 'product', 'status', 'whatsapp_status', 'area', 'country', 'segment', 'priority_tier', 'outreach_channel', 'tag', 'min_score', 'orderby', 'order', 'paged', 'filter', 'edit', 'step', 'view', 'tab', 'sms_status', 'sms_source', 'sms_category', 'sms_from', 'sms_to', 'sms_phone' );
			foreach ( $allowed as $key ) {
				if ( isset( $raw_query[ $key ] ) && is_scalar( $raw_query[ $key ] ) ) {
					$query[ $key ] = (string) $raw_query[ $key ];
				}
			}
		}

		$payload = self::get_view_data( $page, $query );
		if ( is_wp_error( $payload ) ) {
			$err_data = $payload->get_error_data();
			$status   = is_array( $err_data ) && isset( $err_data['status'] ) ? (int) $err_data['status'] : 400;
			wp_send_json_error( array( 'message' => $payload->get_error_message() ), $status );
		}

		$file = RLM_PLUGIN_DIR . 'templates/' . $payload['view'] . '.php';
		if ( ! file_exists( $file ) ) {
			wp_send_json_error( array( 'message' => __( 'View template not found.', 'royal-lead-manager' ) ), 404 );
		}

		ob_start();
		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		extract( $payload['vars'], EXTR_SKIP );
		include $file;
		$html = ob_get_clean();

		$menu_slug = 'dashboard' === $page ? 'royal-lead-manager' : 'rlm-' . $page;

		wp_send_json_success(
			array(
				'page'       => $page,
				'menu_slug'  => $menu_slug,
				'page_title' => isset( $payload['vars']['page_title'] ) ? $payload['vars']['page_title'] : '',
				'html'       => $html,
			)
		);
	}

	/**
	 * Render a template file with extracted variables.
	 *
	 * @param string $view View name (without .php).
	 * @param array  $vars Data passed to view.
	 */
	private static function render( $view, $vars = array() ) {
		if ( ! RLM_Helpers::current_user_can_manage() ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'royal-lead-manager' ) );
		}
		$file = RLM_PLUGIN_DIR . 'templates/' . $view . '.php';
		if ( ! file_exists( $file ) ) {
			wp_die( esc_html__( 'View template not found.', 'royal-lead-manager' ) );
		}
		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		extract( $vars, EXTR_SKIP );
		include RLM_PLUGIN_DIR . 'templates/layout-header.php';
		include $file;
		include RLM_PLUGIN_DIR . 'templates/layout-footer.php';
	}

	/**
	 * Helper to build and render a full admin screen.
	 *
	 * @param string $page Canonical page key.
	 */
	private static function render_page( $page ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$query   = wp_unslash( $_GET );
		$payload = self::get_view_data( $page, is_array( $query ) ? $query : array() );
		if ( is_wp_error( $payload ) ) {
			wp_die( esc_html( $payload->get_error_message() ) );
		}
		self::render( $payload['view'], $payload['vars'] );
	}

	public static function render_dashboard_page() {
		self::render_page( 'dashboard' );
	}

	public static function render_leads_page() {
		self::render_page( 'leads' );
	}

	public static function render_batch_page() {
		self::render_page( 'batch' );
	}

	public static function render_followups_page() {
		self::render_page( 'followups' );
	}

	public static function render_templates_page() {
		self::render_page( 'templates' );
	}

	public static function render_import_page() {
		self::render_page( 'import' );
	}

	public static function render_campaigns_page() {
		self::render_page( 'campaigns' );
	}

	public static function render_settings_page() {
		self::render_page( 'settings' );
	}

	public static function render_about_page() {
		self::render_page( 'about' );
	}

	public static function render_whats_new_page() {
		self::render_page( 'whats-new' );
	}
}
