<?php
/**
 * Modal Block - Server-side Render
 *
 * Renders the modal block on the frontend with full accessibility support.
 *
 * @package Aegis
 * @since   1.0.0
 */

declare(strict_types=1);

use Aegis\Framework\ServiceProvider;

defined( 'ABSPATH' ) || exit;

if ( isset( $attributes['isEnabled'] ) && ! $attributes['isEnabled'] ) {
	return;
}

$aegis_modal_id = ! empty( $attributes['modalId'] ) ? $attributes['modalId'] : 'aegis-modal-' . wp_unique_id();

$aegis_modal_type          = $attributes['modalType'] ?? 'popup';
$aegis_trigger_type        = $attributes['triggerType'] ?? 'button';
$aegis_trigger_text        = $attributes['triggerText'] ?? __( 'Open Modal', 'aegis-dash' );
$aegis_trigger_icon        = $attributes['triggerIcon'] ?? '';
$aegis_trigger_image_url   = $attributes['triggerImageUrl'] ?? '';
$aegis_trigger_image_alt   = $attributes['triggerImageAlt'] ?? '';
$aegis_modal_title         = $attributes['modalTitle'] ?? '';
$aegis_animation           = $attributes['animation'] ?? 'fade';
$aegis_animation_duration  = $attributes['animationDuration'] ?? 200;
$aegis_close_on_esc        = $attributes['closeOnEsc'] ?? true;
$aegis_close_on_overlay    = $attributes['closeOnOverlay'] ?? true;
$aegis_show_close_button   = $attributes['showCloseButton'] ?? true;
$aegis_close_button_pos    = $attributes['closeButtonPosition'] ?? 'outside';
$aegis_prevent_body_scroll = $attributes['preventBodyScroll'] ?? true;
$aegis_focus_trap          = $attributes['focusTrap'] ?? true;
$aegis_return_focus        = $attributes['returnFocus'] ?? true;
$aegis_width               = $attributes['width'] ?? '500px';
$aegis_max_width           = $attributes['maxWidth'] ?? '90vw';
$aegis_height              = $attributes['height'] ?? 'auto';
$aegis_max_height          = $attributes['maxHeight'] ?? '90vh';
$aegis_overlay_color       = $attributes['overlayColor'] ?? '';
$aegis_overlay_blur        = $attributes['overlayBlur'] ?? 0;
$aegis_background_color    = $attributes['backgroundColor'] ?? '';
$aegis_border_radius       = $attributes['borderRadius'] ?? '8px';
$aegis_padding             = $attributes['padding'] ?? '24px';

$aegis_scroll_trigger_percent  = $attributes['scrollTriggerPercent'] ?? 50;
$aegis_scroll_trigger_once     = $attributes['scrollTriggerOnce'] ?? true;
$aegis_exit_intent_sensitivity = $attributes['exitIntentSensitivity'] ?? 20;
$aegis_exit_intent_delay       = $attributes['exitIntentDelay'] ?? 0;
$aegis_timed_trigger_delay     = $attributes['timedTriggerDelay'] ?? 5000;
$aegis_auto_close_delay        = $attributes['autoCloseDelay'] ?? 0;
$aegis_show_once               = $attributes['showOnce'] ?? false;
$aegis_show_once_expiry        = $attributes['showOnceExpiry'] ?? 7;
$aegis_device_visibility       = $attributes['deviceVisibility'] ?? array( 'desktop', 'tablet', 'mobile' );

$aegis_trigger_features = array(
	'button'      => 'modal_click',
	'icon'        => 'modal_icon',
	'text'        => 'modal_text',
	'image'       => 'modal_image',
	'scroll'      => 'modal_scroll_depth',
	'exit-intent' => 'modal_exit_intent',
	'timed'       => 'modal_time_delay',
);

$aegis_click_triggers = array( 'button', 'text', 'icon', 'image' );

if ( isset( $aegis_trigger_features[ $aegis_trigger_type ] ) && ! ServiceProvider::is_block_enabled( $aegis_trigger_features[ $aegis_trigger_type ] ) ) {
	$aegis_trigger_type = 'button';

	foreach ( $aegis_click_triggers as $aegis_candidate ) {
		if ( ServiceProvider::is_block_enabled( $aegis_trigger_features[ $aegis_candidate ] ) ) {
			$aegis_trigger_type = $aegis_candidate;
			break;
		}
	}
}

