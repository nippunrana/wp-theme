<?php
declare(strict_types=1);

/**
 * Order emails: the page of one email. On one side when it goes out and its words, on the other what the
 * customer gets, which follows what is typed (assets/js/admin-order-emails.js).
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ----- Fields ----- */

/**
 * Print a line or a box to type in, with its label.
 *
 * @param string $name  Field of the email.
 * @param array{label: string, value: string, empty?: string, note?: string, rows?: int, type?: string, is_words?: bool, class?: string} $field
 *        "empty" is shown while nothing is typed. "is_words": it can hold words in braces.
 */
function egnitech_one_email_text_field( string $name, array $field ): void {
	$attrs = egnitech_one_attributes(
		array(
			'id'               => "email-$name",
			'name'             => "fields[$name]",
			'class'            => 'egnitech-input',
			'placeholder'      => $field['empty'] ?? null,
			'data-words'       => ! empty( $field['is_words'] ),
			'aria-describedby' => isset( $field['note'] ) ? "email-$name-note" : null,
		)
	);
	?>
	<div class="egnitech-editor__field <?php echo esc_attr( $field['class'] ?? '' ); ?>">
		<label class="egnitech-field__label" for="<?php echo esc_attr( "email-$name" ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
		<?php if ( isset( $field['rows'] ) ) : ?>
			<textarea<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?> rows="<?php echo (int) $field['rows']; ?>"><?php echo esc_textarea( $field['value'] ); ?></textarea>
		<?php else : ?>
			<input type="<?php echo esc_attr( $field['type'] ?? 'text' ); ?>"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?> value="<?php echo esc_attr( $field['value'] ); ?>" />
		<?php endif; ?>
		<?php if ( isset( $field['note'] ) ) : ?>
			<p class="egnitech-note" id="<?php echo esc_attr( "email-$name-note" ); ?>"><?php echo esc_html( $field['note'] ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Print a list to choose from, with its label.
 *
 * @param array<string, string> $choices Value => name.
 */
function egnitech_one_email_select_field( string $name, string $label, array $choices, string $value, string $note = '' ): void {
	?>
	<div class="egnitech-editor__field">
		<label class="egnitech-field__label" for="<?php echo esc_attr( "email-$name" ); ?>"><?php echo esc_html( $label ); ?></label>
		<?php egnitech_one_email_select( $name, $choices, $value ); ?>
		<?php if ( '' !== $note ) : ?>
			<p class="egnitech-note"><?php echo esc_html( $note ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Print a list to choose from.
 *
 * @param array<string, string> $choices Value => name.
 */
function egnitech_one_email_select( string $name, array $choices, string $value, string $label = '' ): void {
	?>
	<select class="egnitech-input" id="<?php echo esc_attr( "email-$name" ); ?>" name="<?php echo esc_attr( "fields[$name]" ); ?>"<?php echo egnitech_one_attributes( array( 'aria-label' => $label ?: null ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>>
		<?php foreach ( $choices as $choice => $words ) : ?>
			<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $choice, $value ); ?>><?php echo esc_html( $words ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}

/* ----- The page of one email ----- */

/**
 * Print the page of one email.
 *
 * @param string               $id    Its id, or only the prefix for a new one of the shop's own.
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_render_email_editor( string $id, array $email ): void {
	$is_new = EGNITECH_ONE_OWN_EMAIL_PREFIX === $id;
	?>
	<form class="egnitech-editor" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php egnitech_one_emails_form_fields( $id ); ?>
		<div class="egnitech-editor__head">
			<a class="egnitech-editor__back" href="<?php echo esc_url( egnitech_one_emails_url() ); ?>"><?php esc_html_e( 'All emails', 'egnitech-one' ); ?></a>
			<h2 class="egnitech-editor__title"><?php echo esc_html( $is_new ? __( 'New email', 'egnitech-one' ) : $email['name'] ); ?></h2>
			<?php if ( ! $email['own'] ) : ?>
				<p class="egnitech-editor__about"><?php echo esc_html( $email['about'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="egnitech-editor__fields">
			<?php
			egnitech_one_render_email_timing( $email );
			$email['fixed'] ? egnitech_one_render_fixed_words() : egnitech_one_render_email_words( $id, $email );
			egnitech_one_render_email_parts( $email );
			egnitech_one_render_email_buttons( $id, $email );
			?>
		</div>
		<?php egnitech_one_render_email_preview( $id, $email ); ?>
	</form>
	<?php
}

/**
 * Print the card that says when an email goes out and to whom.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_render_email_timing( array $email ): void {
	?>
	<div class="egnitech-card">
		<div class="egnitech-editor__switch">
			<h3 class="egnitech-card__title"><label for="email-on"><?php esc_html_e( 'Send this email', 'egnitech-one' ); ?></label></h3>
			<?php if ( $email['always'] ) : ?>
				<span class="egnitech-mail__always" id="email-on"><?php esc_html_e( 'Always on', 'egnitech-one' ); ?></span>
			<?php else : ?>
				<input type="checkbox" class="egnitech-switch" id="email-on" name="fields[on]" value="1" <?php checked( ! $email['off'] ); ?> />
			<?php endif; ?>
		</div>
		<?php if ( $email['own'] || 'status' === $email['sent'] || 'shop' === $email['to'] && ! $email['fixed'] ) : ?>
			<div class="egnitech-editor__body">
				<?php
				if ( $email['own'] ) {
					egnitech_one_email_text_field( 'name', array( 'label' => __( 'Name, only for you', 'egnitech-one' ), 'value' => $email['name'], 'empty' => __( 'e.g. How to charge it', 'egnitech-one' ) ) );
					egnitech_one_email_select_field( 'at', __( 'When an order gets the status', 'egnitech-one' ), egnitech_one_email_moments(), $email['at'][0] );
				}
				if ( 'status' === $email['sent'] ) {
					egnitech_one_render_email_wait( $email );
					egnitech_one_email_select_field( 'only', __( 'For', 'egnitech-one' ), egnitech_one_email_payments(), $email['only'] );
				}
				if ( $email['own'] ) {
					egnitech_one_email_select_field( 'to', __( 'Send it to', 'egnitech-one' ), array( 'customer' => __( 'The customer', 'egnitech-one' ), 'shop' => __( 'You', 'egnitech-one' ) ), $email['to'] );
				}
				if ( $email['own'] || 'shop' === $email['to'] ) {
					$usual = egnitech_one_usual_recipient( $email );
					egnitech_one_email_text_field(
						'send_to',
						array(
							'label' => __( 'Your email address', 'egnitech-one' ),
							'value' => $email['send_to'],
							'empty' => $usual,
							/* translators: %s: email address. */
							'note'  => sprintf( __( 'Empty sends it to %s. Put a comma between several addresses.', 'egnitech-one' ), $usual ),
							'class' => 'is-for-shop',
						)
					);
				}
				?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Print the fields for how long an email waits.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_render_email_wait( array $email ): void {
	?>
	<fieldset class="egnitech-editor__field">
		<legend class="egnitech-field__label"><?php esc_html_e( 'Wait before sending', 'egnitech-one' ); ?></legend>
		<div class="egnitech-editor__wait">
			<input type="number" class="egnitech-input" id="email-wait" name="fields[wait]" min="0" max="365" inputmode="numeric" aria-label="<?php esc_attr_e( 'How long', 'egnitech-one' ); ?>" value="<?php echo (int) $email['wait'][0]; ?>" />
			<?php egnitech_one_email_select( 'unit', array_map( static fn( array $unit ): string => $unit['name'], egnitech_one_wait_units() ), $email['wait'][1], __( 'Unit', 'egnitech-one' ) ); ?>
		</div>
		<p class="egnitech-note"><?php esc_html_e( '0 sends it at once.', 'egnitech-one' ); ?> <span class="is-for-pending"><?php esc_html_e( 'With this status it waits at least 15 minutes, because every order has it while the customer is still paying.', 'egnitech-one' ); ?></span></p>
	</fieldset>
	<?php
}

/**
 * Where an email to the shop goes when the journey names no address.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_usual_recipient( array $email ): string {
	foreach ( WC()->mailer()->get_emails() as $original ) {
		if ( isset( $email['wc'][0] ) && $original->id === $email['wc'][0] && $original->recipient ) {
			return (string) $original->recipient;
		}
	}
	return (string) get_option( 'admin_email' );
}

/**
 * Print the card with an email's words.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_render_email_words( string $id, array $email ): void {
	$standard = egnitech_one_in_shop_language( static fn(): array => egnitech_one_unchanged_email( $id ) );
	$fields   = array(
		'subject'  => array( 'label' => __( 'Subject', 'egnitech-one' ), 'empty' => $standard['subject'] ),
		'preview'  => array( 'label' => __( 'Line after the subject', 'egnitech-one' ), 'note' => __( 'The inbox shows it next to the subject. Say something the subject does not.', 'egnitech-one' ) ),
		'headline' => array( 'label' => __( 'Headline', 'egnitech-one' ), 'empty' => $standard['headline'] ),
		'text'     => array( 'label' => __( 'Message', 'egnitech-one' ), 'rows' => 6 ),
	);
	if ( $email['own'] || '' !== $email['link'] ) {
		$fields['button'] = array( 'label' => __( 'Words on the button', 'egnitech-one' ), 'class' => 'is-for-button', 'empty' => in_array( 'button', $email['needs'], true ) ? $standard['button'] : null );
	}
	?>
	<div class="egnitech-card">
		<div class="egnitech-card__head">
			<h3 class="egnitech-card__title"><?php esc_html_e( 'Words', 'egnitech-one' ); ?></h3>
		</div>
		<div class="egnitech-editor__body">
			<?php
			egnitech_one_render_placeholders( $email );
			foreach ( $fields as $name => $field ) {
				egnitech_one_email_text_field( $name, $field + array( 'value' => $email[ $name ], 'is_words' => true ) );
				if ( 'text' === $name && $email['own'] ) {
					egnitech_one_email_select_field( 'link', __( 'The button leads to', 'egnitech-one' ), egnitech_one_email_link_choices(), $email['link'] );
					egnitech_one_email_text_field( 'address', array( 'label' => __( 'Address', 'egnitech-one' ), 'value' => $email['address'], 'type' => 'url', 'empty' => 'https://', 'class' => 'is-for-address' ) );
				}
			}
			?>
		</div>
	</div>
	<?php
}

/**
 * The parts an email can have under its words, as the shop reads them.
 *
 * @return array<string, array{string, string}> Part => name, what it shows. The second is escaped.
 */
function egnitech_one_email_part_names(): array {
	return array(
		'progress' => array( __( 'Order progress', 'egnitech-one' ), esc_html__( 'Confirmed, Packing, On its way, Delivered.', 'egnitech-one' ) ),
		'button'   => array( __( 'Button', 'egnitech-one' ), '' ),
		'payment'  => array( __( 'Payment', 'egnitech-one' ), esc_html__( 'What is paid or still to pay, and how.', 'egnitech-one' ) ),
		'tracking' => array( __( 'Parcel and tracking number', 'egnitech-one' ), esc_html__( 'With the customer\'s address and the button to follow the parcel.', 'egnitech-one' ) ),
		'items'    => array( __( 'Products', 'egnitech-one' ), esc_html__( 'What was ordered, without the total.', 'egnitech-one' ) ),
		'order'    => array( __( 'Products and total', 'egnitech-one' ), esc_html__( 'What was ordered, delivery and the total.', 'egnitech-one' ) ),
		'address'  => array( __( 'Customer\'s address', 'egnitech-one' ), esc_html__( 'Where the order goes, with the phone number.', 'egnitech-one' ) ),
		'review'   => array( __( 'Product and stars', 'egnitech-one' ), esc_html__( 'Each star opens the review form.', 'egnitech-one' ) ),
		'refund'   => array( __( 'Refunded amount', 'egnitech-one' ), '' ),
		'note'     => array( __( 'Your note', 'egnitech-one' ), esc_html__( 'What you wrote on the order.', 'egnitech-one' ) ),
		'stock'    => array( __( 'Product', 'egnitech-one' ), esc_html__( 'With how many are left.', 'egnitech-one' ) ),
	);
}

/**
 * Print the card with a switch for each part of an email, in the order they stand in it.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_render_email_parts( array $email ): void {
	$design = egnitech_one_email_design();
	$names  = egnitech_one_email_part_names();
	$ends   = egnitech_one_email_end_names();
	$is_on  = static fn( string $part ): bool => ! in_array( $part, $email['hide'], true );
	$off    = esc_html__( 'Switched off for every email under Design.', 'egnitech-one' );
	?>
	<div class="egnitech-card">
		<div class="egnitech-card__head">
			<h3 class="egnitech-card__title"><?php esc_html_e( 'What it shows', 'egnitech-one' ); ?></h3>
			<p class="egnitech-card__help"><?php esc_html_e( 'For this email only.', 'egnitech-one' ); ?> <a href="<?php echo esc_url( egnitech_one_emails_url( array( 'tab' => 'design' ) ) ); ?>"><?php esc_html_e( 'Switch something off in every email', 'egnitech-one' ); ?></a></p>
		</div>
		<?php
		if ( $email['own'] ) {
			egnitech_one_email_part_switch( 'items', 'fields[items]', $names['items'], $email['items'] );
		} else {
			foreach ( $email['parts'] as $part ) {
				[ $title, $help ] = $names[ $part ];
				egnitech_one_email_part_switch( $part, "fields[show][$part]", array( $title, 'progress' === $part && ! $design['progress'] ? $off : $help ), $is_on( $part ), in_array( $part, $email['needs'], true ) );
			}
		}
		foreach ( egnitech_one_email_end( $email ) as $end ) {
			[ $title, $help ] = $ends[ $end ];
			egnitech_one_email_part_switch( "end-$end", "fields[show][end-$end]", array( $title, $design[ $end ] ? $help : $off ), $is_on( "end-$end" ) );
		}
		?>
	</div>
	<?php
}

/**
 * Print the switch of one part, or that it is always there. A switch that is off is sent as '', so that a
 * page that was opened before a part existed does not switch it off.
 *
 * @param array{string, string} $words Its name and what it shows. The second is escaped.
 */
function egnitech_one_email_part_switch( string $part, string $field, array $words, bool $is_on, bool $is_needed = false ): void {
	egnitech_one_setting(
		array( 'id' => "part-$part", 'title' => $words[0], 'help' => $words[1] ) + ( $is_needed ? array() : array( 'for' => "part-$part-on" ) ),
		static function () use ( $part, $field, $is_on, $is_needed ): void {
			if ( $is_needed ) {
				echo '<span class="egnitech-mail__always">' . esc_html__( 'Always shown', 'egnitech-one' ) . '</span>';
				return;
			}
			printf( '<input type="hidden" name="%2$s" value="" /><input type="checkbox" class="egnitech-switch" id="part-%1$s-on" name="%2$s" value="1" %3$s />', esc_attr( $part ), esc_attr( $field ), checked( $is_on, true, false ) );
		}
	);
}

/**
 * Print the words that change with each order. A click puts one where the cursor is.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_render_placeholders( array $email ): void {
	$known = array_intersect_key( egnitech_one_email_placeholders(), egnitech_one_email_values( $email, egnitech_one_sample_about( $email ) ) );
	?>
	<div class="egnitech-placeholders">
		<p class="egnitech-note"><?php esc_html_e( 'Click to add what is different for each order:', 'egnitech-one' ); ?></p>
		<?php foreach ( $known as $placeholder => $name ) : ?>
			<button type="button" class="egnitech-placeholder" data-insert="{<?php echo esc_attr( $placeholder ); ?>}"><?php echo esc_html( $name ); ?></button>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Say why the words of an email cannot be changed.
 */
function egnitech_one_render_fixed_words(): void {
	?>
	<div class="egnitech-card">
		<div class="egnitech-card__head">
			<h3 class="egnitech-card__title"><?php esc_html_e( 'Words', 'egnitech-one' ); ?></h3>
			<p class="egnitech-card__help"><?php esc_html_e( 'They follow from the product: running low, sold out, or ordered without being in stock.', 'egnitech-one' ); ?></p>
		</div>
		<div class="egnitech-editor__body"></div>
	</div>
	<?php
}

/**
 * Print the buttons under the fields.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_render_email_buttons( string $id, array $email ): void {
	$is_new = EGNITECH_ONE_OWN_EMAIL_PREFIX === $id;
	?>
	<div class="egnitech-editor__buttons">
		<button name="do" value="save" class="egnitech-btn egnitech-btn--primary"><?php echo esc_html( $is_new ? __( 'Add this email', 'egnitech-one' ) : __( 'Save', 'egnitech-one' ) ); ?></button>
		<?php if ( $email['own'] && ! $is_new ) : ?>
			<button name="do" value="delete" class="egnitech-btn egnitech-btn--quiet egnitech-btn--danger" data-confirm="<?php esc_attr_e( 'Delete this email? It is not sent any more, also not to orders that are waiting for it.', 'egnitech-one' ); ?>"><?php esc_html_e( 'Delete', 'egnitech-one' ); ?></button>
		<?php elseif ( $email['changed'] ) : ?>
			<button name="do" value="standard" class="egnitech-btn egnitech-btn--quiet" data-confirm="<?php esc_attr_e( 'Put back the theme\'s own words and timing? Yours are deleted.', 'egnitech-one' ); ?>"><?php esc_html_e( 'Undo all my changes', 'egnitech-one' ); ?></button>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Print what the customer gets: the line in the inbox, the email, and a way to send it to oneself.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_render_email_preview( string $id, array $email ): void {
	$message = egnitech_one_in_shop_language( static fn(): array => egnitech_one_build_sample( $id, $email ) );
	$from    = egnitech_one_email_from()[0];
	?>
	<section class="egnitech-editor__preview" aria-label="<?php esc_attr_e( 'Preview', 'egnitech-one' ); ?>">
		<div class="egnitech-inbox">
			<span class="egnitech-inbox__face" aria-hidden="true"><?php echo esc_html( mb_substr( $from, 0, 1 ) ); ?></span>
			<p class="egnitech-inbox__from"><?php echo esc_html( $from ); ?></p>
			<p class="egnitech-inbox__subject"><?php echo esc_html( $message['subject'] ); ?></p>
			<p class="egnitech-inbox__preview"><?php echo esc_html( $message['preview'] ); ?></p>
		</div>
		<fieldset class="egnitech-screens">
			<legend class="screen-reader-text"><?php esc_html_e( 'Show it on', 'egnitech-one' ); ?></legend>
			<label><input type="radio" name="screen" value="phone" checked /><?php echo egnitech_one_options_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?><?php esc_html_e( 'Phone', 'egnitech-one' ); ?></label>
			<label><input type="radio" name="screen" value="computer" /><?php echo egnitech_one_options_icon( 'computer' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?><?php esc_html_e( 'Computer', 'egnitech-one' ); ?></label>
		</fieldset>
		<div class="egnitech-editor__stage">
			<iframe class="egnitech-editor__frame" srcdoc="<?php echo htmlspecialchars( $message['html'], ENT_QUOTES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_attr() leaves &quot; as it is, and that ends a style here. ?>" title="<?php esc_attr_e( 'The email', 'egnitech-one' ); ?>" sandbox="allow-same-origin"></iframe>
		</div>
		<div class="egnitech-editor__test">
			<label class="egnitech-field__label" for="email-test"><?php esc_html_e( 'Send me a test, with what is typed here now', 'egnitech-one' ); ?></label>
			<div class="egnitech-editor__send">
				<input type="email" class="egnitech-input" id="email-test" name="test_to" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>" />
				<button name="do" value="test" class="egnitech-btn"><?php esc_html_e( 'Send', 'egnitech-one' ); ?></button>
			</div>
			<p class="egnitech-note" role="status"></p>
		</div>
	</section>
	<?php
}
