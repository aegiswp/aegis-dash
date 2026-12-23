<?php
/**
 * One-time data migrations for Aegis admin settings.
 *
 * @package Aegis\Plugin\Settings
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Settings;

use Aegis\Plugin\Analytics\Settings as AnalyticsSettings;
use Aegis\Plugin\Blocks\Settings as BlocksSettings;
use Aegis\Plugin\General\Settings as GeneralSettings;
use Aegis\Plugin\Integrations\Settings as IntegrationsSettings;
use function array_key_exists;
use function array_keys;
use function array_fill;
use function count;
use function delete_option;
use function get_option;
use function implode;
use function is_array;
use function is_string;
use function preg_match_all;
use function update_option;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings migration runner.
 */
final class Migration {

	/**
	 * Block keys that defaulted to on before opt-in defaults.
	 *
	 * @var array<int, string>
	 */
	private const LEGACY_ENABLED_BLOCKS = array(
		'modal',
		'modal_click',
		'modal_icon',
		'modal_text',
		'modal_image',
		'modal_offcanvas',
		'modal_fullscreen',
		'modal_animations',
		'slider',
		'slider_slide',
		'slider_fade',
		'slider_navigation',
		'slider_pagination',
		'slider_loop',
		'slider_keyboard',
		'slider_responsive',
		'embed_facades',
		'toggle',
		'toggle_pill',
		'toggle_switch',
		'toggle_buttons',
		'toggle_position',
		'toggle_labels',
		'query_loop',
		'query_loop_post_types',
		'query_loop_taxonomy',
		'query_loop_include_exclude',
		'query_loop_meta_query',
		'query_loop_order_meta',
		'query_loop_responsive_columns',
		'query_loop_gap_controls',
		'query_loop_featured_first',
		'query_loop_equal_height',
		'query_loop_no_results',
		'query_loop_extended_order',
		'related_posts',
		'related_posts_taxonomy_source',
		'related_posts_orderby',
		'related_posts_fallback',
		'related_posts_style_variants',
		'related_posts_excerpt_length',
		'related_posts_image_ratio',
		'video_custom_player',
		'video_theater_mode',
		'video_keyboard_shortcuts',
		'video_schema_markup',
		'video_ambient_light',
		'video_thumbnail_preview',
		'video_touch_gestures',
		'video_playlists',
		'video_sitemap',
		'accordion',
		'accordion_open_first',
		'accordion_open_all',
		'accordion_icon',
		'accordion_border',
		'accordion_faq_schema',
		'accordion_single_open',
		'counter',
		'counter_prefix',
		'counter_suffix',
		'counter_delay',
		'counter_duration',
		'counter_intersection',
		'countdown',
		'countdown_segments',
		'countdown_labels',
		'countdown_separator',
		'countdown_layout',
		'countdown_expiry_message',
		'countdown_timezone',
		'countdown_schema',
		'countdown_evergreen',
		'countdown_animation',
		'countdown_auto_restart',
		'countdown_expiry_actions',
		'countdown_urgency',
		'icon',
		'icon_gradient',
		'icon_animation',
		'icon_custom_svg',
		'icon_gallery',
		'icon_responsive',
		'icon_rest_api',
		'image_lightbox',
		'image_lightbox_gallery_nav',
		'image_lightbox_zoom',
		'image_lightbox_thumbnails',
		'image_lightbox_swipe',
		'marquee',
		'marquee_pause_hover',
		'marquee_direction',
		'marquee_speed',
		'marquee_repeat',
		'newsletter',
		'newsletter_email_validation',
		'newsletter_success_message',
		'newsletter_placeholder',
		'svg',
		'svg_markup',
		'svg_mask',
		'svg_onclick',
		'svg_inline',
		'svg_inline_file',
		'map',
		'map_markers',
		'map_styles',
		'map_controls',
		'map_osm_fallback',
		'map_schema',
	);

	/**
	 * Integration keys that defaulted to on before opt-in defaults.
	 *
	 * @var array<int, string>
	 */
	private const LEGACY_ENABLED_INTEGRATIONS = array(
		'rank_math',
		'woocommerce',
	);

