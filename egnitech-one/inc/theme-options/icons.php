<?php
declare(strict_types=1);

/**
 * Theme Options icons and drawings, all inline SVG in the colour of the text around them.
 *
 * Icons: Lucide 1.96.0 (https://lucide.dev), ISC License, Copyright (c) 2026 Lucide Icons and
 * Contributors; the licence text is in inc/woocommerce-trust-badges.php. The drawings are the theme's.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One 24-unit line icon. Decorative: the words beside it carry the meaning.
 */
function egnitech_one_options_icon( string $name ): string {
	$shapes = array(
		'overview'  => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
		'logo'      => '<rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
		'colours'   => '<path d="M12 22a1 1 0 0 1 0-20 10 9 0 0 1 10 9 5 5 0 0 1-5 5h-2.25a1.75 1.75 0 0 0-1.4 2.8l.3.4a1.75 1.75 0 0 1-1.4 2.8z"/><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/>',
		'header'    => '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/>',
		'blog'      => '<path d="M15 18h-5"/><path d="M18 14h-8"/><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-4 0v-9a2 2 0 0 1 2-2h2"/><rect width="8" height="4" x="10" y="6" rx="1"/>',
		'footer'    => '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 15h18"/>',
		'shop'      => '<path d="M16 10a4 4 0 0 1-8 0"/><path d="M3.103 6.034h17.794"/><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"/>',
		'reviews'   => '<path d="M14 14a2 2 0 0 0 2-2V8h-2"/><path d="M22 17a2 2 0 0 1-2 2H6.828a2 2 0 0 0-1.414.586l-2.202 2.202A.71.71 0 0 1 2 21.286V5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2z"/><path d="M8 14a2 2 0 0 0 2-2V8H8"/>',
		'speed'     => '<path d="m12 14 4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/>',
		'email'     => '<path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"/><rect x="2" y="4" width="20" height="16" rx="2"/>',
		'bots'      => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
		'analytics' => '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
		'search'    => '<path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/>',
		'clear'     => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		'external'  => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
		'upload'    => '<path d="M12 3v12"/><path d="m17 8-5-5-5 5"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>',
		'plus'      => '<path d="M5 12h14"/><path d="M12 5v14"/>',
		'bin'       => '<path d="M10 11v6"/><path d="M14 11v6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
		'open'      => '<path d="m6 9 6 6 6-6"/>',
		'cart'      => '<path d="m2.05 2.05 1.099-.028a1 1 0 0 1 1.008.815l2.69 14.347A1 1 0 0 0 7.83 18H18"/><path d="M4.563 5h16.435a1 1 0 0 1 .981 1.204l-1.026 6.226A2 2 0 0 1 18.962 14H6.25"/><circle cx="18" cy="20" r="2"/><circle cx="8" cy="20" r="2"/>',
		'moon'      => '<path d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.46.402.803a6 6 0 0 0 8.268 8.268c.344-.215.825-.004.803.401"/>',
		'refresh'   => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
		'truck'     => '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
		'house'     => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
		'card'      => '<rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/><path d="M6 14h2"/>',
		'undo'      => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5 5.5 5.5 0 0 1-5.5 5.5H11"/>',
		'user'      => '<circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/>',
		'clock'     => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
		'phone'     => '<rect x="6" y="2" width="12" height="20" rx="2" ry="2"/><path d="M12 18h.01"/>',
		'computer'  => '<rect width="20" height="14" x="2" y="3" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/>',
	);

	return '<svg class="egnitech-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $shapes[ $name ] . '</svg>';
}

/**
 * A small drawing of what a layout choice looks like. ".is-main" parts take the accent colour when
 * the choice is chosen.
 */
function egnitech_one_options_drawing( string $name ): string {
	$post   = static fn( int $x, int $y, int $width ): string => sprintf( '<rect class="is-main" x="%1$d" y="%2$d" width="%3$d" height="14" rx="2"/><rect x="%1$d" y="%4$d" width="%3$d" height="2.5" rx="1"/><rect x="%1$d" y="%5$d" width="%6$d" height="2.5" rx="1"/>', $x, $y, $width, $y + 17, $y + 21, (int) ( $width * 0.6 ) );
	$row    = static fn( int $y ): string => sprintf( '<rect class="is-main" x="10" y="%1$d" width="24" height="12" rx="2"/><rect x="39" y="%2$d" width="47" height="2.5" rx="1"/><rect x="39" y="%3$d" width="32" height="2.5" rx="1"/>', $y, $y + 2, $y + 7 );
	$lines  = static fn( int $x, int $width ): string => implode( '', array_map( static fn( int $y ): string => sprintf( '<rect x="%d" y="%d" width="%d" height="3" rx="1"/>', $x, $y, $width ), array( 10, 17, 24, 31, 38, 45 ) ) );
	$thumbs = static fn( array $spots, int $size ): string => implode( '', array_map( static fn( array $spot ): string => sprintf( '<rect class="is-main" x="%d" y="%d" width="%3$d" height="%3$d" rx="1.5"/>', $spot[0], $spot[1], $size ), $spots ) );

	$shapes = array(
		'list'          => $row( 7 ) . $row( 23 ) . $row( 39 ),
		'grid-2'        => $post( 10, 7, 36 ) . $post( 50, 7, 36 ) . '<rect class="is-main" x="10" y="38" width="36" height="12" rx="2"/><rect class="is-main" x="50" y="38" width="36" height="12" rx="2"/>',
		'grid-3'        => $post( 8, 7, 24 ) . $post( 36, 7, 24 ) . $post( 64, 7, 24 ) . '<rect class="is-main" x="8" y="38" width="24" height="12" rx="2"/><rect class="is-main" x="36" y="38" width="24" height="12" rx="2"/><rect class="is-main" x="64" y="38" width="24" height="12" rx="2"/>',
		'side-none'     => $lines( 18, 60 ),
		'side-left'     => '<rect class="is-main" x="10" y="8" width="20" height="42" rx="2"/>' . $lines( 36, 50 ),
		'side-right'    => $lines( 10, 50 ) . '<rect class="is-main" x="66" y="8" width="20" height="42" rx="2"/>',
		'thumbs-row'    => '<rect x="22" y="6" width="52" height="32" rx="2"/>' . $thumbs( array( array( 22, 42 ), array( 33, 42 ), array( 44, 42 ), array( 55, 42 ), array( 66, 42 ) ), 8 ),
		'thumbs-grid'   => '<rect x="26" y="5" width="44" height="26" rx="2"/>' . $thumbs( array( array( 26, 34 ), array( 38, 34 ), array( 50, 34 ), array( 62, 34 ), array( 26, 44 ), array( 38, 44 ), array( 50, 44 ) ), 8 ),
		'thumbs-left'   => '<rect x="31" y="7" width="48" height="43" rx="2"/>' . $thumbs( array( array( 17, 7 ), array( 17, 18 ), array( 17, 29 ), array( 17, 40 ) ), 10 ),
		'thumbs-dots'   => '<rect x="22" y="6" width="52" height="36" rx="2"/><rect class="is-main" x="37" y="46" width="8" height="3" rx="1.5"/><circle class="is-main" cx="50" cy="47.500" r="1.500"/><circle class="is-main" cx="56" cy="47.500" r="1.500"/>',
	);

	return '<svg class="egnitech-drawing" width="96" height="58" viewBox="0 0 96 58" fill="currentColor" aria-hidden="true" focusable="false">' . $shapes[ $name ] . '</svg>';
}
