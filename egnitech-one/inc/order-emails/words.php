<?php
declare(strict_types=1);

/**
 * Order emails: what the words in braces stand for, and where each button leads.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Stands inside a value while links are made: a character that is kept for private use and never typed. */
const EGNITECH_ONE_EMAIL_VALUE_MARK = "\u{E000}";

/**
 * The placeholders the shop can use in its own words.
 *
 * @return array<string, string> Placeholder without braces => what it is called.
 */
function egnitech_one_email_placeholders(): array {
	return array(
		'first_name'      => __( 'First name', 'egnitech-one' ),
		'full_name'       => __( 'Full name', 'egnitech-one' ),
		'order_number'    => __( 'Order number', 'egnitech-one' ),
		'order_date'      => __( 'Order date', 'egnitech-one' ),
		'items'           => __( 'Products', 'egnitech-one' ),
		'first_item'      => __( 'First product', 'egnitech-one' ),
		'total'           => __( 'Total', 'egnitech-one' ),
		'payment_method'  => __( 'Payment method', 'egnitech-one' ),
		'courier'         => __( 'Courier', 'egnitech-one' ),
		'tracking_number' => __( 'Tracking number', 'egnitech-one' ),
		'city'            => __( 'City', 'egnitech-one' ),
		'phone'           => __( 'Phone', 'egnitech-one' ),
		'shop_name'       => __( 'Shop name', 'egnitech-one' ),
	);
}

/**
 * What the placeholders stand for, as plain text.
 *
 * @param array<string, mixed> $email An email of the journey.
 * @param array<string, mixed> $about What it is about: "order", "refund", "note", "user" or "stock".
 * @return array<string, string>
 */
function egnitech_one_email_values( array $email, array $about ): array {
	$values = array( 'shop_name' => egnitech_one_plain_text( get_bloginfo( 'name', 'display' ) ) );

	$order = $about['order'] ?? null;
	if ( $order instanceof WC_Order ) {
		$tracking = egnitech_one_order_tracking( $order );
		$names    = egnitech_one_order_item_names( $order );
		$review   = 'review' === $email['link'] ? egnitech_one_item_to_review( $order ) : null;
		$values  += array(
			'first_name'      => $order->get_billing_first_name(),
			'full_name'       => $order->get_formatted_billing_full_name(),
			'order_number'    => (string) $order->get_order_number(),
			'order_date'      => $order->get_date_created() ? wc_format_datetime( $order->get_date_created() ) : '',
			'items'           => egnitech_one_items_in_words( $names ),
			'first_item'      => $review ? egnitech_one_short_name( $review->get_name() ) : ( $names[0]['name'] ?? '' ), // The one the button leads to.
			'total'           => egnitech_one_plain_price( (float) $order->get_total(), $order ),
			'payment_method'  => egnitech_one_plain_text( $order->get_payment_method_title() ),
			'courier'         => $tracking['courier'],
			'tracking_number' => $tracking['number'],
			'city'            => $order->get_shipping_city() ?: $order->get_billing_city(),
			'phone'           => $order->get_billing_phone(),
		);
	}
	if ( ( $about['refund'] ?? null ) instanceof WC_Order_Refund ) {
		$values['refund'] = egnitech_one_plain_price( (float) $about['refund']->get_amount(), $order );
	}
	if ( isset( $about['note'] ) ) {
		$values['note'] = wp_html_excerpt( egnitech_one_plain_text( $about['note'] ), 90, '…' );
	}
	if ( isset( $about['user'] ) ) {
		$values['first_name'] = $about['user']['name'];
		$values['username']   = $about['user']['login'];
	}
	if ( isset( $about['stock'] ) ) {
		$values['stock_headline'] = $about['stock']['headline'];
		$values['stock_text']     = $about['stock']['text'];
	}
	return $values;
}

/**
 * Fill in the placeholders. One without a value goes away together with the comma or space before it:
 * "Your order is confirmed, {first_name}" becomes "Your order is confirmed".
 *
 * @param array<string, string> $values From egnitech_one_email_values().
 */
function egnitech_one_fill_words( string $words, array $values ): string {
	$words = (string) preg_replace_callback(
		'/(,?[ \t]*)\{([a-z_]+)\}/',
		static function ( array $match ) use ( $values ): string {
			$value = $values[ $match[2] ] ?? '';
			return '' === $value ? '' : $match[1] . $value;
		},
		$words
	);
	return trim( $words );
}

/**
 * Mark a value so that a web or email address in it stays plain text. A customer can type one as their
 * name, and the email goes to whoever they say. egnitech_one_email_paragraphs() takes the marks out.
 */
