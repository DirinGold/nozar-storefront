<?php
/**
 * Nozar Child: kids section (0.15.0). Design: design/kids-mockup.html.
 * - Taxonomies «سن مناسب» (nz_age) and «مناسبت» (nz_occasion) on products, ticked by the shop owner in the product editor.
 * - Header blocks on «طلا کودک» and its sub-categories; age badge on cards; age tags, size guide and gift choice on kids products.
 * Display and filtering only: no pricing logic. Gift boxes / card are the existing add-on products (inc/addons.php).
 */
defined( 'ABSPATH' ) || exit;

function nozar_child_age_terms() {
	return array( 'age-0' => 'نوزاد', 'age-1-3' => '۱ تا ۳ سال', 'age-4-7' => '۴ تا ۷ سال', 'age-8-12' => '۸ تا ۱۲ سال' );
}
function nozar_child_occasion_terms() {
	return array( 'newborn' => 'تولد نوزاد', 'teething' => 'دندونی', 'birthday' => 'جشن تولد', 'taklif' => 'جشن تکلیف', 'school' => 'جشن مدرسه', 'eidi' => 'عیدی' );
}

/* ---- Taxonomies ---- */
add_action( 'init', function () {
	$base = array( 'hierarchical' => true, 'public' => false, 'publicly_queryable' => false, 'show_ui' => true, 'show_in_menu' => true, 'show_admin_column' => true, 'show_in_rest' => true, 'show_in_quick_edit' => true, 'query_var' => false, 'rewrite' => false );
	register_taxonomy( 'nz_age', 'product', $base + array( 'labels' => array( 'name' => 'سن مناسب', 'singular_name' => 'سن', 'menu_name' => 'سن کودک', 'all_items' => 'همه سن‌ها', 'add_new_item' => 'افزودن سن', 'edit_item' => 'ویرایش سن' ) ) );
	register_taxonomy( 'nz_occasion', 'product', $base + array( 'labels' => array( 'name' => 'مناسبت', 'singular_name' => 'مناسبت', 'menu_name' => 'مناسبت‌ها', 'all_items' => 'همه مناسبت‌ها', 'add_new_item' => 'افزودن مناسبت', 'edit_item' => 'ویرایش مناسبت' ) ) );
	if ( '1' !== get_option( 'nozar_child_kids_terms' ) ) {
		foreach ( nozar_child_age_terms() as $slug => $name ) {
			if ( ! term_exists( $slug, 'nz_age' ) ) {
				wp_insert_term( $name, 'nz_age', array( 'slug' => $slug ) );
			}
		}
		foreach ( nozar_child_occasion_terms() as $slug => $name ) {
			if ( ! term_exists( $slug, 'nz_occasion' ) ) {
				wp_insert_term( $name, 'nz_occasion', array( 'slug' => $slug ) );
			}
		}
		update_option( 'nozar_child_kids_terms', '1', false );
	}
}, 5 );

add_filter( 'nozar_child_tax_filters', function ( $f ) {
	$f['nz_age'] = 'nz_age';
	$f['nz_occ'] = 'nz_occasion';
	return $f;
} );

