<?php
/**
 * Map Block - Server-side Render
 *
 * Renders the map block on the frontend. Google Maps uses a facade pattern
 * (static image → interactive map on click). OpenStreetMap uses a simple iframe embed.
 *
 * @package Aegis\Plugin
 * @since   1.0.0
 */

declare(strict_types=1);

use Aegis\Framework\ServiceProvider;
use Aegis\Plugin\Map\Settings;
use Aegis\Plugin\Map\Styles;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

$aegis_api_key = Settings::get_browser_api_key();
$aegis_map_id  = Settings::get_map_id();
$aegis_has_key = $aegis_api_key !== '' && \Aegis\Plugin\Integrations\Settings::is_integration_enabled( 'google_maps' );

$aegis_address           = $attributes['address'] ?? '';
$aegis_lat               = (float) ( $attributes['lat'] ?? 4.6495 );
$aegis_lng               = (float) ( $attributes['lng'] ?? -74.0627 );
$aegis_zoom              = (int) ( $attributes['zoom'] ?? 15 );
$aegis_height            = $attributes['height'] ?? '400px';
$aegis_map_type          = $attributes['mapType'] ?? 'roadmap';
$aegis_map_style         = $attributes['mapStyle'] ?? 'default';
$aegis_markers           = is_array( $attributes['markers'] ?? null ) ? $attributes['markers'] : array();
$aegis_show_zoom_control = $attributes['showZoomControl'] ?? true;
$aegis_show_map_type     = $attributes['showMapType'] ?? false;
$aegis_show_street_view  = $attributes['showStreetView'] ?? false;
$aegis_show_fullscreen   = $attributes['showFullscreen'] ?? false;
$aegis_scroll_wheel      = $attributes['scrollWheel'] ?? false;
$aegis_draggable         = $attributes['draggable'] ?? true;
$aegis_provider          = $attributes['provider'] ?? 'google';

if ( ! ServiceProvider::is_block_enabled( 'map_markers' ) ) {
	$aegis_markers = array();
}

if ( ! ServiceProvider::is_block_enabled( 'map_styles' ) ) {
	$aegis_map_style = 'default';
}

if ( ! ServiceProvider::is_block_enabled( 'map_controls' ) ) {
	$aegis_show_zoom_control = true;
	$aegis_show_map_type     = false;
	$aegis_show_street_view  = false;
	$aegis_show_fullscreen   = false;
	$aegis_scroll_wheel      = false;
	$aegis_draggable         = true;
}

$aegis_want_google  = ( 'google' === $aegis_provider );
$aegis_use_google   = $aegis_want_google && $aegis_has_key;
$aegis_explicit_osm = ( 'openstreetmap' === $aegis_provider );
$aegis_osm_fallback = ServiceProvider::is_block_enabled( 'map_osm_fallback' );
$aegis_use_osm      = $aegis_explicit_osm || ( $aegis_want_google && ! $aegis_has_key && $aegis_osm_fallback );

if ( empty( $aegis_markers ) ) {
	$aegis_markers = array(
		array(
			'lat'         => $aegis_lat,
			'lng'         => $aegis_lng,
			'title'       => $aegis_address,
			'description' => '',
		),
	);
}

$aegis_shared_attrs = array(
	'class' => 'aegis-map',
	'style' => '--aegis-map-height: ' . esc_attr( $aegis_height ) . ';',
);

if ( $aegis_use_google ) :

	$aegis_markers_json = wp_json_encode(
		array_map(
			static function ( $aegis_marker ) {
				return array(
					'lat'         => (float) ( $aegis_marker['lat'] ?? 0 ),
					'lng'         => (float) ( $aegis_marker['lng'] ?? 0 ),
					'title'       => sanitize_text_field( $aegis_marker['title'] ?? '' ),
					'description' => sanitize_text_field( $aegis_marker['description'] ?? '' ),
				);
			},
			$aegis_markers
		)
	);

	$aegis_google_attrs       = array_merge(
		$aegis_shared_attrs,
		array(
			'data-lat'              => esc_attr( (string) $aegis_lat ),
			'data-lng'              => esc_attr( (string) $aegis_lng ),
			'data-zoom'             => esc_attr( (string) $aegis_zoom ),
			'data-map-type'         => esc_attr( $aegis_map_type ),
			'data-map-style'        => esc_attr( $aegis_map_style ),
			'data-map-id'           => esc_attr( $aegis_map_id ),
			'data-provider'         => 'google',
			'data-zoom-control'     => $aegis_show_zoom_control ? 'true' : 'false',
			'data-map-type-control' => $aegis_show_map_type ? 'true' : 'false',
			'data-street-view'      => $aegis_show_street_view ? 'true' : 'false',
			'data-fullscreen'       => $aegis_show_fullscreen ? 'true' : 'false',
			'data-scroll-wheel'     => $aegis_scroll_wheel ? 'true' : 'false',
			'data-draggable'        => $aegis_draggable ? 'true' : 'false',
			'data-markers'          => esc_attr( $aegis_markers_json ? $aegis_markers_json : '[]' ),
		)
	);
	$aegis_wrapper_attributes = get_block_wrapper_attributes( $aegis_google_attrs );

	$aegis_static_params = array(
		'center'  => $aegis_lat . ',' . $aegis_lng,
		'zoom'    => $aegis_zoom,
		'size'    => '640x' . max( 200, intval( $aegis_height ) ),
		'maptype' => $aegis_map_type,
		'key'     => $aegis_api_key,
		'markers' => $aegis_lat . ',' . $aegis_lng,
	);

	$aegis_marker_params = array();
	foreach ( $aegis_markers as $aegis_marker ) {
		$aegis_marker_params[] = ( $aegis_marker['lat'] ?? 0 ) . ',' . ( $aegis_marker['lng'] ?? 0 );
	}

	if ( $aegis_marker_params ) {
		$aegis_static_params['markers'] = implode( '|', $aegis_marker_params );
	}

	$aegis_static_url = add_query_arg( $aegis_static_params, 'https://maps.googleapis.com/maps/api/staticmap' );
	$aegis_static_url = Styles::append_to_static_url( $aegis_static_url, Styles::rules_for_block( $attributes ) );

	$aegis_libraries = apply_filters( 'aegis_map_google_libraries', array(), $attributes );
	$aegis_libraries = array_values(
		array_unique(
			array_filter(
				array_map( 'sanitize_key', is_array( $aegis_libraries ) ? $aegis_libraries : array() )
			)
		)
	);

	// Advanced markers live in the marker library, which a filter must not be able to drop.
	if ( $aegis_map_id !== '' && ! in_array( 'marker', $aegis_libraries, true ) ) {
		$aegis_libraries[] = 'marker';
	}

	$aegis_api_query = array(
		'key' => $aegis_api_key,
	);

	if ( $aegis_libraries ) {
		$aegis_api_query['libraries'] = implode( ',', $aegis_libraries );
	}

	$aegis_api_src = add_query_arg(
		$aegis_api_query,
		'https://maps.googleapis.com/maps/api/js'
	);

	?>
