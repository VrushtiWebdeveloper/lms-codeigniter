<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * LMS Email Helper
 *
 * Provides send_lms_email() — a single reusable function for all
 * notification emails in the LMS.
 *
 * File: application/helpers/lms_email_helper.php
 *
 * Auto-loaded by adding 'lms_email' to $autoload['helper'] in autoload.php,
 * OR call manually: $this->load->helper('lms_email');
 */

if (!function_exists('send_lms_email')) {

    /**
     * Send an HTML email using the system SMTP settings.
     *
     * @param string       $to      Recipient email address
     * @param string       $subject Email subject
     * @param string       $body    Full HTML body (use build_email_template() helper below)
     * @return bool
     */
    function send_lms_email($to, $subject, $body)
    {
        if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return FALSE;
        }

        $CI =& get_instance();
        $CI->load->library('email');

        $from = get_settings('system_email');
        $name = get_settings('system_name');

        $config = array(
            'protocol'  => get_settings('protocol'),
            'smtp_host' => get_settings('smtp_host'),
            'smtp_port' => get_settings('smtp_port'),
            'smtp_user' => get_settings('smtp_user'),
            'smtp_pass' => get_settings('smtp_pass'),
            'mailtype'  => 'html',
            'charset'   => 'utf-8',
            'newline'   => "\r\n",
        );

        $CI->email->initialize($config);
        $CI->email->set_mailtype('html');
        $CI->email->set_newline("\r\n");
        $CI->email->from($from, $name);
        $CI->email->to($to);
        $CI->email->subject($subject);
        $CI->email->message($body);

        return $CI->email->send();
    }
}

// ──────────────────────────────────────────────────────────────────────────────
// TEMPLATE BUILDER
// ──────────────────────────────────────────────────────────────────────────────

if (!function_exists('build_email_template')) {
    /**
     * Wraps content in a clean, responsive HTML email shell.
     *
     * @param string $heading  Bold heading line
     * @param string $content  HTML content for the body
     * @param string $btn_text CTA button text (optional)
     * @param string $btn_url  CTA button URL (optional)
     */
    function build_email_template($heading, $content, $btn_text = '', $btn_url = '')
    {
        $system_name = get_settings('system_name');
        $logo_url    = base_url('uploads/system/logo-dark.png');
        $primary     = '#7c3aed';
        $button_html = '';

        if ($btn_text && $btn_url) {
            $button_html = '
            <div style="text-align:center;margin:28px 0;">
                <a href="' . $btn_url . '"
                   style="background:' . $primary . ';color:#fff;padding:12px 30px;border-radius:8px;
                          text-decoration:none;font-weight:700;font-size:15px;display:inline-block;">
                    ' . $btn_text . '
                </a>
            </div>';
        }

        return '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 0;">
  <tr><td align="center">
    <table width="600" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08);">

      <!-- Header -->
      <tr>
        <td style="background:' . $primary . ';padding:24px 32px;text-align:center;">
          <img src="' . $logo_url . '" alt="' . $system_name . '" height="36" style="max-height:36px;">
          <h2 style="color:#fff;margin:8px 0 0;font-size:20px;">' . $heading . '</h2>
        </td>
      </tr>

      <!-- Body -->
      <tr>
        <td style="padding:32px;color:#374151;font-size:15px;line-height:1.7;">
          ' . $content . '
          ' . $button_html . '
        </td>
      </tr>

      <!-- Footer -->
      <tr>
        <td style="background:#f8fafc;padding:18px 32px;text-align:center;color:#9ca3af;font-size:12px;border-top:1px solid #e5e7eb;">
          &copy; ' . date('Y') . ' ' . $system_name . ' &mdash; You received this because you have an account on our platform.
        </td>
      </tr>

    </table>
  </td></tr>
</table>
</body>
</html>';
    }
}

// ──────────────────────────────────────────────────────────────────────────────
// SPECIFIC EMAIL SENDERS  (call these from controllers)
// ──────────────────────────────────────────────────────────────────────────────

if (!function_exists('email_enrolment_confirmation')) {
    /**
     * Sent to the STUDENT when they enroll in a course.
     */
    function email_enrolment_confirmation($student_email, $student_name, $course_title, $course_url)
    {
        $subject = 'You are now enrolled: ' . $course_title;
        $body    = build_email_template(
            'Enrollment Confirmed! 🎉',
            '<p>Hi <strong>' . $student_name . '</strong>,</p>
             <p>You have successfully enrolled in <strong>' . $course_title . '</strong>.
             Start learning right away!</p>',
            'Start Learning Now',
            $course_url
        );
        return send_lms_email($student_email, $subject, $body);
    }
}

