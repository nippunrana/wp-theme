<?php
declare(strict_types=1);

/**
 * The Theme Options page: its sections, and the bar, menu and form around them.
 *
 * Everything is one form that saves in one go, because WordPress rewrites every registered setting on
 * each save: a setting whose field is missing from the form is blanked. So a section is only ever
 * hidden, never left out, and a second form or a per-section save would empty the other sections.
 *
 * Which section shows is up to the address alone ("#section-shop", or "#setting-..." for the section
 * around that setting) and CSS :target, so every section and setting can be linked to.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sections, in menu order. The id of each on the page is "section-" and its key.
 *
 * @return array<string, array{group: string, icon: string, title: string, lead: string, words: string, render: callable(): void}>
 */
function egnitech_one_options_sections(): array {
	$sections = array(
		'overview'  => array(
			'group'  => '',
			'icon'   => 'overview',
			'title'  => __( 'Overview', 'egnitech-one' ),
			'lead'   => '',
			'words'  => __( 'home start features all settings', 'egnitech-one' ),
			'render' => 'egnitech_one_render_overview_section',
		),
		'logo'      => array(
			'group'  => 'design',
			'icon'   => 'logo',
			'title'  => __( 'Logo & favicon', 'egnitech-one' ),
			'lead'   => __( 'The pictures people know you by, on your site and in their browser.', 'egnitech-one' ),
			'words'  => __( 'branding identity', 'egnitech-one' ),
			'render' => 'egnitech_one_render_logo_section',
		),
		'colours'   => array(
			'group'  => 'design',
			'icon'   => 'colours',
			'title'  => __( 'Colours & fonts', 'egnitech-one' ),
			'lead'   => __( 'The look of every page.', 'egnitech-one' ),
			'words'  => __( 'colors appearance style typography dark mode', 'egnitech-one' ),
			'render' => 'egnitech_one_render_colours_section',
		),
		'header'    => array(
			'group'  => 'design',
			'icon'   => 'header',
			'title'  => __( 'Header & layout', 'egnitech-one' ),
			'lead'   => __( 'The top of every page, how wide pages get, and small helps for readers.', 'egnitech-one' ),
			'words'  => __( 'menu navigation top bar page width', 'egnitech-one' ),
			'render' => 'egnitech_one_render_header_section',
		),
		'blog'      => array(
			'group'  => 'design',
			'icon'   => 'blog',
			'title'  => __( 'Blog', 'egnitech-one' ),
			'lead'   => __( 'How your posts are listed, and what is shown with them.', 'egnitech-one' ),
			'words'  => __( 'posts articles news archive', 'egnitech-one' ),
			'render' => 'egnitech_one_render_blog_section',
		),
		'footer'    => array(
			'group'  => 'design',
			'icon'   => 'footer',
			'title'  => __( 'Footer & contact', 'egnitech-one' ),
			'lead'   => __( 'How customers reach you, what you promise them, and the last line of every page.', 'egnitech-one' ),
			'words'  => __( 'bottom store details phone email address', 'egnitech-one' ),
			'render' => 'egnitech_one_render_footer_section',
		),
		'shop'      => array(
			'group'  => 'shop',
			'icon'   => 'shop',
			'title'  => __( 'Shop & product page', 'egnitech-one' ),
			'lead'   => __( 'What shoppers see and press on the way to buying.', 'egnitech-one' ),
			'words'  => __( 'woocommerce store products cart', 'egnitech-one' ),
			'render' => 'egnitech_one_render_shop_section',
		),
		'reviews'   => array(
			'group'  => 'shop',
			'icon'   => 'reviews',
			'title'  => __( 'Reviews & stories', 'egnitech-one' ),
			'lead'   => __( 'What customers say about you, and short videos of your products in use.', 'egnitech-one' ),
			'words'  => __( 'woocommerce testimonials videos social proof', 'egnitech-one' ),
			'render' => 'egnitech_one_render_reviews_section',
		),
		'speed'     => array(
			'group'  => 'tools',
			'icon'   => 'speed',
			'title'  => __( 'Speed & images', 'egnitech-one' ),
			'lead'   => __( 'Smaller pictures, and fresh pages straight after a change.', 'egnitech-one' ),
			'words'  => __( 'performance fast slow cache webp compression', 'egnitech-one' ),
			'render' => 'egnitech_one_render_speed_section',
		),
		'email'     => array(
			'group'  => 'tools',
			'icon'   => 'email',
			'title'  => __( 'Email delivery', 'egnitech-one' ),
			'lead'   => __( 'Helps order emails, password resets and contact messages arrive.', 'egnitech-one' ),
			'words'  => __( 'smtp mail', 'egnitech-one' ),
			'render' => 'egnitech_one_render_email_section',
		),
		'bots'      => array(
			'group'  => 'tools',
			'icon'   => 'bots',
			'title'  => __( 'Bot protection', 'egnitech-one' ),
			'lead'   => __( 'Helps keep out fake accounts, spam comments and password guessing.', 'egnitech-one' ),
			'words'  => __( 'security spam captcha', 'egnitech-one' ),
			'render' => 'egnitech_one_render_bots_section',
		),
		'analytics' => array(
			'group'  => 'tools',
			'icon'   => 'analytics',
			'title'  => __( 'Analytics & code', 'egnitech-one' ),
			'lead'   => __( 'Count your visitors, and add code that other services give you.', 'egnitech-one' ),
			'words'  => __( 'google tracking scripts custom code', 'egnitech-one' ),
			'render' => 'egnitech_one_render_analytics_section',
		),
	);

	if ( ! class_exists( 'WooCommerce' ) ) {
		unset( $sections['shop'], $sections['reviews'] );
	}
	return $sections;
}

