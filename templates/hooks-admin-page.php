<?php
/**
 * Hooks hint, shown while Aegis Pro is not active.
 *
 * Aegis Pro prints the list of hook patterns through `aegis_admin_hooks_content`.
 *
 * @package Aegis\Plugin\Hooks
 */

declare( strict_types=1 );

use Aegis\Plugin\Admin\UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$snippets_url = admin_url( 'admin.php?page=aegis-snippets' );

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape their arguments.
?>
			<div class="aegis-ui-frame aegis-hooks-page">
				<h1 class="screen-reader-text"><?php esc_html_e( 'Hooks', 'aegis-dash' ); ?></h1>

				<?php
				echo UI::list_toolbar(
					array(
						'search_id'    => 'aegis-search-hooks',
						'search_label' => __( 'Search hook patterns', 'aegis-dash' ),
						'add_label'    => __( 'Add Hook Pattern', 'aegis-dash' ),
						'locked'       => true,
					)
				);
				?>

				<div class="aegis-ui-canvas">
					<div class="aegis-ui-notice aegis-ui-notice--info" role="status">
						<?php echo UI::icon( 'lock' ); ?>
						<div class="aegis-ui-notice-body">
							<strong><?php esc_html_e( 'Hook patterns need Aegis Pro', 'aegis-dash' ); ?></strong>
							<p>
								<?php
								printf(
									/* translators: %s: link to Code Snippets */
									esc_html__( 'Inject block layouts at theme and WordPress hooks. For PHP, CSS, or HTML, use %s.', 'aegis-dash' ),
									'<a href="' . esc_url( $snippets_url ) . '">' . esc_html__( 'Code Snippets', 'aegis-dash' ) . '</a>'
								);
								?>
							</p>
						</div>
					</div>

					<?php
					echo UI::empty_state(
						__( 'No hook patterns yet', 'aegis-dash' ),
						__( 'Install Aegis Pro to inject block patterns at hook locations.', 'aegis-dash' ),
						'admin-links',
						UI::add_button( __( 'Add Hook Pattern', 'aegis-dash' ), '', '', true )
					);
					?>
				</div>
			</div>
<?php
// phpcs:enable
