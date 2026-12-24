<?php
/**
 * Import / Export screen with instant tabs (CSV Upload & Google Sheets CSV URL),
 * column mapping step, duplicate strategy, and detailed report.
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
	''                => __( '— Skip Column —', 'royal-lead-manager' ),
	'name'            => __( 'Name (Required)', 'royal-lead-manager' ),
	'phone'           => __( 'Phone (Required, BD)', 'royal-lead-manager' ),
	'type'            => __( 'Type', 'royal-lead-manager' ),
	'area'            => __( 'Area', 'royal-lead-manager' ),
	'address'         => __( 'Address', 'royal-lead-manager' ),
	'email'           => __( 'Email', 'royal-lead-manager' ),
	'website'         => __( 'Website', 'royal-lead-manager' ),
	'facebook'        => __( 'Facebook', 'royal-lead-manager' ),
	'product'         => __( 'Product', 'royal-lead-manager' ),
	'source'          => __( 'Source', 'royal-lead-manager' ),
	'status'          => __( 'Status', 'royal-lead-manager' ),
	'whatsapp_status' => __( 'WhatsApp Status', 'royal-lead-manager' ),
	'notes'           => __( 'Notes', 'royal-lead-manager' ),
);

$rlm_statuses = RLM_Settings::get_statuses();
$rlm_types    = RLM_Settings::get_lead_types();
$export_url   = wp_nonce_url( add_query_arg( 'rlm_export', 'csv', admin_url( 'admin.php?page=rlm-leads' ) ), 'rlm_export_csv' );
?>

<?php if ( 'map' === $step && is_array( $buffer ) ) : ?>
	<section class="rlm-card">
		<div class="rlm-card-header">
			<h2><?php esc_html_e( 'Step 2: Map CSV Columns', 'royal-lead-manager' ); ?></h2>
			<span class="rlm-badge rlm-badge-soft">
				<?php printf( esc_html__( '%d rows detected', 'royal-lead-manager' ), count( $buffer['rows'] ) ); ?>
			</span>
		</div>

		<form method="post" class="rlm-stack-form">
			<?php wp_nonce_field( 'rlm_import_execute' ); ?>
			<input type="hidden" name="rlm_action" value="import_execute" />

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

			<div class="rlm-form-footer">
				<button type="submit" class="rlm-btn rlm-btn-primary">
					<span class="dashicons dashicons-database-import"></span>
					<?php esc_html_e( 'Run Import', 'royal-lead-manager' ); ?>
				</button>
				<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'import' ) ); ?>" class="rlm-btn rlm-btn-ghost"><?php esc_html_e( 'Cancel', 'royal-lead-manager' ); ?></a>
			</div>
		</form>
	</section>

<?php elseif ( 'report' === $step && is_array( $report ) ) : ?>
	<section class="rlm-card">
		<div class="rlm-card-header">
			<h2><?php esc_html_e( 'Import Report', 'royal-lead-manager' ); ?></h2>
			<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'import' ) ); ?>" class="rlm-btn rlm-btn-outline"><?php esc_html_e( 'Import More', 'royal-lead-manager' ); ?></a>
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

		<div class="rlm-form-footer">
			<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads' ) ); ?>" class="rlm-btn rlm-btn-primary"><?php esc_html_e( 'View All Leads', 'royal-lead-manager' ); ?></a>
		</div>
	</section>

<?php else : ?>
	<section class="rlm-card" data-rlm-tabs="import">
		<div class="rlm-tabs" role="tablist">
			<button type="button" class="rlm-tab is-active" data-tab="tab-csv">
				<span class="dashicons dashicons-media-spreadsheet"></span> <?php esc_html_e( 'CSV File Upload', 'royal-lead-manager' ); ?>
			</button>
			<button type="button" class="rlm-tab" data-tab="tab-gsheet">
				<span class="dashicons dashicons-admin-links"></span> <?php esc_html_e( 'Google Sheets CSV URL', 'royal-lead-manager' ); ?>
			</button>
			<button type="button" class="rlm-tab" data-tab="tab-export">
				<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export CSV', 'royal-lead-manager' ); ?>
			</button>
		</div>

		<div class="rlm-tab-panel is-active" data-panel="tab-csv">
			<form method="post" enctype="multipart/form-data" class="rlm-stack-form">
				<?php wp_nonce_field( 'rlm_import_upload' ); ?>
				<input type="hidden" name="rlm_action" value="import_upload" />
				<input type="hidden" name="import_source" value="csv" />
				<div class="rlm-field">
					<label for="rlm-csv-file"><?php esc_html_e( 'Select UTF-8 CSV File', 'royal-lead-manager' ); ?></label>
					<input type="file" id="rlm-csv-file" name="csv_file" accept=".csv" required class="rlm-input" />
					<small class="rlm-help"><?php esc_html_e( 'Next step lets you map every column and choose skip or update for duplicate BD phone numbers.', 'royal-lead-manager' ); ?></small>
				</div>
				<button type="submit" class="rlm-btn rlm-btn-primary">
					<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Upload & Map Columns', 'royal-lead-manager' ); ?>
				</button>
			</form>
		</div>

		<div class="rlm-tab-panel" data-panel="tab-gsheet">
			<form method="post" class="rlm-stack-form">
				<?php wp_nonce_field( 'rlm_import_upload' ); ?>
				<input type="hidden" name="rlm_action" value="import_upload" />
				<input type="hidden" name="import_source" value="gsheet" />
				<div class="rlm-field">
					<label for="rlm-gsheet-url"><?php esc_html_e( 'Published Google Sheets CSV URL', 'royal-lead-manager' ); ?></label>
					<input type="url" id="rlm-gsheet-url" name="gsheet_url" required class="rlm-input" placeholder="https://docs.google.com/spreadsheets/d/.../pub?output=csv" />
					<small class="rlm-help"><?php esc_html_e( 'In Google Sheets: File -> Share -> Publish to web -> Choose CSV format, then paste the HTTPS URL here.', 'royal-lead-manager' ); ?></small>
				</div>
				<button type="submit" class="rlm-btn rlm-btn-primary">
					<span class="dashicons dashicons-cloud"></span> <?php esc_html_e( 'Fetch Sheet & Map Columns', 'royal-lead-manager' ); ?>
				</button>
			</form>
		</div>

		<div class="rlm-tab-panel" data-panel="tab-export">
			<div class="rlm-stack-form rlm-export-panel">
				<p class="rlm-muted"><?php esc_html_e( 'Download all leads (including Bangla text formatted with UTF-8 BOM for Microsoft Excel). To export only a filtered subset, filter on the Leads screen and click Export CSV.', 'royal-lead-manager' ); ?></p>
				<a href="<?php echo esc_url( $export_url ); ?>" class="rlm-btn rlm-btn-primary">
					<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Download All Leads CSV', 'royal-lead-manager' ); ?>
				</a>
			</div>
		</div>
	</section>
<?php endif; ?>
