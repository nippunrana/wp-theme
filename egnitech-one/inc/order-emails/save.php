<?php
declare(strict_types=1);

/**
 * Order emails: what the buttons on their page in wp-admin do. Every form on the page posts to the one
 * handler at the end of this file, and "do" says what for.
 *
 * Saved is only what differs from the theme's own emails. Previews and tests show what is on the screen,
 * saved or not.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const EGNITECH_ONE_EMAILS_ACTION = 'egnitech_one_order_emails';

/* ----- Reading the forms ----- */

/**
 * One posted field as text on one line, or on several.
 *
 * @param array<string, mixed> $posted Unslashed.
 */
function egnitech_one_posted_text( array $posted, string $field, bool $has_lines = false ): string {
	$text = is_string( $posted[ $field ] ?? null ) ? $posted[ $field ] : '';
	return $has_lines ? trim( str_replace( "\r", '', sanitize_textarea_field( $text ) ) ) : sanitize_text_field( $text );
}

/**
 * One posted field out of a list of choices.
 *
 * @param array<string, mixed> $posted  Unslashed.
 * @param array<string, mixed> $choices Choice => anything.
 */
function egnitech_one_posted_choice( array $posted, string $field, array $choices, string $else ): string {
	$choice = is_string( $posted[ $field ] ?? null ) ? $posted[ $field ] : '';
	return isset( $choices[ $choice ] ) ? $choice : $else;
}

/**
 * What the form of one email says, cleaned.
 *
 * @param array<string, mixed> $email  The email as it is without the shop's changes.
 * @param array<string, mixed> $posted Unslashed.
 * @return array<string, mixed> Only what differs, but all of an email of the shop's own.
 */
function egnitech_one_read_email_form( array $email, array $posted ): array {
	$number = min( 365, absint( $posted['wait'] ?? 0 ) );
	$form   = array(
		'off'  => ! $email['always'] && empty( $posted['on'] ),
		'wait' => $number ? array( $number, egnitech_one_posted_choice( $posted, 'unit', egnitech_one_wait_units(), 'days' ) ) : array( 0, 'days' ),
		'only' => egnitech_one_posted_choice( $posted, 'only', egnitech_one_email_payments(), 'any' ),
	);
	foreach ( EGNITECH_ONE_EMAIL_WORDS as $word ) {
		$form[ $word ] = egnitech_one_posted_text( $posted, $word, 'text' === $word );
	}
	if ( 'shop' === $email['to'] || $email['own'] ) {
		$form['send_to'] = implode( ', ', array_filter( array_map( 'sanitize_email', explode( ',', egnitech_one_posted_text( $posted, 'send_to' ) ) ) ) );
	}
	if ( $email['own'] ) {
		$form += array(
			'name'    => egnitech_one_posted_text( $posted, 'name' ) ?: __( 'My email', 'egnitech-one' ),
			'at'      => array( egnitech_one_posted_choice( $posted, 'at', egnitech_one_email_moments(), $email['at'][0] ) ),
			'to'      => egnitech_one_posted_choice( $posted, 'to', array( 'customer' => 1, 'shop' => 1 ), 'customer' ),
			'link'    => egnitech_one_posted_choice( $posted, 'link', egnitech_one_email_link_choices(), '' ),
			'address' => esc_url_raw( egnitech_one_posted_text( $posted, 'address' ), array( 'http', 'https' ) ),
			'items'   => ! empty( $posted['items'] ),
		);
	}

	// Saved is what is hidden, so that a part the theme adds later shows up. An own email has "items" for its products.
	$parts        = $email['own'] ? array() : array_diff( $email['parts'], $email['needs'] );
	$ends         = array_map( static fn( string $end ): string => "end-$end", egnitech_one_email_end( $email ) );
	$show         = is_array( $posted['show'] ?? null ) ? $posted['show'] : array();
	$form['hide'] = array_values( array_filter( array( ...$parts, ...$ends ), static fn( string $part ): bool => '' === ( $show[ $part ] ?? '1' ) ) );

	// An email without a subject or a headline is no email: empty ones give the standard words back. So does
	// a button that has to be there.
	foreach ( array( 'subject', 'headline', ...array_intersect( array( 'button' ), $email['needs'] ) ) as $word ) {
		$form[ $word ] = '' === $form[ $word ] ? $email[ $word ] : $form[ $word ];
	}
	if ( $email['fixed'] ) {
		$form = array_intersect_key( $form, array( 'off' => 1, 'hide' => 1 ) );
	}
	if ( 'status' !== $email['sent'] ) {
		unset( $form['wait'], $form['only'] );
	}
	if ( $email['own'] ) {
		return $form;
	}
	return array_filter( $form, static fn( mixed $value, string $field ): bool => $value !== $email[ $field ], ARRAY_FILTER_USE_BOTH );
}

