<?php
/**
 * Admin tab ordering for the Aegis dashboard menu.
 *
 * @package Aegis\Plugin\Admin
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Admin;

use function __;
use function apply_filters;
use function array_search;
use function count;
use function strcmp;
use function uksort;

/**
 * Canonical sort order for Aegis admin navigation tabs and submenu items.
 */
final class AdminTabs {

	/**
	 * Default tab priorities (lower = higher in the menu).
	 *
	 * @var array<string, int>
	 */
	public const DEFAULT_PRIORITIES = array(
		'dashboard'          => 0,
		'blocks'             => 10,
		'modals'             => 20,
		'hook-patterns'      => 30,
		'snippets'           => 40,
		'visibility-presets' => 45,
		'conditional-logic'  => 50,
		'integrations'       => 60,
		'connectors'         => 65,
		'performance'        => 70,
		'general-settings'   => 90,
		'license'            => 100,
	);

	/**
	 * Legacy group value: a tab that sets it is a plugin of its own.
	 */
	public const GROUP_ADDONS = 'add-ons';

	/**
	 * Plugin key for the screens that ship with Aegis Dash.
	 */
	public const PLUGIN_DASH = 'aegis-dash';

	/**
	 * Plugin key for the screens that ship with Aegis Pro.
	 */
	public const PLUGIN_PRO = 'aegis-pro';

	/**
	 * Plugins listed before the others, in this order.
	 *
	 * @var list<string>
	 */
	private const PLUGIN_ORDER = array( self::PLUGIN_DASH, self::PLUGIN_PRO );

	/**
	 * The plugin a tab belongs to (Aegis > Plugins > [Plugin]).
	 *
	 * A tab names its plugin with `'plugin' => 'aegis-pro'`. Tabs that say
	 * `'group' => 'add-ons'` are a plugin of their own, keyed by the tab key.
	 * Everything else is an Aegis Dash screen.
	 *
	 * @param string               $key Tab key.
	 * @param array<string, mixed> $tab Tab definition.
	 */
	public static function plugin( string $key, array $tab ): string {
		if ( isset( $tab['plugin'] ) && '' !== (string) $tab['plugin'] ) {
			return (string) $tab['plugin'];
		}

		if ( isset( $tab['group'] ) && self::GROUP_ADDONS === (string) $tab['group'] ) {
			return $key;
		}

		return self::PLUGIN_DASH;
	}

	/**
	 * Menu heading for a plugin. Single-screen plugins fall back to their tab label.
	 *
	 * @param string $plugin   Plugin key.
	 * @param string $fallback Label to use when the plugin has no registered name.
	 */
	public static function plugin_label( string $plugin, string $fallback ): string {
		$labels = apply_filters(
			'aegis_admin_plugin_labels',
			array(
				self::PLUGIN_DASH => __( 'Aegis Dash', 'aegis-dash' ),
				self::PLUGIN_PRO  => __( 'Aegis Pro', 'aegis-dash' ),
			)
		);

		return (string) ( $labels[ $plugin ] ?? $fallback );
	}

	/**
	 * Sort position of a plugin: Dash, then Pro, then the rest.
	 *
	 * @param string $plugin Plugin key.
	 */
	private static function plugin_rank( string $plugin ): int {
		$index = array_search( $plugin, self::PLUGIN_ORDER, true );

		return false === $index ? count( self::PLUGIN_ORDER ) : (int) $index;
	}

	/**
	 * Sort registered tabs by plugin (Dash, Pro, then the rest), each by priority.
	 *
	 * @param array<string, array{label: string, url: string, priority?: int, group?: string, plugin?: string}> $tabs Registered tabs.
	 * @return array<string, array{label: string, url: string, priority?: int, group?: string, plugin?: string}>
	 */
	public static function sort( array $tabs ): array {
		if ( $tabs === array() ) {
			return $tabs;
		}

		$priorities = apply_filters( 'aegis_admin_tab_priorities', self::DEFAULT_PRIORITIES );

		uksort(
			$tabs,
			static function ( string $a, string $b ) use ( $tabs, $priorities ): int {
				$plugin_a = self::plugin( $a, (array) $tabs[ $a ] );
				$plugin_b = self::plugin( $b, (array) $tabs[ $b ] );
				$rank_a   = self::plugin_rank( $plugin_a );
				$rank_b   = self::plugin_rank( $plugin_b );

				if ( $rank_a !== $rank_b ) {
					return $rank_a <=> $rank_b;
				}

				$priority_a = isset( $tabs[ $a ]['priority'] )
					? (int) $tabs[ $a ]['priority']
					: ( $priorities[ $a ] ?? 50 );
				$priority_b = isset( $tabs[ $b ]['priority'] )
					? (int) $tabs[ $b ]['priority']
					: ( $priorities[ $b ] ?? 50 );

				if ( $priority_a === $priority_b ) {
					return $plugin_a === $plugin_b ? strcmp( $a, $b ) : strcmp( $plugin_a, $plugin_b );
				}

				return $priority_a <=> $priority_b;
			}
		);

		return $tabs;
	}
}
