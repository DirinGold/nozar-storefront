<?php
/**
 * Logged-in account panel presentation.
 * WoodMart Plus keeps routes, forms and data. This file only loads the child-theme layer
 * and passes the current customer's real name, latest order and download availability.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Customer greeting name from stored account fields. Empty when none is saved.
 *
 * @return string
 */
function nozar_account_customer_name() {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return '';
	}
	$candidates = array(
		get_user_meta( $user_id, 'billing_first_name', true ),
		get_user_meta( $user_id, 'first_name', true ),
		get_user_meta( $user_id, 'shipping_first_name', true ),
	);
	foreach ( $candidates as $name ) {
		$name = trim( (string) $name );
		if ( '' !== $name ) {
			return $name;
		}
	}
	$user = wp_get_current_user();
	$display = $user && $user->display_name ? trim( (string) $user->display_name ) : '';
	return $display;
}

/**
 * Latest order summary for the signed-in customer.
 *
 * @return array<string,string>|null
 */
function nozar_account_latest_order() {
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return null;
	}
	$orders = wc_get_orders(
		array(
			'customer_id' => get_current_user_id(),
			'limit'       => 1,
			'orderby'     => 'date',
			'order'       => 'DESC',
			'return'      => 'objects',
		)
	);
	if ( empty( $orders ) || ! is_a( $orders[0], 'WC_Order' ) ) {
		return null;
	}
	$order = $orders[0];
	$image = '';
	$title = '';
	foreach ( $order->get_items() as $item ) {
		$product = $item->get_product();
		$title   = $item->get_name();
		if ( $product ) {
			$image_id = $product->get_image_id();
			if ( $image_id ) {
				$src = wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' );
				if ( $src ) {
					$image = $src;
				}
			}
		}
		break;
	}
	$status = $order->get_status();
	return array(
		'number' => $order->get_order_number(),
		'status' => function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $status ) : $status,
		'title'  => $title,
		'image'  => $image,
		'url'    => $order->get_view_order_url(),
	);
}

/**
 * Real product image used only when the customer's gallery has no photograph yet.
 *
 * @return string
 */
function nozar_account_gallery_fallback() {
	$order = nozar_account_latest_order();
	return ( $order && ! empty( $order['image'] ) ) ? $order['image'] : '';
}

/**
 * Whether the customer currently has downloadable products.
 *
 * @return bool
 */
function nozar_account_has_downloads() {
	if ( ! function_exists( 'wc_get_customer_available_downloads' ) ) {
		return false;
	}
	$downloads = wc_get_customer_available_downloads( get_current_user_id() );
	return ! empty( $downloads );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_account_page' ) || ! is_account_page() || ! is_user_logged_in() ) {
		return;
	}
	$dir = get_stylesheet_directory();
	$uri = get_stylesheet_directory_uri();
	$css = $dir . '/assets/nozar-account.css';
	$js  = $dir . '/assets/nozar-account.js';
	if ( is_readable( $css ) ) {
		wp_enqueue_style( 'nozar-account', $uri . '/assets/nozar-account.css', array( 'nozar-child' ), filemtime( $css ) );
	}
	if ( is_readable( $js ) ) {
		wp_enqueue_script( 'nozar-account', $uri . '/assets/nozar-account.js', array(), filemtime( $js ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'nozar-account',
			'nozarAccount',
			array(
				'name'            => nozar_account_customer_name(),
				'homeUrl'         => home_url( '/' ),
				'order'           => nozar_account_latest_order(),
				'galleryFallback' => nozar_account_gallery_fallback(),
				'hasDownloads'    => nozar_account_has_downloads(),
			)
		);
	}
}, 1010 );
