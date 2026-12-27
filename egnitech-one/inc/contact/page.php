<?php
declare(strict_types=1);

/**
 * The Contact Us page: the shortcodes [egnitech_contact_ways], [egnitech_contact_form] and
 * [egnitech_contact_pages], used by patterns/contact.php.
 *
 * They are shortcodes, not pattern PHP, so that the page keeps following Theme Options after its
 * template is saved in the Site Editor. Every detail comes from Theme Options > Footer & contact.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** An arrow: this leads somewhere. */
const EGNITECH_ONE_CONTACT_ARROW = '<svg class="egnitech-contact-arrow" aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';

/**
 * [egnitech_contact_ways]: WhatsApp, phone, email and address, each only when it is saved.
 */
function egnitech_one_contact_ways_shortcode(): string {
	$details = egnitech_one_get_store_details();
	$ways    = '';
	if ( '' !== $details['whatsapp'] ) {
		$ways .= egnitech_one_contact_way( 'whatsapp', 'https://wa.me/' . egnitech_one_whatsapp_digits( $details['whatsapp'] ), __( 'Chat on WhatsApp', 'egnitech-one' ), $details['whatsapp'] );
	}
	if ( '' !== $details['phone'] ) {
		$ways .= egnitech_one_contact_way( 'phone', 'tel:' . preg_replace( '/[^0-9+]/', '', $details['phone'] ), __( 'Call us', 'egnitech-one' ), $details['phone'] );
	}
	if ( '' !== $details['email'] ) {
		$ways .= egnitech_one_contact_way( 'email', 'mailto:' . $details['email'], __( 'Email us', 'egnitech-one' ), $details['email'] );
	}
	if ( '' !== $details['address'] ) {
		$place = rawurlencode( (string) preg_replace( '/\s+/u', ' ', $details['address'] ) );
		$ways .= egnitech_one_contact_way( 'address', "https://www.google.com/maps/search/?api=1&query=$place", __( 'Find us on the map', 'egnitech-one' ), $details['address'] );
	}
	return '' === $ways ? '' : '<ul class="egnitech-contact-ways" role="list">' . $ways . '</ul>';
}
add_shortcode( 'egnitech_contact_ways', 'egnitech_one_contact_ways_shortcode' );

/**
 * One way to reach the store.
 *
 * @param string $way    "whatsapp", "phone", "email" or "address".
 * @param string $url    Where it leads.
 * @param string $name   What it does.
 * @param string $detail The number or address. Only ever as text: Cloudflare hides an email address
 *                       from spam robots there, but not in a label.
 */
function egnitech_one_contact_way( string $way, string $url, string $name, string $detail ): string {
	return '<li><a class="egnitech-contact-way egnitech-contact-way--' . $way . '" href="' . esc_url( $url ) . '"' . ( str_starts_with( $url, 'https:' ) ? ' target="_blank" rel="noopener"' : '' ) . '>'
		. '<span class="egnitech-contact-way__icon">' . egnitech_one_contact_icon( $way ) . '</span>'
		. '<span class="egnitech-contact-way__text"><strong>' . esc_html( $name ) . '</strong> <span>' . nl2br( esc_html( $detail ) ) . '</span></span>'
		. EGNITECH_ONE_CONTACT_ARROW . '</a></li>';
}

/**
 * [egnitech_contact_pages]: the published pages that may hold the answer already.
 */
function egnitech_one_contact_pages_shortcode(): string {
	$pages = egnitech_one_footer_help_pages();
	unset( $pages[ (string) get_permalink() ] );
	if ( ! $pages ) {
		return '';
	}

	$heading = __( 'Helpful pages', 'egnitech-one' );
	$html    = '<nav class="egnitech-contact-pages" aria-label="' . esc_attr( $heading ) . '"><h2>' . esc_html( $heading ) . '</h2><ul role="list">';
	foreach ( $pages as $url => $title ) {
		$html .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . EGNITECH_ONE_CONTACT_ARROW . '</a></li>';
	}
	return $html . '</ul></nav>';
}
add_shortcode( 'egnitech_contact_pages', 'egnitech_one_contact_pages_shortcode' );

/**
 * [egnitech_contact_form]: the form, and the thank-you that takes its place.
 *
 * nginx keeps the page for everyone, so nothing in it may belong to one visitor: the sum to solve is
 * fetched by patterns/contact/index.js, which also sends the form.
 */
