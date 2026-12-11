# Plan: product stories (story bubbles with videos and images on the product page)

- **Written:** 3 Dec 2026
- **Last reviewed:** 3 Dec 2026 (WooCommerce 11.3.1, WordPress 7.1.4)
- **Status:** Proposed. Do not start until the owner has answered the decisions below.

## What we are building

A row of round, Instagram-style story bubbles on the product page. Tapping one opens a full-screen story viewer that plays that product's short videos and images in order, with progress bars at the top, tap or swipe to move between them, and a way to buy the product without leaving the viewer.

The stories are added per product, in a **Product Stories** box on the product's edit screen, next to the existing Product Trust Badges box. The shop owner picks videos and images from the Media Library, orders them, and can switch each one off.

**What it is modelled on.** Tolstoy (Shoppable Video & Quiz), Whatmore (Shoppable Videos & Reel) and ReelUp are Shopify apps that put shoppable short videos on product pages as stories, carousels and floating widgets. We take their **product-page stories** only. We build it into the theme, with no outside service, no monthly fee and no view limits.

## Theme feature, not a plugin (owner's decision, 3 Dec 2026)

- **Stories are built into this theme. Never move them into a plugin** unless the owner wants them on sites that do not run EgniTech One.
  - The viewer's buy button presses the theme's own Buy Now / Add to Cart button. A plugin would depend on theme internals it does not control.
  - Trust badges, bulk discounts, the cart drawer and the delivery estimate already live in the theme by the owner's choice.
  - The theme's git repository is the only thing deployed to each site; a plugin would add a second one.
  - A plugin brings nothing for WooCommerce compatibility or speed here. Stories never touch orders, carts or prices, and the page cost is the same either way.
- **Keep the feature in its own files with a plain saved format** (attachment ids in product meta), so it can be lifted into a plugin later without changing any product's data.
- **Accepted cost:** on a site that switches away from this theme, the stories and their edit box disappear. The saved data stays with each product and comes back with the theme, as trust badges do.

## Out of scope for this plan

These are features of those apps that we are **not** building now. Each needs its own plan if the owner wants it later.

- Quizzes (Tolstoy).
- Importing videos from Instagram or TikTok.
- Analytics: views, watch time, clicks.
- Stories on the home, shop or category pages, or a shop-wide feed.
- Floating video widgets and carousels.
- Tagging several products in one video, so that one video sells more than one product.
- AI-made or AI-edited videos.
- Likes, comments or sharing inside the viewer.

## Owner decisions needed before starting

Each has a recommendation. Record the answer and the date here before building.

1. **Where the bubbles sit.** (a) Above the title, at the top of the details column. (b) Under the price, above the add-to-cart form. (c) Over a corner of the gallery. *Recommended: (a). It is where shoppers look for stories, and it does not crowd the add-to-cart area that the bulk-discount box, the delivery estimate and the two buttons already fill.*
2. **One bubble or one per story.** (a) One bubble for the product that plays every story in turn, as Instagram does for an account. (b) One bubble per story, each with its own cover and label ("Unboxing", "How to use"). *Recommended: (b). It is closer to the Shopify apps, and the labels tell the shopper what each one shows.*
3. **Where the videos come from.** (a) Uploaded to the Media Library. (b) Linked from YouTube or Instagram. *Recommended: (a). (b) loads the other site's player and tracking scripts on the product page, and its player controls and branding sit inside the story.* The catch with (a): a server's upload limit (PHP's `upload_max_filesize`, nginx's `client_max_body_size`) can refuse a large video. The owner does not want site owners changing server settings, so the box must name the limit and how to shrink a video, rather than the plan requiring a server change.
4. **Images and videos mixed.** *Recommended: yes. An image shows for 5 seconds; a video plays to its end.*
5. **Most stories per product.** *Recommended: 10, the same cap as trust badges.*
6. **What the viewer's button does.** (a) No button in the first version. (b) A button that presses the page's own Buy Now (or Add to Cart when Buy Now is off), with the price shown. *Recommended: (b). It is the "shoppable" part of the apps the owner pointed to.*
7. **Sound.** *Recommended: videos start muted, with a sound button that stays on for the rest of the viewer session.* Browsers block autoplay with sound, so starting unmuted would mean the first video does not play by itself.

## Rules the build must follow

These follow from rules already in `ai-context.md` and `docs/built-systems/`. They are not open for decision in this plan.

### Storage

