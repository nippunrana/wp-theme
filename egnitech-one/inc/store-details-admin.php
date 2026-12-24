<?php
declare(strict_types=1);

/**
 * Theme Options > Footer: the store details cards (inc/store-details.php).
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print the Store Details and Promises cards.
 */
function egnitech_one_render_store_details_cards(): void {
	$details = egnitech_one_get_store_details();
	$option  = EGNITECH_ONE_STORE_DETAILS_OPTION;
	$fields  = array(
		'line'     => array( 'text', __( 'Footer line', 'egnitech-one' ), __( 'One short sentence under the logo, in large type. Leave empty to use the site\'s tagline from Settings > General.', 'egnitech-one' ), __( 'Small things that make home easier.', 'egnitech-one' ) ),
		'whatsapp' => array( 'tel', __( 'WhatsApp number', 'egnitech-one' ), __( 'Shown as a "Chat on WhatsApp" button. A 10-digit number gets your store\'s country code.', 'egnitech-one' ), '98765 43210' ),
		'phone'    => array( 'tel', __( 'Phone number', 'egnitech-one' ), __( 'Shown as you type it here. Tapping it on a phone starts a call.', 'egnitech-one' ), '+91 98765 43210' ),
		'email'    => array( 'email', __( 'Email address', 'egnitech-one' ), '', 'help@example.com' ),
	);
	?>
	<div class="egnitech-card">
		<div class="egnitech-card-header">
			<h2 class="egnitech-card-title"><?php esc_html_e( 'Store Details', 'egnitech-one' ); ?></h2>
			<p class="egnitech-card-desc"><?php esc_html_e( 'Shown in the footer of every page. An empty field prints nothing. The Help links fill themselves in: publish a page called About, Contact, Shipping Policy, Returns, Privacy Policy or Terms, and it appears. Saving a change clears the page cache, so visitors see it straight away.', 'egnitech-one' ); ?></p>
		</div>
		<div class="egnitech-card-body">
			<?php foreach ( $fields as $key => list( $type, $label, $help, $placeholder ) ) : ?>
				<div class="egnitech-option-row">
					<div class="egnitech-option-info">
						<label for="egnitech-store-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
						<?php if ( '' !== $help ) : ?>
							<p class="description"><?php echo esc_html( $help ); ?></p>
						<?php endif; ?>
					</div>
					<div class="egnitech-option-control">
						<input type="<?php echo esc_attr( $type ); ?>" id="egnitech-store-<?php echo esc_attr( $key ); ?>" class="egnitech-input" name="<?php echo esc_attr( "{$option}[{$key}]" ); ?>" value="<?php echo esc_attr( $details[ $key ] ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>"<?php echo 'line' === $key ? ' maxlength="' . (int) EGNITECH_ONE_FOOTER_LINE_LIMIT . '"' : ''; ?> />
					</div>
				</div>
			<?php endforeach; ?>

			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label for="egnitech-store-address"><?php esc_html_e( 'Business address', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'A real address is one of the first things a careful shopper looks for.', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<textarea id="egnitech-store-address" class="egnitech-textarea" rows="3" name="<?php echo esc_attr( "{$option}[address]" ); ?>"><?php echo esc_textarea( $details['address'] ); ?></textarea>
				</div>
			</div>

			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Ways to pay', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'Tick only what your checkout really offers.', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<?php foreach ( egnitech_one_store_payment_names() as $payment => $name ) : ?>
						<p><label><input type="checkbox" name="<?php echo esc_attr( "{$option}[payments][]" ); ?>" value="<?php echo esc_attr( $payment ); ?>" <?php checked( in_array( $payment, $details['payments'], true ) ); ?> /> <?php echo esc_html( $name ); ?></label></p>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</div>

	<div class="egnitech-card" id="egnitech-store-promises">
		<div class="egnitech-card-header">
			<h2 class="egnitech-card-title"><?php esc_html_e( 'Promises', 'egnitech-one' ); ?></h2>
			<p class="egnitech-card-desc"><?php esc_html_e( 'A strip of up to four promises: under the first product on the shop page, and at the top of the footer on every other page. Customers will hold you to them, so nothing shows until you fill it in. A promise with an empty title is left out.', 'egnitech-one' ); ?></p>
		</div>
		<div class="egnitech-card-body">
			<?php foreach ( egnitech_one_store_promise_kinds() as $kind => $suggestion ) : ?>
				<div class="egnitech-option-row">
					<div class="egnitech-option-info">
						<label for="egnitech-promise-<?php echo esc_attr( $kind ); ?>"><?php echo esc_html( $suggestion['label'] ); ?></label>
					</div>
					<div class="egnitech-option-control">
						<p><input type="text" id="egnitech-promise-<?php echo esc_attr( $kind ); ?>" class="egnitech-input" name="<?php echo esc_attr( "{$option}[promises][{$kind}][title]" ); ?>" value="<?php echo esc_attr( $details['promises'][ $kind ]['title'] ); ?>" placeholder="<?php echo esc_attr( $suggestion['title'] ); ?>" maxlength="<?php echo (int) EGNITECH_ONE_PROMISE_TITLE_LIMIT; ?>" /></p>
						<p><input type="text" class="egnitech-input" name="<?php echo esc_attr( "{$option}[promises][{$kind}][note]" ); ?>" value="<?php echo esc_attr( $details['promises'][ $kind ]['note'] ); ?>" placeholder="<?php echo esc_attr( $suggestion['note'] ); ?>" maxlength="<?php echo (int) EGNITECH_ONE_PROMISE_NOTE_LIMIT; ?>" aria-label="<?php /* translators: %s: Delivery, Payment, Returns or Support. */ echo esc_attr( sprintf( __( '%s: smaller text', 'egnitech-one' ), $suggestion['label'] ) ); ?>" /></p>
					</div>
				</div>
			<?php endforeach; ?>
			<p><button type="button" class="button egnitech-fill-suggestions"><?php esc_html_e( 'Fill the empty fields with the suggested wording', 'egnitech-one' ); ?></button></p>
		</div>
	</div>
	<?php
}
