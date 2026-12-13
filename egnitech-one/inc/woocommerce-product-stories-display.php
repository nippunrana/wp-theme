<?php
declare(strict_types=1);

/**
 * Product stories on the product page: the row of circles at the chosen spot, and the story viewer,
 * one <dialog> at the end of the page. The data is in inc/woocommerce-product-stories.php; styles
 * and script in patterns/single-product-details/product-stories.*, loaded by inc/enqueue-assets.php
 * only on products with a story to show.
 *
 * Nothing heavy loads with the page: covers are lazy, a video's file is requested only when its
 * story opens, and YouTube's or Instagram's scripts only when the first story from there opens.
 * Circles never play anything. Which stories the shopper has seen, and a shared
 * link's story, are worked out in the browser: the page is cached for everyone.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A story's cover: the one chosen for it, else a Media Library picture itself, else 0 (a play sign
 * shows). Never a YouTube or Instagram thumbnail: YouTube sets a minimum size for a thumbnail that
 * starts playback, larger than a circle, and Instagram gives none.
 *
 * @param array{source: string, id: int|string, kind: string, cover: int, label: string, caption: string, active: bool} $story The story.
 */
function egnitech_one_product_story_cover( array $story ): int {
	if ( $story['cover'] ) {
		return $story['cover'];
	}
	return 'media' === $story['source'] && wp_attachment_is_image( $story['id'] ) ? $story['id'] : 0;
}

/**
 * What the viewer needs to show one story. Addresses are looked up here, at page time, from the
 * stored ids.
 *
 * @param array{source: string, id: int|string, kind: string, cover: int, label: string, caption: string, active: bool} $story The story.
 * @return array<string, string>
 */
function egnitech_one_product_story_viewer_data( array $story ): array {
	$shared = array(
		'key'     => egnitech_one_product_story_key( $story ),
		'label'   => $story['label'],
		'caption' => $story['caption'],
	);
	if ( 'youtube' === $story['source'] ) {
		return array(
			'type' => 'youtube',
			'id'   => $story['id'],
		) + $shared;
	}
	if ( 'instagram' === $story['source'] ) {
		return array(
			'type'      => 'instagram',
			'permalink' => 'https://www.instagram.com/' . $story['kind'] . '/' . $story['id'] . '/',
		) + $shared;
	}
	if ( wp_attachment_is( 'video', $story['id'] ) ) {
		$cover = egnitech_one_product_story_cover( $story );
		return array(
			'type'   => 'video',
			'src'    => (string) wp_get_attachment_url( $story['id'] ),
			'poster' => $cover ? (string) wp_get_attachment_image_url( $cover, 'large' ) : '',
		) + $shared;
	}
	return array(
		'type'   => 'image',
		'src'    => (string) wp_get_attachment_image_url( $story['id'], 'large' ),
		'srcset' => (string) wp_get_attachment_image_srcset( $story['id'], 'large' ),
		'alt'    => trim( wp_strip_all_tags( (string) get_post_meta( $story['id'], '_wp_attachment_image_alt', true ) ) ),
	) + $shared;
}

/**
 * The row of circles. Each opens the viewer at its story; the copy for the other screen size has
 * the same story numbers. The script marks the ones the shopper has seen: a thinner grey ring, and
 * the hidden "seen" note read out.
 *
 * @param list<array{source: string, id: int|string, kind: string, cover: int, label: string, caption: string, active: bool}> $stories The stories, in order.
 * @param string $screens 'both', 'desktop' or 'mobile': which side of 992px this copy shows on.
 */
