<?php
declare(strict_types=1);

/**
 * Product stories: up to five short videos or pictures per product, and three site-wide, shown on
 * the product page as a row of circles that open a story viewer. This file holds the data (cleaning, reading, where the
 * circles go); the product page is in inc/woocommerce-product-stories-display.php, and the
 * product's box, its save handler and the Theme Options card in
 * inc/woocommerce-product-stories-admin.php. The settings are registered in inc/admin-options.php.
 * Rules: docs/built-systems/woocommerce-product-page.md (Product stories).
 *
 * A story is stored by what names it at its source, never by its address: a Media Library file by
 * its id, a YouTube video by its id, an Instagram post or reel by its code and which of the two it
 * is. An address breaks when the site moves or a file is replaced, and a stored link could point
 * anywhere.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Most stories a product can hold, and the site-wide list. Enforced on save, not only in the box. */
const EGNITECH_ONE_PRODUCT_STORIES_LIMIT      = 5;
const EGNITECH_ONE_SITE_PRODUCT_STORIES_LIMIT = 3;

/** Longest label under a circle, in characters: about what fits under it on one line. */
const EGNITECH_ONE_PRODUCT_STORY_LABEL_LIMIT = 24;

/** Longest caption, in characters: what a shopper reads in a picture's 5 seconds (about 17 a second). */
const EGNITECH_ONE_PRODUCT_STORY_CAPTION_LIMIT = 80;

/** Product meta: the story list, its placement per screen ('' means the site's) and the site-wide switch ('no' means off). */
const EGNITECH_ONE_PRODUCT_STORIES_META         = '_egnitech_product_stories';
const EGNITECH_ONE_PRODUCT_STORIES_DESKTOP_META = '_egnitech_product_stories_desktop';
const EGNITECH_ONE_PRODUCT_STORIES_MOBILE_META  = '_egnitech_product_stories_mobile';
const EGNITECH_ONE_PRODUCT_STORIES_SITE_META    = '_egnitech_product_stories_site';

/** Theme Options settings (registered in inc/admin-options.php), and the placement used until they are saved. */
const EGNITECH_ONE_PRODUCT_STORIES_OPTION         = 'egnitech_one_woocommerce_product_stories';
const EGNITECH_ONE_PRODUCT_STORIES_DESKTOP_OPTION = 'egnitech_one_woocommerce_product_stories_desktop';
const EGNITECH_ONE_PRODUCT_STORIES_MOBILE_OPTION  = 'egnitech_one_woocommerce_product_stories_mobile';
const EGNITECH_ONE_PRODUCT_STORIES_PLACEMENT      = 'above_title';

/**
 * Where the circles can be shown, by the name stored for each.
 *
 * @return array<string, string>
 */
function egnitech_one_product_story_placements(): array {
	return array(
		'above_title' => __( 'Above the title', 'egnitech-one' ),
		'below_title' => __( 'Below the title', 'egnitech-one' ),
		'gallery'     => __( 'Below the gallery', 'egnitech-one' ),
		'button'      => __( 'Below the buy button', 'egnitech-one' ),
		'discount'    => __( 'Before the bulk-discount box', 'egnitech-one' ),
	);
}

/**
 * The id a YouTube or Instagram story stores, as a regular expression without delimiters or
 * anchors. The editor's script reads these same patterns, so an id the box takes from a pasted
 * link is one a save keeps.
 *
 * @return array<string, string>
 */
function egnitech_one_product_story_id_patterns(): array {
	return array(
		'youtube'   => '[A-Za-z0-9_-]{11}',
		'instagram' => '[A-Za-z0-9_-]{1,64}',
	);
}

