<?php
declare(strict_types=1);

/**
 * jQuery waits: it is fetched while the page is drawn instead of holding the page back, except on a page that
 * needs it sooner (docs/built-systems/assets-and-versioning.md).
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Let jQuery wait. Waiting scripts still run in page order, so jQuery comes before the scripts that declare it,
 * and WordPress itself keeps it blocking where one of those cannot wait (products with options).
 * Never on the cart, checkout and account pages, where payment plugins run, and never on a page that
 * egnitech_one_undefer_jquery() will not get to read.
 */
function egnitech_one_defer_jquery(): void {
	if ( ! did_action( 'wp_template_enhancement_output_buffer_started' ) || ! class_exists( 'WooCommerce' ) || is_cart() || is_checkout() || is_account_page() ) {
		return;
	}
	wp_script_add_data( 'jquery-core', 'strategy', 'defer' );
	wp_script_add_data( 'jquery-migrate', 'strategy', 'defer' );
}
add_action( 'wp_enqueue_scripts', 'egnitech_one_defer_jquery' );

/**
 * Put jQuery back to blocking on a finished page that may need it sooner in a way WordPress cannot see:
 * jQuery code printed into the page (Razorpay Magic Checkout's product page button, wc_enqueue_js()), or a
 * script from elsewhere that runs before a waiting jQuery would and may use it without declaring it.
 * An async script does not count: it runs whenever it arrives, so it cannot rely on jQuery anyway.
 */
function egnitech_one_undefer_jquery( string $html ): string {
	$needed_now  = str_contains( $html, 'jQuery' );
	$jquery_seen = false;
	$known       = '#/(wp-includes|plugins/woocommerce|themes/' . preg_quote( get_template(), '#' ) . ')/#';
	$page        = new WP_HTML_Tag_Processor( $html );
	while ( $page->next_tag( 'SCRIPT' ) ) {
		$src = $page->get_attribute( 'src' );
		if ( in_array( $page->get_attribute( 'id' ), array( 'jquery-core-js', 'jquery-migrate-js' ), true ) ) {
			$page->remove_attribute( 'defer' );
			$jquery_seen = true;
		} elseif ( is_string( $src ) && null === $page->get_attribute( 'async' ) && ! preg_match( $known, $src ) ) {
			$waits      = null !== $page->get_attribute( 'defer' ) || 'module' === $page->get_attribute( 'type' );
			$needed_now = $needed_now || ! $waits || ! $jquery_seen;
		}
	}
	return $needed_now ? $page->get_updated_html() : $html;
}
// Last, so that it reads the page as the visitor gets it.
add_filter( 'wp_template_enhancement_output_buffer', 'egnitech_one_undefer_jquery', PHP_INT_MAX );
