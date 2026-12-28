<?php
/**
 * The blocks Aegis Dash manages, for the Blocks overview.
 *
 * Every block here has a section on the Blocks screen. The overview lists them with one switch each:
 * a block counts as on when any of its feature toggles is on, so the switch is a shortcut for
 * turning all of them on or off, not a second setting.
 *
 * @package Aegis\Plugin\Blocks
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Blocks;

use function __;
use function apply_filters;
use function array_key_exists;
use function array_keys;
use function count;
use function array_diff;
use function array_intersect;
use function array_map;
use function array_values;
use function class_exists;
use function defined;
use function get_option;
use function update_option;
use function in_array;
use function is_array;
use function str_starts_with;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block list and the features each one remembers.
 */
final class Catalog {

	/**
	 * Option holding each block's remembered features: `block => [ feature keys ]`.
	 */
	public const MEMORY_OPTION = 'aegis_blocks_memory';

	/**
	 * Blocks, in the order of the Blocks screen.
	 *
	 * `section` is the id of the section on the Blocks screen; `prefix` starts every feature key.
	 *
	 * @return array<string, array{label: string, desc: string, icon: string, section: string, prefix: string}>
	 */
	public static function blocks(): array {
		$blocks = array(
			'accordion'      => array(
				'label'   => __( 'Accordion', 'aegis-dash' ),
				'desc'    => __( 'Turn a List block into semantic accordions.', 'aegis-dash' ),
				'icon'    => 'list-view',
				'section' => 'accordion',
				'prefix'  => 'accordion_',
			),
			'code'           => array(
				'label'   => __( 'Code', 'aegis-dash' ),
				'desc'    => __( 'Site-wide defaults for the core Code block.', 'aegis-dash' ),
				'icon'    => 'editor-code',
				'section' => 'code',
				'prefix'  => 'code_',
			),
			'countdown'      => array(
				'label'   => __( 'Countdown', 'aegis-dash' ),
				'desc'    => __( 'Countdown timers, fixed or evergreen.', 'aegis-dash' ),
				'icon'    => 'clock',
				'section' => 'countdown',
				'prefix'  => 'countdown_',
			),
			'counter'        => array(
				'label'   => __( 'Counter', 'aegis-dash' ),
				'desc'    => __( 'Numbers that count up when scrolled into view.', 'aegis-dash' ),
				'icon'    => 'editor-ol',
				'section' => 'counter',
				'prefix'  => 'counter_',
			),
			'icon'           => array(
				'label'   => __( 'Icon', 'aegis-dash' ),
				'desc'    => __( 'Icons with gradients, animation, and custom SVG.', 'aegis-dash' ),
				'icon'    => 'star-filled',
				'section' => 'icon',
				'prefix'  => 'icon_',
			),
			'image_lightbox' => array(
				'label'   => __( 'Lightbox', 'aegis-dash' ),
				'desc'    => __( 'Image lightbox with gallery navigation and zoom.', 'aegis-dash' ),
				'icon'    => 'format-image',
				'section' => 'image-lightbox',
				'prefix'  => 'image_lightbox_',
			),
			'map'            => array(
				'label'   => __( 'Map', 'aegis-dash' ),
				'desc'    => __( 'Maps with markers, styles, and a store locator.', 'aegis-dash' ),
				'icon'    => 'location',
				'section' => 'map',
				'prefix'  => 'map_',
			),
			'marquee'        => array(
				'label'   => __( 'Marquee', 'aegis-dash' ),
				'desc'    => __( 'Infinite scrolling banners.', 'aegis-dash' ),
				'icon'    => 'minus',
				'section' => 'marquee',
				'prefix'  => 'marquee_',
			),
			'modal'          => array(
				'label'   => __( 'Modal', 'aegis-dash' ),
				'desc'    => __( 'Popups, off-canvas panels, and bottom sheets.', 'aegis-dash' ),
				'icon'    => 'editor-expand',
				'section' => 'modal',
				'prefix'  => 'modal_',
			),
			'newsletter'     => array(
				'label'   => __( 'Newsletter', 'aegis-dash' ),
				'desc'    => __( 'An email signup built from the Search block.', 'aegis-dash' ),
				'icon'    => 'email-alt',
				'section' => 'newsletter',
				'prefix'  => 'newsletter_',
			),
			'query_loop'     => array(
				'label'   => __( 'Query Loop', 'aegis-dash' ),
				'desc'    => __( 'Advanced query and layout controls.', 'aegis-dash' ),
				'icon'    => 'database',
				'section' => 'query-loop',
				'prefix'  => 'query_loop_',
			),
			'related_posts'  => array(
				'label'   => __( 'Related Posts', 'aegis-dash' ),
				'desc'    => __( 'Related posts by category, tag, or other taxonomy.', 'aegis-dash' ),
				'icon'    => 'admin-links',
				'section' => 'related-posts',
				'prefix'  => 'related_posts_',
			),
			'slider'         => array(
				'label'   => __( 'Slider', 'aegis-dash' ),
				'desc'    => __( 'Image and content sliders with effects.', 'aegis-dash' ),
				'icon'    => 'slides',
				'section' => 'slider',
				'prefix'  => 'slider_',
			),
			'svg'            => array(
				'label'   => __( 'SVG', 'aegis-dash' ),
				'desc'    => __( 'Inline SVG with masks and click actions.', 'aegis-dash' ),
				'icon'    => 'superhero-alt',
				'section' => 'svg',
				'prefix'  => 'svg_',
			),
			'toggle'         => array(
				'label'   => __( 'Toggle', 'aegis-dash' ),
				'desc'    => __( 'Switch between two views of the same content.', 'aegis-dash' ),
				'icon'    => 'arrow-down-alt2',
				'section' => 'toggle',
				'prefix'  => 'toggle_',
			),
			'global_styles'  => array(
				'label'   => __( 'Utilities', 'aegis-dash' ),
				'desc'    => __( 'Utility CSS classes for consistent styling.', 'aegis-dash' ),
				'icon'    => 'screenoptions',
				'section' => 'global-styles',
				'prefix'  => 'global_styles_',
			),
		);

		/**
		 * Filters the blocks listed on the Blocks screen.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, array{label: string, desc: string, icon: string, section: string, prefix: string}> $blocks Block key => entry.
		 */
		return (array) apply_filters( 'aegis_blocks_catalog', $blocks );
	}

