# Decisions

## Decided
- Home page is brand-first: thin gold-rate strip, hero photo, photo category tiles, Try-On section, featured products, shop story, shop info.
- Try-On section on home: after categories, before featured products; big editorial image, label «تازه در نوزر · پرو مجازی», heading «قبل از خرید، روی خودتان ببینید», link «امتحان کنید» (must go only to products that support try-on).
- Product page: short description with «عیار · وزن» line; gallery ratio 6:5; price breakdown (ارزش طلا، اجرت ساخت، سود فروشنده، مالیات) in a collapsed drawer «نحوه‌ی محاسبه‌ی قیمت»; gold-rate box shows only «قیمت روز طلا: x تومان»;
  add-to-cart (about 60%) and virtual try-on (about 40%) side by side; sticky bottom bar has only price + add-to-cart and must submit the same main WooCommerce form.
- Try-On page: explanation, 3 steps, sample results (must be real plugin outputs), quota box, gallery of try-on-capable products, «گالری من».
- Try-On requires registration (mobile number + SMS code) because each try costs money. Quota logic lives in the Try-On plugin; the theme only shows messages.

## Open (needs owner input or test)
- Page builder: WoodMart installed with WPBakery; decide whether to use it or WoodMart native blocks.
- Persian vs Latin digits.
- Classic vs block checkout.
- Site-wide gold rate in header.
- Brand assets (logo, photos), founding year, shop address and hours, which trust claims are true.
- Quantity selector for unique pieces.
- Accountant confirmation of VAT on اجرت + سود.
- ~~Two-button row feasibility~~ Done: works via wrapper hooks (29/36) in nozar-child, no plugin change. Stacked layout is the fallback when no cart form is shown. See COMPAT-AUDIT.md.
- ~~WoodMart sticky add-to-cart with dynamic price~~ Tested: price matches. Note it is a second form, not the main one.

## Decisions added in 0.8.x
- **Do not enable WoodMart Layout Builder for products.** The classic single-product template fires `woocommerce_single_product_summary`, on which the Gold Engine rate notice (4), price breakdown (25) and Try-On button (35) depend. Layout Builder for products would remove those hooks.
- **Cart and checkout are WooCommerce block-based pages** (`wc-block-cart`, `wc-block-checkout`); style them via CSS and block variables, not classic templates.
- Colour layering (sitewide, via WoodMart variables): page `#F7F1E8`, alternating sections `#EFE6D8`, cards/header `#FBF8F3`, borders `#E3D8C6`, ink `#1E1D1B`. Pure `#FFFFFF` only on form fields and the add-to-cart button text. Gold text `#7A5C30`; `#B39260` is decorative only.
- Gold-rate strip reads the rate through the filter `nozar_child_gold_rate_18`; the theme never computes or hardcodes a rate. Until Gold Engine exposes an accessor, a marked placeholder is shown.
- Built zips are no longer committed (`dist/*.zip` ignored); deploy is via Hostinger Git.

## Decisions added in 0.11.0 (shop and category pages)
- **Price sort and price filter are not offered.** Tested on all 6 products: `?orderby=price` returned 29.6M, 53.6M, 7.4M, 328.9M, 32.5M, 131.5M (should ascend). Gold Engine prices are computed live; WooCommerce sorts on stored lookup prices. Direct `orderby=price|price-desc|rating` URLs fall back to the default order. Revisit if Gold Engine ever writes a stored price.
- Filters are server-side in the child theme (`inc/shop.php`): weight range on WooCommerce `_weight`, عیار on Gold Engine `_nozar_karat` (shown only when more than one value exists). Read-only; no Gold Engine code touched.
- «قابل پرو» filter/badge NOT built: `_nozar_tryon_approved` is "no" on every product, including 96 and 103 where the Try-On button does render, so that meta does not decide it. Needs the plugin's real rule.
- «کم‌اجرت» filter NOT built: no definition (threshold) exists; `_nozar_making_percent` is queryable once the owner names a threshold, or the top-level category «طلا کم اجرت» can be used.
- Load-more is a small script in the child theme (`assets/nozar-shop.js`): WoodMart's built-in load-more is a Theme Settings option that cannot be set or previewed from here. Real `/page/N/` links stay in the HTML (visually hidden) for crawlers.
- Archives get a canonical to the clean category/shop URL (Rank Math emitted none on archives); our tag is added only if no canonical is already in `<head>`.
- Category description (term description) is shown below the grid, collapsed; `<h1>` inside it is demoted to `<h2>`.