function egnitech_one_mark_value( string $value ): string {
	return (string) preg_replace( '/(?=[:.@])/', EGNITECH_ONE_EMAIL_VALUE_MARK, $value );
}

/**
 * An email's words, filled in. The text is for egnitech_one_email_paragraphs(), which makes links in it.
 *
 * @param array<string, mixed>  $email  An email of the journey.
 * @param array<string, mixed>  $about  What it is about.
 * @param array<string, string> $values From egnitech_one_email_values().
 * @return array{subject: string, preview: string, headline: string, text: string, button: string}
 */
function egnitech_one_email_words( array $email, array $about, array $values ): array {
	$words = array_intersect_key( $email, array_flip( EGNITECH_ONE_EMAIL_WORDS ) );
	$order = $about['order'] ?? null;
	$cases = array(
		'no-password' => ! empty( $about['user']['sets_password'] ),
		'no-parcel'   => $order && ! egnitech_one_order_has_goods( $order ),
		'not-paid'    => $order && ! $order->get_date_paid() && 'cod' !== $order->get_payment_method(),
	);
	foreach ( array_keys( array_filter( $cases ) ) as $case ) {
		// The shop's own words are never replaced.
		$words = array_merge( $words, array_diff_key( $email['instead'][ $case ] ?? array(), array_flip( $email['changed'] ) ) );
	}
	$text  = egnitech_one_fill_words( $words['text'], array_map( 'egnitech_one_mark_value', $values ) );
	$words = array_map( static fn( string $line ): string => egnitech_one_fill_words( $line, $values ), $words );
	return array( 'text' => $text ) + $words;
}

/**
 * Text without markup or entities.
 */
