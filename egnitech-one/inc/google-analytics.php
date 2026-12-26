<?php
declare(strict_types=1);

/**
 * Google's tags: Google Analytics 4 and Google Tag Manager, for the IDs saved in Theme Options >
 * Analytics & code, each loaded with the page, after it or 3 seconds later. Neither is ever a
 * snippet in the Custom Scripts option. Rules: docs/built-systems/google-analytics.md.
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
 * Keep only a Tag Manager container ID: GTM- then letters and digits, stored in capitals.
 *
 * @param mixed $input Submitted or stored value.
 * @return string The ID, or an empty string.
 */
function egnitech_one_sanitize_gtm_container_id( mixed $input ): string {
	$id = is_string( $input ) ? strtoupper( trim( $input ) ) : '';
	return 1 === preg_match( '/^GTM-[A-Z0-9]+$/', $id ) ? $id : '';
}

/**
 * Which Google tags load: none, ga4, gtm or both.
 *
 * @param mixed $input Submitted or stored value.
 * @return string One of the four choices; anything else is none.
 */
function egnitech_one_sanitize_google_tags_choice( mixed $input ): string {
	return in_array( $input, array( 'none', 'ga4', 'gtm', 'both' ), true ) ? $input : 'none';
}

/**
 * The saved choice. Until it is first saved, Google Analytics wherever a GA4 ID is saved: that is
 * how the GA4 field worked before Tag Manager was added, so an existing ID keeps loading.
 *
 * @return string none, ga4, gtm or both.
 */
function egnitech_one_google_tags_choice(): string {
	$choice = egnitech_one_get_option( 'egnitech_one_google_tags', '' );
	if ( '' === $choice ) {
		return '' !== egnitech_one_ga4_measurement_id() ? 'ga4' : 'none';
	}
	return egnitech_one_sanitize_google_tags_choice( $choice );
}

/**
 * Keep only a load type the snippets also use: normal, after_dom or delayed_3s.
 *
 * @param mixed $input Submitted or stored value.
 * @return string The load type; anything else is normal.
 */
function egnitech_one_sanitize_google_tag_load_type( mixed $input ): string {
	return in_array( $input, array( 'normal', 'after_dom', 'delayed_3s' ), true ) ? $input : 'normal';
}

/**
 * The tags this page loads, GA4 first: ID and load type for each.
 * The thank-you page loads them at once whatever is saved, so a buyer who closes it straight away
 * is still counted. Decided by page type, never per visitor, so it holds on cached pages.
 *
 * @return array<string, array{id: string, load: string}> Keyed ga4 and gtm; empty when none load.
 */
function egnitech_one_google_tags(): array {
	$choice  = egnitech_one_google_tags_choice();
	$at_once = function_exists( 'is_order_received_page' ) && is_order_received_page();
	$tags    = array();
	$ga4_id  = egnitech_one_ga4_measurement_id();
	$gtm_id  = egnitech_one_sanitize_gtm_container_id( egnitech_one_get_option( 'egnitech_one_gtm_container_id', '' ) );
	$load_of = static function ( string $option ) use ( $at_once ): string {
		return $at_once ? 'normal' : egnitech_one_sanitize_google_tag_load_type( egnitech_one_get_option( $option, 'normal' ) );
	};

	if ( '' !== $ga4_id && in_array( $choice, array( 'ga4', 'both' ), true ) ) {
		$tags['ga4'] = array(
			'id'   => $ga4_id,
			'load' => $load_of( 'egnitech_one_ga4_load_type' ),
		);
	}
	if ( '' !== $gtm_id && in_array( $choice, array( 'gtm', 'both' ), true ) ) {
		$tags['gtm'] = array(
			'id'   => $gtm_id,
			'load' => $load_of( 'egnitech_one_gtm_load_type' ),
		);
	}
	return $tags;
}

