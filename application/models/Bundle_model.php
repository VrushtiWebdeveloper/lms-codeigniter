<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Bundle_model
 * File: application/models/Bundle_model.php
 */
class Bundle_model extends CI_Model {

    public function __construct()
    {
        parent::__construct();
        $this->load->library('secure_uploader');
    }

    // ── Create bundle ────────────────────────────────────────────
    public function create_bundle()
    {
        $data = array(
            'title'       => html_escape($this->input->post('title')),
            'description' => html_escape($this->input->post('description')),
            'price'       => (float) $this->input->post('price'),
            'is_active'   => 1,
            'date_added'  => time(),
        );

        if (!empty($_FILES['thumbnail']['name'])) {
            $filename = $this->secure_uploader->image(
                $_FILES['thumbnail'],
                'uploads/thumbnails/bundle_thumbnails/',
                md5(uniqid()) . '.jpg'
            );
            if ($filename) $data['thumbnail'] = $filename;
        }

        $this->db->insert('bundles', $data);
        $bundle_id = $this->db->insert_id();

        // Attach courses
        $course_ids = $this->input->post('course_ids'); // array from multi-select
        if (!empty($course_ids) && is_array($course_ids)) {
            foreach ($course_ids as $course_id) {
                $this->db->insert('bundle_courses', array(
                    'bundle_id' => $bundle_id,
                    'course_id' => (int) $course_id,
                ));
            }
        }
        return $bundle_id;
    }

    // ── Update bundle ────────────────────────────────────────────
    public function update_bundle($bundle_id)
    {
        $data = array(
            'title'       => html_escape($this->input->post('title')),
            'description' => html_escape($this->input->post('description')),
            'price'       => (float) $this->input->post('price'),
            'is_active'   => (int) $this->input->post('is_active'),
        );

        if (!empty($_FILES['thumbnail']['name'])) {
            $filename = $this->secure_uploader->image(
                $_FILES['thumbnail'],
                'uploads/thumbnails/bundle_thumbnails/',
                md5(uniqid()) . '.jpg'
            );
            if ($filename) $data['thumbnail'] = $filename;
        }

        $this->db->where('id', (int)$bundle_id);
        $this->db->update('bundles', $data);

        // Replace course list
        $this->db->delete('bundle_courses', array('bundle_id' => (int)$bundle_id));
        $course_ids = $this->input->post('course_ids');
        if (!empty($course_ids) && is_array($course_ids)) {
            foreach ($course_ids as $course_id) {
                $this->db->insert('bundle_courses', array(
                    'bundle_id' => (int)$bundle_id,
                    'course_id' => (int)$course_id,
                ));
            }
        }
    }

    // ── Delete bundle ─────────────────────────────────────────────
    public function delete_bundle($bundle_id)
    {
        $this->db->delete('bundle_courses',   array('bundle_id' => (int)$bundle_id));
        $this->db->delete('bundle_purchases', array('bundle_id' => (int)$bundle_id));
        $this->db->delete('bundles',          array('id'        => (int)$bundle_id));
    }

    // ── Get all active bundles ───────────────────────────────────
    public function get_all_bundles($active_only = FALSE)
    {
        if ($active_only) $this->db->where('is_active', 1);
        return $this->db->get('bundles')->result_array();
    }

    // ── Get single bundle ────────────────────────────────────────
    public function get_bundle_by_id($id)
    {
        return $this->db->get_where('bundles', array('id' => (int)$id))->row_array();
    }

    // ── Get courses in a bundle ───────────────────────────────────
    public function get_bundle_courses($bundle_id)
    {
        $this->db->select('c.*');
        $this->db->from('bundle_courses bc');
        $this->db->join('course c', 'c.id = bc.course_id');
        $this->db->where('bc.bundle_id', (int)$bundle_id);
        return $this->db->get()->result_array();
    }

    // ── Check if user already purchased bundle ───────────────────
    public function user_has_bundle($user_id, $bundle_id)
    {
        return $this->db->get_where('bundle_purchases', array(
            'user_id'   => (int)$user_id,
            'bundle_id' => (int)$bundle_id,
        ))->num_rows() > 0;
    }

    // ── Record bundle purchase & enrol user in all courses ───────
    public function purchase_bundle($user_id, $bundle_id, $amount_paid, $payment_type)
    {
        // Record purchase
        $this->db->insert('bundle_purchases', array(
            'user_id'      => (int) $user_id,
            'bundle_id'    => (int) $bundle_id,
            'amount_paid'  => (float) $amount_paid,
            'payment_type' => $payment_type,
            'date_added'   => time(),
        ));

        // Enrol user in every course in the bundle
        $courses = $this->get_bundle_courses($bundle_id);
        foreach ($courses as $course) {
            $already = $this->db->get_where('enrol', array(
                'user_id'   => (int)$user_id,
                'course_id' => (int)$course['id'],
            ))->num_rows();

            if (!$already) {
                $this->db->insert('enrol', array(
                    'user_id'   => (int) $user_id,
                    'course_id' => (int) $course['id'],
                    'date_added'=> time(),
                ));
            }
        }
    }

    // ── Get bundle thumbnail URL ─────────────────────────────────
    public function get_bundle_thumbnail_url($bundle_id)
    {
        $bundle = $this->get_bundle_by_id($bundle_id);
        if (!empty($bundle['thumbnail']) && file_exists('uploads/thumbnails/bundle_thumbnails/'.$bundle['thumbnail'])) {
            return base_url('uploads/thumbnails/bundle_thumbnails/'.$bundle['thumbnail']);
        }
        return base_url('uploads/thumbnails/course_thumbnails/course-thumbnail.png');
    }

    // ── Calculate original total vs bundle price ─────────────────
    public function get_bundle_savings($bundle_id)
    {
        $courses = $this->get_bundle_courses($bundle_id);
        $original_total = 0;
        foreach ($courses as $c) {
            $original_total += ($c['discount_flag'] == 1) ? $c['discounted_price'] : $c['price'];
        }
        $bundle = $this->get_bundle_by_id($bundle_id);
        return array(
            'original_total' => $original_total,
            'bundle_price'   => $bundle['price'],
            'savings'        => max(0, $original_total - $bundle['price']),
        );
    }
}