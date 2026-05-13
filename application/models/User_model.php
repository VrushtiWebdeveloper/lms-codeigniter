<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * User_model.php
 * application/models/User_model.php
 *
 * FIXES APPLIED:
 *  #1.1  — SHA-1 → bcrypt for add_user(), update_account_settings(), change_password()
 *  #1.3  — unlock_screen_by_password() fetch-first, verify in PHP (supports legacy SHA-1 + new bcrypt)
 *  #2.3  — biography sanitised with strip_tags() on input
 *  #4.4  — Cache headers removed from model constructor (moved to MY_Controller)
 */
class User_model extends CI_Model
{
    function __construct()
    {
        parent::__construct();
        $this->load->library('secure_uploader');
        // FIX #4.4 — headers removed; set once in Admin_Controller/User_Controller base
    }

    public function get_admin_details()
    {
        return $this->db->get_where('users', array('role_id' => 1));
    }

    public function get_user($user_id = 0)
    {
        if ($user_id > 0) {
            $this->db->where('id', $user_id);
        }
        $this->db->where('role_id', 2);
        return $this->db->get('users');
    }

    public function get_all_user($user_id = 0)
    {
        if ($user_id > 0) {
            $this->db->where('id', $user_id);
        }
        return $this->db->get('users');
    }

    public function add_user()
    {
        $validity = $this->check_duplication('on_create', $this->input->post('email'));
        if ($validity == false) {
            $this->session->set_flashdata('error_message', get_phrase('email_duplication'));
        } else {
            $data['first_name'] = html_escape($this->input->post('first_name'));
            $data['last_name']  = html_escape($this->input->post('last_name'));
            $data['email']      = html_escape($this->input->post('email'));

            // FIX #1.1 — bcrypt instead of SHA-1
            $raw_password       = $this->input->post('password');
            $data['password']   = password_hash($raw_password, PASSWORD_BCRYPT, ['cost' => 12]);

            $social_link['facebook'] = html_escape($this->input->post('facebook_link'));
            $social_link['twitter']  = html_escape($this->input->post('twitter_link'));
            $social_link['linkedin'] = html_escape($this->input->post('linkedin_link'));
            $data['social_links']    = json_encode($social_link);

            // FIX #2.3 — strip script tags from biography; allow safe formatting tags only
            $raw_bio           = $this->input->post('biography');
            $allowed_bio_tags  = '<p><br><strong><em><ul><ol><li><a>';
            $data['biography'] = strip_tags($raw_bio, $allowed_bio_tags);

            $data['role_id']       = 2;
            $data['date_added']    = strtotime(date("Y-m-d H:i:s"));
            $data['wishlist']      = json_encode(array());
            $data['watch_history'] = json_encode(array());
            $data['status']        = 1;

            // Add paypal keys
            $paypal_info = array();
            $paypal['production_client_id'] = html_escape($this->input->post('paypal_client_id'));
            array_push($paypal_info, $paypal);
            $data['paypal_keys'] = json_encode($paypal_info);

            // Add Stripe keys
            $stripe_info = array();
            $stripe_keys = array(
                'public_live_key' => html_escape($this->input->post('stripe_public_key')),
                'secret_live_key' => html_escape($this->input->post('stripe_secret_key'))
            );
            array_push($stripe_info, $stripe_keys);
            $data['stripe_keys'] = json_encode($stripe_info);

            $this->db->insert('users', $data);
            $user_id = $this->db->insert_id();
            $this->upload_user_image($user_id);
            $this->session->set_flashdata('flash_message', get_phrase('user_added_successfully'));
        }
    }

    public function check_duplication($action = "", $email = "", $user_id = "")
    {
        $duplicate_email_check = $this->db->get_where('users', array('email' => $email));

        if ($action == 'on_create') {
            return ($duplicate_email_check->num_rows() === 0);
        } elseif ($action == 'on_update') {
            if ($duplicate_email_check->num_rows() > 0) {
                return ($duplicate_email_check->row()->id == $user_id);
            }
            return true;
        }
        return false;
    }

