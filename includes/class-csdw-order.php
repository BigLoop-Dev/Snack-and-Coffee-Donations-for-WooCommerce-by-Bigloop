<?php
/**
 * Marks donation orders and stores donor data on them.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Order handling for donations.
 */
class CSDW_Order {

	/**
	 * Hook in.
	 */
	public static function init() {
		// Runs for both the classic and the block (Store API) checkout.
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'add_line_item_meta' ), 10, 4 );

		add_filter( 'woocommerce_order_item_display_meta_key', array( __CLASS__, 'meta_label' ), 10, 2 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( __CLASS__, 'hide_internal_meta' ) );

		// Admin: show a "Donation" marker in the order list and order screen.
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( __CLASS__, 'add_column' ), 20 );
		add_filter( 'manage_edit-shop_order_columns', array( __CLASS__, 'add_column' ), 20 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_action( 'manage_shop_order_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'admin_order_badge' ) );

		// Admin: filter the order list to donations only.
		add_filter( 'views_woocommerce_page_wc-orders', array( __CLASS__, 'add_donations_view' ) );
		add_filter( 'views_edit-shop_order', array( __CLASS__, 'add_donations_view' ) );
		add_filter( 'woocommerce_order_list_table_prepare_items_query_args', array( __CLASS__, 'filter_admin_list_hpos' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_admin_list_cpt' ) );

		// Let wc_get_orders() filter donations on the legacy posts storage.
		add_filter( 'woocommerce_order_data_store_cpt_get_orders_query', array( __CLASS__, 'cpt_query_vars' ), 10, 2 );

		// Donations need no fulfilment, so paid donations go straight to Completed.
		add_filter( 'woocommerce_payment_complete_order_status', array( __CLASS__, 'autocomplete' ), 20, 3 );

		// WooCommerce Subscriptions: renewal orders of a donation subscription are donations too.
		add_filter( 'wcs_renewal_order_created', array( __CLASS__, 'flag_renewal' ), 10, 2 );
	}

	/**
	 * Translate our custom query var for the legacy posts storage.
	 *
	 * @param array $query      WP_Query args.
	 * @param array $query_vars wc_get_orders() args.
	 * @return array
	 */
	public static function cpt_query_vars( $query, $query_vars ) {
		if ( empty( $query_vars['csdw_donation'] ) ) {
			return $query;
		}
		$query['meta_query']   = isset( $query['meta_query'] ) ? (array) $query['meta_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		$query['meta_query'][] = 'only' === $query_vars['csdw_donation']
			? array(
				'key'   => '_csdw_is_donation',
				'value' => 'yes',
			)
			: array(
				'key'     => '_csdw_is_donation',
				'compare' => 'NOT EXISTS',
			);
		return $query;
	}

	/**
	 * Mark paid donation orders as completed.
	 *
	 * @param string   $status   Status.
	 * @param int      $order_id Order ID.
	 * @param WC_Order $order    Order.
	 * @return string
	 */
	public static function autocomplete( $status, $order_id, $order = null ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		if ( 'processing' === $status && $order && csdw_is_donation_order( $order ) ) {
			$only_donations = true;
			foreach ( $order->get_items() as $item ) {
				if ( 'yes' !== $item->get_meta( '_csdw_donation' ) ) {
					$only_donations = false;
					break;
				}
			}
			if ( $only_donations ) {
				/**
				 * Filter whether paid donation orders are completed automatically.
				 *
				 * @param bool     $autocomplete Default true.
				 * @param WC_Order $order        Order.
				 */
				return apply_filters( 'csdw_autocomplete_donations', true, $order ) ? 'completed' : $status;
			}
		}
		return $status;
	}

	/**
	 * Flag renewal orders created from a donation subscription.
	 *
	 * @param WC_Order        $renewal      Renewal order.
	 * @param WC_Subscription $subscription Subscription.
	 * @return WC_Order
	 */
	public static function flag_renewal( $renewal, $subscription ) {
		if ( $renewal instanceof WC_Order && csdw_is_donation_order( $subscription ) && ! csdw_is_donation_order( $renewal ) ) {
			$renewal->update_meta_data( '_csdw_is_donation', 'yes' );
			$renewal->save();
		}
		return $renewal;
	}

	/**
	 * Add a "Donations" link above the admin order list.
	 *
	 * @param array $views Views.
	 * @return array
	 */
	public static function add_donations_view( $views ) {
		$hpos = csdw_hpos_enabled();
		$url  = $hpos ? admin_url( 'admin.php?page=wc-orders&csdw_donations=1' ) : admin_url( 'edit.php?post_type=shop_order&csdw_donations=1' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		$current = ! empty( $_GET['csdw_donations'] );

		$views['csdw_donations'] = sprintf(
			'<a href="%s"%s>%s</a>',
			esc_url( $url ),
			$current ? ' class="current" aria-current="page"' : '',
			esc_html__( 'Donations', 'bigloop-coffee-snack-donations-for-woocommerce' )
		);
		return $views;
	}

	/**
	 * Filter the HPOS admin order list.
	 *
	 * @param array $args Query args.
	 * @return array
	 */
	public static function filter_admin_list_hpos( $args ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		if ( ! empty( $_GET['csdw_donations'] ) ) {
			$args = csdw_filter_order_query_args( $args, true );
		}
		return $args;
	}

	/**
	 * Filter the legacy posts admin order list.
	 *
	 * @param WP_Query $query Query.
	 */
	public static function filter_admin_list_cpt( $query ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		if ( ! is_admin() || ! $query->is_main_query() || empty( $_GET['csdw_donations'] ) || 'shop_order' !== $query->get( 'post_type' ) ) {
			return;
		}
		$meta   = (array) $query->get( 'meta_query' );
		$meta[] = array(
			'key'   => '_csdw_is_donation',
			'value' => 'yes',
		);
		$query->set( 'meta_query', $meta ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	}

	/**
	 * Copy donation data from the cart item onto the order item and flag the order.
	 *
	 * @param WC_Order_Item_Product $item          Order item.
	 * @param string                $cart_item_key Cart item key.
	 * @param array                 $values        Cart item values.
	 * @param WC_Order              $order         Order.
	 */
	public static function add_line_item_meta( $item, $cart_item_key, $values, $order ) {
		if ( empty( $values['csdw_donation'] ) ) {
			return;
		}

		$item->add_meta_data( '_csdw_donation', 'yes', true );

		$period = isset( $values['csdw_donation']['period'] ) ? (string) $values['csdw_donation']['period'] : 'once';
		$order->update_meta_data( '_csdw_period', $period );

		if ( ! empty( $values['csdw_donation']['message'] ) ) {
			$item->add_meta_data( 'csdw_donor_message', $values['csdw_donation']['message'], true );
			$order->update_meta_data( '_csdw_donor_message', $values['csdw_donation']['message'] );
		}

		$order->update_meta_data( '_csdw_is_donation', 'yes' );

		/**
		 * Fires when a donation line item is added to an order.
		 *
		 * @param WC_Order_Item_Product $item   Order item.
		 * @param array                 $values Cart item values.
		 * @param WC_Order              $order  Order.
		 */
		do_action( 'csdw_donation_order_item_created', $item, $values, $order );
	}

	/**
	 * Show the donor message on the order item with a readable label.
	 *
	 * @param string       $display_key Label.
	 * @param WC_Meta_Data $meta        Meta.
	 * @return string
	 */
	public static function meta_label( $display_key, $meta ) {
		if ( 'csdw_donor_message' === $meta->key ) {
			return __( 'Donor message', 'bigloop-coffee-snack-donations-for-woocommerce' );
		}
		return $display_key;
	}

	/**
	 * Hide internal flags in the admin order screen.
	 *
	 * @param string[] $keys Hidden keys.
	 * @return string[]
	 */
	public static function hide_internal_meta( $keys ) {
		$keys[] = '_csdw_donation';
		return $keys;
	}

	/**
	 * Add a "Donation" column to the orders list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function add_column( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'order_number' === $key ) {
				$new['csdw_donation'] = __( 'Donation', 'bigloop-coffee-snack-donations-for-woocommerce' );
			}
		}
		if ( ! isset( $new['csdw_donation'] ) ) {
			$new['csdw_donation'] = __( 'Donation', 'bigloop-coffee-snack-donations-for-woocommerce' );
		}
		return $new;
	}

	/**
	 * Render the "Donation" column.
	 *
	 * @param string       $column Column.
	 * @param int|WC_Order $order  Order or post ID.
	 */
	public static function render_column( $column, $order ) {
		if ( 'csdw_donation' !== $column ) {
			return;
		}
		if ( csdw_is_donation_order( $order ) ) {
			echo '<span class="dashicons dashicons-coffee" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Donation', 'bigloop-coffee-snack-donations-for-woocommerce' ) . '</span>';
		}
	}

	/**
	 * Show a donation badge and the donor message on the admin order screen.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function admin_order_badge( $order ) {
		if ( ! csdw_is_donation_order( $order ) ) {
			return;
		}
		echo '<p class="form-field form-field-wide"><strong>' . esc_html__( 'Donation order', 'bigloop-coffee-snack-donations-for-woocommerce' ) . '</strong></p>';
		$message = $order->get_meta( '_csdw_donor_message' );
		if ( $message ) {
			echo '<p class="form-field form-field-wide"><strong>' . esc_html__( 'Donor message:', 'bigloop-coffee-snack-donations-for-woocommerce' ) . '</strong><br>' . wp_kses_post( nl2br( esc_html( $message ) ) ) . '</p>';
		}
	}
}
