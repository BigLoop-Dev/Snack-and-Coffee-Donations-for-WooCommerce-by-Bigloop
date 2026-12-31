<?php
/**
 * Records what happens to each donation between the cart and the payment.
 *
 * One row per donation someone puts in their cart. Changing the amount updates the row,
 * and donating again after paying starts a new one.
 *
 * @package CoffeeSnackDonationsPro
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- own table, live data.

/**
 * Donation tracking.
 */
class CSDWP_Tracker {

	const DB_VERSION  = '1';
	const SESSION_KEY = 'csdwp_token';
	const ORDER_META  = '_csdwp_token';

	/**
	 * Hook in.
	 */
	public static function init() {
		self::maybe_install();

		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'added' ), 20, 6 );
		add_action( 'woocommerce_cart_item_removed', array( __CLASS__, 'removed' ), 20, 2 );
		add_action( 'woocommerce_cart_item_restored', array( __CLASS__, 'undo_removed' ), 20, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'reached_checkout' ), 20 );

		// Runs for both the classic and the block checkout.
		add_action( 'csdw_donation_order_item_created', array( __CLASS__, 'link_order' ), 10, 3 );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'order_status_changed' ), 20, 4 );
	}

	/**
	 * Donations table.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'csdwp_donations';
	}

	/**
	 * Table with the hashes of addresses that asked for no more reminders.
	 *
	 * @return string
	 */
	public static function optout_table() {
		global $wpdb;
		return $wpdb->prefix . 'csdwp_optouts';
	}

	/**
	 * Create or update the tables. Checked on load because updates don't run the activation hook.
	 */
	public static function maybe_install() {
		if ( self::DB_VERSION === get_option( 'csdwp_db_version' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$optouts = self::optout_table();
		$collate = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				token char(32) NOT NULL,
				visitor char(32) NOT NULL DEFAULT '',
				status varchar(20) NOT NULL DEFAULT 'open',
				amount decimal(19,4) NOT NULL DEFAULT 0,
				currency char(3) NOT NULL DEFAULT '',
				period varchar(10) NOT NULL DEFAULT 'once',
				message text NULL,
				locale varchar(20) NOT NULL DEFAULT '',
				email varchar(200) NOT NULL DEFAULT '',
				email_hash char(64) NOT NULL DEFAULT '',
				consent tinyint(1) NOT NULL DEFAULT 0,
				stopped varchar(20) NOT NULL DEFAULT '',
				followups tinyint(3) unsigned NOT NULL DEFAULT 0,
				failures tinyint(3) unsigned NOT NULL DEFAULT 0,
				recovered tinyint(1) NOT NULL DEFAULT 0,
				order_id bigint(20) unsigned NOT NULL DEFAULT 0,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				checkout_at datetime NULL,
				email_at datetime NULL,
				followup_at datetime NULL,
				clicked_at datetime NULL,
				completed_at datetime NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY token (token),
				KEY created_at (created_at),
				KEY due (status,followups,updated_at),
				KEY email_hash (email_hash)
			) {$collate};"
		);
		dbDelta(
			"CREATE TABLE {$optouts} (
				email_hash char(64) NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (email_hash)
			) {$collate};"
		);

		add_option( 'csdwp_tracking_since', time(), '', false );
		update_option( 'csdwp_db_version', self::DB_VERSION );
	}

	/**
	 * Current time as stored in the table (UTC).
	 *
	 * @param int $offset Seconds to add.
	 * @return string
	 */
	public static function now( $offset = 0 ) {
		return gmdate( 'Y-m-d H:i:s', time() + $offset );
	}

	/**
	 * Hash used to recognize an address without keeping it.
	 *
	 * @param string $email Email.
	 * @return string
	 */
	public static function hash_email( $email ) {
		return hash( 'sha256', strtolower( trim( $email ) ) );
	}

	/**
	 * Get a row.
	 *
	 * @param string $token Token.
	 * @return object|null
	 */
	public static function get( $token ) {
		global $wpdb;
		if ( ! is_string( $token ) || ! preg_match( '/^[a-f0-9]{32}$/', $token ) ) {
			return null;
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE token = %s', self::table(), $token ) );
	}

	/**
	 * Update a row.
	 *
	 * @param int   $id   Row ID.
	 * @param array $data Columns.
	 */
	public static function update( $id, $data ) {
		global $wpdb;
		$wpdb->update( self::table(), $data, array( 'id' => (int) $id ) );
	}

	/**
	 * The donation in the current cart, if any.
	 *
	 * @return array|null
	 */
	public static function cart_donation() {
		if ( function_exists( 'WC' ) && WC()->cart ) {
			foreach ( WC()->cart->get_cart() as $item ) {
				if ( ! empty( $item['csdw_donation'] ) ) {
					return $item['csdw_donation'];
				}
			}
		}
		return null;
	}

	/**
	 * Row of the current visitor's unfinished donation.
	 *
	 * @return object|null
	 */
	public static function current() {
		$row = WC()->session ? self::get( WC()->session->get( self::SESSION_KEY ) ) : null;
		return $row && in_array( $row->status, array( 'open', 'removed' ), true ) ? $row : null;
	}

	/**
	 * Start following a donation, or update the one already followed.
	 *
	 * @param array $donation Donation data from the cart item.
	 */
	private static function record( $donation ) {
		global $wpdb;
		if ( ! WC()->session ) {
			return;
		}
		$data = array(
			'status'     => 'open',
			'amount'     => isset( $donation['amount'] ) ? (float) $donation['amount'] : 0,
			'currency'   => get_woocommerce_currency(),
			'period'     => isset( $donation['period'] ) ? (string) $donation['period'] : 'once',
			'message'    => isset( $donation['message'] ) ? (string) $donation['message'] : '',
			'locale'     => determine_locale(),
			'updated_at' => self::now(),
		);

		$row = self::current();
		if ( $row ) {
			self::update( $row->id, $data );
			return;
		}

		$token = bin2hex( random_bytes( 16 ) );
		$data += array(
			'token'      => $token,
			'visitor'    => md5( (string) WC()->session->get_customer_id() ),
			'created_at' => self::now(),
		);
		if ( $wpdb->insert( self::table(), $data ) ) {
			WC()->session->set( self::SESSION_KEY, $token );
		}
	}

	/**
	 * A donation was added to the cart.
	 *
	 * @param string $key          Cart item key.
	 * @param int    $product_id   Product ID.
	 * @param int    $quantity     Quantity.
	 * @param int    $variation_id Variation ID.
	 * @param array  $variation    Variation.
	 * @param array  $item_data    Cart item data.
	 */
	public static function added( $key, $product_id, $quantity, $variation_id, $variation, $item_data ) {
		if ( ! empty( $item_data['csdw_donation'] ) ) {
			self::record( $item_data['csdw_donation'] );
		}
	}

	/**
	 * The donor took the donation out of the cart, so it gets no reminders.
	 *
	 * @param string  $key  Cart item key.
	 * @param WC_Cart $cart Cart.
	 */
	public static function removed( $key, $cart ) {
		if ( empty( $cart->removed_cart_contents[ $key ]['csdw_donation'] ) ) {
			return;
		}
		$row = self::current();
		if ( $row ) {
			self::update( $row->id, array( 'status' => 'removed' ) );
		}
	}

	/**
	 * The donor clicked "Undo" after removing the donation.
	 *
	 * @param string  $key  Cart item key.
	 * @param WC_Cart $cart Cart.
	 */
	public static function undo_removed( $key, $cart ) {
		$item = $cart->get_cart_item( $key );
		if ( ! empty( $item['csdw_donation'] ) ) {
			self::record( $item['csdw_donation'] );
		}
	}

	/**
	 * The donor opened the checkout page.
	 */
	public static function reached_checkout() {
		if ( ! is_checkout() || is_wc_endpoint_url() ) {
			return;
		}
		$donation = self::cart_donation();
		if ( ! $donation ) {
			return;
		}
		$row = self::current();
		if ( ! $row ) {
			self::record( $donation );
			$row = self::current();
		}
		if ( $row ) {
			$data = array( 'updated_at' => self::now() );
			if ( ! $row->checkout_at ) {
				$data['checkout_at'] = self::now();
			}
			self::update( $row->id, $data );
		}
	}

	/**
	 * Remember which donation an order belongs to.
	 *
	 * @param WC_Order_Item_Product $item   Order item.
	 * @param array                 $values Cart item values.
	 * @param WC_Order              $order  Order.
	 */
	public static function link_order( $item, $values, $order ) {
		$row = self::current();
		if ( $row ) {
			$order->update_meta_data( self::ORDER_META, $row->token );
		}
	}

	/**
	 * Close the donation when its order is paid, or placed with a payment that arrives later.
	 *
	 * @param int      $order_id Order ID.
	 * @param string   $from     Old status.
	 * @param string   $to       New status.
	 * @param WC_Order $order    Order.
	 */
	public static function order_status_changed( $order_id, $from, $to, $order ) {
		$paid = in_array( $to, wc_get_is_paid_statuses(), true );
		if ( ( ! $paid && 'on-hold' !== $to ) || ! $order instanceof WC_Order || ! csdw_is_donation_order( $order ) ) {
			return;
		}

		$row = self::get( (string) $order->get_meta( self::ORDER_META ) );
		// Renewals can carry the first order's token; that donation is already closed.
		if ( $row && 'completed' !== $row->status ) {
			self::close( $row, $order_id, $paid );
		}

		// This donor has donated, so reminders about their other unfinished donations stop too.
		self::forget_email( $order->get_billing_email(), 'donated' );
	}

	/**
	 * Mark a donation as paid, or as ordered and waiting for the payment.
	 *
	 * @param object $row      Donation row.
	 * @param int    $order_id Order ID.
	 * @param bool   $paid     Whether it is paid.
	 */
	private static function close( $row, $order_id, $paid ) {
		$now  = self::now();
		$data = array(
			'status'      => $paid ? 'completed' : 'on_hold',
			'order_id'    => (int) $order_id,
			'updated_at'  => $now,
			'checkout_at' => $row->checkout_at ? $row->checkout_at : $now,
			'email_at'    => $row->email_at ? $row->email_at : $now,
			// The order has these now.
			'email'       => '',
			'message'     => '',
		);
		if ( $paid ) {
			$data['completed_at'] = $now;
			$data['recovered']    = $row->clicked_at ? 1 : 0;
		}
		self::update( $row->id, $data );
	}

	/**
	 * Stop reminders for an address and drop it from unfinished donations.
	 *
	 * @param string $email  Email.
	 * @param string $reason Reason stored on the rows.
	 */
	public static function forget_email( $email, $reason ) {
		global $wpdb;
		if ( '' !== (string) $email ) {
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET email = '', stopped = %s WHERE email_hash = %s AND status IN ('open','removed')", self::table(), $reason, self::hash_email( $email ) ) );
		}
	}
}
