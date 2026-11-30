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
		<svg aria-hidden="true" focusable="false" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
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
