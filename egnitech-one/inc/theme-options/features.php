<?php
declare(strict_types=1);

/**
 * Theme Options > Overview: the list of what the theme does, each with a way to its setting or, for
 * what has none, where to find it.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The features by group. "state" is true or false for on and off, or a few words. "to" is the id of
 * its setting; a feature without one works by itself or is set on each product.
 *
 * @return array<string, list<array{name: string, text: string, state: bool|string, to?: string, id?: string, words?: string}>>
 */
function egnitech_one_features(): array {
	$is_on    = static fn( string $option ): bool => 'yes' === get_option( $option );
	$details  = egnitech_one_get_store_details();
	$promises = count( array_filter( array_column( $details['promises'], 'title' ) ) );
	$snippets = count( egnitech_one_saved_snippets() );
	$built_in = __( 'Built in', 'egnitech-one' );
	$product  = __( 'On each product', 'egnitech-one' );
	$not_yet  = __( 'Not set', 'egnitech-one' );

	$design = array(
		array( 'name' => __( 'Palettes from your logo', 'egnitech-one' ), 'text' => __( 'Reads your logo\'s colours and makes matching palettes to apply with one click.', 'egnitech-one' ), 'state' => $built_in, 'to' => 'setting-palettes' ),
		array( 'name' => __( 'Dark mode', 'egnitech-one' ), 'text' => __( 'Visitors switch between a light and a dark site.', 'egnitech-one' ), 'state' => egnitech_one_is_dark_mode_enabled(), 'to' => 'setting-dark-mode-enabled' ),
		array( 'name' => __( 'Sticky header', 'egnitech-one' ), 'text' => __( 'The menu stays in view while the page scrolls.', 'egnitech-one' ), 'state' => $is_on( 'egnitech_one_sticky_header' ), 'to' => 'setting-sticky-header' ),
		array( 'name' => __( 'Breadcrumbs', 'egnitech-one' ), 'text' => __( 'Show the way back to the home page on posts and pages.', 'egnitech-one' ), 'state' => $is_on( 'egnitech_one_breadcrumbs' ), 'to' => 'setting-breadcrumbs' ),
		array( 'name' => __( 'Reading progress bar', 'egnitech-one' ), 'text' => __( 'A line at the top that fills up as the page is read.', 'egnitech-one' ), 'state' => $is_on( 'egnitech_one_reading_progress' ), 'to' => 'setting-reading-progress' ),
		array( 'name' => __( 'Scroll to top button', 'egnitech-one' ), 'text' => __( 'Takes visitors back up a long page.', 'egnitech-one' ), 'state' => $is_on( 'egnitech_one_scroll_to_top' ), 'to' => 'setting-scroll-to-top' ),
		array( 'name' => __( 'Blog layouts', 'egnitech-one' ), 'text' => __( 'A list, two columns or three, with or without a sidebar.', 'egnitech-one' ), 'state' => $built_in, 'to' => 'setting-blog-layout' ),
		array( 'name' => __( 'Promises', 'egnitech-one' ), 'text' => __( 'A strip that tells shoppers about delivery, payment, returns and help.', 'egnitech-one' ), 'state' => $promises > 0 ?: $not_yet, 'to' => 'setting-promises' ),
		array( 'name' => __( 'Links to your policies', 'egnitech-one' ), 'text' => __( 'Publish a page called About, Contact, Shipping Policy, Returns, Privacy Policy or Terms, and the footer links to it. Or choose a footer menu of your own.', 'egnitech-one' ), 'state' => $built_in, 'to' => 'setting-footer-menu' ),
		array( 'name' => __( 'Contact Us page', 'egnitech-one' ), 'text' => __( 'Your contact details with a message form. Messages are kept on your site and emailed to you.', 'egnitech-one' ), 'state' => '' !== egnitech_one_contact_page_url() ?: $not_yet, 'to' => egnitech_one_setting_id( EGNITECH_ONE_MESSAGE_ROLES_OPTION ) ),
	);

	$shop = array(
		array( 'name' => __( 'Cart drawer', 'egnitech-one' ), 'text' => __( 'Opens beside the page when something is added, so shoppers keep their place.', 'egnitech-one' ), 'state' => $built_in, 'id' => 'feature-cart-drawer', 'words' => __( 'mini cart side cart basket popup', 'egnitech-one' ) ),
		array( 'name' => __( 'Buy Now button', 'egnitech-one' ), 'text' => __( 'Takes a shopper straight to checkout with one item.', 'egnitech-one' ), 'state' => egnitech_one_is_buy_now(), 'to' => 'setting-buy-now' ),
		array( 'name' => __( 'Product gallery', 'egnitech-one' ), 'text' => __( 'Four thumbnail styles, zoom on hover and full-screen pictures.', 'egnitech-one' ), 'state' => 'custom' === get_option( 'egnitech_one_woocommerce_gallery_layout' ), 'to' => 'setting-gallery-layout' ),
		array( 'name' => __( 'Bulk discounts', 'egnitech-one' ), 'text' => __( 'Buy more, pay less: up to three quantity prices. Edit a product and open Bulk Discounts in its Product data box.', 'egnitech-one' ), 'state' => $product, 'id' => 'feature-bulk-discounts', 'words' => __( 'quantity discount tier pricing wholesale offer sale volume', 'egnitech-one' ) ),
		array( 'name' => __( 'Delivery date', 'egnitech-one' ), 'text' => __( 'Shows "Get it by" with a date on products that are shipped.', 'egnitech-one' ), 'state' => $built_in, 'id' => 'feature-delivery-date', 'words' => __( 'delivery estimate shipping time arrival days', 'egnitech-one' ) ),
		array( 'name' => __( 'Trust badges', 'egnitech-one' ), 'text' => __( 'Up to 10 short badges under the buying buttons. Edit a product to choose their words, icons and colours.', 'egnitech-one' ), 'state' => $product, 'to' => egnitech_one_setting_id( EGNITECH_ONE_TRUST_BADGE_STYLE_OPTION ) ),
		array( 'name' => __( 'Featured reviews', 'egnitech-one' ), 'text' => __( 'Customers\' own words beside the product they are about.', 'egnitech-one' ), 'state' => $product, 'to' => egnitech_one_setting_id( EGNITECH_ONE_FEATURED_REVIEWS_OPTION ) ),
		array( 'name' => __( 'Product stories', 'egnitech-one' ), 'text' => __( 'Short videos in circles, the way people know them from their phones.', 'egnitech-one' ), 'state' => $product, 'to' => egnitech_one_setting_id( EGNITECH_ONE_PRODUCT_STORIES_OPTION ) ),
	);

	$tools = array(
		array( 'name' => __( 'WebP pictures', 'egnitech-one' ), 'text' => __( 'New uploads become smaller files, so pages open faster.', 'egnitech-one' ), 'state' => $is_on( 'egnitech_one_webp_uploads' ), 'to' => 'setting-webp-uploads' ),
		array( 'name' => __( 'Email through your mail service', 'egnitech-one' ), 'text' => __( 'Helps order emails arrive instead of landing in spam.', 'egnitech-one' ), 'state' => $is_on( 'egnitech_one_smtp_enabled' ), 'to' => 'setting-smtp-enabled' ),
		array( 'name' => __( 'Email log', 'egnitech-one' ), 'text' => __( 'Lists the last emails your site sent, to whom, and which failed. Open Theme Options > Email log in the admin menu.', 'egnitech-one' ), 'state' => $built_in, 'id' => 'feature-email-log', 'words' => __( 'mail log sent failed history count statistics smtp error', 'egnitech-one' ) ),
		array( 'name' => __( 'Bot protection', 'egnitech-one' ), 'text' => __( 'Cloudflare Turnstile on the login, sign-up, comment and contact forms.', 'egnitech-one' ), 'state' => egnitech_one_get_turnstile_settings()['enabled'], 'to' => 'setting-turnstile-enabled' ),
		array( 'name' => __( 'Google Analytics and Tag Manager', 'egnitech-one' ), 'text' => __( 'Visitors are counted, with no plugin.', 'egnitech-one' ), 'state' => 'none' !== egnitech_one_google_tags_choice(), 'to' => 'setting-google-tags' ),
		array( 'name' => __( 'Code snippets', 'egnitech-one' ), 'text' => __( 'A place for the code that chat, ads and search tools ask you to add.', 'egnitech-one' ), 'state' => $snippets > 0 ?: $not_yet, 'to' => 'setting-snippets' ),
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$tools[] = array( 'name' => __( 'Order emails', 'egnitech-one' ), 'text' => __( 'Branded emails with tracking take the place of WooCommerce\'s own, and you decide which go out.', 'egnitech-one' ), 'state' => egnitech_one_order_emails_are_on(), 'to' => egnitech_one_setting_id( EGNITECH_ONE_ORDER_EMAILS_OPTION ) );
		$tools[] = array( 'name' => __( 'Visitor journeys', 'egnitech-one' ), 'text' => __( 'Shows the ads and pages behind each order, from the first click to the sale.', 'egnitech-one' ), 'state' => egnitech_one_journeys_are_on(), 'to' => 'setting-journeys' );
	}
	if ( egnitech_one_is_nginx() ) {
		array_unshift( $tools, array( 'name' => __( 'Page cache clearing', 'egnitech-one' ), 'text' => __( 'Visitors see an edited page at once, not an old copy.', 'egnitech-one' ), 'state' => $is_on( 'egnitech_one_fastcgi_cache_enabled' ), 'to' => 'setting-fastcgi-cache-enabled' ) );
	}

	return array_filter(
		array(
			__( 'Design', 'egnitech-one' )            => $design,
			__( 'Shop', 'egnitech-one' )              => class_exists( 'WooCommerce' ) ? $shop : array(),
			__( 'Behind the scenes', 'egnitech-one' ) => $tools,
		)
	);
}

