# Theme Options

Code: `inc/admin-options.php` (settings and sanitizers), `inc/theme-options/` (the page and its menu item), `assets/js/admin-options*.js`, `assets/css/admin-options*.css`, getters in `inc/helpers.php`. The dark-mode decisions are in `ai-context.md`.

## How saving works

- **One form saves every setting.** All settings sit in one group and the page posts to WordPress's `options.php`, which rewrites **every** registered setting in the group on each save and uses an empty value for any field the form did not send. Three consequences:
  - **Never register a setting without printing its field in that form.** It is blanked on the next save, whoever saves and whatever they meant to change.
  - **A setting must be registered under exactly the condition its field is printed under.** Three groups depend on a condition: the WooCommerce settings (WooCommerce active), the page cache settings (nginx) and **Mode for new visitors** (dark mode on). Each is registered under the same test its field is printed under. Before that, saving with WooCommerce switched off silently reset the product gallery, saving on a non-nginx server blanked the cache settings, and saving with dark mode off returned Mode for new visitors to `system`.
  - **Hide a field; never disable it and never leave it out.** A browser does not send a disabled field, so the save blanks its setting. A setting that matters only while another is on gets `needs` (`egnitech_one_setting()`), which hides it.
  - **An unticked box is stored as an empty string, never `no`.** Test `'yes' === …` only. A test for `'no'` is true only until the first save.
- **Some sanitizers do work as well as cleaning.** The two width sanitizers write to the site's Global Styles record and the logo sanitizer sets the Site Logo. They run on every save, changed or not, and they do not check that the field was sent: a missing width field becomes the 320px minimum and a missing logo field removes the Site Logo.
- **Those side effects exist only inside wp-admin.** `functions.php` loads `inc/admin-options.php` and `inc/font-manager.php` only when `is_admin()` is true. From WP-CLI, cron, the REST API or the front end, the sanitizers are not registered: `wp option update egnitech_one_content_width 1000` stores a number and changes nothing. **Never** call a function from those two files in front-end code. It does not exist there.

## The page