/**
 * Print the page.
 */
function egnitech_one_options_page_html(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$sections = egnitech_one_options_sections();
	$theme    = wp_get_theme( get_template() );

	// After a save WordPress leaves "Settings saved" here: that one shows beside the Save button, and
	// anything else as a notice.
	$is_saved = false;
	$problems = array();
	foreach ( get_settings_errors() as $message ) {
		if ( 'success' === $message['type'] ) {
			$is_saved = true;
		} else {
			$problems[] = $message;
		}
	}

	// The site's own fonts, for the samples on this page. WordPress prints them on the front end only.
	wp_print_font_faces();
	?>
	<div class="egnitech-options<?php echo $is_saved ? ' is-saved' : ''; ?>">
		<div class="egnitech-bar">
			<div class="egnitech-bar__brand">
				<img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/egnitech-icon.svg' ) ); ?>" width="34" height="34" alt="" />
				<div>
					<h1 class="egnitech-bar__title"><?php echo esc_html( get_admin_page_title() ); ?></h1>
					<p class="egnitech-bar__version"><?php echo esc_html( $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) ); ?></p>
				</div>
			</div>
			<?php egnitech_one_render_options_search(); ?>
			<div class="egnitech-save">
				<span class="egnitech-save__status" role="status"><?php echo $is_saved ? esc_html__( 'Saved', 'egnitech-one' ) : ''; ?></span>
				<button type="button" class="egnitech-btn egnitech-btn--quiet egnitech-save__discard" hidden><?php esc_html_e( 'Discard', 'egnitech-one' ); ?></button>
				<a class="egnitech-btn egnitech-save__view" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View site', 'egnitech-one' ); ?><?php echo egnitech_one_options_icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'egnitech-one' ); ?></span></a>
				<button type="submit" form="egnitech-options-form" class="egnitech-btn egnitech-btn--primary egnitech-save__button"><?php esc_html_e( 'Save changes', 'egnitech-one' ); ?></button>
			</div>
		</div>

		<?php /* WordPress moves every notice on the page to just after this line. */ ?>
		<hr class="wp-header-end" />
		<?php foreach ( $problems as $message ) : ?>
			<?php wp_admin_notice( $message['message'], array( 'type' => 'error' === $message['type'] ? 'error' : 'warning' ) ); ?>
		<?php endforeach; ?>

		<div class="egnitech-options__body">
			<?php egnitech_one_render_options_menu( $sections ); ?>
			<form action="options.php" method="post" id="egnitech-options-form" autocomplete="off">
				<?php settings_fields( 'egnitech_one_options' ); ?>
				<?php foreach ( $sections as $key => $section ) : ?>
					<section class="egnitech-section" id="section-<?php echo esc_attr( $key ); ?>" aria-labelledby="section-<?php echo esc_attr( $key ); ?>-title" tabindex="-1" data-words="<?php echo esc_attr( $section['words'] ); ?>">
						<?php if ( 'overview' !== $key ) : ?>
							<a class="egnitech-section__back" href="#section-overview"><?php esc_html_e( 'All settings', 'egnitech-one' ); ?></a>
							<header class="egnitech-section__head">
								<h2 class="egnitech-section__title" id="section-<?php echo esc_attr( $key ); ?>-title"><?php echo esc_html( $section['title'] ); ?></h2>
								<p class="egnitech-section__lead"><?php echo esc_html( $section['lead'] ); ?></p>
							</header>
						<?php endif; ?>
						<?php $section['render'](); ?>
					</section>
				<?php endforeach; ?>
			</form>
		</div>
	</div>
	<?php
}