function egnitech_one_plain_text( string $html ): string {
	return trim( html_entity_decode( wp_strip_all_tags( $html, true ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * An amount as plain text, in the order's currency.
 */
function egnitech_one_plain_price( float $amount, WC_Order $order ): string {
	return egnitech_one_plain_text( wc_price( $amount, array( 'currency' => $order->get_currency() ) ) );
}

/**
 * The short name of a product, as plain text: the part before the first dash, as on the shop page.
 */
function egnitech_one_short_name( string $name ): string {
	return egnitech_one_split_name( egnitech_one_plain_text( $name ) )[0];
}

/**
 * The short names of what was ordered.
 *
 * @return list<array{name: string, quantity: int}>
 */
function egnitech_one_order_item_names( WC_Order $order ): array {
	$names = array();
	foreach ( $order->get_items() as $item ) {
		$names[] = array(
			'name'     => egnitech_one_short_name( $item->get_name() ),
			'quantity' => (int) $item->get_quantity(),
		);
	}
	return $names;
}

/**
 * What was ordered, in one short line: "2 × Lamp", "Lamp and Clock", "Lamp and 2 more".
 *
 * @param list<array{name: string, quantity: int}> $names From egnitech_one_order_item_names().
 */
function egnitech_one_items_in_words( array $names ): string {
	$words = array_map( static fn( array $item ): string => ( $item['quantity'] > 1 ? $item['quantity'] . ' × ' : '' ) . $item['name'], $names );
	if ( count( $words ) > 2 ) {
		/* translators: 1: a product, 2: number of other products. */
		return sprintf( __( '%1$s and %2$d more', 'egnitech-one' ), $words[0], count( $words ) - 1 );
	}
	/* translators: between the names of two products. */
	return implode( __( ' and ', 'egnitech-one' ), $words );
}

/**
 * Whether anything in the order is sent as a parcel. A product that is gone from the shop counts as one.
 */
function egnitech_one_order_has_goods( WC_Order $order ): bool {
	foreach ( $order->get_items() as $item ) {
		$product = $item->get_product();
		if ( ! $product || ! $product->is_virtual() ) {
			return true;
		}
	}
	return false;
}

/* ----- Where a button leads ----- */

/**
 * The places the shop's own emails can link to.
 *
 * @return array<string, string>
 */
function egnitech_one_email_link_choices(): array {
	return array(
		''         => __( 'No button', 'egnitech-one' ),
		'order'    => __( 'Their order (customers with an account)', 'egnitech-one' ),
		'track'    => __( 'The tracking page', 'egnitech-one' ),
		'review'   => __( 'Writing a review', 'egnitech-one' ),
		'pay'      => __( 'Paying for the order, while it is not paid', 'egnitech-one' ),
		'whatsapp' => __( 'A WhatsApp chat with you', 'egnitech-one' ),
		'shop'     => __( 'Your shop page', 'egnitech-one' ),
		'address'  => __( 'Another address', 'egnitech-one' ),
	);
}

/**
 * The address behind an email's button, or '' when there is none: then no button is printed.
 *
 * @param array<string, mixed> $email An email of the journey.
 * @param array<string, mixed> $about What it is about.
 */
function egnitech_one_email_link( array $email, array $about ): string {
	$order = $about['order'] ?? null;
	return match ( $email['link'] ) {
		// Without an account there is no page to show: the thank-you page would ask for the email address,
		// and opening it again can count as a second sale in the shop's ad reports.
		'order'        => $order && $order->get_customer_id() ? $order->get_view_order_url() : '',
		'pay'          => $order && $order->needs_payment() ? $order->get_checkout_payment_url() : '',
		'track'        => $order ? egnitech_one_order_tracking( $order )['url'] : '',
		'review'       => $order ? egnitech_one_review_link( $order ) : '',
		/* translators: %s: order number. */
		'send-again'   => egnitech_one_message_link( sprintf( __( 'Hello, please send my order #%s again. My address is right.', 'egnitech-one' ), $order->get_order_number() ) ),
		'whatsapp'     => egnitech_one_message_link( $order ? egnitech_one_order_question( $order ) : '' ),
		'account'      => $about['user']['url'] ?: wc_get_page_permalink( 'myaccount' ),
		'password'     => $about['user']['url'],
		'edit-order'   => $order->get_edit_order_url(),
		// get_edit_post_link() gives nothing to a visitor, and a visitor's order is what sends this email.
		'edit-product' => admin_url( sprintf( 'post.php?post=%d&action=edit', $about['stock']['product']->get_parent_id() ?: $about['stock']['product']->get_id() ) ),
		'shop'         => (string) wc_get_page_permalink( 'shop' ),
		'address'      => $email['address'],
		default        => '',
	};
}

/**
 * A link that starts a message to the shop: on WhatsApp, else by email, else ''.
 */
function egnitech_one_message_link( string $message ): string {
	$details = egnitech_one_get_store_details();
	if ( '' !== $details['whatsapp'] ) {
		return 'https://wa.me/' . egnitech_one_whatsapp_digits( $details['whatsapp'] ) . ( '' === $message ? '' : '?text=' . rawurlencode( $message ) );
	}
	return '' === $details['email'] ? '' : 'mailto:' . $details['email'] . ( '' === $message ? '' : '?body=' . rawurlencode( $message ) );
}

/**
 * The first words of a customer's message about an order.
 */
function egnitech_one_order_question( WC_Order $order ): string {
	/* translators: %s: order number. */
	return sprintf( __( 'Hello, I have a question about my order #%s.', 'egnitech-one' ), $order->get_order_number() );
}

/**
 * The first product of an order its buyer kept and can still review, or null.
 */
function egnitech_one_item_to_review( WC_Order $order ): ?WC_Order_Item_Product {
	$needs_account = get_option( 'comment_registration' ) || ( ! egnitech_one_has_review_page() && 'yes' === get_option( 'woocommerce_review_rating_verification_required' ) );
	if ( $needs_account && ! $order->get_customer_id() ) {
		return null;
	}
	foreach ( $order->get_items() as $item ) {
		$product_id = $item instanceof WC_Order_Item_Product ? $item->get_product_id() : 0;
		if ( ! $product_id || ! wc_reviews_enabled() || ! comments_open( $product_id ) ) {
			continue;
		}
		if ( $item->get_quantity() + $order->get_qty_refunded_for_item( $item->get_id() ) <= 0 ) {
			continue; // Sent back: the second number is negative.
		}
		$written = get_comments(
			array(
				'post_id'      => $product_id,
				'author_email' => $order->get_billing_email(),
				'type'         => 'review',
				'status'       => 'all',
				'count'        => true,
			)
		);
		if ( ! $written ) {
			return $item;
		}
	}
	return null;
}

/**
 * Whether the shop has switched on WooCommerce's own page for reviewing a whole order. Its link proves the
 * purchase, so a buyer needs no account for that.
 */
function egnitech_one_has_review_page(): bool {
	return \Automattic\WooCommerce\Utilities\FeaturesUtil::feature_is_enabled( 'customer_review_request' ) && function_exists( 'wc_get_review_order_url' );
}

/**
 * Where a buyer writes a review: on that page, else with the product's reviews.
 */
function egnitech_one_review_link( WC_Order $order ): string {
	if ( egnitech_one_has_review_page() ) {
		return (string) wc_get_review_order_url( $order );
	}
	$item = egnitech_one_item_to_review( $order );
	return $item ? get_permalink( $item->get_product_id() ) . '#write-review' : '';
}
