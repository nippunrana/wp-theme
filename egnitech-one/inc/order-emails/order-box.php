<?php
declare(strict_types=1);

/**
 * The tracking box on an order's screen in wp-admin: courier, tracking number and tracking page, and one
 * button that sets the order to Shipped, which sends the tracking email.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Each courier used so far with its tracking page, "{number}" standing for the tracking number. */
const EGNITECH_ONE_COURIERS_OPTION = 'egnitech_one_couriers';

/**
 * Add the box to orders that hold something to send.
 *
 * @param string $screen The screen's id.
 * @param mixed  $order  The order, or its post where orders are still posts.
 */
function egnitech_one_add_tracking_box( string $screen, mixed $order ): void {
	if ( wc_get_page_screen_id( 'shop-order' ) !== $screen ) {
		return;
	}
	$order = $order instanceof WP_Post ? wc_get_order( $order->ID ) : $order;
	if ( $order instanceof WC_Order && ! $order->has_status( 'auto-draft' ) && egnitech_one_order_has_goods( $order ) ) {
		add_meta_box( 'egnitech-one-tracking', __( 'Tracking', 'egnitech-one' ), static fn() => egnitech_one_render_tracking_box( $order ), $screen, 'side', 'high' );
	}
}
add_action( 'add_meta_boxes', 'egnitech_one_add_tracking_box', 10, 2 );

/**
 * Print the box.
 */
function egnitech_one_render_tracking_box( WC_Order $order ): void {
	$tracking = egnitech_one_order_tracking( $order );
	$sends    = egnitech_one_email_is_on( egnitech_one_email_journey()['shipped'] );
	?>
	<p>
		<label for="egnitech-one-courier"><?php esc_html_e( 'Courier', 'egnitech-one' ); ?></label>
		<input type="text" class="widefat" id="egnitech-one-courier" name="egnitech_one_tracking[courier]" value="<?php echo esc_attr( $tracking['courier'] ); ?>" list="egnitech-one-couriers" autocomplete="off">
		<datalist id="egnitech-one-couriers">
			<?php foreach ( array_keys( (array) get_option( EGNITECH_ONE_COURIERS_OPTION, array() ) ) as $courier ) : ?>
				<option value="<?php echo esc_attr( (string) $courier ); ?>"></option>
			<?php endforeach; ?>
		</datalist>
	</p>
	<p>
		<label for="egnitech-one-number"><?php esc_html_e( 'Tracking number', 'egnitech-one' ); ?></label>
		<input type="text" class="widefat" id="egnitech-one-number" name="egnitech_one_tracking[number]" value="<?php echo esc_attr( $tracking['number'] ); ?>" autocomplete="off">
	</p>
	<p>
		<label for="egnitech-one-tracking-url"><?php esc_html_e( 'Link to the tracking page', 'egnitech-one' ); ?></label>
		<input type="url" class="widefat" id="egnitech-one-tracking-url" name="egnitech_one_tracking[url]" value="<?php echo esc_attr( $tracking['url'] ); ?>" placeholder="https://" autocomplete="off">
		<span class="description"><?php esc_html_e( 'Paste it once for each courier. After that, leave it empty and it is made from the number.', 'egnitech-one' ); ?></span>
	</p>
	<?php if ( $order->has_status( array( 'pending', 'on-hold', 'processing' ) ) ) : ?>
		<p><button type="submit" class="button button-primary" name="egnitech_one_ship_now" value="1"><?php echo esc_html( $sends ? __( 'Mark as shipped and email the customer', 'egnitech-one' ) : __( 'Mark as shipped', 'egnitech-one' ) ); ?></button></p>
	<?php elseif ( $sends && $order->has_status( EGNITECH_ONE_SHIPPED_STATUS ) ) : ?>
		<p class="description"><?php esc_html_e( 'With a new number, the customer gets the tracking email again when you save the order.', 'egnitech-one' ); ?></p>
	<?php endif; ?>
	<?php
}

/**
 * Save the box. Before WooCommerce saves the order's status (40), so that the email that follows from the
 * status already has the number.
 */
