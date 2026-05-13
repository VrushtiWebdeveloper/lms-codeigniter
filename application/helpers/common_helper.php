<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

if (!function_exists('get_settings')) {
// AFTER (cache-busting for missing/empty keys)
function get_settings($key = '')
{
    static $cache = null;

    if ($cache === null) {
        $CI = &get_instance();
        $CI->load->database();
        $rows  = $CI->db->get('settings')->result_array();
        $cache = array_column($rows, 'value', 'key');
    }

    // If value is empty/null, re-query directly (handles rows that were
    // empty when the cache was first built)
    if (empty($cache[$key])) {
        $CI  = &get_instance();
        $row = $CI->db->get_where('settings', ['key' => $key])->row();
        if ($row) {
            $cache[$key] = $row->value;
        }
    }

    return isset($cache[$key]) ? $cache[$key] : null;
}
}

if (!function_exists('currency')) {
    function currency($price = "")
    {
        static $symbol   = null;
        static $position = null;

        if ($price == "") {
            return '';
        }

        if ($symbol === null) {
            $CI = &get_instance();
            $CI->load->database();

            $currency_code = get_settings('system_currency');

            $CI->db->where('code', $currency_code);
            $currency_row = $CI->db->get('currency')->row();
            $symbol       = $currency_row ? $currency_row->symbol : '$';

            $position = get_settings('currency_position');
        }

        switch ($position) {
            case 'right':       return $price . $symbol;
            case 'right-space': return $price . ' ' . $symbol;
            case 'left-space':  return $symbol . ' ' . $price;
            default:            return $symbol . $price;
        }
    }
}

if (!function_exists('currency_code_and_symbol')) {
    function currency_code_and_symbol($type = "")
    {
        static $symbol        = null;
        static $currency_code = null;

        if ($symbol === null) {
            $CI            = &get_instance();
            $CI->load->database();
            $currency_code = get_settings('system_currency');
            $CI->db->where('code', $currency_code);
            $row    = $CI->db->get('currency')->row();
            $symbol = $row ? $row->symbol : '$';
        }

        return ($type == "") ? $symbol : $currency_code;
    }
}

if (!function_exists('get_frontend_settings')) {
    function get_frontend_settings($key = '')
    {
        static $cache = null;

        if ($cache === null) {
            $CI = &get_instance();
            $CI->load->database();
            $rows  = $CI->db->get('frontend_settings')->result_array();
            $cache = array_column($rows, 'value', 'key');
        }

        return isset($cache[$key]) ? $cache[$key] : null;
    }
}

if (!function_exists('e')) {
    function e($str)
    {
        return html_escape($str);
    }
}

if (!function_exists('slugify')) {
    function slugify($text)
    {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = trim($text, '-');
        $text = strtolower($text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        if (empty($text)) return 'n-a';
        return $text;
    }
}

if (!function_exists('get_video_extension')) {
    function get_video_extension($url)
    {
        if (strpos($url, '.mp4') > 0) {
            return 'mp4';
        } elseif (strpos($url, '.webm') > 0) {
            return 'webm';
        } else {
            return 'unknown';
        }
    }
}

if (!function_exists('ellipsis')) {
    function ellipsis($long_string, $max_character = 30)
    {
        return strlen($long_string) > $max_character
            ? substr($long_string, 0, $max_character) . "..."
            : $long_string;
    }
}

/* End of file common_helper.php */