<?php
defined( 'ABSPATH' ) || exit;
define( 'DMC_V', '1.1.2' );
define( 'DMC_DIR', __DIR__ );

/* Launch switch. Until "Go live" is pressed (Appearance > DMC setup) only signed-in administrators see this theme;
   every other visitor still gets the theme that was active before it. */
function dmc_live() { return (bool) get_option( 'dmc_launched' ); }
if ( ! dmc_live() ) {
	$dmc_prev = get_option( 'dmc_prev_theme' );
	if ( ! $dmc_prev && ( $dmc_was = get_option( 'theme_switched' ) ) ) {
		$dmc_prev = $dmc_was;
		update_option( 'dmc_prev_theme', $dmc_prev );
	}
	$dmc_old = $dmc_prev && 'dmc' !== $dmc_prev ? wp_get_theme( $dmc_prev ) : null;
	if ( $dmc_old && $dmc_old->exists() && ! wp_installing() && ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! current_user_can( 'manage_options' ) ) {
		$dmc_ss = $dmc_old->get_stylesheet();
		$dmc_tt = $dmc_old->get_template();
		foreach ( [ 'pre_option_stylesheet' => $dmc_ss, 'pre_option_template' => $dmc_tt, 'stylesheet' => $dmc_ss, 'template' => $dmc_tt ] as $dmc_f => $dmc_x ) {
			add_filter( $dmc_f, fn() => $dmc_x, 99 );
		}
		if ( function_exists( 'wp_set_template_globals' ) ) wp_set_template_globals();
		foreach ( array_unique( [ $dmc_old->get_stylesheet_directory(), $dmc_old->get_template_directory() ] ) as $dmc_d ) {
			if ( is_file( "$dmc_d/functions.php" ) ) include $dmc_d . '/functions.php';
		}
		return;
	}
}

require DMC_DIR . '/inc/engine.php';
require DMC_DIR . '/inc/blocks.php';
require DMC_DIR . '/inc/content.php';
require DMC_DIR . '/inc/chrome.php';
require DMC_DIR . '/inc/perf.php';
require DMC_DIR . '/inc/forms.php';
if ( is_admin() ) require DMC_DIR . '/inc/setup.php';
add_action( 'elementor/widgets/register', function ( $m ) {
	require_once DMC_DIR . '/inc/widgets.php';
	dmc_register_widgets( $m );
} );
