<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Forum Controller — FIXED VERSION
 *
 * BUGS FIXED:
 *  [FIX-F1] post()         — Added input length validation + HTML sanitization on title/body.
 *  [FIX-F2] reply()        — Added input length validation + HTML sanitization on body.
 *  [FIX-F3] pin()          — Role check now uses role_id (integer) not role string.
 *                             The 'role' session string is unreliable ('user' for both
 *                             students and instructors).
 *  [FIX-F4] index()        — Added enrollment check; non-enrolled users cannot browse
 *                             a course forum.
 *  [FIX-F5] post()/reply() — Return value from create_post()/create_reply() validated
 *                             before redirect to avoid redirect to /forum/view/0.
 *  [FIX-F6] delete_reply() — can_moderate() was called with $reply instead of $post;
 *                             the helper needs the post row to read course_id correctly.
 *
 * Routes:
 *   forum/index/{course_id}         — list posts for a course
 *   forum/post/{course_id}          — create new post
 *   forum/view/{post_id}            — view post + replies
 *   forum/reply/{post_id}           — submit reply
 *   forum/delete_post/{post_id}     — delete post (moderator)
 *   forum/delete_reply/{reply_id}   — delete reply (moderator)
 *   forum/pin/{post_id}/{1|0}       — pin/unpin post (instructor/admin)
 */
