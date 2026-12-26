<?php
declare(strict_types=1);

/**
 * Visitor journeys: what goes into the cart, and the order at the end.
 *
 * All of this runs in the shopper's own requests, which carry the visitor cookie.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The order's own copy of its journey: JSON, kept as long as the order. Until something is bought it
 * holds only the journey's id.
 */
const EGNITECH_ONE_JOURNEY_META = '_egnitech_one_journey';

/** Order statuses in which nothing has been bought yet, or not any more. */
const EGNITECH_ONE_UNPLACED_STATUSES = array( 'pending', 'failed', 'cancelled', 'checkout-draft', 'auto-draft', 'draft', 'trash' );

/**
 * The visitor this request comes from. Empty for staff and for anyone who is not recorded.
 */
function egnitech_one_shopper(): string {
	return egnitech_one_journeys_are_ready() && ! egnitech_one_is_staff() ? egnitech_one_visitor_id() : '';
}

/**
 * A visitor's newest visit, on a journey that is still open. Buying again right after an order is a
 * journey of its own, from the visit that has the credit for that order.
 *
 * @return array<string, mixed>|null
 */
function egnitech_one_open_visit( string $visitor ): ?array {
	$visit = egnitech_one_latest_visit( $visitor );
	if ( ! $visit || EGNITECH_ONE_STAGE_ORDERED !== (int) $visit['journey_stage'] ) {
		return $visit;
	}
	global $wpdb;
	$credited = $wpdb->get_row( $wpdb->prepare( 'SELECT v.* FROM %i j JOIN %i v ON v.id = j.last_visit WHERE j.id = %d', egnitech_one_journey_table( 'journeys' ), egnitech_one_journey_table( 'visits' ), $visit['journey_id'] ), ARRAY_A );
	return egnitech_one_start_visit( $visitor, $visit, $credited ?? $visit );
}

/**
 * Whether this request is itself a click on an ad, whose link fills the cart.
 */
function egnitech_one_is_ad_click(): bool {
	$address = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	return egnitech_one_is_campaign( egnitech_one_read_arrival( $address, (string) wp_get_raw_referer() ) );
}

/**
 * Let the ad's parameters go along when its link fills the cart and leads on to the cart or checkout
 * page, as WooCommerce's own checkout links do. The visit starts on that page, and would have no ad.
 *
 * @param mixed $url     Where the shopper is sent, if anywhere.
 * @param mixed $product The product just added. WooCommerce also runs this filter without one, for an
 *                       address it prints into every page. nginx keeps those for everyone, so nothing
 *                       about this visitor may go into them.
 */
