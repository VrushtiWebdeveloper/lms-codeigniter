<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * LessonComment Controller — FIXED VERSION
 *
 * BUGS FIXED:
 *  [FIX-LC1] add()    — Auth check was flawed: used 'user_id' as login flag.
 *                        user_id is always set (even for guests who had a prior
 *                        session). Fix: check user_login flag, same as every other
 *                        controller.
 *  [FIX-LC2] add()    — HTTP_REFERER used for redirects without validation.
 *                        A crafted Referer header could redirect users to an
 *                        external site. Fix: redirect to the lesson page using
 *                        data we control, falling back to home.
 *  [FIX-LC3] add()    — Comment max length not enforced; very long comments
 *                        could overflow DB columns or cause display issues.
 *                        Fix: cap at 2000 characters.
 *  [FIX-LC4] delete() — No login check before deletion attempt.
 *                        Fix: require user_login or admin_login.
 *  [FIX-LC5] add()    — double-encoding: strip_tags() then htmlspecialchars().
 *                        Storing HTML-escaped text in DB means it will be
 *                        double-escaped when the view also escapes on output.
 *                        Fix: store the raw (strip_tags-cleaned) value; let the
 *                        view escape on output.
 */
class LessonComment extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('LessonComment_model');
        $this->load->library(['session', 'form_validation']);
    }

    // Safe redirect: back to lesson page if possible, otherwise home
    private function _redirect_back($lesson_id = 0)
    {
        if ($lesson_id > 0) {
            redirect(site_url('home/lesson/' . (int)$lesson_id), 'refresh');
        } else {
            redirect(site_url('home'), 'refresh');
        }
    }

    public function add() {
        // [FIX-LC1] Use user_login flag, not user_id (user_id can be set for guests)
        if (!$this->session->userdata('user_login') && !$this->session->userdata('admin_login')) {
            redirect(site_url('home/login'), 'refresh');
            return;
        }

        $lesson_id = (int)$this->input->post('lesson_id');
        // [FIX-LC5] Store stripped text; do NOT htmlspecialchars here (let view escape on output)
        $comment   = strip_tags(trim($this->input->post('comment')));
        $rating    = (int)$this->input->post('rating');

        if (empty($comment) || strlen($comment) < 3) {
            $this->session->set_flashdata('error', 'Comment is too short.');
            $this->_redirect_back($lesson_id);
            return;
        }

        // [FIX-LC3] Enforce max length
        if (strlen($comment) > 2000) {
            $this->session->set_flashdata('error', 'Comment must be 2000 characters or fewer.');
            $this->_redirect_back($lesson_id);
            return;
        }

        $lesson = $this->db->get_where('lesson', ['id' => $lesson_id])->row_array();
        if (!$lesson) { show_404(); return; }

        $user_id  = (int)$this->session->userdata('user_id');
        $enrolled = $this->db->where(['user_id' => $user_id, 'course_id' => $lesson['course_id']])
                             ->count_all_results('enrol');
        if (!$enrolled) {
            $this->session->set_flashdata('error', 'You must be enrolled to comment.');
            $this->_redirect_back($lesson_id);
            return;
        }

        $already = $this->db->where(['lesson_id' => $lesson_id, 'user_id' => $user_id])
                            ->count_all_results('lesson_comments');
        if ($already > 0) {
            $this->session->set_flashdata('error', 'You already commented on this lesson.');
            $this->_redirect_back($lesson_id);
            return;
        }

        $this->LessonComment_model->add([
            'lesson_id'  => $lesson_id,
            'user_id'    => $user_id,
            // [FIX-LC5] Store clean text, not HTML-escaped text
            'comment'    => $comment,
            'rating'     => ($rating >= 1 && $rating <= 5) ? $rating : null,
            'status'     => 'approved',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->session->set_flashdata('flash_message', 'Review added!');
        // [FIX-LC2] Redirect to a URL we control, not HTTP_REFERER
        $this->_redirect_back($lesson_id);
    }

    public function delete($comment_id = 0) {
        // [FIX-LC4] Add login check before any deletion
        if (!$this->session->userdata('user_login') && !$this->session->userdata('admin_login')) {
            redirect(site_url('home/login'), 'refresh');
            return;
        }

        $comment = $this->LessonComment_model->get($comment_id);
        if (!$comment) { show_404(); return; }

        $user_id  = (int)$this->session->userdata('user_id');
        $is_admin = (bool)$this->session->userdata('admin_login');
        $lesson   = $this->db->get_where('lesson', ['id' => $comment['lesson_id']])->row_array();
        $is_course_instructor = $lesson && (
            $this->db->get_where('course', ['id' => $lesson['course_id'], 'user_id' => $user_id])->num_rows() > 0
        );

        if (!$is_admin && !$is_course_instructor && (int)$comment['user_id'] !== $user_id) {
            $this->session->set_flashdata('error', 'Permission denied.');
            // [FIX-LC2] Use controlled redirect
            $this->_redirect_back($comment['lesson_id']);
            return;
        }

        $this->LessonComment_model->delete((int)$comment_id);
        $this->session->set_flashdata('flash_message', 'Comment deleted.');
        $this->_redirect_back($comment['lesson_id']);
    }

    public function list_comments($lesson_id = 0) {
        $comments = $this->LessonComment_model->get_by_lesson((int)$lesson_id);
        $this->output->set_content_type('application/json')
                     ->set_output(json_encode(['comments' => $comments]));
    }
}