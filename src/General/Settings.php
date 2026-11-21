<?php
/**
 * General settings repository.
 *
 * @package Aegis\Plugin\General
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\General;

use function get_option;
use function is_array;
use function update_option;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores general theme settings in aegis_settings.
 */
final class Settings {

	public const OPTION = 'aegis_settings';

	/**
	 * Default values.
	 *
	 * Empty since SVG uploads were removed; the option and filters stay for add-ons.
	 *
	 * @var array<string, bool>
	 */
	public const DEFAULTS = array();

	/**
	 * Settings cached for the current request.
	 *
	 * @var array<string, bool>|null
	 */
	private static ?array $cache = null;

	/**
	 * Gets settings.
	 *
	 * @return array<string, bool>
	 */
	public static function get_settings(): array {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$options = get_option( self::OPTION, array() );
		$merged  = array();

		foreach ( self::DEFAULTS as $key => $default ) {
			$merged[ $key ] = isset( $options[ $key ] ) ? (bool) $options[ $key ] : $default;
		}

		self::$cache = $merged;

		return self::$cache;
	}

	/**
	 * Sanitizes.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, bool>
	 */
	public static function sanitize( array $input ): array {
		$sanitized = array();

		foreach ( self::DEFAULTS as $key => $default ) {
			$sanitized[ $key ] = isset( $input[ $key ] ) ? (bool) $input[ $key ] : false;
		}

		return $sanitized;
	}

	/**
	 * Whether SVG uploads are enabled.
	 *
	 * SVG uploads were removed, so this is always false. Kept so older
	 * Aegis Pro releases that call it keep working.
	 *
	 * @deprecated 1.0.3
	 *
	 * @return bool
	 */
	public static function is_svg_upload_enabled(): bool {
		return false;
	}

	/**
	 * Saves.
	 *
	 * @param array<string, bool> $settings Sanitized settings.
	 */
	public static function save( array $settings ): void {
		update_option( self::OPTION, $settings );
		self::flush_cache();
	}

	/**
	 * Flushes cache.
	 *
	 * @return void
	 */
	public static function flush_cache(): void {
		self::$cache = null;
	}
}
