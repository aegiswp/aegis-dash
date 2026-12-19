<?php
/**
 * Safe Mode item in the admin bar.
 *
 * @package Aegis\Plugin\Snippets
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Snippets;

use WP_Admin_Bar;

use function add_action;
use function admin_url;
use function current_user_can;
use function esc_html__;
use function esc_url;
use function is_admin_bar_showing;
use function wp_nonce_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows a red "Safe Mode" item in the top admin bar while Safe Mode is on.
 *
 * Off by default. Turn it on at Aegis → Code Snippets → Settings.
 */
final class SafeModeBar {

	/**
	 * Register hooks.
	 */
	public function init(): void {
		add_action( 'admin_bar_menu', array( $this, 'register' ), 5 );
		add_action( 'admin_head', array( $this, 'print_styles' ) );
		add_action( 'wp_head', array( $this, 'print_styles' ) );
	}

	/**
	 * Whether the item should show for the current request.
	 */
	private function is_visible(): bool {
		if ( ! is_admin_bar_showing() || ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		$settings = Settings::get_settings();

		return ! empty( $settings['safe_mode_admin_bar'] ) && Settings::is_safe_mode();
	}

	/**
	 * Add the admin bar item and its menu.
	 *
	 * @param WP_Admin_Bar $admin_bar Admin bar.
	 */
	public function register( WP_Admin_Bar $admin_bar ): void {
		if ( ! $this->is_visible() ) {
			return;
		}

		$svg_icons = is_wp_version_compatible( '7.2' );

		$admin_bar->add_node(
			array(
				'id'    => 'aegis-safe-mode',
				'icon'  => $svg_icons ? 'core-admin/caution' : false,
				'title' => ( $svg_icons ? '' : '<span class="ab-icon dashicons dashicons-warning" aria-hidden="true"></span>' ) . '<span class="ab-label">' . esc_html__( 'Safe Mode', 'aegis-dash' ) . '</span>',
				'href'  => admin_url( 'admin.php?page=aegis-snippets&tab=settings' ),
				'meta'  => array(
					'title' => esc_html__( 'Safe Mode is on: code snippets and hook pattern output are disabled.', 'aegis-dash' ),
				),
			)
		);

		$admin_bar->add_node(
			array(
				'parent' => 'aegis-safe-mode',
				'id'     => 'aegis-safe-mode-info',
				'title'  => esc_html__( 'Code snippets and hook patterns are off', 'aegis-dash' ),
				'href'   => admin_url( 'admin.php?page=aegis-snippets' ),
			)
		);

		if ( Settings::is_forced_by_constant() ) {
			return;
		}

		$admin_bar->add_node(
			array(
				'parent' => 'aegis-safe-mode',
				'id'     => 'aegis-safe-mode-off',
				'title'  => esc_html__( 'Turn Off Safe Mode', 'aegis-dash' ),
				'href'   => wp_nonce_url( admin_url( 'admin-post.php?action=aegis_disable_safe_mode' ), 'aegis_disable_safe_mode' ),
			)
		);
	}

	/**
	 * Colour the item red so it reads as a warning.
	 */
	public function print_styles(): void {
		if ( ! $this->is_visible() ) {
			return;
		}

		$icon_css = is_wp_version_compatible( '7.2' )
			? '.ab-icon svg{fill:#fff}'
			: '.ab-icon:before{content:"\f534";top:2px;color:#fff}';

		echo '<style id="aegis-safe-mode-bar">#wpadminbar #wp-admin-bar-aegis-safe-mode > .ab-item{background:#b32d2e;color:#fff}#wpadminbar #wp-admin-bar-aegis-safe-mode:hover > .ab-item,#wpadminbar #wp-admin-bar-aegis-safe-mode.hover > .ab-item{background:#8a2424;color:#fff}#wpadminbar #wp-admin-bar-aegis-safe-mode ' . $icon_css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static strings.
	}
}
