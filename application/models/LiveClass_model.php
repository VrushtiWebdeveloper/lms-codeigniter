<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class LiveClass_model extends CI_Model {
    public function create($data) { $this->db->insert('live_classes',$data); return $this->db->insert_id(); }
    public function get($id) { return $this->db->get_where('live_classes',['id'=>$id])->row_array(); }
    public function update($id,$data) { $data['updated_at']=date('Y-m-d H:i:s'); $this->db->where('id',$id)->update('live_classes',$data); }
    public function get_by_course($course_id) {
        return $this->db->where('course_id',$course_id)->where('status !=','cancelled')->order_by('scheduled_at','ASC')->get('live_classes')->result_array();
    }
    public function get_by_instructor($instructor_id) {
        return $this->db->where('instructor_id',$instructor_id)->order_by('scheduled_at','DESC')->get('live_classes')->result_array();
    }
    public function get_upcoming($course_id) {
        return $this->db->where('course_id',$course_id)->where('scheduled_at >=',date('Y-m-d H:i:s'))->where('status','scheduled')->order_by('scheduled_at','ASC')->get('live_classes')->result_array();
    }
}