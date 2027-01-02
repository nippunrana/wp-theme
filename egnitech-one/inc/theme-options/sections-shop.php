<?php
declare(strict_types=1);

/**
 * Theme Options, the Shop sections: Shop & product page, and Reviews & stories. Printed only while
 * WooCommerce is active, which is also when their settings are registered (inc/admin-options.php).
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shop & product page.
 */
function egnitech_one_render_shop_section(): void {
	egnitech_one_card_start( __( 'Buying buttons', 'egnitech-one' ), __( 'On every product page. With both on, they share the row. With both off, the page still shows Add to Cart, so shoppers can always buy. Visitors see a change as soon as you save it.', 'egnitech-one' ) );
	egnitech_one_switch_setting(
		'egnitech_one_woocommerce_add_to_cart_button',
		array(
			'title' => __( 'Add to Cart', 'egnitech-one' ),
			'help'  => __( 'Adds the item and opens the cart drawer.', 'egnitech-one' ),
			'words' => __( 'add to cart button basket', 'egnitech-one' ),
		)
	);
	egnitech_one_switch_setting(
		'egnitech_one_woocommerce_buy_now',
		array(
			'title' => __( 'Buy Now', 'egnitech-one' ),
			'help'  => __( 'A second button for shoppers who want this one item, now.', 'egnitech-one' ),
			'words' => __( 'buy now button one click checkout direct checkout quick buy', 'egnitech-one' ),
		)
	);
	egnitech_one_select_setting(
		'egnitech_one_woocommerce_buy_now_behaviour',
		array(
			'checkout' => __( 'Go to checkout', 'egnitech-one' ),
			'cart'     => __( 'Open the cart drawer', 'egnitech-one' ),
		),
		array(
			'title' => __( 'After Buy Now', 'egnitech-one' ),
			'help'  => __( 'Where the button takes the shopper once the item is added.', 'egnitech-one' ),
			'words' => __( 'buy now behaviour behavior redirect one click checkout cart drawer', 'egnitech-one' ),
			'needs' => array( 'egnitech_one_woocommerce_buy_now' => array( 'yes' ) ),
		)
	);
	egnitech_one_card_end();

	$sizes = array(
		'small'   => __( 'Small', 'egnitech-one' ),
		'normal'  => __( 'Normal', 'egnitech-one' ),
		'large'   => __( 'Large', 'egnitech-one' ),
		'x-large' => __( 'Extra large', 'egnitech-one' ),
	);
	egnitech_one_card_start( __( 'Title and price', 'egnitech-one' ), __( 'On every product page. Both also grow and shrink with Text size, under Colours & fonts.', 'egnitech-one' ) );
	egnitech_one_select_setting(
		'egnitech_one_woocommerce_title_size',
		$sizes,
		array(
			'title' => __( 'Product title size', 'egnitech-one' ),
			'help'  => __( 'The product\'s name beside or below its pictures. A little larger on computers than on phones.', 'egnitech-one' ),
			'words' => __( 'product name heading font size bigger smaller', 'egnitech-one' ),
		)
	);
	egnitech_one_select_setting(
		'egnitech_one_woocommerce_price_size',
		$sizes,
		array(
			'title' => __( 'Price size', 'egnitech-one' ),
			'help'  => __( 'The price, the old price and the discount beside them. The same on every device.', 'egnitech-one' ),
			'words' => __( 'product price sale price discount font size bigger smaller', 'egnitech-one' ),
		)
	);
	egnitech_one_card_end();

	egnitech_one_card_start( __( 'Product pictures', 'egnitech-one' ) );
	egnitech_one_choice_setting(
		'egnitech_one_woocommerce_gallery_layout',
		array(
			'custom'  => array( 'label' => __( 'EgniTech gallery', 'egnitech-one' ), 'help' => __( 'This theme\'s own, with a choice of thumbnails below.', 'egnitech-one' ) ),
			'default' => array( 'label' => __( 'WooCommerce gallery', 'egnitech-one' ), 'help' => __( 'The standard one that comes with WooCommerce.', 'egnitech-one' ) ),
		),
		array(
			'title' => __( 'Gallery', 'egnitech-one' ),
			'words' => __( 'product gallery layout images photos custom modern gallery default', 'egnitech-one' ),
		)
	);
	egnitech_one_choice_setting(
		'egnitech_one_woocommerce_gallery_thumbnail_style',
		array(
			'bottom-carousel' => array( 'label' => __( 'Row below', 'egnitech-one' ), 'drawing' => 'thumbs-row' ),
			'bottom-grid'     => array( 'label' => __( 'Grid below', 'egnitech-one' ), 'drawing' => 'thumbs-grid' ),
			'left-vertical'   => array( 'label' => __( 'Strip on the left', 'egnitech-one' ), 'drawing' => 'thumbs-left' ),
			'minimal-dots'    => array( 'label' => __( 'Dots only', 'egnitech-one' ), 'drawing' => 'thumbs-dots' ),
		),
		array(
			'title' => __( 'Thumbnails', 'egnitech-one' ),
			'help'  => __( 'How shoppers move between a product\'s pictures.', 'egnitech-one' ),
			'words' => __( 'gallery thumbnail style carousel grid vertical dots small images', 'egnitech-one' ),
			'needs' => array( 'egnitech_one_woocommerce_gallery_layout' => array( 'custom' ) ),
		)
	);
	egnitech_one_switch_setting(
		'egnitech_one_woocommerce_gallery_zoom',
		array(
			'title' => __( 'Zoom on hover', 'egnitech-one' ),
			'help'  => __( 'Enlarges the picture under the mouse.', 'egnitech-one' ),
			'words' => __( 'hover zoom effect magnify enlarge product image', 'egnitech-one' ),
		)
	);
	egnitech_one_switch_setting(
		'egnitech_one_woocommerce_gallery_lightbox',
		array(
			'title' => __( 'Full-screen pictures', 'egnitech-one' ),
			'help'  => __( 'Opens a picture over the whole screen when it is clicked.', 'egnitech-one' ),
			'words' => __( 'lightbox popup magnifying glass click fullscreen gallery', 'egnitech-one' ),
		)
	);
	egnitech_one_switch_setting(
		'egnitech_one_woocommerce_gallery_lightbox_icon',
		array(
			'title' => __( 'Magnifying glass', 'egnitech-one' ),
			'help'  => __( 'A small icon on the picture that tells shoppers it opens full screen.', 'egnitech-one' ),
			'words' => __( 'lightbox icon zoom icon search icon', 'egnitech-one' ),
			'needs' => array( 'egnitech_one_woocommerce_gallery_lightbox' => array( 'yes' ) ),
		)
	);
	egnitech_one_card_end();

	egnitech_one_card_start( __( 'Trust badges', 'egnitech-one' ), __( 'The small badges under the buying buttons. Their words, icons and colours are set on each product; how they look is set here. Visitors see a change as soon as you save it.', 'egnitech-one' ) );
	egnitech_one_setting(
		array(
			'id'    => egnitech_one_setting_id( EGNITECH_ONE_TRUST_BADGE_STYLE_OPTION ),
			'title' => __( 'Badge style', 'egnitech-one' ),
			'words' => __( 'trust badges look soft glossy duotone secure payment icons', 'egnitech-one' ),
			'wide'  => true,
		),
		'egnitech_one_render_badge_styles'
	);
	egnitech_one_card_end();

	egnitech_one_card_start( __( 'Related products', 'egnitech-one' ), __( 'At the end of every product page. Visitors see a change as soon as you save it.', 'egnitech-one' ) );
	egnitech_one_switch_setting(
		'egnitech_one_woocommerce_related_products',
		array(
			'title' => __( 'Show related products', 'egnitech-one' ),
			'help'  => __( 'Other products from the same categories or with the same tags. WooCommerce picks them.', 'egnitech-one' ),
			'words' => __( 'similar products you may also like recommendations suggestions more products cross sell hide', 'egnitech-one' ),
		)
	);
	egnitech_one_card_end();

	egnitech_one_card_start( __( 'Cart drawer', 'egnitech-one' ), __( 'The panel that opens when a shopper adds a product. What it says about shipping and tax comes from your WooCommerce settings.', 'egnitech-one' ) );
	egnitech_one_text_setting(
		EGNITECH_ONE_CART_DISCOUNT_NOTE_OPTION,
		array(
			'title' => __( 'Discount line', 'egnitech-one' ),
			'help'  => __( 'Shown under the subtotal. Change it to your own words, or empty it to get the standard line back. It is only text and gives no discount.', 'egnitech-one' ),
			'words' => __( 'cart offer prepaid online card upi payment discount message text subtotal coupon', 'egnitech-one' ),
		),
		array(
			'value'     => egnitech_one_sanitize_cart_discount_note( get_option( EGNITECH_ONE_CART_DISCOUNT_NOTE_OPTION, '' ) ) ?: egnitech_one_default_cart_discount_note(),
			'maxlength' => EGNITECH_ONE_CART_DISCOUNT_NOTE_LIMIT,
		)
	);
	egnitech_one_card_end();

	egnitech_one_card_start( __( 'Shop page', 'egnitech-one' ) );
	egnitech_one_text_setting(
		EGNITECH_ONE_SHOP_HEADING_OPTION,
		array(
			'title' => __( 'Shop page heading', 'egnitech-one' ),
			'help'  => __( 'The large line at the top of the shop page. Say what you sell in a few words. Your menu keeps the page\'s own name. Leave empty to show that name here too.', 'egnitech-one' ),
			'words' => __( 'shop title headline store page text', 'egnitech-one' ),
		),
		array(
			'value'       => egnitech_one_sanitize_shop_heading( get_option( EGNITECH_ONE_SHOP_HEADING_OPTION, '' ) ),
			'placeholder' => __( 'Smart gear for a better home', 'egnitech-one' ),
			'maxlength'   => EGNITECH_ONE_SHOP_HEADING_LIMIT,
		)
	);
	egnitech_one_card_end();
}

