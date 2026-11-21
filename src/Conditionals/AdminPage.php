<?php
/**
 * Conditionals admin dashboard page.
 *
 * @package Aegis\Plugin\Conditionals
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Conditionals;

use function __;
use function add_action;
use function add_filter;
use function add_submenu_page;
use function admin_url;
use function class_exists;
use function do_action;
use function esc_html_e;
use function register_setting;
use function settings_fields;
use function submit_button;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the Conditionals admin page.
 */
final class AdminPage {

	/**
	 * Theme admin renderer for shared UI helpers (lazy-loaded after theme bootstrap).
	 *
	 * @var \Aegis\Plugin\Admin\Renderer|null
	 */
	private $renderer = null;

	/**
	 * Settings AJAX controller.
	 *
	 * @var SettingsController
	 */
	private SettingsController $controller;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->controller = new SettingsController();
	}

	/**
	 * Theme admin renderer for toggles, toolbar, and section headers.
	 *
	 * @return \Aegis\Plugin\Admin\Renderer
	 */
	private function renderer(): \Aegis\Plugin\Admin\Renderer {
		if ( null === $this->renderer ) {
			$this->renderer = new \Aegis\Plugin\Admin\Renderer();
		}

		return $this->renderer;
	}

	/**
	 * Register hooks.
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'update_option_' . Settings::OPTION, array( $this, 'flush_dependent_caches' ) );
		add_action( 'add_option_' . Settings::OPTION, array( $this, 'flush_dependent_caches' ) );
		add_action( 'wp_ajax_aegis_save_settings', array( $this->controller, 'ajax_save_settings' ) );
		add_filter( 'aegis_admin_tabs', array( $this, 'register_admin_tab' ) );
	}

	/**
	 * Register the Conditionals admin tab.
	 *
	 * @param array<string, array{label: string, url: string}> $tabs Registered tabs.
	 * @return array<string, array{label: string, url: string}>
	 */
	public function register_admin_tab( array $tabs ): array {
		$tabs['conditional-logic'] = array(
			'label' => __( 'Conditionals', 'aegis-dash' ),
			'url'   => admin_url( 'admin.php?page=aegis-settings' ),
		);

		return $tabs;
	}

	/**
	 * Register hidden Conditionals submenu.
	 */
	public function register_menu(): void {
		add_submenu_page(
			'aegis-dashboard',
			__( 'Conditionals', 'aegis-dash' ),
			__( 'Conditionals', 'aegis-dash' ),
			'manage_options',
			'aegis-settings',
			array( $this, 'render' )
		);
	}

	/**
	 * Register conditional logic settings with WordPress.
	 */
	public function register_settings(): void {
		register_setting(
			'aegis_conditional_logic_group',
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::DEFAULTS,
			)
		);
	}

	/**
	 * Drop in-request settings and hook-pattern HTML caches after extras change.
	 */
	public function flush_dependent_caches(): void {
		Settings::flush_cache();

		if ( class_exists( '\Aegis\Pro\HookPatternsRenderer' ) ) {
			( new \Aegis\Pro\HookPatternsRenderer() )->clear_all_caches();
		}
	}

	/**
	 * Render the Conditionals admin page.
	 */
	public function render(): void {
		$options = Settings::get_settings();
		?>
		<div class="wrap aegis-admin-page">
			<?php do_action( 'aegis_admin_before_conditionals_page' ); ?>

			<div class="aegis-ui-frame">
				<h1 class="screen-reader-text"><?php esc_html_e( 'Conditionals', 'aegis-dash' ); ?></h1>

				<?php $this->renderer()->render_toolbar( 'conditionals' ); ?>

				<form method="post" action="#" class="aegis-ui-canvas aegis-settings-form">
					<?php settings_fields( 'aegis_conditional_logic_group' ); ?>

					<div class="aegis-ui-split">
						<nav class="aegis-ui-subnav">
							<a href="#visibility" class="aegis-ui-subnav-item is-active">
								<span class="dashicons dashicons-visibility"></span>
								<?php esc_html_e( 'Visibility', 'aegis-dash' ); ?>
							</a>
							<a href="#accessibility" class="aegis-ui-subnav-item">
								<span class="dashicons dashicons-universal-access"></span>
								<?php esc_html_e( 'Accessibility', 'aegis-dash' ); ?>
							</a>
							<a href="#user" class="aegis-ui-subnav-item">
								<span class="dashicons dashicons-admin-users"></span>
								<?php esc_html_e( 'User', 'aegis-dash' ); ?>
							</a>
							<a href="#schedule" class="aegis-ui-subnav-item">
								<span class="dashicons dashicons-calendar-alt"></span>
								<?php esc_html_e( 'Schedule', 'aegis-dash' ); ?>
							</a>
							<a href="#image-source" class="aegis-ui-subnav-item">
								<span class="dashicons dashicons-format-image"></span>
								<?php esc_html_e( 'Image Source', 'aegis-dash' ); ?>
							</a>
						</nav>

					<div class="aegis-ui-sections">
						<section id="visibility" class="aegis-ui-section is-active">
							<?php $this->renderer()->render_section_header( __( 'Visibility Controls', 'aegis-dash' ), __( 'Control block visibility based on screen size, request context, location, and post meta.', 'aegis-dash' ) ); ?>
							<div class="aegis-ui-card aegis-ui-fields">
								<?php $this->renderer()->render_toggle( 'visibility', 'screen_size', __( 'Screen Size', 'aegis-dash' ), __( 'Hide blocks on mobile, tablet, or desktop.', 'aegis-dash' ), $options, 'smartphone', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'visibility', 'custom_breakpoints', __( 'Custom Breakpoints', 'aegis-dash' ), __( 'Hide blocks below or above a custom pixel width.', 'aegis-dash' ), $options, 'editor-expand', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'visibility', 'page_type', __( 'Page Type', 'aegis-dash' ), __( 'Show or hide blocks on the front page, blog, singular, archive, search, or 404.', 'aegis-dash' ), $options, 'admin-home', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'visibility', 'browser_device', __( 'Browser & Device', 'aegis-dash' ), __( 'Target specific browsers and devices.', 'aegis-dash' ), $options, 'desktop', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'visibility', 'lockdown', __( 'Lockdown', 'aegis-dash' ), __( 'Hide blocks from all users on the frontend (draft mode).', 'aegis-dash' ), $options, 'lock', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'visibility', 'query_string', __( 'URL Query String', 'aegis-dash' ), __( 'Show or hide blocks based on URL query parameters.', 'aegis-dash' ), $options, 'admin-links', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'pro_conditions', 'cookie', __( 'Cookie', 'aegis-dash' ), __( 'Show or hide blocks based on browser cookie values.', 'aegis-dash' ), $options, 'info-outline', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'pro_conditions', 'referral', __( 'Referral Source', 'aegis-dash' ), __( 'Show or hide blocks based on the referring domain.', 'aegis-dash' ), $options, 'share', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'pro_conditions', 'advanced_location', __( 'Advanced Location', 'aegis-dash' ), __( 'Show or hide blocks by post type, post IDs, taxonomy terms, URL path, or archive type.', 'aegis-dash' ), $options, 'location-alt', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'pro_conditions', 'post_meta', __( 'Post Meta', 'aegis-dash' ), __( 'Show or hide blocks based on raw post meta key/value.', 'aegis-dash' ), $options, 'admin-post', Settings::OPTION ); ?>
							</div>
						</section>

						<section id="accessibility" class="aegis-ui-section">
							<?php $this->renderer()->render_section_header( __( 'Accessibility Controls', 'aegis-dash' ), __( 'Respect user accessibility preferences.', 'aegis-dash' ) ); ?>
							<div class="aegis-ui-card aegis-ui-fields">
								<?php $this->renderer()->render_toggle( 'accessibility', 'reduced_motion', __( 'Reduced Motion', 'aegis-dash' ), __( 'Hide content for users who prefer reduced motion.', 'aegis-dash' ), $options, 'controls-pause', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'accessibility', 'screen_reader_only', __( 'Screen Reader Only', 'aegis-dash' ), __( 'Make content visible only to screen readers.', 'aegis-dash' ), $options, 'megaphone', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'accessibility', 'color_scheme', __( 'Color Scheme', 'aegis-dash' ), __( 'Hide blocks when the site toggle, theme default, or operating system is in light or dark mode.', 'aegis-dash' ), $options, 'art', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'accessibility', 'high_contrast', __( 'High Contrast', 'aegis-dash' ), __( 'Hide content when the user prefers more contrast.', 'aegis-dash' ), $options, 'admin-appearance', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'accessibility', 'forced_colors', __( 'Forced Colors', 'aegis-dash' ), __( 'Hide content when forced colors are active, including Windows High Contrast.', 'aegis-dash' ), $options, 'color-picker', Settings::OPTION ); ?>
							</div>
						</section>

						<section id="user" class="aegis-ui-section">
							<?php $this->renderer()->render_section_header( __( 'User Controls', 'aegis-dash' ), __( 'Control visibility based on login state, role, capability, specific users, and user meta.', 'aegis-dash' ) ); ?>
							<div class="aegis-ui-card aegis-ui-fields">
								<?php $this->renderer()->render_toggle( 'user', 'user_status', __( 'User Status', 'aegis-dash' ), __( 'Show content to logged-in or logged-out users.', 'aegis-dash' ), $options, 'admin-users', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'user', 'user_role', __( 'User Role', 'aegis-dash' ), __( 'Show content to specific user roles.', 'aegis-dash' ), $options, 'groups', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'user', 'user_capability', __( 'User Capability', 'aegis-dash' ), __( 'Match a primitive capability slug such as edit_posts (is / is not). Object caps like edit_post need a post ID and will not match.', 'aegis-dash' ), $options, 'unlock', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'visibility', 'specific_users', __( 'Specific Users', 'aegis-dash' ), __( 'Show or hide blocks for specific user IDs.', 'aegis-dash' ), $options, 'id', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'pro_conditions', 'user_meta', __( 'User Meta', 'aegis-dash' ), __( 'Show or hide blocks based on current user meta key/value.', 'aegis-dash' ), $options, 'id-alt', Settings::OPTION ); ?>
							</div>
						</section>

						<section id="schedule" class="aegis-ui-section">
							<?php $this->renderer()->render_section_header( __( 'Schedule Controls', 'aegis-dash' ), __( 'Control visibility based on date, time, weekdays, and timezone.', 'aegis-dash' ) ); ?>
							<div class="aegis-ui-card aegis-ui-fields">
								<?php $this->renderer()->render_toggle( 'schedule', 'date_time', __( 'Date & Time', 'aegis-dash' ), __( 'Show content between a start and end date/time.', 'aegis-dash' ), $options, 'clock', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'schedule', 'days_of_week', __( 'Days of Week', 'aegis-dash' ), __( 'Limit visibility to selected weekdays.', 'aegis-dash' ), $options, 'calendar-alt', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'schedule', 'time_range', __( 'Daily Time Range', 'aegis-dash' ), __( 'Limit visibility to a daily start/end time. Overnight ranges (end before start) are supported.', 'aegis-dash' ), $options, 'clock', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'schedule', 'timezone', __( 'Timezone', 'aegis-dash' ), __( 'Evaluate Date & Time, daily range, and weekdays in a chosen timezone. The site timezone is used when the field is empty.', 'aegis-dash' ), $options, 'admin-site-alt3', Settings::OPTION ); ?>
							</div>
						</section>

						<section id="image-source" class="aegis-ui-section">
							<?php $this->renderer()->render_section_header( __( 'Image Source Order', 'aegis-dash' ), __( 'Choose which image to display in Post Featured Image blocks instead of the default featured image.', 'aegis-dash' ) ); ?>
							<div class="aegis-ui-card aegis-ui-fields">
								<?php $this->renderer()->render_toggle( 'image_source', 'image_source_order', __( 'Content Image', 'aegis-dash' ), __( 'Use an image from post content by position, with fallback chain support.', 'aegis-dash' ), $options, 'format-image', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'image_source', 'acf', __( 'ACF Image Field', 'aegis-dash' ), __( 'Use an Advanced Custom Fields image field as the featured image source.', 'aegis-dash' ), $options, 'database', Settings::OPTION ); ?>
								<?php $this->renderer()->render_toggle( 'image_source', 'metabox', __( 'Meta Box Image Field', 'aegis-dash' ), __( 'Use a Meta Box image field as the featured image source.', 'aegis-dash' ), $options, 'archive', Settings::OPTION ); ?>
							</div>
						</section>

						<?php do_action( 'aegis_admin_conditionals_sections' ); ?>

						<div class="aegis-ui-savebar">
							<?php submit_button( __( 'Save Settings', 'aegis-dash' ), 'primary', 'submit', false ); ?>
						</div>
					</div>
				</div>
			</form>
		</div>
	</div>
		<?php
	}
}