/**
 * Print the list of features.
 */
function egnitech_one_render_feature_list(): void {
	?>
	<h3 class="egnitech-overview__title"><?php esc_html_e( 'Everything your theme can do', 'egnitech-one' ); ?></h3>
	<div class="egnitech-features">
		<?php foreach ( egnitech_one_features() as $group => $features ) : ?>
			<div>
				<h4 class="egnitech-features__title"><?php echo esc_html( $group ); ?></h4>
				<ul>
					<?php foreach ( $features as $feature ) : ?>
						<li class="egnitech-feature"<?php echo isset( $feature['id'] ) ? egnitech_one_attributes( array( 'id' => $feature['id'], 'tabindex' => '-1', 'data-words' => $feature['words'] ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>>
							<span class="egnitech-feature__name">
								<?php if ( isset( $feature['to'] ) ) : ?>
									<a href="#<?php echo esc_attr( $feature['to'] ); ?>"><?php echo esc_html( $feature['name'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $feature['name'] ); ?>
								<?php endif; ?>
							</span>
							<span class="egnitech-tag<?php echo true === $feature['state'] ? ' egnitech-tag--on' : ''; ?>">
								<?php echo esc_html( is_bool( $feature['state'] ) ? ( $feature['state'] ? __( 'On', 'egnitech-one' ) : __( 'Off', 'egnitech-one' ) ) : $feature['state'] ); ?>
							</span>
							<span class="egnitech-feature__text"><?php echo esc_html( $feature['text'] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}
