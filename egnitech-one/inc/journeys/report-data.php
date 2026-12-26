<?php
declare(strict_types=1);

/**
 * Visitor journeys: the report's questions to the database.
 *
 * Visits count on the day of the visit and sales on the day of the order, so a sale may show in a
 * period without its visits. Days are the site's own, while the tables hold UTC.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** People on one page of the list. */
const EGNITECH_ONE_JOURNEYS_PER_PAGE = 25;

/** Rows in the results table, biggest earners first. */
const EGNITECH_ONE_BREAKDOWN_ROWS = 100;

/** What an order can turn into that was placed and then came to nothing. */
const EGNITECH_ONE_LOST_STATUSES = array( 'cancelled', 'refunded', EGNITECH_ONE_RTO_STATUS );

/**
 * What the results can be grouped by: the column in the visits table => its name.
 *
 * @return array<string, string>
 */
function egnitech_one_report_groups(): array {
	return array(
		'source'   => __( 'Source', 'egnitech-one' ),
		'landing'  => __( 'Landing page', 'egnitech-one' ),
		'campaign' => __( 'Campaign', 'egnitech-one' ),
		'content'  => __( 'Ad', 'egnitech-one' ),
		'term'     => __( 'Site, audience or keyword', 'egnitech-one' ),
		'device'   => __( 'Device', 'egnitech-one' ),
	);
}

/**
 * How far a visitor has come, in words.
 *
 * @return array<int, string>
 */
function egnitech_one_stage_names(): array {
	return array(
		EGNITECH_ONE_STAGE_VISITED  => __( 'Looked around', 'egnitech-one' ),
		EGNITECH_ONE_STAGE_CART     => __( 'Added to cart', 'egnitech-one' ),
		EGNITECH_ONE_STAGE_CHECKOUT => __( 'Reached checkout', 'egnitech-one' ),
		EGNITECH_ONE_STAGE_ORDERED  => __( 'Ordered', 'egnitech-one' ),
	);
}

/**
 * What the page is asked to show: the last 30 days, grouped by source, unless the address says
 * otherwise. It goes back no further than journeys are kept, because older figures would be too low.
 * "stage" is a key of egnitech_one_report_milestones(), or empty for all.
 *
 * @return array{view: string, from: DateTimeImmutable, to: DateTimeImmutable, start: string, end: string, source: string, by: string, stage: string, page: int}
 */
function egnitech_one_report_request(): array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- it only reads.
	$given = static fn( string $key ): string => is_string( $_GET[ $key ] ?? null ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	// phpcs:enable
	$day  = static fn( string $key ): DateTimeImmutable|false => DateTimeImmutable::createFromFormat( '!Y-m-d', $given( $key ), wp_timezone() );
	$to   = max( egnitech_one_oldest_report_day(), $day( 'to' ) ?: current_datetime()->setTime( 0, 0 ) );
	$from = max( egnitech_one_oldest_report_day(), $day( 'from' ) ?: $to->modify( '-29 days' ) );
	if ( $from > $to ) {
		list( $from, $to ) = array( $to, $from );
	}

	return array(
		'view'   => 'people' === $given( 'view' ) ? 'people' : 'results',
		'from'   => $from,
		'to'     => $to,
		'start'  => egnitech_one_journey_time( $from->getTimestamp() ),
		'end'    => egnitech_one_journey_time( $to->modify( '+1 day' )->getTimestamp() ),
		'source' => $given( 'source' ),
		'by'     => array_key_exists( $given( 'by' ), egnitech_one_report_groups() ) ? $given( 'by' ) : 'source',
		'stage'  => in_array( $given( 'stage' ), array( ...array_map( 'strval', array_keys( egnitech_one_stage_names() ) ), ...egnitech_one_unsold_statuses() ), true ) ? $given( 'stage' ) : '',
		'page'   => max( 1, absint( $given( 'paged' ) ) ),
	);
}

/**
 * The first day whose journeys are all still there (egnitech_one_delete_old_journeys()).
 */
function egnitech_one_oldest_report_day(): DateTimeImmutable {
	return current_datetime()->setTime( 0, 0 )->modify( '-' . ( EGNITECH_ONE_JOURNEY_DAYS - 1 ) . ' days' );
}

/**
 * Order statuses that are no sale: WooCommerce's own setting (Analytics > Settings), and a refunded
 * or returned order never is one.
 *
 * @return list<string>
 */
function egnitech_one_unsold_statuses(): array {
	return array_values(
		array_unique(
			array_merge(
				array_filter( (array) get_option( 'woocommerce_excluded_report_order_statuses', array( 'pending', 'cancelled', 'failed' ) ), static fn( mixed $status ): bool => is_string( $status ) && '' !== $status ),
				array( EGNITECH_ONE_RTO_STATUS, 'refunded', 'trash', 'auto-draft', 'draft', 'checkout-draft' )
			)
		)
	);
}