/**
 * What the form with the design settings says, cleaned.
 *
 * @param array<string, mixed> $posted Unslashed.
 * @return array<string, mixed>
 */
function egnitech_one_read_design_form( array $posted ): array {
	$color = (string) sanitize_hex_color( egnitech_one_posted_text( $posted, 'color' ) );
	return array(
		'logo'     => wp_attachment_is_image( absint( $posted['logo'] ?? 0 ) ) ? absint( $posted['logo'] ) : 0,
		'color'    => 7 === strlen( $color ) && $color !== egnitech_one_site_accent() ? $color : '',
		'photos'   => ! empty( $posted['photos'] ),
		'progress' => ! empty( $posted['progress'] ),
		'help'     => ! empty( $posted['help'] ),
		'promises' => ! empty( $posted['promises'] ),
		'address'  => ! empty( $posted['address'] ),
		'links'    => ! empty( $posted['links'] ),
		'closing'  => egnitech_one_posted_text( $posted, 'closing', true ),
	);
}

/* ----- What is on the screen but not saved ----- */

/**
 * Settings to use as if they were saved, for the rest of this request.
 *
 * @param array<string, mixed>|null $value Pretend this is what is saved.
 * @return array<string, array<string, mixed>> Option => value.
 */
function egnitech_one_pretended_options( string $option = '', ?array $value = null ): array {
	static $options = array();
	if ( null !== $value ) {
		$options[ $option ] = $value;
		add_filter( 'pre_option_' . $option, 'egnitech_one_pretend_option', 10, 2 );
	}
	return $options;
}

/**
 * Answer get_option() with a pretended setting.
 */
function egnitech_one_pretend_option( mixed $value, string $option ): mixed {
	return egnitech_one_pretended_options()[ $option ] ?? $value;
}

/* ----- Doing it ----- */

/**
 * The saved changes to the journey.
 *
 * @return array<string, array<string, mixed>>
 */
function egnitech_one_saved_journey(): array {
	return (array) get_option( EGNITECH_ONE_EMAIL_JOURNEY_OPTION, array() );
}

/**
 * An email without the shop's changes, or null when there is none by this id.
 *
 * @return array<string, mixed>|null
 */
function egnitech_one_unchanged_email( string $id ): ?array {
	if ( EGNITECH_ONE_OWN_EMAIL_PREFIX === $id || str_starts_with( $id, EGNITECH_ONE_OWN_EMAIL_PREFIX ) && isset( egnitech_one_saved_journey()[ $id ] ) ) {
		return egnitech_one_own_email();
	}
	return egnitech_one_standard_emails()[ $id ] ?? null;
}

/**
 * Save what the shop changed in one email.
 *
 * @param array<string, mixed>|null $changes Null forgets them, and deletes an email of the shop's own.
 */
function egnitech_one_save_email( string $id, ?array $changes ): void {
	$journey = egnitech_one_saved_journey();
	unset( $journey[ $id ] );
	if ( $changes ) {
		$journey[ $id ] = $changes;
	}
	update_option( EGNITECH_ONE_EMAIL_JOURNEY_OPTION, $journey, false );
}

/**
 * The page's one handler.
 */
