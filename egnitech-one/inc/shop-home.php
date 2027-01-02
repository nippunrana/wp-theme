<?php
declare(strict_types=1);

/**
 * The homepage for a shop with a small range (templates/shop-home-small-range.html): its slides, and the
 * blocks that fill themselves from the shop: promises, products and customer reviews.
 *
 * The page's own text holds the homepage, so the owner edits it like any page. While that text is empty,
 * the page is built from the shop's products instead.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The page template's name. */
const EGNITECH_ONE_SHOP_HOME_TEMPLATE = 'shop-home-small-range';

/** Slides made from products, and reviews shown. */
const EGNITECH_ONE_SHOP_HOME_SLIDES  = 3;
const EGNITECH_ONE_SHOP_HOME_REVIEWS = 3;

/**
 * The published products a shopper may see, in the order of the Products list, with the product that comes
 * first (egnitech_one_shop_lead()) and its label.
 *
 * @return array{lead: ?WC_Product, label: string, others: list<WC_Product>, total: int}
 */
function egnitech_one_shop_home_products(): array {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array( 'lead' => null, 'label' => '', 'others' => array(), 'total' => 0 );
	}

	$found    = wc_get_products(
		array(
			'limit'      => EGNITECH_ONE_SHOP_SMALL_STORE,
			'status'     => 'publish',
			'visibility' => 'catalog',
			'orderby'    => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'paginate'   => true,
		) + ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ? array( 'stock_status' => array( 'instock', 'onbackorder' ) ) : array() )
	);
	$products = array_values( array_filter( $found->products, static fn( WC_Product $product ): bool => $product->is_visible() ) );

	list( $lead, $label ) = egnitech_one_shop_lead( $products );
	$others               = array_values( array_filter( $products, static fn( WC_Product $product ): bool => $product->get_id() !== $lead?->get_id() ) );

	return array(
		'lead'   => $lead,
		'label'  => $label,
		// The first product can be one from beyond the limit.
		'others' => array_slice( $others, 0, EGNITECH_ONE_SHOP_SMALL_STORE - ( $lead ? 1 : 0 ) ),
		'total'  => (int) $found->total,
	);
}

/**
 * The slides made from the shop's first products.
 *
 * The owner's copy (the pattern) gets no label, because a saved "Best seller" would stay when another product
 * overtakes it. It gets sample slides while there are no products; visitors never see those.
 *
 * @param bool $is_live Whether the slides are made anew at every view, and not for the owner to edit.
 * @return list<array{label: string, title: string, text: string, button: string, url: string, image_id: int, image: string}>
 */
function egnitech_one_home_slides( bool $is_live = false ): array {
	$products = egnitech_one_shop_home_products();
	$slides   = array();
	foreach ( array_slice( array_filter( array( $products['lead'], ...$products['others'] ) ), 0, EGNITECH_ONE_SHOP_HOME_SLIDES ) as $product ) {
		$image_id = egnitech_one_shop_image_id( $product );
		$slides[] = array(
			'label'    => $is_live && $product === $products['lead'] ? $products['label'] : '',
			'title'    => egnitech_one_shop_name_parts( $product )[0],
			'text'     => egnitech_one_shop_product_line( $product ),
			'button'   => __( 'Take a closer look', 'egnitech-one' ),
			'url'      => $product->get_permalink(),
			'image_id' => $image_id,
			'image'    => $image_id ? (string) wp_get_attachment_image_url( $image_id, 'large' ) : wc_placeholder_img_src( 'woocommerce_single' ),
		);
	}
	if ( $slides || $is_live ) {
		return $slides;
	}

	$shop    = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' );
	$samples = array(
		array( __( 'A few good things, chosen with care', 'egnitech-one' ), __( 'We keep the range small, so you can find the right one in a minute.', 'egnitech-one' ), __( 'Show me everything', 'egnitech-one' ), 'sample-lamp.svg' ),
		array( __( 'Made to be used, not kept in a drawer', 'egnitech-one' ), __( 'Simple things for every day. Start with the one you will reach for first.', 'egnitech-one' ), __( 'Find my first one', 'egnitech-one' ), 'sample-kettle.svg' ),
		array( __( 'A gift without the guesswork', 'egnitech-one' ), __( 'A short list makes choosing quick, even for someone who is hard to buy for.', 'egnitech-one' ), __( 'Choose a gift', 'egnitech-one' ), 'sample-speaker.svg' ),
	);
	return array_map(
		static fn( array $sample ): array => array(
			'label'    => '',
			'title'    => $sample[0],
			'text'     => $sample[1],
			'button'   => $sample[2],
			'url'      => $shop,
			'image_id' => 0,
			'image'    => get_theme_file_uri( 'assets/images/home/' . $sample[3] ),
		),
		$samples
	);
}

