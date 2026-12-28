<?php
declare(strict_types=1);

/**
 * Email log: its page in wp-admin, with the counts and the list. For administrators only.
 *
 * It works without a script of its own: what it shows is part of the page's address.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Emails on one page of the list. */
const EGNITECH_ONE_EMAIL_LOG_PER_PAGE = 50;

/**
 * What the page is asked to show.
 *
 * @return array{view: string, s: string, paged: int}
 */
function egnitech_one_email_log_request(): array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- it only says what to show.
	$given = static fn( string $key ): string => is_string( $_GET[ $key ] ?? null ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	// phpcs:enable
	return array(
		'view'  => 'failed' === $given( 'view' ) ? 'failed' : '',
		's'     => $given( 's' ),
		'paged' => max( 1, absint( $given( 'paged' ) ) ),
	);
}

/**
 * Add the page to the admin menu, inside Theme Options, with the number of failed emails nobody has seen.
 * Theme Options carries the number too, because its menu is mostly closed. Opening the page counts as
 * seeing them, which happens here so that the number is right.
 */
function egnitech_one_add_email_log_page(): void {
	global $wpdb, $menu;
	$title = __( 'Email log', 'egnitech-one' );
	$badge = '';

	if ( current_user_can( 'manage_options' ) ) {
		if ( EGNITECH_ONE_EMAIL_LOG_PAGE === ( $_GET['page'] ?? '' ) && egnitech_one_has_email_tables() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only compared.
			$wpdb->update( egnitech_one_email_table( 'log' ), array( 'is_new' => 0 ), array( 'is_new' => 1 ), '%d', '%d' );
		}
		$new = egnitech_one_count_new_failures();
		if ( $new > 0 ) {
			/* translators: %s: number of emails. */
			$words = sprintf( _n( '%s failed email', '%s failed emails', $new, 'egnitech-one' ), number_format_i18n( $new ) );
			$badge = ' <span class="awaiting-mod"><span aria-hidden="true">' . esc_html( number_format_i18n( $new ) ) . '</span><span class="screen-reader-text">' . esc_html( $words ) . '</span></span>';
		}
	}
	$hook = add_submenu_page( EGNITECH_ONE_OPTIONS_SLUG, $title, $title . $badge, 'manage_options', EGNITECH_ONE_EMAIL_LOG_PAGE, 'egnitech_one_email_log_page_html' );
	if ( $hook ) { // Not for somebody who may not open it.
		add_action( "admin_print_styles-$hook", 'egnitech_one_print_email_log_styles' );
	}

	foreach ( $menu as $position => $item ) {
		if ( EGNITECH_ONE_OPTIONS_SLUG === $item[2] ) {
			$menu[ $position ][0] .= $badge; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the only way to it once the item is there.
		}
	}
}
add_action( 'admin_menu', 'egnitech_one_add_email_log_page', 13 ); // After Visitor journeys.

/**
 * Load the page's styles: those of Theme Options, of the visitor journeys report, of the contact messages,
 * and its own.
 */
function egnitech_one_print_email_log_styles(): void {
	foreach ( array( 'admin-options', 'admin-options-fields', 'admin-options-features', 'admin-journeys', 'admin-messages', 'admin-email-log' ) as $name ) {
		$file = "assets/css/{$name}.css";
		wp_enqueue_style( "egnitech-one-{$name}", get_theme_file_uri( $file ), array(), egnitech_one_asset_version( get_theme_file_path( $file ) ) );
	}
}

/**
 * Print the page.
 */
function egnitech_one_email_log_page_html(): void {
	// A backup can bring the site back without the tables, while their version is still noted.
	egnitech_one_prepare_email_tables();
	?>
	<div class="wrap egnitech-options egnitech-report">
		<div class="egnitech-report__head">
			<div>
				<h1 class="egnitech-section__title"><?php esc_html_e( 'Email log', 'egnitech-one' ); ?></h1>
				<?php /* translators: %s: number of emails. */ ?>
				<p class="egnitech-section__lead"><?php echo esc_html( sprintf( __( 'What your site emailed, to whom, and what failed. The list keeps the last %s emails.', 'egnitech-one' ), number_format_i18n( EGNITECH_ONE_EMAIL_LOG_LIMIT ) ) ); ?></p>
			</div>
			<a class="egnitech-btn" href="<?php echo esc_url( egnitech_one_options_url( 'section-email' ) ); ?>"><?php esc_html_e( 'Email delivery settings', 'egnitech-one' ); ?></a>
		</div>
		<hr class="wp-header-end">
		<?php
		egnitech_one_render_email_log_counts();
		egnitech_one_render_email_log( egnitech_one_email_log_request() );
		?>
	</div>
	<?php
}

