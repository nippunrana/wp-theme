<?php
declare(strict_types=1);

/**
 * Theme Options > Footer & contact: the Contact Us page card. Its settings are registered in
 * inc/admin-options.php.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The address of the published page that uses the Contact us template, or an empty string.
 */
function egnitech_one_contact_page_url(): string {
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'posts_per_page' => 1,
			'meta_key'       => '_wp_page_template',
			'meta_value'     => 'contact-us',
		)
	);
	return $pages ? (string) get_permalink( $pages[0] ) : '';
}

/**
 * How to make the page.
 */
function egnitech_one_contact_page_steps(): string {
	return __( 'To make the page, go to Pages > Add Page, call it "Contact us", choose the template "Contact us" and publish it.', 'egnitech-one' );
}

/**
 * Print the Contact Us page card.
 */
function egnitech_one_render_contact_page_card(): void {
	$page = egnitech_one_contact_page_url();
	$help = __( 'Every message is kept under Contact messages and emailed at once. The emails leave the way Email delivery is set up, like every other email from your site.', 'egnitech-one' );

	egnitech_one_card_start( __( 'Contact Us page', 'egnitech-one' ), '' === $page ? $help . ' ' . egnitech_one_contact_page_steps() : $help );
	egnitech_one_render_message_emails_setting();
	egnitech_one_setting(
		array(
			'id'    => egnitech_one_setting_id( EGNITECH_ONE_MESSAGE_ROLES_OPTION ),
			'title' => __( 'Who can read the messages', 'egnitech-one' ),
			'help'  => esc_html__( 'Administrators always can, and only they can delete. Tick who else gets Contact messages in their WordPress menu. Customers and subscribers cannot be chosen, because anyone can sign up as one.', 'egnitech-one' )
				. ' <a href="' . esc_url( egnitech_one_messages_url() ) . '">' . esc_html__( 'Open the messages', 'egnitech-one' ) . '</a>'
				. ( '' === $page ? '' : '&nbsp;&middot; <a href="' . esc_url( $page ) . '">' . esc_html__( 'See the page', 'egnitech-one' ) . '</a>' ),
			'words' => __( 'contact form messages inbox enquiries support user roles permission access staff editor shop manager email', 'egnitech-one' ),
		),
		static function (): void {
			$chosen = egnitech_one_sanitize_message_roles( get_option( EGNITECH_ONE_MESSAGE_ROLES_OPTION ) );
			echo '<div class="egnitech-checks">';
			foreach ( egnitech_one_message_role_choices() as $role => $name ) {
				printf( '<label class="egnitech-check"><input type="checkbox" name="%1$s" value="%2$s" %3$s /> %4$s</label>', esc_attr( EGNITECH_ONE_MESSAGE_ROLES_OPTION . '[]' ), esc_attr( $role ), checked( in_array( $role, $chosen, true ), true, false ), esc_html( $name ) );
			}
			echo '</div>';
		}
	);
	egnitech_one_card_end();
}

/**
 * Print the setting for who gets the messages by email: a field to add an address, and the list under
 * it. assets/js/admin-options-fields.js moves addresses from the field to the list.
 */
