<?php
declare(strict_types=1);

/**
 * What the cart drawer says: each product's starred trust badges in place of its short
 * description, and under the subtotal, what the price already includes and what checkout adds.
 *
 * Both travel with WooCommerce's own cart answer (the Store API), never in the page: pages are
 * cached whole, and the cart is different for every shopper.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Theme Options setting holding the shop's own words about discounts, and its length. Empty by default. */
const EGNITECH_ONE_CART_DISCOUNT_NOTE_OPTION = 'egnitech_one_woocommerce_cart_discount_note';
const EGNITECH_ONE_CART_DISCOUNT_NOTE_LIMIT  = 90;

/**
 * The discount line of a shop that has not written its own.
 */
function egnitech_one_default_cart_discount_note(): string {
	return __( 'Any additional discount is calculated at checkout.', 'egnitech-one' );
}

/**
 * Cleans the discount line. Runs on save and again on every read. The default line, which Theme
 * Options shows in the field, is stored as '': it then follows the shop's coupon setting and language.
 */
function egnitech_one_sanitize_cart_discount_note( mixed $note ): string {
	$note = egnitech_one_featured_review_line( $note, EGNITECH_ONE_CART_DISCOUNT_NOTE_LIMIT );
	return egnitech_one_default_cart_discount_note() === $note ? '' : $note;
}

/**
 * Adds the theme's data to WooCommerce's cart answer.
 */
function egnitech_one_register_cart_drawer_data(): void {
	if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
		return;
	}

	$text = array(
		'type'     => 'string',
		'context'  => array( 'view', 'edit' ),
		'readonly' => true,
	);

	woocommerce_store_api_register_endpoint_data(
		array(
			'endpoint'        => 'cart-item',
			'namespace'       => 'egnitech-one',
			// A variation shows the badges of its product.
			'data_callback'   => static fn( array $cart_item ): array => array(
				'badges' => egnitech_one_render_cart_trust_badges( $cart_item['product_id'] ),
				'was'    => egnitech_one_cart_line_old_price( $cart_item ),
			),
			'schema_callback' => static fn(): array => array(
				'badges' => $text,
				'was'    => $text,
			),
			'schema_type'     => ARRAY_A,
		)
	);

	woocommerce_store_api_register_endpoint_data(
		array(
			'endpoint'        => 'cart',
			'namespace'       => 'egnitech-one',
			'data_callback'   => 'egnitech_one_cart_cost_notes',
			'schema_callback' => static fn(): array => array(
				'included' => $text,
				'later'    => $text,
			),
			'schema_type'     => ARRAY_A,
		)
	);
}
add_action( 'init', 'egnitech_one_register_cart_drawer_data' );

/**
 * The two sentences under the drawer's subtotal: what the price already covers, and what is
 * still worked out at checkout. Either can be ''. The shop's own discount line, when it has one,
 * takes the place of every mention of discounts.
 *
 * @return array{included: string, later: string}
 */
function egnitech_one_cart_cost_notes(): array {
	$cart = WC()->cart;
	if ( ! $cart || $cart->is_empty() ) {
		return array(
			'included' => '',
			'later'    => '',
		);
	}

	$ships          = $cart->needs_shipping();
	$ships_free     = $ships && egnitech_one_cart_ships_free( $cart );
	$shipping_later = $ships && ! $ships_free;

	// Only prices entered with tax stay the same for every address. Shown without it, checkout adds it.
	$tax_included = wc_tax_enabled() && wc_prices_include_tax() && $cart->display_prices_including_tax();
	$tax_later    = wc_tax_enabled() && ! $tax_included;

	$note    = egnitech_one_sanitize_cart_discount_note( egnitech_one_get_option( EGNITECH_ONE_CART_DISCOUNT_NOTE_OPTION, '' ) );
	$coupons = '' === $note && wc_coupons_enabled();

	$later = match ( true ) {
		$shipping_later && $tax_later && $coupons => __( 'Shipping, taxes, and discounts calculated at checkout.', 'egnitech-one' ),
		$shipping_later && $tax_later             => __( 'Shipping and taxes calculated at checkout.', 'egnitech-one' ),
		$shipping_later && $coupons               => __( 'Shipping and discounts calculated at checkout.', 'egnitech-one' ),
		$shipping_later                           => __( 'Shipping calculated at checkout.', 'egnitech-one' ),
		$tax_later && $coupons                    => __( 'Taxes and discounts calculated at checkout.', 'egnitech-one' ),
		$tax_later                                => __( 'Taxes calculated at checkout.', 'egnitech-one' ),
		$coupons                                  => egnitech_one_default_cart_discount_note(),
		default                                   => '',
	};

	return array(
		'included' => match ( true ) {
			$ships_free && $tax_included => __( 'Free shipping on this order. Price includes all taxes.', 'egnitech-one' ),
			$ships_free                  => __( 'Free shipping on this order.', 'egnitech-one' ),
			$tax_included                => __( 'Price includes all taxes.', 'egnitech-one' ),
			default                      => '',
		},
		'later'    => trim( $later . ' ' . $note ),
	);
}

/**
 * Whether delivery of this cart is free, as far as can be promised now.
 *
 * With a full address, it is what checkout will charge. Without one, WooCommerce guesses the
 * shop's own region, and a shopper elsewhere could still be charged. So delivery must then be
 * free in every shipping zone the shop delivers to.
 */