/**
 * Cleans a story list, and is run again on every read. Keeps a Media Library story only while its
 * id is an image or video there (a deleted file drops out), and a YouTube or Instagram story only
 * while its id fits that site's pattern. Empties a cover that is not an image, cleans the label
 * and caption, and keeps at most the limit. A story saved before YouTube and Instagram were added
 * has no source: it is a Media Library one.
 *
 * Not a sanitize callback itself: WordPress passes a meta callback the meta key second. Use the
 * product and site-wide wrappers below.
 *
 * @param mixed $stories Raw list: array of array{source, id, kind, cover, label, caption, active}.
 * @param int   $limit   Most stories to keep.
 * @return list<array{source: string, id: int|string, kind: string, cover: int, label: string, caption: string, active: bool}>
 */
function egnitech_one_clean_product_stories( mixed $stories, int $limit ): array {
	if ( ! is_array( $stories ) ) {
		return array();
	}

	$patterns = egnitech_one_product_story_id_patterns();
	$clean    = array();
	foreach ( $stories as $story ) {
		if ( ! is_array( $story ) ) {
			continue;
		}

		$source = is_string( $story['source'] ?? null ) ? $story['source'] : 'media';
		if ( 'media' === $source ) {
			$id = is_numeric( $story['id'] ?? null ) ? absint( $story['id'] ) : 0;
			if ( ! $id || ! ( wp_attachment_is_image( $id ) || wp_attachment_is( 'video', $id ) ) ) {
				continue;
			}
		} elseif ( isset( $patterns[ $source ] ) && is_string( $story['id'] ?? null ) && preg_match( '/^' . $patterns[ $source ] . '$/D', $story['id'] ) ) {
			// Never hand this id to an attachment function: WordPress reads "12_abc" as attachment 12.
			$id = $story['id'];
		} else {
			continue;
		}
		$kind = '';
		if ( 'instagram' === $source ) {
			$kind = 'reel' === ( $story['kind'] ?? null ) ? 'reel' : 'p';
		}
		$cover = is_numeric( $story['cover'] ?? null ) ? absint( $story['cover'] ) : 0;

		$clean[] = array(
			'source'  => $source,
			'id'      => $id,
			'kind'    => $kind,
			'cover'   => $cover > 0 && wp_attachment_is_image( $cover ) ? $cover : 0,
			'label'   => egnitech_one_featured_review_line( $story['label'] ?? '', EGNITECH_ONE_PRODUCT_STORY_LABEL_LIMIT ),
			'caption' => egnitech_one_featured_review_line( $story['caption'] ?? '', EGNITECH_ONE_PRODUCT_STORY_CAPTION_LIMIT ),
			'active'  => ! empty( $story['active'] ),
		);

		if ( count( $clean ) === $limit ) {
			break;
		}
	}
	return $clean;
}

/**
 * Cleans a product's story list: the product meta's sanitize callback.
 *
 * @return list<array{source: string, id: int|string, kind: string, cover: int, label: string, caption: string, active: bool}>
 */
function egnitech_one_sanitize_product_stories( mixed $stories ): array {
	return egnitech_one_clean_product_stories( $stories, EGNITECH_ONE_PRODUCT_STORIES_LIMIT );
}

/**
 * Cleans the site-wide story list: the Theme Options setting's sanitize callback.
 *
 * @return list<array{source: string, id: int|string, kind: string, cover: int, label: string, caption: string, active: bool}>
 */
function egnitech_one_sanitize_site_product_stories( mixed $stories ): array {
	return egnitech_one_clean_product_stories( $stories, EGNITECH_ONE_SITE_PRODUCT_STORIES_LIMIT );
}

/**
 * Cleans a product's site-wide switch (the meta's sanitize callback): only 'no' is off.
 */
function egnitech_one_sanitize_product_stories_site_switch( mixed $value ): string {
	return 'no' === $value ? 'no' : 'yes';
}

/**
 * Cleans a product's own placement (the meta's sanitize callback): a placement that is not
 * offered becomes '', which means the site's.
 */
function egnitech_one_sanitize_product_story_placement( mixed $placement ): string {
	return is_string( $placement ) && isset( egnitech_one_product_story_placements()[ $placement ] ) ? $placement : '';
}

