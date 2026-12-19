# Plan: a Google Tag Manager field, and a load type for each Google tag

- **Written:** 15 Dec 2026
- **Last reviewed:** 20 Dec 2026 (checked with the owner's container on the live pages; built and tested on WordPress 7.1.4 and WooCommerce 11.3.2, PHP 8.4, in a local copy on 15 Dec)
- **Status:** The owner approved the field, the picker and the load types on 15 Dec 2026, and asked for the click-id carry-over and the thank-you page exception the same day. **Built and tested in a local copy on 15 Dec 2026**; the rules moved to `docs/built-systems/google-analytics.md`. Live on homegears.in as Tag Manager alone, on Normal, with GA4 inside the container. Checked there on 20 Dec 2026 ("Owner's checks" below); ad credit waits for the ad platforms' tags.

## What we are building

In Theme Options > Advanced, above Manage Code Snippets:

- **A picker: None, Google Analytics, Tag Manager or Both.** It shows only the fields for the choice.
- **A Tag Manager container ID field (`GTM-`)** beside the existing GA4 Measurement ID field.
- **A load type for each tag:** Normal, After DOM or Delayed (3 s), the same three Manage Code Snippets offers.
- **While a tag loads late, the ad parameters a visitor arrived with are carried to the next page**, so a visitor who moves on within 3 seconds keeps their ad credit.
- **The thank-you page always loads the tags at once.**

Anything custom stays in Manage Code Snippets.

## Owner decisions (15 Dec 2026)

1. **Both tags get a field, chosen with a picker:** "the user can choose whether they want to use Analytics, Tag Manager, or both."
2. **Normal is the default load type.** Today's GA4 tag is Normal, so a site that changes nothing sees nothing change.
3. **Delayed keeps the visitor's ad click ids** when they open another page within 3 seconds, **and stops carrying them once the tags have run**. From then on the tags link later pages through their own cookies. The idea is the owner's; the design below is the developer's.
4. **The thank-you (order-received) page ignores the delay**, so a buyer who closes it at once is still counted as a purchase.

## Developer's choices, not yet confirmed by the owner

- **The carry-over puts the parameters back in the address; it never hands them to a tag.** On the next page, before any tag loads, `history.replaceState` writes them back into the address bar, with no reload and no request. Every tag (gtag.js, Tag Manager's Conversion Linker, Meta's and Taboola's pixels) reads the address as it would on the page the ad opened, so nothing is set up per platform.
  - **Why not pass them to the tags:** `dataLayer` variables, or writing `_gcl_aw` or `_fbc` ourselves, need code per vendor. They would also break the ad plan's rule that the theme never calls a platform's tag (`2026-12-15-ad-conversion-events.md`).
  - **Kept in the browser tab (`sessionStorage`), never on the server.** Cached pages run no PHP per visitor (`docs/built-systems/page-cache.md`).
  - **A fixed list of tracking parameters, never every parameter.** It is the ad plan's nginx list: `gclid`, `gbraid`, `wbraid`, `srsltid`, `fbclid`, `tblci`, and the `utm_…` parameters as six named ones (`utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`, `utm_id`). Carrying `add-to-cart=` or `remove_item=` to the next page would repeat the action when the shopper reloads.
  - **`replaceState` only. Never add them to links or redirect.** A requested address carrying `tblci`, `gbraid`, `wbraid` or `srsltid` misses the page cache today (the ad plan's server task).
  - **Two minutes from the click**, the top of the owner's range (30 seconds to 2 minutes).
  - **Deleted 5 seconds after the last late Google script on a page has loaded** (each one restarts the wait, so with After DOM and Delayed, Tag Manager's tags get the full 5 seconds). Tag Manager's file loading is not the end: the container then loads Meta's and Taboola's own scripts, which read the address a moment later. A visitor who moves on within those 5 seconds gets the parameters once more on the next page. That is harmless: a tag that sees the same click id again keeps it.
  - **A reload of a page whose address was written back** makes Order Attribution record that page as the entry page (tested 15 Dec 2026); the source and campaign stay right.
  - **Saved at the top of the page, put back only just before the late script loads**: at DOMContentLoaded for After DOM, 3 seconds after it for Delayed.
    - **Why so late:** WooCommerce's Order Attribution script (sourcebuster, a footer script) re-records the entry page and referrer whenever a `utm_…` or `gclid` is in the address (`sourcebuster.js`, WooCommerce 11.3.0). Put back any earlier, the order would record the second page as its entry and the store itself as its referrer.
    - **Put back with the browser's own `replaceState`, saved at the top of the page before any tag loads.** With one tag on Normal and the other late, the Normal one is already running. GA4's history-based page views, and Tag Manager's History Change trigger, can take an address change for a new page. The saved original bypasses them. A made-up ID's gtag.js has no such watcher, so check this on the owner's property.
  - **This is not "our own UTM capture"**, which the ad plan bans. It writes nothing to orders, and puts parameters back only after Order Attribution has read the page.
  - **Printed only while a Google tag is set to After DOM or Delayed.**
  - **What it cannot recover:**
    - a visitor who leaves the site within 3 seconds (never counted);
    - the landing page's own page view (the next page is counted as the landing page);
    - a link opened in a new tab (`sessionStorage` belongs to one tab);
    - where a visit with no parameters came from. An organic search or another site's link reads as Direct, because a page cannot change its referrer.
  - **The next page's address shows the ad parameters**, as the landing page already does.
- **The thank-you exception is fixed in code, with no setting.** It is decided by page type, not per visitor, so it holds on cached pages. Pasted snippets keep their own load type.
- **A picker never saved reads as Google Analytics wherever a GA4 ID is saved**, so a site's existing ID keeps loading after the update.
- **Both keeps today's event routing**: the theme's events go to `gtag()` when the page has it, otherwise to `dataLayer` (`woocommerce-product-page.md`, Google Analytics events).
  - The screen tells stores running ads through Tag Manager to choose Tag Manager alone, with GA4 set up inside the container. The ad plan depends on it.
  - Google does not document whether Tag Manager's triggers see `gtag()` events. Check it in the owner's container.
- **Only Google's script file waits.** The `dataLayer` and `gtag` setup, and Tag Manager's start push, print at once where the GA4 tag prints today, after the Custom Scripts head snippets. A consent default pasted there still runs first, and events sent before the script arrives wait in the queue.
- **Delayed counts 3 seconds from DOMContentLoaded**, as the snippets count from their footer script. A late tag never loads before the page has been read.
- **Tag Manager's `<noscript>` frame prints after `<body>`**, as Google's instructions give it, whatever the load type. Only visitors without JavaScript load it.
- **Delaying moves the tag's work rather than removing it.** Measure each load type with Lighthouse in the local copy before recommending one.

## Build steps

1. **Settings, sanitizers and the screen.** **Done 15 Dec 2026**, in headless Edge and WP-CLI; every check below passed, and the snippets were unchanged by each save. Verify:
   - `gtm-abc12` is stored as `GTM-ABC12`, and anything else is stored empty;
   - a never-saved picker shows Google Analytics where a GA4 ID is saved;
   - switching the choice keeps both IDs;
   - every changed setting clears the page cache, and an unchanged save does not.
2. **Front end.** **Done 15 Dec 2026**: every check below passed, and junk values stored from WP-CLI printed nothing. Verify:
   - each choice and load type prints the right tags;
   - the thank-you page loads them at once;
   - nothing prints in wp-admin, on the login page or in the editors;
   - the `<noscript>` frame follows `<body>`.
3. **Carry-over.** **Done 15 Dec 2026**, in headless Edge with Google's own gtag.js for a made-up ID served from a copy and a stand-in for Tag Manager's file; no request left the machine. Every check below passed, twice. Events sent before the late file arrived were sent once it loaded. Verify:
   - landing with a test `gclid` and `utm_source` and leaving within 3 seconds, the next page's address and gtag.js's page view carry them;
   - 5 seconds after a late tag has loaded, the next page gets nothing, and after 2 minutes nothing;
   - `add-to-cart=` is never carried;
   - Order Attribution's source, entry page and referrer are unchanged by a restore;
   - with a test script watching `replaceState` (standing in for GA4's history page views), the restore is not seen;
   - with storage blocked, nothing breaks.
4. **Lighthouse**, mobile, in the local copy, GA4 alone, once per load type. **Done 15 Dec 2026** (Lighthouse 13.8, the product page, three runs each, Google's collect calls blocked): no tag, Normal, After DOM and Delayed all scored 97, with the same first and largest paint (about 2.0 and 2.1 seconds) and at most 7 ms of blocking time. Only Delayed kept gtag.js out of the measured load. On this light test page the load type changes nothing Lighthouse scores, so **Normal stays the recommendation**. Measure the live site before recommending a late load type there: its pages carry more scripts than the test copy.
5. **Docs.** **Done 15 Dec 2026.** Move the rules to `docs/built-systems/google-analytics.md`, change the `ai-context.md` row to `Built`, and update the purge list in `page-cache.md`.

## Owner's checks

**Checked 20 Dec 2026** on the live product page with the owner's real container, in headless Edge at phone size, with GA4's hits recorded and blocked. The site is on Normal. For the other two, the theme's own late-loading code was swapped into the page in the test browser; **the setting itself was not switched on the live site, and the thank-you page was not opened there.**

| | Normal | After DOM | Delayed |
| :--- | :--- | :--- | :--- |
| Tag Manager's file is requested | at once | when the page is ready | 3.0 s after that |
| Page views per page | 1 | 1 | 1 |
| An event sent before the file arrives | arrives | arrives | arrives |
| Ad click, next page 1 s after ready | landing page counted | landing page counted | landing page not counted; the next page carries `gclid`, `fbclid`, `tblci` and `utm_source` |
| Visitor leaves 1.5 s after ready | counted | counted | **not counted** |

- **Normal stays the recommendation for homegears.in.** The live product page took 3 to 15 seconds to become ready in five loads from Claude's connection, and both late types wait for that. Delayed would miss every visitor who leaves in that time plus 3 seconds.
- **homegears.in never uses Both:** its container already holds GA4, so every visit would count twice. The two checks below that need a GA4 ID in Theme Options as well do not apply there.

Added to the single test pass in `2026-12-03-product-stories.md` on 15 Dec 2026:

- Tag Manager's preview mode with the real container: it loads in each load type, and Page View fires once;
- with Both, whether the story events show up in the preview;
- a test ad link carrying `gclid`, `fbclid` and `tblci`, left within 3 seconds: Google Ads, Meta's Test events and Taboola still credit the click;
- with GA4 on Normal and Tag Manager on Delayed, GA4's Realtime shows one page view per page.
