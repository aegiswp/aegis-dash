<?php
/**
 * Registers the Aegis block set from block.json metadata.
 *
 * Countdown, Related Posts, Slider, Slide, Toggle and Toggle Content used to be
 * registered by the Aegis theme. Block names, markup, classes and script handles
 * are unchanged, so existing content keeps working. The theme registers a block
 * only when it is not registered yet, so both can be active while sites update.
 *
 * Map and Modal are not handled here; they register themselves.
 *
 * @package Aegis\Plugin\Blocks
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Blocks;

use Aegis\Plugin\Settings\Repository;
use WP_Block;
use WP_Block_Type;
use WP_Block_Type_Registry;
use function add_action;
use function add_filter;
use function filemtime;
use function in_array;
use function is_array;
use function is_readable;
use function is_string;
use function plugin_dir_path;
use function plugins_url;
use function register_block_type;
use function str_starts_with;
use function wp_add_inline_script;
use function wp_enqueue_script;
use function wp_json_encode;
use function wp_json_file_decode;
use function wp_register_script;
use function wp_register_style;
use function wp_script_is;
use function wp_set_script_translations;
use function wp_scripts;
use function wp_style_is;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the block directories that are built from TypeScript sources.
 */
final class ThemeBlocksRegistrar {

	/**
	 * Block directories (under src/Blocks) this class registers.
	 *
	 * @var array<int, string>
	 */
	public const BLOCKS = array(
		'countdown',
		'related-posts',
		'slide',
		'slider',
		'toggle',
		'toggle-content',
	);

	/**
	 * Version of the bundled Splide files (cache busting).
	 */
	private const SPLIDE_VERSION = '20260709070300';

	/**
	 * Whether hooks are already added.
	 *
	 * @var bool
	 */
	private static bool $booted = false;

