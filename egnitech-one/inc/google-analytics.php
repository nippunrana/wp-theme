<?php
declare(strict_types=1);

/**
 * Google Analytics 4: Google's tag for the Measurement ID saved in Theme Options > Advanced.
 * The ID is its own setting, never a snippet in the Custom Scripts option.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keep only a GA4 Measurement ID: G- then letters and digits, stored in capitals. Anything else
 * becomes empty, including a Universal Analytics UA- ID, which no longer collects data.
 *
 * @param mixed $input Submitted or stored value.
 * @return string The ID, or an empty string.
 */
function egnitech_one_sanitize_ga4_measurement_id( mixed $input ): string {
	$id = is_string( $input ) ? strtoupper( trim( $input ) ) : '';
	return 1 === preg_match( '/^G-[A-Z0-9]+$/', $id ) ? $id : '';
}

/**
 * The saved Measurement ID, cleaned again: a value written from WP-CLI never passed the
 * sanitizer, which is registered only inside wp-admin.
 *
 * @return string The ID, or an empty string when none is saved.
 */
function egnitech_one_ga4_measurement_id(): string {
	return egnitech_one_sanitize_ga4_measurement_id( egnitech_one_get_option( 'egnitech_one_ga4_measurement_id', '' ) );
}

/**
 * Google's tag as Google's install instructions give it, on front-end pages only.
 * Printed after the Custom Scripts head snippets (priority 99), so a consent default pasted
 * there runs before the config call. gtag stays global, for other scripts' events.
 */
function egnitech_one_print_ga4_tag(): void {
	$id = egnitech_one_ga4_measurement_id();
	if ( '' === $id ) {
		return;
	}

	wp_print_script_tag(
		array(
			'async' => true,
			'src'   => 'https://www.googletagmanager.com/gtag/js?id=' . $id,
		)
	);
	wp_print_inline_script_tag(
		sprintf(
			'window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag("js", new Date()); gtag("config", %s);',
			wp_json_encode( $id )
		)
	);
}
add_action( 'wp_head', 'egnitech_one_print_ga4_tag', 100 );

/**
 * Every cached page carries the tag, so clear them all when the ID changes.
 * The add_option hook covers the first time an ID is ever saved.
 */
function egnitech_one_purge_cache_on_ga4_change(): void {
	if ( function_exists( 'egnitech_one_purge_all_site_cache' ) ) {
		egnitech_one_purge_all_site_cache();
	}
}
add_action( 'update_option_egnitech_one_ga4_measurement_id', 'egnitech_one_purge_cache_on_ga4_change' );
add_action( 'add_option_egnitech_one_ga4_measurement_id', 'egnitech_one_purge_cache_on_ga4_change' );
