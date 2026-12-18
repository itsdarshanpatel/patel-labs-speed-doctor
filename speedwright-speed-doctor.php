<?php
/**
 * Plugin Name:       Speedwright Speed Doctor
 * Plugin URI:        https://itsdarshanpatel.com/portfolio/
 * Description:       Free, read-only speed and health check for WordPress: PHP, caching, database bloat, images, plugins, cron and front end assets, with a score and clear fixes.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Darshan Patel
 * Author URI:        https://itsdarshanpatel.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       speedwright-speed-doctor
 *
 * @package Speedwright_Speed_Doctor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DPSSD_VERSION', '1.0.0' );
define( 'DPSSD_FILE', __FILE__ );

require_once __DIR__ . '/includes/framework.php';
require_once __DIR__ . '/includes/checks.php';
