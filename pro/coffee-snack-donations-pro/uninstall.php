<?php
/**
 * Uninstall: remove the donation statistics and any stored addresses.
 *
 * The list of "no reminders" requests (hashes only) stays, so they are still respected after a reinstall.
 *
 * @package CoffeeSnackDonationsPro
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off cleanup on uninstall.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'csdwp_donations' ) );
delete_option( 'csdwp_db_version' );
delete_option( 'csdwp_tracking_since' );
