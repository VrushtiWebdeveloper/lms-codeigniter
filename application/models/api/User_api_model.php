<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class User_api_model extends CI_Model {
    public function get_user($id) { $u=$this->db->get_where('users',['id'=>$id])->row_array(); if($u) unset($u['password']); return $u; }
    public function get_user_with_password($id) { return $this->db->get_where('users',['id'=>$id])->row_array(); }
    public function update_user($id,$data) { $this->db->where('id',$id)->update('users',$data); }
    public function get_enrolled_courses($user_id) {
        return $this->db->select('c.id,c.title,c.short_description,c.thumbnail,c.level,c.price,c.is_free_course,e.date_added as enrolled_at')
            ->from('enrol e')->join('course c','c.id = e.course_id','left')
            ->where('e.user_id',$user_id)->where('c.status','active')->get()->result_array();
    }
}   