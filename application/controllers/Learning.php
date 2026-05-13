<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Learning Controller — FIXED VERSION
 *
 * BUGS FIXED:
 *  [FIX-LN1] _require_admin_or_instructor() — The check allowed ANY logged-in user
 *                        (user_login OR admin_login) to access admin/instructor-only
 *                        pages like prerequisites and drip settings.
 *                        The method name says "admin_or_instructor" but the body
 *                        just tests that someone is logged in — there was no role check.
 *                        Fix: require role_id 1 (admin) or role_id 2 (instructor).
 *                        Additionally verify course ownership for instructors on
 *                        course-scoped pages.
 *  [FIX-LN2] save_video_progress() — watched_seconds / total_seconds were not
 *                        range-validated. A client could send negative numbers or
 *                        absurdly large values.
 *                        Fix: clamp to 0–86400 (24 hours max per video).
 *  [FIX-LN3] prerequisites() / drip() — No ownership verification; any instructor
 *                        could manage prerequisites or drip for courses they don't own.
 *                        Fix: verify ownership (admins bypass).
 *
 * Routes:
 *   learning/save_video_progress          — AJAX POST: save video position
 *   learning/get_video_progress/{lesson}  — AJAX GET:  resume position
 *   learning/prerequisites/{course_id}    — Admin/Instructor: manage prerequisites
 *   learning/save_prerequisites           — Admin/Instructor: save prerequisites POST
 *   learning/drip/{lesson_id}             — Admin/Instructor: manage drip settings
 *   learning/save_drip                    — Admin/Instructor: save drip POST
 *   learning/check_lesson_access          — AJAX POST: check if lesson is unlocked
 */
