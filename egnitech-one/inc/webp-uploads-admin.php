<?php
declare(strict_types=1);

/**
 * Theme Options > General: the Image Uploads card (inc/webp-uploads.php).
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The image engines on this server, in the order WordPress tries them.
 *
 * @return list<array{name: string, available: bool, webp: bool, used: bool}>
 *         "used" marks the one that makes the WebP files.
 */
function egnitech_one_image_engines(): array {
	// Loads the engine classes, and tells whether any of them can write WebP.
	$has_webp = wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
	$engines  = array();

	/** This filter is documented in wp-includes/media.php */
	foreach ( apply_filters( 'wp_image_editors', array( 'WP_Image_Editor_Imagick', 'WP_Image_Editor_GD' ) ) as $class ) {
		$available = (bool) $class::test();
		$webp      = $available && $class::supports_mime_type( 'image/webp' );
		$name      = $class;
		if ( is_a( $class, 'WP_Image_Editor_Imagick', true ) ) {
			$name = 'ImageMagick';
			if ( $available && preg_match( '/ImageMagick (\S+)/', Imagick::getVersion()['versionString'], $match ) ) {
				$name .= ' ' . $match[1];
			}
		} elseif ( is_a( $class, 'WP_Image_Editor_GD', true ) ) {
			$name = $available ? 'GD ' . GD_VERSION : 'GD';
		}

		$engines[] = array(
			'name'      => $name,
			'available' => $available,
			'webp'      => $webp,
			'used'      => $has_webp && $webp && ! in_array( true, array_column( $engines, 'used' ), true ),
		);
	}

	return $engines;
}

/**
 * Print the Image Uploads card.
 */
function egnitech_one_render_webp_uploads_card(): void {
	$is_on    = 'yes' === egnitech_one_get_option( 'egnitech_one_webp_uploads', 'yes' );
	$engines  = egnitech_one_image_engines();
	$has_webp = in_array( true, array_column( $engines, 'used' ), true );
	?>
	<div class="egnitech-card" id="egnitech-image-uploads">
		<div class="egnitech-card-header">
			<h2 class="egnitech-card-title"><?php esc_html_e( 'Image Uploads', 'egnitech-one' ); ?></h2>
			<p class="egnitech-card-desc"><?php esc_html_e( 'Smaller picture files make pages load faster.', 'egnitech-one' ); ?></p>
		</div>
		<div class="egnitech-card-body">
			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label for="egnitech-webp-uploads"><?php esc_html_e( 'Save Uploads as WebP', 'egnitech-one' ); ?></label>
					<p class="description">
						<?php
						/* translators: %d: quality, 1 to 100. */
						echo esc_html( sprintf( __( 'New JPEG, PNG and iPhone (HEIC) pictures, their smaller sizes and their crops are saved as WebP at %d%% quality. The file you upload is kept too. Pictures already in the Media Library, animated pictures and the favicon keep their format.', 'egnitech-one' ), EGNITECH_ONE_WEBP_QUALITY ) );
						?>
					</p>
				</div>
				<div class="egnitech-option-control">
					<label class="egnitech-switch">
						<input type="checkbox" id="egnitech-webp-uploads" name="egnitech_one_webp_uploads" value="yes" <?php checked( $is_on ); ?> />
						<span class="egnitech-slider"></span>
					</label>
				</div>
			</div>

			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Compression Tools on This Server', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'WordPress uses the first one in this list that can make WebP.', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<ul class="egnitech-image-engines">
						<?php foreach ( $engines as $engine ) : ?>
							<li>
								<strong><?php echo esc_html( $engine['name'] ); ?></strong>
								<?php if ( ! $engine['available'] ) : ?>
									<span class="egnitech-highlight-badge"><?php esc_html_e( 'Not available', 'egnitech-one' ); ?></span>
								<?php elseif ( ! $engine['webp'] ) : ?>
									<span class="egnitech-highlight-badge"><?php esc_html_e( 'Cannot make WebP', 'egnitech-one' ); ?></span>
								<?php else : ?>
									<span class="egnitech-highlight-badge highlight-load"><?php esc_html_e( 'Can make WebP', 'egnitech-one' ); ?></span>
									<?php if ( $is_on && $engine['used'] ) : ?>
										<span class="egnitech-highlight-badge highlight-location"><?php esc_html_e( 'In use', 'egnitech-one' ); ?></span>
									<?php endif; ?>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php if ( ! $has_webp ) : ?>
						<p class="description"><?php esc_html_e( 'This server cannot make WebP, so uploads keep their own format. Ask your host to turn on WebP for ImageMagick or GD. It then starts by itself.', 'egnitech-one' ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
	<?php
}
