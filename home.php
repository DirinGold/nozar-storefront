<?php
/**
 * Editorial landing page: WordPress's assigned Posts page.
 * Assign a published blank page titled «راهنمای طلا» in Settings > Reading.
 * The archive uses the main query, so canonical URLs and pagination remain WordPress-native.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$description = 'راهنماهای کاربردی خرید، انتخاب و نگهداری طلا؛ روشن، کوتاه و برای تصمیم‌گیری بهتر.';
?>
<main id="primary" class="nz-guides nz-guides-archive" dir="rtl">
	<div class="nz-guides__container">
		<header class="nz-guides__intro">
			<p class="nz-guides__eyebrow">دانشنامهٔ نوزر</p>
			<h1>راهنمای طلا</h1>
			<p><?php echo esc_html( $description ); ?></p>
		</header>
		<?php echo nz_guides_category_nav(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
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
			<div class="nz-guides__empty">
				<h2>راهنماهای نوزر به‌زودی منتشر می‌شوند</h2>
				<p>در این بخش، پاسخ پرسش‌های رایج دربارهٔ انتخاب، خرید و مراقبت از طلا را منتشر می‌کنیم.</p>
				<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">دیدن محصولات</a>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php get_footer(); ?>
