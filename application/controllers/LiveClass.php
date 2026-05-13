<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * LiveClass Controller — FIXED VERSION
 *
 * BUGS FIXED:
 *  [FIX-LV1] create()  — Role check used session 'role' string comparison to
 *                         'Instructor'. In this LMS the session 'role' value is
 *                         lowercased (e.g. 'instructor' or 'user'). Case mismatch
 *                         blocked all instructors from creating classes.
 *                         Fix: use role_id (integer) which is unambiguous.
 *  [FIX-LV2] create()  — No course ownership check. Any instructor could schedule
 *                         a live class for a course they do not own.
 *                         Fix: verify current user owns the course (or is admin).
 *  [FIX-LV3] cancel()  — No login check at all. Anyone who knew a class ID could
 *                         send a POST and cancel it.
 *                         Fix: require user_login or admin_login.
 *  [FIX-LV4] manage()  — No login/auth check; page was publicly accessible.
 *                         Fix: require user_login.
 *  [FIX-LV5] create()  — scheduled_at was passed to strtotime() without
 *                         validation; invalid dates silently resulted in a
 *                         meeting with timestamp 0 / Unix epoch.
 *                         Fix: validate the date string before using it.
 *  [FIX-LV6] join()    — Redirect to Zoom URL without verifying the URL is
 *                         a valid https://zoom.us URL. A compromised DB row
 *                         could redirect users to a phishing site.
 *                         Fix: validate zoom_join_url domain before redirect.
 */
class LiveClass extends CI_Controller {

    private $zoom_account_id;
    private $zoom_client_id;
    private $zoom_client_secret;

