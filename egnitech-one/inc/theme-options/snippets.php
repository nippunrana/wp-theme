<?php
declare(strict_types=1);

/**
 * Theme Options > Analytics & code: the code snippets card. The front-end output is in
 * inc/custom-scripts.php.
 *
 * Nothing in a snippet's row is saved by its own name. assets/js/admin-options-fields.js writes the
 * whole list, as JSON, into the one hidden field at the end.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where a snippet can go, and when it can load.
 *
 * @return array{location: array<string, array{label: string, short: string, help: string}>, load_type: array<string, array{label: string, short: string, help: string}>}
 */
function egnitech_one_snippet_choices(): array {
	return array(
		'location'  => array(
			'header' => array( 'label' => __( 'Header (<head>)', 'egnitech-one' ), 'short' => __( 'Header', 'egnitech-one' ), 'help' => __( 'Best for analytics, Search Console and other proof-of-ownership tags.', 'egnitech-one' ) ),
			'footer' => array( 'label' => __( 'Footer (before </body>)', 'egnitech-one' ), 'short' => __( 'Footer', 'egnitech-one' ), 'help' => __( 'Best for live chat and heavy scripts that should not hold the page up.', 'egnitech-one' ) ),
		),
		'load_type' => array(
			'normal'     => array( 'label' => __( 'With the page', 'egnitech-one' ), 'short' => __( 'With the page', 'egnitech-one' ), 'help' => __( 'Runs along with the site\'s own code. Can slow the site down.', 'egnitech-one' ) ),
			'after_dom'  => array( 'label' => __( 'Right after the page', 'egnitech-one' ), 'short' => __( 'Right after the page', 'egnitech-one' ), 'help' => __( 'Runs after your content, which keeps the site fast.', 'egnitech-one' ) ),
			'delayed_3s' => array( 'label' => __( '3 seconds later', 'egnitech-one' ), 'short' => __( '3 seconds later', 'egnitech-one' ), 'help' => __( 'Fastest page. Ads or strict tracking pixels may lose data or break their terms when delayed: check their documentation first.', 'egnitech-one' ) ),
		),
	);
}

/**
 * The saved snippets.
 *
 * @return list<array{name: string, location: string, load_type: string, code: string, is_active: bool}>
 */
