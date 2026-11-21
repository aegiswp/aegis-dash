<?php
/**
 * Modals admin page markup, in the shared Aegis admin frame.
 *
 * The modals-admin.js script drives the switches, Delete, the copy buttons, and the Add modal
 * chooser; admin-settings.js drives Search (`.aegis-search-input` filters
 * `.aegis-modals-list tbody tr`) and the Export / Import items in Tools.
 *
 * @package Aegis\Plugin\Modal
 * @var array<int, array<string, mixed>> $instances
 * @var bool                              $modal_enabled
 * @var bool                              $pro_active
 * @var bool                              $error
 * @var array<string, array<string, mixed>> $starters
 */

declare( strict_types=1 );

use Aegis\Plugin\Admin\UI;
use Aegis\Plugin\Modal\Shortcode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$blocks_url = admin_url( 'admin.php?page=aegis-blocks#modal' );
$create_url = static function ( string $starter ): string {
	return wp_nonce_url(
		admin_url( 'admin-post.php?action=aegis_create_modal&starter=' . rawurlencode( $starter ) ),
		'aegis_create_modal'
	);
};

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape their arguments.
?>
			<div class="aegis-ui-frame aegis-modals-page">
				<h1 class="screen-reader-text"><?php esc_html_e( 'Modals', 'aegis-dash' ); ?></h1>

				<div class="aegis-ui-toolbar">
					<div class="aegis-ui-scope aegis-ui-scope--search">
						<label class="screen-reader-text" for="aegis-search-modals"><?php esc_html_e( 'Search modals', 'aegis-dash' ); ?></label>
						<?php echo UI::icon( 'search' ); ?>
						<input type="search" id="aegis-search-modals" class="aegis-ui-input aegis-search-input" placeholder="<?php esc_attr_e( 'Search modals', 'aegis-dash' ); ?>">
					</div>
					<div class="aegis-ui-toolbar-actions">
						<div class="aegis-ui-menu-wrap">
							<button type="button" class="button aegis-ui-btn" data-ui-menu aria-haspopup="true" aria-expanded="false">
								<?php echo UI::icon( 'admin-tools' ); ?><?php esc_html_e( 'Tools', 'aegis-dash' ); ?><span class="dashicons dashicons-arrow-down-alt2 aegis-ui-caret" aria-hidden="true"></span>
							</button>
							<div class="aegis-ui-menu" role="menu" hidden>
								<button type="button" class="aegis-ui-menu-item aegis-export-btn" role="menuitem">
									<?php echo UI::icon( 'download' ); ?>
									<span><strong><?php esc_html_e( 'Export', 'aegis-dash' ); ?></strong><small><?php esc_html_e( 'Download every Aegis setting as a .json file.', 'aegis-dash' ); ?></small></span>
								</button>
								<button type="button" class="aegis-ui-menu-item aegis-import-btn" role="menuitem">
									<?php echo UI::icon( 'upload' ); ?>
									<span><strong><?php esc_html_e( 'Import', 'aegis-dash' ); ?></strong><small><?php esc_html_e( 'Load settings from an Aegis .json file.', 'aegis-dash' ); ?></small></span>
								</button>
							</div>
						</div>
						<input type="file" id="aegis-import-file" accept=".json" hidden>
						<a href="<?php echo esc_url( $create_url( 'blank' ) ); ?>" class="button button-primary aegis-ui-btn aegis-modals-add-new">
							<?php echo UI::icon( 'plus-alt2' ); ?>
							<?php esc_html_e( 'Add Modal', 'aegis-dash' ); ?>
						</a>
					</div>
				</div>

				<div class="aegis-ui-canvas">
					<?php
					if ( $error ) {
						echo UI::notice( __( 'Could not create the modal', 'aegis-dash' ), __( 'Try again or insert the Modal block from the editor.', 'aegis-dash' ), 'err', 'warning' );
					}
					?>

					<?php if ( ! $modal_enabled ) : ?>
						<div class="aegis-ui-notice aegis-ui-notice--warn" role="status">
							<?php echo UI::icon( 'warning' ); ?>
							<div class="aegis-ui-notice-body">
								<strong><?php esc_html_e( 'Modal features are off', 'aegis-dash' ); ?></strong>
								<p>
									<?php
									printf(
										/* translators: %s: link to Blocks → Modal */
										esc_html__( 'Turn on at least one trigger at %s so the Modal block is available in the editor.', 'aegis-dash' ),
										'<a href="' . esc_url( $blocks_url ) . '">' . esc_html__( 'Aegis → Blocks → Modal', 'aegis-dash' ) . '</a>'
									);
									?>
								</p>
							</div>
						</div>
					<?php endif; ?>

					<?php if ( $instances === array() ) : ?>
						<?php
						echo UI::empty_state(
							__( 'No modals yet', 'aegis-dash' ),
							__( 'Start from a blank modal or a pattern.', 'aegis-dash' ),
							'editor-expand',
							'<a href="' . esc_url( $create_url( 'blank' ) ) . '" class="button button-primary aegis-ui-btn aegis-modals-add-new">' . UI::icon( 'plus-alt2' ) . esc_html__( 'Add Modal', 'aegis-dash' ) . '</a>'
						);
						?>
					<?php else : ?>
						<section class="aegis-ui-card aegis-modals-list">
							<div class="aegis-ui-card-head">
								<div><h3><?php echo UI::icon( 'editor-expand' ); ?><?php esc_html_e( 'Modals on this site', 'aegis-dash' ); ?></h3></div>
							</div>
							<div class="aegis-ui-card-body aegis-modals-table-scroll">
								<table class="aegis-ui-table aegis-modals-table">
									<thead>
										<tr>
											<th scope="col"><?php esc_html_e( 'Name', 'aegis-dash' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Location', 'aegis-dash' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Trigger', 'aegis-dash' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Status', 'aegis-dash' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Last Modified', 'aegis-dash' ); ?></th>
											<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'aegis-dash' ); ?></span></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $instances as $instance ) : ?>
												<?php
												$post_id           = (int) ( $instance['post_id'] ?? 0 );
												$edit_url          = $post_id > 0 ? (string) get_edit_post_link( $post_id, 'raw' ) : '';
												$can_edit          = $edit_url !== '' && current_user_can( 'edit_post', $post_id );
												$host              = (string) ( $instance['post_title'] ?? '' );
												$modal_id          = (string) ( $instance['modal_id'] ?? '' );
												$title             = (string) ( $instance['title'] ?? '' );
												$enabled           = ! isset( $instance['enabled'] ) || ! empty( $instance['enabled'] );
												$trigger_enabled   = ! empty( $instance['trigger_enabled'] );
												$post_status_label = (string) ( $instance['post_status_label'] ?? '' );
												$author            = (string) ( $instance['author'] ?? '' );
												$date_status       = (string) ( $instance['date_status'] ?? '' );
												$date_display      = (string) ( $instance['date_display'] ?? '' );
												$published         = ( $instance['post_status'] ?? 'publish' ) === 'publish';

												if ( $host === '' ) {
													$host = '#' . (string) $post_id;
												}

												if ( $title === '' ) {
													$title = __( '(no title)', 'aegis-dash' );
												}
												?>
												<tr
													data-post-id="<?php echo esc_attr( (string) $post_id ); ?>"
													data-modal-id="<?php echo esc_attr( $modal_id ); ?>"
													data-block-index="<?php echo esc_attr( (string) (int) ( $instance['block_index'] ?? 0 ) ); ?>"
													data-post-status-label="<?php echo esc_attr( $post_status_label ); ?>"
													data-trigger-enabled="<?php echo $trigger_enabled ? '1' : '0'; ?>"
													data-published="<?php echo $published ? '1' : '0'; ?>"
												>
													<td>
														<strong><?php echo esc_html( $title ); ?></strong>
														<?php if ( $author !== '' && $author !== '—' ) : ?>
															<span class="aegis-hooks-meta"><?php echo esc_html( $author ); ?></span>
														<?php endif; ?>
													</td>
													<td class="aegis-modals-location">
														<?php echo esc_html( $host ); ?>
														<span class="aegis-hooks-meta"><?php echo esc_html( (string) ( $instance['post_type_label'] ?? '' ) ); ?></span>
														<?php if ( $modal_id !== '' ) : ?>
															<?php
															$shortcode = Shortcode::markup( $modal_id );
															?>
															<div class="aegis-modals-placement">
																<button
																	type="button"
																	class="aegis-modals-copy"
																	data-copy="<?php echo esc_attr( $modal_id ); ?>"
																	data-copy-label="<?php esc_attr_e( 'Copy modal ID', 'aegis-dash' ); ?>"
																	title="<?php esc_attr_e( 'Copy modal ID', 'aegis-dash' ); ?>"
																>
																	<span class="aegis-modals-copy-kind"><?php esc_html_e( 'ID', 'aegis-dash' ); ?></span>
																	<code><?php echo esc_html( $modal_id ); ?></code>
																	<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
																	<span class="screen-reader-text"><?php esc_html_e( 'Copy modal ID', 'aegis-dash' ); ?></span>
																</button>
																<button
																	type="button"
																	class="aegis-modals-copy"
																	data-copy="<?php echo esc_attr( $shortcode ); ?>"
																	data-copy-label="<?php esc_attr_e( 'Copy shortcode', 'aegis-dash' ); ?>"
																	title="<?php esc_attr_e( 'Copy shortcode', 'aegis-dash' ); ?>"
																>
																	<span class="aegis-modals-copy-kind"><?php esc_html_e( 'Shortcode', 'aegis-dash' ); ?></span>
																	<code><?php echo esc_html( $shortcode ); ?></code>
																	<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
																	<span class="screen-reader-text"><?php esc_html_e( 'Copy shortcode', 'aegis-dash' ); ?></span>
																</button>
															</div>
														<?php endif; ?>
													</td>
													<td><?php echo esc_html( (string) ( $instance['trigger_label'] ?? '' ) ); ?></td>
													<td class="aegis-modals-status">
														<?php
														if ( ! $enabled ) {
															echo UI::pill( __( 'Disabled', 'aegis-dash' ) );
														} elseif ( ! $trigger_enabled ) {
															echo UI::pill( __( 'Trigger off', 'aegis-dash' ), 'warn' );
														} else {
															echo UI::pill( $post_status_label, $published ? 'ok' : 'warn' );
														}
														?>
													</td>
															<td><?php echo esc_html( $date_display !== '' ? $date_display : (string) ( $instance['date'] ?? '—' ) ); ?></td>
													<td>
														<?php if ( $can_edit ) : ?>
															<span class="aegis-ui-row-actions">
																<label class="aegis-ui-switch" title="<?php esc_attr_e( 'Enable or disable this modal', 'aegis-dash' ); ?>">
																	<input type="checkbox" class="aegis-modal-enabled-toggle" value="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: modal title */ __( 'Enable %s', 'aegis-dash' ), $title ) ); ?>" <?php checked( $enabled ); ?> />
																	<span></span>
																</label>
																<a class="button aegis-ui-btn aegis-ui-btn--sm" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'aegis-dash' ); ?></a>
																<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm aegis-ui-btn--danger aegis-modal-delete"><?php esc_html_e( 'Delete', 'aegis-dash' ); ?></button>
															</span>
														<?php else : ?>
															—
														<?php endif; ?>
													</td>
												</tr>
											<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						</section>
					<?php endif; ?>
				</div>

				<dialog id="aegis-modals-chooser" class="aegis-modals-chooser" aria-labelledby="aegis-modals-chooser-title">
					<div class="aegis-ui-card-head">
						<div>
							<h3 id="aegis-modals-chooser-title"><?php echo UI::icon( 'editor-expand' ); ?><?php esc_html_e( 'Add Modal', 'aegis-dash' ); ?></h3>
							<p><?php esc_html_e( 'Start from a blank modal or a pattern.', 'aegis-dash' ); ?></p>
						</div>
						<button type="button" class="aegis-ui-icon-btn aegis-modals-chooser-close" aria-label="<?php esc_attr_e( 'Close', 'aegis-dash' ); ?>">
							<?php echo UI::icon( 'no-alt' ); ?>
						</button>
					</div>
					<div class="aegis-ui-card-body">
						<ul class="aegis-ui-tiles aegis-modals-starters">
							<?php foreach ( $starters as $slug => $starter ) : ?>
								<?php
									$locked      = ! empty( $starter['pro'] ) && ! $pro_active;
									$unavailable = ! empty( $starter['requires_video'] ) && ! class_exists( '\Aegis\Video\Plugin' );
								?>
								<li>
									<<?php echo $unavailable ? 'span aria-disabled="true"' : 'a href="' . esc_url( $create_url( (string) $slug ) ) . '"'; ?> class="aegis-ui-tile aegis-modals-starter<?php echo $locked ? ' is-locked' : ''; ?><?php echo $unavailable ? ' is-unavailable' : ''; ?>">
										<span class="aegis-ui-icon"><?php echo UI::icon( (string) $starter['icon'] ); ?></span>
										<span>
											<strong>
												<?php echo esc_html( (string) $starter['label'] ); ?>
												<?php
												if ( $locked ) {
													echo UI::pill( __( 'Pro', 'aegis-dash' ), 'info' );
												}
												?>
											</strong>
											<small><?php echo esc_html( (string) $starter['description'] ); ?></small>
										</span>
									</<?php echo $unavailable ? 'span' : 'a'; ?>>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</dialog>
			</div>
<?php
// phpcs:enable
