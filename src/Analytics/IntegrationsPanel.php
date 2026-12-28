<?php
/**
 * Analytics settings panel in Aegis Connectors admin.
 *
 * @package Aegis\Plugin\Analytics
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Analytics;

use function __;
use function add_action;
use function apply_filters;
use function check_ajax_referer;
use function current_user_can;
use function esc_attr;
use function esc_html;
use function file_exists;
use function is_array;
use function wp_send_json_error;
use function wp_send_json_success;
use function wp_unslash;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders Analytics integration UI and handles save AJAX.
 */
final class IntegrationsPanel {

	/**
	 * Register hooks.
	 */
	public function init(): void {
		add_action( 'aegis_connectors_nav_items', array( $this, 'render_nav_item' ) );
		add_action( 'aegis_connectors_analytics_section', array( $this, 'render_section' ) );
		add_action( 'wp_ajax_aegis_save_analytics', array( $this, 'ajax_save' ) );
	}

	/**
	 * Connectors sidebar items for each analytics provider.
	 *
	 * @return array<int, array{id: string, label: string, icon: string, brand: string}>
	 */
	private function nav_items(): array {
		$items = array(
			array(
				'id'    => 'ga4',
				'label' => __( 'Google Analytics', 'aegis-dash' ),
				'icon'  => 'chart-bar',
				'brand' => 'google-analytics',
			),
			array(
				'id'    => 'gtm',
				'label' => __( 'Tag Manager', 'aegis-dash' ),
				'icon'  => 'tag',
				'brand' => 'google-tag-manager',
			),
			array(
				'id'    => 'clarity',
				'label' => __( 'Clarity', 'aegis-dash' ),
				'icon'  => 'visibility',
				'brand' => 'microsoft-clarity',
			),
			array(
				'id'    => 'plausible',
				'label' => __( 'Plausible', 'aegis-dash' ),
				'icon'  => 'chart-line',
				'brand' => 'plausible',
			),
			array(
				'id'    => 'fathom',
				'label' => __( 'Fathom', 'aegis-dash' ),
				'icon'  => 'chart-area',
				'brand' => 'fathom',
			),
			array(
				'id'    => 'matomo',
				'label' => __( 'Matomo', 'aegis-dash' ),
				'icon'  => 'chart-pie',
				'brand' => 'matomo',
			),
			array(
				'id'    => 'privacy',
				'label' => __( 'Privacy', 'aegis-dash' ),
				'icon'  => 'shield',
				'brand' => '',
			),
		);

		/**
		 * Filters the Analytics entries in the Connectors sidebar.
		 *
		 * Add-ons add their provider here, and print its section on aegis_analytics_settings_fields.
		 *
		 * @since 1.2.0
		 *
		 * @param array<int, array{id: string, label: string, icon: string, brand: string}> $items Nav items.
		 */
		return (array) apply_filters( 'aegis_analytics_nav_items', $items );
	}

	/**
	 * Output Analytics sidebar nav links.
	 */
	public function render_nav_item(): void {
		$renderer = new \Aegis\Plugin\Admin\Renderer();

		foreach ( $this->nav_items() as $item ) {
			?>
		<a href="#<?php echo esc_attr( $item['id'] ); ?>" class="aegis-ui-subnav-item">
			<?php $renderer->render_ui_icon( $item['icon'], $item['brand'] ); ?>
			<?php echo esc_html( $item['label'] ); ?>
		</a>
			<?php
		}
	}

	/**
	 * Output Analytics settings sections (one tab per provider).
	 */
	public function render_section(): void {
		$options       = Settings::get_settings();
		$has_complianz = defined( 'CMPLZ_VERSION' );
		$renderer      = new \Aegis\Plugin\Admin\Renderer();

		$template = \Aegis\Plugin\DIR . 'templates/integrations-analytics-section.php';

		if ( ! file_exists( $template ) ) {
			return;
		}

		include $template;
	}

	/**
	 * AJAX: save analytics settings.
	 */
	public function ajax_save(): void {
		if ( ! check_ajax_referer( 'aegis_settings_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'aegis-dash' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'aegis-dash' ) ) );
		}

		$settings = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		$warnings = Settings::save( $settings );

		$response = array( 'message' => __( 'Analytics settings saved.', 'aegis-dash' ) );

		if ( $warnings ) {
			$response['warnings'] = $warnings;
			$response['message']  = __( 'Analytics settings saved with warnings.', 'aegis-dash' );
		}

		wp_send_json_success( $response );
	}
}
