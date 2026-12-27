<?php
declare(strict_types=1);

/**
 * Contact messages: the database table that keeps them, who may read them, and who gets them by email.
 *
 * Rules: docs/built-systems/contact-page.md.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Theme Options setting: the roles that may read messages, besides administrators. */
const EGNITECH_ONE_MESSAGE_ROLES_OPTION = 'egnitech_one_message_roles';

/** Theme Options setting: the addresses that get every message by email, besides the administrator's. */
const EGNITECH_ONE_MESSAGE_EMAILS_OPTION = 'egnitech_one_message_emails';

/** How many of those there can be at most: the owner's decision. */
const EGNITECH_ONE_MESSAGE_EMAILS_LIMIT = 5;

/** What a user needs to read messages. No role holds it: see egnitech_one_grant_message_reading(). */
const EGNITECH_ONE_READ_MESSAGES = 'egnitech_one_read_messages';

/** The messages' own page in wp-admin. */
const EGNITECH_ONE_MESSAGES_PAGE = 'egnitech-one-messages';

const EGNITECH_ONE_MESSAGES_DB_OPTION = 'egnitech_one_messages_db';

/** Raise this with every change to the table: it is updated the next time it is needed. */
const EGNITECH_ONE_MESSAGES_DB_VERSION = '1';

/* ----- The table ----- */

/**
 * The full name of the table.
 */
function egnitech_one_messages_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'egnitech_one_messages';
}

/**
 * Create the table, or bring it up to date.
 *
 * "not_emailed" holds the addresses the email about the message could not be sent to. It is NULL until
 * all of them have been tried.
 *
 * @return bool Whether the database did it. If not, the next use tries again.
 */
function egnitech_one_prepare_messages_table(): bool {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = egnitech_one_messages_table();
	$collate = $wpdb->get_charset_collate();

	// dbDelta() is particular: one column a line, and two spaces after PRIMARY KEY.
	dbDelta(
		"CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		name varchar(100) NOT NULL DEFAULT '',
		email varchar(191) NOT NULL DEFAULT '',
		phone varchar(40) NOT NULL DEFAULT '',
		message text NOT NULL,
		is_new tinyint(3) unsigned NOT NULL DEFAULT 1,
		not_emailed text DEFAULT NULL,
		sent_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY is_new (is_new),
		KEY email (email)
		) {$collate};"
	);

	if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $table, 'not_emailed' ) ) ) {
		return false;
	}
	update_option( EGNITECH_ONE_MESSAGES_DB_OPTION, EGNITECH_ONE_MESSAGES_DB_VERSION );
	return true;
}

/**
 * Whether there is a table to read, brought up to date after a theme update. It is made for the
 * first message, so without one there are no messages.
 */
function egnitech_one_has_messages_table(): bool {
	$version = (string) egnitech_one_get_option( EGNITECH_ONE_MESSAGES_DB_OPTION, '' );
	return EGNITECH_ONE_MESSAGES_DB_VERSION === $version || ( '' !== $version && egnitech_one_prepare_messages_table() );
}

/**
 * Save a message.
 *
 * @param array{name: string, email: string, phone: string, message: string} $message The message, checked.
 * @return int The message's id, or 0 when the database could not save it.
 */
function egnitech_one_save_message( array $message ): int {
	global $wpdb;
	$table = egnitech_one_messages_table();
	$row   = $message + array( 'sent_at' => gmdate( 'Y-m-d H:i:s' ) );

	if ( ! egnitech_one_has_messages_table() ) {
		egnitech_one_prepare_messages_table();
	}
	// The second try is for a site that came back from a backup without this table.
	$is_saved = $wpdb->insert( $table, $row ) || ( egnitech_one_prepare_messages_table() && $wpdb->insert( $table, $row ) );
	return $is_saved ? (int) $wpdb->insert_id : 0;
}

/**
 * How many messages nobody has opened yet.
 */
