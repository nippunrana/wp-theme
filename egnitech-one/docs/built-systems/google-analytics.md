# Google tags: Google Analytics 4 and Tag Manager

Code: `inc/google-analytics.php` (sanitizers, the tags, the ad-parameter carry-over, purge) and the Google card of Theme Options > Analytics & code (`inc/theme-options/sections-tools.php`), its rows shown and hidden by `assets/js/admin-options.js`. Owner's decisions and build records: `docs/plans/2026-12-12-ga4-measurement-id.md` and `docs/plans/2026-12-15-google-tag-manager-and-load-types.md`.

## Settings

- **Each ID is its own setting. Never write either tag into the Custom Scripts option** (`custom-scripts.md`).
- **The GA4 field takes only a `G-` ID, the Tag Manager field only a `GTM-` ID.** **Never** widen either, or merge them into one field: each prints its own Google snippet, and Universal Analytics (`UA-`) no longer collects data. Anything else is stored empty, with no message beyond the help text.
- **The picker (None, Google Analytics, Tag Manager, Both) decides what loads. Both IDs stay saved whatever it says.** The rows it hides stay in the form, so a switch never deletes an ID. **Never** drop a hidden row from the form instead: the save would blank its setting (`theme-options.md`).
- **A picker never saved reads as Google Analytics wherever a GA4 ID is saved** (`egnitech_one_google_tags_choice()`), on the screen and on the front end. That is how the GA4 field worked before the picker existed. **Never** change that fallback or the picker's empty registered default: a site whose owner never reopens the screen would lose its tag.
- **Never print a stored option raw.** The sanitizers run only on the Theme Options form; `wp option update` stores whatever it is given, so the front end cleans every value again before printing it.

## Where the tags print

- **The tags print after the Custom Scripts head snippets.** Google requires a Consent Mode default to run before the tag's `config` call, or the defaults do not work (https://developers.google.com/tag-platform/security/guides/consent), and that default is pasted there as a Normal header snippet. **Never** move the tags earlier in the head, and never enqueue them: enqueued head scripts print before those snippets.
  - **The cost of that order:** a Normal header snippet runs before the theme defines `gtag`. One that calls `gtag()` must define it first, as Google's consent snippet does, or it stops with an error.
- **`gtag` stays a global function**, as in Google's snippet: product stories' analytics events (`patterns/single-product-details/product-stories-analytics.js`) call it. **Never** wrap the snippet in a function.
- **Tag Manager's `<noscript>` frame prints right after `<body>`**, whatever the load type. Nothing can load late without JavaScript.
- **The theme never looks for a second Google tag.** Each of these counts every visit twice, and the fields' help text is the only warning:
  - a GA4 ID here plus Google Analytics code in Custom Scripts or from a plugin such as Site Kit;
  - Both, with a Google Analytics tag for the same ID inside the container;
  - the Tag Manager field plus the same container pasted as a snippet, which fires every tag twice.
- **Both keeps the stories' event route**: `gtag()` when the page has it, otherwise `dataLayer` (`woocommerce-product-page.md`). So with Both, the theme's events go to GA4 directly. Google does not document whether Tag Manager's triggers see `gtag()` events. **A store running ads through Tag Manager chooses Tag Manager, not Both** (`docs/plans/2026-12-15-ad-conversion-events.md`).
- **Logged-in administrators are counted like any visitor** (developer's choice, 12 Dec 2026, not confirmed by the owner). Skipping them would not break the page cache: logged-in pages are never cached.
- **Front-end pages only.** **Never** print the tags in wp-admin, on the login page or in the editors.
- **Saving a changed Google tag setting (the picker, either ID or either load type) clears the whole page cache** (`page-cache.md`), once per save. Every cached page carries the tags.

## Load types

The names on the screen are in `custom-scripts.md`.

- **Normal is the default and prints Google's own snippet.** A site that never chose a load type prints what it printed before load types existed.
- **Only Google's script file waits.** The `dataLayer` and `gtag` setup, and Tag Manager's start push, print at once in every load type. **Never** delay them: the consent order above, the global `gtag`, and the queue that holds events sent before the file arrives all depend on it.
- **After DOM loads the file at DOMContentLoaded, Delayed 3 seconds after it.** Like the snippets, Delayed never waits for the visitor. **Never** make it wait for a first tap or scroll: a visitor who never taps is never counted.
- **The order thank-you page always loads the tags at once** (`is_order_received_page()`), so a buyer who closes it at once is still counted. It is fixed in code, with no setting (owner, 15 Dec 2026), and decided by page type, so it holds on cached pages. Pasted snippets keep their own load type.

## Ad-parameter carry-over

While a tag loads late, the ad parameters a visitor arrived with are saved in the browser tab. On a later page, they are written back into the address just before the late file loads, so a visitor who moved on within the delay keeps their ad credit. Every tag reads the address as it would on a landing page (owner's idea, 15 Dec 2026).

- **A fixed list of tracking parameters, never every parameter.** Written back, `add-to-cart=` or `remove_item=` would repeat the action on a reload. Its click ids are the ones the ad plan gives nginx's cache key: keep the two lists the same.
- **Never hand the values to the tags** (`dataLayer` variables, or writing `_gcl_aw` or `_fbc` ourselves). That needs code per vendor, and breaks the ad plan's rule that the theme never calls a platform's tag.
- **`replaceState` only. Never add the parameters to links, and never redirect.** A requested address carrying `tblci`, `gbraid`, `wbraid` or `srsltid` misses the page cache today (the ad plan's server task).
- **Never write them back earlier than just before the late file.** WooCommerce's Order Attribution script (sourcebuster, a footer script) re-records the visit's entry page and referrer whenever a `utm_…` or `gclid` is in the address (`sourcebuster.js`, WooCommerce 11.3.0). Written back any earlier, the order would record the second page as its entry and the store itself as its referrer.
- **Write them back with the browser's own `History.prototype.replaceState`, saved in the head before any tag loads.** **Never** call `history.replaceState` there instead. With one tag on Normal and the other late, the Normal one is already running and may wrap `replaceState`: GA4's history-based page views and Tag Manager's History Change trigger can take an address change for a new page.
- **Kept 2 minutes from the click, and deleted 5 seconds after the last late file on the page loads or fails** (each one restarts the wait). Tag Manager's file loading is not the end: the container then loads Meta's and Taboola's own scripts, which read the address a moment later. Carrying the same click id to one more page is harmless.
- **Known limit: a reload of a page whose address was written back.** Order Attribution then records that page as the entry page (tested 15 Dec 2026); the source and campaign stay right. A reload of an address carrying `tblci`, `gbraid`, `wbraid` or `srsltid` also misses the page cache until the ad plan's server task is done.
- **It writes nothing to orders.** Recording where buyers came from is the work of Visitor journeys (`visitor-journeys.md`). **Never drop the note of each written address that the script leaves in the browser tab**: by it, Visitor journeys knows that the parameters are no new click.
- **The script prints only on pages where a tag loads late**, so never on the thank-you page.
