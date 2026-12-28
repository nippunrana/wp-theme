<?php
declare(strict_types=1);

/**
 * Theme Options, the Behind the scenes sections: Speed & images, Email delivery, Bot protection, and
 * Analytics & code. The page cache card and the code snippets have files of their own.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Speed & images.
 */
function egnitech_one_render_speed_section(): void {
	// Printed only on nginx, which is also when its settings are registered (inc/admin-options.php).
	if ( egnitech_one_is_nginx() ) {
		egnitech_one_render_page_cache_card();
	}
	egnitech_one_render_webp_uploads_card();
}

/**
 * Email delivery.
 */
function egnitech_one_render_email_section(): void {
	$is_on = array( 'egnitech_one_smtp_enabled' => array( 'yes' ) );

	if ( class_exists( 'WooCommerce' ) ) {
		egnitech_one_render_order_emails_card();
	}

	egnitech_one_card_start( __( 'Mail server (SMTP)', 'egnitech-one' ), __( 'Sends the site\'s emails through a mail service instead of your web server. Turn it on if emails from your site do not arrive.', 'egnitech-one' ) );
	egnitech_one_switch_setting(
		'egnitech_one_smtp_enabled',
		array(
			'title' => __( 'Send through SMTP', 'egnitech-one' ),
			'help'  => esc_html__( 'Takes effect once a host is saved.', 'egnitech-one' ) . sprintf( ' <a href="%s">%s</a>', esc_url( egnitech_one_email_log_url() ), esc_html__( 'See in the Email log what was sent and what failed', 'egnitech-one' ) ),
			'words' => __( 'enable smtp mail server email not arriving spam order emails gmail sendgrid log sent failed history', 'egnitech-one' ),
		)
	);
	egnitech_one_text_setting(
		'egnitech_one_smtp_host',
		array(
			'title' => __( 'Host', 'egnitech-one' ),
			'help'  => __( 'From your mail service, e.g. smtp.gmail.com or smtp.sendgrid.net.', 'egnitech-one' ),
			'words' => __( 'smtp host server address', 'egnitech-one' ),
			'needs' => $is_on,
		),
		array( 'placeholder' => 'smtp.example.com' )
	);
	egnitech_one_text_setting(
		'egnitech_one_smtp_port',
		array(
			'title' => __( 'Port', 'egnitech-one' ),
			'help'  => __( 'Usually 587 for TLS, 465 for SSL, or 25.', 'egnitech-one' ),
			'words' => __( 'smtp port 587 465 25', 'egnitech-one' ),
			'needs' => $is_on,
		),
		array( 'type' => 'number' )
	);
	egnitech_one_select_setting(
		'egnitech_one_smtp_encryption',
		array(
			'none' => __( 'None', 'egnitech-one' ),
			'ssl'  => 'SSL',
			'tls'  => 'TLS',
		),
		array(
			'title' => __( 'Encryption', 'egnitech-one' ),
			'words' => __( 'smtp encryption ssl tls secure', 'egnitech-one' ),
			'needs' => $is_on,
		)
	);
	egnitech_one_switch_setting(
		'egnitech_one_smtp_auth',
		array(
			'title' => __( 'Sign in to the server', 'egnitech-one' ),
			'help'  => __( 'Almost every mail service asks for this.', 'egnitech-one' ),
			'words' => __( 'smtp authentication auth login', 'egnitech-one' ),
			'needs' => $is_on,
		)
	);
	$signs_in = $is_on + array( 'egnitech_one_smtp_auth' => array( 'yes' ) );
	egnitech_one_text_setting(
		'egnitech_one_smtp_username',
		array(
			'title' => __( 'Username', 'egnitech-one' ),
			'words' => __( 'smtp username user login email account', 'egnitech-one' ),
			'needs' => $signs_in,
		),
		array( 'autocomplete' => 'off' )
	);
	egnitech_one_text_setting(
		'egnitech_one_smtp_password',
		array(
			'title' => __( 'Password', 'egnitech-one' ),
			'words' => __( 'smtp password app password secret', 'egnitech-one' ),
			'needs' => $signs_in,
		),
		egnitech_one_secret_attributes( 'egnitech_one_smtp_password' )
	);
	egnitech_one_card_end();

	egnitech_one_card_start( __( 'Sender', 'egnitech-one' ), __( 'Who the site\'s emails come from, with SMTP on or off. This beats the sender set in WooCommerce.', 'egnitech-one' ) );
	egnitech_one_text_setting(
		'egnitech_one_smtp_from_email',
		array(
			'title' => __( 'From address', 'egnitech-one' ),
			'help'  => __( 'A mailbox that exists at your mail service, on your own domain.', 'egnitech-one' ),
			'words' => __( 'from email sender address reply', 'egnitech-one' ),
		),
		array( 'type' => 'email', 'placeholder' => 'name@' . egnitech_one_email_domain() )
	);
	egnitech_one_text_setting(
		'egnitech_one_smtp_from_name',
		array(
			'title' => __( 'From name', 'egnitech-one' ),
			'words' => __( 'from name sender name email', 'egnitech-one' ),
		)
	);
	egnitech_one_card_end();
}