function egnitech_one_count_new_messages(): int {
	global $wpdb;
	return egnitech_one_has_messages_table() ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE is_new = 1', egnitech_one_messages_table() ) ) : 0;
}

/**
 * The address of the messages page, with these filters.
 *
 * @param array<string, string|int> $filters Name => value; empty ones are left out.
 */
function egnitech_one_messages_url( array $filters = array() ): string {
	$filters = array_filter( $filters, static fn( string|int $value ): bool => '' !== $value && 0 !== $value );
	return add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $filters ) ), admin_url( 'admin.php?page=' . EGNITECH_ONE_MESSAGES_PAGE ) );
}

/* ----- Who gets them by email ----- */

/**
 * Clean the list of addresses: whole ones only, each once, without the administrator's, who gets every
 * message anyway. Runs on save and again on every read.
 *
 * @param mixed $emails A list of texts, each with one address or several.
 * @return list<string>
 */
function egnitech_one_sanitize_message_emails( mixed $emails ): array {
	$emails = preg_split( '/[\s,;]+/', strtolower( implode( ' ', array_filter( (array) $emails, 'is_string' ) ) ) );
	$emails = array_diff( array_unique( array_filter( $emails, 'is_email' ) ), array( strtolower( get_option( 'admin_email' ) ) ) );
	return array_slice( $emails, 0, EGNITECH_ONE_MESSAGE_EMAILS_LIMIT );
}

/* ----- Who may read them ----- */

/**
 * The roles Theme Options offers. Not those that may do everything, which read messages anyway, and
 * not the two that anybody gets by signing up.
 *
 * @return array<string, string> Name by role.
 */
function egnitech_one_message_role_choices(): array {
	$choices = array();
	foreach ( wp_roles()->roles as $role => $details ) {
		if ( empty( $details['capabilities']['manage_options'] ) && ! in_array( $role, array( 'subscriber', 'customer' ), true ) ) {
			$choices[ $role ] = translate_user_role( $details['name'] );
		}
	}
	return $choices;
}

/**
 * Clean the list of roles. Runs on save and again on every read.
 *
 * @return list<string>
 */
function egnitech_one_sanitize_message_roles( mixed $roles ): array {
	return is_array( $roles ) ? array_values( array_intersect( array_keys( egnitech_one_message_role_choices() ), $roles ) ) : array();
}

/**
 * Let administrators and the roles chosen in Theme Options read messages. This is worked out on each
 * request and never written into a role, so unticking a role takes the right away at once.
 *
 * @param array<string, bool> $allowed   What the user may do.
 * @param list<string>        $asked     What is being asked for.
 * @param array<int, mixed>   $arguments Not used.
 * @param WP_User             $user      The user.
 * @return array<string, bool>
 */
function egnitech_one_grant_message_reading( array $allowed, array $asked, array $arguments, WP_User $user ): array {
	if ( in_array( EGNITECH_ONE_READ_MESSAGES, $asked, true ) ) {
		$chosen = egnitech_one_sanitize_message_roles( egnitech_one_get_option( EGNITECH_ONE_MESSAGE_ROLES_OPTION, array() ) );

		$allowed[ EGNITECH_ONE_READ_MESSAGES ] = ! empty( $allowed['manage_options'] ) || array() !== array_intersect( $user->roles, $chosen );
	}
	return $allowed;
}
add_filter( 'user_has_cap', 'egnitech_one_grant_message_reading', 10, 4 );

/**
 * WooCommerce keeps roles that cannot edit posts out of wp-admin. One chosen to read messages has to
 * get in.
 *
 * @param mixed $is_kept_out Whether WooCommerce sends this user away.
 */
function egnitech_one_let_message_readers_in( mixed $is_kept_out ): bool {
	return $is_kept_out && ! current_user_can( EGNITECH_ONE_READ_MESSAGES );
}
add_filter( 'woocommerce_prevent_admin_access', 'egnitech_one_let_message_readers_in' );