if ( in_array( $aegis_modal_type, array( 'off-canvas', 'bottom-sheet' ), true ) && ! ServiceProvider::is_block_enabled( 'modal_offcanvas' ) ) {
	$aegis_modal_type = 'popup';
}

if ( 'fullscreen' === $aegis_modal_type && ! ServiceProvider::is_block_enabled( 'modal_fullscreen' ) ) {
	$aegis_modal_type = 'popup';
}

$aegis_allowed_animations = array( 'fade', 'slide-up', 'slide-down', 'slide-left', 'slide-right', 'zoom', 'none' );

if ( 'slide' === $aegis_animation ) {
	$aegis_animation = 'slide-up';
}

if ( ! ServiceProvider::is_block_enabled( 'modal_animations' ) ) {
	$aegis_animation          = 'none';
	$aegis_animation_duration = 0;
} elseif ( ! in_array( $aegis_animation, $aegis_allowed_animations, true ) ) {
	$aegis_animation = 'fade';
}

if ( ! ServiceProvider::is_block_enabled( 'modal_auto_close' ) ) {
	$aegis_auto_close_delay = 0;
}

if ( ! ServiceProvider::is_block_enabled( 'modal_show_once' ) ) {
	$aegis_show_once = false;
}

if ( ! ServiceProvider::is_block_enabled( 'modal_device_visibility' ) ) {
	$aegis_device_visibility = array( 'desktop', 'tablet', 'mobile' );
}

$aegis_overlay_value = is_string( $aegis_overlay_color ) ? trim( $aegis_overlay_color ) : '';
$aegis_bg_value      = is_string( $aegis_background_color ) ? trim( $aegis_background_color ) : '';

$aegis_legacy_overlays    = array(
	'',
	'rgba(0, 0, 0, 0.5)',
	'rgba(0,0,0,0.5)',
	'var(--wp--preset--color--neutral-950, rgba(0, 0, 0, 0.5))',
);
$aegis_legacy_backgrounds = array(
	'',
	'#fff',
	'#ffffff',
	'white',
	'var(--wp--preset--color--neutral-0, #ffffff)',
	'var(--wp--preset--color--neutral-0, #fff)',
);

$aegis_custom_overlay = $aegis_overlay_value !== '' && ! in_array( strtolower( $aegis_overlay_value ), array_map( 'strtolower', $aegis_legacy_overlays ), true );
$aegis_custom_bg      = $aegis_bg_value !== '' && ! in_array( strtolower( $aegis_bg_value ), array_map( 'strtolower', $aegis_legacy_backgrounds ), true );

$aegis_modal_styles = sprintf(
	'--aegis-modal-width: %s; --aegis-modal-max-width: %s; --aegis-modal-height: %s; --aegis-modal-max-height: %s; --aegis-modal-overlay-blur: %spx; --aegis-modal-radius: %s; --aegis-modal-padding: %s; --aegis-modal-duration: %sms;',
	esc_attr( $aegis_width ),
	esc_attr( $aegis_max_width ),
	esc_attr( $aegis_height ),
	esc_attr( $aegis_max_height ),
	esc_attr( (string) $aegis_overlay_blur ),
	esc_attr( $aegis_border_radius ),
	esc_attr( $aegis_padding ),
	esc_attr( (string) $aegis_animation_duration )
);

if ( $aegis_custom_overlay ) {
	$aegis_modal_styles .= ' --aegis-modal-overlay-color: ' . esc_attr( $aegis_overlay_value ) . ';';
}

if ( $aegis_custom_bg ) {
	$aegis_modal_styles .= ' --aegis-modal-bg: ' . esc_attr( $aegis_bg_value ) . ';';
}