/**
 * Print how many emails went out and failed, by period.
 */
function egnitech_one_render_email_log_counts(): void {
	$periods = array(
		__( 'Last 24 hours', 'egnitech-one' ) => DAY_IN_SECONDS,
		__( 'Last 7 days', 'egnitech-one' )   => 7 * DAY_IN_SECONDS,
		__( 'Last 30 days', 'egnitech-one' )  => 30 * DAY_IN_SECONDS,
		__( 'Last 90 days', 'egnitech-one' )  => 90 * DAY_IN_SECONDS,
		__( 'Since the log began', 'egnitech-one' ) => 0,
	);
	?>
	<dl class="egnitech-tiles egnitech-tiles--emails">
		<?php foreach ( $periods as $name => $seconds ) : ?>
			<?php $count = egnitech_one_count_emails( $seconds ); ?>
			<div class="egnitech-tile">
				<dt><?php echo esc_html( $name ); ?></dt>
				<?php /* translators: %s: number of emails. */ ?>
				<dd class="egnitech-tile__value"><?php echo esc_html( sprintf( __( '%s sent', 'egnitech-one' ), number_format_i18n( $count['sent'] ) ) ); ?></dd>
				<?php /* translators: %s: number of emails. */ ?>
				<dd class="egnitech-tile__note<?php echo $count['failed'] > 0 ? ' is-failed' : ''; ?>"><?php echo esc_html( sprintf( __( '%s failed', 'egnitech-one' ), number_format_i18n( $count['failed'] ) ) ); ?></dd>
			</div>
		<?php endforeach; ?>
	</dl>
	<?php
}

/**
 * Print the list, newest first.
 *
 * @param array{view: string, s: string, paged: int} $request From egnitech_one_email_log_request().
 */
