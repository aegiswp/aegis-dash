<?php
/**
 * One-time step markers shared by Aegis plugins.
 *
 * @package Aegis\Plugin\Settings
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Settings;

use function get_option;
use function is_array;
use function update_option;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Records which one-time steps have run, in the `aegis_migrations` option.
 *
 * Aegis Dash 1.2.0 dropped the upgrade steps for settings saved before 1.1.0. Add-ons such as
 * Aegis Pro still keep their own markers here.
 *
 * @since 1.0.0
 */
final class Migration {

	/**
	 * Marker state for this request.
	 *
	 * @var array<string, bool>|null
	 */
	private static ?array $state = null;

	/**
	 * Whether a one-time step has run.
	 *
	 * @since 1.0.0
	 *
	 * @param string $marker Marker name.
	 *
	 * @return bool True when the step is recorded as done.
	 */
	public static function is_done( string $marker ): bool {
		return ! empty( self::state()[ $marker ] );
	}

	/**
	 * Record that a one-time step has run.
	 *
	 * @since 1.0.0
	 *
	 * @param string $marker Marker name.
	 *
	 * @return void
	 */
	public static function mark_done( string $marker ): void {
		$state            = self::state();
		$state[ $marker ] = true;
		self::$state      = $state;
		update_option( 'aegis_migrations', $state, true );
	}

	/**
	 * Read the stored marker state.
	 *
	 * @return array<string, bool>
	 */
	private static function state(): array {
		if ( null === self::$state ) {
			$stored      = get_option( 'aegis_migrations', array() );
			self::$state = is_array( $stored ) ? $stored : array();
		}

		return self::$state;
	}
}
