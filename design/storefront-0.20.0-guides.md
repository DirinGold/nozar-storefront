# Storefront 0.20.0 — editorial guides
Date: 2026-12-25
Base: 0.19.1, commit e22987a04b755d3a91d8a1bbc2153b06a644db91.

## Intent
Add a useful Persian educational area for buying, wearing and caring for jewelry. Use WordPress's built-in posts, categories and featured images. Do not add a plugin or a second content store. Rank Math continues to own SEO metadata and structured data; templates do not emit competing Article/FAQ schema.

## Implementation
- home.php displays the assigned WordPress Posts page as «راهنمای طلا». It uses the main WP query and core pagination.
- category.php styles native article categories, isolated from WooCommerce product_cat.
- single-post.php provides article hierarchy, category path, published/updated dates, estimated reading time, featured image, generated in-memory H2/H3 table of contents, original post content, shop CTA and same-category recommendations.
- inc/guides.php contains helpers for cards, category navigation, excerpts, reading estimate and safe TOC IDs. It never rewrites saved article content.
- assets/nozar-guides.css is loaded on post index, standard posts and article categories only. Mobile cards become compact horizontal items; article body is readable RTL with a collapsible TOC through native details.
- Header/footer «راهنمای طلا» points to the assigned page_for_posts when set; until setup it continues pointing at the existing homepage guide anchor.

## WordPress setup on staging
Published an empty WordPress Page titled «راهنمای طلا» (WordPress-generated Persian slug) and selected it in Settings > Reading > Posts page. The static home page remains «خانه». WordPress now uses home.php for the archive; the page body is intentionally ignored. No article text or extra categories are seeded in this release.

## Testing status
Live staging smoke check: WordPress 7.2, WoodMart 8.6.14, WooCommerce 11.3.2 and Rank Math 1.0.285. Installed the 0.20.0 child-theme ZIP as an update, published the empty guides index, assigned it as the Posts page, and confirmed the page displays the designed empty state. Header and footer «راهنمای طلا» links resolve to the archive. No posts exist, so the single-post/category layouts, pagination, featured image and TOC cannot yet be verified against real content. No PHP CLI is available here; do not treat this smoke check as full regression coverage.

No product templates, cart, checkout, Gold Engine or plugin files changed. Remaining QA: real article/category rendering, excerpt/featured image, page pagination, TOC anchors with repeated Persian headings, responsive browser sizes, and page/SEO metadata. No SEO ranking claim is made.
