<?php
/**
 * Nozar 0.19 — native homepage response adapter.
 *
 * The installed parent is proprietary and its PHP header/footer templates are not
 * accessible in staging. Do not guess its action names or replace wp_head/wp_footer.
 * Instead replace only the known parent shell elements before HTML is sent.
 * If any required boundary is absent/ambiguous, return the original response.
 * Product, cart, checkout and archive responses retain their previous rendering.
 */
defined( 'ABSPATH' ) || exit;

/** Locate unique, balanced elements by exact class token; ignore comments/raw text. */
function nz_sf_html_range( $tokens, $tag, $class ) {
	$start = null;
	$range = null;
	$depth = 0;
	foreach ( $tokens as $token ) {
		$markup = $token[0];
		if ( ! preg_match( '~^<(/?)' . $tag . '(?=[\s>])~i', $markup, $m ) ) continue;
		if ( null !== $start ) {
			$depth += $m[1] ? -1 : 1;
			if ( 0 === $depth ) {
				$range = array( $start, $token[1] + strlen( $markup ) - $start );
				$start = null;
			}
			continue;
		}
		if ( $m[1] || ! preg_match( '~\sclass\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', $markup, $attr ) ) continue;
		$classes = preg_split( '/\s+/', $attr[1] ?: ( $attr[2] ?? '' ) );
		if ( ! in_array( $class, $classes, true ) ) continue;
		if ( null !== $range ) return null; // Duplicate target: do not guess.
		$start = $token[1];
		$depth = 1;
	}
	return null === $start ? $range : null;
}

/** Preserve asset tags registered by the parent inside the removed shell. */
function nz_sf_shell_assets( $html ) {
	preg_match_all( '~<(script|style)\b[^>]*>.*?</\1\s*>|<link\b[^>]*>~is', $html, $m );
	return implode( "\n", $m[0] );
}

/** Pure response transform; no WP calls, DOM serialization, or global substitutions. */
function nz_sf_native_response( $html ) {
	if ( false === stripos( $html, '<html' ) || false === stripos( $html, '</body>' ) ) return $html;
	$pattern = '~<!--.*?-->|<(script|style|textarea|title)\b[^>]*>.*?</\1\s*>|</?[a-z][a-z0-9:-]*(?=[\s/>])(?:[^>"\']|"[^"]*"|\'[^\']*\')*>~is';
	if ( ! preg_match_all( $pattern, $html, $all, PREG_OFFSET_CAPTURE ) ) return $html;
	$tokens = $all[0];
	$header = nz_sf_html_range( $tokens, 'header', 'whb-header' );
	$drawer = nz_sf_html_range( $tokens, 'div', 'wd-side-hidden-nav' );
	$toolbar = nz_sf_html_range( $tokens, 'div', 'wd-toolbar' );
	$credit = nz_sf_html_range( $tokens, 'div', 'wd-copyrights' );
	if ( ! $header || ! $drawer || ! $toolbar || ! $credit ) return $html;
	$edits = array();
	foreach ( array( 'header', 'footer' ) as $part ) {
		$marker = '~<!--nz-sf-' . $part . '-start-->(.*?)<!--nz-sf-' . $part . '-end-->~s';
		if ( 1 !== preg_match_all( $marker, $html, $match, PREG_OFFSET_CAPTURE ) ) return $html;
		$custom = $match[1][0][0];
		if ( 'header' === $part ) {
			if ( false === strpos( $custom, 'tabindex="-1" hidden>' ) ) return $html;
			$custom = str_replace( 'tabindex="-1" hidden>', 'tabindex="-1" data-nz-server-rendered="1">', $custom );
			$target = $header;
		} else {
			$custom = preg_replace( '~^<template id="nz-sf-footer-template">(.*)</template>$~s', '$1', $custom, 1, $count );
			if ( 1 !== $count ) return $html;
			$target = $credit;
		}
		$edits[] = array( $target[0], $target[1], nz_sf_shell_assets( substr( $html, $target[0], $target[1] ) ) . $custom );
		$edits[] = array( $match[0][0][1], strlen( $match[0][0][0] ), '' );
	}
	foreach ( array( $drawer, $toolbar ) as $target ) {
		$edits[] = array( $target[0], $target[1], nz_sf_shell_assets( substr( $html, $target[0], $target[1] ) ) );
	}
	// The parent title is already hidden on the native home. Remove only the
	// unique known wrapper; leave unexpected titles untouched.
	$title = nz_sf_html_range( $tokens, 'div', 'page-title' );
	if ( $title ) {
		$edits[] = array( $title[0], $title[1], nz_sf_shell_assets( substr( $html, $title[0], $title[1] ) ) );
	}
	if ( 1 !== preg_match( '~<body\b[^>]*\bclass="[^"]*"[^>]*>~i', $html, $body, PREG_OFFSET_CAPTURE ) ) return $html;
	$body_markup = preg_replace( '~\bclass="~', 'class="nz-sf-active ', $body[0][0], 1 );
	$edits[] = array( $body[0][1], strlen( $body[0][0] ), $body_markup );
	if ( 1 !== preg_match( '~<nav class="nz-sf-bottom" id="nz-sf-bottom"[^>]*\bhidden\b[^>]*>~i', $html, $bottom, PREG_OFFSET_CAPTURE ) ) return $html;
	$edits[] = array( $bottom[0][1], strlen( $bottom[0][0] ), str_replace( ' hidden', '', $bottom[0][0] ) );
	// The parent mobileNavigation script assumes its drawer exists and throws
	// when it does not. Strip only this observed script on successful replacement;
	// preserve it on every fallback, and leave the parent cart/wishlist scripts.
	foreach ( $tokens as $token ) {
		if ( preg_match( '~^<script\b[^>]*\bid=["\']wd-mobile-navigation-js["\'][^>]*>~i', $token[0] ) ) {
			$edits[] = array( $token[1], strlen( $token[0] ), '' );
		}
	}
	// Apply backwards; if boundaries overlap, abort without emitting partial edits.
	usort( $edits, function ( $a, $b ) { return $b[0] <=> $a[0]; } );
	$end = strlen( $html );
	foreach ( $edits as $edit ) {
		if ( $edit[0] + $edit[1] > $end ) return $html;
		$end = $edit[0];
	}
	foreach ( $edits as $edit ) $html = substr_replace( $html, $edit[2], $edit[0], $edit[1] );
	return $html;
}
add_action( 'template_redirect', function () {
	if ( ! nz_sf_enabled() || ! nozar_child_native_home() || is_admin() || is_feed() || is_embed() || wp_doing_ajax() || wp_is_json_request() ) return;
	if ( defined( 'NOZAR_KEEP_PARENT_RESPONSE' ) && NOZAR_KEEP_PARENT_RESPONSE ) return;
	// Inner buffer runs before the existing heading normalizer. If another
	// component flushes early, keep the legacy JS fallback for the whole page.
	$flushed = false;
	ob_start( function ( $html, $phase ) use ( &$flushed ) {
		if ( ! ( $phase & PHP_OUTPUT_HANDLER_FINAL ) ) {
			$flushed = true;
			return $html;
		}
		return $flushed ? $html : nz_sf_native_response( $html );
	} );
}, 20 );