$aegis_data_attrs = sprintf(
	'data-modal-id="%s" data-modal-type="%s" data-trigger-type="%s" data-animation="%s" data-close-esc="%s" data-close-overlay="%s" data-prevent-scroll="%s" data-focus-trap="%s" data-return-focus="%s" data-scroll-trigger-percent="%s" data-scroll-trigger-once="%s" data-exit-intent-sensitivity="%s" data-exit-intent-delay="%s" data-timed-trigger-delay="%s" data-auto-close-delay="%s" data-show-once="%s" data-show-once-expiry="%s" data-device-visibility="%s"',
	esc_attr( $aegis_modal_id ),
	esc_attr( $aegis_modal_type ),
	esc_attr( $aegis_trigger_type ),
	esc_attr( $aegis_animation ),
	$aegis_close_on_esc ? 'true' : 'false',
	$aegis_close_on_overlay ? 'true' : 'false',
	$aegis_prevent_body_scroll ? 'true' : 'false',
	$aegis_focus_trap ? 'true' : 'false',
	$aegis_return_focus ? 'true' : 'false',
	esc_attr( (string) $aegis_scroll_trigger_percent ),
	$aegis_scroll_trigger_once ? 'true' : 'false',
	esc_attr( (string) $aegis_exit_intent_sensitivity ),
	esc_attr( (string) $aegis_exit_intent_delay ),
	esc_attr( (string) $aegis_timed_trigger_delay ),
	esc_attr( (string) $aegis_auto_close_delay ),
	$aegis_show_once ? 'true' : 'false',
	esc_attr( (string) $aegis_show_once_expiry ),
	esc_attr( implode( ',', is_array( $aegis_device_visibility ) ? $aegis_device_visibility : array( 'desktop', 'tablet', 'mobile' ) ) )
);

$aegis_title_id = $aegis_modal_id . '-title';

$aegis_wrapper_classes = array(
	'wp-block-aegis-modal',
	'aegis-modal-wrapper',
	'aegis-modal-type-' . $aegis_modal_type,
);

if ( ! empty( $attributes['className'] ) ) {
	$aegis_wrapper_classes[] = $attributes['className'];
}

if ( ! empty( $attributes['align'] ) ) {
	$aegis_wrapper_classes[] = 'align' . $attributes['align'];
}

$aegis_wrapper_class = implode( ' ', $aegis_wrapper_classes );

$aegis_close_button_svg     = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>';
$aegis_default_trigger_icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M18 4H6c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 14H6V6h12v12z"/></svg>';

$aegis_allowed_svg = array(
	'svg'  => array(
		'xmlns'       => true,
		'viewbox'     => true,
		'width'       => true,
		'height'      => true,
		'aria-hidden' => true,
		'focusable'   => true,
	),
	'path' => array(
		'd' => true,
	),
);

$aegis_show_click_trigger = in_array( $aegis_trigger_type, $aegis_click_triggers, true )
	&& isset( $aegis_trigger_features[ $aegis_trigger_type ] )
	&& ServiceProvider::is_block_enabled( $aegis_trigger_features[ $aegis_trigger_type ] );

