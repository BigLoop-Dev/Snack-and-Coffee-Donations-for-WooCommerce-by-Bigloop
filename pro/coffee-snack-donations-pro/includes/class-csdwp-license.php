<?php
/**
 * License key, activation and updates through the Bigloop licensing server.
 *
 * Pro features never depend on the license: without an active license only updates and support stop.
 *
 * @package CoffeeSnackDonationsPro
 */

defined( 'ABSPATH' ) || exit;

use CoffeeSnackDonationsPro\Vendor\LicenseClient\Client;

/**
 * License section in WooCommerce > Settings > Donations.
 */
class CSDWP_License {

	const OPTION  = 'csdwp_license';
	const PRODUCT = 'coffee-snack-donations-pro';
	const NOTICE  = 'csdwp_license_notice';

	/**
	 * Client (null when this build has no public key).
	 *
	 * @var Client|null
	 */
	private static $client = null;

	/**
	 * Whether the client was built.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Hooks. Runs on plugins_loaded so updates work even when the free plugin is off.
	 */
	public static function init() {
		$client = self::client();
		if ( $client ) {
			$client->hooks();
		}
		add_filter( 'csdw_settings', array( __CLASS__, 'settings' ), 20 );
		add_action( 'woocommerce_admin_field_csdwp_license', array( __CLASS__, 'render_field' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_action' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CSDWP_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Server settings from license-config.php, overridable with constants for staging.
	 *
	 * @return array{api_url:string,public_key:string,portal_url:string}
	 */
	public static function config() {
		$file   = CSDWP_PATH . 'license-config.php';
		$config = is_readable( $file ) ? (array) require $file : array();
		$config = array_merge(
			array(
				'api_url'    => 'https://bigloop.dev/wp-json',
				'public_key' => '',
				'portal_url' => 'https://bigloop.dev/my-account/licenses/',
			),
			array_filter( $config, 'is_string' )
		);
		if ( defined( 'CSDWP_LICENSE_API' ) ) {
			$config['api_url'] = (string) CSDWP_LICENSE_API;
		}
		if ( defined( 'CSDWP_LICENSE_PUBLIC_KEY' ) ) {
			$config['public_key'] = (string) CSDWP_LICENSE_PUBLIC_KEY;
		}
		if ( defined( 'CSDWP_LICENSE_PORTAL' ) ) {
			$config['portal_url'] = (string) CSDWP_LICENSE_PORTAL;
		}
		return $config;
	}

	/**
	 * License client, or null when this copy has no licensing server.
	 *
	 * @return Client|null
	 */
	public static function client() {
		if ( ! self::$booted ) {
			self::$booted = true;
			$config       = self::config();
			if ( '' !== $config['public_key'] ) {
				require_once CSDWP_PATH . 'includes/lib/class-license-client.php';
				self::$client = new Client(
					array(
						'product'     => self::PRODUCT,
						'api_url'     => $config['api_url'],
						'public_key'  => $config['public_key'],
						'plugin_file' => CSDWP_FILE,
						'version'     => CSDWP_VERSION,
						'option'      => self::OPTION,
						'portal_url'  => $config['portal_url'],
					)
				);
			}
		}
		return self::$client;
	}

	/**
	 * Clears the scheduled check (deactivation).
	 */
	public static function unschedule() {
		$client = self::client();
		if ( $client ) {
			$client->unschedule();
		}
	}

	/**
	 * Settings page URL, at the License section.
	 *
	 * @return string
	 */
	public static function settings_url() {
		return admin_url( 'admin.php?page=wc-settings&tab=csdw_donations#csdwp_license_section' );
	}

	/**
	 * "License" link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::settings_url() ) . '">' . esc_html__( 'License', 'coffee-snack-donations-pro' ) . '</a>' );
		return $links;
	}

	/**
	 * Adds the License section at the end of the settings.
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	public static function settings( $settings ) {
		$settings[] = array(
			'title' => __( 'License', 'coffee-snack-donations-pro' ),
			'type'  => 'title',
			'desc'  => __( 'Activate your license key to get Pro updates and support. Pro features keep working without an active license.', 'coffee-snack-donations-pro' ),
			'id'    => 'csdwp_license_section',
		);
		$settings[] = array(
			'title' => __( 'License key', 'coffee-snack-donations-pro' ),
			'id'    => 'csdwp_license',
			'type'  => 'csdwp_license',
		);
		$settings[] = array(
			'type' => 'sectionend',
			'id'   => 'csdwp_license_section',
		);
		return $settings;
	}

	/**
	 * Human-readable license state.
	 *
	 * @param string $state State.
	 * @return string
	 */
	private static function state_label( $state ) {
		$labels = array(
			'active'    => __( 'Active', 'coffee-snack-donations-pro' ),
			'grace'     => __( 'Payment problem: renew soon to keep updates', 'coffee-snack-donations-pro' ),
			'expired'   => __( 'Expired: renew to get updates and support', 'coffee-snack-donations-pro' ),
			'suspended' => __( 'Suspended', 'coffee-snack-donations-pro' ),
			'revoked'   => __( 'Revoked', 'coffee-snack-donations-pro' ),
			'disabled'  => __( 'Disabled', 'coffee-snack-donations-pro' ),
			'inactive'  => __( 'Not activated', 'coffee-snack-donations-pro' ),
		);
		return isset( $labels[ $state ] ) ? $labels[ $state ] : $state;
	}

	/**
	 * License field.
	 *
	 * @param array $field Field config.
	 */
	public static function render_field( $field ) {
		$client = self::client();
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><label for="csdwp_license_key"><?php echo esc_html( $field['title'] ); ?></label></th>
			<td class="forminp">
				<?php if ( ! $client ) : ?>
					<p><?php esc_html_e( 'This copy of Pro is not connected to a licensing server.', 'coffee-snack-donations-pro' ); ?></p>
				<?php else : ?>
					<?php
					$status = $client->status();
					$e      = $status['entitlement'];
					$color  = 'active' === $status['state'] ? '#15803d' : ( 'inactive' === $status['state'] ? '#64748b' : '#b45309' );
					?>
					<?php if ( $status['activated'] ) : ?>
						<p style="margin:0 0 10px">
							<strong style="color:<?php echo esc_attr( $color ); ?>"><?php echo esc_html( self::state_label( $status['state'] ) ); ?></strong>
							&middot;
							<?php
							/* translators: %s: last four characters of the license key. */
							printf( esc_html__( 'Key ending in %s', 'coffee-snack-donations-pro' ), '<code>' . esc_html( $status['key_last4'] ) . '</code>' );
							?>
						</p>
						<?php if ( $e ) : ?>
							<p style="margin:0 0 10px">
								<?php
								if ( ! empty( $e['license']['plan_name'] ) ) {
									/* translators: %s: plan name. */
									printf( esc_html__( 'Plan: %s', 'coffee-snack-donations-pro' ), esc_html( (string) $e['license']['plan_name'] ) );
									echo '<br />';
								}
								if ( ! empty( $e['license']['expires_at'] ) ) {
									$time = strtotime( (string) $e['license']['expires_at'] );
									/* translators: %s: date. */
									printf( esc_html__( 'Renews or expires on %s', 'coffee-snack-donations-pro' ), esc_html( $time ? wp_date( get_option( 'date_format' ), $time ) : (string) $e['license']['expires_at'] ) );
									echo '<br />';
								}
								if ( isset( $e['sites']['used'] ) ) {
									$limit = isset( $e['sites']['limit'] ) && null !== $e['sites']['limit'] ? (string) $e['sites']['limit'] : '∞';
									/* translators: 1: sites in use, 2: site limit. */
									printf( esc_html__( 'Sites: %1$s of %2$s', 'coffee-snack-donations-pro' ), esc_html( (string) $e['sites']['used'] ), esc_html( $limit ) );
								}
								?>
							</p>
						<?php endif; ?>
						<p>
							<button type="submit" class="button" name="csdwp_license_action" value="check"><?php esc_html_e( 'Check now', 'coffee-snack-donations-pro' ); ?></button>
							<button type="submit" class="button" name="csdwp_license_action" value="deactivate"><?php esc_html_e( 'Deactivate on this site', 'coffee-snack-donations-pro' ); ?></button>
						</p>
					<?php else : ?>
						<input type="text" id="csdwp_license_key" name="csdwp_license_key" class="regular-text" autocomplete="off" spellcheck="false" placeholder="XXXX-XXXX-XXXX-XXXX" style="font-family:monospace" />
						<button type="submit" class="button button-primary" name="csdwp_license_action" value="activate"><?php esc_html_e( 'Activate', 'coffee-snack-donations-pro' ); ?></button>
						<?php if ( '' !== (string) ( $client->state()['key'] ?? '' ) ) : ?>
							<p class="description"><?php esc_html_e( 'Leave the field empty to activate the key you used before.', 'coffee-snack-donations-pro' ); ?></p>
						<?php endif; ?>
					<?php endif; ?>
					<?php if ( ! empty( $status['last_error']['message'] ) ) : ?>
						<p class="description" style="color:#b91c1c"><?php echo esc_html( (string) $status['last_error']['message'] ); ?></p>
					<?php endif; ?>
					<p class="description">
						<?php
						printf(
							/* translators: %s: link to the customer account. */
							esc_html__( 'Find your key and downloads in %s.', 'coffee-snack-donations-pro' ),
							'<a href="' . esc_url( $status['portal_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'your Bigloop account', 'coffee-snack-donations-pro' ) . '</a>'
						);
						?>
					</p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Activate, check or deactivate (buttons inside the settings form).
	 */
	public static function handle_action() {
		if ( empty( $_POST['csdwp_license_action'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		check_admin_referer( 'woocommerce-settings' );
		$client = self::client();
		if ( ! $client ) {
			return;
		}
		$action = sanitize_key( wp_unslash( $_POST['csdwp_license_action'] ) );
		$result = null;
		if ( 'activate' === $action ) {
			$key    = isset( $_POST['csdwp_license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['csdwp_license_key'] ) ) : '';
			$key    = '' !== $key ? $key : (string) ( $client->state()['key'] ?? '' );
			$result = $client->activate( $key );
			$ok     = __( 'License activated. Pro updates are on.', 'coffee-snack-donations-pro' );
		} elseif ( 'deactivate' === $action ) {
			$result = $client->deactivate();
			$ok     = __( 'License deactivated on this site.', 'coffee-snack-donations-pro' );
		} else {
			$result = $client->validate();
			$client->update_info( true );
			$ok = __( 'License checked.', 'coffee-snack-donations-pro' );
		}
		wp_clean_plugins_cache();
		set_transient(
			self::NOTICE . '_' . get_current_user_id(),
			is_wp_error( $result ) ? array( 'error', $result->get_error_message() ) : array( 'success', $ok ),
			60
		);
		wp_safe_redirect( self::settings_url() );
		exit;
	}

	/**
	 * Result of the last license action.
	 */
	public static function notice() {
		$key    = self::NOTICE . '_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( ! is_array( $notice ) ) {
			return;
		}
		delete_transient( $key );
		printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( 'error' === $notice[0] ? 'error' : 'success' ), esc_html( (string) $notice[1] ) );
	}
}