    public function edit_user($user_id = "")
    {
        $validity = $this->check_duplication('on_update', $this->input->post('email'), $user_id);
        if ($validity) {
            $data['first_name'] = html_escape($this->input->post('first_name'));
            $data['last_name']  = html_escape($this->input->post('last_name'));

            if (isset($_POST['email'])) {
                $data['email'] = html_escape($this->input->post('email'));
            }

            $social_link['facebook'] = html_escape($this->input->post('facebook_link'));
            $social_link['twitter']  = html_escape($this->input->post('twitter_link'));
            $social_link['linkedin'] = html_escape($this->input->post('linkedin_link'));
            $data['social_links']    = json_encode($social_link);

            // FIX #2.3 — sanitise biography on edit too
            $raw_bio           = $this->input->post('biography');
            $allowed_bio_tags  = '<p><br><strong><em><ul><ol><li><a>';
            $data['biography'] = strip_tags($raw_bio, $allowed_bio_tags);

            $data['title']         = html_escape($this->input->post('title'));
            $data['last_modified'] = strtotime(date("Y-m-d H:i:s"));

            // Update paypal keys
            $paypal_info = array();
            $paypal['production_client_id'] = html_escape($this->input->post('paypal_client_id'));
            array_push($paypal_info, $paypal);
            $data['paypal_keys'] = json_encode($paypal_info);

            // Update Stripe keys
            $stripe_info = array();
            $stripe_keys = array(
                'public_live_key' => html_escape($this->input->post('stripe_public_key')),
                'secret_live_key' => html_escape($this->input->post('stripe_secret_key'))
            );
            array_push($stripe_info, $stripe_keys);
            $data['stripe_keys'] = json_encode($stripe_info);

            $this->db->where('id', $user_id);
            $this->db->update('users', $data);
            $this->upload_user_image($user_id);
            $this->session->set_flashdata('flash_message', get_phrase('user_update_successfully'));
        } else {
            $this->session->set_flashdata('error_message', get_phrase('email_duplication'));
        }
        // FIX: Removed duplicate upload_user_image() call that was here — caused double upload attempt
    }

    public function delete_user($user_id = "")
    {
        $this->db->where('id', $user_id);
        $this->db->delete('users');
        $this->session->set_flashdata('flash_message', get_phrase('user_deleted_successfully'));
    }

    /**
     * FIX #1.3 — Fetch row first, verify password in PHP.
     * Supports both bcrypt (new) and SHA-1 (legacy not-yet-migrated) hashes.
     * Never compares hashes in SQL — avoids timing leaks and always-fail for bcrypt users.
     */
    public function unlock_screen_by_password($password = "")
    {
        $user = $this->db->get_where('users', array(
            'id' => $this->session->userdata('user_id')
        ))->row_array();

        if (empty($user)) {
            return 0;
        }

        // Detect legacy SHA-1 hash (40 hex chars) vs bcrypt ($2y$...)
        if (strlen($user['password']) === 40) {
            // Legacy path — plain SHA-1 comparison (no timing-safe issue; this branch
            // should disappear once all passwords are migrated via login upgrade path)
            return (hash_equals($user['password'], sha1($password))) ? 1 : 0;
        }

        // Modern bcrypt path
        return password_verify($password, $user['password']) ? 1 : 0;
    }

    public function register_user($data)
    {
        $this->db->insert('users', $data);
        return $this->db->insert_id();
    }

    public function my_courses()
    {
        return $this->db->get_where('enrol', array('user_id' => $this->session->userdata('user_id')));
    }

    public function upload_user_image($user_id)
    {
        if (isset($_FILES['user_image']) && $_FILES['user_image']['name'] != "") {
            $result = $this->secure_uploader->image($_FILES['user_image'], 'uploads/user_image/', $user_id . '.jpg');
            if ($result !== FALSE) {
                $this->session->set_flashdata('flash_message', get_phrase('user_update_successfully'));
            } else {
                $this->session->set_flashdata('error_message', get_phrase('invalid_file_type'));
            }
        }
    }

    /**
     * FIX #1.1 — update_account_settings() uses bcrypt + supports legacy SHA-1 verify
     */
    public function update_account_settings($user_id)
    {
        $validity = $this->check_duplication('on_update', $this->input->post('email'), $user_id);
        if ($validity) {
            if (!empty($_POST['current_password']) && !empty($_POST['new_password']) && !empty($_POST['confirm_password'])) {
                $user_details     = $this->get_user($user_id)->row_array();
                $current_password = $this->input->post('current_password');
                $new_password     = $this->input->post('new_password');
                $confirm_password = $this->input->post('confirm_password');

                if ($new_password !== $confirm_password) {
                    $this->session->set_flashdata('error_message', get_phrase('mismatch_password'));
                    return;
                }

                // FIX #1.1 — verify old password supporting both hash types
                $password_valid = false;
                if (strlen($user_details['password']) === 40) {
                    // Legacy SHA-1
                    $password_valid = hash_equals($user_details['password'], sha1($current_password));
                } else {
                    $password_valid = password_verify($current_password, $user_details['password']);
                }

                if (!$password_valid) {
                    $this->session->set_flashdata('error_message', get_phrase('mismatch_password'));
                    return;
                }

                // FIX #1.1 — store new password as bcrypt
                $data['password'] = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 12]);
            }

