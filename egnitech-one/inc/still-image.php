<?php
declare(strict_types=1);

/**
 * Tell a still picture from an animation or a video, by reading the file itself.
 *
 * WordPress calls an animated AVIF, WebP, GIF or PNG an image like any other, and its name says
 * nothing. Each format marks an animation inside the file, so the file is read once and the answer
 * is kept with the attachment: a page view reads no picture file.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Attachment meta: "1:{bytes}" for a still, "0:{bytes}" for anything that moves. */
const EGNITECH_ONE_STILL_IMAGE_META = '_egnitech_still_image';

/**
 * Whether an attachment is a picture that does not move.
 */
function egnitech_one_is_still_image( int $attachment_id ): bool {
	if ( ! wp_attachment_is_image( $attachment_id ) ) {
		return false;
	}

	// The file's size is part of the answer: a picture replaced under the same id is read again.
	$metadata = wp_get_attachment_metadata( $attachment_id );
	$bytes    = is_array( $metadata ) ? (int) ( $metadata['filesize'] ?? 0 ) : 0;
	$stored   = (string) get_post_meta( $attachment_id, EGNITECH_ONE_STILL_IMAGE_META, true );
	if ( str_ends_with( $stored, ':' . $bytes ) ) {
		return str_starts_with( $stored, '1' );
	}

	// The original upload: WordPress swaps in a shrunk copy of a large picture, which may have lost its frames.
	$file = (string) ( wp_get_original_image_path( $attachment_id ) ?: get_attached_file( $attachment_id ) );
	if ( ! is_readable( $file ) ) {
		// Kept on another server. Take it as a still, and look again next time.
		return true;
	}

	$is_still = ! egnitech_one_is_animated_file( $file );
	update_post_meta( $attachment_id, EGNITECH_ONE_STILL_IMAGE_META, ( $is_still ? '1:' : '0:' ) . $bytes );
	return $is_still;
}

/**
 * Whether a picture file holds an animation. JPEG and SVG files count as stills.
 */
function egnitech_one_is_animated_file( string $file ): bool {
	$start = (string) file_get_contents( $file, false, null, 0, 128 );

	// AVIF: the "ftyp" box at the start lists what is inside, and "avis" is an image sequence.
	if ( 'ftyp' === substr( $start, 4, 4 ) ) {
		$box = unpack( 'N', $start );
		return str_contains( substr( $start, 8, max( 0, (int) $box[1] - 8 ) ), 'avis' );
	}

	// WebP: an extended file's flags are in byte 20, and 0x02 is animation.
	if ( str_starts_with( $start, 'RIFF' ) && 'WEBPVP8X' === substr( $start, 8, 8 ) ) {
		return (bool) ( ord( $start[20] ) & 0x02 );
	}

	// PNG: an animated one has an "acTL" block before its first block of picture data.
	if ( str_starts_with( $start, "\x89PNG" ) ) {
		$before_picture = strstr( (string) file_get_contents( $file ), 'IDAT', true );
		return is_string( $before_picture ) && str_contains( $before_picture, 'acTL' );
	}

	// GIF: every frame starts with the same marker, so two of them make it an animation.
	if ( str_starts_with( $start, 'GIF8' ) ) {
		return preg_match_all( '/\x21\xF9\x04.{4}\x00[\x2C\x21]/s', (string) file_get_contents( $file ) ) > 1;
	}

	return false;
}