/**
 * Which parts of the homepage this request has printed. WordPress prints the whole page before its <head>, so
 * the stylesheets and the footer can go by this, wherever the owner put the part.
 *
 * @param string $part A part to add: 'banner', 'slider', 'section' or 'promises'.
 * @return array<string, bool>
 */
function egnitech_one_shop_home_parts( string $part = '' ): array {
	static $parts = array();
	if ( '' !== $part ) {
		$parts[ $part ] = true;
	}
	return $parts;
}

/**
 * Make one picture of the banner's two, so that a phone downloads only its own. The link and the description
 * are the main picture's. With one picture chosen, it shows on every screen; with none, visitors get nothing.
 */
function egnitech_one_home_banner_markup( string $block_content, array $block ): string {
	if ( ! in_array( 'egnitech-banner', explode( ' ', $block['attrs']['className'] ?? '' ), true ) ) {
		return $block_content;
	}
	if ( ! str_contains( $block_content, '<img' ) ) {
		return '';
	}
	egnitech_one_shop_home_parts( 'banner' );

	$phone = '#<figure\b[^>]*\begnitech-banner__phone\b.*?</figure>#s';
	if ( substr_count( $block_content, '<img' ) > 1 && preg_match( $phone, $block_content, $figure ) ) {
		$source = '';
		$image  = new WP_HTML_Tag_Processor( $figure[0] );
		if ( $image->next_tag( 'img' ) ) {
			$id     = preg_match( '/\bwp-image-(\d+)/', (string) $image->get_attribute( 'class' ), $match ) ? (int) $match[1] : 0;
			$size   = wp_get_attachment_image_src( $id, 'full' );
			$source = '<source media="(max-width: 599px)" sizes="100vw" srcset="' . esc_attr( wp_get_attachment_image_srcset( $id, 'full' ) ?: (string) $image->get_attribute( 'src' ) ) . '"'
				. ( $size ? ' width="' . (int) $size[1] . '" height="' . (int) $size[2] . '"' : '' ) . '>';
		}
		$block_content = str_replace( $figure[0], '', $block_content );
		$block_content = (string) preg_replace_callback( '#<img\b[^>]*>#', static fn( array $img ): string => '<picture>' . $source . $img[0] . '</picture>', $block_content, 1 );
	}

	$tags = new WP_HTML_Tag_Processor( $block_content );
	if ( $tags->next_tag( 'img' ) ) {
		$tags->set_attribute( 'loading', 'eager' );
		$tags->set_attribute( 'fetchpriority', 'high' );
		$tags->set_attribute( 'sizes', '100vw' );
	}
	return $tags->get_updated_html();
}
add_filter( 'render_block_core/group', 'egnitech_one_home_banner_markup', 10, 2 );

/**
 * Load the first slide's picture first, and the others only after the page: they are out of sight. Keep
 * one main headline: the owner makes a new slide by copying one, often the first.
 */
function egnitech_one_home_slider_markup( string $block_content, array $block ): string {
	$classes = explode( ' ', $block['attrs']['className'] ?? '' );
	if ( in_array( 'egnitech-home-story', $classes, true ) ) {
		egnitech_one_shop_home_parts( 'section' );
	}
	if ( ! in_array( 'egnitech-slider', $classes, true ) ) {
		return $block_content;
	}
	egnitech_one_shop_home_parts( 'slider' );

	$tags     = new WP_HTML_Tag_Processor( $block_content );
	$is_first = true;
	while ( $tags->next_tag( 'img' ) ) {
		$tags->set_attribute( 'loading', $is_first ? 'eager' : 'lazy' );
		$tags->set_attribute( 'sizes', '(min-width: 900px) 680px, 100vw' );
		// A banner above the slider goes first.
		if ( $is_first && ! isset( egnitech_one_shop_home_parts()['banner'] ) ) {
			$tags->set_attribute( 'fetchpriority', 'high' );
		}
		$is_first = false;
	}

	$h1s = 0;
	return (string) preg_replace_callback(
		'#<h1\b([^>]*)>(.*?)</h1>#s',
		static function ( array $heading ) use ( &$h1s ): string {
			return 1 === ++$h1s ? $heading[0] : '<h2' . $heading[1] . '>' . $heading[2] . '</h2>';
		},
		$tags->get_updated_html()
	);
}
add_filter( 'render_block_core/group', 'egnitech_one_home_slider_markup', 10, 2 );

