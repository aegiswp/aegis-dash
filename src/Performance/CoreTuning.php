<?php
/**
 * WordPress core tuning: speculative loading, WP-Cron, and content housekeeping.
 *
 * WordPress core has the engines for all of these but no screen for them: speculative loading
 * (mode and eagerness) is set with a filter or, since 7.1, a constant; the page-load WP-Cron trigger
 * only has the DISABLE_WP_CRON constant and no scheduler; revisions, autosave and trash retention
 * are constants in wp-config.php. This class puts a setting on Aegis → Performance for each, with
 * the WordPress defaults when nothing is set, so saving the screen never changes behaviour by itself.
 *
 * @package Aegis\Plugin\Performance
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Performance;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core tuning options and the hooks that apply them.
 */
final class CoreTuning {

	public const OPTION   = 'aegis_core_tuning';
	public const LAST_RUN = 'aegis_cron_last_scheduler_run';

	/**
	 * A server scheduler must have run within this many seconds, or the page-load trigger stays on.
	 */
	private const SCHEDULER_GRACE = 1800;

	/**
	 * Defaults: every value means "leave WordPress as it is".
	 *
	 * @return array<string, string>
	 */
	public static function defaults(): array {
		return array(
			'speculation_mode'      => 'auto',
			'speculation_eagerness' => 'auto',
			'cron_page_loads'       => '1',
			'revisions_limit'       => '',
			'autosave_interval'     => '',
			'trash_days'            => '',
			'woo_admin_off'         => '0',
			'as_retention_days'     => '',
		);
	}

	/**
	 * Saved options merged with defaults.
	 *
	 * @return array<string, string>
	 */
	public static function get(): array {
		$stored = get_option( self::OPTION, array() );

		return array_merge( self::defaults(), is_array( $stored ) ? array_intersect_key( array_map( 'strval', $stored ), self::defaults() ) : array() );
	}

	/**
	 * Sanitize and save posted values. Missing keys keep their saved value.
	 *
	 * @param array<string, mixed> $input Raw values.
	 */
	public static function save( array $input ): void {
		$current = self::get();
		$new     = $current;

		if ( isset( $input['speculation_mode'] ) ) {
			$mode                    = sanitize_key( (string) $input['speculation_mode'] );
			$new['speculation_mode'] = in_array( $mode, array( 'auto', 'prefetch', 'prerender', 'off' ), true ) ? $mode : 'auto';
		}

		if ( isset( $input['speculation_eagerness'] ) ) {
			$eager                        = sanitize_key( (string) $input['speculation_eagerness'] );
			$new['speculation_eagerness'] = in_array( $eager, array( 'auto', 'conservative', 'moderate', 'eager' ), true ) ? $eager : 'auto';
		}

		if ( isset( $input['cron_page_loads'] ) ) {
			$new['cron_page_loads'] = in_array( (string) $input['cron_page_loads'], array( '0', 'off' ), true ) ? '0' : '1';
		}

		$new['revisions_limit']   = self::number( $input, 'revisions_limit', $current['revisions_limit'], 0, 1000 );
		$new['autosave_interval'] = self::number( $input, 'autosave_interval', $current['autosave_interval'], 10, 3600 );
		$new['trash_days']        = self::number( $input, 'trash_days', $current['trash_days'], 1, 3650 );
		$new['as_retention_days'] = self::number( $input, 'as_retention_days', $current['as_retention_days'], 1, 3650 );

		if ( isset( $input['woo_admin_off'] ) ) {
			$new['woo_admin_off'] = in_array( (string) $input['woo_admin_off'], array( '1', 'on', 'true' ), true ) ? '1' : '0';
		}

		update_option( self::OPTION, $new, true );
	}

