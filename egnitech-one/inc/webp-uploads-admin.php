<?php
declare(strict_types=1);

/**
 * Theme Options > Speed & images: the picture uploads card (inc/webp-uploads.php).
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clean the compression tool choice.
 */
function egnitech_one_sanitize_image_engine( mixed $input ): string {
	return in_array( $input, array( 'imagick', 'gd' ), true ) ? $input : 'auto';
}

/**
 * The image engines on this server, ImageMagick first.
 *
 * @return list<array{key: string, name: string, available: bool, webp: bool, used: bool}>
 *         "key" is the value saved when it is chosen, empty for a plugin's own engine.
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
		$key       = '';
		$name      = $class;
		if ( is_a( $class, 'WP_Image_Editor_Imagick', true ) ) {
			$key  = 'imagick';
			$name = 'ImageMagick';
			if ( $available && preg_match( '/ImageMagick (\S+)/', Imagick::getVersion()['versionString'], $match ) ) {
				$name .= ' ' . $match[1];
			}
		} elseif ( is_a( $class, 'WP_Image_Editor_GD', true ) ) {
			$key  = 'gd';
			$name = $available ? 'GD ' . GD_VERSION : 'GD';
		}

		$engines[] = array(
			'key'       => $key,
			'name'      => $name,
			'available' => $available,
			'webp'      => $webp,
			'used'      => $has_webp && $webp && ! in_array( true, array_column( $engines, 'used' ), true ),
		);
	}

	// The same order on screen whichever is chosen.
	usort( $engines, static fn( array $a, array $b ): int => $b['key'] <=> $a['key'] );

	return $engines;
}

/**
 * Print the picture uploads card.
 */
function egnitech_one_render_webp_uploads_card(): void {
	egnitech_one_card_start( __( 'Picture uploads', 'egnitech-one' ), __( 'Smaller picture files make pages load faster.', 'egnitech-one' ) );
	egnitech_one_switch_setting(
		'egnitech_one_webp_uploads',
		array(
			'title' => __( 'Save uploads as WebP', 'egnitech-one' ),
			'help'  => __( 'New JPEG, PNG and iPhone (HEIC) pictures, their smaller sizes and their crops are saved as WebP. The file you upload is kept too. Pictures already in the Media Library, animated pictures and the favicon keep their format.', 'egnitech-one' ),
			'words' => __( 'image uploads webp compress compression optimise optimize jpeg png heic iphone photos size', 'egnitech-one' ),
		)
	);
	egnitech_one_range_setting(
		'egnitech_one_webp_quality',
		80,
		95,
		'%d%%',
		array(
			'title' => __( 'WebP quality', 'egnitech-one' ),
			'help'  => __( 'Normally 85. Higher keeps more detail but makes bigger files: about twice as big at 95. Used for pictures you upload from now on.', 'egnitech-one' ),
			'words' => __( 'image picture photo compress compression percent percentage sharp blurry file size', 'egnitech-one' ),
			'needs' => array( 'egnitech_one_webp_uploads' => array( 'yes' ) ),
		)
	);
	egnitech_one_setting(
		array(
			'id'    => 'setting-image-engine',
			'title' => __( 'Compression tool', 'egnitech-one' ),
			'help'  => __( 'The tools found on this server. Automatic takes ImageMagick if it can make WebP, otherwise GD. A picture the chosen tool cannot open goes to the other one: GD cannot read iPhone (HEIC) photos.', 'egnitech-one' ),
			'words' => __( 'imagemagick imagick gd image engine library', 'egnitech-one' ),
			'wide'  => true,
		),
		'egnitech_one_render_image_engines'
	);
	egnitech_one_card_end();
}

/**
 * Print the choice of compression tool.
 */
function egnitech_one_render_image_engines(): void {
	$is_on    = 'yes' === egnitech_one_get_option( 'egnitech_one_webp_uploads', 'yes' );
	$engines  = egnitech_one_image_engines();
	$has_webp = in_array( true, array_column( $engines, 'used' ), true );
	// A tool that has gone from the server, or no longer makes WebP, shows as Automatic: that is how it works then.
	$chosen = egnitech_one_get_option( 'egnitech_one_image_engine', 'auto' );
	$chosen = in_array( $chosen, array_column( array_filter( $engines, static fn( array $engine ): bool => $engine['webp'] ), 'key' ), true ) ? $chosen : 'auto';
	?>
	<div class="egnitech-choices">
		<label class="egnitech-choice">
			<input type="radio" name="egnitech_one_image_engine" value="auto" <?php checked( 'auto', $chosen ); ?> />
			<span class="egnitech-choice__label"><?php esc_html_e( 'Automatic', 'egnitech-one' ); ?></span>
			<span class="egnitech-choice__help"><?php esc_html_e( 'Recommended', 'egnitech-one' ); ?></span>
		</label>
		<?php foreach ( $engines as $engine ) : ?>
			<label class="egnitech-choice">
				<input type="radio" name="egnitech_one_image_engine" value="<?php echo esc_attr( $engine['key'] ); ?>" <?php checked( $engine['key'], $chosen ); ?> <?php disabled( ! $engine['webp'] || '' === $engine['key'] ); ?> />
				<span class="egnitech-choice__label"><?php echo esc_html( $engine['name'] ); ?></span>
				<span class="egnitech-choice__help">
					<?php
					echo esc_html(
						match ( true ) {
							! $engine['available']      => __( 'Not available', 'egnitech-one' ),
							! $engine['webp']           => __( 'Cannot make WebP', 'egnitech-one' ),
							$is_on && $engine['used']   => __( 'Can make WebP. In use now.', 'egnitech-one' ),
							default                     => __( 'Can make WebP', 'egnitech-one' ),
						}
					);
					?>
				</span>
			</label>
		<?php endforeach; ?>
	</div>
	<?php if ( ! $has_webp ) : ?>
		<p class="egnitech-note egnitech-note--bad"><?php esc_html_e( 'This server cannot make WebP, so uploads keep their own format. Ask your host to turn on WebP for ImageMagick or GD. It then starts by itself.', 'egnitech-one' ); ?></p>
	<?php endif; ?>
	<?php
}