	/**
	 * Add hooks. Safe to call more than once.
	 *
	 * Splide registers at init 8 and blocks at init 9, before Pro enhancements at 10.
	 *
	 * @return void
	 */
	public static function init(): void {
		if ( self::$booted ) {
			return;
		}

		self::$booted = true;

		add_action( 'init', array( self::class, 'register_splide_assets' ), 8 );
		add_action( 'init', array( self::class, 'register' ), 9 );
		add_action( 'init', array( self::class, 'bind_slider_view_dependencies' ), 20 );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'flag_type_templates' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'localize_related_posts_features' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'localize_slider_features' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'localize_countdown_features' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'localize_toggle_features' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'enqueue_related_posts_query_variation' ), 20 );
		add_filter( 'render_block_context', array( self::class, 'provide_toggle_content_context' ), 10, 3 );
	}

	/**
	 * Unregister the legacy Query Loop Related Posts variation so only
	 * `aegis/related-posts` appears in the inserter.
	 *
	 * @return void
	 */
	public static function enqueue_related_posts_query_variation(): void {
		$file = plugin_dir_path( \Aegis\Plugin\FILE ) . 'assets/editor/related-posts-query-variation.js';

		if ( ! is_readable( $file ) ) {
			return;
		}

		$handle = 'aegis-related-posts-query-variation';
		$deps   = array( 'wp-blocks' );
		$parent = 'aegis-editor';

		// Load after the framework editor script that registers the variation.
		if ( wp_script_is( $parent, 'registered' ) || wp_script_is( $parent, 'enqueued' ) ) {
			$deps[] = $parent;
		}

		wp_enqueue_script(
			$handle,
			plugins_url( 'assets/editor/related-posts-query-variation.js', \Aegis\Plugin\FILE ),
			$deps,
			(string) filemtime( $file ),
			true
		);
	}

	/**
	 * Register Splide so slider viewScript handles resolve and CSS loads.
	 *
	 * Each handle is registered once, so the theme's copy is skipped when this
	 * runs first.
	 *
	 * @return void
	 */
	public static function register_splide_assets(): void {
		$base = 'assets/lib/splide/';

		if ( ! wp_script_is( 'splide', 'registered' ) ) {
			wp_register_script(
				'splide',
				plugins_url( $base . 'splide.js', \Aegis\Plugin\FILE ),
				array(),
				self::SPLIDE_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		if ( ! wp_script_is( 'splide-autoscroll', 'registered' ) ) {
			wp_register_script(
				'splide-autoscroll',
				plugins_url( $base . 'splide-autoscroll.js', \Aegis\Plugin\FILE ),
				array( 'splide' ),
				self::SPLIDE_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		if ( ! wp_style_is( 'splide', 'registered' ) ) {
			wp_register_style(
				'splide',
				plugins_url( $base . 'splide.css', \Aegis\Plugin\FILE ),
				array(),
				self::SPLIDE_VERSION
			);
		}
	}

	/**
	 * Ensure the slider view script waits for Splide.
	 *
	 * @return void
	 */
	public static function bind_slider_view_dependencies(): void {
		$block = WP_Block_Type_Registry::get_instance()->get_registered( 'aegis/slider' );

		if ( ! $block instanceof WP_Block_Type ) {
			return;
		}

		$scripts = wp_scripts();

		foreach ( $block->view_script_handles ?? array() as $handle ) {
			if ( ! is_string( $handle ) || 'splide' === $handle || 'splide-autoscroll' === $handle ) {
				continue;
			}

			if ( ! isset( $scripts->registered[ $handle ] ) ) {
				continue;
			}

			if ( ! in_array( 'splide', $scripts->registered[ $handle ]->deps, true ) ) {
				$scripts->registered[ $handle ]->deps[] = 'splide';
			}
		}
	}

	/**
	 * Register block types from their block.json files.
	 *
	 * The metadata collection for src/Blocks is registered by {@see Registrar}.
	 *
	 * @return void
	 */
	public static function register(): void {
		$blocks_dir = plugin_dir_path( \Aegis\Plugin\FILE ) . 'src/Blocks';
		$registry   = WP_Block_Type_Registry::get_instance();

		foreach ( self::BLOCKS as $dir_name ) {
			$block_dir  = $blocks_dir . '/' . $dir_name;
			$block_json = $block_dir . '/block.json';

			if ( ! is_readable( $block_json ) ) {
				continue;
			}

			if ( ! Repository::is_block_enabled( self::parent_block_key( $dir_name ) ) ) {
				continue;
			}

			$metadata = wp_json_file_decode( $block_json, array( 'associative' => true ) );

			if ( ! is_array( $metadata ) || empty( $metadata['name'] ) ) {
				continue;
			}

			$name = (string) $metadata['name'];

			if ( ! str_starts_with( $name, 'aegis/' ) ) {
				continue;
			}

			// The theme (older releases) may already have registered this block.
			if ( $registry->is_registered( $name ) ) {
				continue;
			}

			$block_type = register_block_type( $block_dir );

			// WordPress sets the text domain from block.json, but without a folder. Passing the
			// plugin's languages folder lets the editor load translations shipped with the plugin.
			if ( $block_type instanceof \WP_Block_Type ) {
				foreach ( (array) $block_type->editor_script_handles as $handle ) {
					wp_set_script_translations( (string) $handle, 'aegis-dash', plugin_dir_path( \Aegis\Plugin\FILE ) . 'languages' );
				}
			}
		}
	}

	/**
	 * Map block directory names to parent block setting keys.
	 *
	 * @param string $dir_name Block directory basename.
	 *
	 * @return string
	 */
	private static function parent_block_key( string $dir_name ): string {
		return match ( $dir_name ) {
			'slide'          => 'slider',
			'toggle-content' => 'toggle',
			'related-posts'  => 'related_posts',
			default          => $dir_name,
		};
	}

	/**
	 * Pass Related Posts extras to the block editor inspector.
	 *
	 * @return void
	 */
	public static function localize_related_posts_features(): void {
		self::localize_features_json(
			'aegis/related-posts',
			'aegisRelatedPostsFeatures',
			array(
				'taxonomySource' => Repository::is_block_enabled( 'related_posts_taxonomy_source' ),
				'orderBy'        => Repository::is_block_enabled( 'related_posts_orderby' ),
				'fallback'       => Repository::is_block_enabled( 'related_posts_fallback' ),
				'styleVariants'  => Repository::is_block_enabled( 'related_posts_style_variants' ),
				'excerptLength'  => Repository::is_block_enabled( 'related_posts_excerpt_length' ),
				'imageRatio'     => Repository::is_block_enabled( 'related_posts_image_ratio' ),
			)
		);
	}

	/**
	 * Tell the block scripts that WordPress reads templates from the block type.
	 *
	 * Without the flag they keep passing the `template` prop, which is deprecated in 7.2.
	 *
	 * @since 1.2.0
	 *
	 * @return void
	 */
	public static function flag_type_templates(): void {
		if ( is_wp_version_compatible( '7.2' ) ) {
			wp_add_inline_script( 'wp-blocks', 'window.aegisTypeTemplates = true;' );
		}
	}

	/**
	 * Pass Slider extras to the block editor inspector.
	 *
	 * @return void
	 */
	public static function localize_slider_features(): void {
		self::localize_features_json(
			'aegis/slider',
			'aegisSliderFeatures',
			array(
				'slide'      => Repository::is_block_enabled( 'slider_slide' ),
				'fade'       => Repository::is_block_enabled( 'slider_fade' ),
				'navigation' => Repository::is_block_enabled( 'slider_navigation' ),
				'pagination' => Repository::is_block_enabled( 'slider_pagination' ),
				'loop'       => Repository::is_block_enabled( 'slider_loop' ),
				'keyboard'   => Repository::is_block_enabled( 'slider_keyboard' ),
				'responsive' => Repository::is_block_enabled( 'slider_responsive' ),
				'autoplay'   => Repository::is_block_enabled( 'slider_autoplay' ),
			)
		);
	}

	/**
	 * Pass Countdown extras to the block editor inspector.
	 *
	 * @return void
	 */
	public static function localize_countdown_features(): void {
		self::localize_features_json(
			'aegis/countdown',
			'aegisCountdownFeatures',
			array(
				'segments'      => Repository::is_block_enabled( 'countdown_segments' ),
				'labels'        => Repository::is_block_enabled( 'countdown_labels' ),
				'separator'     => Repository::is_block_enabled( 'countdown_separator' ),
				'layout'        => Repository::is_block_enabled( 'countdown_layout' ),
				'expiryMessage' => Repository::is_block_enabled( 'countdown_expiry_message' ),
				'timezone'      => Repository::is_block_enabled( 'countdown_timezone' ),
				'schema'        => Repository::is_block_enabled( 'countdown_schema' ),
			)
		);
	}

	/**
	 * Pass Toggle extras to the block editor inspector.
	 *
	 * @return void
	 */
	public static function localize_toggle_features(): void {
		$features = array(
			'pill'       => Repository::is_block_enabled( 'toggle_pill' ),
			'switch'     => Repository::is_block_enabled( 'toggle_switch' ),
			'buttons'    => Repository::is_block_enabled( 'toggle_buttons' ),
			'position'   => Repository::is_block_enabled( 'toggle_position' ),
			'labels'     => Repository::is_block_enabled( 'toggle_labels' ),
			'animations' => Repository::is_block_enabled( 'toggle_animations' ),
			'nested'     => Repository::is_block_enabled( 'toggle_nested' ),
		);

		self::localize_features_json( 'aegis/toggle', 'aegisToggleFeatures', $features );
		self::localize_features_json( 'aegis/toggle-content', 'aegisToggleFeatures', $features );
	}

	/**
	 * Pass the parent switcher DOM id into Toggle Content for ARIA wiring.
	 *
	 * @param array<string, mixed> $context      Block context.
	 * @param array<string, mixed> $parsed_block Parsed block.
	 * @param WP_Block|null        $parent_block Parent block instance.
	 *
	 * @return array<string, mixed>
	 */
	public static function provide_toggle_content_context( array $context, array $parsed_block, $parent_block ): array {
		if ( ( $parsed_block['blockName'] ?? '' ) !== 'aegis/toggle-content' ) {
			return $context;
		}

		if ( ! $parent_block instanceof WP_Block || 'aegis/toggle' !== $parent_block->name ) {
			return $context;
		}

		$parent_attrs                 = is_array( $parent_block->attributes ) ? $parent_block->attributes : array();
		$context['aegis/toggleDomId'] = ToggleId::from_block( $parent_block, $parent_attrs );

		return $context;
	}

	/**
	 * Inline feature flags as real JSON booleans on a block editor script.
	 *
	 * @param string              $block_name Registered block name.
	 * @param string              $js_var     window.* variable name.
	 * @param array<string, bool> $features   Feature map.
	 *
	 * @return void
	 */
	private static function localize_features_json( string $block_name, string $js_var, array $features ): void {
		$block = WP_Block_Type_Registry::get_instance()->get_registered( $block_name );

		if ( ! $block instanceof WP_Block_Type ) {
			return;
		}

		$handles = $block->editor_script_handles ?? array();

		if ( array() === $handles && is_string( $block->editor_script ) && '' !== $block->editor_script ) {
			$handles = array( $block->editor_script );
		}

		$json = wp_json_encode( $features );

		if ( ! is_string( $json ) ) {
			return;
		}

		foreach ( $handles as $handle ) {
			if ( ! is_string( $handle ) || ! wp_script_is( $handle, 'registered' ) ) {
				continue;
			}

			wp_add_inline_script(
				$handle,
				'window.' . $js_var . ' = ' . $json . ';',
				'before'
			);
			return;
		}
	}
}
