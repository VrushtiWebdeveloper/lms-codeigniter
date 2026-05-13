<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('jwt_encode')) {
    function jwt_encode(array $payload, $secret) {
        $header  = base64url_encode(json_encode(['alg'=>'HS256','typ'=>'JWT']));
        $payload = base64url_encode(json_encode($payload));
        $sig     = base64url_encode(hash_hmac('sha256', "$header.$payload", $secret, true));
        return "$header.$payload.$sig";
    }
}
if (!function_exists('jwt_decode')) {
    function jwt_decode($token, $secret) {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return false;
        [$header, $payload, $sig] = $parts;
        $valid = base64url_encode(hash_hmac('sha256', "$header.$payload", $secret, true));
        if (!hash_equals($valid, $sig)) return false;
        $data = json_decode(base64url_decode($payload), true);
        if (isset($data['exp']) && $data['exp'] < time()) return false;
        return $data;
    }
}
if (!function_exists('base64url_encode')) {
    function base64url_encode($data) { return rtrim(strtr(base64_encode($data), '+/', '-_'), '='); }
}
if (!function_exists('base64url_decode')) {
    function base64url_decode($data) { return base64_decode(strtr($data, '-_', '+/')); }
}
if (!function_exists('generate_jwt')) {
    function generate_jwt($user_id, $role, $secret, $expires_in = 86400) {
        return jwt_encode(['sub'=>$user_id,'role'=>$role,'iat'=>time(),'exp'=>time()+$expires_in], $secret);
    }
}
if (!function_exists('verify_jwt')) {
    function verify_jwt($secret) {
        $CI =& get_instance();
        $auth = $CI->input->get_request_header('Authorization', TRUE);
        if (!$auth || strpos($auth, 'Bearer ') !== 0) api_response(401, 'Unauthorized: missing token');
        $data = jwt_decode(substr($auth, 7), $secret);
        if (!$data) api_response(401, 'Unauthorized: invalid or expired token');
        return $data;
    }
}
if (!function_exists('api_response')) {
    function api_response($status, $message, $data = null) {
        $CI =& get_instance();
        $CI->output->set_status_header($status)->set_content_type('application/json')
            ->set_output(json_encode(['status'=>$status,'message'=>$message,'data'=>$data]));
        $CI->output->_display(); exit;
    }
}