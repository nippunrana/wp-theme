<?php
declare(strict_types=1);

/**
 * Theme Options, the Design sections: Logo & favicon, Colours & fonts, Header & layout, Blog, and
 * Footer & contact.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logo & favicon.
 */
function egnitech_one_render_logo_section(): void {
	$light_id = (int) get_theme_mod( 'custom_logo', 0 );
	$dark_url = (string) get_option( 'egnitech_one_dark_logo_url' );
	$pictures = array(
		'light'   => array(
			'name'    => 'egnitech_one_light_logo_id',
			'field'   => 'egnitech_one_light_logo_id',
			'value'   => $light_id,
			'url'     => $light_id ? set_url_scheme( (string) wp_get_attachment_image_url( $light_id, 'full' ) ) : '',
			'preview' => 'egnitech-light-logo-preview',
			'select'  => 'egnitech_select_light_logo',
			'remove'  => 'egnitech_remove_light_logo',
			'label'   => __( 'Choose logo', 'egnitech-one' ),
		),
		'dark'    => array(
			'name'    => 'egnitech_one_dark_logo_url',
			'field'   => 'egnitech_one_dark_logo_url',
			'value'   => $dark_url ? set_url_scheme( $dark_url, 'https' ) : '',
			'url'     => $dark_url ? set_url_scheme( $dark_url ) : '',
			'preview' => 'egnitech-dark-logo-preview',
			'select'  => 'egnitech_select_logo',
			'remove'  => 'egnitech_remove_logo',
			'label'   => __( 'Choose logo', 'egnitech-one' ),
			'dark'    => true,
		),
		'favicon' => array(
			'name'    => 'site_icon',
			'field'   => 'egnitech_favicon',
			'value'   => (string) get_option( 'site_icon' ),
			'url'     => get_site_icon_url(),
			'preview' => 'egnitech-favicon-preview',
			'select'  => 'egnitech_select_favicon',
			'remove'  => 'egnitech_remove_favicon',
			'label'   => __( 'Choose favicon', 'egnitech-one' ),
			'data'    => array(
				'data-title' => __( 'Select Favicon', 'egnitech-one' ),
				'data-use'   => __( 'Use as favicon', 'egnitech-one' ),
			),
		),
	);

	egnitech_one_card_start( __( 'Logo', 'egnitech-one' ) );
	egnitech_one_setting(
		array(
			'id'    => 'setting-logo',
			'title' => __( 'Main logo', 'egnitech-one' ),
			'help'  => __( 'Shown at the top of every page. The same picture as the Site Logo in the Site Editor.', 'egnitech-one' ),
			'words' => __( 'light mode logo brand image picture site logo header', 'egnitech-one' ),
		),
		static fn() => egnitech_one_picture_field( $pictures['light'] )
	);
	egnitech_one_setting(
		array(
			'id'    => 'setting-dark-logo',
			'title' => __( 'Logo for dark backgrounds', 'egnitech-one' ),
			'help'  => __( 'Shown at the top while a visitor has dark mode on, and in the footer, which is always dark, unless you choose a footer logo of its own. Without either, the footer shows the main logo on a white plate.', 'egnitech-one' ),
			'words' => __( 'dark mode logo white logo night footer logo', 'egnitech-one' ),
		),
		static fn() => egnitech_one_picture_field( $pictures['dark'] )
	);
	egnitech_one_sizes_setting(
		array(
			'egnitech_one_logo_width_desktop' => array( 'label' => __( 'Computers', 'egnitech-one' ), 'max' => 500 ),
			'egnitech_one_logo_width_mobile'  => array( 'label' => __( 'Phones', 'egnitech-one' ), 'max' => 500 ),
		),
		array(
			'id'    => 'setting-logo-width',
			'title' => __( 'Logo width', 'egnitech-one' ),
			'help'  => __( 'The widest the logo may be. 0 lets it size itself.', 'egnitech-one' ),
			'words' => __( 'logo size bigger smaller large small', 'egnitech-one' ),
		)
	);
	egnitech_one_card_end();

	egnitech_one_card_start( __( 'Browser tab', 'egnitech-one' ) );
	egnitech_one_setting(
		array(
			'id'    => 'setting-favicon',
			'title' => __( 'Favicon', 'egnitech-one' ),
			'help'  => __( 'The small icon in browser tabs, bookmarks and Google results. A square PNG of at least 512 × 512 pixels works best; any other picture can be cropped after you select it. This is the same setting as the Site Icon in Settings > General.', 'egnitech-one' ),
			'words' => __( 'site icon browser tab icon bookmark google icon', 'egnitech-one' ),
		),
		static fn() => egnitech_one_picture_field( $pictures['favicon'] )
	);
	egnitech_one_card_end();
}

