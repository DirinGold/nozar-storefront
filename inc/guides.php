<?php
/**
 * Nozar educational guide archive and article helpers (0.20.0).
 *
 * Uses ordinary WordPress posts/categories so writers can use the native editor.
 * This file only formats editorial content; it does not register custom data stores,
 * alter WooCommerce products, or emit SEO schema that could duplicate Rank Math.
 */
defined( 'ABSPATH' ) || exit;

/** Keep guide layout classes limited to editorial routes. */
add_filter( 'body_class', function ( $classes ) {
	if ( is_home() || is_singular( 'post' ) || is_category() ) {
		$classes[] = 'nz-guides-page';
	}
	return $classes;
} );

/** Read time is an estimate, not an editorial promise. */
function nz_guides_reading_minutes( $content ) {
	$text = trim( wp_strip_all_tags( strip_shortcodes( (string) $content ) ) );
	if ( '' === $text ) return 1;
	$words = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
	return max( 1, (int) ceil( count( $words ) / 180 ) );
}

/** Return a short, plain-text card summary without copying HTML into the archive. */
function nz_guides_excerpt( $post_id, $limit = 26 ) {
	$excerpt = get_post_field( 'post_excerpt', $post_id );
	if ( '' === trim( $excerpt ) ) {
		$excerpt = get_post_field( 'post_content', $post_id );
	}
	return wp_trim_words( wp_strip_all_tags( strip_shortcodes( $excerpt ) ), $limit, '…' );
}

/** Categories used by published guides only; never show empty/default taxonomy clutter. */
function nz_guides_categories() {
	$terms = get_categories( array( 'hide_empty' => true, 'orderby' => 'name', 'order' => 'ASC' ) );
	if ( is_wp_error( $terms ) ) return array();
	$default_id = (int) get_option( 'default_category' );
	return array_values( array_filter( $terms, function ( $term ) use ( $default_id ) {
		return (int) $term->term_id !== $default_id;
	} ) );
}

/**
 * Add stable, accessible IDs to H2/H3 headings in the rendered copy and return
 * links for a compact table of contents. Stored article content is never rewritten.
 */
function nz_guides_content_toc( $content ) {
	$items = array();
	$seen  = array();
	$html  = preg_replace_callback( '~<h([23])\b([^>]*)>(.*?)</h\1\s*>~is', function ( $match ) use ( &$items, &$seen ) {
		$label = trim( wp_strip_all_tags( $match[3] ) );
		if ( '' === $label ) return $match[0];
		if ( preg_match( '~\bid=(["\'])(.*?)\1~i', $match[2], $id_match ) ) {
			$id = sanitize_title( $id_match[2] );
		} else {
			$id = sanitize_title( $label );
		}
		if ( '' === $id ) $id = 'section-' . ( count( $items ) + 1 );
		$base = $id;
		$suffix = 2;
		while ( isset( $seen[ $id ] ) ) $id = $base . '-' . $suffix++;
		$seen[ $id ] = true;
		$attrs = preg_match( '~\bid=~i', $match[2] )
			? preg_replace( '~\bid=(["\']).*?\1~i', 'id="' . esc_attr( $id ) . '"', $match[2], 1 )
			: $match[2] . ' id="' . esc_attr( $id ) . '"';
		$items[] = array( 'id' => $id, 'label' => $label, 'level' => (int) $match[1] );
		return '<h' . $match[1] . $attrs . '>' . $match[3] . '</h' . $match[1] . '>';
	}, $content );
	return array( 'html' => $html, 'items' => $items );
}

/** Render a no-JS category bar. Category links are real WordPress archive URLs. */
function nz_guides_category_nav( $active_id = 0 ) {
	$terms = nz_guides_categories();
	if ( ! $terms ) return '';
	$html = '<nav class="nz-guide-cats" aria-label="دسته‌بندی راهنماها"><a class="' . ( is_home() ? 'is-active' : '' ) . '" href="' . esc_url( nz_guides_index_url() ) . '">همه راهنماها</a>';
	foreach ( $terms as $term ) {
		$url = get_category_link( $term );
		if ( is_wp_error( $url ) ) continue;
		$html .= '<a class="' . ( (int) $active_id === (int) $term->term_id ? 'is-active' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '</a>';
	}
	return $html . '</nav>';
}

/** Omit WordPress's default «Blog» bucket until an editor assigns an actual topic. */
function nz_guides_post_categories( $post_id ) {
	$default_id = (int) get_option( 'default_category' );
	return array_values( array_filter( get_the_category( $post_id ), function ( $term ) use ( $default_id ) {
		return (int) $term->term_id !== $default_id;
	} ) );
}

/** Editorial card; image is optional, title and excerpt remain accessible without it. */
function nz_guides_card( $post_id ) {
	$title = get_the_title( $post_id );
	$url   = get_permalink( $post_id );
	$cats  = nz_guides_post_categories( $post_id );
	$term  = $cats ? $cats[0] : null;
	$thumb = get_the_post_thumbnail( $post_id, 'large', array(
		'class' => 'nz-guide-card__image',
		'alt' => esc_attr( get_post_meta( get_post_thumbnail_id( $post_id ), '_wp_attachment_image_alt', true ) ),
		'loading' => 'lazy',
		'decoding' => 'async',
	) );
	$media = $thumb ? '<a class="nz-guide-card__media" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $thumb . '</a>' : '';
	$html = '<article class="nz-guide-card">' . $media . '<div class="nz-guide-card__body">';
	if ( $term ) {
		$term_url = get_category_link( $term );
		$html .= '<a class="nz-guide-card__category" href="' . esc_url( is_wp_error( $term_url ) ? '#' : $term_url ) . '">' . esc_html( $term->name ) . '</a>';
	}
	$html .= '<h2><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a></h2>';
	$html .= '<p>' . esc_html( nz_guides_excerpt( $post_id ) ) . '</p>';
	$html .= '<div class="nz-guide-card__meta"><time datetime="' . esc_attr( get_the_date( DATE_W3C, $post_id ) ) . '">' . esc_html( get_the_date( 'j F Y', $post_id ) ) . '</time><span>' . esc_html( nozar_child_fa_digits( nz_guides_reading_minutes( get_post_field( 'post_content', $post_id ) ) ) ) . ' دقیقه مطالعه</span></div>';
	$html .= '<a class="nz-guide-card__more" href="' . esc_url( $url ) . '">ادامهٔ راهنما <span aria-hidden="true">←</span></a>';
	return $html . '</div></article>';
}

/** Keep the header/footer link pointed at the assigned WordPress posts page. */
function nz_guides_index_url() {
	$id = (int) get_option( 'page_for_posts' );
	return $id > 0 ? get_permalink( $id ) : home_url( '/#nz-guide' );
}
