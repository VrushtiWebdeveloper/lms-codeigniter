<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Forum_model
 * Discussion forum per course — posts and threaded replies.
 * File: application/models/Forum_model.php
 */
class Forum_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
    }

    // ══════════════════════════════════════════════
    // POSTS
    // ══════════════════════════════════════════════

    public function create_post($course_id)
    {
        $data = array(
            'course_id'  => (int)$course_id,
            'user_id'    => $this->session->userdata('user_id'),
            'title'      => html_escape($this->input->post('title')),
            'body'       => html_escape($this->input->post('body')),
            'is_pinned'  => 0,
            'is_deleted' => 0,
            'reply_count'=> 0,
            'date_added' => time(),
        );
        $this->db->insert('forum_posts', $data);
        return $this->db->insert_id();
    }

    public function get_posts_by_course($course_id, $limit = 20, $offset = 0)
    {
        $this->db->select('forum_posts.*, users.first_name, users.last_name');
        $this->db->from('forum_posts');
        $this->db->join('users', 'users.id = forum_posts.user_id');
        $this->db->where('forum_posts.course_id', (int)$course_id);
        $this->db->where('forum_posts.is_deleted', 0);
        $this->db->order_by('forum_posts.is_pinned', 'DESC');
        $this->db->order_by('forum_posts.date_added', 'DESC');
        $this->db->limit($limit, $offset);
        return $this->db->get()->result_array();
    }

    public function count_posts_by_course($course_id)
    {
        return $this->db->where('course_id', (int)$course_id)
                        ->where('is_deleted', 0)
                        ->count_all_results('forum_posts');
    }

    public function get_post_by_id($post_id)
    {
        $this->db->select('forum_posts.*, users.first_name, users.last_name');
        $this->db->from('forum_posts');
        $this->db->join('users', 'users.id = forum_posts.user_id');
        $this->db->where('forum_posts.id', (int)$post_id);
        return $this->db->get()->row_array();
    }

    public function delete_post($post_id)
    {
        // Soft delete
        $this->db->where('id', (int)$post_id);
        $this->db->update('forum_posts', array('is_deleted' => 1));
        // Also soft-delete all replies
        $this->db->where('post_id', (int)$post_id);
        $this->db->update('forum_replies', array('is_deleted' => 1));
    }

    public function pin_post($post_id, $pin = 1)
    {
        $this->db->where('id', (int)$post_id);
        $this->db->update('forum_posts', array('is_pinned' => (int)$pin));
    }

    // ══════════════════════════════════════════════
    // REPLIES
    // ══════════════════════════════════════════════

    public function create_reply($post_id)
    {
        $data = array(
            'post_id'    => (int)$post_id,
            'user_id'    => $this->session->userdata('user_id'),
            'body'       => html_escape($this->input->post('body')),
            'is_deleted' => 0,
            'date_added' => time(),
        );
        $this->db->insert('forum_replies', $data);
        // Increment reply count
        $this->db->where('id', (int)$post_id);
        $this->db->set('reply_count', 'reply_count + 1', FALSE);
        $this->db->update('forum_posts');
        return $this->db->insert_id();
    }

    public function get_replies_by_post($post_id)
    {
        $this->db->select('forum_replies.*, users.first_name, users.last_name');
        $this->db->from('forum_replies');
        $this->db->join('users', 'users.id = forum_replies.user_id');
        $this->db->where('forum_replies.post_id', (int)$post_id);
        $this->db->where('forum_replies.is_deleted', 0);
        $this->db->order_by('forum_replies.date_added', 'ASC');
        return $this->db->get()->result_array();
    }

    public function delete_reply($reply_id)
    {
        $reply = $this->db->get_where('forum_replies', array('id' => (int)$reply_id))->row_array();
        if (!empty($reply)) {
            $this->db->where('id', (int)$reply_id);
            $this->db->update('forum_replies', array('is_deleted' => 1));
            // Decrement reply count
            $this->db->where('id', (int)$reply['post_id']);
            $this->db->where('reply_count >', 0);
            $this->db->set('reply_count', 'reply_count - 1', FALSE);
            $this->db->update('forum_posts');
        }
    }

    public function can_moderate($post_or_reply, $course_id)
    {
        // Returns true if current user is admin, the instructor of course, or the author
        $role = strtolower($this->session->userdata('role'));
        if ($role === 'admin') return TRUE;

        $course = $this->db->get_where('course', array('id' => (int)$course_id))->row_array();
        if (!empty($course) && $course['user_id'] == $this->session->userdata('user_id')) return TRUE;

        // Is author?
        if (isset($post_or_reply['user_id']) && $post_or_reply['user_id'] == $this->session->userdata('user_id')) return TRUE;

        return FALSE;
    }
}