<?php
/**
 * Plugin Name: Praison Debug CLI for Query Monitor
 * Plugin URI: https://github.com/MervinPraison/query-monitor-cli
 * Description: WP-CLI commands and REST API endpoints for Query Monitor debugging
 * Version: 1.0.0
 * Requires at least: 6.7
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Requires Plugins: query-monitor
 * Author: Mervin Praison
 * Author URI: https://praison.ai
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: praisonai-cli
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'PRAISON_QMCLI_VERSION' ) ) {
	define( 'PRAISON_QMCLI_VERSION', '1.0.0' );
}
if ( ! defined( 'PRAISON_QMCLI_PLUGIN_DIR' ) ) {
	define( 'PRAISON_QMCLI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'PRAISON_QMCLI_PLUGIN_URL' ) ) {
	define( 'PRAISON_QMCLI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

/**
 * Check if Query Monitor is available.
 *
 * @return bool
 */
function praison_qmcli_check_requirements() {
	if ( ! class_exists( 'QueryMonitor' ) ) {
		add_action(
			'admin_notices',
			function () {
				echo '<div class="notice notice-error"><p>';
				echo '<strong>' . esc_html__( 'Praison Debug CLI for Query Monitor:', 'praisonai-cli' ) . '</strong> ';
				echo esc_html__( 'Requires Query Monitor plugin to be installed and activated.', 'praisonai-cli' );
				echo '</p></div>';
			}
		);
		return false;
	}
	return true;
}

// Load REST API endpoints.
require_once PRAISON_QMCLI_PLUGIN_DIR . 'includes/class-praison-qmcli-rest-api.php';

// Delegate WP-CLI command registration to the canonical WP-CLI package entrypoint.
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once PRAISON_QMCLI_PLUGIN_DIR . 'command.php';
}

// Initialize the plugin.
add_action(
	'plugins_loaded',
	function () {
		if ( ! praison_qmcli_check_requirements() ) {
			return;
		}

		// Initialize REST API.
		Praison_QMCLI_REST_API::init();
	}
);
