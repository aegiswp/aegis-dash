<?php
/**
 * Free-plugin License / Get Pro admin page markup, in the shared Aegis admin frame.
 *
 * @package Aegis\Plugin\License
 */

declare( strict_types=1 );

use Aegis\Plugin\Admin\UI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$purchase_url = 'https://www.atmostfear-entertainment.com/aegis/pro';
$plugins_url  = admin_url( 'plugins.php' );
$donate_url   = 'https://paypal.me/aedonation';

$features = array(
	array(
		'icon'  => 'visibility',
		'title' => __( 'Visibility Presets', 'aegis-dash' ),
		'desc'  => __( 'Save reusable visibility rule sets and apply them from any block.', 'aegis-dash' ),
	),
	array(
		'icon'  => 'layout',
		'title' => __( 'Hook Patterns', 'aegis-dash' ),
		'desc'  => __( 'Inject block layouts at theme and WordPress hooks.', 'aegis-dash' ),
	),
	array(
		'icon'  => 'video-alt3',
		'title' => __( 'Video Player Pro', 'aegis-dash' ),
		'desc'  => __( 'Chapters, analytics, BunnyCDN streaming, and LMS integrations.', 'aegis-dash' ),
	),
	array(
		'icon'  => 'lock',
		'title' => __( 'Advanced Conditionals', 'aegis-dash' ),
		'desc'  => __( 'Cookie, referral, ACF, Meta Box, post meta, and location-based visibility.', 'aegis-dash' ),
	),
	array(
		'icon'  => 'database',
		'title' => __( 'Query Loop Pro', 'aegis-dash' ),
		'desc'  => __( 'Advanced filtering, custom field queries, related posts, and AJAX pagination.', 'aegis-dash' ),
	),
	array(
		'icon'  => 'slides',
		'title' => __( 'Modal Pro', 'aegis-dash' ),
		'desc'  => __( 'Exit intent, scroll depth, time delay, auto close, show once, and device visibility.', 'aegis-dash' ),
	),
);

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape their arguments.
?>
			<div class="aegis-ui-frame aegis-license-frame">
				<h1 class="screen-reader-text"><?php esc_html_e( 'License', 'aegis-dash' ); ?></h1>

				<div class="aegis-ui-toolbar">
					<nav class="aegis-ui-tabs" aria-label="<?php esc_attr_e( 'License', 'aegis-dash' ); ?>">
						<span class="aegis-ui-tab is-active" aria-current="page">
							<?php echo UI::icon( 'admin-network' ); ?>
							<?php esc_html_e( 'Aegis Pro', 'aegis-dash' ); ?>
						</span>
					</nav>
					<div class="aegis-ui-toolbar-actions">
						<a class="button button-primary aegis-ui-btn" href="<?php echo esc_url( $purchase_url ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo UI::icon( 'cart' ); ?>
							<?php esc_html_e( 'Get Aegis Pro', 'aegis-dash' ); ?>
						</a>
					</div>
				</div>

				<div class="aegis-ui-canvas">
					<section class="aegis-ui-card">
						<div class="aegis-ui-card-head">
							<div>
								<h3>
									<?php echo UI::icon( 'admin-network' ); ?>
									<?php esc_html_e( 'Aegis Pro', 'aegis-dash' ); ?>
									<?php echo UI::pill( __( 'Not installed', 'aegis-dash' ), 'info' ); ?>
								</h3>
								<p><?php esc_html_e( 'Install and activate Aegis Pro to unlock Presets, Hook Patterns, and other Pro features. Enter your license key on this screen after Pro is active.', 'aegis-dash' ); ?></p>
							</div>
							<div class="aegis-ui-card-actions">
								<a class="button aegis-ui-btn" href="<?php echo esc_url( $plugins_url ); ?>"><?php esc_html_e( 'Open Plugins', 'aegis-dash' ); ?></a>
							</div>
						</div>
						<div class="aegis-ui-card-body">
							<p class="aegis-ui-muted"><?php esc_html_e( 'Aegis Pro extends every block with advanced features, integrations, and professional tools.', 'aegis-dash' ); ?></p>
						</div>
					</section>

					<ul class="aegis-ui-tiles" aria-label="<?php esc_attr_e( 'What Aegis Pro adds', 'aegis-dash' ); ?>">
						<?php foreach ( $features as $feature ) : ?>
							<li class="aegis-ui-tile">
								<span class="aegis-ui-icon"><?php echo UI::icon( (string) $feature['icon'] ); ?></span>
								<span>
									<strong><?php echo esc_html( (string) $feature['title'] ); ?></strong>
									<small><?php echo esc_html( (string) $feature['desc'] ); ?></small>
								</span>
							</li>
						<?php endforeach; ?>
					</ul>

					<section class="aegis-ui-card">
						<div class="aegis-ui-card-head">
							<div>
								<h3><?php echo UI::icon( 'heart' ); ?><?php esc_html_e( 'Support open-source development', 'aegis-dash' ); ?></h3>
								<p><?php esc_html_e( 'Aegis is built and maintained by a small independent team. If a Pro license isn\'t in your budget right now, you can still support our work with a donation.', 'aegis-dash' ); ?></p>
							</div>
							<div class="aegis-ui-card-actions">
								<a class="button aegis-ui-btn" href="<?php echo esc_url( $donate_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Make a Donation', 'aegis-dash' ); ?></a>
							</div>
						</div>
					</section>
				</div>
			</div>
<?php
// phpcs:enable
