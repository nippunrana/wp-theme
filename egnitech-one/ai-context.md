# AI Context — EgniTech One (Parent Theme)
-
> [!IMPORTANT]
> **Context Selection Rule:**
> If you are working within an active child theme, you MUST ignore this file and use the `ai-context.md` in that child theme's directory instead.

This file provides the **architectural foundation** and **design system rules** for the EgniTech One parent theme. This is the core engine; for technical implementation procedures (creating templates, patterns, or asset loading), refer to the `wp-block-theme` skill. It is kept outside this repo, in the owner's `OSR/skills/wp-block-theme/` folder (`SKILL.md` and `references/`), not in `.agent/`.

## Project Identity
- **Theme Name**: `EgniTech One` (Folder: `egnitech-one`)
- **Role**: Core Foundation / Parent Theme.
- **Performance Target**: Site-wide assets must remain under **50KB**.

### Theme Metadata (Skill Variables)
- **THEME_SLUG**: `egnitech-one`
- **THEME_NAME**: `EgniTech One`
- **TEXT_DOMAIN**: `egnitech-one`
- **IS_CHILD**: `false`

## Core Development Principles
1. **Child Theme First — only when one is active**: If the site runs a child theme, implement site-specific features, templates, or styles there instead of modifying this core. This repo ships no child theme, and homegears.in runs this theme directly. **Never** create a child theme unless the user asks, and **never** commit one to this repo. To create one, follow `docs/child-theme/create-child-theme.md`.
2. **Native-First**: Always prioritize native WordPress block capabilities and `theme.json` settings over custom CSS or PHP workarounds.
3. **Vanilla JS Only**: Use ES6+ for performance and modern compatibility. jQuery is permitted only where required for WooCommerce event interop (e.g. `found_variation`, `added_to_cart`), and must always be guarded with `typeof jQuery !== 'undefined'`. Only the two WooCommerce scripts named in `docs/built-systems/assets-and-versioning.md` declare it as a script dependency (owner's decision, 15 Nov 2026); **never** declare it on any other script.

## Implementation Workflow
For all development tasks involving templates, patterns, or `theme.json`:
1. **Use the `wp-block-theme` skill** (`OSR/skills/wp-block-theme/SKILL.md`, outside this repo). It contains the expert logic for HTML conversion, CSS scoping, and the atomic asset pipeline.
2. **Modular Assets**: Follow the "Pattern-First" asset model. Section-specific CSS/JS lives alongside its pattern in `patterns/{slug}/` (e.g. `style.css`, `index.js`). Never `wp_enqueue_style()`/`wp_enqueue_script()` directly inside a pattern's PHP file. Instead:
   - CSS is registered once, by handle, in `inc/theme-setup.php`, and enqueued by that handle from `inc/enqueue-assets.php` under the condition it is needed. The `style_handle` on its `register_block_style()` call loads it in the editor only; on the front end of a block theme it does nothing (`docs/built-systems/assets-and-versioning.md`). The skill prescribes a pattern-asset registry (`inc/pattern-assets.php`) instead. This theme has not moved to it (owner's decision, 15 Nov 2026).
   - JS/CSS that must load conditionally (e.g. only on product pages) is registered and enqueued from `inc/enqueue-assets.php`, gated on the relevant condition.
   - **Version every stylesheet and script with `egnitech_one_asset_version()`** (`inc/helpers.php`), which stamps it with the file's own modification time. **Never** pass the theme `Version` or a literal such as `'1.0.0'`, whatever the skill's examples show: browsers are told to keep theme files indefinitely, so an address that does not change means returning visitors never see the edit. After editing CSS or JS on a live site, clear the page cache (`docs/built-systems/assets-and-versioning.md`).

## Design System & `theme.json`
The foundation uses a modern `theme.json` (v3) approach:
- **Typography**: Fluid typography is enabled (`settings.typography.fluid: true`), so WordPress generates `clamp()` output automatically. Never hardcode pixel values; reference theme presets (e.g., `var(--wp--preset--font-size--large)`).
- **Spacing**: Slug-based spacing scales (`20` to `80`). 
  - Inside `theme.json`, reference them using `var:preset|spacing|[slug]` tokens.
  - Inside CSS files, reference them using standard CSS variables e.g., `var(--wp--preset--spacing--[slug])`.

- **Text on an Accent background**: always `var(--egnitech-on-accent, …)`, never Base or a fixed colour. It is computed per page from the Accent in use (`docs/built-systems/logo-palettes.md`).

## Dark/Light Mode System (CRITICAL)
EgniTech One handles color schemes via a foundational system:
- **Mechanics**: Controls the `:root` pseudo-class using `color-scheme: light dark` and a persistent `data-scheme` attribute on the `<html>` root.
- **Implementation**: DO NOT use media queries for dark modes. Use the native modern CSS `light-dark()` function.
- **Example**: `color: light-dark(var(--wp--preset--color--base), var(--wp--preset--color--contrast));`
- **Off by default — light only**: Dark mode (and the visitor toggle) exists only after the **Dark mode** switch in **Theme Options > Colours & fonts** is turned on and saved. This applies to the parent and to any child theme alike. Light only is the owner's decision; **never** make dark mode the default. Once the switch is on, the first scheme follows the visitor's device (**Mode for new visitors** = `system`); that is also the owner's decision, so **never** change that default to `light` in code.
  - To check it programmatically, use `egnitech_one_is_dark_mode_enabled()`. It reads only that setting.
  - **Never** add another way to switch dark mode on (`add_theme_support`, a `theme.json` flag, a constant), and **never** define `egnitech_one_is_dark_mode_enabled()` in a child theme — it would replace the parent's and ignore the Theme Options switch.
  - **Never** make that function read `theme.json` settings (`wp_get_global_settings()`): `egnitech_one_filter_theme_json()` calls it while those settings are being built, which loops forever.
  - When disabled, `:root` color-scheme is forced to `light` to natively resolve all `light-dark()` colors to their light mode values with zero runtime overhead.
  - Saving the switch with a new value clears the whole FastCGI page cache (`inc/fastcgi-cache-purger.php`), so cached pages don't keep the old scheme.

## Built Systems vs Roadmap
Each file in `docs/built-systems/` holds only what the code cannot say: bans, decisions and traps. Read the row's file before touching that system.

| System | Status | Pointer | Notes |
| :--- | :--- | :--- | :--- |
| Theme Options | Built | [docs/built-systems/theme-options.md](docs/built-systems/theme-options.md) | One form rewrites every setting on each save. Read before adding a setting (its search finds only settings printed the usual way), hiding a field, or saving options from code or WP-CLI |
| Page cache & purging | Built | [docs/built-systems/page-cache.md](docs/built-systems/page-cache.md) | nginx keeps whole pages; the theme only deletes them, and only some. First stop when a change "is not showing" |
| Assets & cache-busting | Built | [docs/built-systems/assets-and-versioning.md](docs/built-systems/assets-and-versioning.md) | No build step. Every file is versioned by its own modification time. Read before adding or editing any CSS or JS |
| Logo palettes | Built | [docs/built-systems/logo-palettes.md](docs/built-systems/logo-palettes.md) | Palettes from the logo's colours, applied to Global Styles from Theme Options. Never apply from the options form |
| Dark / light mode | Built | [docs/built-systems/dark-mode.md](docs/built-systems/dark-mode.md) | Traps only; the bans are in the section above |
| Header, footer, sidebar & templates | Built | [docs/built-systems/templates-and-patterns.md](docs/built-systems/templates-and-patterns.md) | A Site Editor save freezes a template and the PHP inside its pattern |
| WooCommerce product page | Built | [docs/built-systems/woocommerce-product-page.md](docs/built-systems/woocommerce-product-page.md) | Template, custom gallery, trust badges, add-to-cart, the cart drawer, the sticky Buy Now bar and the reviews drawer |
| Shop page, store details & footer | Built | [docs/built-systems/shop-page.md](docs/built-systems/shop-page.md) | Shop, category and product search pages for a small store, and the site footer with contact details and promises. Promises never have defaults. Read before touching the shop templates, the footer or anything that picks a product picture |
| Shop homepage (small range) | Built | [docs/built-systems/shop-homepage.md](docs/built-systems/shop-homepage.md) | A page template for a shop of 5 to 10 products: a slider the owner edits in the page, then promises, every product and good reviews, which fill themselves. An empty page builds itself. Read before touching the slider, the product grid or the shop page's large product |
| WebP uploads | Built | [docs/built-systems/webp-uploads.md](docs/built-systems/webp-uploads.md) | New JPEG, PNG and HEIC uploads are saved as WebP where the server can. The upload is kept, and older pictures are never converted. Read before touching image formats, sizes or the media hooks |
| Bulk discounts | Built | [docs/built-systems/bulk-discounts.md](docs/built-systems/bulk-discounts.md) | Changes what customers are charged. The same sum lives in three places |
| Custom scripts | Built | [docs/built-systems/custom-scripts.md](docs/built-systems/custom-scripts.md) | Header and footer code from Theme Options, printed unescaped |
| SMTP mail | Built | [docs/built-systems/smtp.md](docs/built-systems/smtp.md) | Also sets the sender of every email, SMTP on or off |
| Email log | Built | [docs/built-systems/email-log.md](docs/built-systems/email-log.md) | The last 1,000 emails with recipient, subject and result, and counts by period (`inc/email-log/`), inside Theme Options in the admin menu, for administrators. Never the text of an email. Read before touching the log or anything that sends email |
| Stored secrets | Built | [docs/built-systems/stored-secrets.md](docs/built-systems/stored-secrets.md) | SMTP password and Turnstile secret key, encrypted with a key made from wp-config's salts. Changing those salts makes them unreadable |
| Cloudflare Turnstile | Built | [docs/built-systems/turnstile.md](docs/built-systems/turnstile.md) | Challenge on the login, registration, lost-password, comment, contact and My Account forms. Fails closed: read before touching login or comment hooks |
| Contact Us page & messages | Built | [docs/built-systems/contact-page.md](docs/built-systems/contact-page.md) | A page template with the contact details from Theme Options and a form (`inc/contact/`). Messages are kept in a table of their own, emailed to the administrator and to the addresses added in Theme Options, and read under their own menu item by the roles chosen there. Read before touching the form, its sum or the email |
| Order emails | Built | [docs/built-systems/order-emails.md](docs/built-systems/order-emails.md) | The shop's emails in the theme's design, in place of WooCommerce's (`inc/order-emails/`), with a page of their own in the admin menu for the designs and the journey. Off until switched on in Theme Options > Email delivery. Brings the order status Shipped with a tracking number. Read before touching an email, an order status or anything that sends at one |
| Fonts | Built | [docs/built-systems/fonts.md](docs/built-systems/fonts.md) | Four self-hosted fonts in `theme.json`, chosen in Theme Options or the Site Editor, which share one value, with line height and letter spacing, and a text size and word gaps for the whole site. Read before adding a font or writing any `font-family` or `font-size` |
| Scroll-to-top, reading progress, breadcrumbs | Built | `inc/enqueue-assets.php`, `inc/theme-setup.php` | Switches under Theme Options > Header & layout. Their output is part of the cached page |
| Add to Cart + Options migration | Roadmap | [docs/plans/2026-11-15-add-to-cart-options-migration.md](docs/plans/2026-11-15-add-to-cart-options-migration.md) | Waiting for WooCommerce to drop the block's Beta label. Read before touching the product page's add-to-cart form |
| Product stories | Built | [docs/built-systems/woocommerce-product-page.md](docs/built-systems/woocommerce-product-page.md) | Story circles on product pages that open a story viewer. Built 12–13 Dec 2026: up to 5 stories per product plus 3 site-wide ones, each a Media Library video or picture or a YouTube or Instagram link, placed per device, with the viewer, Buy Now, captions, shared links, the seen ring and Google Analytics events (`inc/woocommerce-product-stories*.php`). On the live site but no story added yet, and not tried on a real phone: continue from "Results so far" in the plan's test pass. Owner decisions, research and the owner's test pass: [docs/plans/2026-12-03-product-stories.md](docs/plans/2026-12-03-product-stories.md) |
| Google tags (GA4 and Tag Manager) | Built | [docs/built-systems/google-analytics.md](docs/built-systems/google-analytics.md) | Theme Options > Analytics & code: a picker (None, Google Analytics, Tag Manager, Both), a `G-` and a `GTM-` field, and Normal, After DOM or Delayed for each. While a tag loads late, ad click ids are carried to the next page; the thank-you page always loads at once. homegears.in runs Tag Manager alone with GA4 inside the container (checked 20 Dec 2026): **never** switch it to Both, which would count every visit twice. Its container does not pass on the story events yet. Product stories' analytics events send through it. Owner's decisions: [docs/plans/2026-12-12-ga4-measurement-id.md](docs/plans/2026-12-12-ga4-measurement-id.md), [docs/plans/2026-12-15-google-tag-manager-and-load-types.md](docs/plans/2026-12-15-google-tag-manager-and-load-types.md) |
| Visitor journeys | Built | [docs/built-systems/visitor-journeys.md](docs/built-systems/visitor-journeys.md) | The ads and landing pages behind each order, recorded in the site's own database (`inc/journeys/`), with a report in the admin menu. Needs WooCommerce and is off until switched on in Theme Options > Analytics & code. Its order status Returned (RTO) is always on. Read before touching the visitor cookie, the order hooks, the order statuses or what counts as a visit or a sale |
| Ad conversion events | Roadmap | [docs/plans/2026-12-15-ad-conversion-events.md](docs/plans/2026-12-15-ad-conversion-events.md) | Add to cart, begin checkout (the owner's "Buy Now") and purchase for GA4, Google Ads, Meta and Taboola, including stores on Shiprocket or Razorpay Magic Checkout. Some owner decisions still open. Read before touching the cart script, the checkout page or adding any ad tag |
| Featured reviews | Built | [docs/built-systems/woocommerce-product-page.md](docs/built-systems/woocommerce-product-page.md) | A slider of hand-entered customer reviews on product pages: up to 3 per product plus 3 site-wide, placed per device. Never WooCommerce reviews or rating markup. Owner decisions and research: [docs/plans/2026-12-10-featured-reviews.md](docs/plans/2026-12-10-featured-reviews.md) |
| Conversion checklist | Roadmap | [docs/plans/2026-12-26-conversion-checklist.md](docs/plans/2026-12-26-conversion-checklist.md) | Two marketing videos' points checked against homegears.in, with a fix for each and texts to paste. The owner's wp-admin steps come first, then small changes to the delivery box, the promises, the pack label and the cart drawer. Read before touching those |
| Child themes | Built | [docs/child-theme/README.md](docs/child-theme/README.md) | None ships here. Several parent behaviours change under a child: see the assets and dark-mode files |

**Plans live in `docs/plans/`**, one file per plan named `YYYY-MM-DD-topic.md` (the day it was written), with a **Last reviewed** date and a status inside. Before starting work in an area, check that folder for a plan that touches it. When you act on a plan, update its **Last reviewed** line and status. Every plan has a row above: `Roadmap` until it is built.

**Reading a setting:** new code uses `egnitech_one_get_option()` (`inc/helpers.php`) instead of `get_option()`. Most existing modules still call `get_option()` directly.

## Environment & Deployment Constraints
- **PHP version:** the theme targets 8.4. homegears.in runs 8.5.4 (checked 15 Nov 2026), so 8.5-only syntax works there and breaks elsewhere: **never** use it.
- **WordPress version:** the theme targets 7.0. homegears.in runs 7.2 with WooCommerce 11.4.1 (checked 20 Dec 2026). **Never** use features newer than 7.0.
- **On the homegears.in server this repo is cloned straight into `wp-content/themes/`, so that working copy is the live site.** A saved file is in production at once. There is no build step and no staging copy. Another site's copy of the theme changes only when that copy is updated.
- **GitHub `main` is the only source of truth, and it is built from that clone** (owner's decision, 13 Nov 2026). Another site's copy of the theme is an export of a pushed commit. **Never** edit such a copy in place: make the change here, push, then export that commit over the copy again.
- **Two caches sit outside WordPress.** nginx keeps whole pages for logged-out visitors, and tells browsers to keep CSS and JS indefinitely. A change that "does not show" is nearly always the first: see the page-cache and assets files above.
- **WP-CLI on the server runs as the login user, not the web server's, and outside wp-admin**, which changes what a command does. Read the page-cache and theme-options files before changing content or settings from the command line.
- **Markdown files and dot-folders here are kept off the web by a rule in the site's nginx config, not by anything in this repo**, and the repo itself is public. A site whose server lacks that rule serves these documents to anyone. **Never** write a password, key, token or server credential into any file here, nor the server's login name or folders: those are in `.agent/rules/`.
- **`temp/`, `docs/plans/` and `.agent/` stay out of git, because the repo is public** (owner's decision, 28 Dec 2026; they were taken out of its whole history that day). They exist only on the owner's Mac, so links to them are dead anywhere else. **Never** force-add a file from them.

## Coding Standards
1. **Text Domain**: Always use `egnitech-one` for core localization.
2. **CSS Scoping (MANDATORY)**: Scope all custom CSS strictly to the block's specific class or variation class (e.g., `.is-style-{slug}`). Avoid global rules or catch-all page wrappers to prevent style bleed.
3. **Safe Containers**: Use `core/group` for complex layouts instead of `core/columns` to avoid Site Editor validation errors.
4. **SVGs**: Provide explicit `width` and `height` attributes on inline `<svg>` tags to prevent layout shifts in the Site Editor.
5. **PHP 8.4+ & WP 7.0 Compliance**: Minimum supported version is PHP 8.4 (per the `Requires PHP` header in `style.css`; owner's decision, 12 Nov 2026). PHP 8.4 features may be used; syntax that needs PHP 8.5 may not. All core PHP files (such as `functions.php`, files in `inc/`) must include `declare(strict_types=1);` on line 2, and declare strict types for all parameters and return types. Any `theme.json` must use `"version": 3`.
6. **Focus rings use `:focus-visible`, never `:focus`**: a `:focus` ring stays on a clicked or tapped button, and the browser's back/forward cache restores that focus when the shopper presses Back (owner's report, 24 Nov 2026). `style.css` also strips WooCommerce's own `:focus` ring from its buttons for the same reason; keyboard users keep theirs.

---
*Final AI Reminder*: This is the CORE theme. Changes here affect all child-theme instances. Maintain stability and extreme performance.
