<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * application/models/Assignment_model.php
 *
 * FIXES IN THIS VERSION:
 *  [BUG-04] create_assignment() / update_assignment()
 *           — Assignment `description` was stored raw (no sanitization).
 *             This created a Stored XSS vector: instructor inputs
 *             `<script>alert(1)</script>` → stored → executed for every
 *             student/admin who views the assignment.
 *             FIX: strip_tags() with a safe allow-list of formatting tags.
 *
 *  [BUG-14] review_submission()
 *           — `marks_obtained` was cast to (int) but not bounded.
 *             An instructor could enter 99999 marks on an assignment
 *             with max_marks=100, corrupting grade data.
 *             FIX: marks_obtained is clamped to [0, max_marks].
 *
 * All other logic (file upload, deadline check, duplicate submission
 * prevention, etc.) is preserved unchanged from the previous version.
 */
class Assignment_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
    }

    // ══════════════════════════════════════════════
    // ASSIGNMENTS (instructor/admin)
    // ══════════════════════════════════════════════

    public function create_assignment($course_id)
    {
        $data = array(
            'course_id'     => (int)$course_id,
            'lesson_id'     => $this->input->post('lesson_id') ?: NULL,
            'title'         => html_escape($this->input->post('title')),

            // [BUG-04 FIX] description was stored raw — stored XSS risk.
            // Now sanitized with strip_tags(), allowing only safe formatting tags.
            'description'   => $this->_sanitize_description($this->input->post('description')),

            'deadline'      => $this->input->post('deadline') ? strtotime($this->input->post('deadline')) : NULL,
            'max_marks'     => (int)($this->input->post('max_marks') ?: 100),
            'allowed_types' => html_escape($this->input->post('allowed_types') ?: 'pdf,doc,docx,jpg,jpeg,png'),
            'created_by'    => $this->session->userdata('user_id'),
            'status'        => 1,
            'date_added'    => time(),
        );
        $this->db->insert('assignments', $data);
        return $this->db->insert_id();
    }

    public function update_assignment($assignment_id)
    {
        $data = array(
            'title'         => html_escape($this->input->post('title')),

            // [BUG-04 FIX] Same sanitization on update
            'description'   => $this->_sanitize_description($this->input->post('description')),

            'deadline'      => $this->input->post('deadline') ? strtotime($this->input->post('deadline')) : NULL,
            'max_marks'     => (int)($this->input->post('max_marks') ?: 100),
            'allowed_types' => html_escape($this->input->post('allowed_types') ?: 'pdf,doc,docx,jpg,jpeg,png'),
        );
        $this->db->where('id', (int)$assignment_id);
        $this->db->update('assignments', $data);
    }

    public function delete_assignment($assignment_id)
    {
        // Delete all submissions first
        $this->db->where('assignment_id', (int)$assignment_id);
        $this->db->delete('assignment_submissions');
        // Delete assignment
        $this->db->where('id', (int)$assignment_id);
        $this->db->delete('assignments');
    }

    public function get_assignments_by_course($course_id)
    {
        return $this->db->get_where('assignments', array(
            'course_id' => (int)$course_id,
            'status'    => 1,
        ))->result_array();
    }

    public function get_assignment_by_id($assignment_id)
    {
        return $this->db->get_where('assignments', array('id' => (int)$assignment_id))->row_array();
    }

    // ══════════════════════════════════════════════
    // SUBMISSIONS (student)
    // ══════════════════════════════════════════════

    /**
     * Student submits assignment — handles secure file upload.
     * Returns array('success'=>bool, 'message'=>string)
     */
    public function submit_assignment($assignment_id, $student_id)
    {
        $assignment = $this->get_assignment_by_id($assignment_id);
        if (empty($assignment)) {
            return array('success' => FALSE, 'message' => 'Assignment not found.');
        }

        // Check deadline
        if (!empty($assignment['deadline']) && time() > $assignment['deadline']) {
            $status = 'late'; // still allow but mark as late
        } else {
            $status = 'submitted';
        }

        // Check existing submission
        $existing = $this->get_submission($assignment_id, $student_id);
        if (!empty($existing)) {
            return array('success' => FALSE, 'message' => 'You have already submitted this assignment.');
        }

        // Validate file
        if (empty($_FILES['submission_file']['name'])) {
            return array('success' => FALSE, 'message' => 'Please select a file to upload.');
        }

        $allowed  = explode(',', $assignment['allowed_types']);
        $file_ext = strtolower(pathinfo($_FILES['submission_file']['name'], PATHINFO_EXTENSION));
        if (!in_array($file_ext, $allowed)) {
            return array('success' => FALSE, 'message' => 'File type not allowed. Allowed: ' . $assignment['allowed_types']);
        }

        // Max 10MB
        if ($_FILES['submission_file']['size'] > 10 * 1024 * 1024) {
            return array('success' => FALSE, 'message' => 'File size must be under 10MB.');
        }

        // Secure upload
        $upload_dir = 'uploads/assignments/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $safe_name = 'sub_' . $assignment_id . '_' . $student_id . '_' . time() . '.' . $file_ext;
        $dest      = $upload_dir . $safe_name;

        if (!move_uploaded_file($_FILES['submission_file']['tmp_name'], $dest)) {
            return array('success' => FALSE, 'message' => 'File upload failed. Check folder permissions.');
        }

        $data = array(
            'assignment_id' => (int)$assignment_id,
            'student_id'    => (int)$student_id,
            'file_path'     => $dest,
            'original_name' => html_escape($_FILES['submission_file']['name']),
            'note'          => html_escape($this->input->post('note')),
            'status'        => $status,
            'submitted_at'  => time(),
        );
        $this->db->insert('assignment_submissions', $data);
        return array('success' => TRUE, 'message' => 'Assignment submitted successfully.');
    }

    public function get_submission($assignment_id, $student_id)
    {
        return $this->db->get_where('assignment_submissions', array(
            'assignment_id' => (int)$assignment_id,
            'student_id'    => (int)$student_id,
        ))->row_array();
    }

    public function get_all_submissions_for_assignment($assignment_id)
    {
        $this->db->select('assignment_submissions.*, users.first_name, users.last_name, users.email');
        $this->db->from('assignment_submissions');
        $this->db->join('users', 'users.id = assignment_submissions.student_id');
        $this->db->where('assignment_submissions.assignment_id', (int)$assignment_id);
        $this->db->order_by('assignment_submissions.submitted_at', 'ASC');
        return $this->db->get()->result_array();
    }

    /**
     * Instructor reviews a submission — gives marks + feedback.
     *
     * [BUG-14 FIX] marks_obtained is now clamped to [0, max_marks].
     * Previously any integer could be stored (e.g. 99999 on a 100-mark assignment).
     */
    public function review_submission($submission_id)
    {
        // Retrieve the submission to get the assignment_id for max_marks lookup
        $submission = $this->get_submission_by_id($submission_id);
        $max_marks  = 100; // safe default

        if (!empty($submission)) {
            $assignment = $this->get_assignment_by_id($submission['assignment_id']);
            if (!empty($assignment)) {
                $max_marks = (int) $assignment['max_marks'];
            }
        }

        // [BUG-14 FIX] Clamp marks to valid range: 0 ≤ marks ≤ max_marks
        $raw_marks      = (int) $this->input->post('marks_obtained');
        $marks_obtained = max(0, min($raw_marks, $max_marks));

        $data = array(
            'marks_obtained' => $marks_obtained,
            'feedback'       => html_escape($this->input->post('feedback')),
            'reviewed_by'    => $this->session->userdata('user_id'),
            'reviewed_at'    => time(),
            'status'         => 'reviewed',
        );
        $this->db->where('id', (int)$submission_id);
        $this->db->update('assignment_submissions', $data);
    }

    public function get_submission_by_id($submission_id)
    {
        return $this->db->get_where('assignment_submissions', array('id' => (int)$submission_id))->row_array();
    }

    public function get_student_assignments($course_id, $student_id)
    {
        $this->db->select('assignments.*, assignment_submissions.id as sub_id,
            assignment_submissions.status as sub_status,
            assignment_submissions.marks_obtained,
            assignment_submissions.feedback,
            assignment_submissions.submitted_at');
        $this->db->from('assignments');
        $this->db->join('assignment_submissions',
            'assignment_submissions.assignment_id = assignments.id
             AND assignment_submissions.student_id = ' . (int)$student_id,
            'left');
        $this->db->where('assignments.course_id', (int)$course_id);
        $this->db->where('assignments.status', 1);
        return $this->db->get()->result_array();
    }

    // ══════════════════════════════════════════════
    // Private helpers
    // ══════════════════════════════════════════════

    /**
     * [BUG-04] Sanitize assignment description.
     *
     * Strips all HTML except a safe whitelist of formatting tags.
     * Prevents stored XSS via <script>, <img onerror=...>, etc.
     *
     * Allowed tags: <p> <br> <strong> <em> <u> <ul> <ol> <li> <a> <h3> <h4> <blockquote>
     *
     * @param  string $raw  Raw input from POST
     * @return string       Sanitized description
     */
    private function _sanitize_description($raw)
    {
        if (empty($raw)) {
            return '';
        }

        $allowed_tags = '<p><br><strong><b><em><i><u><ul><ol><li><a><h3><h4><blockquote><pre><code>';

        // strip_tags removes disallowed tags
        $stripped = strip_tags($raw, $allowed_tags);

        // Additionally strip any remaining event attributes (e.g. onclick, onerror)
        // by removing on* attributes from surviving tags
        $stripped = preg_replace('/(<[^>]+)\s+on\w+\s*=\s*"[^"]*"/i', '$1', $stripped);
        $stripped = preg_replace('/(<[^>]+)\s+on\w+\s*=\s*\'[^\']*\'/i', '$1', $stripped);
        $stripped = preg_replace('/(<[^>]+)\s+on\w+\s*=[^\s>]*/i', '$1', $stripped);

        // Strip javascript: URIs from href/src attributes
        $stripped = preg_replace('/(<[^>]+(href|src)\s*=\s*")[^"]*javascript:[^"]*/i', '$1#', $stripped);
        $stripped = preg_replace("/(<[^>]+(href|src)\\s*=\\s*')[^']*javascript:[^']*/i", "$1#", $stripped);

        return $stripped;
    }
}