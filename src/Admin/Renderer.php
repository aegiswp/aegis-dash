<?php
/**
 * Admin Renderer
 *
 * All admin page render methods and reusable UI component helpers
 * for the Aegis settings dashboard.
 *
 * @package Aegis
 * @since   1.0.0
 */

declare(strict_types=1);

namespace Aegis\Plugin\Admin;

use Aegis\Plugin\Settings\Repository as SettingsRepository;

/**
 * Admin Renderer class.
 */
class Renderer {

	private const DOCS_BASE = 'https://www.atmostfear-entertainment.com/docs/';

	/**
	 * Add-on screens with no published handbook. Remove a slug when its docs go live.
	 */
	private const UNPUBLISHED_DOCS = array( 'aegis-audio', 'aegis-docs', 'aegis-forms', 'aegis-press', 'aegis-video' );

	/**
	 * Path of the brand mark on a 24px grid.
	 *
	 * @since 1.2.0
	 *
	 * @var string
	 */
	public const BRAND_ICON_PATH = 'M10.06 7.75 L12.02 3.87 L13.95 7.72 L16.65 9.29 L12.03 0 L7.34 9.3 L10.06 7.75 Z M18.37 12.72 L18.2 12.36 L15.5 10.79 L17.02 13.68 L20.05 18.61 L12.02 15.17 L3.98 18.62 L6.96 13.68 L8.39 10.81 L5.67 12.39 L5.5 12.71 L0 22.87 L12.01 16.87 L24 22.94 L18.37 12.72 Z';

	/**
	 * Aegis brand mark as a data URI for wp-admin menu registration.
	 */
	public const BRAND_ICON_DATA_URI = 'data:image/svg+xml;base64,PHN2ZyB2aWV3Qm94PSIwIDAgMjQgMjQiIGZpbGw9ImN1cnJlbnRDb2xvciIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBmaWxsLXJ1bGU9ImV2ZW5vZGQiIGQ9Ik0xMC4wNiA3Ljc1IEwxMi4wMiAzLjg3IEwxMy45NSA3LjcyIEwxNi42NSA5LjI5IEwxMi4wMyAwIEw3LjM0IDkuMyBMMTAuMDYgNy43NSBaIE0xOC4zNyAxMi43MiBMMTguMiAxMi4zNiBMMTUuNSAxMC43OSBMMTcuMDIgMTMuNjggTDIwLjA1IDE4LjYxIEwxMi4wMiAxNS4xNyBMMy45OCAxOC42MiBMNi45NiAxMy42OCBMOC4zOSAxMC44MSBMNS42NyAxMi4zOSBMNS41IDEyLjcxIEwwIDIyLjg3IEwxMi4wMSAxNi44NyBMMjQgMjIuOTQgTDE4LjM3IDEyLjcyIFoiLz48L3N2Zz4=';

	/**
	 * User meta key: dashboard Getting Started section has been dismissed.
	 */
	public const GETTING_STARTED_DISMISSED_META = 'aegis_dashboard_getting_started_dismissed';

	/**
	 * Brand mark as a registered icon, for the admin menu and admin bar of WordPress 7.2.
	 *
	 * @since 1.2.0
	 *
	 * @return string Icon name, or an empty string on older WordPress versions.
	 */
	public static function admin_icon_name(): string {
		// The registry functions arrived in WordPress 7.1; check for them instead of the version so 7.0 never calls them.
		if ( ! is_wp_version_compatible( '7.2' ) || ! function_exists( 'wp_register_icon' ) || ! function_exists( 'wp_register_icon_collection' ) ) {
			return '';
		}

		$name = 'aegis-dash/aegis';

		if ( ! \WP_Icons_Registry::get_instance()->is_registered( $name ) ) {
			wp_register_icon_collection(
				'aegis-dash',
				array(
					'label'  => __( 'Aegis', 'aegis-dash' ),
					'public' => false,
				)
			);
			wp_register_icon(
				$name,
				array(
					'label'   => __( 'Aegis', 'aegis-dash' ),
					'content' => '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="' . self::BRAND_ICON_PATH . '"/></svg>',
				)
			);
		}

		return $name;
	}

