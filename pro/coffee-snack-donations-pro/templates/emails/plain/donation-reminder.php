<?php
/**
 * Unfinished donation reminder (plain text).
 *
 * Override by copying to yourtheme/coffee-snack-donations/emails/plain/donation-reminder.php.
 *
 * @package CoffeeSnackDonationsPro
 *
 * @var string $heading
 * @var string $message
 * @var string $amount
 * @var string $suffix
 * @var string $button
 * @var string $finish_url
 * @var string $stop_url
 */

defined( 'ABSPATH' ) || exit;

echo esc_html( wp_strip_all_tags( $heading ) ) . "\n\n";
echo esc_html( wp_strip_all_tags( $message ) ) . "\n\n";
echo esc_html( trim( $amount . ' ' . $suffix ) ) . "\n\n";
echo esc_html( $button ) . ': ' . esc_url_raw( $finish_url ) . "\n\n";
echo "----------\n\n";
echo esc_html__( 'You got this email because you entered your address at our checkout.', 'coffee-snack-donations-pro' ) . "\n";
echo esc_html__( 'Stop reminders', 'coffee-snack-donations-pro' ) . ': ' . esc_url_raw( $stop_url ) . "\n";
