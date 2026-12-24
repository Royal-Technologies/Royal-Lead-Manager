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
		<?php
		require_once dirname( __DIR__ ) . '/includes/royal-hub/class-royal-hub-client.php';
		require_once dirname( __DIR__ ) . '/includes/royal-hub/class-royal-hub-about.php';
		Royal_Hub_About::render( array(
			'slug'       => 'royal-lead-manager',
			'name'       => 'Royal Lead Manager',
			'version'    => defined( 'RLM_VERSION' ) ? RLM_VERSION : '1.0',
			'logo_url'   => ( defined( 'RLM_PLUGIN_URL' ) ? RLM_PLUGIN_URL : '' ) . 'includes/royal-hub/royal-logo.png',
			'plugin_url' => 'https://www.royaltechbd.com/plugins/',
			'license'    => 'free',
		) );
		?>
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
