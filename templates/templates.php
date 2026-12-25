<?php
/**
 * Templates CRUD view with instant client-side channel tabs and right-slide-over drawer modal.
 *
 * @package Royal_Lead_Manager
 *
 * @var array[]    $templates
 * @var array|null $editing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$channels     = RLM_Templates::channels();
$placeholders = RLM_Templates::placeholders();
$grouped      = array(
	'all'      => $templates,
	'whatsapp' => array(),
	'email'    => array(),
	'sms'      => array(),
);
foreach ( $templates as $tpl ) {
	if ( isset( $grouped[ $tpl['channel'] ] ) ) {
		$grouped[ $tpl['channel'] ][] = $tpl;
	}
}
?>

<?php if ( is_array( $editing ) && ! empty( $editing['id'] ) ) : ?>
	<div
		class="rlm-js-auto-template-drawer"
		data-template="<?php echo esc_attr( wp_json_encode( array( 'id' => (int) $editing['id'], 'name' => $editing['name'], 'channel' => $editing['channel'], 'subject' => (string) $editing['subject'], 'body' => (string) $editing['body'] ) ) ); ?>"
		hidden
	></div>
<?php endif; ?>

<section class="rlm-card" data-rlm-tabs="templates">
	<div class="rlm-card-header">
		<h2><?php esc_html_e( 'Message Templates', 'royal-lead-manager' ); ?></h2>
		<button type="button" class="rlm-btn rlm-btn-primary rlm-js-open-template-add">
			<span class="dashicons dashicons-plus-alt2"></span>
			<span><?php esc_html_e( 'Add Template', 'royal-lead-manager' ); ?></span>
		</button>
	</div>

	<div class="rlm-tabs" role="tablist">
		<button type="button" class="rlm-tab is-active" data-tab="tpl-all"><?php esc_html_e( 'All', 'royal-lead-manager' ); ?> (<?php echo count( $grouped['all'] ); ?>)</button>
		<button type="button" class="rlm-tab" data-tab="tpl-whatsapp"><?php esc_html_e( 'WhatsApp', 'royal-lead-manager' ); ?> (<?php echo count( $grouped['whatsapp'] ); ?>)</button>
		<button type="button" class="rlm-tab" data-tab="tpl-email"><?php esc_html_e( 'Email', 'royal-lead-manager' ); ?> (<?php echo count( $grouped['email'] ); ?>)</button>
		<button type="button" class="rlm-tab" data-tab="tpl-sms"><?php esc_html_e( 'SMS', 'royal-lead-manager' ); ?> (<?php echo count( $grouped['sms'] ); ?>)</button>
	</div>

	<?php foreach ( $grouped as $ch_key => $list ) : ?>
		<div class="rlm-tab-panel <?php echo 'all' === $ch_key ? 'is-active' : ''; ?>" data-panel="tpl-<?php echo esc_attr( $ch_key ); ?>">
			<?php if ( empty( $list ) ) : ?>
				<div class="rlm-empty-state rlm-empty-compact">
					<span class="dashicons dashicons-media-text"></span>
					<p><?php esc_html_e( 'No templates in this channel yet.', 'royal-lead-manager' ); ?></p>
				</div>
			<?php else : ?>
				<div class="rlm-tpl-grid">
					<?php foreach ( $list as $tpl ) : ?>
						<?php
						$tpl_payload = wp_json_encode(
							array(
								'id'      => (int) $tpl['id'],
								'name'    => (string) $tpl['name'],
								'channel' => (string) $tpl['channel'],
								'subject' => (string) $tpl['subject'],
								'body'    => (string) $tpl['body'],
							)
						);
						?>
						<article class="rlm-tpl-card">
							<div class="rlm-tpl-card-head">
								<div>
									<span class="rlm-badge rlm-ch-<?php echo esc_attr( $tpl['channel'] ); ?>"><?php echo esc_html( strtoupper( $tpl['channel'] ) ); ?></span>
									<strong><?php echo esc_html( $tpl['name'] ); ?></strong>
								</div>
								<div class="rlm-btn-group">
									<button type="button" class="rlm-btn rlm-btn-sm rlm-btn-outline rlm-js-open-template-edit" data-template="<?php echo esc_attr( $tpl_payload ); ?>">
										<?php esc_html_e( 'Edit', 'royal-lead-manager' ); ?>
									</button>
									<form method="post" class="rlm-inline-form rlm-js-confirm-form" data-confirm-title="<?php esc_attr_e( 'Delete Template?', 'royal-lead-manager' ); ?>">
										<?php wp_nonce_field( 'rlm_delete_template' ); ?>
										<input type="hidden" name="rlm_action" value="delete_template" />
										<input type="hidden" name="template_id" value="<?php echo esc_attr( (string) $tpl['id'] ); ?>" />
										<button type="submit" class="rlm-btn rlm-btn-sm rlm-btn-danger-outline"><?php esc_html_e( 'Delete', 'royal-lead-manager' ); ?></button>
									</form>
								</div>
							</div>
							<?php if ( 'email' === $tpl['channel'] && ! empty( $tpl['subject'] ) ) : ?>
								<div class="rlm-tpl-subject"><strong><?php esc_html_e( 'Subject:', 'royal-lead-manager' ); ?></strong> <?php echo esc_html( $tpl['subject'] ); ?></div>
							<?php endif; ?>
							<pre class="rlm-tpl-body"><?php echo esc_html( $tpl['body'] ); ?></pre>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</section>

<!-- Right Slide-Over Drawer: Add / Edit Template -->
<div class="rlm-drawer-overlay" id="rlm-drawer-template" role="dialog" aria-modal="true" aria-labelledby="rlm-drawer-template-title" aria-hidden="true">
	<div class="rlm-drawer">
		<div class="rlm-drawer-header">
			<div class="rlm-drawer-header-text">
				<h2 class="rlm-drawer-title" id="rlm-drawer-template-title"><?php esc_html_e( 'Create Template', 'royal-lead-manager' ); ?></h2>
				<p class="rlm-drawer-subtitle"><?php esc_html_e( 'Supports dynamic placeholders and live Bangla SMS part calculation.', 'royal-lead-manager' ); ?></p>
			</div>
			<button type="button" class="rlm-drawer-close" data-rlm-drawer-close aria-label="<?php esc_attr_e( 'Close modal', 'royal-lead-manager' ); ?>" title="<?php esc_attr_e( 'Close', 'royal-lead-manager' ); ?>">
				<span class="dashicons dashicons-no-alt"></span>
			</button>
		</div>

		<form method="post" id="rlm-template-drawer-form" class="rlm-drawer-form">
			<?php wp_nonce_field( 'rlm_save_template' ); ?>
			<input type="hidden" name="rlm_action" value="save_template" />
			<input type="hidden" name="template_id" id="rlm-tpl-id" value="0" />

			<div class="rlm-drawer-body">
				<div class="rlm-stack-form">
					<div class="rlm-field">
						<label for="rlm-tpl-name"><?php esc_html_e( 'Template Name *', 'royal-lead-manager' ); ?></label>
						<input type="text" id="rlm-tpl-name" name="name" required class="rlm-input" value="" />
					</div>

					<div class="rlm-field">
						<label for="rlm-tpl-channel"><?php esc_html_e( 'Channel', 'royal-lead-manager' ); ?></label>
						<select id="rlm-tpl-channel" name="channel" class="rlm-select">
							<?php foreach ( $channels as $slug => $label ) : ?>
								<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="rlm-field" id="rlm-tpl-subject-wrap" style="display:none;">
						<label for="rlm-tpl-subject"><?php esc_html_e( 'Email Subject', 'royal-lead-manager' ); ?></label>
						<input type="text" id="rlm-tpl-subject" name="subject" class="rlm-input" value="" />
					</div>

					<div class="rlm-field">
						<label for="rlm-tpl-body"><?php esc_html_e( 'Message Body *', 'royal-lead-manager' ); ?></label>
						<textarea id="rlm-tpl-body" name="body" rows="6" required class="rlm-textarea"></textarea>
						<div id="rlm-sms-counter" class="rlm-sms-counter" style="display:none;"></div>
					</div>

					<div class="rlm-placeholders">
						<span class="rlm-help"><?php esc_html_e( 'Click placeholder to insert:', 'royal-lead-manager' ); ?></span>
						<div class="rlm-chip-row">
							<?php foreach ( $placeholders as $tag => $desc ) : ?>
								<button type="button" class="rlm-chip rlm-js-insert-tag" data-tag="<?php echo esc_attr( $tag ); ?>" title="<?php echo esc_attr( $desc ); ?>">
									<?php echo esc_html( $tag ); ?>
								</button>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="rlm-detail-block">
						<span class="rlm-detail-label"><?php esc_html_e( 'Live Sample Preview', 'royal-lead-manager' ); ?></span>
						<div id="rlm-tpl-preview-subject" class="rlm-tpl-subject" style="display:none;"></div>
						<div id="rlm-tpl-preview-body" class="rlm-preview-box"></div>
					</div>
				</div>
			</div>

			<div class="rlm-drawer-footer">
				<span class="rlm-muted"><?php esc_html_e( 'Fields marked * are required.', 'royal-lead-manager' ); ?></span>
				<div class="rlm-drawer-footer-actions">
					<button type="button" class="rlm-btn rlm-btn-ghost" data-rlm-drawer-close><?php esc_html_e( 'Close', 'royal-lead-manager' ); ?></button>
					<button type="submit" class="rlm-btn rlm-btn-primary">
						<span class="dashicons dashicons-saved"></span>
						<span id="rlm-tpl-submit-label"><?php esc_html_e( 'Save Template', 'royal-lead-manager' ); ?></span>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>
