# Plan: featured customer reviews (three per product, placed per product and per device)

- **Written:** 10 Dec 2026
- **Last reviewed:** 10 Dec 2026 (WooCommerce 11.3.1, WordPress 7.1.4)
- **Status:** Proposed. Do not start until the owner has answered the decisions below.

## What we are building

Up to **three short customer reviews per product**, each with a name, the review text and an image, entered by the shop owner in a box on the product's edit screen (next to Product Trust Badges). They are typed in by hand, not picked from the product's WooCommerce reviews (owner's request, 10 Dec 2026).

- **Where they appear is chosen once for desktop (992px and up) and once for phones and tablets (below 992px)** (owner's decision, 10 Dec 2026). Each has the same three choices:
  1. **Below the product gallery.**
  2. **Below the Buy Now / Add to Cart button.**
  3. **Before the bulk-discount box ("Buy More, Save More").**
- **The placement is a site setting that a product can override** (owner's decision, 10 Dec 2026):
  - The site setting is in **Theme Options > WooCommerce**, in its own **Featured Reviews** card next to Product Page Button and the trust-badge style.
  - Each product's box has the same two dropdowns. Their first option is "Site default (Below the gallery)", naming what the site setting currently is.
  - This is how the trust-badge style already works.
  - **Why:** big themes and review apps keep the layout site-wide and the content per product. A placement can only be tested site-wide, because one product page rarely gets enough orders to compare two placements. Shoppers also learn where to look when it is the same on every product. A per-product placement is the exception.
- A product with none switched on shows nothing.

## What the research says (checked 10 Dec 2026)

How strong each claim is matters more than the headline number, so each is labelled.

| Finding | Strength | Source |
| :--- | :--- | :--- |
| Showing reviews at all lifted conversion by 270%. The lift was larger on dearer products (+380%) than on cheaper ones (+190%). | One retailer, run with a review vendor (PowerReviews). This compares reviews with **no** reviews, so it says nothing about a three-review strip on a page that already has reviews. | [Spiegel Research Center](https://spiegel.medill.northwestern.edu/How-Online-Reviews-Influence-Sales) |
| Purchase likelihood peaks at an average of **4.2–4.5 stars**. A perfect 5.0 reads as "too good to be true", and a few negative reviews raise trust. | Same partnership, 2015, mainly hair care and light bulbs. Correlation only. | [Spiegel: 4.5 stars beat 5](https://spiegel.medill.northwestern.edu/wp-content/uploads/sites/2/2021/04/Spiegel-research-reveals-4.5-stars-are-better-than-5-The-Medill-IMC-Spiegel-Research-Center.pdf), [Retail TouchPoints](https://www.retailtouchpoints.com/news/purchase-likelihood-highest-for-products-rated-between-4-2-and-4-5-out-of-5-stars/15751/) |
| Customer photos: **seeing** them gave an average lift of about 2.5%. Shoppers who **opened or tapped** them converted about twice as often (+91% to +114%, depending on the report). | Vendor data (PowerReviews). Correlation: shoppers who tap are already keener. | [PowerReviews visual UGC](https://www.powerreviews.com/visual-ugc-interactor-impression-conversion/), [PowerReviews](https://www.powerreviews.com/how-visual-ugc-became-fundamental/) |
| **Short review snippets moved into the mobile buy box** lifted mobile conversion by 4.3%. Desktop did not improve. | One brand. No sample size, duration or significance given. | [Blue Stout](https://bluestout.com/?p=3368) |
| **One featured review near the decision area:** overall conversion +7%, revenue per visitor +39%, order value +29%. Strong gains on desktop. **On mobile, conversion and add-to-cart fell** while revenue per visitor rose. | One brand. No sample size, duration or significance given. | [Blend Commerce](https://blendcommerce.com/blogs/ab-tests-shopify/increase-pdp-purchase-confidence-with-featured-review) |
| A real name, and a photo, make a testimonial more believable. | Practitioner advice only. No controlled study found. | [Help Scout](https://helpscout.com/blog/customer-testimonials), [Quicksprout](https://www.quicksprout.com/testimonials/) |

**What this means for the design**

- **The two placement tests disagree by device**, in opposite directions. Nobody can promise a lift from this feature. The only way to know on homegears.in is to compare orders before and after (see "Out of scope").
- **Keep each review short.** The mobile win came from *short* snippets in the buy box. A long block under the button pushes the trust badges and description down.
- **A photo of the product in use is worth more than a face.** The photo evidence is about customers' photos of the product, and the gain came from shoppers tapping them. So the image should open larger when tapped.
- **Specific beats glowing.** All three reviews at five stars with no detail is exactly the pattern the research says shoppers distrust.

**Not verified, so left out of the design:**
- Baymard figures quoted by blogs (Baymard's own placement research is behind a paywall).
- A Google review-snippet guideline reported for 24 July 2026.
- India's 2022 endorsement guidelines. The search returned only US material.

## Owner decisions needed before starting

Each has a recommendation. Record the answer and the date here before building.

1. **Whose words these are.** The box lets the owner type any name, text and image, so the theme cannot tell a real review from an invented one.
   - India's Consumer Protection (E-Commerce) Rules, 2020 bar a shop that sells its own stock from posting reviews while posing as a consumer ([PRS India](https://prsindia.org/billtrack/prs-products/rules-and-regulations-review-3851), [iPleaders](https://blog.ipleaders.in/everything-need-know-consumer-protection-e-commerce-rules-2019/)). The rule number was not confirmed.
   - The US FTC's rule (16 CFR 465) bans reviews by people who do not exist, with fines per violation ([FTC](https://www.ftc.gov/business-guidance/resources/consumer-reviews-testimonials-rule-questions-answers)).
   - *Recommended: these are **real customers' words that reached the shop another way** (WhatsApp, Instagram, email, phone), entered with the customer's permission and not reworded beyond trimming. The box says so under its title. **Never** ship sample or placeholder reviews as defaults, unlike the trust badges.*
2. **What the image is.** (a) The customer's photo of the product. (b) The customer's face. (c) Either. *Recommended: (c), with (a) suggested in the box. With no image, show the name's initial in a circle.*
3. **Stars on each review.** (a) None. (b) 1–5 stars per review, entered by the owner. *Recommended: (a). Owner-picked reviews would all be five stars, which is the "too good to be true" pattern, and they could be confused with the product's real WooCommerce rating shown under the title.*
4. **What sits under the name.** *Recommended: a city ("Ludhiana"), optional. A label such as "Verified buyer" is **not** offered: the theme cannot verify it.*
5. **Text length.** *Recommended: at most 200 characters, enforced by the sanitize callback and counted down in the box. That is two to three lines on a phone.*
6. **Phone layout.** (a) The three stacked. (b) One row that swipes sideways, with the next one peeking in. *Recommended: (b). It costs one card's height under the button, and CSS scroll-snap needs no JavaScript.*
7. **"Below the button": above or below the trust badges.** Today the trust badges sit directly under the add-to-cart form. *Recommended: directly under the button, with the trust badges below.*
8. **Section heading.** *Recommended: "What customers say", editable per site in Theme Options > WooCommerce.*
9. **The site setting's starting value**, used until the owner saves Theme Options. *Recommended: desktop below the gallery, phones below the button (the owner's first request). If build step 4 shows the sticky gallery hides them on laptops, start desktop at "before the bulk-discount box" instead.*
10. **Desktop: what happens if "below the gallery" is hidden by the sticky gallery.** Decide after build step 4's measurement (see the first rule under "Product page"). The owner can also pick another placement, for the site or for that product.

## Out of scope for this plan

Each needs its own plan if the owner wants it later.

- Picking the three from the product's WooCommerce reviews.
- Reviews on the shop, category or home pages.
- Video reviews (product stories covers video).
- Measuring the effect. The theme has no A/B testing. The owner can compare product-page conversion in WooCommerce Analytics for a few weeks before and after.

## Rules the build must follow

These follow from rules already in `ai-context.md` and `docs/built-systems/`. They are not open for decision in this plan.

### Storage

- **One meta value per product, an ordered list of up to 3.** Each entry holds a name, the text, an optional city, an optional Media Library image id and an on/off switch. **Never** store an image URL: it breaks when the site moves or the file is replaced.
- **Every write is cleaned by the meta's `register_post_meta()` sanitize callback**, as the trust badges are. It drops entries with no name or no text, empties an id that is not an image, strips HTML, cuts text to the length cap and the list to 3. **Never** clean it only in the save handler: WP-CLI and imports would skip it.
- **The two placements are two more meta values per product, one for desktop and one for phones**, as the trust-badge style is its own meta value. Each holds one of three fixed names (gallery, button, before the bulk-discount box). The sanitize callback empties any other value. **Never** store a hook name or a CSS selector.
- **Empty means "use the site setting". "Site default" is saved as empty, never as a copy of the site's value.** A copy would stop following the site setting, so changing it later would silently skip that product.
  - **Never** add an "apply to all products" button. It writes that copy into every product, with the same effect.
  - Read a product's placement through one function that falls back to the site setting, so the box and the page cannot disagree.
- **"Never saved" and "empty list" are different, as for trust badges.** With the box on the page (the nonce), no posted list means every review was removed. Quick Edit posts no nonce and must leave the list alone.
- **Never store these as WordPress comments or WooCommerce reviews.** That would change the product's average, its review count and the "Reviews" list.

### Theme Options (the site setting)

Read `docs/built-systems/theme-options.md` first: one form rewrites every setting on each save.

- **Two settings, desktop and phone placement, each limited to the three fixed names**, plus the heading (decision 8). Each sanitizer returns the starting value (decision 9) for anything else, as the trust-badge style's does.
- **Register them only while WooCommerce is active, the same condition the WooCommerce tab is printed under.** A setting registered without its field on the form is blanked by every save.
- **Give each default the same value in all three places**: `register_setting`, the page's own `get_option()`, and the front-end reader. Add the settings to `egnitech_one_prime_options()`.
- **Saving a changed value clears the whole page cache**, as the trust-badge style does (`update_option_` and `add_option_` hooks). Every cached product page holds the old placement.

### Product edit box

- **The two placement dropdowns sit at the top of the box.** Their first option is "Site default (…)", naming the current site value, and it is selected when the product's value is empty.
- **The "Change site default" link to Theme Options > WooCommerce is printed only for users with `manage_options`.** Shop Managers can edit products but cannot open Theme Options, so for them the link would lead to an error.
- **Plain JavaScript and native HTML, no React and no jQuery dependency.** The image picker is `wp.media()` after `wp_enqueue_media()`, as `assets/js/admin-options.js` does for the logo.
- **It sits inside the product form:** every button is `type="button"`, there is no nested `<form>`, and the row `<template>` holds no `id`s. Move up / Move down buttons are required.

### Product page

- **Desktop "below the gallery": the left column is sticky, and the gallery may already fill it.** From 992px `.egnitech-product-gallery-column` is `position: sticky`, and a 3:4 gallery is taller than most laptop screens (`woocommerce-product-page.md`). Anything under the gallery inside that column may never come into view until the right column ends. **Measure before choosing a fix** at 1366×768 and 1440×900, with a 1:1 and a 3:4 product. The candidate fixes, each changing a layout the owner chose:
  - keep the reviews compact enough to fit;
  - turn off the stickiness on products with reviews;
  - a short script that lets the column scroll until its bottom shows, then stick.
- **The page is cached whole, so PHP never decides which device is looking.** PHP reads the product's two placements (the site's where the product has none) and prints the list at each chosen spot. CSS at the 992px breakpoint decides which copy shows.
  - **Same placement for both devices:** print the list once, with no hiding.
  - **Different placements:** print it twice, one copy marked desktop-only and the other phone-only, hidden with `display: none` on the other side of 992px. The extra markup is three short entries. A hidden copy's lazy images are not downloaded, and screen readers skip it.
  - *Rejected:* one copy moved with JavaScript after load. The page would jump, and the spots are in different columns, so CSS alone cannot move one block between them.
  - Never more than two copies. Give the copies no fixed element ids.
- **Do not add a new Shortcode block to the product pattern for this.** A site whose Single Product template was saved in the Site Editor keeps its old copy and would never show the reviews (`templates-and-patterns.md`). Each spot is a hook or filter:
  - **Below the gallery:** a `render_block` filter, as the price badge does. It must work in both **Gallery Layout** modes (the custom gallery and WooCommerce's), so test both. On phones the gallery sits above the title, so this spot is between the gallery and the title.
  - **Below the button:** `woocommerce_after_add_to_cart_form`, which is outside the `<form>`.
  - **Before the bulk-discount box:** `woocommerce_before_add_to_cart_form` at a priority below the box's 15 (the delivery estimate is 20), so the order is reviews, box, estimate. A product with no discount tiers has no box, so the reviews then sit directly above the delivery estimate and the form.
  - **Never** print inside the form: the quantity and button row is an explicit grid that another child breaks.
- **Desktop and phone layout follow the spot, not the device alone.** In the right column (below the button, before the box) the list must fit the column's width, from 992px to the widest desktop. On phones every spot uses decision 6's layout.
- **A product with no switched-on reviews prints nothing and loads no review CSS.** The stylesheet is registered once and enqueued only on products that have reviews (`assets-and-versioning.md`), versioned with `egnitech_one_asset_version()`.
- **Images are small and lazy-loaded.** Tapping one opens it larger in a `<dialog>` printed once at the end of the page. **Never** reuse the gallery's lightbox or its fixed ids (`woocommerce-product-page.md`). No JavaScript loads on a product whose reviews have no images.
- **No review or rating structured data for these entries.** **Never** add them to WooCommerce's product JSON-LD or print `Review` / `AggregateRating` markup for them. They are hand-entered by the seller, which is not what that markup is for.
- **The reviews are part of the cached page.** Saving the product purges its own page (`page-cache.md`), so that is enough for a product's own changes. The site settings clear the whole cache (see "Theme Options").
- **Standing theme rules apply:** CSS scoped to the feature's own classes, `light-dark()` for colours, `:focus-visible` rings, inline SVG icons with `width` and `height`, PHP 8.4 and WordPress 7.0 features only, `declare(strict_types=1);`, no new file over 600 lines.

## Build steps

1. **Storage and sanitize callbacks** (`inc/woocommerce-featured-reviews.php`). Verify with WP-CLI: write 5 entries, one with no text, one with a video id and one with HTML and 300 characters. Read back 3 or fewer clean entries. Write an unknown placement and read back empty.
2. **Theme Options card** (`inc/admin-options.php`). Verify: change both placements, save, reload, and check the values stuck and the page cache was cleared. Then save the General tab only and check the placements are unchanged.
3. **Featured Reviews box** (its own admin PHP file, plus `assets/{css,js}/admin-featured-reviews.*`), with the two placement dropdowns at its top. Verify by hand: add, reorder, switch off, remove, change both placements, save and reload; set a product back to "Site default" and check its meta is empty; Quick Edit a product and check the list and placements are unchanged; log in as a Shop Manager and check there is no Theme Options link.
4. **The three spots on the product page.** Verify on a product with reviews and one without: the second prints no markup and loads no review CSS. Try all three placements on each device, the same placement on both (one copy in the markup) and different ones (two copies, one showing), on a product with discount tiers and one without. Change the site setting and check a "Site default" product follows it while an overridden one does not. Then measure the desktop sticky column (rule above) and bring the result to the owner for decisions 9 and 10.
5. **Phone row and image dialog.** Verify at 375px and 600px: one copy shows, the row swipes, the hidden copy's images are not fetched (DevTools Network tab), and the image dialog opens, closes on Escape and returns focus.
6. **Docs.** When built, move this plan's rules into `docs/built-systems/woocommerce-product-page.md` and change its row in `ai-context.md` to `Built`.

## Things to check when this is started

- **Product stories** (`2026-12-03-product-stories.md`) also adds to the product page and is waiting on owner decisions. If both are built, check the details column is not overcrowded on phones.
- **The Add to Cart + Options migration** changes the form two of the spots hang on.
  - Re-check that `woocommerce_after_add_to_cart_form` still fires outside the new block's form.
  - **"Before the bulk-discount box" will need a new hook.** The new block fires `woocommerce_before_add_to_cart_form` *inside* its form, and the image buttons in the reviews would switch it to its page-reload fallback, the same trap as the bulk-discount box itself (item 1 in `2026-11-15-add-to-cart-options-migration.md`).
- **The reviews summary row and the "Write a review" drawer** (`inc/woocommerce-reviews.php`) are unchanged by this feature. The real rating under the title must keep counting only WooCommerce reviews.
