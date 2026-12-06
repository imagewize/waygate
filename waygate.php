<?php
/**
 * Plugin Name: Waygate
 * Plugin URI:  https://github.com/imagewize/waygate
 * Description: AI-powered pattern page builder for block themes. Lists registered patterns, creates pages from pattern slugs, edits existing pages, and integrates with WordPress AI Client for natural-language page generation. Works with any block theme; Elayne is the primary supported theme.
 * Version:     1.5.0
 * Author:      Jasper Frumau
 * Author URI:  https://imagewize.com
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: waygate
 * Domain Path: /languages
 * Requires at least: 7.0
 * Requires PHP: 8.3
 *
 * @package Imagewize\Waygate
 */

defined( 'ABSPATH' ) || exit;

define( 'WAYGATE_VERSION', '1.5.0' );
define( 'WAYGATE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WAYGATE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once WAYGATE_PLUGIN_DIR . 'includes/class-text-replace.php';
require_once WAYGATE_PLUGIN_DIR . 'includes/class-pattern-lab.php';
require_once WAYGATE_PLUGIN_DIR . 'includes/class-abilities-api.php';
require_once WAYGATE_PLUGIN_DIR . 'includes/class-ai-integration.php';
require_once WAYGATE_PLUGIN_DIR . 'includes/class-admin.php';
require_once WAYGATE_PLUGIN_DIR . 'includes/class-rest-api.php';

add_action( 'plugins_loaded', array( 'Imagewize\\Waygate\\Pattern_Lab', 'init' ) );
add_action( 'plugins_loaded', array( 'Imagewize\\Waygate\\AI_Integration', 'init' ) );
add_action( 'plugins_loaded', array( 'Imagewize\\Waygate\\Abilities_API', 'init' ) );
add_action( 'plugins_loaded', array( 'Imagewize\\Waygate\\Admin', 'init' ) );
add_action( 'plugins_loaded', array( 'Imagewize\\Waygate\\Rest_API', 'init' ) );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once WAYGATE_PLUGIN_DIR . 'includes/class-cli.php';
	WP_CLI::add_command( 'waygate', 'Imagewize\\Waygate\\CLI' );
}