<div <?php echo $aegis_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>

	<div class="aegis-map__facade">
		<img
			class="aegis-map__static"
			src="<?php echo esc_url( $aegis_static_url ); ?>"
			alt="<?php echo esc_attr( $aegis_address ? $aegis_address : __( 'Map preview', 'aegis-dash' ) ); ?>"
			loading="lazy"
			width="640"
			height="<?php echo esc_attr( (string) max( 200, intval( $aegis_height ) ) ); ?>"
		/>
		<button
			type="button"
			class="aegis-map__activate"
			aria-label="<?php esc_attr_e( 'Load interactive map', 'aegis-dash' ); ?>"
		>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="48" height="48" aria-hidden="true" focusable="false">
				<path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5S10.62 6.5 12 6.5s2.5 1.12 2.5 2.5S13.38 11.5 12 11.5z" fill="currentColor"/>
			</svg>
			<span><?php esc_html_e( 'Click to load map', 'aegis-dash' ); ?></span>
		</button>
	</div>

	<div class="aegis-map__canvas" hidden></div>

	<template class="aegis-map__api-src" data-src="<?php echo esc_url( $aegis_api_src ); ?>"></template>

</div>

	<?php
elseif ( $aegis_use_osm ) :

	$aegis_delta   = 0.01 / max( 1, $aegis_zoom / 10 );
	$aegis_bbox    = implode(
		'%2C',
		array(
			$aegis_lng - $aegis_delta,
			$aegis_lat - $aegis_delta,
			$aegis_lng + $aegis_delta,
			$aegis_lat + $aegis_delta,
		)
	);
	$aegis_osm_url = sprintf(
		'https://www.openstreetmap.org/export/embed.html?bbox=%s&layer=mapnik&marker=%s%%2C%s',
		$aegis_bbox,
		$aegis_lat,
		$aegis_lng
	);

	$aegis_osm_attrs          = array_merge(
		$aegis_shared_attrs,
		array(
			'data-provider' => 'openstreetmap',
		)
	);
	$aegis_wrapper_attributes = get_block_wrapper_attributes( $aegis_osm_attrs );
	?>
<div <?php echo $aegis_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<iframe
		class="aegis-map__embed"
		title="<?php echo esc_attr( $aegis_address ? $aegis_address : __( 'OpenStreetMap', 'aegis-dash' ) ); ?>"
		src="<?php echo esc_url( $aegis_osm_url ); ?>"
		style="width: 100%; height: <?php echo esc_attr( $aegis_height ); ?>; border: none; border-radius: var(--aegis-map-radius, 4px);"
		loading="lazy"
		referrerpolicy="no-referrer"
	></iframe>
</div>

	<?php
else :

	$aegis_shared_attrs['class'] .= ' aegis-map--unavailable';
	$aegis_wrapper_attributes     = get_block_wrapper_attributes( $aegis_shared_attrs );
	?>
<div <?php echo $aegis_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<p>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: link to Connectors → Google Maps */
					__( 'This map needs a Google Maps API key. Configure it in %s.', 'aegis-dash' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=aegis-connectors#maps' ) ) . '">' . esc_html__( 'Aegis → Connectors → Google Maps', 'aegis-dash' ) . '</a>'
				),
				array(
					'a' => array(
						'href' => true,
					),
				)
			);
			?>
		<?php else : ?>
			<?php esc_html_e( 'This map is unavailable because Google Maps is not configured.', 'aegis-dash' ); ?>
		<?php endif; ?>
	</p>
</div>

<?php endif; ?>
