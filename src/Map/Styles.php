<?php
/**
 * Google Maps style presets and Static Maps encoding.
 *
 * @package Aegis\Plugin\Map
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Map;

use Aegis\Framework\ServiceProvider;
use function array_is_list;
use function in_array;
use function is_array;
use function is_bool;
use function is_numeric;
use function is_string;
use function json_decode;
use function preg_match;
use function preg_replace;
use function rawurlencode;
use function strtolower;
use function substr;
use function trim;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared map style presets (must match view.js / index.js) and Static Maps `style=` encoding.
 */
final class Styles {

	/**
	 * Google Static Maps URL length limit.
	 */
	private const STATIC_URL_MAX = 8192;

	/**
	 * Style presets keyed by mapStyle attribute.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function presets(): array {
		return array(
			'default'   => array(),
			'silver'    => array(
				array(
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#f5f5f5' ) ),
				),
				array(
					'elementType' => 'labels.icon',
					'stylers'     => array( array( 'visibility' => 'off' ) ),
				),
				array(
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#616161' ) ),
				),
				array(
					'elementType' => 'labels.text.stroke',
					'stylers'     => array( array( 'color' => '#f5f5f5' ) ),
				),
				array(
					'featureType' => 'administrative.land_parcel',
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#bdbdbd' ) ),
				),
				array(
					'featureType' => 'poi',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#eeeeee' ) ),
				),
				array(
					'featureType' => 'poi',
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#757575' ) ),
				),
				array(
					'featureType' => 'road',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#ffffff' ) ),
				),
				array(
					'featureType' => 'road.arterial',
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#757575' ) ),
				),
				array(
					'featureType' => 'road.highway',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#dadada' ) ),
				),
				array(
					'featureType' => 'water',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#c9c9c9' ) ),
				),
				array(
					'featureType' => 'water',
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#9e9e9e' ) ),
				),
			),
			'dark'      => array(
				array(
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#212121' ) ),
				),
				array(
					'elementType' => 'labels.icon',
					'stylers'     => array( array( 'visibility' => 'off' ) ),
				),
				array(
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#757575' ) ),
				),
				array(
					'elementType' => 'labels.text.stroke',
					'stylers'     => array( array( 'color' => '#212121' ) ),
				),
				array(
					'featureType' => 'administrative',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#757575' ) ),
				),
				array(
					'featureType' => 'poi',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#181818' ) ),
				),
				array(
					'featureType' => 'road',
					'elementType' => 'geometry.fill',
					'stylers'     => array( array( 'color' => '#2c2c2c' ) ),
				),
				array(
					'featureType' => 'road',
					'elementType' => 'geometry.stroke',
					'stylers'     => array( array( 'color' => '#212121' ) ),
				),
				array(
					'featureType' => 'road.highway',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#3c3c3c' ) ),
				),
				array(
					'featureType' => 'water',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#000000' ) ),
				),
				array(
					'featureType' => 'water',
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#3d3d3d' ) ),
				),
			),
			'retro'     => array(
				array(
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#ebe3cd' ) ),
				),
				array(
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#523735' ) ),
				),
				array(
					'elementType' => 'labels.text.stroke',
					'stylers'     => array( array( 'color' => '#f5f1e6' ) ),
				),
				array(
					'featureType' => 'administrative',
					'elementType' => 'geometry.stroke',
					'stylers'     => array( array( 'color' => '#c9b2a6' ) ),
				),
				array(
					'featureType' => 'poi',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#dfd2ae' ) ),
				),
				array(
					'featureType' => 'road',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#f5f1e6' ) ),
				),
				array(
					'featureType' => 'road.highway',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#f8c967' ) ),
				),
				array(
					'featureType' => 'road.highway',
					'elementType' => 'geometry.stroke',
					'stylers'     => array( array( 'color' => '#e9bc62' ) ),
				),
				array(
					'featureType' => 'water',
					'elementType' => 'geometry.fill',
					'stylers'     => array( array( 'color' => '#b9d3c2' ) ),
				),
			),
			'night'     => array(
				array(
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#242f3e' ) ),
				),
				array(
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#746855' ) ),
				),
				array(
					'elementType' => 'labels.text.stroke',
					'stylers'     => array( array( 'color' => '#242f3e' ) ),
				),
				array(
					'featureType' => 'administrative.locality',
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#d59563' ) ),
				),
				array(
					'featureType' => 'poi',
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#d59563' ) ),
				),
				array(
					'featureType' => 'road',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#38414e' ) ),
				),
				array(
					'featureType' => 'road',
					'elementType' => 'geometry.stroke',
					'stylers'     => array( array( 'color' => '#212a37' ) ),
				),
				array(
					'featureType' => 'road.highway',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#746855' ) ),
				),
				array(
					'featureType' => 'transit',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#2f3948' ) ),
				),
				array(
					'featureType' => 'water',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#17263c' ) ),
				),
				array(
					'featureType' => 'water',
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#515c6d' ) ),
				),
			),
			'aubergine' => array(
				array(
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#1d2c4d' ) ),
				),
				array(
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#8ec3b9' ) ),
				),
				array(
					'elementType' => 'labels.text.stroke',
					'stylers'     => array( array( 'color' => '#1a3646' ) ),
				),
				array(
					'featureType' => 'administrative.country',
					'elementType' => 'geometry.stroke',
					'stylers'     => array( array( 'color' => '#4b6878' ) ),
				),
				array(
					'featureType' => 'land_parcel',
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#64779e' ) ),
				),
				array(
					'featureType' => 'poi',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#283d6a' ) ),
				),
				array(
					'featureType' => 'road',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#304a7d' ) ),
				),
				array(
					'featureType' => 'road',
					'elementType' => 'geometry.stroke',
					'stylers'     => array( array( 'color' => '#255763' ) ),
				),
				array(
					'featureType' => 'road.highway',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#2c6675' ) ),
				),
				array(
					'featureType' => 'transit',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#182d57' ) ),
				),
				array(
					'featureType' => 'water',
					'elementType' => 'geometry',
					'stylers'     => array( array( 'color' => '#0e1626' ) ),
				),
				array(
					'featureType' => 'water',
					'elementType' => 'labels.text.fill',
					'stylers'     => array( array( 'color' => '#4e6d70' ) ),
				),
			),
		);
	}

	/**
	 * Style rules for a block: Pro custom JSON overrides presets when enabled.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return array<int, array<string, mixed>>
	 */
	public static function rules_for_block( array $attributes ): array {
		if ( ServiceProvider::is_block_enabled( 'map_custom_styles' ) ) {
			$json = $attributes['customStyleJson'] ?? '';

			if ( is_string( $json ) && $json !== '' ) {
				$decoded = json_decode( $json, true );

				if ( is_array( $decoded ) && array_is_list( $decoded ) && $decoded !== array() ) {
					return $decoded;
				}
			}
		}

		if ( ! ServiceProvider::is_block_enabled( 'map_styles' ) ) {
			return array();
		}

		$preset  = (string) ( $attributes['mapStyle'] ?? 'default' );
		$presets = self::presets();

		return $presets[ $preset ] ?? array();
	}

