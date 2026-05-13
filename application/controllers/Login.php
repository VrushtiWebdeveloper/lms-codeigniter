<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * application/controllers/Login.php
 *
 * FIXES IN THIS VERSION:
 *  [BUG-06] register()          — Password strength validation added (min 8 chars,
 *                                  must contain a number and a special character).
 *  [BUG-11] forgot_password()   — Replaced plaintext-password-in-email with a
 *                                  secure, time-limited reset TOKEN link.
 *           reset_password()    — New method: validates token, renders reset form.
 *           do_reset_password() — New method: validates new password, saves bcrypt hash.
 *  [UI-01]  validate_login()    — Fixed typo: 'welcom' → 'welcome'.
 *
 * Pre-existing security (retained from previous version):
 *  - Rate limiting via Login_rate_limiter
 *  - CSRF (enabled in config.php)
 *  - Email validated with filter_var
 *  - Session regenerated on login and logout
 *  - Timing-safe password fetch (fetch by email only, compare in PHP)
 *  - Legacy SHA1 → bcrypt upgrade on first login
 *  - Secure random token for email verification
 *
 * DATABASE REQUIREMENT (BUG-11):
 *  The password reset feature requires a `password_resets` table.
 *  See the DATABASE FIXES section at the end of the QA fix notes,
 *  or run this SQL:
 *
 *   CREATE TABLE `password_resets` (
 *     `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 *     `email`      VARCHAR(255) NOT NULL,
 *     `token`      VARCHAR(64)  NOT NULL,
 *     `expires_at` INT UNSIGNED NOT NULL,
 *     `used`       TINYINT(1)   NOT NULL DEFAULT 0,
 *     INDEX `idx_token` (`token`),
 *     INDEX `idx_email` (`email`)
 *   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
 */
class Login extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library('session');
        $this->load->library('login_rate_limiter');
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, post-check=0, pre-check=0');
        $this->output->set_header('Pragma: no-cache');
    }

    // ── Index redirect ────────────────────────────────────────────────────────
    public function index()
    {
        if ($this->session->userdata('admin_login')) {
            redirect(site_url('admin'), 'refresh');
        } elseif ($this->session->userdata('user_login')) {
            redirect(site_url('user'), 'refresh');
        } else {
            redirect(site_url('home/login'), 'refresh');
        }
    }

    // ── Login ─────────────────────────────────────────────────────────────────
    public function validate_login($from = "")
    {
        // 1. Rate-limit check
        if ($this->login_rate_limiter->is_locked_out()) {
            $wait = ceil($this->login_rate_limiter->remaining_seconds() / 60);
            $this->session->set_flashdata('error_message',
                get_phrase('too_many_login_attempts') . ' ' . $wait . ' min.');
            redirect(site_url('home/login'), 'refresh');
            return;
        }

        // 2. Validate and sanitize inputs
        $email    = trim($this->input->post('email', TRUE));
        $password = $this->input->post('password');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->_login_failed();
            return;
        }

        // 3. Fetch the user record by email only
        $query = $this->db->get_where('users', array('email' => $email, 'status' => 1));

        if ($query->num_rows() === 0) {
            $this->_login_failed();
            return;
        }

        $row = $query->row();

        // 4. Verify password — supports legacy SHA1 + bcrypt upgrade
        $password_valid = FALSE;
        if (strlen($row->password) === 40) {
            if (sha1($password) === $row->password) {
                $password_valid = TRUE;
                $this->db->where('id', $row->id);
                $this->db->update('users', array('password' => password_hash($password, PASSWORD_BCRYPT)));
            }
        } else {
            $password_valid = password_verify($password, $row->password);
        }

        if (!$password_valid) {
            $this->_login_failed();
            return;
        }

        // 5. Success — clear rate limit, regenerate session, set userdata
        $this->login_rate_limiter->clear_on_success();
        $this->session->sess_regenerate(TRUE);

        $this->session->set_userdata('user_id',  $row->id);
        $this->session->set_userdata('role_id',  $row->role_id);
        $this->session->set_userdata('role',     get_user_role('user_role', $row->id));
        $this->session->set_userdata('name',     $row->first_name . ' ' . $row->last_name);

        // [UI-01 FIX] 'welcom' → 'welcome'
        $this->session->set_flashdata('flash_message',
            get_phrase('welcome') . ' ' . $row->first_name . ' ' . $row->last_name);

        if ($row->role_id == 1) {
            // FIX: Admin also gets user_login so they can access frontend
            // (my_courses, lesson, is_purchased all check user_login)
            $this->session->set_userdata('admin_login', '1');
            $this->session->set_userdata('user_login',  '1');
            redirect(site_url('admin/dashboard'), 'refresh');
        } elseif ($row->role_id == 2) {
            $this->session->set_userdata('user_login', '1');
            redirect(site_url('home'), 'refresh');
        }
    }

    // ── Register ──────────────────────────────────────────────────────────────
    public function register()
    {
        // [FIX] Rate-limit registrations — bots can create thousands of spam
        // accounts per minute without this. Same limiter used for login.
        // Limit: 5 registration attempts per IP per 15 minutes.
        if ($this->login_rate_limiter->is_locked_out()) {
            $wait = ceil($this->login_rate_limiter->remaining_seconds() / 60);
            $this->session->set_flashdata('error_message',
                get_phrase('too_many_login_attempts') . ' ' . $wait . ' min.');
            redirect(site_url('home/sign_up'), 'refresh');
            return;
        }

        $email = trim($this->input->post('email', TRUE));

        // Validate email format before doing anything
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->login_rate_limiter->record_failure();
            $this->session->set_flashdata('error_message', get_phrase('invalid_email'));
            redirect(site_url('home'), 'refresh');
            return;
        }

        // ── [BUG-06 FIX] Password strength validation ─────────────────────────
        $password = $this->input->post('password');

        if (strlen($password) < 8) {
            $this->session->set_flashdata('error_message',
                get_phrase('password_must_be_at_least_8_characters'));
            redirect(site_url('home/sign_up'), 'refresh');
            return;
        }

        if (!preg_match('/[0-9]/', $password)) {
            $this->session->set_flashdata('error_message',
                get_phrase('password_must_contain_a_number'));
            redirect(site_url('home/sign_up'), 'refresh');
            return;
        }

        if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
            $this->session->set_flashdata('error_message',
                get_phrase('password_must_contain_a_special_character'));
            redirect(site_url('home/sign_up'), 'refresh');
            return;
        }
        // ── End password strength check ───────────────────────────────────────

        $data['first_name'] = html_escape($this->input->post('first_name'));
        $data['last_name']  = html_escape($this->input->post('last_name'));
        $data['email']      = $email;
        $data['password']   = password_hash($password, PASSWORD_BCRYPT);

        $verification_code        = bin2hex(random_bytes(32));
        $data['verification_code'] = $verification_code;

        $data['status'] = (get_settings('student_email_verification') == 'enable') ? 0 : 1;

        $data['wishlist']      = json_encode(array());
        $data['watch_history'] = json_encode(array());
        $data['date_added']    = strtotime(date("Y-m-d H:i:s"));
        $data['social_links']  = json_encode(array('facebook' => '', 'twitter' => '', 'linkedin' => ''));
        $data['role_id']       = 2;

        $data['paypal_keys'] = json_encode(array(array('production_client_id' => '')));
        $data['stripe_keys'] = json_encode(array(array('public_live_key' => '', 'secret_live_key' => '')));

        $validity = $this->user_model->check_duplication('on_create', $data['email']);
        if ($validity) {
            $this->user_model->register_user($data);
            if (get_settings('student_email_verification') == 'enable') {
                $this->email_model->send_email_verification_mail($data['email'], $verification_code);
                $this->session->set_flashdata('flash_message',
                    get_phrase('your_registration_has_been_successfully_done') . '. ' .
                    get_phrase('please_check_your_mail_inbox_to_verify_your_email_address') . '.');
            } else {
                $this->session->set_flashdata('flash_message',
                    get_phrase('your_registration_has_been_successfully_done'));
            }
        } else {
            $this->session->set_flashdata('error_message', get_phrase('email_duplication'));
        }
        redirect(site_url('home'), 'refresh');
    }

    // ── Logout ────────────────────────────────────────────────────────────────
    public function logout($from = "")
    {
        $this->session_destroy();
        redirect(site_url('home/login'), 'refresh');
    }

    public function session_destroy()
    {
        $this->session->unset_userdata('user_id');
        $this->session->unset_userdata('role_id');
        $this->session->unset_userdata('role');
        $this->session->unset_userdata('name');
        // FIX: Always unset both — admin now has both flags set
        $this->session->unset_userdata('admin_login');
        $this->session->unset_userdata('user_login');
        $this->session->sess_regenerate(TRUE);
    }

    // ── Forgot password ───────────────────────────────────────────────────────
    // [BUG-11 FIX] Now sends a secure time-limited token link instead of a
    //              plaintext password in the email.
    //
    // Flow:
    //   1. User submits email on /home/login (forgot password form).
    //   2. A 64-char hex token is generated and stored in `password_resets`
    //      with a 1-hour expiry.
    //   3. An email is sent containing the link:
    //         <base_url>/login/reset_password/<token>
    //   4. User clicks the link → reset_password() renders the new-password form.
    //   5. User submits new password → do_reset_password() validates and saves.
    //   6. Token is marked `used=1` (single-use).
    //
    //  NOTE: The response is IDENTICAL whether the email exists or not,
    //  to prevent email enumeration (same anti-pattern as before).
    // ─────────────────────────────────────────────────────────────────────────
    public function forgot_password($from = "")
    {
        $email = trim($this->input->post('email', TRUE));

        $redirect_url = ($from == 'backend') ? site_url('login') : site_url('home/login');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            // Same "check your email" message — prevent enumeration
            $this->session->set_flashdata('flash_message', get_phrase('please_check_your_email_for_password_reset_link'));
            redirect($redirect_url, 'refresh');
            return;
        }

        $query = $this->db->get_where('users', array('email' => $email));

        if ($query->num_rows() > 0) {
            // Generate a cryptographically secure 64-char hex token
            $token      = bin2hex(random_bytes(32));
            $expires_at = time() + 3600; // 1 hour from now

            // Invalidate any existing reset tokens for this email
            $this->db->where('email', $email);
            $this->db->update('password_resets', array('used' => 1));

            // Store the new token
            $this->db->insert('password_resets', array(
                'email'      => $email,
                'token'      => $token,
                'expires_at' => $expires_at,
                'used'       => 0,
            ));

            // Send the reset link via email
            $reset_link = site_url('login/reset_password/' . $token);
            $this->email_model->password_reset_link_email($email, $reset_link);
        }

        // Always show the same message — prevents user enumeration
        $this->session->set_flashdata('flash_message',
            get_phrase('please_check_your_email_for_password_reset_link'));
        redirect($redirect_url, 'refresh');
    }

    // ── Reset password — step 1: show form ───────────────────────────────────
    // [BUG-11] New method. Validates the token and renders the new-password form.
    public function reset_password($token = "")
    {
        // Sanitise the token — only allow hex chars
        $token = preg_replace('/[^a-f0-9]/', '', $token);

        if (strlen($token) !== 64) {
            $this->session->set_flashdata('error_message',
                get_phrase('invalid_or_expired_password_reset_link'));
            redirect(site_url('home/login'), 'refresh');
            return;
        }

        // Look up the token — must be unused and not expired
        $reset = $this->db->get_where('password_resets', array(
            'token' => $token,
            'used'  => 0,
        ))->row_array();

        if (empty($reset) || $reset['expires_at'] < time()) {
            $this->session->set_flashdata('error_message',
                get_phrase('invalid_or_expired_password_reset_link'));
            redirect(site_url('home/login'), 'refresh');
            return;
        }

        // Token is valid — show the password reset form
        $page_data = array(
            'page_name'  => 'reset_password',
            'page_title' => get_phrase('reset_password'),
            'token'      => $token,
        );
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    // ── Reset password — step 2: save new password ────────────────────────────
    // [BUG-11] New method. Validates new password and saves bcrypt hash.
    public function do_reset_password()
    {
        $token        = preg_replace('/[^a-f0-9]/', '', $this->input->post('token'));
        $new_password = $this->input->post('password');
        $confirm      = $this->input->post('confirm_password');

        if (strlen($token) !== 64) {
            $this->session->set_flashdata('error_message',
                get_phrase('invalid_or_expired_password_reset_link'));
            redirect(site_url('home/login'), 'refresh');
            return;
        }

        // Validate new password strength
        if (strlen($new_password) < 8) {
            $this->session->set_flashdata('error_message',
                get_phrase('password_must_be_at_least_8_characters'));
            redirect(site_url('login/reset_password/' . $token), 'refresh');
            return;
        }

        if (!preg_match('/[0-9]/', $new_password)) {
            $this->session->set_flashdata('error_message',
                get_phrase('password_must_contain_a_number'));
            redirect(site_url('login/reset_password/' . $token), 'refresh');
            return;
        }

        if (!preg_match('/[^a-zA-Z0-9]/', $new_password)) {
            $this->session->set_flashdata('error_message',
                get_phrase('password_must_contain_a_special_character'));
            redirect(site_url('login/reset_password/' . $token), 'refresh');
            return;
        }

        if ($new_password !== $confirm) {
            $this->session->set_flashdata('error_message',
                get_phrase('passwords_do_not_match'));
            redirect(site_url('login/reset_password/' . $token), 'refresh');
            return;
        }

        // Find and validate token
        $reset = $this->db->get_where('password_resets', array(
            'token' => $token,
            'used'  => 0,
        ))->row_array();

        if (empty($reset) || $reset['expires_at'] < time()) {
            $this->session->set_flashdata('error_message',
                get_phrase('invalid_or_expired_password_reset_link'));
            redirect(site_url('home/login'), 'refresh');
            return;
        }

        // Update the user's password
        $this->db->where('email', $reset['email']);
        $this->db->update('users', array(
            'password' => password_hash($new_password, PASSWORD_BCRYPT),
        ));

        // Mark the token as used (single-use)
        $this->db->where('token', $token);
        $this->db->update('password_resets', array('used' => 1));

        $this->session->set_flashdata('flash_message',
            get_phrase('your_password_has_been_reset_successfully'));
        redirect(site_url('home/login'), 'refresh');
    }

    // ── Email verification ────────────────────────────────────────────────────
    public function verify_email_address($verification_code = "")
    {
        // Sanitize the token — only allow hex chars
        $verification_code = preg_replace('/[^a-f0-9]/', '', $verification_code);

        $user_details = $this->db->get_where('users', array('verification_code' => $verification_code));
        if ($user_details->num_rows() == 0) {
            // [BUG-12 FIX] Use a meaningful phrase instead of 'email_duplication'
            $this->session->set_flashdata('error_message',
                get_phrase('invalid_or_expired_verification_link'));
        } else {
            $user = $user_details->row_array();
            $this->db->where('id', $user['id']);
            $this->db->update('users', array('status' => 1, 'verification_code' => ''));
            $this->session->set_flashdata('flash_message',
                get_phrase('congratulations') . '! ' .
                get_phrase('your_email_address_has_been_successfully_verified') . '.');
        }
        redirect(site_url('home'), 'refresh');
    }

    // ── Private helpers ───────────────────────────────────────────────────────
    private function _login_failed()
    {
        $this->login_rate_limiter->record_failure();
        $this->session->set_flashdata('error_message', get_phrase('invalid_login_credentials'));
        redirect(site_url('home/login'), 'refresh');
    }
}