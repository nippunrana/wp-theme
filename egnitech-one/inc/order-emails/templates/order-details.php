<?php
declare(strict_types=1);

/**
 * The order table of the theme's emails, in the place of WooCommerce's emails/email-order-details.php.
 * It stays out of a "woocommerce" folder on purpose: WooCommerce would use it with the emails switched off.
 *
 * @var WC_Order $order
 * @var bool     $sent_to_admin
 * @var WC_Email $email
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! in_array( 'payment', egnitech_one_email_in_hand()['parts'], true ) || ! egnitech_one_has_payment( $order ) ) {
	echo egnitech_one_email_before_table( $order, $sent_to_admin, $email, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Printed by plugins for WooCommerce's emails.
}

add_filter( 'woocommerce_order_shipping_to_display_shipped_via', '__return_false' );
$totals = $order->get_order_item_totals();
remove_filter( 'woocommerce_order_shipping_to_display_shipped_via', '__return_false' );
?>
<table role="presentation" class="row" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
	<td valign="bottom"><h2 class="title"><?php echo esc_html( $sent_to_admin ? __( 'What they ordered', 'egnitech-one' ) : __( 'What you ordered', 'egnitech-one' ) ); ?></h2></td>
	<?php if ( $order->get_date_created() ) : ?>
		<td class="title__aside" valign="bottom"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></td>
	<?php endif; ?>
</tr></table>
<table class="items" width="100%" cellpadding="0" cellspacing="0" border="0"><?php egnitech_one_email_item_rows( $order, $sent_to_admin ); ?></table>
<table class="sums" width="100%" cellpadding="0" cellspacing="0" border="0">
	<?php
	foreach ( $totals as $key => $row ) :
		// A free method prints its own name twice; "Free" says it in one word.
		$is_free = 'shipping' === $key && $order->has_shipping_method( 'free_shipping' ) && ! (float) $order->get_shipping_total();
		$class   = 'order_total' === $key ? 'sum sum--total' : 'sum';
		?>
		<tr>
			<th class="<?php echo esc_attr( $class ); ?>" scope="row" align="<?php echo is_rtl() ? 'right' : 'left'; ?>"><?php echo wp_kses_post( rtrim( $row['label'], ':' ) ); ?></th>
			<td class="<?php echo esc_attr( $class ); ?>" align="<?php echo is_rtl() ? 'left' : 'right'; ?>"><?php echo $is_free ? esc_html__( 'Free', 'egnitech-one' ) : wp_kses_post( $row['value'] ); ?></td>
		</tr>
	<?php endforeach; ?>
</table>
<?php if ( $order->get_customer_note() ) : ?>
	<h2 class="title"><?php echo esc_html( $sent_to_admin ? __( 'Note from the customer', 'egnitech-one' ) : __( 'Your note', 'egnitech-one' ) ); ?></h2>
	<p class="plain-text"><?php echo wp_kses( nl2br( wc_wptexturize_order_note( $order->get_customer_note() ) ), array( 'br' => array() ) ); ?></p>
<?php endif; ?>
<?php
do_action( 'woocommerce_email_after_order_table', $order, $sent_to_admin, false, $email );
