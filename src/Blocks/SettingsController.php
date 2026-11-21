<?php
/**
 * Block settings AJAX controller.
 *
 * @package Aegis\Plugin\Blocks
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Blocks;

use function __;
use function array_key_exists;
use function array_keys;
use function sanitize_key;
use function check_ajax_referer;
use function current_user_can;
use function update_option;
use function wp_send_json_error;
use function wp_send_json_success;
use function wp_unslash;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles AJAX save for block feature settings.
 */
final class SettingsController {

	/**
	 * Switch a whole block, or every block, on or off from the Dashboard.
	 *
	 * Off clears the block's features and remembers which were on; on restores them.
	 */
	public function ajax_toggle_block(): void {
		if ( ! check_ajax_referer( 'aegis_settings_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'aegis-dash' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'aegis-dash' ) ) );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$block = isset( $_POST['block'] ) ? sanitize_key( wp_unslash( (string) $_POST['block'] ) ) : '';
		$on    = isset( $_POST['on'] ) && '1' === (string) wp_unslash( $_POST['on'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		if ( 'all' === $block ) {
			foreach ( array_keys( Catalog::blocks() ) as $key ) {
				Catalog::set_block( (string) $key, $on );
			}
		} elseif ( array_key_exists( $block, Catalog::blocks() ) ) {
			Catalog::set_block( $block, $on );
		} else {
			wp_send_json_error( array( 'message' => __( 'Unknown block.', 'aegis-dash' ) ) );
		}

		wp_send_json_success( array( 'blocks' => Catalog::all_counts() ) );
	}
	/**
	 * Handle AJAX: switch all the features of one add-on on or off.
	 *
	 * Aegis Pro's features live in Aegis Dash; every other add-on answers the
	 * `aegis_addon_set_features` action and reports its counts on its dashboard card.
	 */
	public function ajax_toggle_addon(): void {
		if ( ! check_ajax_referer( 'aegis_settings_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'aegis-dash' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'aegis-dash' ) ) );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$slug = isset( $_POST['addon'] ) ? sanitize_key( wp_unslash( (string) $_POST['addon'] ) ) : '';
		$on   = isset( $_POST['on'] ) && '1' === (string) wp_unslash( $_POST['on'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		if ( 'pro' === $slug ) {
			Catalog::set_pro_features( $on );
			wp_send_json_success( array( 'features' => array( 'pro' => Catalog::pro_feature_counts() ) ) );
		}

		/**
		 * Switch every feature of an add-on on or off.
		 *
		 * @param string $slug Add-on key (for example video).
		 * @param bool   $on   Target state.
		 */
		do_action( 'aegis_addon_set_features', $slug, $on );

		$out = array();

		foreach ( (array) apply_filters( 'aegis_dashboard_addons', array() ) as $key => $card ) {
			if ( is_array( $card ) && isset( $card['features']['on'], $card['features']['total'] ) ) {
				$out[ (string) $key ] = array(
					'on'    => (int) $card['features']['on'],
					'total' => (int) $card['features']['total'],
				);
			}
		}

		wp_send_json_success( array( 'features' => $out ) );
	}

	/**
	 * Handle AJAX save blocks settings.
	 */
	public function ajax_save_blocks(): void {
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
		Settings::flush_cache();

		if ( class_exists( '\Aegis\Plugin\Settings\Repository' ) ) {
			\Aegis\Plugin\Settings\Repository::flush_cache();
		}

		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'aegis-dash' ) ) );
	}
}
