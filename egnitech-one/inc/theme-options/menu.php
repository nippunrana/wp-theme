<?php
declare(strict_types=1);

/**
 * Where Theme Options sits in wp-admin: its own menu item right under Appearance, a link to it
 * inside Appearance, and the address it had before, which still opens it. Order emails, Visitor
 * journeys and Email log add themselves inside the item, in that order.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const EGNITECH_ONE_OPTIONS_SLUG = 'egnitech-one-options';

/** The page's hook and screen id, for loading its assets and notices on it alone. */
const EGNITECH_ONE_OPTIONS_HOOK = 'toplevel_page_' . EGNITECH_ONE_OPTIONS_SLUG;

/**
 * The address of Theme Options, or of one place on it.
 *
 * @param string $anchor The id of a section or setting on the page, e.g. "section-shop".
 */
function egnitech_one_options_url( string $anchor = '' ): string {
	return admin_url( 'admin.php?page=' . EGNITECH_ONE_OPTIONS_SLUG . ( '' === $anchor ? '' : '#' . $anchor ) );
}

/**
 * The EgniTech mark in one colour, for the admin menu. WordPress repaints it to match the user's
 * colour scheme, which needs base64 and a fill attribute. The coloured mark is
 * assets/images/egnitech-icon.svg: its grey T would vanish on the dark menu.
 */
function egnitech_one_options_menu_icon(): string {
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 7 598 598"><path fill="#a7aaad" d="M0 114.6C84 129 169 175 232 234 194 215 154 195 114.5 181V263H220.5V351H114.5V459H318.5C333 487 345 516 350 547H0ZM0 65.5H598V153.5H482V547H418C394 443 327 352 266 267 302 291 332 323 363.5 353.5V153.5H232C163 108 82 72 0 68.7Z"/></svg>';
	return 'data:image/svg+xml;base64,' . base64_encode( $svg );
}

/**
 * Add the menu item (Appearance is at 60) and the link inside Appearance.
 *
 * The link's slug is the page's whole address and it has no callback, so WordPress prints it as a
 * plain link. Registering the page itself in both places would break one of them: WordPress keeps
 * one parent per page.
 */
function egnitech_one_add_theme_page(): void {
	$title = __( 'Theme Options', 'egnitech-one' );

	add_menu_page( $title, $title, 'manage_options', EGNITECH_ONE_OPTIONS_SLUG, 'egnitech_one_options_page_html', egnitech_one_options_menu_icon(), 61 );
	add_submenu_page( EGNITECH_ONE_OPTIONS_SLUG, $title, __( 'All options', 'egnitech-one' ), 'manage_options', EGNITECH_ONE_OPTIONS_SLUG, 'egnitech_one_options_page_html' );
	add_theme_page( $title, $title, 'manage_options', 'admin.php?page=' . EGNITECH_ONE_OPTIONS_SLUG );
}
add_action( 'admin_menu', 'egnitech_one_add_theme_page' );

/**
 * Send the page's address from before it had its own menu item to the new one. On admin_menu, because
 * WordPress refuses the old address straight after it.
 */
function egnitech_one_redirect_old_options_address(): void {
	global $pagenow;
	if ( 'themes.php' === $pagenow && EGNITECH_ONE_OPTIONS_SLUG === ( $_GET['page'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only compared.
		wp_safe_redirect( egnitech_one_options_url() );
		exit;
	}
}
add_action( 'admin_menu', 'egnitech_one_redirect_old_options_address' );
