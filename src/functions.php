<?php
/**
 * Public functions for add-ons.
 *
 * @package Aegis\Plugin
 * @since   1.2.0
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue the shared admin UI, its styles and its script.
 *
 * Call on `admin_enqueue_scripts`, for the add-on's own screen only.
 *
 * @since 1.2.0
 *
 * @return void
 */
function aegis_dash_enqueue_ui(): void {
	wp_enqueue_style( 'aegis-dash-ui' );
	wp_enqueue_script( \Aegis\Plugin\Admin\UI::SCRIPT_HANDLE );
}
