<?php
declare(strict_types=1);

/**
 * Theme Options building blocks: cards, settings and their controls.
 *
 * Every setting is printed by egnitech_one_setting(). Its title, help text and search words are all
 * the page's search has to go on (assets/js/admin-options-search.js), so a setting printed any other
 * way cannot be found.
 *
 * Values are read with get_option() and no fallback: on this page WordPress then returns the default
 * given to register_setting() in inc/admin-options.php, so a default is not repeated here.
 *
 * @package EgniTech_One
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML attributes, escaped. True prints the bare name; false and null leave the attribute out.
 *
 * @param array<string, string|int|float|bool|null> $attributes Name => value.
 */
function egnitech_one_attributes( array $attributes ): string {
	$html = '';
	foreach ( $attributes as $name => $value ) {
		if ( true === $value ) {
			$html .= ' ' . $name;
		} elseif ( false !== $value && null !== $value ) {
			$html .= ' ' . $name . '="' . esc_attr( (string) $value ) . '"';
		}
	}
	return $html;
}

/**
 * Start a card: settings that belong together.
 */
function egnitech_one_card_start( string $title, string $help = '' ): void {
	?>
	<div class="egnitech-card">
		<div class="egnitech-card__head">
			<h3 class="egnitech-card__title"><?php echo esc_html( $title ); ?></h3>
			<?php if ( '' !== $help ) : ?>
				<p class="egnitech-card__help"><?php echo esc_html( $help ); ?></p>
			<?php endif; ?>
		</div>
	<?php
}

/**
 * End a card.
 */
function egnitech_one_card_end(): void {
	echo '</div>';
}

/**
 * The id of an option's setting on the page, which is also its address: "setting-sticky-header".
 */
function egnitech_one_setting_id( string $option ): string {
	return 'setting-' . str_replace( '_', '-', (string) preg_replace( '/^egnitech_one_(woocommerce_)?/', '', $option ) );
}

/**
 * Whether the fields a setting depends on hold a value that calls for it.
 *
 * @param array<string, list<string>> $needs Option => the values that show the setting.
 */
