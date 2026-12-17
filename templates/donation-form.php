<?php
/**
 * Donation form.
 *
 * Override by copying to yourtheme/coffee-snack-donations/donation-form.php.
 *
 * @package CoffeeSnackDonations
 *
 * @var string  $form_id
 * @var string  $title
 * @var float[] $amounts
 * @var float   $default_amount
 * @var bool    $allow_custom
 * @var string  $custom_label
 * @var string  $button_label
 * @var bool    $enable_message
 * @var int     $message_max
 * @var float   $min_amount
 * @var float   $max_amount
 * @var string  $currency
 */

defined( 'ABSPATH' ) || exit;

$csdw_decimals = wc_get_price_decimals();
?>
<form class="csdw-form" id="<?php echo esc_attr( $form_id ); ?>" method="post" action="">
	<?php if ( '' !== $title ) : ?>
		<h3 class="csdw-form__title"><?php echo esc_html( $title ); ?></h3>
	<?php endif; ?>

	<fieldset class="csdw-form__amounts">
		<legend class="screen-reader-text"><?php esc_html_e( 'Donation amount', 'coffee-snack-donations' ); ?></legend>

		<?php foreach ( $amounts as $csdw_amount ) : ?>
			<label class="csdw-amount">
				<input type="radio" name="csdw_amount" value="<?php echo esc_attr( wc_format_decimal( $csdw_amount, $csdw_decimals ) ); ?>" <?php checked( $csdw_amount, $default_amount ); ?> />
				<span class="csdw-amount__label"><?php echo wp_kses_post( wc_price( $csdw_amount, array( 'decimals' => floor( $csdw_amount ) == $csdw_amount ? 0 : $csdw_decimals ) ) ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual ?></span>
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
			<label for="<?php echo esc_attr( $form_id ); ?>-custom"><?php echo esc_html( $custom_label ); ?> (<?php echo esc_html( html_entity_decode( $currency ) ); ?>)</label>
			<input type="number" inputmode="decimal" id="<?php echo esc_attr( $form_id ); ?>-custom" name="csdw_custom_amount"
				step="<?php echo esc_attr( $csdw_decimals > 0 ? 1 / pow( 10, $csdw_decimals ) : 1 ); ?>"
				<?php echo $min_amount > 0 ? 'min="' . esc_attr( $min_amount ) . '"' : ''; ?>
				<?php echo $max_amount > 0 ? 'max="' . esc_attr( $max_amount ) . '"' : ''; ?> />
		</p>
	<?php endif; ?>

	<?php if ( $enable_message ) : ?>
		<p class="csdw-form__message">
			<label for="<?php echo esc_attr( $form_id ); ?>-message"><?php esc_html_e( 'Leave a message (optional)', 'coffee-snack-donations' ); ?></label>
			<textarea id="<?php echo esc_attr( $form_id ); ?>-message" name="csdw_message" rows="3" <?php echo $message_max > 0 ? 'maxlength="' . esc_attr( $message_max ) . '"' : ''; ?>></textarea>
		</p>
	<?php endif; ?>

	<?php wp_nonce_field( 'csdw_donate', 'csdw_donate_nonce' ); ?>

	<button type="submit" class="csdw-form__submit button"><?php echo esc_html( $button_label ); ?></button>
</form>
