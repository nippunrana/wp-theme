<?php
declare(strict_types=1);

/**
 * Order emails: the emails the theme comes with, and their words.
 *
 * Words in braces are filled in for each order (words.php). The words make no promise the shop has not
 * made itself: no delivery date, no warranty, no price of anything. A shop's own promises come from
 * Theme Options > Footer & contact and are printed under every email to a customer.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The stages of the journey, in the order the page shows them. The first three are the way every order
 * should go; the others are for what can happen beside it.
 *
 * @return array<string, array{name: string, note: string, icon: string, status: string}> "status" is the
 *         moment an email added there starts with.
 */
function egnitech_one_email_stages(): array {
	return array(
		'placed'    => array(
			'name'   => __( 'Order placed', 'egnitech-one' ),
			'note'   => __( 'The order comes in and you start packing.', 'egnitech-one' ),
			'icon'   => 'cart',
			'status' => 'processing',
		),
		'shipped'   => array(
			'name'   => __( 'Parcel sent', 'egnitech-one' ),
			'note'   => __( 'The courier has it.', 'egnitech-one' ),
			'icon'   => 'truck',
			'status' => EGNITECH_ONE_SHIPPED_STATUS,
		),
		'delivered' => array(
			'name'   => __( 'Parcel delivered', 'egnitech-one' ),
			'note'   => __( 'The customer has it.', 'egnitech-one' ),
			'icon'   => 'house',
			'status' => 'completed',
		),
		'payment'   => array(
			'name'   => __( 'Payment is waiting or failed', 'egnitech-one' ),
			'note'   => __( 'A bank transfer is still to come, or a payment did not go through.', 'egnitech-one' ),
			'icon'   => 'card',
			'status' => 'on-hold',
		),
		'changes'   => array(
			'name'   => __( 'Cancelled, refunded or returned', 'egnitech-one' ),
			'note'   => __( 'The order ends another way than planned.', 'egnitech-one' ),
			'icon'   => 'undo',
			'status' => 'cancelled',
		),
		'other'     => array(
			'name'   => __( 'Accounts, messages and stock', 'egnitech-one' ),
			'note'   => __( 'Not tied to one moment of an order.', 'egnitech-one' ),
			'icon'   => 'user',
			'status' => '',
		),
	);
}

/**
 * The emails the theme comes with.
 *
 * - "about": when it goes out, in words.
 * - "wc":    the WooCommerce emails it takes the place of (takeover.php).
 * - "at":    the order statuses it goes out at; "from": the statuses the order must come from, empty for
 *            any. Both follow WooCommerce's own rules, so an order that is corrected by hand does not tell
 *            the customer the same thing twice.
 * - "sent":  "status" is sent by engine.php at a status, "refund" at a refund. "woocommerce" emails are
 *            started by WooCommerce, which hands over what only it knows: a password key, a note.
 * - "wait":  how long after that moment. "only": which orders, by payment.
 * - "link":  where the button leads (words.php). "step": how far the progress line is.
 * - "parts": what is printed under the words, in this order (parts.php and parts-order.php).
 * - "needs": the parts the shop cannot hide, because the email is of no use without them. "hide": the parts
 *            it hides, with "end-" before the name of one that stands at the end (journey.php).
 * - "instead": other words where they fit better: "no-parcel" for an order with nothing to send, such as a
 *            download, "not-paid" for one that was never paid, and "no-password" for a new customer who
 *            still has to choose one.
 *
 * @return array<string, array<string, mixed>>
 */
