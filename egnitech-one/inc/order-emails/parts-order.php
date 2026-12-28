<?php
declare(strict_types=1);

/**
 * Order emails: the parts about payment, products and addresses.
 *
 * They run the same hooks as WooCommerce's own order emails, so what gateways and plugins add there (bank
 * details, tax numbers, checkout fields) is in the theme's emails too.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the buyer pays, when and how. For cash on delivery this is what decides whether a parcel is
 * accepted at the door, so it stands above the list of products.
 */
function egnitech_one_email_payment( WC_Order $order, bool $is_shop, WC_Email $sender ): void {
	if ( ! egnitech_one_has_payment( $order ) ) {
		return;
	}

	[ $first, $line ] = egnitech_one_payment_words( $order, $is_shop );
	$instructions     = egnitech_one_email_before_table( $order, $is_shop, $sender, ! $order->has_status( 'completed' ) );
	?>
	<table role="presentation" class="panel" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
		<td class="panel__cell">
			<p class="panel__title"><?php echo esc_html( $first ); ?></p>
			<?php
			if ( '' !== $instructions ) {
				echo '<div class="panel__text">' . $instructions . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Printed by gateways and plugins for WooCommerce's emails.
			} elseif ( '' !== $line ) {
				echo '<p class="panel__line">' . esc_html( $line ) . '</p>';
			}
			?>
		</td>
	</tr></table>
	<?php
}

/**
 * Whether there is anything to say about an order's payment: not when it costs nothing, all of it was
 * refunded, or it is over.
 */
function egnitech_one_has_payment( WC_Order $order ): bool {
	return (float) $order->get_remaining_refund_amount() > 0 && ! $order->has_status( array( 'cancelled', 'refunded', EGNITECH_ONE_RTO_STATUS ) );
}

/**
 * Where an order's payment stands, in words: what matters most, and a line for when no gateway says how
 * to pay.
 *
 * @return array{0: string, 1: string}
 */
function egnitech_one_payment_words( WC_Order $order, bool $is_shop ): array {
	$amount   = egnitech_one_plain_price( (float) $order->get_remaining_refund_amount(), $order );
	$method   = egnitech_one_plain_text( $order->get_payment_method_title() );
	$is_there = $order->has_status( 'completed' ); // The courier has the cash by now.

	if ( 'cod' === $order->get_payment_method() && ! $is_there ) {
		if ( $is_shop ) {
			/* translators: %s: amount of money. */
			return array( sprintf( __( 'Collect %s on delivery', 'egnitech-one' ), $amount ), $method );
		}
		return $order->has_status( EGNITECH_ONE_SHIPPED_STATUS )
			/* translators: %s: amount of money. */
			? array( sprintf( __( 'Keep %s ready for the courier', 'egnitech-one' ), $amount ), $method )
			/* translators: %s: amount of money. */
			: array( sprintf( __( 'Pay %s when your order arrives', 'egnitech-one' ), $amount ), $method );
	}

	if ( $order->is_paid() ) {
		return array(
			/* translators: %s: amount of money. */
			sprintf( __( 'Paid: %s', 'egnitech-one' ), $amount ),
			$is_shop || $is_there || ! egnitech_one_order_has_goods( $order ) ? $method : __( 'You have nothing to pay at the door.', 'egnitech-one' ),
		);
	}

	return array(
		/* translators: %s: amount of money. */
		sprintf( __( 'Still to pay: %s', 'egnitech-one' ), $amount ),
		$method,
	);
}

/**
 * What gateways and plugins print above WooCommerce's order table, which is mostly how to pay.
 *
 * @param bool $with_instructions Off after delivery: cash on delivery would still ask for the money.
 */
function egnitech_one_email_before_table( WC_Order $order, bool $is_shop, WC_Email $sender, bool $with_instructions ): string {
	$gateway    = wc_get_payment_gateway_by_order( $order );
	$is_preview = ! $order->get_id();
	$muted      = $gateway && ( $is_preview || ! $with_instructions ) && remove_action( 'woocommerce_email_before_order_table', array( $gateway, 'email_instructions' ) );

	ob_start();
	if ( $muted && $with_instructions && ! $is_shop ) {
		// A gateway reads the order from the database, where the order of a preview is not.
		echo wp_kses_post( wpautop( $gateway->instructions ?? '' ) );
		echo 'bacs' === $gateway->id ? '<p><strong>' . esc_html__( '(Your bank details from WooCommerce are printed here.)', 'egnitech-one' ) . '</strong></p>' : '';
	}
	do_action( 'woocommerce_email_before_order_table', $order, $is_shop, false, $sender );
	$html = trim( (string) ob_get_clean() );

	if ( $muted ) {
		add_action( 'woocommerce_email_before_order_table', array( $gateway, 'email_instructions' ), 10, 3 );
	}
	return $html;
}

/**
 * The amount that was refunded.
 */
function egnitech_one_email_refund( WC_Order $order, WC_Order_Refund $refund ): void {
	$amount = egnitech_one_plain_price( (float) $refund->get_amount(), $order );
	?>
	<table role="presentation" class="panel panel--center" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="panel__cell" align="center">
		<p class="refund-amount"><?php echo esc_html( $amount ); ?></p>
		<p class="panel__line">
			<?php
			if ( (float) $refund->get_amount() < (float) $order->get_total() ) {
				/* translators: %s: amount of money. */
				echo esc_html( sprintf( __( 'refunded of the %s you paid', 'egnitech-one' ), egnitech_one_plain_price( (float) $order->get_total(), $order ) ) );
			} else {
				esc_html_e( 'refunded in full', 'egnitech-one' );
			}
			?>
		</p>
	</td></tr></table>
	<?php
}

