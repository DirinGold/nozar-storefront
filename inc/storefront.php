<?php
/**
 * Nozar Storefront 0.18 — brand navigation and discovery.
 * Intentionally separate from product templates, cards, and Gold Engine/cart calculations.
 * WordPress/WooCommerce own URLs, taxonomy and cart count; WoodMart owns wishlists.
 * Disable with NOZAR_KEEP_PARENT_NAV in wp-config.php if a parent-theme update conflicts.
 */
defined( 'ABSPATH' ) || exit;

function nz_sf_enabled() {
	return ! ( defined( 'NOZAR_KEEP_PARENT_NAV' ) && NOZAR_KEEP_PARENT_NAV ) && function_exists( 'wc_get_page_permalink' );
}

/** Only links to published pages; never link to an attachment or an unpublished policy. */
function nz_sf_page( $title, $slug = '' ) {
	$p = $slug ? get_page_by_path( $slug ) : null;
	if ( ! $p ) {
		$q = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'title' => $title, 'posts_per_page' => 1, 'no_found_rows' => true ) );
		$p = $q ? $q[0] : null;
	}
	return $p && 'publish' === $p->post_status && 'page' === $p->post_type ? get_permalink( $p ) : '';
}
function nz_sf_urls() {
	static $urls = null;
	if ( null !== $urls ) return $urls;
	$urls = array(
		'home' => home_url( '/' ),
		'shop' => wc_get_page_permalink( 'shop' ),
		'cart' => wc_get_cart_url(),
		'account' => wc_get_page_permalink( 'myaccount' ),
		'wishlist' => nz_sf_page( 'علاقه‌مندی‌ها', 'nozar-wishlist' ),
		'try' => nz_sf_page( 'پرو مجازی' ),
		'rate' => nz_sf_page( 'تابلوی نرخ لحظه‌ای طلا' ),
		'calc' => nz_sf_page( 'محاسبه‌گر قیمت طلا' ),
		'guide' => function_exists( 'nz_guides_index_url' ) ? nz_guides_index_url() : home_url( '/#nz-guide' ),
		'gift' => home_url( '/#nz-gifts' ),
		'about' => nz_sf_page( 'درباره ما', 'about' ),
		'contact' => nz_sf_page( 'تماس با ما', 'contact' ),
		'faq' => nz_sf_page( 'سؤالات متداول', 'faq' ),
		'terms' => nz_sf_page( 'قوانین و مقررات', 'terms' ),
	);
	if ( ! $urls['wishlist'] && function_exists( 'woodmart_get_opt' ) ) {
		$id = absint( woodmart_get_opt( 'wishlist_page' ) );
		if ( $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
			$urls['wishlist'] = get_permalink( $id );
		}
	}
	return $urls;
}
/** Inline icons are original simple line shapes. Decorative; links have accessible labels. */
function nz_sf_icon( $name ) {
	$paths = array(
		'home' => '<path d="m3 10 9-7 9 7v10H4V10m5 10v-7h6v7"/>',
		'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
		'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
		'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/>',
		'cart' => '<path d="M4 8h16l1 13H3L4 8Zm4 1V6a4 4 0 0 1 8 0v3"/>',
		'heart' => '<path d="M20.8 5.8a5.2 5.2 0 0 0-7.4 0L12 7.2l-1.4-1.4a5.2 5.2 0 0 0-7.4 7.4L12 22l8.8-8.8a5.2 5.2 0 0 0 0-7.4Z"/>',
		'user' => '<circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
		'chat' => '<path d="M20 11a8 8 0 0 1-8 8H5l1-4a8 8 0 1 1 14-4Z"/><path d="M9 10h6m-6 4h3"/>',
		'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
		'arrow' => '<path d="m14 6-6 6 6 6"/>',
		'gift' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13M12 8C4 8 6 1 10 4l2 4Zm0 0c8 0 6-7 2-4l-2 4Z"/>',
	);
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $paths[ $name ] ?? '' ) . '</svg>';
}
function nz_sf_link( $url, $label, $class = '', $icon = '' ) {
	if ( ! $url || is_wp_error( $url ) ) return '';
	return '<a class="' . esc_attr( $class ) . '" aria-label="' . esc_attr( $label ) . '" href="' . esc_url( $url ) . '">' . ( $icon ? nz_sf_icon( $icon ) : '' ) . '<span>' . esc_html( $label ) . '</span></a>';
}
function nz_sf_terms( $parent = 0 ) {
	// Both desktop and mobile menus use the same request-local taxonomy data.
	static $cache = array();
	if ( isset( $cache[ $parent ] ) ) return $cache[ $parent ];
	$t = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $parent, 'hide_empty' => false, 'exclude' => array( absint( get_option( 'default_product_cat' ) ) ) ) );
	return $cache[ $parent ] = is_wp_error( $t ) ? array() : $t;
}
function nz_sf_cart_badge() {
	$n = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	return '<span class="nz-sf-cart-count" aria-label="' . esc_attr( nozar_child_fa_digits( $n ) . ' کالا' ) . '"' . ( $n ? '' : ' hidden' ) . '>' . esc_html( nozar_child_fa_digits( $n ) ) . '</span>';
}
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	$fragments['span.nz-sf-cart-count'] = nz_sf_cart_badge();
	return $fragments;
} );
function nz_sf_search() {
	return '<form class="nz-sf-search" role="search" action="' . esc_url( home_url( '/' ) ) . '" method="get"><label class="screen-reader-text" for="nz-sf-q">جست‌وجوی محصولات</label><input id="nz-sf-q" name="s" type="search" placeholder="جست‌وجوی محصول" required autocomplete="off" maxlength="80"><input type="hidden" name="post_type" value="product"><button type="submit" aria-label="جست‌وجو">' . nz_sf_icon( 'search' ) . '</button></form>';
}
/** Render once. On the native homepage the response adapter places the shell before
 * delivery; on other pages and unexpected parent markup the 0.18 fallback stays available.
 */
