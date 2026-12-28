<?php
declare(strict_types=1);

/**
 * Email log and WordPress's own privacy tools: Tools > Export and Erase Personal Data find the emails to
 * and about a person too, and the guide in Settings > Privacy has words about them.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @param array<string, array<string, mixed>> $exporters WordPress's list.
 * @return array<string, array<string, mixed>>
 */
function egnitech_one_add_email_log_exporter( array $exporters ): array {
	$exporters['egnitech-one-email-log'] = array(
		'exporter_friendly_name' => __( 'Email log', 'egnitech-one' ),
		'callback'               => 'egnitech_one_export_email_log',
	);
	return $exporters;
}
add_filter( 'wp_privacy_personal_data_exporters', 'egnitech_one_add_email_log_exporter' );

/**
 * @param array<string, array<string, mixed>> $erasers WordPress's list.
 * @return array<string, array<string, mixed>>
 */
function egnitech_one_add_email_log_eraser( array $erasers ): array {
	$erasers['egnitech-one-email-log'] = array(
		'eraser_friendly_name' => __( 'Email log', 'egnitech-one' ),
		'callback'             => 'egnitech_one_erase_email_log',
	);
	return $erasers;
}
add_filter( 'wp_privacy_personal_data_erasers', 'egnitech_one_add_email_log_eraser' );

/**
 * The emails to one address, and the shop's copies about that person, which answer to it: their subject can
 * hold the name. The database finds an address inside longer ones too (ann@ in joann@), so each is compared
 * again.
 *
 * @return list<array<string, string|null>>|null Null when the database could not be asked.
 */
function egnitech_one_emails_about( string $address ): ?array {
	global $wpdb;
	if ( ! egnitech_one_has_email_tables() ) {
		return array();
	}
	$like = '%' . $wpdb->esc_like( $address ) . '%';
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE recipients LIKE %s OR reply_to LIKE %s ORDER BY id', egnitech_one_email_table( 'log' ), $like, $like ), ARRAY_A );
	if ( '' !== $wpdb->last_error ) {
		return null;
	}
	return array_values( array_filter( $rows, static fn( array $row ): bool => in_array( strtolower( $address ), preg_split( '/[\s,<>]+/', strtolower( $row['recipients'] . ',' . $row['reply_to'] ) ), true ) ) );
}

/**
 * The emails to and about one person, for the file WordPress makes.
 *
 * @return array{data: list<array<string, mixed>>, done: bool}|WP_Error
 */
function egnitech_one_export_email_log( string $address ): array|WP_Error {
	$rows = egnitech_one_emails_about( $address );
	if ( null === $rows ) {
		return new WP_Error( 'egnitech_one_email_log', __( 'The email log could not be read. Please try again.', 'egnitech-one' ) );
	}

	$items = array();
	foreach ( $rows as $row ) {
		$items[] = array(
			'group_id'    => 'egnitech-one-email-log',
			'group_label' => __( 'Emails to you and about you', 'egnitech-one' ),
			'item_id'     => 'egnitech-one-email-' . $row['id'],
			'data'        => array(
				array( 'name' => __( 'Sent (UTC)', 'egnitech-one' ), 'value' => $row['sent_at'] ),
				array( 'name' => __( 'Subject', 'egnitech-one' ), 'value' => esc_html( $row['subject'] ) ),
			),
		);
	}
	return array( 'data' => $items, 'done' => true );
}

/**
 * Take the emails to and about one person out of the list. The counts hold no addresses and stay.
 *
 * @return array{items_removed: int, items_retained: bool, messages: list<string>, done: bool}
 */
function egnitech_one_erase_email_log( string $address ): array {
	global $wpdb;
	$rows    = egnitech_one_emails_about( $address );
	$ids     = array_map( 'intval', array_column( (array) $rows, 'id' ) );
	$removed = $ids ? $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id IN (' . implode( ',', $ids ) . ')', egnitech_one_email_table( 'log' ) ) ) : 0; // phpcs:ignore WordPress.DB.PreparedSQL -- whole numbers only.
	$is_done = null !== $rows && false !== $removed;
	return array(
		'items_removed'  => (int) $removed,
		'items_retained' => ! $is_done,
		'messages'       => $is_done ? array() : array( __( 'The email log could not be cleaned. Please try again.', 'egnitech-one' ) ),
		'done'           => true,
	);
}

/**
 * When all is erased, WordPress emails the person that it is done. Keep that email out of the log too: it is
 * still waiting to be written.
 */
function egnitech_one_forget_erased_person( int $request_id ): void {
	$request = wp_get_user_request( $request_id );
	foreach ( $request ? egnitech_one_emails_to_log() : array() as $email ) {
		if ( egnitech_one_bare_address( $email['recipients'] ) !== strtolower( $request->email ) ) {
			egnitech_one_emails_to_log( $email );
		}
	}
}
add_action( 'wp_privacy_personal_data_erased', 'egnitech_one_forget_erased_person', 20 );

/**
 * Offer words for the site's privacy policy, in WordPress's own guide (Settings > Privacy).
 */
function egnitech_one_suggest_email_log_policy(): void {
	/* translators: %s: number of emails. */
	$text = sprintf( __( 'When our website sends you an email, or when your order or message is emailed to us, we note your email address, the subject and the time, so that we can see whether the email went out. We keep this for the last %s emails our website sent.', 'egnitech-one' ), number_format_i18n( EGNITECH_ONE_EMAIL_LOG_LIMIT ) );
	wp_add_privacy_policy_content( 'EgniTech One', wpautop( esc_html( $text ) ) );
}
add_action( 'admin_init', 'egnitech_one_suggest_email_log_policy' );