?>
<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $data_attrs is built entirely from esc_attr() calls in sprintf above. ?>
<div class="<?php echo esc_attr( $aegis_wrapper_class ); ?>" <?php echo $aegis_data_attrs; ?> style="<?php echo esc_attr( $aegis_modal_styles ); ?>">

	<?php if ( $aegis_show_click_trigger ) : ?>
		<?php if ( 'button' === $aegis_trigger_type ) : ?>
			<button
				type="button"
				class="aegis-modal-trigger aegis-modal-trigger--button wp-element-button"
				aria-haspopup="dialog"
				aria-expanded="false"
				aria-controls="<?php echo esc_attr( $aegis_modal_id ); ?>"
			>
				<span class="aegis-modal-trigger__text"><?php echo esc_html( $aegis_trigger_text ); ?></span>
			</button>
		<?php elseif ( 'text' === $aegis_trigger_type ) : ?>
			<button
				type="button"
				class="aegis-modal-trigger aegis-modal-trigger--text"
				aria-haspopup="dialog"
				aria-expanded="false"
				aria-controls="<?php echo esc_attr( $aegis_modal_id ); ?>"
			>
				<span class="aegis-modal-trigger__text"><?php echo esc_html( $aegis_trigger_text ); ?></span>
			</button>
		<?php elseif ( 'icon' === $aegis_trigger_type ) : ?>
			<button
				type="button"
				class="aegis-modal-trigger aegis-modal-trigger--icon"
				aria-haspopup="dialog"
				aria-expanded="false"
				aria-controls="<?php echo esc_attr( $aegis_modal_id ); ?>"
			>
				<span class="aegis-modal-trigger__icon" aria-hidden="true"><?php echo $aegis_trigger_icon ? wp_kses_post( $aegis_trigger_icon ) : wp_kses( $aegis_default_trigger_icon, $aegis_allowed_svg ); ?></span>
				<span class="screen-reader-text"><?php echo esc_html( $aegis_trigger_text ); ?></span>
			</button>
		<?php elseif ( 'image' === $aegis_trigger_type && $aegis_trigger_image_url ) : ?>
			<button
				type="button"
				class="aegis-modal-trigger aegis-modal-trigger--image"
				aria-haspopup="dialog"
				aria-expanded="false"
				aria-controls="<?php echo esc_attr( $aegis_modal_id ); ?>"
			>
				<img
					src="<?php echo esc_url( $aegis_trigger_image_url ); ?>"
					alt="<?php echo esc_attr( $aegis_trigger_image_alt ? $aegis_trigger_image_alt : $aegis_trigger_text ); ?>"
					class="aegis-modal-trigger__image"
				/>
			</button>
		<?php elseif ( 'image' === $aegis_trigger_type ) : ?>
			<button
				type="button"
				class="aegis-modal-trigger aegis-modal-trigger--button wp-element-button"
				aria-haspopup="dialog"
				aria-expanded="false"
				aria-controls="<?php echo esc_attr( $aegis_modal_id ); ?>"
			>
				<span class="aegis-modal-trigger__text"><?php echo esc_html( $aegis_trigger_text ); ?></span>
			</button>
		<?php endif; ?>
	<?php endif; ?>

	<div
		id="<?php echo esc_attr( $aegis_modal_id ); ?>"
		class="aegis-modal aegis-modal--<?php echo esc_attr( $aegis_modal_type ); ?> aegis-modal--<?php echo esc_attr( $aegis_animation ); ?>"
		role="dialog"
		aria-modal="true"
		aria-labelledby="<?php echo esc_attr( $aegis_title_id ); ?>"
		aria-hidden="true"
		tabindex="-1"
		hidden
	>
		<div class="aegis-modal__overlay" <?php echo $aegis_close_on_overlay ? 'data-close-modal' : ''; ?>></div>

		<?php if ( $aegis_show_close_button && 'outside' === $aegis_close_button_pos ) : ?>
			<button
				type="button"
				class="aegis-modal__close aegis-modal__close--outside"
				aria-label="<?php esc_attr_e( 'Close modal', 'aegis-dash' ); ?>"
				data-close-modal
			>
				<?php echo wp_kses( $aegis_close_button_svg, $aegis_allowed_svg ); ?>
			</button>
		<?php endif; ?>

		<div class="aegis-modal__container">

			<?php if ( $aegis_show_close_button && 'inside' === $aegis_close_button_pos ) : ?>
				<button
					type="button"
					class="aegis-modal__close aegis-modal__close--inside"
					aria-label="<?php esc_attr_e( 'Close modal', 'aegis-dash' ); ?>"
					data-close-modal
				>
					<?php echo wp_kses( $aegis_close_button_svg, $aegis_allowed_svg ); ?>
				</button>
			<?php endif; ?>

			<div class="aegis-modal__content" role="document">
				<?php if ( $aegis_modal_title ) : ?>
					<h2 id="<?php echo esc_attr( $aegis_title_id ); ?>" class="aegis-modal__title">
						<?php echo esc_html( $aegis_modal_title ); ?>
					</h2>
				<?php else : ?>
					<span id="<?php echo esc_attr( $aegis_title_id ); ?>" class="screen-reader-text">
						<?php esc_html_e( 'Modal dialog', 'aegis-dash' ); ?>
					</span>
				<?php endif; ?>

				<div class="aegis-modal__body">
					<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>

			</div>
		</div>
	</div>

</div>
