<?php
declare(strict_types=1);

/**
 * Order emails: building one email. The preview in wp-admin and the email a customer gets are built by the
 * same function, so what the shop sees is what is sent.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The WooCommerce email object that carries every email of the theme: it knows the sender's name, writes
 * the styles into the elements, and lets other plugins add attachments or log the email. One for the whole
 * request, because every new one hooks itself in again.
 */
function egnitech_one_email_sender(): WC_Email {
	static $sender = null;
	if ( null === $sender ) {
		WC()->mailer(); // Loads the class.
		$sender             = new WC_Email();
		$sender->email_type = 'html';
	}
	return $sender;
}

/**
 * That object, made to stand for one email. Before the email is built, because plugins look at it there too.
 *
 * It takes WooCommerce's own id where there is one, so that a plugin that adds an invoice to "Completed order"
 * adds it here too. A refund in part has an id of its own.
 *
 * @param array<string, mixed> $email An email of the journey.
 * @param array<string, mixed> $about What it is about.
 */
function egnitech_one_email_sender_for( string $id, array $email, array $about ): WC_Email {
	$sender         = egnitech_one_email_sender();
	$sender->id     = $email['wc'][ empty( $about['in_part'] ) ? 0 : 1 ] ?? 'egnitech_one_' . $id;
	$sender->title  = $email['name'];
	$sender->object = $about['order'] ?? null;
	return $sender;
}

/**
 * The email being built, or an empty list. The order table's template and its filter need to know.
 *
 * @param array<string, mixed>|null $email Remember this one; an empty list when it is done.
 * @return array<string, mixed>
 */
function egnitech_one_email_in_hand( ?array $email = null ): array {
	static $in_hand = array();
	$in_hand = $email ?? $in_hand;
	return $in_hand;
}

/**
 * Do something in the language of the shop, whatever language the person in wp-admin reads.
 */
function egnitech_one_in_shop_language( callable $work ): mixed {
	wc_switch_to_site_locale();
	try {
		return $work();
	} finally {
		wc_restore_locale();
	}
}

/**
 * Build an email. Its styles are written into the HTML by egnitech_one_email_sender(), when it sends the email
 * or with style_inline().
 *
 * @param array<string, mixed> $email  An email of the journey.
 * @param array<string, mixed> $about  What it is about: "order", "refund", "note", "user" or "stock".
 * @param WC_Email             $sender What plugins are told is being sent.
 * @return array{subject: string, preview: string, html: string}
 */
function egnitech_one_build_email( array $email, array $about, WC_Email $sender ): array {
	WC()->payment_gateways(); // Gateways hook their payment instructions in when they load.
	WC()->shipping();

	$values = egnitech_one_email_values( $email, $about );
	$words  = egnitech_one_email_words( $email, $about, $values );
	$level  = ob_get_level();

	$email['parts'] = array_diff( $email['parts'], $email['hide'] );
	egnitech_one_email_in_hand( $email );
	try {
		$html = egnitech_one_email_html( $email, $about, $words, $sender );
	} finally {
		egnitech_one_email_in_hand( array() );
		while ( ob_get_level() > $level ) {
			ob_end_clean(); // A plugin's error in the middle of an email must not print half of it on the page.
		}
	}

	return array(
		'subject' => $words['subject'],
		'preview' => $words['preview'],
		'html'    => $html,
	);
}

/**
 * The HTML of an email before the styles are written into it.
 *
 * @param array<string, string> $words From egnitech_one_email_words().
 */
function egnitech_one_email_html( array $email, array $about, array $words, WC_Email $sender ): string {
	$order   = $about['order'] ?? null;
	$is_shop = 'shop' === $email['to'];
	$link    = egnitech_one_email_link( $email, $about );

	// Without a parcel there is nothing on its way; and a progress line can be switched off.
	$no_progress = ! egnitech_one_email_design()['progress'] || ( $order && ! egnitech_one_order_has_goods( $order ) );

	ob_start();
	egnitech_one_email_open( $words['subject'], $words['preview'], $order );
	egnitech_one_email_hero( $email['icon'], $words['headline'], $words['text'] );
	foreach ( $email['parts'] as $part ) {
		match ( $part ) {
			'progress' => $no_progress || egnitech_one_email_progress( $email['step'] ),
			'button'   => '' === $link || '' === $words['button'] || egnitech_one_email_button( $words['button'], $link ),
			'payment'  => egnitech_one_email_payment( $order, $is_shop, $sender ),
			'tracking' => egnitech_one_email_parcel_label( $order, $words['button'], $link ),
			'items'    => egnitech_one_email_items( $order, $is_shop ),
			'order'    => egnitech_one_email_order( $order, $is_shop, $sender ),
			'address'  => egnitech_one_email_address( $order, $is_shop, $sender ),
			'review'   => egnitech_one_email_review( egnitech_one_item_to_review( $order ), $words['button'], $link ),
			'refund'   => egnitech_one_email_refund( $order, $about['refund'] ),
			'note'     => egnitech_one_email_note( $about['note'] ),
			'stock'    => egnitech_one_email_stock( $about['stock'] ),
		};
	}
	egnitech_one_email_close( $is_shop, $order );
	return (string) ob_get_clean();
}

