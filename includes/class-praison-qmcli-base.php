<?php
/**
 * Base class for Praison QMCLI commands.
 *
 * @package Praison_QMCLI
 */

if ( ! defined( 'ABSPATH' ) && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	exit;
}

abstract class Praison_QMCLI_Base {

	/**
	 * Check if Query Monitor is available.
	 */
	protected function check_qm_available() {
		if ( ! class_exists( 'QueryMonitor' ) ) {
			WP_CLI::error( 'Query Monitor plugin is not active.' );
		}
	}

	/**
	 * Resolve the Query Monitor plugin directory.
	 *
	 * @return string
	 */
	protected function get_qm_dir() {
		if ( class_exists( 'QueryMonitor' ) ) {
			try {
				$ref  = new ReflectionClass( 'QueryMonitor' );
				$file = $ref->getFileName();
				if ( $file ) {
					$candidate = dirname( dirname( $file ) );
					if ( file_exists( $candidate . '/query-monitor.php' ) ) {
						return $candidate;
					}
				}
			} catch ( ReflectionException $e ) {
				// Fall back to standard WP_PLUGIN_DIR location below.
				unset( $e );
			}
		}

		return WP_PLUGIN_DIR . '/query-monitor';
	}

	/**
	 * Initialize Query Monitor collectors.
	 */
	protected function init_qm() {
		static $initialized = false;

		if ( $initialized ) {
			return;
		}

		if ( ! defined( 'QM_TESTS' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- QM_TESTS is a Query Monitor constant.
			define( 'QM_TESTS', true );
		}

		// Initialize QueryMonitor instance.
		$qm_dir  = $this->get_qm_dir();
		$qm_file = $qm_dir . '/query-monitor.php';

		if ( file_exists( $qm_file ) ) {
			$qm = QueryMonitor::init( $qm_file );

			// Manually load and register collectors in CLI context where normal WP hooks do not fire.
			$collector_files = glob( $qm_dir . '/collectors/*.php' );
			if ( $collector_files ) {
				foreach ( $collector_files as $file ) {
					include_once $file;
				}
			}

			// Load data files.
			$data_files = glob( $qm_dir . '/data/*.php' );
			if ( $data_files ) {
				foreach ( $data_files as $file ) {
					include_once $file;
				}
			}

			// Apply the filter to register collectors.
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- qm/collectors is a Query Monitor hook.
			$collectors = apply_filters( 'qm/collectors', array(), $qm );
			foreach ( $collectors as $collector ) {
				QM_Collectors::add( $collector );
			}

			$initialized = true;
		}
	}

	/**
	 * Get a specific collector.
	 *
	 * @param string $id Collector ID.
	 * @return mixed
	 */
	protected function get_collector( $id ) {
		return QM_Collectors::get( $id );
	}

	/**
	 * Process all collectors.
	 */
	protected function process_collectors() {
		QM_Collectors::init()->process();
	}

	/**
	 * Extract normalized environment data supporting Query Monitor 3.20.0+ and legacy 3.x shapes.
	 *
	 * @param object $data QM environment collector data object.
	 * @return array
	 */
	protected function extract_environment_data( $data ) {
		$php = isset( $data->php ) && is_array( $data->php ) ? $data->php : array();
		$wp  = isset( $data->wp ) && is_array( $data->wp ) ? $data->wp : array();
		$db  = isset( $data->db ) && is_array( $data->db ) ? $data->db : array();

		$php_vars = isset( $php['variables'] ) && is_array( $php['variables'] ) ? $php['variables'] : array();
		$db_info  = isset( $db['info'] ) && is_array( $db['info'] ) ? $db['info'] : array();

		$memory_limit = $php_vars['memory_limit'] ?? $php['memory_limit'] ?? null;
		if ( null === $memory_limit || '' === $memory_limit ) {
			$ini_memory   = ini_get( 'memory_limit' );
			$memory_limit = ( false !== $ini_memory && '' !== $ini_memory ) ? $ini_memory : 'N/A';
		}

		// Note: QM 3.20.0 uses `ini_get($setting) ?: null`, which turns CLI's '0' into null.
		$max_execution_time = $php_vars['max_execution_time'] ?? $php['max_execution_time'] ?? null;
		if ( null === $max_execution_time || '' === $max_execution_time ) {
			$ini_max_exec       = ini_get( 'max_execution_time' );
			$max_execution_time = ( false !== $ini_max_exec && '' !== $ini_max_exec ) ? $ini_max_exec : 'N/A';
		}

		$multisite = isset( $wp['multisite'] )
			? (bool) $wp['multisite']
			: ( function_exists( 'is_multisite' ) ? (bool) is_multisite() : false );

		$db_extension = $db_info['extension'] ?? $db['extension'] ?? 'N/A';
		$db_server    = $db_info['server-version'] ?? $db['server'] ?? $db['version'] ?? 'N/A';
		$db_version   = $db_info['server-version'] ?? $db['version'] ?? $db_server;
		$db_database  = $db_info['database'] ?? $db['database'] ?? 'N/A';

		return array(
			'php'       => array(
				'version'            => $php['version'] ?? 'N/A',
				'memory_limit'       => (string) $memory_limit,
				'max_execution_time' => (string) $max_execution_time,
			),
			'wordpress' => array(
				'version'   => $wp['version'] ?? 'N/A',
				'multisite' => $multisite,
			),
			'database'  => array(
				'extension' => $db_extension,
				'server'    => $db_server,
				'version'   => $db_version,
				'database'  => $db_database,
			),
		);
	}

	/**
	 * Extract database query rows supporting QM 3.20.0+ ($data->rows) and legacy ($data->queries).
	 *
	 * @param object $data QM db_queries collector data object.
	 * @return array
	 */
	protected function extract_db_rows( $data ) {
		if ( isset( $data->rows ) && is_array( $data->rows ) ) {
			return $data->rows;
		}
		if ( isset( $data->queries ) && is_array( $data->queries ) ) {
			return $data->queries;
		}
		return array();
	}

	/**
	 * Safely extract a component name string from a QM_Component object or string.
	 *
	 * @param mixed $component Component value from QM collector row.
	 * @return string
	 */
	protected function extract_component_name( $component ) {
		if ( is_object( $component ) && isset( $component->name ) ) {
			return (string) $component->name;
		}
		if ( is_string( $component ) ) {
			return $component;
		}
		return '';
	}

	/**
	 * Safely extract HTTP response status code guarding against WP_Error.
	 *
	 * @param mixed $response Response entry from QM HTTP collector.
	 * @return int|string
	 */
	protected function extract_http_response_code( $response ) {
		if ( is_wp_error( $response ) ) {
			return 'Error';
		}
		if ( is_array( $response ) ) {
			if ( isset( $response['response'] ) && is_array( $response['response'] ) && isset( $response['response']['code'] ) ) {
				return $response['response']['code'];
			}
			if ( isset( $response['code'] ) ) {
				return $response['code'];
			}
		}
		return 0;
	}
}
