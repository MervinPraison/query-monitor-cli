# Query Monitor CLI (`mervinpraison/query-monitor-cli`)

**WP-CLI package exposing Query Monitor performance, database, HTTP, PHP errors, hooks, and page-inspection diagnostics for AI coding agents and developers.**

[![CI](https://github.com/MervinPraison/query-monitor-cli/actions/workflows/ci.yml/badge.svg)](https://github.com/MervinPraison/query-monitor-cli/actions/workflows/ci.yml)
[![WordPress](https://img.shields.io/badge/WordPress-6.7%20--%207.2-blue.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%20--%208.5-purple.svg)](https://php.net/)
[![License](https://img.shields.io/badge/License-GPL--2.0--or--later-green.svg)](LICENSE)

---

## Overview

`mervinpraison/query-monitor-cli` is a first-class **WP-CLI package** (and optional WordPress plugin with REST API endpoints) that brings [Query Monitor](https://wordpress.org/plugins/query-monitor/) collectors directly to the command line with **100% pure, machine-parseable `--format=json` stdout**.

Built for:
- **AI coding agents** inspecting live WordPress sites without parsing browser panels
- **CI/CD performance gates** (query budgets, slow-query assertions, PHP error checks)
- **CLI-first WordPress development** and remote SSH debugging
- **Headless / automated diagnostics** via WP-CLI or authenticated REST API

## Requirements

- **Query Monitor plugin** (`3.16+`, fully tested on `3.20.0+`) installed and active on the target WordPress site:
  ```bash
  wp plugin install query-monitor --activate
  ```
- **WordPress** `6.7+` (tested up to `7.2`)
- **PHP** `7.4+` (tested up to `8.5`)
- **WP-CLI** `2.5+`

---

## Installation

### Recommended: Install as a WP-CLI Package (Packagist)

```bash
wp package install mervinpraison/query-monitor-cli
```

### Fallback: Install Directly from GitHub

```bash
wp package install git@github.com:MervinPraison/query-monitor-cli.git
```

Or over HTTPS:

```bash
wp package install https://github.com/MervinPraison/query-monitor-cli.git
```

### One-Off / Local Testing Without Global Install

```bash
wp --require=/path/to/query-monitor-cli/command.php qm env
```

### Optional: Install as a WordPress Plugin (for REST API Endpoints)

If you also want the `/wp-json/praison-qmcli/v1/*` REST API endpoints:

```bash
cd wp-content/plugins
git clone https://github.com/MervinPraison/query-monitor-cli.git
wp plugin install query-monitor --activate
wp plugin activate query-monitor-cli
```

---

## WP-CLI Commands

| Command | Description | Formats |
|---------|-------------|---------|
| `wp qm env` | PHP, WordPress, and Database environment diagnostics | `table`, `json`, `yaml`, `csv` |
| `wp qm db [<command>...]` | Database query monitoring with slow-query filtering | `table`, `json`, `csv` |
| `wp qm profile [<command>...]` | Execution time, peak memory, and DB query profiling | `table`, `json` |
| `wp qm http [<command>...]` | Outbound WordPress HTTP API request monitoring | `table`, `json` |
| `wp qm hooks [<command>...]` | Fired WordPress actions & filters | `table`, `json` |
| `wp qm errors [<command>...]` | PHP errors, warnings, notices, and deprecations | `table`, `json` |
| `wp qm inspect` | Full multi-collector inspection for a post, slug, or target URL | `table`, `json` |

> **Pure JSON Stdout Guarantee:** Passing `--format=json` on any `wp qm` subcommand emits **only** valid JSON on stdout—no summary banners and no `Success:` lines—so output pipes cleanly into `jq` or `python3 -m json.tool`.

---

## Usage & Clean JSON Output Examples

### 1. Environment Information (`wp qm env`)

```bash
wp qm env
wp qm env --format=json | jq .
wp qm env --format=yaml
wp qm env --format=csv
```

Example `wp qm env --format=json` output:

```json
{
    "php": {
        "version": "8.5.1",
        "memory_limit": "512M",
        "max_execution_time": "0"
    },
    "wordpress": {
        "version": "7.2",
        "multisite": false
    },
    "database": {
        "extension": "mysqli",
        "server": "12.1.2-MariaDB",
        "version": "12.1.2-MariaDB",
        "database": "test"
    }
}
```

### 2. Database Queries (`wp qm db`)

```bash
# Inspect queries in current WP load
wp qm db
wp qm db --format=json | python3 -m json.tool

# Monitor queries executed by a WP-CLI command
wp qm db post list --format=json | jq 'length'

# Show only slow queries above threshold (seconds)
wp qm db post list --slow-only --threshold=0.05 --format=json
```

Example `wp qm db post list --format=json` output:

```json
[
    {
        "index": 1,
        "time": 0.0004,
        "type": "SELECT",
        "caller": "WP_Query->get_posts()",
        "component": "Core",
        "sql": "SELECT SQL_CALC_FOUND_ROWS wp_posts.ID FROM wp_posts WHERE 1=1 LIMIT 0, 10"
    }
]
```

### 3. Performance Profile (`wp qm profile`)

```bash
wp qm profile
wp qm profile post list --format=json | jq '{time: .execution_time, queries: .db_queries, peak: .memory_peak}'
```

Example `wp qm profile post list --format=json` output:

```json
{
    "command": "post list",
    "execution_time": 0.0412,
    "memory_peak": 35651584,
    "memory_used": 1048576,
    "memory_limit": 536870912,
    "db_queries": 14,
    "db_time": 0.0068
}
```

### 4. Inspect Post, Page, or Target URL (`wp qm inspect`)

> Note: The URL flag is `--target-url` (avoiding WP-CLI's global `--url` multisite parameter).

```bash
# Inspect by post ID
wp qm inspect --post_id=1

# Inspect by slug
wp qm inspect --slug=sample-page

# Inspect by URL path
wp qm inspect --target-url=/sample-page/

# Filter specific collectors and emit pure JSON
wp qm inspect --post_id=1 --collectors=environment,db_queries,cache,theme --format=json | jq .
```

Example `wp qm inspect --post_id=1 --collectors=db_queries,cache --format=json` output:

```json
{
    "db_queries": {
        "collector": "db_queries",
        "data": {
            "total_queries": 23,
            "total_time": 0.0041,
            "queries": []
        }
    },
    "cache": {
        "collector": "cache",
        "data": {
            "hits": 240,
            "misses": 18,
            "total": 258
        }
    }
}
```

### 5. HTTP Requests, Hooks, and PHP Errors

```bash
# Monitor outbound HTTP requests
wp qm http --format=json | jq .

# Monitor fired hooks
wp qm hooks --format=json | jq 'length'

# Monitor PHP errors
wp qm errors --format=json | jq .
```

---

## REST API Endpoints (Plugin Mode)

When activated as a WordPress plugin, authenticated users with `view_query_monitor` or `manage_options` capability can query the `praison-qmcli/v1` REST namespace (for example using WordPress Application Passwords):

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/wp-json/praison-qmcli/v1/environment` | Environment information |
| `POST` | `/wp-json/praison-qmcli/v1/database` | Database queries |
| `POST` | `/wp-json/praison-qmcli/v1/profile` | Performance profile |
| `POST` | `/wp-json/praison-qmcli/v1/http` | Outbound HTTP requests |
| `POST` | `/wp-json/praison-qmcli/v1/hooks` | WordPress hooks |
| `POST` | `/wp-json/praison-qmcli/v1/errors` | PHP errors |
| `GET` | `/wp-json/praison-qmcli/v1/inspect` | Multi-collector inspection (`post_id`, `slug`, `url`, `collectors`) |

Example:

```bash
curl -u "username:application_password" \
  "https://example.com/wp-json/praison-qmcli/v1/environment"
```

---

## Testing & Verification

```bash
# Validate Composer WP-CLI package manifest
composer validate --strict

# PHP syntax lint
find . -name '*.php' -not -path './.git/*' -not -path './vendor/*' -exec php -l {} \;

# Run standalone unit & smoke tests (no DB required)
php tests/smoke-test.php
```

---

## Changelog

### 1.0.0
- Converted into a canonical WP-CLI package (`mervinpraison/query-monitor-cli`) with `composer.json` (`type: "wp-cli-package"`) and `command.php` entrypoint.
- Renamed `wp qm inspect` flag from `--url` to `--target-url` to eliminate WP-CLI global `--url` collision warnings.
- Fixed Query Monitor `3.20.0+` `env` collector data access (`$data->php['variables']` and `$data->db['info']`) with full backwards compatibility for earlier QM `3.x` versions.
- Fixed `format_collector_data()` to read `$data->rows` (falling back to `$data->queries`), guard `is_wp_error()` on HTTP responses, restore `wp_reset_postdata()` after post context simulation, and use `wp_json_encode()` everywhere.
- Guaranteed pure, valid JSON on stdout (zero banners or `Success:` lines) when `--format=json` is used on any command.
- Added GitHub Actions CI matrix across PHP `7.4`, `8.3`, and `8.4` plus standalone smoke tests.

### 0.5.0
- Fixed issues identified in WordPress Plugin Directory review and improved code compliance.

### 0.1.0
- Initial release with WP-CLI commands (`env`, `db`, `profile`, `http`, `hooks`, `errors`, `inspect`) and REST API endpoints.

---

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
