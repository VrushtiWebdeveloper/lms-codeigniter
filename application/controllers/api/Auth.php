<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'controllers/api/Base_api.php';

/**
 * application/controllers/api/Auth.php — FIXED VERSION
 *
 * [BUG-3 FIX] SHA1 replaced with bcrypt (password_hash / password_verify)
 *  throughout both login and registration.
 *
 *  ORIGINAL BUGS:
 *   - login_post()    used sha1($password) for comparison  → insecure
 *   - register_post() stored sha1($pw) as the password     → insecure
 *
 *  SHA1 is a broken cryptographic hash. Rainbow tables can crack SHA1
 *  hashes in seconds. bcrypt with PASSWORD_BCRYPT is the PHP standard.
 *
 *  MIGRATION NOTE:
 *   Users registered through the API while the old code was live will have
 *   SHA1 passwords in the database. The login handler below automatically
 *   upgrades a matching SHA1 password to bcrypt on first successful login —
 *   the same pattern already used in application/controllers/Login.php.
 *   No manual DB migration is required.
 */
class Auth extends Base_api {

    public function __construct() {
        parent::__construct();
        $this->load->model('api/Auth_model');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/auth/login
    // ─────────────────────────────────────────────────────────────────────────
    public function login_post() {
        $body     = $this->json_body();
        $email    = trim($body['email']    ?? '');
        $password = trim($body['password'] ?? '');

        if (empty($email) || empty($password)) {
            api_response(422, 'Email and password required');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            api_response(422, 'Invalid email');
        }

        $user = $this->Auth_model->get_user_by_email($email);
        if (!$user) {
            api_response(401, 'Invalid credentials');
        }

        // ── [BUG-3 FIX] Password verification ────────────────────────────────
        $password_ok = FALSE;

        if (password_verify($password, $user['password'])) {
            // Modern bcrypt hash — accept immediately
            $password_ok = TRUE;

        } elseif (strlen($user['password']) === 40 && $user['password'] === sha1($password)) {
            // Legacy SHA1 hash — accept AND upgrade to bcrypt transparently
            $password_ok = TRUE;
            $new_hash    = password_hash($password, PASSWORD_BCRYPT);
            $this->Auth_model->update_password($user['id'], $new_hash);

        }

        if (!$password_ok) {
            api_response(401, 'Invalid credentials');
        }
        // ─────────────────────────────────────────────────────────────────────

        if ((int) $user['status'] !== 1) {
            api_response(403, 'Account inactive');
        }

        $role          = $this->Auth_model->get_role_name($user['role_id']);
        $access_token  = generate_jwt($user['id'], $role, $this->jwt_secret, 3600);
        $refresh_token = generate_jwt($user['id'], $role, $this->jwt_secret, 2592000);
        $this->Auth_model->save_refresh_token($user['id'], $refresh_token);

        $this->respond([
            'user'          => [
                'id'         => (int) $user['id'],
                'first_name' => $user['first_name'],
                'last_name'  => $user['last_name'],
                'email'      => $user['email'],
                'role'       => $role,
            ],
            'access_token'  => $access_token,
            'refresh_token' => $refresh_token,
            'expires_in'    => 3600,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/auth/register
    // ─────────────────────────────────────────────────────────────────────────
    public function register_post() {
        $body = $this->json_body();
        $fn   = trim($body['first_name'] ?? '');
        $ln   = trim($body['last_name']  ?? '');
        $em   = trim($body['email']      ?? '');
        $pw   = trim($body['password']   ?? '');

        if (empty($fn) || empty($ln) || empty($em) || empty($pw)) {
            api_response(422, 'All fields required');
        }
        if (!filter_var($em, FILTER_VALIDATE_EMAIL)) {
            api_response(422, 'Invalid email');
        }
        if (strlen($pw) < 6) {
            api_response(422, 'Password must be at least 6 characters');
        }
        if ($this->Auth_model->email_exists($em)) {
            api_response(409, 'Email already registered');
        }

        // ── [BUG-3 FIX] Hash with bcrypt, not SHA1 ───────────────────────────
        $hashed_password = password_hash($pw, PASSWORD_BCRYPT);
        // ─────────────────────────────────────────────────────────────────────

        $user_id = $this->Auth_model->create_user([
            'first_name'        => $fn,
            'last_name'         => $ln,
            'email'             => $em,
            'password'          => $hashed_password,       // bcrypt hash
            'role_id'           => $this->Auth_model->get_student_role_id(),
            'status'            => 1,
            'date_added'        => time(),
            'last_modified'     => time(),
            'social_links'      => json_encode(['facebook' => '', 'twitter' => '', 'linkedin' => '']),
            'verification_code' => bin2hex(random_bytes(16)), // secure random token
        ]);

        if (!$user_id) {
            api_response(500, 'Registration failed');
        }

        $this->respond([
            'user'         => [
                'id'         => (int) $user_id,
                'first_name' => $fn,
                'last_name'  => $ln,
                'email'      => $em,
                'role'       => 'Student',
            ],
            'access_token' => generate_jwt($user_id, 'Student', $this->jwt_secret, 3600),
            'expires_in'   => 3600,
        ], 201, 'Registration successful');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // POST /api/auth/refresh
    // ─────────────────────────────────────────────────────────────────────────
    public function refresh_post() {
        $body  = $this->json_body();
        $token = $body['refresh_token'] ?? '';

        if (empty($token)) {
            api_response(422, 'Refresh token required');
        }

        $data = jwt_decode($token, $this->jwt_secret);
        if (!$data) {
            api_response(401, 'Invalid or expired token');
        }

        if (!$this->Auth_model->refresh_token_valid($data['sub'], $token)) {
            api_response(401, 'Token revoked');
        }

        $user = $this->Auth_model->get_user_by_id($data['sub']);
        if (!$user) {
            api_response(404, 'User not found');
        }

        $role = $this->Auth_model->get_role_name($user['role_id']);
        $this->respond([
            'access_token' => generate_jwt($user['id'], $role, $this->jwt_secret, 3600),
            'expires_in'   => 3600,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GET /api/auth/me
    // ─────────────────────────────────────────────────────────────────────────
    public function me_get() {
        $auth = $this->require_auth();
        $user = $this->Auth_model->get_user_by_id($auth['sub']);
        if (!$user) {
            api_response(404, 'User not found');
        }
        $this->respond([
            'id'         => (int) $user['id'],
            'first_name' => $user['first_name'],
            'last_name'  => $user['last_name'],
            'email'      => $user['email'],
            'role'       => $this->Auth_model->get_role_name($user['role_id']),
        ]);
    }
}