<?php
/**
 * Registers the donation receipt email and stops duplicate order emails for donations.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Email integration.
 */
class CSDW_Emails {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'woocommerce_email_classes', array( __CLASS__, 'register' ) );

		$replaced = array( 'customer_processing_order', 'customer_completed_order', 'customer_processing_renewal_order', 'customer_completed_renewal_order' );
		foreach ( $replaced as $id ) {
			add_filter( 'woocommerce_email_enabled_' . $id, array( __CLASS__, 'disable_for_donations' ), 20, 2 );
		}

		add_filter( 'woocommerce_email_subject_new_order', array( __CLASS__, 'admin_subject' ), 20, 2 );
		add_filter( 'woocommerce_email_styles', array( __CLASS__, 'receipt_styles' ), 20, 2 );
	}

	/**
	 * The receipt has its own centered design, so drop WooCommerce's colored heading bar.
	 *
	 * @param string        $css   Email CSS.
	 * @param WC_Email|null $email Email being sent.
	 * @return string
	 */
	public static function receipt_styles( $css, $email = null ) {
		if ( $email instanceof WC_Email && 'csdw_donation_receipt' === $email->id ) {
			$css .= '#template_header{display:none !important;mso-hide:all;max-height:0;overflow:hidden;background:transparent !important;border:0 !important;}'
				. '#template_header h1,#header_wrapper{display:none !important;mso-hide:all;font-size:0 !important;line-height:0 !important;padding:0 !important;margin:0 !important;}'
				. '#body_content table td{padding-top:0;}';
		}
		return $css;
	}

	/**
	 * Register the email class.
	 *
	 * @param WC_Email[] $emails Emails.
	 * @return WC_Email[]
	 */
	public static function register( $emails ) {
		require_once CSDW_PATH . 'includes/emails/class-csdw-email-donation-receipt.php';
		$emails['CSDW_Email_Donation_Receipt'] = new CSDW_Email_Donation_Receipt();
		return $emails;
	}

	/**
	 * Skip WooCommerce's processing/completed emails for donations when our receipt is on.
	 *
	 * @param bool          $enabled Enabled.
	 * @param WC_Order|null $order   Order.
	 * @return bool
	 */
	public static function disable_for_donations( $enabled, $order = null ) {
		if ( ! $enabled || ! $order instanceof WC_Order || ! csdw_is_donation_order( $order ) ) {
			return $enabled;
		}
		$mailer = WC()->mailer();
		$emails = $mailer ? $mailer->get_emails() : array();
		if ( isset( $emails['CSDW_Email_Donation_Receipt'] ) && $emails['CSDW_Email_Donation_Receipt']->is_enabled() ) {
			return false;
		}
		return $enabled;
	}

	/**
	 * Make the admin "New order" subject say it's a donation.
	 *
	 * @param string        $subject Subject.
	 * @param WC_Order|null $order   Order.
	 * @return string
	 */
	public static function admin_subject( $subject, $order = null ) {
		if ( $order instanceof WC_Order && csdw_is_donation_order( $order ) ) {
			/* translators: 1: site title, 2: formatted amount, 3: donor name. */
			return wp_strip_all_tags( sprintf( __( '[%1$s] New donation of %2$s from %3$s', 'bigloop-coffee-snack-donations-for-woocommerce' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' ), $order->get_formatted_billing_full_name() ) );
		}
		return $subject;
	}
}
