<?php
/**
 * Unfinished donation reminder (HTML).
 *
 * Override by copying to yourtheme/coffee-snack-donations/emails/donation-reminder.php.
 *
 * @package CoffeeSnackDonationsPro
 *
 * @var string   $heading
 * @var string   $message
 * @var string   $amount
 * @var string   $suffix
 * @var string   $icon
 * @var string   $button
 * @var string   $finish_url
 * @var string   $stop_url
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$csdwp_accent = sanitize_hex_color( (string) csdw_get_option( 'csdw_accent_color' ) );
$csdwp_accent = $csdwp_accent ? $csdwp_accent : '#6f4e37';
$csdwp_text   = sanitize_hex_color( (string) csdw_get_option( 'csdw_accent_text_color' ) );
$csdwp_text   = $csdwp_text ? $csdwp_text : '#ffffff';

do_action( 'woocommerce_email_header', $heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
?>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
	<tr>
		<td align="center" style="padding:8px 16px 20px;">
			<?php if ( '' !== $icon ) : ?>
				<div style="font-size:48px;line-height:1;margin:0 0 16px;"><?php echo esc_html( $icon ); ?></div>
			<?php endif; ?>
			<p style="margin:0 0 12px;font-size:22px;font-weight:700;line-height:1.3;"><?php echo esc_html( $heading ); ?></p>
			<div style="font-size:15px;line-height:1.6;"><?php echo wp_kses_post( wpautop( $message ) ); ?></div>
			<p style="margin:12px 0 0;font-size:40px;font-weight:700;line-height:1.1;color:<?php echo esc_attr( $csdwp_accent ); ?>;"><?php echo esc_html( $amount ); ?></p>
			<?php if ( '' !== $suffix ) : ?>
				<p style="margin:4px 0 0;font-size:14px;color:#777;"><?php echo esc_html( $suffix ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<tr>
		<td align="center" style="padding:0 16px 28px;">
			<a href="<?php echo esc_url( $finish_url ); ?>" style="display:inline-block;padding:14px 32px;border-radius:999px;background:<?php echo esc_attr( $csdwp_accent ); ?>;color:<?php echo esc_attr( $csdwp_text ); ?>;font-size:16px;font-weight:700;text-decoration:none;"><?php echo esc_html( $button ); ?></a>
		</td>
	</tr>
	<tr>
		<td align="center" style="padding:0 16px 8px;font-size:12px;line-height:1.5;color:#777;">
			<?php esc_html_e( 'You got this email because you entered your address at our checkout.', 'coffee-snack-donations-pro' ); ?>
			<a href="<?php echo esc_url( $stop_url ); ?>" style="color:#777;text-decoration:underline;"><?php esc_html_e( 'Stop reminders', 'coffee-snack-donations-pro' ); ?></a>
		</td>
	</tr>
</table>

<?php
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
