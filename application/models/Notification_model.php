<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Notification_model
 *
 * Handles all in-app notifications.
 * File: application/models/Notification_model.php
 */
class Notification_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
    }

    // ══════════════════════════════════════════════
    // CREATE
    // ══════════════════════════════════════════════

    /**
     * Create a single notification for one user.
     *
     * @param int    $user_id    Recipient
     * @param string $type       enrolment|course_approved|course_pending|assignment_submitted|forum_reply|message|system
     * @param string $title      Short title (shown in bell dropdown)
     * @param string $body       Longer description (optional)
     * @param string $url        Where to go when clicked
     * @param int    $sender_id  Who triggered it (null = system)
     */
    public function create($user_id, $type, $title, $body = '', $url = '', $sender_id = NULL)
    {
        if (empty($user_id)) return FALSE;

        // Map type → icon + color
        $meta = $this->_type_meta($type);

        $this->db->insert('notifications', array(
            'user_id'    => (int)$user_id,
            'sender_id'  => $sender_id ? (int)$sender_id : NULL,
            'type'       => $type,
            'title'      => $title,
            'body'       => $body,
            'url'        => $url,
            'icon'       => $meta['icon'],
            'color'      => $meta['color'],
            'is_read'    => 0,
            'date_added' => time(),
        ));
        return $this->db->insert_id();
    }

    /**
     * Create the same notification for multiple users at once.
     */
    public function create_bulk(array $user_ids, $type, $title, $body = '', $url = '', $sender_id = NULL)
    {
        if (empty($user_ids)) return;
        foreach (array_unique($user_ids) as $uid) {
            if ($uid != $sender_id) { // don't notify yourself
                $this->create($uid, $type, $title, $body, $url, $sender_id);
            }
        }
    }

    // ══════════════════════════════════════════════
    // READ
    // ══════════════════════════════════════════════

    /**
     * Get notifications for a user (latest first).
     */
    public function get_for_user($user_id, $limit = 15)
    {
        $this->db->select('notifications.*, CONCAT(users.first_name," ",users.last_name) AS sender_name');
        $this->db->from('notifications');
        $this->db->join('users', 'users.id = notifications.sender_id', 'left');
        $this->db->where('notifications.user_id', (int)$user_id);
        $this->db->order_by('notifications.date_added', 'DESC');
        $this->db->limit((int)$limit);
        return $this->db->get()->result_array();
    }

    /**
     * Count unread notifications for a user.
     */
    public function count_unread($user_id)
    {
        return (int)$this->db->where('user_id', (int)$user_id)
                              ->where('is_read', 0)
                              ->count_all_results('notifications');
    }

    /**
     * Get only notifications newer than a given ID (for AJAX polling).
     * Returns array('notifications'=>[], 'unread_count'=>n)
     */
    public function get_since($user_id, $last_id = 0)
    {
        $this->db->select('notifications.*, CONCAT(users.first_name," ",users.last_name) AS sender_name');
        $this->db->from('notifications');
        $this->db->join('users', 'users.id = notifications.sender_id', 'left');
        $this->db->where('notifications.user_id', (int)$user_id);
        $this->db->where('notifications.id >', (int)$last_id);
        $this->db->order_by('notifications.date_added', 'DESC');
        $this->db->limit(10);
        $new = $this->db->get()->result_array();

        return array(
            'notifications' => $new,
            'unread_count'  => $this->count_unread($user_id),
        );
    }

    // ══════════════════════════════════════════════
    // UPDATE
    // ══════════════════════════════════════════════

    /**
     * Mark a single notification as read.
     */
    public function mark_read($notification_id, $user_id)
    {
        $this->db->where('id', (int)$notification_id)
                 ->where('user_id', (int)$user_id) // security: own only
                 ->update('notifications', array('is_read' => 1));
    }

    /**
     * Mark ALL notifications as read for a user.
     */
    public function mark_all_read($user_id)
    {
        $this->db->where('user_id', (int)$user_id)
                 ->where('is_read', 0)
                 ->update('notifications', array('is_read' => 1));
    }

    // ══════════════════════════════════════════════
    // DELETE
    // ══════════════════════════════════════════════

    /**
     * Delete notifications older than N days (run via cron or on login).
     */
    public function cleanup($days = 60)
    {
        $cutoff = time() - ($days * 86400);
        $this->db->where('date_added <', $cutoff)->delete('notifications');
    }

    // ══════════════════════════════════════════════
    // PRIVATE HELPERS
    // ══════════════════════════════════════════════

    private function _type_meta($type)
    {
        $map = array(
            'enrolment'            => array('icon' => 'fas fa-user-graduate', 'color' => 'success'),
            'course_approved'      => array('icon' => 'fas fa-check-circle',  'color' => 'success'),
            'course_pending'       => array('icon' => 'fas fa-clock',         'color' => 'warning'),
            'assignment_submitted' => array('icon' => 'fas fa-file-upload',   'color' => 'primary'),
            'assignment_reviewed'  => array('icon' => 'fas fa-star',          'color' => 'info'),
            'forum_reply'          => array('icon' => 'fas fa-reply',         'color' => 'info'),
            'forum_post'           => array('icon' => 'fas fa-comments',      'color' => 'info'),
            'message'              => array('icon' => 'fas fa-envelope',      'color' => 'primary'),
            'system'               => array('icon' => 'fas fa-bell',          'color' => 'secondary'),
        );
        return isset($map[$type]) ? $map[$type] : $map['system'];
    }
}