/**
 * The products of an order, without the sums under them.
 */
function egnitech_one_email_items( WC_Order $order, bool $is_shop ): void {
	?>
	<h2 class="title"><?php esc_html_e( 'In this order', 'egnitech-one' ); ?></h2>
	<table class="items" width="100%" cellpadding="0" cellspacing="0" border="0"><?php egnitech_one_email_item_rows( $order, $is_shop ); ?></table>
	<?php
}

/**
 * One table row for each product, with the filters and actions of WooCommerce's own rows.
 */
function egnitech_one_email_item_rows( WC_Order $order, bool $is_shop ): void {
	$photos = egnitech_one_email_design()['photos'];

	foreach ( $order->get_items() as $item_id => $item ) {
		if ( ! apply_filters( 'woocommerce_order_item_visible', true, $item ) ) {
			continue;
		}
		$product  = $item->get_product();
		$quantity = (int) $item->get_quantity();
		$left     = $quantity + (int) $order->get_qty_refunded_for_item( $item_id ); // The second number is negative.
		$shown    = $left < $quantity ? '<del>' . $quantity . '</del> ' . $left : (string) $quantity;

		// The name in two lines, as on the shop page, unless a plugin has its own idea of it.
		$name = apply_filters( 'woocommerce_order_item_name', $item->get_name(), $item, false );
		$rest = '';
		if ( $name === $item->get_name() ) {
			[ $name, $rest ] = egnitech_one_split_name( $name );
		}
		?>
		<tr class="<?php echo esc_attr( apply_filters( 'woocommerce_order_item_class', 'item', $item, $order ) ); ?>">
			<?php if ( $photos && $product ) : ?>
				<td class="item__photo" width="72" valign="top"><?php echo wp_kses_post( apply_filters( 'woocommerce_order_item_thumbnail', egnitech_one_email_photo( $product, 72 ), $item ) ); ?></td>
			<?php endif; ?>
			<td class="item__words" valign="top"<?php echo $photos && ! $product ? ' colspan="2"' : ''; ?>>
				<p class="item__name"><?php echo wp_kses_post( $name ); ?></p>
				<?php if ( '' !== $rest ) : ?>
					<p class="small"><?php echo wp_kses_post( $rest ); ?></p>
				<?php endif; ?>
				<?php if ( $is_shop && $product && $product->get_sku() ) : ?>
					<p class="small">
						<?php
						/* translators: %s: article number. */
						echo esc_html( sprintf( __( 'SKU: %s', 'egnitech-one' ), $product->get_sku() ) );
						?>
					</p>
				<?php endif; ?>
				<?php
				do_action( 'woocommerce_order_item_meta_start', $item_id, $item, $order, false );
				$meta = wc_display_item_meta( $item, array( 'before' => '', 'after' => '', 'separator' => '<br>', 'echo' => false, 'label_before' => '<span>', 'label_after' => ':</span> ' ) );
				if ( '' !== trim( $meta ) ) {
					echo '<div class="small">' . wp_kses( $meta, array( 'br' => array(), 'span' => array(), 'a' => array( 'href' => true ) ) ) . '</div>';
				}
				do_action( 'woocommerce_order_item_meta_end', $item_id, $item, $order, false );
				?>
				<p class="small">
					<?php
					/* translators: %s: number of items. */
					echo wp_kses_post( sprintf( __( 'Quantity: %s', 'egnitech-one' ), (string) apply_filters( 'woocommerce_email_order_item_quantity', $shown, $item ) ) );
					?>
				</p>
				<?php
				if ( ! $is_shop && $product && $order->is_paid() && $product->get_purchase_note() ) {
					echo '<div class="small">' . wp_kses_post( wpautop( do_shortcode( $product->get_purchase_note() ) ) ) . '</div>';
				}
				?>
			</td>
			<td class="item__price" valign="top" align="<?php echo is_rtl() ? 'left' : 'right'; ?>"><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $item ) ); ?></td>
		</tr>
		<?php
	}
}

/**
 * The products with their sums, and what plugins add to an order email. The table itself is
 * templates/order-details.php, which WooCommerce prints.
 */
function egnitech_one_email_order( WC_Order $order, bool $is_shop, WC_Email $sender ): void {
	do_action( 'woocommerce_email_order_details', $order, $is_shop, false, $sender );
	do_action( 'woocommerce_email_order_meta', $order, $is_shop, false, $sender );
}

/**
 * Where the order goes, through templates/addresses.php. While it can still be changed, the buyer is
 * asked to check it: a wrong address is a parcel that comes back.
 */
function egnitech_one_email_address( WC_Order $order, bool $is_shop, WC_Email $sender ): void {
	do_action( 'woocommerce_email_customer_details', $order, $is_shop, false, $sender );

	/* translators: %s: order number. */
	$link = egnitech_one_message_link( sprintf( __( 'Hello, please correct the address of my order #%s:', 'egnitech-one' ), $order->get_order_number() ) );
	if ( ! $is_shop && '' !== $link && $order->has_status( array( 'processing', 'on-hold' ) ) && egnitech_one_order_has_goods( $order ) ) {
		echo '<p class="small small--after">' . esc_html__( 'Something to correct?', 'egnitech-one' ) . ' <a class="link" href="' . esc_url( $link, array( 'https', 'mailto' ) ) . '">' . esc_html__( 'Tell us now', 'egnitech-one' ) . '</a></p>';
	}
}