/**
 * The ad-parameter carry-over, printed early in the head while a tag loads late on this page.
 * It saves the ad parameters a visitor arrived with in the browser tab, and puts them back into a
 * later page's address just before its late tag loads, so a visitor who moved on within the delay
 * keeps their ad credit. Every tag reads the address, so nothing is passed to any tag.
 * - A fixed list only: put back, add-to-cart= or remove_item= would repeat on a reload.
 * - Put back only just before the late tag, after WooCommerce's Order Attribution script has read
 *   the page: it re-records the entry page and referrer whenever utm_ or gclid is in the address.
 * - With the browser's own replaceState, saved here before any tag can wrap it, so a tag already
 *   running does not count the change as a new page.
 * - The new address is noted in the browser tab, so that Visitor journeys does not take it for another
 *   click on the ad when the page is loaded again (assets/js/journey.js).
 * - Kept 2 minutes from the click, and deleted 5 seconds after the last late tag loads: Tag Manager
 *   then loads Meta's and Taboola's own scripts, which read the address a moment later.
 */
function egnitech_one_print_ad_params_carry_over(): void {
	$late = array_filter(
		egnitech_one_google_tags(),
		static fn( array $tag ): bool => 'normal' !== $tag['load']
	);
	if ( ! $late ) {
		return;
	}

	wp_print_inline_script_tag(
		<<<'JS'
window.egnitechOneAdParams = ( function () {
	var keys = [ 'gclid', 'gbraid', 'wbraid', 'srsltid', 'fbclid', 'tblci', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id' ];
	var name = 'egnitechOneAdParams', written = 'egnitechOneAdAddresses';
	var replaceState = History.prototype.replaceState, timer;
	try {
		var url = new URL( location.href ), params = {}, found = false;
		keys.forEach( function ( key ) {
			if ( url.searchParams.has( key ) ) {
				params[ key ] = url.searchParams.get( key );
				found = true;
			}
		} );
		if ( found ) {
			sessionStorage.setItem( name, JSON.stringify( { time: Date.now(), params: params } ) );
		}
	} catch ( e ) {}
	return {
		restore: function () {
			try {
				var saved = JSON.parse( sessionStorage.getItem( name ) );
				if ( ! saved || ! saved.params || ! ( Date.now() - saved.time <= 120000 ) ) {
					sessionStorage.removeItem( name );
					return;
				}
				var url = new URL( location.href ), add = new URLSearchParams();
				if ( keys.some( function ( key ) { return url.searchParams.has( key ); } ) ) {
					return;
				}
				keys.forEach( function ( key ) {
					if ( 'string' === typeof saved.params[ key ] ) {
						add.append( key, saved.params[ key ] );
					}
				} );
				if ( add.toString() ) {
					url.search = ( url.search ? url.search + '&' : '?' ) + add.toString();
					replaceState.call( history, history.state, '', url.href );
					sessionStorage.setItem( written, ( sessionStorage.getItem( written ) || '' ) + location.pathname + location.search + '\n' );
				}
			} catch ( e ) {}
		},
		loaded: function () {
			clearTimeout( timer );
			timer = setTimeout( function () {
				try {
					sessionStorage.removeItem( name );
				} catch ( e ) {}
			}, 5000 );
		}
	};
} )();
JS
	);
}
add_action( 'wp_head', 'egnitech_one_print_ad_params_carry_over', 1 );

/**
 * Load one of Google's script files late: at DOMContentLoaded for After DOM, 3 seconds after it
 * for Delayed (the snippets count from their footer script). The carry-over puts the ad
 * parameters back first, and hears when the file has loaded.
 *
 * @param string $src  Google's script address.
 * @param string $load after_dom or delayed_3s.
 */
function egnitech_one_print_late_google_script( string $src, string $load ): void {
	wp_print_inline_script_tag(
		sprintf(
			'( function () {
	var load = function () {
		var carry = window.egnitechOneAdParams, script = document.createElement( "script" );
		if ( carry ) {
			carry.restore();
		}
		script.async = true;
		script.src = %1$s;
		script.onload = script.onerror = function () {
			if ( carry ) {
				carry.loaded();
			}
		};
		document.head.appendChild( script );
	};
	var start = function () {
		%2$s
	};
	if ( "loading" === document.readyState ) {
		document.addEventListener( "DOMContentLoaded", start );
	} else {
		start();
	}
} )();',
			wp_json_encode( $src ),
			'delayed_3s' === $load ? 'setTimeout( load, 3000 );' : 'load();'
		)
	);
}

