<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Learning_model
 * Handles: Video Progress, Course Prerequisites, Drip Content
 * File: application/models/Learning_model.php
 */
class Learning_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
    }

    // ══════════════════════════════════════════════
    // FEATURE 3: VIDEO PROGRESS TRACKING
    // ══════════════════════════════════════════════

    /**
     * Save/update video progress for a user+lesson.
     * Called via AJAX every 10 seconds while video plays.
     */
    public function save_video_progress($user_id, $lesson_id, $course_id, $watched_seconds, $total_seconds)
    {
        $user_id        = (int)$user_id;
        $lesson_id      = (int)$lesson_id;
        $course_id      = (int)$course_id;
        $watched        = (int)$watched_seconds;
        $total          = (int)$total_seconds;
        $percent        = ($total > 0) ? min(100, (int)round(($watched / $total) * 100)) : 0;
        $completed      = ($percent >= 90) ? 1 : 0;

        // Upsert
        $existing = $this->db->get_where('video_progress', array(
            'user_id'   => $user_id,
            'lesson_id' => $lesson_id,
        ))->row_array();

        if ($existing) {
            // Don't reduce watched time (seek-back should not reduce progress)
            if ($watched < $existing['watched_seconds'] && $existing['completed'] == 1) {
                return; // already completed, don't overwrite
            }
            $this->db->where('user_id', $user_id);
            $this->db->where('lesson_id', $lesson_id);
            $this->db->update('video_progress', array(
                'watched_seconds' => $watched,
                'total_seconds'   => $total,
                'percent'         => $percent,
                'completed'       => $completed,
                'last_updated'    => time(),
            ));
        } else {
            $this->db->insert('video_progress', array(
                'user_id'         => $user_id,
                'lesson_id'       => $lesson_id,
                'course_id'       => $course_id,
                'watched_seconds' => $watched,
                'total_seconds'   => $total,
                'percent'         => $percent,
                'completed'       => $completed,
                'last_updated'    => time(),
            ));
        }

        // If completed, also mark lesson_progress
        if ($completed) {
            $this->_mark_lesson_complete($user_id, $lesson_id, $course_id);
        }
    }

    private function _mark_lesson_complete($user_id, $lesson_id, $course_id)
    {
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
    }

    /**
     * Public wrapper for _mark_lesson_complete().
     * Called by Home::mark_lesson_complete() AJAX endpoint.
     * The private method is kept private for internal use;
     * this public one validates input before delegating.
     */
    public function mark_lesson_complete_direct($user_id, $lesson_id, $course_id)
    {
        $user_id   = (int) $user_id;
        $lesson_id = (int) $lesson_id;
        $course_id = (int) $course_id;

        if ($user_id <= 0 || $lesson_id <= 0 || $course_id <= 0) {
            return FALSE;
        }

        $this->_mark_lesson_complete($user_id, $lesson_id, $course_id);
        return TRUE;
    }

    /**
     * Get last watched position for resume playback.
     * Returns seconds (int).
     */
    public function get_video_progress($user_id, $lesson_id)
    {
        $row = $this->db->get_where('video_progress', array(
            'user_id'   => (int)$user_id,
            'lesson_id' => (int)$lesson_id,
        ))->row_array();

        return $row ?: array('watched_seconds' => 0, 'percent' => 0, 'completed' => 0);
    }

    public function get_course_video_progress($user_id, $course_id)
    {
        return $this->db->get_where('video_progress', array(
            'user_id'  => (int)$user_id,
            'course_id'=> (int)$course_id,
        ))->result_array();
    }

    // ══════════════════════════════════════════════
    // FEATURE 4: COURSE PREREQUISITES
    // ══════════════════════════════════════════════

    public function set_prerequisites($course_id, $prerequisite_ids)
    {
        // Replace all prerequisites for this course
        $this->db->where('course_id', (int)$course_id);
        $this->db->delete('course_prerequisites');

        foreach ((array)$prerequisite_ids as $prereq_id) {
            $prereq_id = (int)$prereq_id;
            if ($prereq_id && $prereq_id != (int)$course_id) {
                $this->db->insert('course_prerequisites', array(
                    'course_id'       => (int)$course_id,
                    'prerequisite_id' => $prereq_id,
                ));
            }
        }
    }

    public function get_prerequisites($course_id)
    {
        $this->db->select('course_prerequisites.*, course.title as prereq_title, course.id as prereq_course_id');
        $this->db->from('course_prerequisites');
        $this->db->join('course', 'course.id = course_prerequisites.prerequisite_id');
        $this->db->where('course_prerequisites.course_id', (int)$course_id);
        return $this->db->get()->result_array();
    }

    /**
     * Check if a student has completed all prerequisites for a course.
     * Returns array('passed'=>bool, 'missing'=>array of course titles)
     */
    public function check_prerequisites($course_id, $user_id)
    {
        $prerequisites = $this->get_prerequisites($course_id);
        if (empty($prerequisites)) {
            return array('passed' => TRUE, 'missing' => array());
        }

        $missing = array();
        foreach ($prerequisites as $prereq) {
            // Check if enrolled and completed (100% lesson progress)
            $total_lessons = $this->db->where('course_id', (int)$prereq['prerequisite_id'])
                                      ->count_all_results('lesson');
            $completed_lessons = $this->db->where('user_id', (int)$user_id)
                                          ->where('course_id', (int)$prereq['prerequisite_id'])
                                          ->where('completed', 1)
                                          ->count_all_results('lesson_progress');

            if ($total_lessons == 0 || $completed_lessons < $total_lessons) {
                $missing[] = $prereq['prereq_title'];
            }
        }

        return array('passed' => empty($missing), 'missing' => $missing);
    }

    // ══════════════════════════════════════════════
    // FEATURE 5: DRIP CONTENT
    // ══════════════════════════════════════════════

    public function save_drip_settings($lesson_id)
    {
        $drip_type = $this->input->post('drip_type') ?: 'immediate';
        $data = array('drip_type' => $drip_type);

        if ($drip_type === 'delay') {
            $data['drip_days'] = (int)($this->input->post('drip_days') ?: 0);
            $data['drip_date'] = NULL;
        } elseif ($drip_type === 'date') {
            $data['drip_date'] = strtotime($this->input->post('drip_date'));
            $data['drip_days'] = NULL;
        } else {
            $data['drip_days'] = NULL;
            $data['drip_date'] = NULL;
        }

        $this->db->where('id', (int)$lesson_id);
        $this->db->update('lesson', $data);
    }

    /**
     * Check if a specific lesson is unlocked for a user.
     * Returns array('unlocked'=>bool, 'unlocks_on'=>string|null)
     */
    public function is_lesson_unlocked($lesson, $user_id, $course_id)
    {
        // If no drip, always unlocked
        if (empty($lesson['drip_type']) || $lesson['drip_type'] === 'immediate') {
            return array('unlocked' => TRUE, 'unlocks_on' => NULL);
        }

        // Get enrollment date
        $enrol = $this->db->get_where('enrol', array(
            'user_id'   => (int)$user_id,
            'course_id' => (int)$course_id,
        ))->row_array();

        if (empty($enrol)) {
            return array('unlocked' => FALSE, 'unlocks_on' => 'Not enrolled');
        }

        $enrol_date = $enrol['date_added'] ?? time();

        if ($lesson['drip_type'] === 'delay') {
            $unlock_time = $enrol_date + ((int)$lesson['drip_days'] * 86400);
            if (time() >= $unlock_time) {
                return array('unlocked' => TRUE, 'unlocks_on' => NULL);
            }
            return array(
                'unlocked'   => FALSE,
                'unlocks_on' => date('M d, Y', $unlock_time),
            );
        }

        if ($lesson['drip_type'] === 'date') {
            if (time() >= (int)$lesson['drip_date']) {
                return array('unlocked' => TRUE, 'unlocks_on' => NULL);
            }
            return array(
                'unlocked'   => FALSE,
                'unlocks_on' => date('M d, Y', (int)$lesson['drip_date']),
            );
        }

        return array('unlocked' => TRUE, 'unlocks_on' => NULL);
    }

    /**
     * Get all lessons for a course with unlock status for a user.
     */
    public function get_lessons_with_drip($course_id, $user_id)
    {
        $lessons = $this->db->get_where('lesson', array('course_id' => (int)$course_id))->result_array();
        foreach ($lessons as &$lesson) {
            $status = $this->is_lesson_unlocked($lesson, $user_id, $course_id);
            $lesson['is_unlocked']  = $status['unlocked'];
            $lesson['unlocks_on']   = $status['unlocks_on'];
        }
        return $lessons;
    }
}