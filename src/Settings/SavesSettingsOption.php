<?php
/**
 * Shared AJAX save for a settings class that owns one option.
 *
 * @package Aegis\Plugin\Settings
 * @since   1.2.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Settings;

use function __;
use function check_ajax_referer;
use function current_user_can;
use function is_array;
use function update_option;
use function wp_send_json_error;
use function wp_send_json_success;
use function wp_unslash;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks the nonce and capability, sanitizes the posted settings and stores them.
 *
 * The settings class passed in provides the `OPTION` constant and the static `sanitize()` and
 * `flush_cache()` methods, as the Blocks and Conditionals settings classes do.
 *
 * @since 1.2.0
 */
trait SavesSettingsOption {

	/**
	 * Save the posted settings and answer the AJAX request.
	 *
	 * @since 1.2.0
	 *
	 * @param class-string $settings_class Settings class owning the option.
	 *
	 * @return void
	 */
	private function save_settings_option( string $settings_class ): void {
		if ( ! check_ajax_referer( 'aegis_settings_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'aegis-dash' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'aegis-dash' ) ) );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$settings  = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();
		$sanitized = $settings_class::sanitize( is_array( $settings ) ? $settings : array() );

		update_option( $settings_class::OPTION, $sanitized );
		$settings_class::flush_cache();

		if ( class_exists( '\Aegis\Plugin\Settings\Repository' ) ) {
			Repository::flush_cache();
		}

		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'aegis-dash' ) ) );
	}
}
