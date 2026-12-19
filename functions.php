<?php
/**
 * Nozar Child: WoodMart child theme.
 * Rules: no pricing logic, no changes to Nozar plugins; only styling and asset loading.
 */
defined( 'ABSPATH' ) || exit;

define( 'NOZAR_CHILD_VERSION', '0.8.4' );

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
	foreach ( array( 'Regular', 'SemiBold' ) as $weight ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "
",
			esc_url( get_stylesheet_directory_uri() . '/fonts/Vazirmatn-FD-' . $weight . '.woff2' )
		);
	}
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

/**
 * Buy row: add-to-cart (about 60%) + Try-On (about 40%) side by side, without touching the Try-On plugin.
 * We only open a wrapper right before the cart form (priority 30) and close it right after the Try-On
 * button (priority 35). Simple products only: variable products keep the stacked layout.
 */
$nozar_buy_row_applies = function () {
	global $product;
	return function_exists( 'is_product' ) && is_product() && $product instanceof WC_Product && $product->is_type( 'simple' );
};
add_action( 'woocommerce_single_product_summary', function () use ( $nozar_buy_row_applies ) {
	if ( $nozar_buy_row_applies() ) {
		echo '<div class="nz-buy-row">';
	}
}, 29 );
add_action( 'woocommerce_single_product_summary', function () use ( $nozar_buy_row_applies ) {
	if ( $nozar_buy_row_applies() ) {
		echo '</div>';
	}
}, 36 );

/** Speed: WordPress emoji script/style are not needed (Persian text, native emoji work in browsers). */
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
} );

/**
 * «عیار · وزن» line right under the product title (title is priority 5, price 10).
 * Read-only: uses Gold Engine's product meta _nozar_karat and _nozar_weight; no pricing logic.
 */
function nozar_child_fa_digits( $s ) {
	return strtr( (string) $s, array( '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹', '.' => '٫' ) );
}
function nozar_child_spec_parts( $karat, $weight, $sku = '' ) {
	$parts = array();
	if ( is_numeric( $karat ) && (float) $karat > 0 ) {
		$parts[] = nozar_child_fa_digits( (int) $karat ) . ' عیار';
	}
	if ( is_numeric( $weight ) && (float) $weight > 0 ) {
		$parts[] = nozar_child_fa_digits( rtrim( rtrim( number_format( (float) $weight, 3, '.', '' ), '0' ), '.' ) ) . ' گرم';
	}
	if ( $sku ) {
		$parts[] = 'کد ' . $sku;
	}
	return $parts;
}
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$parts = nozar_child_spec_parts( get_post_meta( $product->get_id(), '_nozar_karat', true ), get_post_meta( $product->get_id(), '_nozar_weight', true ), $product->get_sku() );
	if ( $parts ) {
		// One span per fact; the separator is CSS, so bidi can not reorder digits around a "·".
		echo '<p class="nz-spec"><span>' . implode( '</span><span>', array_map( 'esc_html', $parts ) ) . '</span></p>';
	}
}, 6 );

/* ---------------------------------------------------------------------------------------------
 * 0.6.0: follow the design boards (design/Product.dc.html). Display-only filters, no pricing logic.
 * ------------------------------------------------------------------------------------------- */

// Price text like the boards: «۳۲۷٬۹۳۴٬۶۳۸ تومان» (number, then currency; Arabic thousands separator).
// Persian digits come from the Vazirmatn FD font, so every price (PHP, blocks, JS) is covered.
add_filter( 'wc_get_price_thousand_separator', function () {
	return '٬';
} );
add_filter( 'woocommerce_price_format', function () {
	return '%2$s&nbsp;%1$s';
} );

// Shorter button label as in the boards.
add_filter( 'woocommerce_product_single_add_to_cart_text', function () {
	return 'افزودن به سبد';
} );

// Related heading and tab names as in the boards.
add_filter( 'woocommerce_product_related_products_heading', function () {
	return 'شاید این‌ها را هم دوست داشته باشید';
} );
add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
	foreach ( $tabs as $key => $tab ) {
		if ( ! isset( $tab['title'] ) ) {
			continue;
		}
		if ( 'additional_information' === $key ) {
			$tabs[ $key ]['title'] = 'مشخصات';
		} elseif ( false !== stripos( $tab['title'], 'Shipping' ) ) {
			$tabs[ $key ]['title'] = 'ارسال';
		}
	}
	return $tabs;
}, 99 );

// Small script: gallery counter + dots, and the same thousands separator inside the plugin's boxes.
add_action( 'wp_enqueue_scripts', function () {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$file = get_stylesheet_directory() . '/assets/nozar.js';
		wp_enqueue_script( 'nozar-child', get_stylesheet_directory_uri() . '/assets/nozar.js', array(), filemtime( $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
}, 1000 );

/**
 * 0.8.2: gold-rate strip (home, shop, category pages).
 * The number must come from Gold Engine. No public function/option of the plugin is known to this theme, so the
 * value is read through a filter: add_filter( 'nozar_child_gold_rate_18', fn() => <toman per gram> ) from a
 * Gold Engine accessor. Without it a clearly marked placeholder is printed. Nothing is computed or hardcoded here.
 */
add_action( 'wp_body_open', function () {
	if ( ! ( is_front_page() || ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) ) ) {
		return;
	}
	$rate = apply_filters( 'nozar_child_gold_rate_18', null );
	if ( is_numeric( $rate ) && (float) $rate > 0 ) {
		$txt = 'طلای ۱۸ عیار · هر گرم ' . nozar_child_fa_digits( number_format( (float) $rate, 0, '.', '٬' ) ) . ' تومان';
		echo '<div class="nz-rate-strip">' . esc_html( $txt ) . '</div>';
	} else {
		echo '<div class="nz-rate-strip nz-rate-strip--placeholder">طلای ۱۸ عیار · هر گرم [نرخ روز، منبع نرخ لازم است] تومان</div>';
	}
}, 1 );

// 0.8.2: «عیار · وزن» under the price on product cards (read-only Gold Engine meta, display only).
add_action( 'woocommerce_after_shop_loop_item_title', function () {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$parts = nozar_child_spec_parts( get_post_meta( $product->get_id(), '_nozar_karat', true ), get_post_meta( $product->get_id(), '_nozar_weight', true ) );
	if ( $parts ) {
		echo '<p class="nz-card-spec"><span>' . implode( '</span><span>', array_map( 'esc_html', $parts ) ) . '</span></p>';
	}
}, 11 );
