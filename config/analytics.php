<?php
/**
 * Analytics feature bootstrap.
 *
 * @package Aegis\Plugin
 * @since   1.0.0
 */

declare( strict_types=1 );

use Aegis\Plugin\Analytics\IntegrationsPanel;
use Aegis\Plugin\Analytics\Tracker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$aegis_tracker = new Tracker();
$aegis_tracker->init();

$aegis_integrations = new IntegrationsPanel();
$aegis_integrations->init();