/**
 * A secret field's attributes. The saved value is never printed, and "new-password" keeps a browser
 * from filling in the administrator's own login password.
 *
 * @return array<string, string>
 */
function egnitech_one_secret_attributes( string $option ): array {
	return array(
		'type'         => 'password',
		'value'        => '',
		'autocomplete' => 'new-password',
		'placeholder'  => egnitech_one_secret_field_placeholder( $option ),
	);
}

/**
 * Bot protection.
 */
function egnitech_one_render_bots_section(): void {
	$is_on = array( 'egnitech_one_turnstile_enabled' => array( 'yes' ) );

	egnitech_one_card_start( __( 'Cloudflare Turnstile', 'egnitech-one' ), __( 'Stops bots on the login, registration, lost-password, comment and contact forms, and on the WooCommerce My Account forms. While it is off, the contact form asks for a small sum instead, which stops fewer bots. Create a widget under Turnstile in your Cloudflare dashboard to get the two keys.', 'egnitech-one' ) );
	egnitech_one_switch_setting(
		'egnitech_one_turnstile_enabled',
		array(
			'title' => __( 'Turnstile', 'egnitech-one' ),
			'help'  => __( 'Takes effect once both keys are saved. Any of those forms sent without a valid answer is refused, so test a login in a private window before you log out.', 'egnitech-one' ),
			'words' => __( 'captcha recaptcha spam bots security cloudflare login protection comments fake accounts', 'egnitech-one' ),
		)
	);
	egnitech_one_text_setting(
		'egnitech_one_turnstile_site_key',
		array(
			'title' => __( 'Site key', 'egnitech-one' ),
			'words' => __( 'turnstile cloudflare captcha key', 'egnitech-one' ),
			'needs' => $is_on,
		),
		array( 'autocomplete' => 'off', 'spellcheck' => 'false' )
	);
	egnitech_one_text_setting(
		'egnitech_one_turnstile_secret_key',
		array(
			'title' => __( 'Secret key', 'egnitech-one' ),
			'words' => __( 'turnstile cloudflare captcha key', 'egnitech-one' ),
			'needs' => $is_on,
		),
		egnitech_one_secret_attributes( 'egnitech_one_turnstile_secret_key' )
	);
	egnitech_one_card_end();
}

/**
 * Analytics & code.
 */
