# Visitor journeys

Code: `inc/journeys/` (start with `setup.php`), `inc/woocommerce-rto-status.php`, `assets/js/journey.js`, the Visitor journeys card of Theme Options > Analytics & code, and the report, which has its own item in the admin menu.

The owner asked for it on 26 Dec 2026: every visit a buyer made, from the first ad to the sale, with the landing page of each, kept by the theme itself. They name the ad platforms and their address parameters, and visitors have nothing to do. The same day they asked for the menu item, for everyone's journeys and not only the buyers', for the milestones, and for returned parcels. They left the other choices to the developer, so the decisions below are the developer's unless they name the owner.

## Recording

- **The browser reports each page view. Never count one in PHP while a page is built, and never print anything about the visitor into a page.** nginx answers most visitors without PHP and gives them all the same copy (`page-cache.md`). The one exception is `page: 'cart'`, printed only into a page whose own request filled the cart: WooCommerce sends that one with cookies and `no-store`, so it is never kept.
- **Never ask for a nonce on the route.** One printed into a stored page runs out, and from then on every visit is refused.
- **The visitor's id goes along twice, in the cookie and in the request. Never drop either.** Chrome may send the first request before it has stored the new cookie: under load, 2 of 80 new visitors lost their first page view, which is the ad click (tested 26 Dec 2026). Where both arrive the cookie wins, so that tabs opened together are one person.
- **The answer sets the cookie again. Never leave that to the script alone**: Safari deletes a cookie made by a script after 7 days ([WebKit](https://webkit.org/tracking-prevention/)).
- **Never drop the test for a click id seen before** (`egnitech_one_is_used_click()`). A reload or a restored tab carries the ad's address again, and each would count as another click.
- **Ad parameters that the theme itself wrote into an address are no click. Never read them.** The carry-over for late Google tags (`google-analytics.md`) notes each address it writes in the browser tab, and `journey.js` then leaves the parameters out. It carries a fixed list, without the owner's own parameter: one ad click with both became two visits on a reload, and the sale went to the wrong name (tested 26 Dec 2026). **Never keep the note in `history.state`**: a link such as `#reviews` makes a new entry without it.
- **An ad needs nothing but a parameter on its landing page's address. Never ask the owner for more**: the parameters for campaign and ad names are optional. Theirs may have the same value on every click (`?tclid=1`), so only a long value counts as a click id. Google, Taboola and Facebook add their own beside it. **Never look for click ids in the owner's row alone**: an old tab that a phone loads again would then count as a new click and take the credit from the ad that came after it.
- **Staff and robots are never recorded.** Test on a phone, or in a browser that is not logged in. A private window forgets the visitor when it closes, so a second visit cannot be tested there. Headless Chrome names itself in its user agent and is taken for a robot: an automated test must send an ordinary one, or it records nothing.
- **Anyone can send made-up visits to the route, as to any analytics tool. Never answer that with a limit per IP address in PHP**: mobile networks put many phones behind one address, so it would throw away paid clicks. If it happens, the limit belongs in Cloudflare or nginx. The owner accepts this risk (26 Dec 2026).
- **Check a new file or route name against EasyList and EasyPrivacy before using it.** Today's names pass (26 Dec 2026).
- **Nothing asks for consent, by the owner's decision** (26 Dec 2026: the shop is in India). **Never** add a question without asking them. The EU requires one before such a cookie, and India's DPDP Act from 13 May 2027. If it is built, the wait belongs in `assets/js/journey.js`, before the cookie is made. **Never** decide it in PHP: every visitor gets the same stored page.

## Credit and sales

- **Where Google Analytics has a rule, this follows it**, so that the two can be compared: a visit ends after 30 minutes, and a direct visit gets the credit only when nothing else is known. **Never** change one of these alone.
- **WooCommerce decides which orders are sales** (Analytics > Settings > Excluded statuses), and a refunded one never is. **Never** add a setting of ours for it.
- **A cash-on-delivery order counts from the day it is placed** (the owner's decision). They mark what became of it by hand on the order: Cancelled when it was never sent, Returned (RTO) when it came back undelivered. It then leaves the sales by itself. A parcel sent back that nobody marks stays a sale.
- **WooCommerce's own Analytics shows fewer sales than this report, and that is no fault.** It goes by the day an order was paid (Analytics > Settings > Date type), and cash on delivery is paid when the order is Completed.
- **The order status Returned (RTO) is the theme's own, because WooCommerce has none. Never tie it to the Visitor journeys switch, and never remove it while orders have it**: WooCommerce leaves an order with an unknown status out of its lists (tested 26 Dec 2026).
- **The milestones on the report count each journey once, at the furthest point it reached; the results count everyone who got at least that far.** The two therefore differ on purpose.
- **The theme never switches WooCommerce's Order Attribution off and never copies its values.** It fills WooCommerce's own Origin column, by rules of its own and with one source per order, so the two can name different ones. The owner may switch it off in WooCommerce: nothing here needs it.
- **The report has no ad costs.** "Earned per visit" is there to be held against the cost per click each platform shows.

## Storage

- **Two tables, not one field of JSON** (the owner offered both): adding up sources and landing pages over many people needs columns. The whole journey as JSON is on the order, where it outlives the daily clean-up of the tables.
- **The clean-up also runs while the feature is switched off. Never tie it to the switch**: what was recorded about people must not stay for good.
- **Never register `egnitech_one_journeys_db` as a setting.** The form has no field for it, so each save would blank it (`theme-options.md`). With journeys switched off, the clean-up would then stop, and a returned order would no longer reach its journey.
- **WooCommerce does not treat the bin, or the deletion of a refund, as an edit of an order.** `woocommerce_update_order` stays silent then, and `woocommerce_untrash_order` runs before the order is back, so its status still reads as binned there. Where orders are still posts, the Orders screen fires only WordPress's own post hooks, and `deleted_post` runs while the order is still in memory. That is why `orders.php` has a row of hooks. **Never** cut them down to one.
- **It lives in the theme, not in a plugin**, for the reasons given for product stories (`docs/plans/2026-12-03-product-stories.md`). On a site that changes its theme, recording stops, and the tables and the orders' copies stay.