/**
 * Google's tags, on front-end pages only. Printed after the Custom Scripts head snippets
 * (priority 99), so a consent default pasted there runs first. Only Google's script file waits:
 * the dataLayer and gtag setup, and Tag Manager's start push, print at once, so events sent before
 * the file arrives wait in the queue. gtag stays global, for other scripts' events.
 */
function egnitech_one_print_google_tags(): void {
	$tags = egnitech_one_google_tags();

	if ( isset( $tags['ga4'] ) ) {
		$src = 'https://www.googletagmanager.com/gtag/js?id=' . $tags['ga4']['id'];
		if ( 'normal' === $tags['ga4']['load'] ) {
			wp_print_script_tag(
				array(
					'async' => true,
					'src'   => $src,
				)
			);
		}
		wp_print_inline_script_tag(
			sprintf(
				'window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag("js", new Date()); gtag("config", %s);',
				wp_json_encode( $tags['ga4']['id'] )
			)
		);
		if ( 'normal' !== $tags['ga4']['load'] ) {
			egnitech_one_print_late_google_script( $src, $tags['ga4']['load'] );
		}
	}

	if ( isset( $tags['gtm'] ) ) {
		if ( 'normal' === $tags['gtm']['load'] ) {
			// Google's own container snippet.
			wp_print_inline_script_tag(
				sprintf(
					"(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',%s);",
					wp_json_encode( $tags['gtm']['id'] )
				)
			);
		} else {
			wp_print_inline_script_tag( 'window.dataLayer = window.dataLayer || []; dataLayer.push({"gtm.start": new Date().getTime(), event: "gtm.js"});' );
			egnitech_one_print_late_google_script( 'https://www.googletagmanager.com/gtm.js?id=' . $tags['gtm']['id'], $tags['gtm']['load'] );
		}
	}
}
add_action( 'wp_head', 'egnitech_one_print_google_tags', 100 );

/**
 * Tag Manager's frame for visitors without JavaScript, right after <body>, as Google's install
 * instructions give it. Whatever the load type: nothing can load late without JavaScript.
 */
function egnitech_one_print_gtm_noscript(): void {
	$tags = egnitech_one_google_tags();
	if ( ! isset( $tags['gtm'] ) ) {
		return;
	}
	printf(
		'<noscript><iframe src="%s" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n",
		esc_url( 'https://www.googletagmanager.com/ns.html?id=' . $tags['gtm']['id'] )
	);
}
add_action( 'wp_body_open', 'egnitech_one_print_gtm_noscript' );

/**
 * Every cached page carries the tags, so clear them all when a Google tag setting changes, once
 * per save however many changed. The add_option hooks cover the first time each is saved.
 */
function egnitech_one_purge_cache_on_google_tags_change(): void {
	static $purged = false;
	if ( $purged || ! function_exists( 'egnitech_one_purge_all_site_cache' ) ) {
		return;
	}
	$purged = true;
	egnitech_one_purge_all_site_cache();
}
foreach ( array( 'egnitech_one_google_tags', 'egnitech_one_ga4_measurement_id', 'egnitech_one_ga4_load_type', 'egnitech_one_gtm_container_id', 'egnitech_one_gtm_load_type' ) as $egnitech_one_google_tag_option ) {
	add_action( "update_option_{$egnitech_one_google_tag_option}", 'egnitech_one_purge_cache_on_google_tags_change' );
	add_action( "add_option_{$egnitech_one_google_tag_option}", 'egnitech_one_purge_cache_on_google_tags_change' );
}
unset( $egnitech_one_google_tag_option );
