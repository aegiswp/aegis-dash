<?php
/**
 * Blocks admin dashboard page.
 *
 * @package Aegis\Plugin\Blocks
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Blocks;

use function __;
use function add_action;
use function add_filter;
use function add_submenu_page;
use function admin_url;
use function do_action;
use function strpos;
use function wp_create_nonce;
use function wp_localize_script;
use function wp_enqueue_style;
use function wp_enqueue_script;
use function plugins_url;
use function filemtime;
use function file_exists;
use function dirname;
use function esc_html__;
use function esc_html_e;
use function get_option;
use function register_setting;
use function settings_fields;
use function sprintf;
use function submit_button;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the Blocks admin page.
 */
final class AdminPage {

	/**
	 * Shared admin page renderer.
	 *
	 * @var \Aegis\Plugin\Admin\Renderer|null
	 */
	private $renderer = null;

	/**
	 * Settings controller.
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
	 * Renderers.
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
	 * Initializes.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'wp_ajax_aegis_save_blocks', array( $this->controller, 'ajax_save_blocks' ) );
		add_action( 'wp_ajax_aegis_toggle_block', array( $this->controller, 'ajax_toggle_block' ) );
		add_action( 'wp_ajax_aegis_toggle_addon', array( $this->controller, 'ajax_toggle_addon' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_dashboard_blocks' ), 20 );
		add_filter( 'aegis_admin_tabs', array( $this, 'register_admin_tab' ) );
	}

	/**
	 * Loads the script and styles for the Blocks tab on the Dashboard.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue_dashboard_blocks( string $hook_suffix ): void {
		if ( false === strpos( $hook_suffix, 'aegis-dashboard' ) ) {
			return;
		}

		$dir = dirname( __DIR__, 2 ) . '/assets/admin/';
		$js  = $dir . 'blocks-overview.js';
		$css = $dir . 'blocks-overview.css';

		wp_enqueue_style(
			'aegis-blocks-overview',
			plugins_url( 'assets/admin/blocks-overview.css', \Aegis\Plugin\FILE ),
			array(),
			file_exists( $css ) ? (string) filemtime( $css ) : \Aegis\Plugin\VERSION
		);
		wp_enqueue_script(
			'aegis-blocks-overview',
			plugins_url( 'assets/admin/blocks-overview.js', \Aegis\Plugin\FILE ),
			array( 'jquery' ),
			file_exists( $js ) ? (string) filemtime( $js ) : \Aegis\Plugin\VERSION,
			true
		);
		wp_localize_script(
			'aegis-blocks-overview',
			'aegisBlocksOverview',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'aegis_settings_nonce' ),
				'i18n'    => array(
					'off'        => __( 'Off', 'aegis-dash' ),
					'needsPro'   => __( 'Needs Aegis Pro', 'aegis-dash' ),
					/* translators: 1: features on, 2: features available */
					'partial'    => __( '%1$d of %2$d features on', 'aegis-dash' ),
					/* translators: %2$d: features available */
					'all'        => __( 'All %2$d features on', 'aegis-dash' ),
					'error'      => __( 'Could not change the block. Try again.', 'aegis-dash' ),
					'addonError' => __( 'Could not change the add-on. Try again.', 'aegis-dash' ),
				),
			)
		);
	}

	/**
	 * Registers admin tab.
	 *
	 * @param array<string, array{label: string, url: string}> $tabs Registered tabs.
	 * @return array<string, array{label: string, url: string}>
	 */
	public function register_admin_tab( array $tabs ): array {
		$tabs['blocks'] = array(
			'label' => __( 'Blocks', 'aegis-dash' ),
			'url'   => admin_url( 'admin.php?page=aegis-blocks' ),
		);

		return $tabs;
	}

	/**
	 * Registers menu.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		add_submenu_page(
			'aegis-dashboard',
			__( 'Blocks', 'aegis-dash' ),
			__( 'Blocks', 'aegis-dash' ),
			'manage_options',
			'aegis-blocks',
			array( $this, 'render' )
		);
	}

	/**
	 * Registers settings.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			'aegis_blocks_group',
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::DEFAULTS,
			)
		);
	}

	/**
	 * Renders.
	 *
	 * @return void
	 */
	public function render(): void {
		$options = Settings::get_settings();
		?>
				<div class="wrap aegis-admin-page">
					<?php do_action( 'aegis_admin_before_blocks_page' ); ?>
		
					<div class="aegis-ui-frame">
						<h1 class="screen-reader-text"><?php esc_html_e( 'Blocks', 'aegis-dash' ); ?></h1>
		
						<?php $this->renderer()->render_toolbar( 'blocks' ); ?>
		
						<form method="post" action="#" class="aegis-ui-canvas aegis-settings-form aegis-blocks-form">
							<?php settings_fields( 'aegis_blocks_group' ); ?>
		
							<div class="aegis-ui-split">
								<nav class="aegis-ui-subnav">
									<a href="#accordion" class="aegis-ui-subnav-item is-active">
										<span class="dashicons dashicons-list-view"></span>
										<?php esc_html_e( 'Accordion', 'aegis-dash' ); ?>
									</a>
									<a href="#code" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-editor-code"></span>
										<?php esc_html_e( 'Code', 'aegis-dash' ); ?>
									</a>
									<a href="#countdown" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-clock"></span>
										<?php esc_html_e( 'Countdown', 'aegis-dash' ); ?>
									</a>
									<a href="#counter" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-editor-ol"></span>
										<?php esc_html_e( 'Counter', 'aegis-dash' ); ?>
									</a>
									<a href="#icon" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-star-filled"></span>
										<?php esc_html_e( 'Icon', 'aegis-dash' ); ?>
									</a>
									<a href="#image-compare" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-image-flip-horizontal"></span>
										<?php esc_html_e( 'Compare', 'aegis-dash' ); ?>
									</a>
									<a href="#image-lightbox" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-format-image"></span>
										<?php esc_html_e( 'Lightbox', 'aegis-dash' ); ?>
									</a>
									<a href="#map" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-location"></span>
										<?php esc_html_e( 'Map', 'aegis-dash' ); ?>
									</a>
									<a href="#marquee" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-minus"></span>
										<?php esc_html_e( 'Marquee', 'aegis-dash' ); ?>
									</a>
									<a href="#modal" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-editor-expand"></span>
										<?php esc_html_e( 'Modal', 'aegis-dash' ); ?>
									</a>
									<a href="#newsletter" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-email-alt"></span>
										<?php esc_html_e( 'Newsletter', 'aegis-dash' ); ?>
									</a>
									<a href="#query-loop" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-database"></span>
										<?php esc_html_e( 'Query Loop', 'aegis-dash' ); ?>
									</a>
									<a href="#related-posts" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-admin-links"></span>
										<?php esc_html_e( 'Related Posts', 'aegis-dash' ); ?>
									</a>
									<a href="#slider" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-slides"></span>
										<?php esc_html_e( 'Slider', 'aegis-dash' ); ?>
									</a>
									<a href="#svg" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-superhero-alt"></span>
										<?php esc_html_e( 'SVG', 'aegis-dash' ); ?>
									</a>
									<a href="#toggle" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-arrow-down-alt2"></span>
										<?php esc_html_e( 'Toggle', 'aegis-dash' ); ?>
									</a>
									<a href="#global-styles" class="aegis-ui-subnav-item">
										<span class="dashicons dashicons-screenoptions"></span>
										<?php esc_html_e( 'Utilities', 'aegis-dash' ); ?>
									</a>
								</nav>
		
								<div class="aegis-ui-sections">
									<!-- Accordion Section -->
									<section id="accordion" class="aegis-ui-section is-active">
										<?php $this->renderer()->render_section_header( __( 'Accordion Block', 'aegis-dash' ), __( 'List block variation that transforms lists into semantic accordions.', 'aegis-dash' ), true, 'list-view' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'accordion_open_first', __( 'Open First Item', 'aegis-dash' ), __( 'Automatically expand the first accordion item on load.', 'aegis-dash' ), $options, 'arrow-down-alt2' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'accordion_open_all', __( 'Open All Items', 'aegis-dash' ), __( 'Expand all accordion items by default.', 'aegis-dash' ), $options, 'editor-expand' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'accordion_icon', __( 'Toggle Icon', 'aegis-dash' ), __( 'Show expand/collapse icon indicator.', 'aegis-dash' ), $options, 'plus-alt' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'accordion_border', __( 'Border Separator', 'aegis-dash' ), __( 'Show border separator between title and content.', 'aegis-dash' ), $options, 'minus' ); ?>
												<?php
												$seo_faq  = \Aegis\Plugin\Settings\Repository::is_schema_delegated_to_seo( 'faq' );
												$faq_desc = $seo_faq
													? $this->seo_delegation_description( 'faq' )
													: __( 'Add FAQPage structured data markup for SEO.', 'aegis-dash' );
												$this->renderer()->render_block_feature_toggle( 'accordion_faq_schema', __( 'FAQ Schema', 'aegis-dash' ), $faq_desc, $options, 'editor-help', false, $seo_faq );
												?>
												<?php $this->renderer()->render_block_feature_toggle( 'accordion_single_open', __( 'Single Open Mode', 'aegis-dash' ), __( 'Close other items when one is opened.', 'aegis-dash' ), $options, 'controls-repeat', true ); ?>
											</div>
										</div>
									</section>
		
									<!-- Code Section -->
									<section id="code" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Code Block', 'aegis-dash' ), __( 'Site-wide defaults for the core Code block. A block\'s own settings in the editor always win.', 'aegis-dash' ), true, 'editor-code' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'code_copy_button', __( 'Copy Button', 'aegis-dash' ), __( 'Show a Copy to Clipboard button on code blocks. Off: no button unless a block turns it on.', 'aegis-dash' ), $options, 'clipboard' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'code_line_numbers', __( 'Line Numbers', 'aegis-dash' ), __( 'Number the lines of code blocks by default.', 'aegis-dash' ), $options, 'editor-ol' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'code_syntax_highlight', __( 'Syntax Highlighting', 'aegis-dash' ), __( 'Colour code by language. Name the language on the block, or add a class such as language-php.', 'aegis-dash' ), $options, 'editor-code' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'code_wrap_lines', __( 'Wrap Long Lines', 'aegis-dash' ), __( 'Wrap long lines instead of scrolling sideways. Off: lines scroll horizontally.', 'aegis-dash' ), $options, 'editor-break' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'code_language_label', __( 'Language Label', 'aegis-dash' ), __( 'Show the language in a corner label. Add a class such as language-php to the block.', 'aegis-dash' ), $options, 'tag' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'code_collapse', __( 'Collapse Long Blocks', 'aegis-dash' ), __( 'Cut long code blocks off after 20 lines with a Show more button.', 'aegis-dash' ), $options, 'arrow-down-alt2', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'code_filename', __( 'Filename Bar', 'aegis-dash' ), __( 'Show a filename above the code. Start the block with a comment such as // file: functions.php.', 'aegis-dash' ), $options, 'media-code', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'code_highlight_lines', __( 'Highlight Lines', 'aegis-dash' ), __( 'Mark lines with a background. Add a comment line such as // highlight: 3,7-9 after the filename.', 'aegis-dash' ), $options, 'editor-underline', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'code_download', __( 'Download Button', 'aegis-dash' ), __( 'Add a button that saves the block as a file, named after the filename bar.', 'aegis-dash' ), $options, 'download', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'code_copy_position', __( 'Copy Button Position', 'aegis-dash' ), __( 'Move the copy button with the classes copy-left or copy-bottom on the block.', 'aegis-dash' ), $options, 'move', true ); ?>
											</div>
											<?php if ( \Aegis\Plugin\Integrations\CodeBlockPro::is_plugin_active() ) : ?>
												<p class="aegis-ui-muted"><?php esc_html_e( 'Code Block Pro has its own settings. Manage how Aegis works with it under Integrations.', 'aegis-dash' ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=aegis-integrations' ) ); ?>"><?php esc_html_e( 'Open Integrations', 'aegis-dash' ); ?></a></p>
											<?php endif; ?>
										</div>
									</section>

									<!-- Countdown Section -->
									<section id="countdown" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Countdown Block', 'aegis-dash' ), __( 'Countdown timer block that counts down to a specific date and time.', 'aegis-dash' ), true, 'clock' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'countdown_segments', __( 'Segment Toggles', 'aegis-dash' ), __( 'Show or hide individual segments (days, hours, minutes, seconds).', 'aegis-dash' ), $options, 'visibility' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'countdown_labels', __( 'Custom Labels', 'aegis-dash' ), __( 'Customize the text labels below each countdown segment.', 'aegis-dash' ), $options, 'editor-textcolor' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'countdown_separator', __( 'Separator Style', 'aegis-dash' ), __( 'Choose separator between segments: colon, dot, dash, or none.', 'aegis-dash' ), $options, 'minus' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'countdown_layout', __( 'Layout Options', 'aegis-dash' ), __( 'Switch between inline and stacked layout modes.', 'aegis-dash' ), $options, 'layout' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'countdown_expiry_message', __( 'Expiry Message', 'aegis-dash' ), __( 'Display a custom message when the countdown reaches zero.', 'aegis-dash' ), $options, 'warning' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'countdown_timezone', __( 'Timezone Control', 'aegis-dash' ), __( 'Choose between UTC and visitor local timezone.', 'aegis-dash' ), $options, 'admin-site-alt3' ); ?>
												<?php
												$seo_event  = \Aegis\Plugin\Settings\Repository::is_schema_delegated_to_seo( 'event' );
												$event_desc = $seo_event
													? $this->seo_delegation_description( 'event' )
													: __( 'Add Schema.org Event structured data for search engines.', 'aegis-dash' );
												$this->renderer()->render_block_feature_toggle( 'countdown_schema', __( 'Schema.org Event', 'aegis-dash' ), $event_desc, $options, 'editor-help', false, $seo_event );
												?>
												<?php $this->renderer()->render_block_feature_toggle( 'countdown_evergreen', __( 'Evergreen Countdown', 'aegis-dash' ), __( 'Each visitor gets their own countdown starting from their first visit.', 'aegis-dash' ), $options, 'backup', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'countdown_animation', __( 'Animation Styles', 'aegis-dash' ), __( 'Animate digit transitions when values change.', 'aegis-dash' ), $options, 'image-rotate', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'countdown_auto_restart', __( 'Auto-Restart', 'aegis-dash' ), __( 'Automatically restart the countdown after it expires.', 'aegis-dash' ), $options, 'controls-repeat', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'countdown_expiry_actions', __( 'Expiry Actions', 'aegis-dash' ), __( 'Perform actions when the countdown reaches zero (redirect, hide).', 'aegis-dash' ), $options, 'warning', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'countdown_urgency', __( 'Urgency Styling', 'aegis-dash' ), __( 'Change appearance when time is running low.', 'aegis-dash' ), $options, 'bell', true ); ?>
											</div>
										</div>
									</section>
		
									<!-- Counter Section -->
									<section id="counter" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Counter Block', 'aegis-dash' ), __( 'Paragraph block variation that animates numbers with counting effects.', 'aegis-dash' ), true, 'editor-ol' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'counter_prefix', __( 'Prefix Text', 'aegis-dash' ), __( 'Display text before the counter number (e.g. currency symbol).', 'aegis-dash' ), $options, 'editor-textcolor' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'counter_suffix', __( 'Suffix Text', 'aegis-dash' ), __( 'Display text after the counter number (e.g. percentage sign).', 'aegis-dash' ), $options, 'editor-textcolor' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'counter_delay', __( 'Start Delay', 'aegis-dash' ), __( 'Delay before the counting animation begins.', 'aegis-dash' ), $options, 'clock' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'counter_duration', __( 'Custom Duration', 'aegis-dash' ), __( 'Control the speed of the counting animation.', 'aegis-dash' ), $options, 'dashboard' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'counter_intersection', __( 'Scroll Trigger', 'aegis-dash' ), __( 'Start animation when the counter scrolls into view.', 'aegis-dash' ), $options, 'visibility', true ); ?>
											</div>
										</div>
									</section>
		
									<!-- Icon Section -->
									<section id="icon" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Icon Block', 'aegis-dash' ), __( 'Enhancements for the WordPress Icon block: Core Icon library collections, gradients, animation, custom SVG, gallery, and responsive sizing.', 'aegis-dash' ), true, 'star-filled' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'icon_gradient', __( 'Gradient Colors', 'aegis-dash' ), __( 'Apply gradient colors to icons using CSS mask technique.', 'aegis-dash' ), $options, 'art' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'icon_animation', __( 'Animations', 'aegis-dash' ), __( 'Add animation effects to icon elements.', 'aegis-dash' ), $options, 'image-rotate' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'icon_custom_svg', __( 'Custom SVG', 'aegis-dash' ), __( 'Paste custom SVG markup on the Icon block.', 'aegis-dash' ), $options, 'editor-code' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'icon_gallery', __( 'Icon Gallery', 'aegis-dash' ), __( 'Display every icon from the selected library set in a grid.', 'aegis-dash' ), $options, 'format-gallery' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'icon_responsive', __( 'Responsive Sizing', 'aegis-dash' ), __( 'Different icon sizes per breakpoint.', 'aegis-dash' ), $options, 'smartphone' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'icon_rest_api', __( 'REST API Endpoint', 'aegis-dash' ), __( 'Expose Aegis icon sets via REST for the button/tab picker. On WordPress 7.0 this also merges sets into the editor; WordPress 7.1+ registers collections on the Core Icon library.', 'aegis-dash' ), $options, 'rest-api', true ); ?>
											</div>
										</div>
									</section>
		
									<!-- Compare Section -->
									<section id="image-compare" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Compare Block', 'aegis-dash' ), __( 'Pro before/after image slider. Enabling any extra implies the block in the inserter. Saved blocks still render when extras are off.', 'aegis-dash' ), true, 'image-flip-horizontal' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'image_compare_orientation', __( 'Orientation', 'aegis-dash' ), __( 'Horizontal or vertical slider direction in the inspector.', 'aegis-dash' ), $options, 'image-flip-vertical', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'image_compare_labels', __( 'Before/After Labels', 'aegis-dash' ), __( 'Show and customize labels on the comparison slider, including show-on-hover.', 'aegis-dash' ), $options, 'editor-textcolor', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'image_compare_starting_point', __( 'Starting Position', 'aegis-dash' ), __( 'Set where the comparison handle starts (0–100%).', 'aegis-dash' ), $options, 'leftright', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'image_compare_hover_start', __( 'Slide on Hover', 'aegis-dash' ), __( 'Move the handle when the pointer enters the image.', 'aegis-dash' ), $options, 'universal-access', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'image_compare_handle', __( 'Circle Handle', 'aegis-dash' ), __( 'Use a circular handle instead of the default line.', 'aegis-dash' ), $options, 'image-filter', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'image_compare_smoothing', __( 'Smooth Motion', 'aegis-dash' ), __( 'Ease the handle as it moves. Off: library default (smooth, 100ms).', 'aegis-dash' ), $options, 'image-rotate', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'image_compare_fluid', __( 'Fluid Clip', 'aegis-dash' ), __( 'Clip the after image with CSS clip-path instead of a width crop.', 'aegis-dash' ), $options, 'leftright', true ); ?>
											</div>
										</div>
									</section>

									<!-- Lightbox Section -->
									<section id="image-lightbox" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Lightbox', 'aegis-dash' ), __( 'Enhances the native WordPress Image lightbox (Expand on click). Enable extras for grouped navigation, pinch/wheel zoom, thumbnail strips, and swipe.', 'aegis-dash' ), true, 'format-image' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'image_lightbox_gallery_nav', __( 'Gallery Navigation', 'aegis-dash' ), __( 'Navigate between images in the same group with prev/next arrows and keyboard.', 'aegis-dash' ), $options, 'arrow-left-alt2' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'image_lightbox_zoom', __( 'Zoom', 'aegis-dash' ), __( 'Double-click, scroll wheel, and pinch-to-zoom with pan support.', 'aegis-dash' ), $options, 'search' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'image_lightbox_thumbnails', __( 'Thumbnail Strip', 'aegis-dash' ), __( 'Show a thumbnail navigation strip for galleries with 4+ images.', 'aegis-dash' ), $options, 'format-gallery' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'image_lightbox_swipe', __( 'Swipe Gestures', 'aegis-dash' ), __( 'Navigate between images with touch swipe on mobile devices.', 'aegis-dash' ), $options, 'smartphone' ); ?>
											</div>
										</div>
									</section>
		
									<!-- Map Section -->
									<section id="map" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Map Block', 'aegis-dash' ), __( 'Google Maps and OpenStreetMap block with markers, styles, and interactive controls.', 'aegis-dash' ), true, 'location' ); ?>

										<div class="aegis-plugin-stack" id="map-google">
											<div class="aegis-ui-stack">
												<div class="aegis-ui-card aegis-ui-fields">
													<?php $this->renderer()->render_stack_header( __( 'Google Maps', 'aegis-dash' ), __( 'Styles, controls, and Pro map features for the Google Maps provider.', 'aegis-dash' ), 'location' ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_styles', __( 'Map Style Presets', 'aegis-dash' ), __( 'Silver, Dark, Retro, Night, and Aubergine styles, including the click-to-load preview.', 'aegis-dash' ), $options, 'art' ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_controls', __( 'Map Controls', 'aegis-dash' ), __( 'Zoom, map type, street view, fullscreen, scroll-wheel, and drag controls.', 'aegis-dash' ), $options, 'admin-settings' ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_directions', __( 'Directions', 'aegis-dash' ), __( 'Route directions with travel mode selector.', 'aegis-dash' ), $options, 'randomize', true ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_store_locator', __( 'Store Locator', 'aegis-dash' ), __( 'Search box and radius circle for nearby locations.', 'aegis-dash' ), $options, 'store', true ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_geolocation', __( 'Geolocation', 'aegis-dash' ), __( 'Show user current position on the map.', 'aegis-dash' ), $options, 'location', true ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_heatmap', __( 'Heatmap Layer', 'aegis-dash' ), __( 'Visualize density data on the map.', 'aegis-dash' ), $options, 'chart-area', true ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_drawing', __( 'Drawing Tools', 'aegis-dash' ), __( 'Polygon, circle, rectangle, and polyline overlays.', 'aegis-dash' ), $options, 'edit', true ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_kml_geojson', __( 'KML/GeoJSON Import', 'aegis-dash' ), __( 'Load external geographic data layers.', 'aegis-dash' ), $options, 'upload', true ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_dynamic_markers', __( 'Dynamic CPT Markers', 'aegis-dash' ), __( 'Pull markers from custom post types with lat/lng fields.', 'aegis-dash' ), $options, 'database', true ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_custom_styles', __( 'Custom Style JSON', 'aegis-dash' ), __( 'Paste a Google Maps style JSON array. Overrides presets, including the click-to-load preview.', 'aegis-dash' ), $options, 'editor-code', true ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_custom_icons', __( 'Custom Marker Icons', 'aegis-dash' ), __( 'Upload custom marker icons from the media library.', 'aegis-dash' ), $options, 'format-image', true ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_clustering', __( 'Marker Clustering', 'aegis-dash' ), __( 'Group nearby markers at lower zoom levels.', 'aegis-dash' ), $options, 'networking', true ); ?>
												</div>
												<div class="aegis-ui-notice aegis-ui-notice--info">
													<p>
														<strong><?php esc_html_e( 'Google Maps API', 'aegis-dash' ); ?></strong><br>
														<?php
														printf(
															/* translators: %s: link to Connectors page */
															esc_html__( 'Configure your Google Maps API key in %s.', 'aegis-dash' ),
															'<a href="' . esc_url( admin_url( 'admin.php?page=aegis-connectors#maps' ) ) . '">' . esc_html__( 'Connectors → Google Maps', 'aegis-dash' ) . '</a>'
														);
														?>
													</p>
												</div>
											</div>
										</div>

										<div class="aegis-plugin-stack" id="map-openstreetmap">
											<div class="aegis-ui-stack">
												<div class="aegis-ui-card aegis-ui-fields">
													<?php $this->renderer()->render_stack_header( __( 'OpenStreetMap', 'aegis-dash' ), __( 'Fallback when a Google Maps block has no API key. You can also set the block provider to OpenStreetMap directly.', 'aegis-dash' ), 'admin-site-alt3' ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_osm_fallback', __( 'OpenStreetMap Fallback', 'aegis-dash' ), __( 'Use OpenStreetMap when no Google Maps API key is configured.', 'aegis-dash' ), $options, 'admin-site-alt3' ); ?>
												</div>
											</div>
										</div>

										<div class="aegis-plugin-stack" id="map-shared">
											<div class="aegis-ui-stack">
												<div class="aegis-ui-card aegis-ui-fields">
													<?php $this->renderer()->render_stack_header( __( 'Shared', 'aegis-dash' ), __( 'Extras that apply regardless of map provider.', 'aegis-dash' ), 'admin-generic' ); ?>
													<?php $this->renderer()->render_block_feature_toggle( 'map_markers', __( 'Multiple Markers', 'aegis-dash' ), __( 'Add multiple markers with title and description info windows.', 'aegis-dash' ), $options, 'location-alt' ); ?>
													<?php
													$seo_local  = \Aegis\Plugin\Settings\Repository::is_schema_delegated_to_seo( 'local_business' );
													$local_desc = $seo_local
														? $this->seo_delegation_description( 'local_business' )
														: __( 'Auto-generate LocalBusiness structured data.', 'aegis-dash' );
													$this->renderer()->render_block_feature_toggle( 'map_schema', __( 'Schema.org Markup', 'aegis-dash' ), $local_desc, $options, 'admin-site-alt3', false, $seo_local );
													?>
												</div>
											</div>
										</div>
									</section>
		
									<!-- Marquee Section -->
									<section id="marquee" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Marquee Block', 'aegis-dash' ), __( 'Group block variation that creates CSS-powered infinite scrolling banners.', 'aegis-dash' ), true, 'minus' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'marquee_pause_hover', __( 'Pause on Hover', 'aegis-dash' ), __( 'Pause the scrolling animation on hover and focus. Off: animation keeps running.', 'aegis-dash' ), $options, 'controls-pause' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'marquee_direction', __( 'Direction Control', 'aegis-dash' ), __( 'Set scroll direction (left-to-right or right-to-left). Off: always forwards.', 'aegis-dash' ), $options, 'arrow-right-alt' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'marquee_speed', __( 'Speed Control', 'aegis-dash' ), __( 'Set loop duration in seconds (lower is faster). Off: 60s mobile / 90s desktop.', 'aegis-dash' ), $options, 'dashboard' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'marquee_repeat', __( 'Repeat Items', 'aegis-dash' ), __( 'Control how many times items are cloned for seamless looping. Off: clones twice.', 'aegis-dash' ), $options, 'controls-repeat' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'marquee_responsive_speed', __( 'Responsive Speed', 'aegis-dash' ), __( 'Separate desktop duration from the mobile speed control. Desktop is used from 782px wide.', 'aegis-dash' ), $options, 'smartphone', true ); ?>
											</div>
										</div>
									</section>
		
									<!-- Modal Section -->
									<section id="modal" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Modal Block', 'aegis-dash' ), __( 'Popup/modal block with various trigger types.', 'aegis-dash' ), true, 'editor-expand' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'modal_click', __( 'Button Trigger', 'aegis-dash' ), __( 'Open modal on button click.', 'aegis-dash' ), $options, 'button' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'modal_icon', __( 'Icon Trigger', 'aegis-dash' ), __( 'Open modal on icon click.', 'aegis-dash' ), $options, 'admin-customizer' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'modal_text', __( 'Text Trigger', 'aegis-dash' ), __( 'Open modal on text link click.', 'aegis-dash' ), $options, 'editor-textcolor' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'modal_image', __( 'Image Trigger', 'aegis-dash' ), __( 'Open modal on image click.', 'aegis-dash' ), $options, 'format-image' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'modal_offcanvas', __( 'Off-Canvas Modes', 'aegis-dash' ), __( 'Left, right off-canvas and bottom sheet styles.', 'aegis-dash' ), $options, 'align-pull-left' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'modal_fullscreen', __( 'Fullscreen Mode', 'aegis-dash' ), __( 'Full viewport modal style.', 'aegis-dash' ), $options, 'fullscreen-alt' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'modal_animations', __( 'Animations', 'aegis-dash' ), __( 'Fade, slide, and zoom. Off: no enter animation.', 'aegis-dash' ), $options, 'image-rotate' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'modal_exit_intent', __( 'Exit Intent', 'aegis-dash' ), __( 'Open modal when user moves to leave the page.', 'aegis-dash' ), $options, 'migrate', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'modal_scroll_depth', __( 'Scroll Depth', 'aegis-dash' ), __( 'Open modal after scrolling a percentage of the page.', 'aegis-dash' ), $options, 'sort', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'modal_time_delay', __( 'Time Delay', 'aegis-dash' ), __( 'Open modal after a specified time delay.', 'aegis-dash' ), $options, 'clock', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'modal_auto_close', __( 'Auto Close', 'aegis-dash' ), __( 'Automatically close modal after delay.', 'aegis-dash' ), $options, 'dismiss', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'modal_show_once', __( 'Show Once', 'aegis-dash' ), __( 'Remember if user has seen this modal.', 'aegis-dash' ), $options, 'hidden', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'modal_device_visibility', __( 'Device Visibility', 'aegis-dash' ), __( 'Show/hide on specific devices.', 'aegis-dash' ), $options, 'smartphone', true ); ?>
											</div>
										</div>
									</section>
		
									<!-- Newsletter Section -->
									<section id="newsletter" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Newsletter Block', 'aegis-dash' ), __( 'Search block variation that transforms the search form into a newsletter signup.', 'aegis-dash' ), true, 'email-alt' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'newsletter_email_validation', __( 'Email Validation', 'aegis-dash' ), __( 'Validate email format on the input field before submission.', 'aegis-dash' ), $options, 'shield' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'newsletter_success_message', __( 'Success Message', 'aegis-dash' ), __( 'Display a confirmation message after successful signup.', 'aegis-dash' ), $options, 'yes-alt' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'newsletter_placeholder', __( 'Custom Placeholder', 'aegis-dash' ), __( 'Set custom placeholder text for the email input field.', 'aegis-dash' ), $options, 'editor-textcolor' ); ?>
											</div>
										</div>
									</section>
		
									<!-- Query Loop Section -->
									<section id="query-loop" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Query Loop', 'aegis-dash' ), __( 'Advanced query parameters and layout controls for the Query Loop block.', 'aegis-dash' ), true, 'database' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_post_types', __( 'Multiple Post Types', 'aegis-dash' ), __( 'Query multiple post types in a single loop.', 'aegis-dash' ), $options, 'admin-post' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_taxonomy', __( 'Taxonomy Filtering', 'aegis-dash' ), __( 'Filter by categories, tags, and custom taxonomies.', 'aegis-dash' ), $options, 'tag' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_include_exclude', __( 'Include/Exclude Posts', 'aegis-dash' ), __( 'Manually select posts to include or exclude.', 'aegis-dash' ), $options, 'list-view' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_meta_query', __( 'Custom Field Query', 'aegis-dash' ), __( 'Filter posts by custom field values.', 'aegis-dash' ), $options, 'admin-generic' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_order_meta', __( 'Order by Custom Field', 'aegis-dash' ), __( 'Sort posts by custom field values.', 'aegis-dash' ), $options, 'sort' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_responsive_columns', __( 'Responsive Columns', 'aegis-dash' ), __( 'Different column counts per breakpoint.', 'aegis-dash' ), $options, 'columns' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_gap_controls', __( 'Gap Controls', 'aegis-dash' ), __( 'Custom row and column gap settings.', 'aegis-dash' ), $options, 'editor-expand' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_featured_first', __( 'Featured First Post', 'aegis-dash' ), __( 'Make the first post span multiple columns.', 'aegis-dash' ), $options, 'star-filled' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_equal_height', __( 'Equal Height Cards', 'aegis-dash' ), __( 'Force all cards to have equal height.', 'aegis-dash' ), $options, 'align-full-width' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_no_results', __( 'No Results Template', 'aegis-dash' ), __( 'Custom message when no posts match query.', 'aegis-dash' ), $options, 'warning' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_extended_order', __( 'Extended Ordering', 'aegis-dash' ), __( 'Random, comment count, modified date, etc.', 'aegis-dash' ), $options, 'sort' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_advanced_meta', __( 'Advanced Meta Query', 'aegis-dash' ), __( 'Multiple meta queries with AND/OR relation.', 'aegis-dash' ), $options, 'filter', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_date_query', __( 'Date Query', 'aegis-dash' ), __( 'Filter by date ranges and relative dates.', 'aegis-dash' ), $options, 'calendar-alt', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_parent_child', __( 'Parent/Child Posts', 'aegis-dash' ), __( 'Query child pages of current or specific post.', 'aegis-dash' ), $options, 'networking', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_acf_integration', __( 'Field Picker', 'aegis-dash' ), __( 'Field picker for ACF and Meta Box plugins. Requires the matching Aegis → Integrations toggle.', 'aegis-dash' ), $options, 'admin-plugins', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_ajax_pagination', __( 'AJAX Pagination', 'aegis-dash' ), __( 'Load more, infinite scroll, AJAX page nav.', 'aegis-dash' ), $options, 'update', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_frontend_filters', __( 'Frontend Filters', 'aegis-dash' ), __( 'Taxonomy, search, and sort filters.', 'aegis-dash' ), $options, 'filter', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_masonry_layout', __( 'Masonry Layout', 'aegis-dash' ), __( 'CSS and JS masonry grid with animations.', 'aegis-dash' ), $options, 'grid-view', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_carousel_layout', __( 'Carousel Layout', 'aegis-dash' ), __( 'Slider with navigation, pagination, autoplay.', 'aegis-dash' ), $options, 'slides', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'query_loop_woocommerce', __( 'Product Query', 'aegis-dash' ), __( 'Product filtering, sorting, and display options. Requires Aegis → Integrations → WooCommerce.', 'aegis-dash' ), $options, 'cart', true ); ?>
											</div>
										</div>
									</section>

									<!-- Related Posts Section -->
									<section id="related-posts" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Related Posts Block', 'aegis-dash' ), __( 'Display posts related to the current content by shared taxonomy terms.', 'aegis-dash' ), true, 'admin-links' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'related_posts_taxonomy_source', __( 'Related By', 'aegis-dash' ), __( 'Choose category, tag, author, or auto-detect from the current post.', 'aegis-dash' ), $options, 'tag' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'related_posts_orderby', __( 'Order By', 'aegis-dash' ), __( 'Order related posts by date, title, or randomly.', 'aegis-dash' ), $options, 'sort' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'related_posts_fallback', __( 'Fallback Behavior', 'aegis-dash' ), __( 'Show latest posts or hide block when no related matches found.', 'aegis-dash' ), $options, 'backup' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'related_posts_style_variants', __( 'Style Variants', 'aegis-dash' ), __( 'Grid, list, cards, and minimal layout options.', 'aegis-dash' ), $options, 'layout' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'related_posts_excerpt_length', __( 'Excerpt Length', 'aegis-dash' ), __( 'Custom excerpt word count for related post summaries.', 'aegis-dash' ), $options, 'editor-textcolor' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'related_posts_image_ratio', __( 'Image Aspect Ratio', 'aegis-dash' ), __( 'Custom featured image aspect ratio for related posts.', 'aegis-dash' ), $options, 'image-crop' ); ?>
											</div>
										</div>
									</section>
		
									<!-- Slider Section -->
									<section id="slider" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Slider Block', 'aegis-dash' ), __( 'Slider/carousel block with multiple navigation options.', 'aegis-dash' ), true, 'slides' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'slider_slide', __( 'Slide Effect', 'aegis-dash' ), __( 'Basic slide transition between slides.', 'aegis-dash' ), $options, 'slides' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_fade', __( 'Fade Effect', 'aegis-dash' ), __( 'Fade transition between slides.', 'aegis-dash' ), $options, 'visibility' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_navigation', __( 'Navigation Arrows', 'aegis-dash' ), __( 'Show previous/next navigation arrows.', 'aegis-dash' ), $options, 'arrow-left-alt2' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_pagination', __( 'Pagination Dots', 'aegis-dash' ), __( 'Show pagination dots below the slider.', 'aegis-dash' ), $options, 'marker' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_loop', __( 'Infinite Loop', 'aegis-dash' ), __( 'Loop slides infinitely.', 'aegis-dash' ), $options, 'controls-repeat' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_keyboard', __( 'Keyboard Navigation', 'aegis-dash' ), __( 'Navigate slides with arrow keys.', 'aegis-dash' ), $options, 'laptop' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_responsive', __( 'Responsive Slides', 'aegis-dash' ), __( 'Different slides per view on devices.', 'aegis-dash' ), $options, 'smartphone' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_autoplay', __( 'Autoplay', 'aegis-dash' ), __( 'Auto-advance slides with configurable delay.', 'aegis-dash' ), $options, 'controls-play', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_effects', __( 'Advanced Effects', 'aegis-dash' ), __( 'Cube, coverflow, flip, cards, creative effects.', 'aegis-dash' ), $options, 'image-rotate', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_thumbnails', __( 'Thumbnail Navigation', 'aegis-dash' ), __( 'Thumbnail strip for slide navigation.', 'aegis-dash' ), $options, 'format-gallery', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_lightbox', __( 'Lightbox Mode', 'aegis-dash' ), __( 'Open slides in fullscreen lightbox.', 'aegis-dash' ), $options, 'fullscreen-alt', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_mousewheel', __( 'Mousewheel Control', 'aegis-dash' ), __( 'Navigate slides with mouse scroll.', 'aegis-dash' ), $options, 'arrow-down-alt', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_aspect_ratio', __( 'Aspect Ratio Lock', 'aegis-dash' ), __( 'Lock to specific aspect ratios.', 'aegis-dash' ), $options, 'image-crop', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_lazy_load', __( 'Lazy Loading', 'aegis-dash' ), __( 'Performance optimization for images.', 'aegis-dash' ), $options, 'performance', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_arrow_styles', __( 'Custom Arrow Styles', 'aegis-dash' ), __( 'Minimal, rounded, square arrow styles.', 'aegis-dash' ), $options, 'admin-customizer', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'slider_dot_styles', __( 'Custom Dot Styles', 'aegis-dash' ), __( 'Line, dash, fraction pagination styles.', 'aegis-dash' ), $options, 'ellipsis', true ); ?>
											</div>
										</div>
									</section>
		
									<!-- SVG Section -->
									<section id="svg" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'SVG', 'aegis-dash' ), __( 'Image block variation for inline SVG logos and illustrations. Not the Icon block.', 'aegis-dash' ), true, 'superhero-alt' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'svg_markup', __( 'Paste Markup', 'aegis-dash' ), __( 'Insert the SVG Image variation and paste inline SVG for logos and illustrations. Not the Icon block.', 'aegis-dash' ), $options, 'editor-code' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'svg_mask', __( 'Mask Mode', 'aegis-dash' ), __( 'Render the pasted SVG as a CSS mask so it follows the text color.', 'aegis-dash' ), $options, 'art' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'svg_onclick', __( 'Onclick Action', 'aegis-dash' ), __( 'Keep the Image onclick handler on the inlined SVG after the img tag is removed.', 'aegis-dash' ), $options, 'admin-links' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'svg_inline', __( 'Inline SVG in Text', 'aegis-dash' ), __( 'Rich-text format: insert inline SVG into paragraphs. Converts CSS-masked images to real SVG on the front end.', 'aegis-dash' ), $options, 'editor-italic' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'svg_inline_file', __( 'Inline SVG Files', 'aegis-dash' ), __( 'Replace Image, Button, Site Logo, and Featured Image tags that point at .svg files with inline SVG markup.', 'aegis-dash' ), $options, 'media-default' ); ?>
											</div>
										</div>
									</section>
		
									<!-- Toggle Section -->
									<section id="toggle" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Toggle Block', 'aegis-dash' ), __( 'Content switcher with two labeled views (not an accordion). Use Accordion List for FAQ sections.', 'aegis-dash' ), true, 'image-flip-horizontal' ); ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'toggle_pill', __( 'Pill Style', 'aegis-dash' ), __( 'Rounded pill switcher between the two views.', 'aegis-dash' ), $options, 'button' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'toggle_switch', __( 'Switch Style', 'aegis-dash' ), __( 'On/off switch between the two views.', 'aegis-dash' ), $options, 'controls-repeat' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'toggle_buttons', __( 'Button Style', 'aegis-dash' ), __( 'Separate buttons for each view.', 'aegis-dash' ), $options, 'button' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'toggle_position', __( 'Position Control', 'aegis-dash' ), __( 'Align the switcher left, center, or right.', 'aegis-dash' ), $options, 'align-center' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'toggle_labels', __( 'Custom Labels', 'aegis-dash' ), __( 'Edit the primary and secondary switcher labels.', 'aegis-dash' ), $options, 'editor-textcolor' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'toggle_url_sync', __( 'URL Sync', 'aegis-dash' ), __( 'Sync the active view with a URL parameter.', 'aegis-dash' ), $options, 'admin-links', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'toggle_persist', __( 'State Persistence', 'aegis-dash' ), __( 'Remember the visitor’s last view.', 'aegis-dash' ), $options, 'database', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'toggle_animations', __( 'Animations', 'aegis-dash' ), __( 'Fade, slide, scale, or flip when switching views.', 'aegis-dash' ), $options, 'image-rotate', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'toggle_nested', __( 'Nested Toggles', 'aegis-dash' ), __( 'Allow a Toggle switcher inside Toggle Content.', 'aegis-dash' ), $options, 'networking', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'toggle_conditional', __( 'Conditional Visibility', 'aegis-dash' ), __( 'Show or hide other elements based on the active view.', 'aegis-dash' ), $options, 'hidden', true ); ?>
											</div>
										</div>
									</section>
		
									<!-- Utilities Section -->
									<section id="global-styles" class="aegis-ui-section">
										<?php $this->renderer()->render_section_header( __( 'Utilities', 'aegis-dash' ), __( 'Utility CSS classes for consistent styling across blocks.', 'aegis-dash' ), true, 'screenoptions' ); ?>
										<?php if ( '' !== menu_page_url( 'aegis-global-styles', false ) ) : ?>
											<p><a class="button aegis-ui-btn" href="<?php echo esc_url( menu_page_url( 'aegis-global-styles', false ) ); ?>"><?php esc_html_e( 'Manage Classes', 'aegis-dash' ); ?></a></p>
										<?php endif; ?>
										<div class="aegis-ui-stack">
											<div class="aegis-ui-card aegis-ui-fields">
												<?php $this->renderer()->render_block_feature_toggle( 'global_styles_spacing', __( 'Spacing Classes', 'aegis-dash' ), __( 'Padding, margin, and gap utilities.', 'aegis-dash' ), $options, 'editor-expand' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'global_styles_typography', __( 'Typography Classes', 'aegis-dash' ), __( 'Font size, weight, and text utilities.', 'aegis-dash' ), $options, 'editor-textcolor' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'global_styles_layout', __( 'Layout Classes', 'aegis-dash' ), __( 'Flexbox, grid, and display utilities.', 'aegis-dash' ), $options, 'layout' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'global_styles_effects', __( 'Effects Classes', 'aegis-dash' ), __( 'Shadows, borders, and opacity utilities.', 'aegis-dash' ), $options, 'admin-appearance' ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'global_styles_create', __( 'Create Custom Classes', 'aegis-dash' ), __( 'Create reusable CSS classes with visual editor.', 'aegis-dash' ), $options, 'plus-alt', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'global_styles_library', __( 'Class Library', 'aegis-dash' ), __( 'Manage and organize custom global classes.', 'aegis-dash' ), $options, 'portfolio', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'global_styles_transfer', __( 'Transfer Local to Global', 'aegis-dash' ), __( 'Convert block styles to reusable classes.', 'aegis-dash' ), $options, 'migrate', true ); ?>
												<?php $this->renderer()->render_block_feature_toggle( 'global_styles_export', __( 'Import/Export', 'aegis-dash' ), __( 'Export and import class libraries.', 'aegis-dash' ), $options, 'download', true ); ?>
											</div>
										</div>
									</section>
		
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

	/**
	 * Description for block toggles when schema or sitemap is delegated to the active SEO plugin.
	 *
	 * @param string $type One of faq, event, local_business, video, or video_sitemap.
	 */
	private function seo_delegation_description( string $type ): string {
		$slug        = \Aegis\Plugin\Seo\Manager::get_active_slug();
		$integration = $slug !== null ? \Aegis\Plugin\Integrations\Registry::get( $slug ) : null;
		$plugin_name = $integration['label'] ?? esc_html__( 'your SEO plugin', 'aegis-dash' );

		$messages = array(
			/* translators: %s: SEO plugin name */
			'faq'            => __( '%s handles FAQ Schema. Disable in Integrations to use built-in schema.', 'aegis-dash' ),
			/* translators: %s: SEO plugin name */
			'event'          => __( '%s handles Event Schema. Disable in Integrations to use built-in schema.', 'aegis-dash' ),
			/* translators: %s: SEO plugin name */
			'local_business' => __( '%s handles Local Business Schema. Disable in Integrations to use built-in schema.', 'aegis-dash' ),
			/* translators: %s: SEO plugin name */
			'video'          => __( '%s handles Video Schema. Disable in Integrations to use built-in schema.', 'aegis-dash' ),
			/* translators: %s: SEO plugin name */
			'video_sitemap'  => __( 'Video sitemap is handled by %s. Disable Video Sitemap in Integrations to control it from this extra.', 'aegis-dash' ),
		);

		return sprintf( $messages[ $type ] ?? $messages['faq'], $plugin_name );
	}
}
