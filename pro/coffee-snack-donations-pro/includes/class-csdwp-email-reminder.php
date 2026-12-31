<?php
/**
 * Reminder about an unfinished donation.
 *
 * @package CoffeeSnackDonationsPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reminder email. Its texts are in WooCommerce > Settings > Donations > Follow-ups.
 */
class CSDWP_Email_Reminder extends WC_Email {

	/**
	 * Variables for the templates.
	 *
	 * @var array
	 */
	private $args = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id             = 'csdwp_reminder';
		$this->customer_email = true;
		$this->title          = __( 'Donation reminder', 'coffee-snack-donations-pro' );
		$this->template_html  = 'emails/donation-reminder.php';
		$this->template_plain = 'emails/plain/donation-reminder.php';
		$this->template_base  = CSDWP_PATH . 'templates/';
		parent::__construct();
	}

	/**
	 * Send a reminder.
	 *
	 * @param object $row  Donation row.
	 * @param int    $step 1 or 2.
	 * @return bool
	 */
	public function send_reminder( $row, $step ) {
		$amount = html_entity_decode( wp_strip_all_tags( wc_price( $row->amount, array( 'currency' => $row->currency ) ) ), ENT_QUOTES, 'UTF-8' );
		$suffix = csdw_period_suffix( $row->period );

		$this->recipient                = $row->email;
		$this->placeholders['{amount}'] = $amount;
		$this->heading                  = $this->format_string( CSDWP_Followups::option( 'csdwp_followup' . $step . '_subject' ) );
		$this->args                     = array(
			'heading'    => $this->heading,
			'message'    => $this->format_string( CSDWP_Followups::option( 'csdwp_followup' . $step . '_message' ) ),
			'amount'     => $amount,
			'suffix'     => $suffix,
			'icon'       => $this->icon( (float) $row->amount ),
			'button'     => CSDWP_Followups::option( 'csdwp_followup_button' ),
			// The test email has no donation behind it, so its links just open the site.
			'finish_url' => $row->token ? add_query_arg( 'csdwp_finish', $row->token, home_url( '/' ) ) : wc_get_checkout_url(),
			'stop_url'   => $row->token ? add_query_arg( 'csdwp_stop', $row->token, home_url( '/' ) ) : home_url( '/' ),
			'email'      => $this,
		);

		$headers = $this->get_headers();
		if ( $row->token ) {
			$headers .= 'List-Unsubscribe: <' . esc_url_raw( $this->args['stop_url'] ) . ">\r\n";
			$headers .= "List-Unsubscribe-Post: List-Unsubscribe=One-Click\r\n";
		}
		return (bool) $this->send( $this->get_recipient(), wp_specialchars_decode( $this->heading, ENT_QUOTES ), $this->get_content(), $headers, array() );
	}

	/**
	 * Emoji matching the amount (email apps can't play the animations).
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	private function icon( $amount ) {
		$key = (string) csdw_get_option( 'csdw_icon' );
		if ( 'none' === $key ) {
			return '';
		}
		if ( 'tiers' === $key ) {
			$tier = CSDWP_Tiers::for_amount( $amount );
			$key  = $tier['art'];
		}
		return isset( CSDWP_Illustrations::options()[ $key ] ) ? CSDWP_Illustrations::emoji( $key ) : '☕';
	}

	/**
	 * HTML version.
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->args, 'coffee-snack-donations/', $this->template_base );
	}

	/**
	 * Plain text version.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->args, 'coffee-snack-donations/', $this->template_base );
	}
}
