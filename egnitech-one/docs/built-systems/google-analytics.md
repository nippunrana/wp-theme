# Google Analytics 4

Code: `inc/google-analytics.php` (sanitizer, tag, purge) and the field at the top of Theme Options > Advanced in `inc/admin-options.php`. Owner's decision and the build record: `docs/plans/2026-12-12-ga4-measurement-id.md`.

- **The Measurement ID is its own setting. Never write the tag into the Custom Scripts option** (`custom-scripts.md`).
- **Only a GA4 ID (`G-`) is accepted.** **Never** widen the field to Tag Manager (`GTM-`), Google Ads (`AW-`) or Universal Analytics (`UA-`) IDs: the tag printed is GA4's own snippet, and Universal Analytics no longer collects data. Anything else is stored empty, with no message beyond the field's help text.
- **Never print the stored option raw.** The sanitizer runs only on the Theme Options form; `wp option update` stores whatever it is given, so the front end cleans the value again before printing it.
- **The tag prints after the Custom Scripts head snippets.** Google requires a Consent Mode default to run before the tag's `config` call, or the defaults do not work (https://developers.google.com/tag-platform/security/guides/consent), and that default is pasted there as a Normal header snippet. **Never** move the tag earlier in the head, and never enqueue it: enqueued head scripts print before those snippets.
  - **The cost of that order:** a Normal header snippet runs before the theme defines `gtag`. One that calls `gtag()` must define it first, as Google's consent snippet does, or it stops with an error.
- **`gtag` stays a global function**, as in Google's snippet: product stories' analytics events (`patterns/single-product-details/product-stories-analytics.js`) call it. **Never** wrap the snippet in a function.
- **The theme never looks for a second Google tag.** An ID here plus a Google Analytics snippet in Custom Scripts or from a plugin such as Site Kit counts every visit twice. The field's help text is the only warning.
- **Logged-in administrators are counted like any visitor** (developer's choice, 12 Dec 2026, not confirmed by the owner). Skipping them would not break the page cache: logged-in pages are never cached.
- **Front-end pages only.** **Never** print the tag in wp-admin, on the login page or in the editors.
- **Saving a changed ID clears the whole page cache** (`page-cache.md`): every cached page carries the tag.
