<?php
declare(strict_types=1);

/**
 * Theme Options > Analytics & code: the Visitor journeys card. Its two settings are registered in
 * inc/admin-options.php.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parameters that give the campaign's and the ad's name, for each platform's own field. The platform
 * fills in the words in braces, and none starts with "?": the platforms add that themselves.
 *
 * @return array<string, array{where: string, tag: string}>
 */
function egnitech_one_ad_tags(): array {
	return array(
		'Taboola'              => array(
			'where' => __( 'In Taboola: the campaign\'s tracking code.', 'egnitech-one' ),
			'tag'   => 'utm_source=taboola&utm_medium=cpc&utm_campaign={campaign_name}&utm_content={title}&utm_term={site}',
		),
		'Facebook / Instagram' => array(
			'where' => __( 'In Ads Manager: each ad, under Tracking > URL parameters.', 'egnitech-one' ),
			'tag'   => 'utm_source=facebook&utm_medium=paid_social&utm_campaign={{campaign.name}}&utm_content={{ad.name}}&utm_term={{adset.name}}',
		),
		'Google Ads'           => array(
			'where' => __( 'In Google Ads: the account settings, Final URL suffix. Google gives numbers for the campaign and the ad, not their names.', 'egnitech-one' ),
			'tag'   => 'utm_source=google&utm_medium=cpc&utm_campaign={campaignid}&utm_content={creative}&utm_term={keyword}',
		),
	);
}

/**
 * Print the Visitor journeys card.
 */
function egnitech_one_render_journeys_card(): void {
	$is_on = array( EGNITECH_ONE_JOURNEYS_OPTION => array( 'yes' ) );
	/* translators: %d: number of days. */
	$help = esc_html( sprintf( __( 'Uses one cookie of your own, kept for %d days after the last visit. You and your team are not recorded while logged in to WordPress, so try it on a phone or in a browser that is not logged in.', 'egnitech-one' ), EGNITECH_ONE_VISITOR_COOKIE_DAYS ) );
	if ( egnitech_one_journeys_are_ready() ) {
		$help .= sprintf(
			' <a href="%1$s">%2$s</a> &middot; <a href="%3$s">%4$s</a>',
			esc_url( egnitech_one_journeys_url() ),
			esc_html__( 'Open the report', 'egnitech-one' ),
			esc_url( admin_url( 'options-privacy.php?tab=policyguide' ) ),
			esc_html__( 'Words for your privacy policy', 'egnitech-one' )
		);
	}

	egnitech_one_card_start( __( 'Visitor journeys', 'egnitech-one' ), __( 'Shows the ads and pages behind each order: every visit a buyer made, from the first ad they clicked to the sale. It is kept in your own database and sent to nobody.', 'egnitech-one' ) );
	egnitech_one_switch_setting(
		EGNITECH_ONE_JOURNEYS_OPTION,
		array(
			'title' => __( 'Record visitor journeys', 'egnitech-one' ),
			'help'  => $help,
			'words' => __( 'attribution tracking utm source ads conversions sales path funnel first click last click cookie session landing page report taboola facebook google', 'egnitech-one' ),
		)
	);
	egnitech_one_setting(
		array(
			'id'    => egnitech_one_setting_id( EGNITECH_ONE_AD_PLATFORMS_OPTION ),
			'title' => __( 'Your ad platforms', 'egnitech-one' ),
			'help'  => __( 'Choose a parameter for each platform, for example <code>tclid</code> for Taboola. Write it here, and add it to the end of your landing page\'s address in the ad, like <code>/your-page/?tclid=1</code>. Every visit that arrives with it is counted for that platform. There is no code to paste. The parameters Google, Taboola and Facebook add to their clicks are already here.', 'egnitech-one' ),
			'words' => __( 'taboola google ads facebook instagram meta outbrain url parameters landing page address gclid fbclid tblci utm source platform', 'egnitech-one' ),
			'wide'  => true,
			'needs' => $is_on,
		),
		static function (): void {
			?>
			<div class="egnitech-platforms">
				<div class="egnitech-platforms__list">
					<?php
					foreach ( egnitech_one_ad_platforms() as $index => $platform ) {
						egnitech_one_render_ad_platform( (string) $index, $platform );
					}
					?>
				</div>
				<button type="button" class="egnitech-btn egnitech-platforms__add"><?php echo egnitech_one_options_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?><?php esc_html_e( 'Add platform', 'egnitech-one' ); ?></button>
				<template>
					<?php
					egnitech_one_render_ad_platform(
						'__INDEX__',
						array(
							'name'       => '',
							'parameters' => '',
						)
					);
					?>
				</template>
			</div>
			<p class="egnitech-setting__help">
				<?php echo wp_kses( __( 'Give your own parameter the same value in every ad, such as <code>1</code>, so that the page can come from the cache. Put a comma between several parameters: any one of them is enough. <code>utm_source=taboola</code> asks for exactly that value, and parts joined by <code>&amp;</code> are all needed. The first platform that fits gets the visit. Facebook adds <code>fbclid</code> to links in unpaid posts too. Delete every platform and save to get the theme\'s own list back.', 'egnitech-one' ), array( 'code' => array() ) ); ?>
			</p>
			<?php
		}
	);
	egnitech_one_setting(
		array(
			'id'    => 'setting-ad-tags',
			'title' => __( 'Campaign and ad names (optional)', 'egnitech-one' ),
			'help'  => __( 'The parameter above tells the report which platform sent a visitor. To see the campaign, the ad and the site or keyword as well, add these to the address too, or paste them into the platform\'s own field for it. The platform fills in the words in braces. Click a line to select it.', 'egnitech-one' ),
			'words' => __( 'utm tags campaign tracking code url parameters final url suffix taboola facebook google', 'egnitech-one' ),
			'wide'  => true,
			'needs' => $is_on,
		),
		static function (): void {
			?>
			<dl class="egnitech-ad-tags">
				<?php foreach ( egnitech_one_ad_tags() as $platform => $details ) : ?>
					<div>
						<dt><?php echo esc_html( $platform ); ?></dt>
						<dd><?php echo esc_html( $details['where'] ); ?></dd>
						<dd><code><?php echo esc_html( $details['tag'] ); ?></code></dd>
					</div>
				<?php endforeach; ?>
			</dl>
			<?php
		}
	);
	egnitech_one_card_end();
}

