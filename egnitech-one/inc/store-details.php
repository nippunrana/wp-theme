<?php
declare(strict_types=1);

/**
 * Store details from Theme Options > Footer & contact: the footer line, contact details, promises and
 * payment names, and the two shortcodes that print them.
 *
 * All of it is one setting, EGNITECH_ONE_STORE_DETAILS_OPTION. Nothing here has a default text: a
 * promise is a claim to customers, so only what the owner saved is printed.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Theme Options setting holding every store detail. */
const EGNITECH_ONE_STORE_DETAILS_OPTION = 'egnitech_one_store_details';

/** Longest footer line, promise title and promise note, in characters. */
const EGNITECH_ONE_FOOTER_LINE_LIMIT   = 90;
const EGNITECH_ONE_PROMISE_TITLE_LIMIT = 32;
const EGNITECH_ONE_PROMISE_NOTE_LIMIT  = 60;

/**
 * The four promises a store can make: the icon each is drawn with (inc/woocommerce-trust-badges.php),
 * and the wording Theme Options offers. The wording is a suggestion only and is never printed.
 *
 * @return array<string, array{icon: string, label: string, title: string, note: string}>
 */
function egnitech_one_store_promise_kinds(): array {
	return array(
		'delivery' => array(
			'icon'  => 'truck',
			'label' => __( 'Delivery', 'egnitech-one' ),
			'title' => __( 'Free delivery', 'egnitech-one' ),
			'note'  => __( 'To every state in India', 'egnitech-one' ),
		),
		'payment'  => array(
			'icon'  => 'banknote',
			'label' => __( 'Payment', 'egnitech-one' ),
			'title' => __( 'Cash on delivery', 'egnitech-one' ),
			'note'  => __( 'Pay when your order arrives', 'egnitech-one' ),
		),
		'returns'  => array(
			'icon'  => 'rotate-ccw',
			'label' => __( 'Returns', 'egnitech-one' ),
			'title' => __( '7-day returns', 'egnitech-one' ),
			'note'  => __( 'Not right? Send it back', 'egnitech-one' ),
		),
		'support'  => array(
			'icon'  => 'headset',
			'label' => __( 'Support', 'egnitech-one' ),
			'title' => __( 'WhatsApp and phone help', 'egnitech-one' ),
			'note'  => __( 'Before and after you buy', 'egnitech-one' ),
		),
	);
}

/**
 * The ways to pay the footer can show. Each key but cod is also its picture's file name.
 *
 * @return array<string, string>
 */
function egnitech_one_store_payment_names(): array {
	return array(
		'upi'        => __( 'UPI', 'egnitech-one' ),
		'rupay'      => __( 'RuPay', 'egnitech-one' ),
		'visa'       => __( 'Visa', 'egnitech-one' ),
		'mastercard' => __( 'Mastercard', 'egnitech-one' ),
		'netbanking' => __( 'Net banking', 'egnitech-one' ),
		'cod'        => __( 'Cash on delivery', 'egnitech-one' ),
	);
}

/**
 * One way to pay, as a white card in the footer: its picture from assets/images/payments/, or the
 * words alone for cash on delivery, which has no logo.
 */
function egnitech_one_render_payment( string $payment ): string {
	$name = egnitech_one_store_payment_names()[ $payment ];
	if ( 'cod' === $payment ) {
		return '<li class="has-name">' . esc_html( $name ) . '</li>';
	}

	$file = "assets/images/payments/$payment.svg";
	return sprintf(
		'<li><img src="%1$s" alt="%2$s" width="44" height="28" loading="lazy" decoding="async" /></li>',
		esc_url( add_query_arg( 'ver', egnitech_one_asset_version( get_theme_file_path( $file ) ), get_theme_file_uri( $file ) ) ),
		esc_attr( $name )
	);
}

/**
 * Clean the store details. Runs on save and again on every read, because Theme Options'
 * sanitizers exist only in wp-admin.
 *
 * @return array{line: string, phone: string, whatsapp: string, email: string, address: string, payments: list<string>, promises: array<string, array{title: string, note: string}>}
 */
