<?php
/** WordPress article-category archive, kept separate from WooCommerce product categories. */
defined( 'ABSPATH' ) || exit;
get_header();
$term = get_queried_object();
?>
<main id="primary" class="nz-guides nz-guides-archive" dir="rtl">
	<div class="nz-guides__container">
		<header class="nz-guides__intro">
			<p class="nz-guides__eyebrow"><a href="<?php echo esc_url( nz_guides_index_url() ); ?>">راهنمای طلا</a></p>
			<h1><?php single_cat_title(); ?></h1>
			<?php if ( trim( (string) category_description() ) ) : ?><div class="nz-guides__description"><?php echo wp_kses_post( category_description() ); ?></div><?php endif; ?>
		</header>
		<?php echo nz_guides_category_nav( (int) $term->term_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( have_posts() ) : ?>
			<div class="nz-guides__grid">
				<?php while ( have_posts() ) : the_post(); ?>
					<?php echo nz_guides_card( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endwhile; ?>
			</div>
			<nav class="nz-guides__pagination" aria-label="صفحه‌بندی راهنماها">
				<?php the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => 'مطالب تازه‌تر', 'next_text' => 'مطالب قدیمی‌تر', 'screen_reader_text' => 'صفحه‌بندی راهنماها' ) ); ?>
			</nav>
		<?php else : ?>
			<div class="nz-guides__empty"><h2>هنوز مطلبی در این دسته منتشر نشده است</h2><a href="<?php echo esc_url( nz_guides_index_url() ); ?>">بازگشت به همهٔ راهنماها</a></div>
		<?php endif; ?>
	</div>
</main>
<?php get_footer(); ?>
