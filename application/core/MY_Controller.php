<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * [FIX-CSP] Centralized Content Security Policy header helper.
 * Called from every base controller so CSP is enforced across all pages.
 * Adjust the policy below to match your CDN/payment/video providers.
 */
function _set_security_headers($output)
{
    // Strict CSP — tighten script-src if you remove inline scripts from views
    $csp  = "default-src 'self'; ";
    $csp .= "script-src 'self' 'unsafe-inline' https://js.stripe.com https://www.paypal.com https://cdnjs.cloudflare.com; ";
    $csp .= "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; ";
    $csp .= "font-src 'self' https://fonts.gstatic.com data:; ";
    $csp .= "img-src 'self' data: blob: https:; ";
    $csp .= "frame-src https://js.stripe.com https://www.paypal.com https://zoom.us; ";
    $csp .= "connect-src 'self'; ";
    $csp .= "object-src 'none'; ";
    $csp .= "base-uri 'self';";
    $output->set_header("Content-Security-Policy: " . $csp);
    $output->set_header('X-Frame-Options: SAMEORIGIN');
    $output->set_header('X-Content-Type-Options: nosniff');
    $output->set_header('Referrer-Policy: strict-origin-when-cross-origin');
    $output->set_header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

class Admin_Controller extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library('session');

        if (!$this->session->userdata('admin_login')) {
            redirect(site_url('login'), 'refresh');
        }

        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, post-check=0, pre-check=0');
        $this->output->set_header('Pragma: no-cache');
        // [FIX-CSP] Apply security headers to all admin pages
        _set_security_headers($this->output);
    }
}

class User_Controller extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library('session');

        if (!$this->session->userdata('user_login')) {
            redirect(site_url('login'), 'refresh');
        }

        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, post-check=0, pre-check=0');
        $this->output->set_header('Pragma: no-cache');
        // [FIX-CSP] Apply security headers to all user pages
        _set_security_headers($this->output);
    }
}

class Public_Controller extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library('session');
        // [FIX-CSP] Apply security headers to all public pages
        _set_security_headers($this->output);
    }
}