<?php
/**
 * Connectors admin page markup.
 *
 * @package Aegis\Plugin\Connectors
 * @var array<string, bool>              $options
 * @var \Aegis\Plugin\Admin\Renderer     $renderer
 *
 * Connector sections come from hooks: BunnyCDN from Aegis Video
 * (`aegis_connectors_sections`), Google Maps and analytics from this plugin.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
			<div class="aegis-ui-frame">
				<h1 class="screen-reader-text"><?php esc_html_e( 'Connectors', 'aegis-dash' ); ?></h1>

				<?php $renderer->render_toolbar( 'connectors' ); ?>

				<form method="post" action="#" class="aegis-ui-canvas aegis-settings-form aegis-integrations-form">
					<?php settings_fields( 'aegis_integrations_group' ); ?>

					<div class="aegis-ui-split">
						<nav class="aegis-ui-subnav">
							<?php do_action( 'aegis_connectors_nav_items' ); ?>
						</nav>

						<div class="aegis-ui-sections">
							<?php
							do_action( 'aegis_connectors_sections' );
							do_action( 'aegis_connectors_maps_section' );
							do_action( 'aegis_connectors_analytics_section' );
							?>

							<div class="aegis-ui-savebar">
								<?php submit_button( __( 'Save Settings', 'aegis-dash' ), 'primary', 'submit', false ); ?>
							</div>
						</div>
					</div>
				</form>
			</div>
