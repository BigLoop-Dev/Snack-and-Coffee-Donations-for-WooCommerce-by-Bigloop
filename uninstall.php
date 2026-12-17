<?php
/**
 * Uninstall: remove settings and the hidden donation products.
 *
 * Donation orders and subscriptions are kept, since they are part of the store's sales records.
 *
 * @package CoffeeSnackDonations
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$csdw_product_ids   = array( (int) get_option( 'csdw_product_id', 0 ) );
$csdw_subscriptions = get_option( 'csdw_subscription_product_ids', array() );
if ( is_array( $csdw_subscriptions ) ) {
	$csdw_product_ids = array_merge( $csdw_product_ids, array_map( 'absint', $csdw_subscriptions ) );
}

foreach ( array_filter( $csdw_product_ids ) as $csdw_product_id ) {
	wp_delete_post( $csdw_product_id, true );
}

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup on uninstall.
$csdw_options = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'csdw_' ) . '%' ) );
foreach ( $csdw_options as $csdw_option ) {
	delete_option( $csdw_option );
}

delete_option( 'woocommerce_csdw_donation_receipt_settings' );
