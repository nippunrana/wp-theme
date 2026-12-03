<?php
declare(strict_types=1);

/**
 * Product page delivery estimate: "Get it by …" above the quantity and Buy Now row.
 *
 * The delivery date is filled in by patterns/single-product-details/delivery-estimate.js from the
 * shopper's own clock. The page is cached whole for every visitor, so a date printed here would
 * freeze into the cache (docs/built-systems/woocommerce-product-page.md).
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print the delivery estimate under the bulk-discount box (priority 15 on the same hook).
 */
function egnitech_one_render_delivery_estimate(): void {
	$product = wc_get_product( get_the_ID() );
	if ( ! $product || ! $product->needs_shipping() ) {
		return;
	}
	?>
	<div class="egnitech-delivery-estimate">
		<img class="egnitech-delivery-estimate-icon" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/animated-deliveryvan.webp' ) ); ?>" width="48" height="48" alt="" decoding="async" />
		<div class="egnitech-delivery-estimate-text">
			<p class="egnitech-delivery-estimate-date">
				<?php
				printf(
					/* translators: %s: estimated delivery date, filled in by script, e.g. "Thursday, 4th December". */
					esc_html__( 'Get it by %s', 'egnitech-one' ),
					'<strong class="egnitech-delivery-estimate-range"></strong>'
				);
				?>
			</p>
			<p class="egnitech-delivery-estimate-note">
				<span class="egnitech-delivery-estimate-note-long"><?php esc_html_e( 'Exact delivery date will be shown when you enter your PIN code at checkout.', 'egnitech-one' ); ?></span>
				<span class="egnitech-delivery-estimate-note-short"><?php esc_html_e( 'Exact date via PIN code at checkout.', 'egnitech-one' ); ?></span>
			</p>
		</div>
	</div>
	<?php
}
add_action( 'woocommerce_before_add_to_cart_form', 'egnitech_one_render_delivery_estimate', 20 );
