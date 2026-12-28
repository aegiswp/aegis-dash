<?php
/**
 * Slide Block - Server-side Render
 *
 * Ensures every slide is a Splide slide item on the frontend. Patterns and
 * InnerBlocks-only saves omit the wrapper markup; Splide needs `.splide__slide`.
 *
 * @package Aegis
 * @since   1.0.0
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$aegis_inner = (string) $content;

// Already wrapped (static-save post content) — avoid a double wrapper.
if (
	str_contains( $aegis_inner, 'splide__slide' )
	|| str_contains( $aegis_inner, 'wp-block-aegis-slide' )
) {
	echo $aegis_inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$aegis_wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class'                => 'aegis-slide splide__slide',
		'role'                 => 'group',
		'aria-roledescription' => esc_attr__( 'slide', 'aegis-dash' ),
	)
);
?>
<div <?php echo $aegis_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php echo $aegis_inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
