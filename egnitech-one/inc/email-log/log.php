<?php
declare(strict_types=1);

/**
 * Email log: writes down every email the site sends or fails to send, and counts them.
 *
 * It listens to wp_mail(), so it sees every email of WordPress, WooCommerce, the theme and plugins, with
 * SMTP on or off. Rules: docs/built-systems/email-log.md.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** How many emails the list keeps: the owner's decision. The counts go back further. */
const EGNITECH_ONE_EMAIL_LOG_LIMIT = 1000;

/** The log's own page in wp-admin. */
const EGNITECH_ONE_EMAIL_LOG_PAGE = 'egnitech-one-email-log';

const EGNITECH_ONE_EMAIL_LOG_DB_OPTION = 'egnitech_one_email_log_db';

/** Raise this with every change to the tables: they are updated the next time they are needed. */
const EGNITECH_ONE_EMAIL_LOG_DB_VERSION = '1';

/* ----- The tables ----- */

/**
 * The full name of one of the two tables.
 *
 * @param string $table "log" or "counts".
 */
function egnitech_one_email_table( string $table ): string {
	global $wpdb;
	return $wpdb->prefix . 'egnitech_one_email_' . $table;
}

/**
 * Create the tables, or bring them up to date.
 *
 * "error" is NULL for an email that went out. "is_new" marks a failed one nobody has seen yet. "reply_to" ties
 * the shop's own copies to the customer they are about, for privacy.php. The counts have a row for each hour
 * in which an email was sent, because the list forgets.
 *
 * @return bool Whether the database did it. If not, the next use tries again.
 */
function egnitech_one_prepare_email_tables(): bool {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$log     = egnitech_one_email_table( 'log' );
	$counts  = egnitech_one_email_table( 'counts' );
	$collate = $wpdb->get_charset_collate();

	// dbDelta() is particular: one column a line, and two spaces after PRIMARY KEY.
	dbDelta(
		"CREATE TABLE {$log} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		recipients text NOT NULL,
		reply_to text NOT NULL,
		subject text NOT NULL,
		error text DEFAULT NULL,
		is_new tinyint(3) unsigned NOT NULL DEFAULT 0,
		sent_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY is_new (is_new)
		) {$collate};"
	);
	dbDelta(
		"CREATE TABLE {$counts} (
		hour datetime NOT NULL,
		sent int(10) unsigned NOT NULL DEFAULT 0,
		failed int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (hour)
		) {$collate};"
	);

	foreach ( array( $log => 'sent_at', $counts => 'failed' ) as $table => $column ) {
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $table, $column ) ) ) {
			return false;
		}
	}
	update_option( EGNITECH_ONE_EMAIL_LOG_DB_OPTION, EGNITECH_ONE_EMAIL_LOG_DB_VERSION );
	return true;
}

/**
 * Whether this version's tables are in place. They are made for the first email.
 */
function egnitech_one_has_email_tables(): bool {
	return EGNITECH_ONE_EMAIL_LOG_DB_VERSION === egnitech_one_get_option( EGNITECH_ONE_EMAIL_LOG_DB_OPTION, '' );
}

/* ----- Writing it down ----- */

/**
 * The mail service, or without SMTP the web server, took an email. WordPress says so too when it left out
 * an address it could not read, as long as one other was fine. That counts as failed here.
 *
 * @param mixed $mail What wp_mail() was given. Plugins call this action too, with whatever they like.
 */
function egnitech_one_log_sent_email( mixed $mail ): void {
	$mail     = (array) $mail;
	$left_out = egnitech_one_left_out_addresses( $mail );
	/* translators: %s: email addresses. */
	egnitech_one_log_email( $mail, $left_out ? sprintf( __( 'Not sent to %s: not a valid email address.', 'egnitech-one' ), implode( ', ', $left_out ) ) : null );
}
add_action( 'wp_mail_succeeded', 'egnitech_one_log_sent_email' );

/**
 * An email did not go out.
 *
 * @param mixed $problem A WP_Error with the reason, and what wp_mail() was given as its data.
 */
function egnitech_one_log_failed_email( mixed $problem ): void {
	if ( ! $problem instanceof WP_Error ) {
		return;
	}
	$mail    = (array) $problem->get_error_data();
	$mailer  = egnitech_one_mailer_of( $mail );
	$message = $problem->get_error_message();
	$error   = is_scalar( $message ) ? (string) $message : '';

	// PHPMailer keeps what the mail server answered to itself where it says "Data not accepted".
	if ( $mailer && 'smtp' === $mailer->Mailer ) {
		$answer = trim( (string) ( $mailer->getSMTPInstance()->getError()['detail'] ?? '' ) );
		$error .= '' === $answer || str_contains( $error, $answer ) ? '' : ' ' . $answer;
	}
	egnitech_one_log_email( $mail, $error );
}
add_action( 'wp_mail_failed', 'egnitech_one_log_failed_email' );

