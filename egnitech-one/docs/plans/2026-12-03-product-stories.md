# Plan: product stories (story circles with videos and images on the product page)

- **Written:** 3 Dec 2026
- **Last reviewed:** 24 Dec 2026 (the owner's checks on the live site; built and tested on WordPress 7.1.4 and WooCommerce 11.3.2 in a local copy on 12–13 Dec)
- **Status:** The owner answered the decisions on 12 Dec 2026. Phases 1 to 4 were built and tested in a local copy on 12–13 Dec 2026, and phase 5 moved the rules to `docs/built-systems/woocommerce-product-page.md` (Product stories) on 13 Dec 2026. The owner tests every phase in one pass ("Owner's test pass" below). The code is on the live site, and the pass started on 20 Dec 2026: **continue from "Results so far"** there. No story has been added on the live product page yet.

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
9. **The owner can pick a cover for any story.** Without one, the theme picks whatever costs the page least (`docs/built-systems/woocommerce-product-page.md`, Product stories).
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

## Rules

Moved to `docs/built-systems/woocommerce-product-page.md` (Product stories) when built (13 Dec 2026). That file is canonical; this one keeps the decisions, research and build record. The owner's Google Analytics steps moved to "The owner's Google Analytics setup" below.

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
5. **Docs.** **Done 13 Dec 2026.** This plan's rules moved to `docs/built-systems/woocommerce-product-page.md` (Product stories), and its row in `ai-context.md` is `Built`.

## Owner's test pass, after phase 5

One pass covers this plan, featured reviews (`2026-12-10-featured-reviews.md`), the GA4 field (`2026-12-12-ga4-measurement-id.md`), Tag Manager with the load types (`2026-12-15-google-tag-manager-and-load-types.md`), and visitor journeys (`docs/built-systems/visitor-journeys.md`). Clear the whole page cache once after the code reaches the site.

### Results so far (20–24 Dec 2026)

The owner saved a GA4 ID and tested it, then switched to Tag Manager with GA4 inside the container, and reports it working. Which checks they ran is not recorded.

Claude then checked the live pages in headless Edge, with every analytics hit recorded and blocked:

- **Passed, as the site is set (Tag Manager, Normal):**
  - the container prints once on the home, shop, product, cart and account pages, and not on the login page;
  - GA4 gets exactly one page view on the home, shop, product and cart pages, and none more when the cart drawer opens or a bulk tile is pressed;
  - a landing address with `gclid` reaches GA4 whole.
- **Passed, After DOM and Delayed:** results in `2026-12-15-google-tag-manager-and-load-types.md`, "Owner's checks".
- **Passed, "View cart" in the bulk-discount notice** (added 16 Dec): it opens the drawer without leaving the page, at desktop and phone size, with a simulated cart.
- **Passed, the description's pictures loading on scroll** (live since 20 Dec): in Edge and WebKit, at phone and desktop size, all seven arrive in shape and none of them moves the text.
- **Failed, as expected: no story event reaches GA4.** The theme sent all six, and the container has no tag for them. With the Google Analytics choice and the same GA4 ID, all six arrived. The events code was run by hand, because the product page has no story.

After the jQuery, slide cart and favicon changes went live, late on 20 Dec, Claude checked them in Edge, WebKit and Firefox. Every add to cart and every cart answer was made up in the browser, so nothing reached the shop:

- **Passed, jQuery waiting:** it waits on the home, shop, category, product, search, blog and "not found" pages, and loads at once on the cart, account and login pages. No script errors on any of them, and GA4 still gets one page view per page. The checkout page was not seen: with an empty cart it sends the visitor to the cart.
  - Google's loading number came 0.1 to 0.2 seconds sooner on steady imitated 4G lines (sooner in 18 of 23 pairs of loads; a run with taps is left out, because it delays every request, and there 3 of 4 pairs came later): about 1 to 1.3 seconds on fast 4G and 2.3 on slow 4G, where the limit is 2.5.
  - On slow 4G over HTTP/3, which phones use, it was 2.5 to 5.7 seconds both before and after, too unsteady to compare. Without an imitated line the difference was too small to see.
- **Passed, the slide cart's loading ring:** the ring, then the product, never "Your cart is empty". Also when the cart's answer came late or failed once, from the bar at the bottom, and after a tap before the scripts were ready. An empty cart still shows its message at once.
- **The favicon shows, with one thing to change:** every page prints it, and Edge and Firefox store it as the tab icon. It is a WebP (step 6). The new field itself needs a login, so it was not seen on the live site.
- **Found: the Airtel line these checks ran on is answered from Europe** (step 6). Around 23:40, 5 of 28 loads of the product page were unfinished after 25 seconds; of the 80 loads after that, none was. The cause of those stalls is not known: the route was the same both times.

The owner's own checks, 24 Dec 2026:

- **Passed on a phone:** Buy Now shows the ring in the slide cart. Featured reviews work on a Samsung S25 in Chrome.
- **Seen, then changed at the owner's request:** the Google Tracking tooltips. Each choice now has its own, and a heading's tooltip is only about the heading.
- **Blocked: a test order.** The checkout page opens on a desktop with the right product, price and free shipping, but says "There are no payment methods available", so nobody can order. The theme's code does not touch payment methods.

**Continue here:**

1. **Story events in the container** ("The owner's Google Analytics setup" below), before the first story goes live: GA4 cannot fill in earlier days. Claude offered to make a Tag Manager import file with the variables, trigger and tag; the owner has not answered.
2. **Add stories to the live product**: a video recorded on a phone, a YouTube link and an Instagram reel. Then run the story checks below.
3. **Featured reviews in Safari on an iPhone.** Auto-slide is off on the live product, so the hidden-tab check applies only if it is switched on.
4. **A payment method in WooCommerce > Settings > Payments, then one test order** through to the thank-you page. The live checkout has not taken an order since jQuery began to wait on other pages (20 Dec).
5. **Ad credit**, once the container has Google Ads, Meta and Taboola tags.
6. **The site's own content, not theme code:**
   - **Re-export the featured picture with stronger compression.** It is an animated AVIF on purpose (owner, 20 Dec 2026): 763 KB for 150 frames, where `hg-green-zapinator-plus5.avif` has the same length and frame count in 251 KB. **Never** suggest replacing the animation with a still or a video: AVIF already uses video compression, and a low speed-test score is no reason to (`docs/built-systems/woocommerce-product-page.md`).
   - **One Airtel line is answered from Europe.** On 20–21 Dec 2026 it got this site from Marseille or Paris, and Cloudflare's own site from Delhi at the same moment. The 763 KB animation took 1 to 2.2 seconds, a 603 KB file from Delhi 0.1, and a stored page's first byte 0.7 to 1.1. [Another site owner reports the same](https://deepakness.com/blog/cloudflare-india-routing/) for free-plan sites on Airtel since early December; this site's Cloudflare plan is not known here. To see who is affected, open `/cdn-cgi/trace` on the site from phones on Airtel and on Jio and read `colo=`: `DEL` or `BOM` is India, `MRS` or `CDG` is Europe. **Never** blame the theme for a slow load before reading it.
   - The product's short description is only "hello". Shoppers see it under the price, and link previews use it.
   - **Save the favicon as a PNG.** The owner chose a 512 × 512 WebP on 20 Dec 2026. Browser tabs show it, but [Google Search's list of favicon formats](https://developers.google.com/search/docs/appearance/favicon-in-search) has no WebP. A PNG larger than 512 × 512 also goes through the crop step, which makes the small sizes. `/favicon.ico` answers 404 either way: nginx answers it itself, without asking WordPress (checked 20 Dec 2026). Browsers and Google read the tags in the page instead.
7. **Until the theme's scripts run, Buy Now adds the product by reloading the page** (found 20 Dec 2026, not offered). On the live page they were ready about 9 seconds after opening on slow 4G and 2 to 2.5 on fast 4G, with or without jQuery waiting, because the Inter font and the animation are sent first. A smaller font file plus asking for the script files straight after the stylesheets made that 2 to 4 seconds and about 1.2, but over HTTP/2 it took Google's number on slow 4G from 2.27 to 2.56, past the limit of 2.5. **Never** ask for those files at the top of the head: it held the stylesheets back and drew the page nearly two seconds later.

### The checks

- **Product stories, phase 1. Safari on an iPhone first, then an Android phone:** videos play inside the viewer, not full screen, and start muted; the sound button; tap, swipe and hold to pause; the ring counts down; the viewer moves on by itself and loops; Buy Now opens the side cart.
- **Product stories, phase 1, the edit box on the live site:** add a video recorded on a phone. Its cover comes out upright, and big or long files get warnings.
- **Product stories, phase 2, on a phone:** a story link sent through WhatsApp, and one opened inside Instagram, opens that story; a watched story keeps its seen ring after a reload; a caption reads clearly over a bright video. Open a story link once more on an iPhone in Low Power Mode, which may refuse to start a video by itself: the story should open with Play on the ring, and one tap plays it.
- **Product stories, phase 2, the edit box on the live site:** Copy link puts the story's link on the clipboard.
- **Product stories, phase 3, on a phone, Safari on an iPhone first:** a YouTube story plays inside the viewer, or opens with Play on the ring where the phone will not start it, and one tap plays it; the sound button turns its sound on; the round arrows either side of Buy Now move between stories. An Instagram reel plays with a tap inside its frame without leaving the page, and the frame scrolls to "View more on Instagram". Open a YouTube story once more in Low Power Mode.
- **Product stories, phase 3, the edit box on the live site:** paste an address from the YouTube app's Share > Copy link, and one from the Instagram app's; each adds a row. If Instagram gives a `/share/` address, the box asks for the opened address instead.
- **Product stories, phase 4, with the GA4 ID saved:** open a story, let one play to its end, turn sound on and press Buy Now; GA4's Reports > Realtime lists `story_viewer_open`, `story_view`, `story_complete`, `story_sound_on`, `story_buy_click` and `story_viewer_close`. Register the custom definitions ("The owner's Google Analytics setup" below) the same day. Then play a YouTube story to its end: GA4's own YouTube tracking ("Video engagement", on by default) is left out of the copy of Google's tag a made-up ID gets, so it was never tested with the viewer. If the ring stands still or the story never moves on, switch Video engagement off: Admin > Data collection and modification > Data streams > the web stream > Enhanced measurement.
- **Featured reviews:** a real phone and Safari, and the slider pausing while the tab is hidden.
- **Tag Manager and load types** (`2026-12-15-google-tag-manager-and-load-types.md`), with the real container:
  - Tag Manager's preview mode shows the container loading in each load type, with Page View firing once per page;
  - with Both, whether the story events show up in the preview;
  - a test ad link carrying `gclid`, `fbclid` and `tblci`, with Delayed chosen, left for another page within 3 seconds: Google Ads, Meta's Test events and Taboola still credit the click;
  - with GA4 on Normal and Tag Manager on Delayed, Realtime shows one page view per page.
- **Visitor journeys** (built 26 Dec 2026), after switching them on and putting a parameter on each ad's landing page address:
  - a click on a running ad of each platform, on a phone: Visitor journeys > All journeys shows it within a minute, with the right source. With the optional parameters, the campaign's and ad's names are there too, not the words in braces;
  - two ads of different platforms on the same phone, then a test order: one person with the visits in the right order, and the same journey on the order's own screen. Marked Returned (RTO) there, it leaves the sales in the report;
  - Safari on an iPhone, opened again more than 7 days later: a second visit of the same person, not a new visitor;
  - a click inside the Facebook and Instagram apps is recorded. The same person in Chrome or Safari later counts as someone else, because those apps keep cookies of their own.
- **Buy Now on a phone on mobile data:** the slide cart opens with a turning ring and then shows the product, never "Your cart is empty". Once more, tap Buy Now the moment the page appears.
- **The favicon, once it is a PNG:** the browser tab shows it on a phone, also in a private window. Google says its results can take several days to several weeks to pick it up.
- **The description's pictures:** on a phone on mobile data, flick fast down the live product page. The pictures fill in as they come near and the text stays still.
- **Google's real-visitor numbers:** the top section of PageSpeed Insights for the site. "No Data" there means too few visitors so far, not a fault.
- **GA4:** with the owner's ID saved, Reports > Realtime or DebugView shows a visit. Saving the ID is not part of the test: GA4 records only from the day an ID is saved, so save it as soon as the code is live.

## The owner's Google Analytics setup

- **homegears.in loads Tag Manager alone, with GA4 inside the container** (checked 20 Dec 2026). Nothing in the container passes on the story events yet, so the Tag Manager step below is still to do.
- **A breakdown by story needs the parameters registered once in GA4** (event counts by event name, or by page, need nothing): Admin > Data display > Custom definitions. Under Custom dimensions, one per parameter, scope Event: `story_key`, `story_label`, `story_type`, `story_position`. Under Custom metrics, `story_seconds_watched`, unit Seconds. Reports show them 24–48 hours later.
- **With Tag Manager instead of the GA4 field**, the owner adds a Custom Event trigger matching the regex `^story_`, a Data Layer Variable for each parameter above, and a GA4 Event tag on that trigger, with the GA4 ID, the event name `{{Event}}` and those variables as its event parameters. Then they publish the container.

## Things to check when this is started

- **The Add to Cart + Options migration** (`2026-11-15-add-to-cart-options-migration.md`) replaces the button the viewer presses. The stories were built first, against the current block, so that migration must re-point the viewer and move the circles' spot before the bulk-discount box (its item 9, added 13 Dec 2026).
- **Crowding.** Featured reviews and stories can share a spot, such as below the button on phones. Check the details column there.
- **Safari on iPhone first.** It plays inline video only with `playsinline`, and autoplays only with `muted`.
- **Instagram, checked 13 Dec 2026** in Edge and in WebKit (Playwright's build at iPhone 13 size), not on a real iPhone: the embed is built from the stored code with Instagram's embed code and `embed.js`, with no call to its oEmbed endpoint, and a reel plays inline with sound inside the viewer's dialog. The freeze on the first frame reported in a [WordPress support thread](https://wordpress.org/support/?p=18516976) did not happen.
