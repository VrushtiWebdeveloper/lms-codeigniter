<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'controllers/api/Base_api.php';

class User extends Base_api {

    public function __construct() {
        parent::__construct();
        $this->load->model('api/User_api_model');
    }

    public function profile_get() {
        $auth = $this->require_auth();
        $user = $this->User_api_model->get_user($auth['sub']);
        if (!$user) api_response(404, 'Not found');
        $this->respond($user);
    }

    public function profile_put() {
        $auth = $this->require_auth();
        $body = $this->json_body();
        $data = array_intersect_key($body, array_flip(['first_name','last_name','biography']));
        if (empty($data)) api_response(422, 'No valid fields');
        $data['last_modified'] = time();
        $this->User_api_model->update_user($auth['sub'], $data);
        $this->respond($this->User_api_model->get_user($auth['sub']), 200, 'Profile updated');
    }

    public function password_put() {
        $auth    = $this->require_auth();
        $body    = $this->json_body();
        $current = $body['current_password'] ?? '';
        $new     = $body['new_password']     ?? '';
        if (empty($current)||empty($new)) api_response(422, 'Both passwords required');
        if (strlen($new) < 6) api_response(422, 'New password min 6 chars');
        $user = $this->User_api_model->get_user_with_password($auth['sub']);
        if ($user['password'] !== sha1($current)) api_response(401, 'Current password incorrect');
        $this->User_api_model->update_user($auth['sub'], ['password'=>sha1($new)]);
        $this->respond(null, 200, 'Password changed');
    }

    public function courses_get() {
        $auth = $this->require_auth();
        $courses = $this->User_api_model->get_enrolled_courses($auth['sub']);
        $this->respond(['courses'=>$courses,'total'=>count($courses)]);
    }

    public function notifications_get() {
        $auth = $this->require_auth();
        $this->respond(['notifications'=>[]]);
    }
}