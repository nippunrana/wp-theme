<?php
declare(strict_types=1);

/**
 * SMTP Configuration for EgniTech One.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Configure PHPMailer with SMTP settings.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer PHPMailer instance.
 */
if ( ! function_exists( 'egnitech_one_smtp_init' ) ) {
	function egnitech_one_smtp_init( PHPMailer\PHPMailer\PHPMailer $phpmailer ): void {
		// 1. Apply Sender Information globally (if provided)
		$from_email = get_option( 'egnitech_one_smtp_from_email' );
		$from_name  = get_option( 'egnitech_one_smtp_from_name', get_bloginfo( 'name' ) );

		if ( ! empty( $from_email ) ) {
			$phpmailer->From     = (string) $from_email;
			$phpmailer->FromName = (string) $from_name;
		}

		// 2. Apply SMTP settings ONLY if enabled
		$enabled = get_option( 'egnitech_one_smtp_enabled', 'no' );
		if ( 'yes' !== $enabled ) {
			return;
		}

		$host = get_option( 'egnitech_one_smtp_host' );

		// Only proceed if a host is configured
		if ( empty( $host ) ) {
			return;
		}

		$port       = get_option( 'egnitech_one_smtp_port', 587 );
		$encryption = get_option( 'egnitech_one_smtp_encryption', 'tls' );
		$auth       = get_option( 'egnitech_one_smtp_auth', 'yes' );
		$user       = get_option( 'egnitech_one_smtp_username' );
		$pass       = (string) egnitech_one_read_secret( 'egnitech_one_smtp_password' ); // Decrypted: inc/secrets.php.

		$phpmailer->isSMTP();
		$phpmailer->Host       = (string) $host;
		$phpmailer->Port       = (int) $port;
		$phpmailer->SMTPAuth   = ( 'yes' === $auth );
		$phpmailer->Username   = (string) $user;
		$phpmailer->Password   = (string) $pass;
		$phpmailer->SMTPSecure = ( 'none' === $encryption ) ? '' : (string) $encryption;

		// PHPMailer waits five minutes, and the shopper at the checkout with it. The second limit is for a server
		// that takes the connection and then says nothing.
		$phpmailer->Timeout                      = 20;
		$phpmailer->getSMTPInstance()->Timelimit = 20;
	}
}
add_action( 'phpmailer_init', 'egnitech_one_smtp_init' );

/**
 * The address emails leave from while no From address is saved: WordPress makes one up, wordpress@ and the
 * site's domain. Empty when one is saved, or when a plugin sets another for every email.
 */
function egnitech_one_made_up_sender(): string {
	if ( '' !== (string) get_option( 'egnitech_one_smtp_from_email', '' ) ) {
		return '';
	}
	$made_up = 'wordpress@' . egnitech_one_email_domain();
	return apply_filters( 'wp_mail_from', $made_up ) === $made_up ? $made_up : '';
}

/**
 * The site's domain the way wp_mail() takes it for its own sender.
 */
function egnitech_one_email_domain(): string {
	return (string) preg_replace( '/^www\./', '', (string) wp_parse_url( network_home_url(), PHP_URL_HOST ) );
}

/**
 * Theme Options and the email log: warn while no From address is saved. With SMTP on also on the Dashboard,
 * because mail services refuse a sender they do not know.
 */
function egnitech_one_sender_notice(): void {
	global $plugin_page;
	$is_smtp = 'yes' === get_option( 'egnitech_one_smtp_enabled' ) && '' !== (string) get_option( 'egnitech_one_smtp_host' );
	$is_here = in_array( $plugin_page, array( EGNITECH_ONE_OPTIONS_SLUG, EGNITECH_ONE_EMAIL_LOG_PAGE ), true ) || ( $is_smtp && 'dashboard' === get_current_screen()?->id );
	if ( ! current_user_can( 'manage_options' ) || ! $is_here ) {
		return;
	}
	$made_up = egnitech_one_made_up_sender();
	if ( '' === $made_up ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
		esc_html__( 'EgniTech One: your emails have no From address.', 'egnitech-one' ),
		/* translators: %s: an email address. */
		esc_html( sprintf( __( 'Password resets, contact messages and most other emails leave from %s, which is probably not a real mailbox. Mail services may refuse them or put them in spam.', 'egnitech-one' ), $made_up ) ),
		esc_url( egnitech_one_options_url( egnitech_one_setting_id( 'egnitech_one_smtp_from_email' ) ) ),
		esc_html__( 'Set the From address', 'egnitech-one' )
	);
}
add_action( 'admin_notices', 'egnitech_one_sender_notice' );
