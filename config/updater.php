<?php
/**
 * GitHub release updater bootstrap.
 *
 * @package Aegis\Plugin
 * @since   1.0.1
 */

declare( strict_types=1 );

use Aegis\Plugin\Admin\GitHubUpdater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( new GitHubUpdater() )->init();