	/**
	 * Feature keys that belong to a block (Performance-page keys excluded).
	 *
	 * @param string $block Block key from {@see self::blocks()}.
	 *
	 * @return array<int, string>
	 */
	public static function feature_keys( string $block ): array {
		$blocks = self::blocks();

		if ( ! isset( $blocks[ $block ] ) ) {
			return array();
		}

		$prefix = $blocks[ $block ]['prefix'];
		$keys   = array();

		foreach ( array_keys( Settings::defaults() ) as $key ) {
			$key = (string) $key;

			if ( str_starts_with( $key, $prefix ) && ! in_array( $key, Settings::PERFORMANCE_KEYS, true ) ) {
				$keys[] = $key;
			}
		}

		return $keys;
	}

	/**
	 * Whether a block is free, freemium (free features plus Pro ones), or Pro only.
	 *
	 * @param string $block Block key.
	 *
	 * @return string free | freemium | pro
	 */
	public static function tier( string $block ): string {
		$total = count( self::feature_keys( $block ) );
		$pro   = self::pro_count( $block );

		if ( 0 === $pro ) {
			return 'free';
		}

		return $pro >= $total ? 'pro' : 'freemium';
	}

	/**
	 * How many of a block's features need Aegis Pro.
	 *
	 * @param string $block Block key.
	 */
	public static function pro_count( string $block ): int {
		return count( array_intersect( self::feature_keys( $block ), Settings::PRO_KEYS ) );
	}

	/**
	 * Whether Aegis Pro is available.
	 */
	public static function pro_available(): bool {
		return defined( 'AEGIS_PRO_VERSION' ) || class_exists( 'Aegis_Pro', false ) || class_exists( 'AegisPro\\Plugin', false );
	}

	/**
	 * Feature keys that can be on right now (Pro keys only count while Aegis Pro is available).
	 *
	 * @param string $block Block key.
	 *
	 * @return array<int, string>
	 */
	public static function available_keys( string $block ): array {
		$keys = self::feature_keys( $block );

		return self::pro_available() ? $keys : array_values( array_diff( $keys, Settings::PRO_KEYS ) );
	}

