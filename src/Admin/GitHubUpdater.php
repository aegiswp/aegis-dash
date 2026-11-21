<?php
/**
 * GitHub Plugin Updater
 *
 * Offers Aegis plugin updates from the latest GitHub release through WordPress
 * core's native update flow. The plugin declares
 * `Update URI: https://github.com/aegiswp/aegis-dash` in aegis-dash.php, so core skips
 * WordPress.org for it and asks the `update_plugins_github.com` filter instead.
 * Core then compares versions and shows the usual "update now" links, Dashboard →
 * Updates entry, and the auto-update toggle; the update itself installs the
 * release's aegis-dash.zip asset. The "View details" popup reads `plugins_api`, which
 * is answered from the cached release so GitHub never has to load in a frame.
 *
 * @package Aegis
 * @since   1.0.1
 */

declare(strict_types=1);

namespace Aegis\Plugin\Admin;

use stdClass;
use function add_action;
use function add_filter;
use function apply_filters;
use function current_user_can;
use function delete_site_transient;
use function esc_html;
use function esc_html__;
use function get_bloginfo;
use function get_site_transient;
use function is_array;
use function is_object;
use function is_wp_error;
use function json_decode;
use function ltrim;
use function preg_match;
use function set_site_transient;
use function wp_remote_get;
use function wp_remote_retrieve_body;
use function wp_remote_retrieve_response_code;
use function wpautop;
use const Aegis\Plugin\VERSION;

/**
 * Supplies update data for the Aegis plugin from GitHub releases.
 */
class GitHubUpdater {

	/**
	 * Plugin file (relative to the plugins directory) handled by this updater.
	 *
	 * @var string
	 */
	public const PLUGIN_FILE = 'aegis-dash/aegis-dash.php';

	/**
	 * Plugin slug used by core's "View details" popup.
	 *
	 * @var string
	 */
	public const PLUGIN_SLUG = 'aegis-dash';

	/**
	 * GitHub repository in owner/name form.
	 *
	 * @var string
	 */
	public const REPOSITORY = 'aegiswp/aegis-dash';

	/**
	 * Release asset installed on update. Its top-level folder must be "aegis-dash/".
	 *
	 * @var string
	 */
	public const ASSET_NAME = 'aegis-dash.zip';

	/**
	 * Site transient caching the latest release.
	 *
	 * @var string
	 */
	public const CACHE_KEY = 'aegis_github_plugin_release';

	/**
	 * Seconds to cache a successful lookup.
	 *
	 * @var int
	 */
	public const CACHE_TTL = 6 * HOUR_IN_SECONDS;

	/**
	 * Seconds to cache a failed lookup, so GitHub's unauthenticated rate limit is respected.
	 *
	 * @var int
	 */
	public const ERROR_TTL = 30 * MINUTE_IN_SECONDS;

	/**
	 * Register update hooks.
	 *
	 * Runs on every request (not only admin): core also checks for updates from cron.
	 *
	 * @return void
	 */
	public function init(): void {
		add_filter( 'update_plugins_github.com', array( $this, 'filter_update' ), 10, 3 );
		add_filter( 'plugins_api', array( $this, 'filter_plugin_info' ), 10, 3 );
		add_action( 'upgrader_process_complete', array( $this, 'flush_cache' ) );
	}

	/**
	 * Provide update data for core's Update URI flow.
	 *
	 * @param array<string, mixed>|false $update      Update data from earlier callbacks, or false.
	 * @param array<string, mixed>       $plugin_data Plugin headers.
	 * @param string                     $plugin_file Plugin file relative to the plugins directory.
	 *
	 * @return array<string, mixed>|false
	 */
	public function filter_update( $update, array $plugin_data, string $plugin_file ) {
		if ( self::PLUGIN_FILE !== $plugin_file ) {
			return $update;
		}

		$release = $this->get_release();

		if ( null === $release ) {
			return $update;
		}

		return array(
			'slug'    => self::PLUGIN_SLUG,
			'version' => $release['version'],
			'url'     => $release['url'],
			'package' => $release['package'],
		);
	}

