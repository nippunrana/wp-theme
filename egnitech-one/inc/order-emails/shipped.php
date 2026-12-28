<?php
declare(strict_types=1);

/**
 * The order status "Shipped", and the tracking number an order carries.
 *
 * WooCommerce goes from "Processing" straight to "Completed", which leaves no moment for "your parcel is on
 * its way". The status comes with the order emails (docs/built-systems/order-emails.md) and stays when they
 * are switched off again: an order whose status nobody knows drops out of WooCommerce's lists.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const EGNITECH_ONE_SHIPPED_STATUS = 'shipped';

/** Set when the order emails are switched on for the first time, and never taken away. */
const EGNITECH_ONE_SHIPPED_OPTION = 'egnitech_one_shipped_status';

/** Order meta: courier, tracking number and tracking page. */
const EGNITECH_ONE_TRACKING_META = '_egnitech_one_tracking';

/**
 * Bring the status with the first switching on.
 *
 * @param mixed $before The switch before, or its name when it is saved for the first time.
 */
function egnitech_one_bring_shipped_status( mixed $before, mixed $now ): void {
	if ( 'yes' === $now ) {
		update_option( EGNITECH_ONE_SHIPPED_OPTION, 'yes' );
	}
}
add_action( 'add_option_' . EGNITECH_ONE_ORDER_EMAILS_OPTION, 'egnitech_one_bring_shipped_status', 10, 2 );
add_action( 'update_option_' . EGNITECH_ONE_ORDER_EMAILS_OPTION, 'egnitech_one_bring_shipped_status', 10, 2 );

/**
 * An order's tracking details.
 *
 * @return array{courier: string, number: string, url: string}
 */
function egnitech_one_order_tracking( WC_Order $order ): array {
	$tracking = $order->get_meta( EGNITECH_ONE_TRACKING_META );
	return ( is_array( $tracking ) ? $tracking : array() ) + array(
		'courier' => '',
		'number'  => '',
		'url'     => '',
	);
}

if ( 'yes' !== egnitech_one_get_option( EGNITECH_ONE_SHIPPED_OPTION, '' ) ) {
	return;
}

/**
 * Tell WordPress about the status, so that the orders list counts it and can show it alone.
 *
 * @param array<string, array<string, mixed>> $statuses WooCommerce's own.
 * @return array<string, array<string, mixed>>
 */
function egnitech_one_register_shipped_status( array $statuses ): array {
	return egnitech_one_add_status_after(
		$statuses,
		'wc-processing',
		'wc-' . EGNITECH_ONE_SHIPPED_STATUS,
		array(
			'label'                     => _x( 'Shipped', 'Order status', 'egnitech-one' ),
			'public'                    => false,
			'exclude_from_search'       => false,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: number of orders. */
			'label_count'               => _n_noop( 'Shipped <span class="count">(%s)</span>', 'Shipped <span class="count">(%s)</span>', 'egnitech-one' ),
		)
	);
}
add_filter( 'woocommerce_register_shop_order_post_statuses', 'egnitech_one_register_shipped_status' );

/**
 * Offer the status wherever an order's status is chosen or named.
 *
 * @param array<string, string> $statuses Status => name.
 * @return array<string, string>
 */
function egnitech_one_name_shipped_status( array $statuses ): array {
	return egnitech_one_add_status_after( $statuses, 'wc-processing', 'wc-' . EGNITECH_ONE_SHIPPED_STATUS, _x( 'Shipped', 'Order status', 'egnitech-one' ) );
}
add_filter( 'wc_order_statuses', 'egnitech_one_name_shipped_status' );

/**
 * Let several orders be marked at once.
 *
 * @param array<string, string> $actions Action => name.
 * @return array<string, string>
 */
function egnitech_one_add_shipped_bulk_action( array $actions ): array {
	return egnitech_one_add_status_after( $actions, 'mark_processing', 'mark_' . EGNITECH_ONE_SHIPPED_STATUS, __( 'Change status to shipped', 'egnitech-one' ) );
}
add_filter( 'bulk_actions-woocommerce_page_wc-orders', 'egnitech_one_add_shipped_bulk_action' );
add_filter( 'bulk_actions-edit-shop_order', 'egnitech_one_add_shipped_bulk_action', 20 ); // Where orders are still posts; WooCommerce adds its own at 10.

/**
 * Count a shipped order wherever WooCommerce counts one that is being packed: as paid, and as a sale in
 * its reports.
 *
 * @param mixed $statuses The statuses counted, or false in a report about something else.
 */
function egnitech_one_count_shipped_status( mixed $statuses ): mixed {
	if ( is_array( $statuses ) && in_array( 'processing', $statuses, true ) ) {
		$statuses[] = EGNITECH_ONE_SHIPPED_STATUS;
	}
	return $statuses;
}
add_filter( 'woocommerce_order_is_paid_statuses', 'egnitech_one_count_shipped_status' );
add_filter( 'woocommerce_reports_order_statuses', 'egnitech_one_count_shipped_status' );

/**
 * A shipped order keeps the downloads it had while it was being packed.
 */
function egnitech_one_permit_shipped_downloads( bool $permitted, WC_Order $order ): bool {
	return $permitted || ( $order->has_status( EGNITECH_ONE_SHIPPED_STATUS ) && 'yes' === get_option( 'woocommerce_downloads_grant_access_after_payment' ) );
}
add_filter( 'woocommerce_order_is_download_permitted', 'egnitech_one_permit_shipped_downloads', 10, 2 );

// An order can be set to Shipped without ever having been at Processing. What WooCommerce does there, once
// for each order, has to happen here too.
add_action( 'woocommerce_order_status_' . EGNITECH_ONE_SHIPPED_STATUS, 'wc_maybe_reduce_stock_levels' );
add_action( 'woocommerce_order_status_' . EGNITECH_ONE_SHIPPED_STATUS, 'wc_release_stock_for_order', 11 );
add_action( 'woocommerce_order_status_' . EGNITECH_ONE_SHIPPED_STATUS, 'wc_update_total_sales_counts' );
add_action( 'woocommerce_order_status_' . EGNITECH_ONE_SHIPPED_STATUS, 'wc_update_coupon_usage_counts' );
add_action( 'woocommerce_order_status_' . EGNITECH_ONE_SHIPPED_STATUS, 'wc_downloadable_product_permissions' );

/**
 * It counts as paid from then on, too: WooCommerce's reports leave out an order without that date. Cash on
 * delivery gets it at Completed, from WooCommerce.
 *
 * @param mixed $order The order, or nothing from plugins that call this action themselves.
 */
function egnitech_one_date_shipped_as_paid( int $order_id, mixed $order = null ): void {
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
	if ( $order instanceof WC_Order && ! $order->get_date_paid() && 'cod' !== $order->get_payment_method() ) {
		$order->set_date_paid( time() );
		$order->save();
	}
}
add_action( 'woocommerce_order_status_' . EGNITECH_ONE_SHIPPED_STATUS, 'egnitech_one_date_shipped_as_paid', 10, 2 );
