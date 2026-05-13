<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Analytics_model
 *
 * Handles:
 *  - Lesson progress tracking (mark complete, get % per course)
 *  - Certificate issuance and verification
 *  - Admin dashboard analytics (enrolment trends, revenue, popular courses)
 *
 * File: application/models/Analytics_model.php
 */
class Analytics_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
    }

    // ══════════════════════════════════════════════════════════════
    // LESSON PROGRESS
    // ══════════════════════════════════════════════════════════════

    /**
     * Mark a lesson as completed by the current user.
     */
    public function mark_lesson_complete($course_id, $lesson_id)
    {
        $user_id = $this->session->userdata('user_id');
        if (!$user_id) return FALSE;

        $exists = $this->db->get_where('lesson_progress', array(
            'user_id'   => $user_id,
            'lesson_id' => $lesson_id,
        ))->num_rows();

        if (!$exists) {
            $this->db->insert('lesson_progress', array(
                'user_id'    => $user_id,
                'course_id'  => $course_id,
                'lesson_id'  => $lesson_id,
                'completed'  => 1,
                'date_added' => time(),
            ));
        }
        return TRUE;
    }

    /**
     * Get IDs of completed lessons for a user in a course.
     */
    public function get_completed_lesson_ids($user_id, $course_id)
    {
        $rows = $this->db->get_where('lesson_progress', array(
            'user_id'  => $user_id,
            'course_id'=> $course_id,
            'completed'=> 1,
        ))->result_array();

        return array_column($rows, 'lesson_id');
    }

    /**
     * Calculate % completion for a user in a course.
     * Returns integer 0–100.
     */
    public function get_course_progress($user_id, $course_id)
    {
        $total = $this->db->get_where('lesson', array('course_id' => $course_id))->num_rows();
        if ($total === 0) return 0;

        $done = $this->db->get_where('lesson_progress', array(
            'user_id'   => $user_id,
            'course_id' => $course_id,
            'completed' => 1,
        ))->num_rows();

        return (int) round(($done / $total) * 100);
    }

    /**
     * Get progress for ALL courses a user is enrolled in.
     * Returns array: [ ['course_id'=>x, 'progress'=>y], ... ]
     */
    public function get_all_progress_for_user($user_id)
    {
        $enrolments = $this->db->get_where('enrol', array('user_id' => $user_id))->result_array();
        $result = array();
        foreach ($enrolments as $e) {
            $result[] = array(
                'course_id' => $e['course_id'],
                'progress'  => $this->get_course_progress($user_id, $e['course_id']),
            );
        }
        return $result;
    }

    // ══════════════════════════════════════════════════════════════
    // CERTIFICATES
    // ══════════════════════════════════════════════════════════════

    /**
     * Issue a certificate if course is 100% complete.
     * Returns the certificate token, or FALSE if not yet complete.
     */
    public function issue_certificate($user_id, $course_id)
    {
        $progress = $this->get_course_progress($user_id, $course_id);
        if ($progress < 100) return FALSE;

        // Check if already issued
        $existing = $this->db->get_where('certificates', array(
            'user_id'  => $user_id,
            'course_id'=> $course_id,
        ))->row_array();

        if ($existing) return $existing['token'];

        // Issue new certificate
        $token = bin2hex(random_bytes(16)); // 32-char hex token
        $this->db->insert('certificates', array(
            'user_id'   => $user_id,
            'course_id' => $course_id,
            'token'     => $token,
            'issued_at' => time(),
        ));
        return $token;
    }

    /**
     * Get certificate record by token (for verification / PDF generation).
     */
    public function get_certificate_by_token($token)
    {
        return $this->db->get_where('certificates', array('token' => $token))->row_array();
    }

    /**
     * Get certificate for user+course (if exists).
     */
    public function get_certificate($user_id, $course_id)
    {
        return $this->db->get_where('certificates', array(
            'user_id'  => $user_id,
            'course_id'=> $course_id,
        ))->row_array();
    }

    // ══════════════════════════════════════════════════════════════
    // ADMIN ANALYTICS
    // ══════════════════════════════════════════════════════════════

    /**
     * Monthly enrolment counts for the current year (array of 12 ints).
     */
    public function get_monthly_enrolments($year = NULL)
    {
        if (!$year) $year = date('Y');
        $data = array();
        for ($m = 1; $m <= 12; $m++) {
            $start = mktime(0, 0, 0, $m, 1, $year);
            $end   = mktime(23, 59, 59, $m, cal_days_in_month(CAL_GREGORIAN, $m, $year), $year);
            $this->db->where('date_added >=', $start);
            $this->db->where('date_added <=', $end);
            $data[] = (int) $this->db->count_all_results('enrol');
        }
        return $data;
    }

    /**
     * Monthly admin revenue for the current year (array of 12 floats).
     */
    public function get_monthly_revenue($year = NULL)
    {
        if (!$year) $year = date('Y');
        $data = array();
        for ($m = 1; $m <= 12; $m++) {
            $start = mktime(0, 0, 0, $m, 1, $year);
            $end   = mktime(23, 59, 59, $m, cal_days_in_month(CAL_GREGORIAN, $m, $year), $year);
            $this->db->select_sum('admin_revenue');
            $this->db->where('date_added >=', $start);
            $this->db->where('date_added <=', $end);
            $val = $this->db->get('payment')->row()->admin_revenue;
            $data[] = $val ? (float) $val : 0;
        }
        return $data;
    }

    /**
     * Top N courses by enrolment count.
     */
    public function get_popular_courses($limit = 8)
    {
        $this->db->select('course_id, COUNT(*) as enrol_count');
        $this->db->group_by('course_id');
        $this->db->order_by('enrol_count', 'DESC');
        $this->db->limit($limit);
        return $this->db->get('enrol')->result_array();
    }

    /**
     * Total revenue (all time).
     */
    public function get_total_revenue()
    {
        $this->db->select_sum('admin_revenue');
        return (float)($this->db->get('payment')->row()->admin_revenue ?? 0);
    }

    /**
     * Total number of certificates issued.
     */
    public function get_total_certificates()
    {
        return $this->db->count_all('certificates');
    }

    /**
     * Average course completion % across all enrolled students.
     */
    public function get_average_completion()
    {
        $total_enrol = $this->db->count_all('enrol');
        if ($total_enrol === 0) return 0;

        $total_progress = 0;
        $enrolments = $this->db->get('enrol')->result_array();
        foreach ($enrolments as $e) {
            $total_progress += $this->get_course_progress($e['user_id'], $e['course_id']);
        }
        return round($total_progress / $total_enrol);
    }

    /**
     * New student registrations per month for the current year.
     */
    public function get_monthly_new_students($year = NULL)
    {
        if (!$year) $year = date('Y');
        $data = array();
        for ($m = 1; $m <= 12; $m++) {
            $start = mktime(0, 0, 0, $m, 1, $year);
            $end   = mktime(23, 59, 59, $m, cal_days_in_month(CAL_GREGORIAN, $m, $year), $year);
            $this->db->where('role_id', 2);
            $this->db->where('date_added >=', $start);
            $this->db->where('date_added <=', $end);
            $data[] = (int) $this->db->count_all_results('users');
        }
        return $data;
    }
}