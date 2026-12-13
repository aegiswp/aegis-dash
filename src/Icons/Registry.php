<?php
/**
 * The shared icon registry.
 *
 * @package Aegis\Plugin
 * @since   1.2.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Icons by name, and the SVG wrapper they are drawn in.
 *
 * @since 1.2.0
 */
final class Registry {

	/**
	 * Markup allowed in an icon. Attribute names are compared in lower case.
	 */
	private const ALLOWED = array(
		'svg'      => array(
			'class'           => true,
			'width'           => true,
			'height'          => true,
			'viewbox'         => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'aria-hidden'     => true,
			'focusable'       => true,
			'role'            => true,
		),
		'title'    => array(),
		'g'        => array(),
		'path'     => array( 'd' => true ),
		'circle'   => array(
			'cx' => true,
			'cy' => true,
			'r'  => true,
		),
		'rect'     => array(
			'x'      => true,
			'y'      => true,
			'width'  => true,
			'height' => true,
			'rx'     => true,
		),
		'line'     => array(
			'x1' => true,
			'y1' => true,
			'x2' => true,
			'y2' => true,
		),
		'polyline' => array( 'points' => true ),
		'polygon'  => array( 'points' => true ),
	);

	/**
	 * Path data by name, including what add-ons registered.
	 *
	 * @since 1.2.0
	 *
	 * @return array<string, string> Path data or inner SVG markup, keyed by icon name.
	 */
	public static function all(): array {
		/**
		 * Filters the icon set, so add-ons can register their own.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, string> $icons Path data, or inner SVG markup, on a 24px grid, keyed by name.
		 */
		return (array) apply_filters( 'aegis_icons_registry', self::library()['icons'] );
	}

	/**
	 * One icon's drawing. Dashicon names are accepted where one is drawn.
	 *
	 * @since 1.2.0
	 *
	 * @param string $name Icon name.
	 * @return string Path data or inner SVG markup; empty when unknown.
	 */
	public static function get( string $name ): string {
		$icons = self::all();

		return (string) ( $icons[ $name ] ?? $icons[ self::library()['aliases'][ $name ] ?? '' ] ?? '' );
	}

	/**
	 * Wrap a drawing in the house style.
	 *
	 * @since 1.2.0
	 *
	 * @param string                                            $drawing Path data or inner SVG markup.
	 * @param array{class?: string, size?: int, title?: string} $args    `title` names a standalone icon; without it the icon is decorative.
	 * @return string SVG, safe to print; empty when there is nothing to draw.
	 */
	public static function svg( string $drawing, array $args = array() ): string {
		if ( '' === $drawing ) {
			return '';
		}

		$size  = (int) ( $args['size'] ?? 20 );
		$title = (string) ( $args['title'] ?? '' );
		$inner = '<' === $drawing[0] ? $drawing : '<path d="' . esc_attr( $drawing ) . '"/>';

		$svg = sprintf(
			'<svg class="%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" %3$s focusable="false">%4$s%5$s</svg>',
			esc_attr( trim( 'aegis-icon ' . (string) ( $args['class'] ?? '' ) ) ),
			$size,
			'' === $title ? 'aria-hidden="true"' : 'role="img"',
			'' === $title ? '' : '<title>' . esc_html( $title ) . '</title>',
			$inner
		);

		return wp_kses( $svg, self::ALLOWED );
	}

	/**
	 * The built-in set.
	 *
	 * @return array{icons: array<string, string>, aliases: array<string, string>}
	 */
	private static function library(): array {
		static $library = null;

		if ( null === $library ) {
			$library = require __DIR__ . '/library.php';
		}

		return $library;
	}
}
