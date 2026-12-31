<?php
/**
 * Integrations settings AJAX controller.
 *
 * @package Aegis\Plugin\Integrations
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Integrations;

use function __;
use function check_ajax_referer;
use function class_exists;
use function current_user_can;
use function defined;
use function do_action;
use function is_wp_error;
use function update_option;
use function wp_remote_get;
use function wp_remote_retrieve_response_code;
use function wp_send_json_error;
use function wp_send_json_success;
use function wp_unslash;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles AJAX save for integrations and BunnyCDN settings.
 */
final class SettingsController {

	/**
	 * Handle AJAX save integrations.
	 */
	public function ajax_save_integrations(): void {
		if ( ! check_ajax_referer( 'aegis_settings_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'aegis-dash' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'aegis-dash' ) ) );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$settings  = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();
		$sanitized = Settings::sanitize( is_array( $settings ) ? $settings : array() );

		update_option( Settings::OPTION, $sanitized );

		/**
		 * Fires after Dash saved the integration toggles.
		 *
		 * Aegis Pro saves the pattern control option from the same request.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, mixed> $post Unslashed request data.
		 */
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked above.
		do_action( 'aegis_integrations_saved', wp_unslash( $_POST ) );

		Settings::flush_cache();

		if ( class_exists( '\Aegis\Plugin\Settings\Repository' ) ) {
			\Aegis\Plugin\Settings\Repository::flush_cache();
		}

		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'aegis-dash' ) ) );
	}

	/**
	 * Whether Aegis Pro is available for BunnyCDN API actions.
	 */
	private function is_aegis_pro_active(): bool {
		return defined( 'AEGIS_PRO_VERSION' )
			|| defined( 'Aegis\\Pro\\VERSION' )
			|| class_exists( '\\Aegis\\Pro\\Uninstall' );
	}

	/**
	 * Handle AJAX save BunnyCDN settings.
	 */
	public function ajax_save_bunnycdn(): void {
		if ( ! check_ajax_referer( 'aegis_settings_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'aegis-dash' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'aegis-dash' ) ) );
		}

		if ( ! $this->is_aegis_pro_active() ) {
			wp_send_json_error( array( 'message' => __( 'BunnyCDN API configuration requires Aegis Pro.', 'aegis-dash' ) ) );
		}

		if ( isset( $_POST['remove'] ) ) {
			Settings::remove_bunnycdn_keys();

			if ( class_exists( '\Aegis\Plugin\Settings\Repository' ) ) {
				\Aegis\Plugin\Settings\Repository::flush_cache();
			}

			wp_send_json_success( array( 'message' => __( 'Keys removed.', 'aegis-dash' ) ) );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$settings  = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();
		$sanitized = Settings::sanitize_bunnycdn( is_array( $settings ) ? $settings : array() );

		update_option( Settings::BUNNYCDN_OPTION, $sanitized, false );
		Settings::flush_cache();

		if ( class_exists( '\Aegis\Plugin\Settings\Repository' ) ) {
			\Aegis\Plugin\Settings\Repository::flush_cache();
		}

		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'aegis-dash' ) ) );
	}

	/**
	 * Handle AJAX BunnyCDN connection test.
	 */
	public function ajax_test_bunnycdn(): void {
		if ( ! check_ajax_referer( 'aegis_settings_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'aegis-dash' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'aegis-dash' ) ) );
		}

		if ( ! $this->is_aegis_pro_active() ) {
			wp_send_json_error( array( 'message' => __( 'BunnyCDN API configuration requires Aegis Pro.', 'aegis-dash' ) ) );
		}

		$settings = Settings::get_bunnycdn_settings();

		if ( empty( $settings['api_key'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Connection test failed. Verify your API credentials.', 'aegis-dash' ) ) );
		}

		$response = wp_remote_get(
			'https://api.bunny.net/user',
			array(
				'headers' => array(
					'AccessKey' => $settings['api_key'],
					'Accept'    => 'application/json',
				),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) >= 400 ) {
			wp_send_json_error( array( 'message' => __( 'Connection test failed. Verify your API credentials.', 'aegis-dash' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'Connection successful.', 'aegis-dash' ) ) );
	}
}
