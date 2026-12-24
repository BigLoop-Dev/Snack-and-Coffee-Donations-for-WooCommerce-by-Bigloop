<?php
/**
 * My Account > Donations.
 *
 * Override by copying to yourtheme/coffee-snack-donations/myaccount/donations.php.
 *
 * @package CoffeeSnackDonations
 *
 * @var WC_Order[]        $orders
 * @var int               $max_pages
 * @var int               $current_page
 * @var WC_Subscription[] $subscriptions
 * @var array             $totals
 */

defined( 'ABSPATH' ) || exit;

wp_enqueue_style( 'csdw-form' );
?>

<div class="csdw-account">

	<?php if ( $totals['count'] > 0 ) : ?>
		<div class="csdw-account-summary">
			<div class="csdw-account-summary__item">
				<span class="csdw-account-summary__value">
					<?php
					$csdw_parts = array();
					foreach ( $totals['amounts'] as $csdw_currency => $csdw_total ) {
						$csdw_parts[] = wc_price( $csdw_total, array( 'currency' => $csdw_currency ) );
					}
					echo wp_kses_post( implode( ' + ', $csdw_parts ) );
					?>
				</span>
				<?php esc_html_e( 'Donated in total', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?>
			</div>
			<div class="csdw-account-summary__item">
				<span class="csdw-account-summary__value"><?php echo esc_html( number_format_i18n( $totals['count'] ) ); ?></span>
				<?php echo esc_html( _n( 'Donation', 'Donations', $totals['count'], 'bigloop-coffee-snack-donations-for-woocommerce' ) ); ?>
			</div>
			<?php if ( ! empty( $subscriptions ) ) : ?>
				<div class="csdw-account-summary__item">
					<span class="csdw-account-summary__value"><?php echo esc_html( number_format_i18n( count( array_filter( $subscriptions, static fn( $s ) => $s->has_status( 'active' ) ) ) ) ); ?></span>
					<?php esc_html_e( 'Active recurring donations', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $subscriptions ) ) : ?>
		<h3><?php esc_html_e( 'Recurring donations', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></h3>
		<table class="woocommerce-orders-table shop_table shop_table_responsive my_account_orders csdw-subscriptions-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Amount', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Next payment', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></th>
					<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $subscriptions as $csdw_subscription ) : ?>
					<tr>
						<td data-title="<?php esc_attr_e( 'Amount', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?>"><?php echo wp_kses_post( $csdw_subscription->get_formatted_order_total() ); ?></td>
						<td data-title="<?php esc_attr_e( 'Status', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?>"><?php echo esc_html( wcs_get_subscription_status_name( $csdw_subscription->get_status() ) ); ?></td>
						<td data-title="<?php esc_attr_e( 'Next payment', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?>">
							<?php
							$csdw_next = $csdw_subscription->get_time( 'next_payment', 'site' );
							echo $csdw_next ? esc_html( date_i18n( wc_date_format(), $csdw_next ) ) : '&ndash;';
							?>
						</td>
						<td>
							<a class="woocommerce-button button view" href="<?php echo esc_url( $csdw_subscription->get_view_order_url() ); ?>"><?php esc_html_e( 'Manage', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<?php if ( ! empty( $orders ) ) : ?>
		<?php if ( ! empty( $subscriptions ) ) : ?>
			<h3><?php esc_html_e( 'Donation history', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></h3>
		<?php endif; ?>
		<table class="woocommerce-orders-table shop_table shop_table_responsive my_account_orders csdw-donations-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Date', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Amount', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Type', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></th>
					<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $orders as $csdw_order ) : ?>
					<?php
					$csdw_period  = (string) $csdw_order->get_meta( '_csdw_period' );
					$csdw_type    = in_array( $csdw_period, array( 'month', 'year' ), true ) || ( function_exists( 'wcs_order_contains_renewal' ) && wcs_order_contains_renewal( $csdw_order ) )
						? __( 'Recurring', 'bigloop-coffee-snack-donations-for-woocommerce' )
						: __( 'One-time', 'bigloop-coffee-snack-donations-for-woocommerce' );
					$csdw_message = (string) $csdw_order->get_meta( '_csdw_donor_message' );
					?>
					<tr>
						<td data-title="<?php esc_attr_e( 'Date', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?>">
							<time datetime="<?php echo esc_attr( $csdw_order->get_date_created() ? $csdw_order->get_date_created()->date( 'c' ) : '' ); ?>"><?php echo esc_html( wc_format_datetime( $csdw_order->get_date_created() ) ); ?></time>
							<?php if ( '' !== $csdw_message ) : ?>
								<span class="csdw-account-message">&ldquo;<?php echo esc_html( wp_trim_words( $csdw_message, 12 ) ); ?>&rdquo;</span>
							<?php endif; ?>
						</td>
						<td data-title="<?php esc_attr_e( 'Amount', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?>"><?php echo wp_kses_post( $csdw_order->get_formatted_order_total() ); ?></td>
						<td data-title="<?php esc_attr_e( 'Type', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?>"><?php echo esc_html( $csdw_type ); ?></td>
						<td data-title="<?php esc_attr_e( 'Status', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?>"><?php echo esc_html( wc_get_order_status_name( $csdw_order->get_status() ) ); ?></td>
						<td>
							<a class="woocommerce-button button view" href="<?php echo esc_url( $csdw_order->get_view_order_url() ); ?>"><?php esc_html_e( 'View', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php if ( $max_pages > 1 ) : ?>
			<div class="woocommerce-pagination woocommerce-pagination--without-numbers woocommerce-Pagination">
				<?php if ( $current_page > 1 ) : ?>
					<a class="woocommerce-button woocommerce-button--previous woocommerce-Button woocommerce-Button--previous button" href="<?php echo esc_url( wc_get_endpoint_url( CSDW_Account::ENDPOINT, $current_page - 1 ) ); ?>"><?php esc_html_e( 'Previous', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></a>
				<?php endif; ?>
				<?php if ( $current_page < $max_pages ) : ?>
					<a class="woocommerce-button woocommerce-button--next woocommerce-Button woocommerce-Button--next button" href="<?php echo esc_url( wc_get_endpoint_url( CSDW_Account::ENDPOINT, $current_page + 1 ) ); ?>"><?php esc_html_e( 'Next', 'bigloop-coffee-snack-donations-for-woocommerce' ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>

	<?php elseif ( empty( $subscriptions ) ) : ?>
		<?php wc_print_notice( esc_html__( 'You haven\'t made any donations yet.', 'bigloop-coffee-snack-donations-for-woocommerce' ), 'notice' ); ?>
	<?php endif; ?>

</div>
