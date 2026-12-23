<?php
/**
 * Google Maps settings panel in Aegis Connectors admin.
 *
 * @package Aegis\Plugin\Map
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Map;

use Aegis\Plugin\Integrations\Secrets;
use Aegis\Plugin\Integrations\Settings as IntegrationsSettings;
use function __;
use function add_action;
use function add_query_arg;
use function check_ajax_referer;
use function current_user_can;
use function defined;
use function disabled;
use function esc_attr;
use function esc_attr_e;
use function esc_html_e;
use function file_exists;
use function is_wp_error;
use function plugins_url;
use function sanitize_text_field;
use function str_starts_with;
use function wp_enqueue_script;
use function wp_remote_get;
use function wp_remote_retrieve_body;
use function wp_send_json_error;
use function wp_send_json_success;
use function wp_unslash;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders Maps integration UI and handles save/test AJAX.
 */
final class IntegrationsPanel {

	/**
	 * Register hooks.
	 */
	public function init(): void {
		add_action( 'aegis_connectors_nav_items', array( $this, 'render_nav_item' ) );
		add_action( 'aegis_connectors_maps_section', array( $this, 'render_section' ) );
		add_action( 'wp_ajax_aegis_save_google_maps', array( $this, 'ajax_save' ) );
		add_action( 'wp_ajax_aegis_test_google_maps', array( $this, 'ajax_test' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Enqueue map settings script on Aegis admin pages.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_admin_assets( string $hook_suffix ): void {
		unset( $hook_suffix );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['page'] ) ) : '';

		if ( $page !== 'aegis-connectors' ) {
			return;
		}

		$script_path = \Aegis\Plugin\DIR . 'assets/js/map-settings.js';

		if ( ! file_exists( $script_path ) ) {
			return;
		}

		wp_enqueue_script(
			'aegis-map-settings',
			plugins_url( 'assets/js/map-settings.js', \Aegis\Plugin\FILE ),
			array( 'jquery', 'aegis-admin-settings' ),
			(string) filemtime( $script_path ),
			true
		);
	}

	/**
	 * Output Maps sidebar nav link.
	 */
	public function render_nav_item(): void {
		$renderer = new \Aegis\Plugin\Admin\Renderer();
		?>
		<a href="#maps" class="aegis-ui-subnav-item">
			<?php $renderer->render_ui_icon( 'location', 'google-maps' ); ?>
			<?php esc_html_e( 'Google Maps', 'aegis-dash' ); ?>
		</a>
		<?php
	}

	/**
	 * Output Maps settings section.
	 */
	public function render_section(): void {
		$google_maps_settings = Settings::get_settings();
		$integrations         = IntegrationsSettings::get_settings();
		$renderer             = new \Aegis\Plugin\Admin\Renderer();
		?>
		<section id="maps" class="aegis-ui-section">
			<div class="aegis-ui-head">
				<div class="aegis-ui-head-text">
					<h2>
						<?php $renderer->render_ui_icon( 'location', 'google-maps' ); ?>
						<?php esc_html_e( 'Google Maps', 'aegis-dash' ); ?>
					</h2>
					<p><?php esc_html_e( 'Google Maps API configuration for the Map block. Use separate browser and server keys in Google Cloud Console.', 'aegis-dash' ); ?></p>
				</div>
			</div>

			<div class="aegis-ui-card aegis-ui-fields">
				<div class="aegis-ui-setting">
					<div class="aegis-ui-setting-main">
						<div class="aegis-ui-setting-icon">
							<?php $renderer->render_ui_icon( 'location', 'google-maps' ); ?>
						</div>
						<div class="aegis-ui-setting-text">
							<h3><?php esc_html_e( 'Google Maps', 'aegis-dash' ); ?></h3>
							<p><?php esc_html_e( 'Enable Google Maps provider for the Map block. OpenStreetMap remains available when disabled.', 'aegis-dash' ); ?></p>
						</div>
					</div>
					<label class="aegis-ui-switch">
						<input type="checkbox" name="<?php echo esc_attr( IntegrationsSettings::OPTION . '[google_maps]' ); ?>" value="1" <?php checked( ! empty( $integrations['google_maps'] ) ); ?>>
						<span></span>
					</label>
				</div>
			</div>

			<div class="aegis-ui-card">
				<div class="aegis-ui-card-head">
					<div>
						<h3><?php $renderer->render_ui_icon( 'location', 'google-maps' ); ?>
							<span><?php esc_html_e( 'Google Maps API', 'aegis-dash' ); ?></span></h3>
						<p><?php esc_html_e( 'Browser and server keys from Google Cloud Console.', 'aegis-dash' ); ?></p>
					</div>
				</div>

				<div class="aegis-ui-fields">
				<div class="aegis-ui-setting">
					<div class="aegis-ui-setting-main">
						<div class="aegis-ui-setting-icon">
							<span class="dashicons dashicons-admin-site-alt3"></span>
						</div>
						<div class="aegis-ui-setting-text">
							<label><?php esc_html_e( 'Browser API Key', 'aegis-dash' ); ?></label>
							<p><?php esc_html_e( 'Used for Static Maps and Maps JavaScript on the frontend. Restrict by HTTP referrer in Google Cloud Console.', 'aegis-dash' ); ?></p>
						</div>
					</div>
					<div class="aegis-ui-setting-control">
						<input
							type="password"
							autocomplete="new-password"
							name="<?php echo esc_attr( Settings::OPTION_KEY . '[browser_api_key]' ); ?>"
							value="<?php echo esc_attr( Secrets::mask( $google_maps_settings['browser_api_key'] ) ); ?>"
							class="aegis-google-maps-field"
							placeholder="<?php esc_attr_e( 'Enter Browser API Key', 'aegis-dash' ); ?>"
						>
					</div>
				</div>

				<div class="aegis-ui-setting">
					<div class="aegis-ui-setting-main">
						<div class="aegis-ui-setting-icon">
							<span class="dashicons dashicons-admin-network"></span>
						</div>
						<div class="aegis-ui-setting-text">
							<label><?php esc_html_e( 'Server API Key', 'aegis-dash' ); ?></label>
							<p><?php esc_html_e( 'Used for geocoding in the block editor. Restrict by IP address and never expose to visitors.', 'aegis-dash' ); ?></p>
						</div>
					</div>
					<div class="aegis-ui-setting-control">
						<input
							type="password"
							autocomplete="new-password"
							name="<?php echo esc_attr( Settings::OPTION_KEY . '[server_api_key]' ); ?>"
							value="<?php echo esc_attr( Secrets::mask( $google_maps_settings['server_api_key'] ) ); ?>"
							class="aegis-google-maps-field"
							placeholder="<?php esc_attr_e( 'Enter Server API Key', 'aegis-dash' ); ?>"
						>
					</div>
				</div>

				<div class="aegis-ui-setting">
					<div class="aegis-ui-setting-main">
						<div class="aegis-ui-setting-icon">
							<span class="dashicons dashicons-location"></span>
						</div>
						<div class="aegis-ui-setting-text">
							<label for="aegis-google-maps-map-id"><?php esc_html_e( 'Map ID', 'aegis-dash' ); ?></label>
							<p><?php esc_html_e( 'Optional. With a Map ID, maps use Google\'s advanced markers, and Google styles them in Cloud Console instead of the block\'s style presets. Leave empty to keep the classic markers and the presets.', 'aegis-dash' ); ?></p>
						</div>
					</div>
					<div class="aegis-ui-setting-control">
						<input
							type="text"
							id="aegis-google-maps-map-id"
							autocomplete="off"
							spellcheck="false"
							name="<?php echo esc_attr( Settings::OPTION_KEY . '[map_id]' ); ?>"
							value="<?php echo esc_attr( $google_maps_settings['map_id'] ?? '' ); ?>"
							class="aegis-google-maps-field"
							placeholder="<?php esc_attr_e( 'Enter Map ID', 'aegis-dash' ); ?>"
						>
					</div>
				</div>

				<div class="aegis-ui-notice aegis-ui-notice--info">
					<p>
						<strong><?php esc_html_e( 'Security Recommendation', 'aegis-dash' ); ?></strong><br>
						<?php esc_html_e( 'Create two separate keys: a browser key with HTTP referrer restrictions (Maps JavaScript and Static Maps; optionally Directions for Pro routes), and a server key with IP restrictions for Geocoding only. Never enable Geocoding on the browser key, and never reuse the same key for both fields.', 'aegis-dash' ); ?>
					</p>
				</div>

				<div class="aegis-ui-card-foot">
					<?php $has_server_key = ( $google_maps_settings['server_api_key'] ?? '' ) !== ''; ?>
					<button type="button" class="button aegis-test-google-maps" <?php disabled( ! $has_server_key ); ?>>
						<span class="dashicons dashicons-yes-alt"></span>
						<span class="aegis-button-label"><?php esc_html_e( 'Test Connection', 'aegis-dash' ); ?></span>
					</button>
					<?php if ( $has_server_key || ( $google_maps_settings['browser_api_key'] ?? '' ) !== '' ) : ?>
						<button type="button" class="button-link aegis-remove-keys" data-action="aegis_save_google_maps" data-fields=".aegis-google-maps-field" data-confirm="<?php esc_attr_e( 'Remove the stored Google Maps keys? This cannot be undone.', 'aegis-dash' ); ?>"><?php esc_html_e( 'Remove Keys', 'aegis-dash' ); ?></button>
					<?php endif; ?>
				</div>
				</div>
			</div>
		</section>
		<?php
	}

	/**
	 * AJAX: save Google Maps settings.
	 */
	public function ajax_save(): void {
		if ( ! check_ajax_referer( 'aegis_settings_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'aegis-dash' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'aegis-dash' ) ) );
		}

		if ( isset( $_POST['remove'] ) ) {
			Settings::reset();

			if ( class_exists( '\Aegis\Plugin\Settings\Repository' ) ) {
				\Aegis\Plugin\Settings\Repository::flush_cache();
			}

			wp_send_json_success( array( 'message' => __( 'Keys removed.', 'aegis-dash' ) ) );
		}

		$settings = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		Settings::save( $settings );

		if ( class_exists( '\Aegis\Plugin\Settings\Repository' ) ) {
			\Aegis\Plugin\Settings\Repository::flush_cache();
		}

		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'aegis-dash' ) ) );
	}

	/**
	 * AJAX: test Google Maps server API key.
	 */
	public function ajax_test(): void {
		if ( ! check_ajax_referer( 'aegis_settings_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'aegis-dash' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'aegis-dash' ) ) );
		}

		$api_key = Settings::get_server_api_key();

		if ( $api_key === '' ) {
			wp_send_json_error( array( 'message' => __( 'Connection test failed. Verify your API credentials.', 'aegis-dash' ) ) );
		}

		$response = wp_remote_get(
			add_query_arg(
				array(
					'address' => 'Google HQ, Mountain View, CA',
					'key'     => $api_key,
				),
				'https://maps.googleapis.com/maps/api/geocode/json'
			),
			array( 'timeout' => 10 )
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => __( 'Connection test failed. Verify your API credentials.', 'aegis-dash' ) ) );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( isset( $body['status'] ) && $body['status'] === 'OK' ) {
			wp_send_json_success( array( 'message' => __( 'Connection successful.', 'aegis-dash' ) ) );
		}

		wp_send_json_error( array( 'message' => __( 'Connection test failed. Verify your API credentials.', 'aegis-dash' ) ) );
	}
}
