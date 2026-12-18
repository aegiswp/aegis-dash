<?php
/**
 * Integrations admin page markup.
 *
 * @package Aegis\Plugin\Integrations
 * @var array<string, bool>              $options
 * @var \Aegis\Plugin\Admin\Renderer     $renderer
 */

declare( strict_types=1 );

use Aegis\Plugin\Integrations\Registry;
use Aegis\Plugin\Integrations\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pattern_options = get_option( Settings::PATTERN_CONTROL_OPTION, Settings::PATTERN_CONTROL_DEFAULTS );
$pattern_options = wp_parse_args(
	is_array( $pattern_options ) ? $pattern_options : array(),
	Settings::PATTERN_CONTROL_DEFAULTS
);
$sections        = Registry::get_integrations_admin_sections();

?>
			<div class="aegis-ui-frame">
				<h1 class="screen-reader-text"><?php esc_html_e( 'Integrations', 'aegis-dash' ); ?></h1>

				<?php $renderer->render_toolbar( 'integrations' ); ?>

				<form method="post" action="#" class="aegis-ui-canvas aegis-settings-form aegis-integrations-form">
					<?php settings_fields( 'aegis_integrations_group' ); ?>

					<div class="aegis-ui-split">
						<nav class="aegis-ui-subnav">
							<?php foreach ( $sections as $index => $section ) : ?>
							<a href="#<?php echo esc_attr( $section['id'] ); ?>" class="aegis-ui-subnav-item<?php echo $index === 0 ? ' is-active' : ''; ?>">
								<span class="dashicons dashicons-<?php echo esc_attr( $section['icon'] ); ?>"></span>
								<?php echo esc_html( $section['label'] ); ?>
							</a>
							<?php endforeach; ?>
						</nav>

						<div class="aegis-ui-sections">
							<?php foreach ( $sections as $index => $section ) : ?>
							<section id="<?php echo esc_attr( $section['id'] ); ?>" class="aegis-ui-section<?php echo $index === 0 ? ' is-active' : ''; ?>">
								<?php $renderer->render_section_header( $section['label'], $section['description'], true, $section['icon'] ); ?>

									<?php list( $available, $unavailable ) = $renderer->split_by_availability( $section['plugins'] ); ?>
								<?php foreach ( array_merge( $available, $unavailable ) as $position => $tab ) : ?>
									<?php if ( $position === count( $available ) ) : ?>
									<details class="aegis-ui-unavailable"<?php echo $available === array() ? ' open' : ''; ?>>
										<summary>
											<?php
											/* translators: %d: number of integrations. */
											echo esc_html( sprintf( __( 'Not installed or inactive (%d)', 'aegis-dash' ), count( $unavailable ) ) );
											?>
										</summary>
										<div class="aegis-ui-unavailable-list">
									<?php endif; ?>
									<div class="aegis-plugin-stack" id="<?php echo esc_attr( $tab['id'] ); ?>" data-integration-key="<?php echo esc_attr( $tab['key'] ); ?>">
										<div class="aegis-ui-card aegis-ui-fields">
											<?php
											$renderer->render_stack_header( $tab['label'], $tab['description'], $tab['icon'], $tab['brand'] ?? '' );
											$renderer->render_integration_toggle(
												$tab['key'],
												$tab['label'],
												$tab['description'],
												$options,
												$tab['plugin_check'],
												$tab['icon'],
												\Aegis\Plugin\Settings\Repository::INTEGRATIONS_OPTION,
												$tab['brand'] ?? ''
											);
											$renderer->render_pattern_control_toggles( $tab['key'], $pattern_options );
											\Aegis\Plugin\Conditionals\IntegrationsPanel::render( $renderer, $tab['key'] );
											?>
										</div>
									</div>
								<?php endforeach; ?>
								<?php if ( $unavailable !== array() ) : ?>
									</div>
								</details>
								<?php endif; ?>
							</section>
							<?php endforeach; ?>

							<div class="aegis-ui-savebar">
								<?php submit_button( __( 'Save Settings', 'aegis-dash' ), 'primary', 'submit', false ); ?>
							</div>
						</div>
					</div>
				</form>
			</div>
