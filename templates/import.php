<?php
/**
 * Import / Export screen with right-slide-over drawer forms (CSV Upload, Google Sheets CSV URL,
 * and Step 2 column mapping) and detailed import report.
 *
 * @package Royal_Lead_Manager
 *
 * @var string     $step
 * @var array|null $buffer
 * @var array|null $report
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lead_fields = array(
	''                      => __( '— Skip Column —', 'royal-lead-manager' ),
	'name'                  => __( 'Name (Required)', 'royal-lead-manager' ),
	'phone'                 => __( 'Phone (Optional, BD or +E.164)', 'royal-lead-manager' ),
	'type'                  => __( 'Type', 'royal-lead-manager' ),
	'area'                  => __( 'Area', 'royal-lead-manager' ),
	'country'               => __( 'Country', 'royal-lead-manager' ),
	'address'               => __( 'Address', 'royal-lead-manager' ),
	'email'                 => __( 'Email', 'royal-lead-manager' ),
	'website'               => __( 'Website', 'royal-lead-manager' ),
	'contact_form_url'      => __( 'Contact Form URL', 'royal-lead-manager' ),
	'facebook'              => __( 'Facebook', 'royal-lead-manager' ),
	'segment'               => __( 'Segment', 'royal-lead-manager' ),
	'priority_tier'         => __( 'Priority Tier', 'royal-lead-manager' ),
	'icp_score'             => __( 'ICP Score', 'royal-lead-manager' ),
	'buying_signal'         => __( 'Buying Signal', 'royal-lead-manager' ),
	'relevant_offer'        => __( 'Relevant Offer', 'royal-lead-manager' ),
	'outreach_channel'      => __( 'Outreach Channel', 'royal-lead-manager' ),
	'confirmation_evidence' => __( 'Confirmation Evidence', 'royal-lead-manager' ),
	'product'               => __( 'Product', 'royal-lead-manager' ),
	'source'                => __( 'Source', 'royal-lead-manager' ),
	'status'                => __( 'Status', 'royal-lead-manager' ),
	'whatsapp_status'       => __( 'WhatsApp Status', 'royal-lead-manager' ),
	'next_followup'         => __( 'Next Follow-up Date', 'royal-lead-manager' ),
	'notes'                 => __( 'Notes', 'royal-lead-manager' ),
);

$rlm_statuses = RLM_Settings::get_statuses();
$rlm_types    = RLM_Settings::get_lead_types();
$export_url   = wp_nonce_url( add_query_arg( 'rlm_export', 'csv', admin_url( 'admin.php?page=rlm-leads' ) ), 'rlm_export_csv' );
$xlsx_url     = wp_nonce_url( add_query_arg( 'rlm_export', 'xlsx', admin_url( 'admin.php?page=rlm-leads' ) ), 'rlm_export_csv' );
$backup_url   = wp_nonce_url( add_query_arg( 'rlm_export', 'backup', admin_url( 'admin.php?page=rlm-leads' ) ), 'rlm_export_backup' );
?>

<section class="rlm-card">
	<div class="rlm-card-header">
		<div>
			<h2><?php esc_html_e( 'Import / Export Leads', 'royal-lead-manager' ); ?></h2>
			<p class="rlm-muted"><?php esc_html_e( 'Import leads from a CSV file or published Google Sheets CSV URL, or export your leads for Excel.', 'royal-lead-manager' ); ?></p>
		</div>
	</div>

	<div class="rlm-import-cards">
		<div class="rlm-import-action-card">
			<span class="rlm-kpi-icon"><span class="dashicons dashicons-media-spreadsheet"></span></span>
			<h3><?php esc_html_e( 'CSV File Upload', 'royal-lead-manager' ); ?></h3>
			<p><?php esc_html_e( 'Upload a UTF-8 CSV file, map columns, and skip or update duplicate Bangladesh phone numbers.', 'royal-lead-manager' ); ?></p>
			<button type="button" class="rlm-btn rlm-btn-primary" data-rlm-drawer-open="rlm-drawer-import-csv">
				<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Upload CSV', 'royal-lead-manager' ); ?>
			</button>
		</div>

		<div class="rlm-import-action-card">
			<span class="rlm-kpi-icon"><span class="dashicons dashicons-admin-links"></span></span>
			<h3><?php esc_html_e( 'Google Sheets CSV URL', 'royal-lead-manager' ); ?></h3>
			<p><?php esc_html_e( 'Fetch leads directly from a published Google Sheets HTTPS CSV export link.', 'royal-lead-manager' ); ?></p>
			<button type="button" class="rlm-btn rlm-btn-outline" data-rlm-drawer-open="rlm-drawer-import-gsheet">
				<span class="dashicons dashicons-cloud"></span> <?php esc_html_e( 'Import from Sheet', 'royal-lead-manager' ); ?>
			</button>
		</div>

		<div class="rlm-import-action-card">
			<span class="rlm-kpi-icon"><span class="dashicons dashicons-download"></span></span>
			<h3><?php esc_html_e( 'Export CSV / Excel', 'royal-lead-manager' ); ?></h3>
			<p><?php esc_html_e( 'Download all leads formatted with UTF-8 BOM for Excel or as a native .xlsx spreadsheet.', 'royal-lead-manager' ); ?></p>
			<div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:center;">
				<a href="<?php echo esc_url( $export_url ); ?>" class="rlm-btn rlm-btn-secondary">
					<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'CSV', 'royal-lead-manager' ); ?>
				</a>
				<?php if ( RLM_Exchange::xlsx_supported() ) : ?>
					<a href="<?php echo esc_url( $xlsx_url ); ?>" class="rlm-btn rlm-btn-outline">
						<span class="dashicons dashicons-media-spreadsheet"></span> <?php esc_html_e( 'Excel (.xlsx)', 'royal-lead-manager' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<div class="rlm-import-action-card">
				<span class="rlm-kpi-icon"><span class="dashicons dashicons-backup"></span></span>
				<h3><?php esc_html_e( 'Backup & Restore (JSON)', 'royal-lead-manager' ); ?></h3>
				<p><?php esc_html_e( 'Download a full backup (without secret keys) or merge-restore leads & templates from a JSON file.', 'royal-lead-manager' ); ?></p>
				<div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:center;">
					<a href="<?php echo esc_url( $backup_url ); ?>" class="rlm-btn rlm-btn-outline">
						<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Backup', 'royal-lead-manager' ); ?>
					</a>
					<button type="button" class="rlm-btn rlm-btn-secondary" data-rlm-drawer-open="rlm-drawer-restore-backup">
						<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Restore', 'royal-lead-manager' ); ?>
					</button>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<div class="rlm-drawer-overlay" id="rlm-drawer-restore-backup" role="dialog" aria-modal="true" aria-hidden="true">
		<div class="rlm-drawer">
			<div class="rlm-drawer-header">
				<div class="rlm-drawer-header-text">
					<h2 class="rlm-drawer-title"><?php esc_html_e( 'Restore Backup (JSON)', 'royal-lead-manager' ); ?></h2>
					<p class="rlm-drawer-subtitle"><?php esc_html_e( 'Existing phone numbers and templates are preserved (merge-only restore).', 'royal-lead-manager' ); ?></p>
				</div>
				<button type="button" class="rlm-drawer-close" data-rlm-drawer-close aria-label="<?php esc_attr_e( 'Close', 'royal-lead-manager' ); ?>">
					<span class="dashicons dashicons-no-alt"></span>
				</button>
			</div>
			<form method="post" enctype="multipart/form-data" class="rlm-drawer-form">
				<?php wp_nonce_field( 'rlm_restore_backup' ); ?>
				<input type="hidden" name="rlm_action" value="restore_backup" />
				<div class="rlm-drawer-body">
					<div class="rlm-field">
						<label><?php esc_html_e( 'Backup JSON File *', 'royal-lead-manager' ); ?></label>
						<input type="file" name="backup_file" accept=".json" required class="rlm-input" />
					</div>
				</div>
				<div class="rlm-drawer-footer">
					<span></span>
					<div class="rlm-drawer-footer-actions">
						<button type="button" class="rlm-btn rlm-btn-ghost" data-rlm-drawer-close><?php esc_html_e( 'Close', 'royal-lead-manager' ); ?></button>
						<button type="submit" class="rlm-btn rlm-btn-primary"><?php esc_html_e( 'Restore Now', 'royal-lead-manager' ); ?></button>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php if ( 'map' === $step && is_array( $buffer ) ) : ?>
		<div class="rlm-detail-block" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
			<div class="rlm-muted">
				<?php
				printf(
					/* translators: %d: number of rows ready to map */
					esc_html__( '%d row(s) are ready for column mapping.', 'royal-lead-manager' ),
					count( $buffer['rows'] )
				);
				?>
			</div>
			<button type="button" class="rlm-btn rlm-btn-primary" data-rlm-drawer-open="rlm-drawer-import-map">
				<span class="dashicons dashicons-database-import"></span> <?php esc_html_e( 'Open Column Mapping', 'royal-lead-manager' ); ?>
			</button>
		</div>
	<?php endif; ?>
