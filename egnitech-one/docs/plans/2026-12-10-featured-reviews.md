# Plan: featured customer reviews (three per product, beside the gallery on desktop, under Buy Now on phones)

- **Written:** 10 Dec 2026
- **Last reviewed:** 10 Dec 2026 (WooCommerce 11.3.1, WordPress 7.1.4)
- **Status:** Proposed. Do not start until the owner has answered the decisions below.

## What we are building

Up to **three short customer reviews per product**, each with a name, the review text and an image, entered by the shop owner in a box on the product's edit screen (next to Product Trust Badges). They are typed in by hand, not picked from the product's WooCommerce reviews (owner's request, 10 Dec 2026).

- **Desktop (992px and up):** under the product gallery, in the left column.
- **Phones and tablets (below 992px):** under the Buy Now / Add to Cart button.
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
7. **Phone position: above or below the trust badges.** Today the trust badges sit directly under the add-to-cart form. *Recommended: directly under the button, as asked, with the trust badges below.*
8. **Section heading.** *Recommended: "What customers say", editable per site in Theme Options > WooCommerce.*
9. **Desktop: what happens if the reviews are hidden by the sticky gallery.** Decide after build step 3's measurement (see the first rule under "Product page").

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
- **"Never saved" and "empty list" are different, as for trust badges.** With the box on the page (the nonce), no posted list means every review was removed. Quick Edit posts no nonce and must leave the list alone.
- **Never store these as WordPress comments or WooCommerce reviews.** That would change the product's average, its review count and the "Reviews" list.

### Product edit box

- **Plain JavaScript and native HTML, no React and no jQuery dependency.** The image picker is `wp.media()` after `wp_enqueue_media()`, as `assets/js/admin-options.js` does for the logo.
- **It sits inside the product form:** every button is `type="button"`, there is no nested `<form>`, and the row `<template>` holds no `id`s. Move up / Move down buttons are required.

### Product page

- **Desktop: the left column is sticky, and the gallery may already fill it.** From 992px `.egnitech-product-gallery-column` is `position: sticky`, and a 3:4 gallery is taller than most laptop screens (`woocommerce-product-page.md`). Anything under the gallery inside that column may never come into view until the right column ends. **Measure before choosing a fix** at 1366×768 and 1440×900, with a 1:1 and a 3:4 product. The candidate fixes, each changing a layout the owner chose:
  - keep the reviews compact enough to fit;
  - turn off the stickiness on products with reviews;
  - a short script that lets the column scroll until its bottom shows, then stick.
- **The page is cached whole, so desktop or phone placement is never chosen in PHP.** The two spots are in different columns, so CSS alone cannot move one block between them.
  - *Chosen approach:* print the list twice, under the gallery and under the button, and hide one copy at the 992px breakpoint with `display: none`. The extra markup is three short entries. A hidden copy's lazy images are not downloaded, and screen readers skip it.
  - *Rejected:* moving the block with JavaScript after load. The page would jump on phones.
  - Give the two copies no fixed element ids.
- **Do not add a new Shortcode block to the product pattern for this.** A site whose Single Product template was saved in the Site Editor keeps its old copy and would never show the reviews (`templates-and-patterns.md`).
  - **Under the button:** print on `woocommerce_after_add_to_cart_form`, which is outside the `<form>`. **Never** print inside the form: the quantity and button row is an explicit grid that another child breaks, and the Add to Cart + Options block falls back to a page reload when hooked output inside its form contains a field or button (`2026-11-15-add-to-cart-options-migration.md`).
  - **Under the gallery:** use a `render_block` filter, as the price badge does. It must work in both **Gallery Layout** modes (the custom gallery and WooCommerce's), so test both.
- **A product with no switched-on reviews prints nothing and loads no review CSS.** The stylesheet is registered once and enqueued only on products that have reviews (`assets-and-versioning.md`), versioned with `egnitech_one_asset_version()`.
- **Images are small and lazy-loaded.** Tapping one opens it larger in a `<dialog>` printed once at the end of the page. **Never** reuse the gallery's lightbox or its fixed ids (`woocommerce-product-page.md`). No JavaScript loads on a product whose reviews have no images.
- **No review or rating structured data for these entries.** **Never** add them to WooCommerce's product JSON-LD or print `Review` / `AggregateRating` markup for them. They are hand-entered by the seller, which is not what that markup is for.
- **The reviews are part of the cached page.** Saving the product purges its own page (`page-cache.md`), so that is enough. Changing the site-wide heading in Theme Options must clear the whole page cache, as the trust-badge style does.
- **Standing theme rules apply:** CSS scoped to the feature's own classes, `light-dark()` for colours, `:focus-visible` rings, inline SVG icons with `width` and `height`, PHP 8.4 and WordPress 7.0 features only, `declare(strict_types=1);`, no new file over 600 lines.

## Build steps

1. **Storage and sanitize callback** (`inc/woocommerce-featured-reviews.php`). Verify with WP-CLI: write 5 entries, one with no text, one with a video id and one with HTML and 300 characters. Read back 3 or fewer clean entries.
2. **Featured Reviews box** (its own admin PHP file, plus `assets/{css,js}/admin-featured-reviews.*`). Verify by hand: add, reorder, switch off, remove, save and reload; Quick Edit a product and check the list is unchanged.
3. **Both copies on the product page.** Verify on a product with reviews and one without: the second prints no markup and loads no review CSS. Then measure the desktop sticky column (rule above) and bring the result to the owner for decision 9.
4. **Phone row and image dialog.** Verify at 375px and 600px: one copy shows, the row swipes, the hidden copy's images are not fetched (DevTools Network tab), and the image dialog opens, closes on Escape and returns focus.
5. **Docs.** When built, move this plan's rules into `docs/built-systems/woocommerce-product-page.md` and change its row in `ai-context.md` to `Built`.

## Things to check when this is started

- **Product stories** (`2026-12-03-product-stories.md`) also adds to the product page and is waiting on owner decisions. If both are built, check the details column is not overcrowded on phones.
- **The Add to Cart + Options migration** changes the form the phone copy prints after. Re-check that `woocommerce_after_add_to_cart_form` still fires outside the new block's form.
- **The reviews summary row and the "Write a review" drawer** (`inc/woocommerce-reviews.php`) are unchanged by this feature. The real rating under the title must keep counting only WooCommerce reviews.