add_action( 'wp_footer', function () {
	if ( ! nz_sf_enabled() ) return;
	$u = nz_sf_urls();
	$cats = nz_sf_terms();
	// Prioritise the main customer groups; other collections follow alphabetically.
	$rank = function ( $term ) {
		foreach ( array( 'زنانه', 'مردانه', 'کودک', 'کم اجرت', 'کم‌اجرت', 'فانتزی' ) as $i => $word ) {
			if ( false !== strpos( $term->name, $word ) ) return $i;
		}
		return 99;
	};
	usort( $cats, function ( $a, $b ) use ( $rank ) { return $rank( $a ) <=> $rank( $b ); } );
	$low = $collections = '';
	foreach ( $cats as $t ) {
		if ( false !== strpos( $t->name, 'کم اجرت' ) || false !== strpos( $t->name, 'کم‌اجرت' ) ) $low = get_term_link( $t );
		if ( false !== strpos( $t->name, 'فانتزی' ) ) $collections = get_term_link( $t );
	}
	?>
	<!--nz-sf-header-start--><header id="nz-sf-header" class="nz-sf-header" dir="rtl" tabindex="-1" hidden>
		<div class="nz-sf-top">
			<button class="nz-sf-mobile nz-sf-icon" type="button" data-nz-open="categories" aria-label="منوی دسته‌بندی‌ها" aria-expanded="false" aria-controls="nz-sf-menu"><?php echo nz_sf_icon( 'menu' ); ?></button>
			<a class="nz-sf-brand" href="<?php echo esc_url( $u['home'] ); ?>" aria-label="نوزر – خانه"><span lang="fa">نوزر</span><small lang="en" dir="ltr">NOZAR</small></a>
			<div class="nz-sf-desktop-search"><?php echo nz_sf_search(); ?></div>
			<div class="nz-sf-actions">
				<button class="nz-sf-mobile nz-sf-icon" type="button" data-nz-open="search" aria-label="جست‌وجو" aria-expanded="false" aria-controls="nz-sf-menu"><?php echo nz_sf_icon( 'search' ); ?></button>
				<?php echo nz_sf_link( $u['wishlist'], 'علاقه‌مندی', 'nz-sf-desktop nz-sf-icon', 'heart' ); ?>
				<?php echo nz_sf_link( $u['account'], 'حساب من', 'nz-sf-desktop nz-sf-icon', 'user' ); ?>
				<a class="nz-sf-icon nz-sf-bag" href="<?php echo esc_url( $u['cart'] ); ?>" aria-label="سبد خرید"><?php echo nz_sf_icon( 'cart' ) . nz_sf_cart_badge(); ?><span>سبد خرید</span></a>
			</div>
		</div>
		<nav class="nz-sf-nav" id="nz-sf-nav" aria-label="منوی اصلی" tabindex="-1">
			<details class="nz-sf-mega">
				<summary>خرید طلا <span aria-hidden="true">⌄</span></summary>
				<div class="nz-sf-mega-panel">
					<div class="nz-sf-mega-top"><?php echo nz_sf_link( $u['shop'], 'مشاهده همه محصولات', '', 'grid' ); ?></div>
					<div class="nz-sf-mega-grid">
						<?php foreach ( $cats as $t ) : ?>
							<div class="nz-sf-mega-group">
								<?php echo nz_sf_link( get_term_link( $t ), $t->name, 'nz-sf-mega-title' ); ?>
								<?php foreach ( nz_sf_terms( $t->term_id ) as $k ) echo nz_sf_link( get_term_link( $k ), nozar_child_cat_short( $k->name, $t->name ) ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</details>
			<?php echo nz_sf_link( $collections, 'مجموعه‌ها' ) . nz_sf_link( $u['gift'], 'هدیه' ) . nz_sf_link( $low, 'کم‌اجرت' ) . nz_sf_link( $u['try'], 'پرو مجازی' ) . nz_sf_link( $u['guide'], 'راهنمای طلا' ); ?>
		</nav>
	</header><!--nz-sf-header-end-->
	<dialog id="nz-sf-menu" class="nz-sf-dialog" dir="rtl" aria-labelledby="nz-sf-menu-title">
		<div class="nz-sf-dialog-head"><h2 id="nz-sf-menu-title">خرید طلا</h2><button class="nz-sf-icon" type="button" data-nz-close aria-label="بستن منو"><?php echo nz_sf_icon( 'close' ); ?></button></div>
		<div id="nz-sf-search-slot"></div>
		<div class="nz-sf-menu-content">
			<?php echo nz_sf_link( $u['shop'], 'همه محصولات', 'nz-sf-all', 'grid' ); ?>
			<div class="nz-sf-category-groups">
				<?php foreach ( $cats as $t ) : $kids = nz_sf_terms( $t->term_id ); ?>
					<details><summary><?php echo esc_html( $t->name ); ?><span aria-hidden="true">+</span></summary>
						<?php echo nz_sf_link( get_term_link( $t ), 'مشاهده همه ' . nozar_child_cat_short( $t->name ) ); ?>
						<?php foreach ( $kids as $k ) echo nz_sf_link( get_term_link( $k ), nozar_child_cat_short( $k->name, $t->name ) ); ?>
					</details>
				<?php endforeach; ?>
			</div>
			<div class="nz-sf-menu-tools"><?php echo nz_sf_link( $u['try'], 'پرو مجازی' ) . nz_sf_link( $u['rate'], 'تابلوی نرخ طلا' ) . nz_sf_link( $u['calc'], 'محاسبه‌گر قیمت' ) . nz_sf_link( $u['guide'], 'راهنمای طلا' ) . nz_sf_link( $u['account'], 'حساب کاربری' ) . nz_sf_link( $u['contact'], 'تماس با ما' ) . nz_sf_link( $u['faq'], 'سؤالات متداول' ); ?></div>
		</div>
	</dialog>
	<nav class="nz-sf-bottom" id="nz-sf-bottom" aria-label="پیمایش موبایل" hidden dir="rtl">
		<?php echo nz_sf_link( $u['home'], 'خانه', 'nz-sf-bottom-home', 'home' ); ?>
		<button type="button" data-nz-open="categories" aria-controls="nz-sf-menu" aria-expanded="false"><?php echo nz_sf_icon( 'grid' ); ?><span>دسته‌ها</span></button>
		<button type="button" class="nz-sf-chat" data-nz-assistant hidden><?php echo nz_sf_icon( 'chat' ); ?><span>دستیار</span></button>
		<?php echo nz_sf_link( $u['wishlist'], 'علاقه‌مندی', '', 'heart' ) . nz_sf_link( $u['account'], 'حساب من', '', 'user' ); ?>
	</nav>
	<?php
}, 15 );

/** Footer and homepage sections; no unverified policy, delivery promise or product price. */
function nz_sf_footer_html() {
	$u = nz_sf_urls();
	$privacy = 'publish' === get_post_status( absint( get_option( 'wp_page_for_privacy_policy' ) ) ) ? get_privacy_policy_url() : '';
	return '<div class="nz-sf-footer" dir="rtl"><div class="nz-sf-footer-brand"><b>نوزر</b><p>انتخاب طلا، با آگاهی و سلیقه شما.</p></div><div><h2>خرید</h2>' . nz_sf_link( $u['shop'], 'همه محصولات' ) . nz_sf_link( $u['gift'], 'انتخاب هدیه' ) . nz_sf_link( $u['try'], 'پرو مجازی' ) . '</div><div><h2>راهنما و حساب</h2>' . nz_sf_link( $u['guide'], 'راهنمای طلا' ) . nz_sf_link( $u['rate'], 'تابلوی نرخ طلا' ) . nz_sf_link( $u['calc'], 'محاسبه‌گر' ) . nz_sf_link( $u['account'], 'پیگیری سفارش‌ها' ) . nz_sf_link( $privacy, 'حریم خصوصی' ) . '</div><div><h2>خدمات مشتریان</h2>' . nz_sf_link( $u['about'], 'درباره ما' ) . nz_sf_link( $u['contact'], 'تماس با ما' ) . nz_sf_link( $u['faq'], 'سؤالات متداول' ) . nz_sf_link( $u['terms'], 'قوانین و مقررات' ) . '</div><p class="nz-sf-copyright">© نوزر · تمامی حقوق محفوظ است.</p></div>';
}
add_action( 'wp_footer', function () {
	if ( nz_sf_enabled() ) echo '<!--nz-sf-footer-start--><template id="nz-sf-footer-template">' . nz_sf_footer_html() . '</template><!--nz-sf-footer-end-->';
}, 16 );

/** Gift navigation is generated only for catalog terms assigned to products. */
add_shortcode( 'nz_home_discover', function () {
	if ( ! nz_sf_enabled() ) return '';
	$u = nz_sf_urls();
	$h = '';
	foreach ( nz_sf_terms() as $term ) {
		if ( ( false !== strpos( $term->name, 'کم اجرت' ) || false !== strpos( $term->name, 'کم‌اجرت' ) ) && $term->count > 0 ) {
			$h .= '<section class="nz-sf-discover nz-sf-low"><div><h2>انتخاب اقتصادی‌تر</h2><p>طرح‌های مجموعه طلای کم‌اجرت را ببینید و قیمت نهایی هر قطعه را مقایسه کنید.</p></div>' . nz_sf_link( get_term_link( $term ), 'طلای کم‌اجرت', 'nz-sf-primary' ) . '</section>';
			break;
		}
	}
	$h .= '<section class="nz-sf-discover nz-sf-gift" id="nz-gifts"><div><h2>هدیه‌ای که به یاد می‌ماند</h2><p>طلا را متناسب با سلیقه و مناسبت انتخاب کنید. گزینه‌های بسته‌بندی و کارت تبریک در سبد خرید نمایش داده می‌شوند.</p></div><div class="nz-sf-pills">';
	$ts = get_terms( array( 'taxonomy' => 'nz_occasion', 'hide_empty' => true ) );
	if ( ! is_wp_error( $ts ) ) foreach ( $ts as $t ) $h .= nz_sf_link( add_query_arg( 'nz_occ', $t->slug, $u['shop'] ), $t->name );
	$h .= nz_sf_link( $u['shop'], 'انتخاب هدیه', 'nz-sf-primary', 'gift' ) . '</div></section>';
	$h .= '<section class="nz-sf-discover nz-sf-assist" hidden data-nz-assist-section><div><h2>در انتخاب طلا مردد هستید؟</h2><p>سلیقه، مناسبت یا بودجه‌تان را به دستیار نوزر بگویید.</p></div><button type="button" class="nz-sf-primary" data-nz-assistant>' . nz_sf_icon( 'chat' ) . 'گفت‌وگو با دستیار</button></section>';
	$h .= '<section id="nz-guide" class="nz-sf-guide"><h2>راهنمای خرید طلا</h2><details><summary>قیمت محصول چگونه مشخص می‌شود؟</summary><p>در صفحه محصول، قیمت و جزئیات محاسبه قابل مشاهده است. نرخ طلا متغیر است؛ مبلغ معتبر سفارش را در سبد خرید و تسویه‌حساب بررسی کنید.</p>' . nz_sf_link( $u['calc'], 'محاسبه‌گر قیمت طلا' ) . '</details><details><summary>چگونه قبل از خرید طرح را ببینم؟</summary><p>برای محصولات پشتیبانی‌شده از پرو مجازی با عکس استفاده کنید.</p>' . nz_sf_link( $u['try'], 'پرو مجازی' ) . '</details><details><summary>سفارش خود را از کجا پیگیری کنم؟</summary><p>وارد حساب کاربری شوید و بخش سفارش‌ها را بررسی کنید.</p>' . nz_sf_link( $u['account'], 'حساب کاربری' ) . '</details></section>';
	if ( $u['faq'] ) {
		$h = substr( $h, 0, strpos( $h, '<section id="nz-guide"' ) ) . '<section id="nz-guide" class="nz-sf-discover nz-sf-guide"><div><h2>راهنمای خرید و نگهداری طلا</h2><p>پاسخ پرسش‌های رایج و راهنماهای کاربردی.</p></div><div class="nz-sf-pills">' . nz_sf_link( $u['guide'], 'راهنمای طلا' ) . nz_sf_link( $u['faq'], 'سؤالات متداول' ) . '</div></section>';
	}
	return $h;
} );
/** Reuses the actual WoodMart wishlist implementation; no separate wishlist data. */
add_shortcode( 'nz_storefront_wishlist', function () {
	return shortcode_exists( 'woodmart_wishlist' ) ? do_shortcode( '[woodmart_wishlist]' ) : '<p>فهرست علاقه‌مندی‌ها در حال حاضر در دسترس نیست.</p>';
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! nz_sf_enabled() ) return;
	$d = get_stylesheet_directory();
	$u = get_stylesheet_directory_uri();
	wp_enqueue_style( 'nozar-storefront', $u . '/assets/nozar-storefront.css', array( 'nozar-child' ), filemtime( $d . '/assets/nozar-storefront.css' ) );
	wp_enqueue_script( 'nozar-storefront', $u . '/assets/nozar-storefront.js', array(), filemtime( $d . '/assets/nozar-storefront.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	// Configure the header rate link using a published page, never a hard-coded post ID.
	wp_add_inline_script( 'nozar-storefront', 'window.nzSfRateUrl=' . wp_json_encode( nz_sf_urls()['rate'] ) . ';', 'before' );
}, 1002 );

require_once __DIR__ . '/storefront-response.php';
