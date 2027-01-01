<?php
declare(strict_types=1);

/**
 * EgniTech One functions and definitions.
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package EgniTech_One
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 0. Shared Helpers (Utility functions)
require_once get_theme_file_path( 'inc/helpers.php' );

// 1. Colour maths (contrast checks for button text; also used by the admin palette tools)
require_once get_theme_file_path( 'inc/palette/color-math.php' );

// 2. Theme Setup (Support, block patterns, removing bloat)
require_once get_theme_file_path( 'inc/theme-setup.php' );

// 3. Asset Enqueuing (Styles, Scripts, Dark Mode Toggle)
require_once get_theme_file_path( 'inc/enqueue-assets.php' );

// 4. Header/Footer Scripts
require_once get_theme_file_path( 'inc/custom-scripts.php' );

// 5. Admin Theme Options
if ( is_admin() ) {
	require_once get_theme_file_path( 'inc/font-manager.php' );
	require_once get_theme_file_path( 'inc/admin-options.php' );
	require_once get_theme_file_path( 'inc/palette/palette-admin.php' );
}

// 6. SMTP Configuration (PHPMailer hook)
require_once get_theme_file_path( 'inc/smtp-config.php' );

// The email log: what was sent, to whom, and what failed; its page in wp-admin.
require_once get_theme_file_path( 'inc/email-log/log.php' );
if ( is_admin() ) {
	require_once get_theme_file_path( 'inc/email-log/page.php' );
	require_once get_theme_file_path( 'inc/email-log/privacy.php' );
}

// 7. WooCommerce Bulk Discount System
require_once get_theme_file_path( 'inc/woocommerce-bulk-discount.php' );

// 8. WooCommerce Cart Drawer Auto-Open System
require_once get_theme_file_path( 'inc/woocommerce-cart-drawer.php' );
require_once get_theme_file_path( 'inc/woocommerce-cart-drawer-content.php' );

// 9. FastCGI Cache Purging System
require_once get_theme_file_path( 'inc/fastcgi-cache-purger.php' );

// 10. Cloudflare Turnstile (login, registration, lost-password, comment and contact forms)
require_once get_theme_file_path( 'inc/turnstile.php' );

// 11. Stored secrets (encryption for the SMTP password and the Turnstile secret key)
require_once get_theme_file_path( 'inc/secrets.php' );

// 12. Product trust badges: icons and the badge list (the meta box and shortcode are hooked in theme-setup.php)
require_once get_theme_file_path( 'inc/woocommerce-trust-badges.php' );
if ( is_admin() ) {
	require_once get_theme_file_path( 'inc/woocommerce-trust-badges-admin.php' );
}

// 13. Product page reviews: summary row and the review form drawer (called from the sections shortcode in theme-setup.php)
require_once get_theme_file_path( 'inc/woocommerce-reviews.php' );


// 14. Product page delivery estimate above the Buy Now row (the dates are filled in by script: the page is cached)
require_once get_theme_file_path( 'inc/woocommerce-delivery-estimate.php' );

// 15. Featured reviews: the product page slider and its data; the meta box and Theme Options card in wp-admin
require_once get_theme_file_path( 'inc/woocommerce-featured-reviews.php' );
if ( is_admin() ) {
	require_once get_theme_file_path( 'inc/woocommerce-featured-reviews-admin.php' );
}

// 16. Product stories: the product page circles, viewer and data; the meta box and Theme Options card in wp-admin.
// After 15: labels are cleaned by its egnitech_one_featured_review_line().
require_once get_theme_file_path( 'inc/woocommerce-product-stories.php' );
require_once get_theme_file_path( 'inc/woocommerce-product-stories-display.php' );
if ( is_admin() ) {
	require_once get_theme_file_path( 'inc/woocommerce-product-stories-admin.php' );
}

// 17. Google Analytics 4: Google's tag for the Measurement ID saved in Theme Options > Analytics & code
require_once get_theme_file_path( 'inc/google-analytics.php' );

// 18. jQuery waits until the page is drawn, except on pages that need it sooner
require_once get_theme_file_path( 'inc/defer-jquery.php' );

// 19. Store details: footer, contact, promises and payment names; the Theme Options cards in wp-admin.
// After 12 and 15: it uses their icons and egnitech_one_featured_review_line().
require_once get_theme_file_path( 'inc/store-details.php' );
if ( is_admin() ) {
	require_once get_theme_file_path( 'inc/store-details-admin.php' );
}

// The footer's and the header's menu. After the page cache purger (its hooks) and store details (its columns).
require_once get_theme_file_path( 'inc/menus.php' );

// 20. Shop and product category pages, and the check that keeps moving pictures out of them
require_once get_theme_file_path( 'inc/still-image.php' );
require_once get_theme_file_path( 'inc/woocommerce-shop.php' );

// The homepage for a shop with a small range: its slides, and the blocks that fill themselves from the shop.
// After the shop page: it uses its products, pictures and prices.
require_once get_theme_file_path( 'inc/shop-home.php' );

// 21. New JPEG and PNG uploads are saved as WebP; the Theme Options card in wp-admin.
// After 20: it uses egnitech_one_is_animated_file().
require_once get_theme_file_path( 'inc/webp-uploads.php' );
if ( is_admin() ) {
	require_once get_theme_file_path( 'inc/webp-uploads-admin.php' );
}

// 22. The order status "Returned (RTO)", for a parcel that came back undelivered
require_once get_theme_file_path( 'inc/woocommerce-rto-status.php' );

// 23. Visitor journeys: the ads and pages behind each order, recorded in the site's own database; the
// Theme Options card, the report and the order's box in wp-admin. After 22: it uses its status.
require_once get_theme_file_path( 'inc/journeys/setup.php' );
require_once get_theme_file_path( 'inc/journeys/sources.php' );
require_once get_theme_file_path( 'inc/journeys/recorder.php' );
require_once get_theme_file_path( 'inc/journeys/orders.php' );
if ( is_admin() ) {
	require_once get_theme_file_path( 'inc/journeys/settings-card.php' );
	require_once get_theme_file_path( 'inc/journeys/report-data.php' );
	require_once get_theme_file_path( 'inc/journeys/journey-view.php' );
	require_once get_theme_file_path( 'inc/journeys/report.php' );
	require_once get_theme_file_path( 'inc/journeys/report-people.php' );
}

// 24. The Contact Us page and its messages: the table and who may read it, the form's receiver, the page's
// shortcodes; the Theme Options card and the messages page in wp-admin. After 10 and 19: it uses their
// check and their details.
require_once get_theme_file_path( 'inc/contact/messages.php' );
require_once get_theme_file_path( 'inc/contact/receiver.php' );
require_once get_theme_file_path( 'inc/contact/page.php' );
if ( is_admin() ) {
	require_once get_theme_file_path( 'inc/contact/settings-card.php' );
	require_once get_theme_file_path( 'inc/contact/messages-page.php' );
	require_once get_theme_file_path( 'inc/contact/privacy.php' );
}

// 25. Order emails: the switch in Theme Options, and the "Shipped" status that comes with it. With the switch
// on, the theme sends the shop's emails in place of WooCommerce. After 18 to 22: it uses their contact
// details, product pictures and the "Returned" status.
require_once get_theme_file_path( 'inc/order-emails/setup.php' );
require_once get_theme_file_path( 'inc/order-emails/shipped.php' );
if ( is_admin() ) {
	require_once get_theme_file_path( 'inc/order-emails/settings-card.php' );
}
if ( egnitech_one_order_emails_are_on() ) {
	require_once get_theme_file_path( 'inc/order-emails/catalog.php' );
	require_once get_theme_file_path( 'inc/order-emails/journey.php' );
	require_once get_theme_file_path( 'inc/order-emails/words.php' );
	require_once get_theme_file_path( 'inc/order-emails/look.php' );
	require_once get_theme_file_path( 'inc/order-emails/pictures.php' );
	require_once get_theme_file_path( 'inc/order-emails/parts.php' );
	require_once get_theme_file_path( 'inc/order-emails/parts-order.php' );
	require_once get_theme_file_path( 'inc/order-emails/message.php' );
	require_once get_theme_file_path( 'inc/order-emails/engine.php' );
	require_once get_theme_file_path( 'inc/order-emails/takeover.php' );
	require_once get_theme_file_path( 'inc/order-emails/dress.php' );
	if ( is_admin() ) {
		require_once get_theme_file_path( 'inc/order-emails/order-box.php' );
		require_once get_theme_file_path( 'inc/order-emails/sample.php' );
		require_once get_theme_file_path( 'inc/order-emails/save.php' );
		require_once get_theme_file_path( 'inc/order-emails/page.php' );
		require_once get_theme_file_path( 'inc/order-emails/editor.php' );
		require_once get_theme_file_path( 'inc/order-emails/design.php' );
	}
}
