<?php
/**
 * Block feature settings repository.
 *
 * @package Aegis\Plugin\Blocks
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Blocks;

use function apply_filters;
use function array_key_exists;
use function filter_var;
use function get_option;
use function in_array;
use function is_array;
use function str_starts_with;
use function update_option;
use const FILTER_VALIDATE_BOOLEAN;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores block feature toggles in aegis_blocks.
 */
final class Settings {

	public const OPTION = 'aegis_blocks';

	public const DEFAULTS = array(
		'modal'                              => false,
		'modal_click'                        => false,
		'modal_icon'                         => false,
		'modal_text'                         => false,
		'modal_image'                        => false,
		'modal_exit_intent'                  => false,
		'modal_scroll_depth'                 => false,
		'modal_time_delay'                   => false,
		'modal_offcanvas'                    => false,
		'modal_fullscreen'                   => false,
		'modal_animations'                   => false,
		'modal_auto_close'                   => false,
		'modal_show_once'                    => false,
		'modal_device_visibility'            => false,
		'slider'                             => false,
		'slider_slide'                       => false,
		'slider_fade'                        => false,
		'slider_navigation'                  => false,
		'slider_pagination'                  => false,
		'slider_loop'                        => false,
		'slider_keyboard'                    => false,
		'slider_responsive'                  => false,
		'slider_autoplay'                    => false,
		'slider_effects'                     => false,
		'slider_thumbnails'                  => false,
		'slider_lightbox'                    => false,
		'slider_mousewheel'                  => false,
		'slider_aspect_ratio'                => false,
		'slider_lazy_load'                   => false,
		'embed_facades'                      => false,
		'perf_disable_wp_embed'              => false,
		'perf_disable_dashicons'             => false,
		'perf_disable_frontend_heartbeat'    => false,
		'perf_remove_emoji'                  => false,
		'perf_disable_random_redirect'       => false,
		'perf_disable_xmlrpc'                => false,
		'perf_remove_rsd_link'               => false,
		'perf_remove_shortlink'              => false,
		'perf_remove_generator'              => false,
		'perf_remove_rest_api_links'         => false,
		'perf_remove_adjacent_posts'         => false,
		'perf_woo_disable_cart_fragments'    => false,
		'perf_woo_disable_assets_elsewhere'  => false,
		'perf_woo_disable_password_strength' => false,
		'slider_arrow_styles'                => false,
		'slider_dot_styles'                  => false,
		'toggle'                             => false,
		'toggle_pill'                        => false,
		'toggle_switch'                      => false,
		'toggle_buttons'                     => false,
		'toggle_position'                    => false,
		'toggle_labels'                      => false,
		'toggle_url_sync'                    => false,
		'toggle_persist'                     => false,
		'toggle_animations'                  => false,
		'toggle_nested'                      => false,
		'toggle_conditional'                 => false,
		'global_styles'                      => false,
		'global_styles_spacing'              => false,
		'global_styles_typography'           => false,
		'global_styles_layout'               => false,
		'global_styles_effects'              => false,
		'query_loop'                         => false,
		'query_loop_post_types'              => false,
		'query_loop_taxonomy'                => false,
		'query_loop_include_exclude'         => false,
		'query_loop_meta_query'              => false,
		'query_loop_order_meta'              => false,
		'query_loop_responsive_columns'      => false,
		'query_loop_gap_controls'            => false,
		'query_loop_featured_first'          => false,
		'query_loop_equal_height'            => false,
		'query_loop_no_results'              => false,
		'query_loop_extended_order'          => false,
		'query_loop_performance'             => false,
		'related_posts'                      => false,
		'related_posts_taxonomy_source'      => false,
		'related_posts_orderby'              => false,
		'related_posts_fallback'             => false,
		'related_posts_style_variants'       => false,
		'related_posts_excerpt_length'       => false,
		'related_posts_image_ratio'          => false,
		'accordion'                          => false,
		'accordion_open_first'               => false,
		'accordion_open_all'                 => false,
		'accordion_icon'                     => false,
		'accordion_border'                   => false,
		'accordion_faq_schema'               => false,
		'counter'                            => false,
		'counter_prefix'                     => false,
		'counter_suffix'                     => false,
		'counter_delay'                      => false,
		'counter_duration'                   => false,
		'countdown'                          => false,
		'countdown_segments'                 => false,
		'countdown_labels'                   => false,
		'countdown_separator'                => false,
		'countdown_layout'                   => false,
		'countdown_expiry_message'           => false,
		'countdown_timezone'                 => false,
		'countdown_schema'                   => false,
		'icon'                               => false,
		'icon_gradient'                      => false,
		'icon_animation'                     => false,
		'icon_custom_svg'                    => false,
		'icon_gallery'                       => false,
		'icon_responsive'                    => false,
		'image_lightbox'                     => false,
		'image_lightbox_gallery_nav'         => false,
		'image_lightbox_zoom'                => false,
		'image_lightbox_thumbnails'          => false,
		'image_lightbox_swipe'               => false,
		'marquee'                            => false,
		'marquee_pause_hover'                => false,
		'marquee_direction'                  => false,
		'marquee_speed'                      => false,
		'marquee_repeat'                     => false,
		'newsletter'                         => false,
		'newsletter_email_validation'        => false,
		'newsletter_success_message'         => false,
		'newsletter_placeholder'             => false,
		'svg'                                => false,
		'svg_markup'                         => false,
		'svg_mask'                           => false,
		'svg_onclick'                        => false,
		'svg_inline'                         => false,
		'svg_inline_file'                    => false,
		'map'                                => false,
		'map_markers'                        => false,
		'map_styles'                         => false,
		'map_controls'                       => false,
		'map_osm_fallback'                   => false,
		'map_directions'                     => false,
		'map_store_locator'                  => false,
		'map_geolocation'                    => false,
		'map_heatmap'                        => false,
		'map_drawing'                        => false,
		'map_kml_geojson'                    => false,
		'map_schema'                         => false,
		'map_dynamic_markers'                => false,
		'map_custom_styles'                  => false,
		'map_custom_icons'                   => false,
		'map_clustering'                     => false,
		// Code block defaults. The copy button has always been on, so it stays on until switched off.
		'code_copy_button'                   => false,
		'code_line_numbers'                  => false,
		'code_wrap_lines'                    => false,
		'code_language_label'                => false,
		'code_syntax_highlight'              => false,
		'code_collapse'                      => false,
		'code_filename'                      => false,
		'code_highlight_lines'               => false,
		'code_download'                      => false,
		'code_copy_position'                 => false,
	);

