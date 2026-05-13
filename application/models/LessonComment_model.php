<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class LessonComment_model extends CI_Model {
    public function add($data) { $this->db->insert('lesson_comments',$data); return $this->db->insert_id(); }
    public function get($id) { return $this->db->get_where('lesson_comments',['id'=>$id])->row_array(); }
    public function get_by_lesson($lesson_id,$status='approved') {
        return $this->db->select('lc.id,lc.comment,lc.rating,lc.created_at,lc.user_id,u.first_name,u.last_name')
            ->from('lesson_comments lc')->join('users u','u.id = lc.user_id','left')
            ->where('lc.lesson_id',$lesson_id)->where('lc.status',$status)
            ->order_by('lc.created_at','DESC')->get()->result_array();
    }
    public function delete($id) { $this->db->where('id',$id)->delete('lesson_comments'); }
    public function get_avg_rating($lesson_id) {
        $r=$this->db->select('AVG(rating) as avg, COUNT(*) as total')->get_where('lesson_comments',['lesson_id'=>$lesson_id,'status'=>'approved'])->row_array();
        return ['average'=>round($r['avg']??0,1),'total'=>(int)($r['total']??0)];
    }
}