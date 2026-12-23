# Nozar Storefront 0.18.1 — deployment and QA

## Scope and compatibility
- Baseline: 0.17.2 (e899da2359f79534967086fa48f826d9ea2ae042). Product card rendering, product-page styles, product scripts, REST product endpoint, Gold Engine, addons, archives, WooCommerce purchase logic and plugin files were not edited.
- A separate inc/storefront.php enables a progressive replacement of WoodMart navigation with a compact brand wordmark, native search and taxonomy-driven category navigation. The parent header remains in the DOM as fallback until the replacement JS succeeds. Set NOZAR_KEEP_PARENT_NAV to true in wp-config.php to restore parent navigation (also disables discovery shortcodes). No redesign of product detail content.
- Cart badge reads WooCommerce cart and registers a standard AJAX fragment; no duplicated gold prices. Mobile bottom bar is not displayed on single product, checkout or Plus account, leaving their existing purchase/account controls available.
- Assistant uses existing .nza-fab (the plugin handles dialog, chat and API). Floating launch is hidden only when the alternate trigger exists on eligible mobile pages. Desktop retains its existing plugin launcher. No messages submitted.
- Brand text wordmark is a temporary design choice pending a final logo. Palette is scoped to the new navigation, footer and home shell to not recolor the product cards.
- Gift navigation uses populated nz_occasion terms; low-fee discovery only rendered for a category containing products. No invented stock, free premium packaging or legal/policy text.

## Install / DB content
1. Build the runtime theme directory as nozar-child/ with .htaccess, style.css, functions.php, assets/, fonts/, inc/. ZIP the directory. Upload at Appearance > Themes > Add New > Upload Theme; replace active Nozar Child. Staging version 0.18.1 verified installed.
2. On front page ID 168, use Gutenberg code editor to set content to design/home-0.18.0.html; save. Previous version design/home-0.17.1.html is the rollback content. The new layout preserves [nz_home_products] unmodified. Images/try-on ID in that content are staging-specific existing WordPress assets; update IDs/URLs on other installations.
3. On staging created published page ID 325, title «علاقه‌مندی‌ها», content [nz_storefront_wishlist] (delegates to registered woodmart_wishlist shortcode). Set Theme Settings > Shop > Wishlist > Wishlist page to that page (was incorrectly configured with an attachment). Existing list contents and share URL verified. On other installs create/choose a published page with that shortcode or map the existing WoodMart wishlist page; the child theme resolves published pages by title/slug or the WoodMart option, not by staging ID.
4. To roll back, install verified 0.17.2 ZIP, restore the 0.17.1 home content via WP revisions/editor. Wishlist setting fix is independently valid and may be retained; the fallback wrapper is supplied by 0.18.x, so use [woodmart_wishlist] directly if rolling back the child theme.

## Verification on staging (2026-12-23)
- WordPress upgrade: 0.17.2 -> 0.18.0 -> 0.18.1; successful result.
- Desktop 1363px: header 121px, responsive buttons hidden, menu opens and categories ordered women/men/children/low-fee/fantasy. New nav/brand/footer rendered; six existing homepage cards rendered; wishlist and cart links are actual pages.
- WordPress responsive preview at 320px (305px content viewport): body scroll width 305px (no horizontal overflow); image/text separate grid rows in hero; bottom bar 60px; icon buttons 44px. Category dialog opens/closes, search opens and focuses the search input. Assistant opened through bottom nav in 0.18.0; implementation unchanged in 0.18.1. No assistant message sent. Final cropped screenshot was unreliable; geometry measured directly.
- Wishlist: existing list item displayed by WoodMart shortcode; share URL points to the real page after updating settings.
- Single product: existing price 130,737,088 toman shown by product price component, add-to-cart and Try-On buttons remain, no order placed. Cart: existing item, gift add-ons and totals loaded; no modification to cart data.
- Local node --check passed for new JS; ZIP integrity passed; no independent PHP interpreter was available. Runtime tested through WordPress, not full checkout, real-device or Lighthouse/SEO measurement.
- Deferred: published privacy/returns/rebuy/shipping/customer support details need owner-approved facts, real product occasion assignments/low-fee inventory, genuine reviews, fully-tested stock notification and personalization, measurement/analytics consent and property setup, payment/OTP integration tests, and wider archive/account checkout usability testing. No third-party analytics script or fabricated reviews added.
