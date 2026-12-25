# Storefront 0.21.1 — customer pages and account
Base: 0.20.0, branch codex/storefront-development, commit 3c533ddb202e64709383aa69555774cba61ca005.
## Scope
- Four ordinary editable WordPress pages (about, contact, FAQ, terms), shared RTL template, CSS and seed HTML. A capability-checked, one-time admin setup creates missing pages only; it does not update existing pages or set checkout terms. The policy text is clearly a staging draft; address, phone, delivery, cancellation, privacy and returns require the owner's confirmation before production.
- Footer links resolve published pages only; mobile menu adds contact/FAQ. Homepage guide becomes a compact link block; old FAQ remains a fallback until FAQ exists. Compact section spacing and desktop hero/cards.
- Account enhancement orders both observed WoodMart Plus navigation instances, prioritizes the native Try-On gallery link, adds gallery CTA just below dashboard hero and hides duplicated product recommendations and lower-value download/feedback links. Endpoints and customer data remain intact. No plugin modifications.
## Staging verification
- 0.21.0 installed; all four pages generated and published on test.irnshop.com. FAQ rendered six accordions, first opened correctly; all four pages confirmed on their actual URLs.
- Found two account menu instances, one hidden and one visible. 0.21.1 fixes both; installed and verified order: dashboard, gallery, orders, invoices. Dashboard gallery CTA opened actual /my-account/try-on-gallery/ with existing images and delete controls. No deletion or new order performed.
- Homepage retained six cards and all key sections; compact guide and four footer links render. On observed desktop viewport hero height 482→402px, category section 316→304px, product section 661→613px, guide 197→88px. This is not full visual/mobile QA.
- ZIP integrity and account JS syntax checked; no independent PHP CLI available. No product detail, pricing/Gold Engine, checkout, or plugin edits.
- Rollback: reinstall 0.20.0; the four editorial pages are ordinary WordPress pages, so they remain in the database and can be managed independently.