/**
 * The part of a query that keeps only orders in, or not in, some statuses.
 *
 * @param array<int, string> $statuses The statuses, at least one.
 */
function egnitech_one_order_status_sql( array $statuses, bool $is_in = true ): string {
	global $wpdb;
	return $wpdb->prepare(
		'j.order_status ' . ( $is_in ? 'IN' : 'NOT IN' ) . ' ( ' . implode( ', ', array_fill( 0, count( $statuses ), '%s' ) ) . ' )', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- one %s for each status.
		...$statuses
	);
}

/**
 * The part of a query that keeps only journeys that ended in an order placed within the period: those
 * that are a sale, or those that were lost again.
 *
 * @param array<string, mixed> $request From egnitech_one_report_request().
 */
function egnitech_one_ordered_sql( array $request, bool $is_lost = false ): string {
	global $wpdb;
	return $wpdb->prepare( 'j.ordered_at >= %s AND j.ordered_at < %s AND ', $request['start'], $request['end'] )
		. ( $is_lost ? egnitech_one_order_status_sql( array_intersect( EGNITECH_ONE_LOST_STATUSES, egnitech_one_unsold_statuses() ) ) : egnitech_one_order_status_sql( egnitech_one_unsold_statuses(), false ) );
}

/**
 * The sources seen in the period, for the filter.
 *
 * @param array<string, mixed> $request From egnitech_one_report_request().
 * @return list<string>
 */
function egnitech_one_report_sources( array $request ): array {
	global $wpdb;
	return $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT source FROM %i WHERE started_at >= %s AND started_at < %s ORDER BY source LIMIT 500', egnitech_one_journey_table( 'visits' ), $request['start'], $request['end'] ) );
}

/**
 * The headline figures. People are counted once, however often they came.
 *
 * @param array<string, mixed> $request From egnitech_one_report_request().
 * @return array{visits: int, people: int, carts: int, checkouts: int, sales: int, revenue: float, lost: int}
 */
function egnitech_one_report_totals( array $request ): array {
	global $wpdb;
	$journeys = egnitech_one_journey_table( 'journeys' );
	$visits   = $wpdb->get_row(
		$wpdb->prepare(
			'SELECT COUNT(*) AS visits, COUNT( DISTINCT j.visitor ) AS people, COUNT( DISTINCT CASE WHEN v.stage >= %d THEN j.visitor END ) AS carts, COUNT( DISTINCT CASE WHEN v.stage >= %d THEN j.visitor END ) AS checkouts
			FROM %i v JOIN %i j ON j.id = v.journey_id WHERE v.started_at >= %s AND v.started_at < %s',
			EGNITECH_ONE_STAGE_CART,
			EGNITECH_ONE_STAGE_CHECKOUT,
			egnitech_one_journey_table( 'visits' ),
			$journeys,
			$request['start'],
			$request['end']
		) . ( '' === $request['source'] ? '' : $wpdb->prepare( ' AND v.source = %s', $request['source'] ) ),
		ARRAY_A
	);
	$orders   = $wpdb->prepare( 'SELECT COUNT(*) AS orders, COALESCE( SUM( j.order_total ), 0 ) AS revenue FROM %i j WHERE ', $journeys );
	$source   = '' === $request['source'] ? '' : $wpdb->prepare( ' AND j.last_source = %s', $request['source'] );
	$sales    = $wpdb->get_row( $orders . egnitech_one_ordered_sql( $request ) . $source, ARRAY_A );
	$lost     = $wpdb->get_row( $orders . egnitech_one_ordered_sql( $request, true ) . $source, ARRAY_A );
	return array_map( 'intval', (array) $visits ) + array(
		'sales'   => (int) ( $sales['orders'] ?? 0 ),
		'revenue' => (float) ( $sales['revenue'] ?? 0 ),
		'lost'    => (int) ( $lost['orders'] ?? 0 ),
	);
}

/**
 * Visits and sales for each source, landing page, campaign and so on.
 *
 * One query for all, so that the database alone decides which names are the same. "sales" went to
 * the final source, "began" to the first one, and "helped" counts every sale it had a part in.
 * "lost" are the orders the final source would have had, but for a cancellation or a return.
 *
 * @param array<string, mixed> $request From egnitech_one_report_request().
 * @return list<array{label: string, origin: string, visits: string, carts: string, checkouts: string, sales: string, revenue: string, began: string, helped: string, lost: string}>
 */
