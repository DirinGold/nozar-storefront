# Phase 2: compatibility audit (test.irnshop.com, WoodMart 8.6.14, WooCommerce 11.3.2)

Method: read-only HTTP + headless Chromium (390px, fa-IR) + read-only MCP abilities. No plugin code was read or changed.

| # | Item | Result | Evidence |
|---|------|--------|----------|
| 1 | `woocommerce_single_product_summary` fires; Gold Engine 4 / 25 and Try-On 35 render | PASS | `wd-builder-off` body class (classic hooks). `.nozar-daily-gold-rate`, `details.nozar-price-breakdown`, `.nozar-tryon-cta` present in order. **Do not enable WoodMart Layout Builder for products** (hooks would vanish). |
| 2 | Dynamic price in product, cart, mini-cart, sticky | PASS (item price) | Same value in product page, sticky bar, `/cart/`, `/checkout/`, mini-cart fragment and Store API. Final order total (shipping/tax) and order completion not tested. |
| 3 | AI Studio gallery vs WoodMart gallery | PASS with minor bug | `gallery.js` only adds a counter and assumes FlexSlider (`.flex-active-slide`); WoodMart uses `wd-active`, so the counter never updates. Hidden by CSS in nozar-child. |
| 4 | Try-On beside add-to-cart (60/40) without touching the plugin | PASS | `.nz-buy-row` wrapper via hooks at priority 29 and 36 (simple products), CSS grid 3fr/2fr. Stacked fallback applies when the cart form is absent. Try-On label is long in test mode and wraps to 3 lines in the 40% cell. |
| 5 | RTL / Persian on product, cart, checkout | PASS | `dir=rtl lang=fa-IR`, no horizontal scroll, Vazirmatn applied. Cart and checkout are **block** based (not classic). |
| 5b | Mobile speed (Slider Revolution, WPBakery) | FIXED | Their assets are dequeued on product/cart/checkout (switch: `NOZAR_KEEP_BUILDER_ASSETS`). Core Web Vitals not measured. |

## Findings to keep in mind
- **Gold Engine fail-closed:** when the online gold rate is unavailable the product page shows `.nozar-rate-warning`, no price and no cart form (observed once, recovered within ~1 min). Cause of the outage unknown.
- The sticky add-to-cart for simple products is a **second** `form.cart` (not the main form). Both post `add-to-cart=<id>`; the price shown is fixed at page load.
- Home page `/` was served from a stale Hostinger CDN copy rendered by theme `ipsum` (age ~2 days, `max-age=604800`). Purge CDN cache after changing the home page.
- Cart/checkout redirect: `/checkout/` redirects to `/cart/` when the cart is empty.

## Not done / needs owner input
Real logo and photos; shop address/hours/trust claims; real category names (only "Uncategorized"); «عیار · وزن» line (Gold Engine karat meta key unknown); site-wide gold-rate strip; assigning the menu to locations and setting the static front page (wp-admin).
