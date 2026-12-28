<?php
declare(strict_types=1);

/**
 * Order emails: the design settings, the colours worked out from the main colour, and the stylesheet.
 *
 * Email apps know no CSS variables, so assets/css/order-email.css and order-email-order.css name each
 * colour as var(--name) and PHP fills it in. WooCommerce then writes the styles into the elements, which is
 * the only place every email app reads them.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The design settings with the theme's defaults filled in.
 *
 * @return array{logo: int, color: string, photos: bool, progress: bool, help: bool, promises: bool, address: bool, links: bool, closing: string}
 */
function egnitech_one_email_design(): array {
	return (array) egnitech_one_get_option( EGNITECH_ONE_EMAIL_DESIGN_OPTION, array() ) + array(
		'logo'     => 0,  // 0 = the site's logo.
		'color'    => '', // '' = the site's accent colour.
		'photos'   => true,
		'progress' => true,
		'help'     => true,
		'promises' => true,
		'address'  => true,
		'links'    => true,
		'closing'  => '',
	);
}

/**
 * The site's accent colour as it looks in light mode: emails are always light.
 */
function egnitech_one_site_accent(): string {
	foreach ( (array) wp_get_global_settings( array( 'color', 'palette', 'theme' ) ) as $entry ) {
		if ( 'accent' === ( $entry['slug'] ?? '' ) && preg_match( '/#[0-9a-f]{6}/i', (string) $entry['color'], $match ) ) {
			return strtolower( $match[0] );
		}
	}
	return '#2563eb'; // An accent that is a CSS variable or rgb() value cannot be read here.
}

/**
 * Every colour of an email, worked out from the main colour, so that any brand colour stays readable.
 *
 * @return array<string, string> Name => #rrggbb.
 */
function egnitech_one_email_colors( string $accent ): array {
	[ $lightness, $chroma, $hue ] = egnitech_one_hex_to_oklch( $accent );

	$tint  = egnitech_one_oklch_to_hex( 0.965, min( $chroma, 0.022 ), $hue );
	$white = egnitech_one_contrast_ratio( $accent, '#ffffff' ) >= egnitech_one_contrast_ratio( $accent, '#16191f' );

	// The main colour as text: darker until it reads well on the tint too.
	$text = $accent;
	while ( egnitech_one_contrast_ratio( $text, $tint ) < 4.6 && $lightness > 0.1 ) {
		$lightness -= 0.02;
		$text       = egnitech_one_oklch_to_hex( $lightness, $chroma, $hue );
	}

	return array(
		'accent'      => $accent,
		'on-accent'   => $white ? '#ffffff' : '#16191f',
		'accent-text' => $text,
		'tint'        => $tint,
		'tint-line'   => egnitech_one_oklch_to_hex( 0.885, min( $chroma, 0.055 ), $hue ),
		'page'        => egnitech_one_oklch_to_hex( 0.968, min( $chroma, 0.011 ), $hue ),
		'line'        => egnitech_one_oklch_to_hex( 0.915, min( $chroma, 0.010 ), $hue ),
		'idle'        => egnitech_one_oklch_to_hex( 0.900, min( $chroma, 0.012 ), $hue ),
		'card'        => '#ffffff',
		'ink'         => '#16191f',
		'muted'       => '#565b64',
	);
}

/**
 * The colours of this shop's emails.
 *
 * @return array<string, string>
 */
function egnitech_one_shop_email_colors(): array {
	return egnitech_one_email_colors( egnitech_one_email_design()['color'] ?: egnitech_one_site_accent() );
}

/**
 * The emails' stylesheet with the colours and the reading direction filled in.
 */
function egnitech_one_email_css(): string {
	$values = egnitech_one_shop_email_colors() + array(
		'start' => is_rtl() ? 'right' : 'left',
		'end'   => is_rtl() ? 'left' : 'right',
	);
	$names  = array_map( static fn( string $name ): string => "var(--$name)", array_keys( $values ) );
	$css    = file_get_contents( get_theme_file_path( 'assets/css/order-email.css' ) ) . file_get_contents( get_theme_file_path( 'assets/css/order-email-order.css' ) );

	return str_replace( $names, array_values( $values ), (string) preg_replace( '~/\*.*?\*/~s', '', $css ) );
}
