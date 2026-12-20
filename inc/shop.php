<?php
/**
 * Nozar Child: shop and category pages (display + filtering only).
 * No pricing logic. Price sort and price filter are deliberately not offered: Gold Engine prices are
 * computed live, WooCommerce sorts on stored lookup prices and the two disagree (see DECISIONS.md).
 */
defined( 'ABSPATH' ) || exit;

/** Shop, product category/tag pages. */
function nozar_child_is_archive() {
	return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
}

/** Term object when on a category page, else null. */
function nozar_child_archive_term() {
	return is_product_category() ? get_queried_object() : null;
}

/** Clean URL of the current archive (no filters, sort or page). */
function nozar_child_archive_url() {
	$term = nozar_child_archive_term();
	if ( $term instanceof WP_Term ) {
		$l = get_term_link( $term );
		return is_wp_error( $l ) ? wc_get_page_permalink( 'shop' ) : $l;
	}
	return wc_get_page_permalink( 'shop' );
}

/** Subcategories (with products) of the current category. */
function nozar_child_archive_children() {
	$term = nozar_child_archive_term();
	if ( ! $term ) {
		return array();
	}
	$kids = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $term->term_id, 'hide_empty' => true, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	return is_wp_error( $kids ) ? array() : $kids;
}

/** Active filter values, sanitised. */
function nozar_child_active_filters() {
	$f = array( 'wmin' => '', 'wmax' => '', 'karat' => array() );
	if ( isset( $_GET['nz_wmin'] ) && is_numeric( wp_unslash( $_GET['nz_wmin'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$f['wmin'] = (float) wp_unslash( $_GET['nz_wmin'] ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	if ( isset( $_GET['nz_wmax'] ) && is_numeric( wp_unslash( $_GET['nz_wmax'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$f['wmax'] = (float) wp_unslash( $_GET['nz_wmax'] ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	if ( ! empty( $_GET['nz_karat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$f['karat'] = array_values( array_filter( array_map( 'absint', (array) wp_unslash( $_GET['nz_karat'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	return $f;
}

/** Distinct عیار values stored by Gold Engine (read only). The filter is offered only when there is a choice. */
function nozar_child_karat_values() {
	global $wpdb;
	$vals = $wpdb->get_col( "SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_nozar_karat' AND p.post_type = 'product' AND p.post_status = 'publish' AND pm.meta_value <> ''" ); // phpcs:ignore WordPress.DB
	$vals = array_values( array_unique( array_filter( array_map( 'absint', (array) $vals ) ) ) );
	sort( $vals );
	return $vals;
}

/* ---- Query: weight range + عیار on the main product query ---- */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! ( $q->is_post_type_archive( 'product' ) || $q->is_tax( array( 'product_cat', 'product_tag' ) ) ) ) {
		return;
	}
	$f    = nozar_child_active_filters();
	$meta = (array) $q->get( 'meta_query' );
	if ( '' !== $f['wmin'] ) {
		$meta[] = array( 'key' => '_weight', 'value' => $f['wmin'], 'compare' => '>=', 'type' => 'DECIMAL(10,3)' );
	}
	if ( '' !== $f['wmax'] ) {
		$meta[] = array( 'key' => '_weight', 'value' => $f['wmax'], 'compare' => '<=', 'type' => 'DECIMAL(10,3)' );
	}
	if ( $f['karat'] ) {
		$meta[] = array( 'key' => '_nozar_karat', 'value' => $f['karat'], 'compare' => 'IN', 'type' => 'NUMERIC' );
	}
	if ( $meta ) {
		$q->set( 'meta_query', $meta );
	}
} );

/* Price sort is wrong while prices are live: fall back to the default order if someone types the URL. */
add_filter( 'woocommerce_get_catalog_ordering_args', function ( $args ) {
	$ob = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( in_array( $ob, array( 'price', 'price-desc', 'rating' ), true ) ) {
		// WooCommerce has already hooked its lookup-table price/rating ordering; take it off again.
		$wcq = WC()->query;
		remove_filter( 'posts_clauses', array( $wcq, 'order_by_price_asc_post_clauses' ) );
		remove_filter( 'posts_clauses', array( $wcq, 'order_by_price_desc_post_clauses' ) );
		remove_filter( 'posts_clauses', array( $wcq, 'order_by_rating_post_clauses' ) );
		return array( 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'order' => 'ASC', 'meta_key' => '' );
	}
	return $args;
}, 20 );

/* ---- Body classes ---- */
add_filter( 'body_class', function ( $c ) {
	if ( nozar_child_is_archive() ) {
		$c[] = 'nz-archive';
		$c[] = nozar_child_archive_children() ? 'nz-archive--branch' : 'nz-archive--leaf';
	}
	return $c;
} );

/* ---- Description goes below the grid (collapsed); default top description off ---- */
add_action( 'wp', function () {
	if ( ! nozar_child_is_archive() ) {
		return;
	}
	remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
	remove_action( 'woocommerce_archive_description', 'woocommerce_product_archive_description', 10 );
	// Empty state replaced by ours.
	remove_action( 'woocommerce_no_products_found', 'wc_no_products_found', 10 );
} );

/* ---- Header block: count, subcategory tiles, tools ---- */
add_action( 'woocommerce_archive_description', function () {
	if ( ! nozar_child_is_archive() ) {
		return;
	}
	global $wp_query;
	$total = (int) $wp_query->found_posts;
	$term  = nozar_child_archive_term();
	$kids  = nozar_child_archive_children();
	$f     = nozar_child_active_filters();
	$ob    = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$ob    = in_array( $ob, array( 'date', 'popularity' ), true ) ? $ob : 'menu_order';
	$base  = nozar_child_archive_url();

	echo '<div class="nz-arch-head"><p class="nz-arch-count">' . esc_html( nozar_child_fa_digits( $total ) ) . ' محصول</p></div>';

	if ( $kids ) {
		echo '<ul class="nz-subcats">';
		foreach ( $kids as $k ) {
			$link = get_term_link( $k );
			if ( is_wp_error( $link ) ) {
				continue;
			}
			$tid = (int) get_term_meta( $k->term_id, 'thumbnail_id', true );
			$img = $tid ? wp_get_attachment_image( $tid, 'woocommerce_thumbnail', false, array( 'loading' => 'lazy', 'alt' => '' ) ) : '';
			echo '<li><a class="nz-subcat' . ( $img ? ' has-img' : '' ) . '" href="' . esc_url( $link ) . '">';
			if ( $img ) {
				echo '<span class="nz-subcat__img">' . $img . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '<span class="nz-subcat__name">' . esc_html( $k->name ) . '</span></a></li>';
		}
		echo '</ul>';
		echo '<h2 class="nz-arch-sub">همه‌ی محصولات ' . esc_html( $term->name ) . '</h2>';
	}

	// Active filter chips.
	$chips = array();
	$mk    = function ( $drop ) use ( $base, $ob ) {
		$args = array();
		foreach ( array( 'nz_wmin', 'nz_wmax' ) as $k ) {
			if ( $k !== $drop && isset( $_GET[ $k ] ) && '' !== $_GET[ $k ] ) { // phpcs:ignore WordPress.Security.NonceVerification
				$args[ $k ] = sanitize_text_field( wp_unslash( $_GET[ $k ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
			}
		}
		if ( 'nz_karat' !== $drop && ! empty( $_GET['nz_karat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$args['nz_karat'] = array_map( 'absint', (array) wp_unslash( $_GET['nz_karat'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( 'menu_order' !== $ob ) {
			$args['orderby'] = $ob;
		}
		return add_query_arg( $args, $base );
	};
	if ( '' !== $f['wmin'] ) {
		$chips[] = array( 'از ' . nozar_child_fa_digits( $f['wmin'] ) . ' گرم', $mk( 'nz_wmin' ) );
	}
	if ( '' !== $f['wmax'] ) {
		$chips[] = array( 'تا ' . nozar_child_fa_digits( $f['wmax'] ) . ' گرم', $mk( 'nz_wmax' ) );
	}
	if ( $f['karat'] ) {
		$chips[] = array( nozar_child_fa_digits( implode( '، ', $f['karat'] ) ) . ' عیار', $mk( 'nz_karat' ) );
	}

	$sorts  = array( 'menu_order' => 'پیش‌فرض', 'date' => 'جدیدترین', 'popularity' => 'محبوب‌ترین' );
	$karats = nozar_child_karat_values();
	$n_act  = count( $chips );

	echo '<div class="nz-tools" data-nz-tools><button type="button" class="nz-tools__btn" data-nz-open="sort"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 4v16M7 20l-3-3M7 20l3-3M17 20V4M17 4l-3 3M17 4l3 3"/></svg><span>مرتب‌سازی</span></button>';
	echo '<button type="button" class="nz-tools__btn" data-nz-open="filter"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg><span>فیلتر</span>' . ( $n_act ? '<b class="nz-tools__n">' . esc_html( nozar_child_fa_digits( $n_act ) ) . '</b>' : '' ) . '</button></div>';

	if ( $chips ) {
		echo '<div class="nz-chips">';
		foreach ( $chips as $c ) {
			echo '<a class="nz-chip" href="' . esc_url( $c[1] ) . '">' . esc_html( $c[0] ) . ' <span aria-hidden="true">×</span><span class="screen-reader-text">حذف</span></a>';
		}
		echo '<a class="nz-chip nz-chip--clear" href="' . esc_url( 'menu_order' !== $ob ? add_query_arg( 'orderby', $ob, $base ) : $base ) . '">پاک کردن همه</a></div>';
	}

	// Sheets (bottom sheets on mobile).
	echo '<div class="nz-sheet" id="nz-sheet-sort" role="dialog" aria-modal="true" aria-labelledby="nz-sheet-sort-t" hidden><div class="nz-sheet__panel"><div class="nz-sheet__head"><h2 id="nz-sheet-sort-t">مرتب‌سازی</h2><button type="button" class="nz-sheet__x" data-nz-close aria-label="بستن">×</button></div><ul class="nz-sort">';
	foreach ( $sorts as $key => $label ) {
		$args = array();
		foreach ( array( 'nz_wmin', 'nz_wmax' ) as $k ) {
			if ( isset( $_GET[ $k ] ) && '' !== $_GET[ $k ] ) { // phpcs:ignore WordPress.Security.NonceVerification
				$args[ $k ] = sanitize_text_field( wp_unslash( $_GET[ $k ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
			}
		}
		if ( $f['karat'] ) {
			$args['nz_karat'] = $f['karat'];
		}
		if ( 'menu_order' !== $key ) {
			$args['orderby'] = $key;
		}
		echo '<li><a href="' . esc_url( add_query_arg( $args, $base ) ) . '"' . ( $key === $ob ? ' class="is-on" aria-current="true"' : '' ) . '>' . esc_html( $label ) . '</a></li>';
	}
	echo '</ul></div></div>';

	echo '<div class="nz-sheet" id="nz-sheet-filter" role="dialog" aria-modal="true" aria-labelledby="nz-sheet-filter-t" hidden><div class="nz-sheet__panel"><div class="nz-sheet__head"><h2 id="nz-sheet-filter-t">فیلتر</h2><button type="button" class="nz-sheet__x" data-nz-close aria-label="بستن">×</button></div>';
	echo '<form class="nz-filter" method="get" action="' . esc_url( $base ) . '" data-nz-filter>';
	if ( 'menu_order' !== $ob ) {
		echo '<input type="hidden" name="orderby" value="' . esc_attr( $ob ) . '">';
	}
	echo '<fieldset><legend>وزن (گرم)</legend><div class="nz-filter__row"><label><span>از</span><input type="number" name="nz_wmin" inputmode="decimal" step="0.01" min="0" value="' . esc_attr( '' !== $f['wmin'] ? $f['wmin'] : '' ) . '"></label><label><span>تا</span><input type="number" name="nz_wmax" inputmode="decimal" step="0.01" min="0" value="' . esc_attr( '' !== $f['wmax'] ? $f['wmax'] : '' ) . '"></label></div></fieldset>';
	if ( count( $karats ) > 1 ) {
		echo '<fieldset><legend>عیار</legend><div class="nz-filter__opts">';
		foreach ( $karats as $k ) {
			echo '<label class="nz-opt"><input type="checkbox" name="nz_karat[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $f['karat'], true ), true, false ) . '><span>' . esc_html( nozar_child_fa_digits( $k ) ) . ' عیار</span></label>';
		}
		echo '</div></fieldset>';
	}
	echo '<div class="nz-filter__actions"><button type="submit" class="nz-btn-ink">نمایش نتایج</button><a class="nz-btn-line" href="' . esc_url( 'menu_order' !== $ob ? add_query_arg( 'orderby', $ob, $base ) : $base ) . '">پاک کردن</a></div></form></div></div>';
}, 5 );

/* ---- Empty state ---- */
add_action( 'woocommerce_no_products_found', function () {
	if ( ! nozar_child_is_archive() ) {
		return;
	}
	$f        = nozar_child_active_filters();
	$filtered = ( '' !== $f['wmin'] || '' !== $f['wmax'] || $f['karat'] );
	echo '<div class="nz-empty"><p class="nz-empty__t">' . ( $filtered ? 'محصولی با این فیلترها پیدا نشد.' : 'هنوز محصولی در این دسته نیست.' ) . '</p>';
	if ( $filtered ) {
		echo '<a class="nz-btn-ink" href="' . esc_url( nozar_child_archive_url() ) . '">حذف فیلترها</a>';
	} else {
		echo '<a class="nz-btn-ink" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">بازگشت به فروشگاه</a>';
	}
	echo '</div>';
}, 10 );

/* ---- Card: no category line; نوع labels stay from the existing spec line ---- */

/* ---- Long description below the grid, collapsed; headings demoted so only one H1 exists ---- */
add_action( 'woocommerce_after_main_content', function () {
	if ( ! nozar_child_is_archive() || ! is_product_taxonomy() ) {
		return;
	}
	$term = get_queried_object();
	if ( ! $term || ! trim( wp_strip_all_tags( $term->description ) ) ) {
		return;
	}
	$html = wc_format_content( wp_kses_post( $term->description ) );
	$html = preg_replace( '#<(/?)h1(\s|>)#i', '<$1h2$2', $html );
	echo '<section class="nz-cat-desc" data-nz-desc><div class="nz-cat-desc__body">' . $html . '</div><button type="button" class="nz-more-btn" data-nz-desc-btn hidden>ادامه‌ی توضیحات</button></section>'; // phpcs:ignore WordPress.Security.EscapeOutput
}, 5 );

/* ---- Canonical for archives: always the clean URL. Rank Math emits none on archives here; only add ours if nothing else did. ---- */
add_filter( 'rank_math/frontend/canonical', function ( $c ) {
	return nozar_child_is_archive() ? nozar_child_archive_url() : $c;
} );
add_action( 'wp_head', function () {
	if ( nozar_child_is_archive() ) {
		ob_start();
	}
}, 0 );
add_action( 'wp_head', function () {
	if ( ! nozar_child_is_archive() ) {
		return;
	}
	$head = ob_get_clean();
	echo $head; // phpcs:ignore WordPress.Security.EscapeOutput
	if ( false === stripos( $head, 'rel="canonical"' ) && false === stripos( $head, "rel='canonical'" ) ) {
		echo '<link rel="canonical" href="' . esc_url( nozar_child_archive_url() ) . '" />' . "\n";
	}
}, 9999 );

/* ---- Script ---- */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! nozar_child_is_archive() ) {
		return;
	}
	$file = get_stylesheet_directory() . '/assets/nozar-shop.js';
	wp_enqueue_script( 'nozar-child-shop', get_stylesheet_directory_uri() . '/assets/nozar-shop.js', array(), filemtime( $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}, 20 );
