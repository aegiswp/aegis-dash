<?php
/**
 * Visibility Presets hint, shown while Aegis Pro is not active.
 *
 * Aegis Pro prints the full list and editor through `aegis_admin_visibility_presets_content`.
 *
 * @package Aegis\Plugin\VisibilityPresets
 */

declare( strict_types=1 );

use Aegis\Plugin\Admin\UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$conditionals_url = admin_url( 'admin.php?page=aegis-settings' );

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape their arguments.
?>
			<div id="visibility-presets" class="aegis-ui-frame aegis-presets-page">
				<h1 class="screen-reader-text"><?php esc_html_e( 'Visibility Presets', 'aegis-dash' ); ?></h1>

				<?php
				echo UI::list_toolbar(
					array(
						'search_id'    => 'aegis-preset-search',
						'search_label' => __( 'Search presets', 'aegis-dash' ),
						'add_label'    => __( 'Add Preset', 'aegis-dash' ),
						'locked'       => true,
					)
				);
				?>

				<div class="aegis-ui-canvas">
					<div class="aegis-ui-notice aegis-ui-notice--info" role="status">
						<?php echo UI::icon( 'lock' ); ?>
						<div class="aegis-ui-notice-body">
							<strong><?php esc_html_e( 'Visibility presets need Aegis Pro', 'aegis-dash' ); ?></strong>
							<p>
								<?php
								printf(
									/* translators: %s: link to Conditionals */
									esc_html__( 'Save reusable visibility rule sets and apply them from any block. Condition types are toggled at %s.', 'aegis-dash' ),
									'<a href="' . esc_url( $conditionals_url ) . '">' . esc_html__( 'Conditionals', 'aegis-dash' ) . '</a>'
								);
								?>
							</p>
						</div>
					</div>

					<?php
					echo UI::empty_state(
						__( 'No presets yet', 'aegis-dash' ),
						__( 'Install Aegis Pro to save reusable visibility rule sets for the block editor.', 'aegis-dash' ),
						'visibility',
						UI::add_button( __( 'Add Preset', 'aegis-dash' ), '', '', true )
					);
					?>
				</div>
			</div>
<?php
// phpcs:enable
