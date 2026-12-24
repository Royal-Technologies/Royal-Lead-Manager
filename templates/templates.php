<?php
/**
 * Templates CRUD view with instant client-side channel tabs, live preview, and Bangla SMS part counter.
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

<div class="rlm-grid-detail">
	<section class="rlm-card" data-rlm-tabs="templates">
		<div class="rlm-tabs" role="tablist">
			<button type="button" class="rlm-tab is-active" data-tab="tpl-all"><?php esc_html_e( 'All', 'royal-lead-manager' ); ?> (<?php echo count( $grouped['all'] ); ?>)</button>
			<button type="button" class="rlm-tab" data-tab="tpl-whatsapp"><?php esc_html_e( 'WhatsApp', 'royal-lead-manager' ); ?> (<?php echo count( $grouped['whatsapp'] ); ?>)</button>
			<button type="button" class="rlm-tab" data-tab="tpl-email"><?php esc_html_e( 'Email', 'royal-lead-manager' ); ?> (<?php echo count( $grouped['email'] ); ?>)</button>
			<button type="button" class="rlm-tab" data-tab="tpl-sms"><?php esc_html_e( 'SMS', 'royal-lead-manager' ); ?> (<?php echo count( $grouped['sms'] ); ?>)</button>
		</div>

		<?php foreach ( $grouped as $ch_key => $list ) : ?>
			<div class="rlm-tab-panel <?php echo 'all' === $ch_key ? 'is-active' : ''; ?>" data-panel="tpl-<?php echo esc_attr( $ch_key ); ?>">
				<?php if ( empty( $list ) ) : ?>
					<p class="rlm-muted"><?php esc_html_e( 'No templates in this channel yet.', 'royal-lead-manager' ); ?></p>
				<?php else : ?>
					<div class="rlm-tpl-list">
						<?php foreach ( $list as $tpl ) : ?>
							<article class="rlm-tpl-card">
								<div class="rlm-tpl-card-head">
									<div>
										<span class="rlm-badge rlm-ch-<?php echo esc_attr( $tpl['channel'] ); ?>"><?php echo esc_html( strtoupper( $tpl['channel'] ) ); ?></span>
										<strong><?php echo esc_html( $tpl['name'] ); ?></strong>
									</div>
									<div class="rlm-btn-group">
										<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'templates', array( 'edit' => $tpl['id'] ) ) ); ?>" class="rlm-btn rlm-btn-sm rlm-btn-outline"><?php esc_html_e( 'Edit', 'royal-lead-manager' ); ?></a>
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

	<aside>
		<section class="rlm-card">
			<div class="rlm-card-header">
				<h2><?php echo $editing ? esc_html__( 'Edit Template', 'royal-lead-manager' ) : esc_html__( 'Create Template', 'royal-lead-manager' ); ?></h2>
				<?php if ( $editing ) : ?>
					<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'templates' ) ); ?>" class="rlm-link-btn"><?php esc_html_e( '+ New', 'royal-lead-manager' ); ?></a>
				<?php endif; ?>
			</div>

			<form method="post" class="rlm-stack-form">
				<?php wp_nonce_field( 'rlm_save_template' ); ?>
				<input type="hidden" name="rlm_action" value="save_template" />
				<input type="hidden" name="template_id" value="<?php echo esc_attr( (string) ( $editing ? $editing['id'] : 0 ) ); ?>" />

				<div class="rlm-field">
					<label for="rlm-tpl-name"><?php esc_html_e( 'Template Name *', 'royal-lead-manager' ); ?></label>
					<input type="text" id="rlm-tpl-name" name="name" required class="rlm-input" value="<?php echo esc_attr( $editing ? $editing['name'] : '' ); ?>" />
				</div>

				<div class="rlm-field">
					<label for="rlm-tpl-channel"><?php esc_html_e( 'Channel', 'royal-lead-manager' ); ?></label>
					<select id="rlm-tpl-channel" name="channel" class="rlm-select">
						<?php foreach ( $channels as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $editing ? $editing['channel'] : 'whatsapp', $slug ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="rlm-field" id="rlm-tpl-subject-wrap" style="<?php echo ( $editing && 'email' === $editing['channel'] ) ? '' : 'display:none;'; ?>">
					<label for="rlm-tpl-subject"><?php esc_html_e( 'Email Subject', 'royal-lead-manager' ); ?></label>
					<input type="text" id="rlm-tpl-subject" name="subject" class="rlm-input" value="<?php echo esc_attr( $editing ? $editing['subject'] : '' ); ?>" />
				</div>

				<div class="rlm-field">
					<label for="rlm-tpl-body"><?php esc_html_e( 'Message Body *', 'royal-lead-manager' ); ?></label>
					<textarea id="rlm-tpl-body" name="body" rows="6" required class="rlm-textarea"><?php echo esc_textarea( $editing ? $editing['body'] : '' ); ?></textarea>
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

				<button type="submit" class="rlm-btn rlm-btn-primary rlm-btn-block">
					<span class="dashicons dashicons-saved"></span>
					<?php echo $editing ? esc_html__( 'Update Template', 'royal-lead-manager' ) : esc_html__( 'Save Template', 'royal-lead-manager' ); ?>
				</button>
			</form>
		</section>

		<section class="rlm-card">
			<div class="rlm-card-header">
				<h2><?php esc_html_e( 'Live Sample Preview', 'royal-lead-manager' ); ?></h2>
			</div>
			<div id="rlm-tpl-preview-subject" class="rlm-tpl-subject" style="display:none;"></div>
			<div id="rlm-tpl-preview-body" class="rlm-preview-box"></div>
		</section>
	</aside>
</div>
