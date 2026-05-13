<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Notification Controller — FIXED VERSION
 *
 * BUGS FIXED:
 *  [FIX-N1] redirect()   — Did not verify the stored notification URL before
 *                           redirecting. A URL stored in the DB (e.g. injected
 *                           by an attacker) could redirect users to external sites.
 *                           Fix: only redirect to site-local URLs.
 *  [FIX-N2] mark_read()  — No CSRF/POST enforcement; a GET request to
 *                           /notification/mark_read/{id} would silently mark
 *                           any notification as read. This is an AJAX endpoint
 *                           and should only accept POST.
 *  [FIX-N3] mark_all_read() — Same issue as FIX-N2; accept POST only.
 *  [FIX-N4] poll()       — last_id came in as URL segment with no upper-bound
 *                           validation; passing a huge integer is harmless but
 *                           explicitly casting and clamping improves clarity.
 *  [FIX-N5] _get_user_id() — Returns 0 for unauthenticated users after echoing
 *                           an error — but callers continued executing with uid=0.
 *                           Added exit after the error response.
 *
 * Routes:
 *   notification/fetch            — AJAX GET  : returns latest notifications + count
 *   notification/poll/{last_id}   — AJAX GET  : returns only notifications newer than last_id
 *   notification/mark_read/{id}   — AJAX POST : marks one notification as read
 *   notification/mark_all_read    — AJAX POST : marks all as read
 *   notification/redirect/{id}    — GET       : marks as read then redirects to url
 */
class Notification extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('notification_model');
        $this->load->library('session');

        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->output->set_header('Pragma: no-cache');
    }

    // [FIX-N5] Added exit after echoing the 401 response
    private function _get_user_id()
    {
        $uid = $this->session->userdata('user_id');
        if (!$uid) {
            $this->output->set_status_header(401);
            echo json_encode(array('error' => 'Not logged in'));
            exit; // [FIX-N5] Callers must not continue with uid=0
        }
        return (int)$uid;
    }

    // [FIX-N1] Only allow redirects to URLs within our own site
    private function _is_local_url($url)
    {
        if (empty($url)) return false;
        // Accept relative paths (starting with /) or full URLs matching base_url
        if (strpos($url, '/') === 0 && strpos($url, '//') !== 0) return true;
        return strpos($url, base_url()) === 0;
    }

    // ── AJAX: fetch notifications list + unread count ─────────────────────────
    public function fetch()
    {
        $user_id = $this->_get_user_id();

        // Cleanup old notifications on fetch (once per session)
        if (!$this->session->userdata('notif_cleaned')) {
            $this->notification_model->cleanup(60);
            $this->session->set_userdata('notif_cleaned', 1);
        }

        $notifications = $this->notification_model->get_for_user($user_id, 15);
        $unread_count  = $this->notification_model->count_unread($user_id);

        foreach ($notifications as &$n) {
            $n['time_ago']    = time_ago($n['date_added']);
            $n['date_format'] = date('M d, Y H:i', $n['date_added']);
        }

        $this->output
             ->set_content_type('application/json')
             ->set_output(json_encode(array(
                 'success'       => TRUE,
                 'unread_count'  => $unread_count,
                 'notifications' => $notifications,
             )));
    }

    // ── AJAX: poll for NEW notifications only ─────────────────────────────────
    public function poll($last_id = 0)
    {
        $user_id = $this->_get_user_id();
        // [FIX-N4] Explicitly cast and clamp last_id
        $last_id = max(0, (int)$last_id);
        $data    = $this->notification_model->get_since($user_id, $last_id);

        foreach ($data['notifications'] as &$n) {
            $n['time_ago'] = time_ago($n['date_added']);
        }

        $this->output
             ->set_content_type('application/json')
             ->set_output(json_encode($data));
    }

    // ── AJAX: mark one notification as read ───────────────────────────────────
    // [FIX-N2] Accept POST only
    public function mark_read($notification_id = 0)
    {
        if ($this->input->method() !== 'post') {
            $this->output->set_status_header(405);
            echo json_encode(['error' => 'POST required']);
            return;
        }
        $user_id = $this->_get_user_id();
        $this->notification_model->mark_read((int)$notification_id, $user_id);
        $this->output->set_content_type('application/json');
        echo json_encode(array('success' => TRUE));
    }

    // ── AJAX: mark all as read ────────────────────────────────────────────────
    // [FIX-N3] Accept POST only
    public function mark_all_read()
    {
        if ($this->input->method() !== 'post') {
            $this->output->set_status_header(405);
            echo json_encode(['error' => 'POST required']);
            return;
        }
        $user_id = $this->_get_user_id();
        $this->notification_model->mark_all_read($user_id);
        $this->output->set_content_type('application/json');
        echo json_encode(array('success' => TRUE, 'unread_count' => 0));
    }

    // ── Redirect: mark as read then forward to destination URL ───────────────
    public function redirect($notification_id = 0)
    {
        $user_id = $this->_get_user_id();
        $this->notification_model->mark_read((int)$notification_id, $user_id);

        $notif = $this->db->get_where('notifications', array(
            'id'      => (int)$notification_id,
            'user_id' => $user_id,
        ))->row_array();

        // [FIX-N1] Only redirect to local URLs
        if (!empty($notif['url']) && $this->_is_local_url($notif['url'])) {
            redirect($notif['url'], 'refresh');
        }
        redirect(site_url('home'), 'refresh');
    }
}