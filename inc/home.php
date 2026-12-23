<?php
/**
 * Nozar Child: home page sections (0.17.1).
 *
 *   [nz_home_hero]      framed slider, slides edited in wp-admin («اسلایدهای صفحه اصلی», place: بنر اول)
 *   [nz_home_trust]     small card slider, same editor (place: کارت‌های اعتماد)
 *   [nz_home_cats]      all product categories: a tab per top-level category, a card per child
 *   [nz_home_products]  product cards with search, sort and type tabs (REST: nozar/v1/products)
 *
 * No pricing logic: prices are WooCommerce's get_price(), which Gold Engine fills with the live price.
 */
defined( 'ABSPATH' ) || exit;

const NZ_HOME_PER_PAGE = 6;

/* =============================== slides: storage and editor =============================== */

add_action( 'init', function () {
	register_post_type( 'nz_slide', array(
		'labels'              => array(
			'name'               => 'اسلایدهای صفحه اصلی',
			'singular_name'      => 'اسلاید',
			'add_new'            => 'افزودن اسلاید',
			'add_new_item'       => 'افزودن اسلاید',
			'edit_item'          => 'ویرایش اسلاید',
			'new_item'           => 'اسلاید تازه',
			'search_items'       => 'جست‌وجوی اسلاید',
			'not_found'          => 'اسلایدی نیست.',
			'not_found_in_trash' => 'اسلایدی در زباله‌دان نیست.',
			'all_items'          => 'اسلایدهای صفحه اصلی',
			'featured_image'     => 'عکس اسلاید',
			'set_featured_image' => 'انتخاب عکس',
			'remove_featured_image' => 'حذف عکس',
			'use_featured_image' => 'استفاده به‌عنوان عکس اسلاید',
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'capability_type'     => 'page',
		'map_meta_cap'        => true,
		'menu_icon'           => 'dashicons-images-alt2',
		'menu_position'       => 21,
		'supports'            => array( 'title', 'thumbnail', 'page-attributes' ),
	) );
} );

function nozar_child_slide_places() {
	return array( 'hero' => 'بنر اول صفحه', 'trust' => 'کارت‌های اعتماد (زیر بنر)' );
}
function nozar_child_slide_icons() {
	return array(
		'invoice' => array( 'فاکتور', '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>' ),
		'shield'  => array( 'ضمانت', '<path d="M12 3l7 3v5c0 5-3 8-7 10-4-2-7-5-7-10V6z"/><path d="M9 12l2 2 4-4"/>' ),
		'scale'   => array( 'ترازو', '<path d="M12 4v16M8 20h8M5 7h14M5 7l-3 7h6zM19 7l-3 7h6z"/>' ),
		'truck'   => array( 'ارسال', '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="17.500" r="1.800"/><circle cx="17" cy="17.500" r="1.800"/>' ),
		'gift'    => array( 'هدیه', '<path d="M4 11h16v9H4zM3 7h18v4H3zM12 7v13M12 7c-2-4-6-4-6-1.500S9 7 12 7zM12 7c2-4 6-4 6-1.500S15 7 12 7z"/>' ),
		'ring'    => array( 'انگشتر', '<circle cx="12" cy="15" r="6"/><path d="M9 4h6l2 2.500-5 3-5-3z"/>' ),
	);
}
function nozar_child_svg( $paths, $class ) {
	return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.500" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
}

add_action( 'add_meta_boxes_nz_slide', function () {
	add_meta_box( 'nz-slide', 'متن و لینک اسلاید', function ( $post ) {
		$v = function ( $k ) use ( $post ) {
			return (string) get_post_meta( $post->ID, '_nz_slide_' . $k, true );
		};
		wp_nonce_field( 'nz_slide_save', 'nz_slide_nonce' );
		$row = function ( $label, $html, $help = '' ) {
			echo '<p><label style="display:block;font-weight:600;margin-bottom:4px">' . esc_html( $label ) . $html . '</label>' . ( $help ? '<span class="description">' . esc_html( $help ) . '</span>' : '' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		};
		$text = function ( $k, $dir = 'rtl' ) use ( $v ) {
			return '<input type="text" class="widefat" dir="' . $dir . '" style="font-weight:400" name="nz_slide[' . $k . ']" value="' . esc_attr( $v( $k ) ) . '">';
		};
		$select = function ( $k, $options, $current ) {
			$h = '<select name="nz_slide[' . $k . ']" style="display:block">';
			foreach ( $options as $key => $label ) {
				$h .= '<option value="' . esc_attr( $key ) . '"' . selected( $current, $key, false ) . '>' . esc_html( $label ) . '</option>';
			}
			return $h . '</select>';
		};
		echo '<p>تیتر اسلاید همان عنوان بالای همین صفحه است. عکس را از کادر «عکس اسلاید» و ترتیب را از کادر «ویژگی‌ها» (ترتیب) تنظیم کنید؛ عدد کوچک‌تر، جلوتر.</p>';
		$row( 'جای نمایش', $select( 'place', nozar_child_slide_places(), $v( 'place' ) ? $v( 'place' ) : 'hero' ) );
		$row( 'نوشته‌ی کوچک بالای تیتر', $text( 'eyebrow' ), 'فقط برای بنر اول؛ می‌تواند خالی بماند.' );
		$row( 'توضیح', '<textarea class="widefat" rows="3" style="font-weight:400" name="nz_slide[text]">' . esc_textarea( $v( 'text' ) ) . '</textarea>', 'برای بنر یک جمله‌ی کوتاه بهتر است.' );
		$row( 'متن دکمه', $text( 'button' ) );
		$row( 'لینک دکمه', $text( 'link', 'ltr' ), 'مثلاً /shop/ یا آدرس کامل یک محصول. بدون لینک، دکمه نشان داده نمی‌شود.' );
		$row( 'آیکون', $select( 'icon', array( '' => 'بدون آیکون' ) + wp_list_pluck( nozar_child_slide_icons(), 0 ), $v( 'icon' ) ), 'فقط برای کارت‌های اعتماد.' );
	}, 'nz_slide', 'normal', 'high' );
} );

add_action( 'save_post_nz_slide', function ( $id ) {
	if ( ! isset( $_POST['nz_slide_nonce'], $_POST['nz_slide'] ) || ! is_array( $_POST['nz_slide'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nz_slide_nonce'] ), 'nz_slide_save' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_autosave( $id ) ) {
		return;
	}
	nozar_child_slide_save( $id, wp_unslash( $_POST['nz_slide'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field below
} );
function nozar_child_slide_save( $id, $in ) {
	$get = function ( $k ) use ( $in ) {
		return isset( $in[ $k ] ) && is_string( $in[ $k ] ) ? trim( $in[ $k ] ) : '';
	};
	$data = array(
		'place'   => isset( nozar_child_slide_places()[ $get( 'place' ) ] ) ? $get( 'place' ) : 'hero',
		'eyebrow' => sanitize_text_field( $get( 'eyebrow' ) ),
		'text'    => sanitize_textarea_field( $get( 'text' ) ),
		'button'  => sanitize_text_field( $get( 'button' ) ),
		'link'    => esc_url_raw( $get( 'link' ) ),
		'icon'    => isset( nozar_child_slide_icons()[ $get( 'icon' ) ] ) ? $get( 'icon' ) : '',
	);
	foreach ( $data as $k => $v ) {
		update_post_meta( $id, '_nz_slide_' . $k, wp_slash( $v ) );
	}
}

/* List in wp-admin: picture, place, order. */
add_filter( 'manage_nz_slide_posts_columns', function ( $c ) {
	return array( 'cb' => $c['cb'], 'nz_img' => 'عکس', 'title' => 'تیتر', 'nz_place' => 'جای نمایش', 'nz_order' => 'ترتیب' );
} );
add_action( 'manage_nz_slide_posts_custom_column', function ( $col, $id ) {
	if ( 'nz_img' === $col ) {
		echo get_the_post_thumbnail( $id, array( 60, 60 ) );
	} elseif ( 'nz_place' === $col ) {
		$p = get_post_meta( $id, '_nz_slide_place', true );
		echo esc_html( nozar_child_slide_places()[ $p ? $p : 'hero' ] ?? '' );
	} elseif ( 'nz_order' === $col ) {
		echo (int) get_post_field( 'menu_order', $id );
	}
}, 10, 2 );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'nz_slide' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'ASC' ) );
	}
} );

/** First run only: starting slides, so the owner edits instead of beginning from an empty list. */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || ! current_user_can( 'edit_pages' ) || get_option( 'nz_slides_seeded' ) || ! function_exists( 'wc_get_product_id_by_sku' ) || ! add_option( 'nz_slides_seeded', time(), '', false ) ) {
		return;
	}
	$calc  = function_exists( 'nozar_child_gold_page_url' ) ? nozar_child_gold_page_url( 'nz_gold_calc' ) : '';
	$seeds = array(
		array( 'هر قطعه، با قیمتی که می‌بینید', 'NZ-000007', array( 'place' => 'hero', 'eyebrow' => 'طلای ۱۸ عیار', 'text' => 'ارزش طلا، اجرت، سود و مالیات، جدا و روشن.', 'button' => 'دیدن مجموعه', 'link' => '/shop/' ) ),
		array( 'قبل از خرید، روی خودتان ببینید', 'NZ-000006', array( 'place' => 'hero', 'eyebrow' => 'پرو مجازی', 'text' => 'با یک عکس از خودتان.', 'button' => 'امتحان کنید', 'link' => '/?page_id=208' ) ),
		array( 'قیمت نهایی را خودتان حساب کنید', 'NZ-000005', array( 'place' => 'hero', 'eyebrow' => 'محاسبه‌گر قیمت', 'text' => 'با نرخ امروز طلا، وزن و اجرت دلخواه.', 'button' => 'محاسبه‌ی قیمت', 'link' => $calc ? $calc : '/shop/' ) ),
		array( 'فاکتور رسمی', '', array( 'place' => 'trust', 'icon' => 'invoice', 'text' => 'برای هر خرید فاکتور رسمی می‌گیرید.' ) ),
		array( 'ضمانت اصالت', '', array( 'place' => 'trust', 'icon' => 'shield', 'text' => 'عیار و وزن هر قطعه همان است که در صفحه‌ی محصول نوشته‌ایم.' ) ),
		array( 'قیمت شفاف', '', array( 'place' => 'trust', 'icon' => 'scale', 'text' => 'ارزش طلا، اجرت، سود و مالیات در صفحه‌ی هر محصول جدا آمده است.', 'button' => 'محاسبه‌ی قیمت', 'link' => $calc ) ),
		array( 'ارسال بیمه‌شده', '', array( 'place' => 'trust', 'icon' => 'truck', 'text' => 'سفارش شما با بیمه ارسال می‌شود.' ) ),
	);
	foreach ( $seeds as $i => $s ) {
		$id = wp_insert_post( array( 'post_type' => 'nz_slide', 'post_status' => 'publish', 'post_title' => $s[0], 'menu_order' => $i + 1 ) );
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		nozar_child_slide_save( $id, $s[2] );
		$pid = $s[1] ? wc_get_product_id_by_sku( $s[1] ) : 0;
		if ( $pid && get_post_thumbnail_id( $pid ) ) {
			set_post_thumbnail( $id, get_post_thumbnail_id( $pid ) );
		}
	}
} );

