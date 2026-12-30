<?php
/**
 * Today's WhatsApp batch view — cards with rotating templates and quick buttons.
 * Strictly manual click-to-chat (wa.me), zero automation or bulk sending.
 *
 * @package Royal_Lead_Manager
 *
 * @var array    $batch
 * @var int      $new_count
 * @var string[] $products
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$items          = isset( $batch['items'] ) ? $batch['items'] : array();
$excluded_count = isset( $excluded_count ) ? (int) $excluded_count : 0;
$batch_size     = (int) RLM_Settings::get( 'default_batch_size', 20 );
$done_count = 0;
foreach ( $items as $it ) {
	if ( isset( $it['batch_action'] ) && 'pending' !== $it['batch_action'] ) {
		$done_count++;
	}
}
?>

<div class="rlm-notice rlm-notice-warning">
	<span class="dashicons dashicons-shield-alt"></span>
	<div>
		<strong><?php esc_html_e( 'Manual WhatsApp Outreach Only:', 'royal-lead-manager' ); ?></strong>
		<?php esc_html_e( 'Click each card button to open WhatsApp Web/App and press Send yourself. Automated bulk WhatsApp sending can get your phone number permanently suspended.', 'royal-lead-manager' ); ?>
	</div>
</div>

<section class="rlm-card">
	<div class="rlm-batch-toolbar">
		<div class="rlm-batch-summary">
			<h2><?php esc_html_e( "Today's Batch", 'royal-lead-manager' ); ?></h2>
			<span class="rlm-badge rlm-badge-soft">
				<?php
				printf(
					/* translators: 1: completed count, 2: total in batch */
					esc_html__( '%1$d / %2$d completed', 'royal-lead-manager' ),
					(int) $done_count,
					count( $items )
				);
				?>
			</span>
			<span class="rlm-badge rlm-badge-neutral">
				<?php
				printf(
					/* translators: %d: available new BD leads */
					esc_html__( '%d BD "New" leads remaining', 'royal-lead-manager' ),
					(int) $new_count
				);
				?>
			</span>
			<?php if ( $excluded_count > 0 ) : ?>
				<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'followups', array( 'filter' => 'intl_webform' ) ) ); ?>" class="rlm-badge rlm-badge-soft">
					<?php
					printf(
						/* translators: %d: excluded international/web-form leads */
						esc_html__( '%d intl / web-form excluded &rarr;', 'royal-lead-manager' ),
						(int) $excluded_count
					);
					?>
				</a>
			<?php endif; ?>
		</div>

		<div class="rlm-batch-controls">
			<input type="number" id="rlm-batch-count" min="1" max="200" value="<?php echo esc_attr( (string) $batch_size ); ?>" class="rlm-input rlm-input-sm" title="<?php esc_attr_e( 'Batch size', 'royal-lead-manager' ); ?>" />
			<select id="rlm-batch-product" class="rlm-select">
				<option value=""><?php esc_html_e( 'All Products (Priority Order)', 'royal-lead-manager' ); ?></option>
				<?php foreach ( $products as $prod ) : ?>
					<option value="<?php echo esc_attr( $prod ); ?>"><?php echo esc_html( $prod ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="button" id="rlm-generate-batch-btn" class="rlm-btn rlm-btn-primary">
				<span class="dashicons dashicons-randomize"></span>
				<?php esc_html_e( 'Generate New Batch', 'royal-lead-manager' ); ?>
			</button>
		</div>
	</div>
</section>

<?php if ( empty( $items ) ) : ?>
	<section class="rlm-card">
		<div class="rlm-empty-state">
			<span class="dashicons dashicons-format-chat"></span>
			<h3><?php esc_html_e( 'No active batch yet', 'royal-lead-manager' ); ?></h3>
			<p><?php esc_html_e( 'Click "Generate New Batch" to pick the next batch of leads with status New. Once picked, they are marked "Batch Given" so they never repeat in a future batch.', 'royal-lead-manager' ); ?></p>
		</div>
	</section>
<?php else : ?>
	<div class="rlm-batch-grid" id="rlm-batch-grid">
		<?php foreach ( $items as $entry ) : ?>
			<?php
			$lead      = $entry['lead'];
			$act_state = isset( $entry['batch_action'] ) ? $entry['batch_action'] : 'pending';
			$is_done   = ( 'pending' !== $act_state );
			?>
			<article class="rlm-batch-card <?php echo $is_done ? 'is-done is-state-' . esc_attr( $act_state ) : ''; ?>" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>">
				<div class="rlm-batch-card-head">
					<div>
						<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'leads', array( 'action' => 'view', 'id' => $lead['id'] ) ) ); ?>" class="rlm-batch-title">
							<?php echo esc_html( $lead['name'] ); ?> &mdash; <span class="rlm-mono"><?php echo esc_html( $lead['phone'] ); ?></span>
						</a>
						<div class="rlm-batch-meta">
							<?php if ( ! empty( $lead['area'] ) ) : ?>
								<span><?php echo esc_html( $lead['area'] ); ?></span> &middot;
							<?php endif; ?>
							<span><?php echo esc_html( $lead['product'] ? $lead['product'] : __( 'General', 'royal-lead-manager' ) ); ?></span>
							<?php if ( ! empty( $entry['template_name'] ) ) : ?>
								&middot; <span class="rlm-tpl-tag"><?php echo esc_html( $entry['template_name'] ); ?></span>
							<?php endif; ?>
						</div>
					</div>
					<span class="rlm-badge rlm-batch-state-badge <?php echo $is_done ? 'rlm-badge-success' : 'rlm-badge-neutral'; ?>">
						<?php echo esc_html( 'pending' === $act_state ? __( 'Pending', 'royal-lead-manager' ) : RLM_Helpers::humanize_slug( $act_state ) ); ?>
					</span>
				</div>

				<textarea class="rlm-textarea rlm-batch-msg" rows="4"><?php echo esc_textarea( $entry['message'] ); ?></textarea>

				<div class="rlm-batch-card-actions">
					<?php if ( ! empty( $entry['whatsapp_url'] ) ) : ?>
						<a
							href="<?php echo esc_url( $entry['whatsapp_url'] ); ?>"
							target="_blank"
							rel="noopener noreferrer"
							class="rlm-btn rlm-btn-whatsapp rlm-batch-wa-link"
							data-phone="<?php echo esc_attr( RLM_Helpers::phone_to_international( $lead['phone'] ) ); ?>"
						>
							<span class="dashicons dashicons-format-chat"></span>
							<?php esc_html_e( 'Open WhatsApp', 'royal-lead-manager' ); ?>
						</a>
					<?php endif; ?>
					<div class="rlm-batch-quick">
						<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-success rlm-js-batch-act" data-action="sent" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>"><?php esc_html_e( 'Sent', 'royal-lead-manager' ); ?></button>
						<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-danger-outline rlm-js-batch-act" data-action="no_whatsapp" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>"><?php esc_html_e( 'No WhatsApp', 'royal-lead-manager' ); ?></button>
						<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-primary-outline rlm-js-batch-act" data-action="replied" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>"><?php esc_html_e( 'Replied', 'royal-lead-manager' ); ?></button>
						<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-ghost rlm-js-batch-act" data-action="skip" data-lead-id="<?php echo esc_attr( (string) $lead['id'] ); ?>"><?php esc_html_e( 'Skip', 'royal-lead-manager' ); ?></button>
					</div>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