</section>

<?php if ( 'report' === $step && is_array( $report ) ) : ?>
	<section class="rlm-card">
		<div class="rlm-card-header">
			<h2><?php esc_html_e( 'Import Report', 'royal-lead-manager' ); ?></h2>
			<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads' ) ); ?>" class="rlm-btn rlm-btn-primary"><?php esc_html_e( 'View All Leads', 'royal-lead-manager' ); ?></a>
		</div>

		<div class="rlm-kpi-grid rlm-kpi-4">
			<div class="rlm-kpi-card rlm-tone-emerald">
				<div class="rlm-kpi-label"><?php esc_html_e( 'Added', 'royal-lead-manager' ); ?></div>
				<div class="rlm-kpi-value"><?php echo esc_html( (string) $report['added'] ); ?></div>
			</div>
			<div class="rlm-kpi-card rlm-tone-blue">
				<div class="rlm-kpi-label"><?php esc_html_e( 'Updated', 'royal-lead-manager' ); ?></div>
				<div class="rlm-kpi-value"><?php echo esc_html( (string) $report['updated'] ); ?></div>
			</div>
			<div class="rlm-kpi-card rlm-tone-amber">
				<div class="rlm-kpi-label"><?php esc_html_e( 'Skipped Duplicates', 'royal-lead-manager' ); ?></div>
				<div class="rlm-kpi-value"><?php echo esc_html( (string) $report['skipped'] ); ?></div>
			</div>
			<div class="rlm-kpi-card rlm-tone-rose">
				<div class="rlm-kpi-label"><?php esc_html_e( 'Failed', 'royal-lead-manager' ); ?></div>
				<div class="rlm-kpi-value"><?php echo esc_html( (string) $report['failed'] ); ?></div>
			</div>
		</div>

		<?php if ( ! empty( $report['errors'] ) ) : ?>
			<div class="rlm-detail-block">
				<h3><?php esc_html_e( 'Row Errors (first 50)', 'royal-lead-manager' ); ?></h3>
				<ul class="rlm-error-list">
					<?php foreach ( $report['errors'] as $err ) : ?>
						<li><?php echo esc_html( $err ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</section>
<?php endif; ?>

<!-- Right Slide-Over Drawer: CSV File Upload -->
<div class="rlm-drawer-overlay" id="rlm-drawer-import-csv" role="dialog" aria-modal="true" aria-labelledby="rlm-drawer-csv-title" aria-hidden="true">
	<div class="rlm-drawer rlm-drawer-sm">
		<div class="rlm-drawer-header">
			<div class="rlm-drawer-header-text">
				<h2 class="rlm-drawer-title" id="rlm-drawer-csv-title"><?php esc_html_e( 'Upload CSV File', 'royal-lead-manager' ); ?></h2>
				<p class="rlm-drawer-subtitle"><?php esc_html_e( 'Step 1 of 2: Select a UTF-8 CSV file.', 'royal-lead-manager' ); ?></p>
			</div>
			<button type="button" class="rlm-drawer-close" data-rlm-drawer-close aria-label="<?php esc_attr_e( 'Close modal', 'royal-lead-manager' ); ?>" title="<?php esc_attr_e( 'Close', 'royal-lead-manager' ); ?>">
				<span class="dashicons dashicons-no-alt"></span>
			</button>
		</div>

		<form method="post" enctype="multipart/form-data" class="rlm-drawer-form">
			<?php wp_nonce_field( 'rlm_import_upload' ); ?>
			<input type="hidden" name="rlm_action" value="import_upload" />
			<input type="hidden" name="import_source" value="csv" />
			<div class="rlm-drawer-body">
				<div class="rlm-field">
					<label for="rlm-csv-file"><?php esc_html_e( 'Select UTF-8 CSV File', 'royal-lead-manager' ); ?></label>
					<input type="file" id="rlm-csv-file" name="csv_file" accept=".csv" required class="rlm-input" />
					<small class="rlm-help"><?php esc_html_e( 'Next step lets you map every column and choose skip or update for duplicate BD phone numbers.', 'royal-lead-manager' ); ?></small>
				</div>
			</div>
			<div class="rlm-drawer-footer">
				<span></span>
				<div class="rlm-drawer-footer-actions">
					<button type="button" class="rlm-btn rlm-btn-ghost" data-rlm-drawer-close><?php esc_html_e( 'Close', 'royal-lead-manager' ); ?></button>
					<button type="submit" class="rlm-btn rlm-btn-primary">
						<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Upload & Map Columns', 'royal-lead-manager' ); ?>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>

<!-- Right Slide-Over Drawer: Google Sheets CSV URL -->
<div class="rlm-drawer-overlay" id="rlm-drawer-import-gsheet" role="dialog" aria-modal="true" aria-labelledby="rlm-drawer-gsheet-title" aria-hidden="true">
	<div class="rlm-drawer rlm-drawer-sm">
		<div class="rlm-drawer-header">
			<div class="rlm-drawer-header-text">
				<h2 class="rlm-drawer-title" id="rlm-drawer-gsheet-title"><?php esc_html_e( 'Import from Google Sheets', 'royal-lead-manager' ); ?></h2>
				<p class="rlm-drawer-subtitle"><?php esc_html_e( 'Step 1 of 2: Paste published CSV link.', 'royal-lead-manager' ); ?></p>
			</div>
			<button type="button" class="rlm-drawer-close" data-rlm-drawer-close aria-label="<?php esc_attr_e( 'Close modal', 'royal-lead-manager' ); ?>" title="<?php esc_attr_e( 'Close', 'royal-lead-manager' ); ?>">
				<span class="dashicons dashicons-no-alt"></span>
			</button>
		</div>

		<form method="post" class="rlm-drawer-form">
			<?php wp_nonce_field( 'rlm_import_upload' ); ?>
			<input type="hidden" name="rlm_action" value="import_upload" />
			<input type="hidden" name="import_source" value="gsheet" />
			<div class="rlm-drawer-body">
				<div class="rlm-field">
					<label for="rlm-gsheet-url"><?php esc_html_e( 'Published Google Sheets CSV URL', 'royal-lead-manager' ); ?></label>
					<input type="url" id="rlm-gsheet-url" name="gsheet_url" required class="rlm-input" placeholder="https://docs.google.com/spreadsheets/d/.../pub?output=csv" />
					<small class="rlm-help"><?php esc_html_e( 'In Google Sheets: File -> Share -> Publish to web -> Choose CSV format, then paste the HTTPS URL here.', 'royal-lead-manager' ); ?></small>
				</div>
			</div>
			<div class="rlm-drawer-footer">
				<span></span>
				<div class="rlm-drawer-footer-actions">
					<button type="button" class="rlm-btn rlm-btn-ghost" data-rlm-drawer-close><?php esc_html_e( 'Close', 'royal-lead-manager' ); ?></button>
					<button type="submit" class="rlm-btn rlm-btn-primary">
						<span class="dashicons dashicons-cloud"></span> <?php esc_html_e( 'Fetch Sheet & Map Columns', 'royal-lead-manager' ); ?>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>

<?php if ( 'map' === $step && is_array( $buffer ) ) : ?>
	<div class="rlm-js-auto-drawer" data-drawer-id="rlm-drawer-import-map" hidden></div>
	<!-- Right Slide-Over Drawer: Step 2 Column Mapping -->
	<div class="rlm-drawer-overlay" id="rlm-drawer-import-map" role="dialog" aria-modal="true" aria-labelledby="rlm-drawer-map-title" aria-hidden="true">
		<div class="rlm-drawer rlm-drawer-lg">
			<div class="rlm-drawer-header">
				<div class="rlm-drawer-header-text">
					<h2 class="rlm-drawer-title" id="rlm-drawer-map-title"><?php esc_html_e( 'Step 2: Map CSV Columns', 'royal-lead-manager' ); ?></h2>
					<p class="rlm-drawer-subtitle"><?php printf( esc_html__( '%d rows detected', 'royal-lead-manager' ), count( $buffer['rows'] ) ); ?></p>
				</div>
				<button type="button" class="rlm-drawer-close" data-rlm-drawer-close aria-label="<?php esc_attr_e( 'Close modal', 'royal-lead-manager' ); ?>" title="<?php esc_attr_e( 'Close', 'royal-lead-manager' ); ?>">
					<span class="dashicons dashicons-no-alt"></span>
				</button>
			</div>

			<form method="post" class="rlm-drawer-form">
				<?php wp_nonce_field( 'rlm_import_execute' ); ?>
				<input type="hidden" name="rlm_action" value="import_execute" />

				<div class="rlm-drawer-body">
					<div class="rlm-form-grid">
						<?php foreach ( $lead_fields as $field_key => $field_label ) : ?>
							<?php
							if ( '' === $field_key ) {
								continue;
							}
							$auto_idx = -1;
							foreach ( $buffer['headers'] as $hi => $hname ) {
								$hn = strtolower( trim( (string) $hname ) );
								if ( $hn === $field_key || ( 'name' === $field_key && in_array( $hn, array( 'institution', 'school', 'title', 'business', 'lead' ), true ) ) || ( 'phone' === $field_key && in_array( $hn, array( 'mobile', 'contact', 'whatsapp', 'cell', 'number' ), true ) ) ) {
									$auto_idx = $hi;
									break;
								}
							}
							?>
							<div class="rlm-field">
								<label><?php echo esc_html( $field_label ); ?></label>
								<select name="map[<?php echo esc_attr( $field_key ); ?>]" class="rlm-select">
									<option value="-1"><?php esc_html_e( '— Not Mapped —', 'royal-lead-manager' ); ?></option>
									<?php foreach ( $buffer['headers'] as $idx => $header ) : ?>
										<?php $sample = isset( $buffer['rows'][0][ $idx ] ) ? mb_substr( (string) $buffer['rows'][0][ $idx ], 0, 28 ) : ''; ?>
										<option value="<?php echo esc_attr( (string) $idx ); ?>" <?php selected( $auto_idx, $idx ); ?>>
											<?php echo esc_html( $header . ( '' !== $sample ? ' (' . $sample . ')' : '' ) ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
						<?php endforeach; ?>
					</div>

					<hr class="rlm-divider" />

					<div class="rlm-form-grid">
						<div class="rlm-field">
							<label><?php esc_html_e( 'Duplicate Phone Handling', 'royal-lead-manager' ); ?></label>
							<select name="duplicate_mode" class="rlm-select">
								<option value="skip"><?php esc_html_e( 'Skip duplicates (keep existing)', 'royal-lead-manager' ); ?></option>
								<option value="update"><?php esc_html_e( 'Update existing leads with mapped non-empty values', 'royal-lead-manager' ); ?></option>
							</select>
						</div>
						<div class="rlm-field">
							<label><?php esc_html_e( 'Default Source (if empty)', 'royal-lead-manager' ); ?></label>
							<input type="text" name="default_source" class="rlm-input" placeholder="CSV Import" />
						</div>
						<div class="rlm-field">
							<label><?php esc_html_e( 'Default Product (if empty)', 'royal-lead-manager' ); ?></label>
							<input type="text" name="default_product" class="rlm-input" />
						</div>
						<div class="rlm-field">
							<label><?php esc_html_e( 'Default Type (if empty)', 'royal-lead-manager' ); ?></label>
							<select name="default_type" class="rlm-select">
								<?php foreach ( $rlm_types as $slug => $label ) : ?>
									<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="rlm-field">
							<label><?php esc_html_e( 'Default Status (if empty)', 'royal-lead-manager' ); ?></label>
							<select name="default_status" class="rlm-select">
								<?php foreach ( $rlm_statuses as $slug => $label ) : ?>
									<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( 'new', $slug ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
				</div>

				<div class="rlm-drawer-footer">
					<span class="rlm-muted"><?php esc_html_e( 'Name and at least one of Phone, Website, or Email are required.', 'royal-lead-manager' ); ?></span>
					<div class="rlm-drawer-footer-actions">
						<button type="button" class="rlm-btn rlm-btn-ghost" data-rlm-drawer-close><?php esc_html_e( 'Close', 'royal-lead-manager' ); ?></button>
						<button type="submit" class="rlm-btn rlm-btn-primary">
							<span class="dashicons dashicons-database-import"></span>
							<?php esc_html_e( 'Run Import', 'royal-lead-manager' ); ?>
						</button>
					</div>
				</div>
			</form>
		</div>
	</div>
<?php endif; ?>
