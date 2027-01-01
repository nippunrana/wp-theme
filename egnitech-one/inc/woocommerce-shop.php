<?php
declare(strict_types=1);

/**
 * The shop, product category and product search pages: [egnitech_shop], used by patterns/shop.php.
 *
 * Built for a store of about 5 to 10 products. The shop page opens on one large product, then the
 * store's promises, then the other products two to a row. Category and search pages have no large
 * product. Every picture is a still, even where a product's main picture moves.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** With more products than this, the page also shows WooCommerce's result count and sorting. */
const EGNITECH_ONE_SHOP_SMALL_STORE = 12;

/** Theme Options setting: the words at the top of the shop page. Empty shows the Shop page's title. */
const EGNITECH_ONE_SHOP_HEADING_OPTION = 'egnitech_one_woocommerce_shop_heading';

/** Longest shop heading, in characters. */
const EGNITECH_ONE_SHOP_HEADING_LIMIT = 60;

/**
 * Clean the shop heading. Runs on save and again on every read.
 */
function egnitech_one_sanitize_shop_heading( mixed $heading ): string {
	return egnitech_one_featured_review_line( $heading, EGNITECH_ONE_SHOP_HEADING_LIMIT );
}

/**
 * The page's heading: the owner's on the shop page, else WooCommerce's (the page, category or search).
 */
function egnitech_one_shop_heading(): string {
	$heading = is_shop() && ! is_search() ? egnitech_one_sanitize_shop_heading( egnitech_one_get_option( EGNITECH_ONE_SHOP_HEADING_OPTION, '' ) ) : '';
	return '' !== $heading ? $heading : (string) woocommerce_page_title( false );
}

/**
 * The product's first picture that does not move: its main picture, else the first still in its
 * gallery. With none, its main picture as it is.
 */
function egnitech_one_shop_image_id( WC_Product $product ): int {
	$main = (int) $product->get_image_id();
	foreach ( array_filter( array( $main, ...$product->get_gallery_image_ids() ) ) as $image_id ) {
		if ( egnitech_one_is_still_image( (int) $image_id ) ) {
			return (int) $image_id;
		}
	}
	return $main;
}

/**
 * A product picture for the shop page, or WooCommerce's placeholder.
 *
 * @param string $sizes   The img tag's sizes: how wide the picture is drawn.
 * @param bool   $is_lead The page's first and largest picture, which must not wait.
 */
function egnitech_one_shop_image( WC_Product $product, string $sizes, bool $is_lead = false ): string {
	$image_id = egnitech_one_shop_image_id( $product );
	if ( ! $image_id ) {
		return wc_placeholder_img( 'woocommerce_single' );
	}
	$loading = $is_lead ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array( 'loading' => 'lazy' );
	return wp_get_attachment_image( $image_id, 'large', false, array( 'sizes' => $sizes, 'alt' => $product->get_name() ) + $loading );
}

/**
 * Split a product name at its first dash with a space on each side: "HG Zapinator – Mosquito
 * Swatter" gives the name and the line under it. A name without one is all name.
 *
 * @return array{0: string, 1: string}
 */
function egnitech_one_split_name( string $name ): array {
	$parts = preg_split( '/\s+[–—-]\s+/u', $name, 2 ) ?: array( $name );
	return array( $parts[0], $parts[1] ?? '' );
}

/**
 * A product's name in its two parts.
 *
 * @return array{0: string, 1: string}
 */
function egnitech_one_shop_name_parts( WC_Product $product ): array {
	return egnitech_one_split_name( $product->get_name() );
}

/**
 * The line under a product's name: the second half of its name, else its short description. Never the
 * short description of a product behind a password, whoever asks: this page is cached for everyone.
 */
function egnitech_one_shop_product_line( WC_Product $product ): string {
	$line = egnitech_one_shop_name_parts( $product )[1];
	return '' !== $line || '' !== $product->get_post_password() ? $line : wp_trim_words( wp_strip_all_tags( $product->get_short_description() ), 18 );
}

/**
 * The price, with what a sale saves in money. A variable or grouped product shows a price range,
 * so it has no single saving.
 */