/**
 * Print one platform. Also printed once inside the <template>, with index "__INDEX__".
 *
 * @param string                                  $index    Keeps the rows apart.
 * @param array{name: string, parameters: string} $platform The platform.
 */
function egnitech_one_render_ad_platform( string $index, array $platform ): void {
	$name = EGNITECH_ONE_AD_PLATFORMS_OPTION . "[{$index}]";
	?>
	<div class="egnitech-platform">
		<label>
			<span class="egnitech-field__label"><?php esc_html_e( 'Platform', 'egnitech-one' ); ?></span>
			<input type="text" class="egnitech-input" name="<?php echo esc_attr( "{$name}[name]" ); ?>" value="<?php echo esc_attr( $platform['name'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Outbrain', 'egnitech-one' ); ?>" maxlength="100" />
		</label>
		<label>
			<span class="egnitech-field__label"><?php esc_html_e( 'Parameters in the address', 'egnitech-one' ); ?></span>
			<textarea class="egnitech-input egnitech-input--code" name="<?php echo esc_attr( "{$name}[parameters]" ); ?>" rows="1" spellcheck="false" autocapitalize="off" placeholder="utm_source=outbrain"><?php echo esc_textarea( $platform['parameters'] ); ?></textarea>
		</label>
		<button type="button" class="egnitech-btn egnitech-btn--quiet egnitech-btn--icon egnitech-platform__delete" aria-label="<?php esc_attr_e( 'Delete platform', 'egnitech-one' ); ?>" title="<?php esc_attr_e( 'Delete platform', 'egnitech-one' ); ?>"><?php echo egnitech_one_options_icon( 'bin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></button>
	</div>
	<?php
}

/**
 * Offer words for the site's privacy policy, in WordPress's own guide (Settings > Privacy).
 */
function egnitech_one_suggest_journeys_policy(): void {
	if ( ! egnitech_one_journeys_are_on() ) {
		return;
	}
	wp_add_privacy_policy_content(
		'EgniTech One',
		wpautop(
			sprintf(
				/* translators: 1: name of the cookie, 2: days the cookie lasts, 3: days the record is kept. */
				esc_html__( 'We set one cookie of our own, called %1$s, which holds a random number and lasts %2$d days. It lets us see which advertisement or website you came from, which pages of our shop you opened and whether you placed an order, so that we know which advertising works. We keep this record for %3$d days after your last visit, and with your order if you place one. We do not share it with anyone.', 'egnitech-one' ),
				EGNITECH_ONE_VISITOR_COOKIE,
				EGNITECH_ONE_VISITOR_COOKIE_DAYS,
				EGNITECH_ONE_JOURNEY_DAYS
			)
		)
	);
}
add_action( 'admin_init', 'egnitech_one_suggest_journeys_policy' );
