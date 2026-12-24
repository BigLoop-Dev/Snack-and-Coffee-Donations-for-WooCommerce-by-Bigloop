<?php
/**
 * Donation receipt email (HTML).
 *
 * Override by copying to yourtheme/coffee-snack-donations/emails/donation-receipt.php.
 *
 * @package CoffeeSnackDonations
 *
 * @var WC_Order $order
 * @var string   $email_heading
 * @var string   $additional_content
 * @var string   $thankyou
 * @var string   $message
 * @var string   $period
 * @var bool     $is_renewal
 * @var string   $icon
 * @var string   $account_url
 * @var bool     $sent_to_admin
 * @var bool     $plain_text
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

$csdw_accent = sanitize_hex_color( (string) csdw_get_option( 'csdw_accent_color' ) );
$csdw_accent = $csdw_accent ? $csdw_accent : sanitize_hex_color( get_option( 'woocommerce_email_base_color', '#6f4e37' ) );
$csdw_accent = $csdw_accent ? $csdw_accent : '#6f4e37';
$csdw_suffix = csdw_period_suffix( $period );
$csdw_name   = $order->get_billing_first_name();
$csdw_date   = $order->get_date_paid() ? $order->get_date_paid() : $order->get_date_created();

if ( $is_renewal ) {
	$csdw_type = __( 'Recurring donation (renewal)', 'bigloop-coffee-snack-donations-for-woocommerce' );
} elseif ( '' !== $csdw_suffix ) {
	$csdw_type = __( 'Recurring donation', 'bigloop-coffee-snack-donations-for-woocommerce' );
} else {
	$csdw_type = __( 'One-time donation', 'bigloop-coffee-snack-donations-for-woocommerce' );
}

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
?>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
	<tr>
		<td align="center" style="padding:8px 0 24px;">
			<?php if ( '' !== $icon ) : ?>
				<div style="font-size:48px;line-height:1;margin:0 0 12px;"><?php echo esc_html( $icon ); ?></div>
			<?php endif; ?>
			<p style="margin:0 0 4px;font-size:18px;">
				<?php
				if ( '' !== $csdw_name ) {
					/* translators: %s: donor first name. */
					echo esc_html( sprintf( __( 'Hi %s,', 'bigloop-coffee-snack-donations-for-woocommerce' ), $csdw_name ) );
				} else {
					esc_html_e( 'Hi there,', 'bigloop-coffee-snack-donations-for-woocommerce' );
				}
				?>
			</p>
			<p style="margin:0;font-size:15px;"><?php esc_html_e( 'We received your donation of', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></p>
			<p style="margin:8px 0 0;font-size:40px;font-weight:700;line-height:1.1;color:<?php echo esc_attr( $csdw_accent ); ?>;">
				<?php echo wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?>
			</p>
			<?php if ( '' !== $csdw_suffix ) : ?>
				<p style="margin:4px 0 0;font-size:14px;color:#777;"><?php echo esc_html( $csdw_suffix ); ?></p>
			<?php endif; ?>
		</td>
	</tr>

	<?php if ( '' !== $thankyou ) : ?>
		<tr>
			<td align="center" style="padding:0 16px 24px;font-size:15px;line-height:1.6;">
				<?php echo wp_kses_post( wpautop( wptexturize( $thankyou ) ) ); ?>
			</td>
		</tr>
	<?php endif; ?>

	<?php if ( '' !== $message ) : ?>
		<tr>
			<td style="padding:0 0 24px;">
				<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
					<tr>
						<td style="border-left:4px solid <?php echo esc_attr( $csdw_accent ); ?>;background:#f8f5f2;padding:14px 18px;border-radius:4px;">
							<p style="margin:0 0 6px;font-size:12px;text-transform:uppercase;letter-spacing:0.05em;color:#777;"><?php esc_html_e( 'Your message', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></p>
							<div style="font-style:italic;font-size:15px;line-height:1.5;"><?php echo wp_kses_post( wpautop( esc_html( $message ) ) ); ?></div>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	<?php endif; ?>

	<tr>
		<td style="padding:0 0 24px;">
			<table role="presentation" width="100%" cellpadding="10" cellspacing="0" border="0" style="border-collapse:collapse;border:1px solid #e5e5e5;border-radius:6px;font-size:14px;">
				<tr>
					<th align="left" style="border-bottom:1px solid #e5e5e5;color:#777;font-weight:normal;"><?php esc_html_e( 'Receipt number', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></th>
					<td align="right" style="border-bottom:1px solid #e5e5e5;">#<?php echo esc_html( $order->get_order_number() ); ?></td>
				</tr>
				<tr>
					<th align="left" style="border-bottom:1px solid #e5e5e5;color:#777;font-weight:normal;"><?php esc_html_e( 'Date', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></th>
					<td align="right" style="border-bottom:1px solid #e5e5e5;"><?php echo esc_html( wc_format_datetime( $csdw_date ) ); ?></td>
				</tr>
				<tr>
					<th align="left" style="border-bottom:1px solid #e5e5e5;color:#777;font-weight:normal;"><?php esc_html_e( 'Type', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></th>
					<td align="right" style="border-bottom:1px solid #e5e5e5;"><?php echo esc_html( $csdw_type ); ?></td>
				</tr>
				<?php if ( $order->get_payment_method_title() ) : ?>
					<tr>
						<th align="left" style="border-bottom:1px solid #e5e5e5;color:#777;font-weight:normal;"><?php esc_html_e( 'Payment method', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></th>
						<td align="right" style="border-bottom:1px solid #e5e5e5;"><?php echo esc_html( $order->get_payment_method_title() ); ?></td>
					</tr>
				<?php endif; ?>
				<tr>
					<th align="left" style="font-weight:700;"><?php esc_html_e( 'Total', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></th>
					<td align="right" style="font-weight:700;"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></td>
				</tr>
			</table>
		</td>
	</tr>

	<?php if ( $order->get_customer_id() ) : ?>
		<tr>
			<td align="center" style="padding:0 0 24px;">
				<a href="<?php echo esc_url( $account_url ); ?>" style="display:inline-block;padding:12px 28px;border-radius:999px;background:<?php echo esc_attr( $csdw_accent ); ?>;color:#ffffff;font-weight:700;text-decoration:none;">
					<?php echo esc_html( '' !== $csdw_suffix || $is_renewal ? __( 'Manage your donations', 'bigloop-coffee-snack-donations-for-woocommerce' ) : __( 'View your donations', 'bigloop-coffee-snack-donations-for-woocommerce' ) ); ?>
				</a>
			</td>
		</tr>
	<?php endif; ?>
</table>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