function egnitech_one_render_product_stories( array $stories, string $screens ): string {
	$count = count( $stories );

	ob_start();
	?>
	<div class="egnitech-product-stories egnitech-product-stories--<?php echo esc_attr( $screens ); ?>">
		<ul class="egnitech-product-stories__list" aria-label="<?php esc_attr_e( 'Product stories', 'egnitech-one' ); ?>">
			<?php foreach ( $stories as $index => $story ) : ?>
				<?php $cover = egnitech_one_product_story_cover( $story ); ?>
				<li>
					<button type="button" class="egnitech-product-story" data-story="<?php echo (int) $index; ?>" data-key="<?php echo esc_attr( egnitech_one_product_story_key( $story ) ); ?>">
						<span class="egnitech-product-story__ring">
							<?php if ( $cover ) : ?>
								<?php echo wp_get_attachment_image( $cover, 'thumbnail', false, array( 'class' => 'egnitech-product-story__cover', 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
							<?php else : ?>
								<span class="egnitech-product-story__placeholder"><svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M8 5v14l11-7z"/></svg></span>
							<?php endif; ?>
						</span>
						<?php /* translators: 1: story position, 2: number of stories. */ ?>
						<span class="egnitech-product-story__sr"><?php echo esc_html( sprintf( __( 'Story %1$d of %2$d', 'egnitech-one' ), $index + 1, $count ) . ( '' === $story['label'] ? '' : ': ' ) ); ?></span>
						<?php if ( '' !== $story['label'] ) : ?>
							<span class="egnitech-product-story__label"><?php echo esc_html( $story['label'] ); ?></span>
						<?php endif; ?>
						<?php /* translators: read out after a story circle the shopper has already watched. */ ?>
						<span class="egnitech-product-story__sr egnitech-product-story__seen" hidden><?php esc_html_e( '(seen)', 'egnitech-one' ); ?></span>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * The circles for the product being viewed, if it shows them at this spot, or ''.
 *
 * @param string $spot A key of egnitech_one_product_story_placements().
 */
function egnitech_one_product_stories_markup( string $spot ): string {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return '';
	}

	$product_id = get_queried_object_id();
	$stories    = egnitech_one_product_stories_to_show( $product_id );
	$screens    = $stories ? ( egnitech_one_product_story_spots( $product_id )[ $spot ] ?? '' ) : '';
	return '' === $screens ? '' : egnitech_one_render_product_stories( $stories, $screens );
}

/**
 * Above the title, below the gallery: the two spots inside the product page's columns. Both
 * columns survive a template saved in the Site Editor.
 *
 * Above the title goes first inside the details column. Below the gallery goes last inside the
 * gallery column, after any featured reviews there (their filter runs at priority 10). Never
 * after a column: the details grid has two columns, and a third item would take the right-hand
 * cell, pushing the title, price and buttons below the gallery.
 *
 * @param string $block_content Block HTML.
 * @param array  $block         Block data.
 * @return string Modified block content.
 */
function egnitech_one_product_stories_in_columns( string $block_content, array $block ): string {
	if ( is_admin() || 'core/group' !== ( $block['blockName'] ?? '' ) ) {
		return $block_content;
	}
	$class_name = (string) ( $block['attrs']['className'] ?? '' );

	if ( str_contains( $class_name, 'egnitech-product-info-column' ) ) {
		$stories = egnitech_one_product_stories_markup( 'above_title' );
		$start   = preg_match( '/^\s*<[^>]+>/', $block_content, $match ) ? strlen( $match[0] ) : false;
		return '' === $stories || false === $start ? $block_content : substr_replace( $block_content, $stories, $start, 0 );
	}

	if ( str_contains( $class_name, 'egnitech-product-gallery-column' ) ) {
		$stories = egnitech_one_product_stories_markup( 'gallery' );
		$end     = strrpos( $block_content, '</div>' );
		return '' === $stories || false === $end ? $block_content : substr_replace( $block_content, $stories, $end, 0 );
	}

	return $block_content;
}
add_filter( 'render_block', 'egnitech_one_product_stories_in_columns', 11, 2 );

/**
 * Below the title: under the title and star rating, before the price. Only the product's own
 * price block (as the sale badge in inc/theme-setup.php), never a related product's. After the
 * badge's filter, so its search for the price never sees the circles.
 *
 * @param string $block_content Block HTML.
 * @param array  $block         Block data.
 * @return string Modified block content.
 */
function egnitech_one_product_stories_before_price( string $block_content, array $block ): string {
	if ( is_admin() || 'woocommerce/product-price' !== ( $block['blockName'] ?? '' ) || empty( $block['attrs']['isDescendentOfSingleProductTemplate'] ) ) {
		return $block_content;
	}
	return egnitech_one_product_stories_markup( 'below_title' ) . $block_content;
}
add_filter( 'render_block', 'egnitech_one_product_stories_before_price', 11, 2 );

/**
 * Before the bulk-discount box: after featured reviews there (priority 10), before the box (15).
 * Outside the form: another child breaks the quantity and button row's grid.
 */
function egnitech_one_product_stories_before_form(): void {
	echo egnitech_one_product_stories_markup( 'discount' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built.
}
add_action( 'woocommerce_before_add_to_cart_form', 'egnitech_one_product_stories_before_form', 12 );

/**
 * Below the buy button: after the form and after featured reviews there (priority 10), inside the
 * add-to-cart block, so above the trust badges.
 */
function egnitech_one_product_stories_after_form(): void {
	echo egnitech_one_product_stories_markup( 'button' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built.
}
add_action( 'woocommerce_after_add_to_cart_form', 'egnitech_one_product_stories_after_form', 11 );

/**
 * The story viewer, once, at the end of the page: a modal <dialog> sits above everything, and
 * inside a column it would inherit that column's styles. The script fills it from data-stories.
 */
function egnitech_one_render_product_story_viewer(): void {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	$stories = egnitech_one_product_stories_to_show( get_queried_object_id() );
	if ( ! $stories ) {
		return;
	}

	$i18n = array(
		/* translators: 1: story position, 2: number of stories. */
		'position' => __( 'Story %1$d of %2$d', 'egnitech-one' ),
		'pause'    => __( 'Pause', 'egnitech-one' ),
		'play'     => __( 'Play', 'egnitech-one' ),
	);
	$icon = 'width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"';
	?>
	<dialog class="egnitech-story-viewer" aria-label="<?php esc_attr_e( 'Product stories', 'egnitech-one' ); ?>" data-stories="<?php echo esc_attr( (string) wp_json_encode( array_map( 'egnitech_one_product_story_viewer_data', $stories ) ) ); ?>" data-i18n="<?php echo esc_attr( (string) wp_json_encode( $i18n ) ); ?>">
		<div class="egnitech-story-viewer__panel">
			<div class="egnitech-story-viewer__stage">
				<?php /* Not draggable: a mouse hold would start the browser's own drag and cancel the pause. */ ?>
				<img class="egnitech-story-viewer__image" alt="" sizes="(min-width: 992px) min(50.625vh, 484px), 100vw" draggable="false" hidden />
				<video class="egnitech-story-viewer__video" playsinline muted hidden></video>
				<?php /* YouTube's player or Instagram's post, put here by product-stories-embeds.js. */ ?>
				<div class="egnitech-story-viewer__embed" hidden></div>
			</div>
			<div class="egnitech-story-viewer__top">
				<div class="egnitech-story-viewer__bars" aria-hidden="true">
					<?php foreach ( $stories as $story ) : ?>
						<span class="egnitech-story-viewer__bar"><span></span></span>
					<?php endforeach; ?>
				</div>
				<div class="egnitech-story-viewer__head">
					<p class="egnitech-story-viewer__label" hidden></p>
					<div class="egnitech-story-viewer__controls">
						<?php /* First in the dialog, so it takes the focus on opening: Space then pauses. */ ?>
						<button type="button" class="egnitech-story-viewer__timer" aria-label="<?php esc_attr_e( 'Pause', 'egnitech-one' ); ?>">
							<svg width="40" height="40" viewBox="0 0 40 40" aria-hidden="true" focusable="false"><circle class="egnitech-story-viewer__ring-track" cx="20" cy="20" r="17" fill="none" stroke-width="3"/><circle class="egnitech-story-viewer__ring-fill" cx="20" cy="20" r="17" fill="none" stroke-width="3"/></svg>
							<span class="egnitech-story-viewer__seconds" aria-hidden="true"></span>
							<svg class="egnitech-story-viewer__play" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M8 5v14l11-7z"/></svg>
						</button>
						<button type="button" class="egnitech-story-viewer__sound" aria-pressed="false" aria-label="<?php esc_attr_e( 'Sound', 'egnitech-one' ); ?>">
							<svg class="is-off" <?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attributes. ?>><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="m23 9-6 6M17 9l6 6"/></svg>
							<svg class="is-on" <?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attributes. ?>><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>
						</button>
						<button type="button" class="egnitech-story-viewer__close" aria-label="<?php esc_attr_e( 'Close stories', 'egnitech-one' ); ?>">
							<svg <?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attributes. ?>><path d="M18 6 6 18M6 6l12 12"/></svg>
						</button>
					</div>
				</div>
			</div>
			<div class="egnitech-story-viewer__foot">
				<p class="egnitech-story-viewer__caption" hidden></p>
				<button type="button" class="wp-element-button egnitech-story-viewer__buy"></button>
			</div>
		</div>
		<button type="button" class="egnitech-story-viewer__nav is-prev" aria-label="<?php esc_attr_e( 'Previous story', 'egnitech-one' ); ?>">
			<svg <?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attributes. ?>><path d="m15 18-6-6 6-6"/></svg>
		</button>
		<button type="button" class="egnitech-story-viewer__nav is-next" aria-label="<?php esc_attr_e( 'Next story', 'egnitech-one' ); ?>">
			<svg <?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attributes. ?>><path d="m9 18 6-6-6-6"/></svg>
		</button>
		<p class="egnitech-story-viewer__status" role="status"></p>
	</dialog>
	<?php
}
add_action( 'wp_footer', 'egnitech_one_render_product_story_viewer' );
