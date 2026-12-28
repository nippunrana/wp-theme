<?php
declare(strict_types=1);

/**
 * Order emails: the made-up order in the previews. It is never saved, and shows the shop's own products,
 * prices and currency.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a preview or test email is about.
 *
 * @param array<string, mixed> $email An email of the journey.
 * @return array<string, mixed>
 */
function egnitech_one_sample_about( array $email ): array {
	$order  = egnitech_one_sample_order( $email );
	$refund = new WC_Order_Refund();
	$refund->set_amount( (float) $order->get_total() );

	return match ( $email['link'] ) {
		'account', 'password' => array( 'user' => array( 'name' => __( 'Ananya', 'egnitech-one' ), 'login' => 'ananya.iyer', 'sets_password' => false, 'url' => wc_get_page_permalink( 'myaccount' ) ) ),
		'edit-product'        => array( 'stock' => egnitech_one_stock_words( 'low_stock', egnitech_one_sample_products()[0] ) ),
		default               => array(
			'order'  => $order,
			'refund' => $refund,
			'note'   => __( "Your parcel leaves tomorrow morning instead of today: our courier did not come.\n\nSorry for the wait. We will send you the tracking number as soon as it is on its way.", 'egnitech-one' ),
		),
	};
}

/**
 * Up to two published products, best sellers first, or a made-up one for an empty shop.
 *
 * @return non-empty-list<WC_Product>
 */
function egnitech_one_sample_products(): array {
	$products = wc_get_products( array( 'status' => 'publish', 'type' => array( 'simple', 'variable' ), 'limit' => 2, 'orderby' => 'meta_value_num', 'meta_key' => 'total_sales', 'order' => 'DESC' ) );
	if ( ! $products ) {
		$product = new WC_Product_Simple();
		$product->set_name( __( 'Your product', 'egnitech-one' ) );
		$product->set_price( '1499' );
		$products = array( $product );
	}
	return array_values( $products );
}

/**
 * The order a preview shows, at the status the email goes out at.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_sample_order( array $email ): WC_Order {
	$order = new WC_Order();
	$order->set_currency( get_woocommerce_currency() );
	$order->set_prices_include_tax( wc_prices_include_tax() );
	$order->set_date_created( time() - HOUR_IN_SECONDS );
	$order->set_customer_id( get_current_user_id() );

	$total = 0.0;
	foreach ( egnitech_one_sample_products() as $product ) {
		$price = (float) wc_get_price_including_tax( $product );
		$item  = new WC_Order_Item_Product();
		$item->set_props( array( 'name' => $product->get_name(), 'product_id' => $product->get_id(), 'quantity' => 1, 'subtotal' => $price, 'total' => $price ) );
		$order->add_item( $item );
		$total += $price;
	}
	$delivery = new WC_Order_Item_Shipping();
	$delivery->set_props( array( 'method_title' => __( 'Free shipping', 'egnitech-one' ), 'method_id' => 'free_shipping', 'total' => 0 ) );
	$order->add_item( $delivery );
	$order->set_total( (string) $total );

	$paid_online = 'pay' === $email['link'] || 'prepaid' === $email['only'] || 'refund' === $email['sent'];
	$by_transfer = in_array( 'on-hold', $email['at'], true ) && 'customer' === $email['to'];
	$cod         = array( 'cod', __( 'Cash on delivery', 'egnitech-one' ) );
	[ $method, $method_title ] = $by_transfer ? array( 'bacs', __( 'Direct bank transfer', 'egnitech-one' ) ) : ( $paid_online ? array( 'online', __( 'UPI', 'egnitech-one' ) ) : $cod );
	$order->set_payment_method( $method );
	$order->set_payment_method_title( $method_title );
	$order->set_status( 'pay' === $email['link'] && ! $email['at'] ? 'pending' : ( $email['at'][0] ?? 'processing' ) );

	$address = array( 'first_name' => __( 'Ananya', 'egnitech-one' ), 'last_name' => __( 'Iyer', 'egnitech-one' ), 'address_1' => __( '14 Lake View Road', 'egnitech-one' ), 'address_2' => __( 'Flat 302', 'egnitech-one' ), 'city' => 'Pune', 'state' => 'MH', 'postcode' => '411001', 'country' => 'IN' );
	$order->set_address( $address + array( 'phone' => '98200 00000', 'email' => 'ananya@example.com' ), 'billing' );
	$order->set_address( $address, 'shipping' );
	$order->update_meta_data( EGNITECH_ONE_TRACKING_META, array( 'courier' => 'Delhivery', 'number' => '1490 8123 4567', 'url' => home_url( '/' ) ) );
	return $order;
}

/**
 * The order number of the previews: an order that is not saved has none.
 */
function egnitech_one_sample_order_number( mixed $number, WC_Order $order ): mixed {
	return $order->get_id() ? $number : '1042';
}
