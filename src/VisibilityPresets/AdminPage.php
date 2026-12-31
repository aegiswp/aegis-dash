<?php
/**
 * Visibility Presets admin dashboard page.
 *
 * @package Aegis\Plugin\VisibilityPresets
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\VisibilityPresets;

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
 * Registers and renders the Visibility Presets admin page.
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
		$tabs['visibility-presets'] = array(
			'label' => __( 'Presets', 'aegis-dash' ),
			'url'   => admin_url( 'admin.php?page=aegis-visibility-presets' ),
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
			__( 'Visibility Presets', 'aegis-dash' ),
			__( 'Presets', 'aegis-dash' ),
			'manage_options',
			'aegis-visibility-presets',
			array( $this, 'render' )
		);
	}

	/**
	 * Renders the page frame; Aegis Pro prints the presets through the content action.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render(): void {
		$template = dirname( __DIR__, 2 ) . '/templates/visibility-presets-admin-page.php';

		?>
		<div class="wrap aegis-admin-page aegis-ui-page">
			<?php do_action( 'aegis_admin_before_visibility_presets_page' ); ?>
			<?php
			if ( has_action( 'aegis_admin_visibility_presets_content' ) ) {
				/**
				 * Prints the Visibility Presets list and editor.
				 *
				 * Aegis Pro hooks this to render the page body. Without a listener, Dash shows
				 * a short notice that presets need Aegis Pro.
				 *
				 * @since 1.2.0
				 */
				do_action( 'aegis_admin_visibility_presets_content' );
			} elseif ( file_exists( $template ) ) {
				$create_url = admin_url( 'admin.php?page=aegis-license' );

				include $template;
			}
			?>
		</div>
		<?php
	}
}
