<?php
/**
 * Data exchange: lightweight XLSX export (pure PHP + ZipArchive), full JSON backup & restore.
 *
 * @package Royal_Lead_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RLM_Exchange {

	/**
	 * Check whether ZipArchive is available for XLSX generation.
	 *
	 * @return bool
	 */
	public static function xlsx_supported() {
		return class_exists( 'ZipArchive' );
	}

	/**
	 * Stream a minimal standards-compliant .xlsx spreadsheet to php://output.
	 *
	 * @param string  $filename Download filename.
	 * @param string[] $headers Header row labels.
	 * @param array[] $rows     Data rows.
	 */
	public static function stream_xlsx( $filename, $headers, $rows ) {
		if ( ! self::xlsx_supported() ) {
			return;
		}

		$tmp = wp_tempnam( 'rlm-xlsx' );
		if ( ! $tmp ) {
			return;
		}

		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return;
		}

		$content_types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
			. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
			. '<Default Extension="xml" ContentType="application/xml"/>'
			. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
			. '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
			. '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
			. '</Types>';

		$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
			. '</Relationships>';

		$workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
			. '<sheets><sheet name="Leads" sheetId="1" r:id="rId1"/></sheets>'
			. '</workbook>';

		$wb_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
			. '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
			. '</Relationships>';

		$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
			. '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
			. '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/></patternFill></fill></fills>'
			. '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
			. '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
			. '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="1" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
			. '</styleSheet>';

		$sheet_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

		$sheet_xml .= self::xlsx_row_xml( 1, $headers, true );
		$r_idx      = 2;
		foreach ( $rows as $row ) {
			$sheet_xml .= self::xlsx_row_xml( $r_idx, $row, false );
			$r_idx++;
		}
		$sheet_xml .= '</sheetData></worksheet>';

		$zip->addFromString( '[Content_Types].xml', $content_types );
		$zip->addFromString( '_rels/.rels', $rels );
		$zip->addFromString( 'xl/workbook.xml', $workbook );
		$zip->addFromString( 'xl/_rels/workbook.xml.rels', $wb_rels );
		$zip->addFromString( 'xl/styles.xml', $styles );
		$zip->addFromString( 'xl/worksheets/sheet1.xml', $sheet_xml );
		$zip->close();

		nocache_headers();
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
		header( 'Content-Disposition: attachment; filename=' . sanitize_file_name( $filename ) );
		header( 'Content-Length: ' . filesize( $tmp ) );
		readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	/**
	 * Build XML for one XLSX row.
	 *
	 * @param int   $row_num  1-indexed row number.
	 * @param array $cells    Row values.
	 * @param bool  $is_head  Use header style.
	 * @return string
	 */
	private static function xlsx_row_xml( $row_num, $cells, $is_head ) {
		$style = $is_head ? ' s="1"' : '';
		$xml   = '<row r="' . (int) $row_num . '">';
		$col   = 0;
		foreach ( $cells as $val ) {
			$ref  = self::col_letter( $col ) . (int) $row_num;
			$safe = htmlspecialchars( RLM_Helpers::csv_safe_cell( (string) $val ), ENT_XML1 | ENT_QUOTES, 'UTF-8' );
			$xml .= '<c r="' . $ref . '" t="inlineStr"' . $style . '><is><t xml:space="preserve">' . $safe . '</t></is></c>';
			$col++;
		}
		$xml .= '</row>';
		return $xml;
	}

	/**
	 * Convert 0-based column index to Excel column letters (A, B, ..., Z, AA, ...).
	 *
	 * @param int $index Zero-based column index.
	 * @return string
	 */
	private static function col_letter( $index ) {
		$letter = '';
		$n      = (int) $index;
		while ( $n >= 0 ) {
			$letter = chr( ( $n % 26 ) + 65 ) . $letter;
			$n      = intdiv( $n, 26 ) - 1;
		}
		return $letter;
	}

	/**
	 * Build a full JSON backup payload of plugin tables (excluding secret API keys).
	 *
	 * @return array
	 */
	public static function build_backup() {
		global $wpdb;

		$settings = RLM_Settings::get_all();
		// Never export secrets in plain backups.
		$settings['api_keys']        = array();
		$settings['api_key_hash']    = '';
		$settings['api_key_prefix']  = '';
		$settings['sms_api_key']     = '';
		$settings['webhook_secret']  = '';

		return array(
			'plugin'     => 'royal-lead-manager',
			'version'    => RLM_VERSION,
			'exported'   => RLM_Helpers::now(),
			'settings'   => $settings,
			'leads'      => $wpdb->get_results( 'SELECT * FROM ' . RLM_DB::table( 'leads' ) . ' ORDER BY id ASC', ARRAY_A ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			'activities' => $wpdb->get_results( 'SELECT * FROM ' . RLM_DB::table( 'activities' ) . ' ORDER BY id ASC', ARRAY_A ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			'templates'  => $wpdb->get_results( 'SELECT * FROM ' . RLM_DB::table( 'templates' ) . ' ORDER BY id ASC', ARRAY_A ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		);
	}

	/**
	 * Stream a JSON backup download.
	 */
	public static function stream_backup() {
		$payload  = self::build_backup();
		$filename = 'royal-lead-manager-backup-' . gmdate( 'Y-m-d-His' ) . '.json';
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . $filename );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		RLM_Helpers::audit( 'backup_exported', count( (array) $payload['leads'] ) . ' leads' );
	}

	/**
	 * Restore leads & templates from a parsed backup JSON array.
	 * Safe merge-restore: skips duplicate phones, never wipes existing data.
	 *
	 * @param string $json Raw JSON string.
	 * @return array|WP_Error Restore counts.
	 */
	public static function restore_backup( $json ) {
		$data = json_decode( (string) $json, true );
		if ( ! is_array( $data ) || empty( $data['plugin'] ) || 'royal-lead-manager' !== $data['plugin'] ) {
			return new WP_Error( 'invalid_backup', __( 'Invalid Royal Lead Manager backup file.', 'royal-lead-manager' ) );
		}

		$stats = array(
			'leads_added'     => 0,
			'leads_skipped'   => 0,
			'templates_added' => 0,
		);

		if ( ! empty( $data['leads'] ) && is_array( $data['leads'] ) ) {
			foreach ( $data['leads'] as $lead ) {
				if ( ! is_array( $lead ) || empty( $lead['name'] ) ) {
					continue;
				}
				$lead_phone   = isset( $lead['phone'] ) ? trim( (string) $lead['phone'] ) : '';
				$lead_website = isset( $lead['website'] ) ? trim( (string) $lead['website'] ) : '';
				$lead_email   = isset( $lead['email'] ) ? trim( (string) $lead['email'] ) : '';
				if ( '' === $lead_phone && '' === $lead_website && '' === $lead_email ) {
					continue;
				}
				if ( '' !== $lead_phone && RLM_Leads::find_by_phone( $lead_phone ) ) {
					$stats['leads_skipped']++;
					continue;
				}
				if ( '' === $lead_phone && '' !== $lead_website && RLM_Leads::find_by_website_domain( $lead_website ) ) {
					$stats['leads_skipped']++;
					continue;
				}
				$input = array(
					'name'                  => isset( $lead['name'] ) ? $lead['name'] : '',
					'phone'                 => $lead_phone,
					'email'                 => $lead_email,
					'type'                  => isset( $lead['type'] ) ? $lead['type'] : 'other',
					'area'                  => isset( $lead['area'] ) ? $lead['area'] : '',
					'address'               => isset( $lead['address'] ) ? $lead['address'] : '',
					'website'               => $lead_website,
					'contact_form_url'      => isset( $lead['contact_form_url'] ) ? $lead['contact_form_url'] : '',
					'facebook'              => isset( $lead['facebook'] ) ? $lead['facebook'] : '',
					'country'               => isset( $lead['country'] ) ? $lead['country'] : '',
					'segment'               => isset( $lead['segment'] ) ? $lead['segment'] : '',
					'priority_tier'         => isset( $lead['priority_tier'] ) ? $lead['priority_tier'] : '',
					'icp_score'             => isset( $lead['icp_score'] ) ? $lead['icp_score'] : null,
					'buying_signal'         => isset( $lead['buying_signal'] ) ? $lead['buying_signal'] : '',
					'relevant_offer'        => isset( $lead['relevant_offer'] ) ? $lead['relevant_offer'] : '',
					'outreach_channel'      => isset( $lead['outreach_channel'] ) ? $lead['outreach_channel'] : '',
					'confirmation_evidence' => isset( $lead['confirmation_evidence'] ) ? $lead['confirmation_evidence'] : '',
					'product'               => isset( $lead['product'] ) ? $lead['product'] : '',
					'source'                => isset( $lead['source'] ) ? $lead['source'] : '',
					'status'                => isset( $lead['status'] ) ? $lead['status'] : 'new',
					'whatsapp_status'       => isset( $lead['whatsapp_status'] ) ? $lead['whatsapp_status'] : 'unknown',
					'opt_out'               => ! empty( $lead['opt_out'] ) ? 1 : 0,
					'last_contact'          => isset( $lead['last_contact'] ) ? $lead['last_contact'] : '',
					'next_followup'         => isset( $lead['next_followup'] ) ? $lead['next_followup'] : '',
					'notes'                 => isset( $lead['notes'] ) ? $lead['notes'] : '',
					'tags'                  => isset( $lead['tags'] ) ? RLM_Helpers::decode_tags( $lead['tags'] ) : array(),
					'custom_fields'         => isset( $lead['custom_fields'] ) ? $lead['custom_fields'] : array(),
				);
				$res   = RLM_Leads::create( $input );
				if ( ! is_wp_error( $res ) ) {
					$stats['leads_added']++;
				} else {
					$stats['leads_skipped']++;
				}
			}
		}

		if ( ! empty( $data['templates'] ) && is_array( $data['templates'] ) ) {
			$existing_names = wp_list_pluck( RLM_Templates::get_all(), 'name' );
			foreach ( $data['templates'] as $tpl ) {
				if ( ! is_array( $tpl ) || empty( $tpl['name'] ) || empty( $tpl['body'] ) ) {
					continue;
				}
				if ( in_array( $tpl['name'], $existing_names, true ) ) {
					continue;
				}
				$res = RLM_Templates::create(
					array(
						'name'    => $tpl['name'],
						'channel' => isset( $tpl['channel'] ) ? $tpl['channel'] : 'whatsapp',
						'subject' => isset( $tpl['subject'] ) ? $tpl['subject'] : '',
						'body'    => $tpl['body'],
					)
				);
				if ( ! is_wp_error( $res ) ) {
					$stats['templates_added']++;
				}
			}
		}

		RLM_Helpers::audit( 'backup_restored', sprintf( '%d leads added, %d skipped, %d templates added', $stats['leads_added'], $stats['leads_skipped'], $stats['templates_added'] ) );
		return $stats;
	}
}
