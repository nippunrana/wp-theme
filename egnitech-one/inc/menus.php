<?php
declare(strict_types=1);

/**
 * The header's and the footer's menu: which one each shows (Theme Options > Header & layout and
 * > Footer & contact), and the footer's link columns. The menus themselves are WordPress's own,
 * edited under Appearance > Editor > Navigation.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Theme Options settings: the ID of the chosen menu, 0 for automatic. */
const EGNITECH_ONE_HEADER_MENU_OPTION = 'egnitech_one_header_menu';
const EGNITECH_ONE_FOOTER_MENU_OPTION = 'egnitech_one_footer_menu';

/**
 * The menu chosen in one of the two settings, or null when none is chosen or it is no longer published.
 */
function egnitech_one_chosen_menu( string $option ): ?WP_Post {
	$id   = (int) egnitech_one_get_option( $option, 0 );
	$menu = $id ? get_post( $id ) : null;
	return $menu && 'wp_navigation' === $menu->post_type && 'publish' === $menu->post_status ? $menu : null;
}

/**
 * The ID of the menu the header shows, or 0 to leave the choice to WordPress.
 *
 * WordPress takes the newest menu. That can be the one made for the footer, so it is passed over here.
 */
function egnitech_one_header_menu_id(): int {
	$menu = egnitech_one_chosen_menu( EGNITECH_ONE_HEADER_MENU_OPTION );
	if ( $menu ) {
		return $menu->ID;
	}

	$footer = egnitech_one_chosen_menu( EGNITECH_ONE_FOOTER_MENU_OPTION );
	$others = $footer ? get_posts(
		array(
			'post_type'   => 'wp_navigation',
			'numberposts' => 1,
			'exclude'     => array( $footer->ID ),
			'fields'      => 'ids',
		)
	) : array();
	return $others[0] ?? 0;
}

/**
 * The footer's columns from a menu. An item with a submenu becomes a column with its label as the
 * heading. The other links share one last column.
 */
function egnitech_one_footer_menu_columns( WP_Post $menu ): string {
	$columns = '';
	$others  = array();
	foreach ( parse_blocks( $menu->post_content ) as $block ) {
		if ( 'core/navigation-submenu' === $block['blockName'] ) {
			$columns .= egnitech_one_footer_column( wp_strip_all_tags( $block['attrs']['label'] ?? '' ), egnitech_one_footer_menu_links( $block['innerBlocks'] ) );
		} else {
			$others[] = $block;
		}
	}
	return $columns . egnitech_one_footer_column( __( 'Quick links', 'egnitech-one' ), egnitech_one_footer_menu_links( $others ) );
}

/**
 * Menu links as list items, printed by WordPress's own blocks. A submenu inside a column is flattened.
 *
 * @param list<array<string, mixed>> $blocks Parsed blocks.
 */
function egnitech_one_footer_menu_links( array $blocks ): string {
	$links = '';
	foreach ( $blocks as $block ) {
		if ( 'core/navigation-submenu' === $block['blockName'] ) {
			$link   = array( 'blockName' => 'core/navigation-link', 'innerBlocks' => array(), 'innerContent' => array() ) + $block;
			$links .= render_block( $link ) . egnitech_one_footer_menu_links( $block['innerBlocks'] );
		} elseif ( in_array( $block['blockName'], array( 'core/navigation-link', 'core/home-link', 'core/page-list' ), true ) ) {
			$links .= render_block( $block );
		}
	}
	return $links;
}

// Every page shows both menus, so clear them all when a menu is edited or another one is chosen.
add_action( 'save_post_wp_navigation', 'egnitech_one_purge_all_site_cache', 10, 0 );
add_action( 'update_option_' . EGNITECH_ONE_HEADER_MENU_OPTION, 'egnitech_one_purge_all_site_cache', 10, 0 );
add_action( 'add_option_' . EGNITECH_ONE_HEADER_MENU_OPTION, 'egnitech_one_purge_all_site_cache', 10, 0 );
add_action( 'update_option_' . EGNITECH_ONE_FOOTER_MENU_OPTION, 'egnitech_one_purge_all_site_cache', 10, 0 );
add_action( 'add_option_' . EGNITECH_ONE_FOOTER_MENU_OPTION, 'egnitech_one_purge_all_site_cache', 10, 0 );
