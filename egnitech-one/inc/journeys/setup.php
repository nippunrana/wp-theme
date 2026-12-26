<?php
declare(strict_types=1);

/**
 * Visitor journeys: the switch, the two database tables, the script on each page and the clean-up.
 *
 * A journey is all the visits one browser makes up to an order: the ad or site each visit came from,
 * the pages opened and what went into the cart. Rules: docs/built-systems/visitor-journeys.md.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const EGNITECH_ONE_JOURNEYS_OPTION    = 'egnitech_one_journeys';
const EGNITECH_ONE_JOURNEYS_DB_OPTION = 'egnitech_one_journeys_db';

/** Raise this with every change to the tables: they are updated the next time they are needed. */
const EGNITECH_ONE_JOURNEYS_DB_VERSION = '2';

const EGNITECH_ONE_VISITOR_COOKIE      = 'egnitech_visitor';
const EGNITECH_ONE_VISITOR_COOKIE_DAYS = 90;

/** Days a journey is kept after the visitor was last seen. An order keeps its own copy for good. */
const EGNITECH_ONE_JOURNEY_DAYS = 180;

/** How far a visitor has come. */
const EGNITECH_ONE_STAGE_VISITED  = 1;
const EGNITECH_ONE_STAGE_CART     = 2;
const EGNITECH_ONE_STAGE_CHECKOUT = 3;
const EGNITECH_ONE_STAGE_ORDERED  = 4;

/**
 * Whether visitor journeys are switched on (Theme Options > Analytics & code).
 */
function egnitech_one_journeys_are_on(): bool {
	return class_exists( 'WooCommerce' ) && 'yes' === egnitech_one_get_option( EGNITECH_ONE_JOURNEYS_OPTION, '' );
}

/**
 * Whether this version's tables are in place. They stay when journeys are switched off.
 *
 * Whoever asks is about to use them, so they are made here, and brought up to date after a theme
 * update. A hook would come too late: until its next turn, nothing would be recorded. Also while
 * switched off, because an order cancelled then must still reach its journey.
 */
function egnitech_one_has_journey_tables(): bool {
	$version = egnitech_one_get_option( EGNITECH_ONE_JOURNEYS_DB_OPTION, '' );
	if ( EGNITECH_ONE_JOURNEYS_DB_VERSION === $version ) {
		return true;
	}
	return ( '' !== $version || egnitech_one_journeys_are_on() ) && egnitech_one_prepare_journey_tables();
}

/**
 * Whether journeys can be written down.
 */
function egnitech_one_journeys_are_ready(): bool {
	return egnitech_one_journeys_are_on() && egnitech_one_has_journey_tables();
}

/**
 * The full name of one of the two tables.
 *
 * @param string $table "journeys" or "visits".
 */
function egnitech_one_journey_table( string $table ): string {
	global $wpdb;
	return $wpdb->prefix . 'egnitech_one_' . $table;
}

/**
 * A moment as the tables hold it: UTC.
 */
function egnitech_one_journey_time( int $timestamp ): string {
	return gmdate( 'Y-m-d H:i:s', $timestamp );
}

/**
 * Create the tables, or bring them up to date.
 *
 * first_visit and last_visit are the visits that get the credit for a sale, not simply the oldest
 * and the newest: see egnitech_one_credit_visit(). A visit's steps are one JSON object per line.
 *
 * @return bool Whether the database did it. If not, the next use tries again.
 */
