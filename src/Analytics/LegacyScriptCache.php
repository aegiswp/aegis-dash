<?php
/**
 * Removes the analytics script cache that versions before 1.2.0 could create.
 *
 * @package Aegis\Plugin\Analytics
 * @since   1.2.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Analytics;

use function is_dir;
use function trailingslashit;
use function wp_clear_scheduled_hook;
use function wp_delete_file;
use function wp_upload_dir;
use function WP_Filesystem;

/**
 * Deletes the cached gtag.js and gtm.js files and their refresh event.
 *
 * @since 1.2.0
 */
final class LegacyScriptCache {

	/**
	 * Delete the cache folder in uploads and the daily refresh event.
	 *
	 * @since 1.2.0
	 *
	 * @return void
	 */
	public static function remove(): void {
		wp_clear_scheduled_hook( 'aegis_analytics_refresh_scripts' );

		$dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'aegis-analytics/';

		if ( ! is_dir( $dir ) ) {
			return;
		}

		foreach ( array( 'gtag.js', 'gtm.js', '.htaccess', 'index.php' ) as $file ) {
			wp_delete_file( $dir . $file );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';

		if ( WP_Filesystem() ) {
			global $wp_filesystem;
			$wp_filesystem->rmdir( $dir );
		}
	}
}
