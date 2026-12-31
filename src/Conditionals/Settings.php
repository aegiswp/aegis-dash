<?php
/**
 * Conditional logic settings repository.
 *
 * @package Aegis\Plugin\Conditionals
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Conditionals;

use Aegis\Plugin\Integrations\Registry;
use Aegis\Plugin\Integrations\Settings as IntegrationsSettings;
use function apply_filters;
use function array_map;
use function array_values;
use function did_action;
use function filter_var;
use function get_option;
use function is_array;
use function array_fill_keys;
use function array_key_exists;
use function is_bool;
use function is_numeric;
use function is_string;
use function timezone_identifiers_list;
use function trim;
use const FILTER_VALIDATE_BOOLEAN;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores conditional logic feature toggles in aegis_conditional_logic.
 */
final class Settings {

	/**
	 * Option key (unchanged for existing sites).
	 */
	public const OPTION = 'aegis_conditional_logic';

	/**
	 * Default settings — nested group => feature => enabled.
	 *
	 * @var array<string, array<string, bool>>
	 */
	public const DEFAULTS = array(
		'visibility'     => array(
			'screen_size'        => false,
			'custom_breakpoints' => false,
			'page_type'          => false,
			'browser_device'     => false,
			'lockdown'           => false,
			'query_string'       => false,
			'specific_users'     => false,
		),
		'accessibility'  => array(
			'reduced_motion'     => false,
			'screen_reader_only' => false,
			'color_scheme'       => false,
			'high_contrast'      => false,
			'forced_colors'      => false,
		),
		'user'           => array(
			'user_status'     => false,
			'user_role'       => false,
			'user_capability' => false,
		),
		'schedule'       => array(
			'date_time'    => false,
			'days_of_week' => false,
			'time_range'   => false,
			'timezone'     => false,
		),
		'woocommerce'    => array(
			'woo_cart'     => false,
			'woo_customer' => false,
			'woo_product'  => false,
		),
		'learndash'      => array(
			'ld_enrollment' => false,
			'ld_completion' => false,
			'ld_progress'   => false,
			'ld_quiz'       => false,
			'ld_group'      => false,
		),
		'lifterlms'      => array(
			'llms_enrollment' => false,
			'llms_completion' => false,
			'llms_progress'   => false,
			'llms_membership' => false,
		),
		'sensei'         => array(
			'sensei_enrollment' => false,
			'sensei_completion' => false,
			'sensei_progress'   => false,
			'sensei_quiz'       => false,
		),
		'fluentforms'    => array(
			'ff_submitted' => false,
			'ff_count'     => false,
			'ff_field'     => false,
		),
		'fluentbooking'  => array(
			'fb_has_booking' => false,
			'fb_upcoming'    => false,
			'fb_past'        => false,
			'fb_status'      => false,
		),
		'wp_fusion'      => array(
			'tags'  => false,
			'lists' => false,
		),
		'edd'            => array(
			'edd_cart'     => false,
			'edd_customer' => false,
			'edd_download' => false,
		),
		'affiliate_wp'   => array(
			'affwp_referral'  => false,
			'affwp_affiliate' => false,
			'affwp_earnings'  => false,
		),
	);

	/**
	 * Conditional groups that require a third-party plugin (Integrations Registry key).
	 *
	 * @var array<string, string>
	 */
	public const PLUGIN_GROUPS = array(
		'woocommerce'   => 'woocommerce',
		'learndash'     => 'learndash',
		'lifterlms'     => 'lifter_lms',
		'sensei'        => 'sensei_lms',
		'fluentforms'   => 'fluent_forms',
		'fluentbooking' => 'fluent_booking',
		'wp_fusion'     => 'wp_fusion',
		'edd'           => 'easy_digital_downloads',
		'affiliate_wp'  => 'affiliate_wp',
	);

	/**
	 * Cached settings for the current request.
	 *
	 * @var array<string, array<string, bool>>|null
	 */
	private static ?array $cache = null;

	/**
	 * IANA timezone identifiers keyed for lookup.
	 *
	 * @var array<string, true>|null
	 */
	private static ?array $timezone_ids = null;

