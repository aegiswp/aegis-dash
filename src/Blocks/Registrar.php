<?php
/**
 * Registers plugin-owned block metadata collections.
 *
 * Map and Modal blocks are registered by Map\Block and Modal\Block.
 * Countdown, Slider, Slide, Toggle, Toggle Content and Related Posts are registered by
 * ThemeBlocksRegistrar (they were theme blocks before plugin 1.1.0).
 *
 * @package Aegis\Plugin\Blocks
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Blocks;

use function add_action;
use function defined;
use function function_exists;
use function is_admin;
use function is_readable;
use function plugin_dir_path;
use function plugins_url;
use function wp_add_inline_script;
use function wp_json_encode;
use function wp_enqueue_script;
use function wp_enqueue_style;
use function wp_set_script_translations;
use function wp_register_block_metadata_collection;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers plugin block metadata for map and modal only.
 */
final class Registrar {

	/**
	 * Boot block metadata registration on init (priority 9, before Pro enhancements at 10).
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ), 9 );
		CodePreview::init();
		\add_filter( 'aegis_code_block_default', array( Settings::class, 'code_block_default' ), 10, 2 );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'enqueue_code_block_controls' ) );
		add_action( 'enqueue_block_assets', array( self::class, 'enqueue_code_block_editor_style' ) );
		\add_filter( 'aegis_code_block_pro_available', array( self::class, 'code_block_pro_available' ) );
	}

	/**
	 * Load the Code block's per-block editor controls (line numbers).
	 *
	 * @return void
	 */
	public static function enqueue_code_block_controls(): void {
		$file = plugin_dir_path( \Aegis\Plugin\FILE ) . 'assets/editor/code-block-controls.js';

		if ( ! is_readable( $file ) ) {
			return;
		}

		wp_enqueue_script(
			'aegis-code-block-controls',
			plugins_url( 'assets/editor/code-block-controls.js', \Aegis\Plugin\FILE ),
			array( 'wp-hooks', 'wp-compose', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
			(string) filemtime( $file ),
			true
		);
		wp_set_script_translations( 'aegis-code-block-controls', 'aegis-dash' );
		wp_add_inline_script(
			'aegis-code-block-controls',
			'window.aegisCodeBlock = ' . wp_json_encode(
				array(
					'pro'         => self::code_block_pro_available(),
					'defaults'    => array(
						'copyToClipboard' => Settings::is_enabled( 'code_copy_button' ),
						'showLineNumbers' => Settings::is_enabled( 'code_line_numbers' ),
						'wrapLines'       => Settings::is_enabled( 'code_wrap_lines' ),
						'syntaxHighlight' => Settings::is_enabled( 'code_syntax_highlight' ),
						'languageLabel'   => Settings::is_enabled( 'code_language_label' ),
						'collapseLong'    => Settings::is_enabled( 'code_collapse' ),
						'downloadButton'  => Settings::is_enabled( 'code_download' ),
					),
					'highlighter' => class_exists( '\Aegis\Framework\BlockSettings\CodeHighlighter' ) ? \Aegis\Framework\BlockSettings\CodeHighlighter::export() : array(),
					'languages'   => class_exists( '\Aegis\Framework\BlockSettings\CodeHighlighter' ) ? \Aegis\Framework\BlockSettings\CodeHighlighter::languages() : array(),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Editor preview styles for the Code block. Hooked to `enqueue_block_assets` so the styles
	 * reach the iframed editor canvas; the admin check keeps them off the front end.
	 *
	 * @return void
	 */
	public static function enqueue_code_block_editor_style(): void {
		$file = plugin_dir_path( \Aegis\Plugin\FILE ) . 'assets/editor/code-block-editor.css';

		if ( ! is_admin() || ! is_readable( $file ) ) {
			return;
		}

		wp_enqueue_style(
			'aegis-code-block-editor',
			plugins_url( 'assets/editor/code-block-editor.css', \Aegis\Plugin\FILE ),
			array(),
			(string) filemtime( $file )
		);
	}

	/**
	 * Whether the Code block's Pro options may be set per block (Aegis Pro is licensed and active).
	 *
	 * @param bool $available Incoming value.
	 * @return bool
	 */
	public static function code_block_pro_available( $available = false ): bool {
		return (bool) $available || defined( 'AEGIS_PRO_VERSION' );
	}

	/**
	 * Register metadata collection for plugin-owned block directories.
	 */
	public static function register(): void {
		if ( ! function_exists( 'wp_register_block_metadata_collection' ) ) {
			return;
		}

		$blocks_dir = plugin_dir_path( \Aegis\Plugin\FILE ) . 'src/Blocks';
		$manifest   = $blocks_dir . '/blocks-manifest.php';

		if ( is_readable( $manifest ) ) {
			wp_register_block_metadata_collection( $blocks_dir, $manifest );
		}
	}
}
