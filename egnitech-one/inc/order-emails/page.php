<?php
declare(strict_types=1);

/**
 * Order emails: their page in wp-admin, inside Theme Options. This file has the menu item, the
 * frame of the page and the Journey tab. The page of one email is in editor.php, the Design tab in
 * design.php, and what the buttons do in save.php.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the page is asked to show.
 *
 * @return array{tab: string, email: string, at: string, updated: string} "at" is the order status a new
 *         email starts with.
 */
function egnitech_one_emails_request(): array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- it only says what to show.
	$given = static fn( string $key ): string => is_string( $_GET[ $key ] ?? null ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	// phpcs:enable
	return array(
		'tab'     => 'design' === $given( 'tab' ) ? 'design' : 'journey',
		'email'   => $given( 'email' ),
		'at'      => $given( 'at' ),
		'updated' => $given( 'updated' ),
	);
}

/**
 * Add the page to the admin menu, inside Theme Options. Shop managers cannot open those, so for them it is
 * an item of its own, under Contact messages (63).
 */
function egnitech_one_add_emails_page(): void {
	$title = __( 'Order emails', 'egnitech-one' );
	if ( current_user_can( 'manage_options' ) ) {
		add_submenu_page( EGNITECH_ONE_OPTIONS_SLUG, $title, $title, EGNITECH_ONE_EMAILS_CAPABILITY, EGNITECH_ONE_EMAILS_PAGE, 'egnitech_one_emails_page_html' );
	} else {
		add_menu_page( $title, $title, EGNITECH_ONE_EMAILS_CAPABILITY, EGNITECH_ONE_EMAILS_PAGE, 'egnitech_one_emails_page_html', 'dashicons-email-alt2', 64 );
	}
}
add_action( 'admin_menu', 'egnitech_one_add_emails_page', 11 ); // First after Theme Options.

/**
 * Load the page's styles (those of Theme Options, of the visitor journeys report, and its own) and script.
 */
