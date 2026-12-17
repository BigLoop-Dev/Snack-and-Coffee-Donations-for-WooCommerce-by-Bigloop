<?php
/**
 * Donation receipt email (plain text).
 *
 * Override by copying to yourtheme/coffee-snack-donations/emails/plain/donation-receipt.php.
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
 * @var string   $account_url
 */

defined( 'ABSPATH' ) || exit;

$csdw_suffix = csdw_period_suffix( $period );
$csdw_amount = html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' );
$csdw_date   = $order->get_date_paid() ? $order->get_date_paid() : $order->get_date_created();

echo "=================================================\n";
echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n";
echo "=================================================\n\n";

if ( $order->get_billing_first_name() ) {
	/* translators: %s: donor first name. */
	echo esc_html( sprintf( __( 'Hi %s,', 'coffee-snack-donations' ), $order->get_billing_first_name() ) ) . "\n\n";
}

/* translators: %s: donation amount. */
echo esc_html( sprintf( __( 'We received your donation of %s', 'coffee-snack-donations' ), $csdw_amount ) );
echo '' !== $csdw_suffix ? ' ' . esc_html( $csdw_suffix ) : '';
echo ".\n\n";

if ( '' !== $thankyou ) {
	echo esc_html( wp_strip_all_tags( $thankyou ) ) . "\n\n";
}

if ( '' !== $message ) {
	echo esc_html__( 'Your message:', 'coffee-snack-donations' ) . "\n";
	echo '"' . esc_html( $message ) . "\"\n\n";
}

echo "----------\n";
/* translators: %s: order number. */
echo esc_html( sprintf( __( 'Receipt number: #%s', 'coffee-snack-donations' ), $order->get_order_number() ) ) . "\n";
/* translators: %s: date. */
echo esc_html( sprintf( __( 'Date: %s', 'coffee-snack-donations' ), wc_format_datetime( $csdw_date ) ) ) . "\n";
if ( $order->get_payment_method_title() ) {
	/* translators: %s: payment method. */
	echo esc_html( sprintf( __( 'Payment method: %s', 'coffee-snack-donations' ), $order->get_payment_method_title() ) ) . "\n";
}
/* translators: %s: total. */
echo esc_html( sprintf( __( 'Total: %s', 'coffee-snack-donations' ), $csdw_amount ) ) . "\n";
echo "----------\n\n";

if ( $order->get_customer_id() ) {
	/* translators: %s: URL. */
	echo esc_html( sprintf( __( 'See all your donations: %s', 'coffee-snack-donations' ), $account_url ) ) . "\n\n";
}

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
