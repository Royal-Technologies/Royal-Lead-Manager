<?php
/**
 * WordPress Privacy Tools (GDPR) personal data exporter and eraser.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Privacy {

	/**
	 * Wire privacy hooks.
	 */
	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	/**
	 * Register exporter callback.
	 *
	 * @param array $exporters Existing exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['royal-lead-manager'] = array(
			'exporter_friendly_name' => __( 'Royal Lead Manager', 'royal-lead-manager' ),
			'callback'               => array( __CLASS__, 'export_personal_data' ),
		);
		return $exporters;
	}

	/**
	 * Register eraser callback.
	 *
	 * @param array $erasers Existing erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['royal-lead-manager'] = array(
			'eraser_friendly_name' => __( 'Royal Lead Manager', 'royal-lead-manager' ),
			'callback'             => array( __CLASS__, 'erase_personal_data' ),
		);
		return $erasers;
	}

	/**
	 * Export lead rows matching the given email address.
	 *
	 * @param string $email_address Email to look up.
	 * @param int    $page          Pagination page.
	 * @return array
	 */
	public static function export_personal_data( $email_address, $page = 1 ) {
		global $wpdb;
		$email = sanitize_email( $email_address );
		if ( '' === $email ) {
			return array( 'data' => array(), 'done' => true );
		}

		$table = RLM_DB::table( 'leads' );
		$rows  = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE LOWER(email) = LOWER(%s) ORDER BY id ASC", $email ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);

		$export_items = array();
		foreach ( (array) $rows as $lead ) {
			$data = array(
				array( 'name' => __( 'Name', 'royal-lead-manager' ), 'value' => $lead['name'] ),
				array( 'name' => __( 'Phone', 'royal-lead-manager' ), 'value' => $lead['phone'] ),
				array( 'name' => __( 'Email', 'royal-lead-manager' ), 'value' => $lead['email'] ),
				array( 'name' => __( 'Country', 'royal-lead-manager' ), 'value' => isset( $lead['country'] ) ? $lead['country'] : '' ),
				array( 'name' => __( 'Website', 'royal-lead-manager' ), 'value' => isset( $lead['website'] ) ? $lead['website'] : '' ),
				array( 'name' => __( 'Contact Form URL', 'royal-lead-manager' ), 'value' => isset( $lead['contact_form_url'] ) ? $lead['contact_form_url'] : '' ),
				array( 'name' => __( 'Segment', 'royal-lead-manager' ), 'value' => isset( $lead['segment'] ) ? $lead['segment'] : '' ),
				array( 'name' => __( 'Outreach Channel', 'royal-lead-manager' ), 'value' => isset( $lead['outreach_channel'] ) ? $lead['outreach_channel'] : '' ),
				array( 'name' => __( 'Area', 'royal-lead-manager' ), 'value' => $lead['area'] ),
				array( 'name' => __( 'Address', 'royal-lead-manager' ), 'value' => $lead['address'] ),
				array( 'name' => __( 'Product', 'royal-lead-manager' ), 'value' => $lead['product'] ),
				array( 'name' => __( 'Source', 'royal-lead-manager' ), 'value' => $lead['source'] ),
				array( 'name' => __( 'Status', 'royal-lead-manager' ), 'value' => $lead['status'] ),
				array( 'name' => __( 'Notes', 'royal-lead-manager' ), 'value' => $lead['notes'] ),
				array( 'name' => __( 'Created At', 'royal-lead-manager' ), 'value' => $lead['created_at'] ),
			);
			$export_items[] = array(
				'group_id'          => 'rlm-leads',
				'group_label'       => __( 'Royal Lead Manager Leads', 'royal-lead-manager' ),
				'group_description' => __( 'Lead records matching this email address.', 'royal-lead-manager' ),
				'item_id'           => 'rlm-lead-' . (int) $lead['id'],
				'data'              => $data,
			);
		}

		return array(
			'data' => $export_items,
			'done' => true,
		);
	}

	/**
	 * Erase lead rows matching the given email address.
	 *
	 * @param string $email_address Email to erase.
	 * @param int    $page          Pagination page.
	 * @return array
	 */
	public static function erase_personal_data( $email_address, $page = 1 ) {
		global $wpdb;
		$email = sanitize_email( $email_address );
		if ( '' === $email ) {
			return array(
				'items_removed'  => 0,
				'items_retained' => 0,
				'messages'       => array(),
				'done'           => true,
			);
		}

		$table = RLM_DB::table( 'leads' );
		$ids   = $wpdb->get_col(
			$wpdb->prepare( "SELECT id FROM {$table} WHERE LOWER(email) = LOWER(%s)", $email ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		$removed = 0;
		foreach ( (array) $ids as $id ) {
			if ( RLM_Leads::delete( (int) $id ) ) {
				$removed++;
			}
		}

		if ( $removed > 0 ) {
			RLM_Helpers::audit( 'privacy_erased', $removed . ' lead(s) erased via WP Privacy Tools' );
		}

		return array(
			'items_removed'  => $removed,
			'items_retained' => 0,
			'messages'       => array(),
			'done'           => true,
		);
	}
}
