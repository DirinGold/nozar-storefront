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