/**
 * An email as plain text, for apps that show no HTML and for spam filters that want both.
 */
function egnitech_one_email_as_text( string $html ): string {
	$html = (string) preg_replace( array( '~<head.*?</head>~s', '~<!--.*?-->~s', '~<script.*?</script>~s', '~<div class="preview".*?</div>~s' ), '', $html );
	$html = (string) preg_replace_callback(
		'~<a\s[^>]*href="([^"]+)"[^>]*>(.*?)</a>~s',
		static function ( array $match ): string {
			$words = trim( wp_strip_all_tags( $match[2] ) );
			if ( in_array( $words, array( '', '&#9733;', '★' ), true ) || ! str_starts_with( $match[1], 'http' ) ) {
				return str_contains( $words, '9733' ) || '★' === $words ? '' : $match[2];
			}
			return $match[2] . ': ' . $match[1];
		},
		$html
	);
	$html = (string) preg_replace( '~<br\s*/?>|</(?:p|h1|h2|li|div|tr|table)>~i', "\n", (string) preg_replace( '/\s+/', ' ', $html ) );
	$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = (string) preg_replace( array( '/[^\S\n]+/u', '/ ?\n ?/', '/\n{3,}/' ), array( ' ', "\n", "\n\n" ), $text );
	return trim( $text );
}

/**
 * The theme's templates for the order table and the addresses, only inside the theme's own emails. Every
 * WooCommerce template on the site passes here, so it hands on whatever it gets.
 */
function egnitech_one_email_template( mixed $file, mixed $name ): mixed {
	$own = array(
		'emails/email-order-details.php' => 'order-details',
		'emails/email-addresses.php'     => 'addresses',
	);
	return isset( $own[ $name ] ) && egnitech_one_email_in_hand() ? get_theme_file_path( "inc/order-emails/templates/{$own[ $name ]}.php" ) : $file;
}
add_filter( 'wc_get_template', 'egnitech_one_email_template', 20, 2 );

/**
 * The emails' stylesheet: alone for the theme's emails, after WooCommerce's own for all others.
 *
 * @param mixed $email The WC_Email, or whatever a plugin that uses these styles calls its own.
 */
function egnitech_one_email_styles( string $css, mixed $email = null ): string {
	return ( $email === egnitech_one_email_sender() ? '' : $css ) . egnitech_one_email_css();
}
add_filter( 'woocommerce_email_styles', 'egnitech_one_email_styles', 9999, 2 );

/* ----- The plain-text half ----- */

/**
 * The HTML of the last email the theme designed, on its way to the mail server.
 *
 * @param string|null $html Remember this one.
 */
function egnitech_one_html_on_its_way( ?string $html = null ): string {
	static $on_its_way = '';
	$on_its_way = $html ?? $on_its_way;
	return $on_its_way;
}

/**
 * Remember the theme's own emails. Late, so that it is the HTML that is really sent.
 *
 * @param array{0: string, 1: string, 2: string, 3: string|list<string>, 4: array} $mail Recipient, subject, body, headers, files.
 */
function egnitech_one_remember_html( array $mail, WC_Email $sender ): array {
	if ( $sender === egnitech_one_email_sender() ) {
		egnitech_one_html_on_its_way( (string) $mail[2] );
	}
	return $mail;
}
add_filter( 'woocommerce_mail_callback_params', 'egnitech_one_remember_html', 9999, 2 );

/**
 * Send the same as plain text beside the HTML. After WooCommerce, which empties that half.
 */
function egnitech_one_add_text_half( PHPMailer\PHPMailer\PHPMailer $mailer ): void {
	if ( '' !== $mailer->Body && egnitech_one_html_on_its_way() === $mailer->Body ) {
		$mailer->AltBody = egnitech_one_email_as_text( $mailer->Body );
	}
}
add_action( 'phpmailer_init', 'egnitech_one_add_text_half', 20 );