function egnitech_one_shop_price( WC_Product $product ): string {
	$saving = 0.0;
	if ( $product->is_on_sale() && ! $product->is_type( array( 'variable', 'grouped' ) ) ) {
		$saving = (float) wc_get_price_to_display( $product, array( 'price' => (float) $product->get_regular_price() ) ) - (float) wc_get_price_to_display( $product );
	}

	return '<div class="egnitech-shop-price">' . $product->get_price_html()
		/* translators: %s: amount of money. */
		. ( $saving > 0 ? '<span class="egnitech-shop-saving">' . sprintf( esc_html__( 'You save %s', 'egnitech-one' ), wp_strip_all_tags( wc_price( $saving ) ) ) . '</span>' : '' )
		. '</div>';
}

/**
 * The product's quantity offers (inc/woocommerce-bulk-discount.php), smallest quantity first.
 *
 * @return array<int, float> Percentage off by quantity.
 */
function egnitech_one_shop_offers( WC_Product $product ): array {
	$offers = array();
	for ( $i = 1; $i <= 3; $i++ ) {
		$quantity = (int) $product->get_meta( "_bulk_discount_tier_{$i}_qty" );
		$percent  = (float) $product->get_meta( "_bulk_discount_tier_{$i}_val" );
		if ( $quantity > 0 && $percent > 0 ) {
			$offers[ $quantity ] = $percent;
		}
	}
	ksort( $offers );
	return $offers;
}

/**
 * The customer rating, or '' while the product has no reviews.
 */
function egnitech_one_shop_rating( WC_Product $product ): string {
	$count = $product->get_review_count();
	if ( ! $count || ! wc_review_ratings_enabled() ) {
		return '';
	}
	return '<p class="egnitech-shop-rating"><span aria-hidden="true">★</span> ' . esc_html(
		sprintf(
			/* translators: 1: average rating, such as 4.6. 2: number of reviews. */
			_n( '%1$s from %2$d review', '%1$s from %2$d reviews', $count, 'egnitech-one' ),
			number_format_i18n( (float) $product->get_average_rating(), 1 ),
			$count
		)
	) . '</p>';
}

/**
 * The product the shop page opens on, and the label above its name.
 *
 * One starred in the Products list comes first, so the owner can choose. Otherwise it is the one
 * that has sold the most. Until something has sold there is no best seller to name, so it is the
 * page's first product without a label.
 *
 * @param list<WC_Product> $products The page's products.
 * @return array{0: ?WC_Product, 1: string}
 */
function egnitech_one_shop_lead( array $products ): array {
	$can_lead = static fn( mixed $product ): bool => $product instanceof WC_Product && 'publish' === $product->get_status() && $product->is_visible() && $product->is_in_stock();

	$popular = wc_get_products(
		array(
			'limit'        => 1,
			'status'       => 'publish',
			'visibility'   => 'catalog',
			'stock_status' => 'instock',
			'meta_key'     => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one row, on a page served from cache.
			'orderby'      => 'meta_value_num',
			'order'        => 'DESC',
		)
	);
	$best_seller = array_find( $popular, static fn( WC_Product $product ): bool => $can_lead( $product ) && $product->get_total_sales() > 0 );
	// Not wc_get_featured_product_ids(): on WordPress 7.0 it can return "post_parent:12" in place of 12, and keeps that for 30 days.
	$starred     = array_find( wc_get_products( array( 'featured' => true, 'status' => 'publish', 'limit' => -1 ) ), $can_lead );

	$lead = $starred ?? $best_seller ?? array_find( $products, $can_lead );
	if ( $lead && $lead->get_id() === $best_seller?->get_id() ) {
		return array( $lead, __( 'Best seller', 'egnitech-one' ) );
	}
	return array( $lead, $starred ? __( 'Our pick', 'egnitech-one' ) : '' );
}

/**
 * The large product at the top of the shop page, and among the products of the homepage.
 *
 * @param bool $is_page_lead Whether its picture is the page's first one, which must not wait.
 */
