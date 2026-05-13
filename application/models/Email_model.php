<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * application/models/Email_model.php — FIXED VERSION
 *
 * FIXES:
 *  [BUG-1] Added password_reset_link_email() method — Login.php calls this
 *          but it never existed. Without it, forgot password silently fails.
 *  [BUG-2] send_smtp_mail() now logs errors so you can debug SMTP failures.
 *  [BUG-3] Improved error handling throughout.
 */
class Email_model extends CI_Model {

    function __construct()
    {
        parent::__construct();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // [BUG-1 FIX] password_reset_link_email()
    //
    // Called by Login::forgot_password() to send a secure reset link.
    // This method DID NOT EXIST in the original Email_model — so every
    // forgot-password request silently failed with no email sent and
    // no error shown to the user.
    // ─────────────────────────────────────────────────────────────────────────
    public function password_reset_link_email($to_email = '', $reset_link = '')
    {
        if (empty($to_email) || empty($reset_link)) {
            log_message('error', 'password_reset_link_email: missing email or reset link');
            return FALSE;
        }

        $system_name = get_settings('system_name') ?: 'LMS';
        $subject     = 'Reset Your Password — ' . $system_name;
        $safe_link   = htmlspecialchars($reset_link, ENT_QUOTES, 'UTF-8');

        $message  = '<!DOCTYPE html>';
        $message .= '<html><head><meta charset="UTF-8"></head>';
        $message .= '<body style="font-family:Arial,sans-serif;background:#f4f4f4;padding:30px;">';
        $message .= '<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:6px;padding:32px;border:1px solid #ddd;">';
        $message .= '<h2 style="color:#333;margin-top:0;">' . htmlspecialchars($system_name) . ' — Password Reset</h2>';
        $message .= '<p style="color:#555;">We received a request to reset the password for your account.</p>';
        $message .= '<p style="color:#555;">Click the button below to set a new password.</p>';
        $message .= '<p style="color:#e53935;font-size:13px;">This link expires in <strong>1 hour</strong>. If you did not request this, ignore this email.</p>';
        $message .= '<p style="text-align:center;margin:28px 0;">';
        $message .= '<a href="' . $safe_link . '" style="background:#4a90e2;color:#fff;text-decoration:none;padding:12px 28px;border-radius:4px;font-size:16px;display:inline-block;">Reset My Password</a>';
        $message .= '</p>';
        $message .= '<p style="color:#888;font-size:13px;">Or copy and paste this link into your browser:</p>';
        $message .= '<p style="color:#888;font-size:13px;word-break:break-all;">' . $safe_link . '</p>';
        $message .= '<hr style="border:none;border-top:1px solid #eee;margin:24px 0;">';
        $message .= '<p style="color:#aaa;font-size:12px;">You received this because a password reset was requested for your account on ' . htmlspecialchars($system_name) . '.</p>';
        $message .= '</div></body></html>';

        return $this->send_smtp_mail($message, $subject, $to_email);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Existing methods — kept exactly as before with error logging added
    // ─────────────────────────────────────────────────────────────────────────

    function password_reset_email($new_password = '', $email = '')
    {
        $query = $this->db->get_where('users', array('email' => $email));
        if ($query->num_rows() > 0) {
            $email_msg  = "Your password has been changed.";
            $email_msg .= "Your new password is : " . $new_password . "<br />";
            $email_sub  = "Password reset request";
            $this->send_smtp_mail($email_msg, $email_sub, $email);
            return TRUE;
        }
        return FALSE;
    }

    public function send_email_verification_mail($to = '', $verification_code = '')
    {
        $redirect_url = site_url('login/verify_email_address/' . $verification_code);
        $subject      = 'Verify Email Address';
        $email_msg    = '<b>Hello,</b>';
        $email_msg   .= '<p>Please click the link below to verify your email address.</p>';
        $email_msg   .= '<a href="' . $redirect_url . '" target="_blank">Verify Your Email Address</a>';
        $this->send_smtp_mail($email_msg, $subject, $to);
    }

    public function send_mail_on_course_status_changing($course_id = '', $mail_subject = '', $mail_body = '')
    {
        $instructor_id  = 0;
        $course_details = $this->crud_model->get_course_by_id($course_id)->row_array();
        if (!empty($course_details['user_id'])) {
            $instructor_id = $course_details['user_id'];
        } else {
            $instructor_id = $this->session->userdata('user_id');
        }
        $instructor_details = $this->user_model->get_all_user($instructor_id)->row_array();
        $this->send_smtp_mail($mail_body, $mail_subject, $instructor_details['email']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // new_message_notification()
    //
    // Sends an email to the recipient when they receive a new private message.
    // Called by Crud_model::send_new_private_message() and send_reply_message().
    //
    // @param string $to_email   Recipient's email address
    // @param string $to_name    Recipient's display name
    // @param string $from_name  Sender's display name
    // @param string $preview    First 100 chars of the message (plain text)
    // ─────────────────────────────────────────────────────────────────────────
    public function new_message_notification($to_email, $to_name, $from_name, $preview = '')
    {
        if (empty($to_email)) return FALSE;

        $system_name = get_settings('system_name') ?: 'LMS';
        $subject     = $from_name . ' sent you a message — ' . $system_name;
        $inbox_url   = site_url('home/my_messages');
        $safe_from   = htmlspecialchars($from_name,   ENT_QUOTES, 'UTF-8');
        $safe_to     = htmlspecialchars($to_name,     ENT_QUOTES, 'UTF-8');
        $safe_prev   = htmlspecialchars(substr(strip_tags($preview), 0, 100), ENT_QUOTES, 'UTF-8');
        $safe_url    = htmlspecialchars($inbox_url,   ENT_QUOTES, 'UTF-8');
        $safe_sys    = htmlspecialchars($system_name, ENT_QUOTES, 'UTF-8');

        $msg  = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head>';
        $msg .= '<body style="font-family:Arial,sans-serif;background:#f4f4f4;padding:30px;">';
        $msg .= '<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:6px;padding:32px;border:1px solid #ddd;">';
        $msg .= '<h2 style="color:#333;margin-top:0;">New Message on ' . $safe_sys . '</h2>';
        $msg .= '<p style="color:#555;">Hi <strong>' . $safe_to . '</strong>,</p>';
        $msg .= '<p style="color:#555;"><strong>' . $safe_from . '</strong> sent you a message:</p>';
        if (!empty($safe_prev)) {
            $msg .= '<blockquote style="border-left:3px solid #4a90e2;margin:16px 0;padding:8px 16px;color:#666;">' . $safe_prev . '…</blockquote>';
        }
        $msg .= '<p style="text-align:center;margin:28px 0;">';
        $msg .= '<a href="' . $safe_url . '" style="background:#4a90e2;color:#fff;text-decoration:none;padding:12px 28px;border-radius:4px;font-size:16px;display:inline-block;">View Message</a>';
        $msg .= '</p>';
        $msg .= '<hr style="border:none;border-top:1px solid #eee;margin:24px 0;">';
        $msg .= '<p style="color:#aaa;font-size:12px;">You received this notification from ' . $safe_sys . '. To stop receiving these emails, update your notification settings.</p>';
        $msg .= '</div></body></html>';

        return $this->send_smtp_mail($msg, $subject, $to_email);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // [BUG-2 FIX] send_smtp_mail() — now logs debug info on failure
    // ─────────────────────────────────────────────────────────────────────────
    public function send_smtp_mail($msg = NULL, $sub = NULL, $to = NULL, $from = NULL)
    {
        $this->load->library('email');

        if ($from === NULL) {
            $from = get_settings('system_email');
        }

        $config = array(
            'protocol'  => get_settings('protocol')  ?: 'smtp',
            'smtp_host' => get_settings('smtp_host')  ?: '',
            'smtp_port' => (int)(get_settings('smtp_port') ?: 587),
            'smtp_user' => get_settings('smtp_user')  ?: '',
            'smtp_pass' => get_settings('smtp_pass')  ?: '',
            'mailtype'  => 'html',
            'charset'   => 'utf-8',
            'newline'   => "\r\n",
        );

        $this->email->initialize($config);
        $this->email->set_mailtype('html');
        $this->email->set_newline("\r\n");
        $this->email->from($from, get_settings('system_name'));
        $this->email->to($to);
        $this->email->subject($sub);
        $this->email->message($msg);

        $result = $this->email->send();

        if (!$result) {
            // Log full SMTP debug info so you can diagnose delivery failures
            log_message('error', 'Email send FAILED to: ' . $to
                . ' | Subject: ' . $sub
                . ' | SMTP debug: ' . $this->email->print_debugger(['headers', 'subject', 'body']));
        }

        return $result;
    }
}