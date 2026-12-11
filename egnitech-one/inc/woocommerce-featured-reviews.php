<?php
declare(strict_types=1);

/**
 * Featured reviews: up to three hand-entered customer reviews per product and up to three
 * site-wide ones, shown as a slider on the product page. This file holds the data (cleaning,
 * reading) and the product page; the product's meta box, its save handler and the Theme Options
 * card are in inc/woocommerce-featured-reviews-admin.php, and the settings are registered in
 * inc/admin-options.php. Styles and script: patterns/single-product-details/featured-reviews.*.
 * Rules: docs/plans/2026-12-10-featured-reviews.md.
 *
 * The reviews are pasted in by the shop owner. They are never WordPress comments or WooCommerce
 * reviews, and never product structured data.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Most reviews a product, or the site-wide list, can hold. Enforced on save, not only in the box. */
const EGNITECH_ONE_FEATURED_REVIEWS_LIMIT = 3;

/** Longest review text, and longest name or subtitle, in characters (code points, as the box counts them). */
const EGNITECH_ONE_FEATURED_REVIEW_TEXT_LIMIT = 200;
const EGNITECH_ONE_FEATURED_REVIEW_LINE_LIMIT = 60;

/** Product meta: the review list, its placement per screen ('' means the site's) and the site-wide switch ('no' means off). */
const EGNITECH_ONE_FEATURED_REVIEWS_META         = '_egnitech_featured_reviews';
const EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP_META = '_egnitech_featured_reviews_desktop';
const EGNITECH_ONE_FEATURED_REVIEWS_MOBILE_META  = '_egnitech_featured_reviews_mobile';
const EGNITECH_ONE_FEATURED_REVIEWS_SITE_META    = '_egnitech_featured_reviews_site';

/** Theme Options settings (registered in inc/admin-options.php), and the values used until they are saved. */
const EGNITECH_ONE_FEATURED_REVIEWS_OPTION           = 'egnitech_one_woocommerce_featured_reviews';
const EGNITECH_ONE_FEATURED_REVIEWS_HEADING_OPTION   = 'egnitech_one_woocommerce_featured_reviews_heading';
const EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP_OPTION   = 'egnitech_one_woocommerce_featured_reviews_desktop';
const EGNITECH_ONE_FEATURED_REVIEWS_MOBILE_OPTION    = 'egnitech_one_woocommerce_featured_reviews_mobile';
const EGNITECH_ONE_FEATURED_REVIEWS_AUTOSLIDE_OPTION = 'egnitech_one_woocommerce_featured_reviews_autoslide';
const EGNITECH_ONE_FEATURED_REVIEWS_INTERVAL_OPTION  = 'egnitech_one_woocommerce_featured_reviews_interval';
const EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP          = 'gallery';
const EGNITECH_ONE_FEATURED_REVIEWS_MOBILE           = 'button';
const EGNITECH_ONE_FEATURED_REVIEWS_INTERVAL         = 10;

/**
 * Where the reviews can be shown, by the name stored for each.
 *
 * @return array<string, string>
 */
function egnitech_one_featured_review_placements(): array {
	return array(
		'gallery'  => __( 'Below the gallery', 'egnitech-one' ),
		'button'   => __( 'Below the buy button', 'egnitech-one' ),
		'discount' => __( 'Before the bulk-discount box', 'egnitech-one' ),
	);
}

/**
 * One line of plain text, cut to a number of characters: tags stripped, line breaks made spaces.
 * The steps of sanitize_text_field() except its removal of "%" and two letters (URL codes), which
 * would reword a customer's "100%best" as "100st". A "<" that starts no tag is kept as typed.
 */
function egnitech_one_featured_review_line( mixed $text, int $limit ): string {
	if ( ! is_string( $text ) ) {
		return '';
	}
	$text = wp_check_invalid_utf8( $text );
	// wp_pre_kses_less_than() escapes the text after a stray "<" (so "<3" survives the tag
	// stripper); turn it back into plain text, as the box shows it. Repeat until nothing changes:
	// a pasted "&lt;b&gt;" turned back into text is a new tag to strip.
	while ( str_contains( $text, '<' ) ) {
		$clean = wp_specialchars_decode( wp_strip_all_tags( wp_pre_kses_less_than( $text ) ), ENT_QUOTES );
		if ( $clean === $text ) {
			break;
		}
		$text = $clean;
	}
	return trim( mb_substr( trim( (string) preg_replace( '/[\r\n\t ]+/', ' ', $text ) ), 0, $limit ) );
}

