# Shop page, store details and footer

Code: `inc/woocommerce-shop.php` with `patterns/shop.php` and `patterns/shop/style.css`, `inc/still-image.php`, `inc/store-details.php` and `inc/store-details-admin.php`, `inc/menus.php`, `patterns/footer.php` with `patterns/footer/style.css`, `patterns/shop-questions.php` with `patterns/shop-questions/style.css`. The templates `archive-product.html` and `product-search-results.html` both call the shop pattern; WooCommerce uses the first for product categories and tags too.

## Shop page

- **Built for a store of 5 to 10 products, opening on one large product** (owner's decision, 24 Dec 2026). It is the product starred in the Products list, else the one that has sold most. **Never** label a product "Best seller" unless it is the top seller and has sold: a store with no sales shows no label.
- **The result count and the sorting box are left out on purpose** (owner agreed, 24 Dec 2026): "Showing the single result" makes a small store look empty. They return by themselves in a larger store.
  - **Never** swap them for WooCommerce's result-count and sorting blocks. Their script refreshes only WooCommerce's own Product Collection block, so on this page a new order changed the address and nothing else (tested 24 Dec 2026).
- **Every picture on the page is a still** (owner's decision, 24 Dec 2026): the main picture, or the first still in the gallery when the main one is an animation or a video. The animation stays on the product page. The owner chooses the shop picture by the order of the gallery.
  - **Never** judge by file name or type: an animated AVIF, WebP or PNG has the same type as a still. `egnitech_one_is_still_image()` reads the file once and stores the answer.
- **Buy Now is WooCommerce's own form with the classes the cart script looks for** (`form.cart`, `single_add_to_cart_button`), so it follows the buying-button settings. **Never** turn it into an `?add-to-cart=` link: the page cache could keep the answer.
- **The first product under the large one takes a whole row when the count is odd.** That is CSS, and it is what keeps the grid free of holes.
- **The heading has its own setting, separate from the Shop page's title** (owner's decision, 25 Dec 2026). **Never** tell the owner to rename the Shop page instead: the menu lists pages by title, so the whole sentence would appear there.
- **The words under the products are the Shop page's own content** (Pages > Shop), shown on the front page of the shop only. Questions and answers come from the "Shop questions" pattern, inserted there by the owner. **Never** print those answers from code: they are claims about one store.
- **The customer reviews written for product pages are not shown here.** The owner has not confirmed that they are real customers' words (24 Dec 2026).

## Store details

- **No promise, contact detail or payment name has a default.** The placeholders in Theme Options are suggestions and are never printed. **Never** turn them into defaults: this theme runs on other sites, and a promise is a claim to customers. (The trust badges do ship defaults, and that is a known trap.) For the same reason the large product shows trust badges only when the owner saved them.
- **The promises show once per page**: under the large product on the shop's front page, in the footer everywhere else.
- **Never write one site's page names or links into the footer's code** (decided 27 Dec 2026, after it was done once). The owner picks a **Footer menu** in Theme Options > Footer & contact (`inc/menus.php`). Without one, the footer lists the shop's links and the published policy pages under their own titles, found through WordPress's and WooCommerce's policy settings and by the usual page addresses (`egnitech_one_footer_help_pages()`). A new or renamed policy page reaches cached pages only when the cache is cleared.
- **On homegears.in the policies are linked in the footer, not in the top menu** (owner's decision, 26 Dec 2026). The menu written for it jumps to the anchors `cancel`, `return` and `refund` on the returns page: **never** rename those.
- **The tagline under the footer logo stays smaller than the logo** (owner's choice, 27 Dec 2026). In large bold type it drew the eye before the brand did.
- **WhatsApp, phone and email are three round icons in one row, with no number or address written beside them** (owner's decision, 27 Dec 2026). **Never** put the email address into the icon's label: Cloudflare hides the address in the link from spam robots, but not in a label. WhatsApp keeps its own green, or it looks like a second phone icon.
- **Ways to pay are shown as pictures** (owner's decision, 25 Dec 2026), all on white cards because the footer is dark. **Never** update the Visa or Mastercard file to the newest one from its source: that set's 2026 Mastercard card is near-black and disappears here. At the owner's request, net banking is a bank icon alone and cash on delivery is words alone.
- **The footer is dark in light and dark mode.** It shows the owner's **Footer logo** if one is chosen (owner's decision, 27 Dec 2026), else the **Logo for dark backgrounds**, else the ordinary logo on a white plate. **Never** place the ordinary logo straight on the dark background: most are drawn for a light one. The footer logo gets no plate, because it was chosen for this background.
- **The footer's main part is a shortcode, not pattern PHP**, so it keeps following Theme Options after the footer is saved in the Site Editor. The copyright and credits row is still pattern PHP and freezes (`templates-and-patterns.md`).