/**
 * Register the blocks that fill themselves. WordPress makes their settings and their preview in the editor.
 */
function egnitech_one_register_shop_home_blocks(): void {
	$blocks = array(
		'store-promises'  => array(
			'title'           => __( 'Store promises', 'egnitech-one' ),
			'description'     => __( 'The promises from Theme Options > Footer & contact.', 'egnitech-one' ),
			'icon'            => 'yes-alt',
			'render_callback' => 'egnitech_one_render_promises_block',
		),
		'product-range'   => array(
			'title'           => __( 'All products (small range)', 'egnitech-one' ),
			'description'     => __( 'Every product in the shop, the starred or best-selling one first. New products appear by themselves.', 'egnitech-one' ),
			'icon'            => 'products',
			'render_callback' => 'egnitech_one_render_product_range_block',
			'heading'         => __( 'The whole range', 'egnitech-one' ),
		),
		'product-reviews' => array(
			'title'           => __( 'Latest good reviews', 'egnitech-one' ),
			'description'     => __( 'The newest 4 and 5 star reviews that customers wrote on your products.', 'egnitech-one' ),
			'icon'            => 'star-filled',
			'render_callback' => 'egnitech_one_render_product_reviews_block',
			'heading'         => __( 'What people liked', 'egnitech-one' ),
		),
	);

	foreach ( $blocks as $name => $block ) {
		$heading = $block['heading'] ?? null;
		unset( $block['heading'] );
		register_block_type(
			"egnitech-one/$name",
			$block + array(
				'api_version' => 3,
				'category'    => 'theme',
				'supports'    => array(
					'autoRegister' => true,
					'align'        => array( 'wide', 'full' ),
					'html'         => false,
					'multiple'     => false,
				),
				'attributes'  => null === $heading ? array() : array(
					'heading' => array(
						'type'    => 'string',
						'label'   => __( 'Heading', 'egnitech-one' ),
						'default' => $heading,
						'role'    => 'content',
					),
				),
			)
		);
	}
}
add_action( 'init', 'egnitech_one_register_shop_home_blocks' );

/**
 * What a block without content says to the owner in the editor. Visitors get nothing.
 */
function egnitech_one_shop_home_editor_note( string $note ): string {
	return wp_is_serving_rest_request() && current_user_can( 'edit_posts' ) ? '<p ' . get_block_wrapper_attributes( array( 'class' => 'egnitech-home-note' ) ) . '>' . esc_html( $note ) . '</p>' : '';
}

/**
 * The store promises block.
 */
function egnitech_one_render_promises_block(): string {
	egnitech_one_shop_home_parts( 'section' );
	egnitech_one_shop_home_parts( 'promises' );
	$promises = egnitech_one_render_store_promises();
	return '' === $promises
		? egnitech_one_shop_home_editor_note( __( 'Your promises show here once you fill them in under Theme Options > Footer & contact. Until then visitors see nothing.', 'egnitech-one' ) )
		: '<div ' . get_block_wrapper_attributes() . '>' . $promises . '</div>';
}

/**
 * A home section's heading, or '' when the owner emptied it.
 */
function egnitech_one_shop_home_heading( array $attributes ): string {
	$heading = trim( (string) ( $attributes['heading'] ?? '' ) );
	return '' === $heading ? '' : '<h2 class="egnitech-home-heading">' . esc_html( $heading ) . '</h2>';
}

/**
 * How many of the grid's 12 columns each product takes on a wide screen, so that every row is full.
 *
 * Four to a row. What is left over from the fours becomes a first row of one, two or three wider ones,
 * and one left over from five or more joins four others as a row of two and a row of three.
 *
 * @return list<int>
 */
function egnitech_one_range_spans( int $count ): array {
	$first = match ( $count % 4 ) {
		0 => array(),
		1 => 1 === $count ? array( 12 ) : array( 6, 6, 4, 4, 4 ),
		2 => array( 6, 6 ),
		3 => array( 4, 4, 4 ),
	};
	return array_pad( $first, $count, 3 );
}

/**
 * The products block: the first product large, with its buying button, then all the others.
 */
