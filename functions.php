<?php
/**
 * Nozar Child: WoodMart child theme.
 * Rules: no pricing logic, no changes to Nozar plugins; only styling and asset loading.
 */
defined( 'ABSPATH' ) || exit;

define( 'NOZAR_CHILD_VERSION', '0.9.2' );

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
	$icon = '<svg class="nz-rate-strip__icon" width="26" height="26" viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M4 21l6-8h12l6 8z" fill="#E8C98E" stroke="#B39260" stroke-width="1.2" stroke-linejoin="round"/><path d="M10 13l4-6h10l-2 6" fill="#F3DDB0" stroke="#B39260" stroke-width="1.2" stroke-linejoin="round"/><path d="M4 21h24v4H4z" fill="#D9B574" stroke="#B39260" stroke-width="1.2" stroke-linejoin="round"/></svg>';
	if ( is_numeric( $rate ) && (float) $rate > 0 ) {
		$num = esc_html( nozar_child_fa_digits( number_format( (float) $rate, 0, '.', '٬' ) ) );
		$cls = 'nz-rate-strip';
	} else {
		$num = '[نرخ روز]';
		$cls = 'nz-rate-strip nz-rate-strip--placeholder';
	}
	echo '<div class="' . esc_attr( $cls ) . '">' . $icon . '<span class="nz-rate-strip__a">نرخ روز طلا: ' . $num . ' تومان</span><span class="nz-rate-strip__sep"></span><span class="nz-rate-strip__b">هر گرم ۱۸ عیار</span></div>';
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

/**
 * 0.9.1: compare page. WoodMart's compare buttons work but its "compare page" option was empty (href=""),
 * so the page is injected at read time; the page itself («مقایسه») holds [woodmart_compare].
 */
add_filter( 'option_xts-woodmart-options', function ( $opts ) {
	if ( is_array( $opts ) && empty( $opts['compare_page'] ) ) {
		$opts['compare_page'] = 217;
	}
	return $opts;
} );
add_filter( 'gettext', function ( $translated, $text, $domain ) {
	if ( 'woodmart' === $domain && 0 === strpos( $text, 'No products added in the compare list' ) ) {
		return 'هنوز محصولی برای مقایسه انتخاب نکرده‌اید. روی «مقایسه» کنار هر محصول بزنید تا اینجا کنار هم ببینید.';
	}
	return $translated;
}, 10, 3 );

/**
 * 0.9.1: shop filters (WoodMart's sidebar had no widgets). Native <details> panel, plain GET form:
 * min_price/max_price are handled by WooCommerce itself; karat, weight and «قابل پرو» read Gold Engine / Try-On product meta (read-only).
 */
