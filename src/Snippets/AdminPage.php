<?php
/**
 * Code Snippets admin dashboard page.
 *
 * @package Aegis\Plugin\Snippets
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Snippets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Aegis\Plugin\Injection\LocationRegistry;
use Aegis\Plugin\Injection\Preview;
use Aegis\Plugin\Integrations\WPFusion;
use Aegis\Plugin\Admin\UI;
use function __;
use function add_action;
use function add_filter;
use function add_query_arg;
use function add_submenu_page;
use function admin_url;
use function check_admin_referer;
use function array_values;
use function get_post_types;
use function nocache_headers;
use function sanitize_file_name;
use function current_user_can;
use function defined;
use function do_action;
use function esc_attr;
use function esc_html;
use function esc_html_e;
use function esc_html__;
use function esc_textarea;
use function esc_url;
use function escapeshellarg;
use function exec;
use function file_exists;
use function filemtime;
use function file_put_contents;
use function implode;
use function translate_user_role;
use function number_format_i18n;
use function sort;
use function str_replace;
use function in_array;
use function max;
use function plugins_url;
use function preg_match;
use function printf;
use function sanitize_key;
use function sanitize_text_field;
use function sanitize_textarea_field;
use function ksort;
use function strtolower;
use function strtotime;
use function str_contains;
use function str_starts_with;
use function strcasecmp;
use function trim;
use function usort;
use function selected;
use function checked;
use function disabled;
use function submit_button;
use function ucfirst;
use function wp_die;
use function wp_delete_file;
use function wp_enqueue_script;
use function wp_enqueue_style;
use function wp_generate_uuid4;
use function wp_nonce_field;
use function wp_nonce_url;
use function wp_register_script;
use function wp_register_style;
use function wp_safe_redirect;
use function wp_enqueue_code_editor;
use function wp_get_current_user;
use function wp_json_encode;
use function wp_send_json_error;
use function wp_send_json_success;
use function wp_create_nonce;
use function wp_date;
use function wp_localize_script;
use function wp_roles;
use function wp_set_script_translations;
use function wp_unslash;
use function wp_strip_all_tags;
use function check_ajax_referer;
use function header;
use function sprintf;
use function _n;
use function json_decode;
use function array_map;
use function array_filter;
use function array_keys;
use function explode;
use const JSON_PRETTY_PRINT;
use const JSON_UNESCAPED_SLASHES;


/**
 * Registers and renders the Code Snippets admin page.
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
	private SettingsController $settings_controller;

	/**
	 * Register hooks.
	 */
	public function init(): void {
		$this->settings_controller = new SettingsController();

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'aegis_admin_tabs', array( $this, 'register_admin_tab' ) );
		add_action( 'admin_post_aegis_save_snippet', array( $this, 'handle_save' ) );
		add_action( 'admin_post_aegis_delete_snippet', array( $this, 'handle_delete' ) );
		add_action( 'admin_post_aegis_download_snippet', array( $this, 'handle_download' ) );
		add_action( 'admin_post_aegis_export_snippets', array( $this, 'handle_export' ) );
		add_action( 'admin_post_aegis_save_snippets_settings', array( $this, 'handle_settings_save' ) );
		add_action( 'admin_post_aegis_regenerate_safe_mode_token', array( $this, 'handle_regenerate_safe_mode_token' ) );
		add_action( 'admin_post_aegis_disable_safe_mode', array( $this, 'handle_disable_safe_mode' ) );
		add_action( 'wp_ajax_aegis_save_snippets_settings', array( $this->settings_controller, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_aegis_toggle_snippet', array( $this, 'ajax_toggle_snippet' ) );
		add_action( 'wp_ajax_aegis_import_snippets', array( $this, 'ajax_import_snippets' ) );
		add_action( 'wp_ajax_aegis_lint_php', array( $this, 'ajax_lint_php' ) );
		add_action( 'admin_post_aegis_duplicate_snippet', array( $this, 'handle_duplicate' ) );
		add_action( 'admin_notices', array( $this, 'render_safe_mode_banner' ) );
	}

	/**
	 * Registers admin tab.
	 *
	 * @param array<string, array{label: string, url: string}> $tabs Registered tabs.
	 * @return array<string, array{label: string, url: string}>
	 */
	public function register_admin_tab( array $tabs ): array {
		$tabs['snippets'] = array(
			'label' => __( 'Code Snippets', 'aegis-dash' ),
			'url'   => admin_url( 'admin.php?page=aegis-snippets' ),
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
			__( 'Code Snippets', 'aegis-dash' ),
			__( 'Code Snippets', 'aegis-dash' ),
			'manage_options',
			'aegis-snippets',
			array( $this, 'render' )
		);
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
	 * Filters enabled locations.
	 *
	 * @param array<string, array<string, string>> $locations Grouped locations.
	 * @return array<string, array<string, string>>
	 */
	private function filter_enabled_locations( array $locations ): array {
		foreach ( $locations as $group => $hooks ) {
			$locations[ $group ] = array_filter(
				$hooks,
				static function ( string $description, string $hook ): bool {
					unset( $description );
					return Settings::is_location_enabled( $hook );
				},
				ARRAY_FILTER_USE_BOTH
			);
		}

		return array_filter(
			$locations,
			static function ( array $hooks ): bool {
				return $hooks !== array();
			}
		);
	}

	/**
	 * Enqueues assets.
	 *
	 * @param string $hook_suffix Hook suffix.
	 *
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		unset( $hook_suffix );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['page'] ) ) : '';

		if ( $page !== 'aegis-snippets' ) {
			return;
		}

		$this->ensure_admin_settings_assets();

		$plugin_dir  = \Aegis\Plugin\DIR;
		$hook_css    = $plugin_dir . 'assets/admin/hook-patterns.css';
		$snippets_js = $plugin_dir . 'assets/admin/snippets-admin.js';

		wp_enqueue_style(
			'aegis-hook-patterns-admin',
			plugins_url( 'assets/admin/hook-patterns.css', \Aegis\Plugin\FILE ),
			array( 'aegis-admin-settings' ),
			file_exists( $hook_css ) ? (string) filemtime( $hook_css ) : \Aegis\Plugin\VERSION
		);

		wp_enqueue_script(
			'aegis-snippets-admin',
			plugins_url( 'assets/admin/snippets-admin.js', \Aegis\Plugin\FILE ),
			array( 'jquery' ),
			file_exists( $snippets_js ) ? (string) filemtime( $snippets_js ) : \Aegis\Plugin\VERSION,
			true
		);

		wp_localize_script(
			'aegis-snippets-admin',
			'aegisSnippetsList',
			array(
				'nonce'        => wp_create_nonce( 'aegis_toggle_snippet' ),
				'importNonce'  => wp_create_nonce( 'aegis_import_snippets' ),
				'shortcodeTag' => Locations::SHORTCODE_TAG,
				'i18n'         => array(
					'copy'              => __( 'Copy Shortcode', 'aegis-dash' ),
					'copied'            => __( 'Copied', 'aegis-dash' ),
					'copyUrl'           => __( 'Copy', 'aegis-dash' ),
					'confirmDelete'     => __( 'Delete this snippet? There is no undo.', 'aegis-dash' ),
					'confirmRegenerate' => __( 'Regenerate the Safe Mode URL? The old URL will stop working.', 'aegis-dash' ),
					/* translators: %d: number of inactive snippets */
					'hiddenInactive'    => __( '%d inactive snippets hidden.', 'aegis-dash' ),
					'importFailed'      => __( 'Could not import snippets.', 'aegis-dash' ),
					'activeLabel'       => __( 'Active', 'aegis-dash' ),
					'disabledLabel'     => __( 'Disabled', 'aegis-dash' ),
					'enabled'           => __( 'Snippet enabled.', 'aegis-dash' ),
					'disabled'          => __( 'Snippet disabled.', 'aegis-dash' ),
					'toggleError'       => __( 'Could not change the snippet. Please try again.', 'aegis-dash' ),
				),
			)
		);

		if ( $page === 'aegis-snippets' && isset( $_GET['edit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			foreach ( array( 'text/html', 'text/css', 'application/javascript', 'application/x-httpd-php' ) as $mime ) {
				wp_enqueue_code_editor(
					array(
						'type'       => $mime,
						'codemirror' => array(
							'lint'              => true,
							'lineNumbers'       => true,
							'matchBrackets'     => true,
							'autoCloseBrackets' => true,
							'gutters'           => array( 'CodeMirror-lint-markers', 'CodeMirror-linenumbers' ),
						),
					)
				);
			}

			wp_enqueue_script( 'code-editor' );
			wp_enqueue_style( 'code-editor' );
			wp_enqueue_style( 'wp-codemirror' );

			wp_enqueue_script(
				'aegis-code-editor',
				plugins_url( 'assets/admin/code-editor.js', \Aegis\Plugin\FILE ),
				array( 'code-editor', 'jquery' ),
				\Aegis\Plugin\VERSION,
				true
			);

			$custom_hooks = Locations::custom_hooks_for_editor( $this->filter_enabled_locations( LocationRegistry::get_grouped_for_select() ) );

			wp_localize_script(
				'aegis-code-editor',
				'aegisSnippetEditor',
				array(
					'locations'     => Locations::for_editor( $custom_hooks ),
					'locationHelp'  => Locations::location_help(),
					'locationCards' => array(
						'php'     => Locations::cards_for_type( Locations::TYPE_PHP ),
						'content' => Locations::cards_for_type( Locations::TYPE_CONTENT ),
						'css'     => Locations::cards_for_type( Locations::TYPE_CSS ),
						'js'      => Locations::cards_for_type( Locations::TYPE_JS ),
					),
					'starters'      => array(
						'php'     => Locations::starter( Locations::TYPE_PHP ),
						'content' => Locations::starter( Locations::TYPE_CONTENT ),
						'css'     => Locations::starter( Locations::TYPE_CSS ),
						'js'      => Locations::starter( Locations::TYPE_JS ),
					),
					'typeBadges'    => Locations::type_badges(),
					'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
					'lintNonce'     => wp_create_nonce( 'aegis_lint_php' ),
					'phpEnabled'    => Settings::is_php_enabled(),
					'i18n'          => array(
						'suggestPhp'     => __( 'This looks like PHP. Switch to Functions (PHP)?', 'aegis-dash' ),
						'suggestCss'     => __( 'This looks like CSS. Switch to CSS?', 'aegis-dash' ),
						'suggestContent' => __( 'This looks like HTML. Switch to Content?', 'aegis-dash' ),
						'switchType'     => __( 'Switch Type', 'aegis-dash' ),
						'dismiss'        => __( 'Dismiss', 'aegis-dash' ),
					),
				)
			);

			wp_enqueue_script(
				'aegis-smart-conditions',
				plugins_url( 'assets/admin/smart-conditions.js', \Aegis\Plugin\FILE ),
				array( 'wp-i18n' ),
				\Aegis\Plugin\VERSION,
				true
			);
			wp_set_script_translations( 'aegis-smart-conditions', 'aegis-dash' );
		}
	}

	/**
	 * Renders safe mode banner.
	 *
	 * @return void
	 */
	public function render_safe_mode_banner(): void {
		if ( ! Settings::is_safe_mode() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$forced = Settings::is_forced_by_constant();
		?>
		<?php // The notice shows on every admin screen, not only Aegis ones, so it carries its own small stylesheet and close handler. ?>
		<style id="aegis-safe-mode-banner-css">
			.aegis-safe-mode-banner{display:flex;align-items:center;gap:12px;box-sizing:border-box;margin:12px 20px 0 2px;padding:12px 16px;border:1px solid var(--aegis-error-border,#dba8a2);border-radius:6px;background:var(--aegis-error-bg,#f6e6e3);color:var(--aegis-error-text,#470000);font-size:14px;line-height:1.4}
			.aegis-safe-mode-banner[hidden]{display:none}
			.aegis-safe-mode-banner .dashicons{flex-shrink:0;color:inherit}
			.aegis-safe-mode-banner .aegis-ui-alert-body{flex:1;min-width:0}
			.aegis-safe-mode-banner .aegis-ui-alert-body strong{display:block;margin-bottom:2px;font-weight:600}
			.aegis-safe-mode-banner .aegis-ui-alert-action{flex-shrink:0}
			.aegis-safe-mode-banner .aegis-ui-alert-close{flex-shrink:0;display:inline-flex;padding:0;border:0;background:transparent;color:inherit;cursor:pointer}
			.aegis-safe-mode-banner .aegis-ui-alert-close:hover,.aegis-safe-mode-banner .aegis-ui-alert-close:focus{opacity:.7}
		</style>
		<div class="aegis-ui-alert aegis-ui-alert--error aegis-safe-mode-banner" role="alert" data-dismiss-key="aegis-safe-mode">
			<span class="dashicons dashicons-warning aegis-ui-alert-icon" aria-hidden="true"></span>
			<div class="aegis-ui-alert-body">
				<strong><?php esc_html_e( 'Safe Mode Active', 'aegis-dash' ); ?></strong>
				<span>
					<?php
					if ( $forced ) {
						esc_html_e( 'AEGIS_DISABLE_SNIPPETS is defined in wp-config.php. Remove that line to turn Safe Mode off.', 'aegis-dash' );
					} else {
						esc_html_e( 'All code snippets and hook pattern output is disabled. Fix the offending snippet before turning Safe Mode off.', 'aegis-dash' );
					}
					?>
				</span>
			</div>
			<?php if ( $forced ) : ?>
				<a class="button aegis-ui-btn aegis-ui-alert-action" href="<?php echo esc_url( add_query_arg( 'tab', 'settings', admin_url( 'admin.php?page=aegis-snippets' ) ) ); ?>"><?php esc_html_e( 'Open Snippet Settings', 'aegis-dash' ); ?></a>
			<?php else : ?>
				<a class="button aegis-ui-btn aegis-ui-alert-action" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=aegis_disable_safe_mode' ), 'aegis_disable_safe_mode' ) ); ?>"><?php esc_html_e( 'Turn Off Safe Mode', 'aegis-dash' ); ?></a>
			<?php endif; ?>
			<button type="button" class="aegis-ui-alert-close" aria-label="<?php esc_attr_e( 'Dismiss', 'aegis-dash' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
		</div>
		<script>
			( function () {
				var banner = document.querySelector( '.aegis-safe-mode-banner' );
				try { if ( banner && window.sessionStorage.getItem( 'aegisDismissed:aegis-safe-mode' ) === '1' ) { banner.hidden = true; } } catch ( e ) {}
				document.addEventListener( 'click', function ( event ) {
					var close = event.target.closest ? event.target.closest( '.aegis-safe-mode-banner .aegis-ui-alert-close' ) : null;
					if ( ! close ) { return; }
					try { window.sessionStorage.setItem( 'aegisDismissed:aegis-safe-mode', '1' ); } catch ( e ) {}
					close.closest( '.aegis-safe-mode-banner' ).hidden = true;
				} );
			}() );
		</script>
		<?php
	}

	/**
	 * Handles the AJAX request to toggle snippet.
	 *
	 * @return void
	 */
	public function ajax_toggle_snippet(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'aegis-dash' ) ) );
		}

		check_ajax_referer( 'aegis_toggle_snippet', 'nonce' );

		$id      = sanitize_text_field( wp_unslash( (string) ( $_POST['id'] ?? '' ) ) );
		$enabled = ! empty( $_POST['enabled'] );

		$target = $id !== '' ? Storage::get_snippet( $id ) : null;

		if ( $enabled && is_array( $target ) && 'php' === Locations::normalize_type( (string) ( $target['type'] ?? '' ) ) && ! Settings::user_can_manage_php() ) {
			wp_send_json_error( array( 'message' => __( 'You cannot turn on PHP snippets here.', 'aegis-dash' ) ) );
		}

		if ( $id === '' || ! Storage::toggle_snippet( $id, $enabled ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not update snippet.', 'aegis-dash' ) ) );
		}

		wp_send_json_success( array( 'enabled' => $enabled ) );
	}

	/**
	 * Handles the AJAX request to import snippets.
	 *
	 * @return void
	 */
	public function ajax_import_snippets(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'aegis-dash' ) ) );
		}

		check_ajax_referer( 'aegis_import_snippets', 'nonce' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- JSON text: decoded and each snippet is sanitized on import.
		$json = isset( $_POST['payload'] ) ? (string) wp_unslash( $_POST['payload'] ) : '';
		$data = json_decode( $json, true );

		if ( ! is_array( $data ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid snippet export.', 'aegis-dash' ) ) );
		}

		$count = Storage::import_payload( $data );

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %d: number of imported snippets */
					_n( '%d snippet imported.', '%d snippets imported.', $count, 'aegis-dash' ),
					$count
				),
			)
		);
	}

	/**
	 * Handles download.
	 *
	 * @return void
	 */
	public function handle_download(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'aegis-dash' ) );
		}

		check_admin_referer( 'aegis_download_snippet' );

		$id      = sanitize_text_field( wp_unslash( (string) ( $_GET['id'] ?? '' ) ) );
		$payload = Storage::export_payload( $id );

		if ( $id === '' || empty( $payload['snippets'] ) ) {
			wp_die( esc_html__( 'Snippet not found.', 'aegis-dash' ) );
		}

		$this->send_snippet_download( $payload, 'aegis-snippet-' . sanitize_file_name( $id ) . '.json' );
	}

	/**
	 * Handles export.
	 *
	 * @return void
	 */
	public function handle_export(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'aegis-dash' ) );
		}

		check_admin_referer( 'aegis_export_snippets' );

		$this->send_snippet_download( Storage::export_payload(), 'aegis-snippets.json' );
	}

	/**
	 * Sends snippet download.
	 *
	 * @param array<string, mixed> $payload Export payload.
	 * @param string               $filename Filename.
	 */
	private function send_snippet_download( array $payload, string $filename ): void {
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/**
	 * Syntax-check PHP without running it and without depending on a PHP command line binary.
	 *
	 * PHP's own tokenizer parses the code (`TOKEN_PARSE`) and throws a ParseError on a syntax error.
	 * This works on every host, including ones where `exec()` is off or `PHP_BINARY` is php-fpm or php-cgi,
	 * where shelling out to `php -l` fails for every snippet.
	 *
	 * @param string $code    Code to check.
	 * @param bool   $wrapped Whether an opening tag was added in front of the code (line numbers move by one).
	 * @return array<int, array{line: int, message: string, severity: string}>
	 */
	private static function php_syntax_errors( string $code, bool $wrapped ): array {
		if ( ! function_exists( 'token_get_all' ) || ! defined( 'TOKEN_PARSE' ) ) {
			return array();
		}

		try {
			token_get_all( $code, TOKEN_PARSE );
		} catch ( \ParseError $error ) {
			$line = max( 1, (int) $error->getLine() );

			if ( $wrapped ) {
				$line = max( 1, $line - 1 );
			}

			return array(
				array(
					'line'     => $line,
					'message'  => wp_strip_all_tags( $error->getMessage() ),
					'severity' => 'error',
				),
			);
		} catch ( \Throwable $error ) {
			return array();
		}

		return array();
	}

	/**
	 * Handles the AJAX request to lint PHP.
	 *
	 * @return void
	 */
	public function ajax_lint_php(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'aegis-dash' ) ) );
		}

		check_ajax_referer( 'aegis_lint_php' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Code under test: it must stay exactly as typed and is only syntax-checked, never run.
		$code    = isset( $_POST['code'] ) ? (string) wp_unslash( $_POST['code'] ) : '';
		$wrapped = false;

		if ( $code === '' ) {
			wp_send_json_success( array( 'errors' => array() ) );
		}

		if ( ! str_contains( $code, '<?php' ) && ! str_contains( $code, '<?=' ) ) {
			$code    = "<?php\n" . $code;
			$wrapped = true;
		}

		$errors = self::php_syntax_errors( $code, $wrapped );

		wp_send_json_success( array( 'errors' => $errors ) );
	}

	/**
	 * Ensures admin settings assets.
	 *
	 * @return void
	 */
	private function ensure_admin_settings_assets(): void {
		if ( wp_style_is( 'aegis-admin-settings', 'registered' ) ) {
			wp_enqueue_style( 'aegis-admin-settings' );
			wp_enqueue_script( 'aegis-admin-settings' );
			return;
		}

		$asset_file = \Aegis\Plugin\DIR . 'assets/admin/build/index.asset.php';

		if ( ! file_exists( $asset_file ) ) {
			return;
		}

		$asset      = require $asset_file;
		$plugin_url = plugins_url( '', \Aegis\Plugin\FILE );

		wp_register_style(
			'aegis-admin-settings',
			$plugin_url . '/assets/admin/build/index.css',
			array( 'dashicons', 'wp-components', 'wp-theme' ),
			$asset['version']
		);

		wp_register_script(
			'aegis-admin-settings',
			$plugin_url . '/assets/admin/build/index.js',
			array_merge( $asset['dependencies'], array( 'jquery' ) ),
			$asset['version'],
			true
		);

		wp_enqueue_style( 'aegis-admin-settings' );
		wp_enqueue_script( 'aegis-admin-settings' );
	}

	/**
	 * Handles save.
	 *
	 * @return void
	 */
	public function handle_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'aegis-dash' ) );
		}

		check_admin_referer( 'aegis_save_snippet' );

		$posted_id = sanitize_text_field( wp_unslash( (string) ( $_POST['snippet_id'] ?? '' ) ) );
		$title     = sanitize_text_field( wp_unslash( (string) ( $_POST['snippet_title'] ?? '' ) ) );
		$type      = Locations::normalize_type( sanitize_key( wp_unslash( (string) ( $_POST['snippet_type'] ?? 'content' ) ) ) );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Snippet code must be stored exactly as typed.
		$content = isset( $_POST['snippet_content'] ) ? (string) wp_unslash( $_POST['snippet_content'] ) : '';

		if ( ! isset( Locations::types()[ $type ] ) ) {
			$type = Locations::TYPE_CONTENT;
		}

		if ( $type === Locations::TYPE_PHP && ! Settings::user_can_manage_php() ) {
			wp_die( esc_html__( 'Only a super admin on a multisite network, and only when file editing is allowed, can add PHP snippets.', 'aegis-dash' ) );
		}

		if ( $type === Locations::TYPE_PHP && ! Settings::is_php_enabled() ) {
			wp_die( esc_html__( 'PHP snippets are disabled in settings.', 'aegis-dash' ) );
		}

		$existing   = $posted_id !== '' ? Storage::get_snippet( $posted_id ) : null;
		$id         = $existing !== null ? $posted_id : Storage::unique_id_from_title( $title );
		$conditions = array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- JSON text: decoded and used only as rule data.
		$raw_cond     = wp_unslash( (string) ( $_POST['snippet_conditions'] ?? '' ) );
		$decoded_cond = json_decode( $raw_cond, true );
		if ( is_array( $decoded_cond ) ) {
			$conditions = $decoded_cond;
		}

		$tags_raw = sanitize_text_field( wp_unslash( (string) ( $_POST['snippet_tags'] ?? '' ) ) );
		$tags     = array_values(
			array_filter(
				array_map( 'trim', explode( ',', $tags_raw ) )
			)
		);

		$location = sanitize_text_field( wp_unslash( (string) ( $_POST['snippet_location'] ?? '' ) ) );

		if ( $location === '' ) {
			$location = Locations::default_location( $type );
		}

		$user    = wp_get_current_user();
		$snippet = array(
			'id'         => $id,
			'title'      => $title,
			'type'       => $type,
			'location'   => $location,
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Cast to an integer.
			'priority'   => (int) ( $_POST['snippet_priority'] ?? 10 ),
			'scope'      => Locations::scope_from_location( $type, $location ),
			'enabled'    => ! empty( $_POST['snippet_enabled'] ),
			'conditions' => $conditions,
			'tags'       => $tags,
			'group'      => sanitize_text_field( wp_unslash( (string) ( $_POST['snippet_group'] ?? '' ) ) ),
			'shortcode'  => (string) ( is_array( $existing ) ? ( $existing['shortcode'] ?? '' ) : '' ),
			'note'       => sanitize_textarea_field( wp_unslash( (string) ( $_POST['snippet_note'] ?? '' ) ) ),
			'author'     => is_array( $existing ) ? ( $existing['author'] ?? ( $user->exists() ? $user->display_name : '' ) ) : ( $user->exists() ? $user->display_name : '' ),
			'created_at' => is_array( $existing ) ? ( $existing['created_at'] ?? gmdate( 'c' ) ) : gmdate( 'c' ),
			'updated_at' => gmdate( 'c' ),
			'last_error' => is_array( $existing ) ? ( $existing['last_error'] ?? null ) : null,
		);

		// Keep the last ten earlier versions of the code so they can be restored.
		$revisions = ( is_array( $existing ) && is_array( $existing['revisions'] ?? null ) ) ? array_values( $existing['revisions'] ) : array();

		if ( is_array( $existing ) ) {
			$previous = Storage::read_snippet_file( $existing );

			if ( $previous !== '' && $previous !== $content ) {
				array_unshift(
					$revisions,
					array(
						'time'    => gmdate( 'c' ),
						'content' => $previous,
					)
				);
				$revisions = array_slice( $revisions, 0, 10 );
			}
		}

		$snippet['revisions'] = $revisions;

		Storage::save_snippet( $snippet );
		Storage::write_snippet_file( $id, $type, $content );

		wp_safe_redirect( admin_url( 'admin.php?page=aegis-snippets&edit=' . rawurlencode( $id ) . '&updated=1' ) );
		exit;
	}

	/**
	 * Handles delete.
	 *
	 * @return void
	 */
	public function handle_delete(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'aegis-dash' ) );
		}

		check_admin_referer( 'aegis_delete_snippet' );

		$id = sanitize_text_field( wp_unslash( (string) ( $_GET['id'] ?? '' ) ) );

		if ( $id !== '' ) {
			Storage::delete_snippet( $id );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=aegis-snippets&deleted=1' ) );
		exit;
	}

	/**
	 * Handles settings save.
	 *
	 * @return void
	 */
	public function handle_settings_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'aegis-dash' ) );
		}

		check_admin_referer( 'aegis_save_snippets_settings' );

		$this->settings_controller->persist_settings( wp_unslash( $_POST ) );

		wp_safe_redirect(
			add_query_arg(
				array(
					'tab'      => 'settings',
					'settings' => '1',
				),
				admin_url( 'admin.php?page=aegis-snippets' )
			)
		);
		exit;
	}

	/**
	 * Handles regenerate safe mode token.
	 *
	 * @return void
	 */
	public function handle_regenerate_safe_mode_token(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'aegis-dash' ) );
		}

		check_admin_referer( 'aegis_regenerate_safe_mode_token' );
		Settings::regenerate_safe_mode_token();
		wp_safe_redirect(
			add_query_arg(
				array(
					'tab'   => 'settings',
					'token' => '1',
				),
				admin_url( 'admin.php?page=aegis-snippets' )
			)
		);
		exit;
	}

	/**
	 * Handles disable safe mode.
	 *
	 * @return void
	 */
	public function handle_disable_safe_mode(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'aegis-dash' ) );
		}

		check_admin_referer( 'aegis_disable_safe_mode' );
		Settings::disable_safe_mode();
		wp_safe_redirect( add_query_arg( 'tab', 'settings', admin_url( 'admin.php?page=aegis-snippets' ) ) );
		exit;
	}

	/**
	 * Renders.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$snippets         = Storage::get_snippets();
		$locations        = LocationRegistry::get_grouped_for_select();
		$select_locations = $this->filter_enabled_locations( $locations );
		$edit_id          = sanitize_text_field( wp_unslash( (string) ( $_GET['edit'] ?? '' ) ) );
		$editing          = $edit_id !== '' ? Storage::get_snippet( $edit_id ) : null;
		$settings         = Settings::get_settings();
		$is_editing       = isset( $_GET['edit'] );
		$tab              = sanitize_key( wp_unslash( (string) ( $_GET['tab'] ?? 'snippets' ) ) );
		$is_settings_tab  = $tab === 'settings';

		$notices = array(
			'updated'  => __( 'Snippet saved.', 'aegis-dash' ),
			'deleted'  => __( 'Snippet deleted.', 'aegis-dash' ),
			'imported' => __( 'Snippets imported.', 'aegis-dash' ),
			'settings' => __( 'Snippet settings saved.', 'aegis-dash' ),
			'token'    => __( 'Safe Mode URL regenerated. Update any copies you stored.', 'aegis-dash' ),
		);
		$notice  = '';

		foreach ( $notices as $key => $message ) {
			if ( isset( $_GET[ $key ] ) ) {
				$notice = $message;
				break;
			}
		}

		?>
		<div class="wrap aegis-admin-page aegis-ui-page">
			<?php do_action( 'aegis_admin_before_snippets_page' ); ?>

			<?php if ( $is_editing ) : ?>
				<?php $this->render_editor( $editing, $select_locations, $notice ); ?>
			<?php else : ?>
				<div class="aegis-ui-frame aegis-snippets-page">
					<h1 class="screen-reader-text"><?php esc_html_e( 'Code Snippets', 'aegis-dash' ); ?></h1>

					<?php $this->render_list_toolbar( $is_settings_tab ); ?>

					<div class="aegis-ui-canvas">
						<?php
						if ( $notice !== '' ) {
							echo UI::notice( $notice, '', 'ok', 'yes-alt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in UI::notice().
						}
						?>
						<?php if ( $is_settings_tab ) : ?>
							<?php $this->render_settings_screen( $settings, $locations ); ?>
						<?php elseif ( $snippets === array() ) : ?>
							<?php $this->render_empty(); ?>
						<?php else : ?>
							<?php $this->render_list( $snippets ); ?>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Renders the toolbar: Snippets / Settings tabs, Tools, and Add snippet.
	 *
	 * @param bool $is_settings_tab Whether the Settings tab is open.
	 * @return void
	 */
	private function render_list_toolbar( bool $is_settings_tab ): void {
		$create_url = admin_url( 'admin.php?page=aegis-snippets&edit=new' );
		$export_url = wp_nonce_url( admin_url( 'admin-post.php?action=aegis_export_snippets' ), 'aegis_export_snippets' );
		$tabs       = array(
			'snippets' => array( __( 'Snippets', 'aegis-dash' ), 'editor-code', admin_url( 'admin.php?page=aegis-snippets' ) ),
			'settings' => array( __( 'Settings', 'aegis-dash' ), 'admin-settings', admin_url( 'admin.php?page=aegis-snippets&tab=settings' ) ),
		);
		$active     = $is_settings_tab ? 'settings' : 'snippets';

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI::icon() escapes its argument.
		?>
		<div class="aegis-ui-toolbar">
			<nav class="aegis-ui-tabs" aria-label="<?php esc_attr_e( 'Code Snippets', 'aegis-dash' ); ?>">
				<?php foreach ( $tabs as $key => [ $label, $icon, $url ] ) : ?>
					<a class="aegis-ui-tab<?php echo $key === $active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"<?php echo $key === $active ? ' aria-current="page"' : ''; ?>>
						<?php echo UI::icon( $icon ); ?>
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>
			<div class="aegis-ui-toolbar-actions">
				<?php if ( ! $is_settings_tab ) : ?>
					<div class="aegis-ui-menu-wrap">
						<button type="button" class="button aegis-ui-btn" data-ui-menu aria-haspopup="true" aria-expanded="false">
							<?php echo UI::icon( 'admin-tools' ); ?><?php esc_html_e( 'Tools', 'aegis-dash' ); ?><span class="dashicons dashicons-arrow-down-alt2 aegis-ui-caret" aria-hidden="true"></span>
						</button>
						<div class="aegis-ui-menu" role="menu" hidden>
							<a class="aegis-ui-menu-item" role="menuitem" href="<?php echo esc_url( $export_url ); ?>">
								<?php echo UI::icon( 'download' ); ?>
								<span><strong><?php esc_html_e( 'Export Snippets', 'aegis-dash' ); ?></strong><small><?php esc_html_e( 'Download every snippet and its code as a .json file.', 'aegis-dash' ); ?></small></span>
							</a>
							<button type="button" class="aegis-ui-menu-item" role="menuitem" id="aegis-snippet-import">
								<?php echo UI::icon( 'upload' ); ?>
								<span><strong><?php esc_html_e( 'Import Snippets', 'aegis-dash' ); ?></strong><small><?php esc_html_e( 'Add snippets from an Aegis snippets .json file.', 'aegis-dash' ); ?></small></span>
							</button>
						</div>
					</div>
					<input type="file" id="aegis-snippet-import-file" accept="application/json,.json" hidden>
				<?php endif; ?>
				<a href="<?php echo esc_url( $create_url ); ?>" class="button button-primary aegis-ui-btn">
					<?php echo UI::icon( 'plus-alt2' ); ?>
					<?php esc_html_e( 'Add Snippet', 'aegis-dash' ); ?>
				</a>
			</div>
		</div>
		<?php
		// phpcs:enable
	}

	/**
	 * Renders empty.
	 *
	 * @return void
	 */
	private function render_empty(): void {
		$create_url = admin_url( 'admin.php?page=aegis-snippets&edit=new' );

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape their arguments.
		echo UI::empty_state(
			__( 'No Snippets Yet', 'aegis-dash' ),
			__( 'Add CSS, JavaScript, HTML, or PHP and choose where it runs.', 'aegis-dash' ),
			'editor-code',
			'<a href="' . esc_url( $create_url ) . '" class="button button-primary aegis-ui-btn">' . UI::icon( 'plus-alt2' ) . esc_html__( 'Add Snippet', 'aegis-dash' ) . '</a>'
		);
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Renders settings screen.
	 *
	 * @param array<string, mixed>                 $settings  Snippet settings.
	 * @param array<string, array<string, string>> $locations Grouped locations.
	 */
	private function render_settings_screen( array $settings, array $locations ): void {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aegis-snippets-settings-form">
			<input type="hidden" name="action" value="aegis_save_snippets_settings" />
			<?php wp_nonce_field( 'aegis_save_snippets_settings' ); ?>
			<div class="aegis-snippets-settings-screen">
				<?php $this->render_settings_panel( $settings ); ?>
				<?php $this->render_safe_mode_panel( $settings ); ?>
				<?php $this->render_location_reference( $locations ); ?>
				<div class="aegis-ui-savebar">
					<span class="aegis-ui-status" aria-live="polite"></span>
					<?php submit_button( __( 'Save Settings', 'aegis-dash' ), 'primary aegis-ui-btn', 'submit', false ); ?>
				</div>
			</div>
		</form>
		<?php
	}

	/**
	 * Renders settings panel.
	 *
	 * @param array<string, bool> $settings Snippet settings.
	 */
	private function render_settings_panel( array $settings ): void {
		$rows = array(
			array( 'php_enabled', ! empty( $settings['php_enabled'] ), __( 'PHP Snippets', 'aegis-dash' ), __( 'Allow trusted administrators to run PHP files from the protected snippets directory.', 'aegis-dash' ) ),
			array( 'auto_safe_mode_on_fatal', ! empty( $settings['auto_safe_mode_on_fatal'] ), __( 'Auto Safe Mode on fatal error', 'aegis-dash' ), __( 'Enable site-wide safe mode when a PHP snippet triggers a fatal error.', 'aegis-dash' ) ),
			array( 'safe_mode_admin_bar', ! empty( $settings['safe_mode_admin_bar'] ), __( 'Safe Mode in the admin bar', 'aegis-dash' ), __( 'Show a red Safe Mode item in the top admin bar while Safe Mode is on, with a link to turn it off. Off by default.', 'aegis-dash' ) ),
			array( 'preview_hooks', Preview::is_hooks_preview_enabled(), __( 'Show Hook Positions', 'aegis-dash' ), __( 'Highlight available hook locations on the frontend, including wp_head and template parts.', 'aegis-dash' ) ),
			array( 'preview_snippets', Preview::is_snippets_preview_enabled(), __( 'Show Snippet Positions', 'aegis-dash' ), __( 'Highlight snippet injection points and show how many snippets use each location.', 'aegis-dash' ) ),
			array( 'preview_admin_bar', Preview::is_admin_bar_shortcuts_enabled(), __( 'Admin Bar Shortcuts', 'aegis-dash' ), __( 'Show the Aegis Positions menu in the frontend admin bar with the brand icon.', 'aegis-dash' ) ),
		);

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape their arguments.
		?>
		<section class="aegis-ui-card aegis-snippets-settings">
			<div class="aegis-ui-card-head">
				<div>
					<h3><?php echo UI::icon( 'admin-settings' ); ?><?php esc_html_e( 'Snippet Settings', 'aegis-dash' ); ?></h3>
					<p><?php esc_html_e( 'Control PHP snippets, frontend previews, and admin bar shortcuts.', 'aegis-dash' ); ?></p>
				</div>
			</div>
			<div class="aegis-ui-fields">
				<?php foreach ( $rows as [ $name, $checked, $title, $desc ] ) : ?>
					<?php echo UI::toggle( $name, $checked, $title, $desc ); ?>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
		// phpcs:enable
	}

	/**
	 * Renders safe mode panel.
	 *
	 * @param array<string, mixed> $settings Snippet settings.
	 */
	private function render_safe_mode_panel( array $settings ): void {
		$forced         = Settings::is_forced_by_constant();
		$regenerate_url = wp_nonce_url( admin_url( 'admin-post.php?action=aegis_regenerate_safe_mode_token' ), 'aegis_regenerate_safe_mode_token' );

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape their arguments.
		?>
		<section class="aegis-ui-card aegis-safe-mode-panel">
			<div class="aegis-ui-card-head">
				<div>
					<h3><?php echo UI::icon( 'shield' ); ?><?php esc_html_e( 'Safe Mode', 'aegis-dash' ); ?></h3>
					<p><?php esc_html_e( 'Turn every snippet and hook pattern off at once. The URL works without logging in.', 'aegis-dash' ); ?></p>
				</div>
			</div>
			<div class="aegis-ui-fields">
				<div class="aegis-ui-setting">
					<div>
						<strong><?php esc_html_e( 'Enable Safe Mode', 'aegis-dash' ); ?></strong>
						<small><?php esc_html_e( 'Temporarily disable all snippet and hook pattern output. Admin screens still work so you can fix the offending snippet first.', 'aegis-dash' ); ?></small>
						<?php if ( $forced ) : ?>
							<small><?php esc_html_e( 'AEGIS_DISABLE_SNIPPETS is defined in wp-config.php, so Safe Mode stays on until you remove that line.', 'aegis-dash' ); ?></small>
						<?php endif; ?>
					</div>
					<label class="aegis-ui-switch">
						<input type="checkbox" name="safe_mode" value="1" aria-label="<?php esc_attr_e( 'Enable Safe Mode', 'aegis-dash' ); ?>" <?php checked( $forced || ! empty( $settings['safe_mode'] ) ); ?> <?php disabled( $forced ); ?> />
						<span></span>
					</label>
				</div>
				<div class="aegis-ui-field">
					<span><?php esc_html_e( 'Safe Mode URL', 'aegis-dash' ); ?></span>
					<small><?php esc_html_e( 'Copy this somewhere you can reach without your site. Anyone with the URL can disable custom code, so treat it like a password.', 'aegis-dash' ); ?></small>
					<div class="aegis-safe-mode-url-row">
						<code id="aegis-safe-mode-url"><?php echo esc_html( Settings::get_safe_mode_url() ); ?></code>
						<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm aegis-safe-mode-url-copy"><?php esc_html_e( 'Copy', 'aegis-dash' ); ?></button>
						<a class="button aegis-ui-btn aegis-ui-btn--sm aegis-safe-mode-url-regenerate" href="<?php echo esc_url( $regenerate_url ); ?>"><?php esc_html_e( 'Regenerate', 'aegis-dash' ); ?></a>
					</div>
				</div>
				<div class="aegis-ui-field">
					<span><?php esc_html_e( 'If you cannot reach the site', 'aegis-dash' ); ?></span>
					<small><?php esc_html_e( 'If you cannot reach the site over HTTP, add this to wp-config.php:', 'aegis-dash' ); ?></small>
					<pre class="aegis-safe-mode-constant"><code><?php echo esc_html( "define( 'AEGIS_DISABLE_SNIPPETS', true );" ); ?></code></pre>
					<small><?php esc_html_e( 'Remove the line to turn Safe Mode off. That cannot be undone from the admin.', 'aegis-dash' ); ?></small>
				</div>
			</div>
		</section>
		<?php
		// phpcs:enable
	}

	/**
	 * Renders list.
	 *
	 * @param array<int, array<string, mixed>> $snippets Snippet list.
	 */
	private function render_list( array $snippets ): void {
		$groups = array();
		$tags   = array();

		foreach ( $snippets as $snippet ) {
			$group = trim( (string) ( $snippet['group'] ?? '' ) );

			if ( $group !== '' && ! in_array( $group, $groups, true ) ) {
				$groups[] = $group;
			}

			foreach ( (array) ( $snippet['tags'] ?? array() ) as $tag ) {
				$tag = trim( (string) $tag );
				if ( $tag !== '' && ! in_array( $tag, $tags, true ) ) {
					$tags[] = $tag;
				}
			}
		}

		sort( $groups );
		sort( $tags );

		$type_counts = array( '' => count( $snippets ) );
		foreach ( array_keys( Locations::types() ) as $type_key ) {
			$type_counts[ $type_key ] = 0;
		}
		foreach ( $snippets as $snippet ) {
			$type_key = Locations::normalize_type( (string) ( $snippet['type'] ?? Locations::TYPE_CONTENT ) );
			if ( isset( $type_counts[ $type_key ] ) ) {
				++$type_counts[ $type_key ];
			}
		}
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI::icon() escapes its argument.
		?>
		<section class="aegis-ui-card aegis-snippets-list" data-view="table">
			<div class="aegis-ui-card-head">
				<div><h3><?php echo UI::icon( 'editor-code' ); ?><?php esc_html_e( 'Your Snippets', 'aegis-dash' ); ?></h3></div>
				<div class="aegis-ui-card-actions">
					<div class="aegis-ui-segmented" role="group" aria-label="<?php esc_attr_e( 'View', 'aegis-dash' ); ?>">
						<button type="button" class="aegis-snippet-view" data-view="grouped" aria-pressed="false"><?php esc_html_e( 'Grouped', 'aegis-dash' ); ?></button>
						<button type="button" class="aegis-snippet-view is-active" data-view="table" aria-pressed="true"><?php esc_html_e( 'Table', 'aegis-dash' ); ?></button>
					</div>
				</div>
			</div>
			<div class="aegis-snippets-filters">
				<div class="aegis-ui-filters aegis-snippets-type-filters" role="group" aria-label="<?php esc_attr_e( 'Filter by Type', 'aegis-dash' ); ?>">
					<button type="button" class="aegis-ui-filter aegis-snippet-type-filter is-active" data-type="" aria-pressed="true">
						<?php esc_html_e( 'All', 'aegis-dash' ); ?>
						<span class="count"><?php echo esc_html( (string) number_format_i18n( (int) $type_counts[''] ) ); ?></span>
					</button>
					<?php foreach ( Locations::types() as $type_key => $type_label ) : ?>
						<button type="button" class="aegis-ui-filter aegis-snippet-type-filter" data-type="<?php echo esc_attr( $type_key ); ?>" aria-pressed="false">
							<?php echo esc_html( $type_label ); ?>
							<span class="count"><?php echo esc_html( (string) number_format_i18n( (int) ( $type_counts[ $type_key ] ?? 0 ) ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
				<div class="aegis-snippets-filters-secondary">
					<div class="aegis-snippets-search">
						<label class="screen-reader-text" for="aegis-snippet-search"><?php esc_html_e( 'Search Snippets', 'aegis-dash' ); ?></label>
						<?php echo UI::icon( 'search' ); ?>
						<input type="search" id="aegis-snippet-search" class="aegis-ui-input" placeholder="<?php esc_attr_e( 'Search Snippets', 'aegis-dash' ); ?>">
					</div>
					<label class="screen-reader-text" for="aegis-snippet-tag-filter"><?php esc_html_e( 'Filter by Tag', 'aegis-dash' ); ?></label>
					<select id="aegis-snippet-tag-filter" class="aegis-ui-input">
						<option value=""><?php esc_html_e( 'All Tags', 'aegis-dash' ); ?></option>
						<?php foreach ( $tags as $tag ) : ?>
							<option value="<?php echo esc_attr( $tag ); ?>"><?php echo esc_html( $tag ); ?></option>
						<?php endforeach; ?>
					</select>
					<label class="screen-reader-text" for="aegis-snippet-sort"><?php esc_html_e( 'Sort Snippets', 'aegis-dash' ); ?></label>
					<select id="aegis-snippet-sort" class="aegis-ui-input">
						<option value="name-asc"><?php esc_html_e( 'Name', 'aegis-dash' ); ?></option>
						<option value="created-desc"><?php esc_html_e( 'Created (Newest)', 'aegis-dash' ); ?></option>
						<option value="created-asc"><?php esc_html_e( 'Created (Oldest)', 'aegis-dash' ); ?></option>
						<option value="updated-desc"><?php esc_html_e( 'Updated (Newest)', 'aegis-dash' ); ?></option>
						<option value="updated-asc"><?php esc_html_e( 'Updated (Oldest)', 'aegis-dash' ); ?></option>
						<option value="priority-asc"><?php esc_html_e( 'Priority (Low First)', 'aegis-dash' ); ?></option>
						<option value="priority-desc"><?php esc_html_e( 'Priority (High First)', 'aegis-dash' ); ?></option>
					</select>
					<label class="aegis-snippets-hide-inactive">
						<span class="aegis-ui-switch">
							<input type="checkbox" id="aegis-snippet-hide-inactive" />
							<span></span>
						</span>
						<?php esc_html_e( 'Hide Inactive', 'aegis-dash' ); ?>
					</label>
				</div>
			</div>
			<div class="aegis-snippets-table-view aegis-snippets-table-scroll">
				<table class="aegis-ui-table aegis-snippets-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Name', 'aegis-dash' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Description', 'aegis-dash' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Type', 'aegis-dash' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Runs At', 'aegis-dash' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Tags', 'aegis-dash' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'aegis-dash' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Last Modified', 'aegis-dash' ); ?></th>
							<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'aegis-dash' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $snippets as $snippet ) : ?>
							<?php $this->render_snippet_table_row( $snippet ); ?>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div class="aegis-snippets-grouped-view" hidden>
				<?php
				$grouped   = array();
				$ungrouped = array();
				foreach ( $snippets as $snippet ) {
					$group = trim( (string) ( $snippet['group'] ?? '' ) );
					if ( $group === '' ) {
						$ungrouped[] = $snippet;
					} else {
						$grouped[ $group ][] = $snippet;
					}
				}
				ksort( $grouped, SORT_NATURAL | SORT_FLAG_CASE );
				if ( $ungrouped !== array() ) {
					$grouped[''] = $ungrouped;
				}
				foreach ( $grouped as $group_name => $group_snippets ) :
					?>
					<div class="aegis-snippets-folder" data-snippet-group="<?php echo esc_attr( (string) $group_name ); ?>">
						<button type="button" class="aegis-snippets-folder-header" aria-expanded="true">
							<?php echo UI::icon( 'category' ); ?>
							<strong><?php echo esc_html( (string) $group_name !== '' ? (string) $group_name : __( 'Ungrouped', 'aegis-dash' ) ); ?></strong>
							<span class="aegis-ui-pill aegis-snippets-folder-count"><?php echo esc_html( (string) count( $group_snippets ) ); ?></span>
							<span class="dashicons dashicons-arrow-down-alt2 aegis-ui-caret" aria-hidden="true"></span>
						</button>
						<div class="aegis-snippets-table-scroll">
							<table class="aegis-ui-table aegis-snippets-table">
								<tbody>
									<?php foreach ( $group_snippets as $snippet ) : ?>
										<?php $this->render_snippet_table_row( $snippet ); ?>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="aegis-ui-muted aegis-snippets-hidden-count" hidden></p>
		</section>
		<?php
		// phpcs:enable
	}

	/**
	 * Renders snippet table row.
	 *
	 * @param array<string, mixed> $snippet Snippet row.
	 */
	private function render_snippet_table_row( array $snippet ): void {
		$id           = (string) ( $snippet['id'] ?? '' );
		$type         = Locations::normalize_type( (string) ( $snippet['type'] ?? 'content' ) );
		$group        = trim( (string) ( $snippet['group'] ?? '' ) );
		$note         = (string) ( $snippet['note'] ?? '' );
		$error        = (string) ( $snippet['last_error'] ?? '' );
		$enabled      = ! empty( $snippet['enabled'] );
		$location_key = (string) ( $snippet['location'] ?? '' );
		$priority     = (int) ( $snippet['priority'] ?? 10 );
		$tag_list     = array_values( array_filter( array_map( 'strval', (array) ( $snippet['tags'] ?? array() ) ) ) );
		$search       = strtolower( implode( ' ', array_filter( array( (string) ( $snippet['title'] ?? '' ), $note, $group, implode( ' ', $tag_list ) ) ) ) );
		$created      = (int) strtotime( (string) ( $snippet['created_at'] ?? '' ) );
		$updated      = (int) strtotime( (string) ( $snippet['updated_at'] ?? $snippet['created_at'] ?? '' ) );
		$paused       = ! $enabled && $error !== '';
		$title        = (string) ( $snippet['title'] ?? '' );
		$runs_at      = $location_key === 'shortcode'
			? Locations::shortcode_markup( $id )
			: $this->get_location_label( $location_key, $type );

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape their arguments.
		?>
		<tr
			class="aegis-snippet-item<?php echo $paused ? ' has-error' : ''; ?>"
			data-snippet-id="<?php echo esc_attr( $id ); ?>"
			data-snippet-type="<?php echo esc_attr( $type ); ?>"
			data-snippet-group="<?php echo esc_attr( $group ); ?>"
			data-snippet-tags="<?php echo esc_attr( implode( ',', $tag_list ) ); ?>"
			data-snippet-enabled="<?php echo $enabled ? '1' : '0'; ?>"
			data-search="<?php echo esc_attr( $search ); ?>"
			data-sort-name="<?php echo esc_attr( strtolower( $title ) ); ?>"
			data-sort-created="<?php echo esc_attr( (string) $created ); ?>"
			data-sort-updated="<?php echo esc_attr( (string) $updated ); ?>"
			data-sort-priority="<?php echo esc_attr( (string) $priority ); ?>"
		>
			<td>
				<strong><?php echo esc_html( $title ); ?></strong>
				<?php if ( $group !== '' ) : ?>
					<span class="aegis-hooks-meta aegis-snippet-group-label"><?php echo UI::icon( 'category' ); ?><?php echo esc_html( $group ); ?></span>
				<?php endif; ?>
			</td>
			<td class="aegis-snippets-note">
				<?php if ( $error !== '' ) : ?>
					<span class="aegis-snippets-error"><?php echo esc_html( $error ); ?></span>
				<?php else : ?>
					<?php echo $note !== '' ? esc_html( $note ) : '—'; ?>
				<?php endif; ?>
			</td>
			<td><?php echo UI::pill( Locations::type_label( $type ), 'info' ); ?></td>
			<td class="aegis-snippets-runs-at">
				<?php echo esc_html( $runs_at ); ?>
				<span class="aegis-hooks-meta">
					<?php
					/* translators: %d: snippet priority */
					echo esc_html( sprintf( __( 'Priority %d', 'aegis-dash' ), $priority ) );
					?>
				</span>
			</td>
			<td>
				<?php foreach ( $tag_list as $tag ) : ?>
					<?php echo UI::pill( $tag ); ?>
				<?php endforeach; ?>
				<?php if ( $tag_list === array() ) : ?>
					—
				<?php endif; ?>
			</td>
			<td class="aegis-snippets-status">
				<?php
				if ( $paused ) {
					echo UI::pill( __( 'Paused', 'aegis-dash' ), 'err' );
				} elseif ( $enabled ) {
					echo UI::pill( __( 'Active', 'aegis-dash' ), 'ok' );
				} else {
					echo UI::pill( __( 'Disabled', 'aegis-dash' ) );
				}
				?>
			</td>
			<td><?php echo esc_html( $this->format_list_date( (string) ( $snippet['updated_at'] ?? $snippet['created_at'] ?? '' ) ) ); ?></td>
			<td>
				<span class="aegis-ui-row-actions">
					<label class="aegis-ui-switch" title="<?php esc_attr_e( 'Enable or Disable Snippet', 'aegis-dash' ); ?>">
						<input type="checkbox" class="aegis-snippet-status-toggle" value="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: snippet title */ __( 'Enable %s', 'aegis-dash' ), $title ) ); ?>" <?php checked( $enabled ); ?> />
						<span></span>
					</label>
					<a class="button aegis-ui-btn aegis-ui-btn--sm" href="<?php echo esc_url( admin_url( 'admin.php?page=aegis-snippets&edit=' . rawurlencode( $id ) ) ); ?>"><?php esc_html_e( 'Edit', 'aegis-dash' ); ?></a>
					<a class="aegis-ui-icon-btn" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=aegis_duplicate_snippet&id=' . rawurlencode( $id ) ), 'aegis_duplicate_snippet' ) ); ?>" title="<?php esc_attr_e( 'Duplicate', 'aegis-dash' ); ?>">
						<?php echo UI::icon( 'admin-page' ); ?>
						<span class="screen-reader-text"><?php esc_html_e( 'Duplicate', 'aegis-dash' ); ?></span>
					</a>
					<a class="aegis-ui-icon-btn" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=aegis_download_snippet&id=' . rawurlencode( $id ) ), 'aegis_download_snippet' ) ); ?>" title="<?php esc_attr_e( 'Download', 'aegis-dash' ); ?>">
						<?php echo UI::icon( 'download' ); ?>
						<span class="screen-reader-text"><?php esc_html_e( 'Download', 'aegis-dash' ); ?></span>
					</a>
					<a class="aegis-ui-icon-btn is-danger aegis-snippet-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=aegis_delete_snippet&id=' . rawurlencode( $id ) ), 'aegis_delete_snippet' ) ); ?>" title="<?php esc_attr_e( 'Delete', 'aegis-dash' ); ?>">
						<?php echo UI::icon( 'trash' ); ?>
						<span class="screen-reader-text"><?php esc_html_e( 'Delete', 'aegis-dash' ); ?></span>
					</a>
				</span>
			</td>
		</tr>
		<?php
		// phpcs:enable
	}

	/**
	 * Gets location label.
	 *
	 * @param string $hook Hook.
	 * @param string $type Type.
	 *
	 * @return string
	 */
	private function get_location_label( string $hook, string $type = '' ): string {
		if ( $hook === '' ) {
			return '—';
		}

		$virtual = Locations::label( $hook, $type );

		if ( $virtual !== $hook ) {
			return $virtual;
		}

		foreach ( LocationRegistry::get_grouped_for_select() as $hooks ) {
			if ( isset( $hooks[ $hook ] ) ) {
				return (string) $hooks[ $hook ];
			}
		}

		return $hook;
	}

	/**
	 * Formats list date.
	 *
	 * @param string $iso Iso.
	 *
	 * @return string
	 */
	private function format_list_date( string $iso ): string {
		if ( $iso === '' ) {
			return '—';
		}

		$time = strtotime( $iso );

		if ( ! $time ) {
			return '—';
		}

		return sprintf(
			/* translators: 1: Date, 2: Time. */
			__( '%1$s at %2$s', 'aegis-dash' ),
			(string) wp_date( __( 'Y/m/d', 'aegis-dash' ), $time ),
			(string) wp_date( __( 'g:i a', 'aegis-dash' ), $time )
		);
	}

	/**
	 * Renders location reference.
	 *
	 * @param array<string, array<string, string>> $locations Grouped locations.
	 */
	private function render_location_reference( array $locations ): void {
		$icons = array(
			'global'         => 'dashicons-admin-site-alt3',
			'template-parts' => 'dashicons-layout',
			'content'        => 'dashicons-text-page',
			'integrations'   => 'dashicons-admin-plugins',
			'admin'          => 'dashicons-admin-tools',
			'login'          => 'dashicons-lock',
			'editor'         => 'dashicons-edit',
		);

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI::icon() escapes its argument.
		?>
		<section class="aegis-ui-card aegis-snippet-locations">
			<div class="aegis-ui-card-head">
				<div>
					<h3><?php echo UI::icon( 'location' ); ?><?php esc_html_e( 'Available Locations', 'aegis-dash' ); ?></h3>
					<p><?php esc_html_e( 'These hooks appear as custom run locations for Content and PHP snippets. Header, shortcode, CSS, and JavaScript locations are always available.', 'aegis-dash' ); ?></p>
				</div>
				<div class="aegis-ui-card-actions">
					<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm aegis-snippet-locations-all" data-checked="1"><?php esc_html_e( 'Enable All', 'aegis-dash' ); ?></button>
					<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm aegis-snippet-locations-all" data-checked="0"><?php esc_html_e( 'Disable All', 'aegis-dash' ); ?></button>
				</div>
			</div>
			<input type="hidden" name="enabled_locations[]" value="" />
			<?php foreach ( $locations as $group => $hooks ) : ?>
				<?php
				if ( empty( $hooks ) ) {
					continue;
				}
				?>
				<details class="aegis-snippet-location-group" data-location-group="<?php echo esc_attr( $group ); ?>">
					<summary>
						<?php echo UI::icon( str_replace( 'dashicons-', '', $icons[ $group ] ?? 'dashicons-admin-generic' ) ); ?>
						<strong><?php echo esc_html( ucfirst( str_replace( '-', ' ', $group ) ) ); ?></strong>
						<span class="aegis-ui-pill"><?php echo esc_html( (string) count( $hooks ) ); ?></span>
						<span class="dashicons dashicons-arrow-down-alt2 aegis-ui-caret" aria-hidden="true"></span>
					</summary>
					<div class="aegis-ui-fields">
						<?php foreach ( $hooks as $hook => $description ) : ?>
							<div class="aegis-ui-setting">
								<div>
									<strong><code><?php echo esc_html( $hook ); ?></code></strong>
									<small><?php echo esc_html( $description ); ?></small>
								</div>
								<label class="aegis-ui-switch" title="<?php esc_attr_e( 'Enable This Location for Snippets', 'aegis-dash' ); ?>">
									<input type="checkbox" name="enabled_locations[]" value="<?php echo esc_attr( $hook ); ?>" aria-label="<?php echo esc_attr( $hook ); ?>" <?php checked( Settings::is_location_enabled( $hook ) ); ?> />
									<span></span>
								</label>
							</div>
						<?php endforeach; ?>
					</div>
				</details>
			<?php endforeach; ?>
		</section>
		<?php
		// phpcs:enable
	}

	/**
	 * Renders editor.
	 *
	 * @param array<string, mixed>|null            $snippet   Snippet being edited.
	 * @param array<string, array<string, string>> $locations Grouped locations.
	 * @param string                               $notice    Message to show above the editor.
	 */
	private function render_editor( ?array $snippet, array $locations, string $notice = '' ): void {
		$is_new      = $snippet === null;
		$snippet_id  = $is_new ? '' : (string) ( $snippet['id'] ?? '' );
		$type        = Locations::normalize_type( (string) ( $snippet['type'] ?? Locations::TYPE_CONTENT ) );
		$content     = $is_new ? Locations::starter( $type ) : Storage::read_snippet_file( $snippet );
		$conditions  = ( is_array( $snippet ) && is_array( $snippet['conditions'] ?? null ) ) ? $snippet['conditions'] : array();
		$tags        = ( is_array( $snippet ) && is_array( $snippet['tags'] ?? null ) ) ? $snippet['tags'] : array();
		$location    = (string) ( $snippet['location'] ?? Locations::default_location( $type ) );
		$has_pro     = defined( 'AEGIS_PRO_VERSION' );
		$cl_settings = class_exists( '\Aegis\Plugin\Conditionals\Settings' )
			? \Aegis\Plugin\Conditionals\Settings::get_settings()
			: array();
		$roles       = array();
		foreach ( wp_roles()->role_names as $slug => $name ) {
			$roles[] = array(
				'value' => $slug,
				'label' => translate_user_role( $name ),
			);
		}
		$groups      = Locations::for_editor( Locations::custom_hooks_for_editor( $locations ) );
		$type_badges = Locations::type_badges();
		$type_descs  = array(
			Locations::TYPE_PHP     => __( 'Runs like code in functions.php.', 'aegis-dash' ),
			Locations::TYPE_CONTENT => __( 'Outputs HTML, text, or shortcodes where you place it.', 'aegis-dash' ),
			Locations::TYPE_CSS     => __( 'Adds styles to the site or the admin.', 'aegis-dash' ),
			Locations::TYPE_JS      => __( 'Adds scripts to the site or the admin.', 'aegis-dash' ),
		);
		$revisions   = ( is_array( $snippet ) && is_array( $snippet['revisions'] ?? null ) ) ? array_values( $snippet['revisions'] ) : array();
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- UI helpers escape their arguments.
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aegis-ui-frame aegis-snippet-editor">
			<input type="hidden" name="action" value="aegis_save_snippet" />
			<input type="hidden" name="snippet_id" value="<?php echo esc_attr( $snippet_id ); ?>" />
			<input type="hidden" id="snippet_conditions" name="snippet_conditions" value="<?php echo esc_attr( wp_json_encode( $conditions ) ); ?>" />
			<input type="hidden" id="snippet_tags" name="snippet_tags" value="<?php echo esc_attr( implode( ',', $tags ) ); ?>" />
			<?php wp_nonce_field( 'aegis_save_snippet' ); ?>
			<h1 class="screen-reader-text"><?php $is_new ? esc_html_e( 'Add Snippet', 'aegis-dash' ) : esc_html_e( 'Edit Snippet', 'aegis-dash' ); ?></h1>

			<div class="aegis-ui-toolbar">
				<a class="aegis-ui-scope aegis-snippet-back" href="<?php echo esc_url( admin_url( 'admin.php?page=aegis-snippets' ) ); ?>">
					<?php echo UI::icon( 'arrow-left-alt2' ); ?>
					<?php esc_html_e( 'Snippets', 'aegis-dash' ); ?>
				</a>
				<fieldset class="aegis-ui-tabs aegis-snippet-type-tabs">
					<legend class="screen-reader-text"><?php esc_html_e( 'Snippet Type', 'aegis-dash' ); ?></legend>
					<?php foreach ( Locations::types() as $type_key => $type_label ) : ?>
						<label class="aegis-ui-tab<?php echo $type === $type_key ? ' is-active' : ''; ?>" title="<?php echo esc_attr( $type_descs[ $type_key ] ?? '' ); ?>">
							<input type="radio" name="snippet_type" value="<?php echo esc_attr( $type_key ); ?>" <?php checked( $type, $type_key ); ?> />
							<?php echo esc_html( $type_label ); ?>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<div class="aegis-ui-toolbar-actions">
					<label class="aegis-snippet-enabled" for="snippet_enabled">
						<span class="aegis-ui-switch">
							<input type="checkbox" id="snippet_enabled" name="snippet_enabled" value="1" <?php checked( $is_new || ! empty( $snippet['enabled'] ) ); ?> />
							<span></span>
						</span>
						<?php esc_html_e( 'Enabled', 'aegis-dash' ); ?>
					</label>
					<a class="button aegis-ui-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=aegis-snippets' ) ); ?>"><?php esc_html_e( 'Cancel', 'aegis-dash' ); ?></a>
					<?php submit_button( $is_new ? __( 'Create Snippet', 'aegis-dash' ) : __( 'Update Snippet', 'aegis-dash' ), 'primary aegis-ui-btn', 'submit', false ); ?>
				</div>
			</div>

			<div class="aegis-ui-canvas">
				<?php
				if ( $notice !== '' ) {
					echo UI::notice( $notice, '', 'ok', 'yes-alt' );
				}
				?>

				<div class="aegis-snippet-title-field">
					<label for="snippet_title" class="screen-reader-text"><?php esc_html_e( 'Title', 'aegis-dash' ); ?></label>
					<input type="text" class="aegis-ui-input" id="snippet_title" name="snippet_title" value="<?php echo esc_attr( (string) ( $snippet['title'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Snippet Title', 'aegis-dash' ); ?>" required />
				</div>

				<div class="aegis-snippet-editor-layout">
					<div class="aegis-snippet-editor-main">
						<div class="aegis-snippet-code-panel">
							<div class="aegis-snippet-code-toolbar">
								<span class="aegis-snippet-code-label">
									<?php esc_html_e( 'Code', 'aegis-dash' ); ?>
									<span class="aegis-snippet-type-badge" id="aegis-snippet-type-badge"><?php echo esc_html( $type_badges[ $type ] ?? $type ); ?></span>
								</span>
								<span class="aegis-snippet-type-desc" id="aegis-snippet-type-desc"><?php echo esc_html( $type_descs[ $type ] ?? '' ); ?></span>
								<span class="aegis-snippet-code-actions">
									<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm" id="aegis-snippet-templates-open" aria-haspopup="dialog"><?php esc_html_e( 'Library', 'aegis-dash' ); ?></button>
									<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm" id="aegis-snippet-fullscreen" aria-pressed="false"><?php esc_html_e( 'Fullscreen', 'aegis-dash' ); ?></button>
									<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm" id="aegis-snippet-format"><?php esc_html_e( 'Format', 'aegis-dash' ); ?></button>
								</span>
							</div>
							<div id="aegis-snippet-type-hint" class="notice notice-info inline aegis-snippet-type-hint" hidden></div>
							<label class="screen-reader-text" for="snippet_content"><?php esc_html_e( 'Code', 'aegis-dash' ); ?></label>
							<textarea id="snippet_content" name="snippet_content" rows="20" class="large-text code" spellcheck="false"><?php echo esc_textarea( $content ); ?></textarea>
						</div>

						<section class="aegis-ui-card aegis-snippet-run">
							<div class="aegis-ui-card-head">
								<div><h3><?php echo UI::icon( 'location' ); ?><?php esc_html_e( 'Where to Run', 'aegis-dash' ); ?></h3></div>
							</div>
							<div class="aegis-ui-card-body">
								<label class="screen-reader-text" for="snippet_location"><?php esc_html_e( 'Select Snippet Run Location', 'aegis-dash' ); ?></label>
								<select id="snippet_location" name="snippet_location" class="aegis-ui-input">
									<?php $this->render_location_options( $groups[ $type ] ?? array(), $location ); ?>
								</select>
								<div id="aegis-snippet-location-cards" class="aegis-snippet-location-cards">
									<?php $this->render_location_cards( $type, $location ); ?>
								</div>
								<div class="aegis-snippet-shortcode-row" <?php echo $location === 'shortcode' ? '' : 'hidden'; ?>>
									<p><?php esc_html_e( 'Use Shortcode to display the return or print content of this snippet:', 'aegis-dash' ); ?></p>
									<div class="aegis-snippet-shortcode-copy">
										<code
											id="aegis-snippet-shortcode-markup"
											data-locked="<?php echo $is_new ? '0' : '1'; ?>"
											data-id="<?php echo esc_attr( $snippet_id ); ?>"
										><?php echo esc_html( Locations::shortcode_markup( $snippet_id !== '' ? $snippet_id : Locations::id_from_title( (string) ( $snippet['title'] ?? '' ) ) ) ); ?></code>
										<button type="button" class="aegis-ui-icon-btn aegis-snippet-shortcode-copy-button" aria-label="<?php esc_attr_e( 'Copy Shortcode', 'aegis-dash' ); ?>">
											<?php echo UI::icon( 'admin-page' ); ?>
										</button>
									</div>
								</div>
							</div>
						</section>

						<section class="aegis-ui-card aegis-snippet-conditions-box">
							<div class="aegis-ui-card-head">
								<div><h3><?php echo UI::icon( 'visibility' ); ?><?php esc_html_e( 'Conditions', 'aegis-dash' ); ?></h3></div>
							</div>
							<div class="aegis-ui-card-body">
								<div id="aegis-smart-conditions-ui"></div>
							</div>
						</section>
					</div>

					<aside class="aegis-ui-card aegis-snippet-editor-sidebar">
						<div class="aegis-ui-card-head">
							<div><h3><?php echo UI::icon( 'admin-generic' ); ?><?php esc_html_e( 'Snippet', 'aegis-dash' ); ?></h3></div>
						</div>
						<div class="aegis-ui-card-body">
							<div class="aegis-ui-field">
								<label for="snippet_group"><span><?php esc_html_e( 'Group', 'aegis-dash' ); ?></span></label>
								<input type="text" class="aegis-ui-input" id="snippet_group" name="snippet_group" list="aegis-snippet-group-suggestions" value="<?php echo esc_attr( (string) ( $snippet['group'] ?? '' ) ); ?>" />
								<datalist id="aegis-snippet-group-suggestions">
									<?php
									$group_names = array();
									foreach ( Storage::get_snippets() as $row ) {
										$group_name = trim( (string) ( $row['group'] ?? '' ) );
										if ( $group_name !== '' && ! in_array( $group_name, $group_names, true ) ) {
											$group_names[] = $group_name;
										}
									}
									sort( $group_names );
									foreach ( $group_names as $group_name ) :
										?>
										<option value="<?php echo esc_attr( $group_name ); ?>"></option>
									<?php endforeach; ?>
								</datalist>
								<small><?php esc_html_e( 'Optional folder-style label for the snippets list.', 'aegis-dash' ); ?></small>
							</div>
							<div class="aegis-ui-field">
								<label for="snippet_priority"><span><?php esc_html_e( 'Priority', 'aegis-dash' ); ?></span></label>
								<input type="number" class="aegis-ui-input aegis-ui-input--sm" id="snippet_priority" name="snippet_priority" value="<?php echo esc_attr( (string) ( $snippet['priority'] ?? 10 ) ); ?>" min="1" max="999" />
								<span class="aegis-snippet-priority-presets" role="group" aria-label="<?php esc_attr_e( 'Priority Presets', 'aegis-dash' ); ?>">
									<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm" data-priority="5"><?php esc_html_e( 'Early', 'aegis-dash' ); ?></button>
									<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm" data-priority="10"><?php esc_html_e( 'Default', 'aegis-dash' ); ?></button>
									<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm" data-priority="50"><?php esc_html_e( 'Late', 'aegis-dash' ); ?></button>
								</span>
								<small><?php esc_html_e( 'Lower numbers run earlier at the same location.', 'aegis-dash' ); ?></small>
							</div>
							<div class="aegis-ui-field">
								<label for="aegis-snippet-tags"><span><?php esc_html_e( 'Tags', 'aegis-dash' ); ?></span></label>
								<div id="aegis-snippet-tags"></div>
							</div>
							<div class="aegis-ui-field">
								<label for="snippet_note"><span><?php esc_html_e( 'Description', 'aegis-dash' ); ?></span></label>
								<textarea id="snippet_note" name="snippet_note" rows="4" maxlength="240" class="aegis-ui-input"><?php echo esc_textarea( (string) ( $snippet['note'] ?? '' ) ); ?></textarea>
								<small class="aegis-snippet-note-count" id="aegis-snippet-note-count" aria-live="polite"></small>
							</div>
						</div>
					</aside>
					<?php if ( ! $is_new ) : ?>
						<aside class="aegis-ui-card aegis-snippet-revisions">
							<div class="aegis-ui-card-head">
								<div><h3><?php echo UI::icon( 'backup' ); ?><?php esc_html_e( 'Revisions', 'aegis-dash' ); ?></h3></div>
							</div>
							<div class="aegis-ui-card-body">
								<?php if ( $revisions === array() ) : ?>
									<p class="aegis-ui-muted"><?php esc_html_e( 'Earlier versions appear here after you save changes.', 'aegis-dash' ); ?></p>
								<?php else : ?>
									<ul class="aegis-snippet-revision-list">
										<?php foreach ( $revisions as $index => $revision ) : ?>
											<li>
												<span><?php echo esc_html( $this->format_list_date( (string) ( is_array( $revision ) ? ( $revision['time'] ?? '' ) : '' ) ) ); ?></span>
												<button type="button" class="button aegis-ui-btn aegis-ui-btn--sm aegis-snippet-revision-restore" data-index="<?php echo esc_attr( (string) $index ); ?>"><?php esc_html_e( 'Restore', 'aegis-dash' ); ?></button>
											</li>
										<?php endforeach; ?>
									</ul>
									<small><?php esc_html_e( 'Restore loads the old code into the editor. Save to keep it.', 'aegis-dash' ); ?></small>
								<?php endif; ?>
							</div>
						</aside>
					<?php endif; ?>
				</div>
			</div>
		</form>
		<?php
		// phpcs:enable
		?>
			<dialog id="aegis-snippet-templates" class="aegis-snippet-templates" aria-labelledby="aegis-snippet-templates-title">
				<div class="aegis-ui-card-head">
					<div>
						<h3 id="aegis-snippet-templates-title"><?php esc_html_e( 'Snippet Library', 'aegis-dash' ); ?></h3>
						<p><?php esc_html_e( 'Ready-made snippets from the Aegis documentation. Pick one to load it into the editor.', 'aegis-dash' ); ?></p>
					</div>
					<button type="button" class="aegis-ui-icon-btn aegis-snippet-templates-close" aria-label="<?php esc_attr_e( 'Close', 'aegis-dash' ); ?>"><?php echo UI::icon( 'no-alt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- UI::icon() escapes the slug. ?></button>
				</div>
				<div class="aegis-ui-card-body">
					<input type="search" id="aegis-snippet-templates-search" class="aegis-ui-input" placeholder="<?php esc_attr_e( 'Search the Library', 'aegis-dash' ); ?>" />
					<div id="aegis-snippet-templates-list" class="aegis-snippet-templates-list"></div>
				</div>
			</dialog>
		<script>
			window.aegisSnippetEditorExtras = {
				typeDescriptions: <?php echo wp_json_encode( $type_descs ); ?>,
				revisions: <?php echo wp_json_encode( array_map( static fn( $r ) => (string) ( is_array( $r ) ? ( $r['content'] ?? '' ) : '' ), $revisions ) ); ?>,
				templates: <?php echo wp_json_encode( $this->snippet_templates() ); ?>,
				i18n: {
					leave: <?php echo wp_json_encode( __( 'You have unsaved changes. Leave this page?', 'aegis-dash' ) ); ?>,
					overwrite: <?php echo wp_json_encode( __( 'Replace the current code with this snippet?', 'aegis-dash' ) ); ?>,
					restore: <?php echo wp_json_encode( __( 'Replace the current code with this earlier version?', 'aegis-dash' ) ); ?>,
					exitFullscreen: <?php echo wp_json_encode( __( 'Exit Fullscreen', 'aegis-dash' ) ); ?>,
					fullscreen: <?php echo wp_json_encode( __( 'Fullscreen', 'aegis-dash' ) ); ?>
				}
			};
			window.aegisCodeEditorConfig = {
				textareaId: 'snippet_content',
				typeInputName: 'snippet_type'
			};
			window.aegisSnippetConditionsConfig = {
				conditions: <?php echo wp_json_encode( $conditions ); ?>,
				tags: <?php echo wp_json_encode( $tags ); ?>,
				hasPro: <?php echo $has_pro ? 'true' : 'false'; ?>,
				settings: <?php echo wp_json_encode( $cl_settings ); ?>,
				roles: <?php echo wp_json_encode( $roles ); ?>,
				postTypes: <?php echo wp_json_encode( array_values( get_post_types( array( 'public' => true ), 'names' ) ) ); ?>,
				wpFusionTags: <?php echo wp_json_encode( class_exists( WPFusion::class ) ? WPFusion::editor_tags() : array() ); ?>,
				wpFusionLists: <?php echo wp_json_encode( class_exists( WPFusion::class ) ? WPFusion::editor_lists() : array() ); ?>
			};
		</script>
		<?php
	}

	/**
	 * Library snippets offered when adding a snippet (from the Aegis code-snippet docs).
	 *
	 * @return array<int, array{group: string, type: string, label: string, desc: string, code: string}>
	 */
	private function snippet_templates(): array {
		return Library::entries();
	}

	/**
	 * Duplicates a snippet (as disabled, so the copy cannot run by surprise).
	 */
	public function handle_duplicate(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'aegis-dash' ) );
		}

		check_admin_referer( 'aegis_duplicate_snippet' );

		$source_id = sanitize_text_field( wp_unslash( (string) ( $_GET['id'] ?? '' ) ) );
		$source    = Storage::get_snippet( $source_id );

		if ( $source === null ) {
			wp_safe_redirect( admin_url( 'admin.php?page=aegis-snippets' ) );
			exit;
		}

		$title = sprintf(
			/* translators: %s: snippet title */
			__( '%s (Copy)', 'aegis-dash' ),
			(string) ( $source['title'] ?? $source_id )
		);
		$id                 = Storage::unique_id_from_title( $title );
		$copy               = $source;
		$copy['id']         = $id;
		$copy['title']      = $title;
		$copy['enabled']    = false;
		$copy['shortcode']  = '';
		$copy['last_error'] = null;
		$copy['revisions']  = array();
		$copy['created_at'] = gmdate( 'c' );
		$copy['updated_at'] = gmdate( 'c' );

		Storage::save_snippet( $copy );
		Storage::write_snippet_file( $id, (string) ( $copy['type'] ?? Locations::TYPE_CONTENT ), Storage::read_snippet_file( $source ) );

		wp_safe_redirect( admin_url( 'admin.php?page=aegis-snippets&edit=' . rawurlencode( $id ) ) );
		exit;
	}

	/**
	 * Renders location options.
	 *
	 * @param array<int, array{label: string, options: array<string, string>}> $groups Location groups.
	 * @param string                                                           $selected Selected.
	 */
	private function render_location_options( array $groups, string $selected ): void {
		foreach ( $groups as $group ) {
			$label   = (string) ( $group['label'] ?? '' );
			$options = is_array( $group['options'] ?? null ) ? $group['options'] : array();

			if ( $options === array() ) {
				continue;
			}

			if ( $label !== '' ) {
				echo '<optgroup label="' . esc_attr( $label ) . '">';
			}

			foreach ( $options as $value => $text ) {
				printf(
					'<option value="%s"%s>%s</option>',
					esc_attr( (string) $value ),
					selected( $selected, (string) $value, false ),
					esc_html( (string) $text )
				);
			}

			if ( $label !== '' ) {
				echo '</optgroup>';
			}
		}
	}

	/**
	 * Renders location cards.
	 *
	 * @param string $type Type.
	 * @param string $selected Selected.
	 *
	 * @return void
	 */
	private function render_location_cards( string $type, string $selected ): void {
		foreach ( Locations::cards_for_type( $type ) as $card ) {
			$classes = 'aegis-snippet-location-card';

			if ( ! empty( $card['wide'] ) ) {
				$classes .= ' is-wide';
			}

			if ( (string) $card['value'] === $selected ) {
				$classes .= ' is-selected';
			}

			printf(
				'<button type="button" class="%s" data-location="%s" aria-pressed="%s"><strong>%s</strong><span>%s</span></button>',
				esc_attr( $classes ),
				esc_attr( (string) $card['value'] ),
				(string) $card['value'] === $selected ? 'true' : 'false',
				esc_html( (string) $card['label'] ),
				esc_html( (string) $card['help'] )
			);
		}
	}
}