	/**
	 * Answer core's "View details" popup for the plugin from the cached release.
	 *
	 * @param false|object|array<string, mixed> $result Result from earlier callbacks, or false.
	 * @param string                            $action API action requested.
	 * @param object                            $args   Request arguments.
	 *
	 * @return false|object|array<string, mixed>
	 */
	public function filter_plugin_info( $result, string $action, $args ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || self::PLUGIN_SLUG !== ( $args->slug ?? '' ) ) {
			return $result;
		}

		$release = $this->get_release();
		$info    = new stdClass();

		$info->name     = 'Aegis';
		$info->slug     = self::PLUGIN_SLUG;
		$info->author   = '<a href="https://www.atmostfear-entertainment.com/">Atmostfear Entertainment</a>';
		$info->homepage = 'https://github.com/' . self::REPOSITORY;

		// Answer even without a release, so core never shows an unrelated WordPress.org plugin named "aegis-dash".
		if ( null === $release ) {
			$info->version  = VERSION;
			$info->sections = array(
				'changelog' => '<p>' . esc_html__( 'Release notes are not available right now.', 'aegis-dash' ) . '</p>',
			);

			return $info;
		}

		$notes = '' !== $release['notes'] ? wpautop( esc_html( $release['notes'] ) ) : '<p>' . esc_html( $release['name'] ) . '</p>';

		$info->version       = $release['version'];
		$info->download_link = $release['package'];
		$info->last_updated  = $release['published'];
		$info->sections      = array( 'changelog' => $notes );

		if ( '' !== $release['url'] ) {
			$info->homepage = $release['url'];
		}

		return $info;
	}

	/**
	 * Latest published release, cached.
	 *
	 * "Check again" on Dashboard → Updates (force-check) bypasses the cache.
	 *
	 * @return array{version: string, package: string, url: string, name: string, notes: string, published: string}|null
	 */
	public function get_release(): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only cache bypass, mirrors core's force-check.
		$force  = ! empty( $_GET['force-check'] ) && current_user_can( 'update_plugins' );
		$cached = $force ? false : get_site_transient( self::CACHE_KEY );

		if ( is_array( $cached ) ) {
			return empty( $cached['version'] ) ? null : $cached;
		}

		$release = $this->fetch_release();

		set_site_transient( self::CACHE_KEY, $release ?? array( 'error' => true ), null === $release ? self::ERROR_TTL : self::CACHE_TTL );

		return $release;
	}

	/**
	 * Query GitHub for the latest non-draft, non-prerelease release with the plugin asset.
	 *
	 * @return array{version: string, package: string, url: string, name: string, notes: string, published: string}|null
	 */
	private function fetch_release(): ?array {
		/**
		 * Filters the GitHub repository the plugin updates from.
		 *
		 * @since 1.0.1
		 *
		 * @param string $repository Repository in owner/name form.
		 */
		$repository = (string) apply_filters( 'aegis_plugin_update_repository', self::REPOSITORY );

		$response = wp_remote_get(
			'https://api.github.com/repos/' . $repository . '/releases/latest',
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'Aegis-Plugin-Updater; ' . get_bloginfo( 'url' ),
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $data ) || ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
			return null;
		}

		$version = ltrim( (string) ( $data['tag_name'] ?? '' ), 'vV' );

		if ( ! preg_match( '/^\d+\.\d+(\.\d+)?([.-][0-9A-Za-z.-]+)?$/', $version ) ) {
			return null;
		}

		$package = '';

		foreach ( (array) ( $data['assets'] ?? array() ) as $asset ) {
			if ( is_array( $asset ) && self::ASSET_NAME === ( $asset['name'] ?? '' ) ) {
				$package = (string) ( $asset['browser_download_url'] ?? '' );
				break;
			}
		}

		// Without the packaged asset there is nothing safe to install (source zipballs use another folder name).
		if ( '' === $package ) {
			return null;
		}

		return array(
			'version'   => $version,
			'package'   => $package,
			'url'       => (string) ( $data['html_url'] ?? '' ),
			'name'      => (string) ( $data['name'] ?? $data['tag_name'] ?? '' ),
			'notes'     => (string) ( $data['body'] ?? '' ),
			'published' => (string) ( $data['published_at'] ?? '' ),
		);
	}

	/**
	 * Drop the cached release after any update, so the next check sees fresh data.
	 *
	 * @return void
	 */
	public function flush_cache(): void {
		delete_site_transient( self::CACHE_KEY );
	}
}
