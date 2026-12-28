<?php
/**
 * Countdown Block - Server-side Render
 *
 * @package Aegis
 * @since   1.0.0
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$aegis_feature_on = static function ( string $key ): bool {
	if ( class_exists( '\Aegis\Framework\ServiceProvider' ) ) {
		return \Aegis\Framework\ServiceProvider::is_block_enabled( $key );
	}

	return true;
};

$aegis_datetime       = $attributes['datetime'] ?? '';
$aegis_show_days      = $attributes['showDays'] ?? true;
$aegis_show_hours     = $attributes['showHours'] ?? true;
$aegis_show_minutes   = $attributes['showMinutes'] ?? true;
$aegis_show_seconds   = $attributes['showSeconds'] ?? true;
$aegis_labels         = $attributes['labels'] ?? array(
	'days'    => 'Days',
	'hours'   => 'Hours',
	'minutes' => 'Minutes',
	'seconds' => 'Seconds',
);
$aegis_separator      = $attributes['separator'] ?? 'colon';
$aegis_layout         = $attributes['layout'] ?? 'inline';
$aegis_expiry_message = $attributes['expiryMessage'] ?? '';
$aegis_timezone       = $attributes['timezone'] ?? 'utc';

if ( ! $aegis_feature_on( 'countdown_segments' ) ) {
	$aegis_show_days    = true;
	$aegis_show_hours   = true;
	$aegis_show_minutes = true;
	$aegis_show_seconds = true;
}

if ( ! $aegis_feature_on( 'countdown_labels' ) ) {
	$aegis_labels = array(
		'days'    => 'Days',
		'hours'   => 'Hours',
		'minutes' => 'Minutes',
		'seconds' => 'Seconds',
	);
}

if ( ! $aegis_feature_on( 'countdown_separator' ) ) {
	$aegis_separator = 'colon';
}

if ( ! $aegis_feature_on( 'countdown_layout' ) ) {
	$aegis_layout = 'inline';
}

if ( ! $aegis_feature_on( 'countdown_expiry_message' ) ) {
	$aegis_expiry_message = '';
}

if ( ! $aegis_feature_on( 'countdown_timezone' ) ) {
	$aegis_timezone = 'utc';
}

$aegis_separator_chars = array(
	'colon' => ':',
	'dot'   => '·',
	'dash'  => '—',
	'none'  => '',
);
$aegis_sep_char        = $aegis_separator_chars[ $aegis_separator ] ?? '';

$aegis_wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class'               => 'aegis-countdown aegis-countdown--' . esc_attr( $aegis_layout ),
		'data-datetime'       => esc_attr( $aegis_datetime ),
		'data-show-days'      => $aegis_show_days ? 'true' : 'false',
		'data-show-hours'     => $aegis_show_hours ? 'true' : 'false',
		'data-show-minutes'   => $aegis_show_minutes ? 'true' : 'false',
		'data-show-seconds'   => $aegis_show_seconds ? 'true' : 'false',
		'data-separator'      => esc_attr( $aegis_separator ),
		'data-layout'         => esc_attr( $aegis_layout ),
		'data-expiry-message' => esc_attr( $aegis_expiry_message ),
		'data-timezone'       => esc_attr( $aegis_timezone ),
		'data-label-days'     => esc_attr( $aegis_labels['days'] ?? 'Days' ),
		'data-label-hours'    => esc_attr( $aegis_labels['hours'] ?? 'Hours' ),
		'data-label-minutes'  => esc_attr( $aegis_labels['minutes'] ?? 'Minutes' ),
		'data-label-seconds'  => esc_attr( $aegis_labels['seconds'] ?? 'Seconds' ),
		'role'                => 'timer',
		'aria-label'          => esc_attr__( 'Countdown timer', 'aegis-dash' ),
		'aria-atomic'         => 'true',
	)
);

$aegis_segments = array();
if ( $aegis_show_days ) {
	$aegis_segments[] = array(
		'unit'  => 'days',
		'label' => $aegis_labels['days'] ?? 'Days',
	);
}
if ( $aegis_show_hours ) {
	$aegis_segments[] = array(
		'unit'  => 'hours',
		'label' => $aegis_labels['hours'] ?? 'Hours',
	);
}
if ( $aegis_show_minutes ) {
	$aegis_segments[] = array(
		'unit'  => 'minutes',
		'label' => $aegis_labels['minutes'] ?? 'Minutes',
	);
}
if ( $aegis_show_seconds ) {
	$aegis_segments[] = array(
		'unit'  => 'seconds',
		'label' => $aegis_labels['seconds'] ?? 'Seconds',
	);
}

$aegis_formatted_date = '';
if ( $aegis_datetime ) {
	$aegis_timestamp = strtotime( $aegis_datetime );
	if ( $aegis_timestamp ) {
		$aegis_formatted_date = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $aegis_timestamp );
	}
}

?>
<div <?php echo $aegis_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<div class="aegis-countdown__segments">
		<?php foreach ( $aegis_segments as $aegis_index => $aegis_segment ) : ?>
			<?php if ( $aegis_index > 0 && $aegis_sep_char !== '' ) : ?>
				<span class="aegis-countdown__separator" aria-hidden="true"><?php echo esc_html( $aegis_sep_char ); ?></span>
			<?php endif; ?>
			<div class="aegis-countdown__segment" data-unit="<?php echo esc_attr( $aegis_segment['unit'] ); ?>">
				<span class="aegis-countdown__digits" aria-hidden="true">00</span>
				<span class="aegis-countdown__label"><?php echo esc_html( $aegis_segment['label'] ); ?></span>
			</div>
		<?php endforeach; ?>
	</div>

	<?php if ( $aegis_expiry_message ) : ?>
		<div class="aegis-countdown__expired" hidden>
			<p><?php echo esc_html( $aegis_expiry_message ); ?></p>
		</div>
	<?php endif; ?>

	<div class="aegis-countdown__sr screen-reader-text" aria-live="polite" aria-atomic="true"></div>

	<noscript>
		<?php if ( $aegis_formatted_date ) : ?>
			<p><?php echo esc_html( $aegis_formatted_date ); ?></p>
		<?php endif; ?>
	</noscript>
</div>
<?php
$aegis_schema_enabled = ! empty( $attributes['schemaEnabled'] );
$aegis_event_name     = sanitize_text_field( (string) ( $attributes['schemaEventName'] ?? '' ) );

if (
	$aegis_schema_enabled
	&& $aegis_event_name !== ''
	&& $aegis_datetime !== ''
	&& $aegis_feature_on( 'countdown_schema' )
	&& (
		! class_exists( '\Aegis\Plugin\Settings\Repository' )
		|| ! \Aegis\Plugin\Settings\Repository::is_schema_delegated_to_seo( 'event' )
	)
) {
	$aegis_schema = array(
		'@context'  => 'https://schema.org',
		'@type'     => 'Event',
		'name'      => $aegis_event_name,
		'startDate' => $aegis_datetime,
	);

	$aegis_description = sanitize_text_field( (string) ( $attributes['schemaEventDescription'] ?? '' ) );
	$aegis_location    = sanitize_text_field( (string) ( $attributes['schemaEventLocation'] ?? '' ) );
	$aegis_event_url   = esc_url_raw( (string) ( $attributes['schemaEventUrl'] ?? '' ) );

	if ( $aegis_description !== '' ) {
		$aegis_schema['description'] = $aegis_description;
	}

	if ( $aegis_location !== '' ) {
		$aegis_schema['location'] = array(
			'@type' => 'Place',
			'name'  => $aegis_location,
		);
	}

	if ( $aegis_event_url !== '' ) {
		$aegis_schema['url'] = $aegis_event_url;
	}

	echo '<script type="application/ld+json">' . wp_json_encode( $aegis_schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>';
}
