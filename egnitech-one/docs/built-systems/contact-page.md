# Contact Us page and contact messages

Code: `inc/contact/` (start with `receiver.php`), `patterns/contact.php` with `patterns/contact/`, `templates/contact-us.html`, the Contact Us page card of Theme Options > Footer & contact, and the messages' own item in the admin menu.

The owner asked for it on 27 Dec 2026: a page template with the contact details from Theme Options and a form, every message kept on the site and emailed to the administrator, a choice of who can read them, up to five more addresses that get them by email, and a sum to solve where Turnstile is not set up. They left the rest to the developer, so the decisions below are the developer's unless they name the owner.

## The page and its form

- **The order is the headline, the page's own text, then the form** (owner's request, 27 Dec 2026). The text first stood at the very end, where the owner did not want it. **Never** move it below the form, or put the headline back into the panel. **Never** give the headline a background: the owner had one removed the same day.
- **What one shop has to add, such as its legal name and a grievance officer, goes into the page's own text. Never** write it into the template or the pattern: other sites run this theme too.
- **The labels stand inside the boxes, to keep the form short** (owner's request, 27 Dec 2026), and shrink to the top edge once a box is in use. **Never** put them back above the boxes, and **never** replace them with placeholders alone: those vanish with the first key, and the sum to solve would vanish with them.
- **In a template saved in the Site Editor, WordPress changes the HTML that a shortcode returns.** It wraps parts of it in `<p>` and leaves white space inside empty paragraphs. In the stylesheet and the script **never** rely on `:empty` or on what stands next to a paragraph. An `:empty` rule stopped working there and made the form 80px taller, and `p:has(+ …)` hid the text under the headline (tested 27 Dec 2026). After a change, compare the page with and without a saved copy of the template.
- **The sum only stands in while Turnstile is off** (owner's request). It stops simple robots, not one written for this site. **Never** make it harder when spam gets through: switch Turnstile on, or set a limit in Cloudflare or nginx. **Never** add a limit per IP address in PHP, for the reason in `visitor-journeys.md`.

## The messages

- **A message has arrived once it is saved, whether or not the email leaves. Never tell the visitor that sending failed because the email did**: they would send it again. The list in wp-admin says "Email failed" instead.
- **The email goes through `wp_mail()` and nothing else** (owner's request), so that every change to Email delivery, its code or its password applies here too. **Never** give the form a mail server, a sender or a mail library of its own.
- **The administrator always gets every message. At most five addresses can be added, and only by administrators** (owner's decision). **Never** let the added ones replace the administrator's, and **never** show them to the other roles that read messages: those only learn that an email failed.
- **Each address gets an email of its own. Never put them into one, not in Bcc either.** The person answering with "Reply all" would show the visitor the administrator's address, and with one refused address `wp_mail()` reports the whole email as failed, although the others got it.
- **Never send the visitor a copy or an automatic reply.** Anyone could then make the shop send mail to a stranger's address, and its own address would end up on spam lists.
- **The menu item stands right under Theme Options, never inside it** (owner's decision, 28 Dec 2026). Customers wait for an answer, so the number of new messages must be in sight on every screen, and the chosen roles cannot open Theme Options.
- **Nothing deletes old messages by itself.** homegears.in's privacy policy says they are kept until the matter is closed, and as long as a legal claim about it is possible. **Never** add a clean-up without asking the owner.
- **A message's address in wp-admin carries `id`, never `message`.** WordPress takes `message` out of the address bar, so a reload would show the list instead.