function egnitech_one_cart_ships_free( \WC_Cart $cart ): bool {
	$pickup = array( 'local_pickup', 'pickup_location' );

	if ( WC()->customer->has_full_shipping_address() ) {
		$rates = $cart->get_shipping_methods();
		return $rates
			&& count( $rates ) === count( $cart->get_shipping_packages() )
			&& array_all( $rates, static fn( \WC_Shipping_Rate $rate ): bool => 0.0 === (float) $rate->get_cost() && ! in_array( $rate->get_method_id(), $pickup, true ) );
	}

	$delivers = false;
	foreach ( array( 0, ...array_keys( WC_Shipping_Zones::get_zones() ) ) as $zone_id ) {
		$methods = array_filter(
			( new WC_Shipping_Zone( $zone_id ) )->get_shipping_methods( true ),
			static fn( \WC_Shipping_Method $method ): bool => ! in_array( $method->id, $pickup, true )
		);
		if ( ! $methods ) {
			continue; // The shop does not deliver there.
		}

		$delivers = true;
		foreach ( $cart->get_shipping_packages() as $package ) {
			if ( ! egnitech_one_zone_ships_free( $methods, $package ) ) {
				return false;
			}
		}
	}
	return $delivers;
}

/**
 * Whether the first method that offers a price for this package, which is the one checkout
 * selects, is free. A courier plugin's method counts as not free: its price needs an address.
 *
 * @param array<int, \WC_Shipping_Method> $methods A zone's delivery methods, in the shop's order.
 * @param array<string, mixed>            $package A package from WC_Cart::get_shipping_packages().
 */
function egnitech_one_zone_ships_free( array $methods, array $package ): bool {
	foreach ( $methods as $method ) {
		if ( ! in_array( $method->id, array( 'free_shipping', 'flat_rate' ), true ) ) {
			return false;
		}
		$rates = $method->get_rates_for_package( $package );
		if ( $rates ) {
			return 0.0 === (float) reset( $rates )->get_cost();
		}
	}
	return false;
}

/**
 * What a cart line would cost without its discount, as text, or '' when it has none. WooCommerce
 * gives the old price of one piece only, which does not add up beside the price of two.
 *
 * @param array<string, mixed> $cart_item An item of WC_Cart::get_cart().
 */
function egnitech_one_cart_line_old_price( array $cart_item ): string {
	$product = $cart_item['data'];
	$regular = (float) $product->get_regular_price();
	if ( $regular <= (float) $product->get_price() ) {
		return '';
	}

	$line = array(
		'qty'   => $cart_item['quantity'],
		'price' => $regular,
	);
	$old = WC()->cart->display_prices_including_tax() ? wc_get_price_including_tax( $product, $line ) : wc_get_price_excluding_tax( $product, $line );
	return html_entity_decode( wp_strip_all_tags( wc_price( $old ) ), ENT_QUOTES, 'UTF-8' );
}

/**
 * Adds two things to each of the drawer's product rows: the badges, above WooCommerce's short
 * description, and the line's old price beside its total. assets/css/cart-drawer.css lays the row out.
 * If an update of WooCommerce changes the rows' markup, its own description and prices simply stay.
 */
function egnitech_one_add_cart_drawer_badges( string $block_content ): string {
	$badges_js = 'assets/js/cart-drawer-badges.js';
	$css       = 'assets/css/cart-drawer.css';
	wp_enqueue_style( 'egnitech-one-cart-drawer', get_theme_file_uri( $css ), array(), egnitech_one_asset_version( get_theme_file_path( $css ) ) );
	wp_enqueue_script_module(
		'egnitech-one/cart-drawer-badges',
		get_theme_file_uri( $badges_js ),
		array( '@wordpress/interactivity' ),
		egnitech_one_asset_version( get_theme_file_path( $badges_js ) )
	);

	$details = '<div class="wc-block-components-product-metadata">';
	$total   = '<div class="wc-block-cart-item__total-price-and-sale-badge-wrapper">';
	return str_replace(
		array( $details, $total ),
		array(
			'<div class="egnitech-cart-badges" data-wp-watch="egnitech-one/cart-drawer::callbacks.showBadges"></div>' . $details,
			$total . '<del class="egnitech-cart-was notranslate" translate="no" data-wp-text="state.cartItem.extensions.egnitech-one.was"></del>',
		),
		$block_content
	);
}
add_filter( 'render_block_woocommerce/mini-cart-products-table-block', 'egnitech_one_add_cart_drawer_badges' );

/**
 * Puts the theme's two sentences where WooCommerce prints "Shipping, taxes, and discounts
 * calculated at checkout.", which it says whatever the cart really costs.
 */
function egnitech_one_replace_cart_drawer_cost_note( string $block_content ): string {
	$notes = '<div class="wc-block-components-totals-item__description egnitech-cart-costs">'
		. '<span class="egnitech-cart-costs__included" data-wp-text="woocommerce::state.cart.extensions.egnitech-one.included"></span>'
		. '<span class="egnitech-cart-costs__later" data-wp-text="woocommerce::state.cart.extensions.egnitech-one.later"></span>'
		. '</div>';

	return (string) preg_replace( '~<div class="wc-block-components-totals-item__description">.*?</div>~s', $notes, $block_content, 1 );
}
add_filter( 'render_block_woocommerce/mini-cart-footer-block', 'egnitech_one_replace_cart_drawer_cost_note' );