- **One meta value per product, an ordered list.** Each entry holds a Media Library attachment id, an optional cover image id, an optional label and an on/off switch. **Never** store a URL: a URL breaks when the site moves or the file is replaced.
- **Every write is cleaned by the meta's `register_post_meta()` sanitize callback**, as the trust badges are. It drops ids that are not images or videos and cuts the list to the cap. **Never** clean it only in the save handler: WP-CLI and imports would skip it.
- **"Never saved" and "empty list" are different, as for trust badges.** With the box on the page, no posted list means every story was removed. Quick Edit posts no nonce and must leave the list alone.

### Product edit box

- **Plain JavaScript and native HTML, no React and no jQuery dependency** (the vanilla-JS rule). The Media Library picker is opened with `wp.media()` after `wp_enqueue_media()`, as `assets/js/admin-options.js` already does for the logo, with an empty dependency list.
- **It sits inside the product form**: every button is `type="button"`, there is no nested `<form>`, and the row `<template>` holds no `id`s. Move up / Move down buttons are required; dragging is optional.

### Product page

- **Do not add a new Shortcode block to the product pattern for this.** A site whose Single Product template was saved in the Site Editor keeps its old copy and would never show the stories (`templates-and-patterns.md`). Print the bubbles from a `render_block` filter or a WooCommerce hook, as the price badge and the delivery estimate are.
- **A product with no switched-on stories prints nothing and loads no story CSS or JS.** The script and stylesheet are registered once and enqueued only on product pages that have stories (`assets-and-versioning.md`), each versioned with `egnitech_one_asset_version()`.
- **No video bytes load with the page.** The bubbles show cover images only, at a small image size, lazy-loaded. Video elements get `preload="none"` and `playsinline`, and are created or started only when the viewer opens. **Never** autoplay video in the bubbles: product-page weight is the owner's concern.
- **A video with no cover chosen uses its Media Library thumbnail if it has one, otherwise a plain placeholder.** **Never** generate covers in PHP from the video: it needs FFmpeg on the server, which breaks the no-manual-setup rule.
- **The viewer is a `<dialog>` opened with `showModal()`, printed once at the end of the page's markup.** **Never** put it inside the gallery column: that column is sticky on desktop and traps anything inside it under other layers, which is why the gallery's lightbox is moved to `<body>` (`woocommerce-product-page.md`). Give it its own element ids, never reuse the gallery's.
- **The viewer's buy button presses the page's real button**, as the sticky Buy Now bar does. **Never** give it its own form, quantity or add-to-cart request. On a variable product with no choice made, close the viewer and scroll to the variation choices instead.
- **The bubbles are part of the cached page.** Saving the product purges its own page (`page-cache.md`), so that is enough. **Never** pick a story order or a "seen" state in PHP; a "seen" ring, if wanted, is kept in the shopper's browser (`localStorage`).
- **Accessible by keyboard**: Left / Right move between stories, Space pauses, Escape closes, and focus returns to the bubble. Holding a finger or the mouse down pauses. With `prefers-reduced-motion`, images do not advance on a timer.
- **Standing theme rules apply**: CSS scoped to the feature's own classes, `light-dark()` for colours, `var(--egnitech-on-accent, …)` for text on the Accent, `:focus-visible` rings, inline SVG icons with `width` and `height`, PHP 8.4 and WordPress 7.0 features only, `declare(strict_types=1);`, and no new file over 600 lines.

## Build steps

1. **Storage and sanitize callback** (`inc/woocommerce-product-stories.php`). Verify with WP-CLI: write a list with a bad id, a URL and 12 entries; read back a clean list of 10 or fewer.
2. **Product Stories box** (its own admin PHP file, plus `assets/{css,js}/admin-product-stories.*`). Verify by hand: add, reorder, switch off and remove stories, save, reload; Quick Edit a product and check the list is unchanged.
3. **Bubbles on the product page.** Verify on a product with stories and one without: the second prints no markup and loads no story files (DevTools Network tab).
4. **Viewer.** Verify on a phone and a desktop: videos fetch only after opening; tap, swipe, keyboard and Escape work; the page does not scroll behind the viewer.
5. **Buy button.** Verify with a simple product and a variable product, with Buy Now on and off, and with the cart drawer: it must behave exactly as the page's own button does.
6. **Docs.** When built, move this plan's rules into `docs/built-systems/woocommerce-product-page.md` and change its row in `ai-context.md` to `Built`.

## Things to check when this is started

- **The Add to Cart + Options migration** (`2026-11-15-add-to-cart-options-migration.md`) replaces the button the viewer presses. If that migration starts first, the viewer's button is built against the new block.
- **Featured reviews** (built 10 Dec 2026) can sit below the buy button on phones, under the bulk-discount box and the delivery estimate. Check the details column is not overcrowded there.
- **The upload limit on homegears.in.** Check it before telling the owner how large a video can be.
- **Safari on iPhone** plays inline video only with `playsinline` and `muted` for autoplay. Test there first.