	/**
	 * A whole number inside a range, or an empty string for "WordPress default".
	 *
	 * @param array<string, mixed> $input    Raw input.
	 * @param string               $key      Key.
	 * @param string               $fallback Value when the key is absent.
	 * @param int                  $min      Smallest allowed number.
	 * @param int                  $max      Largest allowed number.
	 */
	private static function number( array $input, string $key, string $fallback, int $min, int $max ): string {
		if ( ! array_key_exists( $key, $input ) ) {
			return $fallback;
		}

		$raw = trim( (string) $input[ $key ] );

		if ( '' === $raw || ! is_numeric( $raw ) ) {
			return '';
		}

		return (string) max( $min, min( $max, (int) $raw ) );
	}

	/**
	 * Register hooks.
	 */
	public function init(): void {
		$options = self::get();

		add_filter( 'wp_speculation_rules_configuration', array( $this, 'speculation_config' ), 20 );
		add_action( 'init', array( $this, 'record_scheduler_run' ), 1 );

		if ( '0' === $options['cron_page_loads'] && $this->scheduler_seen() ) {
			// Page views no longer start WP-Cron; the server scheduler does, via wp-cron.php or WP-CLI.
			remove_action( 'init', 'wp_cron' );
		}

		if ( '' !== $options['revisions_limit'] ) {
			add_filter( 'wp_revisions_to_keep', array( $this, 'revisions_to_keep' ), 20 );
		}

		if ( '' !== $options['autosave_interval'] ) {
			add_filter( 'block_editor_settings_all', array( $this, 'editor_settings' ), 20 );
			add_action( 'admin_enqueue_scripts', array( $this, 'classic_autosave' ), 20 );
		}

		if ( '1' === $options['woo_admin_off'] ) {
			// WooCommerce Admin (Home, Analytics, Marketing hub) is the heaviest part of the WooCommerce admin.
			add_filter( 'woocommerce_admin_disabled', '__return_true' );
		}

		if ( '' !== $options['as_retention_days'] ) {
			// How long Action Scheduler (used by WooCommerce) keeps finished and cancelled task records.
			add_filter( 'action_scheduler_retention_period', array( $this, 'action_scheduler_retention' ), 20 );
		}

		if ( '' !== $options['trash_days'] && (int) $options['trash_days'] !== ( defined( 'EMPTY_TRASH_DAYS' ) ? (int) EMPTY_TRASH_DAYS : 30 ) ) {
			// Core reads the EMPTY_TRASH_DAYS constant, which is fixed before plugins load, so run the same purge with our number.
			remove_action( 'wp_scheduled_delete', 'wp_scheduled_delete' );
			add_action( 'wp_scheduled_delete', array( $this, 'scheduled_delete' ) );
		}
	}

	/**
	 * Speculative loading mode and eagerness. Core turns it on for logged-out visitors on sites with
	 * pretty permalinks; this only changes how, or turns it off.
	 *
	 * @param array<string, string>|null $config Core configuration, or null when off.
	 * @return array<string, string>|null
	 */
	public function speculation_config( $config ) {
		$options = self::get();

		if ( 'off' === $options['speculation_mode'] ) {
			return null;
		}

		if ( ! is_array( $config ) ) {
			return $config;
		}

		if ( 'auto' !== $options['speculation_mode'] ) {
			$config['mode'] = $options['speculation_mode'];
		}

		if ( 'auto' !== $options['speculation_eagerness'] ) {
			$config['eagerness'] = $options['speculation_eagerness'];
		}

		return $config;
	}

	/**
	 * Revisions kept per post.
	 *
	 * @return int
	 */
	public function revisions_to_keep(): int {
		return (int) self::get()['revisions_limit'];
	}

	/**
	 * Action Scheduler retention period, in seconds.
	 *
	 * @return int
	 */
	public function action_scheduler_retention(): int {
		return (int) self::get()['as_retention_days'] * DAY_IN_SECONDS;
	}

	/**
	 * Block editor autosave interval, in seconds.
	 *
	 * @param array<string, mixed> $settings Editor settings.
	 * @return array<string, mixed>
	 */
	public function editor_settings( $settings ) {
		if ( is_array( $settings ) ) {
			$settings['autosaveInterval'] = (int) self::get()['autosave_interval'];
		}

		return $settings;
	}