/**
 * Colours & fonts.
 */
function egnitech_one_render_colours_section(): void {
	egnitech_one_card_start( __( 'Colours', 'egnitech-one' ) );
	egnitech_one_setting(
		array(
			'id'    => 'setting-palettes',
			'title' => __( 'Palettes', 'egnitech-one' ),
			'help'  => __( 'Made from your logo\'s colours, ready-made, or used before. Applying one changes the site straight away: there is nothing to save.', 'egnitech-one' ),
			'words' => __( 'palette suggestions brand color scheme colour theme accent', 'egnitech-one' ),
			'wide'  => true,
		),
		'egnitech_one_render_palette_suggestions'
	);
	egnitech_one_setting(
		array(
			'id'    => 'setting-colours-in-use',
			'title' => __( 'Colours in use', 'egnitech-one' ),
			'help'  => __( 'Change one colour at a time in the Site Editor.', 'egnitech-one' ),
			'words' => __( 'theme color palette accent base contrast button colour text colour background', 'egnitech-one' ),
			'wide'  => true,
		),
		'egnitech_one_render_colours_in_use'
	);
	egnitech_one_card_end();

	egnitech_one_card_start( __( 'Light and dark', 'egnitech-one' ) );
	egnitech_one_switch_setting(
		'egnitech_one_dark_mode_enabled',
		array(
			'title' => __( 'Dark mode', 'egnitech-one' ),
			'help'  => egnitech_one_is_dark_mode_enabled()
				? __( 'Lets visitors switch between a light and a dark site. When off, the site is always light.', 'egnitech-one' )
				: __( 'Lets visitors switch between a light and a dark site. Off now, so the site is always light. Once it is on and saved, you can choose which one new visitors see first.', 'egnitech-one' ),
			'words' => __( 'night mode light mode theme toggle black', 'egnitech-one' ),
		)
	);
	// Printed only while dark mode is on, which is also when it is registered (inc/admin-options.php).
	if ( egnitech_one_is_dark_mode_enabled() ) {
		egnitech_one_select_setting(
			'egnitech_one_dark_mode_default',
			array(
				'system' => __( 'Same as their device', 'egnitech-one' ),
				'light'  => __( 'Light', 'egnitech-one' ),
				'dark'   => __( 'Dark', 'egnitech-one' ),
			),
			array(
				'title' => __( 'Mode for new visitors', 'egnitech-one' ),
				'help'  => __( 'What they see until they choose for themselves.', 'egnitech-one' ),
				'words' => __( 'dark mode default first system preference always light always dark', 'egnitech-one' ),
			)
		);
	}
	egnitech_one_card_end();

	egnitech_one_card_start( __( 'Fonts', 'egnitech-one' ) );
	egnitech_one_setting(
		array(
			'id'    => 'setting-fonts',
			'title' => __( 'Text and heading fonts', 'egnitech-one' ),
			'help'  => __( 'The same choice as in the Site Editor: change it in either place. More fonts can be added there.', 'egnitech-one' ),
			'words' => __( 'typography typeface letters text style heading font body font', 'egnitech-one' ),
			'wide'  => true,
		),
		'egnitech_one_render_font_pickers'
	);
	egnitech_one_select_setting(
		'egnitech_one_text_size',
		array(
			'small'   => __( 'Small', 'egnitech-one' ),
			'normal'  => __( 'Normal', 'egnitech-one' ),
			'large'   => __( 'Large', 'egnitech-one' ),
			'x-large' => __( 'Extra large', 'egnitech-one' ),
		),
		array(
			'title' => __( 'Text size', 'egnitech-one' ),
			'help'  => __( 'Makes all text on the site smaller or larger, headings and prices too. Sizes chosen in the Site Editor grow and shrink with it, but the Site Editor itself always shows Normal.', 'egnitech-one' ),
			'words' => __( 'font size bigger smaller letters typography zoom readable', 'egnitech-one' ),
		)
	);
	egnitech_one_type_setting(
		'line_height',
		array(
			'title' => __( 'Line height', 'egnitech-one' ),
			'help'  => __( 'The space between the lines of longer text. The same value as in the Site Editor. Headings, prices and buttons keep their own.', 'egnitech-one' ),
			'words' => __( 'line spacing leading typography readable', 'egnitech-one' ),
		)
	);
	egnitech_one_type_setting(
		'letter_spacing',
		array(
			'title' => __( 'Letter spacing', 'egnitech-one' ),
			'help'  => __( 'The space between letters. The same value as in the Site Editor. Headings and small labels keep their own.', 'egnitech-one' ),
			'words' => __( 'character spacing tracking kerning typography', 'egnitech-one' ),
		)
	);
	egnitech_one_select_setting(
		'egnitech_one_word_gap',
		array(
			'auto'   => __( 'Automatic: suits the font', 'egnitech-one' ),
			'normal' => __( 'Normal', 'egnitech-one' ),
			'wide'   => __( 'Slightly wide', 'egnitech-one' ),
			'wider'  => __( 'Wide', 'egnitech-one' ),
		),
		array(
			'title' => __( 'Gaps between words', 'egnitech-one' ),
			'help'  => __( 'Automatic makes them slightly wide for Plus Jakarta Sans, whose own are tight, and leaves the other fonts as they are.', 'egnitech-one' ),
			'words' => __( 'word spacing word gap space typography', 'egnitech-one' ),
		)
	);
	egnitech_one_card_end();
}

