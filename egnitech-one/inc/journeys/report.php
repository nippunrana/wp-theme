<?php
declare(strict_types=1);

/**
 * Visitor journeys: the report's own page in wp-admin, with the results. The list of all journeys is
 * in inc/journeys/report-people.php.
 *
 * It works without a script: every filter is part of the page's address. The figures come from
 * inc/journeys/report-data.php.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const EGNITECH_ONE_JOURNEYS_PAGE = 'egnitech-one-journeys';

/**
 * The report's address, with these filters.
 *
 * @param array<string, string|int> $filters Name => value; empty ones are left out.
 */
function egnitech_one_journeys_url( array $filters = array() ): string {
	$filters = array_filter( $filters, static fn( string|int $value ): bool => '' !== $value && 0 !== $value );
	return add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $filters ) ), admin_url( 'admin.php?page=' . EGNITECH_ONE_JOURNEYS_PAGE ) );
}

/**
 * Add the page to the admin menu, inside Theme Options, while journeys are recorded.
 */
function egnitech_one_add_journeys_page(): void {
	if ( ! egnitech_one_journeys_are_ready() ) {
		return;
	}
	$title = __( 'Visitor journeys', 'egnitech-one' );
	$hook  = add_submenu_page( EGNITECH_ONE_OPTIONS_SLUG, $title, $title, 'manage_options', EGNITECH_ONE_JOURNEYS_PAGE, 'egnitech_one_journeys_page_html' );
	if ( $hook ) { // Not for somebody who may not open it.
		add_action( "admin_print_styles-$hook", 'egnitech_one_print_journeys_page_styles' );
	}
}
add_action( 'admin_menu', 'egnitech_one_add_journeys_page', 12 ); // After Order emails.

/**
 * Load the page's styles: those of Theme Options and its own.
 */
function egnitech_one_print_journeys_page_styles(): void {
	foreach ( array( 'admin-options', 'admin-options-fields', 'admin-options-features', 'admin-journeys', 'admin-journey-view' ) as $name ) {
		$file = "assets/css/{$name}.css";
		wp_enqueue_style( "egnitech-one-{$name}", get_theme_file_uri( $file ), array(), egnitech_one_asset_version( get_theme_file_path( $file ) ) );
	}
}

/**
 * A share as a percentage, or a dash when there is nothing to take it of.
 */
function egnitech_one_share( float $part, float $whole ): string {
	return $whole > 0 ? number_format_i18n( $part / $whole * 100, 1 ) . '%' : '–';
}

/**
 * Money for each of a number of things, or a dash when there are none. Two decimals whatever the
 * shop's own setting: a visit is worth a few rupees and its click costs a few.
 */
function egnitech_one_money_each( float $money, int $count ): string {
	return $count > 0 ? wp_kses_post( wc_price( $money / $count, array( 'decimals' => 2 ) ) ) : '–';
}

/**
 * Print the page.
 */
function egnitech_one_journeys_page_html(): void {
	// A backup can bring the site back without the tables, while their version is still noted.
	egnitech_one_prepare_journey_tables();

	$request = egnitech_one_report_request();
	$filters = array(
		'view'   => 'people' === $request['view'] ? 'people' : '',
		'from'   => $request['from']->format( 'Y-m-d' ),
		'to'     => $request['to']->format( 'Y-m-d' ),
		'source' => $request['source'],
	);
	$views   = array(
		''       => __( 'Results', 'egnitech-one' ),
		'people' => __( 'All journeys', 'egnitech-one' ),
	);
	?>
	<div class="wrap egnitech-options egnitech-report">
		<div class="egnitech-report__head">
			<div>
				<h1 class="egnitech-section__title"><?php esc_html_e( 'Visitor journeys', 'egnitech-one' ); ?></h1>
				<p class="egnitech-section__lead"><?php esc_html_e( 'The ads and pages behind your orders.', 'egnitech-one' ); ?></p>
			</div>
			<a class="egnitech-btn" href="<?php echo esc_url( egnitech_one_options_url( 'setting-journeys' ) ); ?>"><?php esc_html_e( 'Ad platforms and settings', 'egnitech-one' ); ?></a>
		</div>
		<hr class="wp-header-end">

		<nav class="egnitech-tabs" aria-label="<?php esc_attr_e( 'Views', 'egnitech-one' ); ?>">
			<?php foreach ( $views as $view => $name ) : ?>
				<a href="<?php echo esc_url( egnitech_one_journeys_url( array( 'view' => $view ) + $filters ) ); ?>"<?php echo $view === $filters['view'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $name ); ?></a>
			<?php endforeach; ?>
		</nav>
		<h2 class="screen-reader-text"><?php echo esc_html( $views[ $filters['view'] ] ); ?></h2>

		<?php
		egnitech_one_render_report_filters( $request, $filters );
		if ( 'people' === $request['view'] ) {
			egnitech_one_render_people( $request, $filters );
		} else {
			egnitech_one_render_totals( egnitech_one_report_totals( $request ) );
			egnitech_one_render_breakdown( $request, $filters );
			egnitech_one_render_paths( $request );
		}
		?>
	</div>
	<?php
}