	/**
	 * Append Google Static Maps `style=` params. Skips styles if the URL would exceed the API limit.
	 *
	 * Do not pass `style` through `add_query_arg()` — WordPress would emit `style[0]=`.
	 *
	 * @param string                           $url   Static Maps URL.
	 * @param array<int, array<string, mixed>> $rules Google Maps JS style rules.
	 */
	public static function append_to_static_url( string $url, array $rules ): string {
		if ( $url === '' || $rules === array() ) {
			return $url;
		}

		$params = array();

		foreach ( $rules as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}

			$encoded = self::rule_to_static_param( $rule );

			if ( $encoded !== '' ) {
				$params[] = $encoded;
			}
		}

		if ( $params === array() ) {
			return $url;
		}

		$styled = $url;

		foreach ( $params as $param ) {
			$styled .= '&style=' . rawurlencode( $param );
		}

		if ( strlen( $styled ) > self::STATIC_URL_MAX ) {
			return $url;
		}

		return $styled;
	}

	/**
	 * Encode one Google Maps JS style rule as a Static Maps `style` value (unencoded).
	 *
	 * @param array<string, mixed> $rule Style rule.
	 */
	public static function rule_to_static_param( array $rule ): string {
		$parts = array();

		$feature = self::sanitize_type( $rule['featureType'] ?? '' );
		if ( $feature !== '' ) {
			$parts[] = 'feature:' . $feature;
		}

		$element = self::sanitize_type( $rule['elementType'] ?? '' );
		if ( $element !== '' ) {
			$parts[] = 'element:' . $element;
		}

		$stylers = $rule['stylers'] ?? array();
		if ( is_array( $stylers ) ) {
			foreach ( $stylers as $styler ) {
				if ( ! is_array( $styler ) ) {
					continue;
				}

				foreach ( $styler as $key => $value ) {
					$encoded = self::styler_pair( (string) $key, $value );

					if ( $encoded !== null ) {
						$parts[] = $encoded;
					}
				}
			}
		}

		return implode( '|', $parts );
	}

	/**
	 * Sanitize featureType / elementType tokens.
	 *
	 * @param mixed $value Value.
	 */
	private static function sanitize_type( mixed $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}

		return (string) preg_replace( '/[^a-z0-9._]/i', '', $value );
	}

	/**
	 * Encode a single styler key/value for Static Maps.
	 *
	 * @param string $key Key.
	 * @param mixed  $value Value.
	 */
	private static function styler_pair( string $key, mixed $value ): ?string {
		$key = strtolower( $key );

		if ( $key === 'color' || $key === 'hue' ) {
			$color = self::to_static_color( is_string( $value ) ? $value : '' );

			return $color !== '' ? $key . ':' . $color : null;
		}

		if ( $key === 'invert_lightness' ) {
			$bool = self::to_static_bool( $value );

			return $bool !== null ? $key . ':' . $bool : null;
		}

		if ( $key === 'visibility' ) {
			$token = strtolower( trim( (string) $value ) );

			return in_array( $token, array( 'on', 'off', 'simplified' ), true ) ? $key . ':' . $token : null;
		}

		if ( in_array( $key, array( 'lightness', 'saturation', 'gamma', 'weight' ), true ) ) {
			return is_numeric( $value ) ? $key . ':' . (string) $value : null;
		}

		return null;
	}

	/**
	 * Convert CSS hex to Static Maps `0xRRGGBB`.
	 *
	 * @param string $color Color.
	 */
	private static function to_static_color( string $color ): string {
		$color = trim( $color );

		if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color, $matches ) ) {
			$hex = strtolower( $matches[1] );

			if ( strlen( $hex ) === 3 ) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
			} elseif ( strlen( $hex ) === 8 ) {
				$hex = substr( $hex, 0, 6 );
			}

			return '0x' . $hex;
		}

		if ( preg_match( '/^0x[0-9a-f]{6}$/i', $color ) ) {
			return strtolower( $color );
		}

		return '';
	}

	/**
	 * Convert a boolean-like value to `true` / `false`.
	 *
	 * @param mixed $value Value.
	 */
	private static function to_static_bool( mixed $value ): ?string {
		if ( is_bool( $value ) ) {
			return $value ? 'true' : 'false';
		}

		$token = strtolower( trim( (string) $value ) );

		if ( in_array( $token, array( 'true', '1' ), true ) ) {
			return 'true';
		}

		if ( in_array( $token, array( 'false', '0' ), true ) ) {
			return 'false';
		}

		return null;
	}
}
