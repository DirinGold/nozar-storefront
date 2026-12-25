<?php
/** 0.21: native editable support pages and presentation-only account refinement. */
defined( 'ABSPATH' ) || exit;

/**
 * One-time staging-safe page setup. Never overwrite an existing page or assign
 * the sample policy to checkout. Editors own the resulting normal page content.
 * Only run on an authenticated admin request with page-edit/publish capabilities.
 */
add_action( 'admin_init', function () {
	if ( ! current_user_can( 'edit_pages' ) || ! current_user_can( 'publish_pages' ) || get_option( 'nz_customer_pages_021' ) ) return;
	$pages = array( 'about' => 'درباره ما', 'contact' => 'تماس با ما', 'faq' => 'سؤالات متداول', 'terms' => 'قوانین و مقررات' );
	foreach ( $pages as $slug => $title ) {
		if ( get_page_by_path( $slug ) ) continue;
		$file = get_stylesheet_directory() . '/content/' . $slug . '.html';
		if ( ! is_readable( $file ) ) return;
		$id = wp_insert_post( array(
			'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title,
			'post_name' => $slug, 'post_content' => '<!-- wp:html -->' . file_get_contents( $file ) . '<!-- /wp:html -->',
			'comment_status' => 'closed', 'page_template' => 'page-nozar-info.php',
		), true );
		if ( is_wp_error( $id ) || ! $id ) return;
	}
	update_option( 'nz_customer_pages_021', 1, false );
} );

add_action( 'wp_enqueue_scripts', function () {
	$account = function_exists( 'is_account_page' ) && is_account_page() && is_user_logged_in();
	if ( ! ( $account || is_page_template( 'page-nozar-info.php' ) || is_front_page() ) ) return;
	$d = get_stylesheet_directory(); $u = get_stylesheet_directory_uri();
	wp_enqueue_style( 'nz-customer', $u . '/assets/nozar-customer.css', array(), filemtime( $d . '/assets/nozar-customer.css' ) );
	if ( $account ) wp_enqueue_script( 'nz-account', $u . '/assets/nozar-account.js', array(), filemtime( $d . '/assets/nozar-account.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}, 1010 );
