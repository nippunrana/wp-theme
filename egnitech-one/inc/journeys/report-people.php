<?php
declare(strict_types=1);

/**
 * Visitor journeys: the report's list of all journeys, by how far they got.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print every journey of the period, those at one milestone or all, each to open.
 *
 * @param array<string, mixed>  $request From egnitech_one_report_request().
 * @param array<string, string> $filters The filters every link on the page keeps.
 */
function egnitech_one_render_people( array $request, array $filters ): void {
	$counts   = egnitech_one_report_milestones( $request );
	$total    = '' === $request['stage'] ? array_sum( $counts ) : $counts[ $request['stage'] ];
	$journeys = egnitech_one_report_journeys( $request );
	$pages    = paginate_links(
		array(
			'base'      => add_query_arg( 'paged', '%#%', egnitech_one_journeys_url( $filters + array( 'stage' => $request['stage'] ) ) ),
			'format'    => '',
			'total'     => (int) ceil( $total / EGNITECH_ONE_JOURNEYS_PER_PAGE ),
			'current'   => $request['page'],
			'prev_text' => __( 'Newer', 'egnitech-one' ),
			'next_text' => __( 'Older', 'egnitech-one' ),
		)
	);

	egnitech_one_render_milestone_filter( $counts, $request['stage'], $filters );
	egnitech_one_card_start(
		'' === $request['stage'] ? __( 'All journeys', 'egnitech-one' ) : egnitech_one_milestone_name( $request['stage'] ),
		__( 'Each journey stands at the furthest point it reached, and the visitor seen last comes first. Open one to see every visit. Someone who comes back after an order starts a new journey.', 'egnitech-one' )
	);
	if ( ! $journeys ) {
		egnitech_one_render_nothing( __( 'Nobody here in this period.', 'egnitech-one' ) );
	}
	foreach ( $journeys as $journey ) {
		egnitech_one_render_person( $journey );
	}
	if ( $pages ) {
		echo '<nav class="egnitech-pills egnitech-report__pages" aria-label="' . esc_attr__( 'Pages', 'egnitech-one' ) . '">' . wp_kses_post( $pages ) . '</nav>';
	}
	egnitech_one_card_end();
}

/**
 * A milestone in words.
 *
 * @param int|string $milestone A stage, or the status of an order that is no sale.
 */
function egnitech_one_milestone_name( int|string $milestone ): string {
	return egnitech_one_stage_names()[ $milestone ] ?? ucfirst( wc_get_order_status_name( (string) $milestone ) );
}

/**
 * Print the milestones: how many journeys stand at each, and a link to see those alone.
 *
 * @param array<int|string, int> $counts  From egnitech_one_report_milestones().
 * @param string                 $chosen  The milestone shown, or an empty string for all.
 * @param array<string, string>  $filters The filters every link on the page keeps.
 */