/**
 * The trust badge styles, each shown on the default badges in the first palette colours.
 */
function egnitech_one_render_badge_styles(): void {
	$samples = '';
	foreach ( array_values( egnitech_one_trust_badge_defaults() ) as $position => $badge ) {
		$samples .= egnitech_one_trust_badge_pill( $badge['icon'], $badge['text'], egnitech_one_trust_badge_colors()[ egnitech_one_trust_badge_color( '', $position ) ]['hex'] );
	}
	?>
	<div class="egnitech-choices">
		<?php foreach ( egnitech_one_trust_badge_styles() as $style => $details ) : ?>
			<label class="egnitech-choice">
				<input type="radio" name="<?php echo esc_attr( EGNITECH_ONE_TRUST_BADGE_STYLE_OPTION ); ?>" value="<?php echo esc_attr( $style ); ?>" <?php checked( $style, get_option( EGNITECH_ONE_TRUST_BADGE_STYLE_OPTION ) ); ?> />
				<span class="egnitech-choice__label"><?php echo esc_html( $details['label'] ); ?></span>
				<span class="egnitech-choice__help"><?php echo esc_html( $details['description'] ); ?></span>
				<?php // The pills are drawn by assets/css/trust-badges.css, loaded on this screen (inc/enqueue-assets.php). ?>
				<span class="egnitech-choice__badges egnitech-trust-badges--<?php echo esc_attr( $style ); ?>" aria-hidden="true"><?php echo $samples; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts. ?></span>
			</label>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Reviews & stories. Each half has its own file, shared with the product edit screen.
 */
function egnitech_one_render_reviews_section(): void {
	egnitech_one_render_featured_reviews_options_card();
	egnitech_one_render_product_stories_options_card();
}
