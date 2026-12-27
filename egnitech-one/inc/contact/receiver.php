<?php
declare(strict_types=1);

/**
 * Contact messages: what happens when the form is sent. The fields are checked, then the visitor
 * (Cloudflare Turnstile, or a small sum while that is off), the message is saved, and it is emailed to
 * the administrator and the addresses added in Theme Options.
 *
 * The form reports to addresses of its own, because nginx answers the page itself without PHP.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Longest message, in characters. */
const EGNITECH_ONE_MESSAGE_LIMIT = 5000;

/** How long a sum can be answered: a page may stay open for hours before its form is sent. */
const EGNITECH_ONE_SUM_LIFETIME = DAY_IN_SECONDS;

/**
 * Open the two addresses the form uses. Both are open to everyone and ask for no nonce: a nonce in a
 * page that nginx keeps would be out of date. The sum is asked for with POST as well, because nginx
 * never keeps the answer to that.
 */
function egnitech_one_register_message_routes(): void {
	$text = array(
		'type'    => 'string',
		'default' => '',
	);
	register_rest_route(
		'egnitech-one/v1',
		'/message',
		array(
			'methods'             => 'POST',
			'callback'            => 'egnitech_one_receive_message',
			'permission_callback' => '__return_true',
			'args'                => array_fill_keys( array( 'name', 'email', 'phone', 'message', 'sum', 'answer' ), $text ),
		)
	);
	register_rest_route(
		'egnitech-one/v1',
		'/message/sum',
		array(
			'methods'             => 'POST',
			'callback'            => 'egnitech_one_new_sum',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'egnitech_one_register_message_routes' );

/**
 * Take in one message.
 *
 * @param WP_REST_Request $request The form's fields.
 */
function egnitech_one_receive_message( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	$message = array(
		'name'    => egnitech_one_message_line( $request['name'], 100 ),
		'email'   => egnitech_one_message_line( $request['email'], 191 ),
		'phone'   => egnitech_one_message_line( $request['phone'], 40 ),
		'message' => egnitech_one_message_text( $request['message'] ),
	);

	$problems = egnitech_one_message_problems( $message );
	if ( $problems ) {
		return egnitech_one_refuse_message( __( 'Please check the marked fields.', 'egnitech-one' ), array( 'fields' => $problems ) );
	}

	// After the fields, because Cloudflare accepts an answer only once: a message sent back for a
	// missing name would use it up.
	$has_turnstile = egnitech_one_get_turnstile_settings()['enabled'];
	if ( $has_turnstile && ! egnitech_one_turnstile_verify( 'contact' ) ) {
		// With a sum it comes from a page opened before Turnstile was switched on, which has no check to complete.
		return egnitech_one_refuse_message( '' === $request['sum'] ? egnitech_one_turnstile_error_message() : __( 'This page is out of date. Please copy your message, reload the page and send it again.', 'egnitech-one' ) );
	}
	if ( ! $has_turnstile && ! egnitech_one_is_sum_solved( $request['sum'], $request['answer'] ) ) {
		$problem = '' === trim( $request['answer'] ) ? __( 'Please solve this sum.', 'egnitech-one' ) : __( 'That answer did not match. Please try this new sum.', 'egnitech-one' );
		return egnitech_one_refuse_message(
			$problem,
			array(
				'fields' => array( 'answer' => $problem ),
				'sum'    => egnitech_one_new_sum(),
			)
		);
	}

	$id = egnitech_one_save_message( $message );
	if ( ! $id ) {
		return egnitech_one_refuse_message( __( 'Something went wrong on our side, and your message was not sent. Please try again in a few minutes.', 'egnitech-one' ), array( 'status' => 500 ) );
	}
	if ( ! $has_turnstile ) {
		set_transient( egnitech_one_used_sum_key( $request['sum'] ), '1', EGNITECH_ONE_SUM_LIFETIME );
	}

	register_shutdown_function( 'egnitech_one_email_message', $id, $message );
	return new WP_REST_Response( null, 201 );
}

/**
 * The answer to a message that is not accepted.
 *
 * @param string               $text For the visitor to read.
 * @param array<string, mixed> $data "fields": what is wrong, by field. "sum": a new sum. "status": 400 unless given.
 */
function egnitech_one_refuse_message( string $text, array $data = array() ): WP_Error {
	return new WP_Error( 'egnitech_one_message_refused', $text, $data + array( 'status' => 400 ) );
}

/* ----- The fields ----- */

/**
 * What a visitor typed into the large field, as it was typed: only the characters nobody can see are
 * taken out. sanitize_textarea_field() would cut parts out of links and prices. It is escaped
 * wherever it is shown.
 */
function egnitech_one_message_text( string $text ): string {
	$text = str_replace( array( "\r\n", "\r" ), "\n", wp_check_invalid_utf8( $text ) );
	return trim( (string) preg_replace( '/[^\P{Cc}\n\t]/u', '', $text ) );
}

/**
 * The same for a field of one line, cut to a number of characters.
 */
function egnitech_one_message_line( string $text, int $limit ): string {
	return trim( mb_substr( (string) preg_replace( '/\s+/u', ' ', egnitech_one_message_text( $text ) ), 0, $limit ) );
}

/**
 * What is wrong with a message, by field. Empty when it can be sent.
 *
 * @param array{name: string, email: string, phone: string, message: string} $message The message.
 * @return array<string, string>
 */
function egnitech_one_message_problems( array $message ): array {
	$problems = array();
	if ( '' === $message['name'] ) {
		$problems['name'] = __( 'Please tell us your name.', 'egnitech-one' );
	}
	if ( '' === $message['email'] ) {
		$problems['email'] = __( 'Please add your email address, so that we can reply.', 'egnitech-one' );
	} elseif ( ! is_email( $message['email'] ) ) {
		$problems['email'] = __( 'This email address does not look right. Please check it.', 'egnitech-one' );
	}
	if ( '' === $message['message'] ) {
		$problems['message'] = __( 'Please write your message.', 'egnitech-one' );
	} elseif ( mb_strlen( $message['message'] ) > EGNITECH_ONE_MESSAGE_LIMIT ) {
		/* translators: %s: number of characters. */
		$problems['message'] = sprintf( __( 'Please shorten your message to %s characters.', 'egnitech-one' ), number_format_i18n( EGNITECH_ONE_MESSAGE_LIMIT ) );
	}
	return $problems;
}

/* ----- The sum ----- */

/**
 * A new sum of two or three numbers, with a signed note that lets the server know it again. The
 * answer is not in the note.
 *
 * @return array{text: string, note: string}
 */
function egnitech_one_new_sum(): array {
	$numbers = array();
	for ( $left = random_int( 2, 3 ); $left > 0; $left-- ) {
		$numbers[] = random_int( 1, 9 );
	}
	$note = bin2hex( random_bytes( 8 ) ) . '.' . ( time() + EGNITECH_ONE_SUM_LIFETIME );

	return array(
		/* translators: %s: a sum, such as 4 + 7. */
		'text' => sprintf( __( 'Quick check: what is %s?', 'egnitech-one' ), implode( ' + ', $numbers ) ),
		'note' => $note . '.' . egnitech_one_sign_sum( $note, (string) array_sum( $numbers ) ),
	);
}

/**
 * The signature under a sum's note. It holds for the right answer only.
 */
function egnitech_one_sign_sum( string $note, string $answer ): string {
	return hash_hmac( 'sha256', "$note.$answer", wp_salt( 'nonce' ) );
}

/**
 * Whether the answer solves the sum, which must be recent and good for one message only.
 *
 * @param string $note   From egnitech_one_new_sum().
 * @param string $answer What the visitor typed.
 */
function egnitech_one_is_sum_solved( string $note, string $answer ): bool {
	if ( 1 !== preg_match( '/^([0-9a-f]{16}\.(\d+))\.([0-9a-f]{64})$/D', $note, $part ) ) {
		return false;
	}
	return hash_equals( egnitech_one_sign_sum( $part[1], trim( $answer ) ), $part[3] )
		&& (int) $part[2] > time()
		&& false === get_transient( egnitech_one_used_sum_key( $note ) );
}

/**
 * Where it is noted that a sum has been used.
 */
function egnitech_one_used_sum_key( string $note ): string {
	return 'egnitech_one_sum_' . strtok( $note, '.' );
}

/* ----- The email ----- */

/**
 * Email a message to the site's administrator and to the addresses added in Theme Options, and note
 * those it could not be sent to.
 *
 * Each address gets an email of its own. With all of them in one, "Reply all" would show the visitor
 * everybody's address, and one refused address would make the whole email count as failed.
 *
 * It goes through wp_mail() and nothing else, because Theme Options > Email delivery sets the server,
 * the login and the sender for everything that function sends (inc/smtp-config.php).
 *
 * @param int                                                                $id      The saved message.
 * @param array{name: string, email: string, phone: string, message: string} $message What it says.
 */
function egnitech_one_email_message( int $id, array $message ): void {
	global $wpdb;

	// The visitor has the answer by now. Let them go, so that a slow mail server keeps nobody waiting.
	if ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	}

	/* translators: %s: name of the visitor. */
	$text  = sprintf( __( '%s wrote to you on your website:', 'egnitech-one' ), $message['name'] ) . "\n\n" . $message['message'] . "\n\n---\n";
	$text .= __( 'Name:', 'egnitech-one' ) . ' ' . $message['name'] . "\n";
	$text .= __( 'Email:', 'egnitech-one' ) . ' ' . $message['email'] . "\n";
	$text .= '' === $message['phone'] ? '' : __( 'Phone:', 'egnitech-one' ) . ' ' . $message['phone'] . "\n";
	/* translators: %s: name of the visitor. */
	$text .= "\n" . sprintf( __( 'To answer %s, reply to this email.', 'egnitech-one' ), $message['name'] ) . "\n";
	$text .= __( 'The message is also kept on your website:', 'egnitech-one' ) . "\n" . egnitech_one_messages_url( array( 'id' => $id ) ) . "\n";

	/* translators: 1: name of the site. 2: name of the visitor. */
	$subject = sprintf( __( '[%1$s] New message from %2$s', 'egnitech-one' ), wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES ), $message['name'] );
	$others  = egnitech_one_sanitize_message_emails( egnitech_one_get_option( EGNITECH_ONE_MESSAGE_EMAILS_OPTION, array() ) );
	$failed  = array();
	$is_down = false;
	foreach ( array( get_option( 'admin_email' ), ...$others ) as $address ) {
		$start = time();
		if ( $is_down || ! wp_mail( $address, $subject, $text, array( 'Reply-To: ' . $message['email'] ) ) ) {
			$failed[] = $address;
			// A mail server that does not answer takes minutes to fail. The rest would only wait for it again.
			$is_down = $is_down || time() - $start > 30;
		}
	}
	$wpdb->update( egnitech_one_messages_table(), array( 'not_emailed' => implode( ', ', $failed ) ), array( 'id' => $id ), '%s', '%d' );
}