	/**
	 * Site-wide and Query Loop performance keys. Saved from Aegis → Performance.
	 *
	 * @var array<int, string>
	 */
	public const PERFORMANCE_KEYS = array(
		'embed_facades',
		'perf_disable_wp_embed',
		'perf_disable_dashicons',
		'perf_disable_frontend_heartbeat',
		'perf_remove_emoji',
		'perf_disable_random_redirect',
		'perf_disable_xmlrpc',
		'perf_remove_rsd_link',
		'perf_remove_shortlink',
		'perf_remove_generator',
		'perf_remove_rest_api_links',
		'perf_remove_adjacent_posts',
		'perf_woo_disable_cart_fragments',
		'perf_woo_disable_assets_elsewhere',
		'perf_woo_disable_password_strength',
		'query_loop_performance',
	);

	public const PARENT_BLOCK_KEYS = array(
		'countdown',
		'modal',
		'related_posts',
		'slider',
		'toggle',
		'query_loop',
		'accordion',
		'counter',
		'icon',
		'image_lightbox',
		'marquee',
		'newsletter',
		'svg',
		'map',
	);

	/**
	 * Block settings that need Aegis Pro.
	 *
	 * They read as off, and cannot be turned on, until Aegis Pro is active. After that they
	 * start off and the admin chooses. Keep this list in step with the toggles flagged Pro
	 * on the Blocks screen.
	 *
	 * @var array<int, string>
	 */
	public const PRO_KEYS = array(
		'code_collapse',
		'code_filename',
		'code_highlight_lines',
		'code_download',
		'code_copy_position',
		'map_directions',
		'map_store_locator',
		'map_geolocation',
		'map_heatmap',
		'map_drawing',
		'map_kml_geojson',
		'map_dynamic_markers',
		'map_custom_styles',
		'map_custom_icons',
		'map_clustering',
		'modal_exit_intent',
		'modal_scroll_depth',
		'modal_time_delay',
		'modal_auto_close',
		'modal_show_once',
		'modal_device_visibility',
		'slider_autoplay',
		'slider_effects',
		'slider_thumbnails',
		'slider_lightbox',
		'slider_mousewheel',
		'slider_aspect_ratio',
		'slider_lazy_load',
		'slider_arrow_styles',
		'slider_dot_styles',
		'toggle_url_sync',
		'toggle_persist',
		'toggle_animations',
		'toggle_nested',
		'toggle_conditional',
	);

