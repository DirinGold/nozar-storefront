<?php
/** Standalone fixture tests: php tests/storefront-response.php (PHP 7.4+). */
define( 'ABSPATH', __DIR__ );
function add_action() {}
require __DIR__ . '/../inc/storefront-response.php';
function check( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, $message . PHP_EOL ); exit( 1 ); }
}
$html = '<html><body class="home"><header class="whb-header"><div>old header</div></header>'
	. '<div class="page-title"><h1>خانه</h1></div><main><h1>hero</h1></main>'
	. '<footer class="wd-footer"><div class="widget">keep widget</div><div class="wd-copyrights">old credit</div></footer>'
	. '<div class="mobile-nav wd-side-hidden-nav"><div>old drawer</div></div><div class="wd-toolbar">old toolbar</div>'
	. '<script id="wd-mobile-navigation-js" src="mobile.js"></script><script id="cart-js">var x="<div class=wd-toolbar>";</script>'
	. '<!--nz-sf-header-start--><header id="nz-sf-header" tabindex="-1" hidden>new header</header><!--nz-sf-header-end-->'
	. '<nav class="nz-sf-bottom" id="nz-sf-bottom" hidden dir="rtl">bottom</nav>'
	. '<!--nz-sf-footer-start--><template id="nz-sf-footer-template"><div>new footer</div></template><!--nz-sf-footer-end--></body></html>';
$out = nz_sf_native_response( $html );
foreach ( array( 'data-nz-server-rendered="1"', 'class="nz-sf-active home"', 'keep widget', 'cart-js', 'new footer', '<h1>hero</h1>' ) as $expected ) {
	check( false !== strpos( $out, $expected ), 'Missing: ' . $expected );
}
foreach ( array( 'old header', 'old credit', 'old drawer', 'old toolbar', 'id="wd-mobile-navigation-js"', 'nz-sf-footer-template', 'class="page-title"' ) as $removed ) {
	check( false === strpos( $out, $removed ), 'Retained: ' . $removed );
}
$unexpected = str_replace( 'wd-copyrights', 'unknown-credit', $html );
check( $unexpected === nz_sf_native_response( $unexpected ), 'Unexpected markup must fall back byte-for-byte.' );
$duplicate = str_replace( '<main>', '<div class="wd-toolbar">duplicate</div><main>', $html );
check( $duplicate === nz_sf_native_response( $duplicate ), 'Ambiguous target must fall back byte-for-byte.' );
echo "Storefront response fixtures passed.\n";