    public function __construct() {
        parent::__construct();
        $this->load->model('LiveClass_model');
        $this->load->library('session');
        $this->zoom_account_id    = getenv('ZOOM_ACCOUNT_ID')    ?: get_settings('zoom_account_id');
        $this->zoom_client_id     = getenv('ZOOM_CLIENT_ID')     ?: get_settings('zoom_client_id');
        $this->zoom_client_secret = getenv('ZOOM_CLIENT_SECRET') ?: get_settings('zoom_client_secret');
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function _require_login()
    {
        if (!$this->session->userdata('user_login') && !$this->session->userdata('admin_login')) {
            redirect(site_url('home/login'), 'refresh');
            exit;
        }
    }

    // [FIX-LV6] Validate that a Zoom URL is a genuine zoom.us link
    private function _is_valid_zoom_url($url)
    {
        $parsed = parse_url($url);
        return !empty($parsed['scheme'])
            && $parsed['scheme'] === 'https'
            && !empty($parsed['host'])
            && (substr($parsed['host'], -8) === '.zoom.us' || $parsed['host'] === 'zoom.us');
    }

    // ── Create a live class ───────────────────────────────────────────────────
    public function create() {
        $this->_require_login();

        // [FIX-LV1] Use role_id (integer) — role string comparison was case-sensitive
        // and unreliable. role_id 1 = admin, role_id 2 = instructor.
        $role_id  = (int)$this->session->userdata('role_id');
        $is_admin = ($role_id === 1);
        if (!$is_admin && $role_id !== 2) {
            $this->session->set_flashdata('error', 'Only instructors can schedule live classes.');
            redirect(site_url('home'), 'refresh');
            return;
        }

        $course_id   = (int)$this->input->post('course_id');
        $title       = strip_tags(trim($this->input->post('title')));
        $description = strip_tags(trim($this->input->post('description')));
        $scheduled_at = trim($this->input->post('scheduled_at'));
        $duration    = max(15, min(480, (int)$this->input->post('duration_mins') ?: 60));

        if (!$title || !$scheduled_at) {
            $this->session->set_flashdata('error', 'Title and scheduled time are required.');
            redirect($_SERVER['HTTP_REFERER'] ?? site_url('home'), 'refresh');
            return;
        }

        // [FIX-LV5] Validate scheduled_at is a real future date
        $ts = strtotime($scheduled_at);
        if (!$ts || $ts < time()) {
            $this->session->set_flashdata('error', 'Scheduled time must be a valid future date/time.');
            redirect($_SERVER['HTTP_REFERER'] ?? site_url('home'), 'refresh');
            return;
        }

        // [FIX-LV2] Verify the current user owns the course (admins bypass)
        if (!$is_admin) {
            $user_id = (int)$this->session->userdata('user_id');
            $course  = $this->crud_model->get_course_by_id($course_id)->row_array();
            if (empty($course) || (int)$course['user_id'] !== $user_id) {
                $this->session->set_flashdata('error', 'You do not own this course.');
                redirect(site_url('home'), 'refresh');
                return;
            }
        }

        $meeting = $this->_create_zoom_meeting($title, $description, $scheduled_at, $duration);
        if (!$meeting) {
            $this->session->set_flashdata('error', 'Zoom meeting creation failed. Check API credentials.');
            redirect($_SERVER['HTTP_REFERER'] ?? site_url('home'), 'refresh');
            return;
        }

        $this->LiveClass_model->create([
            'course_id'       => $course_id,
            'instructor_id'   => (int)$this->session->userdata('user_id'),
            'title'           => $title,
            'description'     => $description,
            'zoom_meeting_id' => $meeting['id'],
            'zoom_join_url'   => $meeting['join_url'],
            'zoom_start_url'  => $meeting['start_url'],
            'zoom_password'   => $meeting['password'] ?? '',
            'scheduled_at'    => $scheduled_at,
            'duration_mins'   => $duration,
            'status'          => 'scheduled',
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        $this->session->set_flashdata('flash_message', 'Live class scheduled!');
        redirect(site_url('live_class/manage'), 'refresh');
    }

    // ── Join a live class ─────────────────────────────────────────────────────
    public function join($class_id = 0) {
        $this->_require_login();

        $class = $this->LiveClass_model->get((int)$class_id);
        if (!$class || $class['status'] === 'cancelled') { show_404(); return; }

        $user_id  = (int)$this->session->userdata('user_id');
        $enrolled = $this->db->where(['user_id' => $user_id, 'course_id' => $class['course_id']])
                             ->count_all_results('enrol');
        if (!$enrolled && !(bool)$this->session->userdata('admin_login')) {
            $this->session->set_flashdata('error', 'Enroll in the course to join this live class.');
            redirect(site_url('home'), 'refresh');
            return;
        }

        // [FIX-LV6] Validate the Zoom URL before redirecting
        if (!$this->_is_valid_zoom_url($class['zoom_join_url'])) {
            $this->session->set_flashdata('error', 'Invalid meeting link.');
            redirect(site_url('home'), 'refresh');
            return;
        }

        redirect($class['zoom_join_url']);
    }

    // ── Cancel a live class ───────────────────────────────────────────────────
    public function cancel($class_id = 0) {
        // [FIX-LV3] Require login before any cancellation attempt
        $this->_require_login();

        $class = $this->LiveClass_model->get((int)$class_id);
        if (!$class) { show_404(); return; }

        $user_id  = (int)$this->session->userdata('user_id');
        $is_admin = (bool)$this->session->userdata('admin_login');

        if (!$is_admin && (int)$class['instructor_id'] !== $user_id) {
            $this->session->set_flashdata('error', 'Permission denied.');
            redirect(site_url('home'), 'refresh');
            return;
        }

        $this->_delete_zoom_meeting($class['zoom_meeting_id']);
        $this->LiveClass_model->update((int)$class_id, ['status' => 'cancelled']);
        $this->session->set_flashdata('flash_message', 'Class cancelled.');
        redirect(site_url('live_class/manage'), 'refresh');
    }

    // ── Manage live classes ───────────────────────────────────────────────────
    public function manage() {
        // [FIX-LV4] Require login — this page was previously public
        $this->_require_login();

        $user_id = (int)$this->session->userdata('user_id');
        $page_data['live_classes'] = $this->LiveClass_model->get_by_instructor($user_id);
        $page_data['page_name']    = 'manage_live_classes';
        $page_data['page_title']   = 'My Live Classes';
        $this->load->view('frontend/'.get_frontend_settings('theme').'/index', $page_data);
    }

    // ── Zoom API helpers ──────────────────────────────────────────────────────

    private function _zoom_token() {
        if (empty($this->zoom_client_id) || empty($this->zoom_client_secret) || empty($this->zoom_account_id)) {
            return null;
        }
        $creds = base64_encode($this->zoom_client_id . ':' . $this->zoom_client_secret);
        $ch = curl_init('https://zoom.us/oauth/token?grant_type=account_credentials&account_id=' . urlencode($this->zoom_account_id));
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Basic ' . $creds,
                'Content-Type: application/x-www-form-urlencoded',
            ],
            CURLOPT_TIMEOUT => 10,
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($res, true);
        return $data['access_token'] ?? null;
    }

    private function _create_zoom_meeting($topic, $agenda, $start_time, $duration) {
        $token = $this->_zoom_token();
        if (!$token) return null;

        $payload = json_encode([
            'topic'      => $topic,
            'type'       => 2,
            'start_time' => date('Y-m-d\TH:i:s', strtotime($start_time)),
            'duration'   => $duration,
            'timezone'   => 'UTC',
            'agenda'     => $agenda,
            'settings'   => ['host_video' => true, 'waiting_room' => true],
        ]);

        $ch = curl_init('https://api.zoom.us/v2/users/me/meetings');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT => 15,
        ]);
        $res  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $code === 201 ? json_decode($res, true) : null;
    }

    private function _delete_zoom_meeting($meeting_id) {
        if (!$meeting_id) return;
        $token = $this->_zoom_token();
        if (!$token) return;
        $ch = curl_init('https://api.zoom.us/v2/meetings/' . (int)$meeting_id);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => 'DELETE',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $token],
            CURLOPT_TIMEOUT        => 10,
        ]);
        curl_exec($ch);
        curl_close($ch);
    }
}