/**
 * Print the one row of filters above everything they apply to.
 *
 * @param array<string, mixed>  $request From egnitech_one_report_request().
 * @param array<string, string> $filters The filters every link on the page keeps.
 */
function egnitech_one_render_report_filters( array $request, array $filters ): void {
	$today   = current_datetime()->setTime( 0, 0 );
	$limits  = sprintf( 'min="%1$s" max="%2$s"', egnitech_one_oldest_report_day()->format( 'Y-m-d' ), $today->format( 'Y-m-d' ) );
	$periods = array(
		1  => __( 'Today', 'egnitech-one' ),
		7  => __( '7 days', 'egnitech-one' ),
		30 => __( '30 days', 'egnitech-one' ),
		90 => __( '90 days', 'egnitech-one' ),
	);
	$sources = egnitech_one_report_sources( $request );
	if ( '' !== $request['source'] && ! in_array( $request['source'], $sources, true ) ) {
		$sources[] = $request['source'];
	}
	?>
	<form class="egnitech-report__filters" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
		<input type="hidden" name="page" value="<?php echo esc_attr( EGNITECH_ONE_JOURNEYS_PAGE ); ?>" />
		<?php if ( '' !== $filters['view'] ) : ?>
			<input type="hidden" name="view" value="<?php echo esc_attr( $filters['view'] ); ?>" />
		<?php elseif ( 'source' !== $request['by'] ) : ?>
			<input type="hidden" name="by" value="<?php echo esc_attr( $request['by'] ); ?>" />
		<?php endif; ?>
		<?php if ( '' !== $request['stage'] ) : ?>
			<input type="hidden" name="stage" value="<?php echo esc_attr( $request['stage'] ); ?>" />
		<?php endif; ?>
		<div class="egnitech-pills" role="group" aria-label="<?php esc_attr_e( 'Period', 'egnitech-one' ); ?>">
			<?php
			foreach ( $periods as $days => $name ) {
				$dates = array(
					'from' => $today->modify( '-' . ( $days - 1 ) . ' days' )->format( 'Y-m-d' ),
					'to'   => $today->format( 'Y-m-d' ),
				);
				printf(
					'<a href="%1$s"%2$s>%3$s</a>',
					esc_url(
						egnitech_one_journeys_url(
							$dates + $filters + array(
								'by'    => $request['by'],
								'stage' => $request['stage'],
							)
						)
					),
					$dates['from'] === $filters['from'] && $dates['to'] === $filters['to'] ? ' aria-current="true"' : '',
					esc_html( $name )
				);
			}
			?>
		</div>
		<label><span><?php esc_html_e( 'From', 'egnitech-one' ); ?></span><input type="date" class="egnitech-input" name="from" value="<?php echo esc_attr( $filters['from'] ); ?>" <?php echo $limits; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- two dates. ?> /></label>
		<label><span><?php esc_html_e( 'To', 'egnitech-one' ); ?></span><input type="date" class="egnitech-input" name="to" value="<?php echo esc_attr( $filters['to'] ); ?>" <?php echo $limits; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- two dates. ?> /></label>
		<label>
			<span><?php esc_html_e( 'Source', 'egnitech-one' ); ?></span>
			<select class="egnitech-input" name="source">
				<option value=""><?php esc_html_e( 'All sources', 'egnitech-one' ); ?></option>
				<?php foreach ( $sources as $source ) : ?>
					<option value="<?php echo esc_attr( $source ); ?>" <?php selected( $source, $request['source'] ); ?>><?php echo esc_html( egnitech_one_source_name( $source ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<button type="submit" class="egnitech-btn egnitech-btn--primary"><?php esc_html_e( 'Show', 'egnitech-one' ); ?></button>
	</form>
	<?php
}

/**
 * Print the headline figures.
 *
 * @param array{visits: int, people: int, carts: int, checkouts: int, sales: int, revenue: float, lost: int} $totals From egnitech_one_report_totals().
 */
function egnitech_one_render_totals( array $totals ): void {
	/* translators: %s: a percentage. */
	$of_visitors = static fn( int $count ): string => esc_html( sprintf( __( '%s of visitors', 'egnitech-one' ), egnitech_one_share( $count, $totals['people'] ) ) );
	/* translators: %s: number of orders. */
	$lost        = $totals['lost'] > 0 ? '<br>' . esc_html( sprintf( __( '%s more cancelled or returned', 'egnitech-one' ), number_format_i18n( $totals['lost'] ) ) ) : '';
	$tiles       = array(
		/* translators: %s: number of visits. */
		array( __( 'Visitors', 'egnitech-one' ), number_format_i18n( $totals['people'] ), esc_html( sprintf( _n( '%s visit', '%s visits', $totals['visits'], 'egnitech-one' ), number_format_i18n( $totals['visits'] ) ) ) ),
		array( __( 'Added to cart', 'egnitech-one' ), number_format_i18n( $totals['carts'] ), $of_visitors( $totals['carts'] ) ),
		array( __( 'Reached checkout', 'egnitech-one' ), number_format_i18n( $totals['checkouts'] ), $of_visitors( $totals['checkouts'] ) ),
		array( __( 'Sales', 'egnitech-one' ), number_format_i18n( $totals['sales'] ), $of_visitors( $totals['sales'] ) . $lost ),
		/* translators: %s: an amount of money. */
		array( __( 'Revenue', 'egnitech-one' ), wp_kses_post( wc_price( $totals['revenue'] ) ), $totals['sales'] > 0 ? sprintf( esc_html__( '%s an order', 'egnitech-one' ), egnitech_one_money_each( $totals['revenue'], $totals['sales'] ) ) : '' ),
		array( __( 'Earned per visit', 'egnitech-one' ), egnitech_one_money_each( $totals['revenue'], $totals['visits'] ), esc_html__( 'Compare with your cost per click', 'egnitech-one' ) ),
	);
	?>
	<dl class="egnitech-tiles">
		<?php foreach ( $tiles as list( $name, $value, $note ) ) : ?>
			<div class="egnitech-tile">
				<dt><?php echo esc_html( $name ); ?></dt>
				<dd class="egnitech-tile__value"><?php echo $value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></dd>
				<dd class="egnitech-tile__note"><?php echo $note; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></dd>
			</div>
		<?php endforeach; ?>
	</dl>
	<?php
}

/**
 * Print the results table.
 *
 * @param array<string, mixed>  $request From egnitech_one_report_request().
 * @param array<string, string> $filters The filters every link on the page keeps.
 */
function egnitech_one_render_breakdown( array $request, array $filters ): void {
	$groups  = egnitech_one_report_groups();
	$rows    = egnitech_one_report_breakdown( $request );
	$columns = array(
		__( 'Visits', 'egnitech-one' ),
		__( 'Cart', 'egnitech-one' ),
		__( 'Checkout', 'egnitech-one' ),
		__( 'Sales', 'egnitech-one' ),
		__( 'Cancelled or RTO', 'egnitech-one' ),
		__( 'Sales per 100 visits', 'egnitech-one' ),
		__( 'Revenue', 'egnitech-one' ),
		__( 'Earned per visit', 'egnitech-one' ),
		__( 'Began', 'egnitech-one' ),
		__( 'Took part', 'egnitech-one' ),
	);
	egnitech_one_card_start( __( 'What brings sales', 'egnitech-one' ) );
	?>
	<nav class="egnitech-pills egnitech-report__groups" aria-label="<?php esc_attr_e( 'Group by', 'egnitech-one' ); ?>">
		<?php foreach ( $groups as $by => $name ) : ?>
			<a href="<?php echo esc_url( egnitech_one_journeys_url( $filters + array( 'by' => $by ) ) ); ?>"<?php echo $by === $request['by'] ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $name ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php
	if ( ! $rows ) {
		egnitech_one_render_nothing( __( 'No visits in this period.', 'egnitech-one' ) );
	} else {
		?>
		<div class="egnitech-table" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'What brings sales', 'egnitech-one' ); ?>">
			<table>
				<thead>
					<tr>
						<th scope="col"><?php echo esc_html( $groups[ $request['by'] ] ); ?></th>
						<?php foreach ( $columns as $column ) : ?>
							<th scope="col"><?php echo esc_html( $column ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<th scope="row"><?php egnitech_one_render_row_name( $request['by'], $row ); ?></th>
							<td><?php echo esc_html( number_format_i18n( (int) $row['visits'] ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( (int) $row['carts'] ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( (int) $row['checkouts'] ) ); ?></td>
							<td><strong><?php echo esc_html( number_format_i18n( (int) $row['sales'] ) ); ?></strong></td>
							<td><?php echo esc_html( number_format_i18n( (int) $row['lost'] ) ); ?></td>
							<td><?php echo esc_html( $row['visits'] > 0 ? number_format_i18n( $row['sales'] / $row['visits'] * 100, 1 ) : '–' ); ?></td>
							<td><?php echo wp_kses_post( wc_price( $row['revenue'] ) ); ?></td>
							<td><strong><?php echo egnitech_one_money_each( (float) $row['revenue'], (int) $row['visits'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?></strong></td>
							<td><?php echo esc_html( number_format_i18n( (int) $row['began'] ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( (int) $row['helped'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
	?>
	<div class="egnitech-report__notes">
		<p><?php echo wp_kses( __( '<strong>Sales</strong> and <strong>Revenue</strong> go to the last ad or site the buyer came from. <strong>Began</strong> counts the sales whose first visit it was, <strong>Took part</strong> every sale it had any part in. A direct visit gets the credit only when nothing else is known.', 'egnitech-one' ), array( 'strong' => array() ) ); ?></p>
		<p><?php echo wp_kses( __( '<strong>Earned per visit</strong> is what one click brought in. An ad pays only when this is well above the cost of a click, because the product has to be paid from it too.', 'egnitech-one' ), array( 'strong' => array() ) ); ?></p>
		<p><?php echo wp_kses( __( '<strong>Cancelled or RTO</strong> counts the orders that came to nothing: cancelled, returned to origin or refunded. They leave Sales and Revenue as soon as the order is marked in WooCommerce. Which other order statuses count is set there too, under Analytics > Settings.', 'egnitech-one' ), array( 'strong' => array() ) ); ?></p>
		<?php if ( in_array( $request['by'], array( 'campaign', 'content', 'term' ), true ) ) : ?>
			<p>
				<?php esc_html_e( '"Not given" means the ad\'s address did not say.', 'egnitech-one' ); ?>
				<a href="<?php echo esc_url( egnitech_one_options_url( 'setting-ad-tags' ) ); ?>"><?php esc_html_e( 'How to get campaign and ad names', 'egnitech-one' ); ?></a>
			</p>
		<?php endif; ?>
		<?php if ( count( $rows ) === EGNITECH_ONE_BREAKDOWN_ROWS ) : ?>
			<?php /* translators: %d: number of rows. */ ?>
			<p><?php echo esc_html( sprintf( __( 'Only the %d biggest are shown.', 'egnitech-one' ), EGNITECH_ONE_BREAKDOWN_ROWS ) ); ?></p>
		<?php endif; ?>
	</div>
	<?php
	egnitech_one_card_end();
}

/**
 * Print what a row of the results is about.
 *
 * @param string                $by  One of egnitech_one_report_groups().
 * @param array<string, string> $row From egnitech_one_report_breakdown().
 */
function egnitech_one_render_row_name( string $by, array $row ): void {
	if ( '' === $row['label'] ) {
		echo '<span class="egnitech-muted">' . esc_html__( 'Not given', 'egnitech-one' ) . '</span>';
	} elseif ( 'landing' === $by ) {
		egnitech_one_render_page_link( $row['label'] );
	} else {
		echo esc_html(
			match ( $by ) {
				'source' => egnitech_one_source_name( $row['label'] ),
				'device' => egnitech_one_device_name( $row['label'] ),
				default  => $row['label'],
			}
		);
	}
	if ( '' !== $row['origin'] ) {
		echo '<span class="egnitech-table__origin">' . esc_html( egnitech_one_source_name( $row['origin'] ) ) . '</span>';
	}
}

/**
 * Print the ways people came before they bought.
 *
 * @param array<string, mixed> $request From egnitech_one_report_request().
 */
function egnitech_one_render_paths( array $request ): void {
	$paths = egnitech_one_report_paths( $request );
	egnitech_one_card_start( __( 'Ways to a sale', 'egnitech-one' ), __( 'Every source a buyer came from, in order, up to the sale.', 'egnitech-one' ) );
	if ( ! $paths ) {
		egnitech_one_render_nothing( __( 'No sales in this period.', 'egnitech-one' ) );
	} else {
		?>
		<div class="egnitech-table" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Ways to a sale', 'egnitech-one' ); ?>">
			<table>
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Way', 'egnitech-one' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Sales', 'egnitech-one' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Revenue', 'egnitech-one' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Visits to buy', 'egnitech-one' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Days to buy', 'egnitech-one' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $paths as $path ) : ?>
						<tr>
							<th scope="row"><?php egnitech_one_render_source_path( $path['path'] ); ?></th>
							<td><strong><?php echo esc_html( number_format_i18n( $path['sales'] ) ); ?></strong></td>
							<td><?php echo wp_kses_post( wc_price( $path['revenue'] ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $path['visits'] / $path['sales'], 1 ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $path['days'] / $path['sales'], 1 ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
	egnitech_one_card_end();
}

/**
 * Print a line in place of an empty table or list.
 */
function egnitech_one_render_nothing( string $text ): void {
	echo '<p class="egnitech-report__nothing">' . esc_html( $text ) . '</p>';
}
