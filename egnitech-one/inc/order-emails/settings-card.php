<?php
declare(strict_types=1);

/**
 * Theme Options > Email delivery: the Order emails card. Its setting is registered in
 * inc/admin-options.php. The journey and the design have a page of their own (page.php).
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print the Order emails card.
 */
function egnitech_one_render_order_emails_card(): void {
	$help = esc_html__( 'Adds the page Order emails to this menu, where you see every design and decide which email goes out when, and the order status Shipped with a box for the tracking number. Switch it off, and WooCommerce sends its own emails again.', 'egnitech-one' );
	if ( egnitech_one_order_emails_are_on() ) {
		$help .= sprintf( ' <a href="%s">%s</a>', esc_url( egnitech_one_emails_url() ), esc_html__( 'Open Order emails', 'egnitech-one' ) );
	}

	egnitech_one_card_start( __( 'Order emails', 'egnitech-one' ), __( 'Emails with your logo, your colour, product photos and parcel tracking take the place of WooCommerce\'s own. WooCommerce\'s versions stay off, so nobody gets two.', 'egnitech-one' ) );
	egnitech_one_switch_setting(
		EGNITECH_ONE_ORDER_EMAILS_OPTION,
		array(
			'title' => __( 'Send order emails from the theme', 'egnitech-one' ),
			'help'  => $help,
			'words' => __( 'order emails woocommerce email design template journey shipped tracking confirmation review request', 'egnitech-one' ),
		)
	);
	egnitech_one_card_end();
}
