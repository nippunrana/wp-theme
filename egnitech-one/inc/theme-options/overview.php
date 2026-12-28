<?php
declare(strict_types=1);

/**
 * Theme Options > Overview: a drawing of the owner's own site in which every part leads to its
 * settings, the parts nobody sees below it, and a list of all the theme does.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How each section is set now, in a few words. "missing" marks what a visitor would notice is not
 * there yet.
 *
 * @return array<string, array{text: string, missing?: bool}> Keyed like egnitech_one_options_sections().
 */
function egnitech_one_section_states(): array {
	$is_on       = static fn( string $option ): bool => 'yes' === get_option( $option );
	$fonts       = implode( ' + ', array_unique( array_column( egnitech_one_fonts_in_use(), 'name' ) ) );
	$has_logo    = has_custom_logo();
	$has_favicon = has_site_icon();
	$details     = egnitech_one_get_store_details();
	$contacts    = array_filter(
		array(
			'whatsapp' => __( 'WhatsApp', 'egnitech-one' ),
			'phone'    => __( 'phone', 'egnitech-one' ),
			'email'    => __( 'email', 'egnitech-one' ),
			'address'  => __( 'address', 'egnitech-one' ),
		),
		static fn( string $key ): bool => '' !== $details[ $key ],
		ARRAY_FILTER_USE_KEY
	);
	$layouts     = array(
		'list'   => __( 'One post per row', 'egnitech-one' ),
		'grid-2' => __( '2 columns', 'egnitech-one' ),
		'grid-3' => __( '3 columns', 'egnitech-one' ),
	);
	$sidebars    = array(
		'none'  => __( 'no sidebar', 'egnitech-one' ),
		'left'  => __( 'sidebar on the left', 'egnitech-one' ),
		'right' => __( 'sidebar on the right', 'egnitech-one' ),
	);

	$states = array(
		'logo'      => array(
			'text'    => match ( true ) {
				$has_logo && $has_favicon => __( 'Both are set', 'egnitech-one' ),
				$has_logo                 => __( 'No favicon yet', 'egnitech-one' ),
				$has_favicon              => __( 'No logo yet', 'egnitech-one' ),
				default                   => __( 'No logo or favicon yet', 'egnitech-one' ),
			},
			'missing' => ! $has_logo || ! $has_favicon,
		),
		'colours'   => array(
			/* translators: %s: font names, e.g. "Inter". */
			'text' => sprintf( egnitech_one_is_dark_mode_enabled() ? __( '%s, light and dark', 'egnitech-one' ) : __( '%s, always light', 'egnitech-one' ), $fonts ),
		),
		'header'    => array(
			/* translators: %d: width in pixels. */
			'text' => sprintf( $is_on( 'egnitech_one_sticky_header' ) ? __( 'Header stays in view, pages up to %d px wide', 'egnitech-one' ) : __( 'Header scrolls away, pages up to %d px wide', 'egnitech-one' ), egnitech_one_get_layout_settings()['wideSize'] ),
		),
		'blog'      => array(
			'text' => $layouts[ egnitech_one_sanitize_blog_layout( get_option( 'egnitech_one_blog_layout' ) ) ] . ', ' . $sidebars[ egnitech_one_sanitize_sidebar_position( get_option( 'egnitech_one_sidebar_position' ) ) ],
		),
		'footer'    => array(
			/* translators: %s: list of contact details, e.g. "WhatsApp, phone, and email". */
			'text'    => $contacts ? sprintf( __( 'Shows your %s', 'egnitech-one' ), wp_sprintf( '%l', $contacts ) ) : __( 'No contact details yet', 'egnitech-one' ),
			'missing' => ! $contacts,
		),
		'speed'     => array(
			'text' => $is_on( 'egnitech_one_webp_uploads' ) ? __( 'New pictures become WebP', 'egnitech-one' ) : __( 'Pictures keep their format', 'egnitech-one' ),
		),
		'email'     => array(
			'text'    => match ( true ) {
				'' !== egnitech_one_made_up_sender() => __( 'No From address yet', 'egnitech-one' ),
				/* translators: %s: mail server, e.g. smtp.example.com. */
				$is_on( 'egnitech_one_smtp_enabled' ) && '' !== get_option( 'egnitech_one_smtp_host' ) => sprintf( __( 'Sent through %s', 'egnitech-one' ), get_option( 'egnitech_one_smtp_host' ) ),
				default => __( 'Sent by your web server', 'egnitech-one' ),
			},
			'missing' => '' !== egnitech_one_made_up_sender(),
		),
		'bots'      => array(
			'text'    => match ( true ) {
				egnitech_one_get_turnstile_settings()['enabled'] => __( 'On', 'egnitech-one' ),
				$is_on( 'egnitech_one_turnstile_enabled' )       => __( 'A key is missing', 'egnitech-one' ),
				default                                          => __( 'Off', 'egnitech-one' ),
			},
			'missing' => $is_on( 'egnitech_one_turnstile_enabled' ) && ! egnitech_one_get_turnstile_settings()['enabled'],
		),
		'analytics' => array(
			'text' => array(
				'none' => __( 'No Google tag', 'egnitech-one' ),
				'ga4'  => __( 'Google Analytics', 'egnitech-one' ),
				'gtm'  => __( 'Tag Manager', 'egnitech-one' ),
				'both' => __( 'Analytics and Tag Manager', 'egnitech-one' ),
			)[ egnitech_one_google_tags_choice() ],
		),
	);

	if ( class_exists( 'WooCommerce' ) ) {
		$buttons = array();
		if ( egnitech_one_shows_add_to_cart_button() ) {
			$buttons[] = __( 'Add to Cart', 'egnitech-one' );
		}
		if ( egnitech_one_is_buy_now() ) {
			$buttons[] = __( 'Buy Now', 'egnitech-one' );
		}
		$reviews = count( egnitech_one_get_site_featured_reviews() );
		$stories = count( egnitech_one_get_site_product_stories() );

		$states['shop']    = array( 'text' => wp_sprintf( '%l', $buttons ) );
		$states['reviews'] = array(
			'text' => $reviews + $stories > 0
				/* translators: 1: e.g. "2 reviews", 2: e.g. "1 story". */
				? sprintf( __( '%1$s and %2$s on every product', 'egnitech-one' ), sprintf( /* translators: %d: number of reviews. */ _n( '%d review', '%d reviews', $reviews, 'egnitech-one' ), $reviews ), sprintf( /* translators: %d: number of stories. */ _n( '%d story', '%d stories', $stories, 'egnitech-one' ), $stories ) )
				: __( 'None shared by all products yet', 'egnitech-one' ),
		);
	}
	return $states;
}

