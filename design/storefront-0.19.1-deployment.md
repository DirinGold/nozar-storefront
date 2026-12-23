# Nozar Storefront 0.19.1 — 2026-12-24
## Scope and rationale
Base: verified 0.18.1 (6fce84764a17248fa0bab99aebd860e3bb16e300). Staging only: https://test.irnshop.com/. No database/page edits, parent theme updates, plugin changes, single-product layout changes or Gold Engine pricing changes.
- Home featured cards (initial HTML and REST results): stored weight only; no category/type chip, making percentage, or redundant tax caption. Product title, actual WooCommerce price, toman, stock and purchase eligibility stay unchanged. Missing weight is omitted.
- Desktop native details mega menu: 170 ms fine-pointer hover, 220 ms delayed close, Escape/focus, native click/keyboard. Five live WooCommerce term groups, 27 real links on staging; mobile dialog unchanged. No invented URLs or assets.
- Home only: guarded response-time shell replacement eliminates the delivered duplicate WoodMart header, drawer, toolbar, copyright and hidden page title when exact element boundaries are present. Keeps wp_head, wp_footer, cart/wishlist, shell assets and footer wrapper. This is not a parent-hook removal: inaccessible parent PHP was not guessed; parent still computes its original markup. Other routes and unexpected markup use the existing progressive fallback.
- Builder dequeues restricted to a dedicated native home containing both Nozar shortcodes and no builder shortcodes. Product/cart/checkout pre-existing policy unchanged.
- Top rate strip reads Nozar_Rate_Provider::current() as the existing rate board does; stops executing other plugins' product-summary callbacks. When unavailable, last genuine recorded history tick (if valid) is visibly historical, timestamped Tehran time, and display-only. Never changes product/card prices or purchase permission.
- 0.19.1 hotfix: remove the exact observed wd-mobile-navigation-js script only after a successful server response transform; 0.19.0 produced a null classList error because the obsolete drawer was absent. Legacy fallback retains it.

## Deployment and verification
Installed 0.19.0 and then 0.19.1 via WordPress Appearance > Add themes > Upload > Replace existing. WordPress reported successful update, WoodMart parent 8.6.14 retained.
- Staging 1363 × 936 desktop: server-rendered header marker present; 0 old header/drawer/toolbar/copyright elements; one hero H1; no horizontal page overflow.
- All six home cards: only weight facts; actual price and toman shown. Sample NZ-000007: 4 g, 130,737,088 toman, matches visible product detail price. Product details retained title, specifications, gallery, add-to-cart and Try-On; no order placed.
- Current rate observed 24,904,200 toman/g. Historical unavailable branch not forced on staging; no plugin settings or rate data manipulated.
- Desktop mega menu opened on hover and click; Escape returned focus to summary, five groups and 27 links. Women's category link reached correct archive with six products. Final hotfix: hover reverified.
- Home search NZ-000007 returned one correct card, weight 4 g; reset restored six. Sorting control changed to light but asynchronous sorted order was not independently verified.
- Six of seven initially observed builder asset tags absent. One Revolution material-icons stylesheet remains in logged-in session; do not claim all assets removed or anonymous performance measured.
- After hotfix obsolete mobile script absent; no recurring WoodMart mobileNavigation error in latest browser logs (browser-extension errors unrelated).
- JS syntax (node --check), ZIP CRC integrity, baseline diff reviewed. PHP runtime exercised by actual WordPress requests; independent PHP CLI lint and standalone PHP fixture suite not run (no PHP binary in executor). Real mobile viewport/device, anonymous/cached page, checkout and payment not verified. No performance benchmark or full accessibility audit claimed.

## Rollback
Reinstall verified nozar-child-0.18.1.zip. No page content migration needed. NOZAR_KEEP_PARENT_RESPONSE disables the response adapter; NOZAR_KEEP_PARENT_NAV disables Nozar shell; NOZAR_KEEP_BUILDER_ASSETS restores builder assets. Set these constants only if needed by authorized administrator.
Final archive SHA-256: 39a930e95fcf48a770ea04ef8f43ebf1ba0ae778356195ca14ab3d8402972cb6
