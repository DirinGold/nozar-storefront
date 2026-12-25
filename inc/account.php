<?php
/**
 * Logged-in account panel presentation.
 * WoodMart Plus keeps routes, forms and data. This file only loads the child-theme layer.
 */
defined( 'ABSPATH' ) || exit;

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
	}
}, 1010 );
