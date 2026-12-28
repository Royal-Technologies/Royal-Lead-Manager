<?php
/**
 * What's New & Changelog page showing same-day grouped release entries.
 *
 * @package Royal_Lead_Manager
 *
 * @var array[] $changelog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<section class="rlm-card">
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
</section>