	/**
	 * How many of a block's available features are on.
	 *
	 * @param string $block Block key.
	 *
	 * @return array{on: int, total: int}
	 */
	public static function counts( string $block ): array {
		$settings = Settings::get_settings();
		$keys     = self::available_keys( $block );
		$on       = 0;

		foreach ( $keys as $key ) {
			if ( ! empty( $settings[ $key ] ) ) {
				++$on;
			}
		}

		return array(
			'on'    => $on,
			'total' => count( $keys ),
		);
	}

	/**
	 * Counts for every block, keyed by block.
	 *
	 * @return array<string, array{on: int, total: int}>
	 */
	public static function all_counts(): array {
		$out = array();

		foreach ( array_keys( self::blocks() ) as $block ) {
			$out[ (string) $block ] = self::counts( (string) $block );
		}

		return $out;
	}

	/**
	 * Switches a block on or off.
	 *
	 * Off clears its features and remembers the ones that were on. On restores those, or turns on
	 * every available feature when nothing is remembered.
	 *
	 * @param string $block Block key.
	 * @param bool   $on    Whether to turn it on.
	 */
	public static function set_block( string $block, bool $on ): void {
		if ( ! array_key_exists( $block, self::blocks() ) ) {
			return;
		}

		$settings  = Settings::get_settings();
		$available = self::available_keys( $block );
		$memory    = self::memory();

		if ( $on ) {
			$targets = array_values( array_intersect( (array) ( $memory[ $block ] ?? array() ), $available ) );

			if ( $targets === array() ) {
				$targets = $available;
			}

			foreach ( $targets as $key ) {
				$settings[ $key ] = true;
			}
		} else {
			$was_on = array();

			foreach ( $available as $key ) {
				if ( ! empty( $settings[ $key ] ) ) {
					$was_on[] = $key;
				}
			}

			if ( $was_on !== array() ) {
				$memory[ $block ] = $was_on;
				update_option( self::MEMORY_OPTION, $memory, false );
			}

			foreach ( self::feature_keys( $block ) as $key ) {
				$settings[ $key ] = false;
			}
		}

		update_option( Settings::OPTION, Settings::sanitize( $settings ) );
		Settings::flush_cache();

		if ( class_exists( '\\Aegis\\Plugin\\Settings\\Repository' ) ) {
			\Aegis\Plugin\Settings\Repository::flush_cache();
		}
	}
	/**
	 * The remembered features, as `block => [ keys ]`.
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function memory(): array {
		$stored = get_option( self::MEMORY_OPTION, array() );
		$out    = array();

		if ( ! is_array( $stored ) ) {
			return $out;
		}

		foreach ( $stored as $block => $keys ) {
			if ( ! is_array( $keys ) || ! array_key_exists( (string) $block, self::blocks() ) ) {
				continue;
			}

			$out[ (string) $block ] = array_values( array_intersect( array_map( 'strval', $keys ), self::feature_keys( (string) $block ) ) );
		}

		return $out;
	}

	/**
	 * The Pro features Aegis Dash owns, as `on` of `total`.
	 *
	 * @return array{on: int, total: int}
	 */
	public static function pro_feature_counts(): array {
		$keys     = array_values( array_intersect( Settings::PRO_KEYS, array_keys( Settings::defaults() ) ) );
		$settings = Settings::get_settings();
		$on       = 0;

		foreach ( $keys as $key ) {
			if ( ! empty( $settings[ $key ] ) ) {
				++$on;
			}
		}

		return array(
			'on'    => $on,
			'total' => count( $keys ),
		);
	}

	/**
	 * Turn every Pro feature Aegis Dash owns on or off.
	 *
	 * @param bool $on Whether to turn them on.
	 */
	public static function set_pro_features( bool $on ): void {
		if ( $on && ! self::pro_available() ) {
			return;
		}

		$settings = Settings::get_settings();

		foreach ( array_intersect( Settings::PRO_KEYS, array_keys( Settings::defaults() ) ) as $key ) {
			$settings[ $key ] = $on;
		}

		update_option( Settings::OPTION, Settings::sanitize( $settings ) );
		Settings::flush_cache();

		if ( class_exists( '\\Aegis\\Plugin\\Settings\\Repository' ) ) {
			\Aegis\Plugin\Settings\Repository::flush_cache();
		}
	}
}