            $data['email'] = html_escape($this->input->post('email'));
            $this->db->where('id', $user_id);
            $this->db->update('users', $data);
            $this->session->set_flashdata('flash_message', get_phrase('updated_successfully'));
        } else {
            $this->session->set_flashdata('error_message', get_phrase('email_duplication'));
        }
    }

    /**
     * FIX #1.1 — change_password() uses bcrypt + supports legacy SHA-1 verify
     */
    public function change_password($user_id)
    {
        $data = array();
        if (!empty($_POST['current_password']) && !empty($_POST['new_password']) && !empty($_POST['confirm_password'])) {
            $user_details     = $this->get_all_user($user_id)->row_array();
            $current_password = $this->input->post('current_password');
            $new_password     = $this->input->post('new_password');
            $confirm_password = $this->input->post('confirm_password');

            if ($new_password !== $confirm_password) {
                $this->session->set_flashdata('error_message', get_phrase('mismatch_password'));
                return;
            }

            // FIX #1.1 — verify supporting both hash types
            $password_valid = false;
            if (strlen($user_details['password']) === 40) {
                $password_valid = hash_equals($user_details['password'], sha1($current_password));
            } else {
                $password_valid = password_verify($current_password, $user_details['password']);
            }

            if (!$password_valid) {
                $this->session->set_flashdata('error_message', get_phrase('mismatch_password'));
                return;
            }

            // FIX #1.1 — bcrypt for the new password
            $data['password'] = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 12]);
        }

        if (!empty($data)) {
            $this->db->where('id', $user_id);
            $this->db->update('users', $data);
        }
        $this->session->set_flashdata('flash_message', get_phrase('password_updated'));
    }

    public function get_instructor($id = 0)
    {
        if ($id > 0) {
            return $this->get_all_user($id);
        } else {
            if ($this->check_if_instructor_exists()) {
                $this->db->select('user_id');
                $this->db->distinct('user_id');
                $query_result = $this->db->get('course');
                $ids = array();
                foreach ($query_result->result_array() as $query) {
                    if ($query['user_id']) {
                        array_push($ids, $query['user_id']);
                    }
                }
                $this->db->where_in('id', $ids);
                return $this->db->get('users')->result_array();
            } else {
                return array();
            }
        }
    }

    public function check_if_instructor_exists()
    {
        $this->db->where('user_id >', 0);
        $result = $this->db->get('course')->num_rows();
        return ($result > 0);
    }

    public function get_user_image_url($user_id)
    {
        if (file_exists('uploads/user_image/' . $user_id . '.jpg'))
            return base_url() . 'uploads/user_image/' . $user_id . '.jpg';
        else
            return base_url() . 'uploads/user_image/placeholder.png';
    }

    public function get_instructor_list()
    {
        $query1          = $this->db->get_where('course', array('status' => 'active'))->result_array();
        $instructor_ids  = array();
        foreach ($query1 as $row1) {
            if (!in_array($row1['user_id'], $instructor_ids) && $row1['user_id'] != "") {
                array_push($instructor_ids, $row1['user_id']);
            }
        }
        if (count($instructor_ids) > 0) {
            $this->db->where_in('id', $instructor_ids);
            return $this->db->get('users');
        }
        return $this->get_admin_details();
    }

    public function update_instructor_paypal_settings($user_id = '')
    {
        $paypal_info = array();
        $paypal['production_client_id'] = html_escape($this->input->post('paypal_client_id'));
        array_push($paypal_info, $paypal);
        $data['paypal_keys'] = json_encode($paypal_info);
        $this->db->where('id', $user_id);
        $this->db->update('users', $data);
    }

    public function update_instructor_stripe_settings($user_id = '')
    {
        $stripe_info = array();
        $stripe_keys = array(
            'public_live_key' => html_escape($this->input->post('stripe_public_key')),
            'secret_live_key' => html_escape($this->input->post('stripe_secret_key'))
        );
        array_push($stripe_info, $stripe_keys);
        $data['stripe_keys'] = json_encode($stripe_info);
        $this->db->where('id', $user_id);
        $this->db->update('users', $data);
    }
}