function egnitech_one_sanitize_store_details( mixed $details ): array {
	$details  = is_array( $details ) ? $details : array();
	$text     = static fn( string $key ): string => is_string( $details[ $key ] ?? null ) ? $details[ $key ] : '';
	$number   = static fn( string $key ): string => trim( (string) preg_replace( '/[^0-9+() -]/', '', $text( $key ) ) );
	$payments = is_array( $details['payments'] ?? null ) ? $details['payments'] : array();

	$promises = array();
	foreach ( array_keys( egnitech_one_store_promise_kinds() ) as $kind ) {
		$promises[ $kind ] = array(
			// Not sanitize_text_field(), which would cut "100% cash" (docs/built-systems/woocommerce-product-page.md).
			'title' => egnitech_one_featured_review_line( $details['promises'][ $kind ]['title'] ?? '', EGNITECH_ONE_PROMISE_TITLE_LIMIT ),
			'note'  => egnitech_one_featured_review_line( $details['promises'][ $kind ]['note'] ?? '', EGNITECH_ONE_PROMISE_NOTE_LIMIT ),
		);
	}

	return array(
		'line'     => egnitech_one_featured_review_line( $text( 'line' ), EGNITECH_ONE_FOOTER_LINE_LIMIT ),
		'phone'    => $number( 'phone' ),
		'whatsapp' => $number( 'whatsapp' ),
		'email'    => sanitize_email( $text( 'email' ) ),
		'address'  => sanitize_textarea_field( $text( 'address' ) ),
		'payments' => array_values( array_intersect( array_keys( egnitech_one_store_payment_names() ), $payments ) ),
		'promises' => $promises,
	);
}

/**
 * The saved store details, every field present.
 */
function egnitech_one_get_store_details(): array {
	return egnitech_one_sanitize_store_details( egnitech_one_get_option( EGNITECH_ONE_STORE_DETAILS_OPTION, array() ) );
}

/**
 * A number as wa.me wants it: digits only, with the country's calling code. One typed without
 * "+" and no longer than ten digits gets the code of the store's own country.
 */
function egnitech_one_whatsapp_digits( string $number ): string {
	$digits = (string) preg_replace( '/\D/', '', $number );
	if ( str_starts_with( $number, '+' ) ) {
		return $digits;
	}

	$digits = ltrim( $digits, '0' );
	if ( strlen( $digits ) <= 10 && class_exists( 'WooCommerce' ) ) {
		$code   = WC()->countries->get_country_calling_code( WC()->countries->get_base_country() );
		$digits = preg_replace( '/\D/', '', (string) $code ) . $digits;
	}
	return $digits;
}

/**
 * The strip of promises, or '' when none has a title.
 */
function egnitech_one_render_store_promises(): string {
	$kinds = egnitech_one_store_promise_kinds();
	$items = '';
	foreach ( egnitech_one_get_store_details()['promises'] as $kind => $promise ) {
		if ( '' === $promise['title'] ) {
			continue;
		}
		$items .= '<li class="egnitech-promise">' . egnitech_one_trust_badge_icon_svg( $kinds[ $kind ]['icon'] )
			. '<span class="egnitech-promise__text"><strong>' . esc_html( $promise['title'] ) . '</strong>'
			. ( '' === $promise['note'] ? '' : '<span>' . esc_html( $promise['note'] ) . '</span>' ) . '</span></li>';
	}

	return '' === $items ? '' : '<ul class="egnitech-promises" role="list" aria-label="' . esc_attr__( 'Our promises', 'egnitech-one' ) . '">' . $items . '</ul>';
}

/**
 * The footer's policies and help pages: published pages only, so a policy that does not exist is
 * never linked. WordPress and WooCommerce record which page is the privacy, terms and returns
 * policy. The others are found by the addresses people normally give them.
 *
 * @return array<string, string> Link text by address.
 */