function egnitech_one_render_shop_lead( WC_Product $product, string $label, bool $is_page_lead = true ): string {
	$name   = egnitech_one_shop_name_parts( $product )[0];
	$line   = egnitech_one_shop_product_line( $product );
	$url    = $product->get_permalink();
	$offers = '';
	foreach ( egnitech_one_shop_offers( $product ) as $quantity => $percent ) {
		/* translators: 1: quantity. 2: percentage. */
		$offers .= '<li>' . sprintf( esc_html__( 'Buy %1$d, save extra %2$s%%', 'egnitech-one' ), $quantity, esc_html( (string) $percent ) ) . '</li>';
	}

	// Only badges the owner saved: a product without any would show the theme's defaults, promises that another shop may not keep.
	$points = '';
	if ( metadata_exists( 'post', $product->get_id(), EGNITECH_ONE_TRUST_BADGES_META ) ) {
		$badges = array_filter( egnitech_one_get_trust_badges( $product->get_id() ), static fn( array $badge ): bool => $badge['active'] );
		foreach ( array_slice( $badges, 0, 4 ) as $badge ) {
			$points .= '<li>' . egnitech_one_trust_badge_icon_svg( $badge['icon'] ) . esc_html( $badge['text'] ) . '</li>';
		}
	}

	// A product with choices, or sold on another site, is bought on its own page. The classes on the
	// others are what the cart script (assets/js/woocommerce-mini-cart-auto-open.js) looks for.
	if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
		$button = '<form class="cart" action="' . esc_url( $url ) . '" method="post">'
			. '<button type="submit" name="add-to-cart" value="' . esc_attr( (string) $product->get_id() ) . '" class="single_add_to_cart_button wp-element-button egnitech-shop-button">' . esc_html( $product->single_add_to_cart_text() ) . '</button></form>'
			. '<a class="egnitech-shop-more" href="' . esc_url( $url ) . '">' . esc_html__( 'See details', 'egnitech-one' ) . '<span class="screen-reader-text"> ' . esc_html( $name ) . '</span></a>';
	} else {
		$button = '<a class="wp-element-button egnitech-shop-button" href="' . esc_url( $url ) . '">' . esc_html__( 'See details', 'egnitech-one' ) . '<span class="screen-reader-text"> ' . esc_html( $name ) . '</span></a>';
	}

	return '<article class="egnitech-shop-lead">'
		. '<a class="egnitech-shop-lead__picture" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . egnitech_one_shop_image( $product, '(min-width: 900px) 600px, 100vw', $is_page_lead ) . '</a>'
		. '<div class="egnitech-shop-lead__text">'
		. ( '' === $label ? '' : '<p class="egnitech-shop-label">' . esc_html( $label ) . '</p>' )
		. '<h2><a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a></h2>'
		. ( '' === $line ? '' : '<p class="egnitech-shop-lead__line">' . esc_html( $line ) . '</p>' )
		. egnitech_one_shop_rating( $product )
		. ( '' === $points ? '' : '<ul class="egnitech-shop-lead__points" role="list">' . $points . '</ul>' )
		. egnitech_one_shop_price( $product )
		. ( '' === $offers ? '' : '<ul class="egnitech-shop-lead__offers" role="list">' . $offers . '</ul>' )
		. '<div class="egnitech-shop-lead__buttons">' . $button . '</div>'
		. '</div></article>';
}

/**
 * One product in the grid. The whole card leads to the product page, through the link in its heading.
 */
function egnitech_one_render_shop_card( WC_Product $product ): string {
	$line   = egnitech_one_shop_product_line( $product );
	$offers = egnitech_one_shop_offers( $product );
	$note   = '';
	if ( ! $product->is_in_stock() ) {
		$note = '<p class="egnitech-shop-card__note is-sold-out">' . esc_html__( 'Sold out', 'egnitech-one' ) . '</p>';
	} elseif ( $offers ) {
		/* translators: 1: quantity. 2: percentage. */
		$note = '<p class="egnitech-shop-card__note">' . sprintf( esc_html__( 'Buy %1$d, save extra %2$s%%', 'egnitech-one' ), array_key_last( $offers ), esc_html( (string) end( $offers ) ) ) . '</p>';
	}

	return '<li class="egnitech-shop-card">'
		. '<div class="egnitech-shop-card__picture">' . egnitech_one_shop_image( $product, '(min-width: 900px) 380px, 50vw' ) . '</div>'
		. '<div class="egnitech-shop-card__text">'
		. '<h3><a href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( egnitech_one_shop_name_parts( $product )[0] ) . '</a></h3>'
		. ( '' === $line ? '' : '<p class="egnitech-shop-card__line">' . esc_html( $line ) . '</p>' )
		. egnitech_one_shop_rating( $product )
		. egnitech_one_shop_price( $product )
		. $note
		. '</div>'
		. '<svg class="egnitech-shop-card__arrow" aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>'
		. '</li>';
}

/**
 * WooCommerce's result count and sorting form. Not its blocks: their script refreshes only
 * WooCommerce's own product list, so a new order would change the address and nothing else.
 */
function egnitech_one_shop_toolbar(): string {
	ob_start();
	woocommerce_result_count();
	woocommerce_catalog_ordering();
	return '<div class="egnitech-shop-toolbar">' . str_replace( '<select', '<select onchange="this.form.submit()"', (string) ob_get_clean() ) . '</div>';
}

