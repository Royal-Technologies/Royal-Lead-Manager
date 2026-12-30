<?php
/**
 * Structured Changelog & What's New registry.
 * Automatically groups multiple same-day releases (e.g. 26.12.24, 26.12.24.1, 26.12.24.2)
 * under ONE single calendar day entry in the UI and HTML exports.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Changelog {

	/**
	 * Raw version release entries (newest first).
	 * Multiple entries sharing the same `date` (YYYY-MM-DD) are automatically grouped as 1 day.
	 *
	 * @return array[]
	 */
	public static function entries() {
		return array(
			array(
				'version' => '26.12.30.3',
				'date'    => '2026-12-30',
				'changes' => array(
					array(
						'type' => 'Feature',
						'text' => __( 'Added support for multiple named REST API keys with individual Rename and Revoke actions, one-click key copy, last-used tracking (throttled per key), and seamless preservation of any existing single API key as a Legacy API Key.', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.30.2',
				'date'    => '2026-12-30',
				'changes' => array(
					array(
						'type' => 'Improvement',
						'text' => __( 'Made the Area filter and Add/Edit Lead drawer area suggestions dependent on the selected Country, placed Country and Area side-by-side (Country first), and automatically reset or disable Area when a country has no matching areas.', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.30.1',
				'date'    => '2026-12-30',
				'changes' => array(
					array(
						'type' => 'Feature',
						'text' => __( 'Made the lead phone field optional, added international E.164 phone validation (+countrycode, 7-15 digits) alongside Bangladeshi numbers, required website or email when phone is empty, and deduplicated phone-less leads by normalized website domain (HTTP 409).', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Feature',
						'text' => __( 'Added 9 new lead fields across the database (DB v1.3.0), REST API (create/patch/list/filters), admin drawer/detail views, CSV/Excel import-export, and backup/restore: country, contact_form_url, segment, priority_tier, icp_score, buying_signal, relevant_offer, outreach_channel (whatsapp, sms, email, web_form, phone), and confirmation_evidence.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Feature',
						'text' => __( 'Isolated daily WhatsApp batches to Bangladeshi mobile leads (excluding international, phone-less, and web_form leads), added a dedicated International / Web Form follow-up list with Country filter, and added Country and Outreach Channel filter dropdowns on Leads (plus fixed export button alignment).', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Feature',
						'text' => __( 'Added Leads by Country and Leads by Outreach Channel breakdown charts to the Dashboard and /rlm/v1/stats.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Security',
						'text' => __( 'Hardened SMS and WhatsApp sending so leads without a phone number (or non-Bangladeshi numbers for BD SMS gateways) are automatically excluded and reported as skipped with a reason in API/batch responses and queue logs.', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.30',
				'date'    => '2026-12-30',
				'changes' => array(
					array(
						'type' => 'Fix',
						'text' => __( 'Tightened desktop navigation tab spacing and added slim/hidden overflow scrollbar styling so all tabs fit on one line without a scrollbar on desktop while staying cleanly scrollable on narrow screens.', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.28',
				'date'    => '2026-12-28',
				'changes' => array(
					array(
						'type' => 'Improvement',
						'text' => __( 'Updated the SMS Logs table: renamed Date to Date & Time, narrowed the Lead column, fixed Error / ID width to 120px, removed the Message column, and added an Action column with a view icon that opens the full message in a popup.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Improvement',
						'text' => __( "Split About and What's New into two separate top-level navigation tabs and admin submenus without sub-tabs.", 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.27.3',
				'date'    => '2026-12-27',
				'changes' => array(
					array(
						'type' => 'Fix',
						'text' => __( 'Updated BDWebs SMS integration to use the official HTTPS endpoint (smsapi.cloudex.top) and documented parameters only (username, password, sender, text, to), with strict HTTP status and JSON status 201 confirmation and real apiMessageId tracking.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Fix',
						'text' => __( 'Removed the placeholder gw_legacy gateway_id fallback across all SMS providers, stopped retrying POST via GET on timeout/network errors to prevent duplicate sends, and ensured /rlm/v1/sms/status returns balance: null when live balance cannot be fetched.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Fix',
						'text' => __( 'Added an administrator-only cleanup banner on Campaigns -> SMS Logs to mark failed or delete legacy gw_legacy sent logs while correcting affected lead activity notes and recalculating last_contact.', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.27.2',
				'date'    => '2026-12-27',
				'changes' => array(
					array(
						'type' => 'Feature',
						'text' => __( 'Added an SMS Logs tab under Lead Manager -> Campaigns with status, source, category, date, and phone filters, plus an SMS Delivery Overview card on the Dashboard.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Improvement',
						'text' => __( 'Campaign queue SMS dispatches (sent and failed) are now recorded in wp_rlm_sms_logs alongside REST API sends.', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.27.1',
				'date'    => '2026-12-27',
				'changes' => array(
					array(
						'type' => 'Feature',
						'text' => __( 'Added SMS REST API endpoints under rlm/v1: GET /sms/status, POST /sms/send (with dry_run, deduplication, opt-out/excluded protection, balance enforcement, 5 req/min rate limit, same-day repeat warning, activity/last_contact updates), and GET /sms/log backed by the new wp_rlm_sms_logs table.', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.27',
				'date'    => '2026-12-27',
				'changes' => array(
					array(
						'type' => 'Fix',
						'text' => __( 'Fixed a fatal error when saving, updating, or deleting SMS API gateways in Settings (replaced undefined RLM_DB::log_activity call with RLM_Helpers::audit).', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Fix',
						'text' => __( 'Restored eSMS-compatible built-in BDWebs SMS send and balance endpoints so BDWebs SMS works out of the box with just username and password, matching eSMS.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Improvement',
						'text' => __( 'Auto-fetched formatted live balances in the SMS APIs table, clarified BDWebs/MimSMS drawer labels and optional URL hints, and surfaced server error details on AJAX failures.', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.26',
				'date'    => '2026-12-26',
				'changes' => array(
					array(
						'type' => 'Fix',
						'text' => __( 'Aligned the first and last date labels on the Last 30 Days Activity chart so they are no longer clipped at the left and right edges.', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.25.3',
				'date'    => '2026-12-25',
				'changes' => array(
					array(
						'type' => 'Fix',
						'text' => __( 'Removed a stray closing PHP tag in the dashboard template that caused the onboarding visibility assignment to render as raw text.', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.25.2',
				'date'    => '2026-12-25',
				'changes' => array(
					array(
						'type' => 'Feature',
						'text' => __( 'Added lead tags, custom fields (up to 20), lead scoring (0-100 Hot/Warm/Cold), duplicate detection and safe merge, extended bulk actions, and drag-and-drop Kanban pipeline view.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Feature',
						'text' => __( 'Added native Excel (.xlsx) export, JSON backup and merge-restore, campaign Retry Failed with delivery progress bar, daily follow-up email digest, and WordPress dashboard widget.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Feature',
						'text' => __( 'Added auto lead capture integrations for Rafin Addons Pro Forms, Contact Form 7, WPForms, Elementor Pro Forms, WooCommerce orders, inbound REST webhook (/rlm/v1/webhook/form), and signed outbound webhooks with a Test button.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Feature',
						'text' => __( 'Added WordPress Privacy Tools (GDPR) exporter/eraser, Audit Log tab, Source Conversion report, and dismissible onboarding guide.', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.25.1',
				'date'    => '2026-12-25',
				'changes' => array(
					array(
						'type' => 'Security',
						'text' => __( 'Hardened REST API with per-IP failed authentication throttling, HTTPS enforcement on non-local sites (filterable via rlm_api_require_https), and POST /rlm/v1/batch (legacy GET retained with deprecation header).', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Security',
						'text' => __( 'Updated email unsubscribe flow to show a POST confirmation page on GET (preventing scanner-triggered opt-outs) and added RFC 8058 List-Unsubscribe-Post one-click header support.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Security',
						'text' => __( 'Restricted remote Royal Hub team avatar color values to safe CSS color and gradient syntax.', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.25',
				'date'    => '2026-12-25',
				'changes' => array(
					array(
						'type' => 'Security',
						'text' => __( 'Hardened Google Sheets CSV import with strict host allowlist (docs.google.com and *.googleusercontent.com), wp_safe_remote_get(), and a 5 MB response size limit.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Security',
						'text' => __( 'Restricted Settings, API key management, SMS balance checks, and test email sending to administrator accounts (manage_options).', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Security',
						'text' => __( 'Required HTTPS and TLS certificate verification (sslverify = true) for BDWebs SMS gateway send and balance requests.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Security',
						'text' => __( 'Prevented CSV import update mode from downgrading opt_out or protected statuses (opted_out, excluded).', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Security',
						'text' => __( 'Added trusted HTTPS GitHub host validation for updater package URLs and enforced CSV upload limits (5 MB max, 10,000 rows max).', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.24.1',
				'date'    => '2026-12-24',
				'changes' => array(
					array(
						'type' => 'Fix',
						'text' => __( 'Restored visible SVG dropdown chevron arrows on all select fields and the DataTables entries per page selector.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Fix',
						'text' => __( 'Widened the DataTables entries per page dropdown (min-width 76px, right padding 32px) so values never overlap the arrow.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Improvement',
						'text' => __( 'Unified control height (40px) across all inputs, selects, search inputs, and buttons across every screen, fixing WordPress core line-height and max-width overrides.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Improvement',
						'text' => __( 'Moved the top-level Lead Manager admin menu directly above Comments (position 24).', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Improvement',
						'text' => __( 'Polished DataTables controls and pagination, filter bar actions layout, flex form button widths, dashboard status bar colors, WhatsApp template card spacing, action button grouping, and default newest-first lead ordering.', 'royal-lead-manager' ),
					),
				),
			),
			array(
				'version' => '26.12.24',
				'date'    => '2026-12-24',
				'changes' => array(
					array(
						'type' => 'Feature',
						'text' => __( 'Initial public free release of Royal Lead Manager with full lead CRUD, Bangladeshi phone normalization (01XXXXXXXXX), duplicate detection, and status pipeline.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Feature',
						'text' => __( 'Daily WhatsApp Batch screen with rotating templates, manual click-to-chat wa.me links (no automation), and one-click Sent / No WhatsApp / Replied / Skip actions.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Feature',
						'text' => __( 'CSV upload with column mapping, duplicate skip/update report, Google Sheets published CSV URL import, and UTF-8 CSV export.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Feature',
						'text' => __( 'Optional Bulk Email (WP-Cron throttle, wp_mail, signed unsubscribe link, 3-fail auto-exclude) and optional Bulk SMS (generic HTTP gateway, Bangla 70-char part counter, cost estimate, balance check).', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Feature',
						'text' => __( 'REST API (rlm/v1) with HMAC-hashed X-RLM-Key authentication, per-key rate limiting, and 7 endpoints for tools and AI assistants.', 'royal-lead-manager' ),
					),
					array(
						'type' => 'Feature',
						'text' => __( 'Modern responsive UI with instant client-side tab switching, local DataTables, local SweetAlert2 dialogs, inline SVG 30-day activity chart, GitHub auto-updater with banners/icons, and About/What\'s New spotlight.', 'royal-lead-manager' ),
					),
				),
			),
		);
	}

	/**
	 * Group entries by calendar day so multiple same-day releases (e.g. 26.12.24, 26.12.24.1)
	 * display together as a single day block.
	 *
	 * @return array[]
	 */
	public static function get_grouped_by_day() {
		$grouped = array();

		foreach ( self::entries() as $entry ) {
			$day_key = ! empty( $entry['date'] ) ? $entry['date'] : self::date_from_version( $entry['version'] );

			if ( ! isset( $grouped[ $day_key ] ) ) {
				$grouped[ $day_key ] = array(
					'date'     => $day_key,
					'display'  => self::format_day_label( $day_key ),
					'versions' => array(),
					'changes'  => array(),
				);
			}

			$grouped[ $day_key ]['versions'][] = $entry['version'];
			if ( ! isset( $grouped[ $day_key ]['latest_version'] ) || version_compare( $entry['version'], $grouped[ $day_key ]['latest_version'], '>' ) ) {
				$grouped[ $day_key ]['latest_version'] = $entry['version'];
			}
			foreach ( (array) $entry['changes'] as $change ) {
				$change['version']                = $entry['version'];
				$grouped[ $day_key ]['changes'][] = $change;
			}
		}

		// Sort newest day first.
		krsort( $grouped );
		return array_values( $grouped );
	}

	/**
	 * Derive a YYYY-MM-DD date from a YY.MM.DD(.N) version string.
	 *
	 * @param string $version Version string.
	 * @return string
	 */
	public static function date_from_version( $version ) {
		if ( preg_match( '/^(\d{2})\.(\d{2})\.(\d{2})/', (string) $version, $m ) ) {
			return '20' . $m[1] . '-' . $m[2] . '-' . $m[3];
		}
		return gmdate( 'Y-m-d' );
	}

	/**
	 * Format YYYY-MM-DD as a clean readable date string.
	 *
	 * @param string $date YYYY-MM-DD string.
	 * @return string
	 */
	public static function format_day_label( $date ) {
		$ts = strtotime( $date );
		if ( ! $ts ) {
			return $date;
		}
		return date_i18n( get_option( 'date_format', 'F j, Y' ), $ts );
	}

	/**
	 * Render changelog as compact HTML grouped by day (for WP plugin details modal & manifest).
	 *
	 * @return string
	 */
	public static function render_html_list() {
		$days = self::get_grouped_by_day();
		$out  = '';

		foreach ( $days as $day ) {
			$latest_ver = ! empty( $day['latest_version'] ) ? $day['latest_version'] : ( isset( $day['versions'][0] ) ? $day['versions'][0] : '' );
			$ver_label  = '' !== $latest_ver ? ' (' . esc_html( $latest_ver ) . ')' : '';
			$out       .= '<h4>' . esc_html( $day['display'] ) . $ver_label . '</h4><ul>';
			foreach ( $day['changes'] as $change ) {
				$out .= '<li><strong>' . esc_html( $change['type'] ) . ':</strong> ' . esc_html( $change['text'] ) . '</li>';
			}
			$out .= '</ul>';
		}

		return $out;
	}
}