function egnitech_one_footer_help_pages(): array {
	$returns = (int) get_option( 'woocommerce_refund_returns_page_id' );
	$ids     = array_filter(
		array(
			$returns,
			(int) get_option( 'wp_page_for_privacy_policy' ),
			(int) get_option( 'woocommerce_terms_page_id' ),
		)
	);
	$slugs   = array( 'shipping', 'shipping-policy', 'delivery', 'returns', 'refund-policy', 'refund_returns', 'privacy-policy', 'terms', 'terms-and-conditions', 'terms-of-service', 'about', 'about-us', 'contact', 'contact-us', 'faq', 'faqs' );
	$query   = array(
		'post_type'              => 'page',
		'post_status'            => 'publish',
		'posts_per_page'         => 12,
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	);

	$pages = get_posts( $query + array( 'post_name__in' => $slugs, 'orderby' => 'post_name__in' ) );
	if ( $ids ) {
		$pages = array_merge( $pages, get_posts( $query + array( 'post__in' => $ids, 'orderby' => 'post__in' ) ) );
	}

	$links = array();
	foreach ( $pages as $page ) {
		$links[ (string) get_permalink( $page ) ] = 'terms-and-conditions' === $page->post_name ? __( 'Terms & Conditions', 'egnitech-one' ) : get_the_title( $page );
	}

	// The returns page can hold all three: link to each part when its headings have these anchors.
	$url     = $returns ? (string) get_permalink( $returns ) : '';
	$content = isset( $links[ $url ] ) ? (string) get_post_field( 'post_content', $returns ) : '';
	if ( str_contains( $content, 'id="cancel"' ) && str_contains( $content, 'id="return"' ) && str_contains( $content, 'id="refund"' ) ) {
		unset( $links[ $url ] );
		$links = array(
			$url . '#cancel' => __( 'Cancellation', 'egnitech-one' ),
			$url . '#return' => __( 'Return', 'egnitech-one' ),
			$url . '#refund' => __( 'Refund', 'egnitech-one' ),
		) + $links;
	}
	return $links;
}

/**
 * The footer's shop links: all products, up to five categories that hold products, and the account page.
 *
 * @return array<string, string> Link text by address.
 */
function egnitech_one_footer_shop_links(): array {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return array();
	}

	$links      = array( (string) wc_get_page_permalink( 'shop' ) => __( 'All products', 'egnitech-one' ) );
	$categories = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'number'     => 5,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	foreach ( is_array( $categories ) ? $categories : array() as $category ) {
		$links[ (string) get_term_link( $category ) ] = $category->name;
	}
	$links[ (string) wc_get_page_permalink( 'myaccount' ) ] = __( 'My account', 'egnitech-one' );

	return $links;
}

/**
 * One footer column of links, or '' when it has none.
 *
 * @param array<string, string> $links Link text by address.
 */
function egnitech_one_footer_link_column( string $heading, array $links ): string {
	if ( ! $links ) {
		return '';
	}
	$items = '';
	foreach ( $links as $url => $text ) {
		$items .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a></li>';
	}
	return '<nav class="egnitech-footer__column" aria-label="' . esc_attr( $heading ) . '"><h2>' . esc_html( $heading ) . '</h2><ul role="list">' . $items . '</ul></nav>';
}

/**
 * The logo for the footer's dark background: the dark-mode logo, else the ordinary one on a white
 * plate, else the site's name.
 */
function egnitech_one_footer_logo(): string {
	$name = get_bloginfo( 'name', 'display' );
	$dark = (string) egnitech_one_get_option( 'egnitech_one_dark_logo_url', '' );
	$logo = (int) get_theme_mod( 'custom_logo' );

	if ( '' !== $dark ) {
		// Its real size, so the page does not move when it arrives.
		$id    = attachment_url_to_postid( $dark );
		$size  = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
		$image = '<img src="' . esc_url( set_url_scheme( $dark ) ) . '" alt="' . esc_attr( $name ) . '" loading="lazy" decoding="async"' . ( $size ? ' ' . image_hwstring( $size[1], $size[2] ) : '' ) . '>';
	} elseif ( $logo && wp_attachment_is_image( $logo ) ) {
		$image = '<span class="egnitech-footer__plate">' . wp_get_attachment_image( $logo, 'full', false, array( 'alt' => $name, 'loading' => 'lazy' ) ) . '</span>';
	} else {
		$image = esc_html( $name );
	}
	return '<a class="egnitech-footer__logo" href="' . esc_url( home_url( '/' ) ) . '">' . $image . '</a>';
}

