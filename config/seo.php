<?php
/**
 * SEO integration bootstrap.
 *
 * Video schema moved to the Aegis Video add-on.
 *
 * @package Aegis\Plugin\Config
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Config;

use Aegis\Plugin\Seo\Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( new Manager() )->init();
