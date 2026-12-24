<?php
/**
 * Donation card on the thank-you page.
 *
 * Override by copying to yourtheme/coffee-snack-donations/thankyou.php.
 *
 * @package CoffeeSnackDonations
 *
 * @var WC_Order $order
 * @var string   $name
 * @var string   $message
 * @var string   $thankyou
 * @var string   $period
 * @var string   $icon
 * @var string   $icon_html
 */

defined( 'ABSPATH' ) || exit;

$csdw_suffix = csdw_period_suffix( $period );
?>
<section class="csdw-thankyou">
	<?php if ( '' !== $icon_html ) : ?>
		<div class="csdw-thankyou__icon" aria-hidden="true"><?php echo wp_kses( $icon_html, csdw_allowed_illustration_html() ); ?></div>
	<?php endif; ?>

	<h2 class="csdw-thankyou__title">
		<?php
		if ( '' !== $name ) {
			/* translators: %s: donor first name. */
			echo esc_html( sprintf( __( 'Thank you, %s!', 'bigloop-coffee-snack-donations-for-woocommerce' ), $name ) );
		} else {
			esc_html_e( 'Thank you!', 'bigloop-coffee-snack-donations-for-woocommerce' );
		}
		?>
	</h2>

	<p class="csdw-thankyou__amount">
		<?php echo wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?>
		<?php if ( '' !== $csdw_suffix ) : ?>
			<small><?php echo esc_html( $csdw_suffix ); ?></small>
		<?php endif; ?>
	</p>

	<?php if ( '' !== $thankyou ) : ?>
		<div class="csdw-thankyou__text"><?php echo wp_kses_post( wpautop( $thankyou ) ); ?></div>
	<?php endif; ?>

	<?php if ( '' !== $message ) : ?>
		<blockquote class="csdw-quote">
			<?php echo wp_kses_post( wpautop( esc_html( $message ) ) ); ?>
		</blockquote>
	<?php endif; ?>
</section>