/**
 * The footer's contact column, or '' when no contact detail is saved.
 */
function egnitech_one_footer_contact_column( array $details ): string {
	$rows = '';
	if ( '' !== $details['whatsapp'] ) {
		$rows .= '<li><a class="egnitech-footer__whatsapp" href="' . esc_url( 'https://wa.me/' . egnitech_one_whatsapp_digits( $details['whatsapp'] ) ) . '" target="_blank" rel="noopener">'
			. '<svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>'
			. esc_html__( 'Chat on WhatsApp', 'egnitech-one' ) . '</a></li>';
	}
	if ( '' !== $details['phone'] ) {
		$rows .= '<li><a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $details['phone'] ) ) . '">' . esc_html( $details['phone'] ) . '</a></li>';
	}
	if ( '' !== $details['email'] ) {
		$rows .= '<li><a href="' . esc_url( 'mailto:' . $details['email'] ) . '">' . esc_html( $details['email'] ) . '</a></li>';
	}
	if ( '' !== $details['address'] ) {
		$rows .= '<li><address>' . nl2br( esc_html( $details['address'] ) ) . '</address></li>';
	}

	return '' === $rows ? '' : '<div class="egnitech-footer__column"><h2>' . esc_html__( 'Talk to us', 'egnitech-one' ) . '</h2><ul role="list">' . $rows . '</ul></div>';
}

/**
 * [egnitech_footer]: the footer above its copyright row. A shortcode, not pattern PHP, so it keeps
 * following Theme Options after the footer is saved in the Site Editor.
 */
function egnitech_one_footer_shortcode(): string {
	$details = egnitech_one_get_store_details();
	$line    = '' !== $details['line'] ? $details['line'] : get_bloginfo( 'description' );

	// The shop's front page shows the promises under its first product (inc/woocommerce-shop.php).
	$promises = egnitech_one_is_shop_front() ? '' : egnitech_one_render_store_promises();

	$payments = implode( '', array_map( 'egnitech_one_render_payment', $details['payments'] ) );

	return '<div class="egnitech-footer__main">' . $promises
		. '<div class="egnitech-footer__columns"><div class="egnitech-footer__brand">' . egnitech_one_footer_logo()
		. ( '' === $line ? '' : '<p class="egnitech-footer__line">' . esc_html( $line ) . '</p>' )
		. ( '' === $payments ? '' : '<ul class="egnitech-footer__payments" role="list" aria-label="' . esc_attr__( 'Ways to pay', 'egnitech-one' ) . '">' . $payments . '</ul>' )
		. '</div>'
		. egnitech_one_footer_link_column( __( 'Shop', 'egnitech-one' ), egnitech_one_footer_shop_links() )
		. egnitech_one_footer_link_column( __( 'Help & policies', 'egnitech-one' ), egnitech_one_footer_help_pages() )
		. egnitech_one_footer_contact_column( $details )
		. '</div></div>';
}
add_shortcode( 'egnitech_footer', 'egnitech_one_footer_shortcode' );

/**
 * Every cached page carries the footer, so clear them all when a store detail changes.
 */
function egnitech_one_purge_cache_on_store_details_change(): void {
	egnitech_one_purge_all_site_cache();
}
add_action( 'update_option_' . EGNITECH_ONE_STORE_DETAILS_OPTION, 'egnitech_one_purge_cache_on_store_details_change' );
add_action( 'add_option_' . EGNITECH_ONE_STORE_DETAILS_OPTION, 'egnitech_one_purge_cache_on_store_details_change' );
