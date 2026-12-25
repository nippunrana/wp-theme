<?php
declare(strict_types=1);

/**
 * Theme Options Page and Settings
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper to generate shared accordion structure
 *
 * @param array $args The arguments array.
 * @return string The generated card HTML.
 */
function egnitech_one_render_admin_card_item( array $args = array() ): string {
    $item_class = 'egnitech-script-item ' . ( isset( $args['class'] ) ? $args['class'] : '' );
    if ( ! empty( $args['is_inactive'] ) ) $item_class .= ' is-inactive';
    if ( ! empty( $args['is_expanded'] ) ) $item_class .= ' is-expanded';

    $display_content = ! empty( $args['is_expanded'] ) ? 'block' : 'none';
    $data_attr = isset( $args['data_id'] ) ? 'data-id="' . esc_attr( $args['data_id'] ) . '"' : '';
    $delete_title = isset( $args['delete_title'] ) ? $args['delete_title'] : __( 'Delete Item', 'egnitech-one' );

    ob_start();
    ?>
    <div class="<?php echo esc_attr( trim( $item_class ) ); ?>" <?php echo $data_attr; ?>>
        <div class="egnitech-script-header">
            <div class="egnitech-script-title">
                <span class="dashicons dashicons-arrow-right-alt2 egnitech-script-toggle-icon"></span>
                <span class="egnitech-script-name"><?php echo esc_html( $args['title'] ); ?></span>
                <?php if ( ! empty( $args['highlights'] ) ) : ?>
                    <div class="egnitech-script-highlights">
                        <?php echo $args['highlights']; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="egnitech-script-actions">
                <?php if ( ! empty( $args['actions'] ) ) echo $args['actions']; ?>
                <button type="button" class="egnitech-btn-icon egnitech-script-delete" title="<?php echo esc_attr( $delete_title ); ?>">
                    <span class="dashicons dashicons-trash"></span>
                </button>
            </div>
        </div>
        <div class="egnitech-script-content" style="display: <?php echo esc_attr( $display_content ); ?>;">
            <?php if ( ! empty( $args['content'] ) ) echo $args['content']; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

// Function to generate script item HTML
function egnitech_one_generate_script_item_html( string|int $id, string $name, string $location = 'header', string $load_type = 'normal', string $code = '', bool $is_active = true, bool $is_expanded = false ): string {
    $current_location_label = 'header' === $location ? __( 'Header', 'egnitech-one' ) : __( 'Footer', 'egnitech-one' );
    
    $current_load_type_label = __( 'Normal', 'egnitech-one' );
    if ( 'after_dom' === $load_type ) {
        $current_load_type_label = __( 'After DOM', 'egnitech-one' );
    } elseif ( 'delayed_3s' === $load_type ) {
        $current_load_type_label = __( 'Delayed', 'egnitech-one' );
    }

    $disclaimer_display = 'delayed_3s' === $load_type ? 'block' : 'none';

    // Render using shared helper
    $highlights = '<span class="egnitech-highlight-badge highlight-location">' . esc_html( $current_location_label ) . '</span>' .
                  '<span class="egnitech-highlight-badge highlight-load">' . esc_html( $current_load_type_label ) . '</span>';
    
    $actions = '<label class="egnitech-switch egnitech-script-status">' .
               '<input type="checkbox"' . checked( $is_active, true, false ) . ' />' .
               '<span class="egnitech-slider"></span>' .
               '</label>';

    ob_start();
    ?>
    <div class="egnitech-option-row">
        <div class="egnitech-option-info">
            <label><?php esc_html_e( 'Script Name', 'egnitech-one' ); ?></label>
        </div>
        <div class="egnitech-option-control">
            <input type="text" class="egnitech-input script-name-input" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php esc_attr_e( 'e.g., Google Analytics', 'egnitech-one' ); ?>" />
        </div>
    </div>
    <div class="egnitech-option-row">
        <div class="egnitech-option-info">
            <label><?php esc_html_e( 'Placement (Where to insert)', 'egnitech-one' ); ?></label>
            <p class="description"><?php esc_html_e( 'Choose where this code should be injected into your site\'s HTML.', 'egnitech-one' ); ?></p>
        </div>
        <div class="egnitech-option-control">
            <div class="egnitech-radio-group">
                <label class="egnitech-radio-label">
                    <input type="radio" name="location_<?php echo esc_attr( $id ); ?>" value="header"<?php checked( 'header', $location ); ?> />
                    <span class="egnitech-radio-btn">
                        <?php esc_html_e( 'Header (<head>)', 'egnitech-one' ); ?>
                        <span class="egnitech-tooltip-wrap">
                            <span class="dashicons dashicons-info-outline"></span>
                            <span class="egnitech-tooltip-content"><?php esc_html_e( 'Best for Analytics (GA4), Search Console, and meta-tag verifications.', 'egnitech-one' ); ?></span>
                        </span>
                    </span>
                </label>
                <label class="egnitech-radio-label">
                    <input type="radio" name="location_<?php echo esc_attr( $id ); ?>" value="footer"<?php checked( 'footer', $location ); ?> />
                    <span class="egnitech-radio-btn">
                        <?php esc_html_e( 'Footer (before </body>)', 'egnitech-one' ); ?>
                        <span class="egnitech-tooltip-wrap">
                            <span class="dashicons dashicons-info-outline"></span>
                            <span class="egnitech-tooltip-content"><?php esc_html_e( 'Best for live chats, non-critical tracking, and heavy scripts that shouldn\'t delay page load.', 'egnitech-one' ); ?></span>
                        </span>
                    </span>
                </label>
            </div>
        </div>
    </div>
    <div class="egnitech-option-row">
        <div class="egnitech-option-info">
            <label><?php esc_html_e( 'Load Type', 'egnitech-one' ); ?></label>
        </div>
        <div class="egnitech-option-control">
            <div class="egnitech-radio-group">
                <label class="egnitech-radio-label">
                    <input type="radio" name="load_<?php echo esc_attr( $id ); ?>" value="normal"<?php checked( 'normal', $load_type ); ?> />
                    <span class="egnitech-radio-btn egnitech-radio-btn-pill">
                        <?php esc_html_e( 'Normal', 'egnitech-one' ); ?>
                        <span class="egnitech-tooltip-wrap">
                            <span class="dashicons dashicons-info-outline"></span>
                            <span class="egnitech-tooltip-content"><?php esc_html_e( 'Code loads along/first with our website code. Can slow down your website and lower your Google Web Vitals score.', 'egnitech-one' ); ?></span>
                        </span>
                    </span>
                </label>
                <label class="egnitech-radio-label">
                    <input type="radio" name="load_<?php echo esc_attr( $id ); ?>" value="after_dom"<?php checked( 'after_dom', $load_type ); ?> />
                    <span class="egnitech-radio-btn egnitech-radio-btn-pill">
                        <?php esc_html_e( 'After DOM', 'egnitech-one' ); ?>
                        <span class="egnitech-tooltip-wrap">
                            <span class="dashicons dashicons-info-outline"></span>
                            <span class="egnitech-tooltip-content"><?php esc_html_e( 'Loads after your website content. Better for keeping your site fast and maintaining a good Web Vitals score.', 'egnitech-one' ); ?></span>
                        </span>
                    </span>
                </label>
                <label class="egnitech-radio-label">
                    <input type="radio" name="load_<?php echo esc_attr( $id ); ?>" value="delayed_3s"<?php checked( 'delayed_3s', $load_type ); ?> />
                    <span class="egnitech-radio-btn egnitech-radio-btn-pill">
                        <?php esc_html_e( 'Delayed (3s)', 'egnitech-one' ); ?>
                        <span class="egnitech-tooltip-wrap">
                            <span class="dashicons dashicons-info-outline"></span>
                            <span class="egnitech-tooltip-content"><?php esc_html_e( 'Loads after a 3-second delay. Best choice for top page speed and a perfect Google Web Vitals score.', 'egnitech-one' ); ?></span>
                        </span>
                    </span>
                </label>
            </div>
        </div>
    </div>
    <div class="egnitech-option-row egnitech-option-row-vertical">
        <div class="egnitech-option-info">
            <label><?php esc_html_e( 'Code', 'egnitech-one' ); ?></label>
        </div>
        <div class="egnitech-option-control">
            <textarea class="egnitech-code-field" rows="6" placeholder="<!-- <?php esc_attr_e( 'Your custom script here', 'egnitech-one' ); ?> -->"><?php echo esc_textarea( $code ); ?></textarea>
            <p class="description egnitech-delayed-disclaimer" style="display: <?php echo esc_attr( $disclaimer_display ); ?>; color: #d63638; margin-top: 8px;">
                <?php esc_html_e( 'Note: Loading revenue-generating scripts (like Google AdSense) or strict tracking pixels with a delay may violate their terms of service or result in lost data. Please check their documentation before using this option.', 'egnitech-one' ); ?>
            </p>
        </div>
    </div>
    <?php
    $content = ob_get_clean();

    return egnitech_one_render_admin_card_item( array(
        'title'        => $name,
        'is_inactive'  => ! $is_active,
        'is_expanded'  => $is_expanded,
        'highlights'   => $highlights,
        'actions'      => $actions,
        'content'      => $content,
        'delete_title' => __( 'Delete Script', 'egnitech-one' )
    ) );
}

/**
 * Register the Theme Options page under Appearance.
 */
function egnitech_one_add_theme_page(): void {
add_theme_page(
__( 'Theme Options', 'egnitech-one' ),
__( 'Theme Options', 'egnitech-one' ),
'manage_options',
'egnitech-one-options',
'egnitech_one_options_page_html'
);
}
add_action( 'admin_menu', 'egnitech_one_add_theme_page' );

/**
 * Register all theme option settings.
 */
function egnitech_one_register_settings(): void {

/* ----- Header ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_sticky_header', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_header_padding_desktop_top', [
'type'              => 'number',
'default'           => 8,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_header_padding_desktop_bottom', [
'type'              => 'number',
'default'           => 8,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_header_padding_mobile_top', [
'type'              => 'number',
'default'           => 4,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_header_padding_mobile_bottom', [
'type'              => 'number',
'default'           => 4,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_dark_logo_url', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'esc_url_raw',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_light_logo_id', [
'type'              => 'integer',
'default'           => 0,
'sanitize_callback' => 'egnitech_one_sanitize_light_logo',
] );

// The favicon is WordPress's own Site Icon (Settings > General), so there is one value and no copy of it. This form may
// save it too. It is not registered again here: that can hide it from the Site Editor.
add_filter( 'allowed_options', fn( array $allowed ): array => add_allowed_options( [ 'egnitech_one_options' => [ 'site_icon' ] ], $allowed ) );

/* ----- General ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_scroll_to_top', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_content_width', [
'type'              => 'number',
'default'           => 900,
'sanitize_callback' => 'egnitech_one_sanitize_content_width',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_wide_width', [
'type'              => 'number',
'default'           => 1280,
'sanitize_callback' => 'egnitech_one_sanitize_wide_width',
] );

/* ----- Footer ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_footer_copyright', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'wp_kses_post',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_footer_credits', [
'type'              => 'string',
'default'           => 'Built by <a href="https://egnitech.com" rel="nofollow">EgniTech</a>',
'sanitize_callback' => 'wp_kses_post',
] );

// Store details: sanitizer in inc/store-details.php, the cards in inc/store-details-admin.php.
register_setting( 'egnitech_one_options', EGNITECH_ONE_STORE_DETAILS_OPTION, [
'type'              => 'array',
'default'           => [],
'sanitize_callback' => 'egnitech_one_sanitize_store_details',
] );


/* ----- Blog ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_blog_layout', [
'type'              => 'string',
'default'           => 'list',
'sanitize_callback' => 'egnitech_one_sanitize_blog_layout',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_sidebar_position', [
'type'              => 'string',
'default'           => 'none',
'sanitize_callback' => 'egnitech_one_sanitize_sidebar_position',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_meta_author', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_meta_date', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_meta_categories', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_meta_tags', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

/* ----- Header: Logo Width ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_logo_width_desktop', [
'type'              => 'number',
'default'           => 0,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_logo_width_mobile', [
'type'              => 'number',
'default'           => 0,
'sanitize_callback' => 'absint',
] );

/* ----- General: Phase 3 ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_dark_mode_enabled', [
'type'              => 'string',
'default'           => 'no',
'sanitize_callback' => 'sanitize_text_field',
] );

// Registered only while dark mode is on, which is also when its field is printed (see the WooCommerce note below).
if ( egnitech_one_is_dark_mode_enabled() ) {
register_setting( 'egnitech_one_options', 'egnitech_one_dark_mode_default', [
'type'              => 'string',
'default'           => 'system',
'sanitize_callback' => 'egnitech_one_sanitize_dark_mode_default',
] );
}

register_setting( 'egnitech_one_options', 'egnitech_one_reading_progress', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_reading_progress_height', [
'type'              => 'number',
'default'           => 2,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_breadcrumbs', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'sanitize_text_field',
] );

// Readers in inc/webp-uploads.php, the card in inc/webp-uploads-admin.php.
register_setting( 'egnitech_one_options', 'egnitech_one_webp_uploads', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_image_engine', [
'type'              => 'string',
'default'           => 'auto',
'sanitize_callback' => 'egnitech_one_sanitize_image_engine',
] );

/* ----- Advanced ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_custom_scripts', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'egnitech_one_sanitize_scripts',
] );
// Sanitizer and front-end reader in inc/google-analytics.php.
register_setting( 'egnitech_one_options', 'egnitech_one_ga4_measurement_id', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'egnitech_one_sanitize_ga4_measurement_id',
] );
// The Google tag picker, Tag Manager ID and load types; sanitizers also in inc/google-analytics.php.
register_setting( 'egnitech_one_options', 'egnitech_one_google_tags', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'egnitech_one_sanitize_google_tags_choice',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_ga4_load_type', [
'type'              => 'string',
'default'           => 'normal',
'sanitize_callback' => 'egnitech_one_sanitize_google_tag_load_type',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_gtm_container_id', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'egnitech_one_sanitize_gtm_container_id',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_gtm_load_type', [
'type'              => 'string',
'default'           => 'normal',
'sanitize_callback' => 'egnitech_one_sanitize_google_tag_load_type',
] );

/* ----- Integrations ----- */
register_setting(
	'egnitech_one_options',
	'egnitech_one_turnstile_enabled',
	array(
		'type'              => 'string',
		'default'           => 'no',
		'sanitize_callback' => 'sanitize_text_field',
	)
);

register_setting(
	'egnitech_one_options',
	'egnitech_one_turnstile_site_key',
	array(
		'type'              => 'string',
		'default'           => '',
		'sanitize_callback' => 'sanitize_text_field',
	)
);

register_setting(
	'egnitech_one_options',
	'egnitech_one_turnstile_secret_key',
	array(
		'type'              => 'string',
		'default'           => '',
		'sanitize_callback' => static fn( mixed $input ): string => egnitech_one_sanitize_secret( $input, 'egnitech_one_turnstile_secret_key' ),
	)
);

/* ----- SMTP Settings ----- */
register_setting( 'egnitech_one_options', 'egnitech_one_smtp_enabled', [
'type'              => 'string',
'default'           => 'no',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_host', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_port', [
'type'              => 'number',
'default'           => 587,
'sanitize_callback' => 'absint',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_encryption', [
'type'              => 'string',
'default'           => 'tls',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_auth', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_username', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_password', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => static fn( mixed $input ): string => egnitech_one_sanitize_secret( $input, 'egnitech_one_smtp_password' ),
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_from_email', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'sanitize_email',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_smtp_from_name', [
'type'              => 'string',
'default'           => get_bloginfo( 'name' ),
'sanitize_callback' => 'sanitize_text_field',
] );

/* ----- WooCommerce ----- */
// Registered only while WooCommerce is active, which is also when their tab is printed:
// options.php blanks every registered setting whose field the form did not send.
if ( class_exists( 'WooCommerce' ) ) {
register_setting( 'egnitech_one_options', EGNITECH_ONE_SHOP_HEADING_OPTION, [
	'type'              => 'string',
	'default'           => '',
	'sanitize_callback' => 'egnitech_one_sanitize_shop_heading',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_gallery_zoom', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_gallery_lightbox', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_gallery_lightbox_icon', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_gallery_layout', [
'type'              => 'string',
'default'           => 'custom',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_gallery_thumbnail_style', [
'type'              => 'string',
'default'           => 'bottom-carousel',
'sanitize_callback' => 'sanitize_text_field',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_add_to_cart_button', [
'type'              => 'string',
'default'           => 'yes',
'sanitize_callback' => 'sanitize_text_field',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_buy_now', [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'sanitize_text_field',
] );
register_setting( 'egnitech_one_options', 'egnitech_one_woocommerce_buy_now_behaviour', [
'type'              => 'string',
'default'           => 'checkout',
'sanitize_callback' => 'egnitech_one_sanitize_buy_now_behaviour',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_TRUST_BADGE_STYLE_OPTION, [
'type'              => 'string',
'default'           => EGNITECH_ONE_TRUST_BADGE_STYLE,
'sanitize_callback' => 'egnitech_one_sanitize_trust_badge_style',
] );
// Featured reviews: sanitizers and defaults in inc/woocommerce-featured-reviews.php, the card in
// inc/woocommerce-featured-reviews-admin.php.
register_setting( 'egnitech_one_options', EGNITECH_ONE_FEATURED_REVIEWS_HEADING_OPTION, [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews_heading',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP_OPTION, [
'type'              => 'string',
'default'           => EGNITECH_ONE_FEATURED_REVIEWS_DESKTOP,
'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews_desktop',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_FEATURED_REVIEWS_MOBILE_OPTION, [
'type'              => 'string',
'default'           => EGNITECH_ONE_FEATURED_REVIEWS_MOBILE,
'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews_mobile',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_FEATURED_REVIEWS_AUTOSLIDE_OPTION, [
'type'              => 'string',
'default'           => '',
'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews_autoslide',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_FEATURED_REVIEWS_INTERVAL_OPTION, [
'type'              => 'integer',
'default'           => EGNITECH_ONE_FEATURED_REVIEWS_INTERVAL,
'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews_interval',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_FEATURED_REVIEWS_OPTION, [
'type'              => 'array',
'default'           => [],
'sanitize_callback' => 'egnitech_one_sanitize_featured_reviews',
] );
// Product stories: sanitizer and default in inc/woocommerce-product-stories.php, the card in
// inc/woocommerce-product-stories-admin.php.
register_setting( 'egnitech_one_options', EGNITECH_ONE_PRODUCT_STORIES_DESKTOP_OPTION, [
'type'              => 'string',
'default'           => EGNITECH_ONE_PRODUCT_STORIES_PLACEMENT,
'sanitize_callback' => 'egnitech_one_sanitize_site_product_story_placement',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_PRODUCT_STORIES_MOBILE_OPTION, [
'type'              => 'string',
'default'           => EGNITECH_ONE_PRODUCT_STORIES_PLACEMENT,
'sanitize_callback' => 'egnitech_one_sanitize_site_product_story_placement',
] );
register_setting( 'egnitech_one_options', EGNITECH_ONE_PRODUCT_STORIES_OPTION, [
'type'              => 'array',
'default'           => [],
'sanitize_callback' => 'egnitech_one_sanitize_site_product_stories',
] );
}

/* ----- FastCGI Cache ----- */
// Registered only on nginx, which is also when their tab is printed.
if ( egnitech_one_is_nginx() ) {
register_setting( 'egnitech_one_options', 'egnitech_one_fastcgi_cache_enabled', [
'type'              => 'string',
'default'           => 'no',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_fastcgi_purge_method', [
'type'              => 'string',
'default'           => 'filesystem',
'sanitize_callback' => 'sanitize_text_field',
] );

register_setting( 'egnitech_one_options', 'egnitech_one_fastcgi_cache_path', [
'type'              => 'string',
'default'           => egnitech_one_get_default_cache_directory(),
'sanitize_callback' => 'sanitize_text_field',
] );
}

}
add_action( 'admin_init', 'egnitech_one_register_settings' );

/* ----- Sanitize callbacks ----- */

/**
 * Sanitize scripts — only users with the unfiltered_html capability may change them.
 * Anyone else keeps what is saved: the form rewrites every setting on each save, so an
 * empty string here would delete every snippet whenever such a user saved any tab.
 */
function egnitech_one_sanitize_scripts( mixed $input ): string {
	if ( ! current_user_can( 'unfiltered_html' ) ) {
		return (string) get_option( 'egnitech_one_custom_scripts', '' );
	}
	return is_string( $input ) ? $input : '';
}

/**
 * Sanitize a stored secret (SMTP password, Turnstile secret key).
 * The form never prints the saved value, so an empty field means "keep what is saved".
 * A new value keeps every character typed (any character is valid in a password) and is
 * encrypted where the site can encrypt (inc/secrets.php). A value saved as typed before
 * encryption existed is encrypted on the next save.
 */
function egnitech_one_sanitize_secret( mixed $input, string $option ): string {
if ( ! is_string( $input ) || '' === $input ) {
$stored = (string) get_option( $option, '' );
// A value the current key cannot open is kept as it is: putting the old salts back recovers it.
return null === egnitech_one_read_secret( $option ) ? $stored : egnitech_one_encrypt_secret( $stored );
}
return egnitech_one_encrypt_secret( $input );
}

/**
 * Placeholder for a secret field: whether a value is saved, or that it must be entered again.
 */
function egnitech_one_secret_field_placeholder( string $option ): string {
$plain = egnitech_one_read_secret( $option );
if ( null === $plain ) {
return __( 'Can no longer be read. Enter it again.', 'egnitech-one' );
}
return '' !== $plain ? __( 'Saved. Leave blank to keep it.', 'egnitech-one' ) : '';
}

/**
 * Sanitize dark mode default option.
 */
function egnitech_one_sanitize_dark_mode_default( mixed $input ): string {
$valid = array( 'system', 'light', 'dark' );
return in_array( $input, $valid, true ) ? (string) $input : 'system';
}

/**
 * Sanitize blog layout option.
 */
function egnitech_one_sanitize_blog_layout( mixed $input ): string {
$valid = array( 'list', 'grid-2', 'grid-3' );
return in_array( $input, $valid, true ) ? (string) $input : 'list';
}

/**
 * Sanitize sidebar position option.
 */
function egnitech_one_sanitize_sidebar_position( mixed $input ): string {
$valid = array( 'none', 'left', 'right' );
return in_array( $input, $valid, true ) ? (string) $input : 'none';
}

/**
 * Sanitize the Buy Now behaviour option.
 */
function egnitech_one_sanitize_buy_now_behaviour( mixed $input ): string {
$valid = array( 'checkout', 'cart' );
return in_array( $input, $valid, true ) ? (string) $input : 'checkout';
}

/**
 * Sanitize the trust badge style option.
 */
function egnitech_one_sanitize_trust_badge_style( mixed $input ): string {
return is_string( $input ) && isset( egnitech_one_trust_badge_styles()[ $input ] ) ? $input : EGNITECH_ONE_TRUST_BADGE_STYLE;
}

/**
 * Sanitize content width and sync to Global Styles.
 */
function egnitech_one_sanitize_content_width( mixed $input ): int {
$value = absint( $input );
if ( $value < 320 ) {
$value = 320;
}
if ( $value > 2560 ) {
$value = 2560;
}
egnitech_one_sync_layout_to_global_styles( 'contentSize', $value . 'px' );
return $value;
}

/**
 * Sanitize wide width and sync to Global Styles.
 */
function egnitech_one_sanitize_wide_width( mixed $input ): int {
$value = absint( $input );
if ( $value < 320 ) {
$value = 320;
}
if ( $value > 2560 ) {
$value = 2560;
}
egnitech_one_sync_layout_to_global_styles( 'wideSize', $value . 'px' );
return $value;
}

/**
 * Sanitize light logo and sync it to custom_logo theme mod.
 *
 * @param mixed $input The input attachment ID.
 * @return int The sanitized ID.
 */
function egnitech_one_sanitize_light_logo( mixed $input ): int {
	$value = absint( $input );
	set_theme_mod( 'custom_logo', $value );
	return $value;
}

/**
 * Sync a layout property to the wp_global_styles post so the
 * Site Editor stays in sync with Theme Options.
 */
function egnitech_one_sync_layout_to_global_styles( string $property, string $value ): void {
$global_styles_id = egnitech_one_get_global_styles_post_id();
if ( ! $global_styles_id ) {
return;
}

$post = get_post( $global_styles_id );
if ( ! $post ) {
return;
}

$content = json_decode( $post->post_content, true );
if ( ! is_array( $content ) ) {
$content = array( 'version' => 3, 'isGlobalStylesUserThemeJSON' => true );
}

if ( ! isset( $content['settings'] ) ) {
$content['settings'] = array();
}
if ( ! isset( $content['settings']['layout'] ) ) {
$content['settings']['layout'] = array();
}

$content['settings']['layout'][ $property ] = $value;

// wp_update_post() strips slashes, so the JSON is slashed first or its escapes (\", \n) are lost.
wp_update_post( array(
'ID'           => $global_styles_id,
'post_content' => wp_slash( wp_json_encode( $content ) ),
) );
}

/**
 * Get the wp_global_styles post ID for the active theme.
 */
function egnitech_one_get_global_styles_post_id(): int {
$query = new WP_Query( array(
'post_type'      => 'wp_global_styles',
'post_status'    => array( 'publish', 'draft' ),
'posts_per_page' => 1,
'no_found_rows'  => true,
'tax_query'      => array(
array(
'taxonomy' => 'wp_theme',
'field'    => 'name',
'terms'    => get_stylesheet(),
),
),
) );

if ( $query->have_posts() ) {
return (int) $query->posts[0]->ID;
}

return 0;
}

/**
 * Read current layout sizes from Global Styles (merged with theme.json).
 */
function egnitech_one_get_layout_settings(): array {
$layout = wp_get_global_settings( array( 'layout' ) );
return array(
'contentSize' => isset( $layout['contentSize'] ) ? intval( $layout['contentSize'] ) : 900,
'wideSize'    => isset( $layout['wideSize'] ) ? intval( $layout['wideSize'] ) : 1280,
);
}


/* ========================================================================
 * RENDER OPTIONS PAGE HTML
 * ======================================================================== */

/**
 * Render the Theme Options page with tabbed navigation.
 */
function egnitech_one_options_page_html(): void {
if ( ! current_user_can( 'manage_options' ) ) {
return;
}

// Existing options.
$sticky_header        = get_option( 'egnitech_one_sticky_header', 'yes' );
$desktop_padding_top  = get_option( 'egnitech_one_header_padding_desktop_top', '8' );
$desktop_padding_bot  = get_option( 'egnitech_one_header_padding_desktop_bottom', '8' );
$mobile_padding_top   = get_option( 'egnitech_one_header_padding_mobile_top', '4' );
$mobile_padding_bot   = get_option( 'egnitech_one_header_padding_mobile_bottom', '4' );
$dark_logo_url        = get_option( 'egnitech_one_dark_logo_url', '' );
$dark_logo_url        = $dark_logo_url ? set_url_scheme( $dark_logo_url, 'https' ) : '';
$light_logo_id        = get_theme_mod( 'custom_logo', 0 );
$light_logo_url       = $light_logo_id ? wp_get_attachment_image_url( (int) $light_logo_id, 'full' ) : '';
$light_logo_url       = $light_logo_url ? set_url_scheme( $light_logo_url, 'https' ) : '';
$favicon_url          = get_site_icon_url();

// Phase 1 options.
$scroll_to_top        = get_option( 'egnitech_one_scroll_to_top', 'yes' );
$footer_copyright     = get_option( 'egnitech_one_footer_copyright', '' );
$footer_credits       = get_option( 'egnitech_one_footer_credits', 'Built by <a href="https://egnitech.com" rel="nofollow">EgniTech</a>' );
$custom_scripts_raw   = get_option( 'egnitech_one_custom_scripts', '[]' );
$custom_scripts       = json_decode( $custom_scripts_raw, true );
if ( ! is_array( $custom_scripts ) ) {
    $custom_scripts = array();
}
$ga4_measurement_id   = get_option( 'egnitech_one_ga4_measurement_id', '' );
$google_tags          = egnitech_one_google_tags_choice(); // Never saved: Google Analytics where a GA4 ID is saved.
$ga4_load_type        = get_option( 'egnitech_one_ga4_load_type', 'normal' );
$gtm_container_id     = get_option( 'egnitech_one_gtm_container_id', '' );
$gtm_load_type        = get_option( 'egnitech_one_gtm_load_type', 'normal' );

// Phase 2 options.
$blog_layout          = get_option( 'egnitech_one_blog_layout', 'list' );
$sidebar_position     = get_option( 'egnitech_one_sidebar_position', 'none' );
$meta_author          = get_option( 'egnitech_one_meta_author', 'yes' );
$meta_date            = get_option( 'egnitech_one_meta_date', 'yes' );
$meta_categories      = get_option( 'egnitech_one_meta_categories', 'yes' );
$meta_tags            = get_option( 'egnitech_one_meta_tags', 'yes' );
$logo_width_desktop   = get_option( 'egnitech_one_logo_width_desktop', 0 );
$logo_width_mobile    = get_option( 'egnitech_one_logo_width_mobile', 0 );

// Phase 3 options.
$dark_mode_enabled    = get_option( 'egnitech_one_dark_mode_enabled', 'no' );
$dark_mode_default    = get_option( 'egnitech_one_dark_mode_default', 'system' );
$reading_progress     = get_option( 'egnitech_one_reading_progress', 'yes' );
$reading_progress_height = get_option( 'egnitech_one_reading_progress_height', 2 );
$breadcrumbs          = get_option( 'egnitech_one_breadcrumbs', '' );

// WooCommerce options.
$gallery_zoom          = get_option( 'egnitech_one_woocommerce_gallery_zoom', 'yes' );
$gallery_lightbox      = get_option( 'egnitech_one_woocommerce_gallery_lightbox', 'yes' );
$gallery_lightbox_icon = get_option( 'egnitech_one_woocommerce_gallery_lightbox_icon', 'yes' );
$gallery_layout        = get_option( 'egnitech_one_woocommerce_gallery_layout', 'custom' );
$add_to_cart_button    = get_option( 'egnitech_one_woocommerce_add_to_cart_button', 'yes' );
$buy_now               = get_option( 'egnitech_one_woocommerce_buy_now', '' );
$buy_now_behaviour     = get_option( 'egnitech_one_woocommerce_buy_now_behaviour', 'checkout' );
$trust_badge_style     = get_option( EGNITECH_ONE_TRUST_BADGE_STYLE_OPTION, EGNITECH_ONE_TRUST_BADGE_STYLE );
// Sample pills for the style previews: the default badges in the first palette colours.
$trust_badge_samples   = '';
foreach ( array_values( egnitech_one_trust_badge_defaults() ) as $position => $badge ) {
	$trust_badge_samples .= egnitech_one_trust_badge_pill( $badge['icon'], $badge['text'], egnitech_one_trust_badge_colors()[ egnitech_one_trust_badge_color( '', $position ) ]['hex'] );
}


// SMTP options.
$smtp_enabled     = get_option( 'egnitech_one_smtp_enabled', 'no' );
$smtp_host        = get_option( 'egnitech_one_smtp_host', '' );
$smtp_port        = get_option( 'egnitech_one_smtp_port', 587 );
$smtp_encryption  = get_option( 'egnitech_one_smtp_encryption', 'tls' );
$smtp_auth        = get_option( 'egnitech_one_smtp_auth', 'yes' );
$smtp_username    = get_option( 'egnitech_one_smtp_username', '' );
$smtp_from_email  = get_option( 'egnitech_one_smtp_from_email', '' );
$smtp_from_name   = get_option( 'egnitech_one_smtp_from_name', get_bloginfo( 'name' ) );

// Integrations options.
$turnstile_enabled    = get_option( 'egnitech_one_turnstile_enabled', 'no' );
$turnstile_site_key   = get_option( 'egnitech_one_turnstile_site_key', '' );

// FastCGI Cache options.
$fastcgi_cache_enabled = get_option( 'egnitech_one_fastcgi_cache_enabled', 'no' );
$fastcgi_purge_method  = get_option( 'egnitech_one_fastcgi_purge_method', 'filesystem' );
$fastcgi_cache_path    = egnitech_one_get_cache_directory();

// Layout from Global Styles (synced).
$layout               = egnitech_one_get_layout_settings();
?>
<div class="wrap egnitech-options-wrap">
<div class="egnitech-options-header">
<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
<p class="egnitech-options-subtitle"><?php esc_html_e( 'Customize your EgniTech One experience.', 'egnitech-one' ); ?></p>
</div>

<div class="egnitech-options-container">
<!-- Sidebar Navigation -->
<div class="egnitech-options-sidebar">
<ul class="egnitech-options-tabs">
<li><a href="#tab-general"><span class="dashicons dashicons-admin-generic"></span> <?php esc_html_e( 'General', 'egnitech-one' ); ?></a></li>
<li><a href="#tab-header"><span class="dashicons dashicons-editor-kitchensink"></span> <?php esc_html_e( 'Header', 'egnitech-one' ); ?></a></li>
<li><a href="#tab-blog"><span class="dashicons dashicons-welcome-write-blog"></span> <?php esc_html_e( 'Blog', 'egnitech-one' ); ?></a></li>
<li><a href="#tab-footer"><span class="dashicons dashicons-admin-links"></span> <?php esc_html_e( 'Footer', 'egnitech-one' ); ?></a></li>
<?php if ( class_exists( 'WooCommerce' ) ) : ?>
<li><a href="#tab-woocommerce"><span class="dashicons dashicons-cart"></span> <?php esc_html_e( 'WooCommerce', 'egnitech-one' ); ?></a></li>
<?php endif; ?>
<li><a href="#tab-integrations"><span class="dashicons dashicons-share"></span> <?php esc_html_e( 'Integrations', 'egnitech-one' ); ?></a></li>
<li><a href="#tab-smtp"><span class="dashicons dashicons-admin-network"></span> <?php esc_html_e( 'SMTP Settings', 'egnitech-one' ); ?></a></li>
<?php if ( egnitech_one_is_nginx() ) : ?>
<li><a href="#tab-fastcgi"><span class="dashicons dashicons-performance"></span> <?php esc_html_e( 'FastCGI Cache', 'egnitech-one' ); ?></a></li>
<?php endif; ?>
<li><a href="#tab-advanced"><span class="dashicons dashicons-admin-tools"></span> <?php esc_html_e( 'Advanced', 'egnitech-one' ); ?></a></li>
</ul>
</div>

<div class="egnitech-options-content">
<form action="options.php" method="post" class="egnitech-options-form">
<?php settings_fields( 'egnitech_one_options' ); ?>

<!-- ==================== GENERAL TAB ==================== -->
<div id="tab-general" class="egnitech-tab-panel">

<div class="egnitech-card">
<div class="egnitech-card-header">
<h2 class="egnitech-card-title"><?php esc_html_e( 'Typography', 'egnitech-one' ); ?></h2>
<p class="egnitech-card-desc"><?php esc_html_e( 'Manage global typography settings.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-card-body">
<?php
$fonts_list      = egnitech_one_get_installed_fonts();
$assignments     = egnitech_one_get_font_assignments();
$body_name       = isset( $fonts_list[ $assignments['body'] ] ) ? $fonts_list[ $assignments['body'] ]['name'] : 'System Default';
$heading_name    = isset( $fonts_list[ $assignments['heading'] ] ) ? $fonts_list[ $assignments['heading'] ]['name'] : 'System Default';
$site_editor_url = admin_url( 'site-editor.php?p=%2Fstyles&section=%2Ftypography' );
?>
<div class="egnitech-typography-overview">
<div class="egnitech-typography-item">
<div class="egnitech-typography-header">
<span class="egnitech-typography-label"><?php esc_html_e( 'Body Font', 'egnitech-one' ); ?></span>
<span class="egnitech-typography-value"><?php echo esc_html( $body_name ); ?></span>
</div>
<div class="egnitech-typography-preview" style="font-family: <?php echo esc_attr( $body_name ); ?>, sans-serif;">
The quick brown fox jumps over the lazy dog.
</div>
</div>
<div class="egnitech-typography-item">
<div class="egnitech-typography-header">
<span class="egnitech-typography-label"><?php esc_html_e( 'Heading Font', 'egnitech-one' ); ?></span>
<span class="egnitech-typography-value"><?php echo esc_html( $heading_name ); ?></span>
</div>
<div class="egnitech-typography-preview" style="font-family: <?php echo esc_attr( $heading_name ); ?>, sans-serif; font-weight: 700;">
The Quick Brown Fox
</div>
</div>
</div>
<div class="egnitech-typography-actions">
<a href="<?php echo esc_url( $site_editor_url ); ?>" class="egnitech-btn egnitech-btn-secondary">
<span class="dashicons dashicons-admin-appearance"></span> <?php esc_html_e( 'Modify Typography in Site Editor', 'egnitech-one' ); ?>
</a>
<p class="description"><?php esc_html_e( 'Manage your global fonts visually in the WordPress Site Editor.', 'egnitech-one' ); ?></p>
</div>

</div>
</div>

<div class="egnitech-card">
<div class="egnitech-card-header">
<h2 class="egnitech-card-title"><?php esc_html_e( 'Layout', 'egnitech-one' ); ?></h2>
<p class="egnitech-card-desc"><?php esc_html_e( 'Set global layout widths.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-card-body">
<div class="egnitech-option-row">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Content Width', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Maximum width for content and wide blocks. Synced with the Site Editor.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<div class="egnitech-flex-row">
<label class="egnitech-input-label">
<span><?php esc_html_e( 'Content:', 'egnitech-one' ); ?></span>
<div class="egnitech-input-suffix">
<input type="number" class="egnitech-input" name="egnitech_one_content_width" value="<?php echo esc_attr( $layout['contentSize'] ); ?>" min="320" max="2560" step="10" />
<span class="suffix-text">px</span>
</div>
</label>
<label class="egnitech-input-label">
<span><?php esc_html_e( 'Wide:', 'egnitech-one' ); ?></span>
<div class="egnitech-input-suffix">
<input type="number" class="egnitech-input" name="egnitech_one_wide_width" value="<?php echo esc_attr( $layout['wideSize'] ); ?>" min="320" max="2560" step="10" />
<span class="suffix-text">px</span>
</div>
</label>
</div>
</div>
</div>
</div>
</div>

<div class="egnitech-card">
<div class="egnitech-card-header">
<h2 class="egnitech-card-title"><?php esc_html_e( 'Appearance', 'egnitech-one' ); ?></h2>
<p class="egnitech-card-desc"><?php esc_html_e( 'Customize your global color palette and default theme mode.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-card-body">
<?php
$color_palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
$color_editor_url = admin_url( 'site-editor.php?p=%2Fstyles&section=%2Fcolors' );
?>
<div class="egnitech-option-row egnitech-option-row-vertical">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Theme Color Palette', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'The overarching color system driving your site globally.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<div class="egnitech-palette-overview">
<?php
if ( ! empty( $color_palette ) && is_array( $color_palette ) ) {
    foreach ( $color_palette as $color ) {
        // Handle CSS var or light-dark functions by resolving them to actual CSS on the element
        $bg_css = '';
        if ( preg_match( '/light-dark\(\s*(#[0-9a-fA-F]+)\s*,\s*(#[0-9a-fA-F]+)\s*\)/', $color['color'], $m ) ) {
            // It's a light/dark color, render as diagonal split gradient
            $bg_css = "background: linear-gradient(135deg, {$m[1]} 50%, {$m[2]} 50%);";
        } else {
            // Standard color or CSS var, pass directly to background
            $bg_css = "background: {$color['color']};";
        }
        ?>
        <div class="egnitech-palette-swatch" data-slug="<?php echo esc_attr( $color['slug'] ); ?>" title="<?php echo esc_attr( $color['name'] ); ?>">
            <div class="egnitech-palette-color" style="<?php echo esc_attr( $bg_css ); ?>"></div>
            <span class="egnitech-palette-label"><?php echo esc_html( $color['name'] ); ?></span>
        </div>
        <?php
    }
}
?>
</div>
<div style="margin-top: 16px;">
<a href="<?php echo esc_url( $color_editor_url ); ?>" class="egnitech-btn egnitech-btn-secondary">
<span class="dashicons dashicons-admin-appearance"></span> <?php esc_html_e( 'Modify Colors in Site Editor', 'egnitech-one' ); ?>
</a>
</div>
</div>
</div>

<div class="egnitech-option-row egnitech-option-row-vertical">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Palette Suggestions', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Palettes made from your logo\'s colours, three ready-made palettes, and the last three palettes you used. Applying one changes the site\'s colours straight away, without Save Changes.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<?php /* No name attribute: this switch is read by the palette script only and must never be posted with the options form. */ ?>
<label class="egnitech-palette-replace">
<span class="egnitech-switch">
<input type="checkbox" id="egnitech-palette-replace" />
<span class="egnitech-slider"></span>
</span>
<?php esc_html_e( 'Also replace colours changed in the Site Editor', 'egnitech-one' ); ?>
</label>
<p id="egnitech-palette-notice" class="egnitech-palette-notice" role="status" hidden></p>
<div id="egnitech-palette-suggestions"></div>
</div>
</div>

<div class="egnitech-option-row">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Dark Mode', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Let visitors switch between light and dark mode. When off, the site shows light mode only. Save changes to apply.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<label class="egnitech-switch">
<input type="checkbox" name="egnitech_one_dark_mode_enabled" value="yes" <?php checked( 'yes', $dark_mode_enabled ); ?> />
<span class="egnitech-slider"></span>
</label>
</div>
</div>

<?php if ( egnitech_one_is_dark_mode_enabled() ) : ?>
<div class="egnitech-option-row">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Dark Mode Default', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Initial color scheme for new visitors. Users can still toggle manually.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<select name="egnitech_one_dark_mode_default" class="egnitech-input">
<option value="system" <?php selected( 'system', $dark_mode_default ); ?>><?php esc_html_e( 'Follow System Preference', 'egnitech-one' ); ?></option>
<option value="light" <?php selected( 'light', $dark_mode_default ); ?>><?php esc_html_e( 'Always Light', 'egnitech-one' ); ?></option>
<option value="dark" <?php selected( 'dark', $dark_mode_default ); ?>><?php esc_html_e( 'Always Dark', 'egnitech-one' ); ?></option>
</select>
</div>
</div>
<?php endif; ?>

</div>
</div>

<div class="egnitech-card">
<div class="egnitech-card-header">
<h2 class="egnitech-card-title"><?php esc_html_e( 'Features', 'egnitech-one' ); ?></h2>
<p class="egnitech-card-desc"><?php esc_html_e( 'Enable or disable interactive theme features.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-card-body">
<div class="egnitech-option-row">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Scroll to Top Button', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Show a scroll-to-top button when the user scrolls down', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<label class="egnitech-switch">
<input type="checkbox" name="egnitech_one_scroll_to_top" value="yes" <?php checked( 'yes', $scroll_to_top ); ?> />
<span class="egnitech-slider"></span>
</label>
</div>
</div>

<div class="egnitech-option-row">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Reading Progress Bar', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Show a reading progress bar at the top of the page', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<label class="egnitech-switch">
<input type="checkbox" name="egnitech_one_reading_progress" id="egnitech_one_reading_progress" value="yes" <?php checked( 'yes', $reading_progress ); ?> />
<span class="egnitech-slider"></span>
</label>
</div>
</div>

<div class="egnitech-option-row" id="reading-progress-height-row" style="<?php echo 'yes' === $reading_progress ? '' : 'display: none;'; ?>">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Progress Bar Height', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Adjust the thickness of the progress bar in pixels.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<div class="egnitech-range-control">
<input type="range" name="egnitech_one_reading_progress_height" value="<?php echo esc_attr( $reading_progress_height ); ?>" min="1" max="10" step="1" class="egnitech-range-input" id="egnitech_one_reading_progress_height" />
<span class="egnitech-range-value"><span><?php echo esc_html( $reading_progress_height ); ?></span>px</span>
</div>
</div>
</div>

<div class="egnitech-option-row">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Breadcrumbs', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Show breadcrumb navigation on single posts and pages', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<label class="egnitech-switch">
<input type="checkbox" name="egnitech_one_breadcrumbs" value="yes" <?php checked( 'yes', $breadcrumbs ); ?> />
<span class="egnitech-slider"></span>
</label>
</div>
</div>
</div>
</div>

<?php egnitech_one_render_webp_uploads_card(); ?>
</div> <!-- end tab-general -->

<!-- ==================== HEADER TAB ==================== -->
<div id="tab-header" class="egnitech-tab-panel">

<div class="egnitech-card">
<div class="egnitech-card-header">
<h2 class="egnitech-card-title"><?php esc_html_e( 'Header Behavior', 'egnitech-one' ); ?></h2>
<p class="egnitech-card-desc"><?php esc_html_e( 'Settings for header interactions.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-card-body">
<div class="egnitech-option-row">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Sticky Header', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Enable sticky fixed-header on scroll', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<label class="egnitech-switch">
<input type="checkbox" name="egnitech_one_sticky_header" value="yes" <?php checked( 'yes', $sticky_header ); ?> />
<span class="egnitech-slider"></span>
</label>
</div>
</div>
</div>
</div>

<div class="egnitech-card">
<div class="egnitech-card-header">
<h2 class="egnitech-card-title"><?php esc_html_e( 'Spacing', 'egnitech-one' ); ?></h2>
<p class="egnitech-card-desc"><?php esc_html_e( 'Control the dimensions of your site header.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-card-body">
<div class="egnitech-option-row">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Header Padding (Desktop)', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Top and bottom spacing for screens larger than 768px. Default: 8.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<div class="egnitech-flex-row">
<label class="egnitech-input-label">
<span><?php esc_html_e( 'Top:', 'egnitech-one' ); ?></span>
<div class="egnitech-input-suffix">
<input type="number" class="egnitech-input" name="egnitech_one_header_padding_desktop_top" value="<?php echo esc_attr( $desktop_padding_top ); ?>" min="0" step="1" />
<span class="suffix-text">px</span>
</div>
</label>
<label class="egnitech-input-label">
<span><?php esc_html_e( 'Bottom:', 'egnitech-one' ); ?></span>
<div class="egnitech-input-suffix">
<input type="number" class="egnitech-input" name="egnitech_one_header_padding_desktop_bottom" value="<?php echo esc_attr( $desktop_padding_bot ); ?>" min="0" step="1" />
<span class="suffix-text">px</span>
</div>
</label>
</div>
</div>
</div>

<div class="egnitech-option-row">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Header Padding (Mobile)', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Top and bottom spacing for screens smaller than 768px. Default: 4.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<div class="egnitech-flex-row">
<label class="egnitech-input-label">
<span><?php esc_html_e( 'Top:', 'egnitech-one' ); ?></span>
<div class="egnitech-input-suffix">
<input type="number" class="egnitech-input" name="egnitech_one_header_padding_mobile_top" value="<?php echo esc_attr( $mobile_padding_top ); ?>" min="0" step="1" />
<span class="suffix-text">px</span>
</div>
</label>
<label class="egnitech-input-label">
<span><?php esc_html_e( 'Bottom:', 'egnitech-one' ); ?></span>
<div class="egnitech-input-suffix">
<input type="number" class="egnitech-input" name="egnitech_one_header_padding_mobile_bottom" value="<?php echo esc_attr( $mobile_padding_bot ); ?>" min="0" step="1" />
<span class="suffix-text">px</span>
</div>
</label>
</div>
</div>
</div>
</div>
</div>

<div class="egnitech-card">
<div class="egnitech-card-header">
<h2 class="egnitech-card-title"><?php esc_html_e( 'Branding & Logo', 'egnitech-one' ); ?></h2>
<p class="egnitech-card-desc"><?php esc_html_e( 'Configure separate dark and light mode logos, and the favicon.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-card-body">
<div class="egnitech-option-row egnitech-option-row-vertical">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Light Mode Logo', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Choose the logo image to show in Light Mode / Default. This syncs directly with the WordPress Site Logo block.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<div class="egnitech-logo-uploader">
<div class="egnitech-logo-preview" style="<?php echo $light_logo_url ? '' : 'display: none;'; ?>">
<img id="egnitech-light-logo-preview" src="<?php echo esc_url( $light_logo_url ); ?>" />
</div>
<input type="hidden" name="egnitech_one_light_logo_id" id="egnitech_one_light_logo_id" value="<?php echo esc_attr( $light_logo_id ); ?>" />
<div class="egnitech-logo-actions">
<button type="button" class="egnitech-btn" id="egnitech_select_light_logo">
<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Select Logo', 'egnitech-one' ); ?>
</button>
<button type="button" class="egnitech-btn egnitech-btn-danger" id="egnitech_remove_light_logo" style="<?php echo $light_logo_url ? '' : 'display:none;'; ?>">
<?php esc_html_e( 'Remove', 'egnitech-one' ); ?>
</button>
</div>
</div>
</div>
</div>

<div class="egnitech-option-row egnitech-option-row-vertical">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Dark Mode Logo', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Choose the logo image to show in Dark Mode.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<div class="egnitech-logo-uploader">
<div class="egnitech-logo-preview" style="<?php echo $dark_logo_url ? '' : 'display: none;'; ?>">
<img id="egnitech-dark-logo-preview" src="<?php echo esc_url( $dark_logo_url ); ?>" />
</div>
<input type="hidden" name="egnitech_one_dark_logo_url" id="egnitech_one_dark_logo_url" value="<?php echo esc_attr( $dark_logo_url ); ?>" />
<div class="egnitech-logo-actions">
<button type="button" class="egnitech-btn" id="egnitech_select_logo">
<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Select Logo', 'egnitech-one' ); ?>
</button>
<button type="button" class="egnitech-btn egnitech-btn-danger" id="egnitech_remove_logo" style="<?php echo $dark_logo_url ? '' : 'display:none;'; ?>">
<?php esc_html_e( 'Remove', 'egnitech-one' ); ?>
</button>
</div>
</div>
</div>
</div>

<div class="egnitech-option-row">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Logo Width', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Maximum logo width in pixels. Set to 0 for automatic sizing.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<div class="egnitech-flex-row">
<label class="egnitech-input-label">
<span><?php esc_html_e( 'Desktop:', 'egnitech-one' ); ?></span>
<div class="egnitech-input-suffix">
<input type="number" class="egnitech-input" name="egnitech_one_logo_width_desktop" value="<?php echo esc_attr( $logo_width_desktop ); ?>" min="0" max="500" step="1" />
<span class="suffix-text">px</span>
</div>
</label>
<label class="egnitech-input-label">
<span><?php esc_html_e( 'Mobile:', 'egnitech-one' ); ?></span>
<div class="egnitech-input-suffix">
<input type="number" class="egnitech-input" name="egnitech_one_logo_width_mobile" value="<?php echo esc_attr( $logo_width_mobile ); ?>" min="0" max="500" step="1" />
<span class="suffix-text">px</span>
</div>
</label>
</div>
</div>
</div>

<div class="egnitech-option-row egnitech-option-row-vertical">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Favicon', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'The small icon in browser tabs, bookmarks and Google results. A square PNG of at least 512 × 512 pixels works best; any other picture can be cropped after you select it. This is the same setting as the Site Icon in Settings > General.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<div class="egnitech-logo-uploader">
<div class="egnitech-logo-preview" style="<?php echo $favicon_url ? '' : 'display: none;'; ?>">
<img id="egnitech-favicon-preview" src="<?php echo esc_url( $favicon_url ); ?>" alt="" />
</div>
<input type="hidden" name="site_icon" id="egnitech_favicon" value="<?php echo esc_attr( get_option( 'site_icon' ) ); ?>" />
<div class="egnitech-logo-actions">
<button type="button" class="egnitech-btn" id="egnitech_select_favicon" data-title="<?php esc_attr_e( 'Select Favicon', 'egnitech-one' ); ?>" data-use="<?php esc_attr_e( 'Use as favicon', 'egnitech-one' ); ?>">
<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Select Favicon', 'egnitech-one' ); ?>
</button>
<button type="button" class="egnitech-btn egnitech-btn-danger" id="egnitech_remove_favicon" style="<?php echo $favicon_url ? '' : 'display:none;'; ?>">
<?php esc_html_e( 'Remove', 'egnitech-one' ); ?>
</button>
</div>
</div>
</div>
</div>
</div>
</div>
</div> <!-- end tab-header -->

<!-- ==================== BLOG TAB ==================== -->
<div id="tab-blog" class="egnitech-tab-panel">

<div class="egnitech-card">
<div class="egnitech-card-header">
<h2 class="egnitech-card-title"><?php esc_html_e( 'Blog Layout', 'egnitech-one' ); ?></h2>
<p class="egnitech-card-desc"><?php esc_html_e( 'Customize your blog archives.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-card-body">
<div class="egnitech-option-row egnitech-option-row-vertical">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Layout Style', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Choose how blog posts are displayed on archive and index pages.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<div class="egnitech-radio-group">
<label class="egnitech-radio-label">
<input type="radio" name="egnitech_one_blog_layout" value="list" <?php checked( 'list', $blog_layout ); ?> />
<span class="egnitech-radio-btn"><?php esc_html_e( 'List', 'egnitech-one' ); ?></span>
</label>
<label class="egnitech-radio-label">
<input type="radio" name="egnitech_one_blog_layout" value="grid-2" <?php checked( 'grid-2', $blog_layout ); ?> />
<span class="egnitech-radio-btn"><?php esc_html_e( '2 Columns Grid', 'egnitech-one' ); ?></span>
</label>
<label class="egnitech-radio-label">
<input type="radio" name="egnitech_one_blog_layout" value="grid-3" <?php checked( 'grid-3', $blog_layout ); ?> />
<span class="egnitech-radio-btn"><?php esc_html_e( '3 Columns Grid', 'egnitech-one' ); ?></span>
</label>
</div>
</div>
</div>

<div class="egnitech-option-row">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Sidebar Position', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Global sidebar position for blog archive pages. Requires a widget area to be configured.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<select name="egnitech_one_sidebar_position" class="egnitech-input">
<option value="none" <?php selected( 'none', $sidebar_position ); ?>><?php esc_html_e( 'No Sidebar', 'egnitech-one' ); ?></option>
<option value="right" <?php selected( 'right', $sidebar_position ); ?>><?php esc_html_e( 'Right Sidebar', 'egnitech-one' ); ?></option>
<option value="left" <?php selected( 'left', $sidebar_position ); ?>><?php esc_html_e( 'Left Sidebar', 'egnitech-one' ); ?></option>
</select>
</div>
</div>
</div>
</div>

<div class="egnitech-card">
<div class="egnitech-card-header">
<h2 class="egnitech-card-title"><?php esc_html_e( 'Post Meta', 'egnitech-one' ); ?></h2>
<p class="egnitech-card-desc"><?php esc_html_e( 'Visibility of post metadata.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-card-body">
<div class="egnitech-option-row">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Visible Meta Elements', 'egnitech-one' ); ?></label>
<p class="description"><?php esc_html_e( 'Select which post meta elements to display on blog archive and single post pages.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-option-control">
<div class="egnitech-checkbox-list">
<label class="egnitech-checkbox">
<input type="checkbox" name="egnitech_one_meta_author" value="yes" <?php checked( 'yes', $meta_author ); ?> />
<span class="egnitech-checkbox-box"></span>
<?php esc_html_e( 'Author', 'egnitech-one' ); ?>
</label>
<label class="egnitech-checkbox">
<input type="checkbox" name="egnitech_one_meta_date" value="yes" <?php checked( 'yes', $meta_date ); ?> />
<span class="egnitech-checkbox-box"></span>
<?php esc_html_e( 'Date', 'egnitech-one' ); ?>
</label>
<label class="egnitech-checkbox">
<input type="checkbox" name="egnitech_one_meta_categories" value="yes" <?php checked( 'yes', $meta_categories ); ?> />
<span class="egnitech-checkbox-box"></span>
<?php esc_html_e( 'Categories', 'egnitech-one' ); ?>
</label>
<label class="egnitech-checkbox">
<input type="checkbox" name="egnitech_one_meta_tags" value="yes" <?php checked( 'yes', $meta_tags ); ?> />
<span class="egnitech-checkbox-box"></span>
<?php esc_html_e( 'Tags', 'egnitech-one' ); ?>
</label>
</div>
</div>
</div>
</div>
</div>
</div> <!-- end tab-blog -->

<!-- ==================== FOOTER TAB ==================== -->
<div id="tab-footer" class="egnitech-tab-panel">
<?php egnitech_one_render_store_details_cards(); ?>

<div class="egnitech-card">
<div class="egnitech-card-header">
<h2 class="egnitech-card-title"><?php esc_html_e( 'Footer Content', 'egnitech-one' ); ?></h2>
<p class="egnitech-card-desc"><?php esc_html_e( 'Manage the copyright section of your footer.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-card-body">
<div class="egnitech-option-row egnitech-option-row-vertical">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Footer Copyright Text', 'egnitech-one' ); ?></label>
<p class="description">
<?php
printf(
/* translators: %1$s is {year}, %2$s is {site_name} */
esc_html__( 'HTML allowed. Use %1$s for the current year and %2$s for the site name. Leave empty for default: "© {year} {site_name} · All rights reserved"', 'egnitech-one' ),
'<code>{year}</code>',
'<code>{site_name}</code>'
);
?>
</p>
</div>
<div class="egnitech-option-control">
<textarea name="egnitech_one_footer_copyright" rows="2" class="egnitech-textarea" placeholder="© {year} {site_name} · All rights reserved"><?php echo esc_textarea( $footer_copyright ); ?></textarea>
</div>
</div>

<div class="egnitech-option-row egnitech-option-row-vertical">
<div class="egnitech-option-info">
<label><?php esc_html_e( 'Footer Credits Text', 'egnitech-one' ); ?></label>
<p class="description">
<?php
esc_html_e( 'Customize the "Built by EgniTech" text. HTML allowed.', 'egnitech-one' );
?>
</p>
</div>
<div class="egnitech-option-control">
<textarea name="egnitech_one_footer_credits" rows="2" class="egnitech-textarea" placeholder='Built by <a href="https://egnitech.com" rel="nofollow">EgniTech</a>'><?php echo esc_textarea( $footer_credits ); ?></textarea>
</div>
</div>
</div>
</div>
</div> <!-- end tab-footer -->

<?php if ( class_exists( 'WooCommerce' ) ) : ?>
<!-- ==================== WOOCOMMERCE TAB ==================== -->
<div id="tab-woocommerce" class="egnitech-tab-panel">
	<div class="egnitech-card">
		<div class="egnitech-card-header">
			<h2 class="egnitech-card-title"><?php esc_html_e( 'Shop Page', 'egnitech-one' ); ?></h2>
		</div>
		<div class="egnitech-card-body">
			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label for="egnitech-shop-heading"><?php esc_html_e( 'Shop page heading', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'The large line at the top of the shop page. Say what you sell in a few words. Your menu keeps the page\'s own name. Leave empty to show that name here too.', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<input type="text" id="egnitech-shop-heading" class="egnitech-input" name="<?php echo esc_attr( EGNITECH_ONE_SHOP_HEADING_OPTION ); ?>" value="<?php echo esc_attr( egnitech_one_sanitize_shop_heading( get_option( EGNITECH_ONE_SHOP_HEADING_OPTION, '' ) ) ); ?>" placeholder="<?php esc_attr_e( 'Smart gear for a better home', 'egnitech-one' ); ?>" maxlength="<?php echo (int) EGNITECH_ONE_SHOP_HEADING_LIMIT; ?>" />
				</div>
			</div>
		</div>
	</div>

	<div class="egnitech-card">
		<div class="egnitech-card-header">
			<h2 class="egnitech-card-title"><?php esc_html_e( 'Product Gallery Options', 'egnitech-one' ); ?></h2>
			<p class="egnitech-card-desc"><?php esc_html_e( 'Configure interactive gallery settings on product pages.', 'egnitech-one' ); ?></p>
		</div>
		<div class="egnitech-card-body">
			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Gallery Layout', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'Choose which product gallery to display on product detail pages.', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<div class="egnitech-radio-group">
						<label class="egnitech-radio-label">
							<input type="radio" name="egnitech_one_woocommerce_gallery_layout" value="custom" <?php checked( 'custom', $gallery_layout ); ?> />
							<span class="egnitech-radio-btn">
								<?php esc_html_e( 'Custom Modern Gallery', 'egnitech-one' ); ?>
							</span>
						</label>
						<label class="egnitech-radio-label">
							<input type="radio" name="egnitech_one_woocommerce_gallery_layout" value="default" <?php checked( 'default', $gallery_layout ); ?> />
							<span class="egnitech-radio-btn">
								<?php esc_html_e( 'WooCommerce Default', 'egnitech-one' ); ?>
							</span>
						</label>
					</div>
				</div>
			</div>

			<?php
			$thumbnail_style = get_option( 'egnitech_one_woocommerce_gallery_thumbnail_style', 'bottom-carousel' );
			?>
			<div class="egnitech-option-row" id="egnitech-gallery-thumbnail-style-row" style="<?php echo 'custom' === $gallery_layout ? '' : 'display:none;'; ?>">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Thumbnail Style', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'Choose the style for custom product gallery thumbnail navigation.', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<select name="egnitech_one_woocommerce_gallery_thumbnail_style" class="egnitech-input">
						<option value="bottom-carousel" <?php selected( 'bottom-carousel', $thumbnail_style ); ?>><?php esc_html_e( 'Bottom Horizontal Carousel', 'egnitech-one' ); ?></option>
						<option value="bottom-grid" <?php selected( 'bottom-grid', $thumbnail_style ); ?>><?php esc_html_e( 'Bottom Wrapped Grid', 'egnitech-one' ); ?></option>
						<option value="left-vertical" <?php selected( 'left-vertical', $thumbnail_style ); ?>><?php esc_html_e( 'Left Vertical Strip', 'egnitech-one' ); ?></option>
						<option value="minimal-dots" <?php selected( 'minimal-dots', $thumbnail_style ); ?>><?php esc_html_e( 'Minimalist Dot Navigation', 'egnitech-one' ); ?></option>
					</select>
				</div>
			</div>

			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Hover Zoom Effect', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'Magnify the product image when users hover over it.', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<label class="egnitech-switch">
						<input type="checkbox" name="egnitech_one_woocommerce_gallery_zoom" value="yes" <?php checked( 'yes', $gallery_zoom ); ?> />
						<span class="egnitech-slider"></span>
					</label>
				</div>
			</div>

			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Lightbox (Magnifying Glass / Click-to-Popup)', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'Enable full-screen image popup lightbox when clicking the image or the magnifying glass icon.', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<label class="egnitech-switch">
						<input type="checkbox" name="egnitech_one_woocommerce_gallery_lightbox" value="yes" <?php checked( 'yes', $gallery_lightbox ); ?> />
						<span class="egnitech-slider"></span>
					</label>
				</div>
			</div>

			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Lightbox Icon', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'Show magnifying glass icon overlay on product images (lightbox must be enabled).', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<label class="egnitech-switch">
						<input type="checkbox" name="egnitech_one_woocommerce_gallery_lightbox_icon" value="yes" <?php checked( 'yes', $gallery_lightbox_icon ); ?> />
						<span class="egnitech-slider"></span>
					</label>
				</div>
			</div>
		</div>
	</div>

	<div class="egnitech-card">
		<div class="egnitech-card-header">
			<h2 class="egnitech-card-title"><?php esc_html_e( 'Product Page Button', 'egnitech-one' ); ?></h2>
			<p class="egnitech-card-desc"><?php esc_html_e( 'Which buttons product pages show, and what Buy Now does. With both on, they share the row half and half. If both are off, the page still shows Add to Cart, so shoppers can always buy. Saving a change clears the page cache, so visitors see it straight away. This is a theme feature: switching to another theme turns it off.', 'egnitech-one' ); ?></p>
		</div>
		<div class="egnitech-card-body">
			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Add to Cart', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'Show the "Add to cart" button. It adds the item and opens the cart drawer.', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<label class="egnitech-switch">
						<input type="checkbox" name="egnitech_one_woocommerce_add_to_cart_button" value="yes" <?php checked( 'yes', $add_to_cart_button ); ?> />
						<span class="egnitech-slider"></span>
					</label>
				</div>
			</div>

			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Buy Now', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'Show a "Buy Now" button.', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<label class="egnitech-switch">
						<input type="checkbox" name="egnitech_one_woocommerce_buy_now" id="egnitech_one_woocommerce_buy_now" value="yes" <?php checked( 'yes', $buy_now ); ?> />
						<span class="egnitech-slider"></span>
					</label>
				</div>
			</div>

			<div class="egnitech-option-row" id="egnitech-buy-now-behaviour-row" style="<?php echo 'yes' === $buy_now ? '' : 'display:none;'; ?>">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Buy Now Behaviour', 'egnitech-one' ); ?></label>
					<p class="description"><?php esc_html_e( 'What happens after Buy Now adds the item: go straight to checkout, or stay on the page and open the cart drawer, as Add to Cart does.', 'egnitech-one' ); ?></p>
				</div>
				<div class="egnitech-option-control">
					<select name="egnitech_one_woocommerce_buy_now_behaviour" class="egnitech-input">
						<option value="checkout" <?php selected( 'checkout', $buy_now_behaviour ); ?>><?php esc_html_e( 'Go to checkout', 'egnitech-one' ); ?></option>
						<option value="cart" <?php selected( 'cart', $buy_now_behaviour ); ?>><?php esc_html_e( 'Open the cart drawer', 'egnitech-one' ); ?></option>
					</select>
				</div>
			</div>
		</div>
	</div>

	<div class="egnitech-card">
		<div class="egnitech-card-header">
			<h2 class="egnitech-card-title"><?php esc_html_e( 'Trust Badges', 'egnitech-one' ); ?></h2>
			<p class="egnitech-card-desc"><?php esc_html_e( 'How the badges under the Buy Now button look on every product. Each badge keeps the colour chosen for it in the product editor. Saving a change clears the page cache, so visitors see it straight away.', 'egnitech-one' ); ?></p>
		</div>
		<div class="egnitech-card-body">
			<div class="egnitech-option-row">
				<div class="egnitech-option-info">
					<label><?php esc_html_e( 'Badge Style', 'egnitech-one' ); ?></label>
				</div>
				<div class="egnitech-option-control">
					<div class="egnitech-badge-style-group">
						<?php foreach ( egnitech_one_trust_badge_styles() as $style => $style_details ) : ?>
							<label class="egnitech-badge-style">
								<input type="radio" name="<?php echo esc_attr( EGNITECH_ONE_TRUST_BADGE_STYLE_OPTION ); ?>" value="<?php echo esc_attr( $style ); ?>" <?php checked( $style, $trust_badge_style ); ?> />
								<span class="egnitech-badge-style__card">
									<span class="egnitech-badge-style__name"><?php echo esc_html( $style_details['label'] ); ?></span>
									<span class="egnitech-badge-style__description"><?php echo esc_html( $style_details['description'] ); ?></span>
									<?php // The pills are drawn by the product page's stylesheet, loaded on this screen (inc/enqueue-assets.php). ?>
									<span class="egnitech-badge-style__preview egnitech-trust-badges--<?php echo esc_attr( $style ); ?>" aria-hidden="true"><?php echo $trust_badge_samples; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts. ?></span>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</div>
	</div>

	<?php egnitech_one_render_featured_reviews_options_card(); ?>

	<?php egnitech_one_render_product_stories_options_card(); ?>
</div> <!-- end tab-woocommerce -->
<?php endif; ?>

<!-- ==================== ADVANCED TAB ==================== -->
<div id="tab-advanced" class="egnitech-tab-panel">
<div class="egnitech-card">
<div class="egnitech-card-header">
<h2 class="egnitech-card-title"><?php esc_html_e( 'Custom Scripts & Analytics', 'egnitech-one' ); ?></h2>
<p class="egnitech-card-desc"><?php esc_html_e( 'Easily integrate third-party services like Google Analytics, Tag Manager, Facebook Pixel, or any custom code snippets.', 'egnitech-one' ); ?></p>
</div>
<div class="egnitech-card-body">
<div class="egnitech-option-row">
<div class="egnitech-option-info egnitech-option-info-tip">
<label><?php esc_html_e( 'Google Tracking', 'egnitech-one' ); ?></label>
<span class="egnitech-tooltip-wrap" tabindex="0"><span class="dashicons dashicons-info-outline"></span><span class="egnitech-tooltip-content"><?php esc_html_e( 'Which Google tag loads on your site. Changing this keeps both IDs, so you can switch back at any time.', 'egnitech-one' ); ?></span></span>
</div>
<div class="egnitech-option-control">
<div class="egnitech-radio-group">
<?php
$google_tags_choices = array(
	'none' => array(
		'label' => __( 'None', 'egnitech-one' ),
		'help'  => __( 'No Google tag loads from here. Code in the snippets below still runs.', 'egnitech-one' ),
	),
	'ga4'  => array(
		'label' => __( 'Google Analytics', 'egnitech-one' ),
		'help'  => __( 'Visitor reports only. Enough for a site that does not run ads.', 'egnitech-one' ),
	),
	'gtm'  => array(
		'label' => __( 'Tag Manager', 'egnitech-one' ),
		'help'  => __( 'Best for stores that run ads: one container holds Google Analytics, Google Ads, Meta and Taboola.', 'egnitech-one' ),
	),
	'both' => array(
		'label' => __( 'Both', 'egnitech-one' ),
		'help'  => __( 'Google Analytics loads from here and every other tag from the container. If the container already has Google Analytics, choose Tag Manager instead, or each visit is counted twice.', 'egnitech-one' ),
	),
);
foreach ( $google_tags_choices as $google_tags_value => $google_tags_choice ) :
	?>
<label class="egnitech-radio-label">
<input type="radio" name="egnitech_one_google_tags" value="<?php echo esc_attr( $google_tags_value ); ?>" <?php checked( $google_tags_value, $google_tags ); ?> />
<span class="egnitech-radio-btn"><?php echo esc_html( $google_tags_choice['label'] ); ?><span class="egnitech-tooltip-wrap"><span class="dashicons dashicons-info-outline"></span><span class="egnitech-tooltip-content"><?php echo esc_html( $google_tags_choice['help'] ); ?></span></span></span>
</label>
<?php endforeach; ?>
</div>
</div>
</div>
<?php
// Two rows per tag, siblings of the other rows so they keep the dividers. Hidden rows are still in
// the form, so a choice that hides a tag keeps its ID.
$google_tag_fields = array(
	'ga4' => array(
		'label'       => __( 'Google Analytics 4 Measurement ID', 'egnitech-one' ),
		'help'        => __( 'The ID starting with G- from Google Analytics > Admin > Data streams. Remove any other Google Analytics code, in the snippets below or from a plugin such as Site Kit, or each visit is counted twice. Running ads through Tag Manager? Choose Tag Manager and set Google Analytics up inside the container instead. Only a G- ID is saved.', 'egnitech-one' ),
		'input_id'    => 'egnitech-ga4-measurement-id',
		'id_option'   => 'egnitech_one_ga4_measurement_id',
		'id_value'    => $ga4_measurement_id,
		'placeholder' => 'G-XXXXXXXXXX',
		'load_option' => 'egnitech_one_ga4_load_type',
		'load_value'  => $ga4_load_type,
		'shown'       => in_array( $google_tags, array( 'ga4', 'both' ), true ),
	),
	'gtm' => array(
		'label'       => __( 'Tag Manager Container ID', 'egnitech-one' ),
		'help'        => __( 'The ID starting with GTM- at the top of your Tag Manager workspace. Remove any Tag Manager code for the same container, in the snippets below or from a plugin, or every tag in it fires twice. With Both, keep Google Analytics for the same ID out of the container, or each visit is counted twice. Only a GTM- ID is saved.', 'egnitech-one' ),
		'input_id'    => 'egnitech-gtm-container-id',
		'id_option'   => 'egnitech_one_gtm_container_id',
		'id_value'    => $gtm_container_id,
		'placeholder' => 'GTM-XXXXXXX',
		'load_option' => 'egnitech_one_gtm_load_type',
		'load_value'  => $gtm_load_type,
		'shown'       => in_array( $google_tags, array( 'gtm', 'both' ), true ),
	),
);
$google_tag_load_types = array(
	'normal'     => array(
		'label' => __( 'Normal', 'egnitech-one' ),
		'help'  => __( 'Google\'s own setup. Loads with the page and counts every visit.', 'egnitech-one' ),
	),
	'after_dom'  => array(
		'label' => __( 'After DOM', 'egnitech-one' ),
		'help'  => __( 'Loads once the browser has read the whole page. Visitors who leave before that are not counted.', 'egnitech-one' ),
	),
	'delayed_3s' => array(
		'label' => __( 'Delayed (3s)', 'egnitech-one' ),
		'help'  => __( 'Loads 3 seconds after the page is read. Fastest, but visitors who leave the site before then are not counted. Ad click IDs follow a visitor who opens another page.', 'egnitech-one' ),
	),
);
foreach ( $google_tag_fields as $google_tag_key => $google_tag ) :
	?>
<div class="egnitech-option-row" data-google-tag="<?php echo esc_attr( $google_tag_key ); ?>" style="<?php echo $google_tag['shown'] ? '' : 'display:none;'; ?>">
<div class="egnitech-option-info egnitech-option-info-tip">
<label for="<?php echo esc_attr( $google_tag['input_id'] ); ?>"><?php echo esc_html( $google_tag['label'] ); ?></label>
<span class="egnitech-tooltip-wrap" tabindex="0"><span class="dashicons dashicons-info-outline"></span><span class="egnitech-tooltip-content"><?php echo esc_html( $google_tag['help'] ); ?></span></span>
</div>
<div class="egnitech-option-control">
<input type="text" id="<?php echo esc_attr( $google_tag['input_id'] ); ?>" name="<?php echo esc_attr( $google_tag['id_option'] ); ?>" value="<?php echo esc_attr( $google_tag['id_value'] ); ?>" placeholder="<?php echo esc_attr( $google_tag['placeholder'] ); ?>" class="egnitech-input" autocomplete="off" spellcheck="false" />
</div>
</div>
<div class="egnitech-option-row" data-google-tag="<?php echo esc_attr( $google_tag_key ); ?>" style="<?php echo $google_tag['shown'] ? '' : 'display:none;'; ?>">
<div class="egnitech-option-info egnitech-option-info-tip">
<label><?php esc_html_e( 'Load Type', 'egnitech-one' ); ?></label>
<span class="egnitech-tooltip-wrap" tabindex="0"><span class="dashicons dashicons-info-outline"></span><span class="egnitech-tooltip-content"><?php esc_html_e( 'When this tag starts loading. The order thank-you page always loads it at once, whichever you choose.', 'egnitech-one' ); ?></span></span>
</div>
<div class="egnitech-option-control">
<div class="egnitech-radio-group">
<?php foreach ( $google_tag_load_types as $load_value => $load_choice ) : ?>
<label class="egnitech-radio-label">
<input type="radio" name="<?php echo esc_attr( $google_tag['load_option'] ); ?>" value="<?php echo esc_attr( $load_value ); ?>" <?php checked( $load_value, $google_tag['load_value'] ); ?> />
<span class="egnitech-radio-btn egnitech-radio-btn-pill"><?php echo esc_html( $load_choice['label'] ); ?><span class="egnitech-tooltip-wrap"><span class="dashicons dashicons-info-outline"></span><span class="egnitech-tooltip-content"><?php echo esc_html( $load_choice['help'] ); ?></span></span></span>
</label>
<?php endforeach; ?>
</div>
</div>
</div>
<?php endforeach; ?>
<div class="egnitech-scripts-manager">
<div class="egnitech-scripts-header">
<h3><?php esc_html_e( 'Manage Code Snippets', 'egnitech-one' ); ?></h3>
<button type="button" class="egnitech-btn egnitech-btn-primary" id="egnitech_add_script_btn">
<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add New Snippet', 'egnitech-one' ); ?>
</button>
</div>

<div class="egnitech-scripts-list" id="egnitech_scripts_list">
<?php
if ( ! empty( $custom_scripts ) && is_array( $custom_scripts ) ) {
    foreach ( $custom_scripts as $index => $script ) {
        $id = 'script_' . $index . '_' . wp_rand( 1000, 9999 );
        $name = isset( $script['name'] ) ? $script['name'] : __( 'Unnamed Script', 'egnitech-one' );
        $location = isset( $script['location'] ) ? $script['location'] : 'header';
        $load_type = isset( $script['load_type'] ) ? $script['load_type'] : 'normal';
        $code = isset( $script['code'] ) ? $script['code'] : '';
        // If string 'true'/'false' accidentally saved or boolean
        $is_active = isset( $script['is_active'] ) ? filter_var( $script['is_active'], FILTER_VALIDATE_BOOLEAN ) : true;
        
        echo egnitech_one_generate_script_item_html(
            $id,
            $name,
            $location,
            $load_type,
            $code,
            $is_active,
            false
        );
    }
}
?>
</div>

<input type="hidden" name="egnitech_one_custom_scripts" id="egnitech_one_custom_scripts" value="<?php echo esc_attr( wp_json_encode( $custom_scripts ) ); ?>" />

</div> <!-- .egnitech-scripts-manager -->
</div> <!-- .egnitech-card-body -->
</div> <!-- .egnitech-card -->
</div> <!-- end tab-advanced -->

<!-- ==================== INTEGRATIONS TAB ==================== -->
<div id="tab-integrations" class="egnitech-tab-panel">
    <div class="egnitech-card">
        <div class="egnitech-card-header">
            <h2 class="egnitech-card-title"><?php esc_html_e( 'Cloudflare Turnstile', 'egnitech-one' ); ?></h2>
            <p class="egnitech-card-desc"><?php esc_html_e( 'Stop bots on the login, registration, lost-password and comment forms, and on the WooCommerce My Account forms. Create a widget under Turnstile in your Cloudflare dashboard to get the keys.', 'egnitech-one' ); ?></p>
        </div>
        <div class="egnitech-card-body">
            <div class="egnitech-option-row">
                <div class="egnitech-option-info">
                    <label><?php esc_html_e( 'Enable Turnstile', 'egnitech-one' ); ?></label>
                    <p class="description"><?php esc_html_e( 'Takes effect once both keys are saved. Any of those forms sent without a valid answer is refused, so test a login in a private window before you log out.', 'egnitech-one' ); ?></p>
                </div>
                <div class="egnitech-option-control">
                    <label class="egnitech-switch">
                        <input type="checkbox" name="egnitech_one_turnstile_enabled" id="egnitech_one_turnstile_enabled" value="yes" <?php checked( 'yes', $turnstile_enabled ); ?> />
                        <span class="egnitech-slider"></span>
                    </label>
                </div>
            </div>

            <div id="egnitech-turnstile-details" style="<?php echo 'yes' === $turnstile_enabled ? '' : 'display: none;'; ?>">
                <div class="egnitech-option-row">
                    <div class="egnitech-option-info">
                        <label><?php esc_html_e( 'Site Key', 'egnitech-one' ); ?></label>
                        <p class="description"><?php esc_html_e( 'Your Cloudflare Turnstile widget\'s Site Key.', 'egnitech-one' ); ?></p>
                    </div>
                    <div class="egnitech-option-control">
                        <input type="text" name="egnitech_one_turnstile_site_key" value="<?php echo esc_attr( $turnstile_site_key ); ?>" class="egnitech-input" />
                    </div>
                </div>

                <div class="egnitech-option-row">
                    <div class="egnitech-option-info">
                        <label><?php esc_html_e( 'Secret Key', 'egnitech-one' ); ?></label>
                        <p class="description"><?php esc_html_e( 'Your Cloudflare Turnstile widget\'s Secret Key.', 'egnitech-one' ); ?></p>
                    </div>
                    <div class="egnitech-option-control">
                        <input type="password" name="egnitech_one_turnstile_secret_key" value="" autocomplete="new-password" placeholder="<?php echo esc_attr( egnitech_one_secret_field_placeholder( 'egnitech_one_turnstile_secret_key' ) ); ?>" class="egnitech-input" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</div> <!-- end tab-integrations -->

<!-- ==================== SMTP SETTINGS TAB ==================== -->
<div id="tab-smtp" class="egnitech-tab-panel">
    <div class="egnitech-card">
        <div class="egnitech-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h2 class="egnitech-card-title"><?php esc_html_e( 'SMTP Configuration', 'egnitech-one' ); ?></h2>
                <p class="egnitech-card-desc"><?php esc_html_e( 'Configure an external SMTP server to send emails. This fixes issues when your server cannot send mail directly.', 'egnitech-one' ); ?></p>
            </div>
            <div class="egnitech-card-actions">
                <label class="egnitech-switch" title="<?php esc_attr_e( 'Enable SMTP', 'egnitech-one' ); ?>">
                    <input type="checkbox" name="egnitech_one_smtp_enabled" id="egnitech_one_smtp_enabled" value="yes" <?php checked( 'yes', $smtp_enabled ); ?> data-toggle-target="#egnitech-smtp-details" />
                    <span class="egnitech-slider"></span>
                </label>
            </div>
        </div>
        <div class="egnitech-card-body" id="egnitech-smtp-details" style="<?php echo 'yes' === $smtp_enabled ? '' : 'display: none;'; ?>">
            <div class="egnitech-option-row">
                <div class="egnitech-option-info">
                    <label><?php esc_html_e( 'SMTP Host', 'egnitech-one' ); ?></label>
                    <p class="description"><?php esc_html_e( 'e.g., smtp.gmail.com or smtp.sendgrid.net', 'egnitech-one' ); ?></p>
                </div>
                <div class="egnitech-option-control">
                    <input type="text" name="egnitech_one_smtp_host" value="<?php echo esc_attr( $smtp_host ); ?>" class="egnitech-input" placeholder="smtp.example.com" />
                </div>
            </div>

            <div class="egnitech-option-row">
                <div class="egnitech-option-info">
                    <label><?php esc_html_e( 'SMTP Port', 'egnitech-one' ); ?></label>
                    <p class="description"><?php esc_html_e( 'Typically 587 for TLS, 465 for SSL, or 25.', 'egnitech-one' ); ?></p>
                </div>
                <div class="egnitech-option-control">
                    <input type="number" name="egnitech_one_smtp_port" value="<?php echo esc_attr( $smtp_port ); ?>" class="egnitech-input" />
                </div>
            </div>

            <div class="egnitech-option-row">
                <div class="egnitech-option-info">
                    <label><?php esc_html_e( 'Encryption', 'egnitech-one' ); ?></label>
                </div>
                <div class="egnitech-option-control">
                    <select name="egnitech_one_smtp_encryption" class="egnitech-input">
                        <option value="none" <?php selected( 'none', $smtp_encryption ); ?>><?php esc_html_e( 'None', 'egnitech-one' ); ?></option>
                        <option value="ssl" <?php selected( 'ssl', $smtp_encryption ); ?>><?php esc_html_e( 'SSL', 'egnitech-one' ); ?></option>
                        <option value="tls" <?php selected( 'tls', $smtp_encryption ); ?>><?php esc_html_e( 'TLS', 'egnitech-one' ); ?></option>
                    </select>
                </div>
            </div>

            <div class="egnitech-option-row">
                <div class="egnitech-option-info">
                    <label><?php esc_html_e( 'Authentication', 'egnitech-one' ); ?></label>
                </div>
                <div class="egnitech-option-control">
                    <label class="egnitech-switch">
                        <input type="checkbox" name="egnitech_one_smtp_auth" value="yes" <?php checked( 'yes', $smtp_auth ); ?> />
                        <span class="egnitech-slider"></span>
                    </label>
                </div>
            </div>

            <div class="egnitech-option-row">
                <div class="egnitech-option-info">
                    <label><?php esc_html_e( 'SMTP Username', 'egnitech-one' ); ?></label>
                </div>
                <div class="egnitech-option-control">
                    <input type="text" name="egnitech_one_smtp_username" value="<?php echo esc_attr( $smtp_username ); ?>" class="egnitech-input" />
                </div>
            </div>

            <div class="egnitech-option-row">
                <div class="egnitech-option-info">
                    <label><?php esc_html_e( 'SMTP Password', 'egnitech-one' ); ?></label>
                </div>
                <div class="egnitech-option-control">
                    <input type="password" name="egnitech_one_smtp_password" value="" autocomplete="new-password" placeholder="<?php echo esc_attr( egnitech_one_secret_field_placeholder( 'egnitech_one_smtp_password' ) ); ?>" class="egnitech-input" />
                </div>
            </div>
        </div>
    </div>

    <div class="egnitech-card">
        <div class="egnitech-card-header">
            <h2 class="egnitech-card-title"><?php esc_html_e( 'Sender Information', 'egnitech-one' ); ?></h2>
            <p class="egnitech-card-desc"><?php esc_html_e( 'Configure the "From" address for all outgoing emails.', 'egnitech-one' ); ?></p>
        </div>
        <div class="egnitech-card-body">
            <div class="egnitech-option-row">
                <div class="egnitech-option-info">
                    <label><?php esc_html_e( 'From Email', 'egnitech-one' ); ?></label>
                    <p class="description"><?php esc_html_e( 'Emails will appear to be sent from this address.', 'egnitech-one' ); ?></p>
                </div>
                <div class="egnitech-option-control">
                    <input type="email" name="egnitech_one_smtp_from_email" value="<?php echo esc_attr( $smtp_from_email ); ?>" class="egnitech-input" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" />
                </div>
            </div>

            <div class="egnitech-option-row">
                <div class="egnitech-option-info">
                    <label><?php esc_html_e( 'From Name', 'egnitech-one' ); ?></label>
                </div>
                <div class="egnitech-option-control">
                    <input type="text" name="egnitech_one_smtp_from_name" value="<?php echo esc_attr( $smtp_from_name ); ?>" class="egnitech-input" />
                </div>
            </div>
        </div>
    </div>
</div> <!-- end tab-smtp -->

<?php if ( egnitech_one_is_nginx() ) : ?>
<!-- ==================== FASTCGI CACHE TAB ==================== -->
<div id="tab-fastcgi" class="egnitech-tab-panel">
    <div class="egnitech-card">
        <div class="egnitech-card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h2 class="egnitech-card-title"><?php esc_html_e( 'FastCGI Cache Settings', 'egnitech-one' ); ?></h2>
                <p class="egnitech-card-desc"><?php esc_html_e( 'Configure FastCGI caching parameters. This tab is visible because Nginx is detected as the web server.', 'egnitech-one' ); ?></p>
            </div>
            <div class="egnitech-card-actions">
                <label class="egnitech-switch" title="<?php esc_attr_e( 'Enable FastCGI Cache Settings', 'egnitech-one' ); ?>">
                    <input type="checkbox" name="egnitech_one_fastcgi_cache_enabled" id="egnitech_one_fastcgi_cache_enabled" value="yes" <?php checked( 'yes', $fastcgi_cache_enabled ); ?> data-toggle-target="#egnitech-fastcgi-details" />
                    <span class="egnitech-slider"></span>
                </label>
            </div>
        </div>
        
        <div class="egnitech-card-body">
            <!-- Server Status Information -->
            <div class="egnitech-option-row">
                <div class="egnitech-option-info">
                    <label><?php esc_html_e( 'Environment Detection', 'egnitech-one' ); ?></label>
                    <p class="description"><?php esc_html_e( 'Detected web server parameters.', 'egnitech-one' ); ?></p>
                </div>
                <div class="egnitech-option-control">
                    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                        <span class="egnitech-highlight-badge highlight-location" style="background: var(--egnitech-success); color: #fff; border: none; padding: 4px 10px; font-weight: 600;">
                            <?php esc_html_e( 'Server: Nginx', 'egnitech-one' ); ?>
                        </span>
                        <?php if ( egnitech_one_is_fastcgi_active() ) : ?>
                            <span class="egnitech-highlight-badge highlight-load" style="background: var(--egnitech-success); color: #fff; border: none; padding: 4px 10px; font-weight: 600;">
                                <?php printf( esc_html__( 'FastCGI: Active (%s)', 'egnitech-one' ), esc_html( php_sapi_name() ) ); ?>
                            </span>
                        <?php else : ?>
                            <span class="egnitech-highlight-badge highlight-load" style="background: var(--egnitech-danger); color: #fff; border: none; padding: 4px 10px; font-weight: 600;">
                                <?php printf( esc_html__( 'FastCGI: Inactive (%s)', 'egnitech-one' ), esc_html( php_sapi_name() ) ); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div id="egnitech-fastcgi-details" style="<?php echo 'yes' === $fastcgi_cache_enabled ? '' : 'display: none;'; ?>">
                <!-- Purge Method -->
                <div class="egnitech-option-row">
                    <div class="egnitech-option-info">
                        <label><?php esc_html_e( 'Purge Method', 'egnitech-one' ); ?></label>
                        <p class="description"><?php esc_html_e( 'Choose how cache purging will occur when site updates are made.', 'egnitech-one' ); ?></p>
                    </div>
                    <div class="egnitech-option-control">
                        <select name="egnitech_one_fastcgi_purge_method" id="egnitech_one_fastcgi_purge_method" class="egnitech-input">
                            <option value="filesystem" <?php selected( 'filesystem', $fastcgi_purge_method ); ?>><?php esc_html_e( 'Direct Filesystem Deletion', 'egnitech-one' ); ?></option>
                            <option value="http_purge" <?php selected( 'http_purge', $fastcgi_purge_method ); ?>><?php esc_html_e( 'HTTP PURGE Request', 'egnitech-one' ); ?></option>
                        </select>
                    </div>
                </div>

                <!-- Cache Path -->
                <div class="egnitech-option-row" id="egnitech-fastcgi-path-row" style="<?php echo 'filesystem' === $fastcgi_purge_method ? '' : 'display: none;'; ?>">
                    <div class="egnitech-option-info">
                        <label><?php esc_html_e( 'Cache Directory Path', 'egnitech-one' ); ?></label>
                        <?php $domain_name = egnitech_one_get_current_host(); ?>
                        <p class="description"><?php printf( esc_html__( 'The absolute path to the Nginx fastcgi_cache_path directory (e.g. /var/cache/nginx/%s). Must match your nginx.conf.', 'egnitech-one' ), esc_html( $domain_name ) ); ?></p>
                    </div>
                    <div class="egnitech-option-control">
                        <input type="text" name="egnitech_one_fastcgi_cache_path" value="<?php echo esc_attr( $fastcgi_cache_path ); ?>" class="egnitech-input" placeholder="/var/cache/nginx/<?php echo esc_attr( $domain_name ); ?>" />
                        <p class="description" style="margin-top: 6px; font-style: italic;">
                            <?php printf( esc_html__( 'Tip: If the default path above doesn\'t work, try using: %s', 'egnitech-one' ), '<code>/var/cache/nginx-fastcgi/' . esc_html( $domain_name ) . '</code>' ); ?>
                        </p>
                        
                        <!-- Real-time directory validation -->
                        <div style="margin-top: 12px;">
                            <?php
                            if ( empty( $fastcgi_cache_path ) ) {
                                echo '<span style="color: var(--egnitech-text-muted); font-size: 13px; font-weight: 500;">' . esc_html__( 'Please enter a path.', 'egnitech-one' ) . '</span>';
                            } elseif ( ! is_dir( $fastcgi_cache_path ) ) {
                                echo '<span style="color: var(--egnitech-danger); font-size: 13px; font-weight: 500;"><span class="dashicons dashicons-warning" style="font-size: 16px; width: 16px; height: 16px; vertical-align: text-bottom;"></span> ' . esc_html__( 'Directory does not exist.', 'egnitech-one' ) . '</span>';
                            } elseif ( ! is_writable( $fastcgi_cache_path ) ) {
                                echo '<span style="color: var(--egnitech-danger); font-size: 13px; font-weight: 500;"><span class="dashicons dashicons-lock" style="font-size: 16px; width: 16px; height: 16px; vertical-align: text-bottom;"></span> ' . esc_html__( 'Directory is not writable by the PHP process (permission denied).', 'egnitech-one' ) . '</span>';
                            } else {
                                echo '<span style="color: var(--egnitech-success); font-size: 13px; font-weight: 500;"><span class="dashicons dashicons-yes-alt" style="font-size: 16px; width: 16px; height: 16px; vertical-align: text-bottom; color: var(--egnitech-success);"></span> ' . esc_html__( 'Directory exists and is writable.', 'egnitech-one' ) . '</span>';
                            }
                            ?>
                        </div>
                    </div>
                </div>

                <!-- HTTP Purge configuration helper warning -->
                <div class="egnitech-option-row" id="egnitech-fastcgi-http-purge-row" style="<?php echo 'http_purge' === $fastcgi_purge_method ? '' : 'display: none;'; ?>">
                    <div class="egnitech-option-info">
                        <label><?php esc_html_e( 'Nginx PURGE Configuration Needed', 'egnitech-one' ); ?></label>
                        <p class="description"><?php esc_html_e( 'Required Nginx settings for HTTP Purge.', 'egnitech-one' ); ?></p>
                    </div>
                    <div class="egnitech-option-control">
                        <div style="background: rgba(0, 0, 0, 0.02); border: 1px solid var(--egnitech-border); border-radius: var(--egnitech-radius-md); padding: var(--egnitech-spacing-md); max-width: 500px;">
                            <p style="font-size: 13px; margin-bottom: 8px; font-weight: 500; color: var(--egnitech-text-main);">
                                <span class="dashicons dashicons-info" style="font-size: 16px; width: 16px; height: 16px; vertical-align: text-bottom; color: var(--egnitech-accent);"></span>
                                <?php esc_html_e( 'Make sure Nginx supports PURGE requests. Your Nginx configuration should include a block similar to:', 'egnitech-one' ); ?>
                            </p>
                            <pre style="font-family: var(--egnitech-font-mono); font-size: 11px; background: #fff; padding: 10px; border-radius: var(--egnitech-radius-sm); border: 1px solid var(--egnitech-border); overflow-x: auto; margin: 0; color: #475569;">
location ~ /purge(/.*) {
    allow 127.0.0.1;
    deny all;
    fastcgi_cache_purge WORDPRESS "$scheme$request_method$host$1";
}</pre>
                            <p style="font-size: 12px; margin-top: 8px; color: var(--egnitech-text-muted); font-style: italic;">
                                <?php esc_html_e( 'Note: If Nginx is not compiled with ngx_cache_purge module, HTTP PURGE requests will fail (return 404/405).', 'egnitech-one' ); ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Cache Size -->
                <div class="egnitech-option-row">
                    <div class="egnitech-option-info">
                        <label><?php esc_html_e( 'Cache Size', 'egnitech-one' ); ?></label>
                        <p class="description"><?php esc_html_e( 'The total size of the FastCGI cache files belonging to this site.', 'egnitech-one' ); ?></p>
                    </div>
                    <div class="egnitech-option-control">
                        <?php
                        $size_info = egnitech_one_get_site_cache_size( false );
                        $formatted_size = ( $size_info['bytes'] === -1 ) ? __( 'Not calculated', 'egnitech-one' ) : $size_info['formatted'];
                        ?>
                        <span style="font-size: 16px; font-weight: 600; margin-right: 12px;" id="egnitech-fastcgi-cache-size-val">
                            <?php echo esc_html( $formatted_size ); ?>
                        </span>
                        <button type="button" id="egnitech-recalculate-fastcgi-cache-size-btn" class="egnitech-btn" style="background: rgba(0,0,0,0.05); color: var(--egnitech-text-main); border: 1px solid var(--egnitech-border);" data-nonce="<?php echo esc_attr( wp_create_nonce( 'egnitech_one_clear_cache_nonce' ) ); ?>">
                            <span class="dashicons dashicons-update" style="vertical-align: text-bottom; margin-right: 4px;"></span>
                            <?php esc_html_e( 'Calculate Cache Size', 'egnitech-one' ); ?>
                        </button>
                    </div>
                </div>

                <!-- Manual Cache Purge -->
                <div class="egnitech-option-row">
                    <div class="egnitech-option-info">
                        <label><?php esc_html_e( 'Manual Purge', 'egnitech-one' ); ?></label>
                        <p class="description"><?php esc_html_e( 'Purge the FastCGI cache manually. Only cache files matching this site\'s domain will be deleted.', 'egnitech-one' ); ?></p>
                    </div>
                    <div class="egnitech-option-control">
                        <button type="button" id="egnitech-clear-fastcgi-cache-btn" class="egnitech-btn egnitech-btn-danger" data-nonce="<?php echo esc_attr( wp_create_nonce( 'egnitech_one_clear_cache_nonce' ) ); ?>">
                            <span class="dashicons dashicons-trash" style="vertical-align: text-bottom; margin-right: 4px;"></span>
                            <?php esc_html_e( 'Clear Entire FastCGI Cache', 'egnitech-one' ); ?>
                        </button>
                        <span id="egnitech-clear-cache-status" style="margin-left: 12px; font-weight: 500; font-size: 13px;"></span>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div> <!-- end tab-fastcgi -->
<?php endif; ?>

<!-- Persistent Save Bar -->
<div class="egnitech-options-footer">
<button type="submit" name="submit" id="submit" class="egnitech-btn egnitech-btn-primary egnitech-btn-large">
<?php esc_html_e( 'Save All Changes', 'egnitech-one' ); ?>
</button>
</div>

</form>
</div>
</div>
</div>
<?php
}
/**
 * AJAX handler for generating a new script item dynamically.
 */
function egnitech_one_ajax_get_new_script_html(): void {
    check_ajax_referer( 'egnitech_scripts_nonce', 'nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => __( 'Permission denied.', 'egnitech-one' ) ) );
    }

    $script_id = isset( $_POST['script_id'] ) ? sanitize_text_field( wp_unslash( $_POST['script_id'] ) ) : (string) time();
    $name      = __( 'New Script', 'egnitech-one' );

    $html = egnitech_one_generate_script_item_html(
        $script_id,
        $name,
        'header',       // Default location
        'normal',       // Default load type
        '',             // Empty code
        true,           // Active
        true            // Expanded
    );

    wp_send_json_success( array( 'html' => $html ) );
}
add_action( 'wp_ajax_egnitech_one_get_new_script_html', 'egnitech_one_ajax_get_new_script_html' );

