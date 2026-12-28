<?php
declare(strict_types=1);

/**
 * Order emails: pictures.
 *
 * Email apps show fewer picture types than browsers: Outlook on Windows shows no WebP, which is what this
 * theme makes of uploads. So logo and product photos are copied once to JPEG or PNG, on white. White is
 * part of the picture because apps in dark mode change every colour of an email except those in pictures:
 * a dark logo on a see-through background would disappear.
 *
 * The copies are never deleted: emails that were sent long ago still point at them.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A copy of a picture from the media library that every email app shows.
 *
 * @param int  $width  Widest it may be, in real pixels (twice the size it is drawn at).
 * @param int  $height Highest it may be.
 * @param bool $fill   Cut the picture to exactly this size, else fit it inside.
 * @return array{url: string, width: int, height: int}|null Null when the picture cannot be read here.
 */
function egnitech_one_email_picture( int $attachment_id, int $width, int $height, bool $fill ): ?array {
	$file = (string) get_attached_file( $attachment_id );
	$size = is_file( $file ) ? getimagesize( $file ) : false;
	if ( ! $size || ! $size[0] || ! $size[1] || ! function_exists( 'imagecreatetruecolor' ) ) {
		return null;
	}

	$scale = $fill ? max( $width / $size[0], $height / $size[1] ) : min( 1, $width / $size[0], $height / $size[1] );
	if ( ! $fill ) {
		$width  = max( 1, (int) round( $size[0] * $scale ) );
		$height = max( 1, (int) round( $size[1] * $scale ) );
	}

	$folder = wp_get_upload_dir();
	$name   = sprintf( 'order-emails/%d-%d-%dx%d.%s', $attachment_id, (int) filemtime( $file ), $width, $height, $fill ? 'jpg' : 'png' );
	$copy   = array( 'url' => $folder['baseurl'] . '/' . $name, 'width' => $width, 'height' => $height );
	$target = $folder['basedir'] . '/' . $name;
	if ( is_file( $target ) ) {
		return $copy;
	}

	$read   = array( IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp', IMAGETYPE_GIF => 'imagecreatefromgif', IMAGETYPE_AVIF => 'imagecreatefromavif' )[ $size[2] ] ?? '';
	$source = function_exists( $read ) && egnitech_one_is_still_image( $attachment_id ) ? $read( $file ) : false;
	if ( ! $source || ! wp_mkdir_p( dirname( $target ) ) ) {
		return null;
	}

	$picture = imagecreatetruecolor( $width, $height );
	imagefill( $picture, 0, 0, imagecolorallocate( $picture, 255, 255, 255 ) );
	$cut_width  = $fill ? (int) round( $width / $scale ) : $size[0];
	$cut_height = $fill ? (int) round( $height / $scale ) : $size[1];
	imagecopyresampled( $picture, $source, 0, 0, intdiv( $size[0] - $cut_width, 2 ), intdiv( $size[1] - $cut_height, 2 ), $width, $height, $cut_width, $cut_height );

	ob_start();
	$fill ? imagejpeg( $picture, null, 84 ) : imagepng( $picture, null, 9 );
	$bytes = (string) ob_get_clean();

	// Under another name until all of it is there: a full disk would leave half a picture for good, and an
	// email built in the same second would show it.
	$draft = $target . '-' . wp_generate_uuid4();
	// phpcs:ignore WordPress.WP.AlternativeFunctions -- WP_Filesystem may ask for a password, and nobody is there to give it while an order comes in.
	if ( '' !== $bytes && strlen( $bytes ) === file_put_contents( $draft, $bytes ) && rename( $draft, $target ) ) {
		return $copy;
	}
	wp_delete_file( $draft );
	return null;
}

/**
 * The logo at the top of every email as an img tag, or the shop's name when there is no logo it can use.
 */
function egnitech_one_email_logo(): string {
	$name = get_bloginfo( 'name', 'display' );
	$id   = egnitech_one_email_design()['logo'] ?: (int) get_theme_mod( 'custom_logo' );
	$logo = $id ? egnitech_one_email_picture( $id, 400, 88, false ) : null;
	if ( ! $logo ) {
		return '<span class="logo-name">' . esc_html( $name ) . '</span>';
	}
	// Drawn at half its real size, so that it is sharp on phones.
	return sprintf(
		'<img class="logo" src="%s" width="%d" height="%d" alt="%s">',
		esc_url( $logo['url'] ),
		(int) ceil( $logo['width'] / 2 ),
		(int) ceil( $logo['height'] / 2 ),
		esc_attr( $name )
	);
}

/**
 * A square product photo as an img tag.
 *
 * @param int $size Drawn width and height in pixels.
 */
function egnitech_one_email_photo( WC_Product $product, int $size ): string {
	$id    = egnitech_one_shop_image_id( $product );
	$photo = $id ? egnitech_one_email_picture( $id, $size * 2, $size * 2, true ) : null;
	$url   = $photo['url'] ?? ( $id ? wp_get_attachment_image_url( $id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_thumbnail' ) );

	return sprintf( '<img class="photo" src="%1$s" width="%2$d" height="%2$d" alt="">', esc_url( (string) $url ), $size );
}

/**
 * One of the icons in assets/images/email as an img tag. They are pictures because Gmail and Outlook show
 * no SVG. They are drawn from Lucide 1.96.0 (licence: inc/woocommerce-trust-badges.php).
 *
 * @param string $name File name without its tone.
 * @param string $tone "light" or "dark" on the main colour. "calm" on grey: apps in dark mode darken the grey
 *                     but not the picture, and only a middle grey can be seen on both.
 */
function egnitech_one_email_icon( string $name, string $tone, int $size ): string {
	// A timer on the server runs without HTTPS, and WordPress would then write "http" here.
	$url = set_url_scheme( get_theme_file_uri( "assets/images/email/$name-$tone.png" ), wp_parse_url( home_url(), PHP_URL_SCHEME ) );
	return sprintf( '<img class="icon" src="%1$s" width="%2$d" height="%2$d" alt="">', esc_url( $url ), $size );
}

/**
 * An icon that stands out on the main colour.
 */
function egnitech_one_email_icon_on_accent( string $name, int $size ): string {
	return egnitech_one_email_icon( $name, '#ffffff' === egnitech_one_shop_email_colors()['on-accent'] ? 'light' : 'dark', $size );
}