function nozar_child_slides( $place ) {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'nz_slide', 'post_status' => 'publish', 'posts_per_page' => 24, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'ASC' ), 'meta_key' => '_nz_slide_place', 'meta_value' => $place, 'no_found_rows' => true ) ) as $p ) {
		$s = array( 'id' => $p->ID, 'title' => get_the_title( $p ) );
		foreach ( array( 'eyebrow', 'text', 'button', 'link', 'icon' ) as $k ) {
			$s[ $k ] = (string) get_post_meta( $p->ID, '_nz_slide_' . $k, true );
		}
		$out[] = $s;
	}
	return $out;
}

/* =============================== sections =============================== */

/** Pages that carry one of these shortcodes load the assets. */
function nozar_child_has_home_sections() {
	$post = is_singular() ? get_post() : null;
	return $post && false !== strpos( $post->post_content, '[nz_home_' );
}
add_action( 'wp_enqueue_scripts', function () {
	if ( ! nozar_child_has_home_sections() ) {
		return;
	}
	$dir = get_stylesheet_directory();
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style( 'nozar-child-home', $uri . '/assets/nozar-home.css', array( 'nozar-child' ), filemtime( $dir . '/assets/nozar-home.css' ) );
	wp_enqueue_script( 'nozar-child-home', $uri . '/assets/nozar-home.js', array(), filemtime( $dir . '/assets/nozar-home.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	if ( wp_script_is( 'wc-add-to-cart', 'registered' ) ) {
		wp_enqueue_script( 'wc-add-to-cart' );
	}
}, 1001 );

/** wpautop must not put <p>/<br> between the elements. */
function nozar_child_oneline( $html ) {
	return preg_replace( '/>\s*\n\s*</', '><', trim( $html ) );
}

add_shortcode( 'nz_home_hero', function () {
	$slides = nozar_child_slides( 'hero' );
	if ( ! $slides ) {
		return '';
	}
	$h = '<section class="nz-n-hero" data-slider aria-roledescription="carousel" aria-label="پیشنهادهای نوزر"><div class="nz-n-track" tabindex="0">';
	foreach ( $slides as $i => $s ) {
		$tag = 0 === $i ? 'h1' : 'h2';
		$img = get_the_post_thumbnail( $s['id'], 'large', array( 'alt' => '', 'sizes' => '(min-width:1025px) 640px, 100vw', 'loading' => 0 === $i ? 'eager' : 'lazy', 'fetchpriority' => 0 === $i ? 'high' : 'auto' ) );
		$h  .= '<article class="nz-n-slide' . ( $img ? '' : ' is-plain' ) . '">' . $img . '<div class="nz-n-slide__t">'
			. ( $s['eyebrow'] ? '<p class="nz-n-eyebrow">' . esc_html( $s['eyebrow'] ) . '</p>' : '' )
			. '<' . $tag . '>' . esc_html( $s['title'] ) . '</' . $tag . '>'
			. ( $s['text'] ? '<p class="nz-n-text">' . esc_html( $s['text'] ) . '</p>' : '' )
			. ( $s['link'] && $s['button'] ? '<a class="nz-n-btn" href="' . esc_url( $s['link'] ) . '">' . esc_html( $s['button'] ) . '</a>' : '' )
			. '</div></article>';
	}
	return $h . '</div></section>';
} );

add_shortcode( 'nz_home_trust', function () {
	$slides = nozar_child_slides( 'trust' );
	if ( ! $slides ) {
		return '';
	}
	$icons = nozar_child_slide_icons();
	$h     = '<section class="nz-n-trust" data-slider aria-label="چرا نوزر"><div class="nz-n-track" tabindex="0">';
	foreach ( $slides as $s ) {
		$h .= '<article>' . ( isset( $icons[ $s['icon'] ] ) ? nozar_child_svg( $icons[ $s['icon'] ][1], 'nz-n-ico' ) : '' )
			. '<div><h2>' . esc_html( $s['title'] ) . '</h2>' . ( $s['text'] ? '<p>' . esc_html( $s['text'] ) . '</p>' : '' )
			. ( $s['link'] && $s['button'] ? '<a href="' . esc_url( $s['link'] ) . '">' . esc_html( $s['button'] ) . '</a>' : '' ) . '</div></article>';
	}
	return $h . '</div></section>';
} );

/** Drawn pictures for categories without a photo, chosen by a word in the name. */
function nozar_child_cat_drawing( $name ) {
	$map = array(
		'انگشتر'  => '<circle cx="24" cy="29" r="12"/><path d="M18 8h12l4 5-10 6-10-6zM18 8l6 11 6-11M14 13h20"/>',
		'گوشواره' => '<path d="M16 8a4 4 0 0 1 0 8M32 8a4 4 0 0 1 0 8M16 16v5M32 16v5"/><path d="M16 21c-4 6-6 9-6 12a6 6 0 0 0 12 0c0-3-2-6-6-12zM32 21c-4 6-6 9-6 12a6 6 0 0 0 12 0c0-3-2-6-6-12z"/>',
		'آویز'    => '<path d="M10 6c2 9 7 13 14 14 7-1 12-5 14-14"/><circle cx="24" cy="22.500" r="2.500"/><path d="M24 25l8 8-8 9-8-9z"/>',
		'گردنبند' => '<path d="M8 7c0 16 7 24 16 24S40 23 40 7"/><circle cx="24" cy="36" r="5"/>',
		'النگو'   => '<ellipse cx="24" cy="24" rx="17" ry="13"/><ellipse cx="24" cy="24" rx="13" ry="9"/>',
		'دستبند'  => '<ellipse cx="24" cy="24" rx="17" ry="12" stroke-dasharray="5 3.500"/><circle cx="24" cy="36" r="4"/>',
		'پابند'   => '<path d="M7 18c4 9 10 13 17 13s13-4 17-13"/><path d="M16 29v5M24 31v6M32 29v5"/><circle cx="16" cy="36" r="2"/><circle cx="24" cy="39" r="2"/><circle cx="32" cy="36" r="2"/>',
		'ساعت'    => '<circle cx="24" cy="24" r="9"/><path d="M24 19v5l3 2M20 15l1-9h6l1 9M20 33l1 9h6l1-9"/>',
		'نوزاد'   => '<path d="M8 14l30 20M38 34a4 4 0 1 0-3-5M8 14a3 3 0 1 0 3-3"/><path d="M24 24l-4 9M31 28l-3 8"/><circle cx="19" cy="35.500" r="2.500"/><circle cx="27" cy="38.500" r="2.500"/>',
	);
	foreach ( $map as $word => $paths ) {
		if ( false !== mb_strpos( $name, $word ) ) {
			return $paths;
		}
	}
	return '<path d="M24 38S9 29 9 18.500A7.500 7.500 0 0 1 24 16a7.500 7.500 0 0 1 15 2.500C39 29 24 38 24 38z"/>';
}

/** Category name without what the tab already says: «انگشتر طلا زنانه» in «طلا زنانه» becomes «انگشتر». */
function nozar_child_cat_short( $name, $parent = '' ) {
	$s = $parent ? trim( str_replace( $parent, '', $name ) ) : $name;
	$s = trim( preg_replace( '/^طلا\s+/u', '', $s ) );
	return '' === $s ? $name : $s;
}

/** Photo of a category: its own thumbnail, else the newest in-stock product inside it, else ''. */
function nozar_child_cat_photo( $term ) {
	$own = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $own ) {
		return wp_get_attachment_image( $own, 'woocommerce_thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) );
	}
	if ( ! $term->count ) {
		return '';
	}
	$ids = get_posts( array(
		'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => true,
		'tax_query'  => array( array( 'taxonomy' => 'product_cat', 'terms' => $term->term_id ) ),
		'meta_query' => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ), array( 'key' => '_stock_status', 'value' => 'instock' ) ),
	) );
	return $ids ? get_the_post_thumbnail( $ids[0], 'woocommerce_thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ) : '';
}

