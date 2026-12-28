<?php
/**
 * Toggle Content Block - Server-side Render
 *
 * @package Aegis
 * @since   1.1.0
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$aegis_slot      = ( $attributes['slot'] ?? 'a' ) === 'b' ? 'b' : 'a';
$aegis_context   = is_object( $block ) && isset( $block->context ) && is_array( $block->context )
	? $block->context
	: array();
$aegis_active    = ( $aegis_context['aegis/toggleActiveSlot'] ?? 'a' ) === 'b' ? 'b' : 'a';
$aegis_is_on     = $aegis_slot === $aegis_active;
$aegis_toggle_id = isset( $aegis_context['aegis/toggleDomId'] ) && is_string( $aegis_context['aegis/toggleDomId'] )
	? $aegis_context['aegis/toggleDomId']
	: '';

$aegis_classes = array( 'aegis-toggle-content' );

if ( $aegis_is_on ) {
	$aegis_classes[] = 'is-active';
}

$aegis_wrapper_args = array(
	'class'       => implode( ' ', $aegis_classes ),
	'data-slot'   => $aegis_slot,
	'role'        => 'tabpanel',
	'aria-hidden' => $aegis_is_on ? 'false' : 'true',
);

if ( $aegis_toggle_id !== '' ) {
	$aegis_wrapper_args['id']              = $aegis_toggle_id . '-' . $aegis_slot;
	$aegis_wrapper_args['aria-labelledby'] = $aegis_toggle_id . '-tab-' . $aegis_slot;
}

$aegis_wrapper_attributes = get_block_wrapper_attributes( $aegis_wrapper_args );

?>
<div <?php echo $aegis_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
