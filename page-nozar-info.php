<?php
/**
 * Template Name: Nozar — Information page
 * Template Post Type: page
 * Native editable page body; parent header and footer remain responsible for hooks.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) : the_post(); ?>
<section class="nz-info" dir="rtl" aria-labelledby="nz-info-title">
  <header class="nz-info-header"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">خانه</a><span aria-hidden="true"> / </span><span><?php the_title(); ?></span><h1 id="nz-info-title"><?php the_title(); ?></h1></header>
  <div class="nz-info-body"><?php the_content(); ?></div>
</section>
<?php endwhile;
get_footer();
