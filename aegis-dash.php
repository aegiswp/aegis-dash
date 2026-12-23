<?php
/**
 * Plugin Name:  Aegis Dash
 * Plugin URI:   https://www.atmostfear-entertainment.com/aegis/plugin/
 * Description:  The settings dashboard and block toolkit for the Aegis theme — Map, Modal, Slider, Toggle, Countdown and Related Posts blocks, conditionals, hooks, analytics, and integrations. Requires the Aegis theme.
 * Author:       Atmostfear Entertainment
 * Author URI:   https://www.atmostfear-entertainment.com/
 * Version:      1.1.0
 * License:      GPL-2.0-or-later
 * License URI:  https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 7.0
 * Requires PHP: 8.1
 * Text Domain:  aegis-dash
 * Domain Path:  /languages
 * Update URI:   https://github.com/aegiswp/aegis-dash
 *
 * @package Aegis\Plugin
 */

declare( strict_types=1 );

namespace Aegis\Plugin;

use function add_action;
use function add_filter;
use function deactivate_plugins;
use function dirname;
use function esc_html;
use function esc_html__;
use function get_option;
use function get_site_option;
use function get_template;
use function in_array;
use function interface_exists;
use function is_file;
use function is_multisite;
use function is_network_admin;
use function load_plugin_textdomain;
use function plugin_basename;
use function printf;
use function version_compare;
use function wp_delete_file;
use function wp_get_theme;
use const DIRECTORY_SEPARATOR;
use const WP_PLUGIN_DIR;

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

/*
 * Aegis Dash replaces the plugin that shipped as "Aegis" (folder `aegis`, up to 1.0.x). Both define the
 * same classes, so only one may load. While the old copy is active, stand down and take over once the
 * old copy has been deactivated; settings carry over because the option names did not change.
 */
$aegis_dash_stands_down = ( static function (): bool {
	$legacy  = 'aegis/aegis.php';
	$active  = (array) get_option( 'active_plugins', array() );
	$network = is_multisite() ? (array) get_site_option( 'active_sitewide_plugins', array() ) : array();

	return defined( __NAMESPACE__ . '\DIR' ) || in_array( $legacy, $active, true ) || isset( $network[ $legacy ] );
} )();

if ( $aegis_dash_stands_down ) {
	add_action(
		'activated_plugin',
		static function ( $plugin ): void {
			if ( plugin_basename( __FILE__ ) !== $plugin ) {
				return;
			}

			// Silent: no redirect, and the old copy keeps its data.
			deactivate_plugins( 'aegis/aegis.php', true, is_network_admin() );
		}
	);

	add_action(
		'admin_notices',
		static function (): void {
			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				esc_html__( 'Aegis Dash is installed, but the old "Aegis" plugin is still active. Deactivate "Aegis" to switch to Aegis Dash; your settings are kept.', 'aegis-dash' )
			);
		}
	);

	return;
}

/*
 * Deleting the old "Aegis" plugin must not run its uninstall routine: it would purge the options and
 * files that Aegis Dash now uses.
 */
add_action(
	'pre_uninstall_plugin',
	static function ( $plugin ): void {
		if ( 'aegis/aegis.php' !== $plugin ) {
			return;
		}

		$uninstall = WP_PLUGIN_DIR . '/aegis/uninstall.php';

		if ( is_file( $uninstall ) ) {
			wp_delete_file( $uninstall );
		}
	}
);

const DIR               = __DIR__ . DIRECTORY_SEPARATOR;
const FILE              = __FILE__;
const VERSION           = '1.1.0';
const MIN_THEME_VERSION = '1.0.0';

add_action(
	'init',
	static function (): void {
		load_plugin_textdomain( 'aegis-dash', false, dirname( plugin_basename( FILE ) ) . '/languages' );
	}
);

// Updates are registered before the theme check, so a site can still receive plugin fixes without the Aegis theme active.
require_once DIR . 'src/autoload.php';
require_once DIR . 'src/functions.php';
require_once DIR . 'src/Icons/functions.php';

/*
 * The Aegis theme framework asks this plugin for settings and integration state through this filter instead
 * of naming plugin classes. It is added at load time, before the theme exists, so the bridge is only built
 * when the callback runs and only if the theme's Companion interface is available.
 */
add_filter(
	'aegis_framework_companion',
	static function ( $companion ) {
		if ( $companion instanceof \Aegis\Framework\Companion || ! interface_exists( '\Aegis\Framework\Companion' ) ) {
			return $companion;
		}

		return new FrameworkBridge();
	}
);

require_once DIR . 'config/updater.php';
require_once DIR . 'config/deactivation-feedback.php';

( static function (): void {
	$theme         = wp_get_theme( get_template() );
	$theme_version = $theme->get( 'Version' );
	$min_version   = MIN_THEME_VERSION;

	if ( $theme->get_template() !== 'aegis' ) {
		add_action(
			'admin_notices',
			static function (): void {
				printf(
					'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
					esc_html__( 'The Aegis plugin requires the Aegis theme. Install and activate the Aegis theme to use this plugin.', 'aegis-dash' )
				);
			}
		);

		return;
	}

	if ( version_compare( $theme_version, $min_version, '<' ) ) {
		add_action(
			'admin_notices',
			static function () use ( $min_version ): void {
				printf(
					'<div class="notice notice-warning is-dismissible"><p>%s <strong>%s</strong> %s</p></div>',
					esc_html__( 'Aegis plugin recommends Aegis theme version', 'aegis-dash' ),
					esc_html( $min_version ),
					esc_html__( 'or higher for the best experience.', 'aegis-dash' )
				);
			}
		);
	}

	// PSR-4 autoloader for Aegis\Plugin namespace.
	require_once DIR . 'src/autoload.php';

	// Feature configs.
	require_once DIR . 'config/coauthors.php';
	require_once DIR . 'config/map.php';
	require_once DIR . 'config/analytics.php';
	require_once DIR . 'config/blocks.php';
	require_once DIR . 'config/blocks-registrar.php';
	require_once DIR . 'config/modal.php';
	require_once DIR . 'config/injection.php';
	require_once DIR . 'config/hooks.php';
	require_once DIR . 'config/snippets.php';
	require_once DIR . 'config/visibility-presets.php';
	require_once DIR . 'config/license.php';
	require_once DIR . 'config/conditionals.php';

	require_once DIR . 'config/conditionals-renderer.php';
	require_once DIR . 'config/integrations.php';
	require_once DIR . 'config/connectors.php';
	require_once DIR . 'config/seo.php';
	require_once DIR . 'config/admin.php';
	require_once DIR . 'config/admin-shell.php';
	require_once DIR . 'config/performance.php';
	require_once DIR . 'config/woocommerce.php';
	require_once DIR . 'config/patterns.php';
	require_once DIR . 'config/woocommerce-patterns.php';
	require_once DIR . 'config/activation-redirect.php';
} )();
