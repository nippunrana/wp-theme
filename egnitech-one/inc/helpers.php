<?php
declare(strict_types=1);

/**
 * Shared utility functions and helpers.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The text sizes in Theme Options, in per cent of the browser's own. Nearly every size in the theme and
 * in theme.json is in rem, so they all follow.
 */
const EGNITECH_ONE_TEXT_SIZES = array(
	'small'   => 94,
	'normal'  => 100,
	'large'   => 108,
	'x-large' => 116,
);

/** The sizes of the product title and the price in Theme Options, as a factor of their normal size. */
const EGNITECH_ONE_PRODUCT_SIZES = array(
	'small'   => 0.85,
	'normal'  => 1,
	'large'   => 1.2,
	'x-large' => 1.4,
);

/** The gaps between words in Theme Options, added to the font's own. "auto" suits the font. */
const EGNITECH_ONE_WORD_GAPS = array(
	'auto'   => '',
	'normal' => '0em',
	'wide'   => '0.06em',
	'wider'  => '0.12em',
);

/** Fonts whose own gaps between words are tight, and what "auto" adds to them. */
const EGNITECH_ONE_FONT_WORD_GAPS = array( 'plus-jakarta-sans' => '0.06em' );

/**
 * Get a theme option with an optional default value.
 *
 * @param string $option  Option name.
 * @param mixed  $default Default value.
 * @return mixed          Option value.
 */
if ( ! function_exists( 'egnitech_one_get_option' ) ) {
	function egnitech_one_get_option( string $option, mixed $default = '' ): mixed {
		return get_option( $option, $default );
	}
}

/**
 * Version string for a theme stylesheet or script: the file's modification time.
 * Its address then changes whenever the file does, so no browser keeps a stale copy.
 *
 * @param string $file Absolute path of the file the address points at.
 * @return string      Modification time, or the theme version if the file is missing.
 */
if ( ! function_exists( 'egnitech_one_asset_version' ) ) {
	function egnitech_one_asset_version( string $file ): string {
		return is_file( $file ) ? (string) filemtime( $file ) : (string) wp_get_theme()->get( 'Version' );
	}
}

/**
 * Get the footer copyright text from theme options, with {year} and {site_name} filled in.
 * An empty setting gives the default line, as the Theme Options screen says it does.
 *
 * @return string Copyright text.
 */
if ( ! function_exists( 'egnitech_one_get_footer_copyright' ) ) {
	function egnitech_one_get_footer_copyright(): string {
		$text = (string) egnitech_one_get_option( 'egnitech_one_footer_copyright', '' );
		if ( '' === trim( $text ) ) {
			/* translators: {year} and {site_name} are placeholders: keep them exactly as written. */
			$text = __( '© {year} {site_name} · All rights reserved', 'egnitech-one' );
		}

		return str_replace(
			array( '{year}', '{site_name}' ),
			array( (string) wp_date( 'Y' ), get_bloginfo( 'name', 'display' ) ),
			$text
		);
	}
}

/**
 * Get the footer credits text from theme options.
 *
 * @return string Credits HTML/text.
 */
if ( ! function_exists( 'egnitech_one_get_footer_credits' ) ) {
	function egnitech_one_get_footer_credits(): string {
		return (string) egnitech_one_get_option(
			'egnitech_one_footer_credits',
			'Built by <a href="https://egnitech.com" rel="nofollow">EgniTech</a>'
		);
	}
}

/**
 * Check if native dark/light mode is enabled.
 * Off (light only) until the "Dark Mode" switch in Theme Options is turned on and saved.
 *
 * @return bool True if dark mode is enabled, false otherwise.
 */
if ( ! function_exists( 'egnitech_one_is_dark_mode_enabled' ) ) {
	function egnitech_one_is_dark_mode_enabled(): bool {
		return 'yes' === egnitech_one_get_option( 'egnitech_one_dark_mode_enabled', 'no' );
	}
}

/**
 * Get the Cloudflare Turnstile settings.
 * "enabled" is true only when the switch is on and both keys are saved, so a half-filled
 * card never blocks a form. A secret the site can no longer decrypt counts as missing, so
 * changed salts switch Turnstile off instead of refusing every login (inc/secrets.php).
 * The secret key is left out on purpose: only egnitech_one_turnstile_verify() uses it,
 * and it must never reach the browser.
 *
 * @return array{enabled: bool, site_key: string} The Turnstile settings.
 */
