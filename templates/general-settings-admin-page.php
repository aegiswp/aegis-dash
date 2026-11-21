<?php
/**
 * General settings admin page markup.
 *
 * @package Aegis\Plugin\General
 * @var array<string, bool>          $options
 * @var \Aegis\Plugin\Admin\Renderer $renderer
 */

declare( strict_types=1 );

use Aegis\Plugin\General\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$options = wp_parse_args( $options, Settings::DEFAULTS );

?>
			<div class="aegis-ui-frame">
				<h1 class="screen-reader-text"><?php esc_html_e( 'Settings', 'aegis-dash' ); ?></h1>

				<?php $renderer->render_toolbar( 'general' ); ?>

				<form method="post" action="#" class="aegis-ui-canvas aegis-settings-form aegis-general-settings-form">
					<?php settings_fields( 'aegis_general_settings_group' ); ?>

					<div class="aegis-ui-stack">
						<div class="aegis-ui-sections">
							<section id="data" class="aegis-ui-section is-active">
								<?php $renderer->render_section_header( __( 'Data', 'aegis-dash' ), __( 'Control what happens to Aegis settings, snippets, and Pro data when the plugins are removed.', 'aegis-dash' ), false, 'database' ); ?>

								<div class="aegis-ui-card aegis-ui-fields">
									<div class="aegis-ui-setting">
										<div class="aegis-ui-setting-main">
											<div class="aegis-ui-setting-icon">
												<span class="dashicons dashicons-trash"></span>
											</div>
											<div class="aegis-ui-setting-text">
												<h3><?php esc_html_e( 'Delete data on uninstall', 'aegis-dash' ); ?></h3>
												<p><?php esc_html_e( 'When enabled, deleting the Aegis plugin also deletes settings, snippets, hook patterns, analytics, and Pro license data. Leave this off if you may reinstall.', 'aegis-dash' ); ?></p>
											</div>
										</div>
										<label class="aegis-ui-switch">
											<input type="checkbox" name="aegis_remove_data_on_uninstall" value="1" <?php checked( \Aegis\Plugin\Uninstall::should_remove_data() ); ?>>
											<span></span>
										</label>
									</div>
								</div>

								<div class="aegis-ui-notice aegis-ui-notice--warn">
									<p>
										<strong><?php esc_html_e( 'Delete data now', 'aegis-dash' ); ?></strong><br>
										<?php esc_html_e( 'Immediately remove all Aegis data from this site without deleting the plugins. This cannot be undone.', 'aegis-dash' ); ?>
									</p>
									<p>
										<button type="button" class="button button-secondary aegis-purge-data">
											<?php esc_html_e( 'Delete All Aegis Data', 'aegis-dash' ); ?>
										</button>
									</p>
								</div>
							</section>

							<?php
							/**
							 * Fires after the built-in General Settings sections, so add-ons can append their own.
							 *
							 * @param \Aegis\Plugin\Admin\Renderer $renderer Shared admin renderer.
							 */
							do_action( 'aegis_general_settings_sections', $renderer );
							?>

							<div class="aegis-ui-savebar">
								<?php submit_button( __( 'Save Settings', 'aegis-dash' ), 'primary', 'submit', false ); ?>
							</div>
						</div>
					</div>
				</form>
			</div>