function egnitech_one_render_product_range_block( array $attributes ): string {
	egnitech_one_shop_home_parts( 'section' );
	$products = egnitech_one_shop_home_products();
	$lead     = $products['lead'];
	$others   = $products['others'];
	if ( ! $lead && ! $others ) {
		return egnitech_one_shop_home_editor_note( __( 'Your products show here as soon as you publish them. Until then visitors see nothing.', 'egnitech-one' ) );
	}

	// With four or more others, the first four stand beside the large product.
	$is_beside = $lead && count( $others ) >= 4;
	$spans     = $is_beside ? array( 3, 3, 3, 3, ...egnitech_one_range_spans( count( $others ) - 4 ) ) : egnitech_one_range_spans( count( $others ) );

	$items = $lead ? '<li class="egnitech-range__lead' . ( $is_beside ? ' is-beside' : '' ) . '">' . egnitech_one_render_shop_lead( $lead, $products['label'], false ) . '</li>' : '';
	foreach ( $others as $i => $product ) {
		$items .= egnitech_one_render_range_card( $product, $spans[ $i ] );
	}

	$more = '';
	if ( $products['total'] > EGNITECH_ONE_SHOP_SMALL_STORE ) {
		/* translators: %d: number of products. */
		$more = '<p class="egnitech-range__more"><a class="wp-element-button egnitech-shop-button" href="' . esc_url( (string) wc_get_page_permalink( 'shop' ) ) . '">' . sprintf( esc_html__( 'See all %d products', 'egnitech-one' ), $products['total'] ) . '</a></p>';
	}

	return '<section ' . get_block_wrapper_attributes( array( 'id' => 'products' ) ) . '>' . egnitech_one_shop_home_heading( $attributes )
		. '<div class="egnitech-shop"><ul class="egnitech-range" role="list">' . $items . '</ul>' . $more . '</div></section>';
}

/**
 * One product in the range. The whole card leads to the product page, through the link in its heading.
 */
function egnitech_one_render_range_card( WC_Product $product, int $span ): string {
	$line = egnitech_one_shop_product_line( $product );

	return '<li class="egnitech-range__item egnitech-range__item--' . $span . '"><div class="egnitech-range__card">'
		. '<div class="egnitech-range__picture">' . egnitech_one_shop_image( $product, $span > 4 ? '(min-width: 900px) 420px, 100vw' : '(min-width: 900px) 420px, 50vw' ) . '</div>'
		. '<div class="egnitech-range__text">'
		. '<h3><a href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( egnitech_one_shop_name_parts( $product )[0] ) . '</a></h3>'
		. ( '' === $line ? '' : '<p class="egnitech-range__line">' . esc_html( $line ) . '</p>' )
		. egnitech_one_shop_rating( $product )
		. egnitech_one_shop_price( $product )
		. ( $product->is_in_stock() ? '' : '<p class="egnitech-range__sold-out">' . esc_html__( 'Sold out', 'egnitech-one' ) . '</p>' )
		. '</div></div></li>';
}

/**
 * The newest 4 and 5 star reviews with words in them, on products a shopper can open.
 *
 * @return list<WP_Comment>
 */
function egnitech_one_shop_home_reviews(): array {
	if ( ! function_exists( 'wc_get_product' ) || ! wc_review_ratings_enabled() ) {
		return array();
	}

	$reviews = get_comments(
		array(
			'type'        => 'review',
			'status'      => 'approve',
			'post_type'   => 'product',
			'post_status' => 'publish',
			'number'      => 20,
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- on a page served from cache.
				array( 'key' => 'rating', 'value' => 4, 'compare' => '>=', 'type' => 'NUMERIC' ),
			),
		)
	);
	$can_show = static function ( WP_Comment $review ): bool {
		$product = wc_get_product( (int) $review->comment_post_ID );
		return $product && $product->is_visible() && '' === $product->get_post_password() && '' !== trim( wp_strip_all_tags( $review->comment_content ) );
	};
	return array_slice( array_values( array_filter( $reviews, $can_show ) ), 0, EGNITECH_ONE_SHOP_HOME_REVIEWS );
}

/**
 * The reviews block.
 */
