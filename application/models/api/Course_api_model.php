<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class Course_api_model extends CI_Model {
    public function get_courses($limit,$offset,$search='',$category='',$level='') {
        $this->db->where('status','active');
        if ($search)   $this->db->like('title',$search);
        if ($category) $this->db->where('category_id',$category);
        if ($level)    $this->db->where('level',$level);
        return $this->db->limit($limit,$offset)->get('course')->result_array();
    }
    public function count_courses($search='',$category='',$level='') {
        $this->db->where('status','active');
        if ($search)   $this->db->like('title',$search);
        if ($category) $this->db->where('category_id',$category);
        if ($level)    $this->db->where('level',$level);
        return $this->db->count_all_results('course');
    }
    public function get_course_by_id($id) { return $this->db->get_where('course',['id'=>$id,'status'=>'active'])->row_array(); }
    public function get_sections($course_id) { return $this->db->get_where('section',['course_id'=>$course_id])->result_array(); }
    public function get_lessons_by_course($course_id) { return $this->db->get_where('lesson',['course_id'=>$course_id])->result_array(); }
    public function get_lesson_by_id($id) { return $this->db->get_where('lesson',['id'=>$id])->row_array(); }
    public function get_course_rating($course_id) {
        $q=$this->db->select('AVG(rating) as avg_rating, COUNT(*) as total')->get_where('rating',['rateable_type'=>'course','rateable_id'=>$course_id])->row_array();
        return ['average'=>round($q['avg_rating']??0,1),'total'=>(int)($q['total']??0)];
    }
    public function get_user($user_id) { return $this->db->get_where('users',['id'=>$user_id])->row_array(); }
    public function is_enrolled($user_id,$course_id) { return $this->db->where(['user_id'=>$user_id,'course_id'=>$course_id])->count_all_results('enrol') > 0; }
    public function enroll_student($user_id,$course_id) { $this->db->insert('enrol',['user_id'=>$user_id,'course_id'=>$course_id,'date_added'=>time(),'last_modified'=>time()]); }
    public function get_lesson_comments($lesson_id) {
        return $this->db->select('lc.*, u.first_name, u.last_name')->from('lesson_comments lc')
            ->join('users u','u.id = lc.user_id','left')->where('lc.lesson_id',$lesson_id)
            ->where('lc.status','approved')->order_by('lc.created_at','DESC')->get()->result_array();
    }
}