function egnitech_one_render_milestone_filter( array $counts, string $chosen, array $filters ): void {
	$notes = array(
		EGNITECH_ONE_STAGE_VISITED  => __( 'Nothing in the cart', 'egnitech-one' ),
		EGNITECH_ONE_STAGE_CART     => __( 'Did not go to checkout', 'egnitech-one' ),
		EGNITECH_ONE_STAGE_CHECKOUT => __( 'Closest to buying', 'egnitech-one' ),
		EGNITECH_ONE_STAGE_ORDERED  => __( 'Counted as sales', 'egnitech-one' ),
	);
	$tiles = array( '' => array( __( 'All', 'egnitech-one' ), array_sum( $counts ), __( 'In this period', 'egnitech-one' ) ) );
	foreach ( $counts as $milestone => $count ) {
		$tiles[ $milestone ] = array( egnitech_one_milestone_name( $milestone ), $count, $notes[ $milestone ] ?? __( 'Not counted as sales', 'egnitech-one' ) );
	}
	?>
	<nav aria-label="<?php esc_attr_e( 'How far they got', 'egnitech-one' ); ?>">
		<ul class="egnitech-tiles egnitech-tiles--milestones">
			<?php foreach ( $tiles as $milestone => list( $name, $count, $note ) ) : ?>
				<li>
					<a class="egnitech-tile" href="<?php echo esc_url( egnitech_one_journeys_url( $filters + array( 'stage' => (string) $milestone ) ) ); ?>"<?php echo (string) $milestone === $chosen ? ' aria-current="true"' : ''; ?>>
						<span class="egnitech-tile__name"><?php echo esc_html( $name ); ?></span>
						<span class="egnitech-tile__value"><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
						<span class="egnitech-tile__note"><?php echo esc_html( $note ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<?php
}

/**
 * Print one person's journey, closed.
 *
 * @param array<string, string> $journey A row of the journeys table.
 */
function egnitech_one_render_person( array $journey ): void {
	$visits = egnitech_one_journey_visits( (int) $journey['id'] );
	$stage  = (int) $journey['stage'];
	$order  = $journey['order_id'] ? wc_get_order( (int) $journey['order_id'] ) : false;
	$name   = $order ? trim( $order->get_formatted_billing_full_name() ) : '';
	/* translators: %s: the first characters of the visitor's id. */
	$name = '' !== $name ? $name : sprintf( __( 'Visitor %s', 'egnitech-one' ), substr( $journey['visitor'], 0, 6 ) );
	$tag  = $stage;
	$look = '';
	if ( EGNITECH_ONE_STAGE_ORDERED === $stage ) {
		$is_sale = ! in_array( $journey['order_status'], egnitech_one_unsold_statuses(), true );
		$tag     = $is_sale ? $stage : $journey['order_status'];
		$look    = $is_sale ? 'on' : 'warn';
	}
	?>
	<details class="egnitech-person">
		<summary>
			<?php echo egnitech_one_options_icon( 'open' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>
			<span class="egnitech-person__name">
				<?php echo esc_html( $name ); ?>
				<?php if ( (int) $journey['number'] > 1 ) : ?>
					<span class="egnitech-tag"><?php esc_html_e( 'Bought before', 'egnitech-one' ); ?></span>
				<?php endif; ?>
			</span>
			<span class="egnitech-person__path"><?php egnitech_one_render_source_path( egnitech_one_source_path( array_column( $visits, 'source' ) ) ); ?></span>
			<span class="egnitech-person__stage">
				<span class="egnitech-tag<?php echo $look ? ' egnitech-tag--' . esc_attr( $look ) : ''; ?>"><?php echo esc_html( egnitech_one_milestone_name( $tag ) ); ?></span>
				<span class="egnitech-meter<?php echo $look ? ' egnitech-meter--' . esc_attr( $look ) : ''; ?>" aria-hidden="true"><?php echo str_repeat( '<i class="is-done"></i>', $stage ) . str_repeat( '<i></i>', EGNITECH_ONE_STAGE_ORDERED - $stage ); ?></span>
			</span>
			<span class="egnitech-person__facts">
				<?php
				/* translators: %s: number of visits. */
				echo esc_html( sprintf( _n( '%s visit', '%s visits', (int) $journey['visits'], 'egnitech-one' ), number_format_i18n( (int) $journey['visits'] ) ) );
				/* translators: %s: a length of time, like "2 hours". */
				echo ' · ' . esc_html( sprintf( __( '%s ago', 'egnitech-one' ), human_time_diff( strtotime( $journey['last_seen'] . ' UTC' ) ) ) );
				?>
			</span>
		</summary>
		<div class="egnitech-person__journey">
			<?php if ( $order ) : ?>
				<p>
					<a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>"><?php /* translators: %s: order number. */ echo esc_html( sprintf( __( 'Order %s', 'egnitech-one' ), $order->get_order_number() ) ); ?></a>
					· <?php echo wp_kses_post( wc_price( $journey['order_total'] ) ); ?>
					· <?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?>
				</p>
			<?php endif; ?>
			<?php
			egnitech_one_render_milestones( $visits, $stage, $journey['order_status'], $journey['order_changed_at'] );
			egnitech_one_render_journey( $visits );
			?>
		</div>
	</details>
	<?php
}
