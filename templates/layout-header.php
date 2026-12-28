<?php
/**
 * Shared modern admin layout header & navigation tabs.
 *
 * @package Royal_Lead_Manager
 *
 * @var string $current_page
 * @var string $page_title
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rlm_nav_items = array(
	'dashboard' => array(
		'label' => __( 'Dashboard', 'royal-lead-manager' ),
		'icon'  => 'dashicons-chart-pie',
	),
	'leads'     => array(
		'label' => __( 'Leads', 'royal-lead-manager' ),
		'icon'  => 'dashicons-groups',
	),
	'batch'     => array(
		'label' => __( "Today's Batch", 'royal-lead-manager' ),
		'icon'  => 'dashicons-format-chat',
	),
	'followups' => array(
		'label' => __( 'Follow-ups', 'royal-lead-manager' ),
		'icon'  => 'dashicons-calendar-alt',
	),
	'templates' => array(
		'label' => __( 'Templates', 'royal-lead-manager' ),
		'icon'  => 'dashicons-media-text',
	),
	'import'    => array(
		'label' => __( 'Import / Export', 'royal-lead-manager' ),
		'icon'  => 'dashicons-upload',
	),
	'campaigns' => array(
		'label' => __( 'Campaigns', 'royal-lead-manager' ),
		'icon'  => 'dashicons-megaphone',
	),
	'settings'  => array(
		'label' => __( 'Settings', 'royal-lead-manager' ),
		'icon'  => 'dashicons-admin-generic',
	),
	'about'     => array(
		'label' => __( 'About', 'royal-lead-manager' ),
		'icon'  => 'dashicons-info',
	),
	'whats-new' => array(
		'label' => __( "What's New", 'royal-lead-manager' ),
		'icon'  => 'dashicons-bell',
	),
);
if ( ! current_user_can( 'manage_options' ) ) {
	unset( $rlm_nav_items['settings'] );
}
?>
<div class="wrap rlm-wrap">
	<div class="rlm-app">
		<header class="rlm-topbar">
			<div class="rlm-brand">
				<img
					src="<?php echo esc_url( RLM_PLUGIN_URL . 'assets/images/icon-128x128.png' ); ?>"
					alt="<?php esc_attr_e( 'Royal Lead Manager', 'royal-lead-manager' ); ?>"
					class="rlm-brand-logo"
				/>
				<div>
					<h1 class="rlm-brand-title">
						<?php echo esc_html__( 'Royal Lead Manager', 'royal-lead-manager' ); ?>
						<span class="rlm-version-pill">v<?php echo esc_html( RLM_VERSION ); ?></span>
						<span class="rlm-free-pill"><?php esc_html_e( 'FREE', 'royal-lead-manager' ); ?></span>
					</h1>
					<p class="rlm-brand-subtitle" id="rlm-page-subtitle"><?php echo esc_html( $page_title ); ?></p>
				</div>
			</div>
			<div class="rlm-topbar-actions">
				<a href="<?php echo esc_url( RLM_Helpers::admin_url( 'batch' ) ); ?>" class="rlm-btn rlm-btn-whatsapp">
					<span class="dashicons dashicons-format-chat"></span>
					<span><?php esc_html_e( "Today's Batch", 'royal-lead-manager' ); ?></span>
				</a>
				<button type="button" class="rlm-btn rlm-btn-primary rlm-js-open-lead-add">
					<span class="dashicons dashicons-plus-alt2"></span>
					<span><?php esc_html_e( 'Add Lead', 'royal-lead-manager' ); ?></span>
				</button>
			</div>
		</header>

		<nav class="rlm-nav" aria-label="<?php esc_attr_e( 'Lead Manager Navigation', 'royal-lead-manager' ); ?>">
			<?php foreach ( $rlm_nav_items as $slug => $item ) : ?>
				<?php $is_active = ( $current_page === $slug ); ?>
				<a
					href="<?php echo esc_url( RLM_Helpers::admin_url( $slug ) ); ?>"
					class="rlm-nav-link <?php echo $is_active ? 'is-active' : ''; ?>"
					data-rlm-nav-slug="<?php echo esc_attr( $slug ); ?>"
					<?php echo $is_active ? 'aria-current="page"' : ''; ?>
				>
					<span class="dashicons <?php echo esc_attr( $item['icon'] ); ?>"></span>
					<span><?php echo esc_html( $item['label'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>
		<div class="rlm-nav-progress" id="rlm-nav-progress" aria-hidden="true"></div>
		<div class="rlm-page-content" id="rlm-page-content" data-page="<?php echo esc_attr( $current_page ); ?>">