function egnitech_one_saved_snippets(): array {
	$snippets = array();
	foreach ( (array) json_decode( (string) get_option( 'egnitech_one_custom_scripts' ), true ) as $snippet ) {
		$snippets[] = array(
			'name'      => (string) ( $snippet['name'] ?? __( 'Unnamed snippet', 'egnitech-one' ) ),
			'location'  => (string) ( $snippet['location'] ?? 'header' ),
			'load_type' => (string) ( $snippet['load_type'] ?? 'normal' ),
			'code'      => (string) ( $snippet['code'] ?? '' ),
			'is_active' => filter_var( $snippet['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN ),
		);
	}
	return $snippets;
}

/**
 * Print the code snippets card.
 */
function egnitech_one_render_snippets_card(): void {
	$snippets = egnitech_one_saved_snippets();

	egnitech_one_card_start( __( 'Your own code', 'egnitech-one' ), __( 'Code that another service asks you to paste into your site, such as Search Console, a chat window or a Meta pixel. It is printed on every page exactly as you type it.', 'egnitech-one' ) );
	egnitech_one_setting(
		array(
			'id'    => 'setting-snippets',
			'title' => __( 'Code snippets', 'egnitech-one' ),
			'words' => __( 'custom scripts custom code header footer javascript html facebook meta pixel search console chat widget verification', 'egnitech-one' ),
			'wide'  => true,
		),
		static function () use ( $snippets ): void {
			?>
			<div class="egnitech-snippets<?php echo $snippets ? '' : ' is-empty'; ?>">
				<div class="egnitech-snippets__list">
					<?php
					foreach ( $snippets as $index => $snippet ) {
						egnitech_one_render_snippet( (string) $index, $snippet );
					}
					?>
				</div>
				<p class="egnitech-snippets__empty"><?php esc_html_e( 'No snippets yet.', 'egnitech-one' ); ?></p>
				<button type="button" class="egnitech-btn egnitech-snippets__add"><?php echo egnitech_one_options_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?><?php esc_html_e( 'Add snippet', 'egnitech-one' ); ?></button>
				<input type="hidden" name="egnitech_one_custom_scripts" id="egnitech_one_custom_scripts" value="<?php echo esc_attr( (string) wp_json_encode( $snippets ) ); ?>" />
				<template class="egnitech-snippets__template">
					<?php
					egnitech_one_render_snippet(
						'__INDEX__',
						array(
							'name'      => '',
							'location'  => 'header',
							'load_type' => 'normal',
							'code'      => '',
							'is_active' => true,
						)
					);
					?>
				</template>
			</div>
			<?php
		}
	);
	egnitech_one_card_end();
}

/**
 * Print one snippet. Also printed once inside the <template>, open, with index "__INDEX__".
 *
 * @param string $index   Keeps each snippet's radio buttons apart.
 * @param array{name: string, location: string, load_type: string, code: string, is_active: bool} $snippet The snippet.
 */
function egnitech_one_render_snippet( string $index, array $snippet ): void {
	$choices = egnitech_one_snippet_choices();
	$labels  = array(
		'location'  => __( 'Where it goes', 'egnitech-one' ),
		'load_type' => __( 'When it runs', 'egnitech-one' ),
	);
	?>
	<div class="egnitech-snippet">
		<?php // Outside <details>, whose contents are gone while it is closed. ?>
		<input type="checkbox" class="egnitech-switch egnitech-snippet__active" aria-label="<?php esc_attr_e( 'Run this snippet', 'egnitech-one' ); ?>" <?php checked( $snippet['is_active'] ); ?> />
		<details<?php echo '__INDEX__' === $index ? ' open' : ''; ?>>
		<summary class="egnitech-snippet__head">
			<?php echo egnitech_one_options_icon( 'open' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>
			<span class="egnitech-snippet__name"><?php echo esc_html( '' !== $snippet['name'] ? $snippet['name'] : __( 'New snippet', 'egnitech-one' ) ); ?></span>
			<span class="egnitech-tag" data-shows="location"><?php echo esc_html( $choices['location'][ $snippet['location'] ]['short'] ?? $snippet['location'] ); ?></span>
			<span class="egnitech-tag" data-shows="load_type"><?php echo esc_html( $choices['load_type'][ $snippet['load_type'] ]['short'] ?? $snippet['load_type'] ); ?></span>
		</summary>
		<div class="egnitech-snippet__body">
			<label class="egnitech-field">
				<span class="egnitech-field__label"><?php esc_html_e( 'Name', 'egnitech-one' ); ?></span>
				<input type="text" class="egnitech-input egnitech-snippet__name-field" value="<?php echo esc_attr( $snippet['name'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Search Console', 'egnitech-one' ); ?>" />
			</label>
			<?php foreach ( $choices as $field => $options ) : ?>
				<div class="egnitech-field" role="group" aria-label="<?php echo esc_attr( $labels[ $field ] ); ?>" data-field="<?php echo esc_attr( $field ); ?>">
					<span class="egnitech-field__label"><?php echo esc_html( $labels[ $field ] ); ?></span>
					<?php egnitech_one_choices( "{$field}_{$index}", $options, $snippet[ $field ] ); ?>
				</div>
			<?php endforeach; ?>
			<label class="egnitech-field">
				<span class="egnitech-field__label"><?php esc_html_e( 'Code', 'egnitech-one' ); ?></span>
				<textarea class="egnitech-input egnitech-input--code egnitech-snippet__code" rows="6" spellcheck="false"><?php echo esc_textarea( $snippet['code'] ); ?></textarea>
			</label>
		</div>
		</details>
		<button type="button" class="egnitech-btn egnitech-btn--quiet egnitech-btn--icon egnitech-snippet__delete" aria-label="<?php esc_attr_e( 'Delete snippet', 'egnitech-one' ); ?>" title="<?php esc_attr_e( 'Delete snippet', 'egnitech-one' ); ?>"><?php echo egnitech_one_options_icon( 'bin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></button>
	</div>
	<?php
}
