<?php
/**
 * Admin Menu
 *
 * Dashboard menu and shared admin asset enqueueing.
 *
 * @package Aegis
 * @since   1.0.0
 */

declare(strict_types=1);

namespace Aegis\Plugin\Admin;

use function __;
use function admin_url;
use function add_action;
use function add_filter;
use function add_menu_page;
use function add_submenu_page;
use function apply_filters;
use function check_ajax_referer;
use function current_user_can;
use function esc_html__;
use function file_exists;
use function filemtime;
use function array_filter;
use function array_key_first;
use function array_keys;
use function count;
use function get_current_user_id;
use function is_array;
use function plugins_url;
use function sanitize_text_field;
use function str_starts_with;
use function update_user_meta;
use function wp_add_inline_style;
use function wp_create_nonce;
use function wp_enqueue_script;
use function wp_enqueue_style;
use function wp_localize_script;
use function wp_parse_url;
use function wp_register_script;
use function wp_register_style;
use function wp_send_json_error;
use function wp_send_json_success;
use function wp_unslash;

/**
 * Admin Menu class.
 */
class Menu {

	/**
	 * Renderer instance for page callbacks.
	 *
	 * @var Renderer
	 */
	private Renderer $renderer;

	/**
	 * Constructor.
	 *
	 * @param Renderer $renderer Renderer instance.
	 */
	public function __construct( Renderer $renderer ) {
		$this->renderer = $renderer;
	}

	/**
	 * Initialize the settings page.
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 9 );
		add_action( 'admin_menu', array( $this, 'reorder_submenus' ), 1001 );
		add_action( 'in_admin_header', array( $this, 'render_top_bar' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_menu_styles' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'register_ui_assets' ), 5 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'parent_file', array( $this, 'fix_admin_parent_file' ) );
		add_filter( 'submenu_file', array( $this, 'fix_admin_submenu_file' ) );
		add_filter( 'admin_body_class', array( $this, 'admin_body_class' ) );
		( new Shell( $this->renderer ) )->init();
		add_filter( 'aegis_admin_tabs', array( AdminTabs::class, 'sort' ), 999 );
		add_action( 'wp_ajax_aegis_dismiss_getting_started', array( $this, 'ajax_dismiss_getting_started' ) );
	}

	/**
	 * Persist dismissal of the dashboard Getting Started section for the current user.
	 */
	public function ajax_dismiss_getting_started(): void {
		if ( ! check_ajax_referer( 'aegis_settings_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'aegis-dash' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'aegis-dash' ) ) );
		}

		update_user_meta( get_current_user_id(), Renderer::GETTING_STARTED_DISMISSED_META, '1' );

		wp_send_json_success();
	}

	/**
	 * Add a body class on Aegis plugin admin screens.
	 *
	 * @param string $classes Space-separated admin body classes.
	 */
	public function admin_body_class( string $classes ): string {
		if ( $this->is_aegis_admin_screen() ) {
			$classes .= ' aegis-plugin-admin';
		}

		return $classes;
	}

	/**
	 * Output the full-bleed Aegis header on plugin admin screens.
	 */
	public function render_top_bar(): void {
		// Screens on the new header print their own (Shell, or the plugin itself).
		if ( ! $this->is_aegis_admin_screen() || null !== Shell::current() ) {
			return;
		}

		$this->renderer->render_top_bar();
	}

	/**
	 * Whether the current screen is an Aegis plugin settings page.
	 */
	private function is_aegis_admin_screen(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['page'] ) ) : '';