/* ---- Which part of the kids tree are we in? ---- */
function nozar_child_kids_root_id() {
	static $id = null;
	if ( null === $id ) {
		$t  = get_terms( array( 'taxonomy' => 'product_cat', 'name' => 'طلا کودک', 'parent' => 0, 'hide_empty' => false, 'number' => 1 ) );
		$id = (int) apply_filters( 'nozar_child_kids_root', ( ! is_wp_error( $t ) && $t ) ? $t[0]->term_id : 0 );
	}
	return $id;
}
/** 'root' | 'girl' | 'boy' | 'baby' | 'kid' | '' */
function nozar_child_kids_branch( $term_id ) {
	$root = nozar_child_kids_root_id();
	if ( ! $root || ! $term_id ) {
		return '';
	}
	if ( (int) $term_id === $root ) {
		return 'root';
	}
	$chain = array_merge( array( (int) $term_id ), array_map( 'intval', get_ancestors( $term_id, 'product_cat', 'taxonomy' ) ) );
	$i     = array_search( $root, $chain, true );
	if ( false === $i || 0 === $i ) {
		return '';
	}
	$top = get_term( $chain[ $i - 1 ], 'product_cat' );
	$n   = $top && ! is_wp_error( $top ) ? $top->name : '';
	if ( false !== mb_strpos( $n, 'نوزاد' ) ) {
		return 'baby';
	}
	if ( false !== mb_strpos( $n, 'دختر' ) ) {
		return 'girl';
	}
	if ( false !== mb_strpos( $n, 'پسر' ) ) {
		return 'boy';
	}
	return 'kid';
}
function nozar_child_product_kids_branch( $product_id ) {
	$best = '';
	foreach ( wc_get_product_term_ids( $product_id, 'product_cat' ) as $tid ) {
		$b = nozar_child_kids_branch( $tid );
		if ( $b && ( ! $best || 'root' === $best || 'kid' === $best ) ) {
			$best = $b;
		}
	}
	return $best;
}
function nozar_child_kids_archive_branch() {
	$t = function_exists( 'is_product_category' ) && is_product_category() ? get_queried_object() : null;
	return $t instanceof WP_Term ? nozar_child_kids_branch( $t->term_id ) : '';
}
/** Child category of the kids root for a branch. */
function nozar_child_kids_branch_term( $branch ) {
	$kids = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => nozar_child_kids_root_id(), 'hide_empty' => false ) );
	foreach ( is_wp_error( $kids ) ? array() : $kids as $k ) {
		if ( nozar_child_kids_branch( $k->term_id ) === $branch ) {
			return $k;
		}
	}
	return null;
}

add_filter( 'body_class', function ( $c ) {
	$b = nozar_child_kids_archive_branch();
	if ( ! $b && function_exists( 'is_product' ) && is_product() ) {
		$b = nozar_child_product_kids_branch( get_queried_object_id() );
		$b = $b ? $b : '';
		if ( $b ) {
			$c[] = 'nz-kids-product';
		}
	}
	if ( $b ) {
		$c[] = 'nz-kids';
		$c[] = 'nz-kids--' . ( 'root' === $b ? 'root' : $b );
	}
	return $c;
} );