function egnitech_one_prepare_journey_tables(): bool {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$journeys = egnitech_one_journey_table( 'journeys' );
	$visits   = egnitech_one_journey_table( 'visits' );
	$collate  = $wpdb->get_charset_collate();

	// dbDelta() is particular: one column a line, and two spaces after PRIMARY KEY.
	dbDelta(
		"CREATE TABLE {$journeys} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		visitor char(32) NOT NULL,
		number int(10) unsigned NOT NULL,
		stage tinyint(3) unsigned NOT NULL DEFAULT 1,
		visits int(10) unsigned NOT NULL DEFAULT 1,
		first_source varchar(100) NOT NULL DEFAULT '',
		last_source varchar(100) NOT NULL DEFAULT '',
		first_visit bigint(20) unsigned NOT NULL DEFAULT 0,
		last_visit bigint(20) unsigned NOT NULL DEFAULT 0,
		started_at datetime NOT NULL,
		last_seen datetime NOT NULL,
		order_id bigint(20) unsigned NOT NULL DEFAULT 0,
		order_status varchar(40) NOT NULL DEFAULT '',
		order_total decimal(19,4) NOT NULL DEFAULT 0,
		ordered_at datetime DEFAULT NULL,
		order_changed_at datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY visitor_number (visitor,number),
		KEY order_id (order_id),
		KEY ordered_at (ordered_at),
		KEY last_seen (last_seen)
		) {$collate};"
	);
	dbDelta(
		"CREATE TABLE {$visits} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		journey_id bigint(20) unsigned NOT NULL,
		number int(10) unsigned NOT NULL,
		source varchar(100) NOT NULL DEFAULT '',
		medium varchar(100) NOT NULL DEFAULT '',
		campaign varchar(191) NOT NULL DEFAULT '',
		content varchar(191) NOT NULL DEFAULT '',
		term varchar(191) NOT NULL DEFAULT '',
		click varchar(512) NOT NULL DEFAULT '',
		landing varchar(191) NOT NULL DEFAULT '',
		referrer varchar(191) NOT NULL DEFAULT '',
		device varchar(10) NOT NULL DEFAULT '',
		stage tinyint(3) unsigned NOT NULL DEFAULT 1,
		pages int(10) unsigned NOT NULL DEFAULT 0,
		steps mediumtext NOT NULL,
		started_at datetime NOT NULL,
		last_seen datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY journey_number (journey_id,number),
		KEY started_at (started_at)
		) {$collate};"
	);

	foreach ( array( $journeys => 'order_changed_at', $visits => 'steps' ) as $table => $newest_column ) {
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $table, $newest_column ) ) ) {
			return false;
		}
	}
	update_option( EGNITECH_ONE_JOURNEYS_DB_OPTION, EGNITECH_ONE_JOURNEYS_DB_VERSION );
	return true;
}

/**
 * Whether the person logged in works on the site. Staff are never recorded.
 */
function egnitech_one_is_staff(): bool {
	return current_user_can( 'edit_posts' );
}

/**
 * Load the script that reports each page view.
 * Only the kind of page is printed, never anything about the visitor: nginx caches the page.
 */
function egnitech_one_enqueue_journey_script(): void {
	// Not on the tables: a page stored while they could not be made would lack the script for long.
	if ( ! egnitech_one_journeys_are_on() || egnitech_one_is_staff() ) {
		return;
	}

	$page = '';
	if ( is_order_received_page() ) {
		$page = 'order';
	} elseif ( is_checkout() ) {
		$page = 'checkout';
	} elseif ( did_action( 'woocommerce_add_to_cart' ) || ( is_cart() && WC()->cart && ! WC()->cart->is_empty() ) ) {
		// A link or a plain form filled the cart while this page was built, or this is the cart page and
		// something is in it. nginx never keeps either: WooCommerce sends them with "no-cache".
		$page = 'cart';
	} elseif ( is_cart() ) {
		$page = 'cart-empty';
	}

	$file = 'assets/js/journey.js';
	wp_enqueue_script(
		'egnitech-journey',
		get_theme_file_uri( $file ),
		array(),
		egnitech_one_asset_version( get_theme_file_path( $file ) ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
	wp_localize_script(
		'egnitech-journey',
		'egnitechJourney',
		array(
			'url'  => rest_url( 'egnitech-one/v1/journey' ),
			'page' => $page,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'egnitech_one_enqueue_journey_script' );

/**
 * Every cached page carries the script or lacks it, so clear them all when the switch changes.
 */
function egnitech_one_purge_cache_on_journeys_change(): void {
	if ( function_exists( 'egnitech_one_purge_all_site_cache' ) ) {
		egnitech_one_purge_all_site_cache();
	}
}
add_action( 'update_option_' . EGNITECH_ONE_JOURNEYS_OPTION, 'egnitech_one_purge_cache_on_journeys_change' );
add_action( 'add_option_' . EGNITECH_ONE_JOURNEYS_OPTION, 'egnitech_one_purge_cache_on_journeys_change' );

/**
 * Delete journeys nobody has continued for a long time, once a day. Also while switched off: what
 * was recorded about people must not stay behind for good.
 */
function egnitech_one_delete_old_journeys(): void {
	if ( '' === egnitech_one_get_option( EGNITECH_ONE_JOURNEYS_DB_OPTION, '' ) ) {
		return;
	}

	global $wpdb;
	$journeys = egnitech_one_journey_table( 'journeys' );
	$before   = egnitech_one_journey_time( time() - EGNITECH_ONE_JOURNEY_DAYS * DAY_IN_SECONDS );
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE journey_id IN ( SELECT id FROM %i WHERE last_seen < %s )', egnitech_one_journey_table( 'visits' ), $journeys, $before ) );
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE last_seen < %s', $journeys, $before ) );
}
add_action( 'wp_scheduled_delete', 'egnitech_one_delete_old_journeys' );
