<?php
declare(strict_types=1);

/**
 * Visitor journeys: a journey drawn visit by visit, on the report and on the order's own screen.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A device as people read it.
 */
function egnitech_one_device_name( string $device ): string {
	return match ( $device ) {
		'Mobile'  => __( 'Mobile', 'egnitech-one' ),
		'Tablet'  => __( 'Tablet', 'egnitech-one' ),
		'Desktop' => __( 'Desktop', 'egnitech-one' ),
		default   => $device,
	};
}

/**
 * Print a page's path as a link to it. The path starts at the domain, not at the site's folder.
 */
function egnitech_one_render_page_link( string $path ): void {
	$home   = wp_parse_url( home_url() );
	$origin = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
	printf( '<a href="%1$s" target="_blank">%2$s</a>', esc_url( $origin . $path ), esc_html( $path ) );
}

/**
 * Print sources with arrows between them.
 *
 * @param list<string> $path From egnitech_one_source_path().
 */
function egnitech_one_render_source_path( array $path ): void {
	$names = array_map( static fn( string $source ): string => '<span>' . esc_html( egnitech_one_source_name( $source ) ) . '</span>', $path );
	/* translators: Stands between two sources in a row, for people who listen to the page. */
	$arrow = ' <span class="egnitech-path__arrow" aria-hidden="true">→</span><span class="screen-reader-text">' . esc_html__( 'then', 'egnitech-one' ) . '</span> ';
	echo '<span class="egnitech-path">' . implode( $arrow, $names ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
}

/**
 * When a journey first came to each stage, and in a visit from where. A stage that nobody wrote down
 * is missing: the checkout of a one-click checkout service, for example.
 *
 * @param list<array<string, mixed>> $visits From egnitech_one_journey_visits(), or the order's copy of it.
 * @return array<int, array{at: int, source: string}> Stage => moment and source.
 */
function egnitech_one_reached_stages( array $visits ): array {
	$reached = array();
	foreach ( $visits as $visit ) {
		$source                                 = $visit['source'] ?? '';
		$reached[ EGNITECH_ONE_STAGE_VISITED ] ??= array(
			'at'     => $visit['started'],
			'source' => $source,
		);
		foreach ( $visit['steps'] as $step ) {
			$stage               = $step['m'] ?? ( isset( $step['o'] ) ? EGNITECH_ONE_STAGE_ORDERED : ( isset( $step['c'] ) ? EGNITECH_ONE_STAGE_CART : EGNITECH_ONE_STAGE_VISITED ) );
			$reached[ $stage ] ??= array(
				'at'     => $step['t'],
				'source' => $source,
			);
		}
	}
	return $reached;
}

/**
 * Print a journey's milestones in a row: first visit, cart, checkout, order, and what became of the
 * order once it was no longer waiting to be sent.
 *
 * @param list<array<string, mixed>> $visits     From egnitech_one_journey_visits(), or the order's copy of it.
 * @param int                        $stage      The furthest stage it came to.
 * @param string                     $status     The order's status, if there is an order.
 * @param string|null                $changed_at When the order got that status (UTC), if known.
 */
function egnitech_one_render_milestones( array $visits, int $stage, string $status, ?string $changed_at ): void {
	$when    = get_option( 'date_format' ) . ', ' . get_option( 'time_format' );
	$reached = egnitech_one_reached_stages( $visits );
	$items   = array();
	foreach ( array( EGNITECH_ONE_STAGE_VISITED => __( 'First visit', 'egnitech-one' ) ) + egnitech_one_stage_names() as $key => $name ) {
		$items[] = array(
			'name'   => $name,
			'look'   => $key <= $stage ? 'is-done' : '',
			'at'     => $key <= $stage ? $reached[ $key ]['at'] ?? null : null,
			'source' => $key <= $stage ? $reached[ $key ]['source'] ?? '' : '',
		);
	}
	if ( EGNITECH_ONE_STAGE_ORDERED === $stage && ! in_array( $status, array( 'processing', 'on-hold' ), true ) ) {
		$items[] = array(
			'name'   => egnitech_one_milestone_name( $status ),
			'look'   => in_array( $status, egnitech_one_unsold_statuses(), true ) ? 'is-done is-lost' : 'is-done',
			'at'     => $changed_at ? strtotime( $changed_at . ' UTC' ) : null,
			'source' => '',
		);
	}
	?>
	<ol class="egnitech-milestones">
		<?php foreach ( $items as $item ) : ?>
			<li class="<?php echo esc_attr( $item['look'] ); ?>">
				<b><?php echo esc_html( $item['name'] ); ?></b>
				<?php if ( $item['at'] ) : ?>
					<time><?php echo esc_html( wp_date( $when, $item['at'] ) ); ?></time>
				<?php else : ?>
					<span><?php echo '' === $item['look'] ? esc_html__( 'Not yet', 'egnitech-one' ) : esc_html__( 'Time not recorded', 'egnitech-one' ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $item['source'] ) : ?>
					<span><?php echo esc_html( egnitech_one_source_name( $item['source'] ) ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
	<?php
}

/**
 * Print a journey, visit by visit.
 *
 * @param list<array<string, mixed>> $visits From egnitech_one_journey_visits(), or the order's copy of it.
 */
function egnitech_one_render_journey( array $visits ): void {
	$details = array(
		'campaign' => __( 'Campaign', 'egnitech-one' ),
		'content'  => __( 'Ad', 'egnitech-one' ),
		'term'     => __( 'Site, audience or keyword', 'egnitech-one' ),
		'referrer' => __( 'Came from', 'egnitech-one' ),
	);
	$when    = get_option( 'date_format' ) . ', ' . get_option( 'time_format' );
	$named   = array(); // Stages already named: a milestone is where it was first reached.
	?>
	<ol class="egnitech-journey">
		<?php foreach ( $visits as $visit ) : ?>
			<li>
				<p class="egnitech-journey__source">
					<strong><?php echo esc_html( egnitech_one_source_name( $visit['source'] ?? '' ) ); ?></strong>
					<span><?php echo esc_html( wp_date( $when, $visit['started'] ) . ' · ' . egnitech_one_device_name( $visit['device'] ?? '' ) ); ?></span>
				</p>
				<?php if ( array_intersect_key( $details, $visit ) ) : ?>
					<dl class="egnitech-journey__ad">
						<?php foreach ( array_intersect_key( $details, $visit ) as $key => $name ) : ?>
							<div><dt><?php echo esc_html( $name ); ?></dt><dd><?php echo esc_html( $visit[ $key ] ); ?></dd></div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>
				<ul class="egnitech-journey__steps">
					<?php
					$last = null;
					foreach ( $visit['steps'] as $step ) {
						// The same page twice in a row is a reload.
						if ( isset( $step['p'] ) && $step['p'] === $last ) {
							continue;
						}
						$last = $step['p'] ?? null;
						echo '<li><time>' . esc_html( wp_date( get_option( 'time_format' ), $step['t'] ) ) . '</time> ';
						if ( isset( $step['p'] ) ) {
							egnitech_one_render_page_link( $step['p'] );
							if ( isset( $step['m'] ) && ! in_array( $step['m'], $named, true ) ) {
								echo ' <b>' . esc_html( egnitech_one_milestone_name( $step['m'] ) ) . '</b>';
								$named[] = $step['m'];
							}
						} elseif ( isset( $step['c'] ) ) {
							/* translators: %s: a product and how many. */
							echo '<b>' . esc_html( sprintf( __( 'Added to cart: %s', 'egnitech-one' ), $step['c'] ) ) . '</b>';
							$named[] = EGNITECH_ONE_STAGE_CART;
						} else {
							/* translators: %s: order number. */
							echo '<b class="is-order">' . esc_html( sprintf( __( 'Order %s', 'egnitech-one' ), $step['o'] ) ) . '</b>';
						}
						echo '</li>';
					}
					?>
				</ul>
			</li>
		<?php endforeach; ?>
	</ol>
	<?php
}

/**
 * Add the journey to the order's screen in wp-admin, when the order has one.
 *
 * @param string $screen The screen's id.
 * @param mixed  $order  The order, or its post where orders are still posts.
 */
function egnitech_one_add_journey_box( string $screen, mixed $order ): void {
	if ( ! function_exists( 'wc_get_page_screen_id' ) || wc_get_page_screen_id( 'shop-order' ) !== $screen ) {
		return;
	}
	$order = $order instanceof WP_Post ? wc_get_order( $order->ID ) : $order;
	$copy  = $order instanceof WC_Order ? json_decode( (string) $order->get_meta( EGNITECH_ONE_JOURNEY_META ), true ) : null;
	if ( ! is_array( $copy ) ) {
		return;
	}

	$file = 'assets/css/admin-journey-view.css';
	wp_enqueue_style( 'egnitech-one-admin-journey-view', get_theme_file_uri( $file ), array(), egnitech_one_asset_version( get_theme_file_path( $file ) ) );
	add_meta_box(
		'egnitech-one-journey',
		__( 'Visitor journey', 'egnitech-one' ),
		static fn() => egnitech_one_render_journey_box( $order, $copy ),
		$screen,
		'normal'
	);
}
add_action( 'add_meta_boxes', 'egnitech_one_add_journey_box', 10, 2 );

/**
 * Print the journey box. The order has its copy of the journey for good, while the time of its last
 * change of status goes with the daily clean-up.
 *
 * @param WC_Order                                                                $order The order.
 * @param array{first: string, final: string, visits: list<array<string, mixed>>} $copy  Its copy of the journey.
 */
function egnitech_one_render_journey_box( WC_Order $order, array $copy ): void {
	$journey = egnitech_one_has_journey_tables() ? egnitech_one_journey_of_order( $order->get_id() ) : null;
	$facts   = array(
		__( 'First source', 'egnitech-one' ) => egnitech_one_source_name( $copy['first'] ),
		__( 'Final source', 'egnitech-one' ) => egnitech_one_source_name( $copy['final'] ),
		__( 'Visits', 'egnitech-one' )       => number_format_i18n( count( $copy['visits'] ) ),
	);
	echo '<dl class="egnitech-journey__facts">';
	foreach ( $facts as $name => $value ) {
		echo '<div><dt>' . esc_html( $name ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
	}
	echo '</dl>';
	egnitech_one_render_milestones( $copy['visits'], EGNITECH_ONE_STAGE_ORDERED, $order->get_status(), $journey['order_changed_at'] ?? null );
	egnitech_one_render_journey( $copy['visits'] );
}
