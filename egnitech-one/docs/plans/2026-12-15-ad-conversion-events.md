# Plan: ad conversion events (add to cart, begin checkout and purchase) for Google, Meta and Taboola

- **Written:** 15 Dec 2026
- **Last reviewed:** 15 Dec 2026 (WooCommerce 11.3.0 source, Taboola's WooCommerce plugin 1.1.8, and the live homegears.in pages, read that day). On 26 Dec 2026 only the ban on our own UTM capture was changed, the ready-made UTM parameters were added, and the server task's list of parameters was checked again
- **Status:** Draft. The owner decided 1, 2, 3, 7 and 8 on 15 Dec 2026 (marked below); 5 and 6 wait for the owner after the industry-practice notes added that day. Third-party checkouts were researched the same day ("Third-party checkouts" below). The Shiprocket half waits for the owner, who is contacting Shiprocket for its WooCommerce plugin or a test store. The other decisions are open. Nothing is built.

## What the owner asked for (15 Dec 2026)

Traffic will come from Taboola, Google Ads and Meta ads. The theme should send an event to them:

- **"Add to cart"** when the side cart (the mini-cart drawer) opens;
- **"Buy now"** when the shopper presses the checkout button in the side cart.

On 15 Dec 2026 the owner added two things:

- **a purchase event** when the purchase completes;
- **support for stores that use Shiprocket Checkout or Razorpay Magic Checkout**, whose plugins replace the Buy Now button with their own.

## Open before the build starts

Settle these first. The details are in the sections named.

1. **Product id format and value basis**: confirm the recommendations in decisions 5 and 6.
2. **Cash on delivery**: does the shop take it, and does a COD order count as a purchase when placed, or only prepaid orders (decision 7)?
3. **Shiprocket's answers** (the owner is asking them; "Third-party checkouts" below):
   - Where does the shopper land after paying, by card and by COD? Is it WooCommerce's order-received page?
   - How is a Shiprocket order marked in WooCommerce (payment method or a field)?
   - Does its checkout charge the theme's bulk-discount price?
   - Can it send events to a Taboola pixel, or pass them to the store's page for every order?
   - On a page with Tag Manager and no `gtag()`, how do its events reach the page? Does its `dataLayer` route carry `begin_checkout` and `purchase` with value and items?
   - Can we have its WooCommerce plugin, or a test store?
4. **One test order each** on a Razorpay Magic Checkout store and a Shiprocket store ("Owner's test pass").
5. **Later, outside this repo:** the nginx change so ad click ids no longer skip the page cache ("Server task" below).

## How the live site works today (checked 15 Dec 2026)

- **One simple product, with no SKU.** Its only button is **Buy Now**, and it **opens the side cart** rather than going to checkout. So on homegears.in the button labelled "Buy Now" is the add to cart, and the side cart's checkout button starts checkout.
- **Bulk discounts are on**, and prices are in INR with no decimals.
- **No Google, Meta or Taboola tag is on any page fetched.** Changed by 20 Dec 2026: the owner's Tag Manager container is on every page, with GA4 in it and no ad platform's tag yet.
- **WooCommerce's Order Attribution is running.** It already records each order's `utm_*` values, referrer and device type, but not ad click ids. The ban on our own UTM capture that stood here was reversed by the owner on 26 Dec 2026: Visitor journeys (`docs/built-systems/visitor-journeys.md`) records every visit, and its copy on the order holds the click ids a server-side purchase event would need. Order Attribution stays on.

## What the events are for

- **Platforms bid on purchases. Add to cart and begin checkout are supporting signals**, used in three ways:
  - to give bidding something to learn from while purchases are still few;
  - to build retargeting audiences ("added but did not buy");
  - to compare campaigns, ads and Taboola sites on add-to-cart rate long before they have enough purchases to compare on.
- **These two events alone cannot measure return on ad spend or train purchase bidding.** Purchase is decision 7.
- **A wrong add-to-cart count is worse than none.** Inflated adds teach Taboola and Meta to buy clickers who never pay. Every rule below exists to count each real add exactly once.

## Owner decisions

1. **Add to cart: fire when a product is really added, not whenever the side cart opens.** **Confirmed by the owner on 15 Dec 2026.** On homegears.in the two happen together. But:
   - the side cart also opens from the header cart icon, with nothing added;
   - an add WooCommerce refuses (sold individually and already in the cart, out of stock) adds nothing;
   - on a site whose Buy Now goes straight to checkout, a product is added and the side cart never opens.
2. **"Buy now": when should it fire?** **The owner chose (b) on 15 Dec 2026**, with one exception: stores using Shiprocket Checkout or Razorpay Magic Checkout ("Third-party checkouts" below). Whichever is chosen, it is sent under each platform's own name for starting checkout (`begin_checkout`, `InitiateCheckout`, `start_checkout`), never as a custom "buy now" event. Two reasons:
   - The platforms optimise only on their own named events.
   - On homegears.in the product page's Buy Now button *is* the add to cart.
   
   The two options:
   - **a. The owner's wording: a press on the side cart's checkout button.** This misses the cart page's "Proceed to checkout", any Buy Now set to go straight to checkout, and links straight to checkout. It also fires as the page is being left, so some presses are lost.
   - **b. Recommended: when the checkout page opens with items in the cart, once per cart per visit.** This covers every way into checkout. On homegears.in nearly every checkout starts in the side cart, so the counts should differ little from (a). It needs the checkout page kept out of the page cache (phase 1 checks this).
3. **How the ad platforms' tags reach the page: Google Tag Manager** (owner's preference, 15 Dec 2026; the developer agrees). Tag Manager loads every platform's tag: GA4, Google Ads, Meta and Taboola. The theme's only job is to push each event into `dataLayer` with everything those tags need.
   - **Why it fits:**
     - tags change without a theme release;
     - Tag Manager's preview mode shows each event before publishing;
     - server-side Tag Manager can later carry Meta's Conversions API and Taboola's server-to-server events (phase 4) without changing the theme.
   - **GA4 is set up inside Tag Manager, and the store chooses Tag Manager, not Both, in Theme Options' Google Tracking picker.** With Both, the page has `gtag()` and the theme sends its events there (rules below). Google does not document whether Tag Manager's triggers, and so its Meta and Taboola tags, see `gtag()` events. Both with GA4 also inside the container counts every GA4 page view twice.
   - **The theme never calls `fbq()`, `_tfa.push()` or a Google Ads `conversion` itself.** Every platform's tag lives in the container.
   - **The container gets its own Tag Manager field in Theme Options > Advanced** (owner, 15 Dec 2026; built the same day, `docs/built-systems/google-analytics.md`).
   - **One container per store.** Build it once, export it, import it into each store and change the IDs (developer's suggestion).
   - **Taboola is set up by hand in Tag Manager, never with Taboola's WooCommerce plugin** (owner, 15 Dec 2026). That plugin was read on 15 Dec 2026 and would miscount on this theme:
     - it values an add at the product's price times quantity, without the bulk discount;
     - a no-reload add counts only if WooCommerce's fragment refresh runs its script;
     - it records nothing for a shop-page button add (Store API), or for a full-page add that redirects to checkout.
   - **The cost:** Tag Manager needs someone who knows it. A wrong trigger fails silently, so every change is checked in preview mode first.
   - **Not chosen:** one Theme Options field per platform, with the theme printing each base code.
4. **Google Ads: its own conversion tag (recommended), or conversions imported from GA4?**
   - Importing GA4's events needs no extra code.
   - But Google says conversions imported from Google Analytics are not supported for enhanced conversions, which phase 4 would need.
   - In Tag Manager the recommended route is one Google Ads conversion tag per event, plus Google's Conversion Linker tag.
5. **Product id format.** Waiting for the owner.
   - **Industry practice (checked 15 Dec 2026):** the id sent with each event must be the id of the same product in the product feeds.
     - Google Ads requires the event's `id` to "match one of the following attributes from your Google Merchant Center Product Feed: `id, item_group_id, or display_ads_id`".
     - Merchant Center recommends SKUs as ids where possible, and says "Once you've assigned an ID to a product, don't change it."
     - Meta's catalogue ads need `content_ids` or `contents` on these events to tie them to catalogue items.
   - **Recommended:**
     - the SKU, only if every product and every variation has a unique SKU that will never change;
     - otherwise WooCommerce's id: the variation's id for a variation, with the parent's id as `item_group_id`. These ids always exist and never change.
     - The live product has no SKU, so WooCommerce's ids.
   - **Feeds:** whatever builds the Meta catalogue and the Merchant Center feed later must use the same ids.
   - **Never change the format after launch.** It breaks dynamic retargeting and splits every report in two.
6. **Value basis.** Waiting for the owner.
   - **Industry practice (checked 15 Dec 2026):** Google's GA4 reference says, for `add_to_cart`, `begin_checkout` and `purchase`, "Set `value` to the sum of `(price * quantity)` for all items in `items`. Don't include `shipping` or `tax`." Purchase carries `shipping` and `tax` as separate fields, and its `transaction_id` stops duplicate purchases.
   - **The platforms do not force one basis.** What matters is one basis, after discounts, used for every event on every platform.
   - **Recommended: Google's rule, taken from WooCommerce's own line totals.** That is the price after the bulk discount and any coupon, times quantity, without shipping and without tax as WooCommerce works tax out.
     - A shop with no tax set up in WooCommerce reports the price shown.
     - A shop with GST set up in WooCommerce reports net revenue, which is what the business keeps.
   - **The alternative:** GST-inclusive values, which many Indian shops report because shoppers see GST-inclusive prices. Whichever is chosen, it is never mixed.
7. **Purchase.** **The owner wants it (15 Dec 2026): a purchase event when the purchase is complete.** Send it from the order-received page, once per order, with the order number for de-duplication. The Google tags load at once on that page whatever load type is chosen (`docs/built-systems/google-analytics.md`). Still open before it is designed:
   - **Does the shop take cash on delivery?** For Indian shops a share of COD orders is never paid for. Choose whether a COD order counts as a purchase when placed, or only prepaid orders are reported as purchases.
   - **Should paid campaigns wait for purchase tracking?** Recommended: launch no campaign that optimises on add to cart before purchase is live. Add to cart is a stand-in for purchases, not a goal.
8. **Product views: not wanted** (owner, 15 Dec 2026). No `view_item`, `ViewContent` or Taboola `product_view` events. They can be added later without changing the others.

## Developer's choices, not yet confirmed by the owner

- **The server describes each add; the browser only passes it on.** When WooCommerce adds a product, on any path, the server writes the event into a short-lived cookie. The cookie holds the product id, quantity, unit price, currency and an event id. The browser reads the cookie, sends the event and deletes the cookie. Why:
  - **The value comes from the cart line after WooCommerce has worked out totals**, so the bulk discount is included. **Never work the price out in the browser.** The discount sum already lives in three places (`docs/built-systems/bulk-discounts.md`). The cart also charges the whole line the tier it reaches, so adding one unit to seven already in the cart is not "one unit at the page's price".
  - **Trap: hook order.** WooCommerce works out totals on `woocommerce_add_to_cart` at priority 20 (`WC_Cart::__construct`, 11.3.0), and the bulk discount is applied then. **The event must be built at a later priority.** At the default 10, where the theme's drawer-cookie hook runs, the line still has its undiscounted price.
  - **One producer covers every path.** These are: the theme's no-reload add, its full-page fallback, the shop page's block buttons (Store API), the old-style shop buttons, the sticky bar and the story viewer. The sticky bar and the story viewer press the real button, so they need nothing of their own.
  - **It survives the move to "Add to Cart + Options"** (`2026-11-15-add-to-cart-options-migration.md`). The server side is the same for the new block. Only the line that asks the reader to look after a no-reload add lives in the cart script. When this is built, add that line to the migration plan's list.
  - **It never double-counts.** The reader is triggered after the theme's own add, on page load, and on WooCommerce's `wc-blocks_added_to_cart`. The first read deletes the cookie, so later triggers find nothing. The theme's success branch dispatches both `wc-blocks_added_to_cart` and jQuery `added_to_cart`. **Never** fire the event from a listener on those events alone.
  - **A separate cookie, never the drawer's `egnitech_just_added_to_cart`.** That one is deliberately not set for no-reload adds (`woocommerce-product-page.md`).
  - **The cookie holds a short list, not one event**, so two quick adds before the reader runs are both sent.
- **Every event gets an event id when it is created.** Meta matches a browser event with the same event sent from the server by name and id (phase 4). Adding ids later would mean a second launch.
- **`dataLayer` events use GA4's names and fields** (`add_to_cart`, `begin_checkout`, `purchase`; `currency`, `value`, `items[]`, `transaction_id`), plus the event id. Tag Manager maps them to each platform's own names: Meta's `AddToCart`, `InitiateCheckout` and `Purchase`, and Taboola's `add_to_cart`, `start_checkout` and `make_purchase` (research table below).
- **Begin checkout is built from `WC()->cart` in PHP on the checkout page**, which must never be cached, and sent once per cart per browser session. That stops a reload or a failed payment counting again.
- **The browser part is one small vanilla script, with no jQuery dependency.** It loads on every front-end page while WooCommerce is active, like the cart script. It must stay within the 50KB site budget and be versioned with `egnitech_one_asset_version()`.

## Rules the build must follow

- **Never send add to cart on a click, or on the side cart opening.** Only send it on an add the server confirmed.
- **Never let tracking break buying.** The cart script calls the tracker only as `tracker?.`, as the story viewer calls its analytics file. A blocked or broken tracking file must leave add to cart and checkout working.
- **Never rename an event or a parameter once live.** The platforms keep reports, audiences and conversion rules by name.
- **Never send personal data in these events.** Hashed email or phone belongs to phase 4 only, server-side, if the owner approves it.
- **Events go to `dataLayer` in Google's ecommerce format, for Tag Manager** (decision 3). This follows the product stories rule: `gtag()` when the page has it, otherwise `dataLayer`, never both (`woocommerce-product-page.md`, Google Analytics events). So **a store on Tag Manager must choose Tag Manager, not Both**, or its events go to `gtag()`, which Tag Manager may never see.
- **The theme never calls a platform's tag directly** (`fbq()`, `_tfa.push()`, a Google Ads `conversion`). A pixel loaded by Tag Manager plus a direct call counts every event twice.
- **Never run these events alongside a plugin that sends the same ones.** That includes Google Analytics for WooCommerce, which also switches on WooCommerce's built-in `add_to_cart` and `begin_checkout` for GA4 (`src/Blocks/Domain/Services/GoogleAnalytics.php`), Taboola's plugin, and Meta's pixel from Meta's plugin. If the owner wants Meta's plugin for its catalogue sync, its pixel events must be off.
- **Nothing per visitor in PHP on a cached page** (`page-cache.md`). Product pages are cached. The add-to-cart data travels in the cookie, and begin checkout prints only on the uncached checkout page.

## Third-party checkouts: Razorpay Magic Checkout and Shiprocket Checkout

Some stores will use one of these. Each plugin puts its own button over Buy Now, the cart and maybe the side cart, and runs checkout in a popup. **The owner asked (15 Dec 2026) whether to rely on their tracking or make the theme's work with them.**

### How each one works (read 15 Dec 2026)

| | Razorpay Magic Checkout (`woo-razorpay` 4.9.1, its code) | Shiprocket Checkout, also called Fastrr (its public scripts; its WooCommerce plugin is not public) |
| :--- | :--- | :--- |
| **Its buttons** | A second "BUY NOW" after the product page's button (`#btn-1cc-pdp`). **On this theme it does not show** (real plugin in a local copy, 20 Dec 2026): the plugin prints it only after `woocommerce_before_single_product` has run, and on this product page that has not happened by then. It replaces the cart page's checkout button, on both the classic and the block cart. In the side cart, it hooks only WooCommerce's classic mini-cart widget, **so this theme's block side cart keeps WooCommerce's own checkout button.** | "Buy Now" on the product page (`button#buyNowBtn.sr-headless-checkout`), plus cart and mini-cart buttons. Which of those appear in this theme's block side cart is **not verified**. |
| **The WooCommerce cart** | Its button script sends every press to one route, `order/create`. That route builds a draft WooCommerce order from the cart as it stands, through WooCommerce's own `WC_Checkout::create_order()`, which fires `woocommerce_checkout_order_created`. Its code also has a product-page route that **empties the WooCommerce cart and adds the product** (`createCartData`), but nothing in the plugin calls it. It is probably called by Razorpay's own hosted script. **How its Buy Now puts the product in the cart is not traced.** | Its Buy Now is a `type="button"` (in the page and in the script that builds it), so it never submits WooCommerce's form or the theme's add to cart. It sends the product to Shiprocket's own cart. **Nothing is added to the WooCommerce cart.** If Shiprocket's service is down, it falls back to WooCommerce's own checkout (`/checkout/?clear-cart&add-to-cart=…`). |
| **Checkout** | Razorpay's popup, opened on the store's page | A full-screen frame from `fastrr-boost-ui.pickrr.com` |
| **After payment** | **WooCommerce's order-received page** (`get_return_url()`) | It sends the shopper to an address its server supplies. Whether that is WooCommerce's order-received page is **not verified**. |
| **What the store's page can see** | Nothing from the popup. Razorpay's own checkout events (`mx-analytics`) reach only the script that opened the popup, which is the plugin's. | Messages from the frame. With Shiprocket's GA4 events on, it calls the page's own `gtag()` for `begin_checkout`, `add_payment_info` and `purchase` (with the order number, value and items), and a Google Ads conversion. **Its listener does not check where a message came from.** |
| **Its own tracking** | "Activate Google Analytics" and "Activate Facebook Analytics" switches in its settings. The event names are not documented. | Meta Pixel (fired inside its frame) and the Conversions API with an access token; GA4; Google Ads (purchase only). **No Taboola.** |
| **Where the order came from** | It writes its own `pys_enrich_data` on the order. It creates the order without the checkout form, so **WooCommerce's Order Attribution probably records nothing** (read from the code, not tested). | It passes WooCommerce Order Attribution's `sbjs_current` UTMs and Meta's `_fbp`/`_fbc` to Shiprocket. Whether they reach the WooCommerce order is **not verified**. |

### The rule either way: one sender per event per order path

**Never let the theme and a checkout plugin both send the same event for the same order.** The two cannot be de-duplicated, because each makes its own ids. Each purchase would then count twice and teach bidding the wrong price per sale.

The rule is per order path, not per store. On a store with one of these plugins, shoppers can still reach WooCommerce's own checkout:

- this theme's side cart keeps WooCommerce's checkout button with Razorpay, and maybe with Shiprocket;
- Shiprocket falls back to WooCommerce's checkout when its service is down.

So the theme's checkout-page and order-received events stay on everywhere.

### Recommendation

The Razorpay column rests on its code. **The Shiprocket column is provisional** until one test order, or its plugin's code, shows where the shopper lands and how its orders are marked.

| Event | Normal WooCommerce checkout | Razorpay Magic Checkout | Shiprocket Checkout (provisional) |
| :--- | :--- | :--- | :--- |
| Add to cart | Theme | Theme, if its Buy Now adds through WooCommerce's cart on the server (not traced; check on the test order). | Theme, for adds to the WooCommerce cart only. **Shiprocket's Buy Now is not an add**, so on these stores compare campaigns on checkout rate, not add-to-cart rate. |
| Begin checkout | Theme (checkout page) | Theme: the checkout page as usual. For its own buttons, **when its `order/create` call creates the draft order**. | Theme on WooCommerce's checkout page. In Shiprocket's frame: Shiprocket for Meta and GA4, and the theme passes Shiprocket's `begin_checkout` message on to Taboola. |
| Purchase | Theme (order-received page) | Theme. Razorpay returns the shopper to the order-received page. | Shiprocket for Meta (with its Conversions API), GA4 and Google Ads. The theme passes the `purchase` message on to Taboola, which Shiprocket lacks. **The theme sends no purchase of its own for an order placed in Shiprocket's frame**, even if the shopper lands on the order-received page. |
| The plugin's own tracking switches | | **Off** | **On**: GA4 events in the browser, not its server-side GA4 mode, which sends no message to the page |

Why the two differ:

- **Razorpay: the theme does everything.** The shopper comes back to WooCommerce's order-received page, so the theme sees the real order, with the same product ids, value basis and event ids as on every other store. Razorpay's own events would be a second, unmatched copy.
- **Shiprocket: Shiprocket does checkout and purchase, for now.** The theme cannot yet be sure it ever sees the purchase. Shiprocket already sends Meta's server-side events, which the theme has only in phase 4.
  - **Revisit after one test order.** If it lands on WooCommerce's order-received page and the order can be told apart, the theme can take over as it does for Razorpay.
  - **The cost:** product ids and values on Shiprocket stores follow Shiprocket's format, not decision 5's. Catalogue ads must then use the ids Shiprocket sends.

Rules and open items for the build:

- **Listen to Shiprocket's messages only from Shiprocket's checkout address, checked on `event.origin`.** Any page that can message the window could otherwise fake a purchase.
- **Ask Shiprocket: with Tag Manager and no GA4 field, the page has no `gtag()`.** Shiprocket's page script calls `gtag()` directly for its GA4 and Google Ads events, so those calls would fail. Its code also has a `dataLayer` route, behind a setting its support switches on; ask whether that carries `begin_checkout` and `purchase` with value and items.
- **The theme must tell a Shiprocket order from a WooCommerce-checkout order on the order-received page**, to keep the purchase rule above. How Shiprocket marks its orders (a meta key or a payment method) is not known without its plugin's code.
- **The add-to-cart hook must also run during REST requests.** The theme's drawer-cookie hook skips them on purpose. The new hook must not, or a plugin's server-side add is never seen.
- **Limit the Razorpay begin-checkout hook to Razorpay's `order/create` request.** `woocommerce_checkout_order_created` also fires when WooCommerce's own checkout places an order, which is a purchase, not a start.
- **Open: what tells the browser to read the event cookie after a plugin's button press.** The add or draft order happens inside the plugin's request while its popup opens on the same page. None of the reader's three triggers (the theme's own add, page load, `wc-blocks_added_to_cart`) fires then. Settle the trigger, and how long the cookie lives, in the build.
- **Both plugins' Buy Now buttons carry WooCommerce's `single_add_to_cart_button` class.** The sticky Buy Now bar and the story viewer press the page's real button, found by that class (`woocommerce-product-page.md`). On a store with either plugin, check which button they press before relying on the events.