if (!function_exists('email_instructor_new_enrolment')) {
    /**
     * Sent to the INSTRUCTOR when a student enrolls in their course.
     */
    function email_instructor_new_enrolment($instructor_email, $instructor_name, $student_name, $course_title, $submissions_url)
    {
        $subject = 'New student enrolled in: ' . $course_title;
        $body    = build_email_template(
            'New Enrollment',
            '<p>Hi <strong>' . $instructor_name . '</strong>,</p>
             <p><strong>' . $student_name . '</strong> has just enrolled in your course
             <strong>' . $course_title . '</strong>.</p>',
            'View Enrollments',
            $submissions_url
        );
        return send_lms_email($instructor_email, $subject, $body);
    }
}

if (!function_exists('email_course_approved')) {
    /**
     * Sent to the INSTRUCTOR when admin approves their course.
     */
    function email_course_approved($instructor_email, $instructor_name, $course_title, $course_url)
    {
        $subject = 'Your course has been approved: ' . $course_title;
        $body    = build_email_template(
            'Course Approved ✅',
            '<p>Hi <strong>' . $instructor_name . '</strong>,</p>
             <p>Great news! Your course <strong>' . $course_title . '</strong> has been
             <span style="color:#16a34a;font-weight:700;">approved</span> and is now live
             on the platform.</p>',
            'View Your Course',
            $course_url
        );
        return send_lms_email($instructor_email, $subject, $body);
    }
}

if (!function_exists('email_course_pending')) {
    /**
     * Sent to the INSTRUCTOR when their course is set back to pending.
     */
    function email_course_pending($instructor_email, $instructor_name, $course_title)
    {
        $subject = 'Action Required: Your course needs review — ' . $course_title;
        $body    = build_email_template(
            'Course Pending Review',
            '<p>Hi <strong>' . $instructor_name . '</strong>,</p>
             <p>Your course <strong>' . $course_title . '</strong> has been set to
             <span style="color:#d97706;font-weight:700;">pending review</span>.
             Please check the admin feedback and update your course accordingly.</p>'
        );
        return send_lms_email($instructor_email, $subject, $body);
    }
}

if (!function_exists('email_assignment_submitted')) {
    /**
     * Sent to the INSTRUCTOR when a student submits an assignment.
     */
    function email_assignment_submitted($instructor_email, $instructor_name, $student_name, $assignment_title, $review_url)
    {
        $subject = 'New assignment submission: ' . $assignment_title;
        $body    = build_email_template(
            'Assignment Submitted 📄',
            '<p>Hi <strong>' . $instructor_name . '</strong>,</p>
             <p><strong>' . $student_name . '</strong> has submitted their work for
             assignment <strong>' . $assignment_title . '</strong>. Please review and
             provide feedback.</p>',
            'Review Submission',
            $review_url
        );
        return send_lms_email($instructor_email, $subject, $body);
    }
}

if (!function_exists('email_assignment_reviewed')) {
    /**
     * Sent to the STUDENT when the instructor reviews their submission.
     */
    function email_assignment_reviewed($student_email, $student_name, $assignment_title, $marks, $max_marks, $feedback, $view_url)
    {
        $subject = 'Your assignment has been reviewed: ' . $assignment_title;
        $feedback_html = $feedback ? '<p><strong>Feedback:</strong> ' . $feedback . '</p>' : '';
        $body    = build_email_template(
            'Assignment Reviewed ⭐',
            '<p>Hi <strong>' . $student_name . '</strong>,</p>
             <p>Your submission for <strong>' . $assignment_title . '</strong> has been reviewed.</p>
             <p style="font-size:22px;text-align:center;font-weight:700;color:#7c3aed;">
                 ' . $marks . ' / ' . $max_marks . '
             </p>
             ' . $feedback_html,
            'View Details',
            $view_url
        );
        return send_lms_email($student_email, $subject, $body);
    }
}

if (!function_exists('email_forum_reply')) {
    /**
     * Sent to the ORIGINAL POSTER when someone replies to their forum post.
     */
    function email_forum_reply($poster_email, $poster_name, $replier_name, $post_title, $post_url)
    {
        $subject = $replier_name . ' replied to your discussion: ' . $post_title;
        $body    = build_email_template(
            'New Reply to Your Discussion 💬',
            '<p>Hi <strong>' . $poster_name . '</strong>,</p>
             <p><strong>' . $replier_name . '</strong> replied to your discussion post
             <strong>' . $post_title . '</strong>.</p>',
            'View Reply',
            $post_url
        );
        return send_lms_email($poster_email, $subject, $body);
    }
}

