# Query Monitor CLI (`mervinpraison/query-monitor-cli`)

WP-CLI package (and optional WordPress plugin with REST API endpoints) exposing Query Monitor diagnostics for developers and AI coding agents.

## Structure

- `composer.json` — WP-CLI package manifest (`type: "wp-cli-package"`, autoloads `command.php`)
- `command.php` — Canonical WP-CLI package entrypoint (`wp qm`)
- `query-monitor-cli.php` — Optional WordPress plugin entrypoint (delegates WP-CLI registration to `command.php` and boots REST API)
- `includes/class-praison-qmcli-base.php` — Abstract base class and QM 3.20.0+ / legacy 3.x data normalization helpers
- `includes/class-praison-qmcli-commands.php` — WP-CLI command implementations (`wp qm`)
- `includes/class-praison-qmcli-rest-api.php` — REST API endpoint registrations (`praison-qmcli/v1`)
- `tests/smoke-test.php` — Standalone PHP 7.4–8.5 unit/smoke tests
- `uninstall.php` — Cleanup on uninstall (no-op)
- `readme.txt` — WordPress readme

## Naming Conventions

- **Composer package**: `mervinpraison/query-monitor-cli`
- **Constants prefix**: `PRAISON_QMCLI_`
- **Functions prefix**: `praison_qmcli_`
- **Class prefix**: `Praison_QMCLI_`
- **REST namespace**: `praison-qmcli/v1`

## Verification

```bash
composer validate --strict
find . -name "*.php" -not -path "./.git/*" -not -path "./vendor/*" -exec php -l {} \;
php tests/smoke-test.php
```

Live test against a WordPress site with Query Monitor activated:

```bash
wp --path=/path/to/wordpress --require=./command.php qm env
wp --path=/path/to/wordpress --require=./command.php qm env --format=json | python3 -m json.tool
wp --path=/path/to/wordpress --require=./command.php qm db --format=json | python3 -m json.tool
wp --path=/path/to/wordpress --require=./command.php qm inspect --help
```