	/**
	 * Settings cached for the current request.
	 *
	 * @var array<string, bool>|null
	 */
	private static ?array $cache = null;

	/**
	 * The default value of every block setting.
	 *
	 * Extensions add their own keys through `aegis_blocks_defaults`.
	 *
	 * @since 1.2.0
	 *
	 * @return array<string, bool>
	 */
	public static function defaults(): array {
		/**
		 * Filters the default value of every block setting.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, bool> $defaults Setting key => default.
		 */
		return (array) apply_filters( 'aegis_blocks_defaults', self::DEFAULTS );
	}

	/**
	 * The block keys that count as on when any of their own settings is on.
	 *
	 * @since 1.2.0
	 *
	 * @return array<int, string>
	 */
	public static function parent_block_keys(): array {
		/**
		 * Filters the block keys that turn on when any of their own settings is on.
		 *
		 * @since 1.2.0
		 *
		 * @param array<int, string> $keys Block keys.
		 */
		return (array) apply_filters( 'aegis_blocks_parent_keys', self::PARENT_BLOCK_KEYS );
	}

	/**
	 * Gets settings.
	 *
	 * @return array<string, bool>
	 */
	public static function get_settings(): array {
		// The cache holds the stored values; the Pro gate runs on every read, because Aegis Pro may
		// define AEGIS_PRO_VERSION after the first read.
		if ( self::$cache !== null ) {
			return self::apply_pro_performance_gates( self::$cache );
		}

		$options = get_option( self::OPTION, array() );
		$merged  = array();

		foreach ( self::defaults() as $key => $default ) {
			$merged[ $key ] = isset( $options[ $key ] ) ? (bool) $options[ $key ] : $default;
		}

		self::$cache = $merged;

		return self::apply_pro_performance_gates( self::$cache );
	}

	/**
	 * Checks whether it is enabled.
	 *
	 * @param string $key Key.
	 *
	 * @return bool
	 */
	public static function is_enabled( string $key ): bool {
		// Video toggles belong to the Aegis Video add-on; without it they are off.
		if ( str_starts_with( $key, 'video_' ) ) {
			return (bool) apply_filters( 'aegis_video_feature_enabled', false, $key );
		}

		$settings = self::get_settings();

		if ( ! empty( $settings[ $key ] ) ) {
			return true;
		}

		if ( in_array( $key, self::parent_block_keys(), true ) ) {
			$prefix = $key . '_';

			foreach ( $settings as $child => $enabled ) {
				if ( ! $enabled || ! str_starts_with( (string) $child, $prefix ) ) {
					continue;
				}

				// Performance-page keys must not imply Blocks parent modules.
				if ( in_array( (string) $child, self::PERFORMANCE_KEYS, true ) ) {
					continue;
				}

				return true;
			}
		}

		return false;
	}

	/**
	 * Answers the theme's `aegis_code_block_default` filter from the Code settings.
	 *
	 * @param bool   $value Default the theme would use.
	 * @param string $key   copy_button, line_numbers, wrap_lines, or language_label.
	 */
	public static function code_block_default( $value, $key ): bool {
		$settings = self::get_settings();
		$name     = 'code_' . (string) $key;

		return array_key_exists( $name, $settings ) ? (bool) $settings[ $name ] : (bool) $value;
	}