/**
 * Cleans a review list: the sanitize callback of the product meta and of the site-wide setting,
 * and run again on every read. Drops reviews without a name or text, strips HTML, cuts the text,
 * name and subtitle to their limits, empties a photo that is not an image, keeps 0 (none) to 5
 * stars, and keeps at most the limit.
 *
 * @param mixed $reviews Raw list: array of array{name, subtitle, text, image, stars, active}.
 * @return list<array{name: string, subtitle: string, text: string, image: int, stars: int, active: bool}>
 */
function egnitech_one_sanitize_featured_reviews( mixed $reviews ): array {
	if ( ! is_array( $reviews ) ) {
		return array();
	}

	$clean = array();
	foreach ( $reviews as $review ) {
		if ( ! is_array( $review ) ) {
			continue;
		}

		$name = egnitech_one_featured_review_line( $review['name'] ?? '', EGNITECH_ONE_FEATURED_REVIEW_LINE_LIMIT );
		$text = egnitech_one_featured_review_line( $review['text'] ?? '', EGNITECH_ONE_FEATURED_REVIEW_TEXT_LIMIT );
		if ( '' === $name || '' === $text ) {
			continue;
		}

		$image = is_numeric( $review['image'] ?? null ) ? absint( $review['image'] ) : 0;
		$stars = is_numeric( $review['stars'] ?? null ) ? absint( $review['stars'] ) : 0;

		$clean[] = array(
			'name'     => $name,
			'subtitle' => egnitech_one_featured_review_line( $review['subtitle'] ?? '', EGNITECH_ONE_FEATURED_REVIEW_LINE_LIMIT ),
			'text'     => $text,
			'image'    => $image > 0 && wp_attachment_is_image( $image ) ? $image : 0,
			'stars'    => min( $stars, 5 ),
			'active'   => ! empty( $review['active'] ),
		);

		if ( count( $clean ) === EGNITECH_ONE_FEATURED_REVIEWS_LIMIT ) {
			break;
		}
	}
	return $clean;
}

/**
 * Cleans a product's own placement (the meta's sanitize callback): a placement that is not
 * offered becomes '', which means the site's.
 */
function egnitech_one_sanitize_product_featured_review_placement( mixed $placement ): string {
	return is_string( $placement ) && isset( egnitech_one_featured_review_placements()[ $placement ] ) ? $placement : '';
}

/**
 * Cleans the site's desktop placement (Theme Options): anything not offered becomes the starting value.
 */
function egnitech_one_sanitize_featured_reviews_desktop( mixed $placement ): string {
	$placement = egnitech_one_sanitize_product_featured_review_placement( $placement );
	return '' === $placement ? EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP : $placement;
}

/**
 * Cleans the site's phone placement (Theme Options): anything not offered becomes the starting value.
 */
function egnitech_one_sanitize_featured_reviews_mobile( mixed $placement ): string {
	$placement = egnitech_one_sanitize_product_featured_review_placement( $placement );
	return '' === $placement ? EGNITECH_ONE_FEATURED_REVIEWS_MOBILE : $placement;
}

/**
 * Cleans the section heading (Theme Options). Empty means the default heading.
 */
function egnitech_one_sanitize_featured_reviews_heading( mixed $heading ): string {
	return egnitech_one_featured_review_line( $heading, EGNITECH_ONE_FEATURED_REVIEW_LINE_LIMIT );
}

/**
 * Cleans the auto-slide switch (Theme Options). Unticked is '', never 'no'.
 */
function egnitech_one_sanitize_featured_reviews_autoslide( mixed $value ): string {
	return 'yes' === $value ? 'yes' : '';
}

/**
 * Cleans the auto-slide interval (Theme Options): 5 to 20 seconds.
 */
