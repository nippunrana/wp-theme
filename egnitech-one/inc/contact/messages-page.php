<?php
declare(strict_types=1);

/**
 * Contact messages: their own page in wp-admin, with the list and each message by itself.
 *
 * It works without a script of its own: what it shows is part of the page's address, and every change
 * is a form. A message is whatever a stranger typed, so all of it is escaped here.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Messages on one page of the list. */
const EGNITECH_ONE_MESSAGES_PER_PAGE = 20;

/**
 * What the page is asked to show: one message, or a page of the list.
 *
 * @return array{id: int, view: string, s: string, paged: int}
 */
function egnitech_one_messages_request(): array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- it only says what to show.
	$given = static fn( string $key ): string => is_string( $_GET[ $key ] ?? null ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	// phpcs:enable
	return array(
		'id'    => absint( $given( 'id' ) ),
		'view'  => 'new' === $given( 'view' ) ? 'new' : '',
		's'     => $given( 's' ),
		'paged' => max( 1, absint( $given( 'paged' ) ) ),
	);
}

/**
 * Add the page to the admin menu, right under Visitor journeys (62), with the number of new messages.
 * Opening a message marks it as read, which happens here so that the number is right.
 */
function egnitech_one_add_messages_page(): void {
	global $wpdb;
	$title = __( 'Contact messages', 'egnitech-one' );
	$label = $title;

	if ( current_user_can( EGNITECH_ONE_READ_MESSAGES ) ) {
		$opened = EGNITECH_ONE_MESSAGES_PAGE === ( $_GET['page'] ?? '' ) ? egnitech_one_messages_request()['id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only compared.
		if ( $opened && egnitech_one_has_messages_table() ) {
			$wpdb->update( egnitech_one_messages_table(), array( 'is_new' => 0 ), array( 'id' => $opened ), '%d', '%d' );
		}
		$new = egnitech_one_count_new_messages();
		if ( $new > 0 ) {
			/* translators: %s: number of messages. */
			$words = sprintf( _n( '%s new message', '%s new messages', $new, 'egnitech-one' ), number_format_i18n( $new ) );
			// Without the style, WordPress breaks the longer label as "mes-sages".
			$label = '<span style="hyphens: none">' . $title . '</span> <span class="awaiting-mod"><span aria-hidden="true">' . esc_html( number_format_i18n( $new ) ) . '</span><span class="screen-reader-text">' . esc_html( $words ) . '</span></span>';
		}
	}
	add_menu_page( $title, $label, EGNITECH_ONE_READ_MESSAGES, EGNITECH_ONE_MESSAGES_PAGE, 'egnitech_one_messages_page_html', 'dashicons-email-alt', 63 );
}
add_action( 'admin_menu', 'egnitech_one_add_messages_page' );

/**
 * Load the page's styles: those of Theme Options, of the visitor journeys report, and its own.
 */
function egnitech_one_print_messages_page_styles(): void {
	foreach ( array( 'admin-options', 'admin-options-fields', 'admin-options-features', 'admin-journeys', 'admin-messages' ) as $name ) {
		$file = "assets/css/{$name}.css";
		wp_enqueue_style( "egnitech-one-{$name}", get_theme_file_uri( $file ), array(), egnitech_one_asset_version( get_theme_file_path( $file ) ) );
	}
}
add_action( 'admin_print_styles-toplevel_page_' . EGNITECH_ONE_MESSAGES_PAGE, 'egnitech_one_print_messages_page_styles' );

/**
 * Do what a button on the page asks for, then go back to the list.
 */
function egnitech_one_change_messages(): void {
	global $wpdb;
	check_admin_referer( 'egnitech_one_messages' );
	$do = sanitize_key( $_POST['do'] ?? '' );
	if ( ! in_array( $do, array( 'read', 'new', 'delete' ), true ) || ! current_user_can( 'delete' === $do ? 'manage_options' : EGNITECH_ONE_READ_MESSAGES ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'egnitech-one' ), 403 );
	}

	$ids    = wp_parse_id_list( wp_unslash( $_POST['messages'] ?? array() ) );
	$result = 'nothing';
	if ( $ids ) {
		$change = 'delete' === $do ? 'DELETE FROM %i' : 'UPDATE %i SET is_new = ' . (int) ( 'new' === $do );
		$rows   = $wpdb->query( $wpdb->prepare( $change . ' WHERE id IN (' . implode( ',', $ids ) . ')', egnitech_one_messages_table() ) ); // phpcs:ignore WordPress.DB.PreparedSQL -- whole numbers only.
		$result = false === $rows ? 'failed' : $do;
	}

	$list = remove_query_arg( 'id', wp_get_referer() ?: egnitech_one_messages_url() );
	wp_safe_redirect( add_query_arg( 'updated', $result, $list ) );
	exit;
}
add_action( 'admin_post_egnitech_one_messages', 'egnitech_one_change_messages' );

