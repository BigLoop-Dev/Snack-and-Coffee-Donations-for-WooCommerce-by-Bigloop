<?php
/**
 * The hidden product that every donation is sold as.
 *
 * @package CoffeeSnackDonations
 */

defined( 'ABSPATH' ) || exit;

/**
 * Creates and protects the hidden donation product.
 */
class CSDW_Donation_Product {

	/**
	 * Hook in.
	 */
	public static function init() {
		// Recreate the product if it was deleted or trashed.
		add_action( 'admin_init', array( __CLASS__, 'maybe_repair' ) );

		// Keep it out of the shop, search and related products.
		add_filter( 'woocommerce_product_is_visible', array( __CLASS__, 'hide_from_catalog' ), 10, 2 );
		add_filter( 'woocommerce_related_products', array( __CLASS__, 'remove_from_ids' ) );

		// Don't let the product be bought through a plain add-to-cart link (no amount).
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'block_direct_add' ), 10, 2 );

		// Redirect visitors who land on the product page to the shop.
		add_action( 'template_redirect', array( __CLASS__, 'redirect_single_product' ) );

		// Warn admins editing the product.
		add_action( 'admin_notices', array( __CLASS__, 'edit_screen_notice' ) );
	}

	/**
	 * Create the donation product if it doesn't exist yet.
	 *
	 * @return int Product ID.
	 */
	public static function ensure_product() {
		$id      = (int) get_option( 'csdw_product_id', 0 );
		$product = $id ? wc_get_product( $id ) : false;

		if ( $product && 'trash' !== $product->get_status() ) {
			return $id;
		}

		if ( $product && 'trash' === $product->get_status() ) {
			wp_untrash_post( $id );
			$product = wc_get_product( $id );
			$product->set_status( 'publish' );
			$product->save();
			return $id;
		}

		$product = new WC_Product_Simple();
		$product->set_name( csdw_get_option( 'csdw_donation_title' ) );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'hidden' );
		$product->set_virtual( true );
		$product->set_sold_individually( true );
		$product->set_regular_price( '0' );
		$product->set_tax_status( 'none' );
		$product->set_reviews_allowed( false );
		$product->update_meta_data( '_csdw_donation_product', 'yes' );
		$id = $product->save();

		update_option( 'csdw_product_id', $id, false );

		return $id;
	}

	/**
	 * Create (or repair) the hidden subscription product for a billing period.
	 *
	 * @param string $period "month" or "year".
	 * @return int Product ID, 0 if WooCommerce Subscriptions is not active.
	 */
	public static function ensure_subscription_product( $period ) {
		if ( ! csdw_subscriptions_active() || ! in_array( $period, array( 'month', 'year' ), true ) ) {
			return 0;
		}

		$ids     = csdw_get_subscription_product_ids();
		$id      = isset( $ids[ $period ] ) ? (int) $ids[ $period ] : 0;
		$product = $id ? wc_get_product( $id ) : false;

		if ( $product && $product->is_type( 'subscription' ) ) {
			if ( 'publish' !== $product->get_status() ) {
				if ( 'trash' === $product->get_status() ) {
					wp_untrash_post( $id );
					$product = wc_get_product( $id );
				}
				$product->set_status( 'publish' );
				$product->save();
			}
			return $id;
		}

		$labels = array(
			'month' => __( 'Monthly donation', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			'year'  => __( 'Yearly donation', 'bigloop-coffee-snack-donations-for-woocommerce' ),
		);

		$product = new WC_Product_Subscription();
		$product->set_name( $labels[ $period ] );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'hidden' );
		$product->set_virtual( true );
		$product->set_sold_individually( true );
		$product->set_regular_price( '0' );
		$product->set_tax_status( 'none' );
		$product->set_reviews_allowed( false );
		$product->update_meta_data( '_csdw_donation_product', 'yes' );
		$product->update_meta_data( '_subscription_price', '0' );
		$product->update_meta_data( '_subscription_period', $period );
		$product->update_meta_data( '_subscription_period_interval', '1' );
		$product->update_meta_data( '_subscription_length', '0' );
		$product->update_meta_data( '_subscription_sign_up_fee', '0' );
		$product->update_meta_data( '_subscription_trial_length', '0' );
		$product->update_meta_data( '_subscription_trial_period', $period );
		$product->update_meta_data( '_subscription_limit', 'no' );
		$product->update_meta_data( '_subscription_one_time_shipping', 'no' );
		$id = $product->save();

		$ids[ $period ] = $id;
		update_option( 'csdw_subscription_product_ids', $ids, false );

		return $id;
	}

	/**
	 * Recreate the product on admin page loads if it went missing.
	 */
	public static function maybe_repair() {
		if ( ! current_user_can( 'manage_woocommerce' ) || wp_doing_ajax() ) {
			return;
		}
		$id      = csdw_get_donation_product_id();
		$product = $id ? wc_get_product( $id ) : false;
		if ( ! $product || 'publish' !== $product->get_status() ) {
			self::ensure_product();
		}
		foreach ( array_keys( csdw_get_recurring_periods() ) as $period ) {
			self::ensure_subscription_product( $period );
		}
	}

	/**
	 * Hide the donation product from catalog listings.
	 *
	 * @param bool $visible    Visible.
	 * @param int  $product_id Product ID.
	 * @return bool
	 */
	public static function hide_from_catalog( $visible, $product_id ) {
		return csdw_is_donation_product( $product_id ) ? false : $visible;
	}

	/**
	 * Remove the donation product from a list of IDs.
	 *
	 * @param int[] $ids Product IDs.
	 * @return int[]
	 */
	public static function remove_from_ids( $ids ) {
		$donation_ids = csdw_get_all_donation_product_ids();
		return array_values( array_filter( (array) $ids, static fn( $id ) => ! in_array( (int) $id, $donation_ids, true ) ) );
	}

	/**
	 * Block adding the donation product without going through the donation form.
	 *
	 * @param bool $passed     Validation result.
	 * @param int  $product_id Product ID.
	 * @return bool
	 */
	public static function block_direct_add( $passed, $product_id ) {
		if ( csdw_is_donation_product( $product_id ) ) {
			wc_add_notice( __( 'Please use the donation form to choose an amount.', 'bigloop-coffee-snack-donations-for-woocommerce' ), 'error' );
			return false;
		}
		return $passed;
	}

	/**
	 * Send visitors away from the donation product's own page.
	 */
	public static function redirect_single_product() {
		if ( is_singular( 'product' ) && csdw_is_donation_product( get_queried_object_id() ) ) {
			wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
			exit;
		}
	}

	/**
	 * Explain the product on its edit screen.
	 */
	public static function edit_screen_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'product' !== $screen->id ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of the post being edited.
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		if ( ! csdw_is_donation_product( $post_id ) ) {
			return;
		}
		$url = admin_url( 'admin.php?page=wc-settings&tab=csdw_donations' );
		printf(
			'<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'This hidden product is used by Coffee & Snack Donations to process every donation. Its price is set by the donor, so please don\'t delete it.', 'bigloop-coffee-snack-donations-for-woocommerce' ),
			esc_url( $url ),
			esc_html__( 'Donation settings', 'bigloop-coffee-snack-donations-for-woocommerce' )
		);
	}
}
