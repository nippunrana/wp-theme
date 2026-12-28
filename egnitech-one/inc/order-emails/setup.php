<?php
declare(strict_types=1);

/**
 * Order emails: the switch, the names of the settings and the address of the page in wp-admin.
 *
 * While the switch is on, the theme sends the shop's emails in place of WooCommerce.
 * Everything else in this folder but the "Shipped" status is loaded only then (functions.php).
 * Rules: docs/built-systems/order-emails.md.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const EGNITECH_ONE_ORDER_EMAILS_OPTION = 'egnitech_one_order_emails';

/** What the shop changed in the journey and in the design. Never registered: the Theme Options form would blank them. */
const EGNITECH_ONE_EMAIL_JOURNEY_OPTION = 'egnitech_one_email_journey';
const EGNITECH_ONE_EMAIL_DESIGN_OPTION  = 'egnitech_one_email_design';

const EGNITECH_ONE_EMAILS_PAGE = 'egnitech-one-emails';

/** Who may change the journey: the same people who can change WooCommerce's own emails. */
const EGNITECH_ONE_EMAILS_CAPABILITY = 'manage_woocommerce';

/** The action WooCommerce's scheduler runs when an email's wait is over. */
const EGNITECH_ONE_EMAIL_ACTION = 'egnitech_one_send_email';

/**
 * Whether the theme sends the shop's emails (Theme Options > Email delivery).
 */
function egnitech_one_order_emails_are_on(): bool {
	return class_exists( 'WooCommerce' ) && 'yes' === egnitech_one_get_option( EGNITECH_ONE_ORDER_EMAILS_OPTION, '' );
}

/**
 * The address of the Order emails page, or of one view of it.
 *
 * @param array<string, string> $view "tab" or "email" and what else the view needs.
 */
function egnitech_one_emails_url( array $view = array() ): string {
	return add_query_arg( array( 'page' => EGNITECH_ONE_EMAILS_PAGE ) + array_map( 'rawurlencode', $view ), admin_url( 'admin.php' ) );
}

/**
 * Send an email whose wait is over. Listened to at all times: the scheduler counts an action nobody listens
 * to as failed, and an email that comes due while the switch is off is simply not sent.
 */
function egnitech_one_on_email_due( int $order_id, string $email_id ): void {
	if ( egnitech_one_order_emails_are_on() ) {
		egnitech_one_send_after_wait( $order_id, $email_id );
	}
}
add_action( EGNITECH_ONE_EMAIL_ACTION, 'egnitech_one_on_email_due', 10, 2 );
