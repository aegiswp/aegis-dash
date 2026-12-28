<?php
/**
 * Admin notice for an Aegis Pro that is older than this Aegis Dash.
 *
 * @package Aegis\Plugin\Blocks
 * @since   1.2.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Blocks;

use function add_action;
use function current_user_can;
use function defined;
use function esc_html__;
use function has_filter;
use function printf;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tells the admin to update Aegis Pro when it does not yet supply the settings that moved into it.
 *
 * Saved values are never touched, so the features come back as soon as Aegis Pro is updated.
 *
 * @since 1.2.0
 */
final class ProUpdateNotice {

	/**
	 * Hooks the notice.
	 *
	 * @since 1.2.0
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_notices', array( $this, 'render' ) );
	}

	/**
	 * Prints the notice when Aegis Pro is active but does not hook the block settings.
	 *
	 * @since 1.2.0
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return;
		}

		if ( ! defined( 'AEGIS_PRO_VERSION' ) || has_filter( 'aegis_blocks_defaults' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'Aegis Pro needs an update to match this version of Aegis Dash. Your Pro settings are saved and switch back on as soon as Aegis Pro is updated.', 'aegis-dash' )
		);
	}
}