/**
 * The palette suggestions, filled in by assets/js/admin-palettes.js.
 */
function egnitech_one_render_palette_suggestions(): void {
	?>
	<p id="egnitech-palette-notice" class="egnitech-palette-notice" role="status" hidden></p>
	<div id="egnitech-palette-suggestions"></div>
	<?php /* No name attribute: this switch is read by the palette script only and must never be posted with the options form. */ ?>
	<label class="egnitech-palette-replace">
		<input type="checkbox" class="egnitech-switch" id="egnitech-palette-replace" />
		<?php esc_html_e( 'Also replace colours changed in the Site Editor', 'egnitech-one' ); ?>
	</label>
	<?php
}

/**
 * The colours the site uses now, and the way to change one.
 */
function egnitech_one_render_colours_in_use(): void {
	?>
	<div class="egnitech-swatches">
		<?php foreach ( (array) wp_get_global_settings( array( 'color', 'palette', 'theme' ) ) as $color ) : ?>
			<?php
			// Light and dark in one value: show both, split diagonally.
			$background = preg_match( '/light-dark\(\s*(#[0-9a-fA-F]+)\s*,\s*(#[0-9a-fA-F]+)\s*\)/', $color['color'], $pair )
				? "linear-gradient(135deg, {$pair[1]} 50%, {$pair[2]} 50%)"
				: $color['color'];
			?>
			<div class="egnitech-palette-swatch" data-slug="<?php echo esc_attr( $color['slug'] ); ?>">
				<span class="egnitech-palette-color" style="background: <?php echo esc_attr( $background ); ?>"></span>
				<span class="egnitech-palette-name"><?php echo esc_html( $color['name'] ); ?></span>
			</div>
		<?php endforeach; ?>
	</div>
	<a class="egnitech-btn" href="<?php echo esc_url( admin_url( 'site-editor.php?p=%2Fstyles&section=%2Fcolors' ) ); ?>"><?php esc_html_e( 'Change colours in the Site Editor', 'egnitech-one' ); ?></a>
	<?php
}