/**
 * WordPress's mailer, if it still holds this email. A plugin that sends in its own way leaves there whatever
 * went out before.
 *
 * @param array<mixed> $mail What wp_mail() was given.
 */
function egnitech_one_mailer_of( array $mail ): ?PHPMailer\PHPMailer\PHPMailer {
	global $phpmailer;
	$subject = $mail['subject'] ?? null;
	return $phpmailer instanceof PHPMailer\PHPMailer\PHPMailer && is_scalar( $subject ) && trim( (string) $subject ) === trim( $phpmailer->Subject ) ? $phpmailer : null;
}

/**
 * Everybody an email was meant for, copies included. The main addresses are those given to wp_mail(): the
 * mailer leaves out one it cannot read, and that is the one that matters here. WordPress hands on the
 * copies to the mailer only.
 *
 * @param array<mixed> $mail What wp_mail() was given.
 * @return list<string>
 */
function egnitech_one_asked_recipients( array $mail ): array {
	$mailer = egnitech_one_mailer_of( $mail );
	$copies = $mailer ? array_column( array_merge( $mailer->getCcAddresses(), $mailer->getBccAddresses() ), 0 ) : array();
	$to     = array_filter( (array) ( $mail['to'] ?? array() ), 'is_string' );
	return array_values( array_unique( array_filter( array_map( 'trim', array_merge( $to, $copies ) ) ) ) );
}

/**
 * The address alone: "Ann <Ann@example.com>" is "ann@example.com".
 */
function egnitech_one_bare_address( string $recipient ): string {
	return strtolower( preg_match( '/<([^>]+)>/', $recipient, $match ) ? trim( $match[1] ) : $recipient );
}

/**
 * Whom an email that went out was not sent to.
 *
 * @param array<mixed> $mail What wp_mail() was given.
 * @return list<string>
 */
function egnitech_one_left_out_addresses( array $mail ): array {
	$mailer = egnitech_one_mailer_of( $mail );
	if ( ! $mailer ) {
		return array();
	}
	$sent_to = $mailer->getAllRecipientAddresses(); // Keyed by address, a domain like münchen.de in its ASCII form.
	return array_values( array_filter( egnitech_one_asked_recipients( $mail ), static fn( string $recipient ): bool => ! isset( $sent_to[ strtolower( $mailer->punyencodeAddress( egnitech_one_bare_address( $recipient ) ) ) ] ) ) );
}

/**
 * Note an email for the log. Never its text: that can hold a link that logs in.
 *
 * It reaches the database at the end of the request. An order may be half saved now, and writing would keep
 * other customers waiting until it is done, or be undone with it.
 *
 * @param array<mixed> $mail  What wp_mail() was given.
 * @param string|null  $error Why it failed, or null when it went out.
 */
function egnitech_one_log_email( array $mail, ?string $error ): void {
	$mailer = egnitech_one_mailer_of( $mail );
	egnitech_one_emails_to_log(
		array(
			'recipients' => implode( ', ', egnitech_one_asked_recipients( $mail ) ),
			'reply_to'   => $mailer ? implode( ', ', array_column( $mailer->getReplyToAddresses(), 0 ) ) : '',
			'subject'    => is_scalar( $mail['subject'] ?? null ) ? (string) $mail['subject'] : '',
			'error'      => $error,
			'sent_at'    => gmdate( 'Y-m-d H:i:s' ),
		)
	);
}

/**
 * This request's emails that are not in the database yet.
 *
 * @param array<string, string|null>|null $email Add this one. Without one, all are handed over and forgotten.
 * @return list<array<string, string|null>>
 */
function egnitech_one_emails_to_log( ?array $email = null ): array {
	static $waiting = array();
	if ( null !== $email ) {
		$waiting[] = $email;
		return array();
	}
	$emails  = $waiting;
	$waiting = array();
	return $emails;
}

/**
 * Write this request's emails into the counts and the list. Last of all, because plugins send emails at the
 * end of a request too. Nothing in here may stop or print anything.
 */
