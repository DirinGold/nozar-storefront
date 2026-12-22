<?php
/**
 * Nozar Child: gold-rate board and gold price calculator (0.16.0).
 *
 *   [nz_gold_board]  live 18k rate, today / yesterday, chart, daily table
 *   [nz_gold_calc]   price calculator (raw + making + profit + tax) and a what-if list of the shop's products
 *
 * Read-only towards Gold Engine: the rate comes from Nozar_Rate_Provider::current() and the default percents from
 * Nozar_Pricing::policy_from_settings(). Gold Engine keeps only the latest rate, so this file writes down each new
 * rate it stores (option nz_gold_history) to be able to show yesterday and a chart. Real prices are never changed.
 */
defined( 'ABSPATH' ) || exit;

const NZ_GOLD_HISTORY    = 'nz_gold_history';
const NZ_GOLD_KEEP_DAYS  = 400;
const NZ_GOLD_TICK_GAP   = 300;     // seconds between two intraday points
const NZ_GOLD_KEEP_TICKS = 172800;  // intraday points are kept for 48 hours

/** Tehran calendar day (Y-m-d) of a Unix time. */
function nozar_child_gold_day( $ts ) {
	return ( new DateTimeImmutable( '@' . (int) $ts ) )->setTimezone( new DateTimeZone( 'Asia/Tehran' ) )->format( 'Y-m-d' );
}

/**
 * Pure function: adds one observation to the history.
 * days:  'Y-m-d' => [ open, high, low, close ]; ticks: [ [ unix, rate ], ... ].
 */
function nozar_child_gold_history_add( $history, $rate, $ts ) {
	$history = is_array( $history ) ? $history : array();
	$days    = isset( $history['days'] ) && is_array( $history['days'] ) ? $history['days'] : array();
	$ticks   = isset( $history['ticks'] ) && is_array( $history['ticks'] ) ? $history['ticks'] : array();
	$rate    = (int) round( (float) $rate );
	$ts      = (int) $ts;
	$last    = $ticks ? end( $ticks ) : null;
	if ( $rate <= 0 || $ts <= 0 || ( $last && $ts < $last[0] ) ) {
		return array( 'days' => $days, 'ticks' => $ticks );
	}

	$day = nozar_child_gold_day( $ts );
	if ( isset( $days[ $day ] ) ) {
		$d            = $days[ $day ];
		$days[ $day ] = array( $d[0], max( $d[1], $rate ), min( $d[2], $rate ), $rate );
	} else {
		$days[ $day ] = array( $rate, $rate, $rate, $rate );
	}
	ksort( $days );
	$days = array_slice( $days, -NZ_GOLD_KEEP_DAYS, null, true );

	if ( ! $last || $ts - $last[0] >= NZ_GOLD_TICK_GAP || nozar_child_gold_day( $last[0] ) !== $day ) {
		$ticks[] = array( $ts, $rate );
	}
	$ticks = array_values( array_filter( $ticks, function ( $t ) use ( $ts ) {
		return $t[0] >= $ts - NZ_GOLD_KEEP_TICKS;
	} ) );
	return array( 'days' => $days, 'ticks' => $ticks );
}

/** Gold Engine stored a rate: write it down. The mock (test mode) rate is not a real one and is skipped. */
function nozar_child_gold_record( $data ) {
	if ( ! is_array( $data ) || empty( $data['rate'] ) || empty( $data['fetched_at'] ) || 'mock' === ( $data['source'] ?? '' ) ) {
		return;
	}
	$old = get_option( NZ_GOLD_HISTORY, array() );
	$new = nozar_child_gold_history_add( $old, $data['rate'], $data['fetched_at'] );
	if ( $new !== $old ) {
		update_option( NZ_GOLD_HISTORY, $new, false );
	}
}
add_action( 'add_option_nozar_ge_rate_data', function ( $name, $value ) {
	nozar_child_gold_record( $value );
}, 10, 2 );
add_action( 'update_option_nozar_ge_rate_data', function ( $old, $value ) {
	nozar_child_gold_record( $value );
}, 10, 2 );

