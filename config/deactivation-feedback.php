<?php
/**
 * Deactivation feedback bootstrap.
 *
 * Loaded before the theme check, so the dialog also works on sites without the
 * Aegis theme. Add-ons add themselves to `aegis_deactivation_feedback_plugins`.
 *
 * @package Aegis\Plugin
 * @since   1.0.3
 */

declare( strict_types=1 );

use Aegis\Plugin\Admin\DeactivationFeedback;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'aegis_deactivation_feedback_plugins',
	static function ( array $plugins ): array {
		$plugins[ plugin_basename( \Aegis\Plugin\FILE ) ] = array(
			'slug'    => 'aegis-dash',
			'name'    => 'Aegis Dash',
			'version' => \Aegis\Plugin\VERSION,
		);

		return $plugins;
	}
);

if ( is_admin() ) {
	( new DeactivationFeedback() )->init();
}