	/**
	 * Output the inline Aegis brand mark SVG.
	 *
	 * @param int $size Icon width and height in pixels.
	 * @return void
	 */
	public static function render_brand_icon( int $size = 24 ): void {
		echo self::get_brand_icon_html( $size ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Brand mark SVG wrapped for inline use (admin bar, menus).
	 *
	 * @param int    $size  Icon width and height in pixels.
	 * @param string $class Wrapper class. Use `ab-icon` in the admin bar.
	 */
	public static function get_brand_icon_html( int $size = 24, string $class = 'aegis-brand-icon' ): string {
		return sprintf(
			'<span class="%2$s" aria-hidden="true"><svg viewBox="0 0 24 24" width="%1$d" height="%1$d" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="%3$s"/></svg></span>',
			$size,
			esc_attr( $class ),
			self::BRAND_ICON_PATH
		);
	}

	/**
	 * Output a dashicon or a plugin's line-art brand mark (currentColor).
	 *
	 * @param string $icon  Dashicon slug fallback.
	 * @param string $brand Optional brand name, as in the registry without `brand-`.
	 */
	public function render_ui_icon( string $icon = '', string $brand = '' ): void {
		$mark = $brand !== '' ? aegis_icon( 'brand-' . $brand ) : '';

		if ( $mark !== '' ) {
			echo '<span class="aegis-plugin-icon" aria-hidden="true">' . $mark . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Passed through wp_kses().
			return;
		}

		if ( $icon !== '' ) {
			printf(
				'<span class="dashicons dashicons-%s" aria-hidden="true"></span>',
				esc_attr( $icon )
			);
		}
	}

	/**
	 * Render the full-bleed Aegis header (identity, current screen, actions).
	 *
	 * @return void
	 */
	public function render_top_bar(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page          = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['page'] ) ) : 'aegis-dashboard';
		$pro_active    = $this->is_aegis_pro_active();
		$chrome        = $this->current_admin_chrome( $page );
		$current_label = $chrome['label'];
		$description   = $chrome['description'];

		$docs_url = $this->docs_url_for_page( $page );
		?>
		<div class="aegis-top-bar">
			<div class="aegis-top-bar-inner">
				<div class="aegis-top-bar-left">
					<a class="aegis-top-bar-brand" href="<?php echo esc_url( admin_url( 'admin.php?page=aegis-dashboard' ) ); ?>">
						<?php self::render_brand_icon( 20 ); ?>
						<span class="aegis-top-bar-product"><?php esc_html_e( 'Aegis', 'aegis-dash' ); ?></span>
						<span class="aegis-top-bar-version"><?php echo esc_html( \Aegis\Plugin\VERSION ); ?></span>
					</a>
					<?php if ( $current_label !== '' ) : ?>
						<span class="aegis-top-bar-divider" aria-hidden="true"></span>
						<span class="aegis-top-bar-screen"><?php echo esc_html( $current_label ); ?></span>
					<?php endif; ?>
					<?php if ( $pro_active ) : ?>
						<span class="aegis-top-bar-badge"><?php esc_html_e( 'Pro', 'aegis-dash' ); ?></span>
					<?php endif; ?>
				</div>
				<div class="aegis-top-bar-right">
					<?php if ( ! $pro_active ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=aegis-license' ) ); ?>" class="aegis-top-bar-link aegis-top-bar-link--pro">
							<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Get Pro', 'aegis-dash' ); ?></span>
						</a>
					<?php endif; ?>
					<?php
					$settings_url = $this->settings_url_for_page( $page );
					if ( $settings_url !== '' ) :
						?>
						<a href="<?php echo esc_url( $settings_url ); ?>" class="aegis-top-bar-link">
							<span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Settings', 'aegis-dash' ); ?></span>
						</a>
					<?php endif; ?>
					<a href="<?php echo esc_url( $docs_url ); ?>" class="aegis-top-bar-link" target="_blank" rel="noopener noreferrer">
						<span class="dashicons dashicons-book" aria-hidden="true"></span>
						<span><?php esc_html_e( 'Documentation', 'aegis-dash' ); ?></span>
						<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'aegis-dash' ); ?></span>
					</a>
				</div>
			</div>
			<?php if ( $description !== '' ) : ?>
				<div class="aegis-page-lede">
					<p><?php echo wp_kses( $description, array( 'a' => array( 'href' => true ) ) ); ?></p>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * What a screen's header shows: the same text and links as the top bar.
	 *
	 * @since 1.2.0
	 *
	 * @param string $page Admin page slug.
	 * @return array{label: string, description: string, docs_url: string, settings_url: string, get_pro_url: string, is_pro: bool, support_url: string, donate_url: string}
	 */
	public function header_data( string $page ): array {
		$licensed = $this->is_aegis_pro_active();

		return $this->current_admin_chrome( $page ) + array(
			// Add-ons whose handbook is not published yet open the plugin docs instead of a missing page.
			'docs_url'     => in_array( $page, self::UNPUBLISHED_DOCS, true ) ? self::DOCS_BASE . 'aegis/plugins/' : $this->docs_url_for_page( $page ),
			'settings_url' => $this->settings_url_for_page( $page ),
			'get_pro_url'  => $licensed ? '' : admin_url( 'admin.php?page=aegis-license' ),
			'is_pro'       => $licensed,
			'support_url'  => $licensed ? 'https://www.atmostfear-entertainment.com/account/support-tickets/' : 'https://www.facebook.com/groups/aegiswp',
			'donate_url'   => $licensed ? '' : 'https://paypal.me/aedonation',
		);
	}

	/**
	 * Current TopBar label and SubBar description for an Aegis admin screen.
	 *
	 * @param string $page Page.
	 * @return array{label: string, description: string}
	 */
	private function current_admin_chrome( string $page ): array {
		$tabs = apply_filters(
			'aegis_admin_tabs',
			array(
				'dashboard' => array(
					'label' => __( 'Dashboard', 'aegis-dash' ),
					'url'   => admin_url( 'admin.php?page=aegis-dashboard' ),
				),
			)
		);

		$tab_key = $this->tab_key_for_page( $page );
		$label   = get_admin_page_title();

		foreach ( $tabs as $key => $tab ) {
			if ( ! is_array( $tab ) || empty( $tab['url'] ) || empty( $tab['label'] ) ) {
				continue;
			}

			$query = wp_parse_url( (string) $tab['url'], PHP_URL_QUERY );
			if ( ! is_string( $query ) ) {
				continue;
			}

			$args = array();
			parse_str( $query, $args );

			if ( isset( $args['page'] ) && (string) $args['page'] === $page ) {
				$label   = (string) $tab['label'];
				$tab_key = is_string( $key ) ? $key : $tab_key;
				break;
			}
		}

		$description = $this->get_admin_page_description( $tab_key );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$subtab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$is_editing = $page === 'aegis-snippets' && isset( $_GET['edit'] );

		if ( $is_editing ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$is_new_snippet = isset( $_GET['edit'] ) && sanitize_key( wp_unslash( (string) $_GET['edit'] ) ) === 'new';
			$label          = $is_new_snippet ? __( 'Add Snippet', 'aegis-dash' ) : __( 'Edit Snippet', 'aegis-dash' );
			$description = __( 'Write the code, choose a type, and pick where it should run.', 'aegis-dash' );
		} elseif ( $page === 'aegis-snippets' && $subtab === 'settings' ) {
			$description = __( 'Control PHP snippets, Safe Mode, frontend previews, and custom injection locations.', 'aegis-dash' );
		} elseif ( $page === 'aegis-hook-patterns' ) {
			$description = sprintf(
				'%s <a href="%s">%s</a>',
				esc_html__( 'Inject block layouts at theme and WordPress hooks.', 'aegis-dash' ),
				esc_url( admin_url( 'admin.php?page=aegis-snippets' ) ),
				esc_html__( 'Use a code snippet instead', 'aegis-dash' )
			);
		} elseif ( $page === 'aegis-visibility-presets' ) {
			$description = sprintf(
				'%s <a href="%s">%s</a>',
				esc_html__( 'Save reusable visibility rule sets for the block editor.', 'aegis-dash' ),
				esc_url( admin_url( 'admin.php?page=aegis-settings' ) ),
				esc_html__( 'Manage Condition Types', 'aegis-dash' )
			);
		}

		return array(
			'label'       => $label,
			'description' => $description,
		);
	}

	/**
	 * Settings screen for the current Aegis page, if it has one.
	 *
	 * @param string $page Page.
	 */
	private function settings_url_for_page( string $page ): string {
		if ( $page === 'aegis-snippets' ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : '';

			if ( $tab === 'settings' ) {
				return '';
			}

			return admin_url( 'admin.php?page=aegis-snippets&tab=settings' );
		}

		$urls = array(
			'aegis-modals'              => admin_url( 'admin.php?page=aegis-blocks#modal' ),
			'aegis-hook-patterns'       => admin_url( 'admin.php?page=aegis-settings' ),
			'aegis-visibility-presets'  => admin_url( 'admin.php?page=aegis-settings' ),
		);

		/**
		 * Filters the TopBar "Settings" link for an Aegis admin page.
		 *
		 * @param string $url  Settings URL, or empty for none.
		 * @param string $page Admin page slug.
		 */
		return (string) apply_filters( 'aegis_admin_settings_url', $urls[ $page ] ?? '', $page );
	}

	/**
	 * TopBar "Documentation" link. Aegis docs by default; a screen can point at its own.
	 *
	 * @param string $page Admin page slug.
	 */
	private function docs_url_for_page( string $page ): string {
		/**
		 * Filters the TopBar "Documentation" link for an Aegis admin page.
		 *
		 * @param string $url  Documentation URL.
		 * @param string $page Admin page slug.
		 */
		$base = self::DOCS_BASE . 'aegis/plugins/';

		// Each screen opens its own page on the live site.
		$pages = array(
			'aegis-dashboard'          => 'dash/dashboard-overview',
			'aegis-blocks'             => 'dash/block-variations',
			'aegis-modals'             => 'dash/modals',
			'aegis-hook-patterns'      => 'dash/hook-patterns',
			'aegis-snippets'           => 'dash/code-snippets',
			'aegis-visibility-presets' => 'dash/visibility-presets',
			'aegis-settings'           => 'dash/conditional-logic',
			'aegis-integrations'       => 'dash/integrations-dashboard',
			'aegis-connectors'         => 'dash/connectors',
			'aegis-performance'        => 'dash/performance',
			'aegis-general-settings'   => 'dash/general-settings',
			'aegis-ads'                => 'ads',
			'aegis-docs'               => 'docs',
			'aegis-license'            => 'pro/license',
			'aegis-global-styles'      => 'pro/block-utilities',
			'aegis-video-analytics'    => 'pro/analytics-pro',
		);

		$url = $base . ( $pages[ $page ] ?? 'dash' ) . '/';

		return (string) apply_filters( 'aegis_admin_docs_url', $url, $page );
	}

	/**
	 * Tabs key for page.
	 *
	 * @param string $page Page.
	 *
	 * @return string
	 */
	private function tab_key_for_page( string $page ): string {
		$map = array(
			'aegis-dashboard'          => 'dashboard',
			'aegis-blocks'             => 'blocks',
			'aegis-modals'             => 'modals',
			'aegis-hook-patterns'      => 'hook-patterns',
			'aegis-snippets'           => 'snippets',
			'aegis-visibility-presets' => 'visibility-presets',
			'aegis-settings'           => 'conditional-logic',
			'aegis-integrations'       => 'integrations',
			'aegis-connectors'         => 'connectors',
			'aegis-performance'        => 'performance',
			'aegis-general-settings'   => 'general-settings',
			'aegis-license'          => 'license',
			'aegis-video-analytics'  => 'video-analytics',
			'aegis-global-styles'    => 'global-styles',
		);

		return $map[ $page ] ?? '';
	}

	/**
	 * Render the page tabs navigation.
	 *
	 * @param string $active_tab The currently active tab.
	 * @return void
	 */
	public function render_page_tabs( string $active_tab = 'dashboard' ): void {
		$this->render_admin_chrome( $active_tab );
	}

	/**
	 * Render the WordPress admin page wrapper (legacy shell removed — use WP admin menu).
	 *
	 * @param string $active_tab        Unused. Kept for backward compatibility.
	 * @param string $page_title        Unused.
	 * @param string $page_description  Unused.
	 */
	public function render_admin_chrome( string $active_tab = 'dashboard', string $page_title = '', string $page_description = '' ): void {
		unset( $active_tab, $page_title, $page_description );
	}

	/**
	 * Close the admin shell opened by render_admin_chrome().
	 */
	public function render_admin_chrome_close(): void {
		// No-op — custom sidebar shell removed.
	}

	/**
	 * Dashicon slug for a primary admin navigation item.
	 *
	 * @param string $tab_key Tab key.
	 */
	private function get_tab_icon( string $tab_key ): string {
		$icons = array(
			'dashboard'         => 'dashboard',
			'blocks'            => 'block-default',
			'conditional-logic' => 'filter',
			'integrations'      => 'admin-plugins',
			'connectors'        => 'cloud',
			'hook-patterns'      => 'admin-links',
			'snippets'           => 'editor-code',
			'visibility-presets' => 'visibility',
			'modals'            => 'welcome-widgets-menus',
			'general-settings'  => 'admin-settings',
			'license'           => 'awards',
		);

		return $icons[ $tab_key ] ?? 'admin-generic';
	}

	/**
	 * Default page description for primary admin screens.
	 *
	 * @param string $tab_key Tab key.
	 */
	private function get_admin_page_description( string $tab_key ): string {
		$descriptions = array(
			'dashboard'         => __( 'Overview of your Aegis setup, quick actions, and system status.', 'aegis-dash' ),
			'blocks'            => __( 'Enable or disable blocks enhancements provided by the framework.', 'aegis-dash' ),
			'modals'            => __( 'Modals on this site. Feature flags stay on Blocks → Modal.', 'aegis-dash' ),
			'hook-patterns'      => __( 'Inject block layouts at theme and WordPress hooks.', 'aegis-dash' ),
			'snippets'           => __( 'Add CSS, JavaScript, HTML, or PHP at injection locations across your site.', 'aegis-dash' ),
			'visibility-presets' => __( 'Save reusable visibility rule sets for the block editor.', 'aegis-dash' ),
			'conditional-logic' => __( 'Enable or disable conditional logic features for the block editor.', 'aegis-dash' ),
			'integrations'      => __( 'Enable or disable third-party plugin integrations.', 'aegis-dash' ),
			'connectors'        => __( 'Connect BunnyCDN, Google Maps, and analytics providers.', 'aegis-dash' ),
			'performance'       => __( 'Site-wide frontend optimizations. WordPress already lazy-loads images and may prefetch in-viewport links.', 'aegis-dash' ),
			'general-settings'  => __( 'Configure general theme settings and features.', 'aegis-dash' ),
			'license'           => ( function_exists( 'aegis_pro_is_licensed' ) && aegis_pro_is_licensed() )
				? __( 'Your license key is active. Manage it here, or deactivate it to move it to another site.', 'aegis-dash' )
				: __( 'Activate your license key to unlock Pro features and receive automatic updates.', 'aegis-dash' ),
			'video-analytics'   => __( 'View video performance metrics, audience retention, and engagement data.', 'aegis-dash' ),
		);

		/**
		 * Filters the SubBar description for an Aegis admin tab.
		 *
		 * @param string $description Description.
		 * @param string $tab_key     Tab key from aegis_admin_tabs.
		 */
		return (string) apply_filters( 'aegis_admin_page_description', $descriptions[ $tab_key ] ?? '', $tab_key );
	}

	/**
	 * Render a toggle control.
	 *
	 * @param string $group   Settings group.
	 * @param string $key     Setting key.
	 * @param string $label   Toggle label.
	 * @param string $desc    Toggle description.
	 * @param array  $options Current options.
	 * @param string $icon         Optional dashicon name.
	 * @param string $option_name  Option key for input name (default: conditional logic).
	 * @param string $plugin_check    Optional Integrations Registry key. Auto-detected for plugin-dependent conditionals.
	 * @param bool   $force_disabled  Extra lock (parent integration off).
	 * @return void
	 */
	public function render_toggle( string $group, string $key, string $label, string $desc, array $options, string $icon = 'admin-generic', string $option_name = SettingsRepository::OPTION_NAME, string $plugin_check = '', bool $force_disabled = false ): void {
		$name     = $option_name . "[{$group}][{$key}]";
		$defaults = $this->get_conditional_defaults_for_option( $option_name );

		if ( $plugin_check === '' && $option_name === SettingsRepository::OPTION_NAME && class_exists( '\Aegis\Plugin\Conditionals\Settings' ) ) {
			$plugin_check = \Aegis\Plugin\Conditionals\Settings::plugin_check_for( $group, $key );
		}

		$plugin_status = $plugin_check !== '' ? $this->get_plugin_status( $plugin_check ) : array(
			'class' => '',
			'label' => '',
		);
		$plugin_active = $plugin_check === '' || $plugin_status['class'] === 'active';
		$is_pro        = $option_name === SettingsRepository::OPTION_NAME
			&& class_exists( '\Aegis\Plugin\Conditionals\Settings' )
			&& \Aegis\Plugin\Conditionals\Settings::is_pro_feature( $group, $key );
		$pro_locked    = $is_pro && ! $this->is_aegis_pro_active();
		$is_disabled   = ! $plugin_active || $pro_locked || $force_disabled;
		$checked       = ! $is_disabled && ( $options[ $group ][ $key ] ?? $defaults[ $group ][ $key ] );
		$classes       = 'aegis-ui-setting';

		if ( $pro_locked ) {
			$classes .= ' is-pro';
		}

		if ( $is_disabled ) {
			$classes .= ' is-disabled';
		}
		?>
		<div class="<?php echo esc_attr( $classes ); ?>">
			<div class="aegis-ui-setting-main">
				<div class="aegis-ui-setting-icon">
					<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>"></span>
				</div>
				<div class="aegis-ui-setting-text">
					<h3>
						<?php echo esc_html( $label ); ?>
						<?php if ( $plugin_check !== '' && ! $plugin_active ) : ?>
							<span class="aegis-ui-pill aegis-ui-pill--<?php echo $plugin_status['class'] === 'active' ? 'ok' : 'warn'; ?>">
								<?php echo esc_html( $plugin_status['label'] ); ?>
							</span>
						<?php endif; ?>
						<?php if ( $pro_locked ) : ?>
							<span class="aegis-pro-badge">
								<span class="dashicons dashicons-star-filled"></span>
								<?php esc_html_e( 'Pro Feature', 'aegis-dash' ); ?>
							</span>
						<?php endif; ?>
					</h3>
					<p><?php echo esc_html( $desc ); ?></p>
				</div>
			</div>
			<label class="aegis-ui-switch">
				<input type="checkbox" aria-label="<?php echo esc_attr( $label ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $checked ); ?> <?php disabled( $is_disabled ); ?>>
				<span></span>
			</label>
		</div>
		<?php
	}

	/**
	 * Render a block toggle control.
	 *
	 * @param string $key         Setting key.
	 * @param string $label       Toggle label.
	 * @param string $desc        Toggle description.
	 * @param array  $options     Current options.
	 * @param string $icon        Dashicon name.
	 * @param string $option_name Option name to read defaults from.
	 * @return void
	 */
	public function render_block_toggle( string $key, string $label, string $desc, array $options, string $icon = 'block-default', string $option_name = SettingsRepository::BLOCKS_OPTION ): void {
		$name     = $option_name . "[{$key}]";
		$defaults = $this->get_blocks_defaults_for_option( $option_name );
		$checked  = $options[ $key ] ?? $defaults[ $key ];
		?>
		<div class="aegis-ui-setting">
			<div class="aegis-ui-setting-main">
				<div class="aegis-ui-setting-icon">
					<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>"></span>
				</div>
				<div class="aegis-ui-setting-text">
					<h3><?php echo esc_html( $label ); ?></h3>
					<p><?php echo esc_html( $desc ); ?></p>
				</div>
			</div>
			<label class="aegis-ui-switch">
				<input type="checkbox" aria-label="<?php echo esc_attr( $label ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $checked ); ?>>
				<span></span>
			</label>
		</div>
		<?php
	}

	/**
	 * Render a block toggle control with features support.
	 *
	 * @param string $key         Setting key.
	 * @param string $label       Toggle label.
	 * @param string $desc        Toggle description.
	 * @param array  $options     Current options.
	 * @param string $icon        Dashicon name.
	 * @param string $option_name Option name to read defaults from.
	 * @return void
	 */
	public function render_block_toggle_with_features( string $key, string $label, string $desc, array $options, string $icon = 'block-default', string $option_name = SettingsRepository::BLOCKS_OPTION ): void {
		$name     = $option_name . "[{$key}]";
		$defaults = $this->get_blocks_defaults_for_option( $option_name );
		$checked  = $options[ $key ] ?? $defaults[ $key ];
		?>
		<div class="aegis-ui-setting">
			<div class="aegis-ui-setting-main">
				<div class="aegis-ui-setting-icon">
					<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>"></span>
				</div>
				<div class="aegis-ui-setting-text">
					<h3><?php echo esc_html( $label ); ?></h3>
					<p><?php echo esc_html( $desc ); ?></p>
				</div>
			</div>
			<label class="aegis-ui-switch">
				<input type="checkbox" aria-label="<?php echo esc_attr( $label ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $checked ); ?> class="aegis-block-main-toggle">
				<span></span>
			</label>
		</div>
		<?php
	}

	/**
	 * Render a block feature toggle control (sub-option).
	 *
	 * @param string $key            Setting key.
	 * @param string $label          Toggle label.
	 * @param string $desc           Toggle description.
	 * @param array  $options        Current options.
	 * @param string $icon           Dashicon name.
	 * @param bool   $is_pro         Whether this is a Pro feature.
	 * @param bool   $force_disabled Force the toggle to be disabled (e.g., when handled by another plugin).
	 * @param string $option_name    Option name to read defaults from.
	 * @return void
	 */
	public function render_block_feature_toggle( string $key, string $label, string $desc, array $options, string $icon = 'admin-generic', bool $is_pro = false, bool $force_disabled = false, string $option_name = SettingsRepository::BLOCKS_OPTION ): void {
		$name        = $option_name . "[{$key}]";
		$defaults    = $this->get_blocks_defaults_for_option( $option_name );
		$has_pro     = $this->is_aegis_pro_active();
		// A Pro toggle stays off while Aegis Pro is missing, whatever an older save holds.
		$checked     = ( $is_pro && ! $has_pro ) ? false : ( $options[ $key ] ?? $defaults[ $key ] ?? false );
		$is_disabled = ( $is_pro && ! $has_pro ) || $force_disabled;

		$classes = 'aegis-ui-setting';
		if ( $is_pro && ! $has_pro ) {
			$classes .= ' is-pro';
		}
		if ( $is_disabled ) {
			$classes .= ' is-disabled';
		}
		?>
		<div class="<?php echo esc_attr( $classes ); ?>">
			<div class="aegis-ui-setting-main">
				<div class="aegis-ui-setting-icon">
					<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>"></span>
				</div>
				<div class="aegis-ui-setting-text">
					<h3>
						<?php echo esc_html( $label ); ?>
						<?php if ( $is_pro && ! $has_pro ) : ?>
							<span class="aegis-pro-badge">
								<span class="dashicons dashicons-star-filled"></span>
								<?php echo $has_pro ? esc_html__( 'Pro', 'aegis-dash' ) : esc_html__( 'Pro Feature', 'aegis-dash' ); ?>
							</span>
						<?php endif; ?>
					</h3>
					<p><?php echo esc_html( $desc ); ?></p>
				</div>
			</div>
			<label class="aegis-ui-switch">
				<input type="checkbox" aria-label="<?php echo esc_attr( $label ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $checked ); ?> <?php disabled( $is_disabled ); ?>>
				<span></span>
			</label>
		</div>
		<?php
	}

	/**
	 * Check if Aegis Pro plugin is active.
	 *
	 * @return bool
	 */
	public function is_aegis_pro_active(): bool {
		// Pro features follow the licence, not the plugin: one key, entered in Aegis Pro, unlocks them everywhere.
		return function_exists( 'aegis_pro_is_licensed' ) ? aegis_pro_is_licensed() : defined( 'AEGIS_PRO_VERSION' );
	}

	/**
	 * Render an integration toggle control.
	 *
	 * @param string $key          Setting key.
	 * @param string $label        Toggle label.
	 * @param string $desc         Toggle description.
	 * @param array  $options      Current options.
	 * @param string $plugin_check Plugin check identifier.
	 * @param string $icon         Dashicon name.
	 * @param string $option_name  Option name to read defaults from.
	 * @param string $brand        Optional brand name, as in the icon registry without `brand-`.
	 * @return void
	 */
	public function render_integration_toggle( string $key, string $label, string $desc, array $options, string $plugin_check = '', string $icon = 'admin-plugins', string $option_name = SettingsRepository::INTEGRATIONS_OPTION, string $brand = '' ): void {
		$defaults      = class_exists( '\Aegis\Plugin\Integrations\Settings' )
			? \Aegis\Plugin\Integrations\Settings::INTEGRATION_DEFAULTS
			: ( class_exists( \Aegis\Plugin\Settings\Repository::class )
				? \Aegis\Plugin\Settings\Repository::INTEGRATION_DEFAULTS
				: array() );
		$name          = $option_name . "[{$key}]";
		$checked       = $options[ $key ] ?? $defaults[ $key ];
		$plugin_status = $this->get_plugin_status( $plugin_check );
		$is_installed  = $plugin_check === '' || $plugin_status['class'] === 'active';
		$is_enabled    = $is_installed && $checked;
		?>
		<div class="aegis-ui-setting <?php echo ! $is_installed ? 'is-disabled' : ''; ?>">
			<div class="aegis-ui-setting-main">
				<div class="aegis-ui-setting-icon">
					<?php $this->render_ui_icon( $icon, $brand ); ?>
				</div>
				<div class="aegis-ui-setting-text">
					<h3>
						<?php echo esc_html( $label ); ?>
						<?php if ( $plugin_check ) : ?>
							<span class="aegis-ui-pill aegis-ui-pill--<?php echo $plugin_status['class'] === 'active' ? 'ok' : 'warn'; ?>">
								<?php echo esc_html( $plugin_status['label'] ); ?>
							</span>
						<?php endif; ?>
					</h3>
					<p><?php echo esc_html( $desc ); ?></p>
				</div>
			</div>
			<label class="aegis-ui-switch">
				<input type="checkbox" aria-label="<?php echo esc_attr( $label ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $is_enabled ); ?> <?php disabled( ! $is_installed ); ?>>
				<span></span>
			</label>
		</div>
		<?php
		$seo_plugins = array( 'rank_math', 'yoast_seo', 'aioseo', 'seopress' );

		if ( in_array( $key, $seo_plugins, true ) && $is_installed ) :
			$plugin_label = $label;
			$seo_locked   = ! $is_enabled;
			?>
		<div class="aegis-ui-nested">
			<div class="aegis-ui-setting <?php echo $seo_locked ? ' is-disabled' : ''; ?>">
				<div class="aegis-ui-setting-main">
					<div class="aegis-ui-setting-icon">
						<span class="dashicons dashicons-editor-help"></span>
					</div>
					<div class="aegis-ui-setting-text">
						<h3><?php esc_html_e( 'FAQ Schema', 'aegis-dash' ); ?></h3>
						<p>
							<?php
							printf(
								/* translators: %s: SEO plugin name */
								esc_html__( 'Let %s handle FAQ Schema for Accordion List. When enabled, built-in FAQPage markup is suppressed.', 'aegis-dash' ),
								esc_html( $plugin_label )
							);
							?>
						</p>
					</div>
				</div>
				<label class="aegis-ui-switch">
					<input type="checkbox" name="<?php echo esc_attr( $option_name . '[seo_faq_schema]' ); ?>" value="1" <?php checked( $is_enabled && ! empty( $options['seo_faq_schema'] ) ); ?> <?php disabled( $seo_locked ); ?>>
					<span></span>
				</label>
			</div>

			<div class="aegis-ui-setting <?php echo $seo_locked ? ' is-disabled' : ''; ?>">
				<div class="aegis-ui-setting-main">
					<div class="aegis-ui-setting-icon">
						<span class="dashicons dashicons-calendar-alt"></span>
					</div>
					<div class="aegis-ui-setting-text">
						<h3><?php esc_html_e( 'Event Schema', 'aegis-dash' ); ?></h3>
						<p>
							<?php
							printf(
								/* translators: %s: SEO plugin name */
								esc_html__( 'Let %s handle Event Schema for the Countdown block. When enabled, built-in Event markup is suppressed.', 'aegis-dash' ),
								esc_html( $plugin_label )
							);
							?>
						</p>
					</div>
				</div>
				<label class="aegis-ui-switch">
					<input type="checkbox" name="<?php echo esc_attr( $option_name . '[seo_event_schema]' ); ?>" value="1" <?php checked( $is_enabled && ! empty( $options['seo_event_schema'] ) ); ?> <?php disabled( $seo_locked ); ?>>
					<span></span>
				</label>
			</div>

			<div class="aegis-ui-setting <?php echo $seo_locked ? ' is-disabled' : ''; ?>">
				<div class="aegis-ui-setting-main">
					<div class="aegis-ui-setting-icon">
						<span class="dashicons dashicons-location"></span>
					</div>
					<div class="aegis-ui-setting-text">
						<h3><?php esc_html_e( 'Local Business Schema', 'aegis-dash' ); ?></h3>
						<p>
							<?php
							printf(
								/* translators: %s: SEO plugin name */
								esc_html__( 'Let %s handle Local Business Schema for the Map block. When enabled, built-in LocalBusiness markup is suppressed.', 'aegis-dash' ),
								esc_html( $plugin_label )
							);
							?>
						</p>
					</div>
				</div>
				<label class="aegis-ui-switch">
					<input type="checkbox" name="<?php echo esc_attr( $option_name . '[seo_local_schema]' ); ?>" value="1" <?php checked( $is_enabled && ! empty( $options['seo_local_schema'] ) ); ?> <?php disabled( $seo_locked ); ?>>
					<span></span>
				</label>
			</div>

			<?php
			/**
			 * Extra rows for this SEO plugin. Aegis Video adds Video Sitemap and Video Schema here.
			 *
			 * @param string $key          Integration key (rank_math, yoast_seo, aioseo, seopress).
			 * @param string $plugin_label SEO plugin name.
			 * @param array  $options      Integration settings.
			 * @param string $option_name  Option the inputs save to.
			 * @param bool   $is_enabled   Whether the SEO integration is on.
			 */
			do_action( 'aegis_seo_integration_rows', $key, $plugin_label, $options, $option_name, $is_enabled );
			?>
		</div>
		<?php endif; ?>
		<?php
		// Co-Authors Plus extras — gated on the plugin and parent integration.
		if ( $key === 'co_authors_plus' ) :
			$pro_active          = $this->is_aegis_pro_active();
			$cap_locked          = ! $is_installed || ! $pro_active || ! $is_enabled;
			$cap_schema_locked   = ! $is_installed || ! $is_enabled;
			$cap_schema_checked  = ! $cap_schema_locked && ( $options['cap_author_schema'] ?? false );
			$cap_social_checked  = ! $cap_locked && ( $options['cap_social_links'] ?? false );
			$cap_roles_checked   = ! $cap_locked && ( $options['cap_role_badges'] ?? false );
			$cap_pattern_options = get_option( 'aegis_pattern_control', array() );
			$cap_keep_patterns   = ! $cap_locked && ( $cap_pattern_options['coauthors_keep_patterns'] ?? false );
			?>
		<div class="aegis-ui-nested">
			<?php
			$cap_schema_key = 'cap_author_schema';
			?>
			<div class="aegis-ui-setting  is-skip-bulk <?php echo $cap_schema_locked ? 'is-disabled' : ''; ?>">
				<div class="aegis-ui-setting-main">
					<div class="aegis-ui-setting-icon">
						<span class="dashicons dashicons-admin-site-alt3"></span>
					</div>
					<div class="aegis-ui-setting-text">
						<h3>
							<?php esc_html_e( 'Author Schema', 'aegis-dash' ); ?>
							<?php if ( ! $is_installed ) : ?>
							<span class="aegis-ui-pill aegis-ui-pill--<?php echo $plugin_status['class'] === 'active' ? 'ok' : 'warn'; ?>">
								<?php echo esc_html( $plugin_status['label'] ); ?>
							</span>
							<?php endif; ?>
						</h3>
						<p><?php esc_html_e( 'Output JSON-LD Person schema for each co-author on singular Co-Authors Plus content. Leave this off if Yoast, Rank Math, or another SEO plugin already outputs author schema. Enable all does not turn this extra on.', 'aegis-dash' ); ?></p>
					</div>
				</div>
				<label class="aegis-ui-switch">
					<input type="checkbox" name="<?php echo esc_attr( $option_name . "[{$cap_schema_key}]" ); ?>" value="1" <?php checked( $cap_schema_checked ); ?> <?php disabled( $cap_schema_locked ); ?>>
					<span></span>
				</label>
			</div>

			<?php
			$cap_social_key = 'cap_social_links';
			?>
			<div class="aegis-ui-setting  <?php echo $cap_locked ? ( $pro_active ? 'is-disabled' : 'is-pro is-disabled' ) : ''; ?>">
				<div class="aegis-ui-setting-main">
					<div class="aegis-ui-setting-icon">
						<span class="dashicons dashicons-share"></span>
					</div>
					<div class="aegis-ui-setting-text">
						<h3>
							<?php esc_html_e( 'Social Links', 'aegis-dash' ); ?>
							<?php if ( ! $is_installed ) : ?>
							<span class="aegis-ui-pill aegis-ui-pill--<?php echo $plugin_status['class'] === 'active' ? 'ok' : 'warn'; ?>">
								<?php echo esc_html( $plugin_status['label'] ); ?>
							</span>
							<?php endif; ?>
							<?php if ( ! $pro_active ) : ?>
							<span class="aegis-pro-badge">
								<span class="dashicons dashicons-star-filled"></span>
								<?php esc_html_e( 'Pro', 'aegis-dash' ); ?>
							</span>
							<?php endif; ?>
						</h3>
						<p><?php esc_html_e( 'Display social media links for each co-author (Facebook, LinkedIn, GitHub, Instagram, Bluesky, Website). Guest authors and WordPress users both have profile fields.', 'aegis-dash' ); ?></p>
					</div>
				</div>
				<label class="aegis-ui-switch">
					<input type="checkbox" name="<?php echo esc_attr( $option_name . "[{$cap_social_key}]" ); ?>" value="1" <?php checked( $cap_social_checked ); ?> <?php disabled( $cap_locked ); ?>>
					<span></span>
				</label>
			</div>

			<?php
			$cap_roles_key = 'cap_role_badges';
			?>
			<div class="aegis-ui-setting  <?php echo $cap_locked ? ( $pro_active ? 'is-disabled' : 'is-pro is-disabled' ) : ''; ?>">
				<div class="aegis-ui-setting-main">
					<div class="aegis-ui-setting-icon">
						<span class="dashicons dashicons-nametag"></span>
					</div>
					<div class="aegis-ui-setting-text">
						<h3>
							<?php esc_html_e( 'Role Badges', 'aegis-dash' ); ?>
							<?php if ( ! $is_installed ) : ?>
							<span class="aegis-ui-pill aegis-ui-pill--<?php echo $plugin_status['class'] === 'active' ? 'ok' : 'warn'; ?>">
								<?php echo esc_html( $plugin_status['label'] ); ?>
							</span>
							<?php endif; ?>
							<?php if ( ! $pro_active ) : ?>
							<span class="aegis-pro-badge">
								<span class="dashicons dashicons-star-filled"></span>
								<?php esc_html_e( 'Pro', 'aegis-dash' ); ?>
							</span>
							<?php endif; ?>
						</h3>
						<p><?php esc_html_e( 'Show contribution role badges below author names (e.g., Researcher, Editor, Photographer). Guest authors and WordPress users both have a role field.', 'aegis-dash' ); ?></p>
					</div>
				</div>
				<label class="aegis-ui-switch">
					<input type="checkbox" name="<?php echo esc_attr( $option_name . "[{$cap_roles_key}]" ); ?>" value="1" <?php checked( $cap_roles_checked ); ?> <?php disabled( $cap_locked ); ?>>
					<span></span>
				</label>
			</div>

			<div class="aegis-ui-setting  <?php echo $cap_locked ? ( $pro_active ? 'is-disabled' : 'is-pro is-disabled' ) : ''; ?>">
				<div class="aegis-ui-setting-main">
					<div class="aegis-ui-setting-icon">
						<span class="dashicons dashicons-layout"></span>
					</div>
					<div class="aegis-ui-setting-text">
						<h3>
							<?php esc_html_e( 'Co-Authors Plus Patterns', 'aegis-dash' ); ?>
							<?php if ( ! $is_installed ) : ?>
							<span class="aegis-ui-pill aegis-ui-pill--<?php echo $plugin_status['class'] === 'active' ? 'ok' : 'warn'; ?>">
								<?php echo esc_html( $plugin_status['label'] ); ?>
							</span>
							<?php endif; ?>
							<?php if ( ! $pro_active ) : ?>
							<span class="aegis-pro-badge">
								<span class="dashicons dashicons-star-filled"></span>
								<?php esc_html_e( 'Pro', 'aegis-dash' ); ?>
							</span>
							<?php endif; ?>
						</h3>
						<p><?php esc_html_e( 'Remove default Co-Authors Plus block patterns from the editor.', 'aegis-dash' ); ?></p>
					</div>
				</div>
				<label class="aegis-ui-switch">
					<input type="checkbox" name="aegis_pattern_control[coauthors_keep_patterns]" value="1" <?php checked( $cap_keep_patterns ); ?> <?php disabled( $cap_locked ); ?>>
					<span></span>
				</label>
			</div>
		</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Pro pattern-control sub-toggles for a plugin on Integrations.
	 *
	 * @param string               $integration_key Integration key.
	 * @param array<string, mixed> $pattern_options Stored aegis_pattern_control values.
	 */
	public function render_pattern_control_toggles( string $integration_key, array $pattern_options ): void {
		$has_pro = $this->is_aegis_pro_active();
		$cards   = array();

		if ( $integration_key === 'woocommerce' ) {
			$cards = array(
				array(
					'key'   => 'woocommerce_keep_patterns',
					'icon'  => 'layout',
					'title' => __( 'WooCommerce Patterns', 'aegis-dash' ),
					'desc'  => __( 'Keep WooCommerce\'s own block patterns in the inserter alongside Aegis patterns.', 'aegis-dash' ),
				),
				array(
					'key'   => 'woocommerce_keep_templates',
					'icon'  => 'media-default',
					'title' => __( 'WooCommerce Templates', 'aegis-dash' ),
					'desc'  => __( 'Remove default WooCommerce block templates from the editor.', 'aegis-dash' ),
				),
			);
		} elseif ( $integration_key === 'learndash' ) {
			$cards = array(
				array(
					'key'   => 'learndash_keep_patterns',
					'icon'  => 'layout',
					'title' => __( 'LearnDash Patterns', 'aegis-dash' ),
					'desc'  => __( 'Remove default LearnDash block patterns from the editor.', 'aegis-dash' ),
				),
			);
		} elseif ( $integration_key === 'lifter_lms' ) {
			$cards = array(
				array(
					'key'   => 'lifterlms_keep_patterns',
					'icon'  => 'layout',
					'title' => __( 'LifterLMS Patterns', 'aegis-dash' ),
					'desc'  => __( 'Remove default LifterLMS block patterns from the editor.', 'aegis-dash' ),
				),
			);
		} elseif ( $integration_key === 'sensei_lms' ) {
			$cards = array(
				array(
					'key'   => 'sensei_keep_patterns',
					'icon'  => 'layout',
					'title' => __( 'Sensei LMS Patterns', 'aegis-dash' ),
					'desc'  => __( 'Remove default Sensei LMS block patterns from the editor.', 'aegis-dash' ),
				),
			);
		} elseif ( $integration_key === 'fluent_forms' ) {
			$cards = array(
				array(
					'key'   => 'fluentforms_keep_patterns',
					'icon'  => 'layout',
					'title' => __( 'Fluent Forms Patterns', 'aegis-dash' ),
					'desc'  => __( 'Remove default Fluent Forms block patterns from the editor.', 'aegis-dash' ),
				),
			);
		} elseif ( $integration_key === 'fluent_booking' ) {
			$cards = array(
				array(
					'key'   => 'fluentbooking_keep_patterns',
					'icon'  => 'layout',
					'title' => __( 'Fluent Booking Patterns', 'aegis-dash' ),
					'desc'  => __( 'Remove default Fluent Booking block patterns from the editor.', 'aegis-dash' ),
				),
			);
		}

		if ( $cards === array() ) {
			return;
		}

		$plugin_status = $this->get_plugin_status( $integration_key );
		$plugin_active = $plugin_status['class'] === 'active';
		$parent_on     = class_exists( \Aegis\Plugin\Integrations\Settings::class )
			&& \Aegis\Plugin\Integrations\Settings::is_integration_enabled( $integration_key );

		foreach ( $cards as $card ) :
			$is_disabled = ! $has_pro || ! $plugin_active || ! $parent_on;
			$checked     = ! $is_disabled && ! empty( $pattern_options[ $card['key'] ] );
			$classes     = 'aegis-ui-setting';

			if ( ! $has_pro ) {
				$classes .= ' is-pro';
			}

			if ( $is_disabled ) {
				$classes .= ' is-disabled';
			}
			?>
		<div class="<?php echo esc_attr( $classes ); ?>">
			<div class="aegis-ui-setting-main">
				<div class="aegis-ui-setting-icon">
					<span class="dashicons dashicons-<?php echo esc_attr( $card['icon'] ); ?>"></span>
				</div>
				<div class="aegis-ui-setting-text">
					<h3>
						<?php echo esc_html( $card['title'] ); ?>
						<?php if ( ! $plugin_active ) : ?>
						<span class="aegis-ui-pill aegis-ui-pill--<?php echo $plugin_status['class'] === 'active' ? 'ok' : 'warn'; ?>">
							<?php echo esc_html( $plugin_status['label'] ); ?>
						</span>
						<?php endif; ?>
						<?php if ( ! $has_pro ) : ?>
						<span class="aegis-pro-badge">
							<span class="dashicons dashicons-star-filled"></span>
							<?php esc_html_e( 'Pro', 'aegis-dash' ); ?>
						</span>
						<?php endif; ?>
					</h3>
					<p><?php echo esc_html( $card['desc'] ); ?></p>
				</div>
			</div>
			<label class="aegis-ui-switch">
				<input type="checkbox" name="<?php echo esc_attr( 'aegis_pattern_control[' . $card['key'] . ']' ); ?>" value="1" <?php checked( $checked ); ?> <?php disabled( $is_disabled ); ?>>
				<span></span>
			</label>
		</div>
			<?php
		endforeach;
	}

	/**
	 * Separate integrations whose switches work on this site from those that cannot yet.
	 *
	 * @since 1.2.0
	 *
	 * @param array<int, array{plugin_check: string}> $integrations Rows from the Integrations Registry.
	 *
	 * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>} Available, then unavailable.
	 */
	public function split_by_availability( array $integrations ): array {
		$split = array( array(), array() );

		foreach ( $integrations as $integration ) {
			$check = $integration['plugin_check'];
			$ready = '' === $check || 'active' === $this->get_plugin_status( $check )['class'];

			$split[ $ready ? 0 : 1 ][] = $integration;
		}

		return $split;
	}

	/**
	 * Get plugin status.
	 *
	 * @param string $plugin_check Plugin check identifier.
	 * @return array Status with class and label.
	 */
	private function get_plugin_status( string $plugin_check ): array {
		if ( empty( $plugin_check ) ) {
			return array(
				'class' => '',
				'label' => '',
			);
		}

		if ( class_exists( \Aegis\Plugin\Integrations\Registry::class ) ) {
			return \Aegis\Plugin\Integrations\Registry::get_plugin_status( $plugin_check );
		}

		return array(
			'class' => 'not-installed',
			'label' => __( 'Not Installed', 'aegis-dash' ),
		);
	}

	/**
	 * Default array for conditional logic toggles by option name.
	 *
	 * @param string $option_name Settings option key.
	 * @return array<string, array<string, bool>>
	 */
	private function get_conditional_defaults_for_option( string $option_name ): array {
		if ( $option_name === 'aegis_conditional_logic' && class_exists( '\Aegis\Plugin\Conditionals\Settings' ) ) {
			return \Aegis\Plugin\Conditionals\Settings::DEFAULTS;
		}

		return class_exists( \Aegis\Plugin\Settings\Repository::class )
			? \Aegis\Plugin\Settings\Repository::DEFAULTS
			: array();
	}

	/**
	 * Default array for block toggles by option name.
	 *
	 * @param string $option_name Settings option key.
	 * @return array<string, bool>
	 */
	private function get_blocks_defaults_for_option( string $option_name ): array {
		if ( $option_name === 'aegis_blocks' && class_exists( '\Aegis\Plugin\Blocks\Settings' ) ) {
			return \Aegis\Plugin\Blocks\Settings::DEFAULTS;
		}

		return class_exists( \Aegis\Plugin\Settings\Repository::class )
			? \Aegis\Plugin\Settings\Repository::BLOCKS_DEFAULTS
			: array();
	}

	/**
	 * Render the toolbar with search and export/import.
	 *
	 * @param string $group Settings group for export/import actions.
	 * @return void
	 */
	public function render_toolbar( string $group = '' ): void {
		?>
		<div class="aegis-ui-toolbar">
			<div class="aegis-ui-scope aegis-ui-scope--search">
				<label class="screen-reader-text" for="aegis-search-settings"><?php esc_html_e( 'Search Settings', 'aegis-dash' ); ?></label>
				<span class="dashicons dashicons-search" aria-hidden="true"></span>
				<input type="search" id="aegis-search-settings" class="aegis-ui-input aegis-search-input" placeholder="<?php esc_attr_e( 'Search Settings', 'aegis-dash' ); ?>">
			</div>
			<div class="aegis-ui-toolbar-actions">
				<div class="aegis-ui-menu-wrap">
					<button type="button" class="button aegis-ui-btn" data-ui-menu aria-haspopup="true" aria-expanded="false">
						<span class="dashicons dashicons-admin-tools" aria-hidden="true"></span><?php esc_html_e( 'Tools', 'aegis-dash' ); ?><span class="dashicons dashicons-arrow-down-alt2 aegis-ui-caret" aria-hidden="true"></span>
					</button>
					<div class="aegis-ui-menu" role="menu" hidden>
						<button type="button" class="aegis-ui-menu-item aegis-export-btn" role="menuitem">
							<span class="dashicons dashicons-download" aria-hidden="true"></span>
							<span><strong><?php esc_html_e( 'Export', 'aegis-dash' ); ?></strong><small><?php esc_html_e( 'Download every Aegis setting as a .json file.', 'aegis-dash' ); ?></small></span>
						</button>
						<button type="button" class="aegis-ui-menu-item aegis-import-btn" role="menuitem">
							<span class="dashicons dashicons-upload" aria-hidden="true"></span>
							<span><strong><?php esc_html_e( 'Import', 'aegis-dash' ); ?></strong><small><?php esc_html_e( 'Load settings from an Aegis .json file.', 'aegis-dash' ); ?></small></span>
						</button>
						<?php if ( $group ) : ?>
							<hr>
							<button type="button" class="aegis-ui-menu-item is-danger aegis-reset-settings" role="menuitem" data-group="<?php echo esc_attr( $group ); ?>">
								<span class="dashicons dashicons-image-rotate" aria-hidden="true"></span>
								<span><strong><?php esc_html_e( 'Reset Defaults', 'aegis-dash' ); ?></strong><small><?php esc_html_e( 'Put the settings on this screen back to their defaults.', 'aegis-dash' ); ?></small></span>
							</button>
						<?php endif; ?>
					</div>
				</div>
				<input type="file" id="aegis-import-file" accept=".json" hidden>
			</div>
		</div>
		<?php
	}

	/**
	 * Render section header with bulk actions.
	 *
	 * @param string $title                 Section title.
	 * @param string $description           Section description.
	 * @param bool   $show_bulk_actions     Whether to show bulk action buttons.
	 * @param string $icon                  Optional dashicon name for the title.
	 * @param string $plugin_check          Optional Integrations Registry key for a plugin-gated section.
	 * @param string $brand                 Optional brand SVG slug for the title icon.
	 * @param bool   $append_inactive_notice When plugin_check is set and inactive, append the install/activate sentence.
	 * @return void
	 */
	public function render_section_header( string $title, string $description, bool $show_bulk_actions = true, string $icon = '', string $plugin_check = '', string $brand = '', bool $append_inactive_notice = true ): void {
		$pro_installed = $this->is_aegis_pro_active() ? 'true' : 'false';
		$plugin_status = $plugin_check !== '' ? $this->get_plugin_status( $plugin_check ) : array(
			'class' => '',
			'label' => '',
		);
		$plugin_active = $plugin_check === '' || $plugin_status['class'] === 'active';

		if ( ! $plugin_active && $append_inactive_notice ) {
			$plugin_label = '';
			if ( class_exists( \Aegis\Plugin\Integrations\Registry::class ) ) {
				$integration  = \Aegis\Plugin\Integrations\Registry::get( $plugin_check )
					?? \Aegis\Plugin\Integrations\Registry::get_by_plugin_check( $plugin_check );
				$plugin_label = $integration['label'] ?? '';
			}

			if ( $plugin_label !== '' ) {
				$description .= ' ' . sprintf(
					/* translators: %s: plugin name */
					__( '%s must be installed and active to enable these options.', 'aegis-dash' ),
					$plugin_label
				);
			}
		}
		?>
		<div class="aegis-ui-head">
			<div class="aegis-ui-head-text">
				<h2>
					<?php $this->render_ui_icon( $icon, $brand ); ?>
					<?php echo esc_html( $title ); ?>
					<?php if ( $plugin_check !== '' ) : ?>
						<span class="aegis-ui-pill aegis-ui-pill--<?php echo $plugin_status['class'] === 'active' ? 'ok' : 'warn'; ?>">
							<?php echo esc_html( $plugin_status['label'] ); ?>
						</span>
					<?php endif; ?>
				</h2>
				<p><?php echo esc_html( $description ); ?></p>
			</div>
			<?php if ( $show_bulk_actions && $plugin_active ) : ?>
			<div class="aegis-ui-inline">
				<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm aegis-bulk-enable" data-pro-installed="<?php echo esc_attr( $pro_installed ); ?>"><?php esc_html_e( 'Enable All', 'aegis-dash' ); ?></button>
				<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm aegis-bulk-disable" data-pro-installed="<?php echo esc_attr( $pro_installed ); ?>"><?php esc_html_e( 'Disable All', 'aegis-dash' ); ?></button>
			</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Secondary stacked subheading used to split groups inside one settings tab.
	 *
	 * Lighter than the section head; matches Connectors → BunnyCDN API / CDN /
	 * Stream group heads (`.aegis-ui-group-head`).
	 *
	 * @param string $title       Heading text.
	 * @param string $description Supporting copy.
	 * @param string $icon        Dashicon slug fallback.
	 * @param string $brand       Optional brand SVG slug.
	 */
	public function render_stack_header( string $title, string $description, string $icon = '', string $brand = '' ): void {
		?>
		<div class="aegis-ui-group-head">
			<h4>
				<?php $this->render_ui_icon( $icon, $brand ); ?>
				<span><?php echo esc_html( $title ); ?></span>
			</h4>
			<p><?php echo esc_html( $description ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render the Aegis dashboard admin page.
	 *
	 * @return void
	 */
	public function render_dashboard_page(): void {
		$theme = wp_get_theme();

		// Gather live stats.
		$block_settings = class_exists( '\Aegis\Plugin\Blocks\Settings' )
			? \Aegis\Plugin\Blocks\Settings::get_settings()
			: get_option( SettingsRepository::BLOCKS_OPTION, array() );
		$active_blocks  = count( array_filter( is_array( $block_settings ) ? $block_settings : array() ) );

		$conditionals        = SettingsRepository::get_settings();
		$active_conditionals = 0;
		foreach ( $conditionals as $group ) {
			if ( is_array( $group ) ) {
				$active_conditionals += count( array_filter( $group ) );
			}
		}

		$integrations        = get_option( SettingsRepository::INTEGRATIONS_OPTION, array() );
		$active_integrations = count( array_filter( is_array( $integrations ) ? $integrations : array() ) );

		$hook_patterns_count = 0;
		if ( class_exists( \Aegis\Plugin\Hooks\PatternsManager::class ) ) {
			$hook_post_type = \Aegis\Plugin\Hooks\PatternsManager::POST_TYPE;
			if ( post_type_exists( $hook_post_type ) ) {
				$hook_counts         = wp_count_posts( $hook_post_type );
				$hook_patterns_count = isset( $hook_counts->publish ) ? (int) $hook_counts->publish : 0;
			}
		}

		$snippets_count = 0;
		if ( class_exists( \Aegis\Plugin\Snippets\Storage::class ) ) {
			$snippets_count = count( \Aegis\Plugin\Snippets\Storage::get_snippets() );
		}

		$pro_active              = defined( 'AEGIS_PRO_VERSION' );
		$show_getting_started    = get_user_meta( get_current_user_id(), self::GETTING_STARTED_DISMISSED_META, true ) !== '1';
		$hook_patterns_available = class_exists( \Aegis\Plugin\Hooks\PatternsManager::class );
		$addons                  = $this->dashboard_addons( $pro_active );

		// Everything is on one Overview screen: add-ons, Getting started and System are cards here
		// (and add-ons are also in the admin menu), so there are no tabs to repeat them.
		$tabs = array(
			'overview' => array( __( 'Overview', 'aegis-dash' ), 'dashboard' ),
			'blocks'   => array( __( 'Blocks', 'aegis-dash' ), 'block-default' ),
			'addons'   => array( __( 'Add-ons', 'aegis-dash' ), 'admin-plugins' ),
		);

		// The Add-ons tab only exists when at least one add-on is installed.
		if ( array() === $addons ) {
			unset( $tabs['addons'] );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view switch.
		$requested = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : '';
		$active    = isset( $tabs[ $requested ] ) ? $requested : 'overview';

		// Panels list the tabs they show on; Overview shows every panel.
		$panel = static function ( string $tabs_shown ) use ( $active ): string {
			$keys = explode( ' ', 'overview ' . $tabs_shown );

			return sprintf( ' data-ui-panel="%s"%s', esc_attr( trim( 'overview ' . $tabs_shown ) ), in_array( $active, $keys, true ) ? '' : ' hidden' );
		};

		$shortcuts = array(
			array( 'site-editor.php', 'admin-appearance', __( 'Site Editor', 'aegis-dash' ), __( 'Edit your site visually', 'aegis-dash' ) ),
			array( 'site-editor.php?path=%2Fwp_template', 'screenoptions', __( 'Templates', 'aegis-dash' ), __( 'Manage page templates', 'aegis-dash' ) ),
			array( 'site-editor.php?path=%2Fpatterns', 'layout', __( 'Patterns', 'aegis-dash' ), __( 'Browse block patterns', 'aegis-dash' ) ),
			array( 'site-editor.php?path=%2Fwp_global_styles', 'art', __( 'Global Styles', 'aegis-dash' ), __( 'Colors and fonts', 'aegis-dash' ) ),
		);

		// Getting started: done where Aegis can tell from saved data.
		$steps = array(
			array( 'site-editor.php', __( 'Customize your theme in the Site Editor', 'aegis-dash' ), __( 'Templates, headers, footers, and global styles with full block control.', 'aegis-dash' ), false ),
			array( 'admin.php?page=aegis-settings', __( 'Hide a block by role, device, or schedule', 'aegis-dash' ), __( 'Turn on the conditions you need, then set them on any block.', 'aegis-dash' ), false ),
			array( 'admin.php?page=aegis-integrations', __( 'Connect Your Plugins', 'aegis-dash' ), __( 'WooCommerce, LMS, forms, and other plugins.', 'aegis-dash' ), $active_integrations > 0 ),
			array( 'admin.php?page=aegis-snippets', __( 'Add a Code Snippet', 'aegis-dash' ), __( 'CSS, JavaScript, HTML, or PHP at theme and integration hook locations.', 'aegis-dash' ), $snippets_count > 0 ),
		);

		if ( $hook_patterns_available ) {
			$steps[] = array( 'admin.php?page=aegis-hook-patterns', __( 'Add Your First Hook Pattern', 'aegis-dash' ), __( 'Place a pattern at a theme hook without editing templates.', 'aegis-dash' ), $hook_patterns_count > 0 );
		}
		?>
		<div class="wrap aegis-admin-page aegis-ui-page">
			<div class="aegis-ui-frame aegis-dashboard-frame" data-ui-tabs="<?php echo esc_attr( $active ); ?>">
				<h1 class="screen-reader-text"><?php esc_html_e( 'Dashboard', 'aegis-dash' ); ?></h1>

				<?php // Same toolbar as the other Aegis screens: Tools menu, then the main action. ?>
					<div class="aegis-ui-toolbar">
						<nav class="aegis-ui-tabs" role="tablist">
							<?php foreach ( $tabs as $tab_key => [ $tab_label, $tab_icon ] ) : ?>
								<button type="button" role="tab" class="aegis-ui-tab<?php echo $active === $tab_key ? ' is-active' : ''; ?>" data-action="tab" data-tab="<?php echo esc_attr( (string) $tab_key ); ?>" aria-selected="<?php echo $active === $tab_key ? 'true' : 'false'; ?>"><?php echo UI::icon( (string) $tab_icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in UI::icon(). ?><?php echo esc_html( (string) $tab_label ); ?></button>
							<?php endforeach; ?>
						</nav>
						<div class="aegis-ui-toolbar-actions">
							<div class="aegis-ui-menu-wrap">
								<button type="button" class="button aegis-ui-btn" data-ui-menu aria-haspopup="true" aria-expanded="false">
									<span class="dashicons dashicons-admin-tools" aria-hidden="true"></span><?php esc_html_e( 'Tools', 'aegis-dash' ); ?><span class="dashicons dashicons-arrow-down-alt2 aegis-ui-caret" aria-hidden="true"></span>
								</button>
								<div class="aegis-ui-menu" role="menu" hidden>
									<button type="button" class="aegis-ui-menu-item aegis-export-btn" role="menuitem">
										<span class="dashicons dashicons-download" aria-hidden="true"></span>
										<span><strong><?php esc_html_e( 'Export', 'aegis-dash' ); ?></strong><small><?php esc_html_e( 'Download every Aegis setting as a .json file.', 'aegis-dash' ); ?></small></span>
									</button>
									<button type="button" class="aegis-ui-menu-item aegis-import-btn" role="menuitem">
										<span class="dashicons dashicons-upload" aria-hidden="true"></span>
										<span><strong><?php esc_html_e( 'Import', 'aegis-dash' ); ?></strong><small><?php esc_html_e( 'Load settings from an Aegis .json file.', 'aegis-dash' ); ?></small></span>
									</button>
								</div>
							</div>
							<input type="file" id="aegis-import-file" accept=".json" hidden>
							<a class="button button-primary aegis-ui-btn" href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>">
								<?php echo UI::icon( 'admin-appearance' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in UI::icon(). ?>
								<?php esc_html_e( 'Open Site Editor', 'aegis-dash' ); ?>
							</a>
						</div>
					</div>

					<div class="aegis-ui-canvas">
					<div class="aegis-blocks-overview" data-ui-panel="blocks"<?php echo 'blocks' === $active ? '' : ' hidden'; ?>>
						<div class="aegis-blocks-overview-bar">
							<label class="screen-reader-text" for="aegis-blocks-search"><?php esc_html_e( 'Search Blocks', 'aegis-dash' ); ?></label>
							<input type="search" id="aegis-blocks-search" class="aegis-ui-input" placeholder="<?php esc_attr_e( 'Search Blocks', 'aegis-dash' ); ?>" />
							<div class="aegis-blocks-filters" role="group" aria-label="<?php esc_attr_e( 'Filter Blocks', 'aegis-dash' ); ?>">
								<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm is-active" data-filter="all"><?php esc_html_e( 'All', 'aegis-dash' ); ?></button>
								<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm" data-filter="on"><?php esc_html_e( 'On', 'aegis-dash' ); ?></button>
								<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm" data-filter="off"><?php esc_html_e( 'Off', 'aegis-dash' ); ?></button>
								<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm" data-filter="free"><?php esc_html_e( 'Free', 'aegis-dash' ); ?></button>
								<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm" data-filter="freemium"><?php esc_html_e( 'Freemium', 'aegis-dash' ); ?></button>
								<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm" data-filter="pro"><?php esc_html_e( 'Pro', 'aegis-dash' ); ?></button>
							</div>
							<span class="aegis-blocks-bulk">
								<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm" data-bulk="on"><?php esc_html_e( 'Turn All On', 'aegis-dash' ); ?></button>
								<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm" data-bulk="off"><?php esc_html_e( 'Turn All Off', 'aegis-dash' ); ?></button>
							</span>
						</div>
						<p class="aegis-ui-muted aegis-blocks-note"><?php esc_html_e( 'Switch a whole block on or off. Changes save straight away.', 'aegis-dash' ); ?></p>
						<p class="aegis-ui-muted aegis-blocks-note"><?php esc_html_e( 'Free blocks work for everyone. Freemium blocks have free features plus extra Pro ones. Pro blocks need Aegis Pro. Open Settings for the individual features.', 'aegis-dash' ); ?></p>
						<div class="aegis-blocks-grid">
							<?php foreach ( \Aegis\Plugin\Blocks\Catalog::blocks() as $block_key => $block ) : ?>
								<?php
								$counts    = \Aegis\Plugin\Blocks\Catalog::counts( (string) $block_key );
								$tier      = \Aegis\Plugin\Blocks\Catalog::tier( (string) $block_key );
								$locked    = 'pro' === $tier && ! \Aegis\Plugin\Blocks\Catalog::pro_available();
								$is_on     = $counts['on'] > 0;
								if ( $locked ) {
									$status = __( 'Needs Aegis Pro', 'aegis-dash' );
								} elseif ( 0 === $counts['on'] ) {
									$status = __( 'Off', 'aegis-dash' );
								} elseif ( $counts['on'] === $counts['total'] ) {
									/* translators: %d: number of features */
									$status = sprintf( __( 'All %d features on', 'aegis-dash' ), $counts['total'] );
								} else {
									/* translators: 1: features on, 2: features available */
									$status = sprintf( __( '%1$d of %2$d features on', 'aegis-dash' ), $counts['on'], $counts['total'] );
								}
								?>
								<div class="aegis-block-card<?php echo $is_on ? ' is-on' : ''; ?><?php echo $is_on && $counts['on'] < $counts['total'] ? ' is-partial' : ''; ?><?php echo $locked ? ' is-locked' : ''; ?>" data-block="<?php echo esc_attr( (string) $block_key ); ?>" data-on="<?php echo $is_on ? '1' : '0'; ?>" data-tier="<?php echo esc_attr( $tier ); ?>" data-search="<?php echo esc_attr( strtolower( $block['label'] . ' ' . $block['desc'] ) ); ?>">
									<div class="aegis-block-card-head">
										<span class="aegis-block-card-icon"><span class="dashicons dashicons-<?php echo esc_attr( $block['icon'] ); ?>"></span></span>
										<label class="aegis-ui-switch" title="<?php esc_attr_e( 'Turn this block on or off', 'aegis-dash' ); ?>">
											<input type="checkbox" class="aegis-block-master" value="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: block name */ __( 'Turn %s on or off', 'aegis-dash' ), $block['label'] ) ); ?>" <?php checked( $is_on ); ?><?php echo $locked ? ' disabled data-locked="1"' : ''; ?> />
											<span></span>
										</label>
									</div>
									<h3><?php echo esc_html( $block['label'] ); ?>
										<?php if ( 'pro' === $tier ) : ?>
											<span class="aegis-pro-badge"><span class="dashicons dashicons-star-filled"></span><?php esc_html_e( 'Pro', 'aegis-dash' ); ?></span>
										<?php elseif ( 'freemium' === $tier ) : ?>
											<span class="aegis-tier-badge"><?php esc_html_e( 'Freemium', 'aegis-dash' ); ?></span>
										<?php endif; ?>
									</h3>
									<p><?php echo esc_html( $block['desc'] ); ?></p>
									<div class="aegis-block-card-foot">
										<span class="aegis-block-card-status" aria-live="polite"><?php echo esc_html( $status ); ?></span>
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=aegis-blocks#' . $block['section'] ) ); ?>" class="aegis-block-card-link"><?php esc_html_e( 'Settings', 'aegis-dash' ); ?></a>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
						<p class="aegis-blocks-empty aegis-ui-muted" hidden><?php esc_html_e( 'No blocks match.', 'aegis-dash' ); ?></p>
					</div>
					<div class="aegis-ui-stats"<?php echo $panel( '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_attr(). ?>>
						<?php
						// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI::stat() escapes its arguments.
						echo UI::stat( __( 'Active Blocks', 'aegis-dash' ), (string) $active_blocks, 'block-default', __( 'enabled', 'aegis-dash' ), admin_url( 'admin.php?page=aegis-blocks' ) );
						echo UI::stat( __( 'Conditionals', 'aegis-dash' ), (string) $active_conditionals, 'visibility', __( 'conditions turned on', 'aegis-dash' ), admin_url( 'admin.php?page=aegis-settings' ) );
						echo UI::stat( __( 'Integrations', 'aegis-dash' ), (string) $active_integrations, 'admin-plugins', __( 'plugins connected', 'aegis-dash' ), admin_url( 'admin.php?page=aegis-integrations' ) );

						if ( $hook_patterns_available ) {
							echo UI::stat( __( 'Hook Patterns', 'aegis-dash' ), (string) $hook_patterns_count, 'admin-links', __( 'published', 'aegis-dash' ), admin_url( 'admin.php?page=aegis-hook-patterns' ) );
						}

						echo UI::stat( __( 'Code Snippets', 'aegis-dash' ), (string) $snippets_count, 'editor-code', __( 'saved', 'aegis-dash' ), admin_url( 'admin.php?page=aegis-snippets' ) );
						// phpcs:enable
						?>
					</div>

					<div class="aegis-dashboard-addons" data-ui-panel="addons"<?php echo 'addons' === $active ? '' : ' hidden'; ?>>
						<?php foreach ( $addons as $addon ) : ?>
							<section class="aegis-ui-card aegis-dashboard-addon<?php echo '0' === (string) $addon['enabled'] ? ' is-disabled' : ''; ?>">
								<span class="aegis-ui-icon aegis-ui-icon--lg"><?php echo 'aegis' === (string) $addon['icon'] ? self::get_brand_icon_html( 22, 'aegis-brand-icon' ) : UI::icon( (string) $addon['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in UI::icon() and the brand helper. ?></span>
								<div>
									<h3>
										<?php echo esc_html( (string) $addon['label'] ); ?>
										<?php echo UI::pill( (string) $addon['status'], (string) $addon['tone'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in UI::pill(). ?>
									</h3>
									<p><?php echo esc_html( (string) $addon['summary'] ); ?></p>
									<?php if ( is_array( $addon['features'] ?? null ) && '1' === (string) $addon['enabled'] && '' !== (string) ( $addon['slug'] ?? '' ) ) : ?>
										<div class="aegis-addon-features" data-addon="<?php echo esc_attr( (string) $addon['slug'] ); ?>">
											<label class="aegis-ui-switch">
												<input type="checkbox" class="aegis-addon-master" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: add-on name. */ __( 'Switch all %s features on or off', 'aegis-dash' ), (string) $addon['label'] ) ); ?>" <?php checked( (int) $addon['features']['on'] > 0 ); ?> />
												<span></span>
											</label>
											<span class="aegis-addon-count"><?php echo esc_html( sprintf( /* translators: 1: features on, 2: features available. */ __( '%1$d of %2$d features on', 'aegis-dash' ), (int) $addon['features']['on'], (int) $addon['features']['total'] ) ); ?></span>
										</div>
									<?php endif; ?>
									<div class="aegis-ui-inline">
										<?php if ( $addon['url'] !== '' ) : ?>
											<a class="button button-primary aegis-ui-btn aegis-ui-btn--sm" href="<?php echo esc_url( (string) $addon['url'] ); ?>"><?php echo esc_html( (string) $addon['action'] ); ?></a>
										<?php endif; ?>
										<?php if ( $addon['settings_url'] !== '' ) : ?>
											<a class="button aegis-ui-btn aegis-ui-btn--sm" href="<?php echo esc_url( (string) $addon['settings_url'] ); ?>"><?php esc_html_e( 'Settings', 'aegis-dash' ); ?></a>
										<?php endif; ?>
									</div>
								</div>
							</section>
						<?php endforeach; ?>
					</div>

					<div class="aegis-dashboard-shortcuts"<?php echo $panel( '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_attr(). ?>>
						<?php foreach ( $shortcuts as [ $path, $icon, $title, $desc ] ) : ?>
							<a class="aegis-dashboard-shortcut" href="<?php echo esc_url( admin_url( $path ) ); ?>">
								<?php echo UI::icon( $icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in UI::icon(). ?>
								<span><strong><?php echo esc_html( $title ); ?></strong><small><?php echo esc_html( $desc ); ?></small></span>
							</a>
						<?php endforeach; ?>
					</div>

					<div class="aegis-ui-grid">
						<section class="aegis-ui-card"<?php echo $panel( 'system' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_attr(). ?>>
							<div class="aegis-ui-card-head">
								<div><h3><?php echo UI::icon( 'info-outline' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in UI::icon(). ?><?php esc_html_e( 'System', 'aegis-dash' ); ?></h3></div>
								<button type="button" class="button-link aegis-dashboard-copy-report" data-copied="<?php esc_attr_e( 'System report copied.', 'aegis-dash' ); ?>" data-failed="<?php esc_attr_e( 'Could not copy the report. Select the rows and copy them instead.', 'aegis-dash' ); ?>"><?php esc_html_e( 'Copy Report', 'aegis-dash' ); ?></button>
							</div>
								<div class="aegis-ui-card-body" data-report-title="<?php echo esc_attr( sprintf( /* translators: %s: site address. */ __( 'Aegis system report for %s', 'aegis-dash' ), (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ); ?>">
									<?php foreach ( $this->system_sections( $theme, $pro_active ) as $section_title => $section_rows ) : ?>
										<?php if ( '' === $section_title ) : ?>
											<ul class="aegis-ui-list aegis-dashboard-system" data-system-section="">
												<?php foreach ( $section_rows as [ $label, $value ] ) : ?>
													<li><span><?php echo esc_html( $label ); ?></span><em><?php echo esc_html( $value ); ?></em></li>
												<?php endforeach; ?>
											</ul>
										<?php else : ?>
											<details class="aegis-dashboard-system-details">
												<summary><?php echo esc_html( $section_title ); ?> <small>(<?php echo esc_html( (string) count( $section_rows ) ); ?>)</small></summary>
												<ul class="aegis-ui-list aegis-dashboard-system" data-system-section="<?php echo esc_attr( $section_title ); ?>">
													<?php foreach ( $section_rows as [ $label, $value ] ) : ?>
														<li><span><?php echo esc_html( $label ); ?></span><em><?php echo esc_html( $value ); ?></em></li>
													<?php endforeach; ?>
												</ul>
											</details>
										<?php endif; ?>
									<?php endforeach; ?>
									<p class="description aegis-dashboard-system-note"><?php esc_html_e( 'The report lists versions and settings only. It never includes passwords, license keys or API keys.', 'aegis-dash' ); ?></p>
							</div>
						</section>

						<?php if ( $show_getting_started ) : ?>
							<section class="aegis-ui-card aegis-dashboard-getting-started-section"<?php echo $panel( 'start' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with esc_attr(). ?>>
								<div class="aegis-ui-card-head">
									<div><h3><?php echo UI::icon( 'flag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in UI::icon(). ?><?php esc_html_e( 'Getting Started', 'aegis-dash' ); ?></h3></div>
									<button type="button" class="button-link aegis-dismiss-getting-started"><?php esc_html_e( 'Dismiss', 'aegis-dash' ); ?></button>
								</div>
								<div class="aegis-ui-card-body">
									<ol class="aegis-ui-steps">
										<?php foreach ( $steps as $index => [ $path, $title, $desc, $done ] ) : ?>
											<li<?php echo $done ? ' class="is-done"' : ''; ?>>
												<span class="aegis-ui-step-dot"><?php echo $done ? UI::icon( 'yes' ) : esc_html( (string) ( $index + 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in UI::icon(). ?></span>
												<span><strong><?php echo esc_html( $title ); ?></strong><small><?php echo esc_html( $desc ); ?></small></span>
												<a class="aegis-ui-link" href="<?php echo esc_url( admin_url( $path ) ); ?>"><?php $done ? esc_html_e( 'Done', 'aegis-dash' ) : esc_html_e( 'Open', 'aegis-dash' ); ?></a>
											</li>
										<?php endforeach; ?>
									</ol>
								</div>
							</section>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Sections for the dashboard System card and its copyable support report.
	 *
	 * The first section (empty title) is the short summary shown open. The rest are
	 * collapsed on screen and always included when the report is copied. Only versions
	 * and non-secret settings are listed: no keys, passwords, salts or e-mail addresses.
	 *
	 * @param \WP_Theme $theme      Active theme.
	 * @param bool      $pro_active Whether Aegis Pro is active.
	 * @return array<string, list<array{0: string, 1: string}>>
	 */
	private function system_sections( \WP_Theme $theme, bool $pro_active ): array {
		global $wpdb;

		$yes_no = static fn( $value ): string => $value ? __( 'Yes', 'aegis-dash' ) : __( 'No', 'aegis-dash' );
		$clean  = static fn( $value ): string => trim( (string) preg_replace( '/[\x00-\x1F\x7F]+/', ' ', (string) $value ) );

		$wordpress = get_bloginfo( 'version' );

		if ( function_exists( 'get_preferred_from_update_core' ) ) {
			$update = get_preferred_from_update_core();

			if ( is_object( $update ) && isset( $update->response, $update->current ) && $update->response === 'upgrade' ) {
				/* translators: 1: installed WordPress version, 2: available version. */
				$wordpress = sprintf( __( '%1$s (%2$s available)', 'aegis-dash' ), $wordpress, (string) $update->current );
			}
		}

		$is_sqlite = defined( 'DB_ENGINE' ) && DB_ENGINE === 'sqlite';
		$database  = $is_sqlite
			? 'SQLite'
			: ( str_contains( (string) $wpdb->db_server_info(), 'MariaDB' ) ? 'MariaDB ' : 'MySQL ' ) . $wpdb->db_version();

		$overview = array(
			array( __( 'WordPress', 'aegis-dash' ), $wordpress ),
			array( __( 'PHP', 'aegis-dash' ), PHP_VERSION ),
			array( __( 'Database', 'aegis-dash' ), $database ),
			array( __( 'Theme', 'aegis-dash' ), $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) ),
			array( __( 'Aegis Plugin', 'aegis-dash' ), \Aegis\Plugin\VERSION ),
		);

		if ( $pro_active ) {
			$overview[] = array( __( 'Aegis Pro', 'aegis-dash' ), (string) AEGIS_PRO_VERSION );
		}

		// Server.
		$extensions = array();

		foreach ( array( 'curl', 'gd', 'imagick', 'intl', 'mbstring', 'openssl', 'sodium', 'zip', 'pdo_sqlite', 'mysqli' ) as $extension ) {
			$extensions[] = $extension . ( extension_loaded( $extension ) ? '' : ' (missing)' );
		}

		$server_software = isset( $_SERVER['SERVER_SOFTWARE'] ) ? $clean( sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) ) : '';
		$opcache         = function_exists( 'opcache_get_status' ) && ini_get( 'opcache.enable' );

		$server = array(
			array( __( 'Web Server', 'aegis-dash' ), '' !== $server_software ? $server_software : __( 'Unknown', 'aegis-dash' ) ),
			array( __( 'PHP Interface', 'aegis-dash' ), PHP_SAPI ),
			array( __( 'Operating System', 'aegis-dash' ), PHP_OS_FAMILY ),
			array( __( 'Database Engine', 'aegis-dash' ), $is_sqlite ? 'SQLite (SQLite Database Integration)' : $database ),
			array( __( 'PHP Memory Limit', 'aegis-dash' ), (string) ini_get( 'memory_limit' ) ),
			array( __( 'Max Execution Time', 'aegis-dash' ), (string) ini_get( 'max_execution_time' ) ),
			array( __( 'Max Input Variables', 'aegis-dash' ), (string) ini_get( 'max_input_vars' ) ),
			array( __( 'Upload Max Filesize', 'aegis-dash' ), (string) ini_get( 'upload_max_filesize' ) ),
			array( __( 'Post Max Size', 'aegis-dash' ), (string) ini_get( 'post_max_size' ) ),
			array( __( 'OPcache', 'aegis-dash' ), $yes_no( (bool) $opcache ) ),
			array( __( 'Xdebug', 'aegis-dash' ), $yes_no( extension_loaded( 'xdebug' ) ) ),
			array( __( 'PHP Extensions', 'aegis-dash' ), implode( ', ', $extensions ) ),
			array( __( 'HTTPS', 'aegis-dash' ), $yes_no( is_ssl() ) ),
		);

		// WordPress.
		$uploads = wp_get_upload_dir();
		$cron    = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;

		$wordpress_rows = array(
			array( __( 'Site Address', 'aegis-dash' ), $clean( home_url() ) ),
			array( __( 'WordPress Address', 'aegis-dash' ), $clean( site_url() ) ),
			array( __( 'Language', 'aegis-dash' ), get_locale() ),
			array( __( 'Time Zone', 'aegis-dash' ), wp_timezone_string() ),
			array( __( 'Multisite', 'aegis-dash' ), $yes_no( is_multisite() ) ),
			array( __( 'Permalinks', 'aegis-dash' ), '' !== (string) get_option( 'permalink_structure' ) ? (string) get_option( 'permalink_structure' ) : __( 'Plain', 'aegis-dash' ) ),
			array( __( 'WP Memory Limit', 'aegis-dash' ), defined( 'WP_MEMORY_LIMIT' ) ? (string) WP_MEMORY_LIMIT : '' ),
			array( 'WP_DEBUG', $yes_no( defined( 'WP_DEBUG' ) && WP_DEBUG ) ),
			array( 'WP_DEBUG_LOG', $yes_no( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) ),
			array( 'SCRIPT_DEBUG', $yes_no( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ),
			array( 'WP_CACHE', $yes_no( defined( 'WP_CACHE' ) && WP_CACHE ) ),
			array( __( 'External Object Cache', 'aegis-dash' ), $yes_no( wp_using_ext_object_cache() ) ),
			array( __( 'WP-Cron Disabled', 'aegis-dash' ), $yes_no( $cron ) ),
			array( __( 'Uploads Folder Writable', 'aegis-dash' ), $yes_no( empty( $uploads['error'] ) && wp_is_writable( (string) $uploads['basedir'] ) ) ),
			array( __( 'Block Theme', 'aegis-dash' ), $yes_no( wp_is_block_theme() ) ),
			array( __( 'Parent Theme', 'aegis-dash' ), $theme->parent() ? $theme->parent()->get( 'Name' ) . ' ' . $theme->parent()->get( 'Version' ) : __( 'None', 'aegis-dash' ) ),
		);

		// Aegis.
		$blocks_option = get_option( 'aegis_blocks', array() );
		$blocks_option = is_array( $blocks_option ) ? $blocks_option : array();

		$aegis = array(
			array( __( 'Plugin Version', 'aegis-dash' ), \Aegis\Plugin\VERSION ),
			array( __( 'Theme Version', 'aegis-dash' ), (string) $theme->get( 'Version' ) ),
			array( __( 'Aegis Pro', 'aegis-dash' ), $pro_active ? (string) AEGIS_PRO_VERSION : ( defined( 'Aegis\\Pro\\VERSION' ) ? __( 'Installed, not licensed', 'aegis-dash' ) : __( 'Not Active', 'aegis-dash' ) ) ),
			array( __( 'Block Settings Turned On', 'aegis-dash' ), (string) count( array_filter( $blocks_option ) ) . ' / ' . (string) count( $blocks_option ) ),
			array( __( 'Blocks Migration', 'aegis-dash' ), \Aegis\Plugin\Settings\Migration::is_done( 'aegis_theme_blocks_v2' ) ? __( 'Done', 'aegis-dash' ) : __( 'Not Run', 'aegis-dash' ) ),
		);

		// Plugins.
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$active   = (array) get_option( 'active_plugins', array() );
		$network  = is_multisite() ? array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) : array();
		$plugins  = array();
		$inactive = 0;

		foreach ( get_plugins() as $file => $data ) {
			$is_network = in_array( $file, $network, true );

			if ( ! in_array( $file, $active, true ) && ! $is_network ) {
				++$inactive;
				continue;
			}

			$plugins[] = array(
				$clean( $data['Name'] ),
				$clean( $data['Version'] ) . ( $is_network ? ' (' . __( 'network', 'aegis-dash' ) . ')' : '' ),
			);
		}

		$plugins[] = array( __( 'Inactive Plugins', 'aegis-dash' ), (string) $inactive );

		$must_use = array();

		foreach ( get_mu_plugins() as $file => $data ) {
			$must_use[] = array( '' !== $clean( $data['Name'] ) ? $clean( $data['Name'] ) : $file, $clean( $data['Version'] ) );
		}

		$dropins = array();

		foreach ( get_dropins() as $file => $data ) {
			$dropins[] = array( $file, '' !== $clean( $data['Name'] ) ? $clean( $data['Name'] ) : '' );
		}

		$sections = array(
			''                                      => $overview,
			__( 'Server', 'aegis-dash' )                 => $server,
			__( 'WordPress', 'aegis-dash' )              => $wordpress_rows,
			__( 'Aegis', 'aegis-dash' )                  => $aegis,
			__( 'Active Plugins', 'aegis-dash' )         => $plugins,
		);

		if ( array() !== $must_use ) {
			$sections[ __( 'Must-use Plugins', 'aegis-dash' ) ] = $must_use;
		}

		if ( array() !== $dropins ) {
			$sections[ __( 'Drop-ins', 'aegis-dash' ) ] = $dropins;
		}

		/**
		 * Sections of the dashboard System report.
		 *
		 * Add-ons can append a section: title => list of [ label, value ] pairs. Keep it to
		 * versions and non-secret settings, because the report is copied into support requests.
		 *
		 * @param array<string, list<array{0: string, 1: string}>> $sections Report sections.
		 */
		$sections = (array) apply_filters( 'aegis_system_report_sections', $sections );

		$clean_sections = array();

		foreach ( $sections as $title => $rows ) {
			if ( ! is_array( $rows ) ) {
				continue;
			}

			foreach ( $rows as $row ) {
				if ( is_array( $row ) && isset( $row[0], $row[1] ) ) {
					$clean_sections[ (string) $title ][] = array( $clean( $row[0] ), $clean( $row[1] ) );
				}
			}
		}

		return $clean_sections;
	}

	/**
	 * Add-on cards for the dashboard: Aegis Pro, then whatever add-ons register
	 * through `aegis_dashboard_addons`.
	 *
	 * @param bool $pro_active Whether Aegis Pro is active.
	 * @return list<array<string, string>>
	 */
	private function dashboard_addons( bool $pro_active ): array {
		$defaults = array(
			'label'        => '',
			'icon'         => 'admin-plugins',
			'status'       => __( 'Active', 'aegis-dash' ),
			'tone'         => 'ok',
			'summary'      => '',
			'url'          => '',
			'action'       => __( 'Open', 'aegis-dash' ),
			'settings_url' => '',
			'enabled'      => '1',
		);

		/**
		 * Add-on cards on the Aegis dashboard.
		 *
		 * Each card: label, icon (dashicon slug), status, tone (ok | warn | err | info, or ''),
		 * summary (one line of live numbers), url and action (the main button), and settings_url.
		 *
		 * @param array<string, array<string, string>> $addons Cards keyed by add-on.
		 */
		$addons = (array) apply_filters( 'aegis_dashboard_addons', array() );
		$cards  = array();

		foreach ( $addons as $key => $addon ) {
			if ( is_array( $addon ) && ! empty( $addon['label'] ) ) {
				$features = isset( $addon['features']['on'], $addon['features']['total'] ) ? array(
					'on'    => (int) $addon['features']['on'],
					'total' => (int) $addon['features']['total'],
				) : null;
				unset( $addon['features'] );

				$card             = array_map( 'strval', wp_parse_args( $addon, $defaults ) );
				$card['features'] = $features;
				$card['slug']     = is_string( $key ) ? sanitize_key( $key ) : '';
				$cards[]          = $card;
			}
		}

		if ( $pro_active ) {
			$is_valid = class_exists( '\Aegis\Pro\License\Settings' )
				? \Aegis\Pro\License\Settings::is_valid()
				: get_option( 'aegis_pro_license_status', '' ) === 'valid';

			$cards[] = wp_parse_args(
				array(
					'label'   => __( 'Aegis Pro', 'aegis-dash' ),
					'icon'    => 'aegis',
					'status'  => $is_valid ? __( 'Licensed', 'aegis-dash' ) : __( 'No License', 'aegis-dash' ),
					'tone'    => $is_valid ? 'ok' : 'warn',
					'summary' => $is_valid ? __( 'License active: updates and support are on.', 'aegis-dash' ) : __( 'Pro features are on. Add a key to get updates.', 'aegis-dash' ),
					'url'     => admin_url( 'admin.php?page=aegis-license' ),
					'action'  => $is_valid ? __( 'Manage License', 'aegis-dash' ) : __( 'Add License Key', 'aegis-dash' ),
				),
				$defaults
			);
			$cards[ count( $cards ) - 1 ]['slug']     = 'pro';
			$cards[ count( $cards ) - 1 ]['features'] = \Aegis\Plugin\Blocks\Catalog::pro_feature_counts();
		} elseif ( file_exists( WP_PLUGIN_DIR . '/aegis-pro/aegis-pro.php' ) ) {
			$cards[] = wp_parse_args(
				array(
					'label'   => __( 'Aegis Pro', 'aegis-dash' ),
					'icon'    => 'aegis',
					'status'  => __( 'Inactive', 'aegis-dash' ),
					'tone'    => '',
					'summary' => __( 'Activate Aegis Pro to unlock advanced features, integrations, and professional tools.', 'aegis-dash' ),
					'url'     => admin_url( 'plugins.php?plugin_status=inactive' ),
					'action'  => __( 'Open Plugins', 'aegis-dash' ),
					'enabled' => '0',
				),
				$defaults
			);
		}

		// An add-on adds its own card once it is active. Until then it is listed here, greyed out:
		// "Inactive" when the plugin is installed, "Not installed" when it is not.
		$known = array(
			'aegis-ads'   => array( '\Aegis\Ads\Plugin', __( 'Aegis Ads', 'aegis-dash' ), 'megaphone', __( 'Sell and manage advertising: placements, networks, ad blocks, and reports.', 'aegis-dash' ) ),
			'aegis-audio' => array( '\Aegis\Audio\Plugin', __( 'Aegis Audio', 'aegis-dash' ), 'format-audio', __( 'A custom audio player, podcast feeds, and a sticky player.', 'aegis-dash' ) ),
			'aegis-docs'  => array( '\Aegis\Docs\Plugin', __( 'Aegis Docs', 'aegis-dash' ), 'book-alt', __( 'A documentation builder with Doc Sets, search, and versions.', 'aegis-dash' ) ),
			'aegis-forms' => array( '\Aegis\Forms\Plugin', __( 'Aegis Forms', 'aegis-dash' ), 'feedback', __( 'Block-based forms with entries, spam protection, and notifications.', 'aegis-dash' ) ),
			'aegis-video' => array( '\Aegis\Video\Plugin', __( 'Aegis Video', 'aegis-dash' ), 'video-alt3', __( 'The free custom player, player styles, theater mode, shortcuts, and Video schema. Without it, Video blocks use the browser’s own player.', 'aegis-dash' ) ),
		);

		foreach ( $known as $slug => [ $class_name, $label, $icon, $summary ] ) {
			if ( class_exists( $class_name ) ) {
				continue;
			}

			// Only add-ons that are installed get a card; one that is not installed is not mentioned here.
			$installed = file_exists( WP_PLUGIN_DIR . '/' . $slug . '/' . $slug . '.php' );

			if ( ! $installed ) {
				continue;
			}

			$cards[] = wp_parse_args(
				array(
					'label'   => $label,
					'icon'    => $icon,
					'status'  => $installed ? __( 'Inactive', 'aegis-dash' ) : __( 'Not Installed', 'aegis-dash' ),
					'tone'    => '',
					'summary' => $summary,
					'url'     => $installed ? admin_url( 'plugins.php?plugin_status=inactive' ) : 'https://www.atmostfear-entertainment.com/aegis/' . substr( $slug, 6 ) . '/',
					'action'  => $installed ? __( 'Open Plugins', 'aegis-dash' ) : sprintf( /* translators: %s: add-on name */ __( 'Get %s', 'aegis-dash' ), $label ),
					'enabled' => '0',
				),
				$defaults
			);
		}
		return $cards;
	}

	/**
	 * Render shell chrome for the Integrations admin page.
	 *
	 * @return void
	 */
	public function render_integrations_chrome(): void {
		$this->render_admin_chrome( 'integrations' );
	}

	/**
	 * Render shell chrome for the Connectors admin page.
	 *
	 * @return void
	 */
	public function render_connectors_chrome(): void {
		$this->render_admin_chrome( 'connectors' );
	}

	/**
	 * Render shell chrome for the Blocks admin page.
	 *
	 * @return void
	 */
	public function render_blocks_chrome(): void {
		$this->render_admin_chrome( 'blocks' );
	}

	/**
	 * Render shell chrome for the Modals admin page.
	 *
	 * @return void
	 */
	public function render_modals_chrome(): void {
		$this->render_admin_chrome( 'modals' );
	}

	/**
	 * Render shell chrome for the Hooks admin page.
	 *
	 * @return void
	 */
	public function render_hooks_chrome(): void {
		$this->render_admin_chrome( 'hook-patterns' );
	}

	/**
	 * Render shell chrome for the Visibility Presets admin page.
	 *
	 * @return void
	 */
	public function render_visibility_presets_chrome(): void {
		$this->render_admin_chrome( 'visibility-presets' );
	}

	/**
	 * Render shell chrome for the Code Snippets admin page.
	 */
	public function render_snippets_chrome(): void {
		$this->render_admin_chrome( 'snippets' );
	}

	/**
	 * Render shell chrome for the Conditionals admin page.
	 *
	 * @return void
	 */
	public function render_conditionals_chrome(): void {
		$this->render_admin_chrome( 'conditional-logic' );
	}

	/**
	 * Render shell chrome for the General Settings admin page.
	 *
	 * @return void
	 */
	public function render_general_settings_chrome(): void {
		$this->render_admin_chrome( 'general-settings' );
	}

	/**
	 * Render shell chrome for the License admin page.
	 *
	 * @return void
	 */
	public function render_license_chrome(): void {
		$this->render_admin_chrome( 'license' );
	}
}