add_shortcode( 'nz_home_cats', function () {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return '';
	}
	$tops = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
	if ( is_wp_error( $tops ) || ! $tops ) {
		return '';
	}
	// Same order as the shop's own category order; tops without children go last.
	$groups = array();
	foreach ( $tops as $t ) {
		$kids = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $t->term_id, 'hide_empty' => false ) );
		$kids = is_wp_error( $kids ) ? array() : $kids;
		$full = $empty = array();
		foreach ( $kids as $k ) {
			// Counts of a parent term do not include its children in every setup, so check the whole branch.
			$n = (int) $k->count;
			foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'child_of' => $k->term_id, 'hide_empty' => false ) ) as $c ) {
				$n += (int) $c->count;
			}
			$k->count = $n;
			if ( $n ) {
				$full[] = $k;
			} else {
				$empty[] = $k;
			}
		}
		$groups[] = array( $t, array_merge( $full, $empty ) );
	}
	usort( $groups, function ( $a, $b ) {
		return ( $a[1] ? 0 : 1 ) - ( $b[1] ? 0 : 1 );
	} );

	$tabs = $panels = '';
	foreach ( $groups as $i => $g ) {
		list( $t, $kids ) = $g;
		$on    = 0 === $i;
		$tabs .= '<button type="button" role="tab" id="nz-ct-' . $t->term_id . '" aria-controls="nz-cp-' . $t->term_id . '" aria-selected="' . ( $on ? 'true' : 'false' ) . '"' . ( $on ? '' : ' tabindex="-1"' ) . '>' . esc_html( nozar_child_cat_short( $t->name ) ) . '</button>';
		$cards = '';
		// Women's landing panel: five category shortcuts + one link to the complete archive.
		// Resolve by category name, not IDs, so catalog ordering and migrations do not change the selection.
		$is_women = 'زنانه' === nozar_child_cat_short( $t->name );
		$visible = $kids ? $kids : array( $t );
		if ( $is_women && $kids ) {
			$visible = array();
			foreach ( array( 'انگشتر', 'دستبند', 'گردنبند', 'گوشواره', 'آویز گردنبند و پلاک' ) as $label ) {
				foreach ( $kids as $k ) {
					if ( $label === nozar_child_cat_short( $k->name, $t->name ) ) {
						$visible[] = $k;
						break;
					}
				}
			}
		}
		foreach ( $visible as $k ) {
			$photo = nozar_child_cat_photo( $k );
			$cards .= '<a class="nz-n-cat' . ( $photo ? '' : ' is-drawn' ) . '" href="' . esc_url( get_term_link( $k ) ) . '"><span class="nz-n-cat__p">'
				. ( $photo ? $photo : '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.300" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . nozar_child_cat_drawing( $k->name ) . '</svg>' )
				. '</span><b>' . esc_html( nozar_child_cat_short( $k->name, $t->name ) ) . '</b>'
				. ( $k->count ? '' : '<small>به‌زودی</small>' ) . '</a>';
		}
		if ( $is_women && $kids ) {
			$cards .= '<a class="nz-n-cat nz-n-cat--more" href="' . esc_url( get_term_link( $t ) ) . '" aria-label="مشاهده همه دسته‌بندی‌های طلای زنانه"><span class="nz-n-cat__p" aria-hidden="true"><span class="nz-n-more-dots">•••</span></span><b>بیشتر</b></a>';
		}
		$panels .= '<div role="tabpanel" id="nz-cp-' . $t->term_id . '" aria-labelledby="nz-ct-' . $t->term_id . '"' . ( $on ? '' : ' hidden' ) . '><div class="nz-n-cats' . ( $kids ? '' : ' is-single' ) . '">' . $cards . '</div>'
			. ( $kids && ! $is_women ? '<a class="nz-n-all" href="' . esc_url( get_term_link( $t ) ) . '">همه‌ی ' . esc_html( $t->name ) . '</a>' : '' ) . '</div>';
	}
	return '<section class="nz-n-sec nz-n-catsec"><h2>دسته‌بندی‌ها</h2><div class="nz-n-tabs" role="tablist" aria-label="دسته‌ها" data-tabs>' . $tabs . '</div>' . $panels . '</section>';
} );

