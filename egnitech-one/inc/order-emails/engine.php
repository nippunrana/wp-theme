<?php
declare(strict_types=1);

/**
 * Order emails: sending the right email when an order moves on.
 *
 * Every email goes out once per order, however often the order changes back and forth. An email that waits
 * is checked again when its time comes: the order must still be at the same status, and the email still on.
 * Nothing in here may ever stop a checkout, so every error ends in WooCommerce's log.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Order meta, one row for each email that was sent. */
const EGNITECH_ONE_SENT_META = '_egnitech_one_email';

/** The start of the actions this adds to the "Order actions" box of an order. */
const EGNITECH_ONE_EMAIL_NOW = 'egnitech_one_email_now_';

/* ----- What happens to an order ----- */

/**
 * Send what the journey has for an order's new status, now or later.
 *
 * @param mixed $order The order, or nothing from plugins that call this action themselves.
 */
function egnitech_one_on_status_change( int $order_id, string $from, string $to, mixed $order = null ): void {
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	foreach ( egnitech_one_email_journey() as $id => $email ) {
		if ( 'status' !== $email['sent'] || ! in_array( $to, $email['at'], true ) || ( $email['from'] && ! in_array( $from, $email['from'], true ) ) ) {
			continue;
		}
		egnitech_one_guard_email(
			$email['name'],
			$order,
			static function () use ( $order, $id, $email ): void {
				if ( ! egnitech_one_email_is_due( $email, $order ) ) {
					return;
				}
				if ( egnitech_one_email_wait( $email ) ) {
					egnitech_one_put_on_wait( $order, $id, $email );
				} else {
					egnitech_one_send_once( $order, $id );
				}
			}
		);
	}
}
add_action( 'woocommerce_order_status_changed', 'egnitech_one_on_status_change', 20, 4 );

/**
 * A new order that starts out unpaid changed no status, so WooCommerce does not report one.
 */
function egnitech_one_on_new_order( int $order_id ): void {
	$order = wc_get_order( $order_id );
	if ( $order instanceof WC_Order && $order->has_status( 'pending' ) ) {
		egnitech_one_on_status_change( $order_id, '', 'pending', $order );
	}
}
add_action( 'woocommerce_new_order', 'egnitech_one_on_new_order', 20 );

/**
 * Tell the customer about a refund, in full or in part.
 */
function egnitech_one_on_refund( int $order_id, int $refund_id ): void {
	$order  = wc_get_order( $order_id );
	$refund = wc_get_order( $refund_id );
	if ( ! $order instanceof WC_Order || ! $refund instanceof WC_Order_Refund ) {
		return;
	}
	$about = array(
		'refund'  => $refund,
		'in_part' => 'woocommerce_order_partially_refunded' === current_action(), // The order's status changes only after this.
	);
	foreach ( egnitech_one_email_journey() as $id => $email ) {
		if ( 'refund' === $email['sent'] ) {
			egnitech_one_send_if_due( $order, $id, $about );
		}
	}
}
add_action( 'woocommerce_order_fully_refunded', 'egnitech_one_on_refund', 20, 2 );
add_action( 'woocommerce_order_partially_refunded', 'egnitech_one_on_refund', 20, 2 );

/**
 * Whether an email is on, meant for this order, and has something to say about it.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_email_is_due( array $email, WC_Order $order ): bool {
	return egnitech_one_email_is_on( $email )
		&& egnitech_one_email_fits_order( $email, $order )
		&& ( ! in_array( 'review', $email['parts'], true ) || egnitech_one_item_to_review( $order ) )
		&& ! egnitech_one_email_is_held_back( $email, $order );
}

/**
 * Whether WooCommerce or another plugin holds an email back for this order. They say so when WooCommerce asks
 * whether its own version is on, so the same is asked for the theme's. WooCommerce itself does it for sales
 * at a counter, which have emails of their own.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_email_is_held_back( array $email, WC_Order $order ): bool {
	$original = egnitech_one_original_email( $email );
	if ( ! $original ) {
		return false;
	}
	// A box in WooCommerce's settings for that email: orders cancelled because nobody paid in time.
	if ( 'cancelled_order' === $original->id && 'yes' === $order->get_meta( '_cancelled_by_unpaid_timeout' ) && 'no' === $original->get_option( 'send_on_unpaid_timeout' ) ) {
		return true;
	}

	$question = 'woocommerce_email_enabled_' . $original->id;
	remove_filter( $question, 'egnitech_one_may_wc_send', PHP_INT_MAX ); // The theme's own answer (takeover.php).
	try {
		return ! apply_filters( $question, true, $order, $original );
	} finally {
		add_filter( $question, 'egnitech_one_may_wc_send', PHP_INT_MAX );
	}
}

/**
 * WooCommerce's own version of an email, or null where it has none.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_original_email( array $email ): ?WC_Email {
	return array_find( WC()->mailer()->get_emails(), static fn( WC_Email $original ): bool => in_array( $original->id, $email['wc'], true ) );
}

/* ----- Emails that wait ----- */

