# Nozar Storefront release log

## 0.17.0 — 2026-12-23
- Reconstructed the complete child theme from the verified 0.16.0 ZIP (matching commit 23955bc717f5a6f72b284006b27c7f965da652c8); preserved the original functions.php and loaded inc/home.php.
- Added homepage hero and trust sliders, dynamic WooCommerce category tabs and live-price featured product cards with REST search, type filtering and sorting.
- Scoped event handlers to the new home components and guarded missing WooCommerce products and category errors.
- WordPress homepage (ID 168) content is tracked in design/home-0.17.0.html; deploy separately in the code editor. Try-on copy accurately says upload a photo, not live camera.
- Installed on test.irnshop.com and verified home, search/filter/sort and matching product-page price. Full checkout and independent PHP lint not performed. No parent theme, plugins, or pricing logic changed.
- Build: stage only child theme runtime files (.htaccess, functions.php, style.css, assets/, fonts/, inc/) in nozar-child/ and ZIP. Keep design and repository documentation outside theme ZIP.