function egnitech_one_report_breakdown( array $request ): array {
	global $wpdb;
	$visits   = egnitech_one_journey_table( 'visits' );
	$journeys = egnitech_one_journey_table( 'journeys' );
	$is_ad    = in_array( $request['by'], array( 'campaign', 'content', 'term' ), true );
	$sold     = egnitech_one_ordered_sql( $request );

	// A campaign belongs to a platform, so two platforms may use the same name.
	$names = $wpdb->prepare( 'v.%i AS label, ', $request['by'] ) . ( $is_ad ? 'v.source' : "''" ) . ' AS origin';
	$group = $wpdb->prepare( 'GROUP BY v.%i', $request['by'] ) . ( $is_ad ? ', v.source' : '' );
	$where = '' === $request['source'] ? '' : $wpdb->prepare( ' AND v.source = %s', $request['source'] );
	if ( $is_ad ) {
		// Every visit from an ad, also one without any names: the owner's own parameter tells only the platform.
		$platforms = array_column( egnitech_one_ad_platforms(), 'name' );
		$where    .= $wpdb->prepare( " AND ( v.campaign <> '' OR v.medium <> '' OR v.click <> '' OR v.source IN ( " . implode( ', ', array_fill( 0, count( $platforms ), '%s' ) ) . ' ) )', ...$platforms ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- one %s for each platform.
	}

	$parts = array(
		$wpdb->prepare( "SELECT {$names}, COUNT(*) AS visits, SUM( v.stage >= %d ) AS carts, SUM( v.stage >= %d ) AS checkouts, 0 AS sales, 0 AS revenue, 0 AS began, 0 AS helped, 0 AS lost FROM %i v WHERE v.started_at >= %s AND v.started_at < %s", EGNITECH_ONE_STAGE_CART, EGNITECH_ONE_STAGE_CHECKOUT, $visits, $request['start'], $request['end'] ),
		$wpdb->prepare( "SELECT {$names}, 0, 0, 0, COUNT(*), SUM( j.order_total ), 0, 0, 0 FROM %i j JOIN %i v ON v.id = j.last_visit WHERE ", $journeys, $visits ) . $sold,
		$wpdb->prepare( "SELECT {$names}, 0, 0, 0, 0, 0, COUNT(*), 0, 0 FROM %i j JOIN %i v ON v.id = j.first_visit WHERE ", $journeys, $visits ) . $sold,
		$wpdb->prepare( "SELECT {$names}, 0, 0, 0, 0, 0, 0, COUNT( DISTINCT j.id ), 0 FROM %i j JOIN %i v ON v.journey_id = j.id WHERE ", $journeys, $visits ) . $sold,
		$wpdb->prepare( "SELECT {$names}, 0, 0, 0, 0, 0, 0, 0, COUNT(*) FROM %i j JOIN %i v ON v.id = j.last_visit WHERE ", $journeys, $visits ) . egnitech_one_ordered_sql( $request, true ),
	);
	$union = implode( ' UNION ALL ', array_map( static fn( string $part ): string => "{$part}{$where} {$group}", $parts ) );

	return (array) $wpdb->get_results(
		"SELECT label, origin, SUM( visits ) AS visits, SUM( carts ) AS carts, SUM( checkouts ) AS checkouts, SUM( sales ) AS sales, SUM( revenue ) AS revenue, SUM( began ) AS began, SUM( helped ) AS helped, SUM( lost ) AS lost
		FROM ( {$union} ) AS parts GROUP BY label, origin ORDER BY revenue DESC, visits DESC LIMIT " . EGNITECH_ONE_BREAKDOWN_ROWS, // phpcs:ignore WordPress.DB.PreparedSQL -- every value above went through prepare().
		ARRAY_A
	);
}

/**
 * The ways people came before they bought: the sources in order, once each when repeated in a row.
 *
 * @param array<string, mixed> $request From egnitech_one_report_request().
 * @return list<array{path: list<string>, sales: int, revenue: float, visits: int, days: float}> The commonest 20.
 */
function egnitech_one_report_paths( array $request ): array {
	global $wpdb;
	$journeys = egnitech_one_journey_table( 'journeys' );
	$visits   = egnitech_one_journey_table( 'visits' );
	$rows     = (array) $wpdb->get_results(
		$wpdb->prepare( 'SELECT j.id, j.order_total, j.visits, j.started_at, j.ordered_at, v.source FROM %i j JOIN %i v ON v.journey_id = j.id WHERE ', $journeys, $visits )
		. egnitech_one_ordered_sql( $request )
		. ( '' === $request['source'] ? '' : $wpdb->prepare( ' AND EXISTS ( SELECT 1 FROM %i w WHERE w.journey_id = j.id AND w.source = %s )', $visits, $request['source'] ) )
		. ' ORDER BY j.id, v.number',
		ARRAY_A
	);

	$sold = array();
	foreach ( $rows as $row ) {
		$sold[ $row['id'] ]         ??= $row + array( 'path' => array() );
		$sold[ $row['id'] ]['path'][] = $row['source'];
	}

	$paths = array();
	foreach ( $sold as $journey ) {
		$path          = egnitech_one_source_path( $journey['path'] );
		$key           = implode( "\n", $path );
		$paths[ $key ] ??= array(
			'path'    => $path,
			'sales'   => 0,
			'revenue' => 0.0,
			'visits'  => 0,
			'days'    => 0.0,
		);
		++$paths[ $key ]['sales'];
		$paths[ $key ]['revenue'] += (float) $journey['order_total'];
		$paths[ $key ]['visits']  += (int) $journey['visits'];
		$paths[ $key ]['days']    += max( 0, strtotime( $journey['ordered_at'] ) - strtotime( $journey['started_at'] ) ) / DAY_IN_SECONDS;
	}
	usort( $paths, static fn( array $a, array $b ): int => array( $b['sales'], $b['revenue'] ) <=> array( $a['sales'], $a['revenue'] ) );
	return array_slice( $paths, 0, 20 );
}

/**
 * Sources in the order they came, without repeats in a row: three Taboola ads and then Facebook are
 * "Taboola, Facebook".
 *
 * @param list<string> $sources The source of each visit.
 * @return list<string>
 */
function egnitech_one_source_path( array $sources ): array {
	$path = array();
	foreach ( $sources as $source ) {
		if ( end( $path ) !== $source ) {
			$path[] = $source;
		}
	}
	return $path;
}

/**
 * The part of a query that keeps only journeys with a visit in the period, as the headline figures
 * count them. Someone who bought and came back has a journey for each.
 *
 * @param array<string, mixed> $request From egnitech_one_report_request().
 */
function egnitech_one_seen_sql( array $request ): string {
	global $wpdb;
	return $wpdb->prepare( 'FROM %i j WHERE j.id IN ( SELECT v.journey_id FROM %i v WHERE v.started_at >= %s AND v.started_at < %s', egnitech_one_journey_table( 'journeys' ), egnitech_one_journey_table( 'visits' ), $request['start'], $request['end'] )
		. ( '' === $request['source'] ? '' : $wpdb->prepare( ' AND v.source = %s', $request['source'] ) ) . ' )';
}

/**
 * How many journeys stand at each milestone: the furthest stage they reached, or, for an order that
 * is no sale, its status.
 *
 * @param array<string, mixed> $request From egnitech_one_report_request().
 * @return array<int|string, int> Stage or order status => journeys. All stages, the statuses that occur, and the chosen one.
 */
function egnitech_one_report_milestones( array $request ): array {
	global $wpdb;
	$counts = array_fill_keys( array_merge( array_keys( egnitech_one_stage_names() ), egnitech_one_unsold_statuses() ), 0 );
	$rows   = (array) $wpdb->get_results( 'SELECT j.stage, j.order_status, COUNT(*) AS journeys ' . egnitech_one_seen_sql( $request ) . ' GROUP BY j.stage, j.order_status', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL -- went through prepare() there.
	foreach ( $rows as $row ) {
		$is_unsold = EGNITECH_ONE_STAGE_ORDERED === (int) $row['stage'] && in_array( $row['order_status'], egnitech_one_unsold_statuses(), true );
		$counts[ $is_unsold ? $row['order_status'] : (int) $row['stage'] ] += (int) $row['journeys'];
	}
	return array_filter( $counts, static fn( int $count, int|string $key ): bool => $count > 0 || is_int( $key ) || $request['stage'] === $key, ARRAY_FILTER_USE_BOTH );
}

/**
 * One page of the journeys at the chosen milestone, those seen last first.
 *
 * @param array<string, mixed> $request From egnitech_one_report_request().
 * @return list<array<string, string>> Rows of the journeys table.
 */
function egnitech_one_report_journeys( array $request ): array {
	global $wpdb;
	$stage = $request['stage'];
	$where = '';
	if ( '' !== $stage ) {
		$where = $wpdb->prepare( ' AND j.stage = %d', ctype_digit( $stage ) ? $stage : EGNITECH_ONE_STAGE_ORDERED );
		if ( ! ctype_digit( $stage ) ) {
			$where .= ' AND ' . egnitech_one_order_status_sql( array( $stage ) );
		} elseif ( EGNITECH_ONE_STAGE_ORDERED === (int) $stage ) {
			$where .= ' AND ' . egnitech_one_order_status_sql( egnitech_one_unsold_statuses(), false );
		}
	}
	return (array) $wpdb->get_results( 'SELECT j.* ' . egnitech_one_seen_sql( $request ) . $where . $wpdb->prepare( ' ORDER BY j.last_seen DESC, j.id DESC LIMIT %d OFFSET %d', EGNITECH_ONE_JOURNEYS_PER_PAGE, ( $request['page'] - 1 ) * EGNITECH_ONE_JOURNEYS_PER_PAGE ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL -- every value went through prepare().
}