/**
 * Print the overview.
 */
function egnitech_one_render_overview_section(): void {
	$sections = egnitech_one_options_sections();
	$states   = egnitech_one_section_states();
	$tools    = array_filter( $sections, static fn( array $section ): bool => 'tools' === $section['group'] );
	?>
	<header class="egnitech-section__head">
		<h2 class="egnitech-section__title" id="section-overview-title"><?php esc_html_e( 'What would you like to change?', 'egnitech-one' ); ?></h2>
		<p class="egnitech-section__lead"><?php esc_html_e( 'This is your site, piece by piece. Choose the part you want to change.', 'egnitech-one' ); ?></p>
	</header>

	<?php egnitech_one_render_site_map( $sections, $states ); ?>

	<h3 class="egnitech-overview__title"><?php esc_html_e( 'Behind the scenes', 'egnitech-one' ); ?></h3>
	<ul class="egnitech-tools">
		<?php foreach ( $tools as $key => $section ) : ?>
			<li>
				<a class="egnitech-tool<?php echo empty( $states[ $key ]['missing'] ) ? '' : ' is-missing'; ?>" href="#section-<?php echo esc_attr( $key ); ?>">
					<?php echo egnitech_one_options_icon( $section['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>
					<span class="egnitech-tool__name"><?php echo esc_html( $section['title'] ); ?></span>
					<span class="egnitech-tool__state"><?php echo esc_html( $states[ $key ]['text'] ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php
	egnitech_one_render_feature_list();
}

/**
 * The site's own colours and fonts, as CSS properties for the drawing.
 */
function egnitech_one_site_map_style(): string {
	$palette = egnitech_one_current_palette();
	$style   = '';
	foreach ( $palette as $slug => $colour ) {
		$style .= "--site-{$slug}: {$colour};";
	}
	// The palette's light accent, or the only one it has. Text on it is black or white, as on the site.
	$accent = preg_match( '/#[0-9a-f]{6}/i', $palette['accent'] ?? '', $match ) ? $match[0] : '#ffffff';
	$style .= '--site-on-accent: ' . ( egnitech_one_contrast_ratio( $accent, '#ffffff' ) >= egnitech_one_contrast_ratio( $accent, '#000000' ) ? '#ffffff' : '#000000' ) . ';';
	foreach ( egnitech_one_fonts_in_use() as $use => $font ) {
		$style .= "--site-{$use}-font: {$font['family']};";
	}
	return $style;
}

/**
 * Print the drawing of the site: one slice per row, its name and state beside it.
 *
 * The slices repeat the links beside them for the mouse, so they are hidden from screen readers and
 * the Tab key. "data-part" ties a slice to its name (assets/css/admin-options-overview.css lights up
 * both); the logo is a part of its own inside the header.
 *
 * @param array<string, array<string, mixed>>               $sections The sections.
 * @param array<string, array{text: string, missing?: bool}> $states   egnitech_one_section_states().
 */
function egnitech_one_render_site_map( array $sections, array $states ): void {
	?>
	<div class="egnitech-map" style="<?php echo esc_attr( egnitech_one_site_map_style() ); ?>">
		<?php foreach ( array( 'logo', 'header', 'colours', 'shop', 'reviews', 'blog', 'footer' ) as $part ) : ?>
			<?php if ( isset( $sections[ $part ] ) ) : ?>
				<div class="egnitech-map__slice egnitech-map__slice--<?php echo esc_attr( $part ); ?>" aria-hidden="true">
					<?php "egnitech_one_draw_{$part}"(); ?>
				</div>
				<a class="egnitech-map__label<?php echo empty( $states[ $part ]['missing'] ) ? '' : ' is-missing'; ?>" href="#section-<?php echo esc_attr( $part ); ?>" data-part="<?php echo esc_attr( $part ); ?>">
					<span class="egnitech-map__name"><?php echo esc_html( $sections[ $part ]['title'] ); ?></span>
					<span class="egnitech-map__state"><?php echo esc_html( $states[ $part ]['text'] ); ?></span>
				</a>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Print one clickable part of the drawing.
 *
 * @param string $part Section key.
 * @param string $html What to draw, escaped by the caller.
 */
function egnitech_one_draw_part( string $part, string $html ): void {
	echo '<a class="egnitech-map__part" href="#section-' . esc_attr( $part ) . '" data-part="' . esc_attr( $part ) . '" tabindex="-1">' . $html . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the caller.
}

/**
 * Lines of made-up text, each as wide as given.
 *
 * @param int ...$widths Percentages.
 */
function egnitech_one_draw_lines( int ...$widths ): string {
	return '<span class="egnitech-map__lines">' . implode( '', array_map( static fn( int $width ): string => '<i style="width:' . $width . '%"></i>', $widths ) ) . '</span>';
}

/**
 * The address of the main logo, in a size that suits the drawing.
 */
function egnitech_one_drawn_logo_url(): string {
	return (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'medium' );
}

/**
 * The browser tab: the favicon and the site's name.
 */
function egnitech_one_draw_logo(): void {
	$icon = has_site_icon() ? '<img src="' . esc_url( get_site_icon_url( 32 ) ) . '" width="16" height="16" alt="" />' : '<span class="egnitech-map__gap egnitech-map__gap--favicon"></span>';
	egnitech_one_draw_part( 'logo', '<span class="egnitech-map__tab">' . $icon . '<span>' . esc_html( get_bloginfo( 'name' ) ) . '</span></span>' );
}

/**
 * The header: the logo, the menu, and the cart and dark mode buttons when the site has them.
 */
function egnitech_one_draw_header(): void {
	$logo = has_custom_logo()
		? '<img class="egnitech-map__logo" src="' . esc_url( egnitech_one_drawn_logo_url() ) . '" alt="" />'
		: '<span class="egnitech-map__gap">' . esc_html__( 'Your logo', 'egnitech-one' ) . '</span>';
	egnitech_one_draw_part( 'logo', $logo );
	$cart = class_exists( 'WooCommerce' ) ? egnitech_one_options_icon( 'cart' ) : '';
	$moon = egnitech_one_is_dark_mode_enabled() ? egnitech_one_options_icon( 'moon' ) : '';
	egnitech_one_draw_part( 'header', '<span class="egnitech-map__menu"><i></i><i></i><i></i><i></i></span>' . $cart . $moon );
}

/**
 * The heading font on the background colour, and the palette.
 */
function egnitech_one_draw_colours(): void {
	$dots = '';
	foreach ( array_keys( egnitech_one_current_palette() ) as $slug ) {
		$dots .= '<i style="background:var(--site-' . esc_attr( $slug ) . ')"></i>';
	}
	$line = '' !== get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : get_bloginfo( 'name' );
	egnitech_one_draw_part( 'colours', '<span class="egnitech-map__headline">' . esc_html( $line ) . '</span>' . egnitech_one_draw_lines( 58, 44 ) . '<span class="egnitech-map__dots">' . $dots . '</span>' );
}

/**
 * A product page with the buttons it has now.
 */
function egnitech_one_draw_shop(): void {
	$buttons  = egnitech_one_shows_add_to_cart_button() ? '<b>' . esc_html__( 'Add to Cart', 'egnitech-one' ) . '</b>' : '';
	$buttons .= egnitech_one_is_buy_now() ? '<b>' . esc_html__( 'Buy Now', 'egnitech-one' ) . '</b>' : '';
	egnitech_one_draw_part(
		'shop',
		'<span class="egnitech-map__gallery">' . egnitech_one_options_icon( 'logo' ) . '</span>'
		. '<span class="egnitech-map__buy">' . egnitech_one_draw_lines( 84, 52 ) . '<span class="egnitech-map__price"></span><span class="egnitech-map__buttons">' . $buttons . '</span><span class="egnitech-map__badges"><i></i><i></i><i></i></span></span>'
	);
}

/**
 * Stories in circles, and a review.
 */
function egnitech_one_draw_reviews(): void {
	egnitech_one_draw_part( 'reviews', '<span class="egnitech-map__stories"><i></i><i></i><i></i></span><span class="egnitech-map__review"><span class="egnitech-map__stars">★★★★★</span>' . egnitech_one_draw_lines( 92, 64 ) . '</span>' );
}

/**
 * Posts in the layout chosen now.
 */
function egnitech_one_draw_blog(): void {
	$layout  = egnitech_one_sanitize_blog_layout( get_option( 'egnitech_one_blog_layout' ) );
	$sidebar = egnitech_one_sanitize_sidebar_position( get_option( 'egnitech_one_sidebar_position' ) );
	$post    = '<span class="egnitech-map__post"><i></i>' . egnitech_one_draw_lines( 90, 60 ) . '</span>';
	egnitech_one_draw_part( 'blog', '<span class="egnitech-map__posts egnitech-map__posts--' . esc_attr( $layout ) . ' egnitech-map__posts--side-' . esc_attr( $sidebar ) . '">' . str_repeat( $post, 'grid-3' === $layout ? 3 : 2 ) . ( 'none' === $sidebar ? '' : '<span class="egnitech-map__side"></span>' ) . '</span>' );
}

/**
 * The footer, dark on every site: the logo the way egnitech_one_footer_logo() shows it, links, and
 * the ways to pay that are ticked.
 */
function egnitech_one_draw_footer(): void {
	$details   = egnitech_one_get_store_details();
	$own_logo  = $details['logo'] ? (string) wp_get_attachment_image_url( $details['logo'], 'medium' ) : '';
	$dark_logo = (string) get_option( 'egnitech_one_dark_logo_url' );
	$logo      = match ( true ) {
		'' !== $own_logo  => '<img class="egnitech-map__logo" src="' . esc_url( set_url_scheme( $own_logo ) ) . '" alt="" />',
		'' !== $dark_logo => '<img class="egnitech-map__logo" src="' . esc_url( set_url_scheme( $dark_logo ) ) . '" alt="" />',
		has_custom_logo() => '<img class="egnitech-map__logo egnitech-map__logo--plate" src="' . esc_url( egnitech_one_drawn_logo_url() ) . '" alt="" />',
		default           => '<span class="egnitech-map__sitename">' . esc_html( get_bloginfo( 'name' ) ) . '</span>',
	};
	$payments  = str_repeat( '<i></i>', min( 3, count( $details['payments'] ) ) );
	egnitech_one_draw_part( 'footer', '<span class="egnitech-map__brand">' . $logo . egnitech_one_draw_lines( 80, 60 ) . '</span>' . egnitech_one_draw_lines( 60, 72, 50 ) . '<span class="egnitech-map__pay">' . $payments . '</span>' );
}
