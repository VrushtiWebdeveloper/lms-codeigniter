<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Assignment Controller — FIXED VERSION
 *
 * BUGS FIXED (new in this version, beyond BUG-5 already fixed):
 *  [FIX-A1] index()    — No enrollment check; any logged-in user could view
 *                         assignment lists for courses they haven't enrolled in.
 *                         Fix: verify enrollment (or instructor/admin status).
 *  [FIX-A2] submit()   — No enrollment check; any logged-in user could submit
 *                         to assignments for courses they haven't enrolled in.
 *                         Fix: check enrollment before calling the model.
 *  [FIX-A3] download() — Used file_get_contents() which loads the entire file
 *                         into memory. Large submission files would exhaust RAM.
 *                         Fix: use readfile() with proper headers instead.
 *  [FIX-A4] download() — file_path was used directly without realpath() validation;
 *                         a manipulated DB value could read arbitrary files.
 *                         Fix: validate the resolved path is inside the uploads dir.
 *  [FIX-A5] create()   — After successful creation, redirect to submissions page
 *                         only if $id is valid; invalid ID redirected to
 *                         /assignment/submissions/0.
 *                         Fix: redirect to the assignment list if $id is falsy.
 *
 * BUG-5 (retained): _require_instructor_or_admin() uses course ownership,
 * not the unreliable 'role' string.
 */
