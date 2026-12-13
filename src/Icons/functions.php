<?php
/**
 * Icon template functions.
 *
 * @package Aegis\Plugin
 * @since   1.2.0
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An icon from the shared registry, as inline SVG.
 *
 * @since 1.2.0
 *
 * @param string                                            $name Icon name.
 * @param array{class?: string, size?: int, title?: string} $args Extra class, pixel size (20), and a title for a standalone icon.
 * @return string SVG, safe to print; empty for an unknown name.
 */
function aegis_icon( string $name, array $args = array() ): string {
	$args['class'] = trim( 'aegis-icon--' . sanitize_html_class( $name ) . ' ' . (string) ( $args['class'] ?? '' ) );

	return \Aegis\Plugin\Icons\Registry::svg( \Aegis\Plugin\Icons\Registry::get( $name ), $args );
}

/**
 * Print an icon.
 *
 * @since 1.2.0
 *
 * @param string                                            $name Icon name.
 * @param array{class?: string, size?: int, title?: string} $args See aegis_icon().
 * @return void
 */
function aegis_the_icon( string $name, array $args = array() ): void {
	echo aegis_icon( $name, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Passed through wp_kses().
}