function egnitech_one_setting_is_shown( array $needs ): bool {
	foreach ( $needs as $option => $values ) {
		$value = 'egnitech_one_google_tags' === $option ? egnitech_one_google_tags_choice() : get_option( $option );
		if ( ! in_array( $value, $values, true ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Print one setting: its name and help text, and the control beside or below them.
 *
 * A setting that is not needed is hidden, never left out and never disabled: a field the form does
 * not send is blanked on save.
 *
 * @param array{id: string, title: string, help?: string, words?: string, for?: string, wide?: bool, needs?: array<string, list<string>>} $setting
 *        help:  plain text, or HTML the caller has escaped (only <code> and <a> get through).
 *        words: other names people may search for.
 *        for:   id of the one control the title names; leave out when there are several.
 *        wide:  put the control under the text.
 *        needs: show it only while these options hold one of these values.
 * @param callable(): void $control Prints the control.
 */
function egnitech_one_setting( array $setting, callable $control ): void {
	$id    = $setting['id'];
	$needs = $setting['needs'] ?? array();
	$help  = $setting['help'] ?? '';
	$attrs = array(
		'class'           => 'egnitech-setting' . ( empty( $setting['wide'] ) ? '' : ' egnitech-setting--wide' ),
		'id'              => $id,
		'role'            => 'group',
		'aria-labelledby' => $id . '-title',
		'tabindex'        => '-1',
		'data-words'      => $setting['words'] ?? null,
		'data-needs'      => $needs ? (string) wp_json_encode( $needs ) : null,
		'hidden'          => ! egnitech_one_setting_is_shown( $needs ),
	);
	$title = isset( $setting['for'] ) ? array( 'label', array( 'for' => $setting['for'] ) ) : array( 'span', array() );
	?>
	<div<?php echo egnitech_one_attributes( $attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>>
		<div class="egnitech-setting__text">
			<<?php echo $title[0] . egnitech_one_attributes( array( 'class' => 'egnitech-setting__title', 'id' => $id . '-title' ) + $title[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $setting['title'] ); ?></<?php echo $title[0]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<?php if ( '' !== $help ) : ?>
				<p class="egnitech-setting__help"><?php echo wp_kses( $help, array( 'code' => array(), 'a' => array( 'href' => true ) ) ); ?></p>
			<?php endif; ?>
		</div>
		<div class="egnitech-setting__control">
			<?php $control(); ?>
		</div>
	</div>
	<?php
}

/**
 * Print an on/off setting. Off is saved as an empty string, never "no".
 *
 * @param string               $option  The option it saves.
 * @param array<string, mixed> $setting As for egnitech_one_setting(); id and for are filled in.
 */
function egnitech_one_switch_setting( string $option, array $setting ): void {
	egnitech_one_setting(
		$setting + array( 'id' => egnitech_one_setting_id( $option ), 'for' => $option ),
		static function () use ( $option ): void {
			?>
			<input type="checkbox" class="egnitech-switch" id="<?php echo esc_attr( $option ); ?>" name="<?php echo esc_attr( $option ); ?>" value="yes" <?php checked( 'yes', get_option( $option ) ); ?> />
			<?php
		}
	);
}

/**
 * Print a setting with one line to type in.
 *
 * @param string                                    $option     The option it saves.
 * @param array<string, mixed>                      $setting    As for egnitech_one_setting(); id and for are filled in.
 * @param array<string, string|int|float|bool|null> $attributes The field's own attributes: type, placeholder, maxlength, value and so on.
 */
function egnitech_one_text_setting( string $option, array $setting, array $attributes = array() ): void {
	egnitech_one_setting(
		$setting + array( 'id' => egnitech_one_setting_id( $option ), 'for' => $option ),
		static function () use ( $option, $attributes ): void {
			$attributes += array(
				'type'  => 'text',
				'id'    => $option,
				'name'  => $option,
				'class' => 'egnitech-input',
			);
			// Asked for only where no value is given: the secret fields must never print theirs.
			$attributes += array_key_exists( 'value', $attributes ) ? array() : array( 'value' => (string) get_option( $option ) );
			echo '<input' . egnitech_one_attributes( $attributes ) . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
		}
	);
}

/**
 * Print a setting that picks one of a few names from a list.
 *
 * @param string                $option  The option it saves.
 * @param array<string, string> $choices Value => label.
 * @param array<string, mixed>  $setting As for egnitech_one_setting(); id and for are filled in.
 * @param string|null           $value   The chosen value, when it is not simply the option's.
 */
function egnitech_one_select_setting( string $option, array $choices, array $setting, ?string $value = null ): void {
	egnitech_one_setting(
		$setting + array( 'id' => egnitech_one_setting_id( $option ), 'for' => $option ),
		static function () use ( $option, $choices, $value ): void {
			$value ??= (string) get_option( $option );
			?>
			<select class="egnitech-input" id="<?php echo esc_attr( $option ); ?>" name="<?php echo esc_attr( $option ); ?>">
				<?php foreach ( $choices as $choice => $label ) : ?>
					<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $choice, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php
		}
	);
}

/**
 * Print a setting that picks one of a few choices shown side by side, each with a drawing or a line
 * of help.
 *
 * @param string                                                          $option  The option it saves.
 * @param array<string, array{label: string, help?: string, drawing?: string}> $choices Value => what it is called, what it does, and its drawing (egnitech_one_options_drawing()).
 * @param array<string, mixed>                                            $setting As for egnitech_one_setting(); id is filled in.
 * @param string|null                                                     $value   The chosen value, when it is not simply the option's.
 */
function egnitech_one_choice_setting( string $option, array $choices, array $setting, ?string $value = null ): void {
	egnitech_one_setting(
		$setting + array( 'id' => egnitech_one_setting_id( $option ), 'wide' => true ),
		static function () use ( $option, $choices, $value ): void {
			egnitech_one_choices( $option, $choices, $value ?? (string) get_option( $option ) );
		}
	);
}

/**
 * Print the choices themselves.
 *
 * @param string                                                          $name    The field's name.
 * @param array<string, array{label: string, help?: string, drawing?: string}> $choices As for egnitech_one_choice_setting().
 * @param string                                                          $value   The chosen value.
 */
function egnitech_one_choices( string $name, array $choices, string $value ): void {
	?>
	<div class="egnitech-choices">
		<?php foreach ( $choices as $choice => $details ) : ?>
			<label class="egnitech-choice"<?php echo egnitech_one_attributes( array( 'data-short' => $details['short'] ?? null ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>>
				<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $choice ); ?>" <?php checked( $choice, $value ); ?> />
				<?php if ( isset( $details['drawing'] ) ) : ?>
					<?php echo egnitech_one_options_drawing( $details['drawing'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>
				<?php endif; ?>
				<span class="egnitech-choice__label"><?php echo esc_html( $details['label'] ); ?></span>
				<?php if ( isset( $details['help'] ) ) : ?>
					<span class="egnitech-choice__help"><?php echo esc_html( $details['help'] ); ?></span>
				<?php endif; ?>
			</label>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Print a setting made of several sizes in pixels, such as top and bottom.
 *
 * @param array<string, array{label: string, value?: int, min?: int, max?: int, step?: int}> $sizes Option => its short name, limits, and value when it is not simply the option's.
 * @param array<string, mixed> $setting As for egnitech_one_setting().
 */
function egnitech_one_sizes_setting( array $sizes, array $setting ): void {
	egnitech_one_setting(
		$setting,
		static function () use ( $sizes ): void {
			echo '<div class="egnitech-sizes">';
			foreach ( $sizes as $option => $size ) {
				$attributes = array(
					'type'  => 'number',
					'name'  => $option,
					'class' => 'egnitech-input',
					'value' => (string) ( $size['value'] ?? get_option( $option ) ),
					'min'   => $size['min'] ?? 0,
					'max'   => $size['max'] ?? null,
					'step'  => $size['step'] ?? 1,
				);
				?>
				<label class="egnitech-size">
					<span class="egnitech-size__label"><?php echo esc_html( $size['label'] ); ?></span>
					<span class="egnitech-size__field"><input<?php echo egnitech_one_attributes( $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?> /><span class="egnitech-size__unit">px</span></span>
				</label>
				<?php
			}
			echo '</div>';
		}
	);
}

/**
 * Print a setting chosen with a slider, with its value beside it.
 *
 * @param string               $option  The option it saves.
 * @param int                  $min     The lowest value.
 * @param int                  $max     The highest value.
 * @param string               $format  How the value is shown, for sprintf(): '%d px'.
 * @param array<string, mixed> $setting As for egnitech_one_setting(); id and for are filled in.
 */
function egnitech_one_range_setting( string $option, int $min, int $max, string $format, array $setting ): void {
	egnitech_one_setting(
		$setting + array( 'id' => egnitech_one_setting_id( $option ), 'for' => $option ),
		static function () use ( $option, $min, $max, $format ): void {
			$value = (int) get_option( $option );
			?>
			<div class="egnitech-range">
				<input type="range" id="<?php echo esc_attr( $option ); ?>" name="<?php echo esc_attr( $option ); ?>" value="<?php echo (int) $value; ?>" min="<?php echo (int) $min; ?>" max="<?php echo (int) $max; ?>" step="1" />
				<output class="egnitech-range__value" for="<?php echo esc_attr( $option ); ?>"><?php echo esc_html( sprintf( $format, $value ) ); ?></output>
			</div>
			<?php
		}
	);
}

/**
 * Print the picture, the hidden field and the buttons of a picture setting.
 *
 * @param array{name: string, field: string, value: string|int, url: string, preview: string, select: string, remove: string, label: string, data?: array<string, string>, dark?: bool} $picture
 *        field, preview, select and remove are ids: assets/js/admin-options-fields.js and
 *        assets/js/admin-favicon.js find the parts by them.
 */
function egnitech_one_picture_field( array $picture ): void {
	$hidden = '' === $picture['url'];
	$data   = $picture['data'] ?? array();
	?>
	<div class="egnitech-picture">
		<div class="egnitech-picture__preview<?php echo empty( $picture['dark'] ) ? '' : ' egnitech-picture__preview--dark'; ?>"<?php echo $hidden ? ' style="display:none"' : ''; ?>>
			<img id="<?php echo esc_attr( $picture['preview'] ); ?>" src="<?php echo esc_url( $picture['url'] ); ?>" alt="" />
		</div>
		<input type="hidden" name="<?php echo esc_attr( $picture['name'] ); ?>" id="<?php echo esc_attr( $picture['field'] ); ?>" value="<?php echo esc_attr( (string) $picture['value'] ); ?>" />
		<div class="egnitech-picture__actions">
			<button type="button" class="egnitech-btn" id="<?php echo esc_attr( $picture['select'] ); ?>"<?php echo egnitech_one_attributes( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>><?php echo egnitech_one_options_icon( 'upload' ) . esc_html( $picture['label'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></button>
			<button type="button" class="egnitech-btn egnitech-btn--quiet" id="<?php echo esc_attr( $picture['remove'] ); ?>"<?php echo $hidden ? ' style="display:none"' : ''; ?>><?php esc_html_e( 'Remove', 'egnitech-one' ); ?></button>
		</div>
	</div>
	<?php
}
