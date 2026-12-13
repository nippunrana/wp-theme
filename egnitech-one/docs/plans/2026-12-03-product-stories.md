# Plan: product stories (story circles with videos and images on the product page)

- **Written:** 3 Dec 2026
- **Last reviewed:** 12 Dec 2026 (WooCommerce 11.3.1 and WordPress 7.1.4, as last checked on 10 Dec)
- **Status:** The owner answered the decisions on 12 Dec 2026. Phases 1 (Media Library stories) and 2 (site-wide stories, captions, shared links and the seen ring) were built and tested in a local copy on 12 Dec 2026, and phases 3 (YouTube and Instagram links) and 4 (Google Analytics events) on 13 Dec 2026. Phase 5 is not started. The owner tests every phase in one pass after phase 5 ("Owner's test pass" below).

## What we are building

A row of round story circles on the product page, one per story. Tapping a circle opens a story viewer that plays the stories in order from that one, then loops back to the first. A story is a short video or an image. A video can come from the Media Library, a YouTube link or an Instagram link.

- **Up to 5 stories per product**, in a **Product Stories** box on the product's edit screen, next to Product Trust Badges.
- **Up to 3 site-wide stories**, in Theme Options > WooCommerce. They come after the product's own, as site-wide featured reviews do.
- **A product page never shows another product's stories.**

**What it is modelled on.** Tolstoy (Shoppable Video & Quiz), Whatmore (Shoppable Videos & Reel) and ReelUp are Shopify apps that put shoppable short videos on product pages as stories, carousels and floating widgets. We take their **product-page stories** only. We build it into the theme, with no outside service, no monthly fee and no view limits.

## Theme feature, not a plugin (owner's decision, 3 Dec 2026)

- **Stories are built into this theme. Never move them into a plugin** unless the owner wants them on sites that do not run EgniTech One.
  - The viewer's buy button presses the theme's own Buy Now / Add to Cart button. A plugin would depend on theme internals it does not control.
  - Trust badges, bulk discounts, the cart drawer and the delivery estimate already live in the theme by the owner's choice.
  - The theme's git repository is the only thing deployed to each site; a plugin would add a second one.
  - A plugin brings nothing for WooCommerce compatibility or speed here. Stories never touch orders, carts or prices, and the page cost is the same either way.
- **Keep the feature in its own files with a plain saved format** (ids in product meta), so it can be lifted into a plugin later without changing any product's data.
- **Accepted cost:** on a site that switches away from this theme, the stories and their edit box disappear. The saved data stays with each product and comes back with the theme, as trust badges do.

## Owner decisions (12 Dec 2026)

1. **Where the circles sit is a site setting that each product can override**, as for featured reviews. Five spots:
   1. **Above the title.** The default.
   2. **Below the title.**
   3. **Below the product gallery.**
   4. **Below the Buy Now / Add to Cart button**, above the trust badges.
   5. **Before the bulk-discount box.**
   - **Where featured reviews use the same spot, the stories come after the reviews.**
2. **One circle per story**, each with its own cover and an optional short label under it ("Unboxing", "How to use").
3. **Videos from the Media Library, YouTube links and Instagram links.** Where a source cannot support a viewer feature (the countdown, moving on by itself, the sound button), the viewer leaves that feature out for that story only. See "What the research says".
4. **Images and videos mix.** An image shows for 5 seconds; a video plays to its end. The next story starts by itself, and after the last one the viewer starts again from the first.
   - **A countdown ring shows the seconds left in the current story**: 5, 4, 3, 2, 1 for an image, the video's remaining seconds for a video. Its green border starts full and empties as the time runs out.