/** Everything the two pages show. rate is null while Gold Engine has no confirmed rate (same rule as product pages). */
function nozar_child_gold_data() {
	$rate = null;
	$at   = null;
	$src  = '';
	if ( class_exists( 'Nozar_Rate_Provider' ) ) {
		$cur = Nozar_Rate_Provider::current();
		if ( ! is_wp_error( $cur ) ) {
			$rate = (int) round( (float) $cur['rate'] );
			$at   = (int) $cur['fetched_at'];
			$src  = (string) ( $cur['source'] ?? '' );
		}
	}
	$h    = get_option( NZ_GOLD_HISTORY, array() );
	$days = array();
	foreach ( isset( $h['days'] ) ? $h['days'] : array() as $day => $v ) {
		$days[] = array_merge( array( $day ), $v );
	}
	return array(
		'rate'   => $rate,
		'at'     => $at,
		'source' => $src,
		'today'  => nozar_child_gold_day( time() ),
		'days'   => $days,
		'ticks'  => isset( $h['ticks'] ) ? $h['ticks'] : array(),
	);
}

/** Public, uncached JSON: the pages themselves may come from a page cache or CDN. */
add_action( 'rest_api_init', function () {
	register_rest_route( 'nozar/v1', '/gold', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$res = rest_ensure_response( nozar_child_gold_data() );
			$res->header( 'Cache-Control', 'no-store, max-age=0' );
			return $res;
		},
	) );
} );

/** Default percents of the calculator: Gold Engine's own settings. */
function nozar_child_gold_policy() {
	$p = class_exists( 'Nozar_Pricing' ) ? Nozar_Pricing::policy_from_settings() : array();
	return array(
		'making' => ! empty( $p['default_making_percent'] ) ? (float) $p['default_making_percent'] : 10.0, // example value only
		'profit' => isset( $p['profit_percent'] ) ? (float) $p['profit_percent'] : 7.0,
		'tax'    => isset( $p['tax_percent'] ) ? (float) $p['tax_percent'] : 10.0,
	);
}

/** Published in-stock gold products with the four values Gold Engine prices them from. */
function nozar_child_gold_products() {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return array();
	}
	$policy = class_exists( 'Nozar_Pricing' ) ? Nozar_Pricing::policy_from_settings() : array();
	$ids    = get_posts( array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array( array( 'key' => '_nozar_weight', 'value' => 0, 'compare' => '>', 'type' => 'DECIMAL(10,3)' ) ),
	) );
	$out = array();
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p || ! $p->is_in_stock() || ! $p->is_visible() ) {
			continue;
		}
		$m     = $p->get_meta( '_nozar_making_percent' );
		$f     = $p->get_meta( '_nozar_profit_percent' );
		$out[] = array(
			'name'   => $p->get_name(),
			'url'    => get_permalink( $id ),
			'img'    => (string) get_the_post_thumbnail_url( $id, 'woocommerce_gallery_thumbnail' ),
			'weight' => (float) $p->get_meta( '_nozar_weight' ),
			'karat'  => (float) ( $p->get_meta( '_nozar_karat' ) ? $p->get_meta( '_nozar_karat' ) : 18 ),
			'making' => '' === $m || null === $m ? (float) ( $policy['default_making_percent'] ?? 0 ) : (float) $m,
			'profit' => '' === $f || null === $f ? (float) ( $policy['profit_percent'] ?? 0 ) : (float) $f,
		);
	}
	return $out;
}

/** Address of the published page that carries a shortcode, or ''. */
function nozar_child_gold_page_url( $shortcode ) {
	$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 's' => '[' . $shortcode, 'no_found_rows' => true ) );
	return $pages ? (string) get_permalink( $pages[0] ) : '';
}

function nozar_child_gold_json( $id, $data ) {
	return '<script type="application/json" id="' . esc_attr( $id ) . '">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . '</script>';
}