	/**
	 * One-time steps that record themselves in the single `aegis_migrations` option.
	 *
	 * Keeping every marker in one autoloaded option means a page load reads them from the
	 * options cache instead of running one query per marker.
	 *
	 * @var array<int, string>
	 */
	public const MARKERS = array(
		'aegis_opt_in_defaults_v3',
		'aegis_theme_blocks_v2',
		'aegis_pro_toggles_reset_v1',
		'aegis_map_pro_toggles_v1',
		'aegis_marquee_pro_toggles_v1',
		'aegis_modal_pro_toggles_v1',
		'aegis_image_compare_toggles_v1',
		'aegis_emoji_perf_migrated_v1',
		'aegis_perf_heartbeat_key_v1',
		'aegis_bunnycdn_migrated_v1',
		'aegis_bunnycdn_token_key_v2',
		'aegis_inactive_integrations_cleared_v1',
		'aegis_matomo_privacy_mode_v1',
		'aegis_google_maps_migrated_v1',
		'aegis_snippet_php_guard_v1',
		'aegis_secrets_encrypted_v1',
	);

	/**
	 * Marker state for this request.
	 *
	 * @var array<string, bool>|null
	 */
	private static ?array $state = null;

	/**
	 * Whether a one-time step has run.
	 *
	 * @param string $marker Marker name.
	 */
	public static function is_done( string $marker ): bool {
		return ! empty( self::state()[ $marker ] );
	}

	/**
	 * Record that a one-time step has run.
	 *
	 * @param string $marker Marker name.
	 */
	public static function mark_done( string $marker ): void {
		$state            = self::state();
		$state[ $marker ] = true;
		self::$state      = $state;
		update_option( 'aegis_migrations', $state, true );
	}

