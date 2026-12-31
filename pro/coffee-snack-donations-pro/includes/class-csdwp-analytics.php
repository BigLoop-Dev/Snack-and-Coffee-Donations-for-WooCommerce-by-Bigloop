<?php
/**
 * WooCommerce > Donation analytics.
 *
 * @package CoffeeSnackDonationsPro
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- own table, live data.

/**
 * Analytics screen. Every number is about donations first added to a cart in the chosen period.
 */
class CSDWP_Analytics {

	const PAGE = 'csdwp-analytics';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CSDWP_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Screen URL.
	 *
	 * @param string $range Period.
	 * @return string
	 */
	public static function url( $range = '' ) {
		return admin_url( 'admin.php?page=' . self::PAGE . ( $range ? '&range=' . $range : '' ) );
	}

	/**
	 * Add the menu item.
	 */
	public static function menu() {
		$title = __( 'Donation analytics', 'coffee-snack-donations-pro' );
		add_submenu_page( 'woocommerce', $title, $title, 'manage_woocommerce', self::PAGE, array( __CLASS__, 'render' ) );
	}

	/**
	 * Link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Analytics', 'coffee-snack-donations-pro' ) . '</a>' );
		return $links;
	}

	/**
	 * Styles.
	 */
	public static function assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen check only.
		if ( isset( $_GET['page'] ) && self::PAGE === $_GET['page'] ) {
			wp_enqueue_style( 'csdwp-analytics', CSDWP_URL . 'assets/css/analytics.css', array(), CSDWP_VERSION );
		}
	}

	/**
	 * Periods to choose from.
	 *
	 * @return array<string,string>
	 */
	private static function ranges() {
		return array(
			'7d'  => __( 'Last 7 days', 'coffee-snack-donations-pro' ),
			'30d' => __( 'Last 30 days', 'coffee-snack-donations-pro' ),
			'90d' => __( 'Last 90 days', 'coffee-snack-donations-pro' ),
			'12m' => __( 'Last 12 months', 'coffee-snack-donations-pro' ),
		);
	}

	/**
	 * First moment of a period, in the site's timezone.
	 *
	 * @param string $range Period.
	 * @return DateTimeImmutable
	 */
	private static function start( $range ) {
		$today = new DateTimeImmutable( 'today', wp_timezone() );
		if ( '12m' === $range ) {
			return $today->modify( 'first day of this month' )->modify( '-11 months' );
		}
		return $today->modify( '-' . ( (int) $range - 1 ) . ' days' );
	}

	/**
	 * Totals for a period.
	 *
	 * @param string $since Start (UTC).
	 * @return array<string,int>
	 */
	public static function totals( $since ) {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS donations,
					COUNT(DISTINCT visitor) AS people,
					COUNT(DISTINCT CASE WHEN checkout_at IS NOT NULL THEN visitor END) AS checkout,
					COUNT(DISTINCT CASE WHEN email_at IS NOT NULL THEN visitor END) AS email,
					COUNT(DISTINCT CASE WHEN status = 'completed' THEN visitor END) AS donors,
					SUM(status = 'completed') AS completed,
					SUM(followups) AS emails,
					SUM(followups > 0) AS reminded,
					SUM(clicked_at IS NOT NULL) AS clicked,
					SUM(status = 'completed' AND recovered = 1) AS recovered
				FROM %i WHERE created_at >= %s",
				CSDWP_Tracker::table(),
				$since
			),
			ARRAY_A
		);
		return array_map( 'intval', (array) $row );
	}

	/**
	 * Money received, per currency.
	 *
	 * @param string $since     Start (UTC).
	 * @param bool   $recovered Only donations that came back through a reminder.
	 * @return string Formatted amounts.
	 */
	private static function money( $since, $recovered = false ) {
		global $wpdb;
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT currency, SUM(amount) AS total FROM %i WHERE created_at >= %s AND status = 'completed' AND recovered >= %d GROUP BY currency ORDER BY total DESC", CSDWP_Tracker::table(), $since, $recovered ? 1 : 0 ) );
		$parts = array();
		foreach ( $rows as $row ) {
			$parts[] = wc_price( $row->total, array( 'currency' => $row->currency ) );
		}
		return $parts ? implode( ' + ', $parts ) : wc_price( 0 );
	}

	/**
	 * Donations added and finished per day or month.
	 *
	 * @param string            $range Period.
	 * @param DateTimeImmutable $start Start.
	 * @param string            $since Start (UTC).
	 * @return array<int,array{label:string,added:int,done:int}>
	 */
	private static function series( $range, $start, $since ) {
		global $wpdb;
		$months = '12m' === $range;
		$rows   = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE_FORMAT(DATE_ADD(created_at, INTERVAL %d SECOND), %s) AS bucket, COUNT(*) AS added, SUM(status = 'completed') AS done FROM %i WHERE created_at >= %s GROUP BY bucket",
				wp_timezone()->getOffset( new DateTimeImmutable() ),
				$months ? '%Y-%m' : '%Y-%m-%d',
				CSDWP_Tracker::table(),
				$since
			),
			OBJECT_K
		);
		$out    = array();
		$count  = $months ? 12 : (int) $range;
		for ( $i = 0; $i < $count; $i++ ) {
			$date  = $start->modify( '+' . $i . ( $months ? ' months' : ' days' ) );
			$key   = $date->format( $months ? 'Y-m' : 'Y-m-d' );
			$out[] = array(
				'label' => wp_date( $months ? 'M Y' : 'M j', $date->getTimestamp() ),
				'added' => isset( $rows[ $key ] ) ? (int) $rows[ $key ]->added : 0,
				'done'  => isset( $rows[ $key ] ) ? (int) $rows[ $key ]->done : 0,
			);
		}
		return $out;
	}

	/**
	 * Percentage text.
	 *
	 * @param int $part  Part.
	 * @param int $whole Whole.
	 * @return string
	 */
	private static function percent( $part, $whole ) {
		return $whole > 0 ? number_format_i18n( 100 * $part / $whole ) . '%' : '–';
	}

	/**
	 * Render the screen.
	 */
	public static function render() {
		$ranges = self::ranges();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
		$range = isset( $_GET['range'] ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : '30d';
		$range = isset( $ranges[ $range ] ) ? $range : '30d';
		$start = self::start( $range );
		$since = $start->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
		$t     = self::totals( $since );
		?>
		<div class="wrap csdwp-an">
			<header class="csdwp-an__head">
				<h1><?php esc_html_e( 'Donation analytics', 'coffee-snack-donations-pro' ); ?></h1>
				<nav aria-label="<?php esc_attr_e( 'Period', 'coffee-snack-donations-pro' ); ?>">
					<?php foreach ( $ranges as $key => $label ) : ?>
						<a href="<?php echo esc_url( self::url( $key ) ); ?>"<?php echo $key === $range ? ' class="is-active" aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>
			</header>

			<?php if ( ! CSDWP_Followups::enabled() ) : ?>
				<p class="csdwp-an__hint">
					<?php esc_html_e( 'Follow-up emails are off, so people who leave the checkout get no reminder.', 'coffee-snack-donations-pro' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=csdw_donations' ) ); ?>"><?php esc_html_e( 'Turn them on in the Follow-ups settings', 'coffee-snack-donations-pro' ); ?></a>
				</p>
			<?php endif; ?>

			<div class="csdwp-an__tiles">
				<?php
				self::tile(
					__( 'People who added a donation', 'coffee-snack-donations-pro' ),
					esc_html( number_format_i18n( $t['people'] ) ),
					/* translators: %s: number of donations. */
					sprintf( _n( '%s donation added to the cart', '%s donations added to the cart', $t['donations'], 'coffee-snack-donations-pro' ), number_format_i18n( $t['donations'] ) )
				);
				self::tile(
					__( 'People who donated', 'coffee-snack-donations-pro' ),
					esc_html( number_format_i18n( $t['donors'] ) ),
					/* translators: %s: percentage. */
					sprintf( __( '%s of those who added one', 'coffee-snack-donations-pro' ), self::percent( $t['donors'], $t['people'] ) )
				);
				self::tile(
					__( 'Donated', 'coffee-snack-donations-pro' ),
					self::money( $since ),
					__( 'First payments only, without renewals', 'coffee-snack-donations-pro' )
				);
				self::tile(
					__( 'Won back by follow-ups', 'coffee-snack-donations-pro' ),
					self::money( $since, true ),
					/* translators: 1: number of donations won back, 2: number of people reminded. */
					sprintf( __( '%1$s of %2$s reminded donations', 'coffee-snack-donations-pro' ), number_format_i18n( $t['recovered'] ), number_format_i18n( $t['reminded'] ) )
				);
				?>
			</div>

			<div class="csdwp-an__cols">
				<section class="csdwp-an__card">
					<h2><?php esc_html_e( 'Where people stop', 'coffee-snack-donations-pro' ); ?></h2>
					<?php
					self::bars(
						array(
							__( 'Added to cart', 'coffee-snack-donations-pro' )   => $t['people'],
							__( 'Opened checkout', 'coffee-snack-donations-pro' ) => $t['checkout'],
							__( 'Entered email', 'coffee-snack-donations-pro' )   => $t['email'],
							__( 'Donated', 'coffee-snack-donations-pro' )         => $t['donors'],
						)
					);
					?>
				</section>
				<section class="csdwp-an__card">
					<h2><?php esc_html_e( 'Follow-up emails', 'coffee-snack-donations-pro' ); ?></h2>
					<?php
					self::bars(
						array(
							__( 'Donations reminded', 'coffee-snack-donations-pro' ) => $t['reminded'],
							__( 'Clicked the email', 'coffee-snack-donations-pro' )  => $t['clicked'],
							__( 'Donated after it', 'coffee-snack-donations-pro' )   => $t['recovered'],
						)
					);
					?>
					<p class="csdwp-an__small">
						<?php
						/* translators: %s: number of emails. */
						echo esc_html( sprintf( _n( '%s email sent', '%s emails sent', $t['emails'], 'coffee-snack-donations-pro' ), number_format_i18n( $t['emails'] ) ) );
						?>
					</p>
				</section>
			</div>

			<section class="csdwp-an__card">
				<h2><?php esc_html_e( 'Donations added to the cart', 'coffee-snack-donations-pro' ); ?></h2>
				<?php self::chart( self::series( $range, $start, $since ) ); ?>
			</section>

			<section class="csdwp-an__card">
				<h2><?php esc_html_e( 'By amount', 'coffee-snack-donations-pro' ); ?></h2>
				<?php self::amounts( $since ); ?>
			</section>

			<section class="csdwp-an__card">
				<h2><?php esc_html_e( 'Latest unfinished donations', 'coffee-snack-donations-pro' ); ?></h2>
				<?php self::unfinished( $since ); ?>
			</section>

			<p class="csdwp-an__small">
				<?php
				/* translators: %s: date. */
				echo esc_html( sprintf( __( 'Counting since %s. Everything on this page is about donations first added in the chosen period.', 'coffee-snack-donations-pro' ), wp_date( get_option( 'date_format' ), (int) get_option( 'csdwp_tracking_since' ) ) ) );
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Number tile.
	 *
	 * @param string $label Label.
	 * @param string $value Value HTML, already escaped.
	 * @param string $note  Note.
	 */
	private static function tile( $label, $value, $note ) {
		echo '<div class="csdwp-an__card csdwp-an__tile"><span class="csdwp-an__label">' . esc_html( $label ) . '</span><strong>' . wp_kses_post( $value ) . '</strong><span class="csdwp-an__small">' . esc_html( $note ) . '</span></div>';
	}

	/**
	 * Funnel bars, each compared with the first.
	 *
	 * @param array<string,int> $steps Label => count.
	 */
	private static function bars( $steps ) {
		$first = (int) reset( $steps );
		echo '<ul class="csdwp-an__bars">';
		foreach ( $steps as $label => $count ) {
			printf(
				'<li><span class="csdwp-an__bar-label">%1$s</span><span class="csdwp-an__track"><span style="width:%2$s%%"></span></span><span class="csdwp-an__bar-value"><strong>%3$s</strong> <span class="csdwp-an__small">%4$s</span></span></li>',
				esc_html( $label ),
				esc_attr( $first ? round( 100 * $count / $first, 1 ) : 0 ),
				esc_html( number_format_i18n( $count ) ),
				esc_html( self::percent( $count, $first ) )
			);
		}
		echo '</ul>';
	}

	/**
	 * Columns per day or month, split into finished and not finished, with the same numbers as a table.
	 *
	 * @param array $series Series.
	 */
	private static function chart( $series ) {
		$max = max( array_column( $series, 'added' ) );
		if ( ! $max ) {
			echo '<p class="csdwp-an__empty">' . esc_html__( 'No donations were added to a cart in this period yet.', 'coffee-snack-donations-pro' ) . '</p>';
			return;
		}

		// Round the axis up to a clean even number, so the middle line is a whole number too.
		$top = 2;
		while ( $top < $max ) {
			$power = pow( 10, (int) floor( log10( $top ) ) );
			$lead  = (int) round( $top / $power );
			$top   = 1 === $lead ? 2 * $power : ( 2 === $lead ? 4 * $power : ( 4 === $lead ? 6 * $power : ( 6 === $lead ? 8 * $power : 10 * $power ) ) );
		}
		$count    = count( $series );
		$every    = (int) ceil( $count / 8 );
		$finished = __( 'Donated', 'coffee-snack-donations-pro' );
		$left     = __( 'Not finished', 'coffee-snack-donations-pro' );
		?>
		<div class="csdwp-an__legend"><span class="is-done"><?php echo esc_html( $finished ); ?></span><span class="is-left"><?php echo esc_html( $left ); ?></span></div>
		<div class="csdwp-an__chart" aria-hidden="true">
			<div class="csdwp-an__axis"><span><?php echo esc_html( number_format_i18n( $top ) ); ?></span><span><?php echo esc_html( number_format_i18n( $top / 2 ) ); ?></span><span>0</span></div>
			<div class="csdwp-an__plot">
				<?php foreach ( $series as $i => $point ) : ?>
					<div class="csdwp-an__col<?php echo $i > $count / 2 ? ' is-right' : ''; ?>">
						<div class="csdwp-an__stack">
							<?php if ( $point['added'] > $point['done'] ) : ?>
								<span class="is-left" style="height:<?php echo esc_attr( round( 100 * ( $point['added'] - $point['done'] ) / $top, 2 ) ); ?>%"></span>
							<?php endif; ?>
							<?php if ( $point['done'] ) : ?>
								<span class="is-done" style="height:<?php echo esc_attr( round( 100 * $point['done'] / $top, 2 ) ); ?>%"></span>
							<?php endif; ?>
						</div>
						<?php if ( 0 === $i % $every ) : ?>
							<span class="csdwp-an__tick"><?php echo esc_html( $point['label'] ); ?></span>
						<?php endif; ?>
						<div class="csdwp-an__tip">
							<strong><?php echo esc_html( $point['label'] ); ?></strong>
							<span class="is-done"><?php echo esc_html( $finished . ': ' . number_format_i18n( $point['done'] ) ); ?></span>
							<span class="is-left"><?php echo esc_html( $left . ': ' . number_format_i18n( $point['added'] - $point['done'] ) ); ?></span>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<details>
			<summary><?php esc_html_e( 'Show as a table', 'coffee-snack-donations-pro' ); ?></summary>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Date', 'coffee-snack-donations-pro' ); ?></th><th><?php esc_html_e( 'Added to cart', 'coffee-snack-donations-pro' ); ?></th><th><?php echo esc_html( $finished ); ?></th><th><?php echo esc_html( $left ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $series as $point ) : ?>
						<tr><td><?php echo esc_html( $point['label'] ); ?></td><td><?php echo esc_html( number_format_i18n( $point['added'] ) ); ?></td><td><?php echo esc_html( number_format_i18n( $point['done'] ) ); ?></td><td><?php echo esc_html( number_format_i18n( $point['added'] - $point['done'] ) ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</details>
		<?php
	}

	/**
	 * Which amounts people pick, and how often they finish.
	 *
	 * @param string $since Start (UTC).
	 */
	private static function amounts( $since ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT amount, currency, COUNT(*) AS added, SUM(status = 'completed') AS done FROM %i WHERE created_at >= %s GROUP BY amount, currency ORDER BY added DESC, amount LIMIT 10", CSDWP_Tracker::table(), $since ) );
		if ( ! $rows ) {
			echo '<p class="csdwp-an__empty">' . esc_html__( 'Nothing here yet.', 'coffee-snack-donations-pro' ) . '</p>';
			return;
		}
		?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Amount', 'coffee-snack-donations-pro' ); ?></th><th><?php esc_html_e( 'Added to cart', 'coffee-snack-donations-pro' ); ?></th><th><?php esc_html_e( 'Donated', 'coffee-snack-donations-pro' ); ?></th><th><?php esc_html_e( 'Finished', 'coffee-snack-donations-pro' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo wp_kses_post( wc_price( $row->amount, array( 'currency' => $row->currency ) ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $row->added ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $row->done ) ); ?></td>
						<td><?php echo esc_html( self::percent( $row->done, $row->added ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Latest donations that were not finished.
	 *
	 * @param string $since Start (UTC).
	 */
	private static function unfinished( $since ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE created_at >= %s AND status <> 'completed' ORDER BY created_at DESC LIMIT 25", CSDWP_Tracker::table(), $since ) );
		if ( ! $rows ) {
			echo '<p class="csdwp-an__empty">' . esc_html__( 'Nothing here yet.', 'coffee-snack-donations-pro' ) . '</p>';
			return;
		}
		?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Added', 'coffee-snack-donations-pro' ); ?></th><th><?php esc_html_e( 'Amount', 'coffee-snack-donations-pro' ); ?></th><th><?php esc_html_e( 'How far', 'coffee-snack-donations-pro' ); ?></th><th><?php esc_html_e( 'Email', 'coffee-snack-donations-pro' ); ?></th><th><?php esc_html_e( 'Follow-up', 'coffee-snack-donations-pro' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $row->created_at . ' UTC' ) ) ); ?></td>
						<td><?php echo wp_kses_post( wc_price( $row->amount, array( 'currency' => $row->currency ) ) ); ?> <?php echo esc_html( csdw_period_suffix( $row->period ) ); ?></td>
						<td><?php echo esc_html( self::stage( $row ) ); ?></td>
						<td><?php echo '' !== $row->email ? esc_html( $row->email ) : '–'; ?></td>
						<td><?php echo esc_html( self::followup_state( $row ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * How far a donation got.
	 *
	 * @param object $row Row.
	 * @return string
	 */
	private static function stage( $row ) {
		if ( 'on_hold' === $row->status ) {
			return __( 'Ordered, waiting for payment', 'coffee-snack-donations-pro' );
		}
		if ( 'removed' === $row->status ) {
			return __( 'Removed from cart', 'coffee-snack-donations-pro' );
		}
		if ( $row->email_at ) {
			return __( 'Entered email', 'coffee-snack-donations-pro' );
		}
		return $row->checkout_at ? __( 'Opened checkout', 'coffee-snack-donations-pro' ) : __( 'Added to cart', 'coffee-snack-donations-pro' );
	}

	/**
	 * Follow-up state of a donation.
	 *
	 * @param object $row Row.
	 * @return string
	 */
	private static function followup_state( $row ) {
		$stopped = array(
			'declined'  => __( 'Said no at checkout', 'coffee-snack-donations-pro' ),
			'optout'    => __( 'Unsubscribed', 'coffee-snack-donations-pro' ),
			'donated'   => __( 'Donated another time', 'coffee-snack-donations-pro' ),
			'duplicate' => __( 'Reminded about another donation', 'coffee-snack-donations-pro' ),
			'failed'    => __( 'Could not be sent', 'coffee-snack-donations-pro' ),
		);
		if ( isset( $stopped[ $row->stopped ] ) ) {
			return $stopped[ $row->stopped ];
		}
		if ( $row->followups ) {
			/* translators: %s: number of emails. */
			return sprintf( _n( '%s email sent', '%s emails sent', (int) $row->followups, 'coffee-snack-donations-pro' ), number_format_i18n( $row->followups ) );
		}
		$age = time() - strtotime( $row->updated_at . ' UTC' );
		if ( 'open' === $row->status && '' !== $row->email && (int) $row->consent && CSDWP_Followups::enabled() && $age < CSDWP_Followups::delay( 1 ) + CSDWP_Followups::WINDOW ) {
			return __( 'Planned', 'coffee-snack-donations-pro' );
		}
		return '–';
	}
}