/* =============================== products =============================== */

function nozar_child_product_types() {
	return array( 'ring' => 'انگشتر', 'necklace' => 'گردنبند', 'bracelet' => 'دستبند', 'earring' => 'گوشواره', 'bangle' => 'النگو', 'pendant' => 'آویز', 'anklet' => 'پابند' );
}
function nozar_child_product_sorts() {
	return array( 'pick' => 'پیشنهاد نوزر', 'cheap' => 'ارزان‌ترین', 'dear' => 'گران‌ترین', 'light' => 'سبک‌ترین وزن', 'new' => 'تازه‌ترین' );
}
/** Category ids whose name contains the type word. */
function nozar_child_type_terms( $type ) {
	$types = nozar_child_product_types();
	if ( ! isset( $types[ $type ] ) ) {
		return array();
	}
	$ids = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'ids', 'name__like' => $types[ $type ] ) );
	return is_wp_error( $ids ) ? array() : array_map( 'intval', $ids );
}

/** Ordered ids of the visible, in-stock gold products for one search / type / sort. */
function nozar_child_home_product_ids( $q = '', $type = '', $sort = 'pick' ) {
	if ( ! function_exists( 'wc_get_product' ) || ! class_exists( 'WC_Data_Store' ) ) {
		return array();
	}
	$args = array(
		'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 300, 'fields' => 'ids', 'no_found_rows' => true, 'orderby' => 'date', 'order' => 'DESC',
		'meta_query' => array(
			array( 'key' => '_nozar_weight', 'value' => 0, 'compare' => '>', 'type' => 'DECIMAL(10,3)' ),
			array( 'key' => '_stock_status', 'value' => 'instock' ),
		),
		'tax_query'  => array( array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => '' !== $q ? 'exclude-from-search' : 'exclude-from-catalog', 'operator' => 'NOT IN' ) ),
	);
	if ( $type ) {
		$terms = nozar_child_type_terms( $type );
		if ( ! $terms ) {
			return array();
		}
		$args['tax_query'][] = array( 'taxonomy' => 'product_cat', 'terms' => $terms );
	}
	if ( '' !== $q ) {
		// WooCommerce's own search: name, descriptions and SKU.
		$found = array_filter( array_map( 'intval', WC_Data_Store::load( 'product' )->search_products( $q, '', false, false, 300 ) ) );
		if ( ! $found ) {
			return array();
		}
		$args['post__in'] = $found;
	}
	$ids = array_map( 'intval', get_posts( $args ) );
	if ( 'pick' === $sort ) {
		$star = array_values( array_intersect( $ids, array_map( 'intval', wc_get_featured_product_ids() ) ) );
		return array_merge( $star, array_values( array_diff( $ids, $star ) ) );
	}
	if ( 'new' === $sort ) {
		return $ids;
	}
	$key = array();
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		$key[ $id ] = 'light' === $sort ? (float) get_post_meta( $id, '_nozar_weight', true ) : ( $p ? (float) $p->get_price() : 0.0 );
	}
	usort( $ids, function ( $a, $b ) use ( $key, $sort ) {
		return 'dear' === $sort ? $key[ $b ] <=> $key[ $a ] : $key[ $a ] <=> $key[ $b ];
	} );
	return $ids;
}

