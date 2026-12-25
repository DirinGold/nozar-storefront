<?php
/** Focused Persian article layout for standard WordPress posts. */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$post_id = get_the_ID();
	$raw     = get_the_content();
	$content = apply_filters( 'the_content', $raw );
	$prepared = nz_guides_content_toc( $content );
	$cats     = nz_guides_post_categories( $post_id );
	$primary  = $cats ? $cats[0] : null;
	$read     = nz_guides_reading_minutes( $raw );
	$thumb_id = get_post_thumbnail_id( $post_id );
	$alt      = $thumb_id ? get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) : '';
	?>
	<main id="primary" class="nz-guides nz-guide-article" dir="rtl">
		<div class="nz-guide-article__container">
			<nav class="nz-guide-breadcrumb" aria-label="مسیر صفحه">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span aria-hidden="true">/</span>
				<a href="<?php echo esc_url( nz_guides_index_url() ); ?>">راهنمای طلا</a>
				<?php if ( $primary ) : ?><span aria-hidden="true">/</span><a href="<?php echo esc_url( get_category_link( $primary ) ); ?>"><?php echo esc_html( $primary->name ); ?></a><?php endif; ?>
			</nav>
			<article <?php post_class( 'nz-guide-story' ); ?>>
				<header class="nz-guide-story__header">
					<?php if ( $primary ) : ?><a class="nz-guide-story__category" href="<?php echo esc_url( get_category_link( $primary ) ); ?>"><?php echo esc_html( $primary->name ); ?></a><?php endif; ?>
					<h1><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?><p class="nz-guide-story__dek"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
					<div class="nz-guide-story__meta">
						<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>">انتشار: <?php echo esc_html( get_the_date( 'j F Y' ) ); ?></time>
						<?php if ( get_the_modified_time( 'U' ) !== get_the_time( 'U' ) ) : ?><time datetime="<?php echo esc_attr( get_the_modified_date( DATE_W3C ) ); ?>">به‌روزرسانی: <?php echo esc_html( get_the_modified_date( 'j F Y' ) ); ?></time><?php endif; ?>
						<span><?php echo esc_html( nozar_child_fa_digits( $read ) ); ?> دقیقه مطالعه</span>
					</div>
				</header>
				<?php if ( $thumb_id ) : ?><figure class="nz-guide-story__featured"><?php echo wp_get_attachment_image( $thumb_id, 'large', false, array( 'alt' => esc_attr( $alt ), 'fetchpriority' => 'high', 'decoding' => 'async' ) ); ?></figure><?php endif; ?>
				<div class="nz-guide-story__layout">
					<?php if ( $prepared['items'] ) : ?>
						<aside class="nz-guide-story__aside">
							<nav class="nz-guide-toc" aria-label="فهرست مطالب">
								<details open><summary>در این راهنما می‌خوانید</summary>
									<ol><?php foreach ( $prepared['items'] as $item ) : ?><li class="<?php echo 3 === $item['level'] ? 'is-subheading' : ''; ?>"><a href="#<?php echo esc_attr( $item['id'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a></li><?php endforeach; ?></ol>
								</details>
							</nav>
						</aside>
					<?php endif; ?>
					<div class="nz-guide-story__content">
						<div class="entry-content"><?php echo $prepared['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<footer class="nz-guide-story__footer">
							<p>آخرین قیمت و مشخصات هر محصول را در صفحهٔ همان محصول بررسی کنید.</p>
							<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">مشاهدهٔ محصولات طلا</a>
						</footer>
					</div>
				</div>
			</article>
			<?php
			$related_args = array(
				'post_type' => 'post',
				'post_status' => 'publish',
				'posts_per_page' => 3,
				'post__not_in' => array( $post_id ),
				'ignore_sticky_posts' => true,
				'no_found_rows' => true,
			);
			if ( $cats ) $related_args['category__in'] = wp_list_pluck( $cats, 'term_id' );
			$related = new WP_Query( $related_args );
			?>
			<?php if ( $related->have_posts() ) : ?>
				<section class="nz-guides__related" aria-labelledby="nz-guide-related-title">
					<h2 id="nz-guide-related-title">راهنماهای مرتبط</h2>
					<div class="nz-guides__grid"><?php while ( $related->have_posts() ) : $related->the_post(); echo nz_guides_card( get_the_ID() ); endwhile; ?></div>
				</section>
			<?php endif; wp_reset_postdata(); ?>
		</div>
	</main>
	<?php
endwhile;
get_footer();