function egnitech_one_render_email_log( array $request ): void {
	global $wpdb;
	$like    = '%' . $wpdb->esc_like( $request['s'] ) . '%';
	$from    = $wpdb->prepare(
		'FROM %i WHERE ( recipients LIKE %s OR subject LIKE %s OR error LIKE %s )' . ( 'failed' === $request['view'] ? ' AND error IS NOT NULL' : '' ),
		egnitech_one_email_table( 'log' ),
		$like,
		$like,
		$like
	);
	$total   = (int) $wpdb->get_var( "SELECT COUNT(*) $from" ); // phpcs:ignore WordPress.DB.PreparedSQL -- prepared above.
	$last    = max( 1, (int) ceil( $total / EGNITECH_ONE_EMAIL_LOG_PER_PAGE ) );
	$page    = min( $request['paged'], $last );
	$emails  = $wpdb->get_results( "SELECT * $from ORDER BY id DESC LIMIT " . EGNITECH_ONE_EMAIL_LOG_PER_PAGE . ' OFFSET ' . ( $page - 1 ) * EGNITECH_ONE_EMAIL_LOG_PER_PAGE, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL -- prepared above.
	$filters = array_intersect_key( $request, array( 'view' => 1, 's' => 1 ) );
	$pages   = paginate_links(
		array(
			'base'      => add_query_arg( 'paged', '%#%', egnitech_one_email_log_url( $filters ) ),
			'format'    => '',
			'total'     => $last,
			'current'   => $page,
			'prev_text' => __( 'Newer', 'egnitech-one' ),
			'next_text' => __( 'Older', 'egnitech-one' ),
		)
	);

	egnitech_one_render_email_log_filters( $filters );
	?>
	<div class="egnitech-card">
		<?php
		if ( ! $emails ) {
			egnitech_one_render_nothing(
				match ( true ) {
					'' !== $request['s']         => __( 'No email has these words.', 'egnitech-one' ),
					'failed' === $request['view'] => __( 'No failed emails.', 'egnitech-one' ),
					default                      => __( 'No emails yet. Every email your site sends from now on is listed here.', 'egnitech-one' ),
				}
			);
		} else {
			?>
			<table class="egnitech-messages egnitech-log">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Email', 'egnitech-one' ); ?></th>
						<th scope="col"><?php esc_html_e( 'To', 'egnitech-one' ); ?></th>
						<th scope="col"><?php esc_html_e( 'When', 'egnitech-one' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php array_map( 'egnitech_one_render_logged_email', $emails ); ?>
				</tbody>
			</table>
			<?php
		}
		if ( $pages ) {
			echo '<nav class="egnitech-pills egnitech-report__pages" aria-label="' . esc_attr__( 'Pages', 'egnitech-one' ) . '">' . wp_kses_post( $pages ) . '</nav>';
		}
		?>
		<div class="egnitech-report__notes">
			<p><?php esc_html_e( 'Sent means that your mail service took the email, or your web server if SMTP is off. It can still bounce or land in spam later, which only your mail service can see.', 'egnitech-one' ); ?></p>
			<p><?php esc_html_e( 'The text of an email is never kept, because some emails hold a link to set a new password.', 'egnitech-one' ); ?></p>
		</div>
	</div>
	<?php
}

/**
 * Print what stands above the list: all or failed ones only, and the search.
 *
 * @param array{view: string, s: string} $filters What is chosen now.
 */
function egnitech_one_render_email_log_filters( array $filters ): void {
	$views = array(
		''       => __( 'All', 'egnitech-one' ),
		'failed' => __( 'Failed', 'egnitech-one' ),
	);
	?>
	<div class="egnitech-report__filters">
		<nav class="egnitech-pills" aria-label="<?php esc_attr_e( 'Emails to show', 'egnitech-one' ); ?>">
			<?php foreach ( $views as $view => $name ) : ?>
				<a href="<?php echo esc_url( egnitech_one_email_log_url( array( 'view' => $view ) + $filters ) ); ?>"<?php echo $view === $filters['view'] ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $name ); ?></a>
			<?php endforeach; ?>
		</nav>
		<form class="egnitech-messages__search" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" role="search">
			<input type="hidden" name="page" value="<?php echo esc_attr( EGNITECH_ONE_EMAIL_LOG_PAGE ); ?>" />
			<?php if ( '' !== $filters['view'] ) : ?>
				<input type="hidden" name="view" value="<?php echo esc_attr( $filters['view'] ); ?>" />
			<?php endif; ?>
			<input type="search" class="egnitech-input" name="s" value="<?php echo esc_attr( $filters['s'] ); ?>" aria-label="<?php esc_attr_e( 'Search the emails', 'egnitech-one' ); ?>" placeholder="<?php esc_attr_e( 'Address, subject or error', 'egnitech-one' ); ?>" />
			<button type="submit" class="egnitech-btn"><?php esc_html_e( 'Search', 'egnitech-one' ); ?></button>
		</form>
	</div>
	<?php
}

/**
 * Print one email's row in the list.
 *
 * @param array<string, string|null> $email A row of the log.
 */
function egnitech_one_render_logged_email( array $email ): void {
	$sent   = strtotime( $email['sent_at'] . ' UTC' );
	$people = explode( ', ', $email['recipients'] );
	$shown  = implode( ', ', array_slice( $people, 0, 5 ) );
	$more   = count( $people ) - 5;
	?>
	<tr>
		<th scope="row">
			<?php echo esc_html( '' === $email['subject'] ? __( '(no subject)', 'egnitech-one' ) : $email['subject'] ); ?>
			<?php if ( null !== $email['error'] ) : ?>
				<span class="egnitech-tag egnitech-tag--warn"><?php esc_html_e( 'Failed', 'egnitech-one' ); ?></span>
				<span class="egnitech-log__error"><?php echo esc_html( $email['error'] ); ?></span>
			<?php endif; ?>
		</th>
		<td class="egnitech-messages__address"><?php /* translators: 1: email addresses, 2: number of further addresses. */ echo esc_html( $more > 0 ? sprintf( __( '%1$s and %2$s more', 'egnitech-one' ), $shown, number_format_i18n( $more ) ) : $shown ); ?></td>
		<td class="egnitech-messages__when"><time datetime="<?php echo esc_attr( gmdate( 'c', $sent ) ); ?>"><?php echo esc_html( wp_date( get_option( 'date_format' ), $sent ) ); ?><br><?php echo esc_html( wp_date( get_option( 'time_format' ), $sent ) ); ?></time></td>
	</tr>
	<?php
}
