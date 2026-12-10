=== Praison Debug CLI for Query Monitor ===
Contributors: mervinpraison
Donate link: https://praison.ai/
Tags: debug, performance, cli, rest-api, profiling
Requires at least: 6.7
Tested up to: 7.2
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WP-CLI package and REST API endpoints exposing Query Monitor diagnostics for developers and AI coding agents.

== Description ==

Praison Debug CLI for Query Monitor (`mervinpraison/query-monitor-cli`) brings the power of Query Monitor to the command line as a first-class WP-CLI package (and optional WordPress plugin with REST API endpoints).

**Features:**

* **WP-CLI Package** - Install globally with `wp package install mervinpraison/query-monitor-cli`
* **Clean JSON Output** - Pure, machine-parseable `--format=json` stdout across all commands for CI/CD and AI coding agents
* **Performance Profiling** - Profile WP-CLI commands for database queries, memory, and execution time
* **Inspect Posts/Pages** - Get complete Query Monitor analysis for any post, page, or target URL
* **REST API Endpoints** - Optional WordPress plugin mode exposes authenticated REST API endpoints

**Requires Query Monitor plugin to be installed and activated.**

**Available Commands:**

* `wp qm env` - Display environment information
* `wp qm db [command]` - Monitor database queries
* `wp qm profile [command]` - Profile a WP-CLI command
* `wp qm http [command]` - Monitor HTTP requests
* `wp qm hooks [command]` - Monitor WordPress hooks
* `wp qm errors [command]` - Monitor PHP errors
* `wp qm inspect --post_id=123` - Inspect a specific post, page, or `--target-url`

**REST API Endpoints (when activated as a plugin):**

* `GET /praison-qmcli/v1/environment` - Get environment info
* `POST /praison-qmcli/v1/database` - Get database queries
* `POST /praison-qmcli/v1/profile` - Get performance profile
* `POST /praison-qmcli/v1/http` - Get HTTP requests
* `POST /praison-qmcli/v1/hooks` - Get hooks info
* `POST /praison-qmcli/v1/errors` - Get PHP errors
* `GET /praison-qmcli/v1/inspect` - Inspect post/page/URL

== Installation ==

= Recommended: Install as a WP-CLI Package =

1. Ensure the Query Monitor plugin is installed and activated on your WordPress site: `wp plugin install query-monitor --activate`
2. Install this WP-CLI package: `wp package install mervinpraison/query-monitor-cli` (or `wp package install git@github.com:MervinPraison/query-monitor-cli.git`)
3. Run WP-CLI commands: `wp qm env --format=json`

= Optional: Install as a WordPress Plugin (for REST API endpoints) =

1. Install and activate the Query Monitor plugin
2. Upload the plugin folder to `/wp-content/plugins/`
3. Activate the plugin through the 'Plugins' menu in WordPress

== Frequently Asked Questions ==

= Does this require Query Monitor? =

Yes, Query Monitor must be installed and activated on the target WordPress installation.

= Who can access the REST API endpoints? =

Users with `view_query_monitor` or `manage_options` capability.

= Can I pipe `--format=json` directly to `jq` or Python? =

Yes. Starting in 1.0.0, all commands emit pure, valid JSON on stdout with no banners or status lines when `--format=json` is passed.

== Screenshots ==

1. WP-CLI environment command output
2. Database queries monitoring
3. Performance profiling

== Changelog ==

= 1.0.0 =
* Converted into a production-grade WP-CLI package (`mervinpraison/query-monitor-cli`) with `composer.json` and `command.php` entrypoint
* Fixed WP-CLI global `--url` collision by renaming `wp qm inspect` option to `--target-url`
* Fixed Query Monitor 3.20.0+ `env` collector N/A values (`php['variables']` and `db['info']`) with full backwards compatibility for earlier QM 3.x shapes
* Fixed `format_collector_data()` to read `$data->rows` (with `$data->queries` fallback), guard `is_wp_error()` on HTTP responses, restore `wp_reset_postdata()` after post inspection, and use `wp_json_encode()` throughout
* Guaranteed pure, valid JSON stdout (no banners or `Success:` lines) for `--format=json` across all `wp qm` commands
* Tested up to WordPress 7.2 and PHP 8.5

= 0.5.0 =
* Fixed issues identified in WordPress Plugin Directory review
* Improved code quality and compliance

= 0.2.0 =
* Fixed issues identified in WordPress Plugin Directory review
* Improved code quality and compliance

= 0.1.0 =
* Initial release
* WP-CLI commands: env, db, profile, http, hooks, errors, inspect
* REST API endpoints for all Query Monitor collectors
* Permission checks for REST API access

== Upgrade Notice ==

= 1.0.0 =
Converted to a WP-CLI package (`mervinpraison/query-monitor-cli`), fixed Query Monitor 3.20.0+ compatibility, renamed `inspect --url` to `--target-url`, and cleaned `--format=json` output.

= 0.5.0 =
Fixed plugin review issues.

= 0.2.0 =
Fixed plugin review issues.

= 0.1.0 =
Initial release.
