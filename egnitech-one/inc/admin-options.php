<?php
declare(strict_types=1);

/**
 * Theme Options settings: registering them and cleaning what is saved. The page itself is in
 * inc/theme-options/.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/theme-options/menu.php';
require_once __DIR__ . '/theme-options/icons.php';
require_once __DIR__ . '/theme-options/fields.php';
require_once __DIR__ . '/theme-options/sections-design.php';
require_once __DIR__ . '/theme-options/sections-shop.php';
require_once __DIR__ . '/theme-options/sections-tools.php';
require_once __DIR__ . '/theme-options/page-cache-card.php';
require_once __DIR__ . '/theme-options/snippets.php';
require_once __DIR__ . '/theme-options/overview.php';
require_once __DIR__ . '/theme-options/features.php';
require_once __DIR__ . '/theme-options/page.php';

/**
 * Register all theme option settings.
 */
function egnitech_one_register_settings(): void {

/* ----- Header ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_sticky_header', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_header_padding_desktop_top', [
'type'              => 'number',
'default'           => 8,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_header_padding_desktop_bottom', [
'type'              => 'number',
'default'           => 8,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_header_padding_mobile_top', [
'type'              => 'number',
'default'           => 4,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_header_padding_mobile_bottom', [
'type'              => 'number',
'default'           => 4,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_dark_logo_url', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'esc_url_raw',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_light_logo_id', [
'type'              => 'integer',
'default'           => 0,
'sanitize_callback' => 'egnitech_one_sanitize_light_logo',
] );

// The favicon is WordPress's own Site Icon (Settings > General), so there is one value and no copy of it. This form may
// save it too. It is not registered again here: that can hide it from the Site Editor.
add_filter( 'allowed_options', fn( array $allowed ): array => add_allowed_options( [ 'egnitech_one_options' => [ 'site_icon' ] ], $allowed ) );

/* ----- General ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_scroll_to_top', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_content_width', [
'type'              => 'number',
'default'           => 900,
'sanitize_callback' => 'egnitech_one_sanitize_content_width',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_wide_width', [
'type'              => 'number',
'default'           => 1280,
'sanitize_callback' => 'egnitech_one_sanitize_wide_width',
] );

/* ----- Fonts ----- */
// Saved in Global Styles, never here: inc/font-manager.php.
register_setting( 'egnitech_one_options', 'egnitech_one_fonts', [
'type'              => 'array',
'default'           => [],
'sanitize_callback' => 'egnitech_one_save_type',
] );
// The choices are in inc/helpers.php, the reader in inc/enqueue-assets.php.
register_setting( 'egnitech_one_options', 'egnitech_one_text_size', [
'type'              => 'string',
'default'           => 'normal',
'sanitize_callback' => static fn( mixed $input ): string => is_string( $input ) && isset( EGNITECH_ONE_TEXT_SIZES[ $input ] ) ? $input : 'normal',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_word_gap', [
'type'              => 'string',
'default'           => 'auto',
'sanitize_callback' => static fn( mixed $input ): string => is_string( $input ) && isset( EGNITECH_ONE_WORD_GAPS[ $input ] ) ? $input : 'auto',
] );

/* ----- Footer ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_footer_copyright', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'wp_kses_post',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_footer_credits', [
'type'              => 'string',
'default'           => 'Built by <a href="https://egnitech.com" rel="nofollow">EgniTech</a>',
'sanitize_callback' => 'wp_kses_post',
] );

// The menus of the header and the footer: readers in inc/menus.php.
foreach ( [ EGNITECH_ONE_HEADER_MENU_OPTION, EGNITECH_ONE_FOOTER_MENU_OPTION ] as $menu_option ) {
register_setting( 'egnitech_one_options', $menu_option, [
'type'              => 'integer',
'default'           => 0,
'sanitize_callback' => 'absint',
] );
}

// Store details: sanitizer in inc/store-details.php, the cards in inc/store-details-admin.php.
register_setting( 'egnitech_one_options', EGNITECH_ONE_STORE_DETAILS_OPTION, [
'type'              => 'array',
'default'           => [],
'sanitize_callback' => 'egnitech_one_sanitize_store_details',
] );

// Who may read contact messages: sanitizer in inc/contact/messages.php, the card in inc/contact/settings-card.php.
register_setting( 'egnitech_one_options', EGNITECH_ONE_MESSAGE_ROLES_OPTION, [
'type'              => 'array',
'default'           => [],
'sanitize_callback' => 'egnitech_one_sanitize_message_roles',
] );
// Who gets them by email: in the same two files.
register_setting( 'egnitech_one_options', EGNITECH_ONE_MESSAGE_EMAILS_OPTION, [
'type'              => 'array',
'default'           => [],
'sanitize_callback' => 'egnitech_one_sanitize_message_emails',
] );


/* ----- Blog ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_blog_layout', [
'type'              => 'string',
'default'           => 'list',
'sanitize_callback' => 'egnitech_one_sanitize_blog_layout',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_sidebar_position', [
'type'              => 'string',
'default'           => 'none',
'sanitize_callback' => 'egnitech_one_sanitize_sidebar_position',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_meta_author', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_meta_date', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_meta_categories', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_meta_tags', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

/* ----- Header: Logo Width ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_logo_width_desktop', [
'type'              => 'number',
'default'           => 0,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_logo_width_mobile', [
'type'              => 'number',
'default'           => 0,
'sanitize_callback' => 'absint',
] );

/* ----- General: Phase 3 ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_dark_mode_enabled', [
'type'              => 'string',
'default'           => 'no',
'sanitize_callback' => 'sanitize_text_field',
] );

// Registered only while dark mode is on, which is also when its field is printed (see the WooCommerce note below).
if ( egnitech_one_is_dark_mode_enabled() ) {
register_setting( 'egnitech_one_options', 'egnitech_one_dark_mode_default', [
'type'              => 'string',
'default'           => 'system',
'sanitize_callback' => 'egnitech_one_sanitize_dark_mode_default',
] );
}

register_setting( 'egnitech_one_options', 'egnitech_one_reading_progress', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_reading_progress_height', [
'type'              => 'number',
'default'           => 2,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_breadcrumbs', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'sanitize_text_field',
] );

// Readers in inc/webp-uploads.php, the card in inc/webp-uploads-admin.php.
register_setting( 'egnitech_one_options', 'egnitech_one_webp_uploads', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_webp_quality', [
'type'              => 'integer',
'default'           => EGNITECH_ONE_WEBP_QUALITY,
'sanitize_callback' => 'egnitech_one_sanitize_webp_quality',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_image_engine', [
'type'              => 'string',
'default'           => 'auto',
'sanitize_callback' => 'egnitech_one_sanitize_image_engine',
] );

/* ----- Advanced ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_custom_scripts', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'egnitech_one_sanitize_scripts',
] );
// Sanitizer and front-end reader in inc/google-analytics.php.
register_setting( 'egnitech_one_options', 'egnitech_one_ga4_measurement_id', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'egnitech_one_sanitize_ga4_measurement_id',
] );
// The Google tag picker, Tag Manager ID and load types; sanitizers also in inc/google-analytics.php.
register_setting( 'egnitech_one_options', 'egnitech_one_google_tags', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'egnitech_one_sanitize_google_tags_choice',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_ga4_load_type', [
'type'              => 'string',
'default'           => 'normal',
'sanitize_callback' => 'egnitech_one_sanitize_google_tag_load_type',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_gtm_container_id', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'egnitech_one_sanitize_gtm_container_id',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_gtm_load_type', [
'type'              => 'string',
'default'           => 'normal',
'sanitize_callback' => 'egnitech_one_sanitize_google_tag_load_type',
] );

/* ----- Integrations ----- */
register_setting(
	'egnitech_one_options',
	'egnitech_one_turnstile_enabled',
	array(
		'type'              => 'string',
		'default'           => 'no',
		'sanitize_callback' => 'sanitize_text_field',
	)
);

register_setting(
	'egnitech_one_options',
	'egnitech_one_turnstile_site_key',
	array(
		'type'              => 'string',
		'default'           => '',
		'sanitize_callback' => 'sanitize_text_field',
	)
);

register_setting(
	'egnitech_one_options',
	'egnitech_one_turnstile_secret_key',
	array(
		'type'              => 'string',
		'default'           => '',
		'sanitize_callback' => static fn( mixed $input ): string => egnitech_one_sanitize_secret( $input, 'egnitech_one_turnstile_secret_key' ),
	)
);

/* ----- SMTP Settings ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_smtp_enabled', [
'type'              => 'string',
'default'           => 'no',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_host', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_port', [
'type'              => 'number',
'default'           => 587,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_encryption', [
'type'              => 'string',
'default'           => 'tls',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_auth', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_username', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_password', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => static fn( mixed $input ): string => egnitech_one_sanitize_secret( $input, 'egnitech_one_smtp_password' ),
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_from_email', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'sanitize_email',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_from_name', [
'type'              => 'string',
'default'           => get_bloginfo( 'name' ),
'sanitize_callback' => 'sanitize_text_field',
] );

/* ----- WooCommerce ----- */
// Registered only while WooCommerce is active, which is also when their tab is printed:
// options.php blanks every registered setting whose field the form did not send.
if ( class_exists( 'WooCommerce' ) ) {
// Order emails: the code is in inc/order-emails/. The journey and the design are saved by their own page.
register_setting( 'egnitech_one_options', EGNITECH_ONE_ORDER_EMAILS_OPTION, [
	'type'              => 'string',
	'default'           => '',
	'sanitize_callback' => 'sanitize_text_field',
] );
// Visitor journeys: the code is in inc/journeys/, the card in inc/journeys/settings-card.php.
register_setting( 'egnitech_one_options', EGNITECH_ONE_JOURNEYS_OPTION, [
	'type'              => 'string',
	'default'           => '',
	'sanitize_callback' => 'sanitize_text_field',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_AD_PLATFORMS_OPTION, [
	'type'              => 'array',
	'default'           => [],
	'sanitize_callback' => 'egnitech_one_sanitize_ad_platforms',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_SHOP_HEADING_OPTION, [
	'type'              => 'string',
	'default'           => '',
	'sanitize_callback' => 'egnitech_one_sanitize_shop_heading',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_CART_DISCOUNT_NOTE_OPTION, [
	'type'              => 'string',
	'default'           => '',
	'sanitize_callback' => 'egnitech_one_sanitize_cart_discount_note',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_gallery_zoom', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_gallery_lightbox', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_gallery_lightbox_icon', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_gallery_layout', [
'type'              => 'string',
'default'           => 'custom',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_gallery_thumbnail_style', [
'type'              => 'string',
'default'           => 'bottom-carousel',
'sanitize_callback' => 'sanitize_text_field',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_add_to_cart_button', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_buy_now', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'sanitize_text_field',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_buy_now_behaviour', [
'type'              => 'string',
'default'           => 'checkout',
'sanitize_callback' => 'egnitech_one_sanitize_buy_now_behaviour',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_TRUST_BADGE_STYLE_OPTION, [
'type'              => 'string',
'default'           => EGNITECH_ONE_TRUST_BADGE_STYLE,
'sanitize_callback' => 'egnitech_one_sanitize_trust_badge_style',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_related_products', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );
// The choices are in inc/helpers.php, the reader in inc/enqueue-assets.php.
foreach ( [ 'egnitech_one_woocommerce_title_size', 'egnitech_one_woocommerce_price_size' ] as $size_option ) {
register_setting( 'egnitech_one_options', $size_option, [
'type'              => 'string',
'default'           => 'normal',
'sanitize_callback' => static fn( mixed $input ): string => is_string( $input ) && isset( EGNITECH_ONE_PRODUCT_SIZES[ $input ] ) ? $input : 'normal',
] );
}

// Featured reviews: sanitizers and defaults in inc/woocommerce-featured-reviews.php, the card in
// inc/woocommerce-featured-reviews-admin.php.
register_setting( 'egnitech_one_options', EGNITECH_ONE_FEATURED_REVIEWS_HEADING_OPTION, [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews_heading',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP_OPTION, [
'type'              => 'string',
'default'           => EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP,
'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews_desktop',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_FEATURED_REVIEWS_MOBILE_OPTION, [
'type'              => 'string',
'default'           => EGNITECH_ONE_FEATURED_REVIEWS_MOBILE,
'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews_mobile',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_FEATURED_REVIEWS_AUTOSLIDE_OPTION, [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews_autoslide',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_FEATURED_REVIEWS_INTERVAL_OPTION, [
'type'              => 'integer',
'default'           => EGNITECH_ONE_FEATURED_REVIEWS_INTERVAL,
'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews_interval',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_FEATURED_REVIEWS_OPTION, [
'type'              => 'array',
'default'           => [],
'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews',
] );
// Product stories: sanitizer and default in inc/woocommerce-product-stories.php, the card in
// inc/woocommerce-product-stories-admin.php.
register_setting( 'egnitech_one_options', EGNITECH_ONE_PRODUCT_STORIES_DESKTOP_OPTION, [
'type'              => 'string',
'default'           => EGNITECH_ONE_PRODUCT_STORIES_PLACEMENT,
'sanitize_callback' => 'egnitech_one_sanitize_site_product_story_placement',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_PRODUCT_STORIES_MOBILE_OPTION, [
'type'              => 'string',
'default'           => EGNITECH_ONE_PRODUCT_STORIES_PLACEMENT,
'sanitize_callback' => 'egnitech_one_sanitize_site_product_story_placement',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_PRODUCT_STORIES_OPTION, [
'type'              => 'array',
'default'           => [],
'sanitize_callback' => 'egnitech_one_sanitize_site_product_stories',
] );
}

/* ----- FastCGI Cache ----- */
// Registered only on nginx, which is also when their tab is printed.
if ( egnitech_one_is_nginx() ) {
register_setting( 'egnitech_one_options', 'egnitech_one_fastcgi_cache_enabled', [
'type'              => 'string',
'default'           => 'no',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_fastcgi_purge_method', [
'type'              => 'string',
'default'           => 'filesystem',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_fastcgi_cache_path', [
'type'              => 'string',
'default'           => egnitech_one_get_default_cache_directory(),
'sanitize_callback' => 'sanitize_text_field',
] );
}

}
add_action( 'admin_init', 'egnitech_one_register_settings' );

/* ----- Sanitize callbacks ----- */

/**
 * Sanitize scripts — only users with the unfiltered_html capability may change them.
 * Anyone else keeps what is saved: the form rewrites every setting on each save, so an
 * empty string here would delete every snippet whenever such a user saved any tab.
 */
function egnitech_one_sanitize_scripts( mixed $input ): string {
	if ( ! current_user_can( 'unfiltered_html' ) ) {
		return (string) get_option( 'egnitech_one_custom_scripts', '' );
	}
	return is_string( $input ) ? $input : '';
}

/**
 * Sanitize a stored secret (SMTP password, Turnstile secret key).
 * The form never prints the saved value, so an empty field means "keep what is saved".
 * A new value keeps every character typed (any character is valid in a password) and is
 * encrypted where the site can encrypt (inc/secrets.php). A value saved as typed before
 * encryption existed is encrypted on the next save.
 */
function egnitech_one_sanitize_secret( mixed $input, string $option ): string {
if ( ! is_string( $input ) || '' === $input ) {
$stored = (string) get_option( $option, '' );
// A value the current key cannot open is kept as it is: putting the old salts back recovers it.
return null === egnitech_one_read_secret( $option ) ? $stored : egnitech_one_encrypt_secret( $stored );
}
return egnitech_one_encrypt_secret( $input );
}

/**
 * Placeholder for a secret field: whether a value is saved, or that it must be entered again.
 */
function egnitech_one_secret_field_placeholder( string $option ): string {
$plain = egnitech_one_read_secret( $option );
if ( null === $plain ) {
return __( 'Can no longer be read. Enter it again.', 'egnitech-one' );
}
return '' !== $plain ? __( 'Saved. Leave blank to keep it.', 'egnitech-one' ) : '';
}

/**
 * Sanitize dark mode default option.
 */
function egnitech_one_sanitize_dark_mode_default( mixed $input ): string {
$valid = array( 'system', 'light', 'dark' );
return in_array( $input, $valid, true ) ? (string) $input : 'system';
}

/**
 * Sanitize blog layout option.
 */
function egnitech_one_sanitize_blog_layout( mixed $input ): string {
$valid = array( 'list', 'grid-2', 'grid-3' );
return in_array( $input, $valid, true ) ? (string) $input : 'list';
}

/**
 * Sanitize sidebar position option.
 */
function egnitech_one_sanitize_sidebar_position( mixed $input ): string {
$valid = array( 'none', 'left', 'right' );
return in_array( $input, $valid, true ) ? (string) $input : 'none';
}

/**
 * Sanitize the Buy Now behaviour option.
 */
function egnitech_one_sanitize_buy_now_behaviour( mixed $input ): string {
$valid = array( 'checkout', 'cart' );
return in_array( $input, $valid, true ) ? (string) $input : 'checkout';
}

/**
 * Sanitize the trust badge style option.
 */
function egnitech_one_sanitize_trust_badge_style( mixed $input ): string {
return is_string( $input ) && isset( egnitech_one_trust_badge_styles()[ $input ] ) ? $input : EGNITECH_ONE_TRUST_BADGE_STYLE;
}

/**
 * Sanitize content width and sync to Global Styles.
 */
function egnitech_one_sanitize_content_width( mixed $input ): int {
$value = absint( $input );
if ( $value < 320 ) {
$value = 320;
}
if ( $value > 2560 ) {
$value = 2560;
}
egnitech_one_sync_layout_to_global_styles( 'contentSize', $value . 'px' );
return $value;
}

/**
 * Sanitize wide width and sync to Global Styles.
 */
function egnitech_one_sanitize_wide_width( mixed $input ): int {
$value = absint( $input );
if ( $value < 320 ) {
$value = 320;
}
if ( $value > 2560 ) {
$value = 2560;
}
egnitech_one_sync_layout_to_global_styles( 'wideSize', $value . 'px' );
return $value;
}

/**
 * Sanitize light logo and sync it to custom_logo theme mod.
 *
 * @param mixed $input The input attachment ID.
 * @return int The sanitized ID.
 */
function egnitech_one_sanitize_light_logo( mixed $input ): int {
	$value = absint( $input );
	set_theme_mod( 'custom_logo', $value );
	return $value;
}

/**
 * Sync a layout property to the wp_global_styles post so the
 * Site Editor stays in sync with Theme Options.
 */
function egnitech_one_sync_layout_to_global_styles( string $property, string $value ): void {
$global_styles_id = egnitech_one_get_global_styles_post_id();
if ( ! $global_styles_id ) {
return;
}

$post = get_post( $global_styles_id );
if ( ! $post ) {
return;
}

$content = json_decode( $post->post_content, true );
if ( ! is_array( $content ) ) {
$content = array( 'version' => 3, 'isGlobalStylesUserThemeJSON' => true );
}

if ( ! isset( $content['settings'] ) ) {
$content['settings'] = array();
}
if ( ! isset( $content['settings']['layout'] ) ) {
$content['settings']['layout'] = array();
}

$content['settings']['layout'][ $property ] = $value;

// wp_update_post() strips slashes, so the JSON is slashed first or its escapes (\", \n) are lost.
wp_update_post( array(
'ID'           => $global_styles_id,
'post_content' => wp_slash( wp_json_encode( $content ) ),
) );
}

/**
 * Get the wp_global_styles post ID for the active theme.
 */
function egnitech_one_get_global_styles_post_id(): int {
$query = new WP_Query( array(
'post_type'      => 'wp_global_styles',
'post_status'    => array( 'publish', 'draft' ),
'posts_per_page' => 1,
'no_found_rows'  => true,
'tax_query'      => array(
array(
'taxonomy' => 'wp_theme',
'field'    => 'name',
'terms'    => get_stylesheet(),
),
),
) );

if ( $query->have_posts() ) {
return (int) $query->posts[0]->ID;
}

return 0;
}

/**
 * Read current layout sizes from Global Styles (merged with theme.json).
 */
function egnitech_one_get_layout_settings(): array {
$layout = wp_get_global_settings( array( 'layout' ) );
return array(
'contentSize' => isset( $layout['contentSize'] ) ? intval( $layout['contentSize'] ) : 900,
'wideSize'    => isset( $layout['wideSize'] ) ? intval( $layout['wideSize'] ) : 1280,
);
}
