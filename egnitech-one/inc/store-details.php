<?php
declare(strict_types=1);

/**
 * Store details from Theme Options > Footer & contact: the tagline, contact details, promises and
 * payment names, and the shortcodes that print them.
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
 * @return array{logo: int, line: string, phone: string, whatsapp: string, email: string, address: string, payments: list<string>, promises: array<string, array{title: string, note: string}>}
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
		'logo'     => is_numeric( $details['logo'] ?? null ) ? absint( $details['logo'] ) : 0,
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
 * @return array<string, string> Page title by address.
 */
function egnitech_one_footer_help_pages(): array {
	$ids   = array_filter(
		array(
			(int) get_option( 'woocommerce_refund_returns_page_id' ),
			(int) get_option( 'wp_page_for_privacy_policy' ),
			(int) get_option( 'woocommerce_terms_page_id' ),
		)
	);
	$slugs = array( 'shipping', 'shipping-policy', 'delivery', 'returns', 'refund-policy', 'refund_returns', 'privacy-policy', 'terms', 'terms-and-conditions', 'terms-of-service', 'about', 'about-us', 'contact', 'contact-us', 'faq', 'faqs' );
	$query = array(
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
		$links[ (string) get_permalink( $page ) ] = get_the_title( $page );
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
	$items = '';
	foreach ( $links as $url => $text ) {
		$items .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a></li>';
	}
	return egnitech_one_footer_column( $heading, $items );
}

/**
 * One footer column around ready-made list items, or '' when there are none.
 */
function egnitech_one_footer_column( string $heading, string $items ): string {
	return '' === $items ? '' : '<nav class="egnitech-footer__column" aria-label="' . esc_attr( $heading ) . '"><h2>' . esc_html( $heading ) . '</h2><ul role="list">' . $items . '</ul></nav>';
}

/**
 * The logo for the footer's dark background: the dark-mode logo, else the ordinary one on a white
 * plate, else the site's name.
 */
function egnitech_one_footer_logo(): string {
	$name = get_bloginfo( 'name', 'display' );
	$own  = egnitech_one_get_store_details()['logo'];
	$dark = (string) egnitech_one_get_option( 'egnitech_one_dark_logo_url', '' );
	$logo = (int) get_theme_mod( 'custom_logo' );

	if ( $own && wp_attachment_is_image( $own ) ) {
		$image = wp_get_attachment_image( $own, 'full', false, array( 'alt' => $name, 'loading' => 'lazy' ) );
	} elseif ( '' !== $dark ) {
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
 * The picture for one way to reach the store: "whatsapp", "phone", "email" or "address".
 *
 * Icons: phone, mail and map pin from Lucide 1.96.0 (licence text in inc/woocommerce-trust-badges.php), the
 * WhatsApp logo from Simple Icons 16.41.0 (CC0). The logo is a trademark of WhatsApp LLC.
 */
function egnitech_one_contact_icon( string $way ): string {
	$line   = 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
	$shapes = array(
		'whatsapp' => '<path fill="currentColor" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>',
		'phone'    => '<path ' . $line . ' d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/>',
		'email'    => '<g ' . $line . '><path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"/><rect x="2" y="4" width="20" height="16" rx="2"/></g>',
		'address'  => '<g ' . $line . '><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></g>',
	);
	return '<svg aria-hidden="true" focusable="false" width="26" height="26" viewBox="0 0 24 24">' . $shapes[ $way ] . '</svg>';
}

/**
 * One round contact button in the footer. Its label is read aloud, and shows when a mouse is over it.
 */
function egnitech_one_footer_contact_button( string $way, string $url, string $label ): string {
	return '<li><a class="egnitech-footer__contact egnitech-footer__contact--' . $way . '" href="' . esc_url( $url ) . '" title="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $label ) . '"'
		. ( 'whatsapp' === $way ? ' target="_blank" rel="noopener"' : '' ) . '>'
		. egnitech_one_contact_icon( $way ) . '</a></li>';
}

/**
 * The footer's contact column, or '' when no contact detail is saved.
 */
function egnitech_one_footer_contact_column( array $details ): string {
	$buttons = '';
	if ( '' !== $details['whatsapp'] ) {
		$buttons .= egnitech_one_footer_contact_button( 'whatsapp', 'https://wa.me/' . egnitech_one_whatsapp_digits( $details['whatsapp'] ), __( 'Chat on WhatsApp', 'egnitech-one' ) );
	}
	if ( '' !== $details['phone'] ) {
		/* translators: %s: phone number. */
		$buttons .= egnitech_one_footer_contact_button( 'phone', 'tel:' . preg_replace( '/[^0-9+]/', '', $details['phone'] ), sprintf( __( 'Call %s', 'egnitech-one' ), $details['phone'] ) );
	}
	if ( '' !== $details['email'] ) {
		$buttons .= egnitech_one_footer_contact_button( 'email', 'mailto:' . $details['email'], __( 'Send us an email', 'egnitech-one' ) );
	}

	$column  = '' === $buttons ? '' : '<ul class="egnitech-footer__contacts" role="list">' . $buttons . '</ul>';
	$column .= '' === $details['address'] ? '' : '<address>' . nl2br( esc_html( $details['address'] ) ) . '</address>';

	return '' === $column ? '' : '<div class="egnitech-footer__column"><h2>' . esc_html__( 'Talk to us', 'egnitech-one' ) . '</h2>' . $column . '</div>';
}

/**
 * [egnitech_footer]: the footer above its copyright row. A shortcode, not pattern PHP, so it keeps
 * following Theme Options after the footer is saved in the Site Editor.
 */
function egnitech_one_footer_shortcode(): string {
	$details = egnitech_one_get_store_details();
	$line    = '' !== $details['line'] ? $details['line'] : get_bloginfo( 'description' );

	// The shop's front page shows the promises under its first product (inc/woocommerce-shop.php), the
	// homepage under its slides (inc/shop-home.php).
	$promises = egnitech_one_is_shop_front() || egnitech_one_page_shows_promises() ? '' : egnitech_one_render_store_promises();

	$payments = implode( '', array_map( 'egnitech_one_render_payment', $details['payments'] ) );

	// The menu chosen in Theme Options, else the shop's and the policy pages' links (inc/menus.php).
	$menu  = egnitech_one_chosen_menu( EGNITECH_ONE_FOOTER_MENU_OPTION );
	$links = $menu ? egnitech_one_footer_menu_columns( $menu )
		: egnitech_one_footer_link_column( __( 'Shop', 'egnitech-one' ), egnitech_one_footer_shop_links() )
		. egnitech_one_footer_link_column( __( 'Help & policies', 'egnitech-one' ), egnitech_one_footer_help_pages() );

	return '<div class="egnitech-footer__main">' . $promises
		. '<div class="egnitech-footer__columns"><div class="egnitech-footer__brand">' . egnitech_one_footer_logo()
		. ( '' === $line ? '' : '<p class="egnitech-footer__line">' . esc_html( $line ) . '</p>' )
		. ( '' === $payments ? '' : '<ul class="egnitech-footer__payments" role="list" aria-label="' . esc_attr__( 'Ways to pay', 'egnitech-one' ) . '">' . $payments . '</ul>' )
		. '</div>'
		. $links
		. egnitech_one_footer_contact_column( $details )
		. '</div></div>';
}
add_shortcode( 'egnitech_footer', 'egnitech_one_footer_shortcode' );

/**
 * [egnitech_store phone], and the same with whatsapp, email or address: that one detail inside a
 * page's own text, so that the policy pages follow Theme Options too. Nothing for an empty detail.
 */
function egnitech_one_store_shortcode( array|string $atts ): string {
	$way    = is_array( $atts ) ? ( $atts[0] ?? '' ) : '';
	$detail = in_array( $way, array( 'phone', 'whatsapp', 'email', 'address' ), true ) ? egnitech_one_get_store_details()[ $way ] : '';
	if ( '' === $detail ) {
		return '';
	}
	if ( 'address' === $way ) {
		return esc_html( (string) preg_replace( '/,?\s*\n\s*/', ', ', $detail ) );
	}

	$url = match ( $way ) {
		'phone'    => 'tel:' . preg_replace( '/[^0-9+]/', '', $detail ),
		'whatsapp' => 'https://wa.me/' . egnitech_one_whatsapp_digits( $detail ),
		'email'    => 'mailto:' . $detail,
	};
	return '<a href="' . esc_url( $url ) . '">' . esc_html( $detail ) . '</a>';
}
add_shortcode( 'egnitech_store', 'egnitech_one_store_shortcode' );

/**
 * Every cached page carries the footer, so clear them all when a store detail changes.
 */
function egnitech_one_purge_cache_on_store_details_change(): void {
	egnitech_one_purge_all_site_cache();
}
add_action( 'update_option_' . EGNITECH_ONE_STORE_DETAILS_OPTION, 'egnitech_one_purge_cache_on_store_details_change' );
add_action( 'add_option_' . EGNITECH_ONE_STORE_DETAILS_OPTION, 'egnitech_one_purge_cache_on_store_details_change' );
