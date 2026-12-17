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
			return __( 'Donor message', 'coffee-snack-donations' );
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
				$new['csdw_donation'] = __( 'Donation', 'coffee-snack-donations' );
			}
		}
		if ( ! isset( $new['csdw_donation'] ) ) {
			$new['csdw_donation'] = __( 'Donation', 'coffee-snack-donations' );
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
			echo '<span class="dashicons dashicons-coffee" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Donation', 'coffee-snack-donations' ) . '</span>';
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
		echo '<p class="form-field form-field-wide"><strong>' . esc_html__( 'Donation order', 'coffee-snack-donations' ) . '</strong></p>';
		$message = $order->get_meta( '_csdw_donor_message' );
		if ( $message ) {
			echo '<p class="form-field form-field-wide"><strong>' . esc_html__( 'Donor message:', 'coffee-snack-donations' ) . '</strong><br>' . wp_kses_post( nl2br( esc_html( $message ) ) ) . '</p>';
		}
	}
}
