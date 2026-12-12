# Plan: featured customer reviews (a slider of hand-entered reviews, placed per device)

- **Written:** 10 Dec 2026
- **Last reviewed:** 10 Dec 2026 (WooCommerce 11.3.1, WordPress 7.1.4)
- **Status:** Approved by the owner on 10 Dec 2026. Built on 10 Dec 2026; decision 10 and the site-wide switch's starting value wait on the owner (see "Built" below).

## What we are building

A slider of short customer reviews on the product page. Each review has a name, the review text, and optionally a subtitle, a photo and stars. The shop owner pastes them in by hand; they are not picked from the product's WooCommerce reviews (owner's request, 10 Dec 2026).

- **Up to three reviews per product**, entered in a **Featured Reviews** box on the product's edit screen, next to Product Trust Badges.
- **Up to three site-wide reviews**, entered in Theme Options > WooCommerce.
- **Each product has an "Also show the site-wide reviews" switch, on by default.** When on, the site-wide reviews come after the product's own. A product with none of its own then shows only the site-wide ones; with the switch off it shows nothing. A product can therefore show up to six reviews.
  - Owner's request, 10 Dec 2026. "On by default" was proposed with it, so site-wide reviews show everywhere without opening each product. The owner has not yet confirmed that default.
- **Where they appear is chosen once for desktop (992px and up) and once for phones and tablets (below 992px)** (owner's decision, 10 Dec 2026). Each has the same three choices:
  1. **Below the product gallery.**
  2. **Below the Buy Now / Add to Cart button**, directly under it and above the trust badges.
  3. **Before the bulk-discount box ("Buy More, Save More").**
- **The placement is a site setting that a product can override** (owner's decision, 10 Dec 2026):
  - The site setting is in **Theme Options > WooCommerce**, in its own **Featured Reviews** card.
  - Each product's box has the same two dropdowns. Their first option is "Site default (Below the gallery)", naming what the site setting currently is. This is how the trust-badge style already works.
  - **Why:** big themes and review apps keep the layout site-wide and the content per product. A placement can only be tested site-wide, because one product page rarely gets enough orders to compare two placements. Shoppers also learn where to look when it is the same on every product.
- A product with nothing to show prints nothing.

## Owner decisions (10 Dec 2026)

1. **Whose words:** real customers' words that reached the shop another way (WhatsApp, Instagram, email, phone), pasted in with the customer's permission and not reworded beyond trimming. The box says so under its title. **Never** ship sample or placeholder reviews as defaults, unlike the trust badges.
   - India's Consumer Protection (E-Commerce) Rules, 2020 bar a shop that sells its own stock from posting reviews while posing as a consumer ([PRS India](https://prsindia.org/billtrack/prs-products/rules-and-regulations-review-3851), [iPleaders](https://blog.ipleaders.in/everything-need-know-consumer-protection-e-commerce-rules-2019/)). The rule number was not confirmed.
   - The US FTC's rule (16 CFR 465) bans reviews by people who do not exist ([FTC](https://www.ftc.gov/business-guidance/resources/consumer-reviews-testimonials-rule-questions-answers)).
2. **Photo:** the reviewer's own photo, optional. Without one, the name's initials show in a circle ("Ravi Kumar" → RK); a stock silhouette looks fake. The photo is small and does not open larger.
3. **Stars:** each review has its own choice, None or 1–5, and None is the default. They are drawn smaller than, and in a different colour from, the product's real WooCommerce rating under the title, so the two cannot be confused.
4. **Subtitle:** optional free text under the name (a city, a job title, anything), up to 60 characters. The box does not suggest "Verified buyer": the theme cannot verify it.
5. **Text:** at most 200 characters, counted down in the box. A longer paste turns the count red; anything still over is cut when saved.
6. **Layout:** a slider on every device and in every spot. One review shows at a time, with the edge of the next peeking in. Shoppers swipe; one dot per review sits underneath, and there are no dots with one review.
   - **Auto-slide is one site setting, off by default**, every 5–20 seconds (default 10) when on.
7. **"Below the button" means above the trust badges.** "Below the badges" is not offered.
8. **Heading:** "What customers say", editable in Theme Options. An empty field gives that default.
9. **Starting placement**, used until the owner saves Theme Options: desktop below the gallery, phones below the button. See decision 10 for laptops.
10. **Desktop, if "below the gallery" is hidden by the sticky gallery: it is.** Measured on 10 Dec 2026 at 1366×768 and 1440×900 with 1:1 and 3:4 galleries, the gallery column plus the slider (about 1,000px with square photos, 1,200px with tall ones) is taller than the screen. The reviews come into view only once the shopper has scrolled past the buy button. **Waiting on the owner.** Setting Theme Options' desktop placement to "Below the buy button" needs no code.
11. **Out-of-stock simple products show their reviews below the gallery**, on both devices, and go back to the chosen spot when back in stock. WooCommerce prints no add-to-cart area for them, so the other two spots do not exist (`docs/built-systems/woocommerce-product-page.md`).
12. **A duplicated product starts with no reviews of its own.** The copy is a different product, and the reviews are about the original.

## What the research says (checked 10 Dec 2026)

How strong each claim is matters more than the headline number, so each is labelled.

| Finding | Strength | Source |
| :--- | :--- | :--- |
| Showing reviews at all lifted conversion by 270%. The lift was larger on dearer products (+380%) than on cheaper ones (+190%). | One retailer, run with a review vendor (PowerReviews). Compares reviews with **no** reviews. | [Spiegel Research Center](https://spiegel.medill.northwestern.edu/How-Online-Reviews-Influence-Sales) |
| Purchase likelihood peaks at an average of **4.2–4.5 stars**. A perfect 5.0 reads as "too good to be true". | Same partnership, 2015. Correlation only. | [Spiegel: 4.5 stars beat 5](https://spiegel.medill.northwestern.edu/wp-content/uploads/sites/2/2021/04/Spiegel-research-reveals-4.5-stars-are-better-than-5-The-Medill-IMC-Spiegel-Research-Center.pdf) |
| A review carousel added to product pages: conversion +4.21%, revenue per visitor +8.77%. | One clothing brand, two weeks, Judge.me carousel. No sample size or significance given. | [Blend Commerce](https://blendcommerce.com/blogs/ab-tests-shopify/highlighting-a-positive-review-on-the-pdp-1) |
| Product-specific reviews beat brand-level reviews at closing the sale. | One brand, 20-day A/B/C test. Only the summary was read. | [Blend Commerce](https://blendcommerce.com/blogs/ab-tests-shopify/highlighting-a-positive-review-on-the-pdp) |
| **One featured review near the decision area:** conversion +7%, revenue per visitor +39%. **On mobile, conversion and add-to-cart fell.** | One brand. No sample size given. | [Blend Commerce](https://blendcommerce.com/blogs/ab-tests-shopify/increase-pdp-purchase-confidence-with-featured-review) |
| **Short review snippets in the mobile buy box** lifted mobile conversion by 4.3%. | One brand. No sample size given. | [Blue Stout](https://bluestout.com/?p=3368) |
| Auto-moving carousels annoy users and get missed. Dots are weak signifiers; swiping must work. | Usability research (NN/g), not a sales test. | [NN/g](https://www.nngroup.com/articles/mobile-carousels/) |
| Autoplay raised interaction with a carousel by 42%. | One landing-page banner. Measured interaction, not purchases, and not reviews. | [Croct / CVC](https://blog.croct.com/post/case-study-cvc-ab-test-carousel) |
| Anything that moves by itself must be stoppable (WCAG 2.2.2, level A). Pause on hover and focus; stop when the user picks a slide. | The criterion is normative; the carousel advice is a W3C draft. | [W3C](https://www.w3.org/WAI/WCAG22/Understanding/pause-stop-hide), [W3C draft](https://www.w3.org/WAI/EO/Drafts/tutorials/carousels/animations) |
| Allow about one second per three words when auto-advancing. | Attributed to NN/g by secondary sources only. | [Adobe](https://blog.adobe.com/en/publish/2017/04/10/xd-essentials-carousels) |
| A few hand-picked, glowing testimonials can lower a site's credibility. | Baymard usability testing, tours sites. | [Baymard](https://baymard.com/research-articles/tours-and-experiences-reviews) |

**What this means for the design**

- **Nobody can promise a lift.** The placement tests disagree by device. The owner can compare product-page conversion in WooCommerce Analytics for a few weeks before and after.
- **Short, specific, unedited words.** Pasting the customer's own message is the credible form.
- **Product reviews first.** Site-wide reviews come after the product's own.
- **No auto-slide by default.** When on, it stops for good once the shopper touches it.

**Not verified, so left out:** Baymard figures quoted by blogs (paywalled), a Google review-snippet guideline reported for 24 July 2026, and India's 2022 endorsement guidelines.

## Out of scope for this plan

Each needs its own plan if the owner wants it later.

- Picking reviews from the product's WooCommerce reviews.
- Reviews on the shop, category or home pages.
- Video reviews (product stories covers video).
- Measuring the effect. The theme has no A/B testing.

## Built (10 Dec 2026)

- **The rules moved to `docs/built-systems/woocommerce-product-page.md`** (Featured reviews), which is canonical. This file keeps the decisions and research above.
- **Tested on a local copy** (WordPress 7.1.4, WooCommerce 11.3.1, PHP 8.4, with the PHP also linted on 8.5), in headless Edge at 375, 600 and 1366px:
  - cleaning through WP-CLI, the product box and Theme Options;
  - every placement on simple, variable and out-of-stock products, in both Gallery Layout modes;
  - the slider and auto-slide rules, in light and dark mode;
  - add to cart, the bulk tiles and the sticky Buy Now bar, with the slider in each right-hand spot.

  Not tested: a real phone, Safari, and the pause while the browser tab is hidden. The owner tests these in one pass with product stories, after its last phase ("Owner's test pass" in `2026-12-03-product-stories.md`).
- **Two choices wait on the owner:** decision 10, and whether the "Also show the site-wide reviews" switch should start on (the developer's choice) or off.