function egnitech_one_render_product_reviews_block( array $attributes ): string {
	egnitech_one_shop_home_parts( 'section' );
	$items = '';
	foreach ( egnitech_one_shop_home_reviews() as $review ) {
		$product  = wc_get_product( (int) $review->comment_post_ID );
		$verified = 'yes' === get_option( 'woocommerce_review_rating_verification_label' ) && wc_review_is_from_verified_owner( (int) $review->comment_ID );
		$items   .= '<li class="egnitech-home-review">'
			. egnitech_one_featured_review_stars( (int) get_comment_meta( (int) $review->comment_ID, 'rating', true ) )
			. '<blockquote>' . esc_html( wp_trim_words( wp_strip_all_tags( $review->comment_content ), 45 ) ) . '</blockquote>'
			. '<p class="egnitech-home-review__who"><strong>' . esc_html( get_comment_author( $review ) ) . '</strong>'
			. ( $verified ? ' <span>' . esc_html__( 'Verified buyer', 'egnitech-one' ) . '</span>' : '' ) . '</p>'
			. '<a href="' . esc_url( $product->get_permalink() ) . '">' . esc_html( egnitech_one_shop_name_parts( $product )[0] ) . '</a></li>';
	}

	// WordPress runs the shortcodes in a page's text after its blocks: a customer's "[" must not start one.
	$items = str_replace( '[', '&#91;', $items );

	return '' === $items
		? egnitech_one_shop_home_editor_note( __( 'The newest 4 and 5 star reviews of your products show here, once customers write some. Until then visitors see nothing.', 'egnitech-one' ) )
		: '<section ' . get_block_wrapper_attributes() . '>' . egnitech_one_shop_home_heading( $attributes ) . '<ul class="egnitech-home-reviews" role="list">' . $items . '</ul></section>';
}

/**
 * Whether a page on the homepage template has no text of its own yet. The editor saves an untouched page
 * as one empty paragraph.
 */
function egnitech_one_is_empty_shop_home(): bool {
	return is_page_template( EGNITECH_ONE_SHOP_HOME_TEMPLATE )
		&& '' === trim( (string) preg_replace( '#<!-- wp:paragraph -->\s*<p></p>\s*<!-- /wp:paragraph -->#', '', get_queried_object()->post_content ) );
}

/**
 * Build the homepage from the shop's products while the page is empty. Only what the shop can vouch for:
 * the starter pattern's text about the shop is a sample, so it is left out.
 */
function egnitech_one_fill_empty_shop_home( string $block_content ): string {
	if ( ! egnitech_one_is_empty_shop_home() || post_password_required() ) {
		return $block_content;
	}

	$slider          = '';
	$egnitech_slides = egnitech_one_home_slides( true );
	if ( $egnitech_slides ) {
		ob_start();
		require get_theme_file_path( 'patterns/home-slider.php' );
		$slider = (string) ob_get_clean();
	}
	return do_blocks(
		'<!-- wp:group {"align":"full","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull">'
		. $slider
		. '<!-- wp:egnitech-one/store-promises {"align":"wide"} /-->'
		. '<!-- wp:egnitech-one/product-range {"align":"wide"} /-->'
		. '<!-- wp:egnitech-one/product-reviews {"align":"wide"} /-->'
		. '</div><!-- /wp:group -->'
	);
}
add_filter( 'render_block_core/post-content', 'egnitech_one_fill_empty_shop_home' );

/**
 * Whether the page being viewed has shown the promises itself, so that the footer need not.
 */
function egnitech_one_page_shows_promises(): bool {
	return isset( egnitech_one_shop_home_parts()['promises'] );
}

/**
 * Which of the homepage's stylesheets the page being viewed needs, by pattern folder.
 *
 * @return array<string, bool>
 */
function egnitech_one_shop_home_styles(): array {
	$parts = egnitech_one_shop_home_parts();
	return array(
		'home-banner'           => isset( $parts['banner'] ),
		'home-slider'           => isset( $parts['slider'] ),
		'shop-home-small-range' => isset( $parts['section'] ) || is_page_template( EGNITECH_ONE_SHOP_HOME_TEMPLATE ),
	);
}

/**
 * The homepage's styles in the block editor's page view.
 */
function egnitech_one_shop_home_editor_styles(): void {
	if ( ! is_admin() || ! in_array( get_current_screen()?->id, array( 'page', 'site-editor' ), true ) ) {
		return;
	}
	foreach ( array( 'footer', 'shop', 'home-banner', 'home-slider', 'shop-home-small-range' ) as $slug ) {
		$file = "patterns/$slug/style.css";
		wp_enqueue_style( "egnitech-one-$slug", get_theme_file_uri( $file ), array(), egnitech_one_asset_version( get_theme_file_path( $file ) ) );
	}

	// What each of the banner's two pictures is for.
	$labels = array(
		'main'  => __( 'Banner. Add its link and description to this picture.', 'egnitech-one' ),
		'phone' => __( 'Banner for phones (optional). It uses the link and description of the picture above.', 'egnitech-one' ),
	);
	foreach ( $labels as $name => $label ) {
		wp_add_inline_style( 'egnitech-one-home-banner', ".editor-styles-wrapper .egnitech-banner .egnitech-banner__$name::before { content: " . wp_json_encode( $label, JSON_UNESCAPED_UNICODE ) . '; }' );
	}
}
add_action( 'enqueue_block_assets', 'egnitech_one_shop_home_editor_styles' );
