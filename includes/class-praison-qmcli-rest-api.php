<?php
/**
 * REST API endpoints for Query Monitor data.
 *
 * @package Praison_QMCLI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Praison_QMCLI_REST_API {

	const NAMESPACE = 'praison-qmcli/v1';

	/**
	 * Initialize REST API routes.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register all REST API routes.
	 */
	public static function register_routes() {
		// Environment endpoint.
		register_rest_route(
			self::NAMESPACE,
			'/environment',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_environment' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
			)
		);

		// Database queries endpoint.
		register_rest_route(
			self::NAMESPACE,
			'/database',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'get_database_queries' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
				'args'                => array(
					'command' => array(
						'required'    => false,
						'type'        => 'string',
						'description' => 'Command to monitor',
					),
				),
			)
		);

		// Profile endpoint.
		register_rest_route(
			self::NAMESPACE,
			'/profile',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'get_profile' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
				'args'                => array(
					'command' => array(
						'required'    => false,
						'type'        => 'string',
						'description' => 'Command to profile',
					),
				),
			)
		);

		// HTTP requests endpoint.
		register_rest_route(
			self::NAMESPACE,
			'/http',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'get_http_requests' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
				'args'                => array(
					'command' => array(
						'required'    => false,
						'type'        => 'string',
						'description' => 'Command to monitor',
					),
				),
			)
		);

		// Hooks endpoint.
		register_rest_route(
			self::NAMESPACE,
			'/hooks',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'get_hooks' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
				'args'                => array(
					'command' => array(
						'required'    => false,
						'type'        => 'string',
						'description' => 'Command to monitor',
					),
				),
			)
		);

		// PHP errors endpoint.
		register_rest_route(
			self::NAMESPACE,
			'/errors',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'get_php_errors' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
				'args'                => array(
					'command' => array(
						'required'    => false,
						'type'        => 'string',
						'description' => 'Command to monitor',
					),
				),
			)
		);

		// Inspect endpoint - Complete post/page analysis.
		register_rest_route(
			self::NAMESPACE,
			'/inspect',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_inspect' ),
				'permission_callback' => array( __CLASS__, 'check_permission' ),
				'args'                => array(
					'post_id'    => array(
						'required'    => false,
						'type'        => 'integer',
						'description' => 'Post ID to inspect',
					),
					'slug'       => array(
						'required'    => false,
						'type'        => 'string',
						'description' => 'Post slug to inspect',
					),
					'url'        => array(
						'required'    => false,
						'type'        => 'string',
						'description' => 'URL path to inspect',
					),
					'collectors' => array(
						'required'    => false,
						'type'        => 'string',
						'description' => 'Comma-separated list of collectors to include',
					),
				),
			)
		);
	}

	/**
	 * Check if user has permission to access QM data.
	 *
	 * @return bool
	 */
	public static function check_permission() {
		return current_user_can( 'view_query_monitor' ) || current_user_can( 'manage_options' );
	}

	/**
	 * Initialize Query Monitor collectors.
	 */
	private static function init_qm() {
		static $initialized = false;

		if ( $initialized ) {
			return;
		}

		if ( ! defined( 'QM_TESTS' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- QM_TESTS is a Query Monitor constant.
			define( 'QM_TESTS', true );
		}

		// Initialize QueryMonitor instance.
		$qm_dir  = WP_PLUGIN_DIR . '/query-monitor';
		$qm_file = $qm_dir . '/query-monitor.php';

		if ( file_exists( $qm_file ) ) {
			$qm = QueryMonitor::init( $qm_file );

			// Manually load and register collectors.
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
	 * Extract normalized environment payload supporting QM 3.20.0+ and legacy 3.x shapes.
	 *
	 * @param object $data QM environment data object.
	 * @return array
	 */
	private static function extract_environment_payload( $data ) {
		$php    = isset( $data->php ) && is_array( $data->php ) ? $data->php : array();
		$wp     = isset( $data->wp ) && is_array( $data->wp ) ? $data->wp : array();
		$db     = isset( $data->db ) && is_array( $data->db ) ? $data->db : array();
		$server = isset( $data->server ) && is_array( $data->server ) ? $data->server : array();

		$php_vars = isset( $php['variables'] ) && is_array( $php['variables'] ) ? $php['variables'] : array();
		$db_info  = isset( $db['info'] ) && is_array( $db['info'] ) ? $db['info'] : array();

		$memory_limit = $php_vars['memory_limit'] ?? $php['memory_limit'] ?? null;
		if ( null === $memory_limit || '' === $memory_limit ) {
			$ini_memory   = ini_get( 'memory_limit' );
			$memory_limit = ( false !== $ini_memory && '' !== $ini_memory ) ? $ini_memory : 'N/A';
		}

		$max_execution_time = $php_vars['max_execution_time'] ?? $php['max_execution_time'] ?? null;
		if ( null === $max_execution_time || '' === $max_execution_time ) {
			$ini_max_exec       = ini_get( 'max_execution_time' );
			$max_execution_time = ( false !== $ini_max_exec && '' !== $ini_max_exec ) ? $ini_max_exec : 'N/A';
		}

		$debug_mode = isset( $wp['WP_DEBUG'] )
			? (bool) $wp['WP_DEBUG']
			: ( isset( $wp['constants']['WP_DEBUG'] )
				? ( 'true' === $wp['constants']['WP_DEBUG'] )
				: ( defined( 'WP_DEBUG' ) && WP_DEBUG ) );

		$db_server = $db_info['server-version'] ?? $db['server'] ?? $db['version'] ?? 'N/A';

		return array(
			'php'       => array(
				'version'            => $php['version'] ?? 'N/A',
				'memory_limit'       => (string) $memory_limit,
				'max_execution_time' => (string) $max_execution_time,
				'extensions'         => $php['extensions'] ?? array(),
			),
			'wordpress' => array(
				'version'    => $wp['version'] ?? 'N/A',
				'multisite'  => isset( $wp['multisite'] ) ? (bool) $wp['multisite'] : is_multisite(),
				'debug_mode' => $debug_mode,
			),
			'database'  => array(
				'extension' => $db_info['extension'] ?? $db['extension'] ?? 'N/A',
				'server'    => $db_server,
				'version'   => $db_info['server-version'] ?? $db['version'] ?? $db_server,
				'database'  => $db_info['database'] ?? $db['database'] ?? 'N/A',
			),
			'server'    => array(
				'software' => ! empty( $server['name'] ) ? $server['name'] : 'N/A',
				'version'  => $server['version'] ?? 'N/A',
			),
		);
	}

	/**
	 * Safely extract component name from QM_Component object or string.
	 *
	 * @param mixed $component Component entry.
	 * @return string
	 */
	private static function extract_component_name( $component ) {
		if ( is_object( $component ) && isset( $component->name ) ) {
			return (string) $component->name;
		}
		if ( is_string( $component ) ) {
			return $component;
		}
		return 'Unknown';
	}

	/**
	 * Safely extract HTTP response code guarding against WP_Error.
	 *
	 * @param mixed $response HTTP response value.
	 * @return int|string
	 */
	private static function extract_http_response_code( $response ) {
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

	/**
	 * Get environment information.
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_environment( $request ) {
		unset( $request );
		self::init_qm();

		// Process all collectors first to ensure dependencies are met.
		QM_Collectors::init()->process();

		$collector = QM_Collectors::get( 'environment' );
		if ( ! $collector ) {
			return new WP_Error( 'collector_not_found', 'Environment collector not found', array( 'status' => 404 ) );
		}

		$data = $collector->get_data();

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => self::extract_environment_payload( $data ),
			)
		);
	}

	/**
	 * Get database queries.
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_database_queries( $request ) {
		unset( $request );
		self::init_qm();

		// Process collectors to capture current state.
		QM_Collectors::init()->process();

		$collector = QM_Collectors::get( 'db_queries' );
		if ( ! $collector ) {
			return new WP_Error( 'collector_not_found', 'Database collector not found', array( 'status' => 404 ) );
		}

		$data = $collector->get_data();
		$rows = isset( $data->rows ) && is_array( $data->rows )
			? $data->rows
			: ( isset( $data->queries ) && is_array( $data->queries ) ? $data->queries : array() );

		$queries = array();
		foreach ( $rows as $i => $query ) {
			$queries[] = array(
				'index'     => $i + 1,
				'time'      => $query['ltime'] ?? 0,
				'type'      => $query['type'] ?? '',
				'caller'    => $query['caller_name'] ?? $query['caller'] ?? '',
				'sql'       => $query['sql'] ?? '',
				'component' => self::extract_component_name( $query['component'] ?? null ),
			);
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'total_queries' => $data->total_qs ?? count( $rows ),
					'total_time'    => $data->total_time ?? 0,
					'queries'       => $queries,
				),
			)
		);
	}

	/**
	 * Get performance profile.
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_profile( $request ) {
		unset( $request );
		self::init_qm();

		$start_time   = microtime( true );
		$start_memory = memory_get_usage();

		// Process collectors.
		QM_Collectors::init()->process();

		$overview     = QM_Collectors::get( 'overview' );
		$db_collector = QM_Collectors::get( 'db_queries' );

		if ( ! $overview || ! $db_collector ) {
			return new WP_Error( 'collector_not_found', 'Required collectors not found', array( 'status' => 404 ) );
		}

		$overview_data = $overview->get_data();
		$db_data       = $db_collector->get_data();

		$execution_time = microtime( true ) - $start_time;
		$memory_used    = memory_get_peak_usage() - $start_memory;

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'execution_time' => $execution_time,
					'memory_peak'    => memory_get_peak_usage(),
					'memory_used'    => $memory_used,
					'memory_limit'   => $overview_data->memory_limit ?? 0,
					'db_queries'     => $db_data->total_qs ?? 0,
					'db_time'        => $db_data->total_time ?? 0,
				),
			)
		);
	}

	/**
	 * Get HTTP requests.
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_http_requests( $request ) {
		unset( $request );
		self::init_qm();

		QM_Collectors::init()->process();

		$collector = QM_Collectors::get( 'http' );
		if ( ! $collector ) {
			return new WP_Error( 'collector_not_found', 'HTTP collector not found', array( 'status' => 404 ) );
		}

		$data     = $collector->get_data();
		$requests = array();
		foreach ( $data->http ?? array() as $request_data ) {
			$requests[] = array(
				'url'       => $request_data['url'] ?? '',
				'method'    => $request_data['args']['method'] ?? 'GET',
				'status'    => self::extract_http_response_code( $request_data['response'] ?? null ),
				'time'      => $request_data['ltime'] ?? 0,
				'component' => self::extract_component_name( $request_data['component'] ?? null ),
			);
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'total_requests' => count( $requests ),
					'total_time'     => $data->ltime ?? 0,
					'requests'       => $requests,
				),
			)
		);
	}

	/**
	 * Get hooks information.
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_hooks( $request ) {
		unset( $request );
		self::init_qm();

		QM_Collectors::init()->process();

		$collector = QM_Collectors::get( 'hooks' );
		if ( ! $collector ) {
			return new WP_Error( 'collector_not_found', 'Hooks collector not found', array( 'status' => 404 ) );
		}

		$data = $collector->get_data();

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'total_hooks' => count( $data->hooks ?? array() ),
					'hooks'       => $data->hooks ?? array(),
				),
			)
		);
	}

	/**
	 * Get complete inspection data for a post/page/URL.
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_inspect( $request ) {
		self::init_qm();

		// Get parameters.
		$post_id           = $request->get_param( 'post_id' );
		$slug              = $request->get_param( 'slug' );
		$url               = $request->get_param( 'url' );
		$collectors_filter = $request->get_param( 'collectors' );

		// Validate that at least one identifier is provided.
		if ( ! $post_id && ! $slug && ! $url ) {
			return new WP_Error(
				'missing_parameter',
				'Please specify post_id, slug, or url parameter',
				array( 'status' => 400 )
			);
		}

		// Get post ID from slug if provided.
		if ( $slug && ! $post_id ) {
			$found_post = get_page_by_path( $slug, OBJECT, array( 'post', 'page' ) );
			if ( ! $found_post ) {
				return new WP_Error(
					'post_not_found',
					sprintf( 'Post not found with slug: %s', $slug ),
					array( 'status' => 404 )
				);
			}
			$post_id = $found_post->ID;
			$url     = get_permalink( $post_id );
		}

		// Get URL from post ID if provided.
		if ( $post_id && ! $url ) {
			$url = get_permalink( $post_id );
			if ( ! $url ) {
				return new WP_Error(
					'invalid_post',
					sprintf( 'Could not get URL for post ID: %s', $post_id ),
					array( 'status' => 404 )
				);
			}
		}

		// Parse collectors filter.
		$collectors_array = $collectors_filter ? array_map( 'trim', explode( ',', $collectors_filter ) ) : null;

		$did_setup_postdata = false;
		$orig_post          = null;
		$orig_is_single     = null;
		$orig_is_singular   = null;

		$report = array(
			'url'        => $url,
			'post_id'    => $post_id,
			'collectors' => array(),
		);

		try {
			// Simulate loading the post/page.
			if ( $post_id ) {
				global $post, $wp_query;
				$target_post = get_post( $post_id );
				if ( $target_post ) {
					$orig_post        = $post;
					$orig_is_single   = $wp_query->is_single;
					$orig_is_singular = $wp_query->is_singular;

					// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Intentional post context simulation, restored in finally.
					$post = $target_post;
					setup_postdata( $post );
					$wp_query->is_single   = true;
					$wp_query->is_singular = true;
					$did_setup_postdata    = true;
				}
			}

			// Process all collectors.
			QM_Collectors::init()->process();

			// Get all available collectors.
			$all_collectors = QM_Collectors::init();

			// Add post information if available.
			if ( $post_id ) {
				$post_obj = get_post( $post_id );
				if ( $post_obj ) {
					$report['post'] = array(
						'ID'     => $post_obj->ID,
						'title'  => $post_obj->post_title,
						'type'   => $post_obj->post_type,
						'status' => $post_obj->post_status,
						'slug'   => $post_obj->post_name,
					);
				}
			}

			// Collect data from all collectors.
			foreach ( $all_collectors as $collector ) {
				$collector_id = $collector->id;

				// Skip if filtering and this collector is not in the list.
				if ( $collectors_array && ! in_array( $collector_id, $collectors_array, true ) ) {
					continue;
				}

				$data = $collector->get_data();

				if ( ! $data ) {
					continue;
				}

				$report['collectors'][ $collector_id ] = self::format_collector_data( $collector_id, $data );
			}
		} finally {
			if ( $did_setup_postdata ) {
				global $post, $wp_query;
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restoring saved global $post after simulation.
				$post                  = $orig_post;
				$wp_query->is_single   = $orig_is_single;
				$wp_query->is_singular = $orig_is_singular;
				wp_reset_postdata();
			}
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => $report,
			)
		);
	}

	/**
	 * Format collector data for API response.
	 *
	 * @param string $collector_id Collector identifier.
	 * @param object $data         Collector data object.
	 * @return array
	 */
	private static function format_collector_data( $collector_id, $data ) {
		$formatted = array(
			'collector' => $collector_id,
			'data'      => array(),
		);

		// Extract relevant data based on collector type.
		switch ( $collector_id ) {
			case 'environment':
				$formatted['data'] = self::extract_environment_payload( $data );
				break;

			case 'db_queries':
				$rows              = isset( $data->rows ) && is_array( $data->rows )
					? $data->rows
					: ( isset( $data->queries ) && is_array( $data->queries ) ? $data->queries : array() );
				$formatted['data'] = array(
					'total_queries' => $data->total_qs ?? count( $rows ),
					'total_time'    => $data->total_time ?? 0,
					'queries'       => array_map(
						function ( $query ) {
							return array(
								'sql'       => $query['sql'] ?? '',
								'time'      => $query['ltime'] ?? 0,
								'caller'    => $query['caller_name'] ?? $query['caller'] ?? '',
								'component' => self::extract_component_name( $query['component'] ?? null ),
								'type'      => $query['type'] ?? '',
							);
						},
						$rows
					),
				);
				break;

			case 'http':
				if ( isset( $data->http ) && is_array( $data->http ) ) {
					$formatted['data'] = array(
						'total_requests' => count( $data->http ),
						'requests'       => array_values(
							array_map(
								function ( $request ) {
									$time  = isset( $request['ltime'] )
										? (float) $request['ltime']
										: (float) ( ( $request['end'] ?? 0 ) - ( $request['start'] ?? 0 ) );
									$entry = array(
										'url'           => $request['url'] ?? '',
										'method'        => $request['args']['method'] ?? 'GET',
										'response_code' => self::extract_http_response_code( $request['response'] ?? null ),
										'time'          => $time,
									);
									if ( isset( $request['response'] ) && is_wp_error( $request['response'] ) ) {
										$entry['error'] = $request['response']->get_error_message();
									}
									return $entry;
								},
								$data->http
							)
						),
					);
				}
				break;

			case 'hooks':
				if ( isset( $data->hooks ) && is_array( $data->hooks ) ) {
					$hook_names = array();
					foreach ( $data->hooks as $key => $hook ) {
						if ( is_array( $hook ) && isset( $hook['name'] ) ) {
							$hook_names[] = $hook['name'];
						} else {
							$hook_names[] = (string) $key;
						}
					}
					$formatted['data'] = array(
						'total_hooks' => count( $data->hooks ),
						'hooks'       => $hook_names,
					);
				}
				break;

			case 'conditionals':
				$formatted['data'] = get_object_vars( $data );
				break;

			case 'request':
				$formatted['data'] = array(
					'matched_query' => $data->request['matched_query'] ?? '',
					'matched_rule'  => $data->request['matched_rule'] ?? '',
					'query_vars'    => $data->qvars ?? $data->request['query_vars'] ?? array(),
				);
				break;

			case 'theme':
				if ( isset( $data->stylesheet ) ) {
					$formatted['data'] = array(
						'theme'              => $data->stylesheet,
						'template'           => $data->template ?? '',
						'template_file'      => $data->template_file ?? '',
						'template_hierarchy' => $data->template_hierarchy ?? array(),
					);
				}
				break;

			case 'php_errors':
				if ( isset( $data->errors ) && is_array( $data->errors ) ) {
					$formatted['data'] = array(
						'total_errors' => count( $data->errors ),
						'errors'       => $data->errors,
					);
				}
				break;

			case 'cache':
				$stats             = isset( $data->stats ) && is_array( $data->stats ) ? $data->stats : array();
				$hits              = (int) ( $stats['cache_hits'] ?? $stats['hits'] ?? 0 );
				$misses            = (int) ( $stats['cache_misses'] ?? $stats['misses'] ?? 0 );
				$total             = (int) ( $stats['total'] ?? ( $hits + $misses ) );
				$formatted['data'] = array(
					'hits'   => $hits,
					'misses' => $misses,
					'total'  => $total,
				);
				break;

			default:
				// Generic data extraction.
				$formatted['data'] = get_object_vars( $data );
				break;
		}

		return $formatted;
	}

	/**
	 * Get PHP errors.
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_php_errors( $request ) {
		unset( $request );
		self::init_qm();

		QM_Collectors::init()->process();

		$collector = QM_Collectors::get( 'php_errors' );
		if ( ! $collector ) {
			return new WP_Error( 'collector_not_found', 'PHP errors collector not found', array( 'status' => 404 ) );
		}

		$data = $collector->get_data();

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'total_errors' => count( $data->errors ?? array() ),
					'errors'       => $data->errors ?? array(),
				),
			)
		);
	}
}