function egnitech_one_load_emails_page_assets(): void {
	global $plugin_page;
	if ( EGNITECH_ONE_EMAILS_PAGE !== $plugin_page ) {
		return;
	}
	foreach ( array( 'admin-options', 'admin-options-fields', 'admin-options-features', 'admin-journeys', 'admin-order-emails', 'admin-order-email-editor' ) as $name ) {
		$file = "assets/css/{$name}.css";
		wp_enqueue_style( "egnitech-one-{$name}", get_theme_file_uri( $file ), array(), egnitech_one_asset_version( get_theme_file_path( $file ) ) );
	}

	wp_enqueue_media(); // The logo picker of the Design tab.
	$file = 'assets/js/admin-order-emails.js';
	wp_enqueue_script( 'egnitech-one-order-emails', get_theme_file_uri( $file ), array(), egnitech_one_asset_version( get_theme_file_path( $file ) ), true );
	wp_localize_script(
		'egnitech-one-order-emails',
		'egnitechEmails',
		array(
			'i18n' => array(
				'saved'      => __( 'Saved', 'egnitech-one' ),
				'failed'     => __( 'That did not work. Please load this page again and try once more.', 'egnitech-one' ),
				'sending'    => __( 'Sending…', 'egnitech-one' ),
				'chooseLogo' => __( 'Choose a logo for your emails', 'egnitech-one' ),
				'useLogo'    => __( 'Use this logo', 'egnitech-one' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'egnitech_one_load_emails_page_assets' );

/**
 * What the page says after a button did its work.
 *
 * @return array<string, array{string, string}> Result => type of notice, words.
 */
function egnitech_one_emails_page_notices(): array {
	return array(
		'saved'      => array( 'success', __( 'Saved. It goes out like this from now on.', 'egnitech-one' ) ),
		'switched'   => array( 'success', __( 'Saved.', 'egnitech-one' ) ),
		'design'     => array( 'success', __( 'Saved. Every email looks like this from now on.', 'egnitech-one' ) ),
		'standard'   => array( 'success', __( 'This email is back to how the theme made it.', 'egnitech-one' ) ),
		'delete'     => array( 'success', __( 'The email is deleted.', 'egnitech-one' ) ),
		'restore'    => array( 'success', __( 'The journey is back to how the theme made it.', 'egnitech-one' ) ),
		'tested'     => array( 'success', __( 'The test email is sent.', 'egnitech-one' ) ),
		'not-tested' => array( 'error', __( 'The test email could not be sent. Check the address, and Theme Options > Email delivery.', 'egnitech-one' ) ),
		'nothing'    => array( 'warning', __( 'Nothing was changed.', 'egnitech-one' ) ),
	);
}

/**
 * Print the hidden fields every form on the page needs.
 *
 * @param string $id Id of the email the form is about, if any.
 */
function egnitech_one_emails_form_fields( string $id = '' ): void {
	printf( '<input type="hidden" name="action" value="%s" /><input type="hidden" name="email" value="%s" />', esc_attr( EGNITECH_ONE_EMAILS_ACTION ), esc_attr( $id ) );
	wp_nonce_field( EGNITECH_ONE_EMAILS_ACTION, '_wpnonce', false );
}

/* ----- The page ----- */

/**
 * Print the page.
 */
function egnitech_one_emails_page_html(): void {
	$request = egnitech_one_emails_request();
	$journey = egnitech_one_in_shop_language( 'egnitech_one_email_journey' );
	$email   = $journey[ $request['email'] ] ?? null;
	if ( EGNITECH_ONE_OWN_EMAIL_PREFIX === $request['email'] ) {
		$at    = isset( egnitech_one_email_moments()[ $request['at'] ] ) ? $request['at'] : 'processing';
		$email = egnitech_one_in_shop_language( static fn(): array => egnitech_one_own_email( array( 'at' => array( $at ) ) ) );
	}
	$notice = egnitech_one_emails_page_notices()[ $request['updated'] ] ?? null;
	$tabs   = array(
		'journey' => __( 'Journey', 'egnitech-one' ),
		'design'  => __( 'Design', 'egnitech-one' ),
	);
	?>
	<div class="wrap egnitech-options egnitech-report">
		<div class="egnitech-report__head">
			<div>
				<h1 class="egnitech-section__title"><?php esc_html_e( 'Order emails', 'egnitech-one' ); ?></h1>
				<p class="egnitech-section__lead"><?php esc_html_e( 'Your theme sends these emails, and WooCommerce\'s own versions of them stay off.', 'egnitech-one' ); ?></p>
			</div>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a class="egnitech-btn" href="<?php echo esc_url( egnitech_one_options_url( egnitech_one_setting_id( EGNITECH_ONE_ORDER_EMAILS_OPTION ) ) ); ?>"><?php esc_html_e( 'Switch on or off', 'egnitech-one' ); ?></a>
			<?php endif; ?>
		</div>
		<nav class="egnitech-tabs" aria-label="<?php esc_attr_e( 'Order emails', 'egnitech-one' ); ?>">
			<?php foreach ( $tabs as $tab => $name ) : ?>
				<a href="<?php echo esc_url( egnitech_one_emails_url( array( 'tab' => $tab ) ) ); ?>"<?php echo $tab === $request['tab'] ? ' aria-current="' . ( $email ? 'true' : 'page' ) . '"' : ''; ?>><?php echo esc_html( $name ); ?></a>
			<?php endforeach; ?>
		</nav>
		<hr class="wp-header-end">
		<?php
		if ( $notice ) {
			wp_admin_notice( esc_html( $notice[1] ), array( 'type' => $notice[0], 'dismissible' => true ) );
		}
		if ( $email ) {
			egnitech_one_render_email_editor( $request['email'], $email );
		} elseif ( 'design' === $request['tab'] ) {
			egnitech_one_render_email_design( $journey );
		} else {
			egnitech_one_render_email_journey( $journey );
		}
		?>
	</div>
	<?php
}

/* ----- The Journey tab ----- */

/**
 * Print the journey: the way every order should go, then what can happen beside it.
 *
 * @param array<string, array<string, mixed>> $journey
 */
function egnitech_one_render_email_journey( array $journey ): void {
	$stages = egnitech_one_email_stages();
	?>
	<div class="egnitech-emails">
		<div>
			<h2 class="screen-reader-text"><?php esc_html_e( 'Journey', 'egnitech-one' ); ?></h2>
			<ol class="egnitech-path">
				<?php
				foreach ( array_slice( $stages, 0, 3 ) as $id => $stage ) {
					egnitech_one_render_email_stage( $id, $stage, $journey );
				}
				?>
			</ol>
			<h2 class="egnitech-path__title"><?php esc_html_e( 'Beside the journey', 'egnitech-one' ); ?></h2>
			<ul class="egnitech-path egnitech-path--beside">
				<?php
				foreach ( array_slice( $stages, 3 ) as $id => $stage ) {
					egnitech_one_render_email_stage( $id, $stage, $journey );
				}
				?>
			</ul>
		</div>
		<?php egnitech_one_render_email_facts(); ?>
	</div>
	<?php
}

/**
 * Print one stage of the journey with its emails, the ones that wait longest last.
 *
 * @param array{name: string, note: string, icon: string, status: string} $stage
 * @param array<string, array<string, mixed>>                             $journey
 */
function egnitech_one_render_email_stage( string $id, array $stage, array $journey ): void {
	$emails = array_filter( $journey, static fn( array $email ): bool => $email['stage'] === $id );
	uasort( $emails, static fn( array $a, array $b ): int => egnitech_one_email_wait( $a ) <=> egnitech_one_email_wait( $b ) );
	?>
	<li class="egnitech-stage">
		<span class="egnitech-stage__icon"><?php echo egnitech_one_options_icon( $stage['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></span>
		<div class="egnitech-stage__head">
			<h3 class="egnitech-stage__name"><?php echo esc_html( $stage['name'] ); ?></h3>
			<p class="egnitech-stage__note"><?php echo esc_html( $stage['note'] ); ?></p>
		</div>
		<div class="egnitech-card egnitech-stage__card">
			<ul>
				<?php
				foreach ( $emails as $email_id => $email ) {
					egnitech_one_render_email_row( $email_id, $email );
				}
				?>
			</ul>
			<?php if ( '' !== $stage['status'] ) : ?>
				<a class="egnitech-stage__add" href="<?php echo esc_url( egnitech_one_emails_url( array( 'email' => EGNITECH_ONE_OWN_EMAIL_PREFIX, 'at' => $stage['status'] ) ) ); ?>">
					<?php echo egnitech_one_options_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>
					<?php esc_html_e( 'Add an email here', 'egnitech-one' ); ?>
					<span class="screen-reader-text"><?php echo esc_html( $stage['name'] ); ?></span>
				</a>
			<?php endif; ?>
		</div>
	</li>
	<?php
}

/**
 * Print one email of the journey: what it is, its switch and the way to its page.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_render_email_row( string $id, array $email ): void {
	$wait = egnitech_one_wait_in_words( $email );
	$tags = array_filter(
		array(
			'shop' === $email['to'] ? __( 'To you', 'egnitech-one' ) : '',
			'any' === $email['only'] ? '' : egnitech_one_email_payments()[ $email['only'] ],
			$email['own'] ? __( 'Your own', 'egnitech-one' ) : '',
			array_diff( $email['changed'], array( 'off' ) ) ? __( 'Changed', 'egnitech-one' ) : '',
		)
	);
	?>
	<li class="egnitech-mail<?php echo egnitech_one_email_is_on( $email ) ? '' : ' is-off'; ?><?php echo '' === $wait ? '' : ' has-wait'; ?>">
		<?php if ( '' !== $wait ) : ?>
			<p class="egnitech-mail__wait"><?php echo egnitech_one_options_icon( 'clock' ) . esc_html( $wait ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></p>
		<?php endif; ?>
		<div class="egnitech-mail__what">
			<h4 class="egnitech-mail__name">
				<a href="<?php echo esc_url( egnitech_one_emails_url( array( 'email' => $id ) ) ); ?>"><?php echo esc_html( $email['name'] ); ?></a>
				<?php foreach ( $tags as $tag ) : ?>
					<span class="egnitech-tag"><?php echo esc_html( $tag ); ?></span>
				<?php endforeach; ?>
			</h4>
			<p class="egnitech-mail__about"><?php echo esc_html( $email['own'] ? egnitech_one_own_email_moment( $email ) : $email['about'] ); ?></p>
		</div>
		<span class="egnitech-mail__edit" aria-hidden="true"><?php esc_html_e( 'Edit', 'egnitech-one' ); ?></span>
		<?php if ( $email['always'] ) : ?>
			<span class="egnitech-mail__always"><?php esc_html_e( 'Always on', 'egnitech-one' ); ?></span>
		<?php else : ?>
			<form class="egnitech-mail__switch" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php egnitech_one_emails_form_fields( $id ); ?>
				<input type="hidden" name="do" value="switch" />
				<?php /* translators: %s: name of an email. */ ?>
				<input type="checkbox" class="egnitech-switch" name="on" value="1" aria-label="<?php echo esc_attr( sprintf( __( 'Send "%s"', 'egnitech-one' ), $email['name'] ) ); ?>" <?php checked( ! $email['off'] ); ?> />
				<noscript><button class="egnitech-btn"><?php esc_html_e( 'Save', 'egnitech-one' ); ?></button></noscript>
			</form>
		<?php endif; ?>
	</li>
	<?php
}

/**
 * How long after its moment an email goes out, or '' when it goes out at once.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_wait_in_words( array $email ): string {
	$seconds = egnitech_one_email_wait( $email );
	foreach ( array_reverse( egnitech_one_wait_units() ) as $unit => $details ) {
		if ( $seconds && 0 === $seconds % $details['seconds'] ) {
			$number = intdiv( $seconds, $details['seconds'] );
			return sprintf(
				match ( $unit ) {
					/* translators: %s: number of days. */
					'days'    => _n( '%s day later', '%s days later', $number, 'egnitech-one' ),
					/* translators: %s: number of hours. */
					'hours'   => _n( '%s hour later', '%s hours later', $number, 'egnitech-one' ),
					/* translators: %s: number of minutes. */
					'minutes' => _n( '%s minute later', '%s minutes later', $number, 'egnitech-one' ),
				},
				number_format_i18n( $number )
			);
		}
	}
	return '';
}

