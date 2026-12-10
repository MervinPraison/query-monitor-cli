<?php
/**
 * Standalone unit & smoke tests for mervinpraison/query-monitor-cli.
 *
 * Runs cleanly on PHP 7.4 - 8.5 without requiring a live WordPress database.
 *
 * @package Praison_QMCLI
 */

// Minimal stubs to load command.php and exercise helper/formatting logic in isolation.
if ( ! defined( 'WP_CLI' ) ) {
	define( 'WP_CLI', true );
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private $code;
		private $message;

		public function __construct( $code = '', $message = '' ) {
			$this->code    = $code;
			$this->message = $message;
		}

		public function get_error_code() {
			return $this->code;
		}

		public function get_error_message() {
			return $this->message;
		}
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return ( $thing instanceof WP_Error );
	}
}

if ( ! function_exists( 'is_multisite' ) ) {
	function is_multisite() {
		return false;
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, $options = 0, $depth = 512 ) {
		return json_encode( $data, $options, $depth );
	}
}

if ( ! class_exists( 'WP_CLI' ) ) {
	class WP_CLI {
		public static $registered_commands = array();
		public static $lines               = array();
		public static $successes           = array();
		public static $warnings            = array();

		public static function add_command( $name, $callable ) {
			self::$registered_commands[ $name ] = $callable;
		}

		public static function line( $message = '' ) {
			self::$lines[] = $message;
		}

		public static function success( $message ) {
			self::$successes[] = $message;
		}

		public static function warning( $message ) {
			self::$warnings[] = $message;
		}

		public static function error( $message ) {
			throw new RuntimeException( $message );
		}

		public static function colorize( $string ) {
			return $string;
		}
	}
}

$failures = 0;

function qmcli_assert( $condition, $label ) {
	global $failures;
	if ( $condition ) {
		echo "[PASS] {$label}\n";
	} else {
		echo "[FAIL] {$label}\n";
		++$failures;
	}
}

$root = dirname( __DIR__ );

// 1. Load canonical WP-CLI package entrypoint (ABSPATH intentionally NOT defined yet).
require_once $root . '/command.php';

qmcli_assert(
	isset( WP_CLI::$registered_commands['qm'] ) && 'Praison_QMCLI_Commands' === WP_CLI::$registered_commands['qm'],
	'command.php registers "qm" -> Praison_QMCLI_Commands without ABSPATH'
);

// 2. Verify only intended public subcommands exist (no helper leakage).
$ref            = new ReflectionClass( 'Praison_QMCLI_Commands' );
$public_methods = array();
foreach ( $ref->getMethods( ReflectionMethod::IS_PUBLIC ) as $method ) {
	if ( 0 !== strpos( $method->getName(), '__' ) ) {
		$public_methods[] = $method->getName();
	}
}
sort( $public_methods );
$expected_methods = array( 'db', 'env', 'errors', 'hooks', 'http', 'inspect', 'profile' );
qmcli_assert(
	$public_methods === $expected_methods,
	'Only the 7 intended WP-CLI subcommands are public (' . implode( ', ', $public_methods ) . ')'
);

// 3. Fix #1: Verify inspect() docblock uses --target-url and NOT --url=.
$inspect_doc = $ref->getMethod( 'inspect' )->getDocComment();
qmcli_assert(
	false !== strpos( $inspect_doc, '[--target-url=<url>]' ),
	'inspect() docblock defines --target-url=<url>'
);
qmcli_assert(
	false === strpos( $inspect_doc, '[--url=<url>]' ),
	'inspect() docblock has no global --url collision'
);

// Expose protected helpers via a test subclass.
class Praison_QMCLI_Test_Harness extends Praison_QMCLI_Commands {
	public function test_extract_env( $data ) {
		return $this->extract_environment_data( $data );
	}

	public function test_format_collector( $id, $data ) {
		return $this->format_collector_data( $id, $data );
	}
}

$harness = new Praison_QMCLI_Test_Harness();

// 4. Fix #2: QM 3.20.0+ environment shape (including CLI null max_execution_time).
$qm320_env      = new stdClass();
$qm320_env->php = array(
	'version'   => '8.5.1',
	'variables' => array(
		'memory_limit'       => '512M',
		'max_execution_time' => null, // Mirrors QM 3.20.0 CLI behavior (`'0' ?: null`).
	),
);
$qm320_env->wp  = array(
	'version'          => '7.2',
	'environment_type' => 'production',
);
$qm320_env->db  = array(
	'info' => array(
		'extension'      => 'mysqli',
		'server-version' => '12.1.2-MariaDB',
		'database'       => 'test',
	),
);

$extracted_320 = $harness->test_extract_env( $qm320_env );
qmcli_assert( '8.5.1' === $extracted_320['php']['version'], 'QM 3.20.0 PHP version extracted' );
qmcli_assert( '512M' === $extracted_320['php']['memory_limit'], 'QM 3.20.0 memory_limit extracted' );
qmcli_assert( 'N/A' !== $extracted_320['php']['max_execution_time'], 'QM 3.20.0 CLI max_execution_time resolved without N/A' );
qmcli_assert( 'mysqli' === $extracted_320['database']['extension'], 'QM 3.20.0 db extension extracted' );
qmcli_assert( '12.1.2-MariaDB' === $extracted_320['database']['server'], 'QM 3.20.0 db server-version extracted' );
qmcli_assert( 'test' === $extracted_320['database']['database'], 'QM 3.20.0 db database extracted' );

