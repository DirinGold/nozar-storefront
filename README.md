# Nozar Storefront

Visual redesign of the Nozar gold-jewelry WooCommerce storefront on WoodMart.
Test site: https://test.irnshop.com (never touch the production site from this repo).

## Scope of this repo
- `design/` — mobile design boards (open the `.dc.html` files in a browser; `canvas.json` holds the board layout).
- `DECISIONS.md` — decisions made and questions still open.
- Repo root = WoodMart child theme `nozar-child` (`style.css`, `functions.php`, `assets/`, `fonts/`): CSS and small hooks only. The repo is deployed by Hostinger Git into `wp-content/themes/nozar-child`, so `.htaccess` files block `design/` and `*.md` from the public web.

WoodMart (parent theme) is licensed: **never commit it**. Theme Options live in the database: export them as JSON into `config/` when needed.

## Brand direction
Modern, minimal, premium, trustworthy. Warm ivory/white backgrounds, restrained gold, dark charcoal text.
Luxurious yet friendly (Persian: «خودمونی»). No excess gold/black, gradients, animations or promo clutter.
Persian, RTL, **mobile-first** (about 90% of customers use mobile).

Design tokens: ivory `#FAF7F2`, surface `#FFFFFF` / `#F3EEE6`, border `#E6DFD3`, ink `#1E1D1B`, ink-2 `#4A4640`, muted `#77716A`,
decorative gold `#B39260` (never for text), gold text `#8A6A3B`. Font: Vazirmatn. 4pt spacing, small radii (4px editorial, 8–12px cards).

## Hard rules
1. Do not modify Nozar Gold Engine pricing logic.
2. Do not merge Nozar AI Studio, Nozar Try-On or Nozar AI Assistant into the theme. They stay independent plugins and must keep working.
3. Prefer WoodMart built-in features; avoid extra plugins.
4. No change on the test site without explicit approval from the owner: say what will change, then wait for a go-ahead.
5. Home page is brand-first (not a marketplace look); category and product pages are shop-style.

## Integration risks to test (before any styling work)
- Gold Engine hooks into `woocommerce_single_product_summary` (priority 4 = daily rate notice, 25 = price breakdown `details.nozar-price-breakdown`). Try-On button is at priority 35. WoodMart Layout Builder may not fire this hook, so these can vanish.
- AI Studio storefront gallery may conflict with the WoodMart product gallery.
- Dynamic price must stay correct in product page, cart, mini-cart and WoodMart sticky add-to-cart.
- Persian/RTL correctness and mobile speed.
