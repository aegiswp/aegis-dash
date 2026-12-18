<?php
/**
 * Code block editor preview.
 *
 * The editor shows an unselected Code block as the exact HTML the front end produces: the block is
 * rendered by the same PHP (the theme's Code renderer and highlighter) and styled by the same
 * stylesheets, so the editor and the front end cannot drift apart.
 *
 * @package Aegis\Plugin\Blocks
 * @since   1.1.1
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Blocks;

use WP_REST_Request;
use WP_REST_Response;
use function add_action;
use function current_user_can;
use function do_blocks;
use function get_template_directory;
use function get_template_directory_uri;
use function is_admin;
use function is_array;
use function is_readable;
use function is_scalar;
use function preg_match;
use function register_rest_route;
use function serialize_block_attributes;
use function wp_enqueue_style;
use function wp_kses_post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST route and editor styles for the Code block preview.
 */
final class CodePreview {

	/**
	 * Theme stylesheets (relative to the theme folder) that style a Code block on the front end.
	 *
	 * @var array<string, string>
	 */
	private const STYLES = array(
		'aegis-code-preview-pre'  => 'vendor/aegis/framework/public/css/elements/pre.css',
		'aegis-code-preview-code' => 'vendor/aegis/framework/public/css/core-blocks/code.css',
		'aegis-code-preview-copy' => 'vendor/aegis/framework/public/css/block-extensions/copy-to-clipboard.css',
	);

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( self::class, 'register_route' ) );
		add_action( 'enqueue_block_assets', array( self::class, 'enqueue_styles' ) );
	}

	/**
	 * Load the front end's Code block stylesheets in the editor (admin only).
	 *
	 * @return void
	 */
	public static function enqueue_styles(): void {
		if ( ! is_admin() ) {
			return;
		}

		foreach ( self::STYLES as $handle => $relative ) {
			$file = get_template_directory() . '/' . $relative;

			if ( is_readable( $file ) ) {
				wp_enqueue_style( $handle, get_template_directory_uri() . '/' . $relative, array(), (string) filemtime( $file ) );
			}
		}
	}

	/**
	 * Register POST /aegis-dash/v1/code-preview.
	 *
	 * @return void
	 */
	public static function register_route(): void {
		register_rest_route(
			'aegis-dash/v1',
			'/code-preview',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'render' ),
				'permission_callback' => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'attributes' => array(
						'type'    => 'object',
						'default' => array(),
					),
					'content'    => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'wp_kses_post',
					),
				),
			)
		);
	}

	/**
	 * Render a Code block exactly as the front end would.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function render( WP_REST_Request $request ): WP_REST_Response {
		$attributes = $request->get_param( 'attributes' );
		$attributes = is_array( $attributes ) ? self::clean( $attributes ) : array();
		$content    = (string) $request->get_param( 'content' );

		$markup = '<!-- wp:code ' . ( $attributes === array() ? '' : serialize_block_attributes( $attributes ) . ' ' ) . "-->\n"
			. '<pre class="wp-block-code"><code>' . $content . "</code></pre>\n<!-- /wp:code -->";

		return new WP_REST_Response( array( 'html' => do_blocks( $markup ) ) );
	}

	/**
	 * Keep only plain values under plain names, so nothing but block attributes reaches the renderer.
	 *
	 * @param array<mixed> $attributes Raw attributes.
	 * @param int          $depth      Nesting depth.
	 * @return array<string, mixed>
	 */
	private static function clean( array $attributes, int $depth = 0 ): array {
		$clean = array();

		foreach ( $attributes as $key => $value ) {
			if ( ! is_string( $key ) || ! preg_match( '/^[A-Za-z][A-Za-z0-9_-]{0,63}$/', $key ) || $key === 'content' ) {
				continue;
			}

			if ( is_scalar( $value ) ) {
				$clean[ $key ] = $value;
			} elseif ( is_array( $value ) && $depth < 4 ) {
				$clean[ $key ] = self::clean( $value, $depth + 1 );
			}
		}

		return $clean;
	}
}