	/**
	 * Classic editor autosave interval, in seconds.
	 */
	public function classic_autosave(): void {
		if ( wp_script_is( 'autosave', 'registered' ) ) {
			wp_add_inline_script( 'autosave', 'if ( window.autosaveL10n ) { window.autosaveL10n.autosaveInterval = ' . (int) self::get()['autosave_interval'] . '; }', 'before' );
		}
	}

	/**
	 * Core's trash purge (posts and comments), with the retention set here.
	 */
	public function scheduled_delete(): void {
		global $wpdb;

		$days = (int) self::get()['trash_days'];

		if ( $days < 1 ) {
			return;
		}

		$delete_timestamp = time() - ( DAY_IN_SECONDS * $days );

		$posts = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_trash_meta_time' AND meta_value < %d", $delete_timestamp ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		foreach ( (array) $posts as $post_id ) {
			$post_id = (int) $post_id;

			if ( ! $post_id ) {
				continue;
			}

			$post = get_post( $post_id );

			if ( ! $post || 'trash' !== $post->post_status ) {
				delete_post_meta( $post_id, '_wp_trash_meta_status' );
				delete_post_meta( $post_id, '_wp_trash_meta_time' );
			} else {
				wp_delete_post( $post_id );
			}
		}

		$comments = $wpdb->get_col( $wpdb->prepare( "SELECT comment_id FROM {$wpdb->commentmeta} WHERE meta_key = '_wp_trash_meta_time' AND meta_value < %d", $delete_timestamp ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		foreach ( (array) $comments as $comment_id ) {
			$comment_id = (int) $comment_id;

			if ( ! $comment_id ) {
				continue;
			}

			$comment = get_comment( $comment_id );

			if ( ! $comment || 'trash' !== $comment->comment_approved ) {
				delete_comment_meta( $comment_id, '_wp_trash_meta_time' );
				delete_comment_meta( $comment_id, '_wp_trash_meta_status' );
			} else {
				wp_delete_comment( $comment );
			}
		}
	}

	/**
	 * Note a run that did not come from the page-load trigger: WP-CLI, `php wp-cron.php`, or a request to
	 * wp-cron.php from something other than WordPress itself (curl, wget, a hosting scheduler).
	 */
	public function record_scheduler_run(): void {
		$real = false;

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			$argv = isset( $GLOBALS['argv'] ) && is_array( $GLOBALS['argv'] ) ? implode( ' ', $GLOBALS['argv'] ) : '';
			$real = false !== strpos( $argv, 'cron' );
		} elseif ( defined( 'DOING_CRON' ) && DOING_CRON ) {
			$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$real  = 'cli' === PHP_SAPI || 0 !== strpos( $agent, 'WordPress/' );
		}

		if ( $real && time() - (int) get_option( self::LAST_RUN, 0 ) > 60 ) {
			update_option( self::LAST_RUN, time(), false );
		}
	}

	/**
	 * Whether a server scheduler has run recently enough to stop the page-load trigger safely.
	 */
	public function scheduler_seen(): bool {
		return time() - (int) get_option( self::LAST_RUN, 0 ) < self::SCHEDULER_GRACE;
	}

	/**
	 * Health numbers for the Scheduling card.
	 *
	 * @return array{last_run: int, next_due: int, overdue: int, constant: bool}
	 */
	public static function cron_status(): array {
		$crons    = function_exists( '_get_cron_array' ) ? (array) _get_cron_array() : array();
		$now      = time();
		$next_due = 0;
		$overdue  = 0;

		foreach ( array_keys( $crons ) as $timestamp ) {
			$timestamp = (int) $timestamp;

			if ( 0 === $next_due || $timestamp < $next_due ) {
				$next_due = $timestamp;
			}

			if ( $timestamp < $now - 600 ) {
				$overdue += is_array( $crons[ $timestamp ] ) ? count( $crons[ $timestamp ] ) : 1;
			}
		}

		return array(
			'last_run' => (int) get_option( self::LAST_RUN, 0 ),
			'next_due' => $next_due,
			'overdue'  => $overdue,
			'constant' => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON,
		);
	}
}
