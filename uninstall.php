<?php
/**
 * Uninstall script for Royal Lead Manager.
 * Drops custom database tables and plugin options ONLY if the user explicitly enabled
 * "Delete all plugin tables and settings when uninstalling" in Settings.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$rlm_settings = get_option( 'rlm_settings', array() );
if ( ! is_array( $rlm_settings ) || empty( $rlm_settings['delete_data_on_uninstall'] ) ) {
	return;
}

global $wpdb;

$rlm_tables = array(
	$wpdb->prefix . 'rlm_leads',
	$wpdb->prefix . 'rlm_activities',
	$wpdb->prefix . 'rlm_templates',
	$wpdb->prefix . 'rlm_campaigns',
	$wpdb->prefix . 'rlm_queue',
	$wpdb->prefix . 'rlm_sms_logs',
);

foreach ( $rlm_tables as $rlm_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$rlm_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

$rlm_options = array(
	'rlm_settings',
	'rlm_db_version',
	'rlm_unsubscribe_secret',
	'rlm_active_batch',
	'rlm_campaign_unsubscribes',
	'rlm_rotation_offset_whatsapp',
	'rlm_rotation_offset_email',
	'rlm_rotation_offset_sms',
);

foreach ( $rlm_options as $rlm_option ) {
	delete_option( $rlm_option );
}

delete_site_transient( 'rlm_update_info_cache' );
delete_transient( 'rlm_queue_lock' );

// Remove custom capability from administrator role.
$rlm_admin = get_role( 'administrator' );
if ( $rlm_admin && $rlm_admin->has_cap( 'manage_rlm_leads' ) ) {
	$rlm_admin->remove_cap( 'manage_rlm_leads' );
}
