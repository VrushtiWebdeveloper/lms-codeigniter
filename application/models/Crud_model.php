<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Crud_model extends CI_Model {

    function __construct()
    {
        parent::__construct();
        $this->load->library('secure_uploader');
        // FIX #4.4 — Removed set_header() calls; cache headers belong in Admin_Controller (MY_Controller.php)
    }

    public function get_categories($param1 = "") {
        if ($param1 != "") {
            $this->db->where('id', $param1);
        }
        $this->db->where('parent', 0);
        return $this->db->get('category');
    }

    public function get_category_details_by_id($id) {
        return $this->db->get_where('category', array('id' => $id));
    }

public function get_category_id($slug = "") {
    $category_details = $this->db->get_where('category', array('slug' => $slug))->row_array();
    return !empty($category_details) ? (int) $category_details['id'] : 0;
}

    public function add_category() {
        $data['code']   = html_escape($this->input->post('code'));
        $data['name']   = html_escape($this->input->post('name'));
        $data['parent'] = html_escape($this->input->post('parent'));
        $data['slug']   = slugify(html_escape($this->input->post('name')));
        if ($this->input->post('parent') == 0) {
            if ($_POST['font_awesome_class'] != "") {
                $data['font_awesome_class'] = html_escape($this->input->post('font_awesome_class'));
            } else {
                $data['font_awesome_class'] = 'fas fa-chess';
            }
            if (!file_exists('uploads/thumbnails/category_thumbnails')) {
                mkdir('uploads/thumbnails/category_thumbnails', 0755, true);
            }
            if ($_FILES['category_thumbnail']['name'] == "") {
                $data['thumbnail'] = 'category-thumbnail.png';
            } else {
                $safe_name = $this->secure_uploader->image($_FILES['category_thumbnail'], 'uploads/thumbnails/category_thumbnails/', md5(rand(10000000, 20000000)).'.jpg');
                $data['thumbnail'] = $safe_name ?: 'category-thumbnail.png';
            }
        }
        $data['date_added'] = strtotime(date('D, d-M-Y'));
        $this->db->insert('category', $data);
    }

    public function edit_category($param1) {
        $data['name']   = html_escape($this->input->post('name'));
        $data['parent'] = html_escape($this->input->post('parent'));
        $data['slug']   = slugify(html_escape($this->input->post('name')));
        if ($this->input->post('parent') == 0) {
            if ($_POST['font_awesome_class'] != "") {
                $data['font_awesome_class'] = html_escape($this->input->post('font_awesome_class'));
            } else {
                $data['font_awesome_class'] = 'fas fa-chess';
            }
            if (!file_exists('uploads/category_thumbnails')) {
                mkdir('uploads/category_thumbnails', 0755, true);
            }
            if ($_FILES['category_thumbnail']['name'] != "") {
                $safe_name = $this->secure_uploader->image($_FILES['category_thumbnail'], 'uploads/thumbnails/category_thumbnails/', md5(rand(10000000, 20000000)).'.jpg');
                if ($safe_name) { $data['thumbnail'] = $safe_name; }
            }
        }
        $data['last_modified'] = strtotime(date('D, d-M-Y'));
        $this->db->where('id', $param1);
        $this->db->update('category', $data);
    }

    public function delete_category($category_id) {
        $this->db->where('id', $category_id);
        $this->db->delete('category');
    }

    public function get_sub_categories($parent_id = "") {
        return $this->db->get_where('category', array('parent' => $parent_id))->result_array();
    }

    public function enrol_history($course_id = "") {
        if ($course_id > 0) {
            return $this->db->get_where('enrol', array('course_id' => $course_id));
        } else {
            return $this->db->get('enrol');
        }
    }

    public function enrol_history_by_user_id($user_id = "") {
        return $this->db->get_where('enrol', array('user_id' => $user_id));
    }

    public function all_enrolled_student() {
        $this->db->select('user_id');
        $this->db->distinct('user_id');
        return $this->db->get('enrol');
    }

    public function enrol_history_by_date_range($timestamp_start = "", $timestamp_end = "") {
        $this->db->order_by('date_added', 'desc');
        $this->db->where('date_added >=', $timestamp_start);
        $this->db->where('date_added <=', $timestamp_end);
        return $this->db->get('enrol');
    }

    public function get_revenue_by_user_type($timestamp_start = "", $timestamp_end = "", $revenue_type = "") {
        $course_ids    = array();
        $courses       = array();
        $admin_details = $this->user_model->get_admin_details()->row_array();
        if ($revenue_type == 'instructor_revenue') {
            $this->db->where('user_id !=', $admin_details['id']);
            $this->db->select('id');
            $courses = $this->db->get('course')->result_array();
            foreach ($courses as $course) {
                if (!in_array($course['id'], $course_ids)) {
                    array_push($course_ids, $course['id']);
                }
            }
            if (sizeof($course_ids)) {
                $this->db->where_in('course_id', $course_ids);
            } else {
                return array();
            }
        }
        $this->db->order_by('date_added', 'desc');
        $this->db->where('date_added >=', $timestamp_start);
        $this->db->where('date_added <=', $timestamp_end);
        return $this->db->get('payment')->result_array();
    }

    public function get_instructor_revenue($timestamp_start = "", $timestamp_end = "") {
        $course_ids = array();
        $this->db->where('user_id', $this->session->userdata('user_id'));
        $this->db->select('id');
        $courses = $this->db->get('course')->result_array();
        foreach ($courses as $course) {
            if (!in_array($course['id'], $course_ids)) {
                array_push($course_ids, $course['id']);
            }
        }
        if (sizeof($course_ids)) {
            $this->db->where_in('course_id', $course_ids);
        } else {
            return array();
        }
        $this->db->order_by('date_added', 'desc');
        $this->db->where('date_added >=', $timestamp_start);
        $this->db->where('date_added <=', $timestamp_end);
        return $this->db->get('payment')->result_array();
    }

    public function delete_payment_history($param1) {
        $this->db->where('id', $param1);
        $this->db->delete('payment');
    }

    public function delete_enrol_history($param1) {
        $this->db->where('id', $param1);
        $this->db->delete('enrol');
    }

    // FIX #1.2 — Added default value $user_id = 0 so calling without argument no longer causes fatal error
    public function purchase_history($user_id = 0) {
        if ($user_id > 0) {
            return $this->db->get_where('payment', array('user_id' => $user_id));
        } else {
            return $this->db->get('payment');
        }
    }

    public function get_payment_details_by_id($payment_id = "") {
        return $this->db->get_where('payment', array('id' => $payment_id))->row_array();
    }

    public function update_instructor_payment_status($payment_id = "") {
        $updater = array('instructor_payment_status' => 1);
        $this->db->where('id', $payment_id);
        $this->db->update('payment', $updater);
    }

    // FIX #3.3 — Replaced 17 individual UPDATE queries with single update_batch() call
    public function update_system_settings() {
        $fields = [
            'system_name', 'system_title', 'author', 'slogan',
            'language', 'text_align', 'system_email', 'address',
            'phone', 'youtube_api_key', 'vimeo_api_key', 'purchase_code',
            'footer_text', 'footer_link', 'website_keywords',
            'website_description', 'student_email_verification',
        ];

        $rows = [];
        foreach ($fields as $field) {
            $rows[] = [
                'key'   => $field,
                'value' => html_escape($this->input->post($field)),
            ];
        }
        // Single batched query instead of 17 sequential UPDATEs
        $this->db->update_batch('settings', $rows, 'key');
    }

    public function update_smtp_settings() {
        $data['value'] = html_escape($this->input->post('protocol'));
        $this->db->where('key', 'protocol');
        $this->db->update('settings', $data);

        $data['value'] = html_escape($this->input->post('smtp_host'));
        $this->db->where('key', 'smtp_host');
        $this->db->update('settings', $data);

        $data['value'] = html_escape($this->input->post('smtp_port'));
        $this->db->where('key', 'smtp_port');
        $this->db->update('settings', $data);

        $data['value'] = html_escape($this->input->post('smtp_user'));
        $this->db->where('key', 'smtp_user');
        $this->db->update('settings', $data);

        $data['value'] = html_escape($this->input->post('smtp_pass'));
        $this->db->where('key', 'smtp_pass');
        $this->db->update('settings', $data);
    }

    public function update_paypal_settings() {
        $paypal_info = array();
        $paypal['active']               = $this->input->post('paypal_active');
        $paypal['mode']                 = $this->input->post('paypal_mode');
        $paypal['sandbox_client_id']    = $this->input->post('sandbox_client_id');
        $paypal['production_client_id'] = $this->input->post('production_client_id');
        array_push($paypal_info, $paypal);
        $data['value'] = json_encode($paypal_info);
        $this->db->where('key', 'paypal');
        $this->db->update('settings', $data);

        $data['value'] = html_escape($this->input->post('paypal_currency'));
        $this->db->where('key', 'paypal_currency');
        $this->db->update('settings', $data);
    }

    public function update_stripe_settings() {
        $stripe_info = array();
        $stripe['active']          = $this->input->post('stripe_active');
        $stripe['testmode']        = $this->input->post('testmode');
        $stripe['public_key']      = $this->input->post('public_key');
        $stripe['secret_key']      = $this->input->post('secret_key');
        $stripe['public_live_key'] = $this->input->post('public_live_key');
        $stripe['secret_live_key'] = $this->input->post('secret_live_key');
        array_push($stripe_info, $stripe);
        $data['value'] = json_encode($stripe_info);
        $this->db->where('key', 'stripe_keys');
        $this->db->update('settings', $data);

        $data['value'] = html_escape($this->input->post('stripe_currency'));
        $this->db->where('key', 'stripe_currency');
        $this->db->update('settings', $data);
    }

    public function update_system_currency() {
        $data['value'] = html_escape($this->input->post('system_currency'));
        $this->db->where('key', 'system_currency');
        $this->db->update('settings', $data);

        $data['value'] = html_escape($this->input->post('currency_position'));
        $this->db->where('key', 'currency_position');
        $this->db->update('settings', $data);
    }

    public function update_instructor_settings() {
        $data['value'] = html_escape($this->input->post('allow_instructor'));
        $this->db->where('key', 'allow_instructor');
        $this->db->update('settings', $data);

        $data['value'] = html_escape($this->input->post('instructor_revenue'));
        $this->db->where('key', 'instructor_revenue');
        $this->db->update('settings', $data);
    }

    public function get_lessons($type = "", $id = "") {
        $this->db->order_by("order", "asc");
        if ($type == "course") {
            return $this->db->get_where('lesson', array('course_id' => $id));
        } elseif ($type == "section") {
            return $this->db->get_where('lesson', array('section_id' => $id));
        } elseif ($type == "lesson") {
            return $this->db->get_where('lesson', array('id' => $id));
        } else {
            return $this->db->get('lesson');
        }
    }

    // FIX #2.4 — Sanitised short_description, description, meta_description, meta_keywords
    public function add_course($param1 = "") {
        $outcomes     = $this->trim_and_return_json($this->input->post('outcomes'));
        $requirements = $this->trim_and_return_json($this->input->post('requirements'));

        $data['title']             = html_escape($this->input->post('title'));
        // FIX #2.4 — html_escape() plain text fields; strip_tags() for rich HTML description
        $data['short_description'] = html_escape($this->input->post('short_description'));
        $data['description']       = strip_tags(
            $this->input->post('description'),
            '<p><br><strong><em><ul><ol><li><a><h2><h3><img><blockquote><pre><code>'
        );
        $data['outcomes']          = $outcomes;
        $data['language']          = $this->input->post('language_made_in');
        $data['sub_category_id']   = $this->input->post('sub_category_id');
        $category_details          = $this->get_category_details_by_id($this->input->post('sub_category_id'))->row_array();
        $data['category_id']       = $category_details['parent'];
        $data['requirements']      = $requirements;
        $data['price']             = $this->input->post('price');
        $data['discount_flag']     = $this->input->post('discount_flag');
        $data['discounted_price']  = $this->input->post('discounted_price');
        $data['level']             = $this->input->post('level');
        $data['is_free_course']    = $this->input->post('is_free_course');
        $data['video_url']         = html_escape($this->input->post('course_overview_url'));

        if ($this->input->post('course_overview_url') != "") {
            $data['course_overview_provider'] = html_escape($this->input->post('course_overview_provider'));
        } else {
            $data['course_overview_provider'] = "";
        }

        $data['date_added']       = strtotime(date('D, d-M-Y'));
        $data['section']          = json_encode(array());
        $data['is_top_course']    = $this->input->post('is_top_course');
        $data['user_id']          = $this->session->userdata('user_id');
        // FIX #2.4
        $data['meta_description'] = html_escape($this->input->post('meta_description'));
        $data['meta_keywords']    = html_escape($this->input->post('meta_keywords'));

// FIX: Use the session role_id to detect admin — not a fragile DB ID comparison.
// role_id == 1 means administrator in this LMS.
$is_admin_user = ($this->session->userdata('role_id') == 1 
                  || $this->session->userdata('admin_login') == 1);

$data['is_admin'] = $is_admin_user ? 1 : 0;

if ($param1 == "save_to_draft") {
    $data['status'] = 'draft';
} elseif ($is_admin_user) {
    $data['status'] = 'active';  // Admin-created courses go live immediately
} else {
    $data['status'] = 'pending'; // Instructor courses need admin approval
}
        $this->db->insert('course', $data);

        $course_id = $this->db->insert_id();
        if (!file_exists('uploads/thumbnails/course_thumbnails')) {
            mkdir('uploads/thumbnails/course_thumbnails', 0755, true);
        }
        if ($_FILES['course_thumbnail']['name'] != "") {
            $this->secure_uploader->image($_FILES['course_thumbnail'], 'uploads/thumbnails/course_thumbnails/', $course_id.'.jpg');
        }
        if ($data['status'] == 'approved') {
            $this->session->set_flashdata('flash_message', get_phrase('course_added_successfully'));
        } elseif ($data['status'] == 'pending') {
            $this->session->set_flashdata('flash_message', get_phrase('course_added_successfully').'. '.get_phrase('please_wait_untill_Admin_approves_it'));
        } elseif ($data['status'] == 'draft') {
            $this->session->set_flashdata('flash_message', get_phrase('your_course_has_been_added_to_draft'));
        }
    }

    function trim_and_return_json($untrimmed_array) {
        $trimmed_array = array();
        if (sizeof($untrimmed_array) > 0) {
            foreach ($untrimmed_array as $row) {
                if ($row != "") {
                    array_push($trimmed_array, $row);
                }
            }
        }
        return json_encode($trimmed_array);
    }

    // FIX #2.4 — Sanitised title (was missing html_escape), short_description, description, meta fields
    public function update_course($course_id, $type = "") {
        $outcomes     = $this->trim_and_return_json($this->input->post('outcomes'));
        $requirements = $this->trim_and_return_json($this->input->post('requirements'));

        // FIX #2.4 — title was missing html_escape() in original
        $data['title']             = html_escape($this->input->post('title'));
        $data['short_description'] = html_escape($this->input->post('short_description'));
        $data['description']       = strip_tags(
            $this->input->post('description'),
            '<p><br><strong><em><ul><ol><li><a><h2><h3><img><blockquote><pre><code>'
        );
        $data['outcomes']          = $outcomes;
        $data['language']          = $this->input->post('language_made_in');
        $data['category_id']       = $this->input->post('category_id');
        $data['sub_category_id']   = $this->input->post('sub_category_id');
        $data['requirements']      = $requirements;
        $data['is_free_course']    = $this->input->post('is_free_course');
        $data['price']             = $this->input->post('price');
        $data['discount_flag']     = $this->input->post('discount_flag');
        $data['discounted_price']  = $this->input->post('discounted_price');
        $data['level']             = $this->input->post('level');
        $data['video_url']         = $this->input->post('course_overview_url');

        if ($this->input->post('course_overview_url') != "") {
            $data['course_overview_provider'] = html_escape($this->input->post('course_overview_provider'));
        } else {
            $data['course_overview_provider'] = "";
        }

        // FIX #2.4
        $data['meta_description'] = html_escape($this->input->post('meta_description'));
        $data['meta_keywords']    = html_escape($this->input->post('meta_keywords'));
        $data['last_modified']    = strtotime(date('D, d-M-Y'));

        if ($this->input->post('is_top_course') != 1) {
            $data['is_top_course'] = 0;
        } else {
            $data['is_top_course'] = 1;
        }

        $course_owner = $this->db->get_where('course', array('id' => $course_id))->row_array();
        if ($type == "save_to_draft") {
            $data['status'] = 'draft';
        } elseif (!empty($course_owner['is_admin']) && $course_owner['is_admin'] == 1) {
            $data['status'] = 'active';
        } else {
            $data['status'] = 'pending';
        }

        // FIX #2.5 — For non-admins, enforce ownership in WHERE clause
        $this->db->where('id', (int) $course_id);
        $is_admin = ($this->session->userdata('admin_login') == 1); // FIX: session stores string '1', not boolean true
        if (!$is_admin) {
            $this->db->where('user_id', (int) $this->session->userdata('user_id'));
        }
        $this->db->update('course', $data);

        if ($this->db->affected_rows() === 0 && !$is_admin) {
            show_error('Forbidden: you do not own this course.', 403);
        }

        if ($_FILES['course_thumbnail']['name'] != "") {
            $this->secure_uploader->image($_FILES['course_thumbnail'], 'uploads/thumbnails/course_thumbnails/', $course_id.'.jpg');
        }
        if ($data['status'] == 'approved') {
            $this->session->set_flashdata('flash_message', get_phrase('course_updated_successfully'));
        } elseif ($data['status'] == 'pending') {
            $this->session->set_flashdata('flash_message', get_phrase('course_updated_successfully').'. '.get_phrase('please_wait_untill_Admin_approves_it'));
        } elseif ($data['status'] == 'draft') {
            $this->session->set_flashdata('flash_message', get_phrase('your_course_has_been_added_to_draft'));
        }
    }

    public function change_course_status($status = "", $course_id = "") {
        $updater = array('status' => $status);
        $this->db->where('id', $course_id);
        $this->db->update('course', $updater);
    }

    public function get_course_thumbnail_url($course_id) {
        if (file_exists('uploads/thumbnails/course_thumbnails/'.$course_id.'.jpg'))
            return base_url().'uploads/thumbnails/course_thumbnails/'.$course_id.'.jpg';
        else
            return base_url().'uploads/thumbnails/course_thumbnails/course-thumbnail.png';
    }

    public function get_lesson_thumbnail_url($lesson_id) {
        if (file_exists('uploads/thumbnails/lesson_thumbnails/'.$lesson_id.'.jpg'))
            return base_url().'uploads/thumbnails/lesson_thumbnails/'.$lesson_id.'.jpg';
        else
            return base_url().'uploads/thumbnails/thumbnail.png';
    }

    public function get_my_courses_by_category_id($category_id) {
        $this->db->select('course_id');
        $course_lists_by_enrol = $this->db->get_where('enrol', array('user_id' => $this->session->userdata('user_id')))->result_array();
        $course_ids = array();
        foreach ($course_lists_by_enrol as $row) {
            if (!in_array($row['course_id'], $course_ids)) {
                array_push($course_ids, $row['course_id']);
            }
        }
        $this->db->where_in('id', $course_ids);
        $this->db->where('category_id', $category_id);
        return $this->db->get('course');
    }

    public function get_my_courses_by_search_string($search_string) {
        $this->db->select('course_id');
        $course_lists_by_enrol = $this->db->get_where('enrol', array('user_id' => $this->session->userdata('user_id')))->result_array();
        $course_ids = array();
        foreach ($course_lists_by_enrol as $row) {
            if (!in_array($row['course_id'], $course_ids)) {
                array_push($course_ids, $row['course_id']);
            }
        }
        $this->db->where_in('id', $course_ids);
        $this->db->like('title', $search_string);
        return $this->db->get('course');
    }

    public function get_courses_by_search_string($search_string) {
        $this->db->like('title', $search_string);
        $this->db->where('status', 'active');
        return $this->db->get('course');
    }

    public function get_course_by_id($course_id = "") {
        return $this->db->get_where('course', array('id' => $course_id));
    }

    // FIX #2.5 — IDOR fix: non-admins can only delete their own courses
    public function delete_course($course_id) {
        $user_id  = $this->session->userdata('user_id');
        $is_admin = ($this->session->userdata('admin_login') == 1); // FIX: session stores string '1', not boolean true

        $this->db->where('id', (int) $course_id);
        if (!$is_admin) {
            $this->db->where('user_id', (int) $user_id); // ownership constraint
        }
        $this->db->delete('course');

        if ($this->db->affected_rows() === 0 && !$is_admin) {
            show_error('Forbidden: you do not own this course.', 403);
        }
    }

    public function get_top_courses() {
        return $this->db->get_where('course', array('is_top_course' => 1, 'status' => 'active'));
    }

    public function get_default_category_id() {
        $categories = $this->get_categories()->result_array();
        foreach ($categories as $category) {
            return $category['id'];
        }
    }

    public function get_courses_by_user_id($param1 = "") {
        $courses['draft']   = $this->db->get_where('course', array('user_id' => $param1, 'status' => 'draft'));
        $courses['pending'] = $this->db->get_where('course', array('user_id' => $param1, 'status' => 'pending'));
        $courses['active']  = $this->db->get_where('course', array('user_id' => $param1, 'status' => 'active'));
        return $courses;
    }

    public function get_status_wise_courses($status = "") {
        if ($status != "") {
            $courses = $this->db->get_where('course', array('status' => $status));
        } else {
            $courses['draft']   = $this->db->get_where('course', array('status' => 'draft'));
            $courses['pending'] = $this->db->get_where('course', array('status' => 'pending'));
            $courses['active']  = $this->db->get_where('course', array('status' => 'active'));
        }
        return $courses;
    }

    public function get_status_wise_courses_for_instructor($status = "") {
        if ($status != "") {
            $this->db->where('status', $status);
            $this->db->where('user_id', $this->session->userdata('user_id'));
            $courses = $this->db->get('course');
        } else {
            $this->db->where('status', 'draft');
            $this->db->where('user_id', $this->session->userdata('user_id'));
            $courses['draft'] = $this->db->get('course');

            $this->db->where('user_id', $this->session->userdata('user_id'));
            $this->db->where('status', 'draft');
            $courses['pending'] = $this->db->get('course');

            $this->db->where('status', 'draft');
            $this->db->where('user_id', $this->session->userdata('user_id'));
            $courses['active'] = $this->db->get_where('course');
        }
        return $courses;
    }

    public function get_default_sub_category_id($default_cateegory_id) {
        $sub_categories = $this->get_sub_categories($default_cateegory_id);
        foreach ($sub_categories as $sub_category) {
            return $sub_category['id'];
        }
    }

    public function get_instructor_wise_courses($instructor_id = "", $return_as = "") {
        $courses = $this->db->get_where('course', array('user_id' => $instructor_id));
        if ($return_as == 'simple_array') {
            $array = array();
            foreach ($courses->result_array() as $course) {
                if (!in_array($course['id'], $array)) {
                    array_push($array, $course['id']);
                }
            }
            return $array;
        } else {
            return $courses;
        }
    }

    public function get_instructor_wise_payment_history($instructor_id = "") {
        $courses = $this->get_instructor_wise_courses($instructor_id, 'simple_array');
        if (sizeof($courses) > 0) {
            $this->db->where_in('course_id', $courses);
            return $this->db->get('payment')->result_array();
        } else {
            return array();
        }
    }
    

    public function add_section($course_id) {
        $data['title']     = html_escape($this->input->post('title'));
        $data['course_id'] = $course_id;
        $this->db->insert('section', $data);
        $section_id = $this->db->insert_id();

        $course_details    = $this->get_course_by_id($course_id)->row_array();
        $previous_sections = json_decode($course_details['section']);

        if (sizeof($previous_sections) > 0) {
            array_push($previous_sections, $section_id);
        } else {
            $previous_sections = array();
            array_push($previous_sections, $section_id);
        }
        $updater['section'] = json_encode($previous_sections);
        $this->db->where('id', $course_id);
        $this->db->update('course', $updater);
    }

    public function edit_section($section_id) {
        // FIX: html_escape() was missing — section title was saved raw (XSS risk)
        $data['title'] = html_escape($this->input->post('title'));
        $this->db->where('id', $section_id);
        $this->db->update('section', $data);
    }

    public function delete_section($course_id, $section_id) {
        $this->db->where('id', $section_id);
        $this->db->delete('section');

        $course_details    = $this->get_course_by_id($course_id)->row_array();
        $previous_sections = json_decode($course_details['section']);

        if (sizeof($previous_sections) > 0) {
            $new_section = array();
            for ($i = 0; $i < sizeof($previous_sections); $i++) {
                if ($previous_sections[$i] != $section_id) {
                    array_push($new_section, $previous_sections[$i]);
                }
            }
            $updater['section'] = json_encode($new_section);
            $this->db->where('id', $course_id);
            $this->db->update('course', $updater);
        }
    }

    public function get_section($type_by, $id) {
        $this->db->order_by("order", "asc");
        if ($type_by == 'course') {
            return $this->db->get_where('section', array('course_id' => $id));
        } elseif ($type_by == 'section') {
            return $this->db->get_where('section', array('id' => $id));
        }
    }

    public function serialize_section($course_id, $serialization) {
        $updater = array('section' => $serialization);
        $this->db->where('id', $course_id);
        $this->db->update('course', $updater);
    }

    public function add_lesson() {
        $data['course_id']  = html_escape($this->input->post('course_id'));
        $data['title']      = html_escape($this->input->post('title'));
        $data['section_id'] = html_escape($this->input->post('section_id'));

        $lesson_type_array     = explode('-', $this->input->post('lesson_type'));
        $lesson_type           = $lesson_type_array[0];
        $data['attachment_type'] = $lesson_type_array[1];
        $data['lesson_type']   = $lesson_type;

        if ($lesson_type == 'video') {
            $lesson_provider = $this->input->post('lesson_provider');
            if ($lesson_provider == 'youtube' || $lesson_provider == 'vimeo') {
                if ($this->input->post('video_url') == "" || $this->input->post('duration') == "") {
                    $this->session->set_flashdata('error_message', get_phrase('invalid_lesson_url_and_duration'));
                    redirect(site_url(strtolower($this->session->userdata('role')).'/course_form/course_edit/'.$data['course_id']), 'refresh');
                }
                $data['video_url']        = html_escape($this->input->post('video_url'));
                $duration_formatter       = explode(':', $this->input->post('duration'));
                $data['duration']         = sprintf('%02d', $duration_formatter[0]).':'.sprintf('%02d', $duration_formatter[1]).':'.sprintf('%02d', $duration_formatter[2]);
                $video_details            = $this->video_model->getVideoDetails($data['video_url']);
                $data['video_type']       = $video_details['provider'];
            } elseif ($lesson_provider == 'html5') {
                if ($this->input->post('html5_video_url') == "" || $this->input->post('html5_duration') == "") {
                    $this->session->set_flashdata('error_message', get_phrase('invalid_lesson_url_and_duration'));
                    redirect(site_url(strtolower($this->session->userdata('role')).'/course_form/course_edit/'.$data['course_id']), 'refresh');
                }
                $data['video_url']  = html_escape($this->input->post('html5_video_url'));
                $duration_formatter = explode(':', $this->input->post('html5_duration'));
                $data['duration']   = sprintf('%02d', $duration_formatter[0]).':'.sprintf('%02d', $duration_formatter[1]).':'.sprintf('%02d', $duration_formatter[2]);
                $data['video_type'] = 'html5';
            } else {
                $this->session->set_flashdata('error_message', get_phrase('invalid_lesson_provider'));
                redirect(site_url(strtolower($this->session->userdata('role')).'/course_form/course_edit/'.$data['course_id']), 'refresh');
            }
        } else {
            if ($_FILES['attachment']['name'] == "") {
                $this->session->set_flashdata('error_message', get_phrase('invalid_attachment'));
                redirect(site_url(strtolower($this->session->userdata('role')).'/course_form/course_edit/'.$data['course_id']), 'refresh');
            } else {
                $uploadable_file = $this->secure_uploader->attachment($_FILES['attachment'], 'uploads/lesson_files/');
                if ($uploadable_file === FALSE) {
                    $this->session->set_flashdata('error_message', get_phrase('invalid_attachment'));
                    redirect(site_url(strtolower($this->session->userdata('role')).'/course_form/course_edit/'.$data['course_id']), 'refresh');
                    return;
                }
                $data['attachment'] = $uploadable_file;
            }
        }

        $data['date_added'] = strtotime(date('D, d-M-Y'));
        $data['summary']    = $this->input->post('summary');
        $this->db->insert('lesson', $data);
        $inserted_id = $this->db->insert_id();

        if ($_FILES['thumbnail']['name'] != "") {
            $this->secure_uploader->image($_FILES['thumbnail'], 'uploads/thumbnails/lesson_thumbnails/', $inserted_id.'.jpg');
        }
    }

    public function edit_lesson($lesson_id) {
        $previous_data = $this->db->get_where('lesson', array('id' => $lesson_id))->row_array();

        $data['course_id']  = html_escape($this->input->post('course_id'));
        $data['title']      = html_escape($this->input->post('title'));
        $data['section_id'] = html_escape($this->input->post('section_id'));

        $lesson_type_array     = explode('-', $this->input->post('lesson_type'));
        $lesson_type           = $lesson_type_array[0];
        $data['attachment_type'] = $lesson_type_array[1];
        $data['lesson_type']   = $lesson_type;

        if ($lesson_type == 'video') {
            $lesson_provider = $this->input->post('lesson_provider');
            if ($lesson_provider == 'youtube' || $lesson_provider == 'vimeo') {
                if ($this->input->post('video_url') == "" || $this->input->post('duration') == "") {
                    $this->session->set_flashdata('error_message', get_phrase('invalid_lesson_url_and_duration'));
                    redirect(site_url(strtolower($this->session->userdata('role')).'/course_form/course_edit/'.$data['course_id']), 'refresh');
                }
                $data['video_url']  = html_escape($this->input->post('video_url'));
                $duration_formatter = explode(':', $this->input->post('duration'));
                $data['duration']   = sprintf('%02d', $duration_formatter[0]).':'.sprintf('%02d', $duration_formatter[1]).':'.sprintf('%02d', $duration_formatter[2]);
                $video_details      = $this->video_model->getVideoDetails($data['video_url']);
                $data['video_type'] = $video_details['provider'];
            } elseif ($lesson_provider == 'html5') {
                if ($this->input->post('html5_video_url') == "" || $this->input->post('html5_duration') == "") {
                    $this->session->set_flashdata('error_message', get_phrase('invalid_lesson_url_and_duration'));
                    redirect(site_url(strtolower($this->session->userdata('role')).'/course_form/course_edit/'.$data['course_id']), 'refresh');
                }
                $data['video_url']  = html_escape($this->input->post('html5_video_url'));
                $duration_formatter = explode(':', $this->input->post('html5_duration'));
                $data['duration']   = sprintf('%02d', $duration_formatter[0]).':'.sprintf('%02d', $duration_formatter[1]).':'.sprintf('%02d', $duration_formatter[2]);
                $data['video_type'] = 'html5';

                if ($_FILES['thumbnail']['name'] != "") {
                    $this->secure_uploader->image($_FILES['thumbnail'], 'uploads/thumbnails/lesson_thumbnails/', $lesson_id.'.jpg');
                }
            } else {
                $this->session->set_flashdata('error_message', get_phrase('invalid_lesson_provider'));
                redirect(site_url(strtolower($this->session->userdata('role')).'/course_form/course_edit/'.$data['course_id']), 'refresh');
            }
            $data['attachment'] = "";
        } else {
            if ($_FILES['attachment']['name'] != "") {
                if ($previous_data['attachment'] != "") {
                    unlink('uploads/lesson_files/'.$previous_data['attachment']);
                }
                $uploadable_file = $this->secure_uploader->attachment($_FILES['attachment'], 'uploads/lesson_files/');
                if ($uploadable_file !== FALSE) {
                    $data['attachment'] = $uploadable_file;
                    $data['video_type'] = "";
                    $data['duration']   = "";
                    $data['video_url']  = "";
                }
            }
        }

        $data['last_modified'] = strtotime(date('D, d-M-Y'));
        $data['summary']       = $this->input->post('summary');
        $this->db->where('id', $lesson_id);
        $this->db->update('lesson', $data);
    }

    // FIX #2.5 — IDOR fix: verify ownership before deleting lesson
    public function delete_lesson($lesson_id) {
        $user_id  = $this->session->userdata('user_id');
        $is_admin = ($this->session->userdata('admin_login') == 1); // FIX: session stores string '1', not boolean true

        if (!$is_admin) {
            // Check ownership: lesson → section → course → user_id
            $lesson = $this->db
                ->select('lesson.id')
                ->from('lesson')
                ->join('section', 'section.id = lesson.section_id', 'inner')
                ->join('course',  'course.id  = section.course_id',  'inner')
                ->where('lesson.id',    (int) $lesson_id)
                ->where('course.user_id', (int) $user_id)
                ->get()->row_array();

            if (empty($lesson)) {
                show_error('Forbidden: you do not own this lesson.', 403);
            }
        }

        $this->db->where('id', (int) $lesson_id);
        $this->db->delete('lesson');
    }

    public function update_frontend_settings() {
        $data['value'] = html_escape($this->input->post('banner_title'));
        $this->db->where('key', 'banner_title');
        $this->db->update('frontend_settings', $data);

        $data['value'] = html_escape($this->input->post('banner_sub_title'));
        $this->db->where('key', 'banner_sub_title');
        $this->db->update('frontend_settings', $data);

        // FIX: Apply strip_tags() to rich-text admin fields to prevent stored XSS
        $allowed_rich_tags = '<p><br><strong><em><ul><ol><li><a><h2><h3><h4><img><blockquote><pre><code><table><thead><tbody><tr><th><td>';

        $data['value'] = strip_tags($this->input->post('about_us'), $allowed_rich_tags);
        $this->db->where('key', 'about_us');
        $this->db->update('frontend_settings', $data);

        $data['value'] = strip_tags($this->input->post('terms_and_condition'), $allowed_rich_tags);
        $this->db->where('key', 'terms_and_condition');
        $this->db->update('frontend_settings', $data);

        $data['value'] = strip_tags($this->input->post('privacy_policy'), $allowed_rich_tags);
        $this->db->where('key', 'privacy_policy');
        $this->db->update('frontend_settings', $data);
    }

    public function update_frontend_banner() {
        $this->secure_uploader->image($_FILES['banner_image'], 'uploads/system/', 'home-banner.jpg');
    }

    public function update_light_logo() {
        $this->secure_uploader->image($_FILES['light_logo'], 'uploads/system/', 'logo-light.png');
    }

    public function update_dark_logo() {
        $this->secure_uploader->image($_FILES['dark_logo'], 'uploads/system/', 'logo-dark.png');
    }

    public function update_small_logo() {
        $this->secure_uploader->image($_FILES['small_logo'], 'uploads/system/', 'logo-light-sm.png');
    }

    public function update_favicon() {
        $this->secure_uploader->image($_FILES['favicon'], 'uploads/system/', 'favicon.png');
    }

    public function handleWishList($course_id) {
        $wishlists    = array();
        $user_details = $this->user_model->get_user($this->session->userdata('user_id'))->row_array();
        if ($user_details['wishlist'] == "") {
            array_push($wishlists, $course_id);
        } else {
            $wishlists = json_decode($user_details['wishlist']);
            if (in_array($course_id, $wishlists)) {
                $container = array();
                foreach ($wishlists as $key) {
                    if ($key != $course_id) {
                        array_push($container, $key);
                    }
                }
                $wishlists = $container;
            } else {
                array_push($wishlists, $course_id);
            }
        }
        $updater['wishlist'] = json_encode($wishlists);
        $this->db->where('id', $this->session->userdata('user_id'));
        $this->db->update('users', $updater);
    }

    public function is_added_to_wishlist($course_id = "") {
        if ($this->session->userdata('user_login') == 1) {
            $user_details = $this->user_model->get_user($this->session->userdata('user_id'))->row_array();
            $wishlists    = json_decode($user_details['wishlist']);
            return in_array($course_id, $wishlists);
        }
        return false;
    }

public function getWishLists() {
    if (!$this->session->userdata('user_login')) {
        return array();
    }
    $user_details = $this->user_model->get_user($this->session->userdata('user_id'))->row_array();
    if (empty($user_details)) {
        return array();
    }
    $decoded = json_decode($user_details['wishlist']);
    return is_array($decoded) ? $decoded : array();
}

public function get_latest_10_course()
    {
        $this->db->select([
            'course.*',
            'category.name AS category_name',
            "CONCAT(users.first_name, ' ', users.last_name) AS instructor_name",
        ]);
        $this->db->from('course');
        $this->db->join('category', 'category.id = course.category_id', 'left');
        $this->db->join('users',    'users.id = course.user_id',       'left');
        $this->db->where('course.status', 'active');
        $this->db->order_by('course.id', 'DESC');
        $this->db->limit(10);

        return $this->db->get()->result_array();
    }
    public function enrol_student($user_id) {
        $purchased_courses = $this->session->userdata('cart_items');
        foreach ($purchased_courses as $purchased_course) {
            $data['user_id']    = $user_id;
            $data['course_id']  = $purchased_course;
            $data['date_added'] = strtotime(date('D, d-M-Y'));
            $this->db->insert('enrol', $data);
        }
    }

    public function enrol_a_student_manually() {
        // FIX: Cast to int — prevents non-numeric values being inserted into enrol table
        $data['course_id'] = (int) $this->input->post('course_id');
        $data['user_id']   = (int) $this->input->post('user_id');
        if ($data['course_id'] <= 0 || $data['user_id'] <= 0) {
            $this->session->set_flashdata('error_message', get_phrase('invalid_request'));
            return;
        }
        if ($this->db->get_where('enrol', $data)->num_rows() > 0) {
            $this->session->set_flashdata('error_message', get_phrase('student_has_already_been_enrolled_to_this_course'));
        } else {
            $data['date_added'] = strtotime(date('D, d-M-Y'));
            $this->db->insert('enrol', $data);
            $this->session->set_flashdata('flash_message', get_phrase('student_has_been_enrolled_to_that_course'));
        }
    }

    public function enrol_to_free_course($course_id = "", $user_id = "") {
        $course_details = $this->get_course_by_id($course_id)->row_array();
        if ($course_details['is_free_course'] == 1) {
            $data['course_id'] = $course_id;
            $data['user_id']   = $user_id;
            if ($this->db->get_where('enrol', $data)->num_rows() > 0) {
                $this->session->set_flashdata('error_message', get_phrase('student_has_already_been_enrolled_to_this_course'));
            } else {
                $data['date_added'] = strtotime(date('D, d-M-Y'));
                $this->db->insert('enrol', $data);
                $this->session->set_flashdata('flash_message', get_phrase('successfully_enrolled'));
            }
        } else {
            $this->session->set_flashdata('error_message', get_phrase('this_course_is_not_free_at_all'));
            redirect(site_url('home/course/'.slugify($course_details['title']).'/'.$course_id), 'refresh');
        }
    }

    public function course_purchase($user_id, $method, $amount_paid) {
        $purchased_courses = $this->session->userdata('cart_items');
        foreach ($purchased_courses as $purchased_course) {
            $data['user_id']      = $user_id;
            $data['payment_type'] = $method;
            $data['course_id']    = $purchased_course;
            $course_details       = $this->get_course_by_id($purchased_course)->row_array();
            if ($course_details['discount_flag'] == 1) {
                $data['amount'] = $course_details['discounted_price'];
            } else {
                $data['amount'] = $course_details['price'];
            }
            if (get_user_role('role_id', $course_details['user_id']) == 1) {
                $data['admin_revenue']             = $data['amount'];
                $data['instructor_revenue']        = 0;
                $data['instructor_payment_status'] = 1;
            } else {
                if (get_settings('allow_instructor') == 1) {
                    $instructor_revenue_percentage     = get_settings('instructor_revenue');
                    $data['instructor_revenue']        = ceil(($data['amount'] * $instructor_revenue_percentage) / 100);
                    $data['admin_revenue']             = $data['amount'] - $data['instructor_revenue'];
                } else {
                    $data['instructor_revenue']        = 0;
                    $data['admin_revenue']             = $data['amount'];
                }
                $data['instructor_payment_status'] = 0;
            }
            $data['date_added'] = strtotime(date('D, d-M-Y'));
            $this->db->insert('payment', $data);
        }
    }

    public function get_default_lesson($section_id) {
        $this->db->order_by('order', "asc");
        $this->db->limit(1);
        $this->db->where('section_id', $section_id);
        return $this->db->get('lesson');
    }

    public function get_courses_by_wishlists() {
        $wishlists = $this->getWishLists();
        if (sizeof($wishlists) > 0) {
            $this->db->where_in('id', $wishlists);
            return $this->db->get('course')->result_array();
        } else {
            return array();
        }
    }

    public function get_courses_of_wishlists_by_search_string($search_string) {
        $wishlists = $this->getWishLists();
        if (sizeof($wishlists) > 0) {
            $this->db->where_in('id', $wishlists);
            $this->db->like('title', $search_string);
            return $this->db->get('course')->result_array();
        } else {
            return array();
        }
    }

    public function get_total_duration_of_lesson_by_course_id($course_id) {
        $total_duration = 0;
        $lessons        = $this->crud_model->get_lessons('course', $course_id)->result_array();
        foreach ($lessons as $lesson) {
            if ($lesson['lesson_type'] != "other") {
                $time_array      = explode(':', $lesson['duration']);
                $total_duration += ($time_array[0] * 3600) + ($time_array[1] * 60) + $time_array[2];
            }
        }
        return gmdate("H:i:s", $total_duration).' '.get_phrase('hours');
    }

    public function get_total_duration_of_lesson_by_section_id($section_id) {
        $total_duration = 0;
        $lessons        = $this->crud_model->get_lessons('section', $section_id)->result_array();
        foreach ($lessons as $lesson) {
            if ($lesson['lesson_type'] != 'other') {
                $time_array      = explode(':', $lesson['duration']);
                $total_duration += ($time_array[0] * 3600) + ($time_array[1] * 60) + $time_array[2];
            }
        }
        return gmdate("H:i:s", $total_duration).' '.get_phrase('hours');
    }

    public function rate($data) {
        if ($this->db->get_where('rating', array('user_id' => $data['user_id'], 'ratable_id' => $data['ratable_id'], 'ratable_type' => $data['ratable_type']))->num_rows() == 0) {
            $this->db->insert('rating', $data);
        } else {
            $checker = array('user_id' => $data['user_id'], 'ratable_id' => $data['ratable_id'], 'ratable_type' => $data['ratable_type']);
            $this->db->where($checker);
            $this->db->update('rating', $data);
        }
    }

    public function get_user_specific_rating($ratable_type = "", $ratable_id = "") {
        return $this->db->get_where('rating', array('ratable_type' => $ratable_type, 'user_id' => $this->session->userdata('user_id'), 'ratable_id' => $ratable_id))->row_array();
    }

    public function get_ratings($ratable_type = "", $ratable_id = "", $is_sum = false) {
        // Show all approved reviews; if 'approved' column doesn't exist yet, show all reviews
        $has_approved_col = $this->db->field_exists('approved', 'rating');
        if ($is_sum) {
            $this->db->select_sum('rating');
            if ($has_approved_col) { $this->db->where('approved', 1); }
            return $this->db->get_where('rating', array('ratable_type' => $ratable_type, 'ratable_id' => $ratable_id));
        } else {
            if ($has_approved_col) { $this->db->where('approved', 1); }
            return $this->db->get_where('rating', array('ratable_type' => $ratable_type, 'ratable_id' => $ratable_id));
        }
    }

    // [NEW] Get ALL reviews including pending — for admin moderation panel only
    public function get_all_ratings_for_moderation() {
        $this->db->select('rating.*, users.first_name, users.last_name, users.email, course.title as course_title');
        $this->db->join('users', 'users.id = rating.user_id', 'left');
        $this->db->join('course', 'course.id = rating.ratable_id AND rating.ratable_type = "course"', 'left');
        $this->db->order_by('rating.date_added', 'DESC');
        return $this->db->get('rating')->result_array();
    }

    // [NEW] Approve or reject a review
    public function set_review_approval($rating_id, $approved) {
        $this->db->where('id', (int) $rating_id);
        $this->db->update('rating', array('approved' => $approved ? 1 : 0));
    }

    public function get_instructor_wise_course_ratings($instructor_id = "", $ratable_type = "", $is_sum = false) {
        $course_ids = $this->get_instructor_wise_courses($instructor_id, 'simple_array');
        if ($is_sum) {
            $this->db->where('ratable_type', $ratable_type);
            $this->db->where_in('ratable_id', $course_ids);
            $this->db->select_sum('rating');
            return $this->db->get('rating');
        } else {
            $this->db->where('ratable_type', $ratable_type);
            $this->db->where_in('ratable_id', $course_ids);
            return $this->db->get('rating');
        }
    }
    public function get_courses_with_ratings($limit = 0, $offset = 0)
    {
        $rating_subquery = '(
            SELECT COALESCE(AVG(rating), 0)
            FROM   rating
            WHERE  ratable_type = \'course\'
            AND    ratable_id   = course.id
        ) AS avg_rating, (
            SELECT COUNT(*)
            FROM   rating
            WHERE  ratable_type = \'course\'
            AND    ratable_id   = course.id
        ) AS rating_count';

        $this->db->select([
            'course.*',
            'category.name AS category_name',
            "CONCAT(users.first_name, ' ', users.last_name) AS instructor_name",
        ]);
        $this->db->select($rating_subquery, FALSE); // FALSE = do not escape subquery
        $this->db->from('course');
        $this->db->join('category', 'category.id = course.category_id', 'left');
        $this->db->join('users',    'users.id = course.user_id',       'left');
        $this->db->where('course.status', 'active');
        $this->db->order_by('avg_rating', 'DESC');

        if ($limit > 0) {
            $this->db->limit($limit, $offset);
        }

        return $this->db->get()->result_array();
    }

    public function get_percentage_of_specific_rating($rating = "", $ratable_type = "", $ratable_id = "") {
        $number_of_user_rated                   = $this->db->get_where('rating', array('ratable_type' => $ratable_type, 'ratable_id' => $ratable_id))->num_rows();
        $number_of_user_rated_the_specific_rating = $this->db->get_where('rating', array('ratable_type' => $ratable_type, 'ratable_id' => $ratable_id, 'rating' => $rating))->num_rows();
        if ($number_of_user_rated_the_specific_rating > 0) {
            $percentage = ($number_of_user_rated_the_specific_rating / $number_of_user_rated) * 100;
        } else {
            $percentage = 0;
        }
        return floor($percentage);
    }

    function send_new_private_message() {
        // [FIX] Escape message on save — send_reply_message() already did this
        // but send_new_private_message() did not, allowing stored XSS.
        $message   = html_escape($this->input->post('message'));
        $timestamp = strtotime(date("Y-m-d H:i:s"));
        $receiver  = (int) $this->input->post('receiver');
        $sender    = $this->session->userdata('user_id');

        $num1 = $this->db->get_where('message_thread', array('sender' => $sender, 'receiver' => $receiver))->num_rows();
        $num2 = $this->db->get_where('message_thread', array('sender' => $receiver, 'receiver' => $sender))->num_rows();
        if ($num1 == 0 && $num2 == 0) {
            $message_thread_code                        = substr(md5(rand(100000000, 20000000000)), 0, 15);
            $data_message_thread['message_thread_code'] = $message_thread_code;
            $data_message_thread['sender']              = $sender;
            $data_message_thread['receiver']            = $receiver;
            $this->db->insert('message_thread', $data_message_thread);
        }
        if ($num1 > 0)
            $message_thread_code = $this->db->get_where('message_thread', array('sender' => $sender, 'receiver' => $receiver))->row()->message_thread_code;
        if ($num2 > 0)
            $message_thread_code = $this->db->get_where('message_thread', array('sender' => $receiver, 'receiver' => $sender))->row()->message_thread_code;

        $data_message['message_thread_code'] = $message_thread_code;
        $data_message['message']             = $message;
        $data_message['sender']              = $sender;
        $data_message['timestamp']           = $timestamp;
        $this->db->insert('message', $data_message);

        // [NEW] Send email notification to recipient
        $this->_notify_message_recipient($receiver, $sender, $message);

        return $message_thread_code;
    }

    function send_reply_message($message_thread_code) {
        $message   = html_escape($this->input->post('message'));
        $timestamp = strtotime(date("Y-m-d H:i:s"));
        $sender    = $this->session->userdata('user_id');

        $data_message['message_thread_code'] = $message_thread_code;
        $data_message['message']             = $message;
        $data_message['sender']              = $sender;
        $data_message['timestamp']           = $timestamp;
        $this->db->insert('message', $data_message);

        // [NEW] Notify the other person in this thread
        $thread = $this->db->get_where('message_thread',
            array('message_thread_code' => $message_thread_code))->row_array();
        if (!empty($thread)) {
            $recipient_id = ($thread['sender'] == $sender) ? $thread['receiver'] : $thread['sender'];
            $this->_notify_message_recipient($recipient_id, $sender, $message);
        }
    }

    // ── Private: send message notification email ──────────────────────────────
    private function _notify_message_recipient($recipient_id, $sender_id, $message_preview)
    {
        $recipient = $this->user_model->get_all_user($recipient_id)->row_array();
        $sender    = $this->user_model->get_all_user($sender_id)->row_array();
        if (empty($recipient['email']) || empty($sender)) return;

        $from_name = trim($sender['first_name'] . ' ' . $sender['last_name']);
        $to_name   = trim($recipient['first_name'] . ' ' . $recipient['last_name']);

        $this->email_model->new_message_notification(
            $recipient['email'],
            $to_name,
            $from_name,
            $message_preview
        );
    }

    function mark_thread_messages_read($message_thread_code) {
        $current_user = $this->session->userdata('user_id');
        $this->db->where('sender !=', $current_user);
        $this->db->where('message_thread_code', $message_thread_code);
        $this->db->update('message', array('read_status' => 1));
    }

    function count_unread_message_of_thread($message_thread_code) {
        $unread_message_counter = 0;
        $current_user           = $this->session->userdata('user_id');
        $messages               = $this->db->get_where('message', array('message_thread_code' => $message_thread_code))->result_array();
        foreach ($messages as $row) {
            if ($row['sender'] != $current_user && $row['read_status'] == '0')
                $unread_message_counter++;
        }
        return $unread_message_counter;
    }

    public function get_last_message_by_message_thread_code($message_thread_code) {
        $this->db->order_by('message_id', 'desc');
        $this->db->limit(1);
        $this->db->where(array('message_thread_code' => $message_thread_code));
        return $this->db->get('message');
    }

    function curl_request($code = '') {
        $product_code   = $code;
        $personal_token = "FkA9UyDiQT0YiKwYLK3ghyFNRVV9SeUn";
        $verify_url     = 'https://api.envato.com/v1/market/private/user/verify-purchase:'.$product_code.'.json';
        $header         = array('Content-length: 0', 'Content-type: application/json; charset=utf-8', 'Authorization: bearer '.$personal_token);
        $ch_verify      = curl_init($verify_url.'?code='.$product_code);
        curl_setopt($ch_verify, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch_verify, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch_verify, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch_verify, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch_verify, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows; U; Windows NT 5.1; en-US; rv:1.8.1.13) Gecko/20080311 Firefox/2.0.0.13');
        $cinit_verify_data = curl_exec($ch_verify);
        curl_close($ch_verify);
        $response = json_decode($cinit_verify_data, true);
        return (count($response['verify-purchase']) > 0);
    }

    function get_currencies() {
        return $this->db->get('currency')->result_array();
    }

    function get_paypal_supported_currencies() {
        $this->db->where('paypal_supported', 1);
        return $this->db->get('currency')->result_array();
    }

    function get_stripe_supported_currencies() {
        $this->db->where('stripe_supported', 1);
        return $this->db->get('currency')->result_array();
    }

   public function filter_course(
        $selected_category_id = "",
        $selected_price       = "",
        $selected_level       = "",
        $selected_language    = "",
        $selected_rating      = ""
    ) {
        // Build the average-rating subquery for the SELECT and HAVING
        $avg_rating_subquery = '(
            SELECT COALESCE(AVG(r.rating), 0)
            FROM   rating r
            WHERE  r.ratable_type = \'course\'
            AND    r.ratable_id   = course.id
        )';

        $this->db->select([
            'course.*',
            'category.name AS category_name',
            "CONCAT(users.first_name, ' ', users.last_name) AS instructor_name",
        ]);

        // Include the computed average so the view can display it without extra queries
        $this->db->select($avg_rating_subquery . ' AS avg_rating', FALSE);

        $this->db->from('course');
        $this->db->join('category', 'category.id = course.category_id', 'left');
        $this->db->join('users',    'users.id = course.user_id',       'left');

        // ── Filters ───────────────────────────────────────────────────────────
        if ($selected_category_id !== 'all' && !empty($selected_category_id)) {
            $this->db->where('course.sub_category_id', (int) $selected_category_id);
        }

        if ($selected_price === 'paid') {
            $this->db->where('course.is_free_course', NULL);
        } elseif ($selected_price === 'free') {
            $this->db->where('course.is_free_course', 1);
        }

        if ($selected_level !== 'all' && !empty($selected_level)) {
            $this->db->where('course.level', $selected_level);
        }

        if ($selected_language !== 'all' && !empty($selected_language)) {
            $this->db->where('course.language', $selected_language);
        }

        $this->db->where('course.status', 'active');

        // ── Rating filter via HAVING (raw string avoids CI quoting the int) ──
        if ($selected_rating !== 'all' && is_numeric($selected_rating)) {
            $rating_int = (int) $selected_rating;
            $this->db->having('CEIL(' . $avg_rating_subquery . ') = ' . $rating_int, NULL, FALSE);
        }

        $this->db->order_by('course.id', 'DESC');

        return $this->db->get()->result_array();
    }
    public function get_courses($category_id = "", $sub_category_id = "", $instructor_id = 0) {
        if ($category_id > 0 && $sub_category_id > 0 && $instructor_id > 0) {
            return $this->db->get_where('course', array('category_id' => $category_id, 'sub_category_id' => $sub_category_id, 'user_id' => $instructor_id));
        } elseif ($category_id > 0 && $sub_category_id > 0 && $instructor_id == 0) {
            return $this->db->get_where('course', array('category_id' => $category_id, 'sub_category_id' => $sub_category_id));
        } else {
            return $this->db->get('course');
        }
    }

    public function filter_course_for_backend($category_id, $instructor_id, $price, $status) {
        if ($category_id != "all") {
            $this->db->where('sub_category_id', $category_id);
        }
        if ($price != "all") {
            if ($price == "paid") {
                $this->db->where('is_free_course', null);
            } elseif ($price == "free") {
                $this->db->where('is_free_course', 1);
            }
        }
        if ($instructor_id != "all") {
            $this->db->where('user_id', $instructor_id);
        }
        if ($status != "all") {
            $this->db->where('status', $status);
        }
        return $this->db->get('course')->result_array();
    }

    public function sort_section($section_json) {
        $sections = json_decode($section_json);
        foreach ($sections as $key => $value) {
            $this->db->where('id', $value);
            $this->db->update('section', array('order' => $key + 1));
        }
    }

    public function sort_lesson($lesson_json) {
        $lessons = json_decode($lesson_json);
        foreach ($lessons as $key => $value) {
            $this->db->where('id', $value);
            $this->db->update('lesson', array('order' => $key + 1));
        }
    }

    public function sort_question($question_json) {
        $questions = json_decode($question_json);
        foreach ($questions as $key => $value) {
            $this->db->where('id', $value);
            $this->db->update('question', array('order' => $key + 1));
        }
    }

    public function get_free_and_paid_courses($price_status = "", $instructor_id = "") {
        $this->db->where('status', 'active');
        if ($price_status == 'free') {
            $this->db->where('is_free_course', 1);
        } else {
            $this->db->where('is_free_course', null);
        }
        if ($instructor_id > 0) {
            $this->db->where('user_id', $instructor_id);
        }
        return $this->db->get('course');
    }

    public function add_quiz($course_id = "") {
        $data['course_id']    = $course_id;
        $data['title']        = html_escape($this->input->post('title'));
        $data['section_id']   = html_escape($this->input->post('section_id'));
        $data['lesson_type']  = 'quiz';
        $data['duration']     = '00:00:00';
        $data['date_added']   = strtotime(date('D, d-M-Y'));
        $data['summary']      = html_escape($this->input->post('summary'));
        $this->db->insert('lesson', $data);
    }

    public function edit_quiz($lesson_id = "") {
        $data['title']         = html_escape($this->input->post('title'));
        $data['section_id']    = html_escape($this->input->post('section_id'));
        $data['last_modified'] = strtotime(date('D, d-M-Y'));
        $data['summary']       = html_escape($this->input->post('summary'));
        $this->db->where('id', $lesson_id);
        $this->db->update('lesson', $data);
    }

    public function get_quiz_questions($quiz_id) {
        $this->db->order_by("order", "asc");
        $this->db->where('quiz_id', $quiz_id);
        return $this->db->get('question');
    }

    public function get_quiz_question_by_id($question_id) {
        $this->db->order_by("order", "asc");
        $this->db->where('id', $question_id);
        return $this->db->get('question');
    }

    public function add_quiz_questions($quiz_id) {
        $question_type = $this->input->post('question_type');
        if ($question_type == 'mcq') {
            return $this->add_multiple_choice_question($quiz_id);
        }
    }

    public function update_quiz_questions($question_id) {
        $question_type = $this->input->post('question_type');
        if ($question_type == 'mcq') {
            return $this->update_multiple_choice_question($question_id);
        }
    }

    function add_multiple_choice_question($quiz_id) {
        if (sizeof($this->input->post('options')) != $this->input->post('number_of_options')) return false;
        foreach ($this->input->post('options') as $option) {
            if ($option == "") return false;
        }
        $correct_answers = (sizeof($this->input->post('correct_answers')) == 0) ? [""] : $this->input->post('correct_answers');
        $data['quiz_id']           = $quiz_id;
        $data['title']             = html_escape($this->input->post('title'));
        $data['number_of_options'] = html_escape($this->input->post('number_of_options'));
        $data['type']              = 'multiple_choice';
        $data['options']           = json_encode($this->input->post('options'));
        $data['correct_answers']   = json_encode($correct_answers);
        $this->db->insert('question', $data);
        return true;
    }

    function update_multiple_choice_question($question_id) {
        if (sizeof($this->input->post('options')) != $this->input->post('number_of_options')) return false;
        foreach ($this->input->post('options') as $option) {
            if ($option == "") return false;
        }
        $correct_answers = (sizeof($this->input->post('correct_answers')) == 0) ? [""] : $this->input->post('correct_answers');
        $data['title']             = html_escape($this->input->post('title'));
        $data['number_of_options'] = html_escape($this->input->post('number_of_options'));
        $data['type']              = 'multiple_choice';
        $data['options']           = json_encode($this->input->post('options'));
        $data['correct_answers']   = json_encode($correct_answers);
        $this->db->where('id', $question_id);
        $this->db->update('question', $data);
        return true;
    }

    function delete_quiz_question($question_id) {
        $this->db->where('id', $question_id);
        $this->db->delete('question');
        return true;
    }

    function get_application_details() {
        $purchase_code    = get_settings('purchase_code');
        $returnable_array = array(
            'purchase_code_status' => get_phrase('not_found'),
            'support_expiry_date'  => get_phrase('not_found'),
            'customer_name'        => get_phrase('not_found')
        );

        $personal_token = "gC0J1ZpY53kRpynNe4g2rWT5s4MW56Zg";
        $verify_url     = 'https://api.envato.com/v1/market/private/user/verify-purchase:'.$purchase_code.'.json';
        $header         = array('Content-length: 0', 'Content-type: application/json; charset=utf-8', 'Authorization: bearer '.$personal_token);
        $ch_verify      = curl_init($verify_url.'?code='.$purchase_code);
        curl_setopt($ch_verify, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch_verify, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch_verify, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch_verify, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch_verify, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows; U; Windows NT 5.1; en-US; rv:1.8.1.13) Gecko/20080311 Firefox/2.0.0.13');
        $cinit_verify_data = curl_exec($ch_verify);
        curl_close($ch_verify);
        $response = json_decode($cinit_verify_data, true);

        if (count($response['verify-purchase']) > 0) {
            $purchase_time            = $response['verify-purchase']['created_at'];
            $customer                 = $response['verify-purchase']['buyer'];
            $support_until            = $response['verify-purchase']['supported_until'];
            $support_expiry_timestamp = strtotime($support_until);
            $support_expiry_date      = date("d M, Y", $support_expiry_timestamp);
            $support_status           = (strtotime(date("d M, Y")) > $support_expiry_timestamp) ? get_phrase('expired') : get_phrase('valid');
            $returnable_array         = array(
                'purchase_code_status' => $support_status,
                'support_expiry_date'  => $support_expiry_date,
                'customer_name'        => $customer
            );
        } else {
            $returnable_array = array(
                'purchase_code_status' => 'invalid',
                'support_expiry_date'  => 'invalid',
                'customer_name'        => 'invalid'
            );
        }
        return $returnable_array;
    }
}