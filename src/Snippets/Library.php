<?php
/**
 * Snippet Library: ready-made snippets offered in the snippet editor.
 *
 * Aegis Dash ships the Aegis Dash and Aegis Theme groups (from the docs) plus snippets for the
 * integrations it knows. Other Aegis plugins add their own group through the
 * `aegis_snippet_library` filter, only while they are active.
 *
 * @package Aegis\Plugin\Snippets
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Snippets;

use function add_filter;
use function apply_filters;
use function array_values;
use function class_exists;
use function defined;
use function file_exists;
use function function_exists;
use function is_array;
use function is_string;
use function usort;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collects, filters, and orders the Library entries.
 */
final class Library {

	/**
	 * Groups listed first, in this order. Any other group follows alphabetically.
	 */
	private const FIRST_GROUPS = array( 'Aegis Dash', 'Aegis Theme' );

	/**
	 * Library entries for the editor.
	 *
	 * Each entry: group, type (php|content|css|js), label, desc, code, and optionally `requires`
	 * (a key from {@see self::requirements()}) so the entry only shows when that plugin is active.
	 *
	 * @return array<int, array{group: string, type: string, label: string, desc: string, code: string}>
	 */
	public static function entries(): array {
		$entries = array();

		foreach ( array( 'templates.php', 'integrations.php' ) as $file ) {
			$path = __DIR__ . '/' . $file;

			if ( file_exists( $path ) ) {
				$loaded  = include $path;
				$entries = array_merge( $entries, is_array( $loaded ) ? $loaded : array() );
			}
		}

		/**
		 * Add Library entries. Each is `array( 'group', 'type', 'label', 'desc', 'code' )`, with an
		 * optional `requires` key. Add your entries only while your plugin is active.
		 *
		 * @param array<int, array<string, string>> $entries Library entries.
		 */
		$entries = apply_filters( 'aegis_snippet_library', $entries );

		$types = array( Locations::TYPE_PHP, Locations::TYPE_CONTENT, Locations::TYPE_CSS, Locations::TYPE_JS );
		$clean = array();

		foreach ( (array) $entries as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$group = isset( $entry['group'] ) && is_string( $entry['group'] ) ? $entry['group'] : '';
			$label = isset( $entry['label'] ) && is_string( $entry['label'] ) ? $entry['label'] : '';
			$code  = isset( $entry['code'] ) && is_string( $entry['code'] ) ? $entry['code'] : '';
			$type  = isset( $entry['type'] ) && is_string( $entry['type'] ) ? $entry['type'] : '';

			if ( $group === '' || $label === '' || $code === '' || ! in_array( $type, $types, true ) ) {
				continue;
			}

			$requires = isset( $entry['requires'] ) && is_string( $entry['requires'] ) ? $entry['requires'] : '';

			if ( $requires !== '' && ! self::is_met( $requires ) ) {
				continue;
			}

			$clean[] = array(
				'group' => $group,
				'type'  => $type,
				'label' => $label,
				'desc'  => isset( $entry['desc'] ) && is_string( $entry['desc'] ) ? $entry['desc'] : '',
				'code'  => $code,
			);
		}

		usort(
			$clean,
			static function ( array $a, array $b ): int {
				$ia = array_search( $a['group'], self::FIRST_GROUPS, true );
				$ib = array_search( $b['group'], self::FIRST_GROUPS, true );
				$ia = $ia === false ? 99 : (int) $ia;
				$ib = $ib === false ? 99 : (int) $ib;

				return $ia === $ib ? strcmp( $a['group'], $b['group'] ) : $ia <=> $ib;
			}
		);

		return array_values( $clean );
	}

	/**
	 * Whether the plugin behind a `requires` key is active.
	 *
	 * @param string $key Requirement key.
	 */
	private static function is_met( string $key ): bool {
		switch ( $key ) {
			case 'woocommerce':
				return class_exists( 'WooCommerce' );
			case 'yoast':
				return defined( 'WPSEO_VERSION' );
			case 'gravityforms':
				return class_exists( 'GFForms' );
			case 'aegis-ads':
				return class_exists( '\Aegis\Ads\Plugin' );
			case 'aegis-docs':
				return class_exists( '\Aegis\Docs\Plugin' );
			case 'aegis-forms':
				return class_exists( '\Aegis\Forms\Plugin' );
			case 'aegis-pro':
				return defined( 'AEGIS_PRO_VERSION' );
			default:
				return function_exists( $key ) || class_exists( $key );
		}
	}
}
