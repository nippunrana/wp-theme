<?php
declare(strict_types=1);

/**
 * Product stories in wp-admin: the product's Product Stories box and its save handler, and the
 * Product Stories card in Theme Options > WooCommerce. The data is in
 * inc/woocommerce-product-stories.php; the Theme Options settings are registered in
 * inc/admin-options.php. Styles and script: assets/{css,js}/admin-product-stories.*.
 *
 * Everything here sits inside a form: every button is type="button", nothing may contain a
 * <form>, and the row <template> holds no ids.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** A video the box warns about: larger than this many MB, or longer than this many seconds. Starting numbers, not limits. */
const EGNITECH_ONE_PRODUCT_STORY_WARN_MB      = 20;
const EGNITECH_ONE_PRODUCT_STORY_WARN_SECONDS = 60;

/**
 * Registers the Product Stories box on the product edit screen.
 */
function egnitech_one_add_product_stories_metabox(): void {
	add_meta_box(
		'egnitech-product-stories',
		__( 'Product Stories', 'egnitech-one' ),
		'egnitech_one_render_product_stories_metabox',
		'product',
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes', 'egnitech_one_add_product_stories_metabox' );

/**
 * Prints the box: where the circles show, the site-wide switch, then the product's own stories.
 */
function egnitech_one_render_product_stories_metabox( \WP_Post $post ): void {
	wp_nonce_field( 'egnitech_save_product_stories', 'egnitech_product_stories_nonce' );

	$placements = egnitech_one_product_story_placements();
	$devices    = array(
		'desktop' => __( 'On computers', 'egnitech-one' ),
		'mobile'  => __( 'On phones and tablets', 'egnitech-one' ),
	);
	$site_count = count( array_filter( egnitech_one_get_site_product_stories(), static fn( array $story ): bool => $story['active'] ) );
	// A shared link works only on a page shoppers can open.
	$link = 'publish' === get_post_status( $post ) ? (string) get_permalink( $post ) : '';
	?>
	<div class="egnitech-product-stories-box">
		<p class="description">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: largest file the site accepts, e.g. "64 MB". */
					__( 'Short videos or pictures of this product, shown as circles on its page that open full screen. Upright phone videos in MP4 work best. This site accepts files up to %s. Once the product is published, a saved story\'s Copy link gives a link that opens it, for WhatsApp or Instagram.', 'egnitech-one' ),
					size_format( wp_max_upload_size() )
				)
			);
			?>
		</p>

		<div class="egnitech-product-stories-box__settings">
			<?php foreach ( $devices as $device => $label ) : ?>
				<?php $meta_key = 'mobile' === $device ? EGNITECH_ONE_PRODUCT_STORIES_MOBILE_META : EGNITECH_ONE_PRODUCT_STORIES_DESKTOP_META; ?>
				<?php $value = egnitech_one_sanitize_product_story_placement( get_post_meta( $post->ID, $meta_key, true ) ); ?>
				<label class="egnitech-product-stories-box__setting">
					<span class="egnitech-product-stories-box__label"><?php echo esc_html( $label ); ?></span>
					<select name="egnitech_product_stories_<?php echo esc_attr( $device ); ?>">
						<?php /* translators: %s: where the site shows the circles, e.g. "Above the title". Set in Theme Options. */ ?>
						<option value=""><?php echo esc_html( sprintf( __( 'Site default (%s)', 'egnitech-one' ), $placements[ egnitech_one_site_product_story_placement( $device ) ] ) ); ?></option>
						<?php foreach ( $placements as $placement => $placement_label ) : ?>
							<option value="<?php echo esc_attr( $placement ); ?>" <?php selected( $placement, $value ); ?>><?php echo esc_html( $placement_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endforeach; ?>

			<label class="egnitech-product-stories-box__site">
				<input type="checkbox" name="egnitech_product_stories_site" value="yes" <?php checked( egnitech_one_shows_site_product_stories( $post->ID ) ); ?> />
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: number of site-wide stories switched on in Theme Options. */
						_n( 'Also show the site-wide story (%d is set), after this product\'s own', 'Also show the site-wide stories (%d are set), after this product\'s own', $site_count, 'egnitech-one' ),
						$site_count
					)
				);
				?>
			</label>

			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a class="egnitech-product-stories-box__link" href="<?php echo esc_url( admin_url( 'themes.php?page=egnitech-one-options#tab-woocommerce' ) ); ?>"><?php esc_html_e( 'Change the site default and site-wide stories', 'egnitech-one' ); ?></a>
			<?php endif; ?>
		</div>

		<?php egnitech_one_render_product_stories_editor( 'egnitech_product_stories', egnitech_one_get_product_stories( $post->ID ), $post->ID, EGNITECH_ONE_PRODUCT_STORIES_LIMIT, $link ); ?>
	</div>
	<?php
}