function egnitech_one_handle_emails_page(): void {
	$is_post = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' );
	$do      = sanitize_key( $_REQUEST['do'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked next.
	if ( ! current_user_can( EGNITECH_ONE_EMAILS_CAPABILITY ) || ( ! $is_post && 'preview' !== $do ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'egnitech-one' ), 403 );
	}
	if ( $is_post ) {
		check_admin_referer( EGNITECH_ONE_EMAILS_ACTION );
	}

	// Words are compared with the standard ones, which are in the shop's language.
	$answer = egnitech_one_in_shop_language( static fn(): array => egnitech_one_do_on_emails_page( $do ) );
	if ( wp_is_json_request() ) {
		wp_send_json( $answer );
	}
	if ( isset( $answer['html'] ) ) {
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( "Content-Security-Policy: script-src 'none'" );
		echo $answer['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- An email, escaped part by part.
		exit;
	}
	wp_safe_redirect( egnitech_one_emails_url( $answer['view'] + array( 'updated' => $answer['done'] ) ) );
	exit;
}
add_action( 'admin_post_' . EGNITECH_ONE_EMAILS_ACTION, 'egnitech_one_handle_emails_page' );

/**
 * Do what a button asks for.
 *
 * @return array<string, mixed> "done" is the notice to show and "view" where; a preview is an email instead.
 */
function egnitech_one_do_on_emails_page( string $do ): array {
	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- Checked by the handler; each field is cleaned where it is read.
	$id     = sanitize_text_field( wp_unslash( $_REQUEST['email'] ?? '' ) );
	$fields = is_array( $_POST['fields'] ?? null ) ? wp_unslash( $_POST['fields'] ) : array();
	$look   = is_array( $_POST['look'] ?? null ) ? wp_unslash( $_POST['look'] ) : array();
	$to     = sanitize_email( wp_unslash( $_POST['test_to'] ?? '' ) );
	$is_on  = ! empty( $_POST['on'] );
	// phpcs:enable
	if ( 'design' === $do ) {
		update_option( EGNITECH_ONE_EMAIL_DESIGN_OPTION, egnitech_one_read_design_form( $look ), false );
		return array( 'done' => 'design', 'view' => array( 'tab' => 'design' ) );
	}
	if ( 'restore' === $do ) {
		delete_option( EGNITECH_ONE_EMAIL_JOURNEY_OPTION );
		return array( 'done' => 'restore', 'view' => array() );
	}

	$email = egnitech_one_unchanged_email( $id );
	if ( ! $email ) {
		return array( 'done' => 'nothing', 'view' => array() );
	}
	$view = array( 'email' => $id );

	switch ( $do ) {
		case 'save':
			if ( EGNITECH_ONE_OWN_EMAIL_PREFIX === $id ) {
				$id  .= strtolower( wp_generate_password( 8, false ) );
				$view = array( 'email' => $id );
			}
			egnitech_one_save_email( $id, egnitech_one_read_email_form( $email, $fields ) );
			return array( 'done' => 'saved', 'view' => $view );

		case 'switch':
			$changes = egnitech_one_saved_journey()[ $id ] ?? array();
			unset( $changes['off'] );
			egnitech_one_save_email( $id, $is_on || $email['always'] ? $changes : $changes + array( 'off' => true ) );
			return array( 'done' => 'switched', 'view' => array() );

		case 'standard':
			egnitech_one_save_email( $id, null );
			return array( 'done' => 'standard', 'view' => $view );

		case 'delete':
			egnitech_one_save_email( $id, null );
			return array( 'done' => 'delete', 'view' => array() );

		case 'preview':
		case 'test':
			if ( $look ) {
				egnitech_one_pretended_options( EGNITECH_ONE_EMAIL_DESIGN_OPTION, egnitech_one_read_design_form( $look ) );
			}
			if ( $fields ) {
				egnitech_one_pretended_options( EGNITECH_ONE_EMAIL_JOURNEY_OPTION, array( $id => egnitech_one_read_email_form( $email, $fields ) ) + egnitech_one_saved_journey() );
			}
			if ( 'preview' === $do ) {
				return egnitech_one_build_sample( $id, egnitech_one_email_journey()[ $id ] ?? $email );
			}
			$done = '' !== $to && egnitech_one_send_test( $id, $to ) ? 'tested' : 'not-tested';
			return array( 'done' => $done, 'view' => $view, 'words' => egnitech_one_emails_page_notices()[ $done ][1] );
	}
	return array( 'done' => 'nothing', 'view' => array() );
}

/* ----- A made-up order ----- */

/**
 * An email of the journey, filled in with a made-up order and ready to look at.
 *
 * @param array<string, mixed> $email An email of the journey.
 * @return array{subject: string, preview: string, html: string}
 */
function egnitech_one_build_sample( string $id, array $email ): array {
	$about  = egnitech_one_sample_about( $email );
	$sender = egnitech_one_email_sender_for( $id, $email, $about );
	add_filter( 'woocommerce_order_number', 'egnitech_one_sample_order_number', 10, 2 );
	$message = egnitech_one_build_email( $email, $about, $sender );
	remove_filter( 'woocommerce_order_number', 'egnitech_one_sample_order_number' );

	$message['html'] = $sender->style_inline( $message['html'] );
	return $message;
}

/**
 * Send an email, filled in with a made-up order, to one address.
 */
function egnitech_one_send_test( string $id, string $to ): bool {
	$email = egnitech_one_email_journey()[ $id ];
	add_filter( 'woocommerce_order_number', 'egnitech_one_sample_order_number', 10, 2 );
	$is_sent = egnitech_one_guard_email( $email['name'], null, static fn(): bool => egnitech_one_send_email( $id, egnitech_one_sample_about( $email ), $to ) );
	remove_filter( 'woocommerce_order_number', 'egnitech_one_sample_order_number' );
	return $is_sent;
}
