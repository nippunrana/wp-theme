<?php
declare(strict_types=1);

/**
 * New JPEG, PNG and HEIC (iPhone) uploads, their smaller sizes and their crops are saved as WebP.
 *
 * WordPress does the converting: this file only tells it when, and at what quality. The uploaded
 * file itself is kept. Where the server cannot write WebP, uploads work as they do in plain
 * WordPress. Bans and traps: docs/built-systems/webp-uploads.md.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** WebP quality until another is chosen in Theme Options. */
const EGNITECH_ONE_WEBP_QUALITY = 85;

/**
 * Clean the WebP quality (Theme Options): 80 to 95.
 */
function egnitech_one_sanitize_webp_quality( mixed $quality ): int {
	return is_numeric( $quality ) ? max( 80, min( 95, (int) $quality ) ) : EGNITECH_ONE_WEBP_QUALITY;
}

/**
 * Whether new uploads become WebP: the switch is on and the server can write WebP.
 */
function egnitech_one_webp_uploads_active(): bool {
	return 'yes' === egnitech_one_get_option( 'egnitech_one_webp_uploads', 'yes' )
		&& wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
}

/**
 * Put the compression tool chosen in Theme Options first. The other one stays in the list, so
 * WordPress still has it for pictures the chosen one cannot open: GD cannot read HEIC.
 *
 * @param array<string> $classes Image editor class names, in the order WordPress tries them.
 * @return array<string>
 */
function egnitech_one_prefer_image_engine( array $classes ): array {
	$chosen = match ( egnitech_one_get_option( 'egnitech_one_image_engine', 'auto' ) ) {
		'imagick' => 'WP_Image_Editor_Imagick',
		'gd'      => 'WP_Image_Editor_GD',
		default   => '',
	};

	if ( '' !== $chosen ) {
		usort( $classes, static fn( string $a, string $b ): int => is_a( $b, $chosen, true ) <=> is_a( $a, $chosen, true ) );
	}

	return $classes;
}
add_filter( 'wp_image_editors', 'egnitech_one_prefer_image_engine', 100 );

/**
 * Whether the file WordPress shows for an attachment is a WebP.
 */
function egnitech_one_is_webp_attachment( int $attachment_id ): bool {
	return 'webp' === strtolower( pathinfo( (string) get_attached_file( $attachment_id ), PATHINFO_EXTENSION ) );
}

/**
 * Tell WordPress to save JPEG, PNG and HEIC pictures as WebP.
 *
 * @param array<string, string> $formats Source type => saved type.
 * @return array<string, string>
 */
function egnitech_one_webp_output_format( array $formats ): array {
	if ( ! egnitech_one_webp_uploads_active() ) {
		return $formats;
	}

	$types = array( 'image/jpeg', 'image/png' );
	// WordPress turns HEIC into JPEG, because browsers cannot show it. The tool that reads HEIC must be able to
	// write WebP too: otherwise the picture would stay HEIC.
	/** This filter is documented in wp-includes/media.php */
	foreach ( apply_filters( 'wp_image_editors', array( 'WP_Image_Editor_Imagick', 'WP_Image_Editor_GD' ) ) as $class ) {
		if ( $class::test() && $class::supports_mime_type( 'image/heic' ) && $class::supports_mime_type( 'image/webp' ) ) {
			array_push( $types, 'image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence' );
			break;
		}
	}

	return array_merge( $formats, array_fill_keys( $types, 'image/webp' ) );
}
add_filter( 'image_editor_output_format', 'egnitech_one_webp_output_format' );

/**
 * Set the WebP quality.
 */
function egnitech_one_webp_quality( int $quality, string $mime_type ): int {
	return 'image/webp' === $mime_type && egnitech_one_webp_uploads_active()
		? egnitech_one_sanitize_webp_quality( egnitech_one_get_option( 'egnitech_one_webp_quality', EGNITECH_ONE_WEBP_QUALITY ) )
		: $quality;
}
add_filter( 'wp_editor_set_quality', 'egnitech_one_webp_quality', 10, 2 );

/**
 * Decide for each picture, just before WordPress makes its sizes, whether it is converted.
 * The threshold itself is not changed: this is the one hook that runs first and names the picture.
 *
 * @param mixed $threshold Passed through.
 * @param mixed $size      Width, height and type, as getimagesize() gives them.
 */
