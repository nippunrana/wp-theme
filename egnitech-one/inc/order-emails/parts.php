<?php
declare(strict_types=1);

/**
 * Order emails: the frame every email shares (logo, headline, help, promises, footer) and the parts that
 * need no list of products. The parts about products, amounts and addresses are in parts-order.php.
 *
 * Email apps read HTML the way browsers did long ago: layout is tables, and every part must still make
 * sense with its pictures blocked. All colours come from assets/css/order-email.css.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Open an email: the document, the line inboxes show after the subject, the card and its top row.
 */
function egnitech_one_email_open( string $title, string $preview, ?WC_Order $order ): void {
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="utf-8">
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="x-apple-disable-message-reformatting">
	<meta name="format-detection" content="telephone=no, date=no, address=no, email=no">
	<meta name="color-scheme" content="light only">
	<meta name="supported-color-schemes" content="light only">
	<title><?php echo esc_html( $title ); ?></title>
	<!--[if mso]><style>table, td, p, a, h1, h2, span { font-family: "Segoe UI", Arial, sans-serif !important; }</style><![endif]-->
</head>
<body class="body">
	<?php if ( '' !== $preview ) : ?>
		<div class="preview"><?php echo esc_html( $preview ); ?><?php echo str_repeat( '&#847;&zwnj;&nbsp;', 70 ); // Keeps the inbox from adding the first words of the email. ?></div>
	<?php endif; ?>
	<table role="presentation" class="page" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="page__cell" align="center">
	<!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
	<table role="presentation" class="card" width="100%" cellpadding="0" cellspacing="0" border="0">
		<tr><td class="head">
			<table role="presentation" class="row" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
				<td class="head__logo"><a class="plain" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo egnitech_one_email_logo(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?></a></td>
				<?php if ( $order ) : ?>
					<td class="head__order"><?php esc_html_e( 'Order', 'egnitech-one' ); ?><br><strong>#<?php echo esc_html( (string) $order->get_order_number() ); ?></strong></td>
				<?php endif; ?>
			</tr></table>
		</td></tr>
		<tr><td class="main">
	<?php
}

/**
 * Whether something stands at the end of the email being built: not when it is switched off for every
 * email under Design, or for this one on its own page.
 *
 * @param string $what One of egnitech_one_email_end().
 */
function egnitech_one_email_ends_with( string $what ): bool {
	return egnitech_one_email_design()[ $what ] && ! in_array( "end-$what", egnitech_one_email_in_hand()['hide'] ?? array(), true );
}

/**
 * Close the card, and add what stands under every email: help and promises for a customer, and who
 * sent it.
 *
 * @param bool $is_shop Whether the email goes to the shop itself.
 */
function egnitech_one_email_close( bool $is_shop, ?WC_Order $order ): void {
	?>
		</td></tr>
	</table>
	<?php
	if ( ! $is_shop ) {
		egnitech_one_email_help( $order );
		if ( egnitech_one_email_ends_with( 'promises' ) ) {
			egnitech_one_email_promises();
		}
	}
	egnitech_one_email_footer( $is_shop, $order );
	?>
	<!--[if mso]></td></tr></table><![endif]-->
	</td></tr></table>
</body>
</html>
	<?php
}

/**
 * The headline with its icon and the words under it.
 */
function egnitech_one_email_hero( string $icon, string $headline, string $text ): void {
	?>
	<table role="presentation" class="disc disc--hero" cellpadding="0" cellspacing="0" border="0"><tr><td class="disc__cell disc__cell--hero" width="52" height="52" align="center" valign="middle"><?php echo egnitech_one_email_icon_on_accent( $icon, 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr></table>
	<h1 class="headline headline--hero"><?php echo esc_html( $headline ); ?></h1>
	<div class="text"><?php echo egnitech_one_email_paragraphs( $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	<?php
}

/**
 * Plain text as paragraphs, with web and email addresses made into links: those in the shop's own words,
 * not those in a value (egnitech_one_mark_value()).
 */
function egnitech_one_email_paragraphs( string $text ): string {
	return str_replace( EGNITECH_ONE_EMAIL_VALUE_MARK, '', make_clickable( wpautop( esc_html( $text ) ) ) );
}

/**
 * How far the order is: done steps carry a tick, the step it is at an icon.
 *
 * @param int $now The step the order is at, 1 to 4.
 */
function egnitech_one_email_progress( int $now ): void {
	$steps = array(
		1 => array( __( 'Confirmed', 'egnitech-one' ), 'check' ),
		2 => array( __( 'Packing', 'egnitech-one' ), 'package' ),
		3 => array( __( 'On its way', 'egnitech-one' ), 'truck' ),
		4 => array( __( 'Delivered', 'egnitech-one' ), 'house' ),
	);
	?>
	<table role="presentation" class="steps" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
		<?php
		foreach ( $steps as $step => $words ) :
			$state  = $step === $now ? 'now' : ( $step < $now ? 'done' : 'next' );
			$before = 1 === $step ? 'none' : ( $step <= $now ? 'done' : 'next' );
			$after  = 4 === $step ? 'none' : ( $step < $now ? 'done' : 'next' );
			?>
			<td class="step" width="25%" align="center" valign="top">
				<table role="presentation" class="row" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
					<td class="step__side" valign="middle"><div class="bar bar--<?php echo esc_attr( $before ); ?>">&nbsp;</div></td>
					<td class="step__dot step__dot--<?php echo esc_attr( $state ); ?>" width="36" height="36" align="center" valign="middle"><?php echo 'done' === $state ? '&#10003;' : ( 'now' === $state ? egnitech_one_email_icon_on_accent( $words[1], 18 ) : egnitech_one_email_icon( $words[1], 'calm', 18 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
					<td class="step__side" valign="middle"><div class="bar bar--<?php echo esc_attr( $after ); ?>">&nbsp;</div></td>
				</tr></table>
				<p class="step__name step__name--<?php echo esc_attr( $state ); ?>"><?php echo esc_html( $words[0] ); ?></p>
			</td>
		<?php endforeach; ?>
	</tr></table>
	<?php
}

/**
 * The one button of an email.
 */
function egnitech_one_email_button( string $words, string $url ): void {
	?>
	<table role="presentation" class="button" cellpadding="0" cellspacing="0" border="0"><tr><td class="button__cell" align="center"><a class="button__link" href="<?php echo esc_url( $url ); ?>" target="_blank"><?php echo esc_html( $words ); ?></a></td></tr></table>
	<?php
}

/**
 * A parcel label: from whom, to whom, the tracking number and the button that follows it.
 */
function egnitech_one_email_parcel_label( WC_Order $order, string $button, string $url ): void {
	$tracking = egnitech_one_order_tracking( $order );
	$type     = $order->has_shipping_address() ? 'shipping' : 'billing';
	$address  = $order->get_address( $type );
	$name     = trim( $address['first_name'] . ' ' . $address['last_name'] );
	$place    = WC()->countries->get_formatted_address( array_merge( $address, array( 'first_name' => '', 'last_name' => '' ) ) );
	?>
	<table role="presentation" class="label" width="100%" cellpadding="0" cellspacing="0" border="0">
		<tr>
			<td class="label__cell" width="50%" valign="top"><p class="small"><?php esc_html_e( 'From', 'egnitech-one' ); ?></p><p class="label__who"><?php echo esc_html( get_bloginfo( 'name', 'display' ) ); ?></p></td>
			<td class="label__cell" width="50%" valign="top"><p class="small"><?php esc_html_e( 'To', 'egnitech-one' ); ?></p><p class="label__who"><?php echo esc_html( $name ); ?></p><p class="small"><?php echo wp_kses_post( $place ); ?></p></td>
		</tr>
		<?php if ( '' !== $tracking['number'] || '' !== $tracking['courier'] || '' !== $url ) : ?>
			<tr><td class="label__cell label__cell--track" colspan="2">
				<?php if ( '' !== $tracking['number'] ) : ?>
					<p class="small"><?php esc_html_e( 'Tracking number', 'egnitech-one' ); ?></p>
					<p class="label__number"><?php echo esc_html( $tracking['number'] ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $tracking['courier'] ) : ?>
					<p class="small">
						<?php
						/* translators: %s: name of a courier. */
						echo esc_html( sprintf( __( 'Carried by %s', 'egnitech-one' ), $tracking['courier'] ) );
						?>
					</p>
				<?php endif; ?>
				<?php
				if ( '' !== $url && '' !== $button ) {
					egnitech_one_email_button( $button, $url );
				}
				?>
			</td></tr>
		<?php endif; ?>
	</table>
	<?php
}

/**
 * The product to review: a large photo, its name, and five stars that each open the review form.
 */
function egnitech_one_email_review( ?WC_Order_Item_Product $item, string $button, string $url ): void {
	$product = $item?->get_product();
	?>
	<table role="presentation" class="panel panel--center" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="panel__cell" align="center">
		<?php
		if ( $product && egnitech_one_email_design()['photos'] ) {
			echo egnitech_one_email_photo( $product, 176 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
		<?php if ( $item ) : ?>
			<p class="panel__title"><?php echo esc_html( egnitech_one_split_name( $item->get_name() )[0] ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $url ) : ?>
			<table role="presentation" class="stars" cellpadding="0" cellspacing="0" border="0" align="center"><tr>
				<?php for ( $stars = 1; $stars <= 5; $stars++ ) : ?>
					<td><a class="star" href="<?php echo esc_url( str_ends_with( $url, '#write-review' ) ? "$url-$stars" : $url ); ?>" target="_blank" aria-label="<?php
						/* translators: %d: number of stars. */
						echo esc_attr( sprintf( _n( '%d star', '%d stars', $stars, 'egnitech-one' ), $stars ) );
					?>">&#9733;</a></td>
				<?php endfor; ?>
			</tr></table>
			<?php egnitech_one_email_button( $button, $url ); ?>
		<?php endif; ?>
	</td></tr></table>
	<?php
}

/**
 * A message from the shop, set apart as a quote.
 */
function egnitech_one_email_note( string $note ): void {
	?>
	<table role="presentation" class="panel" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="panel__cell panel__cell--quote"><?php echo wp_kses_post( wpautop( wptexturize( make_clickable( $note ) ) ) ); ?></td></tr></table>
	<?php
}

/**
 * A product whose stock ran low: photo, name and how many are left.
 *
 * @param array{product: WC_Product, headline: string, text: string} $stock From egnitech_one_stock_words().
 */
function egnitech_one_email_stock( array $stock ): void {
	$product = $stock['product'];
	$left    = $product->get_stock_quantity();
	?>
	<table role="presentation" class="panel" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
		<?php if ( egnitech_one_email_design()['photos'] ) : ?>
			<td class="panel__cell panel__cell--photo" width="72" valign="middle"><?php echo egnitech_one_email_photo( $product, 72 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
		<?php endif; ?>
		<td class="panel__cell" valign="middle">
			<p class="panel__title"><?php echo esc_html( egnitech_one_split_name( $product->get_name() )[0] ); ?></p>
			<?php if ( null !== $left ) : ?>
				<p class="small">
					<?php
					/* translators: %s: number of items. */
					echo esc_html( sprintf( __( 'In stock now: %s', 'egnitech-one' ), wc_format_stock_quantity_for_display( $left, $product ) ) );
					?>
				</p>
			<?php endif; ?>
		</td>
	</tr></table>
	<?php
}

/**
 * How to reach the shop, with the number and the address written out: a buyer who cannot see whom to
 * call trusts an email less. Only what the shop filled in under Footer & contact. The closing message
 * stands here too, and stays when the ways to reach the shop are switched off.
 */
function egnitech_one_email_help( ?WC_Order $order ): void {
	$details = egnitech_one_get_store_details();
	$closing = egnitech_one_email_design()['closing'];
	$message = $order ? egnitech_one_order_question( $order ) : '';
	$ways    = array();
	if ( '' !== $details['whatsapp'] ) {
		$ways[] = array( 'whatsapp', __( 'WhatsApp', 'egnitech-one' ), $details['whatsapp'], 'https://wa.me/' . egnitech_one_whatsapp_digits( $details['whatsapp'] ) . ( '' === $message ? '' : '?text=' . rawurlencode( $message ) ) );
	}
	if ( '' !== $details['phone'] ) {
		$ways[] = array( 'phone', __( 'Call', 'egnitech-one' ), $details['phone'], 'tel:' . preg_replace( '/[^\d+]/', '', $details['phone'] ) );
	}
	if ( '' !== $details['email'] ) {
		$ways[] = array( 'mail', __( 'Email', 'egnitech-one' ), $details['email'], 'mailto:' . $details['email'] );
	}
	if ( ! egnitech_one_email_ends_with( 'help' ) ) {
		$ways = array();
	}
	if ( ! $ways && '' === $closing ) {
		return;
	}
	?>
	<table role="presentation" class="card card--help" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="help">
		<?php if ( $ways ) : ?>
			<h2 class="title title--first"><?php esc_html_e( 'Questions? Talk to us', 'egnitech-one' ); ?></h2>
			<table role="presentation" class="row" width="100%" cellpadding="0" cellspacing="0" border="0">
				<?php foreach ( $ways as [ $icon, $way, $address, $url ] ) : ?>
					<tr>
						<td class="way__icon" width="40" valign="middle"><table role="presentation" class="disc" cellpadding="0" cellspacing="0" border="0"><tr><td class="disc__cell <?php echo 'whatsapp' === $icon ? 'disc__cell--whatsapp' : 'disc__cell--calm'; ?>" width="40" height="40" align="center" valign="middle"><?php echo egnitech_one_email_icon( $icon, 'whatsapp' === $icon ? 'light' : 'calm', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr></table></td>
						<td class="way" valign="middle"><a class="way__link" href="<?php echo esc_url( $url, array( 'https', 'tel', 'mailto' ) ); ?>"><?php echo esc_html( $way ); ?><br><strong class="way__address"><?php echo esc_html( $address ); ?></strong></a></td>
					</tr>
				<?php endforeach; ?>
			</table>
		<?php endif; ?>
		<?php if ( '' !== $closing ) : ?>
			<div class="closing"><?php echo egnitech_one_email_paragraphs( $closing ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
	</td></tr></table>
	<?php
}

/**
 * The shop's promises from Footer & contact, two in a row.
 */
function egnitech_one_email_promises(): void {
	$kinds    = egnitech_one_store_promise_kinds();
	$promises = array_filter( egnitech_one_get_store_details()['promises'], static fn( array $promise ): bool => '' !== $promise['title'] );
	if ( ! $promises ) {
		return;
	}
	?>
	<table role="presentation" class="promises" width="100%" cellpadding="0" cellspacing="0" border="0">
		<?php foreach ( array_chunk( $promises, 2, true ) as $pair ) : ?>
			<tr>
				<?php foreach ( $pair as $kind => $promise ) : ?>
					<td class="promise" width="50%" valign="top">
						<table role="presentation" class="disc" cellpadding="0" cellspacing="0" border="0"><tr><td class="disc__cell disc__cell--calm" width="40" height="40" align="center" valign="middle"><?php echo egnitech_one_email_icon( $kinds[ $kind ]['icon'], 'calm', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr></table>
						<p class="promise__title"><?php echo esc_html( $promise['title'] ); ?></p>
						<?php if ( '' !== $promise['note'] ) : ?>
							<p class="small"><?php echo esc_html( $promise['note'] ); ?></p>
						<?php endif; ?>
					</td>
				<?php endforeach; ?>
				<?php echo 1 === count( $pair ) ? '<td width="50%">&nbsp;</td>' : ''; ?>
			</tr>
		<?php endforeach; ?>
	</table>
	<?php
}

/**
 * Who sent the email and why.
 */
function egnitech_one_email_footer( bool $is_shop, ?WC_Order $order ): void {
	$shop    = get_bloginfo( 'name', 'display' );
	$host    = (string) preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$address = egnitech_one_email_ends_with( 'address' ) ? egnitech_one_get_store_details()['address'] : '';
	$links   = array();
	foreach ( $is_shop || ! egnitech_one_email_ends_with( 'links' ) ? array() : array_slice( egnitech_one_footer_help_pages(), 0, 4, true ) as $url => $title ) {
		$links[] = '<a class="quiet" href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>';
	}

	if ( $is_shop ) {
		/* translators: %s: address of the shop's website. */
		$reason = sprintf( __( 'Sent to you by your own shop, %s.', 'egnitech-one' ), $host );
	} elseif ( $order ) {
		/* translators: %s: address of the shop's website. */
		$reason = sprintf( __( 'You get this email because you placed an order at %s.', 'egnitech-one' ), $host );
	} else {
		/* translators: %s: address of the shop's website. */
		$reason = sprintf( __( 'You get this email because your address was used at %s.', 'egnitech-one' ), $host );
	}
	?>
	<table role="presentation" class="foot" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="foot__cell" align="center">
		<p class="foot__line"><strong><?php echo esc_html( $shop ); ?></strong><?php echo '' === $address ? '' : '<br>' . nl2br( esc_html( $address ) ); ?></p>
		<?php if ( $links ) : ?>
			<p class="foot__line"><?php echo implode( ' &nbsp;&middot;&nbsp; ', $links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?></p>
		<?php endif; ?>
		<p class="foot__line"><?php echo esc_html( $reason ); ?></p>
	</td></tr></table>
	<?php
}