/**
 * Print the search field. Its list is filled by assets/js/admin-options-search.js from the settings on
 * the page. It sits outside the form and has no name, so nothing typed in it is ever sent.
 */
function egnitech_one_render_options_search(): void {
	?>
	<div class="egnitech-search" role="search">
		<?php echo egnitech_one_options_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>
		<input type="text" id="egnitech-search" class="egnitech-search__input" role="combobox" aria-label="<?php esc_attr_e( 'Search settings', 'egnitech-one' ); ?>" aria-autocomplete="list" aria-expanded="false" aria-controls="egnitech-search-list" autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="<?php esc_attr_e( 'Search settings, for example logo or checkout', 'egnitech-one' ); ?>" />
		<kbd class="egnitech-search__key" title="<?php esc_attr_e( 'Press / to search', 'egnitech-one' ); ?>">/</kbd>
		<button type="button" class="egnitech-search__clear" aria-label="<?php esc_attr_e( 'Clear search', 'egnitech-one' ); ?>" hidden><?php echo egnitech_one_options_icon( 'clear' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></button>
		<div class="egnitech-search__panel" hidden>
			<div class="egnitech-search__list" id="egnitech-search-list" role="listbox" aria-label="<?php esc_attr_e( 'Settings found', 'egnitech-one' ); ?>"></div>
			<div class="egnitech-search__empty" hidden>
				<p class="egnitech-search__empty-title"></p>
				<p><?php esc_html_e( 'Try another word for it, such as "logo", "checkout" or "captcha". Texts, pictures and menus on your pages are changed in the Site Editor.', 'egnitech-one' ); ?></p>
				<a class="egnitech-btn" href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>"><?php esc_html_e( 'Open the Site Editor', 'egnitech-one' ); ?></a>
			</div>
			<p class="egnitech-search__keys" aria-hidden="true">
				<span><kbd>↑</kbd> <kbd>↓</kbd> <?php esc_html_e( 'to choose', 'egnitech-one' ); ?></span>
				<span><kbd>↵</kbd> <?php esc_html_e( 'to go there', 'egnitech-one' ); ?></span>
				<span><kbd>esc</kbd> <?php esc_html_e( 'to close', 'egnitech-one' ); ?></span>
			</p>
		</div>
		<span class="screen-reader-text egnitech-search__count" role="status"></span>
	</div>
	<?php
}

/**
 * Print the menu of sections.
 *
 * @param array<string, array<string, mixed>> $sections The sections.
 */
function egnitech_one_render_options_menu( array $sections ): void {
	$groups = array(
		''       => '',
		'design' => __( 'Design', 'egnitech-one' ),
		'shop'   => __( 'Shop', 'egnitech-one' ),
		'tools'  => __( 'Behind the scenes', 'egnitech-one' ),
	);
	?>
	<nav class="egnitech-nav" aria-label="<?php esc_attr_e( 'Theme Options sections', 'egnitech-one' ); ?>">
		<?php foreach ( $groups as $group => $label ) : ?>
			<?php $links = array_filter( $sections, static fn( array $section ): bool => $group === $section['group'] ); ?>
			<?php if ( $links ) : ?>
				<?php if ( '' !== $label ) : ?>
					<p class="egnitech-nav__group" id="egnitech-nav-<?php echo esc_attr( $group ); ?>"><?php echo esc_html( $label ); ?></p>
				<?php endif; ?>
				<ul<?php echo '' !== $label ? ' aria-labelledby="egnitech-nav-' . esc_attr( $group ) . '"' : ''; ?>>
					<?php foreach ( $links as $key => $section ) : ?>
						<li><a class="egnitech-nav__link" href="#section-<?php echo esc_attr( $key ); ?>"><?php echo egnitech_one_options_icon( $section['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?><span><?php echo esc_html( $section['title'] ); ?></span><span class="egnitech-nav__unsaved" hidden><span class="screen-reader-text"><?php esc_html_e( 'has unsaved changes', 'egnitech-one' ); ?></span></span></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		<?php endforeach; ?>
	</nav>
	<?php
}
