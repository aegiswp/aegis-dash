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

use Aegis\Plugin\Icons\Registry;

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
	 * Section list icons of Aegis Dash's own pages, by registry name.
	 */
	private const PAGE_ICONS = array(
		'aegis-ads'                => 'advertising',
		'aegis-press'              => 'newspaper',
		'aegis-docs'               => 'documentation',
		'aegis-forms'              => 'form',
		'aegis-audio'              => 'music',
		'aegis-video'              => 'camera-video',
		'aegis-global-styles'      => 'palette',
		'aegis-video-analytics'    => 'analytics',
		'aegis-dashboard'          => 'home',
		'aegis-blocks'             => 'build',
		'aegis-modals'             => 'modal',
		'aegis-hook-patterns'      => 'hook',
		'aegis-snippets'           => 'code',
		'aegis-visibility-presets' => 'eye',
		'aegis-settings'           => 'branch',
		'aegis-integrations'       => 'swap',
		'aegis-connectors'         => 'plugins',
		'aegis-performance'        => 'gauge',
		'aegis-general-settings'   => 'settings',
		'aegis-license'            => 'shield-check',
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
	 * only needs the top bar gone. A `dash` entry may also carry `sections` (a list
	 * of `array{id: string, label: string, icon?: string, group?: string}`) and
	 * `section`, the id shown first. The sections are listed under the page in the
	 * section list, and the current one is the last breadcrumb.
	 *
	 * @since 1.2.0
	 *
	 * @return array<string, array<string, mixed>>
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
		 * @param array<string, array<string, mixed>> $screens Entries keyed by page slug.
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
	 * @since 1.2.0
	 *
	 * @return array<string, mixed>|null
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
	 * Sections an add-on page lists in the section list, cleaned up.
	 *
	 * Entries without a usable id or label are dropped, and the ids are made unique.
	 *
	 * @since 1.2.0
	 *
	 * @param array<string, mixed> $screen Screen entry.
	 *
	 * @return array<int, array{id: string, label: string, icon: string, group: string}>
	 */
	private static function sections( array $screen ): array {
		if ( 'own' === ( $screen['frame'] ?? 'dash' ) || ! is_array( $screen['sections'] ?? null ) ) {
			return array();
		}

		$sections = array();

		foreach ( $screen['sections'] as $section ) {
			$id    = is_array( $section ) ? sanitize_key( (string) ( $section['id'] ?? '' ) ) : '';
			$label = is_array( $section ) ? trim( wp_strip_all_tags( (string) ( $section['label'] ?? '' ) ) ) : '';

			if ( '' === $id || '' === $label || isset( $sections[ $id ] ) ) {
				continue;
			}

			$sections[ $id ] = array(
				'id'    => $id,
				'label' => $label,
				'icon'  => (string) ( $section['icon'] ?? '' ),
				'group' => trim( wp_strip_all_tags( (string) ( $section['group'] ?? '' ) ) ),
			);
		}

		return array_values( $sections );
	}

	/**
	 * Id of the section shown first: the one the entry names, else the first.
	 *
	 * @since 1.2.0
	 *
	 * @param array<string, mixed>                                                      $screen   Screen entry.
	 * @param array<int, array{id: string, label: string, icon: string, group: string}> $sections Cleaned sections.
	 */
	private static function first_section( array $screen, array $sections ): string {
		$wanted = sanitize_key( (string) ( $screen['section'] ?? '' ) );

		foreach ( $sections as $section ) {
			if ( $section['id'] === $wanted ) {
				return $wanted;
			}
		}

		return $sections[0]['id'] ?? '';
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

		$sections = self::is_shell() ? self::sections( $screen ) : array();
		$first    = self::first_section( $screen, $sections );
		$leaf     = '';

		foreach ( $sections as $section ) {
			if ( $section['id'] === $first ) {
				$leaf = $section['label'];
			}
		}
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
					<?php if ( '' !== $leaf ) : ?>
						<li><a href="<?php echo esc_url( self::url( $page ) ); ?>" data-aegis-crumb-page><?php echo esc_html( $data['label'] ); ?></a></li>
						<li aria-current="page" data-aegis-crumb><?php echo esc_html( $leaf ); ?></li>
					<?php else : ?>
						<li aria-current="page"><?php echo esc_html( $data['label'] ); ?></li>
					<?php endif; ?>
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
		// The screen's note sits under the bar, outside the panel, so that it does not compete with the settings.
		if ( ! self::is_shell() ) :
			// A plugin that draws its own frame puts its note in this slot.
			?>
			<div class="aegis-app-banner" data-aegis-note hidden></div>
			<?php
		elseif ( '' !== $data['description'] ) :
			?>
			<div class="aegis-app-banner">
				<?php self::icon( 'info' ); ?>
				<p><?php echo wp_kses( $data['description'], array( 'a' => array( 'href' => true ) ) ); ?></p>
			</div>
			<?php
		endif;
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

		$current  = (string) ( $screens[ $page ]['area'] ?? 'plugins' );
		$sections = self::sections( (array) ( $screens[ $page ] ?? array() ) );
		$first    = self::first_section( (array) ( $screens[ $page ] ?? array() ), $sections );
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
				<div class="aegis-app-item">
					<a class="aegis-app-link" href="<?php echo esc_url( self::url( (string) $slug ) ); ?>" title="<?php echo esc_attr( $label ); ?>"<?php echo $slug === $active ? ' aria-current="page"' : ''; ?>>
						<?php self::icon( (string) ( $screens[ $slug ]['icon'] ?? self::PAGE_ICONS[ $slug ] ?? 'page' ) ); ?>
						<span><?php echo esc_html( $label ); ?></span>
					</a>
					<?php if ( $slug === $active ) : ?>
						<button type="button" class="aegis-app-tool aegis-app-subtoggle<?php echo $sections ? ' has-sections' : ''; ?>" data-aegis-app="sub" aria-controls="aegis-app-sub" aria-expanded="true" aria-label="<?php esc_attr_e( 'Show Subsections', 'aegis-dash' ); ?>"<?php echo $sections ? '' : ' hidden'; ?>><?php self::icon( 'chevron-down' ); ?></button>
					<?php endif; ?>
				</div>
				<?php if ( $slug === $active && $sections ) : ?>
					<div class="aegis-app-sub aegis-app-sub--sections" id="aegis-app-sub" data-aegis-page="<?php echo esc_attr( $page ); ?>" data-aegis-section="<?php echo esc_attr( $first ); ?>">
						<?php
						$group = '';
						foreach ( $sections as $section ) :
							if ( $section['group'] !== $group ) :
								$group = $section['group'];
								?>
								<span class="aegis-app-subgroup"><?php echo esc_html( $group ); ?></span>
							<?php endif; ?>
							<a class="aegis-app-sublink<?php echo $section['id'] === $first ? ' is-active' : ''; ?>" href="<?php echo esc_url( self::url( $page ) . '#section=' . $section['id'] ); ?>" data-aegis-section-id="<?php echo esc_attr( $section['id'] ); ?>" title="<?php echo esc_attr( $section['label'] ); ?>"<?php echo $section['id'] === $first ? ' aria-current="true"' : ''; ?>>
								<?php if ( '' !== $section['icon'] ) : ?>
									<i class="aegis-app-subicon" aria-hidden="true"><?php self::icon( $section['icon'] ); ?></i>
								<?php endif; ?>
								<span><?php echo esc_html( $section['label'] ); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				<?php elseif ( $slug === $active ) : ?>
					<div class="aegis-app-sub" id="aegis-app-sub" hidden></div>
				<?php endif; ?>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	/**
	 * Screen title, printed above the notices and the page.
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
	 * @param string $name Registry name, or path data an add-on passed for its page.
	 */
	private static function icon( string $name ): void {
		$drawing = Registry::get( $name );

		// Add-ons may give a page its own path data instead of a registry name.
		if ( '' === $drawing && str_starts_with( $name, 'M' ) ) {
			$drawing = $name;
		}

		$args = array(
			'class' => 'aegis-app-icon',
			'size'  => 18,
		);
		$svg  = Registry::svg( '' !== $drawing ? $drawing : Registry::get( 'page' ), $args );

		echo $svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Passed through wp_kses().
	}
}