if ( ! function_exists( 'egnitech_one_get_turnstile_settings' ) ) {
	function egnitech_one_get_turnstile_settings(): array {
		$site_key = (string) egnitech_one_get_option( 'egnitech_one_turnstile_site_key', '' );

		return array(
			'enabled'  => 'yes' === egnitech_one_get_option( 'egnitech_one_turnstile_enabled', 'no' )
				&& '' !== $site_key
				&& '' !== (string) egnitech_one_read_secret( 'egnitech_one_turnstile_secret_key' ),
			'site_key' => $site_key,
		);
	}
}

/**
 * Fetch every setting a front-end page reads with one database query.
 * A setting that was never saved has no database row, and WordPress would otherwise
 * look for each of those with a query of its own on every page not served from cache.
 *
 * @return void
 */
if ( ! function_exists( 'egnitech_one_prime_options' ) ) {
	function egnitech_one_prime_options(): void {
		wp_prime_option_caches(
			array(
				'egnitech_one_sticky_header',
				'egnitech_one_header_padding_desktop_top',
				'egnitech_one_header_padding_desktop_bottom',
				'egnitech_one_header_padding_mobile_top',
				'egnitech_one_header_padding_mobile_bottom',
				'egnitech_one_logo_width_desktop',
				'egnitech_one_logo_width_mobile',
				'egnitech_one_text_size',
				'egnitech_one_word_gap',
				'egnitech_one_dark_logo_url',
				'egnitech_one_scroll_to_top',
				'egnitech_one_reading_progress',
				'egnitech_one_reading_progress_height',
				'egnitech_one_breadcrumbs',
				'egnitech_one_dark_mode_enabled',
				'egnitech_one_dark_mode_default',
				'egnitech_one_footer_copyright',
				'egnitech_one_footer_credits',
				'egnitech_one_store_details',
				'egnitech_one_header_menu',
				'egnitech_one_footer_menu',
				'egnitech_one_blog_layout',
				'egnitech_one_sidebar_position',
				'egnitech_one_meta_author',
				'egnitech_one_meta_date',
				'egnitech_one_meta_categories',
				'egnitech_one_meta_tags',
				'egnitech_one_custom_scripts',
				'egnitech_one_ga4_measurement_id',
				'egnitech_one_google_tags',
				'egnitech_one_ga4_load_type',
				'egnitech_one_gtm_container_id',
				'egnitech_one_gtm_load_type',
				'egnitech_one_journeys',
				'egnitech_one_journeys_db',
				'egnitech_one_woocommerce_shop_heading',
				'egnitech_one_woocommerce_cart_discount_note',
				'egnitech_one_woocommerce_gallery_layout',
				'egnitech_one_woocommerce_gallery_zoom',
				'egnitech_one_woocommerce_gallery_lightbox',
				'egnitech_one_woocommerce_gallery_lightbox_icon',
				'egnitech_one_woocommerce_gallery_thumbnail_style',
				'egnitech_one_woocommerce_add_to_cart_button',
				'egnitech_one_woocommerce_buy_now',
				'egnitech_one_woocommerce_buy_now_behaviour',
				'egnitech_one_woocommerce_trust_badge_style',
				'egnitech_one_woocommerce_title_size',
				'egnitech_one_woocommerce_price_size',
				'egnitech_one_woocommerce_related_products',
				'egnitech_one_woocommerce_featured_reviews',
				'egnitech_one_woocommerce_featured_reviews_heading',
				'egnitech_one_woocommerce_featured_reviews_desktop',
				'egnitech_one_woocommerce_featured_reviews_mobile',
				'egnitech_one_woocommerce_featured_reviews_autoslide',
				'egnitech_one_woocommerce_featured_reviews_interval',
				'egnitech_one_woocommerce_product_stories',
				'egnitech_one_woocommerce_product_stories_desktop',
				'egnitech_one_woocommerce_product_stories_mobile',
				'egnitech_one_turnstile_enabled',
				'egnitech_one_turnstile_site_key',
				'egnitech_one_turnstile_secret_key',
			)
		);
	}
}
// Page views only: on REST, AJAX and admin requests this would add a query, not save any.
add_action( 'template_redirect', 'egnitech_one_prime_options', 0 );