/**
 * Cleans the site's placement for either screen size (Theme Options): anything not offered
 * becomes the starting value.
 */
function egnitech_one_sanitize_site_product_story_placement( mixed $placement ): string {
	$placement = egnitech_one_sanitize_product_story_placement( $placement );
	return '' === $placement ? EGNITECH_ONE_PRODUCT_STORIES_PLACEMENT : $placement;
}

/**
 * Registers the product meta so every write (the box, WP-CLI, imports) is cleaned the same way.
 */
function egnitech_one_register_product_stories_meta(): void {
	register_post_meta(
		'product',
		EGNITECH_ONE_PRODUCT_STORIES_META,
		array(
			'type'              => 'array',
			'single'            => true,
			'sanitize_callback' => 'egnitech_one_sanitize_product_stories',
		)
	);
	foreach ( array( EGNITECH_ONE_PRODUCT_STORIES_DESKTOP_META, EGNITECH_ONE_PRODUCT_STORIES_MOBILE_META ) as $meta_key ) {
		register_post_meta(
			'product',
			$meta_key,
			array(
				'type'              => 'string',
				'single'            => true,
				'sanitize_callback' => 'egnitech_one_sanitize_product_story_placement',
			)
		);
	}
	register_post_meta(
		'product',
		EGNITECH_ONE_PRODUCT_STORIES_SITE_META,
		array(
			'type'              => 'string',
			'single'            => true,
			'sanitize_callback' => 'egnitech_one_sanitize_product_stories_site_switch',
		)
	);
}
add_action( 'init', 'egnitech_one_register_product_stories_meta' );

/**
 * The site's placement for one screen size.
 *
 * @param string $device 'desktop' (992px and up) or 'mobile'.
 */
function egnitech_one_site_product_story_placement( string $device ): string {
	$option = 'mobile' === $device ? EGNITECH_ONE_PRODUCT_STORIES_MOBILE_OPTION : EGNITECH_ONE_PRODUCT_STORIES_DESKTOP_OPTION;
	return egnitech_one_sanitize_site_product_story_placement( egnitech_one_get_option( $option, EGNITECH_ONE_PRODUCT_STORIES_PLACEMENT ) );
}

/**
 * A product's placement for one screen size: its own, or the site's when it has none. The box and
 * the product page both read it here, so they cannot disagree.
 *
 * @param string $device 'desktop' (992px and up) or 'mobile'.
 */
function egnitech_one_product_story_placement( int $product_id, string $device ): string {
	$meta_key  = 'mobile' === $device ? EGNITECH_ONE_PRODUCT_STORIES_MOBILE_META : EGNITECH_ONE_PRODUCT_STORIES_DESKTOP_META;
	$placement = egnitech_one_sanitize_product_story_placement( get_post_meta( $product_id, $meta_key, true ) );
	return '' === $placement ? egnitech_one_site_product_story_placement( $device ) : $placement;
}

/**
 * A product's own stories, in order, switched-off ones included.
 *
 * @return list<array{source: string, id: int|string, kind: string, cover: int, label: string, caption: string, active: bool}>
 */
function egnitech_one_get_product_stories( int $product_id ): array {
	return egnitech_one_sanitize_product_stories( get_post_meta( $product_id, EGNITECH_ONE_PRODUCT_STORIES_META, true ) );
}

/**
 * The site-wide stories, in order, switched-off ones included. Cleaned here as well as on save:
 * the setting's sanitizer exists only inside wp-admin.
 *
 * @return list<array{source: string, id: int|string, kind: string, cover: int, label: string, caption: string, active: bool}>
 */
function egnitech_one_get_site_product_stories(): array {
	return egnitech_one_sanitize_site_product_stories( egnitech_one_get_option( EGNITECH_ONE_PRODUCT_STORIES_OPTION, array() ) );
}