/**
 * Saves the box. The nonce shows the box was on the page; Quick Edit posts none, so it changes nothing.
 *
 * @param int $post_id The ID of the product being saved.
 */
function egnitech_one_save_product_stories( int $post_id ): void {
	if ( ! isset( $_POST['egnitech_product_stories_nonce'] ) || ! wp_verify_nonce( $_POST['egnitech_product_stories_nonce'], 'egnitech_save_product_stories' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// No list posted means every story was removed: an empty list is stored. Unslashed by
	// update_post_meta() and cleaned by egnitech_one_sanitize_product_stories(), registered with the meta.
	$stories = isset( $_POST['egnitech_product_stories'] ) && is_array( $_POST['egnitech_product_stories'] ) ? array_values( $_POST['egnitech_product_stories'] ) : array();
	update_post_meta( $post_id, EGNITECH_ONE_PRODUCT_STORIES_META, $stories );

	// '' (Site default) and anything not offered mean the site's placement.
	update_post_meta( $post_id, EGNITECH_ONE_PRODUCT_STORIES_DESKTOP_META, $_POST['egnitech_product_stories_desktop'] ?? '' );
	update_post_meta( $post_id, EGNITECH_ONE_PRODUCT_STORIES_MOBILE_META, $_POST['egnitech_product_stories_mobile'] ?? '' );

	// Always 'yes' or 'no', so an unticked box is remembered.
	update_post_meta( $post_id, EGNITECH_ONE_PRODUCT_STORIES_SITE_META, isset( $_POST['egnitech_product_stories_site'] ) ? 'yes' : 'no' );
}
add_action( 'save_post_product', 'egnitech_one_save_product_stories' );

/**
 * What the box shows about a story's file, and what its warnings are worked out from.
 *
 * @return array{type: string, name: string, facts: string, bytes: int, seconds: int, mime: string}
 */
function egnitech_one_product_story_file( int $id ): array {
	$meta     = wp_get_attachment_metadata( $id );
	$meta     = is_array( $meta ) ? $meta : array();
	$is_video = wp_attachment_is( 'video', $id );
	$bytes    = (int) ( $meta['filesize'] ?? 0 );
	$facts    = array( $is_video ? __( 'Video', 'egnitech-one' ) : __( 'Picture', 'egnitech-one' ) );
	if ( $is_video && ! empty( $meta['length_formatted'] ) ) {
		$facts[] = (string) $meta['length_formatted'];
	}
	if ( $bytes ) {
		$facts[] = (string) size_format( $bytes );
	}

	return array(
		'type'    => $is_video ? 'video' : 'image',
		'name'    => wp_basename( (string) get_attached_file( $id ) ),
		'facts'   => implode( ' · ', $facts ),
		'bytes'   => $bytes,
		'seconds' => (int) ( $meta['length'] ?? 0 ),
		'mime'    => (string) get_post_mime_type( $id ),
	);
}

/**
 * What the box calls a YouTube or Instagram story, by its source (YouTube) or kind (Instagram).
 *
 * @return array<string, string>
 */
function egnitech_one_product_story_link_names(): array {
	return array(
		'youtube' => __( 'YouTube video', 'egnitech-one' ),
		'reel'    => __( 'Instagram reel', 'egnitech-one' ),
		'p'       => __( 'Instagram post', 'egnitech-one' ),
	);
}

/**
 * Prints the story rows, the Add button, the field for a YouTube or Instagram address, and the row
 * template the script clones. Serves the product's box and the site-wide list in Theme Options.
 *
 * @param string $name    The posted field: rows post as {$name}[n][…].
 * @param list<array{source: string, id: int|string, kind: string, cover: int, label: string, caption: string, active: bool}> $stories The stories, in order.
 * @param int    $post_id The product new covers are attached to; 0 for the site-wide list.
 * @param int    $limit   Most stories the list can hold.
 * @param string $link    The published product's address, for its saved rows' Copy link; '' for none.
 */
function egnitech_one_render_product_stories_editor( string $name, array $stories, int $post_id, int $limit, string $link ): void {
	$count = count( $stories );

	/* translators: 1: number of stories, 2: most stories allowed. */
	$count_format = __( '%1$d of %2$d stories', 'egnitech-one' );

	// Strings the script needs, kept here so each is written once.
	$i18n = array(
		'count'        => $count_format,
		/* translators: 1: story position, 2: number of stories. */
		'added'        => __( 'Story added at position %1$d of %2$d.', 'egnitech-one' ),
		'removed'      => __( 'Story removed.', 'egnitech-one' ),
		/* translators: 1: story position, 2: number of stories. */
		'moved'        => __( 'Story moved to position %1$d of %2$d.', 'egnitech-one' ),
		'chooseStory'  => __( 'Choose a video or picture', 'egnitech-one' ),
		'useStory'     => __( 'Add as a story', 'egnitech-one' ),
		'chooseCover'  => __( 'Choose the cover', 'egnitech-one' ),
		'useCover'     => __( 'Use as cover', 'egnitech-one' ),
		'coverSet'     => __( 'Cover chosen.', 'egnitech-one' ),
		'coverRemoved' => __( 'Cover removed.', 'egnitech-one' ),
		'making'       => __( 'Making a cover from the video…', 'egnitech-one' ),
		'made'         => __( 'Cover made from the video. Choose another if you like.', 'egnitech-one' ),
		'notMade'      => __( 'A cover could not be made from this video. Choose one, or a play sign will show.', 'egnitech-one' ),
		'video'        => __( 'Video', 'egnitech-one' ),
		'picture'      => __( 'Picture', 'egnitech-one' ),
		/* translators: %d: size in MB the box warns above. */
		'big'          => sprintf( __( 'Over %d MB: slow to start on a phone\'s data connection. A shorter or smaller video plays sooner.', 'egnitech-one' ), EGNITECH_ONE_PRODUCT_STORY_WARN_MB ),
		/* translators: %d: length in seconds the box warns above. */
		'long'         => sprintf( __( 'Over %d seconds: most shoppers stop watching well before the end.', 'egnitech-one' ), EGNITECH_ONE_PRODUCT_STORY_WARN_SECONDS ),
		'sideways'     => __( 'Sideways: stories fill an upright phone screen, so this one shows with black bars above and below.', 'egnitech-one' ),
		'mov'          => __( 'A .mov file: some phones and browsers cannot play it. Save it as MP4 and add that instead.', 'egnitech-one' ),
		'copied'       => __( 'Link copied. It opens this story while the story is switched on.', 'egnitech-one' ),
		'copyThis'     => __( 'Copy this link:', 'egnitech-one' ),
		'linkNames'    => egnitech_one_product_story_link_names(),
		'notLink'      => __( 'Not a YouTube or Instagram link. Paste the address of a YouTube video or Short, or of an Instagram post or reel.', 'egnitech-one' ),
		'stories'      => __( 'Instagram stories vanish after a day, so they cannot be added. Use a post or reel.', 'egnitech-one' ),
		'share'        => __( 'A share link hides the post\'s address. Open it, copy the address your browser then shows, and paste that.', 'egnitech-one' ),
		'noCover'      => __( 'No cover: its circle shows a play sign. Choose one, such as a screenshot of the video.', 'egnitech-one' ),
	);

	$empty_story = array(
		'source'  => 'media',
		'id'      => 0,
		'kind'    => '',
		'cover'   => 0,
		'label'   => '',
		'caption' => '',
		'active'  => true,
	);
	?>
	<div class="egnitech-product-stories-editor<?php echo 0 === $count ? ' is-empty' : ''; ?>" data-limit="<?php echo (int) $limit; ?>" data-next-index="<?php echo (int) $count; ?>" data-post="<?php echo (int) $post_id; ?>" data-warn-bytes="<?php echo (int) ( EGNITECH_ONE_PRODUCT_STORY_WARN_MB * MB_IN_BYTES ); ?>" data-warn-seconds="<?php echo (int) EGNITECH_ONE_PRODUCT_STORY_WARN_SECONDS; ?>" data-id-patterns="<?php echo esc_attr( (string) wp_json_encode( egnitech_one_product_story_id_patterns() ) ); ?>" data-i18n="<?php echo esc_attr( (string) wp_json_encode( $i18n ) ); ?>">
		<ul class="egnitech-product-stories-editor__list">
			<?php
			foreach ( $stories as $index => $story ) {
				egnitech_one_render_product_story_item( $name, (string) $index, $story, $link );
			}
			?>
		</ul>

		<p class="egnitech-product-stories-editor__empty"><?php esc_html_e( 'No stories yet.', 'egnitech-one' ); ?></p>

		<div class="egnitech-product-stories-editor__footer">
			<button type="button" class="button egnitech-product-stories-editor__add" <?php disabled( $count >= $limit ); ?>>
				<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
				<?php esc_html_e( 'Add story', 'egnitech-one' ); ?>
			</button>
			<?php /* No name: the address is never sent with the form, only the story the script makes of it. */ ?>
			<span class="egnitech-product-stories-editor__link">
				<input type="text" inputmode="url" autocomplete="off" class="egnitech-product-stories-editor__url" aria-label="<?php esc_attr_e( 'YouTube or Instagram link', 'egnitech-one' ); ?>" placeholder="<?php esc_attr_e( 'Or paste a YouTube or Instagram link', 'egnitech-one' ); ?>" <?php disabled( $count >= $limit ); ?> />
				<button type="button" class="button egnitech-product-stories-editor__add-link" <?php disabled( $count >= $limit ); ?>><?php esc_html_e( 'Add link', 'egnitech-one' ); ?></button>
			</span>
			<span class="egnitech-product-stories-editor__count"><?php echo esc_html( sprintf( $count_format, $count, $limit ) ); ?></span>
		</div>
		<p class="egnitech-product-stories-editor__link-error" hidden></p>
		<p class="description egnitech-product-stories-editor__help"><?php esc_html_e( 'A YouTube video or Short plays like your own videos, if its owner allows embedding (most do). An Instagram post or reel shows in Instagram\'s own frame, with its name and buttons, and stays until the shopper moves on. Neither brings a cover: choose one.', 'egnitech-one' ); ?></p>

		<template class="egnitech-product-stories-editor__template">
			<?php egnitech_one_render_product_story_item( $name, '__INDEX__', $empty_story, '' ); ?>
		</template>
	</div>
	<?php
}

/**
 * Prints one story row. Also printed once inside the <template>, with index "__INDEX__" and no
 * file, which the script fills in. No ids in here: clones would repeat them.
 *
 * @param string $name  The posted field the row belongs to.
 * @param string $index Position in the posted list.
 * @param array{source: string, id: int|string, kind: string, cover: int, label: string, caption: string, active: bool} $story The story.
 * @param string $link  The published product's address, for a saved row's Copy link; '' for none.
 */
function egnitech_one_render_product_story_item( string $name, string $index, array $story, string $link ): void {
	$field = $name . '[' . $index . ']';
	$file  = array(
		'type'    => '',
		'name'    => '',
		'facts'   => '',
		'bytes'   => 0,
		'seconds' => 0,
		'mime'    => '',
	);
	// A YouTube or Instagram id never reaches an attachment function: "12_abc" would read as attachment 12.
	if ( 'media' !== $story['source'] ) {
		$file['type']  = $story['source'];
		$file['name']  = egnitech_one_product_story_link_names()[ 'youtube' === $story['source'] ? 'youtube' : $story['kind'] ];
		$file['facts'] = 'youtube' === $story['source'] ? 'youtu.be/' . $story['id'] : 'instagram.com/' . $story['kind'] . '/' . $story['id'] . '/';
	} elseif ( $story['id'] ) {
		$file = egnitech_one_product_story_file( $story['id'] );
	}
	// A picture is its own cover until another is chosen.
	$own     = 'image' === $file['type'] ? (string) wp_get_attachment_image_url( $story['id'], 'thumbnail' ) : '';
	$preview = $story['cover'] ? (string) wp_get_attachment_image_url( $story['cover'], 'thumbnail' ) : $own;
	$icon    = 'media' === $story['source'] ? 'format-video' : $story['source'];
	?>
	<li class="egnitech-product-story-item" data-type="<?php echo esc_attr( $file['type'] ); ?>" data-bytes="<?php echo (int) $file['bytes']; ?>" data-seconds="<?php echo (int) $file['seconds']; ?>" data-mime="<?php echo esc_attr( $file['mime'] ); ?>" data-own-cover="<?php echo esc_url( $own ); ?>">
		<div class="egnitech-product-story-item__head">
			<label class="egnitech-featured-review-switch" title="<?php esc_attr_e( 'Show on the product page', 'egnitech-one' ); ?>">
				<input type="checkbox" name="<?php echo esc_attr( $field ); ?>[active]" value="1" <?php checked( $story['active'] ); ?> />
				<span class="screen-reader-text"><?php esc_html_e( 'Show this story on the product page', 'egnitech-one' ); ?></span>
			</label>

			<span class="egnitech-product-story-item__cover">
				<img src="<?php echo esc_url( $preview ); ?>" alt="" width="48" height="48"<?php echo '' === $preview ? ' hidden' : ''; ?> />
				<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>" aria-hidden="true"<?php echo '' === $preview ? '' : ' hidden'; ?>></span>
			</span>

			<span class="egnitech-product-story-item__file">
				<span class="egnitech-product-story-item__name"><?php echo esc_html( $file['name'] ); ?></span>
				<span class="egnitech-product-story-item__facts"><?php echo esc_html( $file['facts'] ); ?></span>
			</span>

			<input type="text" name="<?php echo esc_attr( $field ); ?>[label]" value="<?php echo esc_attr( $story['label'] ); ?>" class="egnitech-product-story-item__label" maxlength="<?php echo (int) EGNITECH_ONE_PRODUCT_STORY_LABEL_LIMIT; ?>" aria-label="<?php esc_attr_e( 'Label under the circle (optional)', 'egnitech-one' ); ?>" placeholder="<?php esc_attr_e( 'Label (optional)', 'egnitech-one' ); ?>" />

			<span class="egnitech-featured-review-item__tools">
				<button type="button" class="egnitech-featured-review-item__tool" data-action="up" aria-label="<?php esc_attr_e( 'Move up', 'egnitech-one' ); ?>" title="<?php esc_attr_e( 'Move up', 'egnitech-one' ); ?>">
					<span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span>
				</button>
				<button type="button" class="egnitech-featured-review-item__tool" data-action="down" aria-label="<?php esc_attr_e( 'Move down', 'egnitech-one' ); ?>" title="<?php esc_attr_e( 'Move down', 'egnitech-one' ); ?>">
					<span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
				</button>
				<button type="button" class="egnitech-featured-review-item__tool is-remove" data-action="remove" aria-label="<?php esc_attr_e( 'Remove story', 'egnitech-one' ); ?>" title="<?php esc_attr_e( 'Remove story', 'egnitech-one' ); ?>">
					<span class="dashicons dashicons-trash" aria-hidden="true"></span>
				</button>
			</span>
		</div>

		<input type="text" name="<?php echo esc_attr( $field ); ?>[caption]" value="<?php echo esc_attr( $story['caption'] ); ?>" class="egnitech-product-story-item__caption" maxlength="<?php echo (int) EGNITECH_ONE_PRODUCT_STORY_CAPTION_LIMIT; ?>" aria-label="<?php esc_attr_e( 'Caption shown in the story (optional)', 'egnitech-one' ); ?>" placeholder="<?php esc_attr_e( 'Caption shown in the story (optional)', 'egnitech-one' ); ?>" />

		<div class="egnitech-product-story-item__foot">
			<button type="button" class="button-link" data-action="cover"><?php esc_html_e( 'Choose cover', 'egnitech-one' ); ?></button>
			<button type="button" class="button-link egnitech-product-story-item__remove-cover" data-action="remove-cover"<?php echo $story['cover'] ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove cover', 'egnitech-one' ); ?></button>
			<?php if ( '' !== $link && $story['id'] ) : ?>
				<button type="button" class="button-link" data-action="copy-link" data-link="<?php echo esc_url( $link . '#story-' . egnitech_one_product_story_key( $story ) ); ?>"><?php esc_html_e( 'Copy link', 'egnitech-one' ); ?></button>
			<?php endif; ?>
			<span class="egnitech-product-story-item__status"></span>
		</div>

		<ul class="egnitech-product-story-item__warnings" hidden></ul>

		<input type="hidden" name="<?php echo esc_attr( $field ); ?>[source]" value="<?php echo esc_attr( $story['source'] ); ?>" />
		<input type="hidden" name="<?php echo esc_attr( $field ); ?>[id]" value="<?php echo esc_attr( (string) $story['id'] ); ?>" />
		<input type="hidden" name="<?php echo esc_attr( $field ); ?>[kind]" value="<?php echo esc_attr( $story['kind'] ); ?>" />
		<input type="hidden" name="<?php echo esc_attr( $field ); ?>[cover]" value="<?php echo (int) $story['cover']; ?>" />
	</li>
	<?php
}

/**
 * Prints the Product Stories card on Theme Options > WooCommerce. Its settings are registered in
 * inc/admin-options.php under the same condition as this tab (WooCommerce active).
 */
function egnitech_one_render_product_stories_options_card(): void {
	$placements = egnitech_one_product_story_placements();
	$devices    = array(
		'desktop' => array(
			'option' => EGNITECH_ONE_PRODUCT_STORIES_DESKTOP_OPTION,
			'label'  => __( 'On computers', 'egnitech-one' ),
			'help'   => __( 'Screens 992px wide and up.', 'egnitech-one' ),
		),
		'mobile'  => array(
			'option' => EGNITECH_ONE_PRODUCT_STORIES_MOBILE_OPTION,
			'label'  => __( 'On phones and tablets', 'egnitech-one' ),
			'help'   => __( 'Screens narrower than 992px.', 'egnitech-one' ),
		),
	);
	?>
	<div class="egnitech-card">
		<div class="egnitech-card-header">
			<h2 class="egnitech-card-title"><?php esc_html_e( 'Product Stories', 'egnitech-one' ); ?></h2>
			<p class="egnitech-card-desc"><?php esc_html_e( 'Short videos or pictures shown as circles on product pages. Each product adds its own in its Product Stories box, and can choose its own place for them; the site-wide stories below follow them. Where featured reviews share a place, the stories come after them. Saving a change clears the page cache, so visitors see it straight away.', 'egnitech-one' ); ?></p>
		</div>
		<div class="egnitech-card-body">
			<?php foreach ( $devices as $device => $details ) : ?>
				<div class="egnitech-option-row">
					<div class="egnitech-option-info">
						<label for="egnitech-product-stories-<?php echo esc_attr( $device ); ?>"><?php echo esc_html( $details['label'] ); ?></label>
						<p class="description"><?php echo esc_html( $details['help'] . ' ' . __( 'A product can choose its own place in its Product Stories box.', 'egnitech-one' ) ); ?></p>
					</div>
					<div class="egnitech-option-control">
						<select id="egnitech-product-stories-<?php echo esc_attr( $device ); ?>" class="egnitech-input" name="<?php echo esc_attr( $details['option'] ); ?>">
							<?php foreach ( $placements as $placement => $label ) : ?>
								<option value="<?php echo esc_attr( $placement ); ?>" <?php selected( $placement, egnitech_one_site_product_story_placement( $device ) ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
			<?php endforeach; ?>

			<div class="egnitech-option-row egnitech-option-row-vertical">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Site-wide stories', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'Shown after a product\'s own stories, on every product whose "Also show the site-wide stories" box is ticked (it is, until someone unticks it). They appear on every product, so make them about the shop, such as packing, delivery or how to order, not one product.', 'egnitech-one' ); ?></p>
				</div>
				<?php egnitech_one_render_product_stories_editor( EGNITECH_ONE_PRODUCT_STORIES_OPTION, egnitech_one_get_site_product_stories(), 0, EGNITECH_ONE_SITE_PRODUCT_STORIES_LIMIT, '' ); ?>
			</div>
		</div>
	</div>
	<?php
}