function egnitech_one_sanitize_featured_reviews_interval( mixed $seconds ): int {
	return is_numeric( $seconds ) ? max( 5, min( 20, (int) $seconds ) ) : EGNITECH_ONE_FEATURED_REVIEWS_INTERVAL;
}

/**
 * Cleans a product's site-wide switch (the meta's sanitize callback): only 'no' is off.
 */
function egnitech_one_sanitize_featured_reviews_site_switch( mixed $value ): string {
	return 'no' === $value ? 'no' : 'yes';
}

/**
 * Registers the product meta so every write (the meta box, WP-CLI, imports) is cleaned the same way.
 */
function egnitech_one_register_featured_reviews_meta(): void {
	register_post_meta(
		'product',
		EGNITECH_ONE_FEATURED_REVIEWS_META,
		array(
			'type'              => 'array',
			'single'            => true,
			'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews',
		)
	);
	foreach ( array( EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP_META, EGNITECH_ONE_FEATURED_REVIEWS_MOBILE_META ) as $meta_key ) {
		register_post_meta(
			'product',
			$meta_key,
			array(
				'type'              => 'string',
				'single'            => true,
				'sanitize_callback' => 'egnitech_one_sanitize_product_featured_review_placement',
			)
		);
	}
	register_post_meta(
		'product',
		EGNITECH_ONE_FEATURED_REVIEWS_SITE_META,
		array(
			'type'              => 'string',
			'single'            => true,
			'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews_site_switch',
		)
	);
}
add_action( 'init', 'egnitech_one_register_featured_reviews_meta' );

/**
 * The section heading: the saved one, or the default when it is empty.
 */
function egnitech_one_featured_reviews_heading(): string {
	$heading = egnitech_one_sanitize_featured_reviews_heading( egnitech_one_get_option( EGNITECH_ONE_FEATURED_REVIEWS_HEADING_OPTION, '' ) );
	return '' === $heading ? __( 'What customers say', 'egnitech-one' ) : $heading;
}

/**
 * The site's placement for one screen size.
 *
 * @param string $device 'desktop' (992px and up) or 'mobile'.
 */
function egnitech_one_site_featured_review_placement( string $device ): string {
	return 'mobile' === $device
		? egnitech_one_sanitize_featured_reviews_mobile( egnitech_one_get_option( EGNITECH_ONE_FEATURED_REVIEWS_MOBILE_OPTION, EGNITECH_ONE_FEATURED_REVIEWS_MOBILE ) )
		: egnitech_one_sanitize_featured_reviews_desktop( egnitech_one_get_option( EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP_OPTION, EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP ) );
}

/**
 * A product's placement for one screen size: its own, or the site's when it has none. The meta
 * box and the product page both read it here, so they cannot disagree.
 *
 * @param string $device 'desktop' (992px and up) or 'mobile'.
 */
function egnitech_one_featured_review_placement( int $product_id, string $device ): string {
	$meta_key  = 'mobile' === $device ? EGNITECH_ONE_FEATURED_REVIEWS_MOBILE_META : EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP_META;
	$placement = egnitech_one_sanitize_product_featured_review_placement( get_post_meta( $product_id, $meta_key, true ) );
	return '' === $placement ? egnitech_one_site_featured_review_placement( $device ) : $placement;
}

/**
 * A product's own reviews, in order, switched-off ones included.
 *
 * @return list<array{name: string, subtitle: string, text: string, image: int, stars: int, active: bool}>
 */
function egnitech_one_get_featured_reviews( int $product_id ): array {
	return egnitech_one_sanitize_featured_reviews( get_post_meta( $product_id, EGNITECH_ONE_FEATURED_REVIEWS_META, true ) );
}

/**
 * The site-wide reviews, in order, switched-off ones included. Cleaned here as well as on save:
 * the setting's sanitizer exists only inside wp-admin.
 *
 * @return list<array{name: string, subtitle: string, text: string, image: int, stars: int, active: bool}>
 */
function egnitech_one_get_site_featured_reviews(): array {
	return egnitech_one_sanitize_featured_reviews( egnitech_one_get_option( EGNITECH_ONE_FEATURED_REVIEWS_OPTION, array() ) );
}