/**
 * Whether this is the shop's front page as the owner arranged it: not a search, a later page or a
 * sorted list. Only there are the large product, the promises and the Shop page's own text shown.
 */
function egnitech_one_is_shop_front(): bool {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads which list is being viewed.
	return function_exists( 'is_shop' ) && is_shop() && ! is_search() && ! is_paged() && ! isset( $_GET['orderby'] );
}

/**
 * [egnitech_shop]: the products of the shop, category or product search page being viewed.
 */
function egnitech_one_shop_shortcode(): string {
	if ( ! function_exists( 'is_shop' ) || ! ( is_shop() || is_product_taxonomy() ) ) {
		return '';
	}
	global $wp_query;

	$products = array_values( array_filter( array_map( 'wc_get_product', $wp_query->posts ), static fn( mixed $product ): bool => $product instanceof WC_Product && $product->is_visible() ) );

	$is_front = egnitech_one_is_shop_front();
	list( $lead, $label ) = $is_front ? egnitech_one_shop_lead( $products ) : array( null, '' );
	$others               = array_filter( $products, static fn( WC_Product $product ): bool => $product->get_id() !== $lead?->get_id() );

	$html = '<h1 class="egnitech-shop-title">' . esc_html( egnitech_one_shop_heading() ) . '</h1>';
	if ( is_product_taxonomy() && '' !== term_description() ) {
		$html .= '<div class="egnitech-shop-description">' . term_description() . '</div>';
	}
	if ( $lead ) {
		$html .= egnitech_one_render_shop_lead( $lead, $label );
	}
	if ( $is_front ) {
		$html .= egnitech_one_render_store_promises();
	}
	if ( $others ) {
		$html .= $lead ? '<h2 class="egnitech-shop-heading">' . esc_html__( 'More from the shop', 'egnitech-one' ) . '</h2>' : '';
		if ( $wp_query->found_posts > EGNITECH_ONE_SHOP_SMALL_STORE ) {
			$html .= egnitech_one_shop_toolbar();
		}
		$html .= '<ul class="egnitech-shop-grid" role="list">' . implode( '', array_map( 'egnitech_one_render_shop_card', $others ) ) . '</ul>';
	} elseif ( ! $lead ) {
		$html .= '<p class="egnitech-shop-empty">' . esc_html__( 'No products found.', 'egnitech-one' ) . ( $is_front ? '' : ' <a href="' . esc_url( (string) wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'See all products', 'egnitech-one' ) . '</a>' ) . '</p>';
	}
	$html .= get_the_posts_pagination( array( 'mid_size' => 1 ) );

	// What the owner wrote on the Shop page itself, such as questions and answers (patterns/shop-questions.php).
	$content = $is_front ? (string) get_post_field( 'post_content', wc_get_page_id( 'shop' ) ) : '';
	if ( '' !== trim( $content ) ) {
		$html .= '<div class="egnitech-shop-content">' . apply_filters( 'the_content', $content ) . '</div>';
	}

	return '<div class="egnitech-shop">' . $html . '</div>';
}
add_shortcode( 'egnitech_shop', 'egnitech_one_shop_shortcode' );

/**
 * A saved product changes the shop page too, and its price is what a shopper sees there.
 */
function egnitech_one_purge_shop_on_product_change( string $new_status, string $old_status, WP_Post $post ): void {
	if ( 'product' === $post->post_type && 'publish' === ( 'publish' === $new_status ? $new_status : $old_status ) && function_exists( 'wc_get_page_permalink' ) ) {
		egnitech_one_purge_url( (string) wc_get_page_permalink( 'shop' ) );
	}
}
add_action( 'transition_post_status', 'egnitech_one_purge_shop_on_product_change', 10, 3 );
// Deleted for good at once, a product changes no status.
add_action( 'deleted_post', static fn( int $post_id, WP_Post $post ) => egnitech_one_purge_shop_on_product_change( 'trash', $post->post_status, $post ), 10, 2 );

// Cached shop pages carry the heading, so clear them when it changes.
add_action( 'update_option_' . EGNITECH_ONE_SHOP_HEADING_OPTION, 'egnitech_one_purge_all_site_cache', 10, 0 );
add_action( 'add_option_' . EGNITECH_ONE_SHOP_HEADING_OPTION, 'egnitech_one_purge_all_site_cache', 10, 0 );
