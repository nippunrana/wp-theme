# Shop homepage for a small range

Code: `templates/shop-home-small-range.html`, `inc/shop-home.php`, `patterns/home-banner.php`, `patterns/home-slider.php` and `patterns/shop-home-small-range.php` with their folders, sample pictures in `assets/images/home/`. Prices, buttons and the large product come from the shop page's code and stylesheet: read `shop-page.md` too.

## How it is built

- **Made for a shop of 5 to 10 products**, and named so (owner's request, 31 Dec 2026). A homepage for a large catalogue is another template, **never** a switch in this one.
- **The homepage is the page's own text**, so the owner edits the slides in the page editor. **Never** put the slides into the template: a Site Editor save would freeze it (`templates-and-patterns.md`).
- **An empty page is not blank**: it is built from the shop's products until the owner writes something. The sample slides are left out there: with no product to show, visitors get no slider.
- **Never put ready-made words about the shop into the starter pattern.** They are a claim about one store, and a sample section went live on homegears.in unchanged (owner had it removed, 2 Jan 2027). Its `egnitech-home-story` styles stay for pages that were saved with it.
- **Every product is on the page, not only in the slider.** Most visitors see only the first slide ([Baymard](https://baymard.com/blog/homepage-carousel)), so nothing may be reachable from a slide alone.

## Banner

- **The banner picture is the site owner's, chosen in the page.** **Never** put a picture into the template or the theme: other sites use this theme too (owner's request, 2 Jan 2027).
- **The banner starts empty, with no sample picture.** Visitors see nothing until one is chosen, so an untouched starter page never shows a stand-in.
- **The two pictures are printed as one `<picture>`.** **Never** print both and hide one with CSS: the banner loads first, so a phone would also download the wide one.

## Slider

- **Slides move by themselves only on a wide screen with a mouse**, hold under the pointer, and stop for good once the visitor moves one. **Never** let them move on phones (same research), and **never** remove the pause button: moving content that cannot be stopped fails WCAG 2.2.2.
- **The headline stands on the plain page, beside the picture, never on top of it.** The owner dislikes coloured backgrounds behind headlines (27 Dec 2026), and text stays readable whatever picture they choose.
- **The tabs carry each slide's headline.** **Never** swap them for dots: the names are what tells a visitor that there is more.
- **The starter pattern pulls the banner and the slider in with `require`, not with a `wp:pattern` block.** With the block, WordPress marks it as a pattern and locks its structure, and the owner could not add or remove a slide (tested on WordPress 7.0 and 7.2).

- **Never save "Best seller" or "Our pick" into the owner's copy of a slide.** It would stay after another product takes the lead; `shop-page.md` forbids that.

## What fills itself

- **Not WooCommerce's Product Collection block**: its grid has equal cells only, and it shows a product's main picture even when that one is an animation. This page follows the shop page's still-picture rule.
- **No product count may leave a hole in the grid** (`egnitech_one_range_spans()`). Check 1 to 13 products, with and without one that can lead, after touching the grid.
- **Reviews are customers' own WooCommerce reviews of 4 and 5 stars**, and the heading says that they are the ones people liked. **Never** put the hand-written featured reviews here (`shop-page.md`).
- **A customer's `[` is printed as `&#91;`.** WordPress runs the shortcodes in a page's text after its blocks, so a shortcode typed into a review would run on the homepage.
- **The stylesheets load because a part was printed, not because the page's text names it**: the owner can put a block in a template or a synced pattern, where the page's text says nothing.
- **A section without content prints nothing for visitors** and tells the owner why in the editor.
- **The promises leave the footer on a page that shows them itself**, so they still appear once per page.
- **Approving a review or selling out does not clear the homepage's stored copy** (`page-cache.md`). Saving a product does.