/* ---- Pages ---- */
function nozar_child_is_gold_page() {
	$post = is_singular() ? get_post() : null;
	return $post && ( has_shortcode( $post->post_content, 'nz_gold_board' ) || has_shortcode( $post->post_content, 'nz_gold_calc' ) );
}
add_filter( 'body_class', function ( $c ) {
	if ( nozar_child_is_gold_page() ) {
		$c[] = 'nz-gold-page';
	}
	return $c;
} );
add_action( 'wp_enqueue_scripts', function () {
	if ( ! nozar_child_is_gold_page() ) {
		return;
	}
	$dir = get_stylesheet_directory();
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style( 'nozar-child-gold', $uri . '/assets/nozar-gold.css', array( 'nozar-child' ), filemtime( $dir . '/assets/nozar-gold.css' ) );
	wp_enqueue_script( 'nozar-child-gold', $uri . '/assets/nozar-gold.js', array(), filemtime( $dir . '/assets/nozar-gold.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}, 1001 );

add_shortcode( 'nz_gold_board', function () {
	$calc = nozar_child_gold_page_url( 'nz_gold_calc' );
	$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
	ob_start();
	?>
<div class="nz-g" id="nz-gold-board" data-api="<?php echo esc_url( rest_url( 'nozar/v1/gold' ) ); ?>">
	<section class="nz-g-band">
		<div class="nz-g-in">
			<div class="nz-g-head">
				<div>
					<h1>تابلوی نرخ لحظه‌ای طلا</h1>
					<p class="nz-g-unit">هر گرم طلای ۱۸ عیار</p>
					<p class="nz-g-now"><strong data-g="rate">—</strong> <span>تومان</span></p>
					<p class="nz-g-delta" data-g="delta" hidden></p>
				</div>
				<p class="nz-g-time"><i aria-hidden="true"></i><span data-g="time" role="status">در حال خواندن نرخ…</span></p>
			</div>
			<div class="nz-g-chartbar">
				<h2 data-g="chart-title">روند نرخ</h2>
				<div class="nz-g-tabs" role="group" aria-label="بازه‌ی نمودار">
					<button type="button" data-range="1">امروز</button><button type="button" data-range="7">۷ روز</button><button type="button" data-range="30">۱ ماه</button><button type="button" data-range="90">۳ ماه</button><button type="button" data-range="365">۱ سال</button>
				</div>
			</div>
			<div class="nz-g-chart" data-g="chart" tabindex="0" role="img" aria-label="نمودار نرخ هر گرم طلای ۱۸ عیار"><svg aria-hidden="true"></svg><div class="nz-g-tip" hidden><b></b><span></span></div><p class="nz-g-empty" hidden>نمودار این بازه با ثبت نرخ‌های بعدی کامل می‌شود.</p></div>
		</div>
	</section>

	<section class="nz-g-in nz-g-days" aria-label="امروز و دیروز">
		<dl>
			<div class="is-main"><dt>امروز</dt><dd data-g="today">—</dd></div>
			<div class="is-main"><dt data-g="prev-label">دیروز</dt><dd data-g="prev">—</dd></div>
			<div><dt>کمترین امروز</dt><dd data-g="low">—</dd></div>
			<div><dt>بیشترین امروز</dt><dd data-g="high">—</dd></div>
		</dl>
	</section>

	<section class="nz-g-in nz-g-two">
		<div>
			<h2>نرخ روزهای گذشته</h2>
			<table class="nz-g-table">
				<thead><tr><th scope="col">روز</th><th scope="col">آخرین نرخ</th><th scope="col">تغییر</th><th scope="col">کمترین</th><th scope="col">بیشترین</th></tr></thead>
				<tbody data-g="rows"></tbody>
			</table>
			<button type="button" class="nz-g-more" data-g="more" hidden>روزهای بیشتر</button>
		</div>
		<aside>
			<h2>با همین نرخ</h2>
			<dl class="nz-g-eq">
				<div><dt>هر گرم ۲۴ عیار</dt><dd data-g="k24">—</dd></div>
				<div><dt>مثقال ۱۷ عیار</dt><dd data-g="mesghal">—</dd></div>
				<div><dt>۵ گرم ۱۸ عیار</dt><dd data-g="g5">—</dd></div>
				<div><dt>۱۰ گرم ۱۸ عیار</dt><dd data-g="g10">—</dd></div>
			</dl>
			<p class="nz-g-note">این چهار عدد از نرخ ۱۸ عیار حساب شده و فقط ارزش طلای خام است؛ اجرت، سود و مالیات ندارد.</p>
			<p class="nz-g-links"><?php if ( $calc ) : ?><a class="nz-h-btn nz-h-btn--dk" href="<?php echo esc_url( $calc ); ?>">محاسبه‌ی قیمت نهایی</a><?php endif; ?><?php if ( $shop ) : ?><a class="nz-g-link" href="<?php echo esc_url( $shop ); ?>">دیدن محصولات</a><?php endif; ?></p>
		</aside>
	</section>
	<?php echo nozar_child_gold_json( 'nz-gold-data', nozar_child_gold_data() ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</div>
	<?php
	// One line per block: wpautop must not put <p>/<br> between the elements.
	return preg_replace( '/>\s*\n\s*</', '><', trim( ob_get_clean() ) );
} );

add_shortcode( 'nz_gold_calc', function () {
	$p     = nozar_child_gold_policy();
	$board = nozar_child_gold_page_url( 'nz_gold_board' );
	$field = function ( $id, $label, $unit, $value ) {
		return '<div class="nz-c-field"><label for="nz-c-' . $id . '">' . $label . '</label><span class="nz-c-input"><input id="nz-c-' . $id . '" type="text" inputmode="decimal" autocomplete="off" dir="ltr" value="' . esc_attr( nozar_child_fa_digits( $value ) ) . '"><i>' . $unit . '</i></span></div>';
	};
	ob_start();
	?>
<div class="nz-g" id="nz-gold-calc" data-api="<?php echo esc_url( rest_url( 'nozar/v1/gold' ) ); ?>">
	<div class="nz-g-in">
		<header class="nz-c-head">
			<h1>محاسبه‌گر قیمت طلا</h1>
			<p>تغییر نرخ هر گرم طلای ۱۸ عیار در این ابزار، قیمت تمام محصولات فروشگاه را به‌صورت زنده به‌روزرسانی می‌کند.</p>
		</header>
		<div class="nz-c-grid">
			<form class="nz-c-form" novalidate>
				<div class="nz-c-rate">
					<div class="nz-c-ratehead"><label for="nz-c-rate">نرخ هر گرم طلای ۱۸ عیار</label><button type="button" data-c="reset" hidden>برگشت به نرخ امروز</button></div>
					<span class="nz-c-input nz-c-input--big"><input id="nz-c-rate" type="text" inputmode="numeric" autocomplete="off" dir="ltr"><i>تومان</i></span>
					<input id="nz-c-slider" type="range" aria-label="تغییر نرخ هر گرم طلای ۱۸ عیار">
					<p class="nz-c-ends"><span data-c="min"></span><span data-c="diff" role="status"></span><span data-c="max"></span></p>
				</div>
				<div class="nz-c-fields"><?php
					echo $field( 'weight', 'وزن طلا', 'گرم', 5.5 ) . $field( 'making', 'اجرت ساخت', 'درصد', $p['making'] ) . $field( 'profit', 'سود فروشنده', 'درصد', $p['profit'] ) . $field( 'tax', 'مالیات', 'درصد', $p['tax'] ); // phpcs:ignore WordPress.Security.EscapeOutput
				?></div>
				<p class="nz-g-note">مالیات فقط روی اجرت و سود حساب می‌شود، نه روی ارزش طلا.</p>
				<p class="nz-c-error" data-c="error" role="alert" hidden></p>
			</form>
			<section class="nz-c-bill" aria-label="نتیجه‌ی محاسبه">
				<p class="nz-c-totallabel">مبلغ نهایی</p>
				<p class="nz-c-total"><output data-c="total" for="nz-c-rate nz-c-weight nz-c-making nz-c-profit nz-c-tax">—</output> <span>تومان</span></p>
				<div class="nz-c-bar" aria-hidden="true"><i data-part="raw"></i><i data-part="making"></i><i data-part="profit"></i><i data-part="tax"></i></div>
				<dl>
					<div data-part="raw"><dt>ارزش طلای خام</dt><dd data-c="raw">—</dd></div>
					<div data-part="making"><dt>اجرت ساخت</dt><dd data-c="making">—</dd></div>
					<div data-part="profit"><dt>سود فروشنده</dt><dd data-c="profit">—</dd></div>
					<div data-part="tax"><dt>مالیات</dt><dd data-c="tax">—</dd></div>
				</dl>
				<p class="nz-c-per" data-c="per"></p>
			</section>
		</div>
		<section class="nz-c-products" data-c="products" hidden>
			<h2>محصولات فروشگاه با این نرخ</h2>
			<p class="nz-g-note">این قیمت‌ها برای مقایسه است. قیمت خرید همیشه با نرخ روز نوزر حساب می‌شود.</p>
			<ul data-c="list"></ul>
			<button type="button" class="nz-g-more" data-c="more" hidden>محصولات بیشتر</button>
		</section>
		<?php if ( $board ) : ?><p class="nz-c-board"><a class="nz-g-link" href="<?php echo esc_url( $board ); ?>">تابلوی نرخ لحظه‌ای طلا</a></p><?php endif; ?>
	</div>
	<?php
	$d = nozar_child_gold_data();
	echo nozar_child_gold_json( 'nz-calc-data', array( 'rate' => $d['rate'], 'at' => $d['at'], 'tax' => $p['tax'], 'products' => nozar_child_gold_products() ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	?>
</div>
	<?php
	return preg_replace( '/>\s*\n\s*</', '><', trim( ob_get_clean() ) );
} );
