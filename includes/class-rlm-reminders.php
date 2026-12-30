<?php
/**
 * Daily follow-up reminder email digest & WordPress admin dashboard widget.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Reminders {

	const CRON_HOOK = 'rlm_daily_followup_digest';

	/**
	 * Wire hooks.
	 */
	public static function init() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'send_daily_digest' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register_dashboard_widget' ) );
	}

	/**
	 * Ensure daily cron is scheduled.
	 */
	public static function ensure_scheduled() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 3600, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Clear scheduled cron event (on deactivation).
	 */
	public static function unschedule() {
		$ts = wp_next_scheduled( self::CRON_HOOK );
		if ( $ts ) {
			wp_unschedule_event( $ts, self::CRON_HOOK );
		}
	}

	/**
	 * Register WP admin dashboard widget showing today's and overdue follow-ups.
	 */
	public static function register_dashboard_widget() {
		if ( ! RLM_Helpers::current_user_can_manage() ) {
			return;
		}
		wp_add_dashboard_widget(
			'rlm_followup_widget',
			__( 'Royal Lead Manager — Follow-ups Due', 'royal-lead-manager' ),
			array( __CLASS__, 'render_dashboard_widget' )
		);
	}

	/**
	 * Render WP dashboard widget HTML.
	 */
	public static function render_dashboard_widget() {
		$stats = RLM_Leads::get_stats();
		$due   = RLM_Leads::query(
			array(
				'followup_filter' => 'due',
				'orderby'         => 'next_followup',
				'order'           => 'ASC',
				'per_page'        => 6,
			)
		);
		$today = RLM_Helpers::today();

		echo '<div style="display:flex;gap:12px;margin-bottom:12px;">';
		echo '<div style="flex:1;background:#eff6ff;padding:8px 12px;border-radius:6px;"><strong>' . esc_html( (string) $stats['followups_due_today'] ) . '</strong><div style="font-size:12px;color:#475569;">' . esc_html__( 'Due Today', 'royal-lead-manager' ) . '</div></div>';
		echo '<div style="flex:1;background:#fff1f2;padding:8px 12px;border-radius:6px;"><strong>' . esc_html( (string) $stats['followups_overdue'] ) . '</strong><div style="font-size:12px;color:#be123c;">' . esc_html__( 'Overdue', 'royal-lead-manager' ) . '</div></div>';
		echo '<div style="flex:1;background:#f0fdf4;padding:8px 12px;border-radius:6px;"><strong>' . esc_html( (string) $stats['total'] ) . '</strong><div style="font-size:12px;color:#15803d;">' . esc_html__( 'Total Leads', 'royal-lead-manager' ) . '</div></div>';
		echo '</div>';

		if ( empty( $due['items'] ) ) {
			echo '<p style="color:#64748b;margin:0 0 10px;">' . esc_html__( 'No follow-ups due today or overdue.', 'royal-lead-manager' ) . '</p>';
		} else {
			echo '<ul style="margin:0 0 10px;padding:0;list-style:none;">';
			foreach ( $due['items'] as $lead ) {
				$overdue   = ( ! empty( $lead['next_followup'] ) && $lead['next_followup'] < $today );
				$url       = RLM_Helpers::admin_url( 'leads', array( 'action' => 'view', 'id' => $lead['id'] ) );
				$has_phone = '' !== trim( (string) $lead['phone'] );
				$wa_url    = $has_phone ? RLM_Helpers::build_whatsapp_url( $lead['phone'] ) : '';
				$contact   = $has_phone ? $lead['phone'] : ( ! empty( $lead['email'] ) ? $lead['email'] : ( ! empty( $lead['website'] ) ? $lead['website'] : '—' ) );
				echo '<li style="display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid #f1f5f9;">';
				echo '<div><a href="' . esc_url( $url ) . '"><strong>' . esc_html( $lead['name'] ) . '</strong></a><div style="font-size:12px;color:#64748b;">' . esc_html( $contact ) . ' &middot; ' . esc_html( $lead['next_followup'] ) . '</div></div>';
				echo '<div style="display:flex;gap:6px;align-items:center;">';
				echo '<span style="font-size:11px;padding:2px 6px;border-radius:10px;background:' . ( $overdue ? '#ffe4e6;color:#be123c;' : '#fef3c7;color:#b45309;' ) . '">' . esc_html( $overdue ? __( 'Overdue', 'royal-lead-manager' ) : __( 'Today', 'royal-lead-manager' ) ) . '</span>';
				if ( '' !== $wa_url ) {
					echo '<a href="' . esc_url( $wa_url ) . '" target="_blank" rel="noopener noreferrer" class="button button-small">' . esc_html__( 'WhatsApp', 'royal-lead-manager' ) . '</a>';
				} elseif ( ! empty( $lead['contact_form_url'] ) ) {
					echo '<a href="' . esc_url( $lead['contact_form_url'] ) . '" target="_blank" rel="noopener noreferrer" class="button button-small">' . esc_html__( 'Form', 'royal-lead-manager' ) . '</a>';
				}
				echo '</div></li>';
			}
			echo '</ul>';
		}

		echo '<p style="margin:0;text-align:right;"><a href="' . esc_url( RLM_Helpers::admin_url( 'followups', array( 'filter' => 'due' ) ) ) . '" class="button button-primary button-small">' . esc_html__( 'Open Follow-ups', 'royal-lead-manager' ) . '</a></p>';
	}

	/**
	 * Send daily follow-up reminder emails to assigned users and extra recipients.
	 *
	 * @param bool $force Send even if setting is disabled (manual test).
	 * @return array{sent:int,leads:int}
	 */
	public static function send_daily_digest( $force = false ) {
		if ( ! $force && ! RLM_Settings::get( 'followup_digest', 0 ) ) {
			return array( 'sent' => 0, 'leads' => 0 );
		}

		$due = RLM_Leads::query(
			array(
				'followup_filter' => 'due',
				'orderby'         => 'next_followup',
				'order'           => 'ASC',
				'per_page'        => 100,
			)
		);

		if ( empty( $due['items'] ) ) {
			return array( 'sent' => 0, 'leads' => 0 );
		}

		$grouped     = array();
		$admin_email = get_option( 'admin_email', '' );
		foreach ( $due['items'] as $lead ) {
			$target_email = $admin_email;
			if ( ! empty( $lead['assigned_to'] ) ) {
				$user = get_userdata( (int) $lead['assigned_to'] );
				if ( $user && is_email( $user->user_email ) ) {
					$target_email = $user->user_email;
				}
			}
			if ( is_email( $target_email ) ) {
				$grouped[ $target_email ][] = $lead;
			}
		}

		$extra = RLM_Helpers::parse_list( (string) RLM_Settings::get( 'digest_extra_emails', '' ) );
		foreach ( $extra as $em ) {
			$em = sanitize_email( $em );
			if ( is_email( $em ) && ! isset( $grouped[ $em ] ) ) {
				$grouped[ $em ] = $due['items'];
			}
		}

		$today   = RLM_Helpers::today();
		$company = RLM_Settings::get( 'company_name', get_bloginfo( 'name' ) );
		$sent    = 0;

		foreach ( $grouped as $email => $leads ) {
			$subject = sprintf(
				/* translators: 1: company name, 2: count of due follow-ups */
				__( '[%1$s] %2$d Follow-up(s) Due Today', 'royal-lead-manager' ),
				$company,
				count( $leads )
			);
			$lines = array(
				sprintf( __( 'Hello! You have %d lead follow-up(s) due or overdue as of %s:', 'royal-lead-manager' ), count( $leads ), $today ),
				'',
			);
			foreach ( $leads as $lead ) {
				$status_lbl = ( ! empty( $lead['next_followup'] ) && $lead['next_followup'] < $today ) ? __( 'OVERDUE', 'royal-lead-manager' ) : __( 'TODAY', 'royal-lead-manager' );
				$contact    = '' !== trim( (string) $lead['phone'] ) ? $lead['phone'] : ( ! empty( $lead['contact_form_url'] ) ? $lead['contact_form_url'] : ( ! empty( $lead['website'] ) ? $lead['website'] : ( ! empty( $lead['email'] ) ? $lead['email'] : '—' ) ) );
				$lines[]    = sprintf(
					'[%s] %s — %s (%s) — %s',
					$status_lbl,
					$lead['name'],
					$contact,
					$lead['next_followup'],
					RLM_Helpers::admin_url( 'leads', array( 'action' => 'view', 'id' => $lead['id'] ) )
				);
			}
			$lines[] = '';
			$lines[] = __( 'View all follow-ups:', 'royal-lead-manager' ) . ' ' . RLM_Helpers::admin_url( 'followups', array( 'filter' => 'due' ) );

			if ( wp_mail( $email, $subject, implode( "\n", $lines ) ) ) {
				$sent++;
			}
		}

		return array(
			'sent'  => $sent,
			'leads' => count( $due['items'] ),
		);
	}
}
