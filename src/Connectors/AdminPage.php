<?php
/**
 * Connectors admin dashboard page.
 *
 * @package Aegis\Plugin\Connectors
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Connectors;

use Aegis\Plugin\Integrations\Settings;
use function __;
use function add_action;
use function add_filter;
use function add_submenu_page;
use function admin_url;
use function current_user_can;
use function do_action;
use function esc_html__;
use function file_exists;
use function is_string;
use function wp_die;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the Connectors admin page.
 */
final class AdminPage {

	/**
	 * Shared admin page renderer.
	 *
	 * @var \Aegis\Plugin\Admin\Renderer|null
	 */
	private $renderer = null;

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
		add_filter( 'aegis_admin_tabs', array( $this, 'register_admin_tab' ) );
	}

	/**
	 * Registers admin tab.
	 *
	 * @param array<string, array{label: string, url: string}> $tabs Registered tabs.
	 * @return array<string, array{label: string, url: string}>
	 */
	public function register_admin_tab( array $tabs ): array {
		$tabs['connectors'] = array(
			'label' => __( 'Connectors', 'aegis-dash' ),
			'url'   => admin_url( 'admin.php?page=aegis-connectors' ),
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
			__( 'Connectors', 'aegis-dash' ),
			__( 'Connectors', 'aegis-dash' ),
			'manage_options',
			'aegis-connectors',
			array( $this, 'render' )
		);

		if ( is_string( $hook ) && $hook !== '' ) {
			add_action(
				"load-{$hook}",
				static function (): void {
					global $title;
					// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- sets the admin page title core prints.
					$title = __( 'Connectors', 'aegis-dash' );
				}
			);
		}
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
		$template = dirname( __DIR__, 2 ) . '/templates/connectors-admin-page.php';

		?>
		<div class="wrap aegis-admin-page">
			<?php do_action( 'aegis_admin_before_connectors_page' ); ?>
			<?php
			if ( file_exists( $template ) ) {
				include $template;
			}
			?>
		</div>
		<?php
	}
}
