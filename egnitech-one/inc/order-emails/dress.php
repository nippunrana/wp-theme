<?php
declare(strict_types=1);

/**
 * Order emails: the emails WooCommerce starts itself, in the theme's design.
 *
 * WooCommerce goes on deciding when these go out, because only it knows what they carry: a password key, a
 * note, a link to pay. The theme puts its own words and look in at the last moment before sending. Emails
 * the journey has no design for, such as those of other plugins, keep their words and get the frame.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every WooCommerce email passes here on its way to the mail server.
 *
 * @param array{0: string, 1: string, 2: string, 3: string|list<string>, 4: array} $mail Recipient, subject, body, headers, files.
 * @return array{0: string, 1: string, 2: string, 3: string|list<string>, 4: array}
 */
function egnitech_one_dress_email( array $mail, WC_Email $sender ): array {
	if ( $sender === egnitech_one_email_sender() ) {
		return $mail; // The theme's own, sent by engine.php.
	}
	try {
		$message = egnitech_one_in_shop_language( static fn(): ?array => egnitech_one_redesign( $sender ) );
		$html    = $message ? egnitech_one_email_sender()->style_inline( $message['html'] ) : '';
	} catch ( Throwable $error ) {
		$message = null; // WooCommerce's own version is better than none.
		egnitech_one_log_email_error( $sender->id, $error );
	}
	if ( ! $message ) {
		return $mail;
	}

	$sender->email_type = 'html'; // WooCommerce may be set to send this one as plain text.
	$mail[1]            = $message['subject'];
	$mail[2]            = $html;
	$mail[3]            = preg_replace( '/^Content-Type:.*$/mi', 'Content-Type: text/html', $mail[3] ); // Another plugin may have made a list of it.
	egnitech_one_html_on_its_way( $mail[2] );
	return $mail;
}
add_filter( 'woocommerce_mail_callback_params', 'egnitech_one_dress_email', 20, 2 );

/**
 * One of WooCommerce's emails as the journey has it, or null where it has none.
 *
 * @return array{subject: string, preview: string, html: string}|null
 */
function egnitech_one_redesign( WC_Email $sender ): ?array {
	$journey = egnitech_one_email_journey();
	$ids     = array_keys( array_filter( $journey, static fn( array $email ): bool => in_array( $sender->id, $email['wc'], true ) ) );
	$object  = $sender->object;
	if ( ! $ids || ! $object ) {
		return null;
	}

	if ( $object instanceof WP_User ) {
		$is_new = 'customer_new_account' === $sender->id;
		$about  = array(
			'user' => array(
				'name'          => $sender->user_display_name === $sender->user_login ? '' : (string) $sender->user_display_name,
				'login'         => (string) $sender->user_login,
				'sets_password' => $is_new && $sender->password_generated,
				'url'           => $is_new ? (string) ( $sender->password_generated ? $sender->set_password_url : '' ) : egnitech_one_password_link( $sender ),
			),
		);
	} elseif ( $object instanceof WC_Order ) {
		$about = array(
			'order'   => $object,
			'note'    => (string) ( $sender->customer_note ?? '' ),
			'refund'  => $sender->refund ?? $object->get_refunds()[0] ?? null,
			'in_part' => 'customer_partially_refunded_order' === $sender->id,
		);
	} else {
		return null;
	}

	// WooCommerce has one email for an order that is paid and one that is not; the journey has two.
	$id = 'customer_invoice' === $sender->id && $object->needs_payment() ? 'pay' : $ids[0];
	if ( 'refund' === $journey[ $id ]['sent'] && ! $about['refund'] ) {
		return null;
	}
	egnitech_one_email_sender_for( $id, $journey[ $id ], $about ); // It brings the styles in, and plugins look at it there.
	return egnitech_one_build_email( $journey[ $id ], $about, $sender );
}

/**
 * The link in the "new password" email, made as WooCommerce makes it.
 */
function egnitech_one_password_link( WC_Email $sender ): string {
	return add_query_arg(
		array(
			'key'   => $sender->reset_key,
			'id'    => $sender->user_id,
			'login' => rawurlencode( $sender->user_login ),
		),
		wc_get_endpoint_url( 'lost-password', '', wc_get_page_permalink( 'myaccount' ) )
	);
}

/* ----- The frame for everything else ----- */

/**
 * Put the theme's frame in the place of WooCommerce's, for emails that keep their own words.
 */
function egnitech_one_swap_email_frame( WC_Emails $emails ): void {
	remove_action( 'woocommerce_email_header', array( $emails, 'email_header' ) );
	remove_action( 'woocommerce_email_footer', array( $emails, 'email_footer' ) );
	add_action( 'woocommerce_email_header', 'egnitech_one_open_other_email', 10, 2 );
	add_action( 'woocommerce_email_footer', 'egnitech_one_close_other_email' );
}
add_action( 'woocommerce_email', 'egnitech_one_swap_email_frame' );

/**
 * The top of an email that keeps its own words.
 *
 * @param mixed $sender The WC_Email, or nothing in what some plugins send.
 */
function egnitech_one_open_other_email( mixed $heading, mixed $sender = null ): void {
	$order = $sender instanceof WC_Email && $sender->object instanceof WC_Order && $sender->object->get_id() ? $sender->object : null;
	add_filter( 'wc_get_template', 'egnitech_one_other_email_button', 20, 2 );
	egnitech_one_email_open( (string) $heading, '', $order );
	echo '<h1 class="headline">' . esc_html( (string) $heading ) . '</h1><div id="body_content_inner">';
}

