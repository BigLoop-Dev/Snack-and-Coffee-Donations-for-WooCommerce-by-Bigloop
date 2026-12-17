<?php
/**
 * My Account "Donations" tab, and hiding donations from the Orders tab.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * My Account integration.
 */
class CSDW_Account {

	const ENDPOINT = 'donations';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_flush_rewrite_rules' ), 99 );

		if ( 'yes' === csdw_get_option( 'csdw_myaccount_enabled' ) ) {
			add_filter( 'woocommerce_get_query_vars', array( __CLASS__, 'add_query_var' ) );
			add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'add_menu_item' ) );
			add_filter( 'woocommerce_endpoint_' . self::ENDPOINT . '_title', array( __CLASS__, 'endpoint_title' ) );
			add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( __CLASS__, 'render' ) );
		}

		if ( 'yes' === csdw_get_option( 'csdw_hide_from_orders' ) && 'yes' === csdw_get_option( 'csdw_myaccount_enabled' ) ) {
			add_filter( 'woocommerce_my_account_my_orders_query', array( __CLASS__, 'exclude_from_orders' ) );
		}
	}

	/**
	 * Register the endpoint with WooCommerce (which adds the rewrite rule).
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	public static function add_query_var( $vars ) {
		$vars[ self::ENDPOINT ] = self::ENDPOINT;
		return $vars;
	}

	/**
	 * Flush rewrite rules once after activation or when the tab is switched on or off.
	 */
	public static function maybe_flush_rewrite_rules() {
		if ( 'yes' === get_option( 'csdw_flush_rewrite_rules' ) ) {
			delete_option( 'csdw_flush_rewrite_rules' );
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Add the tab after Orders.
	 *
	 * @param array $items Menu items.
	 * @return array
	 */
	public static function add_menu_item( $items ) {
		$label = (string) csdw_get_option( 'csdw_myaccount_label' );
		$new   = array();
		foreach ( $items as $key => $item ) {
			$new[ $key ] = $item;
			if ( 'orders' === $key ) {
				$new[ self::ENDPOINT ] = $label;
			}
		}
		if ( ! isset( $new[ self::ENDPOINT ] ) ) {
			$new[ self::ENDPOINT ] = $label;
		}
		return $new;
	}

	/**
	 * Page title for the endpoint.
	 *
	 * @return string
	 */
	public static function endpoint_title() {
		return (string) csdw_get_option( 'csdw_myaccount_label' );
	}

	/**
	 * Keep donation orders out of the regular Orders tab.
	 *
	 * @param array $args wc_get_orders() args.
	 * @return array
	 */
	public static function exclude_from_orders( $args ) {
		return csdw_filter_order_query_args( $args, false );
	}

	/**
	 * Render the Donations tab.
	 *
	 * @param int|string $current_page Page number.
	 */
	public static function render( $current_page = 1 ) {
		$customer_id  = get_current_user_id();
		$current_page = max( 1, absint( $current_page ) );
		$per_page     = 10;

		$query = wc_get_orders(
			csdw_filter_order_query_args(
				array(
					'customer_id' => $customer_id,
					'type'        => 'shop_order',
					'limit'       => $per_page,
					'paged'       => $current_page,
					'paginate'    => true,
					'orderby'     => 'date',
					'order'       => 'DESC',
				),
				true
			)
		);

		$subscriptions = array();
		if ( csdw_subscriptions_active() ) {
			foreach ( wcs_get_users_subscriptions( $customer_id ) as $subscription ) {
				if ( csdw_is_donation_order( $subscription ) ) {
					$subscriptions[] = $subscription;
				}
			}
		}

		csdw_get_template(
			'myaccount/donations.php',
			array(
				'orders'        => $query->orders,
				'max_pages'     => (int) $query->max_num_pages,
				'current_page'  => $current_page,
				'subscriptions' => $subscriptions,
				'totals'        => self::get_totals( $customer_id ),
			)
		);
	}

	/**
	 * Lifetime totals for a donor, grouped by currency.
	 *
	 * @param int $customer_id Customer ID.
	 * @return array{count:int,amounts:array<string,float>}
	 */
	public static function get_totals( $customer_id ) {
		$ids = wc_get_orders(
			csdw_filter_order_query_args(
				array(
					'customer_id' => $customer_id,
					'type'        => 'shop_order',
					'status'      => array( 'wc-completed', 'wc-processing' ),
					'limit'       => -1,
					'return'      => 'ids',
				),
				true
			)
		);

		$amounts = array();
		foreach ( $ids as $id ) {
			$order = wc_get_order( $id );
			if ( ! $order ) {
				continue;
			}
			$currency             = $order->get_currency();
			$amounts[ $currency ] = ( isset( $amounts[ $currency ] ) ? $amounts[ $currency ] : 0 ) + (float) $order->get_total() - (float) $order->get_total_refunded();
		}

		return array(
			'count'   => count( $ids ),
			'amounts' => $amounts,
		);
	}
}
