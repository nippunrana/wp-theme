<?php
declare(strict_types=1);

/**
 * Order emails: keeping WooCommerce's own emails back, so that nobody gets the same news twice.
 *
 * WooCommerce asks each of its emails whether it is switched on just before sending. The answer comes from
 * the journey here, and WooCommerce's saved settings stay as they are: with the theme's emails switched
 * off, WooCommerce sends again as before.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answer for every WooCommerce email the journey takes the place of. Before all others, so that WooCommerce's
 * own switch does not count, and after them.
 */
function egnitech_one_take_over_emails(): void {
	foreach ( egnitech_one_standard_emails() as $email ) {
		foreach ( $email['wc'] as $wc_id ) {
			add_filter( 'woocommerce_email_enabled_' . $wc_id, '__return_true', PHP_INT_MIN );
			add_filter( 'woocommerce_email_enabled_' . $wc_id, 'egnitech_one_may_wc_send', PHP_INT_MAX );
		}
	}
	foreach ( array( 'low_stock', 'no_stock', 'backorder' ) as $kind ) {
		add_filter( "woocommerce_should_send_{$kind}_notification", 'egnitech_one_may_wc_report_stock' );
	}
}
add_action( 'init', 'egnitech_one_take_over_emails' );

/**
 * Whether WooCommerce may send one of its emails: never the ones engine.php sends, unless somebody chose
 * to send it by hand. The others as the journey says; dress.php gives those the theme's design.
 *
 * @param mixed $enabled What other plugins say. One that holds an email back is right in every case.
 */
function egnitech_one_may_wc_send( mixed $enabled ): bool {
	$wc_id = substr( (string) current_filter(), strlen( 'woocommerce_email_enabled_' ) );
	foreach ( egnitech_one_email_journey() as $email ) {
		if ( in_array( $wc_id, $email['wc'], true ) ) {
			$by_hand = egnitech_one_sent_by_hand();
			$chosen  = is_string( $by_hand ) && str_starts_with( $wc_id, $by_hand );
			return $enabled && ( $chosen || ( 'woocommerce' === $email['sent'] && egnitech_one_email_is_on( $email ) ) );
		}
	}
	return (bool) $enabled;
}

/**
 * What somebody is sending from an order by hand right now: the start of the ids WooCommerce may send, or
 * false when nobody is.
 *
 * @param string|false|null $now Remember this answer.
 */
function egnitech_one_sent_by_hand( string|false|null $now = null ): string|false {
	static $by_hand = false;
	$by_hand = $now ?? $by_hand;
	return $by_hand;
}

/**
 * WooCommerce says before and after it sends an email by hand, and which one.
 */
function egnitech_one_note_sending_by_hand( mixed $order, mixed $wc_id = '' ): void {
	egnitech_one_sent_by_hand( 'woocommerce_before_resend_order_emails' === current_action() ? (string) $wc_id : false );
}
add_action( 'woocommerce_before_resend_order_emails', 'egnitech_one_note_sending_by_hand', 10, 2 );
add_action( 'woocommerce_after_resend_order_email', 'egnitech_one_note_sending_by_hand', 10, 2 );

/**
 * It does not say so when an app asks for the email, but repeats the moment the email belongs to. The
 * shop's own email hangs on the same moment, and nobody asked for that one.
 *
 * @param mixed $response Handed on as it is.
 */
function egnitech_one_note_sending_by_app( mixed $response, mixed $handler, WP_REST_Request $request ): mixed {
	if ( preg_match( '~^/wc/v\d+/orders/\d+/actions/send_email$~', $request->get_route() ) ) {
		egnitech_one_sent_by_hand( 'rest_request_before_callbacks' === current_filter() ? 'customer_' : false );
	}
	return $response;
}
add_filter( 'rest_request_before_callbacks', 'egnitech_one_note_sending_by_app', 10, 3 );
add_filter( 'rest_request_after_callbacks', 'egnitech_one_note_sending_by_app', 10, 3 );

/**
 * Stock notices follow the journey's switch besides WooCommerce's own settings for them.
 */
function egnitech_one_may_wc_report_stock( mixed $send ): bool {
	return $send && egnitech_one_email_is_on( egnitech_one_email_journey()['stock'] );
}

/**
 * Say on WooCommerce's own email settings that they rest, and where the emails are now.
 */
function egnitech_one_explain_on_wc_settings(): void {
	$screen = get_current_screen();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only which tab is open.
	if ( ! $screen || 'woocommerce_page_wc-settings' !== $screen->id || 'email' !== ( $_GET['tab'] ?? '' ) ) {
		return;
	}
	wp_admin_notice(
		sprintf(
			/* translators: %s: link to the Order emails page. */
			esc_html__( 'Your theme sends the shop\'s emails in place of WooCommerce, so what you switch on or off here has no effect on them. Choose and change them on the %s page. Still set here are the sender\'s name, the shop\'s own addresses, copies (Cc and Bcc), and whether you hear of orders that were cancelled because nobody paid in time.', 'egnitech-one' ),
			'<a href="' . esc_url( egnitech_one_emails_url() ) . '">' . esc_html__( 'Order emails', 'egnitech-one' ) . '</a>'
		),
		array( 'type' => 'info' )
	);
}
add_action( 'admin_notices', 'egnitech_one_explain_on_wc_settings' );
