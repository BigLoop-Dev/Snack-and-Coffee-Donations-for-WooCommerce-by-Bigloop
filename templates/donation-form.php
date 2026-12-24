<?php
/**
 * Donation form.
 *
 * Override by copying to yourtheme/coffee-snack-donations/donation-form.php.
 *
 * @package CoffeeSnackDonations
 *
 * @var string               $form_id
 * @var string               $classes
 * @var string               $style
 * @var string               $icon HTML.
 * @var string               $title
 * @var string               $description
 * @var float[]              $amounts
 * @var float                $default_amount
 * @var bool                 $allow_custom
 * @var string               $custom_label
 * @var string               $button_label
 * @var bool                 $enable_message
 * @var string               $message_label
 * @var int                  $message_max
 * @var float                $min_amount
 * @var float                $max_amount
 * @var array<string,string> $periods
 * @var string               $onetime_label
 * @var string               $currency_symbol
 * @var array                $price_format
 * @var array                $suffixes
 */

defined( 'ABSPATH' ) || exit;

$csdw_decimals = wc_get_price_decimals();
$csdw_config   = array(
	'symbol'   => $currency_symbol,
	'format'   => $price_format,
	'suffixes' => $suffixes,
	'label'    => $button_label,
);
?>
<form class="<?php echo esc_attr( $classes ); ?>" id="<?php echo esc_attr( $form_id ); ?>" method="post" action="" style="<?php echo esc_attr( $style ); ?>" data-csdw="<?php echo esc_attr( wp_json_encode( $csdw_config ) ); ?>">
	<?php if ( '' !== $icon || '' !== $title ) : ?>
		<div class="csdw-form__header">
			<?php if ( '' !== $icon ) : ?>
				<span class="csdw-form__icon" aria-hidden="true"><?php echo wp_kses( $icon, csdw_allowed_illustration_html() ); ?></span>
			<?php endif; ?>
			<?php if ( '' !== $title ) : ?>
				<h3 class="csdw-form__title"><?php echo esc_html( $title ); ?></h3>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( '' !== $description ) : ?>
		<p class="csdw-form__description"><?php echo esc_html( $description ); ?></p>
	<?php endif; ?>

	<?php if ( '' !== CSDW_Cart::$error ) : ?>
		<p class="csdw-form__error" role="alert"><?php echo esc_html( wp_strip_all_tags( html_entity_decode( CSDW_Cart::$error, ENT_QUOTES, 'UTF-8' ) ) ); ?></p>
	<?php endif; ?>

	<?php if ( ! empty( $periods ) ) : ?>
		<fieldset class="csdw-form__periods">
			<legend class="screen-reader-text"><?php esc_html_e( 'How often', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></legend>
			<label class="csdw-period">
				<input type="radio" name="csdw_period" value="once" checked />
				<span><?php echo esc_html( $onetime_label ); ?></span>
			</label>
			<?php foreach ( $periods as $csdw_period => $csdw_period_label ) : ?>
				<label class="csdw-period">
					<input type="radio" name="csdw_period" value="<?php echo esc_attr( $csdw_period ); ?>" />
					<span><?php echo esc_html( $csdw_period_label ); ?></span>
				</label>
			<?php endforeach; ?>
		</fieldset>
	<?php endif; ?>

	<fieldset class="csdw-form__amounts">
		<legend class="screen-reader-text"><?php esc_html_e( 'Donation amount', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></legend>

		<?php foreach ( $amounts as $csdw_amount ) : ?>
			<label class="csdw-amount">
				<input type="radio" name="csdw_amount" value="<?php echo esc_attr( wc_format_decimal( $csdw_amount, $csdw_decimals ) ); ?>" <?php checked( $csdw_amount, $default_amount ); ?> />
				<span class="csdw-amount__label"><?php echo wp_kses_post( CSDW_Form::format_preset( $csdw_amount ) ); ?></span>
			</label>
		<?php endforeach; ?>

		<?php if ( $allow_custom ) : ?>
			<label class="csdw-amount csdw-amount--custom">
				<input type="radio" name="csdw_amount" value="custom" <?php checked( empty( $amounts ) ); ?> />
				<span class="csdw-amount__label"><?php echo esc_html( $custom_label ); ?></span>
			</label>
		<?php endif; ?>
	</fieldset>

	<?php if ( $allow_custom ) : ?>
		<p class="csdw-form__custom">
			<label for="<?php echo esc_attr( $form_id ); ?>-custom" class="screen-reader-text"><?php echo esc_html( $custom_label ); ?></label>
			<span class="csdw-form__custom-field">
				<span class="csdw-form__currency" aria-hidden="true"><?php echo esc_html( $currency_symbol ); ?></span>
				<input type="number" inputmode="decimal" id="<?php echo esc_attr( $form_id ); ?>-custom" name="csdw_custom_amount"
					placeholder="<?php echo esc_attr( $min_amount > 0 ? wc_format_localized_price( $min_amount ) : '' ); ?>"
					step="<?php echo esc_attr( $csdw_decimals > 0 ? 1 / pow( 10, $csdw_decimals ) : 1 ); ?>"
					<?php echo $min_amount > 0 ? 'min="' . esc_attr( $min_amount ) . '"' : 'min="0"'; ?>
					<?php echo $max_amount > 0 ? 'max="' . esc_attr( $max_amount ) . '"' : ''; ?> />
			</span>
		</p>
	<?php endif; ?>

	<?php if ( $enable_message ) : ?>
		<p class="csdw-form__message">
			<label for="<?php echo esc_attr( $form_id ); ?>-message"><?php echo esc_html( $message_label ); ?></label>
			<textarea id="<?php echo esc_attr( $form_id ); ?>-message" name="csdw_message" rows="3" <?php echo $message_max > 0 ? 'maxlength="' . esc_attr( $message_max ) . '"' : ''; ?>></textarea>
		</p>
	<?php endif; ?>

	<?php
	$csdw_presets = implode( ',', array_map( 'wc_format_decimal', $amounts ) );
	?>
	<input type="hidden" name="csdw_presets" value="<?php echo esc_attr( $csdw_presets ); ?>" />
	<input type="hidden" name="csdw_presets_hash" value="<?php echo esc_attr( wp_hash( 'csdw_presets|' . $csdw_presets ) ); ?>" />
	<input type="hidden" name="csdw_donate_nonce" value="<?php echo esc_attr( wp_create_nonce( 'csdw_donate' ) ); ?>" />

	<button type="submit" class="csdw-form__submit wp-element-button"><?php echo esc_html( $button_label ); ?></button>
</form>