/**
 * Whether a product shows the site-wide reviews after its own. On unless switched off and saved.
 */
function egnitech_one_shows_site_featured_reviews( int $product_id ): bool {
	return 'no' !== get_post_meta( $product_id, EGNITECH_ONE_FEATURED_REVIEWS_SITE_META, true );
}

/**
 * The reviews a product's page shows: its own switched-on ones, then, unless the product says
 * otherwise, the switched-on site-wide ones.
 *
 * @return list<array{name: string, subtitle: string, text: string, image: int, stars: int, active: bool}>
 */
function egnitech_one_featured_reviews_to_show( int $product_id ): array {
	$reviews = egnitech_one_get_featured_reviews( $product_id );
	if ( egnitech_one_shows_site_featured_reviews( $product_id ) ) {
		$reviews = array_merge( $reviews, egnitech_one_get_site_featured_reviews() );
	}
	return array_values( array_filter( $reviews, static fn( array $review ): bool => $review['active'] ) );
}

/**
 * Where a product's reviews print, and for which screens: spot => 'both', 'desktop' or 'mobile'.
 * One spot for both screens means one copy; two spots mean a copy in each, and CSS shows one.
 *
 * WooCommerce prints no add-to-cart area for a simple product it cannot sell (out of stock, or no
 * price), so neither spot there exists. Such a product shows its reviews below the gallery.
 *
 * @return array<string, string>
 */
function egnitech_one_featured_review_spots( int $product_id ): array {
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return array();
	}
	$no_form = $product->is_type( 'simple' ) && ( ! $product->is_purchasable() || ! $product->is_in_stock() );

	$spots = array();
	foreach ( array( 'desktop', 'mobile' ) as $device ) {
		$spots[ $no_form ? 'gallery' : egnitech_one_featured_review_placement( $product_id, $device ) ][] = $device;
	}
	return array_map( static fn( array $devices ): string => 2 === count( $devices ) ? 'both' : $devices[0], $spots );
}

/**
 * Up to two initials for a reviewer without a photo: "Ravi Kumar" gives "RK".
 */
function egnitech_one_featured_review_initials( string $name ): string {
	$words = preg_split( '/\s+/u', trim( $name ), -1, PREG_SPLIT_NO_EMPTY );
	if ( ! $words ) {
		return '';
	}
	$initials = mb_substr( $words[0], 0, 1 );
	if ( count( $words ) > 1 ) {
		$initials .= mb_substr( $words[ count( $words ) - 1 ], 0, 1 );
	}
	return mb_strtoupper( $initials );
}

/**
 * A review's stars: five small icons, the first $stars of them filled.
 */
function egnitech_one_featured_review_stars( int $stars ): string {
	$icons = '';
	for ( $i = 1; $i <= 5; $i++ ) {
		$icons .= '<svg class="' . ( $i <= $stars ? 'is-on' : 'is-off' ) . '" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>';
	}
	/* translators: %d: number of stars the reviewer gave, 1 to 5. */
	$label = sprintf( _n( 'Rated %d out of 5', 'Rated %d out of 5', $stars, 'egnitech-one' ), $stars );
	return '<span class="egnitech-featured-review__stars" role="img" aria-label="' . esc_attr( $label ) . '">' . $icons . '</span>';
}

/**
 * The slider: a heading, one card per review, and one dot per review when there is more than one.
 *
 * @param list<array{name: string, subtitle: string, text: string, image: int, stars: int, active: bool}> $reviews The reviews, in order.
 * @param string $screens 'both', 'desktop' or 'mobile': which side of 992px this copy shows on.
 */
