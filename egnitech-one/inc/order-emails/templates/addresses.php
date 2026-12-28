<?php
declare(strict_types=1);

/**
 * The addresses in the theme's emails, in the place of WooCommerce's emails/email-addresses.php. One
 * address when both are the same.
 *
 * @var WC_Order $order
 * @var bool     $sent_to_admin
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$billing  = $order->get_formatted_billing_address();
$shipping = ! wc_ship_to_billing_address_only() && $order->needs_shipping_address() ? $order->get_formatted_shipping_address() : '';
$goods    = egnitech_one_order_has_goods( $order );
$is_over  = $order->has_status( array( 'cancelled', 'refunded' ) );
$heading  = $is_over ? __( 'Delivery address', 'egnitech-one' ) : __( 'Where it goes', 'egnitech-one' );
$columns  = array();
if ( '' !== $shipping && $shipping !== $billing ) {
	$columns[] = array( 'shipping', $heading, $shipping, $order->get_shipping_phone() ?: $order->get_billing_phone(), '' );
	$columns[] = array( 'billing', __( 'Billed to', 'egnitech-one' ), $billing, $order->get_billing_phone(), $order->get_billing_email() );
} elseif ( '' !== $billing ) {
	$columns[] = array( 'billing', $goods ? $heading : __( 'Billed to', 'egnitech-one' ), $billing, $order->get_billing_phone(), $order->get_billing_email() );
}
if ( ! $columns ) {
	return;
}
?>
<table role="presentation" class="row" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
	<?php foreach ( $columns as [ $type, $title, $address, $phone, $mail ] ) : ?>
		<td class="address" valign="top" width="<?php echo 2 === count( $columns ) ? '50%' : '100%'; ?>">
			<h2 class="title"><?php echo esc_html( $title ); ?></h2>
			<p class="plain-text"><?php echo wp_kses_post( $address ); ?></p>
			<?php if ( '' !== $phone ) : ?>
				<p class="plain-text"><a class="link" href="tel:<?php echo esc_attr( (string) preg_replace( '/[^\d+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></p>
			<?php endif; ?>
			<?php if ( $sent_to_admin && '' !== $mail ) : ?>
				<p class="plain-text"><a class="link" href="mailto:<?php echo esc_attr( $mail ); ?>"><?php echo esc_html( $mail ); ?></a></p>
			<?php endif; ?>
			<?php do_action( 'woocommerce_email_customer_address_section', $type, $order, $sent_to_admin, false ); ?>
		</td>
	<?php endforeach; ?>
</tr></table>