The test orders for these plugins are listed under "Owner's test pass".

## Server task outside this repo: ad click ids defeat the page cache

Checked on the live product page on 15 Dec 2026, one fresh value per request, reading nginx's `X-FastCGI-Cache` header:

| Address ends with | First request |
| :--- | :--- |
| (nothing), `?gclid=…`, `?fbclid=…`, `?utm_source=…` | `HIT`: nginx ignores these |
| `?tblci=…` (Taboola's click id) | `MISS`, then `HIT` for the same value |
| `?gbraid=…`, `?wbraid=…` (Google's iOS click ids), `?srsltid=…` (Google Merchant Center) | `MISS` |

- **Each ad click has its own id, so every visitor arriving with one of the `MISS` parameters gets a page built from scratch.** It is slower than a cached one, and that visitor is exactly the one being paid for.
- Each id also leaves a cache file that is never used again.
- **Owner (15 Dec 2026): do this later.** Note kept here until then.
- **The owner's idea:** serve the cached page whatever the query string, with a separate parameter such as `nocache=1` to see a fresh one.
- **Developer's answer: ignore a known list of tracking parameters only, never every parameter.** WordPress, WooCommerce and the checkout plugins use query parameters to change the page or to act. Served from the cache, each of these would break:
  - `?s=` (search; it would show the cached home page);
  - `?orderby=`, `?min_price=`, `?filter_…` (shop sorting and filters);
  - `?attribute_pa_…=` (a variation chosen in a link);
  - `?add-to-cart=` (an add from a link; served from the cache, nothing is added);
  - `?remove_item=` and `?undo_item=` (cart actions);
  - `?preview=` (editors' previews);
  - Shiprocket's `?clear-cart`, `?cart_id=` and `?fastrr_…`.
- **The list to ignore:** add `gad_campaignid`, `tblci`, `gbraid`, `wbraid` and `srsltid`. Checked again on the live pages on 26 Dec 2026: the server already ignores `gclid`, `gad_source` and `fbclid`, but only one `utm_…` parameter per address, the last. Several together are a stored copy for each combination, so **make it ignore every one**. **`tblci` matters most:** three clicks with an id each were three `MISS`, and a page built from scratch answered 0.19 s later than a stored one (median of 14 each). `gad_campaignid`, which Google adds to its ad clicks by itself, was `MISS`, `HIT`, `HIT` for one campaign. Every other parameter keeps today's behaviour.
- **`nocache=1` is optional.** It is useful for checking a fresh page, but any unknown parameter already gives one today. Anyone can use it, so it lets bots skip the cache on purpose.
- **Change nginx's cache key and the theme's purger together** (`docs/built-systems/page-cache.md`).
- **Never strip these parameters with a redirect.** Ignoring them only for the cache key keeps them in the address bar, where the tag scripts and WooCommerce's Order Attribution read them.

## Ad account setup (owner, no code)

These are the developer's recommendations from common practice, not checked against each platform's documentation.

- **Google Ads:**
  - leave auto-tagging on;
  - make Purchase the only Primary conversion, and add to cart and begin checkout Secondary;
  - otherwise bidding chases adds and the Conversions column counts them.
- **Meta:**
  - optimise for Purchase once an ad set can reach about 50 purchases a week;
  - below that, optimise for Initiate Checkout rather than Add to Cart.
- **Taboola (Realize):**
  - create event-based conversions whose names match the events exactly (`add_to_cart`, `start_checkout`, `make_purchase`);
  - count only the purchase toward the conversions it bids on;
  - use add-to-cart rate per site to block poor-quality Taboola sites early.
- **UTMs on every ad.** WooCommerce's Order Attribution then shows the source of every order in WooCommerce itself, whatever any platform claims. Parameters ready to paste are on the Visitor journeys card in Theme Options > Analytics & code, under Campaign and ad names; give the owner those:
  - Meta: under URL parameters;
  - Taboola: its tracking macros such as `{campaign_id}` and `{campaign_item_id}`;
  - Google: auto-tagging.

## Build phases

Theme phases are tested in a local copy with a stand-in `dataLayer` that records every push. **The owner tests with real accounts once, after the last phase they approve** ("Owner's test pass" below).

1. **Add to cart and begin checkout, pushed to `dataLayer`** for Tag Manager (rules above).
   - **Check first:** with items in the cart, the checkout page never answers `X-FastCGI-Cache: HIT`.
   - **Verify:** exactly one `add_to_cart`, with the bulk tier's price, for each of these:
     - a simple product with no reload;
     - a variable product (full page);
     - the shop page button;
     - the sticky bar;
     - the story viewer;
     - Buy Now in side-cart mode and in checkout mode;
     - an add on top of units already in the cart.
   - **Verify none is sent for:**
     - opening the side cart from the header;
     - a refused add;
     - a reload.
   - **Verify for begin checkout:** one `begin_checkout` on checkout, none on its reload.
   - **Verify the safety net:** with the tracking file blocked, adding and checkout work as before.
2. **The Tag Manager container** (owner or agency, not theme code): GA4, Google Ads with its Conversion Linker, Meta and Taboola tags, each mapped from the `dataLayer` events with the event id. The theme needs nothing more, unless a container-ID field is wanted.
   - **Verify in Tag Manager's preview mode:** each event fires each platform's tag once, with that platform's names and fields.
3. **Purchase** (the owner wants it, 15 Dec 2026). It needs its own design first: what to do on a reload of the order-received page, COD, value and order number.
4. **Sending from the server**, in its own plan if wanted:
   - Meta's Conversions API, de-duplicated by event id;
   - Google's enhanced conversions;
   - Taboola's server-to-server conversions, which need `tblci` kept from the landing page onto the order.
   
   These recover purchases that ad blockers and browser privacy settings hide. Access tokens go through stored secrets (`docs/built-systems/stored-secrets.md`), never into this repo.

## Owner's test pass

Filled in as phases are built. Each platform has its own checker:

- GA4: DebugView;
- Google Ads: Tag Assistant;
- Meta: Events Manager > Test events;
- Taboola: Realize > Tracking, which shows each conversion's status.

**Third-party checkouts, before their recommendation is final:** one real order on a store with Razorpay Magic Checkout and one with Shiprocket Checkout. For each:

- where the shopper lands after paying, by card and by COD;
- whether the order in WooCommerce shows its source under Order Attribution;
- Razorpay only: whether its Buy Now puts the product in the WooCommerce cart (the theme's add to cart depends on it);
- Shiprocket only: how the order is marked in WooCommerce (payment method or a field), so the theme can tell it apart;
- **Shiprocket only: whether the price charged includes the theme's bulk discount.** Its Buy Now builds the order in Shiprocket's own cart, where the theme's pricing code may never run. This is a pricing question, not a tracking one.

## Consent

- **India's DPDP Rules apply in stages.** According to a law firm's summary, the notice and consent rules apply from 12 May 2027. This is not legal advice: the owner's lawyer decides whether these tags need consent first.
- **One code path to gate later.** Every event goes through the one tracking script, so a consent check can be added there in one place.
- **EEA or UK targeting.** If ads ever reach visitors there, Google requires Consent Mode. Its default goes in Custom Scripts (`docs/built-systems/google-analytics.md`).

## What the research says (checked 15 Dec 2026)

| Finding | Source |
| :--- | :--- |
| Meta `AddToCart` takes `content_ids`, `content_type`, `contents`, `currency` and `value`. `contents` (`id` and `quantity` each) is required for Advantage+ catalogue ads. `InitiateCheckout` adds `num_items`. | [Meta Pixel reference](https://developers.facebook.com/docs/meta-pixel/reference) |
| Meta de-duplicates a browser event and a server event that share event name and id: `eventID` in the pixel, `event_id` from the server. | [Meta: deduplicate pixel and server events](https://developers.facebook.com/docs/marketing-api/conversions-api/deduplicate-pixel-and-server-events) |
| GA4 `add_to_cart` and `begin_checkout` take `currency`, `value` and `items[]`, each item with `item_id` or `item_name`, `price` and `quantity`. Set `currency` whenever `value` is sent. | [GA4 ecommerce](https://developers.google.com/analytics/devguides/collection/ga4/ecommerce) |
| GA4 `add_to_cart`, `begin_checkout`, `purchase`: "Set `value` to the sum of `(price * quantity)` for all items in `items`. Don't include `shipping` or `tax`." "The `transaction_id` parameter helps you avoid getting duplicate events for a purchase." | [GA4 events reference](https://developers.google.com/analytics/devguides/collection/ga4/reference/events) |
| Google Ads dynamic remarketing: the event's `id` "must match one of the following attributes from your Google Merchant Center Product Feed: `id, item_group_id, or display_ads_id`." | [Google Ads: retail item parameters](https://support.google.com/google-ads/answer/7305793) |
| Merchant Center: "We recommend that you use your product SKU for this value." "Once you've assigned an ID to a product, don't change it." "If you change the ID, you'll overwrite your product and its history." | [Merchant Center: id](https://support.google.com/merchants/answer/6324405) |
| "Conversions measured by importing Google Analytics goals aren't supported for enhanced conversions." For enhanced conversions, Google says to consider a new Google Ads conversion action set up with the Google tag or Tag Manager. | [Google Ads: enhanced conversions with the Google tag](https://support.google.com/google-ads/answer/13258081) |
| Taboola's own WooCommerce plugin loads `//cdn.taboola.com/libtrc/unip/<account id>/tfa.js` and sends `window._tfa.push({notify: 'event', name: …, id: <account id>, …})`. Its event names are `add_to_cart` (`revenue`, `currency`, `quantity`), `start_checkout` and `make_purchase` (`revenue`, `currency`, `orderid`). | [taboola-pixel-for-woocommerce 1.1.8](https://wordpress.org/plugins/taboola-pixel-for-woocommerce/), its `includes/` code |
| Taboola: revenue is a plain number with no commas. A conversion is an event-based rule set up in Realize > Tracking. | [Realize: tracking dynamic conversion values](https://realize.com/help/en/articles/10441626-tracking-dynamic-conversion-values) |
| WooCommerce 11.3.0's own GA4 events (`add_to_cart`, `begin_checkout` and others) run only while the Google Analytics for WooCommerce plugin is active. Its Order Attribution records `utm_*`, referrer and device, not click ids. The side cart's checkout button has the class `wc-block-mini-cart__footer-checkout`. | WooCommerce 11.3.0 source |
| Razorpay Magic Checkout: its buttons, the cart-emptying Buy Now, the draft order, the return to `get_return_url()`, the analytics switches and `pys_enrich_data` are all in the plugin's code. Its checkout events (`mx-analytics`) are registered on the checkout instance with `.on()`; payment success comes only through the `handler` option. | [woo-razorpay 4.9.1](https://wordpress.org/plugins/woo-razorpay/) code; [Magic Checkout analytics](https://razorpay.com/docs/payments/magic-checkout/web/analytics-integration) |
| Shiprocket Checkout: the frame address, the messages its page script handles (`gtag`, `convesion-gtm-event`, `gtm-events`, `headless-redirect`), the commented-out origin check, and its Buy Now's fallback to `/checkout/?clear-cart&add-to-cart=…` are in its public script (`woocommerce.js`). Its Meta, GA4 and Google Ads settings and their events come from its help article. | Shiprocket's public checkout scripts; [SR Checkout tracking info](https://support.shiprocket.in/support/solutions/articles/152000000917-sr-checkout-tracking-info) |
| India's DPDP Rules were notified on 13 Nov 2025, in stages over 18 months. Rules 3, 5–16, 22 and 23, which include the notice and consent requirements, apply from 12 May 2027. | [AZB & Partners summary](https://www.azbpartners.com/bank/indias-digital-personal-data-protection-act-phased-rollout-and-key-compliance-milestones/) |

**Not verified:**

- whether Taboola's base code stores `tblci` by itself;
- Taboola's `currency` codes beyond the plugin's use of WooCommerce's;
- how any feed plugin formats product ids.

Check these at the start of the phase that needs them.
