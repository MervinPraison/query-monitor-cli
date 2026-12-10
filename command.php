<?php
/**
 * WP-CLI package entrypoint for Query Monitor CLI.
 *
 * @package Praison_QMCLI
 */

if ( ! class_exists( 'WP_CLI' ) ) {
	return;
}

if ( ! defined( 'PRAISON_QMCLI_VERSION' ) ) {
	define( 'PRAISON_QMCLI_VERSION', '1.0.0' );
}

require_once __DIR__ . '/includes/class-praison-qmcli-base.php';
require_once __DIR__ . '/includes/class-praison-qmcli-commands.php';

if ( ! defined( 'PRAISON_QMCLI_COMMANDS_REGISTERED' ) ) {
	define( 'PRAISON_QMCLI_COMMANDS_REGISTERED', true );
	WP_CLI::add_command( 'qm', 'Praison_QMCLI_Commands' );
}