function egnitech_one_contact_form_shortcode(): string {
	// The same words the server answers with, so that a missing field reads the same either way.
	$nothing  = array_fill_keys( array( 'name', 'email', 'phone', 'message' ), '' );
	$missing  = egnitech_one_message_problems( $nothing );
	$mistyped = egnitech_one_message_problems( array( 'email' => '?' ) + $nothing );
	$privacy  = get_the_privacy_policy_link();

	$fields = egnitech_one_contact_field( 'name', __( 'Your name', 'egnitech-one' ), array( 'type' => 'text', 'autocomplete' => 'name', 'maxlength' => '100', 'required' => '', 'data-empty' => $missing['name'] ) )
		. egnitech_one_contact_field( 'email', __( 'Email address', 'egnitech-one' ), array( 'type' => 'email', 'autocomplete' => 'email', 'maxlength' => '191', 'required' => '', 'data-empty' => $missing['email'], 'data-wrong' => $mistyped['email'] ) )
		. egnitech_one_contact_field( 'phone', __( 'Phone number (optional)', 'egnitech-one' ), array( 'type' => 'tel', 'autocomplete' => 'tel', 'maxlength' => '40' ) )
		. egnitech_one_contact_field( 'message', __( 'How can we help?', 'egnitech-one' ), array( 'rows' => '5', 'required' => '', 'data-empty' => $missing['message'] ), class_exists( 'WooCommerce' ) ? __( 'If it is about an order, please add the order number.', 'egnitech-one' ) : '' );

	// Cloudflare Turnstile when Theme Options has it on, else a sum, whose words arrive by script. The sum's
	// field is there either way: an open page, or one kept by nginx, can be older than the setting, and the
	// server then asks for the sum.
	$turnstile = egnitech_one_turnstile_widget( 'contact' );
	$sum       = '<div class="egnitech-contact-sum"' . ( '' === $turnstile ? '' : ' hidden' ) . '>'
		. egnitech_one_contact_field( 'answer', __( 'Quick check', 'egnitech-one' ), array( 'type' => 'text', 'inputmode' => 'numeric', 'autocomplete' => 'off', 'maxlength' => '3', 'required' => '', 'disabled' => '', 'data-empty' => __( 'Please solve this sum.', 'egnitech-one' ) ), __( 'It keeps out spam robots.', 'egnitech-one' ) )
		. '<input type="hidden" name="sum" data-url="' . esc_url( rest_url( 'egnitech-one/v1/message/sum' ) ) . '"></div>';

	return '<form class="egnitech-contact-form" method="post" action="' . esc_url( rest_url( 'egnitech-one/v1/message' ) ) . '" novalidate>'
		. $fields . $turnstile . $sum
		. '<button type="submit" class="wp-element-button egnitech-contact-button">' . esc_html__( 'Send my message', 'egnitech-one' ) . '</button>'
		// Under the button, so that the button does not move between the two clicks of a double click.
		. '<p class="egnitech-contact-error egnitech-contact-form__error" role="alert" hidden data-failed="' . esc_attr__( 'Your message was not sent. Please check your connection and try again.', 'egnitech-one' ) . '"></p>'
		/* translators: %s: a link to the privacy policy. */
		. ( '' === $privacy ? '' : '<p class="egnitech-contact-hint">' . sprintf( esc_html__( 'How we use your details: %s', 'egnitech-one' ), $privacy ) . '</p>' )
		. '</form>'
		. '<div class="egnitech-contact-done" tabindex="-1" hidden>'
		. '<svg aria-hidden="true" focusable="false" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>'
		. '<h2>' . esc_html__( 'Thank you. We have your message.', 'egnitech-one' ) . '</h2>'
		/* translators: %s: the visitor's own email address. */
		. '<p>' . sprintf( esc_html__( 'We will reply to %s.', 'egnitech-one' ), '<strong class="egnitech-contact-done__email"></strong>' ) . '</p>'
		. '<button type="button" class="egnitech-contact-again">' . esc_html__( 'Send another message', 'egnitech-one' ) . '</button>'
		. '</div>'
		. '<noscript><p>' . esc_html__( 'This form needs JavaScript, which is switched off in your browser. Please switch it on, or reach us another way.', 'egnitech-one' ) . '</p></noscript>';
}
add_shortcode( 'egnitech_contact_form', 'egnitech_one_contact_form_shortcode' );

/**
 * One field of the form: its label, the box to type in, and the place for what is wrong. The label stands
 * inside the box, and moves to its top edge once the box is in use (patterns/contact/style.css).
 *
 * @param string                $name       The field's name.
 * @param string                $label      Its label.
 * @param array<string, string> $attributes The box's own attributes. One with "rows" is a textarea.
 *                                          "data-empty" and "data-wrong" are what the script says about it.
 * @param string                $hint       A line under the label, gone once something is typed.
 */
function egnitech_one_contact_field( string $name, string $label, array $attributes, string $hint = '' ): string {
	$id = "egnitech-contact-$name";
	// Never without a placeholder: the stylesheet tells an empty box by it.
	$attributes = array( 'id' => $id, 'name' => $name ) + $attributes + array( 'placeholder' => '' === $hint ? ' ' : $hint, 'aria-describedby' => "$id-error" );
	$html       = '';
	foreach ( $attributes as $attribute => $value ) {
		$html .= " $attribute=\"" . esc_attr( $value ) . '"';
	}

	return "<div class=\"egnitech-contact-field\"><label for=\"$id\">" . esc_html( $label ) . '</label>'
		. ( isset( $attributes['rows'] ) ? "<textarea$html></textarea>" : "<input$html>" )
		. "<p class=\"egnitech-contact-error\" id=\"$id-error\" hidden></p></div>";
}
