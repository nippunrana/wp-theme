<?php
declare(strict_types=1);

/**
 * Order emails: the Design tab. The settings are on one side, every email in small on the other, and the
 * emails follow the settings before they are saved (assets/js/admin-order-emails.js).
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print the Design tab.
 *
 * @param array<string, array<string, mixed>> $journey
 */
function egnitech_one_render_email_design( array $journey ): void {
	?>
	<div class="egnitech-look">
		<form class="egnitech-look__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php egnitech_one_emails_form_fields(); ?>
			<div class="egnitech-card">
				<?php egnitech_one_render_email_design_fields( egnitech_one_email_design() ); ?>
			</div>
			<div class="egnitech-editor__buttons">
				<button name="do" value="design" class="egnitech-btn egnitech-btn--primary"><?php esc_html_e( 'Save the design', 'egnitech-one' ); ?></button>
			</div>
		</form>
		<div class="egnitech-gallery">
			<?php foreach ( egnitech_one_email_stages() as $id => $stage ) : ?>
				<h2 class="egnitech-gallery__title"><?php echo esc_html( $stage['name'] ); ?></h2>
				<ul class="egnitech-gallery__emails">
					<?php
					foreach ( $journey as $email_id => $email ) {
						if ( $email['stage'] === $id ) {
							egnitech_one_render_email_in_small( $email_id, $email );
						}
					}
					?>
				</ul>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * Print the design settings.
 *
 * @param array<string, mixed> $design
 */
function egnitech_one_render_email_design_fields( array $design ): void {
	$accent = egnitech_one_site_accent();
	$logo   = (string) wp_get_attachment_image_url( $design['logo'], 'medium' );

	egnitech_one_setting(
		array( 'id' => 'look-logo', 'title' => __( 'Logo', 'egnitech-one' ), 'help' => esc_html__( 'Empty uses the logo of your site. Choose a PNG or JPG: email apps cannot show an SVG.', 'egnitech-one' ) ),
		static function () use ( $design, $logo ): void {
			egnitech_one_picture_field( array( 'name' => 'look[logo]', 'field' => 'look-logo-id', 'value' => $design['logo'] ?: '', 'url' => $logo, 'preview' => 'look-logo-preview', 'select' => 'look-logo-select', 'remove' => 'look-logo-remove', 'label' => __( 'Choose a logo', 'egnitech-one' ) ) );
		}
	);
	egnitech_one_setting(
		array( 'id' => 'look-color', 'title' => __( 'Main colour', 'egnitech-one' ), 'for' => 'look-color-value', 'help' => esc_html__( 'For the button, the icon on top and the progress line. All other colours follow from it and stay easy to read.', 'egnitech-one' ) ),
		static function () use ( $design, $accent ): void {
			?>
			<div class="egnitech-look__color">
				<input type="color" id="look-color-value" name="look[color]" value="<?php echo esc_attr( $design['color'] ?: $accent ); ?>" />
				<button type="button" class="egnitech-btn egnitech-btn--quiet" data-site-color="<?php echo esc_attr( $accent ); ?>"><?php esc_html_e( 'Use my site\'s colour', 'egnitech-one' ); ?></button>
			</div>
			<?php
		}
	);
	egnitech_one_design_switch( 'photos', $design['photos'], __( 'Product photos', 'egnitech-one' ), esc_html__( 'Next to each product in the order.', 'egnitech-one' ) );
	egnitech_one_design_switch( 'progress', $design['progress'], __( 'Order progress', 'egnitech-one' ), esc_html__( 'Confirmed, Packing, On its way, Delivered.', 'egnitech-one' ) );
	foreach ( egnitech_one_email_end_names() as $name => [ $title, $help ] ) {
		egnitech_one_design_switch( $name, $design[ $name ], $title, $help );
	}
	egnitech_one_setting(
		array( 'id' => 'look-closing', 'title' => __( 'Closing message', 'egnitech-one' ), 'for' => 'look-closing-text', 'help' => esc_html__( 'At the end of every email to a customer, e.g. "We never ask for your card PIN, UPI PIN or bank password." Empty shows nothing.', 'egnitech-one' ) ),
		static function () use ( $design ): void {
			?>
			<textarea class="egnitech-input" id="look-closing-text" name="look[closing]" rows="3"><?php echo esc_textarea( $design['closing'] ); ?></textarea>
			<?php
		}
	);
}

/**
 * What stands at the end of the emails, as the shop reads it.
 *
 * @return array<string, array{string, string}> Name from egnitech_one_email_end() => title, what it shows
 *         now. The second is escaped.
 */
function egnitech_one_email_end_names(): array {
	$details  = egnitech_one_get_store_details();
	$contacts = array_unique( array_filter( array( $details['whatsapp'], $details['phone'], $details['email'] ) ) );
	$promises = array_filter( array_column( $details['promises'], 'title' ) );
	return array(
		'help'     => array( __( 'Ways to reach you', 'egnitech-one' ), egnitech_one_store_details_note( implode( ', ', $contacts ) ) ),
		'promises' => array( __( 'Your promises', 'egnitech-one' ), egnitech_one_store_details_note( implode( ', ', $promises ) ) ),
		'address'  => array( __( 'Your shop\'s address', 'egnitech-one' ), egnitech_one_store_details_note( (string) preg_replace( '/,?\s*\n\s*/', ', ', $details['address'] ) ) ),
		'links'    => array( __( 'Links to your pages', 'egnitech-one' ), esc_html__( 'At the end of an email to a customer: up to four of your pages, such as shipping, returns and contact.', 'egnitech-one' ) ),
	);
}

/**
 * Print one part of the design that can be switched off.
 *
 * @param string $help Escaped.
 */
function egnitech_one_design_switch( string $name, bool $is_on, string $title, string $help ): void {
	egnitech_one_setting(
		array( 'id' => "look-$name", 'for' => "look-$name-on", 'title' => $title, 'help' => $help ),
		static function () use ( $name, $is_on ): void {
			printf( '<input type="checkbox" class="egnitech-switch" id="look-%1$s-on" name="look[%1$s]" value="1" %2$s />', esc_attr( $name ), checked( $is_on, true, false ) );
		}
	);
}

/**
 * What the emails print from Theme Options > Footer & contact, with the way there.
 *
 * @param string $filled_in What is filled in there now, or ''.
 */
function egnitech_one_store_details_note( string $filled_in ): string {
	$note = '' === $filled_in ? __( 'Nothing is filled in yet, so nothing is shown.', 'egnitech-one' ) : $filled_in . '.';
	if ( ! current_user_can( 'manage_options' ) ) {
		return esc_html( $note );
	}
	return sprintf( '%s <a href="%s">%s</a>', esc_html( $note ), esc_url( egnitech_one_options_url( 'section-footer' ) ), esc_html__( 'Change', 'egnitech-one' ) );
}

/**
 * Print one email in small, as a phone shows it. The way to its page covers all of it.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_render_email_in_small( string $id, array $email ): void {
	?>
	<li class="egnitech-small">
		<div class="egnitech-small__screen" inert>
			<iframe loading="lazy" src="<?php echo esc_url( add_query_arg( array( 'action' => EGNITECH_ONE_EMAILS_ACTION, 'do' => 'preview', 'email' => rawurlencode( $id ) ), admin_url( 'admin-post.php' ) ) ); ?>" title="<?php echo esc_attr( $email['name'] ); ?>" sandbox="allow-same-origin" data-email="<?php echo esc_attr( $id ); ?>"></iframe>
		</div>
		<a class="egnitech-small__name" href="<?php echo esc_url( egnitech_one_emails_url( array( 'email' => $id ) ) ); ?>"><?php echo esc_html( $email['name'] ); ?></a>
		<?php if ( 'shop' === $email['to'] ) : ?>
			<span class="egnitech-tag"><?php esc_html_e( 'To you', 'egnitech-one' ); ?></span>
		<?php endif; ?>
		<?php if ( ! egnitech_one_email_is_on( $email ) ) : ?>
			<span class="egnitech-tag"><?php esc_html_e( 'Off', 'egnitech-one' ); ?></span>
		<?php endif; ?>
	</li>
	<?php
}