5. **At most 5 stories per product and 3 site-wide.**
6. **The viewer's Buy Now button does what the page's own Buy Now does, by pressing it.** On homegears.in that adds to cart and opens the side cart (Theme Options, checked 12 Dec 2026). On a site whose Buy Now goes to checkout, the viewer goes to checkout too, so one label never means two things.
7. **Videos start muted, with a button to turn sound on.**
8. **On desktop the viewer is a phone-shaped panel in the middle of the dimmed page**, not full screen. Phones get the full screen.
9. **The owner can pick a cover for any story.** Without one, the theme picks whatever costs the page least (see "Edit box").
10. **Also in this plan** (owner said yes to each):
    - **site-wide stories**, as above;
    - **a link that opens a story**, for sharing on WhatsApp or Instagram;
    - **size, length and format warnings in the edit box**;
    - **a "seen" ring**, kept only in the shopper's browser, never on the server;
    - **an optional caption per story**, shown only when filled in;
    - **viewer events sent to Google Analytics** through the Google tag the site already loads. This reverses "Analytics" in the 3 Dec out-of-scope list.
11. **Not wanted:** product videos in the product gallery.
12. **Google Analytics gets a dedicated GA4 Measurement ID field in Theme Options**, not a tag pasted into Custom Scripts. It has its own plan (`2026-12-12-ga4-measurement-id.md`), and phase 4 below needs it built first.

## Developer's choices, not yet confirmed by the owner

- **The spot is chosen once for desktop (992px and up) and once for phones and tablets, both defaulting to above the title**, as featured reviews' placement is. The owner said "same as featured reviews"; per-device is that reading.
- **"Below the title" means under the title and its star rating, above the price**, so the stars stay with the title.
- **On a simple product that cannot be bought, stories set for below the button or before the bulk-discount box show above the title instead.** WooCommerce prints no add-to-cart area for it, so those two spots do not exist (`woocommerce-product-page.md`). The other three spots still exist and are kept. Featured reviews fall back to below the gallery.
- **Each product has an "Also show the site-wide stories" switch, on by default**, like featured reviews' switch. The owner has not confirmed that default for featured reviews either.
- **Thin progress bars along the top stay, alongside the ring.** The bars show which story of how many; the ring shows the seconds.
- **The ring sits top right, beside the sound and close buttons, and also pauses and resumes.** A visible pause is required for content that moves by itself (WCAG 2.2.2). The ring's green is the fixed green of the price's discount badge (`.egnitech-price-discount`), on a dark see-through disc so it reads over any video.
- **The viewer's Buy Now is a button alone, with no price beside it.** The owner described a button, and a price would have to follow the shopper's option choices.
- **A shared link names the story by its source and id, not its position** (`#story-media-<id>`, `#story-youtube-<id>`, `#story-instagram-<code>`), so reordering stories does not change what an old link opens.
  - **Copy link shows only on saved stories of a published product.** A draft's address changes when it is published, and a story added since the last save is not on the page yet. Where the browser gives no clipboard (a site without HTTPS), the box shows the link to copy by hand.
  - **Site-wide stories have no Copy link**: they show on every product, so there is no one page to link to.
  - **The `#story-…` part is removed from the address as soon as the story opens**, so a reload, or the address copied from the bar, does not open the story again.
  - **A file in both a product's list and the site-wide list shows twice.** Both circles share the key, so both get the seen ring, and a link opens the product's own copy.
- **A caption holds up to 80 characters**, about what can be read in a 5-second picture story, and sits at the bottom of the story above Buy Now.
- **A story counts as seen as soon as it is shown**, as on Instagram, not when watched to the end. A seen story's ring turns thin and grey, and screen readers hear "(seen)" after its label.
- **An Instagram story waits for the shopper.** The viewer cannot know when an Instagram video ends, so it never moves on from one by itself; the shopper taps Next, and the loop carries on from there.
- **A deleted or private Instagram post is not skipped.** Instagram's frame then says the link may be broken or the post removed, and no website can tell (checked 13 Dec 2026). A YouTube video that cannot play is skipped, because YouTube reports it.
- **While the focus is inside a YouTube or Instagram player, the keys are the player's.** After a tap or click on the player, Left, Right, Space and Escape go to YouTube or Instagram, not to the viewer (Right and Escape checked in Edge). The viewer never pulls the focus back: that would break YouTube's own controls for keyboard and screen-reader users. The on-screen arrows and Close always work.
- **The box refuses Instagram share links (`instagram.com/share/…`) and Instagram Stories.** A share link does not carry the post's code where an ordinary address does: read as one, "share" would pass for an account name and the wrong code would be stored. The box asks the owner to open the link and paste the address the browser then shows. Stories vanish after a day.
- **A duplicated product keeps its stories** (WooCommerce copies the meta). Unlike a customer's review, an unboxing or how-to video usually suits the copy too.

