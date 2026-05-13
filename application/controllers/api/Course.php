<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'controllers/api/Base_api.php';

class Course extends Base_api {

    public function __construct() {
        parent::__construct();
        $this->load->model('api/Course_api_model');
    }

    // GET /api/courses
    public function index_get() {
        $page     = max(1, (int)($this->input->get('page') ?? 1));
        $per_page = min(50, (int)($this->input->get('per_page') ?? 12));
        $search   = $this->input->get('search')   ?? '';
        $category = $this->input->get('category') ?? '';
        $level    = $this->input->get('level')    ?? '';
        $offset   = ($page - 1) * $per_page;
        $courses  = $this->Course_api_model->get_courses($per_page, $offset, $search, $category, $level);
        $total    = $this->Course_api_model->count_courses($search, $category, $level);
        $this->respond([
            'courses'    => array_map([$this,'_fmt'], $courses),
            'pagination' => ['total'=>(int)$total,'page'=>$page,'per_page'=>$per_page,'pages'=>(int)ceil($total/$per_page)],
        ]);
    }

    // GET /api/courses/{id}
    public function show_get($id = 0) {
        $course = $this->Course_api_model->get_course_by_id($id);
        if (!$course) api_response(404, 'Course not found');
        $sections = $this->Course_api_model->get_sections($id);
        $lessons  = $this->Course_api_model->get_lessons_by_course($id);
        $instructor = $this->Course_api_model->get_user($course['user_id']);
        $sections_with_lessons = array_map(function($s) use ($lessons) {
            $s['lessons'] = array_values(array_filter($lessons, fn($l) => $l['section_id'] == $s['id']));
            return $s;
        }, $sections);
        $this->respond([
            'course'     => $this->_fmt($course),
            'instructor' => ['id'=>(int)$instructor['id'],'name'=>$instructor['first_name'].' '.$instructor['last_name'],'biography'=>$instructor['biography']],
            'sections'   => $sections_with_lessons,
            'rating'     => $this->Course_api_model->get_course_rating($id),
        ]);
    }

    // GET /api/courses/{id}/lessons
    public function lessons_get($course_id = 0) {
        if (!$this->Course_api_model->get_course_by_id($course_id)) api_response(404, 'Course not found');
        $auth = null;
        $h    = $this->input->get_request_header('Authorization', TRUE);
        if ($h) $auth = jwt_decode(substr($h, 7), $this->jwt_secret);
        $lessons  = $this->Course_api_model->get_lessons_by_course($course_id);
        $enrolled = $auth ? $this->Course_api_model->is_enrolled($auth['sub'], $course_id) : false;
        foreach ($lessons as &$l) {
            if (!$enrolled && !($l['is_preview'] ?? 0)) { $l['video_url'] = null; $l['locked'] = true; }
            else $l['locked'] = false;
        }
        $this->respond(['lessons'=>$lessons,'enrolled'=>$enrolled]);
    }

    // GET /api/lessons/{id}
    public function lesson_get($lesson_id = 0) {
        $auth   = $this->require_auth();
        $lesson = $this->Course_api_model->get_lesson_by_id($lesson_id);
        if (!$lesson) api_response(404, 'Lesson not found');
        if (!$this->Course_api_model->is_enrolled($auth['sub'], $lesson['course_id']) && !($lesson['is_preview'] ?? 0)) {
            api_response(403, 'Enroll to access this lesson');
        }
        $this->respond(['lesson'=>$lesson,'comments'=>$this->Course_api_model->get_lesson_comments($lesson_id)]);
    }

    // POST /api/courses/{id}/enroll
    public function enroll_post($course_id = 0) {
        $auth   = $this->require_auth();
        $course = $this->Course_api_model->get_course_by_id($course_id);
        if (!$course) api_response(404, 'Course not found');
        if ($this->Course_api_model->is_enrolled($auth['sub'], $course_id)) api_response(409, 'Already enrolled');
        if ($course['is_free_course'] != 1) api_response(402, 'This course requires payment');
        $this->Course_api_model->enroll_student($auth['sub'], $course_id);
        $this->respond(['enrolled'=>true,'course_id'=>(int)$course_id], 201, 'Enrolled successfully');
    }

    private function _fmt($c) {
        return ['id'=>(int)$c['id'],'title'=>$c['title'],'short_description'=>$c['short_description'],
                'level'=>$c['level'],'language'=>$c['language'],'price'=>(float)$c['price'],
                'discounted_price'=>$c['discount_flag'] ? (float)$c['discounted_price'] : null,
                'is_free'=>(bool)$c['is_free_course'],'thumbnail'=>base_url('uploads/thumbnails/course_thumbnails/'.$c['thumbnail']),'status'=>$c['status']];
    }
}