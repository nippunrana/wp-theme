<?php
declare(strict_types=1);

/**
 * Theme Options > Footer & contact: the footer, contact details and promises cards (inc/store-details.php),
 * with the Contact Us page card between them (inc/contact/settings-card.php).
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print the Footer, Contact details, Contact Us page and Promises cards.
 */
function egnitech_one_render_store_details_cards(): void {
	$details = egnitech_one_get_store_details();
	$option  = EGNITECH_ONE_STORE_DETAILS_OPTION;
	$fields  = array(
		'whatsapp' => array(
			'title'       => __( 'WhatsApp number', 'egnitech-one' ),
			'help'        => __( 'Shown as the WhatsApp icon, which opens a chat. A 10-digit number gets your store\'s country code.', 'egnitech-one' ),
			'words'       => __( 'chat contact mobile number message', 'egnitech-one' ),
			'type'        => 'tel',
			'placeholder' => '98765 43210',
		),
		'phone'    => array(
			'title'       => __( 'Phone number', 'egnitech-one' ),
			'help'        => __( 'Shown as a phone icon. A tap on a phone starts a call. On a computer the number shows when the mouse is over the icon.', 'egnitech-one' ),
			'words'       => __( 'call contact telephone mobile', 'egnitech-one' ),
			'type'        => 'tel',
			'placeholder' => '+91 98765 43210',
		),
		'email'    => array(
			'title'       => __( 'Email address', 'egnitech-one' ),
			'help'        => __( 'Shown as an envelope icon, which starts an email to this address.', 'egnitech-one' ),
			'words'       => __( 'contact mail support', 'egnitech-one' ),
			'type'        => 'email',
			'placeholder' => 'help@example.com',
		),
	);

	$logo_url = $details['logo'] ? (string) wp_get_attachment_image_url( $details['logo'], 'full' ) : '';

	egnitech_one_card_start( __( 'Footer', 'egnitech-one' ) );
	egnitech_one_setting(
		array(
			'id'    => 'setting-footer-logo',
			'title' => __( 'Footer logo', 'egnitech-one' ),
			'help'  => __( 'Shown in the footer only, straight on its dark background, so choose one with light or bright colours. Leave empty to use your logo from Logo & favicon.', 'egnitech-one' ),
			'words' => __( 'different logo bottom of the page second logo image picture', 'egnitech-one' ),
		),
		static fn() => egnitech_one_picture_field(
			array(
				'name'    => "{$option}[logo]",
				'field'   => 'egnitech-store-logo',
				'value'   => $details['logo'],
				'url'     => set_url_scheme( $logo_url ),
				'preview' => 'egnitech-footer-logo-preview',
				'select'  => 'egnitech_select_footer_logo',
				'remove'  => 'egnitech_remove_footer_logo',
				'label'   => __( 'Choose logo', 'egnitech-one' ),
				'dark'    => true,
			)
		)
	);
	egnitech_one_text_setting(
		'egnitech-store-line',
		array(
			'id'    => 'setting-store-line',
			'title' => __( 'Tagline', 'egnitech-one' ),
			'help'  => __( 'One short sentence under the logo. Leave empty to use the site\'s tagline from Settings > General.', 'egnitech-one' ),
			'words' => __( 'footer line slogan motto sentence under the logo', 'egnitech-one' ),
		),
		array(
			'name'        => "{$option}[line]",
			'value'       => $details['line'],
			'placeholder' => __( 'Small things that make home easier.', 'egnitech-one' ),
			'maxlength'   => EGNITECH_ONE_FOOTER_LINE_LIMIT,
		)
	);
	egnitech_one_menu_setting(
		EGNITECH_ONE_FOOTER_MENU_OPTION,
		__( 'Automatic: shop and policy pages', 'egnitech-one' ),
		array(
			'title' => __( 'Footer menu', 'egnitech-one' ),
			'help'  => __( 'The links beside the logo. A menu item with a submenu becomes a column, with its name as the heading.', 'egnitech-one' ),
			'words' => __( 'footer links secondary menu help about contact shipping returns privacy terms policy policies pages columns menu location', 'egnitech-one' ),
		)
	);
	egnitech_one_card_end();

	egnitech_one_card_start( __( 'Contact details', 'egnitech-one' ), __( 'Shown in the footer of every page and on your Contact Us page. An empty field prints nothing. Visitors see a change as soon as you save it. To show one inside a page\'s own text, type [egnitech_store phone] there, or the same with whatsapp, email or address.', 'egnitech-one' ) );
	foreach ( $fields as $key => $field ) {
		egnitech_one_text_setting(
			"egnitech-store-{$key}",
			array(
				'id'    => "setting-store-{$key}",
				'title' => $field['title'],
				'help'  => $field['help'],
				'words' => $field['words'],
			),
			array(
				'type'        => $field['type'],
				'name'        => "{$option}[{$key}]",
				'value'       => $details[ $key ],
				'placeholder' => $field['placeholder'],
			)
		);
	}
	egnitech_one_setting(
		array(
			'id'    => 'setting-store-address',
			'title' => __( 'Business address', 'egnitech-one' ),
			'help'  => __( 'A real address is one of the first things a careful shopper looks for.', 'egnitech-one' ),
			'words' => __( 'location shop address city contact', 'egnitech-one' ),
			'for'   => 'egnitech-store-address',
		),
		static function () use ( $option, $details ): void {
			?>
			<textarea id="egnitech-store-address" class="egnitech-input" rows="3" name="<?php echo esc_attr( "{$option}[address]" ); ?>"><?php echo esc_textarea( $details['address'] ); ?></textarea>
			<?php
		}
	);
	egnitech_one_setting(
		array(
			'id'    => 'setting-store-payments',
			'title' => __( 'Ways to pay', 'egnitech-one' ),
			'help'  => __( 'Shown as small cards in the footer. Tick only what your checkout really offers.', 'egnitech-one' ),
			'words' => __( 'payment methods logos upi rupay visa mastercard cash on delivery cod net banking', 'egnitech-one' ),
		),
		static function () use ( $option, $details ): void {
			echo '<div class="egnitech-checks">';
			foreach ( egnitech_one_store_payment_names() as $payment => $name ) {
				printf( '<label class="egnitech-check"><input type="checkbox" name="%1$s" value="%2$s" %3$s /> %4$s</label>', esc_attr( "{$option}[payments][]" ), esc_attr( $payment ), checked( in_array( $payment, $details['payments'], true ), true, false ), esc_html( $name ) );
			}
			echo '</div>';
		}
	);
	egnitech_one_card_end();

	egnitech_one_render_contact_page_card();

	egnitech_one_card_start( __( 'Promises', 'egnitech-one' ), __( 'Up to four promises in a strip: under the first product on the shop page, and at the top of the footer on every other page. Customers will hold you to them, so nothing shows until you fill it in.', 'egnitech-one' ) );
	egnitech_one_setting(
		array(
			'id'    => 'setting-promises',
			'title' => __( 'Your promises', 'egnitech-one' ),
			'help'  => __( 'The upper line is the promise, the lower one a detail. A promise with an empty upper line is left out.', 'egnitech-one' ),
			'words' => __( 'free delivery cash on delivery returns support guarantee trust strip usp', 'egnitech-one' ),
			'wide'  => true,
		),
		static function () use ( $option, $details ): void {
			?>
			<div class="egnitech-promises">
				<?php foreach ( egnitech_one_store_promise_kinds() as $kind => $suggestion ) : ?>
					<div class="egnitech-promise">
						<label class="egnitech-field__label" for="egnitech-promise-<?php echo esc_attr( $kind ); ?>"><?php echo esc_html( $suggestion['label'] ); ?></label>
						<input type="text" id="egnitech-promise-<?php echo esc_attr( $kind ); ?>" class="egnitech-input" name="<?php echo esc_attr( "{$option}[promises][{$kind}][title]" ); ?>" value="<?php echo esc_attr( $details['promises'][ $kind ]['title'] ); ?>" placeholder="<?php echo esc_attr( $suggestion['title'] ); ?>" maxlength="<?php echo (int) EGNITECH_ONE_PROMISE_TITLE_LIMIT; ?>" />
						<input type="text" class="egnitech-input" name="<?php echo esc_attr( "{$option}[promises][{$kind}][note]" ); ?>" value="<?php echo esc_attr( $details['promises'][ $kind ]['note'] ); ?>" placeholder="<?php echo esc_attr( $suggestion['note'] ); ?>" maxlength="<?php echo (int) EGNITECH_ONE_PROMISE_NOTE_LIMIT; ?>" aria-label="<?php /* translators: %s: Delivery, Payment, Returns or Support. */ echo esc_attr( sprintf( __( '%s: smaller text', 'egnitech-one' ), $suggestion['label'] ) ); ?>" />
					</div>
				<?php endforeach; ?>
			</div>
			<button type="button" class="egnitech-btn egnitech-fill-suggestions"><?php esc_html_e( 'Fill the empty fields with the suggested wording', 'egnitech-one' ); ?></button>
			<?php
		}
	);
	egnitech_one_card_end();
}