## Decisions added in 0.12.0 (owner asked for price filter and the sorts back)
- Supersedes the 0.11.0 note: price sort, price filter and discount sort are back, computed from the **live** `get_price()` (Gold Engine) for those requests only; WordPress then gets an ordered `post__in`. Cost grows with the number of products in the current result set (fine for hundreds; add a short transient if the catalogue gets large).
- Sorts offered: پیش‌فرض، ارزان‌ترین، گران‌ترین، پرفروش‌ترین (WooCommerce total_sales), بیشترین تخفیف (regular vs live price, only when the product is on sale), محبوب‌ترین (WooCommerce average rating).
- Every list puts in-stock products first.

## 0.13.0: home page redesign (mockup approved by owner)
- Page «خانه» (id 168) content is replaced with static sections (`design/home-0.13.0.html`): full-width hero, trust row, arched category photos, dark «قیمت شفاف» section, featured products (WooCommerce shortcode), occasions, budget chips (link to the shop price filter `pmin/pmax`, million toman), try-on, gift note. CSS is `.nz-h-*` in `assets/nozar.css`. Old slider shortcode and `.nz-home-*` CSS stay in the theme but are unused.
- The dark section lists the four price parts without percentages: the real split is computed by Gold Engine on the product page, so no number is invented on the home page.
- Occasion photos reuse product photos until real ones exist. Header does not overlay the hero (WoodMart header is kept as it is).
- Gold-rate strip made compact (32px high, 20px icon, same font size).

## 0.13.5: virtual try-on page
- Page «پرو مجازی» (id 208) content replaced (`design/tryon-page-0.13.5.html`): hero with photo, 3 step cards, try-on products (shortcode), photo tips, privacy card. Theme page title hidden on this page (`body.page-id-208`); our own h1 is the only h1 (`inc/headings.php` now demotes the theme's `entry-title` h1 whenever a page has two).

## 0.15.0 — Kids section
- Two product taxonomies registered by the child theme: «سن مناسب» (`nz_age`: نوزاد، ۱–۳، ۴–۷، ۸–۱۲) and «مناسبت» (`nz_occasion`). The owner ticks them in the product editor. They live in the theme: switching theme hides them (data stays in the DB).
- Kids tree is found by the top-level category named «طلا کودک»; girl/boy/baby by the words دختر / پسر / نوزاد in its child categories.
- Filters `?nz_age=` and `?nz_occ=` are generic taxonomy filters in inc/shop.php (kept on sort, shown as chips).
- Product page: age tags, gift box / card choice (adds the existing add-on products as separate cart lines), size guide (approximate values).
- Not built: name engraving (needs a price decision), chain length choice (needs variable products), WoodMart sticky add-to-cart is a theme setting.

## 0.16.0: gold-rate board and price calculator (built, not installed yet)
- Two shortcodes in `inc/gold.php`: `[nz_gold_board]` (page «تابلوی نرخ لحظه‌ای طلا») and `[nz_gold_calc]` (page «محاسبه‌گر قیمت طلا»). Each goes alone in its own WordPress page.
- Rate, profit and tax defaults are read from Gold Engine (`Nozar_Rate_Provider::current()`, `Nozar_Pricing::policy_from_settings()`). When the engine has no confirmed rate, no live rate is shown.
- Gold Engine stores only the latest rate, so the theme records each new one in the option `nz_gold_history` (400 days, plus 48 hours of intraday points). History starts on the day of installation; nothing is invented for earlier days. Test-mode (mock) rates are not recorded.
- The calculator uses the engine's formula and rounding (compared on 3000 random cases, no difference). Changing the rate there recalculates a what-if list of the shop's products inside that page only; real prices, cart and orders are not touched.
- Coin prices are not shown: Gold Engine has no source for them. 24k and mesghal are derived from the 18k rate.