/**
 * Its end.
 */
function egnitech_one_close_other_email( mixed $sender = null ): void {
	remove_filter( 'wc_get_template', 'egnitech_one_other_email_button', 20 );
	echo '</div>';
	egnitech_one_email_close( $sender instanceof WC_Email && ! $sender->is_customer_email(), null );
}

/**
 * WooCommerce's button in the shop's colour. Only while the frame is open: WooCommerce's own email editor
 * uses the same template without the theme's styles.
 */
function egnitech_one_other_email_button( mixed $file, mixed $name ): mixed {
	return 'emails/email-button.php' === $name ? get_theme_file_path( 'inc/order-emails/templates/button.php' ) : $file;
}

/* ----- Stock notices, which WooCommerce sends as bare text ----- */

/**
 * What a stock notice is about.
 *
 * @param WC_Product|array{product: WC_Product, quantity: int, order_id: int} $about WooCommerce's own words for it.
 * @return array{product: WC_Product, headline: string, text: string}
 */
function egnitech_one_read_stock_notice( string $kind, WC_Product|array $about ): array {
	if ( $about instanceof WC_Product ) {
		return egnitech_one_stock_words( $kind, $about );
	}
	$quantity = (int) $about['quantity'];
	$missing  = $quantity - max( 0, $quantity + (int) $about['product']->get_stock_quantity() );
	return egnitech_one_stock_words( $kind, $about['product'], $missing, (string) wc_get_order( $about['order_id'] )->get_order_number() );
}

/**
 * The subject of a stock notice.
 */
function egnitech_one_dress_stock_subject( string $subject, WC_Product|array $about ): string {
	$kind = substr( (string) current_filter(), strlen( 'woocommerce_email_subject_' ) );
	return egnitech_one_in_shop_language( static fn(): string => egnitech_one_read_stock_notice( $kind, $about )['headline'] );
}

/**
 * The body of a stock notice. It goes out while a customer checks out, so an error may not leave here.
 */
function egnitech_one_dress_stock_notice( string $body, WC_Product|array $about ): string {
	$kind = substr( (string) current_filter(), strlen( 'woocommerce_email_content_' ) );
	try {
		$email   = egnitech_one_email_journey()['stock'];
		$sender  = egnitech_one_email_sender_for( $kind, $email, array() );
		$message = egnitech_one_in_shop_language( static fn(): array => egnitech_one_build_email( $email, array( 'stock' => egnitech_one_read_stock_notice( $kind, $about ) ), $sender ) );
		$html    = $sender->style_inline( $message['html'] );
	} catch ( Throwable $error ) {
		egnitech_one_log_email_error( $kind, $error );
		return nl2br( esc_html( $body ) );
	}
	egnitech_one_html_on_its_way( $html );
	return $html;
}

/**
 * Stock notices are HTML now.
 *
 * @param string|list<string> $headers Another plugin may have made a list of them.
 * @return string|list<string>
 */
function egnitech_one_dress_stock_headers( string|array $headers, string $id ): string|array {
	if ( ! in_array( $id, array( 'low_stock', 'no_stock', 'backorder' ), true ) ) {
		return $headers;
	}
	return is_array( $headers ) ? array( ...$headers, 'Content-Type: text/html' ) : $headers . "Content-Type: text/html\r\n";
}
add_filter( 'woocommerce_email_headers', 'egnitech_one_dress_stock_headers', 10, 2 );
foreach ( array( 'low_stock', 'no_stock', 'backorder' ) as $egnitech_one_kind ) {
	add_filter( "woocommerce_email_subject_$egnitech_one_kind", 'egnitech_one_dress_stock_subject', 10, 2 );
	add_filter( "woocommerce_email_content_$egnitech_one_kind", 'egnitech_one_dress_stock_notice', 10, 2 );
}
unset( $egnitech_one_kind );

/**
 * What to say about a product whose stock ran low.
 *
 * @param string $kind "low_stock", "no_stock" or "backorder", as WooCommerce calls them.
 * @return array{product: WC_Product, headline: string, text: string}
 */
function egnitech_one_stock_words( string $kind, WC_Product $product, int $quantity = 0, string $order_number = '' ): array {
	$name = egnitech_one_short_name( $product->get_name() );
	return array( 'product' => $product ) + match ( $kind ) {
		'no_stock'  => array(
			/* translators: %s: product name. */
			'headline' => sprintf( __( '%s is sold out', 'egnitech-one' ), $name ),
			'text'     => $product->backorders_allowed()
				? __( 'It can still be ordered, because you allow backorders for it. Get more before the next order comes in.', 'egnitech-one' )
				: __( 'Nobody can order it until you add stock.', 'egnitech-one' ),
		),
		'backorder' => array(
			/* translators: %s: product name. */
			'headline' => sprintf( __( '%s was ordered without stock', 'egnitech-one' ), $name ),
			/* translators: 1: order number, 2: number of items. */
			'text'     => sprintf( __( 'Order #%1$s needs %2$d more than you have. Get more stock, or tell the customer how long it will take.', 'egnitech-one' ), $order_number, $quantity ),
		),
		default     => array(
			/* translators: %s: product name. */
			'headline' => sprintf( __( '%s is running low', 'egnitech-one' ), $name ),
			'text'     => __( 'Get more before it sells out.', 'egnitech-one' ),
		),
	};
}
