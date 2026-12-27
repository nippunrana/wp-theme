<?php
declare(strict_types=1);

/**
 * Contact messages and WordPress's own privacy tools: Tools > Export and Erase Personal Data find a
 * person's messages too, and the guide in Settings > Privacy has words about them.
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
function egnitech_one_add_message_exporter( array $exporters ): array {
	$exporters['egnitech-one-messages'] = array(
		'exporter_friendly_name' => __( 'Contact messages', 'egnitech-one' ),
		'callback'               => 'egnitech_one_export_messages',
	);
	return $exporters;
}
add_filter( 'wp_privacy_personal_data_exporters', 'egnitech_one_add_message_exporter' );

/**
 * @param array<string, array<string, mixed>> $erasers WordPress's list.
 * @return array<string, array<string, mixed>>
 */
function egnitech_one_add_message_eraser( array $erasers ): array {
	$erasers['egnitech-one-messages'] = array(
		'eraser_friendly_name' => __( 'Contact messages', 'egnitech-one' ),
		'callback'             => 'egnitech_one_erase_messages',
	);
	return $erasers;
}
add_filter( 'wp_privacy_personal_data_erasers', 'egnitech_one_add_message_eraser' );

/**
 * Everything one address has sent, for the file WordPress makes.
 *
 * @return array{data: list<array<string, mixed>>, done: bool}
 */
function egnitech_one_export_messages( string $email ): array {
	global $wpdb;
	$rows  = egnitech_one_has_messages_table() ? $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE email = %s ORDER BY id', egnitech_one_messages_table(), $email ), ARRAY_A ) : array();
	$names = array(
		'sent_at' => __( 'Sent (UTC)', 'egnitech-one' ),
		'name'    => __( 'Name', 'egnitech-one' ),
		'email'   => __( 'Email', 'egnitech-one' ),
		'phone'   => __( 'Phone', 'egnitech-one' ),
		'message' => __( 'Message', 'egnitech-one' ),
	);

	$items = array();
	foreach ( $rows as $row ) {
		$data = array();
		foreach ( $names as $column => $name ) {
			$data[] = array( 'name' => $name, 'value' => nl2br( esc_html( $row[ $column ] ) ) );
		}
		$items[] = array(
			'group_id'    => 'egnitech-one-messages',
			'group_label' => __( 'Contact messages', 'egnitech-one' ),
			'item_id'     => 'egnitech-one-message-' . $row['id'],
			'data'        => $data,
		);
	}
	return array( 'data' => $items, 'done' => true );
}

/**
 * Delete everything one address has sent.
 *
 * @return array{items_removed: int, items_retained: bool, messages: list<string>, done: bool}
 */
function egnitech_one_erase_messages( string $email ): array {
	global $wpdb;
	$removed = egnitech_one_has_messages_table() ? $wpdb->delete( egnitech_one_messages_table(), array( 'email' => $email ), '%s' ) : 0;
	return array(
		'items_removed'  => (int) $removed,
		'items_retained' => false === $removed,
		'messages'       => false === $removed ? array( __( 'The contact messages could not be deleted. Please try again.', 'egnitech-one' ) ) : array(),
		'done'           => true,
	);
}

/**
 * Offer words for the site's privacy policy, in WordPress's own guide (Settings > Privacy).
 */
function egnitech_one_suggest_messages_policy(): void {
	wp_add_privacy_policy_content( 'EgniTech One', wpautop( esc_html__( 'When you send us a message with the form on our contact page, we keep your name, your email address, your phone number if you give one, and what you wrote, so that we can answer you. The message is stored on our website and emailed to us. You can ask us to delete it.', 'egnitech-one' ) ) );
}
add_action( 'admin_init', 'egnitech_one_suggest_messages_policy' );
