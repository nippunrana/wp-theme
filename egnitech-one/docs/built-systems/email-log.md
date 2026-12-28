# Email log

Code: `inc/email-log/` (start with `log.php`), `assets/css/admin-email-log.css`, and its page inside Theme Options in the admin menu. The warning about a missing From address is in `inc/smtp-config.php`.

The owner asked for it on 28 Dec 2026: a list of the last 1,000 emails with where each went, what it was and whether it failed, and counts for 24 hours, 7 days, 30 days and longer. They left the rest to the developer, so the decisions below are the developer's unless they name the owner.

- **Never store the text of an email, not even behind a switch.** Password reset emails hold a link that lets whoever opens it take over the account, and the log would keep it in every database backup.
- **Never open the page to more roles than administrators.** It shows the addresses that get contact messages, which the other roles must not see (`contact-page.md`).
- **The list keeps the newest 1,000 emails (owner's decision); the counts are a table of their own. Never count from the list**: a shop that sends more than 1,000 emails in 30 days would see too few.
- **The oldest emails are dropped when a new one is written, not by a timer.** WordPress's timer does not run on a quiet shop (`order-emails.md`).
- **"Sent" means the mail service took the email, never that it arrived.** **Never** call it "delivered": bounces and spam folders are known only to the mail service.
- **Emails are noted as they are sent and written into the database at the end of the request. Never write at once**: WooCommerce can send from inside an open database transaction, where creating the tables would save a half-finished order, and the count's row would stay locked for every other customer until the transaction ends.
- **Nothing in `log.php` may stop, print or throw**, because it runs in checkouts and logins.
- **An email that did not reach everybody it was meant for counts as failed**, also when WordPress reports success: it leaves out an address it cannot read without a word.
- **The Reply-To address is kept only for the privacy tools.** The shop's copies of orders and contact messages carry the customer's name in the subject but are addressed to the shop, so without it an erased person's name would stay in the log.
- **It hears only what goes through WordPress's own `wp_mail()`.** A plugin that sends in its own way, or replaces that function without calling its actions, leaves the log empty although emails go out. An email is also missing when the server kills the request before it ends.
- **A failed email is never sent again from here.** The log has no text to send, and the mail service may have taken it before the error (`order-emails.md`).