class Assignment extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('assignment_model');
        $this->load->model('crud_model');
        $this->load->library('session');

        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, post-check=0, pre-check=0');
        $this->output->set_header('Pragma: no-cache');
    }

    // ── Access helpers ────────────────────────────────────────────────────────

    private function _require_login()
    {
        if (!$this->session->userdata('user_login') && !$this->session->userdata('admin_login')) {
            redirect(site_url('home/login'), 'refresh');
            exit;
        }
    }

    /**
     * Require admin OR the instructor who owns the course.
     */
    private function _require_instructor_or_admin($course_id = 0)
    {
        $this->_require_login();

        if ((int)$this->session->userdata('role_id') === 1) return; // admin

        if ($course_id > 0) {
            $course = $this->crud_model->get_course_by_id($course_id)->row_array();
            if (empty($course)) show_404();

            $current_user_id = (int)$this->session->userdata('user_id');
            if ((int)$course['user_id'] !== $current_user_id) {
                $this->session->set_flashdata('error_message', get_phrase('you_do_not_have_permission_to_access_this_course'));
                redirect(site_url('home'), 'refresh');
                exit;
            }
        } else {
            // No course_id supplied — require instructor role_id
            if ((int)$this->session->userdata('role_id') !== 2) {
                $this->session->set_flashdata('error_message', get_phrase('you_do_not_have_permission_to_access_this_course'));
                redirect(site_url('home'), 'refresh');
                exit;
            }
        }
    }

    /**
     * [FIX-A1/A2] Verify enrollment (or instructor/admin access) for a course.
     */
    private function _require_enrollment_or_instructor($course_id)
    {
        $this->_require_login();
        if ((int)$this->session->userdata('role_id') === 1) return; // admin

        $user_id = (int)$this->session->userdata('user_id');
        $course  = $this->crud_model->get_course_by_id((int)$course_id)->row_array();

        // Instructor who owns the course
        if (!empty($course) && (int)$course['user_id'] === $user_id) return;

        // Enrolled student
        $enrolled = $this->db->where(['user_id' => $user_id, 'course_id' => (int)$course_id])
                             ->count_all_results('enrol');
        if (!$enrolled) {
            $this->session->set_flashdata('error_message', get_phrase('you_do_not_have_permission_to_access_this_course'));
            redirect(site_url('home'), 'refresh');
            exit;
        }
    }

    // ── Student: view assignments for a course ────────────────────────────────
    public function index($course_id = 0)
    {
        $this->_require_login();
        // [FIX-A1] Require enrollment or instructor/admin
        $this->_require_enrollment_or_instructor($course_id);

        $user_id     = (int)$this->session->userdata('user_id');
        $assignments = $this->assignment_model->get_student_assignments((int)$course_id, $user_id);
        $course      = $this->crud_model->get_course_by_id((int)$course_id)->row_array();

        $page_data = [
            'page_name'   => 'assignments',
            'page_title'  => get_phrase('assignments'),
            'assignments' => $assignments,
            'course'      => $course,
            'course_id'   => $course_id,
        ];
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/assignment_list', $page_data);
    }

    // ── Instructor: create assignment ─────────────────────────────────────────
    public function create($course_id = 0)
    {
        $this->_require_instructor_or_admin($course_id);

        if ($this->input->post('submit')) {
            $id = $this->assignment_model->create_assignment((int)$course_id);
            $this->session->set_flashdata('flash_message', 'Assignment created successfully.');
            // [FIX-A5] Only redirect to submissions page if $id is valid
            if ($id) {
                redirect(site_url('assignment/submissions/' . (int)$id), 'refresh');
            } else {
                redirect(site_url('assignment/index/' . (int)$course_id), 'refresh');
            }
            return;
        }

        $course  = $this->crud_model->get_course_by_id((int)$course_id)->row_array();
        $lessons = $this->crud_model->get_lessons('course', (int)$course_id)->result_array();

        $page_data = [
            'page_name'  => 'assignment_form',
            'page_title' => 'Create Assignment',
            'course'     => $course,
            'course_id'  => $course_id,
            'lessons'    => $lessons,
            'assignment' => [],
        ];
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/assignment_form', $page_data);
    }

    // ── Instructor: edit assignment ───────────────────────────────────────────
    public function edit($assignment_id = 0)
    {
        $assignment = $this->assignment_model->get_assignment_by_id((int)$assignment_id);
        if (empty($assignment)) show_404();

        $this->_require_instructor_or_admin($assignment['course_id']);

        if ($this->input->post('submit')) {
            $this->assignment_model->update_assignment((int)$assignment_id);
            $this->session->set_flashdata('flash_message', 'Assignment updated successfully.');
            redirect(site_url('assignment/submissions/' . (int)$assignment_id), 'refresh');
            return;
        }

        $course  = $this->crud_model->get_course_by_id($assignment['course_id'])->row_array();
        $lessons = $this->crud_model->get_lessons('course', $assignment['course_id'])->result_array();

        $page_data = [
            'page_name'  => 'assignment_form',
            'page_title' => 'Edit Assignment',
            'course'     => $course,
            'course_id'  => $assignment['course_id'],
            'lessons'    => $lessons,
            'assignment' => $assignment,
        ];
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/assignment_form', $page_data);
    }

    // ── Instructor: delete assignment ─────────────────────────────────────────
    public function delete($assignment_id = 0)
    {
        $assignment = $this->assignment_model->get_assignment_by_id((int)$assignment_id);
        if (empty($assignment)) show_404();

        $this->_require_instructor_or_admin($assignment['course_id']);

        $this->assignment_model->delete_assignment((int)$assignment_id);
        $this->session->set_flashdata('flash_message', 'Assignment deleted.');
        redirect(site_url('home/course/' . slugify($assignment['title']) . '/' . $assignment['course_id']), 'refresh');
    }

    // ── Student: submit assignment ────────────────────────────────────────────
    public function submit($assignment_id = 0)
    {
        $this->_require_login();

        $assignment = $this->assignment_model->get_assignment_by_id((int)$assignment_id);
        if (empty($assignment)) show_404();

        // [FIX-A2] Check enrollment before submitting
        $this->_require_enrollment_or_instructor($assignment['course_id']);

        $user_id = (int)$this->session->userdata('user_id');
        $result  = $this->assignment_model->submit_assignment((int)$assignment_id, $user_id);

        if ($result['success']) {
            $this->session->set_flashdata('flash_message', $result['message']);
        } else {
            $this->session->set_flashdata('error_message', $result['message']);
        }
        redirect(site_url('assignment/index/' . $assignment['course_id']), 'refresh');
    }

    // ── Instructor: view all submissions ─────────────────────────────────────
    public function submissions($assignment_id = 0)
    {
        $assignment = $this->assignment_model->get_assignment_by_id((int)$assignment_id);
        if (empty($assignment)) show_404();

        $this->_require_instructor_or_admin($assignment['course_id']);

        $submissions = $this->assignment_model->get_all_submissions_for_assignment((int)$assignment_id);

        $page_data = [
            'page_name'   => 'assignment_submissions',
            'page_title'  => 'Submissions: ' . htmlspecialchars($assignment['title'], ENT_QUOTES, 'UTF-8'),
            'assignment'  => $assignment,
            'submissions' => $submissions,
        ];
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/assignment_submissions', $page_data);
    }

    // ── Instructor: review a submission ──────────────────────────────────────
    public function review($submission_id = 0)
    {
        $submission = $this->assignment_model->get_submission_by_id((int)$submission_id);
        if (empty($submission)) show_404();

        $assignment = $this->assignment_model->get_assignment_by_id($submission['assignment_id']);
        if (empty($assignment)) show_404();

        $this->_require_instructor_or_admin($assignment['course_id']);

        if ($this->input->post('submit')) {
            $this->assignment_model->review_submission((int)$submission_id);
            $this->session->set_flashdata('flash_message', 'Review saved successfully.');
            redirect(site_url('assignment/submissions/' . $submission['assignment_id']), 'refresh');
            return;
        }

        $page_data = [
            'page_name'  => 'assignment_review',
            'page_title' => 'Review Submission',
            'submission' => $submission,
            'assignment' => $assignment,
        ];
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/assignment_review', $page_data);
    }

    // ── Secure file download for submission files ─────────────────────────────
    public function download($submission_id = 0)
    {
        $this->_require_login();

        $submission = $this->assignment_model->get_submission_by_id((int)$submission_id);
        if (empty($submission)) show_404();

        $user_id = (int)$this->session->userdata('user_id');

        if ((int)$this->session->userdata('role_id') !== 1 && (int)$submission['student_id'] !== $user_id) {
            $assignment = $this->assignment_model->get_assignment_by_id($submission['assignment_id']);
            $course     = $this->crud_model->get_course_by_id($assignment['course_id'])->row_array();
            if (empty($course) || (int)$course['user_id'] !== $user_id) {
                show_error('Access denied.', 403);
            }
        }

        $file_path = $submission['file_path'] ?? '';
        if (empty($file_path)) show_404();

        // [FIX-A4] Validate the resolved path is inside the uploads directory
        $base_dir  = realpath(FCPATH . 'uploads');
        $real_path = realpath($file_path);
        if ($real_path === FALSE || strpos($real_path, $base_dir . DIRECTORY_SEPARATOR) !== 0 || !is_file($real_path)) {
            show_404();
        }

        // [FIX-A3] Stream with readfile() instead of loading entire file into memory
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mime     = $finfo->file($real_path) ?: 'application/octet-stream';
        $filename = $submission['original_name'] ?? basename($real_path);

        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . addslashes($filename) . '"');
        header('Content-Length: ' . filesize($real_path));
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');

        if (ob_get_level()) ob_end_clean();
        readfile($real_path);
        exit;
    }
}