function egnitech_one_render_message_emails_setting(): void {
	$limit = number_format_i18n( EGNITECH_ONE_MESSAGE_EMAILS_LIMIT );
	egnitech_one_setting(
		array(
			'id'    => egnitech_one_setting_id( EGNITECH_ONE_MESSAGE_EMAILS_OPTION ),
			'title' => __( 'Who gets the messages by email', 'egnitech-one' ),
			/* translators: %s: a number. */
			'help'  => esc_html( sprintf( __( 'Add up to %s more people, or a shared address such as sales@. Each gets a copy the moment a visitor writes, and needs no account on this site. Only administrators can change this list.', 'egnitech-one' ), $limit ) ),
			'words' => __( 'contact form messages notify notification alert recipients receivers send copy cc forward colleague team staff inbox another extra address', 'egnitech-one' ),
			'wide'  => true,
		),
		static function () use ( $limit ): void {
			$emails  = egnitech_one_sanitize_message_emails( get_option( EGNITECH_ONE_MESSAGE_EMAILS_OPTION ) );
			$is_full = count( $emails ) >= EGNITECH_ONE_MESSAGE_EMAILS_LIMIT;
			$admin   = (string) get_option( 'admin_email' );
			/* translators: %s: a number. */
			$full = sprintf( __( 'That is all %s. Remove an address to add another.', 'egnitech-one' ), $limit );
			?>
			<div class="egnitech-emails" data-limit="<?php echo (int) EGNITECH_ONE_MESSAGE_EMAILS_LIMIT; ?>" data-full="<?php echo esc_attr( $full ); ?>">
				<div class="egnitech-emails__add"<?php echo $is_full ? ' hidden' : ''; ?>>
					<label for="egnitech-emails-new"><?php echo egnitech_one_options_icon( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?><span class="screen-reader-text"><?php esc_html_e( 'Add an email address', 'egnitech-one' ); ?></span></label>
					<?php // It has the list's name, so an address typed without a script is saved too. The pattern asks for a dot after the @, as is_email() does. ?>
					<input type="email" multiple id="egnitech-emails-new" name="<?php echo esc_attr( EGNITECH_ONE_MESSAGE_EMAILS_OPTION ); ?>[]" pattern="[!-~]+@[!-~]+[.][!-~]{2,}" placeholder="<?php esc_attr_e( 'Add an email address', 'egnitech-one' ); ?>" autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="egnitech-emails-note" />
					<button type="button" class="egnitech-btn"><?php esc_html_e( 'Add', 'egnitech-one' ); ?></button>
				</div>
				<p class="egnitech-note egnitech-note--bad" id="egnitech-emails-note" role="status"><?php echo $is_full ? esc_html( $full ) : ''; ?></p>
				<ul aria-live="polite">
					<li class="egnitech-email">
						<span class="egnitech-email__letter" aria-hidden="true"><?php echo esc_html( substr( $admin, 0, 1 ) ); ?></span>
						<span class="egnitech-email__who">
							<span class="egnitech-email__address"><?php echo esc_html( $admin ); ?></span>
							<span class="egnitech-email__help"><?php esc_html_e( 'The administrator, from', 'egnitech-one' ); ?> <a href="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>"><?php esc_html_e( 'Settings > General', 'egnitech-one' ); ?></a></span>
						</span>
						<span class="egnitech-tag"><?php esc_html_e( 'Always', 'egnitech-one' ); ?></span>
					</li>
					<?php array_map( 'egnitech_one_render_message_email', $emails ); ?>
				</ul>
				<template><?php egnitech_one_render_message_email( '' ); ?></template>
			</div>
			<?php
		}
	);
}

/**
 * Print one added address. Printed once more without an address, inside the <template> for new ones.
 */
function egnitech_one_render_message_email( string $address ): void {
	?>
	<li class="egnitech-email">
		<span class="egnitech-email__letter" aria-hidden="true"><?php echo esc_html( substr( $address, 0, 1 ) ); ?></span>
		<span class="egnitech-email__who">
			<span class="egnitech-email__address"><?php echo esc_html( $address ); ?></span>
			<?php if ( '' === $address ) : ?>
				<span class="egnitech-tag egnitech-tag--warn"><?php esc_html_e( 'Not saved yet', 'egnitech-one' ); ?></span>
			<?php endif; ?>
		</span>
		<?php /* translators: %s: email address. */ ?>
		<button type="button" class="egnitech-btn egnitech-btn--quiet egnitech-btn--icon" aria-label="<?php echo esc_attr( sprintf( __( 'Remove %s', 'egnitech-one' ), $address ) ); ?>" title="<?php esc_attr_e( 'Remove', 'egnitech-one' ); ?>"><?php echo egnitech_one_options_icon( 'clear' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></button>
		<input type="hidden" name="<?php echo esc_attr( EGNITECH_ONE_MESSAGE_EMAILS_OPTION ); ?>[]" value="<?php echo esc_attr( $address ); ?>" />
	</li>
	<?php
}
