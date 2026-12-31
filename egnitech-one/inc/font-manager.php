<?php
declare(strict_types=1);

/**
 * EgniTech One — Fonts
 *
 * For the Fonts card in Theme Options: the fonts the site can use, which of them body text and headings
 * are set to, the letter spacing and line height of the text, and saving another choice. The choices live
 * in Global Styles, where the Site Editor keeps them too, so there is one value and no copy of it.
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
 * What each picker on the Fonts card offers.
 *
 * @return array<string, array<string, string>> "body", "heading", "letter_spacing" and "line_height" => value => label.
 */
function egnitech_one_type_choices(): array {
	$fonts = array_column( egnitech_one_get_installed_fonts(), 'name', 'slug' );
	return array(
		'body'           => $fonts,
		'heading'        => array( '' => __( 'Same as the text', 'egnitech-one' ) ) + $fonts,
		'letter_spacing' => array(
			'-0.02em'  => __( 'Tight', 'egnitech-one' ),
			'-0.011em' => __( 'Slightly tight', 'egnitech-one' ),
			'0em'      => __( 'Normal', 'egnitech-one' ),
			'0.02em'   => __( 'Slightly wide', 'egnitech-one' ),
			'0.04em'   => __( 'Wide', 'egnitech-one' ),
		),
		'line_height'    => array(
			'1.4'  => __( 'Tight', 'egnitech-one' ),
			'1.5'  => __( 'Slightly tight', 'egnitech-one' ),
			'1.6'  => __( 'Normal', 'egnitech-one' ),
			'1.75' => __( 'Slightly wide', 'egnitech-one' ),
			'1.9'  => __( 'Wide', 'egnitech-one' ),
		),
	);
}

/**
 * What a picker on the Fonts card shows as chosen.
 *
 * @param string $use A key of egnitech_one_type_choices().
 * @return string One of its values, or "other" for something only the Site Editor can set.
 */
function egnitech_one_picked_type( string $use ): string {
	$styles = wp_get_global_styles();
	$value  = match ( $use ) {
		'body'           => $styles['typography']['fontFamily'] ?? null,
		'heading'        => $styles['elements']['heading']['typography']['fontFamily'] ?? '',
		'letter_spacing' => $styles['typography']['letterSpacing'] ?? null,
		'line_height'    => $styles['typography']['lineHeight'] ?? null,
	};
	$value  = is_scalar( $value ) ? (string) $value : 'other';
	if ( '' !== $value && in_array( $use, array( 'body', 'heading' ), true ) ) {
		$value = egnitech_one_parse_font_preset( $value ) ?: 'other';
	} elseif ( 'letter_spacing' === $use && preg_match( '/^0(px|rem)?$/', $value ) ) {
		$value = '0em';
	}
	return isset( egnitech_one_type_choices()[ $use ][ $value ] ) ? $value : 'other';
}

/**
 * Save the pickers of the Fonts card into Global Styles.
 *
 * The form sends what each picker showed when the page was opened ("body_was"), and only a picker that
 * was changed is saved. Without that, saving a page left open would undo a font chosen in the Site
 * Editor since.
 *
 * @param mixed $input The pickers, from the form.
 * @return array{} Always empty, so that no second copy of the choices is ever kept in the options.
 */
function egnitech_one_save_type( mixed $input ): array {
	$input  = is_array( $input ) ? $input : array();
	$picked = array();
	foreach ( egnitech_one_type_choices() as $use => $choices ) {
		$value = $input[ $use ] ?? null;
		if ( is_string( $value ) && isset( $choices[ $value ] ) && $value !== ( $input[ "{$use}_was" ] ?? null ) ) {
			$picked[ $use ] = $value;
		}
	}
	if ( ! $picked ) {
		return array();
	}

	$id = egnitech_one_palette_global_styles_id(); // inc/palette/palette-admin.php
	if ( ! $id ) {
		add_settings_error( 'egnitech_one_options', 'fonts', __( 'The fonts could not be saved. Please choose them in the Site Editor.', 'egnitech-one' ) );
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
	if ( isset( $picked['letter_spacing'] ) ) {
		$content['styles']['typography']['letterSpacing'] = $picked['letter_spacing'];
	}
	if ( isset( $picked['line_height'] ) ) {
		$content['styles']['typography']['lineHeight'] = $picked['line_height'];
	}

	// wp_update_post() strips slashes, so the JSON is slashed first or its escapes (\", \n) are lost.
	wp_update_post(
		array(
			'ID'           => $id,
			'post_content' => wp_slash( wp_json_encode( $content ) ),
		)
	);
	wp_clean_theme_json_cache();

	// Cached pages still carry the old values in their inline styles.
	egnitech_one_purge_all_site_cache();
	return array();
}