/**
 * The moment of one of the shop's own emails in words.
 *
 * @param array<string, mixed> $email An email of the journey.
 */
function egnitech_one_own_email_moment( array $email ): string {
	$status = $email['at'][0];
	$name   = egnitech_one_email_moments()[ $status ] ?? '';
	/* translators: %s: name of an order status. */
	$words = __( 'When an order gets the status "%s".', 'egnitech-one' );
	if ( '' === $name ) { // The plugin that added this status is switched off.
		$name = $status;
		/* translators: %s: name of an order status. */
		$words = __( 'Not sent: there is no order status "%s" any more. Choose another moment for it.', 'egnitech-one' );
	}
	return sprintf( $words, $name );
}

/**
 * Print what the owner should know about all of the emails, and the way back to the theme's journey.
 */
function egnitech_one_render_email_facts(): void {
	[ $name, $address ] = egnitech_one_email_from();
	?>
	<aside class="egnitech-card egnitech-facts">
		<h2 class="egnitech-card__title"><?php esc_html_e( 'Good to know', 'egnitech-one' ); ?></h2>
		<p class="egnitech-facts__from">
			<?php esc_html_e( 'Your emails come from', 'egnitech-one' ); ?><br>
			<strong><?php echo esc_html( $name ); ?></strong><br>
			<?php echo esc_html( $address ); ?>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<br><a href="<?php echo esc_url( egnitech_one_options_url( egnitech_one_setting_id( 'egnitech_one_smtp_from_email' ) ) ); ?>"><?php esc_html_e( 'Change the sender', 'egnitech-one' ); ?></a>
			<?php endif; ?>
		</p>
		<ul>
			<li><?php esc_html_e( 'Each email goes out once per order, even if you change the order back and forth. To send one again, open the order and choose it under Order actions.', 'egnitech-one' ); ?></li>
			<li><?php esc_html_e( 'An email that waits is only sent if the order still has the same status by then.', 'egnitech-one' ); ?></li>
			<li><?php esc_html_e( 'Emails of other plugins still go out. So do two of WooCommerce\'s that nothing here replaces: the link to confirm an email address, and the notice to you that a payment method was switched on. Those made for WooCommerce get the same design.', 'egnitech-one' ); ?></li>
		</ul>
		<?php if ( egnitech_one_saved_journey() ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php egnitech_one_emails_form_fields(); ?>
				<button name="do" value="restore" class="egnitech-btn egnitech-btn--quiet egnitech-btn--danger" data-confirm="<?php esc_attr_e( 'Go back to the journey the theme came with? Your own emails, your words and your switches are deleted. The design stays.', 'egnitech-one' ); ?>"><?php esc_html_e( 'Start again with the theme\'s journey', 'egnitech-one' ); ?></button>
			</form>
		<?php endif; ?>
	</aside>
	<?php
}

/**
 * Who the emails come from: Theme Options > Email delivery, or else WooCommerce's settings.
 *
 * @return array{string, string} Name, address.
 */
function egnitech_one_email_from(): array {
	$address = (string) get_option( 'egnitech_one_smtp_from_email' );
	if ( '' !== $address ) {
		return array( (string) get_option( 'egnitech_one_smtp_from_name', get_bloginfo( 'name' ) ), $address );
	}
	return array( egnitech_one_email_sender()->get_from_name(), egnitech_one_email_sender()->get_from_address() );
}