## Out of scope for this plan

Each needs its own plan if the owner wants it later.

- Quizzes (Tolstoy).
- Downloading or importing videos from Instagram or TikTok. An Instagram link plays inside Instagram's own embed.
- Stories on the home, shop or category pages, or a shop-wide feed.
- Floating video widgets and carousels.
- Tagging several products in one video.
- **Tying a story to a product option**: a "Blue" story that picks Blue when the shopper taps Buy Now while watching it. Explained to the owner on 12 Dec 2026; left out of the first build unless the owner asks for it. It can be added later without changing saved stories.
- Product videos in the product gallery (owner, 12 Dec 2026).
- AI-made or AI-edited videos.
- Likes, comments or sharing inside the viewer.

## What the research says (checked 12 Dec 2026)

| Finding | Source |
| :--- | :--- |
| YouTube: "You must not display overlays, frames, or other visual elements in front of any part of a YouTube embedded player, including player controls." | [YouTube Required Minimum Functionality](https://developers.google.com/youtube/terms/required-minimum-functionality) |
| YouTube's guide to its policies says overlays "for the purposes of obtaining user consent or playback controls (e.g. mute, full screen, play, pause, etc.)" "are acceptable so long as they do not conflict with the YouTube player UI elements". Nothing extends that to a buy button. | [Complying with YouTube's Developer Policies](https://developers.google.com/youtube/terms/developer-policies-guide) |
| YouTube: the player must be at least 200×200px; automatic playback must not start until more than half of the player is visible; a page must not have more than one YouTube player playing automatically at once. | [YouTube Required Minimum Functionality](https://developers.google.com/youtube/terms/required-minimum-functionality) |
| YouTube, under "Autoplay and scripted playbacks": "Any YouTube thumbnail that initiates a playback must be at least 120 pixels wide and 70 pixels tall." | [YouTube Required Minimum Functionality](https://developers.google.com/youtube/terms/required-minimum-functionality) |
| Instagram documents no way for a website to play, pause, mute or detect the end of an embedded post: only its embed code, `embed.js` and `instgrm.Embeds.process()`. Its oEmbed reply lists no thumbnail. "Stories are not supported." | [Instagram oEmbed](https://developers.facebook.com/docs/instagram-platform/oembed), [oEmbed reference](https://developers.facebook.com/docs/graph-api/reference/instagram-oembed) |

**What this means for the design**

- **On a YouTube story, our controls sit outside the player's box**: bars, ring, sound and close above it, Buy Now below it. The guide's allowance for playback controls is not relied on.
- **A YouTube story's circle never shows YouTube's thumbnail.** The circles are smaller than 120×70, and tapping one starts the player. The owner picks a cover, or the circle shows the placeholder.
- **Taps on a YouTube or Instagram video go to that site's player, not to the viewer.** Tap-to-skip, hold-to-pause and swipe work only outside the video there, so on phones Previous and Next become round arrows either side of Buy Now instead of invisible tap zones over the story. The on-screen arrows and Close always work; the keys too, except while the focus is inside the player (Developer's choices).
- **An Instagram story has no ring, no auto-advance and no sound button**, shows Instagram's own frame (account name, "View profile", likes, "View more on Instagram"), and needs a cover picked by the owner. Only posts and reels can be linked, never Instagram Stories.

## Rules the build must follow

These follow from the decisions above and from rules already in `ai-context.md` and `docs/built-systems/`. They are not open for decision in this plan.

### Storage

- **One meta value per product holds its ordered list; the site-wide list is one Theme Options setting in the same shape.** Each entry has a source (Media Library, YouTube or Instagram), the item's id, an optional cover image id, an optional label and caption, and an on/off switch.
- **Never store an address.** A Media Library item is its attachment id. A YouTube story stores the 11-character video id; an Instagram story stores the post or reel code and which of the two it is. Both are parsed from the pasted link. An address breaks when the site moves or a file is replaced, and a stored link could point anywhere.
- **Every write is cleaned by the sanitize callback registered with the meta and the setting**, as for featured reviews. It drops ids that are not images or videos and codes that do not match YouTube's or Instagram's pattern, and cuts the list to 5 (product) or 3 (site-wide). The site-wide list is cleaned again on every read, because Theme Options sanitizers exist only in wp-admin (`theme-options.md`). **Never** clean only in the save handler or the script.
- **Labels and captions are cleaned as featured reviews' text is (`egnitech_one_featured_review_line()`), never with `sanitize_text_field()`**, which deletes "%" plus two hex characters.
- **"Never saved" and "empty list" differ**, as for trust badges. With the box on the page (its nonce), no posted list means every story was removed. Quick Edit posts no nonce and must leave the list alone.
- **A product's empty placement means the site's.** "Site default" is stored empty, never as a copy of the site's value. **Never** add an "apply to all products" button: it writes that copy into every product (`woocommerce-product-page.md`, Featured reviews).
- **The per-product site-wide switch is on unless stored as `no`**, and the save handler always stores `yes` or `no`, as featured reviews' does.

### Edit box and Theme Options card

- **One editor serves the product box and the Theme Options card**, as featured reviews' editor does. Plain JavaScript and native HTML, with no React and no jQuery dependency. It uses `wp.media()` for picking, gives every button `type="button"`, has no nested `<form>` and no `id`s in the row `<template>`, has Move up / Move down, and announces changes through `wp-a11y`.
- **Covers are made when a story is added, never on the product page.**
  - An image story uses the image itself.
  - A Media Library video with no cover chosen: the owner's browser takes a frame about one second in, uploads it to the Media Library and fills the cover field, which the owner can replace. If that browser cannot decode the video, the box says so and the page shows a plain placeholder.
  - A YouTube or Instagram story: the box asks for a cover; without one the page shows the placeholder. **Never** use YouTube's thumbnail as a circle's cover: YouTube's rules set a 120×70 minimum for a thumbnail that starts playback (research above). Instagram supplies no thumbnail at all.
  - **Never** make covers in PHP from the video: it needs FFmpeg on the server, which breaks the no-manual-setup rule. **Never** show a video's first frame on the product page with `preload="metadata"`: it downloads video with the page.
- **Warnings appear under a story's row in the box:**
  - the server's upload limit, printed live with `wp_max_upload_size()`, so it is right on any server;
  - a video over 20MB or longer than 60 seconds (developer's starting numbers), from what WordPress records for the file;
  - a sideways video or picture, which gets black bars in an upright story. For a video this comes from the frame the browser decodes when the story is added. **Never** take it from the width and height WordPress records: phones store an upright video sideways with a note to turn it, so the recorded size would flag every phone video. Checked 12 Dec 2026 with such a file: WordPress recorded 1280×720, and the browser decoded and played it at 720×1280. This warning therefore shows only when the story is added, not after a reload;
  - a `.mov` file, which not every browser plays. The box suggests saving it as MP4.
  - **Never** ask site owners to change a server limit (owner's rule: no manual setup).
- **The Theme Options traps apply to the new card** (`theme-options.md`):
  - register each setting under the same condition its field is printed under (WooCommerce active);
  - give each default the same value in all three places;
  - an unticked box is stored as `''`, never `no`;
  - add every setting the front end reads to `egnitech_one_prime_options()`.
- **Changing any stories setting clears the whole page cache**, as featured reviews' settings do (`page-cache.md`). Saving a product already purges that product's page.

### Product page

- **Print the circles from a `render_block` filter or a WooCommerce hook. Never add a Shortcode block to the pattern**: a Single Product template saved in the Site Editor keeps its old copy (`templates-and-patterns.md`).
  - **Above the title:** at the top of the `egnitech-product-info-column` group, which exists in both Gallery Layout modes.
  - **Below the title:** put before the product's own price block, which is picked out by `isDescendentOfSingleProductTemplate`, as the sale badge in `inc/theme-setup.php` picks it out. **Never** filter `core/post-title` or the rating block for every page: related products' titles use the same blocks.
  - **Below the gallery, below the button, before the bulk-discount box:** the featured reviews' hooks, each running after the reviews. Before the box, that means a priority between the reviews' 10 and the box's 15.
  - The Add to Cart + Options migration warning written for featured reviews applies here too (`woocommerce-product-page.md`).
- **The page is cached whole, so PHP never decides which device is looking.** Print a row of circles at each chosen spot: once when both screen sizes share a spot, otherwise twice, with CSS at 992px hiding one. Print **one** viewer `<dialog>` at the end of the page. The rows carry no `id`s; the shared link and the seen ring work on whichever row is showing.
- **A product with no switched-on stories prints nothing and loads no story CSS or JS.** Register the script and stylesheet once, enqueue them only on product pages that have stories, and version each with `egnitech_one_asset_version()` (`assets-and-versioning.md`).
- **Nothing heavy loads with the page.** The circles show small cover images, lazy-loaded. A video, YouTube's player and Instagram's `embed.js` load only when their story opens. **Never** autoplay anything in the circles: product-page weight is the owner's concern.
- **The seen ring and the shared link live in the browser**: `localStorage`, and the `#` part of the address, which never reaches the server or the page cache. **Never** pick a story order or a seen state in PHP.

### Viewer

- **A `<dialog>` opened with `showModal()`, printed once at the end of the page. Never put it inside the gallery column**: that column is sticky on desktop and traps anything inside it under other layers, which is why the gallery's lightbox is moved to `<body>` (`woocommerce-product-page.md`). Give it its own element ids, never the gallery's.
- **Buy Now closes the viewer and stops playback, then presses the page's real button**, as the sticky Buy Now bar does. A modal dialog makes the rest of the page unclickable, and the side cart is an ordinary page element, not a dialog (checked on homegears.in, 12 Dec 2026). It would open underneath the viewer, out of reach. **Never** give the viewer its own form, quantity or add-to-cart request. On a variable product with no choice made, close the viewer and scroll to the option choices.
  - **The viewer's button is the page's main button**, as the sticky bar's is: Buy Now when it is on, otherwise Add to Cart. Two kinds of product have no button in the viewer: one with no button on the page (it cannot be bought), and a grouped product, whose button needs quantities chosen first. The sticky bar skips grouped products for the same reason.
- **Media Library videos play in one `<video>` element whose source changes.** It is printed in the viewer with no source until a video story opens, has `playsinline`, and stays `muted` until the shopper turns sound on. A fresh element per story risks iPhone starting the next video silent or not at all. Test on an iPhone first.
- **YouTube:** the player comes from `youtube-nocookie.com`, and YouTube's player script loads when the first YouTube story opens. The ring and auto-advance read the player's time and end. A video YouTube refuses to embed is skipped.
- **Instagram:** Instagram's own embed code and `embed.js`, loaded when the first Instagram story opens.
- **Moving content must be stoppable (WCAG 2.2.2).**
  - The ring pauses and resumes. Holding a finger or the mouse down pauses, Space pauses, and playback pauses while the tab is hidden.
  - Left and Right move between stories, and Escape closes the viewer, returning focus to the circle, except while the focus is inside a YouTube or Instagram player (Developer's choices).
  - **With `prefers-reduced-motion`, nothing moves on by itself**: the shopper taps Next.
- **Sound, once turned on, stays on until the viewer closes.**
- **Standing theme rules apply**: CSS scoped to the feature's own classes, `light-dark()` for colours, `var(--egnitech-on-accent, …)` for text on the Accent, `:focus-visible` rings, inline SVG icons with `width` and `height`, PHP 8.4 and WordPress 7.0 features only, `declare(strict_types=1);`, and no new file over 600 lines.

### Google Analytics events

- **The story script sends events to whatever Google tag the page already has**: through `gtag()` when it exists, otherwise as a `dataLayer` push for Tag Manager. With neither, it sends nothing.
  - **Never** load Google's tag from the story script.
  - **Never** write into the Custom Scripts option from code (`custom-scripts.md`).
- **The tag comes from the GA4 Measurement ID field**, built 12 Dec 2026. Its rules are in `docs/built-systems/google-analytics.md`.
- **homegears.in loaded no Google tag on 12 Dec 2026.** The logged-out home and product pages had no Google script and no After DOM or Delayed snippets. Nothing is recorded there until a Measurement ID is saved.
- **Events** (built 13 Dec 2026, `patterns/single-product-details/product-stories-analytics.js`): viewer opened (`story_viewer_open`), story shown (`story_view`), watched to the end (`story_complete`), sound turned on (`story_sound_on`), Buy Now pressed (`story_buy_click`), viewer closed (`story_viewer_close`, with `story_seconds_watched`). No personal data.
- **The viewer calls the analytics file only as `analytics?.`. Never drop the `?.`**: a content blocker may block a file whose name says analytics (EasyPrivacy's list did not match it on 13 Dec 2026), and without the file every call would throw and stop the viewer.
- **Never rename an event or a parameter.** GA4 keeps reports and custom definitions by name: a renamed one starts again from nothing, and a custom definition's parameter cannot be changed once saved. The `story_` prefix lets one Tag Manager trigger catch them all, and keeps them apart from GA4's own events such as `video_start`.
- **Each event names its story: `story_key` (as in shared links, so it survives relabelling and reordering), `story_label`, `story_type` (image, video, youtube or instagram) and `story_position`.** **No product parameter** (developer's choice): GA4 records the page's address and title with every event, and the page names the product.
- **A story's view and its end count once per opening.** The viewer loops for as long as it is open, so counting every lap would let one idle shopper add views without end.
- **A story counts as shown once it has really started**: a picture once its file has loaded, a video or YouTube video once it plays, an Instagram post once Instagram's script has run. A story skipped because it cannot load is never counted; one the browser would not start counts once the shopper presses Play.
- **"Watched to the end" is never sent for an Instagram post** (no website can tell when one ends), nor for a picture under reduced motion, which never runs out.
- **Seconds watched count only while the stories play**: not while paused, held or in a hidden tab. An Instagram post counts as playing for as long as it is on show.
- **Known limits:**
  - a tag set to "Delayed" in Custom Scripts misses any event sent before it loads;
  - a shopper who leaves the page with the viewer open sends no close event;
  - sound turned on with YouTube's own button is not counted, only the viewer's.
- **A breakdown by story needs the parameters registered once in GA4** (event counts by event name, or by page, need nothing): Admin > Data display > Custom definitions. Under Custom dimensions, one per parameter, scope Event: `story_key`, `story_label`, `story_type`, `story_position`. Under Custom metrics, `story_seconds_watched`, unit Seconds. Reports show them 24–48 hours later.
- **With Tag Manager instead of the GA4 field**, the owner adds a Custom Event trigger matching the regex `^story_`, a GA4 Event tag sending the event name `{{Event}}` on that trigger, and a Data Layer Variable for each parameter above.

## Build phases

Each phase works on its own and is tested in a local copy before the next one starts. **The owner tests on real devices and the live site only once, after phase 5** (owner's decision, 12 Dec 2026): never ask for a test between phases. Add each phase's checks that need a real device, the live site or the owner's accounts to "Owner's test pass" below.

1. **Media Library stories, end to end.** Storage and the sanitize callback (`inc/woocommerce-product-stories.php`), the Product Stories box with covers and warnings, circles at the five spots on each device with the site setting and product override, the viewer (bars, ring, sound, loop, keyboard, reduced motion) and Buy Now. **Built 12 Dec 2026.** Every check below passed in a local copy (WordPress 7.1.4, WooCommerce 11.3.2, PHP 8.4), in Microsoft Edge at desktop and phone sizes, as Administrator and as Shop Manager. Not yet tried: Safari on an iPhone, any real phone, and the live site. Verify:
   - with WP-CLI, write a list with a bad id, an address and 8 entries, and read back a clean list of 5 or fewer;
   - by hand: add, reorder, switch off and remove stories, save and reload; Quick Edit a product and check the list is unchanged;
   - a product without stories prints no story markup and loads no story files;
   - videos download only after the viewer opens;
   - Buy Now on a simple and a variable product, with Buy Now set to the side cart and to checkout.
2. **Site-wide stories, captions, shared links and the seen ring.** **Built 12 Dec 2026.** Every check below passed in the same local copy and browser as phase 1, and phase 1's checks passed again. Not yet tried: a real phone, and links opened from WhatsApp and Instagram. Verify:
   - the order (the product's own, then site-wide), and the per-product switch, which Quick Edit leaves alone;
   - with WP-CLI, write 6 site-wide entries and read back 3; a phase 1 list without captions reads back clean;
   - a product with no stories of its own prints nothing and loads no story files when its switch is off or no site-wide stories are set;
   - an old shared link still opens the right story after reordering; a link to an unknown or switched-off story opens nothing; where the browser refuses to start a video by itself, the linked story opens paused with Play on the ring;
   - the seen ring survives a reload and carries a site-wide story's seen state to other products, and the viewer still works with the browser's storage blocked;
   - saving a changed site-wide list in Theme Options clears the page cache, including removing every story; an unchanged save does not.
3. **YouTube and Instagram links.** **Built 13 Dec 2026.** Every check below passed in the same local copy, in Microsoft Edge at desktop and phone sizes and in WebKit (Playwright's build at iPhone 13 size), and phases 1 and 2's checks passed again. That WebKit started YouTube muted by itself in phase 3's runs but refused to in phase 4's, with phase 3's viewer as well, so the start is YouTube's and WebKit's choice; a refused start shows Play on the ring and one tap plays it, in WebKit and in Edge set to need a tap for any playback. Not yet tried: Safari on a real iPhone, and addresses copied in the YouTube and Instagram apps. Verify:
   - nothing loads from YouTube or Instagram before their story opens, and a product without such a story loads no script for them;
   - with WP-CLI, ids that do not fit YouTube's or Instagram's pattern are dropped, and an id such as `12_abc` is never read as attachment 12;
   - nothing of ours lies over a YouTube player or Instagram post, and each button gets its own taps, at 360×640, 390×664, 1280×900 and 1366×650;
   - a YouTube story: the ring counts down; the sound button turns YouTube's sound on and off; the ring and a hold pause it; YouTube's own pause and play keep the ring in step; it moves on at its end; where the browser refuses to start it, Play on the ring starts it;
   - an Instagram story waits for Next, has no ring or sound button, plays with a tap inside it without leaving the page, and its frame is gone after Next, Previous, Close or Buy Now;
   - a YouTube id YouTube rejects, and YouTube's or Instagram's script blocked, skip the story; when every story fails, the viewer stops on the last with Play on the ring; links to a YouTube id with `_` and to an Instagram post open those stories;
   - the box takes 18 forms of pasted address and refuses 12, Enter in its field never saves the product, and links save on a product and in the site-wide list.
4. **Google Analytics events.** **Built 13 Dec 2026.** Every check below passed in the same local copy, in Microsoft Edge, with Google's own gtag.js for a made-up Measurement ID, served from a copy; its requests were answered inside the test browser, so no event reached Google. Phases 1 to 3's checks passed again. **Not done:** GA4's DebugView or Realtime on a real property (the owner's, in the test pass). Verify:
   - with an ID saved, the hits Google's tag builds carry each event's name and parameters; a story without a label sends no label; only the close event carries the seconds;
   - a story's view and end count once per opening, and again in the next opening; a story skipped because it cannot load sends no view; an Instagram post never sends an end, nor a picture under reduced motion;
   - the seconds leave out time paused with the ring and time in a hidden tab;
   - a shared link sends the open event for its story; Buy Now sends its press and then the close, and both still leave when Buy Now goes straight to checkout;
   - a video the browser would not start sends its view only once Play is pressed;
   - with only a `dataLayer` on the page, every push carries every parameter; with neither, no `dataLayer` or `gtag` appears and nothing is sent;
   - with the analytics file blocked, the viewer works as before and sends nothing.
5. **Docs.** Move this plan's rules into `docs/built-systems/woocommerce-product-page.md` and change its row in `ai-context.md` to `Built`.

## Owner's test pass, after phase 5

One pass covers this plan, featured reviews (`2026-12-10-featured-reviews.md`) and the GA4 field (`2026-12-12-ga4-measurement-id.md`). Clear the whole page cache once after the code reaches the site.

- **Product stories, phase 1. Safari on an iPhone first, then an Android phone:** videos play inside the viewer, not full screen, and start muted; the sound button; tap, swipe and hold to pause; the ring counts down; the viewer moves on by itself and loops; Buy Now opens the side cart.
- **Product stories, phase 1, the edit box on the live site:** add a video recorded on a phone. Its cover comes out upright, and big or long files get warnings.
- **Product stories, phase 2, on a phone:** a story link sent through WhatsApp, and one opened inside Instagram, opens that story; a watched story keeps its seen ring after a reload; a caption reads clearly over a bright video. Open a story link once more on an iPhone in Low Power Mode, which may refuse to start a video by itself: the story should open with Play on the ring, and one tap plays it.
- **Product stories, phase 2, the edit box on the live site:** Copy link puts the story's link on the clipboard.
- **Product stories, phase 3, on a phone, Safari on an iPhone first:** a YouTube story plays inside the viewer, or opens with Play on the ring where the phone will not start it, and one tap plays it; the sound button turns its sound on; the round arrows either side of Buy Now move between stories. An Instagram reel plays with a tap inside its frame without leaving the page, and the frame scrolls to "View more on Instagram". Open a YouTube story once more in Low Power Mode.
- **Product stories, phase 3, the edit box on the live site:** paste an address from the YouTube app's Share > Copy link, and one from the Instagram app's; each adds a row. If Instagram gives a `/share/` address, the box asks for the opened address instead.
- **Product stories, phase 4, with the GA4 ID saved:** open a story, let one play to its end, turn sound on and press Buy Now; GA4's Reports > Realtime lists `story_viewer_open`, `story_view`, `story_complete`, `story_sound_on`, `story_buy_click` and `story_viewer_close`. Register the custom definitions ("Google Analytics events" above) the same day. Then play a YouTube story to its end: GA4's own YouTube tracking ("Video engagement", on by default) is left out of the copy of Google's tag a made-up ID gets, so it was never tested with the viewer. If the ring stands still or the story never moves on, switch Video engagement off: Admin > Data collection and modification > Data streams > the web stream > Enhanced measurement.
- **Featured reviews:** a real phone and Safari, and the slider pausing while the tab is hidden.
- **GA4:** with the owner's ID saved, Reports > Realtime or DebugView shows a visit. Saving the ID is not part of the test: GA4 records only from the day an ID is saved, so save it as soon as the code is live.

## Things to check when this is started

- **The Add to Cart + Options migration** (`2026-11-15-add-to-cart-options-migration.md`) replaces the button the viewer presses. If that migration starts first, the viewer's button is built against the new block.
- **Crowding.** Featured reviews and stories can share a spot, such as below the button on phones. Check the details column there.
- **Safari on iPhone first.** It plays inline video only with `playsinline`, and autoplays only with `muted`.
- **Instagram, checked 13 Dec 2026** in Edge and in WebKit (Playwright's build at iPhone 13 size), not on a real iPhone: the embed is built from the stored code with Instagram's embed code and `embed.js`, with no call to its oEmbed endpoint, and a reel plays inline with sound inside the viewer's dialog. The freeze on the first frame reported in a [WordPress support thread](https://wordpress.org/support/?p=18516976) did not happen.
