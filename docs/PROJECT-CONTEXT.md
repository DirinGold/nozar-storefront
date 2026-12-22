# Project context — nozar-storefront

**خلاصه:** قالب فرزند WoodMart برای ظاهر فروشگاه است. قالب واقعی نسخه‌ی 0.15.2 روی شاخه‌ی `claude/nice-ramanujan-robye4` است و با سایت تست برابر است. شاخه‌ی `main` فقط طرح‌ها و تصمیم‌های اولیه را دارد. تست خودکار ندارد.

## Where the code is

- **Read branch `claude/nice-ramanujan-robye4` (`c5022a9`).** It holds the whole theme, 64 commits ahead of `main`, and merges without conflict. Its 18 theme files are identical to the site copy.
- `main` has only `design/`, `README.md` and `DECISIONS.md`. There is no theme code on it.
- The site takes the theme through Hostinger Git, with the repository root as the theme folder. Which branch and trigger Hostinger uses was not checked, so treat every push to the theme branch as a possible site change.
- WoodMart itself is licensed and must never be committed.

## What was done

| When | Version | Work |
|---|---|---|
| 2026-12-16 to 17 | | Design of home, product and try-on pages with the owner |
| 2026-12-19 | 0.1 to 0.10 | Theme base, colours, fonts, header, product page, gold-rate strip |
| 2026-12-20 | 0.11 to 0.13.8 | Category pages, live-price filter and sorting, gift box and card, new home page, try-on page, account pages, hiding internal price details from customers |
| 2026-12-21 | 0.15 to 0.15.2 | Kids section with age and occasion |

## How it works

| File on the theme branch | Job |
|---|---|
| `functions.php` | Assets, header, gold-rate strip, hero slider |
| `inc/shop.php` | Category pages, filters and sorting on the live price |
| `inc/addons.php` | Gift box (`NZ-BOX-*`) and greeting card (`NZ-CARD*`) as ordinary products |
| `inc/kids.php` | Kids section, taxonomies `nz_age` and `nz_occasion` |
| `inc/orders.php` | Hides internal price labels from customers |
| `inc/headings.php` | One `h1` per page |

Home and try-on page contents live in the WordPress database. `design/home-0.13.0.html` and `design/tryon-page-0.13.5.html` are copies of what was put there; the live pages were not compared.

## Decisions to respect

- WoodMart with a child theme; no theme from scratch and no WoodMart demo import.
- Mobile first, Persian, right to left. Warm cream background, restrained gold.
- Pricing, try-on and assistant logic stays in their plugins. The theme only displays.
- **WoodMart Layout Builder for products stays off,** or price, breakdown and the try-on button disappear.
- Making charge, seller profit and tax are shown separately, in a drawer. An earlier wish to hide profit was withdrawn.
- Price sorting was removed in 0.11 and came back in 0.12 on the live price. `DECISIONS.md` on the theme branch records both.

## Tests

There is no automated suite and no CI. On 2026-12-22 only the syntax of the PHP and JavaScript files was checked, without errors. `COMPAT-AUDIT.md` on the theme branch lists manual checks on the test site. A full order with shipping and tax has not been tested.

## Known problems in this repository

1. **Budget links on the home page do nothing:** they use `pmin`/`pmax`, but the filter reads `nz_pmin`/`nz_pmax` (`design/home-0.13.0.html`, `inc/shop.php`).
2. All occasion cards on the home page lead to `/shop/`.
3. Picture addresses and some page ids are tied to the test site and will break on another domain.
4. The gold-rate strip reads Gold Engine's printed text. A wording change there breaks it.
5. The gift box blocks order import in accounting (first cross-repository problem above).
6. The home page mentions the phone camera, but the released try-on works with a photo.
7. The comment at the top of `inc/shop.php` still says price sorting does not exist.

Still needed from the owner: logo and real photos, shop address and hours, and confirmation of the trust claims (insured shipping, authenticity guarantee, official invoice, free gift card, child-safe clasps).

## The Nozar system in one page

Nozar is a small gold-jewelry shop with an online store and a physical shop. Six repositories make one system. State on 2026-12-22, when every site copy below was compared file by file with git:

| Repository | What it is | On the test site | Matching code |
|---|---|---|---|
| `nozar-storefront` | WoodMart child theme `nozar-child` | 0.15.2 | branch `claude/nice-ramanujan-robye4` (`c5022a9`), **not merged** |
| `nozar-gold-engine` | live gold pricing for WooCommerce | 0.2.5-rc3 | pull request 1 (branch `claude/project-thread-rxvpz3`) |
| `nozar-accounting` | standalone accounting web app for the shop | not checked | `main` is M12b |
| `nozar-accounting`, folder `wp-bridge/` | WordPress plugin that links store and accounting | 0.4.0 | pull request 1 (branch `claude/project-thread-rxvpz3`) |
| `nozar-ai-studio` | AI product text and pictures, WooCommerce drafts | 0.4.28 | commit `e99ab7e`; branch `claude/vigilant-mayer-cw698m` is one version ahead (0.4.29), **not merged** |
| `nozar-try-on` | virtual try-on | 0.4.7 | branch `claude/vigilant-mayer-cw698m` (`ed21b7d`), **not merged** |
| `nozar-ai-assistant` | Persian sales chat widget | 0.6.1 | `main` (`c98ce55`) |

