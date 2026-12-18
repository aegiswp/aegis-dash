<?php
/**
 * BunnyCDN connector settings section.
 *
 * @package Aegis\Plugin\Connectors
 * @var array<string, bool>              $options
 * @var array<string, string>            $bunnycdn_settings
 * @var \Aegis\Plugin\Admin\Renderer     $renderer
 */

declare( strict_types=1 );

use Aegis\Plugin\Integrations\Settings;
use Aegis\Plugin\Integrations\Secrets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
							<section id="bunnycdn" class="aegis-ui-section is-active">
								<?php $renderer->render_section_header( __( 'BunnyCDN', 'aegis-dash' ), __( 'Stream hosting and CDN credentials for the Video block.', 'aegis-dash' ), false, 'cloud', '', 'bunnycdn' ); ?>

								<?php
								$has_pro   = $renderer->is_aegis_pro_active();
								$parent_on = ! empty( $options['bunny_cdn'] );
								$extras    = array(
									'bunny_cdn_stream_library'   => array(
										'label' => __( 'Stream Library', 'aegis-dash' ),
										'desc'  => __( 'Browse and select videos from your BunnyCDN Stream library in the block editor.', 'aegis-dash' ),
										'icon'  => 'video-alt3',
									),
									'bunny_cdn_direct_upload'    => array(
										'label' => __( 'Direct Upload', 'aegis-dash' ),
										'desc'  => __( 'Upload videos directly to BunnyCDN Stream from the block editor.', 'aegis-dash' ),
										'icon'  => 'upload',
									),
									'bunny_cdn_hls_streaming'    => array(
										'label' => __( 'HLS Streaming', 'aegis-dash' ),
										'desc'  => __( 'Adaptive bitrate HLS playback with quality switching. When off, the Stream iframe embed is used.', 'aegis-dash' ),
										'icon'  => 'controls-play',
									),
									'bunny_cdn_ai_transcription' => array(
										'label' => __( 'AI Transcription', 'aegis-dash' ),
										'desc'  => __( 'Automatic video transcription and captions powered by BunnyCDN Transcribe AI.', 'aegis-dash' ),
										'icon'  => 'text',
									),
									'bunny_cdn_video_thumbnails' => array(
										'label' => __( 'Video Thumbnails', 'aegis-dash' ),
										'desc'  => __( 'Use BunnyCDN-generated poster thumbnails on Stream video players.', 'aegis-dash' ),
										'icon'  => 'format-image',
									),
								);
								?>

								<div class="aegis-ui-card aegis-ui-fields">
									<?php $renderer->render_integration_toggle( 'bunny_cdn', __( 'BunnyCDN', 'aegis-dash' ), __( 'Enable BunnyCDN Stream integration for the Video block.', 'aegis-dash' ), $options, '', 'cloud', Settings::OPTION, 'bunnycdn' ); ?>

									<?php
									foreach ( $extras as $extra_key => $extra_meta ) :
										$extra_locked  = ! $has_pro || ! $parent_on;
										$extra_checked = ! $extra_locked && ! empty( $options[ $extra_key ] );
										$card_class    = 'aegis-ui-setting';
										if ( $extra_locked ) {
											$card_class .= ! $has_pro ? ' is-pro is-disabled' : ' is-disabled';
										}
										?>
									<div class="<?php echo esc_attr( $card_class ); ?>">
										<div class="aegis-ui-setting-main">
											<div class="aegis-ui-setting-icon">
												<span class="dashicons dashicons-<?php echo esc_attr( $extra_meta['icon'] ); ?>"></span>
											</div>
											<div class="aegis-ui-setting-text">
												<h3>
													<?php echo esc_html( $extra_meta['label'] ); ?>
													<?php if ( ! $has_pro ) : ?>
													<span class="aegis-pro-badge">
														<span class="dashicons dashicons-star-filled"></span>
														<?php esc_html_e( 'Pro', 'aegis-dash' ); ?>
													</span>
													<?php endif; ?>
												</h3>
												<p><?php echo esc_html( $extra_meta['desc'] ); ?></p>
											</div>
										</div>
										<label class="aegis-ui-switch">
											<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION . "[{$extra_key}]" ); ?>" value="1" <?php checked( $extra_checked ); ?> <?php disabled( $extra_locked ); ?>>
											<span></span>
										</label>
									</div>
									<?php endforeach; ?>
								</div>

								<!-- BunnyCDN API Configuration -->
								<div class="aegis-ui-card <?php echo ! $has_pro ? 'is-pro is-locked' : ''; ?>">
									<div class="aegis-ui-card-head">
										<div>
											<h3><span class="dashicons dashicons-admin-network"></span>
												<span><?php esc_html_e( 'BunnyCDN API', 'aegis-dash' ); ?></span></h3>
											<p><?php esc_html_e( 'Account credentials used to authenticate with BunnyCDN.', 'aegis-dash' ); ?></p>
										</div>
										<?php if ( ! $has_pro ) : ?>
										<span class="aegis-pro-badge">
											<span class="dashicons dashicons-lock"></span>
											<?php esc_html_e( 'Pro', 'aegis-dash' ); ?>
										</span>
										<?php endif; ?>
									</div>

									<div class="aegis-ui-fields">
									<!-- Account API Key -->
									<div class="aegis-ui-setting">
										<div class="aegis-ui-setting-main">
											<div class="aegis-ui-setting-icon">
												<span class="dashicons dashicons-admin-network"></span>
											</div>
											<div class="aegis-ui-setting-text">
												<label><?php esc_html_e( 'Account API Key', 'aegis-dash' ); ?></label>
												<p><?php esc_html_e( 'Found in your BunnyCDN dashboard under Account → API.', 'aegis-dash' ); ?></p>
											</div>
										</div>
										<div class="aegis-ui-setting-control">
											<input type="password" autocomplete="new-password" 
												name="<?php echo esc_attr( Settings::BUNNYCDN_OPTION . '[api_key]' ); ?>" 
												value="<?php echo esc_attr( Secrets::mask( $bunnycdn_settings['api_key'] ) ); ?>" 
												class="aegis-bunnycdn-field"
												placeholder="<?php esc_attr_e( 'Enter API Key', 'aegis-dash' ); ?>"
												<?php disabled( ! $has_pro ); ?>>
										</div>
									</div>
									</div>

									<div class="aegis-ui-group-head">
										<h4><span class="dashicons dashicons-performance"></span>
												<span><?php esc_html_e( 'CDN Settings', 'aegis-dash' ); ?></span></h4>
										<p><?php esc_html_e( 'Pull zone name, public hostname, and private URL token key.', 'aegis-dash' ); ?></p>
									</div>

									<div class="aegis-ui-fields">
									<!-- Pull Zone -->
									<div class="aegis-ui-setting">
										<div class="aegis-ui-setting-main">
											<div class="aegis-ui-setting-icon">
												<span class="dashicons dashicons-networking"></span>
											</div>
											<div class="aegis-ui-setting-text">
												<label><?php esc_html_e( 'Pull Zone Name', 'aegis-dash' ); ?></label>
												<p><?php esc_html_e( 'The name of your CDN pull zone.', 'aegis-dash' ); ?></p>
											</div>
										</div>
										<div class="aegis-ui-setting-control">
											<input type="text" 
												name="<?php echo esc_attr( Settings::BUNNYCDN_OPTION . '[cdn_pullzone]' ); ?>" 
												value="<?php echo esc_attr( $bunnycdn_settings['cdn_pullzone'] ); ?>" 
												class="aegis-bunnycdn-field"
												placeholder="<?php esc_attr_e( 'my-pullzone', 'aegis-dash' ); ?>"
												<?php disabled( ! $has_pro ); ?>>
										</div>
									</div>

									<!-- CDN Hostname -->
									<div class="aegis-ui-setting">
										<div class="aegis-ui-setting-main">
											<div class="aegis-ui-setting-icon">
												<span class="dashicons dashicons-admin-site-alt3"></span>
											</div>
											<div class="aegis-ui-setting-text">
												<label><?php esc_html_e( 'CDN Hostname', 'aegis-dash' ); ?></label>
												<p><?php esc_html_e( 'Your CDN hostname or custom domain.', 'aegis-dash' ); ?></p>
											</div>
										</div>
										<div class="aegis-ui-setting-control">
											<input type="text" 
												name="<?php echo esc_attr( Settings::BUNNYCDN_OPTION . '[cdn_hostname]' ); ?>" 
												value="<?php echo esc_attr( $bunnycdn_settings['cdn_hostname'] ); ?>" 
												class="aegis-bunnycdn-field"
												placeholder="<?php esc_attr_e( 'cdn.example.com', 'aegis-dash' ); ?>"
												<?php disabled( ! $has_pro ); ?>>
										</div>
									</div>

									<!-- CDN Token Authentication Key -->
									<div class="aegis-ui-setting">
										<div class="aegis-ui-setting-main">
											<div class="aegis-ui-setting-icon">
												<span class="dashicons dashicons-lock"></span>
											</div>
											<div class="aegis-ui-setting-text">
												<label><?php esc_html_e( 'Token Authentication Key', 'aegis-dash' ); ?></label>
												<p><?php esc_html_e( 'Pull zone URL token authentication key for private Stream playback. Found under CDN → Pull Zone → Security.', 'aegis-dash' ); ?></p>
											</div>
										</div>
										<div class="aegis-ui-setting-control">
											<input type="password" autocomplete="new-password" 
												name="<?php echo esc_attr( Settings::BUNNYCDN_OPTION . '[cdn_token_auth_key]' ); ?>" 
												value="<?php echo esc_attr( Secrets::mask( $bunnycdn_settings['cdn_token_auth_key'] ?? '' ) ); ?>" 
												class="aegis-bunnycdn-field"
												placeholder="<?php esc_attr_e( 'Enter Token Auth Key', 'aegis-dash' ); ?>"
												<?php disabled( ! $has_pro ); ?>>
										</div>
									</div>
									</div>

									<div class="aegis-ui-group-head">
										<h4><span class="dashicons dashicons-video-alt3"></span>
												<span><?php esc_html_e( 'Stream Settings', 'aegis-dash' ); ?></span></h4>
										<p><?php esc_html_e( 'Stream library ID, API key, and webhook secret.', 'aegis-dash' ); ?></p>
									</div>

									<div class="aegis-ui-fields">
									<!-- Stream Library ID -->
									<div class="aegis-ui-setting">
										<div class="aegis-ui-setting-main">
											<div class="aegis-ui-setting-icon">
												<span class="dashicons dashicons-id"></span>
											</div>
											<div class="aegis-ui-setting-text">
												<label><?php esc_html_e( 'Stream Library ID', 'aegis-dash' ); ?></label>
												<p><?php esc_html_e( 'Found in Stream → Library → API.', 'aegis-dash' ); ?></p>
											</div>
										</div>
										<div class="aegis-ui-setting-control">
											<input type="text" 
												name="<?php echo esc_attr( Settings::BUNNYCDN_OPTION . '[stream_library_id]' ); ?>" 
												value="<?php echo esc_attr( $bunnycdn_settings['stream_library_id'] ); ?>" 
												class="aegis-bunnycdn-field"
												placeholder="<?php esc_attr_e( '12345', 'aegis-dash' ); ?>"
												<?php disabled( ! $has_pro ); ?>>
										</div>
									</div>

									<!-- Stream API Key -->
									<div class="aegis-ui-setting">
										<div class="aegis-ui-setting-main">
											<div class="aegis-ui-setting-icon">
												<span class="dashicons dashicons-admin-network"></span>
											</div>
											<div class="aegis-ui-setting-text">
												<label><?php esc_html_e( 'Stream API Key', 'aegis-dash' ); ?></label>
												<p><?php esc_html_e( 'Stream library API key (AccessKey) for upload and library requests. Found in Stream → Library → API.', 'aegis-dash' ); ?></p>
											</div>
										</div>
										<div class="aegis-ui-setting-control">
											<input type="password" autocomplete="new-password" 
												name="<?php echo esc_attr( Settings::BUNNYCDN_OPTION . '[stream_api_key]' ); ?>" 
												value="<?php echo esc_attr( Secrets::mask( $bunnycdn_settings['stream_api_key'] ) ); ?>" 
												class="aegis-bunnycdn-field"
												placeholder="<?php esc_attr_e( 'Enter Stream API Key', 'aegis-dash' ); ?>"
												<?php disabled( ! $has_pro ); ?>>
										</div>
									</div>

									<!-- Webhook Secret -->
									<div class="aegis-ui-setting">
										<div class="aegis-ui-setting-main">
											<div class="aegis-ui-setting-icon">
												<span class="dashicons dashicons-shield"></span>
											</div>
											<div class="aegis-ui-setting-text">
												<label><?php esc_html_e( 'Webhook Signing Secret', 'aegis-dash' ); ?></label>
												<p><?php esc_html_e( 'Your Stream library Read-Only API key. Used to verify BunnyCDN HMAC webhook signatures (X-BunnyStream-Signature). Required for secure webhooks.', 'aegis-dash' ); ?></p>
											</div>
										</div>
										<div class="aegis-ui-setting-control">
											<input type="password" autocomplete="new-password" 
												name="<?php echo esc_attr( Settings::BUNNYCDN_OPTION . '[webhook_secret]' ); ?>" 
												value="<?php echo esc_attr( Secrets::mask( $bunnycdn_settings['webhook_secret'] ?? '' ) ); ?>" 
												class="aegis-bunnycdn-field"
												placeholder="<?php esc_attr_e( 'Enter Read-Only API Key', 'aegis-dash' ); ?>"
												<?php disabled( ! $has_pro ); ?>>
										</div>
									</div>

									<!-- Actions -->
									<div class="aegis-ui-card-foot">
										<?php if ( $has_pro ) : ?>
											<?php $has_api_key = ( $bunnycdn_settings['api_key'] ?? '' ) !== ''; ?>
										<button type="button" class="button aegis-test-bunnycdn" <?php disabled( ! $has_api_key ); ?>>
											<span class="dashicons dashicons-yes-alt"></span>
											<span class="aegis-button-label"><?php esc_html_e( 'Test Connection', 'aegis-dash' ); ?></span>
										</button>
											<?php if ( array_filter( array_intersect_key( $bunnycdn_settings, array_flip( array( 'api_key', 'stream_api_key', 'cdn_token_auth_key', 'storage_api_key', 'webhook_secret' ) ) ) ) ) : ?>
												<button type="button" class="button-link aegis-remove-keys" data-action="aegis_save_bunnycdn" data-fields=".aegis-bunnycdn-field" data-confirm="<?php esc_attr_e( 'Remove the stored BunnyCDN keys? This cannot be undone.', 'aegis-dash' ); ?>"><?php esc_html_e( 'Remove Keys', 'aegis-dash' ); ?></button>
											<?php endif; ?>
										<?php else : ?>
										<div class="aegis-ui-locked">
											<span class="dashicons dashicons-lock"></span>
											<?php esc_html_e( 'BunnyCDN API configuration requires Aegis Pro.', 'aegis-dash' ); ?>
										</div>
										<?php endif; ?>
									</div>
									</div>
								</div>
							</section>
