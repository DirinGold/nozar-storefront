<?php
/**
 * Nozar Child: WoodMart child theme.
 * Rules: no pricing logic, no changes to Nozar plugins; only styling and asset loading.
 */
defined( 'ABSPATH' ) || exit;

define( 'NOZAR_CHILD_VERSION', '0.1.1' );

/** Brand CSS, loaded after WoodMart's stylesheets. */
add_action( 'wp_enqueue_scripts', function () {
	$dir = get_stylesheet_directory();
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style(
		'nozar-child',
		$uri . '/assets/nozar.css',
		array(),
		filemtime( $dir . '/assets/nozar.css' )
	);
}, 1000 );

/** Preload the (self-hosted) Persian font so text does not flash in a fallback face. */
add_action( 'wp_head', function () {
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( get_stylesheet_directory_uri() . '/fonts/Vazirmatn-Variable.woff2' )
	);
}, 1 );

/**
 * Speed: Slider Revolution and WPBakery assets are not used on product, cart and checkout pages.
 * Set the NOZAR_KEEP_BUILDER_ASSETS constant (wp-config.php) to true to turn this off if something breaks.
 */
$nozar_drop_builder_assets = function () {
	if ( defined( 'NOZAR_KEEP_BUILDER_ASSETS' ) && NOZAR_KEEP_BUILDER_ASSETS ) {
		return;
	}
	if ( ! function_exists( 'is_product' ) || ! ( is_product() || is_cart() || is_checkout() ) ) {
		return;
	}
	foreach ( array( 'sr7css', 'tp-tools', 'sr7', 'js_composer_front', 'vc_woocommerce-add-to-cart-js', 'wpb_composer_front_js' ) as $handle ) {
		wp_dequeue_style( $handle );
		wp_dequeue_script( $handle );
	}
};
// WoodMart re-enqueues js_composer_front late, so run again right before printing.
add_action( 'wp_enqueue_scripts', $nozar_drop_builder_assets, 100 );
add_action( 'wp_print_styles', $nozar_drop_builder_assets, 100 );
add_action( 'wp_print_scripts', $nozar_drop_builder_assets, 100 );