function egnitech_one_webp_choose_pictures( mixed $threshold, mixed $size, string $file, int $attachment_id ): mixed {
	if ( ! $attachment_id ) {
		return $threshold; // WordPress asking for the number only.
	}

	// Already in the library in its own format: its address must not change when sizes are made again.
	$is_old = wp_get_attachment_metadata( $attachment_id, true ) && ! egnitech_one_is_webp_attachment( $attachment_id );
	// A favicon needs no crop at exactly this size, and must stay a PNG.
	$is_favicon = array( 512, 512, IMAGETYPE_PNG ) === array_slice( (array) $size, 0, 3 );

	if ( $is_old || $is_favicon || egnitech_one_is_animated_file( $file ) ) {
		remove_filter( 'image_editor_output_format', 'egnitech_one_webp_output_format' );
	} else {
		add_filter( 'image_editor_output_format', 'egnitech_one_webp_output_format' );
	}

	return $threshold;
}
add_filter( 'big_image_size_threshold', 'egnitech_one_webp_choose_pictures', 10, 4 );

/**
 * Record a converted JPEG or PNG as WebP. WordPress leaves it recorded as the type that was
 * uploaded, and Edit Image would then break it once this theme is off. A HEIC stays recorded as
 * HEIC: WordPress needs that to make its sizes again from the uploaded file.
 */
function egnitech_one_webp_record_type( mixed $metadata, int $attachment_id ): mixed {
	if ( egnitech_one_is_webp_attachment( $attachment_id ) && in_array( get_post_mime_type( $attachment_id ), array( 'image/jpeg', 'image/png' ), true ) ) {
		wp_update_post(
			array(
				'ID'             => $attachment_id,
				'post_mime_type' => 'image/webp',
			)
		);
	}
	return $metadata;
}
add_filter( 'wp_generate_attachment_metadata', 'egnitech_one_webp_record_type', 10, 2 );

/**
 * Edit Image keeps the format a picture has now, whatever the switch says: WordPress records the
 * edited file under the old extension, so any other format would be a broken picture.
 */
function egnitech_one_webp_keep_edited_format( mixed $image, int $attachment_id ): mixed {
	if ( egnitech_one_is_webp_attachment( $attachment_id ) ) {
		$type = (string) get_post_mime_type( $attachment_id );
		add_filter( 'image_editor_output_format', static fn( array $formats ): array => array_merge( $formats, array( $type => 'image/webp' ) ) );
	} else {
		remove_filter( 'image_editor_output_format', 'egnitech_one_webp_output_format' );
	}
	return $image;
}
add_filter( 'image_editor_save_pre', 'egnitech_one_webp_keep_edited_format', 10, 2 );

/**
 * Cropping a favicon out of a WebP saves a PNG: Google Search does not list WebP for favicons.
 */
function egnitech_one_webp_spare_favicon(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- a routing flag; WordPress checks the nonce next.
	if ( 'site-icon' === str_replace( '_', '-', (string) ( $_POST['context'] ?? '' ) ) ) {
		remove_filter( 'image_editor_output_format', 'egnitech_one_webp_output_format' );
		add_filter( 'image_editor_output_format', static fn( array $formats ): array => array( 'image/webp' => 'image/png' ) + $formats );
	}
}
add_action( 'wp_ajax_crop-image', 'egnitech_one_webp_spare_favicon', 0 );

/**
 * Resize block editor uploads on the server, as the Media Library does. From WordPress 7.1 the
 * browser resizes them, and with conversion on it loses track of the uploaded file: a large
 * picture's stays on the disk for good, and a photo taken sideways is shown as a JPEG.
 */
function egnitech_one_webp_resize_on_server( mixed $response, array $handler, WP_REST_Request $request ): mixed {
	$type = $request->get_file_params()['file']['type'] ?? '';

	if ( '/wp/v2/media' === $request->get_route() && false === $request['generate_sub_sizes']
		&& in_array( $type, array( 'image/jpeg', 'image/png' ), true ) && egnitech_one_webp_uploads_active() ) {
		$request->set_param( 'generate_sub_sizes', true );
		$request->set_param( 'convert_format', true );
	}

	return $response;
}
add_filter( 'rest_request_before_callbacks', 'egnitech_one_webp_resize_on_server', 10, 3 );
