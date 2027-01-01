<?php
declare(strict_types=1);

/**
 * Enqueue scripts and styles for both frontend and admin.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue theme stylesheet.
 */
if ( ! function_exists( 'egnitech_one_enqueue_styles' ) ) {
	function egnitech_one_enqueue_styles(): void {
		// Always the parent's own stylesheet: get_theme_file_uri() would hand back a child theme's.
		wp_enqueue_style(
			'egnitech-one-style',
			get_parent_theme_file_uri( 'style.css' ),
			array(),
			egnitech_one_asset_version( get_parent_theme_file_path( 'style.css' ) )
		);

		// A child theme's style.css loads after it, so the child's rules win.
		if ( is_child_theme() ) {
			wp_enqueue_style(
				'egnitech-one-child-style',
				get_stylesheet_uri(),
				array( 'egnitech-one-style' ),
				egnitech_one_asset_version( get_stylesheet_directory() . '/style.css' )
			);
		}

		// Dynamic Header Padding Implementation
		$desktop_top = get_option( 'egnitech_one_header_padding_desktop_top', '8' );
		$desktop_bot = get_option( 'egnitech_one_header_padding_desktop_bottom', '8' );
		$mobile_top  = get_option( 'egnitech_one_header_padding_mobile_top', '4' );
		$mobile_bot  = get_option( 'egnitech_one_header_padding_mobile_bottom', '4' );

		$custom_css = sprintf(
			'.egnitech-site-header { padding-top: %1$dpx !important; padding-bottom: %2$dpx !important; } ' .
			'@media (min-width: 768px) { .egnitech-site-header { padding-top: %3$dpx !important; padding-bottom: %4$dpx !important; } }',
			absint( $mobile_top ),
			absint( $mobile_bot ),
			absint( $desktop_top ),
			absint( $desktop_bot )
		);

		// Dynamic Logo Widths
		$logo_desktop = get_option( 'egnitech_one_logo_width_desktop', '' );
		$logo_mobile  = get_option( 'egnitech_one_logo_width_mobile', '' );

		if ( ! empty( $logo_mobile ) ) {
			$custom_css .= sprintf(
				' .egnitech-header-logo-container .egnitech-light-logo img, .egnitech-header-logo-container .egnitech-dark-logo img { max-width: %1$dpx !important; width: %1$dpx !important; height: auto !important; }',
				absint( $logo_mobile )
			);
		}
		if ( ! empty( $logo_desktop ) ) {
			$custom_css .= sprintf(
				' @media (min-width: 768px) { .egnitech-header-logo-container .egnitech-light-logo img, .egnitech-header-logo-container .egnitech-dark-logo img { max-width: %1$dpx !important; width: %1$dpx !important; height: auto !important; } }',
				absint( $logo_desktop )
			);
		}

		// Text size. In per cent, so that a visitor's own browser setting still counts.
		$text_size = EGNITECH_ONE_TEXT_SIZES[ egnitech_one_get_option( 'egnitech_one_text_size', 'normal' ) ] ?? 100;
		if ( 100 !== $text_size ) {
			$custom_css .= " html { font-size: {$text_size}%; }";
		}

		// Gaps between words, which the Site Editor has no setting for.
		$word_gap = EGNITECH_ONE_WORD_GAPS[ egnitech_one_get_option( 'egnitech_one_word_gap', 'auto' ) ] ?? '';
		if ( '' === $word_gap ) {
			$font     = wp_get_global_styles( array( 'typography', 'fontFamily' ) );
			$font     = is_string( $font ) && preg_match( '/font-family(?:\||--)([a-z0-9-]+)/', $font, $match ) ? $match[1] : '';
			$word_gap = EGNITECH_ONE_FONT_WORD_GAPS[ $font ] ?? '0em';
		}
		if ( '0em' !== $word_gap ) {
			$custom_css .= " body { word-spacing: {$word_gap}; }";
		}

		wp_add_inline_style( 'egnitech-one-style', $custom_css );

		// The footer on every page, the shop on its own pages, the questions, the contact form and the homepage's parts on any page that holds them.
		$is_shop        = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
		$page           = $is_shop ? get_post( wc_get_page_id( 'shop' ) ) : ( is_singular() ? get_post() : null );
		$home_styles    = egnitech_one_shop_home_styles();
		$pattern_styles = array(
			'footer'         => true,
			'shop'           => $is_shop || $home_styles['shop-home-small-range'],
			'shop-questions' => $page && str_contains( $page->post_content, 'egnitech-questions' ),
			'contact'        => $page && ( is_page_template( 'contact-us' ) || str_contains( $page->post_content, '[egnitech_contact_' ) ),
		) + $home_styles;
		foreach ( array_keys( array_filter( $pattern_styles ) ) as $slug ) {
			$file = "patterns/$slug/style.css";
			wp_enqueue_style( "egnitech-one-$slug", get_theme_file_uri( $file ), array(), egnitech_one_asset_version( get_theme_file_path( $file ) ) );
		}
		if ( $home_styles['home-slider'] ) {
			$slider_js = 'patterns/home-slider/index.js';
			wp_enqueue_script(
				'egnitech-one-home-slider',
				get_theme_file_uri( $slider_js ),
				array(),
				egnitech_one_asset_version( get_theme_file_path( $slider_js ) ),
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
			wp_localize_script(
				'egnitech-one-home-slider',
				'egnitechSlider',
				array(
					'label'    => __( 'Highlights', 'egnitech-one' ),
					'carousel' => __( 'carousel', 'egnitech-one' ),
					'previous' => __( 'Previous slide', 'egnitech-one' ),
					'next'     => __( 'Next slide', 'egnitech-one' ),
					'pause'    => __( 'Stop the slides', 'egnitech-one' ),
					'play'     => __( 'Let the slides move', 'egnitech-one' ),
				)
			);
		}
		if ( $pattern_styles['contact'] ) {
			$contact_js = 'patterns/contact/index.js';
			wp_enqueue_script(
				'egnitech-one-contact',
				get_theme_file_uri( $contact_js ),
				array(),
				egnitech_one_asset_version( get_theme_file_path( $contact_js ) ),
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}

		// Enqueue WooCommerce product page custom style if on single product page.
		if ( function_exists( 'is_product' ) && is_product() ) {
			// Registered, with its address and version, in inc/theme-setup.php.
			wp_enqueue_style( 'egnitech-one-single-product-details' );
			foreach ( array( 'title', 'price' ) as $part ) {
				$size = EGNITECH_ONE_PRODUCT_SIZES[ egnitech_one_get_option( "egnitech_one_woocommerce_{$part}_size", 'normal' ) ] ?? 1;
				if ( 1 !== $size ) {
					wp_add_inline_style( 'egnitech-one-single-product-details', ".egnitech-product-info-column { --egnitech-{$part}-size: {$size}; }" );
				}
			}

			// Sticky Buy Now bar below 992px; the script builds it from the add-to-cart form.
			$sticky_buy_path = 'patterns/single-product-details/sticky-buy-now';
			wp_enqueue_style(
				'egnitech-one-sticky-buy-now',
				get_theme_file_uri( $sticky_buy_path . '.css' ),
				array(),
				egnitech_one_asset_version( get_theme_file_path( $sticky_buy_path . '.css' ) )
			);
			wp_enqueue_script(
				'egnitech-one-sticky-buy-now',
				get_theme_file_uri( $sticky_buy_path . '.js' ),
				array(),
				egnitech_one_asset_version( get_theme_file_path( $sticky_buy_path . '.js' ) ),
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);

			// Delivery estimate dates (inc/woocommerce-delivery-estimate.php). Its CSS is in style.css.
			$delivery_js_path = 'patterns/single-product-details/delivery-estimate.js';
			wp_enqueue_script(
				'egnitech-one-delivery-estimate',
				get_theme_file_uri( $delivery_js_path ),
				array(),
				egnitech_one_asset_version( get_theme_file_path( $delivery_js_path ) ),
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);

			// Reviews summary and the review form drawer (inc/woocommerce-reviews.php).
			if ( comments_open() ) {
				$reviews_path = 'patterns/single-product-details/reviews';
				wp_enqueue_style(
					'egnitech-one-reviews',
					get_theme_file_uri( $reviews_path . '.css' ),
					array(),
					egnitech_one_asset_version( get_theme_file_path( $reviews_path . '.css' ) )
				);
				wp_enqueue_script(
					'egnitech-one-reviews',
					get_theme_file_uri( $reviews_path . '.js' ),
					array(),
					egnitech_one_asset_version( get_theme_file_path( $reviews_path . '.js' ) ),
					array(
						'strategy'  => 'defer',
						'in_footer' => true,
					)
				);
			}

			// Featured reviews (inc/woocommerce-featured-reviews.php): the slider's style wherever one
			// shows, its script only when there is more than one review to slide through.
			$featured_reviews = egnitech_one_featured_reviews_to_show( (int) get_the_ID() );
			if ( $featured_reviews ) {
				$featured_path = 'patterns/single-product-details/featured-reviews';
				wp_enqueue_style(
					'egnitech-one-featured-reviews',
					get_theme_file_uri( $featured_path . '.css' ),
					array(),
					egnitech_one_asset_version( get_theme_file_path( $featured_path . '.css' ) )
				);
				if ( count( $featured_reviews ) > 1 ) {
					wp_enqueue_script(
						'egnitech-one-featured-reviews',
						get_theme_file_uri( $featured_path . '.js' ),
						array(),
						egnitech_one_asset_version( get_theme_file_path( $featured_path . '.js' ) ),
						array(
							'strategy'  => 'defer',
							'in_footer' => true,
						)
					);
				}
			}

			// Product stories (inc/woocommerce-product-stories-display.php): the circles' style and the
			// viewer's script with its Google Analytics events, only on a product with a story to
			// show. The YouTube and Instagram players' script only where one of those stories is
			// shown; it loads nothing from YouTube or Instagram until such a story opens.
			$shown_stories = egnitech_one_product_stories_to_show( (int) get_the_ID() );
			if ( $shown_stories ) {
				$stories_path = 'patterns/single-product-details/product-stories';
				$stories_deps = array( 'egnitech-one-product-stories-analytics' );
				wp_enqueue_style(
					'egnitech-one-product-stories',
					get_theme_file_uri( $stories_path . '.css' ),
					array(),
					egnitech_one_asset_version( get_theme_file_path( $stories_path . '.css' ) )
				);
				wp_enqueue_script(
					'egnitech-one-product-stories-analytics',
					get_theme_file_uri( $stories_path . '-analytics.js' ),
					array(),
					egnitech_one_asset_version( get_theme_file_path( $stories_path . '-analytics.js' ) ),
					array(
						'strategy'  => 'defer',
						'in_footer' => true,
					)
				);
				if ( array_filter( $shown_stories, static fn( array $story ): bool => 'media' !== $story['source'] ) ) {
					wp_enqueue_script(
						'egnitech-one-product-stories-embeds',
						get_theme_file_uri( $stories_path . '-embeds.js' ),
						array(),
						egnitech_one_asset_version( get_theme_file_path( $stories_path . '-embeds.js' ) ),
						array(
							'strategy'  => 'defer',
							'in_footer' => true,
						)
					);
					$stories_deps[] = 'egnitech-one-product-stories-embeds';
				}
				wp_enqueue_script(
					'egnitech-one-product-stories',
					get_theme_file_uri( $stories_path . '.js' ),
					$stories_deps,
					egnitech_one_asset_version( get_theme_file_path( $stories_path . '.js' ) ),
					array(
						'strategy'  => 'defer',
						'in_footer' => true,
					)
				);
			}

			// Enqueue bulk discount script if product has active discount tiers.
			$product_id = get_the_ID();
			$has_tiers  = false;
			if ( $product_id ) {
				for ( $i = 1; $i <= 3; $i++ ) {
					$qty = (int) get_post_meta( $product_id, "_bulk_discount_tier_{$i}_qty", true );
					$val = (float) get_post_meta( $product_id, "_bulk_discount_tier_{$i}_val", true );
					if ( $qty > 0 && $val > 0 ) {
						$has_tiers = true;
						break;
					}
				}
			}

			if ( $has_tiers ) {
				$bulk_js_path = 'patterns/single-product-details/bulk-discount.js';
				$bulk_js_ver  = egnitech_one_asset_version( get_theme_file_path( $bulk_js_path ) );
				wp_enqueue_script(
					'egnitech-one-bulk-discount',
					get_theme_file_uri( $bulk_js_path ),
					array( 'jquery' ),
					$bulk_js_ver,
					array(
						'strategy'  => 'defer',
						'in_footer' => true,
					)
				);
			}

			$gallery_layout = get_option( 'egnitech_one_woocommerce_gallery_layout', 'custom' );
			if ( 'custom' === $gallery_layout ) {
				// Registered, with its address and version, in inc/theme-setup.php.
				wp_enqueue_style( 'egnitech-one-product-gallery' );

				wp_enqueue_script(
					'egnitech-one-product-gallery',
					get_theme_file_uri( 'patterns/product-gallery/index.js' ),
					array(),
					egnitech_one_asset_version( get_theme_file_path( 'patterns/product-gallery/index.js' ) ),
					array(
						'strategy'  => 'defer',
						'in_footer' => true,
					)
				);
			} else {
				// Add inline script to trigger window resize on load to fix Flexslider layout in grid/sticky containers.
				wp_add_inline_script(
					'wc-single-product',
					'jQuery(window).on("load", function() { setTimeout(function() { jQuery(window).trigger("resize"); }, 100); });'
				);
			}
		}
	}
}
add_action( 'wp_enqueue_scripts', 'egnitech_one_enqueue_styles' );

/**
 * Text colour for anything drawn on the Accent colour (buttons, text selection): white or
 * black, whichever reads better (one of the two always reaches 4.5:1) on the accent in each mode. It is worked out from the palette
 * in use on every page, so it follows Theme Options palettes and Site Editor edits alike.
 * theme.json falls back to Base where this variable is missing.
 */
if ( ! function_exists( 'egnitech_one_enqueue_on_accent_color' ) ) {
	function egnitech_one_enqueue_on_accent_color(): void {
		$accent = '';
		foreach ( (array) wp_get_global_settings( array( 'color', 'palette', 'theme' ) ) as $entry ) {
			if ( 'accent' === ( $entry['slug'] ?? '' ) ) {
				$accent = (string) $entry['color'];
			}
		}

		if ( preg_match( '/^light-dark\(\s*(#[0-9a-f]{6})\s*,\s*(#[0-9a-f]{6})\s*\)$/i', $accent, $m ) ) {
			$modes = array( $m[1], $m[2] );
		} elseif ( preg_match( '/^#[0-9a-f]{6}$/i', $accent ) ) {
			$modes = array( $accent, $accent );
		} else {
			return; // A CSS variable or rgb() value can't be measured here; the Base fallback applies.
		}

		$on = array_map(
			static fn( string $bg ): string => egnitech_one_contrast_ratio( $bg, '#ffffff' ) >= egnitech_one_contrast_ratio( $bg, '#000000' ) ? '#ffffff' : '#000000',
			$modes
		);

		wp_register_style( 'egnitech-one-on-accent', false, array(), null );
		wp_enqueue_style( 'egnitech-one-on-accent' );
		wp_add_inline_style( 'egnitech-one-on-accent', sprintf( ':root{--egnitech-on-accent:light-dark(%s, %s);}', $on[0], $on[1] ) );
	}
}
// Front end and the block editor alike.
add_action( 'enqueue_block_assets', 'egnitech_one_enqueue_on_accent_color' );

/**
 * Prevent FOUC by instantly applying dark mode before body renders.
 */
if ( ! function_exists( 'egnitech_one_color_scheme_script' ) ) {
	function egnitech_one_color_scheme_script(): void {
		if ( ! egnitech_one_is_dark_mode_enabled() ) {
			?>
			<script>
				(function() {
					document.documentElement.style.colorScheme = 'light';
					document.documentElement.setAttribute('data-scheme', 'light');
				})();
			</script>
			<?php
			return;
		}

		$admin_default = get_option( 'egnitech_one_dark_mode_default', 'system' );
		?>
		<script>
			(function() {
				var STORAGE_KEY = 'egnitech-one-color-scheme';
				var saved = localStorage.getItem(STORAGE_KEY);
				var adminDefault = '<?php echo esc_js( (string) $admin_default ); ?>';
				var scheme;
				if (saved) {
					scheme = saved;
				} else if (adminDefault && adminDefault !== 'system') {
					scheme = adminDefault;
				} else {
					scheme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
				}
				document.documentElement.style.colorScheme = scheme;
				document.documentElement.setAttribute('data-scheme', scheme);
			})();
		</script>
		<?php
	}
}
add_action( 'wp_head', 'egnitech_one_color_scheme_script', 5 );

/**
 * Enqueue dark mode toggle script and styles.
 */
if ( ! function_exists( 'egnitech_one_enqueue_dark_mode' ) ) {
	function egnitech_one_enqueue_dark_mode(): void {
		if ( ! egnitech_one_is_dark_mode_enabled() ) {
			return;
		}

		wp_enqueue_style(
			'egnitech-one-dark-mode',
			get_theme_file_uri( 'assets/css/dark-mode-toggle.css' ),
			array(),
			egnitech_one_asset_version( get_theme_file_path( 'assets/css/dark-mode-toggle.css' ) )
		);

		wp_enqueue_script(
			'egnitech-one-dark-mode',
			get_theme_file_uri( 'assets/js/dark-mode-toggle.js' ),
			array(),
			egnitech_one_asset_version( get_theme_file_path( 'assets/js/dark-mode-toggle.js' ) ),
			array(
				'strategy' => 'defer',
				'in_footer' => true,
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'egnitech_one_enqueue_dark_mode' );

/**
 * Enqueue scroll-to-top button if enabled.
 */
if ( ! function_exists( 'egnitech_one_enqueue_scroll_to_top' ) ) {
	function egnitech_one_enqueue_scroll_to_top(): void {
		if ( 'yes' !== get_option( 'egnitech_one_scroll_to_top', 'yes' ) ) {
			return;
		}

		wp_enqueue_style(
			'egnitech-one-scroll-top',
			get_theme_file_uri( 'assets/css/scroll-to-top.css' ),
			array(),
			egnitech_one_asset_version( get_theme_file_path( 'assets/css/scroll-to-top.css' ) )
		);

		wp_enqueue_script(
			'egnitech-one-scroll-top',
			get_theme_file_uri( 'assets/js/scroll-to-top.js' ),
			array(),
			egnitech_one_asset_version( get_theme_file_path( 'assets/js/scroll-to-top.js' ) ),
			array(
				'strategy' => 'defer',
				'in_footer' => true,
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'egnitech_one_enqueue_scroll_to_top' );

/**
 * Enqueue admin assets for the Theme Options page only.
 *
 * @param string $hook The admin page hook.
 */
if ( ! function_exists( 'egnitech_one_admin_scripts' ) ) {
	function egnitech_one_admin_scripts( string $hook ): void {
		if ( EGNITECH_ONE_OPTIONS_HOOK !== $hook ) {
			return;
		}

		wp_enqueue_media();

		foreach ( array(
			'egnitech-one-admin'          => 'assets/css/admin-options.css',
			'egnitech-one-admin-search'   => 'assets/css/admin-options-search.css',
			'egnitech-one-admin-fields'   => 'assets/css/admin-options-fields.css',
			'egnitech-one-admin-overview' => 'assets/css/admin-options-overview.css',
			'egnitech-one-admin-features' => 'assets/css/admin-options-features.css',
			'egnitech-one-admin-platform' => 'assets/css/admin-options-platforms.css',
			'egnitech-one-admin-emails'   => 'assets/css/admin-options-emails.css',
		) as $handle => $file ) {
			wp_enqueue_style( $handle, get_theme_file_uri( $file ), array(), egnitech_one_asset_version( get_theme_file_path( $file ) ) );
		}

		// The product page's stylesheet draws the Trust Badges style previews (inc/theme-setup.php).
		if ( class_exists( 'WooCommerce' ) ) {
			wp_enqueue_style( 'egnitech-one-single-product-details' );
		}

		// In this order: the fields script tidies the snippets' field before the page script notes what is saved.
		foreach ( array(
			'egnitech-one-admin-fields'  => 'assets/js/admin-options-fields.js',
			'egnitech-one-admin'         => 'assets/js/admin-options.js',
			'egnitech-one-admin-search'  => 'assets/js/admin-options-search.js',
			'egnitech-one-admin-favicon' => 'assets/js/admin-favicon.js',
		) as $handle => $file ) {
			wp_enqueue_script( $handle, get_theme_file_uri( $file ), array(), egnitech_one_asset_version( get_theme_file_path( $file ) ), true );
		}

		wp_localize_script( 'egnitech-one-admin-fields', 'egnitechAdmin', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'i18n'    => array(
				'selectLogo'     => __( 'Choose a logo', 'egnitech-one' ),
				'selectDarkLogo' => __( 'Choose a logo for dark backgrounds', 'egnitech-one' ),
				'footerLogo'     => __( 'Choose a footer logo', 'egnitech-one' ),
				'useLogo'        => __( 'Use this logo', 'egnitech-one' ),
				'newSnippet'     => __( 'New snippet', 'egnitech-one' ),
				'deleteSnippet'  => __( 'Delete this snippet? It stays on the site until you save.', 'egnitech-one' ),
				/* translators: %s: what was typed. */
				'wrongEmail'     => __( '"%s" is not a complete email address. Write it like name@example.com.', 'egnitech-one' ),
				/* translators: %s: email address. */
				'knownEmail'     => __( '%s is already on the list.', 'egnitech-one' ),
				/* translators: %s: email address. */
				'removeEmail'    => __( 'Remove %s', 'egnitech-one' ),
				'working'        => __( 'Working…', 'egnitech-one' ),
				'failed'         => __( 'That did not work. Check your connection and try again.', 'egnitech-one' ),
				'unsaved'        => __( 'Unsaved changes', 'egnitech-one' ),
				'saving'         => __( 'Saving…', 'egnitech-one' ),
				'saved'          => __( 'Saved', 'egnitech-one' ),
				'discard'        => __( 'Discard all changes you have not saved?', 'egnitech-one' ),
				/* translators: 1: the setting that decides, 2: the setting that is hidden. */
				'needs'          => __( 'Change "%1$s" first to use "%2$s".', 'egnitech-one' ),
				'recent'         => __( 'Opened recently', 'egnitech-one' ),
				'suggested'      => __( 'Often looked for', 'egnitech-one' ),
				/* translators: %s: what was typed in the search field. */
				'noResults'      => __( 'Nothing found for "%s"', 'egnitech-one' ),
				'oneResult'      => __( '1 setting found', 'egnitech-one' ),
				/* translators: %d: number of settings. */
				'results'        => __( '%d settings found', 'egnitech-one' ),
				'on'             => __( 'On', 'egnitech-one' ),
				'off'            => __( 'Off', 'egnitech-one' ),
				'set'            => __( 'Set', 'egnitech-one' ),
				'notSet'         => __( 'Not set', 'egnitech-one' ),
				/* translators: Words left out of a search, separated by spaces. People type "how to change the logo". */
				'smallWords'     => __( 'a an the to of in on for my i is are and or with how what where do does can want change set setting settings option options edit turn make', 'egnitech-one' ),
			),
		) );
	}
}
add_action( 'admin_enqueue_scripts', 'egnitech_one_admin_scripts' );

/**
 * Enqueue the trust badge icon picker's assets on the product edit screen only.
 *
 * @param string $hook The admin page hook.
 */
if ( ! function_exists( 'egnitech_one_trust_badges_admin_assets' ) ) {
	function egnitech_one_trust_badges_admin_assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'product' !== get_current_screen()?->post_type ) {
			return;
		}

		wp_enqueue_style(
			'egnitech-one-admin-trust-badges',
			get_theme_file_uri( 'assets/css/admin-trust-badges.css' ),
			// The product page's stylesheet draws the style picker's preview pills (inc/theme-setup.php).
			array( 'egnitech-one-single-product-details' ),
			egnitech_one_asset_version( get_theme_file_path( 'assets/css/admin-trust-badges.css' ) )
		);

		wp_enqueue_script(
			'egnitech-one-admin-trust-badges',
			get_theme_file_uri( 'assets/js/admin-trust-badges.js' ),
			array( 'wp-a11y' ),
			egnitech_one_asset_version( get_theme_file_path( 'assets/js/admin-trust-badges.js' ) ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
}
add_action( 'admin_enqueue_scripts', 'egnitech_one_trust_badges_admin_assets' );

/**
 * Enqueue the Featured Reviews rows' assets on the product edit screen and on Theme Options,
 * where the site-wide reviews are edited (only while WooCommerce is active).
 *
 * @param string $hook The admin page hook.
 */
if ( ! function_exists( 'egnitech_one_featured_reviews_admin_assets' ) ) {
	function egnitech_one_featured_reviews_admin_assets( string $hook ): void {
		$is_product = in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'product' === get_current_screen()?->post_type;
		if ( ! class_exists( 'WooCommerce' ) || ( ! $is_product && EGNITECH_ONE_OPTIONS_HOOK !== $hook ) ) {
			return;
		}

		// The photo picker. Theme Options already loads it; a second call does nothing.
		wp_enqueue_media();

		wp_enqueue_style(
			'egnitech-one-admin-featured-reviews',
			get_theme_file_uri( 'assets/css/admin-featured-reviews.css' ),
			array(),
			egnitech_one_asset_version( get_theme_file_path( 'assets/css/admin-featured-reviews.css' ) )
		);

		wp_enqueue_script(
			'egnitech-one-admin-featured-reviews',
			get_theme_file_uri( 'assets/js/admin-featured-reviews.js' ),
			array( 'wp-a11y' ),
			egnitech_one_asset_version( get_theme_file_path( 'assets/js/admin-featured-reviews.js' ) ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
}
add_action( 'admin_enqueue_scripts', 'egnitech_one_featured_reviews_admin_assets' );

/**
 * Enqueue the story rows' assets on the product edit screen (Product Stories box) and on Theme
 * Options (site-wide stories). Its rows reuse the Featured Reviews rows' switch and buttons, so
 * that stylesheet, loaded on the same screens, comes first.
 *
 * @param string $hook The admin page hook.
 */
if ( ! function_exists( 'egnitech_one_product_stories_admin_assets' ) ) {
	function egnitech_one_product_stories_admin_assets( string $hook ): void {
		$is_product = in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'product' === get_current_screen()?->post_type;
		if ( ! class_exists( 'WooCommerce' ) || ( ! $is_product && EGNITECH_ONE_OPTIONS_HOOK !== $hook ) ) {
			return;
		}

		// The story and cover picker. A second call does nothing.
		wp_enqueue_media();

		wp_enqueue_style(
			'egnitech-one-admin-product-stories',
			get_theme_file_uri( 'assets/css/admin-product-stories.css' ),
			array( 'egnitech-one-admin-featured-reviews' ),
			egnitech_one_asset_version( get_theme_file_path( 'assets/css/admin-product-stories.css' ) )
		);

		// wp-api-fetch uploads the cover made from a video.
		wp_enqueue_script(
			'egnitech-one-admin-product-stories',
			get_theme_file_uri( 'assets/js/admin-product-stories.js' ),
			array( 'wp-a11y', 'wp-api-fetch' ),
			egnitech_one_asset_version( get_theme_file_path( 'assets/js/admin-product-stories.js' ) ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
}
add_action( 'admin_enqueue_scripts', 'egnitech_one_product_stories_admin_assets' );

/**
 * Enqueue reading progress bar if enabled.
 */
if ( ! function_exists( 'egnitech_one_enqueue_reading_progress' ) ) {
	function egnitech_one_enqueue_reading_progress(): void {
		if ( 'yes' !== get_option( 'egnitech_one_reading_progress', 'yes' ) ) {
			return;
		}

		wp_enqueue_style(
			'egnitech-one-reading-progress',
			get_theme_file_uri( 'assets/css/reading-progress.css' ),
			array(),
			egnitech_one_asset_version( get_theme_file_path( 'assets/css/reading-progress.css' ) )
		);

		// Dynamic Reading Progress Height Implementation
		$height     = get_option( 'egnitech_one_reading_progress_height', 2 );
		$custom_css = '.egnitech-progress-bar { height: ' . absint( $height ) . 'px !important; }';
		wp_add_inline_style( 'egnitech-one-reading-progress', $custom_css );

		wp_enqueue_script(
			'egnitech-one-reading-progress',
			get_theme_file_uri( 'assets/js/reading-progress.js' ),
			array(),
			egnitech_one_asset_version( get_theme_file_path( 'assets/js/reading-progress.js' ) ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'egnitech_one_enqueue_reading_progress' );
