<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * application/controllers/api/Base_api.php
 *
 * FIXES IN THIS VERSION:
 *  [BUG-03] JWT secret — now requires JWT_SECRET to be set in the environment
 *           AND to not be the known placeholder value. If the secret is missing
 *           or is still the default, the API shuts down with a 500 error
 *           (in production) or a clear error message (in development) instead
 *           of silently using a publicly-known secret that allows anyone to
 *           forge valid JWT tokens for any user.
 *
 * Pre-existing security (retained):
 *  - CORS restricted to allowlisted origins (not *)
 *  - Vary: Origin header for CDN safety
 *  - Per-IP rate limiting (file-cache based; upgrade to Redis for multi-node)
 *
 * YOUR SECRET GOES IN .env ONLY — never paste it into this PHP file:
 *   JWT_SECRET=9d0f39279d0c7a761286f28322991331da159782066abe43195747e1d7e50122
 */
class Base_api extends CI_Controller {

    protected $jwt_secret;
    protected $auth_user = null;

    /**
     * Placeholder values that must NEVER be used in production.
     * If JWT_SECRET matches any of these, the API will refuse to start.
     */
    private static $FORBIDDEN_JWT_SECRETS = [
        'CHANGE_THIS_TO_64_CHAR_SECRET',
        'REPLACE_WITH_64_HEX_CHAR_OUTPUT_OF_PHP_RANDOM_BYTES_32_HERE000000',
        '',
    ];

    public function __construct() {
        parent::__construct();

        // ── [BUG-03 FIX] Validate JWT secret before doing anything ────────────
        // The secret is read from your .env file via getenv().
        // Your .env must contain this line:
        //   JWT_SECRET=9d0f39279d0c7a761286f28322991331da159782066abe43195747e1d7e50122
        $secret = getenv('JWT_SECRET');

        if (in_array($secret, self::$FORBIDDEN_JWT_SECRETS, TRUE)) {
            if (ENVIRONMENT === 'development') {
                show_error(
                    'SECURITY CONFIGURATION ERROR: JWT_SECRET is not set or is still '
                    . 'using a placeholder value. '
                    . 'Make sure your .env file contains JWT_SECRET with your '
                    . '64-character hex value, and that index.php is loading the .env file.',
                    500
                );
            } else {
                // Production: never reveal config details in the error message
                log_message('error', 'CRITICAL: JWT_SECRET is not configured correctly. API disabled.');
                show_error('Service temporarily unavailable.', 500);
            }
            return;
        }

        $this->jwt_secret = $secret;
        // ── End BUG-03 fix ────────────────────────────────────────────────────

        $this->load->helper(['jwt', 'url']);
        $this->load->database();
        $this->output->set_content_type('application/json');

        $this->_cors();
        $this->_rate_limit();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Auth helpers
    // ─────────────────────────────────────────────────────────────────────────

    protected function require_auth() {
        $this->auth_user = verify_jwt($this->jwt_secret);
        return $this->auth_user;
    }

    protected function require_role($role) {
        $user = $this->require_auth();
        if (strtolower($user['role']) !== strtolower($role)) {
            api_response(403, 'Forbidden');
        }
        return $user;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Response helper
    // ─────────────────────────────────────────────────────────────────────────

    protected function respond($data, $status = 200, $message = 'Success') {
        api_response($status, $message, $data);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Request body parser
    // ─────────────────────────────────────────────────────────────────────────

    protected function json_body() {
        $raw  = file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            api_response(400, 'Invalid JSON body');
        }
        return $data ?? [];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CORS — restrict to known origins
    // ─────────────────────────────────────────────────────────────────────────

    private function _cors() {
        // ── CONFIGURE: list every domain that is allowed to call your API ──────
        $allowed_origins = [
            base_url(),                          // same site (auto-detected)
            // 'https://yourapp.com',            // production front-end
            // 'https://app.yourapp.com',        // SPA sub-domain
            // 'http://localhost:3000',           // local Vue/React dev server
        ];

        // Normalise: strip trailing slash for comparison
        $allowed_origins = array_map(function($o) { return rtrim($o, '/'); }, $allowed_origins);

        $origin = isset($_SERVER['HTTP_ORIGIN']) ? rtrim($_SERVER['HTTP_ORIGIN'], '/') : '';

        if (in_array($origin, $allowed_origins, true)) {
            // Reflect the specific origin — never echo '*' for credentialed requests
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
        }
        // If origin is not in the allowlist, we deliberately omit the header
        // so the browser blocks the request.

        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Allow-Credentials: true');

        // Respond immediately to pre-flight requests
        if ($this->input->server('REQUEST_METHOD') === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Rate limiter — 100 requests per IP per 60 seconds (file-cache based)
    // NOTE: Upgrade to Redis/Memcached cache driver for multi-server deployments.
    // ─────────────────────────────────────────────────────────────────────────

    private function _rate_limit($limit = 100, $window = 60) {
        $key = 'rl_' . md5($this->input->ip_address());
        $this->load->driver('cache', ['adapter' => 'file']);
        $count = $this->cache->get($key);
        if ($count === FALSE) {
            $count = 0;
        }
        if ($count >= $limit) {
            api_response(429, 'Too Many Requests');
        }
        $this->cache->save($key, $count + 1, $window);
    }
}