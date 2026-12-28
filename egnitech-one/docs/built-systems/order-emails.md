# Order emails

Code: `inc/order-emails/` (start with `setup.php` and `catalog.php`), `assets/css/order-email.css` and `order-email-order.css`, the Order emails card of Theme Options > Email delivery, and the page of the same name in the admin menu.

The owner asked for it on 27 Dec 2026: emails that make a small shop look like a big one, a page of its own with every design to look at, a journey they can change and add to, and nothing sent twice. The switch is off by default at their request. The page stands inside Theme Options since 28 Dec 2026 (`theme-options.md`). They left the rest to the developer, so the decisions below are the developer's unless they name the owner.

## Who sends what

- **While the switch is on, no email that `catalog.php` names goes out in WooCommerce's own version** (owner's decision). **Never** add an email that says the same as one of WooCommerce's without naming that one's id there under `wc`: the customer would get both.
- **An email in WooCommerce's own words inside the theme's frame is one that `catalog.php` does not name. Never silence those.** Some come from other plugins, some from WooCommerce features that are off by default, such as returns. Two go out in every shop: the link to confirm an email address, which the customer asks for, and the notice that a payment method was switched on, which warns the shop of a break-in.
- **Never change WooCommerce's saved email settings from code.** Its on and off switches rest while the theme sends, and all of them are back when the owner switches this off. What still counts there is in the notice that `takeover.php` prints on that screen: keep both the same.
- **Never send an email that WooCommerce or another plugin holds back for that order.** `engine.php` asks them before each one. A sale at a counter gets an email of WooCommerce's own, so the theme's would be the second.
- **Never make a `woocommerce/emails/` folder in this theme.** WooCommerce uses every template it finds there, whether the switch is on or not.
- **The status Shipped stays once order emails were on for the first time. Never tie it to the switch**: WooCommerce leaves an order with an unknown status out of its lists, as with Returned (`visitor-journeys.md`). Before a site changes its theme, its Shipped orders have to be set to Completed.
- **Abandoned-cart, win-back and advertising emails stay out** (agreed with the owner, 27 Dec 2026). They need consent and a way to unsubscribe, which emails about an order do not.

## Once per order

- **An order gets each email once, and the database itself is asked whether it had it. Never ask the order object or WooCommerce's data store**: with WooCommerce's order cache switched on, six requests in the same second sent the customer six copies (tested 28 Dec 2026).
- **Never rename an email's id in `catalog.php`.** The shop's own words hang on it, and so does the note of what each order already had: the shop's changes would vanish and old orders would get the email again.
- **An email that fails is never tried again by itself.** The mail server may have taken it before the error, and then the customer would get two. WooCommerce writes the failure into the order's notes, and the shop can send it again from there.
- **An email that waits goes out late on a quiet shop.** WordPress runs its timer only when it answers a request itself, and a page from nginx's cache is no such request. A page view that Visitor journeys records is one (tested 28 Dec 2026). If the owner needs an email on the minute, the server needs a timer that calls `wp-cron.php`. **Never** send one straight from a page view instead.

## The words

- **Shipped means the parcel has left, Completed means it has arrived.** WooCommerce's own Completed email says "on its way"; the theme's says "has been delivered". **Never** put the two back into one status: the review request counts its days from Completed.
- **Never print a delivery date or a number of days.** The product page counts two days, the shipping policy says two to five, and a missed date does more harm than none.
- **Never claim a warranty, and never print a promise or a contact detail from anywhere but Theme Options > Footer & contact.** Promises never have defaults (`shop-page.md`).
- **Never write "never share an OTP"**: couriers in India ask for one at the door.

## The design

- **What looks right in a browser can be wrong in Gmail or Outlook.** The head of `order-email.css` says what they drop. After a change, use "Send me a test" on an email's page and open it in the Gmail app, in light and dark mode.
- **Never move the icon or the headline back to the left** (owner's decision, 28 Dec 2026): the icon stood alone there and the rest of its row looked empty. A button right under them is centred too, the details of the order stay on the left.
- **The opening words are centred on a computer and on the left on phones. Never make the two the same**: the owner saw them centred on a phone, did not like it, and chose this from three versions (28 Dec 2026).
- **Everything an email can show is on until the shop switches it off. Each email's page has a switch for all of it, also for what stands at the end** (owner's request, 28 Dec 2026: with the shop's address only on the Design tab, they missed it). The Design tab switches the end off in every email at once.
- **Never take a part out of an email's `needs` in `catalog.php`**: the shop could then hide it, and nobody could set a new password without the button, or pay by bank transfer without the account number.
- **Never use a CSS class named `amount`**: WooCommerce puts it on every price.
- **Never delete the pictures in `uploads/order-emails/`.** Emails in customers' inboxes load them from there. The same goes for `assets/images/email/`: **never** rename an icon.
- **Gmail cuts an email at about 100 KB and hides the rest behind a link.** An order with many long product names came to 36 KB (28 Dec 2026). **Never** put pictures into the HTML itself.

## Settings

- **Never register the journey or the design as a setting.** The Theme Options form has no field for them, so every save there would blank them (`theme-options.md`).
- **Only what differs from the theme's words and timing is saved.** That way a better text in `catalog.php` reaches every shop that has not written its own. **Never** save an email whole, except one the shop made itself.
- **It lives in the theme, not in a plugin** (owner's decision, 27 Dec 2026). On a site that changes its theme, WooCommerce sends its own emails again and the added ones stop. The orders and their tracking numbers stay.