/* ---- Drawings (line icons + small product drawings), printed once per page ---- */
function nozar_child_kids_sprite() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	$g = 'fill="#D9B97E" stroke="#A88246" stroke-width="2"';
	echo '<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>'
		. '<symbol id="nzk-bow" viewBox="0 0 24 24"><path d="M12 12 4 7v10l8-5Zm0 0 8-5v10l-8-5Z"/><circle cx="12" cy="12" r="1.8"/></symbol>'
		. '<symbol id="nzk-star" viewBox="0 0 24 24"><path d="m12 3 2.6 5.6 6 .7-4.5 4.1 1.2 6L12 16.4 6.7 19.4l1.2-6L3.4 9.3l6-.7Z"/></symbol>'
		. '<symbol id="nzk-moon" viewBox="0 0 24 24"><path d="M19 15.5A8 8 0 0 1 8.5 5a8 8 0 1 0 10.5 10.5Z"/><path d="m17 4 .5 1.5L19 6l-1.5.5L17 8l-.5-1.5L15 6l1.5-.5Z"/></symbol>'
		. '<symbol id="nzk-cake" viewBox="0 0 24 24"><path d="M4 20h16v-7H4Z"/><path d="M4 16c2 1.2 3.3 1.2 5.3 0s3.4-1.2 5.4 0 3.3 1.2 5.3 0"/><path d="M8 13V9m4 4V9m4 4V9"/></symbol>'
		. '<symbol id="nzk-tooth" viewBox="0 0 24 24"><path d="M7 3c-2.5 0-4 2-4 4.5 0 3 1.5 4 2 7 .5 3 1 6.5 2.8 6.5S10 16 12 16s2.4 5 4.2 5 2.3-3.5 2.8-6.5c.5-3 2-4 2-7C21 5 19.5 3 17 3c-2 0-3 1-5 1S9 3 7 3Z"/></symbol>'
		. '<symbol id="nzk-gift" viewBox="0 0 24 24"><path d="M4 11h16v9H4Z"/><path d="M3 7h18v4H3Z"/><path d="M12 7v13"/><path d="M12 7C10 3 6.5 4 8 7m4 0c2-4 5.5-3 4 0"/></symbol>'
		. '<symbol id="nzk-book" viewBox="0 0 24 24"><path d="M4 5c3-1.3 5.5-1.3 8 0v15c-2.5-1.3-5-1.3-8 0Z"/><path d="M20 5c-3-1.3-5.5-1.3-8 0v15c2.5-1.3 5-1.3 8 0Z"/></symbol>'
		. '<symbol id="nzk-shield" viewBox="0 0 24 24"><path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6Z"/><path d="m9 12 2 2 4-4"/></symbol>'
		. '<symbol id="nzk-medal" viewBox="0 0 24 24"><circle cx="12" cy="14" r="6"/><path d="m9 3 3 5 3-5"/></symbol>'
		. '<symbol id="nzk-ruler" viewBox="0 0 24 24"><path d="m3 15 12-12 6 6-12 12Z"/><path d="m7 11 2 2m1-5 2 2m1-5 2 2"/></symbol>'
		. '<symbol id="nzk-d-heart" viewBox="0 0 100 100"><path d="M18 14c8 22 20 34 32 38M82 14c-8 22-20 34-32 38" stroke="#B39260" stroke-width="2.2" fill="none"/><path d="M50 82s-17-10-17-23a9 9 0 0 1 17-4 9 9 0 0 1 17 4c0 13-17 23-17 23Z" ' . $g . '/></symbol>'
		. '<symbol id="nzk-d-bow" viewBox="0 0 100 100"><path d="M50 50 22 34v32Zm0 0 28-16v32Z" ' . $g . ' stroke-linejoin="round"/><circle cx="50" cy="50" r="7" ' . $g . '/><path d="M47 57 40 76m13-19 7 19" stroke="#A88246" stroke-width="2.5"/></symbol>'
		. '<symbol id="nzk-d-car" viewBox="0 0 100 100"><path d="M18 62h64v-8l-10-4-8-12H38l-10 12-10 4Z" ' . $g . ' stroke-linejoin="round"/><circle cx="32" cy="64" r="8" ' . $g . '/><circle cx="68" cy="64" r="8" ' . $g . '/><path d="M42 41h16v9H38Z" fill="#DEE9F2"/></symbol>'
		. '<symbol id="nzk-d-paci" viewBox="0 0 100 100"><circle cx="50" cy="28" r="11" fill="none" stroke="#A88246" stroke-width="3"/><path d="M24 50c0-6 11-10 26-10s26 4 26 10-11 13-26 13-26-7-26-13Z" ' . $g . '/><path d="M50 63v12" stroke="#A88246" stroke-width="3"/><circle cx="50" cy="80" r="6" ' . $g . '/></symbol>'
		. '</defs></svg>';
}
function nozar_child_kids_icon( $id, $class = 'nz-kd-i' ) {
	return '<svg class="' . esc_attr( $class ) . '" aria-hidden="true"><use href="#nzk-' . esc_attr( $id ) . '"/></svg>';
}

