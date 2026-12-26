# Plan: conversion checklist (what two marketing videos recommend, against homegears.in)

- **Written:** 26 Dec 2026
- **Last reviewed:** 26 Dec 2026 (live site read on 25 and 26 Dec 2026: WordPress 7.2, WooCommerce 11.4.1)
- **Status:** Draft. No code here is built. The texts of four policy pages were written on 26 Dec 2026 (step 8); they were published the same day. Five decisions are open ("Decisions for the owner").

## What this is

The owner sent two short marketing videos on 25 Dec 2026 and asked for a checklist: what our store is missing, with a solution for each point. Both videos were watched twice, picture by picture and with their spoken words. The files are in the owner's own `temp/` folder and are not part of this repo.

The videos give each point a percentage. It is the presenter's own ranking: 90% is what nearly every store has, 1% is what almost no store has. Neither video names a source, so use the ranking as an order of work, not as a promise of extra sales.

## Start here

1. **Owner:** steps 1 to 5 under "Owner's part". They are typing work in wp-admin and make the biggest difference, because the page still says "hello" where its best selling points belong.
2. **Owner:** answer the open decisions.
3. **Developer:** phase 1, then phase 2.
4. **Owner:** steps 6 to 15, ending with one test order. Then the store is ready for visitors.

## Checklist

| # | What the videos say (their ranking) | Our store now | Status | Solution | Who |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | The homepage says at once what you sell and why (80%) | The homepage is WordPress's "Hello world!" post. The Shop page is ready for the job: its heading is typed in and the Zapinator is shown large | Missing | Make the Shop page the homepage and tidy the menu | Owner |
| 2 | Short benefit points above the button, not a wall of text (80%) | The short description is the word "hello". Google's product data gets the same word | Missing | Paste the four lines below; the theme adds ticks | Owner, developer |
| 3 | Stars and number of reviews under the title (90%) | No reviews. The two quotes under "What customers say" are sentences from the product description | Missing | Clear the quotes, then collect real reviews | Owner |
| 4 | Trust badges right under the button (90%) | Under the button come the quotes, then four product features. No promise about delivery, payment or returns anywhere on the page, and no policy pages | Partly | Type the four promises once; the theme shows them under Buy Now | Owner, developer |
| 5 | Delivery cost and date beside the button (70%) | The date is there, the cost is not. On laptops the cart says "Shipping, taxes, and discounts calculated at checkout." | Partly | "Free delivery" in the delivery box and in the cart; no surprise in the total | Developer, owner |
| 6 | A free-shipping bar in the cart (70%, 45%) | Delivery is already free, so there is nothing to unlock | Not needed | Use the pack offer instead: "Add 1 more and save 25%" | Developer |
| 7 | Packs with crossed-out prices (30%) | Built: Buy 1, 2 and 3. "Most Popular" is a fixed text with no sales behind it | Done, one fix | An honest label; check what each extra piece earns | Developer, owner |
| 8 | Add-ons in the cart, picked from sales data (45%) | One product, so nothing to add | Later | Needs a second product | Owner |
| 9 | One-click offer after checkout (30%, 15%) | None | Later | For cash orders, offer the second piece on WhatsApp | Owner |
| 10 | Two questions on the thank-you page (5%) | None | Later | Ask the first buyers on WhatsApp; build a form when there are too many to ask | Owner, developer |
| 11 | Six automatic emails (45%) | WooCommerce sends order emails, and can send a review request. It has no abandoned-cart, welcome or win-back email | Later | An email or WhatsApp service, abandoned checkout first | Owner |
| 12 | Test changes and judge by money per visitor (15%, 1%) | No purchase is measured yet | Later | Purchase event, product cost, one small sheet | Developer, owner |
| 13 | One main offer, and one page per kind of buyer (5%) | The main offer exists. The ad page draft (`temp/lp-1.html`) cannot be used yet | Partly | Rewrite the draft, then three pages | Owner, developer |
| 14 | A brand people feel close to (1%) | Product stories are built, none is added. All pictures are supplier graphics | Partly | Short clips of real use at home | Owner |

## Owner's part (no code)

**On the product**

