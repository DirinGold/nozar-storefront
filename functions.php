<?php
/**
 * Nozar Child: WoodMart child theme.
 * Rules: no pricing logic, no changes to Nozar plugins; only styling and asset loading.
 */
defined( 'ABSPATH' ) || exit;

define( 'NOZAR_CHILD_VERSION', '0.18.1' );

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
		$parts[] = nozar_child_fa_digits( rtrim( rtrim( number_format( (float) $weight, 3, '.', '' ), '0' ), '.' ) ) . ' گرم خالص';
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
		$html = '<span>' . implode( '</span><span>', array_map( 'esc_html', $parts ) ) . '</span>';
		// Category moves here (linked) so the separate «دسته» meta block can go.
		$terms = get_the_terms( $product->get_id(), 'product_cat' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$tops = array();
			foreach ( $terms as $t ) {
				// Product type = second level of the tree (طلا زنانه > گوشواره طلا زنانه > …); a top-level term is used as is.
				$chain = array_reverse( get_ancestors( $t->term_id, 'product_cat' ) );
				$top   = isset( $chain[0] ) ? get_term( $chain[0], 'product_cat' ) : $t;
				if ( $chain ) {
					$top = get_term( isset( $chain[1] ) ? $chain[1] : $t->term_id, 'product_cat' );
				}
				if ( $top && ! is_wp_error( $top ) ) {
					$tops[ $top->term_id ] = $top;
				}
			}
			$links = array();
			foreach ( $tops as $top ) {
				$l = get_term_link( $top );
				if ( ! is_wp_error( $l ) ) {
					$links[] = '<a href="' . esc_url( $l ) . '">' . esc_html( $top->name ) . '</a>';
				}
			}
			if ( $links ) {
				$html .= '<span class="nz-spec__cat">' . implode( '، ', $links ) . '</span>';
			}
		}
		echo '<p class="nz-spec">' . $html . '</p>';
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
			$tabs[ $key ]['title'] = 'مشخصات و ابعاد';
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
/**
 * 0.12.3: read the 18k gram rate from Gold Engine itself, without touching its code and without knowing its internals.
 * Gold Engine prints «قیمت روز طلا: X تومان / هر گرم طلای ۱۸ عیار» on the product page (woocommerce_single_product_summary,
 * priority 4). We run the callbacks other plugins registered on that exact hook/priority for an 18k product, capture
 * what they print and take the number from it. Nothing is computed or stored here except a 60 s cache of what was read.
 * If the plugin prints nothing (rate unavailable, fail-closed) there is no number and the strip shows its placeholder.
 */
