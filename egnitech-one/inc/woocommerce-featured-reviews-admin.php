<?php
declare(strict_types=1);

/**
 * Featured reviews in wp-admin: the product's Featured Reviews box and its save handler, the
 * Featured Reviews card in Theme Options > WooCommerce, and the review rows both share. The data
 * and the product page are in inc/woocommerce-featured-reviews.php; the Theme Options settings are
 * registered in inc/admin-options.php. Styles and script: assets/{css,js}/admin-featured-reviews.*.
 *
 * Everything here sits inside a form (the product's, or Theme Options'): every button is
 * type="button", nothing may contain a <form>, and the row <template> holds no ids.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Featured Reviews box on the product edit screen.
 */
function egnitech_one_add_featured_reviews_metabox(): void {
	add_meta_box(
		'egnitech-product-featured-reviews',
		__( 'Featured Reviews', 'egnitech-one' ),
		'egnitech_one_render_featured_reviews_metabox',
		'product',
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes', 'egnitech_one_add_featured_reviews_metabox' );

/**
 * Prints the box: where the reviews show, the site-wide switch, then the product's own reviews.
 */
function egnitech_one_render_featured_reviews_metabox( \WP_Post $post ): void {
	wp_nonce_field( 'egnitech_save_featured_reviews', 'egnitech_featured_reviews_nonce' );

	$placements = egnitech_one_featured_review_placements();
	$devices    = array(
		'desktop' => __( 'On computers', 'egnitech-one' ),
		'mobile'  => __( 'On phones and tablets', 'egnitech-one' ),
	);
	$site_count = count( array_filter( egnitech_one_get_site_featured_reviews(), static fn( array $review ): bool => $review['active'] ) );
	?>
	<div class="egnitech-featured-reviews-box">
		<p class="description">
			<?php esc_html_e( 'Paste your customers\' own words, from WhatsApp, email or a phone call, with their permission. Trim them if you need to, but do not reword them. Shown as a slider on this product\'s page.', 'egnitech-one' ); ?>
		</p>

		<div class="egnitech-featured-reviews-box__settings">
			<?php foreach ( $devices as $device => $label ) : ?>
				<?php $meta_key = 'mobile' === $device ? EGNITECH_ONE_FEATURED_REVIEWS_MOBILE_META : EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP_META; ?>
				<?php $value = egnitech_one_sanitize_product_featured_review_placement( get_post_meta( $post->ID, $meta_key, true ) ); ?>
				<label class="egnitech-featured-reviews-box__setting">
					<span class="egnitech-featured-reviews-box__label"><?php echo esc_html( $label ); ?></span>
					<select name="egnitech_featured_reviews_<?php echo esc_attr( $device ); ?>">
						<?php /* translators: %s: where the site shows the reviews, e.g. "Below the gallery". Set in Theme Options. */ ?>
						<option value=""><?php echo esc_html( sprintf( __( 'Site default (%s)', 'egnitech-one' ), $placements[ egnitech_one_site_featured_review_placement( $device ) ] ) ); ?></option>
						<?php foreach ( $placements as $placement => $placement_label ) : ?>
							<option value="<?php echo esc_attr( $placement ); ?>" <?php selected( $placement, $value ); ?>><?php echo esc_html( $placement_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endforeach; ?>

			<label class="egnitech-featured-reviews-box__site">
				<input type="checkbox" name="egnitech_featured_reviews_site" value="yes" <?php checked( egnitech_one_shows_site_featured_reviews( $post->ID ) ); ?> />
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: number of site-wide reviews switched on in Theme Options. */
						_n( 'Also show the site-wide review (%d is set), after this product\'s own', 'Also show the site-wide reviews (%d are set), after this product\'s own', $site_count, 'egnitech-one' ),
						$site_count
					)
				);
				?>
			</label>

			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a class="egnitech-featured-reviews-box__link" href="<?php echo esc_url( admin_url( 'themes.php?page=egnitech-one-options#tab-woocommerce' ) ); ?>"><?php esc_html_e( 'Change site default and site-wide reviews', 'egnitech-one' ); ?></a>
			<?php endif; ?>
		</div>

		<?php egnitech_one_render_featured_reviews_editor( 'egnitech_featured_reviews', egnitech_one_get_featured_reviews( $post->ID ) ); ?>
	</div>
	<?php
}

/**
 * Saves the box. The nonce shows the box was on the page; Quick Edit posts none, so it changes nothing.
 *
 * @param int $post_id The ID of the product being saved.
 */
function egnitech_one_save_featured_reviews( int $post_id ): void {
	if ( ! isset( $_POST['egnitech_featured_reviews_nonce'] ) || ! wp_verify_nonce( $_POST['egnitech_featured_reviews_nonce'], 'egnitech_save_featured_reviews' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// No list posted means every review was removed: an empty list is stored. Unslashed by
	// update_post_meta() and cleaned by egnitech_one_sanitize_featured_reviews(), registered with the meta.
	$reviews = isset( $_POST['egnitech_featured_reviews'] ) && is_array( $_POST['egnitech_featured_reviews'] ) ? array_values( $_POST['egnitech_featured_reviews'] ) : array();
	update_post_meta( $post_id, EGNITECH_ONE_FEATURED_REVIEWS_META, $reviews );

	// '' (Site default) and anything not offered mean the site's placement.
	update_post_meta( $post_id, EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP_META, $_POST['egnitech_featured_reviews_desktop'] ?? '' );
	update_post_meta( $post_id, EGNITECH_ONE_FEATURED_REVIEWS_MOBILE_META, $_POST['egnitech_featured_reviews_mobile'] ?? '' );

	// Always stored, so that switched off ('no') differs from never saved (on).
	update_post_meta( $post_id, EGNITECH_ONE_FEATURED_REVIEWS_SITE_META, isset( $_POST['egnitech_featured_reviews_site'] ) ? 'yes' : 'no' );
}
add_action( 'save_post_product', 'egnitech_one_save_featured_reviews' );

/**
 * Prints the review rows, the Add button and the row template the script clones. Shared by the
 * product box and Theme Options.
 *
 * @param string $name    The posted field: rows post as {$name}[n][…].
 * @param list<array{name: string, subtitle: string, text: string, image: int, stars: int, active: bool}> $reviews The reviews, in order.
 */
function egnitech_one_render_featured_reviews_editor( string $name, array $reviews ): void {
	$count = count( $reviews );

	/* translators: 1: number of reviews, 2: most reviews allowed. */
	$count_format = __( '%1$d of %2$d reviews', 'egnitech-one' );

	// Strings the script needs, kept here so each is written once.
	$i18n = array(
		'count'       => $count_format,
		/* translators: 1: review position, 2: number of reviews. */
		'added'       => __( 'Review added at position %1$d of %2$d.', 'egnitech-one' ),
		'removed'     => __( 'Review removed.', 'egnitech-one' ),
		/* translators: 1: review position, 2: number of reviews. */
		'moved'       => __( 'Review moved to position %1$d of %2$d.', 'egnitech-one' ),
		'choosePhoto' => __( 'Choose the reviewer\'s photo', 'egnitech-one' ),
		'usePhoto'    => __( 'Use this photo', 'egnitech-one' ),
		'photoSet'    => __( 'Photo chosen.', 'egnitech-one' ),
		'photoRemoved' => __( 'Photo removed. Their initials will show instead.', 'egnitech-one' ),
		/* translators: 1: characters typed, 2: most characters allowed. */
		'chars'       => __( '%1$d / %2$d', 'egnitech-one' ),
	);

	$empty_review = array(
		'name'     => '',
		'subtitle' => '',
		'text'     => '',
		'image'    => 0,
		'stars'    => 0,
		'active'   => true,
	);
	?>
	<div class="egnitech-featured-reviews-editor<?php echo 0 === $count ? ' is-empty' : ''; ?>" data-limit="<?php echo (int) EGNITECH_ONE_FEATURED_REVIEWS_LIMIT; ?>" data-text-limit="<?php echo (int) EGNITECH_ONE_FEATURED_REVIEW_TEXT_LIMIT; ?>" data-next-index="<?php echo (int) $count; ?>" data-i18n="<?php echo esc_attr( (string) wp_json_encode( $i18n ) ); ?>">
		<ul class="egnitech-featured-reviews-editor__list">
			<?php
			foreach ( $reviews as $index => $review ) {
				egnitech_one_render_featured_review_item( $name, (string) $index, $review );
			}
			?>
		</ul>

		<p class="egnitech-featured-reviews-editor__empty"><?php esc_html_e( 'No reviews yet.', 'egnitech-one' ); ?></p>

		<div class="egnitech-featured-reviews-editor__footer">
			<button type="button" class="button egnitech-featured-reviews-editor__add" <?php disabled( $count >= EGNITECH_ONE_FEATURED_REVIEWS_LIMIT ); ?>>
				<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
				<?php esc_html_e( 'Add review', 'egnitech-one' ); ?>
			</button>
			<span class="egnitech-featured-reviews-editor__count"><?php echo esc_html( sprintf( $count_format, $count, EGNITECH_ONE_FEATURED_REVIEWS_LIMIT ) ); ?></span>
		</div>

		<template class="egnitech-featured-reviews-editor__template">
			<?php egnitech_one_render_featured_review_item( $name, '__INDEX__', $empty_review ); ?>
		</template>
	</div>
	<?php
}

/**
 * Prints one review row. Also printed once inside the <template>, with index "__INDEX__", which the
 * script replaces with a fresh number. No ids in here: clones would repeat them.
 *
 * @param string $name   The posted field the row belongs to.
 * @param string $index  Position in the posted list.
 * @param array{name: string, subtitle: string, text: string, image: int, stars: int, active: bool} $review The review.
 */
function egnitech_one_render_featured_review_item( string $name, string $index, array $review ): void {
	$field = $name . '[' . $index . ']';
	$photo = $review['image'] ? (string) wp_get_attachment_image_url( $review['image'], 'thumbnail' ) : '';
	$chars = mb_strlen( $review['text'] );
	?>
	<li class="egnitech-featured-review-item">
		<div class="egnitech-featured-review-item__head">
			<label class="egnitech-featured-review-switch" title="<?php esc_attr_e( 'Show on the product page', 'egnitech-one' ); ?>">
				<input type="checkbox" name="<?php echo esc_attr( $field ); ?>[active]" value="1" <?php checked( $review['active'] ); ?> />
				<span class="screen-reader-text"><?php esc_html_e( 'Show this review on the product page', 'egnitech-one' ); ?></span>
			</label>

			<button type="button" class="egnitech-featured-review-item__photo" data-action="photo" aria-label="<?php esc_attr_e( 'Choose the reviewer\'s photo', 'egnitech-one' ); ?>" title="<?php esc_attr_e( 'Photo (optional)', 'egnitech-one' ); ?>">
				<img src="<?php echo esc_url( $photo ); ?>" alt="" width="40" height="40"<?php echo '' === $photo ? ' hidden' : ''; ?> />
				<span class="egnitech-featured-review-item__initials" aria-hidden="true"<?php echo '' === $photo ? '' : ' hidden'; ?>><?php echo esc_html( egnitech_one_featured_review_initials( $review['name'] ) ); ?></span>
			</button>
			<input type="hidden" name="<?php echo esc_attr( $field ); ?>[image]" value="<?php echo (int) $review['image']; ?>" />

			<input type="text" name="<?php echo esc_attr( $field ); ?>[name]" value="<?php echo esc_attr( $review['name'] ); ?>" class="egnitech-featured-review-item__name" maxlength="<?php echo (int) EGNITECH_ONE_FEATURED_REVIEW_LINE_LIMIT; ?>" aria-label="<?php esc_attr_e( 'Name', 'egnitech-one' ); ?>" placeholder="<?php esc_attr_e( 'Name, e.g. Ravi Kumar', 'egnitech-one' ); ?>" />
			<input type="text" name="<?php echo esc_attr( $field ); ?>[subtitle]" value="<?php echo esc_attr( $review['subtitle'] ); ?>" class="egnitech-featured-review-item__subtitle" maxlength="<?php echo (int) EGNITECH_ONE_FEATURED_REVIEW_LINE_LIMIT; ?>" aria-label="<?php esc_attr_e( 'Subtitle (optional)', 'egnitech-one' ); ?>" placeholder="<?php esc_attr_e( 'City or role (optional)', 'egnitech-one' ); ?>" />

			<select name="<?php echo esc_attr( $field ); ?>[stars]" class="egnitech-featured-review-item__stars" aria-label="<?php esc_attr_e( 'Stars', 'egnitech-one' ); ?>">
				<option value="0"><?php esc_html_e( 'No stars', 'egnitech-one' ); ?></option>
				<?php for ( $stars = 5; $stars >= 1; $stars-- ) : ?>
					<?php /* translators: %d: number of stars, 1 to 5. */ ?>
					<option value="<?php echo (int) $stars; ?>" <?php selected( $stars, $review['stars'] ); ?>><?php echo esc_html( sprintf( _n( '%d star', '%d stars', $stars, 'egnitech-one' ), $stars ) ); ?></option>
				<?php endfor; ?>
			</select>

			<span class="egnitech-featured-review-item__tools">
				<button type="button" class="egnitech-featured-review-item__tool" data-action="up" aria-label="<?php esc_attr_e( 'Move up', 'egnitech-one' ); ?>" title="<?php esc_attr_e( 'Move up', 'egnitech-one' ); ?>">
					<span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span>
				</button>
				<button type="button" class="egnitech-featured-review-item__tool" data-action="down" aria-label="<?php esc_attr_e( 'Move down', 'egnitech-one' ); ?>" title="<?php esc_attr_e( 'Move down', 'egnitech-one' ); ?>">
					<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
				</button>
				<button type="button" class="egnitech-featured-review-item__tool is-remove" data-action="remove" aria-label="<?php esc_attr_e( 'Remove review', 'egnitech-one' ); ?>" title="<?php esc_attr_e( 'Remove review', 'egnitech-one' ); ?>">
					<span class="dashicons dashicons-trash" aria-hidden="true"></span>
				</button>
			</span>
		</div>

		<?php /* No maxlength: a longer paste stays visible, with the count in red, so it can be trimmed. */ ?>
		<textarea name="<?php echo esc_attr( $field ); ?>[text]" rows="3" class="egnitech-featured-review-item__text" aria-label="<?php esc_attr_e( 'Review', 'egnitech-one' ); ?>" placeholder="<?php esc_attr_e( 'Paste the customer\'s words here', 'egnitech-one' ); ?>"><?php echo esc_textarea( $review['text'] ); ?></textarea>

		<div class="egnitech-featured-review-item__foot">
			<button type="button" class="button-link egnitech-featured-review-item__remove-photo" data-action="remove-photo"<?php echo '' === $photo ? ' hidden' : ''; ?>><?php esc_html_e( 'Remove photo', 'egnitech-one' ); ?></button>
			<?php /* translators: 1: characters typed, 2: most characters allowed. */ ?>
			<span class="egnitech-featured-review-item__chars<?php echo $chars > EGNITECH_ONE_FEATURED_REVIEW_TEXT_LIMIT ? ' is-over' : ''; ?>"><?php echo esc_html( sprintf( __( '%1$d / %2$d', 'egnitech-one' ), $chars, EGNITECH_ONE_FEATURED_REVIEW_TEXT_LIMIT ) ); ?></span>
		</div>
	</li>
	<?php
}

/**
 * Prints the Featured Reviews card on Theme Options > WooCommerce. Its settings are registered in
 * inc/admin-options.php under the same condition as this tab (WooCommerce active).
 */
function egnitech_one_render_featured_reviews_options_card(): void {
	$placements = egnitech_one_featured_review_placements();
	$heading    = (string) get_option( EGNITECH_ONE_FEATURED_REVIEWS_HEADING_OPTION, '' );
	$autoslide  = egnitech_one_sanitize_featured_reviews_autoslide( get_option( EGNITECH_ONE_FEATURED_REVIEWS_AUTOSLIDE_OPTION, '' ) );
	$interval   = egnitech_one_sanitize_featured_reviews_interval( get_option( EGNITECH_ONE_FEATURED_REVIEWS_INTERVAL_OPTION, EGNITECH_ONE_FEATURED_REVIEWS_INTERVAL ) );
	$devices    = array(
		'desktop' => array(
			'option' => EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP_OPTION,
			'label'  => __( 'On computers', 'egnitech-one' ),
			'help'   => __( 'Screens 992px wide and up.', 'egnitech-one' ),
		),
		'mobile'  => array(
			'option' => EGNITECH_ONE_FEATURED_REVIEWS_MOBILE_OPTION,
			'label'  => __( 'On phones and tablets', 'egnitech-one' ),
			'help'   => __( 'Screens narrower than 992px.', 'egnitech-one' ),
		),
	);
	?>
	<div class="egnitech-card">
		<div class="egnitech-card-header">
			<h2 class="egnitech-card-title"><?php esc_html_e( 'Featured Reviews', 'egnitech-one' ); ?></h2>
			<p class="egnitech-card-desc"><?php esc_html_e( 'Customer reviews shown as a slider on product pages. Each product adds its own in its Featured Reviews box, and can choose its own place for them. Saving a change clears the page cache, so visitors see it straight away.', 'egnitech-one' ); ?></p>
		</div>
		<div class="egnitech-card-body">
			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label for="egnitech-featured-reviews-heading"><?php esc_html_e( 'Heading', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'Shown above the reviews. Leave empty for "What customers say".', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<input type="text" id="egnitech-featured-reviews-heading" class="egnitech-input" name="<?php echo esc_attr( EGNITECH_ONE_FEATURED_REVIEWS_HEADING_OPTION ); ?>" value="<?php echo esc_attr( $heading ); ?>" maxlength="<?php echo (int) EGNITECH_ONE_FEATURED_REVIEW_LINE_LIMIT; ?>" placeholder="<?php esc_attr_e( 'What customers say', 'egnitech-one' ); ?>" />
				</div>
			</div>

			<?php foreach ( $devices as $device => $details ) : ?>
				<div class="egnitech-option-row">
					<div class="egnitech-option-info">
						<label for="egnitech-featured-reviews-<?php echo esc_attr( $device ); ?>"><?php echo esc_html( $details['label'] ); ?></label>
						<p class="description"><?php echo esc_html( $details['help'] . ' ' . __( 'A product can choose its own place in its Featured Reviews box.', 'egnitech-one' ) ); ?></p>
					</div>
					<div class="egnitech-option-control">
						<select id="egnitech-featured-reviews-<?php echo esc_attr( $device ); ?>" class="egnitech-input" name="<?php echo esc_attr( $details['option'] ); ?>">
							<?php foreach ( $placements as $placement => $label ) : ?>
								<option value="<?php echo esc_attr( $placement ); ?>" <?php selected( $placement, egnitech_one_site_featured_review_placement( $device ) ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
			<?php endforeach; ?>

			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Auto-slide', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'Move to the next review by itself. It pauses while a shopper points at or focuses the reviews, stops once they swipe or tap a dot, and never runs on devices set to reduce motion.', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<label class="egnitech-switch">
						<input type="checkbox" name="<?php echo esc_attr( EGNITECH_ONE_FEATURED_REVIEWS_AUTOSLIDE_OPTION ); ?>" value="yes" <?php checked( 'yes', $autoslide ); ?> />
						<span class="egnitech-slider"></span>
					</label>
				</div>
			</div>

			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label for="egnitech-featured-reviews-interval"><?php esc_html_e( 'Seconds per review', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'Used when Auto-slide is on. From 5 to 20; a full-length review takes about 12 seconds to read.', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<input type="number" id="egnitech-featured-reviews-interval" class="egnitech-input" name="<?php echo esc_attr( EGNITECH_ONE_FEATURED_REVIEWS_INTERVAL_OPTION ); ?>" value="<?php echo (int) $interval; ?>" min="5" max="20" step="1" />
				</div>
			</div>

			<div class="egnitech-option-row egnitech-option-row-vertical">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Site-wide reviews', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'Shown after a product\'s own reviews, on every product whose "Also show the site-wide reviews" box is ticked (it is, until someone unticks it). They appear on every product, so write about the shop, such as delivery, packing or service, not one product. Paste customers\' own words, with their permission.', 'egnitech-one' ); ?></p>
				</div>
				<?php egnitech_one_render_featured_reviews_editor( EGNITECH_ONE_FEATURED_REVIEWS_OPTION, egnitech_one_get_site_featured_reviews() ); ?>
			</div>
		</div>
	</div>
	<?php
}