function egnitech_one_standard_emails(): array {
	$see_order  = __( 'See my order', 'egnitech-one' );
	$pay_order  = __( 'Pay for my order', 'egnitech-one' );
	$open_order = __( 'Open the order', 'egnitech-one' );

	$emails = array(
		'confirmed'      => array(
			'name'      => __( 'Order confirmed', 'egnitech-one' ),
			'about'     => __( 'When an order comes in and is ready to be packed.', 'egnitech-one' ),
			'stage'     => 'placed',
			'wc'        => array( 'customer_processing_order' ),
			'at'        => array( 'processing' ),
			'from'      => array( 'pending', 'failed', 'on-hold', 'cancelled' ),
			'icon'      => 'check',
			'step'      => 2,
			'parts'     => array( 'progress', 'order', 'payment', 'button', 'address' ),
			'link'      => 'order',
			'subject'   => __( 'Order #{order_number} is confirmed', 'egnitech-one' ),
			'preview'   => __( 'We are packing it now: {items}.', 'egnitech-one' ),
			'headline'  => __( 'Your order is confirmed, {first_name}', 'egnitech-one' ),
			'text'      => __( 'Thank you. We have your order and are packing it now. You get an email from us the moment your parcel leaves.', 'egnitech-one' ),
			'button'    => $see_order,
			'instead'   => array(
				'no-parcel' => array(
					'preview' => __( 'Thank you. Here is everything about it: {items}.', 'egnitech-one' ),
					'text'    => __( 'Thank you. We have your order and are getting it ready for you.', 'egnitech-one' ),
				),
			),
		),
		'shop-new'       => array(
			'name'      => __( 'New order', 'egnitech-one' ),
			'about'     => __( 'When an order comes in.', 'egnitech-one' ),
			'stage'     => 'placed',
			'to'        => 'shop',
			'wc'        => array( 'new_order' ),
			'at'        => array( 'processing', 'completed', 'on-hold' ),
			'from'      => array( 'pending', 'failed', 'cancelled' ),
			'icon'      => 'bell',
			'parts'     => array( 'button', 'payment', 'order', 'address' ),
			'link'      => 'edit-order',
			'subject'   => __( 'New order #{order_number}: {total}, {payment_method}', 'egnitech-one' ),
			'preview'   => __( '{full_name}, {city}: {items}', 'egnitech-one' ),
			'headline'  => __( 'New order from {full_name}', 'egnitech-one' ),
			'text'      => __( 'Pack it, add the tracking number to the order and set it to Shipped. The customer then gets the tracking email by itself.', 'egnitech-one' ),
			'button'    => $open_order,
			'instead'   => array(
				'no-parcel' => array( 'text' => __( 'There is nothing to send for this order.', 'egnitech-one' ) ),
			),
		),
		'shipped'        => array(
			'name'     => __( 'Parcel on its way', 'egnitech-one' ),
			'about'    => __( 'When you set an order to Shipped.', 'egnitech-one' ),
			'stage'    => 'shipped',
			'at'       => array( EGNITECH_ONE_SHIPPED_STATUS ),
			'icon'     => 'truck',
			'step'     => 3,
			'parts'    => array( 'progress', 'tracking', 'payment', 'items' ),
			'link'     => 'track',
			'subject'  => __( 'Order #{order_number} is on its way', 'egnitech-one' ),
			'preview'  => __( 'Your parcel has left us: {items}.', 'egnitech-one' ),
			'headline' => __( 'Your parcel is on its way, {first_name}', 'egnitech-one' ),
			'text'     => __( 'We have handed your parcel to the courier. Keep your phone close: they may call before they come.', 'egnitech-one' ),
			'button'   => __( 'Track my parcel', 'egnitech-one' ),
		),
		'delivered'      => array(
			'name'      => __( 'Order delivered', 'egnitech-one' ),
			'about'     => __( 'When you set an order to Completed.', 'egnitech-one' ),
			'stage'     => 'delivered',
			'wc'        => array( 'customer_completed_order' ),
			'at'        => array( 'completed' ),
			'icon'      => 'house',
			'step'      => 4,
			'parts'     => array( 'progress', 'button', 'order' ),
			'link'      => 'order',
			'subject'   => __( 'Order #{order_number} has been delivered', 'egnitech-one' ),
			'preview'   => __( 'Is everything as you expected? If not, tell us.', 'egnitech-one' ),
			'headline'  => __( 'Your order has arrived', 'egnitech-one' ),
			'text'      => __( "We hope it is just what you wanted, {first_name}. Please open the parcel and check it today.\n\nIs something not right? Message us and we will sort it out.", 'egnitech-one' ),
			'button'    => $see_order,
			'instead'   => array(
				'no-parcel' => array(
					'subject'  => __( 'Order #{order_number} is complete', 'egnitech-one' ),
					'preview'  => __( 'Everything in it is ready for you: {items}.', 'egnitech-one' ),
					'headline' => __( 'Your order is complete', 'egnitech-one' ),
					'text'     => __( 'Thank you, {first_name}. Everything in your order is ready for you.', 'egnitech-one' ),
				),
			),
		),
		'review'         => array(
			'name'     => __( 'Review request', 'egnitech-one' ),
			'about'    => __( 'After you set an order to Completed. Not sent to a buyer who already wrote a review.', 'egnitech-one' ),
			'stage'    => 'delivered',
			'wc'       => array( 'customer_review_request' ),
			'at'       => array( 'completed' ),
			'wait'     => array( 7, 'days' ),
			'icon'     => 'star',
			'parts'    => array( 'review' ),
			'needs'    => array( 'review', 'button' ),
			'link'     => 'review',
			'subject'  => __( 'How is your {first_item}?', 'egnitech-one' ),
			'preview'  => __( 'Two honest lines from you help the next buyer.', 'egnitech-one' ),
			'headline' => __( 'How is your {first_item}?', 'egnitech-one' ),
			'text'     => __( 'You have had it for a few days now, {first_name}. What do you like, and what could be better? Two lines are enough.', 'egnitech-one' ),
			'button'   => __( 'Write my review', 'egnitech-one' ),
		),
		'waiting'        => array(
			'name'     => __( 'Waiting for payment', 'egnitech-one' ),
			'about'    => __( 'When an order waits for its payment, such as a bank transfer.', 'egnitech-one' ),
			'stage'    => 'payment',
			'wc'       => array( 'customer_on_hold_order' ),
			'at'       => array( 'on-hold' ),
			'from'     => array( 'pending', 'failed', 'cancelled' ),
			'icon'     => 'clock',
			'parts'    => array( 'payment', 'button', 'order', 'address' ),
			'needs'    => array( 'payment' ),
			'link'     => 'order',
			'subject'  => __( 'Order #{order_number}: waiting for your payment', 'egnitech-one' ),
			'preview'  => __( 'Your items are set aside. Here is how to pay {total}.', 'egnitech-one' ),
			'headline' => __( 'We have your order. Payment is the last step', 'egnitech-one' ),
			'text'     => __( 'Your items are set aside, {first_name}. When your payment reaches us, we pack your parcel and tell you by email.', 'egnitech-one' ),
			'button'   => $see_order,
		),
		'failed'         => array(
			'name'     => __( 'Payment failed', 'egnitech-one' ),
			'about'    => __( 'When a payment fails.', 'egnitech-one' ),
			'stage'    => 'payment',
			'wc'       => array( 'customer_failed_order' ),
			'at'       => array( 'failed' ),
			'icon'     => 'alert',
			'parts'    => array( 'button', 'items' ),
			'needs'    => array( 'button' ),
			'link'     => 'pay',
			'subject'  => __( 'Your payment did not go through', 'egnitech-one' ),
			'preview'  => __( 'Order #{order_number} is saved. You can pay again now.', 'egnitech-one' ),
			'headline' => __( 'Your payment did not go through', 'egnitech-one' ),
			'text'     => __( "This happens when a bank is busy or a connection drops. Your order is saved, {first_name}, so you can try again or choose another way to pay.\n\nDid money leave your account? Message us with your order number and we will check it with you.", 'egnitech-one' ),
			'button'   => $pay_order,
		),
		'shop-failed'    => array(
			'name'     => __( 'Payment failed', 'egnitech-one' ),
			'about'    => __( 'When a payment fails.', 'egnitech-one' ),
			'stage'    => 'payment',
			'to'       => 'shop',
			'wc'       => array( 'failed_order' ),
			'at'       => array( 'failed' ),
			'from'     => array( 'pending', 'on-hold' ),
			'icon'     => 'alert',
			'parts'    => array( 'button', 'items', 'address' ),
			'link'     => 'edit-order',
			'subject'  => __( 'Payment failed for order #{order_number}', 'egnitech-one' ),
			'preview'  => __( '{full_name}, {total}. A short call can save this order.', 'egnitech-one' ),
			'headline' => __( 'A payment of {total} failed', 'egnitech-one' ),
			'text'     => __( '{full_name} tried to pay and it did not go through. A short call or message can save this order.', 'egnitech-one' ),
			'button'   => $open_order,
		),
		'cancelled'      => array(
			'name'     => __( 'Order cancelled', 'egnitech-one' ),
			'about'    => __( 'When an order is cancelled before it has arrived.', 'egnitech-one' ),
			'stage'    => 'changes',
			'wc'       => array( 'customer_cancelled_order' ),
			'at'       => array( 'cancelled' ),
			'from'     => array( 'processing', 'on-hold', EGNITECH_ONE_SHIPPED_STATUS ),
			'icon'     => 'x',
			'parts'    => array( 'items' ),
			'subject'  => __( 'Order #{order_number} is cancelled', 'egnitech-one' ),
			'preview'  => __( 'Was this a mistake? Tell us and we will put it right.', 'egnitech-one' ),
			'headline' => __( 'Your order is cancelled', 'egnitech-one' ),
			'text'     => __( "Nothing more will be sent for this order, {first_name}.\n\nHave you already paid, or did you not ask for this? Message us and we will put it right.", 'egnitech-one' ),
		),
		'shop-cancelled' => array(
			'name'     => __( 'Order cancelled', 'egnitech-one' ),
			'about'    => __( 'When an order is cancelled before it has arrived, also one that was never paid.', 'egnitech-one' ),
			'stage'    => 'changes',
			'to'       => 'shop',
			'wc'       => array( 'cancelled_order' ),
			'at'       => array( 'cancelled' ),
			'from'     => array( 'pending', 'processing', 'on-hold', EGNITECH_ONE_SHIPPED_STATUS ),
			'icon'     => 'x',
			'parts'    => array( 'button', 'items', 'address' ),
			'link'     => 'edit-order',
			'subject'  => __( 'Order #{order_number} was cancelled', 'egnitech-one' ),
			'preview'  => __( '{full_name}, {total}. Do not send it if it is still with you.', 'egnitech-one' ),
			'headline' => __( 'Order #{order_number} was cancelled', 'egnitech-one' ),
			'text'     => __( 'If the parcel is still with you, do not send it.', 'egnitech-one' ),
			'button'   => $open_order,
			'instead'  => array(
				'not-paid' => array(
					'preview' => __( '{full_name}, {total}. Nobody has paid for it.', 'egnitech-one' ),
					'text'    => __( 'It was never paid, so there is nothing to send.', 'egnitech-one' ),
				),
			),
		),
		'refunded'       => array(
			'name'     => __( 'Refund sent', 'egnitech-one' ),
			'about'    => __( 'When you refund an order, in full or in part.', 'egnitech-one' ),
			'stage'    => 'changes',
			'sent'     => 'refund',
			'wc'       => array( 'customer_refunded_order', 'customer_partially_refunded_order' ),
			'icon'     => 'banknote',
			'parts'    => array( 'refund', 'button', 'order' ),
			'link'     => 'order',
			'subject'  => __( 'Your refund for order #{order_number}', 'egnitech-one' ),
			'preview'  => __( 'We have refunded {refund}. Banks can take a few days to show it.', 'egnitech-one' ),
			'headline' => __( 'We have refunded {refund}', 'egnitech-one' ),
			'text'     => __( 'Banks can take a few working days to show the money, {first_name}. Not there after a week? Message us and we will look into it.', 'egnitech-one' ),
			'button'   => $see_order,
		),
		'returned'       => array(
			'name'     => __( 'Parcel came back', 'egnitech-one' ),
			'about'    => __( 'When you set an order to Returned (RTO).', 'egnitech-one' ),
			'stage'    => 'changes',
			'at'       => array( EGNITECH_ONE_RTO_STATUS ),
			'icon'     => 'package',
			'parts'    => array( 'button', 'items', 'address' ),
			'needs'    => array( 'address' ),
			'link'     => 'send-again',
			'subject'  => __( 'Your parcel came back to us', 'egnitech-one' ),
			'preview'  => __( 'The courier could not deliver order #{order_number}. Do you still want it?', 'egnitech-one' ),
			'headline' => __( 'Your parcel came back to us', 'egnitech-one' ),
			'text'     => __( "The courier could not deliver order #{order_number}, {first_name}.\n\nDo you still want it? Check that the address below is right and message us, so that we can send it again.", 'egnitech-one' ),
			'button'   => __( 'Send my parcel again', 'egnitech-one' ),
		),
		'note'           => array(
			'name'     => __( 'Note to the customer', 'egnitech-one' ),
			'about'    => __( 'When you add a note to the customer on an order.', 'egnitech-one' ),
			'stage'    => 'other',
			'sent'     => 'woocommerce',
			'wc'       => array( 'customer_note' ),
			'icon'     => 'message',
			'parts'    => array( 'note', 'button', 'items' ),
			'needs'    => array( 'note' ),
			'link'     => 'order',
			'subject'  => __( 'A message about order #{order_number}', 'egnitech-one' ),
			'preview'  => '{note}',
			'headline' => __( 'A message about your order', 'egnitech-one' ),
			'text'     => __( 'Hello {first_name}, this is for you:', 'egnitech-one' ),
			'button'   => $see_order,
		),
		'details'        => array(
			'name'     => __( 'Order details', 'egnitech-one' ),
			'about'    => __( 'When you choose "Send order details to customer" on an order that is paid.', 'egnitech-one' ),
			'stage'    => 'other',
			'sent'     => 'woocommerce',
			'always'   => true,
			'wc'       => array( 'customer_invoice' ),
			'icon'     => 'receipt',
			'parts'    => array( 'order', 'payment', 'button', 'address' ),
			'link'     => 'order',
			'subject'  => __( 'Your order #{order_number} in detail', 'egnitech-one' ),
			'preview'  => __( 'What you ordered, what it cost and where it goes.', 'egnitech-one' ),
			'headline' => __( 'Your order in detail', 'egnitech-one' ),
			'text'     => __( 'Here is everything about the order you placed on {order_date}, {first_name}.', 'egnitech-one' ),
			'button'   => $see_order,
		),
		'pay'            => array(
			'name'     => __( 'Link to pay', 'egnitech-one' ),
			'about'    => __( 'When you choose "Send order details to customer" on an order that is not paid yet.', 'egnitech-one' ),
			'stage'    => 'other',
			'sent'     => 'woocommerce',
			'always'   => true,
			'wc'       => array( 'customer_invoice' ),
			'icon'     => 'receipt',
			'parts'    => array( 'payment', 'button', 'order', 'address' ),
			'needs'    => array( 'button' ),
			'link'     => 'pay',
			'subject'  => __( 'Order #{order_number} is ready to pay', 'egnitech-one' ),
			'preview'  => __( '{items}: {total}. Pay and we start packing.', 'egnitech-one' ),
			'headline' => __( 'Your order is ready to pay', 'egnitech-one' ),
			'text'     => __( 'We have put your order together, {first_name}. Pay {total} with the button below and we start packing.', 'egnitech-one' ),
			'button'   => $pay_order,
		),
		'welcome'        => array(
			'name'     => __( 'Welcome', 'egnitech-one' ),
			'about'    => __( 'When a customer makes an account.', 'egnitech-one' ),
			'stage'    => 'other',
			'sent'     => 'woocommerce',
			'wc'       => array( 'customer_new_account' ),
			'icon'     => 'user',
			'parts'    => array( 'button' ),
			'needs'    => array( 'button' ),
			'link'     => 'account',
			'subject'  => __( 'Welcome to {shop_name}', 'egnitech-one' ),
			'preview'  => __( 'Your account is ready. See all your orders in one place.', 'egnitech-one' ),
			'headline' => __( 'Your account is ready, {first_name}', 'egnitech-one' ),
			'text'     => __( 'See your orders in one place and check out faster next time. Your username is {username}.', 'egnitech-one' ),
			'button'   => __( 'Open my account', 'egnitech-one' ),
			'instead'  => array(
				'no-password' => array(
					'preview' => __( 'One step left: choose your password.', 'egnitech-one' ),
					'text'    => __( 'See your orders in one place and check out faster next time. Your username is {username}. Choose a password with the button below.', 'egnitech-one' ),
					'button'  => __( 'Set my password', 'egnitech-one' ),
				),
			),
		),
		'password'       => array(
			'name'     => __( 'New password', 'egnitech-one' ),
			'about'    => __( 'When a customer asks for a new password. Always on: without it they could not get back into their account.', 'egnitech-one' ),
			'stage'    => 'other',
			'sent'     => 'woocommerce',
			'always'   => true,
			'wc'       => array( 'customer_reset_password' ),
			'icon'     => 'key',
			'parts'    => array( 'button' ),
			'needs'    => array( 'button' ),
			'link'     => 'password',
			'subject'  => __( 'Set a new password', 'egnitech-one' ),
			'preview'  => __( 'The button inside works for one day. Not you? Ignore this email.', 'egnitech-one' ),
			'headline' => __( 'Set a new password', 'egnitech-one' ),
			'text'     => __( "Somebody, we hope you, asked for a new password for the account {username}. The button below works for one day.\n\nWas it not you? Then ignore this email. Your password stays as it is.", 'egnitech-one' ),
			'button'   => __( 'Set my new password', 'egnitech-one' ),
		),
		'stock'          => array(
			'name'     => __( 'Stock is low or gone', 'egnitech-one' ),
			'about'    => __( 'When a product runs low or out, or is ordered without being in stock. The words follow from the product.', 'egnitech-one' ),
			'stage'    => 'other',
			'to'       => 'shop',
			'sent'     => 'woocommerce',
			'fixed'    => true,
			'icon'     => 'boxes',
			'parts'    => array( 'stock', 'button' ),
			'needs'    => array( 'stock' ),
			'link'     => 'edit-product',
			'subject'  => '{stock_headline}',
			'preview'  => '{stock_text}',
			'headline' => '{stock_headline}',
			'text'     => '{stock_text}',
			'button'   => __( 'Open the product', 'egnitech-one' ),
		),
	);

	return array_map( 'egnitech_one_complete_email', $emails );
}

/**
 * An email with every field present.
 *
 * @param array<string, mixed> $email Some of its fields.
 * @return array<string, mixed>
 */
function egnitech_one_complete_email( array $email ): array {
	return $email + array(
		'name'      => '',
		'about'     => '',
		'stage'     => '',
		'to'        => 'customer',
		'sent'      => 'status',
		'always'    => false,
		'fixed'     => false,
		'own'       => false,
		'wc'        => array(),
		'at'        => array(),
		'from'      => array(),
		'wait'      => array( 0, 'days' ),
		'only'      => 'any',
		'off'       => false,
		'send_to'   => '',
		'icon'      => 'mail',
		'step'      => 0,
		'parts'     => array(),
		'needs'     => array(),
		'hide'      => array(),
		'link'      => '',
		'address'   => '',
		'subject'   => '',
		'preview'   => '',
		'headline'  => '',
		'text'      => '',
		'button'    => '',
		'instead'   => array(),
		'changed'   => array(),
	);
}
