<?php
/**
 * Workspace shell: icon rail, section list and breadcrumb header for Aegis admin screens.
 *
 * Opt-in. A screen gets it only when its page slug is listed in the
 * `aegis_admin_shell_screens` filter, so add-ons written for the top bar keep
 * that layout until they list themselves. Older versions of Aegis Dash ignore
 * the filter, so an add-on can always add to it.
 *
 * Styles live in assets/admin/src/css/admin-app.css (handle: aegis-admin-app).
 *
 * @package Aegis\Plugin\Admin
 * @since   1.2.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the shell around opted-in screens.
 */
final class Shell {

	/**
	 * Handle of the shell's style and script.
	 */
	public const HANDLE = 'aegis-admin-app';

	/**
	 * Screens that belong to another one: they are left out of the menus and
	 * listed under their parent in the breadcrumbs.
	 */
	public const PARENTS = array(
		'aegis-global-styles' => 'aegis-blocks',
	);

	/**
	 * Outline icons, as 24px paths.
	 */
	private const ICONS = array(
		'donate'   => 'M12 20s-8-4.7-8-11a4.5 4.5 0 018-2.8A4.5 4.5 0 0120 9c0 6.3-8 11-8 11z',
		'support'  => 'M12 3a9 9 0 100 18 9 9 0 000-18zM12 8.5a3.5 3.5 0 100 7 3.5 3.5 0 000-7zM5.6 5.6l3.9 3.9M14.5 14.5l3.9 3.9M18.4 5.6l-3.9 3.9M9.5 14.5l-3.9 3.9',
		'docs'     => 'M12 6C10 4.5 7 4.5 4 5v13c3-.5 6-.5 8 1 2-1.5 5-1.5 8-1V5c-3-.5-6-.5-8 1zM12 6v13',
		'home'     => 'M4 11l8-7 8 7v8a1 1 0 01-1 1h-4v-6H9v6H5a1 1 0 01-1-1z',
		'build'    => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
		'settings' => 'M4 7h10M18 7h2M4 17h2M10 17h10M16 5v4M8 15v4',
		'plugins'  => 'M9 3v5M15 3v5M6 8h12v3a6 6 0 01-12 0zM12 17v4',
		'page'     => 'M6 3h9l4 4v14H6zM14 3v5h5',
		'panel'    => 'M4 5h16v14H4zM9 5v14',
		'moon'     => 'M20 14A8 8 0 019.5 4 8 8 0 1020 14z',
		'sun'      => 'M12 8a4 4 0 100 8 4 4 0 000-8zM12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.4 1.4M17.6 17.6L19 19M19 5l-1.4 1.4M6.4 17.6L5 19',
		'info'     => 'M12 3a9 9 0 100 18 9 9 0 000-18zM12 11v5M12 8v.01',
	);

	/**
	 * Section list icons of Aegis Dash's own pages.
	 */
	private const PAGE_ICONS = array(
		'aegis-ads'                => 'M3 10v4h4l8 5V5l-8 5zM18 9a4 4 0 010 6',
		'aegis-press'              => 'M5 4h11v16H5zM16 8h3v12h-3M8 8h5M8 12h5M8 16h3',
		'aegis-docs'               => 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h6M9 17h6',
		'aegis-forms'              => 'M5 4h14v16H5zM8 9h8M8 13h8M8 17h4',
		'aegis-audio'              => 'M9 18V5l10-2v13M9 18a3 3 0 11-3-3 3 3 0 013 3zM19 16a3 3 0 11-3-3 3 3 0 013 3z',
		'aegis-video'              => 'M3 6h12v12H3zM15 10l6-3v10l-6-3',
		'aegis-global-styles'      => 'M12 3a9 9 0 100 18c2 0 1-3 3-3h3c2 0 3-3 3-6a9 9 0 00-9-9zM7 11v.01M10 7v.01M15 7v.01',
		'aegis-video-analytics'    => 'M4 20V10M10 20V4M16 20v-7M20 20H3',
		'aegis-dashboard'          => 'M4 11l8-7 8 7v8a1 1 0 01-1 1h-4v-6H9v6H5a1 1 0 01-1-1z',
		'aegis-blocks'             => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
		'aegis-modals'             => 'M3 5h18v14H3zM3 9h18M16 13l3 3M19 13l-3 3',
		'aegis-hook-patterns'      => 'M12 3v11a4 4 0 11-8 0M12 3l-3 3M12 3l3 3',
		'aegis-snippets'           => 'M9 7l-5 5 5 5M15 7l5 5-5 5',
		'aegis-visibility-presets' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 9a3 3 0 100 6 3 3 0 000-6z',
		'aegis-settings'           => 'M6 3v12M6 15a3 3 0 103 3M18 3v6a6 6 0 01-6 6H9',
		'aegis-integrations'       => 'M7 8h13l-4-4M17 16H4l4 4',
		'aegis-connectors'         => 'M9 3v5M15 3v5M6 8h12v3a6 6 0 01-12 0zM12 17v4',
		'aegis-performance'        => 'M4 18a8 8 0 1116 0M12 18l4-6',
		'aegis-general-settings'   => 'M4 7h10M18 7h2M4 17h2M10 17h10M16 5v4M8 15v4',
		'aegis-license'            => 'M12 3l8 3v6c0 4.5-3.3 7.9-8 9-4.7-1.1-8-4.5-8-9V6zM9 12l2 2 4-4',
	);

