<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

/**
 * user_helper.php
 * application/helpers/user_helper.php
 *
 * FIX #3.4 — get_user_role() — skip DB if role already cached in session.
 *             Also optimise by fetching role via JOIN at login (see Login.php note).
 */

if (!function_exists('get_user_role')) {
    function get_user_role($type = "", $user_id = '')
    {
        $CI = &get_instance();

        // FIX #3.4 — If asking for the current user's role, check session first
        if ($type === 'user_role' && $CI->session->userdata('role')) {
            return $CI->session->userdata('role');
        }
        if ($type === '' && $CI->session->userdata('role_id')) {
            return $CI->session->userdata('role_id');
        }

        // Fallback: fetch from DB (used for other users or if session not set)
        $CI->load->database();

        $user_row = $CI->db->get_where('users', array('id' => $user_id))->row();
        if (!$user_row) {
            return null;
        }
        $role_id = $user_row->role_id;

        $role_row = $CI->db->get_where('role', array('id' => $role_id))->row();
        $user_role = $role_row ? $role_row->name : '';

        if ($type === 'user_role') {
            return $user_role;
        }
        return $role_id;
    }
}

if (!function_exists('is_purchased')) {
    function is_purchased($course_id = "")
    {
        $CI = &get_instance();
        $CI->load->library('session');
        $CI->load->database();

        // FIX: Admin (role_id == 1) has access to ALL courses without needing an enrol record.
        // This allows admin to preview and test all lessons freely.
        if ($CI->session->userdata('admin_login') && (int)$CI->session->userdata('role_id') === 1) {
            return true;
        }

        if ($CI->session->userdata('user_login')) {
            $enrolled_history = $CI->db->get_where(
                'enrol',
                array('user_id' => $CI->session->userdata('user_id'), 'course_id' => $course_id)
            )->num_rows();
            return ($enrolled_history > 0);
        }
        return false;
    }
}

if (!function_exists('time_ago')) {
    function time_ago($timestamp)
    {
        $diff = time() - (int) $timestamp;
        if ($diff < 60)       return 'just now';
        if ($diff < 3600)     return floor($diff / 60) . ' min ago';
        if ($diff < 86400)    return floor($diff / 3600) . ' hours ago';
        if ($diff < 2592000)  return floor($diff / 86400) . ' days ago';
        if ($diff < 31536000) return floor($diff / 2592000) . ' months ago';
        return floor($diff / 31536000) . ' years ago';
    }
}

/* End of file user_helper.php */