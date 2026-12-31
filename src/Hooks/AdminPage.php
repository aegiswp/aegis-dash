<?php
/**
 * Hooks admin dashboard page.
 *
 * @package Aegis\Plugin\Hooks
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Hooks;

use function __;
use function add_action;
use function add_filter;
use function add_submenu_page;
use function admin_url;
use function defined;
use function dirname;
use function do_action;
use function file_exists;
use function has_action;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Hooks admin page; Aegis Pro prints the list of hook patterns.
 */
final class AdminPage {

	/**
	 * Register hooks.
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
		$tabs['hook-patterns'] = array(
			'label' => __( 'Hooks', 'aegis-dash' ),
			'url'   => admin_url( 'admin.php?page=aegis-hook-patterns' ),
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
			__( 'Hooks', 'aegis-dash' ),
			__( 'Hooks', 'aegis-dash' ),
			'manage_options',
			'aegis-hook-patterns',
			array( $this, 'render' )
		);
	}

	/**
	 * Renders the page frame; Aegis Pro prints the hook patterns through the content action.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render(): void {
		$template = dirname( __DIR__, 2 ) . '/templates/hooks-admin-page.php';

		?>
		<div class="wrap aegis-admin-page aegis-ui-page">
			<?php do_action( 'aegis_admin_before_hooks_page' ); ?>
			<?php
			if ( has_action( 'aegis_admin_hooks_content' ) ) {
				/**
				 * Prints the list of hook patterns.
				 *
				 * Aegis Pro hooks this to render the page body. Without a listener, Dash shows
				 * a short notice that hook patterns need Aegis Pro.
				 *
				 * @since 1.2.0
				 */
				do_action( 'aegis_admin_hooks_content' );
			} elseif ( file_exists( $template ) ) {
				include $template;
			}
			?>
		</div>
		<?php
	}
}
