<?php
declare(strict_types=1);

/**
 * "Returned (RTO)", an order status for a parcel that was sent, not delivered, and came back to the
 * shop: returned to origin. WooCommerce has none, and Cancelled is for orders that were never sent.
 * The visitor journeys show the two apart (docs/built-systems/visitor-journeys.md).
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const EGNITECH_ONE_RTO_STATUS = 'rto';

/**
 * Put the status into one of WooCommerce's lists, right after Cancelled. A list without Cancelled,
 * such as the actions in the bin, stays as it is.
 *
 * @param array<string, mixed> $list      WooCommerce's list.
 * @param string               $cancelled Cancelled's key in it.
 * @param string               $key       The key to add.
 * @param mixed                $value     What to add.
 * @return array<string, mixed>
 */
function egnitech_one_add_after_cancelled( array $list, string $cancelled, string $key, mixed $value ): array {
	$place = array_search( $cancelled, array_keys( $list ), true );
	return false === $place ? $list : array_slice( $list, 0, $place + 1 ) + array( $key => $value ) + $list;
}

/**
 * Tell WordPress about the status, so that the orders list counts it and can show it alone.
 *
 * @param array<string, array<string, mixed>> $statuses WooCommerce's own.
 * @return array<string, array<string, mixed>>
 */
function egnitech_one_register_rto_status( array $statuses ): array {
	return egnitech_one_add_after_cancelled(
		$statuses,
		'wc-cancelled',
		'wc-' . EGNITECH_ONE_RTO_STATUS,
		array(
			'label'                     => _x( 'Returned (RTO)', 'Order status', 'egnitech-one' ),
			'public'                    => false,
			'exclude_from_search'       => false,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: number of orders. */
			'label_count'               => _n_noop( 'Returned (RTO) <span class="count">(%s)</span>', 'Returned (RTO) <span class="count">(%s)</span>', 'egnitech-one' ),
		)
	);
}
add_filter( 'woocommerce_register_shop_order_post_statuses', 'egnitech_one_register_rto_status' );

/**
 * Offer the status wherever an order's status is chosen or named.
 *
 * @param array<string, string> $statuses Status => name.
 * @return array<string, string>
 */
function egnitech_one_name_rto_status( array $statuses ): array {
	return egnitech_one_add_after_cancelled( $statuses, 'wc-cancelled', 'wc-' . EGNITECH_ONE_RTO_STATUS, _x( 'Returned (RTO)', 'Order status', 'egnitech-one' ) );
}
add_filter( 'wc_order_statuses', 'egnitech_one_name_rto_status' );

/**
 * Let several orders be marked at once, from a courier's list for example. WooCommerce carries out
 * any "mark_" action whose status it knows.
 *
 * @param array<string, string> $actions Action => name.
 * @return array<string, string>
 */
function egnitech_one_add_rto_bulk_action( array $actions ): array {
	return egnitech_one_add_after_cancelled( $actions, 'mark_cancelled', 'mark_' . EGNITECH_ONE_RTO_STATUS, __( 'Change status to returned (RTO)', 'egnitech-one' ) );
}
add_filter( 'bulk_actions-woocommerce_page_wc-orders', 'egnitech_one_add_rto_bulk_action' );
add_filter( 'bulk_actions-edit-shop_order', 'egnitech_one_add_rto_bulk_action', 20 ); // Where orders are still posts; WooCommerce adds its own at 10.

/**
 * Leave returned orders out of WooCommerce's own reports, as it does with cancelled ones.
 *
 * @param list<string> $statuses The statuses left out.
 * @return list<string>
 */
function egnitech_one_exclude_rto_from_reports( array $statuses ): array {
	$statuses[] = EGNITECH_ONE_RTO_STATUS;
	return $statuses;
}
add_filter( 'woocommerce_analytics_excluded_order_statuses', 'egnitech_one_exclude_rto_from_reports' );

// The goods are back, so they count as stock again, as they do for a cancelled order.
add_action( 'woocommerce_order_status_' . EGNITECH_ONE_RTO_STATUS, 'wc_maybe_increase_stock_levels' );

/**
 * Take the order off its products' sales counts too, which the shop page picks its best seller by.
 * WooCommerce does this for its own Cancelled only, and counts the order again by itself when it goes
 * back to Processing. A coupon stays used, as it does after a refund.
 */
function egnitech_one_uncount_returned_sales( int $order_id ): void {
	$order  = wc_get_order( $order_id ); // Read afresh: WooCommerce notes "counted" on a copy of its own.
	$orders = $order->get_data_store();
	if ( ! $orders->get_recorded_sales( $order ) ) {
		return;
	}
	$products = WC_Data_Store::load( 'product' );
	foreach ( $order->get_items() as $item ) {
		if ( $item->get_product_id() ) {
			$products->update_product_sales( $item->get_product_id(), absint( $item->get_quantity() ), 'decrease' );
		}
	}
	$orders->set_recorded_sales( $order, false );
}
add_action( 'woocommerce_order_status_' . EGNITECH_ONE_RTO_STATUS, 'egnitech_one_uncount_returned_sales' );
