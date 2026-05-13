<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Load .env file
|--------------------------------------------------------------------------
| Reads KEY=VALUE pairs from the .env file in the project root and
| exposes them via getenv().  Comment lines (#) are skipped.
*/
$_env_file = FCPATH . '.env';
if (file_exists($_env_file)) {
    foreach (file($_env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $_line) {
        $_line = trim($_line);
        if ($_line === '' || $_line[0] === '#') continue;
        if (strpos($_line, '=') !== false) {
            list($_k, $_v) = explode('=', $_line, 2);
            $_k = trim($_k);
            $_v = trim($_v);
            if (!array_key_exists($_k, $_ENV)) {
                $_ENV[$_k] = $_v;
                putenv("$_k=$_v");
            }
        }
    }
    unset($_env_file, $_line, $_k, $_v);
}

// ── Base URL ──────────────────────────────────────────────────────────────────
$config['base_url']  = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == "on") ? "https" : "http");
$config['base_url'] .= "://".$_SERVER['HTTP_HOST'];
$config['base_url'] .= str_replace(basename($_SERVER['SCRIPT_NAME']), "", $_SERVER['SCRIPT_NAME']);

$config['index_page']   = '';
$config['uri_protocol'] = 'REQUEST_URI';
$config['url_suffix']   = '';
$config['language']     = 'english';
$config['charset']      = 'UTF-8';

// ── Hooks (required for rate-limit hook) ──────────────────────────────────────
$config['enable_hooks'] = TRUE;

$config['subclass_prefix']      = 'MY_';
$config['composer_autoload']    = FALSE;
$config['permitted_uri_chars']  = 'a-z 0-9~%.:_\-';
$config['allow_get_array']      = TRUE;
$config['enable_query_strings'] = FALSE;
$config['controller_trigger']   = 'c';
$config['function_trigger']     = 'm';
$config['directory_trigger']    = 'd';
$config['log_threshold']        = 0;
$config['log_path']             = '';
$config['log_file_extension']   = '';
$config['log_file_permissions'] = 0644;
$config['log_date_format']      = 'Y-m-d H:i:s';
$config['error_views_path']     = '';
$config['cache_path'] = APPPATH . 'cache/';
$config['cache_query_string']   = FALSE;

// ── Encryption key — loaded from .env ─────────────────────────────────────────
$config['encryption_key'] = getenv('ENCRYPTION_KEY') ?: '';
// [SECURITY FIX] The old fallback 'H7sKp#9bT!fD@3zYvL6wNq' was in the zip and is now
// publicly known. Generate a new key: php -r "echo bin2hex(random_bytes(32));"
// Then set it as an environment variable: ENCRYPTION_KEY=<your 64 hex chars>
// NEVER hardcode it in this file again.

// ── Session ───────────────────────────────────────────────────────────────────
$config['sess_driver']             = 'database';
$config['sess_cookie_name']        = 'ci_session';
$config['sess_expiration']         = 7200;
$config['sess_save_path']          = 'ci_sessions';
$config['sess_match_ip']           = TRUE;    // SECURITY: bind session to client IP
$config['sess_time_to_update']     = 300;
$config['sess_regenerate_destroy'] = TRUE;    // SECURITY: destroy old session ID on regeneration

// ── Cookies ───────────────────────────────────────────────────────────────────
$config['cookie_prefix']   = '';
$config['cookie_domain']   = '';
$config['cookie_path']     = '/';
$config['cookie_secure']   = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on'); // AUTO: TRUE on HTTPS, FALSE on HTTP
$config['cookie_httponly'] = TRUE;    // SECURITY: JS cannot access cookies

// ── CSRF Protection ───────────────────────────────────────────────────────────
$config['csrf_protection']  = TRUE;   // ENABLED (was FALSE)
$config['csrf_token_name']  = 'csrf_secure_token';
$config['csrf_cookie_name'] = 'csrf_secure_cookie';
$config['csrf_expire']      = 7200;
$config['csrf_regenerate']  = FALSE;  // FALSE prevents AJAX modal token mismatch

// AJAX endpoints that post without a page reload — exclude from CSRF
// (the JS code sets X-Requested-With; they are safe same-origin calls)
$config['csrf_exclude_uris'] = array(
    // Home / frontend AJAX
    'home/handleCartItems',
    'home/handleWishList',
    'home/refreshWishList',
    'home/isLoggedIn',
    'home/rate_course',
    'home/get_course_details',
    'home/get_user_rating',
    'home/get_csrf_token',
    'home/submit_quiz',
    'home/mark_lesson_complete',
    'home/get_enrolled_to_free_course',
    // Admin lessons & sections (loaded in AJAX modals)
    'admin/lessons',
    'admin/ajax_get_sub_category',
    'admin/ajax_get_section',
    'admin/ajax_get_video_details',
    'admin/course_actions',
    // User (instructor) lessons & sections
    'user/lessons',
    'user/ajax_get_video_details',
    'user/ajax_sort_section',
    'user/ajax_sort_lesson',
    'user/ajax_sort_question',
    'user/course_actions',
    // Modal popup loader & reloader
    'modal/popup',
    'modal/reload_curriculum',
    'modal/reload_section',
    'modal/ajax_get_section',
    // Feature: Video Progress (AJAX — called every 10s during playback)
    'learning/save_video_progress',
    'learning/get_video_progress',
    'learning/check_lesson_access',
    // Feature: Forum
    'forum/post',
    'forum/reply',
    // Feature: Assignments
    'assignment/submit',
    // Feature: Notifications (AJAX polling)
    'notification/fetch',
    'notification/poll',
    'notification/mark_read',
    'notification/mark_all_read',
);

// ── Miscellaneous ─────────────────────────────────────────────────────────────
$config['compress_output']    = FALSE;
$config['time_reference']     = 'local';
$config['rewrite_short_tags'] = FALSE;
$config['proxy_ips']          = '';