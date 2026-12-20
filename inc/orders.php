<?php
/**
 * Hide internal pricing breakdown from customers (0.14.0).
 * Display-only: filters formatted order-item meta on the storefront, in
 * emails and on the thank-you page. Stored data and the admin order screen
 * are untouched; Gold Engine logic is not modified.
 */
defined( 'ABSPATH' ) || exit;

/** Labels (substring match) that stay private. Weight and karat remain visible. */
function nozar_child_private_meta_labels() {
	return apply_filters( 'nozar_child_private_meta_labels', array(
		'نرخ طلای', 'منبع نرخ', 'تاریخ دریافت نرخ', 'درصد اجرت', 'درصد سود', 'درصد مالیات',
		'ارزش طلای خام', 'اجرت ساخت', 'سود فروشنده', 'مالیات (', 'قیمت نهایی محاسبه',
	) );
}

$GLOBALS['nozar_child_in_email'] = false;
add_action( 'woocommerce_email_before_order_table', function () { $GLOBALS['nozar_child_in_email'] = true; }, 1 );
add_action( 'woocommerce_email_after_order_table', function () { $GLOBALS['nozar_child_in_email'] = false; }, 99 );

add_filter( 'woocommerce_order_item_get_formatted_meta_data', function ( $meta ) {
	$admin_screen = is_admin() && ! wp_doing_ajax() && empty( $GLOBALS['nozar_child_in_email'] );
	if ( $admin_screen || current_user_can( 'manage_woocommerce' ) && ! is_checkout() && ! is_account_page() && empty( $GLOBALS['nozar_child_in_email'] ) ) {
		return $meta;
	}
	$labels = nozar_child_private_meta_labels();
	foreach ( $meta as $id => $m ) {
		$key = wp_strip_all_tags( (string) $m->display_key );
		foreach ( $labels as $l ) {
			if ( false !== mb_strpos( $key, $l ) ) {
				unset( $meta[ $id ] );
				break;
			}
		}
	}
	return $meta;
}, 20 );