function egnitech_one_keep_ad_in_redirect( mixed $url, mixed $product = null ): mixed {
	$page = $url ? $url : ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ? wc_get_cart_url() : '' );
	if ( ! $product || ! $page || ! egnitech_one_journeys_are_on() || ! egnitech_one_is_ad_click() ) {
		return $url;
	}
	// WordPress's own parameters name the page the link was for, and would show that one instead.
	$parameters = array_diff_key( wp_unslash( $_GET ), array( 'add-to-cart' => '' ), array_flip( $GLOBALS['wp']->public_query_vars ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- passed on as they came.
	return add_query_arg( urlencode_deep( $parameters ), $page );
}
add_filter( 'woocommerce_add_to_cart_redirect', 'egnitech_one_keep_ad_in_redirect', 20, 2 ); // After Buy Now's own.

/**
 * Note a product put into the cart, whichever button or script put it there.
 */
function egnitech_one_note_added_to_cart( mixed $key, mixed $product_id, mixed $quantity, mixed $variation_id ): void {
	$visitor = egnitech_one_shopper();
	$is_page = ! wp_doing_ajax() && ! wp_is_serving_rest_request();
	// A link that fills the cart may be the start of a new visit. The view of the page it opens starts
	// that visit and notes the cart (egnitech_one_enqueue_journey_script()).
	if ( '' === $visitor || ( $is_page && ( egnitech_one_is_ad_click() || ! egnitech_one_is_active_visit( egnitech_one_latest_visit( $visitor ) ) ) ) ) {
		return;
	}
	$visit = egnitech_one_open_visit( $visitor );
	if ( ! $visit ) {
		return;
	}
	$product = wc_get_product( $variation_id ? $variation_id : $product_id );
	$name    = egnitech_one_journey_text( $product ? $product->get_name() : '', 100 );
	egnitech_one_add_step( $visit, array( 'c' => "{$name} × {$quantity}" ), EGNITECH_ONE_STAGE_CART );
}
add_action( 'woocommerce_add_to_cart', 'egnitech_one_note_added_to_cart', 10, 4 );

/**
 * Tie a new order to the journey that led to it.
 */
function egnitech_one_link_order( int $order_id ): void {
	$visitor = egnitech_one_shopper();
	$order   = '' !== $visitor && ! egnitech_one_journey_of_order( $order_id ) ? wc_get_order( $order_id ) : null;
	$journey = $order ? egnitech_one_give_order( $visitor, $order_id ) : null;
	if ( ! $journey ) {
		return;
	}

	$order->update_meta_data( EGNITECH_ONE_JOURNEY_META, $journey['id'] );
	$order->save_meta_data();
	egnitech_one_sync_order( $order_id );
}
add_action( 'woocommerce_new_order', 'egnitech_one_link_order' );

/**
 * The same for an order made outside this site's checkout, by a one-click checkout service for
 * example: such an order arrives without the shopper's cookie, but their thank-you page has it. Only
 * for a fresh order, so that a link to an old one opened later changes nothing.
 */
function egnitech_one_link_order_on_thank_you( int $order_id ): void {
	$order   = wc_get_order( $order_id );
	$created = $order ? $order->get_date_created() : null;
	if ( $created && $created->getTimestamp() > time() - HOUR_IN_SECONDS ) {
		egnitech_one_link_order( $order_id );
	}
}
add_action( 'woocommerce_thankyou', 'egnitech_one_link_order_on_thank_you' );

/**
 * Write an order on the visitor's open journey, in place of any order there that was never paid.
 *
 * @return array<string, string|null>|null From egnitech_one_journey_of_order().
 */
function egnitech_one_give_order( string $visitor, int $order_id ): ?array {
	$visit = egnitech_one_open_visit( $visitor );
	if ( ! $visit ) {
		return null;
	}
	global $wpdb;
	$wpdb->update( egnitech_one_journey_table( 'journeys' ), array( 'order_id' => $order_id ), array( 'id' => $visit['journey_id'] ) );
	return egnitech_one_journey_of_order( $order_id );
}

/**
 * The journey of an order that was paid although a later one had taken its place: the shopper changed
 * the cart and tried again, and then the bank confirmed the first payment after all.
 *
 * @param WC_Abstract_Order $order The order, which knows its journey since it was made.
 * @return array<string, string|null>|null From egnitech_one_journey_of_order().
 */
function egnitech_one_reclaim_journey( WC_Abstract_Order $order ): ?array {
	$journey_id = (string) $order->get_meta( EGNITECH_ONE_JOURNEY_META );
	if ( ! ctype_digit( $journey_id ) ) {
		return null;
	}
	global $wpdb;
	$visitor = $wpdb->get_var( $wpdb->prepare( 'SELECT visitor FROM %i WHERE id = %d', egnitech_one_journey_table( 'journeys' ), $journey_id ) );
	return $visitor ? egnitech_one_give_order( $visitor, $order->get_id() ) : null;
}

/**
 * The journey an order belongs to.
 *
 * @return array{id: string, visits: string, first_source: string, last_source: string, order_status: string, ordered_at: string|null, order_changed_at: string|null}|null
 */
function egnitech_one_journey_of_order( int $order_id ): ?array {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT id, visits, first_source, last_source, order_status, ordered_at, order_changed_at FROM %i WHERE order_id = %d', egnitech_one_journey_table( 'journeys' ), $order_id ), ARRAY_A );
}

/**
 * Keep the journey's order status and total true to the order, less any refund, so that an order
 * marked cancelled or returned leaves the sales. Also while journeys are switched off, or it would
 * come back as one.
 *
 * The first status that means something was bought ends the journey and gives the order its own copy.
 */
function egnitech_one_sync_order( int $order_id ): void {
	// WordPress's own hooks below run for every page and post, also while WooCommerce is switched off.
	if ( ! class_exists( 'WooCommerce' ) || ! egnitech_one_has_journey_tables() ) {
		return;
	}

	$order     = wc_get_order( $order_id );
	$status    = $order ? $order->get_status() : 'trash'; // Deleted for good.
	$is_placed = ! in_array( $status, EGNITECH_ONE_UNPLACED_STATUSES, true );
	$journey   = egnitech_one_journey_of_order( $order_id );
	if ( ! $journey && $is_placed ) {
		$journey = egnitech_one_reclaim_journey( $order );
	}
	if ( ! $journey ) {
		return;
	}

	$values = array( 'order_status' => $status );
	if ( $status !== $journey['order_status'] ) {
		$values['order_changed_at'] = egnitech_one_journey_time( time() );
	}
	if ( $order ) {
		$values['order_total'] = (float) $order->get_total() - (float) $order->get_total_refunded();
	}
	$is_bought = $is_placed && null === $journey['ordered_at'];
	if ( $is_bought ) {
		$values['ordered_at'] = egnitech_one_journey_time( $order->get_date_created()->getTimestamp() );
	}

	global $wpdb;
	$wpdb->update( egnitech_one_journey_table( 'journeys' ), $values, array( 'id' => $journey['id'] ) );

	if ( $is_bought ) {
		// The visit in which it was placed. It may have been paid in a later one, from an email.
		$visit_id = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE journey_id = %d ORDER BY started_at <= %s DESC, number DESC LIMIT 1', egnitech_one_journey_table( 'visits' ), $journey['id'], $values['ordered_at'] ) );
		egnitech_one_add_step(
			array(
				'id'         => $visit_id,
				'journey_id' => $journey['id'],
				'number'     => $journey['visits'],
			),
			array(
				't' => $order->get_date_created()->getTimestamp(), // Not now: it may be paid days later.
				'o' => (string) $order->get_order_number(),
			),
			EGNITECH_ONE_STAGE_ORDERED
		);

		$copy = array(
			'first'  => $journey['first_source'],
			'final'  => $journey['last_source'],
			'visits' => egnitech_one_journey_visits( (int) $journey['id'] ),
		);
		$order->update_meta_data( EGNITECH_ONE_JOURNEY_META, wp_json_encode( $copy, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
		$order->save_meta_data();
	}
}
add_action( 'woocommerce_update_order', 'egnitech_one_sync_order' ); // Every edit and refund.
// WooCommerce does not count the bin as an edit. Coming back out of it is a change of status.
add_action( 'woocommerce_order_status_changed', 'egnitech_one_sync_order' );
add_action( 'woocommerce_trash_order', 'egnitech_one_sync_order' );
add_action( 'woocommerce_delete_order', 'egnitech_one_sync_order' );
// Where orders are still posts, the Orders screen bins and deletes them as WordPress does any post.
add_action( 'trashed_post', 'egnitech_one_sync_order' );
add_action( 'untrashed_post', 'egnitech_one_sync_order' );
add_action( 'after_delete_post', 'egnitech_one_sync_order' );

/**
 * A refund that was entered by mistake and deleted again. The order itself is not saved then.
 */
function egnitech_one_sync_order_of_refund( mixed $refund_id, mixed $order_id ): void {
	egnitech_one_sync_order( (int) $order_id );
}
add_action( 'woocommerce_refund_deleted', 'egnitech_one_sync_order_of_refund', 10, 2 );

/**
 * Forget the journey of an order whose buyer's personal data is erased (Tools > Erase Personal Data).
 */
function egnitech_one_erase_journey( WC_Order $order ): void {
	$order->delete_meta_data( EGNITECH_ONE_JOURNEY_META );
	$order->save_meta_data();
	if ( egnitech_one_has_journey_tables() ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE j, v FROM %i j LEFT JOIN %i v ON v.journey_id = j.id WHERE j.order_id = %d', egnitech_one_journey_table( 'journeys' ), egnitech_one_journey_table( 'visits' ), $order->get_id() ) );
	}
}
add_action( 'woocommerce_privacy_remove_order_personal_data', 'egnitech_one_erase_journey' );