/**
 * Print a picker of the Fonts card, and what it showed. Saved by egnitech_one_save_type().
 *
 * @param string $use A key of egnitech_one_type_choices().
 */
function egnitech_one_type_picker( string $use ): void {
	$fonts   = egnitech_one_get_installed_fonts();
	$picked  = egnitech_one_picked_type( $use );
	$choices = egnitech_one_type_choices()[ $use ] + ( 'other' === $picked ? array( 'other' => __( 'Set in the Site Editor', 'egnitech-one' ) ) : array() );
	?>
	<select class="egnitech-input" id="egnitech-type-<?php echo esc_attr( $use ); ?>" name="egnitech_one_fonts[<?php echo esc_attr( $use ); ?>]">
		<?php foreach ( $choices as $value => $label ) : ?>
			<option value="<?php echo esc_attr( $value ); ?>"<?php echo egnitech_one_attributes( array( 'data-family' => $fonts[ $value ]['family'] ?? null, 'data-gap' => EGNITECH_ONE_FONT_WORD_GAPS[ $value ] ?? null ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?> <?php selected( $value, $picked ); ?>><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select>
	<input type="hidden" name="egnitech_one_fonts[<?php echo esc_attr( $use ); ?>_was]" value="<?php echo esc_attr( $picked ); ?>" />
	<?php
}

/**
 * Print a setting that holds one picker of the Fonts card.
 *
 * @param string               $use     A key of egnitech_one_type_choices().
 * @param array<string, mixed> $setting As for egnitech_one_setting(); id and for are filled in.
 */
function egnitech_one_type_setting( string $use, array $setting ): void {
	egnitech_one_setting(
		$setting + array( 'id' => egnitech_one_setting_id( $use ), 'for' => "egnitech-type-{$use}" ),
		static fn() => egnitech_one_type_picker( $use )
	);
}

/**
 * The pickers for the text and the heading font, each with a sample (assets/js/admin-options-fields.js
 * keeps it in step), and the way to more fonts.
 */
function egnitech_one_render_font_pickers(): void {
	$samples = array(
		'body'    => array( __( 'Text', 'egnitech-one' ), __( 'Made to be easy to read, on a phone and on a computer. Order today from ₹1,299 and pay when it arrives at your door.', 'egnitech-one' ) ),
		'heading' => array( __( 'Headings', 'egnitech-one' ), __( 'Made to be easy to read', 'egnitech-one' ) ),
	);
	?>
	<div class="egnitech-fonts">
		<?php foreach ( $samples as $use => list( $label, $sample ) ) : ?>
			<div class="egnitech-font">
				<label class="egnitech-font__use" for="egnitech-type-<?php echo esc_attr( $use ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php egnitech_one_type_picker( $use ); ?>
				<span class="egnitech-font__sample egnitech-font__sample--<?php echo esc_attr( $use ); ?>" style="font-family: <?php echo esc_attr( egnitech_one_fonts_in_use()[ $use ]['family'] ); ?>"><?php echo esc_html( $sample ); ?></span>
			</div>
		<?php endforeach; ?>
	</div>
	<a class="egnitech-btn" href="<?php echo esc_url( admin_url( 'site-editor.php?p=%2Fstyles&section=%2Ftypography' ) ); ?>"><?php esc_html_e( 'Add fonts in the Site Editor', 'egnitech-one' ); ?></a>
	<?php
}

/**
 * The name and CSS family of the site's heading and body fonts.
 *
 * @return array<string, array{name: string, family: string}>
 */
function egnitech_one_fonts_in_use(): array {
	$installed = egnitech_one_get_installed_fonts();
	$fonts     = array();
	foreach ( egnitech_one_get_font_assignments() as $use => $slug ) {
		$fonts[ $use ] = array(
			'name'   => $installed[ $slug ]['name'] ?? __( 'System default', 'egnitech-one' ),
			'family' => $installed[ $slug ]['family'] ?? 'inherit',
		);
	}
	return $fonts;
}

/**
 * Print the setting that picks a menu for the header or the footer (inc/menus.php).
 *
 * @param string               $option    The option it saves.
 * @param string               $automatic What happens when no menu is picked.
 * @param array<string, mixed> $setting   As for egnitech_one_setting(). Its help gets the way to the menus added.
 */
function egnitech_one_menu_setting( string $option, string $automatic, array $setting ): void {
	$choices = array( '0' => $automatic );
	foreach ( get_posts( array( 'post_type' => 'wp_navigation', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $menu ) {
		$choices[ $menu->ID ] = '' !== $menu->post_title ? $menu->post_title : __( '(no title)', 'egnitech-one' );
	}

	$setting['help'] .= ' ' . sprintf(
		/* translators: %s: address of the menus in the Site Editor. */
		__( 'Menus are made and edited under <a href="%s">Appearance > Editor > Navigation</a>.', 'egnitech-one' ),
		esc_url( admin_url( 'site-editor.php?p=/navigation' ) )
	);
	egnitech_one_select_setting( $option, $choices, $setting );
}

/**
 * Header & layout.
 */
function egnitech_one_render_header_section(): void {
	$widths = egnitech_one_get_layout_settings();
	// A header saved in the Site Editor is a copy that names its own menu (docs/built-systems/templates-and-patterns.md).
	$is_copy = 'custom' === ( get_block_template( get_stylesheet() . '//header', 'wp_template_part' )->source ?? '' );

	egnitech_one_card_start( __( 'Header', 'egnitech-one' ) );
	egnitech_one_menu_setting(
		EGNITECH_ONE_HEADER_MENU_OPTION,
		__( 'Automatic: the newest menu', 'egnitech-one' ),
		array(
			'title' => __( 'Header menu', 'egnitech-one' ),
			'help'  => $is_copy
				? __( 'Changes nothing at the moment: the header was saved in the Site Editor and keeps the menu chosen there.', 'egnitech-one' )
				: __( 'The menu at the top of every page. Automatic never takes the one you chose for the footer.', 'egnitech-one' ),
			'words' => __( 'main menu primary menu top menu navigation links menu location', 'egnitech-one' ),
		)
	);
	egnitech_one_switch_setting(
		'egnitech_one_sticky_header',
		array(
			'title' => __( 'Sticky header', 'egnitech-one' ),
			'help'  => __( 'Keeps the logo and menu in view while visitors scroll.', 'egnitech-one' ),
			'words' => __( 'fixed header fixed menu pinned scroll top bar navigation', 'egnitech-one' ),
		)
	);
	foreach ( array(
		'desktop' => array( __( 'Header spacing on computers', 'egnitech-one' ), __( 'Space above and below the header\'s contents, on screens wider than 768px. Normally 8.', 'egnitech-one' ) ),
		'mobile'  => array( __( 'Header spacing on phones', 'egnitech-one' ), __( 'The same, on screens narrower than 768px. Normally 4.', 'egnitech-one' ) ),
	) as $device => list( $title, $help ) ) {
		egnitech_one_sizes_setting(
			array(
				"egnitech_one_header_padding_{$device}_top"    => array( 'label' => __( 'Top', 'egnitech-one' ) ),
				"egnitech_one_header_padding_{$device}_bottom" => array( 'label' => __( 'Bottom', 'egnitech-one' ) ),
			),
			array(
				'id'    => "setting-header-padding-{$device}",
				'title' => $title,
				'help'  => $help,
				'words' => __( 'header padding header height header size desktop mobile', 'egnitech-one' ),
			)
		);
	}
	egnitech_one_card_end();

	egnitech_one_card_start( __( 'Layout', 'egnitech-one' ) );
	egnitech_one_sizes_setting(
		array(
			'egnitech_one_content_width' => array( 'label' => __( 'Text', 'egnitech-one' ), 'value' => $widths['contentSize'], 'min' => 320, 'max' => 2560, 'step' => 10 ),
			'egnitech_one_wide_width'    => array( 'label' => __( 'Wide', 'egnitech-one' ), 'value' => $widths['wideSize'], 'min' => 320, 'max' => 2560, 'step' => 10 ),
		),
		array(
			'id'    => 'setting-page-width',
			'title' => __( 'Page width', 'egnitech-one' ),
			'help'  => __( 'The widest that text, and blocks set to "wide", may get. The same two values as in the Site Editor.', 'egnitech-one' ),
			'words' => __( 'content width wide width container boxed full width layout site width', 'egnitech-one' ),
		)
	);
	egnitech_one_card_end();

	egnitech_one_card_start( __( 'Help for readers', 'egnitech-one' ) );
	egnitech_one_switch_setting(
		'egnitech_one_breadcrumbs',
		array(
			'title' => __( 'Breadcrumbs', 'egnitech-one' ),
			'help'  => __( 'Shows the way back to the home page at the top of posts and pages.', 'egnitech-one' ),
			'words' => __( 'path navigation trail home link', 'egnitech-one' ),
		)
	);
	egnitech_one_switch_setting(
		'egnitech_one_scroll_to_top',
		array(
			'title' => __( 'Scroll to top button', 'egnitech-one' ),
			'help'  => __( 'Appears once a visitor has scrolled down, and takes them back up.', 'egnitech-one' ),
			'words' => __( 'back to top arrow up button', 'egnitech-one' ),
		)
	);
	egnitech_one_switch_setting(
		'egnitech_one_reading_progress',
		array(
			'title' => __( 'Reading progress bar', 'egnitech-one' ),
			'help'  => __( 'A thin line at the top of the screen that fills up as the page is read.', 'egnitech-one' ),
			'words' => __( 'scroll indicator progress line', 'egnitech-one' ),
		)
	);
	egnitech_one_range_setting(
		'egnitech_one_reading_progress_height',
		1,
		10,
		'%d px',
		array(
			'title' => __( 'Progress bar thickness', 'egnitech-one' ),
			'words' => __( 'reading progress bar height size', 'egnitech-one' ),
			'needs' => array( 'egnitech_one_reading_progress' => array( 'yes' ) ),
		)
	);
	egnitech_one_card_end();
}

/**
 * Blog.
 */
function egnitech_one_render_blog_section(): void {
	egnitech_one_card_start( __( 'Lists of posts', 'egnitech-one' ) );
	egnitech_one_choice_setting(
		'egnitech_one_blog_layout',
		array(
			'list'   => array( 'label' => __( 'List', 'egnitech-one' ), 'drawing' => 'list' ),
			'grid-2' => array( 'label' => __( '2 columns', 'egnitech-one' ), 'drawing' => 'grid-2' ),
			'grid-3' => array( 'label' => __( '3 columns', 'egnitech-one' ), 'drawing' => 'grid-3' ),
		),
		array(
			'title' => __( 'Blog layout', 'egnitech-one' ),
			'help'  => __( 'How posts are arranged on the blog, category and tag pages.', 'egnitech-one' ),
			'words' => __( 'grid columns archive posts page style', 'egnitech-one' ),
		)
	);
	egnitech_one_choice_setting(
		'egnitech_one_sidebar_position',
		array(
			'none'  => array( 'label' => __( 'No sidebar', 'egnitech-one' ), 'drawing' => 'side-none' ),
			'left'  => array( 'label' => __( 'On the left', 'egnitech-one' ), 'drawing' => 'side-left' ),
			'right' => array( 'label' => __( 'On the right', 'egnitech-one' ), 'drawing' => 'side-right' ),
		),
		array(
			'title' => __( 'Sidebar', 'egnitech-one' ),
			'help'  => __( 'A side column beside lists of posts. It needs a widget area with something in it.', 'egnitech-one' ),
			'words' => __( 'sidebar position widgets side column', 'egnitech-one' ),
		)
	);
	egnitech_one_card_end();

	egnitech_one_card_start( __( 'Each post', 'egnitech-one' ) );
	egnitech_one_setting(
		array(
			'id'    => 'setting-post-details',
			'title' => __( 'Post details', 'egnitech-one' ),
			'help'  => __( 'Shown with each post, in lists and on its own page.', 'egnitech-one' ),
			'words' => __( 'post meta author date category categories tags writer hide show', 'egnitech-one' ),
		),
		static function (): void {
			$details = array(
				'egnitech_one_meta_author'     => __( 'Author', 'egnitech-one' ),
				'egnitech_one_meta_date'       => __( 'Date', 'egnitech-one' ),
				'egnitech_one_meta_categories' => __( 'Categories', 'egnitech-one' ),
				'egnitech_one_meta_tags'       => __( 'Tags', 'egnitech-one' ),
			);
			echo '<div class="egnitech-checks">';
			foreach ( $details as $option => $label ) {
				printf( '<label class="egnitech-check"><input type="checkbox" name="%1$s" value="yes" %2$s /> %3$s</label>', esc_attr( $option ), checked( 'yes', get_option( $option ), false ), esc_html( $label ) );
			}
			echo '</div>';
		}
	);
	egnitech_one_card_end();
}

/**
 * Footer & contact. The contact details and promises are in inc/store-details-admin.php.
 */
function egnitech_one_render_footer_section(): void {
	egnitech_one_render_store_details_cards();

	egnitech_one_card_start( __( 'Bottom line', 'egnitech-one' ) );
	foreach ( array(
		'egnitech_one_footer_copyright' => array(
			'title'       => __( 'Copyright text', 'egnitech-one' ),
			'help'        => sprintf(
				/* translators: %1$s is {year}, %2$s is {site_name} */
				esc_html__( 'HTML allowed. %1$s becomes the current year and %2$s the site\'s name. Leave empty for the text shown in grey.', 'egnitech-one' ),
				'<code>{year}</code>',
				'<code>{site_name}</code>'
			),
			'words'       => __( 'footer copyright all rights reserved year bottom', 'egnitech-one' ),
			'placeholder' => '© {year} {site_name} · All rights reserved',
		),
		'egnitech_one_footer_credits'   => array(
			'title'       => __( 'Credits text', 'egnitech-one' ),
			'help'        => esc_html__( 'The "Built by EgniTech" text. HTML allowed.', 'egnitech-one' ),
			'words'       => __( 'footer credits built by powered by egnitech remove', 'egnitech-one' ),
			'placeholder' => 'Built by <a href="https://egnitech.com" rel="nofollow">EgniTech</a>',
		),
	) as $option => $text ) {
		egnitech_one_setting(
			array(
				'id'    => egnitech_one_setting_id( $option ),
				'title' => $text['title'],
				'help'  => $text['help'],
				'words' => $text['words'],
				'for'   => $option,
				'wide'  => true,
			),
			static function () use ( $option, $text ): void {
				?>
				<textarea class="egnitech-input" id="<?php echo esc_attr( $option ); ?>" name="<?php echo esc_attr( $option ); ?>" rows="2" placeholder="<?php echo esc_attr( $text['placeholder'] ); ?>"><?php echo esc_textarea( (string) get_option( $option ) ); ?></textarea>
				<?php
			}
		);
	}
	egnitech_one_card_end();
}