function nozar_child_read_gold_rate_18() {
	$cached = get_transient( 'nz_rate18' );
	if ( false !== $cached ) {
		return $cached ? (float) $cached : null;
	}
	$value = null;
	global $wp_filter, $product, $post;
	$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_nozar_karat', 'meta_value' => '18', 'no_found_rows' => true ) );
	if ( $ids && isset( $wp_filter['woocommerce_single_product_summary'] ) && isset( $wp_filter['woocommerce_single_product_summary']->callbacks[4] ) ) {
		$saved_product = $product;
		$saved_post    = $post;
		$post          = get_post( $ids[0] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $post );
		$product = wc_get_product( $ids[0] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		foreach ( $wp_filter['woocommerce_single_product_summary']->callbacks[4] as $cb ) {
			$fn = $cb['function'];
			try {
				$ref  = is_array( $fn ) ? new ReflectionMethod( $fn[0], $fn[1] ) : new ReflectionFunction( $fn );
				$file = str_replace( '\\', '/', (string) $ref->getFileName() );
			} catch ( Throwable $e ) {
				continue;
			}
			if ( false !== strpos( $file, '/plugins/woocommerce/' ) || false !== strpos( $file, '/themes/' ) ) {
				continue; // only other plugins' callbacks (Gold Engine), never WooCommerce / WoodMart / this theme
			}
			ob_start();
			try {
				call_user_func( $fn );
			} catch ( Throwable $e ) {
				ob_end_clean();
				continue;
			}
			$html = ob_get_clean();
			$text = strtr( wp_strip_all_tags( $html ), array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٬' => ',' ) );
			if ( false !== strpos( $text, 'قیمت روز طلا' ) && false !== strpos( $text, '18' ) && preg_match( '/(\d[\d,]{5,})\s*تومان/u', $text, $m ) ) {
				$value = (float) str_replace( ',', '', $m[1] );
				break;
			}
		}
		$product = $saved_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$post    = $saved_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		if ( $saved_post instanceof WP_Post ) {
			setup_postdata( $saved_post );
		} else {
			wp_reset_postdata();
		}
	}
	set_transient( 'nz_rate18', $value ? $value : 0, $value ? 60 : 30 );
	return $value;
}
add_filter( 'nozar_child_gold_rate_18', function ( $v ) {
	return null === $v ? nozar_child_read_gold_rate_18() : $v;
}, 5 );

add_action( 'wp_body_open', function () {
	if ( ! ( is_front_page() || ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) ) ) {
		return;
	}
	$rate = apply_filters( 'nozar_child_gold_rate_18', null );
	$icon = '<svg class="nz-rate-strip__icon" width="26" height="26" viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M4 21l6-8h12l6 8z" fill="#E8C98E" stroke="#B39260" stroke-width="1.2" stroke-linejoin="round"/><path d="M10 13l4-6h10l-2 6" fill="#F3DDB0" stroke="#B39260" stroke-width="1.2" stroke-linejoin="round"/><path d="M4 21h24v4H4z" fill="#D9B574" stroke="#B39260" stroke-width="1.2" stroke-linejoin="round"/></svg>';
	if ( is_numeric( $rate ) && (float) $rate > 0 ) {
		$num = esc_html( nozar_child_fa_digits( number_format( (float) $rate, 0, '.', '٬' ) ) );
		$cls = 'nz-rate-strip';
	} else {
		$num = '';
		$cls = 'nz-rate-strip nz-rate-strip--placeholder';
	}
	echo '<div class="' . esc_attr( $cls ) . '">' . $icon . '<span class="nz-rate-strip__a">' . ( $num ? 'نرخ روز طلا: ' . $num . ' تومان' : 'نرخ طلا در حال حاضر در دسترس نیست' ) . '</span><span class="nz-rate-strip__sep"></span><span class="nz-rate-strip__b">هر گرم ۱۸ عیار</span></div>';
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

/**
 * 0.9.0: reusable hero slider section.
 * [nz_hero_slider] [nz_slide image="URL" title="..." text="..." link="/shop/"] ... [/nz_hero_slider]
 * Add as many [nz_slide] as needed; swipe + dots, no plugin.
 */
add_shortcode( 'nz_hero_slider', function ( $atts, $content = '' ) {
	$file = get_stylesheet_directory() . '/assets/nozar-slider.js';
	wp_enqueue_script( 'nozar-child-slider', get_stylesheet_directory_uri() . '/assets/nozar-slider.js', array(), filemtime( $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	return '<section class="nz-slider" aria-roledescription="carousel"><div class="nz-slider__track">' . do_shortcode( $content ) . '</div><div class="nz-slider__dots" aria-hidden="true"></div></section>';
} );
add_shortcode( 'nz_slide', function ( $atts ) {
	$a   = shortcode_atts( array( 'image' => '', 'title' => '', 'text' => '', 'link' => '', 'alt' => '', 'tag' => 'h2' ), $atts, 'nz_slide' );
	$tag = in_array( $a['tag'], array( 'h1', 'h2', 'p' ), true ) ? $a['tag'] : 'h2';
	$t   = esc_html( $a['title'] );
	if ( $a['link'] ) {
		$t = '<a class="nz-slide__link" href="' . esc_url( $a['link'] ) . '">' . $t . '</a>';
	}
	$img = $a['image'] ? '<img src="' . esc_url( $a['image'] ) . '" alt="' . esc_attr( $a['alt'] ) . '" width="1024" height="1024" loading="lazy">' : '<span class="nz-ph">جای عکس</span>';
	return '<article class="nz-slide"><div class="nz-slide__txt"><' . $tag . ' class="nz-slide__title">' . $t . '</' . $tag . '><p>' . esc_html( $a['text'] ) . '</p></div>' . $img . '</article>';
} );

// 0.10.1: expose the stored making/profit percents (read-only product meta) so the breakdown labels can show them.
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$m = get_post_meta( $product->get_id(), '_nozar_making_percent', true );
	$p = get_post_meta( $product->get_id(), '_nozar_profit_percent', true );
	if ( is_numeric( $m ) || is_numeric( $p ) ) {
		echo '<span hidden class="nz-pcts" data-making="' . esc_attr( is_numeric( $m ) ? rtrim( rtrim( number_format( (float) $m, 2, '.', '' ), '0' ), '.' ) : '' ) . '" data-profit="' . esc_attr( is_numeric( $p ) ? rtrim( rtrim( number_format( (float) $p, 2, '.', '' ), '0' ), '.' ) : '' ) . '"></span>';
	}
}, 24 );

/** Shop and category pages (0.11.0). */
require_once get_stylesheet_directory() . '/inc/shop.php';
require_once get_stylesheet_directory() . '/inc/addons.php';
require_once get_stylesheet_directory() . '/inc/kids.php';

add_action( 'wp_enqueue_scripts', function () {
	$file = get_stylesheet_directory() . '/assets/nozar-ui.js';
	wp_enqueue_script( 'nozar-child-ui', get_stylesheet_directory_uri() . '/assets/nozar-ui.js', array(), filemtime( $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}, 20 );
require_once get_stylesheet_directory() . '/inc/headings.php';
require_once get_stylesheet_directory() . '/inc/orders.php';
require_once get_stylesheet_directory() . '/inc/gold.php';
require_once get_stylesheet_directory() . '/inc/home.php';
require_once get_stylesheet_directory() . '/inc/storefront.php';
