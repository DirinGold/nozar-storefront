<?php
/**
 * Nozar Child: gift add-ons (gift boxes, greeting card).
 * Add-ons are ordinary, fixed-price WooCommerce products recognised by SKU:  NZ-BOX-*  (gift boxes)  and  NZ-CARD*  (greeting card).
 * They are forced to catalog-visibility «hidden», can not be opened directly, and are offered only on the cart page.
 * Nothing here touches Gold Engine pricing: add-ons are separate cart lines with their own price.
 */
defined( 'ABSPATH' ) || exit;

/** 'box' | 'card' | '' */
function nozar_child_addon_type( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	$sku = strtoupper( (string) $product->get_sku() );
	if ( 0 === strpos( $sku, 'NZ-CARD' ) ) {
		return 'card';
	}
	if ( 0 === strpos( $sku, 'NZ-BOX-' ) ) {
		return 'box';
	}
	return '';
}

/* Hidden from shop, search and related lists whenever such a product is saved. */
add_action( 'woocommerce_before_product_object_save', function ( $product ) {
	if ( nozar_child_addon_type( $product ) && 'hidden' !== $product->get_catalog_visibility() ) {
		$product->set_catalog_visibility( 'hidden' );
	}
} );

/* One card per order. */
add_filter( 'woocommerce_is_sold_individually', function ( $v, $product ) {
	return 'card' === nozar_child_addon_type( $product ) ? true : $v;
}, 10, 2 );

/* Direct URL of an add-on goes to the shop (and is not indexed). */
add_action( 'template_redirect', function () {
	if ( is_singular( 'product' ) && nozar_child_addon_type( wc_get_product( get_queried_object_id() ) ) ) {
		wp_safe_redirect( wc_get_page_permalink( 'shop' ), 302 );
		exit;
	}
} );

/** Published, purchasable add-ons for the cart page. */
function nozar_child_addons() {
	global $wpdb;
	$ids = $wpdb->get_col( "SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_sku' WHERE p.post_type = 'product' AND p.post_status = 'publish' AND ( m.meta_value LIKE 'NZ-BOX-%' OR m.meta_value LIKE 'NZ-CARD%' ) ORDER BY p.menu_order ASC, p.ID ASC" ); // phpcs:ignore WordPress.DB
	$out = array();
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p || ! $p->is_purchasable() || ! $p->is_in_stock() ) {
			continue;
		}
		$img   = $p->get_image_id() ? wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' ) : '';
		$out[] = array(
			'id'    => (int) $p->get_id(),
			'type'  => nozar_child_addon_type( $p ),
			'name'  => $p->get_name(),
			'price' => (float) $p->get_price(),
			'img'   => $img ? $img : '',
			'desc'  => wp_strip_all_tags( $p->get_short_description() ),
		);
	}
	return $out;
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}
	$addons = nozar_child_addons();
	if ( ! $addons ) {
		return;
	}
	$file = get_stylesheet_directory() . '/assets/nozar-addons.js';
	wp_enqueue_script( 'nozar-child-addons', get_stylesheet_directory_uri() . '/assets/nozar-addons.js', array( 'wp-data', 'wp-api-fetch' ), filemtime( $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	$note = ( function_exists( 'WC' ) && WC()->session ) ? (string) WC()->session->get( 'nz_card_note', '' ) : '';
	wp_add_inline_script( 'nozar-child-addons', 'window.NZ_ADDONS=' . wp_json_encode( array( 'items' => $addons, 'note' => $note ) ) . ';', 'before' );
}, 20 );

/* Card message: saved in the WooCommerce session through the Store API's own extension channel (nonce handled by WooCommerce). */
add_action( 'woocommerce_blocks_loaded', function () {
	if ( function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
		woocommerce_store_api_register_update_callback( array(
			'namespace' => 'nozar-addons',
			'callback'  => function ( $data ) {
				$note = isset( $data['note'] ) ? sanitize_textarea_field( (string) $data['note'] ) : '';
				if ( function_exists( 'mb_substr' ) ) {
					$note = mb_substr( $note, 0, 300 );
				}
				if ( WC()->session ) {
					WC()->session->set( 'nz_card_note', $note );
				}
			},
		) );
	}
} );

/** Copy the message onto the order when the card is part of it. */
function nozar_child_save_card_note( $order ) {
	if ( ! $order instanceof WC_Order || ! WC()->session ) {
		return;
	}
	$note = (string) WC()->session->get( 'nz_card_note', '' );
	$has  = false;
	foreach ( $order->get_items() as $item ) {
		if ( 'card' === nozar_child_addon_type( $item->get_product() ) ) {
			$has = true;
			break;
		}
	}
	if ( $has && '' !== trim( $note ) ) {
		$order->update_meta_data( '_nz_card_note', $note );
		$order->add_order_note( 'متن کارت تبریک: ' . $note, 0 );
	}
	WC()->session->set( 'nz_card_note', '' );
}
add_action( 'woocommerce_store_api_checkout_update_order_meta', 'nozar_child_save_card_note' );
add_action( 'woocommerce_checkout_create_order', 'nozar_child_save_card_note' );

add_action( 'woocommerce_admin_order_data_after_shipping_address', function ( $order ) {
	$note = $order->get_meta( '_nz_card_note' );
	if ( $note ) {
		echo '<p><strong>متن کارت تبریک:</strong><br>' . nl2br( esc_html( $note ) ) . '</p>';
	}
} );
add_filter( 'woocommerce_email_order_meta_fields', function ( $fields, $sent_to_admin, $order ) {
	$note = $order ? $order->get_meta( '_nz_card_note' ) : '';
	if ( $note ) {
		$fields['nz_card_note'] = array( 'label' => 'متن کارت تبریک', 'value' => $note );
	}
	return $fields;
}, 10, 3 );
