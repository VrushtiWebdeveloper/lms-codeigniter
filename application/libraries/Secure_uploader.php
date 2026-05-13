<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Secure_uploader Library
 *
 * Validates every upload by checking:
 *  1. PHP upload error flag
 *  2. is_uploaded_file() — must be a real HTTP upload
 *  3. File size limit
 *  4. Real MIME type via PHP's finfo (ignores the browser-supplied type)
 *  5. Extension whitelist
 *
 * Replaces every raw move_uploaded_file() call in Crud_model and User_model.
 *
 * File: application/libraries/Secure_uploader.php
 *
 * Usage:
 *   $this->load->library('secure_uploader');
 *
 *   // For images (thumbnails, logos, avatars):
 *   $name = $this->secure_uploader->image($_FILES['course_thumbnail'],
 *               'uploads/thumbnails/course_thumbnails/', $course_id.'.jpg');
 *   if ($name === FALSE) { // handle error }
 *
 *   // For lesson attachments (any allowed doc/media type):
 *   $name = $this->secure_uploader->attachment($_FILES['attachment'],
 *               'uploads/lesson_files/');
 */
class Secure_uploader {

    // ── Allowed MIME types ────────────────────────────────────────────────────

    private $image_mimes = array(
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    );
    private $image_exts = array('jpg','jpeg','png','gif','webp');
    private $max_image_bytes = 5242880; // 5 MB

    private $attachment_mimes = array(
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
        'image/jpeg',
        'image/png',
        'image/webp',
        'video/mp4',
        'video/webm',
    );
    private $attachment_exts = array(
        'pdf','doc','docx','ppt','pptx','xls','xlsx',
        'txt','jpg','jpeg','png','webp','mp4','webm',
    );
    private $max_attachment_bytes = 52428800; // 50 MB

    // ── Public methods ────────────────────────────────────────────────────────

    /**
     * Upload an image (thumbnail, logo, avatar).
     *
     * @param  array  $file      $_FILES['field']
     * @param  string $dest_dir  Destination folder (trailing slash optional)
     * @param  string $filename  Desired output filename, e.g. "42.jpg"
     * @return string|false      Final filename on success, FALSE on failure
     */
    public function image(array $file, $dest_dir, $filename)
    {
        return $this->_process($file, $dest_dir, $filename,
            $this->image_mimes, $this->image_exts, $this->max_image_bytes);
    }

    /**
     * Upload a lesson attachment (PDF, Office doc, video, image).
     * Filename is auto-generated (random hash + original extension).
     *
     * @param  array  $file      $_FILES['field']
     * @param  string $dest_dir  Destination folder
     * @return string|false      Final filename on success, FALSE on failure
     */
    public function attachment(array $file, $dest_dir)
    {
        // Extract and sanitise the extension from the original name
        $original = basename($file['name']);
        $parts    = explode('.', $original);
        $ext      = strtolower(end($parts));

        // Always use a random name — never the user's original filename
        $filename = md5(uniqid(mt_rand(), TRUE)) . '.' . $ext;

        return $this->_process($file, $dest_dir, $filename,
            $this->attachment_mimes, $this->attachment_exts, $this->max_attachment_bytes);
    }

    // ── Core validation & move ────────────────────────────────────────────────

    private function _process(array $file, $dest_dir, $filename,
                               array $allowed_mimes, array $allowed_exts, $max_bytes)
    {
        // 1. PHP upload error
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            log_message('error', 'Secure_uploader: upload error code '.($file['error'] ?? 'n/a'));
            return FALSE;
        }

        // 2. Must be a real HTTP-uploaded file
        if (!is_uploaded_file($file['tmp_name'])) {
            log_message('error', 'Secure_uploader: not an HTTP uploaded file');
            return FALSE;
        }

        // 3. Size limit
        if ($file['size'] > $max_bytes) {
            log_message('error', 'Secure_uploader: file too large ('.$file['size'].' bytes)');
            return FALSE;
        }

        // 4. Real MIME check (finfo reads the file bytes — not the browser header)
        $finfo     = new finfo(FILEINFO_MIME_TYPE);
        $real_mime = $finfo->file($file['tmp_name']);
        if (!in_array($real_mime, $allowed_mimes, TRUE)) {
            log_message('error', 'Secure_uploader: disallowed MIME type: '.$real_mime);
            return FALSE;
        }

        // 5. Extension whitelist
        $parts = explode('.', $filename);
        $ext   = strtolower(end($parts));
        if (!in_array($ext, $allowed_exts, TRUE)) {
            log_message('error', 'Secure_uploader: disallowed extension: .'.$ext);
            return FALSE;
        }

        // 6. Create destination directory with safe permissions
        $dest_dir = rtrim($dest_dir, '/') . '/';
        if (!file_exists($dest_dir)) {
            mkdir($dest_dir, 0755, TRUE);
        }

        // 7. Move file to destination
        $destination = $dest_dir . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            log_message('error', 'Secure_uploader: move_uploaded_file failed → '.$destination);
            return FALSE;
        }

        return $filename;
    }
}