	/**
	 * Flushes cache.
	 *
	 * @return void
	 */
	public static function flush_cache(): void {
		self::$cache = null;
	}

	/**
	 * Sanitizes.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @param bool                 $preserve_performance Keep Performance-page keys when omitted from input.
	 * @return array<string, bool>
	 */
	public static function sanitize( array $input, bool $preserve_performance = true ): array {
		$saved = array();

		if ( $preserve_performance ) {
			$stored = get_option( self::OPTION, array() );
			$saved  = is_array( $stored ) ? $stored : array();
		}

		$sanitized = array();

		foreach ( self::defaults() as $key => $_default ) {
			if ( $preserve_performance && in_array( $key, self::PERFORMANCE_KEYS, true ) && ! array_key_exists( $key, $input ) ) {
				$sanitized[ $key ] = isset( $saved[ $key ] ) ? self::to_bool( $saved[ $key ] ) : false;
				continue;
			}

			$sanitized[ $key ] = self::to_bool( $input[ $key ] ?? false );
		}

		// Keep stored keys this plugin does not list: the old video toggles that Aegis Video imports
		// on first activation, and the settings of an extension that is switched off for now.
		$stored = get_option( self::OPTION, array() );
		foreach ( is_array( $stored ) ? $stored : array() as $key => $value ) {
			if ( ! array_key_exists( $key, $sanitized ) ) {
				$sanitized[ $key ] = self::to_bool( $value );
			}
		}

		return self::apply_pro_performance_gates( $sanitized );
	}

	/**
	 * Merge Performance-page toggles into the stored blocks option.
	 *
	 * @param array<string, mixed> $input Raw input.
	 */
	public static function save_performance( array $input ): void {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		foreach ( self::PERFORMANCE_KEYS as $key ) {
			$stored[ $key ] = self::to_bool( $input[ $key ] ?? false );
		}

		$stored = self::apply_pro_performance_gates( $stored );

		update_option( self::OPTION, $stored );
		self::flush_cache();
	}

	/**
	 * Reset only Performance-page keys to off.
	 */
	public static function reset_performance(): void {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		foreach ( self::PERFORMANCE_KEYS as $key ) {
			$stored[ $key ] = false;
		}

		update_option( self::OPTION, $stored );
		self::flush_cache();
	}

	/**
	 * Reset block feature toggles without clearing Performance-page keys.
	 */
	public static function reset_block_features(): void {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$kept   = array();

		foreach ( self::PERFORMANCE_KEYS as $key ) {
			$kept[ $key ] = isset( $stored[ $key ] ) ? self::to_bool( $stored[ $key ] ) : false;
		}

		$kept = self::apply_pro_performance_gates( $kept );

		update_option( self::OPTION, $kept );
		self::flush_cache();
	}

	/**
	 * Cast AJAX checkbox values. String "0" must be off.
	 *
	 * @param mixed $value Raw input.
	 */
	private static function to_bool( $value ): bool {
		return filter_var( $value, FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * Force Pro-only Performance keys off when Pro is inactive.
	 *
	 * @param array<string, bool> $settings Sanitized settings.
	 * @return array<string, bool>
	 */
	/**
	 * Whether Aegis Pro is available (constant or known class).
	 */
	private static function is_pro_active(): bool {
		return defined( 'AEGIS_PRO_VERSION' )
			|| class_exists( 'Aegis_Pro', false )
			|| class_exists( 'AegisPro\\Plugin', false );
	}

	/**
	 * Applies pro performance gates.
	 *
	 * @param array $settings Settings.
	 *
	 * @return array
	 */
	private static function apply_pro_performance_gates( array $settings ): array {
		if ( ! self::is_pro_active() ) {
			foreach ( self::PRO_KEYS as $pro_key ) {
				$settings[ $pro_key ] = false;
			}

			$settings['query_loop_performance'] = false;
		}

		return $settings;
	}
}