function nozar_child_home_card( $id ) {
	$p = wc_get_product( $id );
	if ( ! $p ) {
		return '';
	}
	$num    = function ( $n, $d ) {
		return nozar_child_fa_digits( rtrim( rtrim( number_format( (float) $n, $d, '.', '' ), '0' ), '.' ) );
	};
	$facts  = array();
	$terms = wp_get_post_terms( $id, 'product_cat', array( 'fields' => 'names' ) );
	$cats   = is_wp_error( $terms ) ? '' : implode( ' ', $terms );
	foreach ( nozar_child_product_types() as $word ) {
		if ( false !== mb_strpos( $cats, $word ) ) {
			$facts[] = $word;
			break;
		}
	}
	$facts[] = 'وزن ' . $num( $p->get_meta( '_nozar_weight' ), 3 ) . ' گرم';
	$making  = $p->get_meta( '_nozar_making_percent' );
	if ( '' !== $making && null !== $making ) {
		$facts[] = 'اجرت ' . $num( $making, 2 ) . '٪';
	}
	$price = (float) $p->get_price();
	$url   = esc_url( $p->get_permalink() );
	$can   = $price > 0 && $p->is_purchasable() && $p->is_in_stock() && $p->is_type( 'simple' );
	return '<li class="nz-n-card"><a class="nz-n-card__p" href="' . $url . '" tabindex="-1" aria-hidden="true">' . $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(min-width:1025px) 25vw, (min-width:768px) 30vw, 40vw' ) ) . '</a>'
		. '<div class="nz-n-card__b"><p class="nz-n-facts"><span>' . implode( '</span><span>', array_map( 'esc_html', $facts ) ) . '</span></p>'
		. '<h3><a href="' . $url . '">' . esc_html( $p->get_name() ) . '</a></h3><p class="nz-n-state">' . ( $p->is_featured() ? 'منتخب نوزر' : 'موجود' ) . '</p>'
		. '<div class="nz-n-buy"><p>' . ( $price > 0 ? '<small>قیمت نهایی با مالیات</small><strong>' . esc_html( nozar_child_fa_digits( number_format( $price, 0, '.', '٬' ) ) ) . '</strong> <span>تومان</span>' : '<small>قیمت لحظه‌ای فعلاً در دسترس نیست</small>' ) . '</p>'
		. ( $can ? '<a class="nz-n-add add_to_cart_button ajax_add_to_cart product_type_simple" href="' . esc_url( $p->add_to_cart_url() ) . '" data-quantity="1" data-product_id="' . (int) $id . '" data-product_sku="' . esc_attr( $p->get_sku() ) . '" rel="nofollow" aria-label="' . esc_attr( 'افزودن ' . $p->get_name() . ' به سبد خرید' ) . '">افزودن</a>' : '' )
		. '</div></div></li>';
}

