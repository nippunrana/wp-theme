<?php
declare(strict_types=1);

/**
 * EgniTech One — Fonts
 *
 * For the Fonts card in Theme Options: the fonts the site can use, which of them body text and headings
 * are set to, and saving another choice. The choice lives in Global Styles, where the Site Editor keeps
 * it too, so there is one value and no copy of it.
 *
 * @package EgniTech_One
 * @since   1.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get all fonts the site can use now: the theme's own, and those switched on in the Site Editor.
 *
 * @return array<string, array{name: string, slug: string, family: string}> By slug.
 */
if ( ! function_exists( 'egnitech_one_get_installed_fonts' ) ) {
	function egnitech_one_get_installed_fonts(): array {
		$fonts = array();
		foreach ( wp_get_global_settings( array( 'typography', 'fontFamilies' ) ) as $families ) {
			foreach ( $families as $family ) {
				$fonts[ $family['slug'] ] = array(
					'name'   => $family['name'] ?? $family['slug'],
					'slug'   => $family['slug'],
					'family' => $family['fontFamily'],
				);
			}
		}
		return $fonts;
	}
}

/**
 * Get the current body and heading font assignment from Global Styles.
 *
 * @return array Body and heading font slug assignment.
 */
if ( ! function_exists( 'egnitech_one_get_font_assignments' ) ) {
	function egnitech_one_get_font_assignments(): array {
		$styles = wp_get_global_styles();

		$body_font    = '';
		$heading_font = '';

		// Body font from root typography.
		if ( isset( $styles['typography']['fontFamily'] ) ) {
			$body_font = egnitech_one_parse_font_preset( (string) $styles['typography']['fontFamily'] );
		}

		// Heading font from elements.heading typography.
		if ( isset( $styles['elements']['heading']['typography']['fontFamily'] ) ) {
			$heading_font = egnitech_one_parse_font_preset( (string) $styles['elements']['heading']['typography']['fontFamily'] );
		}

		// If headings not explicitly set, they inherit body.
		if ( empty( $heading_font ) ) {
			$heading_font = $body_font;
		}

		return array(
			'body'    => $body_font,
			'heading' => $heading_font,
		);
	}
}

/**
 * Parse a font preset reference like "var:preset|font-family|inter"
 * or "var(--wp--preset--font-family--inter)" into the slug "inter".
 *
 * @param string $value The preset string value.
 * @return string Font slug.
 */
if ( ! function_exists( 'egnitech_one_parse_font_preset' ) ) {
	function egnitech_one_parse_font_preset( string $value ): string {
		// Format: var:preset|font-family|slug
		if ( str_starts_with( $value, 'var:preset|font-family|' ) ) {
			return substr( $value, strlen( 'var:preset|font-family|' ) );
		}
		// Format: var(--wp--preset--font-family--slug)
		if ( preg_match( '/--wp--preset--font-family--([a-z0-9-]+)/', $value, $m ) ) {
			return $m[1];
		}
		return '';
	}
}

/**
 * What the picker for a font shows as chosen.
 *
 * @param string $use "body" or "heading".
 * @return string The font's slug; an empty string for headings that follow the text; "other" for
 *                something only the Site Editor can set.
 */
function egnitech_one_picked_font( string $use ): string {
	$styles = wp_get_global_styles();
	$value  = 'heading' === $use ? $styles['elements']['heading']['typography']['fontFamily'] ?? '' : $styles['typography']['fontFamily'] ?? 'other';
	if ( '' === $value ) {
		return '';
	}
	$slug = is_string( $value ) ? egnitech_one_parse_font_preset( $value ) : '';
	return isset( egnitech_one_get_installed_fonts()[ $slug ] ) ? $slug : 'other';
}

/**
 * Save the fonts picked in Theme Options into Global Styles.
 *
 * The form sends what each picker showed when the page was opened ("body_was"), and only a picker that
 * was changed is saved. Without that, saving a page left open would undo a font chosen in the Site
 * Editor since.
 *
 * @param mixed $input The pickers, from the form.
 * @return array{} Always empty, so that no second copy of the choice is ever kept in the options.
 */
function egnitech_one_save_fonts( mixed $input ): array {
	$fonts  = egnitech_one_get_installed_fonts();
	$input  = is_array( $input ) ? $input : array();
	$picked = array();
	foreach ( array( 'body', 'heading' ) as $use ) {
		$font     = $input[ $use ] ?? null;
		$is_known = is_string( $font ) && ( isset( $fonts[ $font ] ) || ( 'heading' === $use && '' === $font ) );
		if ( $is_known && $font !== ( $input[ "{$use}_was" ] ?? null ) ) {
			$picked[ $use ] = $font;
		}
	}
	if ( ! $picked ) {
		return array();
	}

	$id = egnitech_one_palette_global_styles_id(); // inc/palette/palette-admin.php
	if ( ! $id ) {
		add_settings_error( 'egnitech_one_options', 'fonts', __( 'The font could not be saved. Please choose it in the Site Editor.', 'egnitech-one' ) );
		return array();
	}
	$content = json_decode( (string) get_post_field( 'post_content', $id, 'raw' ), true );
	if ( ! is_array( $content ) ) {
		$content = array( 'version' => 3, 'isGlobalStylesUserThemeJSON' => true );
	}

	if ( isset( $picked['body'] ) ) {
		$content['styles']['typography']['fontFamily'] = 'var:preset|font-family|' . $picked['body'];
	}
	if ( ! empty( $picked['heading'] ) ) {
		$content['styles']['elements']['heading']['typography']['fontFamily'] = 'var:preset|font-family|' . $picked['heading'];
	} elseif ( isset( $picked['heading'] ) ) {
		unset( $content['styles']['elements']['heading']['typography']['fontFamily'] );
	}

	// wp_update_post() strips slashes, so the JSON is slashed first or its escapes (\", \n) are lost.
	wp_update_post(
		array(
			'ID'           => $id,
			'post_content' => wp_slash( wp_json_encode( $content ) ),
		)
	);
	wp_clean_theme_json_cache();

	// Cached pages still carry the old font in their inline styles.
	egnitech_one_purge_all_site_cache();
	return array();
}