		return str_starts_with( $page, 'aegis-' );
	}

	/**
	 * Reorder Aegis submenu items to match the sorted aegis_admin_tabs list.
	 */
	public function reorder_submenus(): void {
		global $submenu;

		if ( ! isset( $submenu['aegis-dashboard'] ) ) {
			return;
		}

		$tabs = apply_filters(
			'aegis_admin_tabs',
			array(
				'dashboard' => array(
					'label' => __( 'Dashboard', 'aegis-dash' ),
					'url'   => admin_url( 'admin.php?page=aegis-dashboard' ),
				),
			)
		);

		// Pages in tab order, grouped by the plugin that owns them: plugin key => [ slug => tab label ].
		$plugins = array();

		foreach ( $tabs as $key => $tab ) {
			if ( ! is_array( $tab ) || empty( $tab['url'] ) ) {
				continue;
			}

			$query = array();
			parse_str( (string) wp_parse_url( $tab['url'], PHP_URL_QUERY ), $query );

			if ( ! empty( $query['page'] ) && $query['page'] !== 'aegis-dashboard' ) {
				$plugins[ AdminTabs::plugin( (string) $key, $tab ) ][ (string) $query['page'] ] = (string) ( $tab['label'] ?? '' );
			}
		}

		$items_by_slug = array();

		foreach ( $submenu['aegis-dashboard'] as $item ) {
			if ( isset( $item[2] ) ) {
				$items_by_slug[ $item[2] ] = $item;
			}
		}

		$reordered = array();

		// Match core menus (Appearance → Themes): landing page is first submenu with the same slug.
		if ( isset( $items_by_slug['aegis-dashboard'] ) ) {
			$dashboard_item    = $items_by_slug['aegis-dashboard'];
			$dashboard_item[0] = esc_html__( 'Dashboard', 'aegis-dash' );
			$reordered[]       = $dashboard_item;
			unset( $items_by_slug['aegis-dashboard'] );
		}

		// Aegis > Plugins > [Plugin]. Submenus are one level deep, so "Plugins" and each
		// multi-screen plugin are submenu rows with an inert link; the fifth field becomes
		// the li class. A plugin with a single screen is just that screen's link.
		$heading_added = false;

		foreach ( $plugins as $plugin => $pages ) {
			$pages = array_filter(
				$pages,
				static fn ( string $slug ): bool => isset( $items_by_slug[ $slug ] ),
				ARRAY_FILTER_USE_KEY
			);

			if ( array() === $pages ) {
				continue;
			}

			if ( ! $heading_added ) {
				$reordered[]   = array( esc_html__( 'Plugins', 'aegis-dash' ), 'read', '#aegis-plugins', '', 'aegis-menu-heading' );
				$heading_added = true;
			}

			if ( count( $pages ) === 1 ) {
				$slug        = (string) array_key_first( $pages );
				$single      = $items_by_slug[ $slug ];
				$single[4]   = 'aegis-menu-plugin aegis-menu-plugin-link';
				$reordered[] = $single;
				unset( $items_by_slug[ $slug ] );
				continue;
			}

			$reordered[] = array( AdminTabs::plugin_label( (string) $plugin, (string) $plugin ), 'read', '#aegis-plugin-' . $plugin, '', 'aegis-menu-plugin' );

			foreach ( array_keys( $pages ) as $slug ) {
				$child       = $items_by_slug[ $slug ];
				$child[4]    = 'aegis-menu-child';
				$reordered[] = $child;
				unset( $items_by_slug[ $slug ] );
			}
		}

		foreach ( $items_by_slug as $item ) {
			$reordered[] = $item;
		}

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Intentional submenu ordering.
		$submenu['aegis-dashboard'] = $reordered;
	}

	/**
	 * Fix parent file for admin menu highlighting.
	 *
	 * @param string $parent_file The parent file.
	 */
	public function fix_admin_parent_file( string $parent_file ): string {
		global $pagenow;

		if ( $pagenow === 'admin.php' ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['page'] ) ) : '';

			if ( str_starts_with( $page, 'aegis-' ) ) {
				return 'aegis-dashboard';
			}
		}

		return $parent_file;
	}

	/**
	 * Fix submenu file for admin menu highlighting.
	 *
	 * @param string|null $submenu_file The submenu file.
	 */
	public function fix_admin_submenu_file( ?string $submenu_file ): ?string {
		global $pagenow;

		if ( $pagenow === 'admin.php' ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['page'] ) ) : '';

			if ( str_starts_with( $page, 'aegis-' ) ) {
				return $page;
			}
		}

		return $submenu_file;
	}

	/**
	 * Register admin menu.
	 */
	public function register_menu(): void {
		$icon = Renderer::BRAND_ICON_DATA_URI;

		add_menu_page(
			esc_html__( 'Aegis', 'aegis-dash' ),
			esc_html__( 'Aegis', 'aegis-dash' ),
			'manage_options',
			'aegis-dashboard',
			array( $this->renderer, 'render_dashboard_page' ),
			$icon,
			59
		);

		// Register before other submenus so WordPress does not auto-insert a duplicate parent item.
		add_submenu_page(
			'aegis-dashboard',
			esc_html__( 'Dashboard', 'aegis-dash' ),
			esc_html__( 'Dashboard', 'aegis-dash' ),
			'manage_options',
			'aegis-dashboard',
			array( $this->renderer, 'render_dashboard_page' )
		);
	}

	/**
	 * Hide the dashboard submenu entry on all admin screens.
	 *
	 * Core keeps a same-slug first submenu (Appearance → Themes) for routing; Aegis uses
	 * the same pattern but hides the duplicate because the top-level item already opens it.
	 */
	public function enqueue_admin_menu_styles(): void {
		wp_register_style( 'aegis-admin-menu', false, array(), \Aegis\Plugin\VERSION );
		wp_enqueue_style( 'aegis-admin-menu' );
		wp_add_inline_style(
			'aegis-admin-menu',
			'#adminmenu .wp-submenu li.aegis-menu-heading { margin-top: 6px; }'
			. '#adminmenu .wp-submenu li.aegis-menu-heading > a { pointer-events: none; padding-top: 6px; padding-bottom: 2px; opacity: 0.7; font-size: 11px; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; }'
			. '#adminmenu .wp-submenu li.aegis-menu-plugin > a { padding-top: 6px; padding-bottom: 2px; font-weight: 600; }'
			. '#adminmenu .wp-submenu li.aegis-menu-plugin:not(.aegis-menu-plugin-link) > a { pointer-events: none; }'
			. '#adminmenu .wp-submenu li.aegis-menu-child > a { padding-left: 20px; }'
		);
	}

	/**
	 * Register the shared admin UI kit (admin-ui.css / admin-ui.js) early, so add-ons
	 * can list `aegis-admin-ui` as a dependency of their own app assets.
	 */
	public function register_ui_assets(): void {
		$plugin_dir = \Aegis\Plugin\DIR;
		$css        = $plugin_dir . 'assets/admin/src/css/admin-ui.css';
		$js         = $plugin_dir . 'assets/admin/src/js/admin-ui.js';

		// Tokens come from aegis-admin-shell, registered in enqueue_assets(); WordPress
		// resolves the dependency when styles print.
		// Charts load with the kit, so any screen using it can call window.aegisChart.
		foreach ( array( 'css', 'js' ) as $type ) {
			$chart   = 'assets/admin/src/' . $type . '/admin-chart.' . $type;
			$version = file_exists( $plugin_dir . $chart ) ? (string) filemtime( $plugin_dir . $chart ) : \Aegis\Plugin\VERSION;
			$url     = plugins_url( $chart, \Aegis\Plugin\FILE );

			if ( 'css' === $type ) {
				wp_register_style( 'aegis-admin-chart', $url, array( 'aegis-admin-shell' ), $version );
			} else {
				wp_register_script( 'aegis-admin-chart', $url, array(), $version, true );
			}
		}

		wp_register_style(
			UI::STYLE_HANDLE,
			plugins_url( 'assets/admin/src/css/admin-ui.css', \Aegis\Plugin\FILE ),
			array( 'aegis-admin-shell', 'dashicons', 'aegis-admin-chart' ),
			file_exists( $css ) ? (string) filemtime( $css ) : \Aegis\Plugin\VERSION
		);

		wp_register_script(
			UI::SCRIPT_HANDLE,
			plugins_url( 'assets/admin/src/js/admin-ui.js', \Aegis\Plugin\FILE ),
			array( 'aegis-admin-chart' ),
			file_exists( $js ) ? (string) filemtime( $js ) : \Aegis\Plugin\VERSION,
			true
		);

		// The workspace shell sits on top of the kit and loads only on screens that opted in.
		$app_css = $plugin_dir . 'assets/admin/src/css/admin-app.css';
		$app_js  = $plugin_dir . 'assets/admin/src/js/admin-app.js';

		wp_register_style(
			Shell::HANDLE,
			plugins_url( 'assets/admin/src/css/admin-app.css', \Aegis\Plugin\FILE ),
			array( UI::STYLE_HANDLE ),
			file_exists( $app_css ) ? (string) filemtime( $app_css ) : \Aegis\Plugin\VERSION
		);

		wp_register_script(
			Shell::HANDLE,
			plugins_url( 'assets/admin/src/js/admin-app.js', \Aegis\Plugin\FILE ),
			array(),
			file_exists( $app_js ) ? (string) filemtime( $app_js ) : \Aegis\Plugin\VERSION,
			true
		);
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( ! str_contains( $hook_suffix, 'aegis' ) ) {
			return;
		}

		wp_enqueue_style( UI::STYLE_HANDLE );
		wp_enqueue_script( UI::SCRIPT_HANDLE );

		if ( null !== Shell::current() ) {
			wp_enqueue_style( Shell::HANDLE );
			wp_enqueue_script( Shell::HANDLE );
		}

		$plugin_dir = \Aegis\Plugin\DIR;
		$plugin_url = plugins_url( '', \Aegis\Plugin\FILE );
		$asset_file = $plugin_dir . 'assets/admin/build/index.asset.php';

		if ( file_exists( $asset_file ) ) {
			$asset = require $asset_file;
			$js    = $plugin_dir . 'assets/admin/src/js/admin-settings.js';
			$css   = $plugin_dir . 'assets/admin/src/css/admin-settings.css';
			$shell = $plugin_dir . 'assets/admin/src/css/admin-shell.css';

			wp_register_style(
				'aegis-admin-shell',
				$plugin_url . '/assets/admin/src/css/admin-shell.css',
				array( 'dashicons', 'wp-components', 'wp-theme' ),
				file_exists( $shell ) ? (string) filemtime( $shell ) : (string) $asset['version']
			);

			wp_register_style(
				'aegis-admin-settings',
				$plugin_url . '/assets/admin/src/css/admin-settings.css',
				array( 'aegis-admin-shell' ),
				file_exists( $css ) ? (string) filemtime( $css ) : (string) $asset['version']
			);

			wp_register_script(
				'aegis-admin-settings',
				$plugin_url . '/assets/admin/src/js/admin-settings.js',
				array_merge( is_array( $asset['dependencies'] ?? null ) ? $asset['dependencies'] : array(), array( 'jquery' ) ),
				file_exists( $js ) ? (string) filemtime( $js ) : (string) $asset['version'],
				true
			);

			wp_enqueue_style( 'aegis-admin-settings' );
			wp_enqueue_script( 'aegis-admin-settings' );
		} else {
			wp_register_style(
				'aegis-admin-settings',
				$plugin_url . '/assets/admin/src/css/admin-settings.css',
				array( 'dashicons', 'wp-components', 'wp-theme' ),
				(string) time()
			);

			wp_register_style(
				'aegis-admin-shell',
				$plugin_url . '/assets/admin/src/css/admin-shell.css',
				array( 'aegis-admin-settings' ),
				(string) time()
			);

			wp_register_script(
				'aegis-admin-settings',
				$plugin_url . '/assets/admin/src/js/admin-settings.js',
				array( 'jquery' ),
				(string) time(),
				true
			);

			wp_enqueue_style( 'aegis-admin-settings' );
			wp_enqueue_style( 'aegis-admin-shell' );
			wp_enqueue_script( 'aegis-admin-settings' );
		}

		$menu_active_css = '
			#adminmenu li.toplevel_page_aegis-dashboard > a.menu-top,
			#adminmenu li.toplevel_page_aegis-dashboard > a.menu-top:hover,
			#adminmenu li.toplevel_page_aegis-dashboard > a.menu-top:focus,
			#adminmenu li.toplevel_page_aegis-dashboard.current > a.menu-top,
			#adminmenu li.toplevel_page_aegis-dashboard.wp-has-current-submenu > a.menu-top,
			#adminmenu li.toplevel_page_aegis-dashboard.wp-menu-open > a.menu-top {
				background-color: var(--wpds-color-background-interactive-brand-strong, var(--wp-admin-theme-color, #3858e9)) !important;
				color: var(--wpds-color-foreground-interactive-brand-strong, #fff) !important;
			}
			#adminmenu li.toplevel_page_aegis-dashboard > a.menu-top .wp-menu-image:before,
			#adminmenu li.toplevel_page_aegis-dashboard > a.menu-top:hover .wp-menu-image:before,
			#adminmenu li.toplevel_page_aegis-dashboard > a.menu-top:focus .wp-menu-image:before,
			#adminmenu li.toplevel_page_aegis-dashboard.current > a.menu-top .wp-menu-image:before,
			#adminmenu li.toplevel_page_aegis-dashboard.wp-has-current-submenu > a.menu-top .wp-menu-image:before,
			#adminmenu li.toplevel_page_aegis-dashboard.wp-menu-open > a.menu-top .wp-menu-image:before {
				color: var(--wpds-color-foreground-interactive-brand-strong, #fff) !important;
			}
			#adminmenu li.toplevel_page_aegis-dashboard > a.menu-top .wp-menu-image svg,
			#adminmenu li.toplevel_page_aegis-dashboard > a.menu-top .wp-menu-image svg path {
				fill: currentColor;
			}
			#adminmenu li.toplevel_page_aegis-dashboard.current > a.menu-top .wp-menu-image svg,
			#adminmenu li.toplevel_page_aegis-dashboard.current > a.menu-top .wp-menu-image svg path,
			#adminmenu li.toplevel_page_aegis-dashboard.wp-has-current-submenu > a.menu-top .wp-menu-image svg,
			#adminmenu li.toplevel_page_aegis-dashboard.wp-has-current-submenu > a.menu-top .wp-menu-image svg path,
			#adminmenu li.toplevel_page_aegis-dashboard.wp-menu-open > a.menu-top .wp-menu-image svg,
			#adminmenu li.toplevel_page_aegis-dashboard.wp-menu-open > a.menu-top .wp-menu-image svg path {
				fill: var(--wpds-color-foreground-interactive-brand-strong, #fff) !important;
			}
		';
		wp_add_inline_style( 'aegis-admin-settings', $menu_active_css );

		wp_localize_script(
			'aegis-admin-settings',
			'aegisAdmin',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'aegis_settings_nonce' ),
				'saving'      => __( 'Saving...', 'aegis-dash' ),
				'saved'       => __( 'Settings saved.', 'aegis-dash' ),
				'error'       => __( 'Error saving settings.', 'aegis-dash' ),
				'purgePrompt' => __( 'This permanently deletes all Aegis data. Type DELETE to confirm.', 'aegis-dash' ),
			)
		);
	}
}
