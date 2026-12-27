# SMTP mail

Code: `inc/smtp-config.php` (the `phpmailer_init` hook) and Theme Options > Email delivery (`inc/theme-options/sections-tools.php`).

- **The From address and name apply even when SMTP is switched off.** If **From address** is filled in, every message WordPress sends leaves with that sender, on whatever transport is in use.
- **It beats every other sender setting.** The hook runs after WordPress and plugins have set the sender, so WooCommerce's own "From" address and any `wp_mail_from` filter lose to it. A WooCommerce email arriving from an unexpected address is this field.
- **SMTP is used only when the switch is on and a host is saved.** With the switch on and the host empty, mail goes out by the server's default method without a warning.
- **Only contact messages record a failed send** ("Email failed" in their list, `contact-page.md`). For all other mail there is no `wp_mail_failed` handler and no test-email button: a wrong password shows up only as mail that never arrives. To test the settings, send a message with the contact form.
- **The password is encrypted in the options table where the site can encrypt** (`stored-secrets.md`), and is never shown again on the settings screen (`theme-options.md`). If the site's salts change, the password can no longer be read and every SMTP send fails until it is entered again.
