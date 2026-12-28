<?php
/**
 * About page featuring Royal Technologies (royaltechbd.com) spotlight card.
 *
 * @package Royal_Lead_Manager
 *
 * @var string $check_url
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<section class="rlm-card rlm-about-hero">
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
</section>