/* ---- Archive header ---- */
add_action( 'woocommerce_archive_description', function () {
	$b = nozar_child_kids_archive_branch();
	if ( ! $b ) {
		return;
	}
	nozar_child_kids_sprite();
	$term = get_queried_object();
	$base = get_term_link( $term );
	if ( is_wp_error( $base ) ) {
		return;
	}
	$hero = array(
		'root' => array( 'هدیه‌ای که با او بزرگ می‌شود', 'طرح‌های ظریف و ایمن، از تولد تا نوجوانی.', 'عیار ۱۸ · جعبه هدیه', 'heart' ),
		'girl' => array( 'برای دختر کوچولوی شما', 'ظریف، سبک و مناسب هر روز.', 'دخترانه', 'bow' ),
		'boy'  => array( 'برای پسر کوچولوی شما', 'پلاک و دستبندهای ساده و محکم.', 'پسرانه', 'car' ),
		'baby' => array( 'اولین هدیه طلا', 'برای تولد، دندونی و دیدار اول.', 'نوزاد', 'paci' ),
		'kid'  => array( $term->name, 'طلای ظریف برای کودکان.', 'طلا کودک', 'heart' ),
	);
	$h = $hero[ $b ];
	echo '<section class="nz-kd-hero"><div class="nz-kd-hero__txt"><span class="nz-kd-pill">' . esc_html( $h[2] ) . '</span><p class="nz-kd-hero__t">' . esc_html( $h[0] ) . '</p><p class="nz-kd-hero__s">' . esc_html( $h[1] ) . '</p></div><svg class="nz-kd-hero__art" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="44" fill="#fff" fill-opacity=".55"/><use href="#nzk-d-' . esc_attr( $h[3] ) . '"/></svg></section>';

	if ( 'root' === $b ) {
		$cards = array( 'girl' => array( 'bow', 'گردنبند، گوشواره، دستبند' ), 'boy' => array( 'star', 'دستبند، پلاک، سنجاق' ), 'baby' => array( 'moon', 'سنجاق سینه، چشم‌نظر، وان‌یکاد' ) );
		echo '<p class="nz-kd-h">برای چه کسی؟</p><div class="nz-kd-cats">';
		foreach ( $cards as $key => $c ) {
			$t = nozar_child_kids_branch_term( $key );
			$l = $t ? get_term_link( $t ) : '';
			if ( ! $t || is_wp_error( $l ) ) {
				continue;
			}
			echo '<a class="nz-kd-cat nz-kd-cat--' . esc_attr( $key ) . '" href="' . esc_url( $l ) . '"><span class="nz-kd-cat__ic">' . nozar_child_kids_icon( $c[0] ) . '</span><span><b>' . esc_html( preg_replace( '/^طلا\s*(بچه\s*گانه|کودک)?\s*/u', '', $t->name ) ) . '</b><small>' . esc_html( $c[1] ) . '</small></span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';
	}

	if ( 'baby' !== $b ) {
		$cur = nozar_child_tax_filter_value( 'nz_age' );
		echo '<div class="nz-kd-box"><p class="nz-kd-h nz-kd-h--in">سن کودک</p><nav class="nz-kd-chips" aria-label="سن کودک">';
		echo '<a class="nz-kd-chip' . ( $cur ? '' : ' is-on' ) . '" href="' . esc_url( remove_query_arg( array( 'nz_age', 'paged' ) ) ) . '">همه</a>';
		foreach ( nozar_child_age_terms() as $slug => $name ) {
			echo '<a class="nz-kd-chip' . ( $cur === $slug ? ' is-on' : '' ) . '" href="' . esc_url( add_query_arg( 'nz_age', $slug, remove_query_arg( 'paged' ) ) ) . '">' . esc_html( $name ) . '</a>';
		}
		echo '</nav></div>';
	}

	if ( 'root' === $b ) {
		$icons = array( 'newborn' => 'moon', 'teething' => 'tooth', 'birthday' => 'cake', 'taklif' => 'book', 'school' => 'medal', 'eidi' => 'gift' );
		$cur   = nozar_child_tax_filter_value( 'nz_occ' );
		echo '<p class="nz-kd-h">به مناسبت</p><div class="nz-kd-occs">';
		foreach ( nozar_child_occasion_terms() as $slug => $name ) {
			$on = $cur === $slug;
			echo '<a class="nz-kd-occ' . ( $on ? ' is-on' : '' ) . '" href="' . esc_url( $on ? remove_query_arg( array( 'nz_occ', 'paged' ) ) : add_query_arg( 'nz_occ', $slug, remove_query_arg( 'paged' ) ) ) . '"><span class="nz-kd-occ__ic">' . nozar_child_kids_icon( $icons[ $slug ] ) . '</span>' . esc_html( $name ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div><p class="nz-kd-h">بودجه</p><nav class="nz-kd-chips" aria-label="بودجه">';
		foreach ( array( array( 'زیر ۳ میلیون', array( 'nz_pmax' => 3 ) ), array( '۳ تا ۶ میلیون', array( 'nz_pmin' => 3, 'nz_pmax' => 6 ) ), array( 'بالای ۶ میلیون', array( 'nz_pmin' => 6 ) ) ) as $bud ) {
			echo '<a class="nz-kd-chip" href="' . esc_url( add_query_arg( $bud[1], $base ) ) . '">' . esc_html( $bud[0] ) . '</a>';
		}
		echo '</nav><div class="nz-kd-trust"><span>' . nozar_child_kids_icon( 'shield' ) . 'قفل ایمن، بدون لبه تیز</span><span>' . nozar_child_kids_icon( 'gift' ) . 'جعبه و کارت هدیه</span><span>' . nozar_child_kids_icon( 'medal' ) . 'عیار ۱۸ و ضمانت</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}, 4 );

/* ---- Tip under the grid on sub-categories ---- */
add_action( 'woocommerce_after_main_content', function () {
	$b = nozar_child_kids_archive_branch();
	if ( ! $b || 'root' === $b ) {
		return;
	}
	nozar_child_kids_sprite();
	$tips = array(
		'girl' => array( 'ruler', 'برای گوشواره کودک زیر ۳ سال، مدل میخی پیچی ایمن‌تر از آویز است.' ),
		'boy'  => array( 'shield', 'برای کودکان پرتحرک، دستبند با قفل محکم و زنجیر کوتاه‌تر انتخاب کنید.' ),
		'baby' => array( 'gift', 'هدیه دیدار نوزاد: جعبه هدیه و کارت تبریک دست‌نویس را در سبد خرید انتخاب کنید.' ),
		'kid'  => array( 'ruler', 'راهنمای سایز هر محصول در صفحه خود آن محصول آمده است.' ),
	);
	echo '<div class="nz-kd-tip">' . nozar_child_kids_icon( $tips[ $b ][0] ) . '<span>' . esc_html( $tips[ $b ][1] ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}, 4 );

/* ---- Age badge on product cards ---- */
add_action( 'woocommerce_before_shop_loop_item_title', function () {
	global $product;
	if ( ! $product instanceof WC_Product || ! taxonomy_exists( 'nz_age' ) ) {
		return;
	}
	$ages = wp_get_post_terms( $product->get_id(), 'nz_age', array( 'orderby' => 'slug' ) );
	if ( is_wp_error( $ages ) || ! $ages ) {
		return;
	}
	$label = count( $ages ) > 2 ? 'همه سن‌ها' : implode( '، ', wp_list_pluck( $ages, 'name' ) );
	echo '<span class="nz-kd-badge">' . esc_html( $label ) . '</span>';
}, 5 );

/* ---- Product page: tags, size guide, gift choice ---- */
function nozar_child_is_kids_product() {
	global $product;
	return function_exists( 'is_product' ) && is_product() && $product instanceof WC_Product && nozar_child_product_kids_branch( $product->get_id() );
}
add_action( 'woocommerce_single_product_summary', function () {
	if ( ! nozar_child_is_kids_product() ) {
		return;
	}
	global $product;
	$b    = nozar_child_product_kids_branch( $product->get_id() );
	$ages = wp_get_post_terms( $product->get_id(), 'nz_age', array( 'orderby' => 'slug' ) );
	echo '<div class="nz-kd-tags"><span class="nz-kd-tag nz-kd-tag--safe">مخصوص کودک</span>';
	foreach ( is_wp_error( $ages ) ? array() : $ages as $a ) {
		echo '<span class="nz-kd-tag nz-kd-tag--age">' . esc_html( $a->name ) . '</span>';
	}
	$bn = array( 'girl' => 'دخترانه', 'boy' => 'پسرانه', 'baby' => 'نوزاد' );
	if ( isset( $bn[ $b ] ) && ( 'baby' !== $b || is_wp_error( $ages ) || ! $ages ) ) {
		echo '<span class="nz-kd-tag">' . esc_html( $bn[ $b ] ) . '</span>';
	}
	echo '</div>';
}, 7 );

add_action( 'woocommerce_before_add_to_cart_button', function () {
	static $printed = false;
	if ( $printed || ! nozar_child_is_kids_product() || ! function_exists( 'nozar_child_addons' ) ) {
		return;
	}
	$boxes = array_values( array_filter( nozar_child_addons(), function ( $a ) { return 'box' === $a['type']; } ) );
	$card  = array_values( array_filter( nozar_child_addons(), function ( $a ) { return 'card' === $a['type']; } ) );
	if ( ! $boxes && ! $card ) {
		return;
	}
	$printed = true;
	echo '<fieldset class="nz-kd-gift"><legend>هدیه می‌دهید؟</legend>';
	if ( $boxes ) {
		echo '<label class="nz-kd-gopt"><input type="radio" name="nz_gift_box" value="0" checked><span>بدون جعبه</span></label>';
		foreach ( $boxes as $bx ) {
			echo '<label class="nz-kd-gopt"><input type="radio" name="nz_gift_box" value="' . esc_attr( $bx['id'] ) . '"><span>' . esc_html( $bx['name'] ) . '</span><small>' . wp_kses_post( $bx['price'] > 0 ? wc_price( $bx['price'] ) : 'رایگان' ) . '</small></label>';
		}
	}
	if ( $card ) {
		echo '<label class="nz-kd-gopt nz-kd-gopt--card"><input type="checkbox" name="nz_gift_card" value="' . esc_attr( $card[0]['id'] ) . '"><span>' . esc_html( $card[0]['name'] ) . ' <small>(متن را در سبد خرید بنویسید)</small></span><small>' . wp_kses_post( $card[0]['price'] > 0 ? wc_price( $card[0]['price'] ) : 'رایگان' ) . '</small></label>';
	}
	echo '</fieldset>';
} );

/* Chosen box / card go into the cart as their own lines, once. */
add_action( 'woocommerce_add_to_cart', function ( $key, $product_id ) {
	static $busy = false;
	if ( $busy || ! function_exists( 'nozar_child_addon_type' ) || ! WC()->cart ) {
		return;
	}
	$want = array();
	$box  = isset( $_REQUEST['nz_gift_box'] ) ? absint( wp_unslash( $_REQUEST['nz_gift_box'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$card = isset( $_REQUEST['nz_gift_card'] ) ? absint( wp_unslash( $_REQUEST['nz_gift_card'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $box && 'box' === nozar_child_addon_type( wc_get_product( $box ) ) ) {
		$want[] = $box;
	}
	if ( $card && 'card' === nozar_child_addon_type( wc_get_product( $card ) ) ) {
		$want[] = $card;
	}
	if ( ! $want || in_array( (int) $product_id, $want, true ) ) {
		return;
	}
	$in = array_map( 'intval', wp_list_pluck( WC()->cart->get_cart(), 'product_id' ) );
	$busy = true;
	foreach ( $want as $id ) {
		$p = wc_get_product( $id );
		if ( ! in_array( $id, $in, true ) && $p && $p->is_purchasable() && $p->is_in_stock() ) {
			WC()->cart->add_to_cart( $id, 1 );
		}
	}
	$busy = false;
}, 10, 2 );

add_action( 'woocommerce_after_add_to_cart_form', function () {
	if ( ! nozar_child_is_kids_product() ) {
		return;
	}
	echo '<details class="nz-kd-size"><summary>راهنمای سایز کودک</summary><table><thead><tr><th>سن</th><th>دستبند (دور مچ)</th><th>زنجیر گردنبند</th></tr></thead><tbody>'
		. '<tr><td>نوزاد</td><td>—</td><td>سنجاق سینه پیشنهاد می‌شود</td></tr>'
		. '<tr><td>۱ تا ۳ سال</td><td>۱۱ تا ۱۲ سانت</td><td>۳۰ سانت</td></tr>'
		. '<tr><td>۴ تا ۷ سال</td><td>۱۳ تا ۱۴ سانت</td><td>۳۵ سانت</td></tr>'
		. '<tr><td>۸ تا ۱۲ سال</td><td>۱۵ تا ۱۶ سانت</td><td>۴۰ سانت</td></tr>'
		. '</tbody></table><p>اندازه‌ها تقریبی‌اند؛ دور مچ کودک را با متر نواری بگیرید و یک سانت اضافه کنید.</p></details>';
} );
