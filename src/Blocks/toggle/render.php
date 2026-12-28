<?php
/**
 * Toggle Block - Server-side Render
 *
 * Content switcher with two labeled views (not an accordion).
 *
 * @package Aegis
 * @since   1.1.0
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$aegis_switch_style       = $attributes['switchStyle'] ?? 'switch';
$aegis_alignment          = $attributes['alignment'] ?? 'center';
$aegis_primary_label      = $attributes['primaryLabel'] ?? '';
$aegis_secondary_label    = $attributes['secondaryLabel'] ?? '';
$aegis_initial_content    = $attributes['initialContent'] ?? 'a';
$aegis_animation_duration = $attributes['animationDuration'] ?? 300;

$aegis_feature_on = static function ( string $key ): bool {
	if ( class_exists( '\Aegis\Framework\ServiceProvider' ) ) {
		return \Aegis\Framework\ServiceProvider::is_block_enabled( $key );
	}

	return true;
};

$aegis_enabled_styles = array();

if ( $aegis_feature_on( 'toggle_pill' ) ) {
	$aegis_enabled_styles[] = 'pill';
}

if ( $aegis_feature_on( 'toggle_switch' ) ) {
	$aegis_enabled_styles[] = 'switch';
}

if ( $aegis_feature_on( 'toggle_buttons' ) ) {
	$aegis_enabled_styles[] = 'buttons';
}

if ( $aegis_enabled_styles === array() ) {
	$aegis_enabled_styles[] = 'switch';
}

if ( ! in_array( $aegis_switch_style, $aegis_enabled_styles, true ) ) {
	$aegis_switch_style = $aegis_enabled_styles[0];
}

if ( ! $aegis_feature_on( 'toggle_position' ) ) {
	$aegis_alignment = 'center';
}

if ( ! $aegis_feature_on( 'toggle_labels' ) ) {
	$aegis_primary_label   = __( 'First', 'aegis-dash' );
	$aegis_secondary_label = __( 'Second', 'aegis-dash' );
}

if ( ! $aegis_feature_on( 'toggle_animations' ) ) {
	$aegis_animation_duration = 300;
}

$aegis_allowed_styles = array( 'pill', 'switch', 'buttons' );
if ( ! in_array( $aegis_switch_style, $aegis_allowed_styles, true ) ) {
	$aegis_switch_style = 'switch';
}

$aegis_allowed_align = array( 'left', 'center', 'right' );
if ( ! in_array( $aegis_alignment, $aegis_allowed_align, true ) ) {
	$aegis_alignment = 'center';
}

$aegis_initial_content    = $aegis_initial_content === 'b' ? 'b' : 'a';
$aegis_animation_duration = absint( $aegis_animation_duration );

if ( $aegis_primary_label === '' ) {
	$aegis_primary_label = __( 'First', 'aegis-dash' );
}

if ( $aegis_secondary_label === '' ) {
	$aegis_secondary_label = __( 'Second', 'aegis-dash' );
}

$aegis_toggle_id = \Aegis\Plugin\Blocks\ToggleId::from_block(
	( isset( $block ) && $block instanceof \WP_Block ) ? $block : null,
	is_array( $attributes ) ? $attributes : array(),
	is_string( $content ) ? $content : ''
);

$aegis_a_active = $aegis_initial_content === 'a';
$aegis_b_active = $aegis_initial_content === 'b';

$aegis_wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class'          => implode(
			' ',
			array(
				'aegis-toggle',
				'aegis-toggle--style-' . $aegis_switch_style,
				'aegis-toggle--align-' . $aegis_alignment,
			)
		),
		'data-toggle-id' => $aegis_toggle_id,
		'data-active'    => $aegis_initial_content,
		'style'          => sprintf(
			'--toggle-animation-duration: %1$dms; --aegis-toggle-duration: %1$dms;',
			$aegis_animation_duration
		),
	)
);

?>
<div <?php echo $aegis_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<div
		class="aegis-toggle__control"
		role="tablist"
		aria-label="<?php echo esc_attr__( 'Content switcher', 'aegis-dash' ); ?>"
	>
		<button
			type="button"
			class="aegis-toggle__button<?php echo $aegis_a_active ? ' is-active' : ''; ?>"
			data-toggle-target="a"
			role="tab"
			aria-selected="<?php echo $aegis_a_active ? 'true' : 'false'; ?>"
			aria-controls="<?php echo esc_attr( $aegis_toggle_id . '-a' ); ?>"
			id="<?php echo esc_attr( $aegis_toggle_id . '-tab-a' ); ?>"
		>
			<?php echo wp_kses_post( $aegis_primary_label ); ?>
		</button>
		<?php if ( $aegis_switch_style === 'switch' ) : ?>
			<span class="aegis-toggle__track" aria-hidden="true"><span class="aegis-toggle__thumb"></span></span>
		<?php endif; ?>
		<?php if ( $aegis_switch_style === 'pill' ) : ?>
			<span class="aegis-toggle__indicator" aria-hidden="true"></span>
		<?php endif; ?>
		<button
			type="button"
			class="aegis-toggle__button<?php echo $aegis_b_active ? ' is-active' : ''; ?>"
			data-toggle-target="b"
			role="tab"
			aria-selected="<?php echo $aegis_b_active ? 'true' : 'false'; ?>"
			aria-controls="<?php echo esc_attr( $aegis_toggle_id . '-b' ); ?>"
			id="<?php echo esc_attr( $aegis_toggle_id . '-tab-b' ); ?>"
		>
			<?php echo wp_kses_post( $aegis_secondary_label ); ?>
		</button>
	</div>
	<div class="aegis-toggle__panels">
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
</div>
