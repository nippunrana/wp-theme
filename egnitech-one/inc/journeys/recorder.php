<?php
declare(strict_types=1);

/**
 * Visitor journeys: turning page views into visits.
 *
 * Each page view arrives as a small request of its own (assets/js/journey.js), because nginx answers
 * most pages without PHP. The visitor is known by one cookie holding a random id and nothing else.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** A visit ends after this long without a page view, as in Google Analytics. */
const EGNITECH_ONE_VISIT_GAP = 30 * MINUTE_IN_SECONDS;

/** Room for the steps of one visit, in bytes. A few hundred pages; later ones are counted only. */
const EGNITECH_ONE_VISIT_STEPS_LIMIT = 20000;

/**
 * Open the address the script reports to. It is open to everyone and asks for no nonce: a nonce in a
 * page that nginx keeps would be out of date. Another site cannot report a visit in a visitor's
 * name: their cookie is not sent along with its requests (SameSite=Lax), and it cannot read their id.
 */
function egnitech_one_register_journey_route(): void {
	register_rest_route(
		'egnitech-one/v1',
		'/journey',
		array(
			'methods'             => 'POST',
			'callback'            => 'egnitech_one_receive_page_view',
			'permission_callback' => '__return_true',
			'args'                => array(
				'visitor'  => array(
					'type'    => 'string',
					'default' => '',
				),
				'address'  => array(
					'type'     => 'string',
					'required' => true,
				),
				'referrer' => array(
					'type'    => 'string',
					'default' => '',
				),
				'page'     => array(
					'type'    => 'string',
					'enum'    => array( '', 'cart', 'cart-empty', 'checkout', 'order' ),
					'default' => '',
				),
				'again'    => array(
					'type'    => 'boolean',
					'default' => false,
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'egnitech_one_register_journey_route' );

/**
 * Write down one page view and answer with the same cookie again.
 *
 * Safari deletes a cookie made by a script after 7 days, but keeps one that came with an answer from
 * the site itself, so the answer is what makes the cookie last.
 *
 * @param WP_REST_Request $request The script's request.
 */
function egnitech_one_receive_page_view( WP_REST_Request $request ): WP_REST_Response {
	$visitor = egnitech_one_visitor_id( $request['visitor'] );
	$agent   = (string) $request->get_header( 'user_agent' );

	if ( '' !== $visitor && egnitech_one_journeys_are_ready() && ! egnitech_one_is_robot( $agent ) ) {
		setcookie(
			EGNITECH_ONE_VISITOR_COOKIE,
			$visitor,
			array(
				'expires'  => time() + EGNITECH_ONE_VISITOR_COOKIE_DAYS * DAY_IN_SECONDS,
				'path'     => '/',
				'secure'   => is_ssl(),
				'samesite' => 'Lax',
			)
		);
		egnitech_one_record_page_view(
			$visitor,
			egnitech_one_read_arrival( $request['address'], $request['referrer'] ) + array( 'device' => egnitech_one_device( $agent ) ),
			$request['page'],
			$request['again']
		);
	}

	return new WP_REST_Response( null, 204 );
}

/**
 * The visitor's id from their cookie, or an empty string.
 *
 * @param string $sent The id the script sent along. It counts only without a cookie: Chrome may send
 *                     the very first request before it has stored the new cookie.
 */
function egnitech_one_visitor_id( string $sent = '' ): string {
	$id = $_COOKIE[ EGNITECH_ONE_VISITOR_COOKIE ] ?? $sent; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- checked on the next line.
	return is_string( $id ) && 1 === preg_match( '/^[0-9a-f]{32}$/D', $id ) ? $id : '';
}

/**
 * Whether a browser says it is a robot. Most robots never run the script; this is for those that do.
 * (Cubot is a make of phone.)
 */
function egnitech_one_is_robot( string $agent ): bool {
	return '' === $agent || 1 === preg_match( '/(?<!cu)bot|crawl|spider|slurp|preview|externalhit|lighthouse|pagespeed|gtmetrix|headless/i', $agent );
}

/**
 * Mobile, Tablet or Desktop, as the ad platforms divide them. Saved in English, translated where shown.
 */
function egnitech_one_device( string $agent ): string {
	if ( 1 === preg_match( '/ipad|tablet|android(?!.*mobile)/i', $agent ) ) {
		return 'Tablet';
	}
	return 1 === preg_match( '/mobi|iphone|android/i', $agent ) ? 'Mobile' : 'Desktop';
}

/**
 * The visitor's newest visit, with the number and stage of the journey it belongs to.
 *
 * @return array<string, string>|null
 */
function egnitech_one_latest_visit( string $visitor ): ?array {
	global $wpdb;
	return $wpdb->get_row(
		$wpdb->prepare(
			'SELECT v.id, v.journey_id, v.number, v.source, v.medium, v.campaign, v.content, v.term, v.click, v.landing, v.referrer, v.device, v.last_seen, j.number AS journey_number, j.stage AS journey_stage
			FROM %i j JOIN %i v ON v.journey_id = j.id
			WHERE j.visitor = %s ORDER BY j.number DESC, v.number DESC LIMIT 1',
			egnitech_one_journey_table( 'journeys' ),
			egnitech_one_journey_table( 'visits' ),
			$visitor
		),
		ARRAY_A
	);
}

/**
 * Whether a visit is still going on.
 *
 * @param array<string, string>|null $visit From egnitech_one_latest_visit().
 */
function egnitech_one_is_active_visit( ?array $visit ): bool {
	return $visit && time() - strtotime( $visit['last_seen'] . ' UTC' ) <= EGNITECH_ONE_VISIT_GAP;
}

/**
 * Add a page view to the visitor's visit, or start a new visit with it.
 *
 * A new visit starts after half an hour without a page view, and at once when the visitor clicks
 * another ad: a Facebook ad ten minutes after a Taboola one is a second visit.
 *
 * @param string                     $visitor The visitor's id.
 * @param array<string, string|bool> $arrival From egnitech_one_read_arrival(), with the device.
 * @param string                     $page    "cart", "cart-empty", "checkout", "order" or "", from egnitech_one_enqueue_journey_script().
 * @param bool                       $again   Whether the browser opened it again: a reload, Back, or a tab from before.
 */
function egnitech_one_record_page_view( string $visitor, array $arrival, string $page, bool $again = false ): void {
	$latest    = egnitech_one_latest_visit( $visitor );
	$is_active = egnitech_one_is_active_visit( $latest );
	$is_used   = egnitech_one_is_used_click( $visitor, $arrival, $is_active ? $latest : null, $again );
	$visit     = $latest;

	if ( ! $is_active || ( egnitech_one_is_campaign( $arrival ) && ! $is_used ) ) {
		// The order page never starts a visit: people open it again from an email, or come back to it from a payment page.
		if ( 'order' === $page ) {
			return;
		}
		// No other site brought someone who was here before when their browser opened an old page again, or when
		// they come to the cart or checkout: they are back from paying, or from the email about an unpaid order.
		$is_back = $latest && ( $again || in_array( $page, array( 'cart', 'cart-empty', 'checkout' ), true ) ) && ! egnitech_one_is_campaign( $arrival );
		if ( $is_used || $is_back ) {
			$arrival = array_merge( $arrival, array_fill_keys( array( 'medium', 'campaign', 'content', 'term', 'click', 'referrer' ), '' ), array( 'source' => EGNITECH_ONE_SOURCE_DIRECT ) );
		}
		$visit = egnitech_one_start_visit( $visitor, $latest, $arrival );
	}

	$stage = match ( $page ) {
		'cart'     => EGNITECH_ONE_STAGE_CART,
		'checkout' => EGNITECH_ONE_STAGE_CHECKOUT,
		default    => EGNITECH_ONE_STAGE_VISITED,
	};
	egnitech_one_add_step( $visit, array( 'p' => $arrival['landing'] ) + ( EGNITECH_ONE_STAGE_VISITED < $stage ? array( 'm' => $stage ) : array() ), $stage );
}

/**
 * Whether the click that led here was written down before, so that opening the page again is not
 * another one: it was reloaded, or a phone loaded an old tab again days later.
 *
 * @param string                     $visitor The visitor's id.
 * @param array<string, string|bool> $arrival From egnitech_one_read_arrival().
 * @param array<string, string>|null $active  The visit going on now, if any.
 * @param bool                       $again   Whether the browser opened the page again.
 */
function egnitech_one_is_used_click( string $visitor, array $arrival, ?array $active, bool $again ): bool {
	$words = array( 'click' );
	if ( ! $arrival['has_id'] ) {
		// Without a click id, the same words are the same click: within one visit, and on a page opened
		// again. Look for them there too, because the first report may have been lost on a slow phone.
		$words = array( 'source', 'medium', 'campaign', 'content', 'term', 'click' );
		if ( ! $again ) {
			return $active && ! array_diff_assoc( array_intersect_key( $arrival, array_flip( $words ) ), $active );
		}
	}

	global $wpdb;
	$same = array_map( static fn( string $word ): string => $wpdb->prepare( ' AND v.%i = %s', $word, $arrival[ $word ] ), $words );
	return null !== $wpdb->get_var(
		$wpdb->prepare( 'SELECT v.id FROM %i j JOIN %i v ON v.journey_id = j.id WHERE j.visitor = %s', egnitech_one_journey_table( 'journeys' ), egnitech_one_journey_table( 'visits' ), $visitor )
		. implode( '', $same ) . ' LIMIT 1' // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepared above.
	);
}

/**
 * Start a visit: the next one of the open journey, or the first of a new journey once the last one
 * ended in an order.
 *
 * Two tabs opened together arrive at the same moment. The unique keys let only one of them write
 * the visit, and both then use it.
 *
 * @param string                     $visitor The visitor's id.
 * @param array<string, string>|null $latest  From egnitech_one_latest_visit().
 * @param array<string, string|bool> $arrival From egnitech_one_read_arrival(), with the device.
 * @return array{id: string, journey_id: string, number: int}
 */
function egnitech_one_start_visit( string $visitor, ?array $latest, array $arrival ): array {
	global $wpdb;
	$journeys = egnitech_one_journey_table( 'journeys' );
	$visits   = egnitech_one_journey_table( 'visits' );
	$now      = egnitech_one_journey_time( time() );
	$is_next  = $latest && EGNITECH_ONE_STAGE_ORDERED !== (int) $latest['journey_stage'];
	$number   = $is_next ? (int) $latest['number'] + 1 : 1;

	if ( $is_next ) {
		$journey_id = $latest['journey_id'];
	} else {
		$journey = $latest ? (int) $latest['journey_number'] + 1 : 1;
		$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i ( visitor, number, started_at, last_seen ) VALUES ( %s, %d, %s, %s )', $journeys, $visitor, $journey, $now, $now ) );
		$journey_id = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE visitor = %s AND number = %d', $journeys, $visitor, $journey ) );
	}

	$wpdb->query(
		$wpdb->prepare(
			"INSERT IGNORE INTO %i ( journey_id, number, source, medium, campaign, content, term, click, landing, referrer, device, steps, started_at, last_seen )
			VALUES ( %d, %d, %s, %s, %s, %s, %s, %s, %s, %s, %s, '', %s, %s )",
			$visits,
			$journey_id,
			$number,
			$arrival['source'],
			$arrival['medium'],
			$arrival['campaign'],
			$arrival['content'],
			$arrival['term'],
			$arrival['click'],
			$arrival['landing'],
			$arrival['referrer'],
			$arrival['device'],
			$now,
			$now
		)
	);
	$is_new = 1 === $wpdb->rows_affected;
	$visit  = array(
		'id'         => $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE journey_id = %d AND number = %d', $visits, $journey_id, $number ) ),
		'journey_id' => $journey_id,
		'number'     => $number,
	);
	if ( $is_new ) {
		egnitech_one_credit_visit( $visit, $arrival['source'] );
	}
	return $visit;
}

/**
 * Give a visit the credit for a later sale: the first visit gets the "first" credit and the newest
 * one the "final" credit. A direct visit gets either only while nothing better is known, which is
 * also Google Analytics' rule: someone who types the address in has heard of the shop elsewhere.
 *
 * @param array{id: string, journey_id: string, number: int} $visit  From egnitech_one_start_visit().
 * @param string                                             $source Where it came from.
 */
function egnitech_one_credit_visit( array $visit, string $source ): void {
	global $wpdb;
	$journeys  = egnitech_one_journey_table( 'journeys' );
	$is_direct = EGNITECH_ONE_SOURCE_DIRECT === $source;
	$wpdb->query( $wpdb->prepare( "UPDATE %i SET first_source = %s, first_visit = %d WHERE id = %d AND first_source IN ( '', %s )", $journeys, $source, $visit['id'], $visit['journey_id'], $is_direct ? '' : EGNITECH_ONE_SOURCE_DIRECT ) );
	$wpdb->query( $wpdb->prepare( "UPDATE %i SET last_source = %s, last_visit = %d WHERE id = %d AND ( 0 = %d OR last_source IN ( '', %s ) )", $journeys, $source, $visit['id'], $visit['journey_id'], (int) $is_direct, EGNITECH_ONE_SOURCE_DIRECT ) );
}

/**
 * Add a step to a visit and note how far the visitor has come. The step is added inside the
 * database, so two tabs never overwrite each other.
 *
 * @param array<string, mixed>      $visit A visit's id, journey_id and number.
 * @param array<string, string|int> $step  "p" => path opened, and "m" => the stage that page stands for;
 *                                         "c" => put in the cart; "o" => order number. "t" => when, if
 *                                         not now.
 * @param int                       $stage One of the EGNITECH_ONE_STAGE_ constants.
 */
function egnitech_one_add_step( array $visit, array $step, int $stage ): void {
	global $wpdb;
	$when = $step['t'] ?? time();
	$line = wp_json_encode( array( 't' => $when ) + $step, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
	$wpdb->query(
		$wpdb->prepare(
			'UPDATE %i SET steps = IF( LENGTH( steps ) < %d, CONCAT( steps, %s ), steps ), pages = pages + %d, stage = GREATEST( stage, %d ), last_seen = GREATEST( last_seen, %s ) WHERE id = %d',
			egnitech_one_journey_table( 'visits' ),
			EGNITECH_ONE_VISIT_STEPS_LIMIT,
			$line,
			isset( $step['p'] ) ? 1 : 0,
			$stage,
			egnitech_one_journey_time( $when ),
			$visit['id']
		)
	);
	$wpdb->query(
		$wpdb->prepare(
			'UPDATE %i SET visits = GREATEST( visits, %d ), stage = GREATEST( stage, %d ), last_seen = GREATEST( last_seen, %s ) WHERE id = %d',
			egnitech_one_journey_table( 'journeys' ),
			$visit['number'],
			$stage,
			egnitech_one_journey_time( $when ),
			$visit['journey_id']
		)
	);
}

/**
 * A whole journey, visit by visit, as the report and the order show it.
 *
 * @return list<array<string, mixed>>
 */
function egnitech_one_journey_visits( int $journey_id ): array {
	global $wpdb;
	$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE journey_id = %d ORDER BY number', egnitech_one_journey_table( 'visits' ), $journey_id ), ARRAY_A );
	return array_map(
		static fn( array $row ): array => array(
			'started' => strtotime( $row['started_at'] . ' UTC' ),
			'steps'   => array_values( array_filter( array_map( static fn( string $line ): mixed => json_decode( $line, true ), explode( "\n", $row['steps'] ) ) ) ),
		) + array_filter( array_intersect_key( $row, array_flip( array( 'source', 'medium', 'campaign', 'content', 'term', 'click', 'landing', 'referrer', 'device' ) ) ) ),
		$rows
	);
}