function nozar_child_render_filters() {
	$tax = function_exists( 'is_product_taxonomy' ) && is_product_taxonomy();
	$url = $tax ? get_term_link( get_queried_object() ) : ( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) );
	if ( is_wp_error( $url ) ) {
		return;
	}
	$g = function ( $k ) {
		return isset( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : '';
	};
	$kar    = isset( $_GET['nz_karat'] ) ? array_map( 'absint', (array) $_GET['nz_karat'] ) : array();
	$active = $g( 'nz_pmin' ) || $g( 'nz_pmax' ) || $kar || $g( 'nz_wmin' ) || $g( 'nz_wmax' ) || $g( 'nz_tryon' );
	$kids   = $tax ? get_terms( array( 'taxonomy' => 'product_cat', 'parent' => get_queried_object_id(), 'hide_empty' => false ) ) : get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => false, 'exclude' => array( get_option( 'default_product_cat' ) ) ) );
	echo '<div class="nz-filter-wrap">';
	if ( $kids && ! is_wp_error( $kids ) ) {
		echo '<nav class="nz-subcats" aria-label="دسته‌ها">';
		foreach ( $kids as $k ) {
			echo '<a href="' . esc_url( get_term_link( $k ) ) . '">' . esc_html( $k->name ) . '</a>';
		}
		echo '</nav>';
	}
	echo '<details class="nz-filter"' . ( $active ? ' open' : '' ) . '><summary>فیلتر و مرتب‌سازی' . ( $active ? ' <i></i>' : '' ) . '</summary>';
	echo '<form method="get" action="' . esc_url( $url ) . '">';
	echo '<fieldset><legend>قیمت (تومان)</legend><div class="nz-row"><input type="number" inputmode="numeric" name="nz_pmin" min="0" placeholder="از" value="' . esc_attr( $g( 'nz_pmin' ) ) . '"><input type="number" inputmode="numeric" name="nz_pmax" min="0" placeholder="تا" value="' . esc_attr( $g( 'nz_pmax' ) ) . '"></div></fieldset>';
	echo '<fieldset><legend>عیار</legend><div class="nz-row nz-chips">';
	foreach ( array( 18, 21, 24 ) as $c ) {
		echo '<label><input type="checkbox" name="nz_karat[]" value="' . $c . '"' . checked( in_array( $c, $kar, true ), true, false ) . '><span>' . esc_html( nozar_child_fa_digits( $c ) ) . ' عیار</span></label>';
	}
	echo '</div></fieldset>';
	echo '<fieldset><legend>وزن (گرم)</legend><div class="nz-row"><input type="number" step="0.01" inputmode="decimal" name="nz_wmin" min="0" placeholder="از" value="' . esc_attr( $g( 'nz_wmin' ) ) . '"><input type="number" step="0.01" inputmode="decimal" name="nz_wmax" min="0" placeholder="تا" value="' . esc_attr( $g( 'nz_wmax' ) ) . '"></div></fieldset>';
	echo '<fieldset><div class="nz-row nz-chips"><label><input type="checkbox" name="nz_tryon" value="1"' . checked( '1' === $g( 'nz_tryon' ), true, false ) . '><span>فقط قابل پرو مجازی</span></label></div></fieldset>';
	echo '<fieldset><legend>مرتب‌سازی</legend><select name="orderby">';
	foreach ( array( '' => 'پیش‌فرض', 'date' => 'جدیدترین', 'price' => 'ارزان‌ترین', 'price-desc' => 'گران‌ترین' ) as $v => $l ) {
		echo '<option value="' . esc_attr( $v ) . '"' . selected( $g( 'orderby' ), $v, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select></fieldset>';
	echo '<div class="nz-actions"><button type="submit">اعمال</button><a href="' . esc_url( $url ) . '">پاک کردن</a></div></form></details></div>';
}
add_action( 'woocommerce_before_shop_loop', 'nozar_child_render_filters', 15 );
add_action( 'woocommerce_no_products_found', 'nozar_child_render_filters', 5 );

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! ( $q->is_post_type_archive( 'product' ) || $q->is_tax( array( 'product_cat', 'product_tag' ) ) ) ) {
		return;
	}
	$meta = (array) $q->get( 'meta_query' );
	if ( ! empty( $_GET['nz_karat'] ) ) {
		$meta[] = array( 'key' => '_nozar_karat', 'value' => array_map( 'absint', (array) $_GET['nz_karat'] ), 'compare' => 'IN', 'type' => 'NUMERIC' );
	}
	if ( isset( $_GET['nz_wmin'] ) && '' !== $_GET['nz_wmin'] ) {
		$meta[] = array( 'key' => '_nozar_weight', 'value' => (float) $_GET['nz_wmin'], 'compare' => '>=', 'type' => 'DECIMAL(10,3)' );
	}
	if ( isset( $_GET['nz_wmax'] ) && '' !== $_GET['nz_wmax'] ) {
		$meta[] = array( 'key' => '_nozar_weight', 'value' => (float) $_GET['nz_wmax'], 'compare' => '<=', 'type' => 'DECIMAL(10,3)' );
	}
	if ( ! empty( $_GET['nz_tryon'] ) ) {
		$meta[] = array( 'key' => '_nozar_tryon_approved', 'value' => 'yes', 'compare' => '=' );
	}
	if ( $meta ) {
		$q->set( 'meta_query', $meta );
	}
	// Prices are computed live by Gold Engine, so WooCommerce's price lookup table is not reliable: filter on get_price().
	$pmin = isset( $_GET['nz_pmin'] ) && '' !== $_GET['nz_pmin'] ? (float) $_GET['nz_pmin'] : null;
	$pmax = isset( $_GET['nz_pmax'] ) && '' !== $_GET['nz_pmax'] ? (float) $_GET['nz_pmax'] : null;
	if ( null !== $pmin || null !== $pmax ) {
		$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 500, 'no_found_rows' => true, 'meta_query' => $meta ) );
		$ok  = array();
		foreach ( $ids as $id ) {
			$pr = wc_get_product( $id );
			if ( ! $pr ) {
				continue;
			}
			$v = (float) $pr->get_price();
			if ( $v > 0 && ( null === $pmin || $v >= $pmin ) && ( null === $pmax || $v <= $pmax ) ) {
				$ok[] = $id;
			}
		}
		$q->set( 'post__in', $ok ? $ok : array( 0 ) );
	}
} );

// 0.9.1: Persian text for WoodMart's empty compare list (the string comes from a theme option, not gettext).
add_filter( 'the_content', function ( $c ) {
	return preg_replace( '#(<p class="wd-empty-block-text">)\s*No products added in the compare list.*?(</p>)#s', '$1هنوز محصولی برای مقایسه انتخاب نکرده‌اید. روی «مقایسه» کنار هر محصول بزنید تا اینجا کنار هم ببینید.$2', $c );
}, 99 );
