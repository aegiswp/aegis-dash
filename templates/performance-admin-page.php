<?php
/**
 * Performance admin page markup.
 *
 * @package Aegis\Plugin\Performance
 * @var array<string, bool>          $options
 * @var \Aegis\Plugin\Admin\Renderer $renderer
 */

declare( strict_types=1 );

use Aegis\Plugin\Blocks\Settings as BlocksSettings;
use Aegis\Plugin\Integrations\WooCommerce as WooCommerceHelper;
use Aegis\Plugin\Performance\CoreTuning;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$options         = wp_parse_args( $options, BlocksSettings::DEFAULTS );
$woo_unavailable = ! WooCommerceHelper::is_plugin_active();
$tuning          = CoreTuning::get();
$cron            = CoreTuning::cron_status();
$trash_default   = defined( 'EMPTY_TRASH_DAYS' ) ? (int) EMPTY_TRASH_DAYS : 30;

/**
 * One setting row with a control (select or number) in the Aegis settings layout.
 *
 * @param string               $key     Tuning key.
 * @param string               $label   Title.
 * @param string               $desc    Help text.
 * @param string               $icon    Dashicon.
 * @param string               $current Saved value.
 * @param array<string,string> $choices Select choices, or empty for a number field.
 * @param string               $hint    Placeholder for a number field.
 * @param bool                 $locked  Whether a wp-config constant fixes the value.
 */
