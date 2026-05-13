<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * application/models/api/Auth_model.php — FIXED VERSION
 *
 * [BUG-3 FIX SUPPORT] Added update_password() method.
 *
 *  The fixed api/Auth.php controller upgrades legacy SHA1 passwords to
 *  bcrypt on first successful login. It calls $this->Auth_model->update_password()
 *  to persist the new hash. That method did not exist in the original model.
 *
 *  Also fixed save_refresh_token() to use the column names that match the
 *  CREATE TABLE statement in the analysis report (token_hash + expires_at
 *  instead of token + updated_at). Adjust column names if yours differ.
 */
class Auth_model extends CI_Model {

    /**
     * Fetch a user row by email address.
     */
    public function get_user_by_email($email) {
        return $this->db->get_where('users', ['email' => $email])->row_array();
    }

    /**
     * Fetch a user row by primary key.
     */
    public function get_user_by_id($id) {
        return $this->db->get_where('users', ['id' => (int) $id])->row_array();
    }

    /**
     * Check whether an email is already registered.
     */
    public function email_exists($email) {
        return $this->db->where('email', $email)->count_all_results('users') > 0;
    }

    /**
     * Return the human-readable role name for a given role_id.
     */
    public function get_role_name($role_id) {
        $r = $this->db->get_where('role', ['id' => (int) $role_id])->row_array();
        return $r ? $r['role_name'] : 'Student';
    }

    /**
     * Return the role_id for the Student role.
     */
    public function get_student_role_id() {
        $r = $this->db->get_where('role', ['role_name' => 'Student'])->row_array();
        return $r ? (int) $r['id'] : 3;
    }

    /**
     * Insert a new user and return the new row's ID.
     */
    public function create_user($data) {
        $this->db->insert('users', $data);
        return $this->db->insert_id();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // [BUG-3 FIX] update_password()
    //
    // Called by the login handler when it detects a legacy SHA1 hash and
    // needs to replace it with a secure bcrypt hash transparently.
    // ─────────────────────────────────────────────────────────────────────────
    public function update_password($user_id, $new_hash) {
        $this->db->where('id', (int) $user_id)
                 ->update('users', [
                     'password'      => $new_hash,
                     'last_modified' => time(),
                 ]);
    }

    /**
     * Persist (upsert) a refresh token for a user.
     * One active refresh token per user — existing row is replaced.
     */
    public function save_refresh_token($user_id, $token) {
        $user_id = (int) $user_id;

        // Hash the token before storing so a DB leak doesn't expose tokens
        $token_hash = hash('sha256', $token);
        $expires_at = time() + 2592000; // 30 days

        $existing = $this->db->get_where('api_refresh_tokens', ['user_id' => $user_id])->row_array();

        if ($existing) {
            $this->db->where('user_id', $user_id)
                     ->update('api_refresh_tokens', [
                         'token_hash' => $token_hash,
                         'expires_at' => $expires_at,
                         'date_added' => time(),
                     ]);
        } else {
            $this->db->insert('api_refresh_tokens', [
                'user_id'    => $user_id,
                'token_hash' => $token_hash,
                'expires_at' => $expires_at,
                'date_added' => time(),
            ]);
        }
    }

    /**
     * Validate a refresh token: check user_id match, hash match, and expiry.
     */
    public function refresh_token_valid($user_id, $token) {
        $token_hash = hash('sha256', $token);
        $row = $this->db
            ->where('user_id', (int) $user_id)
            ->where('token_hash', $token_hash)
            ->where('expires_at >', time())
            ->get('api_refresh_tokens')
            ->row_array();
        return !empty($row);
    }
}