<?php
/**
 * Integrations admin dashboard page.
 *
 * @package Aegis\Plugin\Integrations
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Integrations;

use function __;
use function add_action;
use function add_filter;
use function add_submenu_page;
use function admin_url;
use function current_user_can;
use function do_action;
use function esc_html__;
use function file_exists;
use function register_setting;
use function wp_die;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the Integrations admin page.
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
		// Tells add-ons that Save Settings on Connectors saves their credentials too.
		add_filter( 'aegis_connectors_single_save', '__return_true' );
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'wp_ajax_aegis_save_integrations', array( $this->controller, 'ajax_save_integrations' ) );
		add_action( 'wp_ajax_aegis_save_bunnycdn', array( $this->controller, 'ajax_save_bunnycdn' ) );
		add_action( 'wp_ajax_aegis_test_bunnycdn', array( $this->controller, 'ajax_test_bunnycdn' ) );
		add_filter( 'aegis_admin_tabs', array( $this, 'register_admin_tab' ) );
	}

	/**
	 * Registers admin tab.
	 *
	 * @param array<string, array{label: string, url: string}> $tabs Registered tabs.
	 * @return array<string, array{label: string, url: string}>
	 */
	public function register_admin_tab( array $tabs ): array {
		$tabs['integrations'] = array(
			'label' => __( 'Integrations', 'aegis-dash' ),
			'url'   => admin_url( 'admin.php?page=aegis-integrations' ),
		);

		return $tabs;
	}

	/**
	 * Registers menu.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		$hook = add_submenu_page(
			'aegis-dashboard',
			__( 'Integrations', 'aegis-dash' ),
			__( 'Integrations', 'aegis-dash' ),
			'manage_options',
			'aegis-integrations',
			array( $this, 'render' )
		);

		if ( is_string( $hook ) && $hook !== '' ) {
			add_action(
				"load-{$hook}",
				static function (): void {
					global $title;
					// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- sets the admin page title core prints.
					$title = __( 'Integrations', 'aegis-dash' );
				}
			);
		}
	}

	/**
	 * Registers settings.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			'aegis_integrations_group',
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::INTEGRATION_DEFAULTS,
			)
		);

		register_setting(
			'aegis_integrations_group',
			Settings::PATTERN_CONTROL_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize_pattern_control' ),
				'default'           => Settings::PATTERN_CONTROL_DEFAULTS,
			)
		);

		register_setting(
			'aegis_integrations_group',
			Settings::BUNNYCDN_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize_bunnycdn' ),
				'default'           => Settings::BUNNYCDN_DEFAULTS,
			)
		);

		Settings::migrate_legacy_bunnycdn_option();
		\Aegis\Plugin\Map\Settings::migrate_legacy_options();
	}

	/**
	 * Renders.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'aegis-dash' ) );
		}

		$options  = Settings::get_settings();
		$renderer = $this->renderer();
		$template = dirname( __DIR__, 2 ) . '/templates/integrations-admin-page.php';

		?>
		<div class="wrap aegis-admin-page">
			<?php do_action( 'aegis_admin_before_integrations_page' ); ?>
			<?php
			if ( file_exists( $template ) ) {
				include $template;
			}
			?>
		</div>
		<?php
	}
}