$aegis_tuning_row = static function ( string $key, string $label, string $desc, string $icon, string $current, array $choices = array(), string $hint = '', bool $locked = false ): void {
	?>
	<div class="aegis-ui-setting<?php echo $locked ? ' is-disabled' : ''; ?>">
		<div class="aegis-ui-setting-main">
			<div class="aegis-ui-setting-icon"><span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>"></span></div>
			<div class="aegis-ui-setting-text">
				<label for="aegis-tuning-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
				<p><?php echo esc_html( $desc ); ?></p>
			</div>
		</div>
		<div class="aegis-ui-setting-control">
			<?php if ( $choices ) : ?>
				<select id="aegis-tuning-<?php echo esc_attr( $key ); ?>" data-tuning="<?php echo esc_attr( $key ); ?>" <?php disabled( $locked ); ?>>
					<?php foreach ( $choices as $value => $text ) : ?>
						<option value="<?php echo esc_attr( (string) $value ); ?>" <?php selected( $current, (string) $value ); ?>><?php echo esc_html( $text ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php else : ?>
				<input type="number" min="0" step="1" id="aegis-tuning-<?php echo esc_attr( $key ); ?>" data-tuning="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $current ); ?>" placeholder="<?php echo esc_attr( $hint ); ?>" <?php disabled( $locked ); ?>>
			<?php endif; ?>
		</div>
	</div>
	<?php
};

?>
			<div class="aegis-ui-frame">
				<h1 class="screen-reader-text"><?php esc_html_e( 'Performance', 'aegis-dash' ); ?></h1>

				<?php $renderer->render_toolbar( 'performance' ); ?>

				<form method="post" action="#" class="aegis-ui-canvas aegis-settings-form aegis-performance-form">
					<div class="aegis-ui-split">
						<nav class="aegis-ui-subnav" aria-label="<?php esc_attr_e( 'Performance sections', 'aegis-dash' ); ?>">
							<a href="#wordpress" class="aegis-ui-subnav-item is-active">
								<span class="dashicons dashicons-wordpress"></span>
								<?php esc_html_e( 'WordPress', 'aegis-dash' ); ?>
							</a>
							<a href="#core-blocks" class="aegis-ui-subnav-item">
								<span class="dashicons dashicons-block-default"></span>
								<?php esc_html_e( 'Core Blocks', 'aegis-dash' ); ?>
							</a>
							<?php if ( ! $woo_unavailable ) : ?>
							<a href="#woocommerce" class="aegis-ui-subnav-item">
								<?php $renderer->render_ui_icon( 'cart', 'woocommerce' ); ?>
								<?php esc_html_e( 'WooCommerce', 'aegis-dash' ); ?>
							</a>
							<?php endif; ?>
						</nav>

						<div class="aegis-ui-sections">
							<section id="wordpress" class="aegis-ui-section is-active">
								<?php $renderer->render_section_header( __( 'WordPress', 'aegis-dash' ), __( 'Optional WordPress core script cuts and head/API cleanup on the public site. Image lazy-load and LCP fetchpriority are handled by WordPress core.', 'aegis-dash' ), true, 'wordpress' ); ?>

								<div class="aegis-ui-card aegis-ui-fields">
									<?php $renderer->render_block_feature_toggle( 'perf_disable_wp_embed', __( 'Disable oEmbed Script', 'aegis-dash' ), __( 'Remove wp-embed and oEmbed discovery links on the frontend.', 'aegis-dash' ), $options, 'editor-code' ); ?>
									<?php $renderer->render_block_feature_toggle( 'perf_disable_dashicons', __( 'Disable Dashicons for Guests', 'aegis-dash' ), __( 'Stop loading dashicons for visitors who are not logged in.', 'aegis-dash' ), $options, 'admin-appearance' ); ?>
									<?php $renderer->render_block_feature_toggle( 'perf_disable_frontend_heartbeat', __( 'Disable Frontend Heartbeat', 'aegis-dash' ), __( 'Stop loading Heartbeat API scripts for guests on the frontend.', 'aegis-dash' ), $options, 'heart' ); ?>
									<?php $renderer->render_block_feature_toggle( 'perf_disable_xmlrpc', __( 'Disable XML-RPC', 'aegis-dash' ), __( 'Turn off XML-RPC and remove the X-Pingback response header. Disable if a remote client still needs xmlrpc.php.', 'aegis-dash' ), $options, 'privacy' ); ?>
									<?php $renderer->render_block_feature_toggle( 'perf_remove_rsd_link', __( 'Remove RSD Link', 'aegis-dash' ), __( 'Remove the Really Simple Discovery link from wp_head.', 'aegis-dash' ), $options, 'admin-links' ); ?>
									<?php $renderer->render_block_feature_toggle( 'perf_remove_shortlink', __( 'Remove Shortlink', 'aegis-dash' ), __( 'Remove the shortlink tag from wp_head and the Link response header.', 'aegis-dash' ), $options, 'admin-links' ); ?>
									<?php $renderer->render_block_feature_toggle( 'perf_remove_generator', __( 'Remove Generator Tag', 'aegis-dash' ), __( 'Remove the WordPress generator meta tag and feed generator output.', 'aegis-dash' ), $options, 'wordpress' ); ?>
									<?php $renderer->render_block_feature_toggle( 'perf_remove_rest_api_links', __( 'Remove REST API Links', 'aegis-dash' ), __( 'Remove REST API discovery links from wp_head and headers. Does not disable the REST API.', 'aegis-dash' ), $options, 'rest-api' ); ?>
									<?php $renderer->render_block_feature_toggle( 'perf_remove_adjacent_posts', __( 'Remove Adjacent Posts Links', 'aegis-dash' ), __( 'Remove previous/next post rel links from wp_head.', 'aegis-dash' ), $options, 'leftright' ); ?>
									<?php $renderer->render_block_feature_toggle( 'perf_remove_emoji', __( 'Remove Emoji Scripts', 'aegis-dash' ), __( 'Strip WordPress emoji detection scripts, styles, DNS prefetch, feeds, and TinyMCE emoji on frontend and admin.', 'aegis-dash' ), $options, 'smiley' ); ?>
									<?php $renderer->render_block_feature_toggle( 'perf_disable_random_redirect', __( 'Disable Random Content Redirect', 'aegis-dash' ), __( 'Turn off the /random/ address added in WordPress 7.2, which sends visitors to a random published post. Hides its field on the Permalinks screen too.', 'aegis-dash' ), $options, 'randomize' ); ?>
								</div>
								<div class="aegis-ui-group-head">
									<h4><span class="dashicons dashicons-performance"></span><span><?php esc_html_e( 'Loading', 'aegis-dash' ); ?></span></h4>
									<p><?php esc_html_e( 'Speculative loading lets the browser fetch the next page before a visitor clicks. WordPress turns it on for visitors who are not logged in, on sites with pretty permalinks. WordPress has no screen for it; these settings change how, or turn it off.', 'aegis-dash' ); ?></p>
								</div>

								<div class="aegis-ui-card aegis-ui-fields">
									<?php
									$aegis_tuning_row(
										'speculation_mode',
										__( 'Speculative Loading Mode', 'aegis-dash' ),
										__( 'Prefetch downloads the next page only. Prerender also builds it in the background, so it opens instantly but costs more server and visitor bandwidth. Default follows WordPress (prefetch).', 'aegis-dash' ),
										'controls-forward',
										$tuning['speculation_mode'],
										array(
											'auto'      => __( 'WordPress default', 'aegis-dash' ),
											'prefetch'  => __( 'Prefetch', 'aegis-dash' ),
											'prerender' => __( 'Prerender', 'aegis-dash' ),
											'off'       => __( 'Off', 'aegis-dash' ),
										)
									);
									$aegis_tuning_row(
										'speculation_eagerness',
										__( 'Speculative Loading Eagerness', 'aegis-dash' ),
										__( 'How early to start. Conservative waits until a visitor presses a link, moderate starts when the pointer hovers, eager starts as soon as a link is visible. Default follows WordPress (conservative).', 'aegis-dash' ),
										'visibility',
										$tuning['speculation_eagerness'],
										array(
											'auto'         => __( 'WordPress default', 'aegis-dash' ),
											'conservative' => __( 'Conservative', 'aegis-dash' ),
											'moderate'     => __( 'Moderate', 'aegis-dash' ),
											'eager'        => __( 'Eager', 'aegis-dash' ),
										)
									);
									?>
								</div>

								<div class="aegis-ui-group-head">
									<h4><span class="dashicons dashicons-clock"></span><span><?php esc_html_e( 'Scheduling', 'aegis-dash' ); ?></span></h4>
									<p><?php esc_html_e( 'By default WordPress checks for scheduled work (publishing, backups, emails) whenever someone loads a page, which adds a request to visits and can run late on quiet sites. A real scheduler on your server runs it on time instead.', 'aegis-dash' ); ?></p>
								</div>

								<div class="aegis-ui-card aegis-ui-fields">
									<?php
									$aegis_tuning_row(
										'cron_page_loads',
										__( 'Run WP-Cron on Page Loads', 'aegis-dash' ),
										__( 'Turn off only after your server scheduler runs (see below). As a safety net, Aegis keeps the page-load trigger on until it has seen your scheduler run within the last 30 minutes.', 'aegis-dash' ),
										'update',
										$tuning['cron_page_loads'],
										array(
											'1' => __( 'On (WordPress default)', 'aegis-dash' ),
											'0' => __( 'Off, use my server scheduler', 'aegis-dash' ),
										),
										'',
										$cron['constant']
									);
									?>
								</div>

								<?php if ( $cron['constant'] ) : ?>
									<div class="aegis-ui-notice aegis-ui-notice--info"><p><?php esc_html_e( 'DISABLE_WP_CRON is set in wp-config.php, so page views already do not start WP-Cron. Remove that line to manage it here.', 'aegis-dash' ); ?></p></div>
								<?php endif; ?>

								<div class="aegis-ui-card">
									<div class="aegis-ui-card-head"><div><h3><?php esc_html_e( 'Scheduler Status', 'aegis-dash' ); ?></h3></div></div>
									<div class="aegis-ui-card-body">
										<ul class="aegis-ui-list">
											<li><span><?php esc_html_e( 'Server scheduler last seen', 'aegis-dash' ); ?></span><em><?php echo $cron['last_run'] ? esc_html( sprintf( /* translators: %s: time difference, for example "5 minutes". */ __( '%s ago', 'aegis-dash' ), human_time_diff( $cron['last_run'], time() ) ) ) : esc_html__( 'Not seen yet', 'aegis-dash' ); ?></em></li>
											<li><span><?php esc_html_e( 'Next scheduled task', 'aegis-dash' ); ?></span><em><?php echo $cron['next_due'] ? esc_html( $cron['next_due'] <= time() ? __( 'Due now', 'aegis-dash' ) : sprintf( /* translators: %s: time difference. */ __( 'in %s', 'aegis-dash' ), human_time_diff( time(), $cron['next_due'] ) ) ) : esc_html__( 'None', 'aegis-dash' ); ?></em></li>
											<li><span><?php esc_html_e( 'Overdue tasks', 'aegis-dash' ); ?></span><em><?php echo esc_html( (string) $cron['overdue'] ); ?></em></li>
										</ul>
										<p><?php esc_html_e( 'Set up a scheduler on your server, then turn the page-load trigger off. Either command works, run every 5 minutes:', 'aegis-dash' ); ?></p>
										<p><code><?php echo esc_html( '*/5 * * * * curl -s ' . site_url( 'wp-cron.php' ) . '?doing_wp_cron >/dev/null 2>&1' ); ?></code></p>
										<p><code><?php echo esc_html( '*/5 * * * * cd ' . ABSPATH . ' && wp cron event run --due-now >/dev/null 2>&1' ); ?></code></p>
									</div>
								</div>

								<div class="aegis-ui-group-head">
									<h4><span class="dashicons dashicons-database"></span><span><?php esc_html_e( 'Housekeeping', 'aegis-dash' ); ?></span></h4>
									<p><?php esc_html_e( 'Revisions, autosave, and trash. WordPress sets these with constants in wp-config.php; here they are plain numbers. Leave a field empty to keep the WordPress default.', 'aegis-dash' ); ?></p>
								</div>

								<div class="aegis-ui-card aegis-ui-fields">
									<?php
									$aegis_tuning_row(
										'revisions_limit',
										__( 'Post Revisions to Keep', 'aegis-dash' ),
										__( 'The most revisions kept for each post, page, and custom post type. 0 turns revisions off. Older ones are removed the next time a post is saved. Empty keeps every revision, the WordPress default.', 'aegis-dash' ),
										'backup',
										$tuning['revisions_limit'],
										array(),
										__( 'All', 'aegis-dash' )
									);
									$aegis_tuning_row(
										'autosave_interval',
										__( 'Autosave Interval (seconds)', 'aegis-dash' ),
										__( 'How often the editor saves a draft copy while you work, from 10 to 3600 seconds. Empty keeps the WordPress default of 60.', 'aegis-dash' ),
										'clock',
										$tuning['autosave_interval'],
										array(),
										'60'
									);
									$aegis_tuning_row(
										'trash_days',
										__( 'Empty the Trash After (days)', 'aegis-dash' ),
										/* translators: %d: default number of days. */
										sprintf( __( 'How long posts, pages, and comments stay in the trash before they are deleted for good, from 1 to 3650 days. Empty keeps the WordPress default (%d days).', 'aegis-dash' ), $trash_default ),
										'trash',
										$tuning['trash_days'],
										array(),
										(string) $trash_default
									);
									?>
								</div>

							</section>

							<section id="core-blocks" class="aegis-ui-section">
								<?php $renderer->render_section_header( __( 'Core Blocks', 'aegis-dash' ), __( 'Gates for core block performance features. Slider image lazy-load stays under Blocks → Slider.', 'aegis-dash' ), true, 'block-default' ); ?>

								<div class="aegis-ui-card aegis-ui-fields">
									<?php
									/**
									 * Prints extra rows in the Core Blocks card on Performance.
									 *
									 * Aegis Pro adds Query Loop Performance here.
									 *
									 * @since 1.2.0
									 *
									 * @param array<string, bool>          $options  Block settings.
									 * @param \Aegis\Plugin\Admin\Renderer $renderer Admin renderer.
									 */
									do_action( 'aegis_admin_performance_core_blocks_fields', $options, $renderer );
									?>
									<?php $renderer->render_block_feature_toggle( 'embed_facades', __( 'Embed Facades', 'aegis-dash' ), __( 'Load YouTube and Vimeo players only after click.', 'aegis-dash' ), $options, 'video-alt3' ); ?>
								</div>

								<div class="aegis-ui-notice aegis-ui-notice--info">
									<p>
										<?php
										printf(
											/* translators: %s: link to Blocks → Slider */
											esc_html__( 'Slider lazy-load remains at %s.', 'aegis-dash' ),
											'<a href="' . esc_url( admin_url( 'admin.php?page=aegis-blocks#slider' ) ) . '">' . esc_html__( 'Aegis → Blocks → Slider', 'aegis-dash' ) . '</a>'
										);
										?>
									</p>
								</div>
							</section>

							<?php if ( ! $woo_unavailable ) : ?>
							<section id="woocommerce" class="aegis-ui-section">
								<?php
								$renderer->render_section_header(
									__( 'WooCommerce', 'aegis-dash' ),
									__( 'Optional storefront script cuts. Uses WooCommerce plugin detection (not the Integrations → WooCommerce toggle). Leave cart fragments on if a classic header mini-cart must update on every page. Targets classic script handles; block cart/mini-cart may not use wc-cart-fragments.', 'aegis-dash' ),
									true,
									'cart',
									'woocommerce',
									'woocommerce',
									false
								);
								?>

								<div class="aegis-ui-card aegis-ui-fields">
									<?php $renderer->render_block_feature_toggle( 'perf_woo_disable_cart_fragments', __( 'Disable Cart Fragments', 'aegis-dash' ), __( 'Stop loading cart-fragments AJAX outside shop, product, cart, checkout, and account pages.', 'aegis-dash' ), $options, 'cart', $woo_unavailable ); ?>
									<?php $renderer->render_block_feature_toggle( 'perf_woo_disable_assets_elsewhere', __( 'Disable Assets Elsewhere', 'aegis-dash' ), __( 'Dequeue WooCommerce scripts and styles on pages that are not shop, product, cart, checkout, or account.', 'aegis-dash' ), $options, 'performance', $woo_unavailable ); ?>
									<?php $renderer->render_block_feature_toggle( 'perf_woo_disable_password_strength', __( 'Limit Password Strength Meter', 'aegis-dash' ), __( 'Load the password strength script only on account and checkout form pages (not the order-received thank-you screen).', 'aegis-dash' ), $options, 'lock', $woo_unavailable ); ?>
								</div>
							

								<div class="aegis-ui-group-head">
									<h4><span class="dashicons dashicons-database"></span><span><?php esc_html_e( 'Store Data', 'aegis-dash' ); ?></span></h4>
									<p><?php esc_html_e( 'Order storage and background task records. WooCommerce keeps a record of every finished task, which can grow into a very large table.', 'aegis-dash' ); ?></p>
								</div>

								<div class="aegis-ui-card aegis-ui-fields">
									<?php
									$hpos_known = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' );
									$hpos_on    = $hpos_known && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
									?>
									<div class="aegis-ui-setting">
										<div class="aegis-ui-setting-main">
											<div class="aegis-ui-setting-icon"><span class="dashicons dashicons-cart"></span></div>
											<div class="aegis-ui-setting-text">
												<label><?php esc_html_e( 'High-Performance Order Storage', 'aegis-dash' ); ?></label>
												<p><?php esc_html_e( 'Keeps orders in their own tables, which makes order saving and the Orders screen faster. Switch it in WooCommerce after checking that your payment and shipping plugins support it.', 'aegis-dash' ); ?></p>
											</div>
										</div>
										<div class="aegis-ui-setting-control">
											<span class="aegis-ui-pill aegis-ui-pill--<?php echo $hpos_on ? 'ok' : 'info'; ?>"><?php echo $hpos_on ? esc_html__( 'On', 'aegis-dash' ) : esc_html__( 'Off', 'aegis-dash' ); ?></span>
											<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=advanced&section=features' ) ); ?>"><?php esc_html_e( 'Open WooCommerce Features', 'aegis-dash' ); ?></a>
										</div>
									</div>
									<?php
									$aegis_tuning_row(
										'as_retention_days',
										__( 'Keep Finished Task Records (days)', 'aegis-dash' ),
										__( 'How long Action Scheduler keeps records of finished and cancelled tasks before it deletes them, from 1 to 3650 days. Empty keeps its default of 30.', 'aegis-dash' ),
										'backup',
										$tuning['as_retention_days'],
										array(),
										'30'
									);
									?>
								</div>

								<div class="aegis-ui-group-head">
									<h4><span class="dashicons dashicons-admin-generic"></span><span><?php esc_html_e( 'Admin', 'aegis-dash' ); ?></span></h4>
									<p><?php esc_html_e( 'Lighter WooCommerce screens for shop managers.', 'aegis-dash' ); ?></p>
								</div>

								<div class="aegis-ui-card aegis-ui-fields">
									<div class="aegis-ui-setting">
										<div class="aegis-ui-setting-main">
											<div class="aegis-ui-setting-icon"><span class="dashicons dashicons-chart-bar"></span></div>
											<div class="aegis-ui-setting-text">
												<h3><?php esc_html_e( 'Turn Off WooCommerce Admin', 'aegis-dash' ); ?></h3>
												<p><?php esc_html_e( 'Removes the WooCommerce Home, Analytics, and marketing screens and the scripts behind them, which makes the WooCommerce admin load faster. Orders, products, and settings keep working. Turn it off again to get Analytics back.', 'aegis-dash' ); ?></p>
											</div>
										</div>
										<label class="aegis-ui-switch">
											<input type="checkbox" data-tuning="woo_admin_off" aria-label="<?php esc_attr_e( 'Turn Off WooCommerce Admin', 'aegis-dash' ); ?>" <?php checked( '1' === $tuning['woo_admin_off'] ); ?>>
											<span></span>
										</label>
									</div>
								</div>
							</section>
							<?php endif; ?>

							<div class="aegis-ui-savebar">
								<?php submit_button( __( 'Save Settings', 'aegis-dash' ), 'primary', 'submit', false ); ?>
							</div>
						</div>
					</div>
				</form>
			</div>
