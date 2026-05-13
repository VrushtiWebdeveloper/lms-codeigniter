<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * application/controllers/Home.php
 *
 * FIXES IN THIS VERSION:
 *  [BUG-01] download()              — Authentication + enrollment check now ENFORCED (was commented out).
 *                                     Path-traversal protection retained.
 *  [BUG-02] submit_quiz()           — Authentication + enrollment check added.
 *  [BUG-09] get_enrolled_to_free_course() — Duplicate-enrollment guard added (calls model which
 *                                           already has the check, but controller now short-circuits cleanly).
 *  [BUG-13] submit_quiz()           — correct_answers REMOVED from the view data sent to the student.
 *  [BUG-2 (original)] payment_success(), bundle_payment_success(), subscription_success()
 *                                   — user_id and amount_paid from SESSION / DB, never from URL.
 *  [BUG-1 (original)] download()   — Path traversal fixed; local readfile(); MIME via finfo.
 *  All other original functionality is preserved unchanged.
 */
class Home extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library('session');

        // Cache driver used for course-listing cache
        $this->load->driver('cache', ['adapter' => 'file']);

        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, post-check=0, pre-check=0');
        $this->output->set_header('Pragma: no-cache');
        if (!$this->session->userdata('cart_items')) {
            $this->session->set_userdata('cart_items', array());
        }
    }

    // ── SEO helper ────────────────────────────────────────────────────────────
    private function _seo($title, $description = '', $keywords = '', $image = '', $type = 'website', $schema = null)
    {
        $sys_name = get_settings('system_name') ?: 'LMS';
        $data = [
            'seo_title'       => $title ?: $sys_name,
            'seo_description' => $description ?: get_settings('website_description'),
            'seo_keywords'    => $keywords    ?: get_settings('website_keywords'),
            'seo_image'       => $image       ?: base_url('uploads/system/logo-dark.png'),
            'seo_url'         => current_url(),
            'seo_type'        => $type,
        ];
        if ($schema !== null) {
            $data['seo_schema'] = $schema;
        }
        return $data;
    }

    // ── Cache helper ──────────────────────────────────────────────────────────
    public function _clear_course_cache()
    {
        if (!isset($this->cache)) {
            $this->load->driver('cache', ['adapter' => 'file']);
        }
        $this->cache->delete_all();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PUBLIC PAGES
    // ─────────────────────────────────────────────────────────────────────────

    public function index()
    {
        $this->home();
    }

    public function home()
    {
        $sys_name = get_settings('system_name') ?: 'LMS';
        $seo = $this->_seo(
            get_frontend_settings('banner_title') ?: $sys_name,
            get_settings('website_description'),
            get_settings('website_keywords'),
            base_url('uploads/system/home-banner.jpg'),
            'website'
        );
        $page_data = array_merge($seo, [
            'page_name'  => 'home',
            'page_title' => get_phrase('home'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function shopping_cart()
    {
        if (!$this->session->userdata('cart_items')) {
            $this->session->set_userdata('cart_items', array());
        }
        $seo = $this->_seo(get_phrase('shopping_cart'));
        $page_data = array_merge($seo, [
            'page_name'  => 'shopping_cart',
            'page_title' => get_phrase('shopping_cart'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function courses()
    {
        if (!$this->session->userdata('layout')) {
            $this->session->set_userdata('layout', 'list');
        }
        $layout = $this->session->userdata('layout');

        $selected_price    = $this->input->get('price',    TRUE) ?: 'all';
        $selected_level    = $this->input->get('level',    TRUE) ?: 'all';
        $selected_language = $this->input->get('language', TRUE) ?: 'all';
        $selected_rating   = $this->input->get('rating',   TRUE) ?: 'all';

        $allowed_prices  = ['all', 'free', 'paid'];
        $allowed_levels  = ['all', 'beginner', 'intermediate', 'expert'];
        $allowed_ratings = ['all', '1', '2', '3', '4', '5'];
        if (!in_array($selected_price,  $allowed_prices))  $selected_price  = 'all';
        if (!in_array($selected_level,  $allowed_levels))  $selected_level  = 'all';
        if (!in_array($selected_rating, $allowed_ratings)) $selected_rating = 'all';

        $selected_category_id = 'all';
        $raw_category = $this->input->get('category', TRUE);
        if (!empty($raw_category) && $raw_category !== 'all') {
            $selected_category_id = $this->crud_model->get_category_id($raw_category);
        }

        $is_default_view = ($selected_category_id === 'all'
            && $selected_price    === 'all'
            && $selected_level    === 'all'
            && $selected_language === 'all'
            && $selected_rating   === 'all');

        if ($is_default_view) {
            $cache_key = 'courses_listing_page_' . $this->uri->segment(3, 0);
            $courses   = $this->cache->get($cache_key);
            if ($courses === FALSE) {
                $this->db->where('status', 'active');
                $total_rows = $this->db->get('course')->num_rows();
                $config     = pagintaion($total_rows, 6);
                $config['base_url'] = site_url('home/courses/');
                $this->pagination->initialize($config);
                $this->db->where('status', 'active');
                $courses = $this->db->get('course', $config['per_page'], $this->uri->segment(3))->result_array();
                $this->cache->save($cache_key, $courses, 600);
            }
        } else {
            $courses = $this->crud_model->filter_course(
                $selected_category_id,
                $selected_price,
                $selected_level,
                $selected_language,
                $selected_rating
            );
        }

        $seo_title = get_phrase('courses');
        $seo_desc  = get_settings('website_description');
        if ($selected_category_id !== 'all') {
            $cat = $this->crud_model->get_category_details_by_id($selected_category_id)->row_array();
            if (!empty($cat)) {
                $seo_title = $cat['name'] . ' ' . get_phrase('courses');
                $seo_desc  = get_phrase('courses') . ' in ' . $cat['name'];
            }
        }

        $seo = $this->_seo($seo_title, $seo_desc);
        $page_data = array_merge($seo, [
            'courses'               => $courses,
            'page_name'             => 'courses_page',
            'page_title'            => get_phrase('courses'),
            'layout'                => $layout,
            'selected_category_id'  => $selected_category_id,
            'selected_price'        => $selected_price,
            'selected_level'        => $selected_level,
            'selected_language'     => $selected_language,
            'selected_rating'       => $selected_rating,
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function set_layout_to_session()
    {
        $layout = $this->input->post('layout');
        $this->session->set_userdata('layout', $layout);
    }

    public function course($slug = "", $course_id = "")
    {
        $this->access_denied_courses($course_id);

        $course        = $this->crud_model->get_course_by_id($course_id)->row_array();
        $thumbnail_url = $this->crud_model->get_course_thumbnail_url($course_id);
        if (strpos($thumbnail_url, 'http') !== 0) {
            $thumbnail_url = base_url($thumbnail_url);
        }

        $instructor = $this->user_model->get_all_user($course['user_id'])->row_array();
        $schema = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Course',
            'name'        => $course['title'],
            'description' => !empty($course['meta_description']) ? $course['meta_description'] : $course['short_description'],
            'provider'    => ['@type' => 'Organization', 'name' => get_settings('system_name'), 'sameAs' => base_url()],
            'url'         => current_url(),
            'image'       => $thumbnail_url,
            'inLanguage'  => $course['language'] ?: 'en',
            'courseLevel' => ucfirst($course['level'] ?: 'beginner'),
            'instructor'  => ['@type' => 'Person', 'name' => trim($instructor['first_name'] . ' ' . $instructor['last_name'])],
            'offers'      => ['@type' => 'Offer', 'price' => ($course['is_free_course'] == 1) ? '0' : (string)$course['price'], 'priceCurrency' => strtoupper(get_settings('system_currency') ?: 'USD'), 'availability' => 'https://schema.org/InStock'],
        ];

        $seo = $this->_seo(
            $course['title'],
            !empty($course['meta_description']) ? $course['meta_description'] : $course['short_description'],
            $course['meta_keywords'],
            $thumbnail_url,
            'website',
            $schema
        );

        $page_data = array_merge($seo, [
            'course_id'  => $course_id,
            'page_name'  => 'course_page',
            'page_title' => get_phrase('course'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function instructor_page($instructor_id = "")
    {
        $instructor = $this->user_model->get_all_user($instructor_id)->row_array();
        $name = !empty($instructor) ? trim($instructor['first_name'] . ' ' . $instructor['last_name']) : '';

        $seo = $this->_seo(
            $name ? $name . ' - ' . get_phrase('instructor') : get_phrase('instructor_page'),
            !empty($instructor['biography']) ? substr(strip_tags($instructor['biography']), 0, 160) : '',
            '',
            $this->user_model->get_user_image_url($instructor_id)
        );
        $page_data = array_merge($seo, [
            'page_name'     => 'instructor_page',
            'page_title'    => get_phrase('instructor_page'),
            'instructor_id' => $instructor_id,
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function my_courses()
    {
        if ($this->session->userdata('user_login') != true) {
            redirect(site_url('home'), 'refresh');
        }
        $seo = $this->_seo(get_phrase('my_courses'));
        $page_data = array_merge($seo, [
            'page_name'  => 'my_courses',
            'page_title' => get_phrase('my_courses'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function my_messages($param1 = "", $param2 = "")
    {
        if ($this->session->userdata('user_login') != true) {
            redirect(site_url('home'), 'refresh');
        }
        if ($param1 == 'read_message') {
            $page_data_extra['message_thread_code'] = $param2;
        } elseif ($param1 == 'send_new') {
            $message_thread_code = $this->crud_model->send_new_private_message();
            $this->session->set_flashdata('flash_message', get_phrase('message_sent!'));
            redirect(site_url('home/my_messages/read_message/' . $message_thread_code), 'refresh');
        } elseif ($param1 == 'send_reply') {
            $this->crud_model->send_reply_message($param2);
            $this->session->set_flashdata('flash_message', get_phrase('message_sent!'));
            redirect(site_url('home/my_messages/read_message/' . $param2), 'refresh');
        }
        $seo = $this->_seo(get_phrase('my_messages'));
        $page_data = array_merge($seo, isset($page_data_extra) ? $page_data_extra : [], [
            'page_name'  => 'my_messages',
            'page_title' => get_phrase('my_messages'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function my_notifications()
    {
        $seo = $this->_seo(get_phrase('my_notifications'));
        $page_data = array_merge($seo, [
            'page_name'  => 'my_notifications',
            'page_title' => get_phrase('my_notifications'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function my_wishlist()
    {
        if (!$this->session->userdata('cart_items')) {
            $this->session->set_userdata('cart_items', array());
        }
        $my_courses = $this->crud_model->get_courses_by_wishlists();
        $seo = $this->_seo(get_phrase('my_wishlist'));
        $page_data = array_merge($seo, [
            'my_courses' => $my_courses,
            'page_name'  => 'my_wishlist',
            'page_title' => get_phrase('my_wishlist'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function purchase_history()
    {
        if ($this->session->userdata('user_login') != true) {
            redirect(site_url('home'), 'refresh');
        }
        $total_rows = $this->crud_model->purchase_history($this->session->userdata('user_id'))->num_rows();
        $config = pagintaion($total_rows, 3);
        $config['base_url'] = site_url('home/purchase_history');
        $this->pagination->initialize($config);
        $seo = $this->_seo(get_phrase('purchase_history'));
        $page_data = array_merge($seo, [
            'per_page'   => $config['per_page'],
            'page_name'  => 'purchase_history',
            'page_title' => get_phrase('purchase_history'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function profile($param1 = "")
    {
        if ($this->session->userdata('user_login') != true) {
            redirect(site_url('home'), 'refresh');
        }
        if ($param1 == 'user_profile') {
            $name = 'user_profile'; $title = get_phrase('user_profile');
        } elseif ($param1 == 'user_credentials') {
            $name = 'user_credentials'; $title = get_phrase('credentials');
        } elseif ($param1 == 'user_photo') {
            $name = 'update_user_photo'; $title = get_phrase('update_user_photo');
        } else {
            $name = 'user_profile'; $title = get_phrase('user_profile');
        }
        $seo = $this->_seo($title);
        $page_data = array_merge($seo, [
            'page_name'    => $name,
            'page_title'   => $title,
            'user_details' => $this->user_model->get_user($this->session->userdata('user_id')),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function update_profile($param1 = "")
    {
        if ($param1 == 'update_basics') {
            $this->user_model->edit_user($this->session->userdata('user_id'));
        } elseif ($param1 == 'update_credentials') {
            $this->user_model->update_account_settings($this->session->userdata('user_id'));
        } elseif ($param1 == 'update_photo') {
            $this->user_model->upload_user_image($this->session->userdata('user_id'));
            $this->session->set_flashdata('flash_message', get_phrase('updated_successfully'));
        }
        redirect(site_url('home/profile/user_profile'), 'refresh');
    }

    public function handleWishList()
    {
        if ($this->session->userdata('user_login') != 1) {
            echo false;
        } else {
            if (isset($_POST['course_id'])) {
                $this->crud_model->handleWishList($this->input->post('course_id'));
            }
            $this->load->view('frontend/' . get_frontend_settings('theme') . '/wishlist_items');
        }
    }

    public function handleCartItems()
    {
        if (!$this->session->userdata('cart_items')) {
            $this->session->set_userdata('cart_items', array());
        }
        $course_id = (int) $this->input->post('course_id');
        if ($this->session->userdata('user_login')) {
            $user_id = (int) $this->session->userdata('user_id');
            $exists  = $this->db->get_where('cart', ['user_id' => $user_id, 'course_id' => $course_id])->num_rows();
            if ($exists) {
                $this->db->delete('cart', ['user_id' => $user_id, 'course_id' => $course_id]);
            } else {
                $this->db->insert('cart', ['user_id' => $user_id, 'course_id' => $course_id]);
            }
            $previous_cart_items = $this->session->userdata('cart_items');
            if (in_array($course_id, $previous_cart_items)) {
                $key = array_search($course_id, $previous_cart_items);
                unset($previous_cart_items[$key]);
            } else {
                array_push($previous_cart_items, $course_id);
            }
            $this->session->set_userdata('cart_items', array_values($previous_cart_items));
        } else {
            $previous_cart_items = $this->session->userdata('cart_items');
            if (in_array($course_id, $previous_cart_items)) {
                $key = array_search($course_id, $previous_cart_items);
                unset($previous_cart_items[$key]);
            } else {
                array_push($previous_cart_items, $course_id);
            }
            $this->session->set_userdata('cart_items', $previous_cart_items);
        }
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/cart_items');
    }

    public function handleCartItemForBuyNowButton()
    {
        if (!$this->session->userdata('cart_items')) {
            $this->session->set_userdata('cart_items', array());
        }
        $course_id           = (int) $this->input->post('course_id');
        $previous_cart_items = $this->session->userdata('cart_items');
        if (!in_array($course_id, $previous_cart_items)) {
            array_push($previous_cart_items, $course_id);
        }
        $this->session->set_userdata('cart_items', $previous_cart_items);
        if ($this->session->userdata('user_login')) {
            $user_id = (int) $this->session->userdata('user_id');
            if (!$this->db->get_where('cart', ['user_id' => $user_id, 'course_id' => $course_id])->num_rows()) {
                $this->db->insert('cart', ['user_id' => $user_id, 'course_id' => $course_id]);
            }
        }
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/cart_items');
    }

    public function refreshWishList()
    {
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/wishlist_items');
    }

    public function refreshShoppingCart()
    {
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/shopping_cart_inner_view');
    }

    public function isLoggedIn()
    {
        echo ($this->session->userdata('user_login') == 1) ? true : false;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // get_csrf_token()
    // Referenced in config/config.php csrf_exclude_uris but was never implemented.
    // Used by AJAX calls (e.g. PayPal onApprove) that need a fresh CSRF token
    // after the page has been open for a while.
    // ─────────────────────────────────────────────────────────────────────────
    public function get_csrf_token()
    {
        $this->output->set_content_type('application/json');
        echo json_encode([
            'token_name'  => $this->security->get_csrf_token_name(),
            'token_value' => $this->security->get_csrf_hash(),
        ]);
    }

    public function paypal_checkout()
    {
        if ($this->session->userdata('user_login') != 1) redirect('home', 'refresh');

        // [FIX] Calculate amount server-side from the cart session.
        // NEVER trust the POST value — a user could send any number they like.
        $user_id    = (int) $this->session->userdata('user_id');
        $cart_items = $this->session->userdata('cart_items') ?: [];
        if (empty($cart_items)) {
            $this->session->set_flashdata('error_message', get_phrase('cart_is_empty'));
            redirect(site_url('home/shopping_cart'), 'refresh'); return;
        }
        $amount_to_pay = 0;
        foreach ($cart_items as $course_id) {
            $course = $this->crud_model->get_course_by_id($course_id)->row_array();
            if (!empty($course) && empty($course['is_free_course'])) {
                $amount_to_pay += (float)($course['discount_flag'] == 1 ? $course['discounted_price'] : $course['price']);
            }
        }
        $this->load->model('coupon_model');
        $applied_coupon = $this->session->userdata('applied_coupon');
        if (!empty($applied_coupon)) {
            $amount_to_pay = max(0, $amount_to_pay - (float) $applied_coupon['discount']);
        }

        $page_data['user_details']  = $this->user_model->get_all_user($user_id)->row_array();
        $page_data['amount_to_pay'] = number_format($amount_to_pay, 2, '.', '');
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/paypal_checkout', $page_data);
    }

    public function stripe_checkout()
    {
        if ($this->session->userdata('user_login') != 1) redirect('home', 'refresh');

        // [FIX] Calculate amount server-side from the cart session.
        // NEVER trust the POST value — a user could send any number they like.
        $user_id    = (int) $this->session->userdata('user_id');
        $cart_items = $this->session->userdata('cart_items') ?: [];
        if (empty($cart_items)) {
            $this->session->set_flashdata('error_message', get_phrase('cart_is_empty'));
            redirect(site_url('home/shopping_cart'), 'refresh'); return;
        }
        $amount_to_pay = 0;
        foreach ($cart_items as $course_id) {
            $course = $this->crud_model->get_course_by_id($course_id)->row_array();
            if (!empty($course) && empty($course['is_free_course'])) {
                $amount_to_pay += (float)($course['discount_flag'] == 1 ? $course['discounted_price'] : $course['price']);
            }
        }
        $this->load->model('coupon_model');
        $applied_coupon = $this->session->userdata('applied_coupon');
        if (!empty($applied_coupon)) {
            $amount_to_pay = max(0, $amount_to_pay - (float) $applied_coupon['discount']);
        }

        $page_data['user_details']  = $this->user_model->get_all_user($user_id)->row_array();
        $page_data['amount_to_pay'] = number_format($amount_to_pay, 2, '.', '');
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/stripe_checkout', $page_data);
    }

    public function lesson($slug = "", $course_id = "", $lesson_id = "")
    {
        if ($this->session->userdata('user_login') != 1) {
            if ($this->session->userdata('admin_login') != 1) {
                redirect('home', 'refresh');
            }
        }

        // FIX: Ensure learning_model is loaded — required by lessons.php view for
        // drip content (is_lesson_unlocked), prerequisites (check_prerequisites),
        // and video progress (get_video_progress).
        $this->load->model('learning_model');

        $course_details = $this->crud_model->get_course_by_id($course_id)->row_array();
        $sections       = $this->crud_model->get_section('course', $course_id);
        if ($sections->num_rows() > 0) {
            $page_data['sections'] = $sections->result_array();
            if ($lesson_id == "") {
                $default_section         = $sections->row_array();
                $page_data['section_id'] = $default_section['id'];
                $lessons                 = $this->crud_model->get_lessons('section', $default_section['id']);
                if ($lessons->num_rows() > 0) {
                    $default_lesson         = $lessons->row_array();
                    $lesson_id              = $default_lesson['id'];
                    $page_data['lesson_id'] = $default_lesson['id'];
                } else {
                    $page_data['page_name']  = 'empty';
                    $page_data['page_title'] = get_phrase('no_lesson_found');
                    $page_data['page_body']  = get_phrase('no_lesson_found');
                }
            } else {
                $page_data['lesson_id']  = $lesson_id;
                $section_id              = $this->db->get_where('lesson', array('id' => $lesson_id))->row()->section_id;
                $page_data['section_id'] = $section_id;
            }
        } else {
            $page_data['sections']   = array();
            $page_data['page_name']  = 'empty';
            $page_data['page_title'] = get_phrase('no_section_found');
            $page_data['page_body']  = get_phrase('no_section_found');
        }
        if (isset($page_data['lesson_id']) && $page_data['lesson_id'] > 0) {
            $lesson_details                = $this->crud_model->get_lessons('lesson', $page_data['lesson_id'])->row_array();
            $lesson_id_wise_course_details = $this->crud_model->get_course_by_id($lesson_details['course_id'])->row_array();
            if ($this->session->userdata('role_id') != 1 && $lesson_id_wise_course_details['user_id'] != $this->session->userdata('user_id')) {
                if (!is_purchased($lesson_details['course_id'])) {
                    redirect(site_url('home/course/' . slugify($course_details['title']) . '/' . $course_details['id']), 'refresh');
                }
            }
        } else {
            if (!is_purchased($course_id)) {
                redirect(site_url('home/course/' . slugify($course_details['title']) . '/' . $course_details['id']), 'refresh');
            }
        }
        $page_data['course_id']  = $course_id;
        $page_data['page_name']  = 'lessons';
        $page_data['page_title'] = $course_details['title'];
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    /**
     * FIX ERROR 3: mark_lesson_complete()
     *
     * Was: Method missing entirely → lessons.php AJAX call got a 404.
     * Fix: Added this POST endpoint. It:
     *   1. Validates the user is logged in.
     *   2. Reads course_id and lesson_id from POST (not URL — prevents forgery).
     *   3. Calls Learning_model to record lesson completion in lesson_progress table.
     *   4. Calculates overall course progress percentage.
     *   5. Returns JSON so the JS in lessons.php can show a progress toast
     *      and trigger the certificate prompt when the course reaches 100%.
     *
     * Called via: $.ajax POST to home/mark_lesson_complete
     */
    public function mark_lesson_complete()
    {
        // Must be logged in
        if (!$this->session->userdata('user_login')) {
            echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
            return;
        }

        $user_id   = (int) $this->session->userdata('user_id');
        $course_id = (int) $this->input->post('course_id');
        $lesson_id = (int) $this->input->post('lesson_id');

        if ($course_id <= 0 || $lesson_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
            return;
        }

        // Verify user is actually enrolled in this course
        $enrolled = $this->db->get_where('enrol', [
            'user_id'   => $user_id,
            'course_id' => $course_id,
        ])->num_rows();

        if (!$enrolled) {
            echo json_encode(['status' => 'error', 'message' => 'Not enrolled']);
            return;
        }

        $this->load->model('learning_model');

        // Record this lesson as completed (skips if already done)
        $this->learning_model->mark_lesson_complete_direct($user_id, $lesson_id, $course_id);

        // Calculate overall course progress
        $total_lessons     = $this->db->get_where('lesson', ['course_id' => $course_id])->num_rows();
        $completed_lessons = $this->db->get_where('lesson_progress', [
            'user_id'   => $user_id,
            'course_id' => $course_id,
            'completed' => 1,
        ])->num_rows();

        $progress = ($total_lessons > 0)
            ? (int) round(($completed_lessons / $total_lessons) * 100)
            : 0;

        // Check if course is now 100% complete → issue certificate token
        $certificate_token = null;
        if ($progress >= 100) {
            // Check if certificate already issued
            $cert = $this->db->get_where('certificates', [
                'user_id'   => $user_id,
                'course_id' => $course_id,
            ])->row_array();

            if (empty($cert)) {
                $certificate_token = bin2hex(random_bytes(16));
                $this->db->insert('certificates', [
                    'user_id'    => $user_id,
                    'course_id'  => $course_id,
                    'token'      => $certificate_token,
                    'date_added' => time(),
                ]);
            } else {
                $certificate_token = $cert['token'];
            }
        }

        echo json_encode([
            'status'   => 'success',
            'progress' => $progress,
            'token'    => $certificate_token,
        ]);
    }

    public function my_courses_by_category()
    {
        $category_id    = $this->input->post('category_id');
        $course_details = $this->crud_model->get_my_courses_by_category_id($category_id)->result_array();
        $page_data['my_courses'] = $course_details;
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/reload_my_courses', $page_data);
    }

    public function search($search_string = "")
    {
        if ($this->input->get('query', TRUE) && !empty($this->input->get('query', TRUE))) {
            $search_string        = substr(strip_tags($this->input->get('query', TRUE)), 0, 200);
            $page_data['courses'] = $this->crud_model->get_courses_by_search_string($search_string)->result_array();
        } else {
            $this->session->set_flashdata('error_message', get_phrase('no_search_value_found'));
            redirect(site_url(), 'refresh');
        }
        if (!$this->session->userdata('layout')) {
            $this->session->set_userdata('layout', 'list');
        }
        $seo = $this->_seo(
            get_phrase('search_results') . ': ' . $search_string,
            get_phrase('courses') . ': ' . $search_string
        );
        $page_data = array_merge($seo, $page_data, [
            'layout'        => $this->session->userdata('layout'),
            'page_name'     => 'courses_page',
            'search_string' => $search_string,
            'page_title'    => get_phrase('search_results'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function my_courses_by_search_string()
    {
        $search_string  = $this->input->post('search_string');
        $course_details = $this->crud_model->get_my_courses_by_search_string($search_string)->result_array();
        $page_data['my_courses'] = $course_details;
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/reload_my_courses', $page_data);
    }

    public function get_my_wishlists_by_search_string()
    {
        $search_string  = $this->input->post('search_string');
        $course_details = $this->crud_model->get_courses_of_wishlists_by_search_string($search_string);
        $page_data['my_courses'] = $course_details;
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/reload_my_wishlists', $page_data);
    }

    public function reload_my_wishlists()
    {
        $my_courses              = $this->crud_model->get_courses_by_wishlists();
        $page_data['my_courses'] = $my_courses;
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/reload_my_wishlists', $page_data);
    }

    public function get_course_details()
    {
        $course_id      = $this->input->post('course_id');
        $course_details = $this->crud_model->get_course_by_id($course_id)->row_array();
        echo $course_details['title'];
    }

    public function rate_course()
    {
        $this->output->set_content_type('application/json');

        if (!$this->session->userdata('user_login')) {
            $this->output->set_status_header(401);
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
            return;
        }

        $course_id  = (int)$this->input->post('course_id');
        $star       = (int)$this->input->post('starRating');
        $review     = strip_tags(trim($this->input->post('review')));
        $user_id    = (int)$this->session->userdata('user_id');

        if ($course_id < 1) {
            echo json_encode(['success' => false, 'message' => 'Invalid course.']);
            return;
        }
        if ($star < 1 || $star > 5) {
            echo json_encode(['success' => false, 'message' => 'Please select a star rating (1-5).']);
            return;
        }
        if (strlen($review) < 5 || strlen($review) > 1000) {
            echo json_encode(['success' => false, 'message' => 'Review must be 5-1000 characters.']);
            return;
        }

        // Enrollment check — use get() with explicit select to avoid count_all_results() AR state bug
        $enrolled = $this->db->select('id')
                             ->from('enrol')
                             ->where('user_id', $user_id)
                             ->where('course_id', $course_id)
                             ->get()->num_rows();

        if (!$enrolled) {
            $this->output->set_status_header(403);
            echo json_encode(['success' => false, 'message' => 'You must be enrolled in this course to leave a review.']);
            return;
        }

        $data = [
            'review'        => $review,
            'ratable_id'    => $course_id,
            'ratable_type'  => 'course',
            'rating'        => $star,
            'date_added'    => time(),
            'last_modified' => time(),
            'user_id'       => $user_id,
        ];
        $this->crud_model->rate($data);
        echo json_encode(['success' => true, 'message' => 'Your review has been submitted!']);
    }

    // FIX: New endpoint — returns the current user's existing rating for a course
    // Called by the modal to pre-fill stars and review text when re-editing
    public function get_user_rating()
    {
        if (!$this->session->userdata('user_login')) {
            echo json_encode([]);
            return;
        }
        $course_id = (int)$this->input->post('course_id');
        $existing  = $this->crud_model->get_user_specific_rating('course', $course_id);
        $this->output->set_content_type('application/json');
        echo json_encode($existing ?: []);
    }

    public function about_us()
    {
        $seo = $this->_seo(get_phrase('about_us'), get_frontend_settings('about_us'));
        $page_data = array_merge($seo, [
            'page_name'  => 'about_us',
            'page_title' => get_phrase('about_us'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function terms_and_condition()
    {
        $seo = $this->_seo(get_phrase('terms_and_condition'));
        $page_data = array_merge($seo, [
            'page_name'  => 'terms_and_condition',
            'page_title' => get_phrase('terms_and_condition'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function privacy_policy()
    {
        $seo = $this->_seo(get_phrase('privacy_policy'));
        $page_data = array_merge($seo, [
            'page_name'  => 'privacy_policy',
            'page_title' => get_phrase('privacy_policy'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function dashboard($param1 = "")
    {
        if ($this->session->userdata('user_login') != 1) redirect('home', 'refresh');
        $seo = $this->_seo(get_phrase('instructor_dashboard'));
        $page_data = array_merge($seo, [
            'type'       => ($param1 == "") ? 'active' : $param1,
            'page_name'  => 'instructor_dashboard',
            'page_title' => get_phrase('instructor_dashboard'),
            'user_id'    => $this->session->userdata('user_id'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function create_course()
    {
        if ($this->session->userdata('user_login') != 1) redirect('home', 'refresh');
        $seo = $this->_seo(get_phrase('create_course'));
        $page_data = array_merge($seo, [
            'page_name'  => 'create_course',
            'page_title' => get_phrase('create_course'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function edit_course($param1 = "", $param2 = "")
    {
        if ($this->session->userdata('user_login') != 1) redirect('home', 'refresh');
        $seo = $this->_seo(get_phrase('edit_course'));
        $page_data = array_merge($seo, [
            'type'       => ($param2 == "") ? 'edit_course' : $param2,
            'page_name'  => 'manage_course_details',
            'course_id'  => $param1,
            'page_title' => get_phrase('edit_course'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function course_action($param1 = "", $param2 = "")
    {
        if ($this->session->userdata('user_login') != 1) redirect('home', 'refresh');
        if ($param1 == 'create') {
            if (isset($_POST['create_course'])) {
                $this->crud_model->add_course();
            } else {
                $this->crud_model->add_course('save_to_draft');
            }
            $this->_clear_course_cache();
            redirect(site_url('home/create_course'), 'refresh');
        } elseif ($param1 == 'edit') {
            if (isset($_POST['publish'])) {
                $this->crud_model->update_course($param2, 'publish');
            } else {
                $this->crud_model->update_course($param2, 'save_to_draft');
            }
            $this->_clear_course_cache();
            redirect(site_url('home/dashboard'), 'refresh');
        }
    }

    public function sections($action = "", $course_id = "", $section_id = "")
    {
        if ($this->session->userdata('user_login') != 1) redirect('home', 'refresh');
        if ($action == "add") {
            $this->crud_model->add_section($course_id);
        } elseif ($action == "edit") {
            $this->crud_model->edit_section($section_id);
        } elseif ($action == "delete") {
            $this->crud_model->delete_section($course_id, $section_id);
            $this->session->set_flashdata('flash_message', get_phrase('section_deleted'));
            redirect(site_url("home/edit_course/$course_id/manage_section"), 'refresh');
        } elseif ($action == "serialize_section") {
            $container     = array();
            $serialization = json_decode($this->input->post('updatedSerialization'));
            foreach ($serialization as $key) {
                array_push($container, $key->id);
            }
            $this->crud_model->serialize_section($course_id, json_encode($container));
        }
        $page_data['course_id']      = $course_id;
        $page_data['course_details'] = $this->crud_model->get_course_by_id($course_id)->row_array();
        return $this->load->view('frontend/' . get_frontend_settings('theme') . '/reload_section', $page_data);
    }

    public function manage_lessons($action = "", $course_id = "", $lesson_id = "")
    {
        if ($this->session->userdata('user_login') != 1) redirect('home', 'refresh');
        if ($action == 'add') {
            $this->crud_model->add_lesson();
            $this->session->set_flashdata('flash_message', get_phrase('lesson_added'));
        } elseif ($action == 'edit') {
            $this->crud_model->edit_lesson($lesson_id);
            $this->session->set_flashdata('flash_message', get_phrase('lesson_updated'));
        } elseif ($action == 'delete') {
            $this->crud_model->delete_lesson($lesson_id);
            $this->session->set_flashdata('flash_message', get_phrase('lesson_deleted'));
        }
        redirect('home/edit_course/' . $course_id . '/manage_lesson');
    }

    public function lesson_editing_form($lesson_id = "", $course_id = "")
    {
        if ($this->session->userdata('user_login') != 1) redirect('home', 'refresh');
        $seo = $this->_seo(get_phrase('update_lesson'));
        $page_data = array_merge($seo, [
            'type'       => 'manage_lesson',
            'course_id'  => $course_id,
            'lesson_id'  => $lesson_id,
            'page_name'  => 'lesson_edit',
            'page_title' => get_phrase('update_lesson'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // [BUG-01 FIX] download()
    //
    // WHAT WAS WRONG:
    //   The authentication and enrollment check was present in code but
    //   commented out with a TODO comment, meaning ANY unauthenticated
    //   visitor who knew (or guessed) a filename could download paid
    //   lesson content for free with zero authentication.
    //
    // FIXES APPLIED:
    //   1. Authentication gate:  user must be logged in (user_login OR admin_login).
    //   2. Enrollment gate:      user must be enrolled in the course that owns the
    //                            lesson this file belongs to (or be an admin / the
    //                            course instructor).
    //   3. Path-traversal guard: retained — whitelist chars, realpath check.
    //   4. MIME type via finfo:  retained — serves real MIME from file bytes.
    // ─────────────────────────────────────────────────────────────────────────
    public function download($filename = "")
    {
        // ── 1. Authentication check ───────────────────────────────────────────
        $is_user  = ($this->session->userdata('user_login')  == 1);
        $is_admin = ($this->session->userdata('admin_login') == 1);

        if (!$is_user && !$is_admin) {
            $this->session->set_flashdata('error_message', get_phrase('please_login_first'));
            redirect(site_url('home/login'), 'refresh');
            return;
        }

        // ── 2. Sanitise filename (path-traversal protection) ──────────────────
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);

        if (empty($filename)
            || strpos($filename, '..') !== FALSE
            || strpos($filename, '/') !== FALSE
            || strpos($filename, '\\') !== FALSE)
        {
            show_404();
            return;
        }

        // ── 3. Resolve real path and confirm it sits inside lesson_files/ ─────
        $base_dir = realpath(FCPATH . 'uploads/lesson_files');
        $filepath = realpath($base_dir . DIRECTORY_SEPARATOR . $filename);

        if ($filepath === FALSE
            || strpos($filepath, $base_dir . DIRECTORY_SEPARATOR) !== 0
            || !is_file($filepath))
        {
            show_404();
            return;
        }

        // ── 4. Enrollment check (non-admins must own the course) ──────────────
        if (!$is_admin) {
            $user_id = (int) $this->session->userdata('user_id');

            // Find which lesson this file belongs to
            $lesson = $this->db->get_where('lesson', ['attachment' => $filename])->row_array();

            if (!empty($lesson)) {
                $course_id       = (int) $lesson['course_id'];
                $course          = $this->crud_model->get_course_by_id($course_id)->row_array();
                $is_instructor   = (!empty($course) && (int)$course['user_id'] === $user_id);

                if (!$is_instructor && !is_purchased($course_id)) {
                    $this->session->set_flashdata('error_message', get_phrase('you_do_not_have_permission_to_access_this_course'));
                    redirect(site_url('home'), 'refresh');
                    return;
                }
            }
            // If no lesson record is found for this file, we still allow download
            // for authenticated users (edge case: file uploaded directly by admin).
        }

        // ── 5. Detect real MIME type from file bytes ──────────────────────────
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mime     = $finfo->file($filepath) ?: 'application/octet-stream';
        $filesize = filesize($filepath);

        // ── 6. Stream the file ────────────────────────────────────────────────
        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . $filesize);
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');

        if (ob_get_level()) {
            ob_end_clean();
        }

        readfile($filepath);
        exit;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // [BUG-09 FIX] get_enrolled_to_free_course()
    //
    // WHAT WAS WRONG:
    //   No duplicate-enrollment guard in the controller. Although the model
    //   (enrol_to_free_course) does check for duplicates, calling it on every
    //   page visit produced unnecessary DB writes and confusing flash messages.
    //
    // FIX:
    //   Added an early DB check before calling the model. If the user is
    //   already enrolled, redirect silently to My Courses — no DB write,
    //   no confusing error flash.
    // ─────────────────────────────────────────────────────────────────────────
    public function get_enrolled_to_free_course($course_id)
    {
        if ($this->session->userdata('user_login') != 1) {
            redirect(site_url('home/login'), 'refresh');
            return;
        }

        $user_id   = (int) $this->session->userdata('user_id');
        $course_id = (int) $course_id;

        // Early duplicate check — skip the model call entirely if already enrolled
        $already = $this->db->get_where('enrol', [
            'user_id'   => $user_id,
            'course_id' => $course_id,
        ])->num_rows();

        if ($already > 0) {
            // Already enrolled — just go to My Courses silently
            redirect(site_url('home/my_courses'), 'refresh');
            return;
        }

        // Delegate to model (which also does its own duplicate check + free-course check)
        $this->crud_model->enrol_to_free_course($course_id, $user_id);
        redirect(site_url('home/my_courses'), 'refresh');
    }

    public function login()
    {
        if ($this->session->userdata('admin_login')) { redirect(site_url('admin'), 'refresh'); }
        elseif ($this->session->userdata('user_login')) { redirect(site_url('user'), 'refresh'); }
        $seo = $this->_seo(get_phrase('login'));
        $page_data = array_merge($seo, [
            'page_name'  => 'login',
            'page_title' => get_phrase('login'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function sign_up()
    {
        if ($this->session->userdata('admin_login')) { redirect(site_url('admin'), 'refresh'); }
        elseif ($this->session->userdata('user_login')) { redirect(site_url('user'), 'refresh'); }
        $seo = $this->_seo(get_phrase('sign_up'));
        $page_data = array_merge($seo, [
            'page_name'  => 'sign_up',
            'page_title' => get_phrase('sign_up'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // [BUG-02 FIX] submit_quiz()
    // [BUG-13 FIX] correct_answers removed from response
    //
    // BUG-02 — WHAT WAS WRONG:
    //   submit_quiz() had ZERO authentication or enrollment check.
    //   Any unauthenticated visitor could POST to this endpoint, get quiz
    //   results back, and see the correct answers — no account required.
    //
    // BUG-13 — WHAT WAS WRONG:
    //   The `correct_answers` array was included in every element of
    //   $submitted_quiz_info and passed to the quiz_result view.
    //   Students could inspect the page source to see all correct answers,
    //   then retake the quiz scoring 100% every time.
    //
    // FIXES APPLIED:
    //   1. Authentication gate:  must be logged in as a user or admin.
    //   2. Enrollment gate:      must be enrolled in (or own) the course the
    //                            quiz belongs to.
    //   3. correct_answers key:  REMOVED from the view data.  Only
    //                            submitted_answer_status (right/wrong) is sent.
    // ─────────────────────────────────────────────────────────────────────────
    public function submit_quiz()
    {
        // ── 1. Authentication check ───────────────────────────────────────────
        $is_user  = ($this->session->userdata('user_login')  == 1);
        $is_admin = ($this->session->userdata('admin_login') == 1);

        if (!$is_user && !$is_admin) {
            // AJAX context: return JSON error; otherwise redirect
            if ($this->input->is_ajax_request()) {
                $this->output->set_status_header(401)
                             ->set_content_type('application/json')
                             ->set_output(json_encode(['error' => get_phrase('please_login_first')]));
                return;
            }
            $this->session->set_flashdata('error_message', get_phrase('please_login_first'));
            redirect(site_url('home/login'), 'refresh');
            return;
        }

        // ── 2. Input validation ───────────────────────────────────────────────
        $quiz_id = (int) $this->input->post('lesson_id');
        if ($quiz_id <= 0) {
            show_error('Invalid quiz.', 400);
            return;
        }

        // ── 3. Enrollment check (non-admins) ──────────────────────────────────
        if (!$is_admin) {
            $user_id = (int) $this->session->userdata('user_id');

            // Find the course this quiz (lesson) belongs to
            $quiz_lesson = $this->crud_model->get_lessons('lesson', $quiz_id)->row_array();
            if (!empty($quiz_lesson)) {
                $course_id     = (int) $quiz_lesson['course_id'];
                $course        = $this->crud_model->get_course_by_id($course_id)->row_array();
                $is_instructor = (!empty($course) && (int)$course['user_id'] === $user_id);

                if (!$is_instructor && !is_purchased($course_id)) {
                    if ($this->input->is_ajax_request()) {
                        $this->output->set_status_header(403)
                                     ->set_content_type('application/json')
                                     ->set_output(json_encode(['error' => get_phrase('you_do_not_have_permission_to_access_this_course')]));
                        return;
                    }
                    $this->session->set_flashdata('error_message', get_phrase('you_do_not_have_permission_to_access_this_course'));
                    redirect(site_url('home'), 'refresh');
                    return;
                }
            }
        }

        // ── 4. Process quiz ───────────────────────────────────────────────────
        $quiz_questions        = $this->crud_model->get_quiz_questions($quiz_id)->result_array();
        $submitted_quiz_info   = array();
        $total_correct_answers = 0;

        foreach ($quiz_questions as $quiz_question) {
            $submitted_answer_status = 0;

            // [BUG-13 FIX] correct_answers fetched for comparison only — NOT sent to view
            $correct_answers   = json_decode($quiz_question['correct_answers']);
            $submitted_answers = array();

            $raw_answers = $this->input->post($quiz_question['id']);
            if (is_array($raw_answers)) {
                foreach ($raw_answers as $each_submission) {
                    if (isset($each_submission)) {
                        array_push($submitted_answers, $each_submission);
                    }
                }
            }

            sort($correct_answers);
            sort($submitted_answers);

            if ($correct_answers == $submitted_answers) {
                $submitted_answer_status = 1;
                $total_correct_answers++;
            }

            // [BUG-13 FIX] 'correct_answers' is intentionally OMITTED here.
            // The view receives only whether each answer was right or wrong,
            // not what the correct answer actually is.
            array_push($submitted_quiz_info, [
                'question_id'             => $quiz_question['id'],
                'submitted_answer_status' => $submitted_answer_status,
                'submitted_answers'       => json_encode($submitted_answers),
                // 'correct_answers' => REMOVED — prevents answer leakage (BUG-13)
            ]);
        }

        $page_data['submitted_quiz_info']   = $submitted_quiz_info;
        $page_data['total_correct_answers'] = $total_correct_answers;
        $page_data['total_questions']       = count($quiz_questions);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/quiz_result', $page_data);
    }

    private function access_denied_courses($course_id)
    {
        $course_details = $this->crud_model->get_course_by_id($course_id)->row_array();
        if ($course_details['status'] == 'draft' && $course_details['user_id'] != $this->session->userdata('user_id')) {
            $this->session->set_flashdata('error_message', get_phrase('you_do_not_have_permission_to_access_this_course'));
            redirect(site_url('home'), 'refresh');
        } elseif ($course_details['status'] == 'pending') {
            if ($course_details['user_id'] != $this->session->userdata('user_id') && $this->session->userdata('role_id') != 1) {
                $this->session->set_flashdata('error_message', get_phrase('you_do_not_have_permission_to_access_this_course'));
                redirect(site_url('home'), 'refresh');
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // COUPON
    // ─────────────────────────────────────────────────────────────────────────

    public function apply_coupon()
    {
        if ($this->session->userdata('user_login') != 1) {
            echo json_encode(['status' => 'error', 'message' => 'Please log in first.']); return;
        }
        $this->load->model('coupon_model');
        $code       = $this->input->post('coupon_code', TRUE);
        $cart_total = (float) $this->input->post('cart_total');
        $result     = $this->coupon_model->validate_coupon($code, $cart_total);
        if (!$result['valid']) { echo json_encode(['status' => 'error', 'message' => $result['message']]); return; }
        $coupon    = $result['coupon'];
        $discount  = $this->coupon_model->calculate_discount($coupon, $cart_total);
        $new_total = max(0, $cart_total - $discount);
        $this->session->set_userdata('applied_coupon', ['code' => $coupon['code'], 'discount' => $discount]);
        echo json_encode(['status' => 'success', 'message' => $result['message'], 'discount' => currency($discount), 'new_total' => $new_total, 'new_total_formatted' => currency($new_total)]);
    }

    public function remove_coupon()
    {
        $this->session->unset_userdata('applied_coupon');
        echo json_encode(['status' => 'success']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // BUNDLES
    // ─────────────────────────────────────────────────────────────────────────

    public function bundles()
    {
        $this->load->model('bundle_model');
        $seo = $this->_seo(get_phrase('course_bundles'));
        $page_data = array_merge($seo, [
            'bundles'    => $this->bundle_model->get_all_bundles(TRUE),
            'page_name'  => 'bundles',
            'page_title' => get_phrase('course_bundles'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function bundle_detail($bundle_id = 0)
    {
        $this->load->model('bundle_model');
        $bundle = $this->bundle_model->get_bundle_by_id($bundle_id);
        if (empty($bundle) || !$bundle['is_active']) { show_404(); return; }
        $seo = $this->_seo(html_escape($bundle['title']), html_escape($bundle['description'] ?? ''));
        $page_data = array_merge($seo, [
            'bundle'        => $bundle,
            'courses'       => $this->bundle_model->get_bundle_courses($bundle_id),
            'savings'       => $this->bundle_model->get_bundle_savings($bundle_id),
            'already_owned' => $this->session->userdata('user_login') ? $this->bundle_model->user_has_bundle($this->session->userdata('user_id'), $bundle_id) : FALSE,
            'page_name'     => 'bundle_detail',
            'page_title'    => html_escape($bundle['title']),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function bundle_checkout($bundle_id = 0)
    {
        if ($this->session->userdata('user_login') != 1) { redirect(site_url('home/login'), 'refresh'); return; }
        $this->load->model('bundle_model');
        $bundle = $this->bundle_model->get_bundle_by_id($bundle_id);
        if (empty($bundle)) { show_404(); return; }
        $user_id = $this->session->userdata('user_id');
        if ($this->bundle_model->user_has_bundle($user_id, $bundle_id)) {
            $this->session->set_flashdata('error_message', get_phrase('already_own_bundle'));
            redirect(site_url('home/bundles'), 'refresh'); return;
        }
        $page_data = [
            'bundle'        => $bundle,
            'user_details'  => $this->user_model->get_user($user_id)->row_array(),
            'amount_to_pay' => $bundle['price'],
            'page_name'     => 'bundle_checkout',
            'page_title'    => get_phrase('bundle_checkout'),
        ];
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function bundle_payment_success($method = '', $bundle_id = 0)
    {
        if ($this->session->userdata('user_login') != 1) {
            redirect(site_url('home/login'), 'refresh'); return;
        }

        $user_id   = (int) $this->session->userdata('user_id');
        $bundle_id = (int) $bundle_id;

        $this->load->model('bundle_model');
        $bundle = $this->bundle_model->get_bundle_by_id($bundle_id);
        if (empty($bundle)) { show_404(); return; }

        $amount_paid = (float) $bundle['price'];

        if ($method === 'stripe') {
            $payment_method_id = $this->input->post('stripeToken');
            $values            = json_decode(get_settings('stripe_keys'));
            if (empty($values) || !isset($values[0])) {
                $this->session->set_flashdata('error_message', get_phrase('payment_configuration_error'));
                redirect(site_url('home/bundles'), 'refresh'); return;
            }
            if (empty($payment_method_id)) {
                $this->session->set_flashdata('error_message', get_phrase('an_error_occurred_during_payment'));
                redirect(site_url('home/bundles'), 'refresh'); return;
            }
            $secret_key = ($values[0]->testmode == 'on') ? $values[0]->secret_key : $values[0]->secret_live_key;
            try {
                $this->payment_model->stripe_payment($payment_method_id, $user_id, $amount_paid, $secret_key);
            } catch (RuntimeException $e) {
                $this->session->set_flashdata('error_message', $e->getMessage());
                redirect(site_url('home/bundles'), 'refresh'); return;
            }
        }

        $this->bundle_model->purchase_bundle($user_id, $bundle_id, $amount_paid, $method);
        $this->session->set_flashdata('flash_message', get_phrase('bundle_purchased'));
        redirect(site_url('home/my_courses'), 'refresh');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // SUBSCRIPTIONS
    // ─────────────────────────────────────────────────────────────────────────

    public function subscription_plans()
    {
        $this->load->model('subscription_model');
        $this->subscription_model->expire_overdue_subscriptions();
        $seo = $this->_seo(get_phrase('subscription_plans'));
        $page_data = array_merge($seo, [
            'plans'      => $this->subscription_model->get_all_plans(TRUE),
            'active_sub' => $this->session->userdata('user_login') ? $this->subscription_model->get_active_subscription($this->session->userdata('user_id')) : NULL,
            'page_name'  => 'subscription_plans',
            'page_title' => get_phrase('subscription_plans'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function subscribe($plan_id = 0)
    {
        if ($this->session->userdata('user_login') != 1) { redirect(site_url('home/login'), 'refresh'); return; }
        $this->load->model('subscription_model');
        $plan = $this->subscription_model->get_plan_by_id($plan_id);
        if (empty($plan) || !$plan['is_active']) { show_404(); return; }
        $user_id = $this->session->userdata('user_id');
        $page_data = [
            'plan'          => $plan,
            'user_details'  => $this->user_model->get_user($user_id)->row_array(),
            'amount_to_pay' => $plan['price'],
            'page_name'     => 'subscribe_checkout',
            'page_title'    => get_phrase('subscribe') . ': ' . html_escape($plan['title']),
        ];
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    public function subscription_success($method = '', $plan_id = 0)
    {
        if ($this->session->userdata('user_login') != 1) {
            redirect(site_url('home/login'), 'refresh'); return;
        }

        $user_id = (int) $this->session->userdata('user_id');
        $plan_id = (int) $plan_id;

        $this->load->model('subscription_model');
        $plan = $this->subscription_model->get_plan_by_id($plan_id);
        if (empty($plan) || !$plan['is_active']) { show_404(); return; }

        $amount_paid = (float) $plan['price'];

        if ($method === 'stripe') {
            $payment_method_id = $this->input->post('stripeToken');
            $values            = json_decode(get_settings('stripe_keys'));
            if (empty($values) || !isset($values[0])) {
                $this->session->set_flashdata('error_message', get_phrase('payment_configuration_error'));
                redirect(site_url('home/subscription_plans'), 'refresh'); return;
            }
            if (empty($payment_method_id)) {
                $this->session->set_flashdata('error_message', get_phrase('an_error_occurred_during_payment'));
                redirect(site_url('home/subscription_plans'), 'refresh'); return;
            }
            $secret_key = ($values[0]->testmode == 'on') ? $values[0]->secret_key : $values[0]->secret_live_key;
            try {
                $this->payment_model->stripe_payment($payment_method_id, $user_id, $amount_paid, $secret_key);
            } catch (RuntimeException $e) {
                $this->session->set_flashdata('error_message', $e->getMessage());
                redirect(site_url('home/subscription_plans'), 'refresh'); return;
            }
        }

        $this->subscription_model->activate_subscription($user_id, $plan_id, $amount_paid, $method);
        $this->session->set_flashdata('flash_message', get_phrase('subscription_activated'));
        redirect(site_url('home/my_subscription'), 'refresh');
    }

    public function my_subscription()
    {
        if ($this->session->userdata('user_login') != 1) { redirect(site_url('home/login'), 'refresh'); return; }
        $this->load->model('subscription_model');
        $user_id = $this->session->userdata('user_id');
        $this->subscription_model->expire_overdue_subscriptions();
        $seo = $this->_seo(get_phrase('my_subscription'));
        $page_data = array_merge($seo, [
            'active_sub' => $this->subscription_model->get_active_subscription($user_id),
            'history'    => $this->subscription_model->get_user_subscription_history($user_id),
            'page_name'  => 'my_subscription',
            'page_title' => get_phrase('my_subscription'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // AFFILIATES
    // ─────────────────────────────────────────────────────────────────────────

    public function my_referrals()
    {
        if ($this->session->userdata('user_login') != 1) { redirect(site_url('home/login'), 'refresh'); return; }
        $this->load->model('affiliate_model');
        $user_id = $this->session->userdata('user_id');
        $seo = $this->_seo(get_phrase('my_referrals'));
        $page_data = array_merge($seo, [
            'referral_link' => $this->affiliate_model->get_referral_link($user_id),
            'stats'         => $this->affiliate_model->get_instructor_stats($user_id),
            'commissions'   => $this->affiliate_model->get_instructor_commissions($user_id),
            'page_name'     => 'my_referrals',
            'page_title'    => get_phrase('my_referrals'),
        ]);
        $this->load->view('frontend/' . get_frontend_settings('theme') . '/index', $page_data);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // [BUG-2 (original)] payment_success()
    // user_id and amount_paid from SESSION / DB — never from URL.
    // ─────────────────────────────────────────────────────────────────────────
    public function payment_success($method = "")
    {
        if ($this->session->userdata('user_login') != 1) {
            redirect(site_url('home/login'), 'refresh'); return;
        }

        $user_id    = (int) $this->session->userdata('user_id');
        $cart_items = $this->session->userdata('cart_items') ?: [];

        if (empty($cart_items)) {
            $this->session->set_flashdata('error_message', get_phrase('cart_is_empty'));
            redirect(site_url('home'), 'refresh'); return;
        }

        // [FIX] Use discounted_price when discount_flag=1, consistent with course_purchase()
        $amount_paid = 0;
        foreach ($cart_items as $course_id) {
            $course = $this->crud_model->get_course_by_id($course_id)->row_array();
            if (!empty($course) && empty($course['is_free_course'])) {
                $amount_paid += (float)($course['discount_flag'] == 1
                    ? $course['discounted_price']
                    : $course['price']);
            }
        }

        $this->load->model('coupon_model');
        $applied_coupon = $this->session->userdata('applied_coupon');
        if (!empty($applied_coupon)) {
            $amount_paid = max(0, $amount_paid - (float) $applied_coupon['discount']);
            $this->coupon_model->increment_used_count($applied_coupon['code']);
            $this->session->unset_userdata('applied_coupon');
        }

        if ($method == 'stripe') {
            $payment_method_id = $this->input->post('stripeToken');
            $values            = json_decode(get_settings('stripe_keys'));
            if (empty($values) || !isset($values[0])) {
                $this->session->set_flashdata('error_message', get_phrase('payment_configuration_error'));
                redirect(site_url('home'), 'refresh'); return;
            }
            if (empty($payment_method_id)) {
                $this->session->set_flashdata('error_message', get_phrase('an_error_occurred_during_payment'));
                redirect(site_url('home/shopping_cart'), 'refresh'); return;
            }
            $secret_key = ($values[0]->testmode == 'on') ? $values[0]->secret_key : $values[0]->secret_live_key;
            try {
                $this->payment_model->stripe_payment($payment_method_id, $user_id, $amount_paid, $secret_key);
            } catch (RuntimeException $e) {
                $this->session->set_flashdata('error_message', $e->getMessage());
                redirect(site_url('home/shopping_cart'), 'refresh'); return;
            }
        }

        $this->crud_model->enrol_student($user_id);
        $this->crud_model->course_purchase($user_id, $method, $amount_paid);

        $this->load->model('affiliate_model');
        $last_payment = $this->db->query('SELECT id FROM payment WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$user_id])->row_array();
        $this->affiliate_model->record_commission($user_id, !empty($last_payment) ? $last_payment['id'] : 0, $amount_paid);

        $this->_clear_course_cache();
        $this->session->set_userdata('cart_items', array());
        $this->session->set_flashdata('flash_message', get_phrase('payment_successfully_done'));
        redirect('home', 'refresh');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // CERTIFICATE FEATURE
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * home/certificate/generate/{course_id}  — issue & redirect to certificate page
     * home/certificate/{token}               — view / download certificate
     */
    public function certificate($param1 = '', $param2 = '')
    {
        if ($this->session->userdata('user_login') != 1
            && $this->session->userdata('admin_login') != 1) {
            redirect(site_url('home/login'), 'refresh');
            return;
        }

        $user_id = (int) $this->session->userdata('user_id');

        // ── Generate new certificate ──────────────────────────────────────────
        if ($param1 === 'generate') {
            $course_id = (int) $param2;
            if ($course_id <= 0) { show_404(); return; }

            // Must be enrolled
            if (!is_purchased($course_id)) {
                $this->session->set_flashdata('error_message',
                    get_phrase('you_do_not_have_permission_to_access_this_course'));
                redirect(site_url('home/my_courses'), 'refresh');
                return;
            }

            // Issue certificate (model checks 100% completion internally)
            $token = $this->analytics_model->issue_certificate($user_id, $course_id);

            if ($token === FALSE) {
                $this->session->set_flashdata('error_message',
                    'Please complete all lessons before getting your certificate.');
                redirect(site_url('home/my_courses'), 'refresh');
                return;
            }

            redirect(site_url('home/certificate/' . $token), 'refresh');
            return;
        }

        // ── View certificate by token ─────────────────────────────────────────
        $token = preg_replace('/[^a-f0-9]/', '', (string)$param1);
        if (strlen($token) < 16) { show_404(); return; }

        $cert = $this->analytics_model->get_certificate_by_token($token);
        if (empty($cert)) { show_404(); return; }

        // Only the certificate owner or admin can view it
        $is_admin = ($this->session->userdata('admin_login') == 1);
        if (!$is_admin && (int)$cert['user_id'] !== $user_id) {
            show_error('Access denied.', 403); return;
        }

        $course  = $this->crud_model->get_course_by_id($cert['course_id'])->row_array();
        $student = $this->user_model->get_all_user($cert['user_id'])->row_array();

        $page_data = array(
            'cert'        => $cert,
            'course'      => $course,
            'student'     => $student,
            'system_name' => get_settings('system_name') ?: 'Academy',
            'issued_date' => date('F j, Y', $cert['issued_at']),
            'page_title'  => 'Certificate',
        );

        $this->load->view('frontend/default/certificate', $page_data);
    }

    /**
     * home/verify_certificate/{token}  — public certificate verification page
     */
    public function verify_certificate($token = '')
    {
        $token = preg_replace('/[^a-f0-9]/', '', (string)$token);
        if (strlen($token) < 16) { show_404(); return; }

        $cert    = $this->analytics_model->get_certificate_by_token($token);
        $valid   = !empty($cert);
        $course  = $valid ? $this->crud_model->get_course_by_id($cert['course_id'])->row_array() : [];
        $student = $valid ? $this->user_model->get_all_user($cert['user_id'])->row_array() : [];

        $page_data = array(
            'valid'       => $valid,
            'cert'        => $cert,
            'course'      => $course,
            'student'     => $student,
            'system_name' => get_settings('system_name') ?: 'Academy',
            'issued_date' => $valid ? date('F j, Y', $cert['issued_at']) : '',
            'page_title'  => 'Certificate Verification',
        );

        $this->load->view('frontend/default/certificate', $page_data);
    }

}