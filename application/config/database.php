<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * database.php
 * application/config/database.php
 *
 * FIX #2.9 — db_debug and save_queries now depend on CI_ENV.
 *
 * To set the environment:
 *   - In .htaccess:         SetEnv CI_ENV production
 *   - Or in index.php:      define('ENVIRONMENT', 'production');
 *   - Development default:  define('ENVIRONMENT', 'development');
 *
 * With CI_ENV=production:
 *   db_debug    = FALSE  → SQL errors are NOT shown to users
 *   save_queries= FALSE  → query history not kept in memory (saves RAM)
 */

$active_group  = 'default';
$query_builder = TRUE;

$db['default'] = array(
    'dsn'          => '',
    'hostname'     => '127.0.0.1:3307',
    'username'     => 'root',
    'password'     => '',
    'database'     => 'dblms',
    'dbdriver'     => 'mysqli',
    'dbprefix'     => '',
    'pconnect'     => FALSE,

    // FIX #2.9 — NEVER expose DB errors/schema to end-users in production
    'db_debug'     => (ENVIRONMENT === 'development'),

    'cache_on'     => FALSE,
    'cachedir'     => '',
    'char_set'     => 'utf8mb4',
    'dbcollat'     => 'utf8mb4_unicode_ci',
    'swap_pre'     => '',
    'encrypt'      => FALSE,
    'compress'     => FALSE,
    'stricton'     => FALSE,
    'failover'     => array(),

    // FIX #2.9 — Don't accumulate all queries in memory on production
    'save_queries' => (ENVIRONMENT === 'development'),
);