	/**
	 * Defaults of every group, including the groups extensions add.
	 *
	 * @since 1.2.0
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function defaults(): array {
		/**
		 * Filters the conditional groups and their default switches.
		 *
		 * Aegis Pro adds the `pro_conditions` and `image_source` groups here.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, array<string, bool>> $defaults Group => feature => default.
		 */
		return (array) apply_filters( 'aegis_conditionals_defaults', self::DEFAULTS );
	}

	/**
	 * Registry keys of the third-party plugins that single features inside mixed groups need.
	 *
	 * @since 1.2.0
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function plugin_keys(): array {
		/**
		 * Filters the third-party plugin each feature needs, by group and feature.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, array<string, string>> $keys Group => feature => Integrations Registry key.
		 */
		return (array) apply_filters( 'aegis_conditionals_plugin_keys', array() );
	}

	/**
	 * Get settings merged with defaults.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function get_settings(): array {
		if ( self::$cache !== null ) {
			return self::$cache;
		}

		$options = get_option( self::OPTION, array() );
		$options = is_array( $options ) ? $options : array();
		$merged  = array();

		foreach ( self::defaults() as $group => $defaults ) {
			$merged[ $group ] = array();
			foreach ( $defaults as $key => $default ) {
				$merged[ $group ][ $key ] = isset( $options[ $group ][ $key ] )
					? (bool) $options[ $group ][ $key ]
					: $default;
			}
		}

		/**
		 * Filters the merged conditional settings before the availability gates run.
		 *
		 * Aegis Pro uses this to let sites that only stored the combined Image Source toggle keep ACF and
		 * Meta Box on.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, array<string, bool>> $merged  Merged settings.
		 * @param array<string, mixed>               $options Raw stored option.
		 */
		$merged = apply_filters( 'aegis_conditionals_settings', $merged, $options );
		$merged = self::apply_availability( $merged );

		// An extension adds its groups on plugins_loaded; a read before init must not be kept, or its keys read as off.
		if ( did_action( 'init' ) ) {
			self::$cache = $merged;
		}

		return $merged;
	}

	/**
	 * Registry key required to enable a conditional feature, or empty if none.
	 *
	 * @param string $group Group.
	 * @param string $key Key.
	 */
	public static function plugin_check_for( string $group, string $key = '' ): string {
		$keys = self::plugin_keys();

		if ( $key !== '' && isset( $keys[ $group ][ $key ] ) ) {
			return $keys[ $group ][ $key ];
		}

		return self::PLUGIN_GROUPS[ $group ] ?? '';
	}

	/**
	 * Whether the third-party plugin for this feature is installed and active.
	 *
	 * @param string $group Group.
	 * @param string $key Key.
	 */
	public static function is_plugin_requirement_met( string $group, string $key = '' ): bool {
		$plugin_check = self::plugin_check_for( $group, $key );

		if ( $plugin_check === '' ) {
			return true;
		}

		return Registry::is_plugin_active( $plugin_check );
	}

	/**
	 * Settings payload for block editor scripts.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function get_for_editor(): array {
		return self::get_settings();
	}

	/**
	 * Extra fields add-ons offer in the Smart Conditions field picker.
	 *
	 * @since 1.2.0
	 *
	 * @return array<int, array{value: string, label: string}>
	 */
	public static function smart_field_options(): array {
		/**
		 * Filters the extra fields in the Smart Conditions field picker.
		 *
		 * @since 1.2.0
		 *
		 * @param array<int, array{value: string, label: string}> $fields Fields to add, each with a `value` and a `label`.
		 */
		$fields = apply_filters( 'aegis_smart_condition_field_options', array() );

		return is_array( $fields ) ? array_values( $fields ) : array();
	}

	/**
	 * IANA timezone options for the Schedule timezone extra.
	 *
	 * @return array<int, array{value: string, label: string}>
	 */
	public static function timezone_choices(): array {
		$choices = array();

		foreach ( timezone_identifiers_list() as $zone ) {
			$choices[] = array(
				'value' => $zone,
				'label' => $zone,
			);
		}

		return $choices;
	}

	/**
	 * Whether a timezone string is a PHP IANA identifier.
	 *
	 * Abbreviations (EST) and offsets (UTC+2) are not IANA and return false.
	 *
	 * @param string $zone Zone.
	 */
	public static function is_valid_timezone( string $zone ): bool {
		$zone = trim( $zone );
		if ( $zone === '' ) {
			return false;
		}

		if ( self::$timezone_ids === null ) {
			self::$timezone_ids = array_fill_keys( timezone_identifiers_list(), true );
		}

		return isset( self::$timezone_ids[ $zone ] );
	}

	/**
	 * Whether a nested extra is currently enabled.
	 *
	 * @param string $group Group.
	 * @param string $key Key.
	 */
	public static function is_enabled( string $group, string $key ): bool {
		$settings = self::get_settings();

		return ! empty( $settings[ $group ][ $key ] );
	}

	/**
	 * Clear the in-request settings cache.
	 */
	public static function flush_cache(): void {
		self::$cache = null;
	}

	/**
	 * Sanitize conditional logic settings input.
	 *
	 * Keys omitted from $input keep their stored values so Conditionals and
	 * Integrations can save overlapping groups without wiping each other.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, array<string, bool>>
	 */
	public static function sanitize( array $input ): array {
		$stored    = get_option( self::OPTION, array() );
		$stored    = is_array( $stored ) ? $stored : array();
		$sanitized = array();

		foreach ( self::defaults() as $group => $options ) {
			$sanitized[ $group ] = array();
			$posted_group        = isset( $input[ $group ] ) && is_array( $input[ $group ] ) ? $input[ $group ] : null;

			foreach ( $options as $key => $default ) {
				if ( ! self::is_feature_available( $group, $key ) ) {
					$sanitized[ $group ][ $key ] = false;
					continue;
				}

				if ( $posted_group !== null && array_key_exists( $key, $posted_group ) ) {
					$sanitized[ $group ][ $key ] = self::to_bool( $posted_group[ $key ] );
					continue;
				}

				$sanitized[ $group ][ $key ] = isset( $stored[ $group ] ) && array_key_exists( $key, $stored[ $group ] )
					? self::to_bool( $stored[ $group ][ $key ] )
					: $default;
			}
		}

		// Keep stored groups this plugin does not list: the groups of an extension that is switched off for now.
		foreach ( $stored as $group => $features ) {
			if ( ! isset( $sanitized[ $group ] ) && is_array( $features ) ) {
				$sanitized[ $group ] = array_map( array( self::class, 'to_bool' ), $features );
			}
		}

		return $sanitized;
	}

	/**
	 * Whether a feature can be enabled right now (its third-party plugin is active and its integration is on).
	 *
	 * @param string $group Group.
	 * @param string $key Key.
	 */
	private static function is_feature_available( string $group, string $key ): bool {
		if ( ! self::is_plugin_requirement_met( $group, $key ) ) {
			return false;
		}

		$plugin_check = self::plugin_check_for( $group, $key );

		if ( $plugin_check !== '' && Registry::get( $plugin_check ) !== null && ! IntegrationsSettings::is_integration_enabled( $plugin_check ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Force gated features off when their requirements are not met.
	 *
	 * @param array<string, array<string, bool>> $settings Merged settings.
	 * @return array<string, array<string, bool>>
	 */
	private static function apply_availability( array $settings ): array {
		foreach ( $settings as $group => $options ) {
			foreach ( $options as $key => $enabled ) {
				if ( $enabled && ! self::is_feature_available( $group, $key ) ) {
					$settings[ $group ][ $key ] = false;
				}
			}
		}

		return $settings;
	}

	/**
	 * Converts to bool.
	 *
	 * @param mixed $value Raw posted value.
	 */
	private static function to_bool( $value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_numeric( $value ) ) {
			return (int) $value === 1;
		}

		if ( is_string( $value ) ) {
			return filter_var( $value, FILTER_VALIDATE_BOOLEAN );
		}

		return false;
	}
}