- **It has its own menu item right under Appearance, and a link inside Appearance** (owner's request, 25 Dec 2026, because many users never look inside Appearance). **Never** move it back to Appearance alone.
- **The theme's other pages stand inside that item; only Contact messages has one of its own** (owner's decision, 28 Dec 2026: with everything switched on there were five items, which was too many). **Never** give a new page its own item in the admin menu. Shop managers cannot open Theme Options, so for them alone Order emails is an item by itself.
- **A number on a page inside, such as Email log's failed emails, must stand on Theme Options too.** The list inside is closed most of the time, and nobody would see it.
- **Never write down the hook or screen id of a page inside.** WordPress makes it from the translated words "Theme Options", so it differs on a site in another language, and the page would lose its styles there. Use what `add_submenu_page()` returns, or `$plugin_page`.
- **One Save button for the whole page, no autosave** (developer's choice, 25 Dec 2026). Every save rewrites every setting, and some changes clear the whole page cache.
- **Print every setting through `egnitech_one_setting()` or a helper built on it** (`inc/theme-options/fields.php`). The search has no list of its own: it reads each setting's title, help and `words` from the page, so a setting printed any other way cannot be found. Put the everyday words an owner would type in `words`.
- **Never let the search show what is typed in a password field.** It prints each setting's value beside its name, and `valueOf()` in `assets/js/admin-options-search.js` leaves those fields out.
- **The address alone decides which section shows** (`#section-…`, `#setting-…`), through CSS `:target`. **Never** change it with `history.pushState()` or `replaceState()`: `:target` does not follow them, so the old section stays on screen. Set `location.hash` or use a link.
- **`/` opens the search. Never move it to Ctrl+K or ⌘K**: WordPress's own command palette opens with those on this screen.
- **The drawing on the Overview copies the site by hand** (`inc/theme-options/overview.php`). After changing what the header, the product page or the footer shows, change the drawing too: nothing links the two.

## Decisions

- **The page needs `manage_options` to open and to save** (menu, page and AJAX handler), the same capability `options.php` demands. **Never** lower it. It used to open for `edit_theme_options`, which let roles that could not save, such as WooCommerce's Shop Manager, read everything on it.
- **Secret fields are write-only.** The SMTP password and the Turnstile secret key are never printed into the form. A blank field keeps the saved value. A typed value keeps every character typed and is encrypted where the site can encrypt (`egnitech_one_sanitize_secret`, `stored-secrets.md`). **Never** print a stored secret into any page, script or REST response. Keep `autocomplete="new-password"` on those two fields: without it a browser can fill in the administrator's own login password, and the next save stores it as the SMTP password. The screen has no way to blank a saved secret; overwrite it, or delete the option.
- **The Global Styles sync must pass its JSON through `wp_slash()`.** **Never** remove it. WordPress strips backslashes from post content on save, and without the slashing a Global Styles record containing a quote, a line break or a non-English letter (custom CSS written in the Site Editor, a font with a quoted name) is saved unreadable, which looks like every style vanishing after a Theme Options save.

## Where a value really lives

- **Content width and wide width live in Global Styles, not in the two width options.** Nothing reads `egnitech_one_content_width` or `egnitech_one_wide_width`. The form shows the merged Global Styles value and the sanitizers write it back (`egnitech_one_sync_layout_to_global_styles`). So:
  - A width set in the Site Editor and one set in Theme Options are the same value, and the last one saved wins.
  - Once a site's Global Styles record carries a width, editing `settings.layout` in `theme.json` changes nothing on that site.
  - If a site has no Global Styles record yet, the sync returns without writing and without an error, and the width fields appear to do nothing.
- **The light logo is the WordPress Site Logo.** The field is filled from the `custom_logo` theme mod and saved back to it. `egnitech_one_light_logo_id` is only a copy. The dark logo is a plain address the header pattern prints itself. The always-dark footer uses it too, so **never** tie its setting to the dark mode switch.
- **The favicon is WordPress's own Site Icon** (`site_icon`), which Settings > General and the Site Editor change too. The form saves that option itself, through the `allowed_options` filter in `egnitech_one_register_settings`.
  - **Never** call `register_setting()` for it. That replaces WordPress's own registration, and where a plugin started the REST API early, the Site Editor no longer saw the icon (20 Dec 2026, local copy).
  - **Never** keep a copy of it or print favicon tags from the theme: WordPress prints them.
  - **Never** drop the field's advice to use a PNG. It takes a WebP without a warning, and [Google Search's list of favicon formats](https://developers.google.com/search/docs/appearance/favicon-in-search) has no WebP (read 20 Dec 2026).
  - **Never** give its field the logo fields' picker. The crop step (`assets/js/admin-favicon.js`) is what makes the icon square and creates the small sizes browsers ask for.
- **Footer copyright, credits and the dark logo are read inside pattern PHP**, so the database-copy trap in `templates-and-patterns.md` applies to them.

## Traps

- **A default is written in two places, and the registered one exists only inside wp-admin**: in `register_setting`, which is what the page shows, and in the front-end reader. A setting whose saved value equals its registered default is never written to the database at all, so the front end falls back to *its* default. Where the two disagree, the screen and the site disagree: the Tags toggle once showed "off" while tags were still printed. **When adding a setting, give both the same default**, and call `get_option()` on the page without one.
- **Only users allowed to post unfiltered HTML can change the code snippets.** For anyone else the sanitizer returns the saved value: the rest of the form saves, and their edits to the snippets are dropped without a message. This covers administrators on multisite and any site with `DISALLOW_UNFILTERED_HTML` set. **Never** make that sanitizer return an empty string for them. Every setting is rewritten on each save, so such a user saving anything would delete every snippet, which is what it used to do.
- **Every setting a page view reads is named in `egnitech_one_prime_options()`** (`inc/helpers.php`), which fetches them all with one query. A setting left out still works, but while it has never been saved it costs one more database query on every page not served from cache. **When adding a setting the front end reads, add its name there.** The function runs on page views only (`template_redirect`): **never** hook it to `init`, where it would add a query to every REST, AJAX and admin request instead of saving any.
