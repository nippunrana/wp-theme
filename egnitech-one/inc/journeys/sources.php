<?php
declare(strict_types=1);

/**
 * Visitor journeys: which ad platform or site a page view came from.
 *
 * The platforms and the address parameters that give them away are the owner's own list, kept in
 * Theme Options > Analytics & code.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const EGNITECH_ONE_AD_PLATFORMS_OPTION = 'egnitech_one_ad_platforms';

/** Saved as they are and translated where shown (egnitech_one_source_name()). */
const EGNITECH_ONE_SOURCE_DIRECT = 'Direct';
const EGNITECH_ONE_SOURCE_GOOGLE = 'Google search';

/** What Google, Taboola and Facebook add to the address of a click by themselves. */
const EGNITECH_ONE_CLICK_PARAMETERS = array( 'gclid', 'gbraid', 'wbraid', 'gad_source', 'tblci', 'fbclid' );

/**
 * The platforms a site starts with, and gets back when the list is emptied.
 *
 * @return list<array{name: string, parameters: string}>
 */
function egnitech_one_default_ad_platforms(): array {
	return array(
		array(
			'name'       => 'Google Ads',
			'parameters' => 'gclid, gbraid, wbraid, gad_source, utm_source=google&utm_medium=cpc',
		),
		array(
			'name'       => 'Taboola',
			'parameters' => 'tblci, utm_source=taboola',
		),
		array(
			'name'       => 'Facebook / Instagram',
			'parameters' => 'fbclid, utm_source=facebook, utm_source=fb, utm_source=instagram, utm_source=ig, utm_source=meta',
		),
	);
}

/**
 * Keep the platforms that have both a name and parameters, in the order given: the first match wins.
 * A list left as the theme made it is saved as empty, so that it follows the theme's updates.
 *
 * @param mixed $input Submitted or stored rows.
 * @return list<array{name: string, parameters: string}>
 */
function egnitech_one_sanitize_ad_platforms( mixed $input ): array {
	$platforms = array();
	foreach ( is_array( $input ) ? $input : array() as $row ) {
		$name = mb_substr( sanitize_text_field( is_string( $row['name'] ?? null ) ? $row['name'] : '' ), 0, 100 );
		$text = is_string( $row['parameters'] ?? null ) ? strtolower( wp_strip_all_tags( $row['parameters'] ) ) : '';
		// Spaces go. A new line is as good as a comma, unless an address broke there at an "&". Of a whole
		// address, only what stands between the "?" and the "#" is left. A value stays as it was given,
		// codes such as %20 and all: without them it would match other values too.
		$text       = (string) preg_replace( array( '/\s*([,&])\s*/', '/[ \t]*=[ \t]*/', '/[\r\n]+/', '/(^|,)[^,?=&]*\?([^,#]*)(#[^,]*)?/' ), array( '$1', '=', ',', '$1$2' ), $text );
		$parameters = array_filter( array_map( static fn( string $parameter ): string => trim( $parameter, " \n\r\t&=" ), explode( ',', $text ) ) );
		if ( '' !== $name && $parameters ) {
			$platforms[] = array(
				'name'       => $name,
				'parameters' => implode( ', ', $parameters ),
			);
		}
	}
	return egnitech_one_default_ad_platforms() === $platforms ? array() : $platforms;
}

/**
 * The saved platforms, cleaned again: the sanitizer is registered only inside wp-admin.
 *
 * @return list<array{name: string, parameters: string}>
 */
function egnitech_one_ad_platforms(): array {
	$saved = egnitech_one_sanitize_ad_platforms( egnitech_one_get_option( EGNITECH_ONE_AD_PLATFORMS_OPTION, array() ) );
	return $saved ? $saved : egnitech_one_default_ad_platforms();
}

/**
 * The first platform whose parameters are in an address.
 *
 * Commas separate alternatives. "tclid" only has to be there, with a value or without one,
 * "utm_source=taboola" asks for that value, and parts joined by "&" are all needed.
 *
 * @param array<string, string> $query The address's parameters, names in small letters.
 * @return array{name: string, click: string, has_id: bool}|null The platform, what tells this click from others, if
 *                                                               it sent that, and whether that is never the same twice.
 */
function egnitech_one_match_ad_platform( array $query ): ?array {
	foreach ( egnitech_one_ad_platforms() as $platform ) {
		$parameters = explode( ', ', $platform['parameters'] );
		foreach ( $parameters as $parameter ) {
			wp_parse_str( $parameter, $wanted ); // As the address was read: a dot in a name becomes "_" in both.
			$missing = array_filter(
				$wanted,
				static fn( mixed $value, int|string $name ): bool => ! array_key_exists( $name, $query ) || ( '' !== $value && strtolower( $query[ $name ] ) !== $value ),
				ARRAY_FILTER_USE_BOTH
			);
			if ( ! $wanted || $missing ) {
				continue;
			}
			// A click id is long. Short values such as gad_source=1 are not one. The big platforms add theirs
			// to every ad, so one can stand beside the owner's own parameter. Only theirs are never the same
			// twice: a long value of the owner's own may be the ad's name.
			$ids = array_intersect_key( $query, array_flip( array( ...$parameters, ...EGNITECH_ONE_CLICK_PARAMETERS ) ) );
			$ids = array_filter( $ids, static fn( string $value ): bool => strlen( $value ) >= 20 );
			return array(
				'name'   => $platform['name'],
				'click'  => implode( ' ', $ids ),
				'has_id' => (bool) array_intersect_key( $ids, array_flip( EGNITECH_ONE_CLICK_PARAMETERS ) ),
			);
		}
	}
	return null;
}