function egnitech_one_render_featured_reviews( array $reviews, string $screens ): string {
	$count      = count( $reviews );
	$heading_id = wp_unique_id( 'egnitech-featured-reviews-' );
	$interval   = $count > 1 && 'yes' === egnitech_one_sanitize_featured_reviews_autoslide( egnitech_one_get_option( EGNITECH_ONE_FEATURED_REVIEWS_AUTOSLIDE_OPTION, '' ) )
		? egnitech_one_sanitize_featured_reviews_interval( egnitech_one_get_option( EGNITECH_ONE_FEATURED_REVIEWS_INTERVAL_OPTION, EGNITECH_ONE_FEATURED_REVIEWS_INTERVAL ) )
		: 0;

	ob_start();
	?>
	<section class="egnitech-featured-reviews egnitech-featured-reviews--<?php echo esc_attr( $screens ); ?><?php echo $count > 1 ? ' is-slider' : ''; ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>"<?php echo $count > 1 ? ' aria-roledescription="' . esc_attr__( 'carousel', 'egnitech-one' ) . '"' : ''; ?><?php echo $interval ? ' data-autoslide="' . esc_attr( (string) $interval ) . '"' : ''; ?>>
		<h3 id="<?php echo esc_attr( $heading_id ); ?>" class="egnitech-featured-reviews__heading"><?php echo esc_html( egnitech_one_featured_reviews_heading() ); ?></h3>
		<div class="egnitech-featured-reviews__track"<?php echo $count > 1 ? ' tabindex="0"' : ''; ?>>
			<?php foreach ( $reviews as $index => $review ) : ?>
				<?php /* translators: 1: review position, 2: number of reviews. */ ?>
				<figure class="egnitech-featured-review"<?php echo $count > 1 ? ' role="group" aria-roledescription="' . esc_attr__( 'slide', 'egnitech-one' ) . '" aria-label="' . esc_attr( sprintf( __( '%1$d of %2$d', 'egnitech-one' ), $index + 1, $count ) ) . '"' : ''; ?>>
					<?php echo $review['stars'] ? egnitech_one_featured_review_stars( $review['stars'] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built. ?>
					<blockquote class="egnitech-featured-review__text"><p><?php echo esc_html( $review['text'] ); ?></p></blockquote>
					<figcaption class="egnitech-featured-review__author">
						<?php if ( $review['image'] ) : ?>
							<?php echo wp_get_attachment_image( $review['image'], 'thumbnail', false, array( 'class' => 'egnitech-featured-review__photo', 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
						<?php else : ?>
							<span class="egnitech-featured-review__initials" aria-hidden="true"><?php echo esc_html( egnitech_one_featured_review_initials( $review['name'] ) ); ?></span>
						<?php endif; ?>
						<span class="egnitech-featured-review__who">
							<span class="egnitech-featured-review__name"><?php echo esc_html( $review['name'] ); ?></span>
							<?php if ( '' !== $review['subtitle'] ) : ?>
								<span class="egnitech-featured-review__subtitle"><?php echo esc_html( $review['subtitle'] ); ?></span>
							<?php endif; ?>
						</span>
					</figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
		<?php if ( $count > 1 ) : ?>
			<div class="egnitech-featured-reviews__dots">
				<?php for ( $i = 1; $i <= $count; $i++ ) : ?>
					<?php /* translators: 1: review position, 2: number of reviews. */ ?>
					<button type="button" class="egnitech-featured-reviews__dot" aria-label="<?php echo esc_attr( sprintf( __( 'Show review %1$d of %2$d', 'egnitech-one' ), $i, $count ) ); ?>"<?php echo 1 === $i ? ' aria-current="true"' : ''; ?>></button>
				<?php endfor; ?>
			</div>
		<?php endif; ?>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * The slider for the product being viewed, if it shows one at this spot, or ''.
 *
 * @param string $spot 'gallery', 'button' or 'discount'.
 */
function egnitech_one_featured_reviews_markup( string $spot ): string {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return '';
	}

	$product_id = get_queried_object_id();
	$reviews    = egnitech_one_featured_reviews_to_show( $product_id );
	$screens    = $reviews ? ( egnitech_one_featured_review_spots( $product_id )[ $spot ] ?? '' ) : '';
	return '' === $screens ? '' : egnitech_one_render_featured_reviews( $reviews, $screens );
}

/**
 * Below the gallery: inside the product page's gallery column, before it closes. That column holds
 * the gallery in both Gallery Layout modes and survives a template saved in the Site Editor.
 * Never after the column: the details grid has two columns, and a third item would take the
 * right-hand cell, pushing the title, price and buttons below the gallery.
 *
 * @param string $block_content Block HTML.
 * @param array  $block         Block data.
 * @return string Modified block content.
 */
function egnitech_one_featured_reviews_in_gallery_column( string $block_content, array $block ): string {
	if ( is_admin() || 'core/group' !== ( $block['blockName'] ?? '' ) || ! str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'egnitech-product-gallery-column' ) ) {
		return $block_content;
	}

	$reviews = egnitech_one_featured_reviews_markup( 'gallery' );
	$end     = strrpos( $block_content, '</div>' );
	return '' === $reviews || false === $end ? $block_content : substr_replace( $block_content, $reviews, $end, 0 );
}
add_filter( 'render_block', 'egnitech_one_featured_reviews_in_gallery_column', 10, 2 );

/**
 * Before the bulk-discount box (priority 15 on the same hook; the delivery estimate is 20).
 * Outside the form: another child breaks the quantity and button row's grid.
 */
function egnitech_one_featured_reviews_before_form(): void {
	echo egnitech_one_featured_reviews_markup( 'discount' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built.
}
add_action( 'woocommerce_before_add_to_cart_form', 'egnitech_one_featured_reviews_before_form', 10 );

/**
 * Below the buy button: after the form, inside the add-to-cart block, so above the trust badges.
 */
function egnitech_one_featured_reviews_after_form(): void {
	echo egnitech_one_featured_reviews_markup( 'button' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built.
}
add_action( 'woocommerce_after_add_to_cart_form', 'egnitech_one_featured_reviews_after_form' );

/**
 * Cached product pages carry the heading, the placements, the slider settings and the site-wide
 * reviews, so clear them when any of those changes.
 */
function egnitech_one_purge_cache_on_featured_reviews_change(): void {
	if ( function_exists( 'egnitech_one_purge_all_site_cache' ) ) {
		egnitech_one_purge_all_site_cache();
	}
}
add_action( 'update_option_egnitech_one_woocommerce_featured_reviews', 'egnitech_one_purge_cache_on_featured_reviews_change' );
add_action( 'add_option_egnitech_one_woocommerce_featured_reviews', 'egnitech_one_purge_cache_on_featured_reviews_change' );
add_action( 'update_option_egnitech_one_woocommerce_featured_reviews_heading', 'egnitech_one_purge_cache_on_featured_reviews_change' );
add_action( 'add_option_egnitech_one_woocommerce_featured_reviews_heading', 'egnitech_one_purge_cache_on_featured_reviews_change' );
add_action( 'update_option_egnitech_one_woocommerce_featured_reviews_desktop', 'egnitech_one_purge_cache_on_featured_reviews_change' );
add_action( 'add_option_egnitech_one_woocommerce_featured_reviews_desktop', 'egnitech_one_purge_cache_on_featured_reviews_change' );
add_action( 'update_option_egnitech_one_woocommerce_featured_reviews_mobile', 'egnitech_one_purge_cache_on_featured_reviews_change' );
add_action( 'add_option_egnitech_one_woocommerce_featured_reviews_mobile', 'egnitech_one_purge_cache_on_featured_reviews_change' );
add_action( 'update_option_egnitech_one_woocommerce_featured_reviews_autoslide', 'egnitech_one_purge_cache_on_featured_reviews_change' );
add_action( 'add_option_egnitech_one_woocommerce_featured_reviews_autoslide', 'egnitech_one_purge_cache_on_featured_reviews_change' );
add_action( 'update_option_egnitech_one_woocommerce_featured_reviews_interval', 'egnitech_one_purge_cache_on_featured_reviews_change' );
add_action( 'add_option_egnitech_one_woocommerce_featured_reviews_interval', 'egnitech_one_purge_cache_on_featured_reviews_change' );

/**
 * A duplicated product starts with no reviews of its own: they are about the original.
 *
 * @param array<int, string> $exclude Meta keys WooCommerce leaves off the copy.
 * @return array<int, string>
 */
function egnitech_one_featured_reviews_skip_on_duplicate( array $exclude ): array {
	$exclude[] = EGNITECH_ONE_FEATURED_REVIEWS_META;
	return $exclude;
}
add_filter( 'woocommerce_duplicate_product_exclude_meta', 'egnitech_one_featured_reviews_skip_on_duplicate' );