function egnitech_one_save_tracking( int $order_id ): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce checks its own before this action.
	$order = wc_get_order( $order_id );
	if ( ! $order instanceof WC_Order || ! isset( $_POST['egnitech_one_tracking'] ) || ! is_array( $_POST['egnitech_one_tracking'] ) ) {
		return;
	}
	$posted   = wp_unslash( $_POST['egnitech_one_tracking'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Below.
	$before   = egnitech_one_order_tracking( $order );
	$tracking = egnitech_one_complete_tracking(
		$before,
		sanitize_text_field( (string) ( $posted['courier'] ?? '' ) ),
		sanitize_text_field( (string) ( $posted['number'] ?? '' ) ),
		esc_url_raw( trim( (string) ( $posted['url'] ?? '' ) ), array( 'http', 'https' ) )
	);
	if ( $tracking !== $before ) {
		$order->update_meta_data( EGNITECH_ONE_TRACKING_META, $tracking );
		$order->save_meta_data();
	}

	// Both after WooCommerce has saved the rest of the order.
	if ( isset( $_POST['egnitech_one_ship_now'] ) ) {
		add_action( 'woocommerce_process_shop_order_meta', 'egnitech_one_ship_order', 60 );
	} elseif ( '' !== $tracking['number'] && $tracking['number'] !== $before['number'] && $order->has_status( EGNITECH_ONE_SHIPPED_STATUS ) ) {
		add_action( 'woocommerce_process_shop_order_meta', 'egnitech_one_send_new_number', 60 );
	}
	// phpcs:enable
}
add_action( 'woocommerce_process_shop_order_meta', 'egnitech_one_save_tracking', 30 );

/**
 * Tracking details with the link made from the number where the shop used this courier before. A link that
 * holds the number teaches how the courier's links are made.
 *
 * @param array{courier: string, number: string, url: string} $before What was saved until now.
 * @return array{courier: string, number: string, url: string}
 */
function egnitech_one_complete_tracking( array $before, string $courier, string $number, string $url ): array {
	$digits = (string) preg_replace( '/\s+/', '', $number );
	$old    = (string) preg_replace( '/\s+/', '', $before['number'] );
	if ( $url === $before['url'] ) {
		// Nobody touched the link, so it still leads to the parcel that was here before.
		$is_gone = ! egnitech_one_is_same_courier( $before['courier'], $courier ) || ( '' !== $old && '' === $digits );
		$url     = $is_gone ? '' : str_replace( $old, $digits, $url );
	}
	$couriers = (array) get_option( EGNITECH_ONE_COURIERS_OPTION, array() );
	if ( '' !== $courier && '' !== $digits && str_contains( $url, $digits ) ) {
		$learned = str_replace( $digits, '{number}', $url );
		if ( ( $couriers[ $courier ] ?? '' ) !== $learned ) {
			update_option( EGNITECH_ONE_COURIERS_OPTION, array( $courier => $learned ) + $couriers, false );
		}
	} elseif ( '' === $url && '' !== $digits && isset( $couriers[ $courier ] ) ) {
		$url = str_replace( '{number}', rawurlencode( $digits ), $couriers[ $courier ] );
	}
	return array(
		'courier' => $courier,
		'number'  => $number,
		'url'     => $url,
	);
}

/**
 * Whether a courier's name was only written better: "Delhivry" is Delhivery, but "DHL" is not DPD.
 */
function egnitech_one_is_same_courier( string $before, string $now ): bool {
	[ $before, $now ] = array_map( static fn( string $name ): string => strtolower( (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', $name ) ), array( $before, $now ) );
	similar_text( $before, $now, $percent );
	return $percent >= 80 || str_starts_with( $before, $now ) || str_starts_with( $now, $before );
}

/**
 * Set the order to Shipped. The email follows from that.
 */
function egnitech_one_ship_order( int $order_id ): void {
	$order = wc_get_order( $order_id );
	if ( $order instanceof WC_Order && ! $order->has_status( EGNITECH_ONE_SHIPPED_STATUS ) ) {
		$order->update_status( EGNITECH_ONE_SHIPPED_STATUS, '', true );
	}
}

/**
 * Tell the customer the new tracking number of an order that was already on its way. An email that still
 * waits will have it by itself.
 */
function egnitech_one_send_new_number( int $order_id ): void {
	$order = wc_get_order( $order_id );
	if ( $order instanceof WC_Order && $order->has_status( EGNITECH_ONE_SHIPPED_STATUS ) && ! as_has_scheduled_action( EGNITECH_ONE_EMAIL_ACTION, array( $order_id, 'shipped' ) ) ) {
		egnitech_one_send_if_due( $order, 'shipped' );
	}
}