function egnitech_one_write_email_log(): void {
	global $wpdb;
	$emails = egnitech_one_emails_to_log();
	if ( ! $emails ) {
		return;
	}
	$was_quiet = $wpdb->suppress_errors();
	if ( egnitech_one_has_email_tables() || egnitech_one_prepare_email_tables() ) {
		foreach ( $emails as $email ) {
			foreach ( array( 'egnitech_one_count_email', 'egnitech_one_list_email' ) as $write ) {
				// The second try is for a site that came back from a backup without this table.
				$write( $email ) || ( egnitech_one_prepare_email_tables() && $write( $email ) );
			}
		}
	}
	$wpdb->suppress_errors( $was_quiet );
}
add_action( 'shutdown', 'egnitech_one_write_email_log', PHP_INT_MAX );

/**
 * Add an email to the count of its hour. The database adds up, so that emails sent at the same moment
 * all count.
 *
 * @param array<string, string|null> $email From egnitech_one_log_email().
 */
function egnitech_one_count_email( array $email ): bool {
	global $wpdb;
	$sent   = (int) ( null === $email['error'] );
	$failed = 1 - $sent;
	return false !== $wpdb->query(
		$wpdb->prepare(
			'INSERT INTO %i (hour, sent, failed) VALUES (%s, %d, %d) ON DUPLICATE KEY UPDATE sent = sent + %d, failed = failed + %d',
			egnitech_one_email_table( 'counts' ),
			substr( $email['sent_at'], 0, 13 ) . ':00:00',
			$sent,
			$failed,
			$sent,
			$failed
		)
	);
}

/**
 * Add an email to the list, and drop what is beyond its limit.
 *
 * @param array<string, string|null> $email From egnitech_one_log_email().
 */
function egnitech_one_list_email( array $email ): bool {
	global $wpdb;
	$table = egnitech_one_email_table( 'log' );
	$row   = array(
		'is_new'  => (int) ( null !== $email['error'] ),
		'sent_at' => $email['sent_at'],
	);
	foreach ( array( 'recipients', 'reply_to', 'subject', 'error' ) as $column ) {
		$text = $email[ $column ];
		if ( null !== $text ) {
			// Addresses stay whole, or privacy.php would not find them. The column holds about 2,000 of them.
			$text = in_array( $column, array( 'recipients', 'reply_to' ), true ) ? $text : mb_substr( $text, 0, 1000 );
			// WordPress refuses a whole row for one character the table cannot hold, such as an emoji in an
			// older database or a letter from a mail server's own alphabet.
			$text = $wpdb->strip_invalid_text_for_column( $table, $column, $text );
		}
		if ( is_wp_error( $text ) ) {
			return false;
		}
		$row[ $column ] = $text;
	}
	if ( ! $wpdb->insert( $table, $row ) ) {
		return false;
	}

	$beyond = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i ORDER BY id DESC LIMIT 1 OFFSET %d', $table, EGNITECH_ONE_EMAIL_LOG_LIMIT ) );
	if ( $beyond ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id <= %d', $table, $beyond ) );
	}
	return true;
}

/* ----- Reading it ----- */

/**
 * How many emails went out and failed in the last so many seconds, or since the log began.
 *
 * The counts are kept by the hour, so a period starts with the full hour it reaches into.
 *
 * @return array{sent: int, failed: int}
 */
function egnitech_one_count_emails( int $seconds = 0 ): array {
	global $wpdb;
	$from = $seconds > 0 ? gmdate( 'Y-m-d H:00:00', time() - $seconds ) : '1970-01-01 00:00:00';
	$row  = $wpdb->get_row( $wpdb->prepare( 'SELECT SUM(sent) AS sent, SUM(failed) AS failed FROM %i WHERE hour >= %s', egnitech_one_email_table( 'counts' ), $from ), ARRAY_A );
	return array(
		'sent'   => (int) ( $row['sent'] ?? 0 ),
		'failed' => (int) ( $row['failed'] ?? 0 ),
	);
}

/**
 * How many failed emails nobody has seen yet.
 */
function egnitech_one_count_new_failures(): int {
	global $wpdb;
	return egnitech_one_has_email_tables() ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE is_new = 1', egnitech_one_email_table( 'log' ) ) ) : 0;
}

/**
 * The address of the log, with these filters.
 *
 * @param array<string, string> $filters Name => value; empty ones are left out.
 */
function egnitech_one_email_log_url( array $filters = array() ): string {
	return add_query_arg( array_map( 'rawurlencode', array_filter( $filters, 'strlen' ) ), admin_url( 'admin.php?page=' . EGNITECH_ONE_EMAIL_LOG_PAGE ) );
}