A second plugin, Nozar AR Lab 0.1.1 (live earring prototype), is also active on the test site. Its source is `labs/ar-earring/` on branch `lab/ar-earring` of `nozar-try-on`; the installed copy was not compared.

- **Test site:** https://test.irnshop.com, with WordPress 7.2, PHP 8.5, WooCommerce 11.3.2 and WoodMart. The production shop must not be touched.
- **How the parts connect:** Gold Engine computes prices from product meta. AI Studio creates products as drafts and never writes prices. The theme and the assistant only read. The bridge sends products and paid orders to accounting and brings back pieces sold in the shop.
- **Direction already decided:** an independent Nozar core is the system of record, and WooCommerce is a sales channel. The accounting app plays that role today. Reservation of a piece during payment, daily reconciliation and multi-branch support are not built.

### Contracts that cross repositories

Changing one of these in one repository breaks another. Names stay as they are unless there is a data migration.

| Contract | Written by | Read by |
|---|---|---|
| `_nozar_weight`, `_nozar_karat`, `_nozar_making_percent`, `_nozar_profit_percent` | AI Studio, Gold Engine product form | Gold Engine, theme, bridge |
| `_nozar_has_stone` | AI Studio, bridge | bridge |
| `_nzai_tryon_image_id` | AI Studio | Try-On |
| `_nozar_tryon_*` | Try-On | Try-On |
| `_nozar_order_ref` on orders; `_nozar_quote_*`, `_nozar_formula_version`, `_nozar_rate_source` on order lines | Gold Engine | reserved for order reconciliation; the bridge does not send them yet |
| Persian price labels on order lines | Gold Engine | theme (`inc/orders.php` hides the internal ones from customers) |
| Text «قیمت روز طلا» printed at hook priority 4 | Gold Engine | theme gold-rate strip |
| Hook `woocommerce_single_product_summary`: 4 rate, 25 price breakdown, 35 try-on button | Gold Engine, Try-On | theme layout; WoodMart Layout Builder for products must stay off |
| SKUs `NZ-BOX-*`, `NZ-CARD*` | theme gift add-ons | theme; **not handled by the bridge or accounting** |
| Signed messages `product.sync`, `order.paid`, `order.cancelled`, `stock.pull` | bridge | accounting `app/bridge.php`, `app/bridge_orders.php` |

### Open problems that cross repositories

1. **Critical: an order with a gift box is rejected by accounting.** The box has no weight, so accounting never accepts it as a product, and `app/bridge_orders.php` rejects the whole order when one line is unknown. The gold piece stays "available" in the shop and could be sold twice. Reproduced locally with bridge 0.4.0 and M12b. The greeting card follows the same path in the code but was not run.
2. **Critical: weights with 3 decimals do not reach accounting.** Gold Engine and AI Studio accept 3, accounting accepts 2 (`weight_in()` in `app/helpers.php`). Reproduced with 8.818 g. The owner has to choose the rule; silent rounding would change prices.
3. **Prices can differ between site and shop.** The site reads the rate automatically every 2 minutes; accounting reads it every 5 minutes and a manager confirms it. Making charge per gram, fixed making charge and stone value exist only in accounting.
4. **A piece sold in the shop stays buyable online for up to 5 minutes.** Only unique pieces are synchronised, not counted stock.
5. **The bridge sends line totals only,** without shipping or fees, so the invoice total can differ from the amount paid.

None of these is fixed. Each fix needs the owner's go-ahead first.

## Reviewing this work

- Review against the branch named in "Where the code is", not only `main`.
- Treat a claim as tested only where this file says it was run. Stubbed suites do not prove behaviour in real WordPress.
- Check first: money and weight arithmetic, the contracts listed above, repeat-safety of anything that charges, refunds or creates an invoice, and changes to stored names.
- The owner's order of priorities: correct features and store-to-shop coordination first; security hardening and the tax system (مودیان) last. Report such findings, but do not block feature work on them.
- Report findings with file, line and a way to reproduce. The owner reads Persian.
- Never put API keys, passwords, payment details, customer data or photos in code, documents or review comments.

## Sources and limits

Written on 2026-12-22 from the code of all branches, the test runs described here, the site copies the owner downloaded, and the owner's exported development notes. Decisions before 2026-12-19 come from those notes, because git history starts there. The notes themselves are private and are not in any repository. Update this file when a branch is merged, a version is installed or a listed problem is fixed.