- [ ] **1. Short description.** Replace "hello" with the four lines under "Texts to paste". The same text also shows in the cart and at checkout. **Never** leave it empty: WooCommerce then shows the first words of the long description in the cart.
- [ ] **2. Featured Reviews box.** Remove the two quotes. Look in Theme Options > Reviews & stories too, in case they are saved there. With the quotes gone, the badges move up to sit right under the button.
- [ ] **3. Battery time.** Charge it fully, switch the light on and time it. The page says 4 hours at the top and on a badge, about 1 hour further down, and the ad page draft says 1 hour. The printed figures suggest neither: 1200 mAh at the usual 3.7 V, used at 2 W, is a little over 2 hours. Then use the one true number everywhere.
- [ ] **4. Description.** Change the seven sentences in the table below. The product's name is missing in five of them.
- [ ] **5. Name.** Shorten it as below, so it takes two lines on a phone instead of three. Leave the product's address (permalink) as it is.
- [ ] **6. Pictures.** Three need a change:
  - Picture 3 has spelling mistakes ("MosquitoTtrap", "lureMode").
  - Picture 4 shows another name printed on the racket (it looks like "COSTAR") and says "Kids & Pet Safe", which is more than a safety net can promise. A photo of your own unit is better.
  - Picture 7 gives our product five stars and the others two or three, with no source. Cut that row off. Cut "24/7 Protection" too: a plug-in vaporizer also runs all day.

**On the store**

