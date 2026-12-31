<?php
/**
 * Reminder emails for donors who typed their email at checkout but didn't finish.
 *
 * @package CoffeeSnackDonationsPro
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- own tables, live data.

/**
 * Follow-up emails.
 */
class CSDWP_Followups {

	const SWEEP = 'csdwp_send_followups';
	const GROUP = 'csdwp';

	/**
	 * How late a reminder may still go out, so turning reminders on doesn't email old donors.
	 */
	const WINDOW = 3 * DAY_IN_SECONDS;

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'csdw_settings', array( __CLASS__, 'settings' ), 15 );
		add_action( 'woocommerce_admin_field_csdwp_followup_tools', array( __CLASS__, 'render_tools' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ), 20 );
		add_action( 'wp_ajax_csdwp_test_followup', array( __CLASS__, 'ajax_test' ) );
		add_action( 'woocommerce_update_options_csdw_donations', array( __CLASS__, 'schedule' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'schedule' ) );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'checkout_assets' ), 20 );
		add_action( 'wc_ajax_csdwp_checkout', array( __CLASS__, 'ajax_checkout' ) );
		add_action( 'wp_loaded', array( __CLASS__, 'handle_links' ), 20 );
		add_action( self::SWEEP, array( __CLASS__, 'sweep' ) );
		add_filter( 'woocommerce_email_styles', array( __CLASS__, 'email_styles' ), 20, 2 );

		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy' ) );
	}

	/**
	 * Default values. Texts are in the current language.
	 *
	 * @return array<string,string>
	 */
	private static function defaults() {
		return array(
			'csdwp_followups'          => 'no',
			'csdwp_followup_consent'   => 'note',
			'csdwp_followup1_hours'    => '1',
			'csdwp_followup1_subject'  => __( 'Your {amount} donation is waiting', 'coffee-snack-donations-pro' ),
			'csdwp_followup1_message'  => __( 'You were about to send a donation but didn\'t finish. If you\'d still like to, it\'s ready for you and only takes a minute.', 'coffee-snack-donations-pro' ),
			'csdwp_followup2'          => 'yes',
			'csdwp_followup2_hours'    => '24',
			'csdwp_followup2_subject'  => __( 'Still want to support {site_title}?', 'coffee-snack-donations-pro' ),
			'csdwp_followup2_message'  => __( 'Your donation is still ready if you\'d like to finish it. This is the last reminder we\'ll send about it.', 'coffee-snack-donations-pro' ),
			'csdwp_followup_button'    => __( 'Finish my donation', 'coffee-snack-donations-pro' ),
			'csdwp_followup_keep_days' => '30',
		);
	}

	/**
	 * Get an option. A saved text that is still the English default follows the donor's language.
	 *
	 * @param string $key Option name.
	 * @return string
	 */
	public static function option( $key ) {
		$english  = array(
			'csdwp_followup1_subject' => 'Your {amount} donation is waiting',
			'csdwp_followup1_message' => 'You were about to send a donation but didn\'t finish. If you\'d still like to, it\'s ready for you and only takes a minute.',
			'csdwp_followup2_subject' => 'Still want to support {site_title}?',
			'csdwp_followup2_message' => 'Your donation is still ready if you\'d like to finish it. This is the last reminder we\'ll send about it.',
			'csdwp_followup_button'   => 'Finish my donation',
		);
		$defaults = self::defaults();
		$value    = (string) get_option( $key, $defaults[ $key ] );
		if ( '' === trim( $value ) || ( isset( $english[ $key ] ) && $english[ $key ] === $value ) ) {
			return $defaults[ $key ];
		}
		return $value;
	}

	/**
	 * Whether reminders are on.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return 'yes' === self::option( 'csdwp_followups' );
	}

	/**
	 * Waiting time before a reminder, in seconds. At least 15 minutes.
	 *
	 * @param int $step 1 or 2.
	 * @return int
	 */
	public static function delay( $step ) {
		return (int) ( max( 0.25, (float) self::option( 'csdwp_followup' . (int) $step . '_hours' ) ) * HOUR_IN_SECONDS );
	}

	/**
	 * Add the settings section.
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	public static function settings( $settings ) {
		$d     = self::defaults();
		$hours = array(
			'min'  => '0.25',
			'step' => 'any',
		);
		return array_merge(
			$settings,
			array(
				array(
					'title' => __( 'Follow-ups', 'coffee-snack-donations-pro' ),
					'type'  => 'title',
					'desc'  => __( 'Email a reminder to people who typed their email at checkout but left without finishing the donation. The button in the email brings their donation back.', 'coffee-snack-donations-pro' ),
					'id'    => 'csdwp_followups_section',
				),
				array(
					'title'   => __( 'Follow-up emails', 'coffee-snack-donations-pro' ),
					'desc'    => __( 'Send reminders for unfinished donations', 'coffee-snack-donations-pro' ),
					'id'      => 'csdwp_followups',
					'type'    => 'checkbox',
					'default' => $d['csdwp_followups'],
				),
				array(
					'title'   => __( 'At checkout', 'coffee-snack-donations-pro' ),
					'desc'    => __( 'Some countries require asking first. If you are not sure, use the checkbox.', 'coffee-snack-donations-pro' ),
					'id'      => 'csdwp_followup_consent',
					'type'    => 'select',
					'default' => $d['csdwp_followup_consent'],
					'options' => array(
						'note'     => __( 'Show a note with a "No thanks" link', 'coffee-snack-donations-pro' ),
						'checkbox' => __( 'Ask with a checkbox, email only those who tick it', 'coffee-snack-donations-pro' ),
					),
				),
				array(
					'title'             => __( 'First email after (hours)', 'coffee-snack-donations-pro' ),
					'desc'              => __( 'Counted from the donor\'s last visit to the checkout.', 'coffee-snack-donations-pro' ),
					'id'                => 'csdwp_followup1_hours',
					'type'              => 'number',
					'default'           => $d['csdwp_followup1_hours'],
					'custom_attributes' => $hours,
				),
				array(
					'title'   => __( 'First email subject', 'coffee-snack-donations-pro' ),
					'desc'    => __( 'You can use {amount} and {site_title} in subjects and messages.', 'coffee-snack-donations-pro' ),
					'id'      => 'csdwp_followup1_subject',
					'type'    => 'text',
					'default' => $d['csdwp_followup1_subject'],
				),
				array(
					'title'   => __( 'First email message', 'coffee-snack-donations-pro' ),
					'id'      => 'csdwp_followup1_message',
					'type'    => 'textarea',
					'default' => $d['csdwp_followup1_message'],
				),
				array(
					'title'   => __( 'Second email', 'coffee-snack-donations-pro' ),
					'desc'    => __( 'Send one more reminder if they still haven\'t donated', 'coffee-snack-donations-pro' ),
					'id'      => 'csdwp_followup2',
					'type'    => 'checkbox',
					'default' => $d['csdwp_followup2'],
				),
				array(
					'title'             => __( 'Second email after (hours)', 'coffee-snack-donations-pro' ),
					'desc'              => __( 'Counted from the first email.', 'coffee-snack-donations-pro' ),
					'id'                => 'csdwp_followup2_hours',
					'type'              => 'number',
					'default'           => $d['csdwp_followup2_hours'],
					'custom_attributes' => $hours,
				),
				array(
					'title'   => __( 'Second email subject', 'coffee-snack-donations-pro' ),
					'id'      => 'csdwp_followup2_subject',
					'type'    => 'text',
					'default' => $d['csdwp_followup2_subject'],
				),
				array(
					'title'   => __( 'Second email message', 'coffee-snack-donations-pro' ),
					'id'      => 'csdwp_followup2_message',
					'type'    => 'textarea',
					'default' => $d['csdwp_followup2_message'],
				),
				array(
					'title'   => __( 'Button text', 'coffee-snack-donations-pro' ),
					'id'      => 'csdwp_followup_button',
					'type'    => 'text',
					'default' => $d['csdwp_followup_button'],
				),
				array(
					'title'             => __( 'Delete emails after (days)', 'coffee-snack-donations-pro' ),
					'desc'              => __( 'Addresses of people who never finished are deleted after this time. The statistics stay.', 'coffee-snack-donations-pro' ),
					'id'                => 'csdwp_followup_keep_days',
					'type'              => 'number',
					'default'           => $d['csdwp_followup_keep_days'],
					'custom_attributes' => array(
						'min'  => '7',
						'step' => '1',
					),
				),
				array(
					'title' => __( 'Try it', 'coffee-snack-donations-pro' ),
					'id'    => 'csdwp_followup_tools',
					'type'  => 'csdwp_followup_tools',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'csdwp_followups_section',
				),
			)
		);
	}

	/**
	 * Test button and a link to the numbers.
	 *
	 * @param array $field Field config.
	 */
	public static function render_tools( $field ) {
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><?php echo esc_html( $field['title'] ); ?></th>
			<td class="forminp">
				<button type="button" class="button" id="csdwp-test-followup"><?php esc_html_e( 'Send me the emails', 'coffee-snack-donations-pro' ); ?></button>
				<span id="csdwp-test-result" role="status" style="margin-left:8px"></span>
				<p class="description">
					<?php
					/* translators: %s: email address. */
					printf( esc_html__( 'Sends the saved version to %s. Save your changes first.', 'coffee-snack-donations-pro' ), esc_html( wp_get_current_user()->user_email ) );
					?>
				</p>
				<p class="description"><a href="<?php echo esc_url( CSDWP_Analytics::url() ); ?>"><?php esc_html_e( 'See donation analytics', 'coffee-snack-donations-pro' ); ?></a></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Settings screen script and section icon.
	 */
	public static function admin_assets() {
		if ( ! wp_script_is( 'csdw-admin', 'enqueued' ) ) {
			return;
		}
		$icon = '<svg class="csdw-icon" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>';
		wp_add_inline_script( 'csdw-admin', 'window.csdwAdmin&&csdwAdmin.icons&&(csdwAdmin.icons.csdwp_followups_section=' . wp_json_encode( $icon ) . ');', 'before' );
		wp_enqueue_script( 'csdwp-admin-followups', CSDWP_URL . 'assets/js/admin-followups.js', array(), CSDWP_VERSION, true );
		wp_localize_script(
			'csdwp-admin-followups',
			'csdwpFollowups',
			array(
				'url'   => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'csdwp_test_followup' ),
				'error' => __( 'The email could not be sent. Check your site\'s email setup.', 'coffee-snack-donations-pro' ),
			)
		);
	}

	/**
	 * Send the reminders to the current admin.
	 */
	public static function ajax_test() {
		check_ajax_referer( 'csdwp_test_followup', 'nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( null, 403 );
		}
		$row = (object) array(
			'token'    => '',
			'email'    => wp_get_current_user()->user_email,
			'amount'   => (float) csdw_get_option( 'csdw_default_amount' ) ? (float) csdw_get_option( 'csdw_default_amount' ) : 5,
			'currency' => get_woocommerce_currency(),
			'period'   => 'once',
			'locale'   => get_locale(),
		);
		$ok  = self::send( $row, 1 );
		if ( 'yes' === self::option( 'csdwp_followup2' ) ) {
			$ok = self::send( $row, 2 ) && $ok;
		}
		if ( ! $ok ) {
			wp_send_json_error();
		}
		wp_send_json_success( __( 'Sent. Check your inbox.', 'coffee-snack-donations-pro' ) );
	}

	/**
	 * Script that notices the email field at checkout, only when a donation is in the cart.
	 */
	public static function checkout_assets() {
		if ( ! is_checkout() || is_wc_endpoint_url() || ! CSDWP_Tracker::cart_donation() ) {
			return;
		}
		$row = CSDWP_Tracker::current();
		wp_enqueue_script( 'csdwp-checkout', CSDWP_URL . 'assets/js/checkout.js', array(), CSDWP_VERSION, true );
		wp_localize_script(
			'csdwp-checkout',
			'csdwpCheckout',
			array(
				'url'      => WC_AJAX::get_endpoint( 'csdwp_checkout' ),
				'nonce'    => wp_create_nonce( 'csdwp_checkout' ),
				'mode'     => self::enabled() ? self::option( 'csdwp_followup_consent' ) : 'off',
				'declined' => $row && 'declined' === $row->stopped,
				'consent'  => $row && (int) $row->consent,
				'note'     => __( 'If you don\'t finish, we may email you a reminder about this donation.', 'coffee-snack-donations-pro' ),
				'decline'  => __( 'No thanks', 'coffee-snack-donations-pro' ),
				'ok'       => __( 'OK, no reminders.', 'coffee-snack-donations-pro' ),
				'checkbox' => __( 'Email me a reminder if I don\'t finish this donation', 'coffee-snack-donations-pro' ),
			)
		);
	}

	/**
	 * The donor typed an email at checkout, or said no to reminders.
	 */
	public static function ajax_checkout() {
		check_ajax_referer( 'csdwp_checkout', 'nonce' );
		$row = CSDWP_Tracker::current();
		if ( ! $row ) {
			wp_send_json_success();
		}

		$now  = CSDWP_Tracker::now();
		$data = array( 'updated_at' => $now );
		if ( ! $row->checkout_at ) {
			$data['checkout_at'] = $now;
		}

		if ( ! empty( $_POST['decline'] ) ) {
			$data += array(
				'stopped'    => 'declined',
				'consent'    => 0,
				'email'      => '',
				'email_hash' => '',
			);
			CSDWP_Tracker::update( $row->id, $data );
			wp_send_json_success();
		}

		if ( ! empty( $_POST['entered'] ) && ! $row->email_at ) {
			$data['email_at'] = $now;
		}

		// The address itself is only kept when reminders are on and the donor didn't say no.
		if ( self::enabled() && isset( $_POST['email'] ) ) {
			$email   = sanitize_email( wp_unslash( $_POST['email'] ) );
			$email   = is_email( $email ) ? $email : '';
			$consent = '' !== $email && ( 'checkbox' !== self::option( 'csdwp_followup_consent' ) || ! empty( $_POST['consent'] ) );
			$allowed = $consent && 'declined' !== $row->stopped && ! self::opted_out( $email );

			$data['consent']    = $allowed ? 1 : 0;
			$data['email']      = $allowed ? $email : '';
			$data['email_hash'] = $allowed ? CSDWP_Tracker::hash_email( $email ) : '';
			if ( $allowed ) {
				$data['stopped'] = '';
			}
		}
		CSDWP_Tracker::update( $row->id, $data );
		wp_send_json_success();
	}

	/**
	 * Whether an address asked for no more reminders.
	 *
	 * @param string $email Email.
	 * @return bool
	 */
	private static function opted_out( $email ) {
		global $wpdb;
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i WHERE email_hash = %s', CSDWP_Tracker::optout_table(), CSDWP_Tracker::hash_email( $email ) ) );
	}

	/**
	 * Keep the background job running. It also deletes old addresses, so it stays on when reminders are off.
	 */
	public static function schedule() {
		if ( function_exists( 'as_has_scheduled_action' ) && ! as_has_scheduled_action( self::SWEEP, array(), self::GROUP ) ) {
			as_schedule_recurring_action( time() + MINUTE_IN_SECONDS, 10 * MINUTE_IN_SECONDS, self::SWEEP, array(), self::GROUP, true );
		}
	}

	/**
	 * Stop the background job (deactivation).
	 */
	public static function unschedule() {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( self::SWEEP, array(), self::GROUP );
		}
	}

	/**
	 * Send the reminders that are due and delete old addresses.
	 */
	public static function sweep() {
		global $wpdb;
		$table = CSDWP_Tracker::table();
		$days  = max( 7, (int) self::option( 'csdwp_followup_keep_days' ) );
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET email = '', message = '' WHERE ( email <> '' OR message <> '' ) AND updated_at < %s", $table, CSDWP_Tracker::now( -$days * DAY_IN_SECONDS ) ) );

		if ( ! self::enabled() ) {
			return;
		}

		$ready = "status = 'open' AND email <> '' AND consent = 1 AND stopped = ''";
		$wait1 = self::delay( 1 );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $ready is a fixed string.
		$due = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE {$ready} AND followups = 0 AND updated_at BETWEEN %s AND %s ORDER BY updated_at LIMIT 25", $table, CSDWP_Tracker::now( -$wait1 - self::WINDOW ), CSDWP_Tracker::now( -$wait1 ) ) );
		if ( 'yes' === self::option( 'csdwp_followup2' ) ) {
			$wait2 = self::delay( 2 );
			$due   = array_merge( $due, $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE {$ready} AND followups = 1 AND updated_at <= %s AND followup_at BETWEEN %s AND %s ORDER BY followup_at LIMIT 25", $table, CSDWP_Tracker::now( -$wait1 ), CSDWP_Tracker::now( -$wait2 - self::WINDOW ), CSDWP_Tracker::now( -$wait2 ) ) ) );
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		foreach ( $due as $row ) {
			self::process( $row );
		}
	}

	/**
	 * Send one due reminder.
	 *
	 * @param object $row Donation row.
	 */
	private static function process( $row ) {
		global $wpdb;
		$table = CSDWP_Tracker::table();

		if ( self::opted_out( $row->email ) ) {
			CSDWP_Tracker::forget_email( $row->email, 'optout' );
			return;
		}

		// Never more than one donation's reminders per address in a week.
		$recent = $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i WHERE email_hash = %s AND id <> %d AND followup_at > %s LIMIT 1', $table, $row->email_hash, $row->id, CSDWP_Tracker::now( -WEEK_IN_SECONDS ) ) );
		if ( $recent ) {
			CSDWP_Tracker::update( $row->id, array( 'stopped' => 'duplicate' ) );
			return;
		}

		// Claim the row first, so two overlapping runs can't send the same reminder.
		$step    = (int) $row->followups + 1;
		$claimed = $wpdb->query( $wpdb->prepare( "UPDATE %i SET followups = %d, followup_at = %s WHERE id = %d AND followups = %d AND status = 'open' AND stopped = ''", $table, $step, CSDWP_Tracker::now(), $row->id, $row->followups ) );
		if ( ! $claimed || self::send( $row, $step ) ) {
			return;
		}

		// Not sent: put it back, and give up after three tries.
		$failures = (int) $row->failures + 1;
		CSDWP_Tracker::update(
			$row->id,
			array(
				'followups'   => (int) $row->followups,
				'followup_at' => $row->followup_at,
				'failures'    => $failures,
				'stopped'     => $failures >= 3 ? 'failed' : '',
			)
		);
	}

	/**
	 * Build and send a reminder in the donor's language.
	 *
	 * @param object $row  Donation row.
	 * @param int    $step 1 or 2.
	 * @return bool
	 */
	private static function send( $row, $step ) {
		WC()->mailer();
		require_once CSDWP_PATH . 'includes/class-csdwp-email-reminder.php';

		$switched = $row->locale && determine_locale() !== $row->locale && switch_to_locale( $row->locale );
		if ( $switched ) {
			csdwp_load_translations();
		}
		$email = new CSDWP_Email_Reminder();
		$sent  = $email->send_reminder( $row, $step );
		if ( $switched ) {
			restore_previous_locale();
		}
		return $sent;
	}

	/**
	 * Use our own heading in the reminder instead of WooCommerce's colored bar.
	 *
	 * @param string        $css   Email CSS.
	 * @param WC_Email|null $email Email being sent.
	 * @return string
	 */
	public static function email_styles( $css, $email = null ) {
		if ( $email instanceof WC_Email && 'csdwp_reminder' === $email->id ) {
			$css .= '#template_header,#template_header h1,#header_wrapper{display:none !important;mso-hide:all;font-size:0 !important;line-height:0 !important;padding:0 !important;margin:0 !important;}';
		}
		return $css;
	}

	/**
	 * Links in the reminder: finish the donation, or stop reminders.
	 */
	public static function handle_links() {
		// phpcs:disable WordPress.Security.NonceVerification -- the unguessable token in the link is the proof.
		if ( is_admin() ) {
			return;
		}
		if ( isset( $_GET['csdwp_finish'] ) ) {
			self::finish( CSDWP_Tracker::get( sanitize_key( wp_unslash( $_GET['csdwp_finish'] ) ) ) );
		} elseif ( isset( $_GET['csdwp_stop'] ) ) {
			self::stop( CSDWP_Tracker::get( sanitize_key( wp_unslash( $_GET['csdwp_stop'] ) ) ), isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] );
		}
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Put the donation back in the cart and open the checkout.
	 *
	 * @param object|null $row Donation row.
	 */
	private static function finish( $row ) {
		nocache_headers();
		if ( ! $row || ! WC()->session ) {
			self::page( __( 'This link no longer works', 'coffee-snack-donations-pro' ), __( 'You can still donate from our website.', 'coffee-snack-donations-pro' ) );
		}
		if ( in_array( $row->status, array( 'completed', 'on_hold' ), true ) ) {
			self::page( __( 'Thank you!', 'coffee-snack-donations-pro' ), __( 'We already have this donation, so there is nothing left to do.', 'coffee-snack-donations-pro' ) );
		}

		WC()->session->set( CSDWP_Tracker::SESSION_KEY, $row->token );
		$result = CSDW_Cart::add_donation(
			(float) $row->amount,
			array(
				'message' => (string) $row->message,
				'period'  => $row->period,
				'presets' => array( (float) $row->amount ),
			)
		);
		if ( is_wp_error( $result ) ) {
			self::page( __( 'This link no longer works', 'coffee-snack-donations-pro' ), $result->get_error_message() );
		}

		if ( ! $row->clicked_at ) {
			CSDWP_Tracker::update( $row->id, array( 'clicked_at' => CSDWP_Tracker::now() ) );
		}
		if ( $row->email && ! is_user_logged_in() && WC()->customer && ! WC()->customer->get_billing_email() ) {
			WC()->customer->set_billing_email( $row->email );
			WC()->customer->save();
		}
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	}

	/**
	 * Stop reminders for the address. Asks for a click first, because mail scanners open links on their own.
	 *
	 * @param object|null $row       Donation row.
	 * @param bool        $confirmed Whether the donor confirmed (or used the mail app's unsubscribe button).
	 */
	private static function stop( $row, $confirmed ) {
		global $wpdb;
		nocache_headers();
		if ( ! $row || ! $row->email_hash ) {
			self::page( __( 'No more reminders', 'coffee-snack-donations-pro' ), __( 'We have no reminders planned for you.', 'coffee-snack-donations-pro' ) );
		}
		if ( ! $confirmed ) {
			self::page(
				__( 'Stop donation reminders?', 'coffee-snack-donations-pro' ),
				__( 'We will not email you about unfinished donations again.', 'coffee-snack-donations-pro' ),
				'<form method="post"><button type="submit" class="button button-large">' . esc_html__( 'Stop reminders', 'coffee-snack-donations-pro' ) . '</button></form>'
			);
		}
		$wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i (email_hash, created_at) VALUES (%s, %s)', CSDWP_Tracker::optout_table(), $row->email_hash, CSDWP_Tracker::now() ) );
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET email = '', stopped = 'optout' WHERE email_hash = %s AND status IN ('open','removed')", CSDWP_Tracker::table(), $row->email_hash ) );
		self::page( __( 'No more reminders', 'coffee-snack-donations-pro' ), __( 'Done. We will not email you about unfinished donations again.', 'coffee-snack-donations-pro' ) );
	}

	/**
	 * Show a short message page and stop.
	 *
	 * @param string $title Title.
	 * @param string $text  Text.
	 * @param string $extra Extra HTML, already escaped.
	 */
	private static function page( $title, $text, $extra = '' ) {
		wp_die(
			'<h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $text ) . '</p>' . $extra // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the caller.
			. '<p><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( get_bloginfo( 'name' ) ) . '</a></p>',
			esc_html( $title ),
			array( 'response' => 200 )
		);
	}

	/**
	 * Personal data export.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public static function register_exporter( $exporters ) {
		$exporters['csdwp'] = array(
			'exporter_friendly_name' => __( 'Unfinished donations', 'coffee-snack-donations-pro' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Personal data erasure.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public static function register_eraser( $erasers ) {
		$erasers['csdwp'] = array(
			'eraser_friendly_name' => __( 'Unfinished donations', 'coffee-snack-donations-pro' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Export the unfinished donations of an address.
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public static function export( $email ) {
		global $wpdb;
		$items = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE email = %s AND email <> ''", CSDWP_Tracker::table(), $email ) ) as $row ) {
			$items[] = array(
				'group_id'    => 'csdwp',
				'group_label' => __( 'Unfinished donations', 'coffee-snack-donations-pro' ),
				'item_id'     => 'csdwp-' . $row->id,
				'data'        => array(
					array(
						'name'  => __( 'Email', 'coffee-snack-donations-pro' ),
						'value' => $row->email,
					),
					array(
						'name'  => __( 'Amount', 'coffee-snack-donations-pro' ),
						'value' => $row->amount . ' ' . $row->currency,
					),
					array(
						'name'  => __( 'Added', 'coffee-snack-donations-pro' ),
						'value' => $row->created_at . ' UTC',
					),
					array(
						'name'  => __( 'Message', 'coffee-snack-donations-pro' ),
						'value' => (string) $row->message,
					),
				),
			);
		}
		return array(
			'data' => $items,
			'done' => true,
		);
	}

	/**
	 * Erase an address from the donations. A "no reminders" request is kept as a hash, so it is still respected.
	 *
	 * @param string $email Email.
	 * @return array
	 */
	public static function erase( $email ) {
		global $wpdb;
		$count = $wpdb->query( $wpdb->prepare( "UPDATE %i SET email = '', email_hash = '', message = '', consent = 0 WHERE email_hash = %s", CSDWP_Tracker::table(), CSDWP_Tracker::hash_email( $email ) ) );
		return array(
			'items_removed'  => $count > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Suggested text for the site's privacy policy.
	 */
	public static function privacy_policy() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				'Coffee & Snack Donations Pro',
				'<p>' . esc_html__( 'When you start a donation, we record the amount and how far you got. If you type your email at checkout and don\'t finish, we may use it to send you up to two reminders. Every reminder has a link to stop them, and addresses from unfinished donations are deleted after a limited time.', 'coffee-snack-donations-pro' ) . '</p>'
			);
		}
	}
}
