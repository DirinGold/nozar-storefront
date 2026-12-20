<?php
/**
 * Nozar Child: exactly one <h1> per page (SEO / accessibility).
 * - Front page: the hero headline is the h1, the theme's page-title h1 («خانه») becomes a plain element.
 * - Other pages with two h1: the later ones become h2.
 * - Cart / checkout / account have none: a visually hidden h1 with the page title is added.
 */
defined( 'ABSPATH' ) || exit;

/** Pure function, easy to test. */
function nozar_child_fix_h1( $html, $is_front, $fallback_title ) {
	if ( false === stripos( $html, '<html' ) ) {
		return $html;
	}
	$n = preg_match_all( '/<h1[\s>]/i', $html, $m );
	if ( $n > 1 ) {
		// Demote the theme's page-title h1 when the content brings its own headline; else demote the later h1s.
		$changed = preg_replace_callback( '/<h1(\s[^>]*class="[^"]*\bentry-title\b[^"]*"[^>]*)>(.*?)<\/h1>/is', function ( $x ) {
			return '<div' . $x[1] . '>' . $x[2] . '</div>';
		}, $html, 1, $cnt );
		if ( $cnt ) {
			$html = $changed;
		} else {
			$i    = 0;
			$html = preg_replace_callback( '/<(\/?)h1(?=[\s>])/i', function ( $x ) use ( &$i ) {
				if ( '' === $x[1] ) {
					$i++;
				}
				return $i > 1 ? '<' . $x[1] . 'h2' : $x[0];
			}, $html );
		}
	} elseif ( 0 === $n && '' !== $fallback_title ) {
		$html = preg_replace( '/(<main\b[^>]*>)/i', '$1<h1 class="screen-reader-text">' . esc_html( $fallback_title ) . '</h1>', $html, 1 );
	}
	return $html;
}

add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	$is_front = is_front_page();
	$title    = '';
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		$title = single_post_title( '', false );
	}
	ob_start( function ( $html ) use ( $is_front, $title ) {
		return nozar_child_fix_h1( $html, $is_front, $title );
	} );
}, 0 );