- [ ] **7. Promises.** Theme Options > Footer & contact: type in the four you confirmed on 25 Dec 2026 (free delivery across India, cash on delivery, 7-day returns, help on WhatsApp or phone). The grey example words are not saved until you type them.
- [ ] **8. Policy pages.** Look under Pages for two drafts first: WooCommerce makes "Refund and Returns Policy" and WordPress makes "Privacy Policy". Finish and publish them, then add "Shipping Policy", "Terms and Conditions" and "Contact". Use exactly these titles: the footer finds a page by its address, and an unusual one stays unlisted. WooCommerce tells Google about the returns page.
  - India's E-Commerce Rules, 2020 ask an online shop to show its legal name, its full address, the phone and email of customer care, and a grievance officer (name, designation, contact). Put these on Contact.
  - They also ask for returns, refund, exchange, warranty, delivery, who pays for sending a return back, and ways to pay. Cover these on the returns and shipping pages.
  - **Privacy Policy: add the paragraph saved under "Texts to paste"** (the owner's wish, 26 Dec 2026). WordPress's draft does not contain it.
  - **The texts of all but Contact are ready** in the owner's own `temp/policy-pages/` folder, which is not in this repo. The cookie paragraph is in them. They link to each other at `/terms-and-conditions/`, `/refund_returns/`, `/shipping-policy/` and `/privacy-policy/`: **never** change those addresses alone.
  - **What they promise** (owner's decisions, 26 Dec 2026): free pickup for every return, also when the customer only changed their mind; no separate warranty; free standard delivery only, no same-day or next-day; 2 to 5 days, up to 8 in remote areas. **Never** print something else in the theme.
- [ ] **9. Menu.** Every page you publish also joins the top menu by itself. In Appearance > Editor > Navigation, replace the page list with Home and Shop, and add Contact once that page exists (after that, new pages no longer join by themselves). The policies are linked in the footer instead (owner's decision, 26 Dec 2026). Once Shop is the homepage (step 10), remove Shop from the menu: both would open the same page. Move Sample Page and "Hello world!" to the trash. **Never** change the menu inside the Header template part: saving that part freezes it (`docs/built-systems/templates-and-patterns.md`).
- [ ] **10. Homepage.** Settings > Reading > "A static page" > Homepage: Shop. While there is one product, a heading that names the problem would sell better than "Smart gear for a better home", for example "Kill mosquitoes without coils, sprays or refills" (Theme Options > Shop & product page).
- [ ] **11. Tax.** Taxes are switched on, and the cart shows prices without tax. If a GST rate is saved, it is added on top at checkout: at 18%, ₹1,995 would become ₹2,354. If ₹1,995 already includes GST, go to WooCommerce > Settings > Tax, set "Prices entered with tax" to yes, and set both "Display prices" settings to including tax.
- [ ] **12. Phone number.** It is optional at checkout now. Make it required: a courier needs it for a cash order. Edit the Checkout page, click the address part of the form, and in the panel on the right set Address Fields > Phone to Required.
- [ ] **13. Payment logos.** The footer shows UPI and cards, but the store offers only cash on delivery so far. Switch online payment on before launch, or untick those logos until then.
- [ ] **14. Clear the page cache** after steps 8 to 13: FastCGI Cache > Clear Entire Cache in the black bar at the top. Those settings do not clear it by themselves. You would see the new homepage because you are logged in, while visitors still get the old one.
- [ ] **15. One test order**, cash on delivery, to a real address. Check five things: the total is exactly ₹1,995 with free delivery; whether a delivery date appears after the PIN code, as the product page says; the order email arrives; the thank-you page opens; and how many days the parcel really takes, because the page promises two to everyone in India.

## Texts to paste

**Name:** HG-Green Zapinator – Mosquito Racket & Night Trap

Keep the dash with a space on each side: the Shop page shows the words after it as a line of their own. If your customers say "mosquito bat", use that word.

**Short description** (in the box's Code tab). Each line fits on one line of a phone screen; keep new ones as short.

```html
<ul>
<li><strong>No coils, sprays or refills</strong></li>
<li><strong>Swat by hand</strong> or hang it up at night</li>
<li><strong>Works in power cuts</strong> on its battery</li>
<li><strong>Safety net</strong> on both sides</li>
</ul>
```

**Description**

| Now | Change to |
| :--- | :--- |
| "…built-in battery lasts up to 4 hour." | "The built-in battery runs for about [timed] hours." |
| "What Can the Do for You?" | "What can the Zapinator do for you?" |
| "With a built-in 1200mAh battery providing around 1 hours of backup…" | "The 1200 mAh battery keeps it going for about [timed] hours in a power cut or away from a socket." |
| "The harnesses the power of ultraviolet light… ensures a mosquito-free zone around you." | "The Zapinator's UV light draws in flying insects, and the electric net kills those that touch it." |
| "The is ingeniously designed for ultimate convenience…" | "Stand the Zapinator on a table or hang it on a wall." |
| "The features an additional protective layer, ensuring children and pets are safe…" | "The Zapinator has a safety net on both sides of the electric net, against accidental touch. Keep it out of small children's reach." |
| "Join thousands of satisfied customers and protect yourself from mosquito-borne diseases with the today." | Delete it. The page says "No reviews yet" just below, and a health promise needs proof. |

**Privacy Policy** (step 8), a paragraph of its own. It describes Visitor journeys, so the page must have it once "Record visitor journeys" is on.

> We set one cookie of our own, called egnitech_visitor, which holds a random number and lasts 90 days. It lets us see which advertisement or website you came from, which pages of our shop you opened and whether you placed an order, so that we know which advertising works. We keep this record for 180 days after your last visit, and with your order if you place one. We do not share it with anyone.

The theme holds the same words (`inc/journeys/settings-card.php`) and, while the switch is on, shows them under Settings > Privacy > Policy Guide > EgniTech One, with a copy button. If the two differ, the theme's are right.

## Decisions for the owner

1. **The label on Buy 2.** "Most Popular" is printed on every product, sold or not. **Recommended: "Recommended"**, which is our own advice and always true. "Best Value" on Buy 3 stays: it has the lowest price per piece.
2. **The promises under Buy Now.** Show cash on delivery, 7-day returns and WhatsApp help right under the button, and leave them out of the footer on product pages, so they still show once per page. **Recommended: yes.** Free delivery goes in the delivery box above the button.
3. **The note "Exact date via PIN code at checkout."** WooCommerce's own checkout shows no delivery date; only a courier plugin could add one. **Recommended: remove the note** if step 15 shows no date.
4. ~~Is there a warranty, and for how long?~~ **Answered on 26 Dec 2026: none** beyond the 7-day returns. The returns page says so.
5. **Does ₹1,995 include GST?** Step 11 depends on it.
6. **The date in the delivery box.** It names the day after tomorrow to everyone, while the shipping page says 2 to 5 days, and up to 8 in remote areas. A parcel that comes later than promised may be sent back for a full refund (rule 7). **Recommended: show the range instead**, "Get it in 2 to 5 days".

## Developer's part

Built and tested in a local copy first. Nothing needs a new setting.

### Phase 1: product page

1. **Ticks for a list in the short description** (`patterns/single-product-details/style.css`, beside the rule for that text). A plain sentence keeps today's look.
2. **Hide the short description in the cart drawer and in the checkout's order summary** (`style.css`, Cart Drawer section). WooCommerce prints it in both, and two bullets pushed the quantity buttons down by 67px.
3. **The delivery promise in the delivery box**, on its own line under the date (`inc/woocommerce-delivery-estimate.php`). It is the promise saved in Theme Options; a blank one prints nothing. After the date on the same line it wraps on phones.
4. **The other promises right under the button** (decision 2), before the featured reviews and stories on the same hook, `woocommerce_after_add_to_cart_form`. The footer leaves its strip out only when this one was printed: a product that cannot be bought fires no such hook and must keep the footer's.
5. **The label** (decision 1, `inc/woocommerce-bulk-discount.php`).
6. **The footer's WhatsApp button on small phones** (`patterns/footer/style.css`). It is wider than its column and cannot wrap, so every page is 9 to 25px wider than a 360 to 390px screen. A published policy page also cures it, because the Help column gives the contact column a row of its own. The CSS must hold without one.

**Verify:** at 360, 390, 412 and 1366px, in light and dark: no page is wider than the screen; each bullet is one line; the drawer and the checkout show no short description; blank promises print nothing; a virtual product has no delivery box; an out-of-stock product still shows the promises in the footer. In a mock-up the bullets moved Buy Now down by 59px at 390px and 88px at 360 and 1366px.

### Phase 2: cart drawer

1. **The pack offer on the product's line**: "Pack offer: Add 1 more and save 25%", then 34%, then nothing (`woocommerce_get_item_data`, in `inc/woocommerce-bulk-discount.php`).
   - It states a quantity and a percentage, **never** an amount of money: the price sum already lives in three places (`docs/built-systems/bulk-discounts.md`).
   - It counts each cart line alone and reads the tiers from the parent product, as the cart does.
   - Hide it in the checkout's order summary, where the quantity cannot be changed. Give the entry its own `className`: the checkout uses it, and the class WooCommerce would make from the words changes with the language.
2. **The delivery and payment promises above the subtotal**, added to the output of the `woocommerce/mini-cart-footer-block` block. **Never** rely on WooCommerce's own sentence there: it is hidden below 480px, so phones would see nothing.
   - Take that sentence out only when no tax is added at checkout. While tax is added, it is the only warning the shopper gets.

**Verify:** quantity 1, 2, 3 and back in the drawer, with the subtotal matching the product page's tiles each time; a variable product; a product without tiers; no extra cart request (count them); the drawer on a cached page; the checkout summary without the offer.

### Phase 3: docs

Move the new rules to `shop-page.md` (where the promises show), `bulk-discounts.md` and `woocommerce-product-page.md`, add the owner-only checks to "Owner's test pass" in `2026-12-03-product-stories.md`, and set this plan's row in `ai-context.md` to `Built`.

## After the first orders

- **Real reviews.** About a week after delivery, ask each buyer on WhatsApp for two honest lines and a photo, and send the product page's link. Paste their own words into Featured Reviews only with their permission. The stars under the title appear by themselves with the first WooCommerce review.
- **WooCommerce's review email.** Switch on "Customer review request (beta)" under WooCommerce > Settings > Advanced > Features, then enable "Review request" under Settings > Emails. It goes out 7 days after an order is marked Completed, so mark cash orders Completed once they are delivered. Guests can use it without an account.
- **Two questions, in the same WhatsApp chat:** "What made you buy?" and "What almost stopped you?" Put the answers into the bullets and the ads.
- **The second piece.** When confirming a cash order, offer one more before it ships. Nothing has to be paid online, so no OTP gets in the way. WooCommerce's order screen does not apply the pack price: type the total by hand.
- **What each extra piece earns.** The customer pays ₹1,995 for one, ₹998 more for the second and ₹957 more for the third. If a third piece costs more than ₹957 with its delivery and cash-collection fee, Buy 3 loses money.

## Later

- **Purchase event:** phase 3 of `2026-12-15-ad-conversion-events.md`. Needed before any paid ads.
- **Money per visitor:** (sales − product cost − delivery − ads) ÷ visitors. WooCommerce can store the cost of each product ("Cost of Goods Sold", in the same Features list) and shows it on each order. No profit report was found in its Analytics, so keep a small sheet.
- **Testing:** change one thing at a time and write down the date. A real split test needs about 10,000 visitors per version to notice orders rising from 2% to 2.6%.
- **Abandoned-checkout message**, then the other emails. This needs a service or plugin, not theme work.
- **Ad pages**, one per kind of buyer: parents who want no smoke or spray near a baby, homes with power cuts, people tired of buying refills. The headline repeats the ad's words. Before `temp/lp-1.html` is used, it must say it is our own advert, show ₹1,995 and the true battery time, drop "promo ending soon", and drop reviews that cannot be traced to a buyer.
- **A link straight to checkout with two pieces**, for WhatsApp and ads: `/checkout-link/?products=19:2`. It is part of WooCommerce and charged the pack price in the test shop. It empties whatever was in the cart.
- **Search description:** the homepage, the Shop page and the product have none, so Google picks its own lines. An SEO plugin's job, not the theme's.
- **Cart add-ons and offers after checkout:** when there is a second product.
- **A form on the thank-you page:** `woocommerce_thankyou` works there and prints at the bottom. Saving answers on the order belongs in a plugin unless the owner chooses the theme.

## Decided against

- **No free-shipping bar.** Delivery is free on every order.
- **Buy 2 is not pre-selected**, although one video does it. Someone who came for ₹1,995 would find ₹2,993 in the total.
- **No countdowns, no "ending soon", no invented reviews or sales figures.**

## Rules for the build

- **Never** print anything about one visitor in PHP: pages are cached whole (`docs/built-systems/page-cache.md`).
- **Never** ask WooCommerce for the cart again to refresh the offer line. It arrives with the cart (`docs/built-systems/woocommerce-product-page.md`).
- **Never** give a promise a default text (`docs/built-systems/shop-page.md`).
- **Never** fill the cart on the live site while testing.
- Check `2026-11-15-add-to-cart-options-migration.md` before adding to the hooks around the button.

## What the research says (read 26 Dec 2026)

| Finding | Source |
| :--- | :--- |
| Why shoppers leave at checkout, leaving out those who were only browsing: extra costs 40%, slow delivery 20%, no trust in the site with a card 19%, returns policy 13%, total not shown early 12% | [Baymard](https://baymard.com/blog/cart-abandonment-rate) |
| A product with five reviews is 270% more likely to be bought than one with none. The gain is larger for dearer products, and buying peaks at 4.0 to 4.7 stars, not 5 | [Spiegel Research Center](https://spiegel.medill.northwestern.edu/How-Online-Reviews-Influence-Sales/) |
| India's 2023 guidelines on dark patterns name "showing false popularity of a product", costs not shown up front, and adverts posing as articles or user content | [PIB](https://pib.gov.in/PressReleasePage.aspx?PRID=1983994), wording in [Mondaq](https://www.mondaq.com/india/consumer-trading-unfair-trading/1398262/ccpa-issues-guidelines-for-prevention-and-regulation-of-dark-patterns-2023-effective-30-november-2023) |
| India's E-Commerce Rules, 2020: what a shop must show about itself (rule 4) and about returns, delivery and warranty (rule 7). A shop that sells its own stock may not pose as a customer and post reviews (rule 7). | [IBC Laws](https://ibclaw.in/consumer-protection-e-commerce-rules-2020/) |
| The 2026 amendment of those rules, in force from 1 January 2027 (rule 4). A crossed-out price must be the lowest price of the 30 days before the offer. A shop must check itself for dark patterns every year and show a certificate of it. It must join the National Consumer Helpline's programme, name the country of origin of imported goods, and give a complainant a copy of the complaint. Read in a law site's copy, not in the Gazette | [TaxGuru](https://taxguru.in/corporate-law/consumer-protection-commerce-amendment-rules-2026.html) |
| India's standard for online reviews, IS 19000:2022, covers every site that publishes them. It was voluntary at launch | [PIB](https://pib.gov.in/PressReleasePage.aspx?PRID=1877733) |
| Of 13,789 insects killed by outdoor UV traps in one US study, 31 were biting flies, a group that includes mosquitoes | [Iowa State University](https://yardandgarden.extension.iastate.edu/article/1996/6-14-1996/bugzapper.html) |

The last one is about garden traps, not a racket used indoors, so it does not judge our product. It is the reason the texts above lead with what nobody can dispute (a racket, no refills, no smoke) and never promise a "mosquito-free" room. A clip filmed at home would be better proof than any claim.

## Checked, and not checked

**Tried in a throwaway shop** with this theme and WooCommerce 11.4.1 (26 Dec 2026): the Shop page as homepage; the pack offer line at 1, 2 and 3 pieces; an added text in the drawer's footer; the short description in the drawer and at checkout; the footer button with and without a policy page; the thank-you hook; the checkout link.

**Not checked:** whether a GST rate is saved, what delivery costs at checkout, and whether order emails arrive. Those need the test order, because the live cart was never filled.
