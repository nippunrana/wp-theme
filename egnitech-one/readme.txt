=== EgniTech One ===

Contributors: Nippun Rana
Requires at least: 7.0
Tested up to: 7.0
Requires PHP: 8.4
Stable tag: 1.10.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

A lightweight, blazing-fast WordPress block theme by EgniTech with native dark/light mode support.

== Description ==

EgniTech One is a modern, performance-first WordPress block theme designed for speed and simplicity. Built entirely with Full Site Editing (FSE) capabilities, it requires no page builders and keeps your site ultra-fast.

**Key Features:**

* Native dark/light mode — respects OS preference, toggleable by users
* Four self-hosted fonts to choose from in Theme Options or the Site Editor: Plus Jakarta Sans (the default), Figtree, Geist and Inter
* Under 50 KB theme weight (excluding font)
* Vanilla JavaScript: jQuery is loaded only on WooCommerce stores, for WooCommerce's own cart and variation events
* Full Site Editing support — customize everything visually
* Clean, responsive design for all devices
* Accessible with proper ARIA labels and focus styles
* Fluid typography and spacing with CSS clamp()
* Cloudflare Turnstile on the login, registration, comment, contact and My Account forms — set the keys in Theme Options

== Changelog ==

= 1.10.0 =
* New pattern "Homepage banner": one picture across the whole screen, with its own link and, if you like, a second picture for phones. New homepages start with an empty place for it, which visitors do not see
* New homepages no longer start with the sample text "Why the range is small". Delete it in the page editor on a page that has it

= 1.9.0 =
* Choose the font for text and for headings in Theme Options > Colours & fonts, or in the Site Editor: Figtree, Geist, Plus Jakarta Sans and Inter. Visitors download only the ones your site uses
* Text size, in the same place, makes all text on the site smaller or larger. Line height, letter spacing and the gaps between words can be changed there too
* Product title size and Price size, in Theme Options > Shop & product page
* Cart drawer: star up to 4 trust badges on a product to show them there in place of its short description. Under the subtotal it now says when shipping is free and when the price includes all taxes, from your WooCommerce settings. The line about discounts can be your own, in Theme Options > Shop & product page
* New products start with the trust badges COD Available, 7 Days Easy Returns and Free Delivery. Products whose badges were saved keep their own
* Letter spacing is normal now, and words in Plus Jakarta Sans stand slightly further apart
* Plus Jakarta Sans is the new default. A site that chose a font in the Site Editor keeps it
* The font file is 21 KB instead of 344 KB. The fonts hold Latin letters in weights 400 to 800
* The product page follows the font you choose. Parts of it always used Inter

= 1.8.0 =
* New page template "Shop homepage: small range (5–10 products)", with a slider that is edited in the page. Products, promises and good reviews fill themselves
* The starred product leads the shop page on WordPress 7.0 again

= 1.7.0 =
* A shorter admin menu: Order emails, Visitor journeys and Email log are now inside Theme Options. Contact messages keeps its own item, and shop managers still find Order emails in their menu
* The number of failed emails shows on Theme Options too

= 1.6.1 =
* Order emails: your shop's address, the ways to reach you, your promises and the links to your pages can be hidden in one email too, on that email's page
* The closing message stays at the end of the emails when the ways to reach you are switched off

= 1.6.0 =
* Order emails: show or hide each section of an email, such as the order progress, the payment or the customer's address, on that email's page. Your shop's address and the links to your pages, at the end of every email, have a switch under Design

= 1.5.0 =
* Email log: a page in the admin menu lists the last 1,000 emails your site sent, to whom, and which failed and why, with counts for the last 24 hours, 7, 30 and 90 days. The text of an email is never kept
* A warning in Theme Options while your emails have no From address

= 1.4.0 =
* Order emails: the theme can send your shop's emails in place of WooCommerce, with your logo, your colour, product photos, order progress and parcel tracking. Off until switched on in Theme Options > Email delivery
* Its own page in the admin menu shows every design and the whole journey: switch each email on or off, change its words, timing and conditions, add emails of your own, and send yourself a test
* New order status, Shipped, with a box for the courier and the tracking number. It comes with the order emails

= 1.3.0 =
* New Contact Us page template: a headline and your own text, then the contact details from Theme Options beside a message form, protected by Cloudflare Turnstile, or by a small sum while Turnstile is off
* Contact messages: every message is kept on your own site and emailed to the administrator, and to up to five more addresses. Choose those, and who else can read the messages, in Theme Options > Footer & contact

= 1.2.0 =
* New shop, product category and product search pages, made for a small store
* New site footer with contact details, policy links, payment names and store promises, set in Theme Options > Footer & contact
* New JPEG, PNG and iPhone (HEIC) uploads are saved as WebP where the server can do it, set in Theme Options > Speed & images
* New Theme Options page: its own item in the admin menu, live search, and an overview of the whole site
* Visitor journeys: the ads and landing pages behind each order, recorded in your own database, with a report. Off until switched on in Theme Options > Analytics & code
* New order status, Returned (RTO), for parcels that come back undelivered

= 1.1.0 =
* Add Integrations tab in Theme Options with Cloudflare Turnstile

= 1.0.0 =
* Initial release

== Credits ==

* Fonts: Figtree by Erik Kennedy (https://github.com/erikdkennedy/figtree), Geist by Vercel (https://github.com/vercel/geist-font), Plus Jakarta Sans by Tokotype (https://github.com/tokotype/PlusJakartaSans) and Inter by Rasmus Andersson (https://rsms.me/inter/), licensed under SIL Open Font License 1.1. Trimmed to Latin letters and weights 400 to 800. Notices in assets/fonts/
* UPI, RuPay, Visa and Mastercard pictures from payment_icons (https://github.com/activemerchant/payment_icons), licensed under the MIT License. Notice in assets/images/payments/LICENSE.txt
* WhatsApp logo from Simple Icons (https://simpleicons.org), CC0 1.0. The logo is a trademark of WhatsApp LLC
* Trust badge and order email icons by Lucide (https://lucide.dev), licensed under the ISC License, and Feather (https://feathericons.com), licensed under the MIT License. Notices in inc/woocommerce-trust-badges.php
* Built with WordPress (https://wordpress.org)