function egnitech_one_render_analytics_section(): void {
	egnitech_one_card_start( __( 'Google', 'egnitech-one' ), __( 'Counts your visitors with Google\'s own tags. Changing the choice keeps both IDs, so you can switch back at any time.', 'egnitech-one' ) );
	egnitech_one_choice_setting(
		'egnitech_one_google_tags',
		array(
			'none' => array( 'label' => __( 'None', 'egnitech-one' ), 'help' => __( 'No Google tag loads from here. Code in the snippets below still runs.', 'egnitech-one' ) ),
			'ga4'  => array( 'label' => __( 'Google Analytics', 'egnitech-one' ), 'help' => __( 'Visitor reports only. Enough for a site that does not run ads.', 'egnitech-one' ) ),
			'gtm'  => array( 'label' => __( 'Tag Manager', 'egnitech-one' ), 'help' => __( 'Best for stores that run ads: one container holds Google Analytics, Google Ads, Meta and Taboola.', 'egnitech-one' ) ),
			'both' => array( 'label' => __( 'Both', 'egnitech-one' ), 'help' => __( 'Google Analytics loads from here and every other tag from the container. If the container already has Google Analytics, choose Tag Manager instead, or each visit is counted twice.', 'egnitech-one' ) ),
		),
		array(
			'title' => __( 'Google tracking', 'egnitech-one' ),
			'words' => __( 'analytics ga4 gtm tag manager statistics stats visitors tracking pixel google ads', 'egnitech-one' ),
		),
		egnitech_one_google_tags_choice() // Never saved: Google Analytics where a GA4 ID is saved.
	);

	$load_types = array(
		'normal'     => array( 'label' => __( 'With the page', 'egnitech-one' ), 'help' => __( 'Google\'s own setup. Counts every visit.', 'egnitech-one' ) ),
		'after_dom'  => array( 'label' => __( 'Right after the page', 'egnitech-one' ), 'help' => __( 'Visitors who leave before the browser has read the whole page are not counted.', 'egnitech-one' ) ),
		'delayed_3s' => array( 'label' => __( '3 seconds later', 'egnitech-one' ), 'help' => __( 'Fastest, but visitors who leave the site before then are not counted. Ad click IDs follow a visitor who opens another page.', 'egnitech-one' ) ),
	);
	$tags       = array(
		'ga4' => array(
			'id_option'   => 'egnitech_one_ga4_measurement_id',
			'load_option' => 'egnitech_one_ga4_load_type',
			'title'       => __( 'Google Analytics measurement ID', 'egnitech-one' ),
			'help'        => __( 'Starts with G-. In Google Analytics: Admin > Data streams. Remove any other Google Analytics code, in the snippets below or from a plugin such as Site Kit, or each visit is counted twice. Running ads through Tag Manager? Choose Tag Manager and set Google Analytics up inside the container instead. Only a G- ID is saved.', 'egnitech-one' ),
			'words'       => __( 'ga4 google analytics 4 measurement id g-', 'egnitech-one' ),
			'placeholder' => 'G-XXXXXXXXXX',
			'load_title'  => __( 'When Google Analytics loads', 'egnitech-one' ),
		),
		'gtm' => array(
			'id_option'   => 'egnitech_one_gtm_container_id',
			'load_option' => 'egnitech_one_gtm_load_type',
			'title'       => __( 'Tag Manager container ID', 'egnitech-one' ),
			'help'        => __( 'Starts with GTM-. At the top of your Tag Manager workspace. Remove any Tag Manager code for the same container, in the snippets below or from a plugin, or every tag in it fires twice. With Both, keep Google Analytics for the same ID out of the container, or each visit is counted twice. Only a GTM- ID is saved.', 'egnitech-one' ),
			'words'       => __( 'gtm google tag manager container id', 'egnitech-one' ),
			'placeholder' => 'GTM-XXXXXXX',
			'load_title'  => __( 'When Tag Manager loads', 'egnitech-one' ),
		),
	);
	foreach ( $tags as $tag => $details ) {
		$needs = array( 'egnitech_one_google_tags' => array( $tag, 'both' ) );
		egnitech_one_text_setting(
			$details['id_option'],
			array(
				'title' => $details['title'],
				'help'  => $details['help'],
				'words' => $details['words'],
				'needs' => $needs,
			),
			array(
				'placeholder'  => $details['placeholder'],
				'autocomplete' => 'off',
				'spellcheck'   => 'false',
			)
		);
		egnitech_one_choice_setting(
			$details['load_option'],
			$load_types,
			array(
				'title' => $details['load_title'],
				'help'  => __( 'The order thank-you page always loads it at once, whichever you choose.', 'egnitech-one' ),
				'words' => __( 'load type delay speed after dom normal delayed', 'egnitech-one' ) . ' ' . $details['words'],
				'needs' => $needs,
			)
		);
	}
	egnitech_one_card_end();

	if ( class_exists( 'WooCommerce' ) ) {
		egnitech_one_render_journeys_card();
	}
	egnitech_one_render_snippets_card();
}