/* ----- The page ----- */

/**
 * Print the page.
 */
function egnitech_one_messages_page_html(): void {
	// A backup can bring the site back without the table, while its version is still noted.
	egnitech_one_prepare_messages_table();

	$request = egnitech_one_messages_request();
	$notices = array(
		'read'    => array( 'success', __( 'Marked as read.', 'egnitech-one' ) ),
		'new'     => array( 'success', __( 'Marked as new.', 'egnitech-one' ) ),
		'delete'  => array( 'success', __( 'Deleted.', 'egnitech-one' ) ),
		'nothing' => array( 'warning', __( 'Nothing was changed. Tick a message first.', 'egnitech-one' ) ),
		'failed'  => array( 'error', __( 'Nothing was changed: the database did not accept it. Please try again.', 'egnitech-one' ) ),
	);
	$updated = sanitize_key( $_GET['updated'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- it only picks a notice.
	?>
	<div class="wrap egnitech-options egnitech-report">
		<div class="egnitech-report__head">
			<div>
				<h1 class="egnitech-section__title"><?php esc_html_e( 'Contact messages', 'egnitech-one' ); ?></h1>
				<p class="egnitech-section__lead"><?php esc_html_e( 'Sent with the form on your Contact Us page.', 'egnitech-one' ); ?></p>
			</div>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a class="egnitech-btn" href="<?php echo esc_url( egnitech_one_options_url( egnitech_one_setting_id( EGNITECH_ONE_MESSAGE_ROLES_OPTION ) ) ); ?>"><?php esc_html_e( 'Who can read them', 'egnitech-one' ); ?></a>
			<?php endif; ?>
		</div>
		<hr class="wp-header-end">
		<?php
		if ( isset( $notices[ $updated ] ) ) {
			[ $type, $words ] = $notices[ $updated ];
			wp_admin_notice( $words, array( 'type' => $type, 'dismissible' => true ) );
		}
		if ( $request['id'] ) {
			egnitech_one_render_message( $request['id'] );
		} else {
			egnitech_one_render_message_list( $request );
		}
		?>
	</div>
	<?php
}

/**
 * Print the list, newest first, with a search and the buttons for the ticked messages.
 *
 * @param array{view: string, s: string, paged: int} $request From egnitech_one_messages_request().
 */
function egnitech_one_render_message_list( array $request ): void {
	global $wpdb;
	$like = '%' . $wpdb->esc_like( $request['s'] ) . '%';
	$from = $wpdb->prepare(
		'FROM %i WHERE is_new >= %d AND ( name LIKE %s OR email LIKE %s OR phone LIKE %s OR message LIKE %s )',
		egnitech_one_messages_table(),
		(int) ( 'new' === $request['view'] ),
		$like,
		$like,
		$like,
		$like
	);
	$total    = (int) $wpdb->get_var( "SELECT COUNT(*) $from" ); // phpcs:ignore WordPress.DB.PreparedSQL -- prepared above.
	$last     = max( 1, (int) ceil( $total / EGNITECH_ONE_MESSAGES_PER_PAGE ) );
	$page     = min( $request['paged'], $last );
	$messages = $wpdb->get_results( "SELECT * $from ORDER BY id DESC LIMIT " . EGNITECH_ONE_MESSAGES_PER_PAGE . ' OFFSET ' . ( $page - 1 ) * EGNITECH_ONE_MESSAGES_PER_PAGE, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL -- prepared above.
	$filters  = array_intersect_key( $request, array( 'view' => 1, 's' => 1 ) );
	$pages    = paginate_links(
		array(
			'base'      => add_query_arg( 'paged', '%#%', egnitech_one_messages_url( $filters ) ),
			'format'    => '',
			'total'     => $last,
			'current'   => $page,
			'prev_text' => __( 'Newer', 'egnitech-one' ),
			'next_text' => __( 'Older', 'egnitech-one' ),
		)
	);

	if ( ! $messages && '' === implode( '', $filters ) ) {
		egnitech_one_render_no_messages();
		return;
	}
	egnitech_one_render_message_filters( $filters );
	?>
	<form class="egnitech-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="egnitech_one_messages" />
		<?php
		wp_nonce_field( 'egnitech_one_messages' );
		if ( ! $messages ) {
			egnitech_one_render_nothing( '' === $request['s'] ? __( 'No new messages.', 'egnitech-one' ) : __( 'No message has these words.', 'egnitech-one' ) );
		} else {
			?>
			<table class="egnitech-messages">
				<thead>
					<tr>
						<td class="check-column"><input type="checkbox" aria-label="<?php esc_attr_e( 'Tick all on this page', 'egnitech-one' ); ?>" /></td>
						<th scope="col"><?php esc_html_e( 'From', 'egnitech-one' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Message', 'egnitech-one' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Received', 'egnitech-one' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php array_map( 'egnitech_one_render_message_row', $messages ); ?>
				</tbody>
			</table>
			<div class="egnitech-messages__bar">
				<button type="submit" name="do" value="read" class="egnitech-btn"><?php esc_html_e( 'Mark as read', 'egnitech-one' ); ?></button>
				<?php
				egnitech_one_render_delete_button( __( 'Delete the ticked messages? This cannot be undone.', 'egnitech-one' ) );
				if ( $pages ) {
					echo '<nav class="egnitech-pills" aria-label="' . esc_attr__( 'Pages', 'egnitech-one' ) . '">' . wp_kses_post( $pages ) . '</nav>';
				}
				?>
			</div>
			<?php
		}
		?>
	</form>
	<?php
}

/**
 * Print what stands above the list: all or new ones only, and the search.
 *
 * @param array{view: string, s: string} $filters What is chosen now.
 */
function egnitech_one_render_message_filters( array $filters ): void {
	$views = array(
		''    => __( 'All', 'egnitech-one' ),
		'new' => __( 'New', 'egnitech-one' ),
	);
	?>
	<div class="egnitech-report__filters">
		<nav class="egnitech-pills" aria-label="<?php esc_attr_e( 'Messages to show', 'egnitech-one' ); ?>">
			<?php foreach ( $views as $view => $name ) : ?>
				<a href="<?php echo esc_url( egnitech_one_messages_url( array( 'view' => $view ) + $filters ) ); ?>"<?php echo $view === $filters['view'] ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $name ); ?></a>
			<?php endforeach; ?>
		</nav>
		<form class="egnitech-messages__search" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" role="search">
			<input type="hidden" name="page" value="<?php echo esc_attr( EGNITECH_ONE_MESSAGES_PAGE ); ?>" />
			<?php if ( '' !== $filters['view'] ) : ?>
				<input type="hidden" name="view" value="<?php echo esc_attr( $filters['view'] ); ?>" />
			<?php endif; ?>
			<input type="search" class="egnitech-input" name="s" value="<?php echo esc_attr( $filters['s'] ); ?>" aria-label="<?php esc_attr_e( 'Search the messages', 'egnitech-one' ); ?>" placeholder="<?php esc_attr_e( 'Name, email, phone or words', 'egnitech-one' ); ?>" />
			<button type="submit" class="egnitech-btn"><?php esc_html_e( 'Search', 'egnitech-one' ); ?></button>
		</form>
	</div>
	<?php
}

/**
 * Print one message's row in the list.
 *
 * @param array<string, string|null> $message A row of the messages table.
 */
function egnitech_one_render_message_row( array $message ): void {
	$sent = strtotime( $message['sent_at'] . ' UTC' );
	/* translators: %s: a length of time, like "2 hours". */
	$when = time() - $sent < DAY_IN_SECONDS ? sprintf( __( '%s ago', 'egnitech-one' ), human_time_diff( $sent ) ) : wp_date( get_option( 'date_format' ), $sent );
	?>
	<tr<?php echo $message['is_new'] ? ' class="is-new"' : ''; ?>>
		<?php /* translators: %s: name of the visitor. */ ?>
		<td class="check-column"><input type="checkbox" name="messages[]" value="<?php echo (int) $message['id']; ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Tick the message from %s', 'egnitech-one' ), $message['name'] ) ); ?>" /></td>
		<th scope="row">
			<a href="<?php echo esc_url( egnitech_one_messages_url( array( 'id' => (int) $message['id'] ) ) ); ?>"><?php echo esc_html( $message['name'] ); ?></a>
			<?php if ( $message['is_new'] ) : ?>
				<span class="egnitech-tag egnitech-tag--on"><?php esc_html_e( 'New', 'egnitech-one' ); ?></span>
			<?php endif; ?>
			<?php if ( egnitech_one_is_message_unsent( $message ) ) : ?>
				<span class="egnitech-tag egnitech-tag--warn"><?php esc_html_e( 'Email failed', 'egnitech-one' ); ?></span>
			<?php endif; ?>
			<span class="egnitech-messages__address"><?php echo esc_html( $message['email'] ); ?></span>
		</th>
		<td class="egnitech-messages__words"><?php echo esc_html( mb_substr( $message['message'], 0, 200 ) ); ?></td>
		<td class="egnitech-messages__when"><time datetime="<?php echo esc_attr( gmdate( 'c', $sent ) ); ?>"><?php echo esc_html( $when ); ?></time></td>
	</tr>
	<?php
}

/**
 * Print one message, whole, with the ways to answer it.
 */
function egnitech_one_render_message( int $id ): void {
	global $wpdb;
	$message = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', egnitech_one_messages_table(), $id ), ARRAY_A );

	echo '<p class="egnitech-message__back"><a href="' . esc_url( egnitech_one_messages_url() ) . '">&larr; ' . esc_html__( 'All messages', 'egnitech-one' ) . '</a></p>';
	if ( ! $message ) {
		echo '<div class="egnitech-card">';
		egnitech_one_render_nothing( __( 'This message has been deleted.', 'egnitech-one' ) );
		echo '</div>';
		return;
	}

	$name   = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
	$mailto = 'mailto:' . str_replace( '%40', '@', rawurlencode( $message['email'] ) );
	$phone  = preg_replace( '/[^0-9+]/', '', $message['phone'] );
	?>
	<article class="egnitech-card egnitech-message">
		<h2><?php echo esc_html( $message['name'] ); ?></h2>
		<p class="egnitech-message__facts">
			<a href="<?php echo esc_url( $mailto ); ?>"><?php echo esc_html( $message['email'] ); ?></a>
			<?php if ( '' !== $message['phone'] ) : ?>
				<span><?php echo esc_html( $message['phone'] ); ?></span>
			<?php endif; ?>
			<span><?php echo esc_html( wp_date( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), strtotime( $message['sent_at'] . ' UTC' ) ) ); ?></span>
		</p>
		<div class="egnitech-message__text"><?php echo esc_html( $message['message'] ); ?></div>
		<?php if ( egnitech_one_is_message_unsent( $message ) ) : ?>
			<p class="egnitech-message__warning">
				<?php if ( current_user_can( 'manage_options' ) && $message['not_emailed'] ) : ?>
					<?php /* translators: %s: email addresses. */ ?>
					<?php echo esc_html( sprintf( __( 'This message could not be emailed to %s.', 'egnitech-one' ), $message['not_emailed'] ) ); ?>
				<?php else : ?>
					<?php esc_html_e( 'An email about this message could not be sent.', 'egnitech-one' ); ?>
				<?php endif; ?>
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a href="<?php echo esc_url( egnitech_one_options_url( egnitech_one_setting_id( EGNITECH_ONE_MESSAGE_EMAILS_OPTION ) ) ); ?>"><?php esc_html_e( 'Check the addresses', 'egnitech-one' ); ?></a> &middot;
					<a href="<?php echo esc_url( egnitech_one_options_url( 'setting-smtp-enabled' ) ); ?>"><?php esc_html_e( 'Check Email delivery', 'egnitech-one' ); ?></a>
				<?php endif; ?>
			</p>
		<?php endif; ?>
		<form class="egnitech-messages__bar" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="egnitech_one_messages" />
			<input type="hidden" name="messages[]" value="<?php echo (int) $message['id']; ?>" />
			<?php wp_nonce_field( 'egnitech_one_messages' ); ?>
			<?php /* translators: %s: name of the site. */ ?>
			<a class="egnitech-btn egnitech-btn--primary" href="<?php echo esc_url( $mailto . '?subject=' . rawurlencode( sprintf( __( 'Your message to %s', 'egnitech-one' ), $name ) ) ); ?>"><?php esc_html_e( 'Reply by email', 'egnitech-one' ); ?></a>
			<?php if ( strlen( $phone ) >= 8 ) : ?>
				<a class="egnitech-btn" href="<?php echo esc_url( 'https://wa.me/' . egnitech_one_whatsapp_digits( $phone ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WhatsApp', 'egnitech-one' ); ?></a>
				<a class="egnitech-btn" href="<?php echo esc_url( 'tel:' . $phone ); ?>"><?php esc_html_e( 'Call', 'egnitech-one' ); ?></a>
			<?php endif; ?>
			<button type="submit" name="do" value="new" class="egnitech-btn egnitech-btn--quiet"><?php esc_html_e( 'Mark as new', 'egnitech-one' ); ?></button>
			<?php egnitech_one_render_delete_button( __( 'Delete this message? This cannot be undone.', 'egnitech-one' ) ); ?>
		</form>
	</article>
	<?php
}

/**
 * Print the button that deletes, for administrators.
 *
 * @param string $question What it asks first.
 */
function egnitech_one_render_delete_button( string $question ): void {
	if ( current_user_can( 'manage_options' ) ) {
		printf( '<button type="submit" name="do" value="delete" class="egnitech-btn egnitech-btn--quiet egnitech-btn--danger" onclick="return confirm( \'%1$s\' )">%2$s</button>', esc_js( $question ), esc_html__( 'Delete', 'egnitech-one' ) );
	}
}

/**
 * Whether an email about a message did not leave. Five minutes without a result count as that too: then
 * the server stopped before the mail service answered.
 *
 * @param array<string, string|null> $message A row of the messages table.
 */
function egnitech_one_is_message_unsent( array $message ): bool {
	return null === $message['not_emailed'] ? strtotime( $message['sent_at'] . ' UTC' ) < time() - 5 * MINUTE_IN_SECONDS : '' !== $message['not_emailed'];
}

/**
 * Print the page while there is no message yet: where they come from.
 */
function egnitech_one_render_no_messages(): void {
	$page = egnitech_one_contact_page_url();

	egnitech_one_card_start( __( 'No messages yet', 'egnitech-one' ) );
	echo '<div class="egnitech-message__facts">';
	if ( '' !== $page ) {
		echo '<p>' . esc_html__( 'They arrive here as soon as somebody sends the form.', 'egnitech-one' ) . '</p><a href="' . esc_url( $page ) . '">' . esc_html__( 'See your Contact Us page', 'egnitech-one' ) . '</a>';
	} else {
		echo '<p>' . esc_html( egnitech_one_contact_page_steps() ) . '</p>';
	}
	echo '</div>';
	egnitech_one_card_end();
}