/**
 * Have WooCommerce's scheduler send an email later, and say so on the order.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_put_on_wait( WC_Order $order, string $id, array $email ): void {
	$time  = time() + egnitech_one_email_wait( $email );
	$about = array( $order->get_id(), $id );
	if ( egnitech_one_was_sent( $order, egnitech_one_sent_key( $order, $id ) ) || as_has_scheduled_action( EGNITECH_ONE_EMAIL_ACTION, $about ) ) {
		return;
	}
	as_schedule_single_action( $time, EGNITECH_ONE_EMAIL_ACTION, $about, 'egnitech-one' );
	$order->add_order_note(
		sprintf(
			/* translators: 1: name of an email, 2: date and time, 3: order status. */
			__( 'Email "%1$s" goes out on %2$s if this order is still "%3$s" then.', 'egnitech-one' ),
			$email['name'],
			wp_date( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), $time ),
			wc_get_order_status_name( $order->get_status() )
		)
	);
}

/**
 * An email's wait is over: send it if it still fits. Called by setup.php.
 */
function egnitech_one_send_after_wait( int $order_id, string $id ): void {
	$order = wc_get_order( $order_id );
	$email = egnitech_one_email_journey()[ $id ] ?? null;
	if ( $order instanceof WC_Order && $email && $order->has_status( $email['at'] ) ) {
		egnitech_one_send_if_due( $order, $id );
	}
}

/* ----- Once per order ----- */

/**
 * What an email is noted down as when it is sent. Each refund counts by itself, and the tracking email goes
 * out again with a new number.
 *
 * @param array<string, mixed> $about What the email needs besides the order.
 */
function egnitech_one_sent_key( WC_Order $order, string $id, array $about = array() ): string {
	$detail = match ( true ) {
		isset( $about['refund'] ) => (string) $about['refund']->get_id(),
		'shipped' === $id         => strtoupper( (string) preg_replace( '/\s+/', '', egnitech_one_order_tracking( $order )['number'] ) ),
		default                   => '',
	};
	return '' === $detail ? $id : "$id-$detail";
}

/**
 * Whether an email was already sent for an order. Asks the database itself: a payment notice and the
 * customer coming back from the bank can arrive in the same second, and both the order in hand and
 * WooCommerce's order cache would still say no.
 *
 * @param string $key From egnitech_one_sent_key().
 */
function egnitech_one_was_sent( WC_Order $order, string $key ): bool {
	global $wpdb;
	$table = \Automattic\WooCommerce\Utilities\OrderUtil::get_table_for_order_meta();
	[ $order_column, $row_column ] = $wpdb->postmeta === $table ? array( 'post_id', 'meta_id' ) : array( 'order_id', 'id' );

	// Of the tracking emails only the last one counts: a number the customer heard before may be the right one
	// again after a wrong one.
	$same = str_starts_with( $key, 'shipped' ) ? 'shipped%' : $wpdb->esc_like( $key );
	return $key === $wpdb->get_var( $wpdb->prepare( 'SELECT meta_value FROM %i WHERE %i = %d AND meta_key = %s AND meta_value LIKE %s ORDER BY %i DESC LIMIT 1', $table, $order_column, $order->get_id(), EGNITECH_ONE_SENT_META, $same, $row_column ) );
}

/**
 * Send an email if it is due now and this order did not have it before.
 *
 * @param array<string, mixed> $about What the email needs besides the order.
 */
function egnitech_one_send_if_due( WC_Order $order, string $id, array $about = array() ): void {
	$email = egnitech_one_email_journey()[ $id ];
	egnitech_one_guard_email(
		$email['name'],
		$order,
		static function () use ( $order, $id, $email, $about ): void {
			if ( egnitech_one_email_is_due( $email, $order ) ) {
				egnitech_one_send_once( $order, $id, $about );
			}
		}
	);
}

/**
 * Send an email unless this order had it before. It is noted down before it is sent, so an email that
 * fails is not tried again by itself: the order's notes say so, and the shop can send it from there.
 *
 * @param array<string, mixed> $about What the email needs besides the order.
 */
function egnitech_one_send_once( WC_Order $order, string $id, array $about = array() ): void {
	global $wpdb;
	$key  = egnitech_one_sent_key( $order, $id, $about );
	$lock = 'egnitech_' . md5( DB_NAME . $wpdb->prefix . $order->get_id() );
	$wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, 5 )', $lock ) );
	$is_new = ! egnitech_one_was_sent( $order, $key );
	if ( $is_new ) {
		$order->add_meta_data( EGNITECH_ONE_SENT_META, $key );
		$order->save_meta_data();
	}
	$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $lock ) );

	if ( $is_new ) {
		egnitech_one_send_email( $id, array( 'order' => $order ) + $about );
	}
}

