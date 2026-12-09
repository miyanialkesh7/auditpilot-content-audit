# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.1] - 2026-12-09

### Security

- External link checks use `wp_safe_remote_head()` instead of `wp_remote_head()` to block server-side request forgery against localhost and private networks. The user agent no longer uses the stale `ContentAuditWP` name.
- CSV export prefixes cells beginning with `=`, `+`, `-`, `@`, tab or carriage return with a single quote (`APCA_Exporter::sanitize_csv_cell()`).
- `APCA_Admin::save_settings()` intersects submitted post types, statuses and audits with allowlists and clamps numeric thresholds to the form's min/max.
- Scan batch requests are capped at `APCA_Scanner::MAX_BATCH_SIZE` (50), de-duplicated and unslashed; admin page callbacks re-check `manage_options`; `$_GET` routing values in the export handler are sanitized.
- Removed the unused `APCA_Abstract_Audit::get_clean_content()`, which ran `do_shortcode()` on arbitrary post content.
- Added `rel="noopener noreferrer"` to `target="_blank"` links on the results page.

### Fixed

- Word counts use a Unicode-aware counter (`APCA_Abstract_Audit::count_words()`) that honours `wp_get_word_count_type()`, replacing ASCII-only `str_word_count()`.
- Old-draft detection compares `post_modified_gmt` with UTC instead of site-local time.
- Results pagination keeps the search, post type and issue type filters.
- Removed `DEFAULT ''` from the `post_title` and `message` TEXT columns so `dbDelta()` succeeds on MySQL < 8.0.13 and strict MariaDB. `DB_VERSION` is now `1.1` and `APCA_Database::maybe_upgrade()` re-runs the installer on `plugins_loaded`.
- CSV export passes the `$escape` argument to `fputcsv()` explicitly, fixing a deprecation notice on PHP 8.4+ and producing standard RFC 4180 quoting.
- `uninstall.php` removes tables and options for every sub-site on Multisite.
- The results page no longer outputs an empty Edit link when `get_edit_post_link()` returns `null`.

### Changed

- "Time ago" strings and the dashboard error/warning/notice badges are single, pluralised translatable strings.
- Translator comments name each placeholder.
- `phpcs.xml.dist` now enforces the stock-WPCS rules that Plugin Check's ruleset uses (prepared SQL, nonce verification, input validation, output escaping, development functions).
- `Tested up to` raised to 7.2; plugin header license is now `GPL-2.0-or-later`.
- Added `@since` tags and docblocks to all classes, methods and constants, plus inline comments on the scoring and query-building logic.

## [1.0.2] - 2026-07-31

### Security

- Rewrote the `DROP TABLE` statements in `APCA_Database::drop_tables()` and `uninstall.php` to use `$wpdb->prepare()` with `%i` identifier placeholders instead of raw string interpolation.

### Fixed

- Eliminated an N+1 query pattern in `APCA_Database::get_score_data()`: category scores are now computed from a single grouped query instead of one query per category.

### Added

- Multisite compatibility: plugin tables are now created automatically on new sub-sites via `wp_initialize_site`.
- Accessible labels (`aria-label`) on the results page search input and settings page checkboxes.

### Changed

- Renamed the plugin to "AuditPilot – Smart Content Audit" (dropped "for WordPress") to comply with WordPress.org trademark guidelines.
- Corrected the readme license identifier to the SPDX form `GPL-2.0-or-later`.
- Excluded `.wordpress-org/` from release builds via `.distignore`.

## [1.0.1] - 2026-07-20

### Changed

- Increased minimum required PHP version from 7.4 to 8.1 (plugin header, readme.txt, composer.json, and PHPCompatibilityWP baseline).

### Added

- CI/CD: PHPCS (WordPress Coding Standards), PHPStan static analysis, PHPUnit across PHP 8.1-8.5, PHPCompatibilityWP, Composer Audit, CodeQL, and an automated release workflow.
- Full docblock coverage (file, class, and function level) across the codebase.
- `composer.json` with dev tooling, `phpcs.xml.dist`, `phpstan.neon`, and an initial PHPUnit test.
- LICENSE, CONTRIBUTING.md, CODE_OF_CONDUCT.md, SECURITY.md, PR template, CODEOWNERS, dependabot config, .editorconfig, .gitattributes.

### Fixed

- Various WordPress Coding Standards violations (0 errors, down from 238) and PHPStan findings (0 errors, down from 6): int-to-string casts before `esc_html()`/`esc_attr()`, Yoda conditions, short ternaries, a `current_time()` deprecated-argument pattern, and a `count()` call hoisted out of a loop condition.

### Internal

- Renamed 11 class files to match the WordPress `class-{name}.php` naming convention.

## [1.0.0] - 2026-07-01

### Added

- Initial release.