/**
 * Whether a product shows the site-wide stories after its own. On unless switched off and saved.
 */
function egnitech_one_shows_site_product_stories( int $product_id ): bool {
	return 'no' !== get_post_meta( $product_id, EGNITECH_ONE_PRODUCT_STORIES_SITE_META, true );
}

/**
 * The stories a product's page shows: its own switched-on ones, then, unless the product says
 * otherwise, the switched-on site-wide ones. The only place the two lists meet, so the files
 * loaded, the circles and the viewer always agree.
 *
 * @return list<array{source: string, id: int|string, kind: string, cover: int, label: string, caption: string, active: bool}>
 */
function egnitech_one_product_stories_to_show( int $product_id ): array {
	$stories = egnitech_one_get_product_stories( $product_id );
	if ( egnitech_one_shows_site_product_stories( $product_id ) ) {
		$stories = array_merge( $stories, egnitech_one_get_site_product_stories() );
	}
	return array_values( array_filter( $stories, static fn( array $story ): bool => $story['active'] ) );
}

/**
 * A story's key: what a shared link (#story-{key}) and the shopper's seen list name it by. Never
 * its position, so reordering keeps old links working. The source comes first, so a YouTube id or
 * an Instagram code can never collide with a Media Library id. Letters, digits, hyphens and
 * underscores only (YouTube and Instagram ids use all four). Changing it breaks every link already
 * shared.
 *
 * @param array{source: string, id: int|string, kind: string, cover: int, label: string, caption: string, active: bool} $story The story.
 */
function egnitech_one_product_story_key( array $story ): string {
	return $story['source'] . '-' . $story['id'];
}

/**
 * Where a product's circles print, and for which screens: spot => 'both', 'desktop' or 'mobile'.
 * One spot for both screens means one copy; two spots mean a copy in each, and CSS shows one.
 *
 * WooCommerce prints no add-to-cart area for a simple product it cannot sell (out of stock, or no
 * price), so the button and bulk-discount spots do not exist there. Circles meant for either show
 * above the title instead.
 *
 * @return array<string, string>
 */
function egnitech_one_product_story_spots( int $product_id ): array {
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return array();
	}
	$no_form = $product->is_type( 'simple' ) && ( ! $product->is_purchasable() || ! $product->is_in_stock() );

	$spots = array();
	foreach ( array( 'desktop', 'mobile' ) as $device ) {
		$spot = egnitech_one_product_story_placement( $product_id, $device );
		if ( $no_form && in_array( $spot, array( 'button', 'discount' ), true ) ) {
			$spot = 'above_title';
		}
		$spots[ $spot ][] = $device;
	}
	return array_map( static fn( array $devices ): string => 2 === count( $devices ) ? 'both' : $devices[0], $spots );
}

/**
 * Cached product pages carry the placements and the site-wide stories, so clear them when any changes.
 */
function egnitech_one_purge_cache_on_product_stories_change(): void {
	if ( function_exists( 'egnitech_one_purge_all_site_cache' ) ) {
		egnitech_one_purge_all_site_cache();
	}
}
add_action( 'update_option_egnitech_one_woocommerce_product_stories_desktop', 'egnitech_one_purge_cache_on_product_stories_change' );
add_action( 'add_option_egnitech_one_woocommerce_product_stories_desktop', 'egnitech_one_purge_cache_on_product_stories_change' );
add_action( 'update_option_egnitech_one_woocommerce_product_stories_mobile', 'egnitech_one_purge_cache_on_product_stories_change' );
add_action( 'add_option_egnitech_one_woocommerce_product_stories_mobile', 'egnitech_one_purge_cache_on_product_stories_change' );
add_action( 'update_option_egnitech_one_woocommerce_product_stories', 'egnitech_one_purge_cache_on_product_stories_change' );
add_action( 'add_option_egnitech_one_woocommerce_product_stories', 'egnitech_one_purge_cache_on_product_stories_change' );