/**
 * Do something that sends an email. An error is written into WooCommerce's log and on the order, and goes
 * no further.
 */
function egnitech_one_guard_email( string $name, ?WC_Order $order, callable $work ): bool {
	try {
		return false !== $work();
	} catch ( Throwable $error ) {
		egnitech_one_log_email_error( $name, $error );
		if ( $order && $order->get_id() ) {
			/* translators: %s: name of an email. */
			$order->add_order_note( sprintf( __( 'Email "%s" was not sent because of an error. The details are under WooCommerce > Status > Logs.', 'egnitech-one' ), $name ) );
		}
		return false;
	}
}

/**
 * Write an error into WooCommerce's log.
 */
function egnitech_one_log_email_error( string $name, Throwable $error ): void {
	wc_get_logger()->error( sprintf( 'Email "%s": %s in %s:%d', $name, $error->getMessage(), $error->getFile(), $error->getLine() ), array( 'source' => 'egnitech-one-order-emails' ) );
}

/**
 * Build an email of the journey and send it.
 *
 * @param array<string, mixed> $about What it is about.
 * @param string               $to    Send it here instead, for a test.
 * @return bool Whether it was handed to the mail server.
 */
function egnitech_one_send_email( string $id, array $about, string $to = '' ): bool {
	return egnitech_one_in_shop_language(
		static function () use ( $id, $about, $to ): bool {
			$email   = egnitech_one_email_journey()[ $id ];
			$sender  = egnitech_one_email_sender_for( $id, $email, $about );
			$message = egnitech_one_build_email( $email, $about, $sender );

			$sender->recipient = $to;
			$sender->cc        = '';
			$sender->bcc       = '';
			if ( '' === $to ) {
				egnitech_one_address_email( $sender, $email, $about['order'] );
			}

			$address = (string) $sender->get_recipient();
			return '' !== $address && $sender->send( $address, $message['subject'], $message['html'], $sender->get_headers(), $sender->get_attachments() );
		}
	);
}

/**
 * Whom an email goes to: the buyer, or the shop. The shop's address and all copies are the ones set in
 * WooCommerce for that email, unless the journey names another address.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_address_email( WC_Email $sender, array $email, WC_Order $order ): void {
	$original          = egnitech_one_original_email( $email );
	$sender->cc        = (string) $original?->cc;
	$sender->bcc       = (string) $original?->bcc;
	$sender->recipient = 'shop' === $email['to']
		? ( $email['send_to'] ?: $original?->recipient ?: get_option( 'admin_email' ) )
		: $order->get_billing_email();
}

/* ----- By hand, from an order ----- */

/**
 * Add the emails that fit an order now to its "Order actions".
 *
 * @param array<string, string> $actions Action => name.
 * @return array<string, string>
 */
function egnitech_one_offer_emails( array $actions, ?WC_Order $order = null ): array {
	foreach ( $order ? egnitech_one_email_journey() : array() as $id => $email ) {
		if ( 'status' === $email['sent'] && 'customer' === $email['to'] && $order->has_status( $email['at'] ) && egnitech_one_email_is_due( $email, $order ) ) {
			/* translators: %s: name of an email. */
			$actions[ EGNITECH_ONE_EMAIL_NOW . $id ] = sprintf( __( 'Email the customer now: %s', 'egnitech-one' ), $email['name'] );
		}
	}
	return $actions;
}
add_filter( 'woocommerce_order_actions', 'egnitech_one_offer_emails', 10, 2 );

/**
 * Listen to those actions. Only where they can be chosen.
 */
function egnitech_one_listen_to_offers(): void {
	foreach ( array_keys( egnitech_one_email_journey() ) as $id ) {
		add_action( 'woocommerce_order_action_' . EGNITECH_ONE_EMAIL_NOW . $id, 'egnitech_one_send_by_hand' );
	}
}
add_action( 'admin_init', 'egnitech_one_listen_to_offers' );

/**
 * Send the chosen email, also if the order had it before. It counts as sent from then on.
 */
function egnitech_one_send_by_hand( WC_Order $order ): void {
	$id    = substr( (string) current_action(), strlen( 'woocommerce_order_action_' . EGNITECH_ONE_EMAIL_NOW ) );
	$email = egnitech_one_email_journey()[ $id ];
	$key   = egnitech_one_sent_key( $order, $id );
	if ( ! egnitech_one_was_sent( $order, $key ) ) {
		$order->add_meta_data( EGNITECH_ONE_SENT_META, $key );
		$order->save_meta_data();
	}
	egnitech_one_guard_email( $email['name'], $order, static fn() => egnitech_one_send_email( $id, array( 'order' => $order ) ) );
}