	/**
	 * Renderer, for the header's text and links.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Constructor.
	 *
	 * @param Renderer $renderer Renderer instance.
	 */
	public function __construct( Renderer $renderer ) {
		$this->renderer = $renderer;
	}

	/**
	 * Hooks.
	 */
	public function init(): void {
		add_action( 'in_admin_header', array( $this, 'render_bar' ), 15 );
		add_action( 'in_admin_header', array( $this, 'render_nav' ), 20 );
		add_action( 'all_admin_notices', array( $this, 'render_head' ), PHP_INT_MIN );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Screens that use the new header, keyed by page slug.
	 *
	 * Each entry takes: `area` (home, build, settings or plugins), `label` (when
	 * the page has no menu item), `icon` (a 24px outline path) and `frame`: `dash`
	 * for the shell, or `own` when the plugin draws its own rail and header and
	 * only needs the top bar gone.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function screens(): array {
		$screens = array();

		$areas = array(
			'home'     => array( 'aegis-dashboard' ),
			'build'    => array( 'aegis-blocks', 'aegis-modals', 'aegis-hook-patterns', 'aegis-snippets', 'aegis-visibility-presets' ),
			'settings' => array( 'aegis-settings', 'aegis-general-settings', 'aegis-integrations', 'aegis-connectors', 'aegis-performance' ),
		);

		foreach ( $areas as $area => $slugs ) {
			foreach ( $slugs as $slug ) {
				$screens[ $slug ] = array( 'area' => $area );
			}
		}

		// Aegis Pro prints its own License page, so it lists that page itself.
		if ( ! defined( 'AEGIS_PRO_VERSION' ) && ! class_exists( '\\Aegis\\Pro\\License\\AdminPage' ) ) {
			$screens['aegis-license'] = array( 'area' => 'plugins' );
		}

		/**
		 * Filters the Aegis admin screens that use the new header.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, array<string, string>> $screens Entries keyed by page slug.
		 */
		$screens = (array) apply_filters( 'aegis_admin_shell_screens', $screens );

		// A child screen sits in its parent's section, whatever area its plugin named.
		foreach ( self::PARENTS as $child => $parent ) {
			if ( isset( $screens[ $child ], $screens[ $parent ] ) ) {
				$screens[ $child ]['area'] = $screens[ $parent ]['area'];
			}
		}

		return $screens;
	}

	/**
	 * Current screen's entry, or null when it keeps the top bar.
	 *
	 * @return array<string, string>|null
	 */
	public static function current(): ?array {
		$page = self::page();

		if ( '' === $page ) {
			return null;
		}

		$screens = self::screens();

		if ( ! isset( $screens[ $page ] ) ) {
			return null;
		}

		return (array) $screens[ $page ] + array(
			'area'  => 'plugins',
			'label' => '',
			'icon'  => '',
			'frame' => 'dash',
		);
	}

	/**
	 * Whether Aegis Dash draws the shell on this screen.
	 */
	public static function is_shell(): bool {
		$screen = self::current();

		return null !== $screen && 'own' !== $screen['frame'];
	}

	/**
	 * Body classes the stylesheet hangs on.
	 *
	 * @param string $classes Space-separated admin body classes.
	 */
	public function body_class( string $classes ): string {
		$screen = self::current();

		if ( null === $screen ) {
			return $classes;
		}

		return $classes . ( 'own' === $screen['frame'] ? ' aegis-no-topbar' : ' aegis-no-topbar aegis-shell' );
	}

	/**
	 * The bar across the top, on every screen on the new header.
	 */
	public function render_bar(): void {
		$screen = self::current();

		if ( null === $screen ) {
			return;
		}

		$page   = self::page();
		$data   = $this->renderer->header_data( $page );
		$parent = self::PARENTS[ $page ] ?? '';
		$areas  = $this->area_names();
		$area   = (string) ( $screen['area'] ?? 'plugins' );
		$labels = $this->menu_labels();
		?>
		<div class="aegis-app-bar">
			<a class="aegis-app-brand" href="<?php echo esc_url( self::url( 'aegis-dashboard' ) ); ?>">
				<?php Renderer::render_brand_icon( 20 ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Aegis Dashboard', 'aegis-dash' ); ?></span>
			</a>
			<span class="aegis-app-badge"><?php echo esc_html( $data['is_pro'] ? __( 'Pro', 'aegis-dash' ) : __( 'Free', 'aegis-dash' ) ); ?></span>
			<nav class="aegis-app-trail" aria-label="<?php esc_attr_e( 'Breadcrumbs', 'aegis-dash' ); ?>">
				<ol class="aegis-app-crumbs">
					<?php if ( 'aegis-dashboard' !== $page ) : ?>
						<li><a href="<?php echo esc_url( self::url( 'aegis-dashboard' ) ); ?>"><?php esc_html_e( 'Dashboard', 'aegis-dash' ); ?></a></li>
						<?php if ( isset( $areas[ $area ] ) && 'home' !== $area ) : ?>
							<li><?php echo esc_html( $areas[ $area ] ); ?></li>
						<?php endif; ?>
						<?php if ( '' !== $parent && isset( $labels[ $parent ] ) ) : ?>
							<li><a href="<?php echo esc_url( self::url( $parent ) ); ?>"><?php echo esc_html( $labels[ $parent ] ); ?></a></li>
						<?php endif; ?>
					<?php endif; ?>
					<li aria-current="page"><?php echo esc_html( $data['label'] ); ?></li>
				</ol>
			</nav>
			<div class="aegis-app-links">
				<?php if ( $data['get_pro_url'] !== '' ) : ?>
					<a href="<?php echo esc_url( $data['get_pro_url'] ); ?>"><?php esc_html_e( 'Get Pro', 'aegis-dash' ); ?></a>
				<?php endif; ?>
				<?php if ( $data['settings_url'] !== '' ) : ?>
					<a href="<?php echo esc_url( $data['settings_url'] ); ?>"><?php self::icon( 'settings' ); ?><?php esc_html_e( 'Settings', 'aegis-dash' ); ?></a>
				<?php endif; ?>
				<?php
				if ( $data['donate_url'] !== '' ) {
					self::external_link( $data['donate_url'], 'donate', __( 'Donate', 'aegis-dash' ) );
				}
				self::external_link( $data['support_url'], 'support', __( 'Support', 'aegis-dash' ) );
				self::external_link( $data['docs_url'], 'docs', __( 'Docs', 'aegis-dash' ) );
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Icon rail and section list, printed beside the page body.
	 */
	public function render_nav(): void {
		if ( ! self::is_shell() ) {
			return;
		}

		$page    = self::page();
		$screens = self::screens();
		$labels  = $this->menu_labels();
		$areas   = $this->area_names();
		$active  = self::PARENTS[ $page ] ?? $page;

		// Pages in menu order, then those without a menu item.
		$order = array_unique( array_merge( array_keys( $labels ), array_keys( $screens ) ) );
		$items = array();

		foreach ( $order as $slug ) {
			if ( ! isset( $screens[ $slug ] ) || isset( self::PARENTS[ $slug ] ) ) {
				continue;
			}

			$label = $labels[ $slug ] ?? (string) ( $screens[ $slug ]['label'] ?? '' );

			if ( '' !== $label ) {
				$area                    = (string) ( $screens[ $slug ]['area'] ?? 'plugins' );
				$items[ $area ][ $slug ] = $label;
			}
		}

		$current = (string) ( $screens[ $page ]['area'] ?? 'plugins' );
		?>
		<?php
		// Applied before the first paint, so that a dark screen does not flash light.
		wp_print_inline_script_tag( 'try{var s=localStorage,c=document.body.classList;c.toggle("is-dark","dark"===s.getItem("aegisAdminTheme"));c.toggle("is-nav-closed","1"===s.getItem("aegisAdminNavClosed"))}catch(e){}' );
		?>
		<div class="aegis-app-rail">
			<?php foreach ( $areas as $key => $name ) : ?>
				<?php
				if ( empty( $items[ $key ] ) ) {
					continue;
				}
				?>
				<a class="aegis-app-tool<?php echo $key === $current ? ' is-active' : ''; ?>" href="<?php echo esc_url( self::url( (string) array_key_first( $items[ $key ] ) ) ); ?>" title="<?php echo esc_attr( $name ); ?>" aria-label="<?php echo esc_attr( $name ); ?>"><?php self::icon( $key ); ?></a>
			<?php endforeach; ?>
			<button type="button" class="aegis-app-tool aegis-app-theme" data-aegis-app="theme" aria-pressed="false" aria-label="<?php esc_attr_e( 'Dark Appearance', 'aegis-dash' ); ?>">
				<span class="aegis-app-moon"><?php self::icon( 'moon' ); ?></span>
				<span class="aegis-app-sun"><?php self::icon( 'sun' ); ?></span>
			</button>
		</div>
		<nav class="aegis-app-nav" aria-label="<?php esc_attr_e( 'Aegis Sections', 'aegis-dash' ); ?>">
			<div class="aegis-app-navhead">
				<span><?php echo esc_html( $areas[ $current ] ?? $areas['plugins'] ); ?></span>
				<button type="button" class="aegis-app-tool" data-aegis-app="nav" aria-expanded="true" aria-label="<?php esc_attr_e( 'Show Section Names', 'aegis-dash' ); ?>"><?php self::icon( 'panel' ); ?></button>
			</div>
			<?php foreach ( $items[ $current ] ?? array() as $slug => $label ) : ?>
				<a class="aegis-app-link" href="<?php echo esc_url( self::url( (string) $slug ) ); ?>" title="<?php echo esc_attr( $label ); ?>"<?php echo $slug === $active ? ' aria-current="page"' : ''; ?>>
					<?php self::icon( 'page', (string) ( $screens[ $slug ]['icon'] ?? self::PAGE_ICONS[ $slug ] ?? '' ) ); ?>
					<span><?php echo esc_html( $label ); ?></span>
				</a>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	/**
	 * Title and note, printed above the notices and the page.
	 */
	public function render_head(): void {
		if ( ! self::is_shell() ) {
			return;
		}

		$page = self::page();
		$data = $this->renderer->header_data( $page );
		?>
		<div class="aegis-app-head">
			<p class="aegis-app-title" role="heading" aria-level="1"><?php echo esc_html( $data['label'] ); ?></p>
			<?php if ( $data['description'] !== '' ) : ?>
				<div class="aegis-app-banner">
					<?php self::icon( 'info' ); ?>
					<p><?php echo wp_kses( $data['description'], array( 'a' => array( 'href' => true ) ) ); ?></p>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Names of the sections in the side navigation and the breadcrumbs.
	 *
	 * @return array<string, string>
	 */
	private function area_names(): array {
		return array(
			'home'     => __( 'Overview', 'aegis-dash' ),
			'build'    => __( 'Build', 'aegis-dash' ),
			'settings' => __( 'Settings', 'aegis-dash' ),
			'plugins'  => __( 'Plugins', 'aegis-dash' ),
		);
	}

	/**
	 * Menu labels of the Aegis submenu, keyed by page slug.
	 *
	 * @return array<string, string>
	 */
	private function menu_labels(): array {
		global $submenu;

		$labels = array();

		foreach ( (array) ( $submenu['aegis-dashboard'] ?? array() ) as $item ) {
			$label = trim( wp_strip_all_tags( (string) preg_replace( '#<span.*?</span>#s', '', (string) ( $item[0] ?? '' ) ) ) );
			$slug  = (string) ( $item[2] ?? '' );

			if ( '' !== $label && '' !== $slug ) {
				$labels[ $slug ] = $label;
			}
		}

		return $labels;
	}

	/**
	 * Current admin page slug.
	 */
	private static function page(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		return isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';
	}

	/**
	 * Address of a page.
	 *
	 * @param string $slug Page slug.
	 */
	private static function url( string $slug ): string {
		return admin_url( 'admin.php?page=' . rawurlencode( $slug ) );
	}

	/**
	 * A link in the bar that leaves the site.
	 *
	 * @param string $url   Address.
	 * @param string $icon  Icon name.
	 * @param string $label Visible text.
	 */
	private static function external_link( string $url, string $icon, string $label ): void {
		?>
		<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php self::icon( $icon ); ?><?php echo esc_html( $label ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'aegis-dash' ); ?></span></a>
		<?php
	}

	/**
	 * Print an outline icon.
	 *
	 * @param string $name Icon name.
	 * @param string $path Path that replaces the named one.
	 */
	private static function icon( string $name, string $path = '' ): void {
		?>
		<svg class="aegis-app-icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="<?php echo esc_attr( '' !== $path ? $path : ( self::ICONS[ $name ] ?? '' ) ); ?>"/></svg>
		<?php
	}
}