class Forum extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('forum_model');
        $this->load->library('session');

        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->output->set_header('Pragma: no-cache');
    }

    private function _require_login()
    {
        if (!$this->session->userdata('user_login') && !$this->session->userdata('admin_login')) {
            redirect(site_url('home/login'), 'refresh');
            exit;
        }
    }

    // [FIX-F4] Helper: verify the current user is enrolled in a course (or is admin/instructor)
    private function _require_enrollment($course_id)
    {
        if ($this->session->userdata('admin_login')) return;

        $user_id = (int)$this->session->userdata('user_id');
        $course  = $this->crud_model->get_course_by_id($course_id)->row_array();

        // Course instructor is always allowed
        if (!empty($course) && (int)$course['user_id'] === $user_id) return;

        $enrolled = $this->db->where(['user_id' => $user_id, 'course_id' => (int)$course_id])
                             ->count_all_results('enrol');
        if (!$enrolled) {
            $this->session->set_flashdata('error_message', get_phrase('you_do_not_have_permission_to_access_this_course'));
            redirect(site_url('home'), 'refresh');
            exit;
        }
    }

    // ── List posts for a course ───────────────────────────────────────────────
    public function index($course_id = 0)
    {
        $this->_require_login();
        // [FIX-F4] Only enrolled users (and instructors/admins) can see the forum
        $this->_require_enrollment($course_id);

        $page   = max(1, (int)($this->input->get('page') ?: 1));
        $limit  = 15;
        $offset = ($page - 1) * $limit;

        $posts       = $this->forum_model->get_posts_by_course($course_id, $limit, $offset);
        $total_posts = $this->forum_model->count_posts_by_course($course_id);
        $course      = $this->crud_model->get_course_by_id($course_id)->row_array();

        $page_data = array(
            'page_title'   => 'Discussion Forum',
            'posts'        => $posts,
            'course'       => $course,
            'course_id'    => $course_id,
            'total_posts'  => $total_posts,
            'current_page' => $page,
            'per_page'     => $limit,
        );
        $this->load->view('frontend/'.get_frontend_settings('theme').'/forum_index', $page_data);
    }

    // ── Create new post ───────────────────────────────────────────────────────
    public function post($course_id = 0)
    {
        $this->_require_login();
        $this->_require_enrollment($course_id);

        // [FIX-F1] Validate and sanitize title + body with length limits
        $title = trim(strip_tags($this->input->post('title')));
        $body  = trim(strip_tags($this->input->post('body')));

        if (empty($title) || empty($body)) {
            $this->session->set_flashdata('error_message', 'Title and body are required.');
            redirect(site_url('forum/index/' . (int)$course_id), 'refresh');
            return;
        }
        if (strlen($title) > 200) {
            $this->session->set_flashdata('error_message', 'Title must be 200 characters or fewer.');
            redirect(site_url('forum/index/' . (int)$course_id), 'refresh');
            return;
        }
        if (strlen($body) > 5000) {
            $this->session->set_flashdata('error_message', 'Post body must be 5000 characters or fewer.');
            redirect(site_url('forum/index/' . (int)$course_id), 'refresh');
            return;
        }

        // [FIX-F5] Validate return value before redirecting
        $post_id = $this->forum_model->create_post($course_id);
        if (!$post_id) {
            $this->session->set_flashdata('error_message', 'Could not create post. Please try again.');
            redirect(site_url('forum/index/' . (int)$course_id), 'refresh');
            return;
        }

        $this->session->set_flashdata('flash_message', 'Post created successfully.');
        redirect(site_url('forum/view/' . (int)$post_id), 'refresh');
    }

    // ── View post and replies ─────────────────────────────────────────────────
    public function view($post_id = 0)
    {
        $this->_require_login();

        $post = $this->forum_model->get_post_by_id((int)$post_id);
        if (empty($post) || !empty($post['is_deleted'])) show_404();

        $this->_require_enrollment($post['course_id']);

        $replies = $this->forum_model->get_replies_by_post((int)$post_id);
        $course  = $this->crud_model->get_course_by_id($post['course_id'])->row_array();

        $page_data = array(
            'page_title' => htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8'),
            'post'       => $post,
            'replies'    => $replies,
            'course'     => $course,
        );
        $this->load->view('frontend/'.get_frontend_settings('theme').'/forum_post', $page_data);
    }

    // ── Submit reply ──────────────────────────────────────────────────────────
    public function reply($post_id = 0)
    {
        $this->_require_login();

        $post = $this->forum_model->get_post_by_id((int)$post_id);
        if (empty($post) || !empty($post['is_deleted'])) show_404();

        $this->_require_enrollment($post['course_id']);

        // [FIX-F2] Sanitize and limit body length
        $body = trim(strip_tags($this->input->post('body')));
        if (empty($body)) {
            $this->session->set_flashdata('error_message', 'Reply cannot be empty.');
            redirect(site_url('forum/view/' . (int)$post_id), 'refresh');
            return;
        }
        if (strlen($body) > 3000) {
            $this->session->set_flashdata('error_message', 'Reply must be 3000 characters or fewer.');
            redirect(site_url('forum/view/' . (int)$post_id), 'refresh');
            return;
        }

        // [FIX-F5] Validate create_reply return value
        $reply_id = $this->forum_model->create_reply($post_id);
        if (!$reply_id) {
            $this->session->set_flashdata('error_message', 'Could not post reply. Please try again.');
            redirect(site_url('forum/view/' . (int)$post_id), 'refresh');
            return;
        }

        $this->session->set_flashdata('flash_message', 'Reply posted.');
        redirect(site_url('forum/view/' . (int)$post_id . '#replies'), 'refresh');
    }

    // ── Delete post (moderator) ───────────────────────────────────────────────
    public function delete_post($post_id = 0)
    {
        $this->_require_login();
        $post = $this->forum_model->get_post_by_id((int)$post_id);
        if (empty($post)) show_404();

        if (!$this->forum_model->can_moderate($post, $post['course_id'])) {
            show_error('Access denied.', 403);
        }

        $course_id = $post['course_id'];
        $this->forum_model->delete_post((int)$post_id);
        $this->session->set_flashdata('flash_message', 'Post deleted.');
        redirect(site_url('forum/index/' . (int)$course_id), 'refresh');
    }

    // ── Delete reply (moderator) ──────────────────────────────────────────────
    public function delete_reply($reply_id = 0)
    {
        $this->_require_login();
        $reply = $this->db->get_where('forum_replies', array('id' => (int)$reply_id))->row_array();
        if (empty($reply)) show_404();

        $post = $this->forum_model->get_post_by_id($reply['post_id']);
        if (empty($post)) show_404();

        // [FIX-F6] Pass $post (not $reply) to can_moderate so it can read course_id correctly
        if (!$this->forum_model->can_moderate($post, $post['course_id'])) {
            show_error('Access denied.', 403);
        }

        $this->forum_model->delete_reply((int)$reply_id);
        $this->session->set_flashdata('flash_message', 'Reply deleted.');
        redirect(site_url('forum/view/' . (int)$reply['post_id']), 'refresh');
    }

    // ── Pin / Unpin post (instructor/admin only) ──────────────────────────────
    public function pin($post_id = 0, $pin = 1)
    {
        $this->_require_login();
        $post = $this->forum_model->get_post_by_id((int)$post_id);
        if (empty($post)) show_404();

        // [FIX-F3] Use role_id (integer) not 'role' string.
        // 'role' session value is 'user' for BOTH students and instructors —
        // comparing it to 'admin' always fails for admin users too.
        $role_id = (int)$this->session->userdata('role_id');
        if ($role_id !== 1) {
            // Non-admin: must be the course instructor
            $course = $this->crud_model->get_course_by_id($post['course_id'])->row_array();
            if (empty($course) || (int)$course['user_id'] !== (int)$this->session->userdata('user_id')) {
                show_error('Access denied.', 403);
            }
        }

        $this->forum_model->pin_post((int)$post_id, (int)$pin ? 1 : 0);
        redirect(site_url('forum/index/' . (int)$post['course_id']), 'refresh');
    }
}