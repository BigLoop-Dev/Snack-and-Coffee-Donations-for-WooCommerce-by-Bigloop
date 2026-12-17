<?php
/**
 * Uninstall: remove settings and the hidden donation product.
 *
 * Donation orders are kept, since they are part of the store's sales records.
 *
 * @package CoffeeSnackDonations
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$csdw_product_id = (int) get_option( 'csdw_product_id', 0 );
if ( $csdw_product_id ) {
	wp_delete_post( $csdw_product_id, true );
}

$csdw_options = array(
	'csdw_product_id',
	'csdw_preset_amounts',
	'csdw_default_amount',
	'csdw_allow_custom',
	'csdw_custom_label',
	'csdw_min_amount',
	'csdw_max_amount',
	'csdw_enable_message',
	'csdw_message_max_length',
	'csdw_button_label',
	'csdw_after_add',
	'csdw_donation_title',
);

foreach ( $csdw_options as $csdw_option ) {
	delete_option( $csdw_option );
}