/**
 * Clean text from an address, cut to what its column holds.
 */
function egnitech_one_journey_text( string $text, int $length ): string {
	return mb_substr( sanitize_text_field( $text ), 0, $length );
}

/**
 * The site a referrer address belongs to, without the "www." or the "l." and "m." that Facebook and
 * Instagram put in front. Empty for this site's own pages.
 */
function egnitech_one_referrer_site( string $referrer ): string {
	$site_of = static fn( string $address ): string => (string) preg_replace( '/^(www|lm|l|m)\./', '', strtolower( (string) wp_parse_url( $address, PHP_URL_HOST ) ) );
	$site    = $site_of( $referrer );
	return $site_of( home_url() ) === $site ? '' : egnitech_one_journey_text( $site, 191 );
}

/**
 * Where a page view came from: the owner's ad platforms first, then utm_source, then the site that
 * linked here, and "Direct" when nothing is known.
 *
 * @param string $address  The page's full address.
 * @param string $referrer The address the visitor came from, or an empty string.
 * @return array{source: string, medium: string, campaign: string, content: string, term: string, click: string, has_id: bool, landing: string, referrer: string}
 */
function egnitech_one_read_arrival( string $address, string $referrer ): array {
	wp_parse_str( (string) wp_parse_url( $address, PHP_URL_QUERY ), $query );
	$query = array_change_key_case( array_filter( $query, 'is_string' ) );
	// Only the owner's own parameters count without a value. The big platforms always send one: an empty
	// "gclid=" is a gap in the template of another platform's ad.
	foreach ( EGNITECH_ONE_CLICK_PARAMETERS as $name ) {
		if ( '' === ( $query[ $name ] ?? null ) ) {
			unset( $query[ $name ] );
		}
	}
	$site = egnitech_one_referrer_site( $referrer );
	if ( '' !== $referrer && '' === $site ) {
		// A link on the shop's own pages. nginx keeps a page as its first visitor got it, and WordPress writes
		// the address into some of its links: the click named there may be that other person's.
		$query = array();
	}
	$platform = egnitech_one_match_ad_platform( $query );
	$utm      = strtolower( egnitech_one_journey_text( $query['utm_source'] ?? '', 100 ) );

	if ( $platform ) {
		$source = $platform['name'];
	} elseif ( '' !== $utm ) {
		$source = $utm;
	} elseif ( 1 === preg_match( '/^(google(\.[a-z]{2,3}){1,2}|com\.google\.android\.googlequicksearchbox)$/', $site ) ) {
		$source = EGNITECH_ONE_SOURCE_GOOGLE;
	} else {
		$source = '' !== $site ? mb_substr( $site, 0, 100 ) : EGNITECH_ONE_SOURCE_DIRECT;
	}

	return array(
		'source'   => $source,
		'medium'   => egnitech_one_journey_text( $query['utm_medium'] ?? '', 100 ),
		// Google puts the campaign's number on every ad click, utm_campaign or not.
		'campaign' => egnitech_one_journey_text( $query['utm_campaign'] ?? $query['gad_campaignid'] ?? '', 191 ),
		'content'  => egnitech_one_journey_text( $query['utm_content'] ?? '', 191 ),
		'term'     => egnitech_one_journey_text( $query['utm_term'] ?? '', 191 ),
		'click'    => egnitech_one_journey_text( $platform['click'] ?? '', 512 ),
		'has_id'   => $platform['has_id'] ?? false,
		// The path alone: an order's page has its secret key in the rest of the address. It always starts
		// with "/", because the report links to it and "@other.site" would lead away from this one.
		'landing'  => '/' . ltrim( egnitech_one_journey_text( rawurldecode( (string) wp_parse_url( $address, PHP_URL_PATH ) ), 190 ), '/\\' ),
		'referrer' => $site,
	);
}

/**
 * Whether an arrival names a campaign or an ad, not only the site it came from.
 *
 * @param array<string, string|bool> $arrival From egnitech_one_read_arrival().
 */
function egnitech_one_is_campaign( array $arrival ): bool {
	return ! in_array( $arrival['source'], array( EGNITECH_ONE_SOURCE_DIRECT, EGNITECH_ONE_SOURCE_GOOGLE, mb_substr( $arrival['referrer'], 0, 100 ) ), true );
}

/**
 * A source as people read it.
 */
function egnitech_one_source_name( string $source ): string {
	return match ( $source ) {
		EGNITECH_ONE_SOURCE_DIRECT => __( 'Direct', 'egnitech-one' ),
		EGNITECH_ONE_SOURCE_GOOGLE => __( 'Google search', 'egnitech-one' ),
		default                    => $source,
	};
}
