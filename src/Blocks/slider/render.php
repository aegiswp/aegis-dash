<?php
/**
 * Slider Block - Server-side Render
 *
 * @package Aegis
 * @since   1.0.0
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

// Extract attributes with defaults.
$type                 = $attributes['type'] ?? 'slider';
$per_page             = $attributes['perPage'] ?? 1;
$aegis_per_move       = $attributes['perMove'] ?? 1;
$aegis_pause_on_hover = $attributes['pauseOnHover'] ?? true;
$aegis_loop           = $attributes['loop'] ?? false;
$aegis_drag           = $attributes['drag'] ?? true;
$aegis_show_arrows    = $attributes['showArrows'] ?? true;
$aegis_show_dots      = $attributes['showDots'] ?? true;
$aegis_speed          = $attributes['speed'] ?? 400;
$aegis_interval       = $attributes['interval'] ?? 5000;
$aegis_direction      = $attributes['direction'] ?? 'ltr';
$aegis_height         = $attributes['height'] ?? '';
$aegis_breakpoints    = $attributes['breakpoints'] ?? true;
$aegis_content        = $content;

$aegis_gap_raw = $attributes['style']['spacing']['blockGap'] ?? '0';
$aegis_gap     = is_array( $aegis_gap_raw ) ? ( $aegis_gap_raw['left'] ?? $aegis_gap_raw['horizontal'] ?? '0' ) : $aegis_gap_raw;
$aegis_gap     = is_string( $aegis_gap ) ? $aegis_gap : '0';

// Splide needs a real CSS length. Convert WP preset tokens
// (`var:preset|spacing|md`) to `var(--wp--preset--spacing--md)`.
if ( $aegis_gap !== '' && $aegis_gap !== '0' && class_exists( '\Aegis\DOM\CSS' ) ) {
	$aegis_resolved = \Aegis\DOM\CSS::format_custom_property( $aegis_gap );
	$aegis_gap      = is_string( $aegis_resolved ) && $aegis_resolved !== '' ? $aegis_resolved : $aegis_gap;
}

$aegis_extra_on = static function ( string $key ): bool {
	if ( class_exists( '\Aegis\Framework\ServiceProvider' ) ) {
		return \Aegis\Framework\ServiceProvider::is_block_enabled( $key );
	}

	return true;
};

if ( ! $aegis_extra_on( 'slider_navigation' ) ) {
	$aegis_show_arrows = false;
}

if ( ! $aegis_extra_on( 'slider_pagination' ) ) {
	$aegis_show_dots = false;
}

if ( ! $aegis_extra_on( 'slider_loop' ) ) {
	$aegis_loop = false;
}

/**
 * Filters whether a slider may autoplay. Aegis Pro turns it on.
 *
 * @since 1.2.0
 *
 * @param bool                 $on         Whether autoplay is allowed.
 * @param array<string, mixed> $attributes Block attributes.
 */
$aegis_autoplay = (bool) apply_filters( 'aegis_slider_autoplay', false, $attributes );

if ( ! $aegis_extra_on( 'slider_responsive' ) ) {
	$aegis_breakpoints = false;
}

if ( $type === 'fade' && ! $aegis_extra_on( 'slider_fade' ) ) {
	$type = 'slider';
}

if ( $type === 'fade' ) {
	$per_page = 1;
}

$aegis_keyboard = $aegis_extra_on( 'slider_keyboard' ) && ( $attributes['keyboard'] ?? true );

/**
 * Filters whether the slider lightbox is on. Aegis Pro turns it on.
 *
 * @since 1.2.0
 *
 * @param bool                 $on         Whether the lightbox is on.
 * @param array<string, mixed> $attributes Block attributes.
 */
$aegis_lightbox = (bool) apply_filters( 'aegis_slider_lightbox', false, $attributes );

// Keep slide images non-interactive unless slider lightbox is explicitly on.
if ( ! $aegis_lightbox && $aegis_content !== '' ) {
	$aegis_content = (string) preg_replace(
		'/\sdata-wp-interactive="core\/image"/',
		'',
		$aegis_content
	);
	$aegis_content = (string) preg_replace(
		'/\sdata-wp-context="\{[^"]*\}"/',
		'',
		$aegis_content
	);
	$aegis_content = (string) preg_replace(
		'/\sclass="([^"]*)\bwp-lightbox-container\b([^"]*)"/',
		' class="$1$2"',
		$aegis_content
	);
	$aegis_content = (string) preg_replace(
		'/\sclass="([^"]*)\baegis-lightbox\b([^"]*)"/',
		' class="$1$2"',
		$aegis_content
	);
	$aegis_content = (string) preg_replace(
		'/<button\b[^>]*class="[^"]*(?:lightbox-trigger|aegis-lightbox-trigger)[^"]*"[^>]*>.*?<\/button>/is',
		'',
		$aegis_content
	);
}

/**
 * Filters the slide markup before it is printed. Aegis Pro uses it for lazy loading.
 *
 * @since 1.2.0
 *
 * @param string               $content    Inner slide markup.
 * @param array<string, mixed> $attributes Block attributes.
 */
$aegis_content = (string) apply_filters( 'aegis_slider_content', $aegis_content, $attributes );

// Build wrapper attributes using get_block_wrapper_attributes() to
// honour block supports (spacing) and handle className / anchor / align.
$aegis_wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class'                => 'splide',
		'data-type'            => esc_attr( $type ),
		'data-per-page'        => esc_attr( (string) $per_page ),
		'data-per-move'        => esc_attr( (string) $aegis_per_move ),
		'data-autoplay'        => $aegis_autoplay ? 'true' : 'false',
		'data-pause-on-hover'  => $aegis_pause_on_hover ? 'true' : 'false',
		/* translators: 1: current slide number, 2: total slides. */
		'data-i18n-slide'      => esc_attr__( 'Slide %1$d of %2$d', 'aegis-dash' ),
		'data-loop'            => $aegis_loop ? 'true' : 'false',
		'data-drag'            => $aegis_drag ? 'true' : 'false',
		'data-show-arrows'     => $aegis_show_arrows ? 'true' : 'false',
		'data-show-dots'       => $aegis_show_dots ? 'true' : 'false',
		'data-speed'           => esc_attr( (string) $aegis_speed ),
		'data-interval'        => esc_attr( (string) $aegis_interval ),
		'data-direction'       => esc_attr( $aegis_direction ),
		'data-height'          => esc_attr( $aegis_height ),
		'data-breakpoints'     => $aegis_breakpoints ? 'true' : 'false',
		'data-keyboard'        => $aegis_keyboard ? 'true' : 'false',
		'data-gap'             => esc_attr( $aegis_gap ),
		'data-lightbox'        => $aegis_lightbox ? 'true' : 'false',
		'role'                 => 'region',
		'aria-roledescription' => esc_attr__( 'carousel', 'aegis-dash' ),
		'aria-label'           => esc_attr( ! empty( $attributes['anchor'] ) ? $attributes['anchor'] : __( 'Slider', 'aegis-dash' ) ),
	)
);

?>
<div <?php echo $aegis_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<div class="splide__track">
		<div class="splide__list">
			<?php echo $aegis_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</div>
	<div class="splide__sr" aria-live="polite" aria-atomic="true"></div>
</div>