function nozar_child_home_products_page( $q, $type, $sort, $page ) {
	$ids  = nozar_child_home_product_ids( $q, $type, $sort );
	$html = '';
	foreach ( array_slice( $ids, ( $page - 1 ) * NZ_HOME_PER_PAGE, NZ_HOME_PER_PAGE ) as $id ) {
		$html .= nozar_child_home_card( $id );
	}
	return array( 'html' => $html, 'total' => count( $ids ), 'more' => count( $ids ) > $page * NZ_HOME_PER_PAGE );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'nozar/v1', '/products', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array(
			'q'    => array( 'type' => 'string', 'default' => '' ),
			'type' => array( 'type' => 'string', 'default' => '', 'enum' => array_merge( array( '' ), array_keys( nozar_child_product_types() ) ) ),
			'sort' => array( 'type' => 'string', 'default' => 'pick', 'enum' => array_keys( nozar_child_product_sorts() ) ),
			'page' => array( 'type' => 'integer', 'default' => 1, 'minimum' => 1, 'maximum' => 50 ),
		),
		'callback'            => function ( $r ) {
			// Arabic ye/kaf typed on some keyboards must find the Persian names.
			$q   = strtr( mb_substr( sanitize_text_field( $r['q'] ), 0, 60 ), array( 'ي' => 'ی', 'ك' => 'ک' ) );
			$res = rest_ensure_response( nozar_child_home_products_page( $q, $r['type'], $r['sort'], (int) $r['page'] ) );
			$res->header( 'Cache-Control', 'no-store, max-age=0' );
			return $res;
		},
	) );
} );

