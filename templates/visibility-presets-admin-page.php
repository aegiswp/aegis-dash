<?php
/**
 * Visibility Presets admin page markup, in the shared Aegis admin frame.
 *
 * Aegis Pro's visibility-presets-admin.js drives the list and the editor through
 * the `aegis-presets-*` / `aegis-preset-*` classes and the `aegis_preset_*` IDs.
 *
 * @package Aegis\Plugin\VisibilityPresets
 * @var array<int, array<string, mixed>> $presets
 * @var bool                              $pro_active
 * @var string                            $create_url
 */

declare( strict_types=1 );

use Aegis\Plugin\Admin\UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$empty            = $presets === array();
$conditionals_url = admin_url( 'admin.php?page=aegis-settings' );

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape their arguments.
?>
			<div id="visibility-presets" class="aegis-ui-frame aegis-presets-page">
				<h1 class="screen-reader-text"><?php esc_html_e( 'Visibility Presets', 'aegis-dash' ); ?></h1>

				<div class="aegis-ui-toolbar aegis-presets-toolbar">
					<div class="aegis-ui-scope aegis-ui-scope--search">
						<label class="screen-reader-text" for="aegis-preset-search"><?php esc_html_e( 'Search presets', 'aegis-dash' ); ?></label>
						<?php echo UI::icon( 'search' ); ?>
						<input type="search" id="aegis-preset-search" class="aegis-ui-input" placeholder="<?php esc_attr_e( 'Search presets', 'aegis-dash' ); ?>">
					</div>
					<div class="aegis-ui-toolbar-actions">
						<?php if ( $pro_active ) : ?>
							<button type="button" class="button button-primary aegis-ui-btn aegis-preset-add-new">
								<?php echo UI::icon( 'plus-alt2' ); ?>
								<?php esc_html_e( 'Add Preset', 'aegis-dash' ); ?>
							</button>
						<?php else : ?>
							<a href="<?php echo esc_url( $create_url ); ?>" class="button button-primary aegis-ui-btn">
								<?php echo UI::icon( 'plus-alt2' ); ?>
								<?php esc_html_e( 'Add Preset', 'aegis-dash' ); ?>
							</a>
						<?php endif; ?>
					</div>
				</div>

				<div class="aegis-ui-canvas">
					<?php if ( ! $pro_active ) : ?>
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
					<?php endif; ?>

					<div class="aegis-presets-empty"<?php echo $empty ? '' : ' hidden'; ?>>
						<?php
						if ( $pro_active ) {
							echo UI::empty_state(
								__( 'No presets yet', 'aegis-dash' ),
								__( 'Create a reusable visibility rule set, then apply it from any block in the editor.', 'aegis-dash' ),
								'visibility',
								'<button type="button" class="button button-primary aegis-ui-btn aegis-preset-add-new">' . UI::icon( 'plus-alt2' ) . esc_html__( 'Add Preset', 'aegis-dash' ) . '</button>'
							);
						} else {
							echo UI::empty_state(
								__( 'No presets yet', 'aegis-dash' ),
								__( 'Install Aegis Pro to save reusable visibility rule sets for the block editor.', 'aegis-dash' ),
								'visibility'
							);
						}
						?>
					</div>

					<section class="aegis-ui-card aegis-presets-list"<?php echo $empty ? ' hidden' : ''; ?>>
						<div class="aegis-ui-card-head">
							<div><h3><?php echo UI::icon( 'visibility' ); ?><?php esc_html_e( 'Your presets', 'aegis-dash' ); ?></h3></div>
						</div>
						<div class="aegis-ui-card-body">
							<table class="aegis-ui-table aegis-presets-table">
								<thead>
									<tr>
										<th scope="col"><?php esc_html_e( 'Name', 'aegis-dash' ); ?></th>
										<th scope="col"><?php esc_html_e( 'Status', 'aegis-dash' ); ?></th>
										<th scope="col"><?php esc_html_e( 'Last Modified', 'aegis-dash' ); ?></th>
										<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'aegis-dash' ); ?></span></th>
									</tr>
								</thead>
								<tbody id="aegis-visibility-presets-list">
									<?php foreach ( $presets as $preset ) : ?>
										<?php
										$id   = (string) ( $preset['id'] ?? '' );
										$name = (string) ( $preset['name'] ?? '' );
										$on   = ! isset( $preset['enabled'] ) || ! empty( $preset['enabled'] );
										?>
										<tr data-preset-id="<?php echo esc_attr( $id ); ?>" data-search="<?php echo esc_attr( strtolower( $name ) ); ?>" data-visibility="<?php echo esc_attr( (string) wp_json_encode( $preset['visibility'] ?? array() ) ); ?>">
											<td><strong><?php echo esc_html( $name !== '' ? $name : __( '(no title)', 'aegis-dash' ) ); ?></strong></td>
											<td class="aegis-presets-status"><?php echo $on ? UI::pill( __( 'Active', 'aegis-dash' ), 'ok' ) : UI::pill( __( 'Paused', 'aegis-dash' ) ); ?></td>
											<td><?php echo esc_html( (string) ( $preset['date_label'] ?? '—' ) ); ?></td>
											<td>
												<span class="aegis-ui-row-actions">
													<label class="aegis-ui-switch" title="<?php esc_attr_e( 'Enable or disable this preset', 'aegis-dash' ); ?>">
														<input type="checkbox" class="aegis-preset-enabled-toggle" value="1" data-id="<?php echo esc_attr( $id ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: preset name */ __( 'Enable %s', 'aegis-dash' ), $name ) ); ?>" <?php checked( $on ); ?> />
														<span></span>
													</label>
													<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm aegis-preset-edit" data-id="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Edit', 'aegis-dash' ); ?></button>
													<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm aegis-ui-btn--danger aegis-delete-preset" data-id="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Delete', 'aegis-dash' ); ?></button>
												</span>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</section>

					<?php if ( $pro_active ) : ?>
						<section class="aegis-ui-card aegis-preset-editor" hidden>
							<div class="aegis-ui-card-head">
								<div><h3><?php echo UI::icon( 'visibility' ); ?><span class="aegis-preset-editor-title"><?php esc_html_e( 'New preset', 'aegis-dash' ); ?></span></h3></div>
							</div>
							<div class="aegis-ui-card-body">
								<div class="aegis-ui-field">
									<label for="aegis_preset_name"><span><?php esc_html_e( 'Name', 'aegis-dash' ); ?></span></label>
									<input type="text" id="aegis_preset_name" class="aegis-ui-input aegis-ui-input--md" />
									<input type="hidden" id="aegis_preset_id" value="" />
								</div>
								<div class="aegis-ui-field">
									<label for="aegis_preset_visibility"><span><?php esc_html_e( 'Visibility rules', 'aegis-dash' ); ?></span></label>
									<textarea id="aegis_preset_visibility" rows="8" class="aegis-ui-input code" spellcheck="false" placeholder='{"userStatus":"logged-in"}'></textarea>
									<small><?php esc_html_e( 'Applied in the block editor from Apply Preset. JSON matches the block visibility object.', 'aegis-dash' ); ?></small>
								</div>
								<div class="aegis-ui-savebar aegis-ui-savebar--inline">
									<button type="button" class="button aegis-ui-btn" id="aegis-preset-cancel"><?php esc_html_e( 'Cancel', 'aegis-dash' ); ?></button>
									<button type="button" class="button button-primary aegis-ui-btn" id="aegis-save-preset"><?php esc_html_e( 'Save Preset', 'aegis-dash' ); ?></button>
								</div>
							</div>
						</section>
					<?php endif; ?>
				</div>
			</div>
<?php
// phpcs:enable
