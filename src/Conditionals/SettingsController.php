<?php
/**
 * Conditional logic settings AJAX controller.
 *
 * @package Aegis\Plugin\Conditionals
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Conditionals;

use Aegis\Plugin\Settings\SavesSettingsOption;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles AJAX save for conditional logic settings.
 */
final class SettingsController {

	use SavesSettingsOption;

	/**
	 * Handle AJAX save settings.
	 */
	public function ajax_save_settings(): void {
		$this->save_settings_option( Settings::class );
	}
}