if (!function_exists('lms_email_password_reset_link')) {

    /**
     * Send a password reset LINK email (token-based, BUG-11 fix).
     *
     * @param  string $to_email   Recipient email address
     * @param  string $reset_link Full URL: site_url('login/reset_password/<token>')
     * @return bool               TRUE on success, FALSE on failure
     */
    function lms_email_password_reset_link($to_email, $reset_link)
    {
        $CI = &get_instance();
        $CI->load->library('email');

        $system_name = get_settings('system_name') ?: 'LMS';
        $from_email  = get_settings('from_email')  ?: 'noreply@' . parse_url(base_url(), PHP_URL_HOST);
        $from_name   = $system_name;

        $subject = get_phrase('password_reset_subject') ?: 'Reset Your Password — ' . $system_name;

        // Plain-text fallback and HTML body
        $plain_link = htmlspecialchars($reset_link, ENT_QUOTES, 'UTF-8');

        $message  = '<!DOCTYPE html>';
        $message .= '<html><head><meta charset="UTF-8"><title>' . htmlspecialchars($subject) . '</title></head>';
        $message .= '<body style="font-family:Arial,sans-serif;background:#f4f4f4;padding:30px;">';
        $message .= '<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:6px;padding:32px;border:1px solid #ddd;">';
        $message .= '<h2 style="color:#333;margin-top:0;">' . htmlspecialchars($system_name) . ' — Password Reset</h2>';
        $message .= '<p style="color:#555;">We received a request to reset the password for your account.</p>';
        $message .= '<p style="color:#555;">Click the button below to choose a new password. This link expires in <strong>1 hour</strong>.</p>';
        $message .= '<p style="text-align:center;margin:28px 0;">';
        $message .= '<a href="' . $plain_link . '" style="background:#4a90e2;color:#fff;text-decoration:none;padding:12px 28px;border-radius:4px;font-size:16px;">Reset My Password</a>';
        $message .= '</p>';
        $message .= '<p style="color:#888;font-size:13px;">Or copy and paste this link into your browser:</p>';
        $message .= '<p style="color:#888;font-size:13px;word-break:break-all;">' . $plain_link . '</p>';
        $message .= '<hr style="border:none;border-top:1px solid #eee;margin:24px 0;">';
        $message .= '<p style="color:#aaa;font-size:12px;">If you did not request a password reset, you can safely ignore this email. Your password will not change.</p>';
        $message .= '</div>';
        $message .= '</body></html>';

        // Configure and send via CI Email library
        $config = array(
            'protocol'  => get_settings('protocol')  ?: 'mail',
            'smtp_host' => get_settings('smtp_host')  ?: '',
            'smtp_port' => get_settings('smtp_port')  ?: 587,
            'smtp_user' => get_settings('smtp_user')  ?: '',
            'smtp_pass' => get_settings('smtp_pass')  ?: '',
            'mailtype'  => 'html',
            'charset'   => 'utf-8',
        );

        $CI->email->initialize($config);
        $CI->email->clear();
        $CI->email->from($from_email, $from_name);
        $CI->email->to($to_email);
        $CI->email->subject($subject);
        $CI->email->message($message);

        $result = $CI->email->send();

        if (!$result) {
            log_message('error', 'lms_email_password_reset_link() failed for: ' . $to_email
                . ' — ' . $CI->email->print_debugger(['headers']));
        }

        return $result;
    }
}

// ──────────────────────────────────────────────────────────────────────────────
// FEATURE 2: Private message email notification
// ──────────────────────────────────────────────────────────────────────────────

if (!function_exists('email_private_message')) {
    /**
     * Notify a user that they received a new private message.
     *
     * @param string $to_email    Recipient email address
     * @param string $to_name     Recipient display name
     * @param string $sender_name Name of the sender
     * @param string $inbox_url   URL to view the message thread
     */
    function email_private_message($to_email, $to_name, $sender_name, $inbox_url)
    {
        $system_name = get_settings('system_name');
        $subject     = $system_name . ' — New message from ' . $sender_name;

        $content  = '<p>Hi <strong>' . htmlspecialchars($to_name) . '</strong>,</p>';
        $content .= '<p><strong>' . htmlspecialchars($sender_name) . '</strong> sent you a private message on ' . $system_name . '.</p>';
        $content .= '<p>Click the button below to read and reply.</p>';

        $body = build_email_template(
            'New Private Message 💬',
            $content,
            'View Message',
            $inbox_url
        );

        return send_lms_email($to_email, $subject, $body);
    }
}

// ──────────────────────────────────────────────────────────────────────────────
// FEATURE 3: Course completion certificate email
// ──────────────────────────────────────────────────────────────────────────────

if (!function_exists('email_course_certificate')) {
    /**
     * Email a student when their completion certificate is ready.
     *
     * @param string $student_email   Student email address
     * @param string $student_name    Student display name
     * @param string $course_title    Course title
     * @param string $certificate_url URL to view/download the certificate
     */
    function email_course_certificate($student_email, $student_name, $course_title, $certificate_url)
    {
        $system_name = get_settings('system_name');
        $subject     = 'Congratulations! Your certificate is ready — ' . $course_title;

        $content  = '<p>Hi <strong>' . htmlspecialchars($student_name) . '</strong>,</p>';
        $content .= '<p>🎉 You have successfully completed <strong>' . htmlspecialchars($course_title) . '</strong>!</p>';
        $content .= '<p>Your course completion certificate is now available. Click below to download it.</p>';

        $body = build_email_template(
            'Course Completed — Certificate Ready 🏆',
            $content,
            'Download My Certificate',
            $certificate_url
        );

        return send_lms_email($student_email, $subject, $body);
    }
}