// 5. Legacy QM 3.x environment shape fallback.
$legacy_env      = new stdClass();
$legacy_env->php = array(
	'version'            => '8.2.0',
	'memory_limit'       => '256M',
	'max_execution_time' => '30',
);
$legacy_env->wp  = array(
	'version'   => '6.8',
	'multisite' => true,
);
$legacy_env->db  = array(
	'extension' => 'mysqli',
	'server'    => 'MySQL',
	'version'   => '8.0.36',
	'database'  => 'wordpress',
);

$extracted_legacy = $harness->test_extract_env( $legacy_env );
qmcli_assert( '256M' === $extracted_legacy['php']['memory_limit'], 'Legacy QM memory_limit fallback works' );
qmcli_assert( '30' === $extracted_legacy['php']['max_execution_time'], 'Legacy QM max_execution_time fallback works' );
qmcli_assert( true === $extracted_legacy['wordpress']['multisite'], 'Legacy QM multisite fallback works' );
qmcli_assert( 'MySQL' === $extracted_legacy['database']['server'], 'Legacy QM db server fallback works' );

// 6. Fix #3: format_collector_data() for db_queries ($data->rows + QM_Component object).
$component         = new stdClass();
$component->name   = 'Core';
$db_data           = new stdClass();
$db_data->total_qs = 1;
$db_data->total_time = 0.0012;
$db_data->rows     = array(
	array(
		'sql'         => 'SELECT 1',
		'ltime'       => 0.0012,
		'caller_name' => 'WP_Query->get_posts()',
		'component'   => $component,
		'type'        => 'SELECT',
	),
);
$fmt_db = $harness->test_format_collector( 'db_queries', $db_data );
qmcli_assert( 1 === $fmt_db['data']['total_queries'], 'db_queries total_queries from $data->rows' );
qmcli_assert( 'Core' === $fmt_db['data']['queries'][0]['component'], 'db_queries component extracted from QM_Component object' );
qmcli_assert( 'WP_Query->get_posts()' === $fmt_db['data']['queries'][0]['caller'], 'db_queries caller_name extracted' );

// 7. Fix #3: format_collector_data() for http with WP_Error response and normal response.
$http_data       = new stdClass();
$http_data->http = array(
	'req1' => array(
		'url'      => 'https://example.test/fail',
		'args'     => array( 'method' => 'GET' ),
		'response' => new WP_Error( 'http_request_failed', 'Connection refused' ),
		'ltime'    => 0.25,
	),
	'req2' => array(
		'url'      => 'https://example.test/ok',
		'args'     => array( 'method' => 'POST' ),
		'response' => array( 'response' => array( 'code' => 201 ) ),
		'ltime'    => 0.12,
	),
);
$fmt_http = $harness->test_format_collector( 'http', $http_data );
qmcli_assert( 2 === $fmt_http['data']['total_requests'], 'http total_requests counted' );
qmcli_assert( 'Error' === $fmt_http['data']['requests'][0]['response_code'], 'http WP_Error guarded cleanly' );
qmcli_assert( 'Connection refused' === $fmt_http['data']['requests'][0]['error'], 'http WP_Error message preserved' );
qmcli_assert( 201 === $fmt_http['data']['requests'][1]['response_code'], 'http 201 status extracted from QM 3.20.0 response shape' );

// 8. Fix #3: Ensure no raw json_encode() calls remain in production PHP files.
$prod_files = array(
	$root . '/command.php',
	$root . '/query-monitor-cli.php',
	$root . '/includes/class-praison-qmcli-base.php',
	$root . '/includes/class-praison-qmcli-commands.php',
	$root . '/includes/class-praison-qmcli-rest-api.php',
);
$raw_json_encode_found = false;
foreach ( $prod_files as $file ) {
	$contents = file_get_contents( $file );
	if ( preg_match( '/(?<![a-zA-Z0-9_])json_encode\s*\(/', $contents ) ) {
		$raw_json_encode_found = true;
		echo "[FAIL] Found raw json_encode() in {$file}\n";
	}
}
qmcli_assert( ! $raw_json_encode_found, 'Zero raw json_encode() calls in production PHP files (wp_json_encode used everywhere)' );

// 9. Verify composer.json schema fields.
$composer = json_decode( file_get_contents( $root . '/composer.json' ), true );
qmcli_assert( 'mervinpraison/query-monitor-cli' === ( $composer['name'] ?? '' ), 'composer.json name matches mervinpraison/query-monitor-cli' );
qmcli_assert( 'wp-cli-package' === ( $composer['type'] ?? '' ), 'composer.json type is wp-cli-package' );
qmcli_assert( array( 'command.php' ) === ( $composer['autoload']['files'] ?? array() ), 'composer.json autoloads command.php' );

if ( $failures > 0 ) {
	fwrite( STDERR, "\n{$failures} test(s) failed.\n" );
	exit( 1 );
}

echo "\nAll smoke tests passed.\n";
exit( 0 );
