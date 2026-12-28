<?php
/**
 * Slider Block - Server-side Render
 *
 * @package Aegis
 * @since   1.0.0
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'aegis_slider_apply_lazy_load' ) ) {
	/**
	 * Apply Splide lazy-load attributes to slider slide images.
	 *
	 * @param string $content       Inner slide markup.
	 * @param int    $preload_count Number of images to keep eager-loaded.
	 *
	 * @return string
	 */
	function aegis_slider_apply_lazy_load( string $content, int $preload_count = 1 ): string {
		$image_count = 0;
		$placeholder = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

		return (string) preg_replace_callback(
			'/<img([^>]*?)>/i',
			static function ( array $matches ) use ( &$image_count, $preload_count, $placeholder ): string {
				++$image_count;
				$attrs = $matches[1];

				if ( str_contains( $attrs, 'data-splide-lazy=' ) ) {
					return $matches[0];
				}

				if ( ! preg_match( '/\ssrc=(["\'])([^"\']+)\1/i', $attrs, $src_match ) ) {
					return $matches[0];
				}

				$src = $src_match[2];

				if ( $image_count <= $preload_count ) {
					if ( ! str_contains( $attrs, 'loading=' ) ) {
						$loading = $image_count === 1 ? 'loading="eager" fetchpriority="high"' : 'loading="eager"';
						return '<img' . $attrs . ' ' . $loading . '>';
					}

					return $matches[0];
				}

				$attrs = (string) preg_replace( '/\ssrc=(["\'])([^"\']+)\1/i', '', $attrs );

				return sprintf(
					'<img%s src="%s" data-splide-lazy="%s" loading="lazy">',
					$attrs,
					esc_attr( $placeholder ),
					esc_attr( $src )
				);
			},
			$content
		);
	}
}

// Extract attributes with defaults.
$type                 = $attributes['type'] ?? 'slider';
$per_page             = $attributes['perPage'] ?? 1;
$aegis_per_move       = $attributes['perMove'] ?? 1;
$aegis_autoplay       = $attributes['autoplay'] ?? false;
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

if ( ! $aegis_extra_on( 'slider_autoplay' ) ) {
	$aegis_autoplay = false;
}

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

$aegis_lightbox = false;
if ( $aegis_extra_on( 'slider_lightbox' ) ) {
	$aegis_lightbox = ! empty( $attributes['lightboxEnabled'] );
}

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

$aegis_lazy_load    = false;
$aegis_lazy_preload = 1;

if ( $aegis_extra_on( 'slider_lazy_load' ) ) {
	$aegis_lazy_load = ! array_key_exists( 'lazyLoadEnabled', $attributes ) || ! empty( $attributes['lazyLoadEnabled'] );

	if ( $aegis_lazy_load ) {
		$aegis_lazy_preload = max( 1, (int) ( $attributes['lazyLoadThreshold'] ?? 1 ) );
	}
}

if ( $aegis_lazy_load && $aegis_content !== '' ) {
	$aegis_content = aegis_slider_apply_lazy_load( $aegis_content, $aegis_lazy_preload );
}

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
		'data-lazy-load'       => $aegis_lazy_load ? 'true' : 'false',
		'data-lazy-preload'    => esc_attr( (string) $aegis_lazy_preload ),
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