	/**
	 * Read the marker state, folding in markers older versions saved as separate options.
	 *
	 * @return array<string, bool>
	 */
	private static function state(): array {
		if ( null !== self::$state ) {
			return self::$state;
		}

		$stored = get_option( 'aegis_migrations', false );

		if ( is_array( $stored ) ) {
			self::$state = $stored;

			return self::$state;
		}

		global $wpdb;

		$placeholders = implode( ', ', array_fill( 0, count( self::MARKERS ), '%s' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- One-time fold of the old per-marker options.
		$found = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name IN ( $placeholders )", self::MARKERS ) );
		$state = array();

		foreach ( is_array( $found ) ? $found : array() as $name ) {
			$state[ (string) $name ] = true;
			delete_option( (string) $name );
		}

		update_option( 'aegis_migrations', $state, true );
		self::$state = $state;

		return self::$state;
	}

	/**
	 * Whether every known one-time step has already run.
	 */
	private static function all_done(): bool {
		foreach ( self::MARKERS as $marker ) {
			if ( ! self::is_done( $marker ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Runs.
	 *
	 * @return void
	 */
	public function run(): void {
		if ( self::all_done() ) {
			return;
		}

		$this->migrate_opt_in_defaults_v3();
		$this->migrate_theme_blocks_v1();
		$this->reset_pro_toggles_v1();
		$this->guard_php_snippets_v1();
		$this->encrypt_secrets_v1();
		$this->migrate_map_pro_toggles_v1();
		$this->migrate_marquee_pro_toggles_v1();
		$this->migrate_modal_pro_toggles_v1();
		$this->migrate_image_compare_toggles_v1();
		$this->migrate_legacy_emoji_option();
		$this->migrate_heartbeat_key_v1();
		IntegrationsSettings::migrate_legacy_bunnycdn_option();
		IntegrationsSettings::persist_inactive_plugin_toggles();
		$this->migrate_matomo_privacy_mode_v1();
	}

	/**
	 * Keep previously implicit-on features enabled on existing sites.
	 *
	 * Fresh installs have no Aegis options, so they keep all-off defaults.
	 */
	private function migrate_opt_in_defaults_v3(): void {
		if ( self::is_done( 'aegis_opt_in_defaults_v3' ) ) {
			return;
		}

		if ( $this->site_has_existing_aegis_data() ) {
			$this->snapshot_legacy_enabled( BlocksSettings::OPTION, self::LEGACY_ENABLED_BLOCKS );
			$this->snapshot_legacy_enabled( IntegrationsSettings::OPTION, self::LEGACY_ENABLED_INTEGRATIONS );
		}

		self::mark_done( 'aegis_opt_in_defaults_v3' );
	}

	/**
	 * Block names (without the `aegis/` prefix) mapped to their parent settings key.
	 *
	 * @var array<string, string>
	 */
	private const THEME_BLOCK_NAMES = array(
		'countdown'      => 'countdown',
		'related-posts'  => 'related_posts',
		'slide'          => 'slider',
		'slider'         => 'slider',
		'toggle'         => 'toggle',
		'toggle-content' => 'toggle',
	);

	/**
	 * Free settings keys turned on together with a block that saved content already uses.
	 *
	 * These blocks used to be registered by the theme, which switched every block and
	 * free extra on when this plugin was missing. Pro-flagged extras stay as they are.
	 *
	 * @var array<string, array<int, string>>
	 */
	private const THEME_BLOCK_KEYS = array(
		'countdown'     => array(
			'countdown',
			'countdown_segments',
			'countdown_labels',
			'countdown_separator',
			'countdown_layout',
			'countdown_expiry_message',
			'countdown_timezone',
			'countdown_schema',
		),
		'slider'        => array(
			'slider',
			'slider_slide',
			'slider_fade',
			'slider_navigation',
			'slider_pagination',
			'slider_loop',
			'slider_keyboard',
			'slider_responsive',
		),
		'toggle'        => array(
			'toggle',
			'toggle_pill',
			'toggle_switch',
			'toggle_buttons',
			'toggle_position',
			'toggle_labels',
		),
		'related_posts' => array(
			'related_posts',
			'related_posts_taxonomy_source',
			'related_posts_orderby',
			'related_posts_fallback',
			'related_posts_style_variants',
			'related_posts_excerpt_length',
			'related_posts_image_ratio',
		),
	);

	/**
	 * Keep blocks that saved content already uses working after they moved from the theme.
	 *
	 * With this plugin missing, the theme registered every block. With the plugin active,
	 * blocks follow the opt-in settings, so a site that installs or updates the plugin
	 * would lose them. This turns on, for each block found in saved content, its free
	 * settings. Earlier plugin versions saved these keys as "off" by default even though they
	 * had no effect on the theme's blocks, so an "off" value is not a choice to keep. Blocks
	 * that no content uses are left alone. Runs once per site.
	 */
	private function migrate_theme_blocks_v1(): void {
		if ( self::is_done( 'aegis_theme_blocks_v2' ) ) {
			return;
		}

		$parents = $this->theme_block_parents_in_content();

		if ( array() !== $parents ) {
			$saved = get_option( BlocksSettings::OPTION, array() );
			$saved = is_array( $saved ) ? $saved : array();
			$next  = $saved;

			foreach ( $parents as $parent ) {
				foreach ( self::THEME_BLOCK_KEYS[ $parent ] as $key ) {
					$next[ $key ] = true;
				}
			}

			if ( $next !== $saved ) {
				if ( array() !== $saved ) {
					update_option( 'aegis_blocks_premigration', $saved, false );
				}

				update_option( BlocksSettings::OPTION, $next );
				Repository::flush_cache();
			}
		}

		self::mark_done( 'aegis_theme_blocks_v2' );
	}

	/**
	 * Turn off stored Pro toggles on sites without Aegis Pro.
	 *
	 * Older versions could save Pro toggles as on while the controls were locked. They start
	 * off now, and the admin turns them on once Aegis Pro is active. Sites that already run
	 * Pro keep their choices. Runs once per site.
	 */
	private function reset_pro_toggles_v1(): void {
		if ( self::is_done( 'aegis_pro_toggles_reset_v1' ) ) {
			return;
		}

		if ( ! defined( 'AEGIS_PRO_VERSION' ) ) {
			$saved = get_option( BlocksSettings::OPTION, array() );
			$saved = is_array( $saved ) ? $saved : array();
			$next  = $saved;

			foreach ( BlocksSettings::PRO_KEYS as $key ) {
				if ( ! empty( $next[ $key ] ) ) {
					$next[ $key ] = false;
				}
			}

			if ( $next !== $saved ) {
				if ( false === get_option( 'aegis_blocks_premigration' ) && array() !== $saved ) {
					update_option( 'aegis_blocks_premigration', $saved, false );
				}

				update_option( BlocksSettings::OPTION, $next );
				Repository::flush_cache();
			}
		}

		self::mark_done( 'aegis_pro_toggles_reset_v1' );
	}

	/**
	 * Add the exit guard to PHP snippet files saved before it existed. Runs once per site.
	 */
	private function guard_php_snippets_v1(): void {
		if ( self::is_done( 'aegis_snippet_php_guard_v1' ) ) {
			return;
		}

		\Aegis\Plugin\Snippets\Storage::guard_existing_php_files();

		self::mark_done( 'aegis_snippet_php_guard_v1' );
	}

	/**
	 * Encrypt API keys and secrets that earlier versions saved in plain text. Runs once per site.
	 */
	private function encrypt_secrets_v1(): void {
		if ( self::is_done( 'aegis_secrets_encrypted_v1' ) ) {
			return;
		}

		\Aegis\Plugin\Integrations\Settings::encrypt_stored_secrets();
		\Aegis\Plugin\Map\Settings::encrypt_stored_secrets();

		self::mark_done( 'aegis_secrets_encrypted_v1' );
	}

	/**
	 * Parent settings keys of the moved blocks that appear in saved content.
	 *
	 * Looks at posts, pages, templates, template parts and reusable blocks. The query is
	 * bounded, so very large sites check a sample (each block is still likely to show up).
	 *
	 * @return array<int, string>
	 */
	private function theme_block_parents_in_content(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time migration read.
		$rows = $wpdb->get_col(
			"SELECT post_content FROM {$wpdb->posts} WHERE post_content LIKE '%wp:aegis/%' AND post_status NOT IN ('trash', 'auto-draft') LIMIT 500"
		);

		$parents = array();

		foreach ( is_array( $rows ) ? $rows : array() as $content ) {
			if ( ! is_string( $content ) || ! preg_match_all( '#wp:aegis/([a-z-]+)#', $content, $matches ) ) {
				continue;
			}

			foreach ( $matches[1] as $name ) {
				if ( isset( self::THEME_BLOCK_NAMES[ $name ] ) ) {
					$parents[ self::THEME_BLOCK_NAMES[ $name ] ] = true;
				}
			}
		}

		return array_keys( $parents );
	}

	/**
	 * Enable Pro Map extras that previously ran without admin toggles.
	 */
	private function migrate_map_pro_toggles_v1(): void {
		if ( self::is_done( 'aegis_map_pro_toggles_v1' ) ) {
			return;
		}

		if ( defined( 'AEGIS_PRO_VERSION' ) && $this->site_has_existing_aegis_data() ) {
			$this->snapshot_legacy_enabled(
				BlocksSettings::OPTION,
				array(
					'map_directions',
					'map_store_locator',
					'map_geolocation',
					'map_heatmap',
					'map_drawing',
					'map_kml_geojson',
					'map_dynamic_markers',
					'map_custom_styles',
					'map_custom_icons',
					'map_clustering',
				)
			);
		}

		self::mark_done( 'aegis_map_pro_toggles_v1' );
	}

	/**
	 * Enable Pro Marquee extras that previously ran without admin toggles.
	 */
	private function migrate_marquee_pro_toggles_v1(): void {
		if ( self::is_done( 'aegis_marquee_pro_toggles_v1' ) ) {
			return;
		}

		if ( defined( 'AEGIS_PRO_VERSION' ) && $this->site_has_existing_aegis_data() ) {
			$this->snapshot_legacy_enabled(
				BlocksSettings::OPTION,
				array(
					'marquee_responsive_speed',
				)
			);
		}

		self::mark_done( 'aegis_marquee_pro_toggles_v1' );
	}

	/**
	 * Enable Pro Modal extras that previously ran without admin toggles.
	 */
	private function migrate_modal_pro_toggles_v1(): void {
		if ( self::is_done( 'aegis_modal_pro_toggles_v1' ) ) {
			return;
		}

		if ( defined( 'AEGIS_PRO_VERSION' ) && $this->site_has_existing_aegis_data() ) {
			$this->snapshot_legacy_enabled(
				BlocksSettings::OPTION,
				array(
					'modal_exit_intent',
					'modal_scroll_depth',
					'modal_time_delay',
					'modal_auto_close',
					'modal_show_once',
					'modal_device_visibility',
				)
			);
		}

		self::mark_done( 'aegis_modal_pro_toggles_v1' );
	}

	/**
	 * Enable Compare extras that previously had no admin toggles.
	 *
	 * The block always registered when Pro was active. Keep extras on for
	 * existing sites so the inserter and inspector controls stay available.
	 */
	private function migrate_image_compare_toggles_v1(): void {
		if ( self::is_done( 'aegis_image_compare_toggles_v1' ) ) {
			return;
		}

		if ( defined( 'AEGIS_PRO_VERSION' ) && $this->site_has_existing_aegis_data() ) {
			$this->snapshot_legacy_enabled(
				BlocksSettings::OPTION,
				array(
					'image_compare_orientation',
					'image_compare_labels',
					'image_compare_starting_point',
					'image_compare_hover_start',
					'image_compare_handle',
				)
			);
			BlocksSettings::flush_cache();
		}

		self::mark_done( 'aegis_image_compare_toggles_v1' );
	}

	/**
	 * Sites has existing aegis data.
	 *
	 * @return bool
	 */
	private function site_has_existing_aegis_data(): bool {
		$markers = array(
			'aegis_blocks_defaults_v2',
			'aegis_integrations_defaults_v2',
			BlocksSettings::OPTION,
			IntegrationsSettings::OPTION,
			GeneralSettings::OPTION,
			'aegis_conditional_logic',
			'aegis_conditional_permissions',
			'aegis_analytics',
			'aegis_snippets_settings',
		);

		foreach ( $markers as $option ) {
			if ( false !== get_option( $option, false ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Snapshots legacy enabled.
	 *
	 * @param string             $option Option.
	 * @param array<int, string> $legacy_on_keys Keys that were on in the legacy settings.
	 */
	private function snapshot_legacy_enabled( string $option, array $legacy_on_keys ): void {
		$saved   = get_option( $option );
		$saved   = is_array( $saved ) ? $saved : array();
		$updated = false;

		foreach ( $legacy_on_keys as $key ) {
			if ( ! array_key_exists( $key, $saved ) ) {
				$saved[ $key ] = true;
				$updated       = true;
			}
		}

		if ( $updated ) {
			update_option( $option, $saved );
		}
	}

	/**
	 * Copy Pro Fieldify emoji removal into aegis_blocks.
	 *
	 * Legacy Pro treated an unset Fieldify key as on for existing sites.
	 * Fresh installs leave the key unset so Blocks\Settings defaults (off) apply.
	 */
	private function migrate_legacy_emoji_option(): void {
		if ( self::is_done( 'aegis_emoji_perf_migrated_v1' ) ) {
			return;
		}

		$blocks = get_option( BlocksSettings::OPTION, array() );
		$blocks = is_array( $blocks ) ? $blocks : array();

		if ( ! array_key_exists( 'perf_remove_emoji', $blocks ) ) {
			$aegis = get_option( 'aegis', array() );
			$aegis = is_array( $aegis ) ? $aegis : array();

			if ( array_key_exists( 'removeEmojiScripts', $aegis ) ) {
				$blocks['perf_remove_emoji'] = (bool) $aegis['removeEmojiScripts'];
				update_option( BlocksSettings::OPTION, $blocks );
			} elseif ( defined( 'AEGIS_PRO_VERSION' ) && $this->site_has_existing_aegis_data() ) {
				$blocks['perf_remove_emoji'] = true;
				update_option( BlocksSettings::OPTION, $blocks );
			}
		}

		self::mark_done( 'aegis_emoji_perf_migrated_v1' );
	}

	/**
	 * Rename perf_reduce_heartbeat to perf_disable_frontend_heartbeat.
	 */
	private function migrate_heartbeat_key_v1(): void {
		if ( self::is_done( 'aegis_perf_heartbeat_key_v1' ) ) {
			return;
		}

		$blocks = get_option( BlocksSettings::OPTION, array() );
		$blocks = is_array( $blocks ) ? $blocks : array();

		if ( array_key_exists( 'perf_reduce_heartbeat', $blocks ) ) {
			if ( ! array_key_exists( 'perf_disable_frontend_heartbeat', $blocks ) ) {
				$blocks['perf_disable_frontend_heartbeat'] = (bool) $blocks['perf_reduce_heartbeat'];
			}

			unset( $blocks['perf_reduce_heartbeat'] );
			update_option( BlocksSettings::OPTION, $blocks );
			BlocksSettings::flush_cache();
		}

		self::mark_done( 'aegis_perf_heartbeat_key_v1' );
	}

	/**
	 * Rename Matomo Anonymize IP setting to Privacy Mode.
	 */
	private function migrate_matomo_privacy_mode_v1(): void {
		if ( self::is_done( 'aegis_matomo_privacy_mode_v1' ) ) {
			return;
		}

		$stored = get_option( AnalyticsSettings::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		if ( array_key_exists( 'matomo_anonymize_ip', $stored ) ) {
			if ( ! array_key_exists( 'matomo_privacy_mode', $stored ) ) {
				$stored['matomo_privacy_mode'] = ! empty( $stored['matomo_anonymize_ip'] );
			}
			unset( $stored['matomo_anonymize_ip'] );
			update_option( AnalyticsSettings::OPTION, $stored, false );
		}

		self::mark_done( 'aegis_matomo_privacy_mode_v1' );
	}
}
