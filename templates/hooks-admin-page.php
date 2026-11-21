<?php
/**
 * Hooks admin page markup, in the shared Aegis admin frame.
 *
 * The hooks-admin.js script drives the switches, Delete, and the copy buttons; admin-settings.js
 * drives Search (`.aegis-search-input` filters `.aegis-hooks-list tbody tr`) and the
 * Export / Import items in Tools.
 *
 * @package Aegis\Plugin\Hooks
 * @var array<int, array<string, mixed>> $instances
 * @var bool                              $pro_active
 * @var bool                              $cpt_ready
 * @var string                            $create_url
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

				<div class="aegis-ui-toolbar">
					<div class="aegis-ui-scope aegis-ui-scope--search">
						<label class="screen-reader-text" for="aegis-search-hooks"><?php esc_html_e( 'Search hook patterns', 'aegis-dash' ); ?></label>
						<?php echo UI::icon( 'search' ); ?>
						<input type="search" id="aegis-search-hooks" class="aegis-ui-input aegis-search-input" placeholder="<?php esc_attr_e( 'Search hook patterns', 'aegis-dash' ); ?>">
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
						<a href="<?php echo esc_url( $create_url ); ?>" class="button button-primary aegis-ui-btn">
							<?php echo UI::icon( 'plus-alt2' ); ?>
							<?php esc_html_e( 'Add Hook Pattern', 'aegis-dash' ); ?>
						</a>
					</div>
				</div>

				<div class="aegis-ui-canvas">
					<?php if ( ! $pro_active ) : ?>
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
					<?php endif; ?>

					<?php if ( $instances === array() ) : ?>
						<?php
						if ( $cpt_ready ) {
							echo UI::empty_state(
								__( 'No hook patterns yet', 'aegis-dash' ),
								__( 'Create a pattern, pick a hook location, add blocks, and publish.', 'aegis-dash' ),
								'admin-links',
								'<a href="' . esc_url( $create_url ) . '" class="button button-primary aegis-ui-btn">' . UI::icon( 'plus-alt2' ) . esc_html__( 'Add Hook Pattern', 'aegis-dash' ) . '</a>'
							);
						} else {
							echo UI::empty_state(
								__( 'No hook patterns yet', 'aegis-dash' ),
								__( 'Install Aegis Pro to inject block patterns at hook locations.', 'aegis-dash' ),
								'admin-links'
							);
						}
						?>
					<?php else : ?>
						<section class="aegis-ui-card aegis-hooks-list">
							<div class="aegis-ui-card-head">
								<div><h3><?php echo UI::icon( 'admin-links' ); ?><?php esc_html_e( 'Hook patterns on this site', 'aegis-dash' ); ?></h3></div>
							</div>
							<div class="aegis-ui-card-body aegis-hooks-table-scroll">
								<table class="aegis-ui-table aegis-hooks-table">
									<thead>
										<tr>
											<th scope="col"><?php esc_html_e( 'Name', 'aegis-dash' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Location', 'aegis-dash' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Priority', 'aegis-dash' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Conditions', 'aegis-dash' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Status', 'aegis-dash' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Last Modified', 'aegis-dash' ); ?></th>
											<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'aegis-dash' ); ?></span></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $instances as $instance ) : ?>
											<?php
											$post_id           = (int) ( $instance['post_id'] ?? 0 );
											$edit_url          = (string) ( $instance['edit_url'] ?? '' );
											$can_edit          = $edit_url !== '' && current_user_can( 'edit_post', $post_id );
											$hook              = (string) ( $instance['hook'] ?? '' );
											$enabled           = ! empty( $instance['enabled'] );
											$conditional       = ! empty( $instance['conditional'] );
											$rule_count        = (int) ( $instance['rule_count'] ?? 0 );
											$post_status_label = (string) ( $instance['post_status_label'] ?? '' );
											$published         = ( $instance['post_status'] ?? '' ) === 'publish';
											$title             = (string) ( $instance['title'] ?? '' );
											if ( $title === '' ) {
												$title = __( '(no title)', 'aegis-dash' );
											}
											?>
											<tr
												data-post-id="<?php echo esc_attr( (string) $post_id ); ?>"
												data-post-status-label="<?php echo esc_attr( $post_status_label ); ?>"
												data-published="<?php echo $published ? '1' : '0'; ?>"
											>
												<td>
													<strong><?php echo esc_html( $title ); ?></strong>
													<span class="aegis-hooks-meta"><?php echo esc_html( (string) ( $instance['author'] ?? '' ) ); ?></span>
												</td>
												<td class="aegis-hooks-location">
													<?php echo esc_html( (string) ( $instance['hook_label'] ?? '' ) ); ?>
													<?php if ( $hook !== '' ) : ?>
														<button
															type="button"
															class="aegis-hooks-copy"
															data-copy="<?php echo esc_attr( $hook ); ?>"
															title="<?php esc_attr_e( 'Copy hook name', 'aegis-dash' ); ?>"
														>
															<code><?php echo esc_html( $hook ); ?></code>
															<span class="dashicons dashicons-clipboard" aria-hidden="true"></span>
															<span class="screen-reader-text"><?php esc_html_e( 'Copy hook name', 'aegis-dash' ); ?></span>
														</button>
													<?php endif; ?>
												</td>
												<td><?php echo esc_html( (string) (int) ( $instance['priority'] ?? 10 ) ); ?></td>
												<td>
													<?php if ( $conditional ) : ?>
														<?php
														$conditions_label = $rule_count > 1
															? sprintf(
																/* translators: %d: number of condition rules */
																__( '%d rules', 'aegis-dash' ),
																$rule_count
															)
															: __( 'Conditional', 'aegis-dash' );
														?>
														<?php if ( $can_edit ) : ?>
															<a class="aegis-hooks-conditional" href="<?php echo esc_url( $edit_url ); ?>" title="<?php esc_attr_e( 'Edit conditions in the pattern editor', 'aegis-dash' ); ?>">
																<?php echo esc_html( $conditions_label ); ?>
															</a>
														<?php else : ?>
															<span class="aegis-hooks-conditional"><?php echo esc_html( $conditions_label ); ?></span>
														<?php endif; ?>
													<?php else : ?>
														<span class="aegis-hooks-always"><?php esc_html_e( 'Always', 'aegis-dash' ); ?></span>
													<?php endif; ?>
												</td>
												<td class="aegis-hooks-status">
													<?php echo $enabled ? UI::pill( $post_status_label, $published ? 'ok' : 'warn' ) : UI::pill( __( 'Disabled', 'aegis-dash' ) ); ?>
												</td>
												<td><?php echo esc_html( (string) ( $instance['modified'] ?? '—' ) ); ?></td>
												<td>
													<?php if ( $can_edit ) : ?>
														<span class="aegis-ui-row-actions">
															<label class="aegis-ui-switch" title="<?php esc_attr_e( 'Enable or disable this hook pattern', 'aegis-dash' ); ?>">
																<input type="checkbox" class="aegis-hook-enabled-toggle" value="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: hook pattern title */ __( 'Enable %s', 'aegis-dash' ), $title ) ); ?>" <?php checked( $enabled ); ?> />
																<span></span>
															</label>
															<a class="button aegis-ui-btn aegis-ui-btn--sm" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'aegis-dash' ); ?></a>
															<?php if ( current_user_can( 'delete_post', $post_id ) ) : ?>
																<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm aegis-ui-btn--danger aegis-hook-delete"><?php esc_html_e( 'Delete', 'aegis-dash' ); ?></button>
															<?php endif; ?>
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
			</div>
<?php
// phpcs:enable
