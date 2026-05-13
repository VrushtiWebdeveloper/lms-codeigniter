<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * application/controllers/User.php
 *
 * THE BUG:
 *   This file was accidentally overwritten with the contents of User_model.php.
 *   User_model extends CI_Model — but CodeIgniter tries to load this as a
 *   controller BEFORE any models are initialised, so CI_Model does not exist
 *   yet, producing:  "Class CI_Model not found"  on line 14.
 *
 * THE FIX:
 *   Restore the correct User controller that extends CI_Controller.
 *   The model (User_model.php) goes in application/models/ — unchanged.
 *
 * This controller handles the instructor/user backend panel:
 *   /user                → index() → instructor dashboard
 *   /user/courses        → course list
 *   /user/course_form    → add / edit course form
 *   /user/course_actions → save / publish / draft / delete
 *   /user/sections       → section CRUD
 *   /user/lessons        → lesson CRUD
 *   /user/quizes         → quiz CRUD
 *   /user/quiz_questions → question CRUD
 *   /user/instructor_revenue → earnings report
 *   /user/invoice        → single invoice
 *   /user/payment_settings → payout settings
 *   /user/preview        → preview a course on the frontend
 *   + AJAX helpers
 */
class User extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library('session');
        $this->_require_user_login();

        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, post-check=0, pre-check=0');
        $this->output->set_header('Pragma: no-cache');
    }

    // ── Access gate ───────────────────────────────────────────────────────────

    private function _require_user_login()
    {
        if (!$this->session->userdata('user_login')) {
            redirect(site_url('home/login'), 'refresh');
        }
    }

    /**
     * Verify that the logged-in user owns the course.
     * Admins (role_id == 1) are always allowed.
     */
    private function _require_course_owner($course_id)
    {
        $role_id = (int) $this->session->userdata('role_id');
        if ($role_id === 1) return; // admin

        $user_id = (int) $this->session->userdata('user_id');
        $course  = $this->crud_model->get_course_by_id((int) $course_id)->row_array();

        if (empty($course) || (int) $course['user_id'] !== $user_id) {
            $this->session->set_flashdata('error_message', get_phrase('you_do_not_have_permission'));
            redirect(site_url('user/courses'), 'refresh');
        }
    }

    /**
     * ADMIN-ONLY GATE
     * Blocks any non-admin from accessing course add/edit/delete.
     * Redirects with a clear error message.
     */
    private function _require_admin()
    {
        if ((int) $this->session->userdata('role_id') !== 1) {
            $this->session->set_flashdata('error_message', get_phrase('you_do_not_have_permission'));
            redirect(site_url('user'), 'refresh');
            exit;
        }
    }

    // ── Shared view loader ────────────────────────────────────────────────────

    private function _load_view($page_name, $page_title, $extra = [])
    {
        $data = array_merge([
            'page_name'  => $page_name,
            'page_title' => $page_title,
        ], $extra);
        $this->load->view('backend/index', $data);
    }

    // ── Dashboard / index ─────────────────────────────────────────────────────

    public function index()
    {
        $this->_load_view('dashboard', get_phrase('instructor_dashboard'));
    }

    // ── Course list ───────────────────────────────────────────────────────────

    public function courses()
    {
        $this->_load_view('courses', get_phrase('courses'));
    }

    // ── Course form (add / edit) ──────────────────────────────────────────────

    public function course_form($param1 = 'add_course', $param2 = '')
    {
        // ADMIN-ONLY: Only admins can add or edit courses.
        // Non-admin instructors can view their course list and revenue,
        // but cannot create or modify course content.
        $this->_require_admin();

        $extra = ['param2' => $param2];

        if ($param1 === 'course_edit' && !empty($param2)) {
            $extra['course_id'] = $param2;
            $this->_load_view('course_edit', get_phrase('edit_course'), $extra);
        } else {
            $this->_load_view('course_add', get_phrase('add_new_course'), $extra);
        }
    }

    // ── Course actions (add / edit / publish / draft / delete) ───────────────

    public function course_actions($action = '', $course_id = '')
    {
        // ADMIN-ONLY: add, edit, delete are restricted to admins only.
        // publish/draft are also admin-only since only admin approves courses.
        $admin_only_actions = ['add', 'edit', 'delete', 'publish', 'draft'];
        if (in_array($action, $admin_only_actions)) {
            $this->_require_admin();
        }

        switch ($action) {
            case 'add':
                $this->crud_model->add_course();
                $this->session->set_flashdata('flash_message', get_phrase('course_added_successfully'));
                redirect(site_url('user/courses'), 'refresh');
                break;

            case 'edit':
                $this->crud_model->update_course($course_id, 'save_to_draft');
                $this->session->set_flashdata('flash_message', get_phrase('updated_successfully'));
                redirect(site_url('user/course_form/course_edit/' . $course_id), 'refresh');
                break;

            case 'publish':
                $this->_require_course_owner($course_id);
                $this->db->update('course', ['status' => 'pending'], ['id' => (int) $course_id]);
                $this->session->set_flashdata('flash_message', get_phrase('submitted_for_review'));
                redirect(site_url('user/courses'), 'refresh');
                break;

            case 'draft':
                $this->_require_course_owner($course_id);
                $this->db->update('course', ['status' => 'draft'], ['id' => (int) $course_id]);
                $this->session->set_flashdata('flash_message', get_phrase('moved_to_draft'));
                redirect(site_url('user/courses'), 'refresh');
                break;

            case 'delete':
                $this->_require_course_owner($course_id);
                $this->crud_model->delete_course($course_id);
                $this->session->set_flashdata('flash_message', get_phrase('deleted_successfully'));
                redirect(site_url('user/courses'), 'refresh');
                break;

            default:
                redirect(site_url('user/courses'), 'refresh');
        }
    }

    // ── Sections ──────────────────────────────────────────────────────────────

    public function sections($action = '', $param2 = '', $param3 = '')
    {
        // ADMIN-ONLY: section management restricted to admin
        $this->_require_admin();

        if ($action === 'add') {
            $this->crud_model->add_section($param2);
        } elseif ($action === 'edit') {
            $this->crud_model->edit_section($param3);
        } elseif ($action === 'delete') {
            $this->crud_model->delete_section($param2, $param3);
            $this->session->set_flashdata('flash_message', get_phrase('section_deleted'));
            redirect(site_url('user/course_form/course_edit/' . $param2), 'refresh');
            return;
        }

        $data = [
            'page_name'      => 'curriculum',
            'page_title'     => get_phrase('curriculum'),
            'course_id'      => $param2,
            'course_details' => $this->crud_model->get_course_by_id($param2)->row_array(),
        ];
        return $this->load->view('backend/index', $data);
    }

    // ── Lessons ───────────────────────────────────────────────────────────────

    public function lessons($course_id = '', $action = '', $lesson_id = '')
    {
        // ADMIN-ONLY: lesson management restricted to admin
        $this->_require_admin();

        if ($action === 'add') {
            $this->crud_model->add_lesson();
            $this->session->set_flashdata('flash_message', get_phrase('lesson_added'));
            redirect(site_url('user/course_form/course_edit/' . $course_id), 'refresh');
        } elseif ($action === 'edit') {
            $this->crud_model->edit_lesson($lesson_id);
            $this->session->set_flashdata('flash_message', get_phrase('updated_successfully'));
            redirect(site_url('user/course_form/course_edit/' . $course_id), 'refresh');
        } elseif ($action === 'delete') {
            $this->crud_model->delete_lesson($lesson_id);
            $this->session->set_flashdata('flash_message', get_phrase('lesson_deleted'));
            redirect(site_url('user/course_form/course_edit/' . $course_id), 'refresh');
        } elseif ($action === 'lesson_add') {
            $data = [
                'page_name'  => 'lesson_add',
                'page_title' => get_phrase('add_lesson'),
                'param2'     => $lesson_id,
                'param3'     => $course_id,
            ];
            $this->load->view('backend/index', $data);
        } elseif ($action === 'lesson_edit') {
            $data = [
                'page_name'  => 'lesson_edit',
                'page_title' => get_phrase('edit_lesson'),
                'param2'     => $lesson_id,
                'param3'     => $course_id,
            ];
            $this->load->view('backend/index', $data);
        }
    }

    // ── Quizzes ───────────────────────────────────────────────────────────────

    public function quizes($course_id = '', $action = '', $quiz_id = '')
    {
        // ADMIN-ONLY: quiz management restricted to admin
        $this->_require_admin();

        if ($action === 'add') {
            $this->crud_model->add_quiz($course_id);
            $this->session->set_flashdata('flash_message', get_phrase('quiz_added'));
            redirect(site_url('user/course_form/course_edit/' . $course_id), 'refresh');
        } elseif ($action === 'edit') {
            $this->crud_model->edit_quiz($quiz_id);
            $this->session->set_flashdata('flash_message', get_phrase('updated_successfully'));
            redirect(site_url('user/course_form/course_edit/' . $course_id), 'refresh');
        } elseif ($action === 'delete') {
            $this->crud_model->delete_quiz($quiz_id);
            $this->session->set_flashdata('flash_message', get_phrase('quiz_deleted'));
            redirect(site_url('user/course_form/course_edit/' . $course_id), 'refresh');
        } elseif ($action === 'quiz_add') {
            $data = [
                'page_name'  => 'quiz_add',
                'page_title' => get_phrase('add_quiz'),
                'param2'     => $quiz_id,
                'param3'     => $course_id,
            ];
            $this->load->view('backend/index', $data);
        } elseif ($action === 'quiz_edit') {
            $data = [
                'page_name'  => 'quiz_edit',
                'page_title' => get_phrase('edit_quiz'),
                'param2'     => $quiz_id,
                'param3'     => $course_id,
            ];
            $this->load->view('backend/index', $data);
        }
    }

    // ── Quiz questions ────────────────────────────────────────────────────────

    public function quiz_questions($quiz_id = '', $action = '', $question_id = '')
    {
        if ($action === 'add') {
            $this->crud_model->add_quiz_question($quiz_id);
            $this->session->set_flashdata('flash_message', get_phrase('question_added'));
            redirect(site_url('user/quiz_questions/' . $quiz_id), 'refresh');
        } elseif ($action === 'edit') {
            $this->crud_model->edit_quiz_question($question_id);
            $this->session->set_flashdata('flash_message', get_phrase('updated_successfully'));
            redirect(site_url('user/quiz_questions/' . $quiz_id), 'refresh');
        } elseif ($action === 'delete') {
            $this->crud_model->delete_quiz_question($question_id);
            $this->session->set_flashdata('flash_message', get_phrase('question_deleted'));
            redirect(site_url('user/quiz_questions/' . $quiz_id), 'refresh');
        } elseif ($action === 'question_add') {
            $data = [
                'page_name'  => 'question_add',
                'page_title' => get_phrase('add_question'),
                'param2'     => $quiz_id,
            ];
            $this->load->view('backend/index', $data);
        } elseif ($action === 'question_edit') {
            $data = [
                'page_name'  => 'question_edit',
                'page_title' => get_phrase('edit_question'),
                'param2'     => $quiz_id,
                'param3'     => $question_id,
            ];
            $this->load->view('backend/index', $data);
        } else {
            // List questions for a quiz
            $data = [
                'page_name'  => 'quiz_questions',
                'page_title' => get_phrase('quiz_questions'),
                'param2'     => $quiz_id,
            ];
            $this->load->view('backend/index', $data);
        }
    }

    // ── Manage multiple choice options (AJAX) ─────────────────────────────────

    public function manage_multiple_choices_options()
    {
        $this->crud_model->manage_multiple_choices_options();
    }

    // ── Instructor revenue report ─────────────────────────────────────────────

    public function instructor_revenue($action = '')
    {
        $user_id = (int) $this->session->userdata('user_id');

        // FIX: Parse the date_range GET param exactly like Admin::instructor_revenue()
        // The view (user/instructor_revenue.php) needs $timestamp_start, $timestamp_end,
        // and $payment_history — none of these were being passed before.
        if ($action === 'filter_by_date_range') {
            $date_range      = $this->input->get('date_range', TRUE);
            $parts           = explode(' - ', $date_range);
            $timestamp_start = isset($parts[0]) ? strtotime($parts[0]) : strtotime('-29 days');
            $timestamp_end   = isset($parts[1]) ? strtotime($parts[1]) : strtotime(date('m/d/Y'));
        } else {
            $timestamp_start = strtotime('-29 days', time());
            $timestamp_end   = strtotime(date('m/d/Y'));
        }

        // Get only this instructor's payments (filter by course owner)
        $my_course_ids = [];
        $this->db->select('id')->where('user_id', $user_id);
        $my_courses = $this->db->get('course')->result_array();
        foreach ($my_courses as $c) {
            $my_course_ids[] = $c['id'];
        }

        $payment_history = [];
        if (!empty($my_course_ids)) {
            $this->db->where_in('course_id', $my_course_ids);
            $this->db->where('date_added >=', $timestamp_start);
            $this->db->where('date_added <=', $timestamp_end);
            $this->db->where('instructor_revenue >', 0);
            $payment_history = $this->db->get('payment')->result_array();
        }

        // Feature 5: Build monthly earnings for the chart (last 12 months)
        $monthly_earnings = array();
        for ($i = 11; $i >= 0; $i--) {
            $m_start = mktime(0, 0, 0, (int)date('n') - $i, 1);
            $m_end   = mktime(23, 59, 59, (int)date('n') - $i + 1, 0);
            $label   = date('M Y', $m_start);
            $amount  = 0;
            if (!empty($my_course_ids)) {
                $this->db->select_sum('instructor_revenue');
                $this->db->where_in('course_id', $my_course_ids);
                $this->db->where('date_added >=', $m_start);
                $this->db->where('date_added <=', $m_end);
                $row    = $this->db->get('payment')->row();
                $amount = round((float)($row->instructor_revenue ?? 0), 2);
            }
            $monthly_earnings[] = array('label' => $label, 'amount' => $amount);
        }

        $data = [
            'page_name'        => 'instructor_revenue',
            'page_title'       => get_phrase('instructor_revenue'),
            'user_id'          => $user_id,
            'timestamp_start'  => $timestamp_start,
            'timestamp_end'    => $timestamp_end,
            'payment_history'  => $payment_history,
            'monthly_earnings' => $monthly_earnings,
        ];

        // Force role to 'User' so backend/index.php loads user/ views
        $original_role = $this->session->userdata('role');
        $this->session->set_userdata('role', 'User');
        $this->load->view('backend/index', $data);
        $this->session->set_userdata('role', $original_role);
    }

    // ── Invoice ───────────────────────────────────────────────────────────────

    public function invoice($payment_id = 0)
    {
        $user_id    = (int) $this->session->userdata('user_id');
        $payment    = $this->db->get_where('payment', ['id' => (int) $payment_id])->row_array();

        // Only allow the instructor who received this payment to view it
        if (empty($payment)) { show_404(); return; }
        $course     = $this->crud_model->get_course_by_id($payment['course_id'])->row_array();
        $role_id    = (int) $this->session->userdata('role_id');
        if ($role_id !== 1 && (!empty($course) && (int) $course['user_id'] !== $user_id)) {
            show_error(get_phrase('access_denied'), 403); return;
        }

        $data = [
            'page_name'  => 'invoice',
            'page_title' => get_phrase('invoice'),
            'payment_id' => $payment_id,
            'payment'    => $payment,
        ];
        $this->load->view('backend/index', $data);
    }

    // ── Payment settings ──────────────────────────────────────────────────────

    public function payment_settings($action = '')
    {
        $user_id = (int) $this->session->userdata('user_id');

        if ($action === 'paypal_settings' && $this->input->post()) {
            $this->user_model->save_paypal_settings($user_id);
            $this->session->set_flashdata('flash_message', get_phrase('updated_successfully'));
            redirect(site_url('user/payment_settings'), 'refresh');
        } elseif ($action === 'stripe_settings' && $this->input->post()) {
            $this->user_model->save_stripe_settings($user_id);
            $this->session->set_flashdata('flash_message', get_phrase('updated_successfully'));
            redirect(site_url('user/payment_settings'), 'refresh');
        }

        $data = [
            'page_name'  => 'payment_settings',
            'page_title' => get_phrase('payment_settings'),
            'user_id'    => $user_id,
        ];
        $this->load->view('backend/index', $data);
    }

    // ── Preview a course (frontend) ───────────────────────────────────────────

    public function preview($course_id = '')
    {
        $course = $this->crud_model->get_course_by_id((int) $course_id)->row_array();
        if (empty($course)) { show_404(); return; }
        redirect(site_url('home/course/' . slugify($course['title']) . '/' . $course_id), 'refresh');
    }

    // ── AJAX: get sub-categories for a category ───────────────────────────────

    public function ajax_get_sub_category($category_id = '')
    {
        $sub_categories = $this->crud_model->get_sub_categories_by_parent_id($category_id)->result_array();
        echo json_encode($sub_categories);
    }

    // ── AJAX: get sections for a course ──────────────────────────────────────

    public function ajax_get_section($course_id = '')
    {
        $sections = $this->crud_model->get_section('course', (int) $course_id)->result_array();
        echo json_encode($sections);
    }

    // ── AJAX: get video details (for lesson form) ─────────────────────────────

    public function ajax_get_video_details()
    {
        $video_url = $this->input->post('video_url', TRUE);
        $details   = $this->crud_model->get_video_details($video_url);
        echo json_encode($details);
    }

    // ── AJAX: sort sections ───────────────────────────────────────────────────

    public function ajax_sort_section($course_id = '')
    {
        $this->_require_course_owner($course_id);
        $serialization = json_decode($this->input->post('updatedSerialization'));
        $container = [];
        foreach ($serialization as $key) {
            $container[] = $key->id;
        }
        $this->crud_model->serialize_section($course_id, json_encode($container));
    }

    // ── AJAX: sort lessons ────────────────────────────────────────────────────

    public function ajax_sort_lesson()
    {
        $serialization = json_decode($this->input->post('updatedSerialization'));
        $section_id    = $this->input->post('section_id');
        $container     = [];
        foreach ($serialization as $key) {
            $container[] = $key->id;
        }
        $this->crud_model->serialize_lesson($section_id, json_encode($container));
    }

    // ── AJAX: sort questions ──────────────────────────────────────────────────

    public function ajax_sort_question()
    {
        $serialization = json_decode($this->input->post('updatedSerialization'));
        $quiz_id       = $this->input->post('quiz_id');
        $container     = [];
        foreach ($serialization as $key) {
            $container[] = $key->id;
        }
        $this->crud_model->serialize_question($quiz_id, json_encode($container));
    }
}