add_shortcode( 'nz_home_products', function ( $atts ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return '';
	}
	$a     = shortcode_atts( array( 'title' => 'محصولات منتخب گالری' ), $atts, 'nz_home_products' );
	$first = nozar_child_home_products_page( '', '', 'pick', 1 );
	if ( ! $first['total'] ) {
		return '';
	}
	// The live rate is already in the global header; keep only the actual product price here.
	$tabs = '<button type="button" data-type="" aria-pressed="true">همه</button>';
	foreach ( nozar_child_product_types() as $key => $label ) {
		if ( nozar_child_home_product_ids( '', $key, 'new' ) ) {
			$tabs .= '<button type="button" data-type="' . $key . '" aria-pressed="false">' . $label . '</button>';
		}
	}
	$opts = '';
	foreach ( nozar_child_product_sorts() as $key => $label ) {
		$opts .= '<option value="' . $key . '">' . $label . '</option>';
	}
	return '<section class="nz-n-sec nz-n-products" data-api="' . esc_url( rest_url( 'nozar/v1/products' ) ) . '">'
		. '<h2>' . esc_html( $a['title'] ) . '</h2>'
		. '<form class="nz-n-tools" role="search"><label class="nz-n-search"><span class="screen-reader-text">جست‌وجوی محصول</span>' . nozar_child_svg( '<circle cx="11" cy="11" r="6.500"/><path d="M16 16l4 4"/>', 'nz-n-si' ) . '<input type="search" id="nz-n-q" placeholder="جست‌وجوی نام یا کد محصول" autocomplete="off" maxlength="60" enterkeyhint="search"></label>'
		. '<label class="nz-n-sort"><span class="screen-reader-text">مرتب‌سازی</span><select id="nz-n-sort">' . $opts . '</select></label></form>'
		. '<div class="nz-n-tabs" role="group" aria-label="نوع محصول">' . $tabs . '</div><p class="nz-n-status" role="status"></p>'
		. '<ul class="nz-n-grid" tabindex="0" aria-label="محصولات قابل پیمایش افقی">' . $first['html'] . '</ul>'
		. '<p class="nz-n-foot"><button type="button" class="nz-n-morebtn"' . ( $first['more'] ? '' : ' hidden' ) . '>محصولات بیشتر</button></p></section>';
} );
