<?php
/**
 * About & What's New page featuring Royal Technologies (royaltechbd.com) spotlight card
 * and same-day grouped Changelog / What's New timeline.
 *
 * @package Royal_Lead_Manager
 *
 * @var array[] $changelog
 * @var string  $check_url
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<section class="rlm-card rlm-about-hero" data-rlm-tabs="about">
	<div class="rlm-tabs" role="tablist">
		<button type="button" class="rlm-tab is-active" data-tab="about-info">
			<span class="dashicons dashicons-building"></span> <?php esc_html_e( 'About Royal Technologies', 'royal-lead-manager' ); ?>
		</button>
		<button type="button" class="rlm-tab" data-tab="about-changelog">
			<span class="dashicons dashicons-megaphone"></span> <?php esc_html_e( "What's New & Changelog", 'royal-lead-manager' ); ?>
		</button>
	</div>

	<div class="rlm-tab-panel is-active" data-panel="about-info">
		<div class="rlm-banner-preview">
			<img src="<?php echo esc_url( RLM_PLUGIN_URL . 'assets/images/banner-1544x500.png' ); ?>" alt="<?php esc_attr_e( 'Royal Lead Manager Banner', 'royal-lead-manager' ); ?>" />
		</div>

		<div class="rlm-spotlight-grid">
			<div class="rlm-spotlight-card">
				<div class="rlm-spotlight-head">
					<img src="<?php echo esc_url( RLM_PLUGIN_URL . 'assets/images/icon-256x256.png' ); ?>" alt="<?php esc_attr_e( 'Royal Lead Manager', 'royal-lead-manager' ); ?>" class="rlm-spotlight-logo" />
					<div>
						<h2>Royal Technologies</h2>
						<p class="rlm-muted"><?php esc_html_e( 'Professional Web Development, WordPress Plugins & Software Solutions', 'royal-lead-manager' ); ?></p>
						<div class="rlm-chip-row">
							<span class="rlm-badge rlm-badge-success"><?php esc_html_e( '100% Free Plugin', 'royal-lead-manager' ); ?></span>
							<span class="rlm-badge rlm-badge-soft">v<?php echo esc_html( RLM_VERSION ); ?></span>
						</div>
					</div>
				</div>

				<p class="rlm-spotlight-desc">
					<?php esc_html_e( 'Royal Lead Manager is crafted by Royal Technologies for small businesses in Bangladesh. Manage schools, clinics, and shops in one clean WordPress CRM, send safe manual WhatsApp outreach batches with rotating templates, track follow-ups, and run optional compliant Email & SMS campaigns.', 'royal-lead-manager' ); ?>
				</p>

				<div class="rlm-spotlight-actions">
					<a href="https://www.royaltechbd.com/" target="_blank" rel="noopener noreferrer" class="rlm-btn rlm-btn-primary">
						<span class="dashicons dashicons-admin-site-alt3"></span> <?php esc_html_e( 'Visit royaltechbd.com', 'royal-lead-manager' ); ?>
					</a>
					<a href="https://github.com/Royal-Technologies/Royal-Lead-Manager" target="_blank" rel="noopener noreferrer" class="rlm-btn rlm-btn-outline">
						<span class="dashicons dashicons-editor-code"></span> <?php esc_html_e( 'GitHub Repository', 'royal-lead-manager' ); ?>
					</a>
					<a href="<?php echo esc_url( $check_url ); ?>" class="rlm-btn rlm-btn-secondary">
						<span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Check for Updates', 'royal-lead-manager' ); ?>
					</a>
				</div>
			</div>

			<div class="rlm-contact-card">
				<h3><?php esc_html_e( 'Developer & Contact', 'royal-lead-manager' ); ?></h3>
				<ul class="rlm-contact-list">
					<li>
						<span class="dashicons dashicons-location"></span>
						<div>
							<small><?php esc_html_e( 'Address', 'royal-lead-manager' ); ?></small>
							<strong>D - 408, Housing Estate, Kushtia - 7000, Bangladesh</strong>
						</div>
					</li>
					<li>
						<span class="dashicons dashicons-admin-site"></span>
						<div>
							<small><?php esc_html_e( 'Website', 'royal-lead-manager' ); ?></small>
							<strong><a href="https://www.royaltechbd.com/" target="_blank" rel="noopener noreferrer">https://www.royaltechbd.com/</a></strong>
						</div>
					</li>
					<li>
						<span class="dashicons dashicons-email-alt"></span>
						<div>
							<small><?php esc_html_e( 'Email', 'royal-lead-manager' ); ?></small>
							<strong><a href="mailto:info@royaltechbd.com">info@royaltechbd.com</a></strong>
						</div>
					</li>
					<li>
						<span class="dashicons dashicons-phone"></span>
						<div>
							<small><?php esc_html_e( 'Phone', 'royal-lead-manager' ); ?></small>
							<strong><a href="tel:01552333272">01552333272</a></strong>
						</div>
					</li>
				</ul>
			</div>
		</div>
	</div>

	<div class="rlm-tab-panel" data-panel="about-changelog">
		<div class="rlm-card-header">
			<h2><?php esc_html_e( "What's New & Changelog", 'royal-lead-manager' ); ?></h2>
			<span class="rlm-badge rlm-badge-neutral"><?php esc_html_e( 'Multiple same-day releases are grouped as 1 day', 'royal-lead-manager' ); ?></span>
		</div>

		<div class="rlm-changelog-list">
			<?php foreach ( $changelog as $day ) : ?>
				<article class="rlm-changelog-day">
					<div class="rlm-changelog-day-head">
						<h3><?php echo esc_html( $day['display'] ); ?></h3>
						<div class="rlm-chip-row">
							<?php foreach ( $day['versions'] as $ver ) : ?>
								<span class="rlm-badge rlm-badge-soft">v<?php echo esc_html( $ver ); ?></span>
							<?php endforeach; ?>
						</div>
					</div>
					<ul class="rlm-changelog-items">
						<?php foreach ( $day['changes'] as $change ) : ?>
							<li>
								<span class="rlm-badge rlm-cl-<?php echo esc_attr( strtolower( $change['type'] ) ); ?>"><?php echo esc_html( $change['type'] ); ?></span>
								<span><?php echo esc_html( $change['text'] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
