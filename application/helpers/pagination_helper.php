<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * pagination_helper.php
 * application/helpers/pagination_helper.php
 *
 * FIX #1.4 — Rename misspelled pagintaion() to build_pagination().
 *             Backward-compatible alias kept so existing callers don't break.
 *             TODO: gradually update all callers to use build_pagination(),
 *             then remove the alias.
 */

if (!function_exists('build_pagination')) {
    function build_pagination($total_rows, $per_page_item)
    {
        $config['per_page']        = $per_page_item;
        $config['num_links']       = 2;
        $config['total_rows']      = $total_rows;
        $config['full_tag_open']   = '<ul class="pagination justify-content-center">';
        $config['full_tag_close']  = '</ul>';
        $config['prev_link']       = '<i class="fas fa-chevron-left"></i>';
        $config['prev_tag_open']   = '<li class="page-item">';
        $config['prev_tag_close']  = '</li>';
        $config['next_link']       = '<i class="fas fa-chevron-right"></i>';
        $config['next_tag_open']   = '<li class="page-item">';
        $config['next_tag_close']  = '</li>';
        $config['cur_tag_open']    = '<li class="page-item active disabled"> <span class="page-link">';
        $config['cur_tag_close']   = '</span></li>';
        $config['num_tag_open']    = '<li class="page-item">';
        $config['num_tag_close']   = '</li>';
        $config['first_tag_open']  = '<li class="page-item">';
        $config['first_tag_close'] = '</li>';
        $config['last_tag_open']   = '<li class="page-item">';
        $config['last_tag_close']  = '</li>';
        return $config;
    }
}

/**
 * Backward-compatible alias for the original misspelling.
 * All existing callers (Home.php lines 79, 197) continue to work unchanged.
 * Remove this alias once all callers are updated to build_pagination().
 */
if (!function_exists('pagintaion')) {
    function pagintaion($total_rows, $per_page_item)
    {
        return build_pagination($total_rows, $per_page_item);
    }
}

/**
 * Correct spelling also available immediately for new code.
 */
if (!function_exists('pagination')) {
    function pagination($total_rows, $per_page_item)
    {
        return build_pagination($total_rows, $per_page_item);
    }
}