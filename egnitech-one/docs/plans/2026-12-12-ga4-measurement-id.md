# Plan: a Google Analytics 4 Measurement ID field

- **Written:** 12 Dec 2026
- **Last reviewed:** 20 Dec 2026
- **Status:** Approved by the owner on 12 Dec 2026. Built on 12 Dec 2026 and tested on a local copy (WordPress 7.1.4, PHP 8.4, no WooCommerce). The owner tested it with their own property by 20 Dec 2026, then moved homegears.in to Tag Manager with GA4 inside the container, so the field is not in use there. Phase 4 of `2026-12-03-product-stories.md` sends its events to this tag.

## What we are building

One field in Theme Options for a GA4 Measurement ID (`G-` followed by letters and digits). With an ID saved, every front-end page loads Google's tag for it. With the field empty, nothing loads.

## Owner's decision (12 Dec 2026)

- **A dedicated GA4 ID field, not a tag pasted into Custom Scripts.** The owner left the tab open: "under Analytics or any tab", and it can move later.

## Developer's choices, not yet confirmed by the owner

- **The field sits in Theme Options > Advanced, at the top of the Custom Scripts & Analytics card**, the card whose title already says Analytics.
- **Google's tag loads the way Google's install instructions give it**: its script `async` in the page head, with its `config` call. Delaying it would miss visitors who leave in the first seconds, and any story events sent before it loads.
- **Logged-in administrators are counted like any visitor.** Skipping them is possible without breaking the page cache (logged-in pages are never cached), but the owner did not ask for it.

## Rules the build must follow

Moved to `docs/built-systems/google-analytics.md` when built (12 Dec 2026).

## Build steps

1. The setting, its sanitizer and the field. Verify with WP-CLI and the form: `g-abc123` is stored as `G-ABC123`; `UA-123-1` and `G-<script>` are stored empty. **Done 12 Dec 2026.** WP-CLI's `wp option update` skips the sanitizer, so the sanitizer was checked with `wp eval` and storage through the form.
2. Print the tag when an ID is saved. Verify the page source with and without an ID, logged out, and that saving a new ID clears the page cache. **Done 12 Dec 2026**, with Google's requests blocked in the test browser: one `async` tag in the head after the Custom Scripts snippets, `js` and `config` in `dataLayer`; nothing on the login page, in wp-admin or in either editor; a changed ID cleared a test cache file, the same ID did not; Custom Scripts unchanged by the save.
3. Verify in GA4's DebugView or Google Tag Assistant on a test property. **Done by the owner by 20 Dec 2026**, with their own property; which checks they ran is not recorded. The results since are in "Owner's test pass" in `2026-12-03-product-stories.md`. Saving the ID should not wait for it: GA4 records only from the day an ID is saved.
4. Docs: move these rules into a `docs/built-systems/` file and change its row in `ai-context.md` to `Built`. **Done 12 Dec 2026.**
