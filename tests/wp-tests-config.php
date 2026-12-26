<?php
/**
 * WordPress configuration for the tests. The database is wiped on every run.
 *
 * @package Onix_Book_Manager
 */

define( 'ABSPATH', __DIR__ . '/tmp/wordpress/' );
define( 'DB_NAME', getenv( 'WP_DB_NAME' ) ?: 'obm_tests' );
define( 'DB_USER', getenv( 'WP_DB_USER' ) ?: 'root' );
define( 'DB_PASSWORD', getenv( 'WP_DB_PASSWORD' ) ?: '' );
define( 'DB_HOST', getenv( 'WP_DB_HOST' ) ?: '127.0.0.1' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
define( 'WP_DEBUG', true );
define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Test Forlag' );
define( 'WP_PHP_BINARY', 'php' );

$table_prefix = 'wptests_';