class Learning extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('learning_model');
        $this->load->library('session');

        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate');
        $this->output->set_header('Pragma: no-cache');
    }

    // ── Access helpers ────────────────────────────────────────────────────────

    private function _require_login()
    {
        if (!$this->session->userdata('user_login') && !$this->session->userdata('admin_login')) {
            $this->output->set_status_header(401);
            echo json_encode(array('error' => 'Not logged in'));
            exit;
        }
    }

    /**
     * [FIX-LN1] Require admin (role_id 1) or instructor (role_id 2).
     * The original check just tested that SOMEONE was logged in.
     */
    private function _require_admin_or_instructor()
    {
        if (!$this->session->userdata('user_login') && !$this->session->userdata('admin_login')) {
            redirect(site_url('home/login'), 'refresh');
            exit;
        }
        $role_id = (int)$this->session->userdata('role_id');
        if ($role_id !== 1 && $role_id !== 2) {
            $this->session->set_flashdata('error_message', get_phrase('you_do_not_have_permission'));
            redirect(site_url('home'), 'refresh');
            exit;
        }
    }

    /**
     * [FIX-LN3] Verify the current user owns a course (admins bypass).
     */
    private function _require_course_owner($course_id)
    {
        if ((int)$this->session->userdata('role_id') === 1) return; // admin

        $user_id = (int)$this->session->userdata('user_id');
        $course  = $this->crud_model->get_course_by_id((int)$course_id)->row_array();
        if (empty($course) || (int)$course['user_id'] !== $user_id) {
            $this->session->set_flashdata('error_message', get_phrase('you_do_not_have_permission_to_access_this_course'));
            redirect(site_url('home'), 'refresh');
            exit;
        }
    }

    // ══════════════════════════════════════════════
    // VIDEO PROGRESS — AJAX ENDPOINTS
    // ══════════════════════════════════════════════

    /**
     * AJAX POST — called by JavaScript every 10 seconds during video playback.
     */
    public function save_video_progress()
    {
        $this->_require_login();

        $user_id   = (int)$this->session->userdata('user_id');
        $lesson_id = (int)$this->input->post('lesson_id');
        $course_id = (int)$this->input->post('course_id');

        // [FIX-LN2] Clamp seconds to valid range (0–86400)
        $watched_seconds = max(0, min(86400, (int)$this->input->post('watched_seconds')));
        $total_seconds   = max(0, min(86400, (int)$this->input->post('total_seconds')));

        if (!$lesson_id || !$course_id) {
            echo json_encode(array('success' => FALSE, 'message' => 'Invalid data'));
            return;
        }

        $this->learning_model->save_video_progress(
            $user_id, $lesson_id, $course_id, $watched_seconds, $total_seconds
        );

        $progress = $this->learning_model->get_video_progress($user_id, $lesson_id);
        echo json_encode(array(
            'success'   => TRUE,
            'percent'   => $progress['percent'],
            'completed' => (bool)$progress['completed'],
        ));
    }

    /**
     * AJAX GET — returns last watched position for resume playback.
     */
    public function get_video_progress($lesson_id = 0)
    {
        $this->_require_login();
        $user_id  = (int)$this->session->userdata('user_id');
        $progress = $this->learning_model->get_video_progress($user_id, (int)$lesson_id);

        $this->output
             ->set_content_type('application/json')
             ->set_output(json_encode($progress));
    }

    // ══════════════════════════════════════════════
    // PREREQUISITES MANAGEMENT
    // ══════════════════════════════════════════════

    /**
     * Admin/Instructor: Show prerequisite management page for a course.
     */
    public function prerequisites($course_id = 0)
    {
        $this->_require_admin_or_instructor();
        // [FIX-LN3] Verify ownership
        $this->_require_course_owner($course_id);

        $course = $this->crud_model->get_course_by_id((int)$course_id)->row_array();
        if (empty($course)) show_404();

        $all_courses = $this->db->where('status', 'active')
                                ->where('id !=', (int)$course_id)
                                ->get('course')->result_array();

        $current_prereqs = $this->learning_model->get_prerequisites($course_id);
        $prereq_ids      = array_column($current_prereqs, 'prerequisite_id');

        $page_data = array(
            'page_title'  => 'Manage Prerequisites',
            'course'      => $course,
            'course_id'   => $course_id,
            'all_courses' => $all_courses,
            'prereq_ids'  => $prereq_ids,
        );

        $this->load->view('backend/admin/prerequisites', $page_data);
    }

    /**
     * Admin/Instructor: Save prerequisites POST.
     */
    public function save_prerequisites()
    {
        $this->_require_admin_or_instructor();

        $course_id  = (int)$this->input->post('course_id');
        // [FIX-LN3] Verify ownership
        $this->_require_course_owner($course_id);

        $prereq_ids = $this->input->post('prerequisite_ids') ?: array();

        // Sanitize: ensure all IDs are integers
        $prereq_ids = array_map('intval', (array)$prereq_ids);
        // Remove self-reference
        $prereq_ids = array_filter($prereq_ids, function($id) use ($course_id) { return $id !== $course_id; });

        $this->learning_model->set_prerequisites($course_id, array_values($prereq_ids));
        $this->session->set_flashdata('flash_message', 'Prerequisites saved successfully.');
        redirect(site_url('learning/prerequisites/' . $course_id), 'refresh');
    }

    // ══════════════════════════════════════════════
    // DRIP CONTENT MANAGEMENT
    // ══════════════════════════════════════════════

    /**
     * Admin/Instructor: Show drip settings for a lesson.
     */
    public function drip($lesson_id = 0)
    {
        $this->_require_admin_or_instructor();

        $lesson = $this->crud_model->get_lessons('lesson', (int)$lesson_id)->row_array();
        if (empty($lesson)) show_404();

        // [FIX-LN3] Verify ownership of the course this lesson belongs to
        $this->_require_course_owner($lesson['course_id']);

        $page_data = array(
            'page_title' => 'Drip Settings',
            'lesson'     => $lesson,
            'lesson_id'  => $lesson_id,
        );
        $this->load->view('backend/admin/drip_settings', $page_data);
    }

    /**
     * Admin/Instructor: Save drip settings POST.
     */
    public function save_drip()
    {
        $this->_require_admin_or_instructor();

        $lesson_id = (int)$this->input->post('lesson_id');
        $lesson    = $this->crud_model->get_lessons('lesson', $lesson_id)->row_array();
        if (empty($lesson)) show_404();

        // [FIX-LN3] Verify ownership
        $this->_require_course_owner($lesson['course_id']);

        $this->learning_model->save_drip_settings($lesson_id);
        $this->session->set_flashdata('flash_message', 'Drip settings saved.');
        redirect(site_url('learning/drip/' . $lesson_id), 'refresh');
    }

    /**
     * AJAX: Check if a lesson is accessible (used by lesson page).
     */
    public function check_lesson_access()
    {
        $this->_require_login();
        $lesson_id = (int)$this->input->post('lesson_id');
        $course_id = (int)$this->input->post('course_id');
        $user_id   = (int)$this->session->userdata('user_id');

        $lesson = $this->crud_model->get_lessons('lesson', $lesson_id)->row_array();
        $status = $this->learning_model->is_lesson_unlocked($lesson, $user_id, $course_id);

        echo json_encode($status);
    }
}