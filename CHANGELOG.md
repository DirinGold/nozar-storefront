# Nozar Storefront release log

## 0.17.0 — 2026-12-23
- Reconstructed the complete child theme from the verified 0.16.0 ZIP (matching commit 23955bc717f5a6f72b284006b27c7f965da652c8); preserved the original functions.php and loaded inc/home.php.
- Added homepage hero and trust sliders, dynamic WooCommerce category tabs and live-price featured product cards with REST search, type filtering and sorting.
- Scoped event handlers to the new home components and guarded missing WooCommerce products and category errors.
- WordPress homepage (ID 168) content is tracked in design/home-0.17.0.html; deploy separately in the code editor. Try-on copy accurately says upload a photo, not live camera.
- Installed on test.irnshop.com and verified home, search/filter/sort and matching product-page price. Full checkout and independent PHP lint not performed. No parent theme, plugins, or pricing logic changed.
- Build: stage only child theme runtime files (.htaccess, functions.php, style.css, assets/, fonts/, inc/) in nozar-child/ and ZIP. Keep design and repository documentation outside theme ZIP.

## 0.17.1 — 2026-12-23
- User feedback: excessive mobile spacing, oversized product cards and redundant navigation/rate/budget sections. Root cause confirmed in live DOM: WoodMart 20px section margin, automatic BR nodes between shortcodes and large per-section padding. Scoped CSS override removes these without affecting shop/product pages.
- Women's home tab shows ring, bracelet, necklace, earring, pendant and a More card pointing to the women's category archive. No standalone all-women link. Other tabs unchanged.
- Compact portrait cards in a native RTL horizontal rail: mobile basis calculated for 2.5 cards; four desktop cards; thumbnail-sized images, visible final price/toman and WooCommerce add-to-cart action. Search/filter/sort resets rail position. Removed redundant detail and shop links; retained pagination when needed.
- Header retains live gold rate, product cards retain the actual final price. Removed duplicate rate and homepage budget section (the shop's underlying filter remains intact).
- Installed on the test site, including page 168 content from design/home-0.17.1.html. Verified six links, no duplicate rate/budget/shop CTA, zero section margins, hidden BR nodes and ascending price sorting. Desktop browser measured category section from 763px to 316px; product section from 1254px to 685px. Mobile actual-device visual verification and complete checkout are pending. JavaScript syntax and ZIP integrity checked; independent PHP lint unavailable locally.
- Rollback: reinstall 0.17.0 package and restore design/home-0.17.0.html to the homepage, or use the WordPress page revision. Gold Engine and product-page logic unchanged.

## 0.17.2 — 2026-12-23
- Fix overlapping homepage product search and sort controls. Live DOM showed input content-box sizing added 38px beyond its track. Enforce scoped border-box, 44px equal heights, bounded labels, short placeholder, and stacked controls at viewport widths <=340px. No CSS outside homepage product tools affected.
- Fix product detail spec chips: use centered inline-flex for all four chips, consistent box sizing and minimum heights; remove double category-link padding and inherited mobile min-height mismatch. Product title, pricing and purchase logic unchanged.
- Installed on the staging site; measured desktop control gap 6px and no overlap; WordPress mobile preview at 320px showed both controls 275px wide and 44px high, no overlap. Product chips measured 44px each on mobile, text center offsets within 1px. ZIP integrity passes. WordPress page content unchanged. Physical device verification not performed.


## 0.18.0 / 0.18.1 — 2026-12-23
- Add an isolated Nozar storefront shell (temporary typographic wordmark, compact header, real taxonomy-based navigation, responsive native dialog/search, intuitive five-item bottom bar, and WooCommerce AJAX cart count). Parent DOM retained as progressive fallback; rollback flag documented.
- Move the trust section below discovery and gift guidance; preserve the exact featured product shortcode and all product-card/product-detail CSS/JS and pricing. Link only genuine populated occasion/low-fee terms; no unverified promises.
- Replace parent footer credit with actual purchase/help/account links; add clickable rate board, purchase FAQ and assistant entry. Keep the existing assistant plugin and avoid floating overlay on eligible mobile pages.
- Repair broken WoodMart wishlist attachment setting by creating a real wishlist page (DB configuration recorded separately). Existing wishlist and share link verified.
- 0.18.1 live QA refinement: hide mobile controls on desktop, size icon buttons, separate mobile hero image from copy, reorder category menu, fix icon accessibility names and skip links, hide obsolete mobile drawer from accessibility tree.
- Deployed 0.18.1 to staging, verified desktop and 320px preview, existing product price, cart, menu, search, wishlist and assistant launch. No checkout submission or pricing/Gold Engine/plugin changes. See design/storefront-0.18.1-deployment.md for scope, rollback and remaining checks.


## 0.19.1 — 2026-12-24
- Home-only weight metadata, actual price retained; desktop hover/click/keyboard mega menu built from WooCommerce categories.
- Native homepage response replacement removes duplicate parent navigation/footer credits and title before delivery; guarded fallback and scoped builder asset exclusions. Fix obsolete WoodMart mobile-navigation script on successful replacement.
- Read-only canonical rate accessor and clearly timestamped historical display fallback; no pricing, checkout or product-detail logic changes.
- Deployed 0.19.0 and 0.19.1 on staging; desktop, home search, price parity, category link and menu verified. No actual-device mobile or checkout test; one admin-session Revolution style remains. See design/storefront-0.19.1-deployment.md for full validation and rollback.

## 0.20.0 — 2026-12-25
- Add native WordPress educational guide archive, article-category archive and single-post layout. Standard posts and categories remain the editorial source; no extra plugin or custom content database.
- Add a responsive, RTL reading layout with category links, excerpts, featured images, updated/published dates, estimated reading time, in-memory H2/H3 table of contents, and related posts.
- Point the storefront's «راهنمای طلا» links at the configured WordPress Posts page. The existing homepage FAQ remains a separate purchase FAQ.
- On test.irnshop.com, publish the empty «راهنمای طلا» page and assign it as Settings > Reading > Posts page. Confirm the live archive, empty state, header link and footer link render with theme 0.20.0.
- No article text or extra categories seeded; article and category templates require actual editorial content for full end-to-end validation. See design/storefront-0.20.0-guides.md.

## 0.21.0 / 0.21.1 — 2026-12-25
- Add four editable informational pages with shared RTL template and initial copy; one-time authenticated setup creates only missing pages. Sample terms are clearly provisional and are not assigned to checkout.
- Add customer-service footer navigation, mobile contact/FAQ links and compact homepage layout/guide CTA. Retain all six featured products and purchasing information.
- Prioritize the native Try-On gallery in both WoodMart Plus account menus; add prominent dashboard gallery CTA, suppress redundant recent-product list and low-value menu links without deleting endpoints or data.
- Installed both versions on staging, verified all four pages, FAQ accordion, gallery CTA and both menus, homepage sections and links. Preserve product detail, checkout and Gold Engine. See design/storefront-0.21.1-customer.md for limitations and rollback.

## Rollback to 0.19.1 — 2026-12-25
- At the owner's request, reverted today's 0.20.0 and 0.21.1 storefront changes to the verified pre-change 0.19.1 runtime (commit e22987a04b755d3a91d8a1bbc2153b06a644db91). Previous development and release history remain intact.
- Installed the verified 0.19.1 theme ZIP on test.irnshop.com; retained static front page ID 168 and restored the posts-page setting to none. The five pages created today (353, 356–359) were returned to draft, not deleted.
- Live homepage verified: original three-item guide restored; no new customer-page stylesheet or footer customer-services section. No product-page templates, Gold Engine logic, plugins, orders or product records were modified by the rollback.

## 0.19.1 homepage content correction — 2026-12-25
- User identified the unwanted standalone assistant promotion and three-question purchase guide still present after rollback. Root cause: the pre-existing `[nz_home_discover]` shortcode rendered both sections as well as the gift block.
- On staging, updated WordPress page 168 only: replaced the bundled shortcode with the currently rendered gift block (preserved its link and content). The floating AI Assistant, Try-On, category and product sections, trust cards, product data and Gold Engine remain unchanged. The exact deployed page body is in `design/home-0.19.1-corrected.html`.
- Verified anonymously on the live desktop homepage after clearing WordPress object cache: both unwanted sections absent, gift section present. The existing theme still contains three guide-anchor links in its header/dialog/footer; removing those requires a separate deployed theme adjustment. No source-runtime changes in this commit.

## 0.19.2 — 2026-12-25
- Restyle the logged-in account panel for mobile and desktop without changing WoodMart Plus routes, forms, orders, or Try-On data.
- Raise «گالری من» on the dashboard and in the account menu. On phones, replace the side drawer tab with an in-page account menu.
- Remove «اطلاعیه‌ها» and «کدهای تخفیف» from the main account panel and menu. Their endpoints stay available, and both links are shown on the account-details page.
- Login/register, product pages, checkout, Gold Engine pricing, and plugins are unchanged. Staging later received this version from the owner ZIP install.

## 0.19.3 — 2026-12-25
- Restyle the logged-in account panel to the existing Nozar account language: ivory ground, surface cards, 16px radius, gold text links, and the same ink buttons.
- Keep the live palette unchanged: `#F7F1E8`, `#FBF8F3`, `#EFE6D8`, `#E3D8C6`, `#1E1D1B`, `#4A4640`, `#77716A`, `#B39260`, `#7A5C30`.
- Raise «گالری من» as a quiet card with a gold rule, and show the mobile account menu as one list under it. Notices and discount codes stay off the main panel.
- Login/register, product pages, checkout, Gold Engine pricing, and plugins are unchanged. Staging later received this version.

## 0.19.4 — 2026-12-25
- Rebuild the signed-in account panel to the approved ivory, white, and gold mockup: compact header, real customer greeting, gallery card, function tiles, latest order, collapsible extra links, and a quiet logout.
- Read the greeting, latest order, product image, and download availability from the current customer. Gallery artwork comes from the customer's own Try-On gallery when an image is present.
- Keep WooCommerce, WoodMart Plus, and Try-On endpoints. Hide downloads from the main navigation only when the customer has no downloads.
- Apply the same account colors and navigation to signed-in account subpages. Homepage, product pages, checkout, authentication, Gold Engine, and plugins are unchanged.
- Staging still serves 0.19.3. Theme file edits are disabled on the host (`DISALLOW_FILE_EDIT`), so this version is packaged for install and is not live yet.
