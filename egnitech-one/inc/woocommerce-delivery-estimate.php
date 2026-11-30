<?php
declare(strict_types=1);

/**
 * Product page delivery estimate: "Get this product by …" above the quantity and Buy Now row.
 *
 * The date range is filled in by patterns/single-product-details/delivery-estimate.js from the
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
		<img class="egnitech-delivery-estimate-icon" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/delivery-van.webp' ) ); ?>" width="360" height="258" alt="" decoding="async" />
		<div class="egnitech-delivery-estimate-text">
			<p class="egnitech-delivery-estimate-date">
				<?php
				printf(
					/* translators: %s: delivery date range, filled in by script, e.g. "12th to 14th December". */
					esc_html__( 'Get this product by %s', 'egnitech-one' ),
					'<strong class="egnitech-delivery-estimate-range"></strong>'
				);
				?>
			</p>
			<p class="egnitech-delivery-estimate-note"><?php esc_html_e( 'Exact delivery date will be shown when you enter your PIN code at checkout.', 'egnitech-one' ); ?></p>
		</div>
	</div>
	<?php
}
add_action( 'woocommerce_before_add_to_cart_form', 'egnitech_one_render_delivery_